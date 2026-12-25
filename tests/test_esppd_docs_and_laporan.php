<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

foreach ([
    '/core/Router.php',
    '/helpers/CsrfHelper.php',
    '/helpers/AuthHelper.php',
    '/helpers/DocStyleHelper.php',
    '/helpers/DateHelper.php',
    '/helpers/TerbilangHelper.php',
    '/models/AppSettingModel.php',
    '/models/DocumentCanvasModel.php',
    '/models/MasterMakModel.php',
    '/models/MasterSbuModel.php',
    '/models/PenomoranModel.php',
    '/models/PegawaiModel.php',
    '/models/PejabatModel.php',
    '/models/SppdModel.php',
    '/models/SptjmModel.php',
    '/services/DocumentCanvasService.php',
    '/services/WordExportService.php',
    '/controllers/DocCanvasApiController.php',
    '/controllers/SppdController.php',
    '/controllers/LaporanKeuanganController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch an HTTP route in an isolated PHP subprocess (captures HTTP status, headers, body).
 *
 * @param array<string, mixed> $get
 * @return array{status: int, body: string, stderr: string, location: string}
 */
function dispatchTask11Subprocess(?string $role, int $userId, array $get): array
{
    $marker = '__ESAR_TASK11_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));

    $payload = base64_encode(json_encode([
        'root' => SARSIP_ROOT,
        'role' => $role,
        'userId' => $userId,
        'csrf' => $csrf,
        'get' => $get,
        'marker' => $marker,
    ], JSON_THROW_ON_ERROR));

    $runner = <<<'PHP'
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

$_GET = $cfg['get'];
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'sarsip.test';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_ACCEPT'] = 'text/html';
$_SESSION = ['_csrf_token' => $cfg['csrf']];
if ($cfg['role'] !== null) {
    $_SESSION['auth_user'] = [
        'id_user' => (int) $cfg['userId'],
        'username' => 'test_' . $cfg['role'],
        'nama_lengkap' => 'Test ' . $cfg['role'],
        'role' => $cfg['role'],
    ];
}

register_shutdown_function(static function () use ($cfg): void {
    $code = http_response_code();
    $location = '';
    foreach (headers_list() as $hdr) {
        if (stripos($hdr, 'Location:') === 0) {
            $location = trim(substr($hdr, 9));
        }
    }
    echo "\n" . $cfg['marker'] . json_encode([
        'status' => $code === false ? 200 : $code,
        'location' => $location,
    ]);
});

ob_start();
try {
    Router::dispatch();
} finally {
    $out = (string) ob_get_clean();
    echo $out;
}
PHP;

    $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($runner) . ' ' . escapeshellarg($payload);
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes, SARSIP_ROOT);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn subprocess');
    }
    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $pos = strrpos($stdout, $marker);
    $status = 0;
    $location = '';
    $body = $stdout;
    if ($pos !== false) {
        $meta = json_decode(trim(substr($stdout, $pos + strlen($marker))), true);
        if (is_array($meta)) {
            $status = (int) ($meta['status'] ?? 0);
            $location = (string) ($meta['location'] ?? '');
        }
        $body = substr($stdout, 0, $pos);
    }

    return ['status' => $status, 'body' => $body, 'stderr' => $stderr, 'location' => $location];
}

/**
 * Render a Word-Canvas sheet partial from a resolved document contract.
 *
 * @param array<string, mixed> $doc
 */
function renderCanvasPartial(array $doc, string $mode = 'editor'): string
{
    $partial = trim((string) ($doc['partial'] ?? ''));
    assertTrue($partial !== '', 'Resolved doc must specify a partial path');
    $file = SARSIP_ROOT . '/views/' . ltrim($partial, '/') . '.php';
    assertTrue(is_file($file), "Template partial not found: {$file}");

    ob_start();
    require $file;
    return (string) ob_get_clean();
}

/**
 * Assert no [data-field-key] element uses CSS uppercase class or text-transform: uppercase.
 */
function assertNoUppercaseOnEditableFields(string $html, string $docLabel): void
{
    $dom = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('//*[@data-field-key]');
    assertTrue($nodes !== false && $nodes->length > 0, "{$docLabel} must contain editable [data-field-key] elements");

    foreach ($nodes as $node) {
        if (!$node instanceof DOMElement) {
            continue;
        }
        $key = $node->getAttribute('data-field-key');
        $cls = ' ' . $node->getAttribute('class') . ' ';
        $style = strtolower($node->getAttribute('style'));
        assertTrue(
            !str_contains($cls, ' uppercase '),
            "{$docLabel} field '{$key}' must NOT use CSS uppercase class"
        );
        assertTrue(
            !str_contains(preg_replace('/\s+/', '', $style) ?? '', 'text-transform:uppercase'),
            "{$docLabel} field '{$key}' must NOT use inline text-transform: uppercase"
        );
    }
}

/**
 * Extract word/document.xml and word/styles.xml from a .docx file.
 *
 * @return array{document: string, styles: string}
 */
function readDocxXml(string $path): array
{
    assertTrue(is_file($path) && filesize($path) > 0, "Generated .docx missing or empty: {$path}");
    $zip = new ZipArchive();
    assertSame(true, $zip->open($path) === true, "Generated .docx is not a valid ZIP archive: {$path}");
    $docXml = (string) $zip->getFromName('word/document.xml');
    $stylesXml = (string) $zip->getFromName('word/styles.xml');
    $zip->close();
    assertTrue($docXml !== '', "word/document.xml must not be empty: {$path}");
    return ['document' => $docXml, 'styles' => $stylesXml];
}

/**
 * @param array<string, mixed> $fixtures
 * @return array<string, mixed>
 */
