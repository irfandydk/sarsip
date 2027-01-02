<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

if (is_file(SARSIP_ROOT . '/models/AppSettingModel.php')) {
    require_once SARSIP_ROOT . '/models/AppSettingModel.php';
}
if (is_file(SARSIP_ROOT . '/models/DokumenAcuanModel.php')) {
    require_once SARSIP_ROOT . '/models/DokumenAcuanModel.php';
}
if (is_file(SARSIP_ROOT . '/models/MasterJraModel.php')) {
    require_once SARSIP_ROOT . '/models/MasterJraModel.php';
}
if (is_file(SARSIP_ROOT . '/services/PdfPageCounter.php')) {
    require_once SARSIP_ROOT . '/services/PdfPageCounter.php';
}
if (is_file(SARSIP_ROOT . '/services/RetentionService.php')) {
    require_once SARSIP_ROOT . '/services/RetentionService.php';
}
if (is_file(SARSIP_ROOT . '/services/JraRetentionService.php')) {
    require_once SARSIP_ROOT . '/services/JraRetentionService.php';
}
if (is_file(SARSIP_ROOT . '/models/ArsipBerkasModel.php')) {
    require_once SARSIP_ROOT . '/models/ArsipBerkasModel.php';
}
if (is_file(SARSIP_ROOT . '/models/DocumentModel.php')) {
    require_once SARSIP_ROOT . '/models/DocumentModel.php';
}
if (is_file(SARSIP_ROOT . '/models/PenomoranModel.php')) {
    require_once SARSIP_ROOT . '/models/PenomoranModel.php';
}
if (is_file(SARSIP_ROOT . '/models/ArsipLayananModel.php')) {
    require_once SARSIP_ROOT . '/models/ArsipLayananModel.php';
}
if (is_file(SARSIP_ROOT . '/models/ArsipPemindahanModel.php')) {
    require_once SARSIP_ROOT . '/models/ArsipPemindahanModel.php';
}
if (is_file(SARSIP_ROOT . '/helpers/DocStyleHelper.php')) {
    require_once SARSIP_ROOT . '/helpers/DocStyleHelper.php';
}
if (is_file(SARSIP_ROOT . '/models/DocumentCanvasModel.php')) {
    require_once SARSIP_ROOT . '/models/DocumentCanvasModel.php';
}
if (is_file(SARSIP_ROOT . '/services/DocumentCanvasService.php')) {
    require_once SARSIP_ROOT . '/services/DocumentCanvasService.php';
}
if (is_file(SARSIP_ROOT . '/services/WordExportService.php')) {
    require_once SARSIP_ROOT . '/services/WordExportService.php';
}
if (is_file(SARSIP_ROOT . '/services/ArsipBaCanvasBuilder.php')) {
    require_once SARSIP_ROOT . '/services/ArsipBaCanvasBuilder.php';
}
if (is_file(SARSIP_ROOT . '/services/ArsipBaWordBuilder.php')) {
    require_once SARSIP_ROOT . '/services/ArsipBaWordBuilder.php';
}
if (is_file(SARSIP_ROOT . '/services/SimpleXlsxBuilder.php')) {
    require_once SARSIP_ROOT . '/services/SimpleXlsxBuilder.php';
}
if (is_file(SARSIP_ROOT . '/services/ArsipExcelExportService.php')) {
    require_once SARSIP_ROOT . '/services/ArsipExcelExportService.php';
}
if (is_file(SARSIP_ROOT . '/services/AskiReportService.php')) {
    require_once SARSIP_ROOT . '/services/AskiReportService.php';
}
if (is_file(SARSIP_ROOT . '/models/PejabatModel.php')) {
    require_once SARSIP_ROOT . '/models/PejabatModel.php';
}
if (is_file(SARSIP_ROOT . '/models/MasterMakModel.php')) {
    require_once SARSIP_ROOT . '/models/MasterMakModel.php';
}
if (is_file(SARSIP_ROOT . '/models/MasterSbuModel.php')) {
    require_once SARSIP_ROOT . '/models/MasterSbuModel.php';
}
if (is_file(SARSIP_ROOT . '/models/SptjmModel.php')) {
    require_once SARSIP_ROOT . '/models/SptjmModel.php';
}
if (is_file(SARSIP_ROOT . '/helpers/DateHelper.php')) {
    require_once SARSIP_ROOT . '/helpers/DateHelper.php';
}
if (is_file(SARSIP_ROOT . '/models/SppdModel.php')) {
    require_once SARSIP_ROOT . '/models/SppdModel.php';
}
if (is_file(SARSIP_ROOT . '/controllers/FileViewController.php')) {
    require_once SARSIP_ROOT . '/controllers/FileViewController.php';
}
if (is_file(SARSIP_ROOT . '/controllers/DokumenAcuanController.php')) {
    require_once SARSIP_ROOT . '/controllers/DokumenAcuanController.php';
}
if (is_file(SARSIP_ROOT . '/controllers/MasterJraController.php')) {
    require_once SARSIP_ROOT . '/controllers/MasterJraController.php';
}
if (is_file(SARSIP_ROOT . '/controllers/SettingController.php')) {
    require_once SARSIP_ROOT . '/controllers/SettingController.php';
}
if (is_file(SARSIP_ROOT . '/core/Router.php')) {
    require_once SARSIP_ROOT . '/core/Router.php';
}

$tests = [];

$tests['test_phase1_schema_tables_columns_and_enum'] = static function (): void {
    $pdo = Database::pdo();

    $requiredTables = [
        'master_jra',
        'arsip_pemindahan',
        'arsip_berkas',
        'arsip_pemindahan_detail',
        'arsip_layanan',
    ];
    foreach ($requiredTables as $table) {
        $stmt = $pdo->prepare(
            'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($info), "Table {$table} must exist");
        assertSame('InnoDB', (string) ($info['ENGINE'] ?? ''), "Table {$table} must use InnoDB");
        assertSame('utf8mb4_unicode_ci', (string) ($info['TABLE_COLLATION'] ?? ''), "Table {$table} must use utf8mb4_unicode_ci");
    }

    $requiredColumns = [
        'documents' => [
            'id_berkas',
            'no_item_arsip',
            'uraian_informasi',
            'jumlah_lembar',
            'media_arsip',
            'skkaad',
            'is_vital',
            'id_jra',
            'tgl_retensi_inaktif',
            'nasib_akhir',
        ],
        'app_settings' => [
            'arsip_pencipta',
            'arsip_substansi',
            'arsip_ttd_menyetujui_pegawai_id',
            'arsip_ttd_petugas_pegawai_id',
            'arsip_ttd_petugas_jabatan',
            'arsip_ttd_mengetahui_pegawai_id',
            'aski_jumlah_arsiparis',
            'aski_jumlah_pengelola',
            'aski_narahubung_nama',
            'aski_narahubung_hp',
            'aski_arsip_vital_ket',
            'aski_arsip_terjaga_ket',
            'aski_naskah_khas_ket',
        ],
    ];
    foreach ($requiredColumns as $table => $columns) {
        $stmt = $pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);
        $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($columns as $col) {
            assertTrue(in_array($col, $existing, true), "Column {$table}.{$col} must exist");
        }
    }

    $enumStmt = $pdo->query(
        "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'keuangan_dokumen_acuan' AND COLUMN_NAME = 'modul'"
    );
    $modulEnum = strtolower((string) $enumStmt->fetchColumn());
    assertTrue(str_contains($modulEnum, "'master_jra'"), "keuangan_dokumen_acuan.modul ENUM must include 'master_jra', got: {$modulEnum}");
    assertTrue(str_contains($modulEnum, "'master_klasifikasi'"), "keuangan_dokumen_acuan.modul ENUM must include 'master_klasifikasi', got: {$modulEnum}");
    assertTrue(class_exists('DokumenAcuanModel'), 'DokumenAcuanModel must exist');
    assertSame('master_jra', DokumenAcuanModel::MODUL_MASTER_JRA, 'DokumenAcuanModel::MODUL_MASTER_JRA');
    assertSame('master_klasifikasi', DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI, 'DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI');
    assertTrue(in_array('master_jra', DokumenAcuanModel::MODUL_LIST, true), 'MODUL_LIST must include master_jra');
    assertTrue(in_array('master_klasifikasi', DokumenAcuanModel::MODUL_LIST, true), 'MODUL_LIST must include master_klasifikasi');
};

$tests['test_phase1_master_jra_seed_integrity'] = static function (): void {
    $pdo = Database::pdo();

    $total = (int) $pdo->query('SELECT COUNT(*) FROM master_jra')->fetchColumn();
    assertTrue($total >= 150, "master_jra must have >= 150 seeded series, got {$total}");

    $uniqueKode = (int) $pdo->query('SELECT COUNT(DISTINCT kode_seri) FROM master_jra')->fetchColumn();
    assertSame($total, $uniqueKode, 'master_jra.kode_seri must be unique across all rows');

    $fasExpected = ['PR', 'KS', 'KU', 'PL', 'ADM', 'HM', 'HK', 'KP', 'DL', 'OT', 'PS', 'DI'];
    $fasStmt = $pdo->query("SELECT DISTINCT grup_primer FROM master_jra WHERE jenis_jra = 'fasilitatif'");
    $fasActual = $fasStmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($fasExpected as $grup) {
        assertTrue(in_array($grup, $fasActual, true), "Fasilitatif grup_primer {$grup} must exist in master_jra");
    }

    $subExpected = ['KBJ', 'OPS', 'KSG', 'KOM', 'SP', 'BNG', 'BNP'];
    $subStmt = $pdo->query("SELECT DISTINCT grup_primer FROM master_jra WHERE jenis_jra = 'substantif'");
    $subActual = $subStmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($subExpected as $grup) {
        assertTrue(in_array($grup, $subActual, true), "Substantif grup_primer {$grup} must exist in master_jra");
    }

    $validNasib = ['musnah', 'permanen', 'dinilai_kembali', 'berkas_perseorangan'];
    $badNasib = (int) $pdo->query(
        "SELECT COUNT(*) FROM master_jra WHERE nasib_akhir NOT IN ('" . implode("','", $validNasib) . "')"
    )->fetchColumn();
    assertSame(0, $badNasib, 'No invalid nasib_akhir values allowed');

    $validPemicu = [
        'sejak_diciptakan',
        'setelah_ta_berakhir',
        'setelah_tidak_berlaku',
        'selama_berlaku',
        'setelah_selesai_tindak_lanjut',
        'setelah_diperbarui',
        'setelah_sk_ditetapkan',
        'setelah_berhenti_pensiun',
        'setelah_sertifikat',
    ];
    $badPemicu = (int) $pdo->query(
        "SELECT COUNT(*) FROM master_jra WHERE retensi_aktif_pemicu NOT IN ('" . implode("','", $validPemicu) . "')"
    )->fetchColumn();
    assertSame(0, $badPemicu, 'No invalid retensi_aktif_pemicu values allowed');

    $orphanKlas = $pdo->query(
        'SELECT m.kode_seri, m.kode_klasifikasi
         FROM master_jra m
         LEFT JOIN klasifikasi_arsip k ON k.kode = m.kode_klasifikasi
         WHERE m.kode_klasifikasi IS NOT NULL AND k.kode IS NULL'
    )->fetchAll(PDO::FETCH_ASSOC);
    assertSame([], $orphanKlas, 'Every non-null master_jra.kode_klasifikasi must exist in klasifikasi_arsip: ' . json_encode($orphanKlas));
};

$tests['test_phase1_master_jra_model_crud_and_lookup'] = static function (): void {
    assertTrue(class_exists('MasterJraModel'), 'MasterJraModel class must exist');
    $model = new MasterJraModel();

    $allRows = $model->all();
    assertTrue(count($allRows) >= 150, 'MasterJraModel::all() must return >= 150 rows');

    $opsRows = $model->all(['jenis_jra' => 'substantif', 'grup_primer' => 'OPS']);
    assertTrue(count($opsRows) >= 5, 'OPS substantif filter must return >= 5 rows');

    $cutiMatches = $model->findByKodeAndKategori('KP.05', 'Cuti');
    assertTrue(count($cutiMatches) >= 3, 'findByKodeAndKategori(KP.05, Cuti) must return >= 3 series, got ' . count($cutiMatches));

    $ksgMatches = $model->findByKodeAndKategori('KSG.02.01', 'Surat Perintah');
    assertTrue(count($ksgMatches) >= 1, 'findByKodeAndKategori(KSG.02.01, Surat Perintah) must return >= 1 rule');
    assertSame('KSG.02.01', (string) $ksgMatches[0]['kode_klasifikasi'], 'Top match for KSG.02.01 must be exact code match');

    $fallbackMatches = $model->findByKodeAndKategori('KP.05.99', '');
    assertTrue(count($fallbackMatches) >= 3, 'findByKodeAndKategori(KP.05.99) must fall back to parent prefix KP.05');

    // Strict ENUM validation
    $threw = false;
    try {
        $model->create([
            'kode_seri' => '__TEST-INVALID__',
            'jenis_jra' => 'fasilitatif',
            'grup_primer' => 'PR',
            'nama_seri' => 'Invalid Enum Test',
            'retensi_aktif_tahun' => 1,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'retensi_aktif_teks' => '1 Tahun',
            'retensi_inaktif_tahun' => 1,
            'retensi_inaktif_teks' => '1 Tahun',
            'nasib_akhir' => 'hapus_permanen_ngawur',
            'skkaad_default' => 'Biasa',
        ]);
    } catch (InvalidArgumentException) {
        $threw = true;
    }
    assertTrue($threw, 'MasterJraModel::create must throw InvalidArgumentException on invalid nasib_akhir');

    $createdId = 0;
    try {
        $createdId = $model->create([
            'kode_seri' => '__TEST-JRA-CRUD__',
            'jenis_jra' => 'fasilitatif',
            'grup_primer' => 'ADM',
            'kode_klasifikasi' => 'ADM.01.02',
            'urutan_pedoman' => 9999,
            'nama_seri' => 'Seri Pengujian Sementara',
            'sub_seri' => 'Sub Seri Uji',
            'kata_kunci_kategori' => 'Nota Dinas',
            'retensi_aktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'setelah_ta_berakhir',
            'retensi_aktif_teks' => '2 Tahun setelah tahun anggaran berakhir',
            'retensi_inaktif_tahun' => 3,
            'retensi_inaktif_teks' => '3 Tahun',
            'nasib_akhir' => 'dinilai_kembali',
            'skkaad_default' => 'Terbatas',
            'keterangan_jra' => 'Catatan pengujian',
            'is_default_for_kode' => 0,
            'is_active' => 1,
        ]);
        assertTrue($createdId > 0, 'create() must return positive id_jra');

        $found = $model->find($createdId);
        assertTrue(is_array($found), 'find() must return newly created row');
        assertSame('__TEST-JRA-CRUD__', (string) $found['kode_seri'], 'kode_seri mismatch');
        assertSame('dinilai_kembali', (string) $found['nasib_akhir'], 'nasib_akhir mismatch');
        assertSame(false, $model->isReferenced($createdId), 'New unlinked JRA must not be referenced');

        $updated = $model->update($createdId, [
            'nama_seri' => 'Seri Pengujian Diperbarui',
            'retensi_inaktif_tahun' => 4,
            'retensi_inaktif_teks' => '4 Tahun',
            'nasib_akhir' => 'musnah',
        ]);
        assertTrue($updated, 'update() must return true');
        $after = $model->find($createdId);
        assertSame('Seri Pengujian Diperbarui', (string) $after['nama_seri'], 'updated nama_seri');
        assertSame(4, (int) $after['retensi_inaktif_tahun'], 'updated retensi_inaktif_tahun');
        assertSame('musnah', (string) $after['nasib_akhir'], 'updated nasib_akhir');
    } finally {
        if ($createdId > 0) {
            $model->delete($createdId);
        }
    }
    assertSame(null, $model->find($createdId), 'Deleted JRA must return null on find()');
};

$tests['test_phase1_pdf_page_counter'] = static function (): void {
    assertTrue(class_exists('PdfPageCounter'), 'PdfPageCounter class must exist');

    $tmpFiles = [];
    try {
        $makePdf = static function (int $pages) use (&$tmpFiles): string {
            $path = tempnam(sys_get_temp_dir(), 'sarsip_pdf_') . '.pdf';
            $tmpFiles[] = $path;
            $pdf = new \FPDF();
            $pdf->SetFont('Arial', '', 12);
            for ($i = 1; $i <= $pages; $i++) {
                $pdf->AddPage();
                $pdf->Cell(40, 10, "Halaman {$i}");
            }
            $pdf->Output('F', $path);
            return $path;
        };

        $pdf1 = $makePdf(1);
        $pdf3 = $makePdf(3);

        $corrupt = tempnam(sys_get_temp_dir(), 'sarsip_bad_') . '.pdf';
        $tmpFiles[] = $corrupt;
        file_put_contents($corrupt, '%PDF-1.4 CORRUPTED NOT VALID XREF');

        $notPdf = tempnam(sys_get_temp_dir(), 'sarsip_txt_') . '.txt';
        $tmpFiles[] = $notPdf;
        file_put_contents($notPdf, 'plain text file not a pdf');

        assertSame(1, PdfPageCounter::countPages($pdf1), '1-page PDF must return 1');
        assertSame(3, PdfPageCounter::countPages($pdf3), '3-page PDF must return 3');
        assertTrue(PdfPageCounter::countPages($corrupt) >= 1, 'Corrupt PDF must safely return >= 1');
        assertTrue(PdfPageCounter::countPages($notPdf) >= 1, 'Non-PDF file must safely return >= 1');
        assertTrue(PdfPageCounter::countPages('/nonexistent/file.pdf') >= 1, 'Missing file must safely return >= 1');
        assertTrue(PdfPageCounter::countPages('') >= 1, 'Empty path must safely return >= 1');
    } finally {
        foreach ($tmpFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
};

$tests['test_phase1_app_settings_new_columns_and_no_hardcoded_pii'] = static function (): void {
    $model = new AppSettingModel();
    $orig = $model->get();

    $newCols = [
        'arsip_pencipta',
        'arsip_substansi',
        'arsip_ttd_menyetujui_pegawai_id',
        'arsip_ttd_petugas_pegawai_id',
        'arsip_ttd_petugas_jabatan',
        'arsip_ttd_mengetahui_pegawai_id',
        'aski_jumlah_arsiparis',
        'aski_jumlah_pengelola',
        'aski_narahubung_nama',
        'aski_narahubung_hp',
        'aski_arsip_vital_ket',
        'aski_arsip_terjaga_ket',
        'aski_naskah_khas_ket',
    ];
    foreach ($newCols as $col) {
        assertTrue(array_key_exists($col, $orig), "AppSettingModel::get() must expose {$col}");
    }

    // (a) Migration must not define hardcoded signatory IDs, personal names, or phone numbers
    $migrationPath = SARSIP_ROOT . '/database/migrations/016_add_jra_pemberkasan_aski.php';
    $migrationSrc = file_get_contents($migrationPath);
    assertTrue(is_string($migrationSrc) && $migrationSrc !== '', 'Migration 016 file must be readable');
    foreach ([
        'arsip_ttd_menyetujui_pegawai_id' => 'INT NULL',
        'arsip_ttd_petugas_pegawai_id' => 'INT NULL',
        'arsip_ttd_mengetahui_pegawai_id' => 'INT NULL',
        'aski_narahubung_nama' => 'VARCHAR(150) NULL',
        'aski_narahubung_hp' => 'VARCHAR(40) NULL',
    ] as $col => $expectedDef) {
        $pattern = "/addColumnIfMissing\('app_settings',\s*'" . preg_quote($col, '/') . "',\s*'" . preg_quote($expectedDef, '/') . "'\)/";
        assertTrue(
            preg_match($pattern, $migrationSrc) === 1,
            "Migration 016 must define app_settings.{$col} as '{$expectedDef}' without hardcoded defaults"
        );
    }

    // (b) AppSettingModel::$defaults (unconfigured row shape) must contain no hardcoded PII
    $modelSrc = file_get_contents(SARSIP_ROOT . '/models/AppSettingModel.php');
    assertTrue(is_string($modelSrc) && $modelSrc !== '', 'AppSettingModel.php must be readable');
    $defaultsMatch = [];
    assertTrue(
        preg_match('/\$defaults\s*=\s*\[(.*?)\];/s', $modelSrc, $defaultsMatch) === 1,
        'AppSettingModel::get() must define $defaults array'
    );
    $defaultsSrc = $defaultsMatch[1];
    foreach ([
        'arsip_ttd_menyetujui_pegawai_id' => 'null',
        'arsip_ttd_petugas_pegawai_id' => 'null',
        'arsip_ttd_mengetahui_pegawai_id' => 'null',
        'aski_narahubung_nama' => "''",
        'aski_narahubung_hp' => "''",
    ] as $col => $expectedLiteral) {
        $pattern = "/'" . preg_quote($col, '/') . "'\s*=>\s*" . preg_quote($expectedLiteral, '/') . '\s*,/';
        assertTrue(
            preg_match($pattern, $defaultsSrc) === 1,
            "AppSettingModel::\$defaults['{$col}'] must default to {$expectedLiteral}"
        );
    }

    // (c) Round-trip update/get persists & casts all 13 columns, preserving exact raw DB row
    $pdo = Database::pdo();
    $rawRow = $pdo->query('SELECT * FROM app_settings ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($rawRow) && isset($rawRow['id']), 'app_settings must contain a row');
    $rawId = (int) $rawRow['id'];
    $pegawaiId = $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn();
    $testPid = $pegawaiId !== false ? (int) $pegawaiId : null;

    try {
        $ok = $model->update([
            'arsip_pencipta' => 'TU Uji Unit',
            'arsip_substansi' => 'Substansi Uji',
            'arsip_ttd_menyetujui_pegawai_id' => $testPid ?? '',
            'arsip_ttd_petugas_pegawai_id' => '',
            'arsip_ttd_petugas_jabatan' => 'Pengelola Arsip Uji',
            'arsip_ttd_mengetahui_pegawai_id' => 0,
            'aski_jumlah_arsiparis' => '2',
            'aski_jumlah_pengelola' => '5',
            'aski_narahubung_nama' => 'Narahubung Uji',
            'aski_narahubung_hp' => '080000000000',
            'aski_arsip_vital_ket' => 'Vital Uji',
            'aski_arsip_terjaga_ket' => 'Terjaga Uji',
            'aski_naskah_khas_ket' => 'Khas Uji',
        ]);
        assertTrue($ok, 'AppSettingModel::update() must succeed for 13 new columns');

        $saved = $model->get();
        assertSame('TU Uji Unit', (string) $saved['arsip_pencipta'], 'arsip_pencipta');
        assertSame('Substansi Uji', (string) $saved['arsip_substansi'], 'arsip_substansi');
        assertSame($testPid, $saved['arsip_ttd_menyetujui_pegawai_id'], 'arsip_ttd_menyetujui_pegawai_id cast');
        assertSame(null, $saved['arsip_ttd_petugas_pegawai_id'], 'empty arsip_ttd_petugas_pegawai_id must be null');
        assertSame('Pengelola Arsip Uji', (string) $saved['arsip_ttd_petugas_jabatan'], 'arsip_ttd_petugas_jabatan');
        assertSame(null, $saved['arsip_ttd_mengetahui_pegawai_id'], 'zero arsip_ttd_mengetahui_pegawai_id must be null');
        assertSame(2, (int) $saved['aski_jumlah_arsiparis'], 'aski_jumlah_arsiparis int cast');
        assertSame(5, (int) $saved['aski_jumlah_pengelola'], 'aski_jumlah_pengelola int cast');
        assertSame('Narahubung Uji', (string) $saved['aski_narahubung_nama'], 'aski_narahubung_nama');
        assertSame('080000000000', (string) $saved['aski_narahubung_hp'], 'aski_narahubung_hp');
        assertSame('Vital Uji', (string) $saved['aski_arsip_vital_ket'], 'aski_arsip_vital_ket');
        assertSame('Terjaga Uji', (string) $saved['aski_arsip_terjaga_ket'], 'aski_arsip_terjaga_ket');
        assertSame('Khas Uji', (string) $saved['aski_naskah_khas_ket'], 'aski_naskah_khas_ket');
    } finally {
        $setParts = [];
        $params = [];
        foreach ($newCols as $col) {
            $setParts[] = "`{$col}` = ?";
            $params[] = array_key_exists($col, $rawRow) ? $rawRow[$col] : null;
        }
        $params[] = $rawId;
        $restoreStmt = $pdo->prepare('UPDATE app_settings SET ' . implode(', ', $setParts) . ' WHERE id = ?');
        $restoreStmt->execute($params);
    }
};

$tests['test_phase1_backfill_id_doc_709'] = static function (): void {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT * FROM documents WHERE id_doc = 709 LIMIT 1');
    $stmt->execute();
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($doc)) {
        echo "  [INFO] Skipping backfill check: historical document id_doc=709 not present in this DB.\n";
        return;
    }
    assertTrue($doc['id_berkas'] !== null && (int) $doc['id_berkas'] > 0, 'id_doc=709 must have non-null id_berkas after migration');

    $bStmt = $pdo->prepare('SELECT * FROM arsip_berkas WHERE id_berkas = ? LIMIT 1');
    $bStmt->execute([(int) $doc['id_berkas']]);
    $berkas = $bStmt->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($berkas), 'Backfilled arsip_berkas row for id_doc=709 must exist');
    assertSame('KSG', (string) $berkas['grup_primer'], 'id_doc=709 berkas grup_primer must be KSG');
    assertTrue($berkas['id_jra'] !== null && (int) $berkas['id_jra'] > 0, 'id_doc=709 berkas must have linked id_jra');
    assertTrue((int) $doc['id_jra'] === (int) $berkas['id_jra'], 'id_doc=709 id_jra must match berkas.id_jra');
    assertTrue($berkas['tgl_akhir_aktif'] !== null && $berkas['tgl_akhir_inaktif'] !== null, 'id_doc=709 retention dates must be calculated');
    assertSame((string) $berkas['tgl_akhir_aktif'], (string) $doc['tgl_retensi'], 'documents.tgl_retensi must sync with berkas.tgl_akhir_aktif');
    assertSame(31, (int) $doc['jumlah_lembar'], 'id_doc=709 PDF has 31 pages, jumlah_lembar must be 31');
    assertTrue(trim((string) ($doc['uraian_informasi'] ?? '')) !== '', 'id_doc=709 uraian_informasi must be populated');
    assertTrue(str_contains((string) $doc['uraian_informasi'], 'SPRIN-001/KSG.02.01/XII/SARKDI-2026'), 'uraian_informasi must include nomor_surat');
};

/**
 * Helper to create a temporary PDF inside uploads/doc_asli/ for Phase 2 tests.
 *
 * @return array{filename: string, path: string, hash: string}
 */
$makeTempPdf = static function (string $prefix = 'TEST_P2'): array {
    $dir = UPLOADS_DIR . '/doc_asli';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create uploads/doc_asli for test');
    }
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.pdf';
    $absPath = $dir . '/' . $filename;
    file_put_contents($absPath, "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n" . random_bytes(16));
    return [
        'filename' => $filename,
        'path' => $absPath,
        'hash' => (string) hash_file('sha256', $absPath),
    ];
};

/**
 * Clean up Phase 2 test rows and physical files without touching real records.
 *
 * @param int[] $docIds
 * @param int[] $berkasIds
 * @param int[] $penIds
 * @param string[] $files
 */
$cleanupP2 = static function (PDO $pdo, array $docIds, array $berkasIds, array $penIds = [], array $files = []): void {
    $docIds = array_values(array_unique(array_filter(array_map('intval', $docIds), static fn (int $id): bool => $id > 0 && $id !== 709)));
    if ($docIds !== []) {
        $in = implode(',', array_fill(0, count($docIds), '?'));
        $pdo->prepare("DELETE FROM doc_signers WHERE id_doc IN ({$in})")->execute($docIds);
        $pdo->prepare("DELETE FROM documents WHERE id_doc IN ({$in})")->execute($docIds);
    }

    $berkasIds = array_values(array_unique(array_filter(array_map('intval', $berkasIds), static fn (int $id): bool => $id > 0 && $id !== 1)));
    if ($berkasIds !== []) {
        $in = implode(',', array_fill(0, count($berkasIds), '?'));
        $pdo->prepare("DELETE FROM arsip_berkas WHERE id_berkas IN ({$in})")->execute($berkasIds);
    }

    $penIds = array_values(array_unique(array_filter(array_map('intval', $penIds), static fn (int $id): bool => $id > 0)));
    if ($penIds !== []) {
        $in = implode(',', array_fill(0, count($penIds), '?'));
        $pdo->prepare("DELETE FROM penomoran_surat WHERE id_penomoran IN ({$in})")->execute($penIds);
    }

    foreach ($files as $f) {
        if ($f !== '' && is_file($f)) {
            @unlink($f);
        }
    }
};

$tests['test_phase2_jra_retention_compute_dates_and_recommend'] = static function (): void {
    assertTrue(class_exists('JraRetentionService'), 'JraRetentionService class must exist');

    assertSame(true, JraRetentionService::isEventTrigger('selama_berlaku'), 'selama_berlaku is event trigger');
    assertSame(true, JraRetentionService::isEventTrigger('setelah_tidak_berlaku'), 'setelah_tidak_berlaku is event trigger');
    assertSame(true, JraRetentionService::isEventTrigger('setelah_selesai_tindak_lanjut'), 'setelah_selesai_tindak_lanjut is event trigger');
    assertSame(true, JraRetentionService::isEventTrigger('setelah_diperbarui'), 'setelah_diperbarui is event trigger');
    assertSame(true, JraRetentionService::isEventTrigger('setelah_berhenti_pensiun'), 'setelah_berhenti_pensiun is event trigger');
    assertSame(false, JraRetentionService::isEventTrigger('sejak_diciptakan'), 'sejak_diciptakan is not event trigger');
    assertSame(false, JraRetentionService::isEventTrigger('setelah_ta_berakhir'), 'setelah_ta_berakhir is not event trigger');

    // sejak_diciptakan
    $d1 = JraRetentionService::computeDates([
        'retensi_aktif_tahun' => 2,
        'retensi_aktif_pemicu' => 'sejak_diciptakan',
        'retensi_inaktif_tahun' => 3,
        'nasib_akhir' => 'musnah',
    ], '2025-05-10');
    assertSame('2027-05-10', $d1['tgl_akhir_aktif'], 'sejak_diciptakan aktif');
    assertSame('2030-05-10', $d1['tgl_akhir_inaktif'], 'sejak_diciptakan inaktif');
    assertSame('musnah', $d1['nasib_akhir'], 'sejak_diciptakan nasib');

    // setelah_ta_berakhir -> YYYY-12-31
    $d2 = JraRetentionService::computeDates([
        'retensi_aktif_tahun' => 2,
        'retensi_aktif_pemicu' => 'setelah_ta_berakhir',
        'retensi_inaktif_tahun' => 3,
        'nasib_akhir' => 'permanen',
    ], '2025-03-14');
    assertSame('2027-12-31', $d2['tgl_akhir_aktif'], 'setelah_ta_berakhir must end YYYY-12-31');
    assertSame('2030-12-31', $d2['tgl_akhir_inaktif'], 'setelah_ta_berakhir inaktif must end YYYY-12-31');
    assertSame('permanen', $d2['nasib_akhir'], 'setelah_ta_berakhir nasib');

    // selama_berlaku open vs closed
    $d3Open = JraRetentionService::computeDates([
        'retensi_aktif_tahun' => 0,
        'retensi_aktif_pemicu' => 'selama_berlaku',
        'retensi_inaktif_tahun' => 2,
        'nasib_akhir' => 'permanen',
    ], '2025-01-01', 'terbuka', null);
    assertSame(null, $d3Open['tgl_akhir_aktif'], 'selama_berlaku terbuka aktif must be null');
    assertSame(null, $d3Open['tgl_akhir_inaktif'], 'selama_berlaku terbuka inaktif must be null');

    $d3Closed = JraRetentionService::computeDates([
        'retensi_aktif_tahun' => 0,
        'retensi_aktif_pemicu' => 'selama_berlaku',
        'retensi_inaktif_tahun' => 2,
        'nasib_akhir' => 'permanen',
    ], '2025-01-01', 'tertutup', '2026-08-15');
    assertSame('2026-08-15', $d3Closed['tgl_akhir_aktif'], 'selama_berlaku tertutup aktif uses tgl_tutup');
    assertSame('2028-08-15', $d3Closed['tgl_akhir_inaktif'], 'selama_berlaku tertutup inaktif');

    // setelah_tidak_berlaku open vs closed
    $d4Open = JraRetentionService::computeDates([
        'retensi_aktif_tahun' => 1,
        'retensi_aktif_pemicu' => 'setelah_tidak_berlaku',
        'retensi_inaktif_tahun' => 4,
        'nasib_akhir' => 'dinilai_kembali',
    ], '2025-01-01', 'terbuka', null);
    assertSame(null, $d4Open['tgl_akhir_aktif'], 'setelah_tidak_berlaku terbuka aktif null');

    $d4Closed = JraRetentionService::computeDates([
        'retensi_aktif_tahun' => 1,
        'retensi_aktif_pemicu' => 'setelah_tidak_berlaku',
        'retensi_inaktif_tahun' => 4,
        'nasib_akhir' => 'dinilai_kembali',
    ], '2025-01-01', 'tertutup', '2026-01-10');
    assertSame('2027-01-10', $d4Closed['tgl_akhir_aktif'], 'setelah_tidak_berlaku tertutup aktif');
    assertSame('2031-01-10', $d4Closed['tgl_akhir_inaktif'], 'setelah_tidak_berlaku tertutup inaktif');

    $svc = new JraRetentionService(Database::pdo());
    $rec = $svc->recommend('KP.05', 'Cuti', '2025-01-10');
    assertTrue(count($rec['candidates']) >= 3, 'recommend(KP.05) must return >= 3 candidates');
    assertTrue(is_array($rec['default']), 'recommend(KP.05) must return default rule');
    assertTrue(array_key_exists('tgl_akhir_aktif', $rec['dates']), 'recommend must return dates array');
    assertTrue(array_key_exists('tgl_akhir_inaktif', $rec['dates']), 'recommend dates must contain tgl_akhir_inaktif');
    assertTrue(array_key_exists('nasib_akhir', $rec['dates']), 'recommend dates must contain nasib_akhir');
};

