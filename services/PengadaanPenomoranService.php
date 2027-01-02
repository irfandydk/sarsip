<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}
if (!class_exists('PenomoranModel')) {
    require_once $sarsipRoot . '/models/PenomoranModel.php';
}
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}
if (!class_exists('PengadaanCalculationService')) {
    require_once $sarsipRoot . '/services/PengadaanCalculationService.php';
}

/**
 * Layanan penomoran terpadu modul Pengadaan Barang & Jasa di atas penomoran_surat E-SAR (Cara A).
 */
final class PengadaanPenomoranService
{
    public const SQL_BERNOMOR = "nomor_dokumen IS NOT NULL AND TRIM(nomor_dokumen) <> ''";

    /**
     * Peta 20 kode dokumen pengadaan -> master_jenis_naskah & klasifikasi PK.3/2018 (Spec §5.4 verbatim).
     *
     * @var array<string, array{bernomor: bool, nama_jenis: string, jenis: string, klasifikasi: string, fase: string, urutan: int|float, offset: int|string, keterangan: string}>
     */
    public const MAPPING = [
        'KAK' => [
            'bernomor' => false,
            'nama_jenis' => '-',
            'jenis' => '-',
            'klasifikasi' => 'PL.04.02',
            'fase' => 'Persiapan',
            'urutan' => -1,
            'offset' => -10,
            'keterangan' => 'Kerangka Acuan Kerja (Perencanaan PPK)',
        ],
        'HPS' => [
            'bernomor' => false,
            'nama_jenis' => '-',
            'jenis' => '-',
            'klasifikasi' => 'PL.04.02',
            'fase' => 'Persiapan',
            'urutan' => 0,
            'offset' => -7,
            'keterangan' => 'Harga Perkiraan Sendiri (HPS)',
        ],
        'UPL' => [
            'bernomor' => true,
            'nama_jenis' => 'Surat Keluar',
            'jenis' => 'B',
            'klasifikasi' => 'PL.04.02',
            'fase' => 'Persiapan',
            'urutan' => 1,
            'offset' => -5,
            'keterangan' => 'Undangan Pengadaan Langsung',
        ],
        'SPES' => [
            'bernomor' => true,
            'nama_jenis' => 'Surat Pesanan',
            'jenis' => 'SPES',
            'klasifikasi' => 'PL.04.02',
            'fase' => 'Pemilihan',
            'urutan' => 1.5,
            'offset' => -5,
            'keterangan' => 'Surat Pesanan Barang/Jasa',
        ],
        'BAKN' => [
            'bernomor' => true,
            'nama_jenis' => 'Berita Acara Pengadaan',
            'jenis' => 'BA',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pemilihan',
            'urutan' => 2,
            'offset' => -3,
            'keterangan' => 'Berita Acara Evaluasi, Klarifikasi, dan Negosiasi Teknis/Harga',
        ],
        'BAHPL' => [
            'bernomor' => true,
            'nama_jenis' => 'Berita Acara Pengadaan',
            'jenis' => 'BA',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pemilihan',
            'urutan' => 3,
            'offset' => -2,
            'keterangan' => 'Berita Acara Hasil Pengadaan Langsung',
        ],
        'SPPBJ' => [
            'bernomor' => true,
            'nama_jenis' => 'SPPBJ',
            'jenis' => 'SPPBJ',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Kontrak',
            'urutan' => 4,
            'offset' => -1,
            'keterangan' => 'Surat Penunjukan Penyedia Barang/Jasa',
        ],
        'SPK' => [
            'bernomor' => true,
            'nama_jenis' => 'SPK',
            'jenis' => 'SPK',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Kontrak',
            'urutan' => 5,
            'offset' => 0,
            'keterangan' => 'Surat Perintah Kerja',
        ],
        'PERJ' => [
            'bernomor' => true,
            'nama_jenis' => 'Surat Perjanjian',
            'jenis' => 'PERJ',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Kontrak',
            'urutan' => 5,
            'offset' => 0,
            'keterangan' => 'Surat Perjanjian',
        ],
        'SSUK' => [
            'bernomor' => false,
            'nama_jenis' => '-',
            'jenis' => '-',
            'klasifikasi' => '-',
            'fase' => 'Kontrak',
            'urutan' => 6,
            'offset' => 0,
            'keterangan' => 'Syarat-Syarat Umum Kontrak (Lampiran I)',
        ],
        'SSKK' => [
            'bernomor' => false,
            'nama_jenis' => '-',
            'jenis' => '-',
            'klasifikasi' => '-',
            'fase' => 'Kontrak',
            'urutan' => 7,
            'offset' => 0,
            'keterangan' => 'Syarat-Syarat Khusus Kontrak (Lampiran II)',
        ],
        'SPP' => [
            'bernomor' => true,
            'nama_jenis' => 'Surat Perintah Pengiriman',
            'jenis' => 'SPP',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pelaksanaan',
            'urutan' => 8,
            'offset' => 'mulai',
            'keterangan' => 'Surat Perintah Pengiriman',
        ],
        'SPMK' => [
            'bernomor' => true,
            'nama_jenis' => 'SPMK',
            'jenis' => 'SPMK',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pelaksanaan',
            'urutan' => 8,
            'offset' => 'mulai',
            'keterangan' => 'Surat Perintah Mulai Kerja',
        ],
        'BAPLK' => [
            'bernomor' => true,
            'nama_jenis' => 'Berita Acara Pengadaan',
            'jenis' => 'BA',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pelaksanaan',
            'urutan' => 8.1,
            'offset' => 'mulai',
            'keterangan' => 'Berita Acara Penyerahan Lokasi Kerja',
        ],
        'BARP' => [
            'bernomor' => true,
            'nama_jenis' => 'Berita Acara Pengadaan',
            'jenis' => 'BA',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pelaksanaan',
            'urutan' => 8.2,
            'offset' => 'mulai+2',
            'keterangan' => 'Berita Acara Rapat Persiapan Pelaksanaan Kontrak',
        ],
        'BAPP' => [
            'bernomor' => true,
            'nama_jenis' => 'BAPP',
            'jenis' => 'BAPP',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Serah Terima',
            'urutan' => 9,
            'offset' => 'selesai',
            'keterangan' => 'Berita Acara Prestasi Pekerjaan',
        ],
        'BAST' => [
            'bernomor' => true,
            'nama_jenis' => 'BAST',
            'jenis' => 'BAST',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Serah Terima',
            'urutan' => 10,
            'offset' => 'selesai',
            'keterangan' => 'Berita Acara Serah Terima',
        ],
        'BAST_KPA' => [
            'bernomor' => true,
            'nama_jenis' => 'BAST',
            'jenis' => 'BAST',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Serah Terima',
            'urutan' => 10.2,
            'offset' => 'selesai',
            'keterangan' => 'Berita Acara Serah Terima Hasil Pekerjaan (PPK kepada KPA)',
        ],
        'KWT' => [
            'bernomor' => true,
            'nama_jenis' => 'Kuitansi Pengadaan',
            'jenis' => 'KWT',
            'klasifikasi' => 'KU.01.04',
            'fase' => 'Kontrak',
            'urutan' => 10.5,
            'offset' => 0,
            'keterangan' => 'Kuitansi Pengadaan Barang/Jasa',
        ],
        'BAP' => [
            'bernomor' => true,
            'nama_jenis' => 'BAP',
            'jenis' => 'BAP',
            'klasifikasi' => 'KU.01.04',
            'fase' => 'Pembayaran',
            'urutan' => 11,
            'offset' => 'selesai+2',
            'keterangan' => 'Berita Acara Pembayaran',
        ],
        'LPP' => [
            'bernomor' => false,
            'nama_jenis' => '-',
            'jenis' => '-',
            'klasifikasi' => '-',
            'fase' => 'Serah Terima',
            'urutan' => 89,
            'offset' => 'selesai',
            'keterangan' => 'Laporan Pelaksanaan Pekerjaan',
        ],
        'BASTA' => [
            'bernomor' => true,
            'nama_jenis' => 'BAST',
            'jenis' => 'BAST',
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Pasca Serah Terima',
            'urutan' => 90,
            'offset' => 'fho',
            'keterangan' => 'Berita Acara Serah Terima Akhir Pekerjaan (FHO)',
        ],
    ];

