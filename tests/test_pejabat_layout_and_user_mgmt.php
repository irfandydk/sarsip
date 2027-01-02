<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

foreach ([
    '/core/Router.php',
    '/helpers/DateHelper.php',
    '/helpers/TerbilangHelper.php',
    '/helpers/DocStyleHelper.php',
    '/helpers/CsrfHelper.php',
    '/helpers/AuthHelper.php',
    '/models/AppSettingModel.php',
    '/models/PegawaiModel.php',
    '/models/PejabatModel.php',
    '/models/UserModel.php',
    '/models/CutiModel.php',
    '/models/SppdModel.php',
    '/models/DocSignerModel.php',
    '/services/QrSignService.php',
    '/services/DocumentCanvasService.php',
    '/services/WordExportService.php',
    '/controllers/UserController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * @param array<string, mixed> $get
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchUiRoute(string $role, int $userId, array $get): array
{
    $marker = '__ESAR_UI_STATUS__:';
    $payload = base64_encode(json_encode([
        'role' => $role,
        'user_id' => $userId,
        'get' => $get,
        'root' => SARSIP_ROOT,
        'marker' => $marker,
    ], JSON_THROW_ON_ERROR));

    $code = <<<'PHP'
$cfg = json_decode(base64_decode($argv[1]), true, 512, JSON_THROW_ON_ERROR);
define('SARSIP_ROOT', $cfg['root']);
if (is_file(SARSIP_ROOT . '/vendor/autoload.php')) {
    require_once SARSIP_ROOT . '/vendor/autoload.php';
}
require_once SARSIP_ROOT . '/config/app.php';
require_once SARSIP_ROOT . '/config/database.php';
require_once SARSIP_ROOT . '/core/Model.php';
require_once SARSIP_ROOT . '/core/Controller.php';
require_once SARSIP_ROOT . '/core/Router.php';
require_once SARSIP_ROOT . '/helpers/SecurityHelper.php';
require_once SARSIP_ROOT . '/helpers/AppUrlHelper.php';
require_once SARSIP_ROOT . '/helpers/DateHelper.php';
require_once SARSIP_ROOT . '/helpers/TerbilangHelper.php';
require_once SARSIP_ROOT . '/helpers/FlashHelper.php';
require_once SARSIP_ROOT . '/helpers/UploadHelper.php';
require_once SARSIP_ROOT . '/helpers/CsrfHelper.php';
require_once SARSIP_ROOT . '/helpers/AuthHelper.php';
require_once SARSIP_ROOT . '/helpers/DocStyleHelper.php';

spl_autoload_register(static function (string $class): void {
    if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', $class) !== 1) {
        return;
    }
    if (str_ends_with($class, 'Model')) {
        $file = SARSIP_ROOT . '/models/' . $class . '.php';
    } elseif (str_ends_with($class, 'Service')) {
        $file = SARSIP_ROOT . '/services/' . $class . '.php';
    } elseif (str_ends_with($class, 'Controller')) {
        $file = SARSIP_ROOT . '/controllers/' . $class . '.php';
    } else {
        return;
    }
    if (is_file($file)) {
        require_once $file;
    }
});

$_SESSION = [
    'auth_user' => [
        'id_user' => (int) $cfg['user_id'],
        'username' => 'ui_' . $cfg['role'],
        'nama_lengkap' => 'UI ' . $cfg['role'],
        'role' => $cfg['role'],
        'foto_path' => '',
    ],
    'status' => 'login',
    'id_user' => (int) $cfg['user_id'],
    'username' => 'ui_' . $cfg['role'],
    'nama_lengkap' => 'UI ' . $cfg['role'],
    'role' => $cfg['role'],
    '_csrf_token' => bin2hex(random_bytes(32)),
];
$_GET = $cfg['get'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/index.php';

ob_start();
http_response_code(200);
register_shutdown_function(static function () use ($cfg): void {
    $out = (string) ob_get_clean();
    $code = http_response_code();
    echo $out . "\n" . $cfg['marker'] . ($code === false ? 200 : $code);
});

Router::dispatch();
PHP;

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-r', $code, $payload], $descriptors, $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn PHP subprocess.');
    }
    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $pos = strrpos($stdout, $marker);
    $status = $pos !== false ? (int) trim(substr($stdout, $pos + strlen($marker))) : 500;
    $body = $pos !== false ? substr($stdout, 0, $pos) : $stdout;

    return ['status' => $status, 'body' => $body, 'stderr' => trim($stderr)];
}

/**
 * Extract all document.xml text from a generated .docx archive.
 */
function readDocxXml(string $docxPath): string
{
    $zip = new ZipArchive();
    if ($zip->open($docxPath) !== true) {
        throw new RuntimeException('Failed to open generated docx archive: ' . $docxPath);
    }
    $xml = (string) ($zip->getFromName('word/document.xml') ?: '');
    $zip->close();
    return $xml;
}

$tests = [];

