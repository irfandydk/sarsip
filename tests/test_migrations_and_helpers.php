<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

$tests = [];

$tests['test_migrate_idempotent'] = static function (): void {
    $migrateScript = escapeshellarg(SARSIP_ROOT . '/database/migrate.php');
    $out1 = [];
    $code1 = 0;
    exec('php ' . $migrateScript . ' 2>&1', $out1, $code1);
    assertSame(0, $code1, 'First migrate.php run failed: ' . implode("\n", $out1));

    $out2 = [];
    $code2 = 0;
    exec('php ' . $migrateScript . ' 2>&1', $out2, $code2);
    assertSame(0, $code2, 'Second migrate.php run failed: ' . implode("\n", $out2));
    $joined2 = implode("\n", $out2);
    assertTrue(str_contains($joined2, '0 migrations pending'), 'Second run must report 0 migrations pending, got: ' . $joined2);

    $pdo = Database::pdo();
    assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE), 'ERRMODE must be EXCEPTION');
    assertSame(false, (bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES), 'EMULATE_PREPARES must be false');
    assertSame('+08:00', (string) $pdo->query('SELECT @@session.time_zone')->fetchColumn(), 'Timezone must be +08:00 (WITA)');

    // klasifikasi_arsip synced to official Perka BNPP PK.3 Tahun 2018 (313 codes)
    $klasCount = (int) $pdo->query('SELECT COUNT(*) FROM klasifikasi_arsip')->fetchColumn();
    assertSame(313, $klasCount, 'klasifikasi_arsip count must be 313 (Perka BNPP PK.3 Tahun 2018)');

    $ku04Desc = (string) $pdo->query("SELECT deskripsi FROM klasifikasi_arsip WHERE kode = 'KU.04' LIMIT 1")->fetchColumn();
    assertSame(285, strlen($ku04Desc), 'KU.04 deskripsi must be stored intact without truncation (285 chars)');

    foreach (['DI.02.04', 'KSG.02.03', 'BNP.02.03'] as $reqKode) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM klasifikasi_arsip WHERE kode = ?');
        $chk->execute([$reqKode]);
        assertSame(1, (int) $chk->fetchColumn(), "Official PK.3/2018 code {$reqKode} must exist in klasifikasi_arsip");
    }
    foreach (['-', 'KSG.03', 'BNP.03'] as $legacyKode) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM klasifikasi_arsip WHERE kode = ?');
        $chk->execute([$legacyKode]);
        assertSame(0, (int) $chk->fetchColumn(), "Legacy non-PK.3/2018 code {$legacyKode} must be removed from klasifikasi_arsip");
    }

    // Existing 5 SQL views still queryable
    foreach (['view_sk', 'view_surat_keluar', 'view_surat_masuk', 'view_surat_perintah', 'view_surat_pernyataan'] as $view) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM `{$view}`");
        assertTrue($stmt !== false, "View {$view} must remain queryable");
    }

    // 7 new tables exist
    $requiredTables = [
        'schema_migrations',
        'master_akun_mak',
        'master_sbu',
        'sppd_perjalanan',
        'sppd_peserta',
        'sppd_sptjm',
        'document_canvas_drafts',
    ];
    foreach ($requiredTables as $table) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $stmt->execute([$table]);
        assertSame(1, (int) $stmt->fetchColumn(), "Table {$table} must exist");
    }

    // Additive columns exist
    $requiredColumns = [
        'app_settings' => ['kode_unit_pencipta', 'kota_instansi', 'kode_satker', 'tgl_dipa', 'nomor_dipa', 'id_pejabat_ppk', 'id_pejabat_bendahara', 'sptjm_kode_klas', 'sptjm_start_urut'],
        'pegawai' => ['pangkat_golongan', 'tingkat_biaya', 'tanggal_lahir', 'no_rekening', 'nama_bank'],
        'cuti_permohonan' => ['nomor_urut'],
        'master_jenis_naskah' => ['pola_nomor', 'butuh_sifat', 'butuh_tujuan', 'is_active'],
        'penomoran_surat' => ['sifat_surat', 'created_by'],
        'documents' => ['tgl_terima'],
        'sppd_perjalanan' => ['id_doc', 'sptjm_penerima', 'sptjm_uraian', 'sptjm_ppn', 'sptjm_pph', 'sptjm_tgl'],
        'sppd_peserta' => ['penginapan_satuan', 'tgl_uang_harian', 'tgl_penginapan', 'transport_rincian_json'],
    ];
    foreach ($requiredColumns as $table => $columns) {
        $stmt = $pdo->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $stmt->execute([$table]);
        $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($columns as $col) {
            assertTrue(in_array($col, $existing, true), "Column {$table}.{$col} must exist");
        }
    }

    $idxStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sppd_perjalanan' AND INDEX_NAME = 'idx_sppd_doc'"
    );
    $idxStmt->execute();
    assertSame(1, (int) $idxStmt->fetchColumn(), 'Index sppd_perjalanan.idx_sppd_doc must exist');

    // users.role ENUM contains 5 active roles (including pengadaan)
    $stmt = $pdo->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'");
    $colType = strtolower((string) $stmt->fetchColumn());
    assertSame("enum('administrator','admin','kepegawaian','keuangan','pengadaan')", $colType, 'users.role ENUM must contain exactly 5 roles');
    assertTrue(!str_contains($colType, 'pic_admin'), 'pic_admin must not exist in users.role enum');

    // Attempt inserting pic_admin must fail
    $failedInvalidRole = false;
    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES ('__test_invalid_role__', 'x', 'Test', 'pic_admin')");
        $ins->execute();
    } catch (PDOException $e) {
        $failedInvalidRole = true;
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
    assertTrue($failedInvalidRole, 'Inserting pic_admin into users.role must fail');

    // Accounts administrator & keuangan exist with bcrypt (username may be customized by operator)
    foreach (['administrator', 'keuangan'] as $reqRole) {
        $stmt = $pdo->prepare('SELECT password, role FROM users WHERE role = ?');
        $stmt->execute([$reqRole]);
        $rows = $stmt->fetchAll();
        assertTrue(count($rows) >= 1, "Account with role {$reqRole} must exist");
        assertSame($reqRole, $rows[0]['role'], "Account {$reqRole} role mismatch");
        assertTrue(str_starts_with($rows[0]['password'], '$2y$') || str_starts_with($rows[0]['password'], '$2b$'), "Account {$reqRole} password must be bcrypt");
    }

    // Defaults seeded
    $setting = $pdo->query('SELECT * FROM app_settings WHERE id = 1')->fetch();
    assertSame('SARKDI', $setting['kode_unit_pencipta'], 'kode_unit_pencipta default');
    assertSame('Kendari', $setting['kota_instansi'], 'kota_instansi default');
    assertSame('614816', $setting['kode_satker'], 'kode_satker default');
    assertSame('KU.006', $setting['sptjm_kode_klas'], 'sptjm_kode_klas default');
    assertSame(1, (int) $setting['sptjm_start_urut'], 'sptjm_start_urut default');

    $jenisRows = $pdo->query('SELECT nama_jenis, kode_jenis, butuh_sifat, butuh_tujuan FROM master_jenis_naskah')->fetchAll();
    $jenisMap = [];
    foreach ($jenisRows as $j) {
        $jenisMap[$j['nama_jenis']] = $j;
    }
    foreach (['SK', 'Surat Perintah', 'Surat Pernyataan', 'Surat Keluar', 'Pengumuman', 'Nota Dinas', 'Undangan', 'Surat Edaran', 'Surat Masuk'] as $nama) {
        assertTrue(isset($jenisMap[$nama]), "master_jenis_naskah must contain {$nama}");
    }
    assertSame(1, (int) $jenisMap['Surat Keluar']['butuh_sifat'], 'Surat Keluar butuh_sifat');
    assertSame(1, (int) $jenisMap['Surat Keluar']['butuh_tujuan'], 'Surat Keluar butuh_tujuan');
    assertSame(1, (int) $jenisMap['Undangan']['butuh_tujuan'], 'Undangan butuh_tujuan');

    $makCount = (int) $pdo->query("SELECT COUNT(*) FROM master_akun_mak WHERE kode_mak = '524111'")->fetchColumn();
    assertTrue($makCount >= 1, 'master_akun_mak must have seed 524111');
    $sbu130 = (int) $pdo->query('SELECT COUNT(*) FROM master_sbu WHERE uang_harian = 130000')->fetchColumn();
    $sbu260 = (int) $pdo->query('SELECT COUNT(*) FROM master_sbu WHERE uang_harian = 260000')->fetchColumn();
    assertTrue($sbu130 >= 1 && $sbu260 >= 1, 'master_sbu must have seed 130000 and 260000');
};

