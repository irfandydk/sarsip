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
    '/models/AppSettingModel.php',
    '/models/MasterMakModel.php',
    '/models/MasterSbuModel.php',
    '/models/PenomoranModel.php',
    '/models/DocumentModel.php',
    '/models/PegawaiModel.php',
    '/models/PejabatModel.php',
    '/models/SppdModel.php',
    '/models/SptjmModel.php',
    '/controllers/FileViewController.php',
    '/controllers/SppdController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch an HTTP route in an isolated PHP subprocess (captures HTTP status, headers, flash & body).
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string, flash: array<int, array<string, mixed>>, location: string}
 */
function dispatchSppdSubprocess(
    ?string $role,
    int $userId,
    array $get,
    string $method = 'GET',
    array $post = [],
    bool $includeCsrf = true
): array {
    $marker = '__ESAR_TASK10_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));
    if (strtoupper($method) === 'POST' && $includeCsrf && !array_key_exists('_csrf', $post)) {
        $post['_csrf'] = $csrf;
    }

    $payload = base64_encode(json_encode([
        'root' => SARSIP_ROOT,
        'role' => $role,
        'userId' => $userId,
        'csrf' => $csrf,
        'includeCsrf' => $includeCsrf,
        'get' => $get,
        'post' => $post,
        'method' => strtoupper($method),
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
$_POST = $cfg['post'];
$_SERVER['REQUEST_METHOD'] = $cfg['method'];
$_SERVER['HTTP_HOST'] = 'sarsip.test';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_ACCEPT'] = 'text/html';
$_SESSION = ['_csrf_token' => $cfg['csrf']];

if (!empty($cfg['includeCsrf']) && $cfg['method'] === 'POST') {
    $_SERVER['HTTP_X_CSRF_TOKEN'] = $cfg['csrf'];
}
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
            break;
        }
    }
    $meta = [
        'status' => ($code === false ? 200 : $code),
        'location' => $location,
        'flash' => (isset($_SESSION['_flash_messages']) && is_array($_SESSION['_flash_messages'])) ? $_SESSION['_flash_messages'] : [],
    ];
    echo "\n" . $cfg['marker'] . json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
});

ob_start();
try {
    Router::dispatch();
} finally {
    echo (string) ob_get_clean();
}
PHP;

    $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($runner) . ' ' . escapeshellarg($payload);
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, SARSIP_ROOT);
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
    $flash = [];
    $body = $stdout;
    if ($pos !== false) {
        $rawMeta = trim(substr($stdout, $pos + strlen($marker)));
        $decoded = json_decode($rawMeta, true);
        if (is_array($decoded)) {
            $status = (int) ($decoded['status'] ?? 0);
            $location = (string) ($decoded['location'] ?? '');
            $flash = is_array($decoded['flash'] ?? null) ? $decoded['flash'] : [];
        } else {
            $status = (int) $rawMeta;
        }
        $body = substr($stdout, 0, $pos);
    }

    return ['status' => $status, 'body' => $body, 'stderr' => $stderr, 'location' => $location, 'flash' => $flash];
}

/**
 * Snapshot app_settings fields that SPTJM tests touch.
 *
 * @return array<string, mixed>
 */
function snapshotSettings(PDO $pdo): array
{
    $row = $pdo->query(
        'SELECT kode_unit_pencipta, kota_instansi, kode_satker, tgl_dipa, nomor_dipa, sptjm_kode_klas, sptjm_start_urut
         FROM app_settings ORDER BY id ASC LIMIT 1'
    )->fetch();
    return is_array($row) ? $row : [];
}

/**
 * Restore app_settings snapshot.
 *
 * @param array<string, mixed> $snapshot
 */
function restoreSettings(PDO $pdo, array $snapshot): void
{
    if ($snapshot === []) {
        return;
    }
    $id = (int) ($pdo->query('SELECT id FROM app_settings ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 0);
    if ($id <= 0) {
        return;
    }
    $stmt = $pdo->prepare(
        'UPDATE app_settings
         SET kode_unit_pencipta = ?, kota_instansi = ?, kode_satker = ?, tgl_dipa = ?, nomor_dipa = ?, sptjm_kode_klas = ?, sptjm_start_urut = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $snapshot['kode_unit_pencipta'],
        $snapshot['kota_instansi'],
        $snapshot['kode_satker'],
        $snapshot['tgl_dipa'],
        $snapshot['nomor_dipa'],
        $snapshot['sptjm_kode_klas'],
        (int) $snapshot['sptjm_start_urut'],
        $id,
    ]);
}

/**
 * Clean up all synthetic Task 10 rows (years 2097-2099 / TEST-T10 markers).
 */
function cleanupTestT10(
    PDO $pdo,
    array $sppdIds = [],
    array $makIds = [],
    array $sbuIds = [],
    array $pegawaiIds = [],
    array $penomoranIds = [],
    array $pejabatIds = [],
    array $docIds = [],
    array $docFiles = []
): void {
    if ($sppdIds !== []) {
        $ph = implode(',', array_fill(0, count($sppdIds), '?'));
        $pdo->prepare("DELETE FROM sppd_sptjm WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_peserta WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_perjalanan WHERE id_sppd IN ($ph)")->execute($sppdIds);
    }
    $pdo->exec("DELETE FROM sppd_sptjm WHERE tahun IN (2001, 2002, 2097, 2098, 2099)");
    $pdo->exec("DELETE FROM sppd_sptjm_sequences WHERE tahun IN (2001, 2002, 2097, 2098, 2099)");
    $pdo->exec("DELETE FROM sppd_spd_sequences WHERE tahun IN (2001, 2002, 2097, 2098, 2099)");
    $pdo->exec("DELETE FROM sppd_perjalanan WHERE YEAR(tgl_berangkat) IN (2001, 2002, 2097, 2098, 2099) OR nomor_spt LIKE 'TEST-T10-%'");

    if ($makIds !== []) {
        $ph = implode(',', array_fill(0, count($makIds), '?'));
        $pdo->prepare("DELETE FROM master_akun_mak WHERE id_mak IN ($ph)")->execute($makIds);
    }
    $pdo->exec("DELETE FROM master_akun_mak WHERE tahun_anggaran IN (2097, 2098, 2099) OR kode_akun LIKE 'TEST.T10.%'");

    if ($sbuIds !== []) {
        $ph = implode(',', array_fill(0, count($sbuIds), '?'));
        $pdo->prepare("DELETE FROM master_sbu WHERE id_sbu IN ($ph)")->execute($sbuIds);
    }
    $pdo->exec("DELETE FROM master_sbu WHERE tahun_anggaran IN (2097, 2098, 2099) OR nama_tarif LIKE 'TEST-T10-%'");

    if ($pegawaiIds !== []) {
        $ph = implode(',', array_fill(0, count($pegawaiIds), '?'));
        $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai IN ($ph)")->execute($pegawaiIds);
    }
    $pdo->exec("DELETE FROM pegawai WHERE nip LIKE '20970000888%'");

    if ($penomoranIds !== []) {
        $ph = implode(',', array_fill(0, count($penomoranIds), '?'));
        $pdo->prepare("DELETE FROM penomoran_surat WHERE id_penomoran IN ($ph)")->execute($penomoranIds);
    }
    $pdo->exec("DELETE FROM penomoran_surat WHERE nomor_surat LIKE 'TEST-T10-%'");

    if ($pejabatIds !== []) {
        $ph = implode(',', array_fill(0, count($pejabatIds), '?'));
        $pdo->prepare("DELETE FROM pejabat WHERE id_pejabat IN ($ph)")->execute($pejabatIds);
    }
    $pdo->exec("DELETE FROM pejabat WHERE nip LIKE '20970000777%'");

    if ($docIds !== []) {
        $ph = implode(',', array_fill(0, count($docIds), '?'));
        $pdo->prepare("DELETE FROM documents WHERE id_doc IN ($ph)")->execute($docIds);
    }
    $pdo->exec("DELETE FROM documents WHERE nomor_surat LIKE 'TEST-T10-%'");
    foreach ($docFiles as $file) {
        if (is_string($file) && $file !== '' && is_file($file)) {
            @unlink($file);
        }
    }
}

/**
 * Create 3 synthetic employees for Task 10 tests.
 *
 * @return int[]
 */
function seedPegawaiT10(PDO $pdo, array &$pegawaiIds): array
{
    $ins = $pdo->prepare(
        'INSERT INTO pegawai (nama_lengkap, nip, jabatan, pangkat_golongan, tingkat_biaya, no_rekening, nama_bank)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $rows = [
        ['TEST-T10 Pegawai Satu', '209700008881', 'Rescuer Mahir', 'Penata Muda (III/a)', 'C', '0011223344', 'BRI'],
        ['TEST-T10 Pegawai Dua', '209700008882', 'Rescuer Pertama', 'Pengatur Tk. I (II/d)', 'C', '0055667788', 'BNI'],
        ['TEST-T10 Pegawai Tiga', '209700008883', 'Rescuer Pemula', 'Pengatur (II/c)', 'D', '0099001122', 'Mandiri'],
    ];
    $ids = [];
    foreach ($rows as $r) {
        $ins->execute($r);
        $id = (int) $pdo->lastInsertId();
        $pegawaiIds[] = $id;
        $ids[] = $id;
    }
    return $ids;
}

$tests = [];

$tests['test_server_recalculates_costs_and_excludes_ikut_biaya_zero'] = static function (): void {
    assertTrue(class_exists('SppdModel'), 'SppdModel must exist');
    assertTrue(method_exists('SppdModel', 'saveWithPeserta'), 'SppdModel::saveWithPeserta() must exist');
    assertTrue(method_exists('SppdModel', 'findDetail'), 'SppdModel::findDetail() must exist');

    $pdo = Database::pdo();
    $model = new SppdModel($pdo);
    $pegawaiIds = [];
    $sppdIds = [];

    try {
        [$peg1, $peg2, $peg3] = seedPegawaiT10($pdo, $pegawaiIds);

        $idSppd = $model->saveWithPeserta([
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => 'TEST-T10-RECALC-001',
            'tgl_spt' => '2097-04-01',
            'dasar_spt' => 'Laporan kejadian SAR uji coba',
            'tembusan_spt' => 'Arsip',
            'maksud_perjalanan' => 'Uji hitung ulang server',
            'alat_angkutan' => 'Kendaraan Darat',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Konawe Selatan',
            'tgl_berangkat' => '2097-04-02',
            'tgl_kembali' => '2097-04-02',
            'lama_hari' => 99, // Tampered value must be ignored (inclusive = 1)
            'total_biaya' => 99999999, // Tampered POST total must be ignored
            'status' => 'draft',
        ], [
            [
                'id_pegawai' => $peg1,
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'jumlah_hari' => 1,
                'uang_harian_satuan' => 260000,
                'biaya_penginapan' => 0,
                'biaya_transport' => 0,
                'biaya_lain' => 0,
            ],
            [
                'id_pegawai' => $peg2,
                'peran' => 'pengikut',
                'ikut_biaya' => 1,
                'jumlah_hari' => 1,
                'uang_harian_satuan' => 130000,
                'biaya_penginapan' => 0,
                'biaya_transport' => 0,
                'biaya_lain' => 0,
            ],
            [
                'id_pegawai' => $peg3,
                'peran' => 'pengikut',
                'ikut_biaya' => 0,
                'jumlah_hari' => 1,
                'uang_harian_satuan' => 260000,
                'biaya_penginapan' => 500000,
                'biaya_transport' => 100000,
                'biaya_lain' => 50000,
            ],
        ], 1);
        $sppdIds[] = $idSppd;

        $detail = $model->findDetail($idSppd);
        assertTrue(is_array($detail), 'findDetail() must return array');
        assertSame(390000.0, (float) $detail['total_biaya'], 'Server must save total_biaya === 390000 ignoring tampered 99999999');
        assertSame(1, (int) $detail['lama_hari'], 'Server must calculate inclusive lama_hari === 1 ignoring tampered 99');
        assertSame(3, count($detail['peserta']), 'All 3 participants must be saved');

        $excluded = $detail['peserta'][2];
        assertSame(0, (int) $excluded['ikut_biaya'], 'Third participant must have ikut_biaya = 0');
        assertSame(0.0, (float) $excluded['uang_harian_satuan'], 'ikut_biaya=0 must zero uang_harian_satuan');
        assertSame(0.0, (float) $excluded['uang_harian_total'], 'ikut_biaya=0 must zero uang_harian_total');
        assertSame(0.0, (float) $excluded['biaya_penginapan'], 'ikut_biaya=0 must zero biaya_penginapan');
        assertSame(0.0, (float) $excluded['biaya_transport'], 'ikut_biaya=0 must zero biaya_transport');
        assertSame(0.0, (float) $excluded['biaya_lain'], 'ikut_biaya=0 must zero biaya_lain');
        assertSame(0.0, (float) $excluded['total_biaya'], 'ikut_biaya=0 must zero participant total_biaya');

        // Auto-snapshot bank account from pegawai table
        assertSame('0011223344', (string) $detail['peserta'][0]['no_rekening_snapshot'], 'Must auto-fill no_rekening_snapshot from pegawai');
        assertSame('BRI', (string) $detail['peserta'][0]['nama_bank_snapshot'], 'Must auto-fill nama_bank_snapshot from pegawai');

        // Reject negative values (both on ikut_biaya=1 and ikut_biaya=0)
        $negCases = [
            ['uang_harian_satuan' => -1000, 'ikut_biaya' => 1],
            ['biaya_penginapan' => '-5000', 'ikut_biaya' => 1],
            ['biaya_transport' => -1, 'ikut_biaya' => 1],
            ['biaya_lain' => '-250', 'ikut_biaya' => 0],
            ['jumlah_hari' => -2, 'ikut_biaya' => 1],
        ];
        foreach ($negCases as $case) {
            $threw = false;
            try {
                $model->saveWithPeserta([
                    'jenis_spd' => 'mandiri',
                    'kategori_kegiatan' => 'jaldis_umum',
                    'nomor_spt' => 'TEST-T10-NEG-001',
                    'tgl_spt' => '2097-04-01',
                    'maksud_perjalanan' => 'Neg test',
                    'tgl_berangkat' => '2097-04-02',
                    'tgl_kembali' => '2097-04-03',
                ], [
                    array_merge([
                        'id_pegawai' => $peg1,
                        'peran' => 'utama',
                        'ikut_biaya' => 1,
                        'jumlah_hari' => 2,
                        'uang_harian_satuan' => 100000,
                        'biaya_penginapan' => 0,
                        'biaya_transport' => 0,
                        'biaya_lain' => 0,
                    ], $case),
                ], 1);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            assertTrue($threw, 'Negative input must throw InvalidArgumentException: ' . json_encode($case));
        }

        // Reject tgl_kembali < tgl_berangkat
        $badDate = false;
        try {
            $model->saveWithPeserta([
                'jenis_spd' => 'mandiri',
                'kategori_kegiatan' => 'jaldis_umum',
                'nomor_spt' => 'TEST-T10-DATE-001',
                'tgl_spt' => '2097-04-01',
                'maksud_perjalanan' => 'Bad date',
                'tgl_berangkat' => '2097-04-05',
                'tgl_kembali' => '2097-04-02',
            ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'uang_harian_satuan' => 100000]], 1);
        } catch (InvalidArgumentException) {
            $badDate = true;
        }
        assertTrue($badDate, 'tgl_kembali < tgl_berangkat must throw InvalidArgumentException');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds);
    }
};

