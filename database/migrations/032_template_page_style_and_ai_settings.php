<?php
declare(strict_types=1);

/**
 * 032: Tambah kolom page_style_json & default_page_style_json pada pengadaan_template
 * serta kolom gemini_api_key (terenkripsi AES-256-GCM) & gemini_model pada app_settings.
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

    if (!$hasCol('pengadaan_template', 'page_style_json')) {
        $pdo->exec(
            'ALTER TABLE `pengadaan_template`
             ADD COLUMN `page_style_json` LONGTEXT NULL AFTER `default_blocks_json`'
        );
    }

    if (!$hasCol('pengadaan_template', 'default_page_style_json')) {
        $pdo->exec(
            'ALTER TABLE `pengadaan_template`
             ADD COLUMN `default_page_style_json` LONGTEXT NULL AFTER `page_style_json`'
        );
    }

    if (!$hasCol('app_settings', 'gemini_api_key')) {
        $pdo->exec(
            'ALTER TABLE `app_settings`
             ADD COLUMN `gemini_api_key` TEXT NULL'
        );
    }

    if (!$hasCol('app_settings', 'gemini_model')) {
        $pdo->exec(
            "ALTER TABLE `app_settings`
             ADD COLUMN `gemini_model` VARCHAR(60) NOT NULL DEFAULT 'gemini-helium'"
        );
    }
};
