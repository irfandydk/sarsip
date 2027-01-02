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
    '/models/CutiModel.php',
    '/models/PejabatModel.php',
    '/models/MasterSbuModel.php',
    '/models/SppdModel.php',
    '/models/DokumenAcuanModel.php',
    '/services/BackupService.php',
    '/services/SbmParserService.php',
    '/controllers/FileViewController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

$tests = [];

// SEC-01: id_doc access must NOT bypass RBAC via visibility='public'
$tests['test_sec01_file_view_blocks_public_rbac_bypass'] = static function (): void {
    $doc = [
        'id_doc' => 999,
        'id_user' => 1,
        'kategori' => 'Surat Keluar',
        'visibility' => 'public',
        'file_hash' => 'aaaabbbbccccdddd1111222233334444',
        'signed_file_hash' => '',
    ];

    assertSame(false, FileViewController::authorizeDocument($doc, ['id_user' => 26, 'role' => 'keuangan'], null, false), 'keuangan must NOT access public Surat Keluar via id_doc');
    assertSame(false, FileViewController::authorizeDocument($doc, ['id_user' => 24, 'role' => 'kepegawaian'], null, false), 'kepegawaian must NOT access public Surat Keluar via id_doc');
    assertSame(true, FileViewController::authorizeDocument($doc, ['id_user' => 1, 'role' => 'admin'], null, false), 'admin must access archive doc');
    assertSame(true, FileViewController::authorizeDocument($doc, ['id_user' => 25, 'role' => 'administrator'], null, false), 'administrator must access archive doc');
    assertSame(true, FileViewController::authorizeDocument($doc, null, 'aaaabbbbccccdddd1111222233334444', false), 'valid QR hash must remain publicly accessible');

    $spDoc = array_merge($doc, ['kategori' => 'Surat Perintah']);
    assertSame(true, FileViewController::authorizeDocument($spDoc, ['id_user' => 26, 'role' => 'keuangan'], null, true), 'keuangan may access SPPD-linked Surat Perintah');
    assertSame(false, FileViewController::authorizeDocument($spDoc, ['id_user' => 26, 'role' => 'keuangan'], null, false), 'keuangan must NOT access unlinked public Surat Perintah');
};

// SEC-02: Direct uploads/, tests/, dotfiles & config files blocked
$tests['test_sec02_web_access_protections_and_cli_guards'] = static function (): void {
    $uploadsHt = (string) file_get_contents(SARSIP_ROOT . '/uploads/.htaccess');
    assertTrue(str_contains($uploadsHt, 'Require all denied'), 'uploads/.htaccess must block all direct access (Apache 2.4)');
    assertTrue(str_contains($uploadsHt, 'Deny from all'), 'uploads/.htaccess must block all direct access (Apache 2.2)');
    assertTrue(str_contains($uploadsHt, 'php_flag engine off'), 'uploads/.htaccess must disable PHP engine');

    $rootHt = (string) file_get_contents(SARSIP_ROOT . '/.htaccess');
    assertTrue(str_contains($rootHt, 'Options -Indexes'), 'root .htaccess must disable indexes');
    assertTrue(str_contains($rootHt, 'RewriteEngine On'), 'root .htaccess must enable rewrite rules');
    assertTrue(str_contains($rootHt, 'uploads'), 'root .htaccess must block uploads/');
    assertTrue(str_contains($rootHt, 'tests'), 'root .htaccess must block tests/');

    assertTrue(is_file(SARSIP_ROOT . '/router.php'), 'router.php must exist for dev server');
    $routerSrc = (string) file_get_contents(SARSIP_ROOT . '/router.php');
    assertTrue(str_contains($routerSrc, 'uploads') && str_contains($routerSrc, 'tests'), 'router.php must block uploads/ and tests/');

    $testFiles = array_merge(
        [SARSIP_ROOT . '/tests/bootstrap.php', SARSIP_ROOT . '/tests/run_all.php'],
        glob(SARSIP_ROOT . '/tests/test_*.php') ?: []
    );
    foreach ($testFiles as $tf) {
        $src = (string) file_get_contents($tf);
        assertTrue(str_contains($src, "PHP_SAPI !== 'cli'"), 'Missing CLI-only guard in ' . basename($tf));
    }

    $nginx = (string) file_get_contents(SARSIP_ROOT . '/nginx.conf.sample');
    assertTrue(str_contains($nginx, 'router'), 'nginx.conf.sample must block router.php');
    assertTrue(str_contains($nginx, 'Content-Security-Policy'), 'nginx.conf.sample must set CSP');
    assertTrue(str_contains($nginx, 'fastcgi_hide_header X-Powered-By'), 'nginx.conf.sample must hide X-Powered-By');
};

