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

    // 1. sppd_perjalanan: tautan Arsip Surat (id_doc) & konfigurasi pra-SPTJM
    // Kolom legacy dasar_spt, tembusan_spt, id_pejabat_spt tetap dipertahankan.
    $addColumnIfMissing('sppd_perjalanan', 'id_doc', 'INT NULL');
    $addIndexIfMissing('sppd_perjalanan', 'idx_sppd_doc', '`id_doc`');
    $addColumnIfMissing('sppd_perjalanan', 'sptjm_penerima', 'VARCHAR(255) NULL');
    $addColumnIfMissing('sppd_perjalanan', 'sptjm_uraian', 'TEXT NULL');
    $addColumnIfMissing('sppd_perjalanan', 'sptjm_ppn', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
    $addColumnIfMissing('sppd_perjalanan', 'sptjm_pph', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
    $addColumnIfMissing('sppd_perjalanan', 'sptjm_tgl', 'DATE NULL');

    // 2. sppd_peserta: satuan penginapan, label tanggal singkat, & multi-rute transportasi
    $addColumnIfMissing('sppd_peserta', 'penginapan_satuan', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00');
    $addColumnIfMissing('sppd_peserta', 'tgl_uang_harian', 'VARCHAR(120) NULL');
    $addColumnIfMissing('sppd_peserta', 'tgl_penginapan', 'VARCHAR(120) NULL');
    $addColumnIfMissing('sppd_peserta', 'transport_rincian_json', 'LONGTEXT NULL');
};
