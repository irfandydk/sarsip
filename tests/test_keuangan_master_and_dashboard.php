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
    '/models/SppdModel.php',
    '/services/RkksParserService.php',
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
        assertTrue(str_contains($dash['body'], 'Keuangan (Perjalanan Dinas)'), "Main dashboard must show Keuangan pillar for {$allowedRole}");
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
