<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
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

    // 1. Widen master_sbu.tipe_tarif ENUM additively
    $colStmt = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
         LIMIT 1'
    );
    $colStmt->execute(['master_sbu', 'tipe_tarif']);
    $colType = (string) ($colStmt->fetchColumn() ?: '');
    if (!str_contains($colType, "'honorarium'") || !str_contains($colType, "'referensi_jaldis'")) {
        $pdo->exec(
            "ALTER TABLE `master_sbu`
             MODIFY COLUMN `tipe_tarif` ENUM('jaldis_kota','uang_saku_kegiatan','referensi_jaldis','honorarium') NOT NULL DEFAULT 'jaldis_kota'"
        );
    }

    // 2. Add SBM metadata columns to master_sbu
    $addColumnIfMissing('master_sbu', 'kode_sbm', 'VARCHAR(40) NULL AFTER `tipe_tarif`');
    $addColumnIfMissing('master_sbu', 'kelompok_sbm', 'VARCHAR(150) NULL AFTER `kode_sbm`');
    $addColumnIfMissing('master_sbu', 'sifat_biaya', "ENUM('batas_tertinggi','dapat_dilampaui') NULL AFTER `kelompok_sbm`");
    $addColumnIfMissing('master_sbu', 'satuan', 'VARCHAR(40) NULL AFTER `kota_tujuan`');
    $addColumnIfMissing('master_sbu', 'mata_uang', "VARCHAR(10) NOT NULL DEFAULT 'IDR' AFTER `satuan`");
    $addColumnIfMissing('master_sbu', 'rincian_json', 'LONGTEXT NULL AFTER `uang_transport`');
    $addColumnIfMissing('master_sbu', 'keterangan', 'VARCHAR(255) NULL AFTER `rincian_json`');

    $addIndexIfMissing('master_sbu', 'idx_sbu_sbm_lookup', '`tipe_tarif`, `tahun_anggaran`, `kode_sbm`');
    $addIndexIfMissing('master_sbu', 'idx_sbu_kelompok', '`kelompok_sbm`, `tahun_anggaran`');

    // 3. Create keuangan_dokumen_acuan for PDF reference previews on Master SBU & Master MAK
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `keuangan_dokumen_acuan` (
            `id_acuan` INT AUTO_INCREMENT PRIMARY KEY,
            `modul` ENUM('master_sbu','master_mak') NOT NULL,
            `tahun_anggaran` YEAR NOT NULL,
            `judul` VARCHAR(200) NOT NULL,
            `nomor_dokumen` VARCHAR(120) NULL,
            `nama_file_asli` VARCHAR(255) NOT NULL,
            `file_path` VARCHAR(255) NOT NULL,
            `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
            `uploaded_by` INT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_acuan_modul_tahun` (`modul`, `tahun_anggaran`, `updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
};