function createTask11Fixtures(PDO $pdo): array
{
    $backupSettings = $pdo->query('SELECT * FROM app_settings ORDER BY id ASC LIMIT 1')->fetch();
    assertTrue(is_array($backupSettings), 'app_settings row must exist');

    $marker = 'T11_' . bin2hex(random_bytes(3));
    $ids = [
        'marker' => $marker,
        'backup_settings' => $backupSettings,
        'pegawai' => [],
        'pejabat' => [],
        'mak' => [],
        'sbu' => [],
        'penomoran' => [],
        'sppd' => [],
        'sptjm' => [],
        'tmp_files' => [],
    ];

    // Insert 3 pejabat (SPT, PPK, Bendahara)
    $insPj = $pdo->prepare('INSERT INTO pejabat (nama_lengkap, nip, jabatan, is_active) VALUES (?, ?, ?, ?)');
    foreach ([
        ['spt', "Pimpinan {$marker}", '197001011995011001', 'Kepala Kantor Pencarian dan Pertolongan Kendari'],
        ['ppk', "Pejabat PPK {$marker}", '197802022000031002', 'Pejabat Pembuat Komitmen'],
        ['bendahara', "Bendahara {$marker}", '198503032008012003', 'Bendahara Pengeluaran'],
    ] as [$k, $nama, $nip, $jab]) {
        $insPj->execute([$nama, $nip, $jab, 'yes']);
        $ids['pejabat'][$k] = (int) $pdo->lastInsertId();
    }

    // Update app_settings temporarily for deterministic SATKER/DIPA/PPK/Bendahara tests
    $pdo->prepare(
        'UPDATE app_settings SET
            kode_unit_pencipta = ?, kota_instansi = ?, kode_satker = ?,
            tgl_dipa = ?, nomor_dipa = ?, id_pejabat_ppk = ?, id_pejabat_bendahara = ?,
            sptjm_kode_klas = ?, sptjm_start_urut = ?
         WHERE id = ?'
    )->execute([
        'SARKDI',
        'Kendari',
        '614816',
        '2096-12-01',
        "SP DIPA- 107.01.1.614816/{$marker}",
        $ids['pejabat']['ppk'],
        $ids['pejabat']['bendahara'],
        'KU.006',
        1,
        (int) $backupSettings['id'],
    ]);

    // Insert 12 pegawai (matching IMG_4815 12 personil / IMG_4814 9 penerima)
    $insPeg = $pdo->prepare(
        'INSERT INTO pegawai (nama_lengkap, nip, jabatan, unit_kerja, pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    for ($i = 1; $i <= 12; $i++) {
        $nip = sprintf('1990%02d%02d2015011%03d', ($i % 12) + 1, $i, $i);
        $tglLahir = sprintf('199%d-%02d-%02d', $i % 10, ($i % 12) + 1, min(28, $i + 5));
        $insPeg->execute([
            "Personil_{$marker}_P{$i}",
            $nip,
            $i === 1 ? 'Rescuer Penyelia' : "Rescuer {$i}",
            'Kantor Pencarian dan Pertolongan Kelas A Kendari',
            $i === 1 ? 'Penata Muda (III/a)' : 'Pengatur Tk. I (II/d)',
            $i === 1 ? 'B' : 'C',
            $tglLahir,
            sprintf('0123456789%02d', $i),
            'BRI',
        ]);
        $ids['pegawai'][$i] = (int) $pdo->lastInsertId();
    }

    // Insert MAK & SBU
    $makModel = new MasterMakModel($pdo);
    $idMak = $makModel->create([
        'kode_akun' => "3948.QHC.001.411.524111",
        'kode_mak' => '524111',
        'uraian' => "Belanja Perjalanan Biasa {$marker}",
        'tahun_anggaran' => 2097,
        'pagu_anggaran' => '50000000',
        'is_active' => 1,
    ]);
    $ids['mak'][] = $idMak;

    $sbuModel = new MasterSbuModel($pdo);
    $idSbuOps = $sbuModel->create([
        'tipe_tarif' => MasterSbuModel::TIPE_UANG_SAKU,
        'kategori_kegiatan' => 'operasi_sar',
        'nama_tarif' => "Uang Saku Lapangan {$marker}",
        'uang_harian' => '260000',
        'tahun_anggaran' => 2097,
        'is_active' => 1,
    ]);
    $idSbuKota = $sbuModel->create([
        'tipe_tarif' => MasterSbuModel::TIPE_JALDIS_KOTA,
        'nama_tarif' => "Kota Baubau {$marker}",
        'provinsi' => 'Sulawesi Tenggara',
        'kota_tujuan' => 'Baubau',
        'uang_harian' => '370000',
        'uang_penginapan' => '650000',
        'uang_transport' => '450000',
        'tahun_anggaran' => 2097,
        'is_active' => 1,
    ]);
    $ids['sbu'][] = $idSbuOps;
    $ids['sbu'][] = $idSbuKota;

    $sppdModel = new SppdModel($pdo);

    // Kolektif trip in 2097: 12 participants, 9 ikut_biaya=1 summing to EXACTLY Rp 1.820.000 (5*260000 + 4*130000), 3 ikut_biaya=0
    $pesertaKolektif = [];
    for ($i = 1; $i <= 12; $i++) {
        $ikut = $i <= 9 ? 1 : 0;
        $satuan = $i <= 5 ? 260000 : 130000;
        $pesertaKolektif[] = [
            'id_pegawai' => $ids['pegawai'][$i],
            'peran' => $i === 1 ? 'utama' : 'pengikut',
            'ikut_biaya' => $ikut,
            'id_sbu_tarif' => $ikut ? $idSbuOps : null,
            'jumlah_hari' => 1,
            'jumlah_malam' => 0,
            'uang_harian_satuan' => $ikut ? $satuan : 999000, // server must zero out ikut_biaya=0
            'biaya_penginapan' => 0,
            'biaya_transport' => 0,
            'biaya_lain' => 0,
            'keterangan' => $ikut ? "Tim Lapangan {$i}" : "Pengikut Tanpa Biaya {$i}",
        ];
    }

    $idKolektif = $sppdModel->saveWithPeserta([
        'jenis_spd' => 'kolektif',
        'kategori_kegiatan' => 'operasi_sar',
        'nomor_spt' => "SPRIN-314/OPS.02.01/IX/SARKDI-2097-{$marker}",
        'nomor_spd' => '', // Must default to nomor_spt
        'tgl_spt' => '2097-09-10',
        'dasar_spt' => "Surat Permintaan Bantuan Operasi SAR Nomor B-001/{$marker}",
        'tembusan_spt' => "1. Arsip\n2. Bendahara Pengeluaran",
        'lembar_ke' => '1',
        'kode_no' => 'KP.01',
        'maksud_perjalanan' => "Operasi SAR Kecelakaan Kapal di Perairan Konawe {$marker}",
        'alat_angkutan' => 'RIB 02 Kendari',
        'tempat_berangkat' => 'Kendari',
        'tempat_tujuan' => 'Perairan Konawe',
        'tgl_berangkat' => '2097-09-10',
        'tgl_kembali' => '2097-09-10',
        'tgl_dikeluarkan' => '2097-09-10',
        'id_mak' => $idMak,
        'id_pejabat_spt' => $ids['pejabat']['spt'],
        'id_pejabat_ppk' => $ids['pejabat']['ppk'],
        'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
        'keterangan_lain' => 'Melaksanakan tugas dengan penuh tanggung jawab',
        'status' => 'selesai',
    ], $pesertaKolektif, 1, false);
    $ids['sppd']['kolektif'] = $idKolektif;

    // Mandiri trip in 2097
    $idMandiri = $sppdModel->saveWithPeserta([
        'jenis_spd' => 'mandiri',
        'kategori_kegiatan' => 'jaldis_umum',
        'nomor_spt' => "SPRIN-002/UM.01/X/SARKDI-2097-{$marker}",
        'nomor_spd' => "SPD-TRIP-002/{$marker}",
        'tgl_spt' => '2097-10-05',
        'dasar_spt' => "Undangan Rapat Koordinasi {$marker}",
        'maksud_perjalanan' => "Koordinasi Pos SAR Baubau {$marker}",
        'alat_angkutan' => 'Kapal Cepat',
        'tempat_berangkat' => 'Kendari',
        'tempat_tujuan' => 'Baubau',
        'id_sbu_kota' => $idSbuKota,
        'tgl_berangkat' => '2097-10-06',
        'tgl_kembali' => '2097-10-07',
        'tgl_dikeluarkan' => '2097-10-05',
        'id_mak' => $idMak,
        'id_pejabat_spt' => $ids['pejabat']['spt'],
        'id_pejabat_ppk' => $ids['pejabat']['ppk'],
        'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
        'status' => 'aktif',
    ], [
        [
            'id_pegawai' => $ids['pegawai'][1],
            'peran' => 'utama',
            'nomor_spd_peserta' => "SPD-PESERTA-99/{$marker}",
            'ikut_biaya' => 1,
            'id_sbu_tarif' => $idSbuKota,
            'jumlah_hari' => 2,
            'jumlah_malam' => 1,
            'uang_harian_satuan' => 370000,
            'biaya_penginapan' => 650000,
            'biaya_transport' => 450000,
            'biaya_lain' => 50000,
            'keterangan' => 'Pelaksana Utama',
        ],
    ], 1, false);
    $ids['sppd']['mandiri'] = $idMandiri;

    return $ids;
}

