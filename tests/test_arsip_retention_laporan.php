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
    '/models/PejabatModel.php',
    '/models/DocSignerModel.php',
    '/models/DocumentModel.php',
    '/services/RetentionService.php',
    '/controllers/FileViewController.php',
    '/controllers/ArsipController.php',
    '/controllers/LaporanArsipController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

/**
 * Create a tiny valid PDF inside uploads/doc_asli/ for testing and return [filename, absPath, sha256].
 *
 * @return array{filename: string, path: string, hash: string}
 */
function createTempArchivePdf(string $prefix = 'TEST_ARSIP'): array
{
    $dir = UPLOADS_DIR . '/doc_asli';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create uploads/doc_asli directory for test.');
    }
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.pdf';
    $absPath = $dir . '/' . $filename;
    $pdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\n2 0 obj<<>>endobj\n%%EOF\n" . random_bytes(16);
    file_put_contents($absPath, $pdfContent);
    $hash = (string) hash_file('sha256', $absPath);
    return ['filename' => $filename, 'path' => $absPath, 'hash' => $hash];
}

/**
 * Clean up test DB rows and physical files created during tests.
 *
 * @param int[] $docIds
 * @param int[] $penomoranIds
 * @param string[] $filePaths
 */
function cleanupArsipTestArtifacts(PDO $pdo, array $docIds, array $penomoranIds, array $filePaths): void
{
    $docIds = array_values(array_unique(array_filter(array_map('intval', $docIds), static fn (int $id): bool => $id > 0)));
    if ($docIds !== []) {
        $in = implode(',', array_fill(0, count($docIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM doc_signers WHERE id_doc IN ({$in})");
        $stmt->execute($docIds);
        $stmt = $pdo->prepare("DELETE FROM documents WHERE id_doc IN ({$in})");
        $stmt->execute($docIds);
    }

    $penomoranIds = array_values(array_unique(array_filter(array_map('intval', $penomoranIds), static fn (int $id): bool => $id > 0)));
    if ($penomoranIds !== []) {
        $in = implode(',', array_fill(0, count($penomoranIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM penomoran_surat WHERE id_penomoran IN ({$in})");
        $stmt->execute($penomoranIds);
    }

    // Defensive cleanup for year 2098 test fixtures
    $pdo->exec("DELETE FROM doc_signers WHERE id_doc IN (SELECT id_doc FROM documents WHERE tgl_surat >= '2098-01-01' AND tgl_surat < '2099-01-01')");
    $pdo->exec("DELETE FROM documents WHERE tgl_surat >= '2098-01-01' AND tgl_surat < '2099-01-01'");
    $pdo->exec("DELETE FROM penomoran_surat WHERE tanggal >= '2098-01-01' AND tanggal < '2099-01-01'");

    foreach ($filePaths as $path) {
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}

/**
 * Dispatch a route in an isolated subprocess to verify real HTTP status code and rendered output.
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string}
 */
function dispatchArsipRoute(string $role, int $userId, array $get, string $method = 'GET', array $post = []): array
{
    $marker = '__ESAR_ARSIP_HTTP_STATUS__:';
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
        throw new RuntimeException('Failed to spawn PHP subprocess for Arsip RBAC test.');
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

$tests['test_surat_masuk_does_not_require_penomoran'] = static function (): void {
    assertTrue(class_exists('DocumentModel'), 'DocumentModel class must exist');
    assertTrue(class_exists('RetentionService'), 'RetentionService class must exist');

    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $docIds = [];
    $files = [];

    try {
        $countBefore = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        $pdf = createTempArchivePdf('SM_TEST');
        $files[] = $pdf['path'];

        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'EXT-2098/001/BMKG',
            'tgl_surat' => '2098-01-10',
            'tgl_terima' => '2098-01-12',
            'asal_surat' => 'Stasiun Meteorologi Maritim Kendari',
            'judul' => 'Peringatan Dini Cuaca Ekstrem 2098',
            'kode_klasifikasi' => 'ADM.01',
            'waktu_retensi' => '5 Tahun',
            'file_path' => $pdf['filename'],
            'visibility' => 'public',
        ], 1);
        $docIds[] = $docId;

        assertTrue($docId > 0, 'createSuratMasuk must return inserted id_doc');
        $countAfter = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        assertSame($countBefore, $countAfter, 'Surat Masuk must not modify penomoran_surat table');

        $saved = $docModel->find($docId);
        assertTrue(is_array($saved), 'Saved Surat Masuk must be retrievable');
        assertSame('Surat Masuk', $saved['kategori'], 'kategori must be Surat Masuk');
        assertSame('EXT-2098/001/BMKG', $saved['nomor_surat'], 'Manual sender number must be stored verbatim');
        assertSame('2098-01-12', $saved['tgl_terima'], 'tgl_terima must be saved');
        assertSame('Stasiun Meteorologi Maritim Kendari', $saved['asal_surat'], 'asal_surat must be saved');
        assertSame($pdf['hash'], $saved['file_hash'], 'SHA-256 file_hash must match PDF contents');
        assertSame('2103-01-10', $saved['tgl_retensi'], '5 Tahun retention from tgl_surat 2098-01-10 must equal 2103-01-10');
        assertSame('aktif', $saved['status_retensi'], 'Future retention doc must start aktif');
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, [], $files);
    }
};

$tests['test_internal_archive_marks_penomoran_used'] = static function (): void {
    assertTrue(class_exists('DocumentModel'), 'DocumentModel class must exist');
    assertTrue(class_exists('DocSignerModel'), 'DocSignerModel class must exist');
    assertTrue(class_exists('PenomoranModel'), 'PenomoranModel class must exist');

    $pdo = Database::pdo();
    $penomoranModel = new PenomoranModel($pdo);
    $docModel = new DocumentModel($pdo);
    $signerModel = new DocSignerModel($pdo);
    $pejabatList = (new PejabatModel($pdo))->all(true);

    $docIds = [];
    $penIds = [];
    $files = [];

    try {
        $gen = $penomoranModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2098-03-15',
            'perihal' => 'Uji SPRIN Arsip Mode 1',
            'tujuan_surat' => 'Tim Rescue',
        ], 1);
        $idPen = (int) $gen['id_penomoran'];
        $penIds[] = $idPen;
        assertSame('belum', $gen['status_terpakai'], 'Newly generated penomoran must start belum');

        $pdf = createTempArchivePdf('SPRIN_TEST');
        $files[] = $pdf['path'];

        $pejabatIds = [];
        if ($pejabatList !== []) {
            $pejabatIds[] = (int) $pejabatList[0]['id_pejabat'];
        }

        $docId = $docModel->createFromPenomoran([
            'judul' => 'SPRIN Uji Arsip Mode 1',
            'tgl_surat' => '2098-03-15',
            'waktu_retensi' => '10 Tahun',
            'file_path' => $pdf['filename'],
            'pejabat_ttd' => $pejabatIds,
        ], $idPen, 1);
        $docIds[] = $docId;

        $penAfter = $penomoranModel->find($idPen);
        assertTrue(is_array($penAfter), 'Penomoran row must still exist');
        assertSame('sudah', $penAfter['status_terpakai'], 'penomoran_surat.status_terpakai must become sudah');

        $doc = $docModel->find($docId);
        assertTrue(is_array($doc), 'Created Mode 1 archive must exist');
        assertSame((string) $gen['nomor_surat'], $doc['nomor_surat'], 'nomor_surat must match penomoran_surat');
        assertSame('Surat Perintah', $doc['kategori'], 'kategori must match penomoran_surat');
        assertSame($pdf['hash'], $doc['file_hash'], 'SHA-256 file_hash must be populated');
        assertSame(64, strlen((string) $doc['file_hash']), 'SHA-256 file_hash must be 64 hex chars');

        if ($pejabatIds !== []) {
            $signers = $signerModel->listByDoc($docId);
            assertSame(1, count($signers), 'Expected 1 pending signer attached');
            assertSame('pending', $signers[0]['status'], 'Attached signer status must be pending');
        }

        // Reusing already-used penomoran must fail
        $reusedRejected = false;
        try {
            $docModel->createFromPenomoran([
                'judul' => 'Duplicate SPRIN',
                'file_path' => $pdf['filename'],
            ], $idPen, 1);
        } catch (InvalidArgumentException) {
            $reusedRejected = true;
        }
        assertTrue($reusedRejected, 'Reusing an already-used id_penomoran must throw InvalidArgumentException');
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, $penIds, $files);
    }
};

$tests['test_retention_auto_moves_expired_to_inaktif'] = static function (): void {
    assertTrue(class_exists('RetentionService'), 'RetentionService class must exist');
    assertTrue(class_exists('DocumentModel'), 'DocumentModel class must exist');

    $pdo = Database::pdo();
    $retention = new RetentionService($pdo);
    $docModel = new DocumentModel($pdo);
    $tz = new DateTimeZone(APP_TIMEZONE);
    $today = new DateTimeImmutable('today', $tz);
    $yesterdayStr = $today->modify('-1 day')->format('Y-m-d');
    $tomorrowStr = $today->modify('+1 day')->format('Y-m-d');

    $docIds = [];
    $files = [];

    try {
        $pdf1 = createTempArchivePdf('RET_EXP');
        $pdf2 = createTempArchivePdf('RET_PERM');
        $pdf3 = createTempArchivePdf('RET_FUT');
        $files[] = $pdf1['path'];
        $files[] = $pdf2['path'];
        $files[] = $pdf3['path'];

        $ins = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, asal_surat, nomor_surat, tgl_surat, kategori, kode_klasifikasi, visibility, file_path, file_hash, tgl_retensi, status_retensi)
             VALUES (1, ?, 'Unit Uji', ?, '2098-02-01', 'Surat Masuk', 'ADM.01', 'public', ?, ?, ?, 'aktif')"
        );

        $ins->execute(['Doc Expired', 'TEST-RET-EXP-2098', $pdf1['filename'], $pdf1['hash'], $yesterdayStr]);
        $expiredId = (int) $pdo->lastInsertId();
        $docIds[] = $expiredId;

        $ins->execute(['Doc Permanen', 'TEST-RET-PERM-2098', $pdf2['filename'], $pdf2['hash'], null]);
        $permId = (int) $pdo->lastInsertId();
        $docIds[] = $permId;

        $ins->execute(['Doc Future', 'TEST-RET-FUT-2098', $pdf3['filename'], $pdf3['hash'], $tomorrowStr]);
        $futureId = (int) $pdo->lastInsertId();
        $docIds[] = $futureId;

        $moved = $retention->syncExpired();
        assertTrue($moved >= 1, 'syncExpired() must move at least the expired test document');

        $expiredRow = $docModel->find($expiredId);
        $permRow = $docModel->find($permId);
        $futureRow = $docModel->find($futureId);

        assertSame('inaktif', $expiredRow['status_retensi'] ?? null, 'Document with tgl_retensi = yesterday must become inaktif');
        assertSame('aktif', $permRow['status_retensi'] ?? null, 'Permanen document (tgl_retensi = NULL) must remain aktif');
        assertSame('aktif', $futureRow['status_retensi'] ?? null, 'Document with future tgl_retensi must remain aktif');

        // Extend expired doc back to aktif via 3 Tahun, Permanen, and custom YYYY-MM-DD
        assertTrue($retention->extendRetention($expiredId, '3 Tahun'), 'extendRetention 3 Tahun must return true');
        $afterExtend = $docModel->find($expiredId);
        assertSame('aktif', $afterExtend['status_retensi'] ?? null, 'Extended document must return to aktif');
        assertSame($today->modify('+3 years')->format('Y-m-d'), $afterExtend['tgl_retensi'] ?? null, 'Extended date must be +3 years WITA');

        assertTrue($retention->extendRetention($expiredId, 'Permanen'), 'extendRetention Permanen must return true');
        $afterPerm = $docModel->find($expiredId);
        assertSame(null, $afterPerm['tgl_retensi'], 'Permanen extension must set tgl_retensi NULL');
        assertSame('aktif', $afterPerm['status_retensi'] ?? null, 'Permanen extension must be aktif');

        assertTrue($retention->extendRetention($expiredId, '2098-12-31'), 'extendRetention custom date must return true');
        $afterCustom = $docModel->find($expiredId);
        assertSame('2098-12-31', $afterCustom['tgl_retensi'] ?? null, 'Custom extension must store exact date');
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, [], $files);
    }
};

