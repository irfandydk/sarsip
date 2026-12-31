<?php
declare(strict_types=1);

/**
 * Native OOXML (.xlsx) workbook generator using PHP's built-in ZipArchive.
 * Zero Composer dependencies, zero solid background color fills, A4 print setup.
 */
final class SimpleXlsxBuilder
{
    private const MAX_SHEET_NAME_LEN = 31;

    /**
     * Named style index map matching buildStylesXml() cellXfs order.
     */
    private const STYLE_MAP = [
        'default' => 0,
        'title' => 1,
        'subtitle' => 2,
        'meta_label' => 3,
        'meta_value' => 4,
        'header' => 5,
        'header_left' => 6,
        'group' => 7,
        'group_center' => 8,
        'data' => 9,
        'data_center' => 10,
        'data_right' => 11,
        'data_bold' => 12,
        'data_bold_center' => 13,
        'data_italic_center' => 14,
        'data_int' => 15,
        'signer' => 16,
        'signer_bold' => 17,
        'signer_underline' => 18,
        'section_label' => 19,
        'data_num' => 20,
    ];

    /**
     * @var array<int, array{
     *   name: string,
     *   colWidths: array<int, float>,
     *   landscape: bool,
     *   paperSize: int,
     *   fitToWidth: int,
     *   fitToHeight: int,
     *   printTitles: ?string,
     *   autoFilter: ?string,
     *   merges: array<string, true>,
     *   rows: array<int, array{height: ?float, cells: array<int, array{v: mixed, s: int, t: 's'|'n'|'b'}>}>
     * }>
     */
    private array $sheets = [];

    /** @var array<string, true> Lowercase sheet names for uniqueness */
    private array $usedSheetNames = [];

    /** @var array<string, int> Shared string lookup */
    private array $sharedStringIndex = [];

    /** @var string[] Ordered unique shared strings */
    private array $sharedStrings = [];

    /** @var int Total shared string references across all sheets */
    private int $sharedStringCount = 0;

