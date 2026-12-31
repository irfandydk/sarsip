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
    '/models/AppSettingModel.php',
    '/models/DocumentCanvasModel.php',
    '/services/DocumentCanvasService.php',
    '/services/WordExportService.php',
    '/controllers/DocCanvasApiController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Dispatch an HTTP route via isolated PHP subprocess.
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchCanvasSubprocess(
    ?string $role,
    int $userId,
    array $get,
    string $method = 'POST',
    array $post = [],
    bool $includeCsrf = true,
    ?string $jsonBody = null,
    bool $registerHandler = false
): array {
    $marker = '__ESAR_TASK7_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));
    if (strtoupper($method) === 'POST' && $includeCsrf && $jsonBody === null && !array_key_exists('_csrf', $post)) {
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
        'jsonBody' => $jsonBody,
        'method' => strtoupper($method),
        'marker' => $marker,
        'registerHandler' => $registerHandler,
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
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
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
    echo "\n" . $cfg['marker'] . ($code === false ? 200 : $code);
});

if (!empty($cfg['registerHandler'])) {
    if (!class_exists('DocumentCanvasService')) {
        require_once SARSIP_ROOT . '/services/DocumentCanvasService.php';
    }
    DocumentCanvasService::registerHandler('sppd_sptjm', static function (int $rid, int $sid, array $settings): array {
        return [
            'title' => 'SPTJM Uji Subprocess',
            'back_url' => '?page=dashboard',
            'meta' => ['nomor_dokumen' => 'KU.006/1/IX/SARKDI-2026', 'filename' => 'SPTJM_TEST'],
            'fields' => ['nomor_dokumen' => 'KU.006/1/IX/SARKDI-2026', 'uraian' => 'Uraian subprocess test'],
        ];
    });
    DocumentCanvasService::registerHandler('cuti', static function (int $rid, int $sid, array $settings): array {
        return [
            'title' => 'Cuti Uji Subprocess',
            'back_url' => '?page=dashboard',
            'meta' => ['nomor_dokumen' => 'SIC.001/TEST', 'filename' => 'CUTI_TEST'],
            'fields' => ['nomor_dokumen' => 'SIC.001/TEST', 'alasan' => 'Alasan subprocess test'],
        ];
    });
}

ob_start();
try {
    Router::dispatch();
} finally {
    $out = (string) ob_get_clean();
    echo $out;
}
PHP;

    $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($runner) . ' ' . escapeshellarg($payload);
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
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
    $body = $stdout;
    if ($pos !== false) {
        $status = (int) trim(substr($stdout, $pos + strlen($marker)));
        $body = substr($stdout, 0, $pos);
    }

    return ['status' => $status, 'body' => $body, 'stderr' => $stderr];
}

/**
 * Send a real HTTP request to an ephemeral php -S server running a test router
 * so php://input (application/json), headers, and GET/POST routing execute end-to-end.
 *
 * @param array<string, mixed> $opts
 * @return array{status: int, headers: array<int, string>, body: string}
 */
