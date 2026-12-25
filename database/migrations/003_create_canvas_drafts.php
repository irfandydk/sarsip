<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `document_canvas_drafts` (
    `id_draft` INT NOT NULL AUTO_INCREMENT,
    `doc_type` VARCHAR(40) NOT NULL,
    `ref_id` INT NOT NULL,
    `sub_id` INT NOT NULL DEFAULT 0,
    `text_overrides_json` LONGTEXT NULL,
    `styles_json` LONGTEXT NULL,
    `source_hash` VARCHAR(64) NULL,
    `rev` INT NOT NULL DEFAULT 1,
    `updated_by` INT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_draft`),
    UNIQUE KEY `uq_doc_canvas` (`doc_type`, `ref_id`, `sub_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);
};
