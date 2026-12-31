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
    $uidResolved = (int) $cfg['userId'];
    $chkRole = Database::pdo()->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
    $chkRole->execute([$uidResolved]);
    if ((string) ($chkRole->fetchColumn() ?: '') !== (string) $cfg['role']) {
        $findRole = Database::pdo()->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
        $findRole->execute([(string) $cfg['role']]);
        $uidResolved = (int) ($findRole->fetchColumn() ?: $uidResolved);
    }
    $_SESSION['auth_user'] = [
        'id_user' => $uidResolved,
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
 * Assert no .signature-block element contains a descendant (or itself) with CSS class text-center,
 * and at least one text-left element exists inside each .signature-block.
 */
function assertSignaturesLeftAligned(string $html, string $docLabel): void
{
    $dom = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $xpath = new DOMXPath($dom);
    $blocks = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " signature-block ")]');
    assertTrue($blocks !== false && $blocks->length > 0, "{$docLabel} must contain at least one .signature-block");

    foreach ($blocks as $idx => $block) {
        if (!$block instanceof DOMElement) {
            continue;
        }
        $blockCls = ' ' . $block->getAttribute('class') . ' ';
        assertTrue(!str_contains($blockCls, ' text-center '), "{$docLabel} .signature-block #{$idx} must NOT have text-center");
        $centered = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " text-center ")]', $block);
        assertSame(0, $centered !== false ? $centered->length : 0, "{$docLabel} .signature-block #{$idx} must have ZERO text-center descendants");
        $lefts = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " text-left ")]', $block);
        assertTrue(
            str_contains($blockCls, ' text-left ') || ($lefts !== false && $lefts->length > 0),
            "{$docLabel} .signature-block #{$idx} must declare text-left"
        );
    }
}

/**
 * Assert HTML sheet is A4 Portrait (no is-landscape class, no data-pdf-orientation="landscape").
 */
function assertHtmlPortrait(string $html, string $docLabel): void
{
    assertTrue(preg_match('/\bclass="[^"]*\bis-landscape\b/', $html) !== 1, "{$docLabel} must NOT apply is-landscape class");
    assertTrue(!str_contains($html, 'data-pdf-orientation="landscape"'), "{$docLabel} must NOT contain data-pdf-orientation=\"landscape\"");
    assertTrue(!str_contains($html, 'size: A4 landscape'), "{$docLabel} must NOT emit landscape @page rule");
}

/**
 * Assert all <w:pgSz> sections in a .docx are Portrait (w < h).
 */
