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
    '/helpers/NumberingHelper.php',
    '/models/AppSettingModel.php',
    '/models/JenisNaskahModel.php',
    '/models/KlasifikasiModel.php',
    '/models/PenomoranModel.php',
    '/controllers/MasterKategoriController.php',
    '/controllers/PenomoranController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch a route inside an isolated PHP subprocess to verify real HTTP status code,
 * rendered HTML, and absence of PHP errors.
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchPenomoranRoute(string $role, int $userId, array $get, string $method = 'GET', array $post = []): array
{
    $marker = '__ESAR_TEST_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));
    if (strtoupper($method) === 'POST' && !array_key_exists('_csrf', $post)) {
        $post['_csrf'] = $csrf;
    }

    $payload = base64_encode(json_encode([
        'role' => $role,
        'user_id' => $userId,
        'get' => $get,
        'post' => $post,
        'method' => strtoupper($method),
        'csrf' => $csrf,
        'root' => SARSIP_ROOT,
        'marker' => $marker,
    ], JSON_THROW_ON_ERROR));

    $code = <<<'PHP'
$cfg = json_decode(base64_decode($argv[1]), true);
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
if (is_file(SARSIP_ROOT . '/helpers/NumberingHelper.php')) {
    require_once SARSIP_ROOT . '/helpers/NumberingHelper.php';
}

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

date_default_timezone_set(APP_TIMEZONE);
$uidResolved = (int) $cfg['user_id'];
$chkRole = Database::pdo()->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
$chkRole->execute([$uidResolved]);
if ((string) ($chkRole->fetchColumn() ?: '') !== (string) $cfg['role']) {
    $findRole = Database::pdo()->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
    $findRole->execute([(string) $cfg['role']]);
    $uidResolved = (int) ($findRole->fetchColumn() ?: $uidResolved);
}
$_SESSION = [
    'auth_user' => [
        'id_user' => $uidResolved,
        'username' => 'test_' . $cfg['role'],
        'nama_lengkap' => 'Test ' . $cfg['role'],
        'nip' => '',
        'jabatan' => '',
        'unit_kerja' => '',
        'instansi' => '',
        'role' => $cfg['role'],
        'foto_path' => '',
    ],
    'status' => 'login',
    'id_user' => $uidResolved,
    'username' => 'test_' . $cfg['role'],
    'nama_lengkap' => 'Test ' . $cfg['role'],
    'role' => $cfg['role'],
    '_csrf_token' => $cfg['csrf'],
];
$_GET = $cfg['get'];
$_POST = $cfg['post'];
$_SERVER['REQUEST_METHOD'] = $cfg['method'];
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
    $cmd = [PHP_BINARY, '-d', 'display_errors=0', '-r', $code, $payload];
    $proc = proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn PHP subprocess for RBAC dispatch test.');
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

    return [
        'status' => $status,
        'body' => $body,
        'stderr' => trim($stderr),
    ];
}

function cleanupTestYears(PDO $pdo): void
{
    $pdo->exec('DELETE FROM penomoran_surat WHERE YEAR(tanggal) IN (2099, 2100)');
}

$tests = [];

