<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

// Load Task 2 classes when present (in RED state, tests will fail cleanly)
foreach ([
    '/core/Router.php',
    '/helpers/CsrfHelper.php',
    '/helpers/AuthHelper.php',
    '/models/UserModel.php',
    '/models/AppSettingModel.php',
    '/controllers/AuthController.php',
    '/controllers/FileViewController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

$tests = [];

$tests['test_md5_auto_rehash'] = static function (): void {
    assertTrue(class_exists('UserModel'), 'UserModel class must exist');

    $pdo = Database::pdo();
    $model = new UserModel($pdo);
    $username = '__test_md5_user_' . bin2hex(random_bytes(4));
    $plain = 'rahasia123';
    $md5Hash = md5($plain);
    $userId = 0;

    try {
        $ins = $pdo->prepare(
            "INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, 'admin')"
        );
        $ins->execute([$username, $md5Hash, 'Dummy MD5 User']);
        $userId = (int) $pdo->lastInsertId();

        // Wrong password must fail and NOT rehash
        assertSame(null, $model->verifyAndRehash($username, 'salah_password'), 'Wrong password must return null');
        $stmt = $pdo->prepare('SELECT password FROM users WHERE id_user = ?');
        $stmt->execute([$userId]);
        assertSame($md5Hash, (string) $stmt->fetchColumn(), 'Hash must stay MD5 after failed login');

        // Correct password must succeed and auto-rehash to bcrypt ($2y$)
        $user = $model->verifyAndRehash($username, $plain);
        assertTrue(is_array($user), 'verifyAndRehash must return user array on valid MD5 login');
        assertSame($username, $user['username'] ?? '', 'Returned username mismatch');
        assertTrue(!array_key_exists('password', $user), 'Returned user array must not leak password hash');

        $stmt->execute([$userId]);
        $newHash = (string) $stmt->fetchColumn();
        assertTrue(str_starts_with($newHash, '$2y$'), 'Rehashed password must start with $2y$, got: ' . substr($newHash, 0, 8));
        assertTrue(password_verify($plain, $newHash), 'Rehashed password must pass password_verify()');

        // Subsequent login with bcrypt hash must still succeed
        $user2 = $model->verifyAndRehash($username, $plain);
        assertTrue(is_array($user2), 'Second login after rehash must succeed');
    } finally {
        if ($userId > 0) {
            $del = $pdo->prepare('DELETE FROM users WHERE id_user = ?');
            $del->execute([$userId]);
        }
    }
};

$tests['test_login_throttle_5_failures'] = static function (): void {
    assertTrue(class_exists('AuthHelper'), 'AuthHelper class must exist');
    assertTrue(class_exists('AuthController'), 'AuthController class must exist');

    $_SESSION = [];
    $key = AuthHelper::throttleKey('__throttle_user__', '127.0.0.1');

    for ($i = 1; $i <= 4; $i++) {
        $count = AuthHelper::recordLoginFailure($key);
        assertSame($i, $count, "Failure #{$i} count mismatch");
        assertSame(false, AuthHelper::isLoginThrottled($key), "Must not throttle after {$i} failures");
    }

    $count5 = AuthHelper::recordLoginFailure($key);
    assertSame(5, $count5, 'Failure #5 count mismatch');
    assertSame(true, AuthHelper::isLoginThrottled($key), 'Must throttle after 5 consecutive failures');
    assertTrue(AuthHelper::throttleRetryAfter($key) > 0, 'Retry-after seconds must be > 0 when throttled');

    // Verify server-side store file exists with 0600 permissions and survives $_SESSION reset
    $storePath = AuthHelper::throttleStorePath();
    assertTrue(is_file($storePath), 'Server-side throttle store file must exist');
    clearstatcache(true, $storePath);
    $perms = fileperms($storePath) & 0777;
    assertSame(0600, $perms, 'Throttle store file mode must be 0600, got: ' . decoct($perms));

    $_SESSION = [];
    assertSame(true, AuthHelper::isLoginThrottled($key), 'Resetting $_SESSION must NOT bypass 5-failure lockout');
    assertTrue(AuthHelper::throttleRetryAfter($key) > 0, 'Retry-after must stay > 0 after $_SESSION reset');

    // Verify controller attemptLogin returns HTTP 429 & throttle message even with empty session
    $controller = new AuthController();
    $res = $controller->attemptLogin('__throttle_user__', 'wrongpass', '127.0.0.1');
    assertSame(429, $res['status'], 'Throttled login attempt must return status 429');
    assertTrue(
        stripos($res['message'], 'terlalu banyak') !== false || stripos($res['message'], 'tunggu') !== false,
        'Throttle message should explain lockout, got: ' . $res['message']
    );

    // Clearing throttle resets lockout in both session and server-side store
    AuthHelper::clearLoginFailures($key);
    assertSame(false, AuthHelper::isLoginThrottled($key), 'Must clear throttle after clearLoginFailures()');
};

$tests['test_router_rejects_unlisted_page_and_lfi'] = static function (): void {
    assertTrue(class_exists('Router'), 'Router class must exist');
    $routesFile = SARSIP_ROOT . '/config/routes.php';
    assertTrue(is_file($routesFile), 'config/routes.php must exist');
    $routes = require $routesFile;
    assertTrue(is_array($routes), 'config/routes.php must return array');

    // LFI attempts
    $lfi1 = Router::resolve($routes, ['page' => '../../config/database'], 'GET');
    assertSame(404, $lfi1['status'], 'LFI page must return 404');
    assertSame(null, $lfi1['route'], 'LFI route must be null');

    $lfi2 = Router::resolve($routes, ['action' => '../helpers/AuthHelper'], 'GET');
    assertSame(404, $lfi2['status'], 'LFI action must return 404');

    // Unknown page
    $unknown = Router::resolve($routes, ['page' => 'unknown_xyz'], 'GET');
    assertSame(404, $unknown['status'], 'Unknown page must return 404');

    // Valid public routes
    $landing = Router::resolve($routes, [], 'GET');
    assertSame(200, $landing['status'], 'Default route (landing) must return 200');
    assertSame('AuthController', $landing['route']['controller'] ?? '', 'Landing controller mismatch');

    $fileView = Router::resolve($routes, ['action' => 'file_view'], 'GET');
    assertSame(200, $fileView['status'], 'file_view action must return 200');

    // Method mismatch (GET on POST-only cek_login)
    $methodErr = Router::resolve($routes, ['action' => 'cek_login'], 'GET');
    assertSame(405, $methodErr['status'], 'GET on POST-only cek_login must return 405');

    // Array query parameters must return 404 (never silently fall back to landing)
    assertSame(404, Router::resolve($routes, ['page' => ['dashboard']], 'GET')['status'], 'Array page[] must return 404');
    assertSame(404, Router::resolve($routes, ['action' => ['logout']], 'GET')['status'], 'Array action[] must return 404');
    assertSame(404, Router::resolve($routes, ['api' => ['search']], 'GET')['status'], 'Array api[] must return 404');

    // Optional paired extension->MIME guard in UploadHelper
    require_once SARSIP_ROOT . '/helpers/UploadHelper.php';
    UploadHelper::assertExtMimePair('pdf', 'application/pdf', ['pdf' => ['application/pdf'], 'png' => ['image/png']]);
    $pairRejected = false;
    try {
        UploadHelper::assertExtMimePair('pdf', 'image/png', ['pdf' => ['application/pdf'], 'png' => ['image/png']]);
    } catch (RuntimeException) {
        $pairRejected = true;
    }
    assertTrue($pairRejected, 'UploadHelper::assertExtMimePair must reject mismatched ext/MIME');
};

$tests['test_csrf_rejects_missing_or_wrong_token'] = static function (): void {
    assertTrue(class_exists('CsrfHelper'), 'CsrfHelper class must exist');
    $_SESSION = [];

    $tok = CsrfHelper::token();
    assertTrue(strlen($tok) === 64 && ctype_xdigit($tok), 'CSRF token must be 64 hex chars');
    assertSame(false, CsrfHelper::validate(''), 'Empty CSRF token must be rejected');
    assertSame(false, CsrfHelper::validate(null), 'Null CSRF token must be rejected');
    assertSame(false, CsrfHelper::validate('wrong'), 'Wrong CSRF token must be rejected');
    assertSame(true, CsrfHelper::validate($tok), 'Valid CSRF token must be accepted');

    $field = CsrfHelper::field();
    assertTrue(str_contains($field, 'name="_csrf"') && str_contains($field, $tok), 'CsrfHelper::field() must render hidden _csrf input');
};

$tests['test_file_view_blocks_traversal_and_private'] = static function (): void {
    assertTrue(class_exists('FileViewController'), 'FileViewController class must exist');

    // Traversal attempts must return null
    assertSame(null, FileViewController::resolveSafePath('doc_asli', '../../config/database.php'), 'Relative traversal must be blocked');
    assertSame(null, FileViewController::resolveSafePath('doc_asli', '../.htaccess'), 'Parent dir traversal must be blocked');
    assertSame(null, FileViewController::resolveSafePath('doc_asli', 'sub/file.pdf'), 'Subpath separator must be blocked');
    assertSame(null, FileViewController::resolveSafePath('unknown_scope', 'test.pdf'), 'Unknown scope must be blocked');
    assertSame(null, FileViewController::resolveSafePath('doc_asli', 'evil.php'), 'PHP file extension must be blocked');

    // Create temporary dummy PDF inside uploads/doc_asli and DB row in documents
    $pdo = Database::pdo();
    $dummyName = '__test_fv_' . bin2hex(random_bytes(4)) . '.pdf';
    $dummyPath = UPLOADS_DIR . '/doc_asli/' . $dummyName;
    $qrHash = bin2hex(random_bytes(16));
    $docId = 0;

    try {
        file_put_contents($dummyPath, "%PDF-1.4\n%test\n");
        assertTrue(is_string(FileViewController::resolveSafePath('doc_asli', $dummyName)), 'Valid PDF inside doc_asli must resolve');

        $ins = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, visibility, file_path, file_hash)
             VALUES (1, 'Dokumen Rahasia Admin', 'TEST-001', CURDATE(), 'SK', 'private', ?, ?)"
        );
        $ins->execute([$dummyName, $qrHash]);
        $docId = (int) $pdo->lastInsertId();

        // Role keuangan must be blocked (403) from private doc owned by admin (id_user=1)
        $keuanganUser = ['id_user' => 26, 'role' => 'keuangan'];
        $resKeu = FileViewController::authorizeAndResolve('doc', $docId, 'asli', null, $keuanganUser, $pdo);
        assertSame(403, $resKeu['status'], 'Role keuangan must get 403 for private admin doc');

        // Unauthenticated without hash must be blocked (403)
        $resAnon = FileViewController::authorizeAndResolve('doc', $docId, 'asli', null, null, $pdo);
        assertSame(403, $resAnon['status'], 'Anonymous user without hash must get 403');

        // Admin can access
        $adminUser = ['id_user' => 1, 'role' => 'admin'];
        $resAdmin = FileViewController::authorizeAndResolve('doc', $docId, 'asli', null, $adminUser, $pdo);
        assertSame(200, $resAdmin['status'], 'Admin must access own private doc');

        // Wrong QR hash must be rejected (403 or 404)
        $resBadHash = FileViewController::authorizeAndResolve('doc', 0, 'inline', 'wronghash000', null, $pdo);
        assertTrue(in_array($resBadHash['status'], [403, 404], true), 'Wrong QR hash must be rejected');

        // Dokumen private tidak boleh diakses lewat QR publik
        $resPrivateHash = FileViewController::authorizeAndResolve('doc', 0, 'inline', $qrHash, null, $pdo);
        assertSame(403, $resPrivateHash['status'], 'Private document must be blocked via public QR hash');

        // Dokumen public dengan QR hash valid & TTD QR aktif tetap dapat dipratinjau
        $pdo->prepare("UPDATE documents SET visibility = 'public', signed_file_hash = file_hash WHERE id_doc = ?")->execute([$docId]);
        $resValidHash = FileViewController::authorizeAndResolve('doc', 0, 'inline', $qrHash, null, $pdo);
        assertSame(200, $resValidHash['status'], 'Valid QR hash must allow public PDF preview');
        assertSame($dummyName, basename((string) $resValidHash['path']), 'Resolved PDF filename mismatch');

        // Role keuangan must be blocked from cuti files
        $cutiId = (int) ($pdo->query('SELECT id_cuti FROM cuti_permohonan WHERE file_bukti IS NOT NULL LIMIT 1')->fetchColumn() ?: 0);
        if ($cutiId > 0) {
            $resCutiKeu = FileViewController::authorizeAndResolve('cuti', $cutiId, 'inline', null, $keuanganUser, $pdo);
            assertSame(403, $resCutiKeu['status'], 'Role keuangan must get 403 for cuti files');
        }
    } finally {
        if ($docId > 0) {
            $del = $pdo->prepare('DELETE FROM documents WHERE id_doc = ?');
            $del->execute([$docId]);
        }
        if (is_file($dummyPath)) {
            @unlink($dummyPath);
        }
    }
};

$tests['test_no_native_alert_confirm_in_new_js'] = static function (): void {
    $files = [
        SARSIP_ROOT . '/assets/js/app.js',
        SARSIP_ROOT . '/assets/js/datatable_pro.js',
    ];
    foreach ($files as $file) {
        assertTrue(is_file($file), 'JS file must exist: ' . $file);
        $content = (string) file_get_contents($file);
        assertTrue(!preg_match('/\bwindow\.alert\s*\(/', $content), 'Forbidden window.alert( in ' . basename($file));
        assertTrue(!preg_match('/\bwindow\.confirm\s*\(/', $content), 'Forbidden window.confirm( in ' . basename($file));
        assertTrue(!preg_match('/\bwindow\.prompt\s*\(/', $content), 'Forbidden window.prompt( in ' . basename($file));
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
