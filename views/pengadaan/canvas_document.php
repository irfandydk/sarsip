<?php
declare(strict_types=1);

/**
 * Single-source block-driven Word-Canvas HTML renderer for all Pengadaan documents (19 block types).
 * Contracts:
 *  - Uses exact E-SAR Word-Canvas DOM attributes (data-field-key, data-orig-value, data-style-key, data-style-label).
 *  - ZERO CSS uppercase on any [data-field-key] element.
 *  - Every <table> uses class="no-zebra" and background:transparent (zero color fill on cells).
 *  - Mixed **bold** runs render via <strong data-field-key="{id}.r{i}"> (zero literal **).
 *  - Pure official Basarnas KOP via views/components/kop_surat.php.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
if (!class_exists('PengadaanCanvasBuilder')) {
    require_once $sarsipRoot . '/services/canvas/PengadaanCanvasBuilder.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}
if (!class_exists('TemplatePageStyle')) {
    require_once $sarsipRoot . '/services/doc_template/TemplatePageStyle.php';
}
if (!class_exists('TemplateHtmlRenderer')) {
    require_once $sarsipRoot . '/services/doc_template/TemplateHtmlRenderer.php';
}

$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$blocks = is_array($extra['blocks'] ?? null) ? $extra['blocks'] : [];
$orientation = (($doc['orientation'] ?? $meta['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
$pageStyle = is_array($extra['page_style'] ?? null)
    ? $extra['page_style']
    : TemplatePageStyle::legacyPengadaanDefaults($orientation);
$hasExplicitStyle = !empty($pageStyle['has_explicit_style']);
$docHeader = (string) ($extra['doc_title'] ?? ($meta['doc_label'] ?? 'Dokumen Pengadaan'));
$isLockedPdf = trim((string) ($extra['file_pdf'] ?? '')) !== '';
$isTplPreview = !empty($extra['is_template_preview']);

/**
 * Render inline editable runs (preserving sibling <strong> across saves).
 *
 * @param list<array{key: string, text: string, bold: bool}> $runs
 */
$renderRuns = static function (array $runs, string $label = 'Teks Dokumen', string $extraClass = '') use ($doc): string {
    if ($runs === []) {
        return '';
    }
    $isMulti = count($runs) > 1;
    $html = '';
    foreach ($runs as $r) {
        $key = (string) $r['key'];
        $orig = (string) $r['text'];
        $val = PengadaanCanvasBuilder::effectiveRunText($doc, $key, $orig, $isMulti);
        $edited = DocumentCanvasService::isFieldEdited($doc, $key) ? ' doc-canvas-edited' : '';
        $cls = trim($extraClass . $edited);
        $tag = !empty($r['bold']) ? 'strong' : 'span';
        $html .= '<' . $tag
            . ' data-field-key="' . SecurityHelper::e($key) . '"'
            . ' data-orig-value="' . SecurityHelper::e($orig) . '"'
            . ' data-style-key="' . SecurityHelper::e($key) . '"'
            . ' data-style-label="' . SecurityHelper::e($label) . '"'
            . ($cls !== '' ? ' class="' . SecurityHelper::e($cls) . '"' : '')
            . '>'
            . nl2br(SecurityHelper::e($val), false)
            . '</' . $tag . '>';
    }
    return $html;
};

$isSuratDinas = (($doc['doc_type'] ?? '') === 'surat_dinas');
// Split blocks into sheets on explicit page_break, ssuk_clauses SPK/SSUK break, and foto_grid 2x3 pages.
$openSheet = static function (bool $first = false, bool $hasCatchword = false) use ($orientation, $pageStyle, $hasExplicitStyle, $docHeader, $isLockedPdf, $isTplPreview, $isSuratDinas): void {
    $sheetClass = 'doc-canvas-sheet page-sheet'
        . ($hasExplicitStyle ? '' : ' is-pengadaan')
        . ($orientation === 'landscape' ? ' is-landscape' : '');
    $sheetStyle = $hasExplicitStyle
        ? TemplatePageStyle::sheetInlineStyle($pageStyle)
        : 'color:#000000;background:#ffffff;font-size:var(--doc-font-size, 9.5pt);line-height:var(--doc-line-height, 1.3);';
    if ($hasCatchword) {
        $sheetStyle .= 'display:flex;flex-direction:column;';
    }
    $pdfAttrs = $hasExplicitStyle
        ? TemplatePageStyle::pdfDataAttributes($pageStyle)
        : 'data-pdf-orientation="' . SecurityHelper::e($orientation) . '"';
    if ($hasCatchword) {
        $pdfAttrs .= ' data-has-catchword="1"';
    }
    if ($isSuratDinas) {
        $pdfAttrs .= ' data-pdf-footer="0" data-pdf-exact-page="1"';
    } else {
        $pdfAttrs .= ' data-pdf-header="' . SecurityHelper::e($docHeader) . '"';
    }
    echo '<article class="' . SecurityHelper::e($sheetClass) . '" '
        . $pdfAttrs
        . ' style="' . SecurityHelper::e($sheetStyle) . '">';
    if ($first && $isLockedPdf) {
        echo '<div class="no-print mb-3 rounded border border-emerald-300 bg-emerald-50 px-3 py-2 text-[8.5pt] leading-snug text-emerald-900">'
            . '<strong>Arsip PDF Sah Telah Diunggah (Terkunci):</strong> Dokumen hanya dapat dipratinjau, dicetak, atau diekspor ke Word (.docx).'
            . '</div>';
    } elseif ($first && $isTplPreview) {
        echo '<div class="no-print mb-3 rounded border border-sky-300 bg-sky-50 px-3 py-2 text-[8.5pt] leading-snug text-sky-900">'
            . '<strong>Pratinjau Template (Data Contoh):</strong> Penyuntingan redaksi baku dilakukan melalui menu <em>Edit Redaksi</em> pada katalog Template Dokumen.'
            . '</div>';
    }
};