$tests['test_yearly_matrix_counts_all_categories'] = static function (): void {
    assertTrue(class_exists('DocumentModel'), 'DocumentModel class must exist');

    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $penModel = new PenomoranModel($pdo);
    $docIds = [];
    $penIds = [];
    $files = [];

    cleanupArsipTestArtifacts($pdo, [], [], []);
    try {
        $pdfSm = createTempArchivePdf('MAT_SM');
        $pdfSprin = createTempArchivePdf('MAT_SPRIN');
        $files[] = $pdfSm['path'];
        $files[] = $pdfSprin['path'];

        $idSm = $docModel->createSuratMasuk([
            'nomor_surat' => 'SM-2098/JAN/001',
            'tgl_surat' => '2098-01-15',
            'tgl_terima' => '2098-01-16',
            'asal_surat' => 'Basarnas Pusat',
            'judul' => 'Surat Masuk Matriks Jan 2098',
            'kode_klasifikasi' => 'ADM.01',
            'waktu_retensi' => '5 Tahun',
            'file_path' => $pdfSm['filename'],
        ], 1);
        $docIds[] = $idSm;

        $genSprin = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2098-03-20',
            'perihal' => 'SPRIN Matriks Mar 2098',
            'tujuan_surat' => 'Rescuer',
        ], 1);
        $penIds[] = (int) $genSprin['id_penomoran'];

        $idSprin = $docModel->createFromPenomoran([
            'judul' => 'SPRIN Matriks Mar 2098',
            'tgl_surat' => '2098-03-20',
            'waktu_retensi' => 'Permanen',
            'file_path' => $pdfSprin['filename'],
        ], (int) $genSprin['id_penomoran'], 1);
        $docIds[] = $idSprin;

        $matrix = $docModel->yearlyMatrix(2098);
        assertTrue(isset($matrix['categories'], $matrix['months'], $matrix['totals']), 'Matrix must contain categories, months, totals');
        assertTrue(in_array('Surat Masuk', $matrix['categories'], true), 'Matrix categories must include Surat Masuk');
        assertTrue(in_array('Surat Perintah', $matrix['categories'], true), 'Matrix categories must include Surat Perintah');
        assertSame(1, $matrix['months'][1]['Surat Masuk'] ?? null, 'Month 1 Surat Masuk must be 1');
        assertSame(1, $matrix['months'][3]['Surat Perintah'] ?? null, 'Month 3 Surat Perintah must be 1');
        assertSame(2, $matrix['totals']['grand_total'] ?? null, 'totals.grand_total must be 2');
        assertSame(2, $matrix['grand_total'] ?? null, 'grand_total must be 2');
        assertSame(1, $matrix['totals']['by_category']['Surat Masuk'] ?? null, 'Category total for Surat Masuk must be 1');
        assertSame(1, $matrix['totals']['by_category']['Surat Perintah'] ?? null, 'Category total for Surat Perintah must be 1');
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, $penIds, $files);
    }
};