function httpRequestBuiltInServer(string $method, string $queryString, array $opts = []): array
{
    $routerPath = sys_get_temp_dir() . '/esar_task7_router_' . bin2hex(random_bytes(5)) . '.php';
    $rootExport = var_export(SARSIP_ROOT, true);
    $routerCode = <<<PHP
<?php
declare(strict_types=1);
define('SARSIP_ROOT', {$rootExport});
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
require_once SARSIP_ROOT . '/models/AppSettingModel.php';
require_once SARSIP_ROOT . '/models/DocumentCanvasModel.php';
require_once SARSIP_ROOT . '/services/DocumentCanvasService.php';
require_once SARSIP_ROOT . '/services/WordExportService.php';
require_once SARSIP_ROOT . '/controllers/DocCanvasApiController.php';

\$csrf = (string) (\$_SERVER['HTTP_X_TEST_CSRF'] ?? '');
\$role = (string) (\$_SERVER['HTTP_X_TEST_ROLE'] ?? '');
\$uid = (int) (\$_SERVER['HTTP_X_TEST_UID'] ?? 1);
\$_SESSION = ['_csrf_token' => \$csrf];
if (\$role !== '') {
    \$uidResolved = \$uid;
    \$chkRole = Database::pdo()->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
    \$chkRole->execute([\$uidResolved]);
    if ((string) (\$chkRole->fetchColumn() ?: '') !== \$role) {
        \$findRole = Database::pdo()->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
        \$findRole->execute([\$role]);
        \$uidResolved = (int) (\$findRole->fetchColumn() ?: \$uidResolved);
    }
    \$_SESSION['auth_user'] = [
        'id_user' => \$uidResolved,
        'username' => 'test_' . \$role,
        'nama_lengkap' => 'Test ' . \$role,
        'role' => \$role,
    ];
}
if ((\$_SERVER['HTTP_X_TEST_REGISTER_HANDLER'] ?? '') === '1') {
    DocumentCanvasService::registerHandler('sppd_sptjm', static function (int \$rid, int \$sid, array \$settings): array {
        return [
            'title' => 'SPTJM Uji HTTP',
            'back_url' => '?page=dashboard',
            'meta' => ['nomor_dokumen' => 'KU.006/1/IX/SARKDI-2026', 'filename' => 'SPTJM_TEST'],
            'fields' => ['nomor_dokumen' => 'KU.006/1/IX/SARKDI-2026', 'uraian' => 'Uraian HTTP test'],
        ];
    });
    DocumentCanvasService::registerHandler('cuti', static function (int \$rid, int \$sid, array \$settings): array {
        return [
            'title' => 'Cuti Uji HTTP',
            'back_url' => '?page=dashboard',
            'meta' => ['nomor_dokumen' => 'SIC.001/TEST', 'filename' => 'CUTI_TEST'],
            'fields' => ['nomor_dokumen' => 'SIC.001/TEST', 'alasan' => 'Alasan HTTP test'],
        ];
    });
}
Router::dispatch();
PHP;

    file_put_contents($routerPath, $routerCode);
    $sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if ($sock === false) {
        @unlink($routerPath);
        throw new RuntimeException('Cannot allocate local port: ' . $errstr);
    }
    $addr = stream_socket_get_name($sock, false);
    fclose($sock);
    $port = (int) substr((string) $addr, (int) strrpos((string) $addr, ':') + 1);

    $cmd = [PHP_BINARY, '-S', "127.0.0.1:{$port}", $routerPath];
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, SARSIP_ROOT);
    if (!is_resource($proc)) {
        @unlink($routerPath);
        throw new RuntimeException('Failed to start built-in PHP server');
    }

    try {
        // Wait for server socket to listen
        $ready = false;
        for ($i = 0; $i < 40; $i++) {
            $conn = @fsockopen('127.0.0.1', $port, $eNo, $eStr, 0.1);
            if (is_resource($conn)) {
                fclose($conn);
                $ready = true;
                break;
            }
            usleep(50000);
        }
        if (!$ready) {
            throw new RuntimeException('Built-in PHP server did not become ready');
        }

        $csrf = (string) ($opts['csrf'] ?? bin2hex(random_bytes(32)));
        $headers = [
            'Accept: ' . ($opts['accept'] ?? 'application/json'),
            'X-Requested-With: XMLHttpRequest',
            'X-Test-Csrf: ' . $csrf,
        ];
        if (!empty($opts['role'])) {
            $headers[] = 'X-Test-Role: ' . $opts['role'];
            $headers[] = 'X-Test-Uid: ' . (int) ($opts['userId'] ?? 1);
        }
        if (!empty($opts['includeCsrf'])) {
            $headers[] = 'X-CSRF-Token: ' . $csrf;
        }
        if (!empty($opts['registerHandler'])) {
            $headers[] = 'X-Test-Register-Handler: 1';
        }
        if (isset($opts['contentType'])) {
            $headers[] = 'Content-Type: ' . $opts['contentType'];
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => (string) ($opts['body'] ?? ''),
                'ignore_errors' => true,
                'timeout' => 5,
            ],
        ]);

        $url = "http://127.0.0.1:{$port}/index.php?" . ltrim($queryString, '?');
        $body = (string) @file_get_contents($url, false, $ctx);
        $respHeaders = function_exists('http_get_last_response_headers')
            ? (http_get_last_response_headers() ?: [])
            : [];
        $status = 0;
        if (isset($respHeaders[0]) && preg_match('/\s(\d{3})\b/', $respHeaders[0], $m) === 1) {
            $status = (int) $m[1];
        }

        return ['status' => $status, 'headers' => $respHeaders, 'body' => $body];
    } finally {
        proc_terminate($proc);
        foreach ($pipes as $p) {
            if (is_resource($p)) {
                fclose($p);
            }
        }
        proc_close($proc);
        @unlink($routerPath);
    }
}

