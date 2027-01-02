<?php
declare(strict_types=1);

/**
 * 037: Seed 30 template Bank Format Surat Siap Pakai (KPP Kendari / BASARNAS)
 * dalam format blok v2 berpenanda `bind` untuk Mode Hybrid.
 * Tidak menghapus atau menimpa 13 template dasar maupun template kustom (is_custom = 1).
 * Idempoten.
 */
return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
    require_once $root . '/services/doc_template/TemplateBlockNormalizer.php';
    require_once dirname(__DIR__) . '/seeds/administrasi_bank_templates_data.php';

    $templates = administrasi_bank_templates_data();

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
         VALUES ('administrasi', ?, ?, ?, ?, 'Bank Format Siap Pakai', ?, 1, ?, ?, 0, ?, ?, ?, ?)"
    );

    foreach ($templates as $tpl) {
        $kode = (string) $tpl['kode_dokumen'];
        $idJenis = $findJenis((string) $tpl['jenis_nama'], (string) $tpl['jenis_kode']);
        $cleanBlocks = TemplateBlockNormalizer::sanitizeBlocks($tpl['blocks']);
        $blocksJson = json_encode($cleanBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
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
};
