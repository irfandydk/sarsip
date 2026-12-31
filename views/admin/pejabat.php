<?php
declare(strict_types=1);

$canManage = !empty($canManage);
$pegawaiList = is_array($pegawaiList ?? null) ? $pegawaiList : [];
$jabatanKeuanganOptions = is_array($jabatanKeuanganOptions ?? null) ? $jabatanKeuanganOptions : PejabatModel::JABATAN_KEUANGAN_OPTIONS;

ob_start();
foreach ($pejabatList as $pj):
    $pjId = (int) ($pj['id_pejabat'] ?? 0);
    $pjIdPegawai = (int) ($pj['id_pegawai'] ?? 0);
    $pjIsLinked = ((int) ($pj['is_linked_pegawai'] ?? 0)) === 1;
    $pjNama = (string) ($pj['nama_lengkap'] ?? '');
    $pjNip = (string) ($pj['nip'] ?? '');
    $pjPangkat = (string) ($pj['pangkat_golongan'] ?? '');
    $pjJabatan = (string) ($pj['jabatan'] ?? '');
    $pjJabKeu = trim((string) ($pj['jabatan_pengelola_keuangan'] ?? ''));
    $pjActive = ((string) ($pj['is_active'] ?? 'yes') === 'yes') ? 'yes' : 'no';
    $keuFilterVal = $pjJabKeu !== '' ? 'has' : 'none';
    $searchText = trim($pjNama . ' ' . $pjNip . ' ' . $pjPangkat . ' ' . $pjJabatan . ' ' . $pjJabKeu);
    ?>
    <tr data-filter-status="<?= SecurityHelper::e($pjActive) ?>"
        data-filter-keuangan="<?= SecurityHelper::e($keuFilterVal) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td>
            <div class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($pjNama) ?></div>
            <?php if ($pjIsLinked): ?>
                <span class="mt-0.5 inline-flex items-center gap-1 rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 border border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30">
                    Tersinkron Pegawai
                </span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 tabular-nums dark:text-slate-300"><?= SecurityHelper::e($pjNip !== '' ? $pjNip : '-') ?></td>
        <td class="text-xs text-slate-700 dark:text-slate-300"><?= SecurityHelper::e($pjPangkat !== '' ? $pjPangkat : '-') ?></td>
        <td class="text-xs text-slate-700 dark:text-slate-200"><?= SecurityHelper::e($pjJabatan) ?></td>
        <td class="text-xs">
            <?php if ($pjJabKeu !== ''): ?>
                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    <?= SecurityHelper::e($pjJabKeu) ?>
                </span>
            <?php else: ?>
                <span class="text-slate-400 dark:text-slate-500">-</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <?php if ($pjActive === 'yes'): ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <?php if ($canManage): ?>
                <div class="inline-flex items-center justify-end gap-1.5">
                    <button type="button"
                            data-edit-pejabat
                            data-id="<?= $pjId ?>"
                            data-id-pegawai="<?= $pjIdPegawai > 0 ? $pjIdPegawai : '' ?>"
                            data-nama="<?= SecurityHelper::e($pjNama) ?>"
                            data-nip="<?= SecurityHelper::e($pjNip) ?>"
                            data-pangkat="<?= SecurityHelper::e($pjPangkat) ?>"
                            data-jabatan="<?= SecurityHelper::e($pjJabatan) ?>"
                            data-jab-keu="<?= SecurityHelper::e($pjJabKeu) ?>"
                            data-active="<?= SecurityHelper::e($pjActive) ?>"
                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        Edit
                    </button>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus data Pejabat Satker <?= SecurityHelper::e($pjNama) ?>?"
                          data-confirm-title="Hapus Pejabat Satker"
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
            <?php else: ?>
                <span class="text-xs text-slate-600 dark:text-slate-400">Lihat Saja</span>
            <?php endif; ?>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_pejabat';
