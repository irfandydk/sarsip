<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('SppdArsipModel')) {
    require_once $sarsipRoot . '/models/SppdArsipModel.php';
}

final class KeuanganDashboardController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sppdModel = new SppdModel($pdo);
        $makModel = new MasterMakModel($pdo);
        $arsipModel = new SppdArsipModel($pdo);

        $defaultYear = SppdModel::currentYearWita();

        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? (int) $_GET['tahun'] : $defaultYear;
        if ($tahun < 2000 || $tahun > 2155) {
            $tahun = $defaultYear;
        }

        $metrics = $sppdModel->dashboardMetrics($tahun);
        $serapanByMak = $makModel->serapanByMak($tahun, MasterMakModel::SCOPE_PERJADIN);
        $tripsByMak = $sppdModel->tripsByMakForYear($tahun);
        $selesaiTrips = $arsipModel->listCompletedTripsWithPipeline(['tahun' => $tahun]);
        $dokumenTerkini = $sppdModel->recentTrips(50);

        $tahunList = array_unique(array_merge([$tahun], $sppdModel->tahunList(), $makModel->tahunList()));
        rsort($tahunList);

        $routeMap = require SARSIP_ROOT . '/config/routes.php';
        $pageRoutes = is_array($routeMap['page'] ?? null) ? $routeMap['page'] : [];
        $availableRoutes = [
            'sppd_form' => isset($pageRoutes['sppd_form']),
            'sppd_list' => isset($pageRoutes['sppd_list']),
            'sppd_detail' => isset($pageRoutes['sppd_detail']),
            'sppd_arsip' => isset($pageRoutes['sppd_arsip']),
            'laporan_keuangan' => isset($pageRoutes['laporan_keuangan']),
        ];

        $this->render('keuangan/dashboard', [
            'pageTitle' => 'Dashboard Keuangan E-SPPD — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Dashboard Keuangan E-SPPD',
            'breadcrumb' => 'Keuangan (E-SPPD) / Ringkasan Anggaran & Perjalanan Dinas',
            'settings' => $settings,
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'metrics' => $metrics,
            'serapanByMak' => $serapanByMak,
            'tripsByMak' => $tripsByMak,
            'selesaiTrips' => $selesaiTrips,
            'dokumenTerkini' => $dokumenTerkini,
            'availableRoutes' => $availableRoutes,
            'extraScripts' => [
                'js/keuangan_dashboard.js',
            ],
        ], 'app');
    }
}
