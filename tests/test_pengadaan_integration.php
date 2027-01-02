<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/bootstrap.php';

foreach ([
    '/helpers/AuthHelper.php',
    '/helpers/NumberingHelper.php',
    '/models/PejabatModel.php',
    '/models/UserModel.php',
    '/models/AppSettingModel.php',
    '/models/PenomoranModel.php',
    '/controllers/DashboardController.php',
    '/controllers/PenomoranController.php',
    '/helpers/PengadaanTextRuns.php',
    '/helpers/DocStyleHelper.php',
    '/models/DocumentCanvasModel.php',
    '/models/PengadaanTemplateModel.php',
    '/services/DocumentCanvasService.php',
    '/services/WordExportService.php',
    '/services/canvas/PengadaanCanvasBuilder.php',
    '/services/word/PengadaanWordBuilder.php',
    '/services/PengadaanZipService.php',
    '/controllers/DocCanvasApiController.php',
    '/services/PengadaanCalculationService.php',
    '/services/PengadaanKategoriService.php',
    '/services/PengadaanPenomoranService.php',
    '/models/PengadaanRekananModel.php',
    '/controllers/FileViewController.php',
    '/controllers/PengadaanPenyediaController.php',
    '/models/PengadaanKontrakModel.php',
    '/controllers/PengadaanKontrakController.php',
    '/models/PengadaanDokumenModel.php',
    '/models/PengadaanDokumentasiModel.php',
    '/controllers/PengadaanArsipController.php',
    '/controllers/PengadaanDokumentasiController.php',
    '/services/PengadaanPanduanService.php',
    '/controllers/PengadaanDashboardController.php',
    '/controllers/PengadaanReferensiController.php',
    '/controllers/PengadaanTemplateController.php',
    '/controllers/LaporanPengadaanController.php',
] as $rel) {
    $abs = SARSIP_ROOT . $rel;
    if (is_file($abs)) {
        require_once $abs;
    }
}

$tests = [];


/**
 * Fixture terisolasi pengganti data live SPK-02 (tahun 2098) agar suite tidak
 * bergantung pada data yang bisa di-soft-delete. Dibersihkan otomatis saat shutdown.
 */
