<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}
if (!class_exists('PengadaanPenomoranService')) {
    require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
}
if (!class_exists('PengadaanTemplateModel')) {
    require_once $sarsipRoot . '/models/PengadaanTemplateModel.php';
}

/**
 * Panduan kelengkapan dokumen per kategori pengadaan.
 * Daftar dokumen diturunkan langsung dari PengadaanKategoriService & PengadaanPenomoranService
 * sehingga selalu sinkron dengan dokumen yang diterbitkan oleh sistem.
 */
final class PengadaanPanduanService
{
    /** @var list<string> */
    public const FASE = [
        'Persiapan',
        'Pemilihan',
        'Kontrak',
        'Pelaksanaan',
        'Serah Terima',
        'Pembayaran',
        'Pasca Serah Terima',
    ];

    /** @var array<string, string> */
    public const DEFINISI = [
        'barang' => 'Setiap benda, baik berwujud maupun tidak berwujud, bergerak maupun tidak bergerak, yang dapat diperdagangkan, dipakai, dipergunakan, atau dimanfaatkan oleh Pengguna Barang.',
        'konstruksi' => 'Keseluruhan atau sebagian kegiatan yang meliputi pembangunan, pengoperasian, pemeliharaan, pembongkaran, dan pembangunan kembali suatu bangunan.',
        'konsultansi' => 'Jasa layanan profesional yang membutuhkan keilmuan tertentu di berbagai bidang yang mengutamakan olah pikir (brainware).',
        'jasa_lainnya' => 'Jasa nonkonsultansi atau jasa yang membutuhkan peralatan, metodologi khusus, dan/atau keterampilan dalam sistem tata kelola yang telah dikenal luas di dunia usaha.',
    ];

    /** @var array<string, array{0: string, 1: string, 2: string}> */
    private const KETERANGAN = [
        'KAK' => ['Persiapan', 'PPK', 'Uraian kebutuhan, ruang lingkup, spesifikasi, dan keluaran pekerjaan.'],
        'HPS' => ['Persiapan', 'PPK', 'Perkiraan harga sebagai batas tertinggi penawaran dan alat menilai kewajaran harga.'],
        'UPL' => ['Pemilihan', 'Pejabat Pengadaan', 'Undangan kepada calon penyedia untuk menyampaikan penawaran.'],
        'SPES' => ['Pemilihan', 'Pejabat Pengadaan (atas perintah PPK) & Penyedia', 'Pemesanan barang/jasa kepada Penyedia pada pembelian/pembayaran langsung bentuk Kuitansi (> Rp 10 juta s.d. Rp 50 juta).'],
        'BAKN' => ['Pemilihan', 'Pejabat Pengadaan & Penyedia', 'Hasil evaluasi administrasi/teknis serta klarifikasi dan negosiasi harga.'],
        'BAHPL' => ['Pemilihan', 'Pejabat Pengadaan & Penyedia', 'Penetapan hasil pemilihan sebagai dasar penunjukan penyedia.'],
        'SPPBJ' => ['Kontrak', 'PPK', 'Penunjukan penyedia sebagai pelaksana pekerjaan.'],
        'KWT' => ['Kontrak', 'PPK & Penyedia', 'Kuitansi Pengadaan Barang/Jasa sebagai bentuk kontrak (> Rp 10 juta s.d. Rp 50 juta).'],
        'SPK' => ['Kontrak', 'PPK & Penyedia', 'Kontrak bentuk SPK beserta rincian harga dan syarat umum SPK.'],
        'PERJ' => ['Kontrak', 'PPK & Penyedia', 'Kontrak bentuk Surat Perjanjian beserta daftar kuantitas dan harga.'],
        'SSUK' => ['Kontrak', 'Lampiran kontrak', 'Syarat-syarat umum yang berlaku bagi para pihak.'],
        'SSKK' => ['Kontrak', 'Lampiran kontrak', 'Pengaturan khusus atas klausul SSUK untuk paket ini.'],
        'SPP' => ['Pelaksanaan', 'PPK (disetujui Penyedia)', 'Perintah pengiriman barang; disetujui Penyedia maks. 7 hari kalender sejak terbit.'],
        'SPMK' => ['Pelaksanaan', 'PPK (diterima Penyedia)', 'Perintah memulai pekerjaan; menandai tanggal mulai kerja.'],
        'BAPLK' => ['Pelaksanaan', 'PPK & Penyedia', 'Serah terima lokasi kerja setelah pemeriksaan lapangan bersama.'],
        'BARP' => ['Pelaksanaan', 'PPK & Penyedia', 'Kesepakatan rapat persiapan pelaksanaan kontrak (PCM).'],
        'BAPP' => ['Serah Terima', 'PPK & Penyedia', 'Pemeriksaan prestasi/hasil pekerjaan sebagai dasar serah terima dan pembayaran.'],
        'BAST' => ['Serah Terima', 'PPK & Penyedia', 'Serah terima hasil pekerjaan dari penyedia kepada PPK.'],
        'BAST_KPA' => ['Serah Terima', 'PPK & KPA', 'Serah terima hasil pekerjaan dari PPK kepada PA/KPA sebagai dasar pencatatan aset/BMN.'],
        'LPP' => ['Serah Terima', 'PPK (disetujui KPA)', 'Laporan pelaksanaan pekerjaan dengan lampiran dokumentasi foto.'],
        'BAP' => ['Pembayaran', 'PPK & Penyedia', 'Persetujuan pembayaran prestasi pekerjaan kepada penyedia.'],
        'BASTA' => ['Pasca Serah Terima', 'PPK & Penyedia', 'Serah terima akhir setelah masa pemeliharaan berakhir (FHO).'],
    ];

