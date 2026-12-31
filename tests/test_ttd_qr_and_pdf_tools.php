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
    '/models/PejabatModel.php',
    '/models/DocSignerModel.php',
    '/models/DocumentModel.php',
    '/controllers/FileViewController.php',
    '/services/QrSignService.php',
    '/services/PdfToolService.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Generate a valid N-page PDF using FPDF and save it to $targetPath.
 */
function generateTestPdf(string $targetPath, int $pages = 1, string $label = 'Test Page'): string
{
    $dir = dirname($targetPath);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create directory: ' . $dir);
    }

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetFont('Arial', 'B', 16);
    for ($i = 1; $i <= $pages; $i++) {
        $pdf->AddPage();
        $pdf->Cell(0, 12, $label . ' #' . $i, 0, 1, 'C');
    }
    $pdf->Output('F', $targetPath);

    if (!is_file($targetPath) || filesize($targetPath) === 0) {
        throw new RuntimeException('Failed to create test PDF: ' . $targetPath);
    }

    return $targetPath;
}

/**
 * Count pages in a PDF using FPDI.
 */
function countPdfPages(string $path): int
{
    $fpdi = new \setasign\Fpdi\Fpdi();
    return $fpdi->setSourceFile($path);
}

/**
 * Dispatch an HTTP route via isolated PHP subprocess.
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchRouteSubprocess(
    ?string $role,
    int $userId,
    array $get,
    string $method = 'GET',
    array $post = [],
    bool $includeCsrf = true,
    string $scriptName = '/index.php',
    string $httpHost = 'sarsip.test'
): array {
    $marker = '__ESAR_TASK6_HTTP_STATUS__:';
    $csrf = bin2hex(random_bytes(32));
    if (strtoupper($method) === 'POST' && $includeCsrf && !array_key_exists('_csrf', $post)) {
        $post['_csrf'] = $csrf;
    }

    $payload = base64_encode(json_encode([
        'root' => SARSIP_ROOT,
        'role' => $role,
        'userId' => $userId,
        'csrf' => $csrf,
        'get' => $get,
        'post' => $post,
        'method' => strtoupper($method),
        'scriptName' => $scriptName,
        'httpHost' => $httpHost,
        'marker' => $marker,
    ], JSON_THROW_ON_ERROR));

    $runner = <<<'PHP'
$cfg = json_decode(base64_decode($argv[1]), true, 512, JSON_THROW_ON_ERROR);
define('SARSIP_ROOT', $cfg['root']);
require_once SARSIP_ROOT . '/vendor/autoload.php';
require_once SARSIP_ROOT . '/config/app.php';
require_once SARSIP_ROOT . '/config/database.php';
require_once SARSIP_ROOT . '/core/Model.php';
require_once SARSIP_ROOT . '/core/Controller.php';
require_once SARSIP_ROOT . '/core/Router.php';
require_once SARSIP_ROOT . '/helpers/SecurityHelper.php';
require_once SARSIP_ROOT . '/helpers/AppUrlHelper.php';
require_once SARSIP_ROOT . '/helpers/DateHelper.php';
require_once SARSIP_ROOT . '/helpers/FlashHelper.php';
require_once SARSIP_ROOT . '/helpers/UploadHelper.php';
require_once SARSIP_ROOT . '/helpers/CsrfHelper.php';
require_once SARSIP_ROOT . '/helpers/AuthHelper.php';
require_once SARSIP_ROOT . '/models/AppSettingModel.php';
require_once SARSIP_ROOT . '/models/PejabatModel.php';
require_once SARSIP_ROOT . '/models/DocSignerModel.php';
require_once SARSIP_ROOT . '/models/DocumentModel.php';
require_once SARSIP_ROOT . '/controllers/FileViewController.php';

$_GET = $cfg['get'];
$_POST = $cfg['post'];
$_FILES = [];
$_SERVER['REQUEST_METHOD'] = $cfg['method'];
$_SERVER['HTTP_HOST'] = $cfg['httpHost'];
$_SERVER['SCRIPT_NAME'] = $cfg['scriptName'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SESSION = [
    '_csrf_token' => $cfg['csrf'],
];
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
        'nama_lengkap' => 'Tester ' . $cfg['role'],
        'nip' => '',
        'jabatan' => '',
        'unit_kerja' => '',
        'instansi' => '',
        'role' => $cfg['role'],
        'foto_path' => '',
    ];
    $_SESSION['status'] = 'login';
    $_SESSION['id_user'] = $uidResolved;
    $_SESSION['username'] = 'test_' . $cfg['role'];
    $_SESSION['nama_lengkap'] = 'Tester ' . $cfg['role'];
    $_SESSION['role'] = $cfg['role'];
    $_SESSION['last_activity'] = time();
}

http_response_code(200);
register_shutdown_function(static function () use ($cfg): void {
    echo "\n" . $cfg['marker'] . http_response_code();
});

ob_start();
Router::dispatch();
ob_end_flush();
PHP;

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proc = proc_open([PHP_BINARY, '-r', $runner, '--', $payload], $descriptors, $pipes, SARSIP_ROOT);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn PHP subprocess for route test.');
    }

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $status = 0;
    $body = $stdout;
    $pos = strrpos($stdout, $marker);
    if ($pos !== false) {
        $status = (int) trim(substr($stdout, $pos + strlen($marker)));
        $body = substr($stdout, 0, $pos);
    }

    return [
        'status' => $status,
        'body' => $body,
        'stderr' => $stderr,
    ];
}

/**
 * Clean up all test DB rows and physical files.
 *
 * @param int[] $docIds
 * @param int[] $pejabatIds
 * @param string[] $files
 */
