<?php
declare(strict_types=1);

$roleBadgeClasses = [
    'administrator' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    'admin' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
    'kepegawaian' => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-500/15 dark:text-teal-300 dark:border-teal-500/30',
    'keuangan' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
    'pengadaan' => 'bg-green-50 text-green-700 border-green-200 dark:bg-green-500/15 dark:text-green-300 dark:border-green-500/30',
];

$roleFilterOptions = [];
foreach (ROLES as $r) {
    $roleFilterOptions[$r] = ROLE_LABELS[$r] ?? ucfirst($r);
}

$permLevelColors = [
    'readonly' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'edit' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
    'full' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
];

ob_start();
foreach ($users as $u):
    $uid = (int) ($u['id_user'] ?? 0);
    $uName = (string) ($u['nama_lengkap'] ?? '');
    $uUsername = (string) ($u['username'] ?? '');
    $uRole = (string) ($u['role'] ?? 'admin');
    $uRoleLabel = ROLE_LABELS[$uRole] ?? ucfirst($uRole);
    $badgeClass = $roleBadgeClasses[$uRole] ?? 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300';
    $isSelf = ($uid === (int) $currentUserId);
    $permSummary = class_exists('PermissionService') ? PermissionService::summarize($u) : [];
    $isCustomPerm = class_exists('PermissionService') && PermissionService::hasCustomPermissions($u);
    $searchText = trim($uUsername . ' ' . $uName . ' ' . ($u['nip'] ?? '') . ' ' . ($u['jabatan'] ?? '') . ' ' . $uRoleLabel);
    ?>
    <tr data-filter-role="<?= SecurityHelper::e($uRole) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="flex items-center gap-2">
                <span class="font-mono text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($uUsername) ?></span>
                <?php if ($isSelf): ?>
                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Anda</span>
                <?php endif; ?>
            </div>
        </td>
        <td>
            <div class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($uName !== '' ? $uName : '-') ?></div>
            <?php if (!empty($u['jabatan'])): ?>
                <div class="text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) $u['jabatan']) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 tabular-nums dark:text-slate-300">
            <?= SecurityHelper::e((string) ($u['nip'] ?: '-')) ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= $badgeClass ?>">
                <?= SecurityHelper::e($uRoleLabel) ?>
            </span>
            <?php if ($isCustomPerm): ?>
                <div class="mt-0.5 text-[10px] font-semibold text-indigo-600 dark:text-indigo-400">Kustom RBAC</div>
            <?php endif; ?>
        </td>
        <td>
            <div class="flex flex-wrap gap-1">
                <?php if ($permSummary === []): ?>
                    <span class="text-[11px] text-slate-400">Tidak ada akses</span>
                <?php else: ?>
                    <?php foreach ($permSummary as $ps): ?>
                        <?php $pCls = $permLevelColors[$ps['level']] ?? 'bg-slate-100 text-slate-700 border-slate-200'; ?>
                        <span class="inline-flex rounded border px-1.5 py-0.5 text-[10px] font-semibold <?= $pCls ?>"
                              title="<?= SecurityHelper::e($ps['label'] . ': ' . $ps['level_label']) ?>">
                            <?= SecurityHelper::e($ps['label']) ?>: <?= SecurityHelper::e($ps['level'] === 'full' ? 'Full' : ($ps['level'] === 'edit' ? 'Edit' : 'RO')) ?>
                        </span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=edit_user&id=' . $uid)) ?>"
                   class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Edit
                </a>
                <button type="button"
                        data-open-reset
                        data-user-id="<?= $uid ?>"
                        data-user-label="<?= SecurityHelper::e($uName !== '' ? $uName . ' (@' . $uUsername . ')' : '@' . $uUsername) ?>"
                        class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                    Reset Sandi
                </button>
                <?php if ($isSelf): ?>
                    <span class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-400 dark:border-slate-800 dark:text-slate-600"
                          title="Akun aktif Anda tidak dapat dihapus">
                        Hapus
                    </span>
                <?php else: ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=user_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus akun <?= SecurityHelper::e($uUsername) ?> secara permanen?"
                          data-confirm-title="Hapus Pengguna"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_user" value="<?= $uid ?>">
                        <button type="submit"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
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

$dtId = 'dt_users';
$dtSearchPlaceholder = 'Cari username, nama, NIP, atau jabatan...';
$dtFilters = [
    ['key' => 'role', 'label' => 'Peran', 'options' => $roleFilterOptions],
];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Username', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nama & Jabatan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'NIP', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Peran (Preset)', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Hak Akses Modul', 'sortable' => false, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada pengguna yang sesuai dengan filter.';
?>
<div class="space-y-4">
    <div class="flex items-center justify-end">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=tambah_user')) ?>" class="btn-role shrink-0 text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah User
        </a>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Reset Password Modal (<dialog>) — Custom validated password only, never hardcoded -->
<dialog id="modal-reset-password"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=user_reset_password')) ?>" method="POST" class="p-6 space-y-4">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_user" id="reset_user_id" value="">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Reset Kata Sandi Pengguna</h3>
                <p id="reset_user_label" class="mt-1 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" data-close-reset aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            Min. 8 karakter, maks. 72 byte (<span class="font-mono">bcrypt</span>).
        </div>

        <div>
            <label for="reset_new_password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Baru <span class="text-red-500">*</span></label>
            <input type="password" id="reset_new_password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="reset_confirm_password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span></label>
            <input type="password" id="reset_confirm_password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-reset
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Sandi Baru</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const dialog = document.getElementById('modal-reset-password');
    const idInput = document.getElementById('reset_user_id');
    const labelEl = document.getElementById('reset_user_label');
    const passInput = document.getElementById('reset_new_password');
    const cfmInput = document.getElementById('reset_confirm_password');
    if (!dialog || !idInput || !labelEl) return;

    document.querySelectorAll('[data-open-reset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            idInput.value = btn.getAttribute('data-user-id') || '';
            labelEl.textContent = btn.getAttribute('data-user-label') || '';
            if (passInput) passInput.value = '';
            if (cfmInput) cfmInput.value = '';
            dialog.showModal();
        });
    });

    dialog.querySelectorAll('[data-close-reset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            dialog.close();
        });
    });

    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) {
            dialog.close();
        }
    });
})();
</script>
