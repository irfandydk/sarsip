<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PejabatModel')) {
    require_once $sarsipRoot . '/models/PejabatModel.php';
}
if (!class_exists('PengadaanCalculationService')) {
    require_once $sarsipRoot . '/services/PengadaanCalculationService.php';
}
if (!class_exists('PengadaanPenomoranService')) {
    require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
}

/**
 * Aturan bisnis dokumen per kategori pengadaan, metode pemilihan, dan bentuk kontrak
 * (Perpres 16/2018 jo. 12/2021 jo. 46/2025; Peraturan LKPP Nomor 3 Tahun 2026).
 */
final class PengadaanKategoriService
{
    public const DEFAULT_KATEGORI = 'jasa_lainnya';
    public const DEFAULT_METODE = 'pengadaan_langsung';

    public const KATEGORI = [
        'barang' => 'Pengadaan Barang',
        'konstruksi' => 'Pekerjaan Konstruksi',
        'konsultansi' => 'Jasa Konsultansi',
        'jasa_lainnya' => 'Jasa Lainnya',
    ];

    public const METODE = [
        'pengadaan_langsung' => 'Pengadaan Langsung',
        'penunjukan_langsung' => 'Penunjukan Langsung',
        'tender_cepat' => 'Tender Cepat',
        'tender' => 'Tender',
        'seleksi' => 'Seleksi',
        'e_purchasing' => 'E-purchasing',
    ];

    public const BENTUK = [
        'KWT' => 'Kuitansi',
        'SPK' => 'Surat Perintah Kerja (SPK)',
        'PERJ' => 'Surat Perjanjian',
        'SP' => 'Surat/Bukti Pesanan',
    ];

    public const BATAS_SPK = [
        'barang' => 200000000,
        'konstruksi' => 400000000,
        'konsultansi' => 100000000,
        'jasa_lainnya' => 200000000,
    ];

    /**
     * Batas nilai kewenangan Pejabat Pengadaan untuk Penunjukan Langsung
     * (Lamp. I & II angka 1.4.b.2 Peraturan LKPP No. 3/2026; di atas batas ini oleh Pokja Pemilihan).
     */
    public const BATAS_PENUNJUKAN_PP = [
        'barang' => 200000000,
        'konstruksi' => 200000000,
        'konsultansi' => 100000000,
        'jasa_lainnya' => 200000000,
    ];

    public const BATAS_KUITANSI_MIN = 10000000;
    public const BATAS_KUITANSI_MAX = 50000000;

    public const BATAS_SPK_MIN = [
        'barang' => self::BATAS_KUITANSI_MAX,
        'jasa_lainnya' => self::BATAS_KUITANSI_MAX,
    ];

    public const MASA_PEMELIHARAAN_DEFAULT = 180;

    public const KATEGORI_KUITANSI = [
        'barang' => 'Pengadaan Barang',
        'jasa_lainnya' => 'Jasa Lainnya',
    ];

    public const METODE_KUITANSI = [
        'pengadaan_langsung' => 'Pengadaan Langsung',
    ];

    public const KODE_KONTRAK = ['KWT', 'SPK', 'SP', 'PERJ'];