$tests['test_migration_010_pejabat_schema_and_live_sync'] = static function (): void {
    $pdo = Database::pdo();
    $cols = array_column($pdo->query('SHOW COLUMNS FROM pejabat')->fetchAll(PDO::FETCH_ASSOC), 'Field');
    foreach (['id_pegawai', 'pangkat_golongan', 'jabatan_pengelola_keuangan'] as $reqCol) {
        assertTrue(in_array($reqCol, $cols, true), "pejabat table must contain column {$reqCol}");
    }

    $pegModel = new PegawaiModel($pdo);
    $pejModel = new PejabatModel($pdo);
    $marker = 'PJ_' . bin2hex(random_bytes(3));
    $pegId = 0;
    $pejLinkedId = 0;
    $pejManualId = 0;

    try {
        $pegId = $pegModel->create([
            'nama_lengkap' => "Pegawai Uji {$marker}",
            'nip' => '199101012020121999',
            'jabatan' => 'Analis Awal Struktur',
            'unit_kerja' => 'Kantor SAR Kendari',
            'pangkat_golongan' => 'Penata Muda (III/a)',
            'tingkat_biaya' => 'C',
        ]);

        $pejLinkedId = $pejModel->create([
            'id_pegawai' => $pegId,
            'nama_lengkap' => 'Ignored Name Override',
            'nip' => '000',
            'pangkat_golongan' => 'Ignored Pangkat',
            'jabatan' => 'Ignored Jabatan',
            'jabatan_pengelola_keuangan' => 'Pejabat Pembuat Komitmen',
            'is_active' => 'yes',
        ]);

        $linked = $pejModel->find($pejLinkedId);
        assertTrue($linked !== null, 'Linked pejabat must be retrievable');
        assertSame($pegId, (int) $linked['id_pegawai'], 'id_pegawai must persist');
        assertSame("Pegawai Uji {$marker}", $linked['nama_lengkap'], 'nama_lengkap must come from pegawai');
        assertSame('Penata Muda (III/a)', $linked['pangkat_golongan'], 'pangkat_golongan must come from pegawai');
        assertSame('Analis Awal Struktur', $linked['jabatan'], 'jabatan must come from pegawai');
        assertSame('Pejabat Pembuat Komitmen', $linked['jabatan_pengelola_keuangan'], 'jabatan_pengelola_keuangan must persist');
        assertSame(1, (int) $linked['is_linked_pegawai'], 'is_linked_pegawai must be 1');

        // Mutate pegawai master data and confirm live sync without altering jabatan_pengelola_keuangan
        $pegModel->updateFull($pegId, [
            'nama_lengkap' => "Pegawai Sync {$marker}",
            'nip' => '199101012020121998',
            'jabatan' => 'Kepala Subbagian Umum',
            'unit_kerja' => 'Kantor SAR Kendari',
            'pangkat_golongan' => 'Penata (III/c)',
            'tingkat_biaya' => 'B',
        ]);

        $synced = $pejModel->find($pejLinkedId);
        assertSame("Pegawai Sync {$marker}", $synced['nama_lengkap'], 'nama_lengkap must live-sync from pegawai');
        assertSame('199101012020121998', $synced['nip'], 'nip must live-sync from pegawai');
        assertSame('Penata (III/c)', $synced['pangkat_golongan'], 'pangkat_golongan must live-sync from pegawai');
        assertSame('Kepala Subbagian Umum', $synced['jabatan'], 'jabatan must live-sync from pegawai');
        assertSame('Pejabat Pembuat Komitmen', $synced['jabatan_pengelola_keuangan'], 'jabatan_pengelola_keuangan must remain unchanged');

        // Manual / unlinked pejabat
        $pejManualId = $pejModel->create([
            'id_pegawai' => null,
            'nama_lengkap' => "Pejabat Manual {$marker}",
            'nip' => '197001011999031099',
            'pangkat_golongan' => 'Pembina Utama (IV/e)',
            'jabatan' => 'Direktur Eksternal',
            'jabatan_pengelola_keuangan' => null,
            'is_active' => 'yes',
        ]);
        $manual = $pejModel->find($pejManualId);
        assertTrue($manual !== null, 'Manual pejabat must be retrievable');
        assertSame(0, (int) $manual['is_linked_pegawai'], 'Manual pejabat must have is_linked_pegawai = 0');
        assertSame('Direktur Eksternal', $manual['jabatan'], 'Manual pejabat jabatan must persist');
        assertSame('Pembina Utama (IV/e)', $manual['pangkat_golongan'], 'Manual pejabat pangkat_golongan must persist');
    } finally {
        if ($pejLinkedId > 0) {
            $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$pejLinkedId]);
        }
        if ($pejManualId > 0) {
            $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$pejManualId]);
        }
        if ($pegId > 0) {
            $pdo->prepare('DELETE FROM pegawai WHERE id_pegawai = ?')->execute([$pegId]);
        }
    }
};