function spk02_fixture(PDO $pdo): array
{
    if (isset($GLOBALS['__spk02_fixture']) && is_array($GLOBALS['__spk02_fixture'])) {
        return $GLOBALS['__spk02_fixture'];
    }
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkRow = $pdo->query("SELECT p.id_pejabat FROM pejabat p LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai WHERE COALESCE(NULLIF(pg.nip,''), p.nip) = '197607282009121004' LIMIT 1")->fetchColumn();
    $ppkId = (int) ($ppkRow ?: ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0));
    if ($ppkId <= 0) {
        throw new RuntimeException('Fixture SPK-02 membutuhkan minimal 1 pejabat.');
    }
    $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, npwp, alamat) VALUES ('PT. Fixture SPK02', 'Direktur Fixture', '0099887766554433', 'Kendari')")->execute();
    $rekId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO pengadaan_rekanan_dokumen (id_rekanan, jenis_dokumen, nomor_dokumen, tanggal_dokumen, file_path) VALUES (?, 'NIB', 'NIB-FIXTURE-2098', '2098-01-01', NULL)")->execute([$rekId]);

    $nomorKontrak = 'SPK-02/PL.04.03/XI/SARKDI-2026';
    $pdo->prepare(
        "INSERT INTO pengadaan_kontrak
            (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan, metode_pemilihan,
             jenis_kontrak, bentuk_kontrak, cara_pembayaran, jumlah_termin, tgl_mulai, tgl_selesai, waktu_pelaksanaan,
             nilai_kontrak, dpp, ppn)
         VALUES (?, ?, ?, '2098-11-15', 'Paket Fixture SPK-02', 'jasa_lainnya', 'pengadaan_langsung',
             'Lumsum', 'SPK', 'sekaligus', 1, '2098-11-16', '2098-12-15', 30,
             111000000, 100000000, 11000000)"
    )->execute([$rekId, $ppkId, $nomorKontrak]);
    $konId = (int) $pdo->lastInsertId();

    for ($i = 1; $i <= 16; $i++) {
        $pdo->prepare("INSERT INTO pengadaan_kontrak_item (id_kontrak, no_urut, nama_item, spesifikasi, volume, satuan, harga_satuan, total_harga)
                       VALUES (?, ?, ?, 'Spesifikasi fixture', 1, 'Unit', 6250000, 6250000)")
            ->execute([$konId, $i, 'Item Fixture #' . $i]);
    }

    $codesNum = ['UPL', 'BAKN', 'BAHPL', 'SPPBJ', 'SPK', 'SPMK', 'BAPP', 'BAST', 'BAP'];
    $codesNon = ['KAK', 'HPS', 'SSUK', 'SSKK'];
    $penIds = [];
    $seq = 1;
    foreach ($codesNum as $code) {
        $pdo->prepare("INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat, created_by)
                       VALUES (?, '2097-11-15', ?, 'PT. Fixture SPK02', 'Surat Keluar', 'PL.04.03', ?, 'sudah', 'B', ?)")
            ->execute(['FIX-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT) . '/' . $code, 'Fixture ' . $code, $seq, $adminId]);
        $penIds[$code] = (int) $pdo->lastInsertId();
        $seq++;
    }
    $pdo->prepare('UPDATE pengadaan_kontrak SET id_penomoran = ? WHERE id_kontrak = ?')->execute([$penIds['SPK'], $konId]);

    foreach ($codesNum as $code) {
        $pdo->prepare("INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, id_penomoran)
                       VALUES (?, ?, ?, '2098-11-15', ?)")
            ->execute([$konId, $code, 'FIX-' . str_pad((string) (array_search($code, $codesNum, true) + 1), 3, '0', STR_PAD_LEFT) . '/' . $code, $penIds[$code]]);
    }
    foreach ($codesNon as $code) {
        $pdo->prepare("INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, id_penomoran)
                       VALUES (?, ?, NULL, '2098-11-15', NULL)")->execute([$konId, $code]);
    }

    $GLOBALS['__spk02_fixture'] = ['id_kontrak' => $konId, 'rekanan_id' => $rekId, 'penomoran_ids' => array_values($penIds)];
    return $GLOBALS['__spk02_fixture'];
}

register_shutdown_function(static function (): void {
    $fx = $GLOBALS['__spk02_fixture'] ?? null;
    if (!is_array($fx)) {
        return;
    }
    try {
        $pdo = Database::pdo();
        $konId = (int) ($fx['id_kontrak'] ?? 0);
        $rekId = (int) ($fx['rekanan_id'] ?? 0);
        $penIds = is_array($fx['penomoran_ids'] ?? null) ? $fx['penomoran_ids'] : [];
        if ($konId > 0) {
            foreach (['pengadaan_dokumen_riwayat', 'pengadaan_dokumen', 'pengadaan_dokumentasi', 'pengadaan_kontrak_item', 'pengadaan_kontrak_termin'] as $tb) {
                try { $pdo->prepare("DELETE FROM `{$tb}` WHERE id_kontrak = ?")->execute([$konId]); } catch (Throwable) {}
            }
            try { $pdo->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND doc_type LIKE 'pengadaan_%'")->execute([$konId]); } catch (Throwable) {}
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        if ($rekId > 0) {
            try { $pdo->prepare('DELETE FROM pengadaan_rekanan_dokumen WHERE id_rekanan = ?')->execute([$rekId]); } catch (Throwable) {}
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$rekId]);
        }
        if ($penIds !== []) {
            $in = implode(',', array_fill(0, count($penIds), '?'));
            $pdo->prepare("DELETE FROM penomoran_surat WHERE id_penomoran IN ({$in})")->execute($penIds);
        }
    } catch (Throwable) {
    }
});

$tests['test_role_pengadaan_config_and_routes'] = static function (): void {
    assertTrue(in_array('pengadaan', ROLES, true), "ROLES must contain 'pengadaan'");
    assertSame('Pengadaan Barang & Jasa', ROLE_LABELS['pengadaan'] ?? null, "ROLE_LABELS['pengadaan'] must match spec");

    $pdo = Database::pdo();
    $colType = strtolower((string) $pdo->query(
        "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'"
    )->fetchColumn());
    assertSame("enum('administrator','admin','kepegawaian','keuangan','pengadaan')", $colType, 'users.role ENUM must have 5 roles');

    $routes = require SARSIP_ROOT . '/config/routes.php';
    foreach ([
        ['page', 'data_pejabat'],
        ['page', 'penomoran_surat'],
        ['page', 'doc_canvas'],
        ['action', 'canvas_export_docx'],
        ['api', 'canvas_save'],
        ['api', 'canvas_reset'],
    ] as [$group, $key]) {
        $roles = $routes[$group][$key]['roles'] ?? [];
        assertTrue(in_array('pengadaan', $roles, true), "Route {$group}:{$key} must include role 'pengadaan'");
    }
};

$tests['test_migration_019_tables_collation_and_fks'] = static function (): void {
    $pdo = Database::pdo();
    $expectedTables = [
        'pengadaan_rekanan',
        'pengadaan_rekanan_dokumen',
        'pengadaan_kontrak',
        'pengadaan_kontrak_item',
        'pengadaan_kontrak_termin',
        'pengadaan_dokumen',
        'pengadaan_dokumen_riwayat',
        'pengadaan_dokumentasi',
        'pengadaan_template',
    ];

    $tblStmt = $pdo->prepare(
        'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    foreach ($expectedTables as $table) {
        $tblStmt->execute([$table]);
        $info = $tblStmt->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($info), "Table {$table} must exist");
        assertSame('InnoDB', (string) ($info['ENGINE'] ?? ''), "Table {$table} must use InnoDB");
        assertSame('utf8mb4_unicode_ci', (string) ($info['TABLE_COLLATION'] ?? ''), "Table {$table} must use utf8mb4_unicode_ci");
    }

    // Verify signed INT FK columns matching parent tables
    $fkChecks = [
        ['pengadaan_rekanan_dokumen', 'id_rekanan', 'pengadaan_rekanan', 'id_rekanan'],
        ['pengadaan_kontrak', 'id_rekanan', 'pengadaan_rekanan', 'id_rekanan'],
        ['pengadaan_kontrak', 'id_ppk', 'pejabat', 'id_pejabat'],
        ['pengadaan_kontrak', 'id_penomoran', 'penomoran_surat', 'id_penomoran'],
        ['pengadaan_kontrak_item', 'id_kontrak', 'pengadaan_kontrak', 'id_kontrak'],
        ['pengadaan_kontrak_termin', 'id_kontrak', 'pengadaan_kontrak', 'id_kontrak'],
        ['pengadaan_dokumen', 'id_kontrak', 'pengadaan_kontrak', 'id_kontrak'],
        ['pengadaan_dokumen', 'id_termin', 'pengadaan_kontrak_termin', 'id_termin'],
        ['pengadaan_dokumen', 'id_penomoran', 'penomoran_surat', 'id_penomoran'],
        ['pengadaan_dokumen_riwayat', 'id_kontrak', 'pengadaan_kontrak', 'id_kontrak'],
        ['pengadaan_dokumentasi', 'id_kontrak', 'pengadaan_kontrak', 'id_kontrak'],
    ];
    $colStmt = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $fkStmt = $pdo->prepare(
        'SELECT REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
         FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL'
    );
    foreach ($fkChecks as [$table, $col, $refTable, $refCol]) {
        $colStmt->execute([$table, $col]);
        $colType = strtolower((string) $colStmt->fetchColumn());
        assertSame('int', $colType, "FK column {$table}.{$col} must be signed int, got {$colType}");

        $fkStmt->execute([$table, $col]);
        $fk = $fkStmt->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($fk), "FK constraint on {$table}.{$col} must exist");
        assertSame($refTable, (string) ($fk['REFERENCED_TABLE_NAME'] ?? ''), "{$table}.{$col} must reference {$refTable}");
        assertSame($refCol, (string) ($fk['REFERENCED_COLUMN_NAME'] ?? ''), "{$table}.{$col} must reference {$refCol}");
    }

    // Verify no triggers/procedures/events introduced
    $trigCount = (int) $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE LIKE 'pengadaan_%'")->fetchColumn();
    assertSame(0, $trigCount, 'No triggers allowed on pengadaan_* tables');
};

$tests['test_pejabat_satker_options_helpers_and_reference_guard'] = static function (): void {
    assertTrue(
        in_array('Pejabat Pengadaan', PejabatModel::JABATAN_KEUANGAN_OPTIONS, true),
        "PejabatModel::JABATAN_KEUANGAN_OPTIONS must include 'Pejabat Pengadaan'"
    );

    $pdo = Database::pdo();
    $model = new PejabatModel($pdo);

    $ppkRows = $model->findPpkCandidates();
    assertTrue(is_array($ppkRows), 'findPpkCandidates() must return an array');
    foreach ($ppkRows as $row) {
        $jab = (string) ($row['jabatan_pengelola_keuangan'] ?? '');
        assertTrue(
            in_array($jab, ['Pejabat Pembuat Komitmen', 'Kuasa Pengguna Anggaran'], true),
            "findPpkCandidates() returned unexpected role '{$jab}'"
        );
        assertSame('yes', (string) ($row['is_active'] ?? ''), 'findPpkCandidates() must return active rows only by default');
    }

    $tmpPejId = 0;
    $tmpRekId = 0;
    $tmpKonId = 0;
    try {
        $tmpPejId = $model->create([
            'nama_lengkap' => '__TEST_PP_USER__',
            'jabatan' => 'Staff Uji',
            'jabatan_pengelola_keuangan' => 'Pejabat Pengadaan',
            'is_active' => 'yes',
        ]);
        $found = $model->findActiveByPeran('Pejabat Pengadaan');
        assertTrue(is_array($found) && (int) ($found['id_pejabat'] ?? 0) > 0, 'findActiveByPeran(Pejabat Pengadaan) must return active row');

        $model->update($tmpPejId, ['is_active' => 'no']);
        $included = $model->findPpkCandidates($tmpPejId);
        $includedIds = array_map(static fn (array $r): int => (int) ($r['id_pejabat'] ?? 0), $included);
        assertTrue(in_array($tmpPejId, $includedIds, true), 'findPpkCandidates($includePejabatId) must retain existing PPK row');

        // Test isReferenced() against pengadaan_kontrak.id_ppk
        assertSame(false, $model->isReferenced($tmpPejId), 'Fresh temp pejabat must not be referenced');
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('__TEST_REK__', '__TEST_DIR__')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO pengadaan_kontrak (id_rekanan, id_ppk, nama_pekerjaan) VALUES (?, ?, '__TEST_JOB__')")
            ->execute([$tmpRekId, $tmpPejId]);
        $tmpKonId = (int) $pdo->lastInsertId();
        assertSame(true, $model->isReferenced($tmpPejId), 'Pejabat referenced by pengadaan_kontrak.id_ppk must return true in isReferenced()');
    } finally {
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        if ($tmpPejId > 0) {
            $pdo->prepare('DELETE FROM pejabat WHERE id_pejabat = ?')->execute([$tmpPejId]);
        }
    }
};

$tests['test_sidebar_and_theme_pengadaan'] = static function (): void {
    $pdo = Database::pdo();
    $tempUserIds = [];
    $getRoleId = static function (string $role) use ($pdo, &$tempUserIds): int {
        $stmt = $pdo->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user ASC LIMIT 1');
        $stmt->execute([$role]);
        $foundId = (int) ($stmt->fetchColumn() ?: 0);
        if ($foundId <= 0) {
            $tmpUser = '__tmp_test_' . $role . '_' . bin2hex(random_bytes(3));
            $tmpHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
            $ins = $pdo->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
            $ins->execute([$tmpUser, $tmpHash, 'Temp ' . $role, $role]);
            $foundId = (int) $pdo->lastInsertId();
            $tempUserIds[] = $foundId;
        }
        return $foundId;
    };

    $renderSidebar = static function (string $role, array $get) use ($getRoleId): string {
        $uid = $getRoleId($role);
        AuthHelper::clearUserCache();
        $_SESSION['auth_user'] = ['id_user' => $uid, 'username' => 'uji_' . $role, 'nama_lengkap' => 'Uji', 'role' => $role];
        $_SESSION['role'] = $role;
        $_GET = $get;
        $settings = ['nama_aplikasi' => 'E-SAR'];
        ob_start();
        require SARSIP_ROOT . '/views/components/sidebar.php';
        return (string) ob_get_clean();
    };

    try {
        $adminHtml = $renderSidebar('administrator', ['page' => 'dashboard']);
        assertTrue(str_contains($adminHtml, 'data-sidebar-group="pengadaan"'), 'Sidebar must contain pengadaan group');
        assertTrue(str_contains($adminHtml, 'data-tone="pengadaan"'), 'Sidebar must use pengadaan tone');
        assertTrue(str_contains($adminHtml, 'Pengadaan Barang &amp; Jasa'), 'Sidebar must display Pengadaan Barang & Jasa');
        assertTrue(str_contains($adminHtml, 'Pejabat Satker'), 'Sidebar must rename data_pejabat to Pejabat Satker');
        assertTrue(!str_contains($adminHtml, 'Pejabat TTD'), 'Sidebar must not contain old Pejabat TTD label');
        assertTrue(str_contains($adminHtml, 'page=laporan_pengadaan'), 'Sidebar laporan group must include laporan_pengadaan');

        foreach ([
            'pengadaan_dashboard',
            'pengadaan_kontrak',
            'pengadaan_penyedia',
            'pengadaan_kelengkapan',
            'pengadaan_template',
        ] as $pg) {
            assertTrue(str_contains($adminHtml, 'page=' . $pg), "Sidebar must contain item '{$pg}'");
        }

        $pengHome = $renderSidebar('pengadaan', ['page' => 'dashboard']);
        assertTrue(!str_contains($pengHome, 'page=dashboard"'), 'pengadaan role must omit home dashboard link');
        assertTrue(str_contains($pengHome, 'page=penomoran_surat'), 'pengadaan role must see penomoran_surat');
        assertTrue(str_contains($pengHome, 'page=data_pejabat'), 'pengadaan role must see data_pejabat');
        assertTrue(
            preg_match('/href="[^"]*page=pengadaan_dashboard"[^>]*aria-current="page"/', $pengHome) === 1,
            'page=dashboard for pengadaan must highlight pengadaan_dashboard'
        );

        $tplCanvas = $renderSidebar('administrator', ['page' => 'doc_canvas', 'doc_type' => 'pengadaan_tpl']);
        assertTrue(
            preg_match('/href="[^"]*page=pengadaan_template"[^>]*aria-current="page"/', $tplCanvas) === 1,
            'doc_canvas pengadaan_tpl must highlight pengadaan_template'
        );
        $spkCanvas = $renderSidebar('administrator', ['page' => 'doc_canvas', 'doc_type' => 'pengadaan_spk']);
        assertTrue(
            preg_match('/href="[^"]*page=pengadaan_kontrak"[^>]*aria-current="page"/', $spkCanvas) === 1,
            'doc_canvas pengadaan_spk must highlight pengadaan_kontrak'
        );
    } finally {
        AuthHelper::clearUserCache();
        foreach ($tempUserIds as $tid) {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$tid]);
        }
    }

    $css = strtolower((string) file_get_contents(SARSIP_ROOT . '/assets/css/tailwind.css'));
    assertTrue(preg_match('/\[data-role="?pengadaan"?\]/', $css) === 1, "Compiled tailwind.css must contain [data-role=pengadaan]");
    assertTrue(preg_match('/\[data-tone="?pengadaan"?\]/', $css) === 1, "Compiled tailwind.css must contain [data-tone=pengadaan]");
    foreach (['#15803d', '#166534', '#4ade80', '#3d7253', '#86efac'] as $tok) {
        assertTrue(str_contains($css, $tok), "Compiled tailwind.css must contain '{$tok}'");
    }
};

$tests['test_pengadaan_text_runs_helper'] = static function (): void {
    assertTrue(class_exists('PengadaanTextRuns'), 'PengadaanTextRuns class must exist');

    $dirty = "\u{202D}0023346455811000\u{202C}\u{200B}\u{200C}\u{200D}\u{200E}\u{200F}\u{202A}\u{202B}\u{202E}\u{2060}\u{206F}\u{FEFF}";
    assertSame('0023346455811000', PengadaanTextRuns::stripInvisible($dirty), 'stripInvisible() must strip all zero-width and bidi marks');
    assertSame('Biasa 123', PengadaanTextRuns::stripInvisible('Biasa 123'), 'stripInvisible() must leave normal text intact');

    $runs = PengadaanTextRuns::split('A **bold** B');
    assertSame([
        ['text' => 'A ', 'bold' => false],
        ['text' => 'bold', 'bold' => true],
        ['text' => ' B', 'bold' => false],
    ], $runs, 'split() must return 3 typed runs for mixed bold text');

    assertSame([['text' => 'plain', 'bold' => false]], PengadaanTextRuns::split('plain'), 'split() plain text');
    assertSame([['text' => 'all bold', 'bold' => true]], PengadaanTextRuns::split('**all bold**'), 'split() all bold');
    assertSame([], PengadaanTextRuns::split(''), 'split() empty string returns []');
    assertSame([['text' => 'unclosed **text', 'bold' => false]], PengadaanTextRuns::split('unclosed **text'), 'split() preserves unclosed markers safely');

    $multi = PengadaanTextRuns::split('Nilai **Rp100** dan **PPN 12%**.');
    assertSame(5, count($multi), 'split() multiple bold segments');
    foreach ($multi as $r) {
        assertTrue(!str_contains($r['text'], '**'), 'Matched bold runs must not contain raw ** delimiters');
    }
};

$tests['test_pengadaan_templates_seed_contract'] = static function (): void {
    $seedPath = SARSIP_ROOT . '/database/seeds/pengadaan_templates_data.php';
    assertTrue(is_file($seedPath), 'database/seeds/pengadaan_templates_data.php must exist');

    $rawSource = (string) file_get_contents($seedPath);
    assertTrue(!str_contains($rawSource, '/Users/irfandydk/antigravity/pengadaan'), 'Seed file must not reference old pengadaan repo path');
    assertTrue(!str_contains($rawSource, 'kop_surat.png'), 'Seed file must not reference kop_surat.png');
    assertTrue(!str_contains($rawSource, '${'), 'Seed file must contain zero ${...} tokens');

    $templates = require $seedPath;
    assertTrue(is_array($templates), 'Seed file must return an array');
    assertSame(44, count($templates), 'Seed file must return exactly 44 templates');

    $expectedCounts = [
        'KAK' => 4, 'HPS' => 1, 'UPL' => 1, 'SPES' => 2, 'BAKN' => 1,
        'BAHPL' => 1, 'SPPBJ' => 1, 'SPK' => 4, 'PERJ' => 4, 'KWT' => 2,
        'SSUK' => 4, 'SSKK' => 4, 'SPMK' => 1, 'BAPLK' => 1, 'BARP' => 2,
        'BAPP' => 4, 'BAST' => 3, 'LPP' => 2, 'BAP' => 1, 'BASTA' => 1,
    ];
    $allowedTypes = [
        'kop', 'judul', 'kepala_surat', 'tujuan', 'subjudul', 'pasal', 'paragraf',
        'kv_table', 'info_box_table', 'daftar', 'ketentuan_tab', 'data_table',
        'ssuk_clauses', 'sskk_table', 'kuitansi_header', 'foto_grid',
        'tanda_tangan', 'tembusan', 'page_break',
    ];
    $actualCounts = [];
    $seenKeys = [];

    foreach ($templates as $idx => $tpl) {
        $kode = (string) ($tpl['kode_dokumen'] ?? '');
        $kat = (string) ($tpl['kategori'] ?? '');
        $label = "{$kode}:{$kat} (#{$idx})";
        assertTrue($kode !== '' && $kat !== '', "Template {$label} must have kode_dokumen and kategori");
        assertTrue(!isset($seenKeys["{$kode}:{$kat}"]), "Duplicate template key {$label}");
        $seenKeys["{$kode}:{$kat}"] = true;
        $actualCounts[$kode] = ($actualCounts[$kode] ?? 0) + 1;

        foreach (['nama_dokumen', 'fase', 'urutan', 'is_numbered', 'orientation', 'use_kop', 'blocks'] as $reqKey) {
            assertTrue(array_key_exists($reqKey, $tpl), "Template {$label} missing key {$reqKey}");
        }
        $useKop = (int) $tpl['use_kop'];
        $expectedKop = in_array($kode, ['SSUK', 'SSKK'], true) ? 0 : 1;
        assertSame($expectedKop, $useKop, "Template {$label} use_kop must be {$expectedKop}");
        assertTrue(is_array($tpl['blocks']) && count($tpl['blocks']) > 0, "Template {$label} blocks must be non-empty array");

        $blockIds = [];
        $hasKop = false;
        foreach ($tpl['blocks'] as $bIdx => $block) {
            $bId = (string) ($block['id'] ?? '');
            $bType = (string) ($block['type'] ?? '');
            assertTrue($bId !== '', "Block #{$bIdx} in {$label} must have non-empty id");
            assertTrue(!isset($blockIds[$bId]), "Duplicate block id '{$bId}' in {$label}");
            $blockIds[$bId] = true;
            assertTrue(in_array($bType, $allowedTypes, true), "Disallowed block type '{$bType}' in {$label}");
            if ($bType === 'kop') {
                $hasKop = true;
            }
        }
        assertSame($expectedKop === 1, $hasKop, "Template {$label} kop block presence must match use_kop");

        $encoded = json_encode($tpl['blocks'], JSON_UNESCAPED_UNICODE);
        assertTrue(is_string($encoded) && !str_contains($encoded, '${'), "Template {$label} JSON must contain zero \${ tokens");
    }

    ksort($expectedCounts);
    ksort($actualCounts);
    assertSame($expectedCounts, $actualCounts, 'Template counts per kode_dokumen must match Spec §5.5 verbatim');
};

$tests['test_pengadaan_seed_summary_colspan_and_token_casing'] = static function (): void {
    $templates = require SARSIP_ROOT . '/database/seeds/pengadaan_templates_data.php';
    $tokensByLower = [];
    $checkedSummaryRows = 0;

    foreach ($templates as $tpl) {
        $label = $tpl['kode_dokumen'] . ':' . $tpl['kategori'];
        $encoded = (string) json_encode($tpl['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        preg_match_all('/\{\{([^}]+)\}\}/', $encoded, $m);
        foreach ($m[1] as $tok) {
            $lower = strtolower($tok);
            $tokensByLower[$lower][$tok] = true;
            assertSame($lower, $tok, "Token {{{$tok}}} in {$label} must use canonical lowercase casing");
        }

        foreach ($tpl['blocks'] as $block) {
            if (($block['type'] ?? '') !== 'data_table' || empty($block['summary_rows'])) {
                continue;
            }
            $colCount = count($block['columns']);
            $bId = (string) $block['id'];
            foreach ($block['summary_rows'] as $sIdx => $sr) {
                $checkedSummaryRows++;
                foreach (['colspan', 'value_colspan', 'trailing_empty'] as $key) {
                    assertTrue(array_key_exists($key, $sr) && is_int($sr[$key]), "{$label} {$bId} summary[{$sIdx}] missing integer {$key}");
                }
                assertSame(
                    $colCount,
                    $sr['colspan'] + $sr['value_colspan'] + $sr['trailing_empty'],
                    "{$label} {$bId} summary[{$sIdx}] spans must sum to column count {$colCount}"
                );
                if ($tpl['kode_dokumen'] === 'HPS' && $bId === 'tbl_09') {
                    assertSame(5, $sr['colspan'], 'HPS tbl_09 colspan must be 5');
                    assertSame(1, $sr['value_colspan'], 'HPS tbl_09 value_colspan must be 1');
                    assertSame(1, $sr['trailing_empty'], 'HPS tbl_09 trailing_empty must be 1');
                }
                if ($tpl['kode_dokumen'] === 'BAKN' && $bId === 'tbl_32') {
                    assertSame(2, $sr['colspan'], 'BAKN tbl_32 colspan must be 2');
                    assertSame(3, $sr['value_colspan'], 'BAKN tbl_32 value_colspan must be 3');
                    assertSame(0, $sr['trailing_empty'], 'BAKN tbl_32 trailing_empty must be 0');
                }
            }
        }
    }

    assertSame(55, $checkedSummaryRows, 'All 55 summary_rows across the 44 templates must be checked');
    foreach ($tokensByLower as $lower => $variants) {
        assertSame(1, count($variants), "Case-insensitive token collision for '{$lower}': " . implode(' vs ', array_keys($variants)));
    }
    assertTrue(isset($tokensByLower['tgl_hps']), 'Canonical lowercase token tgl_hps must exist');
    assertTrue(isset($tokensByLower['nomor_bahpl']), 'Canonical lowercase token nomor_bahpl must exist');
    assertTrue(isset($tokensByLower['tgl_bahpl']), 'Canonical lowercase token tgl_bahpl must exist');
    assertTrue(isset($tokensByLower['nomor_spes']), 'Canonical lowercase token nomor_spes must exist');
    assertTrue(isset($tokensByLower['tgl_spes']), 'Canonical lowercase token tgl_spes must exist');

    // Live DB pengadaan_template rows must match seed default_blocks_json (blocks_json may reflect PerLKPP 3/2026 updates)
    $pdo = Database::pdo();
    $sel = $pdo->prepare("SELECT blocks_json, default_blocks_json FROM pengadaan_template WHERE kode_dokumen = ? AND kategori = ? AND modul = 'pengadaan' LIMIT 1");
    foreach ($templates as $tpl) {
        $expectedJson = json_encode($tpl['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $sel->execute([$tpl['kode_dokumen'], $tpl['kategori']]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($row), "DB row {$tpl['kode_dokumen']}:{$tpl['kategori']} must exist");
        assertSame($expectedJson, (string) $row['default_blocks_json'], "DB default_blocks_json mismatch for {$tpl['kode_dokumen']}:{$tpl['kategori']}");
        $decodedBlocks = json_decode((string) $row['blocks_json'], true);
        assertTrue(is_array($decodedBlocks) && $decodedBlocks !== [], "DB blocks_json must be valid non-empty JSON for {$tpl['kode_dokumen']}:{$tpl['kategori']}");
    }
};

$tests['test_migration_020_seeded_defaults_and_active_data'] = static function (): void {
    $pdo = Database::pdo();

    // 1. User pengadaan / Kendari2026
    $u = $pdo->prepare("SELECT role, password FROM users WHERE username = 'pengadaan' LIMIT 1");
    $u->execute();
    $userRow = $u->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($userRow), "Seeded user 'pengadaan' must exist");
    assertSame('pengadaan', (string) $userRow['role'], "User 'pengadaan' must have role 'pengadaan'");
    assertTrue(password_verify('Kendari2026', (string) $userRow['password']), "User 'pengadaan' password must verify against 'Kendari2026'");

    // 2. USMAN S.Sos., M.M. as Pejabat Pengadaan
    $p = $pdo->prepare("SELECT id_pegawai, nama_lengkap, jabatan_pengelola_keuangan, is_active FROM pejabat WHERE nip = '198010102006041002' LIMIT 1");
    $p->execute();
    $pejRow = $p->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pejRow), 'USMAN (NIP 198010102006041002) must be registered in pejabat');
    assertSame('Pejabat Pengadaan', (string) $pejRow['jabatan_pengelola_keuangan'], 'USMAN must have jabatan_pengelola_keuangan = Pejabat Pengadaan');
    assertSame('yes', (string) $pejRow['is_active'], 'USMAN must be active in pejabat');

    // 3. 10 new master_jenis_naskah rows + no duplicate Surat Keluar / B
    $expectedJenis = ['BA', 'SPES', 'SPPBJ', 'SPK', 'PERJ', 'SPMK', 'BAPP', 'BAST', 'KWT', 'BAP'];
    $jStmt = $pdo->prepare('SELECT COUNT(*) FROM master_jenis_naskah WHERE kode_jenis = ?');
    foreach ($expectedJenis as $kj) {
        $jStmt->execute([$kj]);
        assertSame(1, (int) $jStmt->fetchColumn(), "master_jenis_naskah must contain exactly 1 row for kode_jenis='{$kj}'");
    }
    $bCount = (int) $pdo->query("SELECT COUNT(*) FROM master_jenis_naskah WHERE nama_jenis = 'Surat Keluar' OR kode_jenis = 'B'")->fetchColumn();
    assertSame(1, $bCount, 'Existing Surat Keluar / B row must not be duplicated');

    // 4. >= 44 pengadaan_template rows for modul='pengadaan' (46 with PerLKPP 3/2026 SPP + BAST_KPA)
    $tplCount = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_template WHERE modul = 'pengadaan'")->fetchColumn();
    assertTrue($tplCount >= 44, "pengadaan_template (modul='pengadaan') must contain >= 44 rows (got {$tplCount})");

    // 5. Migrated rekanan (3) + clean NPWP for CV. Mitra Persada
    $rekCount = (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_rekanan')->fetchColumn();
    assertSame(3, $rekCount, 'pengadaan_rekanan must contain 3 migrated rows');
    $mp = $pdo->query("SELECT npwp FROM pengadaan_rekanan WHERE nama_perusahaan = 'CV. Mitra Persada' LIMIT 1")->fetchColumn();
    assertSame('0023346455811000', (string) $mp, 'CV. Mitra Persada NPWP must have zero invisible/bidi characters');
    assertSame(16, strlen((string) $mp), 'CV. Mitra Persada NPWP byte length must be 16 ASCII bytes');

    // 6. Dokumen legalitas rekanan (fixture terisolasi; file_path NULL untuk arsip fisik hilang)
    spk02_fixture($pdo);
    $rd = $pdo->query("SELECT jenis_dokumen, file_path FROM pengadaan_rekanan_dokumen WHERE jenis_dokumen = 'NIB' AND file_path IS NULL LIMIT 1")->fetchAll(PDO::FETCH_ASSOC);
    assertSame(1, count($rd), 'pengadaan_rekanan_dokumen must contain a NIB row with NULL file_path');
    assertSame('NIB', (string) $rd[0]['jenis_dokumen'], 'Migrated rekanan dokumen must be NIB');
    assertSame(null, $rd[0]['file_path'], 'Missing physical PDF must be stored as file_path = NULL');

    // 7. SPK-02 exists with 16 items & 13 docs (9 linked to penomoran_surat 'sudah'); SPK-01 absent
    $spk01 = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_kontrak WHERE nomor_kontrak LIKE 'SPK-01%'")->fetchColumn();
    assertSame(0, $spk01, 'Soft-deleted SPK-01 must NOT be migrated');

    spk02_fixture($pdo);
    $kon = $pdo->query("SELECT k.id_kontrak, k.id_penomoran, COALESCE(NULLIF(pg.nip,''), p.nip) AS ppk_nip FROM pengadaan_kontrak k JOIN pejabat p ON p.id_pejabat = k.id_ppk LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai WHERE k.nomor_kontrak = 'SPK-02/PL.04.03/XI/SARKDI-2026' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($kon), 'Active SPK-02 must exist in pengadaan_kontrak');
    assertSame('197607282009121004', (string) $kon['ppk_nip'], 'SPK-02 id_ppk must map to NIP 197607282009121004 (Wahyudi)');
    assertTrue((int) ($kon['id_penomoran'] ?? 0) > 0, 'SPK-02 must link id_penomoran');

    $idKon = (int) $kon['id_kontrak'];
    $itemCnt = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_kontrak_item WHERE id_kontrak = {$idKon}")->fetchColumn();
    assertSame(16, $itemCnt, 'SPK-02 must have 16 migrated items');

    $docs = $pdo->query("SELECT kode_dokumen, id_penomoran, nomor_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$idKon}")->fetchAll(PDO::FETCH_ASSOC);
    assertSame(13, count($docs), 'SPK-02 must have 13 migrated documents');

    $numbered = array_filter($docs, static fn (array $d): bool => $d['nomor_dokumen'] !== null && $d['nomor_dokumen'] !== '');
    assertSame(9, count($numbered), 'SPK-02 must have 9 numbered documents');
    $pCheck = $pdo->prepare('SELECT status_terpakai, nomor_surat FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
    foreach ($numbered as $nd) {
        $idPen = (int) ($nd['id_penomoran'] ?? 0);
        assertTrue($idPen > 0, "Numbered doc {$nd['kode_dokumen']} must link to penomoran_surat");
        $pCheck->execute([$idPen]);
        $ps = $pCheck->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($ps), "Linked penomoran_surat #{$idPen} must exist");
        assertSame('sudah', (string) $ps['status_terpakai'], "Linked penomoran_surat #{$idPen} must have status_terpakai='sudah'");
        assertSame((string) $nd['nomor_dokumen'], (string) $ps['nomor_surat'], 'Migrated nomor_surat must match verbatim');
    }
};

$tests['test_migration_020_idempotency_preserves_custom_blocks'] = static function (): void {
    $pdo = Database::pdo();
    $migPath = SARSIP_ROOT . '/database/migrations/020_seed_pengadaan_defaults_and_migrate_data.php';
    assertTrue(is_file($migPath), 'Migration 020 file must exist');
    $runner = require $migPath;
    assertTrue(is_callable($runner), 'Migration 020 must return callable');

    $row = $pdo->query("SELECT id_template, blocks_json FROM pengadaan_template WHERE kode_dokumen = 'HPS' AND kategori = 'jasa_lainnya' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($row), 'HPS jasa_lainnya template must exist');
    $tplId = (int) $row['id_template'];
    $origBlocksJson = (string) $row['blocks_json'];

    $customBlocks = json_decode($origBlocksJson, true);
    $customBlocks[0]['_test_marker'] = 'preserved';
    $customJson = json_encode($customBlocks, JSON_UNESCAPED_UNICODE);

    $beforeCounts = [
        'tpl' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_template')->fetchColumn(),
        'rek' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_rekanan')->fetchColumn(),
        'kon' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_kontrak')->fetchColumn(),
        'itm' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_kontrak_item')->fetchColumn(),
        'dok' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_dokumen')->fetchColumn(),
        'pen' => (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn(),
        'jns' => (int) $pdo->query('SELECT COUNT(*) FROM master_jenis_naskah')->fetchColumn(),
    ];

    try {
        $pdo->prepare('UPDATE pengadaan_template SET blocks_json = ? WHERE id_template = ?')->execute([$customJson, $tplId]);
        $runner($pdo);

        $afterJson = (string) $pdo->query("SELECT blocks_json FROM pengadaan_template WHERE id_template = {$tplId}")->fetchColumn();
        assertSame($customJson, $afterJson, 'Re-running Migration 020 must NOT overwrite customized blocks_json');

        $afterCounts = [
            'tpl' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_template')->fetchColumn(),
            'rek' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_rekanan')->fetchColumn(),
            'kon' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_kontrak')->fetchColumn(),
            'itm' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_kontrak_item')->fetchColumn(),
            'dok' => (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_dokumen')->fetchColumn(),
            'pen' => (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn(),
            'jns' => (int) $pdo->query('SELECT COUNT(*) FROM master_jenis_naskah')->fetchColumn(),
        ];
        assertSame($beforeCounts, $afterCounts, 'Re-running Migration 020 must keep all table counts identical');
    } finally {
        $pdo->prepare('UPDATE pengadaan_template SET blocks_json = ? WHERE id_template = ?')->execute([$origBlocksJson, $tplId]);
    }
};

$tests['test_pengadaan_calculation_tax_pph_and_hps_items'] = static function (): void {
    assertTrue(class_exists('PengadaanCalculationService'), 'PengadaanCalculationService class must exist');

    // 1. Tax breakdown (11/12 * DPP * 12%) bottom-up & top-down within +-1 Rp
    $bottomUp = PengadaanCalculationService::calculateTaxBreakdown(0, 10000000);
    assertSame(10000000.0, (float) $bottomUp['dpp'], 'Bottom-up DPP preserved');
    assertSame(1100000.0, (float) $bottomUp['ppn'], 'Bottom-up PPN = round((11/12)*10M*0.12)');
    assertSame(11100000.0, (float) $bottomUp['nilai_kontrak'], 'Bottom-up total = DPP + PPN');

    $topDown = PengadaanCalculationService::calculateTaxBreakdown(11100000);
    assertTrue(abs($topDown['dpp'] - 10000000.0) <= 1.0, 'Top-down DPP within +-1 Rp');
    assertTrue(abs(($topDown['dpp'] + $topDown['ppn']) - 11100000.0) <= 0.001, 'Top-down DPP + PPN == nilai_kontrak');

    $oddTopDown = PengadaanCalculationService::calculateTaxBreakdown(123456789);
    assertSame(123456789.0, $oddTopDown['dpp'] + $oddTopDown['ppn'], 'Odd top-down must preserve exact kontrak total');
    $recheckPpn = round((11 / 12) * $oddTopDown['dpp'] * 0.12);
    assertTrue(abs($oddTopDown['ppn'] - $recheckPpn) <= 1.0, 'Odd top-down PPN within +-1 Rp of formula');

    // Explicit stale DPP/PPN mismatching nilai_kontrak recalculates top-down
    $stale = PengadaanCalculationService::calculateTaxBreakdown(11100000, 1000000, 110000);
    assertSame(10000000.0, $stale['dpp'], 'Stale DPP/PPN mismatching kontrak must recalculate top-down');

    // 2. Rupiah & number sanitization
    assertSame(1500000.0, PengadaanCalculationService::cleanRupiahInput('Rp 1.500.000,00'), 'cleanRupiahInput strips Rp and ,00');
    assertSame(25000.0, PengadaanCalculationService::cleanRupiahInput('IDR 25.000.50'), 'cleanRupiahInput strips IDR and .50');
    assertSame(1234567.0, PengadaanCalculationService::cleanRupiahInput('Rp1.234.567'), 'cleanRupiahInput keeps 3-digit thousand group');
    assertSame(2.5, PengadaanCalculationService::cleanNumberInput('2,5'), 'cleanNumberInput comma decimal');
    assertSame(1234.5, PengadaanCalculationService::cleanNumberInput('1.234,5'), 'cleanNumberInput dot thousand comma decimal');

    // 3. PPh 22 (barang) vs PPh 23 (non-barang)
    $pphBarang = PengadaanCalculationService::hitungPph(10000000.0, 'barang');
    assertSame('PPh Pasal 22', $pphBarang['jenis'], 'barang must use PPh Pasal 22');
    assertSame('1,5%', $pphBarang['tarif_label'], 'barang PPh label 1,5%');
    assertSame(150000, (int) $pphBarang['nilai_pph'], 'barang PPh = 1.5% of 10M');
    assertSame(9850000, (int) $pphBarang['nilai_bersih'], 'barang net = 9.85M');

    $pphJasa = PengadaanCalculationService::hitungPph(10000000.0, 'jasa_lainnya');
    assertSame('PPh Pasal 23', $pphJasa['jenis'], 'jasa_lainnya must use PPh Pasal 23');
    assertSame('2%', $pphJasa['tarif_label'], 'jasa_lainnya PPh label 2%');
    assertSame(200000, (int) $pphJasa['nilai_pph'], 'jasa_lainnya PPh = 2% of 10M');
    assertSame(9800000, (int) $pphJasa['nilai_bersih'], 'jasa_lainnya net = 9.8M');

    // 4. alokasiTahap, labelMilestone, angkaKeRomawi
    assertSame('IV', PengadaanCalculationService::angkaKeRomawi(4), 'angkaKeRomawi(4)');
    assertSame('XII', PengadaanCalculationService::angkaKeRomawi(12), 'angkaKeRomawi(12)');
    $tahap = PengadaanCalculationService::alokasiTahap(30, 'konstruksi');
    assertSame(5, count($tahap), 'alokasiTahap must return 5 stages');
    assertTrue(str_ends_with($tahap[4], '30'), 'Last stage must end at total days');
    assertSame('Prestasi Fisik Kumulatif 50%', PengadaanCalculationService::labelMilestone('Prestasi Fisik Tahap 1 (50%)', 50.0, false), 'Legacy label replaced');
    assertSame('Prestasi Fisik 100% & BAST Final', PengadaanCalculationService::labelMilestone('', 100.0, true), 'Final milestone label');
    assertSame('Custom Milestone', PengadaanCalculationService::labelMilestone('Custom Milestone', 50.0, false), 'Custom milestone preserved');

    // 5. Review Focus #3: 0 items fallback, 1-category flat, 2+ categories Roman headers + subtotals
    $kontrakBase = ['nama_pekerjaan' => 'Pengadaan Uji', 'kategori_pengadaan' => 'barang'];

    // 5a. 0 items (zero division-by-zero / warnings)
    $warnZero = [];
    set_error_handler(static function (int $no, string $str) use (&$warnZero): bool {
        $warnZero[] = "[{$no}] {$str}";
        return true;
    });
    try {
        $disp0 = PengadaanCalculationService::buildDisplayItemRows([], $kontrakBase, 10000000.0);
        $hps0 = PengadaanCalculationService::computeHpsAndNegotiation(5, $kontrakBase, [], 10000000.0, 1100000.0, 11100000.0);
    } finally {
        restore_error_handler();
    }
    assertSame([], $warnZero, '0-item calculation must emit zero PHP warnings/notices');
    assertSame(1, count($disp0), '0-item display rows must fallback to 1 package');
    assertSame('Paket', $disp0[0]['satuan'], '0-item fallback satuan must be Paket');
    assertSame('Rp10.000.000', $disp0[0]['total'], '0-item fallback total must equal DPP');
    assertSame(1, count($hps0['rows']), '0-item HPS must fallback to 1 package');
    $ratio0 = ($hps0['hps']['total'] - 11100000) / 11100000;
    assertTrue($ratio0 >= 0.085 && $ratio0 <= 0.12, "0-item HPS ratio {$ratio0} must be in 8.5%-12%");
    assertTrue($hps0['penawaran']['total'] > 11100000 && $hps0['penawaran']['total'] < $hps0['hps']['total'], 'Penawaran must lie between kontrak and HPS');
    assertSame(11100000, $hps0['negosiasi']['total'], 'Negosiasi total must equal nilai kontrak');
    foreach (['teknis', 'hps', 'penawaran', 'negosiasi', 'rekap'] as $tblKey) {
        assertTrue(isset($hps0['tables'][$tblKey]) && count($hps0['tables'][$tblKey]) > 0, "BAKN table dataset '{$tblKey}' must be non-empty");
    }

    // 5b. 1 category (flat)
    $items1Cat = [
        ['kategori' => 'Umum', 'nama_item' => 'Item A', 'spesifikasi' => 'Spek A', 'volume' => 2, 'satuan' => 'Unit', 'harga_satuan' => 2500000, 'total_harga' => 5000000],
        ['kategori' => 'Umum', 'nama_item' => 'Item B', 'spesifikasi' => 'Spek B', 'volume' => 4, 'satuan' => 'Buah', 'harga_satuan' => 1250000, 'total_harga' => 5000000],
        ['kategori' => 'Umum', 'nama_item' => 'Item C', 'spesifikasi' => 'Spek C', 'volume' => 5, 'satuan' => 'Set', 'harga_satuan' => 1000000, 'total_harga' => 5000000],
    ];
    $disp1 = PengadaanCalculationService::buildDisplayItemRows($items1Cat, $kontrakBase, 15000000.0);
    assertSame(3, count($disp1), '1-category items must stay flat (3 rows, no header/subtotal)');
    assertSame(['1', '2', '3'], array_column($disp1, 'no'), '1-category rows numbered 1..3');

    $hps1 = PengadaanCalculationService::computeHpsAndNegotiation(2, $kontrakBase, $items1Cat, 15000000.0, 1650000.0, 16650000.0);
    $itemRatios = [];
    foreach ($hps1['rows'] as $hr) {
        $r = ($hr['hps_sat_num'] - $hr['nego_sat_num']) / $hr['nego_sat_num'];
        assertTrue($r >= 0.085 && $r <= 0.12, "Per-item HPS ratio {$r} must be in 8.5%-12%");
        assertTrue(is_int($hr['hps_sat_num']) && is_int($hr['hps_tot_num']), 'HPS values must be rounded integers');
        $itemRatios[] = round($r, 4);
    }
    assertTrue(count(array_unique($itemRatios)) > 1, 'HPS markup ratios must be non-flat across items');

    // 5c. 2+ categories (Roman headers + subtotals)
    $itemsMulti = [
        ['kategori' => 'Perangkat', 'nama_item' => 'Laptop', 'spesifikasi' => 'i7', 'volume' => 1, 'satuan' => 'Unit', 'harga_satuan' => 10000000, 'total_harga' => 10000000],
        ['kategori' => 'Aksesoris', 'nama_item' => 'Mouse', 'spesifikasi' => 'Wireless', 'volume' => 2, 'satuan' => 'Unit', 'harga_satuan' => 250000, 'total_harga' => 500000],
    ];
    $dispMulti = PengadaanCalculationService::buildDisplayItemRows($itemsMulti, $kontrakBase, 10500000.0);
    assertSame(6, count($dispMulti), '2 categories with 1 item each must emit 6 rows (2 headers + 2 items + 2 subtotals)');
    assertSame('I.', $dispMulti[0]['no'], 'First category Roman header I.');
    assertSame('PERANGKAT', $dispMulti[0]['uraian'], 'First category header uppercased');
    assertSame('Subtotal Perangkat', $dispMulti[2]['uraian'], 'First category subtotal label');
    assertSame('Rp10.000.000', $dispMulti[2]['total'], 'First category subtotal value');
    assertSame('II.', $dispMulti[3]['no'], 'Second category Roman header II.');
    assertSame('Subtotal Aksesoris', $dispMulti[5]['uraian'], 'Second category subtotal label');
    assertSame('Rp500.000', $dispMulti[5]['total'], 'Second category subtotal value');

    // 5d. Zero-value 0-item edge case does not fabricate non-zero HPS
    $hpsZero = PengadaanCalculationService::computeHpsAndNegotiation(1, $kontrakBase, [], 0.0, 0.0, 0.0);
    assertSame(0, $hpsZero['hps']['total'], 'Zero-value contract HPS total must remain 0');

    // 5e. Low unit prices (Rp 500 and Rp 1.000) maintain strict nego < pen < hps across all pool offsets
    foreach ([0, 1, 2] as $cid) {
        $lowItems = [
            ['nama_item' => 'Fotokopi', 'spesifikasi' => 'A4', 'volume' => 100, 'satuan' => 'Lembar', 'harga_satuan' => 500, 'total_harga' => 50000],
            ['nama_item' => 'Amplop', 'spesifikasi' => 'Putih', 'volume' => 50, 'satuan' => 'Buah', 'harga_satuan' => 1000, 'total_harga' => 50000],
        ];
        $hpsLow = PengadaanCalculationService::computeHpsAndNegotiation($cid, $kontrakBase, $lowItems, 100000.0, 11000.0, 111000.0);
        foreach ($hpsLow['rows'] as $lr) {
            assertTrue(
                $lr['nego_sat_num'] < $lr['pen_sat_num'] && $lr['pen_sat_num'] < $lr['hps_sat_num'],
                "Low unit price {$lr['nego_sat_num']} (cid={$cid}) must satisfy nego < pen < hps, got {$lr['nego_sat_num']} / {$lr['pen_sat_num']} / {$lr['hps_sat_num']}"
            );
            assertTrue(
                $lr['nego_tot_num'] < $lr['pen_tot_num'] && $lr['pen_tot_num'] < $lr['hps_tot_num'],
                "Low unit price totals (cid={$cid}) must satisfy nego < pen < hps, got {$lr['nego_tot_num']} / {$lr['pen_tot_num']} / {$lr['hps_tot_num']}"
            );
            $lowRatio = ($lr['hps_sat_num'] - $lr['nego_sat_num']) / $lr['nego_sat_num'];
            assertTrue($lowRatio >= 0.08 && $lowRatio <= 0.125, "Low unit price HPS ratio {$lowRatio} must stay near 8.9%-11.4%");
        }
    }
};

$tests['test_pengadaan_kategori_service_pasal_28_rules'] = static function (): void {
    assertTrue(class_exists('PengadaanKategoriService'), 'PengadaanKategoriService class must exist');

    // PerLKPP 3/2026 Lamp. I 2.3.4.c.3 bentukBerlaku() matrix
    assertSame('KWT', PengadaanKategoriService::bentukBerlaku('barang', 'pengadaan_langsung', 10000000), 'Barang <= 10M PL returns KWT under PerLKPP 3/2026');
    assertSame('KWT', PengadaanKategoriService::bentukBerlaku('jasa_lainnya', 'pengadaan_langsung', 8000000), 'JL <= 10M PL returns KWT under PerLKPP 3/2026');
    assertSame('KWT', PengadaanKategoriService::bentukBerlaku('barang', 'pengadaan_langsung', 10000001), 'Barang > 10M PL must return KWT');
    assertSame('KWT', PengadaanKategoriService::bentukBerlaku('jasa_lainnya', 'pengadaan_langsung', 50000000), 'JL == 50M PL must return KWT');
    assertSame('SPK', PengadaanKategoriService::bentukBerlaku('jasa_lainnya', 'penunjukan_langsung', 30000000), 'JL 30M Penunjukan Langsung returns SPK under PerLKPP 3/2026');
    assertSame('SPK', PengadaanKategoriService::bentukBerlaku('barang', 'pengadaan_langsung', 50000001), 'Barang > 50M..200M must return SPK');
    assertSame('SPK', PengadaanKategoriService::bentukBerlaku('jasa_lainnya', 'pengadaan_langsung', 200000000), 'JL == 200M must return SPK');
    assertSame('PERJ', PengadaanKategoriService::bentukBerlaku('barang', 'tender', 200000001), 'Barang > 200M must return PERJ');
    assertSame('PERJ', PengadaanKategoriService::bentukBerlaku('konstruksi', 'tender', 400000001), 'Konstruksi > 400M must return PERJ');
    assertSame('SPK', PengadaanKategoriService::bentukBerlaku('konstruksi', 'pengadaan_langsung', 400000000), 'Konstruksi == 400M must return SPK');
    assertSame('SP', PengadaanKategoriService::bentukBerlaku('barang', 'e_purchasing', 15000000), 'E-purchasing must return SP');
    assertSame('SP', PengadaanKategoriService::bentukBerlaku('konstruksi', 'e_purchasing', 600000000), 'E-purchasing Konstruksi must return SP');

    // validasi() & validasiKuitansi() & validasiBentuk() & validasiTanggalKuitansi()
    assertTrue(count(PengadaanKategoriService::validasi('konstruksi', 'pengadaan_langsung', 'Lumsum', null)) > 0, 'Konstruksi without masa_pemeliharaan must fail');
    assertSame([], PengadaanKategoriService::validasi('konstruksi', 'pengadaan_langsung', 'Lumsum', 180), 'Valid Konstruksi passes');
    assertTrue(count(PengadaanKategoriService::validasi('konsultansi', 'tender', 'Lumsum', null)) > 0, 'Konsultansi rejects tender');
    assertTrue(count(PengadaanKategoriService::validasiKuitansi('konstruksi', 'pengadaan_langsung', 25000000)) > 0, 'KWT rejects konstruksi');
    assertSame([], PengadaanKategoriService::validasiBentuk('SPK', 'barang', 'pengadaan_langsung', 25000000), 'validasiBentuk allows SPK for 25M barang under PerLKPP 3/2026');
    assertTrue(count(PengadaanKategoriService::validasiBentuk('KWT', 'barang', 'pengadaan_langsung', 60000000)) > 0, 'validasiBentuk rejects KWT for 60M barang');
    assertTrue(count(PengadaanKategoriService::validasiTanggalKuitansi('2098-05-01', '2098-05-05', '2098-05-10')) > 0, 'KWT date before tgl_mulai fails');
    assertSame([], PengadaanKategoriService::validasiTanggalKuitansi('2098-05-10', '2098-05-05', '2098-05-12', '2098-05-09'), 'Valid KWT date passes');

    // variabel() uses canonical lowercase {{...}} tokens (zero ${...})
    $kSample = [
        'kategori_pengadaan' => 'jasa_lainnya',
        'metode_pemilihan' => 'pengadaan_langsung',
        'jenis_kontrak' => 'Lumsum',
        'bentuk_kontrak' => 'SPK',
        'nilai_kontrak' => 100000000,
        'waktu_pelaksanaan' => 30,
    ];
    $vars = PengadaanKategoriService::variabel($kSample);
    $encodedVars = (string) json_encode($vars, JSON_UNESCAPED_UNICODE);
    assertTrue(!str_contains($encodedVars, '${'), 'variabel() must not emit legacy ${...} tokens');
    assertTrue(str_contains($vars['dasar_sppbj'], '{{nomor_bahpl}}'), 'dasar_sppbj must use lowercase {{nomor_bahpl}}');

    // Document rules & jumlahPokokBernomor()
    assertSame(false, PengadaanKategoriService::adaSpmk(['kategori_pengadaan' => 'barang', 'bentuk_kontrak' => 'SPK']), 'Barang has no SPMK');
    assertSame(true, PengadaanKategoriService::adaFho(['kategori_pengadaan' => 'konstruksi', 'bentuk_kontrak' => 'SPK']), 'Konstruksi SPK has FHO');
    assertSame(false, PengadaanKategoriService::adaLaporan(['kategori_pengadaan' => 'konsultansi', 'bentuk_kontrak' => 'SPK']), 'Konsultansi has no LPP');
    assertSame(6, PengadaanKategoriService::jumlahPokokBernomor($kSample), 'JL PL SPK has 6 numbered pokok docs (UPL,BAKN,BAHPL,SPPBJ,SPK,SPMK)');
    assertSame(true, PengadaanKategoriService::kodeBerlaku($kSample, 'SPMK'), 'JL SPK includes SPMK');
    assertSame(false, PengadaanKategoriService::kodeBerlaku($kSample, 'BASTA'), 'JL SPK excludes BASTA');
    assertSame('Berita Acara Pemeriksaan Barang', PengadaanKategoriService::namaDokumen('BAPP', ['kategori_pengadaan' => 'barang']), 'Barang BAPP label');
    assertSame('BAPB', PengadaanKategoriService::singkatanDokumen('BAPP', ['kategori_pengadaan' => 'barang']), 'Barang BAPP abbreviation');
    assertSame(4, count(PengadaanKategoriService::petaForm()), 'petaForm() covers 4 categories');
};

$tests['test_pengadaan_penomoran_atomic_provision_and_rollback'] = static function (): void {
    assertTrue(class_exists('PengadaanPenomoranService'), 'PengadaanPenomoranService class must exist');
    assertTrue(class_exists('PenomoranModel'), 'PenomoranModel class must exist');
    assertTrue(method_exists('PenomoranModel', 'generateWithPdo'), 'PenomoranModel::generateWithPdo() must exist');
    assertTrue(method_exists('PenomoranModel', 'isReferencedInPengadaan'), 'PenomoranModel::isReferencedInPengadaan() must exist');
    assertTrue(method_exists('PenomoranModel', 'listUnusedByKategori'), 'PenomoranModel::listUnusedByKategori() must exist');

    // Verify MAPPING verbatim count & UPL mapping (22 codes including PerLKPP 3/2026 SPP & BAST_KPA)
    $map = PengadaanPenomoranService::getMapping();
    assertSame(22, count($map), 'MAPPING must define all 22 document codes');
    assertSame('Surat Keluar', $map['UPL']['nama_jenis'], 'UPL must map to existing Surat Keluar');
    assertSame('B', $map['UPL']['jenis'], 'UPL kode_jenis must be B');
    assertSame('PL.04.02', $map['UPL']['klasifikasi'], 'UPL klasifikasi must be PL.04.02');
    foreach (['KAK', 'HPS', 'SSUK', 'SSKK', 'LPP'] as $nonNum) {
        assertSame(false, PengadaanPenomoranService::isNumberedDocument($nonNum), "{$nonNum} must be non-numbered");
    }

    $pdo = Database::pdo();
    // K4-L01: mulailah dari sequence bersih agar nomor UPL selalu B-001 (tidak tergantung sisa run sebelumnya).
    $pdo->exec('DELETE FROM penomoran_sequences WHERE tahun = 2098');
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($ppkId > 0, 'Active pejabat required for test');

    $tmpRekId = 0;
    $tmpKonId = 0;
    $tmpKonFailId = 0;
    $tmpPenIds = [];

    try {
        // Synthetic vendor with invisible chars to verify stripping
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES (?, ?)")
            ->execute(["PT. \u{200B}Uji Atomik", 'Direktur Uji']);
        $tmpRekId = (int) $pdo->lastInsertId();

        // Synthetic JL PL SPK sekaligus contract in year 2098 (isolated from live 2026)
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nama_pekerjaan, kategori_pengadaan, metode_pemilihan, jenis_kontrak,
                 bentuk_kontrak, cara_pembayaran, jumlah_termin, tanggal_kontrak, tgl_mulai, tgl_selesai,
                 waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, ?, 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum',
                     'SPK', 'sekaligus', 1, '2098-05-15', '2098-05-16', '2098-06-15',
                     30, 111000000, 100000000, 11000000)"
        )->execute([$tmpRekId, $ppkId, "Pekerjaan \u{202D}Uji\u{202C} Atomik"]);
        $tmpKonId = (int) $pdo->lastInsertId();

        // 1. autoProvisionAll allocates KAK..BAP atomically in one transaction
        $res = PengadaanPenomoranService::autoProvisionAll($tmpKonId, $adminId);
        assertSame(true, $res['status'], 'autoProvisionAll must succeed');
        assertSame(10, $res['total_allocated'], 'JL PL SPK sekaligus must allocate 10 numbered docs (UPL,BAKN,BAHPL,SPPBJ,SPK,SPMK,BAPP,BAST,BAP,BAST_KPA)');

        $dokRows = $pdo->prepare('SELECT kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen FROM pengadaan_dokumen WHERE id_kontrak = ?');
        $dokRows->execute([$tmpKonId]);
        $doks = [];
        foreach ($dokRows->fetchAll(PDO::FETCH_ASSOC) as $dr) {
            $doks[$dr['kode_dokumen']] = $dr;
            if (!empty($dr['id_penomoran'])) {
                $tmpPenIds[] = (int) $dr['id_penomoran'];
            }
        }
        assertSame(14, count($doks), 'KAK..BAST_KPA (10 numbered + 4 non-numbered) = 14 rows');
        assertSame(null, $doks['KAK']['id_penomoran'], 'KAK must have id_penomoran = NULL');
        assertSame(null, $doks['HPS']['id_penomoran'], 'HPS must have id_penomoran = NULL');

        // UPL must create Surat Keluar (B-...) with sifat_surat='B', tujuan_surat=cleaned nama_perusahaan, status_terpakai='sudah'
        $uplPenId = (int) $doks['UPL']['id_penomoran'];
        $uplPen = $pdo->prepare('SELECT * FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
        $uplPen->execute([$uplPenId]);
        $uplRow = $uplPen->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($uplRow), 'UPL linked penomoran_surat row must exist');
        assertSame('Surat Keluar', (string) $uplRow['kategori'], 'UPL kategori must be Surat Keluar');
        assertSame('B', (string) $uplRow['sifat_surat'], 'UPL sifat_surat must be B');
        assertSame('PT. Uji Atomik', (string) $uplRow['tujuan_surat'], 'UPL tujuan_surat must be cleaned nama_perusahaan');
        assertSame('PL.04.02', (string) $uplRow['kode_klasifikasi'], 'UPL kode_klasifikasi must be PL.04.02');
        assertSame('sudah', (string) $uplRow['status_terpakai'], 'UPL status_terpakai must be sudah');
        assertTrue(str_starts_with((string) $uplRow['nomor_surat'], 'B-001/PL.04.02/'), 'UPL nomor must follow B-001/PL.04.02/... format');
        assertTrue(!str_contains((string) $uplRow['perihal'], "\u{202D}"), 'Invisible chars must be stripped from perihal');

        // SPPBJ also sets tujuan_surat=nama_perusahaan
        $sppbjPen = $pdo->prepare('SELECT tujuan_surat, status_terpakai FROM penomoran_surat WHERE id_penomoran = ?');
        $sppbjPen->execute([(int) $doks['SPPBJ']['id_penomoran']]);
        $sppbjRow = $sppbjPen->fetch(PDO::FETCH_ASSOC);
        assertSame('PT. Uji Atomik', (string) $sppbjRow['tujuan_surat'], 'SPPBJ tujuan_surat must be cleaned nama_perusahaan');
        assertSame('sudah', (string) $sppbjRow['status_terpakai'], 'SPPBJ status_terpakai must be sudah');

        // SPK links pengadaan_kontrak.id_penomoran & nomor_kontrak
        $konCheck = $pdo->query("SELECT id_penomoran, nomor_kontrak FROM pengadaan_kontrak WHERE id_kontrak = {$tmpKonId}")->fetch(PDO::FETCH_ASSOC);
        assertSame((int) $doks['SPK']['id_penomoran'], (int) $konCheck['id_penomoran'], 'SPK must link pengadaan_kontrak.id_penomoran');
        assertSame((string) $doks['SPK']['nomor_dokumen'], (string) $konCheck['nomor_kontrak'], 'SPK must update pengadaan_kontrak.nomor_kontrak');

        // 2. Review Focus #4: simulated failure mid-sequence inside a transaction rolls back ZERO orphan rows
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nama_pekerjaan, kategori_pengadaan, metode_pemilihan, jenis_kontrak,
                 bentuk_kontrak, cara_pembayaran, jumlah_termin, tanggal_kontrak, tgl_mulai, tgl_selesai,
                 waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'Rollback Uji', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum',
                     'SPK', 'sekaligus', 1, '2098-06-10', '2098-06-11', '2098-06-30',
                     20, 111000000, 100000000, 11000000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonFailId = (int) $pdo->lastInsertId();

        $beforePenCount = (int) $pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE YEAR(tanggal) = 2098")->fetchColumn();
        $rolledBack = false;
        $pdo->beginTransaction();
        try {
            PengadaanPenomoranService::provisionDocument($tmpKonFailId, 'UPL', null, null, null, $adminId, $pdo);
            PengadaanPenomoranService::provisionDocument($tmpKonFailId, 'BAKN', null, null, null, $adminId, $pdo);
            // Force failure mid-sequence (e.g., invalid existingPenomoranId)
            PengadaanPenomoranService::provisionDocument($tmpKonFailId, 'SPPBJ', null, null, 99999999, $adminId, $pdo);
            $pdo->commit();
        } catch (Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $rolledBack = true;
        }
        assertSame(true, $rolledBack, 'Mid-sequence failure must trigger rollback');
        $afterPenCount = (int) $pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE YEAR(tanggal) = 2098")->fetchColumn();
        $orphanDokCount = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen WHERE id_kontrak = {$tmpKonFailId}")->fetchColumn();
        assertSame($beforePenCount, $afterPenCount, 'Rollback must leave ZERO orphan rows in penomoran_surat');
        assertSame(0, $orphanDokCount, 'Rollback must leave ZERO orphan rows in pengadaan_dokumen');

        // 3. listUnusedByKategori returns only unused rows matching kategori
        $unusedSk = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'Surat Keluar',
            'sifat_surat' => 'B',
            'kode_klasifikasi' => 'PL.04.02',
            'tanggal' => '2098-07-01',
            'perihal' => 'Unused Uji',
            'tujuan_surat' => 'PT. Uji',
        ], $adminId);
        $unusedSkId = (int) $unusedSk['id_penomoran'];
        $tmpPenIds[] = $unusedSkId;

        $penModel = new PenomoranModel($pdo);
        $unusedList = $penModel->listUnusedByKategori('Surat Keluar');
        $unusedIds = array_map(static fn (array $r): int => (int) $r['id_penomoran'], $unusedList);
        assertTrue(in_array($unusedSkId, $unusedIds, true), 'listUnusedByKategori must include unused Surat Keluar');
        assertTrue(!in_array($uplPenId, $unusedIds, true), 'listUnusedByKategori must exclude used UPL number');

        // 4. rekapKelengkapan includes active synthetic contract
        $rekap = PengadaanPenomoranService::rekapKelengkapan($pdo);
        assertTrue(isset($rekap[$tmpKonId]), 'rekapKelengkapan must contain active contract');
        assertSame(10, $rekap[$tmpKonId]['target'], 'rekapKelengkapan target = 10');
        assertSame(10, $rekap[$tmpKonId]['bernomor'], 'rekapKelengkapan bernomor = 10');
        assertSame(0, $rekap[$tmpKonId]['pdf'], 'rekapKelengkapan pdf = 0');
    } finally {
        if ($tmpKonFailId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonFailId]);
        }
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        if ($tmpPenIds !== []) {
            $in = implode(',', array_fill(0, count($tmpPenIds), '?'));
            $pdo->prepare("DELETE FROM penomoran_surat WHERE id_penomoran IN ({$in})")->execute($tmpPenIds);
        }
        $pdo->exec('DELETE FROM penomoran_surat WHERE YEAR(tanggal) = 2098');
        // K4-L01: bersihkan sequence tahun uji agar rerun tetap deterministik (B-001).
        $pdo->exec('DELETE FROM penomoran_sequences WHERE tahun = 2098');
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_termin_sequential_guard'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);

    $tmpRekId = 0;
    $tmpKonId = 0;
    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. Termin Uji', 'Dir Termin')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nama_pekerjaan, kategori_pengadaan, metode_pemilihan, jenis_kontrak,
                 bentuk_kontrak, cara_pembayaran, jumlah_termin, tanggal_kontrak, tgl_mulai, tgl_selesai,
                 waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'Pekerjaan Termin Uji', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum',
                     'SPK', 'termin', 2, '2098-03-10', '2098-03-11', '2098-05-10',
                     60, 111000000, 100000000, 11000000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak_termin (id_kontrak, termin_ke, nama_termin, persentase, nilai_pembayaran)
             VALUES (?, 1, 'Termin 1', 50, 55500000), (?, 2, 'Termin 2', 50, 55500000)"
        )->execute([$tmpKonId, $tmpKonId]);

        // Guard must block Termin 2 before Termin 1 is numbered
        $blocked = PengadaanPenomoranService::checkTerminSequentialGuard($tmpKonId, 2, $pdo);
        assertSame(false, $blocked['allowed'], 'Sequential guard must block Termin 2 before Termin 1');
        assertSame('BAPP_1', $blocked['missing_doc'], 'Missing doc must be BAPP_1');

        $stage2Blocked = PengadaanPenomoranService::provisionTerminStage($tmpKonId, 2, $adminId);
        assertSame(false, $stage2Blocked['status'], 'provisionTerminStage(2) must be rejected before Termin 1');

        // Provision Termin 1 -> allocates pokok + BAPP_1, BAST_1, BAP_1
        $stage1 = PengadaanPenomoranService::provisionTerminStage($tmpKonId, 1, $adminId);
        assertSame(true, $stage1['status'], 'provisionTerminStage(1) must succeed');
        assertTrue(!empty($stage1['details']['BAPP_1']) && !empty($stage1['details']['BAST_1']) && !empty($stage1['details']['BAP_1']), 'Termin 1 must allocate BAPP_1, BAST_1, BAP_1');

        // Guard now allows Termin 2
        $allowed = PengadaanPenomoranService::checkTerminSequentialGuard($tmpKonId, 2, $pdo);
        assertSame(true, $allowed['allowed'], 'Sequential guard must allow Termin 2 after Termin 1 is numbered');

        $stage2 = PengadaanPenomoranService::provisionTerminStage($tmpKonId, 2, $adminId);
        assertSame(true, $stage2['status'], 'provisionTerminStage(2) must succeed after Termin 1');
        assertSame(3, $stage2['total_allocated'], 'Termin 2 allocates exactly 3 docs (BAPP_2, BAST_2, BAP_2)');

        // Upper-bound guard: Termin 3 must be rejected on a 2-termin contract
        $kTermin2 = [
            'kategori_pengadaan' => 'jasa_lainnya',
            'metode_pemilihan' => 'pengadaan_langsung',
            'bentuk_kontrak' => 'SPK',
            'cara_pembayaran' => 'termin',
            'jumlah_termin' => 2,
        ];
        assertSame(true, PengadaanKategoriService::kodeBerlaku($kTermin2, 'BAPP_2'), 'BAPP_2 valid on 2-termin contract');
        assertSame(false, PengadaanKategoriService::kodeBerlaku($kTermin2, 'BAPP_3'), 'BAPP_3 invalid on 2-termin contract');
        $stage3Blocked = PengadaanPenomoranService::provisionTerminStage($tmpKonId, 3, $adminId);
        assertSame(false, $stage3Blocked['status'], 'provisionTerminStage(3) must be rejected on 2-termin contract');
        $spuriousCnt = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen WHERE id_kontrak = {$tmpKonId} AND kode_dokumen LIKE '%_3'")->fetchColumn();
        assertSame(0, $spuriousCnt, 'No spurious *_3 documents may be created');

        // Payment-scheme guard: sekaligus contract must reject provisionTerminStage(1) and kodeBerlaku(BAPP_1)
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nama_pekerjaan, kategori_pengadaan, metode_pemilihan, jenis_kontrak,
                 bentuk_kontrak, cara_pembayaran, jumlah_termin, tanggal_kontrak, tgl_mulai, tgl_selesai,
                 waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'Pekerjaan Sekaligus Guard Uji', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum',
                     'SPK', 'sekaligus', 1, '2098-03-10', '2098-03-11', '2098-04-10',
                     30, 111000000, 100000000, 11000000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonSekaligusId = (int) $pdo->lastInsertId();
        $kSekaligus = array_merge($kTermin2, ['cara_pembayaran' => 'sekaligus', 'jumlah_termin' => 1]);
        assertSame(false, PengadaanKategoriService::kodeBerlaku($kSekaligus, 'BAPP_1'), 'BAPP_1 invalid on sekaligus contract');
        $sekBlocked = PengadaanPenomoranService::provisionTerminStage($tmpKonSekaligusId, 1, $adminId);
        assertSame(false, $sekBlocked['status'], 'provisionTerminStage(1) must be rejected on sekaligus contract');
        $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonSekaligusId]);
    } finally {
        if (!empty($tmpKonSekaligusId)) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonSekaligusId]);
        }
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        $pdo->exec('DELETE FROM penomoran_surat WHERE YEAR(tanggal) = 2098');
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_resync_preserves_digit_width_and_skips_signed_pdf'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);

    $tmpRekId = 0;
    $tmpKonId = 0;
    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('PT. Resync Uji', 'Dir Resync')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        // Synthetic contract with initial contract date 2098-10-15
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan,
                 metode_pemilihan, jenis_kontrak, bentuk_kontrak, cara_pembayaran, jumlah_termin,
                 tgl_mulai, tgl_selesai, waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'SPK-02/PL.04.03/X/SARKDI-2098', '2098-10-15', 'Pekerjaan Resync Uji', 'jasa_lainnya',
                     'pengadaan_langsung', 'Lumsum', 'SPK', 'sekaligus', 1,
                     '2098-10-16', '2098-10-30', 15, 111000000, 100000000, 11000000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonId = (int) $pdo->lastInsertId();

        // 1. Migrated-style 2-digit UPL: B-02/PL.04.02/X/SARKDI-2098 (unsigned)
        $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat)
             VALUES ('B-02/PL.04.02/X/SARKDI-2098', '2098-10-08', 'UPL Resync', 'PT. Resync Uji', 'Surat Keluar', 'PL.04.02', 2, 'sudah', 'B')"
        )->execute();
        $uplPenId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, 'UPL', ?, 'B-02/PL.04.02/X/SARKDI-2098', '2098-10-08', NULL)"
        )->execute([$tmpKonId, $uplPenId]);

        // 2. New-style 3-digit SPPBJ: SPPBJ-003/PL.04.03/X/SARKDI-2098 (unsigned)
        $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai)
             VALUES ('SPPBJ-003/PL.04.03/X/SARKDI-2098', '2098-10-14', 'SPPBJ Resync', 'PT. Resync Uji', 'SPPBJ', 'PL.04.03', 3, 'sudah')"
        )->execute();
        $sppbjPenId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, 'SPPBJ', ?, 'SPPBJ-003/PL.04.03/X/SARKDI-2098', '2098-10-14', NULL)"
        )->execute([$tmpKonId, $sppbjPenId]);

        // 3. Signed PDF doc BAKN: must NOT be modified by resync!
        $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai)
             VALUES ('BA-02/PL.04.03/X/SARKDI-2098', '2098-10-12', 'BAKN Signed', '', 'Berita Acara Pengadaan', 'PL.04.03', 2, 'sudah')"
        )->execute();
        $baknPenId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, 'BAKN', ?, 'BA-02/PL.04.03/X/SARKDI-2098', '2098-10-12', 'signed_bakn_test.pdf')"
        )->execute([$tmpKonId, $baknPenId]);

        // 4. Custom non-standard SPK starting with SPK-02/: must be preserved verbatim (NOT auto-replaced!)
        $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai)
             VALUES ('SPK-02/CUSTOM-2098', '2098-10-15', 'SPK Custom Resync', '', 'SPK', 'PL.04.03', NULL, 'sudah')"
        )->execute();
        $spkCustomPenId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, 'SPK', ?, 'SPK-02/CUSTOM-2098', '2098-10-15', NULL)"
        )->execute([$tmpKonId, $spkCustomPenId]);
        $pdo->prepare('UPDATE pengadaan_kontrak SET id_penomoran = ?, nomor_kontrak = ? WHERE id_kontrak = ?')
            ->execute([$spkCustomPenId, 'SPK-02/CUSTOM-2098', $tmpKonId]);

        // Shift contract date to November 2098 (same year)
        $pdo->prepare("UPDATE pengadaan_kontrak SET tanggal_kontrak = '2098-11-18', tgl_mulai = '2098-11-19', tgl_selesai = '2098-12-03' WHERE id_kontrak = ?")
            ->execute([$tmpKonId]);

        $updated = PengadaanPenomoranService::resyncDocumentDates($tmpKonId, $adminId);
        assertTrue(in_array('UPL', $updated, true), 'UPL must be resynced');
        assertTrue(in_array('SPPBJ', $updated, true), 'SPPBJ must be resynced');
        assertTrue(in_array('SPK', $updated, true), 'Custom SPK date must be resynced');
        assertTrue(!in_array('BAKN', $updated, true), 'Signed BAKN must be skipped by resync');

        // Verify custom SPK-02/CUSTOM-2098 was preserved verbatim with updated date and ZERO ganti_nomor history
        $spkDokRow = $pdo->query("SELECT id_penomoran, nomor_dokumen, tanggal_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$tmpKonId} AND kode_dokumen = 'SPK'")->fetch(PDO::FETCH_ASSOC);
        $spkPenRow = $pdo->query("SELECT nomor_surat, tanggal FROM penomoran_surat WHERE id_penomoran = {$spkCustomPenId}")->fetch(PDO::FETCH_ASSOC);
        $spkHistCnt = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen_riwayat WHERE id_kontrak = {$tmpKonId} AND kode_dokumen = 'SPK' AND peristiwa = 'ganti_nomor'")->fetchColumn();
        assertSame($spkCustomPenId, (int) $spkDokRow['id_penomoran'], 'Custom SPK must retain original id_penomoran');
        assertSame('SPK-02/CUSTOM-2098', (string) $spkDokRow['nomor_dokumen'], 'Custom SPK-02/CUSTOM-2098 must be preserved verbatim');
        assertSame('SPK-02/CUSTOM-2098', (string) $spkPenRow['nomor_surat'], 'Custom SPK penomoran_surat must be preserved verbatim');
        assertSame('2098-11-18', (string) $spkDokRow['tanggal_dokumen'], 'Custom SPK tanggal_dokumen must update');
        assertSame('2098-11-18', (string) $spkPenRow['tanggal'], 'Custom SPK penomoran_surat.tanggal must update');
        assertSame(0, $spkHistCnt, 'Custom SPK resync must NOT emit ganti_nomor history');

        // Verify UPL kept 2-digit width (-02) and updated Roman month to XI in BOTH tables
        $uplDokRow = $pdo->query("SELECT nomor_dokumen, tanggal_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$tmpKonId} AND kode_dokumen = 'UPL'")->fetch(PDO::FETCH_ASSOC);
        $uplPenRow = $pdo->query("SELECT nomor_surat, tanggal FROM penomoran_surat WHERE id_penomoran = {$uplPenId}")->fetch(PDO::FETCH_ASSOC);
        assertSame('B-02/PL.04.02/XI/SARKDI-2098', (string) $uplDokRow['nomor_dokumen'], 'UPL must preserve 2-digit width (-02) and update month to XI');
        assertSame((string) $uplDokRow['nomor_dokumen'], (string) $uplPenRow['nomor_surat'], 'UPL pengadaan_dokumen and penomoran_surat must match synchronously');
        assertSame((string) $uplDokRow['tanggal_dokumen'], (string) $uplPenRow['tanggal'], 'UPL dates must match synchronously');

        // Verify SPPBJ kept 3-digit width (-003) and updated Roman month to XI in BOTH tables
        $sppbjDokRow = $pdo->query("SELECT nomor_dokumen, tanggal_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$tmpKonId} AND kode_dokumen = 'SPPBJ'")->fetch(PDO::FETCH_ASSOC);
        $sppbjPenRow = $pdo->query("SELECT nomor_surat, tanggal FROM penomoran_surat WHERE id_penomoran = {$sppbjPenId}")->fetch(PDO::FETCH_ASSOC);
        assertSame('SPPBJ-003/PL.04.03/XI/SARKDI-2098', (string) $sppbjDokRow['nomor_dokumen'], 'SPPBJ must preserve 3-digit width (-003) and update month to XI');
        assertSame((string) $sppbjDokRow['nomor_dokumen'], (string) $sppbjPenRow['nomor_surat'], 'SPPBJ pengadaan_dokumen and penomoran_surat must match synchronously');
        assertSame((string) $sppbjDokRow['tanggal_dokumen'], (string) $sppbjPenRow['tanggal'], 'SPPBJ dates must match synchronously');

        // Verify signed BAKN remained completely untouched
        $baknDok = $pdo->query("SELECT nomor_dokumen, tanggal_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$tmpKonId} AND kode_dokumen = 'BAKN'")->fetch(PDO::FETCH_ASSOC);
        $baknPen = $pdo->query("SELECT nomor_surat, tanggal FROM penomoran_surat WHERE id_penomoran = {$baknPenId}")->fetch(PDO::FETCH_ASSOC);
        assertSame('BA-02/PL.04.03/X/SARKDI-2098', (string) $baknDok['nomor_dokumen'], 'Signed BAKN nomor must stay X');
        assertSame('2098-10-12', (string) $baknDok['tanggal_dokumen'], 'Signed BAKN date must stay 2098-10-12');
        assertSame('BA-02/PL.04.03/X/SARKDI-2098', (string) $baknPen['nomor_surat'], 'Signed BAKN penomoran_surat must stay X');
        assertSame('2098-10-12', (string) $baknPen['tanggal'], 'Signed BAKN penomoran_surat date must stay 2098-10-12');
    } finally {
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        $pdo->exec('DELETE FROM penomoran_surat WHERE YEAR(tanggal) = 2098');
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_penomoran_reference_guard_and_controller_delete'] = static function (): void {
    $pdo = Database::pdo();
    $penModel = new PenomoranModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);

    $tmpRekId = 0;
    $tmpKonId = 0;
    try {
        // Fresh unused number must return false
        $fresh = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'SPK',
            'kode_klasifikasi' => 'PL.04.03',
            'tanggal' => '2098-08-01',
            'perihal' => 'SPK Uji Guard',
        ], $adminId);
        $freshId = (int) $fresh['id_penomoran'];
        $freshNomor = (string) $fresh['nomor_surat'];
        assertSame(false, $penModel->isReferencedInPengadaan($freshId, $freshNomor), 'Unlinked SPK number must return false');

        // Link to synthetic pengadaan_kontrak (status_terpakai deliberately stays 'belum' to isolate the controller reference guard!)
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('PT. Guard Uji', 'Dir Guard')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan, id_ppk, id_penomoran, nomor_kontrak, tanggal_kontrak, nama_pekerjaan)
             VALUES (?, ?, ?, ?, '2098-08-01', 'Kontrak Guard Uji')"
        )->execute([$tmpRekId, $ppkId, $freshId, $freshNomor]);
        $tmpKonId = (int) $pdo->lastInsertId();

        assertSame(true, $penModel->isReferencedInPengadaan($freshId, $freshNomor), 'Number linked in pengadaan_kontrak must return true');

        // Verify PenomoranController::delete() blocks deletion via isolated subprocess
        $csrf = bin2hex(random_bytes(32));
        $payload = base64_encode(json_encode([
            'root' => SARSIP_ROOT,
            'uid' => $adminId,
            'csrf' => $csrf,
            'id_penomoran' => $freshId,
        ], JSON_THROW_ON_ERROR));
        $script = <<<'PHP'