$tests['test_surat_keluar_unified_yearly_counter'] = static function (): void {
    assertTrue(class_exists('PenomoranModel'), 'PenomoranModel class must exist');
    assertTrue(class_exists('NumberingHelper'), 'NumberingHelper class must exist');

    $pdo = Database::pdo();
    $settings = new AppSettingModel($pdo);
    $originalUnit = (string) ($settings->get()['kode_unit_pencipta'] ?? 'SARKDI');
    $model = new PenomoranModel($pdo);

    cleanupTestYears($pdo);
    try {
        $settings->update(['kode_unit_pencipta' => 'SARKDI']);

        $row1 = $model->generate([
            'kategori' => 'Surat Keluar',
            'sifat_surat' => 'B',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2099-09-10',
            'perihal' => 'Uji Surat Biasa 2099',
            'tujuan_surat' => 'Kepala Basarnas',
        ], 1);

        $row2 = $model->generate([
            'kategori' => 'Surat Keluar',
            'sifat_surat' => 'R',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2099-09-11',
            'perihal' => 'Uji Surat Rahasia 2099',
            'tujuan_surat' => 'Kepala KPPN Kendari',
        ], 1);

        $row3 = $model->generate([
            'kategori' => 'Surat Keluar',
            'sifat_surat' => 'B',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2100-01-05',
            'perihal' => 'Uji Reset Tahun 2100',
            'tujuan_surat' => 'Sekretaris Utama',
        ], 1);

        assertSame('B-001/ADM.01/IX/SARKDI-2099', (string) ($row1['nomor_surat'] ?? ''), 'First Surat Keluar B in 2099 must be B-001');
        assertSame(1, (int) ($row1['nomor_urut'] ?? 0), 'First Surat Keluar nomor_urut must be 1');
        assertSame('B', (string) ($row1['sifat_surat'] ?? ''), 'First Surat Keluar sifat_surat must be B');

        assertSame('R-002/ADM.01/IX/SARKDI-2099', (string) ($row2['nomor_surat'] ?? ''), 'Second Surat Keluar R in 2099 must share unified counter (R-002)');
        assertSame(2, (int) ($row2['nomor_urut'] ?? 0), 'Second Surat Keluar nomor_urut must be 2');
        assertSame('R', (string) ($row2['sifat_surat'] ?? ''), 'Second Surat Keluar sifat_surat must be R');

        assertSame('B-001/ADM.01/I/SARKDI-2100', (string) ($row3['nomor_surat'] ?? ''), 'Year 2100 must reset unified counter to B-001');
        assertSame(1, (int) ($row3['nomor_urut'] ?? 0), 'Year 2100 nomor_urut must reset to 1');

        // Verify markUsed updates status_terpakai and listUnused vs listForSptSelect
        $model->markUsed((int) $row1['id_penomoran']);
        $unusedIds = array_map(static fn (array $r): int => (int) $r['id_penomoran'], $model->listUnused());
        $sptIds = array_map(static fn (array $r): int => (int) $r['id_penomoran'], $model->listForSptSelect());
        assertTrue(!in_array((int) $row1['id_penomoran'], $unusedIds, true), 'Used number must not appear in listUnused()');
        assertTrue(in_array((int) $row2['id_penomoran'], $unusedIds, true), 'Unused number must appear in listUnused()');
        assertTrue(in_array((int) $row1['id_penomoran'], $sptIds, true), 'Used number must still appear in listForSptSelect()');
        assertTrue(in_array((int) $row2['id_penomoran'], $sptIds, true), 'Unused number must appear in listForSptSelect()');

        // Verify delete works
        $deleted = $model->delete((int) $row3['id_penomoran']);
        assertSame(true, $deleted, 'delete() must return true for existing row');
        assertSame(false, $model->delete((int) $row3['id_penomoran']), 'delete() must return false for already deleted row');
    } finally {
        $settings->update(['kode_unit_pencipta' => $originalUnit]);
        cleanupTestYears($pdo);
    }
};

$tests['test_sprin_uses_unit_code_from_app_settings'] = static function (): void {
    assertTrue(class_exists('NumberingHelper'), 'NumberingHelper class must exist');
    assertTrue(class_exists('PenomoranModel'), 'PenomoranModel class must exist');

    // Verify all 8 tokens in NumberingHelper::formatPattern
    $formatted = NumberingHelper::formatPattern(
        '{KODE}|{SIFAT}|{URUT}|{URUT3}|{KLAS}|{BULAN}|{UNIT}|{TAHUN}',
        [
            'KODE' => 'SPRIN',
            'SIFAT' => 'B',
            'URUT' => 7,
            'URUT3' => '007',
            'KLAS' => 'OPS.02.01',
            'BULAN' => 'IX',
            'UNIT' => 'SARKDI',
            'TAHUN' => 2099,
        ]
    );
    assertSame('SPRIN|B|7|007|OPS.02.01|IX|SARKDI|2099', $formatted, 'All 8 tokens must be replaced cleanly');

    $pdo = Database::pdo();
    $settings = new AppSettingModel($pdo);
    $originalUnit = (string) ($settings->get()['kode_unit_pencipta'] ?? 'SARKDI');
    $model = new PenomoranModel($pdo);

    cleanupTestYears($pdo);
    try {
        $settings->update(['kode_unit_pencipta' => 'SARKDI']);
        $sprin1 = $model->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'OPS.02.01',
            'tanggal' => '2099-09-15',
            'perihal' => 'Uji SPRIN SARKDI',
        ], 1);
        assertSame('SPRIN-001/OPS.02.01/IX/SARKDI-2099', (string) ($sprin1['nomor_surat'] ?? ''), 'SPRIN must use kode_unit_pencipta SARKDI');

        // Also verify dynamic reading when kode_unit_pencipta changes
        $settings->update(['kode_unit_pencipta' => 'KDIUNIT']);
        $sprin2 = $model->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'OPS.02.01',
            'tanggal' => '2099-09-16',
            'perihal' => 'Uji SPRIN KDIUNIT',
        ], 1);
        assertSame('SPRIN-002/OPS.02.01/IX/KDIUNIT-2099', (string) ($sprin2['nomor_surat'] ?? ''), 'SPRIN must dynamically read changed kode_unit_pencipta');
    } finally {
        $settings->update(['kode_unit_pencipta' => $originalUnit]);
        cleanupTestYears($pdo);
    }
};