$tests['test_app_url_helper_subpath_and_root'] = static function (): void {
    $origServer = $_SERVER;
    $origEnv = getenv('APP_URL');
    putenv('APP_URL');

    try {
        $_SERVER['SCRIPT_NAME'] = '/sarsip/index.php';
        $_SERVER['HTTP_HOST'] = 'example.local';
        unset($_SERVER['HTTPS']);
        assertSame('/sarsip', AppUrlHelper::basePath(), 'Subpath basePath');
        assertSame('http://example.local/sarsip', AppUrlHelper::baseUrl(), 'Subpath baseUrl');
        assertSame('/sarsip/index.php?page=validasi_qr&hash=abc', AppUrlHelper::url('?page=validasi_qr&hash=abc'), 'Subpath query URL');
        $versionedAsset = AppUrlHelper::asset('css/tailwind.css');
        assertTrue(
            preg_match('#^/sarsip/assets/css/tailwind\.css\?v=\d+$#', $versionedAsset) === 1,
            'Subpath asset URL must append ?v=filemtime by default, got: ' . $versionedAsset
        );
        assertSame('/sarsip/assets/css/tailwind.css', AppUrlHelper::asset('css/tailwind.css', false), 'Subpath unversioned asset URL');

        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['HTTPS'] = 'on';
        assertSame('', AppUrlHelper::basePath(), 'Root basePath');
        assertSame('https://example.local', AppUrlHelper::baseUrl(), 'Root HTTPS baseUrl');
        assertSame('/index.php?page=dashboard', AppUrlHelper::url('?page=dashboard'), 'Root query URL');
    } finally {
        $_SERVER = $origServer;
        if ($origEnv === false) {
            putenv('APP_URL');
        } else {
            putenv('APP_URL=' . $origEnv);
        }
    }
};

