<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
    if (!class_exists('Model') && is_file($root . '/core/Model.php')) {
        require_once $root . '/core/Model.php';
    }
    if (!class_exists('SppdModel') && is_file($root . '/models/SppdModel.php')) {
        require_once $root . '/models/SppdModel.php';
    }
    if (!class_exists('MasterMakModel') && is_file($root . '/models/MasterMakModel.php')) {
        require_once $root . '/models/MasterMakModel.php';
    }
    if (!class_exists('RkksParserService') && is_file($root . '/services/RkksParserService.php')) {
        require_once $root . '/services/RkksParserService.php';
    }

    $tableExists = static function (string $table) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);
        return ((int) $stmt->fetchColumn()) > 0;
    };

    $columnExists = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return ((int) $stmt->fetchColumn()) > 0;
    };

    $indexExists = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return ((int) $stmt->fetchColumn()) > 0;
    };

    $constraintExists = static function (string $table, string $constraintName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = \'FOREIGN KEY\''
        );
        $stmt->execute([$table, $constraintName]);
        return ((int) $stmt->fetchColumn()) > 0;
    };

    $addFk = static function (
        string $table,
        string $constraintName,
        string $column,
        string $refTable,
        string $refColumn,
        string $onDelete,
        string $onUpdate = 'NO ACTION'
    ) use ($pdo, $tableExists, $columnExists, $constraintExists, $indexExists): void {
        if (!$tableExists($table) || !$tableExists($refTable)) {
            return;
        }
        if (!$columnExists($table, $column) || !$columnExists($refTable, $refColumn)) {
            return;
        }
        if ($constraintExists($table, $constraintName)) {
            return;
        }
        $idxName = 'idx_fk_' . $constraintName;
        if (strlen($idxName) > 64) {
            $idxName = substr($idxName, 0, 64);
        }
        // Check if an index already starts with this column
        $hasLeadIdx = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND SEQ_IN_INDEX = 1'
        );
        $hasLeadIdx->execute([$table, $column]);
        if ((int) $hasLeadIdx->fetchColumn() === 0 && !$indexExists($table, $idxName)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$idxName}` (`{$column}`)");
        }
        $pdo->exec(
            "ALTER TABLE `{$table}`
             ADD CONSTRAINT `{$constraintName}`
             FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}` (`{$refColumn}`)
             ON DELETE {$onDelete} ON UPDATE {$onUpdate}"
        );
    };

    // 1. Extend pengadaan_kontrak.kode_akun and link id_mak -> master_akun_mak(id_mak)
    if ($tableExists('pengadaan_kontrak')) {
        if ($columnExists('pengadaan_kontrak', 'kode_akun')) {
            $colInfo = $pdo->prepare(
                "SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengadaan_kontrak' AND COLUMN_NAME = 'kode_akun'"
            );
            $colInfo->execute();
            $maxLen = (int) ($colInfo->fetchColumn() ?: 0);
            if ($maxLen < 100) {
                $pdo->exec('ALTER TABLE `pengadaan_kontrak` MODIFY COLUMN `kode_akun` VARCHAR(100) NULL DEFAULT NULL');
            }
        }
        if (!$columnExists('pengadaan_kontrak', 'id_mak')) {
            $pdo->exec('ALTER TABLE `pengadaan_kontrak` ADD COLUMN `id_mak` INT NULL DEFAULT NULL AFTER `kode_akun`');
        }
        if (!$indexExists('pengadaan_kontrak', 'idx_pk_mak')) {
            $pdo->exec('ALTER TABLE `pengadaan_kontrak` ADD INDEX `idx_pk_mak` (`id_mak`)');
        }

        // Backfill id_mak for existing contracts matching non-5241, non-51 accounts
        if ($tableExists('master_akun_mak')) {
            // Exact match on kode_akun + year
            $pdo->exec(
                "UPDATE pengadaan_kontrak k
                 INNER JOIN master_akun_mak m
                    ON m.kode_akun = k.kode_akun
                   AND m.tahun_anggaran = YEAR(COALESCE(k.tanggal_kontrak, k.created_at))
                   AND m.kode_mak NOT LIKE '5241%'
                   AND m.kode_mak NOT LIKE '51%'
                 SET k.id_mak = m.id_mak
                 WHERE k.id_mak IS NULL AND k.kode_akun IS NOT NULL AND TRIM(k.kode_akun) <> ''"
            );
            // Unambiguous match on 6-digit kode_mak within same year
            $pdo->exec(
                "UPDATE pengadaan_kontrak k
                 INNER JOIN (
                     SELECT kode_mak, tahun_anggaran, MIN(id_mak) AS id_mak
                     FROM master_akun_mak
                     WHERE kode_mak NOT LIKE '5241%' AND kode_mak NOT LIKE '51%'
                     GROUP BY kode_mak, tahun_anggaran
                     HAVING COUNT(*) = 1
                 ) m ON m.kode_mak = k.kode_akun
                    AND m.tahun_anggaran = YEAR(COALESCE(k.tanggal_kontrak, k.created_at))
                 SET k.id_mak = m.id_mak
                 WHERE k.id_mak IS NULL AND k.kode_akun IS NOT NULL AND TRIM(k.kode_akun) <> ''"
            );
            // Clear any orphan id_mak just in case
            $pdo->exec(
                'UPDATE pengadaan_kontrak k
                 LEFT JOIN master_akun_mak m ON m.id_mak = k.id_mak
                 SET k.id_mak = NULL
                 WHERE k.id_mak IS NOT NULL AND m.id_mak IS NULL'
            );
        }

        $addFk('pengadaan_kontrak', 'fk_pk_mak', 'id_mak', 'master_akun_mak', 'id_mak', 'RESTRICT', 'CASCADE');
    }

    // 2. Clean cross-module orphan references before enforcing FKs
    if ($tableExists('sppd_perjalanan')) {
        if ($tableExists('documents')) {
            $pdo->exec(
                'UPDATE sppd_perjalanan s
                 LEFT JOIN documents d ON d.id_doc = s.id_doc
                 SET s.id_doc = NULL
                 WHERE s.id_doc IS NOT NULL AND d.id_doc IS NULL'
            );
        }
        if ($tableExists('penomoran_surat')) {
            $pdo->exec(
                'UPDATE sppd_perjalanan s
                 LEFT JOIN penomoran_surat p ON p.id_penomoran = s.id_penomoran
                 SET s.id_penomoran = NULL
                 WHERE s.id_penomoran IS NOT NULL AND p.id_penomoran IS NULL'
            );
        }
        if ($tableExists('pejabat')) {
            foreach (['id_pejabat_spt', 'id_pejabat_ppk', 'id_pejabat_bendahara'] as $col) {
                if ($columnExists('sppd_perjalanan', $col)) {
                    $pdo->exec(
                        "UPDATE sppd_perjalanan s
                         LEFT JOIN pejabat p ON p.id_pejabat = s.`{$col}`
                         SET s.`{$col}` = NULL
                         WHERE s.`{$col}` IS NOT NULL AND p.id_pejabat IS NULL"
                    );
                }
            }
        }
    }

    if ($tableExists('documents')) {
        if ($tableExists('penomoran_surat')) {
            $pdo->exec(
                'UPDATE documents d
                 LEFT JOIN penomoran_surat p ON p.id_penomoran = d.id_penomoran
                 SET d.id_penomoran = NULL
                 WHERE d.id_penomoran IS NOT NULL AND p.id_penomoran IS NULL'
            );
        }
        if ($tableExists('users')) {
            $pdo->exec(
                'UPDATE documents d
                 LEFT JOIN users u ON u.id_user = d.id_user
                 SET d.id_user = NULL
                 WHERE d.id_user IS NOT NULL AND u.id_user IS NULL'
            );
        }
    }

    if ($tableExists('doc_signers') && $tableExists('pejabat')) {
        $pdo->exec(
            'DELETE ds FROM doc_signers ds
             LEFT JOIN pejabat p ON p.id_pejabat = ds.id_pejabat
             WHERE ds.id_pejabat IS NOT NULL AND p.id_pejabat IS NULL'
        );
    }

    if ($tableExists('cuti_permohonan') && $tableExists('pejabat')) {
        foreach (['id_pejabat', 'id_atasan'] as $col) {
            if ($columnExists('cuti_permohonan', $col)) {
                $pdo->exec(
                    "UPDATE cuti_permohonan c
                     LEFT JOIN pejabat p ON p.id_pejabat = c.`{$col}`
                     SET c.`{$col}` = NULL
                     WHERE c.`{$col}` IS NOT NULL AND p.id_pejabat IS NULL"
                );
            }
        }
    }

    // 3. Enforce cross-module FK constraints
    $addFk('documents', 'fk_documents_penomoran', 'id_penomoran', 'penomoran_surat', 'id_penomoran', 'SET NULL');
    $addFk('documents', 'fk_documents_user', 'id_user', 'users', 'id_user', 'SET NULL');
    $addFk('doc_signers', 'fk_doc_signers_pejabat', 'id_pejabat', 'pejabat', 'id_pejabat', 'RESTRICT');
    $addFk('sppd_perjalanan', 'fk_sppd_doc', 'id_doc', 'documents', 'id_doc', 'SET NULL');
    $addFk('sppd_perjalanan', 'fk_sppd_penomoran', 'id_penomoran', 'penomoran_surat', 'id_penomoran', 'SET NULL');
    $addFk('sppd_perjalanan', 'fk_sppd_pejabat_spt', 'id_pejabat_spt', 'pejabat', 'id_pejabat', 'SET NULL');
    $addFk('sppd_perjalanan', 'fk_sppd_pejabat_ppk', 'id_pejabat_ppk', 'pejabat', 'id_pejabat', 'SET NULL');
    $addFk('sppd_perjalanan', 'fk_sppd_pejabat_bendahara', 'id_pejabat_bendahara', 'pejabat', 'id_pejabat', 'SET NULL');
    $addFk('cuti_permohonan', 'fk_cuti_pejabat', 'id_pejabat', 'pejabat', 'id_pejabat', 'SET NULL');
    $addFk('cuti_permohonan', 'fk_cuti_atasan', 'id_atasan', 'pejabat', 'id_pejabat', 'SET NULL');

    // 4. Import all non-51 RKKS accounts from reference PDF if present
    $uploadsDir = defined('UPLOADS_DIR') ? UPLOADS_DIR : ($root . '/uploads');
    $rkksPath = null;
    $defaultRkks = $uploadsDir . '/acuan_keuangan/64793cc8091dfcf0bce49355dec472cf.pdf';
    if (is_file($defaultRkks)) {
        $rkksPath = $defaultRkks;
    } elseif ($tableExists('keuangan_dokumen_acuan')) {
        $acStmt = $pdo->query(
            "SELECT file_path FROM keuangan_dokumen_acuan
             WHERE modul = 'master_mak'
             ORDER BY tahun_anggaran DESC, id_acuan DESC
             LIMIT 1"
        );
        $fp = (string) ($acStmt ? ($acStmt->fetchColumn() ?: '') : '');
        if ($fp !== '' && basename($fp) === $fp) {
            $cand = $uploadsDir . '/acuan_keuangan/' . $fp;
            if (is_file($cand)) {
                $rkksPath = $cand;
            }
        }
    }

    if ($rkksPath !== null && class_exists('RkksParserService') && class_exists('MasterMakModel')) {
        $parsed = RkksParserService::parsePdfFile($rkksPath, null, null, '51');
        if (!empty($parsed['items']) && is_array($parsed['items'])) {
            (new MasterMakModel($pdo))->importRkksItems($parsed['items'], 'upsert');
        }
    }

    // 5. Reconcile the 8 master_jra rows with NULL kode_klasifikasi
    if ($tableExists('master_jra')) {
        $pdo->exec(
            "UPDATE master_jra
             SET kode_klasifikasi = 'HM.01.02', is_default_for_kode = 0
             WHERE kode_seri IN ('FAS-HM-19','FAS-HM-20','FAS-HM-21','FAS-HM-22','FAS-HM-23','FAS-HM-24','FAS-HM-25')
               AND (kode_klasifikasi IS NULL OR TRIM(kode_klasifikasi) = '')"
        );
        $pdo->exec(
            "UPDATE master_jra
             SET kode_klasifikasi = 'HK.02.01', is_default_for_kode = 0
             WHERE kode_seri = 'SUB-KBJ-01'
               AND (kode_klasifikasi IS NULL OR TRIM(kode_klasifikasi) = '')"
        );
    }
};