/**
 * @param array<string, mixed> $ids
 */
function cleanupTask11Fixtures(PDO $pdo, array $ids): void
{
    foreach ($ids['tmp_files'] ?? [] as $f) {
        if (is_string($f) && is_file($f)) {
            @unlink($f);
        }
    }

    $sppdIds = array_values(array_filter(array_map('intval', $ids['sppd'] ?? [])));
    if ($sppdIds !== []) {
        $ph = implode(',', array_fill(0, count($sppdIds), '?'));
        $pdo->prepare("DELETE FROM document_canvas_drafts WHERE doc_type LIKE 'sppd_%' AND ref_id IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_sptjm WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_peserta WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_perjalanan WHERE id_sppd IN ($ph)")->execute($sppdIds);
    }

    $pdo->exec('DELETE FROM sppd_sptjm_sequences WHERE tahun IN (2097, 2098)');

    if (!empty($ids['sbu'])) {
        $ph = implode(',', array_fill(0, count($ids['sbu']), '?'));
        $pdo->prepare("DELETE FROM master_sbu WHERE id_sbu IN ($ph)")->execute(array_values($ids['sbu']));
    }
    if (!empty($ids['mak'])) {
        $ph = implode(',', array_fill(0, count($ids['mak']), '?'));
        $pdo->prepare("DELETE FROM master_akun_mak WHERE id_mak IN ($ph)")->execute(array_values($ids['mak']));
    }
    if (!empty($ids['pegawai'])) {
        $ph = implode(',', array_fill(0, count($ids['pegawai']), '?'));
        $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai IN ($ph)")->execute(array_values($ids['pegawai']));
    }
    if (!empty($ids['pejabat'])) {
        $ph = implode(',', array_fill(0, count($ids['pejabat']), '?'));
        $pdo->prepare("DELETE FROM pejabat WHERE id_pejabat IN ($ph)")->execute(array_values($ids['pejabat']));
    }

    if (isset($ids['backup_settings']) && is_array($ids['backup_settings'])) {
        $bs = $ids['backup_settings'];
        $pdo->prepare(
            'UPDATE app_settings SET
                kode_unit_pencipta = ?, kota_instansi = ?, kode_satker = ?,
                tgl_dipa = ?, nomor_dipa = ?, id_pejabat_ppk = ?, id_pejabat_bendahara = ?,
                sptjm_kode_klas = ?, sptjm_start_urut = ?
             WHERE id = ?'
        )->execute([
            $bs['kode_unit_pencipta'],
            $bs['kota_instansi'],
            $bs['kode_satker'],
            $bs['tgl_dipa'],
            $bs['nomor_dipa'],
            $bs['id_pejabat_ppk'],
            $bs['id_pejabat_bendahara'],
            $bs['sptjm_kode_klas'],
            $bs['sptjm_start_urut'],
            (int) $bs['id'],
        ]);
    }
}

$tests = [];

