<?php
declare(strict_types=1);

$today = (string) ($today ?? SppdModel::todayWita());
$tahun = (int) ($tahun ?? SppdModel::currentYearWita());
$bulan = (int) ($bulan ?? SppdModel::currentMonthWita());
$prevMonth = (int) ($prevMonth ?? max(1, $bulan - 1));
$prevYear = (int) ($prevYear ?? $tahun);
$nextMonth = (int) ($nextMonth ?? min(12, $bulan + 1));
$nextYear = (int) ($nextYear ?? $tahun);
$tahunList = is_array($tahunList ?? null) ? $tahunList : [$tahun];
$metrics = is_array($metrics ?? null) ? $metrics : [];
$serapanByMak = is_array($serapanByMak ?? null) ? $serapanByMak : [];
$agendaHariIni = is_array($agendaHariIni ?? null) ? $agendaHariIni : [];
$calendarEvents = is_array($calendarEvents ?? null) ? $calendarEvents : [];
$dokumenTerkini = is_array($dokumenTerkini ?? null) ? $dokumenTerkini : [];
$availableRoutes = is_array($availableRoutes ?? null) ? $availableRoutes : [];

$bulanNama = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$namaBulanAktif = $bulanNama[$bulan] ?? '';
$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');

$katStyles = [
    'jaldis_umum' => [
        'badge' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
        'bar' => 'bg-sky-500',
        'dot' => 'bg-sky-500',
        'chip' => 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-500/25 dark:text-sky-100 dark:border-sky-400/40',
    ],
    'operasi_sar' => [
        'badge' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
        'bar' => 'bg-orange-500',
        'dot' => 'bg-orange-500',
        'chip' => 'bg-orange-100 text-orange-900 border-orange-300 dark:bg-orange-500/25 dark:text-orange-100 dark:border-orange-400/40',
    ],
    'latihan' => [
        'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
        'bar' => 'bg-emerald-500',
        'dot' => 'bg-emerald-500',
        'chip' => 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-500/25 dark:text-emerald-100 dark:border-emerald-400/40',
    ],
    'siaga_khusus' => [
        'badge' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
        'bar' => 'bg-violet-500',
        'dot' => 'bg-violet-500',
        'chip' => 'bg-violet-100 text-violet-900 border-violet-300 dark:bg-violet-500/25 dark:text-violet-100 dark:border-violet-400/40',
    ],
];

$statusBadge = [
    'draft' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'aktif' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
    'selesai' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
    'batal' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
];

$totalSerapan = (float) ($metrics['total_serapan'] ?? 0);
$totalPagu = (float) ($metrics['total_pagu'] ?? 0);
$sisaPagu = $metrics['sisa_pagu'] ?? null;
$overPagu = !empty($metrics['over_pagu']);
$breakdown = is_array($metrics['breakdown_kategori'] ?? null) ? $metrics['breakdown_kategori'] : [];

$overMakRows = array_filter($serapanByMak, static fn (array $r): bool => !empty($r['over_pagu']));

