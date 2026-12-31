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
    '/models/SppdModel.php',
    '/models/DokumenAcuanModel.php',
    '/services/RkksParserService.php',
    '/services/SbmParserService.php',
    '/controllers/FileViewController.php',
    '/controllers/DokumenAcuanController.php',
    '/controllers/MasterMakController.php',
    '/controllers/MasterSbuController.php',
    '/controllers/KeuanganDashboardController.php',
    '/controllers/DashboardController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch an HTTP route in an isolated PHP subprocess (captures HTTP status & body).
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string, flash: array<int, array<string, mixed>>, location: string}
 */
function dispatchKeuanganSubprocess(
    ?string $role,
    int $userId,
    array $get,
    string $method = 'GET',
    array $post = [],
    bool $includeCsrf = true
): array {
    $marker = '__ESAR_TASK9_HTTP_STATUS__:';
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
 * Clean up all synthetic test rows for year 2098.
 */
function cleanupTest2098(PDO $pdo, array $sppdIds = [], array $makIds = [], array $sbuIds = [], array $pegawaiIds = []): void
{
    if ($sppdIds !== []) {
        $ph = implode(',', array_fill(0, count($sppdIds), '?'));
        $pdo->prepare("DELETE FROM sppd_peserta WHERE id_sppd IN ($ph)")->execute($sppdIds);
        $pdo->prepare("DELETE FROM sppd_perjalanan WHERE id_sppd IN ($ph)")->execute($sppdIds);
    }
    $pdo->exec("DELETE FROM sppd_perjalanan WHERE YEAR(tgl_berangkat) = 2098 OR nomor_spt LIKE 'TEST-T9-%'");

    if ($makIds !== []) {
        $ph = implode(',', array_fill(0, count($makIds), '?'));
        $pdo->prepare("DELETE FROM master_akun_mak WHERE id_mak IN ($ph)")->execute($makIds);
    }
    $pdo->exec("DELETE FROM master_akun_mak WHERE tahun_anggaran = 2098 OR kode_akun LIKE 'TEST.T9.%'");

    if ($sbuIds !== []) {
        $ph = implode(',', array_fill(0, count($sbuIds), '?'));
        $pdo->prepare("DELETE FROM master_sbu WHERE id_sbu IN ($ph)")->execute($sbuIds);
    }
    $pdo->exec("DELETE FROM master_sbu WHERE tahun_anggaran = 2098 OR nama_tarif LIKE 'TEST-T9-%'");

    if ($pegawaiIds !== []) {
        $ph = implode(',', array_fill(0, count($pegawaiIds), '?'));
        $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai IN ($ph)")->execute($pegawaiIds);
    }
    $pdo->exec("DELETE FROM pegawai WHERE nip LIKE '20980000999%'");
}

$tests = [];

$tests['test_master_sbu_supports_two_schemas'] = static function (): void {
    assertTrue(class_exists('MasterSbuModel'), 'MasterSbuModel class must exist');

    $pdo = Database::pdo();
    $model = new MasterSbuModel($pdo);
    $createdIds = [];

    try {
        $idKota = $model->create([
            'tipe_tarif' => 'jaldis_kota',
            'provinsi' => 'Sulawesi Tenggara',
            'kota_tujuan' => 'TEST-T9-BauBau',
            'uang_harian' => 370000,
            'uang_penginapan' => 550000,
            'uang_transport' => 250000,
            'tahun_anggaran' => 2098,
            'is_active' => 1,
        ]);
        $createdIds[] = $idKota;

        $idUangSaku = $model->create([
            'tipe_tarif' => 'uang_saku_kegiatan',
            'kategori_kegiatan' => 'operasi_sar',
            'nama_tarif' => 'TEST-T9-Ops SAR Lapangan',
            'uang_harian' => 260000,
            'tahun_anggaran' => 2098,
            'is_active' => 1,
        ]);
        $createdIds[] = $idUangSaku;

        $kotaRows = $model->listKota(2098);
        assertSame(1, count($kotaRows), 'listKota(2098) must return 1 row');
        assertSame('jaldis_kota', $kotaRows[0]['tipe_tarif'], 'tipe_tarif must be jaldis_kota');
        assertSame('TEST-T9-BauBau', $kotaRows[0]['kota_tujuan'], 'kota_tujuan must match');
        assertSame(370000.0, (float) $kotaRows[0]['uang_harian'], 'uang_harian must match');
        assertSame(550000.0, (float) $kotaRows[0]['uang_penginapan'], 'uang_penginapan must match');
        assertSame(250000.0, (float) $kotaRows[0]['uang_transport'], 'uang_transport must match');

        $opsRows = $model->listUangSaku('operasi_sar', 2098);
        assertSame(1, count($opsRows), 'listUangSaku(operasi_sar, 2098) must return 1 row');
        assertSame('uang_saku_kegiatan', $opsRows[0]['tipe_tarif'], 'tipe_tarif must be uang_saku_kegiatan');
        assertSame('operasi_sar', $opsRows[0]['kategori_kegiatan'], 'kategori_kegiatan must be operasi_sar');
        assertSame(260000.0, (float) $opsRows[0]['uang_harian'], 'uang_harian uang saku must match');
        assertSame(null, $opsRows[0]['kota_tujuan'], 'kota_tujuan must be null for uang_saku_kegiatan');

        $latihanRows = $model->listUangSaku('latihan', 2098);
        assertSame(0, count($latihanRows), 'listUangSaku(latihan, 2098) must not return operasi_sar row');

        $allFiltered = $model->all(['tipe_tarif' => 'uang_saku_kegiatan', 'tahun_anggaran' => 2098]);
        assertSame(1, count($allFiltered), 'all(tipe_tarif=uang_saku_kegiatan, tahun=2098) must return 1 row');

        $allYear = $model->all(['tahun_anggaran' => 2098]);
        assertSame(2, count($allYear), 'all(tahun=2098) must return 2 rows');

        // Update test
        $okUpd = $model->update($idUangSaku, [
            'tipe_tarif' => 'uang_saku_kegiatan',
            'kategori_kegiatan' => 'operasi_sar',
            'nama_tarif' => 'TEST-T9-Ops SAR Lapangan Rev',
            'uang_harian' => 275000,
            'tahun_anggaran' => 2098,
            'is_active' => 1,
        ]);
        assertTrue($okUpd, 'update() must return true');
        $fetched = $model->find($idUangSaku);
        assertSame(275000.0, (float) ($fetched['uang_harian'] ?? 0), 'updated uang_harian must be 275000');

        // Validation test
        $rejected = false;
        try {
            $model->create([
                'tipe_tarif' => 'invalid_schema',
                'tahun_anggaran' => 2098,
            ]);
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        assertTrue($rejected, 'Invalid tipe_tarif must throw InvalidArgumentException');

        assertTrue($model->delete($idKota), 'delete() on unused kota SBU must succeed');
        assertTrue($model->delete($idUangSaku), 'delete() on unused uang saku SBU must succeed');
    } finally {
        cleanupTest2098($pdo, [], [], $createdIds, []);
    }
};

$tests['test_serapan_counts_only_aktif_and_selesai'] = static function (): void {
    assertTrue(class_exists('MasterMakModel'), 'MasterMakModel class must exist');
    assertTrue(class_exists('SppdModel'), 'SppdModel class must exist');

    $pdo = Database::pdo();
    $makModel = new MasterMakModel($pdo);
    $sppdModel = new SppdModel($pdo);
    $makIds = [];
    $sppdIds = [];

    try {
        $idMak = $makModel->create([
            'kode_akun' => 'TEST.T9.524111',
            'kode_mak' => '524111',
            'uraian' => 'Belanja Perjalanan Dinas Test T9',
            'tahun_anggaran' => 2098,
            'pagu_anggaran' => 700000,
            'is_active' => 1,
        ]);
        $makIds[] = $idMak;

        $insSppd = $pdo->prepare(
            'INSERT INTO sppd_perjalanan
             (jenis_spd, kategori_kegiatan, nomor_spt, tgl_spt, maksud_perjalanan, tempat_tujuan, tgl_berangkat, tgl_kembali, lama_hari, id_mak, kode_akun_snapshot, total_biaya, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $rows = [
            ['kolektif', 'operasi_sar', 'TEST-T9-001', '2098-03-01', 'Draft trip', 'Kendari', '2098-03-02', '2098-03-03', 2, 100000.00, 'draft'],
            ['kolektif', 'operasi_sar', 'TEST-T9-002', '2098-03-04', 'Batal trip', 'Kendari', '2098-03-05', '2098-03-06', 2, 200000.00, 'batal'],
            ['mandiri', 'jaldis_umum', 'TEST-T9-003', '2098-03-10', 'Aktif trip', 'Kolaka', '2098-03-11', '2098-03-12', 2, 300000.00, 'aktif'],
            ['kolektif', 'latihan', 'TEST-T9-004', '2098-04-01', 'Selesai trip', 'Konawe', '2098-04-02', '2098-04-04', 3, 500000.00, 'selesai'],
        ];
        foreach ($rows as $r) {
            $insSppd->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $idMak, 'TEST.T9.524111', $r[9], $r[10]]);
            $sppdIds[] = (int) $pdo->lastInsertId();
        }

        $serapan = $makModel->serapanByMak(2098);
        $target = null;
        foreach ($serapan as $row) {
            if ((int) $row['id_mak'] === $idMak) {
                $target = $row;
                break;
            }
        }
        assertTrue($target !== null, 'Target MAK must appear in serapanByMak(2098)');
        assertSame(800000.0, (float) $target['total_serapan'], 'serapanByMak must sum ONLY aktif (300k) + selesai (500k) = 800000');
        assertSame(2, (int) $target['jumlah_sppd'], 'jumlah_sppd must count ONLY aktif + selesai');
        assertSame(-100000.0, (float) $target['sisa_pagu'], 'sisa_pagu must be pagu - serapan');
        assertTrue((bool) $target['over_pagu'], 'over_pagu must be true when serapan > pagu');

        $metrics = $sppdModel->dashboardMetrics(2098);
        assertSame(4, (int) $metrics['total_spt'], 'total_spt in 2098 must be 4');
        assertSame(1, (int) $metrics['sppd_aktif'], 'sppd_aktif must be 1');
        assertSame(800000.0, (float) $metrics['total_serapan'], 'dashboard total_serapan must equal 800000');
        assertSame(300000.0, (float) $metrics['breakdown_kategori']['jaldis_umum']['serapan'], 'jaldis_umum serapan must be 300000');
        assertSame(500000.0, (float) $metrics['breakdown_kategori']['latihan']['serapan'], 'latihan serapan must be 500000');
        assertSame(0.0, (float) $metrics['breakdown_kategori']['operasi_sar']['serapan'], 'draft and batal operasi_sar must be excluded from serapan');
        assertSame(300000.0, (float) $metrics['monthly_serapan'][2], 'March serapan must be 300000');
        assertSame(500000.0, (float) $metrics['monthly_serapan'][3], 'April serapan must be 500000');
        assertSame(1, (int) $metrics['total_mak'], 'total_mak must be scoped to tahun_anggaran 2098');
        assertSame(800000.0, (float) $metrics['serapan_mak_terpetakan'], 'serapan_mak_terpetakan must match 2098 MAK trips');
        assertSame(0.0, (float) $metrics['serapan_non_mak'], 'serapan_non_mak must be 0 when all trips map to 2098 MAK');
        assertTrue((bool) $metrics['over_pagu'], 'dashboard over_pagu must be true');

        // Unmapped trip (id_mak = NULL) increments total_serapan and serapan_non_mak without altering serapan_mak_terpetakan
        $insSppd->execute(['mandiri', 'jaldis_umum', 'TEST-T9-005', '2098-04-05', 'Non-MAK trip', 'Konawe', '2098-04-06', '2098-04-06', 1, null, null, 123456.00, 'aktif']);
        $sppdIds[] = (int) $pdo->lastInsertId();
        $metricsNonMak = $sppdModel->dashboardMetrics(2098);
        assertSame(923456.0, (float) $metricsNonMak['total_serapan'], 'total_serapan includes non-MAK trip');
        assertSame(800000.0, (float) $metricsNonMak['serapan_mak_terpetakan'], 'serapan_mak_terpetakan excludes non-MAK trip');
        assertSame(123456.0, (float) $metricsNonMak['serapan_non_mak'], 'serapan_non_mak captures unmapped trip');

        // Delete guard: MAK referenced by sppd_perjalanan cannot be deleted
        $deleteBlocked = false;
        try {
            $makModel->delete($idMak);
        } catch (InvalidArgumentException) {
            $deleteBlocked = true;
        }
        assertTrue($deleteBlocked, 'Deleting MAK referenced by sppd_perjalanan must throw InvalidArgumentException');
    } finally {
        cleanupTest2098($pdo, $sppdIds, $makIds, [], []);
    }
};

$tests['test_agenda_hari_ini_and_calendar_events'] = static function (): void {
    assertTrue(class_exists('SppdModel'), 'SppdModel class must exist');

    $pdo = Database::pdo();
    $sppdModel = new SppdModel($pdo);
    $makIds = [];
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        $insPeg = $pdo->prepare(
            "INSERT INTO pegawai (nip, nama_lengkap, jabatan) VALUES (?, ?, ?)"
        );
        $insPeg->execute(['209800009991', 'TEST-T9 Rescuer Satu', 'Rescuer Mahir']);
        $peg1 = (int) $pdo->lastInsertId();
        $pegawaiIds[] = $peg1;

        $insPeg->execute(['209800009992', 'TEST-T9 Rescuer Dua', 'Rescuer Pertama']);
        $peg2 = (int) $pdo->lastInsertId();
        $pegawaiIds[] = $peg2;

        $insSppd = $pdo->prepare(
            'INSERT INTO sppd_perjalanan
             (jenis_spd, kategori_kegiatan, nomor_spt, tgl_spt, maksud_perjalanan, tempat_tujuan, tgl_berangkat, tgl_kembali, lama_hari, total_biaya, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insPeserta = $pdo->prepare(
            'INSERT INTO sppd_peserta (id_sppd, id_pegawai, peran, urutan, total_biaya) VALUES (?, ?, ?, ?, ?)'
        );

        // 1. Cross-month aktif covering 2098-05-30..2098-06-02
        $insSppd->execute(['kolektif', 'operasi_sar', 'TEST-T9-CAL-1', '2098-05-29', 'Ops SAR Teluk', 'Muna', '2098-05-30', '2098-06-02', 4, 400000, 'aktif']);
        $id1 = (int) $pdo->lastInsertId();
        $sppdIds[] = $id1;
        $insPeserta->execute([$id1, $peg1, 'utama', 1, 400000]);

        // 2. Aktif covering today 2098-06-15
        $insSppd->execute(['mandiri', 'siaga_khusus', 'TEST-T9-CAL-2', '2098-06-10', 'Siaga Khusus', 'Wakatobi', '2098-06-14', '2098-06-16', 3, 250000, 'aktif']);
        $id2 = (int) $pdo->lastInsertId();
        $sppdIds[] = $id2;
        $insPeserta->execute([$id2, $peg1, 'utama', 1, 125000]);
        $insPeserta->execute([$id2, $peg2, 'pengikut', 2, 125000]);

        // 3. Selesai covering today 2098-06-15
        $insSppd->execute(['mandiri', 'jaldis_umum', 'TEST-T9-CAL-3', '2098-06-15', 'Rakor', 'Jakarta', '2098-06-15', '2098-06-15', 1, 150000, 'selesai']);
        $id3 = (int) $pdo->lastInsertId();
        $sppdIds[] = $id3;
        $insPeserta->execute([$id3, $peg2, 'utama', 1, 150000]);

        // 4. Draft covering today 2098-06-15 (must NOT appear in agendaHariIni)
        $insSppd->execute(['mandiri', 'latihan', 'TEST-T9-CAL-4', '2098-06-14', 'Draft Latihan', 'Kendari', '2098-06-14', '2098-06-17', 4, 90000, 'draft']);
        $id4 = (int) $pdo->lastInsertId();
        $sppdIds[] = $id4;
        $insPeserta->execute([$id4, $peg1, 'utama', 1, 90000]);

        // 5. Batal covering today 2098-06-15 (must NOT appear in agendaHariIni or calendarEvents)
        $insSppd->execute(['kolektif', 'operasi_sar', 'TEST-T9-CAL-5', '2098-06-14', 'Batal SAR', 'Konawe', '2098-06-14', '2098-06-16', 3, 500000, 'batal']);
        $id5 = (int) $pdo->lastInsertId();
        $sppdIds[] = $id5;
        $insPeserta->execute([$id5, $peg2, 'utama', 1, 500000]);

        $agenda = $sppdModel->agendaHariIni('2098-06-15');
        assertSame(3, count($agenda), 'agendaHariIni(2098-06-15) must return 3 peserta rows from aktif/selesai trips only');
        $agendaSpts = array_unique(array_column($agenda, 'nomor_spt'));
        sort($agendaSpts);
        assertSame(['TEST-T9-CAL-2', 'TEST-T9-CAL-3'], $agendaSpts, 'agendaHariIni must exclude draft and batal');

        $calJune = $sppdModel->calendarEvents(2098, 6);
        assertSame(4, count($calJune), 'June 2098 calendarEvents must return 4 non-batal overlapping trips');
        $juneSpts = array_column($calJune, 'nomor_spt');
        assertTrue(in_array('TEST-T9-CAL-1', $juneSpts, true), 'Cross-month May->June trip must appear in June calendarEvents');
        assertTrue(!in_array('TEST-T9-CAL-5', $juneSpts, true), 'Batal trip must NOT appear in calendarEvents');

        $calMay = $sppdModel->calendarEvents(2098, 5);
        assertSame(1, count($calMay), 'May 2098 calendarEvents must include cross-month trip');

        $filtered = $sppdModel->listByFilter(['tahun' => 2098, 'kategori_kegiatan' => 'siaga_khusus']);
        assertSame(1, count($filtered), 'listByFilter(tahun=2098, kategori=siaga_khusus) must return 1 row');
        assertSame('TEST-T9-CAL-2', $filtered[0]['nomor_spt'], 'filtered nomor_spt must match');
        assertSame(2, (int) $filtered[0]['jumlah_peserta'], 'filtered jumlah_peserta must be 2');
        assertSame('TEST-T9 Rescuer Satu', $filtered[0]['nama_utama'], 'filtered nama_utama must match');

        $recent = $sppdModel->recentTrips(2);
        assertSame(2, count($recent), 'recentTrips(2) must respect limit');
    } finally {
        cleanupTest2098($pdo, $sppdIds, $makIds, [], $pegawaiIds);
    }
};

$tests['test_rbac_keuangan_masters_block_admin_and_kepegawaian'] = static function (): void {
    $restrictedPages = ['keuangan_dashboard', 'master_mak', 'master_sbu'];
    $restrictedActions = ['mak_store', 'mak_update', 'mak_delete', 'sbu_store', 'sbu_update', 'sbu_delete'];

    foreach (['admin', 'kepegawaian'] as $blockedRole) {
        foreach ($restrictedPages as $page) {
            $res = dispatchKeuanganSubprocess($blockedRole, 99, ['page' => $page], 'GET');
            assertSame(403, $res['status'], "Role {$blockedRole} MUST get 403 on GET ?page={$page} (got {$res['status']}, stderr={$res['stderr']})");
        }
        foreach ($restrictedActions as $action) {
            $res = dispatchKeuanganSubprocess($blockedRole, 99, ['action' => $action], 'POST', ['id' => '1']);
            assertSame(403, $res['status'], "Role {$blockedRole} MUST get 403 on POST ?action={$action} (got {$res['status']}, stderr={$res['stderr']})");
        }
    }

    // Missing CSRF check on keuangan role
    $csrfRes = dispatchKeuanganSubprocess('keuangan', 99, ['action' => 'mak_store'], 'POST', ['kode_akun' => 'X'], false);
    assertSame(403, $csrfRes['status'], 'POST mak_store without CSRF token must return 403');

    // Allowed roles render 200 cleanly with Data Table Pro & security guarantees
    foreach (['administrator', 'keuangan'] as $allowedRole) {
        foreach ($restrictedPages as $page) {
            $res = dispatchKeuanganSubprocess($allowedRole, 1, ['page' => $page], 'GET');
            assertSame(200, $res['status'], "Role {$allowedRole} MUST get 200 on GET ?page={$page} (got {$res['status']}, stderr={$res['stderr']})");
            assertTrue(str_contains($res['body'], 'data-dt-root'), "Page {$page} must render DataTablePro");
            assertTrue(!preg_match('/\bwindow\.(alert|confirm|prompt)\s*\(/', $res['body']), "Page {$page} must not use native alert/confirm/prompt");
            assertTrue(!str_contains($res['body'], 'innerHTML'), "Page {$page} must not use innerHTML");
            assertTrue(!preg_match('/<(?:script|link)\b[^>]+(?:src|href)\s*=\s*["\']https?:\/\//i', $res['body']), "Page {$page} must not load CDN assets");
            assertTrue(str_contains($res['body'], 'tabular-nums'), "Page {$page} must use tabular-nums on numeric/rupiah figures");
        }

        $dash = dispatchKeuanganSubprocess($allowedRole, 1, ['page' => 'dashboard'], 'GET');
        assertSame(200, $dash['status'], "Main dashboard must return 200 for {$allowedRole}");
        if ($allowedRole === 'keuangan') {
            assertTrue(str_contains($dash['body'], 'Dashboard Keuangan'), 'keuangan ?page=dashboard must delegate directly to Dashboard Keuangan');
        } else {
            assertTrue(str_contains($dash['body'], 'Keuangan (Perjalanan Dinas)'), "Main dashboard must show Keuangan pillar for {$allowedRole}");
        }
    }
};

$tests['test_parse_money_edge_formats'] = static function (): void {
    assertSame(1500000.5, MasterMakModel::parseMoney('1.500.000,50', 'Pagu'), 'Indonesian thousands + decimal comma');
    assertSame(250000.0, MasterMakModel::parseMoney('Rp 250.000', 'Uang harian'), 'Rp prefix with dot thousands');
    assertSame(250000.75, MasterMakModel::parseMoney('250000.75', 'Tarif'), 'Plain decimal point');
    assertSame(123456.0, MasterMakModel::parseMoney(123456, 'Integer'), 'Integer value');
    assertSame(0.0, MasterMakModel::parseMoney('', 'Kosong'), 'Empty string defaults to 0');
    assertSame(0.0, MasterMakModel::parseMoney('0', 'Nol'), 'Zero string');

    foreach (['-50000', -1, 'abc', 'Rp -'] as $bad) {
        $rejected = false;
        try {
            MasterMakModel::parseMoney($bad, 'Uji');
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        assertTrue($rejected, 'Invalid money value must throw InvalidArgumentException: ' . var_export($bad, true));
    }
};

$tests['test_sbu_delete_guards_and_jaldis_kota_nama_tarif_sync'] = static function (): void {
    $pdo = Database::pdo();
    $sbuModel = new MasterSbuModel($pdo);
    $sbuIds = [];
    $sppdIds = [];
    $pegawaiIds = [];

    try {
        $idKota = $sbuModel->create([
            'tipe_tarif' => 'jaldis_kota',
            'provinsi' => 'Sultra',
            'kota_tujuan' => 'TEST-T9-KotaA',
            'uang_harian' => 350000,
            'uang_penginapan' => 500000,
            'uang_transport' => 200000,
            'tahun_anggaran' => 2098,
            'is_active' => 1,
        ]);
        $sbuIds[] = $idKota;
        $row = $sbuModel->find($idKota);
        assertSame('TEST-T9-KotaA (Sultra)', (string) ($row['nama_tarif'] ?? ''), 'Auto-generated jaldis_kota nama_tarif');

        // Updating kota_tujuan/provinsi while sending old auto-formatted nama_tarif must re-sync nama_tarif
        $sbuModel->update($idKota, [
            'tipe_tarif' => 'jaldis_kota',
            'provinsi' => 'Sulawesi Tenggara',
            'kota_tujuan' => 'TEST-T9-KotaB',
            'nama_tarif' => 'TEST-T9-KotaA (Sultra)',
            'uang_harian' => 360000,
            'uang_penginapan' => 520000,
            'uang_transport' => 210000,
            'tahun_anggaran' => 2098,
            'is_active' => 1,
        ]);
        $updated = $sbuModel->find($idKota);
        assertSame('TEST-T9-KotaB (Sulawesi Tenggara)', (string) ($updated['nama_tarif'] ?? ''), 'Stale auto nama_tarif must resync on edit');

        $idUangSaku = $sbuModel->create([
            'tipe_tarif' => 'uang_saku_kegiatan',
            'kategori_kegiatan' => 'operasi_sar',
            'nama_tarif' => 'TEST-T9-Guard-Tarif',
            'uang_harian' => 260000,
            'tahun_anggaran' => 2098,
            'is_active' => 1,
        ]);
        $sbuIds[] = $idUangSaku;

        // Reference idKota from sppd_perjalanan.id_sbu_kota
        $insSppd = $pdo->prepare(
            'INSERT INTO sppd_perjalanan
             (jenis_spd, kategori_kegiatan, nomor_spt, tgl_spt, maksud_perjalanan, tempat_tujuan, id_sbu_kota, tgl_berangkat, tgl_kembali, lama_hari, total_biaya, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insSppd->execute(['mandiri', 'jaldis_umum', 'TEST-T9-GUARD-1', '2098-07-01', 'Guard SBU Kota', 'TEST-T9-KotaB', $idKota, '2098-07-02', '2098-07-03', 2, 360000, 'aktif']);
        $idSppd = (int) $pdo->lastInsertId();
        $sppdIds[] = $idSppd;

        $kotaDeleteBlocked = false;
        try {
            $sbuModel->delete($idKota);
        } catch (InvalidArgumentException) {
            $kotaDeleteBlocked = true;
        }
        assertTrue($kotaDeleteBlocked, 'Deleting SBU referenced by sppd_perjalanan.id_sbu_kota must throw InvalidArgumentException');

        // Reference idUangSaku from sppd_peserta.id_sbu_tarif
        $pdo->prepare('INSERT INTO pegawai (nip, nama_lengkap, jabatan) VALUES (?, ?, ?)')->execute(['209800009998', 'TEST-T9 Guard Peg', 'Rescuer']);
        $idPeg = (int) $pdo->lastInsertId();
        $pegawaiIds[] = $idPeg;

        $pdo->prepare(
            'INSERT INTO sppd_peserta (id_sppd, id_pegawai, peran, urutan, id_sbu_tarif, total_biaya) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$idSppd, $idPeg, 'utama', 1, $idUangSaku, 260000]);

        $tarifDeleteBlocked = false;
        try {
            $sbuModel->delete($idUangSaku);
        } catch (InvalidArgumentException) {
            $tarifDeleteBlocked = true;
        }
        assertTrue($tarifDeleteBlocked, 'Deleting SBU referenced by sppd_peserta.id_sbu_tarif must throw InvalidArgumentException');
    } finally {
        cleanupTest2098($pdo, $sppdIds, [], $sbuIds, $pegawaiIds);
    }
};

$tests['test_http_post_crud_round_trip_mak_and_sbu'] = static function (): void {
    $pdo = Database::pdo();
    $makModel = new MasterMakModel($pdo);
    $sbuModel = new MasterSbuModel($pdo);
    $makIds = [];
    $sbuIds = [];

    try {
        // Verify master_sbu.php disables/clears nama_tarif for jaldis_kota
        $sbuPage = dispatchKeuanganSubprocess('keuangan', 1, ['page' => 'master_sbu'], 'GET');
        assertSame(200, $sbuPage['status'], 'GET master_sbu must return 200');
        assertTrue(str_contains($sbuPage['body'], 'namaInput.disabled = isKota'), 'master_sbu.php must disable #sbu_nama_tarif when isKota');

        // 1. MAK POST store -> update -> delete (as keuangan)
        $resStoreMak = dispatchKeuanganSubprocess('keuangan', 1, ['action' => 'mak_store'], 'POST', [
            'kode_akun' => 'TEST.T9.HTTP.524111',
            'kode_mak' => '524111',
            'uraian' => 'TEST-T9 HTTP MAK',
            'tahun_anggaran' => '2098',
            'pagu_anggaran' => 'Rp 1.500.000,50',
            'is_active' => '1',
        ]);
        assertSame('success', (string) ($resStoreMak['flash'][0]['type'] ?? ''), 'mak_store must flash success (stderr=' . $resStoreMak['stderr'] . ')');

        $stmtMak = $pdo->prepare("SELECT id_mak, pagu_anggaran FROM master_akun_mak WHERE kode_akun = 'TEST.T9.HTTP.524111' AND tahun_anggaran = 2098 LIMIT 1");
        $stmtMak->execute();
        $makRow = $stmtMak->fetch();
        assertTrue(is_array($makRow), 'mak_store must persist row in DB');
        $idMak = (int) $makRow['id_mak'];
        $makIds[] = $idMak;
        assertSame(1500000.5, (float) $makRow['pagu_anggaran'], 'mak_store must parse Indonesian money string accurately');

        $resUpdMak = dispatchKeuanganSubprocess('administrator', 1, ['action' => 'mak_update'], 'POST', [
            'id_mak' => (string) $idMak,
            'kode_akun' => 'TEST.T9.HTTP.524111',
            'kode_mak' => '524111',
            'uraian' => 'TEST-T9 HTTP MAK Rev',
            'tahun_anggaran' => '2098',
            'pagu_anggaran' => '2.750.000',
            'is_active' => '1',
        ]);
        assertSame('success', (string) ($resUpdMak['flash'][0]['type'] ?? ''), 'mak_update must flash success');
        $makAfter = $makModel->find($idMak);
        assertSame('TEST-T9 HTTP MAK Rev', (string) ($makAfter['uraian'] ?? ''), 'mak_update must persist uraian');
        assertSame(2750000.0, (float) ($makAfter['pagu_anggaran'] ?? 0), 'mak_update must persist pagu');

        $resDelMak = dispatchKeuanganSubprocess('keuangan', 1, ['action' => 'mak_delete'], 'POST', [
            'id_mak' => (string) $idMak,
            'tahun_redirect' => '2098',
        ]);
        assertSame('success', (string) ($resDelMak['flash'][0]['type'] ?? ''), 'mak_delete must flash success');
        assertSame(null, $makModel->find($idMak), 'mak_delete must remove row from DB');

        // 2. SBU jaldis_kota POST store -> update (with stale nama_tarif) -> delete
        $resStoreSbu = dispatchKeuanganSubprocess('keuangan', 1, ['action' => 'sbu_store'], 'POST', [
            'tipe_tarif' => 'jaldis_kota',
            'provinsi' => 'Sultra',
            'kota_tujuan' => 'TEST-T9-HttpA',
            'uang_harian' => '370.000',
            'uang_penginapan' => '550.000',
            'uang_transport' => '250.000',
            'tahun_anggaran' => '2098',
            'is_active' => '1',
        ]);
        assertSame('success', (string) ($resStoreSbu['flash'][0]['type'] ?? ''), 'sbu_store must flash success (stderr=' . $resStoreSbu['stderr'] . ')');

        $stmtSbu = $pdo->prepare("SELECT id_sbu, nama_tarif FROM master_sbu WHERE kota_tujuan = 'TEST-T9-HttpA' AND tahun_anggaran = 2098 LIMIT 1");
        $stmtSbu->execute();
        $sbuRow = $stmtSbu->fetch();
        assertTrue(is_array($sbuRow), 'sbu_store must persist jaldis_kota row');
        $idSbu = (int) $sbuRow['id_sbu'];
        $sbuIds[] = $idSbu;
        assertSame('TEST-T9-HttpA (Sultra)', (string) $sbuRow['nama_tarif'], 'sbu_store must derive nama_tarif');

        // Simulate stale nama_tarif sent during edit of kota_tujuan/provinsi
        $resUpdSbu = dispatchKeuanganSubprocess('administrator', 1, ['action' => 'sbu_update'], 'POST', [
            'id_sbu' => (string) $idSbu,
            'tipe_tarif' => 'jaldis_kota',
            'provinsi' => 'Sultra Baru',
            'kota_tujuan' => 'TEST-T9-HttpB',
            'nama_tarif' => 'TEST-T9-HttpA (Sultra)',
            'uang_harian' => 'Rp 420.000',
            'uang_penginapan' => '600.000',
            'uang_transport' => '275.000',
            'tahun_anggaran' => '2098',
            // omit is_active -> should become 0
        ]);
        assertSame('success', (string) ($resUpdSbu['flash'][0]['type'] ?? ''), 'sbu_update must flash success');
        $sbuAfter = $sbuModel->find($idSbu);
        assertSame('TEST-T9-HttpB (Sultra Baru)', (string) ($sbuAfter['nama_tarif'] ?? ''), 'sbu_update must re-derive nama_tarif when old auto value was submitted');
        assertSame(420000.0, (float) ($sbuAfter['uang_harian'] ?? 0), 'sbu_update must parse Rp formatted uang_harian');
        assertSame(0, (int) ($sbuAfter['is_active'] ?? 1), 'omitting is_active checkbox must set is_active=0');

        $resDelSbu = dispatchKeuanganSubprocess('keuangan', 1, ['action' => 'sbu_delete'], 'POST', [
            'id_sbu' => (string) $idSbu,
        ]);
        assertSame('success', (string) ($resDelSbu['flash'][0]['type'] ?? ''), 'sbu_delete must flash success');
        assertSame(null, $sbuModel->find($idSbu), 'sbu_delete must remove row from DB');
    } finally {
        cleanupTest2098($pdo, [], $makIds, $sbuIds, []);
    }
};

/**
 * Build a minimal valid FlateDecode PDF containing an RKKS-style table for parser unit tests.
 */
function buildSyntheticRkksPdf(array $textCommands): string
{
    $lines = [
        '1 w',
        '81.5 699 m 81.5 172 l S',
        '281.5 699 m 281.5 172 l S',
        '341.5 699 m 341.5 172 l S',
        '416.5 699 m 416.5 172 l S',
        '525.5 699 m 525.5 172 l S',
        '551.5 699 m 551.5 172 l S',
    ];
    foreach ($textCommands as [$x, $y, $text]) {
        $esc = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $text);
        $lines[] = sprintf('BT 1 0 0 1 %.1F %.1F Tm /F1 7 Tf (%s) Tj ET', (float) $x, (float) $y, $esc);
    }
    $streamData = gzcompress(implode("\n", $lines));
    return "%PDF-1.4\n"
        . "1 0 obj\n<</Type /Catalog /Pages 2 0 R>>\nendobj\n"
        . "2 0 obj\n<</Type /Pages /Kids [3 0 R] /Count 1>>\nendobj\n"
        . "3 0 obj\n<</Type /Page /Parent 2 0 R /Contents 4 0 R>>\nendobj\n"
        . "4 0 obj\n<</Filter /FlateDecode /Length " . strlen($streamData) . ">>\nstream\n"
        . $streamData . "\nendstream\nendobj\n%%EOF\n";
}

$tests['test_rkks_parser_extracts_hierarchy_details_wraps_blokir_and_filters'] = static function (): void {
    $pdf = buildSyntheticRkksPdf([
        // Header metadata
        [190.0, 810.0, 'RINCIAN KERTAS KERJA SATKER T.A. 2098'],
        [20.0, 770.0, 'UNIT KERJA'],
        [120.0, 770.0, '(614816)'],
        [190.0, 770.0, 'KANTOR TEST SAR'],
        [20.0, 756.0, 'ALOKASI'],
        [120.0, 756.0, 'Rp. 35,000,000'],
        // Table rows (Base Line tranche)
        [25.0, 680.0, '107.01.BM'], [83.0, 680.0, 'Program Pencarian Test'],
        [25.0, 666.0, '3972'], [83.0, 666.0, 'Pengelolaan Kesiapsiagaan Test'],
        [25.0, 652.0, '3972.BKA'], [83.0, 652.0, 'Pemantauan masyarakat dan kelompok'],
        [83.0, 640.0, 'masyarakat[Base Line]'],
        [83.0, 626.0, 'Lokasi : KAB. TEST'],
        [27.0, 612.0, '3972.BKA.001'], [83.0, 612.0, 'Siaga SAR Test'],
        [27.0, 598.0, '711'], [83.0, 598.0, 'Pelaksanaan Siaga SAR'],
        [29.0, 584.0, 'A'], [83.0, 584.0, 'Operasi Siaga Biasa'],
        // Non-5241 account (should be excluded by '5241' filter)
        [32.0, 570.0, '521211'], [83.0, 570.0, 'Belanja Bahan'], [490.0, 570.0, '5,000,000'], [556.0, 570.0, 'RM'],
        [83.0, 558.0, '(KPPN.060-Kendari )'],
        [86.0, 546.0, '-'], [101.0, 546.0, 'Bahan Logistik'], [295.0, 546.0, '1.0 KEG'], [380.0, 546.0, '5,000,000'], [490.0, 546.0, '5,000,000'],
        // 524111 with multi-line wrapped detail
        [32.0, 530.0, '524111'], [83.0, 530.0, 'Belanja Perjalanan Dinas Biasa'], [490.0, 530.0, '10,000,000'], [556.0, 530.0, 'RM'],
        [86.0, 516.0, '-'], [101.0, 516.0, 'Belanja Perjalanan Dinas dalam rangka'], [295.0, 516.0, '1.0 THN'], [380.0, 516.0, '10,000,000'], [490.0, 516.0, '10,000,000'],
        [101.0, 504.0, 'Pengendalian Operasi Test'],
        // 524113 with Blokir flag (9 / *)
        [32.0, 488.0, '524113'], [83.0, 488.0, 'Belanja Perjalanan Dinas Dalam Kota'], [490.0, 488.0, '8,000,000'], [534.0, 488.0, '9'], [556.0, 488.0, 'RM'],
        [86.0, 474.0, '-'], [101.0, 474.0, 'Siaga Khusus Test'], [295.0, 474.0, '80.0 OK'], [380.0, 474.0, '100,000'], [490.0, 474.0, '8,000,000'], [534.0, 474.0, '*'],
        // Duplicate-code tranche (SABA) for consolidation verification
        [25.0, 456.0, '3972.BKA'], [83.0, 456.0, 'Pemantauan masyarakat dan kelompok'],
        [83.0, 444.0, 'masyarakat[Penambahan alokasi SABA]'],
        [27.0, 430.0, '3972.BKA.001'], [83.0, 430.0, 'Siaga SAR Test'],
        [27.0, 416.0, '711'], [83.0, 416.0, 'Pelaksanaan Siaga SAR'],
        [29.0, 402.0, 'A'], [83.0, 402.0, 'Operasi Siaga Biasa'],
        [32.0, 388.0, '524111'], [83.0, 388.0, 'Belanja Perjalanan Dinas Biasa'], [490.0, 388.0, '12,000,000'], [556.0, 388.0, 'RM'],
        [86.0, 374.0, '-'], [101.0, 374.0, 'Tambahan Jaldis SABA'], [295.0, 374.0, '1.0 KEG'], [380.0, 374.0, '12,000,000'], [490.0, 374.0, '12,000,000'],
        // Footer line outside table (y < 170) should be ignored
        [54.0, 150.0, '1. U = Komponen Utama'],
    ]);

    $parsed5241 = RkksParserService::parsePdfBinary($pdf, '5241');
    assertSame(2098, (int) $parsed5241['meta']['tahun_anggaran'], 'Must detect TA 2098');
    assertSame('614816', (string) $parsed5241['meta']['satker_kode'], 'Must detect satker code');
    assertSame(4, (int) $parsed5241['meta']['total_accounts_all'], 'Must count all 4 raw accounts');
    assertSame(2, (int) $parsed5241['meta']['total_accounts_filtered'], 'Must consolidate duplicate 524111 into 2 filtered rows');
    assertSame(30000000.0, (float) $parsed5241['meta']['total_pagu_filtered'], 'Filtered 5241 total must be 30M (10M+12M+8M)');
    assertSame(1, (int) $parsed5241['meta']['blokir_count_filtered'], 'Must detect 1 blocked 5241 account');
    assertSame(0, (int) $parsed5241['meta']['detail_mismatch_count'], 'Must have 0 detail sum mismatches');

    $byCode = [];
    foreach ($parsed5241['items'] as $it) {
        $byCode[$it['kode_akun']] = $it;
    }
    assertTrue(isset($byCode['3972.BKA.001.711.A.524111']), 'Must contain consolidated 524111');
    $a1 = $byCode['3972.BKA.001.711.A.524111'];
    assertSame(22000000.0, (float) $a1['pagu_anggaran'], 'Duplicate tranche pagu must sum to 22M');
    assertSame('Pemantauan masyarakat dan kelompok masyarakat', (string) $a1['uraian_kro'], 'Wrapped KRO bracket must split cleanly');
    assertSame('Base Line + Penambahan alokasi SABA', (string) $a1['sumber_alokasi'], 'Must merge tranche sumber_alokasi');
    assertSame(2, count($a1['details']), 'Must merge details from both tranches');
    assertSame(
        'Belanja Perjalanan Dinas dalam rangka Pengendalian Operasi Test',
        (string) $a1['details'][0]['uraian'],
        'Must stitch wrapped multi-line detail description'
    );

    assertTrue(isset($byCode['3972.BKA.001.711.A.524113']), 'Must contain 524113');
    $a2 = $byCode['3972.BKA.001.711.A.524113'];
    assertSame(1, (int) $a2['is_blokir'], 'Must flag 524113 as blokir');
    assertSame(true, (bool) $a2['details'][0]['is_blokir'], 'Must flag detail line as blokir');

    // Empty filter returns all accounts (including 521211)
    $parsedAll = RkksParserService::parsePdfBinary($pdf, '');
    assertSame(3, (int) $parsedAll['meta']['total_accounts_filtered'], 'All-accounts filter must yield 3 unique rows');
    assertSame(35000000.0, (float) $parsedAll['meta']['total_pagu_filtered'], 'All-accounts pagu must equal 35M');

    // Non-PDF binary must fail clearly
    $rejected = false;
    try {
        RkksParserService::parsePdfBinary('NOT A PDF FILE', '5241');
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertTrue($rejected, 'Non-PDF binary must throw InvalidArgumentException');
};

$tests['test_rkks_import_upsert_skip_and_http_rbac_csrf'] = static function (): void {
    $pdo = Database::pdo();
    $makModel = new MasterMakModel($pdo);
    $makIds = [];

    try {
        $sampleItems = [
            [
                'kode_akun' => 'TEST.RKKS.001.711.A.524111',
                'kode_mak' => '524111',
                'uraian' => 'TEST-T9 RKKS Jaldis',
                'tahun_anggaran' => 2098,
                'pagu_anggaran' => 10000000.0,
                'kode_program' => '107.01.BM',
                'uraian_program' => 'Program Test',
                'kode_kegiatan' => '3972',
                'uraian_kegiatan' => 'Kegiatan Test',
                'kode_kro' => '3972.BKA',
                'uraian_kro' => 'KRO Test',
                'kode_ro' => '3972.BKA.001',
                'uraian_ro' => 'RO Test',
                'kode_komponen' => '711',
                'uraian_komponen' => 'Komponen Test',
                'kode_subkomponen' => 'A',
                'uraian_subkomponen' => 'Subkomponen Test',
                'sumber_alokasi' => 'Base Line',
                'sumber_dana' => 'RM',
                'is_blokir' => 1,
                'details' => [
                    ['uraian' => 'Detil Test', 'volume' => '1.0 KEG', 'harga_satuan' => 10000000.0, 'jumlah' => 10000000.0, 'is_blokir' => true],
                ],
            ],
        ];

        $res1 = $makModel->importRkksItems($sampleItems, 'upsert');
        assertSame(1, $res1['inserted'], 'First import must insert 1 row');
        assertSame(0, $res1['updated'], 'First import must update 0 rows');

        $stmt = $pdo->prepare("SELECT id_mak FROM master_akun_mak WHERE kode_akun = 'TEST.RKKS.001.711.A.524111' AND tahun_anggaran = 2098 LIMIT 1");
        $stmt->execute();
        $idMak = (int) $stmt->fetchColumn();
        assertTrue($idMak > 0, 'Inserted RKKS row must exist');
        $makIds[] = $idMak;

        // Skip mode keeps existing pagu
        $sampleUpdated = $sampleItems;
        $sampleUpdated[0]['pagu_anggaran'] = 25000000.0;
        $resSkip = $makModel->importRkksItems($sampleUpdated, 'skip');
        assertSame(1, $resSkip['skipped'], 'Skip mode must skip existing row');
        $afterSkip = $makModel->find($idMak);
        assertSame(10000000.0, (float) ($afterSkip['pagu_anggaran'] ?? 0), 'Skip mode must preserve original pagu');

        // Upsert mode updates pagu while preserving id_mak
        $resUpsert = $makModel->importRkksItems($sampleUpdated, 'upsert');
        assertSame(1, $resUpsert['updated'], 'Upsert mode must update existing row');
        $afterUpsert = $makModel->find($idMak);
        assertSame($idMak, (int) ($afterUpsert['id_mak'] ?? 0), 'Upsert must preserve id_mak');
        assertSame(25000000.0, (float) ($afterUpsert['pagu_anggaran'] ?? 0), 'Upsert must update pagu');
        assertSame('3972.BKA.001', (string) ($afterUpsert['kode_ro'] ?? ''), 'Upsert must preserve RO hierarchy');
        assertSame(1, count($afterUpsert['detil_list'] ?? []), 'find() must hydrate detil_list');

        // Page GET check: master_mak renders RKKS import & detail dialogs
        $page = dispatchKeuanganSubprocess('keuangan', 1, ['page' => 'master_mak', 'tahun' => '2098'], 'GET');
        assertSame(200, $page['status'], 'GET master_mak must return 200');
        assertTrue(str_contains($page['body'], 'modalMakImportRkks'), 'master_mak.php must render RKKS import modal');
        assertTrue(str_contains($page['body'], 'modalMakDetail'), 'master_mak.php must render detail hierarchy modal');

        // RBAC checks: admin & kepegawaian must be blocked (403)
        foreach (['admin', 'kepegawaian'] as $blockedRole) {
            $rPrev = dispatchKeuanganSubprocess($blockedRole, 1, ['api' => 'mak_import_rkks_preview'], 'POST', []);
            assertSame(403, $rPrev['status'], "Role {$blockedRole} must be denied previewRkks");
            $rImp = dispatchKeuanganSubprocess($blockedRole, 1, ['action' => 'mak_import_rkks'], 'POST', []);
            assertSame(403, $rImp['status'], "Role {$blockedRole} must be denied importRkks");
        }

        // CSRF checks: missing CSRF must be blocked (403)
        $rPrevCsrf = dispatchKeuanganSubprocess('keuangan', 1, ['api' => 'mak_import_rkks_preview'], 'POST', [], false);
        assertSame(403, $rPrevCsrf['status'], 'previewRkks without CSRF must return 403');
        $rImpCsrf = dispatchKeuanganSubprocess('keuangan', 1, ['action' => 'mak_import_rkks'], 'POST', [], false);
        assertSame(403, $rImpCsrf['status'], 'importRkks without CSRF must return 403');
    } finally {
        $pdo->exec("DELETE FROM master_akun_mak WHERE tahun_anggaran = 2098 AND kode_akun LIKE 'TEST.RKKS.%'");
        cleanupTest2098($pdo, [], $makIds, [], []);
    }
};

/**
 * Build a minimal multi-page FlateDecode PDF styled like PMK SBM for parser unit tests.
 *
 * @param array<int, array<int, array{0: float, 1: float, 2: string}>> $pages
 */
function buildSyntheticSbmPdf(array $pages): string
{
    $objs = [];
    $kids = [];
    $pageObjNum = 3;
    $contentObjNum = $pageObjNum + count($pages);

    foreach ($pages as $idx => $cmds) {
        $pId = $pageObjNum + $idx;
        $cId = $contentObjNum + $idx;
        $kids[] = "{$pId} 0 R";
        $lines = [];
        foreach ($cmds as [$x, $y, $txt]) {
            $esc = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $txt);
            $lines[] = sprintf('BT 1 0 0 1 %.1F %.1F Tm /F1 9 Tf (%s) Tj ET', (float) $x, (float) $y, $esc);
        }
        $compressed = gzcompress(implode("\n", $lines));
        $objs[$pId] = "{$pId} 0 obj\n<</Type /Page /Parent 2 0 R /Contents {$cId} 0 R>>\nendobj\n";
        $objs[$cId] = "{$cId} 0 obj\n<</Filter /FlateDecode /Length " . strlen($compressed) . ">>\nstream\n{$compressed}\nendstream\nendobj\n";
    }

    $pdf = "%PDF-1.4\n"
        . "1 0 obj\n<</Type /Catalog /Pages 2 0 R>>\nendobj\n"
        . "2 0 obj\n<</Type /Pages /Kids [" . implode(' ', $kids) . "] /Count " . count($kids) . ">>\nendobj\n";
    ksort($objs);
    foreach ($objs as $o) {
        $pdf .= $o;
    }
    return $pdf . "%%EOF\n";
}

$tests['test_sbm_parser_extracts_jaldis_and_honorarium_from_synthetic_pdf'] = static function (): void {
    $pdf = buildSyntheticSbmPdf([
        // Page 1: PMK header + Lampiran I
        [
            [140.0, 720.0, 'PERATURAN MENTERI KEUANGAN REPUBLIK INDONESIA'],
            [220.0, 706.0, 'NOMOR 32 TAHUN 2025'],
            [140.0, 678.0, 'STANDAR BIAYA MASUKAN TAHUN ANGGARAN 2098'],
            [184.0, 640.0, 'LAMPIRAN I'],
            [87.0, 610.0, '1.'], [102.0, 610.0, 'HONORARIUM PENANGGUNG JAWAB PENGELOLA KEUANGAN'],
            [102.0, 595.0, '1.1'], [122.0, 595.0, 'Kuasa Pengguna Anggaran'],
            [122.0, 580.0, 'a.'], [135.0, 580.0, 'Nilai pagu dana s.d. Rp1 miliar'], [458.0, 580.0, 'OB'], [509.0, 580.0, 'Rp630.000'],
            [77.0, 550.0, '9.'], [98.0, 550.0, 'HONORARIUM NARASUMBER/MODERATOR/PEMBAWA ACARA/PANITIA'],
            [98.0, 535.0, '9.2'], [122.0, 535.0, 'Honorarium Moderator'], [455.0, 535.0, 'Orang/Kali'], [509.0, 535.0, 'Rp700.000'],
            [64.0, 505.0, '2'], [70.4, 505.0, '7.'], [92.0, 505.0, 'HONORARIUM SATPAM, PENGEMUDI, PETUGAS KEBERSIHAN, DAN PRAMUBAKTI'],
            [71.0, 488.0, '1.'], [93.0, 488.0, 'R'], [104.0, 488.0, 'I'], [111.0, 488.0, 'A'], [122.0, 488.0, 'U'], [330.0, 488.0, 'OB'], [392.0, 488.0, 'Rp4.088.000'], [488.0, 488.0, 'Rp3.716.000'],
            [71.0, 472.0, '2.'], [93.0, 472.0, 'SULAWESI TENGGARA'], [330.0, 472.0, 'OB'], [392.0, 472.0, 'Rp3.584.000'], [488.0, 472.0, 'Rp3.258.000'],
            [70.6, 440.0, '2'], [76.4, 440.0, '8.'], [96.0, 440.0, 'SATUAN BIAYA UANG HARIAN DAN UANG REPRESENTASI PERJALANAN DINAS DALAM NEGERI'],
            [96.0, 424.0, '28.1'], [130.0, 424.0, 'Uang Harian Perjalanan Dinas Dalam Negeri'],
            [78.0, 408.0, '1.'], [96.6, 408.0, 'R'], [106.0, 408.0, 'I'], [112.0, 408.0, 'A'], [121.0, 408.0, 'U'], [309.0, 408.0, 'OH'], [366.0, 408.0, 'Rp370.000'], [445.0, 408.0, 'Rp150.000'], [524.0, 408.0, 'Rp110.000'],
            [78.0, 392.0, '2.'], [96.6, 392.0, 'SULAWESI TENGGARA'], [309.0, 392.0, 'OH'], [366.0, 392.0, 'Rp380.000'], [445.0, 392.0, 'Rp150.000'], [524.0, 392.0, 'Rp110.000'],
            [96.0, 370.0, '28.2'], [130.0, 370.0, 'Uang Representasi Perjalanan Dinas Dalam Negeri'],
            [78.0, 354.0, '1.'], [96.6, 354.0, 'PEJABAT ESELON II'], [309.0, 354.0, 'OH'], [366.0, 354.0, 'Rp150.000'], [451.0, 354.0, 'Rp75.000'],
            [74.8, 326.0, '3'], [81.2, 326.0, '0'], [87.6, 326.0, '.'], [97.6, 326.0, 'SATUAN BIAYA PENGINAPAN PERJALANAN DINAS DALAM NEGERI'],
            [78.0, 310.0, '1.'], [100.0, 310.0, 'SULAWESI TENGGARA'], [255.0, 310.0, 'OH'], [299.0, 310.0, 'Rp3.089.000'], [375.0, 310.0, 'Rp2.755.000'], [458.0, 310.0, 'Rp1.297.000'], [538.0, 310.0, 'Rp786.000'],
            [78.0, 294.0, '2.'], [100.0, 294.0, 'SUMATERA UTARA'], [255.0, 294.0, 'OH'], [299.0, 294.0, 'Rp4.960.000'], [375.0, 294.0, 'Rp2.195.000'], [458.0, 294.0, 'Rp1.188.000'], [538.0, 294.0, 'Rp699.000'],
        ],
        // Page 2: Lampiran II (including Kemenkeu typo HONORARARIUM and split digits Rp3 00 .000)
        [
            [184.0, 820.0, 'LAMPIRAN II'],
            [90.0, 780.0, '1.'], [105.0, 780.0, 'SATUAN BIAYA TRANSPORTASI DARAT DARI IBUKOTA PROVINSI KE KABUPATEN/KOTA'],
            [101.6, 760.0, 'SULAWESI TENGGARA'],
            [75.6, 744.0, '346'], [101.6, 744.0, 'Kendari'], [225.1, 744.0, 'Kab. Kolaka'], [392.1, 744.0, 'Orang/Kali'], [487.6, 744.0, 'Rp370.000'],
            [74.4, 710.0, '3.'], [88.2, 710.0, 'SATUAN BIAYA TRANSPOR KEGIATAN DALAM KABUPATEN/KOTA PERGI PULANG'], [422.9, 710.0, 'Orang/Kali'], [497.2, 710.0, 'Rp170.000'],
            [74.4, 680.0, '8.'], [88.2, 680.0, 'HONORARARIUM NARASUMBER/PAKAR/PRAKTISI/PROFESIONAL'],
            [88.2, 666.0, '8.1'], [112.2, 666.0, 'Kegiatan Di Dalam Negeri'], [439.0, 666.0, 'OJ'], [490.0, 666.0, 'Rp1.700.000'],
            [73.0, 635.0, '16.'], [107.0, 635.0, 'SATUAN BIAYA TRANSPORTASI DARI DAN/ATAU KE TERMINAL'],
            [78.6, 618.0, '1.'], [107.6, 618.0, 'B A N T E N'], [342.5, 618.0, 'Orang/Kali'], [446.4, 618.0, 'Rp3'], [471.2, 618.0, '00'], [486.8, 618.0, '.000'],
            [78.6, 602.0, '2.'], [107.6, 602.0, 'SULAWESI TENGGARA'], [342.5, 602.0, 'Orang/Kali'], [446.4, 602.0, 'Rp154.000'],
            [86.8, 570.0, '17.'], [118.5, 570.0, 'SATUAN BIAYA TIKET PESAWAT PERJALANAN DINAS DALAM NEGERI PERGI PULANG'],
            [87.0, 552.0, '14.'], [126.7, 552.0, 'JAKARTA'], [243.9, 552.0, 'KENDARI'], [373.9, 552.0, 'Rp7.658.000'], [469.0, 552.0, 'Rp4.265.000'],
        ],
    ]);

    $parsed = SbmParserService::parsePdfBinary($pdf, [
        'categories' => SbmParserService::DEFAULT_CATEGORIES,
        'home_provinsi' => 'Sulawesi Tenggara',
    ]);
    assertSame('PMK No. 32 Tahun 2025', (string) $parsed['meta']['nomor_peraturan'], 'Must detect PMK number');
    assertSame(2098, (int) $parsed['meta']['tahun_anggaran'], 'Must detect TA 2098');

    $byCodeAndName = [];
    foreach ($parsed['items'] as $it) {
        $byCodeAndName[$it['kode_sbm'] . '|' . $it['nama_tarif']] = $it;
    }

    assertTrue(isset($byCodeAndName['I.28.1+30|Sulawesi Tenggara (Luar Kota)']), 'Must combine Sultra UH + Penginapan + Taksi');
    $sultra = $byCodeAndName['I.28.1+30|Sulawesi Tenggara (Luar Kota)'];
    assertSame(380000.0, (float) $sultra['uang_harian'], 'Sultra UH must be 380000');
    assertSame(786000.0, (float) $sultra['uang_penginapan'], 'Sultra Penginapan Gol III/II/I must be 786000');
    assertSame(154000.0, (float) $sultra['uang_transport'], 'Sultra Taksi must be 154000');

    assertTrue(isset($byCodeAndName['I.28.1+30|Riau (Luar Kota)']), 'Must collapse spaced R I A U into Riau');
    assertTrue(isset($byCodeAndName['I.28.1+30|Sumatra Utara (Luar Kota)']), 'Must canonicalize SUMATERA UTARA into Sumatra Utara');

    assertTrue(isset($byCodeAndName['II.1+I.28.1|Kab. Kolaka (dari Kendari)']), 'Must synthesize home province Kab/Kota jaldis_kota row');
    assertSame(370000.0, (float) $byCodeAndName['II.1+I.28.1|Kab. Kolaka (dari Kendari)']['uang_transport'], 'Kendari->Kolaka transport must be 370000');

    assertTrue(isset($byCodeAndName['II.16|Taksi Bandara/Terminal — Banten']), 'Must extract Banten taksi with split digits');
    assertSame(300000.0, (float) $byCodeAndName['II.16|Taksi Bandara/Terminal — Banten']['uang_transport'], 'Split Rp3 00 .000 must parse as 300000');

    assertSame(170000.0, (float) $byCodeAndName['II.3|Transpor Kegiatan Dalam Kabupaten/Kota (PP)']['uang_transport'], 'Transpor Dalam Kota PP must be 170000');
    assertSame(4265000.0, (float) $byCodeAndName['II.17|Tiket PP Jakarta — Kendari']['uang_transport'], 'Tiket Ekonomi Jakarta-Kendari must be 4265000');

    // Non-domestic Perjalanan Dinas (Honorarium, Representasi, Satpam, Pakar) MUST be excluded
    assertTrue(!isset($byCodeAndName['II.8.1|Narasumber/Pakar — Kegiatan Di Dalam Negeri']), 'Must NOT extract honorarium Narasumber/Pakar');
    assertTrue(!isset($byCodeAndName['I.1.1.a|KPA - Nilai pagu dana s.d. Rp1 miliar']), 'Must NOT extract honorarium KPA');
    assertTrue(!isset($byCodeAndName['I.27.a|Satpam & Pengemudi — Sulawesi Tenggara']), 'Must NOT extract honorarium Satpam');
    assertTrue(!isset($byCodeAndName['I.28.2.1|Representasi — Pejabat Eselon II']), 'Must NOT extract Uang Representasi');
    foreach ($parsed['items'] as $it) {
        assertTrue($it['tipe_tarif'] !== 'honorarium', 'Parsed SBM items must never contain honorarium tipe_tarif');
        assertTrue(strtoupper((string) ($it['mata_uang'] ?? 'IDR')) === 'IDR', 'Parsed SBM items must only contain domestic IDR currency');
    }
};

$tests['test_sbm_import_upsert_skip_and_dokumen_acuan_fileview_rbac'] = static function (): void {
    $pdo = Database::pdo();
    $sbuModel = new MasterSbuModel($pdo);
    $acuanModel = new DokumenAcuanModel($pdo);
    $createdSbu = [];
    $createdAcuan = [];
    $tmpPdf = '';

    try {
        $items = [
            [
                'tipe_tarif' => MasterSbuModel::TIPE_JALDIS_KOTA,
                'kode_sbm' => 'TEST.I.28.1+30',
                'kelompok_sbm' => 'TEST-T9 Jaldis DN',
                'sifat_biaya' => 'batas_tertinggi',
                'kategori_kegiatan' => 'jaldis_umum',
                'provinsi' => 'Sulawesi Tenggara',
                'kota_tujuan' => 'Luar Kota Test',
                'nama_tarif' => 'TEST-T9-Sultra Luar Kota',
                'satuan' => 'OH',
                'mata_uang' => 'IDR',
                'uang_harian' => 380000,
                'uang_penginapan' => 786000,
                'uang_transport' => 154000,
                'tahun_anggaran' => 2098,
                'is_active' => 1,
                'rincian_json' => json_encode(['uang_harian_luar_kota' => 380000]),
            ],
            [
                'tipe_tarif' => MasterSbuModel::TIPE_REFERENSI_JALDIS,
                'kode_sbm' => 'TEST.II.17',
                'kelompok_sbm' => 'TEST-T9 Tiket',
                'sifat_biaya' => 'dapat_dilampaui',
                'kategori_kegiatan' => 'jaldis_umum',
                'nama_tarif' => 'TEST-T9-Tiket Test',
                'satuan' => 'Orang/PP',
                'mata_uang' => 'IDR',
                'uang_transport' => 2500000,
                'tahun_anggaran' => 2098,
                'is_active' => 1,
            ],
        ];

        $insRes = $sbuModel->importSbmItems($items, 'upsert');
        assertSame(2, $insRes['inserted'], 'First SBM import must insert 2 rows');

        $stmt = $pdo->query("SELECT id_sbu FROM master_sbu WHERE tahun_anggaran = 2098 AND nama_tarif LIKE 'TEST-T9-%'");
        $createdSbu = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        // Skip mode preserves existing value
        $itemsMod = $items;
        $itemsMod[0]['uang_harian'] = 410000;
        $skipRes = $sbuModel->importSbmItems($itemsMod, 'skip');
        assertSame(2, $skipRes['skipped'], 'Skip mode must skip both existing rows');

        // Upsert mode updates existing value without duplicating rows
        $updRes = $sbuModel->importSbmItems($itemsMod, 'upsert');
        assertSame(2, $updRes['updated'], 'Upsert mode must update both rows');
        $cnt = (int) $pdo->query("SELECT COUNT(*) FROM master_sbu WHERE tahun_anggaran = 2098 AND kode_sbm = 'TEST.I.28.1+30'")->fetchColumn();
        assertSame(1, $cnt, 'Upsert must not duplicate SBM row');
        $checkKota = $sbuModel->all(['tahun_anggaran' => 2098, 'tipe_tarif' => MasterSbuModel::TIPE_JALDIS_KOTA]);
        assertSame(410000.0, (float) ($checkKota[0]['uang_harian'] ?? 0), 'Upsert must update jaldis_kota value');

        // DokumenAcuanModel + FileViewController RBAC (rejects fake PDF, accepts real valid PDF)
        $fakePdf = tempnam(sys_get_temp_dir(), 'sarsip_acuan_fake_');
        file_put_contents($fakePdf, "%PDF-1.4\n%Fake PDF tanpa objek\n%%EOF\n");
        $fakeRejected = false;
        try {
            $acuanModel->saveFromLocalFile(
                DokumenAcuanModel::MODUL_MASTER_SBU,
                2098,
                'TEST-T9 Fake PDF',
                'FAKE',
                $fakePdf,
                'fake.pdf',
                1
            );
        } catch (InvalidArgumentException | RuntimeException) {
            $fakeRejected = true;
        } finally {
            @unlink($fakePdf);
        }
        assertTrue($fakeRejected, 'Fake PDF without valid object/page structure must be rejected');

        $tmpPdf = tempnam(sys_get_temp_dir(), 'sarsip_acuan_t_');
        $genPdf = new \setasign\Fpdi\Fpdi();
        $genPdf->AddPage();
        $genPdf->SetFont('Helvetica', '', 10);
        $genPdf->Cell(40, 10, 'Test Dokumen Acuan SBM 2098');
        $genPdf->Output($tmpPdf, 'F');

        $idAcuan = $acuanModel->saveFromLocalFile(
            DokumenAcuanModel::MODUL_MASTER_SBU,
            2098,
            'TEST-T9 Dokumen Acuan SBM',
            'PMK Test 2098',
            $tmpPdf,
            'test_sbm_2098.pdf',
            1
        );
        $createdAcuan[] = $idAcuan;
        $row = $acuanModel->find($idAcuan);
        assertTrue(is_array($row), 'Saved dokumen acuan must exist');
        assertSame(null, FileViewController::resolveSafePath('acuan_keuangan', '../' . $row['file_path']), 'Traversal in acuan_keuangan must be blocked');

        foreach (['administrator', 'keuangan'] as $okRole) {
            $ok = FileViewController::authorizeAndResolve('acuan_keuangan', $idAcuan, 'inline', null, ['id_user' => 1, 'role' => $okRole], $pdo);
            assertSame(200, $ok['status'], "Role {$okRole} must access acuan_keuangan (200)");
        }
        foreach (['admin', 'kepegawaian'] as $badRole) {
            $bad = FileViewController::authorizeAndResolve('acuan_keuangan', $idAcuan, 'inline', null, ['id_user' => 2, 'role' => $badRole], $pdo);
            assertSame(403, $bad['status'], "Role {$badRole} must get 403 on acuan_keuangan");
        }
        $anon = FileViewController::authorizeAndResolve('acuan_keuangan', $idAcuan, 'inline', null, null, $pdo);
        assertSame(403, $anon['status'], 'Anonymous user must get 403 on acuan_keuangan');

        // Delete removes both DB row and physical file
        $absFile = FileViewController::resolveSafePath('acuan_keuangan', (string) $row['file_path']);
        assertTrue($absFile !== null && is_file($absFile), 'Physical PDF file must exist before delete');
        assertTrue($acuanModel->delete($idAcuan), 'delete() must return true');
        $createdAcuan = [];
        assertTrue(!is_file($absFile), 'Physical PDF file must be removed on delete');
    } finally {
        if ($tmpPdf !== '' && is_file($tmpPdf)) {
            @unlink($tmpPdf);
        }
        foreach ($createdAcuan as $aid) {
            $acuanModel->delete($aid);
        }
        cleanupTest2098($pdo, [], [], $createdSbu, []);
    }
};

$tests['test_sbm_and_acuan_http_rbac_csrf_and_preview_panels'] = static function (): void {
    // RBAC blocks admin & kepegawaian on all new routes
    foreach (['admin', 'kepegawaian'] as $blockedRole) {
        foreach (['sbu_import_sbm', 'acuan_upload', 'acuan_delete'] as $act) {
            $r = dispatchKeuanganSubprocess($blockedRole, 1, ['action' => $act], 'POST', []);
            assertSame(403, $r['status'], "Role {$blockedRole} must get 403 on POST ?action={$act}");
        }
        $rApi = dispatchKeuanganSubprocess($blockedRole, 1, ['api' => 'sbu_import_sbm_preview'], 'POST', []);
        assertSame(403, $rApi['status'], "Role {$blockedRole} must get 403 on POST ?api=sbu_import_sbm_preview");
    }

    // Missing CSRF must be blocked (403)
    foreach (['sbu_import_sbm', 'acuan_upload', 'acuan_delete'] as $act) {
        $r = dispatchKeuanganSubprocess('keuangan', 1, ['action' => $act], 'POST', [], false);
        assertSame(403, $r['status'], "POST ?action={$act} without CSRF must return 403");
    }
    $rApiCsrf = dispatchKeuanganSubprocess('keuangan', 1, ['api' => 'sbu_import_sbm_preview'], 'POST', [], false);
    assertSame(403, $rApiCsrf['status'], 'POST ?api=sbu_import_sbm_preview without CSRF must return 403');

    // GET master_sbu & master_mak render Dokumen Acuan panels + authenticated file_view URLs + zero innerHTML / direct uploads/
    foreach (['master_sbu', 'master_mak'] as $page) {
        $res = dispatchKeuanganSubprocess('keuangan', 1, ['page' => $page], 'GET');
        assertSame(200, $res['status'], "GET ?page={$page} must return 200");
        assertTrue(str_contains($res['body'], 'data-acuan-panel='), "Page {$page} must render Dokumen Acuan panel");
        assertTrue(str_contains($res['body'], 'scope=acuan_keuangan&amp;id=') || str_contains($res['body'], 'scope=acuan_keuangan&id='), "Page {$page} must link PDF via file_view scope=acuan_keuangan");
        assertTrue(!str_contains($res['body'], 'innerHTML'), "Page {$page} must not contain innerHTML");
        assertTrue(preg_match('/(?:href|src)\s*=\s*["\'][^"\']*uploads\//i', $res['body']) === 0, "Page {$page} must not contain direct uploads/ URLs");
        assertTrue(stripos($res['body'], 'Fatal error:') === false && stripos($res['body'], 'Warning:') === false, "Page {$page} must render cleanly without PHP errors");
    }
};

$tests['test_rkks_exclude_51_and_mak_scopes_and_pengadaan_delete_guard'] = static function (): void {
    $pdo = Database::pdo();
    $makModel = new MasterMakModel($pdo);
    $createdMak = [];
    $createdRek = 0;
    $createdKon = 0;

    try {
        // 1. RkksParserService excludePrefix='51' excludes 51xxxx accounts while retaining 52xxxx
        $pdf = buildSyntheticRkksPdf([
            [190.0, 810.0, 'RINCIAN KERTAS KERJA SATKER T.A. 2097'],
            [20.0, 770.0, 'UNIT KERJA'], [120.0, 770.0, '(614816)'], [190.0, 770.0, 'SATKER TEST'],
            [25.0, 680.0, '107.01.BM'], [83.0, 680.0, 'Program Test'],
            [25.0, 666.0, '3941'], [83.0, 666.0, 'Kegiatan Test'],
            [25.0, 652.0, '3941.EBA'], [83.0, 652.0, 'KRO Test[Base Line]'],
            [27.0, 638.0, '3941.EBA.994'], [83.0, 638.0, 'RO Test'],
            [27.0, 624.0, '001'], [83.0, 624.0, 'Komp Test'],
            [29.0, 610.0, 'A'], [83.0, 610.0, 'Sub Test'],
            [32.0, 596.0, '511111'], [83.0, 596.0, 'Belanja Gaji Pokok PNS'], [490.0, 596.0, '10,000,000'], [556.0, 596.0, 'RM'],
            [32.0, 580.0, '521211'], [83.0, 580.0, 'Belanja Bahan'], [490.0, 580.0, '5,000,000'], [556.0, 580.0, 'RM'],
            [32.0, 564.0, '524111'], [83.0, 564.0, 'Belanja Perjalanan Dinas'], [490.0, 564.0, '3,000,000'], [556.0, 564.0, 'RM'],
        ]);
        $parsedEx51 = RkksParserService::parsePdfBinary($pdf, null, null, '51');
        assertSame(2, count($parsedEx51['items']), 'excludePrefix=51 must drop 511111 and keep 521211 + 524111');
        assertSame(8000000.0, (float) $parsedEx51['meta']['total_pagu_filtered'], 'Filtered non-51 total must be 8M');
        assertSame('51', (string) $parsedEx51['meta']['exclude_prefix'], 'Meta must report exclude_prefix=51');

        // 2. Manual create rejects 51xxxx (Belanja Pegawai/Gaji)
        $gajiRejected = false;
        try {
            $makModel->create([
                'kode_akun' => 'TEST.GAJI.511111',
                'kode_mak' => '511111',
                'uraian' => 'Gaji Tidak Diizinkan',
                'tahun_anggaran' => 2097,
                'pagu_anggaran' => 1000000,
                'is_active' => 1,
            ]);
        } catch (InvalidArgumentException) {
            $gajiRejected = true;
        }
        assertTrue($gajiRejected, 'MasterMakModel::create must reject prefix 51 accounts');

        // 3. Scope filters separate 5241 vs non-5241
        $idPerj = $makModel->create([
            'kode_akun' => 'TEST.SCOPE.524111',
            'kode_mak' => '524111',
            'uraian' => 'Perjadin Scope Test',
            'tahun_anggaran' => 2097,
            'pagu_anggaran' => 3000000,
            'is_active' => 1,
        ]);
        $createdMak[] = $idPerj;
        $idNon = $makModel->create([
            'kode_akun' => 'TEST.SCOPE.523121',
            'kode_mak' => '523121',
            'uraian' => 'Pemeliharaan Scope Test',
            'tahun_anggaran' => 2097,
            'pagu_anggaran' => 7000000,
            'is_active' => 1,
        ]);
        $createdMak[] = $idNon;

        $perjIds = array_column($makModel->all(true, MasterMakModel::SCOPE_PERJADIN), 'id_mak');
        $nonIds = array_column($makModel->all(true, MasterMakModel::SCOPE_NON_PERJADIN), 'id_mak');
        assertTrue(in_array($idPerj, $perjIds, true) && !in_array($idNon, $perjIds, true), 'SCOPE_PERJADIN must only return 5241*');
        assertTrue(in_array($idNon, $nonIds, true) && !in_array($idPerj, $nonIds, true), 'SCOPE_NON_PERJADIN must exclude 5241* and 51*');

        // 4. SppdAnalyticsTrait::dashboardMetrics(2097) only counts 5241 pagu (3M, not 10M)
        $sppdModel = new SppdModel($pdo);
        $metrics = $sppdModel->dashboardMetrics(2097);
        assertSame(3000000.0, (float) $metrics['total_pagu'], 'SPPD dashboardMetrics total_pagu must only count 5241*');
        assertSame(1, (int) $metrics['total_mak'], 'SPPD dashboardMetrics total_mak must only count 5241*');

        // 5. MasterMakModel::delete() blocks deleting MAK referenced by pengadaan_kontrak
        $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat LIMIT 1")->fetchColumn() ?: 0);
        if ($ppkId > 0) {
            $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, nama_bank) VALUES ('PT. Uji MAK FK', 'Dir', 'Bank Mandiri')")->execute();
            $createdRek = (int) $pdo->lastInsertId();
            $pdo->prepare(
                "INSERT INTO pengadaan_kontrak (id_rekanan,id_ppk,nomor_kontrak,tanggal_kontrak,nama_pekerjaan,kategori_pengadaan,metode_pemilihan,jenis_kontrak,bentuk_kontrak,kode_akun,id_mak,cara_pembayaran,jumlah_termin,tgl_mulai,tgl_selesai,waktu_pelaksanaan,nilai_kontrak,dpp,ppn)
                 VALUES (?, ?, 'SPK-MAK-TEST', '2097-04-01', 'Paket Uji MAK', 'barang', 'pengadaan_langsung', 'Lumsum', 'SPK', 'TEST.SCOPE.523121', ?, 'sekaligus', 1, '2097-04-01', '2097-04-10', 10, 2000000, 1801802, 198198)"
            )->execute([$createdRek, $ppkId, $idNon]);
            $createdKon = (int) $pdo->lastInsertId();

            $serNon = $makModel->serapanByMak(2097, MasterMakModel::SCOPE_NON_PERJADIN);
            $matchedNon = null;
            foreach ($serNon as $sr) {
                if ((int) $sr['id_mak'] === $idNon) {
                    $matchedNon = $sr;
                    break;
                }
            }
            assertTrue($matchedNon !== null && (float) $matchedNon['serapan_pengadaan'] === 2000000.0 && (int) $matchedNon['jumlah_kontrak'] === 1, 'serapanByMak must aggregate pengadaan_kontrak');

            $delBlocked = false;
            try {
                $makModel->delete($idNon);
            } catch (InvalidArgumentException) {
                $delBlocked = true;
            }
            assertTrue($delBlocked, 'MasterMakModel::delete must block MAK referenced by pengadaan_kontrak');
        }
    } finally {
        if ($createdKon > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$createdKon]);
        }
        if ($createdRek > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$createdRek]);
        }
        foreach ($createdMak as $mid) {
            try {
                $pdo->prepare('DELETE FROM master_akun_mak WHERE id_mak = ?')->execute([$mid]);
            } catch (Throwable) {}
        }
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
