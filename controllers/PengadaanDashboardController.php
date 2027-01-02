<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/models/AppSettingModel.php',
    '/models/PejabatModel.php',
    '/models/PengadaanKontrakModel.php',
    '/models/PengadaanRekananModel.php',
    '/services/PengadaanKategoriService.php',
    '/services/PengadaanCalculationService.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class PengadaanDashboardController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : YearContextHelper::currentYearWita();
        $stats = self::summaryStats($pdo, $resolvedYear);

        $this->render('pengadaan/dashboard', [
            'pageTitle' => 'Dashboard Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Dashboard Pengadaan',
            'breadcrumb' => 'Pengadaan Barang & Jasa / Dashboard',
            'settings' => $settings,
            'tahun' => $tahun,
            'activeYear' => $resolvedYear,
            'stats' => $stats,
            'recentKontrak' => $stats['recent_kontrak'],
            'byKategori' => $stats['by_kategori'],
        ], 'app');
    }

    /**
     * Ringkasan statistik Pengadaan untuk Dashboard Pengadaan maupun kartu pilar Administrator.
     *
     * @return array<string, mixed>
     */
    public static function summaryStats(PDO $pdo, int $tahun): array
    {
        $filters = $tahun > 0 ? ['tahun' => $tahun] : [];
        $kontrakList = (new PengadaanKontrakModel($pdo))->allActive($filters);

        $totalNilai = 0.0;
        $totalNilaiTahun = 0.0;
        $totalDpp = 0.0;
        $totalPpn = 0.0;
        $totalBernomor = 0;
        $targetBernomor = 0;
        $totalPdf = 0;
        $sumPersen = 0;
        $lengkapNomor = 0;

        $byKategori = [];
        foreach (PengadaanKategoriService::KATEGORI as $katKey => $katLabel) {
            $byKategori[$katKey] = [
                'key' => $katKey,
                'label' => $katLabel,
                'count' => 0,
                'nilai' => 0.0,
            ];
        }

        foreach ($kontrakList as $row) {
            $nilai = (float) ($row['nilai_kontrak'] ?? 0);
            $dpp = (float) ($row['dpp'] ?? 0);
            $ppn = (float) ($row['ppn'] ?? 0);
            if ($dpp <= 0.0 && $nilai > 0.0) {
                $tax = PengadaanCalculationService::calculateTaxBreakdown($nilai);
                $dpp = $tax['dpp'];
                $ppn = $tax['ppn'];
            }
            $totalNilai += $nilai;
            $totalDpp += $dpp;
            $totalPpn += $ppn;

            $tgl = (string) ($row['tanggal_kontrak'] ?? '');
            if ($tahun <= 0 || ($tgl !== '' && str_starts_with($tgl, (string) $tahun . '-'))) {
                $totalNilaiTahun += $nilai;
            }

            $target = (int) ($row['target_bernomor'] ?? 0);
            $bernomor = (int) ($row['total_bernomor'] ?? 0);
            $pdf = (int) ($row['total_pdf'] ?? 0);
            $persen = (int) ($row['persen_bernomor'] ?? 0);

            $targetBernomor += $target;
            $totalBernomor += $bernomor;
            $totalPdf += $pdf;
            $sumPersen += $persen;
            if ($target > 0 && $bernomor >= $target) {
                $lengkapNomor++;
            }

            $katKey = (string) ($row['kategori_pengadaan'] ?? 'jasa_lainnya');
            if (isset($byKategori[$katKey])) {
                $byKategori[$katKey]['count']++;
                $byKategori[$katKey]['nilai'] += $nilai;
            }
        }

        $totalPaket = count($kontrakList);
        $totalRekanan = 0;
        $totalTemplate = 0;
        try {
            $totalRekanan = (int) ($pdo->query('SELECT COUNT(*) FROM pengadaan_rekanan')->fetchColumn() ?: 0);
            $totalTemplate = (int) ($pdo->query("SELECT COUNT(*) FROM pengadaan_template WHERE modul = 'pengadaan'")->fetchColumn() ?: 0);
        } catch (Throwable) {
        }

        $ppkList = [];
        try {
            $ppkList = (new PejabatModel($pdo))->findPpkCandidates();
        } catch (Throwable) {
        }

        return [
            'total_paket' => $totalPaket,
            'total_nilai' => $totalNilai,
            'total_nilai_tahun' => $totalNilaiTahun,
            'total_dpp' => $totalDpp,
            'total_ppn' => $totalPpn,
            'total_bernomor' => $totalBernomor,
            'target_bernomor' => $targetBernomor,
            'total_pdf' => $totalPdf,
            'lengkap_nomor' => $lengkapNomor,
            'rata_kesiapan' => $totalPaket > 0 ? (int) round($sumPersen / $totalPaket) : 0,
            'total_rekanan' => $totalRekanan,
            'total_ppk' => count($ppkList),
            'total_template' => $totalTemplate,
            'by_kategori' => array_values($byKategori),
            'recent_kontrak' => array_slice($kontrakList, 0, 8),
        ];
    }
}