$tests['test_terbilang_dan_date_helper'] = static function (): void {
    $terbilang = TerbilangHelper::rupiah(1820000);
    assertTrue(str_contains(strtolower($terbilang), 'satu juta delapan ratus dua puluh ribu rupiah'), 'Terbilang 1820000 got: ' . $terbilang);
    assertSame('Satu juta delapan ratus dua puluh ribu rupiah', $terbilang, 'Terbilang exact casing');
    assertSame('Nol rupiah', TerbilangHelper::rupiah(0), 'Terbilang 0');

    assertSame('I', DateHelper::bulanRomawi(1), 'Bulan I');
    assertSame('IX', DateHelper::bulanRomawi(9), 'Bulan IX');
    assertSame('XII', DateHelper::bulanRomawi(12), 'Bulan XII');
    assertSame('27 September 2026', DateHelper::formatIndo('2026-09-27'), 'Format indo');
    assertSame('-', DateHelper::formatIndo(null), 'Format indo null');
    assertSame(1, DateHelper::lamaHariInklusif('2026-09-27', '2026-09-27'), 'Inklusif same day');
    assertSame(3, DateHelper::lamaHariInklusif('2026-09-27', '2026-09-29'), 'Inklusif 3 days');
    assertSame(4, DateHelper::hitungHariKerja('2026-10-05', '2026-10-09', ['2026-10-07']), 'Hari kerja minus 1 holiday');

    // Short Indonesian date formatting helpers (Migration 006 / Rincian Biaya IMG_4819)
    assertSame('06 Okt 2026', DateHelper::formatIndoSingkat('2026-10-06'), 'formatIndoSingkat normal');
    assertSame('', DateHelper::formatIndoSingkat(null), 'formatIndoSingkat null');
    assertSame('', DateHelper::formatIndoSingkat(''), 'formatIndoSingkat empty');
    assertSame('', DateHelper::formatIndoSingkat('0000-00-00'), 'formatIndoSingkat zero date');
    assertSame('01 Agu 2026', DateHelper::formatIndoSingkat('2026-08-01'), 'formatIndoSingkat Agu leading zero');
    assertSame('15 Des 2026', DateHelper::formatIndoSingkat('2026-12-15'), 'formatIndoSingkat Des');

    assertSame('Tanggal 06 s.d 08 Okt 2026', DateHelper::formatRentangTanggalSingkat('2026-10-06', '2026-10-08'), 'Rentang same month');
    assertSame('Tanggal 30 Okt s.d 02 Nov 2026', DateHelper::formatRentangTanggalSingkat('2026-10-30', '2026-11-02'), 'Rentang cross month');
    assertSame('Tanggal 30 Des 2026 s.d 02 Jan 2027', DateHelper::formatRentangTanggalSingkat('2026-12-30', '2027-01-02'), 'Rentang cross year');
    assertSame('Tanggal 06 Okt 2026', DateHelper::formatRentangTanggalSingkat('2026-10-06', '2026-10-06'), 'Rentang same day');

    assertSame('', DateHelper::formatRentangPenginapanSingkat('2026-10-06', 0), 'Penginapan 0 malam');
    assertSame('', DateHelper::formatRentangPenginapanSingkat('2026-10-06', -1), 'Penginapan negative malam');
    assertSame('Tanggal 06 Okt 2026', DateHelper::formatRentangPenginapanSingkat('2026-10-06', 1), 'Penginapan 1 malam');
    assertSame('Tanggal 06 dan 07 Okt 2026', DateHelper::formatRentangPenginapanSingkat('2026-10-06', 2), 'Penginapan 2 malam same month');
    assertSame('Tanggal 31 Okt dan 01 Nov 2026', DateHelper::formatRentangPenginapanSingkat('2026-10-31', 2), 'Penginapan 2 malam cross month');
    assertSame('Tanggal 31 Des 2026 dan 01 Jan 2027', DateHelper::formatRentangPenginapanSingkat('2026-12-31', 2), 'Penginapan 2 malam cross year');
    assertSame('Tanggal 06 s.d 08 Okt 2026', DateHelper::formatRentangPenginapanSingkat('2026-10-06', 3), 'Penginapan 3 malam');
};