    /** @var list<string> */
    private const TUJUAN_REKANAN_CODES = ['UPL', 'SPES', 'SPPBJ', 'SPP'];

    private const STANDARD_NUMBER_PATTERN = '/^([A-Z]+)-(\d+)\/([^\/]+)\/([IVXLCDM]+)\/([A-Z0-9_\-]+)-(\d{4})$/i';

    /**
     * @return array<string, array{bernomor: bool, nama_jenis: string, jenis: string, klasifikasi: string, fase: string, urutan: int|float, offset: int|string, keterangan: string}>
     */
    public static function getMapping(): array
    {
        return self::MAPPING;
    }

    public static function isNumberedDocument(string $kodeDokumen): bool
    {
        $kd = strtoupper(trim($kodeDokumen));
        if (str_starts_with($kd, 'LPP')) {
            return false;
        }
        return !in_array($kd, ['SSUK', 'SSKK', 'KAK', 'HPS'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resolveDocInfo(string $kodeDokumen): array
    {
        $kodeDokumen = strtoupper(trim($kodeDokumen));
        $isNumbered = self::isNumberedDocument($kodeDokumen);

        if (preg_match('/^(BAPP|BAST|BAP|LPP)_(\d+)$/', $kodeDokumen, $m)) {
            $baseKode = $m[1];
            $terminKe = (int) $m[2];
            $romawiTermin = PengadaanCalculationService::angkaKeRomawi($terminKe);
            $labelTermin = "Termin {$romawiTermin}";
            $baseCfg = self::MAPPING[$baseKode];

            return [
                'kode_dokumen' => $kodeDokumen,
                'base_kode' => $baseKode,
                'is_termin' => true,
                'is_numbered' => $isNumbered,
                'termin_ke' => $terminKe,
                'romawi_termin' => $romawiTermin,
                'label_termin' => $labelTermin,
                'nama_jenis' => $baseCfg['nama_jenis'],
                'jenis' => $baseCfg['jenis'],
                'klasifikasi' => $baseCfg['klasifikasi'],
                'kode_klasifikasi' => $baseCfg['klasifikasi'],
                'fase' => $baseCfg['fase'],
                'urutan' => $baseCfg['urutan'] + ($terminKe - 1) * ($baseKode === 'LPP' ? 0.1 : 3),
                'offset' => $baseCfg['offset'],
                'keterangan' => $baseCfg['keterangan'] . " {$labelTermin}",
            ];
        }

        $baseCfg = self::MAPPING[$kodeDokumen] ?? [
            'bernomor' => $isNumbered,
            'nama_jenis' => $kodeDokumen,
            'jenis' => $kodeDokumen,
            'klasifikasi' => 'PL.04.03',
            'fase' => 'Lainnya',
            'urutan' => 99,
            'offset' => 0,
            'keterangan' => $kodeDokumen,
        ];

        return [
            'kode_dokumen' => $kodeDokumen,
            'base_kode' => $kodeDokumen,
            'is_termin' => false,
            'is_numbered' => $isNumbered,
            'termin_ke' => null,
            'romawi_termin' => '',
            'label_termin' => '',
            'nama_jenis' => $baseCfg['nama_jenis'],
            'jenis' => $baseCfg['jenis'],
            'klasifikasi' => $baseCfg['klasifikasi'],
            'kode_klasifikasi' => $baseCfg['klasifikasi'],
            'fase' => $baseCfg['fase'],
            'urutan' => $baseCfg['urutan'],
            'offset' => $baseCfg['offset'],
            'keterangan' => $baseCfg['keterangan'],
        ];
    }

    public static function parseStandardDate(?string $date, ?string $fallback = null): string
    {
        $fallback = ($fallback !== null && $fallback !== '') ? $fallback : date('Y-m-d');
        if ($date === null || trim($date) === '' || $date === '0000-00-00') {
            return $fallback;
        }

        $clean = trim($date);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $clean, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
            }
        }
        if (preg_match('/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/', $clean, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }
        }

        $ts = strtotime(str_replace('/', '-', $clean));
        if ($ts !== false && $ts > 0) {
            return date('Y-m-d', $ts);
        }

        return $fallback;
    }

    /** @var array<string, bool>|null */
    private static ?array $holidayDateCache = null;

    /**
     * @return array<string, bool>
     */
    private static function holidayDateSet(?PDO $pdo = null): array
    {
        if (self::$holidayDateCache !== null) {
            return self::$holidayDateCache;
        }
        $set = [];
        try {
            $db = $pdo ?? Database::pdo();
            $rows = $db->query("SELECT DATE(tanggal) FROM hari_libur")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rows as $d) {
                $clean = substr(trim((string) $d), 0, 10);
                if ($clean !== '' && $clean !== '0000-00-00') {
                    $set[$clean] = true;
                }
            }
        } catch (Throwable) {
            $set = [];
        }
        self::$holidayDateCache = $set;
        return $set;
    }

    /**
     * Geser tanggal ke hari kerja terdekat (menghindari Sabtu/Minggu dan hari_libur) (K4-M09).
     */
    public static function adjustToWorkingDay(int $ts, string $dir = 'backward', ?PDO $pdo = null): string
    {
        $holidays = self::holidayDateSet($pdo);
        for ($guard = 0; $guard < 90; $guard++) {
            $ymd = date('Y-m-d', $ts);
            $isWeekend = (int) date('N', $ts) >= 6;
            if (!$isWeekend && !isset($holidays[$ymd])) {
                break;
            }
            $ts = (int) strtotime($dir === 'forward' ? '+1 day' : '-1 day', $ts);
        }
        return date('Y-m-d', $ts);
    }

    public static function geserHariKerja(int $ts, int $hari, ?PDO $pdo = null): string
    {
        $holidays = self::holidayDateSet($pdo);
        $arah = $hari < 0 ? '-1 day' : '+1 day';
        for ($sisa = abs($hari); $sisa > 0;) {
            $ts = (int) strtotime($arah, $ts);
            if ((int) date('N', $ts) <= 5 && !isset($holidays[date('Y-m-d', $ts)])) {
                $sisa--;
            }
        }
        return date('Y-m-d', $ts);
    }

    /**
     * Reset cache hari libur (dipakai setelah CRUD hari_libur / pengujian).
     */
    public static function resetHolidayCache(): void
    {
        self::$holidayDateCache = null;
    }

    /**
     * Akhir masa pemeliharaan = tanggal PHO (BAST terakhir) + masa_pemeliharaan hari kalender.
     *
     * @param array<string, mixed> $kontrak
     */
    public static function akhirPemeliharaan(array $kontrak, ?PDO $pdo = null): string
    {
        $masa = max(0, (int) ($kontrak['masa_pemeliharaan'] ?? 0));
        $tglPho = null;

        if (!empty($kontrak['id_kontrak'])) {
            $db = $pdo ?? Database::pdo();
            $idKontrak = (int) $kontrak['id_kontrak'];
            if (($kontrak['cara_pembayaran'] ?? 'sekaligus') === 'termin') {
                $tStmt = $db->prepare('SELECT MAX(termin_ke) FROM pengadaan_kontrak_termin WHERE id_kontrak = ?');
                $tStmt->execute([$idKontrak]);
                $maxTermin = max(1, (int) ($tStmt->fetchColumn() ?: 1));
                $kodePho = 'BAST_' . $maxTermin;
            } else {
                $kodePho = 'BAST';
            }
            $dStmt = $db->prepare(
                'SELECT tanggal_dokumen FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? AND tanggal_dokumen IS NOT NULL LIMIT 1'
            );
            $dStmt->execute([$idKontrak, $kodePho]);
            $rawPho = (string) ($dStmt->fetchColumn() ?: '');
            if ($rawPho !== '' && !str_starts_with($rawPho, '0000')) {
                $tglPho = $rawPho;
            }
        }

        if ($tglPho === null) {
            $anchor = (string) (!empty($kontrak['tgl_selesai']) ? $kontrak['tgl_selesai'] : ($kontrak['tgl_mulai'] ?? date('Y-m-d')));
            $tglPho = self::adjustToWorkingDay((int) (strtotime($anchor) ?: time()), 'backward');
        }

        return date('Y-m-d', strtotime("+{$masa} days", (int) (strtotime($tglPho) ?: time())));
    }

