<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('DocumentModel')) {
    require_once $sarsipRoot . '/models/DocumentModel.php';
}

final class LaporanArsipController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $jenisList = (new JenisNaskahModel($pdo))->all(false, false);
        $klasList = (new KlasifikasiModel($pdo))->all();
        $availableYears = $docModel->availableYears();

        $today = RetentionService::todayWita();
        $currentYear = (int) substr($today, 0, 4);
        $activeTab = strtolower(trim((string) ($_GET['tab'] ?? 'periode'))) === 'tahunan' ? 'tahunan' : 'periode';

        $tglAwal = $this->sanitizeDate((string) ($_GET['tgl_awal'] ?? ''), date('Y-m-01', strtotime($today)));
        $tglAkhir = $this->sanitizeDate((string) ($_GET['tgl_akhir'] ?? ''), $today);
        if ($tglAwal > $tglAkhir) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }

        $kategori = trim((string) ($_GET['kategori'] ?? ''));
        $kodeKlas = trim((string) ($_GET['kode_klas'] ?? ''));
        $statusRetensi = trim((string) ($_GET['status_retensi'] ?? ''));
        if (!in_array($statusRetensi, ['aktif', 'inaktif'], true)) {
            $statusRetensi = '';
        }
        $orientasi = strtoupper(trim((string) ($_GET['orientasi'] ?? 'P'))) === 'L' ? 'L' : 'P';

        $periodeDocs = $docModel->listByFilter([
            'tgl_awal' => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'kategori' => $kategori,
            'kode_klas' => $kodeKlas,
            'status_retensi' => $statusRetensi,
            'order' => 'asc',
        ]);

        $tahun = isset($_GET['tahun']) ? (int) $_GET['tahun'] : $currentYear;
        if ($tahun < 1900 || $tahun > 2150) {
            $tahun = $currentYear;
        }
        if (!in_array($tahun, $availableYears, true)) {
            $availableYears[] = $tahun;
            rsort($availableYears);
        }

        $matrix = $docModel->yearlyMatrix($tahun);
        $yearlyDocs = $docModel->listByFilter([
            'tahun' => $tahun,
            'order' => 'asc',
        ]);

        $this->render('arsip/laporan', [
            'pageTitle' => 'Laporan Arsip & Matriks Tahunan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pusat Laporan Arsip & Persuratan',
            'breadcrumb' => 'Arsip & Persuratan / Laporan Arsip',
            'settings' => $settings,
            'activeTab' => $activeTab,
            'jenisList' => $jenisList,
            'klasList' => $klasList,
            'tglAwal' => $tglAwal,
            'tglAkhir' => $tglAkhir,
            'kategori' => $kategori,
            'kodeKlas' => $kodeKlas,
            'statusRetensi' => $statusRetensi,
            'orientasi' => $orientasi,
            'periodeDocs' => $periodeDocs,
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'matrix' => $matrix,
            'yearlyDocs' => $yearlyDocs,
            'extraScripts' => ['vendor/chartjs/chart.umd.min.js'],
        ], 'app');
    }

    public function cetakPeriode(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $today = RetentionService::todayWita();
        $tglAwal = $this->sanitizeDate((string) ($_GET['tgl_awal'] ?? ''), date('Y-m-01', strtotime($today)));
        $tglAkhir = $this->sanitizeDate((string) ($_GET['tgl_akhir'] ?? ''), $today);
        if ($tglAwal > $tglAkhir) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }

        $kategori = trim((string) ($_GET['kategori'] ?? ''));
        $kodeKlas = trim((string) ($_GET['kode_klas'] ?? ''));
        $statusRetensi = trim((string) ($_GET['status_retensi'] ?? ''));
        if (!in_array($statusRetensi, ['aktif', 'inaktif'], true)) {
            $statusRetensi = '';
        }
        $orientasi = strtoupper(trim((string) ($_GET['orientasi'] ?? 'P'))) === 'L' ? 'landscape' : 'portrait';

        $docs = (new DocumentModel($pdo))->listByFilter([
            'tgl_awal' => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'kategori' => $kategori,
            'kode_klas' => $kodeKlas,
            'status_retensi' => $statusRetensi,
            'order' => 'asc',
        ]);

        $this->render('arsip/cetak_laporan', [
            'pageTitle' => 'Cetak Laporan Arsip Periode',
            'orientation' => $orientasi,
            'settings' => $settings,
            'tglAwal' => $tglAwal,
            'tglAkhir' => $tglAkhir,
            'kategori' => $kategori,
            'kodeKlas' => $kodeKlas,
            'statusRetensi' => $statusRetensi,
            'docs' => $docs,
            'printedAt' => $today,
        ], 'print');
    }

    public function cetakTahunan(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $today = RetentionService::todayWita();
        $currentYear = (int) substr($today, 0, 4);

        $tahun = isset($_GET['tahun']) ? (int) $_GET['tahun'] : $currentYear;
        if ($tahun < 1900 || $tahun > 2150) {
            $tahun = $currentYear;
        }

        $mode = strtolower(trim((string) ($_GET['mode'] ?? 'rekap'))) === 'lengkap' ? 'lengkap' : 'rekap';
        $orientasi = strtoupper(trim((string) ($_GET['orientasi'] ?? ($mode === 'rekap' ? 'L' : 'L')))) === 'P'
            ? 'portrait'
            : 'landscape';

        $matrix = $docModel->yearlyMatrix($tahun);
        $docs = $mode === 'lengkap'
            ? $docModel->listByFilter(['tahun' => $tahun, 'order' => 'asc'])
            : [];

        $this->render('arsip/cetak_laporan_tahunan', [
            'pageTitle' => 'Cetak Laporan Tahunan Arsip ' . $tahun,
            'orientation' => $orientasi,
            'settings' => $settings,
            'tahun' => $tahun,
            'mode' => $mode,
            'matrix' => $matrix,
            'docs' => $docs,
            'printedAt' => $today,
        ], 'print');
    }

    private function sanitizeDate(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        return RetentionService::isValidDate($trimmed) ? $trimmed : $fallback;
    }
}
