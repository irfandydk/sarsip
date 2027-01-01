<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}

/**
 * Validator, normalizer, dan run-merger untuk blok dokumen v2 (rich_paragraph, rich_table, repeater_table).
 * Digunakan bersama oleh DocxOoxmlImporter, controller penyimpanan template, dan renderer.
 */
final class TemplateBlockNormalizer
{
    /** @var list<string> */
    public const V2_TYPES = ['rich_paragraph', 'rich_table', 'repeater_table'];

    /**
     * Gabungkan run bersebelahan dengan properti format identik agar DOM & XML tidak terfragmentasi.
     *
     * @param list<array<string, mixed>> $runs
     * @return list<array<string, mixed>>
     */
    public static function mergeAdjacentRuns(array $runs): array
    {
        $out = [];
        foreach ($runs as $run) {
            if (!is_array($run)) {
                continue;
            }
            $text = (string) ($run['text'] ?? '');
            if ($text === '') {
                continue;
            }
            $norm = [
                'text' => $text,
                'bold' => !empty($run['bold']),
                'italic' => !empty($run['italic']),
                'underline' => !empty($run['underline']),
            ];
            if (isset($run['font']) && is_string($run['font']) && trim($run['font']) !== '') {
                $norm['font'] = DocStyleHelper::sanitizeCustomFontName($run['font']);
            }
            if (isset($run['size_pt']) && is_numeric($run['size_pt'])) {
                $sz = (float) $run['size_pt'];
                if (is_finite($sz)) {
                    $norm['size_pt'] = round(max(6.0, min(72.0, $sz)) * 2) / 2;
                }
            }

            if ($out !== []) {
                $lastIdx = count($out) - 1;
                $prev = $out[$lastIdx];
                if (
                    $prev['bold'] === $norm['bold']
                    && $prev['italic'] === $norm['italic']
                    && $prev['underline'] === $norm['underline']
                    && ($prev['font'] ?? null) === ($norm['font'] ?? null)
                    && ($prev['size_pt'] ?? null) === ($norm['size_pt'] ?? null)
                ) {
                    $out[$lastIdx]['text'] .= $norm['text'];
                    continue;
                }
            }
            $out[] = $norm;
        }
        return $out;
    }

    /**
     * @param array<mixed> $rawRuns
     * @return list<array<string, mixed>>
     */
    public static function sanitizeRuns(array $rawRuns): array
    {
        $clean = [];
        foreach ($rawRuns as $r) {
            if (!is_array($r)) {
                continue;
            }
            $txt = PengadaanTextRuns::stripInvisible(str_replace(["\r\n", "\r"], "\n", (string) ($r['text'] ?? '')));
            if ($txt === '') {
                continue;
            }
            $entry = [
                'text' => $txt,
                'bold' => !empty($r['bold']),
                'italic' => !empty($r['italic']),
                'underline' => !empty($r['underline']),
            ];
            if (isset($r['font']) && is_string($r['font']) && trim($r['font']) !== '') {
                $entry['font'] = DocStyleHelper::sanitizeCustomFontName($r['font']);
            }
            if (isset($r['size_pt']) && is_numeric($r['size_pt'])) {
                $sz = (float) $r['size_pt'];
                if (is_finite($sz)) {
                    $entry['size_pt'] = round(max(6.0, min(72.0, $sz)) * 2) / 2;
                }
            }
            $clean[] = $entry;
        }
        return self::mergeAdjacentRuns($clean);
    }

