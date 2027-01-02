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
    '/services/doc_template/TemplatePageStyle.php',
    '/services/canvas/PengadaanCanvasBuilder.php',
    '/services/WordExportService.php',
] as $rel) {
    if (is_file($sarsipRoot . $rel)) {
        require_once $sarsipRoot . $rel;
    }
}

/**
 * Shared PhpWord renderer for explicit page styles and v2 rich blocks (`rich_paragraph`, `rich_table`, `repeater_table`).
 * Contracts:
 *  - Integer twips on all widths/margins/spacing.
 *  - Half-point snapped font sizes.
 *  - ZERO table cell shading (`w:shd`).
 *  - ZERO double spacing (exact `spaceBefore`/`spaceAfter` verbatim).
 */
final class TemplateWordRenderer
{
    private static function twCm(float $cm): int
    {
        return (int) round(Converter::cmToTwip($cm));
    }

    private static function twMm(float $mm): int
    {
        return (int) round($mm * 56.6929133858);
    }

    private static function twPt(float $pt): int
    {
        return (int) round(max(0.0, $pt) * 20.0);
    }

    private static function snapPt(float $pt): float
    {
        return round(max(6.0, min(72.0, $pt)) * 2) / 2;
    }

    /**
     * @param array<string, mixed> $pageStyle
     * @param array<string, mixed> $extraOpts
     */
    public static function applyPageStyleSection(PhpWord $phpWord, array $pageStyle, array $extraOpts = []): Section
    {
        $dims = TemplatePageStyle::paperDimensionsMm($pageStyle);
        $m = is_array($pageStyle['margins_mm'] ?? null)
            ? $pageStyle['margins_mm']
            : ['top' => 15.0, 'right' => 25.0, 'bottom' => 15.0, 'left' => 25.0];
        $orientation = (($pageStyle['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';

        $mBottom = (float) ($m['bottom'] ?? 15.0);
        $opts = [
            'orientation' => $orientation,
            'pageSizeW' => self::twMm($dims['width']),
            'pageSizeH' => self::twMm($dims['height']),
            'marginTop' => self::twMm((float) ($m['top'] ?? 15.0)),
            'marginRight' => self::twMm((float) ($m['right'] ?? 25.0)),
            'marginBottom' => self::twMm($mBottom),
            'marginLeft' => self::twMm((float) ($m['left'] ?? 25.0)),
            'footerHeight' => self::twMm(max(6.0, min(10.0, $mBottom - 6.0))),
        ];
        foreach ($extraOpts as $k => $v) {
            $opts[$k] = $v;
        }
        return $phpWord->addSection($opts);
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $doc
     * @param array<string, array<string, mixed>> $elStyles
     * @param array<string, mixed> $pageStyle
     */
    public static function renderRichParagraph(
        AbstractContainer $container,
        array $block,
        array $doc,
        array $elStyles,
        array $pageStyle,
        string $defaultFont,
        float $defaultSizePt,
        float $defaultLineHeight
    ): void {
        $runs = is_array($block['runs'] ?? null) ? $block['runs'] : [];
        $alignMap = [
            'left' => Jc::START,
            'center' => Jc::CENTER,
            'right' => Jc::END,
            'justify' => Jc::BOTH,
        ];
        $align = $alignMap[(string) ($block['align'] ?? 'left')] ?? Jc::START;
        $sbTw = self::twPt((float) ($block['space_before_pt'] ?? 0.0));
        $saTw = self::twPt((float) ($block['space_after_pt'] ?? 0.0));

        $lh = isset($block['line_height']) && is_numeric($block['line_height'])
            ? DocStyleHelper::sanitizeLineHeight((float) $block['line_height'], $defaultLineHeight)
            : (isset($block['line_height_pt']) && (float) $block['line_height_pt'] > 0
                ? DocStyleHelper::sanitizeLineHeight(((float) $block['line_height_pt']) / max(7.0, $defaultSizePt), $defaultLineHeight)
                : $defaultLineHeight);

        $maxRunSizePt = self::snapPt($defaultSizePt);
        foreach ($runs as $rSizeCheck) {
            if (!is_array($rSizeCheck)) {
                continue;
            }
            $rs = (isset($rSizeCheck['size_pt']) && is_numeric($rSizeCheck['size_pt']))
                ? self::snapPt((float) $rSizeCheck['size_pt'])
                : self::snapPt($defaultSizePt);
            $rKeyCheck = (string) ($rSizeCheck['key'] ?? '');
            if ($rKeyCheck !== '' && isset($elStyles[$rKeyCheck]) && is_array($elStyles[$rKeyCheck])) {
                $rOvr = DocStyleHelper::sanitizeStyleProps($elStyles[$rKeyCheck]);
                if (isset($rOvr['fontSizePt'])) {
                    $rs = self::snapPt((float) $rOvr['fontSizePt']);
                }
            }
            if ($rs > $maxRunSizePt) {
                $maxRunSizePt = $rs;
            }
        }

        if (isset($block['line_height_pt']) && is_numeric($block['line_height_pt']) && (float) $block['line_height_pt'] > 0) {
            $exactLinePt = (float) $block['line_height_pt'];
        } else {
            $exactLinePt = round($maxRunSizePt * $lh, 2);
        }

        $pStyle = [
            'alignment' => $align,
            'spaceBefore' => $sbTw,
            'spaceAfter' => $saTw,
            'spacing' => self::twPt($exactLinePt),
            'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT,
        ];
        if (!empty($block['keep_next'])) {
            $pStyle['keepNext'] = true;
        }
        if (!empty($block['keep_lines'])) {
            $pStyle['keepLines'] = true;
        }

        $indent = [];
        $indentL = max(0.0, (float) ($block['indent_left_cm'] ?? 0.0));
        $indentR = max(0.0, (float) ($block['indent_right_cm'] ?? 0.0));
        $firstLine = (float) ($block['first_line_cm'] ?? 0.0);
        $hanging = max(0.0, (float) ($block['hanging_cm'] ?? 0.0));
        $primaryKey = (string) ($runs[0]['key'] ?? '');
        if ($primaryKey !== '' && isset($elStyles[$primaryKey]) && is_array($elStyles[$primaryKey])) {
            $pOverride = DocStyleHelper::sanitizeStyleProps($elStyles[$primaryKey]);
            if (array_key_exists('indentLeftCm', $pOverride)) {
                $indentL = (float) $pOverride['indentLeftCm'];
            }
            if (array_key_exists('indentRightCm', $pOverride)) {
                $indentR = (float) $pOverride['indentRightCm'];
            }
            if (array_key_exists('firstLineCm', $pOverride)) {
                $fi = (float) $pOverride['firstLineCm'];
                if ($fi < -0.001) {
                    $hanging = abs($fi);
                    $firstLine = 0.0;
                    $indentL = max($indentL, $hanging);
                } else {
                    $firstLine = $fi;
                    $hanging = 0.0;
                }
            }
        }
        if ($indentL > 0) {
            $indent['left'] = self::twCm($indentL);
        }
        if ($indentR > 0) {
            $indent['right'] = self::twCm($indentR);
        }
        if ($hanging > 0) {
            $indent['hanging'] = self::twCm($hanging);
        } elseif (abs($firstLine) > 0.001) {
            $indent['firstLine'] = self::twCm($firstLine);
        }
        if ($indent !== []) {
            $pStyle['indentation'] = $indent;
        }

        $marker = trim((string) ($block['list_marker'] ?? ''));
        if ($runs === [] && $marker === '') {
            $container->addText('', ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt)], $pStyle);
            return;
        }

        $tr = $container->addTextRun($pStyle);
        if ($marker !== '') {
            $tr->addText($marker . "\t", ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt)]);
        }

        $isMulti = count($runs) > 1;
        foreach ($runs as $r) {
            if (!is_array($r)) {
                continue;
            }
            $key = (string) ($r['key'] ?? '');
            $orig = (string) ($r['text'] ?? '');
            $val = ($key !== '')
                ? PengadaanCanvasBuilder::effectiveRunText($doc, $key, $orig, $isMulti)
                : $orig;
            if ($val === '') {
                continue;
            }

            $runFont = (isset($r['font']) && is_string($r['font']) && trim($r['font']) !== '')
                ? DocStyleHelper::sanitizeCustomFontName($r['font'], $defaultFont)
                : $defaultFont;
            $runSize = (isset($r['size_pt']) && is_numeric($r['size_pt']))
                ? self::snapPt((float) $r['size_pt'])
                : self::snapPt($defaultSizePt);

            $fStyle = [
                'name' => $runFont,
                'size' => $runSize,
                'bold' => !empty($r['bold']),
                'italic' => !empty($r['italic']),
                'underline' => !empty($r['underline']) ? 'single' : 'none',
            ];
            if (!empty($r['strike'])) {
                $fStyle['strikethrough'] = true;
            }
            if (!empty($r['sup'])) {
                $fStyle['superScript'] = true;
            } elseif (!empty($r['sub'])) {
                $fStyle['subScript'] = true;
            }
            if (isset($r['color']) && is_string($r['color']) && preg_match('/^#[0-9A-Fa-f]{6}$/', $r['color']) === 1) {
                $fStyle['color'] = strtoupper(ltrim($r['color'], '#'));
            }
            if ($key !== '' && isset($elStyles[$key]) && is_array($elStyles[$key])) {
                $override = DocStyleHelper::sanitizeStyleProps($elStyles[$key]);
                if (isset($override['fontFamily'])) {
                    $fStyle['name'] = (string) $override['fontFamily'];
                }
                if (isset($override['fontSizePt'])) {
                    $fStyle['size'] = self::snapPt((float) $override['fontSizePt']);
                }
                if (array_key_exists('bold', $override)) {
                    $fStyle['bold'] = (bool) $override['bold'];
                }
                if (array_key_exists('italic', $override)) {
                    $fStyle['italic'] = (bool) $override['italic'];
                }
                if (array_key_exists('underline', $override)) {
                    $fStyle['underline'] = $override['underline'] ? 'single' : 'none';
                }
            }

            $parts = preg_split('/\r?\n/', $val) ?: [''];
            foreach ($parts as $pi => $part) {
                if ($pi > 0) {
                    $tr->addTextBreak();
                }
                if ($part === '') {
                    continue;
                }
                $tr->addText($part, $fStyle);
            }
        }
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $doc
     * @param array<string, array<string, mixed>> $elStyles
     * @param array<string, mixed> $pageStyle
     */
    public static function renderRichTable(
        Section $section,
        array $block,
        array $doc,
        array $elStyles,
        array $pageStyle,
        string $defaultFont,
        float $defaultSizePt,
        float $defaultLineHeight
    ): void {
        $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
        if ($rows === []) {
            return;
        }
        $dims = TemplatePageStyle::paperDimensionsMm($pageStyle);
        $contentCm = $dims['content_width_cm'];
        $colWidthsPct = is_array($block['col_widths_pct'] ?? null) ? array_values($block['col_widths_pct']) : [];
        $sumPct = array_sum(array_map('floatval', $colWidthsPct));
        $colTwips = [];
        foreach ($colWidthsPct as $pct) {
            $share = $sumPct > 0 ? ((float) $pct / $sumPct) : (1.0 / max(1, count($colWidthsPct)));
            $colTwips[] = max(120, self::twCm($contentCm * $share));
        }

        $bordered = (string) ($block['bordered'] ?? 'all');
        $tblStyle = match ($bordered) {
            'all' => [
                'width' => 100 * 50,
                'unit' => 'pct',
                'borderSize' => 6,
                'borderColor' => '000000',
                'cellMarginTop' => 40,
                'cellMarginBottom' => 40,
                'cellMarginLeft' => 80,
                'cellMarginRight' => 80,
            ],
            'outer' => [
                'width' => 100 * 50,
                'unit' => 'pct',
                'borderSize' => 6,
                'borderColor' => '000000',
                'borderInsideHStyle' => 'none',
                'borderInsideVStyle' => 'none',
                'cellMarginTop' => 30,
                'cellMarginBottom' => 30,
                'cellMarginLeft' => 60,
                'cellMarginRight' => 60,
            ],
            default => [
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
                'cellMarginTop' => 20,
                'cellMarginBottom' => 20,
                'cellMarginLeft' => 40,
                'cellMarginRight' => 40,
            ],
        };

        $sb = (float) ($block['space_before_pt'] ?? 0.0);
        if ($sb > 1.0) {
            $section->addText('', ['name' => $defaultFont, 'size' => 1], [
                'spaceBefore' => 0,
                'spaceAfter' => 0,
                'spacing' => max(20, self::twPt($sb)),
                'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT,
            ]);
        }

        $tbl = $section->addTable($tblStyle);
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
            $isHeader = !empty($row['is_header']);
            $maxParasInRow = 0;
            $totalChars = 0;
            foreach ($cells as $cCheck) {
                if (!is_array($cCheck) || !empty($cCheck['merged_skip'])) {
                    continue;
                }
                $cParas = is_array($cCheck['paragraphs'] ?? null) ? $cCheck['paragraphs'] : [];
                $maxParasInRow = max($maxParasInRow, count($cParas));
                foreach ($cParas as $cpCheck) {
                    if (!is_array($cpCheck)) {
                        continue;
                    }
                    foreach (is_array($cpCheck['runs'] ?? null) ? $cpCheck['runs'] : [] as $rCheck) {
                        if (is_array($rCheck)) {
                            $totalChars += mb_strlen((string) ($rCheck['text'] ?? ''), 'UTF-8');
                        }
                    }
                }
            }
            $allowRowSplit = ($bordered === 'none' && !$isHeader && ($maxParasInRow > 1 || $totalChars > 220));
            $rowOpt = $allowRowSplit ? [] : ['cantSplit' => true];
            if ($isHeader) {
                $rowOpt['tblHeader'] = true;
            }
            $rObj = $tbl->addRow(null, $rowOpt);
            $logicalCol = 0;

            foreach ($cells as $cell) {
                if (!is_array($cell)) {
                    continue;
                }
                $colspan = max(1, (int) ($cell['colspan'] ?? 1));
                $wTw = 0;
                for ($k = 0; $k < $colspan; $k++) {
                    $wTw += $colTwips[$logicalCol + $k] ?? self::twCm($contentCm / max(1, count($cells)));
                }
                $rawValign = (string) ($cell['valign'] ?? 'top');
                $cStyle = [
                    'valign' => in_array($rawValign, ['top', 'center', 'bottom'], true) ? $rawValign : 'top',
                ];
                if ($colspan > 1) {
                    $cStyle['gridSpan'] = $colspan;
                }
                if (!empty($cell['borders']) && is_array($cell['borders'])) {
                    foreach (['top', 'right', 'bottom', 'left'] as $side) {
                        if (array_key_exists($side, $cell['borders'])) {
                            $cap = ucfirst($side);
                            if (!empty($cell['borders'][$side])) {
                                $cStyle['border' . $cap . 'Size'] = 6;
                                $cStyle['border' . $cap . 'Color'] = '000000';
                                $cStyle['border' . $cap . 'Style'] = 'single';
                            } else {
                                $cStyle['border' . $cap . 'Size'] = 0;
                                $cStyle['border' . $cap . 'Style'] = 'none';
                            }
                        }
                    }
                }

                if (!empty($cell['merged_skip'])) {
                    // Horizontal gridSpan continuation MUST NOT emit a <w:tc> or re-advance $logicalCol
                    // (the anchor / vMerge cell to its left already consumed this column via $colspan).
                    if (($cell['merge_dir'] ?? 'v') === 'h') {
                        continue;
                    }
                    $cStyle['vMerge'] = 'continue';
                    $cObj = $rObj->addCell($wTw, $cStyle);
                    $cObj->addText('', ['name' => $defaultFont, 'size' => 1], ['spaceAfter' => 0]);
                    $logicalCol += $colspan;
                    continue;
                }

                if ((int) ($cell['rowspan'] ?? 1) > 1) {
                    $cStyle['vMerge'] = 'restart';
                }

                $cObj = $rObj->addCell($wTw, $cStyle);
                $paras = is_array($cell['paragraphs'] ?? null) ? $cell['paragraphs'] : [];
                if ($paras === []) {
                    $cObj->addText('', ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt)], ['spaceAfter' => 0]);
                } else {
                    foreach ($paras as $cp) {
                        if (is_array($cp)) {
                            self::renderRichParagraph($cObj, $cp, $doc, $elStyles, $pageStyle, $defaultFont, $defaultSizePt, $defaultLineHeight);
                        }
                    }
                }
                $logicalCol += $colspan;
            }
        }

        $sa = (float) ($block['space_after_pt'] ?? 0.0);
        if ($sa > 1.0) {
            $section->addText('', ['name' => $defaultFont, 'size' => 1], [
                'spaceBefore' => 0,
                'spaceAfter' => 0,
                'spacing' => max(20, self::twPt($sa)),
                'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $doc
     * @param array<string, array<string, mixed>> $elStyles
     * @param array<string, mixed> $pageStyle
     */
    public static function renderRepeaterTable(
        Section $section,
        array $block,
        array $doc,
        array $elStyles,
        array $pageStyle,
        string $defaultFont,
        float $defaultSizePt,
        float $defaultLineHeight
    ): void {
        $cols = is_array($block['columns'] ?? null) ? $block['columns'] : [];
        if ($cols === []) {
            return;
        }
        $dims = TemplatePageStyle::paperDimensionsMm($pageStyle);
        $contentCm = $dims['content_width_cm'];
        $sumW = array_sum(array_map(static fn (array $c): float => max(1.0, (float) ($c['width_pct'] ?? 10.0)), $cols));
        $bordered = (string) ($block['bordered'] ?? 'all');

        $tbl = $section->addTable($bordered === 'none'
            ? [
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
                'cellMarginTop' => 20,
                'cellMarginBottom' => 20,
                'cellMarginLeft' => 40,
                'cellMarginRight' => 40,
            ]
            : [
                'width' => 100 * 50,
                'unit' => 'pct',
                'borderSize' => 6,
                'borderColor' => '000000',
                'cellMarginTop' => 40,
                'cellMarginBottom' => 40,
                'cellMarginLeft' => 80,
                'cellMarginRight' => 80,
            ]
        );

        if (!isset($block['show_header']) || !empty($block['show_header'])) {
            $hr = $tbl->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
            foreach ($cols as $col) {
                $w = self::twCm($contentCm * (max(1.0, (float) ($col['width_pct'] ?? 10.0)) / max(1.0, $sumW)));
                $hr->addCell($w, ['valign' => 'center'])->addText(
                    (string) ($col['header'] ?? ''),
                    ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt), 'bold' => true],
                    ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
                );
            }
        }

        $alignMap = [
            'left' => Jc::START,
            'center' => Jc::CENTER,
            'right' => Jc::END,
            'justify' => Jc::BOTH,
        ];
        foreach ($block['rows'] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rObj = $tbl->addRow(null, ['cantSplit' => true]);
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
            foreach ($cols as $ci => $col) {
                $w = self::twCm($contentCm * (max(1.0, (float) ($col['width_pct'] ?? 10.0)) / max(1.0, $sumW)));
                $align = $alignMap[(string) ($col['align'] ?? 'left')] ?? Jc::START;
                $cellVal = $cells[$ci] ?? ['text' => '', 'runs' => []];
                $cObj = $rObj->addCell($w, ['valign' => 'top']);
                if (!empty($cellVal['runs'])) {
                    self::renderRichParagraph(
                        $cObj,
                        ['runs' => $cellVal['runs'], 'align' => (string) ($col['align'] ?? 'left'), 'space_before_pt' => 0, 'space_after_pt' => 0],
                        $doc,
                        $elStyles,
                        $pageStyle,
                        $defaultFont,
                        $defaultSizePt,
                        $defaultLineHeight
                    );
                } else {
                    $cObj->addText(
                        (string) ($cellVal['text'] ?? ''),
                        ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt)],
                        ['alignment' => $align, 'spaceAfter' => 0]
                    );
                }
            }
        }
    }

    /**
     * Render standalone QR signature slot in Word (.docx).
     *
     * @param array<string, mixed> $block
     */
    public static function renderTtdQrSlot(Section $section, array $block, ?PDO $pdo = null, string $defaultFont = 'Arial'): void
    {
        $token = strtolower(trim((string) ($block['token'] ?? '')));
        $sdId = max(0, (int) ($block['surat_dinas_id'] ?? 0));
        $indentCm = max(0.0, (float) ($block['indent_left_cm'] ?? 7.25));
        $sizePt = max(40.0, min(98.0, ((float) ($block['size_cm'] ?? 2.1)) * 28.3465));

        if ($token === '' && $sdId > 0 && $pdo instanceof PDO) {
            $st = $pdo->prepare("SELECT qr_token FROM surat_dinas WHERE id_surat_dinas = ? AND ttd_mode = 'qr_esar' LIMIT 1");
            $st->execute([$sdId]);
            $token = strtolower(trim((string) ($st->fetchColumn() ?: '')));
        }
        if (preg_match('/^[a-f0-9]{16,64}$/', $token) !== 1) {
            $section->addText('', ['name' => $defaultFont, 'size' => 1], ['spaceAfter' => self::twPt(40)]);
            return;
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        require_once $root . '/services/QrSignService.php';
        $db = $pdo ?? Database::pdo();
        $qrSvc = new QrSignService($db);
        $tmpPng = sys_get_temp_dir() . '/esar_sd_qr_' . bin2hex(random_bytes(8)) . '.png';
        $qrSvc->generateStandaloneQrPng($qrSvc->buildSuratDinasValidationUrl($token), $tmpPng);
        if (!is_file($tmpPng)) {
            return;
        }
        WordExportService::registerTempFile($tmpPng);

        $pStyle = [
            'spaceBefore' => self::twPt(4),
            'spaceAfter' => self::twPt(4),
            'indentation' => ['left' => self::twCm($indentCm)],
        ];
        $tr = $section->addTextRun($pStyle);
        $tr->addImage($tmpPng, [
            'width' => $sizePt,
            'height' => $sizePt,
        ]);
    }

    /**
     * Render 2x2 Berita Acara documentation photo grid in Word (.docx), zero shading.
     *
     * @param array<string, mixed> $block
     */
    public static function renderDocFotoGrid(Section $section, array $block, string $defaultFont, float $defaultSizePt): void
    {
        $title = trim((string) ($block['title'] ?? 'DOKUMENTASI'));
        $subtitle = trim((string) ($block['subtitle'] ?? ''));
        $items = is_array($block['items'] ?? null) ? $block['items'] : [];
        if ($title !== '') {
            $section->addText($title, ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt), 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }
        if ($subtitle !== '') {
            $section->addText($subtitle, ['name' => $defaultFont, 'size' => self::snapPt($defaultSizePt), 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 120]);
        }
        if ($items === []) {
            return;
        }
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        $baseDir = $root . '/uploads/surat_dinas_foto';
        $realBase = is_dir($baseDir) ? realpath($baseDir) : false;

        $tbl = $section->addTable([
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
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
            'cellMarginLeft' => 60,
            'cellMarginRight' => 60,
        ]);
        foreach (array_chunk($items, 2) as $pair) {
            $r = $tbl->addRow(null, ['cantSplit' => true]);
            for ($ci = 0; $ci < 2; $ci++) {
                $f = $pair[$ci] ?? null;
                $cStyle = is_array($f) ? ['borderSize' => 4, 'borderColor' => '94A3B8', 'valign' => 'top'] : ['valign' => 'top'];
                $cell = $r->addCell(self::twCm(7.9), $cStyle);
                if (!is_array($f) || empty($f['filename'])) {
                    continue;
                }
                $safeBase = basename(str_replace('\\', '/', (string) $f['filename']));
                $abs = ($realBase !== false && $safeBase !== '' && $safeBase !== '.' && $safeBase !== '..')
                    ? realpath($baseDir . '/' . $safeBase)
                    : false;
                if ($abs !== false && is_file($abs) && str_starts_with($abs, rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                    $cell->addImage($abs, [
                        'width' => 200,
                        'height' => 150,
                        'alignment' => Jc::CENTER,
                    ]);
                }
                $cap = trim((string) ($f['caption'] ?? ''));
                if ($cap !== '') {
                    $cell->addText($cap, ['name' => $defaultFont, 'size' => max(8.0, self::snapPt($defaultSizePt - 2.0))], ['alignment' => Jc::CENTER, 'spaceBefore' => 40, 'spaceAfter' => 0]);
                }
            }
        }
    }
}