// SEC-03: AuthHelper session revalidation against DB (role demotion, password change, deletion)
$tests['test_sec03_session_revalidation_demotion_password_delete'] = static function (): void {
    $pdo = Database::pdo();
    $model = new UserModel($pdo);
    $uname = '__audit_sec03_' . bin2hex(random_bytes(4));
    $pass1 = 'AuditPass!2026';
    $pass2 = 'AuditPass!2027';
    $uid = 0;

    $origSession = $_SESSION ?? [];
    try {
        $uid = $model->create([
            'username' => $uname,
            'password' => $pass1,
            'nama_lengkap' => 'Audit User SEC03',
            'role' => 'administrator',
        ]);
        $row = $pdo->prepare('SELECT * FROM users WHERE id_user = ? LIMIT 1');
        $row->execute([$uid]);
        $userRow = $row->fetch();
        assertTrue(is_array($userRow), 'Created dummy user must exist');

        $_SESSION = [];
        AuthHelper::login($userRow);
        assertSame('administrator', AuthHelper::role(), 'Initial session role must be administrator');

        // 1. Demote role in DB -> AuthHelper must reflect immediately after cache clear
        $pdo->prepare("UPDATE users SET role = 'keuangan' WHERE id_user = ?")->execute([$uid]);
        AuthHelper::clearUserCache();
        assertSame('keuangan', AuthHelper::role(), 'Demoted user role must sync from DB');
        assertSame(false, AuthHelper::hasRole('administrator'), 'Demoted user must lose administrator role');

        // 2. Password change in DB -> old session invalidated
        $model->resetPassword($uid, $pass2);
        AuthHelper::clearUserCache();
        assertSame(null, AuthHelper::user(), 'Password change must invalidate existing session');
        assertSame(false, AuthHelper::isLoggedIn(), 'Session must be logged out after password change');

        // 3. Re-login then delete user -> session invalidated
        $row->execute([$uid]);
        $userRow2 = $row->fetch();
        AuthHelper::login($userRow2);
        assertSame(true, AuthHelper::isLoggedIn(), 'Re-login must succeed');
        $model->delete($uid);
        $uid = 0;
        AuthHelper::clearUserCache();
        assertSame(null, AuthHelper::user(), 'Deleted user session must be invalidated');
        assertSame(false, AuthHelper::isLoggedIn(), 'Deleted user must not remain logged in');
    } finally {
        if ($uid > 0) {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$uid]);
        }
        AuthHelper::clearUserCache();
        $_SESSION = $origSession;
    }
};

