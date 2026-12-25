<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

foreach ([
    '/core/Router.php',
    '/helpers/CsrfHelper.php',
    '/helpers/AuthHelper.php',
    '/models/AppSettingModel.php',
    '/models/MasterMakModel.php',
    '/models/MasterSbuModel.php',
    '/models/PenomoranModel.php',
    '/models/PegawaiModel.php',
    '/models/PejabatModel.php',
    '/models/SppdModel.php',
    '/models/SptjmModel.php',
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
    array $pejabatIds = []
): void {
    if ($sppdIds !== []) {
        $ph = implode(',', array_fill(0, count($sppdIds), '?'));
        $pdo->prepare("DELETE FROM sppd_sptjm WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_peserta WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_perjalanan WHERE id_sppd IN ($ph)")->execute($sppdIds);
    }
    $pdo->exec("DELETE FROM sppd_sptjm WHERE tahun IN (2097, 2098, 2099)");
    $pdo->exec("DELETE FROM sppd_sptjm_sequences WHERE tahun IN (2097, 2098, 2099)");
    $pdo->exec("DELETE FROM sppd_perjalanan WHERE YEAR(tgl_berangkat) IN (2097, 2098, 2099) OR nomor_spt LIKE 'TEST-T10-%'");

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

        // Trip 1 in year 2097
        $id1 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-SPTJM-1',
            'tgl_spt' => '2097-05-01',
            'maksud_perjalanan' => 'Rakor Uji SPTJM 1',
            'tempat_tujuan' => 'Makassar',
            'tgl_berangkat' => '2097-05-02',
            'tgl_kembali' => '2097-05-03',
            'status' => 'draft',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 200000]], 1);
        $sppdIds[] = $id1;

        // Gate 1: draft must throw
        $draftBlocked = false;
        try {
            $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2097-05-05']);
        } catch (Throwable) {
            $draftBlocked = true;
        }
        assertTrue($draftBlocked, 'generateForSppd() on draft trip must throw exception');

        // Gate 2: aktif must throw
        assertTrue($sppdModel->updateStatus($id1, 'aktif'), 'updateStatus to aktif must succeed');
        $aktifBlocked = false;
        try {
            $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2097-05-05']);
        } catch (Throwable) {
            $aktifBlocked = true;
        }
        assertTrue($aktifBlocked, 'generateForSppd() on aktif trip must throw exception');

        // Gate 3: selesai succeeds with unpadded KU.006/84/V/SARKDI-2097
        assertTrue($sppdModel->updateStatus($id1, 'selesai'), 'updateStatus to selesai must succeed');
        $sptjm1 = $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2097-05-05']);
        assertSame('KU.006/84/V/SARKDI-2097', (string) $sptjm1['nomor_sptjm'], 'First SPTJM in empty year must honor sptjm_start_urut=84 without zero-padding');
        assertSame(84, (int) $sptjm1['nomor_urut'], 'nomor_urut must be 84');
        assertSame(2097, (int) $sptjm1['tahun'], 'tahun must be 2097');

        // Duplicate generateForSppd on same trip must throw
        $dupBlocked = false;
        try {
            $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2097-05-06']);
        } catch (Throwable) {
            $dupBlocked = true;
        }
        assertTrue($dupBlocked, 'Duplicate generateForSppd() on same SPPD must throw exception');

        // Trip 2 in same year 2097 -> 85
        $id2 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'latihan',
            'nomor_spt' => 'TEST-T10-SPTJM-2',
            'tgl_spt' => '2097-09-01',
            'maksud_perjalanan' => 'Latihan Uji SPTJM 2',
            'tgl_berangkat' => '2097-09-02',
            'tgl_kembali' => '2097-09-02',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 150000]], 1);
        $sppdIds[] = $id2;

        $sptjm2 = $sptjmModel->generateForSppd($id2, 1, ['tgl_sptjm' => '2097-09-03']);
        assertSame('KU.006/85/IX/SARKDI-2097', (string) $sptjm2['nomor_sptjm'], 'Second SPTJM in same year must increment to 85');
        assertSame(85, (int) $sptjm2['nomor_urut'], 'Second nomor_urut must be 85');

        // Trip 3 in new year 2098 -> MUST reset to 1 (unpadded)
        $id3 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'siaga_khusus',
            'nomor_spt' => 'TEST-T10-SPTJM-3',
            'tgl_spt' => '2098-01-02',
            'maksud_perjalanan' => 'Siaga Tahun Baru',
            'tgl_berangkat' => '2098-01-02',
            'tgl_kembali' => '2098-01-03',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 180000]], 1);
        $sppdIds[] = $id3;

        $sptjm3 = $sptjmModel->generateForSppd($id3, 1, ['tgl_sptjm' => '2098-01-05']);
        assertSame('KU.006/1/I/SARKDI-2098', (string) $sptjm3['nomor_sptjm'], 'New year SPTJM must reset unpadded counter to 1');
        assertSame(1, (int) $sptjm3['nomor_urut'], 'New year nomor_urut must be 1');
        assertSame(2098, (int) $sptjm3['tahun'], 'New year must be 2098');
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
            'tgl_spt' => '2097-07-01',
            'maksud_perjalanan' => 'Trip Terkunci',
            'tgl_berangkat' => '2097-07-02',
            'tgl_kembali' => '2097-07-03',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 200000]], 1);
        $sppdIds[] = $id1;

        $sptjm = $sptjmModel->generateForSppd($id1, 1, ['tgl_sptjm' => '2097-07-05']);
        $originalNomor = (string) $sptjm['nomor_sptjm'];
        assertSame('KU.006/10/VII/SARKDI-2097', $originalNomor, 'Issued SPTJM nomor must be KU.006/10/VII/SARKDI-2097');

        // keuangan (isAdminOverride = false) MUST be blocked with 403/exception
        $blockedEdit = false;
        try {
            $sppdModel->saveWithPeserta([
                'id_sppd' => $id1,
                'jenis_spd' => 'mandiri',
                'kategori_kegiatan' => 'jaldis_umum',
                'nomor_spt' => 'TEST-T10-LOCK-1-EDITED',
                'tgl_spt' => '2097-07-01',
                'maksud_perjalanan' => 'Tamper edit',
                'tgl_berangkat' => '2097-07-02',
                'tgl_kembali' => '2097-07-03',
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
            'tgl_spt' => '2097-07-01',
            'maksud_perjalanan' => 'Admin override edit',
            'tgl_berangkat' => '2097-07-02',
            'tgl_kembali' => '2097-07-03',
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
            'tgl_spt' => '2097-07-10',
            'maksud_perjalanan' => 'Trip Berikutnya',
            'tgl_berangkat' => '2097-07-11',
            'tgl_kembali' => '2097-07-11',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id2;
        $sptjm2 = $sptjmModel->generateForSppd($id2, 1, ['tgl_sptjm' => '2097-07-12']);
        assertSame('KU.006/11/VII/SARKDI-2097', (string) $sptjm2['nomor_sptjm'], 'Next SPTJM must be 11, not recycling 10');

        // Admin override delete on unlocked/locked earlier trip succeeds and does not recycle highest number (11)
        assertTrue($sppdModel->delete($id1, true), 'Admin override delete must succeed');
        assertSame(null, $sppdModel->findDetail($id1), 'Deleted trip must no longer exist');

        $id3 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-3',
            'tgl_spt' => '2097-08-01',
            'maksud_perjalanan' => 'Trip Ketiga',
            'tgl_berangkat' => '2097-08-02',
            'tgl_kembali' => '2097-08-02',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id3;
        $sptjm3 = $sptjmModel->generateForSppd($id3, 1, ['tgl_sptjm' => '2097-08-03']);
        assertSame(12, (int) $sptjm3['nomor_urut'], 'SPTJM after admin delete of older trip must continue at 12');

        // Verify locked status override confirmation attributes appear for administrator, not status forms for keuangan
        $adminDetail = dispatchSppdSubprocess('administrator', 1, ['page' => 'sppd_detail', 'id' => (string) $id3], 'GET');
        assertSame(200, $adminDetail['status'], 'Admin GET locked sppd_detail must return 200');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm-title="Konfirmasi Override Status (Terkunci SPTJM)"'), 'Locked status forms for admin must carry data-confirm-title');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm="Perjalanan ini sudah terkunci pasca-SPTJM'), 'Locked status forms for admin must carry data-confirm text noting SPTJM lock');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm-ok="Ya, Ubah Status"'), 'Locked status forms for admin must carry data-confirm-ok');
        assertTrue(str_contains($adminDetail['body'], 'data-confirm-danger="1"'), 'Locked status forms for admin must carry data-confirm-danger="1"');

        $keuDetail = dispatchSppdSubprocess('keuangan', 2, ['page' => 'sppd_detail', 'id' => (string) $id3], 'GET');
        assertSame(200, $keuDetail['status'], 'Keuangan GET locked sppd_detail must return 200');
        assertTrue(!str_contains($keuDetail['body'], 'action=sppd_status'), 'Keuangan must NOT see sppd_status forms on locked trip');

        // (a) Admin hard-delete of HIGHEST-numbered SPTJM trip (12) must NOT recycle 12
        assertTrue($sppdModel->delete($id3, true), 'Admin hard-delete of highest-numbered trip (12) must succeed');
        $id4 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-4',
            'tgl_spt' => '2097-08-10',
            'maksud_perjalanan' => 'Trip Keempat',
            'tgl_berangkat' => '2097-08-11',
            'tgl_kembali' => '2097-08-11',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id4;
        $sptjm4 = $sptjmModel->generateForSppd($id4, 1, ['tgl_sptjm' => '2097-08-12']);
        assertSame(13, (int) $sptjm4['nomor_urut'], 'Deleting highest-numbered trip (12) must advance next SPTJM to 13');
        assertSame('KU.006/13/VIII/SARKDI-2097', (string) $sptjm4['nomor_sptjm'], 'Next SPTJM nomor after deleting max must be 13');

        // (b) Admin hard-delete of ALL remaining trips in 2097 (so sole trip deleted) must NOT revert to sptjm_start_urut or 1
        assertTrue($sppdModel->delete($id2, true), 'Admin hard-delete of trip 11 must succeed');
        assertTrue($sppdModel->delete($id4, true), 'Admin hard-delete of sole remaining trip 13 must succeed');
        $id5 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-5',
            'tgl_spt' => '2097-08-20',
            'maksud_perjalanan' => 'Trip Setelah Hapus Sole',
            'tgl_berangkat' => '2097-08-21',
            'tgl_kembali' => '2097-08-21',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id5;
        $sptjm5 = $sptjmModel->generateForSppd($id5, 1, ['tgl_sptjm' => '2097-08-22']);
        assertSame(14, (int) $sptjm5['nomor_urut'], 'Deleting sole trip of year (13) must advance next SPTJM to 14, not revert to start_urut (10) or 1');
        assertSame('KU.006/14/VIII/SARKDI-2097', (string) $sptjm5['nomor_sptjm'], 'Next SPTJM nomor after deleting sole trip must be 14');

        // Also ensure deleting all trips in 2097 still causes new year 2098 to reset to 1 (via sppd_sptjm_sequences earlier-year check)
        assertTrue($sppdModel->delete($id5, true), 'Admin hard-delete of trip 14 must succeed');
        $id2098 = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-LOCK-2098',
            'tgl_spt' => '2098-01-02',
            'maksud_perjalanan' => 'Trip Tahun Baru Pasca Hapus',
            'tgl_berangkat' => '2098-01-03',
            'tgl_kembali' => '2098-01-03',
            'status' => 'selesai',
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 100000]], 1);
        $sppdIds[] = $id2098;
        $sptjm2098 = $sptjmModel->generateForSppd($id2098, 1, ['tgl_sptjm' => '2098-01-04']);
        assertSame(1, (int) $sptjm2098['nomor_urut'], 'New year 2098 must reset to 1 even if all 2097 trips were hard-deleted');
        assertSame('KU.006/1/I/SARKDI-2098', (string) $sptjm2098['nomor_sptjm'], 'New year 2098 nomor must be KU.006/1/I/SARKDI-2098');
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
        ], [['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 1, 'uang_harian_satuan' => 1820000]], 1);
        $sppdIds[] = $id;

        $sptjm = $sptjmModel->generateForSppd($id, 1, [
            'tgl_sptjm' => '2097-10-05',
            'jumlah' => 1820000,
            'ppn' => 100000,
            'pph' => 20000,
        ]);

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
        $insNo->execute(['TEST-T10-NO/1/IV/SARKDI-2097', '2097-04-01', 'SPT Uji HTTP', 'Surat Tugas', 'KP.01', 1]);
        $idPenomoran = (int) $pdo->lastInsertId();
        $penomoranIds[] = $idPenomoran;

        // 1. RBAC blocks admin & kepegawaian
        foreach (['admin', 'kepegawaian'] as $blockedRole) {
            foreach (['sppd_list', 'sppd_form', 'sppd_detail'] as $pg) {
                $res = dispatchSppdSubprocess($blockedRole, 99, ['page' => $pg, 'id' => '1'], 'GET');
                assertSame(403, $res['status'], "Role {$blockedRole} must get 403 on GET ?page={$pg}");
            }
            foreach (['sppd_store', 'sppd_update', 'sppd_status', 'sppd_delete', 'sptjm_generate', 'sptjm_update'] as $act) {
                $res = dispatchSppdSubprocess($blockedRole, 99, ['action' => $act], 'POST', ['id_sppd' => '1']);
                assertSame(403, $res['status'], "Role {$blockedRole} must get 403 on POST ?action={$act}");
            }
        }

        // 2. CSRF enforced
        $csrfRes = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sppd_store'], 'POST', ['nomor_spt' => 'X'], false);
        assertSame(403, $csrfRes['status'], 'POST sppd_store without CSRF must return 403');

        // 3. GET views render cleanly without unsafe JS or CDNs
        foreach (['sppd_list', 'sppd_form'] as $pg) {
            $res = dispatchSppdSubprocess('keuangan', 1, ['page' => $pg], 'GET');
            assertSame(200, $res['status'], "GET ?page={$pg} must return 200 (stderr={$res['stderr']})");
            assertTrue(!preg_match('/\bwindow\.(alert|confirm|prompt)\s*\(/', $res['body']), "{$pg} must not use native alert/confirm/prompt");
            assertTrue(!str_contains($res['body'], 'innerHTML'), "{$pg} must not use innerHTML");
            assertTrue(!preg_match('/<(?:script|link)\b[^>]+(?:src|href)\s*=\s*["\']https?:\/\//i', $res['body']), "{$pg} must not load CDN assets");
        }
        $listRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_list'], 'GET');
        assertTrue(str_contains($listRes['body'], 'data-dt-root'), 'sppd_list must use DataTablePro');

        // 4. POST sppd_store (with tampered total_biaya & 2 participants)
        $storeRes = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sppd_store'], 'POST', [
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'operasi_sar',
            'id_penomoran' => (string) $idPenomoran,
            'nomor_spt' => 'TEST-T10-HTTP-001',
            'tgl_spt' => '2097-04-01',
            'maksud_perjalanan' => 'Uji HTTP E-SPPD',
            'tempat_berangkat' => 'Kendari',
            'tempat_tujuan' => 'Bau-Bau',
            'tgl_berangkat' => '2097-04-02',
            'tgl_kembali' => '2097-04-03',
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
        assertSame(620000.0, (float) $row['total_biaya'], 'HTTP store must recalculate 2*260000 + 100000 = 620000');

        // 5. GET sppd_detail renders cleanly (kolektif includes Daftar Nominatif Gabungan sub_id=0 + per-peserta links)
        $detailRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_detail', 'id' => (string) $idSppd], 'GET');
        assertSame(200, $detailRes['status'], 'GET sppd_detail must return 200');
        assertTrue(!str_contains($detailRes['body'], 'innerHTML'), 'sppd_detail must not use innerHTML');
        assertTrue(!preg_match('/\bwindow\.(alert|confirm|prompt)\s*\(/', $detailRes['body']), 'sppd_detail must not use native dialogs');
        assertTrue(str_contains($detailRes['body'], 'Daftar Nominatif Gabungan'), 'Kolektif sppd_detail must show Daftar Nominatif Gabungan card');
        assertTrue(str_contains($detailRes['body'], 'doc_type=sppd_rincian_biaya&amp;ref_id=' . $idSppd . '&amp;sub_id=0'), 'Kolektif sppd_detail must link Daftar Nominatif with sub_id=0');
        assertTrue(str_contains($detailRes['body'], 'Rincian Biaya'), 'sppd_detail peserta table must show per-peserta Rincian Biaya link');

        // 5b. Mandiri supports 1 utama + 1 pengikut, exposes Daftar Nominatif card & per-peserta SPPD+Visum links
        $sppdModel = new SppdModel($pdo);
        $idMandiriMulti = $sppdModel->saveWithPeserta([
            'jenis_spd' => 'mandiri',
            'kategori_kegiatan' => 'jaldis_umum',
            'nomor_spt' => 'TEST-T10-MANDIRI-MULTI',
            'tgl_spt' => '2097-04-10',
            'maksud_perjalanan' => 'Uji Mandiri Multi Peserta',
            'tgl_berangkat' => '2097-04-11',
            'tgl_kembali' => '2097-04-12',
            'status' => 'draft',
        ], [
            ['id_pegawai' => $peg1, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 200000],
            ['id_pegawai' => $peg2, 'peran' => 'pengikut', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'uang_harian_satuan' => 150000],
        ], 1);
        $sppdIds[] = $idMandiriMulti;
        $mDetail = $sppdModel->findDetail($idMandiriMulti);
        assertSame(2, count($mDetail['peserta'] ?? []), 'Mandiri must accept 1 utama + 1 pengikut');
        $mRes = dispatchSppdSubprocess('keuangan', 1, ['page' => 'sppd_detail', 'id' => (string) $idMandiriMulti], 'GET');
        assertSame(200, $mRes['status'], 'GET mandiri multi-peserta sppd_detail must return 200');
        assertTrue(str_contains($mRes['body'], 'Daftar Nominatif Gabungan'), 'Multi-peserta Mandiri must expose Daftar Nominatif Gabungan card');
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_rincian_biaya&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=0'), 'Multi-peserta Mandiri must link sub_id=0');
        $pengikutPid = (int) $mDetail['peserta'][1]['id_peserta'];
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_mandiri&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=' . $pengikutPid), 'Mandiri participants table must expose per-peserta SPPD+Visum link');
        assertTrue(str_contains($mRes['body'], 'doc_type=sppd_rincian_biaya&amp;ref_id=' . $idMandiriMulti . '&amp;sub_id=' . $pengikutPid), 'Mandiri participants table must expose per-peserta Rincian Biaya link');

        // 6. Attempt SPTJM while draft -> rejected
        $sptjmFail = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sptjm_generate'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'tgl_sptjm' => '2097-04-05',
        ]);
        assertSame('error', (string) ($sptjmFail['flash'][0]['type'] ?? ''), 'sptjm_generate on draft must flash error');

        // 7. Transition status draft -> selesai, then generate SPTJM
        $stRes = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sppd_status'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'status' => 'selesai',
        ]);
        assertSame('success', (string) ($stRes['flash'][0]['type'] ?? ''), 'sppd_status to selesai must succeed');

        $sptjmOk = dispatchSppdSubprocess('keuangan', 1, ['action' => 'sptjm_generate'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'tgl_sptjm' => '2097-04-05',
            'ppn' => '50.000',
            'pph' => '10.000',
        ]);
        assertSame('success', (string) ($sptjmOk['flash'][0]['type'] ?? ''), 'sptjm_generate on selesai must flash success');

        // 8. keuangan blocked with HTTP 403 on locked trip update/status/delete
        $kUpd = dispatchSppdSubprocess('keuangan', 2, ['action' => 'sppd_update'], 'POST', [
            'id_sppd' => (string) $idSppd,
            'jenis_spd' => 'kolektif',
            'kategori_kegiatan' => 'operasi_sar',
            'nomor_spt' => 'TAMPER',
            'tgl_spt' => '2097-04-01',
            'maksud_perjalanan' => 'Tamper',
            'tgl_berangkat' => '2097-04-02',
            'tgl_kembali' => '2097-04-03',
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
    } finally {
        cleanupTestT10($pdo, $sppdIds, $makIds, [], $pegawaiIds, $penomoranIds);
        restoreSettings($pdo, $settingsSnap);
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
