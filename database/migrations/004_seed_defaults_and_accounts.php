<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);

    $generatePassword = static function (int $length = 16): string {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*';
        $maxIndex = strlen($alphabet) - 1;
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $alphabet[random_int(0, $maxIndex)];
        }
        return $result;
    };

    // 1. Seed default app_settings values for Kantor SAR Kendari
    $appSetting = $pdo->query('SELECT * FROM app_settings WHERE id = 1')->fetch();
    $unitKerja = $appSetting['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari';
    $instansi = $appSetting['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan';

    if ($appSetting) {
        $ppkId = $appSetting['id_pejabat_ppk'] ?? null;
        if ($ppkId === null) {
            $stmt = $pdo->query(
                "SELECT id_pejabat FROM pejabat
                 WHERE is_active = 'yes' AND (LOWER(jabatan) LIKE '%ppk%' OR LOWER(jabatan) LIKE '%pembuat komitmen%')
                 LIMIT 1"
            );
            $found = $stmt->fetchColumn();
            $ppkId = $found !== false ? (int) $found : null;
        }

        $bendaharaId = $appSetting['id_pejabat_bendahara'] ?? null;
        if ($bendaharaId === null) {
            $stmt = $pdo->query(
                "SELECT id_pejabat FROM pejabat
                 WHERE is_active = 'yes' AND LOWER(jabatan) LIKE '%bendahara%'
                 LIMIT 1"
            );
            $found = $stmt->fetchColumn();
            $bendaharaId = $found !== false ? (int) $found : null;
        }

        $updSetting = $pdo->prepare(
            "UPDATE app_settings
             SET kode_unit_pencipta = COALESCE(NULLIF(kode_unit_pencipta, ''), 'SARKDI'),
                 kota_instansi = COALESCE(NULLIF(kota_instansi, ''), 'Kendari'),
                 kode_satker = COALESCE(NULLIF(kode_satker, ''), '614816'),
                 sptjm_kode_klas = COALESCE(NULLIF(sptjm_kode_klas, ''), 'KU.006'),
                 sptjm_start_urut = IF(sptjm_start_urut IS NULL OR sptjm_start_urut < 1, 1, sptjm_start_urut),
                 id_pejabat_ppk = COALESCE(id_pejabat_ppk, ?),
                 id_pejabat_bendahara = COALESCE(id_pejabat_bendahara, ?)
             WHERE id = 1"
        );
        $updSetting->execute([$ppkId, $bendaharaId]);
    }

    // 2. Seed new accounts idempotently (administrator, keuangan)
    $seedAccounts = [
        [
            'username' => 'administrator',
            'role' => 'administrator',
            'nama_lengkap' => 'Administrator Utama',
            'jabatan' => 'Administrator Sistem',
            'env' => 'SEED_ADMIN_PASSWORD',
        ],
        [
            'username' => 'keuangan',
            'role' => 'keuangan',
            'nama_lengkap' => 'Pengelola Keuangan',
            'jabatan' => 'Pengelola Keuangan / E-SPPD',
            'env' => 'SEED_KEUANGAN_PASSWORD',
        ],
    ];

    $checkUser = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $insertUser = $pdo->prepare(
        'INSERT INTO users (username, password, nama_lengkap, nip, jabatan, unit_kerja, instansi, role)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $createdCredentials = [];
    foreach ($seedAccounts as $acct) {
        $checkUser->execute([$acct['username']]);
        if ((int) $checkUser->fetchColumn() > 0) {
            continue;
        }

        $envPass = getenv($acct['env']);
        $isGenerated = ($envPass === false || $envPass === '');
        $plainPass = $isGenerated ? $generatePassword(16) : $envPass;
        $hash = password_hash($plainPass, PASSWORD_BCRYPT);

        $insertUser->execute([
            $acct['username'],
            $hash,
            $acct['nama_lengkap'],
            '-',
            $acct['jabatan'],
            $unitKerja,
            $instansi,
            $acct['role'],
        ]);

        if ($isGenerated) {
            $createdCredentials[] = [
                'username' => $acct['username'],
                'role' => $acct['role'],
                'password' => $plainPass,
                'source' => 'generated',
            ];
        }
    }

    if ($createdCredentials !== []) {
        $credLines = [];
        $credLines[] = '=== E-SAR Seeded Accounts (' . date('Y-m-d H:i:s T') . ') ===';
        $credLines[] = 'Segera ganti password awal melalui menu Profil.';
        foreach ($createdCredentials as $cred) {
            $line = "username={$cred['username']} role={$cred['role']} password={$cred['password']}";
            $credLines[] = $line;
            echo "[SEED] Created account: {$line}\n";
        }
        $credLines[] = '';

        $credFile = $root . '/.superpowers/sdd/2026-12-25-sarsip-mvc-keuangan/local_dev_creds.txt';
        $credDir = dirname($credFile);
        $oldUmask = umask(0077);
        try {
            if (!is_dir($credDir)) {
                @mkdir($credDir, 0700, true);
            }
            if (is_dir($credDir)) {
                $fh = @fopen($credFile, 'a');
                if ($fh !== false) {
                    @chmod($credFile, 0600);
                    if (flock($fh, LOCK_EX)) {
                        fwrite($fh, implode("\n", $credLines) . "\n");
                        fflush($fh);
                        flock($fh, LOCK_UN);
                    }
                    fclose($fh);
                }
            }
        } finally {
            umask($oldUmask);
        }
    }

    // 3. Update existing 5 jenis naskah pola_nomor & flags, and seed 4 additional types
    $standardPattern = '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';
    $jenisSpecs = [
        ['nama' => 'SK', 'kode' => 'SK', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
        ['nama' => 'Surat Perintah', 'kode' => 'SPRIN', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
        ['nama' => 'Surat Pernyataan', 'kode' => 'PNY', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
        ['nama' => 'Surat Keluar', 'kode' => 'B', 'pola' => '{SIFAT}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 'butuh_sifat' => 1, 'butuh_tujuan' => 1],
        ['nama' => 'Pengumuman', 'kode' => 'PENG', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
        ['nama' => 'Nota Dinas', 'kode' => 'ND', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
        ['nama' => 'Undangan', 'kode' => 'UN', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 1],
        ['nama' => 'Surat Edaran', 'kode' => 'SE', 'pola' => $standardPattern, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
        ['nama' => 'Surat Masuk', 'kode' => 'SM', 'pola' => null, 'butuh_sifat' => 0, 'butuh_tujuan' => 0],
    ];

    $findJenis = $pdo->prepare('SELECT id_jenis, pola_nomor FROM master_jenis_naskah WHERE nama_jenis = ? LIMIT 1');
    $updateJenis = $pdo->prepare(
        "UPDATE master_jenis_naskah
         SET kode_jenis = COALESCE(NULLIF(kode_jenis, ''), ?),
             pola_nomor = COALESCE(NULLIF(pola_nomor, ''), ?),
             butuh_sifat = ?,
             butuh_tujuan = ?,
             is_active = 1
         WHERE id_jenis = ?"
    );
    $insertJenis = $pdo->prepare(
        'INSERT INTO master_jenis_naskah (nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active)
         VALUES (?, ?, ?, ?, ?, 1)'
    );

    foreach ($jenisSpecs as $spec) {
        $findJenis->execute([$spec['nama']]);
        $existing = $findJenis->fetch();
        if ($existing) {
            $updateJenis->execute([
                $spec['kode'],
                $spec['pola'],
                $spec['butuh_sifat'],
                $spec['butuh_tujuan'],
                (int) $existing['id_jenis'],
            ]);
        } else {
            $insertJenis->execute([
                $spec['nama'],
                $spec['kode'],
                $spec['pola'],
                $spec['butuh_sifat'],
                $spec['butuh_tujuan'],
            ]);
        }
    }

    // 4. Seed sample master_akun_mak if empty
    $currentYear = (int) date('Y');
    $makCount = (int) $pdo->query('SELECT COUNT(*) FROM master_akun_mak')->fetchColumn();
    if ($makCount === 0) {
        $insMak = $pdo->prepare(
            'INSERT INTO master_akun_mak (kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $insMak->execute([
            '3948.QHC.001.411.524111',
            '524111',
            'Belanja Perjalanan Dinas Biasa / Operasi SAR',
            $currentYear,
            0.00,
        ]);
    }

    // 5. Seed sample master_sbu if empty
    $sbuCount = (int) $pdo->query('SELECT COUNT(*) FROM master_sbu')->fetchColumn();
    if ($sbuCount === 0) {
        $insSbu = $pdo->prepare(
            'INSERT INTO master_sbu
             (tipe_tarif, kategori_kegiatan, nama_tarif, provinsi, kota_tujuan, uang_harian, uang_penginapan, uang_transport, tahun_anggaran, is_active)
             VALUES (?, ?, ?, NULL, NULL, ?, 0.00, 0.00, ?, 1)'
        );
        $insSbu->execute([
            'uang_saku_kegiatan',
            'operasi_sar',
            'Uang Saku Ops SAR — Posko/Dukungan',
            130000.00,
            $currentYear,
        ]);
        $insSbu->execute([
            'uang_saku_kegiatan',
            'operasi_sar',
            'Uang Saku Ops SAR — Tim Lapangan',
            260000.00,
            $currentYear,
        ]);
    }
};
