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
    public const V2_TYPES = ['rich_paragraph', 'rich_table', 'repeater_table', 'ttd_qr_slot', 'doc_foto_grid'];

    /** @var list<string> */
    public const HYBRID_BINDS = [
        'header_meta',
        'nomor_line',
        'perihal_line',
        'tujuan_block',
        'pegawai_inline',
        'pegawai_table',
        'lampiran_header',
        'ttd_block',
    ];

    private static function sanitizeBind(mixed $raw): ?string
    {
        if (!is_string($raw)) {
            return null;
        }
        $clean = trim($raw);
        return in_array($clean, self::HYBRID_BINDS, true) ? $clean : null;
    }

    /**
     * @param array<mixed> $rawCols
     * @return list<array{key: string, header: string, align: string, width_pct: float}>
     */
    private static function sanitizePegawaiColumns(array $rawCols): array
    {
        $colsOut = [];
        foreach ($rawCols as $col) {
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
        return $colsOut;
    }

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
            if (!empty($run['strike'])) {
                $norm['strike'] = true;
            }
            if (!empty($run['sup'])) {
                $norm['sup'] = true;
            } elseif (!empty($run['sub'])) {
                $norm['sub'] = true;
            }
            if (isset($run['color']) && is_string($run['color'])) {
                $hex = self::sanitizeHexColor($run['color']);
                if ($hex !== null) {
                    $norm['color'] = $hex;
                }
            }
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
                    && (!empty($prev['strike'])) === (!empty($norm['strike']))
                    && (!empty($prev['sup'])) === (!empty($norm['sup']))
                    && (!empty($prev['sub'])) === (!empty($norm['sub']))
                    && ($prev['color'] ?? null) === ($norm['color'] ?? null)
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
            if (!empty($r['strike'])) {
                $entry['strike'] = true;
            }
            if (!empty($r['sup'])) {
                $entry['sup'] = true;
            } elseif (!empty($r['sub'])) {
                $entry['sub'] = true;
            }
            if (isset($r['color']) && is_string($r['color'])) {
                $hex = self::sanitizeHexColor($r['color']);
                if ($hex !== null) {
                    $entry['color'] = $hex;
                }
            }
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
     * Validate and normalize #RGB or #RRGGBB hex color (omits default #000000).
     */
    public static function sanitizeHexColor(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = strtoupper(trim($raw));
        if (preg_match('/^#([0-9A-F]{3})$/', $s, $m) === 1) {
            $s = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        } elseif (preg_match('/^#([0-9A-F]{6})$/', $s) !== 1) {
            return null;
        }
        return $s === '#000000' ? null : $s;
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
        if (!empty($raw['keep_lines'])) {
            $out['keep_lines'] = true;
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
            $bind = self::sanitizeBind($raw['bind'] ?? null);
            if ($bind !== null) {
                $out['bind'] = $bind;
                if ($bind === 'ttd_block') {
                    if (array_key_exists('ttd_role_prefix', $raw) && is_string($raw['ttd_role_prefix'])) {
                        $out['ttd_role_prefix'] = mb_substr(PengadaanTextRuns::stripInvisible(trim($raw['ttd_role_prefix'])), 0, 120, 'UTF-8');
                    }
                    if (array_key_exists('ttd_with_date', $raw)) {
                        $out['ttd_with_date'] = !empty($raw['ttd_with_date']);
                    }
                    if (array_key_exists('ttd_indent_cm', $raw) && is_numeric($raw['ttd_indent_cm'])) {
                        $out['ttd_indent_cm'] = self::clampFloat($raw['ttd_indent_cm'], 0.0, 14.0, 2);
                    }
                }
            }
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

        // First pass: sanitize active cells & preserve explicit merge_dir flags
        foreach ($rowsIn as $r) {
            if (!is_array($r)) {
                continue;
            }
            $cellsIn = is_array($r['cells'] ?? null) ? $r['cells'] : (array_is_list($r) ? $r : []);
            $cellsOut = [];
            $hasSkip = false;
            $activeColspanSum = 0;
            foreach ($cellsIn as $cell) {
                if (!is_array($cell)) {
                    continue;
                }
                if (!empty($cell['merged_skip'])) {
                    $hasSkip = true;
                    $mdir = strtolower(trim((string) ($cell['merge_dir'] ?? 'v')));
                    if ($mdir !== 'h' && $mdir !== 'v') {
                        $mdir = 'v';
                    }
                    $skipSpan = max(1, min(20, (int) ($cell['colspan'] ?? 1)));
                    $cellsOut[] = [
                        'merged_skip' => true,
                        'merge_dir' => $mdir,
                        'colspan' => $skipSpan,
                        'rowspan' => 1,
                        'paragraphs' => [],
                    ];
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
                $activeColspanSum += $colspan;
            }
            if ($cellsOut !== []) {
                $rowEntry = [
                    'is_header' => !empty($r['is_header']),
                    'cells' => $cellsOut,
                ];
                if (!empty($r['split_row_continuation'])) {
                    $rowEntry['split_row_continuation'] = true;
                }
                $rowsOut[] = $rowEntry;
                // Rectangular rows containing merged_skip placeholders hold 1 entry per grid column;
                // compact legacy rows without placeholders sum active colspans.
                $rowLogicalCols = $hasSkip ? count($cellsOut) : $activeColspanSum;
                $maxCols = max($maxCols, $rowLogicalCols);
            }
        }

        // Second pass: canonical rectangular 2D occupancy grid ensuring exact merge_dir ('h'|'v')
        // so PhpWord OOXML never emits extra <w:tc> for gridSpan slots or drops vMerge continuations.
        $numRows = count($rowsOut);
        if ($numRows > 0 && $maxCols > 0) {
            /** @var array<int, array<int, array<string, mixed>>> $activeMap */
            $activeMap = [];
            /** @var array<int, array<int, array{dir: string, colspan: int}>> $occupied */
            $occupied = [];

            // Gather raw active cells per row (ignoring old merged_skip placeholders so we recompute cleanly)
            foreach ($rowsOut as $ri => $row) {
                $cPtr = 0;
                $nonSkipList = [];
                $hasExplicitSkips = count($row['cells']) === $maxCols;
                if ($hasExplicitSkips) {
                    foreach ($row['cells'] as $idx => $cell) {
                        if (!empty($cell['merged_skip'])) {
                            continue;
                        }
                        $nonSkipList[] = ['col' => $idx, 'cell' => $cell];
                    }
                } else {
                    foreach ($row['cells'] as $cell) {
                        if (!empty($cell['merged_skip'])) {
                            continue;
                        }
                        while (isset($occupied[$ri][$cPtr])) {
                            $cPtr++;
                        }
                        if ($cPtr >= $maxCols) {
                            break;
                        }
                        $nonSkipList[] = ['col' => $cPtr, 'cell' => $cell];
                        $cPtr += max(1, (int) ($cell['colspan'] ?? 1));
                    }
                }

                foreach ($nonSkipList as $entry) {
                    $ci = (int) $entry['col'];
                    if ($ci >= $maxCols || isset($occupied[$ri][$ci])) {
                        continue;
                    }
                    $cell = $entry['cell'];
                    $cs = max(1, min($maxCols - $ci, (int) ($cell['colspan'] ?? 1)));
                    $rs = max(1, min($numRows - $ri, (int) ($cell['rowspan'] ?? 1)));
                    // Prevent overlapping an already-occupied slot horizontally
                    for ($dc = 1; $dc < $cs; $dc++) {
                        if (isset($occupied[$ri][$ci + $dc])) {
                            $cs = $dc;
                            break;
                        }
                    }
                    $cell['colspan'] = $cs;
                    $cell['rowspan'] = $rs;
                    $activeMap[$ri][$ci] = $cell;
                    for ($dc = 1; $dc < $cs; $dc++) {
                        $occupied[$ri][$ci + $dc] = ['dir' => 'h', 'colspan' => 1];
                    }
                    for ($dr = 1; $dr < $rs; $dr++) {
                        $occupied[$ri + $dr][$ci] = ['dir' => 'v', 'colspan' => $cs];
                        for ($dc = 1; $dc < $cs; $dc++) {
                            $occupied[$ri + $dr][$ci + $dc] = ['dir' => 'h', 'colspan' => 1];
                        }
                    }
                }
            }

            $rectRows = [];
            for ($ri = 0; $ri < $numRows; $ri++) {
                $rectCells = [];
                for ($ci = 0; $ci < $maxCols; $ci++) {
                    if (isset($activeMap[$ri][$ci])) {
                        $rectCells[] = $activeMap[$ri][$ci];
                    } elseif (isset($occupied[$ri][$ci])) {
                        $occ = $occupied[$ri][$ci];
                        $rectCells[] = [
                            'merged_skip' => true,
                            'merge_dir' => $occ['dir'],
                            'colspan' => $occ['colspan'],
                            'rowspan' => 1,
                            'paragraphs' => [],
                        ];
                    } else {
                        $rectCells[] = [
                            'colspan' => 1,
                            'rowspan' => 1,
                            'valign' => 'top',
                            'paragraphs' => [['runs' => [], 'align' => 'left', 'space_before_pt' => 0.0, 'space_after_pt' => 0.0]],
                        ];
                    }
                }
                $rectRowEntry = [
                    'is_header' => !empty($rowsOut[$ri]['is_header']),
                    'cells' => $rectCells,
                ];
                if (!empty($rowsOut[$ri]['split_row_continuation'])) {
                    $rectRowEntry['split_row_continuation'] = true;
                }
                $rectRows[] = $rectRowEntry;
            }
            $rowsOut = $rectRows;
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

        $out = [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'rich_table',
            'bordered' => $bordered,
            'col_widths_pct' => $colWidthsOut,
            'space_before_pt' => self::clampFloat($raw['space_before_pt'] ?? 0, 0.0, 60.0, 1),
            'space_after_pt' => self::clampFloat($raw['space_after_pt'] ?? 6, 0.0, 60.0, 1),
            'rows' => $rowsOut,
        ];
        if (isset($raw['auto_split_group']) && is_string($raw['auto_split_group'])) {
            $sg = preg_replace('/[^a-zA-Z0-9_\-]/', '', $raw['auto_split_group']) ?: '';
            if ($sg !== '') {
                $out['auto_split_group'] = mb_substr($sg, 0, 64, 'UTF-8');
            }
        }
        if (array_key_exists('auto_split_part', $raw) && is_numeric($raw['auto_split_part'])) {
            $out['auto_split_part'] = max(0, (int) $raw['auto_split_part']);
        }
        if (!empty($raw['auto_split_repeat_header'])) {
            $out['auto_split_repeat_header'] = true;
        }
        $bind = self::sanitizeBind($raw['bind'] ?? null);
        if ($bind !== null) {
            $out['bind'] = $bind;
            if ($bind === 'pegawai_table' && is_array($raw['pegawai_columns'] ?? null)) {
                $pCols = self::sanitizePegawaiColumns($raw['pegawai_columns']);
                if ($pCols !== []) {
                    $out['pegawai_columns'] = $pCols;
                }
            }
        }
        return $out;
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

        $out = [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'repeater_table',
            'source' => $source,
            'bordered' => $bordered,
            'show_header' => array_key_exists('show_header', $raw) ? !empty($raw['show_header']) : true,
            'columns' => $colsOut,
            'space_before_pt' => self::clampFloat($raw['space_before_pt'] ?? 0, 0.0, 60.0, 1),
            'space_after_pt' => self::clampFloat($raw['space_after_pt'] ?? 6, 0.0, 60.0, 1),
        ];
        $bind = self::sanitizeBind($raw['bind'] ?? null);
        if ($bind !== null) {
            $out['bind'] = $bind;
        }
        return $out;
    }

    /**
     * Sanitize page_break block with catchword (kata penyambung) & lampiran flags.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizePageBreak(array $raw): array
    {
        $catch = PengadaanTextRuns::stripInvisible(trim((string) ($raw['catchword'] ?? '')));
        $catch = str_replace(["\r", "\n"], ' ', $catch);
        $out = [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'page_break',
            'is_lampiran' => !empty($raw['is_lampiran']),
            'catchword' => mb_substr($catch, 0, 120, 'UTF-8'),
            'auto_catchword' => !empty($raw['auto_catchword']),
        ];
        if (!empty($raw['catchword_manual'])) {
            $out['catchword_manual'] = true;
        }
        return $out;
    }

    /**
     * Sanitize standalone QR signature slot block for Surat Dinas (ttd_mode = qr_esar).
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeTtdQrSlot(array $raw): array
    {
        $token = strtolower(trim((string) ($raw['token'] ?? '')));
        if (preg_match('/^[a-f0-9]{16,64}$/', $token) !== 1) {
            $token = '';
        }
        $align = strtolower(trim((string) ($raw['align'] ?? 'left')));
        if (!in_array($align, ['left', 'center', 'right'], true)) {
            $align = 'left';
        }
        $out = [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'ttd_qr_slot',
            'surat_dinas_id' => max(0, (int) ($raw['surat_dinas_id'] ?? 0)),
            'token' => $token,
            'indent_left_cm' => self::clampFloat($raw['indent_left_cm'] ?? 7.25, 0.0, 14.0, 2),
            'size_cm' => self::clampFloat($raw['size_cm'] ?? 2.1, 1.4, 3.5, 2),
            'align' => $align,
        ];
        $bind = self::sanitizeBind($raw['bind'] ?? null);
        if ($bind !== null) {
            $out['bind'] = $bind;
        }
        return $out;
    }

    /**
     * Sanitize 2x2 photo documentation grid block for Berita Acara (BAA).
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeDocFotoGrid(array $raw): array
    {
        $items = [];
        foreach (is_array($raw['items'] ?? null) ? $raw['items'] : [] as $it) {
            if (!is_array($it)) {
                continue;
            }
            $fn = basename(str_replace('\\', '/', trim((string) ($it['filename'] ?? ''))));
            if ($fn === '' || $fn === '.' || $fn === '..' || preg_match('/^[a-zA-Z0-9._\-]+$/', $fn) !== 1) {
                continue;
            }
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }
            $cap = mb_substr(PengadaanTextRuns::stripInvisible(trim((string) ($it['caption'] ?? ''))), 0, 200, 'UTF-8');
            $items[] = ['filename' => $fn, 'caption' => $cap];
            if (count($items) >= 8) {
                break;
            }
        }
        return [
            'id' => trim((string) ($raw['id'] ?? '')),
            'type' => 'doc_foto_grid',
            'title' => mb_substr(PengadaanTextRuns::stripInvisible(trim((string) ($raw['title'] ?? 'DOKUMENTASI'))), 0, 120, 'UTF-8'),
            'subtitle' => mb_substr(PengadaanTextRuns::stripInvisible(trim((string) ($raw['subtitle'] ?? ''))), 0, 180, 'UTF-8'),
            'surat_dinas_id' => max(0, (int) ($raw['surat_dinas_id'] ?? 0)),
            'items' => $items,
        ];
    }

    /**
     * Sanitize an ordered list of mixed v1/v2 document blocks cleanly.
     *
     * @param list<mixed> $blocks
     * @return list<array<string, mixed>>
     */
    public static function sanitizeBlocks(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            $type = strtolower(trim((string) ($b['type'] ?? '')));
            if ($type === '') {
                continue;
            }
            $out[] = match ($type) {
                'rich_paragraph' => self::sanitizeRichParagraph($b, true),
                'rich_table' => self::sanitizeRichTable($b),
                'repeater_table' => self::sanitizeRepeaterTable($b),
                'page_break' => self::sanitizePageBreak($b),
                'ttd_qr_slot' => self::sanitizeTtdQrSlot($b),
                'doc_foto_grid' => self::sanitizeDocFotoGrid($b),
                default => $b,
            };
        }
        return $out;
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
