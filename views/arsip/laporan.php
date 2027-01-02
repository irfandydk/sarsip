<?php
declare(strict_types=1);

$validTabs = ['daftar_berkas', 'daftar_isi', 'aski', 'buku_registrasi', 'periode', 'tahunan'];
$activeTab = in_array((string) ($activeTab ?? 'daftar_berkas'), $validTabs, true)
    ? (string) $activeTab
    : 'daftar_berkas';
$isLegacyTab = ($activeTab === 'periode' || $activeTab === 'tahunan');

$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$bukuRows = is_array($bukuRows ?? null) ? $bukuRows : [];
$jenisSurat = (string) ($jenisSurat ?? 'Surat Keputusan');
$includeBelumArsip = !empty($includeBelumArsip);
$bukuTglAwal = (string) ($bukuTglAwal ?? '');
$bukuTglAkhir = (string) ($bukuTglAkhir ?? '');
$klasList = is_array($klasList ?? null) ? $klasList : [];
$periodeDocs = is_array($periodeDocs ?? null) ? $periodeDocs : [];
$yearlyDocs = is_array($yearlyDocs ?? null) ? $yearlyDocs : [];
$availableYears = is_array($availableYears ?? null) ? $availableYears : [(int) date('Y')];
$matrix = is_array($matrix ?? null) ? $matrix : ['categories' => [], 'months' => [], 'totals' => []];
$groups = is_array($groups ?? null) ? $groups : [];
$meta = is_array($meta ?? null) ? $meta : [];
$signers = is_array($signers ?? null) ? $signers : [];
$askiReport = is_array($askiReport ?? null) ? $askiReport : [];

$tahun = (int) ($tahun ?? date('Y'));
$statusGroup = (string) ($statusGroup ?? 'semua');
$includeMusnah = !empty($includeMusnah);
$unfiledDocsCount = (int) ($unfiledDocsCount ?? 0);

$tglAwal = (string) ($tglAwal ?? date('Y-m-01'));
$tglAkhir = (string) ($tglAkhir ?? date('Y-m-d'));
$kategori = (string) ($kategori ?? '');
$kodeKlas = (string) ($kodeKlas ?? '');
$statusRetensi = (string) ($statusRetensi ?? '');
$orientasi = ($orientasi ?? 'P') === 'L' ? 'L' : 'P';

$bulanNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$bulanShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$fmtKurun = static function (array $b): string {
    $awal = (int) ($b['kurun_waktu_awal'] ?? ($b['tahun_berkas'] ?? 0));
    $akhir = (int) ($b['kurun_waktu_akhir'] ?? $awal);
    if ($awal <= 0 && $akhir <= 0) {
        return '-';
    }
    if ($awal <= 0) {
        return (string) $akhir;
    }
    if ($akhir <= 0 || $awal === $akhir) {
        return (string) $awal;
    }
    return $awal < $akhir ? "{$awal}–{$akhir}" : "{$akhir}–{$awal}";
};

$signerQuery = [];
foreach ([
    'menyetujui' => 'ttd_menyetujui_id',
    'petugas' => 'ttd_petugas_id',
    'mengetahui' => 'ttd_mengetahui_id',
] as $slot => $param) {
    $ovId = trim((string) ($signers[$slot]['override_id'] ?? ''));
    if ($ovId !== '' && ctype_digit($ovId)) {
        $signerQuery[$param] = $ovId;
    }
}

$exportBaseParams = array_merge([
    'tahun' => (string) $tahun,
    'status' => $statusGroup,
], $includeMusnah ? ['include_musnah' => '1'] : [], $signerQuery);

$cetakDaftarBerkasUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['page' => 'cetak_daftar_berkas'], $exportBaseParams)));
$xlsxDaftarBerkasUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['action' => 'export_daftar_berkas_xlsx'], $exportBaseParams)));
$cetakDaftarIsiUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['page' => 'cetak_daftar_isi_berkas'], $exportBaseParams)));
$xlsxDaftarIsiUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['action' => 'export_daftar_isi_berkas_xlsx'], $exportBaseParams)));
$cetakAskiUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['page' => 'cetak_rekap_aski', 'tahun' => (string) $tahun], $signerQuery)));
$xlsxAskiUrl = AppUrlHelper::url('?action=export_rekap_aski_xlsx&tahun=' . $tahun);
$unfiledLinkUrl = AppUrlHelper::url('?page=arsip_berkas&tab=unfiled&tahun=' . $tahun);
$pegawaiApiUrl = AppUrlHelper::url('?api=pegawai_search_arsip');

$hasActiveOverrides = ($signerQuery !== []);

// Prepare legacy Chart.js & DataTablePro HTML only when viewing legacy tabs
$chartPayloadJson = '{}';
$matrixCategories = [];
$matrixMonths = [];
$matrixTotals = [];
$byCategory = [];
$periodeRowsHtml = '';
$yearlyRowsHtml = '';

if ($activeTab === 'periode') {
    ob_start();
    foreach ($periodeDocs as $row):
        $id = (int) ($row['id_doc'] ?? 0);
        $nomor = (string) ($row['nomor_surat'] ?? '-');
        $judul = (string) ($row['judul'] ?? '-');
        $kat = (string) ($row['kategori'] ?? '-');
        $klas = (string) ($row['kode_klasifikasi'] ?? '');
        $tglS = (string) ($row['tgl_surat'] ?? '');
        $asal = (string) ($row['asal_surat'] ?? '');
        $tujuan = (string) ($row['tujuan_surat'] ?? '');
        $st = (string) ($row['status_retensi'] ?? 'aktif');
        $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
        $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $asal . ' ' . $tujuan);
        ?>
        <tr data-search="<?= SecurityHelper::e($searchText) ?>">
            <td class="whitespace-nowrap font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></td>
            <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglS) ?>">
                <?= SecurityHelper::e(DateHelper::formatIndo($tglS)) ?>
            </td>
            <td class="max-w-xs text-xs text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judul) ?></td>
            <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300">
                <?= $asal !== '' ? SecurityHelper::e($asal) : ($tujuan !== '' ? SecurityHelper::e($tujuan) : '-') ?>
            </td>
            <td class="whitespace-nowrap"><span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span></td>
            <td class="whitespace-nowrap font-mono text-xs text-slate-600 dark:text-slate-300"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></td>
            <td class="whitespace-nowrap">
                <?php if ($st === 'inaktif'): ?>
                    <span class="rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">Inaktif</span>
                <?php else: ?>
                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
                <?php endif; ?>
            </td>
            <td class="whitespace-nowrap text-right" data-dt-no-hl>
                <a href="<?= SecurityHelper::e($fileViewUrl) ?>" target="_blank" rel="noopener"
                   class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    PDF
                </a>
            </td>
        </tr>
    <?php
    endforeach;
    $periodeRowsHtml = (string) ob_get_clean();
}

