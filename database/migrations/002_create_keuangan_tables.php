<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `master_akun_mak` (
    `id_mak` INT NOT NULL AUTO_INCREMENT,
    `kode_akun` VARCHAR(100) NOT NULL,
    `kode_mak` VARCHAR(20) NOT NULL,
    `uraian` VARCHAR(255) NOT NULL,
    `tahun_anggaran` YEAR NOT NULL,
    `pagu_anggaran` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_mak`),
    KEY `idx_mak_tahun_active` (`tahun_anggaran`, `is_active`),
    KEY `idx_mak_kode` (`kode_mak`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `master_sbu` (
    `id_sbu` INT NOT NULL AUTO_INCREMENT,
    `tipe_tarif` ENUM('jaldis_kota','uang_saku_kegiatan') NOT NULL,
    `kategori_kegiatan` ENUM('jaldis_umum','operasi_sar','latihan','siaga_khusus') NULL,
    `nama_tarif` VARCHAR(150) NOT NULL,
    `provinsi` VARCHAR(100) NULL,
    `kota_tujuan` VARCHAR(120) NULL,
    `uang_harian` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `uang_penginapan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `uang_transport` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tahun_anggaran` YEAR NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sbu`),
    KEY `idx_sbu_lookup` (`tipe_tarif`, `kategori_kegiatan`, `tahun_anggaran`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sppd_perjalanan` (
    `id_sppd` INT NOT NULL AUTO_INCREMENT,
    `jenis_spd` ENUM('mandiri','kolektif') NOT NULL,
    `kategori_kegiatan` ENUM('jaldis_umum','operasi_sar','latihan','siaga_khusus') NOT NULL,
    `id_penomoran` INT NULL,
    `nomor_spt` VARCHAR(120) NOT NULL,
    `nomor_spd` VARCHAR(120) NULL,
    `tgl_spt` DATE NOT NULL,
    `dasar_spt` TEXT NULL,
    `tembusan_spt` TEXT NULL,
    `lembar_ke` VARCHAR(30) NULL,
    `kode_no` VARCHAR(50) NULL,
    `maksud_perjalanan` TEXT NOT NULL,
    `alat_angkutan` VARCHAR(120) NULL,
    `tempat_berangkat` VARCHAR(120) NULL,
    `tempat_tujuan` VARCHAR(150) NULL,
    `id_sbu_kota` INT NULL,
    `tgl_berangkat` DATE NOT NULL,
    `tgl_kembali` DATE NOT NULL,
    `lama_hari` INT NOT NULL DEFAULT 1,
    `tgl_dikeluarkan` DATE NULL,
    `id_mak` INT NULL,
    `kode_akun_snapshot` VARCHAR(100) NULL,
    `id_pejabat_spt` INT NULL,
    `id_pejabat_ppk` INT NULL,
    `id_pejabat_bendahara` INT NULL,
    `keterangan_lain` TEXT NULL,
    `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('draft','aktif','selesai','batal') NOT NULL DEFAULT 'draft',
    `created_by` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sppd`),
    KEY `idx_sppd_status` (`status`),
    KEY `idx_sppd_kategori` (`kategori_kegiatan`),
    KEY `idx_sppd_dates` (`tgl_berangkat`, `tgl_kembali`),
    KEY `idx_sppd_penomoran` (`id_penomoran`),
    KEY `idx_sppd_mak` (`id_mak`),
    CONSTRAINT `fk_sppd_mak` FOREIGN KEY (`id_mak`) REFERENCES `master_akun_mak` (`id_mak`) ON DELETE SET NULL,
    CONSTRAINT `fk_sppd_sbu_kota` FOREIGN KEY (`id_sbu_kota`) REFERENCES `master_sbu` (`id_sbu`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sppd_peserta` (
    `id_peserta` INT NOT NULL AUTO_INCREMENT,
    `id_sppd` INT NOT NULL,
    `id_pegawai` INT NOT NULL,
    `peran` ENUM('utama','pengikut') NOT NULL DEFAULT 'pengikut',
    `urutan` INT NOT NULL DEFAULT 1,
    `nomor_spd_peserta` VARCHAR(120) NULL,
    `ikut_biaya` TINYINT(1) NOT NULL DEFAULT 1,
    `id_sbu_tarif` INT NULL,
    `jumlah_hari` INT NOT NULL DEFAULT 1,
    `jumlah_malam` INT NOT NULL DEFAULT 0,
    `uang_harian_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `uang_harian_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `biaya_penginapan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `biaya_transport` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `biaya_lain` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `no_rekening_snapshot` VARCHAR(50) NULL,
    `nama_bank_snapshot` VARCHAR(80) NULL,
    `keterangan` VARCHAR(255) NULL,
    PRIMARY KEY (`id_peserta`),
    KEY `idx_peserta_sppd` (`id_sppd`, `urutan`),
    KEY `idx_peserta_pegawai` (`id_pegawai`),
    CONSTRAINT `fk_sppd_peserta_sppd` FOREIGN KEY (`id_sppd`) REFERENCES `sppd_perjalanan` (`id_sppd`) ON DELETE CASCADE,
    CONSTRAINT `fk_sppd_peserta_sbu` FOREIGN KEY (`id_sbu_tarif`) REFERENCES `master_sbu` (`id_sbu`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sppd_sptjm` (
    `id_sptjm` INT NOT NULL AUTO_INCREMENT,
    `id_sppd` INT NOT NULL,
    `nomor_sptjm` VARCHAR(120) NOT NULL,
    `nomor_urut` INT NOT NULL,
    `tahun` INT NOT NULL,
    `penerima` VARCHAR(255) NOT NULL,
    `uraian` TEXT NOT NULL,
    `jumlah` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `ppn` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `pph` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tgl_sptjm` DATE NOT NULL,
    `kode_satker_snapshot` VARCHAR(30) NULL,
    `tgl_dipa_snapshot` DATE NULL,
    `nomor_dipa_snapshot` VARCHAR(150) NULL,
    `kode_akun_snapshot` VARCHAR(100) NULL,
    `kode_mak_snapshot` VARCHAR(20) NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sptjm`),
    UNIQUE KEY `uq_sptjm_sppd` (`id_sppd`),
    UNIQUE KEY `uq_sptjm_nomor` (`nomor_sptjm`),
    KEY `idx_sptjm_tahun_urut` (`tahun`, `nomor_urut`),
    CONSTRAINT `fk_sppd_sptjm_sppd` FOREIGN KEY (`id_sppd`) REFERENCES `sppd_perjalanan` (`id_sppd`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
};