function assertDocxPortrait(string $docXml, string $docLabel): void
{
    $count = preg_match_all('/<w:pgSz\b[^>]*\/>/', $docXml, $matches);
    assertTrue($count !== false && $count > 0, "{$docLabel} .docx must contain <w:pgSz>");
    foreach ($matches[0] as $tag) {
        assertTrue(!str_contains($tag, 'w:orient="landscape"'), "{$docLabel} .docx <w:pgSz> must NOT set landscape orient");
        $hasW = preg_match('/w:w="([0-9.]+)"/', $tag, $mw) === 1;
        $hasH = preg_match('/w:h="([0-9.]+)"/', $tag, $mh) === 1;
        assertTrue($hasW && $hasH, "{$docLabel} .docx <w:pgSz> must specify w and h: {$tag}");
        $w = (float) $mw[1];
        $h = (float) $mh[1];
        assertTrue($w < $h, "{$docLabel} .docx must be Portrait (w={$w} < h={$h})");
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
        'status' => 'aktif',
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

    $pdo->exec('DELETE FROM sppd_sptjm_sequences WHERE tahun IN (2001, 2002, 2097, 2098)');
    $pdo->exec('DELETE FROM sppd_spd_sequences WHERE tahun IN (2001, 2002, 2097, 2098)');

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
        // sppd_spt MUST be completely removed
        assertTrue(!DocumentCanvasService::hasHandler('sppd_spt'), "DocumentCanvasService::hasHandler('sppd_spt') must return false");
        assertTrue(!file_exists(SARSIP_ROOT . '/views/keuangan/doc_sheets/spt.php'), 'views/keuangan/doc_sheets/spt.php must be deleted');
        assertTrue(!in_array('sppd_spt', DocumentCanvasService::KNOWN_DOC_TYPES, true), 'sppd_spt must be removed from KNOWN_DOC_TYPES');

        // All 6 remaining E-SPPD handlers must report ready immediately via hasHandler()
        foreach (['sppd_spd_kolektif', 'sppd_mandiri', 'sppd_visum', 'sppd_uang_saku', 'sppd_rincian_biaya', 'sppd_sptjm'] as $dt) {
            assertTrue(DocumentCanvasService::hasHandler($dt), "DocumentCanvasService::hasHandler('{$dt}') must return true");
        }

        $idKolektif = (int) $ids['sppd']['kolektif'];
        $detail = (new SppdModel($pdo))->findDetail($idKolektif);
        assertTrue(is_array($detail) && count($detail['peserta']) === 12, 'Kolektif fixture must have 12 peserta');

        // Resolve & render sppd_spd_kolektif
        $doc = DocumentCanvasService::resolve('sppd_spd_kolektif', $idKolektif, 0, $pdo);
        assertSame('portrait', $doc['orientation'], 'SPD Kolektif must be portrait');
        $html = renderCanvasPartial($doc, 'editor');

        assertHtmlPortrait($html, 'sppd_spd_kolektif');
        assertTrue(str_contains($html, 'data-pdf-orientation="portrait"'), 'SPD Kolektif must emit data-pdf-orientation="portrait"');
        assertSignaturesLeftAligned($html, 'sppd_spd_kolektif');

        assertTrue(str_contains($html, 'Badan Nasional Pencarian dan Pertolongan'), 'Must contain Badan Nasional Pencarian dan Pertolongan');
        assertTrue(str_contains($html, 'Kantor Pencarian dan Pertolongan Kendari'), 'Must contain Kantor Pencarian dan Pertolongan Kendari');
        assertTrue(stripos($html, 'Pertongan') === false, 'Must NOT contain typo "Pertongan"');
        assertTrue(str_contains($html, 'SURAT PERJALANAN DINAS (SPD)'), 'Must contain SPD title');
        assertTrue(!str_contains($html, 'Lembar Ke'), 'SPD header must NOT contain Lembar Ke');
        assertTrue(!str_contains($html, 'Kode No'), 'SPD header must NOT contain Kode No');
        assertTrue(str_contains($html, 'Nomor'), 'SPD header must contain Nomor');
        assertTrue(str_contains($html, 'Tanggal'), 'SPD header must contain Tanggal');
        assertTrue(str_starts_with((string) $detail['nomor_spd'], 'SPD-'), 'Independent auto nomor_spd must start with SPD-');
        assertTrue(str_contains($html, (string) $detail['nomor_spd']), 'nomor_dokumen must use independent auto nomor_spd');
        assertTrue(str_contains($html, DateHelper::formatIndo((string) $detail['tgl_spt'])), 'tanggal_dokumen must use tgl_spt');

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

        assertTrue(str_contains($html, 'rowspan="3"'), 'SPD Kolektif must use rowspan="3" for aligned sub-rows 3/7/9');
        assertTrue(str_contains($html, 'rowspan="2"'), 'SPD Kolektif must use rowspan="2" for aligned sub-rows 6');
        assertNoUppercaseOnEditableFields($html, 'sppd_spd_kolektif');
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

        // 1. sppd_mandiri renders 1 .page-sheet (Lembar SPD only — Visum split out)
        $doc = DocumentCanvasService::resolve('sppd_mandiri', $idMandiri, $utamaId, $pdo);
        $html = renderCanvasPartial($doc, 'editor');

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xpath = new DOMXPath($dom);

        $sheets = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " page-sheet ")]');
        assertSame(1, $sheets !== false ? $sheets->length : 0, 'SPPD Mandiri must render exactly 1 .page-sheet element (Lembar SPD only)');
        assertTrue(str_contains($html, "SPD-PESERTA-99/{$ids['marker']}"), 'nomor_spd_peserta must take precedence over nomor_spd/nomor_spt');
        assertTrue(str_contains($html, 'Pengikut'), 'Page 1 must contain row 8 Pengikut');
        assertTrue(str_contains($html, 'rowspan="3"'), 'SPPD Mandiri must use rowspan="3" for aligned sub-rows 3/7/9');
        assertTrue(str_contains($html, 'rowspan="2"'), 'SPPD Mandiri must use rowspan="2" for aligned sub-rows 6');
        assertTrue(!str_contains($html, 'VII. PERHATIAN'), 'SPPD Mandiri must NOT contain separated Lembar Visum Block VII');
        assertHtmlPortrait($html, 'sppd_mandiri');
        assertSignaturesLeftAligned($html, 'sppd_mandiri');
        assertNoUppercaseOnEditableFields($html, 'sppd_mandiri');

        // 2. sppd_visum renders 1 .page-sheet (Blok I–VII) for BOTH Mandiri and Kolektif
        foreach ([['mandiri', $idMandiri, $utamaId], ['kolektif', $idKolektif, 0]] as [$modeName, $refId, $subId]) {
            $vDoc = DocumentCanvasService::resolve('sppd_visum', $refId, $subId, $pdo);
            $vHtml = renderCanvasPartial($vDoc, 'editor');

            $vDom = new DOMDocument();
            $vPrev = libxml_use_internal_errors(true);
            $vDom->loadHTML('<?xml encoding="utf-8" ?>' . $vHtml);
            libxml_clear_errors();
            libxml_use_internal_errors($vPrev);
            $vXpath = new DOMXPath($vDom);
            $vSheets = $vXpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " page-sheet ")]');
            assertSame(1, $vSheets !== false ? $vSheets->length : 0, "Lembar Visum ({$modeName}) must render exactly 1 .page-sheet element");

            foreach (['I.', 'II.', 'III.', 'IV.', 'V.', 'VI.', 'VII.'] as $roman) {
                assertTrue(str_contains($vHtml, $roman), "Lembar Visum ({$modeName}) must contain block {$roman}");
            }
            assertTrue(str_contains($vHtml, 'PERHATIAN'), "Lembar Visum ({$modeName}) Block VII must contain PERHATIAN");
            assertHtmlPortrait($vHtml, "sppd_visum_{$modeName}");
            assertSignaturesLeftAligned($vHtml, "sppd_visum_{$modeName}");
            assertTrue(!str_contains($vHtml, 'mt-2 text-center'), "Visum ({$modeName}) Blok I–IV signatures must NOT use text-center");
            assertTrue(!str_contains($vHtml, 'mt-3 text-center'), "Visum ({$modeName}) Blok V signatures must NOT use text-center");
            assertNoUppercaseOnEditableFields($vHtml, "sppd_visum_{$modeName}");
        }

        // Verify Rincian Biaya per participant (mandiri with biaya_lain > 0 -> Row 4 rendered)
        $rbDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idMandiri, $utamaId, $pdo);
        $rbHtml = renderCanvasPartial($rbDoc, 'editor');
        assertHtmlPortrait($rbHtml, 'sppd_rincian_biaya_single');
        assertSignaturesLeftAligned($rbHtml, 'sppd_rincian_biaya_single');
        assertTrue(str_contains($rbHtml, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'Rincian Biaya must show text header line 1');
        assertTrue(str_contains($rbHtml, 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'), 'Rincian Biaya must show text header line 2');
        assertTrue(!str_contains($rbHtml, '<img'), 'Rincian Biaya single must NOT render logo <img>');
        assertTrue(str_contains($rbHtml, 'RINCIAN BIAYA PERJALANAN DINAS'), 'Rincian Biaya must contain heading');
        assertTrue(str_contains($rbHtml, 'Lampiran SPPD Nomor'), 'Rincian Biaya must contain Lampiran SPPD Nomor');
        assertTrue(str_contains($rbHtml, 'Biaya Lain-lain'), 'Rincian Biaya with biaya_lain > 0 must show Row 4 Biaya Lain-lain');
        assertTrue(str_contains($rbHtml, 'PERHITUNGAN SPPD RAMPUNG'), 'Rincian Biaya must contain PERHITUNGAN SPPD RAMPUNG');
        assertTrue(str_contains($rbHtml, 'NIHIL'), 'Rincian Biaya must show NIHIL when sisa is 0');
        assertTrue(str_contains($rbHtml, 'Rp 1.890.000'), 'Mandiri total (740k + 650k + 450k + 50k) must format as Rp 1.890.000');
        assertTrue(str_contains($rbHtml, mb_strtoupper(TerbilangHelper::rupiah(1890000), 'UTF-8')), 'Rincian Biaya must contain PHP-uppercased terbilang');
        assertTrue(str_contains($rbHtml, 'Yang Menerima'), 'Rincian Biaya must contain Yang Menerima');
        assertTrue(str_contains($rbHtml, 'Bendahara Pengeluaran'), 'Rincian Biaya must contain Bendahara Pengeluaran');
        assertNoUppercaseOnEditableFields($rbHtml, 'sppd_rincian_biaya');

        // Verify exact IMG_4819.heic multi-leg Transportasi + smart date ranges + biaya_lain=0 hides Row 4
        $idImg = (new SppdModel($pdo))->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => "SPRIN-323/BNG.02.02/X/SARKDI-2097-{$ids['marker']}",
            'tgl_spt' => '2097-10-05',
            'maksud_perjalanan' => "Rakor Verbatim IMG4819 {$ids['marker']}",
            'alat_angkutan' => 'Pesawat Udara',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Banjarmasin',
            'tgl_berangkat' => '2097-10-06',
            'tgl_kembali' => '2097-10-08',
            'tgl_dikeluarkan' => '2097-10-05',
            'id_mak' => $ids['mak'][0],
            'id_pejabat_ppk' => $ids['pejabat']['ppk'],
            'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
            'status' => 'draft',
        ], [[
            'id_pegawai' => $ids['pegawai'][2],
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 3,
            'jumlah_malam' => 2,
            'uang_harian_satuan' => 530000,
            'penginapan_satuan' => 500000,
            'biaya_lain' => 0,
            'transport_rincian' => [
                ['rute' => 'Kendari ke Jakarta', 'tanggal' => '06 Okt 2097', 'nominal' => 2116700],
                ['rute' => 'Jakarta ke Banjarmasin', 'tanggal' => '08 Okt 2097', 'nominal' => 1671080],
            ],
        ]], 1, false);
        $ids['sppd']['img4819'] = $idImg;
        $imgDetail = (new SppdModel($pdo))->findDetail($idImg);
        $imgPid = (int) $imgDetail['peserta'][0]['id_peserta'];
        $imgDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idImg, $imgPid, $pdo);
        $imgHtml = renderCanvasPartial($imgDoc, 'editor');
        assertTrue(str_contains($imgHtml, 'Kendari ke Jakarta ( Tanggal 06 Okt 2097 )'), 'Must render transport leg 1');
        assertTrue(str_contains($imgHtml, 'Rp 2.116.700'), 'Must render leg 1 whole-Rupiah amount');
        assertTrue(!str_contains($imgHtml, 'Rp 2.116.700,00'), 'Must NOT render decimal ,00 on leg 1');
        assertTrue(str_contains($imgHtml, 'Jakarta ke Banjarmasin ( Tanggal 08 Okt 2097 )'), 'Must render transport leg 2');
        assertTrue(str_contains($imgHtml, 'Rp 1.671.080'), 'Must render leg 2 whole-Rupiah amount');
        assertTrue(!str_contains($imgHtml, 'Rp 1.671.080,00'), 'Must NOT render decimal ,00 on leg 2');
        assertTrue(str_contains($imgHtml, 'Rp 3.787.780'), 'Must sum transport legs to Rp 3.787.780');
        assertTrue(str_contains($imgHtml, '@Rp.530.000 X 3 hari ( Tanggal 06 s.d 08 Okt 2097 )'), 'Must auto-derive UH range');
        assertTrue(str_contains($imgHtml, 'Rp 1.590.000'), 'Must render UH subtotal');
        assertTrue(!str_contains($imgHtml, 'Rp 1.590.000,00'), 'Must NOT render decimal ,00 on UH subtotal');
        assertTrue(str_contains($imgHtml, '@Rp.500.000 X 2 hari ( Tanggal 06 dan 07 Okt 2097 )'), 'Must auto-derive Penginapan range');
        assertTrue(str_contains($imgHtml, 'Rp 1.000.000'), 'Must render Penginapan subtotal');
        assertTrue(!str_contains($imgHtml, 'Rp 1.000.000,00'), 'Must NOT render decimal ,00 on Penginapan subtotal');
        assertTrue(!str_contains($imgHtml, '>Biaya Lain-lain<'), 'Must hide Row 4 Biaya Lain-lain when 0');
        assertTrue(str_contains($imgHtml, 'Rp 6.377.780'), 'Must render grand total Rp 6.377.780');
        assertTrue(str_contains($imgHtml, 'ENAM JUTA TIGA RATUS TUJUH PULUH TUJUH RIBU TUJUH RATUS DELAPAN PULUH RUPIAH'), 'Must render bold uppercase Terbilang');
        assertTrue(!str_contains($imgHtml, 'background-color:#e5e5e5') && !str_contains($imgHtml, 'bg-neutral-200'), 'Terbilang cell must have zero background fill');
        assertTrue(str_contains($imgHtml, 'AN. KEPALA KANTOR PENCARIAN') && str_contains($imgHtml, 'DAN PERTOLONGAN KENDARI') && str_contains($imgHtml, 'PEJABAT PEMBUAT KOMITMEN'), 'Must render PPK block lines verbatim');
        assertNoUppercaseOnEditableFields($imgHtml, 'sppd_rincian_biaya_img4819');

        // Export IMG_4819 .docx and verify XML
        $imgOut = sys_get_temp_dir() . '/esar_t11_img4819_' . bin2hex(random_bytes(4)) . '.docx';
        $ids['tmp_files'][] = $imgOut;
        WordExportService::exportDocx($imgDoc, $imgOut);
        $imgXml = readDocxXml($imgOut);
        assertDocxPortrait($imgXml['document'], 'sppd_rincian_biaya_img4819');
        foreach ([
            'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN',
            'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI',
            'Kendari ke Jakarta ( Tanggal 06 Okt 2097 )',
            'Rp 2.116.700',
            'Jakarta ke Banjarmasin ( Tanggal 08 Okt 2097 )',
            'Rp 1.671.080',
            'Rp 3.787.780',
            '@Rp.530.000 X 3 hari ( Tanggal 06 s.d 08 Okt 2097 )',
            '@Rp.500.000 X 2 hari ( Tanggal 06 dan 07 Okt 2097 )',
            'ENAM JUTA TIGA RATUS TUJUH PULUH TUJUH RIBU TUJUH RATUS DELAPAN PULUH RUPIAH',
            'PERHITUNGAN SPPD RAMPUNG',
            'NIHIL',
        ] as $needle) {
            assertTrue(str_contains($imgXml['document'], $needle), "IMG_4819 .docx must contain '{$needle}'");
        }
        assertTrue(!str_contains($imgXml['document'], 'w:fill="E5E5E5"') && !str_contains($imgXml['document'], 'w:fill="F1F5F9"'), 'IMG_4819 .docx must have zero gray table fills');
        assertTrue(!str_contains($imgXml['document'], 'Biaya Lain-lain'), 'IMG_4819 .docx must omit Row 4 when biaya_lain=0');

        // Verify Rincian Biaya Daftar Nominatif Perjalanan Dinas (sub_id = 0) excludes ikut_biaya=0 and is A4 Landscape (IMG_4828) + left TTD
        $nomDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, 0, $pdo);
        assertSame('landscape', $nomDoc['orientation'], 'Nominatif must be landscape');
        $nomHtml = renderCanvasPartial($nomDoc, 'editor');
        assertTrue(str_contains($nomHtml, 'is-landscape') && str_contains($nomHtml, 'data-pdf-orientation="landscape"'), 'Nominatif HTML must render A4 Landscape sheet');
        assertSignaturesLeftAligned($nomHtml, 'sppd_rincian_biaya_nominatif');
        assertTrue(str_contains($nomHtml, 'DAFTAR NOMINATIF PERJALANAN DINAS'), 'sub_id=0 must render DAFTAR NOMINATIF PERJALANAN DINAS');
        assertTrue(str_contains($nomHtml, 'KODE SATKER') && str_contains($nomHtml, '614816') && str_contains($nomHtml, 'SATKER'), 'Nominatif must render KODE SATKER and SATKER header');
        foreach (['NAMA PEGAWAI', 'Pangkat/Gol', 'TUJUAN', 'BERANGKAT', 'KEMBALI', 'LAMA PERJALANAN', 'UANG HARIAN', 'TRANSPORT PEGAWAI', 'PENGINAPAN', 'JUMLAH TOTAL', 'KETERANGAN', 'YANG MEMERINTAHKAN PERJALANAN DINAS', 'BENDAHARA PENGELUARAN'] as $col) {
            assertTrue(str_contains($nomHtml, $col), "Nominatif HTML must contain '{$col}'");
        }
        assertTrue(str_contains($nomHtml, 'Rp 1.820.000'), 'Daftar Nominatif must show total Rp 1.820.000');
        assertTrue(!str_contains($nomHtml, "Personil_{$ids['marker']}_P10"), 'Daftar Nominatif must exclude ikut_biaya=0');
        assertNoUppercaseOnEditableFields($nomHtml, 'sppd_rincian_biaya_nominatif');

        // Verify K-M08 blocks Rincian Biaya per participant on operasi_sar (uang_harian mode)
        $zeroPesertaId = (int) $kDetail['peserta'][10]['id_peserta'];
        $opsSarBlocked = false;
        try {
            DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, $zeroPesertaId, $pdo);
        } catch (RuntimeException $e) {
            $opsSarBlocked = ($e->getCode() === 400);
        }
        assertTrue($opsSarBlocked, 'sppd_rincian_biaya (sub_id>0) must throw 400 for operasi_sar (uang_harian mode)');

        // Verify Rincian Biaya for ikut_biaya=0 participant on jaldis_umum shows clean warning (hidden on print/PDF) & Rp 0
        $idUmumZero = (new SppdModel($pdo))->saveWithPeserta([
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'jaldis_umum',
            'mode_biaya' => 'rincian_lengkap',
            'nomor_spt' => "SPRIN-ZERO/UM/X/SARKDI-2097-{$ids['marker']}",
            'tgl_spt' => '2097-10-12',
            'maksud_perjalanan' => "Uji ikut_biaya=0 {$ids['marker']}",
            'alat_angkutan' => 'Kendaraan Darat',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Kolaka',
            'tgl_berangkat' => '2097-10-12',
            'tgl_kembali' => '2097-10-13',
            'tgl_dikeluarkan' => '2097-10-12',
            'id_mak' => $ids['mak'][0],
            'id_pejabat_ppk' => $ids['pejabat']['ppk'],
            'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
            'status' => 'draft',
        ], [
            [
                'id_pegawai' => $ids['pegawai'][1],
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'jumlah_hari' => 2,
                'jumlah_malam' => 1,
                'uang_harian_satuan' => 300000,
                'penginapan_satuan' => 400000,
            ],
            [
                'id_pegawai' => $ids['pegawai'][2],
                'peran' => 'pengikut',
                'ikut_biaya' => 0,
                'jumlah_hari' => 2,
                'jumlah_malam' => 1,
                'uang_harian_satuan' => 300000,
                'penginapan_satuan' => 400000,
            ],
        ], 1, false);
        $ids['sppd']['umum_zero'] = $idUmumZero;
        $uzDetail = (new SppdModel($pdo))->findDetail($idUmumZero);
        $uzZeroPid = (int) $uzDetail['peserta'][1]['id_peserta'];
        $rbZeroDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idUmumZero, $uzZeroPid, $pdo);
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
        assertSame('portrait', $doc['orientation'], 'Uang Saku must be portrait');
        $html = renderCanvasPartial($doc, 'editor');
        assertHtmlPortrait($html, 'sppd_uang_saku');
        assertSignaturesLeftAligned($html, 'sppd_uang_saku');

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
        $sppdModel = new SppdModel($pdo);
        $mDetail = $sppdModel->findDetail($idMandiri);
        $utamaId = (int) $mDetail['peserta'][0]['id_peserta'];

        // 1. Live preview SPTJM BEFORE status = 'selesai' (on $idMandiri, status='aktif')
        $prevDoc1 = DocumentCanvasService::resolve('sppd_sptjm', $idMandiri, 0, $pdo);
        assertSame(true, (bool) ($prevDoc1['extra']['is_preview'] ?? false), 'SPTJM before selesai must be preview mode');
        $prevHtml1 = renderCanvasPartial($prevDoc1, 'editor');
        assertHtmlPortrait($prevHtml1, 'sppd_sptjm_preview');
        assertSignaturesLeftAligned($prevHtml1, 'sppd_sptjm_preview');
        assertTrue(str_contains($prevHtml1, '[Otomatis saat Selesai]'), 'Preview SPTJM must display preview number');
        assertTrue(preg_match('/<div[^>]*class="[^"]*\bno-print\b[^"]*"[^>]*>.*?Pratinjau SPTJM/s', $prevHtml1) === 1, 'Preview SPTJM must render .no-print preview banner');
        assertTrue(str_contains($prevHtml1, 'Rp 1.890.000'), 'Preview SPTJM must sync with current total_biaya');

        // Edit sptjm_* before selesai and confirm preview stays live-synced
        $sppdModel->updateSptjmDraft($idMandiri, [
            'sptjm_penerima' => "Penerima Preview {$ids['marker']}",
            'sptjm_ppn' => '12000',
            'sptjm_pph' => '8000',
        ]);
        $prevDoc2 = DocumentCanvasService::resolve('sppd_sptjm', $idMandiri, 0, $pdo);
        $prevHtml2 = renderCanvasPartial($prevDoc2, 'editor');
        assertTrue(str_contains($prevHtml2, "Penerima Preview {$ids['marker']}"), 'Preview SPTJM must sync sptjm_penerima');
        assertTrue(str_contains($prevHtml2, '12.000') && str_contains($prevHtml2, '8.000'), 'Preview SPTJM must sync sptjm_ppn & sptjm_pph');
        assertTrue(str_contains($prevHtml2, 'Rp 1.890.000'), 'Preview SPTJM gross jumlah must stay Rp 1.890.000');

        // Export preview SPTJM to .docx (Portrait + left-aligned TTD)
        $prevOut = sys_get_temp_dir() . '/esar_t11_sptjm_prev_' . bin2hex(random_bytes(4)) . '.docx';
        $ids['tmp_files'][] = $prevOut;
        WordExportService::exportDocx($prevDoc2, $prevOut);
        $prevXml = readDocxXml($prevOut);
        assertDocxPortrait($prevXml['document'], 'sppd_sptjm_preview');
        assertTrue(str_contains($prevXml['document'], '[Otomatis saat Selesai]'), 'Preview SPTJM .docx must include preview number');
        assertTrue(str_contains($prevXml['document'], 'w:jc w:val="start"'), 'Preview SPTJM .docx signature must use left alignment (start)');

        // 2. Official SPTJM issued automatically when status moves to 'selesai' (isolated year 2001!)
        $idSeq2001 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => "SPRIN-2001/OPS/I/SARKDI-2001-{$ids['marker']}",
            'tgl_spt' => '2001-01-10',
            'maksud_perjalanan' => "Uji Sequence 2001 {$ids['marker']}",
            'alat_angkutan' => 'RIB 01',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Konawe',
            'tgl_berangkat' => '2001-01-10',
            'tgl_kembali' => '2001-01-10',
            'tgl_dikeluarkan' => '2001-01-10',
            'id_mak' => $ids['mak'][0],
            'id_pejabat_ppk' => $ids['pejabat']['ppk'],
            'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
            'sptjm_ppn' => '15000',
            'sptjm_pph' => '10000',
            'sptjm_tgl' => '2001-01-12',
            'status' => 'selesai',
        ], [[
            'id_pegawai' => $ids['pegawai'][1],
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 1,
            'uang_harian_satuan' => 1820000,
        ]], 1, false);
        $ids['sppd']['seq2001'] = $idSeq2001;
        $seqDetail = $sppdModel->findDetail($idSeq2001);
        $sptjm = $seqDetail['sptjm'];
        assertTrue(is_array($sptjm), 'Auto-SPTJM must be issued on status=selesai');
        $ids['sptjm'][] = (int) $sptjm['id_sptjm'];
        assertSame('KU.006/1/I/SARKDI-2001', (string) $sptjm['nomor_sptjm'], 'Isolated 2001 SPTJM must start at urut 1');
        assertSame(1820000.0, (float) $sptjm['jumlah'], 'SPTJM gross jumlah must remain 1820000');

        // Confirm year reset to 1 on empty year 2002
        $idSeq2002 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => "SPRIN-2002/OPS/I/SARKDI-2002-{$ids['marker']}",
            'tgl_spt' => '2002-02-10',
            'maksud_perjalanan' => "Uji Reset 2002 {$ids['marker']}",
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Konawe',
            'tgl_berangkat' => '2002-02-10',
            'tgl_kembali' => '2002-02-10',
            'id_mak' => $ids['mak'][0],
            'sptjm_tgl' => '2002-02-12',
            'status' => 'selesai',
        ], [[
            'id_pegawai' => $ids['pegawai'][1],
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 1,
            'uang_harian_satuan' => 500000,
        ]], 1, false);
        $ids['sppd']['seq2002'] = $idSeq2002;
        $seq2002Detail = $sppdModel->findDetail($idSeq2002);
        assertSame('KU.006/1/II/SARKDI-2002', (string) ($seq2002Detail['sptjm']['nomor_sptjm'] ?? ''), 'Year 2002 SPTJM must reset to urut 1');

        // Also issue official SPTJM on $idKolektif for template & .docx verification
        $sppdModel->updateStatus($idKolektif, 'selesai', false, 1);
        $sptjmKolektif = (new SptjmModel($pdo))->findBySppd($idKolektif);
        assertTrue(is_array($sptjmKolektif), 'Kolektif status=selesai must auto-issue SPTJM');
        (new SptjmModel($pdo))->update((int) $sptjmKolektif['id_sptjm'], [
            'tgl_sptjm' => '2097-09-12',
            'ppn' => '15000',
            'pph' => '10000',
        ]);
        $sptjmKolektif = (new SptjmModel($pdo))->findBySppd($idKolektif);
        $ids['sptjm'][] = (int) $sptjmKolektif['id_sptjm'];
        assertSame(1820000.0, (float) $sptjmKolektif['jumlah'], 'SPTJM gross jumlah must remain 1820000');

        $sptjmDoc = DocumentCanvasService::resolve('sppd_sptjm', $idKolektif, 0, $pdo);
        assertSame(false, (bool) ($sptjmDoc['extra']['is_preview'] ?? true), 'Issued SPTJM must NOT be preview mode');
        $html = renderCanvasPartial($sptjmDoc, 'editor');
        assertHtmlPortrait($html, 'sppd_sptjm');
        assertSignaturesLeftAligned($html, 'sppd_sptjm');
        assertTrue(!str_contains($html, '[Otomatis saat Selesai]'), 'Issued SPTJM must NOT show preview number');

        assertTrue(str_contains($html, 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'), 'Must contain SPTJM title');
        assertTrue(str_contains($html, (string) $sptjmKolektif['nomor_sptjm']), 'Must contain generated nomor_sptjm');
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
        assertTrue(str_contains($html, 'Pajak yang dipungut bendahara pengeluaran'), 'Must contain exact tax column group label');
        assertTrue(str_contains($html, 'Rp 1.820.000'), 'Gross JUMLAH must show Rp 1.820.000 (not net of tax)');
        assertTrue(!str_contains($html, '1.795.000'), 'Must NOT subtract PPN/PPH from gross JUMLAH');
        assertTrue(str_contains($html, '15.000'), 'Must show PPN 15.000');
        assertTrue(str_contains($html, '10.000'), 'Must show PPH 10.000');
        assertTrue(str_contains($html, 'Pejabat Pembuat Komitmen'), 'Must contain PPK signature block');
        assertNoUppercaseOnEditableFields($html, 'sppd_sptjm');

        // Export ALL 6 E-SPPD doc_types (plus nominatif sub_id=0) to valid .docx with override + style + JC_START
        $exportTargets = [
            ['sppd_spd_kolektif', $idKolektif, 0, 'maksud_perjalanan', 'OVR_SPD_KOL_UNIK', ['Pertolongan', 'SURAT PERJALANAN DINAS', 'vMerge'], 'portrait'],
            ['sppd_mandiri', $idMandiri, $utamaId, 'maksud_perjalanan', 'OVR_SPPD_MND_UNIK', ['SURAT PERJALANAN DINAS', "SPD-PESERTA-99/{$ids['marker']}", 'vMerge'], 'portrait'],
            ['sppd_visum', $idMandiri, $utamaId, 'visum_6_catatan', 'OVR_VISUM_UNIK', ['PERHATIAN', 'Catatan Lain-Lain'], 'portrait'],
            ['sppd_uang_saku', $idKolektif, 0, 'title_line_2', 'OVR_US_UNIK', ['1.820.000', 'BENDAHARA PENGELUARAN'], 'portrait'],
            ['sppd_rincian_biaya', $idMandiri, $utamaId, 'nomor_spd_lampiran', 'OVR_RB_SINGLE_UNIK', ['PERHITUNGAN SPPD RAMPUNG', '1.890.000'], 'portrait'],
            ['sppd_rincian_biaya', $idKolektif, 0, 'nama_satker', 'OVR_RB_NOM_SATKER_UNIK', ['DAFTAR NOMINATIF PERJALANAN DINAS', '1.820.000', 'YANG MEMERINTAHKAN PERJALANAN DINAS'], 'landscape'],
            ['sppd_sptjm', $idKolektif, 0, 'uraian', 'OVR_SPTJM_UNIK', ['bertanggung jawab secara formal dan material', '1.820.000'], 'portrait'],
        ];

        $model = new DocumentCanvasModel($pdo);
        // Verify nominatif default landscape .docx before override
        $nomBaseDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idKolektif, 0, $pdo);
        $nomBaseOut = sys_get_temp_dir() . '/esar_t11_nom_base_' . bin2hex(random_bytes(4)) . '.docx';
        $ids['tmp_files'][] = $nomBaseOut;
        WordExportService::exportDocx($nomBaseDoc, $nomBaseOut);
        $nomBaseXml = readDocxXml($nomBaseOut);
        assertTrue(str_contains($nomBaseXml['document'], 'w:orient="landscape"'), 'Nominatif .docx must use landscape orientation');
        assertTrue(str_contains($nomBaseXml['document'], 'KODE SATKER') && str_contains($nomBaseXml['document'], 'LAMA PERJALANAN') && str_contains($nomBaseXml['document'], 'TRANSPORT PEGAWAI'), 'Nominatif .docx must render IMG_4828 headers');

        foreach ($exportTargets as [$dt, $ref, $sub, $ovrKey, $ovrVal, $mustContain, $expectOrient]) {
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
            if ($expectOrient === 'landscape') {
                assertTrue(str_contains($xml['document'], 'w:orient="landscape"'), "{$dt}_sub{$sub} .docx must be landscape");
            } else {
                assertDocxPortrait($xml['document'], "{$dt}_sub{$sub}");
            }
            assertTrue(str_contains($xml['document'], 'w:jc w:val="start"'), "{$dt} .docx must left-align signature paragraphs (w:val=\"start\")");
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
                assertTrue(!str_contains($xml['document'], 'Lembar Ke') && !str_contains($xml['document'], 'Kode No'), 'SPD Kolektif .docx must NOT contain Lembar Ke or Kode No');
                assertTrue(str_contains($xml['document'], 'Nomor') && str_contains($xml['document'], 'Tanggal'), 'SPD Kolektif .docx must contain Nomor and Tanggal');
            }
            if ($dt === 'sppd_uang_saku') {
                assertTrue(!str_contains($xml['document'], "Personil_{$ids['marker']}_P12"), 'Uang Saku .docx must exclude ikut_biaya=0');
            }
        }

        // Verify .doc-canvas-edited highlight persists on reload for rincian_biaya & sptjm footer/detail fields
        $kDetail = $sppdModel->findDetail($idKolektif);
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
            'header_instansi_1' => 'INSTANSI OVERRIDE',
            'trans_flat_rute' => 'Rute Override',
            'rincian_uh_jml' => 'Rp 750.000',
            'total_jumlah' => 'Rp 1.900.000',
            'terbilang' => 'TERBILANG OVERRIDE',
            'dibayar_sejumlah' => 'Rp 1.900.000',
            'rampung_sisa' => 'Rp 10.000',
            'ttd_ppk_nama' => 'PPK Single',
        ], [], (string) $rbSingleCur['source_hash'], (int) $rbSingleCur['rev'], 1);
        $rbSingleHtml = renderCanvasPartial(DocumentCanvasService::resolve('sppd_rincian_biaya', $idMandiri, $utamaId, $pdo), 'editor');
        foreach (['header_instansi_1', 'trans_flat_rute', 'rincian_uh_jml', 'total_jumlah', 'terbilang', 'dibayar_sejumlah', 'rampung_sisa', 'ttd_ppk_nama'] as $k) {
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

        // Verify ALL E-SPPD doc_canvas routes emit A4 portrait (NEVER landscape @page)
        $okCanvas = dispatchTask11Subprocess('keuangan', 3, [
            'page' => 'doc_canvas',
            'doc_type' => 'sppd_sptjm',
            'ref_id' => $idKolektif,
            'sub_id' => 0,
        ]);
        assertSame(200, $okCanvas['status'], 'keuangan must access SPPD doc_canvas (200), got: ' . $okCanvas['status']);
        assertTrue(str_contains($okCanvas['body'], 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'), 'doc_canvas HTML must render SPTJM sheet');
        assertHtmlPortrait($okCanvas['body'], 'doc_canvas_sptjm');

        $okSpdKol = dispatchTask11Subprocess('keuangan', 3, [
            'page' => 'doc_canvas',
            'doc_type' => 'sppd_spd_kolektif',
            'ref_id' => $idKolektif,
            'sub_id' => 0,
        ]);
        assertSame(200, $okSpdKol['status'], 'keuangan must access Portrait SPD Kolektif doc_canvas (200)');
        assertHtmlPortrait($okSpdKol['body'], 'doc_canvas_spd_kolektif');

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
        assertTrue(str_contains($resLap['body'], 'Rekap Subtotal per Kategori &amp; Sub Kategori'), 'laporan_keuangan must show grouped subtotal section');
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
        assertTrue(str_contains($resCetak['body'], 'Subtotal Kategori Operasi SAR'), 'Print view must show category subtotal row');
        assertTrue(str_contains($resCetak['body'], 'GRAND TOTAL KESELURUHAN'), 'Print view must show Grand Total row');
        assertTrue(str_contains($resCetak['body'], 'Rp 720.000'), 'Print view total must equal Rp 720.000');
        assertHtmlPortrait($resCetak['body'], 'cetak_laporan_keuangan');
        assertSignaturesLeftAligned($resCetak['body'], 'cetak_laporan_keuangan');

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

$tests['test_iso_transport_leg_date_and_sptjm_official_number_protection'] = static function (): void {
    $pdo = Database::pdo();
    $ids = createTask11Fixtures($pdo);
    try {
        $sppdModel = new SppdModel($pdo);
        $canvasModel = new DocumentCanvasModel($pdo);

        // Finding 2: ISO transport leg date ('2097-10-06') renders as '( Tanggal 06 Okt 2097 )' in HTML & .docx XML
        $idIso = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => "SPRIN-ISO/UM.01/X/SARKDI-2097-{$ids['marker']}",
            'tgl_spt' => '2097-10-05',
            'maksud_perjalanan' => "Uji ISO Leg Date {$ids['marker']}",
            'alat_angkutan' => 'Pesawat Udara',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Jakarta',
            'tgl_berangkat' => '2097-10-06',
            'tgl_kembali' => '2097-10-07',
            'tgl_dikeluarkan' => '2097-10-05',
            'id_mak' => $ids['mak'][0],
            'id_pejabat_ppk' => $ids['pejabat']['ppk'],
            'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
            'status' => 'draft',
        ], [[
            'id_pegawai' => $ids['pegawai'][1],
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 2,
            'uang_harian_satuan' => 530000,
            'transport_rincian' => [
                ['rute' => 'Kendari ke Jakarta', 'tanggal' => '2097-10-06', 'nominal' => 2116700],
            ],
        ]], 1, false);
        $ids['sppd']['iso_leg'] = $idIso;

        $isoDetail = $sppdModel->findDetail($idIso);
        $isoPid = (int) $isoDetail['peserta'][0]['id_peserta'];
        $isoDoc = DocumentCanvasService::resolve('sppd_rincian_biaya', $idIso, $isoPid, $pdo);
        $isoHtml = renderCanvasPartial($isoDoc, 'editor');
        assertTrue(str_contains($isoHtml, '( Tanggal 06 Okt 2097 )'), 'HTML must format ISO leg date as ( Tanggal 06 Okt 2097 )');
        assertTrue(!str_contains($isoHtml, '( Tanggal 2097-10-06 )'), 'HTML must NOT render raw ISO leg date ( Tanggal 2097-10-06 )');

        $isoOut = sys_get_temp_dir() . '/esar_t11_iso_leg_' . bin2hex(random_bytes(4)) . '.docx';
        $ids['tmp_files'][] = $isoOut;
        WordExportService::exportDocx($isoDoc, $isoOut);
        $isoXml = readDocxXml($isoOut);
        assertTrue(str_contains($isoXml['document'], '( Tanggal 06 Okt 2097 )'), '.docx must format ISO leg date as ( Tanggal 06 Okt 2097 )');
        assertTrue(!str_contains($isoXml['document'], '( Tanggal 2097-10-06 )'), '.docx must NOT render raw ISO leg date ( Tanggal 2097-10-06 )');

        // Finding 5: Preview-era nomor_dokumen override on sppd_sptjm must NOT mask official KU.006/... after Selesai
        $idDraftSptjm = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => "SPRIN-PREV/OPS/III/SARKDI-2001-{$ids['marker']}",
            'tgl_spt' => '2001-03-08',
            'maksud_perjalanan' => "Uji Override Nomor Preview SPTJM {$ids['marker']}",
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Konawe',
            'tgl_berangkat' => '2001-03-09',
            'tgl_kembali' => '2001-03-09',
            'tgl_dikeluarkan' => '2001-03-08',
            'id_mak' => $ids['mak'][0],
            'id_pejabat_ppk' => $ids['pejabat']['ppk'],
            'id_pejabat_bendahara' => $ids['pejabat']['bendahara'],
            'sptjm_tgl' => '2001-03-10',
            'status' => 'draft',
        ], [[
            'id_pegawai' => $ids['pegawai'][1],
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 1,
            'uang_harian_satuan' => 500000,
        ]], 1, false);
        $ids['sppd']['prev_ovr'] = $idDraftSptjm;

        $prevDoc = DocumentCanvasService::resolve('sppd_sptjm', $idDraftSptjm, 0, $pdo);
        assertSame(true, (bool) ($prevDoc['extra']['is_preview'] ?? false), 'Draft SPTJM must be in preview mode');
        $canvasModel->save(
            'sppd_sptjm',
            $idDraftSptjm,
            0,
            ['nomor_dokumen' => 'PREVIEW-OVERRIDE-999'],
            [],
            (string) $prevDoc['source_hash'],
            0,
            1
        );
        $prevDocWithOvr = DocumentCanvasService::resolve('sppd_sptjm', $idDraftSptjm, 0, $pdo);
        assertSame('PREVIEW-OVERRIDE-999', DocumentCanvasService::fieldValue($prevDocWithOvr, 'nomor_dokumen'), 'Preview override applies while draft');

        // Transition to selesai -> official KU.006/1/III/SARKDI-2001 issued
        assertTrue($sppdModel->updateStatus($idDraftSptjm, 'selesai', false, 1), 'Transition to selesai must succeed');
        $issuedSptjm = (new SptjmModel($pdo))->findBySppd($idDraftSptjm);
        assertTrue(is_array($issuedSptjm), 'Official SPTJM must exist after selesai');
        $officialNomor = (string) $issuedSptjm['nomor_sptjm'];
        assertSame('KU.006/1/III/SARKDI-2001', $officialNomor, 'Official SPTJM number must be KU.006/1/III/SARKDI-2001');

        $officialDoc = DocumentCanvasService::resolve('sppd_sptjm', $idDraftSptjm, 0, $pdo);
        assertSame(false, (bool) ($officialDoc['extra']['is_preview'] ?? true), 'Issued SPTJM must not be preview');
        assertSame($officialNomor, DocumentCanvasService::fieldValue($officialDoc, 'nomor_dokumen'), 'Official KU.006/... number must win over preview override');
        assertSame(false, DocumentCanvasService::isFieldEdited($officialDoc, 'nomor_dokumen'), 'nomor_dokumen must not remain marked edited after issuance');

        $officialHtml = renderCanvasPartial($officialDoc, 'editor');
        assertTrue(str_contains($officialHtml, $officialNomor), 'Official SPTJM HTML must show official KU.006/... number');
        assertTrue(!str_contains($officialHtml, 'PREVIEW-OVERRIDE-999'), 'Official SPTJM HTML must NOT show preview override');

        $officialOut = sys_get_temp_dir() . '/esar_t11_sptjm_official_' . bin2hex(random_bytes(4)) . '.docx';
        $ids['tmp_files'][] = $officialOut;
        WordExportService::exportDocx($officialDoc, $officialOut);
        $officialXml = readDocxXml($officialOut);
        assertTrue(str_contains($officialXml['document'], $officialNomor), 'Official SPTJM .docx must show official KU.006/... number');
        assertTrue(!str_contains($officialXml['document'], 'PREVIEW-OVERRIDE-999'), 'Official SPTJM .docx must NOT show preview override');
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