$tests = [];

$tests['test_doc_style_helper_strips_xss_and_invalid_css'] = static function (): void {
    assertTrue(class_exists('DocStyleHelper'), 'DocStyleHelper class must exist');

    $dirtyOverrides = DocStyleHelper::sanitizeTextOverrides([
        'text' => "<script>alert(1)</script>Halo",
        'catatan' => "<b>Tebal</b><img src=x onerror=alert(1)>Dunia\x00\x07\r\nBaris 2",
        'bad key;drop' => 'harus dibuang',
        'ok_field' => 'Nilai valid',
    ]);

    assertSame('Halo', $dirtyOverrides['text'] ?? null, 'Script tags and payload must be stripped');
    assertTrue(stripos($dirtyOverrides['catatan'] ?? '', '<script') === false, 'No script tag allowed');
    assertTrue(stripos($dirtyOverrides['catatan'] ?? '', '<img') === false, 'No img tag allowed');
    assertTrue(stripos($dirtyOverrides['catatan'] ?? '', '<b>') === false, 'No HTML tags allowed');
    assertTrue(str_contains($dirtyOverrides['catatan'] ?? '', "TebalDunia\nBaris 2"), 'Plain text and newline must be preserved without control chars');
    assertTrue(!array_key_exists('bad key;drop', $dirtyOverrides), 'Invalid field key must be rejected');
    assertSame('Nilai valid', $dirtyOverrides['ok_field'] ?? null, 'Valid field key must pass');

    $dirtyStyles = DocStyleHelper::sanitizeStyles([
        'global' => [
            'fontFamily' => 'Comic;background:url(javascript:alert(1))',
            'fontSize' => 99,
            'lineHeight' => 9.9,
            'align' => 'blink',
        ],
        'elements' => [
            'judul' => [
                'fontFamily' => 'Times New Roman',
                'fontSize' => 3,
                'bold' => 1,
                'italic' => true,
                'underline' => 'yes',
                'align' => 'justify',
                'lineHeight' => 1.5,
            ],
            'bad key!' => [
                'fontFamily' => 'Arial',
            ],
        ],
    ]);

    $g = $dirtyStyles['global'] ?? [];
    assertTrue(!isset($g['fontFamily']) || $g['fontFamily'] === 'Arial', 'Invalid CSS fontFamily must be rejected/fallback to Arial');
    assertSame(24.0, (float) ($g['fontSizePt'] ?? 0), 'fontSize 99 must be clamped to 24');
    assertTrue(!isset($g['lineHeight']), 'Invalid lineHeight must be rejected');
    assertTrue(!isset($g['align']), 'Invalid align must be rejected');

    $el = $dirtyStyles['elements']['judul'] ?? [];
    assertSame('Times New Roman', $el['fontFamily'] ?? null, 'Allowed fontFamily must pass');
    assertSame(7.0, (float) ($el['fontSizePt'] ?? 0), 'fontSize 3 must be clamped to 7');
    assertSame(true, $el['bold'] ?? null, 'bold must be coerced to bool true');
    assertSame(true, $el['italic'] ?? null, 'italic must be bool true');
    assertSame(true, $el['underline'] ?? null, 'underline must be coerced to bool true');
    assertSame('justify', $el['align'] ?? null, 'Allowed align must pass');
    assertSame(1.5, (float) ($el['lineHeight'] ?? 0), 'Allowed lineHeight must pass');
    assertTrue(!isset($dirtyStyles['elements']['bad key!']), 'Invalid style element key must be rejected');

    $cssVars = DocStyleHelper::globalCssVars($g);
    assertTrue(stripos($cssVars, 'javascript:') === false, 'CSS vars must not contain javascript:');
    assertTrue(stripos($cssVars, 'comic') === false, 'CSS vars must not contain invalid font');
    assertTrue(str_contains($cssVars, '24pt'), 'CSS vars must contain clamped 24pt size');

    $inline = DocStyleHelper::elementInlineStyle($el);
    assertTrue(str_contains($inline, 'Times New Roman'), 'Inline style must include allowed font');
    assertTrue(str_contains($inline, 'text-align: justify'), 'Inline style must include align');
    assertTrue(str_contains($inline, 'font-weight: 700'), 'Inline style must include bold weight');
};