$tests['test_phase2_format_uraian_informasi'] = static function (): void {
    assertTrue(class_exists('JraRetentionService'), 'JraRetentionService class must exist');
    $settings = ['nama_unit_kerja' => 'Kantor Pencarian dan Pertolongan Kelas A Kendari'];

    $sm = JraRetentionService::formatUraianInformasi([
        'kategori' => 'Surat Masuk',
        'asal_surat' => 'BMKG Kendari',
        'tujuan_surat' => '',
        'nomor_surat' => 'BMKG/001/2026',
        'tgl_surat' => '2026-01-14',
        'judul' => 'Peringatan Cuaca',
    ], $settings);
    assertSame(
        'Surat Masuk dari BMKG Kendari kepada Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari Nomor: BMKG/001/2026 Tanggal 14 Januari 2026 hal Peringatan Cuaca',
        $sm,
        'Surat Masuk uraian format mismatch'
    );

    $sp = JraRetentionService::formatUraianInformasi([
        'kategori' => 'Surat Perintah',
        'asal_surat' => '',
        'tujuan_surat' => 'Tim Rescue',
        'nomor_surat' => 'SPRIN-002/2026',
        'tgl_surat' => '2026-02-05',
        'judul' => 'Siaga SAR',
    ], $settings);
    assertSame(
        'Surat Perintah Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari kepada Tim Rescue Nomor: SPRIN-002/2026 Tanggal 5 Februari 2026 hal Siaga SAR',
        $sp,
        'Surat Perintah uraian format mismatch'
    );

    $sk = JraRetentionService::formatUraianInformasi([
        'kategori' => 'Surat Keluar',
        'asal_surat' => '',
        'tujuan_surat' => 'Basarnas Pusat',
        'nomor_surat' => 'B/10/2026',
        'tgl_surat' => '2026-03-21',
        'judul' => 'Laporan Bulanan',
    ], $settings);
    assertSame(
        'Surat Keluar dari Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari kepada Basarnas Pusat Nomor: B/10/2026 Tanggal 21 Maret 2026 hal Laporan Bulanan',
        $sk,
        'Surat Keluar uraian format mismatch'
    );
};

$tests['test_phase2_open_event_berkas_never_auto_expires_and_display_meta'] = static function () use ($makeTempPdf, $cleanupP2): void {
    assertTrue(class_exists('ArsipBerkasModel'), 'ArsipBerkasModel class must exist');
    assertTrue(class_exists('RetentionService'), 'RetentionService class must exist');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $retSvc = new RetentionService($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'KS.01.01',
            'judul_berkas' => 'Berkas Event Terbuka Uji',
            'status_berkas' => 'terbuka',
            'tgl_mulai_berkas' => '2020-01-01',
            'id_jra' => null,
            'retensi_aktif_tahun' => 0,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'selama_berlaku',
            'nasib_akhir' => 'permanen',
        ], 1);
        $berkasIds[] = $idBerkas;

        $pdf = $makeTempPdf('P2_EVT');
        $files[] = $pdf['path'];
        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'EVT-OPEN-2097',
            'tgl_surat' => '2020-01-15',
            'tgl_terima' => '2020-01-16',
            'asal_surat' => 'Mitra Uji',
            'judul' => 'Dokumen MoU Terbuka',
            'kode_klasifikasi' => 'KS.01.01',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $docId;
        assertTrue($berkasModel->assignDoc($idBerkas, $docId), 'assignDoc must return true');

        $bBefore = $berkasModel->find($idBerkas);
        assertSame(null, $bBefore['tgl_akhir_aktif'], 'Open event berkas must have null tgl_akhir_aktif');
        assertSame('aktif', $bBefore['status_penyusutan'], 'Open event berkas must start aktif');

        // Review Focus #2: syncExpired() must NOT move open event berkas or its items
        $retSvc->syncExpired();
        $bAfterSync = $berkasModel->find($idBerkas);
        $dAfterSync = $docModel->find($docId);
        assertSame('aktif', $bAfterSync['status_penyusutan'], 'syncExpired must never expire open event berkas');
        assertSame(null, $bAfterSync['tgl_akhir_aktif'], 'tgl_akhir_aktif must stay null');
        assertSame('aktif', $dAfterSync['status_retensi'], 'Child doc of open event berkas must stay aktif');

        // displayStatusMeta() must show menunggu_tutup, NOT permanen
        $metaBerkas = RetentionService::displayStatusMeta($bAfterSync);
        assertSame('menunggu_tutup', $metaBerkas['code'], 'Open event berkas must display menunggu_tutup, not permanen');

        $metaDoc = RetentionService::displayStatusMeta([
            'id_berkas' => $idBerkas,
            'status_berkas' => 'terbuka',
            'tgl_akhir_aktif' => null,
            'tgl_retensi' => null,
            'nasib_akhir' => 'permanen',
            'status_penyusutan' => 'aktif',
            'status_retensi' => 'aktif',
        ]);
        assertSame('menunggu_tutup', $metaDoc['code'], 'Child doc of open event berkas must display menunggu_tutup');

        // Other displayStatusMeta states
        assertSame('permanen', RetentionService::displayStatusMeta([
            'id_berkas' => null,
            'tgl_retensi' => null,
            'status_retensi' => 'aktif',
        ])['code'], 'Legacy loose doc with null tgl_retensi displays permanen');
        assertSame('permanen', RetentionService::displayStatusMeta([
            'id_berkas' => $idBerkas,
            'status_berkas' => 'tertutup',
            'tgl_akhir_aktif' => '2025-01-01',
            'nasib_akhir' => 'permanen',
            'status_penyusutan' => 'permanen',
        ])['code'], 'status_penyusutan=permanen displays permanen');
        assertSame('musnah', RetentionService::displayStatusMeta([
            'id_berkas' => $idBerkas,
            'status_penyusutan' => 'musnah',
        ])['code'], 'status_penyusutan=musnah displays musnah');
        assertSame('aktif', RetentionService::displayStatusMeta([
            'id_berkas' => $idBerkas,
            'status_berkas' => 'tertutup',
            'tgl_akhir_aktif' => '2099-12-31',
            'nasib_akhir' => 'musnah',
            'status_penyusutan' => 'aktif',
        ])['code'], 'Future active berkas displays aktif');

        // Close berkas in past -> syncExpired moves it to inaktif
        assertTrue($berkasModel->tutupBerkas($idBerkas, '2020-06-01'), 'tutupBerkas must succeed');
        $bClosed = $berkasModel->find($idBerkas);
        assertSame('tertutup', $bClosed['status_berkas'], 'status_berkas must become tertutup');
        assertSame('2020-06-01', $bClosed['tgl_akhir_aktif'], 'tgl_akhir_aktif after tutup');
        assertSame('2022-06-01', $bClosed['tgl_akhir_inaktif'], 'tgl_akhir_inaktif after tutup');
        assertSame('inaktif', $bClosed['status_penyusutan'], 'Closed past berkas must transition to inaktif');
        $dClosed = $docModel->find($docId);
        assertSame('inaktif', $dClosed['status_retensi'], 'Child doc must sync to inaktif');

        // Reopen berkas resets event dates back to null & aktif
        assertTrue($berkasModel->bukaBerkas($idBerkas), 'bukaBerkas must succeed');
        $bReopen = $berkasModel->find($idBerkas);
        assertSame('terbuka', $bReopen['status_berkas'], 'status_berkas reopened');
        assertSame(null, $bReopen['tgl_akhir_aktif'], 'Reopened event berkas tgl_akhir_aktif null');
        assertSame('aktif', $bReopen['status_penyusutan'], 'Reopened event berkas returns to aktif');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase2_berkas_meta_skkaad_vital_kurun_waktu_and_recalc'] = static function () use ($makeTempPdf, $cleanupP2): void {
    assertTrue(class_exists('ArsipBerkasModel'), 'ArsipBerkasModel class must exist');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        $idBerkasA = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'Berkas Uji Recalc A',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_mulai_berkas' => '2097-01-01',
        ], 1);
        $berkasIds[] = $idBerkasA;

        $idBerkasB = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'Berkas Uji Vital Manual B',
            'is_vital' => 1,
            'id_jra' => null,
            'retensi_aktif_tahun' => 2,
            'retensi_inaktif_tahun' => 3,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'dinilai_kembali',
            'tgl_mulai_berkas' => '2097-01-01',
        ], 1);
        $berkasIds[] = $idBerkasB;

        $p1 = $makeTempPdf('P2_M1');
        $p2 = $makeTempPdf('P2_M2');
        $files = [$p1['path'], $p2['path']];

        $docA = $docModel->createSuratMasuk([
            'nomor_surat' => 'RECALC-A-2096',
            'tgl_surat' => '2096-02-10',
            'tgl_terima' => '2096-02-11',
            'asal_surat' => 'Unit A',
            'judul' => 'Item Biasa',
            'kode_klasifikasi' => 'PR.01.02',
            'skkaad' => 'Biasa',
            'is_vital' => 0,
            'file_path' => $p1['filename'],
        ], 1);
        $docIds[] = $docA;

        $docB = $docModel->createSuratMasuk([
            'nomor_surat' => 'RECALC-B-2097',
            'tgl_surat' => '2097-08-20',
            'tgl_terima' => '2097-08-21',
            'asal_surat' => 'Unit B',
            'judul' => 'Item Rahasia Vital',
            'kode_klasifikasi' => 'PR.01.02',
            'skkaad' => 'Rahasia',
            'is_vital' => 1,
            'file_path' => $p2['filename'],
        ], 1);
        $docIds[] = $docB;

        assertTrue($berkasModel->assignDoc($idBerkasA, $docA), 'assign docA');
        assertTrue($berkasModel->assignDoc($idBerkasA, $docB), 'assign docB');

        // Review Focus #3: escalation up
        $bAfterAdd = $berkasModel->findWithItems($idBerkasA);
        assertSame('Rahasia', $bAfterAdd['skkaad'], 'Berkas SKKAAD must escalate to Rahasia');
        assertSame(1, (int) $bAfterAdd['is_vital'], 'Berkas is_vital must escalate to 1');
        assertSame(2096, (int) $bAfterAdd['kurun_waktu_awal'], 'kurun_waktu_awal must be 2096');
        assertSame(2097, (int) $bAfterAdd['kurun_waktu_akhir'], 'kurun_waktu_akhir must be 2097');
        assertSame('2098-08-20', $bAfterAdd['tgl_akhir_aktif'], 'tgl_akhir_aktif must use MAX(tgl_surat) 2097-08-20 + 1y');
        assertSame('2100-08-20', $bAfterAdd['tgl_akhir_inaktif'], 'tgl_akhir_inaktif must be +2y from tgl_akhir_aktif');
        assertSame(2, count($bAfterAdd['items']), 'Must have 2 items');
        assertSame($docA, (int) $bAfterAdd['items'][0]['id_doc'], 'Item 1 must be earlier docA');
        assertSame(1, (int) $bAfterAdd['items'][0]['no_item_arsip'], 'docA no_item_arsip = 1');
        assertSame($docB, (int) $bAfterAdd['items'][1]['id_doc'], 'Item 2 must be later docB');
        assertSame(2, (int) $bAfterAdd['items'][1]['no_item_arsip'], 'docB no_item_arsip = 2');

        // Manual reorderItems
        assertTrue($berkasModel->reorderItems($idBerkasA, [$docB, $docA]), 'reorderItems must return true');
        $bReordered = $berkasModel->findWithItems($idBerkasA);
        assertSame($docB, (int) $bReordered['items'][0]['id_doc'], 'Reordered item 1 must be docB');
        assertSame($docA, (int) $bReordered['items'][1]['id_doc'], 'Reordered item 2 must be docA');

        // Review Focus #3: move docB to berkasB -> berkasA recalculates SKKAAD DOWN to Biasa!
        assertTrue($berkasModel->assignDoc($idBerkasB, $docB), 'move docB to berkasB');
        $bAAfterMove = $berkasModel->findWithItems($idBerkasA);
        assertSame('Biasa', $bAAfterMove['skkaad'], 'Berkas A SKKAAD must drop back to Biasa after Rahasia item moved out');
        assertSame(2096, (int) $bAAfterMove['kurun_waktu_awal'], 'Berkas A kurun_waktu_awal = 2096');
        assertSame(2096, (int) $bAAfterMove['kurun_waktu_akhir'], 'Berkas A kurun_waktu_akhir = 2096');
        assertSame('2097-02-10', $bAAfterMove['tgl_akhir_aktif'], 'Berkas A tgl_akhir_aktif must recalc from remaining docA');
        assertSame('2099-02-10', $bAAfterMove['tgl_akhir_inaktif'], 'Berkas A tgl_akhir_inaktif must recalc');
        assertSame(1, (int) $bAAfterMove['items'][0]['no_item_arsip'], 'Remaining docA renumbered to 1');

        // Remove docB from berkasB -> manual berkas-level is_vital=1 on berkasB must stay 1, and docB retains snapshot
        $docBBeforeRemove = $docModel->find($docB);
        assertSame('dinilai_kembali', $docBBeforeRemove['nasib_akhir'], 'docB inherited berkasB nasib_akhir');
        assertTrue($berkasModel->removeDoc($docB), 'removeDoc must return true');
        $bBAfterRemove = $berkasModel->find($idBerkasB);
        assertSame(1, (int) $bBAfterRemove['is_vital'], 'Manual berkas-level is_vital must stay 1 after removing item');
        assertSame('Biasa', $bBAfterRemove['skkaad'], 'Empty berkasB SKKAAD must revert to Biasa');
        $docBAfterRemove = $docModel->find($docB);
        assertSame(null, $docBAfterRemove['id_berkas'], 'Removed docB must have null id_berkas');
        assertSame('dinilai_kembali', $docBAfterRemove['nasib_akhir'], 'Removed docB must keep snapshot nasib_akhir');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase2_group_order_renumber_and_primary_group_change'] = static function () use ($makeTempPdf, $cleanupP2): void {
    assertTrue(class_exists('ArsipBerkasModel'), 'ArsipBerkasModel class must exist');
    assertSame(18, count(ArsipBerkasModel::OFFICIAL_GROUP_ORDER), 'Must define exact 18 official PED-1/2020 groups');
    assertSame('PR', array_key_first(ArsipBerkasModel::OFFICIAL_GROUP_ORDER), 'First group must be PR');
    assertSame('BNP', array_key_last(ArsipBerkasModel::OFFICIAL_GROUP_ORDER), 'Last official group must be BNP');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $berkasIds = [];
    $docIds = [];
    $files = [];

    try {
        $idKu = $berkasModel->create(['tahun_berkas' => 2097, 'kode_klasifikasi' => 'KU.01.01', 'judul_berkas' => 'KU Satu', 'id_jra' => null], 1);
        $berkasIds[] = $idKu;
        $idPr1 = $berkasModel->create(['tahun_berkas' => 2097, 'kode_klasifikasi' => 'PR.01.01', 'judul_berkas' => 'PR Satu', 'id_jra' => null], 1);
        $berkasIds[] = $idPr1;
        $idPr2 = $berkasModel->create(['tahun_berkas' => 2097, 'kode_klasifikasi' => 'PR.01.01', 'judul_berkas' => 'PR Dua', 'id_jra' => null], 1);
        $berkasIds[] = $idPr2;
        $idPr3 = $berkasModel->create(['tahun_berkas' => 2097, 'kode_klasifikasi' => 'PR.01.01', 'judul_berkas' => 'PR Tiga', 'id_jra' => null], 1);
        $berkasIds[] = $idPr3;
        $idZzz = $berkasModel->create(['tahun_berkas' => 2097, 'kode_klasifikasi' => 'ZZZ.01', 'judul_berkas' => 'Custom ZZZ', 'id_jra' => null], 1);
        $berkasIds[] = $idZzz;

        $ordered = $berkasModel->all(['tahun_berkas' => 2097]);
        $gotOrder = array_map(static fn (array $r): string => $r['grup_primer'] . '#' . $r['no_berkas'], $ordered);
        assertSame(['PR#1', 'PR#2', 'PR#3', 'KU#1', 'ZZZ#1'], $gotOrder, 'all() must sort by official group order, custom alpha, then no_berkas ASC');

        // Review Focus #4: delete PR#2 then renumberGroup(2097, 'PR') -> 1, 2 without duplicate key error
        assertTrue($berkasModel->delete($idPr2), 'Deleting empty PR#2 must succeed');
        $count = $berkasModel->renumberGroup(2097, 'PR');
        assertSame(2, $count, 'renumberGroup must renumber 2 remaining PR berkas');
        assertSame(1, (int) $berkasModel->find($idPr1)['no_berkas'], 'PR1 stays 1');
        assertSame(2, (int) $berkasModel->find($idPr3)['no_berkas'], 'PR3 renumbered to 2');

        // Review Focus #4: primary-group change PR -> KU allocates new no_berkas without UNIQUE KEY collision
        assertTrue($berkasModel->update($idPr3, ['kode_klasifikasi' => 'KU.02.01']), 'Moving PR#2 to KU must succeed');
        $moved = $berkasModel->find($idPr3);
        assertSame('KU', $moved['grup_primer'], 'grup_primer must update to KU');
        assertSame(2, (int) $moved['no_berkas'], 'Moved berkas must get next no_berkas (2) in KU');

        // searchPaginated
        $page = $berkasModel->searchPaginated(['tahun_berkas' => 2097, 'page' => 1, 'per_page' => 2]);
        assertSame(4, $page['total'], 'searchPaginated total must be 4');
        assertSame(2, count($page['items']), 'searchPaginated page items must be 2');
        assertSame(1, $page['page'], 'page must be 1');
        assertSame(2, $page['per_page'], 'per_page must be 2');

        // listUnfiledDocs
        $pdf = $makeTempPdf('P2_UNF');
        $files[] = $pdf['path'];
        $unfiledId = $docModel->createSuratMasuk([
            'nomor_surat' => 'UNFILED-2097',
            'tgl_surat' => '2097-05-01',
            'tgl_terima' => '2097-05-02',
            'asal_surat' => 'Eksternal',
            'judul' => 'Surat Lepas Uji',
            'kode_klasifikasi' => 'ADM.01',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $unfiledId;
        $unfiled = $berkasModel->listUnfiledDocs(['tahun' => 2097]);
        $unfiledIds = array_map(static fn (array $r): int => (int) $r['id_doc'], $unfiled);
        assertTrue(in_array($unfiledId, $unfiledIds, true), 'listUnfiledDocs must include newly created unfiled doc');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase2_delete_guard_musnah_lock_and_purge_files'] = static function () use ($makeTempPdf, $cleanupP2): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Uji Musnah Lock',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 1,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_mulai_berkas' => '2097-01-01',
        ], 1);
        $berkasIds[] = $idBerkas;

        $pdf = $makeTempPdf('P2_MUSNAH');
        $files[] = $pdf['path'];
        $signedDir = UPLOADS_DIR . '/doc_signed';
        if (!is_dir($signedDir)) {
            mkdir($signedDir, 0755, true);
        }
        $signedPath = $signedDir . '/SIGNED_' . $pdf['filename'];
        file_put_contents($signedPath, "%PDF-1.4\n%%EOF\n");
        $files[] = $signedPath;

        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'MUSNAH-2097',
            'tgl_surat' => '2097-01-10',
            'tgl_terima' => '2097-01-11',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Dokumen Uji Musnah',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $docId;
        assertTrue($berkasModel->assignDoc($idBerkas, $docId), 'assign doc');

        // Delete blocked while item exists
        $delBlocked = false;
        try {
            $berkasModel->delete($idBerkas);
        } catch (InvalidArgumentException) {
            $delBlocked = true;
        }
        assertTrue($delBlocked, 'delete() must throw when berkas still has items');

        // Musnah blocked when tgl_akhir_inaktif is in future
        $musnahFutureBlocked = false;
        try {
            $berkasModel->setPenyusutan($idBerkas, 'musnah');
        } catch (InvalidArgumentException) {
            $musnahFutureBlocked = true;
        }
        assertTrue($musnahFutureBlocked, 'setPenyusutan(musnah) must reject future tgl_akhir_inaktif');

        // Musnah blocked when nasib_akhir !== 'musnah' even if date is past
        $pdo->prepare("UPDATE arsip_berkas SET tgl_akhir_aktif = '2019-01-01', tgl_akhir_inaktif = '2020-01-01', nasib_akhir = 'permanen', status_penyusutan = 'inaktif' WHERE id_berkas = ?")
            ->execute([$idBerkas]);
        $musnahNasibBlocked = false;
        try {
            $berkasModel->setPenyusutan($idBerkas, 'musnah');
        } catch (InvalidArgumentException) {
            $musnahNasibBlocked = true;
        }
        assertTrue($musnahNasibBlocked, 'setPenyusutan(musnah) must reject nasib_akhir != musnah');

        // purgeMusnahFiles blocked before status is musnah
        $purgeBlocked = false;
        try {
            $berkasModel->purgeMusnahFiles($idBerkas);
        } catch (InvalidArgumentException) {
            $purgeBlocked = true;
        }
        assertTrue($purgeBlocked, 'purgeMusnahFiles must reject non-musnah berkas');

        // Now eligible for musnah -> succeeds WITHOUT deleting PDF
        $pdo->prepare("UPDATE arsip_berkas SET nasib_akhir = 'musnah' WHERE id_berkas = ?")->execute([$idBerkas]);
        assertTrue($berkasModel->setPenyusutan($idBerkas, 'musnah', 'BA Musnah Uji #1'), 'Eligible musnah must succeed');
        $afterMusnah = $berkasModel->find($idBerkas);
        assertSame('musnah', $afterMusnah['status_penyusutan'], 'status_penyusutan must be musnah');
        assertSame('BA Musnah Uji #1', $afterMusnah['catatan'], 'catatan must be recorded');
        assertTrue(is_file($pdf['path']), 'setPenyusutan(musnah) must NOT delete original PDF');
        assertTrue(is_file($signedPath), 'setPenyusutan(musnah) must NOT delete signed PDF');
        assertSame($pdf['filename'], $docModel->find($docId)['file_path'], 'file_path must remain until purge');

        // Separate purgeMusnahFiles removes physical PDFs and sets file_path = NULL
        $purged = $berkasModel->purgeMusnahFiles($idBerkas);
        assertSame(1, $purged, 'purgeMusnahFiles must report 1 purged document');
        assertTrue(!is_file($pdf['path']), 'Original PDF must be deleted after purgeMusnahFiles');
        assertTrue(!is_file($signedPath), 'Signed PDF must be deleted after purgeMusnahFiles');
        assertSame(null, $docModel->find($docId)['file_path'], 'documents.file_path must be NULL after purge');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase2_extend_retention_propagates_and_sppd_hides_rahasia'] = static function () use ($makeTempPdf, $cleanupP2): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $penModel = new PenomoranModel($pdo);
    $retSvc = new RetentionService($pdo);
    $today = RetentionService::todayWita();
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
    $plus3y = (new DateTimeImmutable($today, $tz))->modify('+3 years')->format('Y-m-d');

    $berkasIds = [];
    $docIds = [];
    $penIds = [];
    $files = [];
    try {
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Uji Extend Propagation',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_mulai_berkas' => '2020-01-01',
        ], 1);
        $berkasIds[] = $idBerkas;

        $p1 = $makeTempPdf('P2_EXT1');
        $p2 = $makeTempPdf('P2_EXT2');
        $p3 = $makeTempPdf('P2_SPRIN_R');
        $p4 = $makeTempPdf('P2_SPRIN_B');
        $files = [$p1['path'], $p2['path'], $p3['path'], $p4['path']];

        $doc1 = $docModel->createSuratMasuk([
            'nomor_surat' => 'EXT-1-2097',
            'tgl_surat' => '2020-01-10',
            'tgl_terima' => '2020-01-11',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Ext Doc 1',
            'kode_klasifikasi' => 'ADM.01.02',
            'uraian_informasi' => 'Uraian custom 1',
            'jumlah_lembar' => 7,
            'media_arsip' => 'Elektronik',
            'skkaad' => 'Rahasia',
            'is_vital' => 1,
            'nasib_akhir' => 'musnah',
            'tgl_retensi_inaktif' => '2024-01-10',
            'file_path' => $p1['filename'],
        ], 1);
        $docIds[] = $doc1;

        // Auto-visibility private for Rahasia without explicit visibility
        $d1Saved = $docModel->find($doc1);
        assertSame('private', $d1Saved['visibility'], 'Rahasia doc must auto-set visibility=private');
        assertSame('Uraian custom 1', $d1Saved['uraian_informasi'], 'uraian_informasi saved');
        assertSame(7, (int) $d1Saved['jumlah_lembar'], 'jumlah_lembar saved');
        assertSame('Elektronik', $d1Saved['media_arsip'], 'media_arsip saved');
        assertSame('Rahasia', $d1Saved['skkaad'], 'skkaad saved');
        assertSame(1, (int) $d1Saved['is_vital'], 'is_vital saved');

        // Explicit visibility override respected
        $doc2 = $docModel->createSuratMasuk([
            'nomor_surat' => 'EXT-2-2097',
            'tgl_surat' => '2020-01-12',
            'tgl_terima' => '2020-01-13',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Ext Doc 2',
            'kode_klasifikasi' => 'ADM.01.02',
            'skkaad' => 'Biasa',
            'visibility' => 'public',
            'file_path' => $p2['filename'],
        ], 1);
        $docIds[] = $doc2;

        // Update skkaad -> Rahasia without explicit visibility auto-sets private
        assertTrue($docModel->update($doc2, ['skkaad' => 'Rahasia']), 'update skkaad');
        assertSame('private', $docModel->find($doc2)['visibility'], 'update() changing skkaad to Rahasia must auto-set private');
        assertTrue($docModel->update($doc2, ['skkaad' => 'Biasa', 'visibility' => 'public']), 'restore doc2');

        assertTrue($berkasModel->assignDoc($idBerkas, $doc1), 'assign doc1');
        assertTrue($berkasModel->assignDoc($idBerkas, $doc2), 'assign doc2');

        // Extend retention on doc1 propagates to parent berkas and sibling doc2
        assertTrue($retSvc->extendRetention($doc1, '3 Tahun'), 'extendRetention 3 Tahun must return true');
        $bExt = $berkasModel->find($idBerkas);
        $d1Ext = $docModel->find($doc1);
        $d2Ext = $docModel->find($doc2);
        assertSame($plus3y, $bExt['tgl_akhir_aktif'], 'Parent berkas tgl_akhir_aktif must propagate');
        assertSame($plus3y, $d1Ext['tgl_retensi'], 'doc1 tgl_retensi updated');
        assertSame($plus3y, $d2Ext['tgl_retensi'], 'Sibling doc2 tgl_retensi propagated');
        assertSame('aktif', $bExt['status_penyusutan'], 'Parent berkas status_penyusutan must return to aktif');
        assertSame('aktif', $d2Ext['status_retensi'], 'Sibling doc2 status_retensi must return to aktif');

        // Mode 1 locks kode_klasifikasi + auto-private for Sangat Rahasia + SPPD filter excludes Rahasia/Sangat Rahasia
        $genR = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'KSG.02.01',
            'tanggal' => '2097-04-01',
            'perihal' => 'SPRIN Sangat Rahasia Uji',
        ], 1);
        $penIds[] = (int) $genR['id_penomoran'];
        $docSprinR = $docModel->createFromPenomoran([
            'judul' => 'SPRIN Sangat Rahasia Uji',
            'kode_klasifikasi' => 'PR.99.99', // must be ignored in Mode 1!
            'skkaad' => 'Sangat Rahasia',
            'file_path' => $p3['filename'],
        ], (int) $genR['id_penomoran'], 1);
        $docIds[] = $docSprinR;
        $dSprinR = $docModel->find($docSprinR);
        assertSame('KSG.02.01', $dSprinR['kode_klasifikasi'], 'Mode 1 must lock kode_klasifikasi to penomoran_surat');
        assertSame('private', $dSprinR['visibility'], 'Sangat Rahasia Mode 1 doc must auto-set visibility=private');

        $genB = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'KSG.02.01',
            'tanggal' => '2097-04-02',
            'perihal' => 'SPRIN Biasa Uji',
        ], 1);
        $penIds[] = (int) $genB['id_penomoran'];
        $docSprinB = $docModel->createFromPenomoran([
            'judul' => 'SPRIN Biasa Uji',
            'skkaad' => 'Biasa',
            'file_path' => $p4['filename'],
        ], (int) $genB['id_penomoran'], 1);
        $docIds[] = $docSprinB;

        $sppdKeuangan = $docModel->listForSppdSelect(true, true);
        $sppdIds = array_map(static fn (array $r): int => (int) $r['id_doc'], $sppdKeuangan);
        assertTrue(!in_array($docSprinR, $sppdIds, true), 'listForSppdSelect(true, true) must exclude Sangat Rahasia SPRIN');
        assertTrue(in_array($docSprinB, $sppdIds, true), 'listForSppdSelect(true, true) must include Biasa SPRIN');

        // Also test explicit public override on Rahasia Surat Masuk is still excluded by listForSppdSelect(true, false)
        assertTrue($docModel->update($docSprinR, ['skkaad' => 'Rahasia', 'visibility' => 'public']), 'explicit override visibility=public');
        assertSame('public', $docModel->find($docSprinR)['visibility'], 'Explicit visibility=public override must be honored');
        $sppdKeuangan2 = $docModel->listForSppdSelect(true, true);
        $sppdIds2 = array_map(static fn (array $r): int => (int) $r['id_doc'], $sppdKeuangan2);
        assertTrue(!in_array($docSprinR, $sppdIds2, true), 'listForSppdSelect(true, true) must exclude Rahasia even if visibility=public');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, $penIds, $files);
    }
};

$tests['test_phase2_review_fixes_retention_preserve_musnah_terminal_and_doc_recalc'] = static function () use ($makeTempPdf, $cleanupP2): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $retSvc = new RetentionService($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        // Fix 1: unrelated metadata edits must preserve extended/custom retention dates & status
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Awal Uji Preserve',
            'lokasi_simpan' => 'Rak 1',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_mulai_berkas' => '2020-01-01',
        ], 1);
        $berkasIds[] = $idBerkas;

        $p1 = $makeTempPdf('P2_FIX');
        $files[] = $p1['path'];
        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'FIX-PRESERVE-2097',
            'tgl_surat' => '2020-01-10',
            'tgl_terima' => '2020-01-11',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Dokumen Uji Fix',
            'kode_klasifikasi' => 'ADM.01.02',
            'skkaad' => 'Biasa',
            'is_vital' => 0,
            'file_path' => $p1['filename'],
        ], 1);
        $docIds[] = $docId;
        assertTrue($berkasModel->assignDoc($idBerkas, $docId), 'assign doc');

        // Extend retention far beyond MAX(tgl_surat) + 1y (2021-01-10)
        assertTrue($retSvc->extendRetention($docId, '2035-06-30'), 'extend custom future date');
        $afterExt = $berkasModel->find($idBerkas);
        assertSame('2035-06-30', $afterExt['tgl_akhir_aktif'], 'extended tgl_akhir_aktif');
        assertSame('2037-06-30', $afterExt['tgl_akhir_inaktif'], 'extended tgl_akhir_inaktif');
        assertSame('aktif', $afterExt['status_penyusutan'], 'extended status_penyusutan');

        // Unrelated update (judul_berkas + lokasi_simpan) must NOT wipe extended dates or flip status back to inaktif
        assertTrue($berkasModel->update($idBerkas, [
            'judul_berkas' => 'Berkas Judul Baru Preserve',
            'lokasi_simpan' => 'Rak 2 / Boks 9',
        ]), 'unrelated update must succeed');
        $afterUnrelated = $berkasModel->find($idBerkas);
        assertSame('Berkas Judul Baru Preserve', $afterUnrelated['judul_berkas'], 'judul updated');
        assertSame('Rak 2 / Boks 9', $afterUnrelated['lokasi_simpan'], 'lokasi updated');
        assertSame('2035-06-30', $afterUnrelated['tgl_akhir_aktif'], 'tgl_akhir_aktif preserved on unrelated edit');
        assertSame('2037-06-30', $afterUnrelated['tgl_akhir_inaktif'], 'tgl_akhir_inaktif preserved on unrelated edit');
        assertSame('aktif', $afterUnrelated['status_penyusutan'], 'status_penyusutan preserved on unrelated edit');
        assertSame('2035-06-30', $docModel->find($docId)['tgl_retensi'], 'child doc tgl_retensi preserved');

        // Fix 3: DocumentModel::update() changing skkaad/is_vital recalculates parent berkas WITHOUT wiping extended date
        assertTrue($docModel->update($docId, ['skkaad' => 'Rahasia']), 'doc skkaad -> Rahasia');
        $bAfterSkkaad = $berkasModel->find($idBerkas);
        assertSame('Rahasia', $bAfterSkkaad['skkaad'], 'parent berkas skkaad escalated automatically');
        assertSame('2035-06-30', $bAfterSkkaad['tgl_akhir_aktif'], 'extended date preserved when only skkaad changed');

        assertTrue($docModel->update($docId, ['skkaad' => 'Biasa', 'is_vital' => 1]), 'doc skkaad -> Biasa, is_vital -> 1');
        $bAfterVital = $berkasModel->find($idBerkas);
        assertSame('Biasa', $bAfterVital['skkaad'], 'parent berkas skkaad dropped back to Biasa automatically');
        assertSame(1, (int) $bAfterVital['is_vital'], 'parent berkas is_vital escalated automatically');
        assertSame('2035-06-30', $bAfterVital['tgl_akhir_aktif'], 'extended date preserved when only skkaad/is_vital changed');

        // Changing tgl_surat DOES recalculate kurun_waktu & retention dates
        assertTrue($docModel->update($docId, ['tgl_surat' => '2098-06-15']), 'doc tgl_surat changed');
        $bAfterDate = $berkasModel->find($idBerkas);
        assertSame(2098, (int) $bAfterDate['kurun_waktu_awal'], 'kurun_waktu_awal recalculated');
        assertSame(2098, (int) $bAfterDate['kurun_waktu_akhir'], 'kurun_waktu_akhir recalculated');
        assertSame('2099-06-15', $bAfterDate['tgl_akhir_aktif'], 'tgl_akhir_aktif recalculated from new tgl_surat');
        assertSame('2101-06-15', $bAfterDate['tgl_akhir_inaktif'], 'tgl_akhir_inaktif recalculated from new tgl_surat');

        // Fix 2: Terminal 'musnah' guards in setPenyusutan() and extendRetention()
        $pdo->prepare("UPDATE arsip_berkas SET tgl_akhir_aktif = '2019-01-01', tgl_akhir_inaktif = '2020-01-01', nasib_akhir = 'musnah', status_penyusutan = 'inaktif' WHERE id_berkas = ?")
            ->execute([$idBerkas]);
        assertTrue($berkasModel->setPenyusutan($idBerkas, 'musnah', 'BA Musnah Terminal'), 'transition to musnah');

        foreach (['aktif', 'inaktif', 'usul_pindah'] as $targetStatus) {
            $blocked = false;
            try {
                $berkasModel->setPenyusutan($idBerkas, $targetStatus);
            } catch (InvalidArgumentException) {
                $blocked = true;
            }
            assertTrue($blocked, "setPenyusutan must reject transition from musnah to {$targetStatus}");
        }
        // No-op status 'musnah' (e.g. updating audit note) remains allowed
        assertTrue($berkasModel->setPenyusutan($idBerkas, 'musnah', 'Catatan audit musnah diperbarui'), 'no-op musnah note update allowed');
        assertSame('musnah', $berkasModel->find($idBerkas)['status_penyusutan'], 'status remains musnah');

        $extendBlocked = false;
        try {
            $retSvc->extendRetention($docId, '3 Tahun');
        } catch (InvalidArgumentException) {
            $extendBlocked = true;
        }
        assertTrue($extendBlocked, 'extendRetention must throw on doc inside musnah berkas');
        assertSame('musnah', $berkasModel->find($idBerkas)['status_penyusutan'], 'musnah status unchanged after rejected extend');
        assertSame('2020-01-01', $berkasModel->find($idBerkas)['tgl_akhir_inaktif'], 'tgl_akhir_inaktif unchanged after rejected extend');
        assertSame('inaktif', $docModel->find($docId)['status_retensi'], 'child doc status_retensi unchanged after rejected extend');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