$tests['test_upload_helper_rejects_php_disguised_as_pdf'] = static function (): void {
    $tmp = tempnam(sys_get_temp_dir(), 'sarsip_test_');
    file_put_contents($tmp, '<?php echo 1;');
    try {
        $threw = false;
        $msg = '';
        try {
            UploadHelper::store(
                [
                    'name' => 'fake.pdf',
                    'type' => 'application/pdf',
                    'tmp_name' => $tmp,
                    'error' => UPLOAD_ERR_OK,
                    'size' => filesize($tmp),
                ],
                'tmp_merge',
                ['pdf'],
                ['application/pdf'],
                1024 * 1024
            );
        } catch (RuntimeException $e) {
            $threw = true;
            $msg = $e->getMessage();
        }
        assertTrue($threw, 'UploadHelper::store must reject PHP disguised as PDF');
        assertTrue(stripos($msg, 'mime') !== false, 'Rejection reason should mention MIME, got: ' . $msg);

        // Reject path traversal in subDir
        $traversalThrew = false;
        try {
            UploadHelper::store(
                [
                    'name' => 'fake.pdf',
                    'type' => 'application/pdf',
                    'tmp_name' => $tmp,
                    'error' => UPLOAD_ERR_OK,
                    'size' => filesize($tmp),
                ],
                '../config',
                ['pdf'],
                ['application/pdf'],
                1024 * 1024
            );
        } catch (RuntimeException $e) {
            $traversalThrew = true;
        }
        assertTrue($traversalThrew, 'UploadHelper::store must reject path traversal subDir');

        // Reject oversized file
        $sizeThrew = false;
        try {
            UploadHelper::store(
                [
                    'name' => 'fake.pdf',
                    'type' => 'application/pdf',
                    'tmp_name' => $tmp,
                    'error' => UPLOAD_ERR_OK,
                    'size' => 2048,
                ],
                'tmp_merge',
                ['pdf'],
                ['application/pdf'],
                1024
            );
        } catch (RuntimeException $e) {
            $sizeThrew = true;
        }
        assertTrue($sizeThrew, 'UploadHelper::store must reject oversized file');
    } finally {
        @unlink($tmp);
    }
};

