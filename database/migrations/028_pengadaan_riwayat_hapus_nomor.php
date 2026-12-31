<?php
declare(strict_types=1);

/**
 * 028: Tambah peristiwa 'hapus_nomor' pada riwayat dokumen pengadaan
 * agar penghapusan nomor dokumen memiliki jejak audit. Idempoten.
 */
return static function (PDO $pdo): void {
    try {
        $col = $pdo->query(
            "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengadaan_dokumen_riwayat' AND COLUMN_NAME = 'peristiwa'"
        );
        $type = $col !== false ? (string) $col->fetchColumn() : '';
        if ($type !== '' && !str_contains($type, 'hapus_nomor')) {
            $pdo->exec(
                "ALTER TABLE `pengadaan_dokumen_riwayat`
                 MODIFY COLUMN `peristiwa` ENUM('hapus','ganti_pdf','pembersihan','ganti_nomor','batal_kontrak','pulih_kontrak','hapus_nomor') NOT NULL"
            );
        }
    } catch (Throwable) {
        // Tabel belum ada pada instalasi lama — 019 akan membuatnya.
    }
};