/**
 * Isolated HTTP subprocess dispatcher for Phase 3 route/controller tests.
 *
 * @param array<string, mixed> $get
 * @param array<string, mixed> $post
 * @return array{status: int, body: string, stderr: string, location: string}
 */
$dispatchP3 = static function (
    ?string $role,
    int $userId,
    array $get,
    string $method = 'GET',
    array $post = [],
    bool $includeCsrf = true,
    string $accept = 'text/html'
): array {
    $marker = '__ESAR_P3_HTTP__:';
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
        'accept' => $accept,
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
require_once SARSIP_ROOT . '/helpers/FlashHelper.php';
require_once SARSIP_ROOT . '/helpers/UploadHelper.php';
require_once SARSIP_ROOT . '/helpers/CsrfHelper.php';
require_once SARSIP_ROOT . '/helpers/AuthHelper.php';

spl_autoload_register(static function (string $class): void {
    if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', $class) !== 1) {
        return;
    }
    foreach (['/models/', '/services/', '/controllers/'] as $dir) {
        $file = SARSIP_ROOT . $dir . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$_GET = $cfg['get'];
$_POST = $cfg['post'];
$_FILES = [];
$_SERVER['REQUEST_METHOD'] = $cfg['method'];
$_SERVER['HTTP_HOST'] = 'sarsip.test';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_ACCEPT'] = $cfg['accept'];
$_SESSION = ['_csrf_token' => $cfg['csrf']];
if ($cfg['role'] !== null) {
    $uidResolved = (int) $cfg['userId'];
    $chk = Database::pdo()->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
    $chk->execute([$uidResolved]);
    if ((string) ($chk->fetchColumn() ?: '') !== (string) $cfg['role']) {
        $find = Database::pdo()->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
        $find->execute([(string) $cfg['role']]);
        $uidResolved = (int) ($find->fetchColumn() ?: $uidResolved);
    }
    $_SESSION['auth_user'] = [
        'id_user' => $uidResolved,
        'username' => 'p3_' . $cfg['role'],
        'nama_lengkap' => 'Penguji P3 ' . $cfg['role'],
        'role' => $cfg['role'],
    ];
    $_SESSION['status'] = 'login';
    $_SESSION['id_user'] = $uidResolved;
    $_SESSION['role'] = $cfg['role'];
    $_SESSION['last_activity'] = time();
}

http_response_code(200);
register_shutdown_function(static function () use ($cfg): void {
    $location = '';
    foreach (headers_list() as $hdr) {
        if (stripos($hdr, 'Location:') === 0) {
            $location = trim(substr($hdr, 9));
        }
    }
    echo "\n" . $cfg['marker'] . json_encode([
        'status' => http_response_code(),
        'location' => $location,
    ]);
});

ob_start();
try {
    Router::dispatch();
} finally {
    echo (string) ob_get_clean();
}
PHP;

    $cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($runner) . ' ' . escapeshellarg($payload);
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes, SARSIP_ROOT);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to spawn Phase 3 subprocess');
    }
    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $status = 0;
    $location = '';
    $body = $stdout;
    $pos = strrpos($stdout, $marker);
    if ($pos !== false) {
        $meta = json_decode(trim(substr($stdout, $pos + strlen($marker))), true);
        if (is_array($meta)) {
            $status = (int) ($meta['status'] ?? 0);
            $location = (string) ($meta['location'] ?? '');
        }
        $body = substr($stdout, 0, $pos);
    }

    return ['status' => $status, 'body' => $body, 'stderr' => $stderr, 'location' => $location];
};

$tests['test_phase3_fileview_blocks_qr_for_classified_docs'] = static function () use ($makeTempPdf, $cleanupP2): void {
    assertTrue(class_exists('FileViewController'), 'FileViewController class must exist');
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);

    // Pure authorizeDocument() assertions
    $hash = bin2hex(random_bytes(32));
    assertSame(true, FileViewController::authorizeDocument([
        'file_hash' => $hash,
        'skkaad' => 'Biasa',
    ], null, $hash), 'QR hash must allow Biasa');
    assertSame(true, FileViewController::authorizeDocument([
        'file_hash' => $hash,
        'skkaad' => 'Terbatas',
    ], null, $hash), 'QR hash must allow Terbatas');
    assertSame(false, FileViewController::authorizeDocument([
        'file_hash' => $hash,
        'skkaad' => 'Rahasia',
    ], null, $hash), 'QR hash must reject Rahasia');
    assertSame(false, FileViewController::authorizeDocument([
        'file_hash' => $hash,
        'skkaad' => 'Sangat Rahasia',
    ], null, $hash), 'QR hash must reject Sangat Rahasia');
    assertSame(false, FileViewController::authorizeDocument([
        'kategori' => 'Surat Perintah',
        'skkaad' => 'Rahasia',
    ], ['id_user' => 99, 'role' => 'keuangan'], null, true), 'keuangan must be rejected on Rahasia SPPD-linked Surat Perintah');

    $docIds = [];
    $files = [];
    try {
        $cases = [
            'Biasa' => 200,
            'Terbatas' => 200,
            'Rahasia' => 403,
            'Sangat Rahasia' => 403,
        ];
        foreach ($cases as $skkaad => $expectedQrStatus) {
            $pdf = $makeTempPdf('P3_FV_' . str_replace(' ', '', $skkaad));
            $files[] = $pdf['path'];
            $docId = $docModel->createSuratMasuk([
                'nomor_surat' => 'P3-FV-' . bin2hex(random_bytes(3)),
                'tgl_surat' => '2097-01-10',
                'tgl_terima' => '2097-01-11',
                'asal_surat' => 'Unit Uji',
                'judul' => 'Uji FileView ' . $skkaad,
                'kode_klasifikasi' => 'ADM.01.02',
                'skkaad' => $skkaad,
                'file_path' => $pdf['filename'],
            ], 1);
            $docIds[] = $docId;
            $doc = $docModel->find($docId);
            $qrHash = (string) $doc['file_hash'];
            assertTrue($qrHash !== '', 'Test doc must have file_hash');
            $pdo->prepare('UPDATE documents SET signed_file_hash = ? WHERE id_doc = ?')->execute([$qrHash, $docId]);

            $qrRes = FileViewController::authorizeAndResolve('doc', 0, 'inline', $qrHash, null, $pdo);
            assertSame($expectedQrStatus, $qrRes['status'], "QR resolve for skkaad={$skkaad} must return {$expectedQrStatus}");

            // Logged-in admin must still be able to open all classifications by id_doc
            $adminRes = FileViewController::authorizeAndResolve('doc', $docId, 'inline', null, ['id_user' => 1, 'role' => 'admin'], $pdo);
            assertSame(200, $adminRes['status'], "Admin id_doc resolve for skkaad={$skkaad} must return 200");
        }
    } finally {
        $cleanupP2($pdo, $docIds, [], [], $files);
    }
};

$tests['test_phase3_validasi_qr_classified_hides_pdf_urls'] = static function () use ($makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $pejabatModel = new PejabatModel($pdo);

    $docIds = [];
    $files = [];
    $pejabatId = 0;
    try {
        $pejabatId = $pejabatModel->create([
            'nama_lengkap' => 'Pejabat Uji P3 Rahasia',
            'nip' => '199901012097011009',
            'jabatan' => 'Kepala Uji P3',
            'is_active' => 'yes',
        ]);

        foreach (['Rahasia', 'Sangat Rahasia'] as $skkaad) {
            $pdf = $makeTempPdf('P3_QR_' . str_replace(' ', '', $skkaad));
            $files[] = $pdf['path'];
            $nomor = 'P3-QR-' . bin2hex(random_bytes(3));
            $docId = $docModel->createSuratMasuk([
                'nomor_surat' => $nomor,
                'tgl_surat' => '2097-03-14',
                'tgl_terima' => '2097-03-15',
                'asal_surat' => 'Unit Uji Rahasia',
                'judul' => 'Surat Uji ' . $skkaad,
                'kode_klasifikasi' => 'ADM.01.02',
                'skkaad' => $skkaad,
                'file_path' => $pdf['filename'],
            ], 1);
            $docIds[] = $docId;

            $pdo->prepare(
                "INSERT INTO doc_signers (id_doc, id_pejabat, status, qr_token, posisi_x, posisi_y, halaman, signed_at)
                 VALUES (?, ?, 'signed', ?, 10, 10, 1, NOW())"
            )->execute([$docId, $pejabatId, bin2hex(random_bytes(32))]);

            $hash = (string) $docModel->find($docId)['file_hash'];
            $res = $dispatchP3(null, 0, ['page' => 'validasi_qr', 'hash' => $hash]);
            assertSame(200, $res['status'], "validasi_qr for {$skkaad} must return HTTP 200");
            assertTrue(str_contains($res['body'], 'Dokumen Valid'), "validasi_qr {$skkaad} must show Dokumen Valid");
            assertTrue(str_contains($res['body'], $nomor), "validasi_qr {$skkaad} must show nomor surat");
            assertTrue(str_contains($res['body'], '14 Maret 2097'), "validasi_qr {$skkaad} must show formatted tgl_surat");
            assertTrue(str_contains($res['body'], 'Pejabat Uji P3 Rahasia'), "validasi_qr {$skkaad} must show signer");
            assertTrue(!str_contains($res['body'], 'Surat Uji ' . $skkaad), "validasi_qr {$skkaad} must NOT expose real judul/perihal");
            assertTrue(str_contains($res['body'], 'Terbatas') && str_contains($res['body'], 'Dokumen Rahasia'), "validasi_qr {$skkaad} must show masked classified placeholder");
            assertTrue(stripos($res['body'], 'rahasia') !== false, "validasi_qr {$skkaad} must display classified notice");
            assertTrue(!str_contains($res['body'], 'file_view'), "validasi_qr {$skkaad} must NOT contain file_view URL");
            assertTrue(!str_contains($res['body'], '<iframe'), "validasi_qr {$skkaad} must NOT render preview iframe");
        }

        // Control: Biasa doc still renders real judul, preview iframe & file_view URL
        $pdfB = $makeTempPdf('P3_QR_Biasa');
        $files[] = $pdfB['path'];
        $docBiasaId = $docModel->createSuratMasuk([
            'nomor_surat' => 'P3-QR-BIASA-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-03-16',
            'tgl_terima' => '2097-03-16',
            'asal_surat' => 'Unit Uji Biasa',
            'judul' => 'Surat Uji Biasa',
            'kode_klasifikasi' => 'ADM.01.02',
            'skkaad' => 'Biasa',
            'file_path' => $pdfB['filename'],
        ], 1);
        $docIds[] = $docBiasaId;
        $hashB = (string) $docModel->find($docBiasaId)['file_hash'];
        $pdo->prepare('UPDATE documents SET signed_file_hash = ? WHERE id_doc = ?')->execute([$hashB, $docBiasaId]);
        $resB = $dispatchP3(null, 0, ['page' => 'validasi_qr', 'hash' => $hashB]);
        assertSame(200, $resB['status'], 'validasi_qr for Biasa must return 200');
        assertTrue(str_contains($resB['body'], 'Surat Uji Biasa'), 'validasi_qr Biasa must still display real judul/perihal');
        assertTrue(str_contains($resB['body'], 'file_view') && str_contains($resB['body'], '<iframe'), 'validasi_qr Biasa must still include file_view iframe');
    } finally {
        $cleanupP2($pdo, $docIds, [], [], $files);
        if ($pejabatId > 0) {
            $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$pejabatId]);
        }
    }
};

$tests['test_phase3_sppd_model_rejects_classified_surat_perintah'] = static function () use ($makeTempPdf, $cleanupP2): void {
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $penModel = new PenomoranModel($pdo);
    $sppdModel = new SppdModel($pdo);

    $keuUserId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'keuangan' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $pegId = (int) ($pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn() ?: 0);
    assertTrue($pegId > 0, 'At least 1 pegawai row required for SPPD test');

    $docIds = [];
    $penIds = [];
    $files = [];
    try {
        foreach (['Rahasia', 'Sangat Rahasia'] as $skkaad) {
            $pdf = $makeTempPdf('P3_SPPD_' . str_replace(' ', '', $skkaad));
            $files[] = $pdf['path'];
            $gen = $penModel->generate([
                'kategori' => 'Surat Perintah',
                'kode_klasifikasi' => 'KSG.02.01',
                'tanggal' => '2097-05-01',
                'perihal' => 'SPRIN ' . $skkaad . ' Uji SPPD',
            ], 1);
            $penIds[] = (int) $gen['id_penomoran'];
            $docId = $docModel->createFromPenomoran([
                'judul' => 'SPRIN ' . $skkaad . ' Uji SPPD',
                'skkaad' => $skkaad,
                'visibility' => 'public', // Even if explicitly public, SKKAAD Rahasia must block keuangan!
                'file_path' => $pdf['filename'],
            ], (int) $gen['id_penomoran'], 1);
            $docIds[] = $docId;

            $caught = null;
            try {
                $sppdModel->saveWithPeserta([
                    'jenis_spd' => 'mandiri',
                    'kategori_kegiatan' => 'jaldis_umum',
                    'id_doc' => $docId,
                    'tgl_spt' => '2097-05-01',
                    'tgl_berangkat' => '2097-05-02',
                    'tgl_kembali' => '2097-05-03',
                    'maksud_perjalanan' => 'Uji tolak SKKAAD ' . $skkaad,
                    'tempat_berangkat' => 'Kendari',
                    'tempat_tujuan' => 'Kolaka',
                    'status' => 'draft',
                ], [
                    ['id_pegawai' => $pegId, 'peran' => 'utama', 'ikut_biaya' => 1, 'jumlah_hari' => 2, 'jumlah_malam' => 1],
                ], $keuUserId, false, true);
            } catch (RuntimeException $e) {
                $caught = $e;
            }
            assertTrue($caught instanceof RuntimeException, "SppdModel must reject {$skkaad} Surat Perintah for keuangan");
            assertSame(403, $caught->getCode(), "SppdModel rejection for {$skkaad} must use code 403");
        }
    } finally {
        $cleanupP2($pdo, $docIds, [], $penIds, $files);
    }
};

$tests['test_phase3_dokumen_acuan_and_fileview_per_modul_rbac'] = static function () use ($dispatchP3): void {
    $pdo = Database::pdo();
    $acuanModel = new DokumenAcuanModel($pdo);
    $createdIds = [];
    $tmpPdf = tempnam(sys_get_temp_dir(), 'p3_acuan_') . '.pdf';
    if (!class_exists('FPDF') && is_file(SARSIP_ROOT . '/vendor/autoload.php')) {
        require_once SARSIP_ROOT . '/vendor/autoload.php';
    }
    $fpdf = new FPDF();
    $fpdf->AddPage();
    $fpdf->Output('F', $tmpPdf);

    try {
        $idJra = $acuanModel->saveFromLocalFile('master_jra', 2097, '__TEST_P3_ACUAN_JRA__', 'PED-1/2020', $tmpPdf, 'test_jra.pdf', 1);
        $createdIds[] = $idJra;
        $idKlas = $acuanModel->saveFromLocalFile('master_klasifikasi', 2097, '__TEST_P3_ACUAN_KLAS__', 'PK.3/2097', $tmpPdf, 'test_klas.pdf', 1);
        $createdIds[] = $idKlas;
        $idSbu = $acuanModel->saveFromLocalFile('master_sbu', 2097, '__TEST_P3_ACUAN_SBU__', 'SBU-2097', $tmpPdf, 'test_sbu.pdf', 1);
        $createdIds[] = $idSbu;
        $idMak = $acuanModel->saveFromLocalFile('master_mak', 2097, '__TEST_P3_ACUAN_MAK__', 'MAK-2097', $tmpPdf, 'test_mak.pdf', 1);
        $createdIds[] = $idMak;

        $admin = ['id_user' => 1, 'role' => 'admin'];
        $keuangan = ['id_user' => 26, 'role' => 'keuangan'];
        $super = ['id_user' => 1, 'role' => 'administrator'];

        // FileViewController per-modul RBAC
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idJra, 'inline', null, $admin, $pdo)['status'], 'admin must view master_jra');
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idKlas, 'inline', null, $admin, $pdo)['status'], 'admin must view master_klasifikasi');
        assertSame(403, FileViewController::authorizeAndResolve('acuan_keuangan', $idSbu, 'inline', null, $admin, $pdo)['status'], 'admin must get 403 on master_sbu');
        assertSame(403, FileViewController::authorizeAndResolve('acuan_keuangan', $idMak, 'inline', null, $admin, $pdo)['status'], 'admin must get 403 on master_mak');

        assertSame(403, FileViewController::authorizeAndResolve('acuan_keuangan', $idJra, 'inline', null, $keuangan, $pdo)['status'], 'keuangan must get 403 on master_jra');
        assertSame(403, FileViewController::authorizeAndResolve('acuan_keuangan', $idKlas, 'inline', null, $keuangan, $pdo)['status'], 'keuangan must get 403 on master_klasifikasi');
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idSbu, 'inline', null, $keuangan, $pdo)['status'], 'keuangan must view master_sbu');
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idMak, 'inline', null, $keuangan, $pdo)['status'], 'keuangan must view master_mak');

        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idJra, 'inline', null, $super, $pdo)['status'], 'administrator must view master_jra');
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idKlas, 'inline', null, $super, $pdo)['status'], 'administrator must view master_klasifikasi');
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', $idSbu, 'inline', null, $super, $pdo)['status'], 'administrator must view master_sbu');

        // DokumenAcuanController RBAC via HTTP subprocess
        $r1 = $dispatchP3('admin', 1, ['action' => 'acuan_upload'], 'POST', ['modul' => 'master_sbu', 'tahun_anggaran' => '2097', 'judul' => 'Denied']);
        assertSame(403, $r1['status'], 'admin POST acuan_upload master_sbu must return 403');
        $r2 = $dispatchP3('admin', 1, ['action' => 'acuan_upload'], 'POST', ['modul' => 'master_mak', 'tahun_anggaran' => '2097', 'judul' => 'Denied']);
        assertSame(403, $r2['status'], 'admin POST acuan_upload master_mak must return 403');
        $r3 = $dispatchP3('keuangan', 26, ['action' => 'acuan_upload'], 'POST', ['modul' => 'master_jra', 'tahun_anggaran' => '2097', 'judul' => 'Denied']);
        assertSame(403, $r3['status'], 'keuangan POST acuan_upload master_jra must return 403');
        $r4 = $dispatchP3('keuangan', 26, ['action' => 'acuan_upload'], 'POST', ['modul' => 'master_klasifikasi', 'tahun_anggaran' => '2097', 'judul' => 'Denied']);
        assertSame(403, $r4['status'], 'keuangan POST acuan_upload master_klasifikasi must return 403');

        $rDelSbu = $dispatchP3('admin', 1, ['action' => 'acuan_delete'], 'POST', ['id_acuan' => (string) $idSbu]);
        assertSame(403, $rDelSbu['status'], 'admin POST acuan_delete on master_sbu must return 403');
        $rDelJraKeu = $dispatchP3('keuangan', 26, ['action' => 'acuan_delete'], 'POST', ['id_acuan' => (string) $idJra]);
        assertSame(403, $rDelJraKeu['status'], 'keuangan POST acuan_delete on master_jra must return 403');
        $rDelKlasKeu = $dispatchP3('keuangan', 26, ['action' => 'acuan_delete'], 'POST', ['id_acuan' => (string) $idKlas]);
        assertSame(403, $rDelKlasKeu['status'], 'keuangan POST acuan_delete on master_klasifikasi must return 403');

        // Verify DokumenAcuanController module RBAC & redirect target helpers
        assertSame(['administrator', 'admin'], DokumenAcuanController::allowedRolesForModul('master_jra'), 'allowedRolesForModul master_jra');
        assertSame(['administrator', 'admin'], DokumenAcuanController::allowedRolesForModul('master_klasifikasi'), 'allowedRolesForModul master_klasifikasi');
        assertSame(['administrator', 'keuangan'], DokumenAcuanController::allowedRolesForModul('master_sbu'), 'allowedRolesForModul master_sbu');
        assertSame(['administrator', 'keuangan'], DokumenAcuanController::allowedRolesForModul('master_mak'), 'allowedRolesForModul master_mak');
        assertSame('?page=master_kategori&tab=jra', DokumenAcuanController::redirectTarget('master_jra', 2097), 'redirectTarget master_jra');
        assertSame('?page=master_kategori&tab=klasifikasi', DokumenAcuanController::redirectTarget('master_klasifikasi', 2018), 'redirectTarget master_klasifikasi');
        assertSame('?page=master_mak&tahun=2097', DokumenAcuanController::redirectTarget('master_mak', 2097), 'redirectTarget master_mak');
        assertSame('?page=master_sbu', DokumenAcuanController::redirectTarget('master_sbu', 2097), 'redirectTarget master_sbu');

        // Verify seeded PK.3/2018 PDF acuan exists, resolves with 200, and renders in ?page=master_kategori&tab=klasifikasi
        $seededKlasList = $acuanModel->listByModul(DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI, 2018);
        assertTrue($seededKlasList !== [], 'Seeded PK.3/2018 acuan must exist in keuangan_dokumen_acuan');
        $seededKlas = $seededKlasList[0];
        assertSame('PK.3 Tahun 2018', (string) ($seededKlas['nomor_dokumen'] ?? ''), 'Seeded PK.3/2018 nomor_dokumen');
        assertSame(200, FileViewController::authorizeAndResolve('acuan_keuangan', (int) $seededKlas['id_acuan'], 'inline', null, $admin, $pdo)['status'], 'admin must resolve seeded PK.3/2018 PDF');
        $rKlasPage = $dispatchP3('administrator', 1, ['page' => 'master_kategori', 'tab' => 'klasifikasi']);
        assertSame(200, $rKlasPage['status'], 'GET ?page=master_kategori&tab=klasifikasi must return 200');
        assertTrue(str_contains($rKlasPage['body'], 'data-acuan-panel="master_klasifikasi"'), 'Klasifikasi tab must render master_klasifikasi acuan panel');
        assertTrue(str_contains($rKlasPage['body'], 'scope=acuan_keuangan') && str_contains($rKlasPage['body'], 'Pratinjau'), 'Klasifikasi tab must render Pratinjau button pointing to scope=acuan_keuangan');

        // Admin uploading master_jra without file redirects (HTTP 302, not 403)
        $rUpJra = $dispatchP3('admin', 1, ['action' => 'acuan_upload'], 'POST', ['modul' => 'master_jra', 'tahun_anggaran' => '2097', 'judul' => 'Valid JRA']);
        assertSame(302, $rUpJra['status'], 'admin master_jra upload must succeed into handler and redirect (302), got ' . $rUpJra['status']);

        // Admin deleting master_jra succeeds (HTTP 302) and removes row
        $rDelJra = $dispatchP3('admin', 1, ['action' => 'acuan_delete'], 'POST', ['id_acuan' => (string) $idJra]);
        assertSame(302, $rDelJra['status'], 'admin master_jra delete must succeed and redirect (302), got ' . $rDelJra['status']);
        assertSame(null, $acuanModel->find($idJra), 'Deleted master_jra acuan row must be removed');
    } finally {
        foreach ($createdIds as $cid) {
            if ($acuanModel->find($cid) !== null) {
                $acuanModel->delete($cid);
            }
        }
        if (is_file($tmpPdf)) {
            @unlink($tmpPdf);
        }
    }
};

$tests['test_phase3_arsip_layanan_pegawai_minimal_and_crud_dedup'] = static function () use ($makeTempPdf, $cleanupP2, $dispatchP3): void {
    assertTrue(class_exists('ArsipLayananModel'), 'ArsipLayananModel class must exist');
    $pdo = Database::pdo();
    $model = new ArsipLayananModel($pdo);
    $docModel = new DocumentModel($pdo);
    $berkasModel = new ArsipBerkasModel($pdo);

    // Minimal pegawai fields check
    $res = $model->searchPegawaiMinimal('', 1, 10);
    assertTrue(isset($res['items']) && is_array($res['items']) && count($res['items']) > 0, 'searchPegawaiMinimal must return items');
    $allowedKeys = ['id_pegawai', 'nama_lengkap', 'nip', 'pangkat_golongan', 'jabatan', 'unit_kerja'];
    $forbiddenKeys = ['no_rekening', 'nama_bank', 'tanggal_lahir', 'no_hp'];
    foreach ($res['items'] as $row) {
        foreach ($forbiddenKeys as $fk) {
            assertTrue(!array_key_exists($fk, $row), "searchPegawaiMinimal must NOT expose {$fk}");
        }
        $keys = array_keys($row);
        sort($keys);
        $exp = $allowedKeys;
        sort($exp);
        assertSame($exp, $keys, 'searchPegawaiMinimal must return ONLY the 6 minimal pegawai columns');
    }

    // API RBAC & payload check
    $apiAdmin = $dispatchP3('admin', 1, ['api' => 'pegawai_search_arsip', 'q' => '', 'page' => '1', 'per_page' => '5'], 'GET', [], true, 'application/json');
    assertSame(200, $apiAdmin['status'], 'admin GET api=pegawai_search_arsip must return 200');
    $decoded = json_decode($apiAdmin['body'], true);
    assertTrue(is_array($decoded) && !empty($decoded['ok']), 'api=pegawai_search_arsip must return ok:true JSON');
    foreach ($forbiddenKeys as $fk) {
        assertTrue(!str_contains($apiAdmin['body'], '"' . $fk . '"'), "api=pegawai_search_arsip JSON must NOT expose {$fk}");
    }
    assertSame(403, $dispatchP3('keuangan', 26, ['api' => 'pegawai_search_arsip'], 'GET', [], true, 'application/json')['status'], 'keuangan must get 403 on pegawai_search_arsip');
    assertSame(403, $dispatchP3('kepegawaian', 1, ['api' => 'pegawai_search_arsip'], 'GET', [], true, 'application/json')['status'], 'kepegawaian must get 403 on pegawai_search_arsip');

    $berkasIds = [];
    $docIds = [];
    $files = [];
    $layananIds = [];
    try {
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Uji Layanan P3',
            'id_jra' => null,
        ], 1);
        $berkasIds[] = $idBerkas;

        $pdf = $makeTempPdf('P3_LAY');
        $files[] = $pdf['path'];
        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'P3-LAY-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-04-10',
            'tgl_terima' => '2097-04-10',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Surat Uji Layanan',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $docId;
        assertTrue($berkasModel->assignDoc($idBerkas, $docId), 'assign doc');

        $today = RetentionService::todayWita();
        $idLayanan = $model->create([
            'id_berkas' => $idBerkas,
            'id_doc' => $docId,
            'jenis_layanan' => 'peminjaman_fisik',
            'nama_peminjam' => 'Peminjam Uji Eksternal',
            'unit_peminjam' => 'Dinas Uji',
            'keperluan' => 'Pemeriksaan fisik uji',
            'tgl_pinjam' => $today,
            'tgl_jatuh_tempo' => $today,
        ], 1);
        $layananIds[] = $idLayanan;
        assertTrue($idLayanan > 0, 'create() must return positive id_layanan');

        $listed = $model->list(['id_berkas' => $idBerkas, 'jenis_layanan' => 'peminjaman_fisik', 'status_layanan' => 'dipinjam']);
        assertSame(1, count($listed), 'list() must return 1 matching dipinjam row');
        assertSame('Peminjam Uji Eksternal', $listed[0]['nama_peminjam'], 'nama_peminjam mismatch');

        assertTrue($model->markReturned($idLayanan, $today), 'markReturned must return true');
        $afterReturn = $model->list(['id_berkas' => $idBerkas, 'status_layanan' => 'dikembalikan']);
        assertSame(1, count($afterReturn), 'markReturned must flip status to dikembalikan');
        assertSame($today, $afterReturn[0]['tgl_kembali'], 'tgl_kembali must be saved');

        // Calling markReturned again on already-returned loan must return false
        assertSame(false, $model->markReturned($idLayanan, $today), 'markReturned must reject already-returned loan');
        assertSame('dikembalikan', $model->find($idLayanan)['status_layanan'], 'Already-returned loan status preserved');

        // Calling markReturned on fotokopi_salinan must return false and leave row intact
        $idFotokopi = $model->create([
            'id_berkas' => $idBerkas,
            'id_doc' => $docId,
            'jenis_layanan' => 'fotokopi_salinan',
            'nama_peminjam' => 'Pemohon Salinan Uji',
            'keperluan' => 'Salinan dokumen uji',
            'tgl_pinjam' => $today,
        ], 1);
        $layananIds[] = $idFotokopi;
        assertSame(false, $model->markReturned($idFotokopi, $today), 'markReturned must reject fotokopi_salinan');
        $fotokopiRow = $model->find($idFotokopi);
        assertSame('selesai', $fotokopiRow['status_layanan'], 'fotokopi_salinan status must stay selesai');
        assertSame(null, $fotokopiRow['tgl_kembali'], 'fotokopi_salinan tgl_kembali must stay null');
        assertTrue($model->delete($idFotokopi), 'delete fotokopi test row');

        assertTrue($model->delete($idLayanan), 'delete() must return true');
        assertSame([], $model->list(['id_berkas' => $idBerkas, 'jenis_layanan' => 'peminjaman_fisik']), 'Deleted row must be gone');

        // ArsipLayananModel::create() must reject akses_digital now that buku kendali tracks physical loans & copies only
        $rejectedDigital = false;
        try {
            $model->create([
                'id_berkas' => $idBerkas,
                'id_doc' => $docId,
                'jenis_layanan' => 'akses_digital',
                'nama_peminjam' => 'Admin Uji P3',
                'keperluan' => 'Uji tolak akses digital',
                'tgl_pinjam' => $today,
            ], 1);
        } catch (InvalidArgumentException) {
            $rejectedDigital = true;
        }
        assertSame(true, $rejectedDigital, 'ArsipLayananModel::create must reject akses_digital');
        assertSame(false, method_exists($model, 'logDigitalAccess'), 'logDigitalAccess must be removed from ArsipLayananModel');

        // FileViewController serve(): neither anonymous QR view nor logged-in admin view may log to arsip_layanan
        $qrHash = (string) $docModel->find($docId)['file_hash'];
        $pdo->prepare('UPDATE documents SET signed_file_hash = ? WHERE id_doc = ?')->execute([$qrHash, $docId]);
        $anonRes = $dispatchP3(null, 0, ['action' => 'file_view', 'scope' => 'doc', 'hash' => $qrHash]);
        assertSame(200, $anonRes['status'], 'Anonymous QR file_view for Biasa doc must return 200');

        $adminUserId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'admin' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
        $authRes = $dispatchP3('admin', $adminUserId, ['action' => 'file_view', 'scope' => 'doc', 'id' => (string) $docId]);
        assertSame(200, $authRes['status'], 'Logged-in admin file_view by id_doc must return 200');

        $cntAllStmt = $pdo->prepare('SELECT COUNT(*) FROM arsip_layanan WHERE id_doc = ?');
        $cntAllStmt->execute([$docId]);
        assertSame(0, (int) $cntAllStmt->fetchColumn(), 'Neither anonymous nor logged-in file_view may auto-log to arsip_layanan');
    } finally {
        if ($docIds !== []) {
            $in = implode(',', array_fill(0, count($docIds), '?'));
            $pdo->prepare("DELETE FROM arsip_layanan WHERE id_doc IN ({$in})")->execute($docIds);
        }
        if ($layananIds !== []) {
            $in = implode(',', array_fill(0, count($layananIds), '?'));
            $pdo->prepare("DELETE FROM arsip_layanan WHERE id_layanan IN ({$in})")->execute($layananIds);
        }
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase3_arsip_layanan_page_rbac_and_csrf'] = static function () use ($dispatchP3): void {
    foreach (['administrator', 'admin'] as $role) {
        $res = $dispatchP3($role, 1, ['page' => 'arsip_layanan']);
        assertSame(200, $res['status'], "Role {$role} GET ?page=arsip_layanan must return 200 (stderr: {$res['stderr']})");
        assertTrue(str_contains($res['body'], 'data-dt-root'), "page=arsip_layanan for {$role} must render DataTable Pro");
        assertTrue(
            str_contains($res['body'], "namaInput.addEventListener('input'") && str_contains($res['body'], "idPegawaiInput.value = ''"),
            "page=arsip_layanan for {$role} must clear id_pegawai on manual name edit"
        );
        assertTrue(!preg_match('/\b(Fatal error|Warning|Notice):/', $res['body']), "page=arsip_layanan must render cleanly without PHP errors");
    }
    foreach (['kepegawaian', 'keuangan'] as $denied) {
        assertSame(403, $dispatchP3($denied, 1, ['page' => 'arsip_layanan'])['status'], "Role {$denied} must get 403 on page=arsip_layanan");
    }
    foreach (['layanan_store', 'layanan_kembalikan', 'layanan_delete'] as $action) {
        assertSame(403, $dispatchP3('administrator', 1, ['action' => $action], 'POST', [], false)['status'], "POST {$action} without CSRF must return 403");
        assertSame(403, $dispatchP3('keuangan', 26, ['action' => $action], 'POST', [], true)['status'], "keuangan POST {$action} must return 403");
        assertSame(403, $dispatchP3('kepegawaian', 1, ['action' => $action], 'POST', [], true)['status'], "kepegawaian POST {$action} must return 403");
    }
};

