<?php
declare(strict_types=1);

/**
 * 036: Perbarui 13 starter template Administrasi (is_custom = 0) dengan:
 *  - Spasi paragraf 1.5 konsisten (termasuk Family A: SPRIN, SPRIN_LAMP, SPPH, SK)
 *  - Tabel borderless 5-kolom dengan titik dua (:) sejajar pada Kepada (Nama / Pangkat / Jabatan / NIP)
 *  - Header Lampiran sejajar (Nomor / Tanggal)
 *  - Dasar hukum default UU Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan
 * Idempoten & tidak menimpa template yang sudah dimodifikasi pengguna.
 */
return static function (PDO $pdo): void {
    $seedFile = dirname(__DIR__) . '/seeds/administrasi_official_templates_data.php';
    require_once $seedFile;
    $officialTemplates = administrasi_official_templates_data();

    $selStmt = $pdo->prepare(
        "SELECT id_template, is_custom, blocks_json, default_blocks_json, page_style_json, default_page_style_json
         FROM pengadaan_template
         WHERE modul = 'administrasi' AND kode_dokumen = ?
         LIMIT 1"
    );
    $updBothStmt = $pdo->prepare(
        'UPDATE pengadaan_template
         SET blocks_json = ?, default_blocks_json = ?, page_style_json = ?, default_page_style_json = ?
         WHERE id_template = ?'
    );
    $updDefaultOnlyStmt = $pdo->prepare(
        'UPDATE pengadaan_template
         SET default_blocks_json = ?, default_page_style_json = ?
         WHERE id_template = ?'
    );
    $updBlocksStmt = $pdo->prepare(
        'UPDATE pengadaan_template
         SET blocks_json = ?, default_blocks_json = ?, default_page_style_json = ?
         WHERE id_template = ?'
    );
    $updStyleStmt = $pdo->prepare(
        'UPDATE pengadaan_template
         SET default_blocks_json = ?, page_style_json = ?, default_page_style_json = ?
         WHERE id_template = ?'
    );

    foreach ($officialTemplates as $tpl) {
        $kode = (string) $tpl['kode_dokumen'];
        $blocksJson = json_encode($tpl['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $pageStyleJson = json_encode($tpl['page_style'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $selStmt->execute([$kode]);
        $existing = $selStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($existing) || (int) ($existing['is_custom'] ?? 0) !== 0) {
            continue;
        }

        $id = (int) $existing['id_template'];
        $blocksUnchanged = (string) ($existing['blocks_json'] ?? '') === (string) ($existing['default_blocks_json'] ?? '');
        $styleUnchanged = (string) ($existing['page_style_json'] ?? '') === (string) ($existing['default_page_style_json'] ?? '');

        if ($blocksUnchanged && $styleUnchanged) {
            $updBothStmt->execute([$blocksJson, $blocksJson, $pageStyleJson, $pageStyleJson, $id]);
        } elseif ($blocksUnchanged) {
            $updBlocksStmt->execute([$blocksJson, $blocksJson, $pageStyleJson, $id]);
        } elseif ($styleUnchanged) {
            $updStyleStmt->execute([$blocksJson, $pageStyleJson, $pageStyleJson, $id]);
        } else {
            $updDefaultOnlyStmt->execute([$blocksJson, $pageStyleJson, $id]);
        }
    }
};
