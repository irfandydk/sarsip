<?php
declare(strict_types=1);

$navUser = AuthHelper::user() ?? [];
$navRole = (string) ($navUser['role'] ?? '');
$activePage = (string) ($_GET['page'] ?? 'dashboard');
$activeDocType = (string) ($_GET['doc_type'] ?? '');
$brandName = isset($settings['nama_aplikasi']) && $settings['nama_aplikasi'] !== ''
    ? (string) $settings['nama_aplikasi']
    : 'E-SAR';

// Resolve child/detail routes to their parent sidebar menu item
$childPageMap = [
    'edit_arsip' => 'surat_arsip',
    'arsip_berkas_detail' => 'arsip_berkas',
    'arsip_pemindahan_detail' => 'arsip_pemindahan',
    'form_ttd' => 'tanda_tangan',
    'edit_cuti' => 'riwayat_cuti',
    'sppd_form' => 'sppd_list',
    'sppd_detail' => 'sppd_list',
    'sppd_arsip_detail' => 'sppd_arsip',
    'tambah_user' => 'data_user',
    'edit_user' => 'data_user',
];
$resolvedActivePage = $childPageMap[$activePage] ?? $activePage;
if ($activePage === 'doc_canvas') {
    if ($activeDocType === 'cuti') {
        $resolvedActivePage = 'riwayat_cuti';
    } elseif ($activeDocType === 'arsip_ba_pemindahan') {
        $resolvedActivePage = 'arsip_pemindahan';
    } elseif (str_starts_with($activeDocType, 'sppd_')) {
        $resolvedActivePage = 'sppd_list';
    }
}

$useDropdowns = ($navRole === 'administrator');