$tests['test_replace_pdf_resets_signed_signers_and_preserves_pejabat'] = static function (): void {
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $penModel = new PenomoranModel($pdo);
    $signerModel = new DocSignerModel($pdo);
    $pejabatList = (new PejabatModel($pdo))->all(true);
    assertTrue(count($pejabatList) >= 1, 'Need at least 1 active pejabat for signer reset test');

    $signedPejabatId = (int) $pejabatList[0]['id_pejabat'];
    $extraPendingId = count($pejabatList) >= 2 ? (int) $pejabatList[1]['id_pejabat'] : 0;
    $docIds = [];
    $penIds = [];
    $files = [];
    $signedFilePath = '';

    try {
        $oldPdf = createTempArchivePdf('REP_OLD');
        $newPdf = createTempArchivePdf('REP_NEW');
        $files[] = $oldPdf['path'];
        $files[] = $newPdf['path'];

        $signedDir = UPLOADS_DIR . '/doc_signed';
        if (!is_dir($signedDir)) {
            mkdir($signedDir, 0755, true);
        }
        $signedFilePath = $signedDir . '/SIGNED_' . $oldPdf['filename'];
        file_put_contents($signedFilePath, "%PDF-1.4\n%%EOF\n");
        $files[] = $signedFilePath;

        $gen = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2098-04-01',
            'perihal' => 'Uji Reset Signer Setelah Ganti PDF',
        ], 1);
        $penIds[] = (int) $gen['id_penomoran'];

        $docId = $docModel->createFromPenomoran([
            'judul' => 'Uji Reset Signer Setelah Ganti PDF',
            'tgl_surat' => '2098-04-01',
            'waktu_retensi' => '5 Tahun',
            'file_path' => $oldPdf['filename'],
            'pejabat_ttd' => [$signedPejabatId],
        ], (int) $gen['id_penomoran'], 1);
        $docIds[] = $docId;

        // Simulate completed QR signature on old PDF
        $pdo->prepare(
            "UPDATE doc_signers
             SET status = 'signed', qr_token = 'tok_old_2098', posisi_x = 120, posisi_y = 240, halaman = 2, signed_at = '2098-04-03 10:00:00'
             WHERE id_doc = ? AND id_pejabat = ?"
        )->execute([$docId, $signedPejabatId]);
        $pdo->prepare("UPDATE documents SET signed_file_hash = ? WHERE id_doc = ?")
            ->execute([str_repeat('a', 64), $docId]);

        // Simulate edit.php submission: disabled checkbox omits $signedPejabatId from pejabat_ttd
        $submittedPending = $extraPendingId > 0 ? [$extraPendingId] : [];
        $updated = $docModel->update($docId, [
            'file_path' => $newPdf['filename'],
            'pejabat_ttd' => $submittedPending,
        ]);
        assertTrue($updated, 'DocumentModel::update must return true on PDF replacement');

        $docAfter = $docModel->find($docId);
        assertTrue(is_array($docAfter), 'Updated document must be retrievable');
        assertSame($newPdf['hash'], $docAfter['file_hash'], 'file_hash must update to new PDF SHA-256');
        assertSame(null, $docAfter['signed_file_hash'], 'signed_file_hash must reset to NULL');
        assertTrue(!is_file($oldPdf['path']), 'Old original PDF must be unlinked');
        assertTrue(!is_file($signedFilePath), 'Old signed PDF must be unlinked');

        $signersAfter = $signerModel->listByDoc($docId);
        $byPejabat = [];
        foreach ($signersAfter as $s) {
            $byPejabat[(int) $s['id_pejabat']] = $s;
        }
        assertTrue(isset($byPejabat[$signedPejabatId]), 'Previously-signed pejabat must be preserved even when omitted from POST pejabat_ttd');
        assertSame('pending', $byPejabat[$signedPejabatId]['status'], 'Previously-signed signer must reset to pending');
        assertSame(null, $byPejabat[$signedPejabatId]['qr_token'], 'qr_token must reset to NULL');
        assertSame(0.0, (float) $byPejabat[$signedPejabatId]['posisi_x'], 'posisi_x must reset to 0');
        assertSame(0.0, (float) $byPejabat[$signedPejabatId]['posisi_y'], 'posisi_y must reset to 0');
        assertSame(1, (int) $byPejabat[$signedPejabatId]['halaman'], 'halaman must reset to 1');
        assertSame(null, $byPejabat[$signedPejabatId]['signed_at'], 'signed_at must reset to NULL');
        if ($extraPendingId > 0) {
            assertTrue(isset($byPejabat[$extraPendingId]), 'Newly checked pending signer must also be saved');
            assertSame('pending', $byPejabat[$extraPendingId]['status'], 'Newly checked signer must be pending');
        }
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, $penIds, $files);
    }
};

