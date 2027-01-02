<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

foreach ([
    '/helpers/DateHelper.php',
    '/helpers/AuthHelper.php',
    '/helpers/YearContextHelper.php',
    '/helpers/NumberingHelper.php',
    '/helpers/SecurityHelper.php',
    '/models/AppSettingModel.php',
    '/models/PegawaiModel.php',
    '/models/MasterDipaModel.php',
    '/models/PenomoranModel.php',
    '/models/DocumentModel.php',
    '/models/SuratDinasModel.php',
    '/models/SppdModel.php',
    '/models/PengadaanTemplateModel.php',
    '/controllers/FileViewController.php',
    '/services/PermissionService.php',
    '/services/RetentionService.php',
    '/services/BackupService.php',
    '/services/KepegawaianReportService.php',
    '/services/doc_template/SecretBox.php',
    '/services/doc_template/AiProviderService.php',
    '/services/doc_template/GeminiTokenSuggester.php',
    '/services/doc_template/DocxOoxmlImporter.php',
] as $rel) {
    require_once SARSIP_ROOT . $rel;
}

if (is_file(SARSIP_ROOT . '/vendor/autoload.php')) {
    require_once SARSIP_ROOT . '/vendor/autoload.php';
}

$tests = [];

$tests['test_surat_dinas_status_terpakai_and_file_cleanup'] = static function (): void {
    $pdo = Database::pdo();
    $sdModel = new SuratDinasModel($pdo);
    $penModel = new PenomoranModel($pdo);

    $tplId = (int) ($pdo->query("SELECT id_template FROM pengadaan_template WHERE modul = 'administrasi' ORDER BY id_template ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($tplId > 0, 'At least one administrasi template must exist');
    $klasKode = (string) ($pdo->query('SELECT kode FROM klasifikasi_arsip ORDER BY kode ASC LIMIT 1')->fetchColumn() ?: 'HK.00.01');
    $jenisArsip = (string) ($pdo->query("SELECT nama_jenis FROM master_jenis_naskah WHERE grup = 'arsip' AND is_active = 1 ORDER BY id_jenis ASC LIMIT 1")->fetchColumn() ?: 'Surat Perintah');
    $jenisId = (int) ($pdo->query("SELECT id_jenis FROM master_jenis_naskah WHERE nama_jenis = " . $pdo->quote($jenisArsip) . " LIMIT 1")->fetchColumn() ?: 0);

    $createdSdIds = [];
    $createdPenIds = [];
    $createdFiles = [];
    $testYear = 2094;
    $testDate = $testYear . '-03-10';
    $actorId = (int) ($pdo->query('SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1')->fetchColumn() ?: 1);

    try {
        // 1. mode_nomor='auto' marks penomoran_surat.status_terpakai = 'sudah'
        $sdAutoId = $sdModel->create([
            'id_template' => $tplId,
            'id_jenis_naskah' => $jenisId,
            'jenis_naskah_nama' => $jenisArsip,
            'mode_nomor' => 'auto',
            'kode_klasifikasi' => $klasKode,
            'tgl_surat' => $testDate,
            'perihal' => '__test_sd_auto_' . bin2hex(random_bytes(3)),
            'status' => 'draft',
            'ttd_mode' => 'qr_esar',
        ], $actorId);
        $createdSdIds[] = $sdAutoId;

        $sdAuto = $sdModel->find($sdAutoId);
        assertTrue(is_array($sdAuto), 'Created auto surat_dinas must be readable');
        $autoPenId = (int) ($sdAuto['id_penomoran'] ?? 0);
        assertTrue($autoPenId > 0, 'Auto surat_dinas must link id_penomoran');
        $createdPenIds[] = $autoPenId;

        $penAuto = $penModel->find($autoPenId);
        assertSame('sudah', (string) ($penAuto['status_terpakai'] ?? ''), 'mode_nomor=auto must set status_terpakai = sudah');

        // 2. listUnusedPenomoran() returns newly generated 'belum' number
        $unusedGen = $penModel->generate([
            'kategori' => $jenisArsip,
            'sifat_surat' => 'B',
            'kode_klasifikasi' => $klasKode,
            'tanggal' => $testDate,
            'perihal' => '__test_unused_' . bin2hex(random_bytes(3)),
            'tujuan_surat' => 'Unit Test',
        ], $actorId);
        $unusedPenId = (int) ($unusedGen['id_penomoran'] ?? 0);
        assertTrue($unusedPenId > 0, 'Generated unused number must have id_penomoran');
        $createdPenIds[] = $unusedPenId;

        $unusedList = $sdModel->listUnusedPenomoran($jenisId > 0 ? $jenisId : null, $testYear);
        $unusedIds = array_map(static fn (array $r): int => (int) ($r['id_penomoran'] ?? 0), $unusedList);
        assertTrue(in_array($unusedPenId, $unusedIds, true), 'listUnusedPenomoran must include belum number');
        assertTrue(!in_array($autoPenId, $unusedIds, true), 'listUnusedPenomoran must exclude sudah number');

        // 3. mode_nomor='pick' must reject already-used number
        $dupRejected = false;
        try {
            $sdModel->create([
                'id_template' => $tplId,
                'id_jenis_naskah' => $jenisId,
                'mode_nomor' => 'pick',
                'id_penomoran' => $autoPenId,
                'tgl_surat' => $testDate,
                'perihal' => '__test_sd_dup',
                'status' => 'draft',
            ], $actorId);
        } catch (InvalidArgumentException) {
            $dupRejected = true;
        }
        assertTrue($dupRejected, 'mode_nomor=pick must reject status_terpakai=sudah number');

        // 4. mode_nomor='pick' succeeds on 'belum' number and marks it 'sudah'
        $fotoName = '__test_baa_' . bin2hex(random_bytes(4)) . '.png';
        $fotoDir = UPLOADS_DIR . '/surat_dinas_foto';
        if (!is_dir($fotoDir)) {
            @mkdir($fotoDir, 0750, true);
        }
        $fotoPath = $fotoDir . '/' . $fotoName;
        file_put_contents($fotoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $createdFiles[] = $fotoPath;

        $sdPickId = $sdModel->create([
            'id_template' => $tplId,
            'id_jenis_naskah' => $jenisId,
            'mode_nomor' => 'pick',
            'id_penomoran' => $unusedPenId,
            'tgl_surat' => $testDate,
            'perihal' => '__test_sd_pick',
            'status' => 'draft',
            'ttd_mode' => 'qr_esar',
            'uploaded_baa_fotos' => [['filename' => $fotoName, 'caption' => 'Uji Foto']],
        ], $actorId);
        $createdSdIds[] = $sdPickId;

        $penPick = $penModel->find($unusedPenId);
        assertSame('sudah', (string) ($penPick['status_terpakai'] ?? ''), 'mode_nomor=pick must mark status_terpakai = sudah');

        // Create dummy QR png for deletion test
        $sdPick = $sdModel->find($sdPickId);
        $qrToken = strtolower(trim((string) ($sdPick['qr_token'] ?? '')));
        assertTrue(preg_match('/^[a-f0-9]{64}$/', $qrToken) === 1, 'qr_esar surat_dinas must generate 64-hex qr_token');
        $qrDir = UPLOADS_DIR . '/surat_dinas_qr';
        if (!is_dir($qrDir)) {
            @mkdir($qrDir, 0750, true);
        }
        $qrPath = $qrDir . '/' . $qrToken . '.png';
        file_put_contents($qrPath, 'png-dummy');
        $createdFiles[] = $qrPath;

        // 5. #2 PenomoranModel::referenceSummary, decorateReferenceSummaries, bulkDeleteEligible, and DocumentModel release guard
        $summary = $penModel->referenceSummary($unusedPenId, (string) ($penPick['nomor_surat'] ?? ''));
        assertSame(true, $summary['surat_dinas'] ?? false, 'referenceSummary must detect surat_dinas');
        assertSame(false, $summary['orphan'] ?? true, 'Number used by surat_dinas must NOT be flagged orphan');

        $decorated = $penModel->decorateReferenceSummaries([$penPick]);
        assertSame(true, $decorated[0]['reference']['surat_dinas'] ?? false, 'decorateReferenceSummaries must detect surat_dinas');
        assertSame(false, $decorated[0]['reference']['orphan'] ?? true, 'Decorated row used by surat_dinas must NOT be orphan');

        $bulkRes = $penModel->bulkDeleteEligible([$unusedPenId], 'arsip', $actorId, true);
        assertSame([], $bulkRes['deleted'], 'bulkDeleteEligible must NOT delete number used by surat_dinas');
        assertTrue(!empty($bulkRes['skipped']), 'bulkDeleteEligible must report skipped reason');

        // Test DocumentModel::releaseUnusedPenomoran() via Reflection does NOT release number still referenced by surat_dinas
        $docModel = new DocumentModel($pdo);
        $relMethod = new ReflectionMethod(DocumentModel::class, 'releaseUnusedPenomoran');
        $relMethod->invoke($docModel, $pdo, $unusedPenId, (string) ($penPick['nomor_surat'] ?? ''), $jenisArsip);
        $penStillUsed = $penModel->find($unusedPenId);
        assertSame('sudah', (string) ($penStillUsed['status_terpakai'] ?? ''), 'DocumentModel::releaseUnusedPenomoran must NOT release number referenced by surat_dinas');

        // 6. #6 & #1 delete() releases unused number back to 'belum' without SQL strict error and deletes foto + QR files
        $deleted = $sdModel->delete($sdPickId);
        assertSame(true, $deleted, 'SuratDinasModel::delete must return true');
        $createdSdIds = array_values(array_diff($createdSdIds, [$sdPickId]));

        $penAfterDel = $penModel->find($unusedPenId);
        assertSame('belum', (string) ($penAfterDel['status_terpakai'] ?? ''), 'delete() must reset unused number to belum');
        assertSame(false, is_file($fotoPath), 'delete() must unlink orphan baa_foto file from disk');
        assertSame(false, is_file($qrPath), 'delete() must unlink orphan qr_token PNG file from disk');

        // Delete auto surat_dinas too
        assertSame(true, $sdModel->delete($sdAutoId), 'Auto surat_dinas delete must succeed');
        $createdSdIds = array_values(array_diff($createdSdIds, [$sdAutoId]));
        $autoAfterDel = $penModel->find($autoPenId);
        assertSame('belum', (string) ($autoAfterDel['status_terpakai'] ?? ''), 'Auto delete must reset number to belum');
    } finally {
        foreach ($createdSdIds as $sid) {
            try {
                $sdModel->delete($sid);
            } catch (Throwable) {
            }
        }
        foreach ($createdPenIds as $pid) {
            try {
                $penModel->delete($pid);
            } catch (Throwable) {
            }
        }
        try {
            $pdo->exec('DELETE FROM penomoran_sequences WHERE tahun = ' . $testYear);
        } catch (Throwable) {
        }
        foreach ($createdFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
};

$tests['test_ai_provider_secretbox_and_token_suggester'] = static function (): void {
    // #3 Valid Gemini models (no gemini-helium)
    assertSame('gemini-3.8-flash', AiProviderService::DEFAULT_GEMINI_MODEL, 'Default Gemini model must be gemini-3.8-flash');
    assertSame(false, array_key_exists('gemini-helium', AiProviderService::GEMINI_MODELS), 'gemini-helium must be removed from GEMINI_MODELS');
    assertSame('gemini-3.8-flash', AiProviderService::resolveModel('gemini', ['gemini_model' => 'gemini-helium']), 'Legacy gemini-helium setting must fall back to gemini-3.8-flash');
    assertSame('gemini-4-neon', AiProviderService::resolveModel('gemini', ['gemini_model' => 'gemini-4-neon']), 'Valid model override must be preserved');

    // Response parsing & fenced JSON decoding
    $gemText = AiProviderService::extractTextFromResponse('gemini', [
        'steps' => [
            ['type' => 'thought', 'content' => [['type' => 'text', 'text' => 'thinking']]],
            ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => '{"status":"ok"}']]],
        ],
    ]);
    assertSame('{"status":"ok"}', $gemText, 'Gemini steps extractor mismatch');
    $gemOutText = AiProviderService::extractTextFromResponse('gemini', [
        'outputs' => [['text' => '{"outputs_ok":true}']],
    ]);
    assertSame('{"outputs_ok":true}', $gemOutText, 'Gemini outputs extractor mismatch');
    $dsText = AiProviderService::extractTextFromResponse('deepseek', [
        'choices' => [['message' => ['content' => "```json\n{\"ok\":1}\n```"]]],
    ]);
    $decoded = AiProviderService::decodeJsonPayload($dsText);
    assertSame(['ok' => 1], $decoded, 'decodeJsonPayload must unwrap markdown json fence');

    // #5 SecretBox round-trip, tamper check, maskHint, and APP_SECRET detection
    $origEnv = getenv('APP_SECRET');
    try {
        putenv('APP_SECRET');
        assertSame(false, SecretBox::hasAppSecret(), 'hasAppSecret must be false when env unset');
        assertSame(true, SecretBox::isUsingFallbackKey(), 'isUsingFallbackKey must be true when env unset');

        putenv('APP_SECRET=' . str_repeat('a', 64));
        assertSame(true, SecretBox::hasAppSecret(), 'hasAppSecret must be true when env set');
        assertSame(false, SecretBox::isUsingFallbackKey(), 'isUsingFallbackKey must be false when env set');

        $cipher = SecretBox::encrypt('AIzaSyTestKey1234567890');
        assertTrue(str_starts_with($cipher, 'enc:v1:'), 'SecretBox must use enc:v1: prefix');
        assertSame('AIzaSyTestKey1234567890', SecretBox::decrypt($cipher), 'SecretBox round-trip failed');
        assertSame('AIza••••7890', SecretBox::maskHint('AIzaSyTestKey1234567890'), 'maskHint mismatch');

        $tampered = substr($cipher, 0, -2) . (str_ends_with($cipher, 'AA') ? 'BB' : 'AA');
        assertSame('', SecretBox::decrypt($tampered), 'Tampered ciphertext must fail authentication and return empty string');
    } finally {
        if ($origEnv === false) {
            putenv('APP_SECRET');
        } else {
            putenv('APP_SECRET=' . $origEnv);
        }
    }

    // GeminiTokenSuggester extraction & suggestion validation
    $entries = GeminiTokenSuggester::extractTextEntries([
        ['id' => 'b1', 'type' => 'rich_paragraph', 'runs' => [['text' => 'Kendari, 10 Januari 2027']]],
    ]);
    assertTrue(count($entries) === 1, 'extractTextEntries must find paragraph text');
    $sugs = GeminiTokenSuggester::parseAndValidateSuggestions([
        'suggestions' => [
            [
                'block_id' => $entries[0]['block_id'],
                'path' => $entries[0]['path'],
                'original_text' => '10 Januari 2027',
                'token' => '{{tgl_surat}}',
                'reason' => 'Tanggal surat dinamis',
            ],
            [
                'block_id' => $entries[0]['block_id'],
                'path' => $entries[0]['path'],
                'original_text' => 'Kendari',
                'token' => 'token_tidak_valid',
                'reason' => 'Harus ditolak',
            ],
        ],
    ], $entries, ['tgl_surat']);
    assertSame(1, count($sugs), 'parseAndValidateSuggestions must keep only allowlisted valid tokens');
    assertSame('tgl_surat', $sugs[0]['token'], 'Validated token must be normalized without braces');
};

$tests['test_file_view_custom_permissions_rbac'] = static function (): void {
    $pdo = Database::pdo();
    $dummyName = '__test_rbac_fv_' . bin2hex(random_bytes(4)) . '.pdf';
    $dummyPath = UPLOADS_DIR . '/doc_asli/' . $dummyName;
    $docBiasaId = 0;
    $docRahasiaId = 0;
    $sdId = 0;
    $fotoName = '__test_rbac_foto_' . bin2hex(random_bytes(4)) . '.png';
    $fotoPath = UPLOADS_DIR . '/surat_dinas_foto/' . $fotoName;
    $oldSession = $_SESSION ?? [];

    try {
        file_put_contents($dummyPath, "%PDF-1.4\n%rbac\n");
        $insDoc = $pdo->prepare(
            "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, visibility, skkaad, file_path, file_hash)
             VALUES (1, ?, ?, CURDATE(), 'Surat Keluar', 'private', ?, ?, ?)"
        );
        $insDoc->execute(['__test_biasa', 'RBAC-B-' . bin2hex(random_bytes(2)), 'Biasa', $dummyName, bin2hex(random_bytes(16))]);
        $docBiasaId = (int) $pdo->lastInsertId();
        $insDoc->execute(['__test_rahasia', 'RBAC-R-' . bin2hex(random_bytes(2)), 'Rahasia', $dummyName, bin2hex(random_bytes(16))]);
        $docRahasiaId = (int) $pdo->lastInsertId();

        // Admin with arsip revoked via permissions_json -> 403 on doc
        $adminRevoked = ['id_user' => 999001, 'role' => 'admin', 'permissions_json' => '{"arsip":"none"}'];
        assertSame(403, FileViewController::authorizeAndResolve('doc', $docBiasaId, 'asli', null, $adminRevoked, $pdo)['status'], 'Admin with custom arsip=none must get 403');

        // Default keuangan (no custom JSON) -> STILL 403 on non-SPPD doc
        $keuDefault = ['id_user' => 999002, 'role' => 'keuangan', 'permissions_json' => null];
        assertSame(403, FileViewController::authorizeAndResolve('doc', $docBiasaId, 'asli', null, $keuDefault, $pdo)['status'], 'Default keuangan must remain 403 on non-SPPD doc');

        // Keuangan with custom arsip=readonly -> 200 on Biasa, 403 on Rahasia
        $keuReadArsip = ['id_user' => 999003, 'role' => 'keuangan', 'permissions_json' => '{"arsip":"readonly"}'];
        assertSame(200, FileViewController::authorizeAndResolve('doc', $docBiasaId, 'asli', null, $keuReadArsip, $pdo)['status'], 'Custom arsip=readonly must allow Biasa doc');
        assertSame(403, FileViewController::authorizeAndResolve('doc', $docRahasiaId, 'asli', null, $keuReadArsip, $pdo)['status'], 'Custom arsip=readonly must deny Rahasia doc');

        // Kepegawaian with custom pengadaan=readonly passes RBAC gate on pengadaan_arsip (404 on id=0)
        $kepReadPbj = ['id_user' => 999004, 'role' => 'kepegawaian', 'permissions_json' => '{"pengadaan":"readonly"}'];
        assertSame(404, FileViewController::authorizeAndResolve('pengadaan_arsip', 0, 'inline', null, $kepReadPbj, $pdo)['status'], 'Custom pengadaan=readonly must pass RBAC gate');
        $kepDefault = ['id_user' => 999005, 'role' => 'kepegawaian', 'permissions_json' => null];
        assertSame(403, FileViewController::authorizeAndResolve('pengadaan_arsip', 0, 'inline', null, $kepDefault, $pdo)['status'], 'Default kepegawaian must stay 403 on pengadaan_arsip');

        // surat_dinas_foto honors $user parameter even when $_SESSION is empty
        $tplId = (int) ($pdo->query("SELECT id_template FROM pengadaan_template WHERE modul = 'administrasi' LIMIT 1")->fetchColumn() ?: 0);
        if ($tplId > 0) {
            $fotoDir = UPLOADS_DIR . '/surat_dinas_foto';
            if (!is_dir($fotoDir)) {
                @mkdir($fotoDir, 0750, true);
            }
            file_put_contents($fotoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
            $fpJson = json_encode(['baa_fotos' => [['filename' => $fotoName, 'caption' => 'test']]], JSON_UNESCAPED_SLASHES);
            $pdo->prepare("INSERT INTO surat_dinas (id_template, tgl_surat, perihal, form_payload_json, status) VALUES (?, CURDATE(), '__test_fv_foto', ?, 'draft')")
                ->execute([$tplId, $fpJson]);
            $sdId = (int) $pdo->lastInsertId();

            $_SESSION = [];
            $_GET['file'] = $fotoName;
            $adminUser = ['id_user' => 1, 'role' => 'admin', 'permissions_json' => null];
            assertSame(200, FileViewController::authorizeAndResolve('surat_dinas_foto', $sdId, 'inline', null, $adminUser, $pdo)['status'], 'surat_dinas_foto must use $user param even with empty $_SESSION');
            assertSame(403, FileViewController::authorizeAndResolve('surat_dinas_foto', $sdId, 'inline', null, $adminRevoked, $pdo)['status'], 'surat_dinas_foto must deny custom arsip=none');
        }
    } finally {
        $_SESSION = $oldSession;
        unset($_GET['file']);
        if ($sdId > 0) {
            $pdo->prepare('DELETE FROM surat_dinas WHERE id_surat_dinas = ?')->execute([$sdId]);
        }
        if ($docBiasaId > 0) {
            $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$docBiasaId]);
        }
        if ($docRahasiaId > 0) {
            $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$docRahasiaId]);
        }
        @unlink($dummyPath);
        @unlink($fotoPath);
    }
};

