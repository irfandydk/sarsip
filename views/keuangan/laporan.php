<?php
declare(strict_types=1);

$trips = is_array($trips ?? null) ? $trips : [];
$groupedByKategori = is_array($groupedByKategori ?? null) ? $groupedByKategori : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$bulanOptions = is_array($bulanOptions ?? null) ? $bulanOptions : [];
$activeTahun = (int) ($activeTahun ?? 0);
$activeBulan = (int) ($activeBulan ?? 0);
$activeKategori = (string) ($activeKategori ?? '');
$activeJenis = (string) ($activeJenis ?? '');
$activeStatus = (string) ($activeStatus ?? '');
$activeMekanisme = (string) ($activeMekanisme ?? '');
$printUrl = (string) ($printUrl ?? AppUrlHelper::url('?page=cetak_laporan_keuangan'));
$xlsxUrl = (string) ($xlsxUrl ?? AppUrlHelper::url('?action=laporan_keuangan_export_xlsx'));
$summary = is_array($summary ?? null) ? $summary : [
    'jumlah_kegiatan' => 0,
    'jumlah_peserta' => 0,
    'aktif' => 0,
    'selesai' => 0,
    'sptjm_terbit' => 0,
    'total_nominal' => 0.0,
    'grand_total' => 0.0,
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
    $subKat = (string) ($trip['sub_kategori_display'] ?? SppdModel::resolveSubKategori($trip));
    $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
    $status = (string) ($trip['status'] ?? 'draft');
    $mek = (string) ($trip['mekanisme_pembayaran'] ?? '');
    $mekLabel = (string) ($trip['mekanisme_label'] ?? 'Belum Ditentukan');
    $biaya = (float) ($trip['total_biaya'] ?? 0);
    $tglSpt = (string) ($trip['tgl_spt'] ?? $trip['tgl_berangkat'] ?? '');
    $yr = substr((string) ($trip['tgl_berangkat'] ?? ''), 0, 4);
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-jenis="<?= SecurityHelper::e($jenis) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-filter-tahun="<?= SecurityHelper::e($yr) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="min-w-[180px]" data-sort-value="<?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '')) ?>">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd)) ?>"
               class="font-mono text-xs font-bold text-slate-900 hover:text-amber-700 hover:underline dark:text-white dark:hover:text-amber-400">
                <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
            </a>
            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                <span class="inline-flex rounded-full px-1.5 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($statusBadge[$status] ?? $statusBadge['draft']) ?>">
                    <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?>
                </span>
                <span class="text-[10px] text-slate-400"><?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?></span>
                <?php if ($mek !== ''): ?>
                    <span class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">
                        <?= SecurityHelper::e($mekLabel) ?>
                    </span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-700 dark:text-slate-200" data-sort-value="<?= SecurityHelper::e($tglSpt) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSpt)) ?>
        </td>
        <td class="min-w-[210px] text-xs text-slate-700 dark:text-slate-200">
            <div class="font-medium"><?= SecurityHelper::e((string) ($trip['maksud_perjalanan'] ?? '-')) ?></div>
            <?php if (!empty($trip['tempat_tujuan'])): ?>
                <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">Tujuan: <?= SecurityHelper::e((string) $trip['tempat_tujuan']) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300">
            <?= SecurityHelper::e((string) ($trip['kode_akun'] ?? '-')) ?>
        </td>
        <td class="min-w-[180px]" data-sort-value="<?= SecurityHelper::e((SPPD_KATEGORI_LABELS[$kat] ?? $kat) . ' ' . $subKat) ?>">
            <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($katStyles[$kat] ?? 'bg-slate-100 text-slate-700') ?>">
                <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kat] ?? $kat) ?>
            </span>
            <div class="mt-1 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                <?= SecurityHelper::e($subKat) ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-bold tabular-nums text-slate-900 dark:text-white"
            data-sort-value="<?= number_format($biaya, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($biaya)) ?>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-4">
    <!-- Filter Bar & Print -->
    <section class="surface-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-end gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_keuangan')) ?>" class="btn-secondary">
                Reset Filter
            </a>
            <a href="<?= SecurityHelper::e($xlsxUrl) ?>"
               class="btn-secondary text-xs">
                Unduh Excel (.xlsx)
            </a>
            <a href="<?= SecurityHelper::e($printUrl) ?>"
               target="_blank"
               rel="noopener"
               class="btn-role text-xs">
                Cetak Rekap Dinas
            </a>
        </div>

        <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7">
            <input type="hidden" name="page" value="laporan_keuangan">

            <div>
                <label for="lk_tahun" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun</label>
                <select id="lk_tahun" name="tahun" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="all" <?= (int) $activeTahun === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                    <?php foreach ($tahunList as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= (int) $yr === $activeTahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lk_bulan" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Bulan</label>
                <select id="lk_bulan" name="bulan" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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

            <div>
                <label for="lk_mekanisme" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Mekanisme</label>
                <select id="lk_mekanisme" name="mekanisme" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Mekanisme</option>
                    <?php foreach (SPPD_MEKANISME_LABELS as $mVal => $mLabel): ?>
                        <option value="<?= SecurityHelper::e($mVal) ?>" <?= $mVal === $activeMekanisme ? 'selected' : '' ?>><?= SecurityHelper::e($mLabel) ?></option>
                    <?php endforeach; ?>
                    <option value="__empty__" <?= $activeMekanisme === '__empty__' ? 'selected' : '' ?>>Belum Ditentukan</option>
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
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Grand Total Terfilter</div>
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

    <!-- Ringkasan per Kategori & Sub Kategori -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Rekap Subtotal per Kategori &amp; Sub Kategori</h3>
            <span class="font-mono text-xs font-bold text-slate-700 tabular-nums dark:text-slate-200">
                Grand Total: <?= SecurityHelper::e($formatRupiah((float) $summary['total_nominal'])) ?>
            </span>
        </div>
        <?php if ($groupedByKategori === []): ?>
            <p class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-xs italic text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Belum ada perjalanan dinas yang cocok dengan filter terpilih.
            </p>
        <?php else: ?>
            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-700">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <tr>
                            <th class="px-3.5 py-2.5 text-left">Kategori / Sub Kategori</th>
                            <th class="w-32 px-3.5 py-2.5 text-center">Jumlah Sprin</th>
                            <th class="w-48 px-3.5 py-2.5 text-right">Subtotal / Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <?php foreach ($groupedByKategori as $grp): ?>
                            <tr class="no-zebra-row bg-slate-100/80 font-bold text-slate-900 dark:bg-slate-800/80 dark:text-white">
                                <td class="px-3.5 py-2">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold <?= SecurityHelper::e($katStyles[(string) $grp['kategori']] ?? 'bg-white text-slate-700') ?>">
                                        <?= SecurityHelper::e((string) $grp['label']) ?>
                                    </span>
                                </td>
                                <td class="px-3.5 py-2 text-center font-mono tabular-nums"><?= (int) $grp['count'] ?></td>
                                <td class="px-3.5 py-2 text-right font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) $grp['subtotal'])) ?></td>
                            </tr>
                            <?php foreach ($grp['sub_groups'] as $sg): ?>
                                <tr class="text-slate-700 dark:text-slate-200">
                                    <td class="py-2 pl-8 pr-3.5">
                                        <span class="text-slate-400">&lfloor;</span>
                                        <?= SecurityHelper::e((string) $sg['label']) ?>
                                    </td>
                                    <td class="px-3.5 py-2 text-center font-mono tabular-nums"><?= (int) $sg['count'] ?></td>
                                    <td class="px-3.5 py-2 text-right font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) $sg['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-amber-50/70 font-bold text-slate-900 dark:bg-amber-500/10 dark:text-amber-100">
                        <tr>
                            <td class="px-3.5 py-2.5 text-right uppercase tracking-wide">Grand Total</td>
                            <td class="px-3.5 py-2.5 text-center font-mono tabular-nums"><?= (int) $summary['jumlah_kegiatan'] ?></td>
                            <td class="px-3.5 py-2.5 text-right font-mono text-sm tabular-nums"><?= SecurityHelper::e($formatRupiah((float) $summary['total_nominal'])) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Data Table Pro (Kolom ringkas) -->
    <?php
    $dtId = 'tableLaporanKeuangan';
    $dtSearchPlaceholder = 'Cari no. sprin, perihal, kode akun (MAK), kategori, atau sub kategori...';
    $dtFilters = [];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 25;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'No. Sprin', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Perihal', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Kode Akun (MAK)', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Kategori & Sub Kategori', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Total Biaya', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
    ];
    $dtEmptyText = 'Tidak ada perjalanan dinas yang cocok dengan filter terpilih.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>
