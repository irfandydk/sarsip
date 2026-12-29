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
    assertTrue(class_exists('DokumenAcuanModel'), 'DokumenAcuanModel must exist');
    assertSame('master_jra', DokumenAcuanModel::MODUL_MASTER_JRA, 'DokumenAcuanModel::MODUL_MASTER_JRA');
    assertTrue(in_array('master_jra', DokumenAcuanModel::MODUL_LIST, true), 'MODUL_LIST must include master_jra');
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

    // Verify no hardcoded personal name/HP or employee IDs in defaults on fresh schema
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
    assertSame(null, $orig['arsip_ttd_menyetujui_pegawai_id'], 'Default arsip_ttd_menyetujui_pegawai_id must be null');
    assertSame(null, $orig['arsip_ttd_petugas_pegawai_id'], 'Default arsip_ttd_petugas_pegawai_id must be null');
    assertSame(null, $orig['arsip_ttd_mengetahui_pegawai_id'], 'Default arsip_ttd_mengetahui_pegawai_id must be null');
    assertTrue(trim((string) ($orig['aski_narahubung_nama'] ?? '')) === '', 'Default aski_narahubung_nama must be empty');
    assertTrue(trim((string) ($orig['aski_narahubung_hp'] ?? '')) === '', 'Default aski_narahubung_hp must be empty');

    $pdo = Database::pdo();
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
        $restore = [];
        foreach ($newCols as $col) {
            $restore[$col] = $orig[$col];
        }
        $model->update($restore);
    }
};

$tests['test_phase1_backfill_id_doc_709'] = static function (): void {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT * FROM documents WHERE id_doc = 709 LIMIT 1');
    $stmt->execute();
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($doc), 'Real document id_doc=709 must still exist');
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
