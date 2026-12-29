<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
    if (is_file($root . '/vendor/autoload.php')) {
        require_once $root . '/vendor/autoload.php';
    }
    if (!class_exists('PdfPageCounter') && is_file($root . '/services/PdfPageCounter.php')) {
        require_once $root . '/services/PdfPageCounter.php';
    }

    $hasColumn = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $addColumnIfMissing = static function (string $table, string $column, string $definition) use ($pdo, $hasColumn): void {
        if (!$hasColumn($table, $column)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    };

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $addIndexIfMissing = static function (string $table, string $indexName, string $columnSql) use ($pdo, $hasIndex): void {
        if (!$hasIndex($table, $indexName)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnSql})");
        }
    };

    $hasConstraint = static function (string $table, string $constraintName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );
        $stmt->execute([$table, $constraintName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $addFkIfMissing = static function (
        string $table,
        string $constraintName,
        string $sqlBody
    ) use ($pdo, $hasConstraint): void {
        if (!$hasConstraint($table, $constraintName)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraintName}` {$sqlBody}");
        }
    };

    // 1. master_jra (Section 5.1)
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `master_jra` (
    `id_jra` INT NOT NULL AUTO_INCREMENT,
    `kode_seri` VARCHAR(40) NOT NULL,
    `jenis_jra` ENUM('fasilitatif','substantif') NOT NULL,
    `grup_primer` VARCHAR(20) NOT NULL,
    `kode_klasifikasi` VARCHAR(50) NULL,
    `urutan_pedoman` INT NOT NULL DEFAULT 0,
    `nama_seri` VARCHAR(255) NOT NULL,
    `sub_seri` VARCHAR(255) NULL,
    `kata_kunci_kategori` VARCHAR(100) NULL,
    `retensi_aktif_tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `retensi_aktif_pemicu` ENUM(
        'sejak_diciptakan',
        'setelah_ta_berakhir',
        'setelah_tidak_berlaku',
        'selama_berlaku',
        'setelah_selesai_tindak_lanjut',
        'setelah_diperbarui',
        'setelah_sk_ditetapkan',
        'setelah_berhenti_pensiun',
        'setelah_sertifikat'
    ) NOT NULL DEFAULT 'sejak_diciptakan',
    `retensi_aktif_teks` VARCHAR(200) NOT NULL,
    `retensi_inaktif_tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `retensi_inaktif_teks` VARCHAR(120) NOT NULL,
    `nasib_akhir` ENUM('musnah','permanen','dinilai_kembali','berkas_perseorangan') NOT NULL DEFAULT 'musnah',
    `skkaad_default` ENUM('Biasa','Terbatas','Rahasia','Sangat Rahasia') NOT NULL DEFAULT 'Biasa',
    `keterangan_jra` TEXT NULL,
    `is_default_for_kode` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_jra`),
    UNIQUE KEY `uq_jra_kode_seri` (`kode_seri`),
    KEY `idx_jra_klas` (`kode_klasifikasi`, `is_default_for_kode`),
    KEY `idx_jra_grup` (`jenis_jra`, `grup_primer`, `urutan_pedoman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 2. arsip_pemindahan (Section 5.2) — created before arsip_berkas for clean FK
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `arsip_pemindahan` (
    `id_pemindahan` INT NOT NULL AUTO_INCREMENT,
    `nomor_ba` VARCHAR(120) NOT NULL,
    `tgl_pemindahan` DATE NOT NULL,
    `tahun_pelaporan` SMALLINT UNSIGNED NOT NULL,
    `pihak_pertama_pegawai_id` INT NULL,
    `pihak_pertama_nama` VARCHAR(150) NOT NULL,
    `pihak_pertama_nip` VARCHAR(50) NULL,
    `pihak_pertama_pangkat` VARCHAR(100) NULL,
    `pihak_pertama_jabatan` VARCHAR(150) NOT NULL,
    `pihak_kedua_pegawai_id` INT NULL,
    `pihak_kedua_nama` VARCHAR(150) NOT NULL,
    `pihak_kedua_nip` VARCHAR(50) NULL,
    `pihak_kedua_pangkat` VARCHAR(100) NULL,
    `pihak_kedua_jabatan` VARCHAR(150) NOT NULL,
    `mengetahui_pegawai_id` INT NULL,
    `mengetahui_nama` VARCHAR(150) NULL,
    `mengetahui_nip` VARCHAR(50) NULL,
    `mengetahui_pangkat` VARCHAR(100) NULL,
    `mengetahui_jabatan` VARCHAR(150) NULL,
    `lokasi_tujuan` VARCHAR(150) NOT NULL DEFAULT 'Unit Kearsipan Kantor Pencarian dan Pertolongan Kelas A Kendari',
    `keterangan` TEXT NULL,
    `status` ENUM('draft','disahkan') NOT NULL DEFAULT 'draft',
    `created_by` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pemindahan`),
    KEY `idx_pemindahan_tahun_status` (`tahun_pelaporan`, `status`),
    CONSTRAINT `fk_pemindahan_pihak1` FOREIGN KEY (`pihak_pertama_pegawai_id`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE SET NULL,
    CONSTRAINT `fk_pemindahan_pihak2` FOREIGN KEY (`pihak_kedua_pegawai_id`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE SET NULL,
    CONSTRAINT `fk_pemindahan_mengetahui` FOREIGN KEY (`mengetahui_pegawai_id`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 3. arsip_berkas (Section 5.3)
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `arsip_berkas` (
    `id_berkas` INT NOT NULL AUTO_INCREMENT,
    `tahun_berkas` SMALLINT UNSIGNED NOT NULL,
    `grup_primer` VARCHAR(20) NOT NULL,
    `no_berkas` INT UNSIGNED NOT NULL,
    `kode_klasifikasi` VARCHAR(50) NOT NULL,
    `id_jra` INT NULL,
    `judul_berkas` VARCHAR(255) NOT NULL,
    `kurun_waktu_awal` SMALLINT UNSIGNED NOT NULL,
    `kurun_waktu_akhir` SMALLINT UNSIGNED NOT NULL,
    `skkaad` ENUM('Biasa','Terbatas','Rahasia','Sangat Rahasia') NOT NULL DEFAULT 'Biasa',
    `is_vital` TINYINT(1) NOT NULL DEFAULT 0,
    `is_terjaga` TINYINT(1) NOT NULL DEFAULT 0,
    `lokasi_simpan` VARCHAR(150) NULL,
    `status_berkas` ENUM('terbuka','tertutup') NOT NULL DEFAULT 'terbuka',
    `tgl_mulai_berkas` DATE NOT NULL,
    `tgl_tutup_berkas` DATE NULL,
    `retensi_aktif_tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `retensi_inaktif_tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `retensi_aktif_pemicu` VARCHAR(40) NOT NULL DEFAULT 'sejak_diciptakan',
    `tgl_akhir_aktif` DATE NULL,
    `tgl_akhir_inaktif` DATE NULL,
    `nasib_akhir` ENUM('musnah','permanen','dinilai_kembali','berkas_perseorangan') NOT NULL DEFAULT 'musnah',
    `status_penyusutan` ENUM('aktif','inaktif','usul_pindah','dipindahkan','usul_musnah','musnah','permanen') NOT NULL DEFAULT 'aktif',
    `id_pemindahan` INT NULL,
    `catatan` TEXT NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_berkas`),
    UNIQUE KEY `uq_berkas_tahun_grup_no` (`tahun_berkas`, `grup_primer`, `no_berkas`),
    KEY `idx_berkas_tahun_status` (`tahun_berkas`, `status_penyusutan`),
    KEY `idx_berkas_klas` (`kode_klasifikasi`),
    KEY `idx_berkas_akhir_aktif` (`status_penyusutan`, `tgl_akhir_aktif`),
    KEY `idx_berkas_vital` (`is_vital`, `status_penyusutan`),
    CONSTRAINT `fk_berkas_jra` FOREIGN KEY (`id_jra`) REFERENCES `master_jra` (`id_jra`) ON DELETE SET NULL,
    CONSTRAINT `fk_berkas_pemindahan` FOREIGN KEY (`id_pemindahan`) REFERENCES `arsip_pemindahan` (`id_pemindahan`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 4. arsip_pemindahan_detail (Section 5.4)
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `arsip_pemindahan_detail` (
    `id_detail` INT NOT NULL AUTO_INCREMENT,
    `id_pemindahan` INT NOT NULL,
    `id_berkas` INT NOT NULL,
    `no_urut_pindah` INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_detail`),
    UNIQUE KEY `uq_pemindahan_berkas` (`id_pemindahan`, `id_berkas`),
    CONSTRAINT `fk_pemindahan_detail_ba` FOREIGN KEY (`id_pemindahan`) REFERENCES `arsip_pemindahan` (`id_pemindahan`) ON DELETE CASCADE,
    CONSTRAINT `fk_pemindahan_detail_berkas` FOREIGN KEY (`id_berkas`) REFERENCES `arsip_berkas` (`id_berkas`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 5. Extend documents (Section 5.5)
    $addColumnIfMissing('documents', 'id_berkas', 'INT NULL');
    $addColumnIfMissing('documents', 'no_item_arsip', 'INT UNSIGNED NOT NULL DEFAULT 1');
    $addColumnIfMissing('documents', 'uraian_informasi', 'TEXT NULL');
    $addColumnIfMissing('documents', 'jumlah_lembar', 'INT UNSIGNED NOT NULL DEFAULT 1');
    $addColumnIfMissing('documents', 'media_arsip', "VARCHAR(40) NOT NULL DEFAULT 'Tekstual'");
    $addColumnIfMissing('documents', 'skkaad', "ENUM('Biasa','Terbatas','Rahasia','Sangat Rahasia') NOT NULL DEFAULT 'Biasa'");
    $addColumnIfMissing('documents', 'is_vital', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumnIfMissing('documents', 'id_jra', 'INT NULL');
    $addColumnIfMissing('documents', 'tgl_retensi_inaktif', 'DATE NULL');
    $addColumnIfMissing('documents', 'nasib_akhir', "ENUM('musnah','permanen','dinilai_kembali','berkas_perseorangan') NULL");

    $addIndexIfMissing('documents', 'idx_doc_berkas_item', '`id_berkas`, `no_item_arsip`');
    $addIndexIfMissing('documents', 'idx_doc_skkaad', '`skkaad`');
    $addIndexIfMissing('documents', 'idx_doc_vital', '`is_vital`');
    $addFkIfMissing('documents', 'fk_documents_berkas', 'FOREIGN KEY (`id_berkas`) REFERENCES `arsip_berkas` (`id_berkas`) ON DELETE SET NULL');
    $addFkIfMissing('documents', 'fk_documents_jra', 'FOREIGN KEY (`id_jra`) REFERENCES `master_jra` (`id_jra`) ON DELETE SET NULL');

    // 6. arsip_layanan (Section 5.6)
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `arsip_layanan` (
    `id_layanan` INT NOT NULL AUTO_INCREMENT,
    `id_berkas` INT NULL,
    `id_doc` INT NULL,
    `jenis_layanan` ENUM('peminjaman_fisik','fotokopi_salinan','akses_digital') NOT NULL DEFAULT 'peminjaman_fisik',
    `id_pegawai` INT NULL,
    `id_user_akses` INT NULL,
    `nama_peminjam` VARCHAR(150) NOT NULL,
    `unit_peminjam` VARCHAR(150) NULL,
    `keperluan` VARCHAR(255) NOT NULL,
    `tgl_pinjam` DATE NOT NULL,
    `tgl_jatuh_tempo` DATE NULL,
    `tgl_kembali` DATE NULL,
    `status_layanan` ENUM('dipinjam','dikembalikan','selesai') NOT NULL DEFAULT 'dipinjam',
    `catatan` VARCHAR(255) NULL,
    `dicatat_oleh` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_layanan`),
    KEY `idx_layanan_tgl_jenis` (`tgl_pinjam`, `jenis_layanan`),
    KEY `idx_layanan_status` (`status_layanan`),
    KEY `idx_layanan_dedup` (`jenis_layanan`, `id_user_akses`, `id_doc`, `tgl_pinjam`),
    CONSTRAINT `fk_layanan_berkas` FOREIGN KEY (`id_berkas`) REFERENCES `arsip_berkas` (`id_berkas`) ON DELETE SET NULL,
    CONSTRAINT `fk_layanan_doc` FOREIGN KEY (`id_doc`) REFERENCES `documents` (`id_doc`) ON DELETE SET NULL,
    CONSTRAINT `fk_layanan_pegawai` FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 7. Extend app_settings without any hardcoded personal employee IDs, names, or phone numbers (Section 5.7)
    $addColumnIfMissing('app_settings', 'arsip_pencipta', "VARCHAR(200) DEFAULT 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari'");
    $addColumnIfMissing('app_settings', 'arsip_substansi', "VARCHAR(120) DEFAULT 'Administrasi'");
    $addColumnIfMissing('app_settings', 'arsip_ttd_menyetujui_pegawai_id', 'INT NULL');
    $addColumnIfMissing('app_settings', 'arsip_ttd_petugas_pegawai_id', 'INT NULL');
    $addColumnIfMissing('app_settings', 'arsip_ttd_petugas_jabatan', "VARCHAR(120) DEFAULT 'Pengelola Arsip'");
    $addColumnIfMissing('app_settings', 'arsip_ttd_mengetahui_pegawai_id', 'INT NULL');
    $addColumnIfMissing('app_settings', 'aski_jumlah_arsiparis', 'SMALLINT UNSIGNED NOT NULL DEFAULT 0');
    $addColumnIfMissing('app_settings', 'aski_jumlah_pengelola', 'SMALLINT UNSIGNED NOT NULL DEFAULT 0');
    $addColumnIfMissing('app_settings', 'aski_narahubung_nama', 'VARCHAR(150) NULL');
    $addColumnIfMissing('app_settings', 'aski_narahubung_hp', 'VARCHAR(40) NULL');
    $addColumnIfMissing('app_settings', 'aski_arsip_vital_ket', 'TEXT NULL');
    $addColumnIfMissing('app_settings', 'aski_arsip_terjaga_ket', 'TEXT NULL');
    $addColumnIfMissing('app_settings', 'aski_naskah_khas_ket', 'TEXT NULL');

    // 8. Extend keuangan_dokumen_acuan.modul ENUM to include 'master_jra' (Section 5.8)
    $enumStmt = $pdo->prepare(
        "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'keuangan_dokumen_acuan' AND COLUMN_NAME = 'modul'
         LIMIT 1"
    );
    $enumStmt->execute();
    $colType = strtolower((string) ($enumStmt->fetchColumn() ?: ''));
    if ($colType !== '' && !str_contains($colType, "'master_jra'")) {
        $pdo->exec(
            "ALTER TABLE `keuangan_dokumen_acuan`
             MODIFY COLUMN `modul` ENUM('master_sbu','master_mak','master_jra') NOT NULL"
        );
    }

    // 9. Backfill existing documents with id_berkas IS NULL into arsip_berkas (Section 5.9)
    $unitKerja = (string) ($pdo->query('SELECT nama_unit_kerja FROM app_settings ORDER BY id ASC LIMIT 1')->fetchColumn() ?: '');
    $unitKerja = trim($unitKerja) !== '' ? trim($unitKerja) : 'Kantor Pencarian dan Pertolongan Kelas A Kendari';

    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $formatTglIndo = static function (string $ymd) use ($bulanIndo): string {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m) !== 1) {
            return $ymd !== '' ? $ymd : '-';
        }
        $bln = $bulanIndo[(int) $m[2]] ?? $m[2];
        return ((int) $m[3]) . ' ' . $bln . ' ' . $m[1];
    };

    $uploadsDir = defined('UPLOADS_DIR') ? UPLOADS_DIR : ($root . '/uploads');
    $docsStmt = $pdo->query(
        'SELECT id_doc, id_user, judul, asal_surat, tujuan_surat, nomor_surat, tgl_surat,
                kategori, kode_klasifikasi, file_path, created_at, tgl_retensi, status_retensi
         FROM documents
         WHERE id_berkas IS NULL
         ORDER BY COALESCE(tgl_surat, DATE(created_at)) ASC, id_doc ASC'
    );
    $orphanDocs = $docsStmt ? $docsStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    if ($orphanDocs !== []) {
        $nextNoStmt = $pdo->prepare(
            'SELECT COALESCE(MAX(no_berkas), 0) + 1 FROM arsip_berkas WHERE tahun_berkas = ? AND grup_primer = ?'
        );
        $insBerkas = $pdo->prepare(
            'INSERT INTO arsip_berkas (
                tahun_berkas, grup_primer, no_berkas, kode_klasifikasi, id_jra,
                judul_berkas, kurun_waktu_awal, kurun_waktu_akhir,
                skkaad, is_vital, is_terjaga, status_berkas,
                tgl_mulai_berkas, tgl_tutup_berkas,
                retensi_aktif_tahun, retensi_inaktif_tahun, retensi_aktif_pemicu,
                tgl_akhir_aktif, tgl_akhir_inaktif, nasib_akhir, status_penyusutan, created_by
            ) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, 0, 0, ?, ?, NULL, 1, 1, ?, ?, NULL, ?, ?, ?)'
        );
        $updDoc = $pdo->prepare(
            'UPDATE documents
             SET id_berkas = ?, no_item_arsip = 1, uraian_informasi = ?, jumlah_lembar = ?, media_arsip = ?, skkaad = ?
             WHERE id_doc = ?'
        );

        $pdo->beginTransaction();
        try {
            foreach ($orphanDocs as $doc) {
                $idDoc = (int) $doc['id_doc'];
                $rawTgl = trim((string) ($doc['tgl_surat'] ?? ''));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTgl) !== 1) {
                    $rawCreated = substr(trim((string) ($doc['created_at'] ?? '')), 0, 10);
                    $rawTgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawCreated) === 1
                        ? $rawCreated
                        : (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d');
                }
                $tahun = (int) substr($rawTgl, 0, 4);
                if ($tahun < 1900 || $tahun > 2155) {
                    $tahun = (int) date('Y');
                }

                $kodeKlas = strtoupper(trim((string) ($doc['kode_klasifikasi'] ?? '')));
                if ($kodeKlas === '' || $kodeKlas === '-') {
                    $grupPrimer = 'LAIN';
                    $kodeKlas = $kodeKlas !== '' ? $kodeKlas : '-';
                } else {
                    $parts = explode('.', $kodeKlas);
                    $grupPrimer = $parts[0] !== '' ? substr($parts[0], 0, 20) : 'LAIN';
                }

                $nextNoStmt->execute([$tahun, $grupPrimer]);
                $noBerkas = (int) $nextNoStmt->fetchColumn();

                $judul = trim((string) ($doc['judul'] ?? ''));
                $nomor = trim((string) ($doc['nomor_surat'] ?? ''));
                $asal = trim((string) ($doc['asal_surat'] ?? ''));
                $tujuan = trim((string) ($doc['tujuan_surat'] ?? ''));
                $kategori = trim((string) ($doc['kategori'] ?? 'Naskah Dinas'));
                $tglIndo = $formatTglIndo($rawTgl);

                if (strcasecmp($kategori, 'Surat Masuk') === 0) {
                    $uraian = sprintf(
                        'Surat Masuk dari %s kepada %s Nomor: %s Tanggal %s hal %s',
                        $asal !== '' ? $asal : '-',
                        $tujuan !== '' ? $tujuan : ('Kepala ' . $unitKerja),
                        $nomor !== '' ? $nomor : '-',
                        $tglIndo,
                        $judul !== '' ? $judul : '-'
                    );
                } elseif (strcasecmp($kategori, 'Surat Perintah') === 0) {
                    $uraian = sprintf(
                        'Surat Perintah %s kepada %s Nomor: %s Tanggal %s hal %s',
                        $asal !== '' ? $asal : ('Kepala ' . $unitKerja),
                        $tujuan !== '' ? $tujuan : '-',
                        $nomor !== '' ? $nomor : '-',
                        $tglIndo,
                        $judul !== '' ? $judul : '-'
                    );
                } else {
                    $uraian = sprintf(
                        '%s dari %s kepada %s Nomor: %s Tanggal %s hal %s',
                        $kategori !== '' ? $kategori : 'Naskah Dinas',
                        $asal !== '' ? $asal : ('Kepala ' . $unitKerja),
                        $tujuan !== '' ? $tujuan : '-',
                        $nomor !== '' ? $nomor : '-',
                        $tglIndo,
                        $judul !== '' ? $judul : '-'
                    );
                }

                $jumlahLembar = 1;
                $fileName = trim((string) ($doc['file_path'] ?? ''));
                if ($fileName !== '' && basename($fileName) === $fileName && !str_contains($fileName, '..')) {
                    $absPdf = $uploadsDir . '/doc_asli/' . $fileName;
                    if (is_file($absPdf) && class_exists('PdfPageCounter')) {
                        $jumlahLembar = PdfPageCounter::countPages($absPdf);
                    }
                }

                $judulBerkas = $judul !== '' ? $judul : ($nomor !== '' ? $nomor : ('Berkas Arsip #' . $idDoc));
                $judulBerkas = mb_substr($judulBerkas, 0, 255, 'UTF-8');
                $statusRetensi = strtolower(trim((string) ($doc['status_retensi'] ?? 'aktif'))) === 'inaktif' ? 'inaktif' : 'aktif';
                $tglRetensi = trim((string) ($doc['tgl_retensi'] ?? ''));
                $tglAkhirAktif = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRetensi) === 1 ? $tglRetensi : null;
                $createdBy = ($doc['id_user'] !== null && (int) $doc['id_user'] > 0) ? (int) $doc['id_user'] : null;

                $insBerkas->execute([
                    $tahun,
                    $grupPrimer,
                    $noBerkas,
                    $kodeKlas,
                    $judulBerkas,
                    $tahun,
                    $tahun,
                    'Biasa',
                    'terbuka',
                    $rawTgl,
                    'sejak_diciptakan',
                    $tglAkhirAktif,
                    'musnah',
                    $statusRetensi,
                    $createdBy,
                ]);
                $idBerkas = (int) $pdo->lastInsertId();

                $updDoc->execute([$idBerkas, $uraian, max(1, $jumlahLembar), 'Tekstual', 'Biasa', $idDoc]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
};