$tests['test_signing_separation_naskah_dinas_vs_keuangan'] = static function (): void {
    $pdo = Database::pdo();
    $pegModel = new PegawaiModel($pdo);
    $pejModel = new PejabatModel($pdo);
    $marker = 'SIGN_' . bin2hex(random_bytes(3));
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);

    $pegPpkId = 0;
    $pegBendId = 0;
    $pejPpkId = 0;
    $pejBendId = 0;
    $docId = 0;
    $cutiId = 0;
    $sppdId = 0;
    $tmpDocxFiles = [];

    try {
        $pegPpkId = $pegModel->create([
            'nama_lengkap' => "PPK Uji {$marker}",
            'nip' => '198001012005011111',
            'jabatan' => 'Jabatan Asli Struktural PPK',
            'unit_kerja' => 'Kantor SAR Kendari',
            'pangkat_golongan' => 'Pembina (IV/a)',
            'tingkat_biaya' => 'B',
        ]);
        $pegBendId = $pegModel->create([
            'nama_lengkap' => "Bend Uji {$marker}",
            'nip' => '198802022010121222',
            'jabatan' => 'Jabatan Asli Struktural Bendahara',
            'unit_kerja' => 'Kantor SAR Kendari',
            'pangkat_golongan' => 'Penata Muda Tk. I (III/b)',
            'tingkat_biaya' => 'C',
        ]);

        $ppkKeuRole = 'Plt. Pejabat Pembuat Komitmen Khusus';
        $bendKeuRole = 'Bendahara Pengeluaran Pembantu Khusus';

        $pejPpkId = $pejModel->create([
            'id_pegawai' => $pegPpkId,
            'jabatan_pengelola_keuangan' => $ppkKeuRole,
            'is_active' => 'yes',
        ]);
        $pejBendId = $pejModel->create([
            'id_pegawai' => $pegBendId,
            'jabatan_pengelola_keuangan' => $bendKeuRole,
            'is_active' => 'yes',
        ]);

        // Update pegawai structural title to verify live-sync into Naskah Dinas
        $pegModel->updateFull($pegPpkId, [
            'nama_lengkap' => "PPK Uji {$marker}",
            'nip' => '198001012005011111',
            'jabatan' => 'Kepala Bagian Tata Usaha Synced',
            'unit_kerja' => 'Kantor SAR Kendari',
            'pangkat_golongan' => 'Pembina (IV/a)',
            'tingkat_biaya' => 'B',
        ]);

        // 1. Naskah Dinas — QR validation
        $fileHash = hash('sha256', $marker . '_file');
        $docStmt = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, file_path, file_hash, visibility)
             VALUES (?, ?, ?, CURDATE(), 'Surat Perintah', ?, ?, 'public')"
        );
        $docStmt->execute([$adminId, "Doc {$marker}", "SPRIN-{$marker}", "dummy_{$marker}.pdf", $fileHash]);
        $docId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO doc_signers (id_doc, id_pejabat, status, qr_token, posisi_x, posisi_y, halaman, signed_at)
             VALUES (?, ?, 'signed', ?, 10, 10, 1, NOW())"
        )->execute([$docId, $pejPpkId, bin2hex(random_bytes(32))]);

        $qrVal = (new QrSignService($pdo))->findValidationData($fileHash);
        assertTrue($qrVal !== null && count($qrVal['signers']) === 1, 'QR validation must find signed row');
        assertSame('Kepala Bagian Tata Usaha Synced', $qrVal['signers'][0]['jabatan'], 'QR signing MUST use live-synced original jabatan');
        assertTrue(!str_contains((string) $qrVal['signers'][0]['jabatan'], $ppkKeuRole), 'QR signing must NOT use jabatan_pengelola_keuangan');

        // 2. Naskah Dinas — Cuti canvas
        $jenisId = (int) ($pdo->query('SELECT id_jenis FROM cuti_jenis ORDER BY id_jenis ASC LIMIT 1')->fetchColumn() ?: 1);
        $pdo->prepare(
            "INSERT INTO cuti_permohonan (
                id_pegawai, id_pejabat, id_atasan, id_jenis, nomor_surat, tgl_pengajuan,
                tgl_mulai, tgl_selesai, total_hari, alasan, alamat_selama_cuti, status
            ) VALUES (?, ?, ?, ?, ?, NOW(), CURDATE(), CURDATE(), 1, 'Uji', 'Kendari', 'pending')"
        )->execute([$pegBendId, $pejPpkId, $pejBendId, $jenisId, "CUTI-{$marker}"]);
        $cutiId = (int) $pdo->lastInsertId();

        $settings = (new AppSettingModel($pdo))->get();
        $cutiDoc = (new CutiModel($pdo))->buildCanvasDocument($cutiId, $settings);
        assertSame('Kepala Bagian Tata Usaha Synced', $cutiDoc['fields']['ttd_pejabat_jabatan'], 'Cuti pejabat MUST use original structural jabatan');
        assertSame('Jabatan Asli Struktural Bendahara', $cutiDoc['fields']['ttd_atasan_jabatan'], 'Cuti atasan MUST use original structural jabatan');

        // 3. Dokumen Keuangan — E-SPPD Word-Canvas & Word Export
        $makId = (int) ($pdo->query('SELECT id_mak FROM master_akun_mak ORDER BY id_mak ASC LIMIT 1')->fetchColumn() ?: 0);
        $sbuId = (int) ($pdo->query('SELECT id_sbu FROM master_sbu ORDER BY id_sbu ASC LIMIT 1')->fetchColumn() ?: 0);
        assertTrue($makId > 0 && $sbuId > 0, 'Need existing MAK and SBU rows for E-SPPD test');

        $pdo->prepare(
            "INSERT INTO sppd_perjalanan (
                jenis_spd, kategori_kegiatan, nomor_spt, nomor_spd, tgl_spt, dasar_spt,
                maksud_perjalanan, alat_angkutan, tempat_berangkat, tempat_tujuan,
                id_sbu_kota, tgl_berangkat, tgl_kembali, lama_hari, tgl_dikeluarkan,
                id_mak, kode_akun_snapshot, id_pejabat_spt, id_pejabat_ppk, id_pejabat_bendahara,
                total_biaya, status, created_by
            ) VALUES ('kolektif', 'jaldis_umum', ?, ?, CURDATE(), 'Dasar', 'Uji Keuangan', 'Darat', 'Kendari', 'Kolaka', ?, CURDATE(), CURDATE(), 1, CURDATE(), ?, '524111', ?, ?, ?, 150000, 'draft', ?)"
        )->execute(["SPT-{$marker}", "SPD-{$marker}", $sbuId, $makId, $pejPpkId, $pejPpkId, $pejBendId, $adminId]);
        $sppdId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO sppd_peserta (
                id_sppd, id_pegawai, peran, urutan, nomor_spd_peserta, ikut_biaya,
                id_sbu_tarif, jumlah_hari, jumlah_malam, uang_harian_satuan, uang_harian_total,
                biaya_penginapan, biaya_transport, biaya_lain, total_biaya
            ) VALUES (?, ?, 'utama', 1, ?, 1, ?, 1, 0, 150000, 150000, 0, 0, 0, 150000)"
        )->execute([$sppdId, $pegBendId, "SPD-P-{$marker}", $sbuId]);
        $pesertaId = (int) $pdo->lastInsertId();

        $spdKolektif = DocumentCanvasService::resolve('sppd_spd_kolektif', $sppdId, 0, $pdo);
        assertSame($ppkKeuRole, $spdKolektif['fields']['ppk_label'], 'SPD Kolektif ppk_label must use jabatan_pengelola_keuangan');
        assertSame($ppkKeuRole, $spdKolektif['fields']['ttd_ppk_jabatan'], 'SPD Kolektif ttd_ppk_jabatan must use jabatan_pengelola_keuangan');

        $pdo->prepare("UPDATE sppd_perjalanan SET jenis_spd = 'mandiri' WHERE id_sppd = ?")->execute([$sppdId]);
        $spdMandiri = DocumentCanvasService::resolve('sppd_mandiri', $sppdId, $pesertaId, $pdo);
        assertSame($ppkKeuRole, $spdMandiri['fields']['ppk_label'], 'SPPD Mandiri ppk_label must use jabatan_pengelola_keuangan');
        assertSame($ppkKeuRole, $spdMandiri['fields']['ttd_ppk_jabatan'], 'SPPD Mandiri ttd_ppk_jabatan must use jabatan_pengelola_keuangan');

        $pdo->prepare("UPDATE sppd_perjalanan SET jenis_spd = 'kolektif' WHERE id_sppd = ?")->execute([$sppdId]);
        $uangSaku = DocumentCanvasService::resolve('sppd_uang_saku', $sppdId, 0, $pdo);
        assertSame($ppkKeuRole, $uangSaku['fields']['ttd_kiri_jabatan'], 'Uang Saku PPK title must use jabatan_pengelola_keuangan');
        assertSame(mb_strtoupper($bendKeuRole, 'UTF-8'), $uangSaku['fields']['ttd_kanan_jabatan'], 'Uang Saku Bendahara title must be uppercase jabatan_pengelola_keuangan');

        $nominatif = DocumentCanvasService::resolve('sppd_rincian_biaya', $sppdId, 0, $pdo);
        assertSame($ppkKeuRole, $nominatif['fields']['ttd_kiri_jabatan'], 'Nominatif PPK title must use jabatan_pengelola_keuangan');
        assertSame(mb_strtoupper($bendKeuRole, 'UTF-8'), $nominatif['fields']['ttd_kanan_jabatan'], 'Nominatif Bendahara title must be uppercase jabatan_pengelola_keuangan');

        $rincianSingle = DocumentCanvasService::resolve('sppd_rincian_biaya', $sppdId, $pesertaId, $pdo);
        assertSame($bendKeuRole, $rincianSingle['fields']['ttd_bendahara_jabatan'], 'Rincian Biaya Bendahara title must use jabatan_pengelola_keuangan');
        assertSame(mb_strtoupper($ppkKeuRole, 'UTF-8'), $rincianSingle['fields']['ttd_ppk_jabatan'], 'Rincian Biaya PPK Rampung title must be uppercase jabatan_pengelola_keuangan');

        $sptjm = DocumentCanvasService::resolve('sppd_sptjm', $sppdId, 0, $pdo);
        assertSame($ppkKeuRole, $sptjm['fields']['ttd_ppk_jabatan'], 'SPTJM PPK title must use jabatan_pengelola_keuangan');

        // Confirm structural title never leaks into any financial signature title
        assertTrue(!str_contains($rincianSingle['fields']['ttd_ppk_jabatan'], 'Kepala Bagian Tata Usaha'), 'Financial doc must NOT leak structural jabatan');

        // Check WordExportService output for SPPD Mandiri Visum + Rincian Biaya single
        $pathMandiri = tempnam(sys_get_temp_dir(), 'esar_mandiri_') . '.docx';
        WordExportService::exportDocx($spdMandiri, $pathMandiri);
        $tmpDocxFiles[] = $pathMandiri;
        $xmlMandiri = readDocxXml($pathMandiri);
        assertTrue(str_contains($xmlMandiri, $ppkKeuRole), 'SPPD Mandiri .docx Visum must use jabatan_pengelola_keuangan');

        $pathRincian = tempnam(sys_get_temp_dir(), 'esar_rincian_') . '.docx';
        WordExportService::exportDocx($rincianSingle, $pathRincian);
        $tmpDocxFiles[] = $pathRincian;
        $xmlRincian = readDocxXml($pathRincian);
        assertTrue(str_contains($xmlRincian, $bendKeuRole), 'Rincian Biaya .docx must use Bendahara jabatan_pengelola_keuangan');
        assertTrue(str_contains($xmlRincian, mb_strtoupper($ppkKeuRole, 'UTF-8')), 'Rincian Biaya .docx must use uppercase PPK jabatan_pengelola_keuangan');
    } finally {
        foreach ($tmpDocxFiles as $fp) {
            if (is_file($fp)) {
                @unlink($fp);
            }
        }
        if ($sppdId > 0) {
            $pdo->prepare('DELETE FROM sppd_peserta WHERE id_sppd = ?')->execute([$sppdId]);
            $pdo->prepare('DELETE FROM sppd_perjalanan WHERE id_sppd = ?')->execute([$sppdId]);
        }
        if ($cutiId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$cutiId]);
        }
        if ($docId > 0) {
            $pdo->prepare('DELETE FROM doc_signers WHERE id_doc = ?')->execute([$docId]);
            $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$docId]);
        }
        if ($pejPpkId > 0) {
            $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$pejPpkId]);
        }
        if ($pejBendId > 0) {
            $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$pejBendId]);
        }
        if ($pegPpkId > 0) {
            $pdo->prepare('DELETE FROM pegawai WHERE id_pegawai = ?')->execute([$pegPpkId]);
        }
        if ($pegBendId > 0) {
            $pdo->prepare('DELETE FROM pegawai WHERE id_pegawai = ?')->execute([$pegBendId]);
        }
    }
};

