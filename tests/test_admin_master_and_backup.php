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
    '/models/UserModel.php',
    '/models/AppSettingModel.php',
    '/models/PejabatModel.php',
    '/services/BackupService.php',
    '/controllers/DashboardController.php',
    '/controllers/ProfileController.php',
    '/controllers/UserController.php',
    '/controllers/SettingController.php',
    '/controllers/PejabatController.php',
    '/controllers/BackupController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch a route inside an isolated PHP subprocess to verify real HTTP status code
 * and ensure views/controllers render without fatal errors or warnings.
 *
 * @param array<string, mixed> $get
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchRouteAsRole(string $role, int $userId, array $get, string $method = 'GET'): array
{
    $marker = '__ESAR_TEST_HTTP_STATUS__:';
    $payload = base64_encode(json_encode([
        'role' => $role,
        'user_id' => $userId,
        'get' => $get,
        'method' => $method,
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
$_SESSION = [
    'auth_user' => [
        'id_user' => (int) $cfg['user_id'],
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
    'id_user' => (int) $cfg['user_id'],
    'username' => 'test_' . $cfg['role'],
    'nama_lengkap' => 'Test ' . $cfg['role'],
    'role' => $cfg['role'],
    '_csrf_token' => bin2hex(random_bytes(32)),
];
$_GET = $cfg['get'];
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

$tests = [];

$tests['test_rbac_user_setting_backup_administrator_only'] = static function (): void {
    $routesFile = SARSIP_ROOT . '/config/routes.php';
    assertTrue(is_file($routesFile), 'config/routes.php must exist');
    $routes = require $routesFile;

    // Confirm Task 3 routes are registered
    foreach (['dashboard', 'profil', 'data_user', 'tambah_user', 'edit_user', 'pengaturan', 'data_pejabat', 'backup_restore'] as $pageKey) {
        assertTrue(isset($routes['page'][$pageKey]), "Route page '{$pageKey}' must be registered in config/routes.php");
    }

    // Confirm backup actions are POST-only with CSRF
    foreach (['backup_db', 'backup_file', 'backup_restore_run'] as $actionKey) {
        assertTrue(isset($routes['action'][$actionKey]), "Action '{$actionKey}' must be registered");
        $r = $routes['action'][$actionKey];
        assertSame('POST', strtoupper((string) ($r['method'] ?? '')), "Action '{$actionKey}' must be POST-only");
        assertSame(true, (bool) ($r['csrf'] ?? false), "Action '{$actionKey}' must enforce CSRF");
        assertSame(['administrator'], $r['roles'] ?? [], "Action '{$actionKey}' must be administrator-only");
    }

    // Find valid user IDs per role from DB (create temporary row if a role is not yet seeded, e.g. pengadaan before migration 020)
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
        // Non-administrator roles must receive HTTP 403 for data_user, pengaturan, backup_restore
        foreach (['admin', 'kepegawaian', 'keuangan', 'pengadaan'] as $deniedRole) {
            foreach (['data_user', 'pengaturan', 'backup_restore'] as $restrictedPage) {
                $res = dispatchRouteAsRole($deniedRole, $roleIds[$deniedRole], ['page' => $restrictedPage]);
                assertSame(403, $res['status'], "Role '{$deniedRole}' must receive 403 for '{$restrictedPage}', got {$res['status']}");
            }
        }

        // kepegawaian & keuangan must receive 403 for data_pejabat
        foreach (['kepegawaian', 'keuangan'] as $deniedRole) {
            $res = dispatchRouteAsRole($deniedRole, $roleIds[$deniedRole], ['page' => 'data_pejabat']);
            assertSame(403, $res['status'], "Role '{$deniedRole}' must receive 403 for 'data_pejabat'");
        }

        // pengadaan MUST receive read-only HTTP 200 on data_pejabat, and HTTP 403 on POST mutations
        $pengPej = dispatchRouteAsRole('pengadaan', $roleIds['pengadaan'], ['page' => 'data_pejabat']);
        assertSame(200, $pengPej['status'], "Role 'pengadaan' must receive 200 for 'data_pejabat', stderr: {$pengPej['stderr']}");
        assertTrue(!str_contains($pengPej['body'], 'id="btn-add-pejabat"'), "Role 'pengadaan' must not see Add button on data_pejabat");
        assertTrue(!str_contains($pengPej['body'], 'action=pejabat_delete'), "Role 'pengadaan' must not see Delete form on data_pejabat");
        assertTrue(!str_contains($pengPej['body'], 'data-edit-pejabat'), "Role 'pengadaan' must not see Edit button on data_pejabat");
        foreach (['pejabat_store', 'pejabat_update', 'pejabat_delete'] as $mutAction) {
            $mutRes = dispatchRouteAsRole('pengadaan', $roleIds['pengadaan'], ['action' => $mutAction], 'POST');
            assertSame(403, $mutRes['status'], "Role 'pengadaan' must receive 403 for POST '{$mutAction}'");
        }

        // admin MUST be allowed (HTTP 200) on data_pejabat, dashboard, profil
        foreach (['data_pejabat', 'dashboard', 'profil'] as $adminPage) {
            $res = dispatchRouteAsRole('admin', $roleIds['admin'], ['page' => $adminPage]);
            assertSame(200, $res['status'], "Role 'admin' must receive 200 for '{$adminPage}', stderr: {$res['stderr']}");
        }

        // administrator MUST be allowed (HTTP 200) on ALL Task 3 pages
        foreach (['dashboard', 'profil', 'data_user', 'tambah_user', 'pengaturan', 'data_pejabat', 'backup_restore'] as $allPage) {
            $res = dispatchRouteAsRole('administrator', $roleIds['administrator'], ['page' => $allPage]);
            assertSame(200, $res['status'], "Role 'administrator' must receive 200 for '{$allPage}', stderr: {$res['stderr']}");
        }
    } finally {
        foreach ($tempUserIds as $tid) {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$tid]);
        }
    }

    // Verify GET on POST-only backup actions returns 405
    foreach (['backup_db', 'backup_file', 'backup_restore_run'] as $actionKey) {
        $resolved = Router::resolve($routes, ['action' => $actionKey], 'GET');
        assertSame(405, $resolved['status'], "GET on '{$actionKey}' must return 405");
    }
};

$tests['test_user_form_only_offers_four_active_roles'] = static function (): void {
    assertTrue(class_exists('UserController'), 'UserController class must exist');
    $controller = new UserController();

    foreach (['pic_admin', 'user', 'pic_keuangan', 'pic_ops', 'pic_sumberdaya', 'superadmin', ''] as $badRole) {
        $res = $controller->validateUserPayload([
            'username' => 'uji_role_' . bin2hex(random_bytes(3)),
            'nama_lengkap' => 'Uji Role Lama',
            'role' => $badRole,
            'password' => 'P@sswordKuat2026',
        ], true);
        assertSame(false, $res['ok'], "Role '{$badRole}' must be rejected server-side");
        assertTrue(!empty($res['errors']), "Errors array must be non-empty for rejected role '{$badRole}'");
    }

    foreach (['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'] as $goodRole) {
        $res = $controller->validateUserPayload([
            'username' => 'uji_valid_' . $goodRole,
            'nama_lengkap' => 'Uji Role Aktif',
            'role' => $goodRole,
            'password' => 'P@sswordKuat2026',
        ], true);
        assertSame(true, $res['ok'], "Active role '{$goodRole}' must be accepted");
    }

    // Verify user_form.php view never offers legacy roles in select options
    $formView = SARSIP_ROOT . '/views/admin/user_form.php';
    assertTrue(is_file($formView), 'views/admin/user_form.php must exist');
    $formHtml = (string) file_get_contents($formView);
    foreach (['pic_admin', 'pic_keuangan', 'pic_ops', 'pic_sumberdaya', 'value="user"'] as $legacyToken) {
        assertTrue(!str_contains($formHtml, $legacyToken), "user_form.php must not contain legacy role token '{$legacyToken}'");
    }

    // Password policy: min 8 non-whitespace chars, max 72 bytes (bcrypt limit)
    foreach ([
        '' => 'empty',
        '1234567' => '7 chars',
        '        ' => '8 spaces',
        '       a' => 'padded 1 char',
        str_repeat('x', 73) => '73 bytes',
    ] as $badPass => $label) {
        $pRes = $controller->validateUserPayload([
            'username' => 'uji_pwd_bad',
            'nama_lengkap' => 'Uji Password',
            'role' => 'admin',
            'password' => $badPass,
        ], true);
        assertSame(false, $pRes['ok'], "Password ({$label}) must be rejected");
    }

    foreach ([
        '12345678' => '8 chars',
        str_repeat('y', 72) => '72 bytes',
    ] as $okPass => $label) {
        $pRes = $controller->validateUserPayload([
            'username' => 'uji_pwd_ok',
            'nama_lengkap' => 'Uji Password',
            'role' => 'admin',
            'password' => $okPass,
        ], true);
        assertSame(true, $pRes['ok'], "Password ({$label}) must be accepted");
    }

    // UI attributes aligned with policy across user_form, users, and profil
    foreach (['user_form.php', 'users.php', 'profil.php'] as $viewName) {
        $vHtml = (string) file_get_contents(SARSIP_ROOT . '/views/admin/' . $viewName);
        assertTrue(str_contains($vHtml, 'minlength="8"'), "{$viewName} must set minlength=\"8\"");
        assertTrue(str_contains($vHtml, 'maxlength="72"'), "{$viewName} must set maxlength=\"72\"");
        assertTrue(!str_contains($vHtml, 'minlength="6"'), "{$viewName} must not leave minlength=\"6\"");
    }
};

$tests['test_backup_sql_separates_base_tables_and_views'] = static function (): void {
    assertTrue(class_exists('BackupService'), 'BackupService class must exist');
    $pdo = Database::pdo();
    $service = new BackupService($pdo);
    $sql = $service->generateSqlDump();

    assertTrue(str_contains($sql, 'SET FOREIGN_KEY_CHECKS=0;'), 'SQL dump must disable FK checks at start');
    assertTrue(str_contains($sql, 'SET FOREIGN_KEY_CHECKS=1;'), 'SQL dump must re-enable FK checks at end');
    assertTrue(str_contains($sql, 'INSERT INTO `users`'), 'SQL dump must emit INSERT INTO for real BASE TABLE users');
    assertTrue(str_contains($sql, 'INSERT INTO `app_settings`'), 'SQL dump must emit INSERT INTO for real BASE TABLE app_settings');

    $views = ['view_sk', 'view_surat_keluar', 'view_surat_masuk', 'view_surat_perintah', 'view_surat_pernyataan'];
    foreach ($views as $viewName) {
        assertTrue(
            str_contains($sql, 'CREATE OR REPLACE VIEW `' . $viewName . '`'),
            "SQL dump must emit CREATE OR REPLACE VIEW for `{$viewName}`"
        );
        assertTrue(
            !str_contains($sql, 'INSERT INTO `view_'),
            'SQL dump must NEVER emit INSERT INTO `view_*`'
        );
        assertTrue(
            !str_contains($sql, 'DROP TABLE IF EXISTS `' . $viewName . '`'),
            "SQL dump must NOT emit DROP TABLE for view `{$viewName}`"
        );
    }

    // Ensure restoreSql rejects non-SQL files cleanly
    $tmpBad = tempnam(sys_get_temp_dir(), 'bad_restore_');
    $tmpBadTxt = $tmpBad . '.txt';
    @rename($tmpBad, $tmpBadTxt);
    file_put_contents($tmpBadTxt, 'not a sql file');
    try {
        $badRes = $service->restoreSql($tmpBadTxt);
        assertSame(false, $badRes['ok'], 'restoreSql must reject non-.sql extension');
    } finally {
        @unlink($tmpBadTxt);
    }

    // Round-trip: restoreSql accepts valid dump containing <?php inside a quoted string literal
    // and restores session SQL_MODE & time_zone even when modified by the dump
    $origSession = $pdo->query('SELECT @@SESSION.sql_mode, @@SESSION.time_zone')->fetch(PDO::FETCH_NUM);
    $tmpTable = '__test_restore_rt_' . bin2hex(random_bytes(4));
    $phpPayload = '<?php echo "hello"; ?> <?= 123 ?>';
    $tmpGoodBase = tempnam(sys_get_temp_dir(), 'good_restore_');
    $tmpGoodSql = $tmpGoodBase . '.sql';
    @rename($tmpGoodBase, $tmpGoodSql);

    $roundTripDump = implode("\n", [
        '-- E-SAR (sarsip) SQL Backup',
        'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
        'SET time_zone = "+00:00";',
        "CREATE TABLE `{$tmpTable}` (`id` INT PRIMARY KEY, `body` VARCHAR(255) NOT NULL);",
        "INSERT INTO `{$tmpTable}` (`id`, `body`) VALUES (1, " . $pdo->quote($phpPayload) . ');',
        '',
    ]);
    file_put_contents($tmpGoodSql, $roundTripDump);
    try {
        $rtRes = $service->restoreSql($tmpGoodSql);
        assertSame(true, $rtRes['ok'], 'restoreSql must accept <?php inside quoted literal: ' . ($rtRes['message'] ?? ''));

        $storedBody = (string) $pdo->query("SELECT `body` FROM `{$tmpTable}` WHERE `id` = 1")->fetchColumn();
        assertSame($phpPayload, $storedBody, 'Round-tripped string containing <?php must match verbatim');

        $afterSession = $pdo->query('SELECT @@SESSION.sql_mode, @@SESSION.time_zone')->fetch(PDO::FETCH_NUM);
        assertSame((string) ($origSession[0] ?? ''), (string) ($afterSession[0] ?? ''), 'Session SQL_MODE must be restored in finally');
        assertSame((string) ($origSession[1] ?? ''), (string) ($afterSession[1] ?? ''), 'Session time_zone must be restored in finally');
    } finally {
        $pdo->exec("DROP TABLE IF EXISTS `{$tmpTable}`");
        @unlink($tmpGoodSql);
    }

    // Security: restoreSql rejects dangerous MySQL file-system primitives outside literals/comments
    // and must NOT execute earlier DDL in the same script
    $blockedTable = '__test_should_not_exist_' . bin2hex(random_bytes(4));
    $dangerousCases = [
        'INTO OUTFILE' => "CREATE TABLE `{$blockedTable}` (`id` INT);\nSELECT 'x' INTO OUTFILE '/tmp/evil.txt';",
        'INTO DUMPFILE' => "SELECT 'x' INTO DUMPFILE '/tmp/evil.bin';",
        'LOAD DATA' => "LOAD DATA INFILE '/etc/passwd' INTO TABLE `users`;",
        'LOAD_FILE()' => "INSERT INTO `{$blockedTable}` VALUES (LOAD_FILE('/etc/passwd'));",
        'conditional comment INTO OUTFILE' => "SELECT 1 /*!50000 INTO OUTFILE '/tmp/evil2.txt' */;",
    ];
    foreach ($dangerousCases as $label => $badSql) {
        $tmpDangerBase = tempnam(sys_get_temp_dir(), 'danger_restore_');
        $tmpDangerSql = $tmpDangerBase . '.sql';
        @rename($tmpDangerBase, $tmpDangerSql);
        file_put_contents($tmpDangerSql, $badSql);
        try {
            $dRes = $service->restoreSql($tmpDangerSql);
            assertSame(false, $dRes['ok'], "restoreSql must reject {$label}");
            assertSame(0, $dRes['statements'], "restoreSql must execute 0 statements when rejecting {$label}");
        } finally {
            @unlink($tmpDangerSql);
        }
    }
    $existsStmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($blockedTable));
    assertSame(false, $existsStmt->fetchColumn(), 'Earlier CREATE TABLE must NOT execute when a later statement contains INTO OUTFILE');
};

$tests['test_pengaturan_saves_satker_and_dipa_fields'] = static function (): void {
    assertTrue(class_exists('AppSettingModel'), 'AppSettingModel class must exist');
    assertTrue(class_exists('SettingController'), 'SettingController class must exist');

    $pdo = Database::pdo();
    $model = new AppSettingModel($pdo);
    $original = $model->get();

    $pejabatModel = class_exists('PejabatModel') ? new PejabatModel($pdo) : null;
    $activePejabat = $pejabatModel ? $pejabatModel->all(true) : [];
    $ppkId = !empty($activePejabat[0]['id_pejabat']) ? (int) $activePejabat[0]['id_pejabat'] : null;
    $bendaharaId = !empty($activePejabat[1]['id_pejabat']) ? (int) $activePejabat[1]['id_pejabat'] : $ppkId;

    $controller = new SettingController();
    $payload = [
        'kode_unit_pencipta' => 'SARKDI-T',
        'kota_instansi' => 'Kendari Uji',
        'kode_satker' => '614899',
        'tgl_dipa' => '2026-01-15',
        'nomor_dipa' => 'SP DIPA- 107.01.1.614899/2026',
        'id_pejabat_ppk' => $ppkId,
        'id_pejabat_bendahara' => $bendaharaId,
        'sptjm_kode_klas' => 'KU.007',
        'sptjm_start_urut' => 12,
    ];

    try {
        $res = $controller->saveSettings($payload, null);
        assertSame(true, $res['ok'], 'saveSettings must succeed: ' . ($res['message'] ?? ''));

        $after = $model->get();
        assertSame('SARKDI-T', $after['kode_unit_pencipta'], 'kode_unit_pencipta mismatch');
        assertSame('Kendari Uji', $after['kota_instansi'], 'kota_instansi mismatch');
        assertSame('614899', $after['kode_satker'], 'kode_satker mismatch');
        assertSame('2026-01-15', $after['tgl_dipa'], 'tgl_dipa mismatch');
        assertSame('SP DIPA- 107.01.1.614899/2026', $after['nomor_dipa'], 'nomor_dipa mismatch');
        assertSame($ppkId, $after['id_pejabat_ppk'] !== null ? (int) $after['id_pejabat_ppk'] : null, 'id_pejabat_ppk mismatch');
        assertSame($bendaharaId, $after['id_pejabat_bendahara'] !== null ? (int) $after['id_pejabat_bendahara'] : null, 'id_pejabat_bendahara mismatch');
        assertSame('KU.007', $after['sptjm_kode_klas'], 'sptjm_kode_klas mismatch');
        assertSame(12, (int) $after['sptjm_start_urut'], 'sptjm_start_urut mismatch');
    } finally {
        $model->update([
            'kode_unit_pencipta' => $original['kode_unit_pencipta'],
            'kota_instansi' => $original['kota_instansi'],
            'kode_satker' => $original['kode_satker'],
            'tgl_dipa' => $original['tgl_dipa'],
            'nomor_dipa' => $original['nomor_dipa'],
            'id_pejabat_ppk' => $original['id_pejabat_ppk'],
            'id_pejabat_bendahara' => $original['id_pejabat_bendahara'],
            'sptjm_kode_klas' => $original['sptjm_kode_klas'],
            'sptjm_start_urut' => $original['sptjm_start_urut'],
        ]);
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