// SEC-04: CSV Formula Injection mitigation
$tests['test_sec04_csv_formula_sanitization'] = static function (): void {
    assertSame("'=CMD|' /C calc'!A0", SecurityHelper::sanitizeCsvCell("=CMD|' /C calc'!A0"), 'Prefix =');
    assertSame("'+1+1", SecurityHelper::sanitizeCsvCell('+1+1'), 'Prefix +');
    assertSame("'-2+3", SecurityHelper::sanitizeCsvCell('-2+3'), 'Prefix -');
    assertSame("'@SUM(1+1)", SecurityHelper::sanitizeCsvCell('@SUM(1+1)'), 'Prefix @');
    assertSame("'\t=1", SecurityHelper::sanitizeCsvCell("\t=1"), 'Prefix tab');
    assertSame("' =1+1", SecurityHelper::sanitizeCsvCell(' =1+1'), 'Leading space before =');
    assertSame('Budi Santoso', SecurityHelper::sanitizeCsvCell('Budi Santoso'), 'Normal text untouched');
    assertSame('199001012020121001', SecurityHelper::sanitizeCsvCell('199001012020121001'), 'NIP untouched');
    assertSame('', SecurityHelper::sanitizeCsvCell(''), 'Empty untouched');

    $pegCtrl = (string) file_get_contents(SARSIP_ROOT . '/controllers/PegawaiController.php');
    assertTrue(str_contains($pegCtrl, 'SecurityHelper::sanitizeCsvCell'), 'PegawaiController::export must sanitize CSV cells');
};

// SEC-05: Host header & X-Forwarded-Proto spoofing resistance
$tests['test_sec05_host_and_proto_poisoning_blocked'] = static function (): void {
    $origServer = $_SERVER;
    $origAppUrl = getenv('APP_URL');
    $origAllowed = getenv('ALLOWED_HOSTS');
    $origProxies = getenv('TRUSTED_PROXIES');

    try {
        // Case A: SERVER_NAME present, untrusted Host & X-Forwarded-Proto ignored
        putenv('APP_URL');
        putenv('ALLOWED_HOSTS');
        putenv('TRUSTED_PROXIES');
        $_SERVER['SCRIPT_NAME'] = '/sarsip/index.php';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['SERVER_PORT'] = '8081';
        $_SERVER['HTTP_HOST'] = 'evil-attacker.test';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTPS']);
        assertSame('http://localhost:8081/sarsip', AppUrlHelper::baseUrl(), 'Spoofed Host & X-Forwarded-Proto must be ignored');
        assertSame(false, AppUrlHelper::isHttps(), 'Untrusted X-Forwarded-Proto must return false');

        // Case B: TRUSTED_PROXIES explicitly trusts 127.0.0.1
        putenv('TRUSTED_PROXIES=127.0.0.1');
        assertSame(true, AppUrlHelper::isHttps(), 'Trusted proxy X-Forwarded-Proto https must be honored');

        // Case C: ALLOWED_HOSTS overrides HTTP_HOST
        putenv('TRUSTED_PROXIES');
        putenv('ALLOWED_HOSTS=intranet.sar.local,backup.sar.local');
        $_SERVER['HTTP_HOST'] = 'evil.example';
        assertSame('http://intranet.sar.local/sarsip', AppUrlHelper::baseUrl(), 'ALLOWED_HOSTS must reject unknown Host');

        // Case D: APP_URL takes highest priority
        putenv('APP_URL=https://resmi.sar.go.id/sarsip/');
        assertSame('https://resmi.sar.go.id/sarsip', AppUrlHelper::baseUrl(), 'APP_URL must be authoritative');
    } finally {
        $_SERVER = $origServer;
        $origAppUrl === false ? putenv('APP_URL') : putenv('APP_URL=' . $origAppUrl);
        $origAllowed === false ? putenv('ALLOWED_HOSTS') : putenv('ALLOWED_HOSTS=' . $origAllowed);
        $origProxies === false ? putenv('TRUSTED_PROXIES') : putenv('TRUSTED_PROXIES=' . $origProxies);
    }
};

