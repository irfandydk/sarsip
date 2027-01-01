<?php
declare(strict_types=1);

/**
 * 031: Tambah kolom status_kepegawaian & tmt_jabatan pada tabel pegawai,
 * backfill status PNS/PPPK Penuh Waktu/PPPK Paruh Waktu (mempertahankan nilai 'V' pada pangkat_golongan),
 * serta perbaiki typo 'Masyakarat' -> 'Masyarakat' pada jabatan Pranata Hubungan Masyarakat.
 * Idempoten.
 */
return static function (PDO $pdo): void {
    $hasCol = static function (string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pegawai' AND COLUMN_NAME = ?"
        );
        $stmt->execute([$column]);
        return (int) $stmt->fetchColumn() > 0;
    };

    if (!$hasCol('status_kepegawaian')) {
        $pdo->exec(
            "ALTER TABLE `pegawai`
             ADD COLUMN `status_kepegawaian` ENUM('pns','pppk_penuh_waktu','pppk_paruh_waktu')
             NOT NULL DEFAULT 'pns' AFTER `nip`"
        );
    }

    if (!$hasCol('tmt_jabatan')) {
        $pdo->exec(
            "ALTER TABLE `pegawai`
             ADD COLUMN `tmt_jabatan` DATE NULL AFTER `tmt_cpns`"
        );
    }

    // Backfill PPPK Penuh Waktu (NIP digit 13-14 = '21' dan pangkat_golongan terisi, mis. 'V' — nilai 'V' tetap dipertahankan)
    $pdo->exec(
        "UPDATE `pegawai`
         SET `status_kepegawaian` = 'pppk_penuh_waktu'
         WHERE `status_kepegawaian` = 'pns'
           AND SUBSTRING(REPLACE(REPLACE(REPLACE(COALESCE(`nip`, ''), '.', ''), ' ', ''), '-', ''), 13, 2) = '21'
           AND TRIM(COALESCE(`pangkat_golongan`, '')) <> ''"
    );

    // Backfill PPPK Paruh Waktu (NIP digit 13-14 = '21' dan pangkat_golongan kosong)
    $pdo->exec(
        "UPDATE `pegawai`
         SET `status_kepegawaian` = 'pppk_paruh_waktu'
         WHERE `status_kepegawaian` = 'pns'
           AND SUBSTRING(REPLACE(REPLACE(REPLACE(COALESCE(`nip`, ''), '.', ''), ' ', ''), '-', ''), 13, 2) = '21'
           AND TRIM(COALESCE(`pangkat_golongan`, '')) = ''"
    );

    // Perbaikan typo jabatan eksisting
    $pdo->exec(
        "UPDATE `pegawai`
         SET `jabatan` = 'Pranata Hubungan Masyarakat Ahli Pertama'
         WHERE TRIM(`jabatan`) = 'Pranata Hubungan Masyakarat Ahli Pertama'"
    );
};
