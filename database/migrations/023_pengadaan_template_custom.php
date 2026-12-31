<?php
declare(strict_types=1);

/**
 * K4-H07 (Tahap 4 audit): tambahkan penanda is_custom pada katalog template Pengadaan
 * agar template buatan operator (tambah/duplikat/import) dapat dihapus tanpa menyentuh
 * 44 template pabrik. Idempoten.
 */
return static function (PDO $pdo): void {
    $colStmt = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengadaan_template' AND COLUMN_NAME = 'is_custom'"
    );
    if ($colStmt->fetchColumn() === false) {
        $pdo->exec(
            'ALTER TABLE `pengadaan_template`
             ADD COLUMN `is_custom` TINYINT(1) NOT NULL DEFAULT 0 AFTER `use_kop`'
        );
    }
};