    /**
     * Normalisasi paragraf kaya (dipakai sebagai blok rich_paragraph maupun paragraf di dalam sel rich_table).
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeRichParagraph(array $raw, bool $includeBlockMeta = true): array
    {
        $runs = self::sanitizeRuns(is_array($raw['runs'] ?? null) ? $raw['runs'] : []);
        if ($runs === [] && isset($raw['text']) && is_string($raw['text']) && $raw['text'] !== '') {
            $runs = self::sanitizeRuns([['text' => $raw['text']]]);
        }

        $align = strtolower(trim((string) ($raw['align'] ?? 'left')));
        if (!in_array($align, ['left', 'center', 'right', 'justify'], true)) {
            $align = 'left';
        }

        $out = [
            'runs' => $runs,
            'align' => $align,
            'space_before_pt' => self::clampFloat($raw['space_before_pt'] ?? 0, 0.0, 120.0, 1),
            'space_after_pt' => self::clampFloat($raw['space_after_pt'] ?? 0, 0.0, 120.0, 1),
        ];

        if (isset($raw['line_height']) && is_numeric($raw['line_height'])) {
            $out['line_height'] = DocStyleHelper::sanitizeLineHeight((float) $raw['line_height'], 1.15);
        }
        if (isset($raw['line_height_pt']) && is_numeric($raw['line_height_pt']) && (float) $raw['line_height_pt'] > 0) {
            $out['line_height_pt'] = self::clampFloat($raw['line_height_pt'], 6.0, 120.0, 1);
        }
        if (isset($raw['indent_left_cm']) && is_numeric($raw['indent_left_cm']) && (float) $raw['indent_left_cm'] > 0) {
            $out['indent_left_cm'] = self::clampFloat($raw['indent_left_cm'], 0.0, 10.0, 2);
        }
        if (isset($raw['indent_right_cm']) && is_numeric($raw['indent_right_cm']) && (float) $raw['indent_right_cm'] > 0) {
            $out['indent_right_cm'] = self::clampFloat($raw['indent_right_cm'], 0.0, 10.0, 2);
        }
        if (isset($raw['first_line_cm']) && is_numeric($raw['first_line_cm']) && abs((float) $raw['first_line_cm']) > 0.001) {
            $out['first_line_cm'] = self::clampFloat($raw['first_line_cm'], -5.0, 8.0, 2);
        }
        if (isset($raw['hanging_cm']) && is_numeric($raw['hanging_cm']) && (float) $raw['hanging_cm'] > 0) {
            $out['hanging_cm'] = self::clampFloat($raw['hanging_cm'], 0.0, 6.0, 2);
        }
        if (isset($raw['list_marker']) && is_string($raw['list_marker']) && trim($raw['list_marker']) !== '') {
            $out['list_marker'] = mb_substr(PengadaanTextRuns::stripInvisible(trim($raw['list_marker'])), 0, 24, 'UTF-8');
        }
        if (!empty($raw['keep_next'])) {
            $out['keep_next'] = true;
        }
        if (isset($raw['heading_level']) && is_numeric($raw['heading_level'])) {
            $lvl = (int) $raw['heading_level'];
            if ($lvl >= 1 && $lvl <= 4) {
                $out['heading_level'] = $lvl;
            }
        }

        if ($includeBlockMeta) {
            $id = trim((string) ($raw['id'] ?? ''));
            $out = array_merge(['id' => $id, 'type' => 'rich_paragraph'], $out);
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeRichTable(array $raw): array
    {
        $bordered = strtolower(trim((string) ($raw['bordered'] ?? 'all')));
        if (!in_array($bordered, ['all', 'outer', 'none'], true)) {
            $bordered = 'all';
        }

        $rowsIn = is_array($raw['rows'] ?? null) ? $raw['rows'] : [];
        $rowsOut = [];
        $maxCols = 0;

        foreach ($rowsIn as $r) {
            if (!is_array($r)) {
                continue;
            }
            $cellsIn = is_array($r['cells'] ?? null) ? $r['cells'] : (array_is_list($r) ? $r : []);
            $cellsOut = [];
            $logicalCols = 0;
            foreach ($cellsIn as $cell) {
                if (!is_array($cell)) {
                    continue;
                }
                if (!empty($cell['merged_skip'])) {
                    $cellsOut[] = ['merged_skip' => true, 'colspan' => 1, 'rowspan' => 1, 'paragraphs' => []];
                    $logicalCols++;
                    continue;
                }
                $colspan = max(1, min(20, (int) ($cell['colspan'] ?? 1)));
                $rowspan = max(1, min(50, (int) ($cell['rowspan'] ?? 1)));
                $valign = strtolower(trim((string) ($cell['valign'] ?? 'top')));
                if (!in_array($valign, ['top', 'center', 'bottom'], true)) {
                    $valign = 'top';
                }

                $parasIn = is_array($cell['paragraphs'] ?? null) ? $cell['paragraphs'] : [];
                $parasOut = [];
                foreach ($parasIn as $p) {
                    if (!is_array($p)) {
                        continue;
                    }
                    $parasOut[] = self::sanitizeRichParagraph($p, false);
                }
                if ($parasOut === [] && isset($cell['text']) && is_string($cell['text'])) {
                    $parasOut[] = self::sanitizeRichParagraph(['text' => $cell['text']], false);
                }
                if ($parasOut === []) {
                    $parasOut[] = ['runs' => [], 'align' => 'left', 'space_before_pt' => 0.0, 'space_after_pt' => 0.0];
                }

                $cellClean = [
                    'colspan' => $colspan,
                    'rowspan' => $rowspan,
                    'valign' => $valign,
                    'paragraphs' => $parasOut,
                ];
                if (!empty($cell['borders']) && is_array($cell['borders'])) {
                    $bClean = [];
                    foreach (['top', 'right', 'bottom', 'left'] as $side) {
                        if (array_key_exists($side, $cell['borders'])) {
                            $bClean[$side] = !empty($cell['borders'][$side]);
                        }
                    }
                    if ($bClean !== []) {
                        $cellClean['borders'] = $bClean;
                    }
                }
                $cellsOut[] = $cellClean;
                $logicalCols += $colspan;
            }
            if ($cellsOut !== []) {
                $rowsOut[] = [
                    'is_header' => !empty($r['is_header']),
                    'cells' => $cellsOut,
                ];
                $maxCols = max($maxCols, $logicalCols);
            }
        }

        $colWidthsIn = is_array($raw['col_widths_pct'] ?? null) ? array_values($raw['col_widths_pct']) : [];
        $colWidthsOut = [];
        if ($maxCols > 0) {
            if (count($colWidthsIn) === $maxCols) {
                $sum = 0.0;
                foreach ($colWidthsIn as $cw) {
                    $w = is_numeric($cw) ? max(1.0, (float) $cw) : 10.0;
                    $colWidthsOut[] = $w;
                    $sum += $w;
                }
                if ($sum > 0) {
                    $colWidthsOut = array_map(static fn (float $w): float => round(($w / $sum) * 100.0, 2), $colWidthsOut);
                }
            }
            if (count($colWidthsOut) !== $maxCols) {
                $eq = round(100.0 / $maxCols, 2);
                $colWidthsOut = array_fill(0, $maxCols, $eq);
            }
        }

        return [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'rich_table',
            'bordered' => $bordered,
            'col_widths_pct' => $colWidthsOut,
            'space_before_pt' => self::clampFloat($raw['space_before_pt'] ?? 0, 0.0, 60.0, 1),
            'space_after_pt' => self::clampFloat($raw['space_after_pt'] ?? 6, 0.0, 60.0, 1),
            'rows' => $rowsOut,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeRepeaterTable(array $raw): array
    {
        $source = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($raw['source'] ?? 'pegawai_list')) ?: 'pegawai_list';
        $bordered = strtolower(trim((string) ($raw['bordered'] ?? 'all')));
        if (!in_array($bordered, ['all', 'outer', 'none'], true)) {
            $bordered = 'all';
        }
        $colsOut = [];
        foreach (is_array($raw['columns'] ?? null) ? $raw['columns'] : [] as $col) {
            if (!is_array($col)) {
                continue;
            }
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($col['key'] ?? '')) ?: '';
            if ($key === '') {
                continue;
            }
            $align = strtolower(trim((string) ($col['align'] ?? 'left')));
            if (!in_array($align, ['left', 'center', 'right', 'justify'], true)) {
                $align = 'left';
            }
            $colsOut[] = [
                'key' => $key,
                'header' => mb_substr(PengadaanTextRuns::stripInvisible((string) ($col['header'] ?? $key)), 0, 120, 'UTF-8'),
                'align' => $align,
                'width_pct' => self::clampFloat($col['width_pct'] ?? 20, 4.0, 80.0, 2),
            ];
        }

        return [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'repeater_table',
            'source' => $source,
            'bordered' => $bordered,
            'show_header' => array_key_exists('show_header', $raw) ? !empty($raw['show_header']) : true,
            'columns' => $colsOut,
            'space_before_pt' => self::clampFloat($raw['space_before_pt'] ?? 0, 0.0, 60.0, 1),
            'space_after_pt' => self::clampFloat($raw['space_after_pt'] ?? 6, 0.0, 60.0, 1),
        ];
    }

    /**
     * Ekstrak seluruh teks polos dari sebuah rich_paragraph / blok runs.
     *
     * @param list<array<string, mixed>> $runs
     */
    public static function runsPlainText(array $runs): string
    {
        $parts = [];
        foreach ($runs as $r) {
            if (is_array($r)) {
                $parts[] = (string) ($r['text'] ?? '');
            }
        }
        return implode('', $parts);
    }

    private static function clampFloat(mixed $raw, float $min, float $max, int $precision): float
    {
        $val = is_numeric($raw) ? (float) $raw : 0.0;
        if (!is_finite($val)) {
            $val = 0.0;
        }
        return round(max($min, min($max, $val)), $precision);
    }
}