$tests['test_lainnya_filter_excludes_surat_masuk_and_master_jenis'] = static function (): void {
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $docIds = [];
    $files = [];

    cleanupArsipTestArtifacts($pdo, [], [], []);
    try {
        $p1 = createTempArchivePdf('LAIN_SM');
        $p2 = createTempArchivePdf('LAIN_ND');
        $p3 = createTempArchivePdf('LAIN_LEG');
        $files = [$p1['path'], $p2['path'], $p3['path']];

        $ins = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, asal_surat, nomor_surat, tgl_surat, kategori, kode_klasifikasi, visibility, file_path, file_hash, tgl_retensi, status_retensi)
             VALUES (1, ?, 'Unit Uji', ?, '2098-06-01', ?, 'ADM.01', 'public', ?, ?, NULL, 'aktif')"
        );

        $ins->execute(['Doc Surat Masuk Uji', 'LAIN-SM-2098', 'Surat Masuk', $p1['filename'], $p1['hash']]);
        $docIds[] = (int) $pdo->lastInsertId();

        $ins->execute(['Doc Nota Dinas Uji', 'LAIN-ND-2098', 'Nota Dinas', $p2['filename'], $p2['hash']]);
        $docIds[] = (int) $pdo->lastInsertId();

        $ins->execute(['Doc Legacy Lain Uji', 'LAIN-LEG-2098', 'Dokumen Lain', $p3['filename'], $p3['hash']]);
        $legacyId = (int) $pdo->lastInsertId();
        $docIds[] = $legacyId;

        $rows = $docModel->listByFilter([
            'tahun' => 2098,
            'kategori' => 'Lainnya',
        ]);
        $foundIds = array_map(static fn (array $r): int => (int) $r['id_doc'], $rows);
        assertSame([$legacyId], $foundIds, 'kategori=Lainnya must return ONLY Dokumen Lain, excluding Surat Masuk and Nota Dinas');
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, [], $files);
    }
};

