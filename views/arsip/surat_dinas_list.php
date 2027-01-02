<?php
declare(strict_types=1);

$rows = is_array($rows ?? null) ? $rows : [];
$stats = is_array($stats ?? null) ? $stats : ['total' => 0, 'draft' => 0, 'final' => 0];
$templateCount = (int) ($templateCount ?? 0);
$templateOptions = is_array($templateOptions ?? null) ? $templateOptions : [];
$activeYear = (int) ($activeYear ?? 0);
$canEdit = !empty($canEdit);
$canDelete = !empty($canDelete);
$canManageTemplates = !empty($canManageTemplates);
$hasServerPdf = class_exists('LibreOfficePdfService')
    ? LibreOfficePdfService::isAvailable()
    : (is_file(SARSIP_ROOT . '/services/doc_template/LibreOfficePdfService.php')
        && (require_once SARSIP_ROOT . '/services/doc_template/LibreOfficePdfService.php') !== false
        && LibreOfficePdfService::isAvailable());
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);

ob_start();
foreach ($rows as $row):
    $idSd = (int) ($row['id_surat_dinas'] ?? 0);
    $nomor = trim((string) ($row['nomor_surat'] ?? ''));
    $perihal = (string) ($row['perihal'] ?? '');
    $tglRaw = (string) ($row['tgl_surat'] ?? '');
    $tplKode = (string) ($row['template_kode'] ?? '');
    $tplNama = (string) ($row['template_nama'] ?? '');
    $idTpl = (int) ($row['id_template'] ?? 0);
    $status = (string) ($row['status'] ?? 'draft');
    $pegCount = is_array($row['pegawai_items'] ?? null) ? count($row['pegawai_items']) : 0;
    $idDocLinked = (int) ($row['id_doc'] ?? 0);
    $tujuan = trim((string) ($row['kepada_yth'] ?? ''));
    $search = trim($nomor . ' ' . $perihal . ' ' . $tplKode . ' ' . $tplNama . ' ' . $tujuan);
    ?>
    <tr data-filter-template="<?= $idTpl ?>"
        data-filter-status="<?= $e($status) ?>"
        data-search="<?= $e($search) ?>">
        <td class="whitespace-nowrap text-xs text-slate-700 dark:text-slate-200"><?= $e(DateHelper::formatIndo($tglRaw)) ?></td>
        <td class="whitespace-nowrap">
            <?php if ($nomor !== ''): ?>
                <span class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= $e($nomor) ?></span>
            <?php else: ?>
                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">Belum Bernomor</span>
            <?php endif; ?>
        </td>
        <td class="min-w-[230px]">
            <div class="font-semibold text-slate-900 dark:text-white"><?= $e($perihal) ?></div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><?= $e($tplKode) ?></span>
                <?php if ($pegCount > 0): ?>
                    <span class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300"><?= $pegCount ?> pegawai</span>
                <?php endif; ?>
                <?php if ($tujuan !== ''): ?>
                    <span class="truncate max-w-[200px]">Yth. <?= $e($tujuan) ?></span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-center">
            <?php if ($status === 'final'): ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Final</span>
                <?php if ($idDocLinked > 0): ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=form_ttd&id=' . $idDocLinked)) ?>"
                       class="mt-1 inline-flex rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">
                        Terarsip &rarr; QR
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Draft</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1">
                <a href="<?= $e(AppUrlHelper::url('?page=doc_canvas&doc_type=surat_dinas&ref_id=' . $idSd)) ?>"
                   class="tbl-btn-emerald px-2 py-1 text-[11px]"
                   title="Edit langsung di Editor Word-Canvas">
                    Kanvas
                </a>
                <button type="button"
                        popovertarget="dd_sd_dl_<?= $idSd ?>"
                        aria-expanded="false"
                        class="tbl-btn-sky action-dd-trigger inline-flex items-center px-2 py-1 text-[11px]">
                    <span>Unduh</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_sd_dl_<?= $idSd ?>" popover="auto" data-action-dd-panel class="action-dd-panel w-48">
                    <a href="<?= $e($hasServerPdf
                        ? AppUrlHelper::url('?action=canvas_export_pdf&doc_type=surat_dinas&ref_id=' . $idSd . '&inline=1')
                        : AppUrlHelper::url('?page=doc_canvas&doc_type=surat_dinas&ref_id=' . $idSd . '&preview=1')) ?>"
                       target="_blank"
                       rel="noopener"
                       class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span><?= $hasServerPdf ? 'Buka / Unduh PDF' : 'Pratinjau PDF' ?></span>
                    </a>
                    <a href="<?= $e(AppUrlHelper::url('?action=canvas_export_docx&doc_type=surat_dinas&ref_id=' . $idSd)) ?>"
                       class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-docx">DOCX</span>
                        <span>Unduh Word (.docx)</span>
                    </a>
                </div>
                <?php if ($canEdit && $status === 'final' && $idDocLinked <= 0): ?>
                    <form action="<?= $e(AppUrlHelper::url('?action=surat_dinas_arsipkan')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Arsipkan Surat Dinas ini menjadi PDF resmi di modul Arsip dan lanjutkan ke Tanda Tangan QR?"
                          data-confirm-title="Arsipkan &amp; Kirim ke TTD QR"
                          data-confirm-ok="Ya, Arsipkan">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_surat_dinas" value="<?= $idSd ?>">
                        <button type="submit" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300" title="Konversi ke PDF resmi &amp; simpan ke Arsip Dokumen">
                            Arsipkan
                        </button>
                    </form>
                <?php elseif ($canEdit && $idDocLinked > 0): ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=form_ttd&id=' . $idDocLinked)) ?>"
                       class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300"
                       title="Bubuhkan Tanda Tangan QR pada arsip PDF">
                        TTD QR
                    </a>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas_form&id=' . $idSd)) ?>"
                       class="tbl-btn-neutral px-2 py-1 text-[11px]"
                       title="Edit data formulir">
                        Edit
                    </a>
                <?php endif; ?>
                <?php if ($canDelete): ?>
                    <form action="<?= $e(AppUrlHelper::url('?action=surat_dinas_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus surat dinas &quot;<?= $e($perihal) ?>&quot;? Nomor surat yang terkait akan dilepas bila tidak dipakai modul lain."
                          data-confirm-title="Hapus Surat Dinas"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_surat_dinas" value="<?= $idSd ?>">
                        <button type="submit" class="tbl-btn-rose px-2 py-1 text-[11px]">Hapus</button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_surat_dinas';
