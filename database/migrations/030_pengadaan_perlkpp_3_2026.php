<?php
declare(strict_types=1);

/**
 * Penyesuaian Modul Pengadaan Barang dan Jasa terhadap Peraturan LKPP Nomor 3 Tahun 2026
 * (BNRI Tahun 2026 Nomor 663; mencabut PerLKPP No. 12 Tahun 2021 jo. PerLKPP No. 4 Tahun 2024).
 *
 * Idempoten: aman dijalankan berulang kali.
 */
return static function (PDO $pdo): void {
    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
    if (is_file($root . '/vendor/autoload.php')) {
        require_once $root . '/vendor/autoload.php';
    }
    foreach (['/helpers/SecurityHelper.php', '/helpers/UploadHelper.php', '/services/PdfToolService.php'] as $rel) {
        if (is_file($root . $rel)) {
            require_once $root . $rel;
        }
    }
    if (!class_exists('Model') && is_file($root . '/core/Model.php')) {
        require_once $root . '/core/Model.php';
    }
    if (!class_exists('DokumenAcuanModel') && is_file($root . '/models/DokumenAcuanModel.php')) {
        require_once $root . '/models/DokumenAcuanModel.php';
    }

    $columnExists = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return ((int) $stmt->fetchColumn()) > 0;
    };

    $columnType = static function (string $table, string $column) use ($pdo): string {
        $stmt = $pdo->prepare(
            'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
             LIMIT 1'
        );
        $stmt->execute([$table, $column]);
        return (string) ($stmt->fetchColumn() ?: '');
    };

    // 1. Perluas ENUM keuangan_dokumen_acuan.modul dengan 'pengadaan_regulasi'
    $acuanModulType = $columnType('keuangan_dokumen_acuan', 'modul');
    if ($acuanModulType !== '' && !str_contains($acuanModulType, "'pengadaan_regulasi'")) {
        $pdo->exec(
            "ALTER TABLE `keuangan_dokumen_acuan`
             MODIFY COLUMN `modul` ENUM('master_sbu','master_mak','master_jra','master_klasifikasi','pengadaan_regulasi') NOT NULL"
        );
    }

    // 2. Kolom kualifikasi usaha & pemilik manfaat (Beneficial Ownership) pada pengadaan_rekanan
    if (!$columnExists('pengadaan_rekanan', 'kualifikasi_usaha')) {
        $pdo->exec(
            "ALTER TABLE `pengadaan_rekanan`
             ADD COLUMN `kualifikasi_usaha` ENUM('kecil','menengah_besar','non_sbu') NOT NULL DEFAULT 'kecil' AFTER `npwp`"
        );
    }
    if (!$columnExists('pengadaan_rekanan', 'pemilik_manfaat')) {
        $pdo->exec(
            "ALTER TABLE `pengadaan_rekanan`
             ADD COLUMN `pemilik_manfaat` VARCHAR(200) NULL DEFAULT NULL AFTER `kualifikasi_usaha`"
        );
    }

    // 3. Kolom pengawas pekerjaan opsional pada pengadaan_kontrak (khusus konstruksi)
    if (!$columnExists('pengadaan_kontrak', 'pengawas_pekerjaan')) {
        $pdo->exec(
            "ALTER TABLE `pengadaan_kontrak`
             ADD COLUMN `pengawas_pekerjaan` VARCHAR(200) NULL DEFAULT NULL AFTER `masa_pemeliharaan`"
        );
    }

    // 4. Tambah jenis naskah 'SPP' (Surat Perintah Pengiriman) pada master_jenis_naskah
    $chkSpp = $pdo->prepare("SELECT COUNT(*) FROM master_jenis_naskah WHERE kode_jenis = 'SPP'");
    $chkSpp->execute();
    if ((int) $chkSpp->fetchColumn() === 0) {
        $insJenis = $pdo->prepare(
            "INSERT INTO master_jenis_naskah (nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active, grup)
             VALUES ('Surat Perintah Pengiriman', 'SPP', '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}', 0, 1, 1, 'pengadaan')"
        );
        $insJenis->execute();
    }

    // 5. Seed 2 template pabrik baru: SPP (barang) dan BAST_KPA (jasa_lainnya, fallback semua kategori)
    $seedTemplate = static function (
        string $kode,
        string $kategori,
        string $nama,
        string $fase,
        float $urutan,
        int $isNumbered,
        array $blocks
    ) use ($pdo): void {
        $chk = $pdo->prepare(
            'SELECT COUNT(*) FROM pengadaan_template WHERE kode_dokumen = ? AND kategori = ? AND is_custom = 0'
        );
        $chk->execute([$kode, $kategori]);
        if ((int) $chk->fetchColumn() > 0) {
            return;
        }
        $json = json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ins = $pdo->prepare(
            "INSERT INTO pengadaan_template
                (kode_dokumen, kategori, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, is_custom, blocks_json, default_blocks_json)
             VALUES (?, ?, ?, ?, ?, ?, 'portrait', 1, 0, ?, ?)"
        );
        $ins->execute([$kode, $kategori, $nama, $fase, $urutan, $isNumbered, $json, $json]);
    };

    $sppBlocks = [
        ['id' => 'kop_01', 'type' => 'kop'],
        [
            'id' => 'judul_02',
            'type' => 'judul',
            'title' => 'SURAT PERINTAH PENGIRIMAN (SPP)',
            'subtitles' => ['Paket Pekerjaan: {{nama_pekerjaan}}'],
            'nomor_template' => '{{nomor_dokumen}}',
        ],
        [
            'id' => 'p_03',
            'type' => 'paragraf',
            'text' => 'Yang bertanda tangan di bawah ini:',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'kv_04',
            'type' => 'kv_table',
            'rows' => [
                ['label' => 'Nama', 'value' => '{{nama_ppk}}'],
                ['label' => 'NIP', 'value' => '{{nip_ppk}}'],
                ['label' => 'Jabatan', 'value' => '{{jabatan_ppk}}'],
                ['label' => 'Alamat', 'value' => '{{alamat_satker}}'],
            ],
            'label_cm' => 4.6,
            'indent_cm' => 0.4,
            'borderless' => true,
        ],
        [
            'id' => 'p_05',
            'type' => 'paragraf',
            'text' => 'selanjutnya disebut sebagai Pejabat Penandatangan Kontrak (PPK);',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'p_06',
            'type' => 'paragraf',
            'text' => 'Berdasarkan {{sebutan_kontrak}} Nomor {{nomor_kontrak}} tanggal {{tgl_kontrak}}, bersama ini memerintahkan kepada:',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'kv_07',
            'type' => 'kv_table',
            'rows' => [
                ['label' => 'Nama Perusahaan', 'value' => '{{nama_perusahaan}}'],
                ['label' => 'Nama Direktur', 'value' => '{{nama_direktur}}'],
                ['label' => 'Jabatan', 'value' => 'Direktur {{nama_perusahaan}}'],
                ['label' => 'Alamat Perusahaan', 'value' => '{{alamat_perusahaan}}'],
            ],
            'label_cm' => 4.6,
            'indent_cm' => 0.4,
            'borderless' => true,
        ],
        [
            'id' => 'p_08',
            'type' => 'paragraf',
            'text' => 'selanjutnya disebut sebagai PENYEDIA;',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'p_09',
            'type' => 'paragraf',
            'text' => 'Untuk segera memulai pengiriman barang sesuai rincian sebagai berikut:',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'tbl_10',
            'type' => 'data_table',
            'source' => 'items',
            'columns' => [
                ['header' => 'No', 'width_cm' => 0.9, 'align' => 'center', 'key' => 'no'],
                ['header' => 'Uraian Barang / Spesifikasi Teknis', 'width_cm' => 7.0, 'align' => 'left', 'key' => 'uraian'],
                ['header' => 'Vol', 'width_cm' => 1.3, 'align' => 'center', 'key' => 'volume'],
                ['header' => 'Sat', 'width_cm' => 1.6, 'align' => 'center', 'key' => 'satuan'],
                ['header' => 'Harga Satuan (Rp)', 'width_cm' => 2.5, 'align' => 'right', 'key' => 'harga'],
                ['header' => 'Total (Rp)', 'width_cm' => 2.7, 'align' => 'right', 'key' => 'total'],
            ],
            'summary_rows' => [
                ['label' => 'Jumlah Sebelum PPN (DPP)', 'value' => 'Rp{{dpp}}', 'bold' => true, 'colspan' => 5, 'value_colspan' => 1, 'trailing_empty' => 0],
                ['label' => 'PPN {{ppn_persen}}', 'value' => 'Rp{{ppn}}', 'bold' => true, 'colspan' => 5, 'value_colspan' => 1, 'trailing_empty' => 0],
                ['label' => 'TOTAL NILAI KONTRAK', 'value' => 'Rp{{nilai_kontrak}}', 'bold' => true, 'colspan' => 5, 'value_colspan' => 1, 'trailing_empty' => 0],
            ],
        ],
        [
            'id' => 'tab_11',
            'type' => 'ketentuan_tab',
            'rows' => [
                ['num' => '1.', 'label' => 'Tempat Tujuan', 'value' => '{{nama_satker}}, {{alamat_satker}}.'],
                ['num' => '2.', 'label' => 'Waktu Pengiriman', 'value' => 'Selama {{waktu_pelaksanaan}} ({{terbilang_waktu_pelaksanaan}}) hari kalender ({{tgl_mulai}} s.d. {{tgl_selesai}}).'],
                ['num' => '3.', 'label' => 'Persetujuan SPP', 'value' => 'Sesuai Lampiran I angka 6.5.2 Peraturan LKPP Nomor 3 Tahun 2026, Surat Perintah Pengiriman (SPP) ini harus disetujui/ditandatangani oleh Penyedia paling lambat 7 (tujuh) hari kalender sejak tanggal penerbitan, dan tanggal penandatanganan Penyedia ditetapkan sebagai awal perhitungan waktu pelaksanaan pekerjaan sampai dengan serah terima barang.'],
                ['num' => '4.', 'label' => 'Syarat Barang', 'value' => 'Barang yang dikirim harus baru, asli, sesuai spesifikasi teknis dalam {{singkatan_kontrak}}, serta dilengkapi sertifikat garansi resmi (apabila dipersyaratkan).'],
                ['num' => '5.', 'label' => 'Denda Keterlambatan', 'value' => 'Terhadap setiap hari keterlambatan pengiriman barang karena kelalaian Penyedia, dikenakan denda sebesar 1/1000 (satu permil) dari nilai {{singkatan_kontrak}} atau bagian {{singkatan_kontrak}} (sebelum PPN).'],
            ],
        ],
        [
            'id' => 'ttd_12',
            'type' => 'tanda_tangan',
            'columns' => [
                [
                    'lines' => ['Menerima dan menyetujui:', '**{{nama_perusahaan}}**', 'Penyedia,'],
                    'nama' => '{{nama_direktur}}',
                    'nip_or_role' => 'Direktur',
                ],
                [
                    'lines' => ['Kendari, {{tgl_dokumen}}', '**{{nama_satker}}**', '{{jabatan_ppk}},'],
                    'nama' => '{{nama_ppk}}',
                    'nip_or_role' => 'NIP {{nip_ppk}}',
                ],
            ],
        ],
    ];

    $bastKpaBlocks = [
        ['id' => 'kop_01', 'type' => 'kop'],
        [
            'id' => 'judul_02',
            'type' => 'judul',
            'title' => 'BERITA ACARA SERAH TERIMA HASIL PEKERJAAN',
            'subtitles' => ['(PPK KEPADA KUASA PENGGUNA ANGGARAN)'],
            'nomor_template' => '{{nomor_dokumen}}',
        ],
        [
            'id' => 'p_03',
            'type' => 'paragraf',
            'text' => 'Pada hari ini, {{kalimat_tanggal}}, bertempat di {{nama_satker}}, kami yang bertanda tangan di bawah ini:',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'kv_04',
            'type' => 'kv_table',
            'rows' => [
                ['label' => 'Nama', 'value' => '{{nama_ppk}}'],
                ['label' => 'NIP', 'value' => '{{nip_ppk}}'],
                ['label' => 'Jabatan', 'value' => '{{jabatan_ppk}}'],
                ['label' => 'Alamat', 'value' => '{{alamat_satker}}'],
            ],
            'label_cm' => 4.6,
            'indent_cm' => 0.4,
            'borderless' => true,
        ],
        [
            'id' => 'p_05',
            'type' => 'paragraf',
            'text' => 'Dalam hal ini bertindak untuk dan atas nama {{nama_satker}}, selanjutnya disebut sebagai **PIHAK KESATU**.',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'kv_06',
            'type' => 'kv_table',
            'rows' => [
                ['label' => 'Nama', 'value' => '{{nama_kpa}}'],
                ['label' => 'NIP', 'value' => '{{nip_kpa}}'],
                ['label' => 'Jabatan', 'value' => 'Kuasa Pengguna Anggaran'],
                ['label' => 'Alamat', 'value' => '{{alamat_satker}}'],
            ],
            'label_cm' => 4.6,
            'indent_cm' => 0.4,
            'borderless' => true,
        ],
        [
            'id' => 'p_07',
            'type' => 'paragraf',
            'text' => 'Dalam hal ini bertindak selaku Kuasa Pengguna Anggaran pada {{nama_satker}}, selanjutnya disebut sebagai **PIHAK KEDUA**.',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'list_08',
            'type' => 'daftar',
            'style' => 'number',
            'start' => 1,
            'indent_cm' => 0,
            'items' => [
                ['text' => '{{sebutan_kontrak}} Nomor {{nomor_kontrak}} tanggal {{tgl_kontrak}} tentang pelaksanaan paket pekerjaan {{nama_pekerjaan}}.'],
                ['text' => '{{judul_bast}} Nomor {{nomor_bast}} tanggal {{tgl_bast}} antara Penyedia ({{nama_perusahaan}}) dan PPK.'],
            ],
            'editable' => true,
        ],
        [
            'id' => 'p_09',
            'type' => 'paragraf',
            'text' => 'Sesuai ketentuan Peraturan LKPP Nomor 3 Tahun 2026 (Lampiran I angka 7.1.2 / Lampiran II angka 7.4), PIHAK KESATU menyerahkan hasil pekerjaan **{{nama_pekerjaan}}** Tahun Anggaran {{tahun_anggaran}} senilai **Rp{{nilai_kontrak}} ({{terbilang_nilai}})** kepada PIHAK KEDUA dalam keadaan baik dan lengkap, dan PIHAK KEDUA menerima penyerahan hasil pekerjaan tersebut sebagai dasar penatausahaan dan pencatatan aset/BMN, dengan rincian sebagai berikut:',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'tbl_10',
            'type' => 'data_table',
            'source' => 'bast_items',
            'columns' => [
                ['header' => 'No', 'width_cm' => 0.95, 'align' => 'center', 'key' => 'no'],
                ['header' => 'Uraian Barang/Jasa', 'width_cm' => 8.75, 'align' => 'left', 'key' => 'uraian'],
                ['header' => 'Vol', 'width_cm' => 1.1, 'align' => 'center', 'key' => 'volume'],
                ['header' => 'Sat', 'width_cm' => 1.7, 'align' => 'center', 'key' => 'satuan'],
                ['header' => 'Kondisi Fisik', 'width_cm' => 3.5, 'align' => 'center', 'key' => 'kondisi'],
            ],
        ],
        [
            'id' => 'p_11',
            'type' => 'paragraf',
            'text' => 'Demikian Berita Acara Serah Terima Hasil Pekerjaan ini dibuat dalam rangkap secukupnya untuk dipergunakan sebagaimana mestinya.',
            'align' => 'justify',
            'editable' => true,
        ],
        [
            'id' => 'ttd_12',
            'type' => 'tanda_tangan',
            'columns' => [
                [
                    'lines' => ['**PIHAK KEDUA**', 'Kuasa Pengguna Anggaran,', '**{{nama_satker}}**'],
                    'nama' => '{{nama_kpa}}',
                    'nip_or_role' => 'NIP {{nip_kpa}}',
                ],
                [
                    'lines' => ['**PIHAK KESATU**', '{{jabatan_ppk}},', '**{{nama_satker}}**'],
                    'nama' => '{{nama_ppk}}',
                    'nip_or_role' => 'NIP {{nip_ppk}}',
                ],
            ],
        ],
    ];

    $seedTemplate('SPP', 'barang', 'Surat Perintah Pengiriman (SPP) — Barang', 'Pelaksanaan', 8.00, 1, $sppBlocks);
    $seedTemplate('BAST_KPA', 'jasa_lainnya', 'BAST PPK kepada Kuasa Pengguna Anggaran', 'Serah Terima', 10.20, 1, $bastKpaBlocks);

    // 6. Perbarui klausul 44 template pabrik eksisting secara idempoten (blocks_json + default_blocks_json)
    $perlkppOldPattern = '/Peraturan\s+Lembaga\s+Kebijakan\s+Pengadaan\s+Barang\/Jasa\s+Pemerintah\s*(?:\(LKPP\)\s*)?Nomor\s+12\s+Tahun\s+2021\s+tentang\s+Pedoman\s+Pelaksanaan\s+Pengadaan\s+Barang\/Jasa\s+Pemerintah\s+Melalui\s+Penyedia/iu';
    $perlkppNewText = 'Peraturan Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah Nomor 3 Tahun 2026 tentang Pedoman Persiapan dan Pelaksanaan Pengadaan Barang/Jasa Pemerintah Melalui Penyedia (Berita Negara RI Tahun 2026 Nomor 663)';

    $pdnText32026 = 'Sesuai Instruksi Presiden Nomor 2 Tahun 2022, Pasal 66 Peraturan Presiden Nomor 16 Tahun 2018 sebagaimana telah diubah terakhir dengan Peraturan Presiden Nomor 46 Tahun 2025, serta Lampiran I/II angka 2.1.2 huruf a Peraturan LKPP Nomor 3 Tahun 2026, Penyedia wajib memprioritaskan Produk Dalam Negeri (PDN) dengan urutan: (1) TKDN ditambah BMP paling sedikit 40% dengan TKDN paling sedikit 25%; (2) TKDN paling sedikit 25%; (3) TKDN kurang dari 25%; (4) produk tercantum pada Sistem Informasi Industri Nasional (SIINas); (5) produk pernyataan mandiri pelaku usaha (self declare) untuk produk industri paling lama 2 (dua) tahun sejak berlakunya Perpres atau produk non-industri; dan (6) produk impor hanya apabila PDN tidak tersedia atau volumenya tidak mencukupi sesuai ketentuan persetujuan yang berlaku.';

    $hasText = static function (array $items, string $needle): bool {
        $needleLower = mb_strtolower($needle, 'UTF-8');
        foreach ($items as $it) {
            $t = mb_strtolower((string) ($it['t'] ?? $it['text'] ?? ''), 'UTF-8');
            if (str_contains($t, $needleLower)) {
                return true;
            }
        }
        return false;
    };

    $patchBlocks = static function (array $blocks, string $kode, string $kategori) use (
        $perlkppOldPattern,
        $perlkppNewText,
        $pdnText32026,
        $hasText
    ): array {
        // Ganti seluruh sitasi PerLKPP 12/2021 di KAK dan HPS
        if (in_array($kode, ['KAK', 'HPS'], true)) {
            array_walk_recursive($blocks, static function (&$v) use ($perlkppOldPattern, $perlkppNewText): void {
                if (is_string($v) && stripos($v, '12 Tahun 2021') !== false) {
                    $v = preg_replace($perlkppOldPattern, $perlkppNewText, $v) ?? $v;
                    $v = str_replace('Perlem LKPP 12/2021', 'PerLKPP 3/2026', $v);
                }
            });
        }

        // KAK 8.2 hierarki 7 tingkat PDN/TKDN
        if ($kode === 'KAK' && in_array($kategori, ['barang', 'jasa_lainnya', 'konstruksi'], true)) {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') === 'paragraf' && str_contains((string) ($blk['text'] ?? ''), 'Bobot Manfaat Perusahaan (BMP) paling sedikit 40%')) {
                    $blocks[$bi]['text'] = $pdnText32026;
                }
            }
        }

        // SSUK (4 kategori)
        if ($kode === 'SSUK') {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') !== 'ssuk_clauses') {
                    continue;
                }

                // SSUK|barang: bersihkan sisa rujukan SPMK pada Syarat Umum SPK
                if ($kategori === 'barang' && isset($blk['spk_terms']) && is_array($blk['spk_terms'])) {
                    foreach ($blk['spk_terms'] as $ti => $term) {
                        if (!isset($term['isi']) || !is_array($term['isi'])) {
                            continue;
                        }
                        foreach ($term['isi'] as $ii => $isi) {
                            if (isset($isi['t']) && is_string($isi['t'])) {
                                $blocks[$bi]['spk_terms'][$ti]['isi'][$ii]['t'] = str_replace(
                                    'Surat Perintah Mulai Kerja',
                                    'Surat Perintah Pengiriman (SPP)',
                                    $isi['t']
                                );
                            }
                        }
                    }
                }

                if (!isset($blk['ssuk_items']) || !is_array($blk['ssuk_items'])) {
                    continue;
                }

                foreach ($blk['ssuk_items'] as $si => $item) {
                    $num = (string) ($item['n'] ?? '');
                    $isi = isset($item['isi']) && is_array($item['isi']) ? $item['isi'] : [];

                    // Klausul 4.1: anti pinjam bendera & pengalihan seluruh pekerjaan
                    if ($num === '4.' && !$hasText($isi, 'pinjam bendera')) {
                        $newIsi = [];
                        foreach ($isi as $row) {
                            $newIsi[] = $row;
                            if (($row['n'] ?? '') === 'b.' && str_contains((string) ($row['t'] ?? ''), 'secara tidak benar')) {
                                $newIsi[] = [
                                    'n' => 'c.',
                                    'd' => 1,
                                    't' => 'meminjamkan atau menggunakan nama perusahaan pihak lain (pinjam bendera perusahaan) dan/atau mengalihkan seluruh pekerjaan serta tanggung jawab kepada pihak lain sesuai Pasal 5 Peraturan LKPP Nomor 3 Tahun 2026.',
                                ];
                            }
                        }
                        $blocks[$bi]['ssuk_items'][$si]['isi'] = $newIsi;
                    }

                    // Klausul 14: SPP untuk Barang, 14 hari kalender untuk SPMK kategori lain
                    if ($num === '14.') {
                        if ($kategori === 'barang') {
                            $blocks[$bi]['ssuk_items'][$si]['judul'] = 'Surat Perintah Pengiriman (SPP)';
                            $blocks[$bi]['ssuk_items'][$si]['isi'] = [
                                [
                                    'n' => '14.1',
                                    'd' => 0,
                                    't' => 'Pejabat Penandatangan Kontrak menerbitkan Surat Perintah Pengiriman (SPP) paling lambat 14 (empat belas) hari kalender sejak tanggal penandatanganan Kontrak.',
                                ],
                                [
                                    'n' => '14.2',
                                    'd' => 0,
                                    't' => 'Surat Perintah Pengiriman (SPP) harus disetujui/ditandatangani oleh Penyedia paling lambat 7 (tujuh) hari kalender sejak tanggal penerbitan SPP. Tanggal penandatanganan SPP oleh Penyedia ditetapkan sebagai tanggal awal perhitungan waktu pelaksanaan pekerjaan sampai dengan serah terima Barang.',
                                ],
                            ];
                        } else {
                            foreach ($isi as $ii => $row) {
                                if (isset($row['t']) && str_contains((string) $row['t'], '14 (empat belas) hari kerja')) {
                                    $blocks[$bi]['ssuk_items'][$si]['isi'][$ii]['t'] = str_replace(
                                        '14 (empat belas) hari kerja',
                                        '14 (empat belas) hari kalender',
                                        (string) $row['t']
                                    );
                                }
                            }
                        }
                    }

                    // Klausul 26: Pemberian Kesempatan (maks 50 hari kalender + adendum sebelum berakhir + justifikasi teknis)
                    if ($num === '26.') {
                        foreach ($isi as $ii => $row) {
                            $t = (string) ($row['t'] ?? '');
                            if (($row['n'] ?? '') === '26.2' && !str_contains($t, '50 (lima puluh)')) {
                                $blocks[$bi]['ssuk_items'][$si]['isi'][$ii]['t'] = 'Jangka waktu pemberian kesempatan kepada Penyedia untuk menyelesaikan pekerjaan diatur dalam SSKK, paling lama 50 (lima puluh) hari kalender untuk pemberian kesempatan pertama.';
                            }
                            if (($row['n'] ?? '') === '26.4' && !str_contains($t, 'justifikasi teknis')) {
                                $blocks[$bi]['ssuk_items'][$si]['isi'][$ii]['t'] = 'Pemberian kesempatan kepada Penyedia untuk menyelesaikan pekerjaan sebagaimana dimaksud pada klausul 26.1 dan klausul 26.3 dimuat dalam Adendum Kontrak yang ditandatangani sebelum masa pelaksanaan berakhir, disertai justifikasi teknis PPK (analisis kemampuan Penyedia, kebutuhan waktu, dan kepastian anggaran apabila melampaui tahun anggaran), serta mengatur pengenaan sanksi denda keterlambatan dan perpanjangan masa berlaku Jaminan Pelaksanaan (apabila ada).';
                            }
                        }
                    }

                    // Klausul 30: hapus duplikasi 30.5, perbaiki typo 33.4 -> 30.4, tambah larangan adendum & escrow account
                    if ($num === '30.' && !$hasText($isi, 'escrow account')) {
                        $newIsi = [];
                        $seen10Pct = false;
                        foreach ($isi as $row) {
                            $t = (string) ($row['t'] ?? '');
                            if (str_contains($t, 'tidak melebihi paling tinggi 10%') && $seen10Pct) {
                                continue;
                            }
                            if (str_contains($t, '10% (sepuluh persen) dari harga/nilai Kontrak awal')) {
                                $seen10Pct = true;
                                $row['t'] = 'Pekerjaan tambah tidak melebihi 10% (sepuluh persen) dari harga/nilai Kontrak awal dan harus mempertimbangkan ketersediaan anggaran, kecuali dalam keadaan darurat yang dapat melebihi 10% berdasarkan persetujuan Pengguna Anggaran setelah berkoordinasi dengan APIP.';
                            }
                            if (str_contains($t, 'klausul 33.4')) {
                                $row['t'] = str_replace('klausul 33.4', 'klausul 30.4', $row['t']);
                            }
                            if (($row['n'] ?? '') === '30.5') {
                                $row['n'] = '30.4';
                            }
                            $newIsi[] = $row;
                        }
                        $newIsi[] = [
                            'n' => '30.11',
                            'd' => 0,
                            't' => 'Perubahan Kontrak tidak dapat dilakukan setelah masa Kontrak berakhir dan dilarang mengubah klausul yang mempengaruhi kompetisi (tata cara pembayaran sekaligus menjadi termin, besaran denda keterlambatan, jenis Kontrak, dan ketentuan uang muka).',
                        ];
                        $newIsi[] = [
                            'n' => '30.12',
                            'd' => 0,
                            't' => 'Dalam hal Penyedia menggunakan fasilitas kredit bank dengan nomor rekening penampungan (escrow account), perubahan nomor rekening dalam Kontrak tidak dapat dilakukan tanpa persetujuan tertulis dari bank pemberi kredit.',
                        ];
                        $blocks[$bi]['ssuk_items'][$si]['isi'] = $newIsi;
                    }

                    // Klausul 31: Keadaan Kahar (efisiensi anggaran, MYC, bukti foto/video)
                    if ($num === '31.') {
                        $changed = false;
                        foreach ($isi as $ii => $row) {
                            $t = (string) ($row['t'] ?? '');
                            if (($row['n'] ?? '') === 'g.' && !str_contains($t, 'efisiensi anggaran')) {
                                $blocks[$bi]['ssuk_items'][$si]['isi'][$ii]['t'] = rtrim($t, '.; ') . '; ketidakpastian anggaran untuk pelaksanaan pekerjaan pada tahun anggaran berikutnya karena belum adanya persetujuan Kontrak Tahun Jamak (MYC); dan/atau kebijakan pemerintah terkait efisiensi anggaran.';
                                $changed = true;
                            }
                            if (($row['n'] ?? '') === '31.3' && !str_contains($t, 'foto/video')) {
                                $blocks[$bi]['ssuk_items'][$si]['isi'][$ii]['t'] = 'Apabila terjadi Keadaan Kahar, pihak yang terdampak memberitahukan secara tertulis paling lambat 14 (empat belas) hari kalender sejak menyadari atau seharusnya menyadari kejadian tersebut dengan menyertakan bukti pernyataan instansi berwenang dan/atau dokumen/surat serta foto/video dokumentasi yang telah diverifikasi kebenarannya.';
                                $changed = true;
                            }
                        }
                        if (!$changed && !$hasText($isi, 'efisiensi anggaran')) {
                            $blocks[$bi]['ssuk_items'][$si]['isi'][] = [
                                'n' => '31.11',
                                'd' => 0,
                                't' => 'Termasuk contoh Keadaan Kahar adalah ketidakpastian anggaran tahun berikutnya akibat belum adanya persetujuan Kontrak Tahun Jamak (MYC) dan/atau kebijakan pemerintah terkait efisiensi anggaran.',
                            ];
                        }
                    }

                    // Klausul 34: Pemutusan Kontrak eksplisit pinjam bendera
                    if ($num === '34.' && !$hasText($isi, 'pinjam bendera')) {
                        $blocks[$bi]['ssuk_items'][$si]['isi'][] = [
                            'n' => 'l.',
                            'd' => 1,
                            't' => 'Penyedia dinyatakan benar meminjamkan atau menggunakan nama perusahaan pihak lain (pinjam bendera perusahaan) dalam pelaksanaan Pengadaan Barang/Jasa oleh PPK/APIP/instansi yang berwenang.',
                        ];
                    }

                    // Klausul 52: Pencairan 14 HK & Jaminan Elektronik OJK
                    if ($num === '52.' && !$hasText($isi, 'jaminan elektronik')) {
                        $blocks[$bi]['ssuk_items'][$si]['isi'][] = [
                            'n' => '52.9',
                            'd' => 0,
                            't' => 'Jaminan bersifat tidak bersyarat dan mudah dicairkan paling lambat 14 (empat belas) hari kerja setelah penerbit menerima surat perintah pencairan. Dalam hal berbentuk jaminan elektronik, penerbit wajib memiliki izin Otoritas Jasa Keuangan (OJK).',
                        ];
                    }

                    // Klausul 57: Uang Muka (BPJS + Bank Umum/LPEI saja) & Denda
                    if ($num === '57.') {
                        $newIsi = [];
                        $hasBpjs = $hasText($isi, 'BPJS Ketenagakerjaan');
                        foreach ($isi as $row) {
                            $t = (string) ($row['t'] ?? '');
                            if (($row['n'] ?? '') === 'd.' && str_contains($t, 'Jaminan Uang Muka diterbitkan oleh')) {
                                $row['t'] = 'Jaminan Uang Muka hanya diterbitkan oleh Bank Umum atau lembaga keuangan khusus yang menjalankan usaha di bidang pembiayaan, penjaminan, dan asuransi untuk mendorong ekspor Indonesia (LPEI) yang berdomisili di provinsi lokasi pelaksanaan pekerjaan atau tempat kedudukan PPK/pejabat penandatangan Kontrak;';
                            }
                            $newIsi[] = $row;
                            if (!$hasBpjs && ($row['n'] ?? '') === '3)' && str_contains($t, 'persiapan pelaksanaan pekerjaan')) {
                                $newIsi[] = [
                                    'n' => '4)',
                                    'd' => 2,
                                    't' => 'pembayaran iuran Badan Penyelenggara Jaminan Sosial (BPJS) Ketenagakerjaan;',
                                ];
                                $hasBpjs = true;
                            }
                        }
                        if (!$hasText($newIsi, 'pelanggaran ketentuan subkontrak')) {
                            $dendaExtra = ' Apabila jumlah denda keterlambatan melampaui sisa pembayaran dalam Kontrak, Penyedia wajib menyetor selisihnya ke kas negara. Pelanggaran ketentuan subkontrak dikenakan denda sebesar nilai pekerjaan yang disubkontrakkan.';
                            if ($kategori === 'konstruksi') {
                                $dendaExtra .= ' Keterlambatan perbaikan cacat mutu selama Masa Pemeliharaan dikenakan denda sebesar 1/1000 (satu permil) per hari dari nilai biaya perbaikan.';
                            }
                            $newIsi[] = ['n' => 'c.', 'd' => 1, 't' => 'Ketentuan Tambahan Denda:' . $dendaExtra];
                        }
                        $blocks[$bi]['ssuk_items'][$si]['isi'] = $newIsi;
                    }
                }
            }
        }

        // SSKK (4 kategori)
        if ($kode === 'SSKK') {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') !== 'sskk_table' || !isset($blk['rows']) || !is_array($blk['rows'])) {
                    continue;
                }
                foreach ($blk['rows'] as $ri => $row) {
                    $noSsuk = trim((string) ($row['no_ssuk'] ?? ''));
                    if ($kategori === 'konstruksi' && $noSsuk === '6.' && isset($row['isi']) && is_array($row['isi'])) {
                        foreach ($row['isi'] as $ii => $isi) {
                            $t = (string) ($isi['t'] ?? '');
                            if (str_contains($t, 'Pengawas Pekerjaan : Tidak Ada.')) {
                                $blocks[$bi]['rows'][$ri]['isi'][$ii]['t'] = str_replace(
                                    'Pengawas Pekerjaan : Tidak Ada.',
                                    'Pengawas Pekerjaan : {{pengawas_pekerjaan}}.',
                                    $t
                                );
                            }
                        }
                    }
                    if ($kategori === 'barang' && $noSsuk === '12.2' && isset($row['isi']) && is_array($row['isi'])) {
                        foreach ($row['isi'] as $ii => $isi) {
                            $t = (string) ($isi['t'] ?? '');
                            if (str_contains($t, 'sejak tanggal penandatanganan Kontrak.')) {
                                $blocks[$bi]['rows'][$ri]['isi'][$ii]['t'] = str_replace(
                                    'sejak tanggal penandatanganan Kontrak.',
                                    'sejak tanggal penandatanganan Surat Perintah Pengiriman (SPP) atau Kontrak.',
                                    $t
                                );
                            }
                        }
                    }
                    if ($noSsuk === '57.1.b' && isset($row['isi']) && is_array($row['isi'])) {
                        foreach ($row['isi'] as $ii => $isi) {
                            if (trim((string) ($isi['t'] ?? '')) === 'Tidak ada.') {
                                $blocks[$bi]['rows'][$ri]['isi'][$ii]['t'] = 'Tidak ada (apabila diberikan, besaran mengikuti PerLKPP No. 3/2026: UMK/Koperasi paling sedikit 50% untuk nilai Rp50–200 jt, paling sedikit 30% untuk >Rp200 jt–2,5 M; Non-UMK/Konsultansi paling tinggi 20%; Jaminan Uang Muka dari Bank Umum/LPEI).';
                            }
                        }
                    }
                }
            }
        }

        // BAKN: tambahkan pemeriksaan Pemilik Manfaat & Anti Pinjam Bendera
        if ($kode === 'BAKN') {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') === 'data_table' && ($blk['source'] ?? '') === 'bakn_adm' && isset($blk['static_rows'])) {
                    $flat = json_encode($blk['static_rows'], JSON_UNESCAPED_UNICODE) ?: '';
                    if (!str_contains($flat, 'Pemilik Manfaat')) {
                        $blocks[$bi]['static_rows'][] = [
                            '6',
                            'Data Pemilik Manfaat (Beneficial Ownership)',
                            '{{pemilik_manfaat_ket}}',
                            'Memenuhi Syarat',
                        ];
                    }
                    if (!str_contains($flat, 'Anti Pinjam Bendera')) {
                        $blocks[$bi]['static_rows'][] = [
                            '7',
                            'Konfirmasi Anti Pinjam Bendera & Kinerja Penyedia',
                            'Pernyataan Penyedia & Riwayat Kinerja',
                            'Memenuhi Syarat',
                        ];
                    }
                }
            }
        }

        // BAPLK & BARP: tambahkan butir BPJS Ketenagakerjaan + ODOL/KIR
        if (in_array($kode, ['BAPLK', 'BARP'], true)) {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') === 'daftar' && ($blk['id'] ?? '') === 'list_11' && isset($blk['items']) && is_array($blk['items'])) {
                    if (!$hasText($blk['items'], 'ODOL')) {
                        $blocks[$bi]['items'][] = [
                            'text' => 'Penyedia menyerahkan bukti registrasi/pembayaran iuran BPJS Ketenagakerjaan (paling lambat 1 hari kalender sebelum mobilisasi apabila dipersyaratkan) serta memastikan kendaraan pengiriman/mobilisasi mematuhi batas dimensi dan beban (bebas ODOL) serta lulus uji KIR sesuai ketentuan Peraturan LKPP Nomor 3 Tahun 2026.',
                        ];
                    }
                }
            }
        }

        // BASTA: pengembalian Jaminan Pemeliharaan paling lambat 14 hari kerja
        if ($kode === 'BASTA') {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') === 'daftar' && ($blk['id'] ?? '') === 'list_13' && isset($blk['items']) && is_array($blk['items'])) {
                    foreach ($blk['items'] as $ii => $it) {
                        $t = (string) ($it['text'] ?? '');
                        if (str_contains($t, 'dikembalikan kepada PIHAK KEDUA.') && !str_contains($t, '14 (empat belas) hari kerja')) {
                            $blocks[$bi]['items'][$ii]['text'] = str_replace(
                                'dikembalikan kepada PIHAK KEDUA.',
                                'dikembalikan kepada PIHAK KEDUA paling lambat 14 (empat belas) hari kerja setelah Masa Pemeliharaan berakhir.',
                                $t
                            );
                        }
                    }
                }
            }
        }

        // BAPP konstruksi: rujuk {{pengawas_pekerjaan}} & laporan pengawasan
        if ($kode === 'BAPP' && $kategori === 'konstruksi') {
            foreach ($blocks as $bi => $blk) {
                if (($blk['type'] ?? '') === 'paragraf' && ($blk['id'] ?? '') === 'p_12') {
                    $t = (string) ($blk['text'] ?? '');
                    if (str_contains($t, 'bersama Pengawas Pekerjaan') && !str_contains($t, '{{pengawas_pekerjaan}}')) {
                        $blocks[$bi]['text'] = str_replace(
                            'bersama Pengawas Pekerjaan',
                            'bersama Pengawas Pekerjaan ({{pengawas_pekerjaan}})',
                            $t
                        );
                    }
                }
            }
        }

        return $blocks;
    };

    $tplRows = $pdo->query(
        'SELECT id_template, kode_dokumen, kategori, blocks_json, default_blocks_json
         FROM pengadaan_template
         WHERE is_custom = 0
         ORDER BY id_template ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    $updTpl = $pdo->prepare(
        'UPDATE pengadaan_template SET blocks_json = ?, default_blocks_json = ? WHERE id_template = ?'
    );
    foreach ($tplRows as $row) {
        $kode = (string) $row['kode_dokumen'];
        $kat = (string) $row['kategori'];
        $origBlocks = json_decode((string) $row['blocks_json'], true);
        $origDefault = json_decode((string) $row['default_blocks_json'], true);
        if (!is_array($origBlocks)) {
            continue;
        }
        $newBlocks = $patchBlocks($origBlocks, $kode, $kat);
        $newDefault = is_array($origDefault) ? $patchBlocks($origDefault, $kode, $kat) : $origDefault;

        $newBlocksJson = json_encode($newBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $newDefaultJson = is_array($newDefault)
            ? json_encode($newDefault, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : (string) $row['default_blocks_json'];

        if ($newBlocksJson !== (string) $row['blocks_json'] || $newDefaultJson !== (string) $row['default_blocks_json']) {
            $updTpl->execute([$newBlocksJson, $newDefaultJson, (int) $row['id_template']]);
        }
    }

    // 7. Seed PDF resmi Peraturan LKPP Nomor 3 Tahun 2026 ke keuangan_dokumen_acuan (idempoten, portabel)
    $uploadsDir = defined('UPLOADS_DIR') ? UPLOADS_DIR : ($root . '/uploads');
    $envPdf = trim((string) (getenv('PERLKPP_3_2026_PDF_PATH') ?: ''));
    $sourcePdf = $envPdf !== '' ? $envPdf : ($uploadsDir . '/acuan_keuangan/Peraturan_LKPP_Nomor_3_Tahun_2026.pdf');
    if (is_file($sourcePdf) && is_readable($sourcePdf) && class_exists('DokumenAcuanModel')) {
        $chkAcuan = $pdo->prepare(
            "SELECT file_path FROM keuangan_dokumen_acuan
             WHERE modul = 'pengadaan_regulasi' AND tahun_anggaran = 2026 AND nomor_dokumen = 'Peraturan LKPP No. 3 Tahun 2026'
             LIMIT 1"
        );
        $chkAcuan->execute();
        $existingFile = (string) ($chkAcuan->fetchColumn() ?: '');
        $uploadsDir = defined('UPLOADS_DIR') ? UPLOADS_DIR : ($root . '/uploads');
        $alreadyStored = $existingFile !== ''
            && basename($existingFile) === $existingFile
            && is_file($uploadsDir . '/acuan_keuangan/' . $existingFile);

        if (!$alreadyStored) {
            (new DokumenAcuanModel($pdo))->saveFromLocalFile(
                DokumenAcuanModel::MODUL_PENGADAAN_REGULASI,
                2026,
                'Peraturan LKPP Nomor 3 Tahun 2026 tentang Pedoman Persiapan dan Pelaksanaan PBJP Melalui Penyedia',
                'Peraturan LKPP No. 3 Tahun 2026',
                $sourcePdf,
                'Peraturan_LKPP_Nomor_3_Tahun_2026.pdf',
                null
            );
        }
    }
};
