<?php
declare(strict_types=1);

use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
foreach ([
    '/helpers/DocStyleHelper.php',
    '/services/canvas/PengadaanCanvasBuilder.php',
    '/services/DocumentCanvasService.php',
    '/services/WordExportService.php',
    '/services/doc_template/TemplatePageStyle.php',
    '/services/doc_template/TemplateWordRenderer.php',
] as $rel) {
    if (is_file($sarsipRoot . $rel)) {
        require_once $sarsipRoot . $rel;
    }
}

/**
 * Single-source block-driven PhpWord exporter mirroring views/pengadaan/canvas_document.php.
 * Contracts:
 *  - Uses pure official Basarnas KOP (WordExportService::addKopInstansi()).
 *  - ZERO table cell shading / w:shd color fill.
 *  - Mirrors all 19 block types, inline bold TextRuns, summary_rows colspan/value_colspan/trailing_empty.
 *  - Cleans up LPP 4:3 white-padded temp JPEGs via WordExportService::registerTempFile().
 */
final class PengadaanWordBuilder
{
    private const CONTENT_WIDTH_CM = 16.0;

    /**
     * OOXML integer twips: PhpWord writes floats verbatim into w:w / w:margin attributes (K4-H04).
     */
    private static function tw(float $cm): int
    {
        return (int) round(Converter::cmToTwip($cm));
    }

    /**
     * OOXML font sizes are half-points (w:sz = size * 2); snap to the nearest 0.5pt (K4-H04).
     */
    private static function pt(float $size): float
    {
        return round($size * 2) / 2;
    }

    /**
     * @param array<string, mixed> $doc
     */
    public static function build(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $blocks = is_array($extra['blocks'] ?? null) ? $extra['blocks'] : [];
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $globalStyles = $styles['global'];
        $elStyles = $styles['elements'];

        $orientation = (($doc['orientation'] ?? $meta['orientation'] ?? 'portrait') === 'landscape')
            ? 'landscape'
            : 'portrait';

        $pageStyle = is_array($extra['page_style'] ?? null)
            ? $extra['page_style']
            : TemplatePageStyle::legacyPengadaanDefaults($orientation);
        $hasExplicitStyle = !empty($pageStyle['has_explicit_style']);

        if ($hasExplicitStyle) {
            if (!isset($globalStyles['fontFamily']) && !empty($pageStyle['font_family'])) {
                $fontName = DocStyleHelper::sanitizeCustomFontName((string) $pageStyle['font_family'], $fontName);
            }
            if (!isset($globalStyles['fontSizePt']) && isset($pageStyle['font_size_pt'])) {
                $fontSize = (float) $pageStyle['font_size_pt'];
            }
            if (!isset($globalStyles['lineHeight']) && isset($pageStyle['line_height'])) {
                $lineHeight = (float) $pageStyle['line_height'];
            }
            $bodySize = self::pt(max(7.0, min(24.0, $fontSize)));
            $phpWord->setDefaultFontName($fontName);
            $phpWord->setDefaultFontSize($bodySize);
            $section = TemplateWordRenderer::applyPageStyleSection($phpWord, $pageStyle);
            $contentWidthCm = TemplatePageStyle::paperDimensionsMm($pageStyle)['content_width_cm'];
        } else {
            $bodySize = self::pt(max(8.5, min(10.5, $fontSize)));
            $section = self::addPageSection($phpWord, $orientation);
            $contentWidthCm = self::CONTENT_WIDTH_CM;
        }

        $prevHadCatchword = false;
        $firstSectionUsed = false;

        // Pre-scan contiguous TTD signature clusters and keep every item with the next
        // (except the last item, e.g., NIP) so Word/LibreOffice never splits a signature across pages.
        $isTtdBlock = static function (mixed $b): bool {
            if (!is_array($b)) {
                return false;
            }
            $bType = (string) ($b['type'] ?? '');
            $bId = (string) ($b['id'] ?? '');
            $bBind = (string) ($b['bind'] ?? '');
            return $bBind === 'ttd_block'
                || $bType === 'tanda_tangan'
                || $bType === 'ttd_qr_slot'
                || str_starts_with($bId, 'ttd_');
        };
        $blocks = array_values($blocks);
        $bCount = count($blocks);
        for ($bi = 0; $bi < $bCount; $bi++) {
            if (!$isTtdBlock($blocks[$bi])) {
                continue;
            }
            $bEnd = $bi;
            while ($bEnd + 1 < $bCount && $isTtdBlock($blocks[$bEnd + 1])) {
                $bEnd++;
            }
            for ($bk = $bi; $bk < $bEnd; $bk++) {
                if (($blocks[$bk]['type'] ?? '') === 'rich_paragraph') {
                    $blocks[$bk]['keep_next'] = true;
                    $blocks[$bk]['keep_lines'] = true;
                }
            }
            if (($blocks[$bEnd]['type'] ?? '') === 'rich_paragraph') {
                $blocks[$bEnd]['keep_lines'] = true;
            }
            $bi = $bEnd;
        }

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = (string) ($block['type'] ?? '');

            switch ($type) {
                case 'page_break':
                    $catchword = trim((string) ($block['catchword'] ?? ''));
                    $isLampiran = !empty($block['is_lampiran']);
                    if ($hasExplicitStyle && $catchword !== '' && !$isLampiran) {
                        $ftr = $section->addFooter();
                        $ftr->addText(
                            $catchword,
                            ['name' => $fontName, 'size' => $bodySize],
                            ['alignment' => Jc::END, 'spaceBefore' => 0, 'spaceAfter' => 0]
                        );
                        $section = TemplateWordRenderer::applyPageStyleSection($phpWord, $pageStyle, ['breakType' => 'nextPage']);
                        $prevHadCatchword = true;
                        $firstSectionUsed = true;
                    } elseif ($hasExplicitStyle && $prevHadCatchword) {
                        // Ensure Word does NOT inherit the prior section's catchword footer onto Page 2 / Lampiran.
                        $section->addFooter()->addText('', ['name' => $fontName, 'size' => 1], ['spaceAfter' => 0]);
                        $section = TemplateWordRenderer::applyPageStyleSection($phpWord, $pageStyle, ['breakType' => 'nextPage']);
                        $prevHadCatchword = false;
                        $firstSectionUsed = true;
                    } else {
                        $section->addPageBreak();
                    }
                    break;

                case 'kop':
                    WordExportService::addKopInstansi($section, $meta, $fontName, $contentWidthCm);
                    break;

                case 'rich_paragraph':
                    TemplateWordRenderer::renderRichParagraph($section, $block, $doc, $elStyles, $pageStyle, $fontName, $bodySize, $lineHeight);
                    break;

                case 'rich_table':
                    TemplateWordRenderer::renderRichTable($section, $block, $doc, $elStyles, $pageStyle, $fontName, $bodySize, $lineHeight);
                    break;

                case 'repeater_table':
                    TemplateWordRenderer::renderRepeaterTable($section, $block, $doc, $elStyles, $pageStyle, $fontName, $bodySize, $lineHeight);
                    break;

                case 'ttd_qr_slot':
                    TemplateWordRenderer::renderTtdQrSlot($section, $block);
                    break;

                case 'doc_foto_grid':
                    TemplateWordRenderer::renderDocFotoGrid($section, $block, $fontName, $bodySize);
                    break;

                case 'hr_line':
                    $section->addText('', ['name' => $fontName, 'size' => 1], [
                        'spaceBefore' => 120,
                        'spaceAfter' => 120,
                        'borderBottomSize' => 12,
                        'borderBottomColor' => '000000',
                    ]);
                    break;

                case 'judul':
                    if (!empty($block['page_break_before'])) {
                        $section->addPageBreak();
                    }
                    self::addRunsParagraph(
                        $section,
                        $doc,
                        $block['title_runs'] ?? [],
                        $elStyles,
                        $fontName,
                        $bodySize + 1.5,
                        ['bold' => true],
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 100, 'spaceAfter' => 25, 'lineHeight' => 1.15]
                    );
                    foreach ($block['subtitles'] ?? [] as $subItem) {
                        self::addRunsParagraph(
                            $section,
                            $doc,
                            $subItem['runs'] ?? [],
                            $elStyles,
                            $fontName,
                            $bodySize,
                            ['bold' => true],
                            ['alignment' => Jc::CENTER, 'spaceAfter' => 20, 'lineHeight' => 1.15]
                        );
                    }
                    if (!empty($block['nomor_runs'])) {
                        self::addRunsParagraph(
                            $section,
                            $doc,
                            $block['nomor_runs'],
                            $elStyles,
                            $fontName,
                            $bodySize,
                            [],
                            ['alignment' => Jc::CENTER, 'spaceAfter' => 100, 'lineHeight' => 1.15]
                        );
                    }
                    break;

                case 'kepala_surat':
                    self::addRunsParagraph(
                        $section,
                        $doc,
                        $block['kota_tanggal_runs'] ?? [],
                        $elStyles,
                        $fontName,
                        $bodySize,
                        [],
                        ['alignment' => Jc::END, 'spaceBefore' => 60, 'spaceAfter' => 40, 'lineHeight' => 1.15]
                    );
                    $kt = $section->addTable(self::borderlessTableStyle());
                    foreach ([
                        ['Nomor', 'nomor_runs'],
                        ['Sifat', 'sifat_runs'],
                        ['Lampiran', 'lampiran_runs'],
                        ['Hal', 'hal_runs'],
                    ] as [$lbl, $rKey]) {
                        $r = $kt->addRow(null, ['cantSplit' => true]);
                        $r->addCell(self::tw(2.4))->addText($lbl, ['name' => $fontName, 'size' => $bodySize], ['spaceAfter' => 15]);
                        $r->addCell(self::tw(0.4))->addText(':', ['name' => $fontName, 'size' => $bodySize], ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
                        $c = $r->addCell(self::tw(13.2));
                        self::addRunsParagraph($c, $doc, $block[$rKey] ?? [], $elStyles, $fontName, $bodySize, [], ['spaceAfter' => 15, 'lineHeight' => 1.2]);
                    }
                    break;

                case 'tujuan':
                    $section->addText('', [], ['spaceAfter' => 40]);
                    foreach ($block['lines'] ?? [] as $lnRuns) {
                        self::addRunsParagraph($section, $doc, $lnRuns, $elStyles, $fontName, $bodySize, [], ['spaceAfter' => 10, 'lineHeight' => 1.2]);
                    }
                    $section->addText('', [], ['spaceAfter' => 50]);
                    break;

                case 'subjudul':
                    self::addRunsParagraph(
                        $section,
                        $doc,
                        $block['runs'] ?? [],
                        $elStyles,
                        $fontName,
                        $bodySize,
                        ['bold' => true],
                        ['spaceBefore' => 100, 'spaceAfter' => 30, 'lineHeight' => 1.2, 'keepNext' => true]
                    );
                    break;

                case 'pasal':
                    self::addRunsParagraph(
                        $section,
                        $doc,
                        $block['nomor_runs'] ?? [],
                        $elStyles,
                        $fontName,
                        $bodySize,
                        ['bold' => true],
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 110, 'spaceAfter' => 10, 'keepNext' => true]
                    );
                    self::addRunsParagraph(
                        $section,
                        $doc,
                        $block['judul_runs'] ?? [],
                        $elStyles,
                        $fontName,
                        $bodySize,
                        ['bold' => true],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 50, 'keepNext' => true]
                    );
                    break;

