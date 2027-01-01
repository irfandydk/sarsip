<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('DocumentModel')) {
    require_once $sarsipRoot . '/models/DocumentModel.php';
}
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
}
if (!class_exists('ArsipExcelExportService')) {
    require_once $sarsipRoot . '/services/ArsipExcelExportService.php';
}
if (!class_exists('AskiReportService')) {
    require_once $sarsipRoot . '/services/AskiReportService.php';
}

final class LaporanArsipController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];
    private const VALID_TABS = ['daftar_berkas', 'daftar_isi', 'aski', 'buku_registrasi', 'periode', 'tahunan'];

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $berkasModel = new ArsipBerkasModel($pdo);
        $jenisList = (new JenisNaskahModel($pdo))->listForArsipReport();
        $klasList = (new KlasifikasiModel($pdo))->all();

        $today = RetentionService::todayWita();
        $currentYear = (int) substr($today, 0, 4);

        $rawTab = strtolower(trim((string) ($_GET['tab'] ?? 'daftar_berkas')));
        $activeTab = in_array($rawTab, self::VALID_TABS, true) ? $rawTab : 'daftar_berkas';

        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;
        $availableYears = $this->resolveAvailableYears($pdo, $docModel, $currentYear, $tahun);

        $statusGroup = $this->sanitizeStatusGroup((string) ($_GET['status'] ?? 'semua'));
        $includeMusnah = !empty($_GET['include_musnah']) && (string) $_GET['include_musnah'] !== '0';

        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);
        $unfiledDocsCount = $berkasModel->countUnfiledDocs(['tahun' => $tahun]);

        $groups = [];
        $askiReport = [];
        $bukuRows = [];
        $jenisSurat = trim((string) ($_GET['jenis_surat'] ?? ''));
        if ($jenisSurat === '') {
            $jenisSurat = !empty($jenisList[0]['nama_jenis']) ? (string) $jenisList[0]['nama_jenis'] : 'Surat Keputusan';
        }
        $includeBelumArsip = !empty($_GET['include_belum_arsip']) && (string) $_GET['include_belum_arsip'] !== '0';
        $bukuTglAwal = trim((string) ($_GET['reg_tgl_awal'] ?? ''));
        $bukuTglAkhir = trim((string) ($_GET['reg_tgl_akhir'] ?? ''));
        if ($bukuTglAwal !== '' && !RetentionService::isValidDate($bukuTglAwal)) {
            $bukuTglAwal = '';
        }
        if ($bukuTglAkhir !== '' && !RetentionService::isValidDate($bukuTglAkhir)) {
            $bukuTglAkhir = '';
        }
        if ($bukuTglAwal !== '' && $bukuTglAkhir !== '' && $bukuTglAwal > $bukuTglAkhir) {
            [$bukuTglAwal, $bukuTglAkhir] = [$bukuTglAkhir, $bukuTglAwal];
        }

        if ($activeTab === 'daftar_berkas') {
            $groups = $this->fetchBerkasGroups($pdo, $berkasModel, $tahun, $statusGroup, $includeMusnah, false);
        } elseif ($activeTab === 'daftar_isi') {
            $groups = $this->fetchBerkasGroups($pdo, $berkasModel, $tahun, $statusGroup, $includeMusnah, true);
        } elseif ($activeTab === 'aski') {
            $askiReport = (new AskiReportService($pdo))->build($tahun);
        } elseif ($activeTab === 'buku_registrasi') {
            $bukuRows = $this->fetchBukuRegistrasiRows($pdo, $tahun, $jenisSurat, $bukuTglAwal, $bukuTglAkhir, $includeBelumArsip);
        }

        // Preserve existing Periode & Tahunan Matriks data for zero regression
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

        $periodeDocs = $activeTab === 'periode'
            ? $docModel->listByFilter([
                'tgl_awal' => $tglAwal,
                'tgl_akhir' => $tglAkhir,
                'kategori' => $kategori,
                'kode_klas' => $kodeKlas,
                'status_retensi' => $statusRetensi,
                'order' => 'asc',
            ])
            : [];

        $matrix = $activeTab === 'tahunan'
            ? $docModel->yearlyMatrix($tahun)
            : ['categories' => [], 'months' => [], 'totals' => []];
        $yearlyDocs = $activeTab === 'tahunan'
            ? $docModel->listByFilter([
                'tahun' => $tahun,
                'order' => 'asc',
            ])
            : [];

        $extraScripts = $activeTab === 'tahunan' ? ['vendor/chartjs/chart.umd.min.js'] : [];

        $this->render('arsip/laporan', [
            'pageTitle' => 'Laporan Arsip & ASKI — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pusat Laporan Arsip & Persuratan',
            'breadcrumb' => 'Arsip & Persuratan / Laporan Arsip',
            'settings' => $settings,
            'activeTab' => $activeTab,
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'statusGroup' => $statusGroup,
            'includeMusnah' => $includeMusnah,
            'meta' => $meta,
            'signers' => $signers,
            'unfiledDocsCount' => $unfiledDocsCount,
            'groups' => $groups,
            'askiReport' => $askiReport,
            'bukuRows' => $bukuRows,
            'jenisSurat' => $jenisSurat,
            'includeBelumArsip' => $includeBelumArsip,
            'bukuTglAwal' => $bukuTglAwal,
            'bukuTglAkhir' => $bukuTglAkhir,
            'jenisList' => $jenisList,
            'klasList' => $klasList,
            'tglAwal' => $tglAwal,
            'tglAkhir' => $tglAkhir,
            'kategori' => $kategori,
            'kodeKlas' => $kodeKlas,
            'statusRetensi' => $statusRetensi,
            'orientasi' => $orientasi,
            'periodeDocs' => $periodeDocs,
            'matrix' => $matrix,
            'yearlyDocs' => $yearlyDocs,
            'extraScripts' => $extraScripts,
        ], 'app');
    }

    public function cetakDaftarBerkas(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $berkasModel = new ArsipBerkasModel($pdo);
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;
        $statusGroup = $this->sanitizeStatusGroup((string) ($_GET['status'] ?? 'semua'));
        $includeMusnah = !empty($_GET['include_musnah']) && (string) $_GET['include_musnah'] !== '0';

        $groups = $this->fetchBerkasGroups($pdo, $berkasModel, $tahun, $statusGroup, $includeMusnah, false);
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);

        $this->render('arsip/cetak_daftar_berkas', [
            'pageTitle' => 'Daftar Berkas Tahun ' . $tahun,
            'orientation' => 'landscape',
            'groups' => $groups,
            'meta' => $meta,
            'signers' => $signers,
            'tahun' => $tahun,
            'statusGroup' => $statusGroup,
            'includeMusnah' => $includeMusnah,
        ], 'print');
    }

    public function cetakDaftarIsiBerkas(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $berkasModel = new ArsipBerkasModel($pdo);
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;
        $statusGroup = $this->sanitizeStatusGroup((string) ($_GET['status'] ?? 'semua'));
        $includeMusnah = !empty($_GET['include_musnah']) && (string) $_GET['include_musnah'] !== '0';

        $groups = $this->fetchBerkasGroups($pdo, $berkasModel, $tahun, $statusGroup, $includeMusnah, true);
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);

        $this->render('arsip/cetak_daftar_isi_berkas', [
            'pageTitle' => 'Daftar Isi Berkas Tahun ' . $tahun,
            'orientation' => 'landscape',
            'groups' => $groups,
            'meta' => $meta,
            'signers' => $signers,
            'tahun' => $tahun,
            'statusGroup' => $statusGroup,
            'includeMusnah' => $includeMusnah,
        ], 'print');
    }

    public function cetakRekapAski(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $today = RetentionService::todayWita();
        $currentYear = (int) substr($today, 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;

        $askiReport = (new AskiReportService($pdo))->build($tahun);
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);

        $this->render('arsip/cetak_rekap_aski', [
            'pageTitle' => 'Rekap ASKI Unit Pengolah Tahun ' . $tahun,
            'orientation' => 'landscape',
            'askiReport' => $askiReport,
            'meta' => $meta,
            'signers' => $signers,
            'printedAt' => $today,
        ], 'print');
    }

    public function exportDaftarBerkasXlsx(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $berkasModel = new ArsipBerkasModel($pdo);
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;
        $statusGroup = $this->sanitizeStatusGroup((string) ($_GET['status'] ?? 'semua'));
        $includeMusnah = !empty($_GET['include_musnah']) && (string) $_GET['include_musnah'] !== '0';

        $groups = $this->fetchBerkasGroups($pdo, $berkasModel, $tahun, $statusGroup, $includeMusnah, false);
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);

        $this->exportViaTempXlsx(
            "Daftar_Berkas_Tahun_{$tahun}.xlsx",
            static function (string $tmpXlsx) use ($groups, $meta, $signers, $tahun): void {
                ArsipExcelExportService::buildDaftarBerkas($groups, $meta, $signers, $tahun, $tmpXlsx);
            },
            'Daftar Berkas'
        );
    }

    public function exportDaftarIsiBerkasXlsx(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $berkasModel = new ArsipBerkasModel($pdo);
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;
        $statusGroup = $this->sanitizeStatusGroup((string) ($_GET['status'] ?? 'semua'));
        $includeMusnah = !empty($_GET['include_musnah']) && (string) $_GET['include_musnah'] !== '0';

        $groups = $this->fetchBerkasGroups($pdo, $berkasModel, $tahun, $statusGroup, $includeMusnah, true);
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);

        $this->exportViaTempXlsx(
            "Daftar_Isi_Berkas_Tahun_{$tahun}.xlsx",
            static function (string $tmpXlsx) use ($groups, $meta, $signers, $tahun): void {
                ArsipExcelExportService::buildDaftarIsiBerkas($groups, $meta, $signers, $tahun, $tmpXlsx);
            },
            'Daftar Isi Berkas'
        );
    }

    public function exportRekapAskiXlsx(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;
        $askiReport = (new AskiReportService($pdo))->build($tahun);

        $this->exportViaTempXlsx(
            "Rekap_ASKI_UP_Tahun_{$tahun}.xlsx",
            static function (string $tmpXlsx) use ($askiReport, $signers, $meta): void {
                ArsipExcelExportService::buildRekapAski($askiReport, $tmpXlsx, $signers, $meta);
            },
            'Rekap ASKI UP'
        );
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

        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;

        $mode = strtolower(trim((string) ($_GET['mode'] ?? 'rekap'))) === 'lengkap' ? 'lengkap' : 'rekap';
        $orientasi = strtoupper(trim((string) ($_GET['orientasi'] ?? 'L'))) === 'P'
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

    public function cetakBukuRegistrasi(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $today = RetentionService::todayWita();
        $currentYear = (int) substr($today, 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;

        $jenisSurat = trim((string) ($_GET['jenis_surat'] ?? 'Surat Keputusan'));
        if ($jenisSurat === '') {
            $jenisSurat = 'Surat Keputusan';
        }
        $tglAwal = trim((string) ($_GET['reg_tgl_awal'] ?? ''));
        $tglAkhir = trim((string) ($_GET['reg_tgl_akhir'] ?? ''));
        if ($tglAwal !== '' && !RetentionService::isValidDate($tglAwal)) {
            $tglAwal = '';
        }
        if ($tglAkhir !== '' && !RetentionService::isValidDate($tglAkhir)) {
            $tglAkhir = '';
        }
        if ($tglAwal !== '' && $tglAkhir !== '' && $tglAwal > $tglAkhir) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }
        $includeBelumArsip = !empty($_GET['include_belum_arsip']) && (string) $_GET['include_belum_arsip'] !== '0';
        $orientasi = strtoupper(trim((string) ($_GET['orientasi'] ?? 'P'))) === 'L' ? 'landscape' : 'portrait';

        $rows = $this->fetchBukuRegistrasiRows($pdo, $tahun, $jenisSurat, $tglAwal, $tglAkhir, $includeBelumArsip);
        $jenisLabel = $jenisSurat === '__SEMUA__' ? 'SEMUA JENIS SURAT' : mb_strtoupper($jenisSurat, 'UTF-8');
        $meta = $this->buildMeta($settings);
        $signers = $this->resolveSigners($pdo, $settings, $_GET);

        $periodeLabel = null;
        if ($tglAwal !== '' && $tglAkhir !== '') {
            $periodeLabel = DateHelper::formatIndo($tglAwal) . ' s.d. ' . DateHelper::formatIndo($tglAkhir);
        } elseif ($tglAwal !== '') {
            $periodeLabel = 'Mulai ' . DateHelper::formatIndo($tglAwal);
        } elseif ($tglAkhir !== '') {
            $periodeLabel = 's.d. ' . DateHelper::formatIndo($tglAkhir);
        }

        $this->render('arsip/cetak_buku_registrasi', [
            'pageTitle' => 'Daftar Registrasi ' . ($jenisSurat === '__SEMUA__' ? 'Semua Jenis Surat' : $jenisSurat) . ' ' . $tahun,
            'orientation' => $orientasi,
            'settings' => $settings,
            'meta' => $meta,
            'signers' => $signers,
            'rows' => $rows,
            'jenisSurat' => $jenisSurat,
            'jenisLabel' => $jenisLabel,
            'tahun' => $tahun,
            'periodeLabel' => $periodeLabel,
            'includeBelumArsip' => $includeBelumArsip,
            'printedAt' => $today,
        ], 'print');
    }

    public function exportBukuRegistrasiXlsx(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $today = RetentionService::todayWita();
        $currentYear = (int) substr($today, 0, 4);
        $tahun = ($ry = YearContextHelper::resolveYear('tahun')) > 0 ? $ry : $currentYear;

        $jenisSurat = trim((string) ($_GET['jenis_surat'] ?? 'Surat Keputusan'));
        if ($jenisSurat === '') {
            $jenisSurat = 'Surat Keputusan';
        }
        $tglAwal = trim((string) ($_GET['reg_tgl_awal'] ?? ''));
        $tglAkhir = trim((string) ($_GET['reg_tgl_akhir'] ?? ''));
        if ($tglAwal !== '' && !RetentionService::isValidDate($tglAwal)) {
            $tglAwal = '';
        }
        if ($tglAkhir !== '' && !RetentionService::isValidDate($tglAkhir)) {
            $tglAkhir = '';
        }
        if ($tglAwal !== '' && $tglAkhir !== '' && $tglAwal > $tglAkhir) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }
        $includeBelumArsip = !empty($_GET['include_belum_arsip']) && (string) $_GET['include_belum_arsip'] !== '0';
        $isLandscape = strtoupper(trim((string) ($_GET['orientasi'] ?? 'P'))) === 'L';

        $rows = $this->fetchBukuRegistrasiRows($pdo, $tahun, $jenisSurat, $tglAwal, $tglAkhir, $includeBelumArsip);
        $jenisLabel = $jenisSurat === '__SEMUA__' ? 'SEMUA JENIS SURAT' : mb_strtoupper($jenisSurat, 'UTF-8');
        $meta = $this->buildMeta($settings);

        $periodeLabel = null;
        if ($tglAwal !== '' && $tglAkhir !== '') {
            $periodeLabel = DateHelper::formatIndo($tglAwal) . ' s.d. ' . DateHelper::formatIndo($tglAkhir);
        } elseif ($tglAwal !== '') {
            $periodeLabel = 'Mulai ' . DateHelper::formatIndo($tglAwal);
        } elseif ($tglAkhir !== '') {
            $periodeLabel = 's.d. ' . DateHelper::formatIndo($tglAkhir);
        }

        $slug = $jenisSurat === '__SEMUA__'
            ? 'Semua_Jenis_Surat'
            : (trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $jenisSurat), '_') ?: 'Surat');

        $this->exportViaTempXlsx(
            "Daftar_Registrasi_{$slug}_{$tahun}.xlsx",
            static function (string $tmpXlsx) use ($rows, $jenisLabel, $meta, $tahun, $periodeLabel, $isLandscape): void {
                ArsipExcelExportService::buildBukuRegistrasi($rows, $jenisLabel, $meta, $tahun, $tmpXlsx, $periodeLabel, $isLandscape);
            },
            'Buku Registrasi'
        );
    }

    /**
     * Ambil baris Buku Registrasi / Daftar Registrasi per jenis surat (7 kolom sesuai lampiran).
     *
     * @return array<int, array{no: int, tgl_terima: string, nomor_surat: string, tgl_surat: string, isi_ringkas: string, jumlah: ?int, ket: string, sumber: string}>
     */
    private function fetchBukuRegistrasiRows(
        PDO $pdo,
        int $tahun,
        string $jenisSurat,
        string $tglAwal,
        string $tglAkhir,
        bool $includeBelumArsip
    ): array {
        $isAll = ($jenisSurat === '__SEMUA__');
        $docWheres = [];
        $docParams = [];

        if (!$isAll) {
            $docWheres[] = 'LOWER(TRIM(d.kategori)) = LOWER(?)';
            $docParams[] = $jenisSurat;
        }
        if ($tglAwal !== '') {
            $docWheres[] = 'COALESCE(d.tgl_surat, DATE(d.created_at)) >= ?';
            $docParams[] = $tglAwal;
        }
        if ($tglAkhir !== '') {
            $docWheres[] = 'COALESCE(d.tgl_surat, DATE(d.created_at)) <= ?';
            $docParams[] = $tglAkhir;
        }
        if ($tglAwal === '' && $tglAkhir === '') {
            $docWheres[] = 'YEAR(COALESCE(d.tgl_surat, DATE(d.created_at))) = ?';
            $docParams[] = $tahun;
        }

        $docSql = 'SELECT d.id_doc, d.nomor_surat, d.tgl_surat, d.tgl_terima, d.judul,
                          d.asal_surat, d.tujuan_surat, d.kategori, d.jumlah_lembar, d.created_at
                   FROM documents d
                   WHERE ' . implode(' AND ', $docWheres) . '
                   ORDER BY COALESCE(d.tgl_terima, DATE(d.created_at)) ASC, d.tgl_surat ASC, d.id_doc ASC';
        $stmt = $pdo->prepare($docSql);
        $stmt->execute($docParams);
        $docRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach (is_array($docRows) ? $docRows : [] as $d) {
            $katLow = strtolower(trim((string) ($d['kategori'] ?? '')));
            $tglTerima = trim((string) ($d['tgl_terima'] ?? ''));
            if ($tglTerima === '' || $tglTerima === '0000-00-00') {
                $createdRaw = trim((string) ($d['created_at'] ?? ''));
                $tglTerima = preg_match('/^(\d{4}-\d{2}-\d{2})/', $createdRaw, $cm) === 1
                    ? $cm[1]
                    : trim((string) ($d['tgl_surat'] ?? ''));
            }
            $tglSurat = trim((string) ($d['tgl_surat'] ?? ''));
            $ket = '';
            if ($katLow === 'surat masuk') {
                $ket = trim((string) ($d['asal_surat'] ?? ''));
            } elseif ($katLow === 'surat keluar' || $katLow === 'surat pengantar') {
                $ket = trim((string) ($d['tujuan_surat'] ?? ''));
            }
            $lembar = (int) ($d['jumlah_lembar'] ?? 0);

            $items[] = [
                'sort_terima' => $tglTerima !== '' ? $tglTerima : '9999-12-31',
                'sort_surat' => $tglSurat !== '' ? $tglSurat : '9999-12-31',
                'sort_id' => (int) ($d['id_doc'] ?? 0),
                'tgl_terima' => $tglTerima,
                'nomor_surat' => trim((string) ($d['nomor_surat'] ?? '-')),
                'tgl_surat' => $tglSurat,
                'isi_ringkas' => trim((string) ($d['judul'] ?? '-')),
                'jumlah' => $lembar > 0 ? $lembar : 1,
                'ket' => $ket,
                'sumber' => 'dokumen',
            ];
        }

        if ($includeBelumArsip && strcasecmp($jenisSurat, 'Surat Masuk') !== 0) {
            $penWheres = ["p.status_terpakai = 'belum'"];
            $penParams = [];

            if (!$isAll) {
                $penWheres[] = 'LOWER(TRIM(p.kategori)) = LOWER(?)';
                $penParams[] = $jenisSurat;
            }
            if ($tglAwal !== '') {
                $penWheres[] = 'COALESCE(p.tanggal, DATE(p.created_at)) >= ?';
                $penParams[] = $tglAwal;
            }
            if ($tglAkhir !== '') {
                $penWheres[] = 'COALESCE(p.tanggal, DATE(p.created_at)) <= ?';
                $penParams[] = $tglAkhir;
            }
            if ($tglAwal === '' && $tglAkhir === '') {
                $penWheres[] = 'YEAR(COALESCE(p.tanggal, DATE(p.created_at))) = ?';
                $penParams[] = $tahun;
            }

            $penSql = 'SELECT p.id_penomoran, p.nomor_surat, p.tanggal, p.perihal, p.kategori, p.created_at
                       FROM penomoran_surat p
                       WHERE ' . implode(' AND ', $penWheres) . '
                       ORDER BY COALESCE(DATE(p.created_at), p.tanggal) ASC, p.tanggal ASC, p.id_penomoran ASC';
            $penStmt = $pdo->prepare($penSql);
            $penStmt->execute($penParams);
            $penRows = $penStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach (is_array($penRows) ? $penRows : [] as $p) {
                $createdRaw = trim((string) ($p['created_at'] ?? ''));
                $tglTerima = preg_match('/^(\d{4}-\d{2}-\d{2})/', $createdRaw, $cm) === 1
                    ? $cm[1]
                    : trim((string) ($p['tanggal'] ?? ''));
                $tglSurat = trim((string) ($p['tanggal'] ?? ''));
                $items[] = [
                    'sort_terima' => $tglTerima !== '' ? $tglTerima : '9999-12-31',
                    'sort_surat' => $tglSurat !== '' ? $tglSurat : '9999-12-31',
                    'sort_id' => 100000000 + (int) ($p['id_penomoran'] ?? 0),
                    'tgl_terima' => $tglTerima,
                    'nomor_surat' => trim((string) ($p['nomor_surat'] ?? '-')),
                    'tgl_surat' => $tglSurat,
                    'isi_ringkas' => trim((string) ($p['perihal'] ?? '-')),
                    'jumlah' => null,
                    'ket' => 'Belum diarsipkan',
                    'sumber' => 'penomoran',
                ];
            }
        }

        usort($items, static function (array $a, array $b): int {
            return [$a['sort_terima'], $a['sort_surat'], $a['sort_id']]
                <=> [$b['sort_terima'], $b['sort_surat'], $b['sort_id']];
        });

        $out = [];
        foreach ($items as $i => $it) {
            $out[] = [
                'no' => $i + 1,
                'tgl_terima' => $it['tgl_terima'],
                'nomor_surat' => $it['nomor_surat'],
                'tgl_surat' => $it['tgl_surat'],
                'isi_ringkas' => $it['isi_ringkas'],
                'jumlah' => $it['jumlah'],
                'ket' => $it['ket'],
                'sumber' => $it['sumber'],
            ];
        }

        return $out;
    }

    /**
     * @return int[]
     */
    private function resolveAvailableYears(PDO $pdo, DocumentModel $docModel, int $currentYear, int $selectedYear): array
    {
        $years = $docModel->availableYears();
        $stmt = $pdo->query('SELECT DISTINCT tahun_berkas FROM arsip_berkas WHERE tahun_berkas >= 1900 AND tahun_berkas <= 2155 ORDER BY tahun_berkas DESC');
        if ($stmt !== false) {
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $y) {
                $yi = (int) $y;
                if ($yi >= 1900 && $yi <= 2155) {
                    $years[] = $yi;
                }
            }
        }
        $years[] = $currentYear;
        $years[] = $selectedYear;
        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);
        return $years;
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, string>
     */
    private function buildMeta(array $settings): array
    {
        $b1 = trim((string) ($settings['kop_alamat_baris_1'] ?? ''));
        $b2 = trim((string) ($settings['kop_alamat_baris_2'] ?? ''));
        if ($b1 !== '' && $b2 !== '') {
            $alamat = $b1 . ', ' . $b2;
        } elseif ($b1 !== '') {
            $alamat = $b1;
        } elseif ($b2 !== '') {
            $alamat = $b2;
        } else {
            $alamat = trim((string) ($settings['alamat_instansi'] ?? ''));
        }
        return [
            'arsip_pencipta' => trim((string) ($settings['arsip_pencipta'] ?? '')) ?: 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'nama_unit_kerja' => trim((string) ($settings['nama_unit_kerja'] ?? '')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'arsip_substansi' => trim((string) ($settings['arsip_substansi'] ?? '')) ?: 'Administrasi',
            'alamat' => $alamat,
            'kop_alamat_baris_1' => (string) ($settings['kop_alamat_baris_1'] ?? ''),
            'kop_alamat_baris_2' => (string) ($settings['kop_alamat_baris_2'] ?? ''),
            'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? ''),
        ];
    }

    /**
     * Resolve 3 official archive report signatories from app_settings defaults,
     * allowing temporary query-param overrides (by pegawai ID) without exposing sensitive pegawai fields.
     *
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $src
     * @return array{menyetujui: array<string, string>, petugas: array<string, string>, mengetahui: array<string, string>}
     */
    private function resolveSigners(PDO $pdo, array $settings, array $src): array
    {
        $unit = trim((string) ($settings['nama_unit_kerja'] ?? '')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari';

        $slotMap = [
            'menyetujui' => [
                'default_id' => (int) ($settings['arsip_ttd_menyetujui_pegawai_id'] ?? 0),
                'override_key' => 'ttd_menyetujui_id',
                'jabatan' => 'Kepala Subbagian Umum',
                'fallback_nama' => '',
                'fallback_nip' => '',
            ],
            'petugas' => [
                'default_id' => (int) ($settings['arsip_ttd_petugas_pegawai_id'] ?? 0),
                'override_key' => 'ttd_petugas_id',
                'jabatan' => trim((string) ($settings['arsip_ttd_petugas_jabatan'] ?? '')) ?: 'Pengelola Arsip',
                'fallback_nama' => '',
                'fallback_nip' => '',
            ],
            'mengetahui' => [
                'default_id' => (int) ($settings['arsip_ttd_mengetahui_pegawai_id'] ?? 0),
                'override_key' => 'ttd_mengetahui_id',
                'jabatan' => trim((string) ($settings['jabatan_pimpinan'] ?? '')) ?: ('Kepala ' . $unit),
                'fallback_nama' => trim((string) ($settings['nama_pimpinan'] ?? '')),
                'fallback_nip' => trim((string) ($settings['nip_pimpinan'] ?? '')),
            ],
        ];

        $lookupIds = [];
        foreach ($slotMap as $slot => $cfg) {
            $ovRaw = $src[$cfg['override_key']] ?? '';
            $ovId = is_numeric($ovRaw) && (int) $ovRaw > 0 ? (int) $ovRaw : 0;
            $effectiveId = $ovId > 0 ? $ovId : $cfg['default_id'];
            $slotMap[$slot]['effective_id'] = $effectiveId;
            $slotMap[$slot]['override_id'] = $ovId;
            if ($effectiveId > 0) {
                $lookupIds[$effectiveId] = true;
            }
        }

        $pegawaiById = [];
        if ($lookupIds !== []) {
            $ids = array_keys($lookupIds);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan
                 FROM pegawai
                 WHERE id_pegawai IN ({$in})"
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $pegawaiById[(int) $row['id_pegawai']] = $row;
            }
        }

        $resolved = [];
        foreach ($slotMap as $slot => $cfg) {
            $effId = (int) $cfg['effective_id'];
            $peg = $effId > 0 ? ($pegawaiById[$effId] ?? null) : null;
            if (is_array($peg)) {
                $pegJabatan = trim((string) ($peg['jabatan'] ?? ''));
                $resolved[$slot] = [
                    'id_pegawai' => (string) ((int) $peg['id_pegawai']),
                    'override_id' => $cfg['override_id'] > 0 && $cfg['override_id'] === $effId ? (string) $effId : '',
                    'jabatan' => $pegJabatan !== '' ? $pegJabatan : $cfg['jabatan'],
                    'nama' => trim((string) ($peg['nama_lengkap'] ?? '')),
                    'pangkat' => trim((string) ($peg['pangkat_golongan'] ?? '')),
                    'nip' => trim((string) ($peg['nip'] ?? '')),
                ];
            } else {
                $resolved[$slot] = [
                    'id_pegawai' => '',
                    'override_id' => '',
                    'jabatan' => $cfg['jabatan'],
                    'nama' => $cfg['fallback_nama'],
                    'pangkat' => '',
                    'nip' => $cfg['fallback_nip'],
                ];
            }
        }

        return $resolved;
    }

    /**
     * @return array<int, array{kode: string, label: string, berkas: array<int, array<string, mixed>>}>
     */
    private function fetchBerkasGroups(
        PDO $pdo,
        ArsipBerkasModel $berkasModel,
        int $tahun,
        string $statusGroup,
        bool $includeMusnah,
        bool $withItems
    ): array {
        $berkasList = $berkasModel->all([
            'tahun_berkas' => $tahun,
            'status_group' => $statusGroup,
            'include_musnah' => $includeMusnah,
        ]);

        if ($withItems && $berkasList !== []) {
            $ids = array_map(static fn (array $b): int => (int) $b['id_berkas'], $berkasList);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "SELECT id_doc, id_berkas, no_item_arsip, tgl_surat, judul, uraian_informasi,
                        jumlah_lembar, media_arsip, skkaad
                 FROM documents
                 WHERE id_berkas IN ({$in})
                 ORDER BY id_berkas ASC, no_item_arsip ASC, tgl_surat ASC, id_doc ASC"
            );
            $stmt->execute($ids);
            $itemsByBerkas = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $bid = (int) $row['id_berkas'];
                $itemsByBerkas[$bid][] = $row;
            }
            foreach ($berkasList as &$b) {
                $b['items'] = $itemsByBerkas[(int) $b['id_berkas']] ?? [];
            }
            unset($b);
        }

        return ArsipExcelExportService::buildGroupsFromBerkas($berkasList);
    }

    /**
     * @param callable(string): void $writer
     */
    private function exportViaTempXlsx(string $filename, callable $writer, string $label): void
    {
        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_lap_');
        if ($tmpBase === false) {
            Router::renderError(500, 'Ekspor Excel Gagal', 'Tidak dapat membuat berkas sementara di server.', false);
            return;
        }
        $tmpXlsx = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        try {
            $writer($tmpXlsx);
            $safeName = SecurityHelper::sanitizeFilename($filename);
            if (!str_ends_with(strtolower($safeName), '.xlsx')) {
                $safeName .= '.xlsx';
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $safeName . '"');
                header('Content-Length: ' . (string) filesize($tmpXlsx));
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('X-Content-Type-Options: nosniff');
            }
            readfile($tmpXlsx);
        } catch (Throwable $e) {
            error_log("[LaporanArsipController::export {$label}] " . $e->getMessage());
            Router::renderError(500, 'Ekspor Excel Gagal', "Terjadi kesalahan saat membuat berkas Excel {$label}.", false);
        } finally {
            if (is_file($tmpXlsx)) {
                @unlink($tmpXlsx);
            }
        }
    }

    private function sanitizeStatusGroup(string $raw): string
    {
        $val = strtolower(trim($raw));
        return in_array($val, ['aktif', 'inaktif', 'semua'], true) ? $val : 'semua';
    }

    private function sanitizeTahun(mixed $raw, int $fallback): int
    {
        if (!is_numeric($raw)) {
            return $fallback;
        }
        $yr = (int) $raw;
        return ($yr >= 1900 && $yr <= 2155) ? $yr : $fallback;
    }

    private function sanitizeDate(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        return RetentionService::isValidDate($trimmed) ? $trimmed : $fallback;
    }
}
