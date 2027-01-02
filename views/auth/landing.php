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
$golonganRows = is_array($peg['golongan_rows'] ?? null) ? $peg['golongan_rows'] : [];
$unitRows = is_array($peg['unit_rows'] ?? null) ? $peg['unit_rows'] : [];

$jab = is_array($info['jabatan'] ?? null) ? $info['jabatan'] : [];
$totalJabatanUnik = (int) ($jab['total_jabatan_unik'] ?? 0);
$jabGroups = is_array($jab['groups'] ?? null) ? $jab['groups'] : [];
$pranataJenjang = is_array($jab['pranata_jenjang'] ?? null) ? $jab['pranata_jenjang'] : [];
$topJabatan = is_array($jab['top_jabatan'] ?? null) ? $jab['top_jabatan'] : [];
$lainnyaCount = (int) ($jab['lainnya_count'] ?? 0);
$lainnyaJenisCount = (int) ($jab['lainnya_jenis_count'] ?? 0);

$todayWita = (string) ($info['today_wita'] ?? date('Y-m-d'));
$yearWita = (int) ($info['year_wita'] ?? (int) date('Y'));
$todayFormatted = DateHelper::formatIndo($todayWita);

$opsSummaryValue = $opsConnected ? ($opsActiveCount > 0 ? $opsActiveCount . ' aktif' : 'Siaga 24/7') : 'Siaga 24/7';
$opsSummarySub = $opsConnected
    ? ((int) ($opsStats['total'] ?? 0) . ' operasi tercatat')
    : 'Status QR-SAR';