                case 'paragraf':
                    $alignMap = [
                        'left' => Jc::START,
                        'center' => Jc::CENTER,
                        'right' => Jc::END,
                        'justify' => Jc::BOTH,
                    ];
                    $pStyle = [
                        'alignment' => $alignMap[(string) ($block['align'] ?? 'justify')] ?? Jc::BOTH,
                        'spaceBefore' => array_key_exists('space_before_pt', $block) && is_numeric($block['space_before_pt']) ? (int) round(max(0.0, (float) $block['space_before_pt']) * 20) : 0,
                        'spaceAfter' => array_key_exists('space_after_pt', $block) && is_numeric($block['space_after_pt']) ? (int) round(max(0.0, (float) $block['space_after_pt']) * 20) : 45,
                        'lineHeight' => isset($block['lineHeight']) && is_numeric($block['lineHeight'])
                            ? DocStyleHelper::sanitizeLineHeight((float) $block['lineHeight'], $lineHeight)
                            : $lineHeight,
                    ];
                    $indentCm = (float) ($block['indent_cm'] ?? 0);
                    if ($indentCm > 0) {
                        $pStyle['indentation'] = ['left' => (int) round(self::tw($indentCm))];
                    }
                    $baseFont = [];
                    if (!empty($block['bold'])) {
                        $baseFont['bold'] = true;
                    }
                    if (!empty($block['italic'])) {
                        $baseFont['italic'] = true;
                    }
                    self::addRunsParagraph($section, $doc, $block['runs'] ?? [], $elStyles, $fontName, $bodySize, $baseFont, $pStyle);
                    break;