$tests['test_phase4_jra_recommend_api_and_rbac'] = static function () use ($dispatchP3): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';
    foreach (['jra_store', 'jra_update', 'jra_delete'] as $act) {
        assertTrue(isset($routes['action'][$act]), "Route action:{$act} must be registered");
        assertSame('POST', strtoupper((string) ($routes['action'][$act]['method'] ?? '')), "action:{$act} must be POST");
        assertSame(true, $routes['action'][$act]['csrf'] ?? null, "action:{$act} must enforce csrf => true");
        assertSame(['administrator', 'admin'], $routes['action'][$act]['roles'] ?? [], "action:{$act} roles");
    }
    foreach (['jra_recommend', 'klasifikasi_search'] as $apiKey) {
        assertTrue(isset($routes['api'][$apiKey]), "Route api:{$apiKey} must be registered");
        assertSame('GET', strtoupper((string) ($routes['api'][$apiKey]['method'] ?? '')), "api:{$apiKey} must be GET");
        assertSame(true, $routes['api'][$apiKey]['csrf'] ?? null, "api:{$apiKey} must declare csrf => true");
        assertSame(['administrator', 'admin'], $routes['api'][$apiKey]['roles'] ?? [], "api:{$apiKey} roles");
    }

    assertTrue(class_exists('MasterJraController') || is_file(SARSIP_ROOT . '/controllers/MasterJraController.php'), 'MasterJraController.php must exist');

    // KP.05 + Cuti -> >= 3 candidates, default, dates
    $resKp = $dispatchP3('admin', 1, [
        'api' => 'jra_recommend',
        'kode_klasifikasi' => 'KP.05',
        'kategori' => 'Cuti',
        'tgl_surat' => '2025-01-10',
    ], 'GET', [], true, 'application/json');
    assertSame(200, $resKp['status'], "api=jra_recommend KP.05 must return 200 (stderr: {$resKp['stderr']})");
    $jsonKp = json_decode($resKp['body'], true);
    assertTrue(is_array($jsonKp) && ($jsonKp['ok'] ?? false) === true, 'jra_recommend KP.05 must return ok:true JSON');
    assertTrue(is_array($jsonKp['candidates'] ?? null) && count($jsonKp['candidates']) >= 3, 'KP.05 must return >= 3 candidates');
    assertTrue(is_array($jsonKp['default'] ?? null), 'KP.05 must return default rule');
    assertTrue(is_array($jsonKp['dates'] ?? null), 'KP.05 must return dates');
    assertTrue(array_key_exists('tgl_akhir_aktif', $jsonKp['dates']), 'dates must contain tgl_akhir_aktif');
    assertTrue(array_key_exists('tgl_akhir_inaktif', $jsonKp['dates']), 'dates must contain tgl_akhir_inaktif');
    assertTrue(array_key_exists('nasib_akhir', $jsonKp['dates']), 'dates must contain nasib_akhir');

    // KSG.02.01 + Surat Perintah -> exact kode match
    $resKsg = $dispatchP3('administrator', 1, [
        'api' => 'jra_recommend',
        'kode_klasifikasi' => 'KSG.02.01',
        'kategori' => 'Surat Perintah',
        'tgl_surat' => '2026-12-01',
    ], 'GET', [], true, 'application/json');
    assertSame(200, $resKsg['status'], 'api=jra_recommend KSG.02.01 must return 200');
    $jsonKsg = json_decode($resKsg['body'], true);
    assertTrue(is_array($jsonKsg) && ($jsonKsg['ok'] ?? false) === true, 'jra_recommend KSG.02.01 must return ok:true');
    assertTrue(count($jsonKsg['candidates'] ?? []) >= 1, 'KSG.02.01 must return >= 1 candidate');
    assertSame('KSG.02.01', (string) ($jsonKsg['default']['kode_klasifikasi'] ?? ''), 'KSG.02.01 default match');

    // RBAC denied for keuangan & kepegawaian
    foreach (['keuangan', 'kepegawaian'] as $denied) {
        $rDenied = $dispatchP3($denied, 1, ['api' => 'jra_recommend', 'kode_klasifikasi' => 'KP.05'], 'GET', [], true, 'application/json');
        assertSame(403, $rDenied['status'], "Role {$denied} must receive 403 on api=jra_recommend");
    }
};

$tests['test_phase4_search_klasifikasi_api_filter_and_pagination'] = static function () use ($dispatchP3): void {
    $ctrlFile = SARSIP_ROOT . '/controllers/MasterKategoriController.php';
    require_once $ctrlFile;
    assertTrue(method_exists('MasterKategoriController', 'searchKlasifikasiApi'), 'MasterKategoriController::searchKlasifikasiApi() must exist');

    // Filter grup=PR with pagination
    $p1 = $dispatchP3('admin', 1, [
        'api' => 'klasifikasi_search',
        'grup' => 'PR',
        'q' => '',
        'page' => '1',
        'per_page' => '3',
    ], 'GET', [], true, 'application/json');
    assertSame(200, $p1['status'], "api=klasifikasi_search must return 200 (stderr: {$p1['stderr']})");
    $j1 = json_decode($p1['body'], true);
    assertTrue(is_array($j1) && ($j1['ok'] ?? false) === true, 'klasifikasi_search must return ok:true');
    assertTrue(!empty($j1['items']) && count($j1['items']) <= 3, 'Page 1 must return 1..3 items');
    assertSame(1, (int) ($j1['page'] ?? 0), 'page must be 1');
    assertSame(3, (int) ($j1['per_page'] ?? 0), 'per_page must be 3');
    assertTrue((int) ($j1['total'] ?? 0) >= count($j1['items']), 'total >= items count');
    foreach ($j1['items'] as $it) {
        $k = (string) ($it['kode'] ?? '');
        assertTrue($k === 'PR' || str_starts_with($k, 'PR.'), "Filtered grup=PR item kode '{$k}' must start with PR");
    }

    if ((int) ($j1['total'] ?? 0) > 3) {
        $p2 = $dispatchP3('admin', 1, [
            'api' => 'klasifikasi_search',
            'grup' => 'PR',
            'q' => '',
            'page' => '2',
            'per_page' => '3',
        ], 'GET', [], true, 'application/json');
        assertSame(200, $p2['status'], 'Page 2 klasifikasi_search must return 200');
        $j2 = json_decode($p2['body'], true);
        assertSame(2, (int) ($j2['page'] ?? 0), 'page must be 2');
        assertTrue(!empty($j2['items']), 'Page 2 must have items when total > 3');
        assertTrue($j1['items'][0]['id_klasifikasi'] !== $j2['items'][0]['id_klasifikasi'], 'Page 2 items must differ from Page 1');
    }

    // Search query q within grup=PR
    $pq = $dispatchP3('administrator', 1, [
        'api' => 'klasifikasi_search',
        'grup' => 'PR',
        'q' => 'Rencana',
        'page' => '1',
        'per_page' => '10',
    ], 'GET', [], true, 'application/json');
    assertSame(200, $pq['status'], 'Search q=Rencana must return 200');
    $jq = json_decode($pq['body'], true);
    assertTrue(!empty($jq['items']), 'Search q=Rencana in grup=PR must return matches');
    foreach ($jq['items'] as $it) {
        $hay = strtolower(($it['kode'] ?? '') . ' ' . ($it['nama'] ?? '') . ' ' . ($it['deskripsi'] ?? ''));
        assertTrue(str_contains($hay, 'rencana'), 'Search result must match query q=Rencana');
    }

    // RBAC denied for keuangan & kepegawaian
    foreach (['keuangan', 'kepegawaian'] as $denied) {
        assertSame(403, $dispatchP3($denied, 1, ['api' => 'klasifikasi_search', 'grup' => 'PR'], 'GET', [], true, 'application/json')['status'], "Role {$denied} must receive 403 on api=klasifikasi_search");
    }
};

$tests['test_phase4_master_jra_controller_crud_referenced_guard_and_tab_view'] = static function () use ($dispatchP3, $cleanupP2): void {
    $pdo = Database::pdo();
    $jraModel = new MasterJraModel($pdo);
    $berkasModel = new ArsipBerkasModel($pdo);

    $testKodeSeri = '__TEST-P4-JRA-' . bin2hex(random_bytes(3)) . '__';
    $createdJraId = 0;
    $berkasIds = [];

    try {
        // Tab 3 UI render check for administrator & admin
        foreach (['administrator', 'admin'] as $role) {
            $pageRes = $dispatchP3($role, 1, ['page' => 'master_kategori', 'tab' => 'jra']);
            assertSame(200, $pageRes['status'], "Role {$role} GET ?page=master_kategori&tab=jra must return 200 (stderr: {$pageRes['stderr']})");
            assertTrue(str_contains($pageRes['body'], 'dt_master_jra'), "Tab JRA for {$role} must render DataTable Pro dt_master_jra");
            assertTrue(str_contains($pageRes['body'], 'acuan_upload') && str_contains($pageRes['body'], 'master_jra'), "Tab JRA must render PDF Acuan upload/preview panel");
            assertTrue(str_contains($pageRes['body'], 'klasifikasi_search'), "Tab JRA must wire klasifikasi_search modal picker");
            assertTrue(!preg_match('/\b(Fatal error|Warning|Notice):/', $pageRes['body']), 'Tab JRA must render without PHP errors');
        }

        // POST jra_store
        $resStore = $dispatchP3('admin', 1, ['action' => 'jra_store'], 'POST', [
            'kode_seri' => $testKodeSeri,
            'jenis_jra' => 'fasilitatif',
            'grup_primer' => 'ADM',
            'kode_klasifikasi' => 'ADM.01.02',
            'urutan_pedoman' => '9998',
            'nama_seri' => 'Seri Uji Phase 4',
            'sub_seri' => 'Sub Uji P4',
            'kata_kunci_kategori' => 'Nota Dinas',
            'retensi_aktif_tahun' => '2',
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'retensi_aktif_teks' => '2 Tahun',
            'retensi_inaktif_tahun' => '3',
            'retensi_inaktif_teks' => '3 Tahun',
            'nasib_akhir' => 'musnah',
            'skkaad_default' => 'Biasa',
            'keterangan_jra' => 'Catatan P4',
            'is_active' => '1',
        ]);
        assertSame(302, $resStore['status'], 'POST jra_store must redirect 302');

        $stmt = $pdo->prepare('SELECT id_jra FROM master_jra WHERE kode_seri = ? LIMIT 1');
        $stmt->execute([$testKodeSeri]);
        $createdJraId = (int) ($stmt->fetchColumn() ?: 0);
        assertTrue($createdJraId > 0, 'Created JRA row must exist in DB after jra_store');

        // POST jra_update
        $resUpdate = $dispatchP3('admin', 1, ['action' => 'jra_update'], 'POST', [
            'id_jra' => (string) $createdJraId,
            'kode_seri' => $testKodeSeri,
            'jenis_jra' => 'fasilitatif',
            'grup_primer' => 'ADM',
            'kode_klasifikasi' => 'ADM.01.02',
            'urutan_pedoman' => '9998',
            'nama_seri' => 'Seri Uji Phase 4 Updated',
            'retensi_aktif_tahun' => '2',
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'retensi_aktif_teks' => '2 Tahun',
            'retensi_inaktif_tahun' => '4',
            'retensi_inaktif_teks' => '4 Tahun',
            'nasib_akhir' => 'dinilai_kembali',
            'skkaad_default' => 'Terbatas',
            'is_active' => '1',
        ]);
        assertSame(302, $resUpdate['status'], 'POST jra_update must redirect 302');
        $afterUpd = $jraModel->find($createdJraId);
        assertSame('Seri Uji Phase 4 Updated', (string) ($afterUpd['nama_seri'] ?? ''), 'jra_update must persist nama_seri');
        assertSame('dinilai_kembali', (string) ($afterUpd['nasib_akhir'] ?? ''), 'jra_update must persist nasib_akhir');

        // Reference guard: link to a temporary arsip_berkas -> isReferenced === true -> jra_delete refuses to delete
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Uji Ref Guard P4',
            'id_jra' => $createdJraId,
        ], 1);
        $berkasIds[] = $idBerkas;
        assertSame(true, $jraModel->isReferenced($createdJraId), 'MasterJraModel::isReferenced must return true when linked to arsip_berkas');

        $resDelRef = $dispatchP3('admin', 1, ['action' => 'jra_delete'], 'POST', [
            'id_jra' => (string) $createdJraId,
        ]);
        assertSame(302, $resDelRef['status'], 'POST jra_delete on referenced row redirects 302 with error flash');
        assertTrue($jraModel->find($createdJraId) !== null, 'Referenced JRA row must NOT be deleted');

        // Unlink berkas -> isReferenced === false -> jra_delete succeeds
        $berkasModel->delete($idBerkas);
        $berkasIds = [];
        assertSame(false, $jraModel->isReferenced($createdJraId), 'isReferenced must return false after unlinking');

        $resDelOk = $dispatchP3('admin', 1, ['action' => 'jra_delete'], 'POST', [
            'id_jra' => (string) $createdJraId,
        ]);
        assertSame(302, $resDelOk['status'], 'POST jra_delete on unreferenced row must redirect 302');
        assertSame(null, $jraModel->find($createdJraId), 'Unreferenced JRA row must be deleted');
        $createdJraId = 0;

        // RBAC & CSRF checks
        foreach (['jra_store', 'jra_update', 'jra_delete'] as $act) {
            assertSame(403, $dispatchP3('administrator', 1, ['action' => $act], 'POST', [], false)['status'], "POST {$act} without CSRF must return 403");
            assertSame(403, $dispatchP3('keuangan', 26, ['action' => $act], 'POST', [], true)['status'], "keuangan POST {$act} must return 403");
            assertSame(403, $dispatchP3('kepegawaian', 1, ['action' => $act], 'POST', [], true)['status'], "kepegawaian POST {$act} must return 403");
        }
    } finally {
        $cleanupP2($pdo, [], $berkasIds);
        if ($createdJraId > 0 && $jraModel->find($createdJraId) !== null) {
            $jraModel->delete($createdJraId);
        }
    }
};

$tests['test_phase4_setting_controller_arsip_signatories_and_aski_metadata'] = static function () use ($dispatchP3): void {
    $pdo = Database::pdo();
    $model = new AppSettingModel($pdo);
    $orig = $model->get();
    $controller = new SettingController();

    $pegRows = $pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
    assertTrue(count($pegRows) >= 1, 'At least 1 pegawai row required for settings test');
    $p1 = (int) $pegRows[0];
    $p2 = isset($pegRows[1]) ? (int) $pegRows[1] : $p1;
    $p3 = isset($pegRows[2]) ? (int) $pegRows[2] : $p1;

    $cols = [
        'arsip_pencipta',
        'arsip_substansi',
        'arsip_ttd_menyetujui_pegawai_id',
        'arsip_ttd_petugas_pegawai_id',
        'arsip_ttd_petugas_jabatan',
        'arsip_ttd_mengetahui_pegawai_id',
        'aski_jumlah_arsiparis',
        'aski_jumlah_pengelola',
        'aski_narahubung_nama',
        'aski_narahubung_hp',
        'aski_arsip_vital_ket',
        'aski_arsip_terjaga_ket',
        'aski_naskah_khas_ket',
    ];

    try {
        // Invalid pegawai ID rejected
        $badSave = $controller->saveSettings([
            'arsip_ttd_menyetujui_pegawai_id' => 99999999,
        ], null);
        assertSame(false, $badSave['ok'], 'Non-existent signatory pegawai ID must be rejected');

        // Save all 13 arsip/aski fields via saveSettings()
        $saveRes = $controller->saveSettings([
            'arsip_pencipta' => 'TU Uji Phase 4',
            'arsip_substansi' => 'Substansi Phase 4',
            'arsip_ttd_menyetujui_pegawai_id' => (string) $p1,
            'arsip_ttd_petugas_pegawai_id' => (string) $p2,
            'arsip_ttd_petugas_jabatan' => 'Arsiparis Ahli Pertama Uji',
            'arsip_ttd_mengetahui_pegawai_id' => (string) $p3,
            'aski_jumlah_arsiparis' => '3',
            'aski_jumlah_pengelola' => '7',
            'aski_narahubung_nama' => 'Narahubung P4',
            'aski_narahubung_hp' => '081111111111',
            'aski_arsip_vital_ket' => 'Daftar Vital P4',
            'aski_arsip_terjaga_ket' => 'Terjaga P4',
            'aski_naskah_khas_ket' => 'Naskah Khas P4',
        ], null);
        assertSame(true, $saveRes['ok'], 'SettingController::saveSettings must save all 13 arsip/aski columns: ' . ($saveRes['message'] ?? ''));

        $after = $model->get();
        assertSame('TU Uji Phase 4', (string) $after['arsip_pencipta'], 'arsip_pencipta');
        assertSame('Substansi Phase 4', (string) $after['arsip_substansi'], 'arsip_substansi');
        assertSame($p1, $after['arsip_ttd_menyetujui_pegawai_id'], 'arsip_ttd_menyetujui_pegawai_id');
        assertSame($p2, $after['arsip_ttd_petugas_pegawai_id'], 'arsip_ttd_petugas_pegawai_id');
        assertSame('Arsiparis Ahli Pertama Uji', (string) $after['arsip_ttd_petugas_jabatan'], 'arsip_ttd_petugas_jabatan');
        assertSame($p3, $after['arsip_ttd_mengetahui_pegawai_id'], 'arsip_ttd_mengetahui_pegawai_id');
        assertSame(3, (int) $after['aski_jumlah_arsiparis'], 'aski_jumlah_arsiparis');
        assertSame(7, (int) $after['aski_jumlah_pengelola'], 'aski_jumlah_pengelola');
        assertSame('Narahubung P4', (string) $after['aski_narahubung_nama'], 'aski_narahubung_nama');
        assertSame('081111111111', (string) $after['aski_narahubung_hp'], 'aski_narahubung_hp');
        assertSame('Daftar Vital P4', (string) $after['aski_arsip_vital_ket'], 'aski_arsip_vital_ket');
        assertSame('Terjaga P4', (string) $after['aski_arsip_terjaga_ket'], 'aski_arsip_terjaga_ket');
        assertSame('Naskah Khas P4', (string) $after['aski_naskah_khas_ket'], 'aski_naskah_khas_ket');

        // HTTP page render & POST update for administrator, 403 for admin
        $pgAdmin = $dispatchP3('administrator', 1, ['page' => 'pengaturan', 'tab' => 'arsip']);
        assertSame(200, $pgAdmin['status'], "administrator GET ?page=pengaturan&tab=arsip must return 200 (stderr: {$pgAdmin['stderr']})");
        assertTrue(str_contains($pgAdmin['body'], 'pegawai_search_arsip'), 'pengaturan tab=arsip must wire pegawai_search_arsip modal');
        assertTrue(str_contains($pgAdmin['body'], 'arsip_ttd_mengetahui_pegawai_id'), 'pengaturan tab=arsip must render mengetahui signatory field');
        assertTrue(!preg_match('/\b(Fatal error|Warning|Notice):/', $pgAdmin['body']), 'pengaturan tab=arsip must render without PHP errors');

        assertSame(403, $dispatchP3('admin', 1, ['page' => 'pengaturan', 'tab' => 'arsip'])['status'], 'admin must get 403 on page=pengaturan&tab=arsip');
        assertSame(403, $dispatchP3('admin', 1, ['action' => 'pengaturan_update'], 'POST', ['tab' => 'arsip'])['status'], 'admin must get 403 on POST pengaturan_update');

        $postAdmin = $dispatchP3('administrator', 1, ['action' => 'pengaturan_update'], 'POST', [
            'tab' => 'arsip',
            'arsip_pencipta' => 'TU HTTP P4',
            'arsip_ttd_mengetahui_pegawai_id' => '',
            'aski_jumlah_arsiparis' => '4',
        ]);
        assertSame(302, $postAdmin['status'], 'administrator POST pengaturan_update tab=arsip must redirect 302');
        $afterHttp = $model->get();
        assertSame('TU HTTP P4', (string) $afterHttp['arsip_pencipta'], 'HTTP POST must persist arsip_pencipta');
        assertSame(null, $afterHttp['arsip_ttd_mengetahui_pegawai_id'], 'Empty mengetahui signatory clears to null (fallback to nama_pimpinan)');
        assertSame(4, (int) $afterHttp['aski_jumlah_arsiparis'], 'HTTP POST must persist aski_jumlah_arsiparis');
    } finally {
        $restore = [];
        foreach ($cols as $col) {
            $restore[$col] = $orig[$col];
        }
        $model->update($restore);
    }
};

$tests['test_phase5_routes_and_assets_contract'] = static function (): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';

    foreach (['arsip_berkas', 'arsip_berkas_detail'] as $pg) {
        assertTrue(isset($routes['page'][$pg]), "Route page:{$pg} must be registered");
        assertSame('GET', strtoupper((string) ($routes['page'][$pg]['method'] ?? '')), "page:{$pg} must be GET");
        assertSame(['administrator', 'admin'], $routes['page'][$pg]['roles'] ?? [], "page:{$pg} roles");
    }

    foreach ([
        'berkas_store',
        'berkas_update',
        'berkas_delete',
        'berkas_tutup',
        'berkas_buka',
        'berkas_assign_doc',
        'berkas_remove_doc',
        'berkas_reorder_items',
        'berkas_renumber',
        'berkas_set_penyusutan',
    ] as $act) {
        assertTrue(isset($routes['action'][$act]), "Route action:{$act} must be registered");
        assertSame('POST', strtoupper((string) ($routes['action'][$act]['method'] ?? '')), "action:{$act} must be POST");
        assertSame(true, $routes['action'][$act]['csrf'] ?? null, "action:{$act} must enforce csrf => true");
        assertSame(['administrator', 'admin'], $routes['action'][$act]['roles'] ?? [], "action:{$act} roles");
    }

    assertTrue(isset($routes['action']['berkas_purge_files']), 'Route action:berkas_purge_files must be registered');
    assertSame('POST', strtoupper((string) ($routes['action']['berkas_purge_files']['method'] ?? '')), 'berkas_purge_files must be POST');
    assertSame(true, $routes['action']['berkas_purge_files']['csrf'] ?? null, 'berkas_purge_files must enforce csrf => true');
    assertSame(['administrator'], $routes['action']['berkas_purge_files']['roles'] ?? [], 'berkas_purge_files MUST be administrator only');

    assertTrue(isset($routes['api']['berkas_search']), 'Route api:berkas_search must be registered');
    assertSame('GET', strtoupper((string) ($routes['api']['berkas_search']['method'] ?? '')), 'api:berkas_search must be GET');
    assertSame(true, $routes['api']['berkas_search']['csrf'] ?? null, 'api:berkas_search must declare csrf => true');
    assertSame(['administrator', 'admin'], $routes['api']['berkas_search']['roles'] ?? [], 'api:berkas_search roles');

    $jsPath = SARSIP_ROOT . '/assets/js/arsip_pemberkasan.js';
    assertTrue(is_file($jsPath), 'assets/js/arsip_pemberkasan.js must exist');
    $js = (string) file_get_contents($jsPath);
    assertTrue(str_contains($js, 'SarsipModals'), 'arsip_pemberkasan.js must expose window.SarsipModals');
    assertTrue(!str_contains($js, 'innerHTML'), 'arsip_pemberkasan.js must NOT use innerHTML');
    assertTrue(str_contains($js, 'data-modal-picker'), 'arsip_pemberkasan.js must set data-modal-picker=off on selects inside modal pickers');
    assertTrue(is_file(SARSIP_ROOT . '/controllers/ArsipBerkasController.php'), 'controllers/ArsipBerkasController.php must exist');
    assertTrue(is_file(SARSIP_ROOT . '/views/arsip/berkas_list.php'), 'views/arsip/berkas_list.php must exist');
    assertTrue(is_file(SARSIP_ROOT . '/views/arsip/berkas_detail.php'), 'views/arsip/berkas_detail.php must exist');
};

$tests['test_phase5_arsip_store_mode1_locks_klas_auto_pdf_uraian_and_berkas'] = static function () use ($cleanupP2): void {
    $ctrlFile = SARSIP_ROOT . '/controllers/ArsipController.php';
    require_once $ctrlFile;
    assertTrue(method_exists('ArsipController', 'persistArchiveFromRequest'), 'ArsipController::persistArchiveFromRequest() must exist');

    $pdo = Database::pdo();
    $penModel = new PenomoranModel($pdo);
    $docModel = new DocumentModel($pdo);
    $berkasModel = new ArsipBerkasModel($pdo);
    $ctrl = new ArsipController();

    $makeMultiPagePdf = static function (string $prefix, int $pages): array {
        $dir = UPLOADS_DIR . '/doc_asli';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create uploads/doc_asli');
        }
        $filename = $prefix . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $absPath = $dir . '/' . $filename;
        $pdf = new \FPDF();
        $pdf->SetFont('Arial', '', 11);
        for ($i = 1; $i <= $pages; $i++) {
            $pdf->AddPage();
            $pdf->Cell(40, 10, "Halaman {$i} {$prefix}");
        }
        $pdf->Output('F', $absPath);
        return ['filename' => $filename, 'path' => $absPath];
    };

    $docIds = [];
    $berkasIds = [];
    $penIds = [];
    $files = [];
    try {
        // 1. Mode 1 creates new berkas, locks kode_klasifikasi from penomoran_surat, auto-counts PDF pages, builds uraian_informasi
        $gen1 = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'KSG.02.01',
            'tanggal' => '2097-04-10',
            'perihal' => 'SPRIN Siaga Uji Mode 1 Baru',
            'tujuan_surat' => 'Tim Rescue Uji',
        ], 1);
        $penIds[] = (int) $gen1['id_penomoran'];
        $pdf1 = $makeMultiPagePdf('P5_M1A', 4);
        $files[] = $pdf1['path'];

        $res1 = $ctrl->persistArchiveFromRequest([
            'mode' => 'internal',
            'id_penomoran' => (string) $gen1['id_penomoran'],
            'kode_klasifikasi' => 'PR.01.01', // Must be ignored/locked to KSG.02.01
            'judul' => 'SPRIN Siaga Uji Mode 1 Baru',
            'tgl_surat' => '2097-04-10',
            'tujuan_surat' => 'Tim Rescue Uji',
            'jumlah_lembar' => '0', // Triggers PdfPageCounter -> 4
            'uraian_informasi' => '', // Triggers auto formatUraianInformasi
            'media_arsip' => 'Tekstual',
            'pemberkasan_mode' => 'baru',
            'judul_berkas_baru' => 'Berkas Uji Mode 1 P5',
            'waktu_retensi' => 'jra',
        ], $pdf1['filename'], 1, $pdo);

        $doc1Id = (int) ($res1['id_doc'] ?? 0);
        $berkas1Id = (int) ($res1['id_berkas'] ?? 0);
        assertTrue($doc1Id > 0 && $berkas1Id > 0, 'Mode 1 must create doc and new berkas');
        $docIds[] = $doc1Id;
        $berkasIds[] = $berkas1Id;

        $doc1 = $docModel->find($doc1Id);
        $berkas1 = $berkasModel->find($berkas1Id);
        assertSame('KSG.02.01', (string) $doc1['kode_klasifikasi'], 'Mode 1 must lock kode_klasifikasi from penomoran_surat');
        assertSame('KSG.02.01', (string) $berkas1['kode_klasifikasi'], 'Auto-created berkas must inherit locked kode_klasifikasi');
        assertSame(4, (int) $doc1['jumlah_lembar'], 'jumlah_lembar=0 must auto-count 4 PDF pages via PdfPageCounter');
        assertSame($berkas1Id, (int) $doc1['id_berkas'], 'Doc 1 must link to new berkas');
        assertSame('Berkas Uji Mode 1 P5', (string) $berkas1['judul_berkas'], 'New berkas title must match input');
        assertTrue(str_contains((string) $doc1['uraian_informasi'], (string) $gen1['nomor_surat']), 'Auto uraian_informasi must include nomor_surat');
        assertTrue(str_contains((string) $doc1['uraian_informasi'], 'Surat Perintah'), 'Auto uraian_informasi must follow Surat Perintah template');

        // 2. Mode 1 joining existing berkas respects manual jumlah_lembar > 0
        $gen2 = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'KSG.02.01',
            'tanggal' => '2097-04-12',
            'perihal' => 'SPRIN Siaga Uji Gabung Berkas',
            'tujuan_surat' => 'Pos SAR Uji',
        ], 1);
        $penIds[] = (int) $gen2['id_penomoran'];
        $pdf2 = $makeMultiPagePdf('P5_M1B', 2);
        $files[] = $pdf2['path'];

        $res2 = $ctrl->persistArchiveFromRequest([
            'mode' => 'internal',
            'id_penomoran' => (string) $gen2['id_penomoran'],
            'judul' => 'SPRIN Siaga Uji Gabung Berkas',
            'tgl_surat' => '2097-04-12',
            'jumlah_lembar' => '9', // Manual > 0 must be respected
            'pemberkasan_mode' => 'gabung',
            'id_berkas_tujuan' => (string) $berkas1Id,
            'waktu_retensi' => 'jra',
        ], $pdf2['filename'], 1, $pdo);

        $doc2Id = (int) ($res2['id_doc'] ?? 0);
        $docIds[] = $doc2Id;
        assertSame($berkas1Id, (int) ($res2['id_berkas'] ?? 0), 'Mode 1 gabung must attach to existing berkas');
        $doc2 = $docModel->find($doc2Id);
        assertSame(9, (int) $doc2['jumlah_lembar'], 'Manual jumlah_lembar=9 must override 2-page PDF count');
        assertSame($berkas1Id, (int) $doc2['id_berkas'], 'Doc 2 id_berkas must point to target berkas');
        assertSame(2, (int) $doc2['no_item_arsip'], 'Second item in berkas must receive no_item_arsip=2');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, $penIds, $files);
    }
};

$tests['test_phase5_arsip_store_mode2_skkaad_rahasia_sets_private'] = static function () use ($cleanupP2): void {
    require_once SARSIP_ROOT . '/controllers/ArsipController.php';

    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $berkasModel = new ArsipBerkasModel($pdo);
    $ctrl = new ArsipController();

    $dir = UPLOADS_DIR . '/doc_asli';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = 'P5_M2_' . bin2hex(random_bytes(6)) . '.pdf';
    $absPath = $dir . '/' . $filename;
    $pdf = new \FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(40, 10, 'Rahasia Page 1');
    $pdf->AddPage();
    $pdf->Cell(40, 10, 'Rahasia Page 2');
    $pdf->Output('F', $absPath);

    $docIds = [];
    $berkasIds = [];
    try {
        $res = $ctrl->persistArchiveFromRequest([
            'mode' => 'masuk',
            'nomor_surat' => 'SR-P5-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-05-05',
            'tgl_terima' => '2097-05-06',
            'asal_surat' => 'BKN Regional Uji',
            'judul' => 'Surat Masuk Rahasia Uji P5',
            'kode_klasifikasi' => 'KP.05',
            'skkaad' => 'Rahasia',
            'visibility' => 'private', // Field visibilitas diabaikan untuk Surat Masuk -> harus public
            'is_vital' => '1',
            'media_arsip' => 'Elektronik',
            'jumlah_lembar' => '',
            'pemberkasan_mode' => 'baru',
            'waktu_retensi' => 'jra',
        ], $filename, 1, $pdo);

        $docId = (int) ($res['id_doc'] ?? 0);
        $berkasId = (int) ($res['id_berkas'] ?? 0);
        assertTrue($docId > 0 && $berkasId > 0, 'Mode 2 must create doc and berkas');
        $docIds[] = $docId;
        $berkasIds[] = $berkasId;

        $doc = $docModel->find($docId);
        $berkas = $berkasModel->find($berkasId);
        assertSame('public', (string) $doc['visibility'], 'Mode 2 Surat Masuk tidak memerlukan visibilitas (dipaksa public)');
        assertSame('Rahasia', (string) $doc['skkaad'], 'doc skkaad must be Rahasia');
        assertSame('Rahasia', (string) $berkas['skkaad'], 'berkas skkaad must escalate to Rahasia');
        assertSame(1, (int) $doc['is_vital'], 'doc is_vital must be 1');
        assertSame(1, (int) $berkas['is_vital'], 'berkas is_vital must escalate to 1');
        assertSame('Elektronik', (string) $doc['media_arsip'], 'media_arsip must persist');
        assertSame(2, (int) $doc['jumlah_lembar'], 'Empty jumlah_lembar must auto-count 2 PDF pages');
        assertTrue(str_contains((string) $doc['uraian_informasi'], 'Surat Masuk dari BKN Regional Uji'), 'Mode 2 auto uraian_informasi');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], [$absPath]);
    }
};