$tests['test_surat_masuk_cannot_auto_generate'] = static function (): void {
    assertTrue(class_exists('PenomoranModel'), 'PenomoranModel class must exist');

    $pdo = Database::pdo();
    $model = new PenomoranModel($pdo);

    $threw = false;
    try {
        $model->generate([
            'kategori' => 'Surat Masuk',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2099-05-01',
            'perihal' => 'Seharusnya gagal',
        ], 1);
    } catch (InvalidArgumentException) {
        $threw = true;
    }
    assertTrue($threw, 'PenomoranModel::generate() must throw InvalidArgumentException for Surat Masuk');

    // Insert a temporary Surat Masuk row and verify listForSptSelect() excludes it
    cleanupTestYears($pdo);
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'belum')"
        );
        $stmt->execute(['EXT-001/2099', '2099-05-02', 'Surat Masuk Eksternal Uji', '', 'Surat Masuk', 'ADM.01', 1]);
        $extId = (int) $pdo->lastInsertId();

        $sptRows = $model->listForSptSelect();
        foreach ($sptRows as $r) {
            assertTrue(strcasecmp((string) ($r['kategori'] ?? ''), 'Surat Masuk') !== 0, 'listForSptSelect() must exclude Surat Masuk');
            assertTrue((int) ($r['id_penomoran'] ?? 0) !== $extId, 'Inserted Surat Masuk row must not appear in listForSptSelect()');
        }
    } finally {
        cleanupTestYears($pdo);
    }
};