$tests['test_backup_streaming_and_pre_restore_snapshot'] = static function (): void {
    $pdo = Database::pdo();
    $svc = new BackupService($pdo);

    $dumpFile = $svc->generateSqlDumpToFile();
    $tmpGood = tempnam(sys_get_temp_dir(), 'esar_good_') . '.sql';
    $tmpBad = tempnam(sys_get_temp_dir(), 'esar_bad_') . '.sql';
    $throwawayTbl = '__test_restore_tmp_' . bin2hex(random_bytes(3));
    $keptSnapshot = null;

    try {
        assertTrue(is_file($dumpFile) && filesize($dumpFile) > 500, 'generateSqlDumpToFile must create non-empty SQL file');
        $head = (string) file_get_contents($dumpFile, false, null, 0, 64);
        assertTrue(str_contains($head, 'E-SAR (sarsip) SQL Backup'), 'Streamed SQL dump header mismatch');
        $inMem = $svc->generateSqlDump();
        assertTrue(str_contains($inMem, 'SET FOREIGN_KEY_CHECKS=1;'), 'generateSqlDump wrapper must stay compatible');

        // Valid restore against throwaway table removes auto-snapshot
        $goodSql = "DROP TABLE IF EXISTS `{$throwawayTbl}`;\n"
            . "CREATE TABLE `{$throwawayTbl}` (id INT PRIMARY KEY, note VARCHAR(50));\n"
            . "INSERT INTO `{$throwawayTbl}` (id, note) VALUES (1, 'ok');\n";
        file_put_contents($tmpGood, $goodSql);
        $okRes = $svc->restoreSql($tmpGood);
        assertSame(true, $okRes['ok'] ?? false, 'Throwaway restoreSql must succeed: ' . ($okRes['message'] ?? ''));
        assertSame(false, isset($okRes['snapshot_path']), 'Successful restore must not return kept snapshot_path');

        // Failing restore after DDL must keep pre-restore snapshot and return snapshot_path
        $badSql = "DROP TABLE IF EXISTS `{$throwawayTbl}`;\n"
            . "CREATE TABLE `{$throwawayTbl}` (id INT PRIMARY KEY);\n"
            . "INSERT INTO `{$throwawayTbl}` (id, nonexistent_col) VALUES (1, 'boom');\n";
        file_put_contents($tmpBad, $badSql);
        $failRes = $svc->restoreSql($tmpBad);
        assertSame(false, $failRes['ok'] ?? true, 'Corrupt mid-restore SQL must fail');
        $keptSnapshot = (string) ($failRes['snapshot_path'] ?? '');
        assertTrue($keptSnapshot !== '' && is_file($keptSnapshot), 'Mid-restore failure must retain emergency pre-restore snapshot');
    } finally {
        $pdo->exec("DROP TABLE IF EXISTS `{$throwawayTbl}`");
        @unlink($dumpFile);
        @unlink($tmpGood);
        @unlink($tmpBad);
        if ($keptSnapshot !== null && $keptSnapshot !== '' && is_file($keptSnapshot)) {
            @unlink($keptSnapshot);
        }
    }
};