if ($activeTab === 'tahunan') {
    $chartMasuk = [];
    $chartInternal = [];
    $matrixCategories = is_array($matrix['categories'] ?? null) ? $matrix['categories'] : [];
    $matrixMonths = is_array($matrix['months'] ?? null) ? $matrix['months'] : [];
    $matrixTotals = is_array($matrix['totals'] ?? null) ? $matrix['totals'] : [];
    $byCategory = is_array($matrixTotals['by_category'] ?? null) ? $matrixTotals['by_category'] : [];

    for ($m = 1; $m <= 12; $m++) {
        $mRow = is_array($matrixMonths[$m] ?? null) ? $matrixMonths[$m] : [];
        $mMasuk = (int) ($mRow['Surat Masuk'] ?? 0);
        $mTotal = (int) ($mRow['_total'] ?? 0);
        $chartMasuk[] = $mMasuk;
        $chartInternal[] = max(0, $mTotal - $mMasuk);
    }
    $chartPayloadJson = (string) json_encode([
        'labels' => $bulanShort,
        'masuk' => $chartMasuk,
        'internal' => $chartInternal,
        'tahun' => $tahun,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    ob_start();
    foreach ($yearlyDocs as $row):
        $id = (int) ($row['id_doc'] ?? 0);
        $nomor = (string) ($row['nomor_surat'] ?? '-');
        $judul = (string) ($row['judul'] ?? '-');
        $kat = (string) ($row['kategori'] ?? '-');
        $klas = (string) ($row['kode_klasifikasi'] ?? '');
        $tglS = (string) ($row['tgl_surat'] ?? '');
        $st = (string) ($row['status_retensi'] ?? 'aktif');
        $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
        $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $tglS);
        ?>
        <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
            data-filter-status="<?= SecurityHelper::e($st) ?>"
            data-search="<?= SecurityHelper::e($searchText) ?>">
            <td class="whitespace-nowrap font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></td>
            <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglS) ?>">
                <?= SecurityHelper::e(DateHelper::formatIndo($tglS)) ?>
            </td>
            <td class="max-w-xs text-xs text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judul) ?></td>
            <td class="whitespace-nowrap"><span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span></td>
            <td class="whitespace-nowrap font-mono text-xs text-slate-600 dark:text-slate-300"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></td>
            <td class="whitespace-nowrap">
                <?php if ($st === 'inaktif'): ?>
                    <span class="rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">Inaktif</span>
                <?php else: ?>
                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
                <?php endif; ?>
            </td>
            <td class="whitespace-nowrap text-right" data-dt-no-hl>
                <a href="<?= SecurityHelper::e($fileViewUrl) ?>" target="_blank" rel="noopener"
                   class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    PDF
                </a>
            </td>
        </tr>
    <?php
    endforeach;
    $yearlyRowsHtml = (string) ob_get_clean();
}