$tests['test_pagu_warning_is_non_blocking'] = static function (): void {
    assertTrue(method_exists('SppdModel', 'checkPaguWarning'), 'SppdModel::checkPaguWarning() must exist');

    $pdo = Database::pdo();
    $makModel = new MasterMakModel($pdo);
    $sppdModel = new SppdModel($pdo);
    $makIds = [];
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        [$peg1] = seedPegawaiT10($pdo, $pegawaiIds);
        $idMak = $makModel->create([
            'kode_akun' => 'TEST.T10.524111',
            'kode_mak' => '524111',
            'uraian' => 'Belanja Perjalanan Dinas Uji Pagu',
            'tahun_anggaran' => 2097,
            'pagu_anggaran' => 500000,
            'is_active' => 1,
        ]);
        $makIds[] = $idMak;

        $warningBefore = $sppdModel->checkPaguWarning($idMak, 750000.0);
        assertTrue(is_array($warningBefore), 'checkPaguWarning must return warning array when exceeding pagu');
        assertTrue(!empty($warningBefore['over_pagu']), 'over_pagu flag must be true');
        assertSame(250000.0, (float) $warningBefore['selisih_lebih'], 'selisih_lebih must be 250000');
        assertTrue(trim((string) ($warningBefore['message'] ?? '')) !== '', 'warning message must be non-empty');

        $okCheck = $sppdModel->checkPaguWarning($idMak, 300000.0);
        assertSame(null, $okCheck, 'checkPaguWarning must return null when within pagu');

        // Saving over-pagu trip MUST succeed (non-blocking for emergency SAR ops)
        $idSppd = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => 'TEST-T10-PAGU-001',
            'tgl_spt' => '2097-06-01',
            'maksud_perjalanan' => 'Operasi SAR melebihi pagu',
            'tempat_tujuan' => 'Wakatobi',
            'tgl_berangkat' => '2097-06-02',
            'tgl_kembali' => '2097-06-04',
            'id_mak' => $idMak,
            'status' => 'aktif',
        ], [
            [
                'id_pegawai' => $peg1,
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'jumlah_hari' => 3,
                'uang_harian_satuan' => 250000,
            ],
        ], 1);
        $sppdIds[] = $idSppd;

        $saved = $sppdModel->findDetail($idSppd);
        assertTrue(is_array($saved), 'Over-pagu trip must still be persisted');
        assertSame(750000.0, (float) $saved['total_biaya'], 'Over-pagu total_biaya must be saved');

        // Excluding itself when still within pagu returns null; checking additional 100k exceeds
        $warningExcl = $sppdModel->checkPaguWarning($idMak, 400000.0, $idSppd);
        assertSame(null, $warningExcl, 'checkPaguWarning with excludeSppdId must exclude current trip');
        $warningAdd = $sppdModel->checkPaguWarning($idMak, 100000.0);
        assertTrue(is_array($warningAdd) && (float) $warningAdd['proyeksi_serapan'] === 850000.0, 'proyeksi_serapan must sum existing aktif trip + new nominal');
    } finally {
        cleanupTestT10($pdo, $sppdIds, $makIds, [], $pegawaiIds);
    }
};

$tests['test_sptjm_gate_requires_selesai_status'] = static function (): void {
    assertTrue(class_exists('SptjmModel'), 'SptjmModel must exist');
    assertTrue(method_exists('SptjmModel', 'issueInTransaction'), 'SptjmModel::issueInTransaction() must exist');
    assertTrue(method_exists('SptjmModel', 'generateForSppd'), 'SptjmModel::generateForSppd() must exist');

    $pdo = Database::pdo();
    $settingsSnap = snapshotSettings($pdo);
    $sppdModel = new SppdModel($pdo);
    $sptjmModel = new SptjmModel($pdo);
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        [$peg1] = seedPegawaiT10($pdo, $pegawaiIds);
        $pdo->exec("UPDATE app_settings SET sptjm_kode_klas = 'KU.006', kode_unit_pencipta = 'SARKDI', sptjm_start_urut = 84");

        // Trip 1 in isolated year 2001 (no earlier years < 2001) (draft) — deleting draft wastes zero SPTJM numbers
        $idTemp = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-DRAFT-DEL',
            'tgl_spt' => '2001-05-01',
            'maksud_perjalanan' => 'Draft sementara dihapus',
            'tgl_berangkat' => '2001-05-02',
            'tgl_kembali' => '2001-05-02',
            'status' => 'draft',
            'sptjm_penerima' => 'Penerima Draft Awal',
            'sptjm_uraian' => 'Uraian Draft Awal',
            'sptjm_ppn' => 10000,
            'sptjm_pph' => 5000,
            'sptjm_tgl' => '2001-05-05',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $idTemp;
        assertSame(null, $sptjmModel->findBySppd($idTemp), 'Draft trip must not issue SPTJM');
        assertTrue($sppdModel->delete($idTemp), 'Draft trip must be deletable without admin override');
        $seqCount = (int) $pdo->query('SELECT COUNT(*) FROM sppd_sptjm_sequences WHERE tahun = 2001')->fetchColumn();
        assertSame(0, $seqCount, 'Deleting draft trip must waste zero SPTJM sequence numbers');

        // Trip 1 in isolated year 2001
        $id1 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-SPTJM-1',
            'tgl_spt' => '2001-05-01',
            'maksud_perjalanan' => 'Rakor Uji SPTJM 1',
            'tempat_tujuan' => 'Makassar',
            'tgl_berangkat' => '2001-05-02',
            'tgl_kembali' => '2001-05-03',
            'status' => 'draft',
            'sptjm_penerima' => 'Penerima Dari Trip',
            'sptjm_uraian' => 'Uraian Dari Trip',
            'sptjm_ppn' => 25000,
            'sptjm_pph' => 10000,
            'sptjm_tgl' => '2001-05-05',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 200000]], 1);
        $sppdIds[] = $id1;

        // Free edit of sptjm_* while draft/aktif
        $sppdModel->updateSptjmDraft($id1, [
            'sptjm_penerima' => 'Penerima Diubah Aktif',
            'sptjm_uraian' => 'Uraian Diubah Aktif',
            'sptjm_ppn' => '35.000',
            'sptjm_pph' => '12.000',
            'sptjm_tgl' => '2001-05-05',
        ]);

        // Gate 1: draft must throw on direct generateForSppd
        $draftBlocked = false;
        try {
            $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2001-05-05']);
        } catch (Throwable) {
            $draftBlocked = true;
        }
        assertTrue($draftBlocked, 'generateForSppd() on draft trip must throw exception');

        // Gate 2: aktif must throw on direct generateForSppd
        assertTrue($sppdModel->updateStatus($id1, 'aktif', false, 1), 'updateStatus to aktif must succeed');
        assertSame(null, $sptjmModel->findBySppd($id1), 'Aktif trip must not issue SPTJM');
        $aktifBlocked = false;
        try {
            $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2001-05-05']);
        } catch (Throwable) {
            $aktifBlocked = true;
        }
        assertTrue($aktifBlocked, 'generateForSppd() on aktif trip must throw exception');

        // Gate 3: updateStatus to selesai AUTO-ISSUES unpadded KU.006/84/V/SARKDI-2001 using sppd_perjalanan.sptjm_*
        assertTrue($sppdModel->updateStatus($id1, 'selesai', false, 1), 'updateStatus to selesai must succeed');
        $sptjm1 = $sptjmModel->findBySppd($id1);
        assertTrue(is_array($sptjm1), 'updateStatus(selesai) must auto-issue SPTJM in same transaction');
        assertSame('KU.006/84/V/SARKDI-2001', (string) $sptjm1['nomor_sptjm'], 'First SPTJM in empty year must honor sptjm_start_urut=84 without zero-padding');
        assertSame(84, (int) $sptjm1['nomor_urut'], 'nomor_urut must be 84');
        assertSame(2001, (int) $sptjm1['tahun'], 'tahun must be 2001');
        assertSame('Penerima Diubah Aktif', (string) $sptjm1['penerima'], 'Auto-SPTJM must copy sptjm_penerima from trip');
        assertSame('Uraian Diubah Aktif', (string) $sptjm1['uraian'], 'Auto-SPTJM must copy sptjm_uraian from trip');
        assertSame(35000.0, (float) $sptjm1['ppn'], 'Auto-SPTJM must copy sptjm_ppn from trip');
        assertSame(12000.0, (float) $sptjm1['pph'], 'Auto-SPTJM must copy sptjm_pph from trip');
        assertSame(400000.0, (float) $sptjm1['jumlah'], 'Auto-SPTJM gross jumlah must equal total_biaya');

        // issueInTransaction is idempotent; generateForSppd throws 409 on duplicate
        $pdo->beginTransaction();
        try {
            $idemp = $sptjmModel->issueInTransaction($pdo, $id1, 1);
            assertSame((string) $sptjm1['nomor_sptjm'], (string) $idemp['nomor_sptjm'], 'issueInTransaction must be idempotent');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $dupCode = 0;
        try {
            $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2001-05-06']);
        } catch (RuntimeException $e) {
            $dupCode = (int) $e->getCode();
        }
        assertSame(409, $dupCode, 'Duplicate generateForSppd() on same SPPD must throw RuntimeException 409');

        // Trip 2 saved directly with status=selesai in same year 2001 -> auto-issues 85
        $id2 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'latihan',
            'nomor_spt' => 'TEST-T10-SPTJM-2',
            'tgl_spt' => '2001-09-01',
            'maksud_perjalanan' => 'Latihan Uji SPTJM 2',
            'tgl_berangkat' => '2001-09-02',
            'tgl_kembali' => '2001-09-02',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-09-03',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 150000]], 1);
        $sppdIds[] = $id2;

        $sptjm2 = $sptjmModel->findBySppd($id2);
        assertTrue(is_array($sptjm2), 'saveWithPeserta(status=selesai) must auto-issue SPTJM');
        assertSame('KU.006/85/IX/SARKDI-2001', (string) $sptjm2['nomor_sptjm'], 'Second SPTJM in same year must increment to 85');
        assertSame(85, (int) $sptjm2['nomor_urut'], 'Second nomor_urut must be 85');

        // Trip 3 saved directly with status=selesai in new year 2002 -> MUST reset to 1 (unpadded)
        $id3 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'siaga_khusus',
            'nomor_spt' => 'TEST-T10-SPTJM-3',
            'tgl_spt' => '2002-01-02',
            'maksud_perjalanan' => 'Siaga Tahun Baru',
            'tgl_berangkat' => '2002-01-02',
            'tgl_kembali' => '2002-01-03',
            'status' => 'selesai',
            'sptjm_tgl' => '2002-01-05',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 180000]], 1);
        $sppdIds[] = $id3;

        $sptjm3 = $sptjmModel->findBySppd($id3);
        assertTrue(is_array($sptjm3), 'New year saveWithPeserta(status=selesai) must auto-issue SPTJM');
        assertSame('KU.006/1/I/SARKDI-2002', (string) $sptjm3['nomor_sptjm'], 'New year SPTJM must reset unpadded counter to 1');
        assertSame(1, (int) $sptjm3['nomor_urut'], 'New year nomor_urut must be 1');
        assertSame(2002, (int) $sptjm3['tahun'], 'New year must be 2002');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds);
        restoreSettings($pdo, $settingsSnap);
    }
};