$tests['test_rbac_arsip_blocks_kepegawaian_and_keuangan'] = static function (): void {
    $restrictedPages = [
        'input_arsip',
        'data_dokumen',
        'surat_arsip',
        'edit_dokumen',
        'arsip_aktif',
        'arsip_inaktif',
        'laporan',
        'laporan_arsip',
        'cetak_laporan_arsip',
        'cetak_laporan_tahunan',
    ];
    foreach (['kepegawaian', 'keuangan'] as $role) {
        foreach ($restrictedPages as $page) {
            $res = dispatchArsipRoute($role, 99, ['page' => $page, 'id' => 1], 'GET');
            assertSame(403, $res['status'], "Role {$role} must get HTTP 403 on page={$page}");
        }
        foreach (['arsip_store', 'arsip_update', 'arsip_delete', 'arsip_bulk_delete', 'arsip_bulk_zip', 'arsip_extend_retention'] as $action) {
            $res = dispatchArsipRoute($role, 99, ['action' => $action], 'POST', ['id_doc' => 1]);
            assertSame(403, $res['status'], "Role {$role} must get HTTP 403 on action={$action}");
        }
    }

    // Smoke-test admin access renders HTTP 200 without raw uploads/ links
    foreach (['input_arsip', 'data_dokumen', 'arsip_aktif', 'arsip_inaktif', 'laporan', 'laporan_arsip', 'cetak_laporan_arsip', 'cetak_laporan_tahunan'] as $page) {
        $res = dispatchArsipRoute('admin', 2, ['page' => $page, 'tahun' => 2098], 'GET');
        assertSame(200, $res['status'], "Role admin must get HTTP 200 on page={$page} (stderr: {$res['stderr']})");
        assertTrue(!str_contains($res['body'], 'uploads/doc_asli/'), "Page={$page} must not leak raw uploads/doc_asli/ URLs");
        assertTrue(!str_contains($res['body'], 'uploads/doc_signed/'), "Page={$page} must not leak raw uploads/doc_signed/ URLs");
    }
};