$cfg = json_decode(base64_decode($argv[1]), true);
define('SARSIP_ROOT', $cfg['root']);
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
require_once SARSIP_ROOT . '/helpers/NumberingHelper.php';
require_once SARSIP_ROOT . '/models/PenomoranModel.php';
require_once SARSIP_ROOT . '/controllers/PenomoranController.php';
$_SESSION = [
    'auth_user' => ['id_user' => $cfg['uid'], 'role' => 'administrator', 'username' => 'admin', 'nama_lengkap' => 'Admin'],
    'status' => 'login', 'id_user' => $cfg['uid'], 'role' => 'administrator', '_csrf_token' => $cfg['csrf'],
];
$_GET = ['action' => 'penomoran_delete'];
$_POST = ['id_penomoran' => (string) $cfg['id_penomoran'], '_csrf' => $cfg['csrf']];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/index.php';
ob_start();
Router::dispatch();
ob_end_clean();
PHP;
        $proc = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-r', $script, $payload], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (is_resource($proc)) {
            fclose($pipes[0]);
            stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }

        assertTrue($penModel->find($freshId) !== null, 'PenomoranController::delete() must refuse deleting a number referenced in pengadaan_kontrak');

        // Also test pengadaan_dokumen reference when id_penomoran is NULL (matched by nomor_dokumen)
        $docOnly = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'BAST',
            'kode_klasifikasi' => 'PL.04.03',
            'tanggal' => '2098-08-05',
            'perihal' => 'BAST Uji Match Nomor',
        ], $adminId);
        $docOnlyId = (int) $docOnly['id_penomoran'];
        $docOnlyNomor = (string) $docOnly['nomor_surat'];
        $pdo->prepare("INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen) VALUES (?, 'BAST', NULL, ?, '2098-08-05')")
            ->execute([$tmpKonId, $docOnlyNomor]);
        assertSame(true, $penModel->isReferencedInPengadaan($docOnlyId, $docOnlyNomor), 'pengadaan_dokumen match by nomor_dokumen must return true');
    } finally {
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        $pdo->exec('DELETE FROM penomoran_surat WHERE YEAR(tanggal) = 2098');
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_doc_style_helper_max_fields_1500'] = static function (): void {
    $input = [];
    for ($i = 0; $i < 650; $i++) {
        $input["f_{$i}"] = "Nilai {$i}";
    }
    $clean = DocStyleHelper::sanitizeTextOverrides($input);
    assertSame(650, count($clean), 'DocStyleHelper must preserve >= 650 overrides (MAX_FIELDS = 1500)');

    $tooMany = [];
    for ($i = 0; $i < 1600; $i++) {
        $tooMany["k_{$i}"] = "V{$i}";
    }
    assertSame(1500, count(DocStyleHelper::sanitizeTextOverrides($tooMany)), 'DocStyleHelper::MAX_FIELDS cap must be exactly 1500');
};

$tests['test_pengadaan_all_44_templates_canvas_and_docx_export'] = static function (): void {
    assertTrue(class_exists('PengadaanTemplateModel'), 'PengadaanTemplateModel class must exist');
    assertTrue(in_array('pengadaan_tpl', DocumentCanvasService::KNOWN_DOC_TYPES, true), 'pengadaan_tpl must be registered in KNOWN_DOC_TYPES');
    assertSame(['administrator', 'pengadaan'], DocumentCanvasService::allowedRolesForDoc('pengadaan_tpl'), 'pengadaan_tpl RBAC must allow administrator & pengadaan');
    assertSame(['administrator', 'pengadaan'], DocumentCanvasService::allowedRolesForDoc('pengadaan_spk'), 'pengadaan_spk RBAC must allow administrator & pengadaan');

    $pdo = Database::pdo();
    $tplModel = new PengadaanTemplateModel($pdo);
    $allTpls = $tplModel->all(['modul' => 'pengadaan']);
    assertTrue(count($allTpls) >= 44, "PengadaanTemplateModel::all(['modul'=>'pengadaan']) must return >= 44 templates (got " . count($allTpls) . ')');

    $tmpDir = sys_get_temp_dir() . '/esar_t4_tpl_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);

    try {
        foreach ($allTpls as $tpl) {
            $tplId = (int) $tpl['id_template'];
            $label = "{$tpl['kode_dokumen']}:{$tpl['kategori']} (#{$tplId})";

            $warnings = [];
            set_error_handler(static function (int $no, string $str) use (&$warnings): bool {
                if ($no === E_DEPRECATED || $no === E_USER_DEPRECATED) {
                    return true;
                }
                $warnings[] = "[{$no}] {$str}";
                return true;
            });

            $doc = null;
            $html = '';
            $docxPath = $tmpDir . "/tpl_{$tplId}.docx";
            try {
                $doc = DocumentCanvasService::resolve('pengadaan_tpl', $tplId, 0, $pdo);
                assertSame(false, $doc['can_edit'], "pengadaan_tpl {$label} must have can_edit === false");
                assertSame('pengadaan/canvas_document', $doc['partial'], "pengadaan_tpl {$label} partial must be pengadaan/canvas_document");

                ob_start();
                $mode = 'preview';
                require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
                $html = (string) ob_get_clean();

                WordExportService::exportDocx($doc, $docxPath);
            } finally {
                restore_error_handler();
            }

            assertSame([], $warnings, "Template {$label} produced PHP warnings: " . implode('; ', $warnings));
            assertTrue(!str_contains($html, '{{'), "Template {$label} HTML leaked raw {{ token");
            assertTrue(!str_contains($html, '${'), "Template {$label} HTML leaked raw \${ token");
            assertTrue(!str_contains($html, '**'), "Template {$label} HTML leaked raw ** markdown");

            // No CSS uppercase on any [data-field-key] element
            $dom = new DOMDocument();
            $prevUseErrors = libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
            $xpath = new DOMXPath($dom);
            $fieldNodes = $xpath->query('//*[@data-field-key]');
            assertTrue($fieldNodes !== false && $fieldNodes->length > 0, "Template {$label} must render [data-field-key] elements");
            foreach ($fieldNodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                $cls = ' ' . strtolower($node->getAttribute('class')) . ' ';
                $sty = strtolower($node->getAttribute('style'));
                assertTrue(!str_contains($cls, ' uppercase '), "Template {$label} has forbidden uppercase class on {$node->getAttribute('data-field-key')}");
                assertTrue(!str_contains($sty, 'text-transform:uppercase') && !str_contains($sty, 'text-transform: uppercase'), "Template {$label} has forbidden text-transform:uppercase on {$node->getAttribute('data-field-key')}");
            }

            // Validate .docx ZIP & word/document.xml
            assertTrue(is_file($docxPath) && filesize($docxPath) > 1024, "Template {$label} .docx must be > 1 KB");
            $zip = new ZipArchive();
            assertSame(true, $zip->open($docxPath), "Template {$label} .docx must be a valid ZIP archive");
            $docXml = (string) $zip->getFromName('word/document.xml');
            $zip->close();
            assertTrue($docXml !== '', "Template {$label} word/document.xml must be non-empty");

            $xmlDoc = new DOMDocument();
            assertTrue(@$xmlDoc->loadXML($docXml), "Template {$label} word/document.xml must be valid XML");
            $plainText = html_entity_decode(strip_tags($docXml), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            assertTrue(!str_contains($plainText, '{{'), "Template {$label} .docx leaked raw {{ token");
            assertTrue(!str_contains($plainText, '${'), "Template {$label} .docx leaked raw \${ token");
            assertTrue(!str_contains($plainText, '**'), "Template {$label} .docx leaked raw ** markdown");

            // Zero table cell shading color fill in w:tcPr/w:shd
            $wx = new DOMXPath($xmlDoc);
            $wx->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $shdNodes = $wx->query('//w:tcPr/w:shd[@w:fill]');
            if ($shdNodes !== false) {
                foreach ($shdNodes as $sn) {
                    if (!$sn instanceof DOMElement) {
                        continue;
                    }
                    $fill = strtoupper($sn->getAttribute('w:fill'));
                    assertTrue(in_array($fill, ['', 'AUTO', 'FFFFFF', 'CLEAR'], true), "Template {$label} .docx has forbidden table cell fill '{$fill}'");
                }
            }
        }
    } finally {
        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);
    }
};

$tests['test_pengadaan_inline_bold_edit_parity_spk02'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $spkId = (int) spk02_fixture($pdo)['id_kontrak'];
    assertTrue($spkId > 0, 'Live SPK-02 contract must exist');

    $canvasModel = new DocumentCanvasModel($pdo);
    $tmpDocx = sys_get_temp_dir() . '/esar_t4_bold_' . bin2hex(random_bytes(4)) . '.docx';

    try {
        $doc = DocumentCanvasService::resolve('pengadaan_spk', $spkId, 0, $pdo);
        assertSame(true, $doc['can_edit'], 'Unsigned SPK-02 must be editable');

        // Find a mixed bold run pair (e.g. xxx.r0 non-bold, xxx.r1 bold)
        $targetPrefix = '';
        $boldKey = '';
        $siblingKey = '';
        $boldText = '';
        foreach ($doc['extra']['blocks'] ?? [] as $blk) {
            if (($blk['type'] ?? '') === 'paragraf' && !empty($blk['text']) && str_contains((string) $blk['text'], '**')) {
                $runs = PengadaanTextRuns::split((string) $blk['text']);
                if (count($runs) >= 2) {
                    $bId = (string) $blk['id'];
                    foreach ($runs as $ri => $run) {
                        if ($run['bold'] && $boldKey === '') {
                            $boldKey = "{$bId}.r{$ri}";
                            $boldText = $run['text'];
                        } elseif (!$run['bold'] && $siblingKey === '') {
                            $siblingKey = "{$bId}.r{$ri}";
                        }
                    }
                    if ($boldKey !== '' && $siblingKey !== '') {
                        $targetPrefix = $bId;
                        break;
                    }
                }
            }
        }
        assertTrue($targetPrefix !== '' && $boldKey !== '' && $siblingKey !== '', 'SPK-02 must contain a mixed **bold** paragraph');

        ob_start();
        $mode = 'editor';
        require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
        $htmlBefore = (string) ob_get_clean();
        assertTrue(!str_contains($htmlBefore, '**'), 'SPK-02 HTML must contain zero literal **');
        assertTrue(str_contains($htmlBefore, '<strong data-field-key="' . $boldKey . '"'), "SPK-02 HTML must render <strong data-field-key=\"{$boldKey}\">");

        // Save edit to the sibling non-bold run only
        $editedMarker = 'SUNTINGAN_UJI_BOLD_PARITY';
        $canvasModel->save(
            'pengadaan_spk',
            $spkId,
            0,
            [$siblingKey => $editedMarker],
            [],
            (string) $doc['source_hash'],
            0,
            $adminId
        );

        // Reload and verify HTML + .docx XML preserve sibling bold run
        $docAfter = DocumentCanvasService::resolve('pengadaan_spk', $spkId, 0, $pdo);
        ob_start();
        $mode = 'editor';
        $doc = $docAfter;
        require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
        $htmlAfter = (string) ob_get_clean();

        assertTrue(str_contains($htmlAfter, $editedMarker), 'Reloaded HTML must contain saved override');
        assertTrue(str_contains($htmlAfter, '<strong data-field-key="' . $boldKey . '"'), 'Reloaded HTML must preserve sibling <strong> tag');
        assertTrue(str_contains($htmlAfter, SecurityHelper::e($boldText)), 'Reloaded HTML must preserve sibling bold text');

        WordExportService::exportDocx($docAfter, $tmpDocx);
        $zip = new ZipArchive();
        assertSame(true, $zip->open($tmpDocx), 'SPK-02 .docx must be valid ZIP');
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        assertTrue(str_contains($xml, $editedMarker), '.docx XML must contain saved override');
        assertTrue(!str_contains($xml, '**'), '.docx XML must contain zero literal **');

        $xd = new DOMDocument();
        $xd->loadXML($xml);
        $wx = new DOMXPath($xd);
        $wx->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $foundBoldRun = false;
        $trimmedBold = trim($boldText);
        foreach ($wx->query('//w:r[w:rPr/w:b]') ?: [] as $rNode) {
            if (str_contains($rNode->textContent, $trimmedBold)) {
                $foundBoldRun = true;
                break;
            }
        }
        assertTrue($foundBoldRun, ".docx XML must preserve bold <w:b/> run for '{$trimmedBold}'");
    } finally {
        $canvasModel->reset('pengadaan_spk', $spkId, 0);
        if (is_file($tmpDocx)) {
            @unlink($tmpDocx);
        }
    }
};

$tests['test_pengadaan_zero_items_multicategory_ssuk_lock_and_lpp_foto'] = static function (): void {
    $pdo = Database::pdo();
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);

    $tmpRekId = 0;
    $tmpKon0 = 0;
    $tmpKonMulti = 0;
    $tmpKonPerj = 0;
    $tmpFotoFile = '';
    $tmpDir = sys_get_temp_dir() . '/esar_t4_mc_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, npwp) VALUES ('CV. Uji MultiKat', 'Direktur Uji', '0123456789012345')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        // 1. 0-item KWT-eligible contract
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan,
                 metode_pemilihan, jenis_kontrak, bentuk_kontrak, kode_akun, cara_pembayaran, jumlah_termin,
                 tgl_mulai, tgl_selesai, waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'KWT-99/KU.01.04/XII/SARKDI-2098', '2098-12-10', 'Paket Uji Nol Item', 'barang',
                     'pengadaan_langsung', 'Lumsum', 'KWT', '521211', 'sekaligus', 1,
                     '2098-12-01', '2098-12-10', 10, 22200000, 20000000, 2200000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKon0 = (int) $pdo->lastInsertId();

        // Add signed PDF row on BAST to test can_edit === false lock
        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, 'BAST', 'BAST-99/PL.04.03/XII/SARKDI-2098', '2098-12-10', 'dummy_signed_lock.pdf')"
        )->execute([$tmpKon0]);
        $bastLocked = DocumentCanvasService::resolve('pengadaan_bast', $tmpKon0, 0, $pdo);
        assertSame(false, $bastLocked['can_edit'], 'Document with non-empty file_pdf must have can_edit === false');

        // 2. 2-category contract
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan,
                 metode_pemilihan, jenis_kontrak, bentuk_kontrak, kode_akun, cara_pembayaran, jumlah_termin,
                 tgl_mulai, tgl_selesai, waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'SPK-99/PL.04.03/XII/SARKDI-2098', '2098-12-10', 'Paket Uji Multi Kategori', 'barang',
                     'pengadaan_langsung', 'Lumsum', 'SPK', '521211', 'sekaligus', 1,
                     '2098-12-01', '2098-12-15', 15, 11655000, 10500000, 1155000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonMulti = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak_item (id_kontrak, kategori, no_urut, nama_item, spesifikasi, volume, satuan, harga_satuan, total_harga)
             VALUES (?, 'Perangkat', 1, 'Laptop Kerja', 'Core i7', 1, 'Unit', 10000000, 10000000),
                    (?, 'Aksesoris', 2, 'Mouse Wireless', 'Bluetooth', 2, 'Unit', 250000, 500000)"
        )->execute([$tmpKonMulti, $tmpKonMulti]);

        foreach (['pengadaan_spk', 'pengadaan_hps', 'pengadaan_bakn', 'pengadaan_bast', 'pengadaan_kwt'] as $dt) {
            // 0-item check
            $d0 = DocumentCanvasService::resolve($dt, $tmpKon0, 0, $pdo);
            ob_start();
            $doc = $d0;
            $mode = 'preview';
            require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
            $h0 = (string) ob_get_clean();
            assertTrue(!str_contains($h0, '{{') && !str_contains($h0, '**'), "0-item {$dt} HTML must have zero raw tokens");
            $p0 = $tmpDir . "/zero_{$dt}.docx";
            WordExportService::exportDocx($d0, $p0);
            assertTrue(is_file($p0) && filesize($p0) > 1024, "0-item {$dt} .docx must be valid >1KB");

            // 2-category check
            $dm = DocumentCanvasService::resolve($dt, $tmpKonMulti, 0, $pdo);
            ob_start();
            $doc = $dm;
            $mode = 'preview';
            require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
            $hm = (string) ob_get_clean();
            assertTrue(!str_contains($hm, '{{') && !str_contains($hm, '**'), "Multi-cat {$dt} HTML must have zero raw tokens");

            $pm = $tmpDir . "/multi_{$dt}.docx";
            WordExportService::exportDocx($dm, $pm);
            $zm = new ZipArchive();
            assertSame(true, $zm->open($pm), "Multi-cat {$dt} .docx must open as ZIP");
            $xm = (string) $zm->getFromName('word/document.xml');
            $zm->close();

            foreach (['I.', 'II.', 'PERANGKAT', 'AKSESORIS', 'Subtotal Perangkat', 'Subtotal Aksesoris'] as $marker) {
                assertTrue(str_contains($hm, $marker), "Multi-cat {$dt} HTML missing '{$marker}'");
                assertTrue(str_contains($xm, $marker), "Multi-cat {$dt} .docx XML missing '{$marker}'");
            }
        }

        // 3. SSUK include_spk_terms hidden when bentuk_kontrak === 'PERJ', shown for 'SPK'
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan,
                 metode_pemilihan, jenis_kontrak, bentuk_kontrak, cara_pembayaran, jumlah_termin,
                 tgl_mulai, tgl_selesai, waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'PERJ-99/PL.04.03/XII/SARKDI-2098', '2098-12-10', 'Paket Uji PERJ', 'barang',
                     'tender', 'Lumsum', 'PERJ', 'sekaligus', 1,
                     '2098-12-01', '2098-12-30', 30, 333000000, 300000000, 33000000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonPerj = (int) $pdo->lastInsertId();

        $ssukSpk = DocumentCanvasService::resolve('pengadaan_ssuk', $tmpKonMulti, 0, $pdo);
        $ssukPerj = DocumentCanvasService::resolve('pengadaan_ssuk', $tmpKonPerj, 0, $pdo);
        ob_start();
        $doc = $ssukSpk;
        $mode = 'preview';
        require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
        $htmlSsukSpk = (string) ob_get_clean();
        ob_start();
        $doc = $ssukPerj;
        $mode = 'preview';
        require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
        $htmlSsukPerj = (string) ob_get_clean();
        assertTrue(str_contains($htmlSsukSpk, 'LINGKUP PEKERJAAN'), 'SSUK for SPK must display SPK terms');
        assertTrue(!str_contains($htmlSsukPerj, 'LINGKUP PEKERJAAN'), 'SSUK for PERJ must hide SPK terms');

        // 4. LPP foto_grid HTML URL + PhpWord 4:3 white-padded JPEG + temp cleanup
        $fotoDir = SARSIP_ROOT . '/uploads/pengadaan_dokumentasi';
        if (!is_dir($fotoDir)) {
            mkdir($fotoDir, 0755, true);
        }
        $tmpFotoFile = 'test_lpp_' . bin2hex(random_bytes(5)) . '.jpg';
        $img = imagecreatetruecolor(800, 400); // 2:1 landscape to verify 4:3 padding without crop
        $blue = imagecolorallocate($img, 30, 80, 180);
        imagefill($img, 0, 0, $blue);
        imagejpeg($img, $fotoDir . '/' . $tmpFotoFile, 85);

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumentasi (id_kontrak, kode_laporan, kategori, file_path, keterangan, diunggah_pada)
             VALUES (?, 'LPP', 'sebelum', ?, 'Kondisi Awal Uji', NOW())"
        )->execute([$tmpKonMulti, $tmpFotoFile]);
        $fotoId = (int) $pdo->lastInsertId();

        $beforeTmpJpgs = glob(sys_get_temp_dir() . '/esar_lpp_*.jpg') ?: [];
        $lppDoc = DocumentCanvasService::resolve('pengadaan_lpp', $tmpKonMulti, 0, $pdo);
        ob_start();
        $doc = $lppDoc;
        $mode = 'preview';
        require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
        $htmlLpp = (string) ob_get_clean();
        assertTrue(
            str_contains($htmlLpp, '?action=file_view&amp;scope=pengadaan_dokumentasi&amp;id=' . $fotoId)
                || str_contains($htmlLpp, '?action=file_view&scope=pengadaan_dokumentasi&id=' . $fotoId),
            'LPP HTML must reference file_view URL with id_foto'
        );

        $lppDocx = $tmpDir . '/lpp_foto.docx';
        WordExportService::exportDocx($lppDoc, $lppDocx);
        $afterTmpJpgs = glob(sys_get_temp_dir() . '/esar_lpp_*.jpg') ?: [];
        assertSame($beforeTmpJpgs, $afterTmpJpgs, 'LPP temp padded JPEGs must be cleaned up after exportDocx()');

        $zl = new ZipArchive();
        assertSame(true, $zl->open($lppDocx), 'LPP .docx must be valid ZIP');
        $found43 = false;
        $ratios = [];
        for ($i = 0; $i < $zl->numFiles; $i++) {
            $nm = (string) $zl->getNameIndex($i);
            if (!str_starts_with($nm, 'word/media/') || !preg_match('/\.jpe?g$/i', $nm)) {
                continue;
            }
            $imgBytes = (string) $zl->getFromName($nm);
            $info = @getimagesizefromstring($imgBytes);
            if (is_array($info) && $info[1] > 0) {
                $aspect = $info[0] / $info[1];
                $ratios[] = "{$nm}=" . round($aspect, 3) . " ({$info[0]}x{$info[1]})";
                if (abs($aspect - (4 / 3)) < 0.05) {
                    $found43 = true;
                }
            }
        }
        $zl->close();
        assertTrue($found43, 'LPP .docx must embed a 4:3 padded JPEG photo in word/media/, found: ' . implode(', ', $ratios));
    } finally {
        if ($tmpFotoFile !== '' && is_file(SARSIP_ROOT . '/uploads/pengadaan_dokumentasi/' . $tmpFotoFile)) {
            @unlink(SARSIP_ROOT . '/uploads/pengadaan_dokumentasi/' . $tmpFotoFile);
        }
        foreach ([$tmpKonPerj, $tmpKonMulti, $tmpKon0] as $cid) {
            if ($cid > 0) {
                $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$cid]);
            }
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);
    }
};

