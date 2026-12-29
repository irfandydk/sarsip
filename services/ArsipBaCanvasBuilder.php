<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('ArsipPemindahanModel')) {
    require_once $sarsipRoot . '/models/ArsipPemindahanModel.php';
}
if (!class_exists('DateHelper')) {
    require_once $sarsipRoot . '/helpers/DateHelper.php';
}
if (!class_exists('TerbilangHelper')) {
    require_once $sarsipRoot . '/helpers/TerbilangHelper.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}

final class ArsipBaCanvasBuilder
{
    private const HARI_INDO = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Build single-source SMEAC Word-Canvas contract for doc_type = 'arsip_ba_pemindahan'.
     * A4 Portrait, pure official Basarnas KOP Surat, PP 28/2012 & Perka ANRI wording,
     * left-aligned signatures per sarsip convention.
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function build(int $idPemindahan, array $settings, PDO $pdo): array
    {
        $ba = (new ArsipPemindahanModel($pdo))->findWithBerkas($idPemindahan, false);
        if ($ba === null) {
            throw new RuntimeException('Berita Acara Pemindahan tidak ditemukan.', 404);
        }

        $cleanWord = static fn (string $s): string => str_ireplace('Pertongan', 'Pertolongan', $s);

        $kota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';
        $namaInstansi = $cleanWord(trim((string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan')) ?: 'Badan Nasional Pencarian dan Pertolongan');
        $namaUnit = $cleanWord(trim((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari');

        $nomorBa = trim((string) ($ba['nomor_ba'] ?? '-')) ?: '-';
        $tglRaw = trim((string) ($ba['tgl_pemindahan'] ?? ''));
        $tglIndo = DateHelper::formatIndo($tglRaw);
        $hari = '..........';
        if ($tglRaw !== '') {
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tglRaw);
            if ($dt instanceof DateTimeImmutable) {
                $hari = self::HARI_INDO[(int) $dt->format('N')] ?? $hari;
            }
        }

        $jumlahBerkas = (int) ($ba['jumlah_berkas'] ?? 0);
        $totalItem = (int) ($ba['total_item'] ?? 0);
        $totalLembar = (int) ($ba['total_lembar'] ?? 0);
        $kurunWaktu = (string) ($ba['kurun_waktu_label'] ?? '-');
        $lokasiTujuan = trim((string) ($ba['lokasi_tujuan'] ?? ArsipPemindahanModel::DEFAULT_LOKASI_TUJUAN)) ?: ArsipPemindahanModel::DEFAULT_LOKASI_TUJUAN;
        $keterangan = trim((string) ($ba['keterangan'] ?? ''));

        $jumlahKata = trim((string) preg_replace(
            '/\s+rupiah$/i',
            '',
            mb_strtolower(TerbilangHelper::rupiah($jumlahBerkas), 'UTF-8')
        ));
        if ($jumlahKata === '') {
            $jumlahKata = 'nol';
        }

        $p1Nama = trim((string) ($ba['pihak_pertama_nama'] ?? '-')) ?: '-';
        $p1Nip = trim((string) ($ba['pihak_pertama_nip'] ?? '')) ?: '-';
        $p1Pangkat = trim((string) ($ba['pihak_pertama_pangkat'] ?? '')) ?: '-';
        $p1Jabatan = trim((string) ($ba['pihak_pertama_jabatan'] ?? '-')) ?: '-';

        $p2Nama = trim((string) ($ba['pihak_kedua_nama'] ?? '-')) ?: '-';
        $p2Nip = trim((string) ($ba['pihak_kedua_nip'] ?? '')) ?: '-';
        $p2Pangkat = trim((string) ($ba['pihak_kedua_pangkat'] ?? '')) ?: '-';
        $p2Jabatan = trim((string) ($ba['pihak_kedua_jabatan'] ?? '-')) ?: '-';

        $mkNama = trim((string) ($ba['mengetahui_nama'] ?? ''));
        $mkNip = trim((string) ($ba['mengetahui_nip'] ?? ''));
        $mkPangkat = trim((string) ($ba['mengetahui_pangkat'] ?? ''));
        $mkJabatan = trim((string) ($ba['mengetahui_jabatan'] ?? ''));
        if ($mkNama === '') {
            $mkNama = trim((string) ($settings['nama_pimpinan'] ?? '')) ?: '................................';
            $mkNip = trim((string) ($settings['nip_pimpinan'] ?? ''));
            $mkJabatan = $mkJabatan !== '' ? $mkJabatan : (trim((string) ($settings['jabatan_pimpinan'] ?? '')) ?: ('Kepala ' . $namaUnit));
        } elseif ($mkJabatan === '') {
            $mkJabatan = trim((string) ($settings['jabatan_pimpinan'] ?? '')) ?: ('Kepala ' . $namaUnit);
        }

        $formatNipLine = static function (string $nip): string {
            $clean = trim($nip);
            if ($clean === '' || $clean === '-') {
                return 'NIP. ........................';
            }
            return str_starts_with(strtoupper($clean), 'NIP') ? $clean : 'NIP. ' . $clean;
        };

        $paragrafPembuka = sprintf(
            'Pada hari ini %s, tanggal %s, bertempat di %s, yang bertanda tangan di bawah ini, dalam rangka pelaksanaan penyusutan arsip dinamis sebagaimana diamanatkan dalam Peraturan Pemerintah Nomor 28 Tahun 2012 tentang Pelaksanaan Undang-Undang Nomor 43 Tahun 2009 tentang Kearsipan dan Peraturan Kepala ANRI Nomor 9 Tahun 2018 tentang Pedoman Pemeliharaan Arsip Dinamis:',
            $hari,
            $tglIndo,
            $kota
        );

        $paragrafIsi = sprintf(
            'PIHAK PERTAMA telah menyerahkan kepada PIHAK KEDUA, dan PIHAK KEDUA telah menerima dari PIHAK PERTAMA, arsip inaktif sebagaimana tercantum dalam Lampiran Daftar Arsip Inaktif yang Dipindahkan sebanyak %d (%s) berkas (%d item arsip / %d lembar), kurun waktu %s, untuk disimpan dan dikelola pada %s.',
            $jumlahBerkas,
            $jumlahKata,
            $totalItem,
            $totalLembar,
            $kurunWaktu,
            $lokasiTujuan
        );

        $paragrafPenutup = 'Demikian Berita Acara Pemindahan Arsip Inaktif ini dibuat dengan sebenarnya dalam rangkap secukupnya untuk dipergunakan sebagaimana mestinya.';

        $fields = [
            'title' => 'BERITA ACARA PEMINDAHAN ARSIP INAKTIF',
            'nomor_dokumen' => $nomorBa,
            'paragraf_pembuka' => $paragrafPembuka,
            'pihak1_nama' => $p1Nama,
            'pihak1_nip' => $p1Nip,
            'pihak1_pangkat' => $p1Pangkat,
            'pihak1_jabatan' => $p1Jabatan,
            'pihak1_sebutan' => 'Selanjutnya disebut sebagai PIHAK PERTAMA (Yang Menyerahkan).',
            'pihak2_nama' => $p2Nama,
            'pihak2_nip' => $p2Nip,
            'pihak2_pangkat' => $p2Pangkat,
            'pihak2_jabatan' => $p2Jabatan,
            'pihak2_sebutan' => 'Selanjutnya disebut sebagai PIHAK KEDUA (Yang Menerima).',
            'paragraf_isi' => $paragrafIsi,
            'ringkasan_jumlah_berkas' => (string) $jumlahBerkas,
            'ringkasan_total_item' => (string) $totalItem,
            'ringkasan_total_lembar' => (string) $totalLembar,
            'ringkasan_kurun_waktu' => $kurunWaktu,
            'ringkasan_lokasi_tujuan' => $lokasiTujuan,
            'catatan_keterangan' => $keterangan !== '' ? $keterangan : '-',
            'paragraf_penutup' => $paragrafPenutup,
            'kota_tanggal' => $kota . ', ' . $tglIndo,
            'ttd_pihak1_label' => 'PIHAK PERTAMA,',
            'ttd_pihak1_sub' => 'Yang Menyerahkan,',
            'ttd_pihak1_jabatan' => $p1Jabatan,
            'ttd_pihak1_nama' => $p1Nama,
            'ttd_pihak1_pangkat' => $p1Pangkat,
            'ttd_pihak1_nip' => $formatNipLine($p1Nip),
            'ttd_pihak2_label' => 'PIHAK KEDUA,',
            'ttd_pihak2_sub' => 'Yang Menerima,',
            'ttd_pihak2_jabatan' => $p2Jabatan,
            'ttd_pihak2_nama' => $p2Nama,
            'ttd_pihak2_pangkat' => $p2Pangkat,
            'ttd_pihak2_nip' => $formatNipLine($p2Nip),
            'ttd_mengetahui_label' => 'Mengetahui,',
            'ttd_mengetahui_jabatan' => $mkJabatan,
            'ttd_mengetahui_nama' => $mkNama,
            'ttd_mengetahui_pangkat' => $mkPangkat !== '' ? $mkPangkat : '-',
            'ttd_mengetahui_nip' => $formatNipLine($mkNip),
        ];

        $safeSlug = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nomorBa) ?: (string) $idPemindahan;
        $meta = [
            'doc_label' => 'Berita Acara Pemindahan Arsip',
            'nomor_dokumen' => $nomorBa,
            'filename' => 'BA_Pemindahan_' . $safeSlug,
            'nama_instansi' => $namaInstansi,
            'nama_unit_kerja' => $namaUnit,
            'kop_judul_baris_1' => $cleanWord((string) ($settings['kop_judul_baris_1'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')),
            'kop_judul_baris_2' => $cleanWord((string) ($settings['kop_judul_baris_2'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN')),
            'kop_judul_baris_3' => $cleanWord((string) ($settings['kop_judul_baris_3'] ?? 'KENDARI')),
            'kop_alamat_baris_1' => (string) ($settings['kop_alamat_baris_1'] ?? 'Jl. Kapten Pierre Tendean No. 91'),
            'kop_alamat_baris_2' => (string) ($settings['kop_alamat_baris_2'] ?? 'Kec. Baruga Kota Kendari 93116'),
            'website_instansi' => (string) ($settings['website_instansi'] ?? 'http://www.basarnas.go.id'),
            'email_instansi' => (string) ($settings['email_instansi'] ?? 'kendari@basarnas.go.id'),
            'telepon_instansi' => (string) ($settings['telepon_instansi'] ?? '(0401) 3196557'),
            'fax_instansi' => (string) ($settings['fax_instansi'] ?? '(0401) 3196558'),
            'emergency_telp' => (string) ($settings['emergency_telp'] ?? '115'),
            'emergency_fax' => (string) ($settings['emergency_fax'] ?? '-'),
            'kota_instansi' => $kota,
            'logo_path' => DocumentCanvasService::resolveLogoAssetPath($settings),
            'status_ba' => (string) ($ba['status'] ?? 'draft'),
            'jumlah_berkas' => $jumlahBerkas,
            'total_item' => $totalItem,
            'total_lembar' => $totalLembar,
            'kurun_waktu' => $kurunWaktu,
            'lokasi_tujuan' => $lokasiTujuan,
        ];

        $sections = [
            [
                'heading' => 'Pihak Pertama (Yang Menyerahkan)',
                'type' => 'kv',
                'rows' => [
                    ['label' => 'Nama', 'field_key' => 'pihak1_nama', 'value' => $p1Nama],
                    ['label' => 'NIP', 'field_key' => 'pihak1_nip', 'value' => $p1Nip],
                    ['label' => 'Pangkat / Gol.', 'field_key' => 'pihak1_pangkat', 'value' => $p1Pangkat],
                    ['label' => 'Jabatan', 'field_key' => 'pihak1_jabatan', 'value' => $p1Jabatan],
                ],
            ],
            [
                'heading' => 'Pihak Kedua (Yang Menerima)',
                'type' => 'kv',
                'rows' => [
                    ['label' => 'Nama', 'field_key' => 'pihak2_nama', 'value' => $p2Nama],
                    ['label' => 'NIP', 'field_key' => 'pihak2_nip', 'value' => $p2Nip],
                    ['label' => 'Pangkat / Gol.', 'field_key' => 'pihak2_pangkat', 'value' => $p2Pangkat],
                    ['label' => 'Jabatan', 'field_key' => 'pihak2_jabatan', 'value' => $p2Jabatan],
                ],
            ],
            [
                'heading' => 'Ringkasan Arsip Inaktif yang Dipindahkan',
                'type' => 'kv',
                'rows' => [
                    ['label' => 'Jumlah Berkas', 'field_key' => 'ringkasan_jumlah_berkas', 'value' => (string) $jumlahBerkas],
                    ['label' => 'Total Item Arsip', 'field_key' => 'ringkasan_total_item', 'value' => (string) $totalItem],
                    ['label' => 'Total Lembar', 'field_key' => 'ringkasan_total_lembar', 'value' => (string) $totalLembar],
                    ['label' => 'Kurun Waktu', 'field_key' => 'ringkasan_kurun_waktu', 'value' => $kurunWaktu],
                    ['label' => 'Lokasi Tujuan', 'field_key' => 'ringkasan_lokasi_tujuan', 'value' => $lokasiTujuan],
                ],
            ],
        ];

        $isDraft = ((string) ($ba['status'] ?? 'draft')) === ArsipPemindahanModel::STATUS_DRAFT;

        return [
            'title' => 'Berita Acara Pemindahan Arsip Inaktif',
            'back_url' => AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $idPemindahan),
            'orientation' => 'portrait',
            'can_edit' => $isDraft,
            'partial' => 'arsip/doc_ba_pemindahan',
            'meta' => $meta,
            'fields' => $fields,
            'sections' => $sections,
            'source_data' => [
                'meta' => $meta,
                'fields' => $fields,
                'berkas_ids' => array_map(static fn (array $b): int => (int) $b['id_berkas'], $ba['berkas']),
            ],
            'extra' => [
                'pemindahan' => $ba,
                'berkas' => $ba['berkas'],
                'summary' => [
                    'jumlah_berkas' => $jumlahBerkas,
                    'total_item' => $totalItem,
                    'total_lembar' => $totalLembar,
                    'kurun_waktu' => $kurunWaktu,
                    'lokasi_tujuan' => $lokasiTujuan,
                ],
            ],
        ];
    }
}
