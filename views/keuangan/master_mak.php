<?php
declare(strict_types=1);

$makList = is_array($makList ?? null) ? $makList : [];
$serapanMap = is_array($serapanMap ?? null) ? $serapanMap : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$tahun = (int) ($tahun ?? SppdModel::currentYearWita());
$totalPaguTahun = (float) ($totalPaguTahun ?? 0);
$totalSerapanTahun = (float) ($totalSerapanTahun ?? 0);
$overPaguCount = (int) ($overPaguCount ?? 0);
$sisaPaguTahun = $totalPaguTahun > 0 ? ($totalPaguTahun - $totalSerapanTahun) : null;
$persenTahun = $totalPaguTahun > 0 ? round(($totalSerapanTahun / $totalPaguTahun) * 100, 1) : 0.0;

$totalAktif = 0;
foreach ($makList as $m) {
    if ((int) ($m['is_active'] ?? 0) === 1) {
        $totalAktif++;
    }
}

$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');

ob_start();
foreach ($makList as $idx => $row):
    $id = (int) ($row['id_mak'] ?? 0);
    $kodeAkun = (string) ($row['kode_akun'] ?? '');
    $kodeMak = (string) ($row['kode_mak'] ?? '');
    $uraian = (string) ($row['uraian'] ?? '');
    $thnRow = (int) ($row['tahun_anggaran'] ?? $tahun);
    $pagu = (float) ($row['pagu_anggaran'] ?? 0);
    $isActive = (int) ($row['is_active'] ?? 0) === 1;

    $sRow = $serapanMap[$id] ?? null;
    $serapan = $sRow !== null ? (float) ($sRow['total_serapan'] ?? 0) : 0.0;
    $jumlahSppd = $sRow !== null ? (int) ($sRow['jumlah_sppd'] ?? 0) : 0;
    $overPagu = ($pagu > 0.0 && $serapan > $pagu && $thnRow === $tahun);
    $persen = ($pagu > 0.0 && $thnRow === $tahun) ? min(100.0, round(($serapan / $pagu) * 100, 1)) : 0.0;
    $sisaRow = ($pagu > 0.0 && $thnRow === $tahun) ? ($pagu - $serapan) : null;
    ?>
    <tr data-filter-tahun="<?= $thnRow ?>"
        data-filter-status="<?= $isActive ? 'aktif' : 'nonaktif' ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="whitespace-nowrap" data-sort-value="<?= SecurityHelper::e($kodeAkun) ?>">
            <div class="font-mono text-xs font-semibold text-slate-900 tabular-nums dark:text-slate-100"><?= SecurityHelper::e($kodeAkun) ?></div>
            <div class="mt-0.5 flex items-center gap-1.5">
                <span class="rounded bg-amber-50 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                    MAK <?= SecurityHelper::e($kodeMak) ?>
                </span>
                <?php if ($overPagu): ?>
                    <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                        Melebihi Pagu
                    </span>
                <?php endif; ?>
            </div>
        </td>
        <td class="min-w-[220px] text-sm text-slate-700 dark:text-slate-200"><?= SecurityHelper::e($uraian) ?></td>
        <td class="whitespace-nowrap font-mono text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200" data-sort-value="<?= $thnRow ?>"><?= $thnRow ?></td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-semibold tabular-nums text-slate-800 dark:text-slate-100" data-sort-value="<?= number_format($pagu, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($pagu)) ?>
        </td>
        <td class="whitespace-nowrap text-right" data-sort-value="<?= number_format($serapan, 2, '.', '') ?>">
            <?php if ($thnRow === $tahun): ?>
                <div class="font-mono text-xs font-semibold tabular-nums <?= $overPagu ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' ?>">
                    <?= SecurityHelper::e($formatRupiah($serapan)) ?>
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                    <?= $jumlahSppd ?> SPPD
                    <?php if ($sisaRow !== null): ?>
                        &middot; Sisa <?= SecurityHelper::e($formatRupiah($sisaRow)) ?>
                    <?php endif; ?>
                </div>
                <?php if ($pagu > 0.0): ?>
                    <div class="mt-1 h-1.5 w-full min-w-[100px] overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div class="h-full rounded-full <?= $overPagu ? 'bg-rose-500' : ($persen >= 80 ? 'bg-amber-500' : 'bg-emerald-500') ?>"
                             style="width: <?= SecurityHelper::e((string) $persen) ?>%"></div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <span class="text-xs text-slate-400">&mdash;</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <?php if ($isActive): ?>
                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        data-mak-edit
                        data-id="<?= $id ?>"
                        data-kode-akun="<?= SecurityHelper::e($kodeAkun) ?>"
                        data-kode-mak="<?= SecurityHelper::e($kodeMak) ?>"
                        data-uraian="<?= SecurityHelper::e($uraian) ?>"
                        data-tahun="<?= $thnRow ?>"
                        data-pagu="<?= SecurityHelper::e(number_format($pagu, 0, '', '')) ?>"
                        data-active="<?= $isActive ? '1' : '0' ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_delete')) ?>"
                      method="POST"
                      data-confirm-title="Hapus Akun / MAK?"
                      data-confirm-text="<?= SecurityHelper::e('Hapus kode akun ' . $kodeAkun . ' (' . $thnRow . ')? Akun yang sudah dipakai SPPD tidak dapat dihapus.') ?>"
                      data-confirm-btn="Ya, Hapus">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_mak" value="<?= $id ?>">
                    <input type="hidden" name="tahun_redirect" value="<?= $tahun ?>">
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