// SEC-06: BackupService strict allowlist blocks SET GLOBAL, TRIGGER, EVENT, GRANT
$tests['test_sec06_backup_restore_strict_allowlist'] = static function (): void {
    $pdo = Database::pdo();
    $svc = new BackupService($pdo);

    $badStatements = [
        'SET GLOBAL general_log = 1;',
        'SET GLOBAL general_log_file = "/var/www/html/x.php";',
        '/*!50000 SET GLOBAL general_log = 1 */;',
        'CREATE TRIGGER `t1` AFTER INSERT ON `users` FOR EACH ROW SELECT 1;',
        'CREATE EVENT `e1` ON SCHEDULE EVERY 1 HOUR DO SELECT 1;',
        'GRANT ALL PRIVILEGES ON *.* TO \'x\'@\'%\';',
        'REVOKE ALL ON *.* FROM \'x\'@\'%\';',
        'FLUSH PRIVILEGES;',
    ];

    foreach ($badStatements as $sql) {
        $tmp = tempnam(sys_get_temp_dir(), 'audit_sec06_') . '.sql';
        file_put_contents($tmp, $sql);
        try {
            $res = $svc->restoreSql($tmp);
            assertSame(false, $res['ok'], "restoreSql must reject: {$sql}");
            assertSame(0, $res['statements'], "0 statements should execute for: {$sql}");
        } finally {
            @unlink($tmp);
        }
    }

    // Real dump statements must all pass validator
    $dump = $svc->generateSqlDump();
    $splitRef = new ReflectionMethod(BackupService::class, 'splitSqlStatements');
    $stmts = $splitRef->invoke(null, $dump);
    assertTrue(count($stmts) > 10, 'Real dump should contain >10 statements');
    $ref = new ReflectionMethod(BackupService::class, 'findDangerousSqlPrimitive');
    foreach ($stmts as $idx => $st) {
        $hit = $ref->invoke(null, $st);
        assertSame(null, $hit, "Valid dump statement #{$idx} must pass allowlist (got {$hit}): " . substr($st, 0, 80));
    }
};

// SEC-07: Cross-user profile photo IDOR blocked
$tests['test_sec07_profil_photo_idor_blocked'] = static function (): void {
    $pdo = Database::pdo();
    $kepegId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'kepegawaian' LIMIT 1")->fetchColumn() ?: 24);
    $keuUser = ['id_user' => 26, 'role' => 'keuangan'];
    $admUser = ['id_user' => 25, 'role' => 'administrator'];
    $selfUser = ['id_user' => $kepegId, 'role' => 'kepegawaian'];

    $rCross = FileViewController::authorizeAndResolve('profil', $kepegId, 'inline', null, $keuUser, $pdo);
    assertSame(403, $rCross['status'], 'keuangan must get 403 viewing kepegawaian profile photo');

    $rSelf = FileViewController::authorizeAndResolve('profil', $kepegId, 'inline', null, $selfUser, $pdo);
    assertTrue(in_array($rSelf['status'], [200, 404], true), 'self must be authorized (200 or 404 if no photo)');

    $rAdm = FileViewController::authorizeAndResolve('profil', $kepegId, 'inline', null, $admUser, $pdo);
    assertTrue(in_array($rAdm['status'], [200, 404], true), 'administrator must be authorized');
};

// SEC-08: CSP & X-Powered-By removal in index.php
$tests['test_sec08_security_headers_configured'] = static function (): void {
    $idx = (string) file_get_contents(SARSIP_ROOT . '/index.php');
    assertTrue(str_contains($idx, "header_remove('X-Powered-By')"), 'index.php must remove X-Powered-By');
    assertTrue(str_contains($idx, 'Content-Security-Policy'), 'index.php must send Content-Security-Policy');
    assertTrue(str_contains($idx, 'Permissions-Policy'), 'index.php must send Permissions-Policy');
};

// BUG-01: DataTablePro exports static getSelectedIds & clearSelection
$tests['test_bug01_datatable_pro_exports_get_selected_ids'] = static function (): void {
    $js = (string) file_get_contents(SARSIP_ROOT . '/assets/js/datatable_pro.js');
    assertTrue(str_contains($js, 'getSelectedIds: getSelectedIds'), 'DataTablePro must export getSelectedIds');
    assertTrue(str_contains($js, 'clearSelection: clearSelection'), 'DataTablePro must export clearSelection');
};

