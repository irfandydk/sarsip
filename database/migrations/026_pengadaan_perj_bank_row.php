<?php
declare(strict_types=1);

/**
 * R-03 lanjutan: tambahkan baris "Bank / Rekening" ({{nama_bank}}) pada kv_table PERJ
 * di template pabrik agar PERJ mencetak nama bank lengkap ("Bank Mandiri"). Idempoten.
 */
return static function (PDO $pdo): void {
    try {
        $rows = $pdo->query("SELECT id_template, blocks_json, default_blocks_json FROM pengadaan_template WHERE kode_dokumen = 'PERJ' AND is_custom = 0")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return;
    }
    $upd = $pdo->prepare('UPDATE pengadaan_template SET blocks_json = ?, default_blocks_json = ? WHERE id_template = ?');
    foreach ($rows as $row) {
        $blocks = json_decode((string) $row['blocks_json'], true);
        $default = json_decode((string) $row['default_blocks_json'], true);
        if (!is_array($blocks)) {
            continue;
        }
        $inject = static function (array $blocks): array {
            foreach ($blocks as $bi => $blk) {
                if (!is_array($blk) || ($blk['type'] ?? '') !== 'kv_table' || !isset($blk['rows']) || !is_array($blk['rows'])) {
                    continue;
                }
                $hasNpwp = false;
                $hasBank = false;
                foreach ($blk['rows'] as $r) {
                    $lbl = strtolower((string) ($r['label'] ?? ''));
                    if (str_contains($lbl, 'npwp')) {
                        $hasNpwp = true;
                    }
                    if (str_contains($lbl, 'bank')) {
                        $hasBank = true;
                    }
                }
                if ($hasNpwp && !$hasBank) {
                    $blocks[$bi]['rows'][] = [
                        'label' => 'Bank / Rekening',
                        'value' => '{{nama_bank}} No. {{no_rekening}} a.n. {{atas_nama_rekening}}',
                    ];
                }
            }
            return $blocks;
        };
        $newBlocks = $inject($blocks);
        $newDefault = is_array($default) ? $inject($default) : $default;
        $upd->execute([
            json_encode($newBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $newDefault !== null ? json_encode($newDefault, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $row['default_blocks_json'],
            (int) $row['id_template'],
        ]);
    }
};