$tests['test_keuangan_read_only_penomoran'] = static function (): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';
    assertTrue(isset($routes['page']['penomoran_surat']), 'Route page penomoran_surat must be registered');
    assertTrue(isset($routes['page']['master_kategori']), 'Route page master_kategori must be registered');
    assertTrue(isset($routes['action']['penomoran_generate']), 'Route action penomoran_generate must be registered');
    assertTrue(isset($routes['action']['penomoran_delete']), 'Route action penomoran_delete must be registered');

    $pdo = Database::pdo();
    $roleIds = [];
    $tempUserIds = [];
    foreach (ROLES as $rName) {
        $stmt = $pdo->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
        $stmt->execute([$rName]);
        $foundId = (int) ($stmt->fetchColumn() ?: 0);
        if ($foundId <= 0) {
            $tmpUser = '__tmp_test_' . $rName . '_' . bin2hex(random_bytes(3));
            $tmpHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
            $ins = $pdo->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
            $ins->execute([$tmpUser, $tmpHash, 'Temp ' . $rName, $rName]);
            $foundId = (int) $pdo->lastInsertId();
            $tempUserIds[] = $foundId;
        }
        $roleIds[$rName] = $foundId;
    }

    try {
        // 1. keuangan gets HTTP 200 on GET penomoran_surat, read-only (no Generate/Hapus UI, no Surat Masuk option)
        $getRes = dispatchPenomoranRoute('keuangan', $roleIds['keuangan'], ['page' => 'penomoran_surat'], 'GET');
        assertSame(200, $getRes['status'], "keuangan GET penomoran_surat must return 200, stderr: {$getRes['stderr']}");
        assertTrue(!str_contains($getRes['body'], 'id="modal-generate-nomor"'), 'keuangan must not see Generate Nomor modal');
        assertTrue(!str_contains($getRes['body'], 'action=penomoran_delete'), 'keuangan must not see delete form');
        assertTrue(str_contains($getRes['body'], 'data-copy-nomor'), 'keuangan must see copy button for SPT reference');

        // 2. keuangan gets HTTP 403 (RBAC, not CSRF!) on POST generate & delete
        $genPost = dispatchPenomoranRoute('keuangan', $roleIds['keuangan'], ['action' => 'penomoran_generate'], 'POST', [
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'OPS.02.01',
            'tanggal' => '2099-09-01',
            'perihal' => 'Akses Ilegal Keuangan',
        ]);
        assertSame(403, $genPost['status'], 'keuangan POST penomoran_generate must return 403');
        assertTrue(!str_contains($genPost['body'], 'Token CSRF Tidak Valid'), 'keuangan POST generate must fail on RBAC 403, not CSRF');

        $delPost = dispatchPenomoranRoute('keuangan', $roleIds['keuangan'], ['action' => 'penomoran_delete'], 'POST', [
            'id_penomoran' => '999999',
        ]);
        assertSame(403, $delPost['status'], 'keuangan POST penomoran_delete must return 403');
        assertTrue(!str_contains($delPost['body'], 'Token CSRF Tidak Valid'), 'keuangan POST delete must fail on RBAC 403, not CSRF');

        // 3. pengadaan also gets HTTP 200 read-only on GET penomoran_surat and HTTP 403 on POST generate & delete
        $pengGet = dispatchPenomoranRoute('pengadaan', $roleIds['pengadaan'], ['page' => 'penomoran_surat'], 'GET');
        assertSame(200, $pengGet['status'], "pengadaan GET penomoran_surat must return 200, stderr: {$pengGet['stderr']}");
        assertTrue(!str_contains($pengGet['body'], 'id="modal-generate-nomor"'), 'pengadaan must not see Generate Nomor modal');
        assertTrue(!str_contains($pengGet['body'], 'action=penomoran_delete'), 'pengadaan must not see delete form');
        assertTrue(str_contains($pengGet['body'], 'data-copy-nomor'), 'pengadaan must see copy button for reference');
        assertTrue(str_contains($pengGet['body'], 'Pengadaan Barang &amp; Jasa'), 'pengadaan read-only banner must show dynamic role label');

        $pengGen = dispatchPenomoranRoute('pengadaan', $roleIds['pengadaan'], ['action' => 'penomoran_generate'], 'POST', [
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'OPS.02.01',
            'tanggal' => '2099-09-01',
            'perihal' => 'Akses Ilegal Pengadaan',
        ]);
        assertSame(403, $pengGen['status'], 'pengadaan POST penomoran_generate must return 403');
        assertTrue(!str_contains($pengGen['body'], 'Token CSRF Tidak Valid'), 'pengadaan POST generate must fail on RBAC 403, not CSRF');

        $pengDel = dispatchPenomoranRoute('pengadaan', $roleIds['pengadaan'], ['action' => 'penomoran_delete'], 'POST', [
            'id_penomoran' => '999999',
        ]);
        assertSame(403, $pengDel['status'], 'pengadaan POST penomoran_delete must return 403');
        assertTrue(!str_contains($pengDel['body'], 'Token CSRF Tidak Valid'), 'pengadaan POST delete must fail on RBAC 403, not CSRF');
    } finally {
        foreach ($tempUserIds as $tid) {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$tid]);
        }
    }

    // 3. keuangan gets HTTP 403 on master_kategori GET & POST
    $mkGet = dispatchPenomoranRoute('keuangan', $roleIds['keuangan'], ['page' => 'master_kategori'], 'GET');
    assertSame(403, $mkGet['status'], 'keuangan GET master_kategori must return 403');

    $mkPost = dispatchPenomoranRoute('keuangan', $roleIds['keuangan'], ['action' => 'jenis_naskah_store'], 'POST', [
        'nama_jenis' => 'Uji Ilegal',
        'kode_jenis' => 'UJI',
    ]);
    assertSame(403, $mkPost['status'], 'keuangan POST jenis_naskah_store must return 403');
    assertTrue(!str_contains($mkPost['body'], 'Token CSRF Tidak Valid'), 'keuangan POST jenis_naskah_store must fail on RBAC 403, not CSRF');

    // 4. kepegawaian gets HTTP 403 on penomoran_surat and master_kategori
    $kpGet = dispatchPenomoranRoute('kepegawaian', $roleIds['kepegawaian'], ['page' => 'penomoran_surat'], 'GET');
    assertSame(403, $kpGet['status'], 'kepegawaian GET penomoran_surat must return 403');

    // 5. admin and administrator get HTTP 200 on both pages, and Generate dropdown excludes Surat Masuk
    foreach (['admin', 'administrator'] as $allowedRole) {
        $pRes = dispatchPenomoranRoute($allowedRole, $roleIds[$allowedRole], ['page' => 'penomoran_surat'], 'GET');
        assertSame(200, $pRes['status'], "{$allowedRole} GET penomoran_surat must return 200, stderr: {$pRes['stderr']}");
        assertTrue(str_contains($pRes['body'], 'id="modal-generate-nomor"'), "{$allowedRole} must see Generate Nomor modal");
        assertTrue(!preg_match('/<select[^>]*name="kategori"[^>]*>.*?value="Surat Masuk".*?<\/select>/si', $pRes['body']), 'Generate Nomor dropdown must exclude Surat Masuk');

        $mRes = dispatchPenomoranRoute($allowedRole, $roleIds[$allowedRole], ['page' => 'master_kategori'], 'GET');
        assertSame(200, $mRes['status'], "{$allowedRole} GET master_kategori must return 200, stderr: {$mRes['stderr']}");
    }
};