$tests['test_sptjm_locks_trip_for_keuangan_but_allows_administrator'] = static function (): void {
    $pdo = Database::pdo();
    $settingsSnap = snapshotSettings($pdo);
    $sppdModel = new SppdModel($pdo);
    $sptjmModel = new SptjmModel($pdo);
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        [$peg1, $peg2] = seedPegawaiT10($pdo, $pegawaiIds);
        $pdo->exec("UPDATE app_settings SET sptjm_kode_klas = 'KU.006', kode_unit_pencipta = 'SARKDI', sptjm_start_urut = 10");

        $id1 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-1',
            'tgl_spt' => '2001-07-01',
            'maksud_perjalanan' => 'Trip Terkunci',
            'tgl_berangkat' => '2001-07-02',
            'tgl_kembali' => '2001-07-03',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-07-05',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 200000]], 1);
        $sppdIds[] = $id1;

        $sptjm = $sptjmModel->findBySppd($id1);
        assertTrue(is_array($sptjm), 'saveWithPeserta(status=selesai) must auto-issue SPTJM');
        $originalNomor = (string) $sptjm['nomor_sptjm'];
        assertSame('KU.006/10/VII/SARKDI-2001', $originalNomor, 'Issued SPTJM nomor must be KU.006/10/VII/SARKDI-2001');

        // keuangan (isAdminOverride = false) MUST be blocked with 403/exception
        $blockedEdit = false;
        try {
            $sppdModel->saveWithPeserta([
                'id_sppd' => $id1,
                'jenis_spd' => 'mandiri',
                'kategori_kegiatan' => 'jaldis_umum',
                'nomor_spt' => 'TEST-T10-LOCK-1-EDITED',
                'tgl_spt' => '2001-07-01',
                'maksud_perjalanan' => 'Tamper edit',
                'tgl_berangkat' => '2001-07-02',
                'tgl_kembali' => '2001-07-03',
            ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 999999]], 2, false);
        } catch (RuntimeException $e) {
            $blockedEdit = ($e->getCode() === 403);
        }
        assertTrue($blockedEdit, 'keuangan saveWithPeserta() on locked trip must throw 403 RuntimeException');

        $blockedStatus = false;
        try {
            $sppdModel->updateStatus($id1, 'aktif', false);
        } catch (RuntimeException $e) {
            $blockedStatus = ($e->getCode() === 403);
        }
        assertTrue($blockedStatus, 'keuangan updateStatus() on locked trip must throw 403 RuntimeException');

        $blockedDelete = false;
        try {
            $sppdModel->delete($id1, false);
        } catch (RuntimeException $e) {
            $blockedDelete = ($e->getCode() === 403);
        }
        assertTrue($blockedDelete, 'keuangan delete() on locked trip must throw 403 RuntimeException');

        // administrator WITH explicit override flag IS allowed, and nomor_sptjm is NOT recycled/changed
        $updatedId = $sppdModel->saveWithPeserta([
            'id_sppd' => $id1,
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-1-ADMIN',
            'tgl_spt' => '2001-07-01',
            'maksud_perjalanan' => 'Admin override edit',
            'tgl_berangkat' => '2001-07-02',
            'tgl_kembali' => '2001-07-03',
        ], [['id_pegawai' => $peg2, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 250000]], 1, true);
        assertSame($id1, $updatedId, 'Admin override edit must preserve id_sppd');

        $afterEdit = $sppdModel->findDetail($id1);
        assertSame('TEST-T10-LOCK-1-ADMIN', (string) $afterEdit['nomor_spt'], 'Admin override edit must persist');
        assertSame(500000.0, (float) $afterEdit['total_biaya'], 'Admin override edit must recalculate total_biaya');
        assertSame($originalNomor, (string) $afterEdit['sptjm']['nomor_sptjm'], 'Admin override must NOT change or recycle nomor_sptjm');

        $driftDetail = dispatchSppdSubprocess('administrator', 1, ['page' => 'sppd_detail', 'id' => (string) $id1], 'GET');
        assertSame(200, $driftDetail['status'], 'Admin GET overridden locked sppd_detail must return 200');
        assertTrue(str_contains($driftDetail['body'], 'Selisih Nominal Pasca-Override Administrator'), 'sppd_detail must show drift warning banner when total_biaya != sptjm.jumlah');

        assertTrue($sppdModel->updateStatus($id1, 'aktif', true), 'Admin override updateStatus must succeed');
        $afterStatus = $sppdModel->findDetail($id1);
        assertSame('aktif', (string) $afterStatus['status'], 'Admin override status must persist');
        assertSame($originalNomor, (string) $afterStatus['sptjm']['nomor_sptjm'], 'Admin override status change must keep nomor_sptjm');

        // Next trip in same year MUST receive 11 (never recycle 10)
        $id2 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-2',
            'tgl_spt' => '2001-07-10',
            'maksud_perjalanan' => 'Trip Berikutnya',
            'tgl_berangkat' => '2001-07-11',
            'tgl_kembali' => '2001-07-11',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-07-12',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id2;
        $sptjm2 = $sptjmModel->findBySppd($id2);
        assertSame('KU.006/11/VII/SARKDI-2001', (string) $sptjm2['nomor_sptjm'], 'Next SPTJM must be 11, not recycling 10');

        // Admin override delete on unlocked/locked earlier trip succeeds and does not recycle highest number (11)
        assertTrue($sppdModel->delete($id1, true), 'Admin override delete must succeed');
        assertSame(null, $sppdModel->findDetail($id1), 'Deleted trip must no longer exist');

        $id3 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-3',
            'tgl_spt' => '2001-08-01',
            'maksud_perjalanan' => 'Trip Ketiga',
            'tgl_berangkat' => '2001-08-02',
            'tgl_kembali' => '2001-08-02',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-08-03',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id3;
        $sptjm3 = $sptjmModel->findBySppd($id3);
        assertSame(12, (int) $sptjm3['nomor_urut'], 'SPTJM after admin delete of older trip must continue at 12');

        // Verify simplified locked sppd_detail hides Status/SPTJM cards while preserving Admin override delete/edit
        $adminDetail = dispatchSppdSubprocess('administrator', 1, ['page' => 'sppd_detail', 'id' => (string) $id3], 'GET');
        assertSame(200, $adminDetail['status'], 'Admin GET locked sppd_detail must return 200');
        assertTrue(!str_contains($adminDetail['body'], 'Status Perjalanan'), 'Simplified sppd_detail must NOT render removed Status Perjalanan card');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm-title="Hapus Data Terkunci (Override Admin)?"'), 'Locked admin delete button must carry data-confirm-title');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm-ok="Ya, Hapus"'), 'Locked admin delete button must carry data-confirm-ok');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm-danger="1"'), 'Locked admin delete button must carry data-confirm-danger="1"');
        assertTrue(str_contains($adminDetail['body'], 'Edit (Override)'), 'Admin locked sppd_detail must expose Edit (Override) link');

        $keuDetail = dispatchSppdSubprocess('keuangan', 2, ['page' => 'sppd_detail', 'id' => (string) $id3], 'GET');
        assertSame(200, $keuDetail['status'], 'Keuangan GET locked sppd_detail must return 200');
        assertTrue(!str_contains($keuDetail['body'], 'action=sppd_status'), 'Keuangan must NOT see sppd_status forms on locked trip');
        assertTrue(!str_contains($keuDetail['body'], 'action=sptjm_update'), 'Keuangan must NOT see editable sptjm_update form on locked trip');
        assertTrue(!str_contains($keuDetail['body'], 'name="admin_override"'), 'Keuangan must NOT see admin_override on locked trip');
        assertTrue(str_contains($adminDetail['body'], 'name="admin_override" value="1"'), 'Admin locked sppd_detail must include admin_override in delete override form');

        // (a) Admin hard-delete of HIGHEST-numbered SPTJM trip (12) must NOT recycle 12
        assertTrue($sppdModel->delete($id3, true), 'Admin hard-delete of highest-numbered trip (12) must succeed');
        $id4 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-4',
            'tgl_spt' => '2001-08-10',
            'maksud_perjalanan' => 'Trip Keempat',
            'tgl_berangkat' => '2001-08-11',
            'tgl_kembali' => '2001-08-11',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-08-12',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id4;
        $sptjm4 = $sptjmModel->findBySppd($id4);
        assertSame(13, (int) $sptjm4['nomor_urut'], 'Deleting highest-numbered trip (12) must advance next SPTJM to 13');
        assertSame('KU.006/13/VIII/SARKDI-2001', (string) $sptjm4['nomor_sptjm'], 'Next SPTJM nomor after deleting max must be 13');

        // (b) Admin hard-delete of ALL remaining trips in 2001 (so sole trip deleted) must NOT revert to sptjm_start_urut or 1
        assertTrue($sppdModel->delete($id2, true), 'Admin hard-delete of trip 11 must succeed');
        assertTrue($sppdModel->delete($id4, true), 'Admin hard-delete of sole remaining trip 13 must succeed');
        $id5 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-5',
            'tgl_spt' => '2001-08-20',
            'maksud_perjalanan' => 'Trip Setelah Hapus Sole',
            'tgl_berangkat' => '2001-08-21',
            'tgl_kembali' => '2001-08-21',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-08-22',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id5;
        $sptjm5 = $sptjmModel->findBySppd($id5);
        assertSame(14, (int) $sptjm5['nomor_urut'], 'Deleting sole trip of year (13) must advance next SPTJM to 14, not revert to start_urut (10) or 1');
        assertSame('KU.006/14/VIII/SARKDI-2001', (string) $sptjm5['nomor_sptjm'], 'Next SPTJM nomor after deleting sole trip must be 14');

        // Also ensure deleting all trips in 2001 still causes new year 2002 to reset to 1 (via sppd_sptjm_sequences earlier-year check)
        assertTrue($sppdModel->delete($id5, true), 'Admin hard-delete of trip 14 must succeed');
        $id2002 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-2002',
            'tgl_spt' => '2002-01-02',
            'maksud_perjalanan' => 'Trip Tahun Baru Pasca Hapus',
            'tgl_berangkat' => '2002-01-03',
            'tgl_kembali' => '2002-01-03',
            'status' => 'selesai',
            'sptjm_tgl' => '2002-01-04',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id2002;
        $sptjm2002 = $sptjmModel->findBySppd($id2002);
        assertSame(1, (int) $sptjm2002['nomor_urut'], 'New year 2002 must reset to 1 even if all 2001 trips were hard-deleted');
        assertSame('KU.006/1/I/SARKDI-2002', (string) $sptjm2002['nomor_sptjm'], 'New year 2002 nomor must be KU.006/1/I/SARKDI-2002');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds);
        restoreSettings($pdo, $settingsSnap);
    }
};