    /** @var array<string, string> */
    private const NAMA_DASAR = [
        'KAK' => 'Kerangka Acuan Kerja',
        'HPS' => 'Harga Perkiraan Sendiri',
        'BAKN' => 'Berita Acara Evaluasi, Klarifikasi, dan Negosiasi Teknis dan Harga',
        'SPP' => 'Surat Perintah Pengiriman',
        'SPMK' => 'Surat Perintah Mulai Kerja',
        'BAST_KPA' => 'Berita Acara Serah Terima Hasil Pekerjaan (PPK kepada KPA)',
        'LPP' => 'Laporan Pelaksanaan Pekerjaan',
    ];

    /**
     * @return array<string, mixed>
     */
    private static function contoh(string $kategori, array $ubah = []): array
    {
        return array_merge([
            'kategori_pengadaan' => isset(PengadaanKategoriService::KATEGORI[$kategori]) ? $kategori : 'barang',
            'metode_pemilihan' => 'pengadaan_langsung',
            'nilai_kontrak' => 0,
        ], $ubah);
    }

    public static function definisi(string $kategori): string
    {
        return self::DEFINISI[$kategori] ?? self::DEFINISI['barang'];
    }

    /**
     * Daftar kelengkapan dokumen berurutan sesuai alur fase untuk satu kategori pengadaan.
     *
     * @return list<array<string, mixed>>
     */
    public static function baris(string $kategori, ?PDO $pdo = null): array
    {
        $kat = isset(PengadaanKategoriService::KATEGORI[$kategori]) ? $kategori : 'barang';
        $k = self::contoh($kat);
        $perjanjian = self::contoh($kat, ['nilai_kontrak' => PengadaanKategoriService::BATAS_SPK[$kat] + 1]);
        $batas = 'Rp ' . number_format(PengadaanKategoriService::BATAS_SPK[$kat], 0, ',', '.');
        $mapping = PengadaanPenomoranService::getMapping();

        $kode = PengadaanKategoriService::dokumenSekaligus($k);
        $idxSpk = array_search('SPK', $kode, true);
        if ($idxSpk !== false) {
            array_splice($kode, (int) $idxSpk + 1, 0, ['PERJ']);
        }
        if (isset(PengadaanKategoriService::KATEGORI_KUITANSI[$kat])) {
            $idxUpl = array_search('UPL', $kode, true);
            if ($idxUpl !== false) {
                array_splice($kode, (int) $idxUpl + 1, 0, ['SPES']);
            }
            $idxSpk2 = array_search('SPK', $kode, true);
            if ($idxSpk2 !== false) {
                array_splice($kode, (int) $idxSpk2, 0, ['KWT']);
            }
        }
        if (PengadaanKategoriService::adaLaporan($k)) {
            $idxBap = array_search('BAP', $kode, true);
            if ($idxBap !== false) {
                array_splice($kode, (int) $idxBap, 0, ['LPP']);
            }
        }
        // Pastikan BAST_KPA berada pada fase Serah Terima (tepat setelah BAST, sebelum LPP/BAP)
        $idxBastKpa = array_search('BAST_KPA', $kode, true);
        $idxBast = array_search('BAST', $kode, true);
        if ($idxBastKpa !== false && $idxBast !== false && $idxBastKpa > $idxBast + 1) {
            array_splice($kode, (int) $idxBastKpa, 1);
            array_splice($kode, (int) $idxBast + 1, 0, ['BAST_KPA']);
        }

        $tplIndex = [];
        if ($pdo !== null) {
            try {
                $tplModel = new PengadaanTemplateModel($pdo);
                foreach ($kode as $kd) {
                    $tpl = $tplModel->findByKodeKategori($kd, $kat);
                    if (is_array($tpl)) {
                        $tplIndex[$kd] = [
                            'id_template' => (int) ($tpl['id_template'] ?? 0),
                            'kategori' => (string) ($tpl['kategori'] ?? 'jasa_lainnya'),
                        ];
                    }
                }
            } catch (Throwable) {
                // Keep empty template index when DB metadata unavailable
            }
        }

        $baris = [];
        foreach ($kode as $kd) {
            [$fase, $penerbit, $fungsi] = self::KETERANGAN[$kd] ?? ['Lainnya', '-', '-'];
            $syarat = match (true) {
                $kd === 'HPS' => 'Wajib untuk nilai di atas Rp 10.000.000 (dikecualikan untuk pagu s.d. Rp 10 juta — PerLKPP 3/2026).',
                $kd === 'SPES' => 'Khusus transaksi Kuitansi (s.d. Rp 50.000.000); menggantikan UPL, BAKN, dan BAHPL (pembelian/pembayaran langsung, PerLKPP 3/2026).',
                $kd === 'KWT' => 'Bentuk kontrak Kuitansi (s.d. Rp 50.000.000) untuk Barang / Jasa Lainnya (default PL).',
                in_array($kd, ['UPL', 'BAKN', 'BAHPL'], true) => 'Hanya Pengadaan Langsung, atau Penunjukan Langsung s.d. Rp 200 jt (B/JL/Konstruksi) / Rp 100 jt (Konsultansi); tidak berlaku untuk Kuitansi.',
                $kd === 'SPK' => "Nilai kontrak s.d. {$batas}" . (isset(PengadaanKategoriService::KATEGORI_KUITANSI[$kat]) ? ' (juga boleh dipakai s.d. Rp 50 jt bila Kuitansi belum memadai — Lamp. I 2.3.4.c.3 PerLKPP 3/2026).' : '.'),
                $kd === 'PERJ' => "Nilai kontrak di atas {$batas} (menggantikan SPK).",
                $kd === 'SSUK' => 'Bagian Syarat Umum SPK hanya dicetak untuk bentuk SPK.',
                $kd === 'SPP' => 'Khusus Pengadaan Barang (SPK/Perjanjian/SP); terbit maks. 14 hari kalender sejak Kontrak, disetujui Penyedia maks. 7 hari kalender.',
                $kd === 'BAST_KPA' => 'Serah terima dari PPK kepada PA/KPA sebagai dasar pencatatan aset/BMN (PerLKPP 3/2026).',
                in_array($kd, ['BAPP', 'BAST', 'BAP', 'LPP'], true) => 'Sekaligus: 1 berkas. Termin: 1 berkas per termin.',
                $kd === 'BASTA' => 'Terbit setelah masa pemeliharaan berakhir; setelah BAST Pertama (PHO) tahap terakhir.',
                default => 'Wajib.',
            };
            $kontrakAcuan = $kd === 'PERJ' ? $perjanjian : $k;
            $info = $mapping[$kd] ?? null;
            $bernomor = PengadaanPenomoranService::isNumberedDocument($kd);
            $jenis = (string) ($info['jenis'] ?? '-');
            $klas = (string) ($info['klasifikasi'] ?? '-');
            $tplInfo = $tplIndex[$kd] ?? null;

            $baris[] = [
                'kode' => $kd,
                'nama' => PengadaanKategoriService::namaDokumen($kd, $kontrakAcuan, self::NAMA_DASAR[$kd] ?? ($info['keterangan'] ?? $kd)),
                'singkatan' => PengadaanKategoriService::singkatanDokumen($kd, $kontrakAcuan),
                'fase' => $fase,
                'penerbit' => $penerbit,
                'fungsi' => $fungsi,
                'syarat' => $syarat,
                'bernomor' => $bernomor,
                'nama_jenis' => (string) ($info['nama_jenis'] ?? '-'),
                'jenis' => $jenis,
                'klasifikasi' => $klas,
                'pola_penomoran' => $bernomor ? "{$jenis}-001/{$klas}/XII/SARKDI-" . date('Y') : 'Tanpa nomor',
                'template_id' => $tplInfo['id_template'] ?? 0,
                'template_kategori' => $tplInfo['kategori'] ?? '',
            ];
        }

        return $baris;
    }