$tests['test_docx_importer_master_dipa_kepegawaian_report'] = static function (): void {
    // 1. DocxOoxmlImporter parses valid PhpWord .docx and rejects corrupt file
    $tmpDocx = tempnam(sys_get_temp_dir(), 'esar_imp_') . '.docx';
    $tmpBad = tempnam(sys_get_temp_dir(), 'esar_imp_bad_') . '.docx';
    try {
        $pw = new \PhpOffice\PhpWord\PhpWord();
        $sec = $pw->addSection();
        $sec->addText('SURAT PERINTAH UJI IMPOR', ['bold' => true, 'size' => 12]);
        $sec->addText('Paragraf kedua dengan isi contoh.');
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($pw, 'Word2007');
        $writer->save($tmpDocx);

        $imported = DocxOoxmlImporter::import($tmpDocx);
        assertTrue(is_array($imported['blocks'] ?? null) && count($imported['blocks']) >= 2, 'DocxOoxmlImporter must extract blocks from valid docx');
        assertTrue(is_array($imported['page_style'] ?? null), 'DocxOoxmlImporter must return page_style');

        file_put_contents($tmpBad, 'not-a-zip-file');
        $rejected = false;
        try {
            DocxOoxmlImporter::import($tmpBad);
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        assertTrue($rejected, 'DocxOoxmlImporter must reject non-ZIP file');
    } finally {
        @unlink($tmpDocx);
        @unlink($tmpBad);
    }

    // 2. MasterDipaModel CRUD + duplicate year rejection
    $pdo = Database::pdo();
    $dipaModel = new MasterDipaModel($pdo);
    $testYear = 2093;
    $dipaId = 0;
    $origSettings = $pdo->query('SELECT * FROM app_settings ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    try {
        $dipaId = $dipaModel->create([
            'tahun_anggaran' => $testYear,
            'kode_satker' => '614816',
            'nomor_dipa' => 'SP DIPA-000.00.0.614816/2093',
            'tgl_dipa' => '2093-01-02',
        ]);
        assertTrue($dipaId > 0, 'MasterDipaModel::create must return ID');
        $found = $dipaModel->findByYear($testYear);
        assertSame('SP DIPA-000.00.0.614816/2093', (string) ($found['nomor_dipa'] ?? ''), 'findByYear mismatch');

        $dupBlocked = false;
        try {
            $dipaModel->create([
                'tahun_anggaran' => $testYear,
                'nomor_dipa' => 'DUPLIKAT',
            ]);
        } catch (RuntimeException) {
            $dupBlocked = true;
        }
        assertTrue($dupBlocked, 'MasterDipaModel must block duplicate tahun_anggaran');

        assertSame(true, $dipaModel->update($dipaId, ['revisi_ke' => 2, 'keterangan' => 'Revisi uji']), 'MasterDipaModel::update must succeed');
        assertSame(2, (int) ($dipaModel->find($dipaId)['revisi_ke'] ?? -1), 'Updated revisi_ke mismatch');
        assertSame(true, $dipaModel->delete($dipaId), 'MasterDipaModel::delete must succeed');
        $dipaId = 0;
    } finally {
        if ($dipaId > 0) {
            $pdo->prepare('DELETE FROM master_dipa WHERE id_dipa = ?')->execute([$dipaId]);
        }
        if (is_array($origSettings) && isset($origSettings['id'])) {
            $pdo->prepare(
                'UPDATE app_settings SET kode_satker=?, nomor_dipa=?, tgl_dipa=?, id_pejabat_ppk=?, id_pejabat_bendahara=?, sptjm_kode_klas=?, sptjm_start_urut=?, spd_kode_prefix=?, spd_kode_klas=?, spd_start_urut=? WHERE id=?'
            )->execute([
                $origSettings['kode_satker'] ?? null,
                $origSettings['nomor_dipa'] ?? null,
                $origSettings['tgl_dipa'] ?? null,
                $origSettings['id_pejabat_ppk'] ?? null,
                $origSettings['id_pejabat_bendahara'] ?? null,
                $origSettings['sptjm_kode_klas'] ?? 'KU.006',
                (int) ($origSettings['sptjm_start_urut'] ?? 1),
                $origSettings['spd_kode_prefix'] ?? 'SPD',
                $origSettings['spd_kode_klas'] ?? '',
                (int) ($origSettings['spd_start_urut'] ?? 1),
                (int) $origSettings['id'],
            ]);
        }
    }

    // 3. KepegawaianReportService classification & report builders
    $jInfo = KepegawaianReportService::classifyJabatan('Pranata Pencarian dan Pertolongan Mahir');
    assertSame('jf_pranata_pp', $jInfo['group_key'], 'classifyJabatan group mismatch');
    assertSame('Mahir', $jInfo['jenjang'], 'classifyJabatan jenjang mismatch');

    $samplePegawai = [
        [
            'nama_lengkap' => 'Uji Satu',
            'nip' => '199001012015011001',
            'pangkat_golongan' => 'Penata Muda (III/a)',
            'jabatan' => 'Pranata Pencarian dan Pertolongan Mahir',
            'unit_kerja' => 'Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'status_kepegawaian' => 'pns',
            'tanggal_lahir' => '1990-01-01',
            'tmt_cpns' => '2015-01-01',
            'tmt_jabatan' => '2022-01-01',
        ],
    ];
    $gInfo = KepegawaianReportService::classifyGolongan($samplePegawai[0]);
    assertSame('III', $gInfo['golongan_key'], 'classifyGolongan must detect III');

    $jabRep = KepegawaianReportService::buildJabatanReport($samplePegawai, '2027-01-02');
    $golRep = KepegawaianReportService::buildGolonganReport($samplePegawai);
    $monRep = KepegawaianReportService::buildMonitoringReport($samplePegawai, 2027, '2027-01-02');
    assertTrue(!empty($jabRep['rows']) && !empty($golRep['rows']) && isset($monRep['bup_rows'], $monRep['kgb_rows'], $monRep['slks_rows']), 'KepegawaianReportService builders must return structured report arrays');
};

$tests['test_retention_precheck_cleanup_helpers_and_nonet'] = static function (): void {
    $pdo = Database::pdo();
    $ret = new RetentionService($pdo);

    // #10 pre-check catches newly inserted expired loose document on immediate second call in same day
    $docId = 0;
    $dummyHash = bin2hex(random_bytes(16));
    try {
        assertTrue($ret->syncExpired() >= 0, 'Initial syncExpired must succeed');
        $pdo->prepare(
            "INSERT INTO documents (id_user, judul, nomor_surat, tgl_surat, kategori, visibility, status_retensi, tgl_retensi, file_path, file_hash)
             VALUES (1, '__test_ret_precheck', 'RET-PRE-01', '2020-01-01', 'SK', 'private', 'aktif', '2021-01-01', 'dummy.pdf', ?)"
        )->execute([$dummyHash]);
        $docId = (int) $pdo->lastInsertId();

        $moved = $ret->syncExpired();
        assertTrue($moved >= 1, 'Immediate second syncExpired call must detect newly expired row');
        $st = $pdo->prepare('SELECT status_retensi FROM documents WHERE id_doc = ?');
        $st->execute([$docId]);
        assertSame('inaktif', (string) $st->fetchColumn(), 'Expired doc must transition to inaktif');
    } finally {
        if ($docId > 0) {
            $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$docId]);
        }
    }

    // #12 dead view removed
    assertSame(false, is_file(SARSIP_ROOT . '/views/kepegawaian/laporan_cuti.php'), 'Dead view laporan_cuti.php must be deleted');

    // #13 WITA DateHelper delegation
    $expectedToday = DateHelper::todayWita();
    $expectedYear = DateHelper::currentYearWita();
    assertSame($expectedToday, SppdModel::todayWita(), 'SppdModel::todayWita must match DateHelper::todayWita');
    assertSame($expectedToday, RetentionService::todayWita(), 'RetentionService::todayWita must match DateHelper::todayWita');
    assertSame($expectedYear, SppdModel::currentYearWita(), 'SppdModel::currentYearWita must match DateHelper::currentYearWita');
    assertSame($expectedYear, YearContextHelper::currentYearWita(), 'YearContextHelper::currentYearWita must match DateHelper::currentYearWita');

    // #14 LIBXML_NONET present in WordExportService
    $weSrc = (string) file_get_contents(SARSIP_ROOT . '/services/WordExportService.php');
    assertTrue(str_contains($weSrc, 'loadXML($xml, LIBXML_NONET)'), 'WordExportService must pass LIBXML_NONET to loadXML()');
};