$tests['test_spd_kolektif_matches_img4815_structure_and_spelling'] = static function (): void {
    $pdo = Database::pdo();
    $ids = createTask11Fixtures($pdo);
    try {
        // All 6 E-SPPD handlers must report ready immediately via hasHandler()
        foreach (['sppd_spt', 'sppd_spd_kolektif', 'sppd_mandiri', 'sppd_uang_saku', 'sppd_rincian_biaya', 'sppd_sptjm'] as $dt) {
            assertTrue(DocumentCanvasService::hasHandler($dt), "DocumentCanvasService::hasHandler('{$dt}') must return true");
        }

        $idKolektif = (int) $ids['sppd']['kolektif'];
        $detail = (new SppdModel($pdo))->findDetail($idKolektif);
        assertTrue(is_array($detail) && count($detail['peserta']) === 12, 'Kolektif fixture must have 12 peserta');

        // Resolve & render sppd_spd_kolektif
        $doc = DocumentCanvasService::resolve('sppd_spd_kolektif', $idKolektif, 0, $pdo);
        $html = renderCanvasPartial($doc, 'editor');

        assertTrue(str_contains($html, 'Badan Nasional Pencarian dan Pertolongan'), 'Must contain Badan Nasional Pencarian dan Pertolongan');
        assertTrue(str_contains($html, 'Kantor Pencarian dan Pertolongan Kendari'), 'Must contain Kantor Pencarian dan Pertolongan Kendari');
        assertTrue(stripos($html, 'Pertongan') === false, 'Must NOT contain typo "Pertongan"');
        assertTrue(str_contains($html, 'SURAT PERJALANAN DINAS (SPD)'), 'Must contain SPD title');
        assertTrue(str_contains($html, 'Lembar Ke'), 'Must contain Lembar Ke');
        assertTrue(str_contains($html, 'Kode No'), 'Must contain Kode No');
        assertTrue(str_contains($html, (string) $detail['nomor_spt']), 'nomor_spd default must fall back to nomor_spt');

        // Verify all 10 numbered points present
        for ($n = 1; $n <= 10; $n++) {
            assertTrue(preg_match('/\b' . $n . '\./', $html) === 1, "SPD Kolektif must contain row {$n}.");
        }

        // Verify row 8 uses stable id_peserta-based data-field-key (NEVER positional index) and includes ikut_biaya=0
        foreach ($detail['peserta'] as $idx => $p) {
            $pid = (int) $p['id_peserta'];
            assertTrue(str_contains($html, "data-field-key=\"peserta_{$pid}_nama\""), "Missing stable key peserta_{$pid}_nama");
            assertTrue(str_contains($html, "data-field-key=\"peserta_{$pid}_tgl_lahir\""), "Missing stable key peserta_{$pid}_tgl_lahir");
            assertTrue(str_contains($html, "data-field-key=\"peserta_{$pid}_keterangan\""), "Missing stable key peserta_{$pid}_keterangan");
            assertTrue(str_contains($html, (string) $p['nama_lengkap']), "All peserta including ikut_biaya=0 must appear in SPD Kolektif ({$p['nama_lengkap']})");
            assertTrue(!str_contains($html, "data-field-key=\"peserta_{$idx}_nama\""), "Must NOT use positional index key peserta_{$idx}_nama");
        }

        // Check 2-column grid displays numbers 1..12
        assertTrue(str_contains($html, '>6<') || str_contains($html, '6.'), 'Left column must contain item 6');
        assertTrue(str_contains($html, '>12<') || str_contains($html, '12.'), 'Right column must contain item 12');

        assertNoUppercaseOnEditableFields($html, 'sppd_spd_kolektif');

        // Also smoke-check sppd_spt renders required sections & all 12 participants
        $sptDoc = DocumentCanvasService::resolve('sppd_spt', $idKolektif, 0, $pdo);
        $sptHtml = renderCanvasPartial($sptDoc, 'editor');
        assertTrue(str_contains($sptHtml, 'SURAT PERINTAH'), 'SPT must contain SURAT PERINTAH');
        assertTrue(str_contains($sptHtml, 'Dasar'), 'SPT must contain Dasar');
        assertTrue(str_contains($sptHtml, 'MEMERINTAHKAN'), 'SPT must contain MEMERINTAHKAN');
        assertTrue(str_contains($sptHtml, 'Kepada'), 'SPT must contain Kepada');
        assertTrue(str_contains($sptHtml, 'Untuk'), 'SPT must contain Untuk');
        assertTrue(str_contains($sptHtml, 'Tembusan'), 'SPT must contain optional Tembusan when filled');
        assertTrue(str_contains($sptHtml, "Personil_{$ids['marker']}_P12"), 'SPT must include ikut_biaya=0 participant');
        $p12Id = (int) $detail['peserta'][11]['id_peserta'];
        assertTrue(str_contains($sptHtml, "data-field-key=\"peserta_{$p12Id}_nama\""), 'SPT must use id_peserta-based key');
        assertNoUppercaseOnEditableFields($sptHtml, 'sppd_spt');
    } finally {
        cleanupTask11Fixtures($pdo, $ids);
    }
};

