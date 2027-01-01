<?php
declare(strict_types=1);

/**
 * 035: Perluas tabel surat_dinas untuk Unified Rich-Block Word Editor, TTD 3 mode + QR E-SAR,
 * serta ganti 11 starter template Administrasi lama (is_custom=0) dengan 13 template resmi
 * hasil analisis forensik OOXML 15 berkas Google Drive KPP Kendari.
 * Non-destruktif & idempoten.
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

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // 1. Extend surat_dinas schema non-destructively
    if (!$hasCol('surat_dinas', 'form_payload_json')) {
        $pdo->exec('ALTER TABLE `surat_dinas` ADD COLUMN `form_payload_json` LONGTEXT NULL AFTER `extra_tokens_json`');
    }
    if (!$hasCol('surat_dinas', 'blocks_json')) {
        $pdo->exec('ALTER TABLE `surat_dinas` ADD COLUMN `blocks_json` LONGTEXT NULL AFTER `form_payload_json`');
    }
    if (!$hasCol('surat_dinas', 'page_style_json')) {
        $pdo->exec('ALTER TABLE `surat_dinas` ADD COLUMN `page_style_json` LONGTEXT NULL AFTER `blocks_json`');
    }
    if (!$hasCol('surat_dinas', 'ttd_mode')) {
        $pdo->exec("ALTER TABLE `surat_dinas` ADD COLUMN `ttd_mode` ENUM('basah','srikandi','qr_esar') NOT NULL DEFAULT 'basah' AFTER `ttd_atas_nama`");
    }
    if (!$hasCol('surat_dinas', 'ttd_sub_mode')) {
        $pdo->exec("ALTER TABLE `surat_dinas` ADD COLUMN `ttd_sub_mode` ENUM('pangkat','nip') NOT NULL DEFAULT 'pangkat' AFTER `ttd_mode`");
    }
    if (!$hasCol('surat_dinas', 'qr_token')) {
        $pdo->exec('ALTER TABLE `surat_dinas` ADD COLUMN `qr_token` VARCHAR(64) NULL AFTER `ttd_sub_mode`');
    }
    if (!$hasCol('surat_dinas', 'rev')) {
        $pdo->exec('ALTER TABLE `surat_dinas` ADD COLUMN `rev` INT NOT NULL DEFAULT 0 AFTER `status`');
    }
    if (!$hasIndex('surat_dinas', 'idx_sd_qr_token')) {
        $pdo->exec('CREATE INDEX `idx_sd_qr_token` ON `surat_dinas` (`qr_token`)');
    }

    // 2. Load 13 official template definitions
    $seedFile = dirname(__DIR__) . '/seeds/administrasi_official_templates_data.php';
    require_once $seedFile;
    $officialTemplates = administrasi_official_templates_data();

    $jenisMap = [];
    foreach ($pdo->query('SELECT id_jenis, LOWER(TRIM(nama_jenis)) AS nama, UPPER(TRIM(kode_jenis)) AS kode FROM master_jenis_naskah') as $jRow) {
        $jenisMap[(string) $jRow['nama']] = (int) $jRow['id_jenis'];
        if (trim((string) $jRow['kode']) !== '') {
            $jenisMap['kode:' . (string) $jRow['kode']] = (int) $jRow['id_jenis'];
        }
    }
    $findJenis = static function (string $nama, string $kode = '') use ($jenisMap): ?int {
        $k = mb_strtolower(trim($nama), 'UTF-8');
        if (isset($jenisMap[$k])) {
            return $jenisMap[$k];
        }
        if ($kode !== '' && isset($jenisMap['kode:' . strtoupper($kode)])) {
            return $jenisMap['kode:' . strtoupper($kode)];
        }
        return null;
    };

    $selStmt = $pdo->prepare(
        "SELECT id_template, is_custom FROM pengadaan_template
         WHERE modul = 'administrasi' AND kode_dokumen = ?
         LIMIT 1"
    );
    $updStmt = $pdo->prepare(
        "UPDATE pengadaan_template
         SET kategori = ?, id_jenis_naskah = ?, nama_dokumen = ?, urutan = ?,
             orientation = ?, use_kop = ?, blocks_json = ?, default_blocks_json = ?,
             page_style_json = ?, default_page_style_json = ?
         WHERE id_template = ? AND is_custom = 0"
    );
    $insStmt = $pdo->prepare(
        "INSERT INTO pengadaan_template
         (modul, kode_dokumen, kategori, id_jenis_naskah, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, is_custom,
          blocks_json, default_blocks_json, page_style_json, default_page_style_json)
         VALUES ('administrasi', ?, ?, ?, ?, 'Persuratan Resmi', ?, 1, ?, ?, 0, ?, ?, ?, ?)"
    );

    $officialCodes = [];
    foreach ($officialTemplates as $tpl) {
        $kode = (string) $tpl['kode_dokumen'];
        $officialCodes[] = $kode;
        $idJenis = $findJenis((string) $tpl['jenis_nama'], (string) $tpl['jenis_kode']);
        $blocksJson = json_encode($tpl['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $pageStyleJson = json_encode($tpl['page_style'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $orient = ((string) ($tpl['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
        $useKop = !empty($tpl['use_kop']) ? 1 : 0;

        $selStmt->execute([$kode]);
        $existing = $selStmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($existing)) {
            if ((int) ($existing['is_custom'] ?? 0) === 0) {
                $updStmt->execute([
                    (string) $tpl['kategori'],
                    $idJenis,
                    (string) $tpl['nama_dokumen'],
                    (float) $tpl['urutan'],
                    $orient,
                    $useKop,
                    $blocksJson,
                    $blocksJson,
                    $pageStyleJson,
                    $pageStyleJson,
                    (int) $existing['id_template'],
                ]);
            }
        } else {
            $insStmt->execute([
                $kode,
                (string) $tpl['kategori'],
                $idJenis,
                (string) $tpl['nama_dokumen'],
                (float) $tpl['urutan'],
                $orient,
                $useKop,
                $blocksJson,
                $blocksJson,
                $pageStyleJson,
                $pageStyleJson,
            ]);
        }
    }

    // 3. Delete obsolete non-custom starter templates ONLY if not referenced by any surat_dinas row
    if ($officialCodes !== []) {
        $in = implode(',', array_fill(0, count($officialCodes), '?'));
        $delStmt = $pdo->prepare(
            "DELETE pt FROM pengadaan_template pt
             LEFT JOIN surat_dinas sd ON sd.id_template = pt.id_template
             WHERE pt.modul = 'administrasi'
               AND pt.is_custom = 0
               AND pt.kode_dokumen NOT IN ({$in})
               AND sd.id_surat_dinas IS NULL"
        );
        $delStmt->execute($officialCodes);
    }
};