$tests['test_phase5_berkas_controller_lifecycle_search_and_purge_rbac'] = static function () use ($makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Uji Purge P5',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2020-01-01',
            'tgl_tutup_berkas' => '2020-01-10',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 1,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2021-01-01',
            'tgl_akhir_inaktif' => '2022-01-01',
        ], 1);
        $berkasIds[] = $idBerkas;

        $pdf = $makeTempPdf('P5_PURGE');
        $files[] = $pdf['path'];
        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'P5-PRG-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2020-01-05',
            'tgl_terima' => '2020-01-06',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Dokumen Uji Purge P5',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $docId;
        assertTrue($berkasModel->assignDoc($idBerkas, $docId), 'assign doc');
        // Manually force past dates because assignDoc recalculates from 2020-01-05
        $pdo->prepare("UPDATE arsip_berkas SET tgl_akhir_aktif = '2021-01-05', tgl_akhir_inaktif = '2022-01-05', nasib_akhir = 'musnah', status_penyusutan = 'musnah' WHERE id_berkas = ?")->execute([$idBerkas]);

        // api=berkas_search contract: default excludes musnah berkas (include_musnah=false)
        $apiDef = $dispatchP3('admin', 1, ['api' => 'berkas_search', 'q' => 'Berkas Uji Purge P5', 'page' => '1', 'per_page' => '5'], 'GET', [], true, 'application/json');
        assertSame(200, $apiDef['status'], "api=berkas_search default must return 200 (stderr: {$apiDef['stderr']})");
        $jsonDef = json_decode($apiDef['body'], true);
        assertTrue(is_array($jsonDef) && ($jsonDef['ok'] ?? false) === true, 'berkas_search ok:true');
        assertTrue(isset($jsonDef['items'], $jsonDef['total'], $jsonDef['page'], $jsonDef['per_page'], $jsonDef['total_pages']), 'berkas_search pagination keys');
        assertSame(0, count($jsonDef['items']), 'berkas_search default must exclude musnah berkas');

        foreach (['0', 'false'] as $falseVal) {
            $apiFalse = $dispatchP3('admin', 1, ['api' => 'berkas_search', 'q' => 'Berkas Uji Purge P5', 'include_musnah' => $falseVal], 'GET', [], true, 'application/json');
            assertSame(200, $apiFalse['status'], "api=berkas_search include_musnah={$falseVal} must return 200");
            $jsonFalse = json_decode($apiFalse['body'], true);
            assertSame(0, count($jsonFalse['items'] ?? []), "berkas_search include_musnah={$falseVal} must exclude musnah berkas");
        }

        $apiRes = $dispatchP3('admin', 1, ['api' => 'berkas_search', 'q' => 'Berkas Uji Purge P5', 'include_musnah' => '1', 'page' => '1', 'per_page' => '5'], 'GET', [], true, 'application/json');
        assertSame(200, $apiRes['status'], "api=berkas_search include_musnah=1 must return 200 (stderr: {$apiRes['stderr']})");
        $json = json_decode($apiRes['body'], true);
        assertTrue(is_array($json) && ($json['ok'] ?? false) === true, 'berkas_search ok:true with include_musnah=1');
        assertTrue(count($json['items']) >= 1, 'berkas_search include_musnah=1 must find musnah test berkas');
        assertSame(403, $dispatchP3('keuangan', 26, ['api' => 'berkas_search'], 'GET', [], true, 'application/json')['status'], 'keuangan 403 on berkas_search');

        // berkas_purge_files: admin MUST receive HTTP 403 and file must remain intact!
        $rAdmin = $dispatchP3('admin', 1, ['action' => 'berkas_purge_files'], 'POST', [
            'id_berkas' => (string) $idBerkas,
            'return_page' => 'arsip_inaktif',
        ]);
        assertSame(403, $rAdmin['status'], 'Role admin MUST get HTTP 403 on action=berkas_purge_files');
        assertTrue(is_file($pdf['path']), 'PDF file must remain untouched after denied admin purge');

        // berkas_purge_files: administrator MUST succeed (302) and unlink physical PDF while keeping metadata row
        $rSuper = $dispatchP3('administrator', 1, ['action' => 'berkas_purge_files'], 'POST', [
            'id_berkas' => (string) $idBerkas,
            'return_page' => 'arsip_inaktif',
        ]);
        assertSame(302, $rSuper['status'], "Role administrator must succeed (302) on berkas_purge_files, got {$rSuper['status']} (stderr: {$rSuper['stderr']})");
        assertTrue(!is_file($pdf['path']), 'Physical PDF must be deleted after administrator purge');
        $docAfter = $docModel->find($docId);
        assertTrue(is_array($docAfter), 'Metadata row must remain as audit trail after purge');
        assertSame(null, $docAfter['file_path'], 'documents.file_path must become NULL after purge');

        // RBAC check for berkas pages & actions against keuangan/kepegawaian
        foreach (['keuangan', 'kepegawaian'] as $denied) {
            assertSame(403, $dispatchP3($denied, 1, ['page' => 'arsip_berkas'])['status'], "{$denied} 403 on arsip_berkas");
            assertSame(403, $dispatchP3($denied, 1, ['page' => 'arsip_berkas_detail', 'id' => (string) $idBerkas])['status'], "{$denied} 403 on arsip_berkas_detail");
            assertSame(403, $dispatchP3($denied, 1, ['action' => 'berkas_store'], 'POST', [])['status'], "{$denied} 403 on berkas_store");
        }
        assertSame(200, $dispatchP3('admin', 1, ['page' => 'arsip_berkas'])['status'], 'admin 200 on arsip_berkas');
        assertSame(200, $dispatchP3('admin', 1, ['page' => 'arsip_berkas_detail', 'id' => (string) $idBerkas])['status'], 'admin 200 on arsip_berkas_detail');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase5_views_menunggu_tutup_and_inaktif_berkas_lock'] = static function () use ($makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        // 1. Open event-triggered berkas -> aktif.php & edit.php & list.php MUST show "Menunggu tutup berkas", NOT "Permanen"
        $idOpen = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'KS.01.01',
            'judul_berkas' => 'Berkas Open Event View P5',
            'status_berkas' => 'terbuka',
            'tgl_mulai_berkas' => '2097-01-01',
            'id_jra' => null,
            'retensi_aktif_tahun' => 0,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'selama_berlaku',
            'nasib_akhir' => 'permanen',
        ], 1);
        $berkasIds[] = $idOpen;

        $pdf1 = $makeTempPdf('P5_OPEN');
        $files[] = $pdf1['path'];
        $nomorOpen = 'P5-EVT-OPEN-' . bin2hex(random_bytes(3));
        $docOpenId = $docModel->createSuratMasuk([
            'nomor_surat' => $nomorOpen,
            'tgl_surat' => '2097-01-10',
            'tgl_terima' => '2097-01-10',
            'asal_surat' => 'Mitra Event',
            'judul' => 'MoU Terbuka View P5',
            'kode_klasifikasi' => 'KS.01.01',
            'skkaad' => 'Terbatas',
            'file_path' => $pdf1['filename'],
        ], 1);
        $docIds[] = $docOpenId;
        assertTrue($berkasModel->assignDoc($idOpen, $docOpenId), 'assign open doc');

        $aktifRes = $dispatchP3('admin', 1, ['page' => 'arsip_aktif', 'tahun' => '2097']);
        assertSame(200, $aktifRes['status'], "arsip_aktif must return 200 (stderr: {$aktifRes['stderr']})");
        assertTrue(str_contains($aktifRes['body'], $nomorOpen), 'aktif.php must list open event doc');
        assertTrue(str_contains($aktifRes['body'], 'Menunggu tutup berkas'), 'aktif.php must show Menunggu tutup berkas');
        // Extract just the <tr> row for $nomorOpen to guarantee it does NOT display Permanen
        if (preg_match('/<tr\b[^>]*>.*?' . preg_quote($nomorOpen, '/') . '.*?<\/tr>/s', $aktifRes['body'], $m)) {
            assertTrue(!str_contains($m[0], '>Permanen<') && !str_contains($m[0], ' Permanen'), 'aktif.php row for open event berkas must NOT be labeled Permanen');
        } else {
            throw new RuntimeException('Could not locate <tr> row for open event doc in aktif.php');
        }

        $editRes = $dispatchP3('admin', 1, ['page' => 'edit_dokumen', 'id' => (string) $docOpenId, 'from' => 'arsip_aktif']);
        assertSame(200, $editRes['status'], "edit_dokumen must return 200 (stderr: {$editRes['stderr']})");
        assertTrue(str_contains($editRes['body'], 'Menunggu tutup berkas'), 'edit.php must show Menunggu tutup berkas for open event berkas');
        assertTrue(str_contains($editRes['body'], 'Berkas Open Event View P5'), 'edit.php must show parent berkas title');
        assertTrue(!preg_match('/class="[^"]*text-slate-500[^"]*">\s*Permanen\s*</', $editRes['body']), 'edit.php header badge must NOT show Permanen');

        $listRes = $dispatchP3('admin', 1, ['page' => 'surat_arsip', 'tahun' => '2097']);
        assertSame(200, $listRes['status'], 'surat_arsip must return 200');
        assertTrue(str_contains($listRes['body'], 'Menunggu tutup berkas'), 'list.php must show Menunggu tutup berkas');

        // 2. arsip_inaktif: primary table of arsip_berkas with locked Musnah when tgl_akhir_inaktif not passed or nasib !== 'musnah'
        $idInaktifLocked = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'Berkas Inaktif Locked Permanen P5',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2024-01-01',
            'tgl_tutup_berkas' => '2024-01-01',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 5,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'permanen',
            'tgl_akhir_aktif' => '2025-01-01',
            'tgl_akhir_inaktif' => '2030-01-01',
            'status_penyusutan' => 'inaktif',
        ], 1);
        $berkasIds[] = $idInaktifLocked;

        $idMusnahReady = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Siap Musnah P5',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2018-01-01',
            'tgl_tutup_berkas' => '2018-01-01',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2019-01-01',
            'tgl_akhir_inaktif' => '2021-01-01',
            'status_penyusutan' => 'inaktif',
        ], 1);
        $berkasIds[] = $idMusnahReady;

        $inaktifRes = $dispatchP3('admin', 1, ['page' => 'arsip_inaktif', 'tahun' => '2097']);
        assertSame(200, $inaktifRes['status'], "arsip_inaktif must return 200 (stderr: {$inaktifRes['stderr']})");
        assertTrue(str_contains($inaktifRes['body'], 'Berkas Inaktif Locked Permanen P5'), 'inaktif.php must display arsip_berkas primary table');
        assertTrue(str_contains($inaktifRes['body'], 'Berkas Siap Musnah P5'), 'inaktif.php must display ready-to-musnah berkas');
        if (preg_match('/<tr\b[^>]*>.*?Berkas Inaktif Locked Permanen P5.*?<\/tr>/s', $inaktifRes['body'], $mLock)) {
            assertTrue(str_contains($mLock[0], 'disabled') && str_contains($mLock[0], 'Musnah'), 'Musnah button must be disabled/locked for non-musnah or unexpired berkas');
        } else {
            throw new RuntimeException('Could not locate locked berkas row in inaktif.php');
        }
        if (preg_match('/<tr\b[^>]*>.*?Berkas Siap Musnah P5.*?<\/tr>/s', $inaktifRes['body'], $mReady)) {
            assertTrue(str_contains($mReady[0], 'berkas_set_penyusutan') && str_contains($mReady[0], 'value="musnah"'), 'Ready berkas must have enabled berkas_set_penyusutan=musnah form');
        } else {
            throw new RuntimeException('Could not locate ready berkas row in inaktif.php');
        }

        // Check input_arsip renders modal classification picker, JRA card, pemberkasan radios, SKKAAD/Media/Vital/Uraian
        $inputRes = $dispatchP3('admin', 1, ['page' => 'input_arsip', 'mode' => 'masuk']);
        assertSame(200, $inputRes['status'], "input_arsip must return 200 (stderr: {$inputRes['stderr']})");
        assertTrue(str_contains($inputRes['body'], 'arsip_pemberkasan.js'), 'input_arsip must load arsip_pemberkasan.js');
        assertTrue(str_contains($inputRes['body'], 'pemberkasan_mode'), 'input_arsip must render pemberkasan_mode radios');
        assertTrue(str_contains($inputRes['body'], 'uraian_informasi'), 'input_arsip must render uraian_informasi input');
        assertTrue(str_contains($inputRes['body'], 'skkaad'), 'input_arsip must render skkaad input');
        assertTrue(str_contains($inputRes['body'], 'media_arsip'), 'input_arsip must render media_arsip input');
        assertTrue(str_contains($inputRes['body'], 'is_vital'), 'input_arsip must render is_vital checkbox');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase5_review_critical1_manual_override_and_no_jra_fallback'] = static function () use ($makeTempPdf, $cleanupP2): void {
    require_once SARSIP_ROOT . '/controllers/ArsipController.php';
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $berkasModel = new ArsipBerkasModel($pdo);
    $ctrl = new ArsipController();

    $docIds = [];
    $berkasIds = [];
    $files = [];
    try {
        // 1. Manual override: Permanen on pemberkasan_mode='baru' (even with matching JRA code ADM.01.02)
        $pdf1 = $makeTempPdf('P5_OV_PERM');
        $files[] = $pdf1['path'];
        $r1 = $ctrl->persistArchiveFromRequest([
            'mode' => 'masuk',
            'nomor_surat' => 'P5-OV-PERM-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-02-01',
            'tgl_terima' => '2097-02-02',
            'asal_surat' => 'Instansi Uji',
            'judul' => 'Uji Override Permanen',
            'kode_klasifikasi' => 'ADM.01.02',
            'waktu_retensi' => 'Permanen',
            'pemberkasan_mode' => 'baru',
        ], $pdf1['filename'], 1, $pdo);
        $docIds[] = (int) $r1['id_doc'];
        $berkasIds[] = (int) $r1['id_berkas'];
        $d1 = $docModel->find((int) $r1['id_doc']);
        $b1 = $berkasModel->find((int) $r1['id_berkas']);
        assertSame(null, $b1['tgl_akhir_aktif'], 'Manual Permanen berkas tgl_akhir_aktif must stay NULL');
        assertSame(null, $b1['tgl_akhir_inaktif'], 'Manual Permanen berkas tgl_akhir_inaktif must stay NULL');
        assertSame('permanen', (string) $b1['nasib_akhir'], 'Manual Permanen berkas nasib_akhir must be permanen');
        assertSame(null, $d1['tgl_retensi'], 'Manual Permanen doc tgl_retensi must stay NULL');
        assertSame('permanen', (string) $d1['nasib_akhir'], 'Manual Permanen doc nasib_akhir must be permanen');

        // 2. Manual override: 10 Tahun on pemberkasan_mode='baru'
        $pdf2 = $makeTempPdf('P5_OV_10Y');
        $files[] = $pdf2['path'];
        $r2 = $ctrl->persistArchiveFromRequest([
            'mode' => 'masuk',
            'nomor_surat' => 'P5-OV-10Y-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-03-10',
            'tgl_terima' => '2097-03-11',
            'asal_surat' => 'Instansi Uji',
            'judul' => 'Uji Override 10 Tahun',
            'kode_klasifikasi' => 'KS.01.01',
            'waktu_retensi' => '10 Tahun',
            'pemberkasan_mode' => 'baru',
        ], $pdf2['filename'], 1, $pdo);
        $docIds[] = (int) $r2['id_doc'];
        $berkasIds[] = (int) $r2['id_berkas'];
        $d2 = $docModel->find((int) $r2['id_doc']);
        $b2 = $berkasModel->find((int) $r2['id_berkas']);
        assertSame('2107-03-10', (string) $b2['tgl_akhir_aktif'], 'Manual 10 Tahun berkas tgl_akhir_aktif must be 2107-03-10');
        assertSame(10, (int) $b2['retensi_aktif_tahun'], 'Manual 10 Tahun berkas retensi_aktif_tahun must be 10');
        assertSame('sejak_diciptakan', (string) $b2['retensi_aktif_pemicu'], 'Manual 10 Tahun must override event trigger to sejak_diciptakan');
        assertSame('2107-03-10', (string) $d2['tgl_retensi'], 'Manual 10 Tahun doc tgl_retensi must be 2107-03-10');

        // 3. Manual custom date override
        $pdf3 = $makeTempPdf('P5_OV_CUST');
        $files[] = $pdf3['path'];
        $r3 = $ctrl->persistArchiveFromRequest([
            'mode' => 'masuk',
            'nomor_surat' => 'P5-OV-CUST-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-04-01',
            'tgl_terima' => '2097-04-01',
            'asal_surat' => 'Instansi Uji',
            'judul' => 'Uji Override Custom Date',
            'kode_klasifikasi' => 'ADM.01.02',
            'waktu_retensi' => 'custom',
            'tgl_retensi_custom' => '2099-09-15',
            'pemberkasan_mode' => 'baru',
        ], $pdf3['filename'], 1, $pdo);
        $docIds[] = (int) $r3['id_doc'];
        $berkasIds[] = (int) $r3['id_berkas'];
        $d3 = $docModel->find((int) $r3['id_doc']);
        $b3 = $berkasModel->find((int) $r3['id_berkas']);
        assertSame('2099-09-15', (string) $b3['tgl_akhir_aktif'], 'Manual custom berkas tgl_akhir_aktif must be 2099-09-15');
        assertSame('2099-09-15', (string) $d3['tgl_retensi'], 'Manual custom doc tgl_retensi must be 2099-09-15');

        // 4. No-JRA code with waktu_retensi='jra' keeps 5-year fallback (not clobbered to 1 year)
        $pdf4 = $makeTempPdf('P5_NOJRA_5Y');
        $files[] = $pdf4['path'];
        $r4 = $ctrl->persistArchiveFromRequest([
            'mode' => 'masuk',
            'nomor_surat' => 'P5-NOJRA-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-06-20',
            'tgl_terima' => '2097-06-20',
            'asal_surat' => 'Instansi Uji',
            'judul' => 'Uji No JRA 5 Tahun Fallback',
            'kode_klasifikasi' => 'ZZ.99.99',
            'waktu_retensi' => 'jra',
            'pemberkasan_mode' => 'baru',
        ], $pdf4['filename'], 1, $pdo);
        $docIds[] = (int) $r4['id_doc'];
        $berkasIds[] = (int) $r4['id_berkas'];
        $d4 = $docModel->find((int) $r4['id_doc']);
        $b4 = $berkasModel->find((int) $r4['id_berkas']);
        assertSame(5, (int) $b4['retensi_aktif_tahun'], 'No-JRA fallback berkas retensi_aktif_tahun must be 5');
        assertSame('2102-06-20', (string) $b4['tgl_akhir_aktif'], 'No-JRA fallback berkas tgl_akhir_aktif must be +5 years');
        assertSame('2102-06-20', (string) $d4['tgl_retensi'], 'No-JRA fallback doc tgl_retensi must be +5 years');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase5_review_important1_arsip_delete_blocks_filed_docs_and_bulk'] = static function () use ($makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        $idBerkas = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Uji Guard Delete P5',
            'id_jra' => null,
        ], 1);
        $berkasIds[] = $idBerkas;

        $pdfFiled = $makeTempPdf('P5_DEL_FILED');
        $pdfLoose = $makeTempPdf('P5_DEL_LOOSE');
        $files = [$pdfFiled['path'], $pdfLoose['path']];

        $nomorFiled = 'P5-FILED-' . bin2hex(random_bytes(3));
        $docFiledId = $docModel->createSuratMasuk([
            'nomor_surat' => $nomorFiled,
            'tgl_surat' => '2097-07-01',
            'tgl_terima' => '2097-07-01',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Doc Filed Protected P5',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdfFiled['filename'],
        ], 1);
        $docIds[] = $docFiledId;
        assertTrue($berkasModel->assignDoc($idBerkas, $docFiledId), 'assign filed doc');

        $docLooseId = $docModel->createSuratMasuk([
            'nomor_surat' => 'P5-LOOSE-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-07-02',
            'tgl_terima' => '2097-07-02',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Doc Loose Deletable P5',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdfLoose['filename'],
        ], 1);
        $docIds[] = $docLooseId;

        // Single delete on filed doc MUST NOT delete row or PDF
        $rSingle = $dispatchP3('admin', 1, ['action' => 'arsip_delete'], 'POST', [
            'id_doc' => (string) $docFiledId,
            'return_page' => 'data_dokumen',
        ]);
        assertSame(302, $rSingle['status'], 'arsip_delete redirects 302 with warning flash');
        assertTrue($docModel->find($docFiledId) !== null, 'Filed doc row must remain intact after arsip_delete');
        assertTrue(is_file($pdfFiled['path']), 'Filed doc PDF must remain intact after arsip_delete');

        // Bulk delete with [filed, loose] deletes ONLY loose
        $rBulk = $dispatchP3('admin', 1, ['action' => 'arsip_bulk_delete'], 'POST', [
            'pilih' => [(string) $docFiledId, (string) $docLooseId],
            'return_page' => 'data_dokumen',
        ]);
        assertSame(302, $rBulk['status'], 'arsip_bulk_delete redirects 302');
        assertTrue($docModel->find($docFiledId) !== null, 'Filed doc must survive arsip_bulk_delete');
        assertTrue(is_file($pdfFiled['path']), 'Filed doc PDF must survive arsip_bulk_delete');
        assertSame(null, $docModel->find($docLooseId), 'Unfiled loose doc must be deleted by arsip_bulk_delete');
        assertTrue(!is_file($pdfLoose['path']), 'Unfiled loose doc PDF must be deleted by arsip_bulk_delete');

        // list.php disables direct Hapus button for filed doc row
        $listRes = $dispatchP3('admin', 1, ['page' => 'surat_arsip', 'tahun' => '2097']);
        assertSame(200, $listRes['status'], 'surat_arsip must return 200');
        if (preg_match('/<tr\b[^>]*>.*?' . preg_quote($nomorFiled, '/') . '.*?<\/tr>/s', $listRes['body'], $m)) {
            assertTrue(str_contains($m[0], 'disabled') && !str_contains($m[0], 'arsip_delete'), 'Filed row in list.php must disable Hapus and omit arsip_delete form');
        } else {
            throw new RuntimeException('Could not locate filed doc row in list.php');
        }
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase5_review_important2_atomic_save_rollback'] = static function () use ($makeTempPdf, $cleanupP2): void {
    require_once SARSIP_ROOT . '/controllers/ArsipController.php';
    $pdo = Database::pdo();
    $penModel = new PenomoranModel($pdo);
    $ctrl = new ArsipController();

    $triggerName = 'trg_p5_test_atomic_fail';
    $penIds = [];
    $files = [];
    $nomorCheck = '';
    try {
        $pdo->exec("DROP TRIGGER IF EXISTS {$triggerName}");
        $pdo->exec(
            "CREATE TRIGGER {$triggerName} BEFORE INSERT ON arsip_berkas
             FOR EACH ROW
             BEGIN
                 IF NEW.judul_berkas = '__FORCE_TX_FAIL_P5__' THEN
                     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated berkas insert failure';
                 END IF;
             END"
        );

        $gen = $penModel->generate([
            'kategori' => 'Surat Perintah',
            'kode_klasifikasi' => 'KSG.02.01',
            'tanggal' => '2097-08-01',
            'perihal' => 'Uji Atomic Rollback P5',
            'tujuan_surat' => 'Tim Uji',
        ], 1);
        $penIds[] = (int) $gen['id_penomoran'];
        $nomorCheck = (string) $gen['nomor_surat'];

        $pdf = $makeTempPdf('P5_ATOMIC');
        $files[] = $pdf['path'];

        $threw = false;
        try {
            $ctrl->persistArchiveFromRequest([
                'mode' => 'internal',
                'id_penomoran' => (string) $gen['id_penomoran'],
                'judul' => 'Uji Atomic Rollback P5',
                'tgl_surat' => '2097-08-01',
                'pemberkasan_mode' => 'baru',
                'judul_berkas_baru' => '__FORCE_TX_FAIL_P5__',
                'waktu_retensi' => 'jra',
            ], $pdf['filename'], 1, $pdo);
        } catch (Throwable) {
            $threw = true;
        }
        assertTrue($threw, 'persistArchiveFromRequest must propagate berkas insert failure');

        $docCnt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE nomor_surat = ?');
        $docCnt->execute([$nomorCheck]);
        assertSame(0, (int) $docCnt->fetchColumn(), 'Rolled-back save must leave 0 documents rows');
        $penAfter = $penModel->find((int) $gen['id_penomoran']);
        assertSame('belum', (string) ($penAfter['status_terpakai'] ?? ''), 'Rolled-back save must keep penomoran_surat status_terpakai=belum');
    } finally {
        $pdo->exec("DROP TRIGGER IF EXISTS {$triggerName}");
        if ($nomorCheck !== '') {
            $pdo->prepare('DELETE FROM documents WHERE nomor_surat = ?')->execute([$nomorCheck]);
        }
        $cleanupP2($pdo, [], [], $penIds, $files);
    }
};

