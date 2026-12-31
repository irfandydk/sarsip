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
$tripsByMak = is_array($tripsByMak ?? null) ? $tripsByMak : [];
$selesaiTrips = is_array($selesaiTrips ?? null) ? $selesaiTrips : [];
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
        'dot' => 'bg-sky-600 dark:bg-sky-400',
        'borderL' => 'border-l-sky-600 dark:border-l-sky-400',
    ],
    'operasi_sar' => [
        'dot' => 'bg-orange-600 dark:bg-orange-400',
        'borderL' => 'border-l-orange-600 dark:border-l-orange-400',
    ],
    'latihan' => [
        'dot' => 'bg-emerald-600 dark:bg-emerald-400',
        'borderL' => 'border-l-emerald-600 dark:border-l-emerald-400',
    ],
    'siaga_khusus' => [
        'dot' => 'bg-indigo-500 dark:bg-indigo-400',
        'borderL' => 'border-l-indigo-500 dark:border-l-indigo-400',
    ],
];

$statusStyles = [
    'draft' => ['dot' => 'bg-slate-400 dark:bg-slate-500', 'text' => 'text-slate-600 dark:text-slate-400'],
    'aktif' => ['dot' => 'bg-amber-500 dark:bg-amber-400', 'text' => 'text-amber-700 dark:text-amber-400'],
    'selesai' => ['dot' => 'bg-emerald-600 dark:bg-emerald-400', 'text' => 'text-emerald-700 dark:text-emerald-400'],
    'batal' => ['dot' => 'bg-rose-600 dark:bg-rose-400', 'text' => 'text-rose-700 dark:text-rose-400'],
];

$mekanismeStyles = [
    'ls_pegawai' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'ls_bendahara' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
    'gup_bendahara' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
];

$sumberSet = [];
foreach ($serapanByMak as $mRow) {
    $sd = trim((string) ($mRow['sumber_dana'] ?? ''));
    if ($sd !== '') {
        $sumberSet[$sd] = true;
    }
}
$sumberList = array_keys($sumberSet);
sort($sumberList);

$agendaCount = count($agendaHariIni);
$pipeline = is_array($metrics['pipeline_summary'] ?? null) ? $metrics['pipeline_summary'] : [
    'total_selesai' => 0, 'stage_0' => 0, 'stage_1' => 0, 'stage_2' => 0, 'stage_3' => 0,
    'outstanding_sp2d_count' => 0, 'outstanding_sp2d_nominal' => 0.0, 'pct_sp2d_terbit' => 0.0,
];
$totalPagu = (float) ($metrics['total_pagu'] ?? 0);
$totalBlokir = (float) ($metrics['total_pagu_blokir'] ?? 0);
$totalEfektif = (float) ($metrics['total_pagu_efektif'] ?? $totalPagu);
$totalSerapan = (float) ($metrics['total_serapan'] ?? 0);
$sisaEfektif = $totalPagu > 0.0 ? ($totalEfektif - $totalSerapan) : 0.0;
$overPagu = !empty($metrics['over_pagu']);
$pegawaiDinas = (int) ($metrics['pegawai_dinas_hari_ini'] ?? 0);

