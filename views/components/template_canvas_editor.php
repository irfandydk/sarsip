<?php
declare(strict_types=1);

/**
 * Shared WYSIWYG Word-Canvas Template Editor Shell (E-SAR).
 * Reused across Pengadaan now and Bank Template Dokumen Administrasi next.
 *
 * Expected variable: array $tceConfig
 */

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('TemplatePageStyle')) {
    require_once $sarsipRoot . '/services/doc_template/TemplatePageStyle.php';
}

$cfg = is_array($tceConfig ?? null) ? $tceConfig : [];
$editorMode = (($cfg['editor_mode'] ?? 'template') === 'document') ? 'document' : 'template';
$isDocMode = ($editorMode === 'document');
$templateId = (int) ($cfg['template_id'] ?? 0);
$suratDinasId = (int) ($cfg['surat_dinas_id'] ?? 0);
$docRev = (int) ($cfg['rev'] ?? 0);
$kodeDok = (string) ($cfg['kode_dokumen'] ?? 'TPL');
$namaDok = (string) ($cfg['nama_dokumen'] ?? 'Template Dokumen');
$kategoriLabel = (string) ($cfg['kategori_label'] ?? '');
$fase = (string) ($cfg['fase'] ?? '');
$urutan = (string) ($cfg['urutan'] ?? '1');
$isNumbered = !empty($cfg['is_numbered']);
$useKop = !empty($cfg['use_kop']);
$isCustom = !empty($cfg['is_custom']);
$isCustomized = !empty($cfg['is_customized']);
$backUrl = (string) ($cfg['back_url'] ?? AppUrlHelper::url('?page=dashboard'));
$saveUrl = (string) ($cfg['save_url'] ?? '');
$resyncUrl = (string) ($cfg['resync_url'] ?? '');
$editFormUrl = (string) ($cfg['edit_form_url'] ?? '');
$exportDocxUrl = (string) ($cfg['export_docx_url'] ?? '');
$exportPdfUrl = (string) ($cfg['export_pdf_url'] ?? '');
$pdfFilename = (string) ($cfg['pdf_filename'] ?? $kodeDok);
$resetUrl = (string) ($cfg['reset_url'] ?? '');
$metaUrl = (string) ($cfg['meta_url'] ?? '');
$exportJsonUrl = (string) ($cfg['export_json_url'] ?? '');
$previewUrl = (string) ($cfg['preview_url'] ?? '');
$aiSuggestUrl = (string) ($cfg['ai_suggest_url'] ?? '');
$aiConfigured = !empty($cfg['ai_configured']);
$faseOptions = is_array($cfg['fase_options'] ?? null) ? $cfg['fase_options'] : [];
$blocks = is_array($cfg['blocks'] ?? null) ? $cfg['blocks'] : [];
$pageStyle = is_array($cfg['page_style'] ?? null) ? $cfg['page_style'] : TemplatePageStyle::defaultNew();
$tokenGroups = is_array($cfg['token_groups'] ?? null) ? $cfg['token_groups'] : [];
$sampleTokens = is_array($cfg['sample_tokens'] ?? null) ? $cfg['sample_tokens'] : [];
$repeaterSources = is_array($cfg['repeater_sources'] ?? null) ? $cfg['repeater_sources'] : [];
$kopHtml = (string) ($cfg['kop_html'] ?? '');

$fontOptions = DocStyleHelper::ALLOWED_FONTS;
$detectedFont = (string) ($pageStyle['font_family'] ?? 'Arial');
if ($detectedFont !== '' && !in_array($detectedFont, $fontOptions, true)) {
    array_unshift($fontOptions, $detectedFont);
}

