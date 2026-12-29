<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $targetCollation = 'utf8mb4_unicode_ci';
    $targetCharset = 'utf8mb4';

    // Normalize database default collation
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($dbName !== '' && preg_match('/^[a-zA-Z0-9_]+$/', $dbName) === 1) {
        $dbCollation = (string) $pdo->query(
            'SELECT DEFAULT_COLLATION_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = DATABASE()'
        )->fetchColumn();
        if ($dbCollation !== $targetCollation) {
            $pdo->exec("ALTER DATABASE `{$dbName}` CHARACTER SET {$targetCharset} COLLATE {$targetCollation}");
        }
    }

    // Convert every base table whose collation differs from utf8mb4_unicode_ci
    // (all existing foreign keys are on integer columns, so conversion is safe).
    $tablesStmt = $pdo->query(
        "SELECT TABLE_NAME, TABLE_COLLATION
         FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY TABLE_NAME ASC"
    );
    $tables = $tablesStmt ? $tablesStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    foreach ($tables as $tbl) {
        $tableName = (string) ($tbl['TABLE_NAME'] ?? '');
        $collation = (string) ($tbl['TABLE_COLLATION'] ?? '');
        if ($tableName === '' || preg_match('/^[a-zA-Z0-9_]+$/', $tableName) !== 1) {
            continue;
        }
        if ($collation === $targetCollation) {
            continue;
        }
        $pdo->exec("ALTER TABLE `{$tableName}` CONVERT TO CHARACTER SET {$targetCharset} COLLATE {$targetCollation}");
    }

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // Add lookup index for numbering sequence lookups
    if (!$hasIndex('penomoran_surat', 'idx_penomoran_kat_tgl_urut')) {
        $pdo->exec('ALTER TABLE `penomoran_surat` ADD INDEX `idx_penomoran_kat_tgl_urut` (`kategori`, `tanggal`, `nomor_urut`)');
    }

    // Add UNIQUE constraint on penomoran_surat.nomor_surat if missing and zero duplicates exist
    if (!$hasIndex('penomoran_surat', 'uq_penomoran_nomor_surat')) {
        $dupStmt = $pdo->query(
            "SELECT COUNT(*) FROM (
                SELECT nomor_surat
                FROM penomoran_surat
                WHERE nomor_surat IS NOT NULL AND TRIM(nomor_surat) <> ''
                GROUP BY nomor_surat
                HAVING COUNT(*) > 1
            ) d"
        );
        $dupCount = $dupStmt ? (int) $dupStmt->fetchColumn() : 0;
        if ($dupCount > 0) {
            throw new RuntimeException("Cannot add UNIQUE uq_penomoran_nomor_surat: {$dupCount} duplicate nomor_surat found.");
        }
        $pdo->exec('ALTER TABLE `penomoran_surat` ADD UNIQUE INDEX `uq_penomoran_nomor_surat` (`nomor_surat`)');
    }

    // Drop redundant single-column index on documents when composite index already exists
    if ($hasIndex('documents', 'idx_status_retensi') && $hasIndex('documents', 'idx_status_tgl_retensi')) {
        $pdo->exec('ALTER TABLE `documents` DROP INDEX `idx_status_retensi`');
    }
};
