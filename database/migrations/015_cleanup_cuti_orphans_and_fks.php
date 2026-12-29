<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    // 1. Clean orphaned cuti_permohonan rows (never unlink files on disk under uploads/cuti/).
    $pdo->exec(
        'DELETE FROM cuti_permohonan
         WHERE id_pegawai IS NULL
            OR NOT EXISTS (SELECT 1 FROM pegawai p WHERE p.id_pegawai = cuti_permohonan.id_pegawai)
            OR NOT EXISTS (SELECT 1 FROM cuti_jenis j WHERE j.id_jenis = cuti_permohonan.id_jenis)'
    );

    // 2. Clean orphaned cuti canvas drafts referencing removed cuti_permohonan rows.
    $pdo->exec(
        "DELETE FROM document_canvas_drafts
         WHERE doc_type = 'cuti'
           AND NOT EXISTS (SELECT 1 FROM cuti_permohonan c WHERE c.id_cuti = document_canvas_drafts.ref_id)"
    );

    // 3. Clean orphaned cuti_saldo rows whose parent pegawai no longer exists.
    $pdo->exec(
        'DELETE FROM cuti_saldo
         WHERE id_pegawai IS NULL
            OR NOT EXISTS (SELECT 1 FROM pegawai p WHERE p.id_pegawai = cuti_saldo.id_pegawai)'
    );

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $hasConstraint = static function (string $table, string $constraintName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );
        $stmt->execute([$table, $constraintName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // 4. Add indexes and foreign keys idempotently to prevent future orphans.
    if (!$hasIndex('cuti_permohonan', 'idx_cuti_pegawai')) {
        $pdo->exec('ALTER TABLE `cuti_permohonan` ADD INDEX `idx_cuti_pegawai` (`id_pegawai`)');
    }
    if (!$hasIndex('cuti_permohonan', 'idx_cuti_jenis')) {
        $pdo->exec('ALTER TABLE `cuti_permohonan` ADD INDEX `idx_cuti_jenis` (`id_jenis`)');
    }
    if (!$hasConstraint('cuti_permohonan', 'fk_cuti_permohonan_pegawai')) {
        $pdo->exec(
            'ALTER TABLE `cuti_permohonan`
             ADD CONSTRAINT `fk_cuti_permohonan_pegawai`
             FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`)
             ON DELETE RESTRICT'
        );
    }
    if (!$hasConstraint('cuti_permohonan', 'fk_cuti_permohonan_jenis')) {
        $pdo->exec(
            'ALTER TABLE `cuti_permohonan`
             ADD CONSTRAINT `fk_cuti_permohonan_jenis`
             FOREIGN KEY (`id_jenis`) REFERENCES `cuti_jenis` (`id_jenis`)
             ON DELETE RESTRICT'
        );
    }
    if (!$hasConstraint('cuti_saldo', 'fk_cuti_saldo_pegawai')) {
        $pdo->exec(
            'ALTER TABLE `cuti_saldo`
             ADD CONSTRAINT `fk_cuti_saldo_pegawai`
             FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`)
             ON DELETE CASCADE'
        );
    }
};
