<?php
declare(strict_types=1);

$activeTab = (string) ($activeTab ?? 'jabatan');
$tahun = (int) ($tahun ?? date('Y'));
$tahunList = is_array($tahunList ?? null) ? $tahunList : [$tahun];
$totalPegawai = (int) ($totalPegawai ?? 0);
$jabatanReport = is_array($jabatanReport ?? null) ? $jabatanReport : [];
$golonganReport = is_array($golonganReport ?? null) ? $golonganReport : [];
$monitoringReport = is_array($monitoringReport ?? null) ? $monitoringReport : [];
$cutiLaporan = is_array($cutiLaporan ?? null) ? $cutiLaporan : [];

$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$fmtPct = static fn (float $n): string => str_replace('.', ',', number_format($n, 1, '.', '')) . '%';
$statusBadgeClasses = [
    'pns' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
    'pppk_penuh_waktu' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'pppk_paruh_waktu' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
];

$tabs = [
    'jabatan' => 'Statistik Jabatan & Jenjang',
    'golongan' => 'Pangkat & Golongan',
    'monitoring' => 'Monitoring BUP, KGB & Satyalancana',
    'cuti' => 'Laporan Cuti',
];
?>
<div class="space-y-5">
    <!-- Top 4-Tab Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800">
        <nav class="flex flex-wrap gap-1" aria-label="Tab Laporan Kepegawaian">
            <?php foreach ($tabs as $tKey => $tLabel): ?>
                <?php $isActive = ($activeTab === $tKey); ?>
                <a href="<?= $e(AppUrlHelper::url('?page=laporan_kepegawaian&tab=' . $tKey . '&tahun=' . $tahun)) ?>"
                   class="whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition <?= $isActive ? 'border-role-primary text-role-soft-text' : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <?= $e($tLabel) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="flex flex-wrap items-center gap-2 pb-2">
            <?php if ($activeTab === 'monitoring' || $activeTab === 'cuti'): ?>
                <form method="GET" action="<?= $e(AppUrlHelper::url('')) ?>" class="flex items-center gap-1.5">
                    <input type="hidden" name="page" value="laporan_kepegawaian">
                    <input type="hidden" name="tab" value="<?= $e($activeTab) ?>">
                    <label for="lap_kep_tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun</label>
                    <select id="lap_kep_tahun" name="tahun" data-modal-picker="off" onchange="this.form.submit()"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($tahunList as $y): ?>
                            <option value="<?= (int) $y ?>" <?= (int) $y === $tahun ? 'selected' : '' ?>><?= (int) $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>

            <button type="button"
                    popovertarget="dd_lap_kep_export"
                    aria-expanded="false"
                    class="btn-role action-dd-trigger h-9 px-3.5 text-xs">
                <span>Ekspor / Cetak</span>
                <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div id="dd_lap_kep_export" popover="auto" data-action-dd-panel class="action-dd-panel w-52">
                <?php if ($activeTab === 'cuti'): ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=cetak_laporan_cuti&tahun=' . $tahun)) ?>"
                       target="_blank"
                       class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span>Cetak Laporan</span>
                    </a>
                <?php else: ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=cetak_laporan_kepegawaian&tab=' . $activeTab . '&tahun=' . $tahun)) ?>"
                       target="_blank"
                       class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span>Cetak / Simpan PDF</span>
                    </a>
                <?php endif; ?>
                <a href="<?= $e(AppUrlHelper::url('?action=laporan_kepegawaian_export&tab=' . $activeTab . '&tahun=' . $tahun)) ?>"
                   class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-csv">CSV</span>
                    <span>Ekspor CSV</span>
                </a>
            </div>
        </div>
    </div>

    <?php if ($activeTab === 'jabatan'): ?>
        <?php
        $groups = is_array($jabatanReport['groups'] ?? null) ? $jabatanReport['groups'] : [];
        $rows = is_array($jabatanReport['rows'] ?? null) ? $jabatanReport['rows'] : [];
        $tmtTerisi = (int) ($jabatanReport['tmt_terisi'] ?? 0);
        $tmtKosong = (int) ($jabatanReport['tmt_kosong'] ?? 0);
        ?>
        <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($jabatanReport['total_pegawai'] ?? 0) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kelompok Jabatan</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($jabatanReport['total_kelompok'] ?? 0) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">TMT Jabatan Terisi</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= $tmtTerisi ?></div>
            </div>
            <a href="<?= $e(AppUrlHelper::url('?page=data_pegawai')) ?>" class="kpi-cell block transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Belum Isi TMT Jabatan</div>
                <div class="mt-0.5 flex items-baseline justify-between gap-2">
                    <span class="font-mono text-xl font-bold tabular-nums <?= $tmtKosong > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' ?>"><?= $tmtKosong ?></span>
                    <?php if ($tmtKosong > 0): ?>
                        <span class="text-[11px] font-semibold text-role-soft-text">Isi Massal &rarr;</span>
                    <?php endif; ?>
                </div>
            </a>
        </div>

        <!-- Hierarchical Group & Jenjang Recap -->
        <section class="surface-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Rekapitulasi Kelompok Jabatan &amp; Jenjang</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800 no-zebra">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-2.5 font-semibold">Kelompok / Jabatan</th>
                            <th class="px-4 py-2.5 font-semibold">Jenjang / Kelas</th>
                            <th class="px-4 py-2.5 w-44 font-semibold">Proporsi</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Jumlah</th>
                            <th class="px-5 py-2.5 text-right font-semibold">TMT Terisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($groups as $g): ?>
                            <tr class="no-zebra-row bg-slate-100/80 font-bold text-slate-900 dark:bg-slate-800/70 dark:text-white">
                                <td class="px-5 py-2.5" colspan="2"><?= $e($g['group_label']) ?></td>
                                <td class="px-4 py-2.5 font-mono text-[11px] tabular-nums"><?= $e($fmtPct((float) $g['pct'])) ?></td>
                                <td class="px-4 py-2.5 text-right font-mono tabular-nums"><?= (int) $g['count'] ?></td>
                                <td class="px-5 py-2.5 text-right font-mono text-[11px] tabular-nums"><?= (int) $g['tmt_terisi'] ?>/<?= (int) $g['count'] ?></td>
                            </tr>
                            <?php foreach ($g['items'] as $it): ?>
                                <tr class="bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800/40">
                                    <td class="pl-9 pr-4 py-2 text-slate-700 dark:text-slate-200"><?= $e($it['jabatan']) ?></td>
                                    <td class="whitespace-nowrap px-4 py-2">
                                        <?php if ($it['jenjang'] !== '-'): ?>
                                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"><?= $e($it['jenjang']) ?></span>
                                        <?php else: ?>
                                            <span class="text-slate-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-2">
                                        <div class="flex items-center gap-2">
                                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                <div class="h-full rounded-full bg-teal-600 dark:bg-teal-500" style="width: <?= max(2, min(100, (float) $it['pct'])) ?>%;"></div>
                                            </div>
                                            <span class="w-10 text-right font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400"><?= $e($fmtPct((float) $it['pct'])) ?></span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2 text-right font-mono font-semibold text-slate-900 tabular-nums dark:text-white"><?= (int) $it['count'] ?></td>
                                    <td class="whitespace-nowrap px-5 py-2 text-right font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400"><?= (int) $it['tmt_terisi'] ?>/<?= (int) $it['count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Detail Pegawai & TMT Jabatan -->
        <section class="space-y-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Pegawai per Kelompok Jabatan &amp; TMT Jabatan</h2>
            <?php
            ob_start();
            foreach ($rows as $idx => $r):
                $tj = (string) ($r['tmt_jabatan_clean'] ?? '');
                $sKey = (string) ($r['status_key'] ?? 'pns');
                ?>
                <tr data-filter-kelompok="<?= $e($r['group_key'] ?? '') ?>"
                    data-filter-jenjang="<?= $e($r['jenjang'] ?? '') ?>"
                    data-filter-unit="<?= $e($r['unit_short'] ?? '') ?>">
                    <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                    <td>
                        <div class="font-semibold text-slate-900 dark:text-white"><?= $e($r['nama_lengkap'] ?? '-') ?></div>
                        <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= $e($r['nip'] ?? '-') ?></div>
                    </td>
                    <td class="whitespace-nowrap">
                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $e($statusBadgeClasses[$sKey] ?? $statusBadgeClasses['pns']) ?>">
                            <?= $e($r['status_label'] ?? 'PNS') ?>
                        </span>
                    </td>
                    <td class="text-xs">
                        <div class="font-semibold text-slate-800 dark:text-slate-200"><?= $e($r['jabatan'] ?? '-') ?></div>
                        <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            <?= $e($r['group_label'] ?? '-') ?><?= ($r['jenjang'] ?? '-') !== '-' ? ' &middot; ' . $e($r['jenjang']) : '' ?>
                        </div>
                    </td>
                    <td class="text-xs text-slate-600 dark:text-slate-300"><?= $e($r['unit_short'] ?? '-') ?></td>
                    <td class="whitespace-nowrap font-mono text-xs tabular-nums" data-sort-value="<?= $e($tj !== '' ? $tj : '9999-99-99') ?>">
                        <?php if ($tj !== ''): ?>
                            <span class="font-semibold text-slate-800 dark:text-slate-100"><?= $e(DateHelper::formatIndo($tj)) ?></span>
                        <?php else: ?>
                            <span class="italic text-slate-400">Belum diisi</span>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs tabular-nums" data-sort-value="<?= (int) ($r['lama_menjabat_bulan'] ?? -1) ?>">
                        <?= $e($r['lama_menjabat_label'] ?? '-') ?>
                    </td>
                </tr>
            <?php
            endforeach;
            $dtRowsHtml = (string) ob_get_clean();
            $dtId = 'dt_kep_jabatan';
            $dtSearchPlaceholder = 'Cari nama, NIP, jabatan, atau jenjang...';
            $dtFilters = [
                ['key' => 'kelompok', 'label' => 'Kelompok', 'options' => $jabatanReport['group_options'] ?? []],
                ['key' => 'jenjang', 'label' => 'Jenjang', 'options' => $jabatanReport['jenjang_options'] ?? []],
                ['key' => 'unit', 'label' => 'Unit Kerja', 'options' => $jabatanReport['unit_options'] ?? []],
            ];
            $dtPills = [];
            $dtSelectable = false;
            $dtPageSize = 25;
            $dtColumns = [
                ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
                ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Jabatan / Kelompok', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Unit Kerja', 'sortable' => true, 'type' => 'text'],
                ['label' => 'TMT Jabatan', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Lama Menjabat', 'sortable' => true, 'type' => 'number'],
            ];
            $dtEmptyText = 'Tidak ada data pegawai.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </section>

    <?php elseif ($activeTab === 'golongan'): ?>
        <?php
        $summary = is_array($golonganReport['summary'] ?? null) ? $golonganReport['summary'] : [];
        $units = is_array($golonganReport['units'] ?? null) ? $golonganReport['units'] : [];
        $matrix = is_array($golonganReport['matrix'] ?? null) ? $golonganReport['matrix'] : [];
        $colTotals = is_array($golonganReport['col_totals'] ?? null) ? $golonganReport['col_totals'] : [];
        $rows = is_array($golonganReport['rows'] ?? null) ? $golonganReport['rows'] : [];
        ?>
        <div class="kpi-strip grid-cols-2 lg:grid-cols-5">
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($golonganReport['total_pegawai'] ?? 0) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Golongan IV</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($golonganReport['count_gol_4'] ?? 0) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Golongan III</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-blue-700 tabular-nums dark:text-blue-400"><?= (int) ($golonganReport['count_gol_3'] ?? 0) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Golongan II</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= (int) ($golonganReport['count_gol_2'] ?? 0) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">PPPK (Penuh / Paruh)</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400">
                    <?= (int) ($golonganReport['total_pppk_penuh'] ?? 0) ?>
                    <span class="text-slate-400">/</span>
                    <span class="text-amber-600 dark:text-amber-400"><?= (int) ($golonganReport['total_pppk_paruh'] ?? 0) ?></span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <!-- Summary by Golongan & PPPK -->
            <section class="surface-card overflow-hidden xl:col-span-5">
                <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Rekapitulasi Golongan &amp; Status</h2>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php foreach ($summary as $b): ?>
                        <div class="px-5 py-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 dark:text-white"><?= $e($b['label']) ?></span>
                                <div class="flex items-baseline gap-2 font-mono tabular-nums">
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400"><?= $e($fmtPct((float) $b['pct'])) ?></span>
                                    <span class="text-sm font-bold text-slate-900 dark:text-white"><?= (int) $b['count'] ?></span>
                                </div>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full <?= $b['is_pns'] ? 'bg-blue-600 dark:bg-blue-500' : ($b['key'] === 'PPPK_PENUH' ? 'bg-emerald-600 dark:bg-emerald-500' : 'bg-amber-500') ?>"
                                     style="width: <?= $b['count'] > 0 ? max(3, min(100, (float) $b['pct'])) : 0 ?>%;"></div>
                            </div>
                            <?php if (!empty($b['sub_items'])): ?>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <?php foreach ($b['sub_items'] as $sub): ?>
                                        <span class="inline-flex items-center gap-1 rounded border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                            <span><?= $e($sub['label']) ?>:</span>
                                            <strong><?= (int) $sub['count'] ?></strong>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Matrix Golongan × Unit Kerja -->
            <section class="surface-card overflow-hidden xl:col-span-7">
                <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Matriks Golongan / Status &times; Unit Kerja</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-800">
                        <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Golongan / Status</th>
                                <?php foreach ($units as $u): ?>
                                    <th class="px-3 py-2.5 text-right font-semibold"><?= $e($u) ?></th>
                                <?php endforeach; ?>
                                <th class="px-4 py-2.5 text-right font-semibold">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono tabular-nums dark:divide-slate-800">
                            <?php foreach ($summary as $b): ?>
                                <?php $gKey = (string) $b['key']; ?>
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-2.5 font-sans font-semibold text-slate-800 dark:text-slate-200"><?= $e($b['label']) ?></td>
                                    <?php foreach ($units as $u): ?>
                                        <?php $val = (int) ($matrix[$gKey][$u] ?? 0); ?>
                                        <td class="px-3 py-2.5 text-right <?= $val > 0 ? 'text-slate-900 dark:text-white font-semibold' : 'text-slate-400' ?>"><?= $val ?></td>
                                    <?php endforeach; ?>
                                    <td class="px-4 py-2.5 text-right font-bold text-slate-900 dark:text-white"><?= (int) $b['count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="border-t-2 border-slate-300 bg-slate-50 font-mono font-bold tabular-nums dark:border-slate-700 dark:bg-slate-800/70">
                            <tr>
                                <td class="px-4 py-2.5 font-sans">TOTAL</td>
                                <?php foreach ($units as $u): ?>
                                    <td class="px-3 py-2.5 text-right"><?= (int) ($colTotals[$u] ?? 0) ?></td>
                                <?php endforeach; ?>
                                <td class="px-4 py-2.5 text-right"><?= (int) ($golonganReport['total_pegawai'] ?? 0) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        <!-- Detail Pegawai per Golongan -->
        <section class="space-y-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Pegawai per Pangkat &amp; Golongan</h2>
            <?php
            ob_start();
            foreach ($rows as $idx => $r):
                $sKey = (string) ($r['status_key'] ?? 'pns');
                ?>
                <tr data-filter-gol="<?= $e($r['golongan_key'] ?? '') ?>"
                    data-filter-unit="<?= $e($r['unit_short'] ?? '') ?>">
                    <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                    <td>
                        <div class="font-semibold text-slate-900 dark:text-white"><?= $e($r['nama_lengkap'] ?? '-') ?></div>
                        <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= $e($r['nip'] ?? '-') ?></div>
                    </td>
                    <td class="whitespace-nowrap">
                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $e($statusBadgeClasses[$sKey] ?? $statusBadgeClasses['pns']) ?>">
                            <?= $e($r['status_label'] ?? 'PNS') ?>
                        </span>
                    </td>
                    <td class="whitespace-nowrap text-xs" data-sort-value="<?= (int) ($r['ruang_sort'] ?? 99) ?>">
                        <div class="font-semibold text-slate-800 dark:text-slate-100"><?= $e((string) ($r['pangkat_golongan'] ?? '') !== '' ? $r['pangkat_golongan'] : '-') ?></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= $e($r['golongan_label'] ?? '-') ?></div>
                    </td>
                    <td class="text-xs text-slate-700 dark:text-slate-300"><?= $e($r['jabatan'] ?? '-') ?></td>
                    <td class="text-xs text-slate-600 dark:text-slate-300"><?= $e($r['unit_short'] ?? '-') ?></td>
                </tr>
            <?php
            endforeach;
            $dtRowsHtml = (string) ob_get_clean();
            $dtId = 'dt_kep_golongan';
            $dtSearchPlaceholder = 'Cari nama, NIP, pangkat, atau golongan...';
            $dtFilters = [
                ['key' => 'gol', 'label' => 'Golongan / Status', 'options' => $golonganReport['group_options'] ?? []],
                ['key' => 'unit', 'label' => 'Unit Kerja', 'options' => $golonganReport['unit_options'] ?? []],
            ];
            $dtPills = [];
            $dtSelectable = false;
            $dtPageSize = 25;
            $dtColumns = [
                ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
                ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Pangkat / Golongan', 'sortable' => true, 'type' => 'number'],
                ['label' => 'Jabatan', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Unit Kerja', 'sortable' => true, 'type' => 'text'],
            ];
            $dtEmptyText = 'Tidak ada data pegawai.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </section>

    <?php elseif ($activeTab === 'monitoring'): ?>
        <?php
        $bupRows = is_array($monitoringReport['bup_rows'] ?? null) ? $monitoringReport['bup_rows'] : [];
        $pppkKontrakRows = is_array($monitoringReport['pppk_kontrak_rows'] ?? null) ? $monitoringReport['pppk_kontrak_rows'] : [];
        $kgbRows = is_array($monitoringReport['kgb_rows'] ?? null) ? $monitoringReport['kgb_rows'] : [];
        $slksRows = is_array($monitoringReport['slks_rows'] ?? null) ? $monitoringReport['slks_rows'] : [];
        $bupLewat = (int) ($monitoringReport['bup_lewat'] ?? 0);
        $bup2th = (int) ($monitoringReport['bup_2th'] ?? 0);
        $bup5th = (int) ($monitoringReport['bup_5th'] ?? 0);
        $kgbTahunIni = (int) ($monitoringReport['kgb_tahun_ini'] ?? 0);
        $kgbSegera = (int) ($monitoringReport['kgb_segera'] ?? 0);
        $slksKandidat = (int) ($monitoringReport['slks_kandidat_tahun_ini'] ?? 0);
        ?>
        <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">BUP &le; 2 Tahun</div>
                <div class="mt-0.5 flex items-baseline gap-2">
                    <span class="font-mono text-xl font-bold tabular-nums <?= ($bupLewat + $bup2th) > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' ?>"><?= $bup2th ?></span>
                    <?php if ($bupLewat > 0): ?>
                        <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">+<?= $bupLewat ?> lewat</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">BUP 2&ndash;5 Tahun</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-amber-600 tabular-nums dark:text-amber-400"><?= $bup5th ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Jadwal KGB <?= $tahun ?></div>
                <div class="mt-0.5 flex items-baseline gap-2">
                    <span class="font-mono text-xl font-bold text-blue-700 tabular-nums dark:text-blue-400"><?= $kgbTahunIni ?></span>
                    <span class="font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400"><?= $kgbSegera ?> &le; 6 bln</span>
                </div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kandidat Satyalancana <?= $tahun ?></div>
                <div class="mt-0.5 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= $slksKandidat ?></div>
            </div>
        </div>

        <!-- Monitoring Sub-section Switcher -->
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis Monitoring">
            <button type="button" role="tab" data-mon-tab="bup" data-mon-dt="dt_mon_bup" aria-selected="true"
                    class="rounded-lg bg-role-primary px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition">
                Proyeksi Pensiun / BUP (<?= count($bupRows) ?>)
            </button>
            <button type="button" role="tab" data-mon-tab="kgb" data-mon-dt="dt_mon_kgb" aria-selected="false"
                    class="rounded-lg bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                Jadwal KGB 2 Tahun (<?= count($kgbRows) ?>)
            </button>
            <button type="button" role="tab" data-mon-tab="slks" data-mon-dt="dt_mon_slks" aria-selected="false"
                    class="rounded-lg bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                Satyalancana 10/20/30 Th (<?= count($slksRows) ?>)
            </button>
        </div>

        <!-- Panel BUP -->
        <div id="mon-panel-bup" class="space-y-2">
            <?php if ($pppkKontrakRows !== []): ?>
                <div class="rounded-lg border border-sky-200 bg-sky-50/80 px-3.5 py-2 text-xs text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200">
                    Proyeksi Pensiun BUP hanya mencakup <strong>PNS</strong>. Sebanyak <strong><?= count($pppkKontrakRows) ?> pegawai PPPK</strong> (Penuh &amp; Paruh Waktu) dipisahkan karena mengikuti masa perjanjian kontrak kerja.
                </div>
            <?php endif; ?>
            <?php
            ob_start();
            foreach ($bupRows as $idx => $r):
                $bs = (string) ($r['bup_status'] ?? 'aman');
                $bsBadge = match ($bs) {
                    'lewat' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-500/20 dark:text-rose-300 dark:border-rose-500/30',
                    'segera' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
                    'mendekati' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                    default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                };
                ?>
                <tr data-filter-bup="<?= $e($bs) ?>">
                    <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                    <td>
                        <div class="font-semibold text-slate-900 dark:text-white"><?= $e($r['nama_lengkap']) ?></div>
                        <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= $e($r['nip']) ?></div>
                    </td>
                    <td class="text-xs text-slate-700 dark:text-slate-300">
                        <div><?= $e($r['jabatan']) ?></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= $e($r['unit_short']) ?></div>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs tabular-nums" data-sort-value="<?= $e($r['tanggal_lahir']) ?>">
                        <div><?= $e(DateHelper::formatIndo($r['tanggal_lahir'])) ?></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Usia <?= (int) $r['umur_tahun'] ?> th &middot; BUP <?= (int) $r['bup_usia'] ?> th</div>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs font-bold tabular-nums" data-sort-value="<?= $e($r['tmt_pensiun']) ?>">
                        <?= $e(DateHelper::formatIndo($r['tmt_pensiun'])) ?>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs tabular-nums" data-sort-value="<?= (int) $r['bulan_tersisa'] ?>">
                        <?= $e($r['sisa_label']) ?>
                    </td>
                    <td class="whitespace-nowrap">
                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $e($bsBadge) ?>">
                            <?= $e($r['bup_status_label']) ?>
                        </span>
                    </td>
                </tr>
            <?php
            endforeach;
            $dtRowsHtml = (string) ob_get_clean();
            $dtId = 'dt_mon_bup';
            $dtSearchPlaceholder = 'Cari nama, NIP, jabatan...';
            $dtFilters = [];
            $dtPills = [
                'key' => 'bup',
                'items' => [
                    ['value' => 'ALL', 'label' => 'Semua'],
                    ['value' => 'lewat', 'label' => 'Lewat'],
                    ['value' => 'segera', 'label' => '≤ 2 Tahun'],
                    ['value' => 'mendekati', 'label' => '2–5 Tahun'],
                    ['value' => 'aman', 'label' => '> 5 Tahun'],
                ],
            ];
            $dtSelectable = false;
            $dtPageSize = 25;
            $dtColumns = [
                ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
                ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Jabatan / Unit', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Tgl Lahir / BUP', 'sortable' => true, 'type' => 'text'],
                ['label' => 'TMT Pensiun', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Sisa Waktu', 'sortable' => true, 'type' => 'number'],
                ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ];
            $dtEmptyText = 'Belum ada data tanggal lahir pegawai.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </div>

        <!-- Panel KGB -->
        <div id="mon-panel-kgb" hidden>
            <?php
            ob_start();
            foreach ($kgbRows as $idx => $r):
                $ks = (string) ($r['kgb_status'] ?? 'terjadwal');
                $ksBadge = match ($ks) {
                    'segera' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                    'tahun_ini' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
                    default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                };
                ?>
                <tr data-filter-kgb="<?= $e($ks) ?>" data-filter-kgb-tahun="<?= !empty($r['jatuh_tahun_acuan']) ? 'ya' : 'tidak' ?>">
                    <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                    <td>
                        <div class="font-semibold text-slate-900 dark:text-white"><?= $e($r['nama_lengkap']) ?></div>
                        <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= $e($r['nip']) ?></div>
                    </td>
                    <td class="whitespace-nowrap text-xs">
                        <div class="font-semibold text-slate-800 dark:text-slate-200"><?= $e($r['pangkat_golongan']) ?></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= $e($r['status_label']) ?></div>
                    </td>
                    <td class="text-xs text-slate-600 dark:text-slate-300"><?= $e($r['unit_short']) ?></td>
                    <td class="whitespace-nowrap font-mono text-xs tabular-nums" data-sort-value="<?= $e($r['tmt_cpns']) ?>">
                        <div><?= $e(DateHelper::formatIndo($r['tmt_cpns'])) ?></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">MK: <?= $e($r['masa_kerja_label']) ?></div>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs font-bold tabular-nums" data-sort-value="<?= $e(!empty($r['tgl_tahun_acuan']) ? $r['tgl_tahun_acuan'] : $r['kgb_berikutnya']) ?>">
                        <div><?= $e(DateHelper::formatIndo($r['kgb_berikutnya'])) ?></div>
                        <?php if (!empty($r['tgl_tahun_acuan']) && $r['tgl_tahun_acuan'] !== $r['kgb_berikutnya']): ?>
                            <div class="text-[11px] font-medium text-blue-700 dark:text-blue-400">Acuan <?= $tahun ?>: <?= $e(DateHelper::formatIndo($r['tgl_tahun_acuan'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap">
                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $e($ksBadge) ?>">
                            <?= $e($r['kgb_status_label']) ?>
                        </span>
                    </td>
                </tr>
            <?php
            endforeach;
            $dtRowsHtml = (string) ob_get_clean();
            $dtId = 'dt_mon_kgb';
            $dtSearchPlaceholder = 'Cari nama, NIP, pangkat...';
            $dtFilters = [];
            $dtPills = [
                'key' => 'kgb-tahun',
                'items' => [
                    ['value' => 'ALL', 'label' => 'Semua'],
                    ['value' => 'ya', 'label' => 'Jatuh Tahun ' . $tahun],
                ],
            ];
            $dtSelectable = false;
            $dtPageSize = 25;
            $dtColumns = [
                ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
                ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Pangkat / Status', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Unit Kerja', 'sortable' => true, 'type' => 'text'],
                ['label' => 'TMT CPNS / MK', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Estimasi KGB Berikutnya', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ];
            $dtEmptyText = 'Belum ada data jadwal KGB.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </div>

        <!-- Panel Satyalancana -->
        <div id="mon-panel-slks" hidden>
            <?php
            ob_start();
            foreach ($slksRows as $idx => $r):
                $isKand = !empty($r['kandidat_tahun_ini']);
                ?>
                <tr data-filter-slks="<?= $isKand ? 'kandidat' : 'lainnya' ?>">
                    <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                    <td>
                        <div class="font-semibold text-slate-900 dark:text-white"><?= $e($r['nama_lengkap']) ?></div>
                        <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= $e($r['nip']) ?></div>
                    </td>
                    <td class="text-xs text-slate-700 dark:text-slate-300">
                        <div><?= $e($r['pangkat_golongan']) ?></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= $e($r['unit_short']) ?></div>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs tabular-nums" data-sort-value="<?= $e($r['tmt_cpns']) ?>">
                        <?= $e(DateHelper::formatIndo($r['tmt_cpns'])) ?>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs font-semibold tabular-nums" data-sort-value="<?= (int) $r['masa_kerja_tahun'] ?>">
                        <?= $e($r['masa_kerja_label']) ?>
                    </td>
                    <td class="whitespace-nowrap text-xs font-medium text-slate-800 dark:text-slate-200">
                        <?= $e($r['tingkat_sekarang']) ?>
                    </td>
                    <td class="whitespace-nowrap text-xs">
                        <?php if ($isKand): ?>
                            <span class="inline-flex rounded-full border border-teal-200 bg-teal-50 px-2 py-0.5 text-[10px] font-bold text-teal-800 dark:border-teal-500/30 dark:bg-teal-500/15 dark:text-teal-300">
                                Kandidat <?= $tahun ?>: <?= $e($r['kandidat_label']) ?>
                            </span>
                        <?php elseif ($r['tgl_milestone'] !== ''): ?>
                            <span class="font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-400">
                                <?= $e($r['target_tingkat']) ?> &middot; <?= $e(DateHelper::formatIndo($r['tgl_milestone'])) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-slate-400"><?= $e($r['target_tingkat']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php
            endforeach;
            $dtRowsHtml = (string) ob_get_clean();
            $dtId = 'dt_mon_slks';
            $dtSearchPlaceholder = 'Cari nama, NIP, pangkat...';
            $dtFilters = [];
            $dtPills = [
                'key' => 'slks',
                'items' => [
                    ['value' => 'ALL', 'label' => 'Semua PNS'],
                    ['value' => 'kandidat', 'label' => 'Kandidat ' . $tahun],
                ],
            ];
            $dtSelectable = false;
            $dtPageSize = 25;
            $dtColumns = [
                ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
                ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Pangkat / Unit', 'sortable' => true, 'type' => 'text'],
                ['label' => 'TMT CPNS', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Masa Kerja', 'sortable' => true, 'type' => 'number'],
                ['label' => 'Tingkat Saat Ini', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Target / Kandidat', 'sortable' => true, 'type' => 'text'],
            ];
            $dtEmptyText = 'Belum ada data PNS untuk perhitungan Satyalancana.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const buttons = Array.from(document.querySelectorAll('[data-mon-tab]'));
            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const target = btn.getAttribute('data-mon-tab') || 'bup';
                    const dtId = btn.getAttribute('data-mon-dt') || '';
                    ['bup', 'kgb', 'slks'].forEach(function (name) {
                        const panel = document.getElementById('mon-panel-' + name);
                        if (panel) panel.hidden = (name !== target);
                    });
                    buttons.forEach(function (b) {
                        const active = b === btn;
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                        b.className = active
                            ? 'rounded-lg bg-role-primary px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition'
                            : 'rounded-lg bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700';
                    });
                    if (dtId && window.DataTablePro && typeof window.DataTablePro.getInstance === 'function') {
                        const inst = window.DataTablePro.getInstance(dtId);
                        if (inst && typeof inst.resetColumnWidths === 'function') {
                            inst.resetColumnWidths();
                        }
                    }
                });
            });
        });
        </script>

    <?php else: ?>
        <?php
        $sumTahunan = 0;
        $sumLainnya = 0;
        foreach ($cutiLaporan as $r) {
            $sumTahunan += (int) ($r['tahunan_diambil'] ?? 0);
            $sumLainnya += (int) ($r['lainnya_diambil'] ?? 0);
        }
        ?>
        <div class="kpi-strip grid-cols-1 sm:grid-cols-3">
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Pegawai</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= count($cutiLaporan) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Cuti Tahunan Diambil (<?= $tahun ?>)</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= $sumTahunan ?> hr</div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Cuti Lainnya Diambil (<?= $tahun ?>)</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-amber-600 tabular-nums dark:text-amber-400"><?= $sumLainnya ?> hr</div>
            </div>
        </div>

        <?php
        ob_start();
        foreach ($cutiLaporan as $idx => $row):
            $tDiambil = (int) ($row['tahunan_diambil'] ?? 0);
            $lDiambil = (int) ($row['lainnya_diambil'] ?? 0);
            $sisa = (int) ($row['total_sisa'] ?? 0);
            $riwayat = is_array($row['riwayat'] ?? null) ? $row['riwayat'] : [];
            $statusKey = $sisa <= 0 ? 'habis' : ($sisa <= 4 ? 'menipis' : 'aman');
            ?>
            <tr data-filter-status="<?= $e($statusKey) ?>">
                <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                <td>
                    <div class="font-semibold text-slate-900 dark:text-white"><?= $e($row['nama_lengkap'] ?? '-') ?></div>
                    <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">NIP. <?= $e($row['nip'] ?? '-') ?></div>
                </td>
                <td class="text-xs text-slate-600 dark:text-slate-300"><?= $e($row['jabatan'] ?? '-') ?></td>
                <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums" data-sort-value="<?= $tDiambil ?>"><?= $tDiambil ?> hr</td>
                <td class="whitespace-nowrap text-center font-mono text-xs font-semibold tabular-nums" data-sort-value="<?= $lDiambil ?>"><?= $lDiambil ?> hr</td>
                <td class="text-xs">
                    <?php if ($riwayat === []): ?>
                        <span class="italic text-slate-400">Belum ada cuti disetujui</span>
                    <?php else: ?>
                        <ul class="space-y-0.5 text-[11px] text-slate-700 dark:text-slate-300">
                            <?php foreach ($riwayat as $item): ?>
                                <li>
                                    &bull; <span class="font-semibold"><?= $e($item['nama_jenis'] ?? '-') ?></span>
                                    (<?= (int) ($item['total_hari'] ?? 0) ?> hr):
                                    <?= $e(DateHelper::formatIndo((string) ($item['tgl_mulai'] ?? ''))) ?>
                                    s.d.
                                    <?= $e(DateHelper::formatIndo((string) ($item['tgl_selesai'] ?? ''))) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </td>
                <td class="whitespace-nowrap text-center font-mono text-sm font-bold tabular-nums" data-sort-value="<?= $sisa ?>"><?= $sisa ?> hr</td>
                <td class="whitespace-nowrap text-center">
                    <?php if ($statusKey === 'habis'): ?>
                        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">Habis</span>
                    <?php elseif ($statusKey === 'menipis'): ?>
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Menipis</span>
                    <?php else: ?>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Tersedia</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php
        endforeach;
        $dtRowsHtml = (string) ob_get_clean();
        $dtId = 'tableLaporanCuti';
        $dtSearchPlaceholder = 'Cari nama, NIP, jabatan, riwayat cuti...';
        $dtFilters = [];
        $dtPills = [
            'key' => 'status',
            'items' => [
                ['value' => 'ALL', 'label' => 'Semua'],
                ['value' => 'aman', 'label' => 'Tersedia'],
                ['value' => 'menipis', 'label' => 'Menipis'],
                ['value' => 'habis', 'label' => 'Habis'],
            ],
        ];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
            ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Jabatan', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Tahunan', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
            ['label' => 'Lainnya', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
            ['label' => 'Riwayat Disetujui', 'sortable' => false],
            ['label' => 'Total Sisa', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
            ['label' => 'Status', 'sortable' => true, 'class' => 'text-center'],
        ];
        $dtEmptyText = 'Belum ada data pegawai.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php endif; ?>
</div>
