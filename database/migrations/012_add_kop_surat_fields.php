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

    $columns = [
        'kop_judul_baris_1' => "VARCHAR(150) NULL DEFAULT 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'",
        'kop_judul_baris_2' => "VARCHAR(150) NULL DEFAULT 'KANTOR PENCARIAN DAN PERTOLONGAN'",
        'kop_judul_baris_3' => "VARCHAR(150) NULL DEFAULT 'KENDARI'",
        'kop_alamat_baris_1' => "VARCHAR(200) NULL DEFAULT 'Jl. Kapten Pierre Tendean No. 91'",
        'kop_alamat_baris_2' => "VARCHAR(200) NULL DEFAULT 'Kec. Baruga Kota Kendari 93116'",
        'website_instansi' => "VARCHAR(150) NULL DEFAULT 'http://www.basarnas.go.id'",
        'fax_instansi' => "VARCHAR(50) NULL DEFAULT '(0401) 3196558'",
        'emergency_telp' => "VARCHAR(50) NULL DEFAULT '115'",
        'emergency_fax' => "VARCHAR(50) NULL DEFAULT '-'",
    ];

    foreach ($columns as $col => $def) {
        if (!$hasColumn('app_settings', $col)) {
            $pdo->exec("ALTER TABLE `app_settings` ADD COLUMN `{$col}` {$def}");
        }
    }

    // Backfill NULL/empty values on existing row(s) with official KOP defaults
    $defaults = [
        'kop_judul_baris_1' => 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN',
        'kop_judul_baris_2' => 'KANTOR PENCARIAN DAN PERTOLONGAN',
        'kop_judul_baris_3' => 'KENDARI',
        'kop_alamat_baris_1' => 'Jl. Kapten Pierre Tendean No. 91',
        'kop_alamat_baris_2' => 'Kec. Baruga Kota Kendari 93116',
        'website_instansi' => 'http://www.basarnas.go.id',
        'fax_instansi' => '(0401) 3196558',
        'emergency_telp' => '115',
        'emergency_fax' => '-',
    ];

    $stmt = $pdo->query('SELECT * FROM `app_settings` ORDER BY `id` ASC LIMIT 1');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (is_array($row)) {
        $id = (int) $row['id'];
        $sets = [];
        $params = [];

        foreach ($defaults as $col => $val) {
            $cur = trim((string) ($row[$col] ?? ''));
            if ($cur === '') {
                $sets[] = "`{$col}` = ?";
                $params[] = $val;
            }
        }

        // Normalize legacy phone and email formatting to match official KOP
        $telp = trim((string) ($row['telepon_instansi'] ?? ''));
        if ($telp === '' || $telp === '+62 4013196557') {
            $sets[] = '`telepon_instansi` = ?';
            $params[] = '(0401) 3196557';
        }
        $email = trim((string) ($row['email_instansi'] ?? ''));
        if ($email === 'Kendari@basarnas.go.id') {
            $sets[] = '`email_instansi` = ?';
            $params[] = 'kendari@basarnas.go.id';
        }

        // Sync stale logo_path to live logo if logo_path file is missing in assets/
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        $logoPath = trim((string) ($row['logo_path'] ?? ''));
        $logoFile = trim((string) ($row['logo'] ?? ''));
        $logoPathExists = ($logoPath !== '' && basename($logoPath) === $logoPath && is_file($root . '/assets/' . $logoPath));
        $logoFileExists = ($logoFile !== '' && basename($logoFile) === $logoFile && is_file($root . '/assets/' . $logoFile));
        if (!$logoPathExists && $logoFileExists) {
            $sets[] = '`logo_path` = ?';
            $params[] = $logoFile;
        }

        if ($sets !== []) {
            $params[] = $id;
            $upd = $pdo->prepare('UPDATE `app_settings` SET ' . implode(', ', $sets) . ' WHERE `id` = ?');
            $upd->execute($params);
        }
    }
};
