<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $columnExists = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // 1. Add mode_biaya column to sppd_perjalanan (idempotent)
    if (!$columnExists('sppd_perjalanan', 'mode_biaya')) {
        $pdo->exec(
            "ALTER TABLE `sppd_perjalanan`
             ADD COLUMN `mode_biaya` ENUM('rincian_lengkap','uang_harian') NOT NULL DEFAULT 'rincian_lengkap'
             AFTER `kategori_kegiatan`"
        );

        // Safe backfill for existing records (does NOT alter nomor_spd or id_doc)
        $pdo->exec(
            "UPDATE `sppd_perjalanan`
             SET `mode_biaya` = 'uang_harian'
             WHERE `kategori_kegiatan` = 'operasi_sar'"
        );
        $pdo->exec(
            "UPDATE `sppd_perjalanan`
             SET `mode_biaya` = 'rincian_lengkap'
             WHERE `kategori_kegiatan` = 'jaldis_umum'"
        );
        $pdo->exec(
            "UPDATE `sppd_perjalanan` sp
             SET sp.`mode_biaya` = IF(
                 EXISTS (
                     SELECT 1 FROM `sppd_peserta` ps
                     WHERE ps.`id_sppd` = sp.`id_sppd`
                       AND (ps.`biaya_penginapan` > 0 OR ps.`biaya_transport` > 0 OR ps.`biaya_lain` > 0)
                 ),
                 'rincian_lengkap',
                 'uang_harian'
             )
             WHERE sp.`kategori_kegiatan` IN ('latihan', 'siaga_khusus')"
        );
    }

    // 2. Atomic per-year sequential counter for independent Nomor SPD
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sppd_spd_sequences` (
    `tahun` INT NOT NULL,
    `last_urut` INT NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

    // 3. Add SPD numbering configuration columns to app_settings (idempotent)
    if (!$columnExists('app_settings', 'spd_kode_prefix')) {
        $pdo->exec(
            "ALTER TABLE `app_settings`
             ADD COLUMN `spd_kode_prefix` VARCHAR(30) NULL DEFAULT 'SPD'
             AFTER `sptjm_start_urut`"
        );
    }
    if (!$columnExists('app_settings', 'spd_kode_klas')) {
        $pdo->exec(
            "ALTER TABLE `app_settings`
             ADD COLUMN `spd_kode_klas` VARCHAR(30) NULL DEFAULT 'KU.01.03'
             AFTER `spd_kode_prefix`"
        );
    }
    if (!$columnExists('app_settings', 'spd_start_urut')) {
        $pdo->exec(
            "ALTER TABLE `app_settings`
             ADD COLUMN `spd_start_urut` INT NOT NULL DEFAULT 1
             AFTER `spd_kode_klas`"
        );
    }

    $pdo->exec(
        "UPDATE `app_settings`
         SET `spd_kode_prefix` = COALESCE(NULLIF(TRIM(`spd_kode_prefix`), ''), 'SPD'),
             `spd_kode_klas` = COALESCE(`spd_kode_klas`, 'KU.01.03'),
             `spd_start_urut` = GREATEST(1, COALESCE(`spd_start_urut`, 1))"
    );
};
