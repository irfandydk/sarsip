<?php
declare(strict_types=1);

$profId = (int) ($profile['id_user'] ?? 0);
$profName = (string) ($profile['nama_lengkap'] ?? $profile['username'] ?? 'Pengguna');
$profRole = (string) ($profile['role'] ?? 'admin');
$profRoleLabel = ROLE_LABELS[$profRole] ?? ucfirst($profRole);
$hasFoto = trim((string) ($profile['foto_path'] ?? '')) !== '' && trim((string) ($profile['foto_path'] ?? '')) !== 'default_profile.png';
$fotoUrl = AppUrlHelper::url('?action=file_view&scope=profil&id=' . $profId . '&v=' . time());
?>
<div class="mx-auto max-w-5xl space-y-6">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Profile Summary Card -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto mb-4 flex h-28 w-28 items-center justify-center overflow-hidden rounded-full border-4 border-slate-100 bg-role-gradient text-3xl font-bold text-white shadow-sm dark:border-slate-800">
                <?php if ($hasFoto): ?>
                    <img src="<?= SecurityHelper::e($fotoUrl) ?>"
                         alt="Foto profil <?= SecurityHelper::e($profName) ?>"
                         class="h-full w-full object-cover"
                         onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                    <span class="hidden"><?= SecurityHelper::e(mb_strtoupper(mb_substr($profName, 0, 1))) ?></span>
                <?php else: ?>
                    <span><?= SecurityHelper::e(mb_strtoupper(mb_substr($profName, 0, 1))) ?></span>
                <?php endif; ?>
            </div>
            <h2 class="text-lg font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($profName) ?></h2>
            <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-slate-400">@<?= SecurityHelper::e((string) ($profile['username'] ?? '')) ?></p>
            <div class="mt-3">
                <span class="badge-role"><?= SecurityHelper::e($profRoleLabel) ?></span>
            </div>
            <dl class="mt-6 space-y-2.5 border-t border-slate-100 pt-5 text-left text-xs dark:border-slate-800">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">NIP</dt>
                    <dd class="font-mono font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($profile['nip'] ?: '-')) ?></dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Jabatan</dt>
                    <dd class="text-right font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($profile['jabatan'] ?: '-')) ?></dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">No. HP</dt>
                    <dd class="font-mono font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($profile['no_hp'] ?: '-')) ?></dd>
                </div>
            </dl>
        </section>

        <!-- Edit Forms -->
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Perbarui Data Profil</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Foto profil disimpan terproteksi dan ditampilkan melalui layanan terotorisasi.</p>

                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=profil_update')) ?>"
                      method="POST"
                      enctype="multipart/form-data"
                      class="mt-5 space-y-4">
                    <?= CsrfHelper::field() ?>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="prof_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" id="prof_nama" name="nama_lengkap" required
                                   value="<?= SecurityHelper::e((string) ($profile['nama_lengkap'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>

                        <div>
                            <label for="prof_nip" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">NIP</label>
                            <input type="text" id="prof_nip" name="nip"
                                   value="<?= SecurityHelper::e((string) ($profile['nip'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>

                        <div>
                            <label for="prof_hp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor HP</label>
                            <input type="text" id="prof_hp" name="no_hp"
                                   value="<?= SecurityHelper::e((string) ($profile['no_hp'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="prof_jabatan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jabatan</label>
                            <input type="text" id="prof_jabatan" name="jabatan"
                                   value="<?= SecurityHelper::e((string) ($profile['jabatan'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="prof_foto" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Foto Profil (JPG, PNG, WEBP &middot; maks. 2 MB)</label>
                            <input type="file" id="prof_foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-slate-50 text-xs text-slate-700 file:mr-3 file:border-0 file:bg-slate-200 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:file:bg-slate-700 dark:file:text-slate-200">
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-role">Simpan Profil</button>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Ganti Kata Sandi</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Kata sandi baru disimpan menggunakan enkripsi <span class="font-mono">bcrypt</span>. Minimal 8 karakter (maks. 72 byte).</p>

                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=profil_password')) ?>"
                      method="POST"
                      class="mt-5 space-y-4">
                    <?= CsrfHelper::field() ?>

                    <div>
                        <label for="cur_pass" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Saat Ini <span class="text-red-500">*</span></label>
                        <input type="password" id="cur_pass" name="current_password" required autocomplete="current-password"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new_pass" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Baru <span class="text-red-500">*</span></label>
                            <input type="password" id="new_pass" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="cfm_pass" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span></label>
                            <input type="password" id="cfm_pass" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                            Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
