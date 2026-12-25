<?php
declare(strict_types=1);

ob_start();
foreach ($pejabatList as $pj):
    $pjId = (int) ($pj['id_pejabat'] ?? 0);
    $pjNama = (string) ($pj['nama_lengkap'] ?? '');
    $pjNip = (string) ($pj['nip'] ?? '');
    $pjJabatan = (string) ($pj['jabatan'] ?? '');
    $pjActive = ((string) ($pj['is_active'] ?? 'yes') === 'yes') ? 'yes' : 'no';
    $searchText = trim($pjNama . ' ' . $pjNip . ' ' . $pjJabatan);
    ?>
    <tr data-filter-status="<?= SecurityHelper::e($pjActive) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($pjNama) ?></td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 tabular-nums dark:text-slate-300"><?= SecurityHelper::e($pjNip !== '' ? $pjNip : '-') ?></td>
        <td class="text-slate-700 dark:text-slate-200"><?= SecurityHelper::e($pjJabatan) ?></td>
        <td class="whitespace-nowrap">
            <?php if ($pjActive === 'yes'): ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-edit-pejabat
                        data-id="<?= $pjId ?>"
                        data-nama="<?= SecurityHelper::e($pjNama) ?>"
                        data-nip="<?= SecurityHelper::e($pjNip) ?>"
                        data-jabatan="<?= SecurityHelper::e($pjJabatan) ?>"
                        data-active="<?= SecurityHelper::e($pjActive) ?>"
                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_delete')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Hapus data pejabat <?= SecurityHelper::e($pjNama) ?>?"
                      data-confirm-title="Hapus Pejabat TTD"
                      data-confirm-ok="Ya, Hapus"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_pejabat" value="<?= $pjId ?>">
                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_pejabat';
$dtSearchPlaceholder = 'Cari nama, NIP, atau jabatan pejabat...';
$dtFilters = [
    ['key' => 'status', 'label' => 'Status', 'options' => ['yes' => 'Aktif', 'no' => 'Nonaktif']],
];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nama Lengkap', 'sortable' => true, 'type' => 'text'],
    ['label' => 'NIP', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jabatan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada data pejabat penandatangan.';
?>
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Kelola daftar pejabat yang digunakan pada Tanda Tangan QR, SPT, SPD/SPPD, dan SPTJM.
        </p>
        <button type="button" id="btn-add-pejabat" class="btn-role shrink-0">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Pejabat
        </button>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Add / Edit Pejabat Modal (<dialog>) -->
<dialog id="modal-pejabat"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-pejabat"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_pejabat" id="pj_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-pejabat-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Pejabat TTD</h3>
            <button type="button" data-close-pejabat aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div>
            <label for="pj_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Lengkap &amp; Gelar <span class="text-red-500">*</span></label>
            <input type="text" id="pj_nama" name="nama_lengkap" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="pj_nip" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">NIP</label>
            <input type="text" id="pj_nip" name="nip"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="pj_jabatan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jabatan <span class="text-red-500">*</span></label>
            <input type="text" id="pj_jabatan" name="jabatan" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="pj_active" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Status</label>
            <select id="pj_active" name="is_active"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <option value="yes">Aktif</option>
                <option value="no">Nonaktif</option>
            </select>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-pejabat
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Pejabat</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const dialog = document.getElementById('modal-pejabat');
    const form = document.getElementById('form-pejabat');
    const titleEl = document.getElementById('modal-pejabat-title');
    const idEl = document.getElementById('pj_id');
    const namaEl = document.getElementById('pj_nama');
    const nipEl = document.getElementById('pj_nip');
    const jabEl = document.getElementById('pj_jabatan');
    const actEl = document.getElementById('pj_active');
    const addBtn = document.getElementById('btn-add-pejabat');
    if (!dialog || !form) return;

    function openCreate() {
        titleEl.textContent = 'Tambah Pejabat TTD';
        form.setAttribute('action', form.getAttribute('data-store-url') || '');
        idEl.value = '';
        namaEl.value = '';
        nipEl.value = '';
        jabEl.value = '';
        actEl.value = 'yes';
        dialog.showModal();
    }

    function openEdit(btn) {
        titleEl.textContent = 'Edit Pejabat TTD';
        form.setAttribute('action', form.getAttribute('data-update-url') || '');
        idEl.value = btn.getAttribute('data-id') || '';
        namaEl.value = btn.getAttribute('data-nama') || '';
        nipEl.value = btn.getAttribute('data-nip') || '';
        jabEl.value = btn.getAttribute('data-jabatan') || '';
        actEl.value = btn.getAttribute('data-active') || 'yes';
        dialog.showModal();
    }

    if (addBtn) addBtn.addEventListener('click', openCreate);
    document.querySelectorAll('[data-edit-pejabat]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openEdit(btn);
        });
    });
    dialog.querySelectorAll('[data-close-pejabat]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            dialog.close();
        });
    });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) dialog.close();
    });
})();
</script>
