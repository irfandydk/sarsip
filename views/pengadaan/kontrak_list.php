<?php
declare(strict_types=1);

$kontrakList = is_array($kontrakList ?? null) ? $kontrakList : [];
$tahunOptions = is_array($tahunOptions ?? null) ? $tahunOptions : [];
$canManageDeleted = !empty($canManageDeleted);
$deletedCount = (int) ($deletedCount ?? 0);
$stats = is_array($stats ?? null) ? $stats : [
    'total_kontrak' => count($kontrakList),
    'total_nilai' => 0.0,
    'lengkap_nomor' => 0,
    'rata_persen' => 0,
];
$fmtRp = static fn (mixed $v): string => 'Rp ' . number_format((int) round((float) $v), 0, ',', '.');

ob_start();
foreach ($kontrakList as $row):
    $idKon = (int) ($row['id_kontrak'] ?? 0);
    $nomor = trim((string) ($row['nomor_kontrak'] ?? ''));
    $tgl = trim((string) ($row['tanggal_kontrak'] ?? ''));
    $tahun = preg_match('/^(\d{4})-/', $tgl, $m) === 1 ? $m[1] : '';
    $namaPekerjaan = (string) ($row['nama_pekerjaan'] ?? '');
    $namaRek = trim((string) ($row['nama_perusahaan'] ?? ''));
    $kat = (string) ($row['kategori_pengadaan'] ?? 'jasa_lainnya');
    $bentuk = strtoupper(trim((string) ($row['bentuk_kontrak'] ?? 'SPK')));
    $cara = (string) ($row['cara_pembayaran'] ?? 'sekaligus');
    $jmlTermin = (int) ($row['jumlah_termin'] ?? 1);
    $nilai = (float) ($row['nilai_kontrak'] ?? 0);
    $target = (int) ($row['target_bernomor'] ?? 0);
    $bernomor = (int) ($row['total_bernomor'] ?? 0);
    $pdf = (int) ($row['total_pdf'] ?? 0);
    $persen = (int) ($row['persen_bernomor'] ?? 0);

    $kelStatus = ($target > 0 && $bernomor >= $target) ? 'lengkap' : ($bernomor > 0 ? 'sebagian' : 'belum');
    $katLabel = PengadaanKategoriService::KATEGORI[$kat] ?? $kat;
    $bentukBadge = match ($bentuk) {
        'KWT' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        'PERJ' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
        'SP' => 'border-cyan-200 bg-cyan-50 text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-300',
        default => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
    };
    $kelBadge = match ($kelStatus) {
        'lengkap' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
        'sebagian' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        default => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400',
    };
    $searchText = trim($nomor . ' ' . $namaPekerjaan . ' ' . $namaRek . ' ' . $katLabel . ' ' . $bentuk);
    ?>
    <tr data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-bentuk="<?= SecurityHelper::e($bentuk) ?>"
        data-filter-cara="<?= SecurityHelper::e($cara) ?>"
        data-filter-kelengkapan="<?= SecurityHelper::e($kelStatus) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-semibold text-slate-900 dark:text-white">
                <?= SecurityHelper::e($nomor !== '' ? $nomor : '-') ?>
            </div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                <?= SecurityHelper::e($tgl !== '' ? PengadaanCalculationService::formatTglIndo($tgl) : '-') ?>
            </div>
        </td>
        <td class="min-w-[220px]">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKon)) ?>"
               class="font-semibold text-slate-900 hover:underline dark:text-white">
                <?= SecurityHelper::e($namaPekerjaan) ?>
            </a>
            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                <span class="inline-flex items-center rounded border px-1.5 py-0.5 font-semibold <?= $bentukBadge ?>">
                    <?= SecurityHelper::e($bentuk) ?>
                </span>
                <span class="inline-flex items-center rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <?= SecurityHelper::e($katLabel) ?>
                </span>
                <span class="inline-flex items-center rounded border border-slate-200 bg-white px-1.5 py-0.5 font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    <?= $cara === 'termin' ? 'Termin (' . $jmlTermin . 'x)' : 'Sekaligus' ?>
                </span>
            </div>
        </td>
        <td class="text-xs text-slate-700 dark:text-slate-200">
            <?= SecurityHelper::e($namaRek !== '' ? $namaRek : '-') ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-bold text-slate-900 tabular-nums dark:text-white"
            data-sort-value="<?= (int) round($nilai) ?>">
            <?= SecurityHelper::e($fmtRp($nilai)) ?>
        </td>
        <td class="whitespace-nowrap text-center" data-sort-value="<?= $persen ?>">
            <span class="inline-flex items-center rounded-full border px-2 py-0.5 font-mono text-[11px] font-semibold tabular-nums <?= $kelBadge ?>">
                <?= $bernomor ?>/<?= $target ?> bernomor
            </span>
            <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400">
                <?= $pdf ?>/<?= $target ?> PDF sah
            </div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKon)) ?>"
                   class="tbl-btn-sky">
                    Detail
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_form&id=' . $idKon)) ?>"
                   class="tbl-btn-neutral">
                    Edit
                </a>
                <?php if ($canManageDeleted): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_kontrak_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Batalkan paket kontrak <?= SecurityHelper::e($nomor !== '' ? $nomor : $namaPekerjaan) ?>? Nomor surat dan berkas arsip tetap tersimpan dan dapat dipulihkan."
                          data-confirm-title="Batalkan Paket Kontrak"
                          data-confirm-ok="Ya, Batalkan"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_kontrak" value="<?= $idKon ?>">
                        <button type="submit" class="tbl-btn-danger">Batalkan</button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_pengadaan_kontrak';
$dtSearchPlaceholder = 'Cari nomor kontrak, paket pekerjaan, atau penyedia...';
$dtFilters = [
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOptions],
    ['key' => 'kategori', 'label' => 'Kategori', 'options' => PengadaanKategoriService::KATEGORI],
    ['key' => 'bentuk', 'label' => 'Bentuk', 'options' => PengadaanKategoriService::BENTUK],
    ['key' => 'cara', 'label' => 'Cara Bayar', 'options' => ['sekaligus' => 'Sekaligus', 'termin' => 'Termin']],
    ['key' => 'kelengkapan', 'label' => 'Kelengkapan', 'options' => ['lengkap' => 'Lengkap', 'sebagian' => 'Sebagian', 'belum' => 'Belum Ada']],
];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor & Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Paket Pekerjaan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Penyedia', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nilai Kontrak', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
    ['label' => 'Kelengkapan', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada paket kontrak aktif.';
?>
<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="kpi-strip flex-1 max-w-4xl grid-cols-2 sm:grid-cols-4">
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Paket Aktif</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total_kontrak'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nilai Kontrak</div>
                <div class="mt-0.5 font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($fmtRp($stats['total_nilai'])) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nomor Lengkap</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['lengkap_nomor'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Rata-rata Siap</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['rata_persen'] ?>%</div>
            </div>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <?php if ($canManageDeleted): ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_dibatalkan')) ?>"
                   class="btn-secondary text-xs">
                    Dibatalkan<?php if ($deletedCount > 0): ?> (<?= $deletedCount ?>)<?php endif; ?>
                </a>
            <?php endif; ?>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_form')) ?>"
               class="btn-role text-xs">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Buat Paket Kontrak
            </a>
        </div>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>
