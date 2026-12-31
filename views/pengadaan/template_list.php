<?php
declare(strict_types=1);

$templates = is_array($templates ?? null) ? $templates : [];
$kategoriLabels = is_array($kategoriLabels ?? null) ? $kategoriLabels : [];
$faseOptions = is_array($faseOptions ?? null) ? $faseOptions : [];
$stats = is_array($stats ?? null) ? $stats : ['total' => count($templates), 'kode_unik' => 0, 'bernomor' => 0, 'customized' => 0];
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);

$faseMap = [];
foreach ($faseOptions as $f) {
    $faseMap[$f] = $f;
}

ob_start();
foreach ($templates as $tpl):
    $idTpl = (int) ($tpl['id_template'] ?? 0);
    $kode = (string) ($tpl['kode_dokumen'] ?? '');
    $kat = (string) ($tpl['kategori'] ?? 'jasa_lainnya');
    $katLabel = $kategoriLabels[$kat] ?? $kat;
    $nama = (string) ($tpl['nama_dokumen'] ?? '');
    $fase = (string) ($tpl['fase'] ?? '');
    $isNumbered = !empty($tpl['is_numbered']);
    $useKop = !empty($tpl['use_kop']);
    $isCustom = !empty($tpl['is_custom']);
    $isCustomized = ((string) ($tpl['blocks_json'] ?? '') !== (string) ($tpl['default_blocks_json'] ?? ''));
    $searchText = trim($kode . ' ' . $nama . ' ' . $katLabel . ' ' . $fase);
    ?>
    <tr data-filter-fase="<?= $e($fase) ?>"
        data-filter-kategori="<?= $e($kat) ?>"
        data-filter-nomor="<?= $isNumbered ? '1' : '0' ?>"
        data-search="<?= $e($searchText) ?>">
        <td class="whitespace-nowrap">
            <span class="inline-flex items-center rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <?= $e($kode) ?>
            </span>
        </td>
        <td class="min-w-[230px]">
            <div class="font-semibold text-slate-900 dark:text-white"><?= $e($nama) ?></div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <?= $useKop ? 'KOP E-SAR' : 'Lampiran (Tanpa KOP)' ?>
                </span>
                <?php if ($isCustom): ?>
                    <span class="rounded border border-violet-200 bg-violet-50 px-1.5 py-0.5 font-semibold text-violet-800 dark:border-violet-500/30 dark:bg-violet-500/15 dark:text-violet-300">
                        Kustom
                    </span>
                <?php endif; ?>
                <?php if ($isCustomized): ?>
                    <span class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                        Dimodifikasi
                    </span>
                <?php else: ?>
                    <span class="rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                        Standar
                    </span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-700 dark:text-slate-200"><?= $e($katLabel) ?></td>
        <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300"><?= $e($fase) ?></td>
        <td class="whitespace-nowrap text-center">
            <?php if ($isNumbered): ?>
                <span class="inline-flex rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">Bernomor</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Tanpa Nomor</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1">
                <a href="<?= $e(AppUrlHelper::url('?page=doc_canvas&doc_type=pengadaan_tpl&ref_id=' . $idTpl . '&preview=1')) ?>"
                   target="_blank"
                   rel="noopener"
                   class="tbl-btn-sky px-2 py-1 text-[11px]"
                   title="Pratinjau template di Canvas">
                    Pratinjau
                </a>
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $idTpl)) ?>"
                   class="tbl-btn-neutral px-2 py-1 text-[11px]"
                   title="Edit redaksi template">
                    Edit
                </a>
                <details class="relative inline-block text-left">
                    <summary class="tbl-btn-neutral inline-flex cursor-pointer list-none items-center px-2 py-1 text-[11px]"
                             aria-label="Aksi lainnya untuk template <?= $e($kode) ?>">&#8943;</summary>
                    <div class="absolute right-0 z-30 mt-1 w-44 rounded-lg border border-slate-200 bg-white p-1 text-left shadow-lg dark:border-slate-700 dark:bg-slate-900">
                        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_duplicate')) ?>" method="POST">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_template" value="<?= $idTpl ?>">
                            <button type="submit" class="block w-full rounded px-2 py-1.5 text-left text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Duplikat</button>
                        </form>
                        <a href="<?= $e(AppUrlHelper::url('?action=pengadaan_template_export&id=' . $idTpl)) ?>"
                           class="block rounded px-2 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Export JSON</a>
                        <?php if ($isCustom): ?>
                            <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_delete')) ?>"
                                  method="POST"
                                  data-confirm="Hapus template kustom <?= $e($kode) ?> (<?= $e($katLabel) ?>)? Template pabrik tidak terpengaruh."
                                  data-confirm-title="Hapus Template Kustom"
                                  data-confirm-ok="Ya, Hapus"
                                  data-confirm-danger="1">
                                <?= CsrfHelper::field() ?>
                                <input type="hidden" name="id_template" value="<?= $idTpl ?>">
                                <button type="submit" class="block w-full rounded px-2 py-1.5 text-left text-[11px] font-semibold text-red-700 hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-500/10">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </details>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_pengadaan_template';
$dtSearchPlaceholder = 'Cari kode, nama dokumen, kategori, atau fase...';
$dtFilters = [
    ['key' => 'fase', 'label' => 'Fase', 'options' => $faseMap],
    ['key' => 'kategori', 'label' => 'Varian', 'options' => $kategoriLabels],
    ['key' => 'nomor', 'label' => 'Penomoran', 'options' => ['1' => 'Bernomor', '0' => 'Tanpa Nomor']],
];
$dtPageSize = 25;
$dtColumns = [
    ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nama Dokumen', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Varian Kategori', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Fase', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nomor', 'sortable' => true, 'type' => 'text', 'class' => 'text-center'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Tidak ada template dokumen pengadaan yang cocok.';
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="text-xs text-slate-500 dark:text-slate-400">
            Kelola redaksi 44 template pabrik, atau tambah/duplikat/impor template kustom (.json / .docx).
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template_add')) ?>" class="btn-role text-xs">+ Tambah Template</a>
            <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_import')) ?>"
                  method="POST"
                  enctype="multipart/form-data"
                  class="inline-flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                <?= CsrfHelper::field() ?>
                <input type="file" name="import_file" accept=".json,.docx" required
                       class="max-w-[190px] text-[11px] text-slate-700 file:mr-2 file:rounded file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-slate-700 dark:text-slate-200 dark:file:bg-slate-700 dark:file:text-slate-200">
                <button type="submit" class="btn-secondary text-xs">Import</button>
            </form>
        </div>
    </div>
    <div class="kpi-strip grid-cols-2 sm:grid-cols-4 max-w-4xl">
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Template</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['total'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Jenis Dokumen</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['kode_unik'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Bernomor</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['bernomor'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Dimodifikasi</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-amber-700 tabular-nums dark:text-amber-400"><?= (int) ($stats['customized'] ?? 0) ?></div>
        </div>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>
