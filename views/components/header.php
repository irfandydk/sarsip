<?php
declare(strict_types=1);

$hdrUser = AuthHelper::user() ?? [];
$hdrId = (int) ($hdrUser['id_user'] ?? 0);
$hdrUsername = (string) ($hdrUser['username'] ?? '');
$hdrRole = (string) ($hdrUser['role'] ?? '');
$hdrRoleLabel = ROLE_LABELS[$hdrRole] ?? ucfirst($hdrRole);
$hdrName = trim((string) ($hdrUser['nama_lengkap'] ?? ''));
if ($hdrName === '') {
    $hdrName = $hdrUsername !== '' ? $hdrUsername : 'Pengguna';
}
$hdrInitial = mb_strtoupper(mb_substr($hdrName, 0, 1));
$hdrFoto = trim((string) ($hdrUser['foto_path'] ?? ''));
$hdrHasFoto = ($hdrId > 0 && $hdrFoto !== '' && $hdrFoto !== 'default_profile.png');
$hdrFotoUrl = $hdrHasFoto ? AppUrlHelper::url('?action=file_view&scope=profil&id=' . $hdrId) : '';
$hdrTitle = isset($pageHeading) && $pageHeading !== ''
    ? (string) $pageHeading
    : (isset($pageTitle) && $pageTitle !== '' ? (string) $pageTitle : 'Dashboard');
$hdrActiveYear = class_exists('YearContextHelper') ? YearContextHelper::activeYear() : (int) date('Y');
$hdrYearOptions = class_exists('YearContextHelper') ? YearContextHelper::availableYears() : [(int) date('Y')];
$hdrReturnUrl = '?' . (string) ($_SERVER['QUERY_STRING'] ?? 'page=dashboard');
$hdrCanEdit = AuthHelper::canEditCurrent();
?>
<header id="app-header"
        class="no-print sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90 sm:px-6">
    <div class="flex min-w-0 items-center gap-3">
        <!-- Mobile Drawer Button -->
        <button type="button"
                data-mobile-menu-open
                aria-label="Buka menu navigasi"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <!-- Desktop Collapse Toggle -->
        <button type="button"
                data-sidebar-collapse
                aria-label="Ciutkan atau perluas sidebar"
                aria-expanded="true"
                class="hidden h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 lg:inline-flex">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/>
            </svg>
        </button>

        <div class="min-w-0">
            <h1 class="truncate text-base font-bold text-slate-900 dark:text-white sm:text-lg">
                <?= SecurityHelper::e($hdrTitle) ?>
            </h1>
            <?php if (!empty($breadcrumb) && is_string($breadcrumb)): ?>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($breadcrumb) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
        <?php if (!$hdrCanEdit): ?>
            <span class="hidden rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300 sm:inline-flex"
                  title="Anda hanya memiliki akses lihat saja pada modul ini">
                Lihat Saja
            </span>
        <?php endif; ?>

        <!-- Global Active Year Switcher -->
        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=set_active_year')) ?>"
              method="POST"
              class="flex items-center"
              title="Filter tahun aktif untuk seluruh modul">
            <?= CsrfHelper::field() ?>
            <input type="hidden" name="return_url" value="<?= SecurityHelper::e($hdrReturnUrl) ?>">
            <label for="header-year-switcher" class="sr-only">Tahun Aktif</label>
            <select id="header-year-switcher"
                    name="active_year"
                    onchange="this.form.submit()"
                    class="h-9 cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 font-mono text-xs font-bold text-slate-700 transition hover:bg-slate-100 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                <option value="0" <?= $hdrActiveYear === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                <?php foreach ($hdrYearOptions as $yr): ?>
                    <option value="<?= (int) $yr ?>" <?= $hdrActiveYear === (int) $yr ? 'selected' : '' ?>>TA <?= (int) $yr ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- Dark Mode Toggle -->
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

        <!-- Unified User Profile & Logout Dropdown -->
        <div id="header-user-menu" class="relative">
            <button type="button"
                    id="header-user-menu-btn"
                    data-user-menu-toggle
                    aria-haspopup="menu"
                    aria-expanded="false"
                    aria-controls="header-user-menu-panel"
                    class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-left transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:focus:ring-slate-700">
                <span class="bg-role-gradient flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full text-xs font-bold text-white shadow-sm">
                    <?php if ($hdrHasFoto): ?>
                        <img src="<?= SecurityHelper::e($hdrFotoUrl) ?>"
                             alt="Foto <?= SecurityHelper::e($hdrName) ?>"
                             class="h-full w-full object-cover"
                             onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                        <span class="hidden"><?= SecurityHelper::e($hdrInitial) ?></span>
                    <?php else: ?>
                        <span><?= SecurityHelper::e($hdrInitial) ?></span>
                    <?php endif; ?>
                </span>
                <span class="hidden min-w-0 sm:block">
                    <span class="block max-w-[160px] truncate text-xs font-bold leading-tight text-slate-900 dark:text-white">
                        <?= SecurityHelper::e($hdrName) ?>
                    </span>
                    <span class="block max-w-[160px] truncate text-[11px] font-medium leading-tight text-slate-500 dark:text-slate-400">
                        <?= SecurityHelper::e($hdrRoleLabel) ?>
                    </span>
                </span>
                <svg data-user-menu-chevron class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div id="header-user-menu-panel"
                 role="menu"
                 aria-labelledby="header-user-menu-btn"
                 class="absolute right-0 z-40 mt-2 hidden w-60 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl ring-1 ring-slate-900/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/10">
                <div class="border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                    <div class="truncate text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($hdrName) ?></div>
                    <?php if ($hdrUsername !== ''): ?>
                        <div class="truncate font-mono text-[11px] text-slate-500 dark:text-slate-400">@<?= SecurityHelper::e($hdrUsername) ?></div>
                    <?php endif; ?>
                    <div class="mt-1.5">
                        <span class="badge-role text-[10px]"><?= SecurityHelper::e($hdrRoleLabel) ?></span>
                    </div>
                </div>

                <div class="py-1">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=profil')) ?>"
                       role="menuitem"
                       class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white">
                        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Profil Saya</span>
                    </a>
                </div>

                <div class="border-t border-slate-100 pt-1 dark:border-slate-800">
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=logout')) ?>" method="POST">
                        <?= CsrfHelper::field() ?>
                        <button type="submit"
                                role="menuitem"
                                class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-xs font-semibold text-red-600 transition hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-500/10 dark:hover:text-red-300">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
