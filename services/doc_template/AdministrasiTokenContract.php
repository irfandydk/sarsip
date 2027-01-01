<?php
declare(strict_types=1);

require_once __DIR__ . '/TemplateTokenProviderInterface.php';

/**
 * Kontrak token & repeater siap pakai untuk Bank Template Dokumen Administrasi
 * (SPRIN, SK, Surat Tugas, Undangan, Nota Dinas, Berita Acara, Surat Keterangan, Surat Edaran, Surat Pernyataan).
 */
final class AdministrasiTokenContract implements TemplateTokenProviderInterface
{
    public function moduleKey(): string
    {
        return 'administrasi';
    }

    /**
     * @return array<string, list<string>>
     */
    public function tokenGroups(): array
    {
        return [
            'Naskah & Penomoran' => [
                'nomor_surat', 'tanggal_surat', 'kalimat_tanggal', 'kode_klasifikasi',
                'jenis_naskah', 'sifat', 'lampiran', 'perihal', 'tempat_surat', 'tahun_anggaran',
            ],
            'Instansi & Pimpinan' => [
                'nama_instansi', 'nama_unit_kerja', 'alamat_instansi', 'kota_instansi',
                'nama_pimpinan', 'nip_pimpinan', 'jabatan_pimpinan', 'pangkat_pimpinan',
            ],
            'Tujuan & Dasar' => [
                'kepada_yth', 'alamat_tujuan', 'dasar_hukum', 'untuk_tugas',
                'waktu_pelaksanaan', 'lokasi_kegiatan', 'penutup',
            ],
            'Pegawai Utama (Tunggal)' => [
                'pegawai_nama', 'pegawai_nip', 'pegawai_pangkat_golongan',
                'pegawai_jabatan', 'pegawai_unit_kerja', 'pegawai_tmt_jabatan', 'pegawai_status',
            ],
            'Pejabat Penandatangan' => [
                'ttd_jabatan', 'ttd_nama', 'ttd_nip', 'ttd_pangkat_golongan', 'ttd_atas_nama',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function tokenDescriptions(): array
    {
        return [
            'nomor_surat' => 'Nomor resmi surat dari registrasi penomoran E-SAR',
            'tanggal_surat' => 'Tanggal terbit surat',
            'kode_klasifikasi' => 'Kode klasifikasi arsip (Perka 3/2018)',
            'perihal' => 'Perihal / tentang / judul surat atau SK',
            'nama_pimpinan' => 'Nama Kepala Kantor / pimpinan satker',
            'nip_pimpinan' => 'NIP pimpinan satker',
            'pegawai_nama' => 'Nama lengkap pegawai utama',
            'pegawai_nip' => 'NIP pegawai utama',
            'pegawai_pangkat_golongan' => 'Pangkat / golongan pegawai utama',
            'pegawai_jabatan' => 'Jabatan pegawai utama',
            'pegawai_unit_kerja' => 'Unit kerja pegawai utama',
            'ttd_nama' => 'Nama pejabat penandatangan',
            'ttd_nip' => 'NIP pejabat penandatangan',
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
     * Sumber repeater tabel dinamis untuk SPRIN / SK / Surat Tugas yang memuat 1..100+ pegawai.
     *
     * @return array<string, array{label: string, columns: list<array{key: string, header: string, align: string, width_pct: float}>}>
     */
    public function repeaterSources(): array
    {
        return [
            'pegawai_list' => [
                'label' => 'Daftar Pegawai (SPRIN / SK / Surat Tugas)',
                'columns' => [
                    ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 6.0],
                    ['key' => 'nama_lengkap', 'header' => 'Nama', 'align' => 'left', 'width_pct' => 26.0],
                    ['key' => 'nip', 'header' => 'NIP', 'align' => 'center', 'width_pct' => 20.0],
                    ['key' => 'pangkat_golongan', 'header' => 'Pangkat / Gol', 'align' => 'left', 'width_pct' => 18.0],
                    ['key' => 'jabatan', 'header' => 'Jabatan', 'align' => 'left', 'width_pct' => 20.0],
                    ['key' => 'keterangan', 'header' => 'Ket.', 'align' => 'left', 'width_pct' => 10.0],
                ],
            ],
            'dasar_list' => [
                'label' => 'Daftar Dasar / Konsiderans',
                'columns' => [
                    ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 8.0],
                    ['key' => 'uraian', 'header' => 'Uraian Dasar', 'align' => 'left', 'width_pct' => 92.0],
                ],
            ],
            'tembusan_list' => [
                'label' => 'Daftar Tembusan',
                'columns' => [
                    ['key' => 'no', 'header' => 'No', 'align' => 'center', 'width_pct' => 8.0],
                    ['key' => 'tujuan', 'header' => 'Tembusan Yth.', 'align' => 'left', 'width_pct' => 92.0],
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
        $tahun = date('Y');
        $kota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';

        return [
            'nomor_surat' => "SPRIN-001/KP.07.01/I/SARKDI-{$tahun}",
            'tanggal_surat' => "2 Januari {$tahun}",
            'kalimat_tanggal' => "pada hari Sabtu tanggal dua bulan Januari tahun {$tahun}",
            'kode_klasifikasi' => 'KP.07.01',
            'jenis_naskah' => 'Surat Perintah',
            'sifat' => 'Biasa',
            'lampiran' => '1 (satu) berkas',
            'perihal' => 'Penugasan Personel Siaga SAR Khusus',
            'tempat_surat' => $kota,
            'tahun_anggaran' => $tahun,
            'nama_instansi' => (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
            'nama_unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? 'Jl. Kapten Pierre Tendean No. 91, Kendari'),
            'kota_instansi' => $kota,
            'nama_pimpinan' => (string) ($settings['nama_pimpinan'] ?? 'Contoh Kepala Kantor, S.Sos.'),
            'nip_pimpinan' => (string) ($settings['nip_pimpinan'] ?? '197501012000011001'),
            'jabatan_pimpinan' => (string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'pangkat_pimpinan' => 'Pembina (IV/a)',
            'kepada_yth' => 'Daftar Nama Terlampir',
            'alamat_tujuan' => "di {$kota}",
            'dasar_hukum' => 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan',
            'untuk_tugas' => 'Melaksanakan tugas Siaga SAR Khusus sesuai jadwal yang ditetapkan.',
            'waktu_pelaksanaan' => "2 s.d. 5 Januari {$tahun}",
            'lokasi_kegiatan' => $kota,
            'penutup' => 'Dilaksanakan dengan penuh tanggung jawab.',
            'pegawai_nama' => 'Contoh Pegawai Pertama, S.E.',
            'pegawai_nip' => '199001012015031001',
            'pegawai_pangkat_golongan' => 'Penata Muda (III/a)',
            'pegawai_jabatan' => 'Pranata Pencarian dan Pertolongan Ahli Pertama',
            'pegawai_unit_kerja' => 'Seksi Operasi dan Siaga',
            'pegawai_tmt_jabatan' => '1 Maret 2023',
            'pegawai_status' => 'PNS',
            'ttd_jabatan' => (string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor'),
            'ttd_nama' => (string) ($settings['nama_pimpinan'] ?? 'Contoh Kepala Kantor, S.Sos.'),
            'ttd_nip' => (string) ($settings['nip_pimpinan'] ?? '197501012000011001'),
            'ttd_pangkat_golongan' => 'Pembina (IV/a)',
            'ttd_atas_nama' => '',
        ];
    }
}