$closeSheet = static function (): void {
    echo '</article>';
};

$fotoLabels = [
    'sebelum' => 'Foto Sebelum Pelaksanaan (0%)',
    'pelaksanaan' => 'Foto Masa Pelaksanaan (50%)',
    'sesudah' => 'Foto Sesudah Pelaksanaan (100%)',
];

$sheetOpen = false;
$isFirstSheet = true;

// Pre-compute which sheet segments terminate with a non-empty catchword so flex-column pins it bottom-right.
$sheetHasCatchword = [];
$segIdx = 0;
foreach ($blocks as $_blk) {
    if (($_blk['type'] ?? '') === 'page_break') {
        $cw = trim((string) ($_blk['catchword'] ?? ''));
        $isLamp = !empty($_blk['is_lampiran']);
        if ($cw !== '' && !$isLamp) {
            $sheetHasCatchword[$segIdx] = true;
        }
        $segIdx++;
    }
}
$curSegIdx = 0;

foreach ($blocks as $block):
    $type = (string) ($block['type'] ?? '');
    $bId = (string) ($block['id'] ?? 'blk');

    if ($type === 'page_break') {
        $catchword = trim((string) ($block['catchword'] ?? ''));
        $isLampiran = !empty($block['is_lampiran']);
        if ($sheetOpen) {
            if ($catchword !== '' && !$isLampiran) {
                echo '<div class="tce-sheet-catchword" style="margin-top:auto;padding-top:6pt;text-align:right;font-family:inherit;font-size:inherit;line-height:1.15;">'
                    . SecurityHelper::e($catchword)
                    . '</div>';
            }
            $closeSheet();
            $sheetOpen = false;
        }
        $curSegIdx++;
        continue;
    }

    if ($type === 'foto_grid') {
        $groups = is_array($block['groups'] ?? null) ? $block['groups'] : [];
        $hasAnyPhoto = false;
        $isFirstPhotoPage = true;
        foreach (['sebelum', 'pelaksanaan', 'sesudah'] as $katKey) {
            $photos = is_array($groups[$katKey] ?? null) ? $groups[$katKey] : [];
            if ($photos === []) {
                continue;
            }
            $hasAnyPhoto = true;
            $chunks = array_chunk($photos, 6);
            foreach ($chunks as $chunkIdx => $chunk) {
                if (!$sheetOpen) {
                    $openSheet($isFirstSheet);
                    $isFirstSheet = false;
                    $sheetOpen = true;
                } elseif (!$isFirstPhotoPage) {
                    $closeSheet();
                    $openSheet($isFirstSheet);
                    $isFirstSheet = false;
                    $sheetOpen = true;
                }
                $isFirstPhotoPage = false;
                ?>
                <div style="margin-bottom:8pt;text-align:center;">
                    <div style="font-size:1.1em;font-weight:700;text-decoration:underline;">
                        <?= SecurityHelper::e($fotoLabels[$katKey] ?? ucfirst($katKey)) ?>
                        <?= count($chunks) > 1 ? ' (Hal. ' . ($chunkIdx + 1) . ')' : '' ?>
                    </div>
                </div>
                <table class="no-zebra" style="width:100%;border-collapse:separate;border-spacing:8px;background:transparent;table-layout:fixed;">
                    <tbody>
                        <?php foreach (array_chunk($chunk, 2) as $pair): ?>
                            <tr>
                                <?php for ($ci = 0; $ci < 2; $ci++): ?>
                                    <?php $f = $pair[$ci] ?? null; ?>
                                    <td style="width:50%;vertical-align:top;border:<?= is_array($f) ? '1px solid #94a3b8' : 'none' ?>;padding:<?= is_array($f) ? '6px' : '0' ?>;background:transparent;">
                                        <?php if (is_array($f)): ?>
                                            <?php
                                            $fotoId = (int) ($f['id_foto'] ?? 0);
                                            $fotoUrl = AppUrlHelper::url('?action=file_view&scope=pengadaan_dokumentasi&id=' . $fotoId);
                                            $caption = trim((string) ($f['keterangan'] ?? ''));
                                            ?>
                                            <div style="width:100%;aspect-ratio:4/3;background:#ffffff;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                                                <img src="<?= SecurityHelper::e($fotoUrl) ?>"
                                                     alt="<?= SecurityHelper::e($caption !== '' ? $caption : 'Foto Dokumentasi') ?>"
                                                     style="max-width:100%;max-height:100%;object-fit:contain;display:block;">
                                            </div>
                                            <div style="margin-top:4px;font-size:0.84em;text-align:center;color:#000000;line-height:inherit;">
                                                <?= SecurityHelper::e($caption !== '' ? $caption : ($fotoLabels[$katKey] ?? 'Dokumentasi')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php
            }
        }
        if (!$hasAnyPhoto) {
            if (!$sheetOpen) {
                $openSheet($isFirstSheet);
                $isFirstSheet = false;
                $sheetOpen = true;
            }
            ?>
            <div style="margin-top:8pt;border:1px dashed #94a3b8;padding:12pt;text-align:center;font-size:0.95em;color:#475569;background:transparent;">
                Belum ada foto dokumentasi pekerjaan yang diunggah.
            </div>
            <?php
        }
        continue;
    }

    if ($type === 'ssuk_clauses') {
        $includeSpk = !empty($block['include_spk_terms']);
        if ($includeSpk) {
            if (!$sheetOpen) {
                $openSheet($isFirstSheet);
                $isFirstSheet = false;
                $sheetOpen = true;
            }
            ?>
            <div style="text-align:center;margin-bottom:8pt;">
                <div style="font-size:1.16em;font-weight:700;"><?= $renderRuns($block['spk_title_runs'] ?? [], 'Judul Syarat Umum SPK') ?></div>
                <?php if (!empty($block['spk_subtitle_runs'])): ?>
                    <div style="font-size:1.1em;font-weight:700;"><?= $renderRuns($block['spk_subtitle_runs'], 'Subjudul Syarat Umum SPK') ?></div>
                <?php endif; ?>
            </div>
            <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;font-size:0.93em;line-height:inherit;">
                <tbody>
                    <?php foreach ($block['spk_terms'] ?? [] as $term): ?>
                        <tr style="vertical-align:top;">
                            <td style="width:6%;padding:2px 2px 3px 0;font-weight:700;border:none;background:transparent;"><?= SecurityHelper::e((string) ($term['n'] ?? '')) ?></td>
                            <td style="width:94%;padding:2px 0 3px 0;border:none;background:transparent;">
                                <div style="font-weight:700;"><?= $renderRuns($term['judul_runs'] ?? [], 'Judul Ketentuan SPK') ?></div>
                                <?php foreach ($term['isi'] ?? [] as $isi): ?>
                                    <?php $indentPx = ((int) ($isi['d'] ?? 0)) * 14; ?>
                                    <div style="display:flex;gap:4px;margin-top:2px;padding-left:<?= $indentPx ?>px;text-align:justify;">
                                        <?php if (($isi['n'] ?? '') !== ''): ?>
                                            <span style="min-width:16px;flex-shrink:0;"><?= SecurityHelper::e((string) $isi['n']) ?></span>
                                        <?php endif; ?>
                                        <div style="flex:1;<?= !empty($isi['b']) ? 'font-weight:700;' : '' ?>"><?= $renderRuns($isi['runs'] ?? [], 'Isi Ketentuan SPK') ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            $closeSheet();
            $sheetOpen = false;
        }

        if (!$sheetOpen) {
            $openSheet($isFirstSheet);
            $isFirstSheet = false;
            $sheetOpen = true;
        }
        ?>
        <div style="text-align:center;margin-bottom:8pt;">
            <div style="font-size:1.16em;font-weight:700;"><?= $renderRuns($block['ssuk_title_runs'] ?? [], 'Judul SSUK') ?></div>
            <?php if (!empty($block['ssuk_subtitle_runs'])): ?>
                <div style="font-size:1em;font-weight:700;"><?= $renderRuns($block['ssuk_subtitle_runs'], 'Subjudul SSUK') ?></div>
            <?php endif; ?>
        </div>
        <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;font-size:0.91em;line-height:inherit;table-layout:fixed;">
            <colgroup>
                <col style="width:27.5%;">
                <col style="width:72.5%;">
            </colgroup>
            <tbody>
                <?php foreach ($block['ssuk_items'] ?? [] as $item): ?>
                    <?php if (!empty($item['is_bab'])): ?>
                        <tr>
                            <td colspan="2" style="padding:7px 0 3px 0;font-weight:700;font-size:0.95em;border:none;background:transparent;">
                                <?= SecurityHelper::e((string) ($item['n'] ?? '')) ?> <?= $renderRuns($item['bab_runs'] ?? [], 'Bab SSUK') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr style="vertical-align:top;">
                            <td style="padding:3px 6px 3px 0;border:none;font-weight:700;background:transparent;">
                                <div style="display:flex;gap:4px;">
                                    <span style="min-width:16px;flex-shrink:0;"><?= SecurityHelper::e((string) ($item['n'] ?? '')) ?></span>
                                    <span style="flex:1;"><?= $renderRuns($item['judul_runs'] ?? [], 'Judul Pasal SSUK') ?></span>
                                </div>
                            </td>
                            <td style="padding:3px 0 4px 4px;border:none;background:transparent;text-align:justify;">
                                <?php foreach ($item['isi'] ?? [] as $isi): ?>
                                    <?php $indentPx = ((int) ($isi['d'] ?? 0)) * 12; ?>
                                    <div style="display:flex;gap:5px;margin-bottom:2px;padding-left:<?= $indentPx ?>px;">
                                        <?php if (($isi['n'] ?? '') !== ''): ?>
                                            <span style="min-width:22px;flex-shrink:0;"><?= SecurityHelper::e((string) $isi['n']) ?></span>
                                        <?php endif; ?>
                                        <div style="flex:1;<?= !empty($isi['b']) ? 'font-weight:700;' : '' ?>"><?= $renderRuns($isi['runs'] ?? [], 'Ayat SSUK') ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        continue;
    }

    if ($type === 'judul' && !empty($block['page_break_before']) && $sheetOpen) {
        $closeSheet();
        $sheetOpen = false;
    }

    if (!$sheetOpen) {
        $openSheet($isFirstSheet, !empty($sheetHasCatchword[$curSegIdx]));
        $isFirstSheet = false;
        $sheetOpen = true;
    }

    switch ($type):
        case 'kop':
            $kopData = $meta;
            require $sarsipRoot . '/views/components/kop_surat.php';
            break;

        case 'judul':
            ?>
            <div style="margin:8pt 0 10pt 0;text-align:center;line-height:inherit;">
                <div style="font-size:1.21em;font-weight:700;"><?= $renderRuns($block['title_runs'] ?? [], 'Judul Dokumen') ?></div>
                <?php foreach ($block['subtitles'] ?? [] as $subItem): ?>
                    <div style="font-size:1em;font-weight:700;margin-top:2px;"><?= $renderRuns($subItem['runs'] ?? [], 'Subjudul') ?></div>
                <?php endforeach; ?>
                <?php if (!empty($block['nomor_runs'])): ?>
                    <div style="font-size:1em;font-weight:400;margin-top:3px;"><?= $renderRuns($block['nomor_runs'], 'Nomor Dokumen') ?></div>
                <?php endif; ?>
            </div>
            <?php
            break;

        case 'kepala_surat':
            ?>
            <div style="margin:6pt 0 10pt 0;">
                <div style="text-align:right;margin-bottom:4pt;"><?= $renderRuns($block['kota_tanggal_runs'] ?? [], 'Tempat & Tanggal') ?></div>
                <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;font-size:inherit;line-height:inherit;">
                    <tbody>
                        <tr style="vertical-align:top;">
                            <td style="width:15%;padding:1px 0;border:none;background:transparent;">Nomor</td>
                            <td style="width:3%;padding:1px 0;border:none;background:transparent;">:</td>
                            <td style="width:82%;padding:1px 0;border:none;background:transparent;"><?= $renderRuns($block['nomor_runs'] ?? [], 'Nomor Surat') ?></td>
                        </tr>
                        <tr style="vertical-align:top;">
                            <td style="padding:1px 0;border:none;background:transparent;">Sifat</td>
                            <td style="padding:1px 0;border:none;background:transparent;">:</td>
                            <td style="padding:1px 0;border:none;background:transparent;"><?= $renderRuns($block['sifat_runs'] ?? [], 'Sifat Surat') ?></td>
                        </tr>
                        <tr style="vertical-align:top;">
                            <td style="padding:1px 0;border:none;background:transparent;">Lampiran</td>
                            <td style="padding:1px 0;border:none;background:transparent;">:</td>
                            <td style="padding:1px 0;border:none;background:transparent;"><?= $renderRuns($block['lampiran_runs'] ?? [], 'Lampiran') ?></td>
                        </tr>
                        <tr style="vertical-align:top;">
                            <td style="padding:1px 0;border:none;background:transparent;">Hal</td>
                            <td style="padding:1px 0;border:none;background:transparent;">:</td>
                            <td style="padding:1px 0;border:none;background:transparent;"><?= $renderRuns($block['hal_runs'] ?? [], 'Hal Surat') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php
            break;

        case 'tujuan':
            ?>
            <div style="margin:6pt 0 10pt 0;line-height:inherit;">
                <?php foreach ($block['lines'] ?? [] as $lnRuns): ?>
                    <div><?= $renderRuns($lnRuns, 'Alamat Tujuan') ?></div>
                <?php endforeach; ?>
            </div>
            <?php
            break;

        case 'subjudul':
            ?>
            <div style="margin:9pt 0 3pt 0;font-weight:700;text-align:left;">
                <?= $renderRuns($block['runs'] ?? [], 'Subjudul Bagian') ?>
            </div>
            <?php
            break;

        case 'pasal':
            ?>
            <div style="margin:10pt 0 4pt 0;text-align:center;line-height:inherit;">
                <div style="font-weight:700;"><?= $renderRuns($block['nomor_runs'] ?? [], 'Nomor Pasal') ?></div>
                <div style="font-weight:700;"><?= $renderRuns($block['judul_runs'] ?? [], 'Judul Pasal') ?></div>
            </div>
            <?php
            break;

        case 'paragraf':
            $align = in_array((string) ($block['align'] ?? 'justify'), ['left', 'center', 'right', 'justify'], true)
                ? (string) $block['align']
                : 'justify';
            $indentL = isset($block['indent_left_cm']) && is_numeric($block['indent_left_cm'])
                ? max(0.0, (float) $block['indent_left_cm'])
                : max(0.0, (float) ($block['indent_cm'] ?? 0));
            $indentR = isset($block['indent_right_cm']) && is_numeric($block['indent_right_cm'])
                ? max(0.0, (float) $block['indent_right_cm'])
                : 0.0;
            $firstLine = isset($block['first_line_cm']) && is_numeric($block['first_line_cm'])
                ? (float) $block['first_line_cm']
                : 0.0;
            $hanging = isset($block['hanging_cm']) && is_numeric($block['hanging_cm'])
                ? max(0.0, (float) $block['hanging_cm'])
                : 0.0;
            $hasSb = array_key_exists('space_before_pt', $block) && is_numeric($block['space_before_pt']);
            $hasSa = array_key_exists('space_after_pt', $block) && is_numeric($block['space_after_pt']);
            $marginCss = ($hasSb || $hasSa)
                ? 'margin:' . ($hasSb ? (float) $block['space_before_pt'] : 0) . 'pt 0 ' . ($hasSa ? (float) $block['space_after_pt'] : 0) . 'pt 0;'
                : 'margin:3pt 0;';
            $pStyle = $marginCss . "text-align:{$align};white-space:pre-wrap;tab-size:1.27cm;-moz-tab-size:1.27cm;"
                . (!empty($block['bold']) ? 'font-weight:700;' : '')
                . (!empty($block['italic']) ? 'font-style:italic;' : '')
                . (isset($block['lineHeight']) && is_numeric($block['lineHeight']) ? 'line-height:' . (float) $block['lineHeight'] . ';' : '')
                . ($indentL > 0 ? "padding-left:{$indentL}cm;" : '')
                . ($indentR > 0 ? "padding-right:{$indentR}cm;" : '')
                . ($hanging > 0 ? "text-indent:-{$hanging}cm;" : (abs($firstLine) > 0.001 ? "text-indent:{$firstLine}cm;" : ''));
            ?>
            <p style="<?= SecurityHelper::e($pStyle) ?>"><?= $renderRuns($block['runs'] ?? [], 'Paragraf') ?></p>
            <?php
            break;

        case 'rich_paragraph':
            echo TemplateHtmlRenderer::renderRichParagraph($block, $doc, $pageStyle);
            break;

        case 'rich_table':
            echo TemplateHtmlRenderer::renderRichTable($block, $doc, $pageStyle);
            break;

        case 'repeater_table':
            echo TemplateHtmlRenderer::renderRepeaterTable($block, $doc, $pageStyle);
            break;

        case 'ttd_qr_slot':
            echo TemplateHtmlRenderer::renderTtdQrSlot($block);
            break;

        case 'doc_foto_grid':
            echo TemplateHtmlRenderer::renderDocFotoGrid($block);
            break;

        case 'hr_line':
            echo '<hr style="border:0;border-top:1.5px solid #000000;margin:8pt 0;">';
            break;

        case 'kv_table':
            $lblPct = min(50, max(16, round(((float) ($block['label_cm'] ?? 4.6) / 16.0) * 100, 1)));
            $valPct = max(45, round(100 - $lblPct - 3, 1));
            $indentCm = (float) ($block['indent_cm'] ?? 0);
            $bordered = empty($block['borderless']);
            $cellBorder = $bordered ? 'border:1px solid #000000;padding:3px 6px;' : 'border:none;padding:1.5px 2px;';
            ?>
            <table class="no-zebra" style="width:<?= $indentCm > 0 ? "calc(100% - {$indentCm}cm)" : '100%' ?>;<?= $indentCm > 0 ? "margin-left:{$indentCm}cm;" : '' ?>border-collapse:collapse;background:transparent;margin-top:3pt;margin-bottom:5pt;font-size:0.97em;line-height:inherit;table-layout:fixed;">
                <colgroup>
                    <col style="width:<?= $lblPct ?>%;">
                    <col style="width:3%;">
                    <col style="width:<?= $valPct ?>%;">
                </colgroup>
                <tbody>
                    <?php foreach ($block['rows'] ?? [] as $row): ?>
                        <tr style="vertical-align:top;">
                            <td style="<?= $cellBorder ?>background:transparent;"><?= $renderRuns($row['label_runs'] ?? [], 'Label Data') ?></td>
                            <td style="<?= $cellBorder ?>text-align:center;background:transparent;">:</td>
                            <td style="<?= $cellBorder ?>background:transparent;"><?= $renderRuns($row['value_runs'] ?? [], 'Nilai Data') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            break;

        case 'info_box_table':
            $lblPct = min(50, max(20, round(((float) ($block['label_cm'] ?? 5.0) / 16.0) * 100, 1)));
            $valPct = round(100 - $lblPct, 1);
            ?>
            <table class="no-zebra" style="width:100%;border-collapse:collapse;border:1px solid #000000;background:transparent;margin:5pt 0 7pt 0;font-size:0.95em;line-height:inherit;table-layout:fixed;">
                <colgroup>
                    <col style="width:<?= $lblPct ?>%;">
                    <col style="width:<?= $valPct ?>%;">
                </colgroup>
                <tbody>
                    <?php foreach ($block['rows'] ?? [] as $row): ?>
                        <tr style="vertical-align:top;">
                            <td style="border:1px solid #000000;padding:3px 6px;font-weight:700;background:transparent;"><?= $renderRuns($row['label_runs'] ?? [], 'Label Ringkasan') ?></td>
                            <td style="border:1px solid #000000;padding:3px 6px;background:transparent;"><?= $renderRuns($row['value_runs'] ?? [], 'Nilai Ringkasan') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            break;

        case 'daftar':
            $indentCm = (float) ($block['indent_cm'] ?? 0);
            ?>
            <div style="margin:3pt 0 5pt <?= $indentCm > 0 ? "{$indentCm}cm" : '0' ?>;font-size:0.98em;line-height:inherit;">
                <?php foreach ($block['items'] ?? [] as $it): ?>
                    <div style="display:flex;align-items:flex-start;gap:5px;margin-bottom:2pt;text-align:justify;">
                        <?php if (($it['label'] ?? '') !== ''): ?>
                            <span style="min-width:18px;flex-shrink:0;"><?= SecurityHelper::e((string) $it['label']) ?></span>
                        <?php endif; ?>
                        <div style="flex:1;"><?= $renderRuns($it['runs'] ?? [], 'Poin Daftar') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
            break;

        case 'ketentuan_tab':
            ?>
            <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;margin:4pt 0 6pt 0;font-size:0.98em;line-height:inherit;table-layout:fixed;">
                <colgroup>
                    <col style="width:5%;">
                    <col style="width:27%;">
                    <col style="width:3%;">
                    <col style="width:65%;">
                </colgroup>
                <tbody>
                    <?php foreach ($block['rows'] ?? [] as $row): ?>
                        <tr style="vertical-align:top;">
                            <td style="border:none;padding:2px 2px;background:transparent;"><?= SecurityHelper::e((string) ($row['num'] ?? '')) ?></td>
                            <td style="border:none;padding:2px 4px 2px 0;background:transparent;"><?= SecurityHelper::e((string) ($row['label'] ?? '')) ?></td>
                            <td style="border:none;padding:2px 2px;text-align:center;background:transparent;">:</td>
                            <td style="border:none;padding:2px 0 2px 2px;text-align:justify;background:transparent;"><?= $renderRuns($row['value_runs'] ?? [], 'Ketentuan SPMK') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            break;

        case 'data_table':
            $cols = is_array($block['columns'] ?? null) ? $block['columns'] : [];
            $totalW = array_sum(array_map(static fn (array $c): float => max(0.5, (float) ($c['width_cm'] ?? 2.0)), $cols));
            if ($totalW <= 0) {
                $totalW = 16.0;
            }
            ?>
            <table class="no-zebra" style="width:100%;border-collapse:collapse;border:1px solid #000000;background:transparent;margin:5pt 0 7pt 0;font-size:0.91em;line-height:inherit;table-layout:fixed;">
                <colgroup>
                    <?php foreach ($cols as $col): ?>
                        <?php $pct = round((max(0.5, (float) ($col['width_cm'] ?? 2.0)) / $totalW) * 100, 2); ?>
                        <col style="width:<?= $pct ?>%;">
                    <?php endforeach; ?>
                </colgroup>
                <thead>
                    <tr>
                        <?php foreach ($cols as $col): ?>
                            <th style="border:1px solid #000000;padding:4px 4px;font-weight:700;text-align:center;background:transparent;color:#000000;">
                                <?= SecurityHelper::e((string) ($col['header'] ?? '')) ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($block['rows'] ?? [] as $row): ?>
                        <?php
                        $rType = (string) ($row['row_type'] ?? 'item');
                        $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
                        $rowWeight = in_array($rType, ['category_header', 'subtotal'], true) ? 'font-weight:700;' : '';
                        ?>
                        <tr style="vertical-align:top;<?= $rowWeight ?>">
                            <?php foreach ($cols as $ci => $col): ?>
                                <?php
                                $cell = $cells[$ci] ?? ['text' => '', 'runs' => []];
                                $align = in_array((string) ($col['align'] ?? 'left'), ['left', 'center', 'right', 'justify'], true)
                                    ? (string) $col['align']
                                    : 'left';
                                ?>
                                <td style="border:1px solid #000000;padding:3px 4px;text-align:<?= $align ?>;background:transparent;word-break:break-word;">
                                    <?php if (!empty($cell['runs'])): ?>
                                        <?= $renderRuns($cell['runs'], (string) ($col['header'] ?? 'Sel Tabel')) ?>
                                    <?php else: ?>
                                        <?= SecurityHelper::e((string) ($cell['text'] ?? '')) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($block['summary_rows'] ?? [] as $sr): ?>
                        <?php
                        $colspan = max(1, (int) ($sr['colspan'] ?? 1));
                        $valColspan = max(1, (int) ($sr['value_colspan'] ?? 1));
                        $trailEmpty = max(0, (int) ($sr['trailing_empty'] ?? 0));
                        $boldStyle = !empty($sr['bold']) ? 'font-weight:700;' : '';
                        ?>
                        <tr style="vertical-align:top;<?= $boldStyle ?>">
                            <td colspan="<?= $colspan ?>" style="border:1px solid #000000;padding:3px 5px;text-align:right;background:transparent;">
                                <?= $renderRuns($sr['label_runs'] ?? [], 'Label Ringkasan Tabel') ?>
                            </td>
                            <td colspan="<?= $valColspan ?>" style="border:1px solid #000000;padding:3px 5px;text-align:right;background:transparent;">
                                <?= $renderRuns($sr['value_runs'] ?? [], 'Nilai Ringkasan Tabel') ?>
                            </td>
                            <?php if ($trailEmpty > 0): ?>
                                <td colspan="<?= $trailEmpty ?>" style="border:1px solid #000000;padding:3px 4px;background:transparent;"></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            break;

        case 'sskk_table':
            ?>
            <table class="no-zebra" style="width:100%;border-collapse:collapse;border:1px solid #000000;background:transparent;margin:5pt 0 7pt 0;font-size:0.91em;line-height:inherit;table-layout:fixed;">
                <colgroup>
                    <col style="width:28.75%;">
                    <col style="width:11.25%;">
                    <col style="width:60%;">
                </colgroup>
                <thead>
                    <tr>
                        <th style="border:1px solid #000000;padding:4px;font-weight:700;text-align:center;background:transparent;color:#000000;">Klausul dalam SSUK</th>
                        <th style="border:1px solid #000000;padding:4px;font-weight:700;text-align:center;background:transparent;color:#000000;">No. SSUK</th>
                        <th style="border:1px solid #000000;padding:4px;font-weight:700;text-align:center;background:transparent;color:#000000;">Pengaturan dalam SSKK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($block['rows'] ?? [] as $row): ?>
                        <tr style="vertical-align:top;">
                            <td style="border:1px solid #000000;padding:3px 5px;font-weight:700;background:transparent;"><?= $renderRuns($row['klausul_runs'] ?? [], 'Klausul SSKK') ?></td>
                            <td style="border:1px solid #000000;padding:3px 4px;text-align:center;background:transparent;"><?= SecurityHelper::e((string) ($row['no_ssuk'] ?? '')) ?></td>
                            <td style="border:1px solid #000000;padding:3px 5px;text-align:justify;background:transparent;">
                                <?php foreach ($row['isi'] ?? [] as $isi): ?>
                                    <div style="margin-bottom:2px;<?= !empty($isi['b']) ? 'font-weight:700;' : '' ?>"><?= $renderRuns($isi['runs'] ?? [], 'Ketentuan SSKK') ?></div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            break;

        case 'kuitansi_header':
            ?>
            <div style="border:1.5px solid #000000;padding:10pt 12pt;margin:6pt 0 10pt 0;background:transparent;font-size:0.98em;line-height:inherit;">
                <div style="display:flex;justify-content:flex-end;margin-bottom:6pt;">
                    <table class="no-zebra" style="border-collapse:collapse;background:transparent;font-size:0.93em;">
                        <tbody>
                            <tr>
                                <td style="border:none;padding:1px 4px 1px 0;background:transparent;"><?= SecurityHelper::e((string) ($block['ta_label'] ?? 'Tahun Anggaran')) ?></td>
                                <td style="border:none;padding:1px 4px;background:transparent;">:</td>
                                <td style="border:none;padding:1px 0;font-weight:700;background:transparent;"><?= $renderRuns($block['ta_value_runs'] ?? [], 'Tahun Anggaran') ?></td>
                            </tr>
                            <tr>
                                <td style="border:none;padding:1px 4px 1px 0;background:transparent;"><?= SecurityHelper::e((string) ($block['mak_label'] ?? 'Mata Anggaran')) ?></td>
                                <td style="border:none;padding:1px 4px;background:transparent;">:</td>
                                <td style="border:none;padding:1px 0;font-weight:700;background:transparent;"><?= $renderRuns($block['mak_value_runs'] ?? [], 'Mata Anggaran') ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="text-align:center;margin-bottom:10pt;">
                    <div style="font-size:1.37em;font-weight:700;letter-spacing:1.5px;text-decoration:underline;"><?= $renderRuns($block['title_runs'] ?? [], 'Judul Kuitansi') ?></div>
                    <div style="font-size:1em;margin-top:2pt;"><?= $renderRuns($block['nomor_runs'] ?? [], 'Nomor Kuitansi') ?></div>
                </div>

                <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;font-size:inherit;margin-bottom:10pt;table-layout:fixed;">
                    <colgroup>
                        <col style="width:27%;">
                        <col style="width:3%;">
                        <col style="width:70%;">
                    </colgroup>
                    <tbody>
                        <tr style="vertical-align:top;">
                            <td style="border:none;padding:3px 0;background:transparent;">Sudah terima dari</td>
                            <td style="border:none;padding:3px 0;background:transparent;">:</td>
                            <td style="border:none;padding:3px 0;background:transparent;"><?= $renderRuns($block['sudah_terima_runs'] ?? [], 'Sudah Terima Dari') ?></td>
                        </tr>
                        <tr style="vertical-align:top;">
                            <td style="border:none;padding:3px 0;background:transparent;">Uang sejumlah</td>
                            <td style="border:none;padding:3px 0;background:transparent;">:</td>
                            <td style="border:1px solid #000000;padding:4px 7px;font-style:italic;font-weight:700;background:transparent;"><?= $renderRuns($block['uang_sejumlah_runs'] ?? [], 'Uang Sejumlah') ?></td>
                        </tr>
                        <tr style="vertical-align:top;">
                            <td style="border:none;padding:5px 0 3px 0;background:transparent;">Untuk pembayaran</td>
                            <td style="border:none;padding:5px 0 3px 0;background:transparent;">:</td>
                            <td style="border:none;padding:5px 0 3px 0;text-align:justify;background:transparent;"><?= $renderRuns($block['untuk_pembayaran_runs'] ?? [], 'Untuk Pembayaran') ?></td>
                        </tr>
                    </tbody>
                </table>

                <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;margin-top:8pt;table-layout:fixed;">
                    <tbody>
                        <tr style="vertical-align:top;">
                            <td style="width:52%;border:none;padding:4px 12px 0 0;background:transparent;">
                                <div style="border-top:2px solid #000000;border-bottom:2px solid #000000;padding:6px 8px;font-size:1.16em;font-weight:700;">
                                    JUMLAH : <?= $renderRuns($block['jumlah_box_runs'] ?? [], 'Jumlah Kuitansi') ?>
                                </div>
                                <div style="margin-top:4pt;font-size:0.86em;font-style:italic;">
                                    <?= $renderRuns($block['catatan_pajak_runs'] ?? [], 'Catatan Pajak') ?>
                                </div>
                            </td>
                            <td style="width:48%;border:none;padding:0 0 0 12px;text-align:left;background:transparent;font-size:0.97em;">
                                <?php foreach ($block['penerimaan_lines'] ?? [] as $lnRuns): ?>
                                    <div><?= $renderRuns($lnRuns, 'Penerima Kuitansi') ?></div>
                                <?php endforeach; ?>
                                <?php if (($block['penerimaan_meterai'] ?? '') !== ''): ?>
                                    <div style="margin:6pt 0;display:inline-block;border:1px dashed #64748b;padding:4px 8px;font-size:0.79em;color:#475569;">
                                        <?= SecurityHelper::e((string) $block['penerimaan_meterai']) ?>
                                    </div>
                                <?php else: ?>
                                    <div style="height:40pt;"></div>
                                <?php endif; ?>
                                <div style="margin-top:4pt;font-weight:700;text-decoration:underline;"><?= $renderRuns($block['penerimaan_nama_runs'] ?? [], 'Nama Penerima') ?></div>
                                <div><?= $renderRuns($block['penerimaan_nip_runs'] ?? [], 'Jabatan Penerima') ?></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php
            break;

        case 'tanda_tangan':
            $cols = is_array($block['columns'] ?? null) ? $block['columns'] : [];
            $colCount = max(1, count($cols));
            ?>
            <table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;margin-top:14pt;table-layout:fixed;font-size:0.97em;line-height:inherit;">
                <tbody>
                    <tr style="vertical-align:top;">
                        <?php if ($colCount === 1): ?>
                            <?php $single = $cols[0] ?? ['lines' => [], 'nama_runs' => [], 'nip_runs' => [], 'meterai' => '']; ?>
                            <td style="width:52%;border:none;background:transparent;"></td>
                            <td style="width:48%;border:none;text-align:left;background:transparent;">
                                <?php foreach ($single['lines'] ?? [] as $lnRuns): ?>
                                    <div><?= $lnRuns !== [] ? $renderRuns($lnRuns, 'Header Tanda Tangan') : '&nbsp;' ?></div>
                                <?php endforeach; ?>
                                <?php if (($single['meterai'] ?? '') !== ''): ?>
                                    <div style="margin:6pt 0;display:inline-block;border:1px dashed #64748b;padding:4px 8px;font-size:0.79em;color:#475569;">
                                        <?= SecurityHelper::e((string) $single['meterai']) ?>
                                    </div>
                                    <div style="height:14pt;"></div>
                                <?php else: ?>
                                    <div style="height:40pt;"></div>
                                <?php endif; ?>
                                <div style="font-weight:700;text-decoration:underline;"><?= $renderRuns($single['nama_runs'] ?? [], 'Nama Penandatangan') ?></div>
                                <div><?= $renderRuns($single['nip_runs'] ?? [], 'NIP/Jabatan Penandatangan') ?></div>
                            </td>
                        <?php else: ?>
                            <?php foreach ($cols as $ci => $col): ?>
                                <td style="width:<?= round(100 / $colCount, 1) ?>%;border:none;padding:0 <?= $ci === 0 ? '14px' : '0' ?> 0 <?= $ci === 0 ? '0' : '14px' ?>;text-align:left;background:transparent;">
                                    <?php foreach ($col['lines'] ?? [] as $lnRuns): ?>
                                        <div><?= $lnRuns !== [] ? $renderRuns($lnRuns, 'Header Tanda Tangan') : '&nbsp;' ?></div>
                                    <?php endforeach; ?>
                                    <?php if (($col['meterai'] ?? '') !== ''): ?>
                                        <div style="margin:6pt 0;display:inline-block;border:1px dashed #64748b;padding:4px 8px;font-size:0.79em;color:#475569;">
                                            <?= SecurityHelper::e((string) $col['meterai']) ?>
                                        </div>
                                        <div style="height:14pt;"></div>
                                    <?php else: ?>
                                        <div style="height:40pt;"></div>
                                    <?php endif; ?>
                                    <div style="font-weight:700;text-decoration:underline;"><?= $renderRuns($col['nama_runs'] ?? [], 'Nama Penandatangan') ?></div>
                                    <div><?= $renderRuns($col['nip_runs'] ?? [], 'NIP/Jabatan Penandatangan') ?></div>
                                </td>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tr>
                </tbody>
            </table>
            <?php
            break;

        case 'tembusan':
            ?>
            <div style="margin-top:12pt;font-size:0.95em;line-height:inherit;">
                <div style="font-weight:700;margin-bottom:2pt;">Tembusan Yth.:</div>
                <?php foreach (array_values($block['items'] ?? []) as $ii => $itRuns): ?>
                    <div style="display:flex;gap:5px;">
                        <span style="min-width:16px;flex-shrink:0;"><?= ($ii + 1) ?>.</span>
                        <div style="flex:1;"><?= is_array($itRuns) ? $renderRuns($itRuns, 'Tembusan') : SecurityHelper::e((string) $itRuns) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
            break;
    endswitch;
endforeach;

if ($sheetOpen) {
    $closeSheet();
}
?>
