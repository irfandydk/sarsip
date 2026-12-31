<?php
declare(strict_types=1);

$tahun = (int) ($tahun ?? date('Y'));
$stats = is_array($stats ?? null) ? $stats : [
    'total_paket' => 0,
    'total_nilai' => 0.0,
    'total_nilai_tahun' => 0.0,
    'total_bernomor' => 0,
    'target_bernomor' => 0,
    'total_pdf' => 0,
    'lengkap_nomor' => 0,
    'rata_kesiapan' => 0,
    'total_rekanan' => 0,
    'total_ppk' => 0,
    'total_template' => 0,
];
$recentKontrak = is_array($recentKontrak ?? null) ? $recentKontrak : [];
$byKategori = is_array($byKategori ?? null) ? $byKategori : [];

$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$fmtRp = static fn (mixed $v): string => 'Rp ' . number_format((int) round((float) $v), 0, ',', '.');
$totalNilaiAll = max(1.0, (float) ($stats['total_nilai'] ?? 0));
?>
<div class="space-y-5">
    <!-- Action Header Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">Ringkasan Pengadaan Barang &amp; Jasa</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">TA <?= $tahun ?> &middot; Monitoring kontrak, penomoran, dan kesiapan arsip sah</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kelengkapan')) ?>" class="btn-secondary text-xs">Kelengkapan Dokumen</a>
            <a href="<?= $e(AppUrlHelper::url('?page=laporan_pengadaan')) ?>" class="btn-secondary text-xs">Buku Register</a>
            <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak_form')) ?>" class="btn-role text-xs">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Buat Paket Kontrak
            </a>
        </div>
    </div>

    <!-- Compact KPI Grid -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan KPI Pengadaan">
        <div class="surface-card p-4">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Paket Aktif</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['total_paket'] ?? 0) ?></div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                <?= (int) ($stats['lengkap_nomor'] ?? 0) ?> paket bernomor lengkap
            </div>
        </div>

        <div class="surface-card p-4">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Akumulasi Nilai (Semua Tahun)</div>
            <div class="mt-1 font-mono text-xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400">
                <?= $e($fmtRp($stats['total_nilai'] ?? 0)) ?>
            </div>
            <div class="mt-1 font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                TA <?= $tahun ?>: <?= $e($fmtRp($stats['total_nilai_tahun'] ?? 0)) ?>
            </div>
        </div>

        <div class="surface-card p-4">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kesiapan Penomoran</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['rata_kesiapan'] ?? 0) ?>%</span>
                <span class="font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                    <?= (int) ($stats['total_bernomor'] ?? 0) ?>/<?= (int) ($stats['target_bernomor'] ?? 0) ?> nomor
                </span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                Arsip sah PDF: <?= (int) ($stats['total_pdf'] ?? 0) ?> berkas
            </div>
        </div>

        <div class="surface-card p-4">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mitra &amp; Pejabat</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">
                <?= (int) ($stats['total_rekanan'] ?? 0) ?>
                <span class="text-base font-normal text-slate-400">/</span>
                <?= (int) ($stats['total_ppk'] ?? 0) ?>
            </div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Penyedia &middot; Pejabat PPK/KPA &middot; <?= (int) ($stats['total_template'] ?? 0) ?> template
            </div>
        </div>
    </section>

    <!-- Main Grid: Recent Packages + Category Breakdown & Shortcuts -->
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <section class="surface-card overflow-hidden xl:col-span-8">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Paket Kontrak Terbaru</h3>
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak')) ?>" class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">Semua Paket &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Nomor &amp; Pekerjaan</th>
                            <th class="px-4 py-2.5 font-semibold">Penyedia</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Nilai Kontrak</th>
                            <th class="px-4 py-2.5 text-center font-semibold">Penomoran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if ($recentKontrak === []): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada paket kontrak aktif.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentKontrak as $idx => $row): ?>
                                <?php
                                $idKon = (int) ($row['id_kontrak'] ?? 0);
                                $nomor = trim((string) ($row['nomor_kontrak'] ?? ''));
                                $target = (int) ($row['target_bernomor'] ?? 0);
                                $bernomor = (int) ($row['total_bernomor'] ?? 0);
                                $pdf = (int) ($row['total_pdf'] ?? 0);
                                $isLengkap = ($target > 0 && $bernomor >= $target);
                                $zebra = ($idx % 2 === 1) ? 'bg-slate-50/60 dark:bg-slate-800/25' : '';
                                ?>
                                <tr class="<?= $zebra ?> hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    <td class="px-4 py-3">
                                        <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKon)) ?>"
                                           class="font-semibold text-slate-900 hover:underline dark:text-white">
                                            <?= $e((string) ($row['nama_pekerjaan'] ?? '-')) ?>
                                        </a>
                                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                            <?= $e($nomor !== '' ? $nomor : '-') ?> &middot; <?= $e(PengadaanCalculationService::formatTglIndo((string) ($row['tanggal_kontrak'] ?? ''))) ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                        <?= $e((string) ($row['nama_perusahaan'] ?? '-')) ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono font-bold text-slate-900 tabular-nums dark:text-white">
                                        <?= $e($fmtRp($row['nilai_kontrak'] ?? 0)) ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 font-mono text-[10px] font-semibold tabular-nums <?= $isLengkap ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300' ?>">
                                            <?= $bernomor ?>/<?= $target ?> nomor
                                        </span>
                                        <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400"><?= $pdf ?> PDF</div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-4 xl:col-span-4">
            <section class="surface-card p-5">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Distribusi per Kategori</h3>
                <div class="mt-4 space-y-3 text-xs">
                    <?php foreach ($byKategori as $bk): ?>
                        <?php
                        $pct = (int) round(((float) ($bk['nilai'] ?? 0) / $totalNilaiAll) * 100);
                        $cnt = (int) ($bk['count'] ?? 0);
                        ?>
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-slate-700 dark:text-slate-200"><?= $e($bk['label'] ?? '') ?></span>
                                <span class="font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400"><?= $cnt ?> pkt &middot; <?= $e($fmtRp($bk['nilai'] ?? 0)) ?></span>
                            </div>
                            <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-500" style="width: <?= $cnt > 0 ? max(4, min(100, $pct)) : 0 ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="surface-card p-5">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pintasan Modul</h3>
                <div class="mt-3 grid grid-cols-1 gap-2 text-xs">
                    <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_penyedia')) ?>" class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <span>Penyedia Barang &amp; Jasa</span>
                        <span class="font-mono text-slate-600 dark:text-slate-400"><?= (int) ($stats['total_rekanan'] ?? 0) ?> &rarr;</span>
                    </a>
                    <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template')) ?>" class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <span>Template Dokumen</span>
                        <span class="font-mono text-slate-600 dark:text-slate-400"><?= (int) ($stats['total_template'] ?? 0) ?> &rarr;</span>
                    </a>
                    <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_penomoran')) ?>" class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <span>Buku Penomoran Surat</span>
                        <span class="text-slate-600 dark:text-slate-400">&rarr;</span>
                    </a>
                    <a href="<?= $e(AppUrlHelper::url('?page=data_pejabat')) ?>" class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <span>Pejabat Satker</span>
                        <span class="font-mono text-slate-600 dark:text-slate-400"><?= (int) ($stats['total_ppk'] ?? 0) ?> &rarr;</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
</div>
