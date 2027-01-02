<?php
declare(strict_types=1);

$appName = (string) ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT);
$unitKerja = (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari');
$instansi = (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan');
$autoOpen = !empty($autoOpenLogin);
$errText = (string) ($loginError ?? '');

$info = is_array($portalInfo ?? null) ? $portalInfo : [];
$ops = is_array($info['operasi_sar'] ?? null) ? $info['operasi_sar'] : [];
$opsConnected = !empty($ops['connected']);
$opsActiveCount = (int) ($ops['active_count'] ?? 0);
$opsActiveList = is_array($ops['active_ops'] ?? null) ? $ops['active_ops'] : [];
$opsStats = is_array($ops['stats'] ?? null) ? $ops['stats'] : [];
$opsByJenis = is_array($ops['by_jenis'] ?? null) ? $ops['by_jenis'] : [];

$cuti = is_array($info['cuti'] ?? null) ? $info['cuti'] : [];
$cutiHariIniCount = (int) ($cuti['sedang_cuti_hari_ini'] ?? 0);
$aktifBertugas = (int) ($cuti['aktif_bertugas'] ?? 0);
$persenAktif = (float) ($cuti['persen_aktif'] ?? 100.0);
$terjadwal7 = (int) ($cuti['terjadwal_7_hari'] ?? 0);
$disetujuiTahun = (int) ($cuti['disetujui_tahun_ini'] ?? 0);
$cutiByJenis = is_array($cuti['by_jenis_hari_ini'] ?? null) ? $cuti['by_jenis_hari_ini'] : [];
$cutiByUnit = is_array($cuti['by_unit_hari_ini'] ?? null) ? $cuti['by_unit_hari_ini'] : [];

$peg = is_array($info['kepegawaian'] ?? null) ? $info['kepegawaian'] : [];
$totalPegawai = (int) ($peg['total_pegawai'] ?? 0);
$totalPns = (int) ($peg['total_pns'] ?? 0);
$totalPppkPenuh = (int) ($peg['total_pppk_penuh'] ?? 0);
$totalPppkParuh = (int) ($peg['total_pppk_paruh'] ?? 0);
$golonganDetail = is_array($peg['golongan_detail'] ?? null) ? $peg['golongan_detail'] : [];
$unitRows = is_array($peg['unit_rows'] ?? null) ? $peg['unit_rows'] : [];
$pimpinanStruktur = is_array($info['pimpinan_struktur'] ?? null) ? $info['pimpinan_struktur'] : [];
$kepalaKantor = is_array($pimpinanStruktur['kepala_kantor'] ?? null) ? $pimpinanStruktur['kepala_kantor'] : null;
$pejabatBawah = is_array($pimpinanStruktur['pejabat_bawah'] ?? null) ? $pimpinanStruktur['pejabat_bawah'] : [];
$pppkTotal = $totalPppkPenuh + $totalPppkParuh;
$pppkPct = $totalPegawai > 0 ? round(($pppkTotal / $totalPegawai) * 100, 1) : 0.0;

$jab = is_array($info['jabatan'] ?? null) ? $info['jabatan'] : [];
$totalJabatanUnik = (int) ($jab['total_jabatan_unik'] ?? 0);
$jabatanSlides = is_array($info['jabatan_slides'] ?? null) ? $info['jabatan_slides'] : [];

$todayWita = (string) ($info['today_wita'] ?? date('Y-m-d'));
$yearWita = (int) ($info['year_wita'] ?? (int) date('Y'));
$todayFormatted = DateHelper::formatIndo($todayWita);

$opsSummaryValue = $opsConnected ? ($opsActiveCount > 0 ? $opsActiveCount . ' aktif' : 'Siaga 24/7') : 'Siaga 24/7';
$opsSummarySub = $opsConnected
    ? ((int) ($opsStats['total'] ?? 0) . ' operasi')
    : 'QR-SAR';

$slideMeta = [
    ['title' => 'Operasi SAR Aktif'],
    ['title' => 'Cuti & Kesiapsiagaan'],
    ['title' => 'Statistik Umum Kepegawaian'],
];
foreach ($jabatanSlides as $js) {
    $slideMeta[] = ['title' => (string) ($js['title'] ?? 'Formasi Jabatan')];
}
$totalSlides = count($slideMeta);
$lastSlideIdx = max(0, $totalSlides - 1);
?>
<div class="flex min-h-dvh flex-col bg-slate-100 dark:bg-slate-950">
    <!-- Compact Top Bar + 4 Quick-Jump Summary Cards -->
    <header class="sticky top-0 z-20 border-b border-slate-200/90 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <!-- Row 1: Brand + Time + Theme + Login -->
            <div class="flex h-12 items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <?php if (!empty($hasLogo)): ?>
                        <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                             alt="Logo <?= SecurityHelper::e($appName) ?>"
                             width="32" height="32"
                             class="h-8 w-8 shrink-0 object-contain">
                    <?php else: ?>
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-orange-700 text-white shadow-sm">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                    <?php endif; ?>
                    <div class="min-w-0 leading-tight">
                        <h1 class="truncate text-sm font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($appName) ?></h1>
                        <div class="truncate text-[10px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($unitKerja) ?></div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <span class="hidden text-[11px] font-medium text-slate-500 dark:text-slate-400 md:inline">
                        <?= SecurityHelper::e($todayFormatted) ?>
                    </span>
                    <time id="portalWitaClock"
                          datetime="<?= SecurityHelper::e($todayWita) ?>"
                          class="hidden rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold tabular-nums text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:inline-flex">
                        <?= SecurityHelper::e(date('H:i')) ?> WITA
                    </time>
                    <button type="button"
                            data-theme-toggle
                            aria-label="Ganti tema terang atau gelap"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        <svg data-theme-icon-moon class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                        <svg data-theme-icon-sun class="hidden h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </button>
                    <button type="button"
                            id="btnOpenLogin"
                            class="inline-flex h-9 items-center gap-1.5 rounded-full bg-orange-700 px-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 sm:px-4">
                        <span>Masuk Sistem</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Row 2: Compact 2-Line Summary Quick-Jump Cards inside Header -->
            <div class="grid grid-cols-2 gap-2 pb-2 pt-0.5 sm:grid-cols-4" aria-label="Ringkasan cepat portal">
                <button type="button"
                        data-slide-jump="0"
                        aria-current="true"
                        class="portal-header-card">
                    <span class="flex w-full items-center justify-between gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        <span class="truncate">Operasi SAR</span>
                        <span class="hidden shrink-0 text-[10px] text-slate-400 dark:text-slate-500 sm:inline"><?= SecurityHelper::e($opsSummarySub) ?></span>
                    </span>
                    <span class="truncate text-sm font-extrabold tabular-nums text-slate-900 dark:text-white sm:text-base"><?= SecurityHelper::e($opsSummaryValue) ?></span>
                </button>
                <button type="button"
                        data-slide-jump="1"
                        class="portal-header-card">
                    <span class="flex w-full items-center justify-between gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        <span class="truncate">Cuti &amp; Kesiapan</span>
                        <span class="hidden shrink-0 text-[10px] text-slate-400 dark:text-slate-500 sm:inline"><?= number_format($persenAktif, 1, ',', '.') ?>% aktif</span>
                    </span>
                    <span class="truncate text-sm font-extrabold tabular-nums text-slate-900 dark:text-white sm:text-base"><?= $cutiHariIniCount ?> cuti</span>
                </button>
                <button type="button"
                        data-slide-jump="2"
                        class="portal-header-card">
                    <span class="flex w-full items-center justify-between gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        <span class="truncate">Total Pegawai</span>
                        <span class="hidden shrink-0 text-[10px] text-slate-400 dark:text-slate-500 sm:inline"><?= $totalPns ?> PNS &middot; <?= $pppkTotal ?> PPPK</span>
                    </span>
                    <span class="truncate text-sm font-extrabold tabular-nums text-slate-900 dark:text-white sm:text-base"><?= $totalPegawai ?> pegawai</span>
                </button>
                <button type="button"
                        data-slide-jump="3"
                        data-slide-jump-end="<?= $lastSlideIdx ?>"
                        class="portal-header-card">
                    <span class="flex w-full items-center justify-between gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        <span class="truncate">Formasi Jabatan</span>
                        <span class="hidden shrink-0 text-[10px] text-slate-400 dark:text-slate-500 sm:inline"><?= $totalJabatanUnik ?> jabatan</span>
                    </span>
                    <span class="truncate text-sm font-extrabold tabular-nums text-slate-900 dark:text-white sm:text-base"><?= count($jabatanSlides) ?> kelompok</span>
                </button>
            </div>
        </div>
    </header>

    <main id="app-main" tabindex="-1" class="mx-auto flex w-full max-w-7xl flex-1 flex-col justify-center px-4 py-2.5 sm:px-6 sm:py-3">
        <!-- Dynamic Showcase Carousel (fits cleanly above the fold on 1366x768 & 1440x900) -->
        <section id="portalShowcase"
                 class="portal-carousel overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900 sm:rounded-3xl"
                 aria-roledescription="carousel"
                 aria-label="Informasi Publik <?= SecurityHelper::e($unitKerja) ?>">

            <!-- Controls row BEFORE track in DOM order -->
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-4 py-2 dark:border-slate-800 dark:bg-slate-900/90 sm:px-5">
                <div class="flex min-w-0 items-center gap-2">
                    <span id="portalSlideCounter"
                          class="inline-flex h-6 shrink-0 items-center rounded-md bg-slate-900 px-2 text-xs font-bold tabular-nums text-white dark:bg-orange-600">
                        1 / <?= $totalSlides ?>
                    </span>
                    <span id="portalSlideHeading" class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100 sm:text-sm">
                        Operasi SAR Aktif
                    </span>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <button type="button"
                            data-direction="previous"
                            aria-label="Slide sebelumnya"
                            class="portal-ctrl-btn">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                    <button type="button"
                            data-portal-pause
                            aria-label="Jeda rotasi otomatis"
                            class="portal-ctrl-btn gap-1.5 px-2.5 text-xs font-semibold">
                        <svg data-icon-pause class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M5.75 3a.75.75 0 00-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 00.75-.75V3.75A.75.75 0 007.25 3h-1.5zm7 0a.75.75 0 00-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 00.75-.75V3.75a.75.75 0 00-.75-.75h-1.5z"/>
                        </svg>
                        <svg data-icon-play class="hidden h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z"/>
                        </svg>
                        <span data-pause-label>Jeda</span>
                    </button>
                    <button type="button"
                            data-direction="next"
                            aria-label="Slide berikutnya"
                            class="portal-ctrl-btn">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Thin Auto-Rotation Progress Bar -->
            <div class="h-0.5 w-full overflow-hidden bg-slate-200/70 dark:bg-slate-800" aria-hidden="true">
                <div id="portalProgressBar" class="portal-progress-bar h-full w-0 bg-orange-600 dark:bg-orange-500"></div>
            </div>

            <!-- Native Scroll-Snap Carousel Track -->
            <div id="portalTrack"
                 class="portal-carousel-track"
                 tabindex="0"
                 role="group"
                 aria-label="Slide informasi publik">

                <!-- SLIDE 1: Operasi SAR Aktif (QR-SAR) -->
                <article class="portal-slide"
                         role="group"
                         aria-roledescription="slide"
                         aria-label="1 dari <?= $totalSlides ?>"
                         data-slide-title="Operasi SAR Aktif"
                         data-marker-name="Slide 1: Operasi SAR Aktif">
                    <div class="grid h-full grid-cols-1 grid-rows-[auto_1fr] lg:grid-cols-12 lg:grid-rows-1">
                        <figure class="portal-media relative bg-slate-900 lg:col-span-6 lg:h-full">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-ops-sar.webp')) ?>"
                                 alt="Ilustrasi tim Pranata Pencarian dan Pertolongan Basarnas berseragam Pakaian Dinas Lapangan oranye di medan operasi"
                                 width="1200" height="900"
                                 fetchpriority="high"
                                 class="aspect-[4/3] w-full object-cover object-center lg:aspect-auto lg:h-full lg:min-h-[430px]">
                            <div class="pointer-events-none absolute left-3 top-3 z-10 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-[#0B192C]/85 px-2.5 py-1 shadow-md backdrop-blur-sm">
                                <?php if (!empty($hasLogo)): ?>
                                    <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                                         alt="" aria-hidden="true" width="22" height="22"
                                         class="h-5 w-5 shrink-0 object-contain">
                                <?php endif; ?>
                                <span class="text-[11px] font-extrabold tracking-wider text-white">BASARNAS</span>
                            </div>
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/90 via-[#0B192C]/55 to-transparent px-4 pb-3 pt-8 text-white">
                                <p class="truncate text-xs font-semibold">Pemantauan QR-SAR &mdash; Layanan Darurat 115</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-start p-4 sm:p-5 lg:col-span-6 lg:justify-center lg:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white sm:text-xl">
                                    Operasi SAR Aktif
                                </h2>
                                <?php if ($opsConnected && $opsActiveCount > 0): ?>
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-orange-300 bg-orange-50 px-2.5 py-0.5 text-xs font-bold text-orange-800 dark:border-orange-500/40 dark:bg-orange-500/15 dark:text-orange-300">
                                        <span class="h-2 w-2 rounded-full bg-orange-600"></span>
                                        <?= $opsActiveCount ?> berjalan
                                    </span>
                                <?php elseif ($opsConnected): ?>
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                        Tidak ada operasi aktif
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        Siaga 24 jam
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($opsConnected && $opsActiveList !== []): ?>
                                <ul class="mt-4 space-y-2.5">
                                    <?php foreach ($opsActiveList as $op): ?>
                                        <li class="rounded-xl border border-slate-200 border-l-4 border-l-orange-600 bg-slate-50/80 p-3 dark:border-slate-800 dark:border-l-orange-500 dark:bg-slate-800/60">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="rounded bg-orange-100 px-2 py-0.5 text-[11px] font-semibold text-orange-800 dark:bg-orange-500/20 dark:text-orange-300">
                                                    <?= SecurityHelper::e((string) ($op['jenis_kejadian'] ?? 'Operasi SAR')) ?>
                                                </span>
                                                <span class="text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300">
                                                    Hari ke-<?= (int) ($op['hari_ke'] ?? 1) ?>
                                                </span>
                                            </div>
                                            <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                                                <?= SecurityHelper::e((string) ($op['nama_operasi'] ?? 'Operasi SAR')) ?>
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                                                <span class="truncate"><?= SecurityHelper::e((string) ($op['lokasi_kejadian'] ?? '-')) ?></span>
                                                <span class="shrink-0 font-semibold tabular-nums text-slate-700 dark:text-slate-300">
                                                    Selamat: <?= (int) ($op['korban_s'] ?? 0) ?> &middot; Dalam Pencarian: <?= (int) ($op['korban_dp'] ?? 0) ?> &middot; Meninggal: <?= (int) ($op['korban_md'] ?? 0) ?>
                                                </span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php elseif ($opsConnected): ?>
                                <div class="mt-4 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-200">
                                        Siaga terkendali 24 jam &middot; Layanan darurat 115
                                    </p>
                                </div>

                                <div class="mt-4 grid grid-cols-3 gap-2.5">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Tercatat</div>
                                        <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) ($opsStats['total'] ?? 0) ?></div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Selesai</div>
                                        <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) ($opsStats['closed'] ?? 0) ?></div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Selamat</div>
                                        <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400"><?= (int) ($opsStats['korban_selamat'] ?? 0) ?></div>
                                    </div>
                                </div>

                                <?php if ($opsByJenis !== []): ?>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <?php foreach ($opsByJenis as $jr): ?>
                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                <span><?= SecurityHelper::e((string) ($jr['jenis'] ?? 'Lainnya')) ?></span>
                                                <strong class="tabular-nums text-slate-900 dark:text-white"><?= (int) ($jr['count'] ?? 0) ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/60">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">
                                        Siaga Operasi SAR 24 Jam &middot; Layanan Darurat <strong>115</strong>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <!-- SLIDE 2: Cuti & Kesiapsiagaan (100% Agregat Tanpa Nama) -->
                <article class="portal-slide"
                         role="group"
                         aria-roledescription="slide"
                         aria-label="2 dari <?= $totalSlides ?>"
                         data-slide-title="Cuti &amp; Kesiapsiagaan"
                         data-marker-name="Slide 2: Cuti dan Kesiapsiagaan">
                    <div class="grid h-full grid-cols-1 grid-rows-[auto_1fr] lg:grid-cols-12 lg:grid-rows-1">
                        <figure class="portal-media relative bg-slate-900 lg:col-span-6 lg:h-full">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-cuti-siaga.webp')) ?>"
                                 alt="Ilustrasi apel pagi petugas SAR di halaman Gedung Kantor Basarnas"
                                 width="1200" height="900"
                                 fetchpriority="low"
                                 loading="lazy"
                                 class="aspect-[4/3] w-full object-cover object-center lg:aspect-auto lg:h-full lg:min-h-[430px]">
                            <div class="pointer-events-none absolute left-3 top-3 z-10 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-[#0B192C]/85 px-2.5 py-1 shadow-md backdrop-blur-sm">
                                <?php if (!empty($hasLogo)): ?>
                                    <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                                         alt="" aria-hidden="true" width="22" height="22"
                                         class="h-5 w-5 shrink-0 object-contain">
                                <?php endif; ?>
                                <span class="text-[11px] font-extrabold tracking-wider text-white">BASARNAS</span>
                            </div>
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/90 via-[#0B192C]/55 to-transparent px-4 pb-3 pt-8 text-white">
                                <p class="truncate text-xs font-semibold">Apel Pagi Kesiapsiagaan &mdash; BASARNAS</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-start p-4 sm:p-5 lg:col-span-6 lg:justify-center lg:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white sm:text-xl">
                                    Cuti &amp; Kesiapsiagaan
                                </h2>
                                <span class="shrink-0 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold tabular-nums text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">
                                    <?= number_format($persenAktif, 1, ',', '.') ?>% siap bertugas
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-3 gap-2.5">
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Aktif bertugas</div>
                                    <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400"><?= $aktifBertugas ?></div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Cuti hari ini</div>
                                    <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-amber-700 dark:text-amber-400"><?= $cutiHariIniCount ?></div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">7 hari ke depan</div>
                                    <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $terjadwal7 ?></div>
                                </div>
                            </div>

                            <?php if ($cutiHariIniCount > 0): ?>
                                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <ul class="space-y-1.5">
                                        <?php foreach ($cutiByJenis as $cj): ?>
                                            <li class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs dark:border-slate-800 dark:bg-slate-800/60">
                                                <span class="truncate text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($cj['label'] ?? 'Cuti')) ?></span>
                                                <strong class="ml-2 shrink-0 tabular-nums text-slate-900 dark:text-white"><?= (int) ($cj['count'] ?? 0) ?></strong>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <ul class="space-y-1.5">
                                        <?php foreach ($cutiByUnit as $cu): ?>
                                            <li class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs dark:border-slate-800 dark:bg-slate-800/60">
                                                <span class="truncate text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($cu['label'] ?? 'Unit')) ?></span>
                                                <strong class="ml-2 shrink-0 tabular-nums text-slate-900 dark:text-white"><?= (int) ($cu['count'] ?? 0) ?></strong>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-800/60">
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">
                                        Seluruh <?= $totalPegawai ?> personil aktif bertugas per <?= SecurityHelper::e($todayFormatted) ?>
                                    </span>
                                    <span class="tabular-nums text-slate-500 dark:text-slate-400">
                                        Disetujui <?= $yearWita ?>: <strong class="text-slate-800 dark:text-slate-200"><?= $disetujuiTahun ?></strong>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <!-- SLIDE 3: Statistik Umum Kepegawaian (Streamlined Official Rank Badges) -->
                <article class="portal-slide"
                         role="group"
                         aria-roledescription="slide"
                         aria-label="3 dari <?= $totalSlides ?>"
                         data-slide-title="Statistik Umum Kepegawaian"
                         data-marker-name="Slide 3: Statistik Umum Kepegawaian">
                    <div class="grid h-full grid-cols-1 grid-rows-[auto_1fr] lg:grid-cols-12 lg:grid-rows-1">
                        <figure class="portal-media relative bg-slate-900 lg:col-span-6 lg:h-full">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-sdm-pegawai.webp')) ?>"
                                 alt="Ilustrasi petugas komunikasi Basarnas berseragam Pakaian Dinas Harian oranye di ruang komando dengan banyak monitor"
                                 width="1200" height="900"
                                 fetchpriority="low"
                                 loading="lazy"
                                 class="aspect-[4/3] w-full object-cover object-center lg:aspect-auto lg:h-full lg:min-h-[430px]">
                            <div class="pointer-events-none absolute left-3 top-3 z-10 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-[#0B192C]/85 px-2.5 py-1 shadow-md backdrop-blur-sm">
                                <?php if (!empty($hasLogo)): ?>
                                    <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                                         alt="" aria-hidden="true" width="22" height="22"
                                         class="h-5 w-5 shrink-0 object-contain">
                                <?php endif; ?>
                                <span class="text-[11px] font-extrabold tracking-wider text-white">BASARNAS</span>
                            </div>
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/90 via-[#0B192C]/55 to-transparent px-4 pb-3 pt-8 text-white">
                                <p class="truncate text-xs font-semibold">Komunikasi &amp; Siaga &mdash; Pakaian Dinas Harian</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-start p-4 sm:p-5 lg:col-span-6 lg:justify-center lg:p-6">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white sm:text-xl">
                                    Statistik Umum Kepegawaian
                                </h2>
                                <span class="shrink-0 rounded-full bg-slate-900 px-2.5 py-0.5 text-xs font-bold tabular-nums text-white dark:bg-orange-600">
                                    <?= $totalPegawai ?> pegawai
                                </span>
                            </div>

                            <div class="mt-3 space-y-2">
                                <!-- Row 1: Golongan IV & PPPK -->
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <?php $gol4 = is_array($golonganDetail['IV'] ?? null) ? $golonganDetail['IV'] : ['count' => 0, 'pct' => 0.0, 'ranks' => []]; ?>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/90 p-2 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="mb-1 flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-slate-800 dark:text-slate-100">Golongan IV</span>
                                            <span class="tabular-nums text-slate-600 dark:text-slate-300"><strong><?= (int) ($gol4['count'] ?? 0) ?></strong> (<?= number_format((float) ($gol4['pct'] ?? 0), 1, ',', '.') ?>%)</span>
                                        </div>
                                        <?php foreach (($gol4['ranks'] ?? []) as $rk): ?>
                                            <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900"
                                                 title="<?= SecurityHelper::e((string) $rk['pangkat'] . ' (' . $rk['code'] . ')') ?>">
                                                <?php if (!empty($rk['svg'])): ?>
                                                    <img src="<?= SecurityHelper::e(AppUrlHelper::asset((string) $rk['svg'])) ?>"
                                                         alt="Tanda pangkat <?= SecurityHelper::e((string) $rk['pangkat'] . ' ' . $rk['code']) ?>"
                                                         width="21" height="36"
                                                         class="h-9 w-auto shrink-0 object-contain">
                                                <?php endif; ?>
                                                <div class="flex min-w-0 flex-1 items-center justify-between gap-2">
                                                    <span class="truncate text-xs font-bold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) $rk['code']) ?> &middot; <?= SecurityHelper::e((string) $rk['pangkat']) ?></span>
                                                    <span class="shrink-0 text-sm font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) $rk['count'] ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="rounded-xl border border-orange-200/80 bg-orange-50/50 p-2 dark:border-orange-500/30 dark:bg-orange-500/10">
                                        <div class="mb-1 flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-orange-900 dark:text-orange-200">PPPK</span>
                                            <span class="tabular-nums text-orange-800 dark:text-orange-300"><strong><?= $pppkTotal ?></strong> (<?= number_format($pppkPct, 1, ',', '.') ?>%)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <div class="rounded-lg border border-orange-200/70 bg-white px-2 py-1 dark:border-orange-500/30 dark:bg-slate-900">
                                                <div class="truncate text-[10px] text-slate-500 dark:text-slate-400">Penuh Waktu (V)</div>
                                                <div class="text-sm font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalPppkPenuh ?></div>
                                            </div>
                                            <div class="rounded-lg border border-orange-200/70 bg-white px-2 py-1 dark:border-orange-500/30 dark:bg-slate-900">
                                                <div class="truncate text-[10px] text-slate-500 dark:text-slate-400">Paruh Waktu</div>
                                                <div class="text-sm font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalPppkParuh ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 2 & 3: Golongan III and Golongan II (Official Rank SVGs, zero truncation) -->
                                <?php foreach (['III', 'II'] as $grpKey): ?>
                                    <?php $grp = is_array($golonganDetail[$grpKey] ?? null) ? $golonganDetail[$grpKey] : ['label' => 'Golongan ' . $grpKey, 'count' => 0, 'pct' => 0.0, 'ranks' => []]; ?>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/90 p-2 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="mb-1 flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) $grp['label']) ?></span>
                                            <span class="tabular-nums text-slate-600 dark:text-slate-300"><strong><?= (int) ($grp['count'] ?? 0) ?></strong> (<?= number_format((float) ($grp['pct'] ?? 0), 1, ',', '.') ?>%)</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-4">
                                            <?php foreach (($grp['ranks'] ?? []) as $rk): ?>
                                                <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900"
                                                     title="<?= SecurityHelper::e((string) $rk['pangkat'] . ' (' . $rk['code'] . ')') ?>">
                                                    <?php if (!empty($rk['svg'])): ?>
                                                        <img src="<?= SecurityHelper::e(AppUrlHelper::asset((string) $rk['svg'])) ?>"
                                                             alt="Tanda pangkat <?= SecurityHelper::e((string) $rk['pangkat'] . ' ' . $rk['code']) ?>"
                                                             width="21" height="36"
                                                             class="h-9 w-auto shrink-0 object-contain">
                                                    <?php endif; ?>
                                                    <div class="min-w-0 leading-tight">
                                                        <div class="text-[11px] font-bold text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) $rk['code']) ?></div>
                                                        <div class="text-sm font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) $rk['count'] ?></div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <!-- Row 4: Compact 2x2 Unit Kerja -->
                                <ul class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <?php foreach ($unitRows as $ur): ?>
                                        <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs dark:border-slate-800 dark:bg-slate-800/60">
                                            <span class="truncate font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($ur['label'] ?? '-')) ?></span>
                                            <span class="shrink-0 tabular-nums text-slate-700 dark:text-slate-200">
                                                <strong><?= (int) ($ur['count'] ?? 0) ?></strong> (<?= number_format((float) ($ur['pct'] ?? 0), 1, ',', '.') ?>%)
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- SLIDES 4..9: Dedicated Visual Slide per Job Group -->
                <?php foreach ($jabatanSlides as $jIdx => $js): ?>
                    <?php
                        $slideNo = 4 + $jIdx;
                        $jsTitle = (string) ($js['title'] ?? 'Formasi Jabatan');
                        $jsImage = (string) ($js['image'] ?? 'images/portal/portal-sdm-pegawai.webp');
                        $jsAlt = (string) ($js['image_alt'] ?? $jsTitle);
                        $jsUniform = (string) ($js['uniform_label'] ?? 'Pakaian Dinas Resmi Basarnas');
                        $jsCount = (int) ($js['count'] ?? 0);
                        $jsPct = (float) ($js['pct'] ?? 0.0);
                        $jsItems = is_array($js['items'] ?? null) ? $js['items'] : [];
                        $jsKelas = is_array($js['kelas_summary'] ?? null) ? $js['kelas_summary'] : [];
                        $useTwoCols = count($jsItems) > 8;
                        $jsKey = (string) ($js['key'] ?? '');
                        $imgObjPos = ($jsKey === 'jf_penata_kelola_pp') ? 'object-[35%_center]' : 'object-center';
                    ?>
                    <article class="portal-slide"
                             role="group"
                             aria-roledescription="slide"
                             aria-label="<?= $slideNo ?> dari <?= $totalSlides ?>"
                             data-slide-title="<?= SecurityHelper::e($jsTitle) ?>"
                             data-marker-name="Slide <?= $slideNo ?>: <?= SecurityHelper::e($jsTitle) ?>">
                        <div class="grid h-full grid-cols-1 grid-rows-[auto_1fr] lg:grid-cols-12 lg:grid-rows-1">
                            <figure class="portal-media relative bg-slate-900 lg:col-span-6 lg:h-full">
                                <img src="<?= SecurityHelper::e(AppUrlHelper::asset($jsImage)) ?>"
                                     alt="<?= SecurityHelper::e($jsAlt) ?>"
                                     width="1200" height="900"
                                     fetchpriority="low"
                                     loading="lazy"
                                     class="aspect-[4/3] w-full object-cover <?= $imgObjPos ?> lg:aspect-auto lg:h-full lg:min-h-[430px]">
                                <div class="pointer-events-none absolute left-3 top-3 z-10 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-[#0B192C]/85 px-2.5 py-1 shadow-md backdrop-blur-sm">
                                    <?php if (!empty($hasLogo)): ?>
                                        <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                                             alt="" aria-hidden="true" width="22" height="22"
                                             class="h-5 w-5 shrink-0 object-contain">
                                    <?php endif; ?>
                                    <span class="text-[11px] font-extrabold tracking-wider text-white">BASARNAS</span>
                                </div>
                                <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/90 via-[#0B192C]/55 to-transparent px-4 pb-3 pt-8 text-white">
                                    <p class="truncate text-xs font-semibold"><?= SecurityHelper::e($jsUniform) ?></p>
                                </figcaption>
                            </figure>

                            <div class="flex flex-col justify-start p-4 sm:p-5 lg:col-span-6 lg:justify-center lg:p-6">
                                <div class="flex items-start justify-between gap-2">
                                    <h2 class="text-lg font-bold leading-snug text-slate-900 dark:text-white sm:text-xl">
                                        <?= SecurityHelper::e($jsTitle) ?>
                                    </h2>
                                    <span class="inline-flex shrink-0 items-center rounded-full bg-slate-900 px-2.5 py-0.5 text-xs font-bold tabular-nums text-white dark:bg-orange-600">
                                        <?= $jsCount ?> pegawai (<?= number_format($jsPct, 1, ',', '.') ?>%)
                                    </span>
                                </div>

                                <?php if ($jsKelas !== []): ?>
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <?php foreach ($jsKelas as $kl): ?>
                                            <span class="inline-flex items-center gap-1 rounded-md border border-orange-200 bg-orange-50 px-2 py-0.5 font-medium text-orange-800 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300">
                                                <span><?= SecurityHelper::e((string) ($kl['label'] ?? '')) ?></span>
                                                <strong class="tabular-nums"><?= (int) ($kl['count'] ?? 0) ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($jsKey === 'struktural' && $kepalaKantor !== null): ?>
                                    <div class="mt-3" aria-label="Struktur Organisasi Unsur Pimpinan">
                                        <!-- Level 1: Kepala Kantor (Fungsi Komando — Lis Merah) -->
                                        <div class="mx-auto max-w-sm rounded-xl border-2 border-red-600/70 bg-gradient-to-br from-orange-50/60 to-white p-2.5 shadow-sm dark:border-red-500/70 dark:from-slate-800 dark:to-slate-900">
                                            <div class="flex items-center gap-3">
                                                <?php if (!empty($kepalaKantor['rank_svg'])): ?>
                                                    <img src="<?= SecurityHelper::e(AppUrlHelper::asset((string) $kepalaKantor['rank_svg'])) ?>"
                                                         alt="Tanda pangkat komando <?= SecurityHelper::e((string) $kepalaKantor['pangkat_golongan']) ?>"
                                                         width="28" height="48"
                                                         class="h-12 w-auto shrink-0 object-contain">
                                                <?php endif; ?>
                                                <div class="min-w-0 leading-snug">
                                                    <div class="text-[10px] font-bold uppercase tracking-wide text-red-700 dark:text-red-400">
                                                        <?= SecurityHelper::e((string) ($kepalaKantor['jabatan'] ?? '')) ?>
                                                    </div>
                                                    <div class="mt-0.5 text-sm font-extrabold text-slate-900 dark:text-white">
                                                        <?= SecurityHelper::e((string) ($kepalaKantor['nama'] ?? '')) ?>
                                                    </div>
                                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                                        <?= SecurityHelper::e((string) ($kepalaKantor['pangkat_golongan'] ?? '')) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Org Chart Connectors -->
                                        <div class="flex justify-center sm:hidden" aria-hidden="true">
                                            <div class="h-3 w-0.5 bg-slate-300 dark:bg-slate-600"></div>
                                        </div>
                                        <div class="hidden sm:block" aria-hidden="true">
                                            <div class="mx-auto h-3.5 w-0.5 bg-slate-300 dark:bg-slate-600"></div>
                                            <div class="mx-auto grid w-full grid-cols-3">
                                                <div class="relative h-3.5">
                                                    <div class="absolute right-0 top-0 h-0.5 w-1/2 bg-slate-300 dark:bg-slate-600"></div>
                                                    <div class="mx-auto h-full w-0.5 bg-slate-300 dark:bg-slate-600"></div>
                                                </div>
                                                <div class="relative h-3.5">
                                                    <div class="absolute inset-x-0 top-0 h-0.5 bg-slate-300 dark:bg-slate-600"></div>
                                                    <div class="mx-auto h-full w-0.5 bg-slate-300 dark:bg-slate-600"></div>
                                                </div>
                                                <div class="relative h-3.5">
                                                    <div class="absolute left-0 top-0 h-0.5 w-1/2 bg-slate-300 dark:bg-slate-600"></div>
                                                    <div class="mx-auto h-full w-0.5 bg-slate-300 dark:bg-slate-600"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Level 2: Kepala Subbagian & Kepala Seksi (Lis Kuning) -->
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <?php foreach ($pejabatBawah as $pb): ?>
                                                <div class="flex flex-col justify-between rounded-xl border border-amber-400/80 bg-slate-50 p-2.5 dark:border-amber-500/50 dark:bg-slate-800/70">
                                                    <div class="flex items-start gap-2">
                                                        <?php if (!empty($pb['rank_svg'])): ?>
                                                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset((string) $pb['rank_svg'])) ?>"
                                                                 alt="Tanda pangkat struktural <?= SecurityHelper::e((string) $pb['pangkat_golongan']) ?>"
                                                                 width="23" height="40"
                                                                 class="h-10 w-auto shrink-0 object-contain">
                                                        <?php endif; ?>
                                                        <div class="min-w-0 text-[10px] font-bold leading-snug text-amber-800 dark:text-amber-300">
                                                            <?= SecurityHelper::e((string) ($pb['jabatan'] ?? '')) ?>
                                                        </div>
                                                    </div>
                                                    <div class="mt-2 border-t border-slate-200 pt-1.5 dark:border-slate-700">
                                                        <div class="text-xs font-extrabold leading-tight text-slate-900 dark:text-white">
                                                            <?= SecurityHelper::e((string) ($pb['nama'] ?? '')) ?>
                                                        </div>
                                                        <div class="text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                                            <?= SecurityHelper::e((string) ($pb['pangkat_golongan'] ?? '')) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            <span class="font-semibold text-red-700 dark:text-red-400">Lis merah:</span> fungsi komando &middot;
                                            <span class="font-semibold text-amber-700 dark:text-amber-400">Lis kuning:</span> struktural
                                        </p>
                                    </div>
                                <?php elseif ($useTwoCols): ?>
                                    <ul class="mt-2.5 grid grid-cols-1 gap-x-3 gap-y-0.5 sm:grid-cols-2">
                                        <?php foreach ($jsItems as $it): ?>
                                            <li class="flex items-center justify-between gap-2 border-b border-slate-100 py-1 text-[11px] dark:border-slate-800">
                                                <span class="truncate text-slate-700 dark:text-slate-200" title="<?= SecurityHelper::e((string) ($it['jabatan'] ?? '')) ?>">
                                                    <?= SecurityHelper::e((string) ($it['jabatan'] ?? '')) ?>
                                                </span>
                                                <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 font-bold tabular-nums text-slate-900 dark:bg-slate-800 dark:text-white">
                                                    <?= (int) ($it['count'] ?? 0) ?>
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <ul class="mt-4 space-y-2">
                                        <?php foreach ($jsItems as $it): ?>
                                            <?php $pGroup = max(0.0, min(100.0, (float) ($it['pct_in_group'] ?? 0))); ?>
                                            <li class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 dark:border-slate-800 dark:bg-slate-800/60">
                                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 sm:text-sm">
                                                    <?= SecurityHelper::e((string) ($it['jabatan'] ?? '')) ?>
                                                </span>
                                                <span class="flex shrink-0 items-center gap-2">
                                                    <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-500 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-700">
                                                        <?= number_format($pGroup, 1, ',', '.') ?>%
                                                    </span>
                                                    <span class="text-sm font-extrabold tabular-nums text-slate-900 dark:text-white">
                                                        <?= (int) ($it['count'] ?? 0) ?> orang
                                                    </span>
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Live Status Announcement Region (polite, updated on user-initiated changes only) -->
            <p id="portalSlideStatus" class="sr-only" role="status" aria-live="polite"></p>

            <!-- Carousel Marker Navigation -->
            <nav class="portal-carousel-markers flex-wrap border-t border-slate-200 bg-slate-50/70 px-4 py-2 dark:border-slate-800 dark:bg-slate-900/80"
                 aria-label="Pilih slide informasi">
                <?php foreach ($slideMeta as $idx => $meta): ?>
                    <button type="button"
                            class="portal-marker"
                            data-slide-target="<?= $idx ?>"
                            aria-label="Slide <?= $idx + 1 ?> dari <?= $totalSlides ?>: <?= SecurityHelper::e($meta['title']) ?>"
                            <?= $idx === 0 ? 'aria-current="true"' : '' ?>>
                        <span class="portal-marker-pill" aria-hidden="true"></span>
                    </button>
                <?php endforeach; ?>
            </nav>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white/70 py-2.5 text-center text-[11px] text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
        &copy; <?= date('Y') ?> <span class="font-semibold text-slate-700 dark:text-slate-300"><?= SecurityHelper::e($appName) ?></span> &mdash; <?= SecurityHelper::e($unitKerja) ?>
    </footer>
</div>

<!-- Refined Native <dialog> Login Modal -->
<dialog id="loginDialog"
        data-auto-open="<?= ($autoOpen || $errText !== '') ? '1' : '0' ?>"
        aria-labelledby="loginDialogTitle"
        class="w-[calc(100%-2rem)] max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="h-1 w-full bg-orange-600" aria-hidden="true"></div>
    <div class="relative p-6">
        <button type="button"
                id="btnCloseLogin"
                aria-label="Tutup jendela login"
                class="absolute right-3 top-3 inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600 dark:hover:bg-slate-800 dark:hover:text-slate-200">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <div class="mb-5 text-center">
            <?php if (!empty($hasLogo)): ?>
                <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                     alt="Logo <?= SecurityHelper::e($appName) ?>"
                     width="48" height="48"
                     class="mx-auto mb-2.5 h-12 w-12 object-contain">
            <?php endif; ?>
            <h2 id="loginDialogTitle" class="text-lg font-bold text-slate-900 dark:text-white">Masuk E-SAR</h2>
            <p class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($unitKerja) ?></p>
        </div>

        <?php if ($errText !== ''): ?>
            <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <?= SecurityHelper::e($errText) ?>
            </div>
        <?php endif; ?>

        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cek_login')) ?>" method="POST" autocomplete="off" class="space-y-3.5">
            <?= CsrfHelper::field() ?>

            <div>
                <label for="login_username" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Username</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="login_username"
                           name="username"
                           required
                           autocomplete="username"
                           placeholder="Masukkan username"
                           class="w-full rounded-xl border border-slate-300 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder-slate-400 transition focus:border-orange-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500">
                </div>
            </div>

            <div>
                <label for="login_password" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Password</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </span>
                    <input type="password"
                           id="login_password"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan password"
                           class="w-full rounded-xl border border-slate-300 bg-slate-50 py-2.5 pl-10 pr-11 text-sm text-slate-900 placeholder-slate-400 transition focus:border-orange-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500">
                    <button type="button"
                            id="btnTogglePassword"
                            aria-label="Tampilkan password"
                            class="absolute right-1.5 top-1/2 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-orange-600 dark:hover:text-slate-200">
                        <svg id="eyeIconShow" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eyeIconHide" class="hidden h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-orange-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500">
                Masuk
            </button>
        </form>
    </div>
</dialog>
