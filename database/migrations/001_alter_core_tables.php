<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $hasColumn = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $addColumnIfMissing = static function (string $table, string $column, string $definition) use ($pdo, $hasColumn): void {
        if (!$hasColumn($table, $column)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    };

    // 1. users.role normalization & enum restriction to 4 active roles
    $pdo->exec(
        "UPDATE users
         SET role = 'admin'
         WHERE role IS NULL OR role NOT IN ('administrator', 'admin', 'kepegawaian', 'keuangan')"
    );

    $colStmt = $pdo->query(
        "SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'"
    );
    $roleMeta = $colStmt->fetch();
    $targetEnum = "enum('administrator','admin','kepegawaian','keuangan')";
    if (
        !$roleMeta
        || strtolower((string) $roleMeta['COLUMN_TYPE']) !== $targetEnum
        || (string) $roleMeta['IS_NULLABLE'] !== 'NO'
        || (string) $roleMeta['COLUMN_DEFAULT'] !== 'admin'
    ) {
        $pdo->exec(
            "ALTER TABLE `users`
             MODIFY COLUMN `role` ENUM('administrator','admin','kepegawaian','keuangan') NOT NULL DEFAULT 'admin'"
        );
    }

    // 2. app_settings additive columns
    $addColumnIfMissing('app_settings', 'kode_unit_pencipta', "VARCHAR(30) NULL DEFAULT 'SARKDI'");
    $addColumnIfMissing('app_settings', 'kota_instansi', "VARCHAR(100) NULL DEFAULT 'Kendari'");
    $addColumnIfMissing('app_settings', 'kode_satker', 'VARCHAR(30) NULL');
    $addColumnIfMissing('app_settings', 'tgl_dipa', 'DATE NULL');
    $addColumnIfMissing('app_settings', 'nomor_dipa', 'VARCHAR(150) NULL');
    $addColumnIfMissing('app_settings', 'id_pejabat_ppk', 'INT NULL');
    $addColumnIfMissing('app_settings', 'id_pejabat_bendahara', 'INT NULL');
    $addColumnIfMissing('app_settings', 'sptjm_kode_klas', "VARCHAR(30) NULL DEFAULT 'KU.006'");
    $addColumnIfMissing('app_settings', 'sptjm_start_urut', 'INT NOT NULL DEFAULT 1');

    // 3. pegawai additive columns
    $addColumnIfMissing('pegawai', 'pangkat_golongan', 'VARCHAR(100) NULL');
    $addColumnIfMissing('pegawai', 'tingkat_biaya', "ENUM('A','B','C','D') NOT NULL DEFAULT 'C'");
    $addColumnIfMissing('pegawai', 'tanggal_lahir', 'DATE NULL');
    $addColumnIfMissing('pegawai', 'no_rekening', 'VARCHAR(50) NULL');
    $addColumnIfMissing('pegawai', 'nama_bank', 'VARCHAR(80) NULL');

    // 4. cuti_permohonan additive column
    $addColumnIfMissing('cuti_permohonan', 'nomor_urut', 'INT NULL');

    // 5. master_jenis_naskah additive columns
    $addColumnIfMissing('master_jenis_naskah', 'pola_nomor', 'VARCHAR(150) NULL');
    $addColumnIfMissing('master_jenis_naskah', 'butuh_sifat', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumnIfMissing('master_jenis_naskah', 'butuh_tujuan', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumnIfMissing('master_jenis_naskah', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1');

    // 6. penomoran_surat additive columns
    $addColumnIfMissing('penomoran_surat', 'sifat_surat', 'VARCHAR(10) NULL');
    $addColumnIfMissing('penomoran_surat', 'created_by', 'INT NULL');

    // 7. documents additive column (existing SQL views list explicit columns so they remain intact)
    $addColumnIfMissing('documents', 'tgl_terima', 'DATE NULL');
};