$tests['test_sidebar_6_categories_header_dropdown_and_smooth_scroll'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);

    $dash = dispatchUiRoute('administrator', $adminId, ['page' => 'dashboard']);
    assertSame(200, $dash['status'], 'Administrator dashboard must return 200');
    $html = $dash['body'];

    // Extract desktop sidebar block and header block
    assertTrue(
        preg_match('/<aside[^>]*id="app-sidebar"[^>]*>(.*?)<\/aside>/s', $html, $sidebarMatch) === 1,
        'Rendered dashboard must contain <aside id="app-sidebar">'
    );
    $sidebarHtml = $sidebarMatch[1];

    foreach (['Arsip &amp; Persuratan', 'Kepegawaian', 'Keuangan', 'Pengadaan Barang &amp; Jasa', 'Laporan', 'Master Data', 'Sistem'] as $heading) {
        assertTrue(str_contains($sidebarHtml, $heading), "Sidebar must contain category heading '{$heading}'");
    }
    foreach (['arsip', 'kepegawaian', 'keuangan', 'pengadaan', 'laporan', 'master'] as $groupKey) {
        assertTrue(
            str_contains($sidebarHtml, 'data-sidebar-group="' . $groupKey . '"')
            && str_contains($sidebarHtml, 'data-tone="' . $groupKey . '"'),
            "Administrator sidebar must render collapsible dropdown group '{$groupKey}'"
        );
    }
    assertTrue(str_contains($sidebarHtml, 'data-sidebar-page="sistem"'), 'Administrator sidebar must render direct Sistem & Pengaturan link');
    assertTrue(substr_count($sidebarHtml, '<details class="sidebar-group"') === 6, 'Administrator sidebar must render exactly 6 collapsible category dropdowns');
    assertTrue(substr_count($sidebarHtml, 'name="sidebar-accordion-desktop"') === 6, 'Desktop sidebar dropdowns must share exclusive accordion name="sidebar-accordion-desktop"');
    assertTrue(substr_count($sidebarHtml, 'class="sidebar-group-summary') === 6, 'Administrator sidebar must render 6 category summary triggers');
    assertTrue(
        preg_match('/<dialog[^>]*id="mobile-sidebar-drawer"[^>]*>(.*?)<\/dialog>/s', $html, $mobileSbMatch) === 1
        && substr_count($mobileSbMatch[1], 'name="sidebar-accordion-mobile"') === 6,
        'Mobile sidebar drawer dropdowns must share exclusive accordion name="sidebar-accordion-mobile"'
    );
    assertTrue(!str_contains($sidebarHtml, 'data-has-active="1"'), 'All 6 category dropdowns must start collapsed on dashboard');
    assertTrue(!str_contains($sidebarHtml, 'action=logout'), 'Sidebar must NOT contain logout form');
    assertTrue(!str_contains($sidebarHtml, 'sidebar-user-meta'), 'Sidebar must NOT contain old bottom user block');
    assertTrue(str_contains($sidebarHtml, 'data-sidebar-nav'), 'Sidebar nav must expose data-sidebar-nav');

    // Pejabat page auto-opens ONLY 'master' group and highlights data_pejabat
    $pejPage = dispatchUiRoute('administrator', $adminId, ['page' => 'data_pejabat']);
    assertSame(200, $pejPage['status'], 'data_pejabat must return 200');
    assertTrue(
        preg_match('/<aside[^>]*id="app-sidebar"[^>]*>(.*?)<\/aside>/s', $pejPage['body'], $pejSbMatch) === 1,
        'data_pejabat must contain desktop sidebar'
    );
    assertSame(1, substr_count($pejSbMatch[1], 'data-has-active="1"'), 'Exactly 1 category group must be active on data_pejabat');
    assertTrue(
        preg_match('/<details[^>]*data-sidebar-group="master"[^>]*open[^>]*data-has-active="1"/', $pejSbMatch[1]) === 1,
        'master group must auto-open on data_pejabat'
    );

    // Child page sppd_form auto-opens 'keuangan' group
    $sppdFormPage = dispatchUiRoute('administrator', $adminId, ['page' => 'sppd_form']);
    assertSame(200, $sppdFormPage['status'], 'sppd_form must return 200');
    assertTrue(
        preg_match('/<aside[^>]*id="app-sidebar"[^>]*>(.*?)<\/aside>/s', $sppdFormPage['body'], $sppdSbMatch) === 1,
        'sppd_form must contain desktop sidebar'
    );
    assertTrue(
        preg_match('/<details[^>]*data-sidebar-group="keuangan"[^>]*open[^>]*data-has-active="1"/', $sppdSbMatch[1]) === 1,
        'keuangan group must auto-open on sppd_form'
    );

    // Non-administrator role with >= 2 visible sections uses collapsible dropdowns too
    $keuId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'keuangan' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 2);
    $keuDash = dispatchUiRoute('keuangan', $keuId, ['page' => 'keuangan_dashboard']);
    assertSame(200, $keuDash['status'], 'keuangan dashboard must return 200');
    assertTrue(str_contains($keuDash['body'], 'class="sidebar-group"'), 'Keuangan sidebar with multiple sections renders collapsible dropdown groups');
    assertTrue(str_contains($keuDash['body'], 'data-sidebar-group="keuangan"'), 'Keuangan sidebar must contain keuangan dropdown group');

    assertTrue(
        preg_match('/<header[^>]*id="app-header"[^>]*>(.*?)<\/header>/s', $html, $headerMatch) === 1,
        'Rendered dashboard must contain <header id="app-header">'
    );
    $headerHtml = $headerMatch[1];
    assertTrue(str_contains($headerHtml, 'id="header-user-menu"'), 'Header must contain unified #header-user-menu dropdown');
    assertTrue(str_contains($headerHtml, 'action=logout'), 'Header dropdown must contain logout action');
    assertTrue(str_contains($headerHtml, 'name="_csrf"'), 'Header dropdown logout form must include CSRF token');

    // Pejabat page contains new columns & ModalPicker pegawai selector
    assertTrue(str_contains($pejPage['body'], 'Pangkat / Golongan'), 'data_pejabat must display Pangkat / Golongan column');
    assertTrue(str_contains($pejPage['body'], 'Jabatan Pengelola Keuangan'), 'data_pejabat must display Jabatan Pengelola Keuangan column');
    assertTrue(str_contains($pejPage['body'], 'id="pj_id_pegawai"'), 'data_pejabat modal must contain pegawai selector');
    assertTrue(str_contains($pejPage['body'], 'data-modal-picker="1"'), 'pegawai selector must enable ModalPicker JS');

    // Compiled CSS includes smooth scrolling, subtle row accents, and locked active hover highlight
    $css = (string) file_get_contents(SARSIP_ROOT . '/assets/css/tailwind.css');
    assertTrue(
        preg_match('/scroll-behavior\s*:\s*smooth/', $css) === 1,
        'Compiled tailwind.css must contain scroll-behavior: smooth'
    );
    assertTrue(
        str_contains($css, '--cat-row-alt') && str_contains($css, '--cat-row-divider') && str_contains($css, '.sidebar-link-active:hover'),
        'Compiled tailwind.css must include sidebar row alternation/divider tokens and locked .sidebar-link-active:hover rule'
    );
    $appJs = (string) file_get_contents(SARSIP_ROOT . '/assets/js/app.js');
    assertTrue(
        str_contains($appJs, 'closeOtherSidebarGroups') && str_contains($appJs, 'applyImmediateActiveLink'),
        'assets/js/app.js must enforce exclusive accordion closing and immediate active highlight'
    );

    // Pre-paint sidebar scroll restoration & no post-paint scrollIntoView flicker
    $sidebarSrc = (string) file_get_contents(SARSIP_ROOT . '/views/components/sidebar.php');
    $asideClosePos = strpos($sidebarSrc, '</aside>');
    $restorePos = strpos($sidebarSrc, 'esar_sidebar_scroll');
    assertTrue(
        $asideClosePos !== false && $restorePos !== false && $restorePos > $asideClosePos,
        'sidebar.php must restore esar_sidebar_scroll synchronously right after </aside>'
    );
    $appJs = (string) file_get_contents(SARSIP_ROOT . '/assets/js/app.js');
    assertTrue(
        str_contains($appJs, 'esar_sidebar_scroll'),
        'app.js must persist esar_sidebar_scroll across navigations'
    );
    assertTrue(
        !str_contains($appJs, 'activeNavLink.scrollIntoView('),
        'app.js must NOT call activeNavLink.scrollIntoView() (causes sidebar flicker)'
    );
};

