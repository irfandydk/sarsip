<?php
declare(strict_types=1);

$liburList = is_array($liburList ?? null) ? $liburList : [];
$totalLibur = count($liburList);
$thisYear = (int) date('Y');
$countThisYear = 0;
foreach ($liburList as $item) {
    if (str_starts_with((string) ($item['tanggal'] ?? ''), (string) $thisYear)) {
        $countThisYear++;
    }
}

ob_start();
foreach ($liburList as $idx => $item):
    $id = (int) ($item['id'] ?? 0);
    $tgl = (string) ($item['tanggal'] ?? '');
    $ket = (string) ($item['keterangan'] ?? '');
    $yr = substr($tgl, 0, 4);
    ?>
    <tr data-filter-tahun="<?= SecurityHelper::e($yr) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="whitespace-nowrap font-mono text-xs font-semibold text-slate-800 dark:text-slate-100"
            data-sort-value="<?= SecurityHelper::e($tgl) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tgl)) ?>
            <span class="ml-1 text-[11px] font-normal text-slate-400">(<?= SecurityHelper::e($tgl) ?>)</span>
        </td>
        <td class="font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($ket) ?></td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        data-libur-edit
                        data-id="<?= $id ?>"
                        data-tanggal="<?= SecurityHelper::e($tgl) ?>"
                        data-keterangan="<?= SecurityHelper::e($ket) ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=hari_libur_delete')) ?>"
                      method="POST"
                      data-confirm-title="Hapus Hari Libur?"
                      data-confirm-text="<?= SecurityHelper::e('Hapus ' . $ket . ' (' . $tgl . ') dari kalender hari libur?') ?>"
                      data-confirm-btn="Ya, Hapus">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$tahunOptions = [];
for ($y = $thisYear - 1; $y <= $thisYear + 2; $y++) {
    $tahunOptions[(string) $y] = (string) $y;
}
foreach ($liburList as $item) {
    $yr = substr((string) ($item['tanggal'] ?? ''), 0, 4);
    if (strlen($yr) === 4 && ctype_digit($yr)) {
        $tahunOptions[$yr] = $yr;
    }
}
krsort($tahunOptions);
?>
<div class="space-y-6">
    <!-- Top Summary & Add Form -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tambah Hari Libur</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Tanggal libur otomatis dikecualikan dari perhitungan hari kerja cuti.
            </p>
            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=hari_libur_store')) ?>" method="POST" class="mt-4 space-y-3">
                <?= CsrfHelper::field() ?>
                <div>
                    <label for="hl_tanggal" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" id="hl_tanggal" name="tanggal" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="hl_keterangan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan <span class="text-rose-500">*</span></label>
                    <input type="text" id="hl_keterangan" name="keterangan" maxlength="100" required
                           placeholder="Mis. Hari Kemerdekaan RI"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <button type="submit" class="btn-role w-full">
                    + Simpan Hari Libur
                </button>
            </form>
        </section>

        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
            <div>
                <span class="badge-role">Kalender Cuti Nasional &amp; Cuti Bersama</span>
                <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Pengaturan Hari Libur</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    Akhir pekan (Sabtu &amp; Minggu) sudah otomatis diabaikan. Tambahkan tanggal merah resmi atau cuti bersama di sini agar kalkulasi durasi cuti akurat.
                </p>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Tercatat</div>
                    <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= $totalLibur ?></div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Tahun <?= $thisYear ?></div>
                    <div class="mt-1 font-mono text-2xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= $countThisYear ?></div>
                </div>
                <div class="col-span-2 rounded-xl border border-slate-100 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60 sm:col-span-1">
                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Pintasan</div>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_cuti')) ?>"
                       class="mt-1.5 inline-flex text-sm font-semibold text-teal-700 hover:underline dark:text-teal-400">
                        Input Cuti &rarr;
                    </a>
                </div>
            </div>
        </section>
    </div>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableHariLibur';
    $dtSearchPlaceholder = 'Cari tanggal atau keterangan hari libur...';
    $dtFilters = [
        ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOptions],
    ];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-14'],
        ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Keterangan', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-40'],
    ];
    $dtEmptyText = 'Belum ada tanggal hari libur yang tersimpan.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Edit Dialog -->
<dialog id="modalEditLibur"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=hari_libur_update')) ?>" method="POST" class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id" id="edit_hl_id">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Hari Libur</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">✕</button>
        </div>
        <div class="space-y-3">
            <div>
                <label for="edit_hl_tanggal" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal</label>
                <input type="date" id="edit_hl_tanggal" name="tanggal" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="edit_hl_keterangan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan</label>
                <input type="text" id="edit_hl_keterangan" name="keterangan" maxlength="100" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dlg = document.getElementById('modalEditLibur');
    document.querySelectorAll('[data-libur-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg) return;
            document.getElementById('edit_hl_id').value = btn.dataset.id || '';
            document.getElementById('edit_hl_tanggal').value = btn.dataset.tanggal || '';
            document.getElementById('edit_hl_keterangan').value = btn.dataset.keterangan || '';
            dlg.showModal();
        });
    });
    document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const parentDlg = btn.closest('dialog');
            if (parentDlg) parentDlg.close();
        });
    });
    document.querySelectorAll('form[data-confirm-title]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            window.confirmAction({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                text: form.dataset.confirmText || 'Apakah Anda yakin?',
                confirmText: form.dataset.confirmBtn || 'Ya, Lanjutkan',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    });
});
</script>