$tests['test_pengadaan_zip_service_docx_override_and_arsip'] = static function (): void {
    assertTrue(class_exists('PengadaanZipService'), 'PengadaanZipService class must exist');
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $spkId = (int) spk02_fixture($pdo)['id_kontrak'];
    assertTrue($spkId > 0, 'SPK-02 must exist');

    $canvasModel = new DocumentCanvasModel($pdo);
    $zipPath = '';
    $arsipZipPath = '';
    $tmpPdfFile = '';

    try {
        $doc = DocumentCanvasService::resolve('pengadaan_spk', $spkId, 0, $pdo);
        $overrideKey = '';
        foreach (array_keys($doc['fields']) as $fk) {
            if (str_starts_with($fk, 'para_') || str_starts_with($fk, 'sub_')) {
                $overrideKey = $fk;
                break;
            }
        }
        assertTrue($overrideKey !== '', 'SPK-02 must expose editable paragraph/subtitle field key');
        $marker = 'OVERRIDE_ZIP_TEST_MARKER_2026';
        $canvasModel->save('pengadaan_spk', $spkId, 0, [$overrideKey => $marker], [], (string) $doc['source_hash'], 0, $adminId);

        $res = PengadaanZipService::createZip($spkId, ['SPK', 'KAK', 'HPS'], 'docx', $pdo);
        $zipPath = (string) ($res['path'] ?? '');
        assertTrue($zipPath !== '' && is_file($zipPath), 'ZIP docx file must exist');
        assertSame(3, (int) ($res['count'] ?? 0), 'ZIP docx must contain 3 files');

        $zip = new ZipArchive();
        assertSame(true, $zip->open($zipPath), 'ZIP docx must be readable');
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = (string) $zip->getNameIndex($i);
        }
        assertSame(['01_KAK.docx', '02_HPS.docx', '03_SPK.docx'], $names, 'ZIP docx files must be ordered chronologically');

        $spkBytes = (string) $zip->getFromName('03_SPK.docx');
        $zip->close();
        $tmpSpk = $zipPath . '_spk.docx';
        file_put_contents($tmpSpk, $spkBytes);
        $sz = new ZipArchive();
        assertSame(true, $sz->open($tmpSpk), 'Extracted 03_SPK.docx must be valid ZIP');
        $spkXml = (string) $sz->getFromName('word/document.xml');
        $sz->close();
        @unlink($tmpSpk);
        assertTrue(str_contains($spkXml, $marker), 'ZIP exported SPK.docx must reflect saved Canvas text override');

        // Mode 'arsip': temp PDF row on KAK (updated back to NULL in finally)
        $arsipDir = SARSIP_ROOT . '/uploads/pengadaan_arsip';
        if (!is_dir($arsipDir)) {
            mkdir($arsipDir, 0755, true);
        }
        $tmpPdfFile = 'test_arsip_' . bin2hex(random_bytes(5)) . '.pdf';
        file_put_contents($arsipDir . '/' . $tmpPdfFile, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        $pdo->prepare("UPDATE pengadaan_dokumen SET file_pdf = ? WHERE id_kontrak = ? AND kode_dokumen = 'KAK'")
            ->execute([$tmpPdfFile, $spkId]);

        $arsipRes = PengadaanZipService::createZip($spkId, [], 'arsip', $pdo);
        $arsipZipPath = (string) ($arsipRes['path'] ?? '');
        assertTrue($arsipZipPath !== '' && is_file($arsipZipPath), 'ZIP arsip file must exist');
        assertSame(1, (int) ($arsipRes['count'] ?? 0), 'ZIP arsip must include 1 signed PDF');
    } finally {
        $pdo->prepare("UPDATE pengadaan_dokumen SET file_pdf = NULL WHERE id_kontrak = ? AND kode_dokumen = 'KAK'")
            ->execute([$spkId]);
        $canvasModel->reset('pengadaan_spk', $spkId, 0);
        if ($tmpPdfFile !== '' && is_file(SARSIP_ROOT . '/uploads/pengadaan_arsip/' . $tmpPdfFile)) {
            @unlink(SARSIP_ROOT . '/uploads/pengadaan_arsip/' . $tmpPdfFile);
        }
        if ($zipPath !== '' && is_file($zipPath)) {
            @unlink($zipPath);
        }
        if ($arsipZipPath !== '' && is_file($arsipZipPath)) {
            @unlink($arsipZipPath);
        }
    }
};

$tests['test_doc_canvas_controller_nav_docs_pengadaan'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $spkId = (int) spk02_fixture($pdo)['id_kontrak'];
    $tplId = (int) $pdo->query("SELECT id_template FROM pengadaan_template WHERE kode_dokumen = 'SPK' AND kategori = 'jasa_lainnya' LIMIT 1")->fetchColumn();
    assertTrue($spkId > 0 && $tplId > 0, 'SPK-02 and SPK template must exist');

    $runShow = static function (string $docType, int $refId) use ($adminId): string {
        $payload = base64_encode(json_encode([
            'root' => SARSIP_ROOT,
            'uid' => $adminId,
            'doc_type' => $docType,
            'ref_id' => $refId,
        ], JSON_THROW_ON_ERROR));
        $script = <<<'PHP'
$cfg = json_decode(base64_decode($argv[1]), true);
define('SARSIP_ROOT', $cfg['root']);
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
require_once SARSIP_ROOT . '/models/AppSettingModel.php';
require_once SARSIP_ROOT . '/controllers/DocCanvasApiController.php';
$_SESSION = [
    'auth_user' => ['id_user' => $cfg['uid'], 'role' => 'administrator', 'username' => 'admin', 'nama_lengkap' => 'Admin'],
    'status' => 'login', 'id_user' => $cfg['uid'], 'role' => 'administrator', '_csrf_token' => bin2hex(random_bytes(16)),
];
$_GET = ['page' => 'doc_canvas', 'doc_type' => $cfg['doc_type'], 'ref_id' => (string) $cfg['ref_id'], 'sub_id' => '0'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/index.php';
ob_start();
(new DocCanvasApiController())->show();
echo ob_get_clean();
PHP;
        $proc = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-r', $script, $payload], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $out = '';
        if (is_resource($proc)) {
            fclose($pipes[0]);
            $out = (string) stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }
        return $out;
    };

    $spkHtml = $runShow('pengadaan_spk', $spkId);
    assertTrue(str_contains($spkHtml, 'id="docNavSelect"'), 'DocCanvasApiController::show() must populate navDocs for pengadaan_spk');
    assertTrue(str_contains($spkHtml, 'id="btnDocNavPrev"'), 'pengadaan_spk must render prev nav link');
    assertTrue(str_contains($spkHtml, 'id="btnDocNavNext"'), 'pengadaan_spk must render next nav link');

    $tplHtml = $runShow('pengadaan_tpl', $tplId);
    assertTrue(!str_contains($tplHtml, 'id="docNavSelect"'), 'DocCanvasApiController::show() must omit navDocs for pengadaan_tpl');
};

$tests['test_pengadaan_fix_round_1_lpp_pagination_styles_and_termin_subid'] = static function (): void {
    $pdo = Database::pdo();
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);

    $tmpRekId = 0;
    $tmpKonLpp = 0;
    $tmpKonTermin = 0;
    $tmpFotoFile = '';
    $tmpFotoFile2 = '';
    $tmpDir = sys_get_temp_dir() . '/esar_t4_fr1_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. FixRound1 Uji', 'Dir FR1')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        // 1. LPP with ONLY 'pelaksanaan' photos ('sebelum' empty): no extra blank page in Word XML or HTML
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan,
                 metode_pemilihan, jenis_kontrak, bentuk_kontrak, cara_pembayaran, jumlah_termin,
                 tgl_mulai, tgl_selesai, waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'SPK-FR1/PL.04.03/XII/SARKDI-2098', '2098-12-10', 'Paket Uji FR1 LPP', 'barang',
                     'pengadaan_langsung', 'Lumsum', 'SPK', 'sekaligus', 1,
                     '2098-12-01', '2098-12-15', 15, 11100000, 10000000, 1100000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonLpp = (int) $pdo->lastInsertId();

        $fotoDir = SARSIP_ROOT . '/uploads/pengadaan_dokumentasi';
        if (!is_dir($fotoDir)) {
            mkdir($fotoDir, 0755, true);
        }
        $img = imagecreatetruecolor(640, 480);
        imagefill($img, 0, 0, imagecolorallocate($img, 20, 120, 60));
        $tmpFotoFile = 'test_fr1_pel1_' . bin2hex(random_bytes(4)) . '.jpg';
        $tmpFotoFile2 = 'test_fr1_pel2_' . bin2hex(random_bytes(4)) . '.jpg';
        imagejpeg($img, $fotoDir . '/' . $tmpFotoFile, 85);
        imagejpeg($img, $fotoDir . '/' . $tmpFotoFile2, 85);

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumentasi (id_kontrak, kode_laporan, kategori, file_path, keterangan, diunggah_pada)
             VALUES (?, 'LPP', 'pelaksanaan', ?, 'Pelaksanaan Uji 1', NOW()),
                    (?, 'LPP', 'sesudah', ?, 'Sesudah Uji 2', NOW())"
        )->execute([$tmpKonLpp, $tmpFotoFile, $tmpKonLpp, $tmpFotoFile2]);

        $lppDoc = DocumentCanvasService::resolve('pengadaan_lpp', $tmpKonLpp, 0, $pdo);
        ob_start();
        $doc = $lppDoc;
        $mode = 'preview';
        require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
        $htmlLpp = (string) ob_get_clean();

        // HTML must keep first photo grid (pelaksanaan) on the same <article> sheet as the preceding lampiran judul,
        // and open a new sheet before the second category (sesudah).
        $dom = new DOMDocument();
        $prevErr = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $htmlLpp);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        $xpath = new DOMXPath($dom);
        $sheets = $xpath->query('//article[contains(@class,"doc-canvas-sheet")]');
        $foundCombined = false;
        foreach ($sheets ?: [] as $sheet) {
            $txt = $sheet->textContent;
            if (str_contains($txt, 'DOKUMENTASI PELAKSANAAN PEKERJAAN') && str_contains($txt, 'Pelaksanaan Uji 1')) {
                $foundCombined = true;
            }
            assertTrue(!(str_contains($txt, 'Pelaksanaan Uji 1') && str_contains($txt, 'Sesudah Uji 2')), 'Sesudah photos must paginate onto a new sheet after pelaksanaan');
        }
        assertTrue($foundCombined, 'HTML must keep first non-empty foto_grid chunk (pelaksanaan) on the open sheet with judul_24');

        // Word XML must NOT have a page break between judul_24 and the first photo table,
        // and MUST have a page break between pelaksanaan and sesudah.
        $lppDocx = $tmpDir . '/fr1_lpp.docx';
        WordExportService::exportDocx($lppDoc, $lppDocx);
        $zl = new ZipArchive();
        assertSame(true, $zl->open($lppDocx), 'FR1 LPP .docx must be valid ZIP');
        $xmlLpp = (string) $zl->getFromName('word/document.xml');
        $zl->close();

        $posPelTitle = strpos($xmlLpp, 'Foto Masa Pelaksanaan (50%)');
        $posLampTitle = strpos($xmlLpp, 'DOKUMENTASI PELAKSANAAN PEKERJAAN');
        $posSesTitle = strpos($xmlLpp, 'Foto Sesudah Pelaksanaan (100%)');
        assertTrue($posLampTitle !== false && $posPelTitle !== false && $posSesTitle !== false, 'LPP .docx must include lampiran title, pelaksanaan title, and sesudah title');
        $betweenLampAndPel = substr($xmlLpp, $posLampTitle, $posPelTitle - $posLampTitle);
        assertTrue(!str_contains($betweenLampAndPel, 'w:type="page"'), 'LPP .docx must NOT emit an extra page break before first non-empty foto_grid (pelaksanaan)');
        $betweenPelAndSes = substr($xmlLpp, $posPelTitle, $posSesTitle - $posPelTitle);
        assertTrue(str_contains($betweenPelAndSes, 'w:type="page"'), 'LPP .docx must emit a page break between pelaksanaan and sesudah photo pages');

        // 2. Global CSS vars on .doc-canvas-sheet + per-element align/lineHeight in Word XML
        assertTrue(str_contains($htmlLpp, 'font-size:var(--doc-font-size, 9.5pt)'), '.doc-canvas-sheet must use var(--doc-font-size, 9.5pt)');
        assertTrue(str_contains($htmlLpp, 'line-height:var(--doc-line-height, 1.3)'), '.doc-canvas-sheet must use var(--doc-line-height, 1.3)');

        $styledDoc = DocumentCanvasService::resolve('pengadaan_spk', $tmpKonLpp, 0, $pdo);
        $targetKey = '';
        $targetSnippet = '';
        foreach ($styledDoc['extra']['blocks'] ?? [] as $blk) {
            if (($blk['type'] ?? '') === 'paragraf' && !empty($blk['runs'])) {
                $targetKey = (string) $blk['runs'][0]['key'];
                $targetSnippet = trim((string) $blk['runs'][0]['text']);
                if ($targetSnippet !== '' && mb_strlen($targetSnippet, 'UTF-8') >= 10) {
                    $targetSnippet = mb_substr($targetSnippet, 0, 20, 'UTF-8');
                    break;
                }
            }
        }
        assertTrue($targetKey !== '', 'SPK test contract must have a paragraph run key for style test');
        $styledDoc['styles'] = [
            'global' => ['fontSizePt' => 11.5, 'lineHeight' => 1.5],
            'elements' => [
                $targetKey => ['align' => 'center', 'lineHeight' => 1.75],
            ],
        ];
        $styledDocx = $tmpDir . '/fr1_styles.docx';
        WordExportService::exportDocx($styledDoc, $styledDocx);
        $zs = new ZipArchive();
        assertSame(true, $zs->open($styledDocx), 'Styled SPK .docx must be valid ZIP');
        $xmlStyled = (string) $zs->getFromName('word/document.xml');
        $zs->close();

        $xd = new DOMDocument();
        $xd->loadXML($xmlStyled);
        $wx = new DOMXPath($xd);
        $wx->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $matchedAlign = false;
        $matchedLine = false;
        foreach ($wx->query('//w:p') ?: [] as $pNode) {
            if (!str_contains($pNode->textContent, $targetSnippet)) {
                continue;
            }
            $jc = $wx->evaluate('string(w:pPr/w:jc/@w:val)', $pNode);
            $line = (int) $wx->evaluate('string(w:pPr/w:spacing/@w:line)', $pNode);
            if ($jc === 'center') {
                $matchedAlign = true;
            }
            if ($line >= 400) { // 1.75 * 240 = 420
                $matchedLine = true;
            }
        }
        assertTrue($matchedAlign, "PengadaanWordBuilder must emit w:jc='center' for elStyles[{$targetKey}]['align']");
        assertTrue($matchedLine, "PengadaanWordBuilder must emit w:spacing/@w:line >= 400 (1.75x) for elStyles[{$targetKey}]['lineHeight']");

        // 3. Termin contract rejects sub_id=0 and sub_id=99 (prevents split-brain draft key)
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nomor_kontrak, tanggal_kontrak, nama_pekerjaan, kategori_pengadaan,
                 metode_pemilihan, jenis_kontrak, bentuk_kontrak, cara_pembayaran, jumlah_termin,
                 tgl_mulai, tgl_selesai, waktu_pelaksanaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, 'SPK-FR1T/PL.04.03/XII/SARKDI-2098', '2098-12-10', 'Paket Uji FR1 Termin', 'jasa_lainnya',
                     'pengadaan_langsung', 'Lumsum', 'SPK', 'termin', 2,
                     '2098-12-01', '2098-12-30', 30, 111000000, 100000000, 11000000)"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonTermin = (int) $pdo->lastInsertId();

        foreach ([0, 99] as $badSubId) {
            $threw = false;
            try {
                DocumentCanvasService::resolve('pengadaan_bapp', $tmpKonTermin, $badSubId, $pdo);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            assertTrue($threw, "Termin pengadaan_bapp with sub_id={$badSubId} must throw InvalidArgumentException");
        }
        $validTerminDoc = DocumentCanvasService::resolve('pengadaan_bapp', $tmpKonTermin, 1, $pdo);
        assertSame('BAPP_1', $validTerminDoc['extra']['kode_dokumen'] ?? '', 'Termin pengadaan_bapp with sub_id=1 must resolve BAPP_1');
    } finally {
        foreach ([$tmpFotoFile, $tmpFotoFile2] as $fn) {
            if ($fn !== '' && is_file(SARSIP_ROOT . '/uploads/pengadaan_dokumentasi/' . $fn)) {
                @unlink(SARSIP_ROOT . '/uploads/pengadaan_dokumentasi/' . $fn);
            }
        }
        foreach ([$tmpKonTermin, $tmpKonLpp] as $cid) {
            if ($cid > 0) {
                $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$cid]);
            }
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);
    }
};

$tests['test_pengadaan_rekanan_bidi_npwp_crud_and_delete_guards'] = static function (): void {
    assertTrue(class_exists('PengadaanRekananModel'), 'PengadaanRekananModel class must exist');

    $pdo = Database::pdo();
    $model = new PengadaanRekananModel($pdo);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($ppkId > 0, 'Active pejabat required for contract link guard test');

    $rekDir = SARSIP_ROOT . '/uploads/pengadaan_rekanan';
    if (!is_dir($rekDir)) {
        mkdir($rekDir, 0755, true);
    }

    $tmpRekId = 0;
    $tmpRekLinkedId = 0;
    $tmpKonId = 0;
    $tmpPdf1 = '';
    $tmpPdf2 = '';

    try {
        // Review Focus #1: Bidi-wrapped NPWP must strip invisible chars and match existing CV. Mitra Persada
        $bidiDupThrown = false;
        try {
            $model->create([
                'nama_perusahaan' => 'PT. Duplikat Bidi Uji',
                'nama_direktur' => 'Direktur Uji',
                'npwp' => "\u{202D}0023346455811000\u{202C}",
            ]);
        } catch (InvalidArgumentException) {
            $bidiDupThrown = true;
        }
        assertTrue($bidiDupThrown, 'Bidi-wrapped NPWP duplicate against CV. Mitra Persada must be rejected');

        // Create with invisible marks on other text fields too — must be stripped before persistence
        $tmpRekId = $model->create([
            'nama_perusahaan' => "\u{200B}CV. Task5 Uji\u{FEFF}",
            'nama_direktur' => "\u{202A}Budi Uji\u{202C}",
            'npwp' => "\u{202D}9998887776665551\u{202C}",
            'alamat' => 'Jl. Uji No. 5',
            'email' => 'uji@example.com',
            'no_hp' => '08123456789',
            'nama_bank' => 'BRI',
            'no_rekening' => '1234567890',
            'atas_nama_rekening' => 'CV. Task5 Uji',
        ]);
        assertTrue($tmpRekId > 0, 'Vendor create() must return positive id');

        $found = $model->find($tmpRekId);
        assertTrue(is_array($found), 'Vendor find() must return created row');
        assertSame('CV. Task5 Uji', (string) $found['nama_perusahaan'], 'nama_perusahaan must strip invisible chars');
        assertSame('Budi Uji', (string) $found['nama_direktur'], 'nama_direktur must strip invisible chars');
        assertSame('9998887776665551', (string) $found['npwp'], 'npwp must strip bidi marks');

        // Duplicate check on update() against existing CV. Mitra Persada must also fail
        $updDupThrown = false;
        try {
            $model->update($tmpRekId, ['npwp' => "\u{202D}00.233.464.5-581.1000\u{202C}"]);
        } catch (InvalidArgumentException) {
            $updDupThrown = true;
        }
        assertTrue($updDupThrown, 'update() with formatted+bidi duplicate NPWP must be rejected');

        // Update vendor cleanly (keeping own NPWP allowed)
        $okUpd = $model->update($tmpRekId, [
            'nama_perusahaan' => 'CV. Task5 Uji Rev',
            'npwp' => '9998887776665551',
            'no_hp' => '08111111111',
        ]);
        assertSame(true, $okUpd, 'Vendor update() must succeed');
        $foundAfter = $model->find($tmpRekId);
        assertSame('CV. Task5 Uji Rev', (string) ($foundAfter['nama_perusahaan'] ?? ''), 'Updated vendor name must persist');
        assertSame('08111111111', (string) ($foundAfter['no_hp'] ?? ''), 'Updated phone must persist');

        // Add legalitas doc, update metadata + replace file, then verify delete cleans up physical PDF
        $tmpPdf1 = 'test_rek_doc1_' . bin2hex(random_bytes(5)) . '.pdf';
        $tmpPdf2 = 'test_rek_doc2_' . bin2hex(random_bytes(5)) . '.pdf';
        file_put_contents($rekDir . '/' . $tmpPdf1, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        file_put_contents($rekDir . '/' . $tmpPdf2, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $docId = $model->addDokumen($tmpRekId, [
            'jenis_dokumen' => "\u{200B}NIB",
            'nomor_dokumen' => 'NIB-TEST-001',
            'tanggal_dokumen' => '2026-12-01',
        ], $tmpPdf1);
        assertTrue($docId > 0, 'addDokumen() must return positive id');

        $docs = $model->listDokumen($tmpRekId);
        assertSame(1, count($docs), 'listDokumen() must return 1 row');
        assertSame('NIB', (string) $docs[0]['jenis_dokumen'], 'addDokumen() must strip invisible chars');

        $okDocUpd = $model->updateDokumen($docId, [
            'jenis_dokumen' => 'SIUP',
            'nomor_dokumen' => 'SIUP-TEST-002',
            'tanggal_dokumen' => '2026-12-02',
        ], $tmpPdf2);
        assertSame(true, $okDocUpd, 'updateDokumen() must succeed');
        assertTrue(!is_file($rekDir . '/' . $tmpPdf1), 'updateDokumen() must remove replaced old PDF');
        assertTrue(is_file($rekDir . '/' . $tmpPdf2), 'updateDokumen() must keep new PDF');

        $docRow = $model->findDokumen($docId);
        assertSame('SIUP', (string) ($docRow['jenis_dokumen'] ?? ''), 'Updated doc type must persist');
        assertSame($tmpPdf2, (string) ($docRow['file_path'] ?? ''), 'Updated doc file_path must persist');

        // all() counts must include our vendor & its doc
        $all = $model->all();
        $foundInAll = null;
        foreach ($all as $r) {
            if ((int) ($r['id_rekanan'] ?? 0) === $tmpRekId) {
                $foundInAll = $r;
                break;
            }
        }
        assertTrue(is_array($foundInAll), 'all() must include newly created vendor');
        assertSame(1, (int) ($foundInAll['jumlah_dokumen'] ?? 0), 'all() must report jumlah_dokumen = 1');
        assertSame(0, (int) ($foundInAll['jumlah_kontrak_total'] ?? -1), 'all() must report jumlah_kontrak_total = 0');

        // Unlinked vendor delete MUST succeed and clean up physical PDF
        assertSame(true, $model->delete($tmpRekId), 'delete() unlinked vendor must return true');
        assertSame(null, $model->find($tmpRekId), 'Deleted vendor must not be found');
        assertTrue(!is_file($rekDir . '/' . $tmpPdf2), 'Deleting unlinked vendor must delete its physical legalitas PDF');
        $tmpRekId = 0;

        // Linked vendor (even soft-deleted contract) MUST block delete()
        $tmpRekLinkedId = $model->create([
            'nama_perusahaan' => 'CV. Task5 Linked SoftDel',
            'nama_direktur' => 'Dir Linked',
            'npwp' => '9998887776665552',
        ]);
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan, id_ppk, nama_pekerjaan, deleted_at, alasan_hapus)
             VALUES (?, ?, 'Paket Soft Deleted Uji T5', NOW(), 'Uji blokir hapus penyedia')"
        )->execute([$tmpRekLinkedId, $ppkId]);
        $tmpKonId = (int) $pdo->lastInsertId();

        $blocked = false;
        try {
            $model->delete($tmpRekLinkedId);
        } catch (RuntimeException) {
            $blocked = true;
        }
        assertTrue($blocked, 'delete() must block vendor linked to a soft-deleted pengadaan_kontrak');
        assertTrue($model->find($tmpRekLinkedId) !== null, 'Blocked vendor must remain in DB');
    } finally {
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        if ($tmpRekLinkedId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekLinkedId]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach ([$tmpPdf1, $tmpPdf2] as $fn) {
            if ($fn !== '' && is_file($rekDir . '/' . $fn)) {
                @unlink($rekDir . '/' . $fn);
            }
        }
    }
};

$tests['test_pengadaan_legalitas_pdf_validation'] = static function (): void {
    assertTrue(class_exists('PengadaanRekananModel'), 'PengadaanRekananModel class must exist');

    $tmpDir = sys_get_temp_dir() . '/esar_t5_pdf_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);

    try {
        // 1. Valid minimal PDF
        $validPdf = $tmpDir . '/valid.pdf';
        file_put_contents($validPdf, "%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\ntrailer<<>>\n%%EOF\n");
        PengadaanRekananModel::assertValidPdfFile('legalitas.pdf', $validPdf);

        // 2. Non-PDF text file disguised as .pdf
        $fakeText = $tmpDir . '/fake.pdf';
        file_put_contents($fakeText, 'Bukan file PDF asli');
        $threwFake = false;
        try {
            PengadaanRekananModel::assertValidPdfFile('fake.pdf', $fakeText);
        } catch (InvalidArgumentException) {
            $threwFake = true;
        }
        assertTrue($threwFake, 'Plain text disguised as .pdf must be rejected');

        // 3. PHP payload disguised as .pdf
        $fakePhp = $tmpDir . '/shell.pdf';
        file_put_contents($fakePhp, "<?php echo 'pwn'; ?>");
        $threwPhp = false;
        try {
            PengadaanRekananModel::assertValidPdfFile('shell.pdf', $fakePhp);
        } catch (InvalidArgumentException) {
            $threwPhp = true;
        }
        assertTrue($threwPhp, 'PHP script disguised as .pdf must be rejected');

        // 4. Real %PDF magic bytes with wrong extension (.php / .jpg)
        $wrongExt = $tmpDir . '/magic.php';
        file_put_contents($wrongExt, "%PDF-1.4\n<?php echo 1; ?>\n%%EOF\n");
        $threwExt = false;
        try {
            PengadaanRekananModel::assertValidPdfFile('magic.php', $wrongExt);
        } catch (InvalidArgumentException) {
            $threwExt = true;
        }
        assertTrue($threwExt, 'Fake %PDF with .php extension must be rejected');

        $threwJpg = false;
        try {
            PengadaanRekananModel::assertValidPdfFile('magic.jpg', $validPdf);
        } catch (InvalidArgumentException) {
            $threwJpg = true;
        }
        assertTrue($threwJpg, 'Valid %PDF bytes with .jpg extension must be rejected');

        // 5. Polyglot starting with whitespace/garbage before %PDF
        $poly = $tmpDir . '/poly.pdf';
        file_put_contents($poly, "GIF89a%PDF-1.4\n%%EOF\n");
        $threwPoly = false;
        try {
            PengadaanRekananModel::assertValidPdfFile('poly.pdf', $poly);
        } catch (InvalidArgumentException) {
            $threwPoly = true;
        }
        assertTrue($threwPoly, 'Polyglot file without %PDF at offset 0 must be rejected');
    } finally {
        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);
    }
};

$tests['test_file_view_pengadaan_scopes_rbac_history_and_traversal'] = static function (): void {
    $pdo = Database::pdo();
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);

    $dirs = [
        'pengadaan_arsip' => SARSIP_ROOT . '/uploads/pengadaan_arsip',
        'pengadaan_rekanan' => SARSIP_ROOT . '/uploads/pengadaan_rekanan',
        'pengadaan_dokumentasi' => SARSIP_ROOT . '/uploads/pengadaan_dokumentasi',
    ];
    foreach ($dirs as $d) {
        if (!is_dir($d)) {
            mkdir($d, 0755, true);
        }
    }

    $tmpRekId = 0;
    $tmpKonId = 0;
    $tmpFiles = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. FileView Uji T5', 'Dir FV')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan, id_ppk, nama_pekerjaan) VALUES (?, ?, 'Paket FV Uji T5')"
        )->execute([$tmpRekId, $ppkId]);
        $tmpKonId = (int) $pdo->lastInsertId();

        $fArsip = 'fv_arsip_' . bin2hex(random_bytes(5)) . '.pdf';
        $fHist = 'fv_hist_' . bin2hex(random_bytes(5)) . '.pdf';
        $fRek = 'fv_rek_' . bin2hex(random_bytes(5)) . '.pdf';
        $fFoto = 'fv_foto_' . bin2hex(random_bytes(5)) . '.jpg';
        $tmpFiles = [
            $dirs['pengadaan_arsip'] . '/' . $fArsip,
            $dirs['pengadaan_arsip'] . '/' . $fHist,
            $dirs['pengadaan_rekanan'] . '/' . $fRek,
            $dirs['pengadaan_dokumentasi'] . '/' . $fFoto,
        ];
        file_put_contents($tmpFiles[0], "%PDF-1.4\n%%EOF\n");
        file_put_contents($tmpFiles[1], "%PDF-1.4\n%%EOF\n");
        file_put_contents($tmpFiles[2], "%PDF-1.4\n%%EOF\n");
        $img = imagecreatetruecolor(100, 100);
        imagejpeg($img, $tmpFiles[3], 80);

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, file_pdf) VALUES (?, 'SPK', ?)"
        )->execute([$tmpKonId, $fArsip]);
        $idDok = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen_riwayat (id_dokumen, id_kontrak, kode_dokumen, file_pdf, peristiwa, dicatat_pada)
             VALUES (?, ?, 'SPK', ?, 'ganti_pdf', NOW())"
        )->execute([$idDok, $tmpKonId, $fHist]);
        $idRiwayat = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_rekanan_dokumen (id_rekanan, jenis_dokumen, file_path) VALUES (?, 'NIB', ?)"
        )->execute([$tmpRekId, $fRek]);
        $idRekDok = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumentasi (id_kontrak, kode_laporan, kategori, file_path, diunggah_pada)
             VALUES (?, 'LPP', 'sebelum', ?, NOW())"
        )->execute([$tmpKonId, $fFoto]);
        $idFoto = (int) $pdo->lastInsertId();

        // Traversal DB records
        $pdo->prepare(
            "INSERT INTO pengadaan_rekanan_dokumen (id_rekanan, jenis_dokumen, file_path) VALUES (?, 'NPWP_PERUSAHAAN', '../config/database.php')"
        )->execute([$tmpRekId]);
        $idTravRek = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, file_pdf) VALUES (?, 'KAK', '../../etc/passwd')"
        )->execute([$tmpKonId]);
        $idTravArsip = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO pengadaan_dokumentasi (id_kontrak, kode_laporan, kategori, file_path, diunggah_pada)
             VALUES (?, 'LPP', 'pelaksanaan', '../doc_asli/secret.pdf', NOW())"
        )->execute([$tmpKonId]);
        $idTravFoto = (int) $pdo->lastInsertId();

        $scopes = [
            ['pengadaan_arsip', $idDok, false, $tmpFiles[0], $idTravArsip],
            ['pengadaan_arsip', $idRiwayat, true, $tmpFiles[1], $idTravArsip],
            ['pengadaan_rekanan', $idRekDok, false, $tmpFiles[2], $idTravRek],
            ['pengadaan_dokumentasi', $idFoto, false, $tmpFiles[3], $idTravFoto],
        ];

        $allowUsers = [
            ['id_user' => 1, 'role' => 'administrator'],
            ['id_user' => 2, 'role' => 'pengadaan'],
        ];
        $denyUsers = [
            null,
            ['id_user' => 3, 'role' => 'admin'],
            ['id_user' => 4, 'role' => 'kepegawaian'],
            ['id_user' => 5, 'role' => 'keuangan'],
        ];

        foreach ($scopes as [$scope, $id, $isHist, $expectedPath, $travId]) {
            $tag = $scope . ($isHist ? '&history=1' : '');

            foreach ($allowUsers as $u) {
                $res = FileViewController::authorizeAndResolve($scope, $id, 'inline', null, $u, $pdo, 'logo', $isHist);
                assertSame(200, $res['status'], "{$tag} must return 200 for {$u['role']}, got {$res['status']}: {$res['error']}");
                assertSame(realpath($expectedPath), $res['path'], "{$tag} resolved path mismatch for {$u['role']}");
            }

            foreach ($denyUsers as $du) {
                $rLabel = $du === null ? 'guest' : $du['role'];
                $res = FileViewController::authorizeAndResolve($scope, $id, 'inline', null, $du, $pdo, 'logo', $isHist);
                assertSame(403, $res['status'], "{$tag} must return 403 for {$rLabel}, got {$res['status']}");
            }

            // Traversal checks: resolveSafePath() and DB-stored ../ payload
            assertSame(null, FileViewController::resolveSafePath($scope, '../secret.pdf'), "resolveSafePath must block ../ on {$scope}");
            assertSame(null, FileViewController::resolveSafePath($scope, '..\\secret.pdf'), "resolveSafePath must block ..\\ on {$scope}");
            $travRes = FileViewController::authorizeAndResolve($scope, $travId, 'inline', null, $allowUsers[0], $pdo, 'logo', false);
            assertSame(404, $travRes['status'], "{$scope} must reject traversal DB filename");
        }
    } finally {
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach ($tmpFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
};

$tests['test_pengadaan_penyedia_routes_rbac_and_csrf'] = static function (): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';

    $pageExpect = [
        'pengadaan_penyedia' => ['administrator', 'pengadaan'],
        'pengadaan_penyedia_detail' => ['administrator', 'pengadaan'],
    ];
    foreach ($pageExpect as $name => $roles) {
        $def = $routes['page'][$name] ?? null;
        assertTrue(is_array($def), "Route page:{$name} must be registered");
        assertSame('GET', $def['method'] ?? '', "Route page:{$name} must be GET");
        assertSame($roles, $def['roles'] ?? [], "Route page:{$name} roles mismatch");
    }

    $actionExpect = [
        'pengadaan_penyedia_store' => ['administrator', 'pengadaan'],
        'pengadaan_penyedia_update' => ['administrator', 'pengadaan'],
        'pengadaan_penyedia_delete' => ['administrator'],
        'pengadaan_penyedia_doc_store' => ['administrator', 'pengadaan'],
        'pengadaan_penyedia_doc_update' => ['administrator', 'pengadaan'],
        'pengadaan_penyedia_doc_delete' => ['administrator'],
    ];
    foreach ($actionExpect as $name => $roles) {
        $def = $routes['action'][$name] ?? null;
        assertTrue(is_array($def), "Route action:{$name} must be registered");
        assertSame('POST', $def['method'] ?? '', "Route action:{$name} must be POST");
        assertSame(true, $def['csrf'] ?? null, "Route action:{$name} must enforce csrf => true");
        assertSame($roles, $def['roles'] ?? [], "Route action:{$name} roles mismatch");
    }
};