$signerSlots = [
    ['slot' => 'menyetujui', 'param' => 'ttd_menyetujui_id', 'label' => 'Menyetujui (Kasubbag Umum)'],
    ['slot' => 'petugas', 'param' => 'ttd_petugas_id', 'label' => 'Petugas Arsip'],
    ['slot' => 'mengetahui', 'param' => 'ttd_mengetahui_id', 'label' => 'Mengetahui (Kepala Kantor)'],
];
?>
<div class="space-y-5">
    <!-- Top 4 Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3 dark:border-slate-800" role="tablist" aria-label="Jenis Laporan Arsip">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_arsip&tab=daftar_berkas&tahun=' . $tahun)) ?>"
           role="tab" aria-selected="<?= $activeTab === 'daftar_berkas' ? 'true' : 'false' ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $activeTab === 'daftar_berkas' ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Daftar Berkas
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_arsip&tab=daftar_isi&tahun=' . $tahun)) ?>"
           role="tab" aria-selected="<?= $activeTab === 'daftar_isi' ? 'true' : 'false' ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $activeTab === 'daftar_isi' ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Daftar Isi Berkas
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_arsip&tab=aski&tahun=' . $tahun)) ?>"
           role="tab" aria-selected="<?= $activeTab === 'aski' ? 'true' : 'false' ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $activeTab === 'aski' ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Rekap ASKI UP
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_arsip&tab=buku_registrasi&tahun=' . $tahun . '&jenis_surat=' . rawurlencode($jenisSurat))) ?>"
           role="tab" aria-selected="<?= $activeTab === 'buku_registrasi' ? 'true' : 'false' ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $activeTab === 'buku_registrasi' ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Buku Registrasi Surat
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_arsip&tab=periode&tahun=' . $tahun)) ?>"
           role="tab" aria-selected="<?= $isLegacyTab ? 'true' : 'false' ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $isLegacyTab ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Laporan Periode &amp; Matriks
        </a>
    </div>

    <?php if (!$isLegacyTab && $unfiledDocsCount > 0): ?>
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200" role="alert">
            <div>
                <strong>Perhatian:</strong> Masih terdapat <span class="font-mono font-bold tabular-nums"><?= $unfiledDocsCount ?></span> dokumen pada tahun <strong><?= $tahun ?></strong> yang <strong>belum diberkaskan</strong>, sehingga belum masuk ke Daftar Berkas / Daftar Isi Berkas resmi.
            </div>
            <a href="<?= SecurityHelper::e($unfiledLinkUrl) ?>"
               class="shrink-0 rounded-lg border border-amber-500 bg-white px-3 py-1.5 font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-400/50 dark:bg-slate-900 dark:text-amber-200">
                Buka Tab Belum Diberkaskan &rarr;
            </a>
        </div>
    <?php endif; ?>

    <?php if ($activeTab === 'daftar_berkas' || $activeTab === 'daftar_isi'): ?>
        <?php
        $isIsi = ($activeTab === 'daftar_isi');
        $cetakUrl = $isIsi ? $cetakDaftarIsiUrl : $cetakDaftarBerkasUrl;
        $xlsxUrl = $isIsi ? $xlsxDaftarIsiUrl : $xlsxDaftarBerkasUrl;
        $totalBerkas = 0;
        $totalItems = 0;
        foreach ($groups as $grp) {
            $gb = is_array($grp['berkas'] ?? null) ? $grp['berkas'] : [];
            $totalBerkas += count($gb);
            foreach ($gb as $bRow) {
                $totalItems += $isIsi
                    ? (is_array($bRow['items'] ?? null) ? count($bRow['items']) : 0)
                    : (int) ($bRow['jumlah_item'] ?? 0);
            }
        }
        ?>
        <!-- Filter & Export Bar -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('index.php')) ?>" id="form-laporan-berkas" class="space-y-4">
                <input type="hidden" name="page" value="laporan_arsip">
                <input type="hidden" name="tab" value="<?= SecurityHelper::e($activeTab) ?>">

                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="lap_berkas_tahun" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Tahun Berkas</label>
                            <select id="lap_berkas_tahun" name="tahun"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <?php foreach ($availableYears as $y): ?>
                                    <option value="<?= (int) $y ?>" <?= (int) $y === $tahun ? 'selected' : '' ?>><?= (int) $y ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="lap_berkas_status" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Status Penyusutan</label>
                            <select id="lap_berkas_status" name="status"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="semua" <?= $statusGroup === 'semua' ? 'selected' : '' ?>>Semua (Kecuali Musnah)</option>
                                <option value="aktif" <?= $statusGroup === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="inaktif" <?= $statusGroup === 'inaktif' ? 'selected' : '' ?>>Inaktif</option>
                            </select>
                        </div>
                        <label class="inline-flex cursor-pointer items-center gap-2 pb-2 text-xs text-slate-700 dark:text-slate-300">
                            <input type="checkbox" name="include_musnah" value="1" <?= $includeMusnah ? 'checked' : '' ?> class="rounded border-slate-300 text-role-primary">
                            Sertakan berkas berstatus Musnah
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="btn-role h-9 text-xs">Tampilkan Preview</button>
                        <button type="button"
                                popovertarget="dd_lap_berkas_export"
                                aria-expanded="false"
                                class="btn-secondary action-dd-trigger h-9 px-3 text-xs">
                            <span>Ekspor / Cetak</span>
                            <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="dd_lap_berkas_export" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                            <a href="<?= SecurityHelper::e($cetakUrl) ?>" target="_blank" rel="noopener"
                               data-export-cetak
                               data-base-page="<?= SecurityHelper::e($isIsi ? 'cetak_daftar_isi_berkas' : 'cetak_daftar_berkas') ?>"
                               class="action-dd-item">
                                <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                                <span>Cetak / PDF Lanskap</span>
                            </a>
                            <a href="<?= SecurityHelper::e($xlsxUrl) ?>"
                               data-export-xlsx
                               data-base-action="<?= SecurityHelper::e($isIsi ? 'export_daftar_isi_berkas_xlsx' : 'export_daftar_berkas_xlsx') ?>"
                               class="action-dd-item">
                                <span class="action-dd-badge action-dd-badge-xlsx">XLSX</span>
                                <span>Ekspor Excel (.xlsx)</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 3-Signatory Override Picker (optional) -->
                <details class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/40" <?= $hasActiveOverrides ? 'open' : '' ?>>
                    <summary class="cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-200">
                        Override Sementara 3 Penandatangan (Opsional)
                        <?php if ($hasActiveOverrides): ?>
                            <span class="ml-2 rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 dark:border-indigo-500/40 dark:bg-indigo-500/15 dark:text-indigo-300">Aktif</span>
                        <?php endif; ?>
                    </summary>
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Default diambil dari menu <strong>Pengaturan &amp; DIPA</strong>. Perubahan di sini hanya berlaku untuk pratinjau, cetak PDF, dan ekspor Excel kali ini.
                    </p>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        <?php foreach ($signerSlots as $sc): ?>
                            <?php
                            $sData = is_array($signers[$sc['slot']] ?? null) ? $signers[$sc['slot']] : [];
                            $ovId = (string) ($sData['override_id'] ?? '');
                            $curNama = trim((string) ($sData['nama'] ?? '')) ?: '(Belum diatur)';
                            $curNip = trim((string) ($sData['nip'] ?? ''));
                            ?>
                            <div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                                <input type="hidden" name="<?= SecurityHelper::e($sc['param']) ?>" id="ttd-input-<?= SecurityHelper::e($sc['slot']) ?>" value="<?= SecurityHelper::e($ovId) ?>">
                                <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300"><?= SecurityHelper::e($sc['label']) ?></div>
                                <div id="ttd-label-<?= SecurityHelper::e($sc['slot']) ?>" class="mt-1 truncate text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($curNama) ?></div>
                                <div id="ttd-sub-<?= SecurityHelper::e($sc['slot']) ?>" class="truncate font-mono text-[10px] text-slate-500 dark:text-slate-400"><?= $curNip !== '' ? SecurityHelper::e('NIP. ' . $curNip) : '-' ?></div>
                                <div class="mt-2 flex items-center gap-2">
                                    <button type="button"
                                            data-open-signer-picker="<?= SecurityHelper::e($sc['slot']) ?>"
                                            data-signer-title="<?= SecurityHelper::e($sc['label']) ?>"
                                            class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                        Pilih Pegawai
                                    </button>
                                    <button type="button"
                                            data-reset-signer="<?= SecurityHelper::e($sc['slot']) ?>"
                                            class="text-[11px] font-semibold text-rose-600 hover:underline dark:text-rose-400 <?= $ovId === '' ? 'hidden' : '' ?>">
                                        Reset
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            </form>
        </section>

        <!-- Summary Strip -->
        <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Tahun Laporan</div>
                <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= $tahun ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Grup Aktif</div>
                <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= count($groups) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Berkas</div>
                <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400"><?= $totalBerkas ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Item Dokumen</div>
                <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-indigo-600 dark:text-indigo-400"><?= $totalItems ?></div>
            </div>
        </div>

        <!-- Official Plain-White Preview Table -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-700 dark:bg-white">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-black">
                <div>
                    <h2 class="text-sm font-bold uppercase"><?= $isIsi ? 'DAFTAR ISI BERKAS TAHUN ' . $tahun : 'DAFTAR BERKAS TAHUN ' . $tahun ?></h2>
                    <p class="text-[11px] text-slate-600">
                        <?= SecurityHelper::e((string) ($meta['arsip_pencipta'] ?? '-')) ?> &middot; <?= SecurityHelper::e((string) ($meta['nama_unit_kerja'] ?? '-')) ?>
                    </p>
                </div>
                <span class="text-[11px] text-slate-500">Pratinjau tata letak cetak resmi (polos tanpa fill warna)</span>
            </div>

            <div class="overflow-x-auto">
                <?php if (!$isIsi): ?>
                    <table class="no-zebra w-full min-w-[920px] border-collapse border border-black bg-white text-xs text-black" style="background:#ffffff;">
                        <thead>
                            <tr class="font-bold">
                                <th class="border border-black px-2 py-2 text-center">NO</th>
                                <th class="border border-black px-2 py-2 text-center">No. Berkas</th>
                                <th colspan="2" class="border border-black px-2 py-2 text-center">KODE KLASIFIKASI</th>
                                <th class="border border-black px-2 py-2 text-center">URAIAN INFORMASI BERKAS</th>
                                <th class="border border-black px-2 py-2 text-center">KURUN WAKTU</th>
                                <th class="border border-black px-2 py-2 text-center">JUMLAH (Berkas)</th>
                                <th class="border border-black px-2 py-2 text-center">KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP</th>
                            </tr>
                            <tr class="text-[11px] font-bold">
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <th class="border border-black px-1 py-1 text-center">(<?= $i ?>)</th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($groups === []): ?>
                                <tr><td colspan="8" class="border border-black px-3 py-6 text-center italic">Belum ada berkas arsip untuk filter yang dipilih.</td></tr>
                            <?php else: ?>
                                <?php $seq = 1; ?>
                                <?php foreach ($groups as $grp): ?>
                                    <?php $gb = is_array($grp['berkas'] ?? null) ? $grp['berkas'] : []; if ($gb === []) continue; ?>
                                    <tr class="font-bold">
                                        <td colspan="2" class="border border-black px-2 py-1.5 text-center uppercase"><?= SecurityHelper::e((string) $grp['kode']) ?></td>
                                        <td colspan="6" class="border border-black px-2 py-1.5 uppercase"><?= SecurityHelper::e((string) $grp['label']) ?></td>
                                    </tr>
                                    <?php foreach ($gb as $b): ?>
                                        <tr>
                                            <td class="border border-black px-2 py-1.5 text-center tabular-nums"><?= $seq++ ?></td>
                                            <td class="border border-black px-2 py-1.5 text-center font-mono tabular-nums"><?= (int) ($b['no_berkas'] ?? 0) ?></td>
                                            <td class="border border-black px-2 py-1.5 text-center font-mono whitespace-nowrap"><?= SecurityHelper::e((string) ($b['kode_klasifikasi'] ?? '-')) ?></td>
                                            <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e(trim((string) ($b['nama_klasifikasi'] ?? '')) ?: '-') ?></td>
                                            <td class="border border-black px-2 py-1.5">
                                                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . (int) ($b['id_berkas'] ?? 0))) ?>" class="hover:underline">
                                                    <?= SecurityHelper::e(trim((string) ($b['judul_berkas'] ?? '')) ?: '-') ?>
                                                </a>
                                            </td>
                                            <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap tabular-nums"><?= SecurityHelper::e($fmtKurun($b)) ?></td>
                                            <td class="border border-black px-2 py-1.5 text-center tabular-nums">1</td>
                                            <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e((string) ($b['skkaad'] ?? 'Biasa')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <table class="no-zebra w-full min-w-[1120px] border-collapse border border-black bg-white text-[11px] text-black" style="background:#ffffff;">
                        <thead>
                            <tr class="font-bold">
                                <th class="border border-black px-1.5 py-2 text-center">NO</th>
                                <th class="border border-black px-1.5 py-2 text-center">NO BERKAS</th>
                                <th class="border border-black px-1.5 py-2 text-center">JUDUL BERKAS</th>
                                <th colspan="2" class="border border-black px-1.5 py-2 text-center">KODE KLASIFIKASI</th>
                                <th class="border border-black px-1.5 py-2 text-center">NO ITEM ARSIP</th>
                                <th class="border border-black px-1.5 py-2 text-center">TANGGAL</th>
                                <th class="border border-black px-1.5 py-2 text-center">URAIAN INFORMASI ARSIP</th>
                                <th class="border border-black px-1.5 py-2 text-center">TAHUN</th>
                                <th class="border border-black px-1.5 py-2 text-center">JUMLAH ARSIP (Lembar)</th>
                                <th class="border border-black px-1.5 py-2 text-center">KETERANGAN</th>
                                <th class="border border-black px-1.5 py-2 text-center">KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP</th>
                            </tr>
                            <tr class="text-[10px] font-bold">
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <th class="border border-black px-1 py-1 text-center">(<?= $i ?>)</th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($groups === []): ?>
                                <tr><td colspan="12" class="border border-black px-3 py-6 text-center italic">Belum ada berkas arsip untuk filter yang dipilih.</td></tr>
                            <?php else: ?>
                                <?php $seq = 1; ?>
                                <?php foreach ($groups as $grp): ?>
                                    <?php $gb = is_array($grp['berkas'] ?? null) ? $grp['berkas'] : []; if ($gb === []) continue; ?>
                                    <tr class="font-bold">
                                        <td colspan="2" class="border border-black px-1.5 py-1.5 text-center uppercase"><?= SecurityHelper::e((string) $grp['kode']) ?></td>
                                        <td colspan="10" class="border border-black px-2 py-1.5 uppercase"><?= SecurityHelper::e((string) $grp['label']) ?></td>
                                    </tr>
                                    <?php foreach ($gb as $b): ?>
                                        <?php
                                        $berkasNo = $seq++;
                                        $noBerkas = (int) ($b['no_berkas'] ?? 0);
                                        $judulBerkas = trim((string) ($b['judul_berkas'] ?? '')) ?: '-';
                                        $kodeKlasB = (string) ($b['kode_klasifikasi'] ?? '-');
                                        $namaKlasB = trim((string) ($b['nama_klasifikasi'] ?? '')) ?: '-';
                                        $items = is_array($b['items'] ?? null) ? array_values($b['items']) : [];
                                        $rowspan = max(1, count($items));
                                        if ($items === []):
                                        ?>
                                            <tr>
                                                <td class="border border-black px-1.5 py-1.5 text-center align-top tabular-nums"><?= $berkasNo ?></td>
                                                <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono tabular-nums"><?= $noBerkas ?></td>
                                                <td class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e($judulBerkas) ?></td>
                                                <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono whitespace-nowrap"><?= SecurityHelper::e($kodeKlasB) ?></td>
                                                <td class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e($namaKlasB) ?></td>
                                                <td colspan="7" class="border border-black px-2 py-1.5 text-center italic">Belum ada item dokumen di dalam berkas.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($items as $iPos => $it): ?>
                                                <?php
                                                $tglRaw = trim((string) ($it['tgl_surat'] ?? ''));
                                                $uraian = trim((string) ($it['uraian_informasi'] ?? '')) ?: ((string) ($it['judul'] ?? '-'));
                                                ?>
                                                <tr>
                                                    <?php if ($iPos === 0): ?>
                                                        <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 text-center align-top tabular-nums"><?= $berkasNo ?></td>
                                                        <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 text-center align-top font-mono tabular-nums"><?= $noBerkas ?></td>
                                                        <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e($judulBerkas) ?></td>
                                                        <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 text-center align-top font-mono whitespace-nowrap"><?= SecurityHelper::e($kodeKlasB) ?></td>
                                                        <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e($namaKlasB) ?></td>
                                                    <?php endif; ?>
                                                    <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono tabular-nums"><?= (int) ($it['no_item_arsip'] ?? ($iPos + 1)) ?></td>
                                                    <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap"><?= SecurityHelper::e(DateHelper::formatIndo($tglRaw !== '' ? $tglRaw : null)) ?></td>
                                                    <td class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e($uraian) ?></td>
                                                    <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono tabular-nums"><?= SecurityHelper::e(substr($tglRaw, 0, 4) ?: '-') ?></td>
                                                    <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono tabular-nums"><?= max(1, (int) ($it['jumlah_lembar'] ?? 1)) ?></td>
                                                    <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap"><?= SecurityHelper::e(trim((string) ($it['media_arsip'] ?? '')) ?: 'Tekstual') ?></td>
                                                    <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap"><?= SecurityHelper::e(trim((string) ($it['skkaad'] ?? '')) ?: 'Biasa') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>

        <!-- Signer Override Modal Picker (uses api=pegawai_search_arsip) -->
        <dialog id="laporan-signer-modal"
                data-pegawai-api="<?= SecurityHelper::e($pegawaiApiUrl) ?>"
                class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <div class="flex max-h-[82vh] flex-col">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h3 id="laporan-signer-title" class="text-sm font-bold text-slate-900 dark:text-white">Pilih Pegawai Penandatangan</h3>
                    <button type="button" data-dialog-close aria-label="Tutup dialog"
                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <input type="search" id="laporan-signer-search" placeholder="Cari nama, NIP, pangkat, atau jabatan..."
                           class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    <button type="button" id="laporan-signer-go" class="btn-role px-3 py-2 text-xs">Cari</button>
                </div>
                <div id="laporan-signer-list" class="min-h-[180px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
                <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <span id="laporan-signer-info" class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"></span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="laporan-signer-prev"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Sebelumnya
                        </button>
                        <span id="laporan-signer-page" class="px-1 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-300">1 / 1</span>
                        <button type="button" id="laporan-signer-next"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </dialog>

    <?php elseif ($activeTab === 'aski'): ?>
        <?php
        $dataUmum = is_array($askiReport['data_umum'] ?? null) ? $askiReport['data_umum'] : [];
        $indikator = is_array($askiReport['indikator'] ?? null) ? $askiReport['indikator'] : [];
        $overdue = is_array($askiReport['overdue_aktif'] ?? null) ? $askiReport['overdue_aktif'] : [];
        $eventOpen = is_array($askiReport['event_terbuka'] ?? null) ? $askiReport['event_terbuka'] : [];
        $breakdown = null;
        foreach ($dataUmum as $it) {
            if ((int) ($it['no'] ?? 0) === 9 && is_array($it['breakdown'] ?? null)) {
                $breakdown = $it['breakdown'];
                break;
            }
        }
        $statusBadge = static function (string $st): string {
            return match (strtolower($st)) {
                'hijau' => 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300',
                'kuning' => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300',
                default => 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300',
            };
        };
        ?>
        <!-- ASKI Filter Bar -->
        <section class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('index.php')) ?>" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="page" value="laporan_arsip">
                <input type="hidden" name="tab" value="aski">
                <label for="tahun_aski" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Pelaporan ASKI:</label>
                <select id="tahun_aski" name="tahun"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($availableYears as $y): ?>
                        <option value="<?= (int) $y ?>" <?= (int) $y === $tahun ? 'selected' : '' ?>><?= (int) $y ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-role text-xs">Muat Rekap</button>
            </form>
            <div class="flex flex-wrap gap-2">
                <button type="button"
                        popovertarget="dd_lap_aski_export"
                        aria-expanded="false"
                        class="btn-secondary action-dd-trigger h-9 px-3 text-xs">
                    <span>Ekspor / Cetak</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_lap_aski_export" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                    <a href="<?= SecurityHelper::e($cetakAskiUrl) ?>" target="_blank" rel="noopener" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span>Cetak Ringkasan ASKI</span>
                    </a>
                    <a href="<?= SecurityHelper::e($xlsxAskiUrl) ?>" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-xlsx">XLSX</span>
                        <span>Ekspor Excel (.xlsx)</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Audit Readiness Indicators -->
        <section class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($indikator as $ind): ?>
                <?php $st = strtolower((string) ($ind['status'] ?? 'merah')); ?>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($ind['label'] ?? '')) ?></h3>
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase <?= $statusBadge($st) ?>">
                            <?= SecurityHelper::e($st) ?>
                        </span>
                    </div>
                    <div class="mt-2 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e((string) ($ind['nilai'] ?? '')) ?></div>
                    <div class="mt-0.5 text-[11px] font-medium text-slate-500 dark:text-slate-400">Target: <?= SecurityHelper::e((string) ($ind['target'] ?? '')) ?></div>
                    <p class="mt-2 text-xs text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($ind['detail'] ?? '')) ?></p>
                </article>
            <?php endforeach; ?>
        </section>

        <!-- 15-Item DATA UMUM Table -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">DATA UMUM Unit Pengolah (15 Butir Resmi ASKI UP)</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Butir 7, 8, dan 10 bersifat kumulatif lintas tahun atas seluruh berkas aktif.</p>
                </div>
                <?php if (is_array($breakdown)): ?>
                    <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Butir 9: <?= ($breakdown['mode'] ?? '') === 'rolling_365' ? '365 Hari' : 'Kalender ' . $tahun ?> (<?= SecurityHelper::e((string) ($breakdown['window_start'] ?? '')) ?> s.d. <?= SecurityHelper::e((string) ($breakdown['window_end'] ?? '')) ?>)
                    </span>
                <?php endif; ?>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-800">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3 text-center font-semibold">No</th>
                            <th class="px-4 py-3 text-left font-semibold">Uraian</th>
                            <th class="px-4 py-3 text-left font-semibold">Nilai / Isian</th>
                            <th class="px-4 py-3 text-center font-semibold">Satuan</th>
                            <th class="px-4 py-3 text-left font-semibold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($dataUmum as $idx => $item): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2.5 text-center font-mono tabular-nums text-slate-500"><?= (int) ($item['no'] ?? ($idx + 1)) ?></td>
                                <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($item['label'] ?? '')) ?></td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($item['nilai'] ?? '')) ?></td>
                                <td class="px-4 py-2.5 text-center text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($item['satuan'] ?? '')) ?></td>
                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400"><?= SecurityHelper::e((string) ($item['keterangan'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Overdue Active & Open Event Tables -->
        <div class="grid gap-5 lg:grid-cols-2">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-900 dark:text-white">Berkas Aktif Melewati Retensi Aktif</h3>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif')) ?>" class="text-[11px] font-semibold text-role-primary hover:underline">Buka Arsip Inaktif &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php if ($overdue === []): ?>
                                <tr><td class="px-5 py-6 text-center italic text-slate-500">Tidak ada berkas aktif yang melewati batas retensi aktif.</td></tr>
                            <?php else: ?>
                                <?php foreach ($overdue as $b): ?>
                                    <tr>
                                        <td class="px-4 py-2.5">
                                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . (int) $b['id_berkas'])) ?>" class="font-semibold text-slate-900 hover:underline dark:text-white">
                                                <?= SecurityHelper::e($b['grup_primer'] . ' #' . $b['no_berkas'] . ' — ' . $b['judul_berkas']) ?>
                                            </a>
                                            <div class="text-[11px] text-slate-500">Batas aktif: <?= SecurityHelper::e(DateHelper::formatIndo((string) ($b['tgl_akhir_aktif'] ?? ''))) ?> &middot; Nasib: <?= SecurityHelper::e((string) ($b['nasib_akhir'] ?? '-')) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-900 dark:text-white">Berkas Terbuka Berbasis Event</h3>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas')) ?>" class="text-[11px] font-semibold text-role-primary hover:underline">Kelola Berkas &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php if ($eventOpen === []): ?>
                                <tr><td class="px-5 py-6 text-center italic text-slate-500">Tidak ada berkas terbuka berbasis event saat ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($eventOpen as $b): ?>
                                    <tr>
                                        <td class="px-4 py-2.5">
                                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . (int) $b['id_berkas'])) ?>" class="font-semibold text-slate-900 hover:underline dark:text-white">
                                                <?= SecurityHelper::e($b['grup_primer'] . ' #' . $b['no_berkas'] . ' — ' . $b['judul_berkas']) ?>
                                            </a>
                                            <div class="text-[11px] text-slate-500">Pemicu: <?= SecurityHelper::e((string) ($b['retensi_aktif_pemicu'] ?? '-')) ?> &middot; Tahun <?= (int) ($b['tahun_berkas'] ?? 0) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

    <?php elseif ($activeTab === 'buku_registrasi'): ?>
        <?php
        $regQuery = array_merge([
            'tahun' => (string) $tahun,
            'jenis_surat' => $jenisSurat,
            'orientasi' => $orientasi,
        ], $bukuTglAwal !== '' ? ['reg_tgl_awal' => $bukuTglAwal] : [],
           $bukuTglAkhir !== '' ? ['reg_tgl_akhir' => $bukuTglAkhir] : [],
           $includeBelumArsip ? ['include_belum_arsip' => '1'] : []);
        $cetakBukuUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['page' => 'cetak_buku_registrasi'], $regQuery)));
        $xlsxBukuUrl = AppUrlHelper::url('?' . http_build_query(array_merge(['action' => 'export_buku_registrasi_xlsx'], $regQuery)));
        $jenisDisplayLabel = $jenisSurat === '__SEMUA__' ? 'SEMUA JENIS SURAT' : mb_strtoupper($jenisSurat, 'UTF-8');
        $fmtShortRegDate = static function (string $iso): string {
            $iso = trim($iso);
            if ($iso === '' || $iso === '0000-00-00') {
                return '-';
            }
            $ts = strtotime($iso);
            return $ts !== false ? date('j-M-Y', $ts) : $iso;
        };
        ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('index.php')) ?>" class="space-y-4">
                <input type="hidden" name="page" value="laporan_arsip">
                <input type="hidden" name="tab" value="buku_registrasi">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label for="reg_jenis_surat" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Jenis Surat</label>
                        <select id="reg_jenis_surat" name="jenis_surat"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <?php foreach ($jenisList as $jn): ?>
                                <?php $jName = (string) ($jn['nama_jenis'] ?? ''); if ($jName === '') continue; ?>
                                <option value="<?= SecurityHelper::e($jName) ?>" <?= strcasecmp($jenisSurat, $jName) === 0 ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e($jName) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="__SEMUA__" <?= $jenisSurat === '__SEMUA__' ? 'selected' : '' ?>>Semua Jenis Surat</option>
                        </select>
                    </div>
                    <div>
                        <label for="reg_tahun" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Tahun</label>
                        <select id="reg_tahun" name="tahun"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <?php foreach ($availableYears as $y): ?>
                                <option value="<?= (int) $y ?>" <?= (int) $y === $tahun ? 'selected' : '' ?>><?= (int) $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="reg_tgl_awal" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Tgl. Awal (Opsional)</label>
                        <input type="date" id="reg_tgl_awal" name="reg_tgl_awal" value="<?= SecurityHelper::e($bukuTglAwal) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="reg_tgl_akhir" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Tgl. Akhir (Opsional)</label>
                        <input type="date" id="reg_tgl_akhir" name="reg_tgl_akhir" value="<?= SecurityHelper::e($bukuTglAkhir) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="reg_orientasi" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Orientasi Cetak</label>
                        <select id="reg_orientasi" name="orientasi"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="P" <?= $orientasi === 'P' ? 'selected' : '' ?>>Portrait (Tegak)</option>
                            <option value="L" <?= $orientasi === 'L' ? 'selected' : '' ?>>Landscape (Mendatar)</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                        <input type="checkbox" name="include_belum_arsip" value="1" <?= $includeBelumArsip ? 'checked' : '' ?> class="rounded border-slate-300 text-role-primary">
                        Sertakan nomor surat yang belum diarsipkan (dari Penomoran Surat)
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="btn-role h-9 text-xs">Tampilkan Preview</button>
                        <button type="button"
                                popovertarget="dd_lap_buku_export"
                                aria-expanded="false"
                                class="btn-secondary action-dd-trigger h-9 px-3 text-xs">
                            <span>Ekspor / Cetak</span>
                            <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="dd_lap_buku_export" popover="auto" data-action-dd-panel class="action-dd-panel w-52">
                            <a href="<?= SecurityHelper::e($cetakBukuUrl) ?>" target="_blank" rel="noopener" class="action-dd-item">
                                <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                                <span>Cetak / PDF</span>
                            </a>
                            <a href="<?= SecurityHelper::e($xlsxBukuUrl) ?>" class="action-dd-item">
                                <span class="action-dd-badge action-dd-badge-xlsx">XLSX</span>
                                <span>Export Excel (.xlsx)</span>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 text-center dark:border-slate-800">
                <div class="text-sm font-bold uppercase tracking-wide text-slate-900 dark:text-white">
                    DAFTAR REGISTRASI <?= SecurityHelper::e($jenisDisplayLabel) ?>
                </div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                    <?= SecurityHelper::e((string) ($meta['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?>
                </div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    TAHUN <?= $tahun ?> &middot; <?= count($bukuRows) ?> baris
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-300 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <th class="w-12 border-r border-slate-200 px-3 py-2.5 text-center dark:border-slate-700">NO.</th>
                            <th class="w-28 border-r border-slate-200 px-3 py-2.5 text-center dark:border-slate-700">TANGGAL TERIMA</th>
                            <th class="w-56 border-r border-slate-200 px-3 py-2.5 text-center dark:border-slate-700">NOMOR SURAT</th>
                            <th class="w-28 border-r border-slate-200 px-3 py-2.5 text-center dark:border-slate-700">TANGGAL SURAT</th>
                            <th class="border-r border-slate-200 px-3 py-2.5 text-left dark:border-slate-700">ISI RINGKAS</th>
                            <th class="w-20 border-r border-slate-200 px-3 py-2.5 text-center dark:border-slate-700">JUMLAH</th>
                            <th class="w-36 px-3 py-2.5 text-left">KET.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <?php if ($bukuRows === []): ?>
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center italic text-slate-500 dark:text-slate-400">
                                    Tidak ada data registrasi untuk jenis surat dan periode yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bukuRows as $idx => $bRow): ?>
                                <tr class="<?= $idx % 2 === 1 ? 'bg-slate-50/70 dark:bg-slate-800/30' : 'bg-white dark:bg-slate-900' ?> align-top">
                                    <td class="border-r border-slate-200 px-3 py-2 text-center font-mono tabular-nums text-slate-600 dark:border-slate-800 dark:text-slate-300"><?= (int) ($bRow['no'] ?? 0) ?></td>
                                    <td class="whitespace-nowrap border-r border-slate-200 px-3 py-2 text-center tabular-nums text-slate-700 dark:border-slate-800 dark:text-slate-200"><?= SecurityHelper::e($fmtShortRegDate((string) ($bRow['tgl_terima'] ?? ''))) ?></td>
                                    <td class="border-r border-slate-200 px-3 py-2 font-mono text-[11px] font-semibold text-slate-900 dark:border-slate-800 dark:text-white"><?= SecurityHelper::e((string) ($bRow['nomor_surat'] ?? '-')) ?></td>
                                    <td class="whitespace-nowrap border-r border-slate-200 px-3 py-2 text-center tabular-nums text-slate-700 dark:border-slate-800 dark:text-slate-200"><?= SecurityHelper::e($fmtShortRegDate((string) ($bRow['tgl_surat'] ?? ''))) ?></td>
                                    <td class="border-r border-slate-200 px-3 py-2 text-slate-800 dark:border-slate-100"><?= SecurityHelper::e((string) ($bRow['isi_ringkas'] ?? '-')) ?></td>
                                    <td class="border-r border-slate-200 px-3 py-2 text-center font-mono tabular-nums text-slate-700 dark:border-slate-800 dark:text-slate-200"><?= $bRow['jumlah'] !== null ? (int) $bRow['jumlah'] : '' ?></td>
                                    <td class="px-3 py-2 text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($bRow['ket'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php else: ?>
        <!-- Sub-tabs inside TAB 4: Laporan Periode & Matriks (existing tabs preserved) -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan&tab=periode')) ?>"
               class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition <?= $activeTab === 'periode' ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
                Laporan Periode
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan&tab=tahunan&tahun=' . $tahun)) ?>"
               class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition <?= $activeTab === 'tahunan' ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
                Laporan Tahunan Terpadu
            </a>
        </div>

        <?php if ($activeTab === 'periode'): ?>
            <!-- LAPORAN PERIODE -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Filter Laporan Periode</h3>
                <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('index.php')) ?>" id="form-laporan-periode" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <input type="hidden" name="page" id="laporan-page-input" value="laporan">
                    <input type="hidden" name="tab" value="periode">

                    <div>
                        <label for="lap_tgl_awal" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Dari Tanggal</label>
                        <input type="date" id="lap_tgl_awal" name="tgl_awal" value="<?= SecurityHelper::e($tglAwal) ?>" required
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="lap_tgl_akhir" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Sampai Tanggal</label>
                        <input type="date" id="lap_tgl_akhir" name="tgl_akhir" value="<?= SecurityHelper::e($tglAkhir) ?>" required
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="lap_kategori" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Kategori</label>
                        <select id="lap_kategori" name="kategori"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">-- Semua Kategori --</option>
                            <?php foreach ($jenisList as $jn): ?>
                                <?php $jName = (string) ($jn['nama_jenis'] ?? ''); ?>
                                <option value="<?= SecurityHelper::e($jName) ?>" <?= $kategori === $jName ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e($jName) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="Lainnya" <?= $kategori === 'Lainnya' ? 'selected' : '' ?>>Arsip Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label for="lap_klas" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Klasifikasi</label>
                        <select id="lap_klas" name="kode_klas"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">-- Semua --</option>
                            <?php foreach ($klasList as $kl): ?>
                                <?php $kCode = (string) ($kl['kode'] ?? ''); ?>
                                <option value="<?= SecurityHelper::e($kCode) ?>" <?= $kodeKlas === $kCode ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e($kCode) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="lap_status" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Status Retensi</label>
                        <select id="lap_status" name="status_retensi"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">-- Semua --</option>
                            <option value="aktif" <?= $statusRetensi === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="inaktif" <?= $statusRetensi === 'inaktif' ? 'selected' : '' ?>>Inaktif</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:col-span-2 lg:col-span-5">
                        <div class="flex items-center gap-4 text-xs">
                            <span class="font-semibold text-slate-600 dark:text-slate-400">Orientasi Cetak:</span>
                            <label class="inline-flex items-center gap-1.5">
                                <input type="radio" name="orientasi" value="P" <?= $orientasi === 'P' ? 'checked' : '' ?> class="text-role-primary">
                                Portrait
                            </label>
                            <label class="inline-flex items-center gap-1.5">
                                <input type="radio" name="orientasi" value="L" <?= $orientasi === 'L' ? 'checked' : '' ?> class="text-role-primary">
                                Landscape
                            </label>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan&tab=periode')) ?>"
                               class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                Reset
                            </a>
                            <button type="submit" data-laporan-submit="preview" class="btn-role text-xs">
                                Tampilkan Preview
                            </button>
                            <button type="submit" data-laporan-submit="print"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">
                                Cetak PDF
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <?php
            $dtId = 'dt_laporan_periode';
            $dtSearchPlaceholder = 'Cari dalam hasil laporan periode...';
            $dtFilters = [];
            $dtPills = [];
            $dtSelectable = false;
            $dtPageSize = 25;
            $dtColumns = [
                ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Perihal / Judul', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Asal / Tujuan', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Klasifikasi', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Berkas', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
            ];
            $dtRowsHtml = $periodeRowsHtml;
            $dtEmptyText = 'Tidak ada dokumen arsip pada rentang filter tersebut.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>

        <?php else: ?>
            <!-- LAPORAN TAHUNAN TERPADU -->
            <section class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('index.php')) ?>" class="flex flex-wrap items-center gap-3">
                    <input type="hidden" name="page" value="laporan">
                    <input type="hidden" name="tab" value="tahunan">
                    <label for="tahun_matrix" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Anggaran / Rekap:</label>
                    <select id="tahun_matrix" name="tahun"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($availableYears as $y): ?>
                            <option value="<?= (int) $y ?>" <?= (int) $y === $tahun ? 'selected' : '' ?>><?= (int) $y ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-role text-xs">Muat Rekap</button>
                </form>

                <div class="flex flex-wrap gap-2">
                    <button type="button"
                            popovertarget="dd_lap_tahunan_export"
                            aria-expanded="false"
                            class="btn-secondary action-dd-trigger h-9 px-3 text-xs">
                        <span>Cetak Laporan</span>
                        <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div id="dd_lap_tahunan_export" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=cetak_laporan_tahunan&tahun=' . $tahun . '&mode=rekap&orientasi=L')) ?>"
                           target="_blank" rel="noopener"
                           class="action-dd-item">
                            <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                            <span>Cetak Rekap Matriks</span>
                        </a>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=cetak_laporan_tahunan&tahun=' . $tahun . '&mode=lengkap&orientasi=L')) ?>"
                           target="_blank" rel="noopener"
                           class="action-dd-item">
                            <span class="action-dd-badge action-dd-badge-print">PRT</span>
                            <span>Cetak Daftar Lengkap</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- Summary Strip -->
            <div class="kpi-strip grid-cols-2 lg:grid-cols-5">
                <div class="kpi-cell">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Tahun <?= $tahun ?></div>
                    <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($matrixTotals['grand_total'] ?? 0) ?></div>
                </div>
                <div class="kpi-cell">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Surat Masuk</div>
                    <div class="mt-0.5 font-mono text-xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"><?= (int) ($matrixTotals['surat_masuk'] ?? 0) ?></div>
                </div>
                <div class="kpi-cell">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Naskah Internal</div>
                    <div class="mt-0.5 font-mono text-xl font-bold text-blue-600 tabular-nums dark:text-blue-400"><?= (int) ($matrixTotals['surat_internal'] ?? 0) ?></div>
                </div>
                <div class="kpi-cell">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Aktif / Inaktif</div>
                    <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                        <?= (int) ($matrixTotals['aktif'] ?? 0) ?>
                        <span class="text-slate-400">/</span>
                        <span class="text-red-600 dark:text-red-400"><?= (int) ($matrixTotals['inaktif'] ?? 0) ?></span>
                    </div>
                </div>
                <div class="kpi-cell">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">TTD QR Selesai</div>
                    <div class="mt-0.5 font-mono text-xl font-bold text-indigo-600 tabular-nums dark:text-indigo-400"><?= (int) ($matrixTotals['signed'] ?? 0) ?></div>
                </div>
            </div>

            <!-- Monthly Volume Chart (Chart.js Local) -->
            <section class="surface-card p-5">
                <div class="mb-4">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Statistik Surat Bulanan <?= $tahun ?></h3>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="yearlyArsipChart" aria-label="Grafik Statistik Surat Bulanan <?= $tahun ?>"></canvas>
                </div>
            </section>

            <!-- 12-Month x All-Categories Matrix Table -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Matriks Korespondensi 12 Bulan &times; Seluruh Kategori (<?= $tahun ?>)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-800">
                        <thead class="bg-slate-100 text-[11px] uppercase tracking-wider text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Bulan</th>
                                <?php foreach ($matrixCategories as $cat): ?>
                                    <th class="whitespace-nowrap px-3 py-3 text-center font-semibold"><?= SecurityHelper::e($cat) ?></th>
                                <?php endforeach; ?>
                                <th class="whitespace-nowrap bg-slate-200/70 px-4 py-3 text-center font-bold dark:bg-slate-700/60">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <?php $mRow = is_array($matrixMonths[$m] ?? null) ? $matrixMonths[$m] : []; ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    <td class="whitespace-nowrap px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($bulanNames[$m]) ?></td>
                                    <?php foreach ($matrixCategories as $cat): ?>
                                        <?php $val = (int) ($mRow[$cat] ?? 0); ?>
                                        <td class="px-3 py-2.5 text-center font-mono tabular-nums <?= $val > 0 ? 'font-bold text-slate-900 dark:text-white' : 'text-slate-300 dark:text-slate-600' ?>">
                                            <?= $val ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="bg-slate-50 px-4 py-2.5 text-center font-mono font-bold text-slate-900 tabular-nums dark:bg-slate-800/50 dark:text-white">
                                        <?= (int) ($mRow['_total'] ?? 0) ?>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                        <tfoot class="border-t-2 border-slate-300 bg-slate-100 font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            <tr>
                                <td class="px-4 py-3 uppercase">Total Tahunan</td>
                                <?php foreach ($matrixCategories as $cat): ?>
                                    <td class="px-3 py-3 text-center font-mono tabular-nums"><?= (int) ($byCategory[$cat] ?? 0) ?></td>
                                <?php endforeach; ?>
                                <td class="bg-slate-200 px-4 py-3 text-center font-mono tabular-nums dark:bg-slate-700">
                                    <?= (int) ($matrixTotals['grand_total'] ?? 0) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <!-- Full Yearly Document Register -->
            <div class="space-y-3">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Lengkap Dokumen Tahun <?= $tahun ?></h3>
                <?php
                $dtId = 'dt_laporan_tahunan';
                $dtSearchPlaceholder = 'Cari dokumen tahun ' . $tahun . '...';
                $catOpts = [];
                foreach ($matrixCategories as $cat) {
                    $catOpts[$cat] = $cat;
                }
                $dtFilters = [
                    ['key' => 'kategori', 'label' => 'Kategori', 'options' => $catOpts],
                    ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'inaktif' => 'Inaktif']],
                ];
                $dtPills = [];
                $dtSelectable = false;
                $dtPageSize = 10;
                $dtColumns = [
                    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
                    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
                    ['label' => 'Perihal / Judul', 'sortable' => true, 'type' => 'text'],
                    ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
                    ['label' => 'Klasifikasi', 'sortable' => true, 'type' => 'text'],
                    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
                    ['label' => 'Berkas', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
                ];
                $dtRowsHtml = $yearlyRowsHtml;
                $dtEmptyText = 'Belum ada arsip tercatat pada tahun ' . $tahun . '.';
                require SARSIP_ROOT . '/views/components/datatable_pro.php';
                ?>
            </div>

            <script id="yearlyChartData" type="application/json"><?= $chartPayloadJson ?: '{}' ?></script>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Keep Print / Excel URLs synced with current filters and signer overrides
    const berkasForm = document.getElementById('form-laporan-berkas');
    const cetakExportLink = berkasForm ? berkasForm.querySelector('[data-export-cetak]') : null;
    const xlsxExportLink = berkasForm ? berkasForm.querySelector('[data-export-xlsx]') : null;
    function syncExportUrls() {
        if (!berkasForm) return;
        const tahunEl = berkasForm.querySelector('[name="tahun"]');
        const statusEl = berkasForm.querySelector('[name="status"]');
        const musnahEl = berkasForm.querySelector('[name="include_musnah"]');
        const signerParams = ['ttd_menyetujui_id', 'ttd_petugas_id', 'ttd_mengetahui_id'];
        const applyParams = function (link, primaryKey, primaryVal) {
            if (!link || !primaryVal) return;
            const url = new URL(link.href, window.location.origin);
            url.search = '';
            url.searchParams.set(primaryKey, primaryVal);
            if (tahunEl && tahunEl.value) url.searchParams.set('tahun', tahunEl.value);
            if (statusEl && statusEl.value) url.searchParams.set('status', statusEl.value);
            if (musnahEl && musnahEl.checked) url.searchParams.set('include_musnah', '1');
            signerParams.forEach(function (key) {
                const inp = berkasForm.querySelector('[name="' + key + '"]');
                const val = inp ? String(inp.value || '').trim() : '';
                if (/^\d+$/.test(val) && Number(val) > 0) {
                    url.searchParams.set(key, val);
                }
            });
            link.setAttribute('href', url.pathname + url.search);
        };
        if (cetakExportLink) {
            applyParams(cetakExportLink, 'page', cetakExportLink.getAttribute('data-base-page') || '');
        }
        if (xlsxExportLink) {
            applyParams(xlsxExportLink, 'action', xlsxExportLink.getAttribute('data-base-action') || '');
        }
    }
    if (berkasForm) {
        ['tahun', 'status', 'include_musnah'].forEach(function (fieldName) {
            const el = berkasForm.querySelector('[name="' + fieldName + '"]');
            if (!el) return;
            el.addEventListener('change', syncExportUrls);
            el.addEventListener('input', syncExportUrls);
        });
        syncExportUrls();
    }

    // 3-Signatory Override Picker (Daftar Berkas & Daftar Isi Berkas)
    const signerModal = document.getElementById('laporan-signer-modal');
    if (signerModal) {
        const pegawaiApi = signerModal.getAttribute('data-pegawai-api') || '';
        const titleEl = document.getElementById('laporan-signer-title');
        const searchEl = document.getElementById('laporan-signer-search');
        const listEl = document.getElementById('laporan-signer-list');
        const infoEl = document.getElementById('laporan-signer-info');
        const pageEl = document.getElementById('laporan-signer-page');
        const prevBtn = document.getElementById('laporan-signer-prev');
        const nextBtn = document.getElementById('laporan-signer-next');
        const goBtn = document.getElementById('laporan-signer-go');
        let activeSlot = '';
        let curPage = 1;
        let totalPages = 1;
        let timer = null;

        function makeEl(tag, cls, txt) {
            const node = document.createElement(tag);
            if (cls) node.className = cls;
            if (txt !== undefined && txt !== null) node.textContent = String(txt);
            return node;
        }

        function showMessage(msg) {
            listEl.replaceChildren(
                makeEl('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', msg)
            );
        }

        function loadPegawai(page) {
            curPage = Math.max(1, page);
            const q = (searchEl.value || '').trim();
            const sep = pegawaiApi.indexOf('?') === -1 ? '?' : '&';
            const url = pegawaiApi + sep + new URLSearchParams({ q: q, page: String(curPage), per_page: '10' }).toString();
            showMessage('Memuat data pegawai...');
            const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
            fetcher(url, { method: 'GET' })
                .then(function (resp) {
                    if (!resp.ok) throw new Error('Gagal memuat daftar pegawai (HTTP ' + resp.status + ').');
                    return resp.json();
                })
                .then(function (data) {
                    const items = Array.isArray(data && data.items) ? data.items : [];
                    const total = Number((data && data.total) || items.length || 0);
                    totalPages = Math.max(1, Number((data && data.total_pages) || Math.ceil(total / 10) || 1));
                    infoEl.textContent = 'Total ' + total + ' pegawai';
                    pageEl.textContent = curPage + ' / ' + totalPages;
                    prevBtn.disabled = curPage <= 1;
                    nextBtn.disabled = curPage >= totalPages;
                    if (items.length === 0) {
                        showMessage('Tidak ada pegawai yang cocok.');
                        return;
                    }
                    const frag = document.createDocumentFragment();
                    items.forEach(function (it) {
                        const btn = makeEl('button', 'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800');
                        btn.type = 'button';
                        const left = makeEl('div', 'min-w-0 flex-1');
                        left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
                        const meta = [];
                        if (it.nip) meta.push('NIP ' + it.nip);
                        if (it.pangkat_golongan) meta.push(it.pangkat_golongan);
                        if (it.jabatan) meta.push(it.jabatan);
                        left.appendChild(makeEl('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', meta.join(' • ') || '-'));
                        btn.appendChild(left);
                        btn.appendChild(makeEl('span', 'shrink-0 text-[11px] font-semibold text-role-primary', 'Pilih'));
                        btn.addEventListener('click', function () {
                            const hidden = document.getElementById('ttd-input-' + activeSlot);
                            const lbl = document.getElementById('ttd-label-' + activeSlot);
                            const sub = document.getElementById('ttd-sub-' + activeSlot);
                            const resetBtn = document.querySelector('[data-reset-signer="' + activeSlot + '"]');
                            if (hidden) hidden.value = String(it.id_pegawai || '');
                            if (lbl) lbl.textContent = String(it.nama_lengkap || '-');
                            if (sub) sub.textContent = it.nip ? 'NIP. ' + it.nip : '-';
                            if (resetBtn) resetBtn.classList.remove('hidden');
                            syncExportUrls();
                            signerModal.close();
                        });
                        frag.appendChild(btn);
                    });
                    listEl.replaceChildren(frag);
                })
                .catch(function (err) {
                    showMessage(err && err.message ? err.message : 'Gagal memuat pegawai.');
                });
        }

        document.addEventListener('click', function (ev) {
            const openBtn = ev.target.closest('[data-open-signer-picker]');
            if (openBtn) {
                activeSlot = openBtn.getAttribute('data-open-signer-picker') || '';
                titleEl.textContent = 'Pilih Pegawai: ' + (openBtn.getAttribute('data-signer-title') || '');
                searchEl.value = '';
                signerModal.showModal();
                loadPegawai(1);
                return;
            }
            const resetBtn = ev.target.closest('[data-reset-signer]');
            if (resetBtn) {
                const slot = resetBtn.getAttribute('data-reset-signer') || '';
                const hidden = document.getElementById('ttd-input-' + slot);
                const lbl = document.getElementById('ttd-label-' + slot);
                const sub = document.getElementById('ttd-sub-' + slot);
                if (hidden) hidden.value = '';
                if (lbl) lbl.textContent = '(Default Pengaturan)';
                if (sub) sub.textContent = 'Klik Tampilkan Preview untuk memuat ulang';
                resetBtn.classList.add('hidden');
                syncExportUrls();
            }
        });
        if (goBtn) goBtn.addEventListener('click', function () { loadPegawai(1); });
        if (searchEl) {
            searchEl.addEventListener('input', function () {
                if (timer) clearTimeout(timer);
                timer = setTimeout(function () { loadPegawai(1); }, 250);
            });
        }
        if (prevBtn) prevBtn.addEventListener('click', function () { if (curPage > 1) loadPegawai(curPage - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { if (curPage < totalPages) loadPegawai(curPage + 1); });
        signerModal.addEventListener('click', function (ev) { if (ev.target === signerModal) signerModal.close(); });
    }

    // Legacy Laporan Periode print button
    const form = document.getElementById('form-laporan-periode');
    const pageInput = document.getElementById('laporan-page-input');
    if (form && pageInput) {
        form.querySelectorAll('[data-laporan-submit]').forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                const mode = btn.getAttribute('data-laporan-submit');
                if (mode === 'print') {
                    ev.preventDefault();
                    if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                        return;
                    }
                    const params = new URLSearchParams();
                    new FormData(form).forEach(function (val, key) {
                        params.append(key, String(val));
                    });
                    params.set('page', 'cetak_laporan_arsip');
                    const action = form.getAttribute('action') || window.location.pathname;
                    const sep = action.indexOf('?') === -1 ? '?' : '&';
                    window.open(action + sep + params.toString(), '_blank', 'noopener');
                } else {
                    pageInput.value = 'laporan';
                    form.target = '_self';
                }
            });
        });
    }

    // Legacy Yearly Chart.js
    const canvas = document.getElementById('yearlyArsipChart');
    const dataEl = document.getElementById('yearlyChartData');
    if (canvas && dataEl && typeof window.Chart !== 'undefined') {
        let payload;
        try {
            payload = JSON.parse(dataEl.textContent || '{}');
        } catch (err) {
            return;
        }
        const isDark = document.documentElement.classList.contains('dark');
        const tickColor = isDark ? '#cbd5e1' : '#475569';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(148, 163, 184, 0.25)';

        new window.Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: payload.labels || [],
                datasets: [
                    {
                        label: 'Naskah Internal',
                        data: payload.internal || [],
                        backgroundColor: 'rgba(59, 130, 246, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Surat Masuk (Eksternal)',
                        data: payload.masuk || [],
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: tickColor, font: { size: 12 } },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        ticks: { color: tickColor },
                        grid: { display: false },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { color: tickColor, precision: 0 },
                        grid: { color: gridColor },
                    },
                },
            },
        });
    }
});
</script>