// Data Table Pro rows for Perjalanan Dinas Terkini
ob_start();
foreach ($dokumenTerkini as $trip):
    $idSppd = (int) ($trip['id_sppd'] ?? 0);
    $kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
    $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
    $status = (string) ($trip['status'] ?? 'draft');
    $mek = (string) ($trip['mekanisme_pembayaran'] ?? '');
    $mekLabel = (string) ($trip['mekanisme_label'] ?? 'Belum Ditentukan');
    $biaya = (float) ($trip['total_biaya'] ?? 0);
    $tglBerangkat = (string) ($trip['tgl_berangkat'] ?? '');
    $tglKembali = (string) ($trip['tgl_kembali'] ?? '');
    $katStyle = $katStyles[$kat] ?? $katStyles['jaldis_umum'];
    $stStyle = $statusStyles[$status] ?? $statusStyles['draft'];
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-jenis="<?= SecurityHelper::e($jenis) ?>"
        data-filter-mekanisme="<?= SecurityHelper::e($mek !== '' ? $mek : '__empty__') ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>">
        <td class="whitespace-nowrap font-mono text-xs font-medium text-slate-900 dark:text-slate-100"
            data-sort-value="<?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '')) ?>">
            <?php if (!empty($availableRoutes['sppd_detail'])): ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd)) ?>"
                   class="hover:text-role-soft-text hover:underline">
                    <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
                </a>
            <?php else: ?>
                <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
            <?php endif; ?>
            <?php if (!empty($trip['nama_utama'])): ?>
                <div class="mt-0.5 font-sans text-xs font-normal text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e((string) $trip['nama_utama']) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300">
            <div><?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?></div>
            <span class="mt-1 inline-flex rounded border px-1.5 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($mekanismeStyles[$mek] ?? 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400') ?>">
                <?= SecurityHelper::e($mekLabel) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-700 dark:text-slate-200">
            <span class="inline-flex items-center gap-2">
                <span class="h-2 w-2 shrink-0 rounded-full <?= SecurityHelper::e($katStyle['dot']) ?>" aria-hidden="true"></span>
                <span><?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kat] ?? $kat) ?></span>
            </span>
        </td>
        <td class="max-w-[180px] break-words text-xs text-slate-800 dark:text-slate-200">
            <div class="font-semibold"><?= SecurityHelper::e((string) ($trip['tempat_tujuan'] ?? '-')) ?></div>
            <div class="line-clamp-1 font-normal text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) ($trip['maksud_perjalanan'] ?? '')) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-700 tabular-nums dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglBerangkat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglBerangkat)) ?>
            <div class="mt-0.5 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglKembali)) ?> &middot; <?= (int) ($trip['lama_hari'] ?? 1) ?> hr</div>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs text-slate-700 tabular-nums dark:text-slate-300"
            data-sort-value="<?= (int) ($trip['jumlah_peserta'] ?? 0) ?>">
            <?= (int) ($trip['jumlah_peserta'] ?? 0) ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-bold text-slate-900 tabular-nums dark:text-slate-100"
            data-sort-value="<?= number_format($biaya, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($biaya)) ?>
        </td>
        <td class="whitespace-nowrap text-xs">
            <span class="inline-flex items-center gap-1.5 font-semibold <?= SecurityHelper::e($stStyle['text']) ?>">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full <?= SecurityHelper::e($stStyle['dot']) ?>" aria-hidden="true"></span>
                <span><?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?></span>
            </span>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

// Boot payload for Chart.js, DIPA Tree, Drawer, Simulator, Command Palette & Calendar
$makBoot = array_map(static function (array $m): array {
    return [
        'id_mak' => (int) ($m['id_mak'] ?? 0),
        'kode_akun' => (string) ($m['kode_akun'] ?? ''),
        'kode_mak' => (string) ($m['kode_mak'] ?? ''),
        'uraian' => (string) ($m['uraian'] ?? ''),
        'kode_program' => (string) ($m['kode_program'] ?? 'LAINNYA'),
        'uraian_program' => (string) ($m['uraian_program'] ?? 'Program Lainnya'),
        'kode_kegiatan' => (string) ($m['kode_kegiatan'] ?? 'LAINNYA'),
        'uraian_kegiatan' => (string) ($m['uraian_kegiatan'] ?? 'Kegiatan Lainnya'),
        'kode_kro' => (string) ($m['kode_kro'] ?? ''),
        'uraian_kro' => (string) ($m['uraian_kro'] ?? ''),
        'kode_ro' => (string) ($m['kode_ro'] ?? ''),
        'uraian_ro' => (string) ($m['uraian_ro'] ?? ''),
        'kode_subkomponen' => (string) ($m['kode_subkomponen'] ?? ''),
        'sumber_dana' => trim((string) ($m['sumber_dana'] ?? '')) !== '' ? trim((string) $m['sumber_dana']) : 'RM',
        'is_blokir' => (int) ($m['is_blokir'] ?? 0),
        'is_active' => (int) ($m['is_active'] ?? 1),
        'pagu_anggaran' => (float) ($m['pagu_anggaran'] ?? 0),
        'total_serapan' => (float) ($m['total_serapan'] ?? 0),
        'jumlah_sppd' => (int) ($m['jumlah_sppd'] ?? 0),
        'detil_list' => is_array($m['detil_list'] ?? null) ? array_values($m['detil_list']) : [],
    ];
}, $serapanByMak);

$recentBoot = array_map(static function (array $t): array {
    return [
        'id_sppd' => (int) ($t['id_sppd'] ?? 0),
        'nomor_spt' => (string) ($t['nomor_spt'] ?? '-'),
        'maksud_perjalanan' => (string) ($t['maksud_perjalanan'] ?? ''),
        'tempat_tujuan' => (string) ($t['tempat_tujuan'] ?? ''),
        'status' => (string) ($t['status'] ?? 'draft'),
        'total_biaya' => (float) ($t['total_biaya'] ?? 0),
    ];
}, array_slice($dokumenTerkini, 0, 20));

$selesaiBoot = array_map(static function (array $s): array {
    return [
        'id_sppd' => (int) ($s['id_sppd'] ?? 0),
        'nomor_spt' => (string) ($s['nomor_spt'] ?? '-'),
        'tempat_tujuan' => (string) ($s['tempat_tujuan'] ?? ''),
        'pipeline_stage' => (int) ($s['pipeline_stage'] ?? 0),
        'pipeline_label' => (string) ($s['pipeline_label'] ?? 'SPPD Selesai'),
        'nomor_sp2d' => (string) ($s['nomor_sp2d'] ?? ''),
        'total_biaya' => (float) ($s['total_biaya'] ?? 0),
    ];
}, $selesaiTrips);

