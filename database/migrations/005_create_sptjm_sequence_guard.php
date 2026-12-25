<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `sppd_sptjm_sequences` (
    `tahun` SMALLINT UNSIGNED NOT NULL,
    `last_urut` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

    // Backfill any pre-existing sppd_sptjm rows idempotently
    $pdo->exec(<<<'SQL'
INSERT INTO `sppd_sptjm_sequences` (`tahun`, `last_urut`)
SELECT `tahun`, MAX(`nomor_urut`)
FROM `sppd_sptjm`
GROUP BY `tahun`
ON DUPLICATE KEY UPDATE `last_urut` = GREATEST(`last_urut`, VALUES(`last_urut`))
SQL);
};
