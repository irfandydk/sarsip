<?php
declare(strict_types=1);

$tahun = (int) ($tahun ?? date('Y'));
$laporanList = is_array($laporanList ?? null) ? $laporanList : [];
$currYear = (int) date('Y');

$sumTahunan = 0;
$sumLainnya = 0;
$totalPeg = count($laporanList);
foreach ($laporanList as $r) {
    $sumTahunan += (int) ($r['tahunan_diambil'] ?? 0);
    $sumLainnya += (int) ($r['lainnya_diambil'] ?? 0);
}

ob_start();
foreach ($laporanList as $idx => $row):
    $tDiambil = (int) ($row['tahunan_diambil'] ?? 0);
    $lDiambil = (int) ($row['lainnya_diambil'] ?? 0);
    $sisa = (int) ($row['total_sisa'] ?? 0);
    $riwayat = is_array($row['riwayat'] ?? null) ? $row['riwayat'] : [];
    $statusKey = $sisa <= 0 ? 'habis' : ($sisa <= 4 ? 'menipis' : 'aman');
    ?>
    <tr data-filter-status="<?= SecurityHelper::e($statusKey) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td>
            <div class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($row['nama_lengkap'] ?? '-')) ?></div>
            <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= SecurityHelper::e((string) ($row['nip'] ?? '-')) ?></div>
        </td>
        <td class="text-xs text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($row['jabatan'] ?? '-')) ?></td>
        <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums" data-sort-value="<?= $tDiambil ?>"><?= $tDiambil ?> hr</td>
        <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums" data-sort-value="<?= $lDiambil ?>"><?= $lDiambil ?> hr</td>
        <td class="text-xs">
            <?php if ($riwayat === []): ?>
                <span class="italic text-slate-400">Belum ada cuti disetujui</span>
            <?php else: ?>
                <ul class="space-y-0.5 text-[11px] text-slate-700 dark:text-slate-300">
                    <?php foreach ($riwayat as $item): ?>
                        <li>
                            &bull; <span class="font-semibold"><?= SecurityHelper::e((string) ($item['nama_jenis'] ?? '-')) ?></span>
                            (<?= (int) ($item['total_hari'] ?? 0) ?> hr):
                            <?= SecurityHelper::e(DateHelper::formatIndo((string) ($item['tgl_mulai'] ?? ''))) ?>
                            s.d.
                            <?= SecurityHelper::e(DateHelper::formatIndo((string) ($item['tgl_selesai'] ?? ''))) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-sm font-bold tabular-nums" data-sort-value="<?= $sisa ?>"><?= $sisa ?> hr</td>
        <td class="whitespace-nowrap text-center">
            <?php if ($statusKey === 'habis'): ?>
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">Habis</span>
            <?php elseif ($statusKey === 'menipis'): ?>
                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Menipis</span>
            <?php else: ?>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Tersedia</span>
            <?php endif; ?>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-6">
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="badge-role">Rekapitulasi Tahunan</span>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Laporan Cuti Tahun <?= $tahun ?></h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Ringkasan pengambilan cuti tahunan, cuti lainnya, dan sisa kuota setiap pegawai.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex items-center gap-2">
                <input type="hidden" name="page" value="laporan_cuti">
                <select name="tahun" onchange="this.form.submit()" aria-label="Pilih Tahun Laporan"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php for ($y = $currYear - 2; $y <= $currYear + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=cetak_laporan_cuti&tahun=' . $tahun)) ?>"
               target="_blank"
               class="btn-role">
                Cetak Laporan
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= $totalPeg ?></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Hari Cuti Tahunan Diambil</div>
            <div class="mt-1 font-mono text-2xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= $sumTahunan ?> hr</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Hari Cuti Lainnya Diambil</div>
            <div class="mt-1 font-mono text-2xl font-bold text-amber-600 tabular-nums dark:text-amber-400"><?= $sumLainnya ?> hr</div>
        </div>
    </div>

    <?php
    $dtId = 'tableLaporanCuti';
    $dtSearchPlaceholder = 'Cari nama, NIP, jabatan, riwayat cuti...';
    $dtFilters = [];
    $dtPills = [
        'key' => 'status',
        'items' => [
            ['value' => 'ALL', 'label' => 'Semua'],
            ['value' => 'aman', 'label' => 'Tersedia'],
            ['value' => 'menipis', 'label' => 'Menipis'],
            ['value' => 'habis', 'label' => 'Habis'],
        ],
    ];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Pegawai / NIP', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jabatan', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Tahunan', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
        ['label' => 'Lainnya', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
        ['label' => 'Riwayat Cuti Disetujui', 'sortable' => false],
        ['label' => 'Sisa Kuota', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text', 'class' => 'text-center'],
    ];
    $dtEmptyText = 'Belum ada data laporan cuti.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>
