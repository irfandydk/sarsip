<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/PengadaanTextRuns.php';

return static function (PDO $pdo): void {
    // 1. Akun default role 'pengadaan' (idempoten)
    $userCheck = $pdo->prepare("SELECT id_user FROM users WHERE username = 'pengadaan' LIMIT 1");
    $userCheck->execute();
    if (!$userCheck->fetchColumn()) {
        $hash = password_hash('Kendari2026', PASSWORD_BCRYPT);
        $insUser = $pdo->prepare(
            "INSERT INTO users (username, password, nama_lengkap, jabatan, role)
             VALUES ('pengadaan', ?, 'Pengelola Pengadaan', 'Pengelola Pengadaan Barang & Jasa', 'pengadaan')"
        );
        $insUser->execute([$hash]);
    }

    // 2. Pejabat Pengadaan: USMAN S.Sos., M.M. (NIP 198010102006041002)
    $usmanNip = '198010102006041002';
    $pegStmt = $pdo->prepare('SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan FROM pegawai WHERE nip = ? LIMIT 1');
    $pegStmt->execute([$usmanNip]);
    $usmanPeg = $pegStmt->fetch(PDO::FETCH_ASSOC);

    $pejStmt = $pdo->prepare('SELECT id_pejabat, jabatan_pengelola_keuangan FROM pejabat WHERE nip = ? LIMIT 1');
    $pejStmt->execute([$usmanNip]);
    $usmanPej = $pejStmt->fetch(PDO::FETCH_ASSOC);

    if (is_array($usmanPej)) {
        $currentJab = trim((string) ($usmanPej['jabatan_pengelola_keuangan'] ?? ''));
        if ($currentJab === '') {
            $pdo->prepare("UPDATE pejabat SET jabatan_pengelola_keuangan = 'Pejabat Pengadaan', is_active = 'yes' WHERE id_pejabat = ?")
                ->execute([(int) $usmanPej['id_pejabat']]);
        }
    } elseif (is_array($usmanPeg)) {
        $pdo->prepare(
            "INSERT INTO pejabat (id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, jabatan_pengelola_keuangan, is_active)
             VALUES (?, ?, ?, ?, ?, 'Pejabat Pengadaan', 'yes')"
        )->execute([
            (int) $usmanPeg['id_pegawai'],
            (string) $usmanPeg['nama_lengkap'],
            (string) $usmanPeg['nip'],
            $usmanPeg['pangkat_golongan'] ?? null,
            $usmanPeg['jabatan'] ?? null,
        ]);
    } else {
        error_log("Migration 020: pegawai dengan NIP {$usmanNip} tidak ditemukan; pendaftaran Pejabat Pengadaan dilewati.");
    }

    // 3. Master Jenis Naskah Pengadaan (10 baris baru; UPL memakai 'Surat Keluar'/'B' eksisting)
    $jenisRows = [
        ['Berita Acara Pengadaan', 'BA',    '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['Surat Pesanan',          'SPES',  '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 1],
        ['SPPBJ',                  'SPPBJ', '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 1],
        ['SPK',                    'SPK',   '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['Surat Perjanjian',       'PERJ',  '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['SPMK',                   'SPMK',  '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['BAPP',                   'BAPP',  '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['BAST',                   'BAST',  '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['Kuitansi Pengadaan',     'KWT',   '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
        ['BAP',                    'BAP',   '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 0],
    ];
    $cekJenis = $pdo->prepare('SELECT id_jenis FROM master_jenis_naskah WHERE kode_jenis = ? OR nama_jenis = ? LIMIT 1');
    $insJenis = $pdo->prepare(
        'INSERT INTO master_jenis_naskah (nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    foreach ($jenisRows as [$nama, $kode, $pola, $butuhSifat, $butuhTujuan]) {
        $cekJenis->execute([$kode, $nama]);
        if (!$cekJenis->fetchColumn()) {
            $insJenis->execute([$nama, $kode, $pola, $butuhSifat, $butuhTujuan]);
        }
    }

    // 4. Seed 44 Template Dokumen (tidak pernah menimpa blocks_json pada baris yang sudah ada)
    $seedFile = dirname(__DIR__) . '/seeds/pengadaan_templates_data.php';
    if (!is_file($seedFile)) {
        throw new RuntimeException("Seed file tidak ditemukan: {$seedFile}");
    }
    $templates = require $seedFile;
    if (!is_array($templates) || count($templates) !== 44) {
        throw new RuntimeException('Seed pengadaan_templates_data.php harus mengembalikan tepat 44 template.');
    }

    $cekTpl = $pdo->prepare('SELECT id_template FROM pengadaan_template WHERE kode_dokumen = ? AND kategori = ? LIMIT 1');
    $insTpl = $pdo->prepare(
        'INSERT INTO pengadaan_template
            (kode_dokumen, kategori, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, blocks_json, default_blocks_json)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $updTpl = $pdo->prepare(
        'UPDATE pengadaan_template
         SET nama_dokumen = ?, fase = ?, urutan = ?, is_numbered = ?, orientation = ?, use_kop = ?, default_blocks_json = ?
         WHERE id_template = ?'
    );

    foreach ($templates as $tpl) {
        $json = json_encode($tpl['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $cekTpl->execute([$tpl['kode_dokumen'], $tpl['kategori']]);
        $existingId = $cekTpl->fetchColumn();
        if ($existingId) {
            $updTpl->execute([
                $tpl['nama_dokumen'],
                $tpl['fase'],
                $tpl['urutan'],
                (int) $tpl['is_numbered'],
                $tpl['orientation'],
                (int) $tpl['use_kop'],
                $json,
                (int) $existingId,
            ]);
        } else {
            $insTpl->execute([
                $tpl['kode_dokumen'],
                $tpl['kategori'],
                $tpl['nama_dokumen'],
                $tpl['fase'],
                $tpl['urutan'],
                (int) $tpl['is_numbered'],
                $tpl['orientation'],
                (int) $tpl['use_kop'],
                $json,
                $json,
            ]);
        }
    }

    // 5. Migrasi data aktif dari myia5938_db_pengadaan (hanya jika schema tersedia & tabel tujuan kosong)
    $srcSchema = 'myia5938_db_pengadaan';
    $schemaStmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ? LIMIT 1');
    $schemaStmt->execute([$srcSchema]);
    if (!$schemaStmt->fetchColumn()) {
        return;
    }

    $rekExisting = (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_rekanan')->fetchColumn();
    $konExisting = (int) $pdo->query('SELECT COUNT(*) FROM pengadaan_kontrak')->fetchColumn();
    if ($rekExisting > 0 || $konExisting > 0) {
        return;
    }

    $cleanField = static function (mixed $val): ?string {
        if ($val === null) {
            return null;
        }
        $cleaned = trim(PengadaanTextRuns::stripInvisible((string) $val));
        return $cleaned;
    };

    $startedTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    try {
        // 5a. Salin rekanan (bersihkan karakter bidi/tak terlihat)
        $rekananMap = [];
        $srcRekRows = $pdo->query("SELECT * FROM `{$srcSchema}`.`rekanan` ORDER BY id_rekanan ASC")->fetchAll(PDO::FETCH_ASSOC);
        $insRek = $pdo->prepare(
            'INSERT INTO pengadaan_rekanan
                (nama_perusahaan, nama_direktur, npwp, alamat, email, no_hp, nama_bank, no_rekening, atas_nama_rekening)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($srcRekRows as $r) {
            $insRek->execute([
                $cleanField($r['nama_perusahaan'] ?? '') ?? '',
                $cleanField($r['nama_direktur'] ?? '') ?? '',
                $cleanField($r['npwp'] ?? null),
                $cleanField($r['alamat'] ?? null),
                $cleanField($r['email'] ?? null),
                $cleanField($r['no_hp'] ?? null),
                $cleanField($r['nama_bank'] ?? null),
                $cleanField($r['no_rekening'] ?? null),
                $cleanField($r['atas_nama_rekening'] ?? null),
            ]);
            $rekananMap[(int) $r['id_rekanan']] = (int) $pdo->lastInsertId();
        }

        // 5b. Salin metadata arsip_dokumen_perusahaan (cek file fisik sebelum menyalin)
        $legacyBaseDir = dirname(__DIR__, 3) . '/pengadaan';
        $targetRekDir = dirname(__DIR__, 2) . '/uploads/pengadaan_rekanan';
        $srcRekDokRows = $pdo->query("SELECT * FROM `{$srcSchema}`.`arsip_dokumen_perusahaan` ORDER BY id_arsip_rek ASC")->fetchAll(PDO::FETCH_ASSOC);
        $insRekDok = $pdo->prepare(
            'INSERT INTO pengadaan_rekanan_dokumen
                (id_rekanan, jenis_dokumen, nomor_dokumen, tanggal_dokumen, file_path)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($srcRekDokRows as $rd) {
            $oldRekId = (int) $rd['id_rekanan'];
            if (!isset($rekananMap[$oldRekId])) {
                continue;
            }
            $storedFile = null;
            $relSrc = ltrim((string) ($rd['file_path'] ?? ''), '/');
            if ($relSrc !== '') {
                $absSrc = $legacyBaseDir . '/' . $relSrc;
                if (is_file($absSrc)) {
                    if (!is_dir($targetRekDir)) {
                        mkdir($targetRekDir, 0755, true);
                    }
                    $basename = basename($absSrc);
                    if (copy($absSrc, $targetRekDir . '/' . $basename)) {
                        @chmod($targetRekDir . '/' . $basename, 0644);
                        $storedFile = $basename;
                    }
                } else {
                    error_log(
                        "Migration 020: file fisik legalitas penyedia hilang ({$relSrc}, id_arsip_rek={$rd['id_arsip_rek']}); file_path disimpan NULL."
                    );
                }
            }
            $insRekDok->execute([
                $rekananMap[$oldRekId],
                $cleanField($rd['jenis_dokumen'] ?? 'NIB') ?? 'NIB',
                $cleanField($rd['nomor_dokumen'] ?? null),
                $rd['tanggal_dokumen'] ?? null,
                $storedFile,
            ]);
        }

        // 5c. Resolusi id_ppk dari NIP 197607282009121004 (Wahyudi, A.Md.)
        $defaultPpkId = (int) ($pdo->query("SELECT id_pejabat FROM pejabat WHERE nip = '197607282009121004' LIMIT 1")->fetchColumn() ?: 0);
        if ($defaultPpkId <= 0) {
            throw new RuntimeException('Pejabat PPK dengan NIP 197607282009121004 tidak ditemukan di tabel pejabat.');
        }

        // 5d. Salin hanya kontrak aktif (WHERE deleted_at IS NULL — SPK-01 batal dikecualikan)
        $srcKonRows = $pdo->query("SELECT * FROM `{$srcSchema}`.`kontrak` WHERE deleted_at IS NULL ORDER BY id_kontrak ASC")->fetchAll(PDO::FETCH_ASSOC);
        $insKon = $pdo->prepare(
            'INSERT INTO pengadaan_kontrak
                (id_rekanan, id_ppk, id_penomoran, nomor_kontrak, tanggal_kontrak, nama_pekerjaan,
                 kategori_pengadaan, metode_pemilihan, jenis_kontrak, bentuk_kontrak, kode_akun,
                 cara_pembayaran, jumlah_termin, tgl_mulai, tgl_selesai, waktu_pelaksanaan,
                 masa_pemeliharaan, nilai_kontrak, dpp, ppn)
             VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insItem = $pdo->prepare(
            'INSERT INTO pengadaan_kontrak_item
                (id_kontrak, kategori, no_urut, nama_item, spesifikasi, volume, satuan, harga_satuan, total_harga)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insDok = $pdo->prepare(
            'INSERT INTO pengadaan_dokumen
                (id_kontrak, id_termin, termin_ke, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen, file_pdf)
             VALUES (?, NULL, ?, ?, ?, ?, ?, NULL)'
        );

        // Peta kode dokumen -> kategori master_jenis_naskah & klasifikasi PK.3/2018
        $docMetaMap = [
            'UPL'   => ['Surat Keluar', 'PL.04.02', 'B'],
            'SPES'  => ['Surat Pesanan', 'PL.04.02', null],
            'BAKN'  => ['Berita Acara Pengadaan', 'PL.04.03', null],
            'BAHPL' => ['Berita Acara Pengadaan', 'PL.04.03', null],
            'SPPBJ' => ['SPPBJ', 'PL.04.03', null],
            'SPK'   => ['SPK', 'PL.04.03', null],
            'PERJ'  => ['Surat Perjanjian', 'PL.04.03', null],
            'SPMK'  => ['SPMK', 'PL.04.03', null],
            'BAPLK' => ['Berita Acara Pengadaan', 'PL.04.03', null],
            'BARP'  => ['Berita Acara Pengadaan', 'PL.04.03', null],
            'BAPP'  => ['BAPP', 'PL.04.03', null],
            'BAST'  => ['BAST', 'PL.04.03', null],
            'KWT'   => ['Kuitansi Pengadaan', 'KU.01.04', null],
            'BAP'   => ['BAP', 'KU.01.04', null],
            'BASTA' => ['BAST', 'PL.04.03', null],
        ];

        $findPenByNomor = $pdo->prepare('SELECT id_penomoran FROM penomoran_surat WHERE nomor_surat = ? LIMIT 1');
        $checkUrutDup = $pdo->prepare(
            'SELECT COUNT(*) FROM penomoran_surat WHERE kategori = ? AND YEAR(tanggal) = ? AND nomor_urut = ?'
        );
        $insPen = $pdo->prepare(
            "INSERT INTO penomoran_surat
                (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'sudah', ?)"
        );

        foreach ($srcKonRows as $k) {
            $oldKonId = (int) $k['id_kontrak'];
            $oldRekId = (int) $k['id_rekanan'];
            $newRekId = $rekananMap[$oldRekId] ?? 0;
            if ($newRekId <= 0) {
                continue;
            }

            $rekNama = '';
            foreach ($srcRekRows as $sr) {
                if ((int) $sr['id_rekanan'] === $oldRekId) {
                    $rekNama = $cleanField($sr['nama_perusahaan'] ?? '') ?? '';
                    break;
                }
            }

            $insKon->execute([
                $newRekId,
                $defaultPpkId,
                $cleanField($k['nomor_kontrak'] ?? null),
                $k['tanggal_kontrak'] ?? null,
                $cleanField($k['nama_pekerjaan'] ?? '') ?? '',
                $k['kategori_pengadaan'] ?? 'jasa_lainnya',
                $k['metode_pemilihan'] ?? 'pengadaan_langsung',
                $k['jenis_kontrak'] ?? 'Lumsum',
                $k['bentuk_kontrak'] ?? 'SPK',
                $cleanField($k['kode_akun'] ?? null),
                $k['cara_pembayaran'] ?? 'sekaligus',
                (int) ($k['jumlah_termin'] ?? 1),
                $k['tgl_mulai'] ?? null,
                $k['tgl_selesai'] ?? null,
                (int) ($k['waktu_pelaksanaan'] ?? 0),
                $k['masa_pemeliharaan'] !== null ? (int) $k['masa_pemeliharaan'] : null,
                $k['nilai_kontrak'] ?? 0,
                $k['dpp'] ?? 0,
                $k['ppn'] ?? 0,
            ]);
            $newKonId = (int) $pdo->lastInsertId();

            // 5e. Salin seluruh item kontrak aktif
            $itemStmt = $pdo->prepare("SELECT * FROM `{$srcSchema}`.`kontrak_item` WHERE id_kontrak = ? ORDER BY no_urut ASC, id_item ASC");
            $itemStmt->execute([$oldKonId]);
            foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $it) {
                $insItem->execute([
                    $newKonId,
                    $cleanField($it['kategori'] ?? null),
                    (int) ($it['no_urut'] ?? 1),
                    $cleanField($it['nama_item'] ?? '') ?? '',
                    $cleanField($it['spesifikasi'] ?? null),
                    $it['volume'] ?? 1,
                    $cleanField($it['satuan'] ?? 'Paket') ?? 'Paket',
                    $it['harga_satuan'] ?? 0,
                    $it['total_harga'] ?? 0,
                ]);
            }

            // 5f. Salin dokumen kontrak aktif + tautkan/sisipkan penomoran_surat verbatim
            $dokStmt = $pdo->prepare("SELECT * FROM `{$srcSchema}`.`arsip_dokumen` WHERE id_kontrak = ? ORDER BY id_arsip ASC");
            $dokStmt->execute([$oldKonId]);
            $mainForm = (string) ($k['bentuk_kontrak'] ?? 'SPK');
            $mainPenomoranId = null;

            foreach ($dokStmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
                $kodeDok = strtoupper(trim((string) ($d['jenis_dokumen'] ?? '')));
                $baseKode = explode('_', $kodeDok, 2)[0];
                $nomorDok = $cleanField($d['nomor_dokumen'] ?? null);
                $tglDok = $d['tanggal_dokumen'] ?? null;
                $idPenomoran = null;

                if ($nomorDok !== null && $nomorDok !== '') {
                    $findPenByNomor->execute([$nomorDok]);
                    $foundPenId = $findPenByNomor->fetchColumn();
                    if ($foundPenId) {
                        $idPenomoran = (int) $foundPenId;
                        $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")->execute([$idPenomoran]);
                    } else {
                        [$kategoriJenis, $kodeKlas, $sifat] = $docMetaMap[$baseKode] ?? ['Berita Acara Pengadaan', 'PL.04.03', null];
                        $urut = null;
                        if (preg_match('/^[A-Z]+-(\d+)\//i', $nomorDok, $m)) {
                            $urut = (int) $m[1];
                        }
                        if ($urut !== null && $tglDok !== null && preg_match('/^(\d{4})-/', (string) $tglDok, $ym)) {
                            $checkUrutDup->execute([$kategoriJenis, (int) $ym[1], $urut]);
                            if ((int) $checkUrutDup->fetchColumn() > 0) {
                                $urut = null;
                            }
                        }
                        $tujuan = in_array($baseKode, ['UPL', 'SPES', 'SPPBJ'], true) ? $rekNama : null;
                        $perihal = $kodeDok . ' - ' . ($cleanField($k['nama_pekerjaan'] ?? '') ?? '');
                        $insPen->execute([
                            $nomorDok,
                            $tglDok,
                            $perihal,
                            $tujuan,
                            $kategoriJenis,
                            $kodeKlas,
                            $urut,
                            $sifat,
                        ]);
                        $idPenomoran = (int) $pdo->lastInsertId();
                    }

                    if ($kodeDok === $mainForm) {
                        $mainPenomoranId = $idPenomoran;
                    }
                }

                $insDok->execute([
                    $newKonId,
                    $d['termin_ke'] !== null ? (int) $d['termin_ke'] : null,
                    $kodeDok,
                    $idPenomoran,
                    $nomorDok !== '' ? $nomorDok : null,
                    $tglDok,
                ]);
            }

            if ($mainPenomoranId !== null) {
                $pdo->prepare('UPDATE pengadaan_kontrak SET id_penomoran = ? WHERE id_kontrak = ?')
                    ->execute([$mainPenomoranId, $newKonId]);
            }
        }

        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
};