$dtSearchPlaceholder = 'Cari nomor surat, perihal, template, atau tujuan...';
$dtFilters = [
    ['key' => 'template', 'label' => 'Template', 'options' => $templateOptions],
    ['key' => 'status', 'label' => 'Status', 'options' => ['draft' => 'Draft', 'final' => 'Final']],
];
$dtPageSize = 25;
$dtColumns = [
    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Perihal / Template', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text', 'class' => 'text-center'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada surat dinas yang dibuat' . ($activeYear > 0 ? " pada tahun {$activeYear}" : '') . '. Klik "+ Buat Surat Dinas" untuk memulai.';
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="text-xs text-slate-500 dark:text-slate-400">
            Susun surat dinas (SPRIN, SK, Nota Dinas, Surat Keluar, Berita Acara, dll.) dari template baku, lengkap dengan penomoran otomatis, pejabat penandatangan, Smart Paste pegawai, serta ekspor PDF &amp; Word.
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($canManageTemplates): ?>
                <a href="<?= $e(AppUrlHelper::url('?page=administrasi_template')) ?>" class="btn-secondary text-xs">Template Surat Dinas</a>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas_form')) ?>" class="btn-role text-xs font-bold">+ Buat Surat Dinas</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total <?= $activeYear > 0 ? $activeYear : 'Semua' ?></div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['total'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Draft</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-amber-700 tabular-nums dark:text-amber-400"><?= (int) ($stats['draft'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Final</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-emerald-700 tabular-nums dark:text-emerald-400"><?= (int) ($stats['final'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Template Siap</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-sky-700 tabular-nums dark:text-sky-400"><?= $templateCount ?></div>
        </div>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>
