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

    $columnType = static function (string $table, string $column) use ($pdo): string {
        $stmt = $pdo->prepare(
            'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
        );
        $stmt->execute([$table, $column]);
        return strtolower(trim((string) ($stmt->fetchColumn() ?: 'int')));
    };

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $hasForeignKey = static function (string $table, string $constraintName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = \'FOREIGN KEY\''
        );
        $stmt->execute([$table, $constraintName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // 1. Add mekanisme_pembayaran to sppd_perjalanan
    if (!$hasColumn('sppd_perjalanan', 'mekanisme_pembayaran')) {
        $pdo->exec(
            'ALTER TABLE `sppd_perjalanan`
             ADD COLUMN `mekanisme_pembayaran` VARCHAR(30) NULL DEFAULT NULL AFTER `status`'
        );
    }
    if (!$hasIndex('sppd_perjalanan', 'idx_sppd_mekanisme')) {
        $pdo->exec('ALTER TABLE `sppd_perjalanan` ADD INDEX `idx_sppd_mekanisme` (`mekanisme_pembayaran`)');
    }

    // 2. Match FK column signedness with parent tables (same pattern as migration 010)
    $sppdIdType = $columnType('sppd_perjalanan', 'id_sppd');
    $sppdFkDef = str_contains($sppdIdType, 'unsigned') ? 'INT UNSIGNED NOT NULL' : 'INT NOT NULL';
    $userIdType = $columnType('users', 'id_user');
    $userFkDef = str_contains($userIdType, 'unsigned') ? 'INT UNSIGNED NULL' : 'INT NULL';

    // 3. Create sppd_arsip_dokumen table
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `sppd_arsip_dokumen` (
            `id_berkas` INT AUTO_INCREMENT PRIMARY KEY,
            `id_sppd` {$sppdFkDef},
            `jenis_dokumen` VARCHAR(30) NOT NULL,
            `nomor_dokumen` VARCHAR(120) NULL,
            `tgl_dokumen` DATE NULL,
            `judul` VARCHAR(200) NOT NULL,
            `keterangan` VARCHAR(255) NULL,
            `file_path` VARCHAR(255) NOT NULL,
            `nama_file_asli` VARCHAR(255) NOT NULL,
            `mime_type` VARCHAR(80) NOT NULL,
            `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
            `urutan` INT NOT NULL DEFAULT 0,
            `uploaded_by` {$userFkDef},
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_sppd_arsip_sppd_order` (`id_sppd`, `urutan`, `id_berkas`),
            INDEX `idx_sppd_arsip_jenis` (`jenis_dokumen`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    if (!$hasForeignKey('sppd_arsip_dokumen', 'fk_sppd_arsip_sppd')) {
        $pdo->exec(
            'ALTER TABLE `sppd_arsip_dokumen`
             ADD CONSTRAINT `fk_sppd_arsip_sppd`
             FOREIGN KEY (`id_sppd`) REFERENCES `sppd_perjalanan` (`id_sppd`)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
    }

    if (!$hasForeignKey('sppd_arsip_dokumen', 'fk_sppd_arsip_user')) {
        $pdo->exec(
            'ALTER TABLE `sppd_arsip_dokumen`
             ADD CONSTRAINT `fk_sppd_arsip_user`
             FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id_user`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }
};
