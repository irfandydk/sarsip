<?php
declare(strict_types=1);

$tahun = (int) ($tahun ?? date('Y'));
$rekapList = is_array($rekapList ?? null) ? $rekapList : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$currYear = (int) date('Y');

ob_start();
foreach ($rekapList as $idx => $row):
    $pid = (int) ($row['id_pegawai'] ?? 0);
    $n2 = (int) ($row['sisa_n2'] ?? 0);
    $n1 = (int) ($row['sisa_n1'] ?? 0);
    $n = (int) ($row['sisa_n'] ?? 12);
    $total = (int) ($row['total_sisa'] ?? ($n2 + $n1 + $n));
    $usage = is_array($row['usage'] ?? null) ? $row['usage'] : [];
    $totalUsed = (int) ($row['total_terpakai'] ?? 0);
    ?>
    <tr>
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td>
            <?php
            $rStat = PegawaiModel::normalizeStatus($row['status_kepegawaian'] ?? null, (string) ($row['nip'] ?? ''), (string) ($row['pangkat_golongan'] ?? ''));
            $rStatLbl = PegawaiModel::STATUS_LABELS[$rStat] ?? 'PNS';
            ?>
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($row['nama_lengkap'] ?? '-')) ?></span>
                <span class="inline-flex rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"><?= SecurityHelper::e($rStatLbl) ?></span>
            </div>
            <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= SecurityHelper::e((string) ($row['nip'] ?? '-')) ?></div>
        </td>
        <td class="text-xs text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($row['jabatan'] ?? '-')) ?></td>
        <td class="whitespace-nowrap text-center font-mono text-xs tabular-nums" data-sort-value="<?= $n2 ?>">
            <span class="inline-flex min-w-[2.2rem] justify-center rounded-md bg-slate-100 px-2 py-0.5 font-bold dark:bg-slate-800"><?= $n2 ?></span>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs tabular-nums" data-sort-value="<?= $n1 ?>">
            <span class="inline-flex min-w-[2.2rem] justify-center rounded-md bg-slate-100 px-2 py-0.5 font-bold dark:bg-slate-800"><?= $n1 ?></span>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs tabular-nums" data-sort-value="<?= $n ?>">
            <span class="inline-flex min-w-[2.2rem] justify-center rounded-md bg-teal-50 px-2 py-0.5 font-bold text-teal-700 dark:bg-teal-500/15 dark:text-teal-300"><?= $n ?></span>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-sm font-bold tabular-nums" data-sort-value="<?= $total ?>">
            <span class="<?= $total <= 3 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?>"><?= $total ?> hr</span>
        </td>
        <td class="text-xs" data-sort-value="<?= $totalUsed ?>">
            <?php if ($usage === []): ?>
                <span class="text-slate-400 italic">0 hr</span>
            <?php else: ?>
                <div class="flex flex-wrap gap-1">
                    <?php foreach ($jenisList as $j): ?>
                        <?php $cnt = (int) ($usage[(int) $j['id_jenis']] ?? 0); ?>
                        <?php if ($cnt > 0): ?>
                            <span class="rounded-md bg-amber-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                <?= SecurityHelper::e((string) $j['nama_jenis']) ?>: <?= $cnt ?> hr
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <button type="button"
                    data-saldo-edit
                    data-id="<?= $pid ?>"
                    data-nama="<?= SecurityHelper::e((string) ($row['nama_lengkap'] ?? '-')) ?>"
                    data-n="<?= $n ?>"
                    data-n1="<?= $n1 ?>"
                    data-n2="<?= $n2 ?>"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                Koreksi Saldo
            </button>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex items-center gap-2">
            <input type="hidden" name="page" value="rekap_cuti">
            <label for="rekap_tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun</label>
            <select id="rekap_tahun" name="tahun" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php
                $yearsShow = is_array($tahunList ?? null) && $tahunList !== [] ? $tahunList : range($currYear - 2, $currYear + 1);
                if (!in_array($tahun, $yearsShow, true)) {
                    $yearsShow[] = $tahun;
                }
                rsort($yearsShow);
                foreach ($yearsShow as $y): ?>
                    <option value="<?= (int) $y ?>" <?= (int) $y === (int) $tahun ? 'selected' : '' ?>><?= (int) $y ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_cuti&tahun=' . $tahun)) ?>" class="btn-role text-xs">
            Laporan Cuti
        </a>
    </div>

    <?php
    $dtId = 'tableRekapCuti';
    $dtSearchPlaceholder = 'Cari nama, NIP, atau jabatan pegawai...';
    $dtFilters = [];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Pegawai / NIP', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jabatan', 'sortable' => true, 'type' => 'text'],
        ['label' => 'N-2', 'sortable' => true, 'type' => 'number', 'class' => 'text-center w-16'],
        ['label' => 'N-1', 'sortable' => true, 'type' => 'number', 'class' => 'text-center w-16'],
        ['label' => 'N', 'sortable' => true, 'type' => 'number', 'class' => 'text-center w-16'],
        ['label' => 'Total Sisa', 'sortable' => true, 'type' => 'number', 'class' => 'text-center w-24'],
        ['label' => 'Terpakai ' . $tahun, 'sortable' => true, 'type' => 'number'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-32'],
    ];
    $dtEmptyText = 'Belum ada data pegawai.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Koreksi Saldo Modal -->
<dialog id="modalSaldo"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cuti_saldo_update')) ?>" method="POST" class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_pegawai" id="saldo_id_pegawai">
        <input type="hidden" name="periode_tahun" value="<?= $tahun ?>">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Koreksi Saldo Cuti</h3>
                <p id="saldo_nama" class="text-xs text-slate-500 dark:text-slate-400">-</p>
            </div>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div>
                <label for="saldo_n2" class="mb-1 block text-xs font-semibold">Sisa N-2</label>
                <input type="number" id="saldo_n2" name="sisa_n2" min="0" max="60" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-center font-mono text-sm font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="saldo_n1" class="mb-1 block text-xs font-semibold">Sisa N-1</label>
                <input type="number" id="saldo_n1" name="sisa_n1" min="0" max="60" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-center font-mono text-sm font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="saldo_n" class="mb-1 block text-xs font-semibold">Sisa N</label>
                <input type="number" id="saldo_n" name="sisa_n" min="0" max="60" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-center font-mono text-sm font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="btn-role">Simpan Saldo</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dlg = document.getElementById('modalSaldo');
    document.querySelectorAll('[data-saldo-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg) return;
            document.getElementById('saldo_id_pegawai').value = btn.dataset.id || '';
            document.getElementById('saldo_nama').textContent = (btn.dataset.nama || '-') + ' — Periode <?= $tahun ?>';
            document.getElementById('saldo_n2').value = btn.dataset.n2 || '0';
            document.getElementById('saldo_n1').value = btn.dataset.n1 || '0';
            document.getElementById('saldo_n').value = btn.dataset.n || '12';
            dlg.showModal();
        });
    });
});
</script>