$tests['test_phase5_review_important3_4_5_musnah_guards_and_form_js'] = static function () use ($makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    try {
        $idMusnah = $berkasModel->create([
            'tahun_berkas' => 2097,
            'kode_klasifikasi' => 'ADM.01.02',
            'judul_berkas' => 'Berkas Final Musnah Guards P5',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2018-01-01',
            'tgl_tutup_berkas' => '2018-01-01',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 1,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2019-01-01',
            'tgl_akhir_inaktif' => '2020-01-01',
        ], 1);
        $berkasIds[] = $idMusnah;
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'musnah' WHERE id_berkas = ?")->execute([$idMusnah]);

        $pdf = $makeTempPdf('P5_M_GUARD');
        $files[] = $pdf['path'];
        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'P5-MG-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2097-09-01',
            'tgl_terima' => '2097-09-01',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Doc Blocked From Musnah',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $docId;

        // Important #3: assignDoc into musnah berkas rejected
        $threwAssign = false;
        try {
            $berkasModel->assignDoc($idMusnah, $docId);
        } catch (InvalidArgumentException) {
            $threwAssign = true;
        }
        assertTrue($threwAssign, 'assignDoc must reject musnah target berkas');

        // Important #5: bukaBerkas & protected update fields rejected on musnah berkas
        $threwBuka = false;
        try {
            $berkasModel->bukaBerkas($idMusnah);
        } catch (InvalidArgumentException) {
            $threwBuka = true;
        }
        assertTrue($threwBuka, 'bukaBerkas must reject musnah berkas');

        foreach ([
            ['kode_klasifikasi' => 'KU.01'],
            ['nasib_akhir' => 'permanen'],
            ['tgl_akhir_inaktif' => '2099-01-01'],
        ] as $badUpdate) {
            $threwUpd = false;
            try {
                $berkasModel->update($idMusnah, $badUpdate);
            } catch (InvalidArgumentException) {
                $threwUpd = true;
            }
            assertTrue($threwUpd, 'update() must reject ' . json_encode($badUpdate) . ' on musnah berkas');
        }

        // berkas_detail.php hides/disables Edit Metadata & Buka Kembali on musnah berkas
        $detailRes = $dispatchP3('admin', 1, ['page' => 'arsip_berkas_detail', 'id' => (string) $idMusnah]);
        assertSame(200, $detailRes['status'], 'berkas_detail for musnah must return 200');
        assertTrue(!str_contains($detailRes['body'], 'action=berkas_buka'), 'berkas_detail musnah must NOT expose active berkas_buka form');
        assertTrue(preg_match('/<button\b[^>]*data-open-berkas-edit\b/i', $detailRes['body']) === 0, 'berkas_detail musnah must disable/hide Edit Metadata button trigger');
        assertTrue(str_contains($detailRes['body'], 'edit-berkas-jra-wrap') && str_contains($detailRes['body'], 'fetchJraRecommendation'), 'berkas_detail must wire dynamic JRA dropdown refresh');

        // Important #4: skkaadDirty flags present in input_arsip.php & berkas_list.php
        $inputSrc = (string) file_get_contents(SARSIP_ROOT . '/views/arsip/input_arsip.php');
        assertTrue(str_contains($inputSrc, 'skkaadDirty') && str_contains($inputSrc, 'refreshJra(false)'), 'input_arsip.php must preserve manual SKKAAD across tgl_surat changes');
        $berkasListSrc = (string) file_get_contents(SARSIP_ROOT . '/views/arsip/berkas_list.php');
        assertTrue(str_contains($berkasListSrc, 'skkaadDirty') && str_contains($berkasListSrc, 'refreshJra(false)'), 'berkas_list.php must preserve manual SKKAAD across tgl_mulai changes');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

// =========================================================================
// Phase 6: Pemindahan Arsip Inaktif & Word-Canvas SMEAC Berita Acara
// =========================================================================

$cleanupP6 = static function (PDO $pdo, array $baIds, array $docIds, array $berkasIds, array $files = [], array $draftBaIds = []): void {
    $draftBaIds = array_values(array_unique(array_filter(array_map('intval', $draftBaIds), static fn (int $id): bool => $id > 0)));
    if ($draftBaIds !== []) {
        $inD = implode(',', array_fill(0, count($draftBaIds), '?'));
        $params = array_merge(['arsip_ba_pemindahan'], $draftBaIds);
        $pdo->prepare("DELETE FROM document_canvas_drafts WHERE doc_type = ? AND ref_id IN ({$inD})")->execute($params);
    }

    $berkasIds = array_values(array_unique(array_filter(array_map('intval', $berkasIds), static fn (int $id): bool => $id > 0 && $id !== 1)));
    if ($berkasIds !== []) {
        $inB = implode(',', array_fill(0, count($berkasIds), '?'));
        $pdo->prepare("UPDATE arsip_berkas SET id_pemindahan = NULL WHERE id_berkas IN ({$inB})")->execute($berkasIds);
    }

    $baIds = array_values(array_unique(array_filter(array_map('intval', $baIds), static fn (int $id): bool => $id > 0)));
    if ($baIds !== []) {
        $inP = implode(',', array_fill(0, count($baIds), '?'));
        $pdo->prepare("DELETE FROM arsip_pemindahan_detail WHERE id_pemindahan IN ({$inP})")->execute($baIds);
        $pdo->prepare("DELETE FROM arsip_pemindahan WHERE id_pemindahan IN ({$inP})")->execute($baIds);
    }

    $docIds = array_values(array_unique(array_filter(array_map('intval', $docIds), static fn (int $id): bool => $id > 0 && $id !== 709)));
    if ($docIds !== []) {
        $inDoc = implode(',', array_fill(0, count($docIds), '?'));
        $pdo->prepare("DELETE FROM documents WHERE id_doc IN ({$inDoc})")->execute($docIds);
    }

    if ($berkasIds !== []) {
        $inB = implode(',', array_fill(0, count($berkasIds), '?'));
        $pdo->prepare("DELETE FROM arsip_berkas WHERE id_berkas IN ({$inB})")->execute($berkasIds);
    }

    foreach ($files as $f) {
        if ($f !== '' && is_file($f)) {
            @unlink($f);
        }
    }
};

$tests['test_phase6_pemindahan_eligibility_and_single_active_ba'] = static function () use ($cleanupP6): void {
    assertTrue(class_exists('ArsipPemindahanModel'), 'ArsipPemindahanModel class must exist');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $pm = new ArsipPemindahanModel($pdo);

    $berkasIds = [];
    $baIds = [];
    try {
        $makeBerkas = static function (string $title, string $status, string $kode = 'PR.01.02') use ($berkasModel, $pdo, &$berkasIds): int {
            $id = $berkasModel->create([
                'tahun_berkas' => 2096,
                'kode_klasifikasi' => $kode,
                'judul_berkas' => $title,
                'status_berkas' => 'tertutup',
                'tgl_mulai_berkas' => '2020-01-01',
                'tgl_tutup_berkas' => '2020-06-01',
                'id_jra' => null,
                'retensi_aktif_tahun' => 1,
                'retensi_inaktif_tahun' => 2,
                'retensi_aktif_pemicu' => 'sejak_diciptakan',
                'nasib_akhir' => 'musnah',
                'tgl_akhir_aktif' => '2021-06-01',
                'tgl_akhir_inaktif' => '2023-06-01',
            ], 1);
            $berkasIds[] = $id;
            $pdo->prepare('UPDATE arsip_berkas SET status_penyusutan = ? WHERE id_berkas = ?')->execute([$status, $id]);
            return $id;
        };

        $bAktif = $makeBerkas('P6 Aktif', 'aktif');
        $bInaktif1 = $makeBerkas('P6 Inaktif 1', 'inaktif');
        $bInaktif2 = $makeBerkas('P6 Inaktif 2', 'inaktif');
        $bUsulPindah = $makeBerkas('P6 Usul Pindah', 'usul_pindah');
        $bMusnah = $makeBerkas('P6 Musnah', 'musnah');

        $eligibleIds = array_map(static fn (array $r): int => (int) $r['id_berkas'], $pm->listEligibleBerkas());
        assertTrue(in_array($bInaktif1, $eligibleIds, true), 'inaktif berkas 1 must be eligible');
        assertTrue(in_array($bInaktif2, $eligibleIds, true), 'inaktif berkas 2 must be eligible');
        assertTrue(in_array($bUsulPindah, $eligibleIds, true), 'usul_pindah berkas must be eligible');
        assertTrue(!in_array($bAktif, $eligibleIds, true), 'aktif berkas must NOT be eligible');
        assertTrue(!in_array($bMusnah, $eligibleIds, true), 'musnah berkas must NOT be eligible');

        $baseData = [
            'nomor_ba' => 'BA-P6-ELIG/' . bin2hex(random_bytes(3)),
            'tgl_pemindahan' => '2026-12-29',
            'tahun_pelaporan' => 2026,
            'pihak_pertama_nama' => 'Budi Menyerahkan',
            'pihak_pertama_nip' => '198001012005011001',
            'pihak_pertama_pangkat' => 'Penata (III/c)',
            'pihak_pertama_jabatan' => 'Kepala Subbagian Umum',
            'pihak_kedua_nama' => 'Siti Menerima',
            'pihak_kedua_nip' => '198502022010012002',
            'pihak_kedua_pangkat' => 'Penata Muda Tk.I (III/b)',
            'pihak_kedua_jabatan' => 'Arsiparis Ahli Pertama Unit Kearsipan',
            'lokasi_tujuan' => 'Unit Kearsipan Pusat Basarnas',
        ];

        // Reject aktif berkas
        $threwAktif = false;
        try {
            $pm->create($baseData, [$bAktif], 1);
        } catch (InvalidArgumentException) {
            $threwAktif = true;
        }
        assertTrue($threwAktif, 'create() must reject aktif berkas');

        // Reject musnah berkas
        $threwMusnah = false;
        try {
            $pm->create($baseData, [$bMusnah], 1);
        } catch (InvalidArgumentException) {
            $threwMusnah = true;
        }
        assertTrue($threwMusnah, 'create() must reject musnah berkas');

        // Create BA1 with inaktif1 + usul_pindah
        $ba1 = $pm->create($baseData, [$bInaktif1, $bUsulPindah], 1);
        $baIds[] = $ba1;

        $f1 = $berkasModel->find($bInaktif1);
        $fUp = $berkasModel->find($bUsulPindah);
        assertSame($ba1, (int) $f1['id_pemindahan'], 'bInaktif1 must link to BA1');
        assertSame('usul_pindah', (string) $f1['status_penyusutan'], 'bInaktif1 must transition to usul_pindah');
        assertSame($ba1, (int) $fUp['id_pemindahan'], 'bUsulPindah must link to BA1');

        // Already linked berkas excluded from general eligible list, included when excluding BA1
        $eligAfter = array_map(static fn (array $r): int => (int) $r['id_berkas'], $pm->listEligibleBerkas());
        assertTrue(!in_array($bInaktif1, $eligAfter, true), 'Linked berkas must not appear in eligible list for new BA');
        assertTrue(in_array($bInaktif2, $eligAfter, true), 'Unlinked inaktif2 must remain eligible');
        $eligForBa1 = array_map(static fn (array $r): int => (int) $r['id_berkas'], $pm->listEligibleBerkas($ba1));
        assertTrue(in_array($bInaktif1, $eligForBa1, true), 'Linked berkas must appear in eligible list for its own BA');

        // Reject assigning bInaktif1 into a second active BA simultaneously
        $threwDup = false;
        try {
            $baDup = $pm->create(array_merge($baseData, ['nomor_ba' => 'BA-P6-DUP/' . bin2hex(random_bytes(3))]), [$bInaktif1, $bInaktif2], 1);
            $baIds[] = $baDup;
        } catch (InvalidArgumentException) {
            $threwDup = true;
        }
        assertTrue($threwDup, 'A berkas cannot be in 2 active BAs simultaneously');
        assertSame($ba1, (int) $berkasModel->find($bInaktif1)['id_pemindahan'], 'bInaktif1 must remain linked to BA1 after rejected BA2');
        assertSame(null, $berkasModel->find($bInaktif2)['id_pemindahan'], 'bInaktif2 must remain unlinked after rolled-back BA2');
    } finally {
        $cleanupP6($pdo, $baIds, [], $berkasIds);
    }
};

$tests['test_phase6_pemindahan_draft_edit_delete_and_sahkan_lock'] = static function () use ($makeTempPdf, $cleanupP6, $dispatchP3): void {
    assertTrue(class_exists('ArsipPemindahanModel'), 'ArsipPemindahanModel class must exist');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $pm = new ArsipPemindahanModel($pdo);
    $canvasModel = new DocumentCanvasModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $baIds = [];
    $files = [];
    try {
        $makeInaktif = static function (string $title, int $tahun, string $kode = 'ADM.01.01') use ($berkasModel, $pdo, &$berkasIds): int {
            $id = $berkasModel->create([
                'tahun_berkas' => $tahun,
                'kode_klasifikasi' => $kode,
                'judul_berkas' => $title,
                'status_berkas' => 'tertutup',
                'tgl_mulai_berkas' => $tahun . '-01-01',
                'tgl_tutup_berkas' => $tahun . '-12-01',
                'id_jra' => null,
                'retensi_aktif_tahun' => 1,
                'retensi_inaktif_tahun' => 2,
                'retensi_aktif_pemicu' => 'sejak_diciptakan',
                'nasib_akhir' => 'musnah',
                'tgl_akhir_aktif' => ($tahun + 1) . '-12-01',
                'tgl_akhir_inaktif' => ($tahun + 3) . '-12-01',
            ], 1);
            $berkasIds[] = $id;
            $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'inaktif' WHERE id_berkas = ?")->execute([$id]);
            return $id;
        };

        $b1 = $makeInaktif('P6 Draft B1', 2022, 'PR.01.02');
        $b2 = $makeInaktif('P6 Draft B2', 2024, 'KU.01.01');

        $pdf = $makeTempPdf('P6_LC');
        $files[] = $pdf['path'];
        $docId = $docModel->createSuratMasuk([
            'nomor_surat' => 'P6-LC-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2022-05-10',
            'tgl_terima' => '2022-05-11',
            'asal_surat' => 'Unit Uji P6',
            'judul' => 'Arsip Uji Pemindahan',
            'kode_klasifikasi' => 'PR.01.02',
            'jumlah_lembar' => 4,
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $docId;
        $berkasModel->assignDoc($b1, $docId);
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'inaktif' WHERE id_berkas = ?")->execute([$b1]);

        $data = [
            'nomor_ba' => 'BA-P6-DRAFT/' . bin2hex(random_bytes(3)),
            'tgl_pemindahan' => '2026-12-29',
            'tahun_pelaporan' => 2026,
            'pihak_pertama_nama' => 'Pihak 1 Awal',
            'pihak_pertama_jabatan' => 'Kasubbag Umum',
            'pihak_kedua_nama' => 'Pihak 2 Awal',
            'pihak_kedua_jabatan' => 'Pengelola Unit Kearsipan',
        ];

        $baDraft = $pm->create($data, [$b1], 1);
        $baIds[] = $baDraft;

        // Update draft to include b1 and b2
        $dataUpd = array_merge($data, [
            'nomor_ba' => 'BA-P6-UPD/' . bin2hex(random_bytes(3)),
            'pihak_kedua_nama' => 'Pihak 2 Diperbarui',
        ]);
        assertTrue($pm->update($baDraft, $dataUpd, [$b1, $b2]), 'update() on draft must succeed');
        $loaded = $pm->findWithBerkas($baDraft);
        assertSame('Pihak 2 Diperbarui', (string) $loaded['pihak_kedua_nama'], 'updated nama must persist');
        assertSame(2, count($loaded['berkas']), 'BA must contain 2 berkas');
        assertSame(1, (int) $loaded['total_item'], 'BA summary total_item');
        assertSame(4, (int) $loaded['total_lembar'], 'BA summary total_lembar');
        assertSame('2022–2024', (string) $loaded['kurun_waktu_label'], 'BA summary kurun_waktu_label');

        // Remove b2 from draft -> b2 reverts to inaktif + null id_pemindahan
        assertTrue($pm->update($baDraft, $dataUpd, [$b1]), 'update() removing b2 must succeed');
        $b2After = $berkasModel->find($b2);
        assertSame('inaktif', (string) $b2After['status_penyusutan'], 'removed berkas must revert to inaktif');
        assertSame(null, $b2After['id_pemindahan'], 'removed berkas must clear id_pemindahan');

        // Save a canvas draft on draft BA, then delete draft BA -> canvas draft must be cleaned up (Finding #2)
        $canvasModel->save('arsip_ba_pemindahan', $baDraft, 0, [
            'paragraf_penutup' => 'Draft sementara sebelum hapus',
        ], ['global' => []], 'hash_draft_del', 0, 1);
        assertTrue($canvasModel->find('arsip_ba_pemindahan', $baDraft, 0) !== null, 'Canvas draft must exist before BA delete');

        // Delete draft -> b1 reverts to inaktif + null id_pemindahan + canvas draft deleted
        assertTrue($pm->delete($baDraft), 'delete() on draft must return true');
        assertSame(null, $pm->find($baDraft), 'deleted draft must not exist');
        assertSame(null, $canvasModel->find('arsip_ba_pemindahan', $baDraft, 0), 'Canvas draft must be deleted atomically with draft BA');
        $b1AfterDel = $berkasModel->find($b1);
        assertSame('inaktif', (string) $b1AfterDel['status_penyusutan'], 'berkas of deleted draft must revert to inaktif');
        assertSame(null, $b1AfterDel['id_pemindahan'], 'berkas of deleted draft must clear id_pemindahan');

        // Empty BA cannot be disahkan
        $baEmpty = $pm->create(array_merge($data, ['nomor_ba' => 'BA-P6-EMPTY/' . bin2hex(random_bytes(3))]), [], 1);
        $baIds[] = $baEmpty;
        $threwEmpty = false;
        try {
            $pm->sahkan($baEmpty);
        } catch (InvalidArgumentException) {
            $threwEmpty = true;
        }
        assertTrue($threwEmpty, 'sahkan() must reject BA with 0 berkas');

        // Create BA, save initial canvas draft, then sahkan -> locked from update/delete/re-sahkan AND canvas API (Finding #1)
        $baFinal = $pm->create(array_merge($data, ['nomor_ba' => 'BA-P6-FINAL/' . bin2hex(random_bytes(3))]), [$b1, $b2], 1);
        $baIds[] = $baFinal;
        $canvasModel->save('arsip_ba_pemindahan', $baFinal, 0, [
            'paragraf_penutup' => 'Draft final sebelum disahkan',
        ], ['global' => []], 'hash_final_locked', 0, 1);

        assertTrue($pm->sahkan($baFinal), 'sahkan() must return true');

        $finalRow = $pm->find($baFinal);
        assertSame('disahkan', (string) $finalRow['status'], 'BA status must be disahkan');
        assertSame('dipindahkan', (string) $berkasModel->find($b1)['status_penyusutan'], 'b1 must be dipindahkan');
        assertSame('dipindahkan', (string) $berkasModel->find($b2)['status_penyusutan'], 'b2 must be dipindahkan');

        $saveLockedRes = $dispatchP3('admin', 1, ['api' => 'canvas_save'], 'POST', [
            'doc_type' => 'arsip_ba_pemindahan',
            'ref_id' => (string) $baFinal,
            'sub_id' => '0',
            'rev' => '1',
            'source_hash' => 'hash_final_locked',
            'overrides' => json_encode(['paragraf_penutup' => 'MUTASI_ILEGAL_DISAHKAN']),
            'styles' => json_encode(['global' => []]),
        ]);
        assertTrue(in_array($saveLockedRes['status'], [403, 409], true), 'canvas_save on disahkan BA must return 403/409, got: ' . $saveLockedRes['status']);
        $draftAfterSave = $canvasModel->find('arsip_ba_pemindahan', $baFinal, 0);
        assertSame(1, (int) $draftAfterSave['rev'], 'rev must stay 1 after rejected canvas_save on disahkan BA');
        assertSame('Draft final sebelum disahkan', $draftAfterSave['overrides']['paragraf_penutup'] ?? null, 'overrides must remain unchanged after rejected canvas_save');

        $resetLockedRes = $dispatchP3('admin', 1, ['api' => 'canvas_reset'], 'POST', [
            'doc_type' => 'arsip_ba_pemindahan',
            'ref_id' => (string) $baFinal,
            'sub_id' => '0',
        ]);
        assertTrue(in_array($resetLockedRes['status'], [403, 409], true), 'canvas_reset on disahkan BA must return 403/409, got: ' . $resetLockedRes['status']);
        $draftAfterReset = $canvasModel->find('arsip_ba_pemindahan', $baFinal, 0);
        assertTrue($draftAfterReset !== null && (int) $draftAfterReset['rev'] === 1, 'canvas draft must remain intact after rejected canvas_reset on disahkan BA');

        $threwUpdLocked = false;
        try {
            $pm->update($baFinal, $dataUpd, [$b1]);
        } catch (InvalidArgumentException) {
            $threwUpdLocked = true;
        }
        assertTrue($threwUpdLocked, 'update() on disahkan BA must throw InvalidArgumentException');

        $threwDelLocked = false;
        try {
            $pm->delete($baFinal);
        } catch (InvalidArgumentException) {
            $threwDelLocked = true;
        }
        assertTrue($threwDelLocked, 'delete() on disahkan BA must throw InvalidArgumentException');

        $threwResahkan = false;
        try {
            $pm->sahkan($baFinal);
        } catch (InvalidArgumentException) {
            $threwResahkan = true;
        }
        assertTrue($threwResahkan, 'sahkan() on already disahkan BA must throw InvalidArgumentException');
    } finally {
        $cleanupP6($pdo, $baIds, $docIds, $berkasIds, $files, $baIds);
    }
};

$tests['test_phase6_ba_canvas_resolve_and_word_export_docx'] = static function () use ($makeTempPdf, $cleanupP6): void {
    assertTrue(class_exists('ArsipPemindahanModel'), 'ArsipPemindahanModel class must exist');
    assertTrue(class_exists('ArsipBaCanvasBuilder'), 'ArsipBaCanvasBuilder class must exist');
    assertTrue(class_exists('ArsipBaWordBuilder'), 'ArsipBaWordBuilder class must exist');
    assertTrue(in_array('arsip_ba_pemindahan', DocumentCanvasService::KNOWN_DOC_TYPES, true), 'arsip_ba_pemindahan must be in KNOWN_DOC_TYPES');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $pm = new ArsipPemindahanModel($pdo);
    $canvasModel = new DocumentCanvasModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $baIds = [];
    $files = [];
    $tmpDocx = sys_get_temp_dir() . '/esar_p6_ba_' . bin2hex(random_bytes(5)) . '.docx';
    $files[] = $tmpDocx;
    try {
        $b1 = $berkasModel->create([
            'tahun_berkas' => 2023,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'Berkas Perencanaan P6 2023',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2023-01-01',
            'tgl_tutup_berkas' => '2023-12-31',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2024-12-31',
            'tgl_akhir_inaktif' => '2026-12-31',
        ], 1);
        $b2 = $berkasModel->create([
            'tahun_berkas' => 2025,
            'kode_klasifikasi' => 'KU.01.01',
            'judul_berkas' => 'Berkas Keuangan P6 2025',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2025-01-01',
            'tgl_tutup_berkas' => '2025-12-31',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2026-12-31',
            'tgl_akhir_inaktif' => '2028-12-31',
        ], 1);
        $berkasIds = [$b1, $b2];
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'inaktif' WHERE id_berkas IN (?, ?)")->execute([$b1, $b2]);

        $pdf = $makeTempPdf('P6_BA');
        $files[] = $pdf['path'];
        $d1 = $docModel->createSuratMasuk([
            'nomor_surat' => 'P6-BA-DOC/' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2023-03-10',
            'tgl_terima' => '2023-03-11',
            'asal_surat' => 'Sumber Uji',
            'judul' => 'Surat Rencana Uji',
            'kode_klasifikasi' => 'PR.01.02',
            'jumlah_lembar' => 3,
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $d1;
        $berkasModel->assignDoc($b1, $d1);
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'inaktif' WHERE id_berkas = ?")->execute([$b1]);

        $nomorBa = 'BA.01/P6/KDI-2026';
        $baId = $pm->create([
            'nomor_ba' => $nomorBa,
            'tgl_pemindahan' => '2026-12-29',
            'tahun_pelaporan' => 2026,
            'pihak_pertama_nama' => 'ANDI PENYERAH P6',
            'pihak_pertama_nip' => '197901012005011009',
            'pihak_pertama_pangkat' => 'Pembina (IV/a)',
            'pihak_pertama_jabatan' => 'Kepala Subbagian Umum',
            'pihak_kedua_nama' => 'DEWI PENERIMA EKSTERNAL P6',
            'pihak_kedua_nip' => '198805052012122003',
            'pihak_kedua_pangkat' => 'Penata (III/c)',
            'pihak_kedua_jabatan' => 'Arsiparis Unit Kearsipan',
            'mengetahui_nama' => 'KEPALA KANTOR P6',
            'mengetahui_nip' => '197001011995031001',
            'mengetahui_pangkat' => 'Pembina Tk.I (IV/b)',
            'mengetahui_jabatan' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'lokasi_tujuan' => 'Unit Kearsipan KPP Kendari',
            'keterangan' => 'Pemindahan tahunan arsip inaktif',
        ], [$b1, $b2], 1);
        $baIds[] = $baId;

        $resolved = DocumentCanvasService::resolve('arsip_ba_pemindahan', $baId, 0, $pdo);
        assertSame('arsip_ba_pemindahan', $resolved['doc_type'], 'doc_type must match');
        assertSame('portrait', $resolved['orientation'], 'BA Pemindahan must be A4 portrait');
        assertSame('arsip/doc_ba_pemindahan', $resolved['partial'], 'partial path must match');
        assertTrue(str_contains((string) ($resolved['meta']['kop_judul_baris_1'] ?? ''), 'PERTOLONGAN'), 'KOP judul 1 must be present');
        assertSame($nomorBa, (string) ($resolved['fields']['nomor_dokumen'] ?? ''), 'nomor_dokumen must match BA number');
        assertSame('ANDI PENYERAH P6', (string) ($resolved['fields']['pihak1_nama'] ?? ''), 'pihak1_nama must match');
        assertSame('DEWI PENERIMA EKSTERNAL P6', (string) ($resolved['fields']['pihak2_nama'] ?? ''), 'pihak2_nama must match');
        assertSame('2', (string) ($resolved['fields']['ringkasan_jumlah_berkas'] ?? ''), 'summary berkas count must be 2');
        assertSame('2023–2025', (string) ($resolved['fields']['ringkasan_kurun_waktu'] ?? ''), 'summary kurun waktu must be 2023–2025');
        assertTrue(str_contains((string) ($resolved['fields']['paragraf_pembuka'] ?? ''), '28 Tahun 2012'), 'opening text must cite PP 28/2012');
        assertTrue(str_contains((string) ($resolved['fields']['paragraf_pembuka'] ?? ''), 'ANRI'), 'opening text must cite Perka ANRI');

        // Render partial HTML
        ob_start();
        $doc = $resolved;
        $mode = 'editor';
        require SARSIP_ROOT . '/views/arsip/doc_ba_pemindahan.php';
        $sheetHtml = (string) ob_get_clean();
        assertTrue(str_contains($sheetHtml, 'kop-surat-official'), 'Partial must render pure official kop_surat');
        assertTrue(str_contains($sheetHtml, 'ANDI PENYERAH P6'), 'Partial must render Pihak Pertama');
        assertTrue(str_contains($sheetHtml, 'DEWI PENERIMA EKSTERNAL P6'), 'Partial must render Pihak Kedua');
        assertTrue(str_contains($sheetHtml, 'text-left'), 'Partial signatures must be left-aligned');
        assertTrue(str_contains($sheetHtml, '2023–2025'), 'Partial must display kurun waktu');

        // Save override & export .docx
        $canvasModel->save('arsip_ba_pemindahan', $baId, 0, [
            'paragraf_penutup' => 'PENUTUP_OVERRIDE_UNIK_P6_OK',
        ], ['global' => ['fontFamily' => 'Arial', 'fontSizePt' => 10.5]], (string) $resolved['source_hash'], 0, 1);
        $resolvedWithOverride = DocumentCanvasService::resolve('arsip_ba_pemindahan', $baId, 0, $pdo);

        WordExportService::exportDocx($resolvedWithOverride, $tmpDocx);
        assertTrue(is_file($tmpDocx) && filesize($tmpDocx) > 0, '.docx must be generated and non-empty');

        $zip = new ZipArchive();
        assertSame(true, $zip->open($tmpDocx) === true, '.docx must open cleanly via ZipArchive');
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        assertTrue($docXml !== '', 'word/document.xml must be non-empty');
        assertTrue(str_contains($docXml, $nomorBa), 'word/document.xml must contain BA number');
        assertTrue(str_contains($docXml, 'ANDI PENYERAH P6'), 'word/document.xml must contain Pihak Pertama');
        assertTrue(str_contains($docXml, 'DEWI PENERIMA EKSTERNAL P6'), 'word/document.xml must contain Pihak Kedua');
        assertTrue(str_contains($docXml, 'PENUTUP_OVERRIDE_UNIK_P6_OK'), 'word/document.xml must apply Word-Canvas override');
        assertTrue(str_contains($docXml, '2023–2025'), 'word/document.xml must contain kurun waktu');
        assertTrue(stripos($docXml, 'PERTOLONGAN') !== false, 'word/document.xml must contain official KOP text');
        assertTrue(!str_contains($docXml, '<w:shd'), 'word/document.xml must have zero table background fill/shading');
    } finally {
        $cleanupP6($pdo, $baIds, $docIds, $berkasIds, $files, $baIds);
    }
};

$tests['test_phase6_rbac_doc_canvas_and_routes'] = static function () use ($dispatchP3, $cleanupP6): void {
    assertSame(['administrator', 'admin'], DocumentCanvasService::allowedRolesForDoc('arsip_ba_pemindahan'), 'arsip_ba_pemindahan allowed roles');
    assertTrue(!in_array('admin', DocumentCanvasService::allowedRolesForDoc('cuti'), true), 'admin must NOT be allowed on cuti');
    assertTrue(!in_array('keuangan', DocumentCanvasService::allowedRolesForDoc('arsip_ba_pemindahan'), true), 'keuangan must NOT be allowed on arsip_ba_pemindahan');
    assertTrue(!in_array('kepegawaian', DocumentCanvasService::allowedRolesForDoc('arsip_ba_pemindahan'), true), 'kepegawaian must NOT be allowed on arsip_ba_pemindahan');
    foreach (DocumentCanvasService::KNOWN_DOC_TYPES as $dt) {
        if (str_starts_with($dt, 'sppd_')) {
            assertTrue(!in_array('admin', DocumentCanvasService::allowedRolesForDoc($dt), true), "admin must NOT be allowed on {$dt}");
        }
    }

    $pdo = Database::pdo();
    $pm = new ArsipPemindahanModel($pdo);
    $baIds = [];
    try {
        $baId = $pm->create([
            'nomor_ba' => 'BA-P6-RBAC/' . bin2hex(random_bytes(3)),
            'tgl_pemindahan' => '2026-12-29',
            'tahun_pelaporan' => 2026,
            'pihak_pertama_nama' => 'P1 RBAC',
            'pihak_pertama_jabatan' => 'Kasubbag Umum',
            'pihak_kedua_nama' => 'P2 RBAC',
            'pihak_kedua_jabatan' => 'Arsiparis',
        ], [], 1);
        $baIds[] = $baId;

        assertSame(200, $dispatchP3('admin', 1, ['page' => 'arsip_pemindahan'])['status'], 'admin arsip_pemindahan must be 200');
        assertSame(200, $dispatchP3('admin', 1, ['page' => 'arsip_pemindahan_detail', 'id' => (string) $baId])['status'], 'admin arsip_pemindahan_detail must be 200');
        assertSame(200, $dispatchP3('admin', 1, ['page' => 'cetak_lampiran_pemindahan', 'id' => (string) $baId])['status'], 'admin cetak_lampiran_pemindahan must be 200');
        assertSame(200, $dispatchP3('admin', 1, ['page' => 'doc_canvas', 'doc_type' => 'arsip_ba_pemindahan', 'ref_id' => (string) $baId])['status'], 'admin doc_canvas arsip_ba_pemindahan must be 200');

        $docxRes = $dispatchP3('admin', 1, ['action' => 'canvas_export_docx', 'doc_type' => 'arsip_ba_pemindahan', 'ref_id' => (string) $baId, 'sub_id' => '0']);
        assertSame(200, $docxRes['status'], 'admin canvas_export_docx arsip_ba_pemindahan must be 200');
        assertTrue(str_starts_with($docxRes['body'], "PK\x03\x04"), 'canvas_export_docx must output valid ZIP/DOCX binary');

        assertSame(403, $dispatchP3('admin', 1, ['page' => 'doc_canvas', 'doc_type' => 'cuti', 'ref_id' => '1'])['status'], 'admin cuti doc_canvas must be 403');
        assertSame(403, $dispatchP3('admin', 1, ['page' => 'doc_canvas', 'doc_type' => 'sppd_sptjm', 'ref_id' => '1855'])['status'], 'admin sppd_sptjm doc_canvas must be 403');
        assertSame(403, $dispatchP3('keuangan', 1, ['page' => 'doc_canvas', 'doc_type' => 'arsip_ba_pemindahan', 'ref_id' => (string) $baId])['status'], 'keuangan arsip_ba_pemindahan doc_canvas must be 403');
        assertSame(403, $dispatchP3('kepegawaian', 1, ['page' => 'doc_canvas', 'doc_type' => 'arsip_ba_pemindahan', 'ref_id' => (string) $baId])['status'], 'kepegawaian arsip_ba_pemindahan doc_canvas must be 403');
        assertSame(403, $dispatchP3('keuangan', 1, ['page' => 'arsip_pemindahan'])['status'], 'keuangan arsip_pemindahan must be 403');
        assertSame(403, $dispatchP3('kepegawaian', 1, ['page' => 'arsip_pemindahan'])['status'], 'kepegawaian arsip_pemindahan must be 403');

        $xlsxRes = $dispatchP3('admin', 1, ['action' => 'export_pemindahan_xlsx', 'id' => (string) $baId]);
        $expectedXlsxStatus = class_exists('ArsipExcelExportService') ? 200 : 501;
        assertSame($expectedXlsxStatus, $xlsxRes['status'], "export_pemindahan_xlsx expected HTTP {$expectedXlsxStatus}, got {$xlsxRes['status']}");

        // View hygiene: zero CDN, zero unsafe innerHTML, detail picker resilience (Finding #3)
        foreach (['views/arsip/pemindahan_list.php', 'views/arsip/pemindahan_detail.php', 'views/arsip/cetak_lampiran_pemindahan.php', 'views/arsip/doc_ba_pemindahan.php'] as $rel) {
            $src = (string) file_get_contents(SARSIP_ROOT . '/' . $rel);
            assertTrue(!str_contains($src, 'innerHTML'), "{$rel} must not use innerHTML");
            assertTrue(!preg_match('/https?:\/\/(cdn\.|unpkg\.com|cdnjs\.|fonts\.googleapis\.com)/i', $src), "{$rel} must not reference external CDNs");
        }
        $detailSrc = (string) file_get_contents(SARSIP_ROOT . '/views/arsip/pemindahan_detail.php');
        assertTrue(str_contains($detailSrc, '!r.ok') && str_contains($detailSrc, '.catch('), 'pemindahan_detail.php picker must handle HTTP/network errors');
        assertTrue(str_contains($detailSrc, 'setTimeout') && str_contains($detailSrc, 'clearTimeout'), 'pemindahan_detail.php picker must debounce search input');
        assertTrue(str_contains($detailSrc, 'e.target === dlg'), 'pemindahan_detail.php dialogs must support backdrop close');
        assertTrue(str_contains($detailSrc, 'data-clear-pegawai'), 'pemindahan_detail.php must provide Input Manual clear buttons');
    } finally {
        $cleanupP6($pdo, $baIds, [], [], [], $baIds);
    }
};

/**
 * Helper to validate every XML/RELS entry inside a generated .xlsx ZIP archive.
 *
 * @return array<string, string> Map of entry name => raw XML content
 */
$validateXlsxZipXml = static function (string $xlsxPath): array {
    assertTrue(is_file($xlsxPath) && filesize($xlsxPath) > 0, "XLSX file must exist and be non-empty: {$xlsxPath}");
    $zip = new ZipArchive();
    assertSame(true, $zip->open($xlsxPath) === true, "XLSX must open cleanly via ZipArchive: {$xlsxPath}");
    $entries = [];
    try {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $content = (string) $zip->getFromIndex($i);
            $entries[$name] = $content;
            if (preg_match('/\.(xml|rels)$/i', $name) === 1) {
                $dom = new DOMDocument();
                $prev = libxml_use_internal_errors(true);
                $ok = $dom->loadXML($content);
                $errs = libxml_get_errors();
                libxml_clear_errors();
                libxml_use_internal_errors($prev);
                $errMsg = $errs !== [] ? trim($errs[0]->message) : 'invalid XML';
                assertTrue($ok, "Entry {$name} in {$xlsxPath} must be valid XML: {$errMsg}");
            }
        }
    } finally {
        $zip->close();
    }
    return $entries;
};

$tests['test_phase7_simple_xlsx_builder_and_xml_validation'] = static function () use ($validateXlsxZipXml): void {
    assertTrue(class_exists('SimpleXlsxBuilder'), 'SimpleXlsxBuilder class must exist');

    $tmpXlsx = sys_get_temp_dir() . '/esar_p7_builder_' . bin2hex(random_bytes(5)) . '.xlsx';
    try {
        $b = new SimpleXlsxBuilder();
        $s1 = $b->addSheet('Sheet Pertama', [
            'colWidths' => [6, 30, 14],
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$1:$1',
        ]);
        $s2 = $b->addSheet('Sheet Kedua', ['landscape' => false]);

        $b->setRow($s1, 1, [
            ['v' => 'NO', 's' => 'header', 't' => 's'],
            ['v' => 'URAIAN', 's' => 'header', 't' => 's'],
            ['v' => 'JUMLAH', 's' => 'header', 't' => 's'],
        ], 24);
        $evilText = "Judul & Uji <TAG> \"2026\" 'Satu'\x00\x07\x0B\x0C\x1F\nBaris 2";
        $b->setRow($s1, 2, [
            ['v' => 1, 's' => 'data_center', 't' => 'n'],
            ['v' => $evilText, 's' => 'data', 't' => 's'],
            ['v' => 42, 's' => 'data_center', 't' => 'n'],
        ], 32);
        $b->setRow($s1, 3, [
            ['v' => '', 's' => 'data_center'],
            ['v' => 'Baris Gabung', 's' => 'data'],
            ['v' => 99, 's' => 'data_center', 't' => 'n'],
        ]);
        $b->addMerge($s1, 'A2:A3');
        $b->setRow($s2, 1, ['Uji Sheet 2', 123]);
        $b->save($tmpXlsx);

        $entries = $validateXlsxZipXml($tmpXlsx);
        foreach ([
            '[Content_Types].xml',
            '_rels/.rels',
            'xl/workbook.xml',
            'xl/_rels/workbook.xml.rels',
            'xl/styles.xml',
            'xl/sharedStrings.xml',
            'xl/worksheets/sheet1.xml',
            'xl/worksheets/sheet2.xml',
        ] as $req) {
            assertTrue(isset($entries[$req]), "Missing required OOXML entry: {$req}");
        }

        assertTrue(str_contains($entries['xl/worksheets/sheet1.xml'], 'orientation="landscape"'), 'sheet1 must be landscape');
        assertTrue(str_contains($entries['xl/worksheets/sheet1.xml'], 'paperSize="9"'), 'sheet1 must be A4 (paperSize=9)');
        assertTrue(str_contains($entries['xl/worksheets/sheet1.xml'], 'fitToWidth="1"'), 'sheet1 fitToWidth=1');
        assertTrue(str_contains($entries['xl/worksheets/sheet1.xml'], 'fitToHeight="0"'), 'sheet1 fitToHeight=0');
        assertTrue(str_contains($entries['xl/worksheets/sheet1.xml'], 'ref="A2:A3"'), 'sheet1 must contain merge A2:A3');
        assertTrue(str_contains($entries['xl/workbook.xml'], '_xlnm.Print_Titles'), 'workbook must declare Print_Titles');
        assertTrue(!str_contains($entries['xl/styles.xml'], 'patternType="solid"'), 'styles.xml must have zero solid color fills');
        assertTrue(str_contains($entries['xl/styles.xml'], 'wrapText="1"'), 'styles.xml must enable wrapText');
        assertTrue(str_contains($entries['xl/sharedStrings.xml'], 'Judul &amp; Uji &lt;TAG&gt; &quot;2026&quot;'), 'XML entities must be escaped');
        assertTrue(preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $entries['xl/sharedStrings.xml']) === 0, 'Illegal XML control chars must be stripped');
    } finally {
        if (is_file($tmpXlsx)) {
            @unlink($tmpXlsx);
        }
    }
};

$tests['test_phase7_daftar_berkas_and_isi_berkas_review_focus_5'] = static function () use ($validateXlsxZipXml): void {
    assertTrue(class_exists('ArsipExcelExportService'), 'ArsipExcelExportService class must exist');

    $specialText = "Rapat & Koordinasi <TA> \"2026\"\nBaris 2";
    $specialWithCtrl = $specialText . "\x07\x0B";
    $groups = [
        [
            'kode' => 'PR',
            'label' => 'PERENCANAAN',
            'berkas' => [
                [
                    'id_berkas' => 9001,
                    'tahun_berkas' => 2026,
                    'grup_primer' => 'PR',
                    'no_berkas' => 1,
                    'kode_klasifikasi' => 'PR.01.02',
                    'nama_klasifikasi' => 'Rencana dan Program Jangka Menengah',
                    'judul_berkas' => $specialWithCtrl,
                    'kurun_waktu_awal' => 2026,
                    'kurun_waktu_akhir' => 2026,
                    'skkaad' => 'Biasa',
                    'items' => [
                        [
                            'no_item_arsip' => 1,
                            'tgl_surat' => '2026-01-14',
                            'uraian_informasi' => $specialWithCtrl . ' - Item 1',
                            'jumlah_lembar' => 2,
                            'media_arsip' => 'Tekstual',
                            'skkaad' => 'Biasa',
                        ],
                        [
                            'no_item_arsip' => 2,
                            'tgl_surat' => '2026-02-20',
                            'uraian_informasi' => 'Surat Masuk dari BMKG & Basarnas <Pusat> Nomor: 2/2026',
                            'jumlah_lembar' => 5,
                            'media_arsip' => 'Tekstual',
                            'skkaad' => 'Terbatas',
                        ],
                        [
                            'no_item_arsip' => 3,
                            'tgl_surat' => '2026-03-05',
                            'uraian_informasi' => 'Nota Dinas Final "2026"',
                            'jumlah_lembar' => 3,
                            'media_arsip' => 'Elektronik',
                            'skkaad' => 'Biasa',
                        ],
                    ],
                ],
            ],
        ],
    ];
    $meta = [
        'arsip_pencipta' => 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari',
        'nama_unit_kerja' => 'Kantor Pencarian dan Pertolongan Kelas A Kendari',
        'arsip_substansi' => 'Administrasi',
        'alamat' => 'Jl. Kapten Pierre Tendean No. 91',
    ];
    $signers = [
        'menyetujui' => [
            'jabatan' => 'Kepala Subbagian Umum',
            'nama' => 'Pejabat Menyetujui Uji',
            'pangkat' => 'Penata Tk. I (III/d)',
            'nip' => '198001012005011001',
        ],
        'petugas' => [
            'jabatan' => 'Pengelola Arsip',
            'nama' => 'Petugas Arsip Uji',
            'pangkat' => 'Penata Muda (III/a)',
            'nip' => '199001012015012001',
        ],
        'mengetahui' => [
            'jabatan' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'nama' => 'Kepala Kantor Uji',
            'pangkat' => 'Pembina (IV/a)',
            'nip' => '197501012000011001',
        ],
    ];

    $tmpBerkas = sys_get_temp_dir() . '/esar_p7_db_' . bin2hex(random_bytes(5)) . '.xlsx';
    $tmpIsi = sys_get_temp_dir() . '/esar_p7_dib_' . bin2hex(random_bytes(5)) . '.xlsx';
    try {
        // 1. Daftar Berkas (8 cols)
        ArsipExcelExportService::buildDaftarBerkas($groups, $meta, $signers, 2026, $tmpBerkas);
        $dbEntries = $validateXlsxZipXml($tmpBerkas);
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml'] as $req) {
            assertTrue(isset($dbEntries[$req]), "Daftar Berkas missing {$req}");
        }
        $dbSst = $dbEntries['xl/sharedStrings.xml'];
        assertTrue(str_contains($dbSst, 'DAFTAR BERKAS TAHUN 2026'), 'Daftar Berkas title missing');
        assertTrue(str_contains($dbSst, 'Pencipta Arsip (K/L)'), 'Daftar Berkas metadata label missing');
        assertTrue(str_contains($dbSst, 'Unit Kerja/Unit Pengolah'), 'Daftar Berkas unit label missing');
        assertTrue(str_contains($dbSst, 'Substansi'), 'Daftar Berkas substansi label missing');
        assertTrue(str_contains($dbSst, 'Alamat Pencipta Arsip'), 'Daftar Berkas alamat label missing');
        assertTrue(str_contains($dbSst, 'PERENCANAAN'), 'Daftar Berkas group label missing');
        assertTrue(str_contains($dbSst, 'Menyetujui,'), 'Daftar Berkas signer 1 missing');
        assertTrue(str_contains($dbSst, 'Nama Petugas Arsip,'), 'Daftar Berkas signer 2 missing');
        assertTrue(str_contains($dbSst, 'Mengetahui,'), 'Daftar Berkas signer 3 missing');
        $dbSstDom = new DOMDocument();
        $dbSstDom->loadXML($dbSst);
        $dbDecoded = [];
        foreach ($dbSstDom->getElementsByTagName('t') as $tNode) {
            $dbDecoded[] = $tNode->textContent;
        }
        foreach ([
            "Penata Tk. I (III/d)\nNIP. 198001012005011001",
            "Penata Muda (III/a)\nNIP. 199001012015012001",
            "Pembina (IV/a)\nNIP. 197501012000011001",
        ] as $expectedSub) {
            assertTrue(in_array($expectedSub, $dbDecoded, true), "Daftar Berkas signer subtitle must keep both pangkat and NIP: {$expectedSub}");
        }
        assertTrue(!str_contains($dbSst, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'Daftar Berkas must NOT contain Basarnas KOP header');
        assertTrue(!str_contains($dbEntries['xl/styles.xml'], 'patternType="solid"'), 'Daftar Berkas must NOT have solid color fills');
        assertTrue(str_contains($dbEntries['xl/worksheets/sheet1.xml'], 'orientation="landscape"'), 'Daftar Berkas must be landscape');
        assertTrue(str_contains($dbEntries['xl/worksheets/sheet1.xml'], 'paperSize="9"'), 'Daftar Berkas must be A4');
        assertTrue(str_contains($dbEntries['xl/workbook.xml'], '_xlnm.Print_Titles'), 'Daftar Berkas must set printTitles');

        // 2. Daftar Isi Berkas (12 cols, vertical mergeCells A..E for 3-item berkas, Review Focus #5)
        ArsipExcelExportService::buildDaftarIsiBerkas($groups, $meta, $signers, 2026, $tmpIsi);
        $dibEntries = $validateXlsxZipXml($tmpIsi);
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml'] as $req) {
            assertTrue(isset($dibEntries[$req]), "Daftar Isi Berkas missing {$req}");
        }

        $dibSst = $dibEntries['xl/sharedStrings.xml'];
        $dibSheet = $dibEntries['xl/worksheets/sheet1.xml'];
        assertTrue(str_contains($dibSst, 'DAFTAR ISI BERKAS TAHUN 2026'), 'Daftar Isi Berkas title missing');
        assertTrue(!str_contains($dibSst, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'Daftar Isi Berkas must NOT contain Basarnas KOP header');
        assertTrue(!str_contains($dibEntries['xl/styles.xml'], 'patternType="solid"'), 'Daftar Isi Berkas must NOT have solid color fills');
        assertTrue(str_contains($dibSheet, 'orientation="landscape"'), 'Daftar Isi Berkas must be landscape');
        assertTrue(str_contains($dibSheet, 'paperSize="9"'), 'Daftar Isi Berkas must be A4');
        assertTrue(str_contains($dibSheet, 'fitToWidth="1"'), 'Daftar Isi Berkas fitToWidth=1');
        assertTrue(str_contains($dibSheet, 'fitToHeight="0"'), 'Daftar Isi Berkas fitToHeight=0');
        assertTrue(str_contains($dibEntries['xl/workbook.xml'], '_xlnm.Print_Titles'), 'Daftar Isi Berkas must set printTitles');

        // Escaped text intact & control chars removed
        $expectedEscaped = htmlspecialchars($specialText, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        assertTrue(str_contains($dibSst, $expectedEscaped), "sharedStrings.xml must contain escaped special text: {$expectedEscaped}");
        assertTrue(preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $dibSst) === 0, 'Illegal XML control chars must be stripped');

        // Verify decoded DOM string equals original text verbatim (sans control chars)
        $sstDom = new DOMDocument();
        $sstDom->loadXML($dibSst);
        $decodedStrings = [];
        foreach ($sstDom->getElementsByTagName('t') as $tNode) {
            $decodedStrings[] = $tNode->textContent;
        }
        assertTrue(in_array($specialText, $decodedStrings, true), 'Decoded sharedString must preserve title verbatim including newline and quotes');
        assertTrue(in_array($specialText . ' - Item 1', $decodedStrings, true), 'Decoded sharedString must preserve item uraian verbatim');

        // Vertical mergeCell of 3 rows on columns A..E
        $sheetDom = new DOMDocument();
        $sheetDom->loadXML($dibSheet);
        $merges = [];
        foreach ($sheetDom->getElementsByTagName('mergeCell') as $mc) {
            $merges[] = $mc->getAttribute('ref');
        }
        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $foundSpan3 = false;
            foreach ($merges as $ref) {
                if (preg_match('/^' . $col . '(\d+):' . $col . '(\d+)$/', $ref, $m) === 1) {
                    if (((int) $m[2] - (int) $m[1] + 1) === 3) {
                        $foundSpan3 = true;
                        break;
                    }
                }
            }
            assertTrue($foundSpan3, "Daftar Isi Berkas must have a 3-row vertical mergeCell on column {$col}; merges=" . implode(',', $merges));
        }

        // Verify 3-signer block present (including both pangkat & NIP)
        assertTrue(str_contains($dibSst, 'Menyetujui,'), 'Daftar Isi Berkas signer 1 missing');
        assertTrue(str_contains($dibSst, 'Nama Petugas Arsip,'), 'Daftar Isi Berkas signer 2 missing');
        assertTrue(str_contains($dibSst, 'Mengetahui,'), 'Daftar Isi Berkas signer 3 missing');
        foreach ([
            "Penata Tk. I (III/d)\nNIP. 198001012005011001",
            "Penata Muda (III/a)\nNIP. 199001012015012001",
            "Pembina (IV/a)\nNIP. 197501012000011001",
        ] as $expectedSub) {
            assertTrue(in_array($expectedSub, $decodedStrings, true), "Daftar Isi Berkas signer subtitle must keep both pangkat and NIP: {$expectedSub}");
        }
    } finally {
        foreach ([$tmpBerkas, $tmpIsi] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
};

$tests['test_phase7_aski_report_service_15_items_cumulative_and_rolling_365'] = static function () use ($makeTempPdf, $cleanupP2): void {
    assertTrue(class_exists('AskiReportService'), 'AskiReportService class must exist');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $layananModel = new ArsipLayananModel($pdo);
    $svc = new AskiReportService($pdo);

    $today = RetentionService::todayWita();
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
    $nowDt = new DateTimeImmutable($today, $tz);
    $currentYear = (int) $nowDt->format('Y');
    $pastYear = 2021;

    $dateInRolling = $nowDt->modify('-200 days')->format('Y-m-d');
    $dateOutsideRolling = $nowDt->modify('-420 days')->format('Y-m-d');
    $pegId = (int) ($pdo->query('SELECT id_pegawai FROM pegawai ORDER BY id_pegawai ASC LIMIT 1')->fetchColumn() ?: 0);

    $berkasIds = [];
    $docIds = [];
    $layananIds = [];
    $files = [];
    try {
        // Baseline report before synthetic rows
        $baseCurrent = $svc->build($currentYear);
        $baseMap = [];
        foreach ($baseCurrent['data_umum'] as $item) {
            $baseMap[(int) $item['no']] = $item;
        }
        $baseVol = (int) $baseMap[7]['nilai'];
        $baseReg = (int) $baseMap[8]['nilai'];

        // Active berkas from 2019 (oldest active, vital & terjaga, registered with 1 item, overdue tgl_akhir_aktif)
        $bOld = $berkasModel->create([
            'tahun_berkas' => 2019,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'P7 Berkas Aktif Tertua 2019 Vital',
            'kurun_waktu_awal' => 2019,
            'kurun_waktu_akhir' => 2019,
            'is_vital' => 1,
            'is_terjaga' => 1,
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2019-01-10',
            'tgl_tutup_berkas' => '2019-12-31',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'permanen',
            'tgl_akhir_aktif' => '2020-01-10',
            'tgl_akhir_inaktif' => '2022-01-10',
            'status_penyusutan' => 'aktif',
        ], 1);
        $berkasIds[] = $bOld;

        $pdf = $makeTempPdf('P7_ASKI');
        $files[] = $pdf['path'];
        $dOld = $docModel->createSuratMasuk([
            'nomor_surat' => 'P7-ASKI-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2019-03-10',
            'tgl_terima' => '2019-03-11',
            'asal_surat' => 'Unit Uji P7',
            'judul' => 'Arsip Lama Aktif P7',
            'kode_klasifikasi' => 'PR.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $dOld;
        $berkasModel->assignDoc($bOld, $dOld, false);
        // Ensure stays 'aktif' and overdue for test assertion
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'aktif', tgl_akhir_aktif = '2020-01-10' WHERE id_berkas = ?")->execute([$bOld]);

        // Active open event-triggered berkas in currentYear WITHOUT items (counts in vol #7, NOT in registered #8)
        $bOpen = $berkasModel->create([
            'tahun_berkas' => $currentYear,
            'kode_klasifikasi' => 'KS.01.01',
            'judul_berkas' => 'P7 Berkas Event Terbuka',
            'kurun_waktu_awal' => $currentYear,
            'kurun_waktu_akhir' => $currentYear,
            'status_berkas' => 'terbuka',
            'tgl_mulai_berkas' => $today,
            'id_jra' => null,
            'retensi_aktif_tahun' => 0,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'selama_berlaku',
            'nasib_akhir' => 'permanen',
        ], 1);
        $berkasIds[] = $bOpen;

        // Inaktif berkas must NOT inflate cumulative active volume #7
        $bInaktif = $berkasModel->create([
            'tahun_berkas' => 2020,
            'kode_klasifikasi' => 'KU.01.01',
            'judul_berkas' => 'P7 Berkas Inaktif',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2020-01-01',
            'tgl_tutup_berkas' => '2020-12-31',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2021-01-01',
            'tgl_akhir_inaktif' => '2023-01-01',
            'status_penyusutan' => 'inaktif',
        ], 1);
        $berkasIds[] = $bInaktif;

        // Service records in rolling 365 days (unique users = 3: peg, user#999991, ext budi)
        $extTag = 'p7 ext ' . bin2hex(random_bytes(3));
        $baseRolling = $baseMap[9]['breakdown'];

        if ($pegId > 0) {
            $layananIds[] = $layananModel->create([
                'id_berkas' => $bOld,
                'jenis_layanan' => 'peminjaman_fisik',
                'id_pegawai' => $pegId,
                'keperluan' => 'P7 Pinjam 1',
                'tgl_pinjam' => $today,
            ], 1);
            $layananIds[] = $layananModel->create([
                'id_berkas' => $bOld,
                'jenis_layanan' => 'fotokopi_salinan',
                'id_pegawai' => $pegId,
                'keperluan' => 'P7 Salinan 2 (dup peg)',
                'tgl_pinjam' => $dateInRolling,
            ], 1);
        }
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'id_doc' => $dOld,
            'jenis_layanan' => 'peminjaman_fisik',
            'id_user_akses' => 999991,
            'nama_peminjam' => 'User Layanan P7',
            'keperluan' => 'P7 Pinjam User 1',
            'tgl_pinjam' => $today,
        ], 1);
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'id_doc' => $dOld,
            'jenis_layanan' => 'fotokopi_salinan',
            'id_user_akses' => 999991,
            'nama_peminjam' => 'User Layanan P7 Renamed',
            'keperluan' => 'P7 Salinan User 2 (dup user)',
            'tgl_pinjam' => $dateInRolling,
        ], 1);
        // Legacy historical akses_digital rows inserted directly via SQL must be ignored everywhere
        $insLegacy = $pdo->prepare(
            "INSERT INTO arsip_layanan (id_berkas, id_doc, jenis_layanan, id_user_akses, nama_peminjam, keperluan, tgl_pinjam, status_layanan, dicatat_oleh)
             VALUES (?, ?, 'akses_digital', ?, 'Legacy Digital', 'Akses historis', ?, 'selesai', 1)"
        );
        $insLegacy->execute([$bOld, $dOld, 999998, $today]);
        $layananIds[] = (int) $pdo->lastInsertId();
        $insLegacy->execute([$bOld, $dOld, 999999, '2021-06-15']);
        $layananIds[] = (int) $pdo->lastInsertId();
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'jenis_layanan' => 'peminjaman_fisik',
            'nama_peminjam' => ucfirst($extTag),
            'keperluan' => 'P7 Ext 1',
            'tgl_pinjam' => $today,
        ], 1);
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'jenis_layanan' => 'fotokopi_salinan',
            'nama_peminjam' => strtoupper($extTag),
            'keperluan' => 'P7 Ext 2 (case-insensitive dup)',
            'tgl_pinjam' => $dateInRolling,
        ], 1);
        // Outside rolling 365 days -> excluded from currentYear report
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'jenis_layanan' => 'peminjaman_fisik',
            'nama_peminjam' => 'P7 Outside Rolling ' . bin2hex(random_bytes(3)),
            'keperluan' => 'Outside rolling 365',
            'tgl_pinjam' => $dateOutsideRolling,
        ], 1);
        // Past calendar year 2021 records -> included in build(2021), excluded from currentYear
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'jenis_layanan' => 'peminjaman_fisik',
            'nama_peminjam' => 'P7 Past 2021 A',
            'keperluan' => 'Arsip 2021',
            'tgl_pinjam' => '2021-01-15',
        ], 1);
        $layananIds[] = $layananModel->create([
            'id_berkas' => $bOld,
            'jenis_layanan' => 'fotokopi_salinan',
            'id_user_akses' => 999992,
            'nama_peminjam' => 'P7 Past 2021 B',
            'keperluan' => 'Salinan 2021',
            'tgl_pinjam' => '2021-12-30',
        ], 1);

        // Verify ArsipLayananModel::list() and stats() ignore legacy akses_digital rows
        $listPast = $layananModel->list(['tahun' => $pastYear]);
        assertSame(2, count($listPast), 'ArsipLayananModel::list must exclude legacy akses_digital rows');
        $statsPast = $layananModel->stats($pastYear);
        assertSame(2, $statsPast['total'], 'ArsipLayananModel::stats total must exclude legacy akses_digital');
        assertSame(1, $statsPast['peminjaman_fisik'], 'stats peminjaman_fisik 2021 must be 1');
        assertSame(1, $statsPast['fotokopi_salinan'], 'stats fotokopi_salinan 2021 must be 1');
        assertSame(false, array_key_exists('akses_digital', $statsPast), 'stats must not expose akses_digital key');

        $repCur = $svc->build($currentYear);
        $repPast = $svc->build($pastYear);

        assertSame($currentYear, $repCur['tahun'], 'report tahun mismatch');
        assertSame(15, count($repCur['data_umum']), 'DATA UMUM must have exactly 15 items');
        assertSame(15, count($repPast['data_umum']), 'Past DATA UMUM must have exactly 15 items');

        $curMap = [];
        foreach ($repCur['data_umum'] as $it) {
            $curMap[(int) $it['no']] = $it;
        }
        $pastMap = [];
        foreach ($repPast['data_umum'] as $it) {
            $pastMap[(int) $it['no']] = $it;
        }

        // Items 7, 8, 10 are cumulative across ALL active berkas regardless of $tahun
        assertSame($baseVol + 2, (int) $curMap[7]['nilai'], 'Item 7 must count +2 active berkas cumulatively');
        assertSame((int) $curMap[7]['nilai'], (int) $pastMap[7]['nilai'], 'Item 7 must be identical regardless of selected year');
        assertSame($baseReg + 1, (int) $curMap[8]['nilai'], 'Item 8 must count only active registered berkas with >= 1 item');
        assertSame((int) $curMap[8]['nilai'], (int) $pastMap[8]['nilai'], 'Item 8 must be identical regardless of selected year');
        assertTrue((int) $curMap[10]['nilai'] <= 2019, 'Item 10 oldest active year must be <= 2019');
        assertSame((string) $curMap[10]['nilai'], (string) $pastMap[10]['nilai'], 'Item 10 must be identical regardless of selected year');

        // Item 9 rolling 365 days breakdown for currentYear (legacy akses_digital excluded)
        $curBr = $curMap[9]['breakdown'];
        assertSame('rolling_365', $curBr['mode'], 'Current year must use rolling_365 mode');
        $expectedPinjamDelta = $pegId > 0 ? 3 : 2;
        $expectedSalinanDelta = $pegId > 0 ? 3 : 2;
        $expectedFisikDelta = $expectedPinjamDelta + $expectedSalinanDelta;
        assertSame($baseRolling['peminjaman_fisik'] + $expectedPinjamDelta, $curBr['peminjaman_fisik'], 'Rolling peminjaman_fisik delta mismatch');
        assertSame($baseRolling['fotokopi_salinan'] + $expectedSalinanDelta, $curBr['fotokopi_salinan'], 'Rolling fotokopi_salinan delta mismatch');
        assertSame($baseRolling['fisik_salinan'] + $expectedFisikDelta, $curBr['fisik_salinan'], 'Rolling fisik_salinan delta mismatch');
        assertSame(false, array_key_exists('akses_digital', $curBr), 'Breakdown must not expose akses_digital key');
        assertSame($baseRolling['total_layanan'] + $expectedFisikDelta, $curBr['total_layanan'], 'Rolling total_layanan delta mismatch');
        assertTrue($curBr['unique_users'] >= 2, 'Unique users must deduplicate cleanly');
        assertSame($baseRolling['unique_users'] + ($pegId > 0 ? 3 : 2), $curBr['unique_users'], 'Rolling unique_users dedup delta mismatch (outside rolling & legacy digital excluded)');
        assertSame($curBr['unique_users'], (int) $curMap[9]['nilai'], 'Item 9 nilai must equal unique_users');

        // Item 9 full calendar year breakdown for 2021 (legacy akses_digital excluded)
        $pastBr = $pastMap[9]['breakdown'];
        assertSame('calendar_year', $pastBr['mode'], 'Past year must use calendar_year mode');
        assertSame('2021-01-01', $pastBr['window_start'], 'Past year start must be 2021-01-01');
        assertSame('2021-12-31', $pastBr['window_end'], 'Past year end must be 2021-12-31');
        assertSame(1, $pastBr['peminjaman_fisik'], '2021 peminjaman_fisik must be 1');
        assertSame(1, $pastBr['fotokopi_salinan'], '2021 fotokopi_salinan must be 1');
        assertSame(2, $pastBr['fisik_salinan'], '2021 fisik_salinan must be 2');
        assertSame(false, array_key_exists('akses_digital', $pastBr), 'Past breakdown must not expose akses_digital key');
        assertSame(2, $pastBr['total_layanan'], '2021 total_layanan must be 2');
        assertSame(2, $pastBr['unique_users'], '2021 unique_users must be 2');

        // Readiness arrays must include our synthetic records
        assertTrue(count($repCur['indikator']) >= 5, 'indikator list must be populated');
        $overdueIds = array_map(static fn (array $r): int => (int) $r['id_berkas'], $repCur['overdue_aktif']);
        assertTrue(in_array($bOld, $overdueIds, true), 'overdue_aktif must include overdue active berkas');
        $eventIds = array_map(static fn (array $r): int => (int) $r['id_berkas'], $repCur['event_terbuka']);
        assertTrue(in_array($bOpen, $eventIds, true), 'event_terbuka must include open event-triggered berkas');
        $vitalIds = array_map(static fn (array $r): int => (int) $r['id_berkas'], $repCur['arsip_vital_list']);
        assertTrue(in_array($bOld, $vitalIds, true), 'arsip_vital_list must include vital berkas');
        $terjagaIds = array_map(static fn (array $r): int => (int) $r['id_berkas'], $repCur['arsip_terjaga_list']);
        assertTrue(in_array($bOld, $terjagaIds, true), 'arsip_terjaga_list must include terjaga berkas');
    } finally {
        if ($layananIds !== []) {
            $in = implode(',', array_fill(0, count($layananIds), '?'));
            $pdo->prepare("DELETE FROM arsip_layanan WHERE id_layanan IN ({$in})")->execute($layananIds);
        }
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase7_build_rekap_aski_and_build_lampiran_pemindahan'] = static function () use ($validateXlsxZipXml, $makeTempPdf, $cleanupP6, $dispatchP3): void {
    assertTrue(class_exists('ArsipExcelExportService'), 'ArsipExcelExportService class must exist');
    assertTrue(class_exists('AskiReportService'), 'AskiReportService class must exist');

    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $pm = new ArsipPemindahanModel($pdo);
    $settings = (new AppSettingModel($pdo))->get();

    $berkasIds = [];
    $docIds = [];
    $baIds = [];
    $files = [];
    $tmpAski = sys_get_temp_dir() . '/esar_p7_aski_' . bin2hex(random_bytes(5)) . '.xlsx';
    $tmpLampiran = sys_get_temp_dir() . '/esar_p7_lamp_' . bin2hex(random_bytes(5)) . '.xlsx';
    $files[] = $tmpAski;
    $files[] = $tmpLampiran;

    try {
        $year = (int) substr(RetentionService::todayWita(), 0, 4);
        $report = (new AskiReportService($pdo))->build($year);
        // Ensure Item 10 is tested as a numeric year (e.g., 2019) and Item 7 as a numeric count
        foreach ($report['data_umum'] as &$duItem) {
            if ((int) ($duItem['no'] ?? 0) === 10) {
                $duItem['nilai'] = 2019;
            }
        }
        unset($duItem);
        ArsipExcelExportService::buildRekapAski($report, $tmpAski);

        $askiEntries = $validateXlsxZipXml($tmpAski);
        $wbDom = new DOMDocument();
        $wbDom->loadXML($askiEntries['xl/workbook.xml']);
        $sheetNames = [];
        foreach ($wbDom->getElementsByTagName('sheet') as $sh) {
            $sheetNames[] = $sh->getAttribute('name');
        }
        assertSame(['DATA UMUM', 'INDIKATOR KESIAPAN', 'DAFTAR ARSIP VITAL'], $sheetNames, 'buildRekapAski must create 3 exact sheets');
        assertTrue(!str_contains($askiEntries['xl/styles.xml'], 'patternType="solid"'), 'buildRekapAski must have zero solid color fills');

        // Verify Item 10 (C13) uses numFmtId="1" (no thousands comma) while count Item 7 (C10) uses numFmtId="3" (#,##0)
        $stylesDom = new DOMDocument();
        $stylesDom->loadXML($askiEntries['xl/styles.xml']);
        $cellXfsNode = $stylesDom->getElementsByTagName('cellXfs')->item(0);
        $xfNumFmts = [];
        foreach ($cellXfsNode->getElementsByTagName('xf') as $xfNode) {
            $xfNumFmts[] = $xfNode->getAttribute('numFmtId');
        }
        $s1Dom = new DOMDocument();
        $s1Dom->loadXML($askiEntries['xl/worksheets/sheet1.xml']);
        $cellStyleIds = [];
        foreach ($s1Dom->getElementsByTagName('c') as $cNode) {
            $cellStyleIds[$cNode->getAttribute('r')] = (int) $cNode->getAttribute('s');
        }
        assertTrue(isset($cellStyleIds['C13']), 'DATA UMUM sheet must contain cell C13 for Item 10');
        assertSame('1', $xfNumFmts[$cellStyleIds['C13']] ?? '', 'Item 10 (Tahun Arsip Aktif Tertua) must use numFmtId="1" (0), not #,##0');
        assertTrue(isset($cellStyleIds['C10']), 'DATA UMUM sheet must contain cell C10 for Item 7');
        assertSame('3', $xfNumFmts[$cellStyleIds['C10']] ?? '', 'Item 7 (Volume Arsip Aktif) must keep numFmtId="3" (#,##0)');

        // Lampiran Pemindahan Excel + live controller endpoint export_pemindahan_xlsx
        $b1 = $berkasModel->create([
            'tahun_berkas' => 2023,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'Berkas Lampiran P7 & "Uji"',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2023-01-01',
            'tgl_tutup_berkas' => '2023-12-31',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 2,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
            'tgl_akhir_aktif' => '2024-12-31',
            'tgl_akhir_inaktif' => '2026-12-31',
            'status_penyusutan' => 'inaktif',
        ], 1);
        $berkasIds[] = $b1;

        $pdf = $makeTempPdf('P7_LAMP');
        $files[] = $pdf['path'];
        $d1 = $docModel->createSuratMasuk([
            'nomor_surat' => 'P7-L1/' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2023-02-01',
            'tgl_terima' => '2023-02-02',
            'asal_surat' => 'Unit P7',
            'judul' => 'Item 1 <Lampiran>',
            'kode_klasifikasi' => 'PR.01.02',
            'jumlah_lembar' => 2,
            'file_path' => $pdf['filename'],
        ], 1);
        $d2 = $docModel->createSuratMasuk([
            'nomor_surat' => 'P7-L2/' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2023-03-01',
            'tgl_terima' => '2023-03-02',
            'asal_surat' => 'Unit P7',
            'judul' => 'Item 2 "Lampiran"',
            'kode_klasifikasi' => 'PR.01.02',
            'jumlah_lembar' => 4,
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds = [$d1, $d2];
        $berkasModel->assignDoc($b1, $d1, false);
        $berkasModel->assignDoc($b1, $d2, false);
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'inaktif' WHERE id_berkas = ?")->execute([$b1]);

        $nomorBa = 'BA-P7-XLSX/' . bin2hex(random_bytes(3));
        $baId = $pm->create([
            'nomor_ba' => $nomorBa,
            'tgl_pemindahan' => '2026-12-29',
            'tahun_pelaporan' => 2026,
            'pihak_pertama_nama' => 'Pihak 1 P7',
            'pihak_pertama_jabatan' => 'Kasubbag Umum',
            'pihak_kedua_nama' => 'Pihak 2 P7',
            'pihak_kedua_jabatan' => 'Arsiparis',
        ], [$b1], 1);
        $baIds[] = $baId;

        $baLoaded = $pm->findWithBerkas($baId, true);
        $groups = ArsipExcelExportService::buildGroupsFromBerkas($baLoaded['berkas']);
        ArsipExcelExportService::buildLampiranPemindahan($baLoaded, $groups, $settings, $tmpLampiran);
        $lampEntries = $validateXlsxZipXml($tmpLampiran);
        assertTrue(str_contains($lampEntries['xl/sharedStrings.xml'], $nomorBa), 'Lampiran XLSX must contain BA number');
        assertTrue(!str_contains($lampEntries['xl/styles.xml'], 'patternType="solid"'), 'Lampiran XLSX must have zero solid color fills');

        // Verify live controller export_pemindahan_xlsx returns HTTP 200 and valid XLSX ZIP
        $httpRes = $dispatchP3('admin', 1, ['action' => 'export_pemindahan_xlsx', 'id' => (string) $baId]);
        assertSame(200, $httpRes['status'], 'export_pemindahan_xlsx must return HTTP 200');
        assertTrue(str_starts_with($httpRes['body'], "PK\x03\x04"), 'export_pemindahan_xlsx must stream valid XLSX binary');
        $tmpHttp = sys_get_temp_dir() . '/esar_p7_http_' . bin2hex(random_bytes(5)) . '.xlsx';
        $files[] = $tmpHttp;
        file_put_contents($tmpHttp, $httpRes['body']);
        $httpEntries = $validateXlsxZipXml($tmpHttp);
        assertTrue(str_contains($httpEntries['xl/sharedStrings.xml'], $nomorBa), 'HTTP exported XLSX must contain BA number');
    } finally {
        $cleanupP6($pdo, $baIds, $docIds, $berkasIds, $files, $baIds);
    }
};

$tests['test_phase8_cetak_daftar_berkas_layout_and_grouping'] = static function () use ($validateXlsxZipXml, $makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    $tmpXlsx = sys_get_temp_dir() . '/esar_p8_db_' . bin2hex(random_bytes(5)) . '.xlsx';
    $files[] = $tmpXlsx;

    try {
        // Insert out of official order: BNP, KU, PR (plus musnah PR berkas) in test year 2095
        $bBnp = $berkasModel->create([
            'tahun_berkas' => 2095,
            'kode_klasifikasi' => 'BNP.01.01',
            'judul_berkas' => 'P8 Berkas BNP Potensi',
            'kurun_waktu_awal' => 2095,
            'kurun_waktu_akhir' => 2095,
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2095-01-05',
            'tgl_tutup_berkas' => '2095-01-10',
            'id_jra' => null,
            'retensi_aktif_tahun' => 2,
            'retensi_inaktif_tahun' => 2,
            'nasib_akhir' => 'musnah',
        ], 1);
        $bKu = $berkasModel->create([
            'tahun_berkas' => 2095,
            'kode_klasifikasi' => 'KU.01.01',
            'judul_berkas' => 'P8 Berkas KU Keuangan',
            'kurun_waktu_awal' => 2094,
            'kurun_waktu_akhir' => 2095,
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2094-12-01',
            'tgl_tutup_berkas' => '2095-02-01',
            'id_jra' => null,
            'retensi_aktif_tahun' => 2,
            'retensi_inaktif_tahun' => 2,
            'nasib_akhir' => 'dinilai_kembali',
            'skkaad' => 'Terbatas',
        ], 1);
        $bPr = $berkasModel->create([
            'tahun_berkas' => 2095,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'P8 Berkas PR Perencanaan',
            'kurun_waktu_awal' => 2095,
            'kurun_waktu_akhir' => 2095,
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2095-03-01',
            'tgl_tutup_berkas' => '2095-03-10',
            'id_jra' => null,
            'retensi_aktif_tahun' => 2,
            'retensi_inaktif_tahun' => 2,
            'nasib_akhir' => 'permanen',
        ], 1);
        $bMusnah = $berkasModel->create([
            'tahun_berkas' => 2095,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'P8 Berkas Musnah Tersembunyi',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2095-01-01',
            'tgl_tutup_berkas' => '2095-01-02',
            'id_jra' => null,
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 1,
            'nasib_akhir' => 'musnah',
        ], 1);
        $pdo->prepare("UPDATE arsip_berkas SET status_penyusutan = 'musnah' WHERE id_berkas = ?")->execute([$bMusnah]);
        $berkasIds = [$bBnp, $bKu, $bPr, $bMusnah];

        // Unfiled doc in 2095 must NOT appear in official Daftar Berkas
        $pdf = $makeTempPdf('P8_UNFILED');
        $files[] = $pdf['path'];
        $dUnfiled = $docModel->createSuratMasuk([
            'nomor_surat' => 'P8-UNF-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2095-04-01',
            'tgl_terima' => '2095-04-02',
            'asal_surat' => 'Unit Luar',
            'judul' => 'Dokumen Lepas P8 Tidak Masuk Daftar',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $dUnfiled;

        $pegRows = $pdo->query("SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan FROM pegawai WHERE nama_lengkap IS NOT NULL AND TRIM(nama_lengkap) <> '' ORDER BY id_pegawai ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
        assertTrue(count($pegRows) >= 1, 'Need at least 1 pegawai for signer override test');
        $ov = $pegRows[0];

        $res = $dispatchP3('admin', 1, [
            'page' => 'cetak_daftar_berkas',
            'tahun' => '2095',
            'status' => 'semua',
            'ttd_menyetujui_id' => (string) $ov['id_pegawai'],
        ]);
        assertSame(200, $res['status'], "cetak_daftar_berkas must return 200 (stderr: {$res['stderr']})");
        $html = $res['body'];

        // Title, landscape @page, 4 metadata rows
        assertTrue(str_contains($html, 'DAFTAR BERKAS TAHUN 2095'), 'Must contain DAFTAR BERKAS TAHUN 2095');
        assertTrue(preg_match('/@page\s*\{[^}]*A4\s+landscape/i', $html) === 1, 'Must set @page A4 landscape');
        foreach (['Pencipta Arsip (K/L)', 'Unit Kerja/Unit Pengolah', 'Substansi', 'Alamat Pencipta Arsip'] as $metaLabel) {
            assertTrue(str_contains($html, $metaLabel), "Missing metadata label: {$metaLabel}");
        }

        // 8 numbered columns (1)..(8) and colspan="2" on KODE KLASIFIKASI
        for ($i = 1; $i <= 8; $i++) {
            assertTrue(str_contains($html, "({$i})"), "Missing column number ({$i})");
        }
        assertTrue(!str_contains($html, '(9)'), 'Daftar Berkas must NOT have column (9)');
        assertTrue(preg_match('/colspan="2"[^>]*>\s*KODE KLASIFIKASI/i', $html) === 1, 'KODE KLASIFIKASI must span 2 columns');

        // NO Basarnas KOP header
        assertTrue(!str_contains($html, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'Daftar Berkas must NOT include Basarnas KOP');
        assertTrue(!str_contains($html, 'scope=asset&amp;type=logo') && !str_contains($html, 'scope=asset&type=logo'), 'Daftar Berkas must NOT include KOP logo');

        // NO color fill classes on table/group/data rows
        assertTrue(
            preg_match('/\bbg-(?:slate|gray|zinc|neutral|stone|blue|sky|indigo|emerald|green|amber|yellow|orange|red|rose)-\d+/', $html) === 0,
            'Daftar Berkas must NOT contain Tailwind color fill classes'
        );

        // Official 18-group order: PR before KU before BNP
        $posPr = strpos($html, 'PERENCANAAN');
        $posKu = strpos($html, 'KEUANGAN');
        $posBnp = strpos($html, 'BINA POTENSI');
        assertTrue($posPr !== false && $posKu !== false && $posBnp !== false, 'Must render PR, KU, BNP group labels');
        assertTrue($posPr < $posKu && $posKu < $posBnp, 'Groups must follow OFFICIAL_GROUP_ORDER: PR < KU < BNP');

        // Multi-year kurun waktu, musnah hidden, unfiled excluded
        assertTrue(str_contains($html, '2094–2095'), 'Must render multi-year kurun waktu 2094–2095');
        assertTrue(!str_contains($html, 'P8 Berkas Musnah Tersembunyi'), 'Musnah berkas must be excluded by default');
        assertTrue(!str_contains($html, 'Dokumen Lepas P8 Tidak Masuk Daftar'), 'Unfiled doc must not enter Daftar Berkas');

        // 3-signer block + override check
        foreach (['Menyetujui,', 'Nama Petugas Arsip,', 'Mengetahui,'] as $sigLabel) {
            assertTrue(str_contains($html, $sigLabel), "Missing signer heading: {$sigLabel}");
        }
        assertTrue(str_contains($html, 'break-inside'), 'Signer block/rows must use break-inside: avoid');
        assertTrue(str_contains($html, (string) $ov['nama_lengkap']), 'Signer override pegawai name must appear');
        if (trim((string) ($ov['nip'] ?? '')) !== '') {
            assertTrue(str_contains($html, 'NIP. ' . trim((string) $ov['nip'])), 'Signer override NIP must appear');
        }

        // include_musnah=1 shows musnah berkas
        $resMusnah = $dispatchP3('admin', 1, [
            'page' => 'cetak_daftar_berkas',
            'tahun' => '2095',
            'status' => 'semua',
            'include_musnah' => '1',
        ]);
        assertSame(200, $resMusnah['status'], 'include_musnah=1 must return 200');
        assertTrue(str_contains($resMusnah['body'], 'P8 Berkas Musnah Tersembunyi'), 'include_musnah=1 must include musnah berkas');

        // XLSX HTTP export endpoint
        $resXlsx = $dispatchP3('admin', 1, [
            'action' => 'export_daftar_berkas_xlsx',
            'tahun' => '2095',
            'status' => 'semua',
        ]);
        assertSame(200, $resXlsx['status'], 'export_daftar_berkas_xlsx must return 200');
        assertTrue(str_starts_with($resXlsx['body'], "PK\x03\x04"), 'export_daftar_berkas_xlsx must return XLSX binary');
        file_put_contents($tmpXlsx, $resXlsx['body']);
        $entries = $validateXlsxZipXml($tmpXlsx);
        assertTrue(str_contains($entries['xl/sharedStrings.xml'], 'P8 Berkas PR Perencanaan'), 'Exported Daftar Berkas XLSX must contain berkas title');
        assertTrue(!str_contains($entries['xl/styles.xml'], 'patternType="solid"'), 'Exported Daftar Berkas XLSX must have zero color fills');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase8_cetak_daftar_isi_berkas_rowspan_and_columns'] = static function () use ($validateXlsxZipXml, $makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);

    $berkasIds = [];
    $docIds = [];
    $files = [];
    $tmpXlsx = sys_get_temp_dir() . '/esar_p8_dib_' . bin2hex(random_bytes(5)) . '.xlsx';
    $files[] = $tmpXlsx;

    try {
        $b1 = $berkasModel->create([
            'tahun_berkas' => 2095,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'P8 Berkas 3 Item Isi',
            'status_berkas' => 'tertutup',
            'tgl_mulai_berkas' => '2095-01-10',
            'tgl_tutup_berkas' => '2095-03-10',
            'id_jra' => null,
            'retensi_aktif_tahun' => 2,
            'retensi_inaktif_tahun' => 2,
            'nasib_akhir' => 'musnah',
        ], 1);
        $berkasIds[] = $b1;

        for ($i = 1; $i <= 3; $i++) {
            $pdf = $makeTempPdf('P8_DIB_' . $i);
            $files[] = $pdf['path'];
            $docId = $docModel->createSuratMasuk([
                'nomor_surat' => "P8-DIB-{$i}/" . bin2hex(random_bytes(3)),
                'tgl_surat' => sprintf('2095-0%d-14', $i),
                'tgl_terima' => sprintf('2095-0%d-15', $i),
                'asal_surat' => 'Instansi Uji P8',
                'judul' => "Uraian Item Isi Ke-{$i} P8",
                'kode_klasifikasi' => 'PR.01.02',
                'jumlah_lembar' => $i + 1,
                'file_path' => $pdf['filename'],
            ], 1);
            $docIds[] = $docId;
            $berkasModel->assignDoc($b1, $docId, false);
        }

        $res = $dispatchP3('admin', 1, [
            'page' => 'cetak_daftar_isi_berkas',
            'tahun' => '2095',
            'status' => 'semua',
        ]);
        assertSame(200, $res['status'], "cetak_daftar_isi_berkas must return 200 (stderr: {$res['stderr']})");
        $html = $res['body'];

        assertTrue(str_contains($html, 'DAFTAR ISI BERKAS TAHUN 2095'), 'Must contain DAFTAR ISI BERKAS TAHUN 2095');
        for ($i = 1; $i <= 12; $i++) {
            assertTrue(str_contains($html, "({$i})"), "Missing column number ({$i})");
        }
        assertTrue(!str_contains($html, '(13)'), 'Daftar Isi Berkas must NOT have column (13)');
        assertSame(5, substr_count($html, 'rowspan="3"'), '3-item berkas must emit exactly 5 rowspan="3" cells (columns 1..5)');
        assertTrue(!str_contains($html, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'Daftar Isi Berkas must NOT include Basarnas KOP');
        assertTrue(
            preg_match('/\bbg-(?:slate|gray|zinc|neutral|stone|blue|sky|indigo|emerald|green|amber|yellow|orange|red|rose)-\d+/', $html) === 0,
            'Daftar Isi Berkas must NOT contain Tailwind color fill classes'
        );
        for ($i = 1; $i <= 3; $i++) {
            assertTrue(str_contains($html, "Uraian Item Isi Ke-{$i} P8"), "Must render item {$i}");
        }
        foreach (['Menyetujui,', 'Nama Petugas Arsip,', 'Mengetahui,'] as $sigLabel) {
            assertTrue(str_contains($html, $sigLabel), "Missing signer heading: {$sigLabel}");
        }

        // XLSX HTTP export endpoint with vertical merges
        $resXlsx = $dispatchP3('admin', 1, [
            'action' => 'export_daftar_isi_berkas_xlsx',
            'tahun' => '2095',
            'status' => 'semua',
        ]);
        assertSame(200, $resXlsx['status'], 'export_daftar_isi_berkas_xlsx must return 200');
        assertTrue(str_starts_with($resXlsx['body'], "PK\x03\x04"), 'export_daftar_isi_berkas_xlsx must return XLSX binary');
        file_put_contents($tmpXlsx, $resXlsx['body']);
        $entries = $validateXlsxZipXml($tmpXlsx);
        assertTrue(str_contains($entries['xl/worksheets/sheet1.xml'], 'ref="A11:A13"'), 'Exported Daftar Isi XLSX must vertically merge col A across 3 items');
        assertTrue(!str_contains($entries['xl/styles.xml'], 'patternType="solid"'), 'Exported Daftar Isi XLSX must have zero color fills');
    } finally {
        $cleanupP2($pdo, $docIds, $berkasIds, [], $files);
    }
};

$tests['test_phase8_cetak_rekap_aski_15_items_and_laporan_4_tabs'] = static function () use ($validateXlsxZipXml, $makeTempPdf, $cleanupP2, $dispatchP3): void {
    $pdo = Database::pdo();
    $docModel = new DocumentModel($pdo);
    $docIds = [];
    $files = [];
    $tmpXlsx = sys_get_temp_dir() . '/esar_p8_aski_' . bin2hex(random_bytes(5)) . '.xlsx';
    $files[] = $tmpXlsx;

    try {
        // Seed 1 unfiled doc in 2095 to verify warning banner in laporan_arsip
        $pdf = $makeTempPdf('P8_ASKI_UNF');
        $files[] = $pdf['path'];
        $dUnf = $docModel->createSuratMasuk([
            'nomor_surat' => 'P8-ASKI-' . bin2hex(random_bytes(3)),
            'tgl_surat' => '2095-05-01',
            'tgl_terima' => '2095-05-02',
            'asal_surat' => 'Unit Uji',
            'judul' => 'Unfiled P8 Banner Test',
            'kode_klasifikasi' => 'ADM.01.02',
            'file_path' => $pdf['filename'],
        ], 1);
        $docIds[] = $dUnf;

        $askiRes = $dispatchP3('admin', 1, ['page' => 'cetak_rekap_aski', 'tahun' => '2095']);
        assertSame(200, $askiRes['status'], "cetak_rekap_aski must return 200 (stderr: {$askiRes['stderr']})");
        $askiHtml = $askiRes['body'];
        $expectedLabels = [
            'Nama Instansi',
            'Nama Unit Pengolah',
            'Alamat Unit Pengolah',
            'Nama Penanggung Jawab Unit Pengolah',
            'Jumlah Arsiparis',
            'Jumlah Pengelola Arsip',
            'Volume Arsip Aktif',
            'Jumlah Arsip Aktif yang Telah Terdaftar',
            'Jumlah Pengguna Arsip dalam 1 Tahun Terakhir',
            'Tahun Arsip Aktif Tertua yang Masih Disimpan',
            'Narahubung — Nama',
            'Narahubung — Nomor HP',
            'Arsip Vital',
            'Arsip Terjaga',
            'Naskah Dinas Khas',
        ];
        foreach ($expectedLabels as $idx => $lbl) {
            assertTrue(str_contains($askiHtml, $lbl), 'cetak_rekap_aski missing DATA UMUM item ' . ($idx + 1) . ": {$lbl}");
        }
        assertTrue(str_contains($askiHtml, 'INDIKATOR KESIAPAN'), 'cetak_rekap_aski must render readiness indicators section');

        // XLSX HTTP export endpoint (3 sheets)
        $resXlsx = $dispatchP3('admin', 1, ['action' => 'export_rekap_aski_xlsx', 'tahun' => '2095']);
        assertSame(200, $resXlsx['status'], 'export_rekap_aski_xlsx must return 200');
        assertTrue(str_starts_with($resXlsx['body'], "PK\x03\x04"), 'export_rekap_aski_xlsx must return XLSX binary');
        file_put_contents($tmpXlsx, $resXlsx['body']);
        $entries = $validateXlsxZipXml($tmpXlsx);
        $wbDom = new DOMDocument();
        $wbDom->loadXML($entries['xl/workbook.xml']);
        $sheetNames = [];
        foreach ($wbDom->getElementsByTagName('sheet') as $sh) {
            $sheetNames[] = $sh->getAttribute('name');
        }
        assertSame(['DATA UMUM', 'INDIKATOR KESIAPAN', 'DAFTAR ARSIP VITAL'], $sheetNames, 'export_rekap_aski_xlsx must have 3 exact sheets');

        // Laporan 4-tab view checks + unfiled banner + pegawai_search_arsip modal wiring
        foreach (['daftar_berkas', 'daftar_isi', 'aski', 'periode', 'tahunan'] as $tab) {
            $tabRes = $dispatchP3('admin', 1, ['page' => 'laporan_arsip', 'tab' => $tab, 'tahun' => '2095']);
            assertSame(200, $tabRes['status'], "laporan_arsip?tab={$tab} must return 200 (stderr: {$tabRes['stderr']})");
            assertTrue(!preg_match('/\b(Fatal error|Warning|Notice):/', $tabRes['body']), "laporan_arsip?tab={$tab} must have no PHP errors");
            foreach (['Daftar Berkas', 'Daftar Isi Berkas', 'Rekap ASKI UP', 'Laporan Periode &amp; Matriks'] as $tabLbl) {
                assertTrue(str_contains($tabRes['body'], $tabLbl), "laporan_arsip?tab={$tab} missing tab label: {$tabLbl}");
            }
            if (in_array($tab, ['daftar_berkas', 'daftar_isi', 'aski'], true)) {
                assertTrue(str_contains($tabRes['body'], 'arsip_berkas&amp;tab=belum'), "tab={$tab} must show unfiled banner link");
            }
            if (in_array($tab, ['daftar_berkas', 'daftar_isi'], true)) {
                assertTrue(str_contains($tabRes['body'], 'pegawai_search_arsip'), "tab={$tab} must wire pegawai_search_arsip signer override modal");
                $expectedPrintPage = $tab === 'daftar_isi' ? 'cetak_daftar_isi_berkas' : 'cetak_daftar_berkas';
                $expectedXlsxAction = $tab === 'daftar_isi' ? 'export_daftar_isi_berkas_xlsx' : 'export_daftar_berkas_xlsx';
                assertTrue(str_contains($tabRes['body'], 'data-export-cetak'), "tab={$tab} must mark print link with data-export-cetak");
                assertTrue(str_contains($tabRes['body'], 'data-base-page="' . $expectedPrintPage . '"'), "tab={$tab} must set data-base-page={$expectedPrintPage}");
                assertTrue(str_contains($tabRes['body'], 'data-export-xlsx'), "tab={$tab} must mark excel link with data-export-xlsx");
                assertTrue(str_contains($tabRes['body'], 'data-base-action="' . $expectedXlsxAction . '"'), "tab={$tab} must set data-base-action={$expectedXlsxAction}");
                assertTrue(str_contains($tabRes['body'], 'function syncExportUrls()'), "tab={$tab} must include syncExportUrls() to keep export hrefs fresh");
            }
        }
    } finally {
        $cleanupP2($pdo, $docIds, [], [], $files);
    }
};

$tests['test_phase8_sidebar_and_full_rbac_csrf_matrix'] = static function () use ($dispatchP3): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';

    // Static route matrix check across all new & updated routes in Spec §7.2
    $arsipAdminPages = [
        'arsip_berkas', 'arsip_berkas_detail', 'arsip_layanan',
        'arsip_pemindahan', 'arsip_pemindahan_detail',
        'cetak_daftar_berkas', 'cetak_daftar_isi_berkas', 'cetak_rekap_aski', 'cetak_lampiran_pemindahan',
        'laporan', 'laporan_arsip', 'cetak_laporan_arsip', 'cetak_laporan_tahunan',
    ];
    foreach ($arsipAdminPages as $pg) {
        assertTrue(isset($routes['page'][$pg]), "Missing page route: {$pg}");
        assertSame(['administrator', 'admin'], $routes['page'][$pg]['roles'] ?? [], "page:{$pg} roles mismatch");
    }

    $arsipAdminPostActions = [
        'jra_store', 'jra_update', 'jra_delete',
        'berkas_store', 'berkas_update', 'berkas_delete', 'berkas_tutup', 'berkas_buka',
        'berkas_assign_doc', 'berkas_remove_doc', 'berkas_reorder_items', 'berkas_renumber', 'berkas_set_penyusutan',
        'layanan_store', 'layanan_kembalikan', 'layanan_delete',
        'pemindahan_store', 'pemindahan_update', 'pemindahan_sahkan', 'pemindahan_delete',
    ];
    foreach ($arsipAdminPostActions as $act) {
        assertTrue(isset($routes['action'][$act]), "Missing action route: {$act}");
        assertSame('POST', strtoupper((string) ($routes['action'][$act]['method'] ?? '')), "action:{$act} must be POST");
        assertSame(true, $routes['action'][$act]['csrf'] ?? null, "action:{$act} must enforce csrf => true");
        assertSame(['administrator', 'admin'], $routes['action'][$act]['roles'] ?? [], "action:{$act} roles mismatch");
    }

    assertTrue(isset($routes['action']['berkas_purge_files']), 'Missing action:berkas_purge_files');
    assertSame('POST', strtoupper((string) ($routes['action']['berkas_purge_files']['method'] ?? '')), 'berkas_purge_files must be POST');
    assertSame(true, $routes['action']['berkas_purge_files']['csrf'] ?? null, 'berkas_purge_files must enforce csrf => true');
    assertSame(['administrator'], $routes['action']['berkas_purge_files']['roles'] ?? [], 'berkas_purge_files must be administrator only');

    foreach (['export_daftar_berkas_xlsx', 'export_daftar_isi_berkas_xlsx', 'export_rekap_aski_xlsx', 'export_pemindahan_xlsx'] as $exp) {
        assertTrue(isset($routes['action'][$exp]), "Missing export action: {$exp}");
        assertSame('GET', strtoupper((string) ($routes['action'][$exp]['method'] ?? '')), "action:{$exp} must be GET");
        assertSame(['administrator', 'admin'], $routes['action'][$exp]['roles'] ?? [], "action:{$exp} roles mismatch");
    }

    foreach (['jra_recommend', 'berkas_search', 'klasifikasi_search', 'pegawai_search_arsip'] as $apiKey) {
        assertTrue(isset($routes['api'][$apiKey]), "Missing API route: {$apiKey}");
        assertSame('GET', strtoupper((string) ($routes['api'][$apiKey]['method'] ?? '')), "api:{$apiKey} must be GET");
        assertSame(true, $routes['api'][$apiKey]['csrf'] ?? null, "api:{$apiKey} must declare csrf => true");
        assertSame(['administrator', 'admin'], $routes['api'][$apiKey]['roles'] ?? [], "api:{$apiKey} roles mismatch");
    }

    foreach (['acuan_upload', 'acuan_delete'] as $acAct) {
        assertSame(true, $routes['action'][$acAct]['csrf'] ?? null, "action:{$acAct} must enforce csrf => true");
        assertSame(['administrator', 'admin', 'keuangan', 'pengadaan'], $routes['action'][$acAct]['roles'] ?? [], "action:{$acAct} roles mismatch");
    }

    assertSame(['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'], $routes['page']['doc_canvas']['roles'] ?? [], 'page:doc_canvas roles');
    assertSame(true, $routes['action']['canvas_export_docx']['csrf'] ?? null, 'action:canvas_export_docx csrf');
    assertSame(['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'], $routes['action']['canvas_export_docx']['roles'] ?? [], 'action:canvas_export_docx roles');
    foreach (['canvas_save', 'canvas_reset'] as $cvApi) {
        assertSame(true, $routes['api'][$cvApi]['csrf'] ?? null, "api:{$cvApi} csrf");
        assertSame(['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'], $routes['api'][$cvApi]['roles'] ?? [], "api:{$cvApi} roles");
    }

    // Live HTTP 4-role RBAC checks for Phase 8 endpoints + berkas_purge_files
    foreach (['administrator', 'admin'] as $okRole) {
        foreach (['cetak_daftar_berkas', 'cetak_daftar_isi_berkas', 'cetak_rekap_aski'] as $pg) {
            assertSame(200, $dispatchP3($okRole, 1, ['page' => $pg, 'tahun' => '2095'])['status'], "{$okRole} GET {$pg} must be 200");
        }
        foreach (['export_daftar_berkas_xlsx', 'export_daftar_isi_berkas_xlsx', 'export_rekap_aski_xlsx'] as $act) {
            assertSame(200, $dispatchP3($okRole, 1, ['action' => $act, 'tahun' => '2095'])['status'], "{$okRole} GET {$act} must be 200");
        }
    }
    foreach (['kepegawaian', 'keuangan'] as $deniedRole) {
        foreach (['cetak_daftar_berkas', 'cetak_daftar_isi_berkas', 'cetak_rekap_aski'] as $pg) {
            assertSame(403, $dispatchP3($deniedRole, 1, ['page' => $pg, 'tahun' => '2095'])['status'], "{$deniedRole} GET {$pg} must be 403");
        }
        foreach (['export_daftar_berkas_xlsx', 'export_daftar_isi_berkas_xlsx', 'export_rekap_aski_xlsx'] as $act) {
            assertSame(403, $dispatchP3($deniedRole, 1, ['action' => $act, 'tahun' => '2095'])['status'], "{$deniedRole} GET {$act} must be 403");
        }
        assertSame(403, $dispatchP3($deniedRole, 1, ['action' => 'berkas_purge_files'], 'POST', [], true)['status'], "{$deniedRole} POST berkas_purge_files must be 403");
    }
    assertSame(403, $dispatchP3('admin', 1, ['action' => 'berkas_purge_files'], 'POST', [], true)['status'], 'admin POST berkas_purge_files must be 403');
    assertSame(403, $dispatchP3('administrator', 1, ['action' => 'berkas_purge_files'], 'POST', [], false)['status'], 'administrator POST berkas_purge_files without CSRF must be 403');

    // Cross-module canvas guards for admin
    assertSame(403, $dispatchP3('admin', 1, ['page' => 'doc_canvas', 'doc_type' => 'cuti', 'ref_id' => '1'])['status'], 'admin doc_canvas cuti must be 403');
    assertSame(403, $dispatchP3('admin', 1, ['page' => 'doc_canvas', 'doc_type' => 'sppd_mandiri', 'ref_id' => '1'])['status'], 'admin doc_canvas sppd_mandiri must be 403');
    assertSame(403, $dispatchP3('admin', 1, ['action' => 'canvas_export_docx', 'doc_type' => 'cuti', 'ref_id' => '1'], 'GET')['status'], 'admin canvas_export_docx cuti must be 403');
    assertSame(403, $dispatchP3('admin', 1, ['api' => 'canvas_save'], 'POST', ['doc_type' => 'cuti', 'ref_id' => '1', 'rev' => '0', 'overrides' => '{}'], true)['status'], 'admin canvas_save cuti must be 403');
    assertSame(403, $dispatchP3('admin', 1, ['api' => 'canvas_reset'], 'POST', ['doc_type' => 'sppd_mandiri', 'ref_id' => '1'], true)['status'], 'admin canvas_reset sppd_mandiri must be 403');

    // Sidebar render & childPageMap active-state checks
    if (!class_exists('AuthHelper')) {
        require_once SARSIP_ROOT . '/helpers/AuthHelper.php';
    }
    $roleUserIds = [];
    foreach (Database::pdo()->query('SELECT id_user, role FROM users ORDER BY id_user ASC')->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
        $rName = (string) ($uRow['role'] ?? '');
        if ($rName !== '' && !isset($roleUserIds[$rName])) {
            $roleUserIds[$rName] = (int) $uRow['id_user'];
        }
    }
    $renderSidebar = static function (string $role, array $get) use ($roleUserIds): string {
        $uid = $roleUserIds[$role] ?? 0;
        assertTrue($uid > 0, "Missing test user for role: {$role}");
        $prevSession = $_SESSION ?? [];
        $prevGet = $_GET;
        AuthHelper::clearUserCache();
        $_SESSION['auth_user'] = ['id_user' => $uid, 'username' => 'sb_' . $role, 'nama_lengkap' => 'SB', 'role' => $role];
        $_GET = $get;
        $settings = ['nama_aplikasi' => 'E-SAR'];
        ob_start();
        try {
            require SARSIP_ROOT . '/views/components/sidebar.php';
            return (string) ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        } finally {
            $_SESSION = $prevSession;
            $_GET = $prevGet;
            AuthHelper::clearUserCache();
        }
    };
    $sbAdmin = $renderSidebar('admin', ['page' => 'arsip_berkas_detail', 'id' => '1']);
    foreach (['Kelola Berkas', 'Layanan Arsip', 'Pemindahan Inaktif', 'Kategori &amp; JRA'] as $navLabel) {
        assertTrue(str_contains($sbAdmin, $navLabel), "Sidebar missing label: {$navLabel}");
    }
    assertTrue(!str_contains($sbAdmin, '>Master Kategori<'), 'Sidebar must rename Master Kategori to Kategori & JRA');
    assertTrue(preg_match('/page=arsip_berkas"[^>]*aria-current="page"/', $sbAdmin) === 1, 'arsip_berkas_detail must highlight arsip_berkas');

    $sbPindah = $renderSidebar('administrator', ['page' => 'arsip_pemindahan_detail', 'id' => '1']);
    assertTrue(preg_match('/page=arsip_pemindahan"[^>]*aria-current="page"/', $sbPindah) === 1, 'arsip_pemindahan_detail must highlight arsip_pemindahan');

    $sbCanvas = $renderSidebar('admin', ['page' => 'doc_canvas', 'doc_type' => 'arsip_ba_pemindahan', 'id' => '1']);
    assertTrue(preg_match('/page=arsip_pemindahan"[^>]*aria-current="page"/', $sbCanvas) === 1, 'doc_canvas?doc_type=arsip_ba_pemindahan must highlight arsip_pemindahan');
};

$tests['test_final_wave_security_locks_and_minor_fixes'] = static function () use ($dispatchP3): void {
    $pdo = Database::pdo();
    $berkasModel = new ArsipBerkasModel($pdo);
    $docModel = new DocumentModel($pdo);
    $retService = new RetentionService($pdo);
    $pemModel = new ArsipPemindahanModel($pdo);
    $userId = (int) ($pdo->query("SELECT id_user FROM users WHERE role='administrator' LIMIT 1")->fetchColumn() ?: 1);

    $createdBerkas = [];
    $createdDocs = [];
    $createdBa = [];
    $tmpXlsx = null;

    try {
        // 1. Default-deny unknown modul in DokumenAcuanController + upload/delete HTTP 403
        assertSame([], DokumenAcuanController::allowedRolesForModul('unknown_modul'), 'Unknown modul must default-deny []');
        assertSame(['administrator', 'admin'], DokumenAcuanController::allowedRolesForModul(DokumenAcuanModel::MODUL_MASTER_JRA), 'master_jra roles');
        assertSame(['administrator', 'keuangan'], DokumenAcuanController::allowedRolesForModul(DokumenAcuanModel::MODUL_MASTER_SBU), 'master_sbu roles');
        $badUpload = $dispatchP3('administrator', $userId, ['action' => 'acuan_upload'], 'POST', ['modul' => 'bogus_modul']);
        assertSame(403, $badUpload['status'], 'acuan_upload with unknown modul must return 403');
        $badDelete = $dispatchP3('administrator', $userId, ['action' => 'acuan_delete'], 'POST', ['id_acuan' => '999999', 'modul_redirect' => 'bogus_modul']);
        assertSame(403, $badDelete['status'], 'acuan_delete with unknown modul_redirect must return 403');

        // 2. SettingController rejects non-numeric aski_jumlah_arsiparis
        $settingCtrl = new SettingController();
        $badCount = $settingCtrl->saveSettings(['aski_jumlah_arsiparis' => 'abc'], null);
        assertSame(false, (bool) ($badCount['ok'] ?? true), 'Non-numeric aski_jumlah_arsiparis must be rejected');

        // 3. SimpleXlsxBuilder emits xml:space="preserve" for consecutive spaces
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'fw_xlsx_') . '.xlsx';
        $xb = new SimpleXlsxBuilder();
        $sh = $xb->addSheet('Test');
        $xb->setRow($sh, 1, ['Dua  Spasi']);
        $xb->save($tmpXlsx);
        $zip = new ZipArchive();
        assertSame(true, $zip->open($tmpXlsx), 'Generated xlsx must open cleanly');
        $ss = (string) $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        assertTrue(str_contains($ss, 'xml:space="preserve"'), 'Consecutive internal spaces must set xml:space="preserve"');

        // 4. Create berkas + 2 items; manual reorder must survive recalculateMeta()
        $bA = $berkasModel->create([
            'tahun_berkas' => 2099,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'FW Berkas A',
            'tgl_mulai_berkas' => '2020-01-01',
            'status_berkas' => 'tertutup',
            'tgl_tutup_berkas' => '2020-01-01',
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 1,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
        ], $userId);
        $createdBerkas[] = $bA;

        $bB = $berkasModel->create([
            'tahun_berkas' => 2099,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'FW Berkas B',
            'tgl_mulai_berkas' => '2025-01-01',
            'status_berkas' => 'terbuka',
            'retensi_aktif_pemicu' => 'selama_berlaku',
            'retensi_aktif_tahun' => 0,
            'retensi_inaktif_tahun' => 2,
            'nasib_akhir' => 'musnah',
        ], $userId);
        $createdBerkas[] = $bB;

        $mkDoc = static function (string $nomor, string $tgl) use ($docModel, $userId, &$createdDocs): int {
            $tmpPdf = tempnam(sys_get_temp_dir(), 'fw_pdf_') . '.pdf';
            file_put_contents($tmpPdf, '%PDF-1.4 FW');
            $stored = 'fw_' . bin2hex(random_bytes(8)) . '.pdf';
            copy($tmpPdf, UPLOADS_DIR . '/doc_asli/' . $stored);
            @unlink($tmpPdf);
            $id = $docModel->createSuratMasuk([
                'nomor_surat' => $nomor,
                'tgl_surat' => $tgl,
                'tgl_terima' => $tgl,
                'asal_surat' => 'Pengirim FW',
                'judul' => 'Dokumen ' . $nomor,
                'kode_klasifikasi' => 'PR.01.02',
                'file_path' => $stored,
                'visibility' => 'public',
                'waktu_retensi' => '1 Tahun',
            ], $userId);
            $createdDocs[] = $id;
            return $id;
        };

        $d1 = $mkDoc('FW-001/2099', '2020-01-05');
        $d2 = $mkDoc('FW-002/2099', '2020-01-10');
        $d3 = $mkDoc('FW-003/2099', '2025-03-01');
        assertTrue($berkasModel->assignDoc($bA, $d1), 'assign d1');
        assertTrue($berkasModel->assignDoc($bA, $d2), 'assign d2');
        assertTrue($berkasModel->reorderItems($bA, [$d2, $d1]), 'manual reorder [d2, d1]');
        $berkasModel->recalculateMeta($pdo, $bA, false);
        $d2Order = (int) $pdo->query("SELECT no_item_arsip FROM documents WHERE id_doc = {$d2}")->fetchColumn();
        $d1Order = (int) $pdo->query("SELECT no_item_arsip FROM documents WHERE id_doc = {$d1}")->fetchColumn();
        assertSame(1, $d2Order, 'recalculateMeta must preserve manual order (d2 first)');
        assertSame(2, $d1Order, 'recalculateMeta must preserve manual order (d1 second)');

        // 5. countUnfiledDocs() counts d3 accurately before filing
        $unfiledBefore = $berkasModel->countUnfiledDocs(['tahun' => 2025]);
        assertTrue($unfiledBefore >= 1, 'countUnfiledDocs(2025) must count unfiled d3');

        // 6. extendRetention('Permanen') on open berkas closes it & sets status_penyusutan='permanen'
        assertTrue($berkasModel->assignDoc($bB, $d3), 'assign d3 to bB');
        assertTrue($retService->extendRetention($d3, 'Permanen'), 'extendRetention Permanen on open berkas');
        $bBRow = $berkasModel->find($bB);
        assertSame('tertutup', (string) $bBRow['status_berkas'], 'Open berkas extended to Permanen must close');
        assertSame('permanen', (string) $bBRow['status_penyusutan'], 'status_penyusutan must become permanen');
        assertSame('permanen', RetentionService::displayStatusMeta($bBRow)['code'], 'displayStatusMeta must return permanen');

        // Loose doc extended away from Permanen resets nasib_akhir
        assertTrue($berkasModel->removeDoc($d3), 'detach d3');
        assertTrue($retService->extendRetention($d3, '2 Tahun'), 'extend loose doc away from Permanen');
        $d3Nasib = (string) $pdo->query("SELECT nasib_akhir FROM documents WHERE id_doc = {$d3}")->fetchColumn();
        assertSame('musnah', $d3Nasib, 'Loose doc extended away from Permanen must clear nasib_akhir=permanen');

        // 7. Full musnah terminal lock on assignDoc source, removeDoc, reorderItems, DocumentModel::update, recalculateMeta, and purgeMusnahFiles missing count
        assertTrue($berkasModel->setPenyusutan($bA, 'musnah'), 'transition bA to musnah');
        $threw = static function (callable $fn): bool {
            try {
                $fn();
                return false;
            } catch (InvalidArgumentException) {
                return true;
            }
        };
        assertTrue($threw(static fn () => $berkasModel->assignDoc($bB, $d1)), 'assignDoc must reject moving item out of musnah');
        assertTrue($threw(static fn () => $berkasModel->removeDoc($d1)), 'removeDoc must reject detaching item from musnah');
        assertTrue($threw(static fn () => $berkasModel->reorderItems($bA, [$d1, $d2])), 'reorderItems must reject musnah berkas');
        assertTrue($threw(static fn () => $docModel->update($d1, ['judul' => 'Ubah Terlarang'])), 'DocumentModel::update must reject doc inside musnah berkas');

        // recalculateMeta must be a strict no-op on musnah
        $pdo->prepare("UPDATE arsip_berkas SET skkaad = 'Rahasia' WHERE id_berkas = ?")->execute([$bA]);
        $berkasModel->recalculateMeta($pdo, $bA, false);
        assertSame('Rahasia', (string) $pdo->query("SELECT skkaad FROM arsip_berkas WHERE id_berkas = {$bA}")->fetchColumn(), 'recalculateMeta must not mutate musnah berkas');

        // purgeMusnahFiles returns 0 when file already missing on disk
        $pdo->prepare("UPDATE documents SET file_path = 'missing_fw_nonexistent.pdf' WHERE id_doc = ?")->execute([$d2]);
        $oldFileD1 = (string) $pdo->query("SELECT file_path FROM documents WHERE id_doc = {$d1}")->fetchColumn();
        if ($oldFileD1 !== '') {
            DocumentModel::safeUnlinkDocFiles($oldFileD1);
        }
        $purgedCount = $berkasModel->purgeMusnahFiles($bA);
        assertSame(0, $purgedCount, 'purgeMusnahFiles must return 0 when physical files do not exist');

        // 8. disahkan BA prevents setPenyusutan reverting dipindahkan -> aktif/inaktif/usul_pindah
        $bC = $berkasModel->create([
            'tahun_berkas' => 2099,
            'kode_klasifikasi' => 'PR.01.02',
            'judul_berkas' => 'FW Berkas C BA',
            'tgl_mulai_berkas' => '2020-01-01',
            'status_berkas' => 'tertutup',
            'tgl_tutup_berkas' => '2020-01-01',
            'retensi_aktif_tahun' => 1,
            'retensi_inaktif_tahun' => 5,
            'retensi_aktif_pemicu' => 'sejak_diciptakan',
            'nasib_akhir' => 'musnah',
        ], $userId);
        $createdBerkas[] = $bC;
        $baId = $pemModel->create([
            'nomor_ba' => 'BA-FW-2099',
            'tgl_pemindahan' => '2026-12-29',
            'tahun_pelaporan' => 2026,
            'pihak_pertama_nama' => 'P1 FW',
            'pihak_pertama_jabatan' => 'Jab1',
            'pihak_kedua_nama' => 'P2 FW',
            'pihak_kedua_jabatan' => 'Jab2',
        ], [$bC], $userId);
        $createdBa[] = $baId;
        assertTrue($pemModel->sahkan($baId), 'sahkan BA FW');
        foreach (['aktif', 'inaktif', 'usul_pindah'] as $badTarget) {
            assertTrue($threw(static fn () => $berkasModel->setPenyusutan($bC, $badTarget)), "setPenyusutan must block reverting disahkan BA berkas to {$badTarget}");
        }

        // 9. UI hygiene check: laporan.php has no raw SQL snippet & berkas_detail locks musnah controls
        $lapSrc = (string) file_get_contents(SARSIP_ROOT . '/views/arsip/laporan.php');
        assertTrue(!str_contains($lapSrc, 'id_berkas IS NULL'), 'views/arsip/laporan.php must not show raw SQL snippet');
        $detailSrc = (string) file_get_contents(SARSIP_ROOT . '/views/arsip/berkas_detail.php');
        assertTrue(str_contains($detailSrc, 'Terkunci (Musnah)'), 'views/arsip/berkas_detail.php must render locked label for musnah items');
    } finally {
        if ($tmpXlsx !== null && is_file($tmpXlsx)) {
            @unlink($tmpXlsx);
        }
        foreach ($createdDocs as $did) {
            $fp = (string) ($pdo->query("SELECT file_path FROM documents WHERE id_doc = {$did}")->fetchColumn() ?: '');
            if ($fp !== '') {
                DocumentModel::safeUnlinkDocFiles($fp);
            }
            $pdo->prepare('DELETE FROM documents WHERE id_doc = ?')->execute([$did]);
        }
        foreach ($createdBerkas as $bid) {
            $pdo->prepare('UPDATE arsip_berkas SET id_pemindahan = NULL WHERE id_berkas = ?')->execute([$bid]);
            $pdo->prepare('DELETE FROM arsip_pemindahan_detail WHERE id_berkas = ?')->execute([$bid]);
            $pdo->prepare('DELETE FROM arsip_berkas WHERE id_berkas = ?')->execute([$bid]);
        }
        foreach ($createdBa as $baDel) {
            $pdo->prepare('DELETE FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ?')->execute(['arsip_ba_pemindahan', $baDel]);
            $pdo->prepare('DELETE FROM arsip_pemindahan WHERE id_pemindahan = ?')->execute([$baDel]);
        }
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
