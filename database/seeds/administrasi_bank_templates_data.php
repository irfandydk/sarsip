<?php
declare(strict_types=1);

/**
 * Bank Format Surat Siap Pakai (30 official ready-to-use KPP Kendari templates)
 * + Unified form/hybrid metadata for ALL 43 administrasi templates (13 base + 30 bank).
 *
 * Family A (Bookman Old Style 12pt, F4 215x330mm, line_height 1.5, exact_spacing):
 *   All SK_* and SPRIN_* templates
 * Family B (Arial 12pt, A4 210x297mm, line_height 1.5, exact_spacing):
 *   All SD_*, PNY_*, ND_*, BAA_*, PENG_*, SKET_*, SPENG_* templates
 *
 * Every form-bound block carries a canonical `bind` tag preserved by TemplateBlockNormalizer:
 *   header_meta | nomor_line | perihal_line | tujuan_block | pegawai_inline | pegawai_table | lampiran_header | ttd_block
 */

/**
 * Metadata map keyed by kode_dokumen covering all 13 base templates + 30 ready-to-use bank templates.
 *
 * @return array<string, array<string, mixed>>
 */
function administrasi_bank_template_meta(): array
{
    $mk = static function (array $overrides): array {
        return array_merge([
            'default_perihal' => '',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '-',
            'default_kepada_yth' => '',
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'pangkat',
            'ttd_role_prefix' => '',
            'show_sifat' => false,
            'show_lampiran' => false,
            'show_tujuan' => false,
            'show_jadwal' => false,
            'show_pegawai' => true,
            'show_pegawai_honor' => false,
            'show_pegawai_grup' => false,
            'show_baa_foto' => false,
            'is_ready_preset' => true,
        ], $overrides);
    };

    return [
        // ---- 13 Existing Base Templates ----
        'SPRIN' => $mk(['is_ready_preset' => false, 'show_jadwal' => true, 'show_pegawai' => true, 'default_ttd_sub_mode' => 'pangkat']),
        'SPRIN_LAMP' => $mk(['is_ready_preset' => false, 'show_jadwal' => true, 'show_pegawai' => true, 'show_pegawai_grup' => true, 'default_ttd_sub_mode' => 'pangkat']),
        'SPPH' => $mk(['is_ready_preset' => false, 'show_jadwal' => true, 'show_pegawai' => true, 'default_ttd_sub_mode' => 'pangkat']),
        'SK' => $mk(['is_ready_preset' => false, 'show_pegawai' => true, 'show_pegawai_honor' => true, 'default_ttd_sub_mode' => 'nip', 'ttd_role_prefix' => 'Kuasa Pengguna Anggaran']),
        'SD_TUNGGAL' => $mk(['is_ready_preset' => false, 'show_sifat' => true, 'show_lampiran' => true, 'show_tujuan' => true, 'show_pegawai' => true, 'default_ttd_sub_mode' => 'pangkat']),
        'SD_LAMP' => $mk(['is_ready_preset' => false, 'show_sifat' => true, 'show_lampiran' => true, 'show_tujuan' => true, 'show_pegawai' => true, 'default_lampiran' => '1 (satu) lembar', 'default_ttd_sub_mode' => 'pangkat']),
        'ND' => $mk(['is_ready_preset' => false, 'show_tujuan' => true, 'show_pegawai' => true, 'default_kepada_yth' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari', 'default_ttd_sub_mode' => 'pangkat']),
        'ND_BIAYA' => $mk(['is_ready_preset' => false, 'show_tujuan' => true, 'show_pegawai' => true, 'default_kepada_yth' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari', 'default_ttd_sub_mode' => 'pangkat']),
        'SPENG' => $mk(['is_ready_preset' => false, 'show_lampiran' => true, 'show_tujuan' => true, 'show_pegawai' => false, 'default_lampiran' => '1 (satu) berkas', 'default_ttd_sub_mode' => 'nip']),
        'PENG' => $mk(['is_ready_preset' => false, 'show_jadwal' => true, 'show_pegawai' => false, 'default_ttd_sub_mode' => 'pangkat']),
        'PNY' => $mk(['is_ready_preset' => false, 'show_pegawai' => true, 'default_ttd_sub_mode' => 'nip']),
        'BAA' => $mk(['is_ready_preset' => false, 'show_jadwal' => true, 'show_pegawai' => true, 'show_baa_foto' => true, 'default_ttd_sub_mode' => 'nip']),
        'SKET' => $mk(['is_ready_preset' => false, 'show_pegawai' => true, 'default_ttd_sub_mode' => 'nip']),

        // ---- 7 New SK Templates ----
        'SK_PENGELOLA' => $mk([
            'default_perihal' => 'Pengangkatan Pengelola Anggaran Tahun Anggaran {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => true,
            'show_pegawai_honor' => true,
        ]),
        'SK_STAF_ANGG' => $mk([
            'default_perihal' => 'Pengangkatan Staf Pengelola Anggaran Tahun Anggaran {{tahun_anggaran}} Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => true,
            'show_pegawai_honor' => true,
        ]),
        'SK_USER_SAKTI' => $mk([
            'default_perihal' => 'Penetapan User Pejabat, Operator, dan Administrator Pengguna Aplikasi SAKTI Tahun Anggaran {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => true,
        ]),
        'SK_TIM_SAI' => $mk([
            'default_perihal' => 'Pengangkatan Tim Pengelola Sistem Akuntansi Instansi (SAI) Tahun Anggaran {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => true,
            'show_pegawai_honor' => true,
        ]),
        'SK_BMN' => $mk([
            'default_perihal' => 'Penetapan Petugas Penyimpan Barang Milik Negara (BMN) Tahun Anggaran {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => true,
        ]),
        'SK_TUNJ_RISIKO' => $mk([
            'default_perihal' => 'Pemberian Tunjangan Risiko Bahaya Keselamatan Kerja Tahun Anggaran {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'show_pegawai' => true,
            'show_pegawai_honor' => true,
        ]),
        'SK_TIM_KONTRAK' => $mk([
            'default_perihal' => 'Pembentukan Tim Pengelola Kontrak Tahun Anggaran {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => true,
            'show_pegawai_honor' => true,
        ]),

        // ---- 6 New SPRIN Templates ----
        'SPRIN_OPSSAR' => $mk([
            'default_perihal' => 'Pelaksanaan Operasi SAR',
            'default_ttd_sub_mode' => 'pangkat',
            'show_jadwal' => true,
            'show_pegawai' => true,
            'show_pegawai_grup' => true,
        ]),
        'SPRIN_SIAGA' => $mk([
            'default_perihal' => 'Pelaksanaan Siaga SAR Khusus',
            'default_ttd_sub_mode' => 'pangkat',
            'show_jadwal' => true,
            'show_pegawai' => true,
            'show_pegawai_grup' => true,
        ]),
        'SPRIN_APEL' => $mk([
            'default_perihal' => 'Melaksanakan Apel Gabungan',
            'default_ttd_sub_mode' => 'pangkat',
            'show_jadwal' => true,
            'show_pegawai' => true,
        ]),
        'SPRIN_NARSUM' => $mk([
            'default_perihal' => 'Penugasan Narasumber / Instruktur Pertolongan Kegawatdaruratan',
            'default_ttd_sub_mode' => 'nip',
            'show_jadwal' => true,
            'show_pegawai' => true,
        ]),
        'SPRIN_DIKLAT' => $mk([
            'default_perihal' => 'Mengikuti Pelatihan / Pendidikan dan Pelatihan Kedinasan',
            'default_ttd_sub_mode' => 'nip',
            'show_jadwal' => true,
            'show_pegawai' => true,
        ]),
        'SPRIN_DIKLAT_L' => $mk([
            'default_perihal' => 'Mengikuti Pelatihan / Bimbingan Teknis / Sosialisasi (Kolektif)',
            'default_ttd_sub_mode' => 'nip',
            'show_jadwal' => true,
            'show_pegawai' => true,
        ]),

        // ---- 9 New Surat Keluar / Dinas Templates ----
        'SD_SK_PERBEND' => $mk([
            'default_perihal' => 'Penyampaian SK Pejabat Perbendaharaan TA {{tahun_anggaran}}',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '1 (satu) berkas',
            'default_kepada_yth' => "Kepala KPPN Kendari\nJl. Mayjen Sutoyo No. 5",
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => true,
        ]),
        'SD_UP_KKP' => $mk([
            'default_perihal' => 'Permohonan Persetujuan UP Kartu Kredit Pemerintah',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '1 (satu) berkas',
            'default_kepada_yth' => "Kepala KPPN Kendari\nJl. Mayjen Sutoyo No. 5",
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => false,
        ]),
        'SD_OTP_SAKTI' => $mk([
            'default_perihal' => 'Pengaktifan Pengguna dan One Time Password (OTP) SAKTI',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '-',
            'default_kepada_yth' => "Pengelola Administrasi SAKTI\nKPPN Kendari",
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => true,
        ]),
        'SD_NONAKTIF_GAJI' => $mk([
            'default_perihal' => 'Penonaktifan Role Pengguna Aplikasi Gaji Web/Gaji Kita',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '1 (satu) berkas',
            'default_kepada_yth' => "Kepala KPPN Kendari\nJl. Mayjen Sutoyo No. 5",
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'nip',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => true,
        ]),
        'SD_BLOKIR_KKP' => $mk([
            'default_perihal' => 'Permohonan Pembukaan Blokir Kartu Kredit Pemerintah Satker Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '-',
            'default_kepada_yth' => "Customer Care Group\nPT Bank Mandiri (Persero), Tbk",
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => true,
        ]),
        'SD_USUL_PJJ' => $mk([
            'default_perihal' => 'Usulan Mengikuti Pelatihan Jarak Jauh PPK, PPSPM dan Bendahara Pengeluaran',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '-',
            'default_kepada_yth' => 'Kepala Pusdiklat Anggaran dan Perbendaharaan',
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'pangkat',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => true,
        ]),
        'SD_TELAT_SPM' => $mk([
            'default_perihal' => 'Penjelasan Mengenai Keterlambatan Penyampaian SPM Penghasilan PPNPN Induk (217) Satker (614816) Kantor Pencarian dan Pertolongan Kendari',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '1 (satu) bundel',
            'default_kepada_yth' => "Kepala Kantor Pelayanan Perbendaharaan Negara Kendari\nJl. Mayjen Sutoyo No. 5",
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => false,
        ]),
        'SD_REVISI_DIPA' => $mk([
            'default_perihal' => 'Usulan Revisi Anggaran',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '1 (satu) berkas',
            'default_kepada_yth' => "Kepala Kanwil Ditjen Perbendaharaan\nSulawesi Tenggara",
            'default_alamat_tujuan' => 'Kendari',
            'default_ttd_sub_mode' => 'pangkat',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => false,
        ]),
        'SD_ASURANSI_BMN' => $mk([
            'default_perihal' => 'Pengasuransian BMN TA {{tahun_anggaran}}',
            'default_sifat' => 'Biasa',
            'default_lampiran' => '-',
            'default_kepada_yth' => 'Kepala Biro Umum / Kepala Kantor Pelayanan Kekayaan Negara dan Lelang',
            'default_alamat_tujuan' => 'Tempat',
            'default_ttd_sub_mode' => 'pangkat',
            'show_sifat' => true,
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => false,
        ]),

        // ---- 3 New Surat Pernyataan Templates ----
        'PNY_REKON_LK' => $mk([
            'default_perihal' => 'Surat Pernyataan Penyelesaian Rekonsiliasi Laporan Keuangan (SAKTI dan MONSAKTI)',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => false,
        ]),
        'PNY_NONTUNAI' => $mk([
            'default_perihal' => 'Surat Pernyataan Pelaksanaan Transaksi Non Tunai (CMS, KKP/KKPD, dan Digipay)',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => false,
        ]),
        'PNY_UP_KPA' => $mk([
            'default_perihal' => 'Surat Pernyataan Besaran Uang Persediaan (UP) KPA TA {{tahun_anggaran}}',
            'default_ttd_sub_mode' => 'nip',
            'ttd_role_prefix' => 'Kuasa Pengguna Anggaran',
            'show_pegawai' => false,
        ]),

        // ---- 5 New Operational Templates ----
        'ND_USUL_GIAT' => $mk([
            'default_perihal' => 'Usulan Pelaksanaan Kegiatan Kedinasan',
            'default_kepada_yth' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'default_ttd_sub_mode' => 'pangkat',
            'show_tujuan' => true,
            'show_jadwal' => true,
            'show_pegawai' => true,
        ]),
        'BAA_SERAH_TERIMA' => $mk([
            'default_perihal' => 'Serah Terima / Pemeriksaan Barang dan Kegiatan',
            'default_ttd_sub_mode' => 'nip',
            'show_jadwal' => true,
            'show_pegawai' => true,
            'show_baa_foto' => true,
        ]),
        'PENG_APEL' => $mk([
            'default_perihal' => 'Pelaksanaan Apel Gabungan / Kegiatan Dinas',
            'default_ttd_sub_mode' => 'pangkat',
            'show_jadwal' => true,
            'show_pegawai' => false,
        ]),
        'SKET_AKTIF' => $mk([
            'default_perihal' => 'Keterangan Aktif Melaksanakan Tugas',
            'default_ttd_sub_mode' => 'nip',
            'show_pegawai' => true,
        ]),
        'SPENG_LAPORAN' => $mk([
            'default_perihal' => 'Penyampaian Laporan / Berkas Kedinasan',
            'default_lampiran' => '1 (satu) berkas',
            'default_kepada_yth' => 'Sekretaris Utama Badan Nasional Pencarian dan Pertolongan',
            'default_alamat_tujuan' => 'Jakarta',
            'default_ttd_sub_mode' => 'nip',
            'show_lampiran' => true,
            'show_tujuan' => true,
            'show_pegawai' => false,
        ]),
    ];
}

/**
 * Return all 30 new ready-to-use Bank Format Surat templates in canonical v2 block format.
 *
 * @return list<array<string, mixed>>
 */
function administrasi_bank_templates_data(): array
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
        bool $italic = false,
        ?string $bind = null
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
        if ($bind !== null) {
            $blk['bind'] = $bind;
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
        string $marker = '',
        bool $italic = false,
        bool $underline = false
    ): array {
        $para = [
            'align' => $align,
            'space_before_pt' => 0.0,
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

    $tbl = static function (string $id, array $colWidths, array $rows, string $bordered = 'none', float $sb = 4.0, float $sa = 6.0, ?string $bind = null): array {
        $t = [
            'id' => $id,
            'type' => 'rich_table',
            'bordered' => $bordered,
            'col_widths_pct' => $colWidths,
            'space_before_pt' => $sb,
            'space_after_pt' => $sa,
            'rows' => $rows,
        ];
        if ($bind !== null) {
            $t['bind'] = $bind;
        }
        return $t;
    };

    $rep = static fn (string $id, array $columns, float $sb = 6.0, float $sa = 10.0): array => [
        'id' => $id,
        'type' => 'repeater_table',
        'source' => 'pegawai_list',
        'bordered' => 'all',
        'show_header' => true,
        'space_before_pt' => $sb,
        'space_after_pt' => $sa,
        'bind' => 'pegawai_table',
        'columns' => $columns,
    ];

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

    $ttdRight = static function (string $prefix, float $indCm, float $lh, bool $withDate = true, string $rolePrefix = '', bool $subAsNip = false): array {
        $mkTtdP = static function (string $id, string $txt, float $sb = 0.0, float $sa = 0.0) use ($indCm, $lh, $withDate, $rolePrefix): array {
            return [
                'id' => $id,
                'type' => 'rich_paragraph',
                'bind' => 'ttd_block',
                'ttd_role_prefix' => $rolePrefix,
                'ttd_with_date' => $withDate,
                'ttd_indent_cm' => $indCm,
                'align' => 'left',
                'indent_left_cm' => $indCm,
                'space_before_pt' => $sb,
                'space_after_pt' => $sa,
                'line_height' => $lh,
                'runs' => $txt !== '' ? [['text' => $txt, 'bold' => false, 'italic' => false, 'underline' => false]] : [],
            ];
        };

        $out = [];
        if ($withDate) {
            $out[] = $mkTtdP($prefix . '_tgl', '{{tempat_surat}}, {{tanggal_surat}}', 10.0, 0.0);
        }
        $out[] = $mkTtdP($prefix . '_an', '{{ttd_atas_nama}}', $withDate ? 0.0 : 10.0, 0.0);
        if ($rolePrefix !== '') {
            $out[] = $mkTtdP($prefix . '_role', $rolePrefix, 0.0, 0.0);
        }
        $out[] = $mkTtdP($prefix . '_jab1', '{{ttd_jabatan_line1}}', 0.0, 0.0);
        $out[] = $mkTtdP($prefix . '_jab2', '{{ttd_jabatan_line2}}', 0.0, 0.0);
        $out[] = $mkTtdP($prefix . '_spc', '${ttd_pengirim}', 24.0, 24.0);
        $out[] = $mkTtdP($prefix . '_nama', '{{ttd_nama}}', 0.0, 0.0);
        $out[] = $mkTtdP($prefix . '_sub', $subAsNip ? 'NIP. {{ttd_nip}}' : '{{ttd_sub}}', 0.0, 0.0);
        return $out;
    };

    $sdHeader = static fn (string $prefix): array => [
        $tbl($prefix . '_hdr', [16.0, 3.0, 46.0, 35.0], [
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
                $cell([$cp('{{perihal}}', 'left', false, 1.5, 6.0)], 2, 1),
                $skipH(),
            ]],
        ], 'none', 4.0, 8.0, 'header_meta'),
        $tbl($prefix . '_tuj', [8.0, 92.0], [
            ['is_header' => false, 'cells' => [
                $cell([$cp('Yth.', 'left', false, 1.5)]),
                $cell([$cp('{{kepada_yth}}', 'left', false, 1.5)]),
            ]],
            ['is_header' => false, 'cells' => [
                $cell([$cp('di', 'left', false, 1.5)], 2, 1),
                $skipH(),
            ]],
            ['is_header' => false, 'cells' => [
                $cell([$cp('{{alamat_tujuan}}', 'left', false, 1.5, 6.0)], 2, 1),
                $skipH(),
            ]],
        ], 'none', 2.0, 8.0, 'tujuan_block'),
    ];

    $lampHdr = static function (string $id, array $titleLines, float $spacerPct = 44.0) use ($cp, $cell, $skipH, $tbl): array {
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
        return $tbl($id, [$spacerPct, 12.0, 3.0, $valPct], $rows, 'none', 0.0, 10.0, 'lampiran_header');
    };

    $kpaIdentitasTable = static fn (string $id, bool $withEselon = true): array => $tbl($id, [34.0, 3.0, 63.0], array_values(array_filter([
        ['is_header' => false, 'cells' => [
            $cell([$cp('Nama', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('{{ttd_nama}}', 'left', false, 1.5)]),
        ]],
        ['is_header' => false, 'cells' => [
            $cell([$cp('Jabatan', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('Kuasa Pengguna Anggaran', 'left', false, 1.5)]),
        ]],
        ['is_header' => false, 'cells' => [
            $cell([$cp('Satuan Kerja', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('{{nama_satker}} ({{kode_satker}})', 'left', false, 1.5)]),
        ]],
        $withEselon ? ['is_header' => false, 'cells' => [
            $cell([$cp('Kementerian Negara/ Lembaga', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('Badan Nasional Pencarian dan Pertolongan (BASARNAS) (107)', 'left', false, 1.5)]),
        ]] : null,
        $withEselon ? ['is_header' => false, 'cells' => [
            $cell([$cp('Eselon I', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('Badan Nasional Pencarian dan Pertolongan (01)', 'left', false, 1.5)]),
        ]] : null,
        !$withEselon ? ['is_header' => false, 'cells' => [
            $cell([$cp('Unit Organisasi', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('Badan Nasional Pencarian dan Pertolongan (BASARNAS)', 'left', false, 1.5)]),
        ]] : null,
        !$withEselon ? ['is_header' => false, 'cells' => [
            $cell([$cp('Kementerian Negara/ Lembaga', 'left', false, 1.5)]),
            $cell([$cp(':', 'center', false, 1.5)]),
            $cell([$cp('Badan Nasional Pencarian dan Pertolongan (BASARNAS)', 'left', false, 1.5)]),
        ]] : null,
    ])), 'none', 2.0, 8.0, 'ttd_block');

    $skTemplate = static function (
        string $kode,
        string $nama,
        float $urutan,
        array $menimbang,
        array $mengingat,
        array $memperhatikan,
        array $diktumRows,
        string $lampTitle,
        array $lampColumns,
        string $rolePrefix = 'Kuasa Pengguna Anggaran',
        string $tembusan = "Kepala Badan Nasional Pencarian dan Pertolongan;\nYang bersangkutan."
    ) use ($p, $cp, $cell, $skipH, $tbl, $rep, $lampHdr, $ttdRight, $styleF4Bookman): array {
        $pref = strtolower($kode);
        $menParas = [];
        foreach ($menimbang as $i => $tx) {
            $menParas[] = $cp($tx, 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, chr(97 + $i) . '.');
        }
        $mngParas = [];
        foreach ($mengingat as $i => $tx) {
            $mngParas[] = $cp($tx, 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, ($i + 1) . '.');
        }
        $mphParas = [];
        foreach ($memperhatikan as $i => $tx) {
            $mphParas[] = $cp($tx, 'justify', false, 1.5, 2.0, count($memperhatikan) > 1 ? 0.75 : 0.0, 0.0, count($memperhatikan) > 1 ? 0.75 : 0.0, count($memperhatikan) > 1 ? ($i + 1) . '.' : '');
        }
        $bodyRows = [
            ['is_header' => false, 'cells' => [$cell([$cp('Menimbang', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell($menParas)]],
            ['is_header' => false, 'cells' => [$cell([$cp('Mengingat', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell($mngParas)]],
            ['is_header' => false, 'cells' => [$cell([$cp('Memperhatikan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell($mphParas)]],
            ['is_header' => false, 'cells' => [$cell([$cp('MEMUTUSKAN:', 'center', true, 1.5, 4.0)], 3, 1), $skipH(), $skipH()]],
        ];
        foreach ($diktumRows as [$lbl, $isi]) {
            $bodyRows[] = ['is_header' => false, 'cells' => [
                $cell([$cp($lbl, 'left', $lbl !== 'Menetapkan', 1.5)]),
                $cell([$cp(':', 'center', false, 1.5)]),
                $cell([$cp($isi, 'justify', $lbl === 'Menetapkan', 1.5, 3.0)]),
            ]];
        }
        $tembLines = array_values(array_filter(array_map('trim', explode("\n", $tembusan))));
        $tembBlocks = [];
        if ($tembLines !== []) {
            $tembBlocks[] = [
                'id' => $pref . '_tembusan',
                'type' => 'tembusan',
                'items' => $tembLines,
            ];
        }

        return [
            'kode_dokumen' => $kode,
            'kategori' => 'surat_keputusan',
            'jenis_nama' => 'Surat Keputusan',
            'jenis_kode' => 'SK',
            'nama_dokumen' => $nama,
            'urutan' => $urutan,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(15.0, 18.5, 15.0, 25.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p($pref . '_j1', 'KEPUTUSAN KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI', 'center', true, 1.5, 6.0, 0.0),
                    $p($pref . '_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 4.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $p($pref . '_ttg', 'TENTANG', 'center', false, 1.5, 2.0, 2.0),
                    $p($pref . '_prh', '{{perihal_upper}}', 'center', true, 1.5, 0.0, 4.0, 0.0, 0.0, 0.0, '', false, false, 'perihal_line'),
                    $p($pref . '_jab_top', $rolePrefix !== '' ? mb_strtoupper($rolePrefix, 'UTF-8') . ',' : 'KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI,', 'center', false, 1.5, 4.0, 6.0),
                    $tbl($pref . '_kons', [23.0, 3.0, 74.0], $bodyRows, 'none', 2.0, 6.0),
                ],
                $ttdRight($pref . '_ttd1', 7.25, 1.5, true, $rolePrefix, true),
                $tembBlocks,
                [
                    ['id' => $pref . '_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                    $lampHdr($pref . '_lh', ['Lampiran Keputusan', 'Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari'], 44.0),
                    $p($pref . '_lt1', $lampTitle, 'center', true, 1.5, 0.0, 0.0),
                    $p($pref . '_lt2', 'TAHUN ANGGARAN {{tahun_anggaran}}', 'center', true, 1.5, 0.0, 8.0),
                    $rep($pref . '_tbl', $lampColumns, 4.0, 8.0),
                ],
                $ttdRight($pref . '_ttd2', 7.25, 1.5, false, $rolePrefix, true)
            ),
        ];
    };

    $sprinLampTemplate = static function (
        string $kode,
        string $nama,
        float $urutan,
        array $menimbang,
        array $dasar,
        array $untuk,
        string $lampTitle = 'Daftar Nama Pegawai',
        bool $subAsNip = false
    ) use ($p, $cp, $cell, $skipH, $tbl, $rep, $lampHdr, $ttdRight, $styleF4Bookman): array {
        $pref = strtolower($kode);
        $menParas = [];
        foreach ($menimbang as $i => $tx) {
            $menParas[] = $cp($tx, 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, chr(97 + $i) . '.');
        }
        $dasParas = [];
        foreach ($dasar as $i => $tx) {
            $dasParas[] = $cp($tx, 'justify', false, 1.5, 2.0, count($dasar) > 1 ? 0.75 : 0.0, 0.0, count($dasar) > 1 ? 0.75 : 0.0, count($dasar) > 1 ? ($i + 1) . '.' : '');
        }
        $untParas = [];
        foreach ($untuk as $i => $tx) {
            $untParas[] = $cp($tx, 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, ($i + 1) . '.');
        }
        return [
            'kode_dokumen' => $kode,
            'kategori' => 'surat_perintah',
            'jenis_nama' => 'Surat Perintah',
            'jenis_kode' => 'SPRIN',
            'nama_dokumen' => $nama,
            'urutan' => $urutan,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(17.5, 25.0, 17.5, 25.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p($pref . '_j1', 'SURAT PERINTAH KEPALA KANTOR PENCARIAN DAN PERTOLONGAN', 'center', false, 1.5, 6.0, 0.0),
                    $p($pref . '_j2', 'KELAS A KENDARI', 'center', false, 1.5, 0.0, 6.0),
                    $p($pref . '_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $tbl($pref . '_body', [21.0, 3.0, 76.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Menimbang', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell($menParas)]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Dasar', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell($dasParas)]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Memberi Perintah', 'center', false, 1.5, 6.0)], 3, 1), $skipH(), $skipH()]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Kepada', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('Daftar nama pegawai terlampir;', 'justify', false, 1.5, 6.0)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Untuk', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell($untParas)]],
                    ], 'none', 4.0, 8.0),
                ],
                $ttdRight($pref . '_ttd1', 7.25, 1.5, true, '', $subAsNip),
                [
                    ['id' => $pref . '_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                    $lampHdr($pref . '_lh', ['Lampiran Surat Perintah'], 44.0),
                    $p($pref . '_lt1', $lampTitle, 'center', false, 1.5, 0.0, 6.0),
                    $rep($pref . '_tbl', [
                        ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
                        ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 27.0],
                        ['key' => 'pangkat_golongan', 'header' => 'Pangkat/ Gol.', 'align' => 'left', 'width_pct' => 25.0],
                        ['key' => 'jabatan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 26.0],
                        ['key' => 'keterangan', 'header' => 'Ket.', 'align' => 'center', 'width_pct' => 15.0],
                    ], 4.0, 8.0),
                ],
                $ttdRight($pref . '_ttd2', 7.25, 1.5, false, '', $subAsNip)
            ),
        ];
    };

    $skColsDefault = [
        ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
        ['key' => 'nama_nip', 'header' => 'NAMA / NIP', 'align' => 'left', 'width_pct' => 38.0],
        ['key' => 'keterangan', 'header' => 'JABATAN DALAM TIM', 'align' => 'left', 'width_pct' => 33.0],
        ['key' => 'honorarium', 'header' => 'HONORARIUM PER BULAN', 'align' => 'right', 'width_pct' => 22.0],
    ];

    $unit = 'Kantor Pencarian dan Pertolongan Kelas A Kendari';

    return [
        // ==================== 7 NEW SK TEMPLATES ====================
        $skTemplate(
            'SK_PENGELOLA',
            'SK Pengangkatan Pengelola Anggaran',
            2.10,
            [
                "bahwa dalam rangka tertib administrasi dan kelancaran pelaksanaan pengelolaan anggaran pada satuan kerja {$unit} Tahun Anggaran {{tahun_anggaran}}, perlu menetapkan Pejabat Pengelola Anggaran;",
                'bahwa pegawai yang namanya tercantum dalam Lampiran Keputusan ini dipandang cakap dan memenuhi syarat untuk diangkat sebagai Pejabat Pengelola Anggaran;',
            ],
            [
                'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Menteri Keuangan Nomor 62 Tahun 2023 tentang Perencanaan Anggaran, Pelaksanaan Anggaran, serta Akuntansi dan Pelaporan Keuangan;',
                'Peraturan Menteri Keuangan Nomor 107 Tahun 2024 tentang Perubahan Atas Peraturan Menteri Keuangan Nomor 62 Tahun 2023;',
            ],
            ["Daftar Isian Pelaksanaan Anggaran (DIPA) Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}} tanggal {{dipa_tanggal}}."],
            [
                ['Menetapkan', "KEPUTUSAN KUASA PENGGUNA ANGGARAN {$unit} TENTANG PENGANGKATAN PENGELOLA ANGGARAN TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', "Mengangkat dan menetapkan pegawai yang namanya tercantum dalam Lampiran Keputusan ini sebagai Pejabat Pengelola Anggaran (KPA, PPK, PPSPM, dan Bendahara Pengeluaran) pada {$unit} Tahun Anggaran {{tahun_anggaran}}."],
                ['KEDUA', 'Pejabat Pengelola Anggaran sebagaimana dimaksud dalam Diktum KESATU melaksanakan tugas, wewenang, dan tanggung jawab sesuai ketentuan peraturan perundang-undangan di bidang pengelolaan keuangan negara.'],
                ['KETIGA', 'Segala biaya yang timbul sebagai akibat ditetapkannya Keputusan ini dibebankan pada DIPA {{kode_satker}} Tahun Anggaran {{tahun_anggaran}}.'],
                ['KEEMPAT', 'Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan apabila di kemudian hari terdapat kekeliruan akan diadakan perbaikan sebagaimana mestinya.'],
            ],
            'DAFTAR PEJABAT PENGELOLA ANGGARAN',
            $skColsDefault
        ),
        $skTemplate(
            'SK_STAF_ANGG',
            'SK Pengangkatan Staf Pengelola Anggaran',
            2.20,
            [
                "bahwa untuk membantu kelancaran tugas Pejabat Pengelola Anggaran pada {$unit} Tahun Anggaran {{tahun_anggaran}}, perlu mengangkat Staf Pengelola Anggaran;",
                'bahwa pegawai yang namanya tercantum dalam Lampiran Keputusan ini dinilai cakap dan mampu melaksanakan tugas administrasi pengelolaan anggaran;',
            ],
            [
                'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Menteri Keuangan Nomor 62 Tahun 2023 sebagaimana telah diubah dengan Peraturan Menteri Keuangan Nomor 107 Tahun 2024;',
            ],
            ["DIPA Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}} tanggal {{dipa_tanggal}}."],
            [
                ['Menetapkan', "KEPUTUSAN KUASA PENGGUNA ANGGARAN {$unit} TENTANG PENGANGKATAN STAF PENGELOLA ANGGARAN TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', 'Mengangkat pegawai yang namanya tercantum dalam Lampiran Keputusan ini sebagai Staf Pengelola Anggaran (Staf PPK, Staf PPSPM, Operator Keuangan, dan Bendahara Pengeluaran Pembantu).'],
                ['KEDUA', 'Staf Pengelola Anggaran bertugas membantu penyiapan dokumen tagihan, verifikasi kelengkapan administrasi, penatausahaan transaksi, dan pelaporan keuangan sesuai penugasan masing-masing.'],
                ['KETIGA', 'Segala biaya yang timbul dibebankan pada DIPA {{kode_satker}} Tahun Anggaran {{tahun_anggaran}}.'],
                ['KEEMPAT', 'Keputusan ini berlaku sejak tanggal ditetapkan dengan ketentuan apabila terdapat kekeliruan akan diperbaiki sebagaimana mestinya.'],
            ],
            'DAFTAR STAF PENGELOLA ANGGARAN',
            $skColsDefault
        ),
        $skTemplate(
            'SK_USER_SAKTI',
            'SK Penetapan User Pejabat, Operator & Administrator SAKTI',
            2.30,
            [
                "bahwa untuk menjamin tertib pelaksanaan pengelolaan anggaran melalui Aplikasi Sistem Aplikasi Keuangan Tingkat Instansi (SAKTI) pada {$unit}, perlu menetapkan User Pejabat, Operator, dan Administrator SAKTI;",
                'bahwa nama-nama yang tercantum dalam Lampiran Keputusan ini dipandang cakap dan bertanggung jawab dalam mengoperasikan modul Aplikasi SAKTI sesuai kewenangannya;',
            ],
            [
                'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Peraturan Menteri Keuangan Nomor 171/PMK.05/2021 tentang Pelaksanaan Sistem SAKTI;',
                'Peraturan Menteri Keuangan Nomor 62 Tahun 2023 sebagaimana telah diubah dengan Peraturan Menteri Keuangan Nomor 107 Tahun 2024;',
            ],
            ["DIPA Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}} tanggal {{dipa_tanggal}}."],
            [
                ['Menetapkan', "KEPUTUSAN KUASA PENGGUNA ANGGARAN {$unit} TENTANG PENETAPAN USER PEJABAT, OPERATOR, DAN ADMINISTRATOR PENGGUNA APLIKASI SAKTI TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', 'Menetapkan User Pejabat (Approval/Validator), Operator, dan Administrator Aplikasi SAKTI sebagaimana tercantum dalam Lampiran Keputusan ini.'],
                ['KEDUA', 'Setiap pengguna wajib menjaga kerahasiaan akun, kata sandi, dan One Time Password (OTP) serta bertanggung jawab penuh atas seluruh transaksi elektronik yang dilakukan.'],
                ['KETIGA', 'Keputusan ini berlaku sejak tanggal ditetapkan dan apabila di kemudian hari terdapat perubahan atau kekeliruan akan disesuaikan sebagaimana mestinya.'],
            ],
            'DAFTAR USER APLIKASI SAKTI',
            [
                ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
                ['key' => 'nama_nip', 'header' => 'NAMA / NIP', 'align' => 'left', 'width_pct' => 38.0],
                ['key' => 'pangkat_golongan', 'header' => 'PANGKAT / GOL.', 'align' => 'left', 'width_pct' => 23.0],
                ['key' => 'keterangan', 'header' => 'ROLE / MODUL SAKTI', 'align' => 'left', 'width_pct' => 32.0],
            ]
        ),
        $skTemplate(
            'SK_TIM_SAI',
            'SK Pengangkatan Tim Pengelola Sistem Akuntansi Instansi (SAI)',
            2.40,
            [
                "bahwa dalam rangka penyusunan dan pelaporan Keuangan serta Barang Milik Negara yang akurat dan tepat waktu melalui Sistem Akuntansi Instansi (SAI) pada {$unit}, perlu membentuk Tim Pengelola SAI;",
                'bahwa pegawai yang namanya tercantum dalam Lampiran Keputusan ini dipandang mampu melaksanakan tugas pengelolaan UAKPA dan UAKPB;',
            ],
            [
                'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Menteri Keuangan Nomor 62 Tahun 2023 tentang Perencanaan Anggaran, Pelaksanaan Anggaran, serta Akuntansi dan Pelaporan Keuangan;',
            ],
            ["DIPA Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}}."],
            [
                ['Menetapkan', "KEPUTUSAN KUASA PENGGUNA ANGGARAN {$unit} TENTANG PENGANGKATAN TIM PENGELOLA SISTEM AKUNTANSI INSTANSI (SAI) TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', 'Mengangkat Tim Pengelola Sistem Akuntansi Instansi (SAI) tingkat UAKPA dan UAKPB sebagaimana tercantum dalam Lampiran Keputusan ini.'],
                ['KEDUA', 'Tim bertugas melaksanakan pencatatan transaksi, rekonsiliasi internal dan eksternal (SAKTI–MONSAKTI), serta penyusunan Laporan Keuangan Semesteran dan Tahunan tepat waktu.'],
                ['KETIGA', 'Segala biaya dibebankan pada DIPA {{kode_satker}} Tahun Anggaran {{tahun_anggaran}}.'],
                ['KEEMPAT', 'Keputusan ini berlaku sejak tanggal ditetapkan dengan ketentuan apabila terdapat kekeliruan akan diadakan perbaikan sebagaimana mestinya.'],
            ],
            'SUSUNAN TIM PENGELOLA SAI',
            $skColsDefault
        ),
        $skTemplate(
            'SK_BMN',
            'SK Penetapan Petugas Penyimpan Barang Milik Negara (BMN)',
            2.50,
            [
                "bahwa untuk menjamin tertib penatausahaan, penyimpanan, pemeliharaan, dan pengamanan Barang Milik Negara (BMN) pada {$unit}, perlu menetapkan Petugas Penyimpan BMN;",
                'bahwa pegawai yang namanya tercantum dalam Lampiran Keputusan ini dipandang cakap dan dapat dipertanggungjawabkan untuk melaksanakan tugas dimaksud;',
            ],
            [
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Peraturan Pemerintah Nomor 27 Tahun 2014 tentang Pengelolaan Barang Milik Negara/Daerah sebagaimana telah diubah dengan Peraturan Pemerintah Nomor 28 Tahun 2020;',
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;',
            ],
            ["DIPA Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}}."],
            [
                ['Menetapkan', "KEPUTUSAN KUASA PENGGUNA ANGGARAN {$unit} TENTANG PENETAPAN PETUGAS PENYIMPAN BARANG MILIK NEGARA (BMN) TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', 'Menetapkan pegawai yang namanya tercantum dalam Lampiran Keputusan ini sebagai Petugas Penyimpan/Pengurus Barang Milik Negara (BMN).'],
                ['KEDUA', 'Petugas bertugas menerima, menyimpan, mencatat, menyalurkan, serta melaporkan mutasi dan kondisi persediaan maupun aset BMN secara berkala.'],
                ['KETIGA', 'Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan apabila di kemudian hari terdapat kekeliruan akan diadakan pembetulan sebagaimana mestinya.'],
            ],
            'DAFTAR PETUGAS PENYIMPAN BMN',
            [
                ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
                ['key' => 'nama_nip', 'header' => 'NAMA / NIP', 'align' => 'left', 'width_pct' => 38.0],
                ['key' => 'pangkat_golongan', 'header' => 'PANGKAT / GOL.', 'align' => 'left', 'width_pct' => 25.0],
                ['key' => 'keterangan', 'header' => 'PENUGASAN BMN', 'align' => 'left', 'width_pct' => 30.0],
            ]
        ),
        $skTemplate(
            'SK_TUNJ_RISIKO',
            'SK Pemberian Tunjangan Risiko Bahaya Keselamatan Kerja',
            2.60,
            [
                "bahwa pegawai yang melaksanakan tugas operasional pencarian dan pertolongan pada {$unit} menghadapi risiko bahaya keselamatan dan kesehatan kerja yang tinggi;",
                'bahwa berdasarkan evaluasi penugasan dan ketentuan yang berlaku, pegawai yang tercantum dalam Lampiran Keputusan ini berhak menerima Tunjangan Risiko Bahaya Keselamatan Kerja;',
            ],
            [
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Peraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;',
                'Ketentuan Peraturan Perundang-undangan tentang Tunjangan Risiko Bahaya Keselamatan dan Kesehatan dalam Penyelenggaraan Pencarian dan Pertolongan;',
            ],
            ["DIPA Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}}."],
            [
                ['Menetapkan', "KEPUTUSAN KEPALA {$unit} TENTANG PEMBERIAN TUNJANGAN RISIKO BAHAYA KESELAMATAN KERJA TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', 'Memberikan Tunjangan Risiko Bahaya Keselamatan Kerja kepada pegawai yang namanya tercantum dalam Lampiran Keputusan ini sesuai klasifikasi jabatan dan tingkat risiko.'],
                ['KEDUA', 'Pembayaran tunjangan dibebankan pada DIPA {{kode_satker}} Tahun Anggaran {{tahun_anggaran}} sesuai ketentuan peraturan perundang-undangan.'],
                ['KETIGA', 'Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan apabila terdapat kekeliruan akan diperbaiki sebagaimana mestinya.'],
            ],
            'DAFTAR PENERIMA TUNJANGAN RISIKO BAHAYA KESELAMATAN KERJA',
            [
                ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
                ['key' => 'nama_nip', 'header' => 'NAMA / NIP', 'align' => 'left', 'width_pct' => 38.0],
                ['key' => 'jabatan', 'header' => 'JABATAN', 'align' => 'left', 'width_pct' => 31.0],
                ['key' => 'honorarium', 'header' => 'BESARAN / BULAN', 'align' => 'right', 'width_pct' => 24.0],
            ],
            ''
        ),
        $skTemplate(
            'SK_TIM_KONTRAK',
            'SK Pembentukan Tim Pengelola Kontrak',
            2.70,
            [
                "bahwa dalam rangka pelaksanaan dan pengawasan pengadaan barang/jasa pemerintah yang transparan, efektif, dan akuntabel pada {$unit} Tahun Anggaran {{tahun_anggaran}}, perlu membentuk Tim Pengelola Kontrak;",
                'bahwa nama-nama yang tercantum dalam Lampiran Keputusan ini dipandang cakap dan memenuhi kompetensi untuk menjalankan peran masing-masing;',
            ],
            [
                'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                'Peraturan Presiden Nomor 16 Tahun 2018 tentang Pengadaan Barang/Jasa Pemerintah sebagaimana telah diubah terakhir dengan Peraturan Presiden Nomor 46 Tahun 2025;',
                'Peraturan Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah Nomor 3 Tahun 2026;',
                'Peraturan Menteri Keuangan Nomor 62 Tahun 2023 sebagaimana telah diubah dengan Peraturan Menteri Keuangan Nomor 107 Tahun 2024;',
            ],
            ["DIPA Petikan Satuan Kerja {$unit} ({{kode_satker}}) Tahun Anggaran {{tahun_anggaran}} Nomor {{dipa_nomor}}."],
            [
                ['Menetapkan', "KEPUTUSAN KUASA PENGGUNA ANGGARAN {$unit} TENTANG PEMBENTUKAN TIM PENGELOLA KONTRAK TAHUN ANGGARAN {{tahun_anggaran}}."],
                ['KESATU', 'Membentuk Tim Pengelola Kontrak (PPK, Pejabat Pengadaan, Pengawas Pekerjaan, dan Tim Teknis/Pemeriksa) sebagaimana tercantum dalam Lampiran Keputusan ini.'],
                ['KEDUA', 'Tim bertugas membantu persiapan pemilihan, pelaksanaan kontrak, pengendalian mutu, pemeriksaan hasil pekerjaan, serta serah terima pengadaan barang/jasa sesuai ketentuan yang berlaku.'],
                ['KETIGA', 'Segala biaya yang timbul dibebankan pada DIPA {{kode_satker}} Tahun Anggaran {{tahun_anggaran}}.'],
                ['KEEMPAT', 'Keputusan ini berlaku sejak tanggal ditetapkan dengan ketentuan apabila terdapat kekeliruan akan diperbaiki sebagaimana mestinya.'],
            ],
            'SUSUNAN TIM PENGELOLA KONTRAK',
            $skColsDefault
        ),

        // ==================== 6 NEW SPRIN TEMPLATES ====================
        $sprinLampTemplate(
            'SPRIN_OPSSAR',
            'SPRIN Pelaksanaan Operasi SAR',
            1.10,
            [
                "bahwa sehubungan dengan terjadinya kondisi membahayakan manusia / kecelakaan yang memerlukan penanganan Operasi Pencarian dan Pertolongan (SAR) di wilayah kerja {$unit}, perlu menunjuk personel Tim Rescue;",
                'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
            ],
            [
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;',
                'Laporan Informasi Kejadian SAR pada Kantor Pencarian dan Pertolongan Kelas A Kendari;',
            ],
            [
                'Melaksanakan Operasi Pencarian dan Pertolongan (SAR) terkait {{perihal}} pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                'Mengutamakan keselamatan kerja, kesiapsiagaan alut SAR, serta melaksanakan perintah sesuai Standard Operating Procedure (SOP) Operasi SAR;',
                'Melaporkan perkembangan dan hasil pelaksanaan Operasi SAR secara berkala kepada SAR Mission Coordinator (SMC) / Kepala Kantor;',
                'Surat Perintah ini mulai berlaku sejak tanggal dikeluarkan sampai dengan Operasi SAR dinyatakan selesai.',
            ],
            'Daftar Nama Personel Tim Rescue'
        ),
        $sprinLampTemplate(
            'SPRIN_SIAGA',
            'SPRIN Pelaksanaan Siaga SAR Khusus',
            1.20,
            [
                "bahwa dalam rangka penyelenggaraan {{perihal}} di wilayah kerja {$unit}, maka perlu menunjuk personel pelaksana Siaga SAR Khusus;",
                'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
            ],
            [
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;',
                'Surat Edaran / Arahan Kepala Badan Nasional Pencarian dan Pertolongan tentang Pelaksanaan Siaga SAR Khusus;',
            ],
            [
                'Melaksanakan tugas {{perihal}} pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                'Melaksanakan pemantauan, kesiapsiagaan personel serta peralatan SAR dengan penuh rasa tanggung jawab;',
                'Melaporkan situasi dan hasil pelaksanaan kegiatan setiap hari kepada Posko / Kepala Kantor;',
                'Surat Perintah ini mulai berlaku sejak tanggal pelaksanaan kegiatan.',
            ],
            'Daftar Nama Personel Siaga SAR Khusus'
        ),
        $sprinLampTemplate(
            'SPRIN_APEL',
            'SPRIN Melaksanakan Apel Gabungan / Upacara Dinas',
            1.30,
            [
                "bahwa dalam rangka meningkatkan disiplin, sinergi, dan koordinasi kedinasan melalui kegiatan {{perihal}}, maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;",
                'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
            ],
            [
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Peraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;',
            ],
            [
                'Mengikuti kegiatan {{perihal}} pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                'Hadir tepat waktu dengan mengenakan pakaian dinas sesuai ketentuan serta melaksanakan perintah dengan penuh tanggung jawab;',
                'Melaporkan hasil pelaksanaan kegiatan kepada atasan langsung / Kepala Kantor;',
                'Surat Perintah ini mulai berlaku sejak tanggal dikeluarkan.',
            ],
            'Daftar Nama Pegawai'
        ),
        $sprinLampTemplate(
            'SPRIN_NARSUM',
            'SPRIN Penugasan Narasumber / Instruktur SAR',
            1.40,
            [
                'bahwa dalam rangka permohonan narasumber pertolongan kegawatdaruratan dalam kondisi bencana, maka perlu menunjuk pegawai untuk menjadi instruktur pada kegiatan tersebut;',
                'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
            ],
            [
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Surat permohonan narasumber dari instansi/mitra terkait;',
            ],
            [
                'Melaksanakan tugas menjadi pemateri/instruktur pada kegiatan {{perihal}}, pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                'Melaksanakan perintah ini dengan sebaik-baiknya dan penuh rasa tanggung jawab;',
                'Melaporkan hasil kegiatan kepada atasan langsungnya;',
                'Surat Perintah ini mulai berlaku sejak tanggal dikeluarkan.',
            ],
            'Daftar Nama Pegawai',
            true
        ),
        // SPRIN_DIKLAT (single inline 5-col Kepada)
        [
            'kode_dokumen' => 'SPRIN_DIKLAT',
            'kategori' => 'surat_perintah',
            'jenis_nama' => 'Surat Perintah',
            'jenis_kode' => 'SPRIN',
            'nama_dokumen' => 'SPRIN Mengikuti Pelatihan / Diklat / PJJ (Perorangan)',
            'urutan' => 1.50,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleF4Bookman(17.5, 25.0, 17.5, 25.0),
            'blocks' => array_merge([
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('sdik_j1', 'SURAT PERINTAH KEPALA KANTOR PENCARIAN DAN PERTOLONGAN', 'center', false, 1.5, 6.0, 0.0),
                $p('sdik_j2', 'KELAS A KENDARI', 'center', false, 1.5, 0.0, 6.0),
                $p('sdik_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                $tbl('sdik_body', [21.0, 3.0, 20.0, 3.0, 53.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Menimbang', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('bahwa dalam rangka {{perihal}}, maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, 'a.'),
                            $cp('bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, 'b.'),
                        ], 3, 1),
                        $skipH(), $skipH(),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('Dasar', 'left', false, 1.5)]),
                        $cell([$cp(':', 'center', false, 1.5)]),
                        $cell([
                            $cp('Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '1.'),
                            $cp('Surat undangan / pemanggilan peserta pelatihan dari lembaga penyelenggara;', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, '2.'),
                        ], 3, 1),
                        $skipH(), $skipH(),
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
                            $cp('Melaksanakan tugas mengikuti {{perihal}} pada tanggal {{waktu_pelaksanaan}} dengan rincian sebagai berikut:', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '1.'),
                            $cp('e-Learning sesuai jadwal melalui portal resmi penyelenggara;', 'justify', false, 1.5, 1.0, 1.45, 0.0, 0.65, 'a.'),
                            $cp('Tatap Muka / Zoom Cloud Meeting di {{lokasi_kegiatan}};', 'justify', false, 1.5, 2.0, 1.45, 0.0, 0.65, 'b.'),
                            $cp('Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '2.'),
                            $cp('Melaporkan hasil kegiatan kepada Kepala Kantor;', 'justify', false, 1.5, 2.0, 0.75, 0.0, 0.75, '3.'),
                            $cp('Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.', 'justify', false, 1.5, 4.0, 0.75, 0.0, 0.75, '4.'),
                        ], 3, 1),
                        $skipH(), $skipH(),
                    ]],
                ], 'none', 4.0, 8.0),
            ], $ttdRight('sdik_ttd', 7.25, 1.5, true, '', true)),
        ],
        $sprinLampTemplate(
            'SPRIN_DIKLAT_L',
            'SPRIN Mengikuti Pelatihan / Bimtek / Sosialisasi (Kolektif)',
            1.60,
            [
                'bahwa dalam rangka peningkatan kompetensi sumber daya manusia melalui kegiatan {{perihal}}, maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;',
                'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
            ],
            [
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                'Surat undangan / pemanggilan peserta dari lembaga penyelenggara kegiatan;',
            ],
            [
                'Mengikuti kegiatan {{perihal}} pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                'Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;',
                'Melaporkan hasil pelaksanaan kegiatan dan menyampaikan sertifikat/bukti keikutsertaan kepada Kepala Kantor;',
                'Surat Perintah ini berlaku sejak tanggal pelaksanaan kegiatan.',
            ],
            'Daftar Nama Peserta',
            true
        ),

        // ==================== 9 NEW SURAT KELUAR / DINAS TEMPLATES ====================
        [
            'kode_dokumen' => 'SD_SK_PERBEND',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Penyampaian SK Pejabat Perbendaharaan (+ Lampiran Spesimen)',
            'urutan' => 3.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdpb'),
                [
                    $p('sdpb_isi', "Sehubungan dengan telah diterimanya dokumen fisik DIPA Tahun Anggaran {{tahun_anggaran}} Satker {{nama_satker}} ({{kode_satker}}) nomor {{dipa_nomor}} tanggal {{dipa_tanggal}} dan untuk memenuhi ketentuan yang telah diatur dalam Peraturan Menteri Keuangan Nomor 62 Tahun 2023 tentang Perencanaan Anggaran, Pelaksanaan Anggaran, serta Akuntansi dan Pelaporan Keuangan, maka bersama ini kami sampaikan bahwa Pejabat Perbendaharaan (KPA, PPK, PPSPM, dan Bendahara Pengeluaran) untuk Tahun Anggaran {{tahun_anggaran}} pada satuan kerja kami ditetapkan sebagaimana SK terlampir.", 'justify', false, 1.5, 4.0, 6.0, 0.0, 1.25),
                    $p('sdpb_tutup', 'Demikian kami sampaikan, terima kasih.', 'left', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('sdpb_ttd1', 8.0, 1.5, false, 'Kuasa Pengguna Anggaran', true),
                [
                    ['id' => 'sdpb_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
                    $lampHdr('sdpb_lh', ['Lampiran Surat Kepala Kantor Pencarian dan', 'Pertolongan Kelas A Kendari'], 44.0),
                    $p('sdpb_lt1', 'Daftar Pejabat Perbendaharaan TA {{tahun_anggaran}}', 'center', true, 1.5, 0.0, 0.0),
                    $p('sdpb_lt2', $unit, 'center', true, 1.5, 0.0, 6.0),
                    $rep('sdpb_tbl', [
                        ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 6.0],
                        ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 21.0],
                        ['key' => 'nip', 'header' => 'NIP.', 'align' => 'center', 'width_pct' => 19.0],
                        ['key' => 'keterangan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 20.0],
                        ['key' => 'grup', 'header' => 'Ket.', 'align' => 'center', 'width_pct' => 9.0],
                        ['key' => 'spesimen', 'header' => 'Spesimen Tanda Tangan', 'align' => 'center', 'width_pct' => 14.0],
                        ['key' => 'cap', 'header' => 'Cap Dinas', 'align' => 'center', 'width_pct' => 11.0],
                    ], 4.0, 8.0),
                ],
                $ttdRight('sdpb_ttd2', 8.0, 1.5, false, 'Kuasa Pengguna Anggaran', true)
            ),
        ],
        [
            'kode_dokumen' => 'SD_UP_KKP',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Permohonan Persetujuan UP Kartu Kredit Pemerintah',
            'urutan' => 3.20,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdup'),
                [
                    $p('sdup_isi1', 'Sehubungan dengan Peraturan Menteri Keuangan Nomor 196/MK.05/2018 tanggal 31 Desember 2018 tentang Tata Cara Pembayaran dan Penggunaan Kartu Kredit Pemerintah, bersama ini kami mengajukan permohonan persetujuan UP Kartu Kredit Pemerintah sebagaimana rincian di bawah ini:', 'justify', false, 1.5, 4.0, 6.0, 0.0, 1.25),
                    $tbl('sdup_tbl', [7.0, 35.0, 24.0, 10.0, 24.0], [
                        ['is_header' => true, 'cells' => [
                            $cell([$cp('No.', 'center', true, 1.15)], 1, 2, 'center'),
                            $cell([$cp('Besaran UP Satker per bulan / perubahan besaran UP Satker melampaui besaran UP per bulan', 'center', true, 1.15)], 1, 2, 'center'),
                            $cell([$cp('Jenis UP', 'center', true, 1.15)], 1, 2, 'center'),
                            $cell([$cp('Proporsi UP Tunai dan Kartu Kredit Pemerintah', 'center', true, 1.15)], 2, 1, 'center'),
                            $skipH(),
                        ]],
                        ['is_header' => true, 'cells' => [
                            $skipV(), $skipV(), $skipV(),
                            $cell([$cp('%', 'center', true, 1.15)], 1, 1, 'center'),
                            $cell([$cp('Nilai UP', 'center', true, 1.15)], 1, 1, 'center'),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('1.', 'center', false, 1.3)], 1, 2, 'top'),
                            $cell([$cp('200.000.000,00', 'center', false, 1.3)], 1, 2, 'center'),
                            $cell([$cp('Tunai', 'left', false, 1.3)], 1, 1, 'center'),
                            $cell([$cp('60', 'center', false, 1.3)], 1, 1, 'center'),
                            $cell([$cp('120.000.000,00', 'right', false, 1.3)], 1, 1, 'center'),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $skipV(), $skipV(),
                            $cell([$cp('Kartu Kredit Pemerintah', 'left', false, 1.3)], 1, 1, 'center'),
                            $cell([$cp('40', 'center', false, 1.3)], 1, 1, 'center'),
                            $cell([$cp('80.000.000,00', 'right', false, 1.3)], 1, 1, 'center'),
                        ]],
                    ], 'all', 4.0, 6.0),
                    $p('sdup_isi2', 'Selanjutnya, sebagai bahan pertimbangan kami lampirkan Surat Pernyataan Uang Persediaan KPA sebagaimana lampiran surat ini.', 'justify', false, 1.5, 2.0, 4.0, 0.0, 1.25),
                    $p('sdup_tutup', 'Demikian permohonan ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.', 'justify', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('sdup_ttd', 8.0, 1.5, false, 'Kuasa Pengguna Anggaran', true)
            ),
        ],
        [
            'kode_dokumen' => 'SD_OTP_SAKTI',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Permohonan Pengaktifan Pengguna & OTP SAKTI',
            'urutan' => 3.30,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdotp'),
                [
                    $p('sdotp_isi1', 'Bersama ini kami sampaikan permohonan pengaktifan pengguna dan One Time Password (OTP) dengan data sebagai berikut:', 'justify', false, 1.5, 4.0, 4.0, 0.0, 1.25),
                    $tbl('sdotp_peg', [31.0, 3.0, 66.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Nama', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nama}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nip}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('NIK', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('-', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('NPWP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('-', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Email', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('-', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('No. HP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('-', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Satker', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{nama_satker}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Kode', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{kode_satker}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Jabatan/Wewenang', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)])]],
                    ], 'none', 2.0, 10.0, 'pegawai_inline'),
                    ['id' => 'sdotp_pb', 'type' => 'page_break', 'is_lampiran' => false, 'catchword' => 'Demikian…', 'auto_catchword' => true],
                    $p('sdotp_tutup', 'Demikian disampaikan untuk diproses sebagaimana mestinya.', 'left', false, 1.5, 4.0, 10.0, 0.0, 1.25),
                    $tbl('sdotp_ttd2', [50.0, 50.0], [
                        ['is_header' => false, 'cells' => [
                            $cell([
                                $cp('Mengetahui,', 'left', false, 1.5),
                                $cp('Kuasa Pengguna Anggaran', 'left', false, 1.5, 24.0),
                                $cp('${ttd_pengirim}', 'left', false, 1.5, 24.0),
                                $cp('{{ttd_nama}}', 'left', false, 1.5),
                                $cp('NIP/NRP. {{ttd_nip}}', 'left', false, 1.5, 16.0),
                            ]),
                            $cell([
                                $cp('{{tempat_surat}}, {{tanggal_surat}}', 'left', false, 1.5),
                                $cp('Pemohon / {{pegawai_jabatan}}', 'left', false, 1.5, 24.0),
                                $cp('', 'left', false, 1.5, 24.0),
                                $cp('{{pegawai_nama}}', 'left', false, 1.5),
                                $cp('NIP/NRP. {{pegawai_nip}}', 'left', false, 1.5, 16.0),
                            ]),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([
                                $cp('Divalidasi oleh:', 'left', false, 1.5),
                                $cp('Pelaksana Seksi MSKI/PDMS KPPN KENDARI', 'left', false, 1.5, 36.0),
                                $cp('NIP.', 'left', false, 1.5, 10.0),
                            ]),
                            $cell([
                                $cp('Disetujui oleh:', 'left', false, 1.5),
                                $cp('Kepala Seksi MSKI/PDMS KPPN KENDARI', 'left', false, 1.5, 36.0),
                                $cp('NIP.', 'left', false, 1.5, 10.0),
                            ]),
                        ]],
                    ], 'none', 4.0, 12.0),
                    $p('sdotp_pr1', 'Saya menyatakan bahwa seluruh data yang diisi pada formulir ini adalah BENAR dan saya mengisinya dalam keadaan sehat, tanpa paksaan dari siapa pun atau tanpa ada tekanan dari pihak mana pun. Apabila terbukti diketahui sebaliknya di kemudian hari, maka saya bersedia menerima tuntutan sesuai dengan ketentuan yang berlaku.', 'justify', false, 1.35, 2.0, 3.0, 0.75, 0.0, 0.75, '1.'),
                    $p('sdotp_pr2', 'Semua informasi yang dicantumkan pada formulir ini adalah benar dan sah, serta membebaskan KPPN dari segala tuntutan pihak ketiga baik perdata maupun pidana sehubungan dengan kesalahan/ketidakbenaran dalam pemberian informasi.', 'justify', false, 1.35, 0.0, 3.0, 0.75, 0.0, 0.75, '2.'),
                    $p('sdotp_pr3', 'Bilamana di kemudian hari terdapat tuntutan atas transaksi pengeluaran negara atas beban APBN yang berasal dari data elektronik yang saya terbitkan, maka saya bertanggung jawab penuh atas segala risiko yang timbul.', 'justify', false, 1.35, 0.0, 4.0, 0.75, 0.0, 0.75, '3.'),
                ]
            ),
        ],
        [
            'kode_dokumen' => 'SD_NONAKTIF_GAJI',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Penonaktifan Role Pengguna Aplikasi Gaji Web/Gaji Kita',
            'urutan' => 3.40,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdng'),
                [
                    $p('sdng_isi1', 'Bersama ini kami mengajukan penonaktifan role pengguna Aplikasi Gaji Web/Gaji Kita dengan rincian sebagai berikut:', 'justify', false, 1.5, 4.0, 4.0, 0.0, 1.25),
                    $rep('sdng_tbl', [
                        ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 6.0],
                        ['key' => 'satker', 'header' => 'Satker', 'align' => 'left', 'width_pct' => 23.0],
                        ['key' => 'kode_satker', 'header' => 'Kode', 'align' => 'center', 'width_pct' => 10.0],
                        ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 20.0],
                        ['key' => 'nip', 'header' => 'NIP', 'align' => 'center', 'width_pct' => 18.0],
                        ['key' => 'keterangan', 'header' => 'Role', 'align' => 'center', 'width_pct' => 11.0],
                        ['key' => 'unit_kerja', 'header' => 'NIK / Ket.', 'align' => 'left', 'width_pct' => 12.0],
                    ], 4.0, 8.0),
                    $p('sdng_pr0', 'Terkait dengan hal tersebut, bersama ini kami menyatakan bahwa:', 'left', false, 1.5, 4.0, 2.0, 0.5),
                    $p('sdng_pr1', 'Seluruh data yang diisi pada surat ini adalah BENAR dan diisi dalam keadaan sadar tanpa paksaan atau tekanan dari pihak mana pun. Apabila terbukti sebaliknya di kemudian hari, maka kami bersedia menerima sanksi sesuai ketentuan yang berlaku.', 'justify', false, 1.5, 0.0, 2.0, 1.25, 0.0, 0.75, '1.'),
                    $p('sdng_pr2', 'Semua informasi yang dicantumkan adalah BENAR dan SAH serta membebaskan KPPN dari segala tuntutan pihak ketiga baik perdata maupun pidana sehubungan dengan kesalahan informasi.', 'justify', false, 1.5, 0.0, 2.0, 1.25, 0.0, 0.75, '2.'),
                    $p('sdng_pr3', 'Pegawai sebagaimana rincian di atas memiliki akun pengguna pada portal Digit Kemenkeu (digit.kemenkeu.go.id).', 'justify', false, 1.5, 0.0, 2.0, 1.25, 0.0, 0.75, '3.'),
                    $p('sdng_pr4', 'Bilamana di kemudian hari terdapat tuntutan atas transaksi data elektronik, maka kami bertanggung jawab penuh atas risiko yang timbul.', 'justify', false, 1.5, 0.0, 6.0, 1.25, 0.0, 0.75, '4.'),
                    ['id' => 'sdng_pb', 'type' => 'page_break', 'is_lampiran' => false, 'catchword' => 'Demikian…', 'auto_catchword' => true],
                    $p('sdng_tutup', 'Demikian disampaikan, atas perhatiannya diucapkan terima kasih.', 'left', false, 1.5, 4.0, 10.0, 0.0, 1.25),
                ],
                $ttdRight('sdng_ttd', 8.0, 1.5, false, '', true)
            ),
        ],
        [
            'kode_dokumen' => 'SD_BLOKIR_KKP',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Permohonan Pembukaan Blokir Kartu Kredit Pemerintah',
            'urutan' => 3.50,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdkkp'),
                [
                    $p('sdkkp_isi1', 'Merujuk Perjanjian Kerja Sama tentang penerbitan Kartu Kredit Pemerintah antara Satker Kantor Pencarian dan Pertolongan Kelas A Kendari dengan PT Bank Mandiri (Persero), Tbk Nomor: B/64/KS.01.01/VI/SARKDI-2019 dan Nomor: R.10/Ar/KMA/0853/2019 tanggal 31 Mei 2019, dengan ini kami mengajukan permohonan pembukaan blokir Kartu Kredit Pemerintah dan bertanggung jawab atas transaksi sebelum serta sesudah pembukaan blokirnya untuk nama-nama sebagai berikut:', 'justify', false, 1.5, 4.0, 6.0, 0.0, 1.25),
                    $rep('sdkkp_tbl', [
                        ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
                        ['key' => 'nama_lengkap', 'header' => 'Nama Pemegang Kartu', 'align' => 'left', 'width_pct' => 27.0],
                        ['key' => 'nip', 'header' => 'Nomor KKP', 'align' => 'center', 'width_pct' => 24.0],
                        ['key' => 'keterangan', 'header' => 'Jenis KKP', 'align' => 'center', 'width_pct' => 22.0],
                        ['key' => 'honorarium', 'header' => 'Limit KKP', 'align' => 'right', 'width_pct' => 20.0],
                    ], 4.0, 8.0),
                    $p('sdkkp_tutup', 'Demikian kami sampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.', 'justify', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('sdkkp_ttd', 8.0, 1.5, false, 'Kuasa Pengguna Anggaran', true)
            ),
        ],
        [
            'kode_dokumen' => 'SD_USUL_PJJ',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Usulan Mengikuti Pelatihan Jarak Jauh (PJJ) / Diklat',
            'urutan' => 3.60,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdpjj'),
                [
                    $p('sdpjj_isi1', 'Sehubungan dengan Surat Kepala Pusdiklat Anggaran dan Perbendaharaan tentang Program Pembelajaran bagi Kementerian/Lembaga/Satuan Kerja Perangkat Daerah/Institusi Lainnya (KLDI) Tahun {{tahun_anggaran}}, dengan ini kami mengusulkan nama calon peserta untuk mengikuti Pelatihan Jarak Jauh PPK, PPSPM, dan Bendahara Pengeluaran sebagai berikut:', 'justify', false, 1.5, 4.0, 6.0, 0.0, 1.25),
                    $rep('sdpjj_tbl', [
                        ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 6.0],
                        ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 22.0],
                        ['key' => 'nip', 'header' => 'NIP/NRP', 'align' => 'center', 'width_pct' => 20.0],
                        ['key' => 'pangkat_golongan', 'header' => 'Pangkat/Gol.', 'align' => 'left', 'width_pct' => 18.0],
                        ['key' => 'no_hp', 'header' => 'No. HP', 'align' => 'center', 'width_pct' => 15.0],
                        ['key' => 'keterangan', 'header' => 'PJJ yang Diikuti', 'align' => 'left', 'width_pct' => 19.0],
                    ], 4.0, 8.0),
                    $p('sdpjj_tutup', 'Demikian disampaikan, atas perhatiannya diucapkan terima kasih.', 'left', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('sdpjj_ttd', 8.0, 1.5, false, '', false)
            ),
        ],
        [
            'kode_dokumen' => 'SD_TELAT_SPM',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Penjelasan Keterlambatan Penyampaian SPM PPNPN/PPPK',
            'urutan' => 3.70,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdspm'),
                [
                    $p('sdspm_isi0', 'Sehubungan dengan pembayaran penghasilan PPNPN (PPPK Paruh Waktu), dengan ini disampaikan hal-hal sebagai berikut:', 'justify', false, 1.5, 4.0, 4.0, 0.0, 1.25),
                    $p('sdspm_p1', 'Sesuai dengan Peraturan Direktur Jenderal Perbendaharaan Nomor PER-8/PB/2019 diatur sebagai berikut:', 'justify', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '1.'),
                    $p('sdspm_p1a', 'Pasal 3 mengatur bahwa pembayaran penghasilan PPNPN (PPPK Paruh Waktu) dapat dilakukan pada hari pertama bulan berkenaan.', 'justify', false, 1.5, 0.0, 2.0, 1.45, 0.0, 0.65, 'a.'),
                    $p('sdspm_p1b', 'Pasal 12 mengatur bahwa untuk pembayaran penghasilan PPNPN (PPPK Paruh Waktu) pada hari pertama bulan berkenaan:', 'justify', false, 1.5, 0.0, 2.0, 1.45, 0.0, 0.65, 'b.'),
                    $p('sdspm_p1b1', 'SPM Penghasilan PPNPN (PPPK Paruh Waktu) harus disampaikan pada tanggal 21 sampai dengan tanggal 26 bulan sebelumnya;', 'justify', false, 1.5, 0.0, 1.0, 2.1, 0.0, 0.65, '1)'),
                    $p('sdspm_p1b2', 'SPM Penghasilan PPNPN (PPPK Paruh Waktu) dimaksud menggunakan jenis "SPM Penghasilan PPNPN Induk".', 'justify', false, 1.5, 0.0, 3.0, 2.1, 0.0, 0.65, '2)'),
                    $p('sdspm_p2', 'Berkenaan dengan keterlambatan penerbitan dan penyampaian SPM-LS Penghasilan PPNPN (PPPK Paruh Waktu) Induk dimaksud dapat kami sampaikan penjelasan penyebab keterlambatan sebagai berikut:', 'justify', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '2.'),
                    $p('sdspm_p2a', 'Terdapat kendala teknis/operasional dan/atau penugasan dinas operator pengelola gaji pada batas waktu pengajuan SPM bulan berkenaan.', 'justify', false, 1.5, 0.0, 4.0, 1.45, 0.0, 0.65, 'a.'),
                    ['id' => 'sdspm_pb', 'type' => 'page_break', 'is_lampiran' => false, 'catchword' => '3. Selanjutnya…', 'auto_catchword' => true],
                    $p('sdspm_p3', 'Selanjutnya, dalam rangka ketepatan waktu pengajuan SPM-LS Penghasilan PPNPN (PPPK Paruh Waktu) Induk bulan-bulan berikutnya kami akan:', 'justify', false, 1.5, 2.0, 2.0, 0.75, 0.0, 0.75, '3.'),
                    $p('sdspm_p3a', 'Mengajukan pengujian (rekonsiliasi) penghasilan PPNPN paling lambat tanggal 24 pada bulan sebelum pembayaran atau hari kerja sebelumnya apabila tanggal 24 merupakan hari libur.', 'justify', false, 1.5, 0.0, 2.0, 1.45, 0.0, 0.65, 'a.'),
                    $p('sdspm_p3b', 'Memerintahkan PPK agar menerbitkan dan menyampaikan SPP-LS beserta kelengkapan tagihan kepada PPSPM paling lambat tanggal 24 sebelum bulan pembayaran atau hari kerja sebelumnya.', 'justify', false, 1.5, 0.0, 2.0, 1.45, 0.0, 0.65, 'b.'),
                    $p('sdspm_p3c', 'Memerintahkan PPSPM menerbitkan dan menyampaikan SPM-LS beserta kelengkapan tagihan kepada KPPN paling lambat tanggal 26 sebelum bulan pembayaran atau hari kerja sebelumnya.', 'justify', false, 1.5, 0.0, 3.0, 1.45, 0.0, 0.65, 'c.'),
                    $p('sdspm_p4', 'Untuk memudahkan komunikasi dan koordinasi terkait penyampaian SPM-LS Penghasilan PPNPN Induk, agar dapat menghubungi:', 'justify', false, 1.5, 0.0, 4.0, 0.75, 0.0, 0.75, '4.'),
                    $tbl('sdspm_wa', [8.0, 32.0, 35.0, 25.0], [
                        ['is_header' => true, 'cells' => [
                            $cell([$cp('No.', 'center', true, 1.25)], 1, 1, 'center'),
                            $cell([$cp('Jabatan', 'center', true, 1.25)], 1, 1, 'center'),
                            $cell([$cp('Nama / NIP', 'center', true, 1.25)], 1, 1, 'center'),
                            $cell([$cp('Nomor WhatsApp', 'center', true, 1.25)], 1, 1, 'center'),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('1.', 'center', false, 1.3)]),
                            $cell([$cp('Kuasa Pengguna Anggaran (KPA)', 'left', false, 1.3)]),
                            $cell([$cp("{{ttd_nama}}\nNIP. {{ttd_nip}}", 'left', false, 1.3)]),
                            $cell([$cp('+62 8xx-xxxx-xxxx', 'center', false, 1.3)]),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('2.', 'center', false, 1.3)]),
                            $cell([$cp('Pejabat Pembuat Komitmen (PPK)', 'left', false, 1.3)]),
                            $cell([$cp("-\nNIP. -", 'left', false, 1.3)]),
                            $cell([$cp('+62 8xx-xxxx-xxxx', 'center', false, 1.3)]),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('3.', 'center', false, 1.3)]),
                            $cell([$cp('Pejabat Penandatangan SPM (PPSPM)', 'left', false, 1.3)]),
                            $cell([$cp("-\nNIP. -", 'left', false, 1.3)]),
                            $cell([$cp('+62 8xx-xxxx-xxxx', 'center', false, 1.3)]),
                        ]],
                    ], 'all', 4.0, 8.0),
                    $p('sdspm_tutup', 'Demikian disampaikan, atas perhatian dan kerja sama Saudara kami ucapkan terima kasih.', 'justify', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('sdspm_ttd', 8.0, 1.5, false, 'Kuasa Pengguna Anggaran', true)
            ),
        ],
        [
            'kode_dokumen' => 'SD_REVISI_DIPA',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Usulan Revisi Anggaran DIPA / Halaman III DIPA',
            'urutan' => 3.80,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdrev'),
                [
                    $p('sdrev_p1', 'Dasar Hukum:', 'left', false, 1.5, 4.0, 2.0, 0.75, 0.0, 0.75, '1.'),
                    $p('sdrev_p1a', 'Peraturan Menteri Keuangan Republik Indonesia Nomor 107 Tahun 2024 tentang Perubahan Atas Peraturan Menteri Keuangan Nomor 62 Tahun 2023 tentang Perencanaan Anggaran, Pelaksanaan Anggaran, serta Akuntansi dan Pelaporan Keuangan;', 'justify', false, 1.5, 0.0, 2.0, 1.45, 0.0, 0.65, 'a.'),
                    $p('sdrev_p1b', 'Peraturan Direktur Jenderal Perbendaharaan Nomor PER-9/PB/2023 tentang Petunjuk Teknis Revisi Anggaran yang Menjadi Kewenangan Direktorat Jenderal Perbendaharaan;', 'justify', false, 1.5, 0.0, 2.0, 1.45, 0.0, 0.65, 'b.'),
                    $p('sdrev_p1c', 'DIPA Petikan Revisi ke-{{dipa_revisi_ke}} Satker {{kode_satker}} Tahun Anggaran {{tahun_anggaran}} Nomor SP {{dipa_nomor}} tanggal {{dipa_tanggal}}.', 'justify', false, 1.5, 0.0, 3.0, 1.45, 0.0, 0.65, 'c.'),
                    $p('sdrev_p2', 'Bersama ini diusulkan Revisi Anggaran dengan rincian sebagai berikut:', 'left', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '2.'),
                    $p('sdrev_p2a', 'Tema Revisi : Revisi Administrasi', 'left', false, 1.5, 0.0, 1.0, 1.45, 0.0, 0.65, 'a.'),
                    $p('sdrev_p2b', 'Tata Cara Revisi : Perubahan Rencana Penarikan Dana atau Perkiraan Penerimaan dalam Halaman III DIPA dan Pemutakhiran Data Hasil Revisi POK', 'justify', false, 1.5, 0.0, 3.0, 1.45, 0.0, 0.65, 'b.'),
                    $p('sdrev_p3', 'Alasan Revisi : Penyesuaian anggaran dalam pelaksanaan kegiatan.', 'left', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '3.'),
                    $p('sdrev_p4', 'Tujuan Revisi : Pengelolaan anggaran agar lebih optimal dalam penyerapan dan realisasi.', 'left', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '4.'),
                    $p('sdrev_p5', 'Sebagai bahan pertimbangan, dengan ini dilampirkan data dukung berupa:', 'left', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '5.'),
                    $p('sdrev_p5a', 'Matriks Perubahan (Semula – Menjadi) sebagaimana daftar terlampir;', 'left', false, 1.5, 0.0, 1.0, 1.45, 0.0, 0.65, 'a.'),
                    $p('sdrev_p5b', 'DIPA Petikan terakhir dan Konsep DIPA.', 'left', false, 1.5, 0.0, 6.0, 1.45, 0.0, 0.65, 'b.'),
                    ['id' => 'sdrev_pb', 'type' => 'page_break', 'is_lampiran' => false, 'catchword' => 'Demikian…', 'auto_catchword' => true],
                    $p('sdrev_tutup', 'Demikian kami sampaikan, atas kerja samanya diucapkan terima kasih.', 'left', false, 1.5, 4.0, 10.0, 0.0, 1.25),
                ],
                $ttdRight('sdrev_ttd', 8.0, 1.5, false, 'Kuasa Pengguna Anggaran', false)
            ),
        ],
        [
            'kode_dokumen' => 'SD_ASURANSI_BMN',
            'kategori' => 'surat_keluar',
            'jenis_nama' => 'Surat Keluar',
            'jenis_kode' => 'B',
            'nama_dokumen' => 'Surat Pendataan / Tindak Lanjut Pengasuransian BMN',
            'urutan' => 3.90,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                $sdHeader('sdbmn'),
                [
                    $p('sdbmn_isi1', 'Sesuai Peraturan Menteri Keuangan Nomor 97/PMK.06/2019 tentang Pengasuransian Barang Milik Negara dan Keputusan Menteri Keuangan Nomor 118/KMK.6/2020 tentang Tahapan Pelaksanaan Pengasuransian BMN pada Kementerian/Lembaga, bersama ini kami sampaikan pendataan objek Asuransi Barang Milik Negara berupa Gedung dan Bangunan utama yang digunakan sebagai kantor pada Satuan Kerja {{nama_satker}} ({{kode_satker}}).', 'justify', false, 1.5, 4.0, 4.0, 0.0, 1.25),
                    $p('sdbmn_isi2', 'Rincian objek gedung dan bangunan dimaksud adalah sebagai berikut:', 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.25),
                    $tbl('sdbmn_tbl', [7.0, 35.0, 20.0, 18.0, 20.0], [
                        ['is_header' => true, 'cells' => [
                            $cell([$cp('No.', 'center', true, 1.25)]),
                            $cell([$cp('Nama Objek BMN', 'center', true, 1.25)]),
                            $cell([$cp('Kode Barang / NUP', 'center', true, 1.25)]),
                            $cell([$cp('Luas (m²)', 'center', true, 1.25)]),
                            $cell([$cp('Nilai Wajar (Rp)', 'center', true, 1.25)]),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('1.', 'center', false, 1.3)]),
                            $cell([$cp('Gedung Kantor Utama', 'left', false, 1.3)]),
                            $cell([$cp('-', 'center', false, 1.3)]),
                            $cell([$cp('-', 'center', false, 1.3)]),
                            $cell([$cp('-', 'right', false, 1.3)]),
                        ]],
                    ], 'all', 4.0, 8.0),
                    $p('sdbmn_tutup', 'Demikian disampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.', 'justify', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('sdbmn_ttd', 8.0, 1.5, false, '', false)
            ),
        ],

        // ==================== 3 NEW SURAT PERNYATAAN TEMPLATES ====================
        [
            'kode_dokumen' => 'PNY_REKON_LK',
            'kategori' => 'surat_pernyataan',
            'jenis_nama' => 'Surat Pernyataan',
            'jenis_kode' => 'PNY',
            'nama_dokumen' => 'Surat Pernyataan Rekonsiliasi LK (SAKTI & MONSAKTI)',
            'urutan' => 4.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('pnyrl_j', 'SURAT PERNYATAAN', 'center', false, 1.5, 6.0, 0.0),
                    $p('pnyrl_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $p('pnyrl_open', 'Sehubungan dengan pengajuan Uang Persediaan (UP) TA {{tahun_anggaran}} sebesar Rp. 200.000.000,00 (Dua Ratus Juta Rupiah), yang bertanda tangan di bawah ini:', 'justify', false, 1.5, 0.0, 4.0, 0.0, 0.0),
                    $kpaIdentitasTable('pnyrl_kpa', true),
                    $p('pnyrl_mid', 'dengan ini menyatakan bahwa:', 'left', false, 1.5, 6.0, 4.0),
                    $p('pnyrl_isi', 'Kami akan menyelesaikan proses rekonsiliasi Laporan Keuangan melalui Aplikasi SAKTI dan MONSAKTI sampai dengan terbitnya Surat Hasil Rekonsiliasi (SHR) sesuai dengan ketentuan yang berlaku sebelum batas waktu yang telah ditetapkan.', 'justify', false, 1.5, 2.0, 6.0),
                    $p('pnyrl_tutup', 'Demikian surat pernyataan ini dibuat dengan sebenarnya.', 'left', false, 1.5, 2.0, 10.0, 0.0, 1.25),
                ],
                $ttdRight('pnyrl_ttd', 8.0, 1.5, true, 'Kuasa Pengguna Anggaran', true)
            ),
        ],
        [
            'kode_dokumen' => 'PNY_NONTUNAI',
            'kategori' => 'surat_pernyataan',
            'jenis_nama' => 'Surat Pernyataan',
            'jenis_kode' => 'PNY',
            'nama_dokumen' => 'Surat Pernyataan Transaksi Non Tunai (CMS, KKP & Digipay)',
            'urutan' => 4.20,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('pnynt_j', 'SURAT PERNYATAAN', 'center', false, 1.5, 6.0, 0.0),
                    $p('pnynt_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $p('pnynt_open', 'Sehubungan dengan pengajuan Uang Persediaan (UP) TA {{tahun_anggaran}} sebesar Rp. 200.000.000,00 (Dua Ratus Juta Rupiah), yang bertanda tangan di bawah ini:', 'justify', false, 1.5, 0.0, 4.0),
                    $kpaIdentitasTable('pnynt_kpa', true),
                    $p('pnynt_mid', 'dengan ini menyatakan bahwa:', 'left', false, 1.5, 6.0, 4.0),
                    $p('pnynt_isi', 'Kami akan melaksanakan transaksi non tunai (CMS, KKP/KKPD, dan Digipay/Government Marketplace) secara rutin minimal sekali dalam sebulan.', 'justify', false, 1.5, 2.0, 6.0),
                    $p('pnynt_tutup', 'Demikian surat pernyataan ini dibuat dengan sebenarnya.', 'left', false, 1.5, 2.0, 10.0, 0.0, 1.25),
                ],
                $ttdRight('pnynt_ttd', 8.0, 1.5, true, 'Kuasa Pengguna Anggaran', true)
            ),
        ],
        [
            'kode_dokumen' => 'PNY_UP_KPA',
            'kategori' => 'surat_pernyataan',
            'jenis_nama' => 'Surat Pernyataan',
            'jenis_kode' => 'PNY',
            'nama_dokumen' => 'Surat Pernyataan Besaran Uang Persediaan (UP) KPA',
            'urutan' => 4.30,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('pnyup_j', 'SURAT PERNYATAAN', 'center', false, 1.5, 6.0, 0.0),
                    $p('pnyup_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $p('pnyup_open', 'Sehubungan dengan pengajuan Uang Persediaan (UP), yang bertanda tangan di bawah ini:', 'justify', false, 1.5, 0.0, 4.0),
                    $kpaIdentitasTable('pnyup_kpa', false),
                    $p('pnyup_mid', 'Besaran UP Satker yang diajukan untuk Tahun Anggaran {{tahun_anggaran}} adalah sebagai berikut:', 'left', false, 1.5, 4.0, 4.0),
                    $tbl('pnyup_tbl', [5.0, 15.0, 14.0, 14.0, 12.0, 12.0, 14.0, 14.0], [
                        ['is_header' => true, 'cells' => [
                            $cell([$cp('No.', 'center', true, 1.05)], 1, 2, 'center'),
                            $cell([$cp('Pagu DIPA', 'center', true, 1.05)], 1, 2, 'center'),
                            $cell([$cp('Pagu UP 1 Tahun', 'center', true, 1.05)], 1, 2, 'center'),
                            $cell([$cp('UP Tunai (60%)', 'center', true, 1.05)], 1, 2, 'center'),
                            $cell([$cp('UP KKP (40%)', 'center', true, 1.05)], 1, 2, 'center'),
                            $cell([$cp('UP per Bulan', 'center', true, 1.05)], 1, 2, 'center'),
                            $cell([$cp('Rincian Porsi KKP', 'center', true, 1.05)], 2, 1, 'center'),
                            $skipH(),
                        ]],
                        ['is_header' => true, 'cells' => [
                            $skipV(), $skipV(), $skipV(), $skipV(), $skipV(), $skipV(),
                            $cell([$cp('KKP', 'center', true, 1.05)], 1, 1, 'center'),
                            $cell([$cp('KKP Domestik', 'center', true, 1.05)], 1, 1, 'center'),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('1', 'center', false, 1.15)]),
                            $cell([$cp('0,00', 'right', false, 1.15)]),
                            $cell([$cp('0,00', 'right', false, 1.15)]),
                            $cell([$cp('0,00', 'right', false, 1.15)]),
                            $cell([$cp('0,00', 'right', false, 1.15)]),
                            $cell([$cp('200.000.000,00', 'right', false, 1.15)]),
                            $cell([$cp('70.000.000,00', 'right', false, 1.15)]),
                            $cell([$cp('10.000.000,00', 'right', false, 1.15)]),
                        ]],
                    ], 'all', 4.0, 6.0),
                    $p('pnyup_c1', 'UP tersebut akan dipergunakan untuk keperluan membiayai kegiatan operasional sehari-hari Satker dan/atau membiayai pengeluaran yang tidak dapat dilakukan melalui pembayaran LS.', 'justify', false, 1.4, 2.0, 2.0, 0.75, 0.0, 0.75, '1.'),
                    $p('pnyup_c2', 'Bersedia menyetorkan ke Kas Negara melalui Bendahara Pengeluaran besaran potongan UP Tunai yang ditetapkan KPPN akibat tidak melakukan penggantian (revolving) UP Tunai minimal 1 (satu) kali dalam 1 (satu) bulan sejak SP2D-UP Tunai diterbitkan.', 'justify', false, 1.4, 0.0, 2.0, 0.75, 0.0, 0.75, '2.'),
                    $p('pnyup_c3', 'Bersedia dilakukan pemotongan besaran UP Kartu Kredit Pemerintah sebesar 25% (dua puluh lima persen) apabila ditemukan ketidaksesuaian pelaksanaan pembayaran dengan Laporan Hasil Monitoring dan Evaluasi KKP tingkat Satker.', 'justify', false, 1.4, 0.0, 2.0, 0.75, 0.0, 0.75, '3.'),
                    $p('pnyup_c4', 'Mematuhi besaran UP Tunai dan UP Kartu Kredit Pemerintah yang telah disetujui KPPN serta menggunakannya sesuai ketentuan peraturan yang ditetapkan.', 'justify', false, 1.4, 0.0, 6.0, 0.75, 0.0, 0.75, '4.'),
                    $p('pnyup_tutup', 'Demikian pernyataan ini saya buat dengan sebenar-benarnya.', 'left', false, 1.5, 2.0, 10.0),
                ],
                $ttdRight('pnyup_ttd', 8.0, 1.5, true, 'Kuasa Pengguna Anggaran', true)
            ),
        ],

        // ==================== 5 NEW OPERATIONAL TEMPLATES ====================
        [
            'kode_dokumen' => 'ND_USUL_GIAT',
            'kategori' => 'nota_dinas',
            'jenis_nama' => 'Nota Dinas',
            'jenis_kode' => 'ND',
            'nama_dokumen' => 'Nota Dinas Usulan Pelaksanaan Kegiatan / Penugasan',
            'urutan' => 5.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(20.0, 20.0, 20.0, 30.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('ndug_j', 'NOTA DINAS', 'center', true, 1.5, 4.0, 0.0),
                    $p('ndug_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 6.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $tbl('ndug_hdr', [20.0, 3.0, 77.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Yth.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{kepada_yth}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Dari', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('Kepala Subbagian Umum / Kepala Seksi', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Hal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{perihal}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Tanggal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{tanggal_surat}}', 'left', false, 1.5)])]],
                    ], 'none', 2.0, 4.0, 'header_meta'),
                    ['id' => 'ndug_hr', 'type' => 'hr_line'],
                    $p('ndug_isi1', 'Dengan hormat, dalam rangka menunjang kelancaran pelaksanaan tugas kedinasan pada {{nama_satker}}, bersama ini kami mengusulkan pelaksanaan kegiatan {{perihal}} dengan rincian sebagai berikut:', 'justify', false, 1.5, 4.0, 4.0, 0.0, 1.25),
                    $p('ndug_p1', 'Waktu Pelaksanaan : {{waktu_pelaksanaan}};', 'left', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '1.'),
                    $p('ndug_p2', 'Tempat / Lokasi : {{lokasi_kegiatan}};', 'left', false, 1.5, 0.0, 2.0, 0.75, 0.0, 0.75, '2.'),
                    $p('ndug_p3', 'Peserta / Pelaksana : sebagaimana daftar di bawah ini.', 'left', false, 1.5, 0.0, 4.0, 0.75, 0.0, 0.75, '3.'),
                    $rep('ndug_tbl', [
                        ['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 7.0],
                        ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 30.0],
                        ['key' => 'pangkat_golongan', 'header' => 'Pangkat / Gol.', 'align' => 'left', 'width_pct' => 23.0],
                        ['key' => 'jabatan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 26.0],
                        ['key' => 'keterangan', 'header' => 'Ket.', 'align' => 'center', 'width_pct' => 14.0],
                    ], 2.0, 6.0),
                    $p('ndug_tutup', 'Demikian disampaikan, mohon arahan dan persetujuan Bapak/Ibu. Atas perhatiannya diucapkan terima kasih.', 'justify', false, 1.5, 2.0, 8.0, 0.0, 1.25),
                ],
                $ttdRight('ndug_ttd', 8.0, 1.5, false, '', false)
            ),
        ],
        [
            'kode_dokumen' => 'BAA_SERAH_TERIMA',
            'kategori' => 'berita_acara',
            'jenis_nama' => 'Berita Acara',
            'jenis_kode' => 'BAA',
            'nama_dokumen' => 'Berita Acara Serah Terima / Pemeriksaan Barang & Kegiatan',
            'urutan' => 6.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(25.0, 20.0, 22.5, 30.0),
            'blocks' => [
                ['id' => 'kop_01', 'type' => 'kop'],
                $p('baast_j1', 'BERITA ACARA', 'center', true, 1.5, 4.0, 0.0),
                $p('baast_j2', '{{perihal_upper}}', 'center', true, 1.5, 0.0, 0.0, 0.0, 0.0, 0.0, '', false, false, 'perihal_line'),
                $p('baast_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 8.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                $p('baast_open', 'Pada hari ini {{kalimat_tanggal}} bertempat di {{lokasi_kegiatan}}, kami yang bertanda tangan di bawah ini:', 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.0),
                $tbl('baast_p1', [22.0, 3.0, 75.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nama}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 1.0),
                $p('baast_s1', 'Selanjutnya disebut PIHAK KESATU.', 'left', false, 1.5, 0.0, 4.0),
                $tbl('baast_p2', [22.0, 3.0, 75.0], [
                    ['is_header' => false, 'cells' => [$cell([$cp('Nama', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nama}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nip}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Pangkat/ Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_pangkat_golongan}}', 'left', false, 1.5)])]],
                    ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)])]],
                ], 'none', 0.0, 1.0, 'pegawai_inline'),
                $p('baast_s2', 'Selanjutnya disebut PIHAK KEDUA.', 'left', false, 1.5, 0.0, 4.0),
                $p('baast_isi', 'Telah melaksanakan serah terima dan pemeriksaan barang/hasil kegiatan dengan rincian sebagai berikut:', 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.0),
                $tbl('baast_item', [8.0, 42.0, 16.0, 14.0, 20.0], [
                    ['is_header' => true, 'cells' => [
                        $cell([$cp('No.', 'center', true, 1.25)]),
                        $cell([$cp('Uraian Barang / Kegiatan', 'center', true, 1.25)]),
                        $cell([$cp('Jumlah', 'center', true, 1.25)]),
                        $cell([$cp('Satuan', 'center', true, 1.25)]),
                        $cell([$cp('Kondisi / Ket.', 'center', true, 1.25)]),
                    ]],
                    ['is_header' => false, 'cells' => [
                        $cell([$cp('1.', 'center', false, 1.3)]),
                        $cell([$cp('-', 'left', false, 1.3)]),
                        $cell([$cp('1', 'center', false, 1.3)]),
                        $cell([$cp('Unit/Paket', 'center', false, 1.3)]),
                        $cell([$cp('Baik / Lengkap', 'center', false, 1.3)]),
                    ]],
                ], 'all', 2.0, 6.0),
                $p('baast_tutup', 'Demikian Berita Acara ini dibuat dengan sesungguhnya dalam rangkap secukupnya untuk dipergunakan sebagaimana mestinya.', 'justify', false, 1.5, 2.0, 8.0, 0.0, 1.0),
                $tbl('baast_ttd', [50.0, 50.0], [
                    ['is_header' => false, 'cells' => [
                        $cell([
                            $cp('PIHAK KEDUA,', 'center', false, 1.5, 24.0),
                            $cp('', 'center', false, 1.5, 20.0),
                            $cp('{{pegawai_nama}}', 'center', false, 1.5),
                            $cp('NIP. {{pegawai_nip}}', 'center', false, 1.5),
                        ]),
                        $cell([
                            $cp('PIHAK KESATU,', 'center', false, 1.5, 24.0),
                            $cp('${ttd_pengirim}', 'center', false, 1.5, 20.0),
                            $cp('{{ttd_nama}}', 'center', false, 1.5),
                            $cp('NIP. {{ttd_nip}}', 'center', false, 1.5),
                        ]),
                    ]],
                ], 'none', 6.0, 4.0),
            ],
        ],
        [
            'kode_dokumen' => 'PENG_APEL',
            'kategori' => 'pengumuman',
            'jenis_nama' => 'Pengumuman',
            'jenis_kode' => 'PENG',
            'nama_dokumen' => 'Pengumuman Pelaksanaan Apel / Kegiatan Kantor',
            'urutan' => 7.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('pnga_j1', 'PENGUMUMAN', 'center', true, 1.5, 6.0, 0.0),
                    $p('pnga_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 2.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $p('pnga_ttg', 'TENTANG', 'center', false, 1.5, 2.0, 0.0),
                    $p('pnga_sub', '{{perihal_upper}}', 'center', true, 1.5, 0.0, 8.0, 0.0, 0.0, 0.0, '', false, false, 'perihal_line'),
                    $p('pnga_isi', 'Diumumkan kepada seluruh pegawai di lingkungan {{nama_satker}} agar hadir mengikuti kegiatan {{perihal}} yang akan dilaksanakan pada:', 'justify', false, 1.5, 2.0, 4.0, 0.0, 1.25),
                    $tbl('pnga_det', [28.0, 3.0, 69.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Hari / Tanggal', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{waktu_pelaksanaan}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Waktu', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('07.30 WITA s.d. Selesai', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Tempat', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{lokasi_kegiatan}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Pakaian', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('PDH / Sesuai Ketentuan', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Keterangan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('Hadir 15 menit sebelum kegiatan dimulai.', 'left', false, 1.5)])]],
                    ], 'none', 2.0, 6.0),
                    $p('pnga_tutup', 'Demikian pengumuman ini disampaikan untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.', 'justify', false, 1.5, 2.0, 10.0, 0.0, 1.25),
                ],
                $ttdRight('pnga_ttd', 8.0, 1.5, true, '', false)
            ),
        ],
        [
            'kode_dokumen' => 'SKET_AKTIF',
            'kategori' => 'surat_keterangan',
            'jenis_nama' => 'Surat Keterangan',
            'jenis_kode' => 'SKET',
            'nama_dokumen' => 'Surat Keterangan Pegawai Aktif / Melaksanakan Tugas',
            'urutan' => 8.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 30.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('skta_j', 'SURAT KETERANGAN', 'center', true, 1.5, 6.0, 0.0),
                    $p('skta_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 10.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $p('skta_o1', 'Yang bertanda tangan di bawah ini:', 'left', false, 1.5, 0.0, 2.0),
                    $tbl('skta_pj', [28.0, 3.0, 69.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Nama', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nama}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_nip}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Pangkat / Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_pangkat_golongan}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{ttd_jabatan}}', 'left', false, 1.5)])]],
                    ], 'none', 0.0, 4.0, 'ttd_block'),
                    $p('skta_o2', 'Dengan ini menerangkan bahwa:', 'left', false, 1.5, 4.0, 2.0),
                    $tbl('skta_pg', [28.0, 3.0, 69.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Nama', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nama}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('NIP', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_nip}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Pangkat / Gol.', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_pangkat_golongan}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Jabatan', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_jabatan}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('Unit Kerja', 'left', false, 1.5)]), $cell([$cp(':', 'center', false, 1.5)]), $cell([$cp('{{pegawai_unit_kerja}}', 'left', false, 1.5)])]],
                    ], 'none', 0.0, 6.0, 'pegawai_inline'),
                    $p('skta_isi', 'Adalah benar merupakan pegawai aktif pada {{nama_satker}} dan melaksanakan tugas kedinasan sesuai jabatan yang ditetapkan dengan penuh tanggung jawab.', 'justify', false, 1.5, 2.0, 4.0, 0.0, 1.25),
                    $p('skta_tutup', 'Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.', 'justify', false, 1.5, 2.0, 10.0, 0.0, 1.25),
                ],
                $ttdRight('skta_ttd', 8.0, 1.5, true, '', true)
            ),
        ],
        [
            'kode_dokumen' => 'SPENG_LAPORAN',
            'kategori' => 'surat_pengantar',
            'jenis_nama' => 'Surat Pengantar',
            'jenis_kode' => 'SP',
            'nama_dokumen' => 'Surat Pengantar Penyampaian Laporan / Berkas Kedinasan',
            'urutan' => 9.10,
            'use_kop' => 1,
            'orientation' => 'portrait',
            'page_style' => $styleA4Arial(15.0, 20.0, 15.0, 25.0),
            'blocks' => array_merge(
                [
                    ['id' => 'kop_01', 'type' => 'kop'],
                    $p('spngl_tgl', '{{tempat_surat}}, {{tanggal_surat}}', 'right', false, 1.5, 4.0, 4.0),
                    $tbl('spngl_tuj', [8.0, 92.0], [
                        ['is_header' => false, 'cells' => [$cell([$cp('Yth.', 'left', false, 1.5)]), $cell([$cp('{{kepada_yth}}', 'left', false, 1.5)])]],
                        ['is_header' => false, 'cells' => [$cell([$cp('di', 'left', false, 1.5)], 2, 1), $skipH()]],
                        ['is_header' => false, 'cells' => [$cell([$cp('{{alamat_tujuan}}', 'left', false, 1.5, 6.0)], 2, 1), $skipH()]],
                    ], 'none', 0.0, 6.0, 'tujuan_block'),
                    $p('spngl_j', 'SURAT PENGANTAR', 'center', true, 1.5, 4.0, 0.0),
                    $p('spngl_no', 'NOMOR : {{nomor_surat}}', 'center', false, 1.5, 0.0, 8.0, 0.0, 0.0, 0.0, '', false, false, 'nomor_line'),
                    $tbl('spngl_tbl', [8.0, 44.0, 20.0, 28.0], [
                        ['is_header' => true, 'cells' => [
                            $cell([$cp('No.', 'center', true, 1.25)]),
                            $cell([$cp('Naskah Dinas yang Dikirimkan', 'center', true, 1.25)]),
                            $cell([$cp('Banyaknya', 'center', true, 1.25)]),
                            $cell([$cp('Keterangan', 'center', true, 1.25)]),
                        ]],
                        ['is_header' => false, 'cells' => [
                            $cell([$cp('1.', 'center', false, 1.4)]),
                            $cell([$cp('{{perihal}}', 'left', false, 1.4)]),
                            $cell([$cp('{{lampiran}}', 'center', false, 1.4)]),
                            $cell([$cp('Dikirim dengan hormat untuk dipergunakan sebagaimana mestinya.', 'left', false, 1.4)]),
                        ]],
                    ], 'all', 2.0, 10.0),
                ],
                $ttdRight('spngl_ttd', 8.0, 1.5, false, '', true),
                [
                    $p('spngl_rec1', 'Diterima tanggal : ………………………………', 'left', false, 1.5, 16.0, 0.0),
                    $p('spngl_rec2', 'Penerima,', 'left', false, 1.5, 2.0, 24.0),
                    $p('spngl_rec3', '(………………………………………)', 'left', false, 1.5, 0.0, 0.0),
                    $p('spngl_rec4', 'NIP.', 'left', false, 1.5, 0.0, 0.0),
                ]
            ),
        ],
    ];
}