                case 'kv_table':
                    $lblCm = max(2.5, min(7.5, (float) ($block['label_cm'] ?? 4.6)));
                    $indentCm = max(0.0, (float) ($block['indent_cm'] ?? 0));
                    $valCm = max(6.0, self::CONTENT_WIDTH_CM - $lblCm - 0.5 - $indentCm);
                    $bordered = empty($block['borderless']);
                    $tbl = $section->addTable($bordered ? self::borderedTableStyle() : self::borderlessTableStyle());
                    foreach ($block['rows'] ?? [] as $row) {
                        $r = $tbl->addRow(null, ['cantSplit' => true]);
                        if ($indentCm > 0) {
                            $r->addCell(self::tw($indentCm))->addText('', ['size' => 1], ['spaceAfter' => 0]);
                        }
                        $lc = $r->addCell(self::tw($lblCm), ['valign' => 'top']);
                        self::addRunsParagraph($lc, $doc, $row['label_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.3, [], ['spaceAfter' => 15, 'lineHeight' => 1.2]);
                        $cc = $r->addCell(self::tw(0.5), ['valign' => 'top']);
                        $cc->addText(':', ['name' => $fontName, 'size' => self::pt($bodySize - 0.3)], ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
                        $vc = $r->addCell(self::tw($valCm), ['valign' => 'top']);
                        self::addRunsParagraph($vc, $doc, $row['value_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.3, [], ['spaceAfter' => 15, 'lineHeight' => 1.2]);
                    }
                    break;

                case 'info_box_table':
                    $lblCm = max(3.0, min(8.0, (float) ($block['label_cm'] ?? 5.0)));
                    $valCm = max(6.0, self::CONTENT_WIDTH_CM - $lblCm);
                    $tbl = $section->addTable(self::borderedTableStyle(45, 70));
                    foreach ($block['rows'] ?? [] as $row) {
                        $r = $tbl->addRow(null, ['cantSplit' => true]);
                        $lc = $r->addCell(self::tw($lblCm), ['valign' => 'top']);
                        self::addRunsParagraph($lc, $doc, $row['label_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.5, ['bold' => true], ['spaceAfter' => 10, 'lineHeight' => 1.2]);
                        $vc = $r->addCell(self::tw($valCm), ['valign' => 'top']);
                        self::addRunsParagraph($vc, $doc, $row['value_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.5, [], ['spaceAfter' => 10, 'lineHeight' => 1.2]);
                    }
                    break;

                case 'daftar':
                    $indentCm = max(0.0, (float) ($block['indent_cm'] ?? 0));
                    $tbl = $section->addTable(self::borderlessTableStyle(18, 25));
                    foreach ($block['items'] ?? [] as $it) {
                        $lbl = (string) ($it['label'] ?? '');
                        $r = $tbl->addRow(null, ['cantSplit' => true]);
                        if ($indentCm > 0) {
                            $r->addCell(self::tw($indentCm))->addText('', ['size' => 1], ['spaceAfter' => 0]);
                        }
                        if ($lbl !== '') {
                            $r->addCell(self::tw(0.7), ['valign' => 'top'])->addText(
                                $lbl,
                                ['name' => $fontName, 'size' => self::pt($bodySize - 0.2)],
                                ['spaceAfter' => 18, 'lineHeight' => 1.2]
                            );
                            $tc = $r->addCell(self::tw(max(6.0, self::CONTENT_WIDTH_CM - $indentCm - 0.7)), ['valign' => 'top']);
                        } else {
                            $tc = $r->addCell(self::tw(max(6.0, self::CONTENT_WIDTH_CM - $indentCm)), ['valign' => 'top']);
                        }
                        self::addRunsParagraph($tc, $doc, $it['runs'] ?? [], $elStyles, $fontName, $bodySize - 0.2, [], ['alignment' => Jc::BOTH, 'spaceAfter' => 18, 'lineHeight' => 1.2]);
                    }
                    break;

                case 'ketentuan_tab':
                    $tbl = $section->addTable(self::borderlessTableStyle(22, 30));
                    foreach ($block['rows'] ?? [] as $row) {
                        $r = $tbl->addRow(null, ['cantSplit' => true]);
                        $r->addCell(self::tw(0.8), ['valign' => 'top'])->addText((string) ($row['num'] ?? ''), ['name' => $fontName, 'size' => self::pt($bodySize - 0.2)], ['spaceAfter' => 15]);
                        $r->addCell(self::tw(4.3), ['valign' => 'top'])->addText((string) ($row['label'] ?? ''), ['name' => $fontName, 'size' => self::pt($bodySize - 0.2)], ['spaceAfter' => 15]);
                        $r->addCell(self::tw(0.4), ['valign' => 'top'])->addText(':', ['name' => $fontName, 'size' => self::pt($bodySize - 0.2)], ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
                        $vc = $r->addCell(self::tw(10.5), ['valign' => 'top']);
                        self::addRunsParagraph($vc, $doc, $row['value_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.2, [], ['alignment' => Jc::BOTH, 'spaceAfter' => 15, 'lineHeight' => 1.2]);
                    }
                    break;

                case 'data_table':
                    self::renderDataTable($section, $doc, $block, $elStyles, $fontName, max(7.5, $bodySize - 1.0));
                    break;

                case 'ssuk_clauses':
                    self::renderSsukClauses($section, $doc, $block, $elStyles, $fontName, max(7.5, $bodySize - 1.1));
                    break;

                case 'sskk_table':
                    self::renderSskkTable($section, $doc, $block, $elStyles, $fontName, max(7.5, $bodySize - 1.0));
                    break;

                case 'kuitansi_header':
                    self::renderKuitansiHeader($section, $doc, $block, $elStyles, $fontName, $bodySize);
                    break;

                case 'foto_grid':
                    self::renderFotoGrid($section, $block, $fontName, $bodySize);
                    break;

                case 'tanda_tangan':
                    self::renderTandaTangan($section, $doc, $block, $elStyles, $fontName, $bodySize - 0.2);
                    break;

                case 'tembusan':
                    $tmbSize = $hasExplicitStyle ? $bodySize : ($bodySize - 0.5);
                    $tmbLh = $hasExplicitStyle ? $lineHeight : 1.15;
                    $section->addText('Tembusan Yth.:', ['name' => $fontName, 'size' => $tmbSize, 'bold' => true], ['spaceBefore' => 160, 'spaceAfter' => 20, 'lineHeight' => $tmbLh]);
                    foreach (array_values($block['items'] ?? []) as $ii => $itRuns) {
                        $tr = $section->addTextRun(['spaceAfter' => 10, 'lineHeight' => $tmbLh]);
                        $tr->addText(($ii + 1) . '. ', ['name' => $fontName, 'size' => $tmbSize]);
                        if (is_array($itRuns)) {
                            self::appendInlineRuns($tr, $doc, $itRuns, $elStyles, $fontName, $tmbSize, []);
                        } else {
                            $tr->addText((string) $itRuns, ['name' => $fontName, 'size' => $tmbSize]);
                        }
                    }
                    break;
            }
        }

        // Prevent Word from inheriting a prior section's catchword footer onto the final section.
        if ($hasExplicitStyle && $prevHadCatchword && $firstSectionUsed) {
            $section->addFooter()->addText('', ['name' => $fontName, 'size' => 1], ['spaceAfter' => 0]);
        }
    }

    /**
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $block
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function renderDataTable(
        Section $section,
        array $doc,
        array $block,
        array $elStyles,
        string $fontName,
        float $tblSize
    ): void {
        $tblSize = self::pt($tblSize);
        $cols = is_array($block['columns'] ?? null) ? $block['columns'] : [];
        if ($cols === []) {
            return;
        }
        $rawWidths = array_map(static fn (array $c): float => max(0.5, (float) ($c['width_cm'] ?? 2.0)), $cols);
        $sumW = array_sum($rawWidths);
        $scale = $sumW > 0 ? (self::CONTENT_WIDTH_CM / $sumW) : 1.0;
        $widths = array_map(static fn (float $w): float => round($w * $scale, 2), $rawWidths);

        $alignMap = [
            'left' => Jc::START,
            'center' => Jc::CENTER,
            'right' => Jc::END,
            'justify' => Jc::BOTH,
        ];

        $tbl = $section->addTable(self::borderedTableStyle(40, 55));

        // Repeating table header row (zero background fill)
        $hr = $tbl->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($cols as $ci => $col) {
            $hc = $hr->addCell(self::tw($widths[$ci]), ['valign' => 'center']);
            $hc->addText(
                (string) ($col['header'] ?? ''),
                ['name' => $fontName, 'size' => $tblSize, 'bold' => true],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.1]
            );
        }

        // Data body rows
        foreach ($block['rows'] ?? [] as $row) {
            $rType = (string) ($row['row_type'] ?? 'item');
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
            $isBoldRow = in_array($rType, ['category_header', 'subtotal'], true);
            $dr = $tbl->addRow(null, ['cantSplit' => true]);
            foreach ($cols as $ci => $col) {
                $cell = $cells[$ci] ?? ['text' => '', 'runs' => []];
                $jc = $alignMap[(string) ($col['align'] ?? 'left')] ?? Jc::START;
                $c = $dr->addCell(self::tw($widths[$ci]), ['valign' => 'top']);
                if (!empty($cell['runs'])) {
                    self::addRunsParagraph(
                        $c,
                        $doc,
                        $cell['runs'],
                        $elStyles,
                        $fontName,
                        $tblSize,
                        $isBoldRow ? ['bold' => true] : [],
                        ['alignment' => $jc, 'spaceAfter' => 0, 'lineHeight' => 1.15]
                    );
                } else {
                    $c->addText(
                        (string) ($cell['text'] ?? ''),
                        ['name' => $fontName, 'size' => $tblSize, 'bold' => $isBoldRow],
                        ['alignment' => $jc, 'spaceAfter' => 0, 'lineHeight' => 1.15]
                    );
                }
            }
        }

        // Summary rows honoring explicit colspan, value_colspan, trailing_empty
        foreach ($block['summary_rows'] ?? [] as $sr) {
            $colspan = max(1, (int) ($sr['colspan'] ?? 1));
            $valColspan = max(1, (int) ($sr['value_colspan'] ?? 1));
            $trailEmpty = max(0, (int) ($sr['trailing_empty'] ?? 0));
            $boldFont = !empty($sr['bold']) ? ['bold' => true] : [];

            $lblWidth = array_sum(array_slice($widths, 0, $colspan));
            $valWidth = array_sum(array_slice($widths, $colspan, $valColspan));
            $trailWidth = $trailEmpty > 0 ? array_sum(array_slice($widths, $colspan + $valColspan, $trailEmpty)) : 0.0;

            $row = $tbl->addRow(null, ['cantSplit' => true]);
            $lblStyle = ['valign' => 'center'];
            if ($colspan > 1) {
                $lblStyle['gridSpan'] = $colspan;
            }
            $lc = $row->addCell(self::tw(max(0.5, $lblWidth)), $lblStyle);
            self::addRunsParagraph($lc, $doc, $sr['label_runs'] ?? [], $elStyles, $fontName, $tblSize, $boldFont, ['alignment' => Jc::END, 'spaceAfter' => 0, 'lineHeight' => 1.15]);

            $valStyle = ['valign' => 'center'];
            if ($valColspan > 1) {
                $valStyle['gridSpan'] = $valColspan;
            }
            $vc = $row->addCell(self::tw(max(0.5, $valWidth)), $valStyle);
            self::addRunsParagraph($vc, $doc, $sr['value_runs'] ?? [], $elStyles, $fontName, $tblSize, $boldFont, ['alignment' => Jc::END, 'spaceAfter' => 0, 'lineHeight' => 1.15]);

            if ($trailEmpty > 0) {
                $trStyle = ['valign' => 'center'];
                if ($trailEmpty > 1) {
                    $trStyle['gridSpan'] = $trailEmpty;
                }
                $row->addCell(self::tw(max(0.5, $trailWidth)), $trStyle)->addText('', ['size' => 1], ['spaceAfter' => 0]);
            }
        }
    }

    /**
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $block
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function renderSsukClauses(
        Section $section,
        array $doc,
        array $block,
        array $elStyles,
        string $fontName,
        float $sz
    ): void {
        $sz = self::pt($sz);
        if (!empty($block['include_spk_terms'])) {
            self::addRunsParagraph($section, $doc, $block['spk_title_runs'] ?? [], $elStyles, $fontName, $sz + 2.0, ['bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
            if (!empty($block['spk_subtitle_runs'])) {
                self::addRunsParagraph($section, $doc, $block['spk_subtitle_runs'], $elStyles, $fontName, $sz + 1.5, ['bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 80]);
            }

            $spkTbl = $section->addTable(self::borderlessTableStyle(20, 25));
            foreach ($block['spk_terms'] ?? [] as $term) {
                $r = $spkTbl->addRow();
                $r->addCell(self::tw(0.9), ['valign' => 'top'])->addText((string) ($term['n'] ?? ''), ['name' => $fontName, 'size' => $sz, 'bold' => true], ['spaceAfter' => 15]);
                $bodyCell = $r->addCell(self::tw(15.1), ['valign' => 'top']);
                self::addRunsParagraph($bodyCell, $doc, $term['judul_runs'] ?? [], $elStyles, $fontName, $sz, ['bold' => true], ['spaceAfter' => 15]);
                foreach ($term['isi'] ?? [] as $isi) {
                    $ind = ((int) ($isi['d'] ?? 0)) * 240;
                    $pSt = ['alignment' => Jc::BOTH, 'spaceAfter' => 12, 'lineHeight' => 1.2];
                    if ($ind > 0) {
                        $pSt['indentation'] = ['left' => $ind];
                    }
                    $prefix = ($isi['n'] ?? '') !== '' ? ((string) $isi['n'] . ' ') : '';
                    self::addRunsParagraph($bodyCell, $doc, $isi['runs'] ?? [], $elStyles, $fontName, $sz, !empty($isi['b']) ? ['bold' => true] : [], $pSt, $prefix);
                }
            }

            $section->addPageBreak();
        }

        self::addRunsParagraph($section, $doc, $block['ssuk_title_runs'] ?? [], $elStyles, $fontName, $sz + 2.0, ['bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
        if (!empty($block['ssuk_subtitle_runs'])) {
            self::addRunsParagraph($section, $doc, $block['ssuk_subtitle_runs'], $elStyles, $fontName, $sz + 0.5, ['bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 80]);
        }

        $tbl = $section->addTable(self::borderlessTableStyle(22, 25));
        foreach ($block['ssuk_items'] ?? [] as $item) {
            if (!empty($item['is_bab'])) {
                $r = $tbl->addRow(null, ['cantSplit' => true]);
                $c = $r->addCell(self::tw(self::CONTENT_WIDTH_CM), ['gridSpan' => 2]);
                self::addRunsParagraph($c, $doc, $item['bab_runs'] ?? [], $elStyles, $fontName, $sz + 0.5, ['bold' => true], ['spaceBefore' => 60, 'spaceAfter' => 20], ((string) ($item['n'] ?? '')) . ' ');
                continue;
            }
            $r = $tbl->addRow();
            $lc = $r->addCell(self::tw(4.4), ['valign' => 'top']);
            self::addRunsParagraph($lc, $doc, $item['judul_runs'] ?? [], $elStyles, $fontName, $sz, ['bold' => true], ['spaceAfter' => 15, 'lineHeight' => 1.15], ((string) ($item['n'] ?? '')) . ' ');
            $rc = $r->addCell(self::tw(11.6), ['valign' => 'top']);
            foreach ($item['isi'] ?? [] as $isi) {
                $ind = ((int) ($isi['d'] ?? 0)) * 220;
                $pSt = ['alignment' => Jc::BOTH, 'spaceAfter' => 12, 'lineHeight' => 1.2];
                if ($ind > 0) {
                    $pSt['indentation'] = ['left' => $ind];
                }
                $prefix = ($isi['n'] ?? '') !== '' ? ((string) $isi['n'] . ' ') : '';
                self::addRunsParagraph($rc, $doc, $isi['runs'] ?? [], $elStyles, $fontName, $sz, !empty($isi['b']) ? ['bold' => true] : [], $pSt, $prefix);
            }
        }
    }

    /**
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $block
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function renderSskkTable(
        Section $section,
        array $doc,
        array $block,
        array $elStyles,
        string $fontName,
        float $sz
    ): void {
        $sz = self::pt($sz);
        $tbl = $section->addTable(self::borderedTableStyle(40, 55));
        $hr = $tbl->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ([['Klausul dalam SSUK', 4.6], ['No. SSUK', 1.8], ['Pengaturan dalam SSKK', 9.6]] as [$hdr, $w]) {
            $hr->addCell(self::tw($w), ['valign' => 'center'])->addText(
                $hdr,
                ['name' => $fontName, 'size' => $sz, 'bold' => true],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
            );
        }

        foreach ($block['rows'] ?? [] as $row) {
            $r = $tbl->addRow();
            $kc = $r->addCell(self::tw(4.6), ['valign' => 'top']);
            self::addRunsParagraph($kc, $doc, $row['klausul_runs'] ?? [], $elStyles, $fontName, $sz, ['bold' => true], ['spaceAfter' => 0, 'lineHeight' => 1.15]);
            $r->addCell(self::tw(1.8), ['valign' => 'top'])->addText((string) ($row['no_ssuk'] ?? ''), ['name' => $fontName, 'size' => $sz], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $ic = $r->addCell(self::tw(9.6), ['valign' => 'top']);
            foreach ($row['isi'] ?? [] as $isi) {
                self::addRunsParagraph($ic, $doc, $isi['runs'] ?? [], $elStyles, $fontName, $sz, !empty($isi['b']) ? ['bold' => true] : [], ['alignment' => Jc::BOTH, 'spaceAfter' => 15, 'lineHeight' => 1.2]);
            }
        }
    }

    /**
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $block
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function renderKuitansiHeader(
        Section $section,
        array $doc,
        array $block,
        array $elStyles,
        string $fontName,
        float $bodySize
    ): void {
        $box = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 12,
            'borderColor' => '000000',
            'cellMarginTop' => 110,
            'cellMarginBottom' => 110,
            'cellMarginLeft' => 140,
            'cellMarginRight' => 140,
        ]);
        $br = $box->addRow();
        $bc = $br->addCell(self::tw(self::CONTENT_WIDTH_CM));

        $top = $bc->addTable(self::borderlessTableStyle(10, 15));
        $tr1 = $top->addRow();
        $tr1->addCell(self::tw(9.0));
        $tc1 = $tr1->addCell(self::tw(6.2));
        $metaTbl = $tc1->addTable(self::borderlessTableStyle(10, 10));
        foreach ([
            [(string) ($block['ta_label'] ?? 'Tahun Anggaran'), 'ta_value_runs'],
            [(string) ($block['mak_label'] ?? 'Mata Anggaran'), 'mak_value_runs'],
        ] as [$lbl, $rk]) {
            $mr = $metaTbl->addRow();
            $mr->addCell(self::tw(2.8))->addText($lbl, ['name' => $fontName, 'size' => self::pt($bodySize - 0.8)], ['spaceAfter' => 0]);
            $mr->addCell(self::tw(0.3))->addText(':', ['name' => $fontName, 'size' => self::pt($bodySize - 0.8)], ['spaceAfter' => 0]);
            $mc = $mr->addCell(self::tw(3.1));
            self::addRunsParagraph($mc, $doc, $block[$rk] ?? [], $elStyles, $fontName, $bodySize - 0.8, ['bold' => true], ['spaceAfter' => 0]);
        }

        self::addRunsParagraph($bc, $doc, $block['title_runs'] ?? [], $elStyles, $fontName, $bodySize + 3.0, ['bold' => true, 'underline' => 'single'], ['alignment' => Jc::CENTER, 'spaceBefore' => 80, 'spaceAfter' => 15]);
        self::addRunsParagraph($bc, $doc, $block['nomor_runs'] ?? [], $elStyles, $fontName, $bodySize, [], ['alignment' => Jc::CENTER, 'spaceAfter' => 100]);

        $kv = $bc->addTable(self::borderlessTableStyle(25, 25));
        $kr1 = $kv->addRow();
        $kr1->addCell(self::tw(4.2))->addText('Sudah terima dari', ['name' => $fontName, 'size' => $bodySize], ['spaceAfter' => 20]);
        $kr1->addCell(self::tw(0.4))->addText(':', ['name' => $fontName, 'size' => $bodySize], ['spaceAfter' => 20]);
        self::addRunsParagraph($kr1->addCell(self::tw(10.6)), $doc, $block['sudah_terima_runs'] ?? [], $elStyles, $fontName, $bodySize, [], ['spaceAfter' => 20]);

        $kr2 = $kv->addRow();
        $kr2->addCell(self::tw(4.2))->addText('Uang sejumlah', ['name' => $fontName, 'size' => $bodySize], ['spaceAfter' => 20]);
        $kr2->addCell(self::tw(0.4))->addText(':', ['name' => $fontName, 'size' => $bodySize], ['spaceAfter' => 20]);
        $terbCell = $kr2->addCell(self::tw(10.6), ['borderSize' => 6, 'borderColor' => '000000']);
        self::addRunsParagraph($terbCell, $doc, $block['uang_sejumlah_runs'] ?? [], $elStyles, $fontName, $bodySize, ['bold' => true, 'italic' => true], ['spaceAfter' => 0]);

        $kr3 = $kv->addRow();
        $kr3->addCell(self::tw(4.2))->addText('Untuk pembayaran', ['name' => $fontName, 'size' => $bodySize], ['spaceBefore' => 40, 'spaceAfter' => 20]);
        $kr3->addCell(self::tw(0.4))->addText(':', ['name' => $fontName, 'size' => $bodySize], ['spaceBefore' => 40, 'spaceAfter' => 20]);
        self::addRunsParagraph($kr3->addCell(self::tw(10.6)), $doc, $block['untuk_pembayaran_runs'] ?? [], $elStyles, $fontName, $bodySize, [], ['alignment' => Jc::BOTH, 'spaceBefore' => 40, 'spaceAfter' => 20]);

        $bc->addText('', [], ['spaceAfter' => 60]);
        $foot = $bc->addTable(self::borderlessTableStyle(20, 20));
        $fr = $foot->addRow();
        $leftF = $fr->addCell(self::tw(8.0), ['valign' => 'top']);
        $amtBox = $leftF->addTable([
            'borderTopSize' => 12,
            'borderBottomSize' => 12,
            'borderLeftSize' => 0,
            'borderRightSize' => 0,
            'borderColor' => '000000',
            'cellMargin' => 60,
        ]);
        $ar = $amtBox->addRow();
        self::addRunsParagraph($ar->addCell(self::tw(7.4)), $doc, $block['jumlah_box_runs'] ?? [], $elStyles, $fontName, $bodySize + 1.0, ['bold' => true], ['spaceAfter' => 0], 'JUMLAH : ');
        self::addRunsParagraph($leftF, $doc, $block['catatan_pajak_runs'] ?? [], $elStyles, $fontName, max(7.5, $bodySize - 1.2), ['italic' => true], ['spaceBefore' => 40, 'spaceAfter' => 0]);

        $rightF = $fr->addCell(self::tw(7.2), ['valign' => 'top']);
        foreach ($block['penerimaan_lines'] ?? [] as $lnRuns) {
            self::addRunsParagraph($rightF, $doc, $lnRuns, $elStyles, $fontName, $bodySize - 0.2, [], ['spaceAfter' => 5, 'lineHeight' => 1.15]);
        }
        if (($block['penerimaan_meterai'] ?? '') !== '') {
            $rightF->addText((string) $block['penerimaan_meterai'], ['name' => $fontName, 'size' => 7.5, 'color' => '475569'], ['spaceBefore' => 80, 'spaceAfter' => 140]);
        } else {
            $rightF->addTextBreak(2);
        }
        self::addRunsParagraph($rightF, $doc, $block['penerimaan_nama_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.2, ['bold' => true, 'underline' => 'single'], ['spaceAfter' => 10]);
        self::addRunsParagraph($rightF, $doc, $block['penerimaan_nip_runs'] ?? [], $elStyles, $fontName, $bodySize - 0.2, [], ['spaceAfter' => 0]);
    }

    /**
     * @param array<string, mixed> $block
     */
    private static function renderFotoGrid(
        Section $section,
        array $block,
        string $fontName,
        float $bodySize
    ): void {
        $groups = is_array($block['groups'] ?? null) ? $block['groups'] : [];
        $labels = [
            'sebelum' => 'Foto Sebelum Pelaksanaan (0%)',
            'pelaksanaan' => 'Foto Masa Pelaksanaan (50%)',
            'sesudah' => 'Foto Sesudah Pelaksanaan (100%)',
        ];
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        $baseDir = $root . '/uploads/pengadaan_dokumentasi';
        $realBase = is_dir($baseDir) ? realpath($baseDir) : false;

        $any = false;
        $isFirstPhotoPage = true;
        foreach (['sebelum', 'pelaksanaan', 'sesudah'] as $katKey) {
            $photos = is_array($groups[$katKey] ?? null) ? $groups[$katKey] : [];
            if ($photos === []) {
                continue;
            }
            $any = true;
            $chunks = array_chunk($photos, 6);
            foreach ($chunks as $chunkIdx => $chunk) {
                if (!$isFirstPhotoPage) {
                    $section->addPageBreak();
                }
                $isFirstPhotoPage = false;
                $section->addText(
                    ($labels[$katKey] ?? ucfirst($katKey)) . (count($chunks) > 1 ? ' (Hal. ' . ($chunkIdx + 1) . ')' : ''),
                    ['name' => $fontName, 'size' => $bodySize + 0.5, 'bold' => true, 'underline' => 'single'],
                    ['alignment' => Jc::CENTER, 'spaceAfter' => 80]
                );

                $tbl = $section->addTable(self::borderlessTableStyle(60, 60));
                foreach (array_chunk($chunk, 2) as $pair) {
                    $r = $tbl->addRow(null, ['cantSplit' => true]);
                    for ($ci = 0; $ci < 2; $ci++) {
                        $f = $pair[$ci] ?? null;
                        $cellStyle = is_array($f)
                            ? ['borderSize' => 4, 'borderColor' => '94A3B8', 'valign' => 'top']
                            : ['valign' => 'top'];
                        $cell = $r->addCell(self::tw(8.0), $cellStyle);
                        if (!is_array($f)) {
                            continue;
                        }
                        $safeBase = basename(str_replace('\\', '/', (string) ($f['file_path'] ?? '')));
                        $abs = ($realBase !== false && $safeBase !== '' && $safeBase !== '.' && $safeBase !== '..')
                            ? realpath($baseDir . '/' . $safeBase)
                            : false;

                        if (
                            $abs !== false
                            && is_file($abs)
                            && str_starts_with($abs, rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                        ) {
                            $padded = self::preparePaddedJpeg($abs);
                            if ($padded !== null) {
                                WordExportService::registerTempFile($padded);
                                $cell->addImage($padded, [
                                    'width' => 205,
                                    'height' => 154,
                                    'alignment' => Jc::CENTER,
                                ]);
                            }
                        }
                        $cap = trim((string) ($f['keterangan'] ?? ''));
                        $cell->addText(
                            $cap !== '' ? $cap : ($labels[$katKey] ?? 'Dokumentasi'),
                            ['name' => $fontName, 'size' => max(7.5, $bodySize - 1.5)],
                            ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 0]
                        );
                    }
                }
            }
        }

        if (!$any) {
            $section->addText(
                'Belum ada foto dokumentasi pekerjaan yang diunggah.',
                ['name' => $fontName, 'size' => $bodySize - 0.5, 'italic' => true, 'color' => '475569'],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 100, 'spaceAfter' => 60]
            );
        }
    }

    /**
     * Prepare a 4:3 (800x600) white-padded JPEG so LPP photos are never cropped or distorted.
     */
    private static function preparePaddedJpeg(string $absPath): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return null;
        }
        $bytes = @file_get_contents($absPath);
        if (!is_string($bytes) || $bytes === '') {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            return null;
        }

        $targetW = 800;
        $targetH = 600;
        $canvas = imagecreatetruecolor($targetW, $targetH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        $scale = min($targetW / $srcW, $targetH / $srcH);
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));
        $dstX = (int) floor(($targetW - $dstW) / 2);
        $dstY = (int) floor(($targetH - $dstH) / 2);

        imagecopyresampled($canvas, $src, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

        $tmpPath = sys_get_temp_dir() . '/esar_lpp_' . bin2hex(random_bytes(8)) . '.jpg';
        $ok = imagejpeg($canvas, $tmpPath, 85);
        if (!$ok || !is_file($tmpPath)) {
            @unlink($tmpPath);
            return null;
        }

        return $tmpPath;
    }

    /**
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $block
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function renderTandaTangan(
        Section $section,
        array $doc,
        array $block,
        array $elStyles,
        string $fontName,
        float $sz
    ): void {
        $sz = self::pt($sz);
        $cols = is_array($block['columns'] ?? null) ? $block['columns'] : [];
        if ($cols === []) {
            return;
        }
        $section->addText('', [], ['spaceAfter' => 80]);
        $tbl = $section->addTable(self::borderlessTableStyle(15, 40));
        $row = $tbl->addRow(null, ['cantSplit' => true]);

        if (count($cols) === 1) {
            $row->addCell(self::tw(8.3));
            $cell = $row->addCell(self::tw(7.7), ['valign' => 'top']);
            self::fillSignatureCell($cell, $doc, $cols[0], $elStyles, $fontName, $sz);
            return;
        }

        $w = round(self::CONTENT_WIDTH_CM / count($cols), 2);
        foreach ($cols as $col) {
            $cell = $row->addCell(self::tw($w), ['valign' => 'top']);
            self::fillSignatureCell($cell, $doc, $col, $elStyles, $fontName, $sz);
        }
    }

    /**
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $col
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function fillSignatureCell(
        AbstractContainer $cell,
        array $doc,
        array $col,
        array $elStyles,
        string $fontName,
        float $sz
    ): void {
        $sz = self::pt($sz);
        foreach ($col['lines'] ?? [] as $lnRuns) {
            if ($lnRuns === []) {
                $cell->addText(' ', ['name' => $fontName, 'size' => $sz], ['spaceAfter' => 0]);
                continue;
            }
            self::addRunsParagraph($cell, $doc, $lnRuns, $elStyles, $fontName, $sz, [], ['alignment' => Jc::START, 'spaceAfter' => 5, 'lineHeight' => 1.15]);
        }
        if (($col['meterai'] ?? '') !== '') {
            $cell->addText((string) $col['meterai'], ['name' => $fontName, 'size' => 7.5, 'color' => '475569'], ['spaceBefore' => 100, 'spaceAfter' => 160]);
        } else {
            $cell->addTextBreak(3);
        }
        self::addRunsParagraph($cell, $doc, $col['nama_runs'] ?? [], $elStyles, $fontName, $sz, ['bold' => true, 'underline' => 'single'], ['alignment' => Jc::START, 'spaceAfter' => 10]);
        self::addRunsParagraph($cell, $doc, $col['nip_runs'] ?? [], $elStyles, $fontName, $sz, [], ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * @param array<string, mixed> $doc
     * @param list<array{key: string, text: string, bold: bool}> $runs
     * @param array<string, array<string, mixed>> $elStyles
     * @param array<string, mixed> $baseFont
     * @param array<string, mixed> $paraStyle
     */
    private static function addRunsParagraph(
        AbstractContainer $container,
        array $doc,
        array $runs,
        array $elStyles,
        string $fontName,
        float $fontSize,
        array $baseFont,
        array $paraStyle,
        string $prefix = ''
    ): void {
        $fontSize = self::pt($fontSize);
        $resolvedParaStyle = self::resolveParagraphStyle($elStyles, $runs, $paraStyle);
        if ($runs === []) {
            if ($prefix !== '') {
                $container->addText($prefix, array_merge(['name' => $fontName, 'size' => $fontSize], $baseFont), $resolvedParaStyle);
            } else {
                $container->addText('', ['name' => $fontName, 'size' => $fontSize], $resolvedParaStyle);
            }
            return;
        }

        // Handle multiline text cleanly: emit a TextRun per line while preserving bold/overrides
        $isMulti = count($runs) > 1;
        $hasNewline = false;
        foreach ($runs as $r) {
            $val = PengadaanCanvasBuilder::effectiveRunText($doc, (string) $r['key'], (string) $r['text'], $isMulti);
            if (str_contains($val, "\n")) {
                $hasNewline = true;
                break;
            }
        }

        if (!$hasNewline) {
            $tr = $container->addTextRun($resolvedParaStyle);
            if ($prefix !== '') {
                $tr->addText($prefix, array_merge(['name' => $fontName, 'size' => $fontSize], $baseFont));
            }
            self::appendInlineRuns($tr, $doc, $runs, $elStyles, $fontName, $fontSize, $baseFont);
            return;
        }

        $tr = $container->addTextRun($resolvedParaStyle);
        if ($prefix !== '') {
            $tr->addText($prefix, array_merge(['name' => $fontName, 'size' => $fontSize], $baseFont));
        }
        foreach ($runs as $r) {
            $key = (string) $r['key'];
            $val = PengadaanCanvasBuilder::effectiveRunText($doc, $key, (string) $r['text'], $isMulti);
            $font = self::resolveRunFont($elStyles, $key, $fontName, $fontSize, $baseFont, !empty($r['bold']));
            $lines = preg_split('/\r?\n/', $val) ?: [''];
            foreach ($lines as $li => $ln) {
                if ($li > 0) {
                    $tr->addTextBreak();
                }
                if ($ln !== '') {
                    $tr->addText($ln, $font);
                }
            }
        }
    }

    /**
     * @param \PhpOffice\PhpWord\Element\TextRun $tr
     * @param array<string, mixed> $doc
     * @param list<array{key: string, text: string, bold: bool}> $runs
     * @param array<string, array<string, mixed>> $elStyles
     * @param array<string, mixed> $baseFont
     */
    private static function appendInlineRuns(
        $tr,
        array $doc,
        array $runs,
        array $elStyles,
        string $fontName,
        float $fontSize,
        array $baseFont
    ): void {
        $fontSize = self::pt($fontSize);
        $isMulti = count($runs) > 1;
        foreach ($runs as $r) {
            $key = (string) $r['key'];
            $val = PengadaanCanvasBuilder::effectiveRunText($doc, $key, (string) $r['text'], $isMulti);
            if ($val === '') {
                continue;
            }
            $font = self::resolveRunFont($elStyles, $key, $fontName, $fontSize, $baseFont, !empty($r['bold']));
            $tr->addText($val, $font);
        }
    }

    /**
     * Apply per-element align and lineHeight overrides from elStyles to a paragraph style array.
     *
     * @param array<string, array<string, mixed>> $elStyles
     * @param list<array{key: string, text: string, bold: bool}> $runs
     * @param array<string, mixed> $baseParaStyle
     * @return array<string, mixed>
     */
    private static function resolveParagraphStyle(array $elStyles, array $runs, array $baseParaStyle): array
    {
        if ($elStyles === [] || $runs === []) {
            return $baseParaStyle;
        }

        $alignMap = [
            'left' => Jc::START,
            'center' => Jc::CENTER,
            'right' => Jc::END,
            'justify' => Jc::BOTH,
        ];

        $candidateKeys = [];
        foreach ($runs as $r) {
            $k = (string) ($r['key'] ?? '');
            if ($k === '') {
                continue;
            }
            $candidateKeys[] = $k;
            $baseKey = preg_replace('/\.r\d+$/', '', $k);
            if (is_string($baseKey) && $baseKey !== '' && $baseKey !== $k) {
                $candidateKeys[] = $baseKey;
            }
        }

        $out = $baseParaStyle;
        $hasAlign = false;
        $hasLineHeight = false;
        foreach (array_unique($candidateKeys) as $ck) {
            if (!isset($elStyles[$ck]) || !is_array($elStyles[$ck])) {
                continue;
            }
            $clean = DocStyleHelper::sanitizeStyleProps($elStyles[$ck]);
            if (!$hasAlign && isset($clean['align']) && isset($alignMap[$clean['align']])) {
                $out['alignment'] = $alignMap[$clean['align']];
                $hasAlign = true;
            }
            if (!$hasLineHeight && isset($clean['lineHeight'])) {
                $out['lineHeight'] = (float) $clean['lineHeight'];
                $hasLineHeight = true;
            }
            if ($hasAlign && $hasLineHeight) {
                break;
            }
        }

        return $out;
    }

    /**
     * @param array<string, array<string, mixed>> $elStyles
     * @param array<string, mixed> $baseFont
     * @return array<string, mixed>
     */
    private static function resolveRunFont(
        array $elStyles,
        string $key,
        string $fontName,
        float $fontSize,
        array $baseFont,
        bool $isBoldRun
    ): array {
        $merged = $baseFont;
        if ($isBoldRun) {
            $merged['bold'] = true;
        }
        $style = WordExportService::buildFontStyle(
            array_merge($merged, $elStyles[$key] ?? []),
            $fontName,
            $fontSize
        );
        return $style;
    }

    private static function addPageSection(PhpWord $phpWord, string $orientation): Section
    {
        return $phpWord->addSection([
            'orientation' => $orientation,
            'pageSizeW' => (int) round(self::tw($orientation === 'landscape' ? 29.7 : 21.0)),
            'pageSizeH' => (int) round(self::tw($orientation === 'landscape' ? 21.0 : 29.7)),
            'marginTop' => self::tw(1.5),
            'marginBottom' => self::tw(1.5),
            'marginLeft' => self::tw(2.5),
            'marginRight' => self::tw(2.5),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function borderedTableStyle(int $padV = 35, int $padH = 55): array
    {
        return [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => $padV,
            'cellMarginBottom' => $padV,
            'cellMarginLeft' => $padH,
            'cellMarginRight' => $padH,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function borderlessTableStyle(int $padV = 15, int $padH = 25): array
    {
        return [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'borderTopStyle' => 'none',
            'borderBottomStyle' => 'none',
            'borderLeftStyle' => 'none',
            'borderRightStyle' => 'none',
            'borderInsideHStyle' => 'none',
            'borderInsideVStyle' => 'none',
            'cellMarginTop' => $padV,
            'cellMarginBottom' => $padV,
            'cellMarginLeft' => $padH,
            'cellMarginRight' => $padH,
        ];
    }
}
