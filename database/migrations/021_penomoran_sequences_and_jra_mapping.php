<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    // 1. Atomic per-(tahun, kategori) counter table mirroring sppd_sptjm_sequences
    //    Eliminates InnoDB gap-lock + insert-intention deadlocks (1213) on penomoran_surat.
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `penomoran_sequences` (
    `tahun` SMALLINT UNSIGNED NOT NULL,
    `kategori` VARCHAR(100) NOT NULL,
    `last_urut` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`tahun`, `kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // 2. Idempotent backfill from existing penomoran_surat rows
    $pdo->exec(<<<'SQL'
INSERT INTO `penomoran_sequences` (`tahun`, `kategori`, `last_urut`)
SELECT YEAR(`tanggal`) AS `tahun`, `kategori`, MAX(COALESCE(`nomor_urut`, 0)) AS `last_urut`
FROM `penomoran_surat`
WHERE `tanggal` IS NOT NULL AND `kategori` IS NOT NULL AND TRIM(`kategori`) <> ''
GROUP BY YEAR(`tanggal`), `kategori`
ON DUPLICATE KEY UPDATE `last_urut` = GREATEST(`last_urut`, VALUES(`last_urut`))
SQL);

    // Pre-seed current year rows for all active non-Surat Masuk naskah types
    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
    $currentYear = (int) (new DateTimeImmutable('now', $tz))->format('Y');
    $seedStmt = $pdo->prepare(
        'INSERT IGNORE INTO `penomoran_sequences` (`tahun`, `kategori`, `last_urut`) VALUES (?, ?, 0)'
    );
    $jenisRows = $pdo->query(
        "SELECT nama_jenis FROM master_jenis_naskah
         WHERE is_active = 1 AND LOWER(TRIM(nama_jenis)) <> 'surat masuk'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($jenisRows as $namaJenis) {
        $clean = trim((string) $namaJenis);
        if ($clean !== '') {
            $seedStmt->execute([$currentYear, $clean]);
        }
    }

    // 3. Idempotent PED-1/2020 JRA classification mapping corrections (M-06)
    //    Preserves exact 366-row count; fixes wrong parent defaults for HK.02, KP.04, and DI.02.
    $jraUpdates = [
        ['FAS-HK-11', 'HK.02.07', 1],
        ['FAS-HK-13', 'HK.02.09', 1],
        ['FAS-KP-30', 'KP.04.01', 1],
        ['FAS-KP-31', 'KP.04.02', 1],
        ['FAS-KP-32', 'KP.04.03', 1],
        ['FAS-KP-33', 'KP.04.03', 0],
        ['FAS-KP-34', 'KP.04.04', 1],
        ['FAS-DI-06', 'DI.02.01', 1],
        ['FAS-DI-07', 'DI.02.02', 1],
        ['FAS-DI-08', 'DI.02.03', 1],
        ['FAS-DI-09', 'DI.02.04', 1],
        ['FAS-DI-10', 'DI.02.04', 0],
        ['FAS-DI-11', 'DI.02.05', 1],
        ['FAS-DI-12', 'DI.02.06', 1],
        ['FAS-DI-13', 'DI.02.07', 1],
        ['FAS-DI-14', 'DI.02.07', 0],
    ];
    $updJra = $pdo->prepare(
        'UPDATE `master_jra`
         SET `kode_klasifikasi` = ?, `is_default_for_kode` = ?
         WHERE `kode_seri` = ?'
    );
    foreach ($jraUpdates as [$kodeSeri, $kodeKlas, $isDefault]) {
        $updJra->execute([$kodeKlas, $isDefault, $kodeSeri]);
    }
};