$tests['test_sptjm_ppn_pph_keeps_gross_jumlah'] = static function (): void {
    $pdo = Database::pdo();
    $settingsSnap = snapshotSettings($pdo);
    $sppdModel = new SppdModel($pdo);
    $sptjmModel = new SptjmModel($pdo);
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        [$peg1] = seedPegawaiT10($pdo, $pegawaiIds);
        $pdo->exec("UPDATE app_settings SET sptjm_kode_klas = 'KU.006', kode_unit_pencipta = 'SARKDI', sptjm_start_urut = 1, kode_satker = '614816', nomor_dipa = 'DIPA-TEST-2097', tgl_dipa = '2097-01-01'");

        $id = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-TAX-1',
            'tgl_spt' => '2097-10-01',
            'maksud_perjalanan' => 'Uji PPN PPh flat',
            'tgl_berangkat' => '2097-10-02',
            'tgl_kembali' => '2097-10-02',
            'status' => 'selesai',
            'sptjm_tgl' => '2097-10-05',
            'sptjm_ppn' => 100000,
            'sptjm_pph' => 20000,
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 1820000]], 1);
        $sppdIds[] = $id;

        $sptjm = $sptjmModel->findBySppd($id);
        assertTrue(is_array($sptjm), 'saveWithPeserta(status=selesai) must auto-issue SPTJM with flat taxes');

        assertSame(1820000.0, (float) $sptjm['jumlah'], 'Gross jumlah must remain 1820000 (not reduced by PPN/PPh)');
        assertSame(100000.0, (float) $sptjm['ppn'], 'PPN flat rupiah must be 100000');
        assertSame(20000.0, (float) $sptjm['pph'], 'PPh flat rupiah must be 20000');
        assertSame('614816', (string) $sptjm['kode_satker_snapshot'], 'kode_satker_snapshot must be captured');
        assertSame('DIPA-TEST-2097', (string) $sptjm['nomor_dipa_snapshot'], 'nomor_dipa_snapshot must be captured');
        assertSame('2097-01-01', (string) $sptjm['tgl_dipa_snapshot'], 'tgl_dipa_snapshot must be captured');

        // Updating PPN/PPh keeps gross jumlah and nomor_sptjm unchanged
        $updated = $sptjmModel->update((int) $sptjm['id_sptjm'], [
            'ppn' => '150.000',
            'pph' => '30.000',
        ]);
        assertSame(1820000.0, (float) $updated['jumlah'], 'Gross jumlah must remain 1820000 after tax update');
        assertSame(150000.0, (float) $updated['ppn'], 'Updated PPN must be 150000');
        assertSame(30000.0, (float) $updated['pph'], 'Updated PPh must be 30000');
        assertSame((string) $sptjm['nomor_sptjm'], (string) $updated['nomor_sptjm'], 'nomor_sptjm must remain immutable');

        // Negative PPN/PPh rejected
        $negTax = false;
        try {
            $sptjmModel->update((int) $sptjm['id_sptjm'], ['ppn' => -5000]);
        } catch (InvalidArgumentException) {
            $negTax = true;
        }
        assertTrue($negTax, 'Negative PPN must throw InvalidArgumentException');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds);
        restoreSettings($pdo, $settingsSnap);
    }
};

