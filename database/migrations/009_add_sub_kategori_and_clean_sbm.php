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

    // 1. Add sub_kategori to sppd_perjalanan for Laporan Keuangan sub-grouping (Sub A, Sub B, Sub C, ...)
    $addColumnIfMissing('sppd_perjalanan', 'sub_kategori', 'VARCHAR(150) NULL AFTER `kategori_kegiatan`');
    $addIndexIfMissing('sppd_perjalanan', 'idx_sppd_kat_sub', '`kategori_kegiatan`, `sub_kategori`');

    // 2. Optional backfill for existing trips that already link to master_akun_mak with kode_subkomponen
    if ($hasColumn('master_akun_mak', 'kode_subkomponen') && $hasColumn('master_akun_mak', 'uraian_subkomponen')) {
        $pdo->exec(
            "UPDATE `sppd_perjalanan` sp
             INNER JOIN `master_akun_mak` m ON m.id_mak = sp.id_mak
             SET sp.sub_kategori = LEFT(
                 CONCAT(
                     'Sub ',
                     UPPER(TRIM(m.kode_subkomponen)),
                     IF(m.uraian_subkomponen IS NOT NULL AND TRIM(m.uraian_subkomponen) <> '',
                        CONCAT(' — ', TRIM(m.uraian_subkomponen)),
                        '')
                 ),
                 150
             )
             WHERE (sp.sub_kategori IS NULL OR TRIM(sp.sub_kategori) = '')
               AND m.kode_subkomponen IS NOT NULL
               AND TRIM(m.kode_subkomponen) <> ''"
        );
    }

    // 3. Remove non-domestic Perjalanan Dinas SBM rows (Honorarium, Representasi, Rapat Luar Kantor, Luar Negeri/USD)
    //    only when NOT referenced by sppd_perjalanan or sppd_peserta.
    $pdo->exec(
        "DELETE FROM `master_sbu`
         WHERE (
             `tipe_tarif` = 'honorarium'
             OR `kode_sbm` LIKE 'I.28.2%'
             OR `kode_sbm` LIKE 'I.31.%'
             OR `kode_sbm` IN ('I.29', 'II.18')
             OR UPPER(`mata_uang`) = 'USD'
         )
         AND `id_sbu` NOT IN (SELECT `id_sbu_kota` FROM `sppd_perjalanan` WHERE `id_sbu_kota` IS NOT NULL)
         AND `id_sbu` NOT IN (SELECT `id_sbu_tarif` FROM `sppd_peserta` WHERE `id_sbu_tarif` IS NOT NULL)"
    );
};