// BUG-02: ModalPicker strips w-full, avoids aria-hidden on select, handles invalid event
$tests['test_bug02_modal_picker_geometry_and_invalid_handler'] = static function (): void {
    $js = (string) file_get_contents(SARSIP_ROOT . '/assets/js/modal_picker.js');
    assertTrue(str_contains($js, "selectEl.classList.remove('w-full')"), 'ModalPicker must strip w-full from hidden select');
    assertTrue(str_contains($js, "selectEl.removeAttribute('aria-hidden')"), 'ModalPicker must not set aria-hidden on focusable/required select');
    assertTrue(str_contains($js, "selectEl.addEventListener('invalid'"), 'ModalPicker must intercept invalid event');
};

// BUG-03: master_sbu payload optimized (shared delete form, no per-row delete form)
$tests['test_bug03_master_sbu_payload_optimized'] = static function (): void {
    $view = (string) file_get_contents(SARSIP_ROOT . '/views/keuangan/master_sbu.php');
    assertTrue(str_contains($view, 'id="formSbuDelete"'), 'master_sbu must use shared delete form');
    assertTrue(str_contains($view, 'id="sbuDataStore"'), 'master_sbu must use unified JSON store');
    assertTrue(!str_contains($view, 'data-sbu-edit' . "\n"), 'master_sbu rows must not embed 18 data-* edit attributes');

    $pdo = Database::pdo();
    $sbuModel = new MasterSbuModel($pdo);
    $defaultTahun = SppdModel::currentYearWita();
    $sbuList = array_values(array_filter(
        $sbuModel->all(),
        static fn (array $r): bool => (int) ($r['tahun_anggaran'] ?? 0) === $defaultTahun
    ));
    $tahunList = $sbuModel->tahunList();
    $kelompokList = $sbuModel->kelompokList();
    $acuanList = (new DokumenAcuanModel($pdo))->listByModul(DokumenAcuanModel::MODUL_MASTER_SBU);
    $provinceList = SbmParserService::provinceList();
    $countKota = 0; $countUangSaku = 0; $countReferensi = 0; $countAktif = 0;
    foreach ($sbuList as $r) {
        $tp = (string) ($r['tipe_tarif'] ?? '');
        if ($tp === MasterSbuModel::TIPE_JALDIS_KOTA) $countKota++;
        elseif ($tp === MasterSbuModel::TIPE_UANG_SAKU) $countUangSaku++;
        elseif ($tp === MasterSbuModel::TIPE_REFERENSI_JALDIS) $countReferensi++;
        if ((int) ($r['is_active'] ?? 0) === 1) $countAktif++;
    }
    ob_start();
    require SARSIP_ROOT . '/views/keuangan/master_sbu.php';
    $html = (string) ob_get_clean();
    $len = strlen($html);
    assertTrue($len < 1800000, "master_sbu HTML must be < 1.8 MB (got {$len} bytes)");
    assertSame(1, substr_count($html, 'action="' . SecurityHelper::e(AppUrlHelper::url('?action=sbu_delete')) . '"'), 'master_sbu HTML must render exactly 1 shared delete form');
    echo "  [INFO] master_sbu rendered HTML size: " . number_format($len) . " bytes\n";
};

// BUG-04: Router allows HEAD on GET routes, rejects HEAD on POST-only routes
$tests['test_bug04_router_allows_head_for_get_routes'] = static function (): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';
    assertSame(200, Router::resolve($routes, [], 'HEAD')['status'], 'HEAD / must return 200');
    assertSame(405, Router::resolve($routes, ['action' => 'cek_login'], 'HEAD')['status'], 'HEAD on POST-only cek_login must return 405');
};