$tests['test_full_admin_user_edit_username_password_and_form'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $controller = new UserController();

    // Edit validation checks
    $okEditNoPass = $controller->validateUserPayload([
        'username' => 'admin.baru_01',
        'nama_lengkap' => 'Nama Diperbarui',
        'role' => 'admin',
        'password' => '',
        'confirm_password' => '',
    ], false);
    assertSame(true, $okEditNoPass['ok'], 'Edit with valid username and blank password must pass');

    $badUser = $controller->validateUserPayload([
        'username' => 'x',
        'nama_lengkap' => 'Nama',
        'role' => 'admin',
    ], false);
    assertSame(false, $badUser['ok'], 'Edit with invalid username must fail');

    $badShortPass = $controller->validateUserPayload([
        'username' => 'valid_user',
        'nama_lengkap' => 'Nama',
        'role' => 'admin',
        'password' => '1234567',
        'confirm_password' => '1234567',
    ], false);
    assertSame(false, $badShortPass['ok'], 'Edit with password <8 chars must fail');

    $badLongPass = $controller->validateUserPayload([
        'username' => 'valid_user',
        'nama_lengkap' => 'Nama',
        'role' => 'admin',
        'password' => str_repeat('a', 73),
        'confirm_password' => str_repeat('a', 73),
    ], false);
    assertSame(false, $badLongPass['ok'], 'Edit with password >72 bytes must fail');

    $badMismatch = $controller->validateUserPayload([
        'username' => 'valid_user',
        'nama_lengkap' => 'Nama',
        'role' => 'admin',
        'password' => 'PasswordBaru123',
        'confirm_password' => 'PasswordLain123',
    ], false);
    assertSame(false, $badMismatch['ok'], 'Edit with mismatched confirm_password must fail');

    $okEditWithPass = $controller->validateUserPayload([
        'username' => 'valid_user',
        'nama_lengkap' => 'Nama',
        'role' => 'admin',
        'password' => 'PasswordBaru123',
        'confirm_password' => 'PasswordBaru123',
    ], false);
    assertSame(true, $okEditWithPass['ok'], 'Edit with valid password and matching confirm must pass');

    // Edit form UI checks
    $editPage = dispatchUiRoute('administrator', $adminId, ['page' => 'edit_user', 'id' => $adminId]);
    assertSame(200, $editPage['status'], 'edit_user must return 200');
    assertTrue(
        preg_match('/<input[^>]*id="u_username"[^>]*\breadonly\b/i', $editPage['body']) !== 1,
        'edit_user #u_username must NOT be readonly'
    );
    assertTrue(str_contains($editPage['body'], 'id="u_password"'), 'edit_user must render optional #u_password');
    assertTrue(str_contains($editPage['body'], 'id="u_confirm_password"'), 'edit_user must render #u_confirm_password');
    assertTrue(str_contains($editPage['body'], 'id="u_foto"'), 'edit_user must render #u_foto');

    // DB update username, duplicate guard, all fields, and bcrypt resetPassword
    $userModel = new UserModel($pdo);
    $suffix = bin2hex(random_bytes(3));
    $u1Name = "uji_u1_{$suffix}";
    $u1New = "uji_u1_renamed_{$suffix}";
    $u2Name = "uji_u2_{$suffix}";
    $u1Id = 0;
    $u2Id = 0;

    try {
        $u1Id = $userModel->create([
            'username' => $u1Name,
            'password' => 'AwalKuat123!',
            'nama_lengkap' => 'User Satu',
            'role' => 'admin',
        ]);
        $u2Id = $userModel->create([
            'username' => $u2Name,
            'password' => 'AwalKuat123!',
            'nama_lengkap' => 'User Dua',
            'role' => 'keuangan',
        ]);

        // Reject duplicate username
        $dupCaught = false;
        try {
            $userModel->update($u1Id, ['username' => $u2Name]);
        } catch (RuntimeException) {
            $dupCaught = true;
        }
        assertTrue($dupCaught, 'UserModel::update must reject duplicate username');

        // Rename username + update profile fields + update password
        $userModel->update($u1Id, [
            'username' => $u1New,
            'nama_lengkap' => 'User Satu Baru',
            'nip' => '199912312026011001',
            'jabatan' => 'Analis Sistem',
            'unit_kerja' => 'Unit Uji',
            'instansi' => 'Basarnas Uji',
            'no_hp' => '081234567899',
            'role' => 'kepegawaian',
        ]);
        $userModel->resetPassword($u1Id, 'SandiBaru999!');

        $after = $userModel->find($u1Id);
        assertSame($u1New, $after['username'], 'username must be updated');
        assertSame('User Satu Baru', $after['nama_lengkap'], 'nama_lengkap must be updated');
        assertSame('kepegawaian', $after['role'], 'role must be updated');
        assertSame('Analis Sistem', $after['jabatan'], 'jabatan must be updated');
        assertTrue($userModel->verifyAndRehash($u1New, 'SandiBaru999!') !== null, 'New password must verify under renamed username');
        assertTrue($userModel->verifyAndRehash($u1New, 'AwalKuat123!') === null, 'Old password must stop working');
    } finally {
        if ($u1Id > 0) {
            $userModel->delete($u1Id);
        }
        if ($u2Id > 0) {
            $userModel->delete($u2Id);
        }
    }
};

