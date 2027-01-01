<?php
declare(strict_types=1);

/**
 * 034: Pisahkan bank template Pengadaan vs Administrasi (kolom modul & id_jenis_naskah pada pengadaan_template,
 * perlebar kolom kategori menjadi VARCHAR(40)), buat tabel surat_dinas untuk input surat dinas resmi,
 * dan seed 11 starter template Surat Dinas (Administrasi) memakai AdministrasiTokenContract.
 * Idempoten.
 */
return static function (PDO $pdo): void {
    $hasCol = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $hasIndex = static function (string $table, string $indexName) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $indexName]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // 1. Extend pengadaan_template
    if (!$hasCol('pengadaan_template', 'modul')) {
        $pdo->exec(
            "ALTER TABLE `pengadaan_template`
             ADD COLUMN `modul` ENUM('pengadaan', 'administrasi') NOT NULL DEFAULT 'pengadaan' AFTER `id_template`"
        );
    }

    $colLenStmt = $pdo->prepare(
        "SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengadaan_template' AND COLUMN_NAME = 'kategori'"
    );
    $colLenStmt->execute();
    $katMaxLen = (int) $colLenStmt->fetchColumn();
    if ($katMaxLen > 0 && $katMaxLen < 40) {
        $pdo->exec(
            "ALTER TABLE `pengadaan_template`
             MODIFY COLUMN `kategori` VARCHAR(40) NOT NULL DEFAULT 'jasa_lainnya'"
        );
    }

    if (!$hasCol('pengadaan_template', 'id_jenis_naskah')) {
        $pdo->exec(
            'ALTER TABLE `pengadaan_template`
             ADD COLUMN `id_jenis_naskah` INT NULL AFTER `kategori`'
        );
    }

    if (!$hasIndex('pengadaan_template', 'idx_pt_modul_kat')) {
        $pdo->exec('CREATE INDEX `idx_pt_modul_kat` ON `pengadaan_template` (`modul`, `kategori`)');
    }
    if (!$hasIndex('pengadaan_template', 'idx_pt_jenis')) {
        $pdo->exec('CREATE INDEX `idx_pt_jenis` ON `pengadaan_template` (`id_jenis_naskah`)');
    }

    // 2. Create surat_dinas table
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `surat_dinas` (
            `id_surat_dinas` INT AUTO_INCREMENT PRIMARY KEY,
            `id_template` INT NOT NULL,
            `id_jenis_naskah` INT NULL,
            `id_penomoran` INT NULL,
            `id_doc` INT NULL,
            `nomor_surat` VARCHAR(120) NOT NULL DEFAULT '',
            `kode_klasifikasi` VARCHAR(40) NOT NULL DEFAULT '',
            `sifat_surat` VARCHAR(40) NOT NULL DEFAULT 'Biasa',
            `tgl_surat` DATE NOT NULL,
            `perihal` VARCHAR(255) NOT NULL,
            `lampiran` VARCHAR(120) NOT NULL DEFAULT '-',
            `tempat_surat` VARCHAR(120) NOT NULL DEFAULT 'Kendari',
            `kepada_yth` TEXT NULL,
            `alamat_tujuan` VARCHAR(255) NULL,
            `dasar_hukum` TEXT NULL,
            `untuk_tugas` TEXT NULL,
            `waktu_pelaksanaan` VARCHAR(255) NULL,
            `lokasi_kegiatan` VARCHAR(255) NULL,
            `penutup` TEXT NULL,
            `tembusan` TEXT NULL,
            `id_pejabat_ttd` INT NULL,
            `ttd_atas_nama` VARCHAR(180) NULL,
            `pegawai_ids_json` LONGTEXT NULL,
            `extra_tokens_json` LONGTEXT NULL,
            `status` ENUM('draft','final') NOT NULL DEFAULT 'draft',
            `created_by` INT NULL,
            `updated_by` INT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_sd_tgl` (`tgl_surat`),
            INDEX `idx_sd_template` (`id_template`),
            INDEX `idx_sd_penomoran` (`id_penomoran`),
            INDEX `idx_sd_jenis` (`id_jenis_naskah`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // 3. Seed 11 official starter Administrasi templates
    $jenisMap = [];
    foreach ($pdo->query('SELECT id_jenis, LOWER(TRIM(nama_jenis)) AS nama, UPPER(TRIM(kode_jenis)) AS kode FROM master_jenis_naskah') as $jRow) {
        $jenisMap[(string) $jRow['nama']] = (int) $jRow['id_jenis'];
        if (trim((string) $jRow['kode']) !== '') {
            $jenisMap['kode:' . (string) $jRow['kode']] = (int) $jRow['id_jenis'];
        }
    }
    $findJenis = static function (string $nama, string $kode = '') use ($jenisMap): ?int {
        $k = mb_strtolower(trim($nama), 'UTF-8');
        if (isset($jenisMap[$k])) {
            return $jenisMap[$k];
        }
        if ($kode !== '' && isset($jenisMap['kode:' . strtoupper($kode)])) {
            return $jenisMap['kode:' . strtoupper($kode)];
        }
        return null;
    };

    $rp = static fn (string $id, string $text, string $align = 'justify', bool $bold = false, float $sb = 0.0, float $sa = 4.0, float $firstLine = 0.0, float $lh = 1.15): array => [
        'id' => $id,
        'type' => 'rich_paragraph',
        'align' => $align,
        'space_before_pt' => $sb,
        'space_after_pt' => $sa,
        'line_height' => $lh,
        'indent_left_cm' => 0.0,
        'indent_right_cm' => 0.0,
        'first_line_cm' => $firstLine,
        'hanging_cm' => 0.0,
        'runs' => [
            [
                'text' => $text,
                'bold' => $bold,
                'italic' => false,
                'underline' => false,
            ],
        ],
    ];

    $ttd = static fn (string $id, string $prefix = 'Dikeluarkan di {{tempat_surat}}', string $tglLine = 'pada tanggal {{tanggal_surat}}'): array => [
        'id' => $id,
        'type' => 'tanda_tangan',
        'columns' => [
            [
                'lines' => array_values(array_filter([
                    $prefix,
                    $tglLine,
                    '{{ttd_atas_nama}}',
                    '{{ttd_jabatan}}',
                ], static fn (string $s): bool => $s !== '')),
                'nama' => '{{ttd_nama}}',
                'nip_or_role' => 'NIP {{ttd_nip}}',
            ],
        ],
    ];

    $pegawaiRepeater = static fn (string $id): array => [
        'id' => $id,
        'type' => 'repeater_table',
        'source' => 'pegawai_list',
        'bordered' => 'all',
        'show_header' => true,
        'space_before_pt' => 4.0,
        'space_after_pt' => 6.0,
        'columns' => [
            ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 5.0],
            ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 23.0],
            ['key' => 'nip', 'header' => 'NIP', 'align' => 'center', 'width_pct' => 26.0],
            ['key' => 'pangkat_golongan', 'header' => 'Pangkat / Gol', 'align' => 'left', 'width_pct' => 15.0],
            ['key' => 'jabatan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 21.0],
            ['key' => 'keterangan', 'header' => 'Ket.', 'align' => 'left', 'width_pct' => 10.0],
        ],
    ];

    $pageStyle = json_encode([
        'paper_size' => 'A4',
        'orientation' => 'portrait',
        'margins_mm' => ['top' => 15.0, 'right' => 20.0, 'bottom' => 20.0, 'left' => 25.0],
        'font_family' => 'Arial',
        'font_size_pt' => 11.0,
        'line_height' => 1.15,
        'exact_spacing' => true,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    $seeds = [
        [
            'kode_dokumen' => 'SPRIN',
            'kategori' => 'surat_perintah',
            'id_jenis_naskah' => $findJenis('Surat Perintah', 'SPRIN'),
            'nama_dokumen' => 'Surat Perintah (SPRIN)',
            'urutan' => 1.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'SURAT PERINTAH', 'subtitles' => [], 'nomor_template' => 'Nomor: {{nomor_surat}}'],
                ['id' => 'kv_03', 'type' => 'kv_table', 'label_cm' => 3.5, 'borderless' => true, 'rows' => [
                    ['label' => 'Dasar', 'value' => '{{dasar_hukum}}'],
                ]],
                $rp('p_04', 'MEMERINTAHKAN:', 'center', true, 8.0, 6.0),
                $rp('p_05', 'Kepada:', 'left', true, 2.0, 2.0),
                $pegawaiRepeater('rep_06'),
                ['id' => 'kv_07', 'type' => 'kv_table', 'label_cm' => 3.5, 'borderless' => true, 'rows' => [
                    ['label' => 'Untuk', 'value' => '{{untuk_tugas}}'],
                    ['label' => 'Waktu', 'value' => '{{waktu_pelaksanaan}}'],
                    ['label' => 'Tempat', 'value' => '{{lokasi_kegiatan}}'],
                ]],
                $rp('p_08', '{{penutup}}', 'justify', false, 6.0, 10.0, 1.0),
                $ttd('ttd_09', 'Dikeluarkan di {{tempat_surat}}', 'pada tanggal {{tanggal_surat}}'),
                ['id' => 'tmb_10', 'type' => 'tembusan', 'items' => ['Arsip']],
            ],
        ],
        [
            'kode_dokumen' => 'SK',
            'kategori' => 'surat_keputusan',
            'id_jenis_naskah' => $findJenis('Surat Keputusan', 'SK'),
            'nama_dokumen' => 'Surat Keputusan (SK)',
            'urutan' => 2.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'KEPUTUSAN KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI', 'subtitles' => ['NOMOR: {{nomor_surat}}', 'TENTANG', '{{perihal}}']],
                $rp('p_03', 'KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI,', 'center', true, 6.0, 8.0),
                ['id' => 'kv_04', 'type' => 'kv_table', 'label_cm' => 3.6, 'borderless' => true, 'rows' => [
                    ['label' => 'Menimbang', 'value' => 'bahwa untuk kelancaran pelaksanaan tugas pada {{nama_unit_kerja}}, perlu ditetapkan {{perihal}};'],
                    ['label' => 'Mengingat', 'value' => '{{dasar_hukum}}'],
                ]],
                $rp('p_05', 'MEMUTUSKAN:', 'center', true, 8.0, 6.0),
                ['id' => 'kv_06', 'type' => 'kv_table', 'label_cm' => 3.6, 'borderless' => true, 'rows' => [
                    ['label' => 'Menetapkan', 'value' => 'KEPUTUSAN KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI TENTANG {{perihal}}.'],
                    ['label' => 'KESATU', 'value' => '{{untuk_tugas}}'],
                    ['label' => 'KEDUA', 'value' => 'Keputusan ini mulai berlaku sejak tanggal ditetapkan ({{waktu_pelaksanaan}}) dengan ketentuan apabila terdapat kekeliruan akan diperbaiki sebagaimana mestinya.'],
                ]],
                $rp('p_07', '{{penutup}}', 'justify', false, 6.0, 10.0),
                $ttd('ttd_08', 'Ditetapkan di {{tempat_surat}}', 'pada tanggal {{tanggal_surat}}'),
                ['id' => 'pb_09', 'type' => 'page_break'],
                ['id' => 'judul_10', 'type' => 'judul', 'title' => 'LAMPIRAN KEPUTUSAN', 'subtitles' => ['Nomor: {{nomor_surat}}', 'Tanggal: {{tanggal_surat}}', 'Tentang: {{perihal}}']],
                $pegawaiRepeater('rep_11'),
                $ttd('ttd_12', '', ''),
            ],
        ],
        [
            'kode_dokumen' => 'SURAT_DINAS',
            'kategori' => 'surat_keluar',
            'id_jenis_naskah' => $findJenis('Surat Keluar', 'B'),
            'nama_dokumen' => 'Surat Keluar / Surat Dinas',
            'urutan' => 3.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'kp_02', 'type' => 'kepala_surat', 'kota_tanggal' => '{{tempat_surat}}, {{tanggal_surat}}', 'nomor' => '{{nomor_surat}}', 'sifat' => '{{sifat}}', 'lampiran' => '{{lampiran}}', 'hal' => '{{perihal}}'],
                ['id' => 'tj_03', 'type' => 'tujuan', 'lines' => ['Yth. {{kepada_yth}}', '{{alamat_tujuan}}']],
                $rp('p_04', '{{untuk_tugas}}', 'justify', false, 8.0, 6.0, 1.0),
                $rp('p_05', '{{penutup}}', 'justify', false, 2.0, 12.0, 1.0),
                $ttd('ttd_06', '', ''),
                ['id' => 'tmb_07', 'type' => 'tembusan', 'items' => ['Arsip']],
            ],
        ],
        [
            'kode_dokumen' => 'ND',
            'kategori' => 'nota_dinas',
            'id_jenis_naskah' => $findJenis('Nota Dinas', 'ND'),
            'nama_dokumen' => 'Nota Dinas (ND)',
            'urutan' => 4.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'NOTA DINAS', 'subtitles' => [], 'nomor_template' => 'Nomor: {{nomor_surat}}'],
                ['id' => 'kv_03', 'type' => 'kv_table', 'label_cm' => 3.2, 'borderless' => true, 'rows' => [
                    ['label' => 'Yth.', 'value' => '{{kepada_yth}}'],
                    ['label' => 'Dari', 'value' => '{{ttd_jabatan}}'],
                    ['label' => 'Hal', 'value' => '{{perihal}}'],
                    ['label' => 'Tanggal', 'value' => '{{tanggal_surat}}'],
                    ['label' => 'Sifat', 'value' => '{{sifat}}'],
                    ['label' => 'Lampiran', 'value' => '{{lampiran}}'],
                ]],
                $rp('p_04', '{{untuk_tugas}}', 'justify', false, 10.0, 6.0, 1.0),
                $rp('p_05', '{{penutup}}', 'justify', false, 2.0, 12.0, 1.0),
                $ttd('ttd_06', '', ''),
            ],
        ],
        [
            'kode_dokumen' => 'SKET',
            'kategori' => 'surat_keterangan',
            'id_jenis_naskah' => $findJenis('Surat Keterangan', 'SKET'),
            'nama_dokumen' => 'Surat Keterangan (SKET)',
            'urutan' => 5.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'SURAT KETERANGAN', 'subtitles' => [], 'nomor_template' => 'Nomor: {{nomor_surat}}'],
                $rp('p_03', 'Yang bertanda tangan di bawah ini:', 'left', false, 6.0, 3.0),
                ['id' => 'kv_04', 'type' => 'kv_table', 'label_cm' => 4.2, 'borderless' => true, 'rows' => [
                    ['label' => 'Nama', 'value' => '{{ttd_nama}}'],
                    ['label' => 'NIP', 'value' => '{{ttd_nip}}'],
                    ['label' => 'Jabatan', 'value' => '{{ttd_jabatan}}'],
                ]],
                $rp('p_05', 'Dengan ini menerangkan bahwa:', 'left', false, 6.0, 3.0),
                ['id' => 'kv_06', 'type' => 'kv_table', 'label_cm' => 4.2, 'borderless' => true, 'rows' => [
                    ['label' => 'Nama', 'value' => '{{pegawai_nama}}'],
                    ['label' => 'NIP', 'value' => '{{pegawai_nip}}'],
                    ['label' => 'Pangkat / Golongan', 'value' => '{{pegawai_pangkat_golongan}}'],
                    ['label' => 'Jabatan', 'value' => '{{pegawai_jabatan}}'],
                    ['label' => 'Unit Kerja', 'value' => '{{pegawai_unit_kerja}}'],
                ]],
                $rp('p_07', '{{untuk_tugas}}', 'justify', false, 6.0, 6.0, 1.0),
                $rp('p_08', '{{penutup}}', 'justify', false, 2.0, 12.0, 1.0),
                $ttd('ttd_09', '{{tempat_surat}}, {{tanggal_surat}}', ''),
            ],
        ],
        [
            'kode_dokumen' => 'SP',
            'kategori' => 'surat_pengantar',
            'id_jenis_naskah' => $findJenis('Surat Pengantar', 'SP'),
            'nama_dokumen' => 'Surat Pengantar (SP)',
            'urutan' => 6.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                $rp('p_02', '{{tempat_surat}}, {{tanggal_surat}}', 'right', false, 4.0, 4.0),
                ['id' => 'tj_03', 'type' => 'tujuan', 'lines' => ['Yth. {{kepada_yth}}', '{{alamat_tujuan}}']],
                ['id' => 'judul_04', 'type' => 'judul', 'title' => 'SURAT PENGANTAR', 'subtitles' => [], 'nomor_template' => 'Nomor: {{nomor_surat}}'],
                [
                    'id' => 'tbl_05',
                    'type' => 'rich_table',
                    'bordered' => 'all',
                    'col_widths_pct' => [8.0, 48.0, 18.0, 26.0],
                    'space_before_pt' => 4.0,
                    'space_after_pt' => 10.0,
                    'rows' => [
                        [
                            'is_header' => true,
                            'cells' => [
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'center', 'paragraphs' => [['align' => 'center', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => 'No', 'bold' => true, 'italic' => false, 'underline' => false]]]]],
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'center', 'paragraphs' => [['align' => 'center', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => 'Naskah Dinas / Barang yang Dikirim', 'bold' => true, 'italic' => false, 'underline' => false]]]]],
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'center', 'paragraphs' => [['align' => 'center', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => 'Banyaknya', 'bold' => true, 'italic' => false, 'underline' => false]]]]],
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'center', 'paragraphs' => [['align' => 'center', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => 'Keterangan', 'bold' => true, 'italic' => false, 'underline' => false]]]]],
                            ],
                        ],
                        [
                            'is_header' => false,
                            'cells' => [
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['align' => 'center', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => '1.', 'bold' => false, 'italic' => false, 'underline' => false]]]]],
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['align' => 'left', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => '{{perihal}}', 'bold' => false, 'italic' => false, 'underline' => false]]]]],
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['align' => 'center', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => '{{lampiran}}', 'bold' => false, 'italic' => false, 'underline' => false]]]]],
                                ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['align' => 'left', 'space_before_pt' => 0, 'space_after_pt' => 0, 'runs' => [['text' => '{{untuk_tugas}}', 'bold' => false, 'italic' => false, 'underline' => false]]]]],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'ttd_06',
                    'type' => 'tanda_tangan',
                    'columns' => [
                        ['lines' => ['Diterima tanggal ................', 'Penerima,'], 'nama' => '..............................', 'nip_or_role' => 'NIP ..........................'],
                        ['lines' => ['{{ttd_atas_nama}}', '{{ttd_jabatan}}'], 'nama' => '{{ttd_nama}}', 'nip_or_role' => 'NIP {{ttd_nip}}'],
                    ],
                ],
            ],
        ],
        [
            'kode_dokumen' => 'PNY',
            'kategori' => 'surat_pernyataan',
            'id_jenis_naskah' => $findJenis('Surat Pernyataan', 'PNY'),
            'nama_dokumen' => 'Surat Pernyataan (PNY)',
            'urutan' => 7.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'SURAT PERNYATAAN', 'subtitles' => [], 'nomor_template' => 'Nomor: {{nomor_surat}}'],
                $rp('p_03', 'Yang bertanda tangan di bawah ini:', 'left', false, 6.0, 3.0),
                ['id' => 'kv_04', 'type' => 'kv_table', 'label_cm' => 4.2, 'borderless' => true, 'rows' => [
                    ['label' => 'Nama', 'value' => '{{ttd_nama}}'],
                    ['label' => 'NIP', 'value' => '{{ttd_nip}}'],
                    ['label' => 'Jabatan', 'value' => '{{ttd_jabatan}}'],
                ]],
                $rp('p_05', 'Dengan ini menyatakan dengan sesungguhnya bahwa:', 'left', false, 6.0, 4.0),
                $rp('p_06', '{{untuk_tugas}}', 'justify', false, 2.0, 6.0, 1.0),
                $rp('p_07', '{{penutup}}', 'justify', false, 2.0, 12.0, 1.0),
                $ttd('ttd_08', '{{tempat_surat}}, {{tanggal_surat}}', 'Yang membuat pernyataan,'),
            ],
        ],
        [
            'kode_dokumen' => 'PENG',
            'kategori' => 'pengumuman',
            'id_jenis_naskah' => $findJenis('Pengumuman', 'PENG'),
            'nama_dokumen' => 'Pengumuman (PENG)',
            'urutan' => 8.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'PENGUMUMAN', 'subtitles' => ['NOMOR: {{nomor_surat}}', 'TENTANG', '{{perihal}}']],
                $rp('p_03', '{{untuk_tugas}}', 'justify', false, 8.0, 6.0, 1.0),
                $rp('p_04', '{{penutup}}', 'justify', false, 2.0, 12.0, 1.0),
                $ttd('ttd_05', 'Dikeluarkan di {{tempat_surat}}', 'pada tanggal {{tanggal_surat}}'),
            ],
        ],
        [
            'kode_dokumen' => 'BAA',
            'kategori' => 'berita_acara',
            'id_jenis_naskah' => $findJenis('Berita Acara', 'BAA'),
            'nama_dokumen' => 'Berita Acara (BAA)',
            'urutan' => 9.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'judul_02', 'type' => 'judul', 'title' => 'BERITA ACARA', 'subtitles' => ['{{perihal}}'], 'nomor_template' => 'Nomor: {{nomor_surat}}'],
                $rp('p_03', 'Pada hari ini, {{kalimat_tanggal}}, bertempat di {{lokasi_kegiatan}}, kami yang bertanda tangan di bawah ini:', 'justify', false, 6.0, 4.0, 1.0),
                $pegawaiRepeater('rep_04'),
                $rp('p_05', '{{untuk_tugas}}', 'justify', false, 6.0, 6.0, 1.0),
                $rp('p_06', '{{penutup}}', 'justify', false, 2.0, 12.0, 1.0),
                [
                    'id' => 'ttd_07',
                    'type' => 'tanda_tangan',
                    'columns' => [
                        ['lines' => ['Pihak Pertama,'], 'nama' => '{{pegawai_nama}}', 'nip_or_role' => 'NIP {{pegawai_nip}}'],
                        ['lines' => ['{{ttd_atas_nama}}', '{{ttd_jabatan}}'], 'nama' => '{{ttd_nama}}', 'nip_or_role' => 'NIP {{ttd_nip}}'],
                    ],
                ],
            ],
        ],
        [
            'kode_dokumen' => 'UND',
            'kategori' => 'undangan',
            'id_jenis_naskah' => $findJenis('Undangan', 'UN'),
            'nama_dokumen' => 'Surat Undangan',
            'urutan' => 10.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'kp_02', 'type' => 'kepala_surat', 'kota_tanggal' => '{{tempat_surat}}, {{tanggal_surat}}', 'nomor' => '{{nomor_surat}}', 'sifat' => '{{sifat}}', 'lampiran' => '{{lampiran}}', 'hal' => '{{perihal}}'],
                ['id' => 'tj_03', 'type' => 'tujuan', 'lines' => ['Yth. {{kepada_yth}}', '{{alamat_tujuan}}']],
                $rp('p_04', 'Sehubungan dengan {{perihal}}, dengan ini kami mengharapkan kehadiran Saudara pada:', 'justify', false, 8.0, 4.0, 1.0),
                ['id' => 'kv_05', 'type' => 'kv_table', 'label_cm' => 3.8, 'borderless' => true, 'rows' => [
                    ['label' => 'Hari / Tanggal', 'value' => '{{waktu_pelaksanaan}}'],
                    ['label' => 'Tempat', 'value' => '{{lokasi_kegiatan}}'],
                    ['label' => 'Acara', 'value' => '{{untuk_tugas}}'],
                ]],
                $rp('p_06', '{{penutup}}', 'justify', false, 6.0, 12.0, 1.0),
                $ttd('ttd_07', '', ''),
            ],
        ],
        [
            'kode_dokumen' => 'SE',
            'kategori' => 'surat_edaran',
            'id_jenis_naskah' => $findJenis('Surat Edaran', 'SE'),
            'nama_dokumen' => 'Surat Edaran (SE)',
            'urutan' => 11.0,
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                ['id' => 'tj_02', 'type' => 'tujuan', 'lines' => ['Yth. {{kepada_yth}}', '{{alamat_tujuan}}']],
                ['id' => 'judul_03', 'type' => 'judul', 'title' => 'SURAT EDARAN', 'subtitles' => ['NOMOR: {{nomor_surat}}', 'TENTANG', '{{perihal}}']],
                $rp('p_04', '1. Dasar Hukum', 'left', true, 6.0, 2.0),
                $rp('p_05', '{{dasar_hukum}}', 'justify', false, 0.0, 6.0, 0.6),
                $rp('p_06', '2. Isi Edaran', 'left', true, 2.0, 2.0),
                $rp('p_07', '{{untuk_tugas}}', 'justify', false, 0.0, 6.0, 0.6),
                $rp('p_08', '3. Penutup', 'left', true, 2.0, 2.0),
                $rp('p_09', '{{penutup}}', 'justify', false, 0.0, 12.0, 0.6),
                $ttd('ttd_10', 'Ditetapkan di {{tempat_surat}}', 'pada tanggal {{tanggal_surat}}'),
            ],
        ],
    ];

    $chkStmt = $pdo->prepare(
        'SELECT id_template FROM pengadaan_template WHERE kode_dokumen = ? AND kategori = ? LIMIT 1'
    );
    $insStmt = $pdo->prepare(
        "INSERT INTO pengadaan_template
            (modul, kode_dokumen, kategori, id_jenis_naskah, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, is_custom, blocks_json, default_blocks_json, page_style_json, default_page_style_json)
         VALUES ('administrasi', ?, ?, ?, ?, 'Administrasi', ?, 1, 'portrait', 1, 0, ?, ?, ?, ?)"
    );

    foreach ($seeds as $seed) {
        $chkStmt->execute([$seed['kode_dokumen'], $seed['kategori']]);
        if ($chkStmt->fetchColumn() !== false) {
            continue;
        }
        $blocksJson = json_encode($seed['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $insStmt->execute([
            $seed['kode_dokumen'],
            $seed['kategori'],
            $seed['id_jenis_naskah'],
            $seed['nama_dokumen'],
            $seed['urutan'],
            $blocksJson,
            $blocksJson,
            $pageStyle,
            $pageStyle,
        ]);
    }
};
