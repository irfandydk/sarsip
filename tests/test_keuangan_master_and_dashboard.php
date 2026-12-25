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