$tests['test_delete_archive_releases_penomoran_and_allows_delete'] = static function (): void {
    $pdo = Database::pdo();
    $penModel = new PenomoranModel($pdo);
    $docModel = new DocumentModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);

    $docIds = [];
    $penIds = [];
    $files = [];

    try {
        // 1. Mode 1 archive stores id_penomoran & blocks penomoran_delete while archive exists
        $gen1 = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2098-06-10',
            'perihal' => 'Uji Hapus Arsip Lepas Penomoran 1',
        ], $adminId);
        $penId1 = (int) $gen1['id_penomoran'];
        $penIds[] = $penId1;

        $pdf1 = createTempArchivePdf('REL_PEN1');
        $files[] = $pdf1['path'];
        $docId1 = $docModel->createFromPenomoran([
            'judul' => 'Arsip Uji Lepas Nomor 1',
            'tgl_surat' => '2098-06-10',
            'waktu_retensi' => '5 Tahun',
            'file_path' => $pdf1['filename'],
        ], $penId1, $adminId);
        $docIds[] = $docId1;

        $savedDoc1 = $docModel->find($docId1);
        assertSame($penId1, (int) ($savedDoc1['id_penomoran'] ?? 0), 'createFromPenomoran must store documents.id_penomoran');
        assertSame('sudah', (string) ($penModel->find($penId1)['status_terpakai'] ?? ''), 'status_terpakai must be sudah while archived');
        assertTrue($penModel->isReferencedInDocuments($penId1, (string) $gen1['nomor_surat']), 'isReferencedInDocuments must be true while archived');

        $delBlocked = dispatchArsipRoute('administrator', $adminId, ['action' => 'penomoran_delete'], 'POST', [
            'id_penomoran' => (string) $penId1,
        ]);
        assertTrue(in_array($delBlocked['status'], [200, 302], true), "Expected 200/302 on blocked delete, got {$delBlocked['status']}");
        assertTrue($penModel->find($penId1) !== null, 'Penomoran must NOT be deleted while linked archive exists');

        // 2. Deleting archive via deleteWithFiles() resets status_terpakai = 'belum' and allows penomoran_delete
        assertSame(true, $docModel->deleteWithFiles($docId1), 'deleteWithFiles must return true');
        $penAfterDel = $penModel->find($penId1);
        assertTrue(is_array($penAfterDel), 'Penomoran row must still exist after archive delete');
        assertSame('belum', (string) ($penAfterDel['status_terpakai'] ?? ''), 'Deleting archive must reset status_terpakai back to belum');
        assertTrue(!$penModel->isReferencedInDocuments($penId1, (string) $gen1['nomor_surat']), 'isReferencedInDocuments must be false after archive delete');

        $unusedIds = array_map(static fn (array $r): int => (int) $r['id_penomoran'], $penModel->listUnused());
        assertTrue(in_array($penId1, $unusedIds, true), 'Released penomoran must reappear in listUnused()');

        $delOk = dispatchArsipRoute('administrator', $adminId, ['action' => 'penomoran_delete'], 'POST', [
            'id_penomoran' => (string) $penId1,
        ]);
        assertTrue(in_array($delOk['status'], [200, 302], true), "Expected 200/302 on released delete, got {$delOk['status']}");
        assertSame(null, $penModel->find($penId1), 'Released penomoran MUST be deletable via PenomoranController::delete()');

        // 3. Legacy document row (id_penomoran IS NULL, linked only by nomor_surat across collations)
        $gen2 = $penModel->generate([
            'kategori' => 'Surat Keputusan',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2098-06-11',
            'perihal' => 'Uji Legacy Null id_penomoran',
        ], $adminId);
        $penId2 = (int) $gen2['id_penomoran'];
        $penIds[] = $penId2;
        $penModel->markUsed($penId2);

        $pdf2 = createTempArchivePdf('REL_LEG');
        $files[] = $pdf2['path'];
        $insLeg = $pdo->prepare(
            "INSERT INTO documents (id_user, id_penomoran, judul, nomor_surat, tgl_surat, kategori, kode_klasifikasi, visibility, file_path, file_hash, tgl_retensi, status_retensi)
             VALUES (?, NULL, ?, ?, '2098-06-11', 'Surat Keputusan', 'ADM.01', 'public', ?, ?, '2103-06-11', 'aktif')"
        );
        $insLeg->execute([$adminId, 'Legacy SK Doc', (string) $gen2['nomor_surat'], $pdf2['filename'], $pdf2['hash']]);
        $legacyDocId = (int) $pdo->lastInsertId();
        $docIds[] = $legacyDocId;

        assertSame(true, $docModel->deleteWithFiles($legacyDocId), 'Legacy deleteWithFiles must succeed without collation error');
        assertSame('belum', (string) ($penModel->find($penId2)['status_terpakai'] ?? ''), 'Deleting legacy archive must reset status_terpakai back to belum');

        // 4. Editing archive nomor_surat via DocumentModel::update() detaches id_penomoran and releases old penomoran
        $gen3 = $penModel->generate([
            'kategori' => 'Surat Keluar',
            'sifat_surat' => 'B',
            'kode_klasifikasi' => 'ADM.01',
            'tanggal' => '2098-06-12',
            'perihal' => 'Uji Edit Nomor Lepas Penomoran',
            'tujuan_surat' => 'Kepala Biro',
        ], $adminId);
        $penId3 = (int) $gen3['id_penomoran'];
        $penIds[] = $penId3;

        $pdf3 = createTempArchivePdf('REL_UPD');
        $files[] = $pdf3['path'];
        $docId3 = $docModel->createFromPenomoran([
            'judul' => 'Arsip Uji Edit Nomor',
            'tgl_surat' => '2098-06-12',
            'waktu_retensi' => '5 Tahun',
            'file_path' => $pdf3['filename'],
        ], $penId3, $adminId);
        $docIds[] = $docId3;

        assertSame('sudah', (string) ($penModel->find($penId3)['status_terpakai'] ?? ''), 'Penomoran 3 must be sudah before edit');
        assertSame(true, $docModel->update($docId3, ['nomor_surat' => 'MANUAL-OVERRIDE-2098/001']), 'update() changing nomor_surat must succeed');

        $updatedDoc3 = $docModel->find($docId3);
        assertSame(null, $updatedDoc3['id_penomoran'] ?? null, 'Changing nomor_surat must clear documents.id_penomoran');
        assertSame('belum', (string) ($penModel->find($penId3)['status_terpakai'] ?? ''), 'Changing nomor_surat must release old penomoran back to belum');
    } finally {
        cleanupArsipTestArtifacts($pdo, $docIds, $penIds, $files);
    }
};