$tests['test_validation_and_delete_guards'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PenomoranModel($pdo);
    $klasModel = new KlasifikasiModel($pdo);

    cleanupTestYears($pdo);
    $tempKlasId = 0;
    try {
        // 1. Empty tujuan_surat when butuh_tujuan = 1 must throw InvalidArgumentException
        foreach (['Surat Keluar', 'Undangan'] as $jenisWajibTujuan) {
            $threw = false;
            try {
                $model->generate([
                    'kategori' => $jenisWajibTujuan,
                    'sifat_surat' => 'B',
                    'kode_klasifikasi' => 'ADM.01',
                    'tanggal' => '2099-06-01',
                    'perihal' => 'Uji tanpa tujuan',
                    'tujuan_surat' => '   ',
                ], 1);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            assertTrue($threw, "{$jenisWajibTujuan} with empty tujuan_surat must throw InvalidArgumentException");
        }

        // 2. Unknown kode_klasifikasi must throw InvalidArgumentException
        $threwKlas = false;
        try {
            $model->generate([
                'kategori' => 'Surat Perintah',
                'kode_klasifikasi' => 'ZZ.99.99',
                'tanggal' => '2099-06-02',
                'perihal' => 'Uji klasifikasi tidak ada',
            ], 1);
        } catch (InvalidArgumentException) {
            $threwKlas = true;
        }
        assertTrue($threwKlas, 'Unknown kode_klasifikasi must throw InvalidArgumentException');

        // 3. Dot-less classification code without children must be selectable in groupedForSelect() & #gen_klasifikasi
        $tempKlasId = $klasModel->create([
            'kode' => 'UJIDOTLESS',
            'nama' => 'Klasifikasi Uji Tanpa Titik',
            'deskripsi' => 'Temporary test row',
        ]);
        $groups = $klasModel->groupedForSelect();
        assertTrue(isset($groups['UJIDOTLESS']) && count($groups['UJIDOTLESS']['items']) === 1, 'Dot-less root code without children must appear in items');
        assertSame('UJIDOTLESS', (string) $groups['UJIDOTLESS']['items'][0]['kode'], 'Dot-less root code must match UJIDOTLESS');

        $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
        $pageRes = dispatchPenomoranRoute('administrator', $adminId, ['page' => 'penomoran_surat'], 'GET');
        assertSame(200, $pageRes['status'], 'administrator GET penomoran_surat must return 200');
        assertTrue(str_contains($pageRes['body'], '<option value="UJIDOTLESS">'), 'Dot-less classification code must be selectable in #gen_klasifikasi');

        // 4. Deleting a status_terpakai = 'sudah' row via PenomoranController::delete must be blocked
        $usedRow = $model->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'OPS.02.01',
            'tanggal' => '2099-06-03',
            'perihal' => 'Uji blokir hapus nomor terpakai',
        ], 1);
        $usedId = (int) $usedRow['id_penomoran'];
        $model->markUsed($usedId);

        $delUsed = dispatchPenomoranRoute('administrator', $adminId, ['action' => 'penomoran_delete'], 'POST', [
            'id_penomoran' => (string) $usedId,
        ]);
        assertTrue(in_array($delUsed['status'], [200, 302], true), "Unexpected status on delete used row: {$delUsed['status']}");
        $stillThere = $model->find($usedId);
        assertTrue($stillThere !== null, 'Penomoran row with status_terpakai=sudah must NOT be deleted');
        assertSame('sudah', (string) $stillThere['status_terpakai'], 'Row status must remain sudah');
    } finally {
        if ($tempKlasId > 0) {
            $klasModel->delete($tempKlasId);
        }
        cleanupTestYears($pdo);
    }
};

$passed = 0;
$failed = 0;
foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

echo "Summary: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
