<?php
declare(strict_types=1);

$displayName = trim((string) ($user['nama_lengkap'] ?? ''));
if ($displayName === '') {
    $displayName = (string) ($user['username'] ?? 'Pengguna');
}
$todayIndo = DateHelper::formatIndo(date('Y-m-d'));
$tahunAktif = (int) ($arsipStats['tahun'] ?? date('Y'));
$categoryStats = is_array($arsipStats['category_stats'] ?? null) ? $arsipStats['category_stats'] : [];
$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');
?>
<div class="space-y-6">
    <!-- Slim Greeting Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                Selamat datang, <?= SecurityHelper::e($displayName) ?>
            </h2>
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e($todayIndo) ?> &middot; WITA
            </span>
        </div>

        <?php if (!$isAdminUtama && $showArsip): ?>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=penomoran_surat')) ?>" class="btn-secondary text-xs">
                    + Generate Nomor
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip')) ?>" class="btn-role text-xs">
                    + Input Arsip
                </a>
            </div>
        <?php elseif (!$isAdminUtama && $showCuti): ?>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_kepegawaian')) ?>" class="btn-secondary text-xs">
                    Laporan Kepegawaian
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=rekap_cuti')) ?>" class="btn-secondary text-xs">
                    Rekap Kuota
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_cuti')) ?>" class="btn-role text-xs">
                    + Input Cuti
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isAdminUtama): ?>
        <!-- Administrator: 4 Clean Operational Pillar Cards (Zero Trivia / Zero Chart Pop-in) -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <?php if ($showArsip): ?>
                <section class="surface-card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Arsip &amp; Persuratan</h3>
                        <span class="h-2.5 w-2.5 rounded-full bg-blue-500" aria-hidden="true"></span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Arsip</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($arsipStats['total_dokumen'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Aktif / Inaktif</div>
                            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($arsipStats['aktif'] ?? 0) ?>
                                <span class="text-slate-400">/</span>
                                <span class="text-amber-600 dark:text-amber-400"><?= (int) ($arsipStats['inaktif'] ?? 0) ?></span>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Belum Diarsip</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-blue-700 tabular-nums dark:text-blue-400">
                                <?= (int) ($arsipStats['penomoran_belum'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Tahun <?= $tahunAktif ?></div>
                            <div class="mt-0.5 font-mono text-base font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($arsipStats['total_tahun'] ?? 0) ?>
                                <span class="text-[11px] font-normal text-slate-500 dark:text-slate-400">dok</span>
                            </div>
                            <div class="font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400">
                                <?= (int) ($arsipStats['signed'] ?? 0) ?> QR sah
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-4">
                        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip')) ?>"
                               class="font-semibold text-blue-700 hover:underline dark:text-blue-400">
                                + Input Arsip
                            </a>
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=surat_arsip')) ?>"
                               class="font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                                Semua Arsip &rarr;
                            </a>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($showCuti): ?>
                <section class="surface-card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Kepegawaian (Cuti)</h3>
                        <span class="h-2.5 w-2.5 rounded-full bg-teal-500" aria-hidden="true"></span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($cutiStats['total_pegawai'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Menunggu</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-amber-600 tabular-nums dark:text-amber-400">
                                <?= (int) ($cutiStats['cuti_pending'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Cuti Hari Ini</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400">
                                <?= (int) ($cutiStats['cuti_hari_ini'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Disetujui <?= $tahunAktif ?></div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($cutiStats['cuti_approved_tahun'] ?? 0) ?>
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-4">
                        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_cuti')) ?>"
                               class="font-semibold text-teal-700 hover:underline dark:text-teal-400">
                                + Input Cuti
                            </a>
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>"
                               class="font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                                Riwayat Cuti &rarr;
                            </a>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($showKeuangan): ?>
                <section class="surface-card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Keuangan (Perjalanan Dinas)</h3>
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total SPT <?= $tahunAktif ?></div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($keuanganStats['total_spt'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Dinas / Aktif</div>
                            <div class="mt-0.5 font-mono text-lg font-bold text-amber-700 tabular-nums dark:text-amber-400">
                                <?= (int) ($keuanganStats['pegawai_dinas_hari_ini'] ?? 0) ?>
                                <span class="text-slate-400">/</span>
                                <?= (int) ($keuanganStats['sppd_aktif'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="col-span-2 rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="flex items-center justify-between gap-2 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                <span>Serapan <?= $tahunAktif ?></span>
                                <?php if (!empty($keuanganStats['over_pagu'])): ?>
                                    <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Over Pagu</span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-0.5 font-mono text-lg font-bold tabular-nums <?= !empty($keuanganStats['over_pagu']) ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?>">
                                <?= SecurityHelper::e($formatRupiah((float) ($keuanganStats['total_serapan'] ?? 0))) ?>
                            </div>
                            <?php if (($keuanganStats['total_pagu'] ?? 0) > 0 && $keuanganStats['sisa_pagu'] !== null): ?>
                                <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400">
                                    Sisa pagu: <?= SecurityHelper::e($formatRupiah((float) $keuanganStats['sisa_pagu'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-auto pt-4">
                        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_form')) ?>"
                               class="font-semibold text-amber-700 hover:underline dark:text-amber-400">
                                + Input SPPD
                            </a>
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard')) ?>"
                               class="font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                                Dashboard E-SPPD &rarr;
                            </a>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (!empty($showPengadaan)): ?>
                <section class="surface-card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengadaan Barang &amp; Jasa</h3>
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Paket Aktif</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= (int) ($pengadaanStats['total_paket'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kesiapan Nomor</div>
                            <div class="mt-0.5 font-mono text-xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400">
                                <?= (int) ($pengadaanStats['rata_kesiapan'] ?? 0) ?>%
                            </div>
                        </div>
                        <div class="col-span-2 rounded-lg border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Akumulasi Nilai Kontrak</div>
                            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white">
                                <?= SecurityHelper::e($formatRupiah((float) ($pengadaanStats['total_nilai'] ?? 0))) ?>
                            </div>
                            <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400">
                                <?= (int) ($pengadaanStats['total_bernomor'] ?? 0) ?>/<?= (int) ($pengadaanStats['target_bernomor'] ?? 0) ?> nomor &middot; <?= (int) ($pengadaanStats['total_pdf'] ?? 0) ?> PDF
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-4">
                        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_form')) ?>"
                               class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                + Paket Kontrak
                            </a>
                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_dashboard')) ?>"
                               class="font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                                Dashboard Pengadaan &rarr;
                            </a>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    <?php elseif ($showArsip): ?>
        <!-- Operator Arsip: Compact 4-Cell KPI Strip -->
        <section class="kpi-strip sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan Arsip dan Persuratan">
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Arsip</div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= (int) ($arsipStats['total_dokumen'] ?? 0) ?>
                </div>
            </div>
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Aktif / Inaktif</div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= (int) ($arsipStats['aktif'] ?? 0) ?>
                    <span class="text-slate-400">/</span>
                    <span class="text-amber-600 dark:text-amber-400"><?= (int) ($arsipStats['inaktif'] ?? 0) ?></span>
                </div>
            </div>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=penomoran_surat')) ?>" class="kpi-cell block transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Nomor Belum Diarsip</div>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <span class="font-mono text-2xl font-bold text-blue-700 tabular-nums dark:text-blue-400">
                        <?= (int) ($arsipStats['penomoran_belum'] ?? 0) ?>
                    </span>
                    <span class="text-[11px] font-semibold text-blue-700 dark:text-blue-400">Buka &rarr;</span>
                </div>
            </a>
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Arsip Tahun <?= $tahunAktif ?></div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                        <?= (int) ($arsipStats['total_tahun'] ?? 0) ?>
                    </span>
                    <span class="font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                        <?= (int) ($arsipStats['signed'] ?? 0) ?> QR sah
                    </span>
                </div>
            </div>
        </section>
    <?php elseif ($showCuti): ?>
        <!-- Operator Kepegawaian: Compact 4-Cell KPI Strip -->
        <section class="kpi-strip sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan Kepegawaian dan Cuti">
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= (int) ($cutiStats['total_pegawai'] ?? 0) ?>
                </div>
            </div>
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Persetujuan</div>
                <div class="mt-1 font-mono text-2xl font-bold text-amber-600 tabular-nums dark:text-amber-400">
                    <?= (int) ($cutiStats['cuti_pending'] ?? 0) ?>
                </div>
            </div>
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Sedang Cuti Hari Ini</div>
                <div class="mt-1 font-mono text-2xl font-bold text-teal-700 tabular-nums dark:text-teal-400">
                    <?= (int) ($cutiStats['cuti_hari_ini'] ?? 0) ?>
                </div>
            </div>
            <div class="kpi-cell">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Disetujui Tahun <?= $tahunAktif ?></div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= (int) ($cutiStats['cuti_approved_tahun'] ?? 0) ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Arsip & Persuratan per Kategori + Nomor Terakhir (Administrator & Admin Arsip) -->
    <?php if ($showArsip): ?>
        <section class="surface-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Rekap Arsip &amp; Persuratan per Kategori</h3>
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300">
                        Tahun <?= $tahunAktif ?>
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=penomoran_surat')) ?>"
                       class="font-semibold text-blue-700 hover:underline dark:text-blue-400">
                        + Generate Nomor
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=surat_arsip')) ?>"
                       class="font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                        Semua Arsip &rarr;
                    </a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-2.5 font-semibold">Kategori / Jenis Naskah</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Total Surat</th>
                            <th class="px-4 py-2.5 font-semibold">Nomor Terakhir</th>
                            <th class="px-5 py-2.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if ($categoryStats === []): ?>
                            <tr>
                                <td colspan="4" class="px-5 py-6 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada kategori naskah aktif.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categoryStats as $cs): ?>
                                <?php
                                $namaJenis = (string) ($cs['nama_jenis'] ?? '');
                                $kodeJenis = (string) ($cs['kode_jenis'] ?? '');
                                $isMasuk = !empty($cs['is_surat_masuk']);
                                $totalSurat = (int) ($cs['total_surat'] ?? 0);
                                $belumArsip = (int) ($cs['belum_arsip'] ?? 0);
                                $nomorTerakhir = trim((string) ($cs['nomor_terakhir'] ?? ''));
                                $tglTerakhir = trim((string) ($cs['tanggal_terakhir'] ?? ''));
                                ?>
                                <tr>
                                    <td class="px-5 py-2.5">
                                        <div class="flex items-center gap-2">
                                            <?php if ($kodeJenis !== ''): ?>
                                                <span class="inline-flex min-w-[3.25rem] justify-center rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                    <?= SecurityHelper::e($kodeJenis) ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($namaJenis) ?></span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                        <div class="font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= $totalSurat ?></div>
                                        <?php if ($belumArsip > 0): ?>
                                            <div class="font-mono text-[10px] font-semibold text-amber-600 tabular-nums dark:text-amber-400">
                                                <?= $belumArsip ?> blm diarsip
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <?php if ($nomorTerakhir !== ''): ?>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-xs font-semibold text-slate-800 tabular-nums dark:text-slate-100">
                                                    <?= SecurityHelper::e($nomorTerakhir) ?>
                                                </span>
                                                <button type="button"
                                                        data-copy-text="<?= SecurityHelper::e($nomorTerakhir) ?>"
                                                        data-copy-label="Nomor <?= SecurityHelper::e($nomorTerakhir) ?> disalin."
                                                        class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                                    Salin
                                                </button>
                                            </div>
                                            <?php if ($tglTerakhir !== ''): ?>
                                                <div class="mt-0.5 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                                                    <?= SecurityHelper::e(DateHelper::formatIndo($tglTerakhir)) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="italic text-slate-400 dark:text-slate-500">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-2.5 text-right">
                                        <?php if ($isMasuk): ?>
                                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=surat_arsip')) ?>"
                                               class="font-semibold text-blue-700 hover:underline dark:text-blue-400">
                                                Lihat Arsip &rarr;
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=penomoran_surat&tab=' . urlencode($namaJenis))) ?>"
                                               class="font-semibold text-blue-700 hover:underline dark:text-blue-400">
                                                Penomoran &rarr;
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <!-- Recent Records Snapshot (Role-Aware) -->
    <?php if ($showArsip && (!$isAdminUtama || !empty($arsipStats['recent_docs']))): ?>
        <section class="surface-card overflow-hidden">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Arsip Surat Terbaru</h3>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=surat_arsip')) ?>" class="text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                    Semua Arsip &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-2.5 font-semibold">Nomor Surat</th>
                            <th class="px-4 py-2.5 font-semibold">Judul / Perihal</th>
                            <th class="px-4 py-2.5 font-semibold">Kategori</th>
                            <th class="px-5 py-2.5 font-semibold">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($arsipStats['recent_docs'])): ?>
                            <tr>
                                <td colspan="4" class="px-5 py-6 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada dokumen arsip tersimpan.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($arsipStats['recent_docs'] as $doc): ?>
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-2.5 font-mono text-xs text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '-')) ?></td>
                                    <td class="px-4 py-2.5 text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($doc['judul'] ?? '-')) ?></td>
                                    <td class="whitespace-nowrap px-4 py-2.5"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"><?= SecurityHelper::e((string) ($doc['kategori'] ?? '-')) ?></span></td>
                                    <td class="whitespace-nowrap px-5 py-2.5 text-slate-500 tabular-nums dark:text-slate-400"><?= SecurityHelper::e(DateHelper::formatIndo((string) ($doc['tgl_surat'] ?? ''))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php elseif (!$isAdminUtama && $showCuti): ?>
        <section class="surface-card overflow-hidden">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengajuan Cuti Terbaru</h3>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>" class="text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white">
                    Riwayat Cuti &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-2.5 font-semibold">Pegawai</th>
                            <th class="px-4 py-2.5 font-semibold">Periode</th>
                            <th class="px-4 py-2.5 font-semibold">Durasi</th>
                            <th class="px-5 py-2.5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($cutiStats['recent_cuti'])): ?>
                            <tr>
                                <td colspan="4" class="px-5 py-6 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada pengajuan cuti tercatat.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cutiStats['recent_cuti'] as $cuti): ?>
                                <?php $st = (string) ($cuti['status'] ?? 'pending'); ?>
                                <tr>
                                    <td class="px-5 py-2.5 font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($cuti['nama_lengkap'] ?? '-')) ?></td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-600 tabular-nums dark:text-slate-300">
                                        <?= SecurityHelper::e(DateHelper::formatIndo((string) ($cuti['tgl_mulai'] ?? ''))) ?> &ndash; <?= SecurityHelper::e(DateHelper::formatIndo((string) ($cuti['tgl_selesai'] ?? ''))) ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2.5 font-mono tabular-nums"><?= (int) ($cuti['total_hari'] ?? 0) ?> hari</td>
                                    <td class="whitespace-nowrap px-5 py-2.5">
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $st === 'approved' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' ?>">
                                            <?= SecurityHelper::e(ucfirst($st)) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
