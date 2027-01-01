<?php
declare(strict_types=1);

/**
 * 033: Tambah kolom RBAC granular pada users (permissions_json),
 * pengaturan AI multi-provider pada app_settings (ai_active_provider, deepseek_api_key, deepseek_model),
 * dan tabel master_dipa (multi tahun anggaran) beserta backfill data DIPA existing.
 * Idempoten.
 */
return static function (PDO $pdo): void {
    $hasCol = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    };

    if (!$hasCol('users', 'permissions_json')) {
        $pdo->exec(
            'ALTER TABLE `users`
             ADD COLUMN `permissions_json` LONGTEXT NULL AFTER `role`'
        );
    }

    if (!$hasCol('app_settings', 'ai_active_provider')) {
        $pdo->exec(
            "ALTER TABLE `app_settings`
             ADD COLUMN `ai_active_provider` VARCHAR(30) NOT NULL DEFAULT 'gemini'"
        );
    }

    if (!$hasCol('app_settings', 'deepseek_api_key')) {
        $pdo->exec(
            'ALTER TABLE `app_settings`
             ADD COLUMN `deepseek_api_key` TEXT NULL'
        );
    }

    if (!$hasCol('app_settings', 'deepseek_model')) {
        $pdo->exec(
            "ALTER TABLE `app_settings`
             ADD COLUMN `deepseek_model` VARCHAR(60) NOT NULL DEFAULT 'deepseek-chat'"
        );
    }

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `master_dipa` (
    `id_dipa` INT NOT NULL AUTO_INCREMENT,
    `tahun_anggaran` SMALLINT UNSIGNED NOT NULL,
    `kode_satker` VARCHAR(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `nomor_dipa` VARCHAR(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    `tgl_dipa` DATE DEFAULT NULL,
    `revisi_ke` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `id_pejabat_ppk` INT DEFAULT NULL,
    `id_pejabat_bendahara` INT DEFAULT NULL,
    `sptjm_kode_klas` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'KU.006',
    `sptjm_start_urut` INT NOT NULL DEFAULT 1,
    `spd_kode_prefix` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SPD',
    `spd_kode_klas` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'KU.01.03',
    `spd_start_urut` INT NOT NULL DEFAULT 1,
    `keterangan` TEXT COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_dipa`),
    UNIQUE KEY `uk_master_dipa_ta` (`tahun_anggaran`),
    KEY `idx_master_dipa_ppk` (`id_pejabat_ppk`),
    KEY `idx_master_dipa_bendahara` (`id_pejabat_bendahara`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // Backfill 1 baris awal dari app_settings jika master_dipa masih kosong.
    $existingCount = (int) $pdo->query('SELECT COUNT(*) FROM `master_dipa`')->fetchColumn();
    if ($existingCount === 0) {
        $stmt = $pdo->query(
            'SELECT kode_satker, nomor_dipa, tgl_dipa, id_pejabat_ppk, id_pejabat_bendahara,
                    sptjm_kode_klas, sptjm_start_urut, spd_kode_prefix, spd_kode_klas, spd_start_urut
             FROM `app_settings`
             ORDER BY id ASC
             LIMIT 1'
        );
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if (is_array($row)) {
            $nomorDipa = trim((string) ($row['nomor_dipa'] ?? ''));
            $tglDipa = trim((string) ($row['tgl_dipa'] ?? ''));
            $tahun = 0;

            if ($nomorDipa !== '' && preg_match('/\/(20\d{2})\b/', $nomorDipa, $m) === 1) {
                $tahun = (int) $m[1];
            } elseif ($tglDipa !== '' && preg_match('/^(20\d{2})-\d{2}-\d{2}$/', $tglDipa, $m) === 1) {
                $tahun = (int) $m[1];
            }
            if ($tahun < 2000 || $tahun > 2100) {
                $tahun = (int) date('Y');
            }

            $ppkId = !empty($row['id_pejabat_ppk']) ? (int) $row['id_pejabat_ppk'] : null;
            $bendId = !empty($row['id_pejabat_bendahara']) ? (int) $row['id_pejabat_bendahara'] : null;
            $sptjmKlas = strtoupper(trim((string) ($row['sptjm_kode_klas'] ?? 'KU.006')));
            $spdPrefix = strtoupper(trim((string) ($row['spd_kode_prefix'] ?? 'SPD')));
            $spdKlas = strtoupper(trim((string) ($row['spd_kode_klas'] ?? 'KU.01.03')));

            $ins = $pdo->prepare(
                'INSERT IGNORE INTO `master_dipa` (
                    tahun_anggaran, kode_satker, nomor_dipa, tgl_dipa, revisi_ke,
                    id_pejabat_ppk, id_pejabat_bendahara,
                    sptjm_kode_klas, sptjm_start_urut,
                    spd_kode_prefix, spd_kode_klas, spd_start_urut,
                    keterangan, is_active
                ) VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );
            $ins->execute([
                $tahun,
                trim((string) ($row['kode_satker'] ?? '')) !== '' ? trim((string) $row['kode_satker']) : null,
                $nomorDipa,
                $tglDipa !== '' ? $tglDipa : null,
                $ppkId,
                $bendId,
                $sptjmKlas !== '' ? $sptjmKlas : 'KU.006',
                max(1, (int) ($row['sptjm_start_urut'] ?? 1)),
                $spdPrefix !== '' ? $spdPrefix : 'SPD',
                $spdKlas,
                max(1, (int) ($row['spd_start_urut'] ?? 1)),
                'Data awal hasil migrasi dari Pengaturan Sistem.',
            ]);
        }
    }
};