$tests['test_holistic_audit_waves_1_2_3'] = static function (): void {
    $pdo = Database::pdo();
    foreach ([
        '/services/PermissionService.php',
        '/helpers/YearContextHelper.php',
        '/controllers/PengadaanDashboardController.php',
        '/services/PengadaanKategoriService.php',
        '/services/KepegawaianReportService.php',
        '/models/PegawaiModel.php',
        '/models/CutiModel.php',
        '/models/SppdModel.php',
        '/models/MasterMakModel.php',
    ] as $rel) {
        require_once SARSIP_ROOT . $rel;
    }

    // 1. RBAC domain isolation & admin_only enforcement
    $kepegCustom = [
        'id_user' => 999999,
        'role' => 'kepegawaian',
        'permissions_json' => json_encode([
            'arsip' => 'none',
            'kepegawaian' => 'full',
            'keuangan' => 'none',
            'pengadaan' => 'none',
            'laporan' => 'full',
            'master' => 'edit',
            'sistem' => 'none',
        ]),
    ];
    assertSame(true, PermissionService::canAccessClassified($kepegCustom, PermissionService::classifyRoute('page', 'data_pegawai')), 'Custom kepegawaian must access data_pegawai');
    assertSame(false, PermissionService::canAccessClassified($kepegCustom, PermissionService::classifyRoute('page', 'master_sbu')), 'Custom kepegawaian must NOT leak to master_sbu');
    assertSame(false, PermissionService::canAccessClassified($kepegCustom, PermissionService::classifyRoute('page', 'pengadaan_penyedia')), 'Custom kepegawaian must NOT leak to pengadaan_penyedia');
    assertSame(false, PermissionService::canAccessClassified($kepegCustom, PermissionService::classifyRoute('page', 'laporan_keuangan')), 'Custom kepegawaian must NOT leak to laporan_keuangan');
    assertSame(false, PermissionService::canAccessClassified($kepegCustom, PermissionService::classifyRoute('action', 'berkas_purge_files')), 'Non-admin must NOT access admin_only berkas_purge_files');
    assertSame(false, PermissionService::canAccessClassified($kepegCustom, PermissionService::classifyRoute('action', 'pengadaan_kontrak_purge')), 'Non-admin must NOT access admin_only pengadaan_kontrak_purge');

    $userFormSrc = (string) file_get_contents(SARSIP_ROOT . '/views/admin/user_form.php');
    assertTrue(str_contains($userFormSrc, '$roleOpt !== $selectedRole'), 'user_form.php must prevent self-escalation to administrator');
    assertTrue(!str_contains($userFormSrc, "\$roleOpt !== 'administrator'"), 'user_form.php must not lock self-edit role dropdown to administrator');

    // 2. YearContextHelper
    assertSame(0, YearContextHelper::resolveYear('tahun', ['tahun' => 'all']), 'resolveYear must map all -> 0');
    assertSame(0, YearContextHelper::resolveYear('tahun', ['tahun' => '0']), 'resolveYear must map 0 -> 0');
    $availYears = YearContextHelper::availableYears($pdo);
    assertTrue(count($availYears) >= 3, 'availableYears must return >= 3 years without SQL error');
    $ychSrc = (string) file_get_contents(SARSIP_ROOT . '/helpers/YearContextHelper.php');
    assertTrue(str_contains($ychSrc, 'YEAR(tanggal_kontrak)') && str_contains($ychSrc, 'YEAR(tanggal)') && str_contains($ychSrc, 'YEAR(tgl_surat)'), 'YearContextHelper must use valid column names');

    // 3. Pengadaan KODE_KONTRAK SP & Dashboard template count modul='pengadaan'
    assertTrue(in_array('SP', PengadaanKategoriService::KODE_KONTRAK, true), 'KODE_KONTRAK must include SP');
    $pgStats = PengadaanDashboardController::summaryStats($pdo, 0);
    assertSame(46, (int) $pgStats['total_template'], 'Pengadaan dashboard must count strictly pengadaan templates (46)');

    // 4. KepegawaianReportService: BUP Kepala Kantor = 58, PPPK excluded from BUP, PPPK Gol V KGB +1yr
    $samplePeg = [
        [
            'id_pegawai' => 1, 'nama_lengkap' => 'Kepala Test', 'nip' => '197001012000011001',
            'status_kepegawaian' => 'pns', 'jabatan' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'pangkat_golongan' => 'Pembina (IV/a)', 'unit_kerja' => 'Kendari',
            'tanggal_lahir' => '1970-01-15', 'tmt_cpns' => '2000-01-01',
        ],
        [
            'id_pegawai' => 2, 'nama_lengkap' => 'PPPK Gol V Test', 'nip' => '199001012025211001',
            'status_kepegawaian' => 'pppk_penuh_waktu', 'jabatan' => 'Pemula',
            'pangkat_golongan' => 'V', 'unit_kerja' => 'Kendari',
            'tanggal_lahir' => '1990-01-15', 'tmt_cpns' => '2025-03-01',
        ],
    ];
    $mon = KepegawaianReportService::buildMonitoringReport($samplePeg, 2026, '2026-01-10');
    assertSame(1, count($mon['bup_rows']), 'Only PNS should enter bup_rows');
    assertSame(58, (int) $mon['bup_rows'][0]['bup_usia'], 'Kepala Kantor BUP must be 58');
    assertSame(1, (int) $mon['pppk_kontrak_count'], 'PPPK must be separated into pppk_kontrak_rows');
    assertSame('2026-03-01', (string) $mon['kgb_rows'][0]['kgb_berikutnya'], 'PPPK Gol V first KGB must be +1 year');
    assertSame(true, (bool) $mon['kgb_rows'][0]['jatuh_tahun_acuan'], 'PPPK Gol V KGB jatuh tahun acuan 2026');

    // 5. CutiModel: PPPK restrictions, reject() preserves record, non-quota pending doesn't block annual quota
    $pppkId = (int) ($pdo->query("SELECT id_pegawai FROM pegawai WHERE status_kepegawaian = 'pppk_penuh_waktu' LIMIT 1")->fetchColumn() ?: 0);
    $pnsId = (int) ($pdo->query("SELECT id_pegawai FROM pegawai WHERE status_kepegawaian = 'pns' LIMIT 1")->fetchColumn() ?: 0);
    $idTahunan = (int) ($pdo->query("SELECT id_jenis FROM cuti_jenis WHERE nama_jenis LIKE '%Tahunan%' LIMIT 1")->fetchColumn() ?: 0);
    $idSakit = (int) ($pdo->query("SELECT id_jenis FROM cuti_jenis WHERE nama_jenis LIKE '%Sakit%' LIMIT 1")->fetchColumn() ?: 0);
    $idBesar = (int) ($pdo->query("SELECT id_jenis FROM cuti_jenis WHERE nama_jenis LIKE '%Besar%' LIMIT 1")->fetchColumn() ?: 0);
    $cutiModel = new CutiModel($pdo);
    $createdCuti = [];
    try {
        if ($pppkId > 0 && $idBesar > 0) {
            $blocked = false;
            try {
                $cutiModel->create([
                    'id_pegawai' => $pppkId, 'id_jenis' => $idBesar,
                    'tgl_mulai' => '2094-03-02', 'tgl_selesai' => '2094-03-04',
                    'alasan' => 'Test PPPK Besar', 'alamat' => 'Kendari',
                    'nomor_manual' => '1', 'nomor_surat' => 'TEST-PPPK-BSR-' . bin2hex(random_bytes(3)),
                ]);
            } catch (InvalidArgumentException) {
                $blocked = true;
            }
            assertSame(true, $blocked, 'PPPK must be blocked from Cuti Besar');
        }
        if ($pnsId > 0 && $idSakit > 0 && $idTahunan > 0) {
            $sakitId = $cutiModel->create([
                'id_pegawai' => $pnsId, 'id_jenis' => $idSakit,
                'tgl_mulai' => '2094-04-06', 'tgl_selesai' => '2094-04-24',
                'alasan' => 'Test Sakit Pending', 'alamat' => 'Kendari',
                'nomor_manual' => '1', 'nomor_surat' => 'TEST-SKT-' . bin2hex(random_bytes(3)),
                'ignore_sppd_overlap' => true,
            ]);
            $createdCuti[] = $sakitId;
            $tahId = $cutiModel->create([
                'id_pegawai' => $pnsId, 'id_jenis' => $idTahunan,
                'tgl_mulai' => '2094-05-04', 'tgl_selesai' => '2094-05-06',
                'alasan' => 'Test Tahunan Not Blocked', 'alamat' => 'Kendari',
                'nomor_manual' => '1', 'nomor_surat' => 'TEST-THN-' . bin2hex(random_bytes(3)),
                'ignore_sppd_overlap' => true,
            ]);
            $createdCuti[] = $tahId;
            assertSame(true, $cutiModel->reject($tahId, 1), 'CutiModel::reject must succeed on pending');
            $rejRow = $cutiModel->find($tahId);
            assertSame('rejected', (string) ($rejRow['status'] ?? ''), 'Rejected cuti must retain record with status=rejected');
        }
    } finally {
        foreach ($createdCuti as $cid) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$cid]);
        }
        if ($pnsId > 0) {
            $pdo->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = 2094')->execute([$pnsId]);
        }
    }

    // 6. SppdModel rejects blocked MAK (is_blokir=1)
    $blockedMakId = (int) ($pdo->query("SELECT id_mak FROM master_akun_mak WHERE kode_mak LIKE '5241%' AND is_blokir = 1 LIMIT 1")->fetchColumn() ?: 0);
    if ($blockedMakId > 0 && $pnsId > 0) {
        $sppdBlocked = false;
        try {
            (new SppdModel($pdo))->saveWithPeserta([
                'jenis_spd' => 'mandiri', 'kategori_kegiatan' => 'jaldis_umum',
                'nomor_spt' => 'TEST-BLK-MAK-' . bin2hex(random_bytes(3)),
                'tgl_spt' => '2026-06-01', 'maksud_perjalanan' => 'Test Blocked MAK',
                'tgl_berangkat' => '2026-06-02', 'tgl_kembali' => '2026-06-03',
                'id_mak' => $blockedMakId, 'status' => 'draft',
            ], [['id_pegawai' => $pnsId, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2]], 26);
        } catch (InvalidArgumentException $e) {
            $sppdBlocked = str_contains($e->getMessage(), 'diblokir');
        }
        assertSame(true, $sppdBlocked, 'SppdModel must reject blocked MAK (is_blokir=1)');
    }

    // 7. PegawaiModel::updateFull() syncs pejabat automatically
    $pjRow = $pdo->query('SELECT pj.id_pejabat, pj.id_pegawai, pg.nama_lengkap, pg.nip, pg.jabatan, pg.unit_kerja, pg.pangkat_golongan, pg.status_kepegawaian FROM pejabat pj INNER JOIN pegawai pg ON pg.id_pegawai = pj.id_pegawai LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (is_array($pjRow)) {
        $pegModel = new PegawaiModel($pdo);
        $origPeg = $pegModel->find((int) $pjRow['id_pegawai']);
        if (is_array($origPeg)) {
            $markerName = $origPeg['nama_lengkap'] . ' [SYNC]';
            try {
                $pegModel->updateFull((int) $pjRow['id_pegawai'], array_merge($origPeg, ['nama_lengkap' => $markerName]));
                $st = $pdo->prepare('SELECT nama_lengkap FROM pejabat WHERE id_pejabat = ?');
                $st->execute([(int) $pjRow['id_pejabat']]);
                assertSame($markerName, (string) $st->fetchColumn(), 'PegawaiModel::updateFull must sync pejabat.nama_lengkap');
            } finally {
                $pegModel->updateFull((int) $pjRow['id_pegawai'], $origPeg);
            }
        }
    }

    // 8. Static hygiene & QR checks
    assertTrue(str_contains((string) file_get_contents(SARSIP_ROOT . '/controllers/TtdQrController.php'), "sd.status = 'final'"), 'TtdQrController must require final status for sd_token');
    assertTrue(str_contains((string) file_get_contents(SARSIP_ROOT . '/views/auth/validasi_qr.php'), "\$previewUrl === ''"), 'validasi_qr.php must guard empty previewUrl');
    assertSame(false, is_file(SARSIP_ROOT . '/views/admin/pengaturan.php'), 'Dead view admin/pengaturan.php must be deleted');
    assertTrue(!str_contains((string) file_get_contents(SARSIP_ROOT . '/database/migrations/030_pengadaan_perlkpp_3_2026.php'), '/Users/irfandydk/'), 'Migration 030 must not contain hardcoded Mac path');
    assertTrue(str_contains((string) file_get_contents(SARSIP_ROOT . '/assets/css/tailwind.src.css'), 'dialog:modal'), 'tailwind.src.css must contain dialog:modal overscroll rule');
    assertTrue(str_contains((string) file_get_contents(SARSIP_ROOT . '/views/layouts/app.php'), 'skip-link'), 'layouts/app.php must render skip-link');
};

