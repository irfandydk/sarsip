<?php
declare(strict_types=1);

$rows = is_array($rows ?? null) ? $rows : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [];
$ppkOptions = is_array($ppkOptions ?? null) ? $ppkOptions : [];
$rekananOptions = is_array($rekananOptions ?? null) ? $rekananOptions : [];
$filters = is_array($filters ?? null) ? $filters : [
    'tahun' => '', 'ppk_id' => 0, 'rekanan_id' => 0, 'cara_bayar' => 'semua', 'status' => 'semua', 'kategori' => 'semua', 'bentuk' => 'semua', 'q' => '',
];
$summary = is_array($summary ?? null) ? $summary : [
    'total_paket' => 0, 'total_nilai' => 0.0, 'total_dpp' => 0.0, 'total_ppn' => 0.0, 'count_lengkap' => 0, 'count_ada_pdf' => 0,
];
$printUrl = (string) ($printUrl ?? AppUrlHelper::url('?page=cetak_laporan_pengadaan'));
$excelUrl = (string) ($excelUrl ?? AppUrlHelper::url('?page=laporan_pengadaan_excel'));

$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$fmtRp = static fn (mixed $v): string => 'Rp ' . number_format((int) round((float) $v), 0, ',', '.');

ob_start();
foreach ($rows as $idx => $r):
    $idKon = (int) ($r['id_kontrak'] ?? 0);
    $nomor = trim((string) ($r['nomor_kontrak'] ?? ''));
    $tgl = trim((string) ($r['tanggal_kontrak'] ?? ''));
    $caraLabel = (($r['cara_pembayaran'] ?? 'sekaligus') === 'termin')
        ? 'Termin (' . max(1, (int) ($r['jumlah_termin'] ?? 1)) . 'x)'
        : 'Sekaligus';
    $isLengkap = !empty($r['is_lengkap']);
    $bernomor = (int) ($r['total_bernomor'] ?? 0);
    $targetDok = (int) ($r['target_dok'] ?? 0);
    $pdf = (int) ($r['total_pdf'] ?? 0);
    $searchText = trim($nomor . ' ' . ($r['nama_pekerjaan'] ?? '') . ' ' . ($r['nama_perusahaan'] ?? '') . ' ' . ($r['nama_ppk'] ?? ''));
    ?>
    <tr data-search="<?= $e($searchText) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="whitespace-nowrap" data-sort-value="<?= $e($nomor) ?>">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= $e($nomor !== '' ? $nomor : '-') ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                <?= $e($tgl !== '' ? PengadaanCalculationService::formatTglIndo($tgl) : '-') ?>
            </div>
        </td>
        <td class="min-w-[210px] text-xs">
            <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKon)) ?>" class="font-semibold text-slate-900 hover:underline dark:text-white">
                <?= $e($r['nama_pekerjaan'] ?? '-') ?>
            </a>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                <?= (int) ($r['waktu_pelaksanaan'] ?? 0) ?> hari &middot; <?= $e($caraLabel) ?>
            </div>
        </td>
        <td class="text-xs text-slate-700 dark:text-slate-200">
            <div class="font-medium"><?= $e($r['nama_perusahaan'] ?? '-') ?></div>
            <div class="mt-0.5 font-mono text-[10px] text-slate-500 dark:text-slate-400"><?= $e($r['npwp'] ?? '-') ?></div>
        </td>
        <td class="text-xs text-slate-700 dark:text-slate-200">
            <div class="font-medium"><?= $e($r['nama_ppk'] ?? '-') ?></div>
            <div class="mt-0.5 font-mono text-[10px] text-slate-500 dark:text-slate-400"><?= $e($r['nip_ppk'] ?? '-') ?></div>
        </td>
        <td class="whitespace-nowrap text-right" data-sort-value="<?= (int) round((float) ($r['nilai_kontrak'] ?? 0)) ?>">
            <div class="font-mono text-xs font-bold text-slate-900 tabular-nums dark:text-white"><?= $e($fmtRp($r['nilai_kontrak'] ?? 0)) ?></div>
            <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400">DPP <?= $e($fmtRp($r['calc_dpp'] ?? 0)) ?></div>
        </td>
        <td class="whitespace-nowrap text-center">
            <span class="inline-flex rounded-full border px-2 py-0.5 font-mono text-[10px] font-semibold tabular-nums <?= $isLengkap ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300' ?>">
                <?= $bernomor ?>/<?= $targetDok ?>
            </span>
            <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400"><?= $pdf ?> PDF</div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKon)) ?>" class="tbl-btn-sky">Detail</a>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_laporan_pengadaan';