// Build Data Table Pro rows for Dokumen Terkini
ob_start();
foreach ($dokumenTerkini as $trip):
    $idSppd = (int) ($trip['id_sppd'] ?? 0);
    $kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
    $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
    $status = (string) ($trip['status'] ?? 'draft');
    $biaya = (float) ($trip['total_biaya'] ?? 0);
    $tglBerangkat = (string) ($trip['tgl_berangkat'] ?? '');
    $tglKembali = (string) ($trip['tgl_kembali'] ?? '');
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-jenis="<?= SecurityHelper::e($jenis) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>">
        <td class="whitespace-nowrap font-mono text-xs font-semibold text-slate-900 dark:text-slate-100"
            data-sort-value="<?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '')) ?>">
            <?php if (!empty($availableRoutes['sppd_detail'])): ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd)) ?>"
                   class="hover:text-amber-700 hover:underline dark:hover:text-amber-400">
                    <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
                </a>
            <?php else: ?>
                <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
            <?php endif; ?>
            <?php if (!empty($trip['nama_utama'])): ?>
                <div class="mt-0.5 font-sans text-[11px] font-normal text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e((string) $trip['nama_utama']) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?>
            </span>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($katStyles[$kat]['badge'] ?? 'bg-slate-100 text-slate-700') ?>">
                <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kat] ?? $kat) ?>
            </span>
        </td>
        <td class="min-w-[180px] text-sm text-slate-700 dark:text-slate-200">
            <div class="font-medium"><?= SecurityHelper::e((string) ($trip['tempat_tujuan'] ?? '-')) ?></div>
            <div class="line-clamp-1 text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) ($trip['maksud_perjalanan'] ?? '')) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglBerangkat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglBerangkat)) ?>
            <div class="text-[11px] text-slate-400 tabular-nums">s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglKembali)) ?> (<?= (int) ($trip['lama_hari'] ?? 1) ?> hr)</div>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200"
            data-sort-value="<?= (int) ($trip['jumlah_peserta'] ?? 0) ?>">
            <?= (int) ($trip['jumlah_peserta'] ?? 0) ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-semibold tabular-nums text-slate-900 dark:text-slate-100"
            data-sort-value="<?= number_format($biaya, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($biaya)) ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($statusBadge[$status] ?? $statusBadge['draft']) ?>">
                <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?>
            </span>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$calendarPayload = [
    'tahun' => $tahun,
    'bulan' => $bulan,
    'today' => $today,
    'detailUrlBase' => !empty($availableRoutes['sppd_detail']) ? AppUrlHelper::url('?page=sppd_detail&id=') : '',
    'kategoriLabels' => SPPD_KATEGORI_LABELS,
    'statusLabels' => SppdModel::STATUS_LABELS,
    'events' => $calendarEvents,
];
$calendarJson = json_encode($calendarPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<div class="space-y-6">
    <!-- Top Bar -->
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 md:flex-row md:items-center md:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge-role">Keuangan &middot; E-SPPD</span>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e(DateHelper::formatIndo($today)) ?> &middot; WITA
                </span>
            </div>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Monitoring Perjalanan Dinas &amp; Serapan TA <?= $tahun ?></h2>
        </div>
        <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="keuangan_dashboard">
            <input type="hidden" name="bulan" value="<?= $bulan ?>">
            <label for="kd_tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun Anggaran:</label>
            <select id="kd_tahun" name="tahun" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <?php foreach ($tahunList as $yr): ?>
                    <option value="<?= (int) $yr ?>" <?= (int) $yr === $tahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </section>

    <?php if ($overPagu || $overMakRows !== []): ?>
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <div class="font-semibold">Peringatan Pagu Anggaran TA <?= $tahun ?></div>
                <p class="mt-0.5 text-xs">
                    <?php if ($overPagu): ?>
                        Total serapan telah melebihi total pagu MAK aktif sebesar <strong class="font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah(abs((float) $sisaPagu))) ?></strong>.
                    <?php else: ?>
                        Terdapat <strong class="font-mono tabular-nums"><?= count($overMakRows) ?></strong> akun/MAK dengan realisasi melebihi pagu.
                    <?php endif; ?>
                    Operasi SAR darurat tidak diblokir; tinjau rincian pada Master MAK.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- 4 KPI Cards -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total SPT</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
            </div>
            <div class="mt-2 font-mono text-3xl font-bold text-slate-900 tabular-nums dark:text-white">
                <?= (int) ($metrics['total_spt'] ?? 0) ?>
            </div>
            <div class="mt-2 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                Draft: <?= (int) ($metrics['draft_count'] ?? 0) ?> &middot; Batal: <?= (int) ($metrics['sppd_batal'] ?? 0) ?>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">SPPD Aktif</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-2 font-mono text-3xl font-bold text-amber-700 tabular-nums dark:text-amber-400">
                <?= (int) ($metrics['sppd_aktif'] ?? 0) ?>
            </div>
            <div class="mt-2 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                Selesai: <strong class="text-emerald-700 dark:text-emerald-400"><?= (int) ($metrics['sppd_selesai'] ?? 0) ?></strong> perjalanan
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Pegawai Sedang Dinas</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
            </div>
            <div class="mt-2 font-mono text-3xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400">
                <?= (int) ($metrics['pegawai_dinas_hari_ini'] ?? 0) ?>
            </div>
            <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                Personil aktif hari ini (WITA)
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Serapan Anggaran</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-2 font-mono text-xl font-bold tabular-nums <?= $overPagu ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?>">
                <?= SecurityHelper::e($formatRupiah($totalSerapan)) ?>
            </div>
            <div class="mt-2 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                <?php if ($totalPagu > 0.0 && $sisaPagu !== null): ?>
                    Sisa pagu: <strong class="<?= $overPagu ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?>"><?= SecurityHelper::e($formatRupiah((float) $sisaPagu)) ?></strong>
                <?php else: ?>
                    Pagu MAK belum diset (aktif &amp; selesai)
                <?php endif; ?>
            </div>
            <?php if ((float) ($metrics['serapan_non_mak'] ?? 0) > 0): ?>
                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50/70 px-2.5 py-1 text-[10px] leading-snug text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    Termasuk <span class="font-mono font-semibold tabular-nums"><?= SecurityHelper::e($formatRupiah((float) $metrics['serapan_non_mak'])) ?></span> tanpa MAK / lintas TA.
                </p>
            <?php endif; ?>
        </div>
    </section>

    <!-- 4-Category Serapan Breakdown -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Breakdown Serapan per Kategori Kegiatan (TA <?= $tahun ?>)</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Hanya mencakup perjalanan dinas berstatus aktif &amp; selesai.</p>
            </div>
            <span class="font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                MAK aktif: <?= (int) ($metrics['total_mak'] ?? 0) ?> &middot; SBU aktif: <?= (int) ($metrics['total_sbu'] ?? 0) ?>
            </span>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <?php foreach (SPPD_KATEGORI as $katKey): ?>
                <?php
                $item = $breakdown[$katKey] ?? ['label' => SPPD_KATEGORI_LABELS[$katKey] ?? $katKey, 'jumlah' => 0, 'serapan' => 0.0];
                $katSerapan = (float) ($item['serapan'] ?? 0);
                $share = $totalSerapan > 0.0 ? round(($katSerapan / $totalSerapan) * 100, 1) : 0.0;
                $style = $katStyles[$katKey] ?? $katStyles['jaldis_umum'];
                ?>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-800/50">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <span class="h-2.5 w-2.5 rounded-full <?= SecurityHelper::e($style['dot']) ?>"></span>
                            <?= SecurityHelper::e((string) $item['label']) ?>
                        </span>
                        <span class="font-mono text-[11px] font-semibold text-slate-500 tabular-nums dark:text-slate-400"><?= (int) $item['jumlah'] ?> giat</span>
                    </div>
                    <div class="mt-2 font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white">
                        <?= SecurityHelper::e($formatRupiah($katSerapan)) ?>
                    </div>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div class="h-full rounded-full <?= SecurityHelper::e($style['bar']) ?>" style="width: <?= SecurityHelper::e((string) $share) ?>%"></div>
                    </div>
                    <div class="mt-1 text-right font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400"><?= SecurityHelper::e((string) $share) ?>%</div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($serapanByMak !== []): ?>
            <div class="mt-5 border-t border-slate-100 pt-4 dark:border-slate-800">
                <div class="mb-2 flex items-center justify-between">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Realisasi Pagu per Akun / MAK (TA <?= $tahun ?>)</h4>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_mak&tahun=' . $tahun)) ?>" class="text-xs font-semibold text-amber-700 hover:underline dark:text-amber-400">Kelola MAK &rarr;</a>
                </div>
                <div class="space-y-2.5">
                    <?php foreach (array_slice($serapanByMak, 0, 5) as $makRow): ?>
                        <?php
                        $mPagu = (float) ($makRow['pagu_anggaran'] ?? 0);
                        $mSerapan = (float) ($makRow['total_serapan'] ?? 0);
                        $mSisa = (float) ($makRow['sisa_pagu'] ?? 0);
                        $mOver = !empty($makRow['over_pagu']);
                        $mPct = $mPagu > 0.0 ? min(100.0, round(($mSerapan / $mPagu) * 100, 1)) : 0.0;
                        ?>
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 dark:border-slate-800 dark:bg-slate-800/40">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-mono font-semibold text-slate-800 dark:text-slate-100">
                                    <?= SecurityHelper::e((string) $makRow['kode_akun']) ?>
                                    <span class="font-sans font-normal text-slate-500 dark:text-slate-400">&mdash; <?= SecurityHelper::e((string) $makRow['uraian']) ?></span>
                                </span>
                                <span class="font-mono tabular-nums <?= $mOver ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-200' ?>">
                                    <?= SecurityHelper::e($formatRupiah($mSerapan)) ?>
                                    <?php if ($mPagu > 0.0): ?>
                                        / <?= SecurityHelper::e($formatRupiah($mPagu)) ?>
                                        (Sisa <?= SecurityHelper::e($formatRupiah($mSisa)) ?>)
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php if ($mPagu > 0.0): ?>
                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                    <div class="h-full rounded-full <?= $mOver ? 'bg-rose-500' : ($mPct >= 80 ? 'bg-amber-500' : 'bg-emerald-500') ?>"
                                         style="width: <?= SecurityHelper::e((string) $mPct) ?>%"></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Calendar + Quick Actions & Today's Agenda -->
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <!-- Interactive Monthly Calendar (Pure Vanilla JS) -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 xl:col-span-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        Kalender Jadwal Dinas &mdash; <?= SecurityHelper::e($namaBulanAktif . ' ' . $tahun) ?>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Klik agenda pada tanggal untuk melihat rincian perjalanan dinas.</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard&tahun=' . $prevYear . '&bulan=' . $prevMonth)) ?>"
                       aria-label="Bulan sebelumnya"
                       class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        &larr; Prev
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard&tahun=' . SppdModel::currentYearWita() . '&bulan=' . SppdModel::currentMonthWita())) ?>"
                       class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Hari Ini
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard&tahun=' . $nextYear . '&bulan=' . $nextMonth)) ?>"
                       aria-label="Bulan berikutnya"
                       class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Next &rarr;
                    </a>
                </div>
            </div>

            <!-- Category Legend -->
            <div class="mb-3 flex flex-wrap gap-2 text-[11px] font-semibold">
                <?php foreach (SPPD_KATEGORI as $katKey): ?>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 <?= SecurityHelper::e($katStyles[$katKey]['badge']) ?>">
                        <span class="h-2 w-2 rounded-full <?= SecurityHelper::e($katStyles[$katKey]['dot']) ?>"></span>
                        <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$katKey]) ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <!-- Weekday Headers -->
            <div class="overflow-x-auto">
                <div class="min-w-[600px]">
                    <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-400">
                        <div class="py-2">Sen</div>
                        <div class="py-2">Sel</div>
                        <div class="py-2">Rab</div>
                        <div class="py-2">Kam</div>
                        <div class="py-2">Jum</div>
                        <div class="py-2 text-rose-500">Sab</div>
                        <div class="py-2 text-rose-500">Min</div>
                    </div>
                    <div id="keuanganCalendarGrid" class="grid grid-cols-7 border-l border-slate-200 dark:border-slate-800"></div>
                </div>
            </div>
        </section>

        <!-- Right Column: Quick Actions & Agenda Hari Ini -->
        <div class="space-y-6 xl:col-span-4">
            <!-- Quick Actions -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pintasan Aksi Cepat</h3>
                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    <?php if (!empty($availableRoutes['sppd_form'])): ?>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_form')) ?>"
                           class="btn-role col-span-2 text-xs">
                            + Buat Perjalanan Dinas
                        </a>
                    <?php else: ?>
                        <span class="col-span-2 inline-flex cursor-not-allowed items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800/50">
                            Buat Perjalanan Dinas (Segera hadir)
                        </span>
                    <?php endif; ?>

                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_sbu')) ?>"
                       class="flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-amber-500/40">
                        Master SBU
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_mak')) ?>"
                       class="flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-amber-500/40">
                        Master MAK
                    </a>

                    <?php if (!empty($availableRoutes['sppd_list'])): ?>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_list')) ?>"
                           class="flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Daftar SPPD
                        </a>
                    <?php else: ?>
                        <span class="flex cursor-not-allowed items-center justify-center rounded-lg border border-dashed border-slate-200 px-3 py-2.5 text-center text-xs font-medium text-slate-400 dark:border-slate-700">
                            Daftar SPPD
                        </span>
                    <?php endif; ?>

                    <?php if (!empty($availableRoutes['laporan_keuangan'])): ?>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=laporan_keuangan')) ?>"
                           class="flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Rekap Dinas
                        </a>
                    <?php else: ?>
                        <span class="flex cursor-not-allowed items-center justify-center rounded-lg border border-dashed border-slate-200 px-3 py-2.5 text-center text-xs font-medium text-slate-400 dark:border-slate-700">
                            Rekap Dinas
                        </span>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Agenda Dinas Hari Ini -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Agenda Dinas Hari Ini</h3>
                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-700 tabular-nums dark:bg-emerald-500/15 dark:text-emerald-300">
                        <?= count($agendaHariIni) ?>
                    </span>
                </div>
                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e(DateHelper::formatIndo($today)) ?> (status aktif &amp; selesai)
                </p>

                <?php if ($agendaHariIni === []): ?>
                    <div class="mt-4 rounded-xl border border-dashed border-slate-200 p-5 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        Tidak ada pegawai yang tercatat sedang perjalanan dinas hari ini.
                    </div>
                <?php else: ?>
                    <ul class="mt-3 max-h-[360px] space-y-2.5 overflow-y-auto pr-1">
                        <?php foreach ($agendaHariIni as $ag): ?>
                            <?php $kat = (string) ($ag['kategori_kegiatan'] ?? 'jaldis_umum'); ?>
                            <li class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="truncate text-xs font-bold text-slate-900 dark:text-white">
                                            <?= SecurityHelper::e((string) ($ag['nama_pegawai'] ?? 'Pegawai')) ?>
                                        </div>
                                        <div class="truncate font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400">
                                            <?= SecurityHelper::e((string) ($ag['nip'] ?? '-')) ?>
                                            &middot; <?= SecurityHelper::e(ucfirst((string) ($ag['peran'] ?? 'pengikut'))) ?>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($katStyles[$kat]['badge'] ?? 'bg-slate-100 text-slate-700') ?>">
                                        <?= SecurityHelper::e((string) ($ag['kategori_label'] ?? $kat)) ?>
                                    </span>
                                </div>
                                <div class="mt-2 text-xs text-slate-700 dark:text-slate-200">
                                    <span class="font-semibold"><?= SecurityHelper::e((string) ($ag['tempat_tujuan'] ?? '-')) ?></span>
                                    &mdash; <?= SecurityHelper::e((string) ($ag['nomor_spt'] ?? '-')) ?>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                    <span class="tabular-nums"><?= SecurityHelper::e(DateHelper::formatIndo((string) $ag['tgl_berangkat'])) ?> &ndash; <?= SecurityHelper::e(DateHelper::formatIndo((string) $ag['tgl_kembali'])) ?></span>
                                    <?php if (!empty($availableRoutes['sppd_detail'])): ?>
                                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . (int) $ag['id_sppd'])) ?>"
                                           class="font-semibold text-amber-700 hover:underline dark:text-amber-400">Detail &rarr;</a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <!-- Daftar Dokumen Terkini (Data Table Pro) -->
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Daftar Dokumen Perjalanan Dinas Terkini</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">50 perjalanan dinas terbaru lintas kategori dan status.</p>
            </div>
        </div>
        <?php
        $dtId = 'tableKeuanganTerkini';
        $dtSearchPlaceholder = 'Cari nomor SPT, nama utama, tujuan, atau maksud...';
        $dtFilters = [
            ['key' => 'kategori', 'label' => 'Kategori', 'options' => SPPD_KATEGORI_LABELS],
            ['key' => 'jenis', 'label' => 'Jenis', 'options' => SPPD_JENIS_LABELS],
            ['key' => 'status', 'label' => 'Status', 'options' => SppdModel::STATUS_LABELS],
        ];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'Nomor SPT / Utama', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Jenis', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Tujuan & Maksud', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Tanggal Dinas', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Peserta', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
            ['label' => 'Total Biaya', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
            ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
        ];
        $dtEmptyText = 'Belum ada perjalanan dinas yang tercatat.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    </section>
