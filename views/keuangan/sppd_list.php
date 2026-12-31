<?php
declare(strict_types=1);

$trips = is_array($trips ?? null) ? $trips : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$stats = is_array($stats ?? null) ? $stats : [
    'total' => 0, 'draft' => 0, 'aktif' => 0, 'selesai' => 0, 'locked' => 0, 'total_serapan' => 0.0,
];
$user = AuthHelper::user();
$isAdmin = ($user !== null && ($user['role'] ?? '') === 'administrator');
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

$mekanismeStyles = [
    'ls_pegawai' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'ls_bendahara' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
    'gup_bendahara' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
];
$mekanismeOptions = SPPD_MEKANISME_LABELS + ['__empty__' => 'Belum Ditentukan'];

$tahunOptions = [];
foreach ($tahunList as $yr) {
    $tahunOptions[(string) $yr] = (string) $yr;
}

ob_start();
foreach ($trips as $idx => $trip):
    $idSppd = (int) ($trip['id_sppd'] ?? 0);
    $kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
    $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
    $status = (string) ($trip['status'] ?? 'draft');
    $mek = (string) ($trip['mekanisme_pembayaran'] ?? '');
    $mekFilterVal = $mek !== '' ? $mek : '__empty__';
    $mekLabel = (string) ($trip['mekanisme_label'] ?? 'Belum Ditentukan');
    $biaya = (float) ($trip['total_biaya'] ?? 0);
    $tglBerangkat = (string) ($trip['tgl_berangkat'] ?? '');
    $tglKembali = (string) ($trip['tgl_kembali'] ?? '');
    $yr = substr($tglBerangkat, 0, 4);
    $isLocked = !empty($trip['is_locked']);
    $nomorSptjm = (string) ($trip['nomor_sptjm'] ?? '');
    $detailUrl = AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd);
    $editUrl = AppUrlHelper::url('?page=sppd_form&id=' . $idSppd);
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-jenis="<?= SecurityHelper::e($jenis) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-filter-mekanisme="<?= SecurityHelper::e($mekFilterVal) ?>"
        data-filter-tahun="<?= SecurityHelper::e($yr) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="max-w-[200px] break-words" data-sort-value="<?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '')) ?>">
            <a href="<?= SecurityHelper::e($detailUrl) ?>"
               class="font-mono text-xs font-bold text-slate-900 hover:text-amber-700 hover:underline dark:text-white dark:hover:text-amber-400">
                <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
            </a>
            <?php if (!empty($trip['nama_utama'])): ?>
                <div class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                    <?= SecurityHelper::e((string) $trip['nama_utama']) ?>
                </div>
            <?php endif; ?>
            <?php if ($isLocked): ?>
                <div class="mt-1 inline-flex items-center gap-1 rounded-md border border-slate-300 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <?= SecurityHelper::e($nomorSptjm !== '' ? $nomorSptjm : 'SPTJM Terbit') ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?>
            </span>
            <div class="mt-1">
                <span class="inline-flex rounded border px-1.5 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($mekanismeStyles[$mek] ?? 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700') ?>">
                    <?= SecurityHelper::e($mekLabel) ?>
                </span>
            </div>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($katStyles[$kat] ?? 'bg-slate-100 text-slate-700') ?>">
                <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kat] ?? $kat) ?>
            </span>
        </td>
        <td class="max-w-[180px] break-words text-xs text-slate-700 dark:text-slate-200">
            <div class="font-semibold"><?= SecurityHelper::e((string) ($trip['tempat_tujuan'] ?? '-')) ?></div>
            <div class="line-clamp-1 text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) ($trip['maksud_perjalanan'] ?? '')) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglBerangkat) ?>">
            <div><?= SecurityHelper::e(DateHelper::formatIndo($tglBerangkat)) ?></div>
            <div class="text-[11px] text-slate-400 tabular-nums">s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglKembali)) ?> (<?= (int) ($trip['lama_hari'] ?? 1) ?> hr)</div>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200"
            data-sort-value="<?= (int) ($trip['jumlah_peserta'] ?? 0) ?>">
            <?= (int) ($trip['jumlah_peserta'] ?? 0) ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-bold tabular-nums text-slate-900 dark:text-slate-100"
            data-sort-value="<?= number_format($biaya, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($biaya)) ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($statusBadge[$status] ?? $statusBadge['draft']) ?>">
                <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1">
                <a href="<?= SecurityHelper::e($detailUrl) ?>"
                   class="rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-300">
                    Detail
                </a>
                <?php if (!$isLocked || $isAdmin): ?>
                    <a href="<?= SecurityHelper::e($editUrl) ?>"
                       class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        Edit
                    </a>
                <?php endif; ?>
                <?php if (!$isLocked): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_delete')) ?>"
                          method="POST"
                          data-confirm-title="Hapus Perjalanan Dinas?"
                          data-confirm-text="<?= SecurityHelper::e('Hapus data perjalanan dinas ' . (string) ($trip['nomor_spt'] ?? '') . ' beserta seluruh pesertanya?') ?>"
                          data-confirm-btn="Ya, Hapus">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                        <button type="submit"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-4">
    <!-- Action Row + Compact KPI Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="kpi-strip flex-1 grid-cols-2 lg:grid-cols-5">
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total</div>
                <div class="font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Draft</div>
                <div class="font-mono text-lg font-bold text-slate-600 tabular-nums dark:text-slate-300"><?= (int) $stats['draft'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Aktif</div>
                <div class="font-mono text-lg font-bold text-amber-600 tabular-nums dark:text-amber-400"><?= (int) $stats['aktif'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Selesai</div>
                <div class="font-mono text-lg font-bold text-emerald-600 tabular-nums dark:text-emerald-400">
                    <?= (int) $stats['selesai'] ?>
                    <span class="text-xs font-medium text-slate-400">(<?= (int) $stats['locked'] ?>)</span>
                </div>
            </div>
            <div class="kpi-cell col-span-2 lg:col-span-1">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Serapan</div>
                <div class="font-mono text-base font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= SecurityHelper::e($formatRupiah((float) $stats['total_serapan'])) ?>
                </div>
            </div>
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_form')) ?>" class="btn-role shrink-0">
            + Input Perjalanan Dinas
        </a>
    </div>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableSppdList';
    $dtSearchPlaceholder = 'Cari nomor SPT, nama utama, tujuan, atau nomor SPTJM...';
    $dtFilters = [
        ['key' => 'kategori', 'label' => 'Kategori', 'options' => SPPD_KATEGORI_LABELS],
        ['key' => 'jenis', 'label' => 'Jenis', 'options' => SPPD_JENIS_LABELS],
        ['key' => 'mekanisme', 'label' => 'Mekanisme', 'options' => $mekanismeOptions],
        ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOptions],
    ];
    $dtPills = [
        'key' => 'status',
        'items' => [
            ['value' => 'ALL', 'label' => 'Semua Status'],
            ['value' => 'draft', 'label' => 'Draft'],
            ['value' => 'aktif', 'label' => 'Aktif'],
            ['value' => 'selesai', 'label' => 'Selesai'],
            ['value' => 'batal', 'label' => 'Batal'],
        ],
    ];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Nomor SPT / Pegawai Utama', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jenis', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Tujuan & Maksud', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Periode', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Peserta', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
        ['label' => 'Total Biaya', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right'],
    ];
    $dtEmptyText = 'Belum ada perjalanan dinas yang tercatat.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>
