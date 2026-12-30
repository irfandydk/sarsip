<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    // 1. Idempotently extend users.role ENUM with 'pengadaan'
    $colStmt = $pdo->query(
        "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'
         LIMIT 1"
    );
    $currentType = strtolower((string) ($colStmt ? $colStmt->fetchColumn() : ''));
    $targetType = "enum('administrator','admin','kepegawaian','keuangan','pengadaan')";
    if ($currentType !== $targetType) {
        $pdo->exec(<<<'SQL'
ALTER TABLE `users`
    MODIFY COLUMN `role` ENUM('administrator','admin','kepegawaian','keuangan','pengadaan')
    NOT NULL DEFAULT 'admin'
SQL);
    }

    // 2. pengadaan_rekanan
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_rekanan` (
    `id_rekanan` INT NOT NULL AUTO_INCREMENT,
    `nama_perusahaan` VARCHAR(200) NOT NULL,
    `nama_direktur` VARCHAR(150) NOT NULL,
    `npwp` VARCHAR(50) NULL,
    `alamat` TEXT NULL,
    `email` VARCHAR(100) NULL,
    `no_hp` VARCHAR(30) NULL,
    `nama_bank` VARCHAR(80) NULL,
    `no_rekening` VARCHAR(60) NULL,
    `atas_nama_rekening` VARCHAR(150) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_rekanan`),
    INDEX `idx_rek_nama` (`nama_perusahaan`),
    INDEX `idx_rek_npwp` (`npwp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 3. pengadaan_rekanan_dokumen
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_rekanan_dokumen` (
    `id_arsip_rek` INT NOT NULL AUTO_INCREMENT,
    `id_rekanan` INT NOT NULL,
    `jenis_dokumen` VARCHAR(100) NOT NULL,
    `nomor_dokumen` VARCHAR(100) NULL,
    `tanggal_dokumen` DATE NULL,
    `file_path` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_arsip_rek`),
    INDEX `idx_rek_dok_rekanan` (`id_rekanan`),
    CONSTRAINT `fk_prd_rekanan`
        FOREIGN KEY (`id_rekanan`) REFERENCES `pengadaan_rekanan` (`id_rekanan`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 4. pengadaan_kontrak
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_kontrak` (
    `id_kontrak` INT NOT NULL AUTO_INCREMENT,
    `id_rekanan` INT NOT NULL,
    `id_ppk` INT NOT NULL,
    `id_penomoran` INT NULL,
    `nomor_kontrak` VARCHAR(100) NULL,
    `tanggal_kontrak` DATE NULL,
    `nama_pekerjaan` TEXT NOT NULL,
    `kategori_pengadaan` ENUM('barang','konstruksi','konsultansi','jasa_lainnya') NOT NULL DEFAULT 'jasa_lainnya',
    `metode_pemilihan` ENUM('pengadaan_langsung','penunjukan_langsung','tender_cepat','tender','seleksi','e_purchasing') NOT NULL DEFAULT 'pengadaan_langsung',
    `jenis_kontrak` VARCHAR(60) NOT NULL DEFAULT 'Lumsum',
    `bentuk_kontrak` ENUM('KWT','SPK','PERJ','SP') NOT NULL DEFAULT 'SPK',
    `kode_akun` VARCHAR(50) NULL,
    `cara_pembayaran` ENUM('sekaligus','termin') NOT NULL DEFAULT 'sekaligus',
    `jumlah_termin` INT NOT NULL DEFAULT 1,
    `tgl_mulai` DATE NULL,
    `tgl_selesai` DATE NULL,
    `waktu_pelaksanaan` INT NOT NULL DEFAULT 0,
    `masa_pemeliharaan` INT NULL,
    `nilai_kontrak` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `dpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `ppn` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `deleted_by` INT NULL,
    `deleted_at` DATETIME NULL,
    `alasan_hapus` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_kontrak`),
    INDEX `idx_pk_tgl` (`tanggal_kontrak`),
    INDEX `idx_pk_nomor` (`nomor_kontrak`),
    INDEX `idx_pk_deleted` (`deleted_at`),
    INDEX `idx_pk_rekanan` (`id_rekanan`),
    INDEX `idx_pk_ppk` (`id_ppk`),
    INDEX `idx_pk_penomoran` (`id_penomoran`),
    CONSTRAINT `fk_pk_rekanan`
        FOREIGN KEY (`id_rekanan`) REFERENCES `pengadaan_rekanan` (`id_rekanan`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_pk_ppk`
        FOREIGN KEY (`id_ppk`) REFERENCES `pejabat` (`id_pejabat`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_pk_penomoran`
        FOREIGN KEY (`id_penomoran`) REFERENCES `penomoran_surat` (`id_penomoran`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 5. pengadaan_kontrak_item
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_kontrak_item` (
    `id_item` INT NOT NULL AUTO_INCREMENT,
    `id_kontrak` INT NOT NULL,
    `kategori` VARCHAR(255) NULL,
    `no_urut` INT NOT NULL DEFAULT 1,
    `nama_item` VARCHAR(255) NOT NULL,
    `spesifikasi` TEXT NULL,
    `volume` DECIMAL(12,2) NOT NULL DEFAULT 1.00,
    `satuan` VARCHAR(50) NOT NULL DEFAULT 'Paket',
    `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total_harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_item`),
    INDEX `idx_pki_kontrak` (`id_kontrak`, `no_urut`),
    CONSTRAINT `fk_pki_kontrak`
        FOREIGN KEY (`id_kontrak`) REFERENCES `pengadaan_kontrak` (`id_kontrak`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 6. pengadaan_kontrak_termin
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_kontrak_termin` (
    `id_termin` INT NOT NULL AUTO_INCREMENT,
    `id_kontrak` INT NOT NULL,
    `termin_ke` INT NOT NULL DEFAULT 1,
    `nama_termin` VARCHAR(255) NOT NULL DEFAULT 'Termin 1',
    `persentase` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    `nilai_pembayaran` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `keterangan_milestone` TEXT NULL,
    `status_bayar` ENUM('draft','lunas') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_termin`),
    UNIQUE KEY `uq_pkt_kontrak_ke` (`id_kontrak`, `termin_ke`),
    CONSTRAINT `fk_pkt_kontrak`
        FOREIGN KEY (`id_kontrak`) REFERENCES `pengadaan_kontrak` (`id_kontrak`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 7. pengadaan_dokumen
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_dokumen` (
    `id_dokumen` INT NOT NULL AUTO_INCREMENT,
    `id_kontrak` INT NOT NULL,
    `id_termin` INT NULL,
    `termin_ke` INT NULL,
    `kode_dokumen` VARCHAR(50) NOT NULL,
    `id_penomoran` INT NULL,
    `nomor_dokumen` VARCHAR(100) NULL,
    `tanggal_dokumen` DATE NULL,
    `file_pdf` VARCHAR(255) NULL,
    `canvas_updated_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_dokumen`),
    UNIQUE KEY `uq_pd_kontrak_kode` (`id_kontrak`, `kode_dokumen`),
    INDEX `idx_pd_penomoran` (`id_penomoran`),
    INDEX `idx_pd_kode` (`kode_dokumen`),
    CONSTRAINT `fk_pd_kontrak`
        FOREIGN KEY (`id_kontrak`) REFERENCES `pengadaan_kontrak` (`id_kontrak`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_pd_termin`
        FOREIGN KEY (`id_termin`) REFERENCES `pengadaan_kontrak_termin` (`id_termin`)
        ON DELETE SET NULL,
    CONSTRAINT `fk_pd_penomoran`
        FOREIGN KEY (`id_penomoran`) REFERENCES `penomoran_surat` (`id_penomoran`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 8. pengadaan_dokumen_riwayat
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_dokumen_riwayat` (
    `id_riwayat` INT NOT NULL AUTO_INCREMENT,
    `id_dokumen` INT NULL,
    `id_kontrak` INT NOT NULL,
    `kode_dokumen` VARCHAR(50) NOT NULL,
    `nomor_dokumen` VARCHAR(100) NULL,
    `tanggal_dokumen` DATE NULL,
    `file_pdf` VARCHAR(255) NULL,
    `peristiwa` ENUM('hapus','ganti_pdf','pembersihan','ganti_nomor') NOT NULL,
    `alasan` VARCHAR(255) NULL,
    `dicatat_oleh` INT NULL,
    `dicatat_pada` DATETIME NOT NULL,
    PRIMARY KEY (`id_riwayat`),
    INDEX `idx_pdr_kontrak_kode` (`id_kontrak`, `kode_dokumen`),
    CONSTRAINT `fk_pdr_kontrak`
        FOREIGN KEY (`id_kontrak`) REFERENCES `pengadaan_kontrak` (`id_kontrak`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 9. pengadaan_dokumentasi
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_dokumentasi` (
    `id_foto` INT NOT NULL AUTO_INCREMENT,
    `id_kontrak` INT NOT NULL,
    `kode_laporan` VARCHAR(20) NOT NULL,
    `kategori` ENUM('sebelum','pelaksanaan','sesudah') NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `keterangan` VARCHAR(255) NULL,
    `diunggah_oleh` INT NULL,
    `diunggah_pada` DATETIME NOT NULL,
    PRIMARY KEY (`id_foto`),
    INDEX `idx_pdok_laporan` (`id_kontrak`, `kode_laporan`, `kategori`),
    CONSTRAINT `fk_pdok_kontrak`
        FOREIGN KEY (`id_kontrak`) REFERENCES `pengadaan_kontrak` (`id_kontrak`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 10. pengadaan_template
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `pengadaan_template` (
    `id_template` INT NOT NULL AUTO_INCREMENT,
    `kode_dokumen` VARCHAR(20) NOT NULL,
    `kategori` VARCHAR(20) NOT NULL DEFAULT 'jasa_lainnya',
    `nama_dokumen` VARCHAR(200) NOT NULL,
    `fase` VARCHAR(40) NOT NULL,
    `urutan` DECIMAL(5,2) NOT NULL DEFAULT 99.00,
    `is_numbered` TINYINT(1) NOT NULL DEFAULT 1,
    `orientation` ENUM('portrait','landscape') NOT NULL DEFAULT 'portrait',
    `use_kop` TINYINT(1) NOT NULL DEFAULT 1,
    `blocks_json` LONGTEXT NOT NULL,
    `default_blocks_json` LONGTEXT NOT NULL,
    `updated_by` INT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_template`),
    UNIQUE KEY `uq_ptpl_kode_kat` (`kode_dokumen`, `kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
};