</div>

<!-- Event Detail Modal (populated with safe textContent only) -->
<dialog id="modalEventDetail"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span id="ev_kategori_badge" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"></span>
                <h3 id="ev_nomor_spt" class="mt-2 font-mono text-base font-bold text-slate-900 dark:text-white"></h3>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <dl class="mt-4 space-y-2.5 text-xs">
            <div class="flex justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                <dt class="text-slate-500 dark:text-slate-400">Jenis / Status</dt>
                <dd id="ev_jenis_status" class="font-semibold text-slate-800 dark:text-slate-200"></dd>
            </div>
            <div class="flex justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                <dt class="text-slate-500 dark:text-slate-400">Tujuan</dt>
                <dd id="ev_tujuan" class="text-right font-semibold text-slate-800 dark:text-slate-200"></dd>
            </div>
            <div class="flex justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                <dt class="text-slate-500 dark:text-slate-400">Tanggal</dt>
                <dd id="ev_tanggal" class="font-mono text-right text-slate-800 tabular-nums dark:text-slate-200"></dd>
            </div>
            <div class="flex justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                <dt class="text-slate-500 dark:text-slate-400">Peserta / Biaya</dt>
                <dd id="ev_peserta_biaya" class="font-mono text-right font-semibold text-slate-900 tabular-nums dark:text-white"></dd>
            </div>
            <div>
                <dt class="mb-1 text-slate-500 dark:text-slate-400">Maksud Perjalanan</dt>
                <dd id="ev_maksud" class="rounded-lg bg-slate-50 p-2.5 text-slate-700 dark:bg-slate-800 dark:text-slate-200"></dd>
            </div>
        </dl>

        <div class="mt-5 flex justify-end gap-2">
            <a id="ev_detail_link" href="#" class="btn-role hidden text-xs">Buka Detail SPPD &rarr;</a>
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Tutup
            </button>
        </div>
    </div>