$tests['test_http_rbac_csrf_and_round_trip'] = static function (): void {
    $pdo = Database::pdo();
    $settingsSnap = snapshotSettings($pdo);
    $sppdIds = [];
    $pegawaiIds = [];
    $penomoranIds = [];
    $makIds = [];

    try {
        [$peg1, $peg2] = seedPegawaiT10($pdo, $pegawaiIds);
        $pdo->exec("UPDATE app_settings SET sptjm_kode_klas = 'KU.006', kode_unit_pencipta = 'SARKDI', sptjm_start_urut = 5");

        $insNo = $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, kategori, kode_klasifikasi, nomor_urut, status_terpakai)
             VALUES (?, ?, ?, ?, ?, ?, 'belum')"
        );
        $insNo->execute(['TEST-T10-NO/1/IV/SARKDI-2001', '2001-04-01', 'SPT Uji HTTP', 'Surat Tugas', 'KP.01', 1]);
        $idPenomoran = (int) $pdo->lastInsertId();
        $penomoranIds[] = $idPenomoran;

        // 1. RBAC blocks admin & kepegawaian
        foreach (['admin', 'kepegawaian'] as $blockedRole) {
            foreach (['sppd_list', 'sppd_form', 'sppd_detail'] as $pg) {
                $res = dispatchSppdSubprocess($blockedRole, 99, ['page' => $pg, 'id' => '1'], 'GET');
                assertSame(403, $res['status'], "Role {$blockedRole} must get 403 on GET ?page={$pg}");
            }
            foreach (['sppd_store', 'sppd_update', 'sppd_status', 'sppd_delete', 'sptjm_update'] as $act) {
                $res = dispatchSppdSubprocess($blockedRole, 99, ['action' => $act], 'POST', ['id_sppd' => '1']);
                assertSame(403, $res['status'], "Role {$blockedRole} must get 403 on POST ?action={$act}");
            }
        }
        // Removed route sptjm_generate must return 404
        $removedRes = dispatchSppdSubprocess('administrator', 1, ['action' => 'sptjm_generate'], 'POST', ['id_sppd' => '1']);
        assertSame(404, $removedRes['status'], 'Removed route sptjm_generate must return 404');

        // 2. CSRF enforced
        $csrfRes = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sppd_store'], 'POST', ['nomor_spt' => 'X'], false);
        assertSame(403, $csrfRes['status'], 'POST sppd_store without CSRF must return 403');

        // 3. GET views render cleanly without unsafe JS or CDNs
        foreach (['sppd_list', 'sppd_form'] as $pg) {
            $res = dispatchSppdSubprocess('keuangan', 1, ['page' => $pg], 'GET');
            assertSame(200, $res['status'], "GET ?page={$pg} must return 200 (stderr={$res['stderr']})");
            assertTrue(!preg_match('/\bwindow\.(alert|confirm|prompt)\s*\(/', $res['body']), "{$pg} must not use native alert/confirm/prompt");
            assertTrue(!str_contains($res['body'], 'innerHTML'), "{$pg} must not use innerHTML");
            assertTrue(!str_contains($res['body'], 'outerHTML'), "{$pg} must not use outerHTML");
            assertTrue(!str_contains($res['body'], 'document.write'), "{$pg} must not use document.write");
            assertTrue(!preg_match('/<(?:script|link)\b[^>]+(?:src|href)\s*=\s*["\']https?:\/\//i', $res['body']), "{$pg} must not load CDN assets");
        }
        $formRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_form'], 'GET');
        assertTrue(str_contains($formRes['body'], 'aria-label="Breadcrumb"'), 'sppd_form must render Breadcrumbs bar');
        assertTrue(str_contains($formRes['body'], 'Buat Perjalanan Dinas'), 'sppd_form create mode must show Buat Perjalanan Dinas');
        assertTrue(str_contains($formRes['body'], 'role="tablist"'), 'sppd_form must render wizard tablist');
        assertTrue(substr_count($formRes['body'], 'role="tab"') === 4, 'sppd_form must render 4 wizard tabs');
        assertTrue(substr_count($formRes['body'], 'role="tabpanel"') === 4, 'sppd_form must render 4 wizard tabpanels');
        assertTrue(str_contains($formRes['body'], 'aria-selected="true"'), 'sppd_form must mark active tab aria-selected');
        assertTrue(str_contains($formRes['body'], 'aria-current="step"'), 'sppd_form must mark active tab aria-current=step');
        assertTrue(str_contains($formRes['body'], 'id="btnOpenSprinPicker"'), 'sppd_form must render Sprin modal picker button');
        assertTrue(str_contains($formRes['body'], 'id="btnClearSprinPicker"'), 'sppd_form must render Sprin clear/manual button');
        assertTrue(!str_contains($formRes['body'], 'id="suratPickerSelect"'), 'sppd_form must NOT use dropdown suratPickerSelect');
        assertTrue(str_contains($formRes['body'], 'id="btnOpenPengikutModal"'), 'sppd_form must render multi-select Pengikut modal button');
        assertTrue(str_contains($formRes['body'], 'id="btnOpenExcelPaste"') && str_contains($formRes['body'], 'id="modalExcelPaste"'), 'sppd_form must render Excel paste modal');
        assertTrue(str_contains($formRes['body'], 'id="modalPesertaDetail"'), 'sppd_form must render peserta detail/multi-leg modal');
        assertTrue(str_contains($formRes['body'], 'id="sppd_sub_kategori"') && str_contains($formRes['body'], 'name="sub_kategori"'), 'sppd_form must render sub_kategori input');
        assertTrue(str_contains($formRes['body'], 'data-modal-picker="1"'), 'sppd_form must mark >10 selectors with data-modal-picker=1');
        assertTrue(str_contains($formRes['body'], 'name="id_doc"') && str_contains($formRes['body'], 'name="id_penomoran"'), 'sppd_form must include hidden id_doc and id_penomoran inputs');
        $sppdFormJsPath = SARSIP_ROOT . '/assets/js/sppd_form.js';
        assertTrue(str_contains($formRes['body'], 'js/sppd_form.js') && is_file($sppdFormJsPath), 'sppd_form must load external assets/js/sppd_form.js');
        $sppdFormSource = $formRes['body'] . "\n" . (string) file_get_contents($sppdFormJsPath);
        assertTrue(str_contains($sppdFormSource, 'transport_rincian') && str_contains($sppdFormSource, '+ Tambah Rute'), 'sppd_form must include multi-leg transport JS hooks');
        assertTrue(str_contains($sppdFormSource, 'penginapan_satuan') && str_contains($sppdFormSource, 'tgl_uang_harian') && str_contains($sppdFormSource, 'tgl_penginapan'), 'sppd_form must include penginapan_satuan and short date range fields');
        foreach (['sptjm_penerima', 'sptjm_uraian', 'sptjm_ppn', 'sptjm_pph', 'sptjm_tgl'] as $sInput) {
            assertTrue(str_contains($formRes['body'], 'name="' . $sInput . '"'), "sppd_form Step 4 must include {$sInput}");
        }
        foreach (['dasar_spt', 'tembusan_spt', 'id_pejabat_spt', 'sptjm_generate', 'step="100"', '!validateStepSilent', 'name="lembar_ke"', 'name="kode_no"'] as $forbidden) {
            assertTrue(!str_contains($sppdFormSource, $forbidden), "sppd_form must NOT contain {$forbidden}");
        }
        assertTrue(str_contains($sppdFormSource, 'const isDone = !isActive && s <= maxVisitedStep && s < 4 && validateStepSilent(s);'), 'sppd_form wizard badge must use non-inverted validateStepSilent check');
        assertTrue(str_contains($sppdFormSource, 'findNegativeInputInPanel(3)') && str_contains($sppdFormSource, 'findNegativeInputInPanel(4)') && str_contains($sppdFormSource, 'for (let s = 1; s <= 4; s++)'), 'sppd_form must validate raw negative numbers in Steps 3 and 4 on submit');
        assertTrue(str_contains($sppdFormSource, 'if (shouldAutofill)') && str_contains($sppdFormSource, 'Arsip Surat (terhubung)'), 'sppd_form syncSuratMeta(false) must preserve unindexed hidden letter links on initial load');
        $listRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_list'], 'GET');
        assertTrue(str_contains($listRes['body'], 'data-dt-root'), 'sppd_list must use DataTablePro');

        // 4. POST sppd_store (with tampered total_biaya & 2 participants)
        $storeRes = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sppd_store'], 'POST', [
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'operasi_sar',
            'id_penomoran' => (string) $idPenomoran,
            'nomor_spt' => 'TEST-T10-HTTP-001',
            'tgl_spt' => '2001-04-01',
            'maksud_perjalanan' => 'Uji HTTP E-SPPD',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Bau-Bau',
            'tgl_berangkat' => '2001-04-02',
            'tgl_kembali' => '2001-04-03',
            'total_biaya' => '99999999',
            'pegawai_utama' => (string) $peg1,
            'peserta' => [
                [
                    'id_pegawai' => (string) $peg1,
                    'peran' => 'utama',
                    'ikut_biaya' => '1',
                    'jumlah_hari' => '2',
                    'uang_harian_satuan' => '260.000',
                    'biaya_penginapan' => '0',
                    'biaya_transport' => '100.000',
                    'biaya_lain' => '0',
                ],
                [
                    'id_pegawai' => (string) $peg2,
                    'peran' => 'pengikut',
                    // ikut_biaya omitted -> unchecked checkbox -> 0
                    'jumlah_hari' => '2',
                    'uang_harian_satuan' => '260.000',
                    'biaya_penginapan' => '300.000',
                    'biaya_transport' => '0',
                    'biaya_lain' => '0',
                ],
            ],
        ]);
        assertSame('success', (string) ($storeRes['flash'][0]['type'] ?? ''), 'sppd_store must flash success (msg=' . ($storeRes['flash'][0]['message'] ?? '') . ', stderr=' . $storeRes['stderr'] . ')');

        $stmt = $pdo->prepare("SELECT id_sppd, total_biaya, status FROM sppd_perjalanan WHERE nomor_spt = 'TEST-T10-HTTP-001' LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch();
        assertTrue(is_array($row), 'sppd_store must persist trip');
        $idSppd = (int) $row['id_sppd'];
        $sppdIds[] = $idSppd;
        assertSame(520000.0, (float) $row['total_biaya'], 'HTTP store for operasi_sar must keep ONLY Uang Harian (2*260000 = 520000) and zero transport');

        // 5. GET sppd_detail renders cleanly (operasi_sar shows Daftar Nominatif sub_id=0 and hides Rincian Biaya card/buttons)
        $detailRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_detail', 'id' => (string) $idSppd], 'GET');
        assertSame(200, $detailRes['status'], 'GET sppd_detail must return 200');
        assertTrue(!str_contains($detailRes['body'], 'innerHTML'), 'sppd_detail must not use innerHTML');
        assertTrue(!preg_match('/\bwindow\.(alert|confirm|prompt)\s*\(/', $detailRes['body']), 'sppd_detail must not use native dialogs');
        assertTrue(str_contains($detailRes['body'], 'Daftar Nominatif Perjalanan Dinas'), 'Kolektif sppd_detail must show Daftar Nominatif Perjalanan Dinas row');
        assertTrue(str_contains($detailRes['body'], 'Lembar Visum'), 'Kolektif sppd_detail must show Lembar Visum row');
        assertTrue(str_contains($detailRes['body'], 'doc_type=sppd_visum&amp;ref_id=' . $idSppd . '&amp;sub_id=0'), 'Kolektif sppd_detail must link Lembar Visum with sub_id=0');
        assertTrue(str_contains($detailRes['body'], 'doc_type=sppd_rincian_biaya&amp;ref_id=' . $idSppd . '&amp;sub_id=0'), 'Kolektif sppd_detail must link Daftar Nominatif with sub_id=0');
        assertTrue(!str_contains($detailRes['body'], 'Rincian Biaya Perjalanan Dinas'), 'operasi_sar sppd_detail must NOT show Rincian Biaya Perjalanan Dinas row');
        assertTrue(str_contains($detailRes['body'], 'hanya membayarkan Uang Harian'), 'operasi_sar sppd_detail must explain Uang Harian only rule');
        assertTrue(!str_contains($detailRes['body'], 'doc_type=sppd_spt&amp;'), 'sppd_detail must NOT show removed sppd_spt row');
        assertTrue(str_contains($detailRes['body'], 'Pratinjau — nomor resmi terbit otomatis saat Selesai'), 'Draft sppd_detail must show preview subtitle for SPTJM');
        assertTrue(str_contains($detailRes['body'], 'Tetapkan Selesai'), 'Unlocked sppd_detail must show Tetapkan Selesai button');
        assertTrue(str_contains($detailRes['body'], 'data-confirm-title="Tetapkan Selesai &amp; Terbitkan Nomor SPTJM?"'), 'Tetapkan Selesai must have data-confirm-title');
        assertTrue(str_contains($detailRes['body'], 'data-confirm-ok="Ya, Selesai &amp; Terbitkan SPTJM"'), 'Tetapkan Selesai must have data-confirm-ok');
        assertTrue(str_contains($detailRes['body'], 'data-confirm-danger="1"'), 'Tetapkan Selesai must have data-confirm-danger=1');
        assertTrue(!str_contains($detailRes['body'], 'action=sptjm_update'), 'Simplified sppd_detail must NOT render removed SPTJM card/form');
        assertTrue(!str_contains($detailRes['body'], 'Status Perjalanan'), 'Simplified sppd_detail must NOT render removed Status Perjalanan card');
        assertTrue(str_contains($detailRes['body'], 'data-doc-preview-btn'), 'sppd_detail must expose Preview buttons');
        assertTrue(str_contains($detailRes['body'], 'data-doc-dl-pdf'), 'sppd_detail must expose PDF download menu option');
        assertTrue(str_contains($detailRes['body'], 'action=canvas_export_docx'), 'sppd_detail must expose Word (.docx) download menu option');
        foreach (['sptjm_generate', 'Pejabat SPT', 'step="100"', 'outerHTML', 'document.write'] as $forbidden) {
            assertTrue(!str_contains($detailRes['body'], $forbidden), "sppd_detail must NOT contain {$forbidden}");
        }

        // 5b. Mandiri supports 1 utama + 1 pengikut, exposes Daftar Nominatif card & per-peserta SPPD+Visum links
        $sppdModel = new SppdModel($pdo);
        $idMandiriMulti = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-MANDIRI-MULTI',
            'tgl_spt' => '2001-04-10',
            'maksud_perjalanan' => 'Uji Mandiri Multi Peserta',
            'tgl_berangkat' => '2001-04-11',
            'tgl_kembali' => '2001-04-12',
            'status' => 'draft',
            'sptjm_tgl' => '2001-04-15',
        ], [
            ['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 200000],
            ['id_pegawai' => $peg2, 'peran' => 'pengikut', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 150000],
        ], 1);
        $sppdIds[] = $idMandiriMulti;
        $mDetail = $sppdModel->findDetail($idMandiriMulti);
        assertSame(2, count($mDetail['peserta'] ?? []), 'Mandiri must accept 1 utama + 1 pengikut');
        $mRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_detail', 'id' => (string) $idMandiriMulti], 'GET');
        assertSame(200, $mRes['status'], 'GET mandiri multi-peserta sppd_detail must return 200');
        assertTrue(str_contains($mRes['body'], 'Daftar Nominatif Perjalanan Dinas'), 'Mandiri jaldis_umum must expose Daftar Nominatif Perjalanan Dinas card');
        assertTrue(str_contains($mRes['body'], 'Rincian Biaya Perjalanan Dinas'), 'Mandiri jaldis_umum must expose Rincian Biaya Perjalanan Dinas card');
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_rincian_biaya&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=0'), 'Mandiri must link sub_id=0');
        $pengikutPid = (int) $mDetail['peserta'][1]['id_peserta'];
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_mandiri&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=' . $pengikutPid), 'Mandiri participants table must expose per-peserta SPD link');
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_visum&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=' . $pengikutPid), 'Mandiri participants table must expose per-peserta Visum link');
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_rincian_biaya&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=' . $pengikutPid), 'Mandiri jaldis_umum participants table must expose per-peserta Rincian Biaya link');

        // 6. Edit sptjm_* freely via sptjm_update while draft
        $sptjmDraftUpd = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sptjm_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'sptjm_penerima' => 'Penerima HTTP Draft',
            'sptjm_uraian' => 'Uraian HTTP Draft',
            'sptjm_ppn' => '50.000',
            'sptjm_pph' => '10.000',
            'sptjm_tgl' => '2001-04-05',
        ]);
        assertSame('success', (string) ($sptjmDraftUpd['flash'][0]['type'] ?? ''), 'sptjm_update while draft must succeed');

        // 7. Transition status draft -> selesai auto-issues SPTJM and locks trip
        $stRes = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sppd_status'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'status' => 'selesai',
        ]);
        assertSame('success', (string) ($stRes['flash'][0]['type'] ?? ''), 'sppd_status to selesai must succeed');
        assertTrue(str_contains((string) ($stRes['flash'][0]['message'] ?? ''), 'KU.006/5/IV/SARKDI-2001'), 'sppd_status(selesai) toast must include auto-issued nomor_sptjm');

        // 7b. sppd_update transitioning draft -> selesai must flash auto-issued nomor_sptjm
        $updSelesaiRes = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idMandiriMulti,
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-MANDIRI-MULTI',
            'tgl_spt' => '2001-04-10',
            'maksud_perjalanan' => 'Uji Update ke Selesai',
            'tgl_berangkat' => '2001-04-11',
            'tgl_kembali' => '2001-04-12',
            'status' => 'selesai',
            'sptjm_tgl' => '2001-04-15',
            'peserta' => [
                ['id_pegawai' => (string) $peg1, 'peran' => 'utama', 'ikut_biaya' => '1', 'jumlah_hari' => '2', 'uang_harian_satuan' => '200000'],
                ['id_pegawai' => (string) $peg2, 'peran' => 'pengikut', 'ikut_biaya' => '1', 'jumlah_hari' => '2', 'uang_harian_satuan' => '150000'],
            ],
        ]);
        assertSame('success', (string) ($updSelesaiRes['flash'][0]['type'] ?? ''), 'sppd_update transitioning to selesai must succeed');
        assertTrue(str_contains((string) ($updSelesaiRes['flash'][0]['message'] ?? ''), 'KU.006/6/IV/SARKDI-2001'), 'sppd_update(selesai) toast must include auto-issued nomor_sptjm');

        // 8. keuangan blocked with HTTP 403 on locked trip update/status/delete/sptjm_update
        $kUpd = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => 'TAMPER',
            'tgl_spt' => '2001-04-01',
            'maksud_perjalanan' => 'Tamper',
            'tgl_berangkat' => '2001-04-02',
            'tgl_kembali' => '2001-04-03',
            'peserta' => [['id_pegawai' => (string) $peg1, 'peran' => 'utama', 'ikut_biaya' => '1', 'jumlah_hari' => '2', 'uang_harian_satuan' => '100000']],
        ]);
        assertSame(403, $kUpd['status'], 'keuangan POST sppd_update on locked trip must return 403');

        $kSt = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_status'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'status' => 'aktif',
        ]);
        assertSame(403, $kSt['status'], 'keuangan POST sppd_status on locked trip must return 403');

        $kDel = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_delete'], 'POST', [
            'id_sppd' => (string) $idSppd,
        ]);
        assertSame(403, $kDel['status'], 'keuangan POST sppd_delete on locked trip must return 403');

        $kSptjm = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sptjm_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'sptjm_ppn' => '99999',
        ]);
        assertSame(403, $kSptjm['status'], 'keuangan POST sptjm_update on locked trip must return 403');

        // administrator WITH admin_override=1 CAN update locked SPTJM taxes without changing nomor_sptjm or gross jumlah
        $admSptjm = dispatchSppdSubprocess('administrator', 1, ['action' => 'sptjm_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'admin_override' => '1',
            'sptjm_ppn' => '75.000',
            'sptjm_pph' => '15.000',
            'jumlah' => '1', // Tamper attempt must be ignored
        ]);
        assertSame('success', (string) ($admSptjm['flash'][0]['type'] ?? ''), 'admin override sptjm_update must succeed');
        $sptjmAfterAdm = (new SptjmModel($pdo))->findBySppd($idSppd);
        assertSame('KU.006/5/IV/SARKDI-2001', (string) $sptjmAfterAdm['nomor_sptjm'], 'admin sptjm_update must preserve nomor_sptjm');
        assertSame(520000.0, (float) $sptjmAfterAdm['jumlah'], 'admin sptjm_update must preserve gross jumlah');
        assertSame(75000.0, (float) $sptjmAfterAdm['ppn'], 'admin sptjm_update must update ppn');
    } finally {
        cleanupTestT10($pdo, $sppdIds, $makIds, [], $pegawaiIds, $penomoranIds);
        restoreSettings($pdo, $settingsSnap);
    }
};

