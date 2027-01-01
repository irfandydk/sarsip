<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(ROLES);

        $user = AuthHelper::user() ?? [];
        $role = AuthHelper::role();
        if ($role === 'keuangan' && !PermissionService::hasCustomPermissions($user)) {
            if (!class_exists('KeuanganDashboardController')) {
                require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/controllers/KeuanganDashboardController.php';
            }
            (new KeuanganDashboardController())->index();
            return;
        }
        if ($role === 'pengadaan' && !PermissionService::hasCustomPermissions($user)) {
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

        $showArsip = AuthHelper::can('arsip', 'view');
        $showCuti = AuthHelper::can('kepegawaian', 'view');
        $showKeuangan = AuthHelper::can('keuangan', 'view');
        $showPengadaan = AuthHelper::can('pengadaan', 'view');
        $isAdminUtama = ($role === 'administrator');

        $selectedYear = YearContextHelper::activeYear();
        $tahunAktif = $selectedYear > 0 ? $selectedYear : YearContextHelper::currentYearWita();
        $arsipStats = [
            'tahun' => $tahunAktif,
            'total_dokumen' => 0,
            'aktif' => 0,
            'inaktif' => 0,
            'signed' => 0,
            'total_tahun' => 0,
            'surat_masuk_tahun' => 0,
            'penomoran_belum' => 0,
            'category_stats' => [],
            'recent_docs' => [],
        ];
        if ($showArsip) {
            try {
                (new RetentionService($pdo))->syncExpired();
                $summary = (new DocumentModel($pdo))->dashboardSummary($tahunAktif);
                $arsipStats = array_merge($arsipStats, $summary);
            } catch (Throwable) {
                // Keep defaults if schema differs
            }
            try {
                if ($selectedYear > 0) {
                    $penStmt = $pdo->prepare(
                        "SELECT COUNT(*) FROM penomoran_surat WHERE status_terpakai = 'belum' AND tanggal >= ? AND tanggal < ?"
                    );
                    $penStmt->execute([
                        sprintf('%04d-01-01', $selectedYear),
                        sprintf('%04d-01-01', $selectedYear + 1),
                    ]);
                    $arsipStats['penomoran_belum'] = (int) ($penStmt->fetchColumn() ?: 0);
                } else {
                    $arsipStats['penomoran_belum'] = (int) ($pdo->query("SELECT COUNT(*) FROM penomoran_surat WHERE status_terpakai = 'belum'")->fetchColumn() ?: 0);
                }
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
                $cutiStats = array_merge($cutiStats, (new CutiModel($pdo))->dashboardSummary($tahunAktif));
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
                $tahunWita = $tahunAktif;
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
                $pengadaanStats = array_merge($pengadaanStats, PengadaanDashboardController::summaryStats($pdo, $selectedYear));
            } catch (Throwable $e) {
                error_log('DashboardController pengadaan summary error: ' . $e->getMessage());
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
            'extraScripts' => [],
        ], 'app');
    }
}
