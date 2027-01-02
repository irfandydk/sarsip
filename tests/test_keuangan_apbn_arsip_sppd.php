<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/bootstrap.php';
require_once SARSIP_ROOT . '/models/AppSettingModel.php';
require_once SARSIP_ROOT . '/models/MasterMakModel.php';
require_once SARSIP_ROOT . '/models/SptjmModel.php';
require_once SARSIP_ROOT . '/models/SppdArsipModel.php';
require_once SARSIP_ROOT . '/models/SppdModel.php';
require_once SARSIP_ROOT . '/services/PdfToolService.php';
require_once SARSIP_ROOT . '/controllers/FileViewController.php';

use setasign\Fpdi\Fpdi;

function makeTempPdf(string $label, int $pages = 1): string
{
    $pdf = new FPDF();
    for ($i = 1; $i <= $pages; $i++) {
        $pdf->AddPage('P', 'A4');
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 12, "{$label} - Page {$i}");
    }
    $path = tempnam(sys_get_temp_dir(), 'esar_tpdf_') . '.pdf';
    $pdf->Output('F', $path);
    return $path;
}

function makeTempPng(int $w = 120, int $h = 80): string
{
    $im = imagecreatetruecolor($w, $h);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    $trans = imagecolorallocatealpha($im, 255, 255, 255, 100);
    imagefill($im, 0, 0, $trans);
    $red = imagecolorallocate($im, 234, 88, 12);
    imagefilledrectangle($im, 10, 10, $w - 10, $h - 10, $red);
    $path = tempnam(sys_get_temp_dir(), 'esar_tpng_') . '.png';
    imagepng($im, $path);
    return $path;
}

function makeTempJpg(int $w = 100, int $h = 140): string
{
    $im = imagecreatetruecolor($w, $h);
    $bg = imagecolorallocate($im, 16, 185, 129);
    imagefill($im, 0, 0, $bg);
    $path = tempnam(sys_get_temp_dir(), 'esar_tjpg_') . '.jpg';
    imagejpeg($im, $path, 85);
    return $path;
}

$pdo = Database::pdo();
$sppdModel = new SppdModel($pdo);
$arsipModel = new SppdArsipModel($pdo);
$pdfTool = new PdfToolService();

$marker = 'TARSIP_' . bin2hex(random_bytes(3));
$tempFiles = [];
$createdSppdIds = [];
$createdDocId = 0;
$createdDocFile = '';