$tests['test_portal_landing_dynamic_non_pii_and_qrsar_feed'] = static function (): void {
    require_once SARSIP_ROOT . '/services/QrSarFeedService.php';
    require_once SARSIP_ROOT . '/services/PortalInfoService.php';
    require_once SARSIP_ROOT . '/helpers/CsrfHelper.php';
    require_once SARSIP_ROOT . '/controllers/AuthController.php';

    $pdo = Database::pdo();

    // 1. QrSarFeedService reads local qrsar non-PII summary & degrades gracefully when DB missing
    $qrOk = QrSarFeedService::fetchActiveSummary($pdo, 'qrsar');
    assertSame(true, (bool) $qrOk['connected'], 'QrSarFeedService must connect to local qrsar DB');
    assertTrue(isset($qrOk['stats']['total'], $qrOk['stats']['active'], $qrOk['stats']['closed']), 'QR-SAR stats must include total/active/closed');
    $qrMissing = QrSarFeedService::fetchActiveSummary($pdo, '__nonexistent_qrsar_db__');
    assertSame(false, (bool) $qrMissing['connected'], 'Missing QR-SAR DB must degrade cleanly to connected=false');
    assertSame(0, (int) $qrMissing['active_count'], 'Missing QR-SAR DB must report active_count=0');

    // 2. PortalInfoService returns exact aggregates summing strictly to DB total without PII keys
    $info = PortalInfoService::build($pdo, $qrOk);
    $realTotalPeg = (int) ($pdo->query('SELECT COUNT(*) FROM pegawai')->fetchColumn() ?: 0);
    assertSame($realTotalPeg, (int) $info['kepegawaian']['total_pegawai'], 'PortalInfoService total_pegawai must match DB count');
    assertSame(true, (bool) ($info['integrity']['all_valid'] ?? false), 'PortalInfoService integrity.all_valid must be true');
    assertSame($realTotalPeg, (int) ($info['integrity']['pegawai_total'] ?? -1), 'integrity.pegawai_total must match DB count');
    assertSame($realTotalPeg, (int) ($info['integrity']['sum_status'] ?? -1), 'integrity.sum_status must match DB count');
    assertSame($realTotalPeg, (int) ($info['integrity']['sum_golongan'] ?? -1), 'integrity.sum_golongan must match DB count');
    assertSame($realTotalPeg, (int) ($info['integrity']['sum_unit'] ?? -1), 'integrity.sum_unit must match DB count');
    assertSame($realTotalPeg, (int) ($info['integrity']['sum_jabatan_groups'] ?? -1), 'integrity.sum_jabatan_groups must match DB count');
    assertTrue((int) $info['jabatan']['total_jabatan_unik'] > 0, 'PortalInfoService must return jabatan headcounts');

    $jabSlides = $info['jabatan_slides'] ?? [];
    assertSame(6, count($jabSlides), 'PortalInfoService must return 6 dedicated jabatan_slides');
    $sumSlideCounts = 0;
    $sumSlidePct = 0.0;
    foreach ($jabSlides as $js) {
        $jsCount = (int) ($js['count'] ?? 0);
        $sumSlideCounts += $jsCount;
        $sumSlidePct += (float) ($js['pct'] ?? 0.0);
        $itemsSum = 0;
        foreach (($js['items'] ?? []) as $it) {
            $itemsSum += (int) ($it['count'] ?? 0);
        }
        assertSame($jsCount, $itemsSum, 'Each jabatan slide items sum must equal slide count');
    }
    assertSame($realTotalPeg, $sumSlideCounts, 'Sum of jabatan_slides counts must equal total pegawai');
    assertTrue(abs($sumSlidePct - 100.0) <= 0.05, 'jabatan_slides percentages must sum to 100.0%');

    $sumGolPct = array_sum(array_map(static fn(array $r): float => (float) ($r['pct'] ?? 0.0), $info['kepegawaian']['golongan_rows'] ?? []));
    $sumUnitPct = array_sum(array_map(static fn(array $r): float => (float) ($r['pct'] ?? 0.0), $info['kepegawaian']['unit_rows'] ?? []));
    assertTrue(abs($sumGolPct - 100.0) <= 0.05, 'golongan_rows percentages must sum to 100.0%');
    assertTrue(abs($sumUnitPct - 100.0) <= 0.05, 'unit_rows percentages must sum to 100.0%');

    assertSame(false, array_key_exists('nama_lengkap', $info['cuti']), 'PortalInfoService cuti block must not contain nama_lengkap');
    assertSame(false, array_key_exists('nip', $info['cuti']), 'PortalInfoService cuti block must not contain nip');

    // 2b. Verify golongan_detail + official Basarnas rank SVGs sum strictly to total pegawai
    $golDetail = $info['kepegawaian']['golongan_detail'] ?? [];
    $sumSubRanks = 0;
    foreach (['IV', 'III', 'II'] as $grpKey) {
        assertTrue(isset($golDetail[$grpKey]), "golongan_detail must contain {$grpKey}");
        $grpSum = 0;
        foreach (($golDetail[$grpKey]['ranks'] ?? []) as $rk) {
            $grpSum += (int) ($rk['count'] ?? 0);
            $svgRel = (string) ($rk['svg'] ?? '');
            assertTrue($svgRel !== '' && is_file(SARSIP_ROOT . '/assets/' . $svgRel), "Rank SVG must exist: {$svgRel}");
        }
        assertSame((int) ($golDetail[$grpKey]['count'] ?? -1), $grpSum, "golongan_detail[{$grpKey}] sub-rank sum must equal group count");
        $sumSubRanks += $grpSum;
    }
    $pppkSum = (int) ($info['kepegawaian']['total_pppk_penuh'] ?? 0) + (int) ($info['kepegawaian']['total_pppk_paruh'] ?? 0);
    assertSame($realTotalPeg, $sumSubRanks + $pppkSum, 'Sum of golongan_detail sub-ranks + PPPK must equal total pegawai');

    // 2c. Verify pimpinan_struktur org chart data (zero NIP)
    $pimpinan = $info['pimpinan_struktur'] ?? [];
    $kepala = $pimpinan['kepala_kantor'] ?? null;
    $bawah = $pimpinan['pejabat_bawah'] ?? [];
    assertTrue(is_array($kepala) && trim((string) ($kepala['nama'] ?? '')) !== '', 'kepala_kantor must include nama');
    assertTrue(str_contains((string) ($kepala['rank_svg'] ?? ''), '-komando.svg'), 'kepala_kantor must use komando red-border SVG');
    assertSame(false, array_key_exists('nip', $kepala), 'kepala_kantor must not expose NIP');
    assertSame(3, count($bawah), 'pejabat_bawah must contain 3 subordinate structural officials');
    foreach ($bawah as $pb) {
        assertTrue(trim((string) ($pb['nama'] ?? '')) !== '' && trim((string) ($pb['pangkat_golongan'] ?? '')) !== '', 'Each structural official must include nama & pangkat_golongan');
        assertTrue(str_contains((string) ($pb['rank_svg'] ?? ''), '-struktural.svg'), 'Subordinate structural officials must use struktural yellow-border SVG');
        assertSame(true, is_file(SARSIP_ROOT . '/assets/' . (string) $pb['rank_svg']), 'Structural rank SVG must exist');
        assertSame(false, array_key_exists('nip', $pb), 'Structural officials must not expose NIP');
    }

    // 3. Full render check with a temporary approved leave today for a NON-STRUCTURAL employee: ZERO non-structural names & ZERO NIPs anywhere!
    $samplePeg = $pdo->query(
        "SELECT id_pegawai, nama_lengkap, nip FROM pegawai
         WHERE LENGTH(TRIM(nama_lengkap)) >= 8
           AND LOWER(jabatan) NOT LIKE '%kepala kantor%'
           AND LOWER(jabatan) NOT LIKE '%kepala subbagian%'
           AND LOWER(jabatan) NOT LIKE '%kepala seksi%'
         ORDER BY id_pegawai ASC LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);
    $leaderNips = $pdo->query(
        "SELECT nip FROM pegawai
         WHERE LOWER(jabatan) LIKE '%kepala kantor%'
            OR LOWER(jabatan) LIKE '%kepala subbagian%'
            OR LOWER(jabatan) LIKE '%kepala seksi%'"
    )->fetchAll(PDO::FETCH_COLUMN);
    $idJenis = (int) ($pdo->query('SELECT id_jenis FROM cuti_jenis ORDER BY id_jenis ASC LIMIT 1')->fetchColumn() ?: 0);
    $tmpCutiId = 0;
    try {
        if (is_array($samplePeg) && $idJenis > 0) {
            $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d');
            $nomor = 'TEST-PORTAL-PII-' . bin2hex(random_bytes(3));
            $pdo->prepare(
                "INSERT INTO cuti_permohonan (id_pegawai, id_jenis, nomor_surat, tgl_pengajuan, tgl_mulai, tgl_selesai, total_hari, alasan, alamat_selama_cuti, status)
                 VALUES (?, ?, ?, ?, ?, ?, 1, 'Uji privasi portal', 'Kendari', 'approved')"
            )->execute([(int) $samplePeg['id_pegawai'], $idJenis, $nomor, $today, $today, $today]);
            $tmpCutiId = (int) $pdo->lastInsertId();
        }

        $portalInfo = PortalInfoService::build($pdo, $qrOk);
        $settings = (new AppSettingModel($pdo))->get();
        $hasLogo = true;
        $autoOpenLogin = false;
        $loginError = '';

        $obLevel = ob_get_level();
        ob_start();
        try {
            require SARSIP_ROOT . '/views/auth/landing.php';
            $html = (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }
            throw $e;
        }

        // Accessibility & 9-slide carousel structure
        assertTrue(str_contains($html, 'aria-roledescription="carousel"'), 'landing.php must expose carousel role description');
        assertSame(9, substr_count($html, 'aria-roledescription="slide"'), 'landing.php must render 9 slides');
        assertSame(1, substr_count($html, 'fetchpriority="high"'), 'Only Slide 1 LCP image must use fetchpriority=high');
        assertSame(8, substr_count($html, 'fetchpriority="low"'), 'All 8 hero images in Slides 2-9 must use fetchpriority=low');
        assertSame(8, substr_count($html, 'loading="lazy"'), 'All 8 hero images in Slides 2-9 must use loading=lazy');
        assertTrue(str_contains($html, 'data-portal-pause'), 'landing.php must provide pause/play button');
        assertTrue(!preg_match('/data-portal-pause[^>]*aria-pressed/', $html), 'Pause button whose label changes must NOT set aria-pressed');
        assertTrue(str_contains($html, 'id="loginDialog"'), 'landing.php must keep loginDialog modal');

        // Header cleanup & 4 quick-jump cards inside <header>
        assertSame(false, str_contains($html, 'Papan Informasi Publik'), 'landing.php must NOT contain Papan Informasi Publik intro strip');
        assertTrue(preg_match('/<header\b[^>]*>(.*?)<\/header>/s', $html, $hm) === 1, 'landing.php must contain a <header>');
        assertSame(4, substr_count($hm[1], 'portal-header-card'), '<header> must contain 4 portal-header-card summary buttons');
        assertTrue(substr_count($html, '>BASARNAS<') >= 9, 'Every slide figure must show the official BASARNAS badge');

        // ZERO progress bars inside slide bodies
        assertSame(false, str_contains($html, 'style="width:'), 'landing.php must NOT render any inline progress bars on personnel counts');

        // Official Basarnas rank SVGs & structural org chart names/ranks rendered
        foreach ([
            'pangkat-iva-komando.svg',
            'pangkat-iiid-struktural.svg',
            'pangkat-iiic-struktural.svg',
            'pangkat-iia.svg',
            'pangkat-iiia.svg',
            'pangkat-iva.svg',
        ] as $svgFile) {
            assertTrue(str_contains($html, $svgFile), "landing.php must reference official rank SVG {$svgFile}");
            assertSame(true, is_file(SARSIP_ROOT . '/assets/images/pangkat/' . $svgFile), "Rank SVG {$svgFile} must exist");
        }
        assertTrue(str_contains($html, 'aria-label="Struktur Organisasi Unsur Pimpinan"'), 'Slide 7 must expose org chart aria-label');
        assertSame(false, str_contains($html, 'Ringkasan status operasi pencarian dan pertolongan yang terintegrasi'), 'Slide 1 unnecessary explanatory subheader must be removed');
        assertSame(false, str_contains($html, 'Gunakan akun Administrator, Admin, Kepegawaian'), 'Login modal unnecessary explanatory subheader must be removed');
        assertTrue(str_contains($html, (string) $kepala['nama']), 'Slide 7 must display Kepala Kantor name');
        foreach ($bawah as $pb) {
            assertTrue(str_contains($html, (string) $pb['nama']), 'Slide 7 must display subordinate official name: ' . $pb['nama']);
        }

        // No forbidden abbreviations
        foreach (['Pranata PP', 'JF Pranata', 'Penata Kelola PP', 'S: ', 'DP: '] as $abbr) {
            assertSame(false, str_contains($html, $abbr), "landing.php must NOT contain abbreviation '{$abbr}'");
        }

        // All 9 WebP assets present & referenced; obsolete files deleted
        foreach ([
            'portal-ops-sar.webp',
            'portal-cuti-siaga.webp',
            'portal-sdm-pegawai.webp',
            'portal-jab-pranata.webp',
            'portal-jab-abk.webp',
            'portal-jab-pelaksana.webp',
            'portal-jab-struktural.webp',
            'portal-jab-penata-kelola.webp',
            'portal-jab-fungsional-lain.webp',
        ] as $imgFile) {
            assertTrue(str_contains($html, $imgFile), "landing.php must reference {$imgFile}");
            assertSame(true, is_file(SARSIP_ROOT . '/assets/images/portal/' . $imgFile), "{$imgFile} must exist");
        }
        foreach ([
            'portal-jabatan-formasi.webp',
            'portal-role-abk.webp',
            'portal-role-struktural.webp',
        ] as $oldFile) {
            assertSame(false, is_file(SARSIP_ROOT . '/assets/images/portal/' . $oldFile), "Old {$oldFile} must be removed");
        }

        // Zero non-structural PII leak & ZERO structural NIP leak
        foreach ($leaderNips as $ln) {
            $lnStr = trim((string) $ln);
            if (strlen($lnStr) >= 8) {
                assertSame(false, str_contains($html, $lnStr), 'landing.php must NOT leak structural official NIP');
            }
        }
        if (is_array($samplePeg)) {
            $nameNeedle = trim((string) ($samplePeg['nama_lengkap'] ?? ''));
            $nipNeedle = trim((string) ($samplePeg['nip'] ?? ''));
            if ($nameNeedle !== '') {
                assertSame(false, stripos($html, $nameNeedle) !== false, 'landing.php must NOT leak non-structural employee name even when on leave today');
            }
            if (strlen($nipNeedle) >= 8) {
                assertSame(false, str_contains($html, $nipNeedle), 'landing.php must NOT leak employee NIP');
            }
            assertTrue((int) $portalInfo['cuti']['sedang_cuti_hari_ini'] >= 1, 'Temp approved leave today must increment sedang_cuti_hari_ini');
        }
    } finally {
        if ($tmpCutiId > 0) {
            $pdo->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?')->execute([$tmpCutiId]);
        }
    }

    // JS safety check (no innerHTML / alert / confirm / prompt)
    $jsSrc = (string) file_get_contents(SARSIP_ROOT . '/assets/js/portal_landing.js');
    assertTrue(!str_contains($jsSrc, 'innerHTML'), 'portal_landing.js must not use innerHTML');
    assertTrue(preg_match('/(?<![.\w$])(?:window\.)?(?:alert|confirm|prompt)\s*\(/', $jsSrc) !== 1, 'portal_landing.js must not use native alert/confirm/prompt');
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
