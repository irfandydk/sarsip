<?php
declare(strict_types=1);

$activeTab = ($activeTab ?? 'periode') === 'tahunan' ? 'tahunan' : 'periode';
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$klasList = is_array($klasList ?? null) ? $klasList : [];
$periodeDocs = is_array($periodeDocs ?? null) ? $periodeDocs : [];
$yearlyDocs = is_array($yearlyDocs ?? null) ? $yearlyDocs : [];
$availableYears = is_array($availableYears ?? null) ? $availableYears : [(int) date('Y')];
$matrix = is_array($matrix ?? null) ? $matrix : ['categories' => [], 'months' => [], 'totals' => []];
$tahun = (int) ($tahun ?? date('Y'));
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

// Prepare Chart.js monthly series for Tab Tahunan Terpadu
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
$chartPayloadJson = json_encode([
    'labels' => $bulanShort,
    'masuk' => $chartMasuk,
    'internal' => $chartInternal,
    'tahun' => $tahun,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

// Build Periode DataTablePro rows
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

// Build Yearly Complete DataTablePro rows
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
?>
<div class="space-y-5">
    <!-- Top Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan&tab=periode')) ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $activeTab === 'periode' ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Laporan Periode
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan&tab=tahunan&tahun=' . $tahun)) ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $activeTab === 'tahunan' ? 'bg-role-primary text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' ?>">
            Laporan Tahunan Terpadu
        </a>
    </div>

    <?php if ($activeTab === 'periode'): ?>
        <!-- TAB 1: LAPORAN PERIODE -->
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
        <!-- TAB 2: LAPORAN TAHUNAN TERPADU -->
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
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=cetak_laporan_tahunan&tahun=' . $tahun . '&mode=rekap&orientasi=L')) ?>"
                   target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">
                    Cetak Rekap Matriks
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=cetak_laporan_tahunan&tahun=' . $tahun . '&mode=lengkap&orientasi=L')) ?>"
                   target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Cetak Daftar Lengkap
                </a>
            </div>
        </section>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Tahun <?= $tahun ?></div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($matrixTotals['grand_total'] ?? 0) ?></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Surat Masuk</div>
                <div class="mt-1 font-mono text-2xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"><?= (int) ($matrixTotals['surat_masuk'] ?? 0) ?></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Naskah Internal</div>
                <div class="mt-1 font-mono text-2xl font-bold text-blue-600 tabular-nums dark:text-blue-400"><?= (int) ($matrixTotals['surat_internal'] ?? 0) ?></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Aktif / Inaktif</div>
                <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= (int) ($matrixTotals['aktif'] ?? 0) ?>
                    <span class="text-slate-400">/</span>
                    <span class="text-red-600 dark:text-red-400"><?= (int) ($matrixTotals['inaktif'] ?? 0) ?></span>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">TTD QR Selesai</div>
                <div class="mt-1 font-mono text-2xl font-bold text-indigo-600 tabular-nums dark:text-indigo-400"><?= (int) ($matrixTotals['signed'] ?? 0) ?></div>
            </div>
        </div>

        <!-- Monthly Volume Chart (Chart.js Local) -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Statistik Surat Bulanan <?= $tahun ?></h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan volume Surat Masuk (Eksternal) dan Naskah Dinas Internal per bulan.</p>
                </div>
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
            $dtFilters = [
                ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'inaktif' => 'Inaktif']],
            ];
            $pillOpts = [['value' => 'ALL', 'label' => 'Semua Kategori']];
            foreach ($matrixCategories as $cat) {
                $pillOpts[] = ['value' => $cat, 'label' => $cat];
            }
            $dtPills = ['key' => 'kategori', 'items' => $pillOpts];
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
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