    /**
     * Add a worksheet and return its 0-based index.
     *
     * Options:
     * - colWidths: float[] (0-based list or 1-based column-indexed map)
     * - landscape: bool (default true)
     * - paperSize: int (default 9 = A4)
     * - fitToWidth: int (default 1)
     * - fitToHeight: int (default 0)
     * - printTitles: ?string (e.g. '$8:$9' or '8:9')
     * - merges: string[] (e.g. ['A1:H1'])
     *
     * @param array<string, mixed> $options
     */
    public function addSheet(string $name, array $options = []): int
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel (.xlsx).');
        }

        $safeName = $this->uniqueSheetName($name);

        $colWidths = [];
        if (isset($options['colWidths']) && is_array($options['colWidths'])) {
            $rawWidths = $options['colWidths'];
            if (array_is_list($rawWidths)) {
                foreach ($rawWidths as $i => $w) {
                    $colWidths[$i + 1] = max(2.0, (float) $w);
                }
            } else {
                foreach ($rawWidths as $k => $w) {
                    $colIdx = is_int($k) ? $k : self::colIndex((string) $k);
                    if ($colIdx >= 1) {
                        $colWidths[$colIdx] = max(2.0, (float) $w);
                    }
                }
            }
            ksort($colWidths);
        }

        $printTitles = null;
        if (isset($options['printTitles']) && is_string($options['printTitles']) && trim($options['printTitles']) !== '') {
            $printTitles = self::normalizePrintTitles($options['printTitles']);
        }

        $autoFilter = null;
        if (isset($options['autoFilter']) && is_string($options['autoFilter'])) {
            $af = strtoupper(trim($options['autoFilter']));
            if (preg_match('/^[A-Z]+\d+:[A-Z]+\d+$/', $af) === 1) {
                $autoFilter = $af;
            }
        }

        $sheetIdx = count($this->sheets);
        $this->sheets[] = [
            'name' => $safeName,
            'colWidths' => $colWidths,
            'landscape' => array_key_exists('landscape', $options) ? (bool) $options['landscape'] : true,
            'paperSize' => isset($options['paperSize']) ? max(1, (int) $options['paperSize']) : 9,
            'fitToWidth' => array_key_exists('fitToWidth', $options) ? max(0, (int) $options['fitToWidth']) : 1,
            'fitToHeight' => array_key_exists('fitToHeight', $options) ? max(0, (int) $options['fitToHeight']) : 0,
            'printTitles' => $printTitles,
            'autoFilter' => $autoFilter,
            'merges' => [],
            'rows' => [],
        ];

        if (isset($options['merges']) && is_array($options['merges'])) {
            foreach ($options['merges'] as $range) {
                if (is_string($range) && trim($range) !== '') {
                    $this->addMerge($sheetIdx, $range);
                }
            }
        }

        return $sheetIdx;
    }

    /**
     * Write a row (1-based). Each cell may be a scalar or ['v' => mixed, 's' => string, 't' => 's'|'n'].
     *
     * @param array<int|string, mixed> $cells
     */
    public function setRow(int $sheetIdx, int $row1Based, array $cells, ?float $height = null): void
    {
        if (!isset($this->sheets[$sheetIdx])) {
            throw new OutOfBoundsException("Worksheet index {$sheetIdx} tidak ditemukan.");
        }
        if ($row1Based < 1) {
            throw new InvalidArgumentException('Nomor baris harus >= 1.');
        }

        $isList = array_is_list($cells);
        $parsedCells = [];
        foreach ($cells as $key => $spec) {
            $colIdx = $isList
                ? ((int) $key + 1)
                : (is_int($key) ? $key : self::colIndex((string) $key));
            if ($colIdx < 1) {
                continue;
            }

            if (is_array($spec)) {
                $val = $spec['v'] ?? '';
                $styleName = isset($spec['s']) ? (string) $spec['s'] : 'default';
                $explicitType = isset($spec['t']) ? strtolower(trim((string) $spec['t'])) : null;
            } else {
                $val = $spec;
                $styleName = 'default';
                $explicitType = null;
            }

            $styleId = self::STYLE_MAP[$styleName] ?? 0;

            if ($val === null || (is_string($val) && $val === '')) {
                $parsedCells[$colIdx] = ['v' => '', 's' => $styleId, 't' => 'b'];
                continue;
            }

            if ($explicitType === 'n' && is_numeric($val) && is_finite((float) $val)) {
                $parsedCells[$colIdx] = ['v' => (float) $val == (int) $val && is_int($val) ? $val : (float) $val, 's' => $styleId, 't' => 'n'];
            } elseif ($explicitType === null && (is_int($val) || (is_float($val) && is_finite($val)))) {
                $parsedCells[$colIdx] = ['v' => $val, 's' => $styleId, 't' => 'n'];
            } else {
                $clean = self::sanitizeText((string) $val);
                if ($clean === '') {
                    $parsedCells[$colIdx] = ['v' => '', 's' => $styleId, 't' => 'b'];
                } else {
                    $safe = self::neutralizeFormula($clean);
                    $parsedCells[$colIdx] = ['v' => $this->registerSharedString($safe), 's' => $styleId, 't' => 's'];
                }
            }
        }
        ksort($parsedCells);

        $this->sheets[$sheetIdx]['rows'][$row1Based] = [
            'height' => ($height !== null && $height > 0) ? round($height, 2) : null,
            'cells' => $parsedCells,
        ];
    }

    /**
     * Add a cell merge range (e.g. 'A5:A7', 'A1:H1').
     */
    public function addMerge(int $sheetIdx, string $range): void
    {
        if (!isset($this->sheets[$sheetIdx])) {
            throw new OutOfBoundsException("Worksheet index {$sheetIdx} tidak ditemukan.");
        }
        $clean = strtoupper(trim($range));
        if (preg_match('/^[A-Z]+\d+:[A-Z]+\d+$/', $clean) !== 1) {
            throw new InvalidArgumentException("Rentang merge tidak valid: {$range}");
        }
        $this->sheets[$sheetIdx]['merges'][$clean] = true;
    }

    /**
     * Write the OOXML .xlsx archive to disk.
     */
    public function save(string $outputPath): void
    {
        if ($this->sheets === []) {
            throw new RuntimeException('Workbook harus memiliki minimal 1 worksheet.');
        }

        $dir = dirname($outputPath);
        if ($dir !== '' && $dir !== '.' && !is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException("Gagal membuat direktori keluaran: {$dir}");
        }

        $zip = new ZipArchive();
        $res = $zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($res !== true) {
            throw new RuntimeException("Gagal membuka arsip .xlsx untuk ditulis (kode {$res}): {$outputPath}");
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
            $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
            $zip->addFromString('xl/sharedStrings.xml', $this->buildSharedStringsXml());

            foreach ($this->sheets as $i => $sheet) {
                $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->buildSheetXml($sheet));
            }
        } catch (Throwable $e) {
            $zip->close();
            throw $e;
        }

        if ($zip->close() !== true) {
            throw new RuntimeException('Gagal menutup dan menulis berkas Excel (.xlsx): ' . $outputPath);
        }
    }

    /**
     * Save workbook to a temporary file and stream it as an HTTP attachment.
     */
    public function streamDownload(string $filename): void
    {
        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_xlsx_');
        if ($tmpBase === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara untuk ekspor Excel.');
        }
        $tmpPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        try {
            $this->save($tmpPath);
            $safeName = class_exists('SecurityHelper')
                ? SecurityHelper::sanitizeFilename($filename)
                : (preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?: 'export.xlsx');
            if (!str_ends_with(strtolower($safeName), '.xlsx')) {
                $safeName .= '.xlsx';
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $safeName . '"');
                header('Content-Length: ' . (string) filesize($tmpPath));
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('X-Content-Type-Options: nosniff');
            }
            readfile($tmpPath);
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Neutralize spreadsheet formula triggers in string cells (T3-02).
     * Leaves standalone '-' (empty placeholder) untouched while prefixing '=CMD...', '-1+1', '+...', '@...', etc.
     */
    public static function neutralizeFormula(string $value): string
    {
        if ($value === '' || $value === '-') {
            return $value;
        }
        if (preg_match('/^(?:[=+@\t\r]|-(?!$|\s*$))/', $value) === 1) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * Strip illegal XML 1.0 control characters and normalize line endings.
     */
    public static function sanitizeText(string $value): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $value);
        // Strip XML 1.0 disallowed control chars: 0x00-0x08, 0x0B, 0x0C, 0x0E-0x1F
        $stripped = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $normalized);
        if ($stripped !== '' && preg_match('//u', $stripped) !== 1) {
            $stripped = (string) @iconv('UTF-8', 'UTF-8//IGNORE', $stripped);
        }
        return $stripped;
    }

    public static function escapeXml(string $value): string
    {
        return htmlspecialchars(self::sanitizeText($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Convert 1-based column index (1 => 'A', 27 => 'AA').
     */
    public static function colLetter(int $col1Based): string
    {
        if ($col1Based < 1) {
            throw new InvalidArgumentException("Indeks kolom harus >= 1, diterima {$col1Based}.");
        }
        $letters = '';
        $n = $col1Based;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letters = chr(65 + $rem) . $letters;
            $n = intdiv($n - 1, 26);
        }
        return $letters;
    }

    /**
     * Convert Excel column letters to 1-based index ('A' => 1, 'AA' => 27).
     */
    public static function colIndex(string $letters): int
    {
        $clean = strtoupper(trim($letters));
        if (preg_match('/^[A-Z]+$/', $clean) !== 1) {
            return 0;
        }
        $idx = 0;
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $idx = ($idx * 26) + (ord($clean[$i]) - 64);
        }
        return $idx;
    }

    private function registerSharedString(string $cleanText): int
    {
        $this->sharedStringCount++;
        if (isset($this->sharedStringIndex[$cleanText])) {
            return $this->sharedStringIndex[$cleanText];
        }
        $id = count($this->sharedStrings);
        $this->sharedStrings[] = $cleanText;
        $this->sharedStringIndex[$cleanText] = $id;
        return $id;
    }

    private function uniqueSheetName(string $raw): string
    {
        $clean = self::sanitizeText($raw);
        $clean = trim((string) preg_replace('/[\\\\\/?*\[\]:]+/', ' ', $clean));
        $clean = trim((string) preg_replace('/\s+/', ' ', $clean));
        if ($clean === '') {
            $clean = 'Sheet';
        }
        $base = mb_substr($clean, 0, self::MAX_SHEET_NAME_LEN, 'UTF-8');
        $candidate = $base;
        $suffix = 2;
        while (isset($this->usedSheetNames[mb_strtolower($candidate, 'UTF-8')])) {
            $tag = ' ' . $suffix++;
            $candidate = mb_substr($base, 0, self::MAX_SHEET_NAME_LEN - strlen($tag), 'UTF-8') . $tag;
        }
        $this->usedSheetNames[mb_strtolower($candidate, 'UTF-8')] = true;
        return $candidate;
    }

    private static function normalizePrintTitles(string $raw): ?string
    {
        $t = trim($raw);
        if (preg_match('/^\$?(\d+):\$?(\d+)$/', $t, $m) === 1) {
            return '$' . $m[1] . ':$' . $m[2];
        }
        if (preg_match('/^\$?[A-Za-z]+:\$?[A-Za-z]+$/', $t) === 1) {
            return strtoupper($t);
        }
        return null;
    }

    private function buildContentTypesXml(): string
    {
        $overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>',
        ];
        foreach ($this->sheets as $i => $_) {
            $overrides[] = '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . implode('', $overrides)
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $sheetNodes = [];
        $definedNames = [];
        foreach ($this->sheets as $i => $sheet) {
            $nameEsc = self::escapeXml($sheet['name']);
            $sheetNodes[] = '<sheet name="' . $nameEsc . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
            if ($sheet['printTitles'] !== null) {
                $quotedSheet = "'" . str_replace("'", "''", $sheet['name']) . "'";
                $definedNames[] = '<definedName name="_xlnm.Print_Titles" localSheetId="' . $i . '">'
                    . self::escapeXml($quotedSheet . '!' . $sheet['printTitles'])
                    . '</definedName>';
            }
        }

        $definedNamesXml = $definedNames !== []
            ? '<definedNames>' . implode('', $definedNames) . '</definedNames>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . implode('', $sheetNodes) . '</sheets>'
            . $definedNamesXml
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        $rels = [];
        $count = count($this->sheets);
        for ($i = 0; $i < $count; $i++) {
            $rels[] = '<Relationship Id="rId' . ($i + 1) . '" '
                . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" '
                . 'Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $rels[] = '<Relationship Id="rId' . ($count + 1) . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" '
            . 'Target="styles.xml"/>';
        $rels[] = '<Relationship Id="rId' . ($count + 2) . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" '
            . 'Target="sharedStrings.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . implode('', $rels)
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        // Note: ZERO solid background fills — only required OOXML index 0 (none) and index 1 (gray125).
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="10"/><color rgb="FF000000"/><name val="Arial"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF000000"/><name val="Arial"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF000000"/><name val="Arial"/></font>'
            . '<font><i/><sz val="9"/><color rgb="FF000000"/><name val="Arial"/></font>'
            . '<font><b/><u/><sz val="10"/><color rgb="FF000000"/><name val="Arial"/></font>'
            . '</fonts>'
            . '<fills count="2">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF000000"/></left>'
            . '<right style="thin"><color rgb="FF000000"/></right>'
            . '<top style="thin"><color rgb="FF000000"/></top>'
            . '<bottom style="thin"><color rgb="FF000000"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            . '</cellStyleXfs>'
            . '<cellXfs count="21">'
            // 0: default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 1: title
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: subtitle
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 3: meta_label
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 4: meta_value
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 5: header
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 6: header_left
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 7: group (plain white bold, no fill)
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 8: group_center (plain white bold, no fill)
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 9: data
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            // 10: data_center
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
            // 11: data_right
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top" wrapText="1"/></xf>'
            // 12: data_bold
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            // 13: data_bold_center
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
            // 14: data_italic_center
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 15: data_int (#,##0)
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
            // 16: signer
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            // 17: signer_bold
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            // 18: signer_underline
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            // 19: section_label
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 20: data_num (0)
            . '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function buildSharedStringsXml(): string
    {
        $items = [];
        foreach ($this->sharedStrings as $str) {
            $needsPreserve = preg_match('/^\s|\s$|[\n\t]| {2}/', $str) === 1;
            $attr = $needsPreserve ? ' xml:space="preserve"' : '';
            $items[] = '<si><t' . $attr . '>' . self::escapeXml($str) . '</t></si>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'count="' . $this->sharedStringCount . '" uniqueCount="' . count($this->sharedStrings) . '">'
            . implode('', $items)
            . '</sst>';
    }

    /**
     * @param array<string, mixed> $sheet
     */
    private function buildSheetXml(array $sheet): string
    {
        $rows = $sheet['rows'];
        ksort($rows);

        $maxRow = 1;
        $maxCol = 1;
        foreach ($rows as $rIdx => $row) {
            if ($rIdx > $maxRow) {
                $maxRow = $rIdx;
            }
            foreach ($row['cells'] as $cIdx => $_) {
                if ($cIdx > $maxCol) {
                    $maxCol = $cIdx;
                }
            }
        }
        foreach (array_keys($sheet['merges']) as $ref) {
            if (preg_match('/:([A-Z]+)(\d+)$/', $ref, $m) === 1) {
                $mc = self::colIndex($m[1]);
                $mr = (int) $m[2];
                if ($mc > $maxCol) {
                    $maxCol = $mc;
                }
                if ($mr > $maxRow) {
                    $maxRow = $mr;
                }
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        // 1. sheetPr
        $fitActive = ($sheet['fitToWidth'] > 0 || $sheet['fitToHeight'] > 0);
        if ($fitActive) {
            $xml .= '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>';
        }

        // 2. dimension
        $xml .= '<dimension ref="A1:' . self::colLetter($maxCol) . $maxRow . '"/>';

        // 3. sheetViews
        $xml .= '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';

        // 4. sheetFormatPr
        $xml .= '<sheetFormatPr defaultRowHeight="15"/>';

        // 5. cols
        if ($sheet['colWidths'] !== []) {
            $xml .= '<cols>';
            foreach ($sheet['colWidths'] as $cIdx => $width) {
                $xml .= '<col min="' . $cIdx . '" max="' . $cIdx . '" width="' . number_format($width, 2, '.', '') . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        // 6. sheetData
        $xml .= '<sheetData>';
        foreach ($rows as $rIdx => $row) {
            $htAttr = $row['height'] !== null
                ? ' ht="' . number_format($row['height'], 2, '.', '') . '" customHeight="1"'
                : '';
            $xml .= '<row r="' . $rIdx . '"' . $htAttr . '>';
            foreach ($row['cells'] as $cIdx => $cell) {
                $ref = self::colLetter($cIdx) . $rIdx;
                $s = (int) $cell['s'];
                if ($cell['t'] === 's') {
                    $xml .= '<c r="' . $ref . '" s="' . $s . '" t="s"><v>' . (int) $cell['v'] . '</v></c>';
                } elseif ($cell['t'] === 'n') {
                    $xml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $cell['v'] . '</v></c>';
                } else {
                    $xml .= '<c r="' . $ref . '" s="' . $s . '"/>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        // 6b. autoFilter (OOXML requires autoFilter strictly after sheetData and before mergeCells)
        if (!empty($sheet['autoFilter']) && is_string($sheet['autoFilter'])) {
            $xml .= '<autoFilter ref="' . $sheet['autoFilter'] . '"/>';
        }

        // 7. mergeCells
        if ($sheet['merges'] !== []) {
            $xml .= '<mergeCells count="' . count($sheet['merges']) . '">';
            foreach (array_keys($sheet['merges']) as $ref) {
                $xml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        // 8. pageMargins (~10mm = 0.39in)
        $xml .= '<pageMargins left="0.39" right="0.39" top="0.4" bottom="0.4" header="0.2" footer="0.2"/>';

        // 9. pageSetup
        $orient = $sheet['landscape'] ? 'landscape' : 'portrait';
        $xml .= '<pageSetup paperSize="' . (int) $sheet['paperSize'] . '" '
            . 'orientation="' . $orient . '" '
            . 'fitToWidth="' . (int) $sheet['fitToWidth'] . '" '
            . 'fitToHeight="' . (int) $sheet['fitToHeight'] . '"/>';

        $xml .= '</worksheet>';
        return $xml;
    }
}
