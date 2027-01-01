<?php
declare(strict_types=1);

/**
 * 13 Official KPP Kendari Administrasi (Surat Dinas) starter templates
 * derived from forensic OOXML analysis of the 15 official Google Drive files.
 *
 * Family A (Bookman Old Style 12pt, F4 215x330mm, lh 1.15 body / 1.5 TTD):
 *   SPRIN, SPRIN_LAMP, SPPH, SK
 * Family B (Arial 12pt, A4 210x297mm, lh 1.5):
 *   SD_TUNGGAL, SD_LAMP, ND, ND_BIAYA, SPENG, PENG, PNY, BAA, SKET
 *
 * @return list<array<string, mixed>>
 */
function administrasi_official_templates_data(): array
{
    $p = static function (
        string $id,
        string $text,
        string $align = 'left',
        bool $bold = false,
        float $lh = 1.5,
        float $sb = 0.0,
        float $sa = 0.0,
        float $indL = 0.0,
        float $firstLine = 0.0,
        float $hanging = 0.0,
        string $marker = '',
        bool $underline = false,
        bool $italic = false
    ): array {
        $blk = [
            'id' => $id,
            'type' => 'rich_paragraph',
            'align' => $align,
            'space_before_pt' => $sb,
            'space_after_pt' => $sa,
            'line_height' => $lh,
            'runs' => $text !== '' ? [[
                'text' => $text,
                'bold' => $bold,
                'italic' => $italic,
                'underline' => $underline,
            ]] : [],
        ];
        if ($indL > 0) {
            $blk['indent_left_cm'] = $indL;
        }
        if (abs($firstLine) > 0.001) {
            $blk['first_line_cm'] = $firstLine;
        }
        if ($hanging > 0) {
            $blk['hanging_cm'] = $hanging;
        }
        if ($marker !== '') {
            $blk['list_marker'] = $marker;
        }
        return $blk;
    };

    $cp = static function (
        string $text,
        string $align = 'left',
        bool $bold = false,
        float $lh = 1.5,
        float $sa = 0.0,
        float $indL = 0.0,
        float $firstLine = 0.0,
        float $hanging = 0.0,
        string $marker = ''
    ): array {
        $para = [
            'align' => $align,
            'space_before_pt' => 0.0,
            'space_after_pt' => $sa,
            'line_height' => $lh,
            'runs' => $text !== '' ? [[
                'text' => $text,
                'bold' => $bold,
                'italic' => false,
                'underline' => false,
            ]] : [],
        ];
        if ($indL > 0) {
            $para['indent_left_cm'] = $indL;
        }
        if (abs($firstLine) > 0.001) {
            $para['first_line_cm'] = $firstLine;
        }
        if ($hanging > 0) {
            $para['hanging_cm'] = $hanging;
        }
        if ($marker !== '') {
            $para['list_marker'] = $marker;
        }
        return $para;
    };

    $cell = static fn (array $paras, int $colspan = 1, int $rowspan = 1, string $valign = 'top'): array => [
        'colspan' => $colspan,
        'rowspan' => $rowspan,
        'valign' => $valign,
        'paragraphs' => $paras,
    ];

    $skipH = static fn (): array => [
        'merged_skip' => true,
        'merge_dir' => 'h',
        'colspan' => 1,
        'rowspan' => 1,
        'paragraphs' => [],
    ];

    $skipV = static fn (int $colspan = 1): array => [
        'merged_skip' => true,
        'merge_dir' => 'v',
        'colspan' => $colspan,
        'rowspan' => 1,
        'paragraphs' => [],
    ];

    $lampHdr = static function (string $id, array $titleLines, float $spacerPct = 44.0) use ($cp, $cell, $skipH): array {
        $valPct = round(max(10.0, 100.0 - $spacerPct - 15.0), 2);
        $rows = [];
        foreach ($titleLines as $tl) {
            $rows[] = ['is_header' => false, 'cells' => [
                $cell([$cp('', 'left', false, 1.5)]),
                $cell([$cp($tl, 'left', false, 1.5)], 3, 1),
                $skipH(),
                $skipH(),
            ]];
        }
        $rows[] = ['is_header' => false, 'cells' => [
            $cell([$cp('', 'left', false, 1.5)]),
            $cell([$cp('Nomor', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('{{nomor_surat}}', 'left', false, 1.5)]),
        ]];
        $rows[] = ['is_header' => false, 'cells' => [
            $cell([$cp('', 'left', false, 1.5)]),
            $cell([$cp('Tanggal', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('{{tanggal_surat}}', 'left', false, 1.5)]),
        ]];
        return [
            'id' => $id,
            'type' => 'rich_table',
            'bordered' => 'none',
            'col_widths_pct' => [$spacerPct, 12.0, 3.0, $valPct],
            'space_before_pt' => 0.0,
            'space_after_pt' => 10.0,
            'rows' => $rows,
        ];
    };

    $tbl = static fn (string $id, array $colWidths, array $rows, string $bordered = 'none', float $sb = 4.0, float $sa = 6.0): array => [
        'id' => $id,
        'type' => 'rich_table',
        'bordered' => $bordered,
        'col_widths_pct' => $colWidths,
        'space_before_pt' => $sb,
        'space_after_pt' => $sa,
        'rows' => $rows,
    ];

    $ttdRight = static function (string $prefix, float $indCm, float $lh, string $subToken, bool $withDate = true, string $jabatanLine1 = '{{ttd_jabatan}}', string $jabatanLine2 = '', string $roleLabel = ''): array {
        $out = [];
        if ($withDate) {
            $out[] = [
                'id' => $prefix . '_tgl',
                'type' => 'rich_paragraph',
                'align' => 'left',
                'indent_left_cm' => $indCm,
                'space_before_pt' => 10.0,
                'space_after_pt' => 0.0,
                'line_height' => $lh,
                'runs' => [['text' => '{{tempat_surat}}, {{tanggal_surat}}', 'bold' => false, 'italic' => false, 'underline' => false]],
            ];
        }
        if ($roleLabel !== '') {
            $out[] = [
                'id' => $prefix . '_role',
                'type' => 'rich_paragraph',
                'align' => 'left',
                'indent_left_cm' => $indCm,
                'space_before_pt' => $withDate ? 0.0 : 10.0,
                'space_after_pt' => 0.0,
                'line_height' => $lh,
                'runs' => [['text' => $roleLabel, 'bold' => false, 'italic' => false, 'underline' => false]],
            ];
        }
        $out[] = [
            'id' => $prefix . '_jab1',
            'type' => 'rich_paragraph',
            'align' => 'left',
            'indent_left_cm' => $indCm,
            'space_before_pt' => (!$withDate && $roleLabel === '') ? 10.0 : 0.0,
            'space_after_pt' => 0.0,
            'line_height' => $lh,
            'runs' => [['text' => $jabatanLine1, 'bold' => false, 'italic' => false, 'underline' => false]],
        ];
        if ($jabatanLine2 !== '') {
            $out[] = [
                'id' => $prefix . '_jab2',
                'type' => 'rich_paragraph',
                'align' => 'left',
                'indent_left_cm' => $indCm,
                'space_before_pt' => 0.0,
                'space_after_pt' => 0.0,
                'line_height' => $lh,
                'runs' => [['text' => $jabatanLine2, 'bold' => false, 'italic' => false, 'underline' => false]],
            ];
        }
        $out[] = [
            'id' => $prefix . '_spc',
            'type' => 'rich_paragraph',
            'align' => 'left',
            'indent_left_cm' => $indCm,
            'space_before_pt' => 24.0,
            'space_after_pt' => 24.0,
            'line_height' => $lh,
            'runs' => [['text' => '${ttd_pengirim}', 'bold' => false, 'italic' => false, 'underline' => false]],
        ];
        $out[] = [
            'id' => $prefix . '_nama',
            'type' => 'rich_paragraph',
            'align' => 'left',
            'indent_left_cm' => $indCm,
            'space_before_pt' => 0.0,
            'space_after_pt' => 0.0,
            'line_height' => $lh,
            'runs' => [['text' => '{{ttd_nama}}', 'bold' => false, 'italic' => false, 'underline' => false]],
        ];
        $out[] = [
            'id' => $prefix . '_sub',
            'type' => 'rich_paragraph',
            'align' => 'left',
            'indent_left_cm' => $indCm,
            'space_before_pt' => 0.0,
            'space_after_pt' => 0.0,
            'line_height' => $lh,
            'runs' => [['text' => $subToken, 'bold' => false, 'italic' => false, 'underline' => false]],
        ];
        return $out;
    };

    $styleF4Bookman = static fn (float $t, float $r, float $b, float $l): array => [
        'paper_size' => 'F4',
        'orientation' => 'portrait',
        'margins_mm' => ['top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l],
        'font_family' => 'Bookman Old Style',
        'font_size_pt' => 12.0,
        'line_height' => 1.5,
        'exact_spacing' => true,
    ];

    $styleA4Arial = static fn (float $t, float $r, float $b, float $l): array => [
        'paper_size' => 'A4',
        'orientation' => 'portrait',
        'margins_mm' => ['top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l],
        'font_family' => 'Arial',
        'font_size_pt' => 12.0,
        'line_height' => 1.5,
        'exact_spacing' => true,
    ];

    $sprinRepeater = [
        'id' => 'sprin_lamp_tbl',
        'type' => 'repeater_table',
        'source' => 'pegawai_list',
        'bordered' => 'all',
        'show_header' => true,
        'space_before_pt' => 6.0,
        'space_after_pt' => 10.0,
        'columns' => [
            ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
            ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 27.0],
            ['key' => 'pangkat_golongan', 'header' => 'Pangkat/ Gol.', 'align' => 'left', 'width_pct' => 25.0],
            ['key' => 'jabatan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 26.0],
            ['key' => 'keterangan', 'header' => 'Ket.', 'align' => 'center', 'width_pct' => 15.0],
        ],
    ];

    $sdLampRepeater = [
        'id' => 'sd_lamp_tbl',
        'type' => 'repeater_table',
        'source' => 'pegawai_list',
        'bordered' => 'all',
        'show_header' => true,
        'space_before_pt' => 6.0,
        'space_after_pt' => 10.0,
        'columns' => [
            ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
            ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 27.0],
            ['key' => 'pangkat_golongan', 'header' => 'Pangkat/ Gol.', 'align' => 'left', 'width_pct' => 25.0],
            ['key' => 'jabatan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 26.0],
            ['key' => 'keterangan', 'header' => 'Ket.', 'align' => 'center', 'width_pct' => 15.0],
        ],
    ];

    return [
        // 1. SPRIN — Surat Perintah (Tanpa Lampiran)
        [
            'kode_dokumen' => 'SPRIN',
            'kategori' => 'surat_perintah',
            'jenis_nama' => 'Surat Perintah',
            'jenis_kode' => 'SPRIN',
            'nama_dokumen' => 'Surat Perintah (Tanpa Lampiran)',
            'urutan' => 1.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(17.5, 25.0, 17.5, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('sprin_j1', 'SURAT PERINTAH KEPALA KANTOR PENCARIAN DAN PERTOLONGAN', 'center', false, 1.5, 6.0, 0.0),
                $p('sprin_j2', 'KELAS A KENDARI', 'center', false, 1.5, 0.0, 6.0),
                $p('sprin_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $tbl('sprin_body', [21.0, 3.0, 20.0, 3.0, 53.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Menimbang', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('bahwa dalam rangka pelaksanaan kegiatan {{perihal}}, maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, 'a.'),
                            $cp('bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, 'b.'),
                        ], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Dasar', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;', 'justify', false, 1.5, 6.0)], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Memberi Perintah', 'center', false, 1.5, 6.0)], 5, 1),
                        $skipH(), $skipH(), $skipH(), $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Kepada', 'left', false, 1.5)], 1, 4),
                        $cell([$cp(':', 'center', false, 1.5)], 1, 4),
                        $cell([$cp('Nama', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{pegawai_nama}}', 'left', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $skipV(), $skipV(),
                        $cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{pegawai_pangkat_golongan}}', 'left', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $skipV(), $skipV(),
                        $cell([$cp('Jabatan', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $skipV(), $skipV(),
                        $cell([$cp('NIP.', 'left', false, 1.5, 6.0)]),
                        $cell([$cp(':', 'center', false, 1.5, 6.0)]),
                        $cell([$cp('{{pegawai_nip}};', 'left', false, 1.5, 6.0)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Untuk', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('{{untuk_tugas}}', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '1.'),
                            $cp('Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '2.'),
                            $cp('Melaporkan hasil kegiatan kepada Kepala Kantor;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '3.'),
                            $cp('Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, '4.'),
                        ], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                ], 'none', 4.0, 8.0),
            ], $ttdRight('sprin_ttd', 7.25, 1.5, '{{ttd_pangkat_golongan}}', true, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 2. SPRIN_LAMP — Surat Perintah (Dengan Lampiran)
        [
            'kode_dokumen' => 'SPRIN_LAMP',
            'kategori' => 'surat_perintah',
            'jenis_nama' => 'Surat Perintah',
            'jenis_kode' => 'SPRIN',
            'nama_dokumen' => 'Surat Perintah (Dengan Lampiran)',
            'urutan' => 2.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(17.5, 25.0, 17.5, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('sprl_j1', 'SURAT PERINTAH KEPALA KANTOR PENCARIAN DAN PERTOLONGAN', 'center', false, 1.5, 6.0, 0.0),
                $p('sprl_j2', 'KELAS A KENDARI', 'center', false, 1.5, 0.0, 6.0),
                $p('sprl_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $tbl('sprl_body', [21.0, 3.0, 76.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Menimbang', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('bahwa dalam rangka pelaksanaan kegiatan {{perihal}}, maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, 'a.'),
                            $cp('bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, 'b.'),
                        ]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Dasar', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;', 'justify', false, 1.5, 6.0)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Memberi Perintah', 'center', false, 1.5, 6.0)], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Kepada', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('Daftar nama pegawai terlampir;', 'justify', false, 1.5, 6.0)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Untuk', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('{{untuk_tugas}}', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '1.'),
                            $cp('Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '2.'),
                            $cp('Melaporkan hasil kegiatan kepada Kepala Kantor;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '3.'),
                            $cp('Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, '4.'),
                        ]),
                    ]],
                ], 'none', 4.0, 8.0),
            ], $ttdRight('sprl_ttd1', 7.25, 1.5, '{{ttd_pangkat_golongan}}', true, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,'), [
                ['id' => 'sprl_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                $lampHdr('sprl_lh', ['Lampiran Surat Perintah'], 44.0),
                $p('sprl_lt1', 'Daftar Nama Pegawai', 'center', false, 1.5, 0.0, 0.0),
                $p('sprl_lt2', '{{perihal}}', 'center', false, 1.5, 0.0, 8.0),
                $sprinRepeater,
            ], $ttdRight('sprl_ttd2', 7.25, 1.5, '{{ttd_pangkat_golongan}}', false, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 3. SPPH — Surat Perintah Pelaksana Harian (PLH)
        [
            'kode_dokumen' => 'SPPH',
            'kategori' => 'surat_perintah',
            'jenis_nama' => 'Surat Perintah',
            'jenis_kode' => 'SPRIN',
            'nama_dokumen' => 'Surat Perintah Pelaksana Harian (PLH)',
            'urutan' => 3.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(17.5, 25.0, 12.5, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('spph_j1', 'SURAT PERINTAH PELAKSANA HARIAN', 'center', false, 1.5, 6.0, 0.0),
                $p('spph_j2', 'KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI', 'center', false, 1.5, 0.0, 6.0),
                $p('spph_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $tbl('spph_body', [21.0, 3.0, 20.0, 3.0, 53.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Menimbang', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('bahwa untuk menunjang kelancaran pelaksanaan tugas-tugas harian Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari selama Melaksanakan Cuti Tahunan, perlu menunjuk pegawai sebagai Pelaksana Harian;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, 'a.'),
                            $cp('bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah Tugas;', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, 'b.'),
                        ], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Dasar', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;', 'justify', false, 1.5, 6.0)], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Memberi Perintah', 'center', false, 1.5, 6.0)], 5, 1),
                        $skipH(), $skipH(), $skipH(), $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Kepada', 'left', false, 1.5)], 1, 4),
                        $cell([$cp(':', 'center', false, 1.5)], 1, 4),
                        $cell([$cp('Nama', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{pegawai_nama}}', 'left', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $skipV(), $skipV(),
                        $cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{pegawai_pangkat_golongan}}', 'left', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $skipV(), $skipV(),
                        $cell([$cp('Jabatan', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $skipV(), $skipV(),
                        $cell([$cp('NIP.', 'left', false, 1.5, 6.0)]),
                        $cell([$cp(':', 'center', false, 1.5, 6.0)]),
                        $cell([$cp('{{pegawai_nip}};', 'left', false, 1.5, 6.0)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Untuk', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('Terhitung mulai tanggal {{waktu_pelaksanaan}} disamping jabatannya sebagai {{pegawai_jabatan}} juga melaksanakan tugas sebagai Pelaksana Harian Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '1.'),
                            $cp('Melaksanakan perintah ini dengan seksama dan penuh rasa tanggung jawab.', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, '2.'),
                        ], 3, 1),
                        $skipH(),
                        $skipH(),
                    ]],
                ], 'none', 4.0, 8.0),
            ], $ttdRight('spph_ttd', 7.25, 1.5, '{{ttd_pangkat_golongan}}', true, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 4. SK — Surat Keputusan (+ Lampiran I)
        [
            'kode_dokumen' => 'SK',
            'kategori' => 'surat_keputusan',
            'jenis_nama' => 'Surat Keputusan',
            'jenis_kode' => 'SK',
            'nama_dokumen' => 'Surat Keputusan (SK + Lampiran)',
            'urutan' => 4.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(15.0, 18.5, 15.0, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('sk_j1', 'SURAT KEPUTUSAN KUASA PENGGUNA ANGGARAN', 'center', false, 1.5, 6.0, 0.0),
                $p('sk_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 6.0),
                $p('sk_t1', 'TENTANG', 'center', false, 1.5, 0.0, 6.0),
                $p('sk_t2', '{{perihal}}', 'center', false, 1.5, 0.0, 6.0),
                $p('sk_t3', 'DENGAN RAHMAT TUHAN YANG MAHA ESA', 'center', false, 1.5, 0.0, 6.0),
                $p('sk_t4', 'KUASA PENGGUNA ANGGARAN', 'center', false, 1.5, 0.0, 0.0),
                $p('sk_t5', 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI', 'center', false, 1.5, 0.0, 8.0),
                $tbl('sk_kons', [22.0, 3.0, 75.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Menimbang', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('bahwa dalam rangka pelaksanaan {{perihal}} di lingkungan Kantor Pencarian dan Pertolongan Kelas A Kendari, perlu ditetapkan tim pelaksana;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, 'a.'),
                            $cp('bahwa sehubungan dengan hal tersebut di atas, perlu ditetapkan dengan Keputusan Kuasa Pengguna Anggaran.', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, 'b.'),
                        ]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Mengingat', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '1.'),
                            $cp('Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '2.'),
                            $cp('Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, '3.'),
                        ]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Memperhatikan', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('Daftar Isian Pelaksanaan Anggaran (DIPA) Kantor Pencarian dan Pertolongan Kelas A Kendari Tahun Anggaran {{tahun_anggaran}}.', 'justify', false, 1.5, 6.0)]),
                    ]],
                ], 'none', 2.0, 6.0),
                $p('sk_mem', 'MEMUTUSKAN:', 'center', false, 1.5, 6.0, 6.0),
                $tbl('sk_diktum', [22.0, 3.0, 75.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Menetapkan', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('KEPUTUSAN KUASA PENGGUNA ANGGARAN TENTANG {{perihal}}.', 'justify', false, 1.5, 3.0)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('KESATU', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{untuk_tugas}}', 'justify', false, 1.5, 3.0)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('KEDUA', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan apabila dikemudian hari terdapat kekeliruan akan diadakan pembetulan sebagaimana mestinya.', 'justify', false, 1.5, 4.0)]),
                    ]],
                ], 'none', 2.0, 8.0),
                $p('sk_dt1', 'Ditetapkan di {{tempat_surat}}', 'left', false, 1.5, 6.0, 0.0, 7.5),
                $p('sk_dt2', 'Pada tanggal {{tanggal_surat}}', 'left', false, 1.5, 0.0, 0.0, 7.5),
            ], $ttdRight('sk_ttd', 7.5, 1.5, 'NIP. {{ttd_nip}}', false, 'KUASA PENGGUNA ANGGARAN', 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI,'), [
                ['id' => 'sk_tmb', 'type' => 'tembusan', 'items' => ['Kepala Badan Nasional Pencarian dan Pertolongan', 'Arsip']],
                ['id' => 'sk_pb1', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                $lampHdr('sk_lh', ['Lampiran I Surat Keputusan Kuasa Pengguna Anggaran', 'Kantor Pencarian dan Pertolongan Kelas A Kendari'], 36.0),
                $p('sk_lt1', '{{perihal}}', 'center', false, 1.5, 0.0, 0.0),
                $p('sk_lt2', 'Kantor Pencarian dan Pertolongan Kelas A Kendari', 'center', false, 1.5, 0.0, 8.0),
                $tbl('sk_lamp1_tbl', [9.0, 41.0, 28.0, 22.0], [
                    ['is_header' => true, 'cells' => [
                        $cell([$cp('NO.', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('NAMA/NIP.', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('JABATAN', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp("HONORARIUM\nPER BULAN", 'center', true, 1.15)], 1, 1, 'center'),
                    ]],
                    ['is_header' => true, 'cells' => [
                        $cell([$cp('1', 'center', false, 1.15)]),
                        $cell([$cp('2', 'center', false, 1.15)]),
                        $cell([$cp('3', 'center', false, 1.15)]),
                        $cell([$cp('4', 'center', false, 1.15)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('1', 'center', false, 1.15)]),
                        $cell([$cp("{{pegawai_nama}}\nNIP. {{pegawai_nip}}", 'left', false, 1.15)]),
                        $cell([$cp('Penanggung Jawab', 'left', false, 1.15)]),
                        $cell([$cp('-', 'right', false, 1.15)]),
                    ]],
                ], 'all', 4.0, 10.0),
            ], $ttdRight('sk_ttd2', 7.5, 1.5, 'NIP. {{ttd_nip}}', false, 'KUASA PENGGUNA ANGGARAN', 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI,')),
        ],

        // 5. SD_TUNGGAL — Surat Dinas (Tanpa Lampiran)
        [
            'kode_dokumen' => 'SD_TUNGGAL',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Dinas (Tanpa Lampiran)',
            'urutan' => 5.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $tbl('sd_meta', [16.0, 3.0, 45.0, 36.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Nomor', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{nomor_surat}}', 'left', false, 1.5)]),
                        $cell([$cp('{{tempat_surat}}, {{tanggal_surat}}', 'right', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Sifat', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{sifat}}', 'left', false, 1.5)], 2, 1),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Lampiran', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{lampiran}}', 'left', false, 1.5)], 2, 1),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Hal', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{perihal}}', 'left', false, 1.5)], 2, 1),
                        $skipH(),
                    ]],
                ], 'none', 2.0, 8.0),
                $p('sd_yth', "Yth.\t{{kepada_yth}}", 'left', false, 1.5, 4.0, 0.0),
                $p('sd_di', 'di', 'left', false, 1.5, 0.0, 0.0),
                $p('sd_tmpt', '{{alamat_tujuan}}', 'left', false, 1.5, 0.0, 10.0),
                $p('sd_p1', '{{dasar_hukum}}', 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.0),
                $p('sd_p2', '{{untuk_tugas}}', 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.0),
                $p('sd_pen', '{{penutup}}', 'justify', false, 1.5, 0.0, 12.0, 0.0, 1.0),
            ], $ttdRight('sd_ttd', 8.0, 1.5, '{{ttd_pangkat_golongan}}', false, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 6. SD_LAMP — Surat Dinas (Dengan Lampiran)
        [
            'kode_dokumen' => 'SD_LAMP',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Dinas (Dengan Lampiran)',
            'urutan' => 6.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $tbl('sdl_meta', [16.0, 3.0, 45.0, 36.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Nomor', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{nomor_surat}}', 'left', false, 1.5)]),
                        $cell([$cp('{{tempat_surat}}, {{tanggal_surat}}', 'right', false, 1.5)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Sifat', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{sifat}}', 'left', false, 1.5)], 2, 1),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Lampiran', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('1 (satu) lembar', 'left', false, 1.5)], 2, 1),
                        $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Hal', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([$cp('{{perihal}}', 'left', false, 1.5)], 2, 1),
                        $skipH(),
                    ]],
                ], 'none', 2.0, 8.0),
                $p('sdl_yth', "Yth.\t{{kepada_yth}}", 'left', false, 1.5, 4.0, 0.0),
                $p('sdl_di', 'di', 'left', false, 1.5, 0.0, 0.0),
                $p('sdl_tmpt', '{{alamat_tujuan}}', 'left', false, 1.5, 0.0, 10.0),
                $p('sdl_p1', '{{dasar_hukum}}', 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.0),
                $p('sdl_p2', '{{untuk_tugas}}', 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.0),
                $p('sdl_pen', '{{penutup}}', 'justify', false, 1.5, 0.0, 12.0, 0.0, 1.0),
            ], $ttdRight('sdl_ttd1', 8.0, 1.5, '{{ttd_pangkat_golongan}}', false, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,'), [
                ['id' => 'sdl_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                $lampHdr('sdl_lh', ['Lampiran Surat Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari'], 44.0),
                $p('sdl_lt1', '{{perihal}}', 'center', false, 1.5, 0.0, 8.0),
                $sdLampRepeater,
            ], $ttdRight('sdl_ttd2', 8.0, 1.5, '{{ttd_pangkat_golongan}}', false, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 7. ND — Nota Dinas
        [
            'kode_dokumen' => 'ND',
            'kategori' => 'nota_dinas',
            'jenis_nama' => 'Nota Dinas',
            'jenis_kode' => 'ND',
            'nama_dokumen' => 'Nota Dinas',
            'urutan' => 7.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(20.0, 20.0, 20.0, 30.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('nd_j1', 'NOTA DINAS', 'center', false, 1.5, 4.0, 0.0),
                $p('nd_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $tbl('nd_meta', [18.0, 3.0, 79.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Yth.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{kepada_yth}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Dari', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Hal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{perihal}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Tanggal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{tanggal_surat}}', 'left', false, 1.5)])]],
                ], 'none', 2.0, 8.0),
                $p('nd_p1', '{{untuk_tugas}}', 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.27),
                $p('nd_pen', '{{penutup}}', 'justify', false, 1.5, 0.0, 12.0, 0.0, 1.27),
            ], $ttdRight('nd_ttd', 9.5, 1.5, '{{ttd_pangkat_golongan}}', false, '{{ttd_jabatan}},')),
        ],

        // 8. ND_BIAYA — Nota Dinas Pengajuan Biaya (2 Halaman)
        [
            'kode_dokumen' => 'ND_BIAYA',
            'kategori' => 'nota_dinas',
            'jenis_nama' => 'Nota Dinas',
            'jenis_kode' => 'ND',
            'nama_dokumen' => 'Nota Dinas Pengajuan Biaya (2 Hal.)',
            'urutan' => 8.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('ndb_j1', 'NOTA DINAS', 'center', true, 1.5, 4.0, 0.0),
                $p('ndb_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 8.0),
                $tbl('ndb_meta1', [18.0, 3.0, 79.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Yth.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('Kepala Kantor Pencarian dan Pertolongan Kendari', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Dari', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Hal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{perihal}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Tanggal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{tanggal_surat}}', 'left', false, 1.5)])]],
                ], 'none', 2.0, 8.0),
                $p('ndb_p1', 'Dengan hormat, bersama ini kami mengajukan {{perihal}}, sebagaimana terlampir.', 'justify', false, 1.5, 0.0, 4.0, 0.5, 1.5),
                $p('ndb_pen1', 'Demikian permohonan disampaikan untuk mendapat persetujuan, terima kasih.', 'justify', false, 1.5, 0.0, 10.0, 0.5, 1.5),
            ], $ttdRight('ndb_ttd1', 9.75, 1.5, '{{ttd_pangkat_golongan}}', false, '{{ttd_jabatan}}', '', 'Mengajukan,'), [
                $p('ndb_disp', 'Disposisi :', 'left', true, 1.5, 14.0, 4.0, 0.5),
                $p('ndb_disp_line', 'Yth.', 'left', false, 1.5, 0.0, 24.0, 0.5),
                ['id' => 'ndb_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                $tbl('ndb_meta2', [18.0, 3.0, 79.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Yth.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Dari', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Hal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{perihal}}', 'left', false, 1.5)])]],
                ], 'none', 2.0, 8.0),
                $p('ndb_p2', 'Dengan hormat, bersama ini kami mengajukan {{perihal}}, sebagai berikut :', 'justify', false, 1.5, 0.0, 6.0, 0.5, 1.5),
                $tbl('ndb_items', [7.0, 36.0, 11.0, 23.0, 23.0], [
                    ['is_header' => true, 'cells' => [
                        $cell([$cp('NO', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('URAIAN', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('JUMLAH', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('HARGA SATUAN', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('TOTAL HARGA', 'center', true, 1.15)], 1, 1, 'center'),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('1', 'center', false, 1.15)]),
                        $cell([$cp('Contoh Item Pengajuan Biaya', 'left', false, 1.15)]),
                        $cell([$cp('1', 'center', false, 1.15)]),
                        $cell([$cp('Rp 0', 'right', false, 1.15)]),
                        $cell([$cp('Rp 0', 'right', false, 1.15)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Total :', 'right', true, 1.15)], 4, 1),
                        $skipH(),
                        $skipH(),
                        $skipH(),
                        $cell([$cp('Rp 0', 'right', true, 1.15)]),
                    ]],
                ], 'all', 4.0, 6.0),
                $p('ndb_terb_lbl', 'Terbilang :', 'left', false, 1.5, 4.0, 0.0, 0.5),
                $p('ndb_terb_val', '(Nol Rupiah)', 'left', false, 1.5, 0.0, 8.0, 1.5),
                $p('ndb_pen2', 'Demikian permohonan disampaikan untuk mendapat persetujuan, terima kasih.', 'justify', false, 1.5, 0.0, 10.0, 0.5, 1.5),
                $p('ndb_t2_tgl', '{{tempat_surat}}, {{tanggal_surat}}', 'left', false, 1.5, 4.0, 0.0, 9.75),
                $p('ndb_t2_role', 'Yang Mengajukan,', 'left', false, 1.5, 0.0, 0.0, 9.75),
                $p('ndb_t2_spc', '', 'left', false, 1.5, 24.0, 24.0, 9.75),
                $p('ndb_t2_nama', '{{pegawai_nama}}', 'left', false, 1.5, 0.0, 0.0, 9.75),
                $p('ndb_t2_pkt', '{{pegawai_pangkat_golongan}}', 'left', false, 1.5, 0.0, 0.0, 9.75),
            ]),
        ],

        // 9. SPENG — Surat Pengantar
        [
            'kode_dokumen' => 'SPENG',
            'kategori' => 'surat_pengantar',
            'jenis_nama' => 'Surat Pengantar',
            'jenis_kode' => 'SP',
            'nama_dokumen' => 'Surat Pengantar',
            'urutan' => 9.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('spg_tgl', '{{tempat_surat}}, {{tanggal_surat}}', 'right', false, 1.5, 4.0, 6.0),
                $p('spg_yth', 'Yth. {{kepada_yth}}', 'left', false, 1.5, 0.0, 0.0),
                $p('spg_di', 'Di', 'left', false, 1.5, 0.0, 0.0),
                $p('spg_kota', '{{alamat_tujuan}}', 'left', false, 1.5, 0.0, 10.0),
                $p('spg_j1', 'SURAT PENGANTAR', 'center', false, 1.5, 4.0, 0.0),
                $p('spg_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 8.0),
                $tbl('spg_tbl', [8.0, 44.0, 24.0, 24.0], [
                    ['is_header' => true, 'cells' => [
                        $cell([$cp('No.', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('Naskah Dinas yang Dikirimkan', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('Banyaknya', 'center', true, 1.15)], 1, 1, 'center'),
                        $cell([$cp('Keterangan', 'center', true, 1.15)], 1, 1, 'center'),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('1.', 'center', false, 1.15)]),
                        $cell([$cp('{{perihal}}', 'left', false, 1.15)]),
                        $cell([$cp('1 (Satu) Berkas', 'center', false, 1.15)]),
                        $cell([$cp('Dikirim dengan hormat.', 'left', false, 1.15)]),
                    ]],
                ], 'all', 4.0, 14.0),
            ], $ttdRight('spg_ttd', 8.0, 1.5, 'NIP. {{ttd_nip}}', false, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 10. PENG — Pengumuman
        [
            'kode_dokumen' => 'PENG',
            'kategori' => 'pengumuman',
            'jenis_nama' => 'Pengumuman',
            'jenis_kode' => 'PENG',
            'nama_dokumen' => 'Pengumuman',
            'urutan' => 10.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('png_j1', 'PENGUMUMAN', 'center', true, 1.5, 4.0, 0.0),
                $p('png_j2', '{{perihal}}', 'center', true, 1.5, 0.0, 10.0),
                $p('png_p1', '{{untuk_tugas}}', 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.27),
                $tbl('png_detail', [24.0, 3.0, 73.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Hari/Tanggal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{waktu_pelaksanaan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Waktu', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('09.00 WITA s.d. Selesai', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pakaian', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('PDH', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Tempat', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{lokasi_kegiatan}}', 'left', false, 1.5)])]],
                ], 'none', 2.0, 6.0),
                $p('png_pen', '{{penutup}}', 'justify', false, 1.5, 4.0, 12.0, 0.0, 1.27),
            ], $ttdRight('png_ttd', 8.0, 1.5, '{{ttd_pangkat_golongan}}', true, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 11. PNY — Surat Pernyataan
        [
            'kode_dokumen' => 'PNY',
            'kategori' => 'surat_pernyataan',
            'jenis_nama' => 'Surat Pernyataan',
            'jenis_kode' => 'PNY',
            'nama_dokumen' => 'Surat Pernyataan',
            'urutan' => 11.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('pny_j1', 'SURAT PERNYATAAN', 'center', false, 1.5, 4.0, 0.0),
                $p('pny_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $p('pny_h1', 'Yang bertanda tangan di bawah ini :', 'left', false, 1.5, 0.0, 2.0),
                $tbl('pny_pj', [24.0, 3.0, 73.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama, NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nama}} / {{ttd_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 8.0),
                $p('pny_h2', 'Dengan ini menyatakan dengan sesungguhnya, bahwa :', 'left', false, 1.5, 0.0, 2.0),
                $tbl('pny_pg', [24.0, 3.0, 73.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama, NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nama}} / {{pegawai_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 8.0),
                $p('pny_isi', '{{untuk_tugas}}', 'justify', false, 1.5, 0.0, 6.0),
                $p('pny_pen', '{{penutup}}', 'justify', false, 1.5, 0.0, 12.0, 0.0, 1.0),
            ], $ttdRight('pny_ttd', 7.75, 1.5, '{{ttd_pangkat_golongan}}', true, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],

        // 12. BAA — Berita Acara (+ Opsional Dokumentasi)
        [
            'kode_dokumen' => 'BAA',
            'kategori' => 'berita_acara',
            'jenis_nama' => 'Berita Acara',
            'jenis_kode' => 'BAA',
            'nama_dokumen' => 'Berita Acara (BAA + Opsional Dokumentasi)',
            'urutan' => 12.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(25.0, 20.0, 22.5, 30.0),
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('baa_j1', 'BERITA ACARA', 'center', false, 1.5, 4.0, 0.0),
                $p('baa_j2', '{{perihal}}', 'center', false, 1.5, 0.0, 0.0),
                $p('baa_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $p('baa_open', 'Pada hari ini {{kalimat_tanggal}} bertempat di {{lokasi_kegiatan}}, kami yang bertanda tangan di bawah ini,', 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.0),
                $tbl('baa_pihak1', [22.0, 3.0, 75.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nama}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 2.0),
                $p('baa_sel1', 'Selaku Pihak Pertama.', 'left', false, 1.5, 0.0, 8.0),
                $p('baa_isi', '{{untuk_tugas}}', 'justify', false, 1.5, 4.0, 12.0, 0.0, 1.0),
                $tbl('baa_ttd2', [50.0, 50.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([
                            $cp('Pihak Pertama,', 'left', false, 1.5, 24.0),
                            $cp('', 'left', false, 1.5, 16.0),
                            $cp('{{ttd_nama}}', 'left', false, 1.5, 0.0),
                            $cp('NIP. {{ttd_nip}}', 'left', false, 1.5, 0.0),
                        ]),
                        $cell([
                            $cp('Saksi I,', 'left', false, 1.5, 24.0),
                            $cp('', 'left', false, 1.5, 16.0),
                            $cp('{{pegawai_nama}}', 'left', false, 1.5, 0.0),
                            $cp('NIP. {{pegawai_nip}}', 'left', false, 1.5, 0.0),
                        ]),
                    ]],
                ], 'none', 6.0, 6.0),
            ],
        ],

        // 13. SKET — Surat Keterangan
        [
            'kode_dokumen' => 'SKET',
            'kategori' => 'surat_keterangan',
            'jenis_nama' => 'Surat Keterangan',
            'jenis_kode' => 'SKET',
            'nama_dokumen' => 'Surat Keterangan',
            'urutan' => 13.0,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('sket_j1', 'SURAT KETERANGAN', 'center', false, 1.5, 4.0, 0.0),
                $p('sket_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0),
                $p('sket_h1', 'Yang bertanda tangan di bawah ini :', 'left', false, 1.5, 0.0, 2.0),
                $tbl('sket_pj', [24.0, 3.0, 73.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama, NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nama}} / {{ttd_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 8.0),
                $p('sket_h2', 'Dengan ini menerangkan bahwa :', 'left', false, 1.5, 0.0, 2.0),
                $tbl('sket_pg', [24.0, 3.0, 73.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama, NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nama}} / {{pegawai_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 8.0),
                $p('sket_isi', '{{untuk_tugas}}', 'justify', false, 1.5, 0.0, 6.0),
                $p('sket_pen', '{{penutup}}', 'justify', false, 1.5, 0.0, 12.0, 0.0, 1.0),
            ], $ttdRight('sket_ttd', 8.0, 1.5, 'NIP. {{ttd_nip}}', true, 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari,')),
        ],
    ];
}