$tests['test_buku_registrasi_tab_cetak_and_xlsx_autofilter'] = static function (): void {
    $pdo = Database::pdo();
    $docIds = [];
    $penIds = [];
    $files = [];
    $tmpXlsx = '';

    try {
        // Seed 1 SK document & 1 unused SK penomoran in year 2096
        $fname = 'reg_sk_' . bin2hex(random_bytes(4)) . '.pdf';
        $absPdf = UPLOADS_DIR . '/doc_asli/' . $fname;
        file_put_contents($absPdf, "%PDF-1.4\n%%EOF\n");
        $files[] = $absPdf;

        $pdo->prepare(
            "INSERT INTO documents (judul, nomor_surat, tgl_surat, tgl_terima, kategori, kode_klasifikasi, jumlah_lembar, file_path, file_hash, status_retensi)
             VALUES ('Penetapan Tim Uji Registrasi', 'SK-01/KU.04/I/SARKDI-2096', '2096-01-02', '2096-01-01', 'Surat Keputusan', 'KU.04', 4, ?, ?, 'aktif')"
        )->execute([$fname, hash('sha256', 'reg_sk')]);
        $docIds[] = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, kategori, kode_klasifikasi, nomor_urut, status_terpakai)
             VALUES ('SK-02/KU.04/I/SARKDI-2096', '2096-01-05', 'SK Belum Diarsipkan Uji', 'Surat Keputusan', 'KU.04', 2, 'belum')"
        )->execute();
        $penIds[] = (int) $pdo->lastInsertId();

        // Tab buku_registrasi & cetak_buku_registrasi via subprocess
        $tabRes = dispatchArsipRoute('admin', 1, ['page' => 'laporan_arsip', 'tab' => 'buku_registrasi', 'tahun' => '2096', 'jenis_surat' => 'Surat Keputusan', 'include_belum_arsip' => '1']);
        assertSame(200, $tabRes['status'], 'Tab buku_registrasi must return 200');
        assertTrue(str_contains($tabRes['body'], 'DAFTAR REGISTRASI SURAT KEPUTUSAN'), 'Tab must render Daftar Registrasi title');
        assertTrue(str_contains($tabRes['body'], 'SK-01/KU.04/I/SARKDI-2096'), 'Tab must show archived SK');
        assertTrue(str_contains($tabRes['body'], 'SK-02/KU.04/I/SARKDI-2096') && str_contains($tabRes['body'], 'Belum diarsipkan'), 'Tab must include unused penomoran when checked');

        $printRes = dispatchArsipRoute('admin', 1, ['page' => 'cetak_buku_registrasi', 'tahun' => '2096', 'jenis_surat' => 'Surat Keputusan', 'include_belum_arsip' => '1']);
        assertSame(200, $printRes['status'], 'cetak_buku_registrasi must return 200');
        assertTrue(str_contains($printRes['body'], 'DAFTAR REGISTRASI SURAT KEPUTUSAN') && str_contains($printRes['body'], 'text-left'), 'Print view must render title & left-aligned signature');

        // RBAC check
        $deniedRes = dispatchArsipRoute('keuangan', 1, ['page' => 'cetak_buku_registrasi', 'tahun' => '2096', 'jenis_surat' => 'Surat Keputusan']);
        assertSame(403, $deniedRes['status'], 'keuangan must get 403 on cetak_buku_registrasi');

        // Direct XLSX export & OOXML element ordering (<autoFilter> strictly after </sheetData> and before <mergeCells>)
        $tmpXlsx = sys_get_temp_dir() . '/test_buku_reg_' . bin2hex(random_bytes(4)) . '.xlsx';
        ArsipExcelExportService::buildBukuRegistrasi([
            ['no' => 1, 'tgl_terima' => '2096-01-01', 'nomor_surat' => 'SK-01/KU.04/I/SARKDI-2096', 'tgl_surat' => '2096-01-02', 'isi_ringkas' => 'Penetapan Tim Uji', 'jumlah' => 4, 'ket' => ''],
            ['no' => 2, 'tgl_terima' => '2096-01-05', 'nomor_surat' => 'SK-02/KU.04/I/SARKDI-2096', 'tgl_surat' => '2096-01-05', 'isi_ringkas' => 'SK Belum Diarsipkan', 'jumlah' => null, 'ket' => 'Belum diarsipkan'],
        ], 'SURAT KEPUTUSAN', ['nama_unit_kerja' => 'Kantor Pencarian dan Pertolongan Kelas A Kendari'], 2096, $tmpXlsx);

        assertTrue(is_file($tmpXlsx) && filesize($tmpXlsx) > 0, 'XLSX file must be created');
        $zip = new ZipArchive();
        assertSame(true, $zip->open($tmpXlsx), 'XLSX must open as valid ZIP');
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $posSheetDataEnd = strpos($sheetXml, '</sheetData>');
        $posAutoFilter = strpos($sheetXml, '<autoFilter ref="A5:G7"/>');
        $posMergeCells = strpos($sheetXml, '<mergeCells');
        assertTrue($posSheetDataEnd !== false && $posAutoFilter !== false && $posMergeCells !== false, 'sheet1.xml must contain sheetData, autoFilter, and mergeCells');
        assertTrue($posSheetDataEnd < $posAutoFilter && $posAutoFilter < $posMergeCells, 'OOXML element order must be sheetData < autoFilter < mergeCells');

        // JenisNaskahModel::listForArsipReport() excludes pengadaan-only & inactive non-Surat-Masuk types
        $jenisReport = array_column((new JenisNaskahModel($pdo))->listForArsipReport(), 'nama_jenis');
        assertTrue(in_array('Surat Keputusan', $jenisReport, true) && in_array('Surat Masuk', $jenisReport, true), 'listForArsipReport must include SK and Surat Masuk');
        assertTrue(!in_array('SPK', $jenisReport, true) && !in_array('SPPBJ', $jenisReport, true), 'listForArsipReport must exclude unused pengadaan types');
    } finally {
        if ($tmpXlsx !== '' && is_file($tmpXlsx)) {
            @unlink($tmpXlsx);
        }
        cleanupArsipTestArtifacts($pdo, $docIds, $penIds, $files);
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
        echo "FAIL: {$name} -> {$e->getMessage()}\n";
        $failed++;
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
