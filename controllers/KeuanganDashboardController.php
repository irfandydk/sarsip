<?php
declare(strict_types=1);

final class KeuanganDashboardController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sppdModel = new SppdModel($pdo);
        $makModel = new MasterMakModel($pdo);

        $today = SppdModel::todayWita();
        $defaultYear = SppdModel::currentYearWita();
        $defaultMonth = SppdModel::currentMonthWita();

        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? (int) $_GET['tahun'] : $defaultYear;
        if ($tahun < 2000 || $tahun > 2155) {
            $tahun = $defaultYear;
        }

        $bulan = isset($_GET['bulan']) && $_GET['bulan'] !== '' ? (int) $_GET['bulan'] : $defaultMonth;
        if ($bulan < 1 || $bulan > 12) {
            $bulan = $defaultMonth;
        }

        $prevMonth = $bulan - 1;
        $prevYear = $tahun;
        if ($prevMonth < 1) {
            $prevMonth = 12;
            $prevYear = max(2000, $tahun - 1);
        }

        $nextMonth = $bulan + 1;
        $nextYear = $tahun;
        if ($nextMonth > 12) {
            $nextMonth = 1;
            $nextYear = min(2155, $tahun + 1);
        }

        $metrics = $sppdModel->dashboardMetrics($tahun);
        $serapanByMak = $makModel->serapanByMak($tahun);
        $agendaHariIni = $sppdModel->agendaHariIni($today);
        $calendarEvents = $sppdModel->calendarEvents($tahun, $bulan);
        $dokumenTerkini = $sppdModel->recentTrips(50);

        $tahunList = array_unique(array_merge([$tahun], $sppdModel->tahunList(), $makModel->tahunList()));
        rsort($tahunList);

        $routeMap = require SARSIP_ROOT . '/config/routes.php';
        $pageRoutes = is_array($routeMap['page'] ?? null) ? $routeMap['page'] : [];
        $availableRoutes = [
            'sppd_form' => isset($pageRoutes['sppd_form']),
            'sppd_list' => isset($pageRoutes['sppd_list']),
            'sppd_detail' => isset($pageRoutes['sppd_detail']),
            'laporan_keuangan' => isset($pageRoutes['laporan_keuangan']),
        ];

        $this->render('keuangan/dashboard', [
            'pageTitle' => 'Dashboard Keuangan E-SPPD — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Dashboard Keuangan E-SPPD',
            'breadcrumb' => 'Keuangan (E-SPPD) / Monitoring & Kalender Dinas',
            'settings' => $settings,
            'today' => $today,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'prevMonth' => $prevMonth,
            'prevYear' => $prevYear,
            'nextMonth' => $nextMonth,
            'nextYear' => $nextYear,
            'tahunList' => $tahunList,
            'metrics' => $metrics,
            'serapanByMak' => $serapanByMak,
            'agendaHariIni' => $agendaHariIni,
            'calendarEvents' => $calendarEvents,
            'dokumenTerkini' => $dokumenTerkini,
            'availableRoutes' => $availableRoutes,
        ], 'app');
    }
}
