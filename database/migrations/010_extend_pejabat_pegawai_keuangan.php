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

    // 1. Add link to pegawai, pangkat/golongan, and optional financial management role
    $addColumnIfMissing('pejabat', 'id_pegawai', 'INT NULL AFTER `id_pejabat`');
    $addColumnIfMissing('pejabat', 'pangkat_golongan', 'VARCHAR(100) NULL AFTER `nip`');
    $addColumnIfMissing('pejabat', 'jabatan_pengelola_keuangan', 'VARCHAR(150) NULL AFTER `jabatan`');

    // 2. Index and FK to pegawai(id_pegawai) ON DELETE SET NULL ON UPDATE CASCADE
    $addIndexIfMissing('pejabat', 'idx_pejabat_pegawai', '`id_pegawai`');

    $pegIdColStmt = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'pegawai\' AND COLUMN_NAME = \'id_pegawai\' LIMIT 1'
    );
    $pegIdColStmt->execute();
    $pegIdColType = strtolower(trim((string) ($pegIdColStmt->fetchColumn() ?: '')));
    if (
        !$hasForeignKey('pejabat', 'fk_pejabat_pegawai')
        && str_starts_with($pegIdColType, 'int')
        && !str_contains($pegIdColType, 'unsigned')
    ) {
        $pdo->exec(
            'ALTER TABLE `pejabat`
             ADD CONSTRAINT `fk_pejabat_pegawai`
             FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    // 3. Idempotent backfill: match pejabat -> pegawai by normalized NIP
    $pdo->exec(
        "UPDATE `pejabat` pj
         INNER JOIN (
             SELECT REPLACE(REPLACE(TRIM(`nip`), ' ', ''), '-', '') AS clean_nip,
                    MIN(`id_pegawai`) AS id_pegawai
             FROM `pegawai`
             WHERE `nip` IS NOT NULL
               AND REPLACE(REPLACE(TRIM(`nip`), ' ', ''), '-', '') <> ''
             GROUP BY REPLACE(REPLACE(TRIM(`nip`), ' ', ''), '-', '')
         ) pg_map
           ON pg_map.clean_nip = REPLACE(REPLACE(TRIM(pj.`nip`), ' ', ''), '-', '')
         INNER JOIN `pegawai` pg ON pg.`id_pegawai` = pg_map.`id_pegawai`
         SET pj.`id_pegawai` = pg.`id_pegawai`,
             pj.`pangkat_golongan` = COALESCE(NULLIF(TRIM(pj.`pangkat_golongan`), ''), NULLIF(TRIM(pg.`pangkat_golongan`), ''))
         WHERE pj.`id_pegawai` IS NULL
           AND pj.`nip` IS NOT NULL
           AND REPLACE(REPLACE(TRIM(pj.`nip`), ' ', ''), '-', '') <> ''"
    );

    // Fill pangkat_golongan for any already-linked pejabat rows that are still missing it
    $pdo->exec(
        "UPDATE `pejabat` pj
         INNER JOIN `pegawai` pg ON pg.`id_pegawai` = pj.`id_pegawai`
         SET pj.`pangkat_golongan` = NULLIF(TRIM(pg.`pangkat_golongan`), '')
         WHERE (pj.`pangkat_golongan` IS NULL OR TRIM(pj.`pangkat_golongan`) = '')
           AND pg.`pangkat_golongan` IS NOT NULL
           AND TRIM(pg.`pangkat_golongan`) <> ''"
    );

    // 4. Backfill PPK and Bendahara financial role labels from current app_settings
    if ($hasColumn('app_settings', 'id_pejabat_ppk')) {
        $pdo->exec(
            "UPDATE `pejabat` pj
             INNER JOIN `app_settings` s ON s.`id_pejabat_ppk` = pj.`id_pejabat`
             SET pj.`jabatan_pengelola_keuangan` = 'Pejabat Pembuat Komitmen'
             WHERE pj.`jabatan_pengelola_keuangan` IS NULL
                OR TRIM(pj.`jabatan_pengelola_keuangan`) = ''"
        );
    }

    if ($hasColumn('app_settings', 'id_pejabat_bendahara')) {
        $pdo->exec(
            "UPDATE `pejabat` pj
             INNER JOIN `app_settings` s
               ON s.`id_pejabat_bendahara` = pj.`id_pejabat`
              AND (s.`id_pejabat_ppk` IS NULL OR s.`id_pejabat_bendahara` <> s.`id_pejabat_ppk`)
             SET pj.`jabatan_pengelola_keuangan` = 'Bendahara Pengeluaran'
             WHERE pj.`jabatan_pengelola_keuangan` IS NULL
                OR TRIM(pj.`jabatan_pengelola_keuangan`) = ''"
        );
    }
};
