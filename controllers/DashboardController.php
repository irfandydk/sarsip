<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(ROLES);

        $user = AuthHelper::user() ?? [];
        $role = AuthHelper::role();
        if ($role === 'keuangan') {
            if (!class_exists('KeuanganDashboardController')) {
                require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/controllers/KeuanganDashboardController.php';
            }
            (new KeuanganDashboardController())->index();
            return;
        }
        if ($role === 'pengadaan') {
            if (!class_exists('PengadaanDashboardController')) {
                $pengadaanCtrl = (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/controllers/PengadaanDashboardController.php';
                if (is_file($pengadaanCtrl)) {
                    require_once $pengadaanCtrl;
                }
            }
            if (class_exists('PengadaanDashboardController')) {
                (new PengadaanDashboardController())->index();
                return;
            }
            $settings = (new AppSettingModel(Database::pdo()))->get();
            $this->render('dashboard/index', [
                'pageTitle' => 'Dashboard Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
                'pageHeading' => 'Dashboard Pengadaan',
                'breadcrumb' => 'Pengadaan Barang & Jasa / Dashboard',
                'settings' => $settings,
                'user' => $user,
                'role' => $role,
                'showArsip' => false,
                'showCuti' => false,
                'showKeuangan' => false,
                'showPengadaan' => true,
                'isAdminUtama' => false,
                'arsipStats' => [],
                'cutiStats' => [],
                'keuanganStats' => [],
                'pengadaanStats' => [],
                'systemStats' => [],
                'extraScripts' => [],
            ], 'app');
            return;
        }
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $showArsip = in_array($role, ['administrator', 'admin'], true);
        $showCuti = in_array($role, ['administrator', 'kepegawaian'], true);
        $showKeuangan = in_array($role, ['administrator', 'keuangan'], true);
        $showPengadaan = in_array($role, ['administrator', 'pengadaan'], true);
        $isAdminUtama = ($role === 'administrator');

        $arsipStats = [
            'total_dokumen' => 0,
            'aktif' => 0,
            'inaktif' => 0,
            'signed' => 0,
            'total_tahun' => 0,
            'surat_masuk_tahun' => 0,
            'monthly_totals' => array_fill(0, 12, 0),
            'penomoran_belum' => 0,
            'total_pejabat' => 0,
            'recent_docs' => [],
        ];
        if ($showArsip) {
            try {
                (new RetentionService($pdo))->syncExpired();
                $summary = (new DocumentModel($pdo))->dashboardSummary((int) date('Y'));
                $arsipStats = array_merge($arsipStats, $summary);
            } catch (Throwable) {
                // Keep defaults if schema differs
            }
            try {
                $arsipStats['penomoran_belum'] = (int) ($pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE status_terpakai = 'belum'")->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
            try {
                $arsipStats['total_pejabat'] = (int) ($pdo->query("SELECT COUNT(*) FROM pejabat WHERE is_active = 'yes'")->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
        }

        $cutiStats = [
            'total_pegawai' => 0,
            'cuti_pending' => 0,
            'cuti_approved_tahun' => 0,
            'cuti_hari_ini' => 0,
            'monthly_totals' => array_fill(0, 12, 0),
            'recent_cuti' => [],
        ];
        if ($showCuti) {
            try {
                $cutiStats = array_merge($cutiStats, (new CutiModel($pdo))->dashboardSummary((int) date('Y')));
            } catch (Throwable) {
                // Keep safe defaults if schema differs
            }
        }

        $keuanganStats = [
            'total_spt' => 0,
            'sppd_aktif' => 0,
            'sppd_selesai' => 0,
            'pegawai_dinas_hari_ini' => 0,
            'total_serapan' => 0.0,
            'total_pagu' => 0.0,
            'sisa_pagu' => null,
            'over_pagu' => false,
            'breakdown_kategori' => [],
            'monthly_serapan' => array_fill(0, 12, 0.0),
            'total_mak' => 0,
            'total_sbu' => 0,
            'serapan_by_mak' => [],
            'recent_sppd' => [],
        ];
        if ($showKeuangan) {
            try {
                $tahunWita = SppdModel::currentYearWita();
                $sppdModel = new SppdModel($pdo);
                $keuanganStats = array_merge($keuanganStats, $sppdModel->dashboardMetrics($tahunWita));
                $keuanganStats['recent_sppd'] = $sppdModel->recentTrips(5);
                $keuanganStats['serapan_by_mak'] = (new MasterMakModel($pdo))->serapanByMak($tahunWita, MasterMakModel::SCOPE_PERJADIN);
            } catch (Throwable $e) {
                error_log('DashboardController keuangan summary error: ' . $e->getMessage());
            }
        }

        $pengadaanStats = [
            'total_paket' => 0,
            'total_nilai' => 0.0,
            'total_nilai_tahun' => 0.0,
            'total_bernomor' => 0,
            'target_bernomor' => 0,
            'total_pdf' => 0,
            'lengkap_nomor' => 0,
            'rata_kesiapan' => 0,
            'total_rekanan' => 0,
            'total_ppk' => 0,
            'total_template' => 0,
        ];
        if ($showPengadaan) {
            try {
                if (!class_exists('PengadaanDashboardController')) {
                    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/controllers/PengadaanDashboardController.php';
                }
                $pengadaanStats = array_merge($pengadaanStats, PengadaanDashboardController::summaryStats($pdo, (int) date('Y')));
            } catch (Throwable $e) {
                error_log('DashboardController pengadaan summary error: ' . $e->getMessage());
            }
        }

        $systemStats = [
            'total_users' => 0,
            'total_pejabat' => 0,
        ];
        if ($isAdminUtama) {
            try {
                $systemStats['total_users'] = (int) ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() ?: 0);
                $systemStats['total_pejabat'] = (int) ($pdo->query('SELECT COUNT(*) FROM pejabat')->fetchColumn() ?: 0);
            } catch (Throwable) {
            }
        }

        $this->render('dashboard/index', [
            'pageTitle' => 'Dashboard — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Dashboard',
            'breadcrumb' => 'Ringkasan operasional · ' . (ROLE_LABELS[$role] ?? ucfirst($role)),
            'settings' => $settings,
            'user' => $user,
            'role' => $role,
            'showArsip' => $showArsip,
            'showCuti' => $showCuti,
            'showKeuangan' => $showKeuangan,
            'showPengadaan' => $showPengadaan,
            'isAdminUtama' => $isAdminUtama,
            'arsipStats' => $arsipStats,
            'cutiStats' => $cutiStats,
            'keuanganStats' => $keuanganStats,
            'pengadaanStats' => $pengadaanStats,
            'systemStats' => $systemStats,
            'extraScripts' => ($showArsip || $showCuti || $showKeuangan) ? ['vendor/chartjs/chart.umd.min.js'] : [],
        ], 'app');
    }
}
