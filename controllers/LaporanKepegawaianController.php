<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/models/AppSettingModel.php',
    '/models/PegawaiModel.php',
    '/models/CutiModel.php',
    '/services/KepegawaianReportService.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class LaporanKepegawaianController extends Controller
{
    private const ALLOWED_TABS = ['jabatan', 'golongan', 'monitoring', 'cuti'];

    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $tab = strtolower(trim((string) ($_GET['tab'] ?? 'jabatan')));
        if (!in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'jabatan';
        }

        $currYear = (int) date('Y');
        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : $currYear;

        $today = date('Y-m-d');
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $pegawaiList = (new PegawaiModel($pdo))->all();
        $totalPegawai = count($pegawaiList);

        $jabatanReport = [];
        $golonganReport = [];
        $monitoringReport = [];
        $cutiLaporan = [];
        $tahunList = range($currYear - 2, $currYear + 2);
        rsort($tahunList);

        if ($tab === 'jabatan') {
            $jabatanReport = KepegawaianReportService::buildJabatanReport($pegawaiList, $today);
        } elseif ($tab === 'golongan') {
            $golonganReport = KepegawaianReportService::buildGolonganReport($pegawaiList);
        } elseif ($tab === 'monitoring') {
            $monitoringReport = KepegawaianReportService::buildMonitoringReport($pegawaiList, $tahun, $today);
        } else {
            $cutiModel = new CutiModel($pdo);
            $cutiLaporan = $cutiModel->laporanTahunan($tahun);
            $avail = $cutiModel->tahunTersedia();
            if ($avail !== []) {
                $tahunList = $avail;
            }
            if (!in_array($tahun, $tahunList, true)) {
                $tahunList[] = $tahun;
            }
            rsort($tahunList);
        }

        $tabTitles = [
            'jabatan' => 'Statistik Jabatan & Jenjang',
            'golongan' => 'Rekapitulasi Pangkat & Golongan',
            'monitoring' => 'Monitoring BUP, KGB & Satyalancana',
            'cuti' => 'Laporan Rekapitulasi Cuti',
        ];

        $this->render('kepegawaian/laporan_kepegawaian', [
            'pageTitle' => 'Laporan Kepegawaian — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Laporan Kepegawaian',
            'breadcrumb' => 'Laporan / ' . ($tabTitles[$tab] ?? 'Kepegawaian'),
            'settings' => $settings,
            'activeTab' => $tab,
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'today' => $today,
            'totalPegawai' => $totalPegawai,
            'jabatanReport' => $jabatanReport,
            'golonganReport' => $golonganReport,
            'monitoringReport' => $monitoringReport,
            'cutiLaporan' => $cutiLaporan,
        ], 'app');
    }

    public function cetak(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $tab = strtolower(trim((string) ($_GET['tab'] ?? 'jabatan')));
        if ($tab === 'cuti') {
            $tahun = isset($_GET['tahun']) && is_numeric($_GET['tahun']) ? (int) $_GET['tahun'] : (int) date('Y');
            $this->redirect(AppUrlHelper::url('?page=cetak_laporan_cuti&tahun=' . $tahun));
        }
        if (!in_array($tab, ['jabatan', 'golongan', 'monitoring'], true)) {
            $tab = 'jabatan';
        }

        $currYear = (int) date('Y');
        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : $currYear;

        $today = date('Y-m-d');
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $pegawaiList = (new PegawaiModel($pdo))->all();

        $report = match ($tab) {
            'golongan' => KepegawaianReportService::buildGolonganReport($pegawaiList),
            'monitoring' => KepegawaianReportService::buildMonitoringReport($pegawaiList, $tahun, $today),
            default => KepegawaianReportService::buildJabatanReport($pegawaiList, $today),
        };

        $titles = [
            'jabatan' => 'Cetak Statistik Jabatan & Jenjang',
            'golongan' => 'Cetak Rekapitulasi Pangkat & Golongan',
            'monitoring' => 'Cetak Monitoring BUP, KGB & Satyalancana ' . $tahun,
        ];

        $this->render('kepegawaian/cetak_laporan_kepegawaian', [
            'pageTitle' => $titles[$tab],
            'orientation' => 'landscape',
            'settings' => $settings,
            'tab' => $tab,
            'tahun' => $tahun,
            'printedAt' => $today,
            'report' => $report,
        ], 'print');
    }

    public function exportCsv(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $tab = strtolower(trim((string) ($_GET['tab'] ?? 'jabatan')));
        if (!in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'jabatan';
        }
        $currYear = (int) date('Y');
        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : $currYear;

        $today = date('Y-m-d');
        $pdo = Database::pdo();
        $pegawaiList = (new PegawaiModel($pdo))->all();
        $filename = 'laporan_kepegawaian_' . $tab . '_' . $tahun . '_' . date('Ymd_His') . '.csv';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . SecurityHelper::sanitizeFilename($filename) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }
        fwrite($out, "\xEF\xBB\xBF");
        $esc = static fn (mixed $v): string => SecurityHelper::sanitizeCsvCell((string) $v);

        if ($tab === 'jabatan') {
            $rep = KepegawaianReportService::buildJabatanReport($pegawaiList, $today);
            fputcsv($out, ['No', 'Nama Lengkap', 'NIP', 'Status Kepegawaian', 'Kelompok Jabatan', 'Jenjang / Kelas', 'Jabatan', 'Unit Kerja', 'TMT Jabatan', 'Lama Menjabat'], ';', '"', '\\');
            foreach ($rep['rows'] as $i => $r) {
                fputcsv($out, [
                    $i + 1,
                    $esc($r['nama_lengkap'] ?? ''),
                    $esc($r['nip'] ?? ''),
                    $esc($r['status_label'] ?? ''),
                    $esc($r['group_label'] ?? ''),
                    $esc($r['jenjang'] ?? ''),
                    $esc($r['jabatan'] ?? ''),
                    $esc($r['unit_short'] ?? ''),
                    $esc($r['tmt_jabatan_clean'] ?? ''),
                    $esc($r['lama_menjabat_label'] ?? '-'),
                ], ';', '"', '\\');
            }
        } elseif ($tab === 'golongan') {
            $rep = KepegawaianReportService::buildGolonganReport($pegawaiList);
            fputcsv($out, ['No', 'Nama Lengkap', 'NIP', 'Status Kepegawaian', 'Kelompok Golongan / Status', 'Pangkat / Golongan', 'Ruang', 'Jabatan', 'Unit Kerja'], ';', '"', '\\');
            foreach ($rep['rows'] as $i => $r) {
                fputcsv($out, [
                    $i + 1,
                    $esc($r['nama_lengkap'] ?? ''),
                    $esc($r['nip'] ?? ''),
                    $esc($r['status_label'] ?? ''),
                    $esc($r['golongan_label'] ?? ''),
                    $esc($r['pangkat_golongan'] ?? ''),
                    $esc($r['ruang'] ?? '-'),
                    $esc($r['jabatan'] ?? ''),
                    $esc($r['unit_short'] ?? ''),
                ], ';', '"', '\\');
            }
        } elseif ($tab === 'monitoring') {
            $rep = KepegawaianReportService::buildMonitoringReport($pegawaiList, $tahun, $today);
            fputcsv($out, ['Jenis Monitoring', 'Nama Lengkap', 'NIP', 'Status', 'Jabatan / Pangkat', 'Unit Kerja', 'Tanggal Acuan', 'Keterangan'], ';', '"', '\\');
            foreach ($rep['bup_rows'] as $r) {
                fputcsv($out, [
                    'Proyeksi BUP',
                    $esc($r['nama_lengkap']),
                    $esc($r['nip']),
                    $esc($r['status_label']),
                    $esc($r['jabatan']),
                    $esc($r['unit_short']),
                    $esc($r['tmt_pensiun']),
                    $esc('BUP ' . $r['bup_usia'] . ' th | ' . $r['bup_status_label'] . ' (' . $r['sisa_label'] . ')'),
                ], ';', '"', '\\');
            }
            foreach ($rep['kgb_rows'] as $r) {
                $tglKgbCsv = !empty($r['tgl_tahun_acuan']) ? (string) $r['tgl_tahun_acuan'] : (string) $r['kgb_berikutnya'];
                $ketKgb = $r['kgb_status_label'] . ' | MK: ' . $r['masa_kerja_label'];
                if (!empty($r['tgl_tahun_acuan']) && $r['tgl_tahun_acuan'] !== $r['kgb_berikutnya']) {
                    $ketKgb .= ' | KGB Berikutnya: ' . $r['kgb_berikutnya'];
                }
                fputcsv($out, [
                    'Jadwal KGB',
                    $esc($r['nama_lengkap']),
                    $esc($r['nip']),
                    $esc($r['status_label']),
                    $esc($r['pangkat_golongan']),
                    $esc($r['unit_short']),
                    $esc($tglKgbCsv),
                    $esc($ketKgb),
                ], ';', '"', '\\');
            }
            foreach ($rep['slks_rows'] as $r) {
                fputcsv($out, [
                    'Satyalancana',
                    $esc($r['nama_lengkap']),
                    $esc($r['nip']),
                    'PNS',
                    $esc($r['pangkat_golongan']),
                    $esc($r['unit_short']),
                    $esc($r['tgl_milestone'] !== '' ? $r['tgl_milestone'] : '-'),
                    $esc('Saat ini: ' . $r['tingkat_sekarang'] . ($r['kandidat_tahun_ini'] ? (' | Kandidat ' . $tahun . ': ' . $r['kandidat_label']) : '')),
                ], ';', '"', '\\');
            }
        } else {
            $cutiRows = (new CutiModel($pdo))->laporanTahunan($tahun);
            fputcsv($out, ['No', 'Nama Lengkap', 'NIP', 'Jabatan', 'Cuti Tahunan Diambil (hr)', 'Cuti Lainnya Diambil (hr)', 'Sisa N-2', 'Sisa N-1', 'Sisa N', 'Total Sisa (hr)'], ';', '"', '\\');
            foreach ($cutiRows as $i => $r) {
                fputcsv($out, [
                    $i + 1,
                    $esc($r['nama_lengkap'] ?? ''),
                    $esc($r['nip'] ?? ''),
                    $esc($r['jabatan'] ?? ''),
                    (int) ($r['tahunan_diambil'] ?? 0),
                    (int) ($r['lainnya_diambil'] ?? 0),
                    (int) ($r['sisa_n2'] ?? 0),
                    (int) ($r['sisa_n1'] ?? 0),
                    (int) ($r['sisa_n'] ?? 0),
                    (int) ($r['total_sisa'] ?? 0),
                ], ';', '"', '\\');
            }
        }

        fclose($out);
        exit;
    }
}