$tests['test_combined_doc_select_and_fileview_keuangan_auth'] = static function (): void {
    $pdo = Database::pdo();
    $sppdModel = new SppdModel($pdo);
    $docModel = new DocumentModel($pdo);
    $sppdIds = [];
    $pegawaiIds = [];
    $docIds = [];
    $docFiles = [];

    try {
        [$peg1] = seedPegawaiT10($pdo, $pegawaiIds);
        $asliDir = UPLOADS_DIR . '/doc_asli';
        if (!is_dir($asliDir)) {
            mkdir($asliDir, 0755, true);
        }

        $linkedPdfName = 'TEST_T10_LINKED_' . bin2hex(random_bytes(4)) . '.pdf';
        $unlinkedPdfName = 'TEST_T10_UNLINKED_' . bin2hex(random_bytes(4)) . '.pdf';
        $publicPdfName = 'TEST_T10_PUBLIC_' . bin2hex(random_bytes(4)) . '.pdf';
        $linkedPdfPath = $asliDir . '/' . $linkedPdfName;
        $unlinkedPdfPath = $asliDir . '/' . $unlinkedPdfName;
        $publicPdfPath = $asliDir . '/' . $publicPdfName;
        file_put_contents($linkedPdfPath, "%PDF-1.4\n%test\n");
        file_put_contents($unlinkedPdfPath, "%PDF-1.4\n%test\n");
        file_put_contents($publicPdfPath, "%PDF-1.4\n%test\n");
        $docFiles[] = $linkedPdfPath;
        $docFiles[] = $unlinkedPdfPath;
        $docFiles[] = $publicPdfPath;

        $linkedHash = hash_file('sha256', $linkedPdfPath);
        $unlinkedHash = hash_file('sha256', $unlinkedPdfPath);
        $publicHash = hash_file('sha256', $publicPdfPath);

        $insDoc = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, visibility, file_path, file_hash, status_retensi)
             VALUES (1, ?, ?, ?, ?, ?, ?, ?, 'aktif')"
        );
        $insDoc->execute(['TEST-T10 Surat Biasa Privat', 'TEST-T10-SK-001', '2097-06-05', 'Surat Keluar', 'private', $unlinkedPdfName, $unlinkedHash]);
        $idUnlinkedDoc = (int) $pdo->lastInsertId();
        $docIds[] = $idUnlinkedDoc;

        $insDoc->execute(['TEST-T10 Surat Biasa Publik', 'TEST-T10-SK-PUB', '2097-06-04', 'Surat Keluar', 'public', $publicPdfName, $publicHash]);
        $idPublicDoc = (int) $pdo->lastInsertId();
        $docIds[] = $idPublicDoc;

        $insDoc->execute(['TEST-T10 Surat Perintah', 'TEST-T10-SP-001', '2097-06-01', 'Surat Perintah', 'private', $linkedPdfName, $linkedHash]);
        $idLinkedDoc = (int) $pdo->lastInsertId();
        $docIds[] = $idLinkedDoc;

        // listForSppdSelect(false) prioritizes 'Surat Perintah' and omits QR token hashes
        $list = $docModel->listForSppdSelect(false);
        assertTrue(!array_key_exists('file_hash', $list[0] ?? []), 'listForSppdSelect must not expose file_hash');
        assertTrue(!array_key_exists('signed_file_hash', $list[0] ?? []), 'listForSppdSelect must not expose signed_file_hash');
        $posSp = null;
        $posSk = null;
        $posPub = null;
        foreach ($list as $idx => $row) {
            if ((int) $row['id_doc'] === $idLinkedDoc) {
                $posSp = $idx;
            }
            if ((int) $row['id_doc'] === $idUnlinkedDoc) {
                $posSk = $idx;
            }
            if ((int) $row['id_doc'] === $idPublicDoc) {
                $posPub = $idx;
            }
        }
        assertTrue($posSp !== null && $posSk !== null && $posPub !== null, 'All 3 test docs must appear in listForSppdSelect(false)');
        assertTrue($posSp < $posSk && $posSp < $posPub, 'Surat Perintah must sort ahead of other categories');

        // listForSppdSelect(true) for keuangan includes SP + public, excludes private non-SP
        $keuIds = array_map(static fn (array $r): int => (int) $r['id_doc'], $docModel->listForSppdSelect(true));
        assertTrue(in_array($idLinkedDoc, $keuIds, true), 'listForSppdSelect(true) must include private Surat Perintah');
        assertTrue(in_array($idPublicDoc, $keuIds, true), 'listForSppdSelect(true) must include public non-SP doc');
        assertTrue(!in_array($idUnlinkedDoc, $keuIds, true), 'listForSppdSelect(true) must exclude private non-SP doc');

        // listForSppdSelect(false, true) & PenomoranModel::listUnused(true) strictly return Surat Perintah (SPRIN) only
        $sprinDocs = $docModel->listForSppdSelect(false, true);
        $sprinDocIds = array_map(static fn (array $r): int => (int) $r['id_doc'], $sprinDocs);
        assertTrue(in_array($idLinkedDoc, $sprinDocIds, true), 'SPRIN filter must include Surat Perintah');
        assertTrue(!in_array($idUnlinkedDoc, $sprinDocIds, true), 'SPRIN filter must exclude private Surat Keluar');
        assertTrue(!in_array($idPublicDoc, $sprinDocIds, true), 'SPRIN filter must exclude public Surat Keluar');

        // keuangan (restrictDocVisibility=true) can link private Surat Perintah and public doc
        $idSppd = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'id_doc' => $idLinkedDoc,
            'nomor_spt' => 'TEST-T10-SP-001',
            'tgl_spt' => '2097-06-01',
            'maksud_perjalanan' => 'Uji Tautan Arsip Surat',
            'tgl_berangkat' => '2097-06-02',
            'tgl_kembali' => '2097-06-03',
            'status' => 'draft',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 100000]], 2, false, true);
        $sppdIds[] = $idSppd;

        $idSppdPub = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'id_doc' => $idPublicDoc,
            'nomor_spt' => 'TEST-T10-SK-PUB',
            'tgl_spt' => '2097-06-04',
            'maksud_perjalanan' => 'Uji Tautan Publik',
            'tgl_berangkat' => '2097-06-04',
            'tgl_kembali' => '2097-06-04',
            'status' => 'draft',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 2, false, true);
        $sppdIds[] = $idSppdPub;

        // keuangan (restrictDocVisibility=true) MUST be denied (403) when linking private non-SP doc
        $linkDeniedCode = 0;
        try {
            $sppdModel->saveWithPeserta([
                'jenis_spd' => 'mandiri',
                'kategori_kegiatan' => 'operasi_sar',
                'id_doc' => $idUnlinkedDoc,
                'nomor_spt' => 'TEST-T10-SK-001',
                'tgl_spt' => '2097-06-05',
                'maksud_perjalanan' => 'Coba Tautan Privat Non-SP',
                'tgl_berangkat' => '2097-06-05',
                'tgl_kembali' => '2097-06-05',
                'status' => 'draft',
            ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 2, false, true);
        } catch (RuntimeException $e) {
            $linkDeniedCode = (int) $e->getCode();
        }
        assertSame(403, $linkDeniedCode, 'keuangan linking private non-SP doc must throw RuntimeException 403');

        // HTTP POST sppd_store by keuangan with private non-SP id_doc must return 403
        $httpLinkDenied = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_store'], 'POST', [
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'id_doc' => (string) $idUnlinkedDoc,
            'nomor_spt' => 'TEST-T10-SK-001',
            'tgl_spt' => '2097-06-05',
            'maksud_perjalanan' => 'HTTP Coba Privat Non-SP',
            'tgl_berangkat' => '2097-06-05',
            'tgl_kembali' => '2097-06-05',
            'peserta' => [['id_pegawai' => (string) $peg1, 'peran' => 'utama', 'ikut_biaya' => '1', 'jumlah_hari' => '1', 'uang_harian_satuan' => '100000']],
        ]);
        assertSame(403, $httpLinkDenied['status'], 'HTTP keuangan sppd_store with private non-SP id_doc must return 403');

        // Even if administrator links the private non-SP doc, keuangan MUST still get 403 from FileViewController
        $idSppdAdminPriv = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'operasi_sar',
            'id_doc' => $idUnlinkedDoc,
            'nomor_spt' => 'TEST-T10-SK-001',
            'tgl_spt' => '2097-06-05',
            'maksud_perjalanan' => 'Admin tautkan privat non-SP',
            'tgl_berangkat' => '2097-06-05',
            'tgl_kembali' => '2097-06-05',
            'status' => 'draft',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1, false, false);
        $sppdIds[] = $idSppdAdminPriv;

        $detail = $sppdModel->findDetail($idSppd);
        assertSame($idLinkedDoc, (int) $detail['id_doc'], 'id_doc must persist');
        assertSame($linkedPdfName, (string) $detail['doc_file_path'], 'doc_file_path must be joined');
        assertSame('Surat Perintah', (string) $detail['doc_kategori'], 'doc_kategori must be joined');

        // Verify sppd_detail renders "PDF Sprin" & sppd_form edit mode preselects doc:{id}
        $linkedDetailRes = dispatchSppdSubprocess('keuangan', 2, ['page' => 'sppd_detail', 'id' => (string) $idSppd], 'GET');
        assertSame(200, $linkedDetailRes['status'], 'GET linked sppd_detail must return 200');
        assertTrue(str_contains($linkedDetailRes['body'], 'PDF Sprin'), 'Linked sppd_detail must render PDF Sprin button');
        assertTrue(str_contains($linkedDetailRes['body'], 'action=file_view&amp;scope=doc&amp;id=' . $idLinkedDoc . '&amp;variant=asli&amp;inline=1'), 'PDF Sprin button must link to file_view doc inline');

        $linkedFormRes = dispatchSppdSubprocess('keuangan', 2, ['page' => 'sppd_form', 'id' => (string) $idSppd], 'GET');
        assertSame(200, $linkedFormRes['status'], 'GET edit sppd_form must return 200');
        assertTrue(str_contains($linkedFormRes['body'], 'Edit Perjalanan Dinas'), 'Edit sppd_form breadcrumb/header must show Edit Perjalanan Dinas');
        assertTrue(str_contains($linkedFormRes['body'], 'TEST-T10-SP-001'), 'Edit sppd_form must show current nomor_spt');
        assertTrue(str_contains($linkedFormRes['body'], 'value="' . $idLinkedDoc . '"'), 'Edit sppd_form must populate hidden id_doc');

        $counts = $sppdModel->docUsageCounts();
        assertSame(1, (int) ($counts[$idLinkedDoc] ?? 0), 'docUsageCounts must report 1');
        $countsExcl = $sppdModel->docUsageCounts($idSppd);
        assertSame(0, (int) ($countsExcl[$idLinkedDoc] ?? 0), 'docUsageCounts must exclude self');

        // Backward-compatible static signature check
        $keuUser = ['id_user' => 2, 'role' => 'keuangan'];
        assertSame(false, FileViewController::authorizeDocument(['id_user' => 1, 'visibility' => 'private', 'kategori' => 'Surat Perintah'], $keuUser), 'Default linkedToSppd=false must deny private SP doc');
        assertSame(true, FileViewController::authorizeDocument(['id_user' => 1, 'visibility' => 'private', 'kategori' => 'Surat Perintah'], $keuUser, null, true), 'linkedToSppd=true must allow keuangan on Surat Perintah');
        assertSame(false, FileViewController::authorizeDocument(['id_user' => 1, 'visibility' => 'private', 'kategori' => 'Surat Keluar'], $keuUser, null, true), 'linkedToSppd=true must still deny keuangan on private non-SP doc');
        assertSame(false, FileViewController::authorizeDocument(['id_user' => 1, 'visibility' => 'public', 'kategori' => 'Surat Keluar'], $keuUser, null, false), 'public non-SP doc must be denied for keuangan via id_doc (SEC-01)');

        // authorizeAndResolve allows keuangan on linked private SP, denies non-SP docs (even public or linked)
        $resAllowed = FileViewController::authorizeAndResolve('doc', $idLinkedDoc, 'inline', null, $keuUser, $pdo);
        assertSame(200, (int) $resAllowed['status'], 'keuangan must access private Surat Perintah PDF linked via sppd_perjalanan.id_doc');
        $resPublic = FileViewController::authorizeAndResolve('doc', $idPublicDoc, 'inline', null, $keuUser, $pdo);
        assertSame(403, (int) $resPublic['status'], 'keuangan must get 403 on public non-SP PDF via id_doc (SEC-01)');
        $resDenied = FileViewController::authorizeAndResolve('doc', $idUnlinkedDoc, 'inline', null, $keuUser, $pdo);
        assertSame(403, (int) $resDenied['status'], 'keuangan must get 403 on private non-SP PDF even if linked');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds, [], [], $docIds, $docFiles);
    }
};