</dialog>

<script id="keuanganCalendarData" type="application/json"><?= $calendarJson ?: '{}' ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('keuanganCalendarGrid');
    const dataEl = document.getElementById('keuanganCalendarData');
    const modal = document.getElementById('modalEventDetail');
    if (!grid || !dataEl) return;

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
        return;
    }

    const year = Number(payload.tahun) || new Date().getFullYear();
    const month = Number(payload.bulan) || (new Date().getMonth() + 1);
    const todayStr = String(payload.today || '');
    const events = Array.isArray(payload.events) ? payload.events : [];
    const katLabels = payload.kategoriLabels || {};
    const statusLabels = payload.statusLabels || {};
    const detailBase = String(payload.detailUrlBase || '');

    const chipColors = {
        jaldis_umum: 'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-500/25 dark:text-sky-100 dark:border-sky-400/40',
        operasi_sar: 'bg-orange-100 text-orange-900 border-orange-300 dark:bg-orange-500/25 dark:text-orange-100 dark:border-orange-400/40',
        latihan: 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-500/25 dark:text-emerald-100 dark:border-emerald-400/40',
        siaga_khusus: 'bg-violet-100 text-violet-900 border-violet-300 dark:bg-violet-500/25 dark:text-violet-100 dark:border-violet-400/40',
    };

    const badgeColors = {
        jaldis_umum: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
        operasi_sar: 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
        latihan: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
        siaga_khusus: 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
    };

    function formatRp(num) {
        const val = Number(num) || 0;
        return 'Rp ' + Math.round(val).toLocaleString('id-ID');
    }

    function openEventModal(ev) {
        if (!modal) return;
        const kat = String(ev.kategori_kegiatan || 'jaldis_umum');
        const badge = document.getElementById('ev_kategori_badge');
        badge.className = 'inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ' + (badgeColors[kat] || badgeColors.jaldis_umum);
        badge.textContent = String(ev.kategori_label || katLabels[kat] || kat);
        document.getElementById('ev_nomor_spt').textContent = String(ev.nomor_spt || '-');
        document.getElementById('ev_jenis_status').textContent =
            String(ev.jenis_label || ev.jenis_spd || '-') + ' · ' + String(statusLabels[ev.status] || ev.status || '-');
        document.getElementById('ev_tujuan').textContent = String(ev.tempat_tujuan || '-');
        document.getElementById('ev_tanggal').textContent =
            String(ev.tgl_berangkat || '-') + ' s.d. ' + String(ev.tgl_kembali || '-') + ' (' + (Number(ev.lama_hari) || 1) + ' hr)';
        document.getElementById('ev_peserta_biaya').textContent =
            (Number(ev.jumlah_peserta) || 0) + ' org · ' + formatRp(ev.total_biaya);
        document.getElementById('ev_maksud').textContent = String(ev.maksud_perjalanan || '-');

        const link = document.getElementById('ev_detail_link');
        if (detailBase !== '' && ev.id_sppd) {
            link.href = detailBase + encodeURIComponent(String(ev.id_sppd));
            link.classList.remove('hidden');
        } else {
            link.classList.add('hidden');
        }
        modal.showModal();
    }

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    const firstDayObj = new Date(year, month - 1, 1);
    const daysInMonth = new Date(year, month, 0).getDate();
    // Convert JS Sunday=0..Saturday=6 into Monday=0..Sunday=6
    const startWeekday = (firstDayObj.getDay() + 6) % 7;
    const totalCells = Math.ceil((startWeekday + daysInMonth) / 7) * 7;

    const frag = document.createDocumentFragment();
    for (let i = 0; i < totalCells; i++) {
        const dayNum = i - startWeekday + 1;
        const inMonth = dayNum >= 1 && dayNum <= daysInMonth;
        const cell = document.createElement('div');
        cell.className = 'min-h-[96px] border-b border-r border-slate-200 p-1.5 dark:border-slate-800 ' +
            (inMonth ? 'bg-white dark:bg-slate-900' : 'bg-slate-50/70 dark:bg-slate-950/40');

        if (inMonth) {
            const ymd = year + '-' + pad2(month) + '-' + pad2(dayNum);
            const isToday = ymd === todayStr;

            const dayHeader = document.createElement('div');
            dayHeader.className = 'mb-1 flex items-center justify-between';
            const numSpan = document.createElement('span');
            numSpan.textContent = String(dayNum);
            numSpan.className = isToday
                ? 'inline-flex h-5 w-5 items-center justify-center rounded-full bg-amber-600 font-mono text-[11px] font-bold text-white tabular-nums'
                : 'font-mono text-[11px] font-semibold tabular-nums text-slate-600 dark:text-slate-300';
            dayHeader.appendChild(numSpan);
            cell.appendChild(dayHeader);

            const dayEvents = events.filter(function (ev) {
                return String(ev.tgl_berangkat) <= ymd && String(ev.tgl_kembali) >= ymd;
            });

            const listWrap = document.createElement('div');
            listWrap.className = 'space-y-1';
            const maxVisible = 3;
            dayEvents.slice(0, maxVisible).forEach(function (ev) {
                const kat = String(ev.kategori_kegiatan || 'jaldis_umum');
                const btn = document.createElement('button');
                btn.type = 'button';
                const draftClass = ev.status === 'draft' ? ' border-dashed opacity-75' : '';
                btn.className = 'block w-full truncate rounded border px-1.5 py-0.5 text-left text-[10px] font-semibold transition hover:brightness-95 ' +
                    (chipColors[kat] || chipColors.jaldis_umum) + draftClass;
                btn.title = String(ev.nomor_spt || '') + ' — ' + String(ev.tempat_tujuan || '');
                btn.textContent = String(ev.tempat_tujuan || ev.nomor_spt || 'Dinas');
                btn.addEventListener('click', function () {
                    openEventModal(ev);
                });
                listWrap.appendChild(btn);
            });

            if (dayEvents.length > maxVisible) {
                const moreEl = document.createElement('div');
                moreEl.className = 'px-1 font-mono text-[10px] font-semibold text-slate-500 tabular-nums dark:text-slate-400';
                moreEl.textContent = '+' + (dayEvents.length - maxVisible) + ' lainnya';
                listWrap.appendChild(moreEl);
            }
            cell.appendChild(listWrap);
        }

        frag.appendChild(cell);
    }

    grid.replaceChildren(frag);

    document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const parentDlg = btn.closest('dialog');
            if (parentDlg) parentDlg.close();
        });
    });
});
</script>