$bootPayload = [
    'editor_mode' => $editorMode,
    'template_id' => $templateId,
    'surat_dinas_id' => $suratDinasId,
    'rev' => $docRev,
    'kode_dokumen' => $kodeDok,
    'nama_dokumen' => $namaDok,
    'pdf_filename' => $pdfFilename,
    'use_kop' => $useKop,
    'blocks' => $blocks,
    'page_style' => $pageStyle,
    'sample_tokens' => (object) $sampleTokens,
    'repeater_sources' => (object) $repeaterSources,
    'save_url' => $saveUrl,
    'resync_url' => $resyncUrl,
    'export_docx_url' => $exportDocxUrl,
    'export_pdf_url' => $exportPdfUrl,
    'ai_suggest_url' => $aiSuggestUrl,
    'ai_configured' => $aiConfigured,
    'csrf_token' => CsrfHelper::token(),
    'font_stacks' => DocStyleHelper::FONT_STACKS,
    'kop_html' => $kopHtml,
];
$bootJson = json_encode(
    $bootPayload,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
?>
<style>
  .tce-root {
    --tce-desk-bg: #e8eef5;
    --tce-desk-dot: rgba(100, 116, 139, 0.22);
    --tce-border: rgba(148, 163, 184, 0.45);
  }
  html.dark .tce-root {
    --tce-desk-bg: #0f172a;
    --tce-desk-dot: rgba(148, 163, 184, 0.14);
    --tce-border: rgba(51, 65, 85, 0.85);
  }
  .tce-sticky {
    position: relative;
    z-index: 25;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
  }
  @media (min-width: 768px) {
    .tce-sticky {
      position: sticky;
      top: 4.5rem;
    }
  }
  .tce-desk {
    overflow: auto;
    border-radius: 1rem;
    border: 1px solid var(--tce-border);
    background-color: var(--tce-desk-bg);
    background-image: radial-gradient(var(--tce-desk-dot) 1px, transparent 1px);
    background-size: 18px 18px;
    padding: 1.25rem;
    min-height: 70vh;
  }
  .tce-sheets-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
    transform-origin: top center;
  }
  .tce-sheet {
    position: relative;
    background: #ffffff;
    color: #000000;
    box-sizing: border-box;
    border: 1px solid rgba(15, 23, 42, 0.12);
    border-radius: 3px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
  }
  .tce-block {
    position: relative;
    border-radius: 3px;
    transition: outline-color 120ms ease, background-color 120ms ease;
  }
  .tce-block:hover {
    outline: 1px dashed rgba(100, 116, 139, 0.45);
    outline-offset: 2px;
  }
  .tce-block.is-selected {
    outline: 1px solid rgba(234, 88, 12, 0.38);
    outline-offset: 2px;
  }
  .tce-block-bar {
    position: absolute;
    top: -24px;
    right: 0;
    z-index: 36;
    display: none;
    align-items: center;
    gap: 2px;
    background: #0f172a;
    color: #f8fafc;
    border-radius: 6px;
    padding: 2px 4px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 10px;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
  }
  .tce-block:hover > .tce-block-bar,
  .tce-block.is-selected > .tce-block-bar {
    display: inline-flex;
  }
  .tce-block-bar button {
    padding: 1px 5px;
    border-radius: 4px;
    color: #f8fafc;
    cursor: pointer;
    background: transparent;
    border: 0;
  }
  .tce-block-bar button:hover { background: rgba(255, 255, 255, 0.18); }
  .tce-block-bar button.is-danger:hover { background: #dc2626; }
  .tce-sheet [contenteditable] {
    outline: none;
    min-height: 0.9em;
    border-radius: 2px;
    white-space: pre-wrap;
    tab-size: 1.27cm;
    -moz-tab-size: 1.27cm;
  }
  .tce-sheet [contenteditable]:focus {
    background: rgba(254, 249, 195, 0.45);
    box-shadow: inset 0 0 0 1px rgba(234, 88, 12, 0.4);
  }
  /* Word-style Horizontal Ruler */
  .tce-ruler-sticky {
    position: relative;
    z-index: 5;
    display: flex;
    justify-content: center;
    padding: 0 0 0.75rem 0;
    pointer-events: none;
  }
  .tce-root:not(.show-ruler) .tce-ruler-sticky {
    display: none;
  }
  .tce-ruler-bar {
    pointer-events: auto;
    position: relative;
    height: 28px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    overflow: visible;
    user-select: none;
    -webkit-user-select: none;
    transform-origin: top center;
    flex-shrink: 0;
  }
  html.dark .tce-ruler-bar {
    background: #1e293b;
    border-color: #475569;
  }
  .tce-ruler-margin {
    position: absolute;
    top: 0;
    bottom: 0;
    background: #e2e8f0;
    pointer-events: none;
  }
  html.dark .tce-ruler-margin {
    background: #334155;
  }
  .tce-ruler-margin.is-left { left: 0; border-right: 1px solid #94a3b8; border-radius: 3px 0 0 3px; }
  .tce-ruler-margin.is-right { right: 0; border-left: 1px solid #94a3b8; border-radius: 0 3px 3px 0; }
  .tce-ruler-tick {
    position: absolute;
    bottom: 0;
    width: 1px;
    background: #64748b;
    pointer-events: none;
  }
  html.dark .tce-ruler-tick { background: #94a3b8; }
  .tce-ruler-tick.is-major { height: 10px; }
  .tce-ruler-tick.is-half { height: 7px; opacity: 0.75; }
  .tce-ruler-tick.is-quarter { height: 4px; opacity: 0.55; }
  .tce-ruler-num {
    position: absolute;
    top: 2px;
    transform: translateX(-50%);
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 9px;
    font-weight: 600;
    color: #334155;
    pointer-events: none;
    line-height: 1;
  }
  html.dark .tce-ruler-num { color: #e2e8f0; }
  .tce-ruler-handle {
    position: absolute;
    width: 12px;
    height: 10px;
    transform: translateX(-50%);
    cursor: ew-resize;
    z-index: 5;
    touch-action: none;
  }
  .tce-ruler-handle::before {
    content: '';
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
  }
  .tce-ruler-handle.is-first-line { top: 0; height: 10px; }
  .tce-ruler-handle.is-first-line::before {
    top: 0;
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-top: 7px solid #ea580c;
  }
  .tce-ruler-handle.is-hanging { top: 10px; height: 9px; }
  .tce-ruler-handle.is-hanging::before {
    top: 0;
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-bottom: 7px solid #0284c7;
  }
  .tce-ruler-handle.is-left-all { top: 19px; height: 9px; }
  .tce-ruler-handle.is-left-all::before {
    top: 1px;
    width: 10px;
    height: 6px;
    background: #0284c7;
    border-radius: 1px;
  }
  .tce-ruler-handle.is-right { top: 14px; height: 13px; }
  .tce-ruler-handle.is-right::before {
    bottom: 0;
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-bottom: 8px solid #ea580c;
  }
  .tce-ruler-handle:hover::before { filter: brightness(1.15); }
  .tce-ruler-guide-line {
    position: fixed;
    top: 0;
    bottom: 0;
    width: 0;
    border-left: 1px dashed #ea580c;
    pointer-events: none;
    z-index: 60;
    display: none;
  }
  .tce-ruler-tooltip {
    position: fixed;
    z-index: 61;
    background: #0f172a;
    color: #ffffff;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 4px;
    pointer-events: none;
    white-space: nowrap;
    display: none;
  }
  /* Paper Margin Guides (non-printing) */
  .tce-margin-guide {
    position: absolute;
    pointer-events: none;
    z-index: 1;
    border: 1px dashed rgba(100, 116, 139, 0.35);
    box-sizing: border-box;
  }
  .tce-root:not(.show-margin-guides) .tce-margin-guide {
    display: none !important;
  }
  .tce-crop-tl, .tce-crop-tr, .tce-crop-bl, .tce-crop-br {
    position: absolute;
    width: 12px;
    height: 12px;
    pointer-events: none;
  }
  .tce-crop-tl { top: -1px; left: -1px; border-top: 1.5px solid rgba(71, 85, 105, 0.6); border-left: 1.5px solid rgba(71, 85, 105, 0.6); }
  .tce-crop-tr { top: -1px; right: -1px; border-top: 1.5px solid rgba(71, 85, 105, 0.6); border-right: 1.5px solid rgba(71, 85, 105, 0.6); }
  .tce-crop-bl { bottom: -1px; left: -1px; border-bottom: 1.5px solid rgba(71, 85, 105, 0.6); border-left: 1.5px solid rgba(71, 85, 105, 0.6); }
  .tce-crop-br { bottom: -1px; right: -1px; border-bottom: 1.5px solid rgba(71, 85, 105, 0.6); border-right: 1.5px solid rgba(71, 85, 105, 0.6); }
  .tce-margin-label {
    position: absolute;
    top: -14px;
    right: 0;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 8.5px;
    font-weight: 600;
    color: rgba(100, 116, 139, 0.8);
    letter-spacing: 0.02em;
  }
  @media print {
    .tce-ruler-sticky,
    .tce-margin-guide,
    .tce-ruler-guide-line,
    .tce-ruler-tooltip {
      display: none !important;
    }
  }
  .tce-sheet table.no-zebra {
    background: transparent !important;
  }
  .tce-sheet table:not(.kop-table):not(.kop-table table),
  .tce-sheet table:not(.kop-table):not(.kop-table table) td,
  .tce-sheet table:not(.kop-table):not(.kop-table table) th {
    font-family: inherit;
    font-size: inherit;
  }
  .tce-sheet table.no-zebra td,
  .tce-sheet table.no-zebra th {
    background: transparent !important;
  }
  .tce-locked-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    border-radius: 4px;
    padding: 1px 6px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.02em;
  }
  .tce-inline-ctrl {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 3px;
    font-family: ui-sans-serif, system-ui, sans-serif;
  }
  .tce-inline-btn {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    border-radius: 4px;
    padding: 1px 6px;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
  }
  .tce-inline-btn:hover { background: #e2e8f0; }
  .tce-inline-btn.is-danger { color: #b91c1c; border-color: #fecaca; background: #fef2f2; }
  .tce-inline-btn.is-danger:hover { background: #fee2e2; }
  .tce-pb-divider {
    width: 100%;
    max-width: 210mm;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 10px;
    font-weight: 700;
    color: #64748b;
  }
  .tce-pb-divider::before,
  .tce-pb-divider::after {
    content: '';
    flex: 1;
    border-top: 1.5px dashed #94a3b8;
  }
  .tce-fmt-btn {
    display: inline-flex;
    height: 28px;
    min-width: 28px;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    font-size: 12px;
    font-weight: 700;
    padding: 0 6px;
    cursor: pointer;
  }
  html.dark .tce-fmt-btn {
    border-color: #334155;
    background: #1e293b;
    color: #e2e8f0;
  }
  .tce-fmt-btn:hover { background: #f1f5f9; }
  html.dark .tce-fmt-btn:hover { background: #334155; }
  .tce-fmt-btn.is-active {
    background: #ea580c;
    border-color: #ea580c;
    color: #ffffff;
  }
  dialog.tce-dialog {
    border: 1px solid #cbd5e1;
    border-radius: 1rem;
    padding: 0;
    max-width: 38rem;
    width: calc(100% - 2rem);
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
    background: #ffffff;
    color: #0f172a;
  }
  html.dark dialog.tce-dialog {
    background: #0f172a;
    color: #f1f5f9;
    border-color: #334155;
  }
  dialog.tce-dialog::backdrop {
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
  }
  .tce-sheet.is-preview-mode .tce-block-bar,
  .tce-sheet.is-preview-mode .tce-inline-ctrl {
    display: none !important;
  }
  .tce-tbl-dock {
    position: fixed;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 45;
    max-width: calc(100vw - 2rem);
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.97);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid #cbd5e1;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.22);
    padding: 5px 8px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    line-height: 1.2;
  }
  .tce-tbl-dock[hidden] { display: none !important; }
  .tce-tbl-dock-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
  }
  .tce-inline-btn.is-primary {
    background: #ea580c;
    color: #ffffff;
    border-color: #ea580c;
  }
  .tce-inline-btn:disabled { opacity: 0.4; cursor: not-allowed; }
  .tce-block.is-selected .tce-rich-tbl td.is-cell-selected {
    outline: 1.5px solid rgba(234, 88, 12, 0.72);
    outline-offset: -1.5px;
    background: rgba(254, 215, 170, 0.14) !important;
  }
  .tce-sheet [contenteditable] .tce-find-hit {
    background: #fef08a;
    border-radius: 2px;
  }
  .tce-sheet [contenteditable].tce-find-active-el {
    background: rgba(254, 240, 138, 0.45);
    outline: 1.5px solid #ca8a04;
    border-radius: 2px;
  }
  /* Categorized Word/Docs Popover Menus */
  .tce-pop-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
  }
  .tce-pop-menu {
    position: absolute;
    top: calc(100% + 5px);
    left: 0;
    z-index: 55;
    min-width: 196px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 14px 34px rgba(15, 23, 42, 0.18);
    padding: 5px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 12px;
  }
  .tce-pop-menu.is-right {
    left: auto;
    right: 0;
  }
  .tce-pop-menu.is-wide {
    min-width: 244px;
  }
  .tce-pop-menu[hidden] { display: none !important; }
  html.dark .tce-pop-menu {
    background: #0f172a;
    border-color: #334155;
    color: #f1f5f9;
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.45);
  }
  .tce-pop-heading {
    padding: 4px 8px 2px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
  }
  html.dark .tce-pop-heading { color: #94a3b8; }
  .tce-pop-sep {
    height: 1px;
    background: #e2e8f0;
    margin: 4px 2px;
  }
  html.dark .tce-pop-sep { background: #1e293b; }
  .tce-pop-item {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 8px;
    border: 0;
    background: transparent;
    color: inherit;
    border-radius: 6px;
    padding: 5px 8px;
    font-size: 12px;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
    line-height: 1.3;
  }
  .tce-pop-item:hover:not(:disabled) {
    background: #f1f5f9;
  }
  html.dark .tce-pop-item:hover:not(:disabled) {
    background: #1e293b;
  }
  .tce-pop-item.is-active {
    background: #fff7ed;
    color: #c2410c;
    font-weight: 700;
  }
  html.dark .tce-pop-item.is-active {
    background: rgba(234, 88, 12, 0.2);
    color: #fdba74;
  }
  .tce-pop-item.is-danger { color: #b91c1c; }
  .tce-pop-item.is-danger:hover:not(:disabled) { background: #fef2f2; }
  html.dark .tce-pop-item.is-danger { color: #fca5a5; }
  html.dark .tce-pop-item.is-danger:hover:not(:disabled) { background: rgba(220, 38, 38, 0.2); }
  .tce-pop-item:disabled { opacity: 0.42; cursor: not-allowed; }
  .tce-pop-shortcut {
    margin-left: auto;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 10px;
    color: #94a3b8;
  }
  .tce-color-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 6px;
    padding: 6px 8px;
  }
  .tce-color-swatch {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    border: 1.5px solid rgba(15, 23, 42, 0.2);
    cursor: pointer;
    transition: transform 100ms ease, box-shadow 100ms ease;
  }
  .tce-color-swatch:hover { transform: scale(1.12); box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2); }
  .tce-grid-picker {
    display: grid;
    grid-template-columns: repeat(6, 18px);
    gap: 3px;
    padding: 4px 8px 6px;
  }
  .tce-grid-cell {
    width: 18px;
    height: 18px;
    border: 1px solid #cbd5e1;
    border-radius: 2px;
    background: #f8fafc;
    cursor: pointer;
  }
  html.dark .tce-grid-cell { border-color: #475569; background: #1e293b; }
  .tce-grid-cell.is-hi {
    border-color: #ea580c;
    background: rgba(234, 88, 12, 0.25);
  }
  .tce-caret-svg {
    width: 10px;
    height: 10px;
    opacity: 0.7;
    flex-shrink: 0;
  }
  .tce-tb-svg {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
  }
  /* Find & Replace Floating Bar */
  .tce-find-bar {
    position: fixed;
    top: 84px;
    right: 24px;
    z-index: 60;
    width: 320px;
    max-width: calc(100vw - 2rem);
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    box-shadow: 0 16px 38px rgba(15, 23, 42, 0.22);
    padding: 10px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 12px;
  }
  .tce-find-bar[hidden] { display: none !important; }
  html.dark .tce-find-bar {
    background: rgba(15, 23, 42, 0.98);
    border-color: #334155;
    color: #f1f5f9;
  }
  /* Custom Right-Click Context Menu */
  .tce-ctx-menu {
    position: fixed;
    z-index: 70;
    min-width: 215px;
    max-height: calc(100vh - 24px);
    overflow-y: auto;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 16px 40px rgba(15, 23, 42, 0.24);
    padding: 5px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 12px;
  }
  .tce-ctx-menu[hidden] { display: none !important; }
  html.dark .tce-ctx-menu {
    background: #0f172a;
    border-color: #334155;
    color: #f1f5f9;
  }
  /* Status Bar */
  .tce-statusbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    border-radius: 10px;
    border: 1px solid var(--tce-border);
    background: rgba(255, 255, 255, 0.9);
    padding: 5px 12px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 11px;
    color: #475569;
  }
  html.dark .tce-statusbar {
    background: rgba(15, 23, 42, 0.9);
    color: #cbd5e1;
  }
  .tce-hr-line {
    border: 0;
    border-top: 1.5px solid #000000;
    margin: 8pt 0;
  }
  html.dark .tce-tbl-dock {
    background: rgba(15, 23, 42, 0.97);
    border-color: #334155;
    color: #f1f5f9;
  }
  .tce-col-resizer {
    position: absolute;
    top: 0;
    right: -4px;
    width: 8px;
    height: 100%;
    cursor: col-resize;
    z-index: 12;
  }
  .tce-col-resizer:hover {
    background: rgba(234, 88, 12, 0.45);
  }
  .wtm-resize-badge {
    position: absolute;
    top: -22px;
    right: 0;
    background: #0f172a;
    color: #f8fafc;
    font-family: ui-monospace, monospace;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 4px;
    z-index: 30;
    pointer-events: none;
  }
  .tce-sheet-catchword {
    margin-top: auto;
    padding-top: 8pt;
    text-align: right;
    font-family: inherit;
    font-size: inherit;
    line-height: 1.15;
    color: #000000;
  }
  .tce-page-limit-line {
    position: absolute;
    left: 0;
    right: 0;
    border-top: 2px dashed #ef4444;
    pointer-events: none;
    z-index: 8;
  }
  .tce-page-limit-line > span {
    position: absolute;
    right: 6px;
    top: -16px;
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fca5a5;
    border-radius: 4px;
    padding: 1px 6px;
    font-family: ui-sans-serif, sans-serif;
    font-size: 9px;
    font-weight: 700;
  }
  @media print {
    .tce-sticky, .tce-ruler-sticky, .tce-margin-guide, .tce-block-bar,
    .tce-tbl-dock, .tce-pop-menu, .tce-find-bar, .tce-ctx-menu, .tce-statusbar,
    .tce-col-resizer, .tce-page-limit-line, .tce-inline-ctrl, .tce-pb-divider,
    .tce-locked-badge, .tce-kop-badge-wrap, .wtm-resize-badge {
      display: none !important;
    }
    .tce-desk { border: none !important; background: transparent !important; padding: 0 !important; }
    .tce-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; }
  }
</style>

<div id="templateCanvasApp" class="tce-root show-ruler show-margin-guides space-y-3 pb-16">
    <script id="templateCanvasBootstrap" type="application/json"><?= $bootJson ?: '{}' ?></script>

    <!-- Sticky Header + Word Toolbar -->
    <div class="tce-sticky rounded-2xl border border-slate-200/90 bg-white/95 shadow-card dark:border-slate-700/90 dark:bg-slate-900/95">
        <!-- Row 1: Identity, Mode Switch, Primary Actions -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100 px-3 py-2.5 dark:border-slate-800">
            <div class="flex min-w-0 items-center gap-2">
                <a href="<?= $e($backUrl) ?>"
                   class="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true">&larr;</span>
                    <span class="hidden sm:inline">Katalog</span>
                </a>
                <span class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?= $e($kodeDok) ?>
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <h2 class="truncate text-sm font-bold text-slate-900 dark:text-white" title="<?= $e($namaDok) ?>"><?= $e($namaDok) ?></h2>
                        <?php if ($kategoriLabel !== ''): ?>
                            <span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"><?= $e($kategoriLabel) ?></span>
                        <?php endif; ?>
                        <?php if ($isCustomized): ?>
                            <span id="tceStatusBadge" class="rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300">Dimodifikasi</span>
                        <?php elseif ($isCustom): ?>
                            <span id="tceStatusBadge" class="rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[10px] font-bold text-violet-800 dark:border-violet-500/40 dark:bg-violet-500/15 dark:text-violet-300">Kustom</span>
                        <?php else: ?>
                            <span id="tceStatusBadge" class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">Standar</span>
                        <?php endif; ?>
                        <span id="tceUnsavedBadge" class="hidden rounded-full border border-orange-300 bg-orange-50 px-2 py-0.5 text-[10px] font-bold text-orange-700 dark:border-orange-500/40 dark:bg-orange-500/20 dark:text-orange-300">Belum disimpan</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <?php if (!$isDocMode): ?>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-[11px] font-semibold dark:border-slate-700 dark:bg-slate-800" role="group" aria-label="Mode tampilan canvas">
                        <button type="button" id="tceModeEditBtn" class="rounded-md bg-white px-2.5 py-1 text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white">Mode Token {{...}}</button>
                        <button type="button" id="tceModePreviewBtn" class="rounded-md px-2.5 py-1 text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">Pratinjau Data</button>
                    </div>
                <?php else: ?>
                    <span id="tceRevBadge" class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">rev <?= $docRev ?></span>
                <?php endif; ?>

                <span id="tceZoomPct" class="hidden h-7 items-center rounded-full border border-slate-200 bg-slate-50 px-2 font-mono text-[10px] font-semibold text-slate-500 sm:inline-flex dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">100%</span>

                <?php if ($isDocMode && $editFormUrl !== ''): ?>
                    <a href="<?= $e($editFormUrl) ?>" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Edit Form</a>
                <?php endif; ?>
                <?php if ($isDocMode && $resyncUrl !== ''): ?>
                    <button type="button" id="tceResyncBtn" class="inline-flex h-8 items-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">Sinkron Form</button>
                <?php endif; ?>

                <?php if (!$isDocMode && $aiSuggestUrl !== ''): ?>
                    <button type="button" id="tceAiSuggestBtn"
                            title="<?= $aiConfigured ? 'Pindai teks statis dan sarankan variabel {{token}} dengan Gemini AI' : 'Atur Gemini API Key di Pengaturan untuk mengaktifkan' ?>"
                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/40 dark:bg-indigo-500/15 dark:text-indigo-300">
                        <span aria-hidden="true">&#10024;</span>
                        <span>Deteksi AI</span>
                    </button>
                <?php endif; ?>

                <?php if (!$isDocMode): ?>
                    <button type="button" id="tceMetaBtn" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Metadata</button>
                <?php endif; ?>

                <?php if ($isDocMode): ?>
                    <button type="button"
                            popovertarget="dd_tce_export"
                            aria-expanded="false"
                            class="action-dd-trigger inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        <span>Unduh / Cetak</span>
                        <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div id="dd_tce_export" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                        <button type="button"
                                id="btnDocDownloadPdf"
                                data-pdf-filename="<?= $e($pdfFilename) ?>"
                                class="action-dd-item">
                            <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                            <span class="min-w-0">
                                <span class="block">Unduh PDF</span>
                                <span class="action-dd-sub">Siap cetak / arsip digital</span>
                            </span>
                        </button>
                        <?php if ($exportDocxUrl !== ''): ?>
                            <a href="<?= $e($exportDocxUrl) ?>" id="tceExportDocxBtn" class="action-dd-item">
                                <span class="action-dd-badge action-dd-badge-docx">DOCX</span>
                                <span class="min-w-0">
                                    <span class="block">Unduh Word (.docx)</span>
                                    <span class="action-dd-sub">Edit lanjut di Word / LibreOffice</span>
                                </span>
                            </a>
                        <?php endif; ?>
                        <hr class="action-dd-sep" aria-hidden="true">
                        <button type="button" id="tcePrintBtn" class="action-dd-item">
                            <span class="action-dd-badge action-dd-badge-print">PRT</span>
                            <span>Cetak Dokumen</span>
                        </button>
                    </div>
                <?php elseif ($previewUrl !== ''): ?>
                    <a href="<?= $e($previewUrl) ?>" target="_blank" rel="noopener"
                       class="inline-flex h-8 items-center rounded-lg border border-sky-200 bg-sky-50 px-2.5 text-[11px] font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300">Pratinjau PDF</a>
                <?php endif; ?>

                <?php if (!$isDocMode && $resetUrl !== ''): ?>
                    <form id="tceResetForm" action="<?= $e($resetUrl) ?>" method="POST"
                          data-confirm="Kembalikan redaksi &amp; gaya halaman template <?= $e($kodeDok) ?> ke standar awal?"
                          data-confirm-title="Reset Template"
                          data-confirm-ok="Ya, Reset"
                          data-confirm-danger="1"
                          class="inline">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_template" value="<?= $templateId ?>">
                        <button type="submit" class="inline-flex h-8 items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">Reset</button>
                    </form>
                <?php endif; ?>

                <button type="button" id="tceSaveBtn" class="btn-role h-8 whitespace-nowrap rounded-lg px-3 text-xs font-bold"><?= $isDocMode ? 'Simpan Draf' : 'Simpan Template' ?></button>
            </div>
        </div>

        <!-- Row 2: Categorized Word / Google Docs Formatting Toolbar -->
        <div class="flex flex-wrap items-center gap-1 px-3 py-1.5 text-[11px]" role="toolbar" aria-label="Peralatan format dokumen">
            <!-- Riwayat -->
            <button type="button" id="tceUndoBtn" class="tce-fmt-btn" title="Urungkan (Ctrl+Z)" disabled>
                <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
            </button>
            <button type="button" id="tceRedoBtn" class="tce-fmt-btn" title="Ulangi (Ctrl+Y)" disabled>
                <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/></svg>
            </button>
            <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <!-- Font & Ukuran (per seleksi atau paragraf aktif) -->
            <select id="tceFontFamily" data-modal-picker="off" aria-label="Jenis font"
                    title="Ubah font teks yang diblok atau paragraf aktif"
                    class="h-7 max-w-[148px] rounded-md border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php foreach ($fontOptions as $f): ?>
                    <option value="<?= $e($f) ?>" <?= strcasecmp($detectedFont, $f) === 0 ? 'selected' : '' ?>><?= $e($f) ?></option>
                <?php endforeach; ?>
            </select>

            <div class="inline-flex items-center rounded-md border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-800" title="Ukuran font teks yang diblok atau paragraf aktif (pt)">
                <button type="button" id="tceFontDec" class="px-1.5 py-0.5 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-700" aria-label="Perkecil font">&minus;</button>
                <input type="number" id="tceFontSize" step="0.5" min="7" max="72" value="<?= $e((string) ($pageStyle['font_size_pt'] ?? 11)) ?>"
                       aria-label="Ukuran font (pt)"
                       class="h-7 w-11 border-0 bg-transparent text-center font-mono text-xs text-slate-900 focus:outline-none dark:text-slate-100">
                <button type="button" id="tceFontInc" class="px-1.5 py-0.5 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-700" aria-label="Perbesar font">+</button>
            </div>

            <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <!-- Gaya Teks -->
            <button type="button" id="tceBoldBtn" class="tce-fmt-btn" title="Tebal (Ctrl+B)" aria-label="Tebal">B</button>
            <button type="button" id="tceItalicBtn" class="tce-fmt-btn italic" title="Miring (Ctrl+I)" aria-label="Miring">I</button>
            <button type="button" id="tceUnderlineBtn" class="tce-fmt-btn underline" title="Garis Bawah (Ctrl+U)" aria-label="Garis bawah">U</button>
            <button type="button" id="tceStrikeBtn" class="tce-fmt-btn line-through" title="Coret (Ctrl+Shift+X)" aria-label="Coret">S</button>

            <!-- Dropdown Warna Teks -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceColorBtn" data-tce-pop="tceColorMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-1.5" title="Warna teks">
                    <span class="flex flex-col items-center leading-none">
                        <span class="text-[11px] font-bold">A</span>
                        <span id="tceColorBar" class="mt-px block h-[2.5px] w-3.5 rounded-sm bg-black"></span>
                    </span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceColorMenu" class="tce-pop-menu" hidden>
                    <div class="tce-pop-heading">Warna Teks</div>
                    <div class="tce-color-grid">
                        <?php foreach (['#000000' => 'Hitam (Standar)', '#334155' => 'Abu Tua', '#C00000' => 'Merah Resmi', '#1E3A8A' => 'Biru Tua', '#0369A1' => 'Biru Laut', '#15803D' => 'Hijau', '#C2410C' => 'Oranye Basarnas', '#6D28D9' => 'Ungu'] as $hex => $cLabel): ?>
                            <button type="button" data-tce-color="<?= $e($hex) ?>" title="<?= $e($cLabel) ?>" class="tce-color-swatch" style="background:<?= $e($hex) ?>;"></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Dropdown Format Teks Lanjutan (Aa) -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceTextMoreBtn" data-tce-pop="tceTextMoreMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-0.5 px-1.5 text-[11px]" title="Superscript, Subscript, Ubah Kapitalisasi & Terapkan Font Global">
                    <span>Aa</span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceTextMoreMenu" class="tce-pop-menu is-wide" hidden>
                    <div class="tce-pop-heading">Posisi Karakter</div>
                    <button type="button" id="tceSupBtn" class="tce-pop-item"><span class="w-6 font-mono font-bold">x<sup>2</sup></span><span>Superscript</span></button>
                    <button type="button" id="tceSubBtn" class="tce-pop-item"><span class="w-6 font-mono font-bold">x<sub>2</sub></span><span>Subscript</span></button>
                    <div class="tce-pop-sep"></div>
                    <div class="tce-pop-heading">Ubah Kapitalisasi</div>
                    <button type="button" data-tce-case="upper" class="tce-pop-item"><span class="w-6 font-mono text-[10px] font-bold">AA</span><span>HURUF BESAR</span></button>
                    <button type="button" data-tce-case="lower" class="tce-pop-item"><span class="w-6 font-mono text-[10px] font-bold">aa</span><span>huruf kecil</span></button>
                    <button type="button" data-tce-case="title" class="tce-pop-item"><span class="w-6 font-mono text-[10px] font-bold">Aa</span><span>Kapital Tiap Kata</span></button>
                    <button type="button" data-tce-case="sentence" class="tce-pop-item"><span class="w-6 font-mono text-[10px] font-bold">A.</span><span>Huruf Awal Kalimat</span></button>
                    <div class="tce-pop-sep"></div>
                    <button type="button" id="tceApplyFontGlobalBtn" class="tce-pop-item font-semibold text-orange-700 dark:text-orange-300">
                        <span>Terapkan Font &amp; Ukuran ke Seluruh Dokumen</span>
                    </button>
                </div>
            </div>

            <button type="button" id="tceClearFmtBtn" class="tce-fmt-btn px-1.5 text-[11px]" title="Hapus semua format teks pada seleksi / paragraf">
                <span class="font-serif italic">T</span><span class="text-[9px] font-bold">&times;</span>
            </button>

            <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <!-- Paragraf: Dropdown Perataan -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceAlignMenuBtn" data-tce-pop="tceAlignMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-1.5" title="Perataan paragraf">
                    <svg id="tceAlignActiveIcon" class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/>
                    </svg>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceAlignMenu" class="tce-pop-menu" hidden>
                    <div class="tce-pop-heading">Perataan Paragraf</div>
                    <button type="button" data-tce-align="left" class="tce-pop-item">
                        <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
                        <span>Rata Kiri</span><span class="tce-pop-shortcut">Ctrl+Shift+L</span>
                    </button>
                    <button type="button" data-tce-align="center" class="tce-pop-item">
                        <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
                        <span>Rata Tengah</span><span class="tce-pop-shortcut">Ctrl+Shift+E</span>
                    </button>
                    <button type="button" data-tce-align="right" class="tce-pop-item">
                        <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>
                        <span>Rata Kanan</span><span class="tce-pop-shortcut">Ctrl+Shift+R</span>
                    </button>
                    <button type="button" data-tce-align="justify" class="tce-pop-item">
                        <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                        <span>Rata Kiri-Kanan</span><span class="tce-pop-shortcut">Ctrl+Shift+J</span>
                    </button>
                </div>
            </div>

            <!-- Paragraf: Dropdown Spasi & Indent -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceSpacingMenuBtn" data-tce-pop="tceSpacingMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-2 text-[11px] font-semibold" title="Spasi baris, sebelum, sesudah, dan indentasi">
                    <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m7 4-3 3 3 3"/><path d="M4 7h12"/><path d="m7 14-3 3 3 3"/><path d="M4 17h12"/><line x1="16" y1="12" x2="21" y2="12"/></svg>
                    <span>Spasi</span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceSpacingMenu" class="tce-pop-menu is-wide space-y-2 p-2.5" hidden>
                    <div class="tce-pop-heading px-0">Spasi Baris</div>
                    <select id="tceLineHeight" data-modal-picker="off" class="h-8 w-full rounded-md border border-slate-300 bg-white px-2 font-mono text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (['1' => '1.0 (Single)', '1.08' => '1.08', '1.15' => '1.15', '1.25' => '1.25', '1.3' => '1.3', '1.4' => '1.4', '1.5' => '1.5 (Resmi)', '1.75' => '1.75', '2' => '2.0 (Double)'] as $val => $lbl): ?>
                            <option value="<?= $e($val) ?>" <?= abs((float) ($pageStyle['line_height'] ?? 1.15) - (float) $val) < 0.03 ? 'selected' : '' ?>><?= $e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="grid grid-cols-3 gap-1.5 text-[10px] font-semibold text-slate-600 dark:text-slate-300">
                        <label class="space-y-0.5">
                            <span>Sblm (pt)</span>
                            <input type="number" id="tceSpaceBefore" step="1" min="0" max="120" value="0" class="h-7 w-full rounded-md border border-slate-300 bg-white px-1 text-center font-mono text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                        <label class="space-y-0.5">
                            <span>Ssdh (pt)</span>
                            <input type="number" id="tceSpaceAfter" step="1" min="0" max="120" value="0" class="h-7 w-full rounded-md border border-slate-300 bg-white px-1 text-center font-mono text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                        <label class="space-y-0.5">
                            <span>Indent (cm)</span>
                            <input type="number" id="tceIndentLeft" step="0.1" min="0" max="10" value="0" class="h-7 w-full rounded-md border border-slate-300 bg-white px-1 text-center font-mono text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                    </div>
                    <div class="tce-pop-sep"></div>
                    <button type="button" id="tceApplySpacingGlobalBtn" class="tce-pop-item font-semibold text-orange-700 dark:text-orange-300">
                        <span>Terapkan Spasi ke Seluruh Dokumen</span>
                    </button>
                </div>
            </div>

            <!-- Paragraf: Dropdown Daftar & Indent -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceListMenuBtn" data-tce-pop="tceListMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-2 text-[11px] font-semibold" title="Penomoran daftar & indentasi">
                    <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><circle cx="5" cy="6" r="1.2" fill="currentColor"/><circle cx="5" cy="12" r="1.2" fill="currentColor"/><circle cx="5" cy="18" r="1.2" fill="currentColor"/></svg>
                    <span>Daftar</span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceListMenu" class="tce-pop-menu" hidden>
                    <div class="tce-pop-heading">Format Daftar</div>
                    <button type="button" data-tce-list="number" class="tce-pop-item"><span class="w-5 font-mono font-bold">1.</span><span>Daftar Bernomor (1, 2, 3)</span></button>
                    <button type="button" data-tce-list="alpha" class="tce-pop-item"><span class="w-5 font-mono font-bold">a.</span><span>Daftar Huruf (a, b, c)</span></button>
                    <button type="button" data-tce-list="bullet" class="tce-pop-item"><span class="w-5 font-mono font-bold">&bull;</span><span>Daftar Poin (Bullet)</span></button>
                    <button type="button" data-tce-list="none" class="tce-pop-item"><span class="w-5 font-mono text-slate-400">&mdash;</span><span>Hapus Penomoran</span></button>
                    <div class="tce-pop-sep"></div>
                    <div class="tce-pop-heading">Indentasi</div>
                    <button type="button" data-tce-indent="inc" class="tce-pop-item"><span>&rarr;</span><span>Tambah Indentasi (+1.27 cm)</span></button>
                    <button type="button" data-tce-indent="dec" class="tce-pop-item"><span>&larr;</span><span>Kurangi Indentasi (&minus;1.27 cm)</span></button>
                </div>
            </div>

            <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <!-- Dropdown Sisipkan -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceInsertMenuBtn" data-tce-pop="tceInsertMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-2 text-[11px] font-semibold" title="Sisipkan paragraf, tabel, layout 2 kolom, garis, atau halaman">
                    <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Sisipkan</span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceInsertMenu" class="tce-pop-menu is-wide" hidden>
                    <button type="button" data-tce-add-block="rich_paragraph" class="tce-pop-item"><span>Paragraf Baru</span></button>
                    <div class="tce-pop-sep"></div>
                    <div class="flex items-center justify-between px-2 pt-1">
                        <span class="tce-pop-heading p-0">Sisip Tabel Cepat</span>
                        <span id="tceTableGridLabel" class="font-mono text-[10px] font-bold text-slate-500">Pilih ukuran</span>
                    </div>
                    <div id="tceTableGridPicker" class="tce-grid-picker" aria-label="Pemilih ukuran tabel"></div>
                    <button type="button" id="tceInsertTableBtn" class="tce-pop-item"><span>Tabel Kustom (Border &amp; Ukuran)...</span></button>
                    <button type="button" id="tceInsertTwoColBtn" class="tce-pop-item"><span>Tata Letak 2 Kolom (Tanpa Border)</span></button>
                    <div class="tce-pop-sep"></div>
                    <button type="button" id="tceInsertHrBtn" class="tce-pop-item"><span>Garis Pemisah Horizontal</span></button>
                    <button type="button" data-tce-add-block="page_break" class="tce-pop-item"><span>Pemisah Halaman</span></button>
                    <button type="button" id="tceInsertCatchBreakBtn" class="tce-pop-item"><span>Pemisah Halaman + Kata Penyambung</span></button>
                    <button type="button" id="tceAutoCatchwordBtn" class="tce-pop-item font-semibold text-orange-700 dark:text-orange-300"><span>Segarkan Paginasi &amp; Kata Penyambung</span></button>
                </div>
            </div>

            <!-- Dropdown Tabel (Kontekstual) -->
            <div class="tce-pop-wrap">
                <button type="button" id="tceTableMenuBtn" data-tce-pop="tceTableMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-2 text-[11px] font-semibold" title="Operasi baris, kolom, gabung & pisah sel tabel">
                    <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="9" y1="4" x2="9" y2="20"/></svg>
                    <span>Tabel</span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tceTableMenu" class="tce-pop-menu is-wide" hidden></div>
            </div>

            <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <!-- Utilitas: Cari & Ganti -->
            <button type="button" id="tceFindBtn" class="tce-fmt-btn gap-1 px-2 text-[11px] font-semibold" title="Cari &amp; Ganti teks (Ctrl+F)">
                <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.2" y2="16.2"/></svg>
                <span class="hidden sm:inline">Cari</span>
            </button>

            <!-- Dropdown Halaman & Tampilan -->
            <div class="tce-pop-wrap ml-auto">
                <button type="button" id="tcePageMenuBtn" data-tce-pop="tcePageMenu" aria-haspopup="menu" aria-expanded="false"
                        class="tce-fmt-btn gap-1 px-2 text-[11px] font-semibold" title="Pengaturan kertas, margin, KOP, penggaris, dan zoom">
                    <svg class="tce-tb-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                    <span id="tcePageSummary"><?= $e(($pageStyle['paper_size'] ?? 'A4') . ' ' . (($pageStyle['orientation'] ?? 'portrait') === 'landscape' ? 'L' : 'P') . ' • ' . ($pageStyle['margins_mm']['top'] ?? 20) . '/' . ($pageStyle['margins_mm']['right'] ?? 20) . '/' . ($pageStyle['margins_mm']['bottom'] ?? 20) . '/' . ($pageStyle['margins_mm']['left'] ?? 25) . 'mm') ?></span>
                    <svg class="tce-caret-svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.25 7.5 10 12.25 14.75 7.5z"/></svg>
                </button>
                <div id="tcePageMenu" class="tce-pop-menu is-right is-wide space-y-1 p-2" hidden>
                    <button type="button" id="tcePageSetupBtn" class="tce-pop-item font-semibold"><span>Ukuran Kertas &amp; Margin...</span></button>
                    <label class="tce-pop-item cursor-pointer">
                        <input type="checkbox" id="tceUseKopToggle" <?= $useKop ? 'checked' : '' ?> class="h-3.5 w-3.5 rounded border-slate-300">
                        <span>Tampilkan KOP Surat Resmi</span>
                    </label>
                    <div class="tce-pop-sep"></div>
                    <div class="tce-pop-heading">Tampilan</div>
                    <button type="button" id="tceToggleRuler" aria-pressed="true" class="tce-pop-item is-active"><span>Penggaris Horizontal</span></button>
                    <button type="button" id="tceToggleGuides" aria-pressed="true" class="tce-pop-item is-active"><span>Batas Margin Kertas</span></button>
                    <div class="tce-pop-sep"></div>
                    <div class="tce-pop-heading">Zoom Kertas</div>
                    <div class="grid grid-cols-3 gap-1 px-1 pb-1">
                        <?php foreach (['auto' => 'Pas', '0.75' => '75%', '0.9' => '90%', '1' => '100%', '1.15' => '115%', '1.25' => '125%'] as $zv => $zl): ?>
                            <button type="button" data-tce-zoom="<?= $e($zv) ?>" class="rounded border border-slate-200 bg-slate-50 px-1.5 py-1 text-center font-mono text-[10px] font-semibold hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700"><?= $e($zl) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Layout: Paper Desk (+ Token Sidebar in template mode only) -->
    <div class="grid grid-cols-1 gap-4 <?= $isDocMode ? '' : 'lg:grid-cols-[minmax(0,1fr)_270px]' ?>">
        <div class="space-y-2 min-w-0">
            <div id="tceDesk" class="tce-desk">
                <div id="tceRulerSticky" class="tce-ruler-sticky no-print" aria-label="Penggaris margin dan indentasi"></div>
                <div id="tceSheetsWrap" class="tce-sheets-wrap"></div>
            </div>
            <div id="tceStatusBar" class="tce-statusbar no-print">
                <span id="tceActiveTarget" class="truncate font-semibold">Klik teks di kertas untuk menyunting — klik area luar untuk melepas blok</span>
                <span id="tceWordCount" class="font-mono text-[10px] font-semibold tabular-nums">0 kata • 0 karakter</span>
            </div>
        </div>

        <?php if (!$isDocMode): ?>
        <aside class="space-y-3 lg:sticky lg:top-[11.5rem] lg:self-start">
            <!-- Token Chip Panel -->
            <section class="surface-card p-3 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold text-slate-900 dark:text-white">Sisip Variabel &#123;&#123;token&#125;&#125;</h2>
                    <?php if ($exportJsonUrl !== ''): ?>
                        <a href="<?= $e($exportJsonUrl) ?>" class="text-[10px] font-semibold text-sky-700 hover:underline dark:text-sky-300">Export JSON</a>
                    <?php endif; ?>
                </div>
                <input type="search" id="tceTokenSearch" placeholder="Cari variabel..."
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <p class="text-[10px] text-slate-500 dark:text-slate-400">Letakkan kursor di teks kertas lalu klik chip untuk menyisipkan.</p>
                <div class="max-h-[42vh] space-y-2 overflow-y-auto pr-1">
                    <?php foreach ($tokenGroups as $grpName => $tokens): ?>
                        <div data-tce-tok-group class="space-y-1">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400"><?= $e($grpName) ?></div>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($tokens as $tok): ?>
                                    <button type="button" data-tce-tok-chip="{{<?= $e($tok) ?>}}"
                                            class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-orange-500/40 dark:hover:bg-orange-500/15">
                                        {{<?= $e($tok) ?>}}
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Quick Block Insert -->
            <section class="surface-card p-3 space-y-2">
                <h2 class="text-xs font-bold text-slate-900 dark:text-white">Sisipkan Blok Baru</h2>
                <div class="grid grid-cols-2 gap-1.5">
                    <?php
                    $addBlockOpts = [
                        'rich_paragraph' => '+ Paragraf',
                        'subjudul' => '+ Subjudul',
                        'pasal' => '+ Pasal',
                        'daftar' => '+ Daftar',
                        'rich_table' => '+ Tabel',
                        'page_break' => '+ Halaman',
                    ];
                    if (!empty($repeaterSources['pegawai_list'])) {
                        $addBlockOpts['repeater_pegawai'] = '+ Tabel Pegawai';
                    }
                    foreach ($addBlockOpts as $bt => $bLbl): ?>
                        <button type="button" data-tce-add-block="<?= $e($bt) ?>"
                                class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                            <?= $e($bLbl) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        </aside>
        <?php endif; ?>
    </div>

    <!-- Fallback Hidden Form for Save -->
    <form id="tceSaveForm" action="<?= $e($saveUrl) ?>" method="POST" class="hidden">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_template" value="<?= $templateId ?>">
        <input type="hidden" name="blocks_payload" id="tceBlocksPayload">
        <input type="hidden" name="page_style_payload" id="tcePageStylePayload">
        <input type="hidden" name="use_kop_payload" id="tceUseKopPayload" value="<?= $useKop ? '1' : '0' ?>">
    </form>

    <!-- Page Setup Dialog -->
    <dialog id="tcePageSetupDialog" class="tce-dialog">
        <div class="space-y-4 p-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                <h3 class="text-sm font-bold">Pengaturan Kertas &amp; Margin</h3>
                <button type="button" data-tce-close="tcePageSetupDialog" class="rounded px-2 py-1 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <label class="space-y-1">
                    <span class="font-semibold">Ukuran Kertas</span>
                    <select id="tceDlgPaper" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 dark:border-slate-700 dark:bg-slate-800">
                        <option value="A4">A4 (210 &times; 297 mm)</option>
                        <option value="F4">F4 / Folio (215 &times; 330 mm)</option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="font-semibold">Orientasi</span>
                    <select id="tceDlgOrient" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 dark:border-slate-700 dark:bg-slate-800">
                        <option value="portrait">Portrait (Tegak)</option>
                        <option value="landscape">Landscape (Mendatar)</option>
                    </select>
                </label>
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">
                <label class="space-y-1">
                    <span class="font-semibold">Atas (mm)</span>
                    <input type="number" id="tceDlgMTop" step="0.5" min="5" max="60" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="space-y-1">
                    <span class="font-semibold">Kanan (mm)</span>
                    <input type="number" id="tceDlgMRight" step="0.5" min="5" max="60" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="space-y-1">
                    <span class="font-semibold">Bawah (mm)</span>
                    <input type="number" id="tceDlgMBottom" step="0.5" min="5" max="60" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="space-y-1">
                    <span class="font-semibold">Kiri (mm)</span>
                    <input type="number" id="tceDlgMLeft" step="0.5" min="5" max="60" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono dark:border-slate-700 dark:bg-slate-800">
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <button type="button" data-tce-close="tcePageSetupDialog" class="btn-secondary text-xs">Batal</button>
                <button type="button" id="tceDlgApplyPage" class="btn-role text-xs">Terapkan ke Canvas</button>
            </div>
        </div>
    </dialog>

    <!-- Metadata Dialog -->
    <?php if ($metaUrl !== ''): ?>
        <dialog id="tceMetaDialog" class="tce-dialog">
            <form action="<?= $e($metaUrl) ?>" method="POST" class="space-y-4 p-5">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="id_template" value="<?= $templateId ?>">
                <input type="hidden" name="orientation" id="tceMetaOrient" value="<?= $e($pageStyle['orientation'] ?? 'portrait') ?>">
                <input type="hidden" name="use_kop" id="tceMetaUseKop" value="<?= $useKop ? '1' : '0' ?>">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <h3 class="text-sm font-bold">Metadata Template (<?= $e($kodeDok) ?>)</h3>
                    <button type="button" data-tce-close="tceMetaDialog" class="rounded px-2 py-1 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
                </div>
                <div class="space-y-3 text-xs">
                    <label class="block space-y-1">
                        <span class="font-semibold">Nama Dokumen</span>
                        <input type="text" name="nama_dokumen" required value="<?= $e($namaDok) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block space-y-1">
                            <span class="font-semibold">Fase</span>
                            <select name="fase" data-modal-picker="off" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 dark:border-slate-700 dark:bg-slate-800">
                                <?php foreach ($faseOptions as $fo): ?>
                                    <option value="<?= $e($fo) ?>" <?= $fase === $fo ? 'selected' : '' ?>><?= $e($fo) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="block space-y-1">
                            <span class="font-semibold">Urutan</span>
                            <input type="number" name="urutan" step="0.1" min="0" max="999" value="<?= $e($urutan) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 font-mono dark:border-slate-700 dark:bg-slate-800">
                        </label>
                    </div>
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="is_numbered" value="1" <?= $isNumbered ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300">
                        <span>Dokumen Bernomor Resmi</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                    <button type="button" data-tce-close="tceMetaDialog" class="btn-secondary text-xs">Batal</button>
                    <button type="submit" class="btn-role text-xs">Simpan Metadata</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>

    <!-- Gemini AI Suggestions Dialog -->
    <dialog id="tceAiDialog" class="tce-dialog">
        <div class="space-y-4 p-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                <h3 class="text-sm font-bold">Saran Deteksi Variabel AI</h3>
                <button type="button" data-tce-close="tceAiDialog" class="rounded px-2 py-1 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
            <p id="tceAiMessage" class="text-xs text-slate-600 dark:text-slate-300">AI hanya menyarankan penggantian teks statis menjadi variabel &#123;&#123;token&#125;&#125; resmi tanpa mengubah font, margin, alignment, atau spasi.</p>
            <div id="tceAiList" class="max-h-72 space-y-2 overflow-y-auto"></div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <button type="button" data-tce-close="tceAiDialog" class="btn-secondary text-xs">Tutup</button>
                <button type="button" id="tceAiApplyBtn" class="btn-role text-xs hidden">Terapkan Yang Dicentang</button>
            </div>
        </div>
    </dialog>

    <!-- Floating Find & Replace Bar (Ctrl+F / Ctrl+H) -->
    <div id="tceFindBar" class="tce-find-bar no-print space-y-2" hidden role="search" aria-label="Cari dan ganti teks">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold">Cari &amp; Ganti</span>
            <div class="flex items-center gap-1.5">
                <span id="tceFindCount" class="font-mono text-[10px] text-slate-500">0/0</span>
                <button type="button" id="tceFindClose" class="rounded px-1.5 py-0.5 text-sm leading-none text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
        </div>
        <div class="flex items-center gap-1">
            <input type="text" id="tceFindInput" placeholder="Cari teks..." class="h-8 flex-1 rounded-md border border-slate-300 bg-white px-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <button type="button" id="tceFindPrev" class="tce-fmt-btn h-8" title="Sebelumnya">&uarr;</button>
            <button type="button" id="tceFindNext" class="tce-fmt-btn h-8" title="Berikutnya">&darr;</button>
        </div>
        <div class="flex items-center gap-1">
            <input type="text" id="tceReplaceInput" placeholder="Ganti dengan..." class="h-8 flex-1 rounded-md border border-slate-300 bg-white px-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <button type="button" id="tceReplaceOne" class="tce-fmt-btn h-8 px-2 text-[11px] font-semibold">Ganti</button>
            <button type="button" id="tceReplaceAll" class="tce-fmt-btn h-8 px-2 text-[11px] font-semibold">Semua</button>
        </div>
    </div>

    <!-- Custom Right-Click Context Menu -->
    <div id="tceContextMenu" class="tce-ctx-menu no-print" hidden role="menu"></div>

    <div id="tceTableDock" class="tce-tbl-dock no-print" hidden></div>
</div>