    /**
     * @param array<string, mixed> $kontrak
     */
    public static function calculateDefaultDate(string $kodeDokumen, array $kontrak, ?PDO $pdo = null): string
    {
        $info = self::resolveDocInfo($kodeDokumen);
        $offset = $info['offset'];

        $tglKontrak = !empty($kontrak['tanggal_kontrak']) ? (string) $kontrak['tanggal_kontrak'] : date('Y-m-d');
        $tglMulai = !empty($kontrak['tgl_mulai']) ? (string) $kontrak['tgl_mulai'] : $tglKontrak;
        $tglSelesai = !empty($kontrak['tgl_selesai']) ? (string) $kontrak['tgl_selesai'] : $tglMulai;

        $isKuitansi = PengadaanKategoriService::isKuitansi($kontrak);
        if ($isKuitansi && empty($kontrak['tanggal_kontrak'])) {
            $tglKontrak = $tglSelesai;
        }
        if ($isKuitansi && !$info['is_termin'] && strtotime($tglKontrak) < strtotime($tglSelesai)) {
            $tglSelesai = max($tglMulai, $tglKontrak);
        }

        if ($info['is_termin']) {
            $terminKe = (int) $info['termin_ke'];
            $jumlahTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));

            if ($terminKe >= $jumlahTermin) {
                if ($info['base_kode'] === 'BAP') {
                    return self::adjustToWorkingDay((int) strtotime('+2 days', (int) strtotime($tglSelesai)), 'forward');
                }
                return self::adjustToWorkingDay((int) strtotime($tglSelesai), 'backward');
            }

            $tsMulai = (int) strtotime($tglMulai);
            $tsSelesai = (int) strtotime($tglSelesai);
            $diff = max(0, $tsSelesai - $tsMulai);
            $targetTs = $tsMulai + (int) ($diff * ($terminKe / $jumlahTermin));

