<?php
declare(strict_types=1);

/**
 * Standalone read-only preview & direct-PDF download shell for Word-Canvas documents.
 * Rendered with layout='none' for iframe embedding (no sidebar/header/toolbar/warnings).
 *
 * @var array<string, mixed> $doc
 * @var string|null          $autoDownload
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
$title = (string) ($doc['title'] ?? 'Pratinjau Dokumen');
$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$stylesRaw = is_array($doc['styles'] ?? null) ? $doc['styles'] : ['global' => [], 'elements' => []];
$globalStyles = is_array($stylesRaw['global'] ?? null) ? $stylesRaw['global'] : [];
$elementStyles = is_array($stylesRaw['elements'] ?? null) ? $stylesRaw['elements'] : [];
$orientation = (($doc['orientation'] ?? $meta['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
$partial = isset($doc['partial']) && is_string($doc['partial']) ? trim($doc['partial']) : '';
$rawFilename = (string) ($meta['filename'] ?? ($docType . '_' . $refId . ($subId > 0 ? '_' . $subId : '')));
$globalCssVars = DocStyleHelper::globalCssVars($globalStyles);
$autoDl = ($autoDownload ?? '') === 'pdf' ? 'pdf' : '';

$renderedSheets = '';
if (
    $partial !== ''
    && preg_match('/^[a-zA-Z0-9_\/-]+$/', $partial) === 1
    && !str_contains($partial, '..')
) {
    $partialFile = $sarsipRoot . '/views/' . ltrim($partial, '/') . '.php';
    if (is_file($partialFile)) {
        ob_start();
        $mode = 'preview';
        require $partialFile;
        $renderedSheets = (string) ob_get_clean();
    }
}

$previewBoot = json_encode([
    'filename' => $rawFilename,
    'autodownload' => $autoDl,
    'styles' => [
        'global' => (object) $globalStyles,
        'elements' => (object) $elementStyles,
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SecurityHelper::e($title) ?></title>
    <link rel="stylesheet" href="<?= SecurityHelper::e(AppUrlHelper::asset('css/tailwind.css')) ?>">
    <style>
      html, body {
        margin: 0;
        padding: 0;
        background: <?= $autoDl === 'pdf' ? '#ffffff' : '#e8eef5' ?>;
        color: #000000;
      }
      .wcp-desk {
        min-height: 100vh;
        box-sizing: border-box;
        padding: <?= $autoDl === 'pdf' ? '0' : '16px' ?>;
        overflow-x: auto;
      }
      #doc-canvas-doc-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1.25rem;
      }
      .doc-canvas-sheet {
        background: #ffffff;
        color: #000000;
        font-family: var(--doc-font-family, Arial, Helvetica, sans-serif);
        font-size: var(--doc-font-size, 10.5pt);
        line-height: var(--doc-line-height, 1.25);
        width: 210mm;
        min-height: 297mm;
        box-sizing: border-box;
        padding: 15mm 15mm 18mm 18mm;
        border: 1px solid rgba(15, 23, 42, 0.12);
        border-radius: 3px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.1);
      }
      /* K4-M14: margin pengadaan disamakan dengan .docx (kiri/kanan 25mm, lebar konten 16cm) */
      .doc-canvas-sheet.is-pengadaan {
        padding: 15mm 25mm 15mm 25mm;
      }
      .doc-canvas-sheet.is-landscape {
        width: 297mm;
        min-height: 210mm;
      }
      .doc-canvas-edited {
        background: transparent !important;
      }
      [data-style-key][data-s-ff="1"] { font-family: var(--el-ff) !important; }
      [data-style-key][data-s-fs="1"] { font-size: var(--el-fs) !important; }
      [data-style-key][data-s-lh="1"] { line-height: var(--el-lh) !important; }
      [data-style-key][data-s-fw="1"] { font-weight: var(--el-fw) !important; }
      [data-style-key][data-s-fst="1"] { font-style: var(--el-fst) !important; }
      [data-style-key][data-s-td="1"] { text-decoration: var(--el-td) !important; }
      [data-style-key][data-s-ta] { text-align: var(--el-ta) !important; }
      @media print {
<?php if ($orientation === 'landscape'): ?>
        @page { size: A4 landscape; margin: 10mm; }
<?php endif; ?>
        html, body { background: #ffffff !important; }
        .wcp-desk { padding: 0 !important; overflow: visible !important; }
        #doc-canvas-doc-wrap { display: block !important; }
        .doc-canvas-sheet {
          border: none !important;
          border-radius: 0 !important;
          box-shadow: none !important;
          padding: 0 !important;
          margin: 0 !important;
          zoom: 1 !important;
        }
      }
    </style>
</head>
<body>
    <main class="wcp-desk" id="docCanvasPreviewDesk">
        <div id="doc-canvas-doc-wrap" style="<?= SecurityHelper::e($globalCssVars) ?>">
            <?php if ($renderedSheets !== ''): ?>
                <?= $renderedSheets ?>
            <?php else: ?>
                <article class="doc-canvas-sheet <?= $orientation === 'landscape' ? 'is-landscape' : '' ?>"
                         data-pdf-orientation="<?= SecurityHelper::e($orientation) ?>">
                    <p class="text-center text-xs text-slate-500">Templat dokumen tidak ditemukan.</p>
                </article>
            <?php endif; ?>
        </div>
    </main>

    <script id="docCanvasPreviewBoot" type="application/json"><?= $previewBoot ?: '{}' ?></script>
    <?php if ($autoDl === 'pdf' && (!class_exists('LibreOfficePdfService') || !LibreOfficePdfService::isAvailable())): ?>
        <script src="<?= SecurityHelper::e(AppUrlHelper::asset('vendor/html2pdf/html2pdf.bundle.min.js')) ?>"></script>
        <script src="<?= SecurityHelper::e(AppUrlHelper::asset('js/pdf_document_exporter.js')) ?>"></script>
    <?php endif; ?>
    <script src="<?= SecurityHelper::e(AppUrlHelper::asset('js/doc_canvas_preview.js')) ?>"></script>
</body>
</html>
