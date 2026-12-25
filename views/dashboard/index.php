<?php
declare(strict_types=1);

$displayName = trim((string) ($user['nama_lengkap'] ?? ''));
if ($displayName === '') {
    $displayName = (string) ($user['username'] ?? 'Pengguna');
}
$roleLabel = ROLE_LABELS[$role] ?? ucfirst($role);
$todayIndo = DateHelper::formatIndo(date('Y-m-d'));
$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');
?>
<div class="space-y-6">
    <!-- Welcome Hero Banner -->
    <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="bg-role-gradient pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full opacity-15 blur-2xl" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge-role"><?= SecurityHelper::e($roleLabel) ?></span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        <?= SecurityHelper::e($todayIndo) ?> &middot; WITA
                    </span>
                </div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Selamat datang, <?= SecurityHelper::e($displayName) ?>
                </h2>
                <p class="text-sm text-slate-600 dark:text-slate-400">
                    <?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php if ($isAdminUtama): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_user')) ?>" class="btn-role">
                        Kelola User
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan')) ?>"
                       class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Pengaturan &amp; DIPA
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=backup_restore')) ?>"
                       class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Backup &amp; Restore
                    </a>
                <?php elseif ($showArsip): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_pejabat')) ?>" class="btn-role">
                        Pejabat TTD
                    </a>
                <?php endif; ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=profil')) ?>"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Profil Saya
                </a>
            </div>
        </div>
    </section>

    <!-- Role-Aware Pillar Overview Grid -->
    <div class="grid grid-cols-1 gap-6 <?= $isAdminUtama ? 'xl:grid-cols-3' : 'lg:grid-cols-2' ?>">
        <?php if ($showArsip): ?>
            <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                            Pilar 1 &middot; Perka BNPP
                        </span>
                        <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">Arsip &amp; Persuratan</h3>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Dokumen</div>
                        <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                            <?= (int) ($arsipStats['total_dokumen'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Arsip Aktif / Inaktif</div>
                        <div class="mt-1 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white">
                            <?= (int) ($arsipStats['aktif'] ?? 0) ?>
                            <span class="text-slate-400">/</span>
                            <span class="text-amber-600 dark:text-amber-400"><?= (int) ($arsipStats['inaktif'] ?? 0) ?></span>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Nomor Belum Dipakai</div>
                        <div class="mt-1 font-mono text-xl font-bold text-blue-700 tabular-nums dark:text-blue-400">
                            <?= (int) ($arsipStats['penomoran_belum'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Pejabat TTD Aktif</div>
                        <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                            <?= (int) ($arsipStats['total_pejabat'] ?? 0) ?>
                        </div>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="mb-1.5 flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Tren Arsip <?= date('Y') ?></span>
                        <span class="font-mono font-bold text-blue-700 tabular-nums dark:text-blue-400">
                            <?= (int) ($arsipStats['total_tahun'] ?? 0) ?> dok &middot; <?= (int) ($arsipStats['signed'] ?? 0) ?> QR
                        </span>
                    </div>
                    <div class="relative h-24 w-full">
                        <canvas id="arsipMiniChart" aria-label="Grafik tren arsip bulanan"></canvas>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5 border-t border-slate-100 pt-3.5 text-xs dark:border-slate-800">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip')) ?>"
                       class="font-semibold text-blue-700 hover:underline dark:text-blue-400">
                        + Input Arsip
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_aktif')) ?>"
                       class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        Aktif
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif')) ?>"
                       class="font-semibold text-amber-700 hover:underline dark:text-amber-400">
                        Inaktif
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan&tab=tahunan')) ?>"
                       class="font-semibold text-slate-700 hover:underline dark:text-slate-300">
                        Matriks Tahunan &rarr;
                    </a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($showCuti): ?>
            <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex rounded-md bg-teal-50 px-2 py-0.5 text-[11px] font-semibold text-teal-700 dark:bg-teal-500/15 dark:text-teal-300">
                            Pilar 2 &middot; SDM
                        </span>
                        <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">Kepegawaian (Cuti)</h3>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
                        <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                            <?= (int) ($cutiStats['total_pegawai'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Persetujuan</div>
                        <div class="mt-1 font-mono text-2xl font-bold text-amber-600 tabular-nums dark:text-amber-400">
                            <?= (int) ($cutiStats['cuti_pending'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Sedang Cuti Hari Ini</div>
                        <div class="mt-1 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400">
                            <?= (int) ($cutiStats['cuti_hari_ini'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Disetujui Tahun <?= date('Y') ?></div>
                        <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                            <?= (int) ($cutiStats['cuti_approved_tahun'] ?? 0) ?>
                        </div>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="mb-1.5 flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Tren Cuti Disetujui <?= date('Y') ?></span>
                        <span class="font-mono font-bold text-teal-700 tabular-nums dark:text-teal-400">
                            <?= (int) ($cutiStats['cuti_approved_tahun'] ?? 0) ?> disetujui
                        </span>
                    </div>
                    <div class="relative h-24 w-full">
                        <canvas id="cutiMiniChart" aria-label="Grafik tren cuti bulanan"></canvas>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5 border-t border-slate-100 pt-3.5 text-xs dark:border-slate-800">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_cuti')) ?>"
                       class="font-semibold text-teal-700 hover:underline dark:text-teal-400">
                        + Input Cuti
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>"
                       class="font-semibold text-amber-700 hover:underline dark:text-amber-400">
                        Riwayat
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=rekap_cuti')) ?>"
                       class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        Kuota
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_pegawai')) ?>"
                       class="font-semibold text-slate-700 hover:underline dark:text-slate-300">
                        Pegawai &rarr;
                    </a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($showKeuangan): ?>
            <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                            Pilar 3 &middot; E-SPPD
                        </span>
                        <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">Keuangan (Perjalanan Dinas)</h3>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total SPT (<?= date('Y') ?>)</div>
                        <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                            <?= (int) ($keuanganStats['total_spt'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Sedang Dinas / Aktif</div>
                        <div class="mt-1 font-mono text-lg font-bold text-amber-700 tabular-nums dark:text-amber-400">
                            <?= (int) ($keuanganStats['pegawai_dinas_hari_ini'] ?? 0) ?>
                            <span class="text-slate-400">/</span>
                            <?= (int) ($keuanganStats['sppd_aktif'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="col-span-2 rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                            <span>Serapan Tahun <?= date('Y') ?></span>
                            <?php if (!empty($keuanganStats['over_pagu'])): ?>
                                <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Over Pagu</span>
                            <?php endif; ?>
                        </div>
                        <div class="mt-1 font-mono text-xl font-bold tabular-nums <?= !empty($keuanganStats['over_pagu']) ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?>">
                            <?= SecurityHelper::e($formatRupiah((float) ($keuanganStats['total_serapan'] ?? 0))) ?>
                        </div>
                        <?php if (($keuanganStats['total_pagu'] ?? 0) > 0 && $keuanganStats['sisa_pagu'] !== null): ?>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                                Sisa pagu: <?= SecurityHelper::e($formatRupiah((float) $keuanganStats['sisa_pagu'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="mb-1.5 flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Serapan Bulanan <?= date('Y') ?></span>
                        <span class="font-mono font-bold text-amber-700 tabular-nums dark:text-amber-400">
                            MAK <?= (int) ($keuanganStats['total_mak'] ?? 0) ?> &middot; SBU <?= (int) ($keuanganStats['total_sbu'] ?? 0) ?>
                        </span>
                    </div>
                    <div class="relative h-24 w-full">
                        <canvas id="keuanganMiniChart" aria-label="Grafik tren serapan perjalanan dinas bulanan"></canvas>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5 border-t border-slate-100 pt-3.5 text-xs dark:border-slate-800">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard')) ?>"
                       class="font-semibold text-amber-700 hover:underline dark:text-amber-400">
                        Dashboard E-SPPD &rarr;
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_sbu')) ?>"
                       class="font-semibold text-slate-700 hover:underline dark:text-slate-300">
                        Master SBU
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_mak')) ?>"
                       class="font-semibold text-slate-700 hover:underline dark:text-slate-300">
                        Master MAK
                    </a>
                    <?php if ($isAdminUtama): ?>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan&tab=keuangan')) ?>"
                           class="font-semibold text-orange-700 hover:underline dark:text-orange-400">
                            DIPA
                        </a>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!$isAdminUtama): ?>
            <!-- Quick Info Card for single-pillar roles -->
            <section class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Informasi Satuan Kerja
                    </span>
                    <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">Identitas &amp; DIPA Aktif</h3>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                            <dt class="text-slate-500 dark:text-slate-400">Instansi</dt>
                            <dd class="text-right font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($settings['nama_instansi'] ?? '-')) ?></dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                            <dt class="text-slate-500 dark:text-slate-400">Kode Unit / Satker</dt>
                            <dd class="font-mono text-right font-medium text-slate-800 dark:text-slate-200">
                                <?= SecurityHelper::e((string) ($settings['kode_unit_pencipta'] ?? 'SARKDI')) ?> / <?= SecurityHelper::e((string) ($settings['kode_satker'] ?? '-')) ?>
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500 dark:text-slate-400">Kota</dt>
                            <dd class="text-right font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($settings['kota_instansi'] ?? 'Kendari')) ?></dd>
                        </div>
                    </dl>
                </div>
                <div class="mt-5 rounded-xl bg-slate-50 p-3 text-xs text-slate-600 dark:bg-slate-800/60 dark:text-slate-400">
                    Pastikan kata sandi akun Anda diperbarui secara berkala melalui menu <strong>Profil Saya</strong>.
                </div>
            </section>
        <?php endif; ?>
    </div>

    <?php if ($isAdminUtama): ?>
        <!-- System Administration Strip (Administrator only) -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_user')) ?>"
               class="group rounded-xl border border-slate-200 bg-white p-4 shadow-card transition hover:border-orange-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-orange-500/50">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Akun Pengguna Terdaftar</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($systemStats['total_users'] ?? 0) ?></span>
                    <span class="text-xs font-semibold text-orange-600 group-hover:translate-x-0.5 transition dark:text-orange-400">Kelola &rarr;</span>
                </div>
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_pejabat')) ?>"
               class="group rounded-xl border border-slate-200 bg-white p-4 shadow-card transition hover:border-orange-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-orange-500/50">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Master Pejabat TTD</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($systemStats['total_pejabat'] ?? 0) ?></span>
                    <span class="text-xs font-semibold text-orange-600 group-hover:translate-x-0.5 transition dark:text-orange-400">Kelola &rarr;</span>
                </div>
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan')) ?>"
               class="group rounded-xl border border-slate-200 bg-white p-4 shadow-card transition hover:border-orange-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-orange-500/50">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Satker &amp; DIPA</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white">
                        <?= SecurityHelper::e((string) ($settings['kode_satker'] ?? '-')) ?>
                    </span>
                    <span class="text-xs font-semibold text-orange-600 group-hover:translate-x-0.5 transition dark:text-orange-400">Atur &rarr;</span>
                </div>
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=backup_restore')) ?>"
               class="group rounded-xl border border-slate-200 bg-white p-4 shadow-card transition hover:border-orange-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-orange-500/50">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Keamanan Data</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-sm font-bold text-slate-900 dark:text-white">SQL View-Safe</span>
                    <span class="text-xs font-semibold text-orange-600 group-hover:translate-x-0.5 transition dark:text-orange-400">Backup &rarr;</span>
                </div>
            </a>
        </section>
    <?php endif; ?>

    <!-- Recent Records Snapshot (Role-Aware) -->
    <?php if ($showArsip && !empty($arsipStats['recent_docs'])): ?>
        <section class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Arsip Surat Terbaru</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nomor Surat</th>
                            <th class="px-5 py-3 font-semibold">Judul / Perihal</th>
                            <th class="px-5 py-3 font-semibold">Kategori</th>
                            <th class="px-5 py-3 font-semibold">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($arsipStats['recent_docs'] as $doc): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-700 dark:text-slate-200"><?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '-')) ?></td>
                                <td class="px-5 py-3 text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($doc['judul'] ?? '-')) ?></td>
                                <td class="whitespace-nowrap px-5 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"><?= SecurityHelper::e((string) ($doc['kategori'] ?? '-')) ?></span></td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e(DateHelper::formatIndo((string) ($doc['tgl_surat'] ?? ''))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php elseif ($showCuti && !empty($cutiStats['recent_cuti'])): ?>
        <section class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengajuan Cuti Terbaru</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Pegawai</th>
                            <th class="px-5 py-3 font-semibold">Periode</th>
                            <th class="px-5 py-3 font-semibold">Durasi</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($cutiStats['recent_cuti'] as $cuti): ?>
                            <?php $st = (string) ($cuti['status'] ?? 'pending'); ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($cuti['nama_lengkap'] ?? '-')) ?></td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    <?= SecurityHelper::e(DateHelper::formatIndo((string) ($cuti['tgl_mulai'] ?? ''))) ?> &ndash; <?= SecurityHelper::e(DateHelper::formatIndo((string) ($cuti['tgl_selesai'] ?? ''))) ?>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs tabular-nums"><?= (int) ($cuti['total_hari'] ?? 0) ?> hari</td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $st === 'approved' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' ?>">
                                        <?= SecurityHelper::e(ucfirst($st)) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php elseif ($showKeuangan && !empty($keuanganStats['recent_sppd'])): ?>
        <section class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Perjalanan Dinas Terbaru</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nomor SPT</th>
                            <th class="px-5 py-3 font-semibold">Tujuan</th>
                            <th class="px-5 py-3 font-semibold">Biaya</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($keuanganStats['recent_sppd'] as $sppd): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs"><?= SecurityHelper::e((string) ($sppd['nomor_spt'] ?? '-')) ?></td>
                                <td class="px-5 py-3"><?= SecurityHelper::e((string) ($sppd['tempat_tujuan'] ?? '-')) ?></td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs tabular-nums"><?= SecurityHelper::e($formatRupiah((float) ($sppd['total_biaya'] ?? 0))) ?></td>
                                <td class="whitespace-nowrap px-5 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold dark:bg-slate-800"><?= SecurityHelper::e(ucfirst((string) ($sppd['status'] ?? '-'))) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php if ($showArsip): ?>
    <?php
    $arsipMonthlyJson = json_encode(
        array_values($arsipStats['monthly_totals'] ?? array_fill(0, 12, 0)),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    ?>
    <script id="arsipMiniChartData" type="application/json"><?= $arsipMonthlyJson ?: '[]' ?></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('arsipMiniChart');
        const dataEl = document.getElementById('arsipMiniChartData');
        if (!canvas || !dataEl || typeof window.Chart === 'undefined') return;
        let values = [];
        try {
            values = JSON.parse(dataEl.textContent || '[]');
        } catch (e) {
            return;
        }
        const isDark = document.documentElement.classList.contains('dark');
        new window.Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'],
                datasets: [{
                    data: values,
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderRadius: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { display: false, precision: 0 }, grid: { display: false } },
                },
            },
        });
    });
    </script>
<?php endif; ?>

<?php if ($showCuti): ?>
    <?php
    $cutiMonthlyJson = json_encode(
        array_values($cutiStats['monthly_totals'] ?? array_fill(0, 12, 0)),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    ?>
    <script id="cutiMiniChartData" type="application/json"><?= $cutiMonthlyJson ?: '[]' ?></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('cutiMiniChart');
        const dataEl = document.getElementById('cutiMiniChartData');
        if (!canvas || !dataEl || typeof window.Chart === 'undefined') return;
        let values = [];
        try {
            values = JSON.parse(dataEl.textContent || '[]');
        } catch (e) {
            return;
        }
        const isDark = document.documentElement.classList.contains('dark');
        new window.Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'],
                datasets: [{
                    data: values,
                    borderColor: 'rgba(13, 148, 136, 0.95)',
                    backgroundColor: 'rgba(13, 148, 136, 0.14)',
                    borderWidth: 2,
                    pointRadius: 2,
                    fill: true,
                    tension: 0.35,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { display: false, precision: 0 }, grid: { display: false } },
                },
            },
        });
    });
    </script>
<?php endif; ?>

<?php if ($showKeuangan): ?>
    <?php
    $keuanganMonthlyJson = json_encode(
        array_values($keuanganStats['monthly_serapan'] ?? array_fill(0, 12, 0)),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    ?>
    <script id="keuanganMiniChartData" type="application/json"><?= $keuanganMonthlyJson ?: '[]' ?></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('keuanganMiniChart');
        const dataEl = document.getElementById('keuanganMiniChartData');
        if (!canvas || !dataEl || typeof window.Chart === 'undefined') return;
        let values = [];
        try {
            values = JSON.parse(dataEl.textContent || '[]');
        } catch (e) {
            return;
        }
        const isDark = document.documentElement.classList.contains('dark');
        new window.Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'],
                datasets: [{
                    data: values,
                    backgroundColor: 'rgba(217, 119, 6, 0.85)',
                    borderRadius: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { display: false }, grid: { display: false } },
                },
            },
        });
    });
    </script>
<?php endif; ?>