try {
    // Fetch role user IDs & reference records
    $users = [];
    foreach ($pdo->query('SELECT id_user, role FROM users')->fetchAll() as $u) {
        $users[(string) $u['role']] = ['id_user' => (int) $u['id_user'], 'role' => (string) $u['role']];
    }
    foreach (['administrator', 'admin', 'kepegawaian', 'keuangan'] as $r) {
        assertTrue(isset($users[$r]), "Missing user for role {$r}");
    }
    $makId = (int) $pdo->query('SELECT id_mak FROM master_akun_mak ORDER BY id_mak ASC LIMIT 1')->fetchColumn();
    $pegId = (int) $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn();
    $pejId = (int) $pdo->query('SELECT id_pejabat FROM pejabat ORDER BY id_pejabat ASC LIMIT 1')->fetchColumn();
    assertTrue($makId > 0 && $pegId > 0 && $pejId > 0, 'Base reference rows (mak/pegawai/pejabat) must exist');

    // 1. Mekanisme normalization & validation
    assertSame(null, SppdModel::normalizeMekanisme(''), 'Empty mekanisme must normalize to null');
    assertSame('ls_pegawai', SppdModel::normalizeMekanisme('LS_PEGAWAI'), 'Uppercase valid mekanisme must normalize');
    $invalidRejected = false;
    try {
        SppdModel::normalizeMekanisme('cash_illegal');
    } catch (InvalidArgumentException) {
        $invalidRejected = true;
    }
    assertTrue($invalidRejected, 'Invalid mekanisme must throw InvalidArgumentException');
    echo "[PASS] 1. Mekanisme pembayaran normalization & validation verified\n";

    // 2. Create draft trip & ensure archive upload is rejected for non-selesai
    $draftTripId = $sppdModel->saveWithPeserta([
        'jenis_spd' => 'mandiri',
        'kategori_kegiatan' => 'jaldis_umum',
        'nomor_spt' => "SPT-DRF-{$marker}",
        'tgl_spt' => '2097-04-01',
        'maksud_perjalanan' => "Test Draft {$marker}",
        'tempat_berangkat' => 'Kendari',
        'tempat_tujuan' => 'Baubau',
        'tgl_berangkat' => '2097-04-02',
        'tgl_kembali' => '2097-04-03',
        'id_mak' => $makId,
        'id_pejabat_ppk' => $pejId,
        'id_pejabat_bendahara' => $pejId,
        'status' => 'draft',
        'mekanisme_pembayaran' => 'ls_pegawai',
    ], [[
        'id_pegawai' => $pegId,
        'peran' => 'utama',
        'ikut_biaya' => 1,
        'jumlah_hari' => 2,
        'uang_harian_satuan' => 250000,
    ]], $users['keuangan']['id_user']);
    $createdSppdIds[] = $draftTripId;

    $pdfDummy = makeTempPdf('DUMMY');
    $tempFiles[] = $pdfDummy;
    $rejectedDraft = false;
    try {
        $arsipModel->createFromLocalFile($draftTripId, ['jenis_dokumen' => 'sp2d'], $pdfDummy, 'dummy.pdf', $users['keuangan']['id_user']);
    } catch (InvalidArgumentException) {
        $rejectedDraft = true;
    }
    assertTrue($rejectedDraft, 'Uploading archive doc to draft SPPD must be rejected');

    // Prepare a linked Sprin PDF document
    $sprinStored = bin2hex(random_bytes(8)) . '.pdf';
    $docAsliDir = UPLOADS_DIR . '/doc_asli';
    if (!is_dir($docAsliDir)) {
        mkdir($docAsliDir, 0755, true);
    }
    copy($pdfDummy, $docAsliDir . '/' . $sprinStored);
    $createdDocFile = $docAsliDir . '/' . $sprinStored;
    $docStmt = $pdo->prepare(
        "INSERT INTO documents (id_user, judul, kategori, nomor_surat, tgl_surat, file_path, visibility, file_hash)
         VALUES (?, ?, 'Surat Perintah', ?, '2097-04-01', ?, 'private', ?)"
    );
    $docStmt->execute([
        $users['administrator']['id_user'],
        "Sprin Test {$marker}",
        "SPRIN-{$marker}",
        $sprinStored,
        hash('sha256', $marker),
    ]);
    $createdDocId = (int) $pdo->lastInsertId();

    // 3. Create selesai trip (+ auto SPTJM) & verify updateMekanismePembayaran keeps SPTJM locked intact
    $selesaiTripId = $sppdModel->saveWithPeserta([
        'jenis_spd' => 'mandiri',
        'kategori_kegiatan' => 'jaldis_umum',
        'id_doc' => $createdDocId,
        'nomor_spt' => "SPT-FIN-{$marker}",
        'tgl_spt' => '2097-05-01',
        'maksud_perjalanan' => "Test Selesai {$marker}",
        'tempat_berangkat' => 'Kendari',
        'tempat_tujuan' => 'Kolaka',
        'tgl_berangkat' => '2097-05-02',
        'tgl_kembali' => '2097-05-03',
        'id_mak' => $makId,
        'id_pejabat_ppk' => $pejId,
        'id_pejabat_bendahara' => $pejId,
        'status' => 'selesai',
        'mekanisme_pembayaran' => 'ls_pegawai',
    ], [[
        'id_pegawai' => $pegId,
        'peran' => 'utama',
        'ikut_biaya' => 1,
        'jumlah_hari' => 2,
        'uang_harian_satuan' => 300000,
    ]], $users['keuangan']['id_user']);
    $createdSppdIds[] = $selesaiTripId;

    $beforeDetail = $sppdModel->findDetail($selesaiTripId);
    assertTrue($beforeDetail !== null && $beforeDetail['sptjm'] !== null, 'Selesai trip must auto-issue SPTJM');
    $origSptjmNo = (string) $beforeDetail['sptjm']['nomor_sptjm'];
    $origTotal = (float) $beforeDetail['total_biaya'];

    assertTrue($sppdModel->updateMekanismePembayaran($selesaiTripId, 'gup_bendahara'), 'updateMekanismePembayaran must succeed on selesai trip');
    $afterDetail = $sppdModel->findDetail($selesaiTripId);
    assertSame('gup_bendahara', $afterDetail['mekanisme_pembayaran'], 'Mekanisme must update cleanly');
    assertSame($origSptjmNo, (string) $afterDetail['sptjm']['nomor_sptjm'], 'SPTJM number must remain untouched');
    assertSame($origTotal, (float) $afterDetail['total_biaya'], 'Total biaya must remain untouched');
    echo "[PASS] 2. Mekanisme update on selesai trip preserves locked SPTJM & nominal\n";

    // 4. Upload SPP -> SPM -> SP2D -> Bukti (PNG/JPG) -> Lainnya and verify SP2D-first canonical order
    $pdfSpp = makeTempPdf('SPP');
    $pdfSpm = makeTempPdf('SPM');
    $pdfSp2d = makeTempPdf('SP2D', 2);
    $pdfSppdDoc = makeTempPdf('SPPD_DOC');
    $pngBukti = makeTempPng();
    $jpgLain = makeTempJpg();
    array_push($tempFiles, $pdfSpp, $pdfSpm, $pdfSp2d, $pdfSppdDoc, $pngBukti, $jpgLain);

    $idSpp = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'spp', 'nomor_dokumen' => 'SPP-001'], $pdfSpp, 'spp.pdf', $users['keuangan']['id_user']);
    $idBukti = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'bukti_pendukung', 'judul' => 'Kuitansi PNG'], $pngBukti, 'bukti.png', $users['keuangan']['id_user']);
    $idSpm = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'spm', 'nomor_dokumen' => 'SPM-001'], $pdfSpm, 'spm.pdf', $users['keuangan']['id_user']);
    $idSp2d = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'sp2d', 'nomor_dokumen' => '260999888'], $pdfSp2d, 'sp2d.pdf', $users['keuangan']['id_user']);
    $idDocSppd = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'dokumen_sppd', 'judul' => 'SPPD Final'], $pdfSppdDoc, 'sppd.pdf', $users['keuangan']['id_user']);
    $idLain = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'lainnya', 'judul' => 'Foto JPG'], $jpgLain, 'foto.jpg', $users['keuangan']['id_user']);

    $list = $arsipModel->listBySppd($selesaiTripId);
    $jenisSeq = array_column($list, 'jenis_dokumen');
    assertSame(['sp2d', 'spm', 'spp', 'dokumen_sppd', 'bukti_pendukung', 'lainnya'], $jenisSeq, 'Default upload order must place SP2D first');

    // Spoofed MIME test
    $fakePdf = tempnam(sys_get_temp_dir(), 'esar_fake_') . '.pdf';
    file_put_contents($fakePdf, 'not a real pdf');
    $tempFiles[] = $fakePdf;
    $spoofRejected = false;
    try {
        $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'lainnya'], $fakePdf, 'fake.pdf', $users['keuangan']['id_user']);
    } catch (InvalidArgumentException) {
        $spoofRejected = true;
    }
    assertTrue($spoofRejected, 'Spoofed PDF MIME must be rejected');

    // Verify FileViewController RBAC for scope=sppd
    assertSame(403, FileViewController::authorizeAndResolve('sppd', $idSp2d, 'inline', null, null, $pdo)['status'], 'Guest must get 403 on scope=sppd');
    assertSame(403, FileViewController::authorizeAndResolve('sppd', $idSp2d, 'inline', null, $users['admin'], $pdo)['status'], 'Admin role must get 403 on scope=sppd');
    assertSame(403, FileViewController::authorizeAndResolve('sppd', $idSp2d, 'inline', null, $users['kepegawaian'], $pdo)['status'], 'Kepegawaian must get 403 on scope=sppd');
    assertSame(200, FileViewController::authorizeAndResolve('sppd', $idSp2d, 'inline', null, $users['keuangan'], $pdo)['status'], 'Keuangan must get 200 on scope=sppd');
    assertSame(200, FileViewController::authorizeAndResolve('sppd', $idSp2d, 'inline', null, $users['administrator'], $pdo)['status'], 'Administrator must get 200 on scope=sppd');
    assertSame(null, FileViewController::resolveSafePath('sppd', '../config/app.php'), 'Traversal on scope=sppd must return null');
    echo "[PASS] 3. Upload validation, SP2D-first ordering & FileViewController scope=sppd RBAC verified\n";

    // 5. Merge order with optional linked Sprin inserted right after SPP (before dokumen_sppd)
    $mergePaths = $arsipModel->buildOrderedMergePaths($afterDetail, true, $users['keuangan']);
    assertSame(7, count($mergePaths), 'Ordered merge paths must include 6 archive files + 1 linked Sprin');
    assertSame($createdDocFile, realpath($mergePaths[3]) ?: $mergePaths[3], 'Linked Sprin must sit at index 3 (after SP2D, SPM, SPP)');

    $mergedPdfPath = $pdfTool->mergeDocuments($mergePaths);
    $tempFiles[] = $mergedPdfPath;
    $head = (string) file_get_contents($mergedPdfPath, false, null, 0, 8);
    assertTrue(str_starts_with($head, '%PDF-'), 'Merged output must be a valid PDF');
    $probe = new Fpdi();
    $mergedPages = $probe->setSourceFile($mergedPdfPath);
    // SP2D(2) + SPM(1) + SPP(1) + Sprin(1) + SPPD_DOC(1) + PNG(1) + JPG(1) = 8 pages
    assertSame(8, $mergedPages, 'Merged PDF must contain exactly 8 pages in sequence');

    // Single-file merge support
    $singleMerged = $pdfTool->mergeDocuments([$pngBukti]);
    $tempFiles[] = $singleMerged;
    $probeSingle = new Fpdi();
    assertSame(1, $probeSingle->setSourceFile($singleMerged), 'Single-image mergeDocuments() must produce 1-page A4 PDF');
    echo "[PASS] 4. PdfToolService::mergeDocuments() mixed PDF+PNG+JPG+Sprin order (8 pages) verified\n";

    // 6. Custom reorder + cross-trip IDOR protection + subsequent SP2D still slots in front
    $arsipModel->reorder($selesaiTripId, [$idSpp, $idSp2d, $idSpm, $idDocSppd, $idBukti, $idLain]);
    $reordered = $arsipModel->listBySppd($selesaiTripId);
    assertSame([$idSpp, $idSp2d, $idSpm, $idDocSppd, $idBukti, $idLain], array_column($reordered, 'id_berkas'), 'Custom reorder must persist');

    $idorRejected = false;
    try {
        $arsipModel->reorder($selesaiTripId, [999999999]);
    } catch (InvalidArgumentException) {
        $idorRejected = true;
    }
    assertTrue($idorRejected, 'Foreign/invalid berkas ID in reorder() must be rejected');

    $idSp2dExtra = $arsipModel->createFromLocalFile($selesaiTripId, ['jenis_dokumen' => 'sp2d', 'judul' => 'SP2D Susulan'], $pdfSp2d, 'sp2d2.pdf', $users['keuangan']['id_user']);
    $afterExtra = $arsipModel->listBySppd($selesaiTripId);
    assertSame($idSp2dExtra, $afterExtra[0]['id_berkas'], 'New SP2D uploaded after custom reorder must slot at front (index 0) per K-L04');

    // 7. Pipeline summary & dashboardMetrics integration
    $pipeSum = $arsipModel->pipelineSummary(2097);
    assertSame(1, $pipeSum['total_selesai'], 'pipelineSummary(2097) total_selesai must be 1');
    assertSame(1, $pipeSum['stage_3'], 'pipelineSummary(2097) stage_3 must be 1');
    assertSame(100.0, (float) $pipeSum['pct_sp2d_terbit'], 'pct_sp2d_terbit must be 100.0');

    $metrics2097 = $sppdModel->dashboardMetrics(2097);
    assertTrue(isset($metrics2097['breakdown_mekanisme']['gup_bendahara']), 'dashboardMetrics must include breakdown_mekanisme');
    assertSame(1, $metrics2097['breakdown_mekanisme']['gup_bendahara']['jumlah'], 'gup_bendahara count must be 1');
    assertTrue(isset($metrics2097['total_pagu_efektif'], $metrics2097['pipeline_summary']), 'dashboardMetrics must expose pagu efektif & pipeline_summary');

    // 8. Delete trip cleans up physical files in uploads/sppd/
    $storedFiles = array_column($arsipModel->listBySppd($selesaiTripId), 'file_path');
    assertTrue($sppdModel->delete($selesaiTripId, true), 'Admin override delete must succeed');
    $createdSppdIds = array_filter($createdSppdIds, static fn (int $id): bool => $id !== $selesaiTripId);
    foreach ($storedFiles as $sf) {
        assertTrue(!is_file(UPLOADS_DIR . '/sppd/' . $sf), "Stored file {$sf} must be unlinked on trip delete");
    }
    echo "[PASS] 5. Reorder IDOR guard, pipelineSummary, dashboardMetrics & file cleanup verified\n";

    // 9. Static check on new JS files (zero innerHTML, zero native alert/confirm/prompt)
    foreach (['assets/js/keuangan_dashboard.js', 'assets/js/sppd_arsip.js', 'assets/js/sppd_detail.js', 'assets/js/doc_canvas_preview.js'] as $jsRel) {
        $js = (string) file_get_contents(SARSIP_ROOT . '/' . $jsRel);
        assertTrue(!str_contains($js, 'innerHTML'), "{$jsRel} must not use innerHTML");
        assertTrue(preg_match('/\b(?:window\.)?(alert|confirm|prompt)\s*\(/', $js) === 0, "{$jsRel} must not use native dialogs");
    }
    echo "[PASS] 6. Static XSS & dialog hygiene verified for new JS modules\n";

    // 10. HTTP/controller checks for the 8-point UX & document refinements
    $dispatchLocal = static function (string $role, int $uid, array $query): array {
        $root = SARSIP_ROOT;
        $code = 'define("SARSIP_ROOT", ' . var_export($root, true) . ');'
            . 'require_once SARSIP_ROOT . "/index.php";';
        $harness = '<?php '
            . 'ob_start();'
            . 'register_shutdown_function(static function () {'
            . '  $body = ob_get_clean();'
            . '  echo "\n__STATUS__" . http_response_code() . "\n" . $body;'
            . '});'
            . '$_SERVER["REQUEST_METHOD"] = "GET";'
            . '$_SERVER["REMOTE_ADDR"] = "127.0.0.1";'
            . '$_GET = ' . var_export($query, true) . ';'
            . 'define("SARSIP_ROOT", ' . var_export($root, true) . ');'
            . 'require_once SARSIP_ROOT . "/vendor/autoload.php";'
            . 'require_once SARSIP_ROOT . "/config/app.php";'
            . 'require_once SARSIP_ROOT . "/config/database.php";'
            . 'require_once SARSIP_ROOT . "/core/Model.php";'
            . 'require_once SARSIP_ROOT . "/core/Controller.php";'
            . 'require_once SARSIP_ROOT . "/core/Router.php";'
            . 'require_once SARSIP_ROOT . "/helpers/SecurityHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/AppUrlHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/DateHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/TerbilangHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/FlashHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/UploadHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/CsrfHelper.php";'
            . 'require_once SARSIP_ROOT . "/helpers/AuthHelper.php";'
            . 'spl_autoload_register(static function (string $c): void {'
            . '  foreach (["Model"=>"models","Service"=>"services","Controller"=>"controllers"] as $s=>$d) {'
            . '    if (str_ends_with($c, $s) && is_file(SARSIP_ROOT . "/$d/$c.php")) { require_once SARSIP_ROOT . "/$d/$c.php"; }'
            . '  }'
            . '});'
            . 'AuthHelper::startSecureSession();'
            . '$uStmt = Database::pdo()->prepare("SELECT id_user, username, nama_lengkap, nip, jabatan, unit_kerja, instansi, role, foto_path, password FROM users WHERE id_user = ? LIMIT 1");'
            . '$uStmt->execute([' . $uid . ']);'
            . '$uRow = $uStmt->fetch();'
            . 'if (is_array($uRow)) { AuthHelper::login($uRow); }'
            . 'Router::dispatch();';
        $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open([PHP_BINARY], $desc, $pipes, $root);
        fwrite($pipes[0], $harness);
        fclose($pipes[0]);
        $out = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        proc_close($proc);
        $status = 200;
        $body = $out;
        if (preg_match('/\n__STATUS__(\d+)\n(.*)$/s', $out, $m) === 1) {
            $status = (int) $m[1];
            $body = $m[2];
        }
        return ['status' => $status, 'body' => $body, 'stderr' => $err];
    };

    // 10a. Single dashboard for keuangan
    $keuDash = $dispatchLocal('keuangan', $users['keuangan']['id_user'], ['page' => 'dashboard']);
    assertSame(200, $keuDash['status'], 'keuangan GET ?page=dashboard must return 200');
    assertTrue(str_contains($keuDash['body'], 'Dashboard Keuangan'), 'keuangan dashboard must render Dashboard Keuangan');
    assertTrue(preg_match('/<aside[^>]*id="app-sidebar"[^>]*>(.*?)<\/aside>/s', $keuDash['body'], $sbM) === 1, 'keuangan dashboard must render #app-sidebar');
    assertTrue(!str_contains($sbM[1], 'href="/?page=dashboard"') && !str_contains($sbM[1], '?page=dashboard"'), 'keuangan sidebar must hide generic ?page=dashboard link');

    // 10b. Arsip SPPD list omits Pipeline Pembayaran
    $arsipListRes = $dispatchLocal('keuangan', $users['keuangan']['id_user'], ['page' => 'sppd_arsip']);
    assertSame(200, $arsipListRes['status'], 'GET ?page=sppd_arsip must return 200');
    assertTrue(!str_contains($arsipListRes['body'], 'Pipeline Pembayaran'), 'sppd_arsip must omit Pipeline Pembayaran column');

    // 10c. Re-create temporary selesai trip for Kelola Berkas & Word-Canvas navigator/preview checks
    $navTripId = $sppdModel->saveWithPeserta([
        'jenis_spd' => 'mandiri',
        'kategori_kegiatan' => 'jaldis_umum',
        'nomor_spt' => "SPT-NAV-{$marker}",
        'tgl_spt' => '2097-06-01',
        'maksud_perjalanan' => "Test Nav {$marker}",
        'tempat_berangkat' => 'Kendari',
        'tempat_tujuan' => 'Raha',
        'tgl_berangkat' => '2097-06-02',
        'tgl_kembali' => '2097-06-03',
        'id_mak' => $makId,
        'id_pejabat_ppk' => $pejId,
        'id_pejabat_bendahara' => $pejId,
        'status' => 'selesai',
    ], [[
        'id_pegawai' => $pegId,
        'peran' => 'utama',
        'ikut_biaya' => 1,
        'jumlah_hari' => 2,
        'uang_harian_satuan' => 200000,
    ]], $users['keuangan']['id_user']);
    $createdSppdIds[] = $navTripId;
    $navDetail = $sppdModel->findDetail($navTripId);
    $navPid = (int) $navDetail['peserta'][0]['id_peserta'];

    $kelolaRes = $dispatchLocal('keuangan', $users['keuangan']['id_user'], ['page' => 'sppd_arsip', 'id' => (string) $navTripId]);
    assertSame(200, $kelolaRes['status'], 'GET ?page=sppd_arsip&id=... must return 200');
    assertTrue(!str_contains($kelolaRes['body'], 'Daftar Perjalanan Dinas Selesai'), 'Focused Kelola Berkas must NOT render trip list below');
    assertTrue(str_contains($kelolaRes['body'], 'Kembali ke Daftar Arsip SPPD'), 'Focused Kelola Berkas must render back link');

    $canvasRes = $dispatchLocal('keuangan', $users['keuangan']['id_user'], [
        'page' => 'doc_canvas', 'doc_type' => 'sppd_mandiri', 'ref_id' => (string) $navTripId, 'sub_id' => (string) $navPid,
    ]);
    assertSame(200, $canvasRes['status'], 'doc_canvas sppd_mandiri must return 200');
    assertTrue(str_contains($canvasRes['body'], 'id="docNavSelect"'), 'Word-Canvas must render #docNavSelect jump dropdown');
    assertTrue(str_contains($canvasRes['body'], 'id="btnDocNavNext"'), 'Word-Canvas must render Next document button');

    $previewRes = $dispatchLocal('keuangan', $users['keuangan']['id_user'], [
        'page' => 'doc_canvas', 'doc_type' => 'sppd_visum', 'ref_id' => (string) $navTripId, 'sub_id' => (string) $navPid, 'preview' => '1',
    ]);
    assertSame(200, $previewRes['status'], 'doc_canvas preview=1 must return 200');
    assertTrue(!str_contains($previewRes['body'], 'id="app-sidebar"'), 'Preview mode must omit sidebar');
    assertTrue(!str_contains($previewRes['body'], 'id="docCanvasApp"'), 'Preview mode must omit editor toolbar shell');
    assertTrue(str_contains($previewRes['body'], 'VII. PERHATIAN'), 'Visum preview must render Block VII');
    echo "[PASS] 7. 8-point UX & document refinement HTTP checks verified\n";

    echo "ALL KEUANGAN APBN & ARSIP SPPD TESTS PASSED.\n";
} finally {
    foreach ($createdSppdIds as $sid) {
        $pdo->prepare('DELETE FROM sppd_perjalanan WHERE id_sppd = ?')->execute([$sid]);
    }
    if ($createdDocId > 0) {
        $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$createdDocId]);
    }
    if ($createdDocFile !== '' && is_file($createdDocFile)) {
        @unlink($createdDocFile);
    }
    // Reset high-water mark sequences for synthetic test year 2097
    $pdo->prepare('DELETE FROM sppd_sptjm_sequences WHERE tahun = 2097')->execute();
    $pdo->prepare('DELETE FROM sppd_spd_sequences WHERE tahun = 2097')->execute();
    foreach ($tempFiles as $tf) {
        if (is_file($tf)) {
            @unlink($tf);
        }
    }
}