$slideMeta = [
    ['short' => 'Operasi SAR', 'title' => 'Operasi SAR Aktif'],
    ['short' => 'Kesiapan & Cuti', 'title' => 'Informasi Cuti & Kesiapsiagaan'],
    ['short' => 'Kepegawaian', 'title' => 'Statistik Umum Kepegawaian'],
    ['short' => 'Formasi Jabatan', 'title' => 'Komposisi & Jumlah per Jabatan'],
];
?>
<div class="flex min-h-screen flex-col bg-slate-100 dark:bg-slate-950">
    <!-- Top Bar -->
    <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <?php if (!empty($hasLogo)): ?>
                    <img src="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=asset&type=logo')) ?>"
                         alt="Logo <?= SecurityHelper::e($appName) ?>"
                         width="40" height="40"
                         class="h-10 w-10 shrink-0 object-contain">
                <?php else: ?>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-700 text-white shadow-sm">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="truncate text-sm font-bold text-slate-900 dark:text-white sm:text-base"><?= SecurityHelper::e($appName) ?></div>
                    <div class="truncate text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($unitKerja) ?></div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <time id="portalWitaClock"
                      datetime="<?= SecurityHelper::e($todayWita) ?>"
                      class="hidden rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold tabular-nums text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:inline-flex">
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
                        class="inline-flex h-9 items-center gap-2 rounded-full bg-orange-700 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 sm:px-5 sm:text-sm">
                    <span>Masuk Sistem</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <main id="app-main" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
        <!-- Intro Strip -->
        <div class="mb-5 flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    Papan Informasi Publik
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    <?= SecurityHelper::e($instansi) ?> &mdash; data ringkas operasional dan kepegawaian tanpa informasi pribadi.
                </p>
            </div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                Diperbarui <?= SecurityHelper::e($todayFormatted) ?> (WITA)
            </p>
        </div>

        <!-- Dynamic Showcase Carousel -->
        <section id="portalShowcase"
                 class="portal-carousel overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900"
                 aria-roledescription="carousel"
                 aria-label="Papan Informasi Publik Kantor SAR Kendari">

            <!-- Controls row BEFORE track in DOM order (accessibility & keyboard flow) -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/90 sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span id="portalSlideCounter"
                          class="inline-flex h-6 items-center rounded-md bg-slate-900 px-2 text-xs font-bold tabular-nums text-white dark:bg-orange-600">
                        1 / 4
                    </span>
                    <span id="portalSlideHeading" class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                        Operasi SAR Aktif
                    </span>
                </div>

                <div class="flex items-center gap-1.5">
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
                            class="portal-ctrl-btn gap-1.5 px-3 text-xs font-semibold">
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
            <div class="h-1 w-full overflow-hidden bg-slate-200/70 dark:bg-slate-800" aria-hidden="true">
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
                         aria-label="1 dari 4"
                         data-slide-title="Operasi SAR Aktif"
                         data-marker-name="Slide 1: Operasi SAR Aktif">
                    <div class="grid h-full grid-cols-1 lg:grid-cols-12">
                        <figure class="portal-media relative h-full lg:col-span-5">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-ops-sar.webp')) ?>"
                                 alt="Ilustrasi kapal patroli pencarian dan pertolongan di perairan Sulawesi"
                                 width="1200" height="900"
                                 fetchpriority="high"
                                 class="h-60 w-full object-cover sm:h-72 lg:h-full lg:min-h-[460px]">
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/95 via-[#0B192C]/70 to-transparent px-5 pb-5 pt-12 text-white">
                                <p class="text-xs font-medium text-orange-200">Pemantauan QR-SAR</p>
                                <p class="mt-0.5 text-sm font-semibold">Kesiapsiagaan Operasi Pencarian &amp; Pertolongan</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-between p-5 sm:p-7 lg:col-span-7">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-xl font-bold text-slate-900 dark:text-white sm:text-2xl">
                                        Operasi SAR Aktif
                                    </h2>
                                    <?php if ($opsConnected && $opsActiveCount > 0): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-orange-300 bg-orange-50 px-3 py-1 text-xs font-bold text-orange-800 dark:border-orange-500/40 dark:bg-orange-500/15 dark:text-orange-300">
                                            <span class="h-2 w-2 rounded-full bg-orange-600"></span>
                                            <?= $opsActiveCount ?> operasi berjalan
                                        </span>
                                    <?php elseif ($opsConnected): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                            Tidak ada operasi aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            Siaga rutin 24 jam
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                    Ringkasan status operasi pencarian dan pertolongan yang terintegrasi dari aplikasi QR-SAR tanpa data pribadi pelapor atau korban.
                                </p>

                                <?php if ($opsConnected && $opsActiveList !== []): ?>
                                    <ul class="mt-5 space-y-3">
                                        <?php foreach ($opsActiveList as $op): ?>
                                            <li class="rounded-xl border border-slate-200 border-l-4 border-l-orange-600 bg-slate-50/80 p-3.5 dark:border-slate-800 dark:border-l-orange-500 dark:bg-slate-800/60">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="rounded bg-orange-100 px-2 py-0.5 text-[11px] font-semibold text-orange-800 dark:bg-orange-500/20 dark:text-orange-300">
                                                        <?= SecurityHelper::e((string) ($op['jenis_kejadian'] ?? 'Operasi SAR')) ?>
                                                    </span>
                                                    <span class="text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300">
                                                        Hari ke-<?= (int) ($op['hari_ke'] ?? 1) ?>
                                                    </span>
                                                </div>
                                                <div class="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">
                                                    <?= SecurityHelper::e((string) ($op['nama_operasi'] ?? 'Operasi SAR')) ?>
                                                </div>
                                                <div class="mt-1 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                                                    <span class="truncate"><?= SecurityHelper::e((string) ($op['lokasi_kejadian'] ?? '-')) ?></span>
                                                    <span class="shrink-0 font-semibold tabular-nums text-slate-700 dark:text-slate-300">
                                                        S: <?= (int) ($op['korban_s'] ?? 0) ?> / DP: <?= (int) ($op['korban_dp'] ?? 0) ?> / MD: <?= (int) ($op['korban_md'] ?? 0) ?>
                                                    </span>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php elseif ($opsConnected): ?>
                                    <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                                                    Situasi wilayah kerja dalam kondisi siaga terkendali
                                                </p>
                                                <p class="mt-1 text-xs leading-relaxed text-emerald-800 dark:text-emerald-300/90">
                                                    Saat ini tidak ada operasi SAR berstatus aktif di QR-SAR. Personil dan alat utama tetap bersiaga 24 jam melalui layanan darurat 115.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                                            <div class="text-xs text-slate-500 dark:text-slate-400">Operasi tercatat</div>
                                            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) ($opsStats['total'] ?? 0) ?></div>
                                        </div>
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                                            <div class="text-xs text-slate-500 dark:text-slate-400">Selesai / ditutup</div>
                                            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) ($opsStats['closed'] ?? 0) ?></div>
                                        </div>
                                        <div class="col-span-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60 sm:col-span-1">
                                            <div class="text-xs text-slate-500 dark:text-slate-400">Korban selamat</div>
                                            <div class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400"><?= (int) ($opsStats['korban_selamat'] ?? 0) ?></div>
                                        </div>
                                    </div>

                                    <?php if ($opsByJenis !== []): ?>
                                        <div class="mt-4">
                                            <p class="mb-2 text-xs font-semibold text-slate-600 dark:text-slate-400">Distribusi jenis kejadian tercatat</p>
                                            <div class="flex flex-wrap gap-2">
                                                <?php foreach ($opsByJenis as $jr): ?>
                                                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                        <span><?= SecurityHelper::e((string) ($jr['jenis'] ?? 'Lainnya')) ?></span>
                                                        <strong class="tabular-nums text-slate-900 dark:text-white"><?= (int) ($jr['count'] ?? 0) ?></strong>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-800/60">
                                        <p class="text-sm font-bold text-slate-900 dark:text-white">
                                            Kesiapsiagaan Operasi SAR 24 Jam
                                        </p>
                                        <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                                            Ringkasan operasi aktif QR-SAR sedang menunggu koneksi baca-saja ke basis data QR-SAR pada lingkungan ini. Hubungi layanan darurat nasional <strong>115</strong> untuk pelaporan kejadian SAR.
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3.5 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                <span>Layanan darurat Basarnas: <strong class="text-slate-800 dark:text-slate-200">115</strong></span>
                                <span>Sumber: QR-SAR (ringkasan agregat)</span>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- SLIDE 2: Informasi Cuti & Kesiapsiagaan (100% Agregat Tanpa Nama) -->
                <article class="portal-slide"
                         role="group"
                         aria-roledescription="slide"
                         aria-label="2 dari 4"
                         data-slide-title="Informasi Cuti &amp; Kesiapsiagaan"
                         data-marker-name="Slide 2: Informasi Cuti dan Kesiapsiagaan">
                    <div class="grid h-full grid-cols-1 lg:grid-cols-12">
                        <figure class="portal-media relative h-full lg:col-span-5">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-cuti-siaga.webp')) ?>"
                                 alt="Ilustrasi ruang kesiapsiagaan kantor pencarian dan pertolongan"
                                 width="1200" height="900"
                                 fetchpriority="low"
                                 loading="lazy"
                                 class="h-60 w-full object-cover sm:h-72 lg:h-full lg:min-h-[460px]">
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/95 via-[#0B192C]/70 to-transparent px-5 pb-5 pt-12 text-white">
                                <p class="text-xs font-medium text-orange-200">Kesiapan Personil</p>
                                <p class="mt-0.5 text-sm font-semibold">Rekapitulasi Cuti Tanpa Identitas Pribadi</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-between p-5 sm:p-7 lg:col-span-7">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-xl font-bold text-slate-900 dark:text-white sm:text-2xl">
                                        Informasi Cuti &amp; Kesiapsiagaan
                                    </h2>
                                    <span class="rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-bold tabular-nums text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        <?= number_format($persenAktif, 1, ',', '.') ?>% siap bertugas
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                    Persentase dan jumlah personil berdasarkan persetujuan cuti per <?= SecurityHelper::e($todayFormatted) ?>, tanpa menampilkan nama pegawai.
                                </p>

                                <div class="mt-5">
                                    <div class="mb-1.5 flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        <span>Rasio personil aktif bertugas</span>
                                        <span class="tabular-nums"><?= $aktifBertugas ?> dari <?= $totalPegawai ?> pegawai</span>
                                    </div>
                                    <div class="h-3 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                                        <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-500"
                                             style="width: <?= max(0, min(100, $persenAktif)) ?>%"></div>
                                    </div>
                                </div>

                                <div class="mt-5 grid grid-cols-3 gap-3">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-xs text-slate-500 dark:text-slate-400">Aktif bertugas</div>
                                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400"><?= $aktifBertugas ?></div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-xs text-slate-500 dark:text-slate-400">Cuti hari ini</div>
                                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-amber-700 dark:text-amber-400"><?= $cutiHariIniCount ?></div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-xs text-slate-500 dark:text-slate-400">7 hari ke depan</div>
                                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $terjadwal7 ?></div>
                                    </div>
                                </div>

                                <?php if ($cutiHariIniCount > 0): ?>
                                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <p class="mb-2 text-xs font-semibold text-slate-600 dark:text-slate-400">Berdasarkan jenis cuti</p>
                                            <ul class="space-y-1.5">
                                                <?php foreach ($cutiByJenis as $cj): ?>
                                                    <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs dark:bg-slate-800/60">
                                                        <span class="truncate text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($cj['label'] ?? 'Cuti')) ?></span>
                                                        <strong class="ml-2 shrink-0 tabular-nums text-slate-900 dark:text-white"><?= (int) ($cj['count'] ?? 0) ?></strong>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                        <div>
                                            <p class="mb-2 text-xs font-semibold text-slate-600 dark:text-slate-400">Berdasarkan unit kerja</p>
                                            <ul class="space-y-1.5">
                                                <?php foreach ($cutiByUnit as $cu): ?>
                                                    <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs dark:bg-slate-800/60">
                                                        <span class="truncate text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($cu['label'] ?? 'Unit')) ?></span>
                                                        <strong class="ml-2 shrink-0 tabular-nums text-slate-900 dark:text-white"><?= (int) ($cu['count'] ?? 0) ?></strong>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/60">
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white">
                                            Seluruh personil terjadwal aktif bertugas hari ini
                                        </p>
                                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                            Tidak ada cuti disetujui yang sedang berlangsung pada tanggal ini. Total cuti disetujui tahun <?= $yearWita ?>: <strong class="tabular-nums text-slate-900 dark:text-white"><?= $disetujuiTahun ?></strong> pengajuan.
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3.5 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                <span>Total disetujui tahun <?= $yearWita ?>: <strong class="tabular-nums text-slate-800 dark:text-slate-200"><?= $disetujuiTahun ?></strong></span>
                                <span>Privasi terjaga: data agregat tanpa nama</span>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- SLIDE 3: Statistik Umum Kepegawaian -->
                <article class="portal-slide"
                         role="group"
                         aria-roledescription="slide"
                         aria-label="3 dari 4"
                         data-slide-title="Statistik Umum Kepegawaian"
                         data-marker-name="Slide 3: Statistik Umum Kepegawaian">
                    <div class="grid h-full grid-cols-1 lg:grid-cols-12">
                        <figure class="portal-media relative h-full lg:col-span-5">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-sdm-pegawai.webp')) ?>"
                                 alt="Ilustrasi kolaborasi personil pencarian dan pertolongan di halaman kantor pesisir"
                                 width="1200" height="900"
                                 fetchpriority="low"
                                 loading="lazy"
                                 class="h-60 w-full object-cover sm:h-72 lg:h-full lg:min-h-[460px]">
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/95 via-[#0B192C]/70 to-transparent px-5 pb-5 pt-12 text-white">
                                <p class="text-xs font-medium text-orange-200">Sumber Daya Manusia</p>
                                <p class="mt-0.5 text-sm font-semibold">Profil Status, Golongan &amp; Unit Kerja</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-between p-5 sm:p-7 lg:col-span-7">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-xl font-bold text-slate-900 dark:text-white sm:text-2xl">
                                        Statistik Umum Kepegawaian
                                    </h2>
                                    <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-bold tabular-nums text-white dark:bg-slate-700">
                                        <?= $totalPegawai ?> pegawai
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                    Sebaran status kepegawaian, golongan ruang, dan penempatan unit kerja Kantor SAR Kendari secara agregat.
                                </p>

                                <div class="mt-4 grid grid-cols-3 gap-3">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-xs text-slate-500 dark:text-slate-400">PNS</div>
                                        <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalPns ?></div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-xs text-slate-500 dark:text-slate-400">PPPK Penuh</div>
                                        <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalPppkPenuh ?></div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                                        <div class="text-xs text-slate-500 dark:text-slate-400">PPPK Paruh</div>
                                        <div class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalPppkParuh ?></div>
                                    </div>
                                </div>

                                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                                    <div>
                                        <p class="mb-2.5 text-xs font-semibold text-slate-600 dark:text-slate-400">Sebaran golongan &amp; status</p>
                                        <div class="space-y-2.5">
                                            <?php foreach ($golonganRows as $gr): ?>
                                                <?php
                                                    $gPct = max(0.0, min(100.0, (float) ($gr['pct'] ?? 0)));
                                                    $barCls = !empty($gr['is_pns']) ? 'bg-slate-800 dark:bg-sky-400' : 'bg-orange-600 dark:bg-orange-500';
                                                ?>
                                                <div>
                                                    <div class="mb-1 flex items-center justify-between text-xs">
                                                        <span class="font-medium text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($gr['label'] ?? '')) ?></span>
                                                        <span class="tabular-nums text-slate-600 dark:text-slate-300">
                                                            <strong><?= (int) ($gr['count'] ?? 0) ?></strong> (<?= number_format($gPct, 1, ',', '.') ?>%)
                                                        </span>
                                                    </div>
                                                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                                                        <div class="h-full rounded-full <?= $barCls ?>" style="width: <?= $gPct ?>%"></div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="mb-2.5 text-xs font-semibold text-slate-600 dark:text-slate-400">Sebaran per unit kerja</p>
                                        <ul class="space-y-2">
                                            <?php foreach ($unitRows as $ur): ?>
                                                <li class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-800 dark:bg-slate-800/60">
                                                    <div class="flex items-center justify-between gap-2 text-xs">
                                                        <span class="truncate font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($ur['label'] ?? '-')) ?></span>
                                                        <span class="shrink-0 tabular-nums text-slate-700 dark:text-slate-200">
                                                            <strong><?= (int) ($ur['count'] ?? 0) ?></strong> orang
                                                        </span>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3.5 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                <span>Statistik agregat resmi satker</span>
                                <span>Tanpa NIP, kontak, atau data pribadi</span>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- SLIDE 4: Komposisi & Jumlah per Jabatan -->
                <article class="portal-slide"
                         role="group"
                         aria-roledescription="slide"
                         aria-label="4 dari 4"
                         data-slide-title="Komposisi &amp; Jumlah per Jabatan"
                         data-marker-name="Slide 4: Komposisi dan Jumlah per Jabatan">
                    <div class="grid h-full grid-cols-1 lg:grid-cols-12">
                        <figure class="portal-media relative h-full lg:col-span-5">
                            <img src="<?= SecurityHelper::e(AppUrlHelper::asset('images/portal/portal-jabatan-formasi.webp')) ?>"
                                 alt="Ilustrasi perlengkapan profesi pencarian dan pertolongan darat, laut, dan komunikasi"
                                 width="1200" height="900"
                                 fetchpriority="low"
                                 loading="lazy"
                                 class="h-60 w-full object-cover sm:h-72 lg:h-full lg:min-h-[460px]">
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0B192C]/95 via-[#0B192C]/70 to-transparent px-5 pb-5 pt-12 text-white">
                                <p class="text-xs font-medium text-orange-200">Formasi Keahlian</p>
                                <p class="mt-0.5 text-sm font-semibold">Kelompok &amp; Rincian Jumlah Jabatan</p>
                            </figcaption>
                        </figure>

                        <div class="flex flex-col justify-between p-5 sm:p-7 lg:col-span-7">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-xl font-bold text-slate-900 dark:text-white sm:text-2xl">
                                        Komposisi &amp; Jumlah per Jabatan
                                    </h2>
                                    <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-bold tabular-nums text-white dark:bg-slate-700">
                                        <?= $totalJabatanUnik ?> jenis jabatan
                                    </span>
                                </div>

                                <?php if ($jabGroups !== []): ?>
                                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                        <?php foreach ($jabGroups as $jg): ?>
                                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-800/60">
                                                <div class="line-clamp-1 text-[11px] font-medium text-slate-500 dark:text-slate-400" title="<?= SecurityHelper::e((string) ($jg['label'] ?? '')) ?>">
                                                    <?= SecurityHelper::e((string) ($jg['label'] ?? '')) ?>
                                                </div>
                                                <div class="mt-0.5 flex items-baseline gap-1.5">
                                                    <span class="text-lg font-extrabold tabular-nums text-slate-900 dark:text-white"><?= (int) ($jg['count'] ?? 0) ?></span>
                                                    <span class="text-[11px] tabular-nums text-slate-500 dark:text-slate-400"><?= number_format((float) ($jg['pct'] ?? 0), 1, ',', '.') ?>%</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($pranataJenjang !== []): ?>
                                    <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                                        <span class="font-semibold text-slate-600 dark:text-slate-400">Jenjang Pranata PP:</span>
                                        <?php foreach ($pranataJenjang as $pj): ?>
                                            <span class="inline-flex items-center gap-1 rounded-md border border-orange-200 bg-orange-50 px-2 py-0.5 font-medium text-orange-800 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300">
                                                <?= SecurityHelper::e((string) ($pj['label'] ?? '')) ?>
                                                <strong class="tabular-nums"><?= (int) ($pj['count'] ?? 0) ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-4">
                                    <p class="mb-2 text-xs font-semibold text-slate-600 dark:text-slate-400">Jumlah pegawai per nama jabatan</p>
                                    <ul class="grid grid-cols-1 gap-x-4 gap-y-1.5 sm:grid-cols-2">
                                        <?php foreach ($topJabatan as $tj): ?>
                                            <li class="flex items-center justify-between gap-2 border-b border-slate-100 py-1.5 text-xs dark:border-slate-800">
                                                <span class="truncate text-slate-700 dark:text-slate-200" title="<?= SecurityHelper::e((string) ($tj['jabatan'] ?? '')) ?>">
                                                    <?= SecurityHelper::e((string) ($tj['jabatan'] ?? '')) ?>
                                                </span>
                                                <span class="shrink-0 rounded bg-slate-100 px-2 py-0.5 font-bold tabular-nums text-slate-900 dark:bg-slate-800 dark:text-white">
                                                    <?= (int) ($tj['count'] ?? 0) ?>
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                        <?php if ($lainnyaCount > 0): ?>
                                            <li class="flex items-center justify-between gap-2 border-b border-slate-100 py-1.5 text-xs italic dark:border-slate-800 sm:col-span-2">
                                                <span class="text-slate-500 dark:text-slate-400">
                                                    <?= $lainnyaJenisCount ?> jabatan lainnya
                                                </span>
                                                <span class="shrink-0 rounded bg-slate-100 px-2 py-0.5 font-semibold not-italic tabular-nums text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                    <?= $lainnyaCount ?>
                                                </span>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>

                            <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3.5 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                <span>Total formasi terisi: <strong class="tabular-nums text-slate-800 dark:text-slate-200"><?= $totalPegawai ?></strong> pegawai</span>
                                <span>Rincian personal tersedia setelah login</span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Live Status Announcement Region (polite, updated on user-initiated changes only) -->
            <p id="portalSlideStatus" class="sr-only" role="status" aria-live="polite"></p>

            <!-- Carousel Marker Navigation -->
            <nav class="portal-carousel-markers border-t border-slate-200 bg-slate-50/70 px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900/80"
                 aria-label="Pilih slide informasi">
                <?php foreach ($slideMeta as $idx => $meta): ?>
                    <button type="button"
                            class="portal-marker"
                            data-slide-target="<?= $idx ?>"
                            aria-label="Slide <?= $idx + 1 ?> dari 4: <?= SecurityHelper::e($meta['title']) ?>"
                            <?= $idx === 0 ? 'aria-current="true"' : '' ?>>
                        <span class="portal-marker-pill" aria-hidden="true"></span>
                    </button>
                <?php endforeach; ?>
            </nav>
        </section>

        <!-- Quick-Jump Summary Strip -->
        <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan cepat portal">
            <button type="button"
                    data-slide-jump="0"
                    aria-current="true"
                    class="portal-jump-card">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Operasi SAR</span>
                <span class="mt-1 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white"><?= SecurityHelper::e($opsSummaryValue) ?></span>
                <span class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($opsSummarySub) ?></span>
            </button>
            <button type="button"
                    data-slide-jump="1"
                    class="portal-jump-card">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Cuti hari ini</span>
                <span class="mt-1 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $cutiHariIniCount ?> pegawai</span>
                <span class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= number_format($persenAktif, 1, ',', '.') ?>% aktif bertugas</span>
            </button>
            <button type="button"
                    data-slide-jump="2"
                    class="portal-jump-card">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Total pegawai</span>
                <span class="mt-1 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalPegawai ?> orang</span>
                <span class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= $totalPns ?> PNS, <?= $totalPppkPenuh + $totalPppkParuh ?> PPPK</span>
            </button>
            <button type="button"
                    data-slide-jump="3"
                    class="portal-jump-card">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Formasi jabatan</span>
                <span class="mt-1 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white"><?= $totalJabatanUnik ?> jabatan</span>
                <span class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= count($jabGroups) ?> kelompok utama</span>
            </button>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white/70 py-4 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
        &copy; <?= date('Y') ?> <span class="font-semibold text-slate-700 dark:text-slate-300"><?= SecurityHelper::e($appName) ?></span> &mdash; <?= SecurityHelper::e($unitKerja) ?>
    </footer>
</div>

<!-- Native <dialog> Login Modal -->
<dialog id="loginDialog"
        data-auto-open="<?= ($autoOpen || $errText !== '') ? '1' : '0' ?>"
        aria-labelledby="loginDialogTitle"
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
                     alt="Logo" width="56" height="56" class="mx-auto mb-3 h-14 w-14 object-contain">
            <?php endif; ?>
            <h2 id="loginDialogTitle" class="text-xl font-bold text-slate-900 dark:text-white">Masuk ke Sistem</h2>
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
                       class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-orange-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500">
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
                           class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 pr-11 text-sm text-slate-900 placeholder-slate-400 transition focus:border-orange-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500">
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
                    class="w-full rounded-xl bg-orange-700 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-orange-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500">
                Masuk Sekarang
            </button>
        </form>
    </div>
</dialog>