$tests['test_multi_leg_transport_and_penginapan_satuan'] = static function (): void {
    $pdo = Database::pdo();
    $sppdModel = new SppdModel($pdo);
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        [$peg1, $peg2] = seedPegawaiT10($pdo, $pegawaiIds);

        $idSppd = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-TRANS-001',
            'tgl_spt' => '2097-10-01',
            'maksud_perjalanan' => 'Uji Multi Rute & Penginapan Satuan',
            'tgl_berangkat' => '2097-10-06',
            'tgl_kembali' => '2097-10-08',
            'status' => 'draft',
        ], [
            [
                'id_pegawai' => $peg1,
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'jumlah_hari' => 3,
                'jumlah_malam' => 2,
                'uang_harian_satuan' => 530000,
                'tgl_uang_harian' => 'Tanggal 06 s.d 08 Okt 2026',
                'penginapan_satuan' => 500000,
                'biaya_penginapan' => 1, // Must be overridden by 500000 * 2 = 1000000
                'tgl_penginapan' => 'Tanggal 06 dan 07 Okt 2026',
                'biaya_transport' => 99, // Must be overridden by sum of valid legs
                'transport_rincian' => [
                    ['rute' => 'Kendari - Makassar (PP)', 'tanggal' => '06 Okt 2026', 'nominal' => '1.200.000'],
                    ['rute' => 'Taksi Bandara', 'tanggal' => '08 Okt 2026', 'nominal' => '150.000'],
                    ['rute' => '', 'tanggal' => '', 'nominal' => 0], // Blank row skipped
                ],
                'biaya_lain' => 0,
            ],
            [
                'id_pegawai' => $peg2,
                'peran' => 'pengikut',
                'ikut_biaya' => 0,
                'jumlah_hari' => 3,
                'jumlah_malam' => 2,
                'uang_harian_satuan' => 530000,
                'penginapan_satuan' => 500000,
                'transport_rincian' => [
                    ['rute' => 'Harus Dinolkan', 'tanggal' => '06 Okt 2026', 'nominal' => 250000],
                ],
            ],
        ], 1);
        $sppdIds[] = $idSppd;

        $detail = $sppdModel->findDetail($idSppd);
        $p1 = $detail['peserta'][0];
        $p2 = $detail['peserta'][1];

        assertSame(500000.0, (float) $p1['penginapan_satuan'], 'penginapan_satuan must persist');
        assertSame(1000000.0, (float) $p1['biaya_penginapan'], 'biaya_penginapan must equal 500000 * 2');
        assertSame(1350000.0, (float) $p1['biaya_transport'], 'biaya_transport must sum multi-leg transport');
        assertSame(2, count($p1['transport_rincian']), 'Blank transport leg must be skipped');
        assertSame('Kendari - Makassar (PP)', (string) $p1['transport_rincian'][0]['rute'], 'First leg rute mismatch');
        assertSame('Tanggal 06 s.d 08 Okt 2026', (string) $p1['tgl_uang_harian'], 'tgl_uang_harian must persist');
        assertSame('Tanggal 06 dan 07 Okt 2026', (string) $p1['tgl_penginapan'], 'tgl_penginapan must persist');
        assertSame(3940000.0, (float) $p1['total_biaya'], 'p1 total must be 3*530k + 1M + 1.35M = 3.94M');

        // ikut_biaya = 0 zeroes everything including penginapan_satuan & transport_rincian_json
        assertSame(0.0, (float) $p2['penginapan_satuan'], 'ikut_biaya=0 must zero penginapan_satuan');
        assertSame(0.0, (float) $p2['biaya_penginapan'], 'ikut_biaya=0 must zero biaya_penginapan');
        assertSame(0.0, (float) $p2['biaya_transport'], 'ikut_biaya=0 must zero biaya_transport');
        assertSame(null, $p2['transport_rincian_json'], 'ikut_biaya=0 must null transport_rincian_json');
        assertSame([], $p2['transport_rincian'], 'ikut_biaya=0 must decode transport_rincian as empty array');
        assertSame(0.0, (float) $p2['total_biaya'], 'ikut_biaya=0 must zero total_biaya');
        assertSame(3940000.0, (float) $detail['total_biaya'], 'Trip total_biaya must exclude ikut_biaya=0');

        // Verify sppd_detail renders itemized multi-leg transport, penginapan_satuan, and short date strings
        $legDetailRes = dispatchSppdSubprocess('keuangan', 2, ['page' => 'sppd_detail', 'id' => (string) $idSppd], 'GET');
        assertSame(200, $legDetailRes['status'], 'GET multi-leg sppd_detail must return 200');
        assertTrue(str_contains($legDetailRes['body'], 'Kendari - Makassar (PP)'), 'sppd_detail must render first transport leg route');
        assertTrue(str_contains($legDetailRes['body'], 'Taksi Bandara'), 'sppd_detail must render second transport leg route');
        assertTrue(str_contains($legDetailRes['body'], 'Tanggal 06 s.d 08 Okt 2026'), 'sppd_detail must render tgl_uang_harian');
        assertTrue(str_contains($legDetailRes['body'], 'Tanggal 06 dan 07 Okt 2026'), 'sppd_detail must render tgl_penginapan');
        assertTrue(str_contains($legDetailRes['body'], '2 &times; Rp 500.000'), 'sppd_detail must render jumlah_malam * penginapan_satuan');

        // Negative leg nominal rejected
        $negLeg = false;
        try {
            $sppdModel->saveWithPeserta([
                'jenis_spd' => 'mandiri',
                'kategori_kegiatan' => 'jaldis_umum',
                'nomor_spt' => 'TEST-T10-TRANS-NEG',
                'tgl_spt' => '2097-10-01',
                'maksud_perjalanan' => 'Neg leg test',
                'tgl_berangkat' => '2097-10-06',
                'tgl_kembali' => '2097-10-06',
            ], [[
                'id_pegawai' => $peg1,
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'transport_rincian' => [['rute' => 'Neg', 'nominal' => -5000]],
            ]], 1);
        } catch (InvalidArgumentException) {
            $negLeg = true;
        }
        assertTrue($negLeg, 'Negative transport leg nominal must throw InvalidArgumentException');

        // Negative penginapan_satuan rejected
        $negHotel = false;
        try {
            $sppdModel->saveWithPeserta([
                'jenis_spd' => 'mandiri',
                'kategori_kegiatan' => 'jaldis_umum',
                'nomor_spt' => 'TEST-T10-HOTEL-NEG',
                'tgl_spt' => '2097-10-01',
                'maksud_perjalanan' => 'Neg hotel test',
                'tgl_berangkat' => '2097-10-06',
                'tgl_kembali' => '2097-10-06',
            ], [[
                'id_pegawai' => $peg1,
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'penginapan_satuan' => -100,
            ]], 1);
        } catch (InvalidArgumentException) {
            $negHotel = true;
        }
        assertTrue($negHotel, 'Negative penginapan_satuan must throw InvalidArgumentException');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds);
    }
};

$tests['test_final_fix_wave_legacy_id_doc_and_empty_leg'] = static function (): void {
    $pdo = Database::pdo();
    $sppdModel = new SppdModel($pdo);
    $sppdIds = [];
    $pegawaiIds = [];
    $pejabatIds = [];
    $docIds = [];
    $docFiles = [];

    try {
        [$peg1] = seedPegawaiT10($pdo, $pegawaiIds);

        // Seed legacy Pejabat SPT
        $insPj = $pdo->prepare('INSERT INTO pejabat (nama_lengkap, nip, jabatan, is_active) VALUES (?, ?, ?, ?)');
        $insPj->execute(['TEST-T10 Pejabat SPT Legacy', '209700007771', 'Kepala Kantor Uji', 'yes']);
        $idPjSpt = (int) $pdo->lastInsertId();
        $pejabatIds[] = $idPjSpt;

        // Seed two private non-SP documents
        $asliDir = UPLOADS_DIR . '/doc_asli';
        if (!is_dir($asliDir)) {
            mkdir($asliDir, 0755, true);
        }
        $insDoc = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, visibility, file_path, file_hash, status_retensi)
             VALUES (1, ?, ?, ?, 'Surat Keluar', 'private', ?, ?, 'aktif')"
        );
        $privIds = [];
        foreach (['A', 'B'] as $tag) {
            $fname = "TEST_T10_PRIV_{$tag}_" . bin2hex(random_bytes(4)) . '.pdf';
            $fpath = $asliDir . '/' . $fname;
            file_put_contents($fpath, "%PDF-1.4\n%priv-{$tag}\n");
            $docFiles[] = $fpath;
            $insDoc->execute(["TEST-T10 Privat {$tag}", "TEST-T10-PRIV-{$tag}", '2097-07-01', $fname, hash_file('sha256', $fpath)]);
            $did = (int) $pdo->lastInsertId();
            $docIds[] = $did;
            $privIds[$tag] = $did;
        }

        // 1 + 3 + 4: Create draft trip as admin with legacy SPT fields + admin-linked private non-SP docA + flat transport
        $idSppd = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'id_doc' => $privIds['A'],
            'nomor_spt' => 'TEST-T10-FIXWAVE-001',
            'tgl_spt' => '2097-07-01',
            'dasar_spt' => 'Dasar SPT Legacy Wajib Terjaga',
            'tembusan_spt' => "1. Arsip\n2. Pimpinan",
            'id_pejabat_spt' => $idPjSpt,
            'maksud_perjalanan' => 'Maksud Awal',
            'tgl_berangkat' => '2097-07-02',
            'tgl_kembali' => '2097-07-03',
            'status' => 'draft',
        ], [[
            'id_pegawai' => $peg1,
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 2,
            'uang_harian_satuan' => 200000,
            'biaya_transport' => 450000,
        ]], 1, false, false);
        $sppdIds[] = $idSppd;

        // Finding 1 + 4 via saveWithPeserta: omit legacy keys & include empty extra transport leg with non-empty tanggal
        $sppdModel->saveWithPeserta([
            'id_sppd' => $idSppd,
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'id_doc' => $privIds['A'],
            'nomor_spt' => 'TEST-T10-FIXWAVE-001',
            'tgl_spt' => '2097-07-01',
            'maksud_perjalanan' => 'Maksud Diperbarui Model',
            'tgl_berangkat' => '2097-07-02',
            'tgl_kembali' => '2097-07-03',
            'status' => 'draft',
        ], [[
            'id_pegawai' => $peg1,
            'peran' => 'utama',
            'ikut_biaya' => 1,
            'jumlah_hari' => 2,
            'uang_harian_satuan' => 200000,
            'biaya_transport' => 450000,
            'transport_rincian' => [
                ['rute' => '', 'tanggal' => '2097-07-02', 'nominal' => 0],
            ],
        ]], 2, false, true);

        $afterModel = $sppdModel->findDetail($idSppd);
        assertSame('Dasar SPT Legacy Wajib Terjaga', (string) $afterModel['dasar_spt'], 'Legacy dasar_spt must be preserved when omitted on edit');
        assertSame("1. Arsip\n2. Pimpinan", (string) $afterModel['tembusan_spt'], 'Legacy tembusan_spt must be preserved when omitted on edit');
        assertSame($idPjSpt, (int) $afterModel['id_pejabat_spt'], 'Legacy id_pejabat_spt must be preserved when omitted on edit');
        assertSame($privIds['A'], (int) $afterModel['id_doc'], 'Admin-linked id_doc must be preserved');
        assertSame(450000.0, (float) $afterModel['peserta'][0]['biaya_transport'], 'Blank transport leg with tanggal must NOT wipe flat biaya_transport');
        assertSame([], $afterModel['peserta'][0]['transport_rincian'], 'Blank transport leg with tanggal must be ignored');
        assertSame(null, $afterModel['peserta'][0]['transport_rincian_json'], 'transport_rincian_json must stay null when only blank row sent');

        // Finding 3 + 1 via HTTP: keuangan edits maksud_perjalanan keeping unchanged admin-linked private non-SP docA -> MUST succeed
        $okEdit = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'id_doc' => (string) $privIds['A'],
            'nomor_spt' => 'TEST-T10-FIXWAVE-001',
            'tgl_spt' => '2097-07-01',
            'maksud_perjalanan' => 'Maksud Diperbarui Keuangan',
            'tgl_berangkat' => '2097-07-02',
            'tgl_kembali' => '2097-07-03',
            'peserta' => [[
                'id_pegawai' => (string) $peg1,
                'peran' => 'utama',
                'ikut_biaya' => '1',
                'jumlah_hari' => '2',
                'uang_harian_satuan' => '200000',
                'biaya_transport' => '450000',
            ]],
        ]);
        assertSame('success', (string) ($okEdit['flash'][0]['type'] ?? ''), 'keuangan editing unrelated field with unchanged admin-linked private non-SP id_doc must succeed (msg=' . ($okEdit['flash'][0]['message'] ?? '') . ')');
        $afterHttp = $sppdModel->findDetail($idSppd);
        assertSame('Maksud Diperbarui Keuangan', (string) $afterHttp['maksud_perjalanan'], 'Keuangan edit must persist');
        assertSame($privIds['A'], (int) $afterHttp['id_doc'], 'Unchanged admin-linked id_doc must remain preserved');
        assertSame('Dasar SPT Legacy Wajib Terjaga', (string) $afterHttp['dasar_spt'], 'HTTP update omitting dasar_spt must preserve legacy value');
        assertSame("1. Arsip\n2. Pimpinan", (string) $afterHttp['tembusan_spt'], 'HTTP update omitting tembusan_spt must preserve legacy value');
        assertSame($idPjSpt, (int) $afterHttp['id_pejabat_spt'], 'HTTP update omitting id_pejabat_spt must preserve legacy value');

        // Finding 3: keuangan attempts to switch id_doc to a DIFFERENT private non-SP docB -> MUST return 403 with Akses Dokumen Ditolak
        $denySwitch = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'id_doc' => (string) $privIds['B'],
            'nomor_spt' => 'TEST-T10-FIXWAVE-001',
            'tgl_spt' => '2097-07-01',
            'maksud_perjalanan' => 'Coba Ganti Privat',
            'tgl_berangkat' => '2097-07-02',
            'tgl_kembali' => '2097-07-03',
            'peserta' => [[
                'id_pegawai' => (string) $peg1,
                'peran' => 'utama',
                'ikut_biaya' => '1',
                'jumlah_hari' => '2',
                'uang_harian_satuan' => '200000',
                'biaya_transport' => '450000',
            ]],
        ]);
        assertSame(403, $denySwitch['status'], 'keuangan switching id_doc to different private non-SP doc must return 403');
        assertTrue(str_contains($denySwitch['body'], 'Akses Dokumen Ditolak'), '403 heading on private doc denial must read Akses Dokumen Ditolak');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], $pegawaiIds, [], $pejabatIds, $docIds, $docFiles);
    }
};