$tests['test_canvas_optimistic_lock_409'] = static function (): void {
    assertTrue(class_exists('DocumentCanvasModel'), 'DocumentCanvasModel class must exist');

    $pdo = Database::pdo();
    $model = new DocumentCanvasModel($pdo);
    $docType = 'sppd_sptjm';
    $refId = 999101;
    $subId = 0;

    try {
        $model->reset($docType, $refId, $subId);

        // Initial insert (expectedRev = 0 -> rev = 1)
        $saved1 = $model->save($docType, $refId, $subId, ['uraian' => 'Versi 1'], ['global' => ['fontSize' => 11]], 'hash_v1', 0, 1);
        assertSame(1, (int) ($saved1['rev'] ?? 0), 'Initial save must produce rev=1');

        // Second save with matching expectedRev = 1 -> rev = 2
        $saved2 = $model->save($docType, $refId, $subId, ['uraian' => 'Versi 2'], ['global' => ['fontSize' => 12]], 'hash_v1', 1, 1);
        assertSame(2, (int) ($saved2['rev'] ?? 0), 'Second save with expectedRev=1 must produce rev=2');

        // Third save with stale expectedRev = 1 -> must throw RuntimeException code 409
        $threw409 = false;
        try {
            $model->save($docType, $refId, $subId, ['uraian' => 'Tab Basi'], [], 'hash_v1', 1, 2);
        } catch (RuntimeException $e) {
            if ($e->getCode() === 409) {
                $threw409 = true;
            } else {
                throw new RuntimeException('Expected exception code 409, got ' . $e->getCode() . ': ' . $e->getMessage());
            }
        }
        assertTrue($threw409, 'Saving with stale expectedRev=1 must throw RuntimeException code 409');

        // Verify rev=2 data stayed untouched
        $found = $model->find($docType, $refId, $subId);
        assertTrue(is_array($found), 'Saved draft must still exist');
        assertSame(2, (int) $found['rev'], 'Rev must remain 2 after 409 conflict');
        assertSame('Versi 2', $found['overrides']['uraian'] ?? null, 'Overrides must not be overwritten after 409');

        // Reset removes draft
        assertSame(true, $model->reset($docType, $refId, $subId), 'reset() must return true when deleting existing row');
        assertSame(null, $model->find($docType, $refId, $subId), 'find() must return null after reset()');
    } finally {
        $stmt = $pdo->prepare('DELETE FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ?');
        $stmt->execute([$docType, $refId, $subId]);
    }
};