$bootPayload = [
    'tahun' => $tahun,
    'bulan' => $bulan,
    'today' => $today,
    'metrics' => $metrics,
    'serapanByMak' => array_values($makBoot),
    'tripsByMak' => $tripsByMak,
    'recentTrips' => $recentBoot,
    'selesaiTrips' => $selesaiBoot,
    'calendarEvents' => $calendarEvents,
    'kategoriLabels' => SPPD_KATEGORI_LABELS,
    'statusLabels' => SppdModel::STATUS_LABELS,
    'mekanismeLabels' => SPPD_MEKANISME_LABELS,
    'urls' => [
        'sppdDetailBase' => !empty($availableRoutes['sppd_detail']) ? AppUrlHelper::url('?page=sppd_detail&id=') : '',
        'sppdArsipBase' => !empty($availableRoutes['sppd_arsip']) ? AppUrlHelper::url('?page=sppd_arsip&id=') : '',
        'sppdArsipList' => !empty($availableRoutes['sppd_arsip']) ? AppUrlHelper::url('?page=sppd_arsip&tahun=' . $tahun) : '',
        'sppdForm' => !empty($availableRoutes['sppd_form']) ? AppUrlHelper::url('?page=sppd_form') : '',
        'masterMak' => AppUrlHelper::url('?page=master_mak&tahun=' . $tahun),
        'laporanKeuangan' => !empty($availableRoutes['laporan_keuangan']) ? AppUrlHelper::url('?page=laporan_keuangan') : '',
    ],
];
$bootJson = json_encode($bootPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<div class="space-y-5">
    <!-- Sticky Context Bar & 3-Tab Navigation -->
    <div class="sikeu-card sticky top-16 z-20 p-3 backdrop-blur-md">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <!-- Left Context Filters -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <form id="kdTahunForm" method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="inline-flex items-center">
                    <input type="hidden" name="page" value="keuangan_dashboard">
                    <input type="hidden" name="bulan" value="<?= $bulan ?>">
                    <label for="kd_tahun" class="sr-only">Tahun Anggaran</label>
                    <select id="kd_tahun" name="tahun" data-modal-picker="off"
                            class="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 font-mono text-xs font-bold text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($tahunList as $yr): ?>
                            <option value="<?= (int) $yr ?>" <?= (int) $yr === $tahun ? 'selected' : '' ?>>TA <?= (int) $yr ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <label for="fltSumber" class="sr-only">Sumber Dana</label>
                <select id="fltSumber" data-modal-picker="off"
                        class="h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <option value="ALL">Semua Sumber Dana</option>
                    <?php foreach ($sumberList as $sd): ?>
                        <option value="<?= SecurityHelper::e($sd) ?>"><?= SecurityHelper::e($sd) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="fltPeriode" class="sr-only">Periode Triwulan</label>
                <select id="fltPeriode" data-modal-picker="off"
                        class="h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <option value="12">s.d. TW IV (Jan&ndash;Des)</option>
                    <option value="9">s.d. TW III (Jan&ndash;Sep)</option>
                    <option value="6">s.d. TW II (Jan&ndash;Jun)</option>
                    <option value="3">s.d. TW I (Jan&ndash;Mar)</option>
                </select>
            </div>

            <!-- Right Quick Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnOpenCmdPalette"
                        class="inline-flex h-8 items-center gap-2 rounded-lg border border-slate-200 bg-slate-100 px-3 text-xs font-medium text-slate-600 transition hover:bg-slate-200/70 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
                    <span class="hidden sm:inline">Cari akun / SP2D</span>
                    <kbd class="hidden rounded border border-slate-300 bg-white px-1.5 py-0.5 font-mono text-[10px] dark:border-slate-600 dark:bg-slate-900 md:inline">Ctrl+K</kbd>
                </button>

                <button type="button" id="btnExportDipaCsv"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-3.5 w-3.5 text-role-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span class="hidden sm:inline">Ekspor CSV</span>
                </button>

                <?php if (!empty($availableRoutes['sppd_form'])): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_form')) ?>"
                       class="btn-role h-8 px-3 text-xs font-bold">
                        + Input SPPD
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3-Tab Switcher -->
        <div role="tablist" aria-label="Tampilan Dashboard Keuangan" class="mt-3 flex flex-wrap gap-1.5 border-t border-slate-100 pt-2.5 dark:border-slate-800">
            <button type="button" role="tab" id="tabBtnOverview" data-dash-tab="overview" aria-controls="tab-panel-overview" aria-selected="true"
                    class="rounded-xl bg-role-primary px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition">
                Ringkasan Eksekutif
            </button>
            <button type="button" role="tab" id="tabBtnDipa" data-dash-tab="dipa" aria-controls="tab-panel-dipa" aria-selected="false"
                    class="rounded-xl bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                Monitoring DIPA / POK
            </button>
            <button type="button" role="tab" id="tabBtnSimulator" data-dash-tab="simulator" aria-controls="tab-panel-simulator" aria-selected="false"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                <span>Simulator Pergeseran Pagu</span>
                <span id="badgeMinusCount" class="hidden rounded-full bg-rose-600 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">0</span>
            </button>
        </div>
    </div>

    <!-- Active Simulation Banner -->
    <div id="simBanner" class="hidden flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs dark:border-amber-700/60 dark:bg-amber-950/40">
        <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-200">
            <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
            <span id="simBannerText">Mode Simulasi Aktif — Perubahan hanya bersifat sementara di browser dan tidak mengubah database.</span>
        </div>
        <button type="button" id="btnResetSimBanner" class="rounded-lg bg-amber-700 px-3 py-1 text-[11px] font-bold text-white transition hover:bg-amber-800">
            Reset Simulasi
        </button>
    </div>

    <!-- =================================================================
         TAB 1: RINGKASAN EKSEKUTIF & KALENDER
         ================================================================= -->
    <div id="tab-panel-overview" role="tabpanel" aria-labelledby="tabBtnOverview" class="view-enter space-y-6">
        <!-- 4 Bento KPI Sparkline Cards -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan KPI Keuangan">
            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Pagu Efektif</div>
                        <div id="kpiPaguEfektif" class="mt-1 font-mono text-2xl font-extrabold text-slate-900 tabular-nums dark:text-white">
                            <?= SecurityHelper::e($formatRupiah($totalEfektif)) ?>
                        </div>
                    </div>
                    <span class="rounded-xl bg-orange-50 p-2 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M4 18h16M5 10v8M9 10v8M15 10v8M19 10v8M12 3l9 5H3l9-5z"/></svg>
                    </span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-2 text-[11px]">
                    <span id="kpiBlokirBadge" class="rounded-full bg-amber-500/15 px-2 py-0.5 font-mono font-semibold text-amber-700 tabular-nums dark:text-amber-400">
                        Blokir: <?= SecurityHelper::e($formatRupiah($totalBlokir)) ?>
                    </span>
                    <svg class="h-6 w-16 shrink-0" viewBox="0 0 64 24" aria-hidden="true"><polyline fill="none" stroke="#f97316" stroke-width="2" points="2,18 14,16 26,15 38,12 50,10 62,8"/></svg>
                </div>
            </div>

            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Realisasi SPPD (Aktif &amp; Selesai)</div>
                        <div id="kpiRealisasi" class="mt-1 font-mono text-2xl font-extrabold text-slate-900 tabular-nums dark:text-white">
                            <?= SecurityHelper::e($formatRupiah($totalSerapan)) ?>
                        </div>
                    </div>
                    <span class="rounded-xl bg-emerald-50 p-2 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-2 text-[11px]">
                    <span id="kpiRealisasiPct" class="rounded-full bg-emerald-500/15 px-2 py-0.5 font-mono font-semibold text-emerald-700 tabular-nums dark:text-emerald-400">
                        0,0%
                    </span>
                    <svg class="h-6 w-16 shrink-0" viewBox="0 0 64 24" aria-hidden="true"><polyline fill="none" stroke="#10b981" stroke-width="2" points="2,20 14,17 26,14 38,11 50,7 62,4"/></svg>
                </div>
            </div>

            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Menunggu SP2D (Selesai)</div>
                        <div id="kpiOutstandingNom"
                             title="<?= SecurityHelper::e($formatRupiah((float) ($pipeline['outstanding_sp2d_nominal'] ?? 0))) ?>"
                             class="mt-1 font-mono text-2xl font-extrabold text-slate-900 tabular-nums dark:text-white">
                            <?= SecurityHelper::e($formatRupiah((float) ($pipeline['outstanding_sp2d_nominal'] ?? 0))) ?>
                        </div>
                    </div>
                    <span class="rounded-xl bg-amber-50 p-2 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-2 text-[11px]">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_arsip&tahun=' . $tahun)) ?>"
                       class="rounded-full bg-amber-500/15 px-2 py-0.5 font-semibold text-amber-700 hover:underline dark:text-amber-400">
                        <span id="kpiOutstandingCount"><?= (int) ($pipeline['outstanding_sp2d_count'] ?? 0) ?></span> SPPD proses
                    </a>
                    <svg class="h-6 w-16 shrink-0" viewBox="0 0 64 24" aria-hidden="true"><polyline fill="none" stroke="#f59e0b" stroke-width="2" points="2,14 16,10 30,16 44,12 62,13"/></svg>
                </div>
            </div>

            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Sisa Pagu Efektif</div>
                        <div id="kpiSisaPagu" class="mt-1 font-mono text-2xl font-extrabold tabular-nums <?= $sisaEfektif < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?>">
                            <?= SecurityHelper::e($formatRupiah($sisaEfektif)) ?>
                        </div>
                    </div>
                    <span id="kpiSisaIconWrap" class="rounded-xl p-2 <?= $overPagu ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' ?>">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 9v1m9-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-2 text-[11px]">
                    <span id="kpiSisaBadge" class="rounded-full bg-emerald-500/15 px-2 py-0.5 font-semibold text-emerald-700 dark:text-emerald-400">Aman</span>
                    <span id="kpiSisaPct" class="font-mono text-slate-400 tabular-nums">100,0%</span>
                </div>
            </div>
        </section>

        <!-- Row 2: Kurva-S (8 col) + SP2D Pipeline Ring Gauge (4 col) -->
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div class="sikeu-card p-5 lg:col-span-8">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Kurva-S Realisasi SPPD (Bulanan &amp; Kumulatif)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Realisasi bulanan (Juta Rp) terhadap persentase kumulatif &amp; target proporsional TA <?= $tahun ?></p>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">TA <?= $tahun ?></span>
                </div>
                <div class="h-72"><canvas id="chartKurvaS"></canvas></div>
            </div>

            <div class="sikeu-card flex flex-col justify-between p-5 lg:col-span-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Progres Pemberkasan SP2D</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">SPPD Selesai TA <?= $tahun ?></p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <?= $pegawaiDinas ?> dinas hr ini
                    </span>
                </div>

                <div class="my-4 flex flex-col items-center">
                    <div class="relative h-36 w-36">
                        <svg class="h-full w-full -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
                            <circle cx="60" cy="60" r="50" fill="none" stroke="currentColor" class="text-slate-200 dark:text-slate-800" stroke-width="11"/>
                            <circle id="sp2dRingCircle" cx="60" cy="60" r="50" fill="none" stroke="#10b981" stroke-width="11" stroke-linecap="round" stroke-dasharray="314.16" stroke-dashoffset="314.16"/>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span id="sp2dRingPct" class="font-mono text-2xl font-extrabold text-slate-900 tabular-nums dark:text-white">0%</span>
                            <span class="text-[10px] font-semibold uppercase text-slate-400">SP2D Terbit</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">SP2D Terbit</span><span id="pipeCnt3" class="font-mono font-bold text-emerald-600 tabular-nums dark:text-emerald-400"><?= (int) ($pipeline['stage_3'] ?? 0) ?></span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">Tahap SPM</span><span id="pipeCnt2" class="font-mono font-bold text-sky-600 tabular-nums dark:text-sky-400"><?= (int) ($pipeline['stage_2'] ?? 0) ?></span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">Tahap SPP</span><span id="pipeCnt1" class="font-mono font-bold text-amber-600 tabular-nums dark:text-amber-400"><?= (int) ($pipeline['stage_1'] ?? 0) ?></span></div>
                    <div class="flex items-center justify-between"><span class="text-slate-600 dark:text-slate-300">Belum Ada SPP/SP2D</span><span id="pipeCnt0" class="font-mono font-bold text-slate-500 tabular-nums"><?= (int) ($pipeline['stage_0'] ?? 0) ?></span></div>
                    <?php if (!empty($availableRoutes['sppd_arsip'])): ?>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_arsip&tahun=' . $tahun)) ?>"
                           class="mt-2 block w-full rounded-lg bg-slate-100 py-2 text-center text-[11px] font-bold text-slate-700 transition hover:bg-role-primary hover:text-white dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-role-primary">
                            Buka Arsip SPPD Selesai &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Row 3: Serapan per Kategori (6 col) + Peringatan Dini (6 col) -->
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div class="sikeu-card space-y-4 p-5 lg:col-span-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Serapan per Kategori Kegiatan</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Proporsi realisasi TA <?= $tahun ?> berdasarkan 4 kategori perjalanan dinas</p>
                </div>
                <div id="kategoriBulletWrap" class="space-y-4"></div>
            </div>

            <div class="sikeu-card space-y-3 p-5 lg:col-span-6">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                        <svg class="h-4 w-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        Peringatan Dini &amp; Anomali
                    </h2>
                    <span class="text-[11px] text-slate-400">Otomatis dari data aktif</span>
                </div>
                <div id="earlyWarningList" class="space-y-2.5"></div>
            </div>
        </section>

        <!-- Row 4: Waterfall Chart (7 col) + Proporsi Mekanisme Pembayaran (5 col) -->
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div class="sikeu-card p-5 lg:col-span-7">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Waterfall Anggaran — Pagu ke Realisasi</h2>
                <p class="mb-4 text-xs text-slate-500 dark:text-slate-400">Pagu Awal &rarr; Blokir &rarr; Pagu Efektif &rarr; Realisasi SPPD &rarr; Sisa Pagu (Juta Rp)</p>
                <div class="h-64"><canvas id="chartWaterfall"></canvas></div>
            </div>

            <div class="sikeu-card flex flex-col justify-between p-5 lg:col-span-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Proporsi Mekanisme Pembayaran</h2>
                    <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">LS Pegawai, LS Bendahara, GUP Bendahara (Juta Rp)</p>
                </div>
                <div class="h-64"><canvas id="chartMekanisme"></canvas></div>
            </div>
        </section>

        <!-- Row 5: Kalender Dinas & Agenda Hari Ini -->
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12 xl:items-stretch">
            <div class="sikeu-card flex flex-col p-5 xl:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Kalender Dinas</h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($namaBulanAktif . ' ' . $tahun) ?></span>
                    </div>
                    <div class="flex items-center gap-1">
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard&tahun=' . $prevYear . '&bulan=' . $prevMonth)) ?>"
                           aria-label="Bulan sebelumnya"
                           class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">&larr;</a>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard&tahun=' . SppdModel::currentYearWita() . '&bulan=' . SppdModel::currentMonthWita())) ?>"
                           class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Hari ini</a>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard&tahun=' . $nextYear . '&bulan=' . $nextMonth)) ?>"
                           aria-label="Bulan berikutnya"
                           class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">&rarr;</a>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                    <?php foreach (SPPD_KATEGORI as $katKey): ?>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full <?= SecurityHelper::e($katStyles[$katKey]['dot']) ?>" aria-hidden="true"></span>
                            <span><?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$katKey]) ?></span>
                        </span>
                    <?php endforeach; ?>
                </div>
                <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200/80 dark:border-slate-800">
                    <div class="min-w-[600px]">
                        <div class="grid grid-cols-7 border-b border-slate-200/80 bg-slate-50/80 text-center text-xs font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                            <div class="py-2">Sen</div><div class="py-2">Sel</div><div class="py-2">Rab</div>
                            <div class="py-2">Kam</div><div class="py-2">Jum</div><div class="py-2">Sab</div><div class="py-2">Min</div>
                        </div>
                        <div id="keuanganCalendarGrid" class="grid grid-cols-7"></div>
                    </div>
                </div>
            </div>

            <div class="sikeu-card flex flex-col p-5 xl:col-span-4">
                <div class="flex items-baseline justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Agenda Hari Ini</h2>
                    <span class="font-mono text-xs text-slate-500 tabular-nums"><?= $agendaCount ?> penugasan</span>
                </div>
                <?php if ($agendaHariIni === []): ?>
                    <div class="mt-4 flex flex-1 items-center justify-center border-t border-slate-100 py-10 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        Tidak ada personil yang bertugas hari ini
                    </div>
                <?php else: ?>
                    <div class="relative mt-4 min-h-0 flex-1 border-t border-slate-200/80 dark:border-slate-800">
                        <ul class="max-h-[380px] divide-y divide-slate-100 overflow-y-auto pr-2 dark:divide-slate-800 xl:absolute xl:inset-0 xl:max-h-none">
                            <?php foreach ($agendaHariIni as $ag): ?>
                                <?php $agStyle = $katStyles[(string) ($ag['kategori_kegiatan'] ?? 'jaldis_umum')] ?? $katStyles['jaldis_umum']; ?>
                                <li class="py-3">
                                    <div class="border-l-2 pl-3 <?= SecurityHelper::e($agStyle['borderL']) ?>">
                                        <div class="flex items-baseline justify-between gap-2">
                                            <div class="min-w-0 truncate text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($ag['nama_pegawai'] ?? 'Pegawai')) ?></div>
                                            <span class="shrink-0 text-[11px] text-slate-500"><?= SecurityHelper::e((string) ($ag['kategori_label'] ?? '')) ?></span>
                                        </div>
                                        <div class="mt-0.5 truncate text-xs text-slate-600 dark:text-slate-300">
                                            <?= SecurityHelper::e((string) ($ag['tempat_tujuan'] ?? '-')) ?> &middot;
                                            <span class="font-mono text-[11px]"><?= SecurityHelper::e((string) ($ag['nomor_spt'] ?? '-')) ?></span>
                                        </div>
                                        <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                                            <span><?= SecurityHelper::e(DateHelper::formatIndoSingkat((string) $ag['tgl_berangkat'])) ?> &ndash; <?= SecurityHelper::e(DateHelper::formatIndoSingkat((string) $ag['tgl_kembali'])) ?></span>
                                            <?php if (!empty($availableRoutes['sppd_detail'])): ?>
                                                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . (int) $ag['id_sppd'])) ?>" class="font-semibold text-role-soft-text hover:underline">Detail</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Row 6: Perjalanan Dinas Terkini (Data Table Pro) -->
        <section class="space-y-3">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Perjalanan Dinas Terkini</h2>
            <?php
            $dtId = 'tableKeuanganTerkini';
            $dtSearchPlaceholder = 'Cari SPT, pegawai, atau tujuan';
            $dtFilters = [
                ['key' => 'kategori', 'label' => 'Kategori', 'options' => SPPD_KATEGORI_LABELS],
                ['key' => 'jenis', 'label' => 'Jenis', 'options' => SPPD_JENIS_LABELS],
                ['key' => 'mekanisme', 'label' => 'Mekanisme', 'options' => SPPD_MEKANISME_LABELS + ['__empty__' => 'Belum Ditentukan']],
                ['key' => 'status', 'label' => 'Status', 'options' => SppdModel::STATUS_LABELS],
            ];
            $dtPills = [];
            $dtSelectable = false;
            $dtPageSize = 10;
            $dtColumns = [
                ['label' => 'Nomor SPT', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Jenis / Mekanisme', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Tujuan', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Tanggal Dinas', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Peserta', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
                ['label' => 'Total Biaya', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
                ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ];
            $dtEmptyText = 'Belum ada perjalanan dinas tercatat';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </section>
    </div>

    <!-- =================================================================
         TAB 2: MONITORING DIPA / POK (HIERARCHICAL TREE TABLE)
         ================================================================= -->
    <div id="tab-panel-dipa" role="tabpanel" aria-labelledby="tabBtnDipa" hidden class="view-enter space-y-4">
        <div class="sikeu-card flex flex-wrap items-center justify-between gap-3 p-4 text-xs">
            <div class="relative min-w-[220px] flex-1 max-w-sm">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
                <input id="dipaSearchInput" type="text" placeholder="Cari kode akun, program, atau uraian..."
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pl-8 pr-3 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex cursor-pointer items-center gap-1.5 font-medium">
                    <input id="chkShowBlokir" type="checkbox" checked class="accent-orange-600">
                    <span>Kolom Blokir</span>
                </label>
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 dark:border-slate-700 dark:bg-slate-800">
                    <button type="button" id="btnDensityCompact" class="rounded-md px-2.5 py-1 font-semibold text-slate-500">Compact</button>
                    <button type="button" id="btnDensityComfort" class="rounded-md bg-white px-2.5 py-1 font-semibold text-role-primary shadow-sm dark:bg-slate-900">Comfortable</button>
                </div>
                <button type="button" id="btnTreeExpandAll" class="btn-secondary py-1">Buka Semua</button>
                <button type="button" id="btnTreeCollapseAll" class="btn-secondary py-1">Tutup Semua</button>
            </div>
        </div>

        <div class="sikeu-card overflow-hidden">
            <div class="max-h-[560px] overflow-auto">
                <table class="w-full min-w-[820px] border-collapse text-left text-xs">
                    <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-100 uppercase text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        <tr id="dipaTreeHeaderRow"></tr>
                    </thead>
                    <tbody id="dipaTreeBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                    <tfoot id="dipaTreeFoot" class="sticky bottom-0 z-10 border-t-2 border-orange-500 bg-slate-900 font-bold text-white"></tfoot>
                </table>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Klik baris akun MAK untuk membuka <b>Slide-Over Detail Drawer</b> (daftar SPPD terkait &amp; rincian RKKS).
        </p>
    </div>

    <!-- =================================================================
         TAB 3: SIMULATOR PERGESERAN PAGU (WHAT-IF)
         ================================================================= -->
    <div id="tab-panel-simulator" role="tabpanel" aria-labelledby="tabBtnSimulator" hidden class="view-enter space-y-5">
        <div class="sikeu-card flex flex-wrap items-center justify-between gap-4 p-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Deteksi Pagu Minus &amp; Simulator Pergeseran</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Uji pergeseran pagu antar-akun secara aman di browser tanpa mengubah database asli.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btnResetSimTab" class="btn-secondary hidden">Reset Simulasi</button>
                <button type="button" id="btnOpenSimulator" class="btn-role text-xs font-bold">
                    Buka Simulator Pergeseran Pagu
                </button>
            </div>
        </div>
        <div id="simMinusCards" class="grid grid-cols-1 gap-4 md:grid-cols-2"></div>
    </div>
</div>

<!-- Event Detail Modal (<dialog>) -->
<dialog id="modalEventDetail"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <span id="ev_kategori_dot" class="h-2 w-2 shrink-0 rounded-full" aria-hidden="true"></span>
                    <span id="ev_kategori_label"></span>
                </div>
                <h3 id="ev_nomor_spt" class="mt-2 truncate font-mono text-base font-bold text-slate-900 dark:text-white"></h3>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>
        <dl class="mt-4 divide-y divide-slate-100 text-xs dark:divide-slate-800">
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Jenis / status</dt><dd id="ev_jenis_status" class="text-right font-semibold"></dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Tujuan</dt><dd id="ev_tujuan" class="text-right font-semibold"></dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Tanggal</dt><dd id="ev_tanggal" class="text-right font-mono tabular-nums"></dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Peserta / biaya</dt><dd id="ev_peserta_biaya" class="text-right font-mono font-bold tabular-nums"></dd></div>
            <div class="pt-3"><dt class="mb-1.5 text-slate-500">Maksud perjalanan</dt><dd id="ev_maksud" class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800"></dd></div>
        </dl>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-dialog-close class="btn-secondary">Tutup</button>
            <a id="ev_detail_link" href="#" class="btn-role hidden text-xs font-bold">Buka detail SPPD</a>
        </div>
    </div>
</dialog>

<!-- Slide-Over Detail Drawer (<dialog>) -->
<dialog id="modalAccountDrawer"
        class="drawer-slide m-0 ml-auto h-full max-h-screen w-full max-w-md border-l border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 p-5 dark:border-slate-800">
            <div class="min-w-0">
                <span id="drawerKodeAkun" class="rounded bg-orange-500/15 px-2 py-0.5 font-mono text-xs font-bold text-orange-700 dark:text-orange-400"></span>
                <h3 id="drawerUraian" class="mt-1.5 text-sm font-extrabold text-slate-900 dark:text-white"></h3>
                <p id="drawerMeta" class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup drawer" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>
        <div id="drawerBody" class="flex-1 space-y-5 overflow-y-auto p-5 text-xs"></div>
        <div id="drawerFooter" class="hidden border-t border-slate-200 p-4 dark:border-slate-800"></div>
    </div>
</dialog>

<!-- Budget Simulator Modal (<dialog>) -->
<dialog id="modalBudgetSimulator"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="border-b border-slate-200 p-5 flex items-center justify-between dark:border-slate-800">
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Simulator Revisi Pergeseran Pagu (What-If)</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Simulasikan pergeseran pagu antar-akun secara aman tanpa mengubah data DIPA asli.</p>
        </div>
        <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
    </div>
    <div class="space-y-4 p-5 text-xs">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="simSrc" class="mb-1 block font-semibold text-slate-600 dark:text-slate-300">Akun Sumber (Surplus)</label>
                <select id="simSrc" data-modal-picker="off" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"></select>
            </div>
            <div>
                <label for="simDst" class="mb-1 block font-semibold text-slate-600 dark:text-slate-300">Akun Tujuan (Penerima)</label>
                <select id="simDst" data-modal-picker="off" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"></select>
            </div>
        </div>
        <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-[180px] flex-1">
                <label for="simAmt" class="mb-1 block font-semibold text-slate-600 dark:text-slate-300">Nominal Pergeseran (Rp)</label>
                <input id="simAmt" type="number" min="0" step="1000000" value="10000000"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono font-bold dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
            </div>
            <button type="button" id="btnSimAutoFill" class="rounded-xl border border-orange-200 bg-orange-50 px-3.5 py-2 font-bold text-orange-700 hover:bg-orange-100 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-400">
                Tutup Minus Otomatis
            </button>
        </div>
        <div id="simMatrixWrap" class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800"></div>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3.5 text-xs dark:border-slate-800 dark:bg-slate-950">
        <button type="button" data-dialog-close class="btn-secondary">Batal</button>
        <button type="button" id="btnSimApply" class="btn-role text-xs font-bold">Terapkan Simulasi</button>
    </div>
</dialog>

<!-- Command Palette (<dialog>, Ctrl+K) -->
<dialog id="modalCommandPalette"
        class="mt-[10vh] w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex items-center gap-2.5 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
        <svg class="h-4 w-4 shrink-0 text-role-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
        <input id="cmdPaletteInput" type="text" placeholder="Ketik kode akun, nomor SPT/SP2D, atau perintah..."
               class="w-full bg-transparent text-xs text-slate-900 focus:outline-none dark:text-white">
        <button type="button" data-dialog-close class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] dark:bg-slate-800">ESC</button>
    </div>
    <div id="cmdPaletteList" class="max-h-72 space-y-1 overflow-y-auto p-2 text-xs"></div>
</dialog>

<script id="keuanganDashboardBoot" type="application/json"><?= $bootJson ?: '{}' ?></script>
