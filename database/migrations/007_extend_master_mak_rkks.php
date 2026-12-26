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

    $addColumnIfMissing('master_akun_mak', 'kode_program', 'VARCHAR(30) NULL');
    $addColumnIfMissing('master_akun_mak', 'uraian_program', 'VARCHAR(255) NULL');
    $addColumnIfMissing('master_akun_mak', 'kode_kegiatan', 'VARCHAR(20) NULL');
    $addColumnIfMissing('master_akun_mak', 'uraian_kegiatan', 'VARCHAR(255) NULL');
    $addColumnIfMissing('master_akun_mak', 'kode_kro', 'VARCHAR(30) NULL');
    $addColumnIfMissing('master_akun_mak', 'uraian_kro', 'VARCHAR(255) NULL');
    $addColumnIfMissing('master_akun_mak', 'kode_ro', 'VARCHAR(40) NULL');
    $addColumnIfMissing('master_akun_mak', 'uraian_ro', 'VARCHAR(255) NULL');
    $addColumnIfMissing('master_akun_mak', 'kode_komponen', 'VARCHAR(20) NULL');
    $addColumnIfMissing('master_akun_mak', 'uraian_komponen', 'VARCHAR(255) NULL');
    $addColumnIfMissing('master_akun_mak', 'kode_subkomponen', 'VARCHAR(20) NULL');
    $addColumnIfMissing('master_akun_mak', 'uraian_subkomponen', 'VARCHAR(255) NULL');
    $addColumnIfMissing('master_akun_mak', 'sumber_alokasi', 'VARCHAR(150) NULL');
    $addColumnIfMissing('master_akun_mak', 'sumber_dana', 'VARCHAR(30) NULL');
    $addColumnIfMissing('master_akun_mak', 'is_blokir', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumnIfMissing('master_akun_mak', 'detil_json', 'LONGTEXT NULL');

    $addIndexIfMissing('master_akun_mak', 'idx_mak_kro_ro', '`kode_kro`, `kode_ro`');
};