// BUG-05: CutiModel blocks overlapping leave dates on create & update
$tests['test_bug05_cuti_rejects_overlapping_dates'] = static function (): void {
    $pdo = Database::pdo();
    $cutiModel = new CutiModel($pdo);
    $idPeg = (int) $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn();
    $idJenis = (int) $pdo->query('SELECT id_jenis FROM cuti_jenis ORDER BY id_jenis ASC LIMIT 1')->fetchColumn();
    $id1 = 0; $id2 = 0;
    try {
        $id1 = $cutiModel->create([
            'id_pegawai' => $idPeg,
            'id_jenis' => $idJenis,
            'tgl_mulai' => '2031-03-03',
            'tgl_selesai' => '2031-03-05',
            'alasan' => 'Uji Audit 1',
            'nomor_surat' => 'AUDIT-OV-1',
            'nomor_manual' => '1',
        ]);
        $threwCreate = false;
        try {
            $cutiModel->create([
                'id_pegawai' => $idPeg,
                'id_jenis' => $idJenis,
                'tgl_mulai' => '2031-03-04',
                'tgl_selesai' => '2031-03-06',
                'alasan' => 'Uji Audit Overlap',
                'nomor_surat' => 'AUDIT-OV-2',
                'nomor_manual' => '1',
            ]);
        } catch (InvalidArgumentException) {
            $threwCreate = true;
        }
        assertTrue($threwCreate, 'CutiModel::create must reject overlapping dates');

        $id2 = $cutiModel->create([
            'id_pegawai' => $idPeg,
            'id_jenis' => $idJenis,
            'tgl_mulai' => '2031-03-10',
            'tgl_selesai' => '2031-03-12',
            'alasan' => 'Uji Audit 2',
            'nomor_surat' => 'AUDIT-OV-3',
            'nomor_manual' => '1',
        ]);
        $threwUpdate = false;
        try {
            $cutiModel->update($id2, [
                'tgl_mulai' => '2031-03-05',
                'tgl_selesai' => '2031-03-07',
            ]);
        } catch (InvalidArgumentException) {
            $threwUpdate = true;
        }
        assertTrue($threwUpdate, 'CutiModel::update must reject overlapping dates');
    } finally {
        if ($id2 > 0) $cutiModel->delete($id2);
        if ($id1 > 0) $cutiModel->delete($id1);
    }
};

// BUG-06: PejabatModel rejects duplicate id_pegawai
$tests['test_bug06_pejabat_rejects_duplicate_pegawai'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PejabatModel($pdo);
    $existingPid = (int) $pdo->query('SELECT id_pegawai FROM pejabat WHERE id_pegawai IS NOT NULL LIMIT 1')->fetchColumn();
    assertTrue($existingPid > 0, 'Expected at least 1 pejabat linked to pegawai');

    $threwCreate = false;
    try {
        $model->create(['id_pegawai' => $existingPid]);
    } catch (InvalidArgumentException) {
        $threwCreate = true;
    }
    assertTrue($threwCreate, 'PejabatModel::create must reject duplicate id_pegawai');

    $tempId = $model->create([
        'nama_lengkap' => 'Pejabat Sementara Audit',
        'jabatan' => 'Jabatan Sementara',
        'is_active' => 'no',
    ]);
    try {
        $threwUpdate = false;
        try {
            $model->update($tempId, ['id_pegawai' => $existingPid]);
        } catch (InvalidArgumentException) {
            $threwUpdate = true;
        }
        assertTrue($threwUpdate, 'PejabatModel::update must reject duplicate id_pegawai');
    } finally {
        $model->delete($tempId);
    }
};

// BUG-07: Unified global data-confirm & data-dialog-close in app.js
$tests['test_bug07_global_dialog_close_and_confirm_unified'] = static function (): void {
    $appJs = (string) file_get_contents(SARSIP_ROOT . '/assets/js/app.js');
    assertTrue(str_contains($appJs, "closest('[data-dialog-close]')"), 'app.js must delegate [data-dialog-close]');
    assertTrue(str_contains($appJs, 'data-confirm-text') && str_contains($appJs, 'data-confirm-btn'), 'app.js must handle both confirm conventions');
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
