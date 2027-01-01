<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
require_once __DIR__ . '/TemplateTokenProviderInterface.php';

final class PengadaanTokenProvider implements TemplateTokenProviderInterface
{
    public function moduleKey(): string
    {
        return 'pengadaan';
    }

    /**
     * @return array<string, list<string>>
     */
    public function tokenGroups(): array
    {
        $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        if (!class_exists('PengadaanTemplateController')) {
            require_once $sarsipRoot . '/controllers/PengadaanTemplateController.php';
        }
        return PengadaanTemplateController::tokenGroups();
    }

    /**
     * @return array<string, string>
     */
    public function tokenDescriptions(): array
    {
        return [
            'nama_satker' => 'Nama satuan kerja instansi (mis. Kantor Pencarian dan Pertolongan Kelas A Kendari)',
            'tahun_anggaran' => 'Tahun anggaran berjalan/kontrak',
            'kode_akun' => 'Kode akun belanja lengkap MAK',
            'kode_mak' => 'Kode akun MAK',
            'nama_kpa' => 'Nama Kuasa Pengguna Anggaran',
            'nip_kpa' => 'NIP Kuasa Pengguna Anggaran',
            'nama_ppk' => 'Nama Pejabat Pembuat Komitmen',
            'nip_ppk' => 'NIP Pejabat Pembuat Komitmen',
            'nama_pejabat_pengadaan' => 'Nama Pejabat Pengadaan',
            'nip_pejabat_pengadaan' => 'NIP Pejabat Pengadaan',
            'nama_bendahara' => 'Nama Bendahara Pengeluaran',
            'nip_bendahara' => 'NIP Bendahara Pengeluaran',
            'nama_perusahaan' => 'Nama penyedia/perusahaan/CV/PT',
            'nama_direktur' => 'Nama direktur/pimpinan penyedia',
            'npwp' => 'NPWP penyedia',
            'alamat_perusahaan' => 'Alamat lengkap penyedia',
            'email_perusahaan' => 'Email penyedia',
            'no_hp_perusahaan' => 'Nomor telepon/HP penyedia',
            'nama_bank' => 'Nama bank rekening penyedia',
            'no_rekening' => 'Nomor rekening penyedia',
            'atas_nama_rekening' => 'Nama pemilik rekening penyedia',
            'nama_pekerjaan' => 'Nama paket pekerjaan/pengadaan',
            'nomor_kontrak' => 'Nomor kontrak/SPK/Perjanjian',
            'tgl_kontrak' => 'Tanggal kontrak',
            'tgl_mulai' => 'Tanggal mulai pelaksanaan',
            'tgl_selesai' => 'Tanggal selesai pelaksanaan',
            'waktu_pelaksanaan' => 'Durasi pelaksanaan dalam hari kalender',
            'terbilang_waktu_pelaksanaan' => 'Durasi pelaksanaan dalam kata',
            'nilai_kontrak' => 'Nilai kontrak total (rupiah)',
            'terbilang_nilai' => 'Nilai kontrak dalam kata',
            'dpp' => 'Dasar Pengenaan Pajak (DPP)',
            'ppn' => 'Nilai PPN',
            'nilai_pph' => 'Nilai potongan PPh',
            'nilai_bersih' => 'Nilai pembayaran bersih setelah pajak',
            'nomor_dokumen' => 'Nomor surat/dokumen aktif',
            'tgl_dokumen' => 'Tanggal dokumen aktif',
            'kalimat_tanggal' => 'Kalimat tanggal lengkap (Pada hari ... tanggal ...)',
            'total_hps' => 'Total nilai HPS',
            'total_penawaran' => 'Total nilai penawaran penyedia',
            'total_negosiasi' => 'Total nilai hasil negosiasi',
        ];
    }

    /**
     * @return list<string>
     */
    public function allowedTokens(): array
    {
        $all = [];
        foreach ($this->tokenGroups() as $tokens) {
            foreach ($tokens as $tok) {
                $all[$tok] = true;
            }
        }
        return array_keys($all);
    }

    /**
     * @return array<string, array{label: string, columns: list<array{key: string, header: string, align: string, width_pct: float}>}>
     */
    public function repeaterSources(): array
    {
        return [
            'items' => [
                'label' => 'Daftar Item Kontrak / Pekerjaan',
                'columns' => [
                    ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 7.0],
                    ['key' => 'uraian', 'header' => 'Uraian Barang / Jasa', 'align' => 'left', 'width_pct' => 38.0],
                    ['key' => 'volume', 'header' => 'Vol', 'align' => 'center', 'width_pct' => 9.0],
                    ['key' => 'satuan', 'header' => 'Satuan', 'align' => 'center', 'width_pct' => 11.0],
                    ['key' => 'harga_satuan', 'header' => 'Harga Satuan', 'align' => 'right', 'width_pct' => 17.0],
                    ['key' => 'total', 'header' => 'Jumlah', 'align' => 'right', 'width_pct' => 18.0],
                ],
            ],
            'bast_items' => [
                'label' => 'Daftar Serah Terima (BAST)',
                'columns' => [
                    ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 8.0],
                    ['key' => 'uraian', 'header' => 'Uraian Pekerjaan', 'align' => 'left', 'width_pct' => 50.0],
                    ['key' => 'volume', 'header' => 'Vol', 'align' => 'center', 'width_pct' => 12.0],
                    ['key' => 'satuan', 'header' => 'Satuan', 'align' => 'center', 'width_pct' => 13.0],
                    ['key' => 'kondisi', 'header' => 'Kondisi', 'align' => 'center', 'width_pct' => 17.0],
                ],
            ],
            'hps_items' => [
                'label' => 'Daftar Rincian HPS',
                'columns' => [
                    ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 7.0],
                    ['key' => 'uraian', 'header' => 'Uraian', 'align' => 'left', 'width_pct' => 33.0],
                    ['key' => 'volume', 'header' => 'Vol', 'align' => 'center', 'width_pct' => 8.0],
                    ['key' => 'satuan', 'header' => 'Sat', 'align' => 'center', 'width_pct' => 9.0],
                    ['key' => 'harga_satuan', 'header' => 'Harga Sat.', 'align' => 'right', 'width_pct' => 15.0],
                    ['key' => 'total', 'header' => 'Total', 'align' => 'right', 'width_pct' => 16.0],
                    ['key' => 'sumber', 'header' => 'Sumber', 'align' => 'left', 'width_pct' => 12.0],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $meta
     * @return array<string, string>
     */
    public function sampleTokens(array $settings, array $meta = []): array
    {
        $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        if (!class_exists('PengadaanCanvasBuilder')) {
            require_once $sarsipRoot . '/services/canvas/PengadaanCanvasBuilder.php';
        }
        return PengadaanCanvasBuilder::buildSampleTokensForTemplate($meta, $settings);
    }
}
