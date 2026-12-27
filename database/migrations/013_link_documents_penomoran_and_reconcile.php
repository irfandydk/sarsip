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

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    if (!$hasColumn('documents', 'id_penomoran')) {
        $pdo->exec('ALTER TABLE `documents` ADD COLUMN `id_penomoran` INT NULL DEFAULT NULL AFTER `id_user`');
    }

    if (!$hasIndex('documents', 'idx_documents_id_penomoran')) {
        $pdo->exec('ALTER TABLE `documents` ADD INDEX `idx_documents_id_penomoran` (`id_penomoran`)');
    }

    // Backfill documents.id_penomoran via single-table parameterized queries
    // to avoid collation mismatch (penomoran_surat utf8mb4_0900_ai_ci vs documents utf8mb4_general_ci).
    $penRows = $pdo->query(
        "SELECT id_penomoran, nomor_surat
         FROM penomoran_surat
         WHERE nomor_surat IS NOT NULL
           AND TRIM(nomor_surat) <> ''
           AND LOWER(TRIM(kategori)) <> 'surat masuk'"
    )->fetchAll(PDO::FETCH_ASSOC);

    $updDoc = $pdo->prepare(
        "UPDATE documents
         SET id_penomoran = ?
         WHERE id_penomoran IS NULL
           AND LOWER(TRIM(kategori)) <> 'surat masuk'
           AND nomor_surat = ?"
    );
    foreach ($penRows as $row) {
        $penId = (int) ($row['id_penomoran'] ?? 0);
        $nomor = trim((string) ($row['nomor_surat'] ?? ''));
        if ($penId > 0 && $nomor !== '') {
            $updDoc->execute([$penId, $nomor]);
        }
    }

    // Reconcile orphaned status_terpakai = 'sudah' rows with zero matching documents rows.
    $usedRows = $pdo->query(
        "SELECT id_penomoran, nomor_surat
         FROM penomoran_surat
         WHERE status_terpakai = 'sudah'"
    )->fetchAll(PDO::FETCH_ASSOC);

    $chkDoc = $pdo->prepare(
        "SELECT COUNT(*)
         FROM documents
         WHERE id_penomoran = ?
            OR (id_penomoran IS NULL AND LOWER(TRIM(kategori)) <> 'surat masuk' AND nomor_surat = ?)"
    );
    $chkDocById = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE id_penomoran = ?');
    $resetPen = $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'belum' WHERE id_penomoran = ?");

    foreach ($usedRows as $row) {
        $penId = (int) ($row['id_penomoran'] ?? 0);
        if ($penId <= 0) {
            continue;
        }
        $nomor = trim((string) ($row['nomor_surat'] ?? ''));
        if ($nomor !== '') {
            $chkDoc->execute([$penId, $nomor]);
            $count = (int) $chkDoc->fetchColumn();
        } else {
            $chkDocById->execute([$penId]);
            $count = (int) $chkDocById->fetchColumn();
        }
        if ($count === 0) {
            $resetPen->execute([$penId]);
        }
    }
};
