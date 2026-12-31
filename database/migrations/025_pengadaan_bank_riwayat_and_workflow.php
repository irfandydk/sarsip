<?php
declare(strict_types=1);

/**
 * Tahap 4 lanjutan:
 *  - R-03: normalisasi idempoten 'Bank {{nama_bank}}' -> '{{nama_bank}}' pada template SPK pabrik
 *    (mencegah "Bank Mandiri" terpotong / "Bank Bank Mandiri").
 *  - Workflow: perluas ENUM pengadaan_dokumen_riwayat.peristiwa dengan 'batal_kontrak' & 'pulih_kontrak'.
 * Idempoten: aman dijalankan berulang.
 */
return static function (PDO $pdo): void {
    // 1. ENUM riwayat kontrak
    try {
        $col = $pdo->query(
            "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengadaan_dokumen_riwayat' AND COLUMN_NAME = 'peristiwa'"
        );
        $type = $col !== false ? (string) $col->fetchColumn() : '';
        if ($type !== '' && !str_contains($type, 'batal_kontrak')) {
            $pdo->exec(
                "ALTER TABLE `pengadaan_dokumen_riwayat`
                 MODIFY COLUMN `peristiwa` ENUM('hapus','ganti_pdf','pembersihan','ganti_nomor','batal_kontrak','pulih_kontrak') NOT NULL"
            );
        }
    } catch (Throwable) {
        // Tabel belum ada pada instalasi lama — 019 akan membuatnya dengan definisi terbaru.
    }

    // 2. Normalisasi bank pada template pabrik (R-03)
    try {
        $hasIsCustom = (bool) $pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengadaan_template' AND COLUMN_NAME = 'is_custom'"
        )->fetchColumn();
        $where = $hasIsCustom ? " WHERE `kode_dokumen` = 'SPK' AND `is_custom` = 0" : " WHERE `kode_dokumen` = 'SPK'";
        foreach (['blocks_json', 'default_blocks_json'] as $colName) {
            $pdo->exec(
                "UPDATE `pengadaan_template`
                 SET `{$colName}` = REPLACE(`{$colName}`, 'Bank {{nama_bank}}', '{{nama_bank}}')" . $where
            );
        }
    } catch (Throwable) {
        // Abaikan bila tabel belum ada; seed sudah menggunakan teks yang benar.
    }
};
