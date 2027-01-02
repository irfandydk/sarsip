<?php
declare(strict_types=1);

/**
 * 039: Audit Data Hygiene, Kesiapan TA 2027, Kalender Hari Libur Resmi SKB 3 Menteri 2026–2027,
 *      Snapshot Saldo Cuti, Sinkronisasi Pejabat←Pegawai & Perbaikan Referensi Template PerLKPP 3/2026.
 * Idempoten.
 */
return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
    $uploadsDir = defined('UPLOADS_DIR') ? UPLOADS_DIR : ($root . '/uploads');

    // 1. Tambah kolom cuti_permohonan.saldo_snapshot_json bila belum ada
    try {
        $col = $pdo->query("SHOW COLUMNS FROM cuti_permohonan LIKE 'saldo_snapshot_json'")->fetch();
        if (!is_array($col)) {
            $pdo->exec('ALTER TABLE cuti_permohonan ADD COLUMN saldo_snapshot_json TEXT NULL AFTER dipotong_n');
        }
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
    }

    // 2. Hari Libur Nasional & Cuti Bersama Resmi (SKB 3 Menteri 2026 & 2027)
    try {
        $pdo->exec("DELETE FROM hari_libur WHERE tanggal = '2026-12-26'");

        $holidays = [
            // 2026 (sumber setneg.go.id — SKB 3 Menteri 2026)
            ['2026-01-01', 'Tahun Baru 2026 Masehi'],
            ['2026-01-16', 'Isra Mikraj Nabi Muhammad saw.'],
            ['2026-02-16', 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili'],
            ['2026-02-17', 'Tahun Baru Imlek 2577 Kongzili'],
            ['2026-03-18', 'Cuti Bersama Hari Suci Nyepi'],
            ['2026-03-19', 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
            ['2026-03-20', 'Cuti Bersama Hari Raya Idulfitri 1447 H'],
            ['2026-03-21', 'Hari Raya Idulfitri 1447 Hijriah'],
            ['2026-03-22', 'Hari Raya Idulfitri 1447 Hijriah'],
            ['2026-03-23', 'Cuti Bersama Hari Raya Idulfitri 1447 H'],
            ['2026-03-24', 'Cuti Bersama Hari Raya Idulfitri 1447 H'],
            ['2026-04-03', 'Wafat Yesus Kristus'],
            ['2026-04-05', 'Kebangkitan Yesus Kristus (Paskah)'],
            ['2026-05-01', 'Hari Buruh Internasional'],
            ['2026-05-14', 'Kenaikan Yesus Kristus'],
            ['2026-05-15', 'Cuti Bersama Kenaikan Yesus Kristus'],
            ['2026-05-27', 'Hari Raya Iduladha 1447 Hijriah'],
            ['2026-05-28', 'Cuti Bersama Hari Raya Iduladha 1447 H'],
            ['2026-05-31', 'Hari Raya Waisak 2570 BE'],
            ['2026-06-01', 'Hari Lahir Pancasila'],
            ['2026-06-16', '1 Muharam Tahun Baru Islam 1448 Hijriah'],
            ['2026-08-17', 'Proklamasi Kemerdekaan RI'],
            ['2026-08-25', 'Maulid Nabi Muhammad saw.'],
            ['2026-12-24', 'Cuti Bersama Kelahiran Yesus Kristus (Natal)'],
            ['2026-12-25', 'Kelahiran Yesus Kristus (Natal)'],

            // 2027 (SKB 3 Menteri No. 1205/2026, 3/2026, 2/2026)
            ['2027-01-01', 'Tahun Baru 2027 Masehi'],
            ['2027-01-05', 'Isra Mikraj Nabi Muhammad saw. 1448 H'],
            ['2027-02-05', 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili'],
            ['2027-02-06', 'Tahun Baru Imlek 2578 Kongzili'],
            ['2027-03-08', 'Hari Suci Nyepi (Tahun Baru Saka 1949)'],
            ['2027-03-09', 'Cuti Bersama Hari Raya Idulfitri 1448 H'],
            ['2027-03-10', 'Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-11', 'Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-12', 'Cuti Bersama Hari Raya Idulfitri 1448 H'],
            ['2027-03-15', 'Cuti Bersama Hari Raya Idulfitri 1448 H'],
            ['2027-03-25', 'Cuti Bersama Wafat Yesus Kristus'],
            ['2027-03-26', 'Wafat Yesus Kristus'],
            ['2027-03-28', 'Kebangkitan Yesus Kristus (Paskah)'],
            ['2027-05-01', 'Hari Buruh Internasional'],
            ['2027-05-06', 'Kenaikan Yesus Kristus'],
            ['2027-05-17', 'Hari Raya Iduladha 1448 Hijriah'],
            ['2027-05-18', 'Cuti Bersama Hari Raya Iduladha 1448 H'],
            ['2027-05-19', 'Cuti Bersama Hari Raya Waisak 2571 BE'],
            ['2027-05-20', 'Hari Raya Waisak 2571 BE'],
            ['2027-06-01', 'Hari Lahir Pancasila'],
            ['2027-06-06', '1 Muharam Tahun Baru Islam 1449 H'],
            ['2027-08-15', 'Maulid Nabi Muhammad saw. 1449 H'],
            ['2027-08-17', 'Proklamasi Kemerdekaan RI'],
            ['2027-12-24', 'Cuti Bersama Kelahiran Yesus Kristus (Natal)'],
            ['2027-12-25', 'Kelahiran Yesus Kristus (Natal)'],
            ['2027-12-26', 'Isra Mikraj Nabi Muhammad saw. 1449 H'],
        ];

        $upHl = $pdo->prepare(
            'INSERT INTO hari_libur (tanggal, keterangan) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE keterangan = VALUES(keterangan)'
        );
        foreach ($holidays as [$tgl, $ket]) {
            $upHl->execute([$tgl, $ket]);
        }
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
    }

    // 3. Kesiapan Master DIPA TA 2027 (idempoten)
    try {
        $has2027 = (int) ($pdo->query('SELECT COUNT(*) FROM master_dipa WHERE tahun_anggaran = 2027')->fetchColumn() ?: 0);
        if ($has2027 === 0) {
            $srcDipa = $pdo->query('SELECT * FROM master_dipa WHERE tahun_anggaran = 2026 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            if (is_array($srcDipa)) {
                $pdo->prepare(
                    'INSERT INTO master_dipa (
                        tahun_anggaran, kode_satker, nomor_dipa, tgl_dipa, revisi_ke,
                        id_pejabat_ppk, id_pejabat_bendahara,
                        sptjm_kode_klas, sptjm_start_urut,
                        spd_kode_prefix, spd_kode_klas, spd_start_urut,
                        keterangan, is_active
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    2027,
                    (string) ($srcDipa['kode_satker'] ?? '614816'),
                    'SP DIPA-107.01.01.' . ((string) ($srcDipa['kode_satker'] ?? '614816')) . '/2027',
                    '2026-12-01',
                    0,
                    $srcDipa['id_pejabat_ppk'] !== null ? (int) $srcDipa['id_pejabat_ppk'] : null,
                    $srcDipa['id_pejabat_bendahara'] !== null ? (int) $srcDipa['id_pejabat_bendahara'] : null,
                    (string) ($srcDipa['sptjm_kode_klas'] ?? 'KU.006'),
                    1,
                    (string) ($srcDipa['spd_kode_prefix'] ?? 'SPD'),
                    (string) ($srcDipa['spd_kode_klas'] ?? 'KU.01.03'),
                    1,
                    'Draft DIPA TA 2027 (silakan sesuaikan nomor & tanggal revisi)',
                    1,
                ]);
            }
        }
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
    }

    // 4. Kloning Master SBU 2026 -> 2027 bila belum ada baris 2027 (idempoten)
    try {
        $sbu2027Count = (int) ($pdo->query('SELECT COUNT(*) FROM master_sbu WHERE tahun_anggaran = 2027')->fetchColumn() ?: 0);
        if ($sbu2027Count === 0) {
            $pdo->exec(
                'INSERT INTO master_sbu (
                    tipe_tarif, kode_sbm, kelompok_sbm, sifat_biaya, kategori_kegiatan,
                    nama_tarif, provinsi, kota_tujuan, satuan, mata_uang,
                    uang_harian, uang_penginapan, uang_transport, rincian_json,
                    keterangan, tahun_anggaran, is_active
                )
                SELECT
                    tipe_tarif, kode_sbm, kelompok_sbm, sifat_biaya, kategori_kegiatan,
                    nama_tarif, provinsi, kota_tujuan, satuan, mata_uang,
                    uang_harian, uang_penginapan, uang_transport, rincian_json,
                    keterangan, 2027, is_active
                FROM master_sbu
                WHERE tahun_anggaran = 2026'
            );
        }
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
    }

    // 5. Sinkronisasi pejabat <- pegawai
    try {
        $pdo->exec(
            'UPDATE pejabat pj
             INNER JOIN pegawai pg ON pg.id_pegawai = pj.id_pegawai
             SET pj.nama_lengkap = pg.nama_lengkap,
                 pj.nip = pg.nip,
                 pj.pangkat_golongan = pg.pangkat_golongan,
                 pj.jabatan = pg.jabatan'
        );
    } catch (PDOException $e) {
        if (!in_array((string) $e->getCode(), ['42S02', '42S22'], true)) {
            throw $e;
        }
    }

    // 6. Perbaiki typo jabatan & alamat penyedia
    try {
        $pdo->exec("UPDATE pegawai SET jabatan = REPLACE(jabatan, 'Nakhkoda', 'Nakhoda') WHERE jabatan LIKE '%Nakhkoda%'");
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
    }
    try {
        $pdo->exec("UPDATE pengadaan_rekanan SET alamat = REPLACE(alamat, 'JI. A. Yani', 'Jl. A. Yani') WHERE alamat LIKE '%JI. A. Yani%'");
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
    }

    // 7. Bersihkan residu sequence & saldo hasil pengujian
    try {
        $pdo->exec('DELETE FROM penomoran_sequences WHERE tahun > 2027 OR tahun < 2024');
    } catch (PDOException) {
    }
    try {
        $pdo->exec('DELETE FROM cuti_sequences WHERE tahun > 2027 OR tahun < 2024');
        $cuti2027 = (int) ($pdo->query("SELECT COUNT(*) FROM cuti_permohonan WHERE YEAR(tgl_mulai) = 2027 OR YEAR(tgl_pengajuan) = 2027")->fetchColumn() ?: 0);
        if ($cuti2027 === 0) {
            $pdo->exec('DELETE FROM cuti_sequences WHERE tahun = 2027');
        }
    } catch (PDOException) {
    }
    try {
        $pdo->exec('DELETE FROM cuti_saldo WHERE periode_tahun > 2028');
    } catch (PDOException) {
    }
    try {
        $sptjm2027 = (int) ($pdo->query('SELECT COUNT(*) FROM sppd_sptjm WHERE tahun = 2027')->fetchColumn() ?: 0);
        if ($sptjm2027 === 0) {
            $pdo->exec('DELETE FROM sppd_sptjm_sequences WHERE tahun = 2027');
        }
    } catch (PDOException) {
    }

    // 8. Patch default_blocks_json template pengadaan yang masih menyebut PerLKPP 12/2021 -> 3/2026
    try {
        $tplRows = $pdo->query(
            "SELECT id_template, default_blocks_json
             FROM pengadaan_template
             WHERE modul = 'pengadaan'
               AND (default_blocks_json LIKE '%12 Tahun 2021%' OR default_blocks_json LIKE '%12/2021%')"
        )->fetchAll(PDO::FETCH_ASSOC);
        $updTpl = $pdo->prepare('UPDATE pengadaan_template SET default_blocks_json = ? WHERE id_template = ?');
        $perlkppOldRe = '/Peraturan\s+Lembaga\s+Kebijakan\s+Pengadaan\s+Barang\\\\?\/Jasa\s+Pemerintah\s*(?:\(LKPP\)\s*)?Nomor\s+12\s+Tahun\s+2021\s+tentang\s+Pedoman\s+Pelaksanaan\s+Pengadaan\s+Barang\\\\?\/Jasa\s+Pemerintah\s+Melalui\s+Penyedia/iu';
        $perlkppNewJson = 'Peraturan Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah Nomor 3 Tahun 2026 tentang Pedoman Persiapan dan Pelaksanaan Pengadaan Barang/Jasa Pemerintah Melalui Penyedia (Berita Negara RI Tahun 2026 Nomor 663)';
        foreach ($tplRows as $tr) {
            $orig = (string) ($tr['default_blocks_json'] ?? '');
            $patched = preg_replace($perlkppOldRe, $perlkppNewJson, $orig) ?? $orig;
            $patched = str_replace(
                ['Peraturan LKPP Nomor 12 Tahun 2021', 'PerLKPP Nomor 12 Tahun 2021', 'PerLKPP 12/2021', '12 Tahun 2021', '12/2021'],
                ['Peraturan LKPP Nomor 3 Tahun 2026', 'PerLKPP Nomor 3 Tahun 2026', 'PerLKPP 3/2026', '3 Tahun 2026', '3/2026'],
                $patched
            );
            if ($patched !== $orig) {
                $updTpl->execute([$patched, (int) $tr['id_template']]);
            }
        }
    } catch (PDOException) {
    }

    // 9. Bersihkan referensi file fisik yang hilang pada users.foto_path dan app_settings.kop_surat
    try {
        $uRows = $pdo->query("SELECT id_user, foto_path FROM users WHERE foto_path IS NOT NULL AND foto_path <> ''")->fetchAll(PDO::FETCH_ASSOC);
        $clrFoto = $pdo->prepare('UPDATE users SET foto_path = NULL WHERE id_user = ?');
        foreach ($uRows as $ur) {
            $fn = basename(trim((string) ($ur['foto_path'] ?? '')));
            if ($fn === '' || $fn === 'default_profile.png') {
                continue;
            }
            if (!is_file($uploadsDir . '/profil/' . $fn)) {
                $clrFoto->execute([(int) $ur['id_user']]);
            }
        }
    } catch (PDOException) {
    }
    try {
        $kop = trim((string) ($pdo->query('SELECT kop_surat FROM app_settings LIMIT 1')->fetchColumn() ?: ''));
        if ($kop !== '') {
            $kopFn = basename($kop);
            $exists = is_file($uploadsDir . '/' . $kopFn) || is_file($root . '/assets/' . $kopFn);
            if (!$exists) {
                $pdo->exec('UPDATE app_settings SET kop_surat = NULL');
            }
        }
    } catch (PDOException) {
    }
};