$tests['test_sppd_mandiri_renders_two_sheets_with_visum'] = static function (): void {
    $pdo = Database::pdo();
    $ids = createTask11Fixtures($pdo);
    try {
        $idMandiri = (int) $ids['sppd']['mandiri'];
        $idKolektif = (int) $ids['sppd']['kolektif'];
        $mDetail = (new SppdModel($pdo))->findDetail($idMandiri);
        $kDetail = (new SppdModel($pdo))->findDetail($idKolektif);
        $utamaId = (int) $mDetail['peserta'][0]['id_peserta'];

        $doc = DocumentCanvasService::resolve('sppd_mandiri', $idMandiri, $utamaId, $pdo);
        $html = renderCanvasPartial($doc, 'editor');

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xpath = new DOMXPath($dom);

        $sheets = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " page-sheet ")]');
        assertSame(2, $sheets !== false ? $sheets->length : 0, 'SPPD Mandiri must render exactly 2 .page-sheet elements (Page 1 SPD + Page 2 Visum)');

        assertTrue(str_contains($html, "SPD-PESERTA-99/{$ids['marker']}"), 'nomor_spd_peserta must take precedence over nomor_spd/nomor_spt');
        assertTrue(str_contains($html, '8. Pengikut') || str_contains($html, 'Pengikut'), 'Page 1 must contain row 8 Pengikut');

        // Verify Visum Blocks I–VII
        foreach (['I.', 'II.', 'III.', 'IV.', 'V.', 'VI.', 'VII.'] as $roman) {
            assertTrue(str_contains($html, $roman), "Lembar Visum must contain block {$roman}");
        }
        assertTrue(str_contains($html, 'PERHATIAN'), 'Lembar Visum Block VII must contain PERHATIAN');
        assertNoUppercaseOnEditableFields($html, 'sppd_mandiri');

        // Verify Rincian Biaya per participant (mandiri)
        $rbDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idMandiri, $utamaId, $pdo);
        $rbHtml = renderCanvasPartial($rbDoc, 'editor');
        assertTrue(str_contains($rbHtml, 'RINCIAN BIAYA PERJALANAN DINAS'), 'Rincian Biaya must contain heading');
        assertTrue(str_contains($rbHtml, 'PERHITUNGAN SPD RAMPUNG'), 'Rincian Biaya must contain PERHITUNGAN SPD RAMPUNG');
        assertTrue(str_contains($rbHtml, 'Rp 1.890.000'), 'Mandiri total (740k + 650k + 450k + 50k) must format as Rp 1.890.000');
        assertTrue(str_contains($rbHtml, TerbilangHelper::rupiah(1890000)), 'Rincian Biaya must contain terbilang');
        assertTrue(str_contains($rbHtml, 'Yang Menerima'), 'Rincian Biaya must contain Yang Menerima');
        assertTrue(str_contains($rbHtml, 'Bendahara Pengeluaran'), 'Rincian Biaya must contain Bendahara Pengeluaran');
        assertNoUppercaseOnEditableFields($rbHtml, 'sppd_rincian_biaya');

        // Verify Rincian Biaya Daftar Nominatif Gabungan (sub_id = 0) excludes ikut_biaya=0
        $nomDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, 0, $pdo);
        $nomHtml = renderCanvasPartial($nomDoc, 'editor');
        assertTrue(str_contains($nomHtml, 'DAFTAR NOMINATIF'), 'sub_id=0 must render Daftar Nominatif Gabungan');
        assertTrue(str_contains($nomHtml, 'Rp 1.820.000'), 'Daftar Nominatif must show total Rp 1.820.000');
        assertTrue(!str_contains($nomHtml, "Personil_{$ids['marker']}_P10"), 'Daftar Nominatif must exclude ikut_biaya=0');
        assertNoUppercaseOnEditableFields($nomHtml, 'sppd_rincian_biaya_nominatif');

        // Verify Rincian Biaya for ikut_biaya=0 participant shows clean warning (hidden on print/PDF) & Rp 0
        $zeroPesertaId = (int) $kDetail['peserta'][10]['id_peserta'];
        $rbZeroDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, $zeroPesertaId, $pdo);
        $rbZeroHtml = renderCanvasPartial($rbZeroDoc, 'editor');
        assertTrue(str_contains($rbZeroHtml, 'Rp 0'), 'ikut_biaya=0 Rincian Biaya must compute Rp 0');
        assertTrue(stripos($rbZeroHtml, 'tidak ikut biaya') !== false || stripos($rbZeroHtml, 'dikecualikan') !== false, 'Must warn cleanly for ikut_biaya=0');
        assertTrue(preg_match('/<div[^>]*class="[^"]*\bno-print\b[^"]*"[^>]*>.*?tidak ikut biaya/s', $rbZeroHtml) === 1, 'ikut_biaya=0 warning banner must carry no-print class');
    } finally {
        cleanupTask11Fixtures($pdo, $ids);
    }
};

$tests['test_uang_saku_excludes_ikut_biaya_zero_and_matches_total'] = static function (): void {
    $pdo = Database::pdo();
    $ids = createTask11Fixtures($pdo);
    try {
        $idKolektif = (int) $ids['sppd']['kolektif'];
        $detail = (new SppdModel($pdo))->findDetail($idKolektif);
        assertSame(1820000.0, (float) $detail['total_biaya'], 'Fixture total_biaya must equal 1820000');

        $doc = DocumentCanvasService::resolve('sppd_uang_saku', $idKolektif, 0, $pdo);
        $html = renderCanvasPartial($doc, 'editor');

        // 3 participants with ikut_biaya=0 must NOT appear
        for ($i = 10; $i <= 12; $i++) {
            assertTrue(
                !str_contains($html, "Personil_{$ids['marker']}_P{$i}"),
                "ikut_biaya=0 participant P{$i} must be excluded from Uang Saku"
            );
        }
        // 9 participants with ikut_biaya=1 MUST appear with stable id_peserta keys
        for ($i = 1; $i <= 9; $i++) {
            $p = $detail['peserta'][$i - 1];
            $pid = (int) $p['id_peserta'];
            assertTrue(str_contains($html, (string) $p['nama_lengkap']), "Participant P{$i} must appear in Uang Saku");
            assertTrue(str_contains($html, "data-field-key=\"peserta_{$pid}_nama\""), "Uang Saku must use peserta_{$pid}_nama key");
        }

        // Check header metadata & columns
        assertTrue(str_contains($html, 'TA'), 'Must contain TA');
        assertTrue(str_contains($html, 'Mata Anggaran'), 'Must contain Mata Anggaran');
        assertTrue(str_contains($html, '3948.QHC.001.411.524111'), 'Must contain kode_akun');
        assertTrue(str_contains($html, 'Sesuai SPRINT Nomor'), 'Must contain Sesuai SPRINT Nomor');
        foreach (['NAMA/NIP', 'JUMLAH HARI', 'PENERIMAAN PERHARI', 'JUMLAH YANG DITERIMA', 'NO.REKENING'] as $col) {
            assertTrue(str_contains($html, $col), "Uang Saku table must contain column {$col}");
        }
        assertTrue(str_contains($html, 'Rp 1.820.000'), 'Total must match sppd_perjalanan.total_biaya formatted Rp 1.820.000');
        assertTrue(str_contains($html, TerbilangHelper::rupiah(1820000)), 'Must include terbilang rupiah');
        assertTrue(str_contains($html, 'Pejabat Pembuat Komitmen'), 'Must include PPK signature');
        assertTrue(str_contains($html, 'BENDAHARA PENGELUARAN'), 'Must include Bendahara signature');
        assertNoUppercaseOnEditableFields($html, 'sppd_uang_saku');
    } finally {
        cleanupTask11Fixtures($pdo, $ids);
    }
};