function cleanupTask6Artifacts(PDO $pdo, array $docIds, array $pejabatIds, array $files): void
{
    $docIds = array_values(array_unique(array_filter(array_map('intval', $docIds), static fn (int $id): bool => $id > 0)));
    if ($docIds !== []) {
        $in = implode(',', array_fill(0, count($docIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM doc_signers WHERE id_doc IN ({$in})");
        $stmt->execute($docIds);
        $stmt = $pdo->prepare("DELETE FROM documents WHERE id_doc IN ({$in})");
        $stmt->execute($docIds);
    }

    $pejabatIds = array_values(array_unique(array_filter(array_map('intval', $pejabatIds), static fn (int $id): bool => $id > 0)));
    if ($pejabatIds !== []) {
        $in = implode(',', array_fill(0, count($pejabatIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM pejabat WHERE id_pejabat IN ({$in})");
        $stmt->execute($pejabatIds);
    }

    foreach ($files as $f) {
        if ($f !== '' && is_file($f)) {
            @unlink($f);
        }
    }
}

$pdo = Database::pdo();
$adminUserId = (int) ($pdo->query("SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);

$createdDocIds = [];
$createdPejabatIds = [];
$createdFiles = [];
$passed = 0;
$failed = 0;

function runTest(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] {$name}: " . $e->getMessage() . "\n";
        $failed++;
    }
}

// Helper to create a test document + original PDF
$createDocFixture = static function (string $prefix = 'TEST_T6', string $visibility = 'public') use ($pdo, $adminUserId, &$createdDocIds, &$createdFiles): array {
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.pdf';
    $asliPath = UPLOADS_DIR . '/doc_asli/' . $filename;
    $signedPath = UPLOADS_DIR . '/doc_signed/SIGNED_' . $filename;
    generateTestPdf($asliPath, 1, 'Dokumen Uji ' . $prefix);
    $createdFiles[] = $asliPath;
    $createdFiles[] = $signedPath;

    $fileHash = (string) hash_file('sha256', $asliPath);
    $nomor = 'T6/' . bin2hex(random_bytes(4)) . '/2098';
    $stmt = $pdo->prepare(
        "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, visibility, file_path, file_hash, tgl_retensi, status_retensi)
         VALUES (?, ?, ?, '2098-06-15', 'Surat Keluar', ?, ?, ?, '2103-06-15', 'aktif')"
    );
    $stmt->execute([$adminUserId, 'Perihal Uji Task 6 ' . $prefix, $nomor, $visibility, $filename, $fileHash]);
    $docId = (int) $pdo->lastInsertId();
    $createdDocIds[] = $docId;

    return [
        'id_doc' => $docId,
        'nomor_surat' => $nomor,
        'filename' => $filename,
        'asli_path' => $asliPath,
        'signed_path' => $signedPath,
        'file_hash' => $fileHash,
    ];
};

$createPejabatFixture = static function (string $suffix) use ($pdo, &$createdPejabatIds): int {
    $model = new PejabatModel($pdo);
    $id = $model->create([
        'nama_lengkap' => 'Pejabat Uji Task6 ' . $suffix,
        'nip' => '19990101209801100' . substr($suffix, 0, 1),
        'jabatan' => 'Kepala Uji ' . $suffix,
        'is_active' => 'yes',
    ]);
    $createdPejabatIds[] = $id;
    return $id;
};

try {
    runTest('test_validasi_qr_uses_dynamic_url_and_file_view', static function () use ($pdo, $createDocFixture, $createPejabatFixture): void {
        $doc = $createDocFixture('VALQR');
        $pejabatId = $createPejabatFixture('1A');

        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare(
            "INSERT INTO doc_signers (id_doc, id_pejabat, status, qr_token, posisi_x, posisi_y, halaman, signed_at)
             VALUES (?, ?, 'signed', ?, 120.5, 200.5, 1, NOW())"
        );
        $stmt->execute([$doc['id_doc'], $pejabatId, $token]);

        $res = dispatchRouteSubprocess(
            null, // Public route without login!
            0,
            ['page' => 'validasi_qr', 'hash' => $doc['file_hash']],
            'GET',
            [],
            false,
            '/sarsip/index.php',
            'arsip.example.go.id'
        );

        assertSame(200, $res['status'], 'Public validasi_qr must return HTTP 200 for valid hash');
        assertTrue(str_contains($res['body'], 'Dokumen Valid'), 'Validasi QR page must show Dokumen Valid status');
        assertTrue(str_contains($res['body'], 'Pejabat Uji Task6 1A'), 'Validasi QR page must display signer history');
        assertTrue(str_contains($res['body'], $doc['nomor_surat']), 'Validasi QR page must display nomor surat');

        $expectedIframe = 'action=file_view&amp;scope=doc&amp;hash=' . $doc['file_hash'];
        $rawExpectedIframe = 'action=file_view&scope=doc&hash=' . $doc['file_hash'];
        assertTrue(
            str_contains($res['body'], '<iframe') && (str_contains($res['body'], $expectedIframe) || str_contains($res['body'], $rawExpectedIframe)),
            'Validasi QR iframe must point to ?action=file_view&scope=doc&hash={validHash}'
        );
        assertTrue(
            str_contains($res['body'], '/sarsip/index.php?action=file_view'),
            'Validasi QR iframe must use dynamic AppUrlHelper base path'
        );
        assertTrue(
            !str_contains($res['body'], 'uploads/doc_signed/') && !str_contains($res['body'], 'uploads/doc_asli/'),
            'Validasi QR must never expose raw uploads/ URLs'
        );

        // Uppercase hash must work end-to-end on validasi_qr and FileViewController
        $upperHash = strtoupper($doc['file_hash']);
        $resUpperPage = dispatchRouteSubprocess(null, 0, ['page' => 'validasi_qr', 'hash' => $upperHash]);
        assertSame(200, $resUpperPage['status'], 'Uppercase QR hash must return HTTP 200 on validasi_qr');
        $resUpperFile = FileViewController::authorizeAndResolve('doc', 0, 'inline', $upperHash, null, $pdo);
        assertSame(200, $resUpperFile['status'], 'Uppercase QR hash must return 200 on FileViewController::authorizeAndResolve');
    });

    runTest('test_validasi_qr_invalid_hash_returns_404', static function () {
        $fakeHash = bin2hex(random_bytes(32));
        $res = dispatchRouteSubprocess(null, 0, ['page' => 'validasi_qr', 'hash' => $fakeHash]);
        assertSame(404, $res['status'], 'Invalid QR hash must return HTTP 404');
        assertTrue(str_contains($res['body'], 'tailwind.css'), '404 validation page must load Tailwind CSS');
        assertTrue(str_contains($res['body'], 'Dokumen Tidak Ditemukan'), '404 page must render branded validasi_qr not-found message');
        assertTrue(!str_contains($res['body'], 'Rute yang Anda minta'), 'Invalid QR hash must hit TtdQrController::validasi, not router 404');
        foreach (['Stack trace', 'Fatal error', 'PDOException', 'Uncaught', '#0 '] as $leak) {
            assertTrue(!str_contains($res['body'], $leak), "404 page must not leak stack trace token: {$leak}");
        }

        $resEmpty = dispatchRouteSubprocess(null, 0, ['page' => 'validasi_qr', 'hash' => '']);
        assertSame(404, $resEmpty['status'], 'Empty QR hash must return HTTP 404');
        assertTrue(str_contains($resEmpty['body'], 'Dokumen Tidak Ditemukan'), 'Empty hash must render branded validasi_qr not-found view');
    });

    runTest('test_visibility_private_blocks_qr_public_and_fileview', static function () use ($pdo, $createDocFixture, $adminUserId): void {
        $privateDoc = $createDocFixture('PRIVQR', 'private');
        $resPage = dispatchRouteSubprocess(null, 0, ['page' => 'validasi_qr', 'hash' => $privateDoc['file_hash']]);
        assertSame(404, $resPage['status'], 'Private document QR validation must return 404');
        assertTrue(str_contains($resPage['body'], 'Privat / Terbatas'), 'Private document QR page must explain restricted visibility');
        assertTrue(FileViewController::authorizeDocument([
            'visibility' => 'private', 'skkaad' => 'Biasa', 'file_hash' => $privateDoc['file_hash'], 'id_user' => $adminUserId,
        ], null, $privateDoc['file_hash']) === false, 'Private document must not be authorized by QR hash');
        assertTrue(FileViewController::authorizeDocument([
            'visibility' => 'public', 'skkaad' => 'Biasa', 'file_hash' => $privateDoc['file_hash'], 'id_user' => $adminUserId,
        ], null, $privateDoc['file_hash']) === true, 'Public document must be authorized by QR hash');
    });

    runTest('test_qr_sign_service_stamps_pdf_and_updates_db', static function () use ($pdo, $createDocFixture, $createPejabatFixture): void {
        assertTrue(class_exists('QrSignService'), 'QrSignService class must exist');

        $doc = $createDocFixture('SIGN');
        $pejabatId = $createPejabatFixture('2B');

        $_SERVER['HTTP_HOST'] = 'sarsip.test';
        $_SERVER['SCRIPT_NAME'] = '/sarsip/index.php';
        $_SERVER['HTTPS'] = 'on';

        $service = new QrSignService($pdo);
        $result = $service->stamp($doc['id_doc'], $pejabatId, [
            ['halaman' => 1, 'x_pct' => 0.72, 'y_pct' => 0.78, 'w_pct' => 0.14],
        ]);

        assertTrue(is_file($doc['signed_path']) && filesize($doc['signed_path']) > 0, 'SIGNED_*.pdf must exist and be > 0 bytes');
        assertSame(1, countPdfPages($doc['signed_path']), 'Stamped PDF must remain 1 page');
        assertTrue(
            str_contains((string) ($result['validation_url'] ?? ''), '/sarsip/index.php?page=validasi_qr&hash=' . $doc['file_hash']),
            'Validation URL must use dynamic AppUrlHelper path and exact validasi_qr route'
        );

        $signerStmt = $pdo->prepare('SELECT status, qr_token, halaman, signed_at FROM doc_signers WHERE id_doc = ? AND id_pejabat = ?');
        $signerStmt->execute([$doc['id_doc'], $pejabatId]);
        $signer = $signerStmt->fetch();
        assertTrue(is_array($signer), 'doc_signers row must exist after signing');
        assertSame('signed', $signer['status'], 'doc_signers.status must be signed');
        assertTrue(is_string($signer['qr_token']) && strlen($signer['qr_token']) === 64 && ctype_xdigit($signer['qr_token']), 'qr_token must be 64-char hex from random_bytes');
        assertTrue(!empty($signer['signed_at']), 'signed_at must be populated');

        $docStmt = $pdo->prepare('SELECT signed_file_hash FROM documents WHERE id_doc = ?');
        $docStmt->execute([$doc['id_doc']]);
        $expectedSignedHash = (string) hash_file('sha256', $doc['signed_path']);
        assertSame($expectedSignedHash, (string) $docStmt->fetchColumn(), 'documents.signed_file_hash must match SHA-256 of SIGNED PDF');

        // Duplicate signing must be rejected with InvalidArgumentException
        $dupRejected = false;
        try {
            $service->stamp($doc['id_doc'], $pejabatId, [
                ['halaman' => 1, 'x_pct' => 0.2, 'y_pct' => 0.2, 'w_pct' => 0.14],
            ]);
        } catch (InvalidArgumentException) {
            $dupRejected = true;
        }
        assertTrue($dupRejected, 'Duplicate sign by same pejabat must throw InvalidArgumentException');
    });

    runTest('test_pdf_tool_service_merge_and_split', static function () use (&$createdFiles): void {
        assertTrue(class_exists('PdfToolService'), 'PdfToolService class must exist');

        $tmpDir = sys_get_temp_dir();
        $pdf1 = generateTestPdf($tmpDir . '/t6_merge_1_' . bin2hex(random_bytes(4)) . '.pdf', 1, 'Halaman Satu');
        $pdf2 = generateTestPdf($tmpDir . '/t6_merge_2_' . bin2hex(random_bytes(4)) . '.pdf', 1, 'Halaman Dua');
        $createdFiles[] = $pdf1;
        $createdFiles[] = $pdf2;

        $service = new PdfToolService();
        $mergedPath = $service->merge([$pdf1, $pdf2]);
        $createdFiles[] = $mergedPath;
        assertTrue(is_file($mergedPath) && filesize($mergedPath) > 0, 'Merged PDF must exist and be > 0 bytes');
        assertSame(2, countPdfPages($mergedPath), 'Merged PDF of two 1-page PDFs must have 2 pages');

        $splitSinglePath = $service->split($mergedPath, '2');
        $createdFiles[] = $splitSinglePath;
        assertTrue(is_file($splitSinglePath) && filesize($splitSinglePath) > 0, 'Split PDF must exist and be > 0 bytes');
        assertSame(1, countPdfPages($splitSinglePath), 'Split page "2" must yield 1 page');

        $splitRangePath = $service->split($mergedPath, '1-2');
        $createdFiles[] = $splitRangePath;
        assertSame(2, countPdfPages($splitRangePath), 'Split range "1-2" must yield 2 pages');

        $zipPath = $service->splitToZip($mergedPath, '1,2');
        $createdFiles[] = $zipPath;
        assertTrue(is_file($zipPath) && filesize($zipPath) > 0, 'Burst ZIP must exist and be > 0 bytes');
        $zip = new ZipArchive();
        assertSame(true, $zip->open($zipPath), 'Burst ZIP must be readable');
        assertSame(2, $zip->numFiles, 'Burst ZIP must contain 2 PDF entries');
        $zip->close();

        foreach (['../../etc', '1;rm -rf /', '0', '3', '2-1', '', '1,a'] as $badRange) {
            $threw = false;
            try {
                $service->split($mergedPath, $badRange);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            assertTrue($threw, "Invalid range '{$badRange}' must throw InvalidArgumentException");
        }
    });

    runTest('test_ttd_and_pdf_tools_rbac_and_csrf', static function () use ($adminUserId): void {
        foreach (['tanda_tangan', 'tools_pdf'] as $page) {
            foreach (['kepegawaian', 'keuangan'] as $deniedRole) {
                $res = dispatchRouteSubprocess($deniedRole, $adminUserId, ['page' => $page]);
                assertSame(403, $res['status'], "Role {$deniedRole} must get 403 on page={$page}");
            }
            foreach (['administrator', 'admin'] as $allowedRole) {
                $res = dispatchRouteSubprocess($allowedRole, $adminUserId, ['page' => $page]);
                assertSame(200, $res['status'], "Role {$allowedRole} must get 200 on page={$page}");
            }
        }

        foreach (['proses_ttd', 'batal_ttd_qr', 'pdf_merge', 'pdf_split'] as $action) {
            $resNoCsrf = dispatchRouteSubprocess('administrator', $adminUserId, ['action' => $action], 'POST', [], false);
            assertSame(403, $resNoCsrf['status'], "POST action={$action} without CSRF must return 403");

            foreach (['kepegawaian', 'keuangan'] as $deniedRole) {
                $resDenied = dispatchRouteSubprocess($deniedRole, $adminUserId, ['action' => $action], 'POST', [], true);
                assertSame(403, $resDenied['status'], "Role {$deniedRole} must get 403 on POST action={$action}");
            }
        }
    });

    runTest('test_qr_sign_revoke_pending_and_hapus_and_public_404', static function () use ($pdo, $createDocFixture, $createPejabatFixture): void {
        $service = new QrSignService($pdo);

        // 1) Multi-signer stamp -> revoke mode 'pending'
        $doc1 = $createDocFixture('REVP');
        $pj1 = $createPejabatFixture('3A');
        $pj2 = $createPejabatFixture('3B');

        $service->stamp($doc1['id_doc'], $pj1, [['halaman' => 1, 'x_pct' => 0.7, 'y_pct' => 0.75, 'w_pct' => 0.14]]);
        $service->stamp($doc1['id_doc'], $pj2, [['halaman' => 1, 'x_pct' => 0.4, 'y_pct' => 0.75, 'w_pct' => 0.14]]);
        assertTrue(is_file($doc1['signed_path']), 'SIGNED PDF must exist before revoke');

        $rev1 = $service->revoke($doc1['id_doc'], false);
        assertSame('pending', $rev1['mode'], 'Revoke mode must be pending');
        assertSame(2, (int) $rev1['affected_signers'], 'Must reset both signed entries to pending');
        assertTrue(!is_file($doc1['signed_path']), 'SIGNED PDF must be deleted after revoke');
        assertTrue(is_file($doc1['asli_path']), 'Original pre-QR PDF must remain intact');

        $doc1After = $pdo->query("SELECT signed_file_hash FROM documents WHERE id_doc = {$doc1['id_doc']}")->fetchColumn();
        assertTrue($doc1After === null || $doc1After === '', 'signed_file_hash must be cleared');
        $pendingCnt = (int) $pdo->query("SELECT COUNT(*) FROM doc_signers WHERE id_doc = {$doc1['id_doc']} AND status = 'pending'")->fetchColumn();
        assertSame(2, $pendingCnt, 'Both signers must revert to pending');

        // Public validation & file_view by old QR hash MUST return 404 after revoke
        $valPage = dispatchRouteSubprocess(null, 0, ['page' => 'validasi_qr', 'hash' => $doc1['file_hash']]);
        assertSame(404, $valPage['status'], 'Revoked QR validasi_qr must return 404');
        assertTrue(str_contains($valPage['body'], 'dibatalkan'), 'Revoked QR page must explain cancellation');
        $fvRes = FileViewController::authorizeAndResolve('doc', 0, 'inline', $doc1['file_hash'], null, $pdo);
        assertSame(404, $fvRes['status'], 'Revoked QR hash must return 404 on FileViewController');

        // 2) Stamp -> revoke mode 'hapus' removes signer rows completely
        $doc2 = $createDocFixture('REVH');
        $pj3 = $createPejabatFixture('4A');
        $service->stamp($doc2['id_doc'], $pj3, [['halaman' => 1, 'x_pct' => 0.7, 'y_pct' => 0.75, 'w_pct' => 0.14]]);
        $rev2 = $service->revoke($doc2['id_doc'], true);
        assertSame('hapus', $rev2['mode'], 'Revoke mode must be hapus');
        assertTrue(!is_file($doc2['signed_path']), 'SIGNED PDF must be deleted after hapus');
        assertTrue(is_file($doc2['asli_path']), 'Original pre-QR PDF must stay intact after hapus');
        $allSigners = (int) $pdo->query("SELECT COUNT(*) FROM doc_signers WHERE id_doc = {$doc2['id_doc']}")->fetchColumn();
        assertSame(0, $allSigners, 'All doc_signers rows must be deleted in hapus mode');

        // Revoking again must throw InvalidArgumentException
        $threw = false;
        try {
            $service->revoke($doc2['id_doc'], false);
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        assertTrue($threw, 'Revoking document with no active QR must throw InvalidArgumentException');
    });
} finally {
    cleanupTask6Artifacts($pdo, $createdDocIds, $createdPejabatIds, $createdFiles);
}

echo "\nSummary: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