// Menu matrix organized into 6 functional categories (+ top Dashboard)
$menuSections = [
    [
        'key' => 'home',
        'tone' => 'home',
        'title' => '',
        'icon' => '',
        'items' => [
            ['page' => 'dashboard', 'label' => 'Dashboard', 'roles' => ['administrator', 'admin', 'kepegawaian'], 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ],
    ],
    [
        'key' => 'arsip',
        'tone' => 'arsip',
        'title' => 'Arsip & Persuratan',
        'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
        'items' => [
            ['page' => 'penomoran_surat', 'label' => 'Penomoran Surat', 'roles' => ['administrator', 'admin', 'keuangan'], 'icon' => 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14'],
            ['page' => 'input_arsip', 'label' => 'Input Arsip', 'roles' => ['administrator', 'admin'], 'icon' => 'M12 4v16m8-8H4'],
            ['page' => 'arsip_berkas', 'label' => 'Kelola Berkas', 'roles' => ['administrator', 'admin'], 'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z'],
            ['page' => 'surat_arsip', 'label' => 'Semua Arsip', 'roles' => ['administrator', 'admin'], 'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'],
            ['page' => 'arsip_aktif', 'label' => 'Arsip Aktif', 'roles' => ['administrator', 'admin'], 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['page' => 'arsip_inaktif', 'label' => 'Arsip Inaktif', 'roles' => ['administrator', 'admin'], 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['page' => 'arsip_layanan', 'label' => 'Layanan Arsip', 'roles' => ['administrator', 'admin'], 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
            ['page' => 'arsip_pemindahan', 'label' => 'Pemindahan Inaktif', 'roles' => ['administrator', 'admin'], 'icon' => 'M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8'],
            ['page' => 'tanda_tangan', 'label' => 'Tanda Tangan QR', 'roles' => ['administrator', 'admin'], 'icon' => 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z'],
            ['page' => 'tools_pdf', 'label' => 'Alat PDF', 'roles' => ['administrator', 'admin'], 'icon' => 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        ],
    ],
    [
        'key' => 'kepegawaian',
        'tone' => 'kepegawaian',
        'title' => 'Kepegawaian',
        'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'items' => [
            ['page' => 'input_cuti', 'label' => 'Input Cuti', 'roles' => ['administrator', 'kepegawaian'], 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['page' => 'riwayat_cuti', 'label' => 'Riwayat Cuti', 'roles' => ['administrator', 'kepegawaian'], 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ['page' => 'rekap_cuti', 'label' => 'Rekap Kuota Cuti', 'roles' => ['administrator', 'kepegawaian'], 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ],
    ],
    [
        'key' => 'keuangan',
        'tone' => 'keuangan',
        'title' => 'Keuangan',
        'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'items' => [
            ['page' => 'keuangan_dashboard', 'label' => 'Dashboard Keuangan', 'roles' => ['administrator', 'keuangan'], 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['page' => 'sppd_list', 'label' => 'Perjalanan Dinas', 'roles' => ['administrator', 'keuangan'], 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['page' => 'sppd_arsip', 'label' => 'Arsip SPPD Selesai', 'roles' => ['administrator', 'keuangan'], 'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4l2 2 4-4'],
        ],
    ],
    [
        'key' => 'laporan',
        'tone' => 'laporan',
        'title' => 'Laporan',
        'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'items' => [
            ['page' => 'laporan_arsip', 'label' => 'Laporan Arsip', 'roles' => ['administrator', 'admin'], 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['page' => 'laporan_cuti', 'label' => 'Laporan Cuti', 'roles' => ['administrator', 'kepegawaian'], 'icon' => 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['page' => 'laporan_keuangan', 'label' => 'Laporan Keuangan', 'roles' => ['administrator', 'keuangan'], 'icon' => 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z'],
        ],
    ],
    [
        'key' => 'master',
        'tone' => 'master',
        'title' => 'Master Data',
        'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4',
        'items' => [
            ['page' => 'data_pegawai', 'label' => 'Daftar Pegawai', 'roles' => ['administrator', 'kepegawaian', 'keuangan'], 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ['page' => 'data_pejabat', 'label' => 'Pejabat TTD', 'roles' => ['administrator', 'admin'], 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ['page' => 'master_kategori', 'label' => 'Kategori & JRA', 'roles' => ['administrator', 'admin'], 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
            ['page' => 'data_hari_libur', 'label' => 'Hari Libur', 'roles' => ['administrator', 'kepegawaian'], 'icon' => 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707'],
            ['page' => 'master_sbu', 'label' => 'Master SBU', 'roles' => ['administrator', 'keuangan'], 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
            ['page' => 'master_mak', 'label' => 'Master Akun / MAK', 'roles' => ['administrator', 'keuangan'], 'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4'],
        ],
    ],
    [
        'key' => 'sistem',
        'tone' => 'sistem',
        'title' => 'Sistem',
        'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
        'items' => [
            ['page' => 'data_user', 'label' => 'Kelola User', 'roles' => ['administrator'], 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
            ['page' => 'pengaturan', 'label' => 'Pengaturan & DIPA', 'roles' => ['administrator'], 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
            ['page' => 'backup_restore', 'label' => 'Backup & Restore', 'roles' => ['administrator'], 'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12'],
        ],
    ],
];

$renderNavContent = static function () use ($menuSections, $navRole, $activePage, $resolvedActivePage, $useDropdowns, $brandName): void {
    ?>
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 px-4 dark:border-slate-800">
        <div class="bg-role-gradient flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white shadow-sm">
            <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                 alt="Logo" class="h-6 w-6 object-contain"
                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
            <svg class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </div>
        <div class="sidebar-brand-text min-w-0">
            <div class="truncate text-sm font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($brandName) ?></div>
            <div class="truncate text-[11px] font-medium text-slate-500 dark:text-slate-400">Kantor SAR Kendari</div>
        </div>
    </div>

    <nav data-sidebar-nav class="relative flex-1 <?= $useDropdowns ? 'space-y-1.5' : 'space-y-5' ?> overflow-y-auto px-3 py-4" aria-label="Menu Utama">
        <?php foreach ($menuSections as $section): ?>
            <?php
            $visibleItems = array_values(array_filter(
                $section['items'],
                static fn (array $item): bool => in_array($navRole, $item['roles'], true)
            ));
            if ($visibleItems === []) {
                continue;
            }
            $secTitle = trim((string) ($section['title'] ?? ''));
            $secKey = (string) ($section['key'] ?? '');
            $secTone = (string) ($section['tone'] ?? 'sistem');
            $secIcon = (string) ($section['icon'] ?? '');
            $isActiveItem = static fn (array $item): bool => ($resolvedActivePage === $item['page'])
                || ($navRole === 'keuangan' && $activePage === 'dashboard' && $item['page'] === 'keuangan_dashboard');
            ?>
            <?php if ($secTitle === ''): ?>
                <div class="<?= $useDropdowns ? 'mb-2 border-b border-slate-100 pb-2.5 dark:border-slate-800/80' : '' ?>">
                    <ul class="space-y-1">
                        <?php foreach ($visibleItems as $item): ?>
                            <?php $isActive = $isActiveItem($item); ?>
                            <li>
                                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $item['page'])) ?>"
                                   title="<?= SecurityHelper::e($item['label']) ?>"
                                   class="sidebar-link <?= $isActive ? 'sidebar-link-active' : '' ?>"
                                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($item['icon']) ?>"/>
                                    </svg>
                                    <span class="sidebar-label truncate"><?= SecurityHelper::e($item['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif ($useDropdowns): ?>
                <?php
                $hasActiveItem = false;
                foreach ($visibleItems as $item) {
                    if ($isActiveItem($item)) {
                        $hasActiveItem = true;
                        break;
                    }
                }
                ?>
                <details class="sidebar-group"
                         data-sidebar-group="<?= SecurityHelper::e($secKey) ?>"
                         data-tone="<?= SecurityHelper::e($secTone) ?>"
                         <?= $hasActiveItem ? 'open data-has-active="1"' : '' ?>>
                    <summary class="sidebar-group-summary <?= $hasActiveItem ? 'sidebar-group-summary-active' : '' ?>"
                             title="<?= SecurityHelper::e($secTitle) ?>">
                        <span class="sidebar-group-icon" aria-hidden="true">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($secIcon) ?>"/>
                            </svg>
                        </span>
                        <span class="sidebar-label flex-1 truncate text-left"><?= SecurityHelper::e($secTitle) ?></span>
                        <span class="sidebar-group-meta tabular-nums"><?= count($visibleItems) ?></span>
                        <svg class="sidebar-group-chevron h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </summary>
                    <ul class="sidebar-group-list">
                        <?php foreach ($visibleItems as $item): ?>
                            <?php $isActive = $isActiveItem($item); ?>
                            <li>
                                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $item['page'])) ?>"
                                   title="<?= SecurityHelper::e($item['label']) ?>"
                                   class="sidebar-link sidebar-sublink <?= $isActive ? 'sidebar-link-active' : '' ?>"
                                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                                    <svg class="h-4 w-4 shrink-0 opacity-80" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($item['icon']) ?>"/>
                                    </svg>
                                    <span class="sidebar-label truncate"><?= SecurityHelper::e($item['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php else: ?>
                <div>
                    <div class="sidebar-section-title mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                        <?= SecurityHelper::e($secTitle) ?>
                    </div>
                    <ul class="space-y-1">
                        <?php foreach ($visibleItems as $item): ?>
                            <?php $isActive = $isActiveItem($item); ?>
                            <li>
                                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $item['page'])) ?>"
                                   title="<?= SecurityHelper::e($item['label']) ?>"
                                   class="sidebar-link <?= $isActive ? 'sidebar-link-active' : '' ?>"
                                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($item['icon']) ?>"/>
                                    </svg>
                                    <span class="sidebar-label truncate"><?= SecurityHelper::e($item['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php
};
?>
<!-- Desktop Collapsible Rail -->
<aside id="app-sidebar"
       class="no-print sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-r border-slate-200 bg-white transition-[width] duration-200 dark:border-slate-800 dark:bg-slate-900 lg:flex">
    <?php $renderNavContent(); ?>
</aside>
<script>
(function () {
    var nav = document.querySelector('#app-sidebar [data-sidebar-nav]');
    if (!nav) return;
    try {
        var rawGroups = sessionStorage.getItem('esar_sidebar_groups');
        if (rawGroups) {
            var openKeys = JSON.parse(rawGroups);
            if (Array.isArray(openKeys)) {
                var openMap = {};
                openKeys.forEach(function (k) { openMap[String(k)] = true; });
                nav.querySelectorAll('details[data-sidebar-group]').forEach(function (el) {
                    var key = el.getAttribute('data-sidebar-group') || '';
                    if (el.getAttribute('data-has-active') === '1' || openMap[key]) {
                        el.open = true;
                    }
                });
            }
        }
    } catch (e) {}
    nav.style.scrollBehavior = 'auto';
    try {
        var saved = sessionStorage.getItem('esar_sidebar_scroll');
        if (saved !== null) {
            var top = parseInt(saved, 10);
            if (!isNaN(top) && top >= 0) {
                nav.scrollTop = top;
            }
        }
    } catch (e) {}
    var active = nav.querySelector('.sidebar-link-active');
    if (active) {
        var navRect = nav.getBoundingClientRect();
        var linkRect = active.getBoundingClientRect();
        if (navRect.height > 0 && (linkRect.top < navRect.top + 8 || linkRect.bottom > navRect.bottom - 8)) {
            nav.scrollTop += (linkRect.top - navRect.top) - Math.max(0, (navRect.height - linkRect.height) / 2);
        }
    }
    if (typeof window.requestAnimationFrame === 'function') {
        window.requestAnimationFrame(function () {
            nav.style.scrollBehavior = '';
        });
    } else {
        nav.style.scrollBehavior = '';
    }
})();
</script>

<!-- Mobile Drawer (<dialog>) -->
<dialog id="mobile-sidebar-drawer"
        class="no-print m-0 h-full max-h-screen w-72 max-w-[85vw] border-r border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 lg:hidden">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-end border-b border-slate-200 px-3 py-2 dark:border-slate-800">
            <button type="button"
                    data-mobile-menu-close
                    aria-label="Tutup menu"
                    class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <?php $renderNavContent(); ?>
    </div>
</dialog>