$tests['test_sptjm_verbatim_text_and_docx_export'] = static function (): void {
    $pdo = Database::pdo();
    $ids = createTask11Fixtures($pdo);
    try {
        $idKolektif = (int) $ids['sppd']['kolektif'];
        $idMandiri = (int) $ids['sppd']['mandiri'];
        $mDetail = (new SppdModel($pdo))->findDetail($idMandiri);
        $utamaId = (int) $mDetail['peserta'][0]['id_peserta'];

        // Generate SPTJM with flat PPN/PPH (must NOT alter gross jumlah 1820000)
        $sptjm = (new SptjmModel($pdo))->generateForSppd($idKolektif, 1, [
            'tgl_sptjm' => '2097-09-12',
            'ppn' => '15000',
            'pph' => '10000',
        ]);
        $ids['sptjm'][] = (int) $sptjm['id_sptjm'];
        assertSame(1820000.0, (float) $sptjm['jumlah'], 'SPTJM gross jumlah must remain 1820000');

        $sptjmDoc = DocumentCanvasService::resolve('sppd_sptjm', $idKolektif, 0, $pdo);
        $html = renderCanvasPartial($sptjmDoc, 'editor');

        assertTrue(str_contains($html, 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'), 'Must contain SPTJM title');
        assertTrue(str_contains($html, (string) $sptjm['nomor_sptjm']), 'Must contain generated nomor_sptjm');
        assertTrue(str_contains($html, 'Nama Satuan Kerja'), 'Must contain Nama Satuan Kerja');
        assertTrue(str_contains($html, 'Kode Satuan Kerja'), 'Must contain Kode Satuan Kerja');
        assertTrue(str_contains($html, '614816'), 'Must contain kode_satker');
        assertTrue(str_contains($html, 'Tanggal dan Nomor DIPA'), 'Must contain Tanggal dan Nomor DIPA');
        assertTrue(str_contains($html, 'Klasifikasi Anggaran'), 'Must contain Klasifikasi Anggaran');
        assertTrue(str_contains($html, '3948.QHC.001.411.524111'), 'Item 4 must contain kode_akun');

        // Verbatim spec §9.5 sentences
        assertTrue(str_contains($html, 'bertanggung jawab secara formal dan material'), 'Must contain verbatim formal & material sentence');
        assertTrue(str_contains($html, 'bukti-bukti pengeluaran anggaran'), 'Must contain verbatim bukti-bukti pengeluaran anggaran');
        assertTrue(str_contains($html, 'Demikian surat pernyataan ini dibuat dengan sebenarnya.'), 'Must contain verbatim closing sentence');
        assertTrue(str_contains($html, 'Pajak yang di pungut bendahara pengeluaran'), 'Must contain exact tax column group label');
        assertTrue(str_contains($html, 'Rp 1.820.000'), 'Gross JUMLAH must show Rp 1.820.000 (not net of tax)');
        assertTrue(!str_contains($html, '1.795.000'), 'Must NOT subtract PPN/PPH from gross JUMLAH');
        assertTrue(str_contains($html, '15.000'), 'Must show PPN 15.000');
        assertTrue(str_contains($html, '10.000'), 'Must show PPH 10.000');
        assertTrue(str_contains($html, 'Pejabat Pembuat Komitmen'), 'Must contain PPK signature block');
        assertNoUppercaseOnEditableFields($html, 'sppd_sptjm');

        // Export ALL 6 doc_types (plus nominatif sub_id=0) to valid .docx with override + style propagation
        $exportTargets = [
            ['sppd_spt', $idKolektif, 0, 'dasar', 'OVR_SPT_UNIK', ['SURAT PERINTAH']],
            ['sppd_spd_kolektif', $idKolektif, 0, 'maksud_perjalanan', 'OVR_SPD_KOL_UNIK', ['Pertolongan', 'SURAT PERJALANAN DINAS']],
            ['sppd_mandiri', $idMandiri, $utamaId, 'maksud_perjalanan', 'OVR_SPPD_MND_UNIK', ['PERHATIAN', "SPD-PESERTA-99/{$ids['marker']}"]],
            ['sppd_uang_saku', $idKolektif, 0, 'title_line_2', 'OVR_US_UNIK', ['1.820.000', 'BENDAHARA PENGELUARAN']],
            ['sppd_rincian_biaya', $idMandiri, $utamaId, 'nomor_spd_lampiran', 'OVR_RB_SINGLE_UNIK', ['PERHITUNGAN SPD RAMPUNG', '1.890.000']],
            ['sppd_rincian_biaya', $idKolektif, 0, 'maksud_perjalanan', 'OVR_RB_NOM_MAKSUD_UNIK', ['DAFTAR NOMINATIF', '1.820.000']],
            ['sppd_sptjm', $idKolektif, 0, 'uraian', 'OVR_SPTJM_UNIK', ['bertanggung jawab secara formal dan material', '1.820.000']],
        ];

        $model = new DocumentCanvasModel($pdo);
        // Verify nominatif default maksud_perjalanan appears in .docx before override
        $nomBaseDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, 0, $pdo);
        $nomBaseOut = sys_get_temp_dir() . '/esar_t11_nom_base_' . bin2hex(random_bytes(4)) . '.docx';
        $ids['tmp_files'][] = $nomBaseOut;
        WordExportService::exportDocx($nomBaseDoc, $nomBaseOut);
        $nomBaseXml = readDocxXml($nomBaseOut);
        assertTrue(
            str_contains($nomBaseXml['document'], "Operasi SAR Kecelakaan Kapal di Perairan Konawe {$ids['marker']}"),
            'Nominatif .docx must emit default maksud_perjalanan'
        );

        foreach ($exportTargets as [$dt, $ref, $sub, $ovrKey, $ovrVal, $mustContain]) {
            $baseDoc = DocumentCanvasService::resolve($dt, $ref, $sub, $pdo);
            $model->save(
                $dt,
                $ref,
                $sub,
                [$ovrKey => $ovrVal],
                ['global' => ['fontFamily' => 'Times New Roman', 'fontSizePt' => 11.5, 'lineHeight' => 1.25]],
                (string) $baseDoc['source_hash'],
                0,
                1
            );
            $resolvedWithDraft = DocumentCanvasService::resolve($dt, $ref, $sub, $pdo);
            $outPath = sys_get_temp_dir() . "/esar_t11_{$dt}_{$sub}_" . bin2hex(random_bytes(4)) . '.docx';
            $ids['tmp_files'][] = $outPath;

            WordExportService::exportDocx($resolvedWithDraft, $outPath);
            $xml = readDocxXml($outPath);
            assertTrue(str_contains($xml['document'], $ovrVal), "{$dt} (sub={$sub}) .docx must contain override '{$ovrVal}'");
            assertTrue(
                str_contains($xml['document'], 'Times New Roman') || str_contains($xml['styles'], 'Times New Roman'),
                "{$dt} .docx must apply global Times New Roman"
            );
            assertTrue(
                str_contains($xml['document'], 'w:sz w:val="23"') || str_contains($xml['styles'], 'w:sz w:val="23"'),
                "{$dt} .docx must apply global fontSizePt 11.5 (23 half-pts)"
            );
            foreach ($mustContain as $needle) {
                assertTrue(str_contains($xml['document'], $needle), "{$dt} .docx must contain '{$needle}'");
            }
            if ($dt === 'sppd_spd_kolektif') {
                assertTrue(stripos($xml['document'], 'Pertongan') === false, 'SPD Kolektif .docx must NOT contain typo Pertongan');
            }
            if ($dt === 'sppd_uang_saku') {
                assertTrue(!str_contains($xml['document'], "Personil_{$ids['marker']}_P12"), 'Uang Saku .docx must exclude ikut_biaya=0');
            }
        }

        // Verify .doc-canvas-edited highlight persists on reload for rincian_biaya & sptjm footer/detail fields
        $kDetail = (new SppdModel($pdo))->findDetail($idKolektif);
        $firstKId = (int) $kDetail['peserta'][0]['id_peserta'];
        $rbNomCur = DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, 0, $pdo);
        $model->save('sppd_rincian_biaya', $idKolektif, 0, [
            "peserta_{$firstKId}_uang_harian" => 'Rp 270.000',
            "peserta_{$firstKId}_jumlah" => 'Rp 270.000',
            'total_jumlah' => 'Rp 1.830.000',
            'ttd_ppk_nama' => 'PPK Override',
            'ttd_bendahara_nip' => 'NIP. 999',
        ], [], (string) $rbNomCur['source_hash'], (int) $rbNomCur['rev'], 1);
        $rbNomHtml = renderCanvasPartial(DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, 0, $pdo), 'editor');
        foreach (["peserta_{$firstKId}_uang_harian", "peserta_{$firstKId}_jumlah", 'total_jumlah', 'ttd_ppk_nama', 'ttd_bendahara_nip'] as $k) {
            assertTrue(preg_match('/data-field-key="' . preg_quote($k, '/') . '"[^>]*class="[^"]*\bdoc-canvas-edited\b/', $rbNomHtml) === 1, "Nominatif field '{$k}' must render doc-canvas-edited when overridden");
        }

        $rbSingleCur = DocumentCanvasService::resolve('sppd_rincian_biaya', $idMandiri, $utamaId, $pdo);
        $model->save('sppd_rincian_biaya', $idMandiri, $utamaId, [
            'rincian_uh_jml' => 'Rp 750.000',
            'total_jumlah' => 'Rp 1.900.000',
            'dibayar_sejumlah' => 'Rp 1.900.000',
            'rampung_sisa' => 'Rp 10.000',
            'ttd_ppk_nama' => 'PPK Single',
        ], [], (string) $rbSingleCur['source_hash'], (int) $rbSingleCur['rev'], 1);
        $rbSingleHtml = renderCanvasPartial(DocumentCanvasService::resolve('sppd_rincian_biaya', $idMandiri, $utamaId, $pdo), 'editor');
        foreach (['rincian_uh_jml', 'total_jumlah', 'dibayar_sejumlah', 'rampung_sisa', 'ttd_ppk_nama'] as $k) {
            assertTrue(preg_match('/data-field-key="' . preg_quote($k, '/') . '"[^>]*class="[^"]*\bdoc-canvas-edited\b/', $rbSingleHtml) === 1, "Single Rincian field '{$k}' must render doc-canvas-edited when overridden");
        }

        $sptjmCur = DocumentCanvasService::resolve('sppd_sptjm', $idKolektif, 0, $pdo);
        $model->save('sppd_sptjm', $idKolektif, 0, [
            'total_jumlah' => 'Rp 1.825.000',
            'total_ppn' => 'Rp 20.000',
            'total_pph' => 'Rp 12.000',
        ], [], (string) $sptjmCur['source_hash'], (int) $sptjmCur['rev'], 1);
        $sptjmEditedHtml = renderCanvasPartial(DocumentCanvasService::resolve('sppd_sptjm', $idKolektif, 0, $pdo), 'editor');
        foreach (['total_jumlah', 'total_ppn', 'total_pph'] as $k) {
            assertTrue(preg_match('/data-field-key="' . preg_quote($k, '/') . '"[^>]*class="[^"]*\bdoc-canvas-edited\b/', $sptjmEditedHtml) === 1, "SPTJM footer field '{$k}' must render doc-canvas-edited when overridden");
        }

        // Verify doc_canvas page renders HTTP 200 for keuangan and 403 for admin/kepegawaian, plus @page orientation CSS
        $okCanvas = dispatchTask11Subprocess('keuangan', 3, [
            'page' => 'doc_canvas',
            'doc_type' => 'sppd_sptjm',
            'ref_id' => $idKolektif,
            'sub_id' => 0,
        ]);
        assertSame(200, $okCanvas['status'], 'keuangan must access SPPD doc_canvas (200), got: ' . $okCanvas['status']);
        assertTrue(str_contains($okCanvas['body'], 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'), 'doc_canvas HTML must render SPTJM sheet');
        assertTrue(!str_contains($okCanvas['body'], 'size: A4 landscape'), 'Portrait SPPD doc_canvas must NOT emit landscape @page rule');

        $okLandscape = dispatchTask11Subprocess('keuangan', 3, [
            'page' => 'doc_canvas',
            'doc_type' => 'sppd_spd_kolektif',
            'ref_id' => $idKolektif,
            'sub_id' => 0,
        ]);
        assertSame(200, $okLandscape['status'], 'keuangan must access landscape SPD Kolektif doc_canvas (200)');
        assertTrue(str_contains($okLandscape['body'], '@page { size: A4 landscape'), 'Landscape doc_canvas must emit @page { size: A4 landscape rule');

        $denyAdmin = dispatchTask11Subprocess('admin', 4, [
            'page' => 'doc_canvas',
            'doc_type' => 'sppd_sptjm',
            'ref_id' => $idKolektif,
            'sub_id' => 0,
        ]);
        assertSame(403, $denyAdmin['status'], 'admin must get 403 on SPPD doc_canvas');
    } finally {
        cleanupTask11Fixtures($pdo, $ids);
    }
};

$tests['test_laporan_keuangan_filters_accurately'] = static function (): void {
    $pdo = Database::pdo();
    $ids = createTask11Fixtures($pdo);
    try {
        $sppdModel = new SppdModel($pdo);
        $marker = $ids['marker'];
        $idMak = $ids['mak'][0];

        // Seed 4 isolated trips in 2098 across kategori, jenis_spd, status, bulan
        $seedTrips = [
            ['match', 'kolektif', 'operasi_sar', 'selesai', '2098-03-10', '2098-03-11', 260000], // 2 days * 260k = 520.000 (2 orang? wait 1 utama + 1 pengikut)
            ['diff_kat', 'kolektif', 'latihan', 'selesai', '2098-03-12', '2098-03-12', 130000],
            ['diff_jenis', 'mandiri', 'operasi_sar', 'selesai', '2098-03-15', '2098-03-15', 300000],
            ['diff_status', 'kolektif', 'operasi_sar', 'draft', '2098-03-20', '2098-03-20', 400000],
        ];
        foreach ($seedTrips as [$tag, $jenis, $kat, $status, $tglB, $tglK, $tarif]) {
            $peserta = [
                [
                    'id_pegawai' => $ids['pegawai'][1],
                    'peran' => 'utama',
                    'ikut_biaya' => 1,
                    'jumlah_hari' => DateHelper::lamaHariInklusif($tglB, $tglK),
                    'uang_harian_satuan' => $tarif,
                ],
            ];
            if ($jenis === 'kolektif') {
                $peserta[] = [
                    'id_pegawai' => $ids['pegawai'][2],
                    'peran' => 'pengikut',
                    'ikut_biaya' => 1,
                    'jumlah_hari' => DateHelper::lamaHariInklusif($tglB, $tglK),
                    'uang_harian_satuan' => 100000,
                ];
            }
            $ids['sppd']["lap_{$tag}"] = $sppdModel->saveWithPeserta([
                'jenis_spd' => $jenis,
                'kategori_kegiatan' => $kat,
                'nomor_spt' => "LAP-{$tag}-{$marker}",
                'tgl_spt' => $tglB,
                'maksud_perjalanan' => "Laporan Test {$tag} {$marker}",
                'tempat_berangkat' => 'Kendari',
                'tempat_tujuan' => 'Konawe',
                'tgl_berangkat' => $tglB,
                'tgl_kembali' => $tglK,
                'id_mak' => $idMak,
                'status' => $status,
            ], $peserta, 1, false);
        }

        // Exact filter: operasi_sar + kolektif + selesai in 2098 -> matches ONLY 'match' (2*260k + 2*100k = 720.000)
        $resLap = dispatchTask11Subprocess('keuangan', 3, [
            'page' => 'laporan_keuangan',
            'tahun' => 2098,
            'bulan' => 3,
            'kategori' => 'operasi_sar',
            'jenis' => 'kolektif',
            'status' => 'selesai',
        ]);
        assertSame(200, $resLap['status'], 'keuangan must access laporan_keuangan (200), got: ' . $resLap['status']);
        assertTrue(str_contains($resLap['body'], "LAP-match-{$marker}"), 'Filtered report must contain matching row');
        assertTrue(!str_contains($resLap['body'], "LAP-diff_kat-{$marker}"), 'Filtered report must exclude latihan row');
        assertTrue(!str_contains($resLap['body'], "LAP-diff_jenis-{$marker}"), 'Filtered report must exclude mandiri row');
        assertTrue(!str_contains($resLap['body'], "LAP-diff_status-{$marker}"), 'Filtered report must exclude draft row');
        assertTrue(str_contains($resLap['body'], 'Rp 720.000'), 'Filtered report total must equal Rp 720.000');
        assertTrue(str_contains($resLap['body'], 'data-dt-root'), 'laporan_keuangan must use DataTablePro');
        assertTrue(str_contains($resLap['body'], 'tabular-nums'), 'laporan_keuangan must apply tabular-nums on money');
        assertTrue(str_contains($resLap['body'], 'cetak_laporan_keuangan'), 'laporan_keuangan must provide print link');

        // Print view (administrator 200)
        $resCetak = dispatchTask11Subprocess('administrator', 1, [
            'page' => 'cetak_laporan_keuangan',
            'tahun' => 2098,
            'bulan' => 3,
            'kategori' => 'operasi_sar',
            'jenis' => 'kolektif',
            'status' => 'selesai',
        ]);
        assertSame(200, $resCetak['status'], 'administrator must access cetak_laporan_keuangan (200), got: ' . $resCetak['status']);
        assertTrue(str_contains($resCetak['body'], "LAP-match-{$marker}"), 'Print view must contain matching row');
        assertTrue(!str_contains($resCetak['body'], "LAP-diff_kat-{$marker}"), 'Print view must exclude non-matching rows');
        assertTrue(str_contains($resCetak['body'], 'Rp 720.000'), 'Print view total must equal Rp 720.000');

        // RBAC checks: admin & kepegawaian -> 403 on both routes
        foreach (['admin', 'kepegawaian'] as $denyRole) {
            foreach (['laporan_keuangan', 'cetak_laporan_keuangan'] as $pg) {
                $r = dispatchTask11Subprocess($denyRole, 9, ['page' => $pg, 'tahun' => 2098]);
                assertSame(403, $r['status'], "{$denyRole} must get 403 on {$pg}, got: {$r['status']}");
            }
        }

        // Keuangan dashboard Quick Action must now point actively to ?page=laporan_keuangan
        $resDash = dispatchTask11Subprocess('keuangan', 3, ['page' => 'keuangan_dashboard', 'tahun' => 2098]);
        assertSame(200, $resDash['status'], 'keuangan_dashboard must return 200');
        assertTrue(str_contains($resDash['body'], '?page=laporan_keuangan'), 'Dashboard quick action must link to ?page=laporan_keuangan');
    } finally {
        cleanupTask11Fixtures($pdo, $ids);
    }
};

$passed = 0;
$failed = 0;
foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "PASS: {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "FAIL: {$name} — {$e->getMessage()}\n";
        $failed++;
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
