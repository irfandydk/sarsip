<?php
declare(strict_types=1);

$trips = is_array($trips ?? null) ? $trips : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$bulanOptions = is_array($bulanOptions ?? null) ? $bulanOptions : [];
$activeTahun = (int) ($activeTahun ?? 0);
$activeBulan = (int) ($activeBulan ?? 0);
$activeKategori = (string) ($activeKategori ?? '');
$activeJenis = (string) ($activeJenis ?? '');
$activeStatus = (string) ($activeStatus ?? '');
$printUrl = (string) ($printUrl ?? AppUrlHelper::url('?page=cetak_laporan_keuangan'));
$summary = is_array($summary ?? null) ? $summary : [
    'jumlah_kegiatan' => 0,
    'jumlah_peserta' => 0,
    'aktif' => 0,
    'selesai' => 0,
    'sptjm_terbit' => 0,
    'total_nominal' => 0.0,
    'total_serapan' => 0.0,
    'by_kategori' => [],
];
$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');

$katStyles = [
    'jaldis_umum' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'operasi_sar' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    'latihan' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'siaga_khusus' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
];

$statusBadge = [
    'draft' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'aktif' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
    'selesai' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
    'batal' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
];

ob_start();
foreach ($trips as $idx => $trip):
    $idSppd = (int) ($trip['id_sppd'] ?? 0);
    $kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
    $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
    $status = (string) ($trip['status'] ?? 'draft');
    $biaya = (float) ($trip['total_biaya'] ?? 0);
    $tglBerangkat = (string) ($trip['tgl_berangkat'] ?? '');
    $tglKembali = (string) ($trip['tgl_kembali'] ?? '');
    $yr = substr($tglBerangkat, 0, 4);
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-jenis="<?= SecurityHelper::e($jenis) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-filter-tahun="<?= SecurityHelper::e($yr) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="min-w-[190px]" data-sort-value="<?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '')) ?>">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd)) ?>"
               class="font-mono text-xs font-bold text-slate-900 hover:text-amber-700 hover:underline dark:text-white dark:hover:text-amber-400">
                <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
            </a>
            <?php if (!empty($trip['nomor_sptjm'])): ?>
                <div class="mt-0.5 font-mono text-[10px] text-emerald-700 dark:text-emerald-400">
                    SPTJM: <?= SecurityHelper::e((string) $trip['nomor_sptjm']) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?>
            </span>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($katStyles[$kat] ?? 'bg-slate-100 text-slate-700') ?>">
                <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kat] ?? $kat) ?>
            </span>
        </td>
        <td class="min-w-[180px] text-xs text-slate-700 dark:text-slate-200">
            <div class="font-semibold"><?= SecurityHelper::e((string) ($trip['tempat_tujuan'] ?? '-')) ?></div>
            <div class="line-clamp-1 text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) ($trip['maksud_perjalanan'] ?? '')) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglBerangkat) ?>">
            <div><?= SecurityHelper::e(DateHelper::formatIndo($tglBerangkat)) ?></div>
            <div class="text-[11px] text-slate-400 tabular-nums">s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglKembali)) ?> (<?= (int) ($trip['lama_hari'] ?? 1) ?> hr)</div>
        </td>
        <td class="whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300">
            <?= SecurityHelper::e((string) ($trip['kode_akun'] ?? '-')) ?>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums" data-sort-value="<?= (int) ($trip['jumlah_peserta'] ?? 0) ?>">
            <?= (int) ($trip['jumlah_peserta'] ?? 0) ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-bold tabular-nums text-slate-900 dark:text-white"
            data-sort-value="<?= number_format($biaya, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($biaya)) ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($statusBadge[$status] ?? $statusBadge['draft']) ?>">
                <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?>
            </span>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-6">
    <!-- Filter Card & Dedicated Print Link (never mutates form action/target) -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="badge-role">Rekapitulasi Keuangan</span>
                <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Laporan &amp; Rekap Perjalanan Dinas (E-SPPD)</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Filter berdasarkan Tahun, Bulan, Kategori Kegiatan, Jenis SPD, dan Status perjalanan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_keuangan')) ?>"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Reset Filter
                </a>
                <a href="<?= SecurityHelper::e($printUrl) ?>"
                   target="_blank"
                   rel="noopener"
                   class="btn-role">
                    Cetak Rekap Dinas
                </a>
            </div>
        </div>

        <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="hidden" name="page" value="laporan_keuangan">

            <div>
                <label for="lk_tahun" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun</label>
                <select id="lk_tahun" name="tahun" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($tahunList as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= (int) $yr === $activeTahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lk_bulan" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Bulan</label>
                <select id="lk_bulan" name="bulan" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Bulan</option>
                    <?php foreach ($bulanOptions as $mVal => $mLabel): ?>
                        <option value="<?= (int) $mVal ?>" <?= (int) $mVal === $activeBulan ? 'selected' : '' ?>><?= SecurityHelper::e($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lk_kategori" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Kategori</label>
                <select id="lk_kategori" name="kategori" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Kategori</option>
                    <?php foreach (SPPD_KATEGORI_LABELS as $kVal => $kLabel): ?>
                        <option value="<?= SecurityHelper::e($kVal) ?>" <?= $kVal === $activeKategori ? 'selected' : '' ?>><?= SecurityHelper::e($kLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lk_jenis" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Jenis SPD</label>
                <select id="lk_jenis" name="jenis" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Jenis</option>
                    <?php foreach (SPPD_JENIS_LABELS as $jVal => $jLabel): ?>
                        <option value="<?= SecurityHelper::e($jVal) ?>" <?= $jVal === $activeJenis ? 'selected' : '' ?>><?= SecurityHelper::e($jLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lk_status" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Status</label>
                <select id="lk_status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <?php foreach (SppdModel::STATUS_LABELS as $sVal => $sLabel): ?>
                        <option value="<?= SecurityHelper::e($sVal) ?>" <?= $sVal === $activeStatus ? 'selected' : '' ?>><?= SecurityHelper::e($sLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="btn-role w-full text-xs font-bold">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </section>

    <!-- Summary KPI Cards -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Jumlah Kegiatan</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                <?= (int) $summary['jumlah_kegiatan'] ?>
            </div>
            <div class="mt-1 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                Aktif: <?= (int) $summary['aktif'] ?> &middot; Selesai: <?= (int) $summary['selesai'] ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Personil Tugas</div>
            <div class="mt-1 font-mono text-2xl font-bold text-amber-700 tabular-nums dark:text-amber-400">
                <?= (int) $summary['jumlah_peserta'] ?>
            </div>
            <div class="mt-1 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                SPTJM terbit: <?= (int) $summary['sptjm_terbit'] ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Nominal Terfilter</div>
            <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                <?= SecurityHelper::e($formatRupiah((float) $summary['total_nominal'])) ?>
            </div>
            <div class="mt-1 text-[11px] italic text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e(TerbilangHelper::rupiah((float) $summary['total_nominal'])) ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Serapan (Aktif &amp; Selesai)</div>
            <div class="mt-1 font-mono text-xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400">
                <?= SecurityHelper::e($formatRupiah((float) $summary['total_serapan'])) ?>
            </div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Draft &amp; batal dikecualikan
            </div>
        </div>
    </section>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableLaporanKeuangan';
    $dtSearchPlaceholder = 'Cari nomor SPT, SPTJM, tujuan, maksud, atau akun MAK...';
    $dtFilters = [];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 25;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Nomor SPT / SPTJM', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jenis', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Tujuan & Maksud', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Periode', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Akun / MAK', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Peserta', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
        ['label' => 'Total Biaya', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ];
    $dtEmptyText = 'Tidak ada perjalanan dinas yang cocok dengan filter terpilih.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>