$dtSearchPlaceholder = 'Cari nama, NIP, pangkat, jabatan, atau peran pengelola...';
$dtFilters = [
    ['key' => 'status', 'label' => 'Status', 'options' => ['yes' => 'Aktif', 'no' => 'Nonaktif']],
    ['key' => 'keuangan', 'label' => 'Pengelola Keuangan / Pengadaan', 'options' => ['has' => 'Pengelola Keuangan / Pengadaan', 'none' => 'Non-Pengelola']],
];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nama', 'sortable' => true, 'type' => 'text'],
    ['label' => 'NIP', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Pangkat / Golongan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jabatan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jabatan Pengelola Keuangan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada data Pejabat Satker.';
?>
<div class="space-y-4">
    <?php if ($canManage): ?>
        <div class="flex items-center justify-end">
            <button type="button" id="btn-add-pejabat" class="btn-role shrink-0 text-xs">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Pejabat
            </button>
        </div>
    <?php else: ?>
        <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50/80 p-3.5 text-xs text-green-800 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <strong>Mode Lihat Saja (<?= SecurityHelper::e(ROLE_LABELS[AuthHelper::role()] ?? 'Lihat Saja') ?>):</strong> Perubahan data Pejabat Satker hanya dapat dilakukan oleh Administrator atau Admin Arsip.
            </div>
        </div>
    <?php endif; ?>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<?php if ($canManage): ?>
<!-- Add / Edit Pejabat Modal (<dialog>) -->
<dialog id="modal-pejabat"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-pejabat"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pejabat_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_pejabat" id="pj_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-pejabat-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Pejabat Satker</h3>
            <button type="button" data-close-pejabat aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div>
            <label for="pj_id_pegawai" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih dari Daftar Pegawai</label>
            <select id="pj_id_pegawai" name="id_pegawai"
                    data-modal-picker="1"
                    data-picker-title="Pilih Pegawai sebagai Pejabat"
                    data-picker-placeholder="Cari nama, NIP, pangkat, atau jabatan pegawai..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <option value="">-- Input Manual (Tanpa Tautan Pegawai) --</option>
                <?php foreach ($pegawaiList as $pg): ?>
                    <?php
                    $pgId = (int) ($pg['id_pegawai'] ?? 0);
                    $pgNama = (string) ($pg['nama_lengkap'] ?? '');
                    $pgNip = (string) ($pg['nip'] ?? '');
                    $pgPangkat = (string) ($pg['pangkat_golongan'] ?? '');
                    $pgJabatan = (string) ($pg['jabatan'] ?? '');
                    $subParts = array_filter([$pgNip, $pgPangkat, $pgJabatan], static fn (string $s): bool => trim($s) !== '');
                    $pgSublabel = implode(' · ', $subParts);
                    $pgSearch = trim($pgNama . ' ' . $pgNip . ' ' . $pgPangkat . ' ' . $pgJabatan);
                    ?>
                    <option value="<?= $pgId ?>"
                            data-nama="<?= SecurityHelper::e($pgNama) ?>"
                            data-nip="<?= SecurityHelper::e($pgNip) ?>"
                            data-pangkat="<?= SecurityHelper::e($pgPangkat) ?>"
                            data-jabatan="<?= SecurityHelper::e($pgJabatan) ?>"
                            data-sublabel="<?= SecurityHelper::e($pgSublabel) ?>"
                            data-search="<?= SecurityHelper::e($pgSearch) ?>">
                        <?= SecurityHelper::e($pgNama) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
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
                <label for="pj_pangkat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pangkat / Golongan</label>
                <input type="text" id="pj_pangkat" name="pangkat_golongan"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="sm:col-span-2">
                <label for="pj_jabatan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jabatan (Naskah Dinas / Asli) <span class="text-red-500">*</span></label>
                <input type="text" id="pj_jabatan" name="jabatan" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2 dark:border-slate-800">
            <div class="sm:col-span-2">
                <label for="pj_jab_keu" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Jabatan Pengelola Keuangan / Pengadaan (Opsional &mdash; Keuangan &amp; Pengadaan)
                </label>
                <select id="pj_jab_keu" name="jabatan_pengelola_keuangan"
                        data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Tidak Ada (Non-Pengelola)</option>
                    <?php foreach ($jabatanKeuanganOptions as $opt): ?>
                        <option value="<?= SecurityHelper::e($opt) ?>"><?= SecurityHelper::e($opt) ?></option>
                    <?php endforeach; ?>
                    <option value="__custom__">Lainnya (Ketik Manual)...</option>
                </select>
                <div id="pj_jab_keu_custom_wrap" class="mt-2 hidden">
                    <label for="pj_jab_keu_custom" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                        Nama Jabatan Pengelola Keuangan Manual <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="pj_jab_keu_custom" name="jabatan_pengelola_keuangan_custom" maxlength="150"
                           placeholder="Contoh: Plt. Pejabat Pembuat Komitmen"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div>
                <label for="pj_active" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Status</label>
                <select id="pj_active" name="is_active"
                        data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="yes">Aktif</option>
                    <option value="no">Nonaktif</option>
                </select>
            </div>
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
    const pegSelect = document.getElementById('pj_id_pegawai');
    const namaEl = document.getElementById('pj_nama');
    const nipEl = document.getElementById('pj_nip');
    const pangkatEl = document.getElementById('pj_pangkat');
    const jabEl = document.getElementById('pj_jabatan');
    const jabKeuSelect = document.getElementById('pj_jab_keu');
    const jabKeuCustomWrap = document.getElementById('pj_jab_keu_custom_wrap');
    const jabKeuCustomInput = document.getElementById('pj_jab_keu_custom');
    const actEl = document.getElementById('pj_active');
    const addBtn = document.getElementById('btn-add-pejabat');
    if (!dialog || !form) return;

    function setReadonlyStyle(input, isReadonly) {
        input.readOnly = isReadonly;
        input.classList.toggle('bg-slate-100', isReadonly);
        input.classList.toggle('text-slate-500', isReadonly);
        input.classList.toggle('dark:bg-slate-800/60', isReadonly);
        input.classList.toggle('dark:text-slate-400', isReadonly);
        input.classList.toggle('bg-white', !isReadonly);
        input.classList.toggle('text-slate-900', !isReadonly);
        input.classList.toggle('dark:bg-slate-800', !isReadonly);
        input.classList.toggle('dark:text-slate-100', !isReadonly);
    }

    function syncFromSelectedPegawai(fillValues) {
        const opt = pegSelect.options[pegSelect.selectedIndex];
        const linked = Boolean(opt && opt.value !== '');
        if (linked && fillValues) {
            namaEl.value = opt.getAttribute('data-nama') || '';
            nipEl.value = opt.getAttribute('data-nip') || '';
            pangkatEl.value = opt.getAttribute('data-pangkat') || '';
            jabEl.value = opt.getAttribute('data-jabatan') || '';
        }
        const pgJabatanEmpty = linked && (opt.getAttribute('data-jabatan') || '').trim() === '';
        setReadonlyStyle(namaEl, linked);
        setReadonlyStyle(nipEl, linked);
        setReadonlyStyle(pangkatEl, linked);
        setReadonlyStyle(jabEl, linked && !pgJabatanEmpty);
    }

    function syncCustomJabKeu() {
        const isCustom = jabKeuSelect.value === '__custom__';
        jabKeuCustomWrap.classList.toggle('hidden', !isCustom);
        jabKeuCustomInput.required = isCustom;
        if (!isCustom) {
            jabKeuCustomInput.value = '';
        }
    }

    function applyJabKeuValue(rawVal) {
        const val = (rawVal || '').trim();
        if (val === '') {
            jabKeuSelect.value = '';
            syncCustomJabKeu();
            return;
        }
        let foundPreset = false;
        for (let i = 0; i < jabKeuSelect.options.length; i++) {
            const optVal = jabKeuSelect.options[i].value;
            if (optVal === val && optVal !== '__custom__') {
                foundPreset = true;
                break;
            }
        }
        if (foundPreset) {
            jabKeuSelect.value = val;
            syncCustomJabKeu();
        } else {
            jabKeuSelect.value = '__custom__';
            syncCustomJabKeu();
            jabKeuCustomInput.value = val;
        }
    }

    function refreshPegPicker() {
        if (window.ModalPicker && typeof window.ModalPicker.refresh === 'function') {
            window.ModalPicker.refresh(pegSelect);
        }
    }

    function openCreate() {
        titleEl.textContent = 'Tambah Pejabat Satker';
        form.setAttribute('action', form.getAttribute('data-store-url') || '');
        idEl.value = '';
        pegSelect.value = '';
        refreshPegPicker();
        namaEl.value = '';
        nipEl.value = '';
        pangkatEl.value = '';
        jabEl.value = '';
        syncFromSelectedPegawai(false);
        applyJabKeuValue('');
        actEl.value = 'yes';
        dialog.showModal();
    }

    function openEdit(btn) {
        titleEl.textContent = 'Edit Pejabat Satker';
        form.setAttribute('action', form.getAttribute('data-update-url') || '');
        idEl.value = btn.getAttribute('data-id') || '';
        pegSelect.value = btn.getAttribute('data-id-pegawai') || '';
        refreshPegPicker();
        namaEl.value = btn.getAttribute('data-nama') || '';
        nipEl.value = btn.getAttribute('data-nip') || '';
        pangkatEl.value = btn.getAttribute('data-pangkat') || '';
        jabEl.value = btn.getAttribute('data-jabatan') || '';
        syncFromSelectedPegawai(false);
        applyJabKeuValue(btn.getAttribute('data-jab-keu') || '');
        actEl.value = btn.getAttribute('data-active') || 'yes';
        dialog.showModal();
    }

    pegSelect.addEventListener('change', function () {
        syncFromSelectedPegawai(true);
    });
    jabKeuSelect.addEventListener('change', syncCustomJabKeu);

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
<?php endif; ?>