    /**
     * Ringkasan dokumen pemilihan hulu per metode pemilihan untuk satu kategori pengadaan.
     *
     * @return list<array{metode: string, hulu: string, catatan: string}>
     */
    public static function perMetode(string $kategori): array
    {
        $kat = isset(PengadaanKategoriService::KATEGORI[$kategori]) ? $kategori : 'barang';
        $hasil = [];
        foreach (PengadaanKategoriService::metodeBerlaku($kat) as $metode => $label) {
            $k = self::contoh($kat, ['metode_pemilihan' => $metode]);
            $hulu = array_values(array_intersect(PengadaanKategoriService::dokumenPokok($k), ['UPL', 'BAKN', 'BAHPL']));
            $hasil[] = [
                'metode' => $label,
                'hulu' => $hulu !== []
                    ? implode(', ', array_map(static fn (string $kd): string => PengadaanKategoriService::singkatanDokumen($kd, $k), $hulu))
                    : '—',
                'catatan' => $metode === 'penunjukan_langsung'
                    ? 's.d. Rp 200 jt (B/JL/Konstruksi) atau Rp 100 jt (Konsultansi) diterbitkan Pejabat Pengadaan; di atas batas tersebut oleh Pokja Pemilihan (SPSE).'
                    : ($hulu !== []
                        ? 'Dokumen pemilihan diterbitkan Pejabat Pengadaan melalui modul ini.'
                        : ($metode === 'e_purchasing'
                            ? 'Pemilihan melalui Katalog Elektronik; SPPBJ merujuk hasil E-purchasing.'
                            : 'Pemilihan oleh Pokja Pemilihan (SPSE); SPPBJ merujuk Berita Acara Hasil Pemilihan.')),
            ];
        }
        return $hasil;
    }

    /**
     * Target jumlah dokumen bernomor untuk kontrak sekaligus & termin N tahap (PL, bentuk SPK).
     *
     * @return array{sekaligus: int, termin: int}
     */
    public static function target(string $kategori, int $termin = 2): array
    {
        $kat = isset(PengadaanKategoriService::KATEGORI[$kategori]) ? $kategori : 'barang';
        $k = self::contoh($kat);
        return [
            'sekaligus' => PengadaanPenomoranService::calculateExpectedDocumentCount('sekaligus', 1, 8, $k),
            'termin' => PengadaanPenomoranService::calculateExpectedDocumentCount('termin', max(1, $termin), 8, $k),
        ];
    }
}
