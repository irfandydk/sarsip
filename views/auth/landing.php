<?php
declare(strict_types=1);

$appName = (string) ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT);
$unitKerja = (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari');
$instansi = (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan');
$cutiList = is_array($cutiHariIni ?? null) ? $cutiHariIni : [];
$autoOpen = !empty($autoOpenLogin);
$errText = (string) ($loginError ?? '');
?>
<div class="min-h-screen flex flex-col bg-slate-50 dark:bg-slate-950">
    <!-- Top Bar -->
    <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/85 backdrop-blur dark:border-slate-800 dark:bg-slate-900/85">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <?php if (!empty($hasLogo)): ?>
                    <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                         alt="Logo <?= SecurityHelper::e($appName) ?>"
                         class="h-10 w-10 shrink-0 object-contain">
                <?php else: ?>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-600 text-white shadow-sm">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="truncate text-sm font-bold text-slate-900 dark:text-white sm:text-base"><?= SecurityHelper::e($appName) ?></div>
                    <div class="truncate text-[11px] font-medium text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($unitKerja) ?></div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button"
                        data-theme-toggle
                        aria-label="Ganti tema terang atau gelap"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    <svg data-theme-icon-moon class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <svg data-theme-icon-sun class="hidden h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </button>
                <button type="button"
                        id="btnOpenLogin"
                        class="inline-flex items-center gap-2 rounded-full bg-orange-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500/50">
                    <span>Masuk Sistem</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-slate-900 pb-20 pt-14 text-white sm:pb-24 sm:pt-20">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(234,88,12,0.28),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgba(59,130,246,0.18),transparent_55%)]"></div>
        <div class="relative mx-auto max-w-4xl px-4 text-center sm:px-6">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-orange-400/30 bg-orange-500/15 px-3.5 py-1 text-xs font-semibold text-orange-200">
                <span class="h-2 w-2 rounded-full bg-orange-400"></span>
                <?= SecurityHelper::e($instansi) ?>
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                Portal Administrasi Dinas Terpadu
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-sm text-slate-300 sm:text-base">
                Manajemen arsip surat sesuai Perka BNPP, pengajuan cuti kepegawaian, serta pertanggungjawaban perjalanan dinas (E-SPPD) dalam satu platform aman.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3 text-xs font-medium text-slate-300">
                <span class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5">Arsip &amp; Tanda Tangan QR</span>
                <span class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5">Manajemen Cuti Pegawai</span>
                <span class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5">Keuangan &amp; E-SPPD</span>
            </div>
        </div>
    </section>

    <!-- Pegawai Cuti Hari Ini -->
    <main class="relative z-10 mx-auto -mt-12 w-full max-w-4xl flex-1 px-4 pb-12 sm:px-6">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-200 px-6 py-5 dark:border-slate-800 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Informasi Pegawai Sedang Cuti</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Hari ini: <?= SecurityHelper::e(DateHelper::formatIndo(date('Y-m-d'))) ?> (WITA)
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <?= count($cutiList) ?> pegawai
                </span>
            </div>

            <div class="p-6">
                <?php if ($cutiList !== []): ?>
                    <ul class="space-y-3">
                        <?php foreach ($cutiList as $row): ?>
                            <li class="flex flex-col justify-between gap-2 rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-slate-50 p-4 dark:border-slate-800 dark:border-l-amber-500 dark:bg-slate-800/60 sm:flex-row sm:items-center">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                        <?= SecurityHelper::e((string) ($row['nama_lengkap'] ?? '')) ?>
                                    </div>
                                    <div class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        <?= SecurityHelper::e((string) ($row['jabatan'] ?? '-')) ?>
                                        <?php if (!empty($row['unit_kerja'])): ?>
                                            &bull; <?= SecurityHelper::e((string) $row['unit_kerja']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex shrink-0 flex-row items-center gap-2 sm:flex-col sm:items-end sm:gap-1">
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                        Sedang Cuti
                                    </span>
                                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                        s.d. <?= SecurityHelper::e(DateHelper::formatIndo((string) ($row['tgl_selesai'] ?? ''))) ?>
                                    </span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="py-10 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-slate-600 dark:text-slate-300">Tidak ada pegawai yang sedang cuti hari ini.</p>
                        <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Seluruh personil terjadwal aktif bertugas.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="border-t border-slate-200 py-5 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
        &copy; <?= date('Y') ?> <span class="font-semibold text-slate-700 dark:text-slate-300"><?= SecurityHelper::e($appName) ?></span> &mdash; <?= SecurityHelper::e($unitKerja) ?>
    </footer>
</div>

<!-- Native <dialog> Login Modal -->
<dialog id="loginDialog"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="relative p-6 sm:p-8">
        <button type="button"
                id="btnCloseLogin"
                aria-label="Tutup jendela login"
                class="absolute right-4 top-4 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <div class="mb-6 text-center">
            <?php if (!empty($hasLogo)): ?>
                <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                     alt="Logo" class="mx-auto mb-3 h-14 w-14 object-contain">
            <?php endif; ?>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Masuk ke Sistem</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Gunakan akun Administrator, Admin, Kepegawaian, Keuangan, atau Pengadaan.</p>
        </div>

        <?php if ($errText !== ''): ?>
            <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <?= SecurityHelper::e($errText) ?>
            </div>
        <?php endif; ?>

        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cek_login')) ?>" method="POST" autocomplete="off" class="space-y-4">
            <?= CsrfHelper::field() ?>

            <div>
                <label for="login_username" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Username</label>
                <input type="text"
                       id="login_username"
                       name="username"
                       required
                       autocomplete="username"
                       placeholder="Masukkan username"
                       class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500">
            </div>

            <div>
                <label for="login_password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Password</label>
                <div class="relative">
                    <input type="password"
                           id="login_password"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan password"
                           class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 pr-11 text-sm text-slate-900 placeholder-slate-400 transition focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500">
                    <button type="button"
                            id="btnTogglePassword"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <svg id="eyeIconShow" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eyeIconHide" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-orange-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500/40">
                Masuk Sekarang
            </button>
        </form>
    </div>
</dialog>

<script>
    (function () {
        const dialog = document.getElementById('loginDialog');
        const btnOpen = document.getElementById('btnOpenLogin');
        const btnClose = document.getElementById('btnCloseLogin');
        const userInput = document.getElementById('login_username');
        const passInput = document.getElementById('login_password');
        const btnTogglePass = document.getElementById('btnTogglePassword');
        const eyeShow = document.getElementById('eyeIconShow');
        const eyeHide = document.getElementById('eyeIconHide');

        function openModal() {
            if (!dialog || dialog.open) return;
            dialog.showModal();
            setTimeout(function () { if (userInput) userInput.focus(); }, 60);
        }

        function closeModal() {
            if (dialog && dialog.open) dialog.close();
        }

        if (btnOpen) btnOpen.addEventListener('click', openModal);
        if (btnClose) btnClose.addEventListener('click', closeModal);
        if (dialog) {
            dialog.addEventListener('click', function (e) {
                if (e.target === dialog) closeModal();
            });
        }

        if (btnTogglePass && passInput) {
            btnTogglePass.addEventListener('click', function () {
                const isPwd = passInput.type === 'password';
                passInput.type = isPwd ? 'text' : 'password';
                if (eyeShow) eyeShow.classList.toggle('hidden', isPwd);
                if (eyeHide) eyeHide.classList.toggle('hidden', !isPwd);
            });
        }

        <?php if ($autoOpen || $errText !== ''): ?>
        openModal();
        <?php endif; ?>
    })();
</script>