$tests['test_pengadaan_kontrak_create_pasal28_tax_kode_akun_and_penomoran_modes'] = static function (): void {
    assertTrue(class_exists('PengadaanKontrakModel'), 'PengadaanKontrakModel class must exist');

    $pdo = Database::pdo();
    $model = new PengadaanKontrakModel($pdo);
    $userId = (int) ($pdo->query("SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 0);
    $ppkList = (new PejabatModel($pdo))->findPpkCandidates();
    assertTrue(count($ppkList) > 0, 'At least one active PPK must exist');
    $ppkId = (int) $ppkList[0]['id_pejabat'];

    $tmpRekId = 0;
    $createdKonIds = [];
    $penIdsToClean = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. Kontrak Uji T6', 'Dir T6')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        // 1. Pasal 28 rejections
        $invalidCases = [
            'KWT for 60M barang' => [
                'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nama_pekerjaan' => 'Uji PerLKPP 3/2026 KWT 60M',
                'kategori_pengadaan' => 'barang', 'metode_pemilihan' => 'pengadaan_langsung',
                'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'KWT',
                'tanggal_kontrak' => '2098-06-10', 'tgl_mulai' => '2098-06-10', 'tgl_selesai' => '2098-06-20',
                'nilai_kontrak' => '60000000',
            ],
            'Konstruksi without masa_pemeliharaan' => [
                'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nama_pekerjaan' => 'Uji Konstruksi',
                'kategori_pengadaan' => 'konstruksi', 'metode_pemilihan' => 'pengadaan_langsung',
                'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'SPK',
                'tanggal_kontrak' => '2098-06-10', 'tgl_mulai' => '2098-06-10', 'tgl_selesai' => '2098-06-30',
                'nilai_kontrak' => '150000000',
            ],
            'Konsultansi with tender' => [
                'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nama_pekerjaan' => 'Uji Konsultansi Tender',
                'kategori_pengadaan' => 'konsultansi', 'metode_pemilihan' => 'tender',
                'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'SPK',
                'tanggal_kontrak' => '2098-06-10', 'tgl_mulai' => '2098-06-10', 'tgl_selesai' => '2098-06-30',
                'nilai_kontrak' => '80000000',
            ],
            'KWT date before tgl_mulai' => [
                'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nama_pekerjaan' => 'Uji KWT Tanggal',
                'kategori_pengadaan' => 'barang', 'metode_pemilihan' => 'pengadaan_langsung',
                'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'KWT',
                'tanggal_kontrak' => '2098-06-05', 'tgl_mulai' => '2098-06-10', 'tgl_selesai' => '2098-06-20',
                'nilai_kontrak' => '25000000',
            ],
        ];
        foreach ($invalidCases as $label => $badPayload) {
            $rejected = false;
            try {
                $idBad = $model->create($badPayload, $userId);
                $createdKonIds[] = $idBad;
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            assertTrue($rejected, "Expected InvalidArgumentException for: {$label}");
        }

        // 2. SPK auto-generate + tampered item/DPP/PPN/nilai totals + kode_akun + invisible Unicode strip
        $dirtyJob = "Pengadaan\u{200B} Perangkat\u{202D} Uji\u{FEFF} T6";
        $spkId = $model->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => '', // auto-generate
            'tanggal_kontrak' => '2098-07-06',
            'nama_pekerjaan' => $dirtyJob,
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'kode_akun' => "521211\u{200B}",
            'cara_pembayaran' => 'sekaligus',
            'tgl_mulai' => '2098-07-06',
            'tgl_selesai' => '2098-07-20',
            // Tampered headline totals — must be IGNORED!
            'dpp' => '1',
            'ppn' => '1',
            'nilai_kontrak' => '500000',
            'items' => [
                [
                    'kategori' => 'Perangkat',
                    'nama_item' => "Laptop\u{200B} Kerja",
                    'spesifikasi' => 'i7 16GB',
                    'volume' => '2',
                    'satuan' => 'Unit',
                    'harga_satuan' => 'Rp 25.000.000,00',
                    'total_harga' => '999', // tampered!
                ],
                [
                    'kategori' => 'Aksesoris',
                    'nama_item' => 'Monitor 27',
                    'spesifikasi' => 'IPS',
                    'volume' => '2',
                    'satuan' => 'Unit',
                    'harga_satuan' => '5.000.000',
                    'total_harga' => '123', // tampered!
                ],
            ],
        ], $userId);
        $createdKonIds[] = $spkId;

        $spk = $model->findDetail($spkId);
        assertTrue(is_array($spk), 'Created SPK must be loadable via findDetail()');
        if (!empty($spk['id_penomoran'])) {
            $penIdsToClean[] = (int) $spk['id_penomoran'];
        }

        // Expected: DPP = 2*25M + 2*5M = 60,000,000; PPN = round((11/12)*60M*0.12) = 6,600,000; Total = 66,600,000
        assertSame('Pengadaan Perangkat Uji T6', (string) $spk['nama_pekerjaan'], 'Invisible chars stripped from nama_pekerjaan');
        assertSame('521211', (string) $spk['kode_akun'], 'kode_akun free-text 6-digit preserved & cleaned');
        assertSame(60000000.0, (float) $spk['dpp'], 'Server-side DPP must ignore tampered POST dpp');
        assertSame(6600000.0, (float) $spk['ppn'], 'Server-side PPN must equal (11/12)*DPP*12%');
        assertSame(66600000.0, (float) $spk['nilai_kontrak'], 'Server-side nilai_kontrak must equal DPP+PPN');
        assertSame(2, count($spk['items']), 'Must persist 2 items');
        assertSame('Laptop Kerja', (string) $spk['items'][0]['nama_item'], 'Item invisible chars stripped');
        assertSame(50000000.0, (float) $spk['items'][0]['total_harga'], 'Item 1 total recalculated server-side');
        assertSame(10000000.0, (float) $spk['items'][1]['total_harga'], 'Item 2 total recalculated server-side');
        assertSame(15, (int) $spk['waktu_pelaksanaan'], 'waktu_pelaksanaan inclusive day count (6..20 = 15)');

        $idPenSpk = (int) ($spk['id_penomoran'] ?? 0);
        assertTrue($idPenSpk > 0, 'SPK must bind id_penomoran transactionally');
        $psSpk = $pdo->query("SELECT nomor_surat, kategori, status_terpakai FROM penomoran_surat WHERE id_penomoran = {$idPenSpk}")->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($psSpk), 'SPK penomoran_surat row must exist');
        assertSame('SPK', (string) $psSpk['kategori'], 'SPK penomoran_surat kategori must be SPK');
        assertSame('sudah', (string) $psSpk['status_terpakai'], 'SPK penomoran_surat status_terpakai must be sudah');
        assertSame((string) $psSpk['nomor_surat'], (string) $spk['nomor_kontrak'], 'SPK nomor_kontrak matches penomoran_surat');

        $dokSpk = $pdo->query("SELECT id_penomoran, nomor_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$spkId} AND kode_dokumen = 'SPK' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($dokSpk), 'SPK row must exist in pengadaan_dokumen');
        assertSame($idPenSpk, (int) $dokSpk['id_penomoran'], 'pengadaan_dokumen SPK must link id_penomoran');

        // 3. PERJ using existing unused penomoran_surat row
        $unusedPerj = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'Surat Perjanjian',
            'kode_klasifikasi' => 'PL.04.03',
            'tanggal' => '2098-08-03',
            'perihal' => 'Unused PERJ T6',
        ], $userId);
        $unusedPerjId = (int) $unusedPerj['id_penomoran'];
        $penIdsToClean[] = $unusedPerjId;
        assertSame('belum', (string) $unusedPerj['status_terpakai'], 'Seeded PERJ number starts unused');

        $perjId = $model->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'existing_penomoran_id' => $unusedPerjId,
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-08-03',
            'nama_pekerjaan' => 'Paket PERJ Existing Number T6',
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'tender',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'PERJ',
            'cara_pembayaran' => 'sekaligus',
            'tgl_mulai' => '2098-08-03',
            'tgl_selesai' => '2098-09-01',
            'nilai_kontrak' => '250000000',
        ], $userId);
        $createdKonIds[] = $perjId;
        $perj = $model->findDetail($perjId);
        assertSame($unusedPerjId, (int) ($perj['id_penomoran'] ?? 0), 'PERJ must reuse existing_penomoran_id');
        assertSame((string) $unusedPerj['nomor_surat'], (string) ($perj['nomor_kontrak'] ?? ''), 'PERJ nomor_kontrak matches reused number');
        $stAfter = (string) $pdo->query("SELECT status_terpakai FROM penomoran_surat WHERE id_penomoran = {$unusedPerjId}")->fetchColumn();
        assertSame('sudah', $stAfter, 'Reused penomoran_surat must flip to sudah');

        // 4. KWT manual custom number (forces sekaligus, accepts 6-digit kode_akun)
        $manualKwt = 'KWT-991/KU.01.04/IX/SARKDI-2098';
        $kwtId = $model->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => $manualKwt,
            'tanggal_kontrak' => '2098-09-10',
            'nama_pekerjaan' => 'Paket Kuitansi Manual T6',
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'KWT',
            'kode_akun' => '521811',
            'cara_pembayaran' => 'termin', // must be forced to sekaligus!
            'jumlah_termin' => 3,
            'tgl_mulai' => '2098-09-02',
            'tgl_selesai' => '2098-09-15',
            'nilai_kontrak' => '22200000',
        ], $userId);
        $createdKonIds[] = $kwtId;
        $kwt = $model->findDetail($kwtId);
        if (!empty($kwt['id_penomoran'])) {
            $penIdsToClean[] = (int) $kwt['id_penomoran'];
        }
        assertSame($manualKwt, (string) $kwt['nomor_kontrak'], 'KWT preserves manual custom number');
        assertSame('sekaligus', (string) $kwt['cara_pembayaran'], 'KWT forces cara_pembayaran=sekaligus');
        assertSame(1, (int) $kwt['jumlah_termin'], 'KWT forces jumlah_termin=1');
        assertSame('521811', (string) $kwt['kode_akun'], 'KWT stores 6-digit kode_akun');
        assertTrue((int) ($kwt['id_penomoran'] ?? 0) > 0, 'KWT binds penomoran_surat');

        // Confirm kelengkapan helper works
        $kel = $model->periksaKelengkapan($spkId);
        assertTrue(is_array($kel) && array_key_exists('target_bernomor', $kel) && array_key_exists('total_bernomor', $kel), 'periksaKelengkapan() must return expected keys');
    } finally {
        foreach ($createdKonIds as $cid) {
            if ($cid > 0) {
                $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$cid} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($pRows as $pr) {
                    $penIdsToClean[] = (int) $pr;
                }
                $pdo->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND doc_type LIKE 'pengadaan\\_%' AND doc_type <> 'pengadaan_tpl'")->execute([$cid]);
                $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$cid]);
                $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$cid]);
                $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$cid]);
            }
        }
        foreach (array_unique(array_filter($penIdsToClean)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_kontrak_create_sp_ekatalog_rules'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PengadaanKontrakModel($pdo);
    $userId = (int) ($pdo->query("SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 0);
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    $tmpRekId = 0;
    $spKonId = 0;
    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. SP Uji T6', 'Dir SP')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        foreach (['SPK-001/PL.04.03/XII/SARKDI-2098', 'PERJ-002/PL.04.03/XII/SARKDI-2098', 'KWT-003/KU.01.04/XII/SARKDI-2098', 'SPK-99', ''] as $badSp) {
            $rejected = false;
            try {
                $idBad = $model->create([
                    'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nama_pekerjaan' => 'SP Ditolak',
                    'kategori_pengadaan' => 'barang', 'metode_pemilihan' => 'e_purchasing',
                    'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'SP',
                    'nomor_kontrak' => $badSp, 'tanggal_kontrak' => '2098-10-01',
                    'tgl_mulai' => '2098-10-01', 'tgl_selesai' => '2098-10-15',
                    'nilai_kontrak' => '30000000',
                ], $userId);
                $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$idBad]);
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            assertTrue($rejected, "SP e-Katalog must reject nomor '{$badSp}'");
        }

        $penBefore = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        $spKonId = $model->create([
            'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nama_pekerjaan' => 'Belanja e-Katalog T6',
            'kategori_pengadaan' => 'barang', 'metode_pemilihan' => 'e_purchasing',
            'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'SP',
            'nomor_kontrak' => 'EP-TEST-987654-2098', 'tanggal_kontrak' => '2098-10-05',
            'tgl_mulai' => '2098-10-05', 'tgl_selesai' => '2098-10-20',
            'nilai_kontrak' => '30000000',
        ], $userId);
        $penAfter = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        assertSame($penBefore, $penAfter, 'SP e-Katalog must NOT insert into penomoran_surat');

        $spRow = $model->findDetail($spKonId);
        assertSame('EP-TEST-987654-2098', (string) ($spRow['nomor_kontrak'] ?? ''), 'SP stores manual nomor_kontrak');
        assertSame(null, $spRow['id_penomoran'], 'SP must have id_penomoran = NULL');
        assertSame(0, count($spRow['dokumen']), 'SP must NOT insert SP row into pengadaan_dokumen');
    } finally {
        if ($spKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$spKonId]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_kontrak_update_locked_pdf_cleanup_and_resync'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PengadaanKontrakModel($pdo);
    $canvasModel = new DocumentCanvasModel($pdo);
    $userId = (int) ($pdo->query("SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 0);
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    $tmpRekId = 0;
    $konId = 0;
    $penIdsToClean = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. Lifecycle Uji T6', 'Dir LC')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        $baseTermin3 = [
            ['nama_termin' => 'Termin 1', 'persentase' => 30, 'nilai_pembayaran' => 30000000, 'keterangan_milestone' => 'Tahap 1'],
            ['nama_termin' => 'Termin 2', 'persentase' => 30, 'nilai_pembayaran' => 30000000, 'keterangan_milestone' => 'Tahap 2'],
            ['nama_termin' => 'Termin 3', 'persentase' => 40, 'nilai_pembayaran' => 40000000, 'keterangan_milestone' => 'Tahap 3'],
        ];
        $konId = $model->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-05-04',
            'nama_pekerjaan' => 'Konstruksi Termin 3 Uji T6',
            'kategori_pengadaan' => 'konstruksi',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'masa_pemeliharaan' => 180,
            'cara_pembayaran' => 'termin',
            'jumlah_termin' => 3,
            'tgl_mulai' => '2098-05-04',
            'tgl_selesai' => '2098-07-02',
            'nilai_kontrak' => '100000000',
            'termin' => $baseTermin3,
        ], $userId);

        $created = $model->findDetail($konId);
        $origNomor = (string) $created['nomor_kontrak'];
        $penIdsToClean[] = (int) $created['id_penomoran'];

        // Provision pokok + termin 1..3
        PengadaanPenomoranService::autoProvisionAll($konId, $userId);
        foreach ([1, 2, 3] as $tk) {
            $resT = PengadaanPenomoranService::provisionTerminStage($konId, $tk, $userId);
            assertSame(true, $resT['status'], "Termin {$tk} provisioning must succeed");
        }
        foreach ($pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $pid) {
            $penIdsToClean[] = (int) $pid;
        }
        $penIdsToClean = array_values(array_unique($penIdsToClean));

        // Seed canvas drafts for docs that will be cleaned up
        $canvasModel->save('pengadaan_bapp', $konId, 3, ['f' => 't3'], ['global' => [], 'elements' => []], 'h3', 0, $userId);
        $canvasModel->save('pengadaan_bapp', $konId, 1, ['f' => 't1'], ['global' => [], 'elements' => []], 'h1', 0, $userId);
        $canvasModel->save('pengadaan_spmk', $konId, 0, ['f' => 'spmk'], ['global' => [], 'elements' => []], 'hs', 0, $userId);
        $canvasModel->save('pengadaan_baplk', $konId, 0, ['f' => 'baplk'], ['global' => [], 'elements' => []], 'hb', 0, $userId);

        // 1. Lock test: set file_pdf on SPK doc
        $pdo->prepare("UPDATE pengadaan_dokumen SET file_pdf = 'locked_spk_test.pdf' WHERE id_kontrak = ? AND kode_dokumen = 'SPK'")
            ->execute([$konId]);

        $lockPayloadBase = [
            'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId,
            'nomor_kontrak' => $origNomor, 'tanggal_kontrak' => '2098-05-04',
            'nama_pekerjaan' => 'Konstruksi Termin 3 Uji T6',
            'kategori_pengadaan' => 'konstruksi', 'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'SPK', 'masa_pemeliharaan' => 180,
            'cara_pembayaran' => 'termin', 'jumlah_termin' => 3,
            'tgl_mulai' => '2098-05-04', 'tgl_selesai' => '2098-07-02',
            'nilai_kontrak' => '100000000', 'termin' => $baseTermin3,
        ];
        foreach ([
            'change nomor_kontrak' => ['nomor_kontrak' => 'SPK-999/PL.04.03/V/SARKDI-2098'],
            'change tanggal_kontrak' => ['tanggal_kontrak' => '2098-05-05', 'tgl_mulai' => '2098-05-05'],
            'change bentuk_kontrak to PERJ' => ['bentuk_kontrak' => 'PERJ', 'nilai_kontrak' => '450000000', 'termin' => [
                ['nama_termin' => 'Termin 1', 'persentase' => 50, 'nilai_pembayaran' => 225000000],
                ['nama_termin' => 'Termin 2', 'persentase' => 50, 'nilai_pembayaran' => 225000000],
            ]],
        ] as $desc => $override) {
            $blocked = false;
            try {
                $model->update($konId, array_merge($lockPayloadBase, $override), $userId);
            } catch (InvalidArgumentException) {
                $blocked = true;
            }
            assertTrue($blocked, "Locked SPK with file_pdf must reject: {$desc}");
        }

        // K4-H02: mengubah nama_pekerjaan saat terkunci PDF sah wajib ditolak
        $namaBlocked = false;
        try {
            $model->update($konId, array_merge($lockPayloadBase, ['nama_pekerjaan' => 'Konstruksi Termin 3 Diedit']), $userId);
        } catch (InvalidArgumentException) {
            $namaBlocked = true;
        }
        assertTrue($namaBlocked, 'Locked SPK with file_pdf must reject nama_pekerjaan change');

        // Same nama/nomor/tanggal/bentuk succeeds even when locked
        $resSame = $model->update($konId, array_merge($lockPayloadBase, ['nama_pekerjaan' => 'Konstruksi Termin 3 Uji T6']), $userId);
        assertTrue(is_array($resSame) && array_key_exists('disinkron', $resSame) && array_key_exists('dibersihkan', $resSame), 'update() must return disinkron/dibersihkan');

        // Unlock SPK so we can test cleanup & resync
        $pdo->prepare("UPDATE pengadaan_dokumen SET file_pdf = NULL WHERE id_kontrak = ? AND kode_dokumen = 'SPK'")
            ->execute([$konId]);

        // 2. Shrink jumlah_termin 3 -> 2
        $termin2 = [
            ['nama_termin' => 'Termin 1', 'persentase' => 50, 'nilai_pembayaran' => 50000000, 'keterangan_milestone' => 'Tahap 1'],
            ['nama_termin' => 'Termin 2', 'persentase' => 50, 'nilai_pembayaran' => 50000000, 'keterangan_milestone' => 'Tahap 2'],
        ];
        $resShrink = $model->update($konId, array_merge($lockPayloadBase, ['jumlah_termin' => 2, 'termin' => $termin2]), $userId);
        assertTrue(in_array('BAPP_3', $resShrink['dibersihkan'], true), 'Shrinking termin 3->2 must clean BAPP_3');
        assertSame(null, $canvasModel->find('pengadaan_bapp', $konId, 3), 'Orphan canvas draft BAPP_3 must be deleted');
        assertTrue($canvasModel->find('pengadaan_bapp', $konId, 1) !== null, 'Active canvas draft BAPP_1 must remain');
        $riwT3 = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen_riwayat WHERE id_kontrak = {$konId} AND kode_dokumen = 'BAPP_3' AND peristiwa = 'pembersihan'")->fetchColumn();
        assertSame(1, $riwT3, 'BAPP_3 must be snapshotted in pengadaan_dokumen_riwayat with peristiwa=pembersihan');

        // 3. Switch termin -> sekaligus
        $resSekaligus = $model->update($konId, array_merge($lockPayloadBase, ['cara_pembayaran' => 'sekaligus', 'jumlah_termin' => 1, 'termin' => []]), $userId);
        assertTrue(in_array('BAPP_1', $resSekaligus['dibersihkan'], true), 'termin->sekaligus must clean BAPP_1');
        assertTrue(in_array('BAST_2', $resSekaligus['dibersihkan'], true), 'termin->sekaligus must clean BAST_2');
        assertSame(null, $canvasModel->find('pengadaan_bapp', $konId, 1), 'Orphan canvas draft BAPP_1 must be deleted');
        $penStillUsed = (int) $pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE id_penomoran IN (" . implode(',', $penIdsToClean) . ") AND status_terpakai = 'sudah'")->fetchColumn();
        assertSame(count($penIdsToClean), $penStillUsed, 'ALL penomoran_surat rows must stay status_terpakai=sudah after pembersihan');

        // 4. Switch kategori konstruksi -> barang (removes SPMK, BAPLK, BARP) + shift schedule for resync
        $resKat = $model->update($konId, array_merge($lockPayloadBase, [
            'kategori_pengadaan' => 'barang',
            'masa_pemeliharaan' => null,
            'cara_pembayaran' => 'sekaligus',
            'jumlah_termin' => 1,
            'termin' => [],
            'tanggal_kontrak' => '2098-06-02',
            'tgl_mulai' => '2098-06-02',
            'tgl_selesai' => '2098-06-25',
        ]), $userId);
        assertTrue(in_array('SPMK', $resKat['dibersihkan'], true), 'konstruksi->barang must clean SPMK');
        assertTrue(in_array('BAPLK', $resKat['dibersihkan'], true), 'konstruksi->barang must clean BAPLK');
        assertSame(null, $canvasModel->find('pengadaan_spmk', $konId, 0), 'Orphan canvas draft SPMK must be deleted');
        assertSame(null, $canvasModel->find('pengadaan_baplk', $konId, 0), 'Orphan canvas draft BAPLK must be deleted');
        assertTrue(count($resKat['disinkron']) > 0, 'Date shift in same year must return non-empty disinkron list');
        $spkAfterResync = $model->findDetail($konId);
        assertTrue(str_contains((string) $spkAfterResync['nomor_kontrak'], '/VI/'), 'Resynced SPK number must update Roman month V -> VI');
    } finally {
        if ($konId > 0) {
            $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($pRows as $pr) {
                $penIdsToClean[] = (int) $pr;
            }
            $pdo->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND doc_type LIKE 'pengadaan\\_%' AND doc_type <> 'pengadaan_tpl'")->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        foreach (array_unique(array_filter($penIdsToClean)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_kontrak_lifecycle_soft_delete_restore_and_purge'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PengadaanKontrakModel($pdo);
    $canvasModel = new DocumentCanvasModel($pdo);
    $userId = (int) ($pdo->query("SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 0);
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    $arsipDir = UPLOADS_DIR . '/pengadaan_arsip';
    $fotoDir = UPLOADS_DIR . '/pengadaan_dokumentasi';
    if (!is_dir($arsipDir)) {
        mkdir($arsipDir, 0755, true);
    }
    if (!is_dir($fotoDir)) {
        mkdir($fotoDir, 0755, true);
    }

    $tmpRekId = 0;
    $konId = 0;
    $idPen = 0;
    $fAktif = 't6_aktif_' . bin2hex(random_bytes(5)) . '.pdf';
    $fRiw = 't6_riw_' . bin2hex(random_bytes(5)) . '.pdf';
    $fFoto = 't6_foto_' . bin2hex(random_bytes(5)) . '.jpg';

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. Purge Uji T6', 'Dir Purge')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        $konId = $model->create([
            'id_rekanan' => $tmpRekId, 'id_ppk' => $ppkId, 'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-11-02', 'nama_pekerjaan' => 'Paket Lifecycle Uji T6',
            'kategori_pengadaan' => 'barang', 'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum', 'bentuk_kontrak' => 'SPK',
            'tgl_mulai' => '2098-11-02', 'tgl_selesai' => '2098-11-20',
            'nilai_kontrak' => '80000000',
        ], $userId);
        $det = $model->findDetail($konId);
        $idPen = (int) ($det['id_penomoran'] ?? 0);

        file_put_contents($arsipDir . '/' . $fAktif, "%PDF-1.4\n%%EOF\n");
        file_put_contents($arsipDir . '/' . $fRiw, "%PDF-1.4\n%%EOF\n");
        file_put_contents($fotoDir . '/' . $fFoto, "\xFF\xD8\xFF\xE0dummy");

        $pdo->prepare("UPDATE pengadaan_dokumen SET file_pdf = ? WHERE id_kontrak = ? AND kode_dokumen = 'SPK'")
            ->execute([$fAktif, $konId]);
        $dokId = (int) $pdo->query("SELECT id_dokumen FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND kode_dokumen = 'SPK'")->fetchColumn();
        $pdo->prepare("INSERT INTO pengadaan_dokumen_riwayat (id_dokumen, id_kontrak, kode_dokumen, file_pdf, peristiwa, dicatat_pada) VALUES (?, ?, 'SPK', ?, 'ganti_pdf', NOW())")
            ->execute([$dokId, $konId, $fRiw]);
        $pdo->prepare("INSERT INTO pengadaan_dokumentasi (id_kontrak, kode_laporan, kategori, file_path, diunggah_pada) VALUES (?, 'LPP', 'sebelum', ?, NOW())")
            ->execute([$konId, $fFoto]);
        $canvasModel->save('pengadaan_spk', $konId, 0, ['k' => 'v'], ['global' => [], 'elements' => []], 'hh', 0, $userId);

        // purge() on active contract MUST be refused (returns null)
        assertSame(null, $model->purge($konId), 'purge() must refuse active (non-deleted) contract');

        // softDelete hides from allActive(), keeps in allDeleted(), keeps penomoran_surat 'sudah' & files
        assertSame(true, $model->softDelete($konId, 'Alasan uji batal', $userId), 'softDelete() must return true');
        $activeIds = array_column($model->allActive(), 'id_kontrak');
        $deletedIds = array_column($model->allDeleted(), 'id_kontrak');
        assertTrue(!in_array($konId, $activeIds, true), 'Soft-deleted contract must not appear in allActive()');
        assertTrue(in_array($konId, $deletedIds, true), 'Soft-deleted contract must appear in allDeleted()');
        assertSame('sudah', (string) $pdo->query("SELECT status_terpakai FROM penomoran_surat WHERE id_penomoran = {$idPen}")->fetchColumn(), 'softDelete must keep penomoran_surat sudah');
        assertTrue(is_file($arsipDir . '/' . $fAktif), 'softDelete must retain physical PDF files');

        // restore brings it back
        assertSame(true, $model->restore($konId), 'restore() must return true');
        $activeIdsAfter = array_column($model->allActive(), 'id_kontrak');
        assertTrue(in_array($konId, $activeIdsAfter, true), 'Restored contract must reappear in allActive()');

        // softDelete again then purge
        assertSame(true, $model->softDelete($konId, 'Siap purge', $userId), 'Second softDelete() must succeed');
        $purged = $model->purge($konId);
        assertTrue(is_array($purged), 'purge() on soft-deleted contract must return summary array');
        assertSame(3, (int) ($purged['berkas_dihapus'] ?? 0), 'purge() must delete all 3 physical files');
        assertSame(null, $model->findDetail($konId), 'Purged contract must no longer exist');
        assertSame(null, $canvasModel->find('pengadaan_spk', $konId, 0), 'Purged contract canvas drafts must be deleted');
        assertTrue(!is_file($arsipDir . '/' . $fAktif) && !is_file($arsipDir . '/' . $fRiw) && !is_file($fotoDir . '/' . $fFoto), 'Purged physical files must be unlinked');
        assertSame('sudah', (string) $pdo->query("SELECT status_terpakai FROM penomoran_surat WHERE id_penomoran = {$idPen}")->fetchColumn(), 'purge must keep penomoran_surat sudah');
        $konId = 0; // already purged
    } finally {
        if ($konId > 0) {
            $pdo->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND doc_type LIKE 'pengadaan\\_%' AND doc_type <> 'pengadaan_tpl'")->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumentasi WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        if ($idPen > 0) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$idPen]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach ([$arsipDir . '/' . $fAktif, $arsipDir . '/' . $fRiw, $fotoDir . '/' . $fFoto] as $fp) {
            if (is_file($fp)) {
                @unlink($fp);
            }
        }
    }
};

$tests['test_pengadaan_kontrak_routes_rbac_csrf_and_no_native_dialogs'] = static function (): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';

    $pageExpect = [
        'pengadaan_kontrak' => ['administrator', 'pengadaan'],
        'pengadaan_kontrak_form' => ['administrator', 'pengadaan'],
        'pengadaan_kontrak_detail' => ['administrator', 'pengadaan'],
        'pengadaan_kontrak_dibatalkan' => ['administrator', 'pengadaan'],
    ];
    foreach ($pageExpect as $name => $roles) {
        $def = $routes['page'][$name] ?? null;
        assertTrue(is_array($def), "Route page:{$name} must be registered");
        assertSame('GET', $def['method'] ?? '', "Route page:{$name} must be GET");
        assertSame($roles, $def['roles'] ?? [], "Route page:{$name} roles mismatch");
    }

    $actionExpect = [
        'pengadaan_kontrak_store' => ['administrator', 'pengadaan'],
        'pengadaan_kontrak_update' => ['administrator', 'pengadaan'],
        'pengadaan_kontrak_delete' => ['administrator'],
        'pengadaan_kontrak_restore' => ['administrator'],
        'pengadaan_kontrak_purge' => ['administrator'],
    ];
    foreach ($actionExpect as $name => $roles) {
        $def = $routes['action'][$name] ?? null;
        assertTrue(is_array($def), "Route action:{$name} must be registered");
        assertSame('POST', $def['method'] ?? '', "Route action:{$name} must be POST");
        assertSame(true, $def['csrf'] ?? null, "Route action:{$name} must enforce csrf => true");
        assertSame($roles, $def['roles'] ?? [], "Route action:{$name} roles mismatch");
    }

    // Verify controller enforces 403 for non-administrator (pengadaan) on admin-only methods
    $pdo = Database::pdo();
    $pengUser = $pdo->query("SELECT id_user, username, nama_lengkap, role, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pengUser) && (int) $pengUser['id_user'] > 0, 'Seeded pengadaan user must exist');
    $pengUserId = (int) $pengUser['id_user'];
    $pengPwSig = hash('sha256', (string) ($pengUser['password'] ?? ''));

    // K4-M17: dibatalkan() kini boleh dibaca role pengadaan (read-only), jadi hanya aksi mutasi yang 403.
    foreach (['softDelete', 'restore', 'purge'] as $method) {
        $probe = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SERVER['REQUEST_METHOD'] = %s; "
            . "register_shutdown_function(static function(): void { echo 'CODE=' . http_response_code(); }); "
            . "(new PengadaanKontrakController())->%s();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanKontrakController.php', true),
            $pengUserId,
            $pengUserId,
            var_export($pengPwSig, true),
            var_export($method === 'dibatalkan' ? 'GET' : 'POST', true),
            $method
        );
        $out = shell_exec('php -r ' . escapeshellarg($probe) . ' 2>&1') ?? '';
        assertTrue(str_contains($out, 'CODE=403'), "pengadaan role must get HTTP 403 on PengadaanKontrakController::{$method}(), got: {$out}");
    }

    // Zero native alert()/confirm()/prompt() across all new Task 6 views & JS
    foreach ([
        'views/pengadaan/kontrak_list.php',
        'views/pengadaan/kontrak_form.php',
        'views/pengadaan/kontrak_dibatalkan.php',
        'assets/js/pengadaan_kontrak_form.js',
        'assets/js/pengadaan_excel_paste.js',
    ] as $rel) {
        $abs = SARSIP_ROOT . '/' . $rel;
        assertTrue(is_file($abs), "File {$rel} must exist");
        $src = (string) file_get_contents($abs);
        assertTrue(
            preg_match('/(?<![.\w$])(?:window\.)?(?:alert|confirm|prompt)\s*\(/', $src) !== 1,
            "Native alert/confirm/prompt forbidden in {$rel}"
        );
    }

    // Verify detail() fallback renders cleanly for migrated SPK-02 (no fatal error before Task 7)
    $spk02Id = (int) spk02_fixture($pdo)['id_kontrak'];
    assertTrue($spk02Id > 0, 'Migrated SPK-02 must exist');
    $detailProbe = sprintf(
        "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
        . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
        . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
        . "\$_GET['id'] = %d; \$_GET['page'] = 'pengadaan_kontrak_detail'; "
        . "(new PengadaanKontrakController())->detail();",
        var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
        var_export(SARSIP_ROOT . '/core/Router.php', true),
        var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
        var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
        var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
        var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
        var_export(SARSIP_ROOT . '/helpers/FlashHelper.php', true),
        var_export(SARSIP_ROOT . '/controllers/PengadaanKontrakController.php', true),
        $pengUserId,
        $pengUserId,
        var_export($pengPwSig, true),
        $spk02Id
    );
    $detailOut = shell_exec('php -r ' . escapeshellarg($detailProbe) . ' 2>&1') ?? '';
    assertTrue(str_contains($detailOut, 'SPK-02/PL.04.03/XI/SARKDI-2026'), 'detail() fallback must render SPK-02 header cleanly');
    assertTrue(str_contains($detailOut, 'surface-card'), 'detail() fallback must use surface-card class');
    assertTrue(preg_match('/class="[^"]*(?<![-\w])card(?![-\w])[^"]*"/', $detailOut) !== 1, 'detail() fallback must have zero bare .card classes');
};