    /**
     * @param array<string, mixed> $k
     */
    public static function kategori(array $k): string
    {
        $kat = (string) ($k['kategori_pengadaan'] ?? '');
        return isset(self::KATEGORI[$kat]) ? $kat : self::DEFAULT_KATEGORI;
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function metode(array $k): string
    {
        $met = (string) ($k['metode_pemilihan'] ?? '');
        return isset(self::METODE[$met]) ? $met : self::DEFAULT_METODE;
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function labelKategori(array $k): string
    {
        return self::KATEGORI[self::kategori($k)];
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function labelMetode(array $k): string
    {
        return self::METODE[self::metode($k)];
    }

    /**
     * @return array<string, string>
     */
    public static function metodeBerlaku(string $kategori): array
    {
        $kode = $kategori === 'konsultansi'
            ? ['pengadaan_langsung', 'penunjukan_langsung', 'seleksi', 'e_purchasing']
            : ['pengadaan_langsung', 'penunjukan_langsung', 'tender_cepat', 'tender', 'e_purchasing'];

        return array_intersect_key(self::METODE, array_flip($kode));
    }

    /**
     * @return array<string, string>
     */
    public static function jenisKontrakBerlaku(string $kategori, ?string $metode = null): array
    {
        if ($kategori === 'konsultansi') {
            return [
                'Lumsum' => 'Lumsum (Output pasti)',
                'Waktu Penugasan' => 'Waktu Penugasan (Time based)',
                'Kontrak Payung' => 'Kontrak Payung',
                'Kontrak Berbasis Kinerja' => 'Kontrak Berbasis Kinerja',
            ];
        }
        if ($kategori === 'konstruksi') {
            $opts = [
                'Lumsum' => 'Lumsum (Output pasti)',
                'Harga Satuan' => 'Harga Satuan (Kuantitas estimasi)',
                'Gabungan Lumsum dan Harga Satuan' => 'Gabungan Lumsum & Harga Satuan',
                'Terima Jadi (Turnkey)' => 'Terima Jadi (Turnkey)',
                'Modifikasi Putar Kunci' => 'Modifikasi Putar Kunci',
                'Kontrak Payung' => 'Kontrak Payung',
                'Kontrak Berbasis Kinerja' => 'Kontrak Berbasis Kinerja',
            ];
            // Lamp. II 2.3.3.1.c PerLKPP 3/2026: Gabungan dikecualikan untuk Pengadaan Langsung Konstruksi.
            if ($metode === 'pengadaan_langsung') {
                unset($opts['Gabungan Lumsum dan Harga Satuan']);
            }
            return $opts;
        }
        return [
            'Lumsum' => 'Lumsum (Output pasti)',
            'Harga Satuan' => 'Harga Satuan (Kuantitas estimasi)',
            'Gabungan Lumsum dan Harga Satuan' => 'Gabungan Lumsum & Harga Satuan',
            'Kontrak Payung' => 'Kontrak Payung',
            'Kontrak Berbasis Kinerja' => 'Kontrak Berbasis Kinerja',
        ];
    }

    /**
     * @return array<string, array{label: string, metode: array<string, string>, jenis: array<string, string>, batas: int}>
     */
    public static function petaForm(): array
    {
        $peta = [];
        foreach (self::KATEGORI as $kat => $label) {
            $peta[$kat] = [
                'label' => $label,
                'metode' => self::metodeBerlaku($kat),
                'jenis' => self::jenisKontrakBerlaku($kat),
                'batas' => self::BATAS_SPK[$kat],
            ];
        }
        return $peta;
    }

    /**
     * @return list<string>
     */
    public static function validasi(string $kategori, string $metode, string $jenisKontrak, ?int $masaPemeliharaan): array
    {
        $err = [];
        if (!isset(self::KATEGORI[$kategori])) {
            $err[] = 'Kategori pengadaan tidak valid.';
            return $err;
        }
        if (!isset(self::metodeBerlaku($kategori)[$metode])) {
            $err[] = 'Metode pemilihan tidak sesuai untuk kategori ' . self::KATEGORI[$kategori] . '.';
        }
        if (!isset(self::jenisKontrakBerlaku($kategori, $metode)[$jenisKontrak])) {
            if ($kategori === 'konstruksi' && $metode === 'pengadaan_langsung' && $jenisKontrak === 'Gabungan Lumsum dan Harga Satuan') {
                $err[] = 'Jenis kontrak Gabungan Lumsum & Harga Satuan tidak diperbolehkan untuk Pengadaan Langsung Pekerjaan Konstruksi (Lamp. II 2.3.3.1.c PerLKPP 3/2026).';
            } else {
                $err[] = 'Jenis kontrak "' . $jenisKontrak . '" tidak berlaku untuk kategori ' . self::KATEGORI[$kategori] . '.';
            }
        }
        if ($kategori === 'konstruksi' && ($masaPemeliharaan === null || $masaPemeliharaan < 1)) {
            $err[] = 'Masa pemeliharaan wajib diisi (hari kalender) untuk Pekerjaan Konstruksi.';
        }
        return $err;
    }

    /**
     * @return list<string>
     */
    public static function validasiKuitansi(string $kategori, string $metode, float $nilaiKontrak): array
    {
        $err = [];
        if (!isset(self::KATEGORI_KUITANSI[$kategori])) {
            $err[] = 'Bentuk kontrak Kuitansi hanya berlaku untuk Pengadaan Barang atau Jasa Lainnya (Pasal 28 ayat 3 Perpres 16/2018 jo. 46/2025).';
        }
        if (!isset(self::METODE_KUITANSI[$metode])) {
            $err[] = 'Metode pemilihan untuk Kuitansi hanya Pengadaan Langsung; E-purchasing menggunakan Surat/Bukti Pesanan (Pasal 28 ayat 6 Perpres 46/2025).';
        }
        if ($nilaiKontrak <= 0.0) {
            $err[] = 'Nilai transaksi Kuitansi harus lebih besar dari Rp 0.';
        } elseif ($nilaiKontrak > self::BATAS_KUITANSI_MAX) {
            $err[] = 'Nilai transaksi Kuitansi tidak boleh melebihi Rp. ' . number_format(self::BATAS_KUITANSI_MAX, 0, ',', '.') . ' (di atas Rp. 50.000.000 wajib menggunakan Surat Perintah Kerja / SPK).';
        }
        return $err;
    }

    /**
     * @return list<string>
     */
    public static function validasiTanggalKuitansi(string $tglKuitansi, string $tglMulai, string $tglSelesai, ?string $tglBast = null): array
    {
        if ($tglMulai === '' || $tglSelesai === '') {
            return ['Tanggal mulai pesanan dan tanggal selesai / serah terima wajib diisi untuk Transaksi Kuitansi.'];
        }
        $tsKwt = strtotime($tglKuitansi);
        $tsMulai = strtotime($tglMulai);
        if ($tsKwt === false || $tsMulai === false) {
            return [];
        }
        $tsBast = ($tglBast !== null && $tglBast !== '') ? strtotime($tglBast) : false;
        if ($tsKwt < $tsMulai) {
            return ['Tanggal Kuitansi tidak boleh lebih awal dari tanggal mulai pesanan: Kuitansi ditandatangani penyedia setelah barang/jasa diserahterimakan.'];
        }
        if ($tsBast !== false && $tsKwt < $tsBast) {
            return ['Tanggal Kuitansi tidak boleh lebih awal dari tanggal BAST yang telah ditandatangani (' . date('d-m-Y', $tsBast) . ').'];
        }
        if (date('Y', $tsKwt) !== date('Y', $tsMulai)) {
            return ['Tanggal Kuitansi harus berada dalam tahun anggaran yang sama dengan pesanan (' . date('Y', $tsMulai) . ').'];
        }
        return [];
    }

    /**
     * Daftar kandidat pejabat PPK/KPA dari PejabatModel.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function daftarPpk(int $idTetap = 0, ?PDO $pdo = null): array
    {
        return (new PejabatModel($pdo ?? Database::pdo()))->findPpkCandidates($idTetap);
    }

    /**
     * @param array<string, mixed> $p
     */
    public static function labelPpk(array $p): string
    {
        $peran = (string) ($p['jabatan_pengelola_keuangan'] ?? '');
        $nama = (string) ($p['nama_lengkap'] ?? '');
        return $nama . match (true) {
            $peran === 'Pejabat Pembuat Komitmen' => '',
            $peran === 'Kuasa Pengguna Anggaran' => ' (KPA merangkap PPK)',
            default => ' (' . ($peran !== '' ? $peran : 'tanpa peran') . ' — bukan PPK)',
        };
    }

    /**
     * Daftar bentuk kontrak yang diizinkan (elemen pertama = rekomendasi default).
     * PerLKPP 3/2026 Lamp. I 2.3.4.c.3: SPK dapat digunakan untuk B/JL s.d. Rp50 jt
     * apabila bukti pembelian/kuitansi dinilai tidak mencukupi kebutuhan para pihak.
     *
     * @return list<string>
     */
    public static function bentukDiizinkan(string $kategori, string $metode, float $nilai): array
    {
        if ($metode === 'e_purchasing') {
            return ['SP'];
        }
        if (!isset(self::KATEGORI[$kategori])) {
            return [];
        }
        if (isset(self::BATAS_SPK_MIN[$kategori]) && $nilai > 0.0 && $nilai <= self::BATAS_SPK_MIN[$kategori]) {
            return isset(self::METODE_KUITANSI[$metode]) ? ['KWT', 'SPK'] : ['SPK'];
        }
        return [$nilai > self::BATAS_SPK[$kategori] ? 'PERJ' : 'SPK'];
    }

    public static function bentukBerlaku(string $kategori, string $metode, float $nilai): ?string
    {
        $diizinkan = self::bentukDiizinkan($kategori, $metode, $nilai);
        return $diizinkan[0] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function validasiBentuk(string $bentuk, string $kategori, string $metode, float $nilai): array
    {
        if ($metode === 'pengadaan_langsung' && isset(self::BATAS_SPK[$kategori]) && $nilai > self::BATAS_SPK[$kategori]) {
            return ['Nilai kontrak melebihi batas Pengadaan Langsung untuk kategori ini (maksimal Rp ' . number_format(self::BATAS_SPK[$kategori], 0, ',', '.') . '). Gunakan metode pemilihan lain atau pecah paket.'];
        }
        $diizinkan = self::bentukDiizinkan($kategori, $metode, $nilai);
        if ($diizinkan === []) {
            return ['Kategori pengadaan tidak valid untuk penentuan bentuk kontrak.'];
        }
        if (!in_array($bentuk, $diizinkan, true)) {
            $labelSah = implode(' atau ', array_map(static fn (string $k): string => self::BENTUK[$k] ?? $k, $diizinkan));
            return ['Bentuk kontrak yang sah untuk kategori, metode, dan nilai ini adalah ' . $labelSah . ' (Pasal 28 Perpres 46/2025 & PerLKPP 3/2026).'];
        }
        return [];
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function isKuitansi(array $k): bool
    {
        $bentuk = strtoupper(trim((string) ($k['bentuk_kontrak'] ?? '')));
        if ($bentuk === 'KWT') {
            return true;
        }
        if (in_array($bentuk, ['SPK', 'PERJ', 'SP'], true)) {
            return false;
        }
        $nomor = strtoupper(trim((string) ($k['nomor_kontrak'] ?? '')));
        return str_starts_with($nomor, 'KWT-');
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function isSuratPesanan(array $k): bool
    {
        $bentuk = strtoupper(trim((string) ($k['bentuk_kontrak'] ?? '')));
        return $bentuk === 'SP' || ($bentuk === '' && ($k['metode_pemilihan'] ?? '') === 'e_purchasing');
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function isSuratPerjanjian(array $k): bool
    {
        if (self::isKuitansi($k) || self::isSuratPesanan($k)) {
            return false;
        }
        $bentuk = strtoupper(trim((string) ($k['bentuk_kontrak'] ?? '')));
        if ($bentuk === 'PERJ') {
            return true;
        }
        return (float) ($k['nilai_kontrak'] ?? 0) > self::BATAS_SPK[self::kategori($k)];
    }

    public static function isKodeKontrak(string $kode): bool
    {
        return in_array(strtoupper(trim($kode)), self::KODE_KONTRAK, true);
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function kodeKontrak(array $k): string
    {
        if (self::isKuitansi($k)) {
            return 'KWT';
        }
        if (self::isSuratPesanan($k)) {
            return 'SP';
        }
        return self::isSuratPerjanjian($k) ? 'PERJ' : 'SPK';
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function sebutanKontrak(array $k): string
    {
        if (self::isKuitansi($k)) {
            return 'Kuitansi';
        }
        if (self::isSuratPesanan($k)) {
            return 'Surat/Bukti Pesanan';
        }
        return self::isSuratPerjanjian($k) ? 'Surat Perjanjian' : 'Surat Perintah Kerja (SPK)';
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function singkatanKontrak(array $k): string
    {
        if (self::isKuitansi($k)) {
            return 'Kuitansi';
        }
        if (self::isSuratPesanan($k)) {
            return 'Surat Pesanan';
        }
        return self::isSuratPerjanjian($k) ? 'Surat Perjanjian' : 'SPK';
    }

    /**
     * Apakah dokumen pemilihan (UPL/BAKN/BAHPL) diterbitkan Pejabat Pengadaan.
     * PerLKPP 3/2026 Lamp. I & II 1.4.b.2 vs 1.4.c.4:
     *  - Pengadaan Langsung -> Pejabat Pengadaan.
     *  - Penunjukan Langsung -> Pejabat Pengadaan hanya s.d. Rp200 jt (B/JL/Konstruksi) atau Rp100 jt (Konsultansi);
     *    di atas batas tersebut oleh Pokja Pemilihan.
     *
     * @param array<string, mixed> $k
     */
    public static function adaPemilihanLangsung(array $k): bool
    {
        $met = self::metode($k);
        if ($met === 'pengadaan_langsung') {
            return true;
        }
        if ($met === 'penunjukan_langsung') {
            $nilai = (float) ($k['nilai_kontrak'] ?? 0);
            $batas = self::BATAS_PENUNJUKAN_PP[self::kategori($k)] ?? 200000000;
            return $nilai <= 0.0 || $nilai <= $batas;
        }
        return false;
    }

    /**
     * Pengadaan Barang (non-Kuitansi) menggunakan Surat Perintah Pengiriman (SPP) (Lamp. I 6.5.2 PerLKPP 3/2026).
     *
     * @param array<string, mixed> $k
     */
    public static function adaSpp(array $k): bool
    {
        if (self::isKuitansi($k)) {
            return false;
        }
        return self::kategori($k) === 'barang';
    }

    /**
     * BAST PPK kepada PA/KPA sebagai dasar pencatatan aset/BMN (Lamp. I 7.1.2 / Lamp. II 7.4 PerLKPP 3/2026).
     *
     * @param array<string, mixed> $k
     */
    public static function adaBastKpa(array $k): bool
    {
        return !self::isKuitansi($k);
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function adaSpmk(array $k): bool
    {
        if (self::isKuitansi($k)) {
            return false;
        }
        return self::kategori($k) !== 'barang';
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function adaLaporan(array $k): bool
    {
        return self::kategori($k) !== 'konsultansi';
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function adaFho(array $k): bool
    {
        if (self::isKuitansi($k)) {
            return false;
        }
        return self::kategori($k) === 'konstruksi';
    }

    /**
     * @param array<string, mixed> $k
     * @return list<string>
     */
    public static function dokumenPokok(array $k): array
    {
        $nilai = (float) ($k['nilai_kontrak'] ?? 0);
        // Lamp. I & II 2.2.2 PerLKPP 3/2026: HPS dikecualikan untuk nilai s.d. Rp10 juta.
        $skipHps = ($nilai > 0.0 && $nilai <= self::BATAS_KUITANSI_MIN);

        if (self::isKuitansi($k)) {
            return $skipHps ? ['KAK', 'SPES', 'KWT'] : ['KAK', 'HPS', 'SPES', 'KWT'];
        }

        $kat = self::kategori($k);
        if (self::isSuratPesanan($k)) {
            $kode = ['KAK'];
        } else {
            $kode = $skipHps ? ['KAK'] : ['KAK', 'HPS'];
            if (self::adaPemilihanLangsung($k)) {
                array_push($kode, 'UPL', 'BAKN', 'BAHPL');
            }
            array_push($kode, 'SPPBJ', self::kodeKontrak($k), 'SSUK', 'SSKK');
        }
        if (self::adaSpp($k)) {
            $kode[] = 'SPP';
        }
        if (self::adaSpmk($k)) {
            $kode[] = 'SPMK';
        }
        if ($kat === 'konstruksi') {
            $kode[] = 'BAPLK';
        }
        if (in_array($kat, ['konstruksi', 'konsultansi'], true)) {
            $kode[] = 'BARP';
        }
        return $kode;
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function jumlahPokokBernomor(array $k): int
    {
        return count(array_filter(
            self::dokumenPokok($k),
            [PengadaanPenomoranService::class, 'isNumberedDocument']
        ));
    }

    /**
     * @return list<string>
     */
    public static function dokumenTahap(): array
    {
        return ['BAPP', 'BAST', 'BAP'];
    }

    /**
     * @param array<string, mixed> $k
     * @return list<string>
     */
    public static function dokumenSekaligus(array $k): array
    {
        if (self::isKuitansi($k)) {
            $nilai = (float) ($k['nilai_kontrak'] ?? 0);
            $skipHps = ($nilai > 0.0 && $nilai <= self::BATAS_KUITANSI_MIN);
            return $skipHps
                ? ['KAK', 'SPES', 'BAPP', 'BAST', 'KWT', 'BAP']
                : ['KAK', 'HPS', 'SPES', 'BAPP', 'BAST', 'KWT', 'BAP'];
        }

        $kode = array_merge(self::dokumenPokok($k), self::dokumenTahap());
        if (self::adaBastKpa($k)) {
            $kode[] = 'BAST_KPA';
        }
        if (self::adaFho($k)) {
            $kode[] = 'BASTA';
        }
        return $kode;
    }

    /**
     * @param array<string, mixed> $k
     * @return list<string>
     */
    public static function dokumenUtamaTermin(array $k): array
    {
        $kode = self::dokumenPokok($k);
        if (self::adaBastKpa($k)) {
            $kode[] = 'BAST_KPA';
        }
        if (self::adaFho($k)) {
            $kode[] = 'BASTA';
        }
        return $kode;
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function kodeBerlaku(array $k, string $kode): bool
    {
        $kode = strtoupper(trim($kode));
        if (preg_match('/^(BAPP|BAST|BAP|LPP)_(\d+)$/', $kode, $m)) {
            if (self::isKuitansi($k)) {
                return false;
            }
            if (($k['cara_pembayaran'] ?? 'sekaligus') !== 'termin') {
                return false;
            }
            $terminKe = (int) $m[2];
            $jumlahTermin = max(1, (int) ($k['jumlah_termin'] ?? 1));
            if ($terminKe < 1 || $terminKe > $jumlahTermin) {
                return false;
            }
            return $m[1] !== 'LPP' || self::adaLaporan($k);
        }
        if ($kode === 'LPP') {
            return self::adaLaporan($k);
        }
        return in_array($kode, self::dokumenSekaligus($k), true);
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function namaDokumen(string $kodeDasar, array $k, string $fallback = '', bool $tahapAkhir = true): string
    {
        $kat = self::kategori($k);
        $penunjukan = self::metode($k) === 'penunjukan_langsung';
        return match (strtoupper(trim($kodeDasar))) {
            'UPL' => $penunjukan ? 'Undangan Penunjukan Langsung' : 'Undangan Pengadaan Langsung',
            'SPES' => 'Surat Pesanan Barang/Jasa',
            'BAHPL' => $penunjukan ? 'Berita Acara Hasil Penunjukan Langsung' : 'Berita Acara Hasil Pengadaan Langsung',
            'SPK' => 'Surat Perintah Kerja',
            'PERJ' => 'Surat Perjanjian',
            'KWT' => 'Kuitansi Pengadaan Barang/Jasa',
            'SSUK' => 'Syarat-Syarat Umum Kontrak (Lampiran ' . self::singkatanKontrak($k) . ')',
            'SSKK' => 'Syarat-Syarat Khusus Kontrak (Lampiran ' . self::singkatanKontrak($k) . ')',
            'SPP' => 'Surat Perintah Pengiriman',
            'BAPLK' => 'Berita Acara Penyerahan Lokasi Kerja',
            'BARP' => 'Berita Acara Rapat Persiapan Pelaksanaan Kontrak',
            'BAPP' => match ($kat) {
                'barang' => 'Berita Acara Pemeriksaan Barang',
                'konsultansi' => 'Berita Acara Penerimaan Laporan Pekerjaan',
                default => 'Berita Acara Prestasi Pekerjaan',
            },
            'BAST' => match ($kat) {
                'barang' => 'Berita Acara Serah Terima Barang',
                'konstruksi' => $tahapAkhir ? 'Berita Acara Serah Terima Pertama Pekerjaan' : 'Berita Acara Serah Terima Sebagian Pekerjaan',
                default => 'Berita Acara Serah Terima',
            },
            'BAST_KPA' => 'Berita Acara Serah Terima Hasil Pekerjaan (PPK kepada KPA)',
            'BASTA' => 'Berita Acara Serah Terima Akhir Pekerjaan',
            'BAP' => 'Berita Acara Pembayaran',
            default => $fallback !== '' ? $fallback : strtoupper(trim($kodeDasar)),
        };
    }

    /**
     * @param array<string, mixed> $k
     */
    public static function singkatanDokumen(string $kodeDasar, array $k, bool $tahapAkhir = true): string
    {
        $kat = self::kategori($k);
        $penunjukan = self::metode($k) === 'penunjukan_langsung';
        return match (strtoupper(trim($kodeDasar))) {
            'UPL' => $penunjukan ? 'UPenL' : 'UPL',
            'SPES' => 'SPES',
            'KWT' => 'KWT',
            'BAHPL' => $penunjukan ? 'BAHPenL' : 'BAHPL',
            'BAPP' => match ($kat) {
                'barang' => 'BAPB',
                'konsultansi' => 'BAPL',
                default => 'BAPP',
            },
            'BAST' => ($kat === 'konstruksi' && $tahapAkhir) ? 'PHO' : 'BAST',
            'BAST_KPA' => 'BAST-KPA',
            'BASTA' => 'FHO',
            default => strtoupper(trim($kodeDasar)),
        };
    }

    /**
     * Token dinamis berbasis kategori/metode/bentuk kontrak (format kanonis huruf kecil {{...}}).
     *
     * @param array<string, mixed> $k
     * @return array<string, string>
     */
    public static function variabel(array $k): array
    {
        $kat = self::kategori($k);
        $met = self::metode($k);
        $kuitansi = self::isKuitansi($k);
        $langsung = self::adaPemilihanLangsung($k);
        $singkatHasil = self::singkatanDokumen('BAHPL', $k);
        $namaHasil = self::namaDokumen('BAHPL', $k);

        $dasarSppbj = $langsung
            ? "{$namaHasil} ({$singkatHasil}) Nomor {{nomor_bahpl}} tanggal {{tgl_bahpl}}"
            : ($met === 'e_purchasing'
                ? 'hasil pemilihan Penyedia melalui E-purchasing (Katalog Elektronik)'
                : 'Berita Acara Hasil Pemilihan (BAHP) Pokja Pemilihan melalui metode ' . self::METODE[$met]);

        $pemeliharaan = (int) ($k['masa_pemeliharaan'] ?? 0);
        $dasar = [];
        foreach (self::dasarKontrak($k) as $i => $baris) {
            $dasar[] = ($i + 1) . '. ' . $baris;
        }

        $judulUndangan = $kuitansi ? 'Pesanan Barang/Jasa' : self::namaDokumen('UPL', $k);
        $singkatUndangan = $kuitansi ? self::singkatanDokumen('SPES', $k) : self::singkatanDokumen('UPL', $k);

        return [
            'dasar_kontrak' => implode("\n", $dasar),
            'kak_dasar_mulai' => self::adaSpmk($k)
                ? 'diterbitkannya Surat Perintah Mulai Kerja (SPMK)'
                : (self::adaSpp($k)
                    ? 'ditandatanganinya Surat Perintah Pengiriman (SPP)'
                    : ($kuitansi || self::isSuratPesanan($k) ? 'diterbitkannya Surat Pesanan' : 'ditandatanganinya ' . self::sebutanKontrak($k))),
            'kak_dokumen_kontrak' => match (true) {
                $kuitansi => 'Salinan Surat Pesanan (SPES)',
                self::isSuratPesanan($k) => 'Salinan Surat/Bukti Pesanan dari e-Katalog' . (self::adaSpp($k) ? ' dan Surat Perintah Pengiriman (SPP)' : ''),
                default => 'Salinan ' . self::sebutanKontrak($k) . (self::adaSpmk($k) ? ' dan Surat Perintah Mulai Kerja (SPMK)' : (self::adaSpp($k) ? ' dan Surat Perintah Pengiriman (SPP)' : '')),
            },
            'kategori_pengadaan' => self::KATEGORI[$kat],
            'jenis_pengadaan' => self::KATEGORI[$kat],
            'jenis_pengadaan_upper' => strtoupper(self::KATEGORI[$kat]),
            'metode_pemilihan' => self::METODE[$met],
            'jenis_kontrak' => (string) ($k['jenis_kontrak'] ?? 'Lumsum'),
            'bentuk_kontrak' => self::sebutanKontrak($k),
            'sebutan_kontrak' => self::sebutanKontrak($k),
            'singkatan_kontrak' => self::singkatanKontrak($k),
            'judul_undangan' => $judulUndangan,
            'singkatan_undangan' => $singkatUndangan,
            'judul_hasil_pemilihan' => $namaHasil,
            'judul_hasil_pemilihan_upper' => strtoupper($namaHasil),
            'singkatan_hasil_pemilihan' => $singkatHasil,
            'judul_bapp' => self::namaDokumen('BAPP', $k),
            'singkatan_bapp' => self::singkatanDokumen('BAPP', $k),
            'judul_bast' => self::namaDokumen('BAST', $k),
            'singkatan_bast' => self::singkatanDokumen('BAST', $k),
            'dasar_sppbj' => $dasarSppbj,
            'terbilang_waktu_pelaksanaan' => trim(PengadaanCalculationService::penyebut((int) ($k['waktu_pelaksanaan'] ?? 0))),
            'masa_pemeliharaan' => $pemeliharaan > 0 ? (string) $pemeliharaan : '-',
            'terbilang_masa_pemeliharaan' => $pemeliharaan > 0 ? trim(PengadaanCalculationService::penyebut($pemeliharaan)) : '-',
        ];
    }

    /**
     * Baris dasar kontrak (rujukan dokumen hulu) memakai token kanonis huruf kecil {{...}}.
     *
     * @param array<string, mixed> $k
     * @return list<string>
     */
    public static function dasarKontrak(array $k): array
    {
        if (self::isKuitansi($k)) {
            return [
                'Surat Pesanan Barang/Jasa (SPES) Nomor {{nomor_spes}} tanggal {{tgl_spes}}',
                'Berita Acara Serah Terima (BAST) Nomor {{nomor_bast}} tanggal {{tgl_bast}}',
            ];
        }
        if (self::adaPemilihanLangsung($k)) {
            return [
                self::namaDokumen('UPL', $k) . ' (' . self::singkatanDokumen('UPL', $k) . ') Nomor {{nomor_upl}} tanggal {{tgl_upl}}',
                'Berita Acara Evaluasi, Klarifikasi dan Negosiasi Nomor {{nomor_bakn}} tanggal {{tgl_bakn}}',
                self::namaDokumen('BAHPL', $k) . ' (' . self::singkatanDokumen('BAHPL', $k) . ') Nomor {{nomor_bahpl}} tanggal {{tgl_bahpl}}',
                'Surat Penunjukan Penyedia Barang/Jasa (SPPBJ) Nomor {{nomor_sppbj}} tanggal {{tgl_sppbj}}',
            ];
        }
        $met = self::metode($k);
        return [
            $met === 'e_purchasing'
                ? 'Hasil pemilihan Penyedia melalui E-purchasing (Katalog Elektronik)'
                : 'Berita Acara Hasil Pemilihan (BAHP) Pokja Pemilihan melalui metode ' . self::METODE[$met],
            'Surat Penunjukan Penyedia Barang/Jasa (SPPBJ) Nomor {{nomor_sppbj}} tanggal {{tgl_sppbj}}',
        ];
    }
}