$tests['test_security_flash_and_controller_signature'] = static function (): void {
    assertSame('&lt;script&gt;&quot;&#039;&amp;', SecurityHelper::e('<script>"\'&'), 'XSS escaping');
    assertSame('', SecurityHelper::e(null), 'Null escaping');
    assertSame('DESC', SecurityHelper::allowedSortDir('desc'), 'Sort dir desc');
    assertSame('ASC', SecurityHelper::allowedSortDir('INVALID; DROP TABLE users'), 'Sort dir invalid fallback');
    $safe = SecurityHelper::sanitizeFilename('../../evil name?.pdf');
    assertTrue(!str_contains($safe, '..') && !str_contains($safe, '/') && str_ends_with($safe, '.pdf'), 'Sanitize filename got: ' . $safe);

    $_SESSION = [];
    FlashHelper::add('success', 'Data berhasil disimpan', 'Berhasil');
    $flashes = FlashHelper::consume();
    assertSame(1, count($flashes), 'Should consume 1 flash');
    assertSame('success', $flashes[0]['type'], 'Flash type');
    assertSame('Data berhasil disimpan', $flashes[0]['message'], 'Flash message');
    assertSame('Berhasil', $flashes[0]['title'], 'Flash title');
    assertSame([], FlashHelper::consume(), 'Second consume must be empty');

    // Verify Ruling 1: both signatures match (string $type, string $message, string $title = '')
    $refFlash = new ReflectionMethod(FlashHelper::class, 'add');
    $refCtrl = new ReflectionMethod(Controller::class, 'flash');
    $flashParams = array_map(static fn (ReflectionParameter $p): string => $p->getName(), $refFlash->getParameters());
    $ctrlParams = array_map(static fn (ReflectionParameter $p): string => $p->getName(), $refCtrl->getParameters());
    assertSame(['type', 'message', 'title'], $flashParams, 'FlashHelper::add parameter order');
    assertSame(['type', 'message', 'title'], $ctrlParams, 'Controller::flash parameter order');
};

$tests['test_model_transaction_rollback'] = static function (): void {
    $model = new class extends Model {
        public function runRollbackTest(): void
        {
            $key = '__tx_rollback_test__';
            try {
                $this->transaction(function () use ($key): void {
                    $stmt = $this->db->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
                    $stmt->execute([$key]);
                    throw new RuntimeException('force rollback');
                });
            } catch (RuntimeException) {
                // expected
            }
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM schema_migrations WHERE version = ?');
            $stmt->execute([$key]);
            assertSame(0, (int) $stmt->fetchColumn(), 'Transaction must roll back on exception');
        }
    };
    $model->runRollbackTest();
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