$tests['test_pengadaan_kontrak_fix_round_1_surface_card_existing_mode_and_termin_tolerance'] = static function (): void {
    // 1. Verify surface-card usage and zero bare .card classes across form view and detail view (Task 7 replaced inline controller fallback)
    foreach (['views/pengadaan/kontrak_form.php', 'views/pengadaan/kontrak_detail.php'] as $rel) {
        $src = (string) file_get_contents(SARSIP_ROOT . '/' . $rel);
        assertTrue(str_contains($src, 'surface-card'), "{$rel} must use .surface-card");
        assertTrue(preg_match('/class="[^"]*(?<![-\w])card(?![-\w])[^"]*"/', $src) !== 1, "{$rel} must have zero bare class=\"card\" occurrences");
    }

    $pdo = Database::pdo();
    $model = new PengadaanKontrakModel($pdo);
    $userId = (int) ($pdo->query('SELECT id_user FROM users ORDER BY id_user ASC LIMIT 1')->fetchColumn() ?: 0);
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);
    $tmpRekId = 0;
    $createdKonIds = [];
    $penIdsToClean = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. FixR1 Uji T6', 'Dir FR1')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();

        // 2. Blank existing_penomoran_id with nomor_mode='existing' (and '_nomor_mode'='existing') must throw & allocate nothing
        $penBefore = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        foreach (['nomor_mode', '_nomor_mode'] as $modeKey) {
            $rejected = false;
            try {
                $badId = $model->create([
                    'id_rekanan' => $tmpRekId,
                    'id_ppk' => $ppkId,
                    $modeKey => 'existing',
                    'existing_penomoran_id' => '',
                    'nomor_kontrak' => '',
                    'tanggal_kontrak' => '2098-07-06',
                    'nama_pekerjaan' => 'Uji Blank Existing ' . $modeKey,
                    'kategori_pengadaan' => 'barang',
                    'metode_pemilihan' => 'pengadaan_langsung',
                    'jenis_kontrak' => 'Lumsum',
                    'bentuk_kontrak' => 'SPK',
                    'tgl_mulai' => '2098-07-06',
                    'tgl_selesai' => '2098-07-20',
                    'nilai_kontrak' => '80000000',
                ], $userId);
                $createdKonIds[] = $badId;
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            assertTrue($rejected, "create() with {$modeKey}='existing' and empty existing_penomoran_id must throw InvalidArgumentException");
        }
        $penAfter = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        assertSame($penBefore, $penAfter, 'Blank existing mode must NOT insert any penomoran_surat row');

        // 3. Termin typo 30% + 30% + 39.6% (99.6%) on Rp 100.000.000 must be REJECTED (not silently adjusted to 100%)
        $terminRejected = false;
        try {
            $badTerminId = $model->create([
                'id_rekanan' => $tmpRekId,
                'id_ppk' => $ppkId,
                'nomor_kontrak' => '',
                'tanggal_kontrak' => '2098-07-06',
                'nama_pekerjaan' => 'Uji Termin Typo 99.6%',
                'kategori_pengadaan' => 'konstruksi',
                'metode_pemilihan' => 'pengadaan_langsung',
                'jenis_kontrak' => 'Lumsum',
                'bentuk_kontrak' => 'SPK',
                'masa_pemeliharaan' => 180,
                'cara_pembayaran' => 'termin',
                'jumlah_termin' => 3,
                'tgl_mulai' => '2098-07-06',
                'tgl_selesai' => '2098-09-04',
                'nilai_kontrak' => '100000000',
                'termin' => [
                    ['nama_termin' => 'Termin 1', 'persentase' => 30, 'nilai_pembayaran' => 30000000, 'keterangan_milestone' => 'Tahap 1'],
                    ['nama_termin' => 'Termin 2', 'persentase' => 30, 'nilai_pembayaran' => 30000000, 'keterangan_milestone' => 'Tahap 2'],
                    ['nama_termin' => 'Termin 3', 'persentase' => 39.6, 'nilai_pembayaran' => 39600000, 'keterangan_milestone' => 'Tahap 3'],
                ],
            ], $userId);
            $createdKonIds[] = $badTerminId;
        } catch (InvalidArgumentException) {
            $terminRejected = true;
        }
        assertTrue($terminRejected, 'Termin 30% + 30% + 39.6% (99.6%) on Rp 100 jt must be rejected by create()');
        $penAfterTermin = (int) $pdo->query('SELECT COUNT(*) FROM penomoran_surat')->fetchColumn();
        assertSame($penBefore, $penAfterTermin, 'Rejected termin typo must NOT insert any penomoran_surat row');

        // Also check JS client-side guard exists for existing mode
        $jsSrc = (string) file_get_contents(SARSIP_ROOT . '/assets/js/pengadaan_kontrak_form.js');
        assertTrue(str_contains($jsSrc, "getNomorMode() === 'existing'"), 'JS must validate existing mode in validateStep(3)');
        assertTrue(str_contains($jsSrc, 'pk_existing_penomoran_id'), 'JS must check pk_existing_penomoran_id in validateStep(3)');
    } finally {
        foreach ($createdKonIds as $cid) {
            if ($cid > 0) {
                $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$cid} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($pRows as $pr) {
                    $penIdsToClean[] = (int) $pr;
                }
                $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$cid]);
                $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$cid]);
            }
        }
        foreach (array_unique(array_filter($penIdsToClean)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_dokumen_pdf_upload_history_and_rbac'] = static function (): void {
    assertTrue(class_exists('PengadaanDokumenModel'), 'PengadaanDokumenModel class must exist');
    $routes = require SARSIP_ROOT . '/config/routes.php';

    $actionExpect = [
        'pengadaan_dok_provision' => ['administrator', 'pengadaan'],
        'pengadaan_dok_provision_all' => ['administrator', 'pengadaan'],
        'pengadaan_dok_provision_termin' => ['administrator', 'pengadaan'],
        'pengadaan_dok_upload_pdf' => ['administrator', 'pengadaan'],
        'pengadaan_dok_delete_pdf' => ['administrator'],
        'pengadaan_dok_bulk_zip' => ['administrator', 'pengadaan'],
    ];
    foreach ($actionExpect as $name => $roles) {
        $def = $routes['action'][$name] ?? null;
        assertTrue(is_array($def), "Route action:{$name} must be registered");
        assertSame('POST', $def['method'] ?? '', "Route action:{$name} must be POST");
        assertSame(true, $def['csrf'] ?? null, "Route action:{$name} must enforce csrf => true");
        assertSame($roles, $def['roles'] ?? [], "Route action:{$name} roles mismatch");
    }

    $apiExpect = [
        'pengadaan_nomor_unused' => 'GET',
        'pengadaan_foto_list' => 'GET',
        'pengadaan_foto_upload' => 'POST',
        'pengadaan_foto_caption' => 'POST',
        'pengadaan_foto_delete' => 'POST',
    ];
    foreach ($apiExpect as $name => $method) {
        $def = $routes['api'][$name] ?? null;
        assertTrue(is_array($def), "Route api:{$name} must be registered");
        assertSame($method, $def['method'] ?? '', "Route api:{$name} must be {$method}");
        assertSame(true, $def['csrf'] ?? null, "Route api:{$name} must enforce csrf => true");
        assertSame(['administrator', 'pengadaan'], $def['roles'] ?? [], "Route api:{$name} roles mismatch");
    }

    $pdo = Database::pdo();
    $dokModel = new PengadaanDokumenModel($pdo);
    $kontrakModel = new PengadaanKontrakModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $pengUser = $pdo->query("SELECT id_user, username, nama_lengkap, role, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pengUser) && (int) $pengUser['id_user'] > 0, 'Seeded pengadaan user must exist');
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    $arsipDir = PengadaanDokumenModel::uploadDir();
    if (!is_dir($arsipDir)) {
        mkdir($arsipDir, 0755, true);
    }

    $tmpDir = sys_get_temp_dir() . '/esar_t7_pdf_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);
    $tmpRekId = 0;
    $konId = 0;
    $penIds = [];
    $storedFiles = [];

    try {
        // Magic bytes validation
        $validPdf = $tmpDir . '/valid.pdf';
        file_put_contents($validPdf, "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n");
        PengadaanDokumenModel::assertValidPdfFile('sah.pdf', $validPdf);

        $fakePdf = $tmpDir . '/fake.pdf';
        file_put_contents($fakePdf, '<html>not a pdf</html>');
        $rejectedFake = false;
        try {
            PengadaanDokumenModel::assertValidPdfFile('fake.pdf', $fakePdf);
        } catch (InvalidArgumentException) {
            $rejectedFake = true;
        }
        assertTrue($rejectedFake, 'assertValidPdfFile must reject non-%PDF bytes');

        $wrongExt = $tmpDir . '/valid.txt';
        file_put_contents($wrongExt, "%PDF-1.4\n%%EOF\n");
        $rejectedExt = false;
        try {
            PengadaanDokumenModel::assertValidPdfFile('valid.txt', $wrongExt);
        } catch (InvalidArgumentException) {
            $rejectedExt = true;
        }
        assertTrue($rejectedExt, 'assertValidPdfFile must reject non-.pdf extension');

        // Create synthetic contract
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('PT. PDF Uji T7', 'Dir T7')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();
        $konId = $kontrakModel->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-09-01',
            'nama_pekerjaan' => 'Paket PDF Riwayat Uji T7',
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'tgl_mulai' => '2098-09-01',
            'tgl_selesai' => '2098-09-20',
            'nilai_kontrak' => '75000000',
        ], $adminId);

        $f1 = 't7_v1_' . bin2hex(random_bytes(8)) . '.pdf';
        $f2 = 't7_v2_' . bin2hex(random_bytes(8)) . '.pdf';
        $storedFiles[] = $f1;
        $storedFiles[] = $f2;
        file_put_contents($arsipDir . '/' . $f1, "%PDF-1.4\n%v1\n%%EOF\n");
        file_put_contents($arsipDir . '/' . $f2, "%PDF-1.4\n%v2\n%%EOF\n");

        // First upload
        $doc1 = $dokModel->attachSignedPdf($konId, 'SPK', $f1, $adminId, 'Unggah awal');
        assertSame($f1, (string) $doc1['file_pdf'], 'First attachSignedPdf must store v1');
        assertSame(0, count($dokModel->listRiwayat($konId)), 'First PDF attach must not emit ganti_pdf');

        // Re-upload snapshots previous PDF to riwayat WITHOUT deleting physical file v1
        $doc2 = $dokModel->attachSignedPdf($konId, 'SPK', $f2, $adminId, 'Revisi stempel basah');
        assertSame($f2, (string) $doc2['file_pdf'], 'Second attachSignedPdf must store v2');
        assertTrue(is_file($arsipDir . '/' . $f1), 'Previous physical PDF v1 MUST NOT be deleted on re-upload');
        assertTrue(is_file($arsipDir . '/' . $f2), 'New physical PDF v2 must exist');

        $riw = $dokModel->listRiwayat($konId);
        assertSame(1, count($riw), 'Re-upload must add 1 history row');
        assertSame('ganti_pdf', (string) $riw[0]['peristiwa'], 'History peristiwa must be ganti_pdf');
        assertSame($f1, (string) $riw[0]['file_pdf'], 'History row must reference previous PDF v1');

        // History file remains accessible via FileViewController &history=1
        $fv = FileViewController::authorizeAndResolve(
            'pengadaan_arsip',
            (int) $riw[0]['id_riwayat'],
            'inline',
            null,
            ['id_user' => (int) $pengUser['id_user'], 'role' => 'pengadaan'],
            $pdo,
            'logo',
            true
        );
        assertSame(200, $fv['status'], 'FileViewController history=1 must return 200 for old PDF');
        assertTrue(str_ends_with((string) $fv['path'], '/' . $f1), 'FileViewController history=1 must resolve old PDF v1');

        // removeSignedPdf clears active file_pdf and records peristiwa='hapus' without unlinking history file
        $dokModel->removeSignedPdf($konId, 'SPK', $adminId, 'Salah unggah');
        $afterDel = $dokModel->findByKode($konId, 'SPK');
        assertTrue(empty($afterDel['file_pdf']), 'removeSignedPdf must clear active file_pdf');
        assertTrue(is_file($arsipDir . '/' . $f2), 'removeSignedPdf must keep file on disk for riwayat');
        $riw2 = $dokModel->listRiwayat($konId);
        assertSame(2, count($riw2), 'removeSignedPdf must add hapus history row');
        assertSame('hapus', (string) $riw2[0]['peristiwa'], 'Latest history peristiwa must be hapus');

        // pengadaan role gets HTTP 403 on pengadaan_dok_delete_pdf
        $pwSig = hash('sha256', (string) ($pengUser['password'] ?? ''));
        $probe = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SERVER['REQUEST_METHOD'] = 'POST'; "
            . "register_shutdown_function(static function(): void { echo 'CODE=' . http_response_code(); }); "
            . "(new PengadaanArsipController())->deletePdf();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanArsipController.php', true),
            (int) $pengUser['id_user'],
            (int) $pengUser['id_user'],
            var_export($pwSig, true)
        );
        $out = shell_exec('php -r ' . escapeshellarg($probe) . ' 2>&1') ?? '';
        assertTrue(str_contains($out, 'CODE=403'), "pengadaan must get HTTP 403 on deletePdf(), got: {$out}");
    } finally {
        if ($konId > 0) {
            $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($pRows as $pr) {
                $penIds[] = (int) $pr;
            }
            $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        foreach (array_unique(array_filter($penIds)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach ($storedFiles as $sf) {
            UploadHelper::deleteSafe($arsipDir, $sf);
        }
        foreach (glob($tmpDir . '/*') ?: [] as $tf) {
            @unlink($tf);
        }
        @rmdir($tmpDir);
    }
};

$tests['test_pengadaan_api_unused_numbers'] = static function (): void {
    assertTrue(class_exists('PengadaanArsipController'), 'PengadaanArsipController class must exist');
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $pengUser = $pdo->query("SELECT id_user, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pengUser), 'Seeded pengadaan user must exist');
    $pwSig = hash('sha256', (string) ($pengUser['password'] ?? ''));

    $penIds = [];
    try {
        $uplUnused = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'Surat Keluar',
            'kode_klasifikasi' => 'PL.04.02',
            'tanggal' => '2098-10-01',
            'perihal' => 'UPL Belum Terpakai T7',
            'tujuan_surat' => 'CV. Uji',
            'sifat_surat' => 'B',
        ], $adminId);
        $penIds[] = (int) $uplUnused['id_penomoran'];

        $uplUsed = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'Surat Keluar',
            'kode_klasifikasi' => 'PL.04.02',
            'tanggal' => '2098-10-02',
            'perihal' => 'UPL Sudah Terpakai T7',
            'tujuan_surat' => 'CV. Uji',
            'sifat_surat' => 'B',
        ], $adminId);
        $penIds[] = (int) $uplUsed['id_penomoran'];
        $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")->execute([(int) $uplUsed['id_penomoran']]);

        $sppbjUnused = PenomoranModel::generateWithPdo($pdo, [
            'kategori' => 'SPPBJ',
            'kode_klasifikasi' => 'PL.04.03',
            'tanggal' => '2098-10-03',
            'perihal' => 'SPPBJ Belum Terpakai T7',
            'tujuan_surat' => 'CV. Uji',
        ], $adminId);
        $penIds[] = (int) $sppbjUnused['id_penomoran'];

        $runApi = static function (string $kode) use ($pengUser, $pwSig): array {
            $probe = sprintf(
                "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
                . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
                . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
                . "\$_SERVER['REQUEST_METHOD'] = 'GET'; \$_GET['api'] = 'pengadaan_nomor_unused'; \$_GET['kode_dokumen'] = %s; "
                . "(new PengadaanArsipController())->apiUnusedNumbers();",
                var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
                var_export(SARSIP_ROOT . '/core/Router.php', true),
                var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
                var_export(SARSIP_ROOT . '/controllers/PengadaanArsipController.php', true),
                (int) $pengUser['id_user'],
                (int) $pengUser['id_user'],
                var_export($pwSig, true),
                var_export($kode, true)
            );
            $raw = shell_exec('php -r ' . escapeshellarg($probe) . ' 2>&1') ?? '';
            $decoded = json_decode($raw, true);
            assertTrue(is_array($decoded), "apiUnusedNumbers({$kode}) must return valid JSON, got: {$raw}");
            return $decoded;
        };

        $resUpl = $runApi('UPL');
        assertSame(true, $resUpl['ok'] ?? false, 'apiUnusedNumbers(UPL) ok must be true');
        assertSame('Surat Keluar', $resUpl['kategori'] ?? '', 'UPL maps to Surat Keluar');
        $ids = array_map(static fn (array $r): int => (int) ($r['id_penomoran'] ?? 0), $resUpl['items'] ?? []);
        assertTrue(in_array((int) $uplUnused['id_penomoran'], $ids, true), 'Must include belum Surat Keluar row');
        assertTrue(!in_array((int) $uplUsed['id_penomoran'], $ids, true), 'Must exclude sudah Surat Keluar row');
        assertTrue(!in_array((int) $sppbjUnused['id_penomoran'], $ids, true), 'Must exclude SPPBJ category row');
        foreach ($resUpl['items'] ?? [] as $it) {
            assertSame('belum', (string) ($it['status_terpakai'] ?? ''), 'Every item must have status_terpakai=belum');
            assertSame('Surat Keluar', (string) ($it['kategori'] ?? ''), 'Every item must match kategori=Surat Keluar');
        }

        $resKak = $runApi('KAK');
        assertSame(true, $resKak['ok'] ?? false, 'apiUnusedNumbers(KAK) ok must be true');
        assertSame([], $resKak['items'] ?? null, 'Non-numbered KAK must return empty items');
    } finally {
        foreach ($penIds as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        $pdo->exec('DELETE FROM penomoran_surat WHERE YEAR(tanggal) = 2098');
    }
};

$tests['test_pengadaan_dokumentasi_model_and_api'] = static function (): void {
    assertTrue(class_exists('PengadaanDokumentasiModel'), 'PengadaanDokumentasiModel class must exist');
    assertTrue(class_exists('PengadaanDokumentasiController'), 'PengadaanDokumentasiController class must exist');

    $pdo = Database::pdo();
    $fotoModel = new PengadaanDokumentasiModel($pdo);
    $kontrakModel = new PengadaanKontrakModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $pengUser = $pdo->query("SELECT id_user, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pengUser), 'Seeded pengadaan user must exist');
    $pwSig = hash('sha256', (string) ($pengUser['password'] ?? ''));
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    $tmpDir = sys_get_temp_dir() . '/esar_t7_img_' . bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);
    $fotoDir = PengadaanDokumentasiModel::uploadDir();
    $tmpRekId = 0;
    $konId = 0;
    $penIds = [];
    $fotoIds = [];
    $fotoFiles = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. Foto Uji T7', 'Dir Foto')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();
        $konId = $kontrakModel->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-09-05',
            'nama_pekerjaan' => 'Paket Foto LPP Uji T7',
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'tgl_mulai' => '2098-09-05',
            'tgl_selesai' => '2098-09-25',
            'nilai_kontrak' => '60000000',
        ], $adminId);

        // Generate 2200x1100 PNG & 800x600 JPG fixtures
        $pngPath = $tmpDir . '/big.png';
        $im = imagecreatetruecolor(2200, 1100);
        $bg = imagecolorallocate($im, 21, 128, 61);
        imagefill($im, 0, 0, $bg);
        imagepng($im, $pngPath);
        $im = null;

        $jpgPath = $tmpDir . '/small.jpg';
        $im2 = imagecreatetruecolor(800, 600);
        $bg2 = imagecolorallocate($im2, 30, 64, 175);
        imagefill($im2, 0, 0, $bg2);
        imagejpeg($im2, $jpgPath, 90);
        $im2 = null;

        // Store PNG -> resized to JPEG <= 1600px keeping 2:1 ratio (1600x800)
        $saved1 = $fotoModel->storePhoto($konId, 'LPP', 'sebelum', $pngPath, 'big.png', "Foto\xE2\x80\x8B Awal", $adminId);
        $fotoIds[] = (int) $saved1['id_foto'];
        $fotoFiles[] = (string) $saved1['file_path'];
        assertTrue(str_ends_with((string) $saved1['file_path'], '.jpg'), 'PNG must be saved as .jpg');
        $abs1 = $fotoDir . '/' . $saved1['file_path'];
        assertTrue(is_file($abs1), 'Resized JPEG file must exist');
        $dim1 = getimagesize($abs1);
        assertTrue(is_array($dim1) && $dim1[0] === 1600 && $dim1[1] === 800, '2200x1100 PNG must resize to 1600x800 JPEG');
        assertSame('Foto Awal', (string) $saved1['keterangan'], 'Caption must strip invisible chars');

        // Store JPG -> kept at 800x600 JPEG
        $saved2 = $fotoModel->storePhoto($konId, 'LPP', 'sesudah', $jpgPath, 'small.jpg', 'Selesai', $adminId);
        $fotoIds[] = (int) $saved2['id_foto'];
        $fotoFiles[] = (string) $saved2['file_path'];
        $abs2 = $fotoDir . '/' . $saved2['file_path'];
        $dim2 = getimagesize($abs2);
        assertTrue(is_array($dim2) && $dim2[0] === 800 && $dim2[1] === 600, '800x600 JPG must preserve dimensions');

        // Reject non-image bytes
        $fakeImg = $tmpDir . '/evil.jpg';
        file_put_contents($fakeImg, '<?php echo "not image"; ?>');
        $rejected = false;
        try {
            $fotoModel->storePhoto($konId, 'LPP', 'pelaksanaan', $fakeImg, 'evil.jpg', 'bad', $adminId);
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        assertTrue($rejected, 'storePhoto must reject non-image bytes');

        // countByKontrak & listByLaporan
        $counts = $fotoModel->countByKontrak($konId);
        assertSame(2, $counts['LPP'] ?? 0, 'countByKontrak must report 2 photos for LPP');
        assertSame(2, count($fotoModel->listByLaporan($konId, 'LPP')), 'listByLaporan must return 2 photos');

        // updateCaption
        assertSame(true, $fotoModel->updateCaption((int) $saved1['id_foto'], "Kondisi\xE2\x80\x8B 0% Diperbarui"), 'updateCaption must return true');
        $reloaded1 = $fotoModel->find((int) $saved1['id_foto']);
        assertSame('Kondisi 0% Diperbarui', (string) ($reloaded1['keterangan'] ?? ''), 'Updated caption must persist stripped');

        // Verify apiList returns JSON
        $listProbe = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SERVER['REQUEST_METHOD'] = 'GET'; \$_GET['id_kontrak'] = %d; \$_GET['kode_laporan'] = 'LPP'; "
            . "(new PengadaanDokumentasiController())->apiList();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanDokumentasiController.php', true),
            (int) $pengUser['id_user'],
            (int) $pengUser['id_user'],
            var_export($pwSig, true),
            $konId
        );
        $listRaw = shell_exec('php -r ' . escapeshellarg($listProbe) . ' 2>&1') ?? '';
        $listJson = json_decode($listRaw, true);
        assertTrue(is_array($listJson) && ($listJson['ok'] ?? false) === true, "apiList must return ok JSON, got: {$listRaw}");
        assertSame(2, (int) ($listJson['count'] ?? 0), 'apiList count must be 2');

        // Verify apiUpdateCaption via POST + X-CSRF-Token header
        $csrfCap = bin2hex(random_bytes(32));
        $capProbe = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SESSION['_csrf_token'] = %s; \$_SERVER['HTTP_X_CSRF_TOKEN'] = %s; \$_SERVER['REQUEST_METHOD'] = 'POST'; "
            . "\$_POST = ['id_foto' => %d, 'keterangan' => 'Caption via API']; "
            . "(new PengadaanDokumentasiController())->apiUpdateCaption();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanDokumentasiController.php', true),
            (int) $pengUser['id_user'],
            (int) $pengUser['id_user'],
            var_export($pwSig, true),
            var_export($csrfCap, true),
            var_export($csrfCap, true),
            (int) $saved1['id_foto']
        );
        $capRaw = shell_exec('php -r ' . escapeshellarg($capProbe) . ' 2>&1') ?? '';
        $capJson = json_decode($capRaw, true);
        assertTrue(is_array($capJson) && ($capJson['ok'] ?? false) === true, "apiUpdateCaption must return ok JSON, got: {$capRaw}");
        assertSame('Caption via API', (string) (($fotoModel->find((int) $saved1['id_foto']))['keterangan'] ?? ''), 'apiUpdateCaption must persist caption');

        // Verify apiDelete via POST + X-CSRF-Token header removes row + file safely
        $delProbe = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SESSION['_csrf_token'] = %s; \$_SERVER['HTTP_X_CSRF_TOKEN'] = %s; \$_SERVER['REQUEST_METHOD'] = 'POST'; "
            . "\$_POST = ['id_foto' => %d]; "
            . "(new PengadaanDokumentasiController())->apiDelete();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanDokumentasiController.php', true),
            (int) $pengUser['id_user'],
            (int) $pengUser['id_user'],
            var_export($pwSig, true),
            var_export($csrfCap, true),
            var_export($csrfCap, true),
            (int) $saved1['id_foto']
        );
        $delRaw = shell_exec('php -r ' . escapeshellarg($delProbe) . ' 2>&1') ?? '';
        $delJson = json_decode($delRaw, true);
        assertTrue(is_array($delJson) && ($delJson['ok'] ?? false) === true, "apiDelete must return ok JSON, got: {$delRaw}");
        assertSame(null, $fotoModel->find((int) $saved1['id_foto']), 'Deleted photo row must be removed');
        assertTrue(!is_file($abs1), 'Deleted photo physical file must be unlinked');
        assertSame(1, ($fotoModel->countByKontrak($konId)['LPP'] ?? 0), 'Count must drop to 1');

        // Soft-deleted contract guard: updateCaption() and deletePhoto() MUST reject AND leave DB + file intact
        assertSame(true, $kontrakModel->softDelete($konId, 'Uji blokir foto batal', $adminId), 'softDelete must succeed');

        $capBlocked = false;
        try {
            $fotoModel->updateCaption((int) $saved2['id_foto'], 'Harus Ditolak');
        } catch (RuntimeException) {
            $capBlocked = true;
        }
        assertTrue($capBlocked, 'updateCaption() must reject photo on soft-deleted contract');

        $delBlocked = false;
        try {
            $fotoModel->deletePhoto((int) $saved2['id_foto']);
        } catch (RuntimeException) {
            $delBlocked = true;
        }
        assertTrue($delBlocked, 'deletePhoto() must reject photo on soft-deleted contract');

        $stillThere = $fotoModel->find((int) $saved2['id_foto']);
        assertTrue(is_array($stillThere), 'Photo row must remain intact after rejected delete');
        assertSame('Selesai', (string) ($stillThere['keterangan'] ?? ''), 'Photo caption must remain unchanged after rejected update');
        assertTrue(is_file($abs2), 'Photo physical JPEG file must remain intact after rejected delete');

        // Verify API endpoints return HTTP 400 on soft-deleted contract
        foreach (['apiUpdateCaption' => ['id_foto' => (int) $saved2['id_foto'], 'keterangan' => 'API Ditolak'], 'apiDelete' => ['id_foto' => (int) $saved2['id_foto']]] as $ep => $postData) {
            $epProbe = sprintf(
                "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
                . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
                . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
                . "\$_SESSION['_csrf_token'] = %s; \$_SERVER['HTTP_X_CSRF_TOKEN'] = %s; \$_SERVER['REQUEST_METHOD'] = 'POST'; "
                . "\$_POST = %s; register_shutdown_function(static function(): void { echo ' |HTTP=' . http_response_code(); }); "
                . "(new PengadaanDokumentasiController())->%s();",
                var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
                var_export(SARSIP_ROOT . '/core/Router.php', true),
                var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
                var_export(SARSIP_ROOT . '/controllers/PengadaanDokumentasiController.php', true),
                (int) $pengUser['id_user'],
                (int) $pengUser['id_user'],
                var_export($pwSig, true),
                var_export($csrfCap, true),
                var_export($csrfCap, true),
                var_export($postData, true),
                $ep
            );
            $epOut = shell_exec('php -r ' . escapeshellarg($epProbe) . ' 2>&1') ?? '';
            assertTrue(str_contains($epOut, '|HTTP=400'), "{$ep} on soft-deleted contract must return HTTP 400, got: {$epOut}");
            $jsonPart = trim((string) explode('|HTTP=', $epOut)[0]);
            $epJson = json_decode($jsonPart, true);
            assertTrue(is_array($epJson) && ($epJson['ok'] ?? true) === false, "{$ep} must return ok:false JSON");
        }
        assertSame('Selesai', (string) (($fotoModel->find((int) $saved2['id_foto']))['keterangan'] ?? ''), 'Caption must stay unchanged after API rejection');
        assertTrue(is_file($abs2), 'Physical file must stay intact after API rejection');
    } finally {
        if ($konId > 0) {
            $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($pRows as $pr) {
                $penIds[] = (int) $pr;
            }
            $pdo->prepare('DELETE FROM pengadaan_dokumentasi WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        foreach (array_unique(array_filter($penIds)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        foreach ($fotoFiles as $ff) {
            if ($ff !== '') {
                UploadHelper::deleteSafe($fotoDir, $ff);
            }
        }
        foreach (glob($tmpDir . '/*') ?: [] as $tf) {
            @unlink($tf);
        }
        @rmdir($tmpDir);
    }
};

$tests['test_pengadaan_arsip_bulk_zip_modes'] = static function (): void {
    assertTrue(class_exists('PengadaanArsipController'), 'PengadaanArsipController class must exist');
    $pdo = Database::pdo();
    $dokModel = new PengadaanDokumenModel($pdo);
    $kontrakModel = new PengadaanKontrakModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $pengUser = $pdo->query("SELECT id_user, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pengUser), 'Seeded pengadaan user must exist');
    $pwSig = hash('sha256', (string) ($pengUser['password'] ?? ''));
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    $arsipDir = PengadaanDokumenModel::uploadDir();
    if (!is_dir($arsipDir)) {
        mkdir($arsipDir, 0755, true);
    }
    $tmpRekId = 0;
    $konId = 0;
    $penIds = [];
    $pdfFile = 't7_zip_' . bin2hex(random_bytes(8)) . '.pdf';
    $outZipFiles = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('PT. ZIP Uji T7', 'Dir ZIP')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();
        $konId = $kontrakModel->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-09-10',
            'nama_pekerjaan' => 'Paket ZIP Uji T7',
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'tgl_mulai' => '2098-09-10',
            'tgl_selesai' => '2098-09-30',
            'nilai_kontrak' => '80000000',
        ], $adminId);

        file_put_contents($arsipDir . '/' . $pdfFile, "%PDF-1.4\n%zip-test\n%%EOF\n");
        $dokModel->attachSignedPdf($konId, 'SPK', $pdfFile, $adminId, 'ZIP test');

        foreach (['docx' => ['KAK', 'SPK'], 'arsip' => ['SPK']] as $mode => $kodes) {
            $csrf = bin2hex(random_bytes(32));
            $probe = sprintf(
                "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
                . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
                . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
                . "\$_SESSION['_csrf_token'] = %s; \$_SERVER['REQUEST_METHOD'] = 'POST'; "
                . "\$_POST = ['_csrf' => %s, 'id_kontrak' => %d, 'mode' => %s, 'kode_dokumen' => %s]; "
                . "(new PengadaanArsipController())->bulkZip();",
                var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
                var_export(SARSIP_ROOT . '/core/Router.php', true),
                var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
                var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
                var_export(SARSIP_ROOT . '/controllers/PengadaanArsipController.php', true),
                (int) $pengUser['id_user'],
                (int) $pengUser['id_user'],
                var_export($pwSig, true),
                var_export($csrf, true),
                var_export($csrf, true),
                $konId,
                var_export($mode, true),
                var_export($kodes, true)
            );
            $proc = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-r', $probe], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            assertTrue(is_resource($proc), 'proc_open must succeed for bulkZip');
            fclose($pipes[0]);
            $zipBytes = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $rc = proc_close($proc);

            assertSame(0, $rc, "bulkZip({$mode}) exit code must be 0, stderr: {$stderr}");
            assertTrue(strlen($zipBytes) > 100, "bulkZip({$mode}) must stream non-empty ZIP bytes");
            $zFile = tempnam(sys_get_temp_dir(), 'esar_t7_chk_') . '.zip';
            $outZipFiles[] = $zFile;
            file_put_contents($zFile, $zipBytes);

            $zip = new ZipArchive();
            assertSame(true, $zip->open($zFile), "bulkZip({$mode}) output must be valid ZIP archive");
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $names[] = (string) $zip->getNameIndex($i);
            }
            if ($mode === 'docx') {
                assertSame(['01_KAK.docx', '02_SPK.docx'], $names, 'bulkZip(docx) must contain 01_KAK.docx and 02_SPK.docx');
            } else {
                assertSame(['01_SPK.pdf'], $names, 'bulkZip(arsip) must contain 01_SPK.pdf');
                $pdfContent = (string) $zip->getFromName('01_SPK.pdf');
                assertTrue(str_starts_with($pdfContent, '%PDF'), 'Archived PDF inside ZIP must start with %PDF');
            }
            $zip->close();
        }
    } finally {
        if ($konId > 0) {
            $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($pRows as $pr) {
                $penIds[] = (int) $pr;
            }
            $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$konId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        foreach (array_unique(array_filter($penIds)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
        UploadHelper::deleteSafe($arsipDir, $pdfFile);
        foreach ($outZipFiles as $zf) {
            if (is_file($zf)) {
                @unlink($zf);
            }
        }
    }
};

$tests['test_pengadaan_detail_view_and_ui_rules'] = static function (): void {
    $pdo = Database::pdo();
    $kontrakModel = new PengadaanKontrakModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $pengUser = $pdo->query("SELECT id_user, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($pengUser), 'Seeded pengadaan user must exist');
    $pwSig = hash('sha256', (string) ($pengUser['password'] ?? ''));
    $ppkId = (int) ((new PejabatModel($pdo))->findPpkCandidates()[0]['id_pejabat'] ?? 0);

    foreach ([
        'views/pengadaan/kontrak_detail.php',
        'assets/js/pengadaan_detail.js',
        'assets/js/pengadaan_foto.js',
    ] as $rel) {
        $abs = SARSIP_ROOT . '/' . $rel;
        assertTrue(is_file($abs), "File {$rel} must exist");
        $src = (string) file_get_contents($abs);
        assertTrue(
            preg_match('/(?<![.\w$])(?:window\.)?(?:alert|confirm|prompt)\s*\(/', $src) !== 1,
            "Native alert/confirm/prompt forbidden in {$rel}"
        );
        if (str_ends_with($rel, '.js')) {
            assertTrue(!str_contains($src, 'innerHTML'), "innerHTML forbidden in {$rel}");
        }
    }

    // Fix Round 1 UI assertions: ModalPicker sublabel key & fixed Unduh dropdown positioning
    $detailJsSrc = (string) file_get_contents(SARSIP_ROOT . '/assets/js/pengadaan_detail.js');
    assertTrue(str_contains($detailJsSrc, 'sublabel:'), 'pengadaan_detail.js must pass sublabel: to ModalPicker.open()');
    assertTrue(preg_match('/\bsub\s*:/', $detailJsSrc) !== 1, 'pengadaan_detail.js must not pass obsolete sub: key to ModalPicker.open()');
    assertTrue(str_contains($detailJsSrc, 'getBoundingClientRect()'), 'pengadaan_detail.js must compute fixed dropdown coords via getBoundingClientRect()');
    assertTrue(str_contains($detailJsSrc, "addEventListener('scroll'"), 'pengadaan_detail.js must close Unduh dropdown on scroll');
    assertTrue(str_contains($detailJsSrc, "addEventListener('resize'"), 'pengadaan_detail.js must close Unduh dropdown on resize');

    $detailViewSrc = (string) file_get_contents(SARSIP_ROOT . '/views/pengadaan/kontrak_detail.php');
    assertTrue(
        str_contains($detailViewSrc, 'popovertarget="dd_pg_more_')
        && str_contains($detailViewSrc, 'data-action-dd-panel')
        && str_contains($detailViewSrc, 'aria-label="Aksi lainnya')
        && str_contains($detailViewSrc, 'Unduh PDF')
        && str_contains($detailViewSrc, 'Unduh Word'),
        'kontrak_detail.php uses compact ⋯ popover menu with PDF/DOCX links'
    );
    assertTrue(!str_contains($detailViewSrc, 'absolute right-0 z-30'), 'kontrak_detail.php Unduh menu must not be clipped with absolute right-0 z-30');

    $tmpRekId = 0;
    $konTerminId = 0;
    $penIds = [];

    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur) VALUES ('CV. Detail Termin T7', 'Dir Termin T7')")->execute();
        $tmpRekId = (int) $pdo->lastInsertId();
        $konTerminId = $kontrakModel->create([
            'id_rekanan' => $tmpRekId,
            'id_ppk' => $ppkId,
            'nomor_kontrak' => '',
            'tanggal_kontrak' => '2098-10-05',
            'nama_pekerjaan' => 'Konstruksi Termin UI T7',
            'kategori_pengadaan' => 'konstruksi',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'masa_pemeliharaan' => 180,
            'cara_pembayaran' => 'termin',
            'jumlah_termin' => 2,
            'tgl_mulai' => '2098-10-06',
            'tgl_selesai' => '2098-12-05',
            'nilai_kontrak' => '200000000',
            'termin' => [
                ['nama_termin' => 'Termin 1', 'persentase' => 50, 'nilai_pembayaran' => 100000000, 'keterangan_milestone' => 'Progres 50%'],
                ['nama_termin' => 'Termin 2', 'persentase' => 50, 'nilai_pembayaran' => 100000000, 'keterangan_milestone' => 'Progres 100%'],
            ],
        ], $adminId);

        $detailProbe = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => 'pengadaan', 'nama_lengkap' => 'Pengelola Pengadaan']; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_GET['id'] = %d; \$_GET['page'] = 'pengadaan_kontrak_detail'; "
            . "(new PengadaanKontrakController())->detail();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/FlashHelper.php', true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanKontrakController.php', true),
            (int) $pengUser['id_user'],
            (int) $pengUser['id_user'],
            var_export($pwSig, true),
            $konTerminId
        );
        $html = shell_exec('php -r ' . escapeshellarg($detailProbe) . ' 2>&1') ?? '';
        assertTrue(str_contains($html, 'surface-card'), 'kontrak_detail.php must use .surface-card');
        assertTrue(preg_match('/class="[^"]*(?<![-\w])card(?![-\w])[^"]*"/', $html) !== 1, 'kontrak_detail.php must have zero bare .card classes');
        assertTrue(str_contains($html, 'doc_type=pengadaan_bapp&amp;ref_id=' . $konTerminId . '&amp;sub_id=1') || str_contains($html, 'doc_type=pengadaan_bapp&ref_id=' . $konTerminId . '&sub_id=1'), 'Termin 1 BAPP link must use sub_id=1');
        assertTrue(str_contains($html, 'doc_type=pengadaan_lpp&amp;ref_id=' . $konTerminId . '&amp;sub_id=2') || str_contains($html, 'doc_type=pengadaan_lpp&ref_id=' . $konTerminId . '&sub_id=2'), 'Termin 2 LPP link must use sub_id=2');
        assertTrue(!str_contains($html, 'doc_type=pengadaan_bapp&amp;ref_id=' . $konTerminId . '&amp;sub_id=0') && !str_contains($html, 'doc_type=pengadaan_bapp&ref_id=' . $konTerminId . '&sub_id=0'), 'Termin BAPP link must NEVER use sub_id=0');
        assertTrue(str_contains($html, 'Terkunci'), 'Termin 2 must display locked indicator before Termin 1 is numbered');
        assertTrue(str_contains($html, 'Riwayat Arsip'), 'Riwayat Arsip tab must be rendered');
        assertTrue(str_contains($html, 'Kelola Foto'), 'Kelola Foto button must be rendered on LPP rows');
        assertTrue(str_contains($html, 'Unduh Massal ZIP'), 'Bulk ZIP button must be rendered');
    } finally {
        if ($konTerminId > 0) {
            $pRows = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konTerminId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($pRows as $pr) {
                $penIds[] = (int) $pr;
            }
            $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$konTerminId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$konTerminId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konTerminId]);
        }
        foreach (array_unique(array_filter($penIds)) as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($tmpRekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$tmpRekId]);
        }
    }
};

