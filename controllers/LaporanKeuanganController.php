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

    public function exportXlsx(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $data = $this->loadReportData();
        $settings = $data['settings'];
        $trips = $data['trips'];
        $summary = $data['summary'];
        $activeTahun = (int) $data['activeTahun'];
        $periodeStr = $activeTahun > 0 ? 'TA_' . $activeTahun : 'Semua_Tahun';

        $xlsxPath = (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/services/SimpleXlsxBuilder.php';
        if (!class_exists('SimpleXlsxBuilder') && is_file($xlsxPath)) {
            require_once $xlsxPath;
        }
        $xlsx = new SimpleXlsxBuilder();
        $sheet = $xlsx->addSheet('Rekap Keuangan', [
            'colWidths' => [5, 24, 18, 22, 16, 13, 13, 30, 12, 18, 16, 14, 18],
            'landscape' => true,
            'fitToWidth' => 1,
            'printTitles' => '6:6',
        ]);

        $title1 = mb_strtoupper((string) ($settings['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'UTF-8');
        $title2 = mb_strtoupper((string) ($settings['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'), 'UTF-8');
        $xlsx->setRow($sheet, 1, [['v' => $title1, 's' => 'title']], 20);
        $xlsx->addMerge($sheet, 'A1:M1');
        $xlsx->setRow($sheet, 2, [['v' => $title2, 's' => 'title']], 18);
        $xlsx->addMerge($sheet, 'A2:M2');
        $xlsx->setRow($sheet, 3, [['v' => 'LAPORAN & REKAPITULASI PERJALANAN DINAS (E-SPPD)', 's' => 'title']], 20);
        $xlsx->addMerge($sheet, 'A3:M3');
        $xlsx->setRow($sheet, 4, [['v' => 'Periode: ' . ($activeTahun > 0 ? "TA {$activeTahun}" : 'Semua Tahun') . ' • Dicetak: ' . date('d/m/Y H:i') . ' WITA', 's' => 'subtitle']], 16);
        $xlsx->addMerge($sheet, 'A4:M4');

        $xlsx->setRow($sheet, 6, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'NOMOR SPT', 's' => 'header'],
            ['v' => 'NOMOR SPTJM', 's' => 'header'],
            ['v' => 'KATEGORI', 's' => 'header'],
            ['v' => 'KODE AKUN / MAK', 's' => 'header'],
            ['v' => 'TGL BERANGKAT', 's' => 'header'],
            ['v' => 'TGL KEMBALI', 's' => 'header'],
            ['v' => 'TUJUAN / MAKSUD', 's' => 'header'],
            ['v' => 'PESERTA', 's' => 'header'],
            ['v' => 'MEKANISME', 's' => 'header'],
            ['v' => 'STATUS', 's' => 'header'],
            ['v' => 'LAMA (HARI)', 's' => 'header'],
            ['v' => 'TOTAL BIAYA (RP)', 's' => 'header'],
        ], 22);

        $rIdx = 7;
        if ($trips === []) {
            $xlsx->setRow($sheet, $rIdx, [
                1 => ['v' => 'Tidak ada data perjalanan dinas sesuai filter.', 's' => 'data_italic_center'],
            ], 20);
            $xlsx->addMerge($sheet, "A{$rIdx}:M{$rIdx}");
        } else {
            foreach ($trips as $i => $t) {
                $katKey = (string) ($t['kategori_kegiatan'] ?? '');
                $mekKey = (string) ($t['mekanisme_pembayaran'] ?? '');
                $stKey = (string) ($t['status'] ?? 'draft');
                $xlsx->setRow($sheet, $rIdx, [
                    ['v' => $i + 1, 's' => 'data_center', 't' => 'n'],
                    ['v' => (string) ($t['nomor_spt'] ?? '-'), 's' => 'data', 't' => 's'],
                    ['v' => (string) ($t['nomor_sptjm'] ?? '-'), 's' => 'data', 't' => 's'],
                    ['v' => (string) (SPPD_KATEGORI_LABELS[$katKey] ?? $katKey), 's' => 'data', 't' => 's'],
                    ['v' => (string) ($t['kode_akun_snapshot'] ?? '-'), 's' => 'data_center', 't' => 's'],
                    ['v' => (string) ($t['tgl_berangkat'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => (string) ($t['tgl_kembali'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => trim((string) ($t['tempat_tujuan'] ?? '') . ' — ' . (string) ($t['maksud_perjalanan'] ?? '')), 's' => 'data', 't' => 's'],
                    ['v' => (int) ($t['jumlah_peserta'] ?? 0), 's' => 'data_center', 't' => 'n'],
                    ['v' => $mekKey !== '' ? (SPPD_MEKANISME_LABELS[$mekKey] ?? $mekKey) : 'Belum Ditentukan', 's' => 'data_center', 't' => 's'],
                    ['v' => SppdModel::STATUS_LABELS[$stKey] ?? ucfirst($stKey), 's' => 'data_center', 't' => 's'],
                    ['v' => (int) ($t['lama_hari'] ?? 0), 's' => 'data_center', 't' => 'n'],
                    ['v' => round((float) ($t['total_biaya'] ?? 0)), 's' => 'data_num', 't' => 'n'],
                ]);
                $rIdx++;
            }
            $xlsx->setRow($sheet, $rIdx, [
                1 => ['v' => 'TOTAL KESELURUHAN (' . ((int) $summary['jumlah_kegiatan']) . ' KEGIATAN)', 's' => 'data_bold'],
                13 => ['v' => round((float) $summary['grand_total']), 's' => 'data_num', 't' => 'n'],
            ], 20);
            $xlsx->addMerge($sheet, "A{$rIdx}:L{$rIdx}");
        }

        $xlsx->streamDownload("Rekap_Keuangan_ESPPD_{$periodeStr}_" . date('Ymd_His') . '.xlsx');
        exit;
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
        $activeTahun = YearContextHelper::resolveYear('tahun');
        if ($activeTahun >= 2000 && $activeTahun <= 2155) {
            $filters['tahun'] = $activeTahun;
            if (!in_array($activeTahun, $tahunList, true)) {
                $tahunList[] = $activeTahun;
                rsort($tahunList);
            }
        } else {
            $activeTahun = 0;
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
        $xlsxParams = ['action' => 'laporan_keuangan_export_xlsx'];
        if ($activeTahun > 0) {
            $printParams['tahun'] = $activeTahun;
            $xlsxParams['tahun'] = $activeTahun;
        } else {
            $printParams['tahun'] = 'all';
            $xlsxParams['tahun'] = 'all';
        }
        if ($activeBulan > 0) {
            $printParams['bulan'] = $activeBulan;
            $xlsxParams['bulan'] = $activeBulan;
        }
        if ($activeKategori !== '') {
            $printParams['kategori'] = $activeKategori;
            $xlsxParams['kategori'] = $activeKategori;
        }
        if ($activeJenis !== '') {
            $printParams['jenis'] = $activeJenis;
            $xlsxParams['jenis'] = $activeJenis;
        }
        if ($activeStatus !== '') {
            $printParams['status'] = $activeStatus;
            $xlsxParams['status'] = $activeStatus;
        }
        if ($activeMekanisme !== '') {
            $printParams['mekanisme'] = $activeMekanisme;
            $xlsxParams['mekanisme'] = $activeMekanisme;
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
            'xlsxUrl' => AppUrlHelper::url('?' . http_build_query($xlsxParams)),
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