$tests['test_canvas_source_hash_detects_stale_without_erasing_overrides'] = static function (): void {
    assertTrue(class_exists('DocumentCanvasService'), 'DocumentCanvasService class must exist');
    assertTrue(class_exists('DocumentCanvasModel'), 'DocumentCanvasModel class must exist');

    $pdo = Database::pdo();
    $model = new DocumentCanvasModel($pdo);
    $docType = 'cuti';
    $refId = 999102;
    $subId = 0;

    try {
        $model->reset($docType, $refId, $subId);

        $currentSourceHash = 'aaa';
        DocumentCanvasService::registerHandler($docType, static function (int $rid, int $sid, array $settings) use (&$currentSourceHash): array {
            return [
                'title' => 'Formulir Cuti Test',
                'back_url' => '?page=dashboard',
                'meta' => ['nomor_dokumen' => 'SIC. 001/TEST'],
                'fields' => ['alasan' => 'Alasan asli dari DB'],
                'source_hash' => $currentSourceHash,
            ];
        });

        $model->save($docType, $refId, $subId, ['alasan' => 'Redaksi suntingan manual'], [], 'aaa', 0, 1);

        // Fresh source_hash === 'aaa' -> is_stale === false
        $freshDoc = DocumentCanvasService::resolve($docType, $refId, $subId, $pdo);
        assertSame(false, $freshDoc['is_stale'], 'Matching source_hash must not be stale');
        assertSame('Redaksi suntingan manual', $freshDoc['overrides']['alasan'] ?? null, 'Override must be loaded');

        // Changed source_hash === 'bbb' -> is_stale === true AND overrides remain intact
        $currentSourceHash = 'bbb';
        $staleDoc = DocumentCanvasService::resolve($docType, $refId, $subId, $pdo);
        assertSame(true, $staleDoc['is_stale'], 'Different source_hash must set is_stale === true');
        assertSame('Redaksi suntingan manual', $staleDoc['overrides']['alasan'] ?? null, 'Overrides must NOT be erased when stale');
        assertSame('bbb', $staleDoc['source_hash'], 'Resolved source_hash must reflect current source data');
        assertSame(1, $staleDoc['rev'], 'Resolved rev must match saved draft rev');
        assertTrue(array_key_exists('can_edit', $staleDoc) && array_key_exists('back_url', $staleDoc) && array_key_exists('title', $staleDoc), 'Resolved contract must contain required keys');
    } finally {
        DocumentCanvasService::resetHandlers();
        $stmt = $pdo->prepare('DELETE FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ?');
        $stmt->execute([$docType, $refId, $subId]);
    }
};