$tests['test_pengadaan_panduan_service_all_categories'] = static function (): void {
    assertTrue(class_exists('PengadaanPanduanService'), 'PengadaanPanduanService class must exist');

    $expectedTargets = [
        'barang' => ['sekaligus' => 10, 'termin' => 13],
        'konstruksi' => ['sekaligus' => 13, 'termin' => 16],
        'konsultansi' => ['sekaligus' => 11, 'termin' => 14],
        'jasa_lainnya' => ['sekaligus' => 10, 'termin' => 13],
    ];
    $expectedCodes = [
        'barang' => ['KAK', 'HPS', 'UPL', 'SPES', 'BAKN', 'BAHPL', 'SPPBJ', 'KWT', 'SPK', 'PERJ', 'SSUK', 'SSKK', 'SPP', 'BAPP', 'BAST', 'BAST_KPA', 'LPP', 'BAP'],
        'konstruksi' => ['KAK', 'HPS', 'UPL', 'BAKN', 'BAHPL', 'SPPBJ', 'SPK', 'PERJ', 'SSUK', 'SSKK', 'SPMK', 'BAPLK', 'BARP', 'BAPP', 'BAST', 'BAST_KPA', 'LPP', 'BAP', 'BASTA'],
        'konsultansi' => ['KAK', 'HPS', 'UPL', 'BAKN', 'BAHPL', 'SPPBJ', 'SPK', 'PERJ', 'SSUK', 'SSKK', 'SPMK', 'BARP', 'BAPP', 'BAST', 'BAST_KPA', 'BAP'],
        'jasa_lainnya' => ['KAK', 'HPS', 'UPL', 'SPES', 'BAKN', 'BAHPL', 'SPPBJ', 'KWT', 'SPK', 'PERJ', 'SSUK', 'SSKK', 'SPMK', 'BAPP', 'BAST', 'BAST_KPA', 'LPP', 'BAP'],
    ];
    $phaseOrder = array_flip(PengadaanPanduanService::FASE);

    foreach ($expectedTargets as $kat => $expTarget) {
        $rows = PengadaanPanduanService::baris($kat);
        assertSame($expectedCodes[$kat], array_column($rows, 'kode'), "Ordered kode list mismatch for {$kat}");

        $prevPhaseIdx = -1;
        foreach ($rows as $r) {
            foreach (['kode', 'nama', 'singkatan', 'fase', 'penerbit', 'fungsi', 'syarat', 'bernomor', 'jenis', 'klasifikasi'] as $k) {
                assertTrue(array_key_exists($k, $r), "Row missing '{$k}' for {$kat}:{$r['kode']}");
            }
            $curPhaseIdx = $phaseOrder[$r['fase']] ?? 99;
            assertTrue($curPhaseIdx >= $prevPhaseIdx, "Phase ordering violated at {$kat}:{$r['kode']} ({$r['fase']})");
            $prevPhaseIdx = $curPhaseIdx;
        }

        $target = PengadaanPanduanService::target($kat, 2);
        assertSame($expTarget['sekaligus'], $target['sekaligus'], "Sekaligus target count mismatch for {$kat}");
        assertSame($expTarget['termin'], $target['termin'], "Termin(2) target count mismatch for {$kat}");

        $perMetode = PengadaanPanduanService::perMetode($kat);
        assertSame(count(PengadaanKategoriService::metodeBerlaku($kat)), count($perMetode), "perMetode count mismatch for {$kat}");
    }
};

$tests['test_pengadaan_template_model_structural_guards_and_reset'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PengadaanTemplateModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);

    assertSame(false, $model->updateBlocks(99999999, [['id' => 'x', 'type' => 'paragraf', 'text' => 'hi']], $adminId), 'Non-existent updateBlocks must return false');
    assertSame(false, $model->resetToDefault(99999999, $adminId), 'Non-existent resetToDefault must return false');

    $targets = [
        'kak' => $model->findByKodeKategori('KAK', 'jasa_lainnya'),
        'sppbj' => $model->findByKodeKategori('SPPBJ', 'jasa_lainnya'),
        'spk' => $model->findByKodeKategori('SPK', 'jasa_lainnya'),
        'lpp' => $model->findByKodeKategori('LPP', 'jasa_lainnya'),
        'ssuk' => $model->findByKodeKategori('SSUK', 'jasa_lainnya'),
        'sskk' => $model->findByKodeKategori('SSKK', 'jasa_lainnya'),
    ];
    foreach ($targets as $k => $row) {
        assertTrue(is_array($row), "Template {$k} must exist");
    }

    $backups = [];
    foreach ($targets as $row) {
        $id = (int) $row['id_template'];
        $backups[$id] = [
            'blocks_json' => (string) $row['blocks_json'],
            'updated_by' => $row['updated_by'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }

    $assertRejected = static function (callable $fn, string $msg): void {
        $threw = false;
        try {
            $fn();
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        assertTrue($threw, $msg);
    };

    try {
        // 1. Reject deleting kop
        $kak = $targets['kak'];
        $kakNoKop = array_values(array_filter($kak['blocks'], static fn (array $b): bool => ($b['type'] ?? '') !== 'kop'));
        $assertRejected(static fn () => $model->updateBlocks((int) $kak['id_template'], $kakNoKop, $adminId), 'Deleting kop block must be rejected');

        // 2. Reject deleting tanda_tangan
        $kakNoTtd = array_values(array_filter($kak['blocks'], static fn (array $b): bool => ($b['type'] ?? '') !== 'tanda_tangan'));
        $assertRejected(static fn () => $model->updateBlocks((int) $kak['id_template'], $kakNoTtd, $adminId), 'Deleting tanda_tangan block must be rejected');

        // 3. Reject renaming structural block id
        $kakRenamed = $kak['blocks'];
        $kakRenamed[0]['id'] = 'kop_renamed_99';
        $assertRejected(static fn () => $model->updateBlocks((int) $kak['id_template'], $kakRenamed, $adminId), 'Changing structural block id must be rejected');

        // 4. Reject deleting foto_grid on LPP
        $lpp = $targets['lpp'];
        $lppNoFoto = array_values(array_filter($lpp['blocks'], static fn (array $b): bool => ($b['type'] ?? '') !== 'foto_grid'));
        $assertRejected(static fn () => $model->updateBlocks((int) $lpp['id_template'], $lppNoFoto, $adminId), 'Deleting foto_grid block must be rejected');

        // 5. Reject deleting dynamic data_table on SPK
        $spk = $targets['spk'];
        $spkNoDyn = array_values(array_filter($spk['blocks'], static fn (array $b): bool => !(($b['type'] ?? '') === 'data_table' && ($b['source'] ?? '') !== '' && ($b['source'] ?? '') !== 'static')));
        assertTrue(count($spkNoDyn) < count($spk['blocks']), 'SPK must contain dynamic data_table');
        $assertRejected(static fn () => $model->updateBlocks((int) $spk['id_template'], $spkNoDyn, $adminId), 'Deleting dynamic data_table block must be rejected');

        // 6. Allow add/remove inside daftar (KAK) & resetToDefault
        $kakEdit = $kak['blocks'];
        $daftarIdx = null;
        foreach ($kakEdit as $i => $b) {
            if (($b['type'] ?? '') === 'daftar') {
                $daftarIdx = $i;
                break;
            }
        }
        assertTrue($daftarIdx !== null, 'KAK must contain daftar block');
        $origItems = count($kakEdit[$daftarIdx]['items']);
        $kakEdit[$daftarIdx]['items'][] = ['text' => 'Baris Uji Task 8'];
        assertSame(true, $model->updateBlocks((int) $kak['id_template'], $kakEdit, $adminId), 'Adding item inside daftar must succeed');
        $kakAfterAdd = $model->find((int) $kak['id_template']);
        assertSame($origItems + 1, count($kakAfterAdd['blocks'][$daftarIdx]['items']), 'daftar item count should increase by 1');
        array_pop($kakEdit[$daftarIdx]['items']);
        assertSame(true, $model->updateBlocks((int) $kak['id_template'], $kakEdit, $adminId), 'Removing item inside daftar must succeed');
        assertSame(true, $model->resetToDefault((int) $kak['id_template'], $adminId), 'resetToDefault KAK must succeed');
        $kakReset = $model->find((int) $kak['id_template']);
        assertSame($kakReset['default_blocks_json'], $kakReset['blocks_json'], 'resetToDefault must restore exact default_blocks_json');

        // 7. Allow add/remove inside tembusan (SPPBJ)
        $sppbj = $targets['sppbj'];
        $sppbjEdit = $sppbj['blocks'];
        $tIdx = null;
        foreach ($sppbjEdit as $i => $b) {
            if (($b['type'] ?? '') === 'tembusan') {
                $tIdx = $i;
                break;
            }
        }
        assertTrue($tIdx !== null, 'SPPBJ must contain tembusan block');
        $sppbjEdit[$tIdx]['items'][] = 'Tembusan Uji Task 8';
        assertSame(true, $model->updateBlocks((int) $sppbj['id_template'], $sppbjEdit, $adminId), 'Adding item inside tembusan must succeed');
        $assertAfter = $model->find((int) $sppbj['id_template']);
        assertSame(count($sppbj['blocks'][$tIdx]['items']) + 1, count($assertAfter['blocks'][$tIdx]['items']), 'tembusan item count should increase');
        assertSame(true, $model->resetToDefault((int) $sppbj['id_template'], $adminId), 'resetToDefault SPPBJ must succeed');

        // 8. Allow add/remove inside ssuk_clauses (SSUK)
        $ssuk = $targets['ssuk'];
        $ssukEdit = $ssuk['blocks'];
        $origTerms = count($ssukEdit[0]['spk_terms']);
        $ssukEdit[0]['spk_terms'][] = ['n' => '99.', 'judul' => 'UJI', 'isi' => [['t' => 'Isi uji']]];
        assertSame(true, $model->updateBlocks((int) $ssuk['id_template'], $ssukEdit, $adminId), 'Adding inside ssuk_clauses must succeed');
        $ssukAfter = $model->find((int) $ssuk['id_template']);
        assertSame($origTerms + 1, count($ssukAfter['blocks'][0]['spk_terms']), 'ssuk_clauses spk_terms count should increase');
        assertSame(true, $model->resetToDefault((int) $ssuk['id_template'], $adminId), 'resetToDefault SSUK must succeed');
        assertSame($ssuk['default_blocks_json'], $model->find((int) $ssuk['id_template'])['blocks_json'], 'SSUK restored identically');

        // 9. Allow add/remove inside sskk_table (SSKK)
        $sskk = $targets['sskk'];
        $sskkEdit = $sskk['blocks'];
        $sIdx = null;
        foreach ($sskkEdit as $i => $b) {
            if (($b['type'] ?? '') === 'sskk_table') {
                $sIdx = $i;
                break;
            }
        }
        assertTrue($sIdx !== null, 'SSKK must contain sskk_table block');
        $origRows = count($sskkEdit[$sIdx]['rows']);
        $sskkEdit[$sIdx]['rows'][] = ['klausul' => 'Uji', 'no_ssuk' => '99.1', 'isi' => [['t' => 'Isi sskk uji']]];
        assertSame(true, $model->updateBlocks((int) $sskk['id_template'], $sskkEdit, $adminId), 'Adding inside sskk_table must succeed');
        $sskkAfter = $model->find((int) $sskk['id_template']);
        assertSame($origRows + 1, count($sskkAfter['blocks'][$sIdx]['rows']), 'sskk_table rows count should increase');
        assertSame(true, $model->resetToDefault((int) $sskk['id_template'], $adminId), 'resetToDefault SSKK must succeed');
        assertSame($sskk['default_blocks_json'], $model->find((int) $sskk['id_template'])['blocks_json'], 'SSKK restored identically');
    } finally {
        $rest = $pdo->prepare('UPDATE pengadaan_template SET blocks_json = ?, updated_by = ?, updated_at = ? WHERE id_template = ?');
        foreach ($backups as $id => $bk) {
            $rest->execute([$bk['blocks_json'], $bk['updated_by'], $bk['updated_at'], $id]);
        }
    }
};

$tests['test_laporan_pengadaan_sanitize_excel_cell'] = static function (): void {
    assertTrue(class_exists('LaporanPengadaanController'), 'LaporanPengadaanController class must exist');
    assertSame("'=CMD()", LaporanPengadaanController::sanitizeExcelCell('=CMD()'), 'Leading = must be prefixed with single quote');
    assertSame("'+1+2", LaporanPengadaanController::sanitizeExcelCell('+1+2'), 'Leading + must be prefixed with single quote');
    assertSame("'-SUM(A1)", LaporanPengadaanController::sanitizeExcelCell('-SUM(A1)'), 'Leading - must be prefixed with single quote');
    assertSame("'@SUM(1,2)", LaporanPengadaanController::sanitizeExcelCell('@SUM(1,2)'), 'Leading @ must be prefixed with single quote');
    assertSame("'=CMD()", LaporanPengadaanController::sanitizeExcelCell("\t=CMD()"), 'Leading tab + formula must be neutralized');
    assertSame("'=CMD()", LaporanPengadaanController::sanitizeExcelCell("\r=CMD()"), 'Leading CR + formula must be neutralized');
    assertSame("'=CMD()", LaporanPengadaanController::sanitizeExcelCell("  =CMD()"), 'Leading spaces + formula must be neutralized');
    assertSame("'=CMD()", LaporanPengadaanController::sanitizeExcelCell("\u{202E}=CMD()\u{200B}"), 'Bidi & zero-width chars must be stripped before formula neutralization');
    assertSame('0023346455811000', LaporanPengadaanController::sanitizeExcelCell("\u{202D}0023346455811000\u{202C}"), 'Bidi chars stripped from normal NPWP');
    assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', LaporanPengadaanController::sanitizeExcelCell('<script>alert(1)</script>'), 'HTML must be escaped');
    assertSame('-', LaporanPengadaanController::sanitizeExcelCell(''), 'Empty string returns dash');
    assertSame('-', LaporanPengadaanController::sanitizeExcelCell(null), 'Null returns dash');
};

$tests['test_task8_routes_views_and_smoke_renders'] = static function (): void {
    $routes = require SARSIP_ROOT . '/config/routes.php';
    $expectedRoutes = [
        ['page', 'pengadaan_dashboard', 'GET', false, ['administrator', 'pengadaan']],
        ['page', 'pengadaan_kelengkapan', 'GET', false, ['administrator', 'pengadaan']],
        ['page', 'pengadaan_template', 'GET', false, ['administrator', 'pengadaan']],
        ['page', 'pengadaan_template_edit', 'GET', false, ['administrator', 'pengadaan', 'admin']],
        ['action', 'pengadaan_template_update', 'POST', true, ['administrator', 'pengadaan', 'admin']],
        ['action', 'pengadaan_template_reset', 'POST', true, ['administrator', 'pengadaan', 'admin']],
        ['page', 'laporan_pengadaan', 'GET', false, ['administrator', 'pengadaan']],
        ['page', 'cetak_laporan_pengadaan', 'GET', false, ['administrator', 'pengadaan']],
        ['page', 'laporan_pengadaan_excel', 'GET', false, ['administrator', 'pengadaan']],
    ];
    foreach ($expectedRoutes as [$grp, $key, $method, $csrf, $roles]) {
        assertTrue(isset($routes[$grp][$key]), "Route {$grp}:{$key} must exist");
        $r = $routes[$grp][$key];
        assertSame($roles, $r['roles'], "Route {$grp}:{$key} roles mismatch");
        assertSame($method, $r['method'], "Route {$grp}:{$key} method mismatch");
        assertSame($csrf, (bool) ($r['csrf'] ?? false), "Route {$grp}:{$key} csrf flag mismatch");
    }

    $viewFiles = [
        'views/pengadaan/dashboard.php',
        'views/pengadaan/kelengkapan.php',
        'views/pengadaan/template_list.php',
        'views/pengadaan/template_edit.php',
        'views/pengadaan/laporan.php',
        'views/pengadaan/laporan_cetak.php',
    ];
    foreach ($viewFiles as $rel) {
        $abs = SARSIP_ROOT . '/' . $rel;
        assertTrue(is_file($abs), "View {$rel} must exist");
        $src = (string) file_get_contents($abs);
        assertTrue(
            preg_match('/(?<![.\w$])(?:window\.)?(?:alert|confirm|prompt)\s*\(/', $src) !== 1,
            "Native alert/confirm/prompt forbidden in {$rel}"
        );
        assertTrue(!str_contains($src, '.innerHTML'), "innerHTML forbidden in {$rel}");
        assertTrue(preg_match('/class="[^"]*(?<![-\w])card(?![-\w])[^"]*"/', $src) !== 1, "Bare .card forbidden in {$rel}");
    }

    $cetakSrc = (string) file_get_contents(SARSIP_ROOT . '/views/pengadaan/laporan_cetak.php');
    assertTrue(str_contains($cetakSrc, 'kop_surat.php'), 'laporan_cetak.php must reuse kop_surat.php');
    assertTrue(!str_contains($cetakSrc, 'bg-slate-'), 'laporan_cetak.php must have zero colored table fills');

    $tplEditSrc = (string) file_get_contents(SARSIP_ROOT . '/views/pengadaan/template_edit.php');
    assertTrue(str_contains($tplEditSrc, 'pengadaan_tpl'), 'template_edit.php must link to live Canvas preview');
    assertTrue(str_contains($tplEditSrc, 'pengadaan_template_reset'), 'template_edit.php must configure Reset to Standard action');
    assertTrue(str_contains($tplEditSrc, 'template_canvas_editor'), 'template_edit.php must mount unified Word Canvas editor');

    // Subprocess smoke renders for key views
    $pdo = Database::pdo();
    spk02_fixture($pdo);
    $admin = $pdo->query("SELECT id_user, username, nama_lengkap, password FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $peng = $pdo->query("SELECT id_user, username, nama_lengkap, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $tplId = (int) ($pdo->query("SELECT id_template FROM pengadaan_template WHERE kode_dokumen = 'KAK' AND kategori = 'jasa_lainnya' LIMIT 1")->fetchColumn() ?: 1);

    $runProbe = static function (array $user, string $role, array $get, string $callExpr): string {
        $pwSig = hash('sha256', (string) ($user['password'] ?? ''));
        $code = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; "
            . "spl_autoload_register(static function (string \$c): void { if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', \$c) !== 1) return; "
            . "if (str_ends_with(\$c, 'Model')) \$f = SARSIP_ROOT . '/models/' . \$c . '.php'; "
            . "elseif (str_ends_with(\$c, 'Service')) \$f = SARSIP_ROOT . '/services/' . \$c . '.php'; "
            . "elseif (str_ends_with(\$c, 'Controller')) \$f = SARSIP_ROOT . '/controllers/' . \$c . '.php'; else return; "
            . "if (is_file(\$f)) require_once \$f; }); "
            . "AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => %s, 'username' => %s, 'nama_lengkap' => %s]; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = %s; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_GET = %s; %s;",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/FlashHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/DateHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/TerbilangHelper.php', true),
            (int) $user['id_user'],
            var_export($role, true),
            var_export((string) $user['username'], true),
            var_export((string) $user['nama_lengkap'], true),
            (int) $user['id_user'],
            var_export($role, true),
            var_export($pwSig, true),
            var_export($get, true),
            $callExpr
        );
        return shell_exec('php -r ' . escapeshellarg($code) . ' 2>&1') ?? '';
    };

    $pengDashHtml = $runProbe($peng, 'pengadaan', ['page' => 'dashboard', 'tahun' => '0'], "require_once '" . SARSIP_ROOT . "/controllers/DashboardController.php'; (new DashboardController())->index();");
    assertTrue(str_contains($pengDashHtml, 'Dashboard Pengadaan'), 'pengadaan dashboard must delegate to PengadaanDashboardController');
    assertTrue(str_contains($pengDashHtml, 'SPK-02/PL.04.03/XI/SARKDI-2026'), 'pengadaan dashboard must display active SPK-02');

    $adminDashHtml = $runProbe($admin, 'administrator', ['page' => 'dashboard'], "require_once '" . SARSIP_ROOT . "/controllers/DashboardController.php'; (new DashboardController())->index();");
    assertTrue(str_contains($adminDashHtml, 'Pengadaan Barang &amp; Jasa'), 'administrator dashboard must include Pengadaan pillar card');
    assertTrue(str_contains($adminDashHtml, 'Arsip &amp; Persuratan'), 'administrator dashboard must keep Arsip pillar card');
    assertTrue(str_contains($adminDashHtml, 'Kepegawaian (Cuti)'), 'administrator dashboard must keep Kepegawaian pillar card');
    assertTrue(str_contains($adminDashHtml, 'Keuangan (Perjalanan Dinas)'), 'administrator dashboard must keep Keuangan pillar card');

    $kelHtml = $runProbe($peng, 'pengadaan', ['page' => 'pengadaan_kelengkapan', 'kategori' => 'konstruksi'], "require_once '" . SARSIP_ROOT . "/controllers/PengadaanReferensiController.php'; (new PengadaanReferensiController())->kelengkapan();");
    assertTrue(str_contains($kelHtml, 'Pekerjaan Konstruksi') && str_contains($kelHtml, 'Berita Acara Serah Terima Akhir Pekerjaan') && str_contains($kelHtml, 'FHO'), 'kelengkapan view must render Konstruksi docs including FHO / BASTA');

    $tplListHtml = $runProbe($peng, 'pengadaan', ['page' => 'pengadaan_template'], "require_once '" . SARSIP_ROOT . "/controllers/PengadaanTemplateController.php'; (new PengadaanTemplateController())->index();");
    assertTrue((str_contains($tplListHtml, '46') || str_contains($tplListHtml, '44')) && str_contains($tplListHtml, 'pengadaan_tpl'), 'template_list must show pengadaan template count & canvas preview links');

    $tplEditHtml = $runProbe($peng, 'pengadaan', ['page' => 'pengadaan_template_edit', 'id' => $tplId], "require_once '" . SARSIP_ROOT . "/controllers/PengadaanTemplateController.php'; (new PengadaanTemplateController())->editForm();");
    assertTrue(str_contains($tplEditHtml, 'template_canvas_editor') && str_contains($tplEditHtml, 'pengadaan_template_update'), 'template_edit must render unified Word Canvas editor');

    $lapHtml = $runProbe($peng, 'pengadaan', ['page' => 'laporan_pengadaan', 'tahun' => '0'], "require_once '" . SARSIP_ROOT . "/controllers/LaporanPengadaanController.php'; (new LaporanPengadaanController())->index();");
    assertTrue(str_contains($lapHtml, 'Buku Register Pengadaan') && str_contains($lapHtml, 'SPK-02/PL.04.03/XI/SARKDI-2026'), 'laporan view must render SPK-02');

    $cetakHtml = $runProbe($peng, 'pengadaan', ['page' => 'cetak_laporan_pengadaan', 'tahun' => '0'], "require_once '" . SARSIP_ROOT . "/controllers/LaporanPengadaanController.php'; (new LaporanPengadaanController())->cetak();");
    assertTrue(str_contains($cetakHtml, 'size: A4 landscape') && str_contains($cetakHtml, 'BASARNAS'), 'cetak view must use A4 landscape and Basarnas KOP');

    $excelOut = $runProbe($peng, 'pengadaan', ['page' => 'laporan_pengadaan_excel', 'tahun' => '0'], "require_once '" . SARSIP_ROOT . "/controllers/LaporanPengadaanController.php'; (new LaporanPengadaanController())->exportExcel();");
    assertTrue(str_starts_with($excelOut, "PK\x03\x04"), 'exportExcel must emit native .xlsx ZIP binary');
    $tmpXlsx = sys_get_temp_dir() . '/test_pbj_reg_' . bin2hex(random_bytes(4)) . '.xlsx';
    file_put_contents($tmpXlsx, $excelOut);
    $zip = new ZipArchive();
    assertSame(true, $zip->open($tmpXlsx), 'exportExcel .xlsx must open cleanly via ZipArchive');
    $sharedXml = (string) ($zip->getFromName('xl/sharedStrings.xml') ?: '');
    $zip->close();
    @unlink($tmpXlsx);
    assertTrue(
        str_contains($sharedXml, 'BUKU REGISTER KONTRAK PENGADAAN BARANG/JASA')
            && str_contains($sharedXml, 'SPK-02/PL.04.03/XI/SARKDI-2026'),
        'exportExcel .xlsx sharedStrings must contain register title and SPK-02'
    );
};

$tests['test_pengadaan_template_controller_paths_and_ssuk_depth'] = static function (): void {
    $ctrlSrc = (string) file_get_contents(SARSIP_ROOT . '/controllers/PengadaanTemplateController.php');
    assertTrue(!str_contains($ctrlSrc, 'FlashHelper::error'), 'PengadaanTemplateController must not call undefined FlashHelper::error()');
    assertTrue(!str_contains($ctrlSrc, 'FlashHelper::success'), 'PengadaanTemplateController must not call undefined FlashHelper::success()');
    assertTrue(!str_contains($ctrlSrc, 'AuthHelper::userId'), 'PengadaanTemplateController must not call undefined AuthHelper::userId()');
    assertTrue(
        preg_match("/->redirect\(\s*'\?page=/", $ctrlSrc) !== 1,
        'PengadaanTemplateController redirects must wrap URLs in AppUrlHelper::url()'
    );

    $pdo = Database::pdo();
    $model = new PengadaanTemplateModel($pdo);
    $peng = $pdo->query("SELECT id_user, username, nama_lengkap, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTrue(is_array($peng), 'Seeded pengadaan user must exist');

    $ssuk = $model->findByKodeKategori('SSUK', 'jasa_lainnya');
    assertTrue(is_array($ssuk), 'SSUK jasa_lainnya template must exist');
    $ssukId = (int) $ssuk['id_template'];
    $origBackup = [
        'blocks_json' => (string) $ssuk['blocks_json'],
        'updated_by' => $ssuk['updated_by'],
        'updated_at' => (string) $ssuk['updated_at'],
    ];

    // Count existing sub-clause `d` entries in SSUK ssuk_items before update
    $origDepthEntries = [];
    foreach ($ssuk['blocks'][0]['ssuk_items'] ?? [] as $sIdx => $si) {
        foreach ($si['isi'] ?? [] as $iIdx => $ii) {
            if (is_array($ii) && isset($ii['d']) && (int) $ii['d'] > 0) {
                $origDepthEntries["{$sIdx}:{$iIdx}"] = (int) $ii['d'];
            }
        }
    }
    assertTrue(count($origDepthEntries) > 0, 'SSUK jasa_lainnya must contain sub-clause entries with d > 0');

    $runCtrlProbe = static function (array $get, array $post, string $methodName, bool $withCsrf = true) use ($peng): string {
        $pwSig = hash('sha256', (string) ($peng['password'] ?? ''));
        $csrfTok = bin2hex(random_bytes(32));
        if ($withCsrf) {
            $post['_csrf'] = $csrfTok;
        }
        $code = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; "
            . "spl_autoload_register(static function (string \$c): void { if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', \$c) !== 1) return; "
            . "if (str_ends_with(\$c, 'Model')) \$f = SARSIP_ROOT . '/models/' . \$c . '.php'; "
            . "elseif (str_ends_with(\$c, 'Service')) \$f = SARSIP_ROOT . '/services/' . \$c . '.php'; "
            . "elseif (str_ends_with(\$c, 'Controller')) \$f = SARSIP_ROOT . '/controllers/' . \$c . '.php'; else return; "
            . "if (is_file(\$f)) require_once \$f; }); "
            . "AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => 'pengadaan', 'username' => %s, 'nama_lengkap' => %s]; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = 'pengadaan'; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SESSION['_csrf_token'] = %s; "
            . "register_shutdown_function(static function (): void { echo ' |HTTP=' . http_response_code() . ' FLASH_OUT=' . json_encode(FlashHelper::consume(), JSON_UNESCAPED_UNICODE); }); "
            . "\$_GET = %s; \$_POST = %s; "
            . "require_once %s; (new PengadaanTemplateController())->%s();",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/FlashHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/DateHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/TerbilangHelper.php', true),
            (int) $peng['id_user'],
            var_export((string) $peng['username'], true),
            var_export((string) $peng['nama_lengkap'], true),
            (int) $peng['id_user'],
            var_export($pwSig, true),
            var_export($csrfTok, true),
            var_export($get, true),
            var_export($post, true),
            var_export(SARSIP_ROOT . '/controllers/PengadaanTemplateController.php', true),
            $methodName
        );
        return shell_exec('php -r ' . escapeshellarg($code) . ' 2>&1') ?? '';
    };

    try {
        // 1. editForm() with missing ID flashes error & exits cleanly (zero fatal)
        $missOut = $runCtrlProbe(['page' => 'pengadaan_template_edit', 'id' => 99999999], [], 'editForm');
        assertTrue(!str_contains($missOut, 'Fatal error') && !str_contains($missOut, 'Uncaught'), "editForm missing ID threw fatal: {$missOut}");
        assertTrue(str_contains($missOut, '"type":"error"') && str_contains($missOut, 'tidak ditemukan'), "editForm missing ID must flash error, got: {$missOut}");

        // 2. update() with crafted unknown block ID is rejected cleanly via flash error & does NOT modify DB
        $craftedBlocks = $ssuk['blocks'];
        // K4-H07 mengizinkan blok NON-struktural baru; yang tetap ditolak adalah tipe struktural (kop) dengan ID asing.
        $craftedBlocks[] = ['id' => 'injected_evil_99', 'type' => 'kop'];
        $craftedOut = $runCtrlProbe(
            ['action' => 'pengadaan_template_update'],
            ['id_template' => $ssukId, 'blocks_payload' => json_encode($craftedBlocks, JSON_UNESCAPED_UNICODE)],
            'update'
        );
        assertTrue(!str_contains($craftedOut, 'Fatal error') && !str_contains($craftedOut, 'Uncaught'), "Crafted update threw fatal: {$craftedOut}");
        assertTrue(str_contains($craftedOut, '"type":"error"') && str_contains($craftedOut, 'tidak dikenal'), "Crafted unknown block ID must be rejected, got: {$craftedOut}");
        assertSame($origBackup['blocks_json'], $model->find($ssukId)['blocks_json'], 'Rejected crafted update must not modify DB');

        // 3. update() with valid SSUK edit preserves ALL `d` sub-clause depths inside ssuk_items
        $editedBlocks = $ssuk['blocks'];
        $editedBlocks[0]['ssuk_title'] = 'SSUK UJI ROUND 1';
        $updOut = $runCtrlProbe(
            ['action' => 'pengadaan_template_update'],
            ['id_template' => $ssukId, 'blocks_payload' => json_encode($editedBlocks, JSON_UNESCAPED_UNICODE)],
            'update'
        );
        assertTrue(!str_contains($updOut, 'Fatal error') && !str_contains($updOut, 'Uncaught'), "Valid update threw fatal: {$updOut}");
        assertTrue(str_contains($updOut, '"type":"success"'), "Valid update must flash success, got: {$updOut}");

        $afterUpd = $model->find($ssukId);
        assertSame('SSUK UJI ROUND 1', (string) ($afterUpd['blocks'][0]['ssuk_title'] ?? ''), 'Valid update must persist edited ssuk_title');
        $afterDepthEntries = [];
        foreach ($afterUpd['blocks'][0]['ssuk_items'] ?? [] as $sIdx => $si) {
            foreach ($si['isi'] ?? [] as $iIdx => $ii) {
                if (is_array($ii) && isset($ii['d']) && (int) $ii['d'] > 0) {
                    $afterDepthEntries["{$sIdx}:{$iIdx}"] = (int) $ii['d'];
                }
            }
        }
        assertSame($origDepthEntries, $afterDepthEntries, 'SSUK update() must preserve every sub-clause indentation depth d');

        // 4. reset() restores default_blocks_json cleanly with success flash (zero fatal)
        $rstOut = $runCtrlProbe(
            ['action' => 'pengadaan_template_reset'],
            ['id_template' => $ssukId],
            'reset'
        );
        assertTrue(!str_contains($rstOut, 'Fatal error') && !str_contains($rstOut, 'Uncaught'), "reset() threw fatal: {$rstOut}");
        assertTrue(str_contains($rstOut, '"type":"success"'), "reset() must flash success, got: {$rstOut}");
        $afterReset = $model->find($ssukId);
        assertSame($afterReset['default_blocks_json'], $afterReset['blocks_json'], 'reset() must restore default_blocks_json identically');

        // 5. update() and reset() enforce in-handler CsrfHelper::requireValid()
        $noCsrfUpd = $runCtrlProbe(['action' => 'pengadaan_template_update'], ['id_template' => $ssukId], 'update', false);
        assertTrue(str_contains($noCsrfUpd, '|HTTP=403'), "update() without CSRF must return HTTP 403, got: {$noCsrfUpd}");
        $noCsrfRst = $runCtrlProbe(['action' => 'pengadaan_template_reset'], ['id_template' => $ssukId], 'reset', false);
        assertTrue(str_contains($noCsrfRst, '|HTTP=403'), "reset() without CSRF must return HTTP 403, got: {$noCsrfRst}");
    } finally {
        $pdo->prepare('UPDATE pengadaan_template SET blocks_json = ?, updated_by = ?, updated_at = ? WHERE id_template = ?')
            ->execute([$origBackup['blocks_json'], $origBackup['updated_by'], $origBackup['updated_at'], $ssukId]);
    }
};

$tests['test_final_review_fixes'] = static function (): void {
    // 1. kontrak_detail.php ModalPicker opt-out attribute
    $detailSrc = (string) file_get_contents(SARSIP_ROOT . '/views/pengadaan/kontrak_detail.php');
    assertTrue(str_contains($detailSrc, 'data-modal-picker="off"'), 'kontrak_detail.php must use data-modal-picker="off"');
    assertTrue(!str_contains($detailSrc, 'data-no-modal-picker'), 'kontrak_detail.php must not contain data-no-modal-picker');

    // 2. _csrf excluded from saveDraft/offerDraftRestore and saveOldInput + CSS.escape/locked/change/populate order
    $formJs = (string) file_get_contents(SARSIP_ROOT . '/assets/js/pengadaan_kontrak_form.js');
    assertTrue(str_contains($formJs, "nm === '_csrf' || nm === 'csrf_token'"), 'saveDraft/offerDraftRestore must exclude _csrf and csrf_token');
    assertTrue(str_contains($formJs, 'CSS.escape(nm)'), 'offerDraftRestore must use CSS.escape(nm)');
    assertTrue(str_contains($formJs, "nm === 'id_rekanan'"), 'offerDraftRestore must dispatch change on id_rekanan');
    assertTrue(str_contains($formJs, 'populateExistingNumbers(getBentuk())'), 'offerDraftRestore must populate existing numbers before reselecting existing_penomoran_id');

    $konCtrlSrc = (string) file_get_contents(SARSIP_ROOT . '/controllers/PengadaanKontrakController.php');
    assertTrue(str_contains($konCtrlSrc, "unset(\$post['_csrf'], \$post['csrf_token']);"), 'saveOldInput must unset _csrf and csrf_token');

    require_once SARSIP_ROOT . '/controllers/PengadaanKontrakController.php';
    $_SESSION = [];
    $konCtrl = new PengadaanKontrakController();
    $refOld = new ReflectionMethod($konCtrl, 'saveOldInput');
    $refOld->invoke($konCtrl, ['_csrf' => 'secret_a', 'csrf_token' => 'secret_b', 'nama_pekerjaan' => 'Paket Uji']);
    $savedOld = $_SESSION['_pengadaan_kontrak_old'] ?? [];
    assertTrue(!array_key_exists('_csrf', $savedOld), 'saveOldInput must strip _csrf');
    assertTrue(!array_key_exists('csrf_token', $savedOld), 'saveOldInput must strip csrf_token');
    assertSame('Paket Uji', $savedOld['nama_pekerjaan'] ?? '', 'saveOldInput must keep non-secret fields');
    unset($_SESSION['_pengadaan_kontrak_old']);

    // 3. Soft-deleted contract access denial for role pengadaan (admin retains read-only)
    //    + Non-numbered KAK PDF counted in total_pdf without inflating total_bernomor
    $pdo = Database::pdo();
    $adminUser = $pdo->query("SELECT id_user, username, nama_lengkap, password FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $pengUser = $pdo->query("SELECT id_user, username, nama_lengkap, password FROM users WHERE role = 'pengadaan' ORDER BY id_user ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $rekananId = (int) ($pdo->query('SELECT id_rekanan FROM pengadaan_rekanan ORDER BY id_rekanan ASC LIMIT 1')->fetchColumn() ?: 0);
    $ppkId = (int) ($pdo->query('SELECT id_pejabat FROM pejabat WHERE is_active = \'yes\' ORDER BY id_pejabat ASC LIMIT 1')->fetchColumn() ?: 0);
    assertTrue(is_array($adminUser) && is_array($pengUser) && $rekananId > 0 && $ppkId > 0, 'Fixtures required for final review test');

    $kontrakModel = new PengadaanKontrakModel($pdo);
    $tmpKonId = 0;
    $tmpPdfFile = 'FINAL_FIX_KAK_' . bin2hex(random_bytes(4)) . '.pdf';
    $arsipDir = PengadaanDokumenModel::uploadDir();
    if (!is_dir($arsipDir)) {
        @mkdir($arsipDir, 0775, true);
    }

    $runRoleProbe = static function (array $userRow, string $role, string $bodyPhp, string $method = 'GET', array $get = [], array $post = [], bool $withCsrf = false): string {
        $pwSig = hash('sha256', (string) ($userRow['password'] ?? ''));
        $csrfTok = bin2hex(random_bytes(32));
        if ($withCsrf) {
            $post['_csrf'] = $csrfTok;
        }
        $code = sprintf(
            "require %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; require_once %s; "
            . "spl_autoload_register(static function (string \$c): void { if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', \$c) !== 1) return; "
            . "if (str_ends_with(\$c, 'Model')) \$f = SARSIP_ROOT . '/models/' . \$c . '.php'; "
            . "elseif (str_ends_with(\$c, 'Service')) \$f = SARSIP_ROOT . '/services/' . \$c . '.php'; "
            . "elseif (str_ends_with(\$c, 'Controller')) \$f = SARSIP_ROOT . '/controllers/' . \$c . '.php'; else return; "
            . "if (is_file(\$f)) require_once \$f; }); "
            . "AuthHelper::startSecureSession(); "
            . "\$_SESSION['auth_user'] = ['id_user' => %d, 'role' => %s, 'username' => %s, 'nama_lengkap' => %s]; "
            . "\$_SESSION['user_id'] = %d; \$_SESSION['role'] = %s; \$_SESSION['auth_password_sig'] = %s; \$_SESSION['auth_last_activity'] = time(); "
            . "\$_SESSION['_csrf_token'] = %s; \$_SERVER['REQUEST_METHOD'] = %s; \$_GET = %s; \$_POST = %s; "
            . "register_shutdown_function(static function (): void { echo ' |HTTP=' . (http_response_code() ?: 200); }); "
            . "%s",
            var_export(SARSIP_ROOT . '/tests/bootstrap.php', true),
            var_export(SARSIP_ROOT . '/core/Router.php', true),
            var_export(SARSIP_ROOT . '/helpers/AuthHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/AppUrlHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/SecurityHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/CsrfHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/FlashHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/DateHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/TerbilangHelper.php', true),
            var_export(SARSIP_ROOT . '/helpers/DocStyleHelper.php', true),
            (int) $userRow['id_user'],
            var_export($role, true),
            var_export((string) $userRow['username'], true),
            var_export((string) $userRow['nama_lengkap'], true),
            (int) $userRow['id_user'],
            var_export($role, true),
            var_export($pwSig, true),
            var_export($csrfTok, true),
            var_export($method, true),
            var_export($get, true),
            var_export($post, true),
            $bodyPhp
        );
        return shell_exec('php -r ' . escapeshellarg($code) . ' 2>&1') ?? '';
    };

    try {
        file_put_contents($arsipDir . '/' . $tmpPdfFile, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        $insKon = $pdo->prepare(
            "INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, nama_pekerjaan, kategori_pengadaan, metode_pemilihan, jenis_kontrak,
                 bentuk_kontrak, nomor_kontrak, tanggal_kontrak, tgl_mulai, tgl_selesai, waktu_pelaksanaan,
                 nilai_kontrak, dpp, ppn, cara_pembayaran, jumlah_termin, kode_akun)
             VALUES (?, ?, 'Uji Final Fix Wave', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum',
                     'SPK', ?, '2097-05-10', '2097-05-10', '2097-05-20', 11,
                     111000000, 100000000, 11000000, 'sekaligus', 1, '521211')"
        );
        $insKon->execute([$rekananId, $ppkId, 'SPK-FF-' . bin2hex(random_bytes(3))]);
        $tmpKonId = (int) $pdo->lastInsertId();

        // Insert non-numbered KAK with uploaded PDF (nomor_dokumen IS NULL)
        $pdo->prepare(
            "INSERT INTO pengadaan_dokumen (id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, 'KAK', NULL, '2097-05-01', ?)"
        )->execute([$tmpKonId, $tmpPdfFile]);

        // Assert KAK PDF counted in rekapKelengkapan, computeKelengkapan, and LaporanPengadaanController::loadRegisterData without inflating total_bernomor
        $rekap = PengadaanPenomoranService::rekapKelengkapan($pdo);
        assertSame(0, $rekap[$tmpKonId]['bernomor'] ?? -1, 'Non-numbered KAK PDF must NOT inflate rekapKelengkapan bernomor');
        assertSame(1, $rekap[$tmpKonId]['pdf'] ?? -1, 'Non-numbered KAK PDF MUST be counted in rekapKelengkapan pdf');

        $detail = $kontrakModel->findDetail($tmpKonId);
        assertSame(0, $detail['kelengkapan']['total_bernomor'] ?? -1, 'Non-numbered KAK PDF must NOT inflate computeKelengkapan total_bernomor');
        assertSame(1, $detail['kelengkapan']['total_pdf'] ?? -1, 'Non-numbered KAK PDF MUST be counted in computeKelengkapan total_pdf');

        $lapProbe = $runRoleProbe(
            $adminUser,
            'administrator',
            "require_once SARSIP_ROOT . '/controllers/LaporanPengadaanController.php'; \$c = new LaporanPengadaanController(); \$m = new ReflectionMethod(\$c, 'loadRegisterData'); \$d = \$m->invoke(\$c); echo 'LAP_JSON=' . json_encode(\$d['rows']);",
            'GET',
            ['tahun' => '2097']
        );
        assertTrue(preg_match('/LAP_JSON=(\[.*?\]) \|HTTP=/s', $lapProbe, $lm) === 1, "loadRegisterData probe failed: {$lapProbe}");
        $lapRows = json_decode($lm[1], true);
        $foundLap = null;
        foreach (is_array($lapRows) ? $lapRows : [] as $lr) {
            if ((int) ($lr['id_kontrak'] ?? 0) === $tmpKonId) {
                $foundLap = $lr;
                break;
            }
        }
        assertTrue(is_array($foundLap), 'Synthetic 2097 contract must appear in loadRegisterData()');
        assertSame(0, (int) ($foundLap['total_bernomor'] ?? -1), 'loadRegisterData total_bernomor must remain 0 for KAK-only PDF');
        assertSame(1, (int) ($foundLap['total_pdf'] ?? -1), 'loadRegisterData total_pdf must count non-numbered KAK PDF as 1');

        // Soft-delete contract and verify pengadaan is denied everywhere while administrator retains read access
        assertSame(true, $kontrakModel->softDelete($tmpKonId, 'Uji otorisasi kontrak batal', (int) $adminUser['id_user']), 'softDelete must succeed');

        $pengDetail = $runRoleProbe($pengUser, 'pengadaan', "require_once SARSIP_ROOT . '/controllers/PengadaanKontrakController.php'; (new PengadaanKontrakController())->detail();", 'GET', ['page' => 'pengadaan_kontrak_detail', 'id' => $tmpKonId]);
        assertTrue(str_contains($pengDetail, '|HTTP=403'), "pengadaan detail() on deleted contract must return 403, got: {$pengDetail}");

        $pengZip = $runRoleProbe($pengUser, 'pengadaan', "require_once SARSIP_ROOT . '/controllers/PengadaanArsipController.php'; (new PengadaanArsipController())->bulkZip();", 'POST', ['action' => 'pengadaan_bulk_zip'], ['id_kontrak' => $tmpKonId, 'mode' => 'arsip'], true);
        assertTrue(str_contains($pengZip, '|HTTP=403'), "pengadaan bulkZip() on deleted contract must return 403, got: {$pengZip}");

        $pengFoto = $runRoleProbe($pengUser, 'pengadaan', "require_once SARSIP_ROOT . '/controllers/PengadaanDokumentasiController.php'; (new PengadaanDokumentasiController())->apiList();", 'GET', ['api' => 'pengadaan_foto_list', 'id_kontrak' => $tmpKonId, 'kode_laporan' => 'LPP']);
        assertTrue(str_contains($pengFoto, '|HTTP=403'), "pengadaan apiList() on deleted contract must return 403, got: {$pengFoto}");

        $zipBlocked = false;
        try {
            PengadaanZipService::createZip($tmpKonId, [], 'arsip', $pdo);
        } catch (RuntimeException $e) {
            $zipBlocked = ($e->getCode() === 403);
        }
        assertTrue($zipBlocked, 'PengadaanZipService::createZip() default allowDeleted=false must throw 403 on deleted contract');

        $pengCanvas = $runRoleProbe(
            $pengUser,
            'pengadaan',
            "require_once SARSIP_ROOT . '/services/canvas/PengadaanCanvasBuilder.php'; try { PengadaanCanvasBuilder::build('pengadaan_spk', {$tmpKonId}, 0, (new AppSettingModel(Database::pdo()))->get(), Database::pdo()); echo 'ALLOWED'; } catch (RuntimeException \$e) { echo 'ERR=' . \$e->getCode(); }",
            'GET'
        );
        assertTrue(str_contains($pengCanvas, 'ERR=403'), "PengadaanCanvasBuilder must throw 403 for pengadaan on deleted contract, got: {$pengCanvas}");

        // Administrator retains read-only access
        $adminDetail = $runRoleProbe($adminUser, 'administrator', "require_once SARSIP_ROOT . '/controllers/PengadaanKontrakController.php'; (new PengadaanKontrakController())->detail();", 'GET', ['page' => 'pengadaan_kontrak_detail', 'id' => $tmpKonId]);
        assertTrue(str_contains($adminDetail, '|HTTP=200'), "administrator detail() on deleted contract must return 200, got: {$adminDetail}");

        $adminFoto = $runRoleProbe($adminUser, 'administrator', "require_once SARSIP_ROOT . '/controllers/PengadaanDokumentasiController.php'; (new PengadaanDokumentasiController())->apiList();", 'GET', ['api' => 'pengadaan_foto_list', 'id_kontrak' => $tmpKonId, 'kode_laporan' => 'LPP']);
        assertTrue(str_contains($adminFoto, '|HTTP=200') && str_contains($adminFoto, '"ok":true'), "administrator apiList() on deleted contract must return 200 ok, got: {$adminFoto}");

        $adminCanvas = $runRoleProbe(
            $adminUser,
            'administrator',
            "require_once SARSIP_ROOT . '/services/canvas/PengadaanCanvasBuilder.php'; \$d = PengadaanCanvasBuilder::build('pengadaan_spk', {$tmpKonId}, 0, (new AppSettingModel(Database::pdo()))->get(), Database::pdo()); echo 'CAN_EDIT=' . (\$d['can_edit'] ? '1' : '0');",
            'GET'
        );
        assertTrue(str_contains($adminCanvas, 'CAN_EDIT=0'), "administrator PengadaanCanvasBuilder on deleted contract must return can_edit=0, got: {$adminCanvas}");
    } finally {
        if ($tmpKonId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ?')->execute([$tmpKonId]);
            $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_kontrak = ?')->execute([$tmpKonId]);
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$tmpKonId]);
        }
        if (is_file($arsipDir . '/' . $tmpPdfFile)) {
            @unlink($arsipDir . '/' . $tmpPdfFile);
        }
    }
};

$tests['test_non_pkp_ppn_zero_preserved_in_calc_and_hps'] = static function (): void {
    $non = PengadaanCalculationService::calculateTaxBreakdown(60000000, 60000000, 0);
    assertSame(0.0, (float) $non['ppn'], 'Non-PKP stored contract must keep PPN 0');
    assertSame(60000000.0, (float) $non['dpp'], 'Non-PKP stored contract must keep DPP = nilai');
    $pkp = PengadaanCalculationService::calculateTaxBreakdown(0, 100000000);
    assertTrue((float) $pkp['ppn'] > 0, 'Regular DPP-only calculation must still compute PPN 11/12 x 12%');

    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($ppkId > 0, 'Active pejabat required');
    $rekId = 0; $konId = 0;
    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, nama_bank) VALUES ('PT. NonPKP Uji', 'Dir', 'Bank Mandiri')")->execute();
        $rekId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan,id_ppk,nomor_kontrak,tanggal_kontrak,nama_pekerjaan,kategori_pengadaan,metode_pemilihan,jenis_kontrak,bentuk_kontrak,cara_pembayaran,jumlah_termin,tgl_mulai,tgl_selesai,waktu_pelaksanaan,nilai_kontrak,dpp,ppn)
             VALUES (?, ?, 'SPK-NONPKP/2095', '2095-05-01', 'Paket Non PKP Uji', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum', 'SPK', 'sekaligus', 1, '2095-05-02', '2095-06-01', 30, 60000000, 60000000, 0)"
        )->execute([$rekId, $ppkId]);
        $konId = (int) $pdo->lastInsertId();
        $doc = PengadaanCanvasBuilder::build('pengadaan_hps', $konId, 0, (new AppSettingModel($pdo))->get(), $pdo);
        $all = implode(' ', array_map('strval', $doc['fields']));
        assertTrue(!str_contains($all, 'PPN 12%'), 'Non-PKP HPS must not render PPN 12%');
        assertTrue(str_contains($all, 'Non-PKP') || str_contains($all, '0%'), 'Non-PKP HPS must mention 0% / Non-PKP');
    } finally {
        if ($konId > 0) {
            foreach (['pengadaan_dokumen','pengadaan_kontrak_item','pengadaan_kontrak_termin'] as $tb) {
                try { $pdo->prepare("DELETE FROM `{$tb}` WHERE id_kontrak = ?")->execute([$konId]); } catch (Throwable) {}
            }
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        if ($rekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$rekId]);
        }
    }
};

