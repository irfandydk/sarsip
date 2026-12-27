<?php
declare(strict_types=1);

final class LaporanKeuanganController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $data = $this->loadReportData();
        $settings = $data['settings'];

        $this->render('keuangan/laporan', array_merge($data, [
            'pageTitle' => 'Laporan & Rekap Keuangan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Laporan & Rekap Keuangan',
            'breadcrumb' => 'Keuangan (E-SPPD) / Laporan & Rekap',
        ]), 'app');
    }

    public function cetak(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $data = $this->loadReportData();
        $settings = $data['settings'];

        $this->render('keuangan/cetak_laporan', array_merge($data, [
            'pageTitle' => 'Cetak Rekap Keuangan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'orientation' => 'portrait',
            'printedAt' => SppdModel::todayWita(),
        ]), 'print');
    }

    /**
     * @return array<string, mixed>
     */
    private function loadReportData(): array
    {
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sppdModel = new SppdModel($pdo);
        $tahunList = $sppdModel->tahunList();

        $filters = [];
        $activeTahun = 0;
        if (isset($_GET['tahun']) && trim((string) $_GET['tahun']) !== '') {
            $yr = (int) $_GET['tahun'];
            if ($yr >= 2000 && $yr <= 2155) {
                $activeTahun = $yr;
                $filters['tahun'] = $yr;
                if (!in_array($yr, $tahunList, true)) {
                    $tahunList[] = $yr;
                    rsort($tahunList);
                }
            }
        }

        $activeBulan = 0;
        if (isset($_GET['bulan']) && trim((string) $_GET['bulan']) !== '') {
            $bln = (int) $_GET['bulan'];
            if ($bln >= 1 && $bln <= 12) {
                $activeBulan = $bln;
                $filters['bulan'] = $bln;
            }
        }

        $activeKategori = isset($_GET['kategori']) && in_array((string) $_GET['kategori'], SPPD_KATEGORI, true)
            ? (string) $_GET['kategori']
            : '';
        if ($activeKategori !== '') {
            $filters['kategori_kegiatan'] = $activeKategori;
        }

        $activeJenis = isset($_GET['jenis']) && in_array((string) $_GET['jenis'], SPPD_JENIS, true)
            ? (string) $_GET['jenis']
            : '';
        if ($activeJenis !== '') {
            $filters['jenis_spd'] = $activeJenis;
        }

        $activeStatus = isset($_GET['status']) && in_array((string) $_GET['status'], SppdModel::STATUS_LIST, true)
            ? (string) $_GET['status']
            : '';
        if ($activeStatus !== '') {
            $filters['status'] = $activeStatus;
        }

        $activeMekanisme = isset($_GET['mekanisme']) && (
            in_array((string) $_GET['mekanisme'], SPPD_MEKANISME, true) || (string) $_GET['mekanisme'] === '__empty__'
        )
            ? (string) $_GET['mekanisme']
            : '';
        if ($activeMekanisme !== '') {
            $filters['mekanisme_pembayaran'] = $activeMekanisme;
        }

        $trips = $sppdModel->listByFilter($filters);

        $totalNominal = 0.0;
        $totalSerapan = 0.0;
        $totalPeserta = 0;
        $countSelesai = 0;
        $countAktif = 0;
        $countSptjm = 0;
        $byKategori = [];
        $groupedByKategori = [];
        $byMekanisme = [];
        foreach (SPPD_MEKANISME as $mKey) {
            $byMekanisme[$mKey] = [
                'label' => SPPD_MEKANISME_LABELS[$mKey] ?? $mKey,
                'count' => 0,
                'total' => 0.0,
            ];
        }
        $byMekanisme['belum_ditentukan'] = [
            'label' => 'Belum Ditentukan',
            'count' => 0,
            'total' => 0.0,
        ];
        foreach (SPPD_KATEGORI as $k) {
            $byKategori[$k] = [
                'label' => SPPD_KATEGORI_LABELS[$k] ?? $k,
                'count' => 0,
                'total' => 0.0,
            ];
            $groupedByKategori[$k] = [
                'kategori' => $k,
                'label' => SPPD_KATEGORI_LABELS[$k] ?? $k,
                'count' => 0,
                'subtotal' => 0.0,
                'sub_groups' => [],
            ];
        }

        foreach ($trips as &$t) {
            $subLabel = SppdModel::resolveSubKategori($t);
            $t['sub_kategori_display'] = $subLabel;
            $biaya = (float) ($t['total_biaya'] ?? 0);
            $st = (string) ($t['status'] ?? 'draft');
            $kat = (string) ($t['kategori_kegiatan'] ?? '');
            $totalNominal += $biaya;
            $totalPeserta += (int) ($t['jumlah_peserta'] ?? 0);
            if ($st === 'aktif') {
                $countAktif++;
                $totalSerapan += $biaya;
            } elseif ($st === 'selesai') {
                $countSelesai++;
                $totalSerapan += $biaya;
            }
            if (!empty($t['nomor_sptjm'])) {
                $countSptjm++;
            }
            $mekKey = isset($t['mekanisme_pembayaran']) && trim((string) $t['mekanisme_pembayaran']) !== ''
                ? (string) $t['mekanisme_pembayaran']
                : 'belum_ditentukan';
            if (!isset($byMekanisme[$mekKey])) {
                $mekKey = 'belum_ditentukan';
            }
            $byMekanisme[$mekKey]['count']++;
            $byMekanisme[$mekKey]['total'] = round($byMekanisme[$mekKey]['total'] + $biaya, 2);
            if (isset($byKategori[$kat])) {
                $byKategori[$kat]['count']++;
                $byKategori[$kat]['total'] += $biaya;
                $groupedByKategori[$kat]['count']++;
                $groupedByKategori[$kat]['subtotal'] = round($groupedByKategori[$kat]['subtotal'] + $biaya, 2);
                if (!isset($groupedByKategori[$kat]['sub_groups'][$subLabel])) {
                    $groupedByKategori[$kat]['sub_groups'][$subLabel] = [
                        'label' => $subLabel,
                        'count' => 0,
                        'subtotal' => 0.0,
                        'items' => [],
                    ];
                }
                $groupedByKategori[$kat]['sub_groups'][$subLabel]['count']++;
                $groupedByKategori[$kat]['sub_groups'][$subLabel]['subtotal'] = round(
                    $groupedByKategori[$kat]['sub_groups'][$subLabel]['subtotal'] + $biaya,
                    2
                );
                $groupedByKategori[$kat]['sub_groups'][$subLabel]['items'][] = $t;
            }
        }
        unset($t);

        // Sort sub_groups alphabetically (Sub A, Sub B, Sub C, ...) and drop empty categories
        $finalGroups = [];
        foreach ($groupedByKategori as $kat => $grp) {
            if ($grp['count'] === 0) {
                continue;
            }
            ksort($grp['sub_groups'], SORT_NATURAL | SORT_FLAG_CASE);
            $grp['sub_groups'] = array_values($grp['sub_groups']);
            $finalGroups[] = $grp;
        }

        $printParams = ['page' => 'cetak_laporan_keuangan'];
        if ($activeTahun > 0) {
            $printParams['tahun'] = $activeTahun;
        }
        if ($activeBulan > 0) {
            $printParams['bulan'] = $activeBulan;
        }
        if ($activeKategori !== '') {
            $printParams['kategori'] = $activeKategori;
        }
        if ($activeJenis !== '') {
            $printParams['jenis'] = $activeJenis;
        }
        if ($activeStatus !== '') {
            $printParams['status'] = $activeStatus;
        }
        if ($activeMekanisme !== '') {
            $printParams['mekanisme'] = $activeMekanisme;
        }

        $bulanOptions = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return [
            'settings' => $settings,
            'trips' => $trips,
            'groupedByKategori' => $finalGroups,
            'tahunList' => $tahunList,
            'bulanOptions' => $bulanOptions,
            'activeTahun' => $activeTahun,
            'activeBulan' => $activeBulan,
            'activeKategori' => $activeKategori,
            'activeJenis' => $activeJenis,
            'activeStatus' => $activeStatus,
            'activeMekanisme' => $activeMekanisme,
            'printUrl' => AppUrlHelper::url('?' . http_build_query($printParams)),
            'summary' => [
                'jumlah_kegiatan' => count($trips),
                'jumlah_peserta' => $totalPeserta,
                'aktif' => $countAktif,
                'selesai' => $countSelesai,
                'sptjm_terbit' => $countSptjm,
                'total_nominal' => $totalNominal,
                'grand_total' => $totalNominal,
                'total_serapan' => $totalSerapan,
                'by_kategori' => $byKategori,
                'by_mekanisme' => $byMekanisme,
            ],
        ];
    }
}