$tahunFilterOpts = [];
foreach ($tahunList as $y) {
    $tahunFilterOpts[(string) $y] = (string) $y;
}
?>
<div class="space-y-6">
    <!-- Top Header & Actions -->
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 md:flex-row md:items-center md:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge-role">DIPA &amp; Klasifikasi Anggaran</span>
                <span class="text-xs text-slate-500 dark:text-slate-400">Serapan dihitung hanya dari SPPD berstatus <strong>aktif</strong> &amp; <strong>selesai</strong></span>
            </div>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Master Akun / MAK (TA <?= $tahun ?>)</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex items-center gap-2">
                <input type="hidden" name="page" value="master_mak">
                <label for="mak_filter_tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun:</label>
                <select id="mak_filter_tahun"
                        name="tahun"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <?php foreach ($tahunList as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= (int) $yr === $tahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <button type="button" data-mak-create class="btn-role">
                + Tambah Akun / MAK
            </button>
        </div>
    </section>

    <?php if ($overPaguCount > 0): ?>
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <div class="font-semibold">Peringatan Pagu Anggaran</div>
                <p class="mt-0.5 text-xs">
                    Terdapat <strong class="font-mono tabular-nums"><?= $overPaguCount ?></strong> akun/MAK pada TA <?= $tahun ?> yang realisasi serapannya melebihi pagu anggaran. Operasi SAR tetap dapat diproses; silakan koordinasikan revisi DIPA bila diperlukan.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- KPI Strip -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Akun / MAK</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= count($makList) ?></span>
                <span class="text-xs text-emerald-700 dark:text-emerald-400"><?= $totalAktif ?> aktif</span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pagu TA <?= $tahun ?></div>
            <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                <?= SecurityHelper::e($formatRupiah($totalPaguTahun)) ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Serapan TA <?= $tahun ?></div>
            <div class="mt-1 font-mono text-xl font-bold tabular-nums <?= ($sisaPaguTahun !== null && $sisaPaguTahun < 0) ? 'text-rose-600 dark:text-rose-400' : 'text-amber-700 dark:text-amber-400' ?>">
                <?= SecurityHelper::e($formatRupiah($totalSerapanTahun)) ?>
            </div>
            <?php if ($totalPaguTahun > 0): ?>
                <div class="mt-1 text-[11px] font-mono text-slate-500 tabular-nums dark:text-slate-400"><?= SecurityHelper::e((string) $persenTahun) ?>% dari pagu</div>
            <?php endif; ?>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Sisa Pagu TA <?= $tahun ?></div>
            <div class="mt-1 font-mono text-xl font-bold tabular-nums <?= ($sisaPaguTahun !== null && $sisaPaguTahun < 0) ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?>">
                <?= $sisaPaguTahun !== null ? SecurityHelper::e($formatRupiah($sisaPaguTahun)) : 'Belum diset' ?>
            </div>
        </div>
    </section>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableMasterMak';
    $dtSearchPlaceholder = 'Cari kode akun, MAK, atau uraian...';
    $dtFilters = [
        ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunFilterOpts],
        ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
    ];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Kode Akun / MAK', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Uraian', 'sortable' => true, 'type' => 'text'],
        ['label' => 'TA', 'sortable' => true, 'type' => 'number', 'class' => 'w-20'],
        ['label' => 'Pagu Anggaran', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Realisasi TA ' . $tahun, 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text', 'class' => 'w-24'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-36'],
    ];
    $dtEmptyText = 'Belum ada data Master Akun / MAK.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Create / Edit Dialog -->
