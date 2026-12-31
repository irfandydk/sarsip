<?php
declare(strict_types=1);

/**
 * Audit Tahap 3 (Kepegawaian) — migrasi idempoten:
 *  - K3-H01: tabel cuti_sequences + index tanggal pengajuan + unique nomor_surat (bila aman)
 *  - K3-H03: kolom bucket refund FIFO (dipotong_n2, dipotong_n1, dipotong_n)
 *  - K3-M15: FK sppd_peserta.id_pegawai -> pegawai; unique NIP bila tidak ada duplikat
 */
return static function (PDO $pdo): void {
    $db = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    $hasTable = static function (string $table) use ($pdo, $db): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $st->execute([$db, $table]);
        return (int) $st->fetchColumn() > 0;
    };
    $hasColumn = static function (string $table, string $col) use ($pdo, $db): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$db, $table, $col]);
        return (int) $st->fetchColumn() > 0;
    };
    $hasIndex = static function (string $table, string $index) use ($pdo, $db): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?');
        $st->execute([$db, $table, $index]);
        return (int) $st->fetchColumn() > 0;
    };

    // 1. cuti_sequences
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `cuti_sequences` (
    `tahun` INT NOT NULL,
    `last_urut` INT NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    if ($hasTable('cuti_permohonan')) {
        $pdo->exec(<<<'SQL'
INSERT IGNORE INTO cuti_sequences (tahun, last_urut)
SELECT YEAR(tgl_pengajuan), COALESCE(MAX(nomor_urut), 0)
FROM cuti_permohonan
WHERE nomor_urut IS NOT NULL AND tgl_pengajuan IS NOT NULL
GROUP BY YEAR(tgl_pengajuan)
SQL);
    }

    // 2. cuti_permohonan: index + unique nomor_surat + bucket refund
    if ($hasTable('cuti_permohonan')) {
        if (!$hasIndex('cuti_permohonan', 'idx_cuti_tgl_pengajuan')) {
            $pdo->exec('ALTER TABLE `cuti_permohonan` ADD INDEX `idx_cuti_tgl_pengajuan` (`tgl_pengajuan`)');
        }
        $dupNomor = (int) $pdo->query(
            "SELECT COUNT(*) FROM (SELECT nomor_surat FROM cuti_permohonan WHERE nomor_surat IS NOT NULL AND TRIM(nomor_surat) <> '' GROUP BY nomor_surat HAVING COUNT(*) > 1) d"
        )->fetchColumn();
        if ($dupNomor === 0 && !$hasIndex('cuti_permohonan', 'uq_cuti_nomor_surat')) {
            $pdo->exec('ALTER TABLE `cuti_permohonan` ADD UNIQUE KEY `uq_cuti_nomor_surat` (`nomor_surat`)');
        }
        foreach (['dipotong_n2', 'dipotong_n1', 'dipotong_n'] as $col) {
            if (!$hasColumn('cuti_permohonan', $col)) {
                $pdo->exec("ALTER TABLE `cuti_permohonan` ADD COLUMN `{$col}` INT NOT NULL DEFAULT 0");
            }
        }
    }

    // 3. FK sppd_peserta -> pegawai (hanya bila 0 orphan)
    if ($hasTable('sppd_peserta') && $hasTable('pegawai')) {
        $hasFk = false;
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sppd_peserta' AND CONSTRAINT_NAME = 'fk_sppd_peserta_pegawai'"
        );
        $st->execute([$db]);
        $hasFk = (int) $st->fetchColumn() > 0;
        if (!$hasFk) {
            $orphans = (int) $pdo->query(
                'SELECT COUNT(*) FROM sppd_peserta p LEFT JOIN pegawai g ON g.id_pegawai = p.id_pegawai WHERE g.id_pegawai IS NULL'
            )->fetchColumn();
            if ($orphans === 0) {
                $pdo->exec(
                    'ALTER TABLE `sppd_peserta` ADD CONSTRAINT `fk_sppd_peserta_pegawai`
                     FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE RESTRICT'
                );
            }
        }
    }

    // 4. unique NIP pegawai (hanya bila tidak ada duplikat non-kosong)
    if ($hasTable('pegawai')) {
        $dupNip = (int) $pdo->query(
            "SELECT COUNT(*) FROM (SELECT nip FROM pegawai WHERE nip IS NOT NULL AND TRIM(nip) <> '' GROUP BY nip HAVING COUNT(*) > 1) d"
        )->fetchColumn();
        if ($dupNip === 0 && !$hasIndex('pegawai', 'uq_pegawai_nip')) {
            $pdo->exec('ALTER TABLE `pegawai` ADD UNIQUE KEY `uq_pegawai_nip` (`nip`)');
        }
    }
};