$tests['test_canvas_api_rbac_and_csrf'] = static function (): void {
    assertTrue(class_exists('DocCanvasApiController'), 'DocCanvasApiController class must exist');

    $pdo = Database::pdo();
    $refId = 999103;
    $docType = 'sppd_sptjm';

    try {
        // 1. kepegawaian trying to save sppd_sptjm -> 403
        $res1 = dispatchCanvasSubprocess('kepegawaian', 2, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Tidak sah']),
            'styles' => json_encode(['global' => []]),
        ], true);
        assertSame(403, $res1['status'], 'kepegawaian must receive HTTP 403 for sppd_sptjm save, got: ' . $res1['status'] . ' ' . $res1['body']);

        // 2. keuangan WITHOUT CSRF token -> 403
        $res2 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Tanpa CSRF']),
            'styles' => json_encode(['global' => []]),
        ], false);
        assertSame(403, $res2['status'], 'Missing CSRF token must return HTTP 403, got: ' . $res2['status'] . ' ' . $res2['body']);

        // 3. keuangan trying to save cuti -> 403
        $res3 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => 'cuti',
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['alasan' => 'Lintas modul']),
            'styles' => json_encode(['global' => []]),
        ], true);
        assertSame(403, $res3['status'], 'keuangan must receive HTTP 403 for cuti save, got: ' . $res3['status'] . ' ' . $res3['body']);

        // 4. admin trying to save sppd_sptjm -> 403
        $res4 = dispatchCanvasSubprocess('admin', 4, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Bukan keuangan']),
            'styles' => json_encode(['global' => []]),
        ], true);
        assertSame(403, $res4['status'], 'admin must receive HTTP 403 for sppd_sptjm save, got: ' . $res4['status'] . ' ' . $res4['body']);

        // 5. unauthenticated -> 401
        $res5 = dispatchCanvasSubprocess(null, 0, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
        ], true);
        assertSame(401, $res5['status'], 'Unauthenticated canvas_save must return HTTP 401, got: ' . $res5['status'] . ' ' . $res5['body']);

        // 5b. Non-existent ref_id WITHOUT stub handler must fail closed with 404 on save & reset (K-M09)
        $resSave404 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Ghost Ref']),
            'styles' => json_encode(['global' => []]),
        ], true, null, false);
        assertSame(404, $resSave404['status'], 'canvas_save on non-existent ref_id must return HTTP 404 per K-M09, got: ' . $resSave404['status'] . ' ' . $resSave404['body']);

        $resReset404 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_reset'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
        ], true, null, false);
        assertSame(404, $resReset404['status'], 'canvas_reset on non-existent ref_id must return HTTP 404 per K-M09, got: ' . $resReset404['status'] . ' ' . $resReset404['body']);

        // 6. keuangan with valid CSRF saving sppd_sptjm -> 200 rev=1
        $res6 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Sah Keuangan']),
            'styles' => json_encode(['global' => ['fontSize' => 11]]),
        ], true, null, true);
        assertSame(200, $res6['status'], 'keuangan with valid CSRF must save sppd_sptjm (200), got: ' . $res6['status'] . ' ' . $res6['body']);
        $json6 = json_decode($res6['body'], true);
        assertTrue(is_array($json6) && ($json6['ok'] ?? false) === true && ($json6['rev'] ?? 0) === 1, 'canvas_save must return ok:true and rev:1');

        // 7. Duplicate save with stale rev=0 -> HTTP 409
        $res7 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Stale']),
            'styles' => json_encode(['global' => []]),
        ], true, null, true);
        assertSame(409, $res7['status'], 'Stale rev must return HTTP 409, got: ' . $res7['status'] . ' ' . $res7['body']);

        // 8. kepegawaian trying to reset sppd_sptjm -> 403
        $res8 = dispatchCanvasSubprocess('kepegawaian', 2, ['api' => 'canvas_reset'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
        ], true, null, true);
        assertSame(403, $res8['status'], 'kepegawaian must receive HTTP 403 for sppd_sptjm reset, got: ' . $res8['status'] . ' ' . $res8['body']);

        // 9. Positive RBAC: administrator on sppd_sptjm (real application/json php://input) -> 200 rev=2
        $jsonSaveAdminSppd = httpRequestBuiltInServer('POST', 'api=canvas_save', [
            'role' => 'administrator',
            'userId' => 1,
            'includeCsrf' => true,
            'registerHandler' => true,
            'contentType' => 'application/json',
            'body' => json_encode([
                'doc_type' => $docType,
                'ref_id' => $refId,
                'sub_id' => 0,
                'rev' => 1,
                'source_hash' => 'hash_test',
                'overrides' => ['uraian' => 'Admin JSON Override'],
                'styles' => ['global' => ['fontFamily' => 'Times New Roman', 'fontSizePt' => 11]],
            ], JSON_THROW_ON_ERROR),
        ]);
        assertSame(200, $jsonSaveAdminSppd['status'], 'administrator JSON canvas_save on sppd_sptjm must return 200, got: ' . $jsonSaveAdminSppd['status'] . ' ' . $jsonSaveAdminSppd['body']);
        $jsonAdminSppd = json_decode($jsonSaveAdminSppd['body'], true);
        assertSame(2, $jsonAdminSppd['rev'] ?? 0, 'JSON canvas_save by administrator must bump rev to 2');
        assertSame('Admin JSON Override', $jsonAdminSppd['overrides']['uraian'] ?? null, 'JSON php://input overrides must be parsed and saved');

        // 10. Positive RBAC: administrator on cuti (application/json) -> 200 rev=1
        $jsonSaveAdminCuti = httpRequestBuiltInServer('POST', 'api=canvas_save', [
            'role' => 'administrator',
            'userId' => 1,
            'includeCsrf' => true,
            'registerHandler' => true,
            'contentType' => 'application/json',
            'body' => json_encode([
                'doc_type' => 'cuti',
                'ref_id' => $refId,
                'sub_id' => 0,
                'rev' => 0,
                'source_hash' => 'hash_cuti',
                'overrides' => ['alasan' => 'Admin Cuti OK'],
                'styles' => ['global' => []],
            ], JSON_THROW_ON_ERROR),
        ]);
        assertSame(200, $jsonSaveAdminCuti['status'], 'administrator JSON canvas_save on cuti must return 200, got: ' . $jsonSaveAdminCuti['status'] . ' ' . $jsonSaveAdminCuti['body']);

        // 11. Positive RBAC: kepegawaian on cuti (application/json) -> 200 rev=2
        $jsonSaveKepegCuti = httpRequestBuiltInServer('POST', 'api=canvas_save', [
            'role' => 'kepegawaian',
            'userId' => 2,
            'includeCsrf' => true,
            'registerHandler' => true,
            'contentType' => 'application/json',
            'body' => json_encode([
                'doc_type' => 'cuti',
                'ref_id' => $refId,
                'sub_id' => 0,
                'rev' => 1,
                'source_hash' => 'hash_cuti',
                'overrides' => ['alasan' => 'Kepegawaian Cuti OK'],
                'styles' => ['global' => []],
            ], JSON_THROW_ON_ERROR),
        ]);
        assertSame(200, $jsonSaveKepegCuti['status'], 'kepegawaian JSON canvas_save on cuti must return 200, got: ' . $jsonSaveKepegCuti['status'] . ' ' . $jsonSaveKepegCuti['body']);

        // 12. GET ?action=canvas_export_docx must NOT fail with CSRF 403
        $getNoHandler = httpRequestBuiltInServer('GET', "action=canvas_export_docx&doc_type={$docType}&ref_id={$refId}&sub_id=0", [
            'role' => 'keuangan',
            'userId' => 3,
            'includeCsrf' => false,
            'accept' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document,*/*',
        ]);
        assertTrue($getNoHandler['status'] !== 403, 'GET canvas_export_docx must not be rejected with CSRF 403, got: ' . $getNoHandler['status']);
        assertSame(404, $getNoHandler['status'], 'GET canvas_export_docx without registered handler should return 404 (not 403)');

        $getValidDocx = httpRequestBuiltInServer('GET', "action=canvas_export_docx&doc_type={$docType}&ref_id={$refId}&sub_id=0", [
            'role' => 'keuangan',
            'userId' => 3,
            'includeCsrf' => false,
            'registerHandler' => true,
            'accept' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document,*/*',
        ]);
        assertSame(200, $getValidDocx['status'], 'GET canvas_export_docx with handler & keuangan role must return 200, got: ' . $getValidDocx['status']);
        assertTrue(str_starts_with($getValidDocx['body'], "PK\x03\x04"), 'GET canvas_export_docx response must start with clean ZIP signature (no deprecation leakage)');

        // 13. GET ?action=canvas_export_docx by kepegawaian on sppd_sptjm -> 403
        $getForbiddenDocx = httpRequestBuiltInServer('GET', "action=canvas_export_docx&doc_type={$docType}&ref_id={$refId}&sub_id=0", [
            'role' => 'kepegawaian',
            'userId' => 2,
            'includeCsrf' => false,
            'registerHandler' => true,
            'accept' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document,*/*',
        ]);
        assertSame(403, $getForbiddenDocx['status'], 'kepegawaian GET canvas_export_docx on sppd_sptjm must return 403, got: ' . $getForbiddenDocx['status']);

        // 14. Default canvas view seeds title & nomor_dokumen into bootstrap fields & data-orig-value
        $docForView = [
            'doc_type' => 'sppd_sptjm',
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_view',
            'is_stale' => false,
            'can_edit' => true,
            'title' => 'Judul Bawaan View',
            'back_url' => '?page=dashboard',
            'meta' => [
                'nama_instansi' => 'Basarnas',
                'nama_unit_kerja' => 'KPP Kendari',
                'nomor_dokumen' => 'KU.006/9/IX/SARKDI-2026',
            ],
            'fields' => ['uraian' => 'Isi awal'],
            'overrides' => [],
            'styles' => ['global' => [], 'elements' => []],
        ];
        ob_start();
        $doc = $docForView;
        require SARSIP_ROOT . '/views/components/doc_canvas_editor.php';
        $renderedHtml = (string) ob_get_clean();
        assertTrue(
            preg_match('/<script id="docCanvasBootstrap" type="application\/json">(.*?)<\/script>/s', $renderedHtml, $bm) === 1,
            'Bootstrap JSON script must be present in editor view'
        );
        $boot = json_decode($bm[1], true);
        assertSame('Judul Bawaan View', $boot['fields']['title'] ?? null, 'Bootstrap fields must seed title');
        assertSame('KU.006/9/IX/SARKDI-2026', $boot['fields']['nomor_dokumen'] ?? null, 'Bootstrap fields must seed nomor_dokumen');
        assertTrue(str_contains($renderedHtml, 'data-orig-value="Judul Bawaan View"'), 'Fallback title element must include data-orig-value');
        assertTrue(str_contains($renderedHtml, 'data-orig-value="KU.006/9/IX/SARKDI-2026"'), 'Fallback nomor_dokumen element must include data-orig-value');
    } finally {
        $stmt = $pdo->prepare('DELETE FROM document_canvas_drafts WHERE ref_id = ?');
        $stmt->execute([$refId]);
    }
};

$tests['test_word_export_service_creates_valid_docx'] = static function (): void {
    assertTrue(class_exists('WordExportService'), 'WordExportService class must exist');

    $tmpDir = sys_get_temp_dir();
    $outPath = $tmpDir . '/esar_test_docx_' . bin2hex(random_bytes(5)) . '.docx';
    $outCustom = $tmpDir . '/esar_test_docx_custom_' . bin2hex(random_bytes(5)) . '.docx';
    $overrideMarker = 'TEKS_OVERRIDE_UNIK_TASK7_BASARNAS';

    try {
        $doc = [
            'doc_type' => 'sppd_sptjm',
            'ref_id' => 999104,
            'sub_id' => 0,
            'title' => 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK',
            'meta' => [
                'nama_instansi' => 'Badan Nasional Pencarian dan Pertolongan',
                'nama_unit_kerja' => 'Kantor Pencarian dan Pertolongan Kelas A Kendari',
                'nomor_dokumen' => 'KU.006/84/IX/SARKDI-2026',
                'orientation' => 'portrait',
            ],
            'fields' => [
                'nomor_dokumen' => 'KU.006/84/IX/SARKDI-2026',
                'uraian' => 'Uraian asli sebelum override',
            ],
            'overrides' => [
                'uraian' => $overrideMarker,
            ],
            'styles' => [
                'global' => [
                    'fontFamily' => 'Times New Roman',
                    'fontSizePt' => 11,
                    'lineHeight' => 1.25,
                ],
                'elements' => [],
            ],
        ];

        WordExportService::exportDocx($doc, $outPath);

        assertTrue(is_file($outPath) && filesize($outPath) > 0, 'Generated .docx file must exist and be non-empty');

        $zip = new ZipArchive();
        $openRes = $zip->open($outPath);
        assertSame(true, $openRes === true, '.docx must be a valid ZIP archive');
        $xml = $zip->getFromName('word/document.xml');
        $stylesXml = (string) $zip->getFromName('word/styles.xml');
        $zip->close();

        assertTrue(is_string($xml) && $xml !== '', '.docx must contain non-empty word/document.xml');
        assertTrue(str_contains($xml, $overrideMarker), 'word/document.xml must contain override text');
        assertTrue(!str_contains($xml, 'Uraian asli sebelum override'), 'Overridden field must replace original value');
        assertTrue(stripos($xml, 'Kendari') !== false, 'word/document.xml must include kop instansi');
        assertTrue(
            str_contains($xml, 'Times New Roman') || str_contains($stylesXml, 'Times New Roman'),
            '.docx XML must apply global fontFamily Times New Roman'
        );
        assertTrue(
            str_contains($xml, 'w:sz w:val="22"') || str_contains($stylesXml, 'w:sz w:val="22"'),
            '.docx XML must apply global fontSizePt 11 (w:sz w:val="22" half-points)'
        );

        // Verify custom Word builder registry works (Pre-Flight Ruling 4)
        WordExportService::registerBuilder('custom_test_doc', static function ($phpWord, array $d, string $font, float $size): void {
            $sec = $phpWord->addSection();
            $sec->addText('CUSTOM_BUILDER_OK:' . ($d['overrides']['k'] ?? ''), ['name' => $font, 'size' => $size]);
        });
        $doc2 = $doc;
        $doc2['doc_type'] = 'custom_test_doc';
        $doc2['overrides'] = ['k' => 'REGISTRY_ACTIVE'];
        WordExportService::exportDocx($doc2, $outCustom);

        $zip2 = new ZipArchive();
        assertSame(true, $zip2->open($outCustom) === true, 'Custom builder .docx must be valid ZIP');
        $xml2 = (string) $zip2->getFromName('word/document.xml');
        $zip2->close();
        assertTrue(str_contains($xml2, 'CUSTOM_BUILDER_OK:REGISTRY_ACTIVE'), 'Custom builder must run when registered');
    } finally {
        WordExportService::resetBuilders();
        if (is_file($outPath)) {
            @unlink($outPath);
        }
        if (is_file($outCustom)) {
            @unlink($outCustom);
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