$dtSearchPlaceholder = 'Cari cepat di tabel register...';
$dtFilters = [];
$dtPageSize = 25;
$dtColumns = [
    ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
    ['label' => 'Nomor & Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Paket Pekerjaan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Penyedia', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Pejabat PPK', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nilai Kontrak', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
    ['label' => 'Naskah', 'sortable' => false, 'class' => 'text-center'],
    ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right'],
];
$dtEmptyText = 'Tidak ada kontrak pengadaan yang cocok dengan filter terpilih.';
?>
<div class="space-y-4">
    <!-- Filter & Actions Card -->
    <section class="surface-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Filter Buku Register Pengadaan</h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= $e(AppUrlHelper::url('?page=laporan_pengadaan')) ?>" class="btn-secondary h-9 text-xs">Reset Filter</a>
                <button type="button"
                        popovertarget="dd_lap_pg_export"
                        aria-expanded="false"
                        class="btn-role action-dd-trigger h-9 px-3.5 text-xs font-bold">
                    <span>Ekspor / Cetak</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_lap_pg_export" popover="auto" data-action-dd-panel class="action-dd-panel w-60">
                    <a href="<?= $e($printUrl) ?>" target="_blank" rel="noopener" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span>Cetak Register (A4 Landscape)</span>
                    </a>
                    <a href="<?= $e($excelUrl) ?>" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-xlsx">XLS</span>
                        <span>Ekspor Excel (.xls)</span>
                    </a>
                </div>
            </div>
        </div>

        <form method="GET" action="<?= $e(AppUrlHelper::url('')) ?>" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="hidden" name="page" value="laporan_pengadaan">

            <div>
                <label for="lp_tahun" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun</label>
                <select id="lp_tahun" onchange="this.form.submit()" name="tahun" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="all" <?= ((string) ($filters['tahun'] ?? '') === '' || (int) ($filters['tahun'] ?? 0) === 0) ? 'selected' : '' ?>>Semua Tahun</option>
                    <?php foreach ($tahunList as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= ((string) $yr === (string) $filters['tahun']) ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lp_ppk" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Pejabat PPK</label>
                <select id="lp_ppk" onchange="this.form.submit()" name="ppk_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="0">Semua PPK</option>
                    <?php foreach ($ppkOptions as $p): ?>
                        <option value="<?= (int) ($p['id_pejabat'] ?? 0) ?>" <?= ((int) ($p['id_pejabat'] ?? 0) === (int) $filters['ppk_id']) ? 'selected' : '' ?>>
                            <?= $e($p['nama_lengkap'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lp_rekanan" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Penyedia</label>
                <select id="lp_rekanan" onchange="this.form.submit()" name="rekanan_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="0">Semua Penyedia</option>
                    <?php foreach ($rekananOptions as $rk): ?>
                        <option value="<?= (int) ($rk['id_rekanan'] ?? 0) ?>" <?= ((int) ($rk['id_rekanan'] ?? 0) === (int) $filters['rekanan_id']) ? 'selected' : '' ?>>
                            <?= $e($rk['nama_perusahaan'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lp_cara" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Cara Bayar</label>
                <select id="lp_cara" onchange="this.form.submit()" name="cara_bayar" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="semua" <?= ($filters['cara_bayar'] === 'semua') ? 'selected' : '' ?>>Semua</option>
                    <option value="sekaligus" <?= ($filters['cara_bayar'] === 'sekaligus') ? 'selected' : '' ?>>Sekaligus</option>
                    <option value="termin" <?= ($filters['cara_bayar'] === 'termin') ? 'selected' : '' ?>>Termin</option>
                </select>
            </div>

            <div>
                <label for="lp_status" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Status Naskah</label>
                <select id="lp_status" onchange="this.form.submit()" name="status" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="semua" <?= ($filters['status'] === 'semua') ? 'selected' : '' ?>>Semua</option>
                    <option value="lengkap" <?= ($filters['status'] === 'lengkap') ? 'selected' : '' ?>>Lengkap 100%</option>
                    <option value="berjalan" <?= ($filters['status'] === 'berjalan') ? 'selected' : '' ?>>Belum Lengkap</option>
                    <option value="ada_pdf" <?= ($filters['status'] === 'ada_pdf') ? 'selected' : '' ?>>Ada PDF Sah</option>
                </select>
            </div>

            <div>
                <label for="lp_kategori" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Kategori</label>
                <select id="lp_kategori" name="kategori" data-modal-picker="off" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="semua" <?= (($filters['kategori'] ?? 'semua') === 'semua') ? 'selected' : '' ?>>Semua</option>
                    <?php foreach (PengadaanKategoriService::KATEGORI as $kKey => $kLabel): ?>
                        <option value="<?= $e($kKey) ?>" <?= (($filters['kategori'] ?? 'semua') === $kKey) ? 'selected' : '' ?>><?= $e($kLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="lp_bentuk" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Bentuk</label>
                <select id="lp_bentuk" name="bentuk" data-modal-picker="off" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="semua" <?= (strtoupper((string) ($filters['bentuk'] ?? 'semua')) === 'SEMUA') ? 'selected' : '' ?>>Semua</option>
                    <?php foreach (['SPK' => 'SPK', 'PERJ' => 'Perjanjian', 'KWT' => 'Kuitansi', 'SP' => 'Surat Pesanan'] as $bKey => $bLabel): ?>
                        <option value="<?= $e($bKey) ?>" <?= (strtoupper((string) ($filters['bentuk'] ?? 'semua')) === $bKey) ? 'selected' : '' ?>><?= $e($bLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label for="lp_q" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Cari</label>
                    <input id="lp_q" type="text" name="q" value="<?= $e($filters['q']) ?>" placeholder="Paket / nomor..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <button type="submit" class="btn-role shrink-0 px-3 py-2 text-xs font-bold">Filter</button>
            </div>
        </form>
    </section>

    <!-- Summary Strip -->
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="surface-card p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Paket</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $summary['total_paket'] ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= (int) $summary['count_lengkap'] ?> lengkap &middot; <?= (int) $summary['count_ada_pdf'] ?> ada PDF</div>
        </div>
        <div class="surface-card p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Nilai Kontrak</div>
            <div class="mt-1 font-mono text-xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400"><?= $e($fmtRp($summary['total_nilai'])) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Termasuk PPN 12%</div>
        </div>
        <div class="surface-card p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total DPP</div>
            <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= $e($fmtRp($summary['total_dpp'])) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Dasar Pengenaan Pajak</div>
        </div>
        <div class="surface-card p-4">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total PPN 12%</div>
            <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= $e($fmtRp($summary['total_ppn'])) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">11/12 &times; DPP &times; 12%</div>
        </div>
    </section>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>
