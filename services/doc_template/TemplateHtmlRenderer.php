<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('SecurityHelper')) {
    require_once $sarsipRoot . '/helpers/SecurityHelper.php';
}
if (!class_exists('PengadaanCanvasBuilder')) {
    require_once $sarsipRoot . '/services/canvas/PengadaanCanvasBuilder.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}

/**
 * Shared HTML/Canvas renderer for v2 rich blocks (`rich_paragraph`, `rich_table`, `repeater_table`).
 * Contracts:
 *  - Exact OOXML spacing (`margin-top`/`margin-bottom` verbatim, ZERO legacy `3pt` margin stacking).
 *  - ZERO background color fills on any table/cell (`no-zebra`, `background:transparent`).
 *  - Preserves inline bold/italic/underline/font/size runs & editable data-field-key attributes.
 */
final class TemplateHtmlRenderer
{
    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $pageStyle
     */
    public static function renderRichParagraph(array $block, array $doc, array $pageStyle = [], bool $insideTableCell = false): string
    {
        $runs = is_array($block['runs'] ?? null) ? $block['runs'] : [];
        $align = in_array((string) ($block['align'] ?? 'left'), ['left', 'center', 'right', 'justify'], true)
            ? (string) $block['align']
            : 'left';
        $sb = max(0.0, (float) ($block['space_before_pt'] ?? 0.0));
        $sa = max(0.0, (float) ($block['space_after_pt'] ?? 0.0));
        $indentL = max(0.0, (float) ($block['indent_left_cm'] ?? 0.0));
        $indentR = max(0.0, (float) ($block['indent_right_cm'] ?? 0.0));
        $firstLine = (float) ($block['first_line_cm'] ?? 0.0);
        $hanging = max(0.0, (float) ($block['hanging_cm'] ?? 0.0));
        $marker = trim((string) ($block['list_marker'] ?? ''));

        $css = [
            'margin-top:' . self::fmt($sb) . 'pt',
            'margin-bottom:' . self::fmt($sa) . 'pt',
            'text-align:' . $align,
            'white-space:pre-wrap',
            'tab-size:1.27cm',
            '-moz-tab-size:1.27cm',
        ];
        if (isset($block['line_height_pt']) && (float) $block['line_height_pt'] > 0) {
            $css[] = 'line-height:' . self::fmt((float) $block['line_height_pt']) . 'pt';
        } elseif (isset($block['line_height']) && is_numeric($block['line_height'])) {
            $css[] = 'line-height:' . self::fmt((float) $block['line_height']);
        }
        if ($indentR > 0) {
            $css[] = 'padding-right:' . self::fmt($indentR) . 'cm';
        }

        $runsHtml = self::renderRunsHtml($runs, $doc, $pageStyle, 'Paragraf');
        if ($runsHtml === '' && !$insideTableCell) {
            return '';
        }

        if ($marker !== '') {
            $markerPad = max(0.0, $indentL - $hanging);
            $markerW = max(0.55, $hanging > 0 ? $hanging : 0.65);
            if ($markerPad > 0) {
                $css[] = 'padding-left:' . self::fmt($markerPad) . 'cm';
            }
            $css[] = 'display:flex';
            $css[] = 'align-items:flex-start';
            return '<div style="' . SecurityHelper::e(implode(';', $css) . ';') . '">'
                . '<span style="min-width:' . self::fmt($markerW) . 'cm;flex-shrink:0;padding-right:4px;">'
                . SecurityHelper::e($marker)
                . '</span>'
                . '<div style="flex:1;min-width:0;">' . $runsHtml . '</div>'
                . '</div>';
        }

        if ($indentL > 0) {
            $css[] = 'padding-left:' . self::fmt($indentL) . 'cm';
        }
        if ($hanging > 0) {
            $css[] = 'text-indent:-' . self::fmt($hanging) . 'cm';
        } elseif (abs($firstLine) > 0.001) {
            $css[] = 'text-indent:' . self::fmt($firstLine) . 'cm';
        }

        return '<p style="' . SecurityHelper::e(implode(';', $css) . ';') . '">' . $runsHtml . '</p>';
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $pageStyle
     */
    public static function renderRichTable(array $block, array $doc, array $pageStyle = []): string
    {
        $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
        if ($rows === []) {
            return '';
        }
        $colWidths = is_array($block['col_widths_pct'] ?? null) ? $block['col_widths_pct'] : [];
        $bordered = (string) ($block['bordered'] ?? 'all');
        $sb = max(0.0, (float) ($block['space_before_pt'] ?? 0.0));
        $sa = max(0.0, (float) ($block['space_after_pt'] ?? 4.0));

        $tblBorderCss = match ($bordered) {
            'outer' => 'border:1px solid #000000;',
            'all' => 'border:1px solid #000000;',
            default => 'border:none;',
        };

        $html = '<table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;table-layout:fixed;'
            . 'margin-top:' . self::fmt($sb) . 'pt;margin-bottom:' . self::fmt($sa) . 'pt;'
            . $tblBorderCss . 'font-family:inherit;font-size:inherit;line-height:inherit;">';

        if ($colWidths !== []) {
            $html .= '<colgroup>';
            foreach ($colWidths as $pct) {
                $html .= '<col style="width:' . self::fmt(max(1.0, (float) $pct)) . '%;">';
            }
            $html .= '</colgroup>';
        }

        $html .= '<tbody>';
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
            $html .= '<tr>';
            foreach ($cells as $cell) {
                if (!is_array($cell) || !empty($cell['merged_skip'])) {
                    continue;
                }
                $colspan = max(1, (int) ($cell['colspan'] ?? 1));
                $rowspan = max(1, (int) ($cell['rowspan'] ?? 1));
                $valign = in_array((string) ($cell['valign'] ?? 'top'), ['top', 'center', 'bottom'], true)
                    ? (string) $cell['valign']
                    : 'top';
                $cssValign = $valign === 'center' ? 'middle' : $valign;

                $borderCss = match ($bordered) {
                    'all' => 'border:1px solid #000000;padding:2pt 4pt;',
                    'outer' => 'border:none;padding:1.5pt 3pt;',
                    default => 'border:none;padding:1pt 2pt;',
                };
                if (!empty($cell['borders']) && is_array($cell['borders'])) {
                    $bParts = [];
                    foreach (['top', 'right', 'bottom', 'left'] as $side) {
                        if (array_key_exists($side, $cell['borders'])) {
                            $bParts[] = 'border-' . $side . ':' . (!empty($cell['borders'][$side]) ? '1px solid #000000' : 'none');
                        }
                    }
                    if ($bParts !== []) {
                        $borderCss = implode(';', $bParts) . ';padding:2pt 4pt;';
                    }
                }

                $attrs = ($colspan > 1 ? ' colspan="' . $colspan . '"' : '')
                    . ($rowspan > 1 ? ' rowspan="' . $rowspan . '"' : '');
                $html .= '<td' . $attrs . ' style="' . $borderCss . 'vertical-align:' . $cssValign . ';background:transparent;word-break:break-word;">';
                foreach ($cell['paragraphs'] ?? [] as $cp) {
                    if (is_array($cp)) {
                        $html .= self::renderRichParagraph($cp, $doc, $pageStyle, true);
                    }
                }
                $html .= '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $pageStyle
     */
    public static function renderRepeaterTable(array $block, array $doc, array $pageStyle = []): string
    {
        $cols = is_array($block['columns'] ?? null) ? $block['columns'] : [];
        if ($cols === []) {
            return '';
        }
        $bordered = (string) ($block['bordered'] ?? 'all');
        $showHeader = array_key_exists('show_header', $block) ? !empty($block['show_header']) : true;
        $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
        $sb = max(0.0, (float) ($block['space_before_pt'] ?? 0.0));
        $sa = max(0.0, (float) ($block['space_after_pt'] ?? 4.0));

        $borderCss = $bordered === 'none'
            ? 'border:none;padding:1pt 2pt;'
            : 'border:1px solid #000000;padding:2pt 4pt;';

        $sumW = array_sum(array_map(static fn (array $c): float => max(1.0, (float) ($c['width_pct'] ?? 10.0)), $cols));
        $html = '<table class="no-zebra" style="width:100%;border-collapse:collapse;background:transparent;table-layout:fixed;'
            . 'margin-top:' . self::fmt($sb) . 'pt;margin-bottom:' . self::fmt($sa) . 'pt;'
            . ($bordered === 'none' ? 'border:none;' : 'border:1px solid #000000;')
            . 'font-family:inherit;font-size:inherit;line-height:inherit;">';

        $html .= '<colgroup>';
        foreach ($cols as $col) {
            $pct = $sumW > 0 ? round((max(1.0, (float) ($col['width_pct'] ?? 10.0)) / $sumW) * 100, 2) : 20;
            $html .= '<col style="width:' . self::fmt($pct) . '%;">';
        }
        $html .= '</colgroup>';

        if ($showHeader) {
            $html .= '<thead><tr>';
            foreach ($cols as $col) {
                $html .= '<th style="' . $borderCss . 'font-weight:700;text-align:center;background:transparent;color:#000000;">'
                    . SecurityHelper::e((string) ($col['header'] ?? ''))
                    . '</th>';
            }
            $html .= '</tr></thead>';
        }

        $html .= '<tbody>';
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
            $html .= '<tr style="vertical-align:top;">';
            foreach ($cols as $ci => $col) {
                $align = in_array((string) ($col['align'] ?? 'left'), ['left', 'center', 'right', 'justify'], true)
                    ? (string) $col['align']
                    : 'left';
                $cellVal = $cells[$ci] ?? ['text' => '', 'runs' => []];
                $content = !empty($cellVal['runs'])
                    ? self::renderRunsHtml($cellVal['runs'], $doc, $pageStyle, (string) ($col['header'] ?? 'Sel'))
                    : SecurityHelper::e((string) ($cellVal['text'] ?? ''));
                $html .= '<td style="' . $borderCss . 'text-align:' . $align . ';background:transparent;word-break:break-word;">'
                    . $content
                    . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * Render standalone QR signature image block (ttd_mode = qr_esar).
     *
     * @param array<string, mixed> $block
     */
    public static function renderTtdQrSlot(array $block): string
    {
        $sdId = max(0, (int) ($block['surat_dinas_id'] ?? 0));
        $indentCm = max(0.0, (float) ($block['indent_left_cm'] ?? 7.25));
        $sizeCm = max(1.4, min(3.5, (float) ($block['size_cm'] ?? 2.1)));
        $align = in_array((string) ($block['align'] ?? 'left'), ['left', 'center', 'right'], true)
            ? (string) $block['align']
            : 'left';

        $wrapStyle = 'margin:4pt 0;padding-left:' . self::fmt($indentCm) . 'cm;text-align:' . $align . ';';
        if ($sdId <= 0) {
            return '<div style="' . SecurityHelper::e($wrapStyle) . '">'
                . '<div style="display:inline-flex;align-items:center;justify-content:center;width:' . self::fmt($sizeCm) . 'cm;height:' . self::fmt($sizeCm) . 'cm;border:1px dashed #64748b;font-size:8pt;color:#475569;">QR E-SAR</div>'
                . '</div>';
        }
        $url = AppUrlHelper::url('?action=file_view&scope=surat_dinas_qr&id=' . $sdId);
        return '<div style="' . SecurityHelper::e($wrapStyle) . '">'
            . '<img src="' . SecurityHelper::e($url) . '" alt="QR Tanda Tangan E-SAR" style="width:' . self::fmt($sizeCm) . 'cm;height:' . self::fmt($sizeCm) . 'cm;object-fit:contain;display:inline-block;">'
            . '</div>';
    }

    /**
     * Render 2x2 Berita Acara documentation photo grid (zero table fill).
     *
     * @param array<string, mixed> $block
     */
    public static function renderDocFotoGrid(array $block): string
    {
        $sdId = max(0, (int) ($block['surat_dinas_id'] ?? 0));
        $title = trim((string) ($block['title'] ?? 'DOKUMENTASI'));
        $subtitle = trim((string) ($block['subtitle'] ?? ''));
        $items = is_array($block['items'] ?? null) ? $block['items'] : [];

        $html = '<div style="margin:6pt 0;">';
        if ($title !== '') {
            $html .= '<div style="text-align:center;font-weight:700;font-size:1.05em;">' . SecurityHelper::e($title) . '</div>';
        }
        if ($subtitle !== '') {
            $html .= '<div style="text-align:center;font-weight:700;margin-bottom:8pt;">' . SecurityHelper::e($subtitle) . '</div>';
        }
        if ($items === []) {
            $html .= '<div style="border:1px dashed #94a3b8;padding:12pt;text-align:center;font-size:0.9em;color:#475569;">Belum ada foto dokumentasi yang diunggah.</div></div>';
            return $html;
        }
        $html .= '<table class="no-zebra" style="width:100%;border-collapse:separate;border-spacing:8px;background:transparent;table-layout:fixed;"><tbody>';
        foreach (array_chunk($items, 2) as $pair) {
            $html .= '<tr>';
            for ($ci = 0; $ci < 2; $ci++) {
                $f = $pair[$ci] ?? null;
                if (!is_array($f) || empty($f['filename'])) {
                    $html .= '<td style="width:50%;border:none;background:transparent;"></td>';
                    continue;
                }
                $fn = (string) $f['filename'];
                $cap = (string) ($f['caption'] ?? '');
                $url = AppUrlHelper::url('?action=file_view&scope=surat_dinas_foto&id=' . $sdId . '&file=' . rawurlencode($fn));
                $html .= '<td style="width:50%;vertical-align:top;border:1px solid #94a3b8;padding:5px;background:transparent;">'
                    . '<div style="width:100%;aspect-ratio:4/3;background:#ffffff;display:flex;align-items:center;justify-content:center;overflow:hidden;">'
                    . '<img src="' . SecurityHelper::e($url) . '" alt="' . SecurityHelper::e($cap !== '' ? $cap : 'Dokumentasi') . '" style="max-width:100%;max-height:100%;object-fit:contain;display:block;">'
                    . '</div>'
                    . ($cap !== '' ? '<div style="margin-top:4px;font-size:0.85em;text-align:center;">' . SecurityHelper::e($cap) . '</div>' : '')
                    . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * @param list<array<string, mixed>> $runs
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $pageStyle
     */
    private static function renderRunsHtml(array $runs, array $doc, array $pageStyle, string $label): string
    {
        if ($runs === []) {
            return '';
        }
        $isMulti = count($runs) > 1;
        $docFont = (string) ($pageStyle['font_family'] ?? '');
        $docSize = isset($pageStyle['font_size_pt']) ? (float) $pageStyle['font_size_pt'] : 0.0;

        $out = '';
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
            $edited = ($key !== '' && DocumentCanvasService::isFieldEdited($doc, $key)) ? ' doc-canvas-edited' : '';

            $rCss = [];
            if (!empty($r['bold'])) {
                $rCss[] = 'font-weight:700';
            }
            if (!empty($r['italic'])) {
                $rCss[] = 'font-style:italic';
            }
            $decos = [];
            if (!empty($r['underline'])) {
                $decos[] = 'underline';
            }
            if (!empty($r['strike'])) {
                $decos[] = 'line-through';
            }
            if ($decos !== []) {
                $rCss[] = 'text-decoration:' . implode(' ', $decos);
            }
            if (isset($r['color']) && is_string($r['color']) && preg_match('/^#[0-9A-Fa-f]{6}$/', $r['color']) === 1) {
                $rCss[] = 'color:' . strtoupper($r['color']);
            }
            if (isset($r['font']) && is_string($r['font']) && $r['font'] !== '' && strcasecmp($r['font'], $docFont) !== 0) {
                $rCss[] = 'font-family:' . DocStyleHelper::cssFontStackFor($r['font']);
            }
            if (isset($r['size_pt']) && is_numeric($r['size_pt']) && abs((float) $r['size_pt'] - $docSize) > 0.05) {
                $rCss[] = 'font-size:' . self::fmt((float) $r['size_pt']) . 'pt';
            }

            $tag = !empty($r['bold']) ? 'strong' : 'span';
            $attrs = '';
            if ($key !== '') {
                $attrs .= ' data-field-key="' . SecurityHelper::e($key) . '"'
                    . ' data-orig-value="' . SecurityHelper::e($orig) . '"'
                    . ' data-style-key="' . SecurityHelper::e($key) . '"'
                    . ' data-style-label="' . SecurityHelper::e($label) . '"';
            }
            if ($edited !== '') {
                $attrs .= ' class="' . trim($edited) . '"';
            }
            if ($rCss !== []) {
                $attrs .= ' style="' . SecurityHelper::e(implode(';', $rCss) . ';') . '"';
            }
            $innerHtml = nl2br(SecurityHelper::e($val), false);
            if (!empty($r['sup'])) {
                $innerHtml = '<sup>' . $innerHtml . '</sup>';
            } elseif (!empty($r['sub'])) {
                $innerHtml = '<sub>' . $innerHtml . '</sub>';
            }
            $out .= '<' . $tag . $attrs . '>' . $innerHtml . '</' . $tag . '>';
        }
        return $out;
    }

    private static function fmt(float $v): string
    {
        $s = number_format($v, 2, '.', '');
        return rtrim(rtrim($s, '0'), '.');
    }
}