<dialog id="modalMakForm"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form id="formMakModal"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_update')) ?>"
          class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_mak" id="mak_id" value="">

        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 id="mak_modal_title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Akun / MAK</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Digunakan pada SPD, Uang Saku, dan item 4 SPTJM.</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="mak_kode_akun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Akun (DIPA) <span class="text-rose-500">*</span></label>
                    <input type="text" id="mak_kode_akun" name="kode_akun" maxlength="100" required
                           placeholder="3948.QHC.001.411.524111"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="mak_kode_mak" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode MAK <span class="text-rose-500">*</span></label>
                    <input type="text" id="mak_kode_mak" name="kode_mak" maxlength="20" required
                           placeholder="524111"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div>
                <label for="mak_uraian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Uraian <span class="text-rose-500">*</span></label>
                <input type="text" id="mak_uraian" name="uraian" maxlength="255" required
                       placeholder="Belanja Perjalanan Dinas Biasa / Operasi SAR"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="mak_tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Anggaran <span class="text-rose-500">*</span></label>
                    <input type="number" id="mak_tahun" name="tahun_anggaran" min="2000" max="2155" required value="<?= $tahun ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="mak_pagu" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pagu Anggaran (Rp)</label>
                    <input type="text" id="mak_pagu" name="pagu_anggaran" inputmode="numeric" value="0"
                           placeholder="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <p class="mt-1 text-[11px] text-slate-400">Isi 0 jika pagu belum ditetapkan.</p>
                </div>
            </div>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" id="mak_is_active" name="is_active" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Aktif (muncul sebagai pilihan pada formulir E-SPPD)
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role" id="mak_submit_btn">Simpan Akun / MAK</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dlg = document.getElementById('modalMakForm');
    const form = document.getElementById('formMakModal');
    const titleEl = document.getElementById('mak_modal_title');
    const submitBtn = document.getElementById('mak_submit_btn');
    const idInput = document.getElementById('mak_id');
    const kodeAkunInput = document.getElementById('mak_kode_akun');
    const kodeMakInput = document.getElementById('mak_kode_mak');
    const uraianInput = document.getElementById('mak_uraian');
    const tahunInput = document.getElementById('mak_tahun');
    const paguInput = document.getElementById('mak_pagu');
    const activeInput = document.getElementById('mak_is_active');

    if (kodeAkunInput && kodeMakInput) {
        kodeAkunInput.addEventListener('blur', function () {
            if (kodeMakInput.value.trim() !== '') return;
            const parts = kodeAkunInput.value.trim().split('.');
            const last = parts[parts.length - 1] || '';
            if (/^\d{4,10}$/.test(last)) {
                kodeMakInput.value = last;
            }
        });
    }

    document.querySelectorAll('[data-mak-create]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            form.action = form.dataset.storeUrl || form.action;
            titleEl.textContent = 'Tambah Akun / MAK';
            submitBtn.textContent = 'Simpan Akun / MAK';
            idInput.value = '';
            kodeAkunInput.value = '';
            kodeMakInput.value = '';
            uraianInput.value = '';
            tahunInput.value = '<?= $tahun ?>';
            paguInput.value = '0';
            activeInput.checked = true;
            dlg.showModal();
        });
    });

    document.querySelectorAll('[data-mak-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            form.action = form.dataset.updateUrl || form.action;
            titleEl.textContent = 'Edit Akun / MAK';
            submitBtn.textContent = 'Simpan Perubahan';
            idInput.value = btn.dataset.id || '';
            kodeAkunInput.value = btn.dataset.kodeAkun || '';
            kodeMakInput.value = btn.dataset.kodeMak || '';
            uraianInput.value = btn.dataset.uraian || '';
            tahunInput.value = btn.dataset.tahun || '<?= $tahun ?>';
            paguInput.value = btn.dataset.pagu || '0';
            activeInput.checked = btn.dataset.active === '1';
            dlg.showModal();
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const parentDlg = btn.closest('dialog');
            if (parentDlg) parentDlg.close();
        });
    });

    document.querySelectorAll('form[data-confirm-title]').forEach(function (confirmForm) {
        confirmForm.addEventListener('submit', function (e) {
            if (confirmForm.dataset.confirmed === '1') return;
            e.preventDefault();
            window.confirmAction({
                title: confirmForm.dataset.confirmTitle || 'Konfirmasi',
                text: confirmForm.dataset.confirmText || 'Apakah Anda yakin?',
                confirmText: confirmForm.dataset.confirmBtn || 'Ya, Hapus',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    confirmForm.dataset.confirmed = '1';
                    confirmForm.submit();
                }
            });
        });
    });
});
</script>