$tests['test_pejabat_and_user_is_referenced_guards'] = static function (): void {
    $pdo = Database::pdo();
    $pjModel = new PejabatModel($pdo);
    $userModel = new UserModel($pdo);
    $pjId = 0;
    $docId = 0;
    $userId = 0;
    $penId = 0;

    try {
        // 1. PejabatModel::isReferenced() detects doc_signers reference
        $pjId = $pjModel->create([
            'nama_lengkap' => 'Pejabat Ref Uji',
            'nip' => '199911112026011099',
            'jabatan' => 'Jabatan Uji',
            'is_active' => 'yes',
        ]);
        assertSame(false, $pjModel->isReferenced($pjId), 'Unreferenced pejabat must return false');

        $pdo->prepare("INSERT INTO documents (judul, nomor_surat, tgl_surat, kategori, file_path, status_retensi) VALUES ('Doc Ref', 'SK-REF-99', '2096-01-01', 'Surat Keputusan', 'dummy.pdf', 'aktif')")->execute();
        $docId = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO doc_signers (id_doc, id_pejabat, status) VALUES (?, ?, 'pending')")->execute([$docId, $pjId]);

        assertSame(true, $pjModel->isReferenced($pjId), 'Pejabat in doc_signers must return isReferenced=true');

        // 2. UserModel::isReferenced() detects penomoran_surat.created_by
        $userId = $userModel->create([
            'username' => 'uji_ref_' . bin2hex(random_bytes(3)),
            'password' => 'SandiKuat123!',
            'nama_lengkap' => 'User Ref Uji',
            'role' => 'admin',
        ]);
        assertSame(false, $userModel->isReferenced($userId), 'Unreferenced user must return false');

        $pdo->prepare("INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, kategori, kode_klasifikasi, nomor_urut, status_terpakai, created_by) VALUES ('SK-UREF-99', '2096-01-01', 'Uji Ref User', 'Surat Keputusan', 'KU.04', 99, 'belum', ?)")->execute([$userId]);
        $penId = (int) $pdo->lastInsertId();
        assertSame(true, $userModel->isReferenced($userId), 'User in penomoran_surat.created_by must return isReferenced=true');
    } finally {
        if ($docId > 0) {
            $pdo->prepare('DELETE FROM doc_signers WHERE id_doc = ?')->execute([$docId]);
            $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$docId]);
        }
        if ($pjId > 0) {
            $pjModel->delete($pjId);
        }
        if ($penId > 0) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$penId]);
        }
        if ($userId > 0) {
            $userModel->delete($userId);
        }
    }
};

$failed = 0;
foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "PASS: {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL: {$name} => {$e->getMessage()}\n";
    }
}

echo "\nTotal: " . count($tests) . " tests, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