$tests['test_pengadaan_delete_document_number_releases_and_logs'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($ppkId > 0, 'Active pejabat required');
    $rekId = 0; $konId = 0; $penId = 0;
    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, nama_bank) VALUES ('PT. Hapus Nomor Uji', 'Dir', 'Bank Mandiri')")->execute();
        $rekId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan,id_ppk,nomor_kontrak,tanggal_kontrak,nama_pekerjaan,kategori_pengadaan,metode_pemilihan,jenis_kontrak,bentuk_kontrak,cara_pembayaran,jumlah_termin,tgl_mulai,tgl_selesai,waktu_pelaksanaan,nilai_kontrak,dpp,ppn)
             VALUES (?, ?, NULL, '2095-05-01', 'Paket Hapus Nomor Uji', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum', 'SPK', 'sekaligus', 1, '2095-05-02', '2095-06-01', 30, 60000000, 54054054, 5945946)"
        )->execute([$rekId, $ppkId]);
        $konId = (int) $pdo->lastInsertId();

        $prov = PengadaanPenomoranService::provisionDocument($konId, 'SPK', null, '2095-05-01', null, $adminId);
        assertTrue(!empty($prov['status']), 'Provision SPK harus berhasil');
        $penId = (int) ($prov['id_penomoran'] ?? 0);
        assertTrue($penId > 0, 'Provision SPK harus membuat penomoran_surat');

        $del = PengadaanPenomoranService::deleteDocumentNumber($konId, 'SPK', $adminId);
        assertTrue(!empty($del['status']), 'deleteDocumentNumber harus berhasil');
        assertSame(true, (bool) ($del['released_penomoran'] ?? false), 'Nomor surat yang tidak dirujuk modul lain dilepas ke belum');

        $dok = (new PengadaanDokumenModel($pdo))->findByKode($konId, 'SPK');
        assertTrue(is_array($dok), 'Baris pengadaan_dokumen tetap ada setelah hapus nomor');
        assertSame(null, $dok['nomor_dokumen'] ?? null, 'nomor_dokumen harus NULL setelah hapus nomor');
        assertSame(null, $dok['id_penomoran'] ?? null, 'id_penomoran harus NULL setelah hapus nomor');
        $kon = $pdo->query("SELECT nomor_kontrak, id_penomoran FROM pengadaan_kontrak WHERE id_kontrak = {$konId}")->fetch(PDO::FETCH_ASSOC);
        assertSame(null, $kon['nomor_kontrak'] ?? null, 'nomor_kontrak harus dikosongkan');
        assertSame(null, $kon['id_penomoran'] ?? null, 'id_penomoran kontrak harus dikosongkan');
        $status = $pdo->query("SELECT status_terpakai FROM penomoran_surat WHERE id_penomoran = {$penId}")->fetchColumn();
        assertSame('belum', $status, 'penomoran_surat harus dikembalikan ke belum');
        $riw = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen_riwayat WHERE id_kontrak = {$konId} AND kode_dokumen = 'SPK' AND peristiwa = 'hapus_nomor'")->fetchColumn();
        assertTrue($riw >= 1, 'Riwayat hapus_nomor harus tercatat');

        // PDF sah mengunci nomor: deleteDocumentNumber harus menolak
        $prov2 = PengadaanPenomoranService::provisionDocument($konId, 'SPK', null, '2095-05-01', null, $adminId);
        assertTrue(!empty($prov2['status']), 'Provision ulang SPK harus berhasil');
        $pdo->prepare("UPDATE pengadaan_dokumen SET file_pdf = 'dummy_test.pdf' WHERE id_kontrak = ? AND kode_dokumen = 'SPK'")->execute([$konId]);
        $blocked = false;
        try {
            PengadaanPenomoranService::deleteDocumentNumber($konId, 'SPK', $adminId);
        } catch (RuntimeException $e) {
            $blocked = str_contains($e->getMessage(), 'PDF sah');
        }
        assertTrue($blocked, 'Hapus nomor harus ditolak bila PDF sah sudah ada');

        $viewSrc = (string) file_get_contents(SARSIP_ROOT . '/views/pengadaan/kontrak_detail.php');
        assertTrue(str_contains($viewSrc, 'pengadaan_dok_delete_nomor') && str_contains($viewSrc, 'Hapus Nomor'), 'Tombol Hapus Nomor harus ada di detail kontrak');
        $routes = (string) file_get_contents(SARSIP_ROOT . '/config/routes.php');
        assertTrue(str_contains($routes, "'pengadaan_dok_delete_nomor'"), 'Route hapus nomor harus terdaftar');
    } finally {
        if ($konId > 0) {
            $ids = $pdo->query("SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND id_penomoran IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
            if ($penId > 0) $ids[] = $penId;
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            foreach (['pengadaan_dokumen_riwayat','pengadaan_dokumen','pengadaan_kontrak_item','pengadaan_kontrak_termin'] as $tb) {
                try { $pdo->prepare("DELETE FROM `{$tb}` WHERE id_kontrak = ?")->execute([$konId]); } catch (Throwable) {}
            }
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
            foreach ($ids as $pid) {
                $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
            }
        }
        if ($rekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$rekId]);
        }
        try { $pdo->exec("DELETE FROM penomoran_sequences WHERE tahun = 2095"); } catch (Throwable) {}
    }
};

$tests['test_pengadaan_bulk_delete_document_numbers_cancelled_contract'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($ppkId > 0, 'Active pejabat required');
    $rekId = 0; $konId = 0; $penIds = [];
    try {
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, nama_bank) VALUES ('PT. Bulk Hapus Uji', 'Dir', 'Bank Mandiri')")->execute();
        $rekId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan,id_ppk,nomor_kontrak,tanggal_kontrak,nama_pekerjaan,kategori_pengadaan,metode_pemilihan,jenis_kontrak,bentuk_kontrak,cara_pembayaran,jumlah_termin,tgl_mulai,tgl_selesai,waktu_pelaksanaan,nilai_kontrak,dpp,ppn)
             VALUES (?, ?, NULL, '2095-05-01', 'Paket Bulk Hapus Uji', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum', 'SPK', 'sekaligus', 1, '2095-05-02', '2095-06-01', 30, 60000000, 54054054, 5945946)"
        )->execute([$rekId, $ppkId]);
        $konId = (int) $pdo->lastInsertId();

        foreach (['SPK', 'SPPBJ'] as $kode) {
            $prov = PengadaanPenomoranService::provisionDocument($konId, $kode, null, '2095-05-01', null, $adminId);
            assertTrue(!empty($prov['status']), "Provision {$kode} harus berhasil: " . (string) ($prov['message'] ?? ''));
            $pid = (int) ($prov['id_penomoran'] ?? 0);
            if ($pid > 0) $penIds[] = $pid;
        }
        $pdo->prepare("UPDATE pengadaan_kontrak SET deleted_at = NOW(), deleted_by = ?, alasan_hapus = 'Uji bulk hapus nomor' WHERE id_kontrak = ?")
            ->execute([$adminId, $konId]);

        $res = PengadaanPenomoranService::bulkDeleteDocumentNumbers($konId, ['SPK', 'SPPBJ'], $adminId);
        assertTrue(!empty($res['status']), 'bulkDeleteDocumentNumbers harus berhasil');
        assertSame(2, (int) ($res['total_deleted'] ?? 0), 'Dua nomor dokumen harus terhapus');
        assertSame([], (array) ($res['skipped'] ?? []), 'Tidak boleh ada dokumen terlewat');

        $dokRows = $pdo->query("SELECT kode_dokumen, nomor_dokumen, id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = {$konId}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($dokRows as $dr) {
            assertSame(null, $dr['nomor_dokumen'] ?? null, $dr['kode_dokumen'] . ' nomor harus NULL');
            assertSame(null, $dr['id_penomoran'] ?? null, $dr['kode_dokumen'] . ' id_penomoran harus NULL');
        }
        foreach ($penIds as $pid) {
            $st = $pdo->query("SELECT status_terpakai FROM penomoran_surat WHERE id_penomoran = {$pid}")->fetchColumn();
            assertSame('belum', $st, "Nomor #{$pid} harus dikembalikan ke belum");
        }
        $riw = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen_riwayat WHERE id_kontrak = {$konId} AND peristiwa = 'hapus_nomor'")->fetchColumn();
        assertSame(2, $riw, 'Dua baris riwayat hapus_nomor harus tercatat');
        $kon = $pdo->query("SELECT nomor_kontrak FROM pengadaan_kontrak WHERE id_kontrak = {$konId}")->fetchColumn();
        assertSame(null, $kon === false ? null : $kon, 'nomor_kontrak pada kontrak yang dihapus nomornya harus kosong');

        $viewSrc = (string) file_get_contents(SARSIP_ROOT . '/views/pengadaan/kontrak_detail.php');
        assertTrue(str_contains($viewSrc, 'formBulkDeleteNomor') && str_contains($viewSrc, 'pg-bulk-nomor-check'), 'Checkbox & form bulk delete nomor harus ada di detail kontrak');
        $routes = (string) file_get_contents(SARSIP_ROOT . '/config/routes.php');
        assertTrue(str_contains($routes, "'pengadaan_dok_bulk_delete_nomor'"), 'Route bulk delete nomor harus terdaftar');
        $js = (string) file_get_contents(SARSIP_ROOT . '/assets/js/pengadaan_detail.js');
        assertTrue(str_contains($js, 'pg-bulk-nomor-check'), 'JS seleksi bulk nomor harus ada');
    } finally {
        if ($konId > 0) {
            foreach (['pengadaan_dokumen_riwayat','pengadaan_dokumen','pengadaan_kontrak_item','pengadaan_kontrak_termin'] as $tb) {
                try { $pdo->prepare("DELETE FROM `{$tb}` WHERE id_kontrak = ?")->execute([$konId]); } catch (Throwable) {}
            }
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
            foreach (array_unique($penIds) as $pid) {
                $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
            }
        }
        if ($rekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$rekId]);
        }
        try { $pdo->exec("DELETE FROM penomoran_sequences WHERE tahun = 2095"); } catch (Throwable) {}
    }
};

$tests['test_penomoran_pengadaan_bulk_delete_checkboxes_and_cancelled'] = static function (): void {
    $pdo = Database::pdo();
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' ORDER BY id_user ASC LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE is_active = 'yes' ORDER BY id_pejabat ASC LIMIT 1")->fetchColumn() ?: 0);
    assertTrue($ppkId > 0, 'Active pejabat required');
    $penModel = new PenomoranModel($pdo);
    $rekId = 0; $konId = 0; $unusedPenId = 0; $penIds = [];
    try {
        // 1) Nomor belum dipakai dapat dihapus massal
        $pdo->prepare(
            "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat, created_by)
             VALUES ('SPK-001/PL.04.03/VI/SARKDI-2094', '2094-06-01', 'Uji bulk nomor belum', '', 'SPK', 'PL.04.03', 1, 'belum', NULL, ?)"
        )->execute([$adminId]);
        $unusedPenId = (int) $pdo->lastInsertId();
        $res1 = $penModel->bulkDeleteEligible([$unusedPenId], 'pengadaan', $adminId, true);
        assertSame(1, count($res1['deleted'] ?? []), 'Nomor belum terpakai harus terhapus bulk');
        assertSame(0, (int) $pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE id_penomoran = {$unusedPenId}")->fetchColumn(), 'Nomor belum harus hilang dari penomoran_surat');
        $unusedPenId = 0;

        // 2) Nomor milik kontrak dibatalkan dapat dibersihkan massal oleh Administrator
        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, nama_bank) VALUES ('PT. Bulk Penomoran Batal', 'Dir', 'Bank Mandiri')")->execute();
        $rekId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO pengadaan_kontrak (id_rekanan,id_ppk,nomor_kontrak,tanggal_kontrak,nama_pekerjaan,kategori_pengadaan,metode_pemilihan,jenis_kontrak,bentuk_kontrak,cara_pembayaran,jumlah_termin,tgl_mulai,tgl_selesai,waktu_pelaksanaan,nilai_kontrak,dpp,ppn)
             VALUES (?, ?, NULL, '2095-05-01', 'Paket Bulk Penomoran Batal', 'jasa_lainnya', 'pengadaan_langsung', 'Lumsum', 'SPK', 'sekaligus', 1, '2095-05-02', '2095-06-01', 30, 60000000, 54054054, 5945946)"
        )->execute([$rekId, $ppkId]);
        $konId = (int) $pdo->lastInsertId();
        foreach (['SPK', 'SPPBJ'] as $kode) {
            $prov = PengadaanPenomoranService::provisionDocument($konId, $kode, null, '2095-05-01', null, $adminId);
            assertTrue(!empty($prov['status']), "Provision {$kode} harus berhasil");
            $pid = (int) ($prov['id_penomoran'] ?? 0);
            assertTrue($pid > 0, "Penomoran {$kode} harus dibuat");
            $penIds[] = $pid;
        }
        $pdo->prepare("UPDATE pengadaan_kontrak SET deleted_at = NOW(), deleted_by = ?, alasan_hapus = 'Uji bulk penomoran' WHERE id_kontrak = ?")
            ->execute([$adminId, $konId]);

        $res2 = $penModel->bulkDeleteEligible($penIds, 'pengadaan', $adminId, true);
        assertSame(2, count($res2['deleted'] ?? []), 'Dua nomor kontrak dibatalkan harus terhapus bulk');
        assertSame([], (array) ($res2['skipped'] ?? []), 'Tidak boleh ada skip untuk kontrak dibatalkan');
        foreach ($penIds as $pid) {
            assertSame(0, (int) $pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE id_penomoran = {$pid}")->fetchColumn(), 'Nomor kontrak dibatalkan harus terhapus');
        }
        $dokCount = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen WHERE id_kontrak = {$konId} AND (nomor_dokumen IS NOT NULL OR id_penomoran IS NOT NULL)")->fetchColumn();
        assertSame(0, $dokCount, 'Nomor dokumen kontrak dibatalkan harus dibersihkan');
        $riw = (int) $pdo->query("SELECT COUNT(*) FROM pengadaan_dokumen_riwayat WHERE id_kontrak = {$konId} AND peristiwa = 'hapus_nomor'")->fetchColumn();
        assertSame(2, $riw, 'Riwayat hapus_nomor kontrak dibatalkan harus tercatat');
        $penIds = [];

        $viewSrc = (string) file_get_contents(SARSIP_ROOT . '/views/arsip/penomoran.php');
        assertTrue(str_contains($viewSrc, 'dt-row-check') && str_contains($viewSrc, 'btnBulkDeletePenomoran'), 'Checkbox & tombol bulk delete harus ada di halaman penomoran');
        $routes = (string) file_get_contents(SARSIP_ROOT . '/config/routes.php');
        assertTrue(str_contains($routes, "'penomoran_bulk_delete'"), 'Route penomoran_bulk_delete harus terdaftar');
    } finally {
        if ($unusedPenId > 0) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$unusedPenId]);
        }
        foreach ($penIds as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($konId > 0) {
            foreach (['pengadaan_dokumen_riwayat','pengadaan_dokumen','pengadaan_kontrak_item','pengadaan_kontrak_termin'] as $tb) {
                try { $pdo->prepare("DELETE FROM `{$tb}` WHERE id_kontrak = ?")->execute([$konId]); } catch (Throwable) {}
            }
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        if ($rekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$rekId]);
        }
        try { $pdo->exec("DELETE FROM penomoran_sequences WHERE tahun IN (2094,2095)"); } catch (Throwable) {}
    }
};

$tests['test_pengadaan_mak_relation_filter_api_and_token'] = static function (): void {
    $pdo = Database::pdo();
    $model = new PengadaanKontrakModel($pdo);
    $makModel = new MasterMakModel($pdo);
    $adminId = (int) ($pdo->query("SELECT id_user FROM users WHERE role = 'administrator' LIMIT 1")->fetchColumn() ?: 1);
    $ppkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat LIMIT 1")->fetchColumn() ?: 0);
    $rekId = 0;
    $konId = 0;
    $penIds = [];

    try {
        // Ambil 1 akun non-5241 & 1 akun 5241 dari DB TA 2026
        $nonMak = $pdo->query("SELECT id_mak, kode_akun, kode_mak FROM master_akun_mak WHERE is_active = 1 AND kode_mak NOT LIKE '5241%' AND kode_mak NOT LIKE '51%' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $perjMak = $pdo->query("SELECT id_mak, kode_akun, kode_mak FROM master_akun_mak WHERE is_active = 1 AND kode_mak LIKE '5241%' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        assertTrue(is_array($nonMak) && is_array($perjMak), 'DB harus memiliki MAK non-5241 dan MAK 5241');

        // searchForPengadaan hanya mengembalikan MAK non-5241 & non-51
        $search = $makModel->searchForPengadaan('', 2026, 1, 50);
        assertSame(50, (int) $search['total'], 'Total MAK non-Perjadin TA 2026 harus 50');
        foreach ($search['items'] as $it) {
            assertTrue(!str_starts_with((string) $it['kode_mak'], '5241') && !str_starts_with((string) $it['kode_mak'], '51'), 'API MAK pengadaan tidak boleh mengandung 5241 atau 51');
        }

        $pdo->prepare("INSERT INTO pengadaan_rekanan (nama_perusahaan, nama_direktur, nama_bank) VALUES ('PT. Uji Relasi MAK', 'Dir', 'Bank Mandiri')")->execute();
        $rekId = (int) $pdo->lastInsertId();

        // Tolak kontrak dengan MAK 5241
        $rejected5241 = false;
        try {
            $model->create([
                'id_rekanan' => $rekId,
                'id_ppk' => $ppkId,
                'tanggal_kontrak' => '2095-03-01',
                'nama_pekerjaan' => 'Paket Ditolak 5241',
                'kategori_pengadaan' => 'barang',
                'metode_pemilihan' => 'pengadaan_langsung',
                'jenis_kontrak' => 'Lumsum',
                'bentuk_kontrak' => 'SPK',
                'id_mak' => (int) $perjMak['id_mak'],
                'cara_pembayaran' => 'sekaligus',
                'tgl_mulai' => '2095-03-02',
                'tgl_selesai' => '2095-03-10',
                'items' => [['nama_item' => 'Item', 'volume' => 1, 'satuan' => 'Unit', 'harga_satuan' => 60000000]],
            ], $adminId);
        } catch (InvalidArgumentException) {
            $rejected5241 = true;
        }
        assertTrue($rejected5241, 'Kontrak pengadaan harus menolak MAK 5241');

        // Simpan kontrak dengan id_mak non-5241
        $konId = $model->create([
            'id_rekanan' => $rekId,
            'id_ppk' => $ppkId,
            'tanggal_kontrak' => '2095-03-01',
            'nama_pekerjaan' => 'Paket Valid Non-5241',
            'kategori_pengadaan' => 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => 'SPK',
            'id_mak' => (int) $nonMak['id_mak'],
            'cara_pembayaran' => 'sekaligus',
            'tgl_mulai' => '2095-03-02',
            'tgl_selesai' => '2095-03-10',
            'items' => [['nama_item' => 'Item', 'volume' => 1, 'satuan' => 'Unit', 'harga_satuan' => 60000000]],
        ], $adminId);
        $det = $model->findDetail($konId);
        assertTrue(is_array($det), 'Kontrak harus bisa dimuat');
        if (!empty($det['id_penomoran'])) {
            $penIds[] = (int) $det['id_penomoran'];
        }
        assertSame((int) $nonMak['id_mak'], (int) $det['id_mak'], 'id_mak harus tersimpan');
        assertSame((string) $nonMak['kode_akun'], (string) $det['kode_akun'], 'kode_akun otomatis terisi dari Master MAK');
        assertSame((string) $nonMak['kode_mak'], (string) $det['mak_kode_mak'], 'findDetail join mak_kode_mak');

        // Verifikasi token kode_mak tersedia pada PengadaanTemplateController::tokenGroups()
        $groups = PengadaanTemplateController::tokenGroups();
        assertTrue(in_array('kode_mak', $groups['Instansi & Pejabat'] ?? [], true), 'Token kode_mak harus tersedia di daftar variabel template');

        // Verifikasi route API pengadaan_mak_search terdaftar
        $routes = (string) file_get_contents(SARSIP_ROOT . '/config/routes.php');
        assertTrue(str_contains($routes, "'pengadaan_mak_search'"), 'Route API pengadaan_mak_search harus terdaftar');
    } finally {
        if ($konId > 0) {
            foreach (['pengadaan_dokumen_riwayat','pengadaan_dokumen','pengadaan_kontrak_item','pengadaan_kontrak_termin'] as $tb) {
                try { $pdo->prepare("DELETE FROM `{$tb}` WHERE id_kontrak = ?")->execute([$konId]); } catch (Throwable) {}
            }
            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$konId]);
        }
        foreach ($penIds as $pid) {
            $pdo->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?')->execute([$pid]);
        }
        if ($rekId > 0) {
            $pdo->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?')->execute([$rekId]);
        }
        try { $pdo->exec('DELETE FROM penomoran_sequences WHERE tahun = 2095'); } catch (Throwable) {}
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

// K4-L01: bersihkan sequence tahun uji agar run berikutnya deterministik.
try {
    Database::pdo()->exec('DELETE FROM penomoran_sequences WHERE tahun IN (2095, 2098, 2099)');
} catch (Throwable) {
}

echo "\nTotal: " . count($tests) . " tests, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
