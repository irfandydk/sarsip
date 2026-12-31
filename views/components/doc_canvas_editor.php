<?php
declare(strict_types=1);

/**
 * Shared SMEAC-style Word-Canvas Editor Shell (E-SAR).
 *
 * @var array<string, mixed> $doc       Contract from DocumentCanvasService::resolve()
 * @var string|null          $sheetHtml Optional pre-rendered document sheets HTML
 */

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}

$docType = (string) ($doc['doc_type'] ?? '');
$refId = (int) ($doc['ref_id'] ?? 0);
$subId = (int) ($doc['sub_id'] ?? 0);
$rev = (int) ($doc['rev'] ?? 0);
$sourceHash = (string) ($doc['source_hash'] ?? '');
$isStale = !empty($doc['is_stale']);
$canEdit = !empty($doc['can_edit']);
$title = (string) ($doc['title'] ?? 'Editor Dokumen');
$backUrl = (string) ($doc['back_url'] ?? AppUrlHelper::url('?page=dashboard'));
$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$overrides = is_array($doc['overrides'] ?? null) ? $doc['overrides'] : [];
$stylesRaw = is_array($doc['styles'] ?? null) ? $doc['styles'] : ['global' => [], 'elements' => []];
$globalStyles = is_array($stylesRaw['global'] ?? null) ? $stylesRaw['global'] : [];
$elementStyles = is_array($stylesRaw['elements'] ?? null) ? $stylesRaw['elements'] : [];
$hasOverrides = ($overrides !== [] || $rev > 0);
$orientation = (($doc['orientation'] ?? $meta['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
$partial = isset($doc['partial']) && is_string($doc['partial']) ? trim($doc['partial']) : '';
$docLabel = (string) ($meta['doc_label'] ?? (DocumentCanvasService::DOC_TYPE_LABELS[$docType] ?? strtoupper($docType)));
$nomorDokumen = DocumentCanvasService::fieldValue($doc, 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? ''));
$rawFilename = (string) ($meta['filename'] ?? ($docType . '_' . $refId . ($subId > 0 ? '_' . $subId : '')));
$globalCssVars = DocStyleHelper::globalCssVars($globalStyles);

$exportDocxUrl = AppUrlHelper::url(
    '?action=canvas_export_docx&doc_type=' . rawurlencode($docType)
    . '&ref_id=' . $refId
    . '&sub_id=' . $subId
);

$origTitle = array_key_exists('title', $fields) ? (string) $fields['title'] : $title;
$origNomor = array_key_exists('nomor_dokumen', $fields)
    ? (string) $fields['nomor_dokumen']
    : (string) ($meta['nomor_dokumen'] ?? '');

$seedFields = $fields;
if (!array_key_exists('title', $seedFields)) {
    $seedFields['title'] = $origTitle;
}
if ($nomorDokumen !== '' && !array_key_exists('nomor_dokumen', $seedFields)) {
    $seedFields['nomor_dokumen'] = $origNomor;
}

$navDocs = is_array($navDocs ?? null) ? $navDocs : [];
$navCurrentIdx = isset($navCurrentIdx) ? (int) $navCurrentIdx : -1;
$navPrev = is_array($navPrev ?? null) ? $navPrev : null;
$navNext = is_array($navNext ?? null) ? $navNext : null;

$bootstrapPayload = [
    'doc_type' => $docType,
    'ref_id' => $refId,
    'sub_id' => $subId,
    'rev' => $rev,
    'source_hash' => $sourceHash,
    'can_edit' => $canEdit,
    'title' => $title,
    'filename' => $rawFilename,
    'fields' => (object) $seedFields,
    'overrides' => (object) $overrides,
    'styles' => [
        'global' => (object) $globalStyles,
        'elements' => (object) $elementStyles,
    ],
    'save_url' => AppUrlHelper::url('?api=canvas_save'),
    'reset_url' => AppUrlHelper::url('?api=canvas_reset'),
    'export_docx_url' => $exportDocxUrl,
];
$bootstrapJson = json_encode(
    $bootstrapPayload,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

$renderedSheets = '';
if (isset($sheetHtml) && is_string($sheetHtml)) {
    $renderedSheets = $sheetHtml;
} elseif (
    $partial !== ''
    && preg_match('/^[a-zA-Z0-9_\/-]+$/', $partial) === 1
    && !str_contains($partial, '..')
) {
    $partialFile = $sarsipRoot . '/views/' . ltrim($partial, '/') . '.php';
    if (is_file($partialFile)) {
        ob_start();
        $mode = 'editor';
        require $partialFile;
        $renderedSheets = (string) ob_get_clean();
    }
}
?>
<style>
  .wce-root {
    --wce-desk-bg: #e8eef5;
    --wce-desk-dot: rgba(100, 116, 139, 0.22);
    --wce-desk-border: rgba(148, 163, 184, 0.45);
  }
  html.dark .wce-root {
    --wce-desk-bg: #0f172a;
    --wce-desk-dot: rgba(148, 163, 184, 0.14);
    --wce-desk-border: rgba(51, 65, 85, 0.85);
  }

  .wce-bar {
    position: relative;
    z-index: 20;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
  }
  @media (min-width: 768px) {
    .wce-bar {
      position: sticky;
      top: 4.5rem;
    }
  }

  .wce-desk {
    overflow-x: auto;
    border-radius: 1rem;
    border: 1px solid var(--wce-desk-border);
    background-color: var(--wce-desk-bg);
    background-image: radial-gradient(var(--wce-desk-dot) 1px, transparent 1px);
    background-size: 18px 18px;
    padding: 1rem;
  }
  @media (min-width: 640px) {
    .wce-desk { padding: 1.5rem; }
  }
  @media (min-width: 1024px) {
    .wce-desk { padding: 2rem; }
  }

  #doc-canvas-doc-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
  }

  .wce-root .doc-canvas-sheet {
    font-family: var(--doc-font-family, Arial, Helvetica, sans-serif);
    font-size: var(--doc-font-size, 10.5pt);
    line-height: var(--doc-line-height, 1.25);
    padding: 15mm 15mm 18mm 18mm;
    border: 1px solid rgba(15, 23, 42, 0.1);
    border-radius: 3px;
  }
  /* K4-M14: margin pengadaan disamakan dengan .docx (kiri/kanan 25mm, lebar konten 16cm) */
  .wce-root .doc-canvas-sheet.is-pengadaan {
    padding: 15mm 25mm 15mm 25mm;
  }
  .wce-root .doc-canvas-sheet.is-landscape {
    width: 297mm;
    min-height: 210mm;
  }

  /* Element-level overrides driven by CSS custom properties */
  .wce-root [data-style-key][data-s-ff="1"] { font-family: var(--el-ff) !important; }
  .wce-root [data-style-key][data-s-fs="1"] { font-size: var(--el-fs) !important; }
  .wce-root [data-style-key][data-s-lh="1"] { line-height: var(--el-lh) !important; }
  .wce-root [data-style-key][data-s-fw="1"] { font-weight: var(--el-fw) !important; }
  .wce-root [data-style-key][data-s-fst="1"] { font-style: var(--el-fst) !important; }
  .wce-root [data-style-key][data-s-td="1"] { text-decoration: var(--el-td) !important; }
  .wce-root [data-style-key][data-s-ta] { text-align: var(--el-ta) !important; }

  @media screen {
    .wce-root .doc-canvas-sheet [data-field-key][contenteditable] {
      border-radius: 2px;
      transition: outline-color 140ms ease, background-color 140ms ease;
      min-height: 1em;
    }
    .wce-root .doc-canvas-sheet [data-field-key][contenteditable]:hover {
      outline: 1.5px dashed rgba(234, 88, 12, 0.55);
      outline-offset: 2px;
      background-color: rgba(255, 247, 237, 0.55);
    }
    .wce-root .doc-canvas-sheet [data-field-key][contenteditable]:focus,
    .wce-root .doc-canvas-sheet [data-field-key][contenteditable].is-fmt-active {
      outline: 2px solid var(--role-primary, #ea580c);
      outline-offset: 2px;
      background-color: rgba(254, 249, 195, 0.55);
    }
  }

  @media print {
<?php if ($orientation === 'landscape'): ?>
    @page { size: A4 landscape; margin: 10mm; }
<?php endif; ?>
    .wce-desk {
      border: none !important;
      background: transparent !important;
      padding: 0 !important;
      overflow: visible !important;
    }
    #doc-canvas-doc-wrap {
      display: block !important;
    }
    .wce-root .doc-canvas-sheet {
      border: none !important;
      border-radius: 0 !important;
      box-shadow: none !important;
      padding: 0 !important;
      margin: 0 !important;
    }
    .wce-root .doc-canvas-sheet [data-field-key][contenteditable] {
      outline: none !important;
      background: transparent !important;
    }
  }
</style>

<div id="docCanvasApp"
     class="wce-root space-y-3 pb-24"
     data-doc-type="<?= SecurityHelper::e($docType) ?>"
     data-ref-id="<?= $refId ?>"
     data-sub-id="<?= $subId ?>"
     data-rev="<?= $rev ?>"
     data-can-edit="<?= $canEdit ? '1' : '0' ?>">

    <script id="docCanvasBootstrap" type="application/json"><?= $bootstrapJson ?: '{}' ?></script>

    <!-- Sticky Command Bar -->
    <section class="no-print doc-canvas-toolbar wce-bar rounded-2xl border border-slate-200/90 bg-white/95 p-3 shadow-card dark:border-slate-700/90 dark:bg-slate-900/95 sm:p-3.5"
             aria-label="Bilah kendali editor Word-Canvas">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <a href="<?= SecurityHelper::e($backUrl) ?>"
                   data-doc-nav-link
                   class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7"/></svg>
                    <span class="hidden sm:inline">Kembali</span>
                </a>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <?php if ($docLabel !== '' && $docLabel !== $title): ?>
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <?= SecurityHelper::e($docLabel) ?>
                            </span>
                        <?php endif; ?>
                        <span id="docStatusBadge"
                              class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold <?= $hasOverrides ? 'border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/20 dark:text-amber-300' : 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/20 dark:text-emerald-300' ?>">
                            <?= $hasOverrides ? 'Disunting' : 'Otomatis' ?>
                        </span>
                        <span id="docRevBadge" class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                            rev <?= $rev ?>
                        </span>
                        <span id="docUnsavedBadge"
                              class="hidden items-center gap-1 rounded-full border border-orange-300 bg-orange-50 px-2 py-0.5 text-[11px] font-bold text-orange-700 dark:border-orange-500/40 dark:bg-orange-500/20 dark:text-orange-300"
                              aria-live="polite">
                            <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                            Belum disimpan
                        </span>
                    </div>
                    <h1 class="mt-0.5 truncate text-sm font-bold text-slate-900 dark:text-white" title="<?= SecurityHelper::e($title) ?>">
                        <?= SecurityHelper::e($title) ?>
                        <?php if ($nomorDokumen !== ''): ?>
                            <span class="font-mono text-xs font-medium text-slate-500 dark:text-slate-400">&bull; <?= SecurityHelper::e($nomorDokumen) ?></span>
                        <?php endif; ?>
                    </h1>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-1.5" role="toolbar" aria-label="Aksi dokumen">
                <span id="docZoomPct" class="inline-flex h-8 items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 font-mono text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400" title="Skala tampilan kertas A4 di layar">
                    100%
                </span>
                <?php if ($canEdit): ?>
                    <button type="button"
                            id="btnDocSaveDraft"
                            title="Simpan perubahan draf (Ctrl+S)"
                            class="btn-role h-8 whitespace-nowrap rounded-lg px-2.5 text-[11px] font-bold">
                        <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-8H7v8M7 3v5h8"/></svg>
                        <span>Simpan Draf</span>
                    </button>

                    <button type="button"
                            id="btnDocResetDraft"
                            title="Hapus seluruh suntingan manual dan kembalikan ke data asli database"
                            class="inline-flex h-8 whitespace-nowrap items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                        <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                        <span>Reset Asli</span>
                    </button>
                <?php endif; ?>

                <span class="hidden h-5 w-px bg-slate-200 dark:bg-slate-700 sm:inline-block" aria-hidden="true"></span>

                <button type="button"
                        id="btnDocPrint"
                        title="Cetak dokumen ke printer atau Simpan sebagai PDF browser"
                        class="inline-flex h-8 whitespace-nowrap items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Cetak</span>
                </button>

                <button type="button"
                        id="btnDocDownloadPdf"
                        data-pdf-filename="<?= SecurityHelper::e($rawFilename) ?>"
                        title="Unduh dokumen dalam format PDF A4"
                        class="inline-flex h-8 whitespace-nowrap items-center gap-1 rounded-lg border border-slate-300 bg-slate-800 px-2.5 text-[11px] font-semibold text-white transition hover:bg-slate-900 dark:border-slate-600 dark:bg-slate-700 dark:hover:bg-slate-600">
                    <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    <span>PDF</span>
                </button>

                <a href="<?= SecurityHelper::e($exportDocxUrl) ?>"
                   id="btnDocExportDocx"
                   title="Unduh dokumen Word (.docx) yang dapat disunting di Microsoft Word / LibreOffice"
                   class="inline-flex h-8 whitespace-nowrap items-center gap-1 rounded-lg border border-blue-200 bg-blue-600 px-2.5 text-[11px] font-semibold text-white transition hover:bg-blue-700 dark:border-blue-500/40 dark:bg-blue-600 dark:hover:bg-blue-500">
                    <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M9 13l1.5 5 1.5-4 1.5 4 1.5-5"/></svg>
                    <span>Word (.docx)</span>
                </a>
            </div>
        </div>
        <?php if (count($navDocs) > 1): ?>
            <nav class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800"
                 aria-label="<?= SecurityHelper::e('Navigasi dokumen ' . ($docLabel !== '' ? $docLabel : 'terkait')) ?>">
                <?php if ($navPrev !== null): ?>
                    <a href="<?= SecurityHelper::e((string) ($navPrev['url'] ?? '#')) ?>"
                       id="btnDocNavPrev"
                       data-doc-nav-link
                       class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        <span aria-hidden="true">&larr;</span>
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </a>
                <?php else: ?>
                    <span class="inline-flex h-8 shrink-0 cursor-not-allowed items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-semibold text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        <span aria-hidden="true">&larr;</span>
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </span>
                <?php endif; ?>

                <div class="flex min-w-0 flex-1 items-center justify-center gap-2">
                    <label for="docNavSelect" class="sr-only">Pilih Dokumen</label>
                    <select id="docNavSelect"
                            data-modal-picker="off"
                            aria-label="Pindah ke dokumen lain"
                            class="h-8 w-full max-w-md cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php $navTotal = count($navDocs); ?>
                        <?php foreach ($navDocs as $nIdx => $nItem): ?>
                            <option value="<?= SecurityHelper::e((string) ($nItem['url'] ?? '')) ?>" <?= $nIdx === $navCurrentIdx ? 'selected' : '' ?>>
                                <?= ($nIdx + 1) . ' / ' . $navTotal . ' · ' . SecurityHelper::e((string) ($nItem['title'] ?? 'Dokumen')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($navNext !== null): ?>
                    <a href="<?= SecurityHelper::e((string) ($navNext['url'] ?? '#')) ?>"
                       id="btnDocNavNext"
                       data-doc-nav-link
                       class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        <span class="hidden sm:inline">Selanjutnya</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                <?php else: ?>
                    <span class="inline-flex h-8 shrink-0 cursor-not-allowed items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-semibold text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        <span class="hidden sm:inline">Selanjutnya</span>
                        <span aria-hidden="true">&rarr;</span>
                    </span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
        <div data-pdf-status class="mt-1 text-right text-[11px] font-medium text-slate-500 dark:text-slate-400" aria-live="polite"></div>
    </section>

    <!-- Non-blocking Stale Source Warning -->
    <?php if ($isStale): ?>
        <div class="no-print flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
            <div>
                <span class="font-bold">Data sumber telah berubah sejak draf terakhir disimpan.</span>
                Suntingan manual Anda tetap dipertahankan agar tidak hilang. Periksa kembali isi dokumen atau klik <span class="font-bold">Reset ke Data Asli</span> untuk menyinkronkan ulang dengan database.
            </div>
        </div>
    <?php endif; ?>

    <!-- Non-blocking Official Numbers / Nominal Disclaimer -->
    <div class="no-print flex items-start gap-2.5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900 dark:border-sky-500/35 dark:bg-sky-500/10 dark:text-sky-200" role="note">
        <svg class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v4h1"/></svg>
        <div>
            <?php if (str_starts_with($docType, 'pengadaan_')): ?>
                Perubahan nominal atau nomor resmi langsung di kertas <span class="font-bold">tidak mengubah</span> data paket kontrak pengadaan, daftar dokumen, maupun berkas arsip.
            <?php elseif ($docType === 'cuti'): ?>
                Perubahan nominal atau nomor resmi langsung di kertas <span class="font-bold">tidak mengubah</span> data pengajuan cuti maupun rekap saldo cuti pegawai.
            <?php elseif (str_starts_with($docType, 'arsip_')): ?>
                Perubahan nominal atau nomor resmi langsung di kertas <span class="font-bold">tidak mengubah</span> data registrasi arsip maupun berita acara tersimpan.
            <?php else: ?>
                Perubahan nominal atau nomor resmi langsung di kertas <span class="font-bold">tidak mengubah</span> data pada database maupun laporan rekap anggaran.
            <?php endif; ?>
            <?php if ($canEdit): ?>
                Klik langsung teks/sel untuk menyunting, lalu tekan <kbd class="rounded border border-sky-300 bg-white px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-800 dark:border-sky-500/50 dark:bg-slate-800 dark:text-sky-200">Ctrl+S</kbd> untuk menyimpan.
            <?php endif; ?>
        </div>
    </div>

    <!-- Tactile A4 Desk -->
    <div class="wce-desk" id="doc-canvas-desk" role="region" aria-label="Meja kerja dokumen A4">
        <div id="doc-canvas-zoom-wrapper" class="doc-canvas-zoom">
            <div id="doc-canvas-doc-wrap" style="<?= SecurityHelper::e($globalCssVars) ?>">
                <?php if ($renderedSheets !== ''): ?>
                    <?= $renderedSheets ?>
                <?php else: ?>
                    <article class="doc-canvas-sheet <?= $orientation === 'landscape' ? 'is-landscape' : '' ?>"
                             data-pdf-orientation="<?= SecurityHelper::e($orientation) ?>"
                             data-pdf-header="<?= SecurityHelper::e($docLabel) ?>">
                        <header class="mb-4 border-b-2 border-black pb-2 text-center">
                            <div class="text-sm font-bold uppercase tracking-wide">
                                <?= SecurityHelper::e((string) ($meta['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan')) ?>
                            </div>
                            <div class="text-xs font-bold uppercase">
                                <?= SecurityHelper::e((string) ($meta['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?>
                            </div>
                            <?php if (!empty($meta['alamat_instansi'])): ?>
                                <div class="mt-0.5 text-[9pt]"><?= SecurityHelper::e((string) $meta['alamat_instansi']) ?></div>
                            <?php endif; ?>
                        </header>

                        <h2 class="text-center text-sm font-bold uppercase underline <?= DocumentCanvasService::isFieldEdited($doc, 'title') ? 'doc-canvas-edited' : '' ?>"
                            data-field-key="title"
                            data-orig-value="<?= SecurityHelper::e($origTitle) ?>"
                            data-style-key="title"
                            data-style-label="Judul Dokumen">
                            <?= SecurityHelper::e(DocumentCanvasService::fieldValue($doc, 'title', $title)) ?>
                        </h2>

                        <?php if ($nomorDokumen !== ''): ?>
                            <p class="mb-4 mt-1 text-center font-mono text-xs">
                                Nomor:
                                <span data-field-key="nomor_dokumen"
                                      data-orig-value="<?= SecurityHelper::e($origNomor) ?>"
                                      data-style-key="nomor_dokumen"
                                      data-style-label="Nomor Dokumen"
                                      class="<?= DocumentCanvasService::isFieldEdited($doc, 'nomor_dokumen') ? 'doc-canvas-edited' : '' ?>">
                                    <?= SecurityHelper::e($nomorDokumen) ?>
                                </span>
                            </p>
                        <?php endif; ?>

                        <?php
                        $mergedKeys = array_unique(array_merge(array_keys($fields), array_keys($overrides)));
                        $displayKeys = array_values(array_filter(
                            $mergedKeys,
                            static fn (string $k): bool => !in_array($k, ['title', 'nomor_dokumen'], true)
                        ));
                        ?>
                        <?php if ($displayKeys !== []): ?>
                            <table class="w-full border-collapse text-[10pt]">
                                <tbody>
                                    <?php foreach ($displayKeys as $fk): ?>
                                        <?php
                                        $val = DocumentCanvasService::fieldValue($doc, $fk, '');
                                        $edited = DocumentCanvasService::isFieldEdited($doc, $fk);
                                        $label = ucwords(str_replace(['_', '-'], ' ', $fk));
                                        ?>
                                        <tr class="border-b border-slate-200 align-top">
                                            <th class="w-1/3 py-1.5 pr-3 text-left font-bold"><?= SecurityHelper::e($label) ?></th>
                                            <td class="py-1.5">
                                                <div data-field-key="<?= SecurityHelper::e($fk) ?>"
                                                     data-orig-value="<?= SecurityHelper::e((string) ($fields[$fk] ?? '')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($fk) ?>"
                                                     data-style-label="<?= SecurityHelper::e($label) ?>"
                                                     class="whitespace-pre-wrap <?= $edited ? 'doc-canvas-edited' : '' ?>"><?= SecurityHelper::e($val) ?></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="mt-6 text-center text-xs text-slate-500">Belum ada bidang isi dokumen yang terdaftar.</p>
                        <?php endif; ?>
                    </article>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Floating Format Toolbar (Screen Only, Minimizable to Aa Format pill) -->
    <?php if ($canEdit): ?>
        <div id="docFloatingFormatBar"
             class="no-print doc-floating-toolbar fixed bottom-3 left-1/2 z-40 flex max-w-[96vw] -translate-x-1/2 flex-nowrap items-center gap-1 overflow-x-auto rounded-2xl border border-slate-300/90 bg-white/95 px-2.5 py-1.5 text-slate-700 shadow-xl backdrop-blur-md dark:border-slate-600/90 dark:bg-slate-900/95 dark:text-slate-200"
             role="toolbar"
             aria-label="Toolbar format dokumen">
            <button type="button" id="btnDocFmtUndo" disabled title="Undo (Ctrl+Z)" aria-label="Undo"
                    class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/></svg>
            </button>
            <button type="button" id="btnDocFmtRedo" disabled title="Redo (Ctrl+Y / Ctrl+Shift+Z)" aria-label="Redo"
                    class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15 15 6-6m0 0-6-6m6 6H9a6 6 0 0 0 0 12h3"/></svg>
            </button>

            <span class="mx-0.5 h-5 w-px shrink-0 bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <button type="button" id="btnDocFmtScope" title="Ganti cakupan format: Sel aktif vs Seluruh dokumen" aria-label="Cakupan format"
                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 text-[11px] font-bold hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700">
                <span id="docFmtScopeText">Sel</span>
            </button>
            <span id="docFmtTargetLabel" class="hidden max-w-[140px] shrink-0 truncate px-1 text-[10.5px] font-medium text-slate-500 dark:text-slate-400 lg:inline-block" title="Target format aktif">Seluruh Dok.</span>

            <span class="mx-0.5 h-5 w-px shrink-0 bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <select id="docFmtFont" title="Jenis Font" aria-label="Jenis Font" data-modal-picker="off"
                    class="h-7 shrink-0 cursor-pointer rounded-lg border border-slate-200 bg-white px-1.5 text-[11px] font-medium text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php foreach (DocStyleHelper::ALLOWED_FONTS as $fontName): ?>
                    <option value="<?= SecurityHelper::e($fontName) ?>"><?= SecurityHelper::e($fontName) ?></option>
                <?php endforeach; ?>
            </select>

            <div class="inline-flex shrink-0 items-center overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                <button type="button" id="btnDocFmtSizeDec" title="Perkecil ukuran teks (min 7pt)" aria-label="Perkecil ukuran teks"
                        class="h-7 px-1.5 text-[11px] font-bold hover:bg-slate-100 dark:hover:bg-slate-700">A&minus;</button>
                <span id="docFmtSizeVal" class="min-w-[44px] select-none px-1.5 text-center font-mono text-[10.5px] font-bold text-slate-700 dark:text-slate-200">10.5pt</span>
                <button type="button" id="btnDocFmtSizeInc" title="Perbesar ukuran teks (maks 24pt)" aria-label="Perbesar ukuran teks"
                        class="h-7 px-1.5 text-[11px] font-bold hover:bg-slate-100 dark:hover:bg-slate-700">A+</button>
            </div>

            <span class="mx-0.5 h-5 w-px shrink-0 bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <button type="button" id="btnDocFmtBold" title="Tebal (Ctrl+B)" aria-label="Tebal" aria-pressed="false"
                    class="doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-extrabold hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">B</button>
            <button type="button" id="btnDocFmtItalic" title="Miring (Ctrl+I)" aria-label="Miring" aria-pressed="false"
                    class="doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg font-serif text-xs font-bold italic hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">I</button>
            <button type="button" id="btnDocFmtUnderline" title="Garis Bawah (Ctrl+U)" aria-label="Garis bawah" aria-pressed="false"
                    class="doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold underline hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">U</button>

            <span class="mx-0.5 h-5 w-px shrink-0 bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <button type="button" data-align="left" title="Rata Kiri" aria-label="Rata kiri" aria-pressed="false"
                    class="doc-fmt-align doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">
                <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 6h18M3 10h12M3 14h18M3 18h10"/></svg>
            </button>
            <button type="button" data-align="center" title="Rata Tengah" aria-label="Rata tengah" aria-pressed="false"
                    class="doc-fmt-align doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">
                <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 6h18M6 10h12M3 14h18M7 18h10"/></svg>
            </button>
            <button type="button" data-align="right" title="Rata Kanan" aria-label="Rata kanan" aria-pressed="false"
                    class="doc-fmt-align doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">
                <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 6h18M9 10h12M3 14h18M11 18h10"/></svg>
            </button>
            <button type="button" data-align="justify" title="Rata Kiri-Kanan" aria-label="Rata kiri-kanan" aria-pressed="false"
                    class="doc-fmt-align doc-fmt-el-only inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:hover:bg-slate-800">
                <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 6h18M3 10h18M3 14h18M3 18h18"/></svg>
            </button>

            <span class="mx-0.5 h-5 w-px shrink-0 bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <select id="docFmtLineHeight" title="Spasi Baris" aria-label="Spasi baris" data-modal-picker="off"
                    class="h-7 shrink-0 cursor-pointer rounded-lg border border-slate-200 bg-white px-1 font-mono text-[11px] text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <option value="1">1.0</option>
                <option value="1.15">1.15</option>
                <option value="1.25">1.25</option>
                <option value="1.4">1.4</option>
                <option value="1.5">1.5</option>
                <option value="1.75">1.75</option>
            </select>

            <button type="button" id="btnDocFmtReset" title="Reset format sel/dokumen ke bawaan" aria-label="Reset format"
                    class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/15 dark:hover:text-rose-400">
                <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
            </button>

            <button type="button" id="btnDocFmtMinimize" title="Ciutkan toolbar format" aria-label="Ciutkan toolbar format"
                    class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
            </button>
        </div>

        <button type="button"
                id="docFloatingFormatExpand"
                class="no-print fixed bottom-4 right-4 z-40 hidden items-center gap-1.5 rounded-full border border-slate-300 bg-white/95 px-3 py-2 text-xs font-bold text-slate-800 shadow-lg backdrop-blur-md transition hover:border-orange-400 dark:border-slate-600 dark:bg-slate-900/95 dark:text-slate-100"
                title="Tampilkan toolbar format teks"
                aria-label="Tampilkan toolbar format teks">
            <span class="font-serif font-extrabold text-orange-600 dark:text-orange-400">Aa</span>
            <span>Format</span>
        </button>
    <?php endif; ?>
</div>
