<?php
declare(strict_types=1);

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
    ?string $jsonBody = null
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
    $_SESSION['auth_user'] = [
        'id_user' => (int) $cfg['userId'],
        'username' => 'test_' . $cfg['role'],
        'nama_lengkap' => 'Test ' . $cfg['role'],
        'role' => $cfg['role'],
    ];
}

register_shutdown_function(static function () use ($cfg): void {
    $code = http_response_code();
    echo "\n" . $cfg['marker'] . ($code === false ? 200 : $code);
});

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

        // 6. keuangan with valid CSRF saving sppd_sptjm -> 200 rev=1
        $res6 = dispatchCanvasSubprocess('keuangan', 3, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
            'rev' => 0,
            'source_hash' => 'hash_test',
            'overrides' => json_encode(['uraian' => 'Sah Keuangan']),
            'styles' => json_encode(['global' => ['fontSize' => 11]]),
        ], true);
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
        ], true);
        assertSame(409, $res7['status'], 'Stale rev must return HTTP 409, got: ' . $res7['status'] . ' ' . $res7['body']);

        // 8. kepegawaian trying to reset sppd_sptjm -> 403
        $res8 = dispatchCanvasSubprocess('kepegawaian', 2, ['api' => 'canvas_reset'], 'POST', [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => 0,
        ], true);
        assertSame(403, $res8['status'], 'kepegawaian must receive HTTP 403 for sppd_sptjm reset, got: ' . $res8['status'] . ' ' . $res8['body']);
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
        $zip->close();

        assertTrue(is_string($xml) && $xml !== '', '.docx must contain non-empty word/document.xml');
        assertTrue(str_contains($xml, $overrideMarker), 'word/document.xml must contain override text');
        assertTrue(!str_contains($xml, 'Uraian asli sebelum override'), 'Overridden field must replace original value');
        assertTrue(stripos($xml, 'Kendari') !== false, 'word/document.xml must include kop instansi');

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