$tests['T10-SmartImport-105PesertaJsonOrderAndTotals'] = static function (): void {
    $pdo = Database::pdo();
    $sppdModel = new SppdModel($pdo);
    $sppdIds = [];

    $pegRows = $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai DESC LIMIT 105')->fetchAll(PDO::FETCH_COLUMN);
    $pegList = array_map('intval', $pegRows);
    assertSame(105, count($pegList), 'Database must have at least 105 pegawai for Smart Import 105-row test');

    $nomorSpt = 'TEST-T10-JSON105-001';
    try {
        $payloadList = [];
        $expectedTotal = 0.0;
        foreach ($pegList as $idx => $idPeg) {
            $peran = $idx === 0 ? 'utama' : 'pengikut';
            $ikut = $idx === 104 ? 0 : 1;
            $uh = $idx === 0 ? 1000000 : ($idx === 104 ? 500000 : (($idx % 2 === 1) ? 530000 : 430000));
            $transport = $idx === 0 ? 1250000 : 0;
            $legs = [];
            if ($idx === 1) {
                $legs = [
                    ['rute' => 'Kendari - Jakarta', 'tanggal' => '2097-08-02', 'nominal' => 1000000],
                    ['rute' => 'Jakarta - Kendari', 'tanggal' => '2097-08-04', 'nominal' => 750000],
                ];
            }
            $payloadList[] = [
                'id_pegawai' => $idPeg,
                'peran' => $peran,
                'ikut_biaya' => $ikut,
                'jumlah_hari' => 3,
                'jumlah_malam' => 0,
                'uang_harian_satuan' => $uh,
                'penginapan_satuan' => 0,
                'biaya_penginapan' => 0,
                'biaya_transport' => $transport,
                'transport_rincian' => $legs,
                'biaya_lain' => 0,
                'keterangan' => "Baris {$idx}",
            ];
            if ($ikut === 1) {
                $rowTotal = 3 * $uh;
                if ($idx === 0) {
                    $rowTotal += 1250000;
                } elseif ($idx === 1) {
                    $rowTotal += 1750000;
                }
                $expectedTotal += $rowTotal;
            }
        }

        $resp = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_store'], 'POST', [
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => $nomorSpt,
            'tgl_spt' => '2097-08-01',
            'maksud_perjalanan' => 'Uji Smart Import 105 Pegawai via peserta_json',
            'tgl_berangkat' => '2097-08-02',
            'tgl_kembali' => '2097-08-04',
            'sptjm_ppn' => '1.000.000',
            'sptjm_pph' => '250000',
            'peserta_json' => json_encode($payloadList, JSON_THROW_ON_ERROR),
        ]);
        assertSame('success', (string) ($resp['flash'][0]['type'] ?? ''), 'sppd_store with 105 peserta_json must succeed (msg=' . ($resp['flash'][0]['message'] ?? '') . ')');

        $stmt = $pdo->prepare('SELECT id_sppd FROM sppd_perjalanan WHERE nomor_spt = ? LIMIT 1');
        $stmt->execute([$nomorSpt]);
        $idSppd = (int) ($stmt->fetchColumn() ?: 0);
        assertTrue($idSppd > 0, 'SPPD row for 105 peserta_json must be created');
        $sppdIds[] = $idSppd;

        $saved = $sppdModel->findDetail($idSppd);
        assertTrue($saved !== null, 'findDetail must return saved 105-participant trip');
        assertSame(105, count($saved['peserta']), 'All 105 participants must be saved without max_input_vars truncation');
        foreach ($saved['peserta'] as $i => $row) {
            assertSame($pegList[$i], (int) $row['id_pegawai'], "Participant order mismatch at index {$i}");
            assertSame($i + 1, (int) $row['urutan'], "Urutan mismatch at index {$i}");
        }
        assertSame(0.0, (float) $saved['peserta'][104]['total_biaya'], 'Non-cost participant at index 104 must total 0');
        assertSame(1750000.0, (float) $saved['peserta'][1]['biaya_transport'], 'Transport legs on index 1 must sum to 1750000');
        assertSame($expectedTotal, (float) $saved['total_biaya'], 'Grand total must match exact whole-Rupiah server calculation');
        assertSame(1000000.0, (float) $saved['sptjm_ppn'], 'sptjm_ppn formatted 1.000.000 must persist as 1000000');
        assertSame(250000.0, (float) $saved['sptjm_pph'], 'sptjm_pph raw 250000 must persist as 250000');

        // Reorder first 2 pengikut (idx 1 <-> idx 2) and change idx 0 uang_harian_satuan to 750000 via sppd_update
        $reordered = $payloadList;
        $tmp = $reordered[1];
        $reordered[1] = $reordered[2];
        $reordered[2] = $tmp;
        $reordered[0]['uang_harian_satuan'] = 750000;
        $expectedUpdatedTotal = $expectedTotal - (3 * 250000);

        $updResp = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => $nomorSpt,
            'tgl_spt' => '2097-08-01',
            'maksud_perjalanan' => 'Uji Update Reorder 105 Pegawai',
            'tgl_berangkat' => '2097-08-02',
            'tgl_kembali' => '2097-08-04',
            'sptjm_ppn' => '1.000.000',
            'sptjm_pph' => '250000',
            'peserta_json' => json_encode($reordered, JSON_THROW_ON_ERROR),
        ]);
        assertSame('success', (string) ($updResp['flash'][0]['type'] ?? ''), 'sppd_update with reordered 105 peserta_json must succeed');

        $afterUpd = $sppdModel->findDetail($idSppd);
        assertSame(105, count($afterUpd['peserta']), 'Updated trip must retain all 105 participants');
        assertSame($pegList[2], (int) $afterUpd['peserta'][1]['id_pegawai'], 'Reordered index 1 must hold previous index 2');
        assertSame($pegList[1], (int) $afterUpd['peserta'][2]['id_pegawai'], 'Reordered index 2 must hold previous index 1');
        assertSame($expectedUpdatedTotal, (float) $afterUpd['total_biaya'], 'Updated grand total must reflect modified uang_harian_satuan');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], [], [], [], [], []);
    }
};

$tests['T10-SmartImport-InvalidPesertaJsonRejected'] = static function (): void {
    $resp = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_store'], 'POST', [
        'jenis_spd' => 'mandiri',
        'kategori_kegiatan' => 'jaldis_umum',
        'nomor_spt' => 'TEST-T10-BADJSON-001',
        'tgl_spt' => '2097-08-01',
        'maksud_perjalanan' => 'Uji Invalid JSON',
        'tgl_berangkat' => '2097-08-02',
        'tgl_kembali' => '2097-08-03',
        'peserta_json' => '{not-valid-json',
    ]);
    assertSame('error', (string) ($resp['flash'][0]['type'] ?? ''), 'Malformed peserta_json must return error flash');
    assertTrue(str_contains((string) ($resp['flash'][0]['message'] ?? ''), 'JSON'), 'Error message must mention JSON');
};

$tests['T10-EditMandiriToKolektif-AndFormInitNoTdz'] = static function (): void {
    $pdo = Database::pdo();
    $sppdModel = new SppdModel($pdo);
    $sppdIds = [];

    $pegRows = $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
    $pegIds = array_map('intval', $pegRows);
    assertSame(3, count($pegIds), 'Database must have at least 3 pegawai for edit mandiri->kolektif test');

    $nomorSpt = 'TEST-T10-EDITMK-001';
    try {
        $initialPeserta = [
            [
                'id_pegawai' => $pegIds[0],
                'peran' => 'utama',
                'ikut_biaya' => 1,
                'jumlah_hari' => 2,
                'uang_harian_satuan' => 500000,
                'biaya_transport' => 0,
            ],
            [
                'id_pegawai' => $pegIds[1],
                'peran' => 'pengikut',
                'ikut_biaya' => 1,
                'jumlah_hari' => 2,
                'uang_harian_satuan' => 450000,
                'biaya_transport' => 0,
            ],
        ];
        $storeResp = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_store'], 'POST', [
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'siaga_khusus',
            'nomor_spt' => $nomorSpt,
            'tgl_spt' => '2097-09-01',
            'maksud_perjalanan' => 'Uji Edit Mandiri ke Kolektif',
            'tgl_berangkat' => '2097-09-02',
            'tgl_kembali' => '2097-09-03',
            'peserta_json' => json_encode($initialPeserta, JSON_THROW_ON_ERROR),
        ]);
        assertSame('success', (string) ($storeResp['flash'][0]['type'] ?? ''), 'Initial mandiri sppd_store must succeed');

        $stmt = $pdo->prepare('SELECT id_sppd FROM sppd_perjalanan WHERE nomor_spt = ? LIMIT 1');
        $stmt->execute([$nomorSpt]);
        $idSppd = (int) ($stmt->fetchColumn() ?: 0);
        assertTrue($idSppd > 0, 'Temporary mandiri SPPD must exist');
        $sppdIds[] = $idSppd;

        // Verify edit form HTML loads js/sppd_form.js and that file declares `const grid` BEFORE existingPeserta hydration (no JS TDZ)
        $formResp = dispatchSppdSubprocess('keuangan', 2, ['page' => 'sppd_form', 'id' => (string) $idSppd], 'GET');
        assertSame(200, $formResp['status'], 'Edit sppd_form must return HTTP 200');
        assertTrue(str_contains($formResp['body'], 'js/sppd_form.js'), 'Edit sppd_form HTML must include js/sppd_form.js');
        $sppdFormJsPath = SARSIP_ROOT . '/assets/js/sppd_form.js';
        assertTrue(is_file($sppdFormJsPath), 'assets/js/sppd_form.js must exist');
        $sppdFormJs = (string) file_get_contents($sppdFormJsPath);
        $gridPos = strpos($sppdFormJs, 'const grid = window.SppdSmartGrid');
        $hydratePos = strpos($sppdFormJs, '(boot.existingPeserta || []).forEach');
        assertTrue($gridPos !== false, 'sppd_form.js must declare const grid = window.SppdSmartGrid');
        assertTrue($hydratePos !== false, 'sppd_form.js must hydrate boot.existingPeserta');
        assertTrue($gridPos < $hydratePos, 'const grid MUST be declared BEFORE boot.existingPeserta hydration to prevent ReferenceError TDZ');

        // Switch jenis_spd from mandiri -> kolektif and add 3rd participant
        $updatedPeserta = $initialPeserta;
        $updatedPeserta[] = [
            'id_pegawai' => $pegIds[2],
            'peran' => 'pengikut',
            'ikut_biaya' => 1,
            'jumlah_hari' => 2,
            'uang_harian_satuan' => 400000,
            'biaya_transport' => 0,
        ];
        $updResp = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'siaga_khusus',
            'nomor_spt' => $nomorSpt,
            'tgl_spt' => '2097-09-01',
            'maksud_perjalanan' => 'Uji Edit Mandiri ke Kolektif',
            'tgl_berangkat' => '2097-09-02',
            'tgl_kembali' => '2097-09-03',
            'peserta_json' => json_encode($updatedPeserta, JSON_THROW_ON_ERROR),
        ]);
        assertSame('success', (string) ($updResp['flash'][0]['type'] ?? ''), 'Edit mandiri->kolektif sppd_update must succeed');

        $saved = $sppdModel->findDetail($idSppd);
        assertTrue($saved !== null, 'Updated SPPD must exist');
        assertSame('kolektif', (string) $saved['jenis_spd'], 'jenis_spd must update from mandiri to kolektif');
        assertSame(3, count($saved['peserta']), 'Updated trip must have all 3 participants');
        assertSame($pegIds[0], (int) $saved['peserta'][0]['id_pegawai'], 'Peserta 0 order preserved');
        assertSame($pegIds[1], (int) $saved['peserta'][1]['id_pegawai'], 'Peserta 1 order preserved');
        assertSame($pegIds[2], (int) $saved['peserta'][2]['id_pegawai'], 'Peserta 2 order preserved');
    } finally {
        cleanupTestT10($pdo, $sppdIds, [], [], [], [], [], [], []);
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
