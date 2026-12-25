<?php
declare(strict_types=1);

$hdrUser = AuthHelper::user() ?? [];
$hdrRole = (string) ($hdrUser['role'] ?? '');
$hdrRoleLabel = ROLE_LABELS[$hdrRole] ?? ucfirst($hdrRole);
$hdrName = (string) ($hdrUser['nama_lengkap'] ?? $hdrUser['username'] ?? 'Pengguna');
$hdrTitle = isset($pageHeading) && $pageHeading !== ''
    ? (string) $pageHeading
    : (isset($pageTitle) && $pageTitle !== '' ? (string) $pageTitle : 'Dashboard');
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
        <span class="badge-role hidden sm:inline-flex"><?= SecurityHelper::e($hdrRoleLabel) ?></span>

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

        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=profil')) ?>"
           class="flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1.5 text-sm transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-role-gradient text-[11px] font-bold text-white">
                <?= SecurityHelper::e(mb_strtoupper(mb_substr($hdrName, 0, 1))) ?>
            </span>
            <span class="hidden max-w-[140px] truncate text-xs font-semibold text-slate-700 dark:text-slate-200 md:inline">
                <?= SecurityHelper::e($hdrName) ?>
            </span>
        </a>
    </div>
</header>