            if ($info['base_kode'] === 'BAP') {
                return self::adjustToWorkingDay((int) strtotime('+2 days', $targetTs), 'forward');
            }
            return self::adjustToWorkingDay($targetTs, 'backward');
        }

        if ($offset === 'mulai') {
            $tglSpmk = self::adjustToWorkingDay((int) strtotime($tglMulai), 'backward');
            $tglSpk = date('Y-m-d', (int) strtotime($tglKontrak));
            return max($tglSpmk, $tglSpk);
        }
        if ($offset === 'mulai+2') {
            $tglSpmk = max(self::adjustToWorkingDay((int) strtotime($tglMulai), 'backward'), date('Y-m-d', (int) strtotime($tglKontrak)));
            $tgl = self::adjustToWorkingDay((int) strtotime('+2 days', (int) strtotime($tglSpmk)), 'forward');
            return min($tgl, max($tglSpmk, $tglSelesai));
        }
        if ($offset === 'fho') {
            return self::adjustToWorkingDay((int) strtotime(self::akhirPemeliharaan($kontrak, $pdo)), 'forward');
        }
        if ($offset === 'selesai') {
            return self::adjustToWorkingDay((int) strtotime($tglSelesai), 'backward');
        }
        if ($offset === 'selesai+2') {
            $tgl = self::adjustToWorkingDay((int) strtotime('+2 days', (int) strtotime($tglSelesai)), 'forward');
            return $isKuitansi ? max($tgl, self::adjustToWorkingDay((int) strtotime($tglKontrak), 'forward')) : $tgl;
        }
        if (is_int($offset)) {
            $tglJangkar = ($isKuitansi && $info['base_kode'] !== 'KWT') ? $tglMulai : $tglKontrak;
            if ($offset === 0) {
                return self::adjustToWorkingDay((int) strtotime($tglJangkar), 'backward');
            }
            return self::geserHariKerja((int) strtotime($tglJangkar), $offset);
        }

        return self::adjustToWorkingDay((int) strtotime($tglKontrak), 'backward');
    }

    /**
     * @param array<string, mixed>|null $kontrak
     */
    public static function calculateExpectedDocumentCount(string $caraPembayaran, int $jumlahTermin = 1, int $fallbackDefault = 8, ?array $kontrak = null): int
    {
        if ($kontrak !== null) {
            $pokok = PengadaanKategoriService::jumlahPokokBernomor($kontrak);
            $tahap = $caraPembayaran === 'termin' ? max(1, $jumlahTermin) * 3 : 3;
            $bastKpa = PengadaanKategoriService::adaBastKpa($kontrak) ? 1 : 0;
            $fho = PengadaanKategoriService::adaFho($kontrak) ? 1 : 0;
            return $pokok + $tahap + $bastKpa + $fho;
        }
        if ($caraPembayaran === 'termin') {
            return 5 + (max(1, $jumlahTermin) * 3);
        }
        return max(1, $fallbackDefault);
    }

    /**
     * Sequential guard: Termin ke-N terkunci hingga BAPP, BAST, BAP seluruh termin sebelumnya bernomor.
     *
     * @return array{allowed: bool, message: string, missing_termin: int|null, missing_doc: string|null}
     */
    public static function checkTerminSequentialGuard(int $idKontrak, int $terminKe, ?PDO $pdo = null): array
    {
        if ($terminKe <= 1) {
            return ['allowed' => true, 'message' => 'OK', 'missing_termin' => null, 'missing_doc' => null];
        }

        $db = $pdo ?? Database::pdo();
        $stmt = $db->prepare(
            'SELECT nomor_dokumen FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? LIMIT 1'
        );

        for ($prevT = 1; $prevT < $terminKe; $prevT++) {
            foreach (['BAPP', 'BAST', 'BAP'] as $stg) {
                $prevCode = "{$stg}_{$prevT}";
                $stmt->execute([$idKontrak, $prevCode]);
                $nomor = $stmt->fetchColumn();
                if ($nomor === false || $nomor === null || trim((string) $nomor) === '') {
                    $romawiCurr = PengadaanCalculationService::angkaKeRomawi($terminKe);
                    $romawiPrev = PengadaanCalculationService::angkaKeRomawi($prevT);
                    return [
                        'allowed' => false,
                        'missing_termin' => $prevT,
                        'missing_doc' => $prevCode,
                        'message' => "Termin {$romawiCurr} belum dapat dialokasikan karena dokumen {$stg} Termin {$romawiPrev} belum memiliki nomor dokumen. Harap selesaikan penomoran Termin {$romawiPrev} terlebih dahulu.",
                    ];
                }
            }
        }

        return ['allowed' => true, 'message' => 'OK', 'missing_termin' => null, 'missing_doc' => null];
    }

    /**
     * Alokasikan / sinkronkan satu dokumen kontrak ke penomoran_surat & pengadaan_dokumen.
     * Jika $existingPdo diberikan, tidak membuka/menutup transaksi sendiri (atomic bersama caller).
     *
     * @return array<string, mixed>
     */
    public static function provisionDocument(
        int $idKontrak,
        string $kodeDokumen,
        ?string $customNomor = null,
        ?string $customDate = null,
        ?int $existingPenomoranId = null,
        int $userId = 0,
        ?PDO $existingPdo = null,
        bool $retryAttempt = false
    ): array {
        $kodeDokumen = strtoupper(trim($kodeDokumen));
        $pdo = $existingPdo ?? Database::pdo();
        $startedTx = ($existingPdo === null && !$pdo->inTransaction());

        if ($startedTx && !$retryAttempt) {
            return PenomoranModel::withLockRetry(static function () use (
                $idKontrak,
                $kodeDokumen,
                $customNomor,
                $customDate,
                $existingPenomoranId,
                $userId
            ): array {
                return self::provisionDocument(
                    $idKontrak,
                    $kodeDokumen,
                    $customNomor,
                    $customDate,
                    $existingPenomoranId,
                    $userId,
                    null,
                    true
                );
            });
        }

        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $kStmt = $pdo->prepare(
                'SELECT k.*, r.nama_perusahaan
                 FROM pengadaan_kontrak k
                 JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
                 WHERE k.id_kontrak = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($kontrak)) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Paket kontrak tidak ditemukan.'];
            }
            if ($kontrak['deleted_at'] !== null) {
                throw new RuntimeException('Paket kontrak ini sudah dibatalkan dan tidak dapat diberi nomor baru.');
            }

            $info = self::resolveDocInfo($kodeDokumen);
            $baseKode = (string) $info['base_kode'];
            $isSpManual = ($kodeDokumen === 'SP' && PengadaanKategoriService::isSuratPesanan($kontrak));

            if (!$isSpManual && isset(self::MAPPING[$baseKode]) && !PengadaanKategoriService::kodeBerlaku($kontrak, $kodeDokumen)) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => "Dokumen {$kodeDokumen} tidak berlaku untuk paket kontrak ini."];
            }

            $terminKe = $info['termin_ke'];
            if ($info['is_termin'] && $info['is_numbered'] && $terminKe !== null && $terminKe > 1) {
                $guard = self::checkTerminSequentialGuard($idKontrak, (int) $terminKe, $pdo);
                if (!$guard['allowed']) {
                    throw new RuntimeException($guard['message']);
                }
            }

            $idTermin = null;
            if ($info['is_termin'] && $terminKe !== null) {
                $tStmt = $pdo->prepare('SELECT id_termin FROM pengadaan_kontrak_termin WHERE id_kontrak = ? AND termin_ke = ? LIMIT 1');
                $tStmt->execute([$idKontrak, (int) $terminKe]);
                $tId = $tStmt->fetchColumn();
                $idTermin = ($tId !== false && (int) $tId > 0) ? (int) $tId : null;
            }

            $dStmt = $pdo->prepare(
                'SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? LIMIT 1 FOR UPDATE'
            );
            $dStmt->execute([$idKontrak, $kodeDokumen]);
            $existingDok = $dStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existingDok)) {
                $existingDok = null;
            }

            if ($customDate !== null && trim($customDate) !== '' && trim($customDate) !== '0000-00-00') {
                $tglFinal = self::parseStandardDate($customDate);
            } elseif ($existingDok !== null && !empty($existingDok['tanggal_dokumen']) && $existingDok['tanggal_dokumen'] !== '0000-00-00') {
                $tglFinal = self::parseStandardDate((string) $existingDok['tanggal_dokumen']);
            } elseif (PengadaanKategoriService::isKodeKontrak($kodeDokumen) && !empty($kontrak['tanggal_kontrak']) && $kontrak['tanggal_kontrak'] !== '0000-00-00') {
                $tglFinal = self::parseStandardDate((string) $kontrak['tanggal_kontrak']);
            } else {
                $tglFinal = self::calculateDefaultDate($kodeDokumen, $kontrak, $pdo);
            }

            // Special case: Surat/Bukti Pesanan e-Katalog hanya disimpan di pengadaan_kontrak
            if ($isSpManual) {
                $cleanSp = PengadaanTextRuns::stripInvisible(trim((string) ($customNomor ?? ($kontrak['nomor_kontrak'] ?? ''))));
                $pdo->prepare('UPDATE pengadaan_kontrak SET nomor_kontrak = ?, tanggal_kontrak = ? WHERE id_kontrak = ?')
                    ->execute([$cleanSp !== '' ? $cleanSp : null, $tglFinal, $idKontrak]);
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->commit();
                }
                return [
                    'status' => true,
                    'kode_dokumen' => 'SP',
                    'id_penomoran' => null,
                    'nomor_dokumen' => $cleanSp !== '' ? $cleanSp : null,
                    'is_numbered' => true,
                    'tanggal_dokumen' => $tglFinal,
                    'bulan_romawi' => DateHelper::bulanRomawi((int) date('n', (int) strtotime($tglFinal))),
                    'tahun' => date('Y', (int) strtotime($tglFinal)),
                ];
            }

            // Dokumen non-nomor (KAK, HPS, SSUK, SSKK, LPP, LPP_N)
            if (!$info['is_numbered']) {
                self::upsertDokumen($pdo, $existingDok, $idKontrak, $kodeDokumen, $idTermin, $terminKe, null, null, $tglFinal);
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->commit();
                }
                return [
                    'status' => true,
                    'kode_dokumen' => $kodeDokumen,
                    'id_penomoran' => null,
                    'nomor_dokumen' => null,
                    'is_numbered' => false,
                    'tanggal_dokumen' => $tglFinal,
                    'bulan_romawi' => DateHelper::bulanRomawi((int) date('n', (int) strtotime($tglFinal))),
                    'tahun' => date('Y', (int) strtotime($tglFinal)),
                ];
            }

            $namaPerusahaan = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['nama_perusahaan'] ?? '')));
            $namaPekerjaan = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['nama_pekerjaan'] ?? '')));
            $perihal = PengadaanTextRuns::stripInvisible(trim($kodeDokumen . ($namaPekerjaan !== '' ? ' - ' . $namaPekerjaan : '')));
            $tujuanSurat = in_array($baseKode, self::TUJUAN_REKANAN_CODES, true)
                ? ($namaPerusahaan !== '' ? $namaPerusahaan : '-')
                : '';
            $sifatSurat = $baseKode === 'UPL' ? 'B' : null;
            $tahunFinal = (int) date('Y', (int) strtotime($tglFinal));
            $bulanRomawi = DateHelper::bulanRomawi((int) date('n', (int) strtotime($tglFinal)));
            $cleanCustomNomor = ($customNomor !== null) ? PengadaanTextRuns::stripInvisible(trim($customNomor)) : '';

            $idPenomoran = 0;
            $nomorLengkap = '';
            $isSameYearResync = false;

            if ($existingPenomoranId !== null && $existingPenomoranId > 0) {
                // Mode A: pilih nomor eksisting berstatus 'belum' dari penomoran_surat
                $pStmt = $pdo->prepare('SELECT * FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1 FOR UPDATE');
                $pStmt->execute([$existingPenomoranId]);
                $penRow = $pStmt->fetch(PDO::FETCH_ASSOC);
                if (!is_array($penRow)) {
                    throw new InvalidArgumentException("Nomor surat (ID #{$existingPenomoranId}) tidak ditemukan di buku penomoran.");
                }
                if ((string) ($penRow['status_terpakai'] ?? '') !== 'belum') {
                    throw new InvalidArgumentException("Nomor surat '{$penRow['nomor_surat']}' sudah terpakai dan tidak dapat dipilih ulang.");
                }
                if (strcasecmp(trim((string) ($penRow['kategori'] ?? '')), (string) $info['nama_jenis']) !== 0) {
                    throw new InvalidArgumentException(
                        "Kategori nomor surat '{$penRow['kategori']}' tidak sesuai untuk dokumen {$kodeDokumen} (seharusnya '{$info['nama_jenis']}')."
                    );
                }

                $idPenomoran = (int) $penRow['id_penomoran'];
                $nomorLengkap = PengadaanTextRuns::stripInvisible(trim((string) ($penRow['nomor_surat'] ?? '')));
                if (($customDate === null || trim($customDate) === '') && !empty($penRow['tanggal']) && $penRow['tanggal'] !== '0000-00-00') {
                    $tglFinal = self::parseStandardDate((string) $penRow['tanggal']);
                    $tahunFinal = (int) date('Y', (int) strtotime($tglFinal));
                    $bulanRomawi = DateHelper::bulanRomawi((int) date('n', (int) strtotime($tglFinal)));
                }
                $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")
                    ->execute([$idPenomoran]);
            } elseif ($cleanCustomNomor !== '') {
                // Mode B: input nomor manual (atau menjaga nomor bebas saat resync tanggal)
                $ownPenId = (int) ($existingDok['id_penomoran'] ?? 0);
                if ($ownPenId > 0 && (string) ($existingDok['nomor_dokumen'] ?? '') === $cleanCustomNomor) {
                    $idPenomoran = $ownPenId;
                    $nomorLengkap = $cleanCustomNomor;
                    $isSameYearResync = true;
                    $pdo->prepare('UPDATE penomoran_surat SET tanggal = ? WHERE id_penomoran = ?')
                        ->execute([$tglFinal, $idPenomoran]);
                } else {
                    $dupDok = $pdo->prepare(
                        'SELECT id_dokumen FROM pengadaan_dokumen WHERE nomor_dokumen = ? AND NOT (id_kontrak = ? AND kode_dokumen = ?) LIMIT 1 FOR UPDATE'
                    );
                    $dupDok->execute([$cleanCustomNomor, $idKontrak, $kodeDokumen]);
                    if ($dupDok->fetchColumn()) {
                        throw new InvalidArgumentException("Nomor dokumen '{$cleanCustomNomor}' sudah digunakan pada dokumen pengadaan lain.");
                    }

                    $dupPen = $pdo->prepare('SELECT id_penomoran FROM penomoran_surat WHERE nomor_surat = ? LIMIT 1 FOR UPDATE');
                    $dupPen->execute([$cleanCustomNomor]);
                    if ($dupPen->fetchColumn()) {
                        throw new InvalidArgumentException("Nomor surat '{$cleanCustomNomor}' sudah tercatat di buku penomoran E-SAR.");
                    }

                    $nomorUrut = preg_match('/^' . preg_quote((string) $info['jenis'], '/') . '-(\d+)\//i', $cleanCustomNomor, $mUrut)
                        ? (int) $mUrut[1]
                        : null;
                    if ($nomorUrut !== null) {
                        $chkUrut = $pdo->prepare(
                            'SELECT COUNT(*) FROM penomoran_surat WHERE kategori = ? AND YEAR(tanggal) = ? AND nomor_urut = ?'
                        );
                        $chkUrut->execute([$info['nama_jenis'], $tahunFinal, $nomorUrut]);
                        if ((int) $chkUrut->fetchColumn() > 0) {
                            $nomorUrut = null;
                        }
                    }

                    $insPen = $pdo->prepare(
                        "INSERT INTO penomoran_surat
                            (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 'sudah', ?, ?)"
                    );
                    $insPen->execute([
                        $cleanCustomNomor,
                        $tglFinal,
                        $perihal,
                        $tujuanSurat,
                        $info['nama_jenis'],
                        $info['klasifikasi'],
                        $nomorUrut,
                        $sifatSurat,
                        $userId > 0 ? $userId : null,
                    ]);
                    $idPenomoran = (int) $pdo->lastInsertId();
                    $nomorLengkap = $cleanCustomNomor;
                }
            } else {
                // Mode C: resync bulan Romawi di tahun yang sama (pertahankan lebar digit asli) ATAU auto-generate baru
                $ownPenId = (int) ($existingDok['id_penomoran'] ?? 0);
                $oldNomorDok = PengadaanTextRuns::stripInvisible(trim((string) ($existingDok['nomor_dokumen'] ?? '')));
                $reusedSameYear = false;

                if ($ownPenId > 0 && $oldNomorDok !== '') {
                    $pStmt = $pdo->prepare('SELECT id_penomoran, nomor_surat FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1 FOR UPDATE');
                    $pStmt->execute([$ownPenId]);
                    $ownPen = $pStmt->fetch(PDO::FETCH_ASSOC);
                    $sourceNomor = is_array($ownPen) ? (string) ($ownPen['nomor_surat'] ?? $oldNomorDok) : $oldNomorDok;

                    if (
                        is_array($ownPen)
                        && preg_match(self::STANDARD_NUMBER_PATTERN, $sourceNomor, $mNum) === 1
                        && strcasecmp($mNum[1], (string) $info['jenis']) === 0
                        && (int) $mNum[6] === $tahunFinal
                    ) {
                        // Pertahankan string digit asli ($mNum[2]): '-02' tetap '-02', '-003' tetap '-003'
                        $candidate = sprintf('%s-%s/%s/%s/%s-%s', $mNum[1], $mNum[2], $mNum[3], $bulanRomawi, $mNum[5], $mNum[6]);
                        $collision = false;
                        if ($candidate !== $sourceNomor) {
                            $cPen = $pdo->prepare('SELECT id_penomoran FROM penomoran_surat WHERE nomor_surat = ? AND id_penomoran <> ? LIMIT 1 FOR UPDATE');
                            $cPen->execute([$candidate, $ownPenId]);
                            $cDok = $pdo->prepare('SELECT id_dokumen FROM pengadaan_dokumen WHERE nomor_dokumen = ? AND id_dokumen <> ? LIMIT 1 FOR UPDATE');
                            $cDok->execute([$candidate, (int) $existingDok['id_dokumen']]);
                            $collision = (bool) $cPen->fetchColumn() || (bool) $cDok->fetchColumn();
                        }

                        if (!$collision) {
                            $pdo->prepare('UPDATE penomoran_surat SET nomor_surat = ?, tanggal = ? WHERE id_penomoran = ?')
                                ->execute([$candidate, $tglFinal, $ownPenId]);
                            $idPenomoran = $ownPenId;
                            $nomorLengkap = $candidate;
                            $reusedSameYear = true;
                            $isSameYearResync = true;
                        }
                    }
                }

                if (!$reusedSameYear) {
                    $genInput = [
                        'kategori' => (string) $info['nama_jenis'],
                        'kode_klasifikasi' => (string) $info['klasifikasi'],
                        'tanggal' => $tglFinal,
                        'perihal' => $perihal !== '' ? $perihal : $kodeDokumen,
                        'tujuan_surat' => $tujuanSurat,
                    ];
                    if ($sifatSurat !== null) {
                        $genInput['sifat_surat'] = $sifatSurat;
                    }

                    $created = PenomoranModel::generateWithPdo($pdo, $genInput, $userId);
                    $idPenomoran = (int) ($created['id_penomoran'] ?? 0);
                    $nomorLengkap = (string) ($created['nomor_surat'] ?? '');
                    if ($idPenomoran <= 0 || $nomorLengkap === '') {
                        throw new RuntimeException("Gagal mengalokasikan nomor surat untuk {$kodeDokumen}.");
                    }

                    $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")
                        ->execute([$idPenomoran]);
                }
            }

            // Catat riwayat ganti_nomor jika nomor diganti (bukan resync bulan Romawi tahun yang sama)
            if (
                $existingDok !== null
                && !$isSameYearResync
                && trim((string) ($existingDok['nomor_dokumen'] ?? '')) !== ''
                && (string) $existingDok['nomor_dokumen'] !== $nomorLengkap
            ) {
                $pdo->prepare(
                    "INSERT INTO pengadaan_dokumen_riwayat
                        (id_dokumen, id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, file_pdf, peristiwa, alasan, dicatat_oleh, dicatat_pada)
                     VALUES (?, ?, ?, ?, ?, ?, 'ganti_nomor', ?, ?, NOW())"
                )->execute([
                    (int) $existingDok['id_dokumen'],
                    $idKontrak,
                    $kodeDokumen,
                    $existingDok['nomor_dokumen'],
                    $existingDok['tanggal_dokumen'],
                    $existingDok['file_pdf'],
                    "Nomor diganti menjadi {$nomorLengkap}; nomor lama tetap berstatus 'sudah'.",
                    $userId > 0 ? $userId : null,
                ]);
            }

            self::upsertDokumen($pdo, $existingDok, $idKontrak, $kodeDokumen, $idTermin, $terminKe, $idPenomoran, $nomorLengkap, $tglFinal);

            if (PengadaanKategoriService::isKodeKontrak($kodeDokumen)) {
                $pdo->prepare(
                    'UPDATE pengadaan_kontrak SET id_penomoran = ?, nomor_kontrak = ?, tanggal_kontrak = ? WHERE id_kontrak = ?'
                )->execute([$idPenomoran, $nomorLengkap, $tglFinal, $idKontrak]);
            }

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return [
                'status' => true,
                'kode_dokumen' => $kodeDokumen,
                'id_penomoran' => $idPenomoran,
                'nomor_dokumen' => $nomorLengkap,
                'is_numbered' => true,
                'tanggal_dokumen' => $tglFinal,
                'bulan_romawi' => $bulanRomawi,
                'tahun' => (string) $tahunFinal,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Alokasikan seluruh dokumen pokok (dan BAPP/BAST/BAP untuk sekaligus) dalam SATU transaksi PDO atomik.
     *
     * @return array<string, mixed>
     */
    public static function autoProvisionAll(int $idKontrak, int $userId = 0, bool $overwrite = false, ?PDO $existingPdo = null, bool $retryAttempt = false): array
    {
        $pdo = $existingPdo ?? Database::pdo();
        $startedTx = ($existingPdo === null && !$pdo->inTransaction());

        if ($startedTx && !$retryAttempt) {
            return PenomoranModel::withLockRetry(static function () use ($idKontrak, $userId, $overwrite): array {
                return self::autoProvisionAll($idKontrak, $userId, $overwrite, null, true);
            });
        }

        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1 FOR UPDATE');
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($kontrak)) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Paket kontrak tidak ditemukan.'];
            }
            if ($kontrak['deleted_at'] !== null) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Paket kontrak ini sudah dibatalkan.'];
            }

            $existing = self::loadDokumenMap($pdo, $idKontrak);
            $isTermin = (($kontrak['cara_pembayaran'] ?? 'sekaligus') === 'termin');
            $kodeList = $isTermin
                ? PengadaanKategoriService::dokumenPokok($kontrak)
                : PengadaanKategoriService::dokumenSekaligus($kontrak);

            $dokumenList = [];
            foreach ($kodeList as $kode) {
                if ($kode === 'BASTA') {
                    continue;
                }
                $dokumenList[] = [
                    'kode' => $kode,
                    'urutan' => self::MAPPING[$kode]['urutan'] ?? 99,
                ];
            }
            usort($dokumenList, static fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);

            $countAllocated = 0;
            $details = [];

            foreach ($dokumenList as $item) {
                $kode = $item['kode'];
                $isNum = self::isNumberedDocument($kode);
                $row = $existing[$kode] ?? null;
                $hasSignedPdf = is_array($row) && trim((string) ($row['file_pdf'] ?? '')) !== '';
                $sudahAda = $isNum
                    ? (is_array($row) && trim((string) ($row['nomor_dokumen'] ?? '')) !== '')
                    : (is_array($row) && !empty($row['tanggal_dokumen']) && $row['tanggal_dokumen'] !== '0000-00-00');

                if (!$hasSignedPdf && (!$sudahAda || $overwrite)) {
                    $res = self::provisionDocument($idKontrak, $kode, null, null, null, $userId, $pdo);
                    if (!($res['status'] ?? false)) {
                        throw new RuntimeException((string) ($res['message'] ?? "Gagal mengalokasikan {$kode}."));
                    }
                    if ($isNum) {
                        $countAllocated++;
                        $details[$kode] = $res['nomor_dokumen'];
                    } else {
                        $details[$kode] = '(Non-Penomoran)';
                    }
                } else {
                    $details[$kode] = is_array($row) && !empty($row['nomor_dokumen'])
                        ? (string) $row['nomor_dokumen']
                        : '(Non-Penomoran)';
                }
            }

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return [
                'status' => true,
                'total_allocated' => $countAllocated,
                'details' => $details,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Alokasikan nomor dokumen untuk satu tahapan termin secara atomik (mematuhi sequential guard).
     *
     * @return array<string, mixed>
     */
    public static function provisionTerminStage(int $idKontrak, int $terminKe, int $userId = 0, bool $overwrite = false, ?PDO $existingPdo = null, bool $retryAttempt = false): array
    {
        if ($terminKe < 1) {
            return ['status' => false, 'message' => 'Urutan termin tidak valid.'];
        }

        $pdo = $existingPdo ?? Database::pdo();
        $startedTx = ($existingPdo === null && !$pdo->inTransaction());

        if ($startedTx && !$retryAttempt) {
            return PenomoranModel::withLockRetry(static function () use ($idKontrak, $terminKe, $userId, $overwrite): array {
                return self::provisionTerminStage($idKontrak, $terminKe, $userId, $overwrite, null, true);
            });
        }

        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1 FOR UPDATE');
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($kontrak)) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Data kontrak tidak ditemukan.'];
            }
            if ($kontrak['deleted_at'] !== null) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Paket kontrak ini sudah dibatalkan.'];
            }
            if (($kontrak['cara_pembayaran'] ?? 'sekaligus') !== 'termin') {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Tahapan termin hanya berlaku untuk kontrak dengan cara pembayaran termin.'];
            }
            $jumlahTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
            if ($terminKe > $jumlahTermin) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => "Termin ke-{$terminKe} melebihi jumlah termin kontrak ({$jumlahTermin})."];
            }

            $guard = self::checkTerminSequentialGuard($idKontrak, $terminKe, $pdo);
            if (!$guard['allowed']) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => $guard['message']];
            }

            $existing = self::loadDokumenMap($pdo, $idKontrak);
            foreach (PengadaanKategoriService::dokumenPokok($kontrak) as $mc) {
                $row = $existing[$mc] ?? null;
                $isNum = self::isNumberedDocument($mc);
                $missing = $isNum
                    ? (!is_array($row) || trim((string) ($row['nomor_dokumen'] ?? '')) === '')
                    : (!is_array($row) || empty($row['tanggal_dokumen']) || $row['tanggal_dokumen'] === '0000-00-00');
                if ($missing) {
                    $resPokok = self::provisionDocument($idKontrak, $mc, null, null, null, $userId, $pdo);
                    if (!($resPokok['status'] ?? false)) {
                        throw new RuntimeException((string) ($resPokok['message'] ?? "Gagal mengalokasikan dokumen pokok {$mc}."));
                    }
                }
            }

            $countAllocated = 0;
            $details = [];
            foreach (["BAPP_{$terminKe}", "BAST_{$terminKe}", "BAP_{$terminKe}"] as $kode) {
                $row = $existing[$kode] ?? null;
                $hasSignedPdf = is_array($row) && trim((string) ($row['file_pdf'] ?? '')) !== '';
                $sudahAda = is_array($row) && trim((string) ($row['nomor_dokumen'] ?? '')) !== '';

                if (!$hasSignedPdf && (!$sudahAda || $overwrite)) {
                    $res = self::provisionDocument($idKontrak, $kode, null, null, null, $userId, $pdo);
                    if (!($res['status'] ?? false)) {
                        throw new RuntimeException((string) ($res['message'] ?? "Gagal mengalokasikan {$kode}."));
                    }
                    $countAllocated++;
                    $details[$kode] = $res['nomor_dokumen'];
                } else {
                    $details[$kode] = is_array($row) ? ($row['nomor_dokumen'] ?? '') : '';
                }
            }

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            $romawi = PengadaanCalculationService::angkaKeRomawi($terminKe);
            return [
                'status' => true,
                'termin_ke' => $terminKe,
                'romawi_termin' => $romawi,
                'label_termin' => "Termin {$romawi}",
                'total_allocated' => $countAllocated,
                'details' => $details,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException && PenomoranModel::isRetryableLockError($e)) {
                throw $e;
            }
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Sinkronkan ulang tanggal dokumen (dan bulan Romawi pada tahun yang sama) setelah jadwal kontrak berubah.
     * - Melewati dokumen yang memiliki file_pdf non-empty (PDF sah bertanda tangan).
     * - Mempertahankan lebar digit asli ('-02' tetap '-02', '-003' tetap '-003') dalam tahun yang sama.
     * - Memperbarui pengadaan_dokumen dan penomoran_surat secara sinkron.
     *
     * @return list<string> Daftar kode_dokumen yang diperbarui
     */
    public static function resyncDocumentDates(int $idKontrak, int $userId = 0, ?PDO $existingPdo = null, bool $retryAttempt = false): array
    {
        $pdo = $existingPdo ?? Database::pdo();
        $startedTx = ($existingPdo === null && !$pdo->inTransaction());

        if ($startedTx && !$retryAttempt) {
            return PenomoranModel::withLockRetry(static function () use ($idKontrak, $userId): array {
                return self::resyncDocumentDates($idKontrak, $userId, null, true);
            });
        }

        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1 FOR UPDATE');
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($kontrak) || $kontrak['deleted_at'] !== null) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->commit();
                }
                return [];
            }

            $dStmt = $pdo->prepare('SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ? FOR UPDATE');
            $dStmt->execute([$idKontrak]);
            $rows = $dStmt->fetchAll(PDO::FETCH_ASSOC);

            usort(
                $rows,
                static fn (array $a, array $b): int => (self::resolveDocInfo((string) $a['kode_dokumen'])['urutan'] ?? 99)
                    <=> (self::resolveDocInfo((string) $b['kode_dokumen'])['urutan'] ?? 99)
            );

            $updated = [];
            foreach ($rows as $row) {
                // Skip any document with signed PDF
                if (trim((string) ($row['file_pdf'] ?? '')) !== '') {
                    continue;
                }

                $kode = strtoupper((string) ($row['kode_dokumen'] ?? ''));
                $info = self::resolveDocInfo($kode);
                if (!isset(self::MAPPING[$info['base_kode']])) {
                    continue;
                }

                $tglBaru = PengadaanKategoriService::isKodeKontrak($kode)
                    ? (!empty($kontrak['tanggal_kontrak']) && $kontrak['tanggal_kontrak'] !== '0000-00-00'
                        ? self::parseStandardDate((string) $kontrak['tanggal_kontrak'])
                        : (string) ($row['tanggal_dokumen'] ?? ''))
                    : self::calculateDefaultDate($kode, $kontrak, $pdo);

                if ($tglBaru === '' || $tglBaru === (string) ($row['tanggal_dokumen'] ?? '')) {
                    continue;
                }

                if (!$info['is_numbered']) {
                    $pdo->prepare('UPDATE pengadaan_dokumen SET tanggal_dokumen = ? WHERE id_dokumen = ?')
                        ->execute([$tglBaru, (int) $row['id_dokumen']]);
                    $updated[] = $kode;
                    continue;
                }

                $nomorSekarang = trim((string) ($row['nomor_dokumen'] ?? ''));
                if ($nomorSekarang === '') {
                    continue;
                }

                $isStandardPattern = preg_match(self::STANDARD_NUMBER_PATTERN, $nomorSekarang, $mBaku) === 1
                    && strcasecmp($mBaku[1], (string) $info['jenis']) === 0;
                $nomorManual = $isStandardPattern ? null : $nomorSekarang;
                self::provisionDocument($idKontrak, $kode, $nomorManual, $tglBaru, null, $userId, $pdo);
                $updated[] = $kode;
            }

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return $updated;
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Rekap kelengkapan dokumen bernomor per kontrak aktif.
     *
     * @return array<int, array{target: int, bernomor: int, pdf: int}>
     */
    public static function rekapKelengkapan(?PDO $pdo = null): array
    {
        $db = $pdo ?? Database::pdo();
        $kontrakList = $db->query(
            'SELECT id_kontrak, cara_pembayaran, jumlah_termin, kategori_pengadaan, metode_pemilihan, nilai_kontrak, bentuk_kontrak, nomor_kontrak
             FROM pengadaan_kontrak
             WHERE deleted_at IS NULL'
        )->fetchAll(PDO::FETCH_ASSOC);

        $arsipPer = [];
        $dokRows = $db->query(
            'SELECT id_kontrak, kode_dokumen, nomor_dokumen, file_pdf FROM pengadaan_dokumen'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($dokRows as $a) {
            $arsipPer[(int) $a['id_kontrak']][] = $a;
        }

        $baku = array_keys(self::MAPPING);
        $rekap = [];

        foreach ($kontrakList as $r) {
            $idKon = (int) $r['id_kontrak'];
            $target = self::calculateExpectedDocumentCount(
                (string) ($r['cara_pembayaran'] ?? 'sekaligus'),
                (int) ($r['jumlah_termin'] ?? 1),
                8,
                $r
            );

            $bernomor = 0;
            $pdf = 0;
            foreach ($arsipPer[$idKon] ?? [] as $a) {
                $kd = strtoupper((string) ($a['kode_dokumen'] ?? ''));
                $base = (string) (preg_replace('/_\d+$/', '', $kd) ?? $kd);
                if (in_array($base, $baku, true) && !PengadaanKategoriService::kodeBerlaku($r, $kd)) {
                    continue;
                }
                if (trim((string) ($a['nomor_dokumen'] ?? '')) !== '') {
                    $bernomor++;
                }
                if (trim((string) ($a['file_pdf'] ?? '')) !== '') {
                    $pdf++;
                }
            }

            $rekap[$idKon] = [
                'target' => $target,
                'bernomor' => min($target, $bernomor),
                'pdf' => $pdf,
            ];
        }

        return $rekap;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function loadDokumenMap(PDO $pdo, int $idKontrak): array
    {
        $stmt = $pdo->prepare('SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ?');
        $stmt->execute([$idKontrak]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[strtoupper((string) $row['kode_dokumen'])] = $row;
        }
        return $map;
    }

    /**
     * @param array<string, mixed>|null $existingDok
     */
    /**
     * Hapus nomor dokumen pengadaan (eksplisit oleh operator) tanpa menghapus baris/PDF.
     * Melepas penomoran_surat terkait ke status 'belum' bila tidak dirujuk modul lain,
     * mencatat riwayat 'hapus_nomor', dan mengosongkan nomor_kontrak bila kode kontrak utama.
     *
     * @return array<string, mixed>
     */
    public static function deleteDocumentNumber(
        int $idKontrak,
        string $kodeDokumen,
        int $userId = 0,
        ?PDO $existingPdo = null,
        bool $retryAttempt = false
    ): array {
        $kodeDokumen = strtoupper(trim($kodeDokumen));
        $pdo = $existingPdo ?? Database::pdo();
        $startedTx = ($existingPdo === null && !$pdo->inTransaction());

        if ($startedTx && !$retryAttempt) {
            return PenomoranModel::withLockRetry(static function () use (
                $idKontrak,
                $kodeDokumen,
                $userId
            ): array {
                return self::deleteDocumentNumber($idKontrak, $kodeDokumen, $userId, null, true);
            });
        }

        if ($idKontrak <= 0 || $kodeDokumen === '') {
            throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
        }
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $kStmt = $pdo->prepare(
                'SELECT k.*, r.nama_perusahaan
                 FROM pengadaan_kontrak k
                 JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
                 WHERE k.id_kontrak = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($kontrak)) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => 'Paket kontrak tidak ditemukan.'];
            }
            $info = self::resolveDocInfo($kodeDokumen);
            if (empty($info['is_numbered'])) {
                throw new InvalidArgumentException("Dokumen {$kodeDokumen} tidak menggunakan penomoran surat.");
            }

            if (!class_exists('PengadaanDokumenModel')) {
                require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PengadaanDokumenModel.php';
            }
            $docModel = new PengadaanDokumenModel($pdo);

            // Surat/Bukti Pesanan e-Katalog: nomor hanya tersimpan di pengadaan_kontrak.
            if ($kodeDokumen === 'SP' && PengadaanKategoriService::isSuratPesanan($kontrak)) {
                $oldSp = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['nomor_kontrak'] ?? '')));
                if ($oldSp === '') {
                    return ['status' => false, 'message' => 'Dokumen SP belum memiliki nomor.'];
                }
                $docModel->recordRiwayat([
                    'id_dokumen' => null,
                    'id_kontrak' => $idKontrak,
                    'kode_dokumen' => 'SP',
                    'nomor_dokumen' => $oldSp,
                    'tanggal_dokumen' => $kontrak['tanggal_kontrak'] ?? null,
                    'file_pdf' => null,
                ], 'hapus_nomor', "Nomor dokumen dihapus: {$oldSp}.", $userId, $pdo);
                $pdo->prepare('UPDATE pengadaan_kontrak SET id_penomoran = NULL, nomor_kontrak = NULL WHERE id_kontrak = ?')
                    ->execute([$idKontrak]);
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->commit();
                }
                return [
                    'status' => true,
                    'kode_dokumen' => 'SP',
                    'nomor_dokumen' => null,
                    'id_penomoran' => null,
                    'released_penomoran' => false,
                    'is_numbered' => true,
                ];
            }

            // Jangan hapus nomor termin lebih awal bila termin berikutnya sudah bernomor.
            if (!empty($info['is_termin']) && ($info['termin_ke'] ?? null) !== null) {
                $later = $pdo->prepare(
                    "SELECT kode_dokumen FROM pengadaan_dokumen
                     WHERE id_kontrak = ? AND termin_ke > ? AND nomor_dokumen IS NOT NULL AND TRIM(nomor_dokumen) <> ''
                     LIMIT 1"
                );
                $later->execute([$idKontrak, (int) $info['termin_ke']]);
                $laterCode = $later->fetchColumn();
                if ($laterCode !== false) {
                    throw new RuntimeException(
                        "Nomor dokumen {$kodeDokumen} tidak dapat dihapus karena dokumen termin berikutnya ({$laterCode}) sudah bernomor."
                    );
                }
            }

            $dStmt = $pdo->prepare(
                'SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? LIMIT 1 FOR UPDATE'
            );
            $dStmt->execute([$idKontrak, $kodeDokumen]);
            $existingDok = $dStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existingDok) || trim((string) ($existingDok['nomor_dokumen'] ?? '')) === '') {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['status' => false, 'message' => "Dokumen {$kodeDokumen} belum memiliki nomor."];
            }
            if (trim((string) ($existingDok['file_pdf'] ?? '')) !== '') {
                throw new RuntimeException("Dokumen {$kodeDokumen} sudah memiliki PDF sah sehingga nomor dan tanggal terkunci.");
            }

            $oldNomor = PengadaanTextRuns::stripInvisible(trim((string) ($existingDok['nomor_dokumen'] ?? '')));
            $oldPenId = (int) ($existingDok['id_penomoran'] ?? 0);

            $docModel->recordRiwayat(
                $existingDok,
                'hapus_nomor',
                "Nomor dokumen dihapus: {$oldNomor}." . ($oldPenId > 0 ? ' Referensi penomoran diperiksa lintas modul.' : ''),
                $userId,
                $pdo
            );

            $pdo->prepare('UPDATE pengadaan_dokumen SET id_penomoran = NULL, nomor_dokumen = NULL WHERE id_dokumen = ?')
                ->execute([(int) $existingDok['id_dokumen']]);

            if (PengadaanKategoriService::isKodeKontrak($kodeDokumen)) {
                $pdo->prepare('UPDATE pengadaan_kontrak SET id_penomoran = NULL, nomor_kontrak = NULL WHERE id_kontrak = ?')
                    ->execute([$idKontrak]);
            }

            $released = false;
            if ($oldPenId > 0) {
                $penStmt = $pdo->prepare('SELECT * FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1 FOR UPDATE');
                $penStmt->execute([$oldPenId]);
                $penRow = $penStmt->fetch(PDO::FETCH_ASSOC);
                if (is_array($penRow) && strtolower(trim((string) ($penRow['status_terpakai'] ?? ''))) === 'sudah') {
                    $summary = (new PenomoranModel($pdo))->referenceSummary(
                        $oldPenId,
                        (string) ($penRow['nomor_surat'] ?? $oldNomor)
                    );
                    if (
                        empty($summary['documents'])
                        && empty($summary['sppd'])
                        && empty($summary['pengadaan_active'])
                        && empty($summary['pengadaan_cancelled'])
                        && empty($summary['surat_dinas'])
                    ) {
                        $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'belum' WHERE id_penomoran = ?")
                            ->execute([$oldPenId]);
                        $released = true;
                    }
                }
            }

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return [
                'status' => true,
                'kode_dokumen' => $kodeDokumen,
                'nomor_dokumen' => null,
                'id_penomoran' => null,
                'released_penomoran' => $released,
                'is_numbered' => true,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hapus nomor dari beberapa dokumen kontrak sekaligus (mode bulk delete).
     * Proses tiap dokumen secara independen; dokumen yang terkunci PDF / gagal dilewati dan dilaporkan.
     *
     * @param array<int|string, string> $kodes
     * @return array{status: bool, total_deleted: int, deleted: array<string, string>, skipped: array<string, string>}
     */
    public static function bulkDeleteDocumentNumbers(int $idKontrak, array $kodes, int $userId = 0): array
    {
        $cleanKodes = [];
        foreach ($kodes as $kode) {
            $k = strtoupper(trim((string) $kode));
            if ($k !== '') {
                $cleanKodes[$k] = $k;
            }
        }
        if ($idKontrak <= 0 || $cleanKodes === []) {
            throw new InvalidArgumentException('Pilih minimal satu nomor dokumen yang akan dihapus.');
        }

        $deleted = [];
        $skipped = [];
        foreach ($cleanKodes as $kode) {
            try {
                $res = self::deleteDocumentNumber($idKontrak, $kode, $userId);
                if (!empty($res['status'])) {
                    $deleted[$kode] = (string) ($res['kode_dokumen'] ?? $kode);
                } else {
                    $skipped[$kode] = (string) ($res['message'] ?? 'Nomor tidak dapat dihapus.');
                }
            } catch (InvalidArgumentException | RuntimeException $e) {
                $skipped[$kode] = $e->getMessage();
            } catch (Throwable $e) {
                $skipped[$kode] = 'Terjadi kesalahan sistem saat menghapus nomor.';
                error_log('PengadaanPenomoranService::bulkDeleteDocumentNumbers error: ' . $e->getMessage());
            }
        }

        return [
            'status' => $deleted !== [],
            'total_deleted' => count($deleted),
            'deleted' => $deleted,
            'skipped' => $skipped,
        ];
    }

    private static function upsertDokumen(
        PDO $pdo,
        ?array $existingDok,
        int $idKontrak,
        string $kodeDokumen,
        ?int $idTermin,
        ?int $terminKe,
        ?int $idPenomoran,
        ?string $nomorDokumen,
        string $tanggalDokumen
    ): void {
        if ($existingDok !== null) {
            $pdo->prepare(
                'UPDATE pengadaan_dokumen
                 SET id_termin = ?, termin_ke = ?, id_penomoran = ?, nomor_dokumen = ?, tanggal_dokumen = ?
                 WHERE id_dokumen = ?'
            )->execute([$idTermin, $terminKe, $idPenomoran, $nomorDokumen, $tanggalDokumen, (int) $existingDok['id_dokumen']]);
            return;
        }

        $pdo->prepare(
            'INSERT INTO pengadaan_dokumen
                (id_kontrak, id_termin, termin_ke, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$idKontrak, $idTermin, $terminKe, $kodeDokumen, $idPenomoran, $nomorDokumen, $tanggalDokumen]);
    }
}
