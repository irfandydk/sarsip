<?php
declare(strict_types=1);

$isEdit = ($mode === 'edit');
$formAction = $isEdit ? '?action=user_update' : '?action=user_store';
$editId = (int) ($editUser['id_user'] ?? 0);
$selectedRole = (string) ($editUser['role'] ?? 'admin');
$isSelfEdit = $isEdit && ($editId === (int) ($currentUserId ?? 0));
?>
<div class="mx-auto max-w-3xl space-y-5">
    <div class="flex items-center justify-between">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_user')) ?>"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
            &larr; Kembali ke Daftar Pengguna
        </a>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">
            <?= $isEdit ? 'Edit Data Pengguna' : 'Formulir Tambah Pengguna Baru' ?>
        </h2>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            <?= $isEdit
                ? 'Username bersifat tetap. Untuk mengganti kata sandi gunakan tombol Reset Sandi pada tabel daftar pengguna.'
                : 'Kata sandi awal minimal 8 karakter (maks. 72 byte) dan otomatis dienkripsi dengan bcrypt.' ?>
        </p>

        <form action="<?= SecurityHelper::e(AppUrlHelper::url($formAction)) ?>" method="POST" class="mt-6 space-y-4">
            <?= CsrfHelper::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id_user" value="<?= $editId ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="u_username" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Username <?= $isEdit ? '' : '<span class="text-red-500">*</span>' ?>
                    </label>
                    <input type="text" id="u_username" name="username"
                           value="<?= SecurityHelper::e((string) ($editUser['username'] ?? '')) ?>"
                           <?= $isEdit ? 'readonly' : 'required minlength="3" maxlength="50" pattern="[a-zA-Z0-9._-]+"' ?>
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm <?= $isEdit ? 'bg-slate-100 text-slate-500 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400' : 'bg-white text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100' ?>">
                </div>

                <div>
                    <label for="u_role" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Peran (Role) <span class="text-red-500">*</span>
                    </label>
                    <select id="u_role" name="role" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (ROLES as $roleOpt): ?>
                            <?php if ($isSelfEdit && $roleOpt !== 'administrator') continue; ?>
                            <option value="<?= SecurityHelper::e($roleOpt) ?>" <?= $selectedRole === $roleOpt ? 'selected' : '' ?>>
                                <?= SecurityHelper::e(ROLE_LABELS[$roleOpt] ?? ucfirst($roleOpt)) ?> (<?= SecurityHelper::e($roleOpt) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!$isEdit): ?>
                    <div class="sm:col-span-2">
                        <label for="u_password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Kata Sandi Awal <span class="text-red-500">*</span>
                        </label>
                        <input type="password" id="u_password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                <?php endif; ?>

                <div class="sm:col-span-2">
                    <label for="u_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="u_nama" name="nama_lengkap" required
                           value="<?= SecurityHelper::e((string) ($editUser['nama_lengkap'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="u_nip" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">NIP</label>
                    <input type="text" id="u_nip" name="nip"
                           value="<?= SecurityHelper::e((string) ($editUser['nip'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="u_no_hp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. HP</label>
                    <input type="text" id="u_no_hp" name="no_hp"
                           value="<?= SecurityHelper::e((string) ($editUser['no_hp'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="u_jabatan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jabatan</label>
                    <input type="text" id="u_jabatan" name="jabatan"
                           value="<?= SecurityHelper::e((string) ($editUser['jabatan'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="u_tmt" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">TMT CPNS</label>
                    <input type="date" id="u_tmt" name="tmt_cpns"
                           value="<?= SecurityHelper::e((string) ($editUser['tmt_cpns'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="u_unit" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Unit Kerja</label>
                    <input type="text" id="u_unit" name="unit_kerja"
                           value="<?= SecurityHelper::e((string) ($editUser['unit_kerja'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="u_instansi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Instansi</label>
                    <input type="text" id="u_instansi" name="instansi"
                           value="<?= SecurityHelper::e((string) ($editUser['instansi'] ?? '')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_user')) ?>"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Batal
                </a>
                <button type="submit" class="btn-role">
                    <?= $isEdit ? 'Simpan Perubahan' : 'Buat Pengguna' ?>
                </button>
            </div>
        </form>
    </section>
</div>
