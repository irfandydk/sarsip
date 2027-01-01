<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
foreach ([
    '/helpers/DocStyleHelper.php',
    '/helpers/PengadaanTextRuns.php',
    '/services/doc_template/TemplatePageStyle.php',
    '/services/doc_template/TemplateBlockNormalizer.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

/**
 * Deterministic OOXML (.docx) Importer — tanpa KOP, anti spasi/paragraf dobel.
 * Membaca word/document.xml, word/styles.xml, word/numbering.xml, word/theme/theme1.xml,
 * serta w:sectPr (ukuran kertas A4/F4, orientasi, margin 4 sisi dalam mm eksak).
 */
final class DocxOoxmlImporter
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const MAX_DOC_XML_BYTES = 10485760;  // 10 MB
    private const MAX_AUX_XML_BYTES = 5242880;   // 5 MB
    private const MAX_BLOCKS = 2500;
    private const MAX_TABLES = 250;
    private const TWIPS_PER_MM = 56.6929133858;
    private const TWIPS_PER_CM = 566.929133858;
    private const TWIPS_PER_PT = 20.0;

    /** @var array{major: string, minor: string} */
    private array $themeFonts = ['major' => '', 'minor' => ''];

    /** @var array<string, mixed> */
    private array $docDefaultsRPr = [];

    /** @var array<string, mixed> */
    private array $docDefaultsPPr = [];

    /** @var array<string, array<string, mixed>> */
    private array $styles = [];

    private string $defaultParaStyleId = '';

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $abstractNums = [];

    /** @var array<string, array{abstractNumId: string, overrides: array<int, int>}> */
    private array $numDefs = [];

    /** @var array<string, array<int, int>> */
    private array $numCounters = [];

    /** @var array<string, int> */
    private array $fontWeightTally = [];

    /** @var array<string, int> */
    private array $sizeWeightTally = [];

    /** @var array<string, int> */
    private array $lhWeightTally = [];

    private int $tableCount = 0;

    /**
     * @param array<string, mixed> $options ['use_kop' => bool]
     * @return array{page_style: array<string, mixed>, blocks: list<array<string, mixed>>, stats: array<string, mixed>}
     */
    public static function import(string $filePath, array $options = []): array
    {
        $self = new self();
        return $self->run($filePath, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return array{page_style: array<string, mixed>, blocks: list<array<string, mixed>>, stats: array<string, mixed>}
     */
    private function run(string $filePath, array $options): array
    {
        if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive/DOMDocument tidak tersedia untuk impor .docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('Berkas .docx tidak dapat dibuka (bukan arsip Word yang valid).');
        }

        try {
            $docXml = $this->readZipXml($zip, 'word/document.xml', self::MAX_DOC_XML_BYTES, true);
            $stylesXml = $this->readZipXml($zip, 'word/styles.xml', self::MAX_AUX_XML_BYTES, false);
            $numberingXml = $this->readZipXml($zip, 'word/numbering.xml', self::MAX_AUX_XML_BYTES, false);
            $themeXml = $this->readZipXml($zip, 'word/theme/theme1.xml', self::MAX_AUX_XML_BYTES, false);
        } finally {
            $zip->close();
        }

        if ($themeXml !== null) {
            $this->parseTheme($themeXml);
        }
        if ($stylesXml !== null) {
            $this->parseStyles($stylesXml);
        }
        if ($numberingXml !== null) {
            $this->parseNumbering($numberingXml);
        }

        $docDom = $this->loadXml($docXml, 'word/document.xml');
        $xp = new DOMXPath($docDom);
        $xp->registerNamespace('w', self::W_NS);

        $body = $xp->query('/w:document/w:body')->item(0);
        if (!$body instanceof DOMElement) {
            throw new InvalidArgumentException('Struktur w:body tidak ditemukan di dalam word/document.xml.');
        }

        $pageSetup = $this->parsePageSetup($xp, $body);
        $blocks = [];
        $seq = 1;
        $pageBreakCount = 0;

        if (!empty($options['use_kop'])) {
            $blocks[] = ['id' => 'kop_01', 'type' => 'kop'];
        }

        $pendingGapPt = 0.0;
        $hasContent = false;
        $prevParaMeta = null;

        foreach ($body->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->namespaceURI !== self::W_NS) {
                continue;
            }
            if (count($blocks) >= self::MAX_BLOCKS) {
                break;
            }

            if ($child->localName === 'p') {
                $parsed = $this->parseParagraph($xp, $child, true);

                if ($parsed['page_break_before'] && $hasContent) {
                    $blocks[] = ['id' => 'pb_' . $seq++, 'type' => 'page_break'];
                    $pageBreakCount++;
                    $pendingGapPt = 0.0;
                    $prevParaMeta = null;
                }

                // If paragraph had an explicit inline <w:br w:type="page"/>
                if ($parsed['is_empty']) {
                    if ($parsed['page_breaks_inside'] > 0 && $hasContent) {
                        $blocks[] = ['id' => 'pb_' . $seq++, 'type' => 'page_break'];
                        $pageBreakCount++;
                        $pendingGapPt = 0.0;
                        $prevParaMeta = null;
                        continue;
                    }
                    if (!$hasContent) {
                        // Trim leading empty paragraphs
                        continue;
                    }
                    $stepPt = min(14.0, round($parsed['eff_size_pt'] * $parsed['eff_line_height'], 1));
                    $pendingGapPt = min(36.0, $pendingGapPt + $stepPt);
                    continue;
                }

                // Flush inline page breaks by splitting paragraph runs at \x0C marker if any
                $segments = $this->splitParagraphOnPageBreak($parsed['block']);
                foreach ($segments as $segIdx => $segBlock) {
                    if ($segIdx > 0) {
                        $blocks[] = ['id' => 'pb_' . $seq++, 'type' => 'page_break'];
                        $pageBreakCount++;
                        $pendingGapPt = 0.0;
                        $prevParaMeta = null;
                    }

                    // Contextual spacing collapse: matching style_id with contextualSpacing=true
                    if (
                        $prevParaMeta !== null
                        && $pendingGapPt <= 0.0
                        && $parsed['style_id'] !== ''
                        && $parsed['style_id'] === $prevParaMeta['style_id']
                        && $parsed['contextual_spacing']
                        && $prevParaMeta['contextual_spacing']
                    ) {
                        $prevIdx = $prevParaMeta['block_index'];
                        if (isset($blocks[$prevIdx]) && ($blocks[$prevIdx]['type'] ?? '') === 'rich_paragraph') {
                            $blocks[$prevIdx]['space_after_pt'] = 0.0;
                        }
                        $segBlock['space_before_pt'] = 0.0;
                    }

                    if ($pendingGapPt > 0.0) {
                        $this->applyFoldedGap($blocks, $segBlock, $pendingGapPt);
                        $pendingGapPt = 0.0;
                    }

                    $segBlock['id'] = 'imp_p' . $seq++;
                    $segBlock['type'] = 'rich_paragraph';
                    $idx = count($blocks);
                    $blocks[] = $segBlock;
                    $hasContent = true;

                    $prevParaMeta = [
                        'style_id' => $parsed['style_id'],
                        'contextual_spacing' => $parsed['contextual_spacing'],
                        'block_index' => $idx,
                    ];
                }
            } elseif ($child->localName === 'tbl') {
                if ($this->tableCount >= self::MAX_TABLES) {
                    continue;
                }
                $tblBlock = $this->parseTable($xp, $child);
                if ($tblBlock === null) {
                    continue;
                }
                $this->tableCount++;
                if ($pendingGapPt > 0.0) {
                    $this->applyFoldedGap($blocks, $tblBlock, $pendingGapPt);
                    $pendingGapPt = 0.0;
                }
                $tblBlock['id'] = 'imp_t' . $seq++;
                $blocks[] = $tblBlock;
                $hasContent = true;
                $prevParaMeta = null;
            }
        }

        // Remove trailing page breaks if any
        while ($blocks !== [] && ($blocks[count($blocks) - 1]['type'] ?? '') === 'page_break') {
            array_pop($blocks);
            $pageBreakCount = max(0, $pageBreakCount - 1);
        }

        // Determine document dominant font, font size, and line height
        $normalResolved = $this->resolveStyle($this->defaultParaStyleId, 'paragraph');
        $docFont = $this->topWeightedKey($this->fontWeightTally)
            ?? ($normalResolved['rPr']['font'] ?? null)
            ?? 'Arial';
        $docSizeStr = $this->topWeightedKey($this->sizeWeightTally);
        $docSizePt = $docSizeStr !== null
            ? (float) $docSizeStr
            : (float) ($normalResolved['rPr']['size_pt'] ?? 11.0);
        $docSizePt = round(max(7.0, min(24.0, $docSizePt)) * 2) / 2;

        $docLhStr = $this->topWeightedKey($this->lhWeightTally);
        $docLh = $docLhStr !== null
            ? (float) $docLhStr
            : (float) ($normalResolved['pPr']['line_height'] ?? 1.15);
        $docLh = DocStyleHelper::sanitizeLineHeight($docLh, 1.15);

        $pageStyle = TemplatePageStyle::sanitize([
            'paper_size' => $pageSetup['paper_size'],
            'orientation' => $pageSetup['orientation'],
            'margins_mm' => $pageSetup['margins_mm'],
            'font_family' => $docFont,
            'font_size_pt' => $docSizePt,
            'line_height' => $docLh,
            'exact_spacing' => true,
            'has_explicit_style' => true,
        ]);

        // Strip redundant run-level font/size equal to document defaults so global font changes work cleanly later
        $paraCount = 0;
        foreach ($blocks as &$blk) {
            if (($blk['type'] ?? '') === 'rich_paragraph') {
                $paraCount++;
                $this->stripDefaultRunAttrs($blk['runs'], $pageStyle['font_family'], $pageStyle['font_size_pt']);
            } elseif (($blk['type'] ?? '') === 'rich_table') {
                foreach ($blk['rows'] as &$row) {
                    foreach ($row['cells'] as &$cell) {
                        if (!empty($cell['merged_skip'])) {
                            continue;
                        }
                        foreach ($cell['paragraphs'] as &$cp) {
                            $this->stripDefaultRunAttrs($cp['runs'], $pageStyle['font_family'], $pageStyle['font_size_pt']);
                        }
                        unset($cp);
                    }
                    unset($cell);
                }
                unset($row);
            }
        }
        unset($blk);

        return [
            'page_style' => $pageStyle,
            'blocks' => $blocks,
            'stats' => [
                'paragraphs' => $paraCount,
                'tables' => $this->tableCount,
                'page_breaks' => $pageBreakCount,
                'font' => $pageStyle['font_family'],
                'font_size_pt' => $pageStyle['font_size_pt'],
                'line_height' => $pageStyle['line_height'],
                'paper_size' => $pageStyle['paper_size'],
                'orientation' => $pageStyle['orientation'],
                'margins_mm' => $pageStyle['margins_mm'],
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @param array<string, mixed> $nextBlock
     */
    private function applyFoldedGap(array &$blocks, array &$nextBlock, float $gapPt): void
    {
        $gapPt = round(min(36.0, $gapPt), 1);
        if ($blocks !== []) {
            $lastIdx = count($blocks) - 1;
            $lastType = (string) ($blocks[$lastIdx]['type'] ?? '');
            if ($lastType === 'rich_paragraph' || $lastType === 'rich_table') {
                $curAfter = (float) ($blocks[$lastIdx]['space_after_pt'] ?? 0.0);
                $blocks[$lastIdx]['space_after_pt'] = round(min(120.0, $curAfter + $gapPt), 1);
                return;
            }
        }
        $curBefore = (float) ($nextBlock['space_before_pt'] ?? 0.0);
        $nextBlock['space_before_pt'] = round(min(120.0, $curBefore + $gapPt), 1);
    }

    /**
     * @param list<array<string, mixed>> $runs
     */
    private function stripDefaultRunAttrs(array &$runs, string $docFont, float $docSizePt): void
    {
        foreach ($runs as &$r) {
            if (isset($r['font']) && strcasecmp((string) $r['font'], $docFont) === 0) {
                unset($r['font']);
            }
            if (isset($r['size_pt']) && abs((float) $r['size_pt'] - $docSizePt) < 0.01) {
                unset($r['size_pt']);
            }
        }
        unset($r);
        $runs = TemplateBlockNormalizer::mergeAdjacentRuns($runs);
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array<string, mixed>>
     */
    private function splitParagraphOnPageBreak(array $block): array
    {
        $runs = is_array($block['runs'] ?? null) ? $block['runs'] : [];
        $hasMarker = false;
        foreach ($runs as $r) {
            if (str_contains((string) ($r['text'] ?? ''), "\x0C")) {
                $hasMarker = true;
                break;
            }
        }
        if (!$hasMarker) {
            return [$block];
        }

        $segments = [];
        $curRuns = [];
        foreach ($runs as $r) {
            $txt = (string) ($r['text'] ?? '');
            if (!str_contains($txt, "\x0C")) {
                $curRuns[] = $r;
                continue;
            }
            $parts = explode("\x0C", $txt);
            foreach ($parts as $pi => $part) {
                if ($pi > 0) {
                    if ($curRuns !== []) {
                        $seg = $block;
                        $seg['runs'] = TemplateBlockNormalizer::mergeAdjacentRuns($curRuns);
                        $segments[] = $seg;
                        $curRuns = [];
                    }
                }
                if ($part !== '') {
                    $nr = $r;
                    $nr['text'] = $part;
                    $curRuns[] = $nr;
                }
            }
        }
        if ($curRuns !== []) {
            $seg = $block;
            $seg['runs'] = TemplateBlockNormalizer::mergeAdjacentRuns($curRuns);
            $segments[] = $seg;
        }
        return $segments !== [] ? $segments : [$block];
    }

    private function readZipXml(ZipArchive $zip, string $entryName, int $maxBytes, bool $required): ?string
    {
        $stat = $zip->statName($entryName);
        if (!is_array($stat)) {
            if ($required) {
                throw new InvalidArgumentException("Struktur {$entryName} tidak ditemukan pada berkas .docx.");
            }
            return null;
        }
        $size = (int) ($stat['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            if ($required) {
                throw new InvalidArgumentException("Ukuran {$entryName} tidak valid atau melebihi batas keamanan.");
            }
            return null;
        }
        $xml = $zip->getFromName($entryName);
        if (!is_string($xml) || $xml === '') {
            if ($required) {
                throw new InvalidArgumentException("Isi {$entryName} kosong atau tidak terbaca.");
            }
            return null;
        }
        return $xml;
    }

    private function loadXml(string $xml, string $label): DOMDocument
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            throw new InvalidArgumentException("XML {$label} pada berkas .docx tidak valid.");
        }
        return $dom;
    }

    private function parseTheme(string $xml): void
    {
        $dom = $this->loadXml($xml, 'word/theme/theme1.xml');
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('a', self::A_NS);

        $major = $xp->query('//a:fontScheme/a:majorFont/a:latin/@typeface')->item(0);
        $minor = $xp->query('//a:fontScheme/a:minorFont/a:latin/@typeface')->item(0);
        $this->themeFonts['major'] = $major ? trim((string) $major->nodeValue) : '';
        $this->themeFonts['minor'] = $minor ? trim((string) $minor->nodeValue) : '';
    }

    private function parseStyles(string $xml): void
    {
        $dom = $this->loadXml($xml, 'word/styles.xml');
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', self::W_NS);

        $defRPrNode = $xp->query('/w:styles/w:docDefaults/w:rPrDefault/w:rPr')->item(0);
        if ($defRPrNode instanceof DOMElement) {
            $this->docDefaultsRPr = $this->extractRPr($xp, $defRPrNode);
        }
        $defPPrNode = $xp->query('/w:styles/w:docDefaults/w:pPrDefault/w:pPr')->item(0);
        if ($defPPrNode instanceof DOMElement) {
            $this->docDefaultsPPr = $this->extractPPr($xp, $defPPrNode);
        }

        $styleNodes = $xp->query('/w:styles/w:style');
        if ($styleNodes === false) {
            return;
        }
        foreach ($styleNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $id = $node->getAttributeNS(self::W_NS, 'styleId');
            if ($id === '') {
                $id = $node->getAttribute('w:styleId');
            }
            if ($id === '') {
                continue;
            }
            $type = $this->wAttr($node, 'type') ?? 'paragraph';
            $isDefault = $this->parseBoolAttr($this->wAttr($node, 'default'));

            $basedOnNode = $xp->query('./w:basedOn', $node)->item(0);
            $basedOn = $basedOnNode instanceof DOMElement ? ($this->wAttr($basedOnNode, 'val') ?? '') : '';

            $pPrNode = $xp->query('./w:pPr', $node)->item(0);
            $rPrNode = $xp->query('./w:rPr', $node)->item(0);
            $tblBordersNode = $xp->query('./w:tblPr/w:tblBorders', $node)->item(0);

            $nameNode = $xp->query('./w:name', $node)->item(0);
            $name = $nameNode instanceof DOMElement ? ($this->wAttr($nameNode, 'val') ?? '') : '';

            $this->styles[$id] = [
                'id' => $id,
                'type' => $type,
                'name' => $name,
                'basedOn' => $basedOn,
                'pPr' => $pPrNode instanceof DOMElement ? $this->extractPPr($xp, $pPrNode) : [],
                'rPr' => $rPrNode instanceof DOMElement ? $this->extractRPr($xp, $rPrNode) : [],
                'tblBorderMode' => $tblBordersNode instanceof DOMElement ? $this->classifyBordersNode($xp, $tblBordersNode) : null,
            ];

            if ($type === 'paragraph' && $isDefault === true) {
                $this->defaultParaStyleId = $id;
            }
        }
        if ($this->defaultParaStyleId === '' && isset($this->styles['Normal'])) {
            $this->defaultParaStyleId = 'Normal';
        }
    }

    /**
     * Resolve full inherited style chain (basedOn) with explicit-zero/false preservation.
     *
     * @return array{pPr: array<string, mixed>, rPr: array<string, mixed>, name: string, tblBorderMode: ?string}
     */
    private function resolveStyle(string $styleId, string $expectedType): array
    {
        $pPr = $expectedType === 'paragraph' ? $this->docDefaultsPPr : [];
        $rPr = $expectedType === 'paragraph' ? $this->docDefaultsRPr : [];
        $name = '';
        $tblBorderMode = null;

        if ($styleId === '' || !isset($this->styles[$styleId])) {
            return ['pPr' => $pPr, 'rPr' => $rPr, 'name' => $name, 'tblBorderMode' => $tblBorderMode];
        }

        // Collect chain from child to root (cycle guard, max 20)
        $chain = [];
        $visited = [];
        $cur = $styleId;
        while ($cur !== '' && isset($this->styles[$cur]) && !isset($visited[$cur]) && count($chain) < 20) {
            $visited[$cur] = true;
            $chain[] = $this->styles[$cur];
            $cur = (string) ($this->styles[$cur]['basedOn'] ?? '');
        }
        $chain = array_reverse($chain);

        foreach ($chain as $st) {
            $pPr = $this->mergeProps($pPr, $st['pPr'] ?? []);
            $rPr = $this->mergeProps($rPr, $st['rPr'] ?? []);
            if (($st['name'] ?? '') !== '') {
                $name = (string) $st['name'];
            }
            if (($st['tblBorderMode'] ?? null) !== null) {
                $tblBorderMode = (string) $st['tblBorderMode'];
            }
        }

        return ['pPr' => $pPr, 'rPr' => $rPr, 'name' => $name, 'tblBorderMode' => $tblBorderMode];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function mergeProps(array $base, array $override): array
    {
        foreach ($override as $k => $v) {
            // Preserve explicit 0, 0.0, false — only skip literal null.
            if ($v !== null) {
                $base[$k] = $v;
            }
        }
        return $base;
    }

    private function parseNumbering(string $xml): void
    {
        $dom = $this->loadXml($xml, 'word/numbering.xml');
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', self::W_NS);

        $absNodes = $xp->query('/w:numbering/w:abstractNum');
        if ($absNodes !== false) {
            foreach ($absNodes as $abs) {
                if (!$abs instanceof DOMElement) {
                    continue;
                }
                $absId = $this->wAttr($abs, 'abstractNumId') ?? '';
                if ($absId === '') {
                    continue;
                }
                $levels = [];
                $lvlNodes = $xp->query('./w:lvl', $abs);
                if ($lvlNodes !== false) {
                    foreach ($lvlNodes as $lvl) {
                        if (!$lvl instanceof DOMElement) {
                            continue;
                        }
                        $ilvl = (int) ($this->wAttr($lvl, 'ilvl') ?? 0);
                        $startNode = $xp->query('./w:start', $lvl)->item(0);
                        $fmtNode = $xp->query('./w:numFmt', $lvl)->item(0);
                        $txtNode = $xp->query('./w:lvlText', $lvl)->item(0);
                        $indNode = $xp->query('./w:pPr/w:ind', $lvl)->item(0);

                        $start = $startNode instanceof DOMElement ? (int) ($this->wAttr($startNode, 'val') ?? 1) : 1;
                        $numFmt = $fmtNode instanceof DOMElement ? ($this->wAttr($fmtNode, 'val') ?? 'decimal') : 'decimal';
                        $lvlText = $txtNode instanceof DOMElement ? ($this->wAttr($txtNode, 'val') ?? '%1.') : '%1.';
                        $indent = [];
                        if ($indNode instanceof DOMElement) {
                            $indent = $this->extractIndAttrs($indNode);
                        }
                        $levels[$ilvl] = [
                            'start' => max(0, $start),
                            'numFmt' => $numFmt,
                            'lvlText' => $lvlText,
                            'ind' => $indent,
                        ];
                    }
                }
                $this->abstractNums[$absId] = $levels;
            }
        }

        $numNodes = $xp->query('/w:numbering/w:num');
        if ($numNodes !== false) {
            foreach ($numNodes as $num) {
                if (!$num instanceof DOMElement) {
                    continue;
                }
                $numId = $this->wAttr($num, 'numId') ?? '';
                $absRef = $xp->query('./w:abstractNumId', $num)->item(0);
                $absId = $absRef instanceof DOMElement ? ($this->wAttr($absRef, 'val') ?? '') : '';
                if ($numId === '' || $absId === '') {
                    continue;
                }
                $overrides = [];
                $ovNodes = $xp->query('./w:lvlOverride', $num);
                if ($ovNodes !== false) {
                    foreach ($ovNodes as $ov) {
                        if (!$ov instanceof DOMElement) {
                            continue;
                        }
                        $ilvl = (int) ($this->wAttr($ov, 'ilvl') ?? 0);
                        $stOv = $xp->query('./w:startOverride', $ov)->item(0);
                        if ($stOv instanceof DOMElement) {
                            $val = $this->wAttr($stOv, 'val');
                            if ($val !== null && is_numeric($val)) {
                                $overrides[$ilvl] = max(0, (int) $val);
                            }
                        }
                    }
                }
                $this->numDefs[$numId] = [
                    'abstractNumId' => $absId,
                    'overrides' => $overrides,
                ];
            }
        }
    }

    /**
     * @return array{marker: string, ind: array<string, float>}
     */
    private function nextListMarker(string $numId, int $ilvl): array
    {
        if ($numId === '0' || !isset($this->numDefs[$numId])) {
            return ['marker' => '', 'ind' => []];
        }
        $def = $this->numDefs[$numId];
        $levels = $this->abstractNums[$def['abstractNumId']] ?? [];
        $lvlSpec = $levels[$ilvl] ?? null;
        if (!is_array($lvlSpec)) {
            return ['marker' => '', 'ind' => []];
        }

        if (!isset($this->numCounters[$numId])) {
            $this->numCounters[$numId] = [];
        }
        // Reset deeper levels when a higher level advances
        foreach (array_keys($this->numCounters[$numId]) as $existingLvl) {
            if ($existingLvl > $ilvl) {
                unset($this->numCounters[$numId][$existingLvl]);
            }
        }

        $startVal = $def['overrides'][$ilvl] ?? (int) ($lvlSpec['start'] ?? 1);
        if (!isset($this->numCounters[$numId][$ilvl])) {
            $this->numCounters[$numId][$ilvl] = $startVal;
        } else {
            $this->numCounters[$numId][$ilvl]++;
        }

        $fmt = strtolower((string) ($lvlSpec['numFmt'] ?? 'decimal'));
        if ($fmt === 'none') {
            return ['marker' => '', 'ind' => $lvlSpec['ind'] ?? []];
        }
        if ($fmt === 'bullet') {
            return ['marker' => '•', 'ind' => $lvlSpec['ind'] ?? []];
        }

        $lvlText = (string) ($lvlSpec['lvlText'] ?? ('%' . ($ilvl + 1) . '.'));
        $marker = preg_replace_callback('/%(\d+)/', function (array $m) use ($numId, $levels, $def): string {
            $idx = max(0, (int) $m[1] - 1);
            $spec = $levels[$idx] ?? ['numFmt' => 'decimal', 'start' => 1];
            $val = $this->numCounters[$numId][$idx] ?? ($def['overrides'][$idx] ?? (int) ($spec['start'] ?? 1));
            return $this->formatCounter($val, (string) ($spec['numFmt'] ?? 'decimal'));
        }, $lvlText) ?? '';

        return [
            'marker' => PengadaanTextRuns::stripInvisible(trim($marker)),
            'ind' => $lvlSpec['ind'] ?? [],
        ];
    }

    private function formatCounter(int $num, string $fmt): string
    {
        $n = max(1, $num);
        return match ($fmt) {
            'lowerLetter' => $this->toAlpha($n, false),
            'upperLetter' => $this->toAlpha($n, true),
            'lowerRoman' => strtolower($this->toRoman($n)),
            'upperRoman' => $this->toRoman($n),
            'decimalZero' => sprintf('%02d', $n),
            default => (string) $n,
        };
    }

    private function toAlpha(int $n, bool $upper): string
    {
        $res = '';
        while ($n > 0) {
            $n--;
            $res = chr(($upper ? 65 : 97) + ($n % 26)) . $res;
            $n = intdiv($n, 26);
        }
        return $res;
    }

    private function toRoman(int $num): string
    {
        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $res = '';
        foreach ($map as $val => $sym) {
            while ($num >= $val) {
                $res .= $sym;
                $num -= $val;
            }
        }
        return $res;
    }

    /**
     * @return array{paper_size: string, orientation: string, margins_mm: array<string, float>}
     */
    private function parsePageSetup(DOMXPath $xp, DOMElement $body): array
    {
        $sectPr = $xp->query('./w:sectPr', $body)->item(0);
        if (!$sectPr instanceof DOMElement) {
            $all = $xp->query('.//w:sectPr', $body);
            if ($all !== false && $all->length > 0) {
                $sectPr = $all->item($all->length - 1);
            }
        }

        $paperSize = 'A4';
        $orientation = 'portrait';
        $margins = ['top' => 20.0, 'right' => 20.0, 'bottom' => 20.0, 'left' => 25.0];

        if ($sectPr instanceof DOMElement) {
            $pgSz = $xp->query('./w:pgSz', $sectPr)->item(0);
            if ($pgSz instanceof DOMElement) {
                $wTw = (float) ($this->wAttr($pgSz, 'w') ?? 11906);
                $hTw = (float) ($this->wAttr($pgSz, 'h') ?? 16838);
                $orientAttr = strtolower((string) ($this->wAttr($pgSz, 'orient') ?? ''));
                $wMm = $wTw / self::TWIPS_PER_MM;
                $hMm = $hTw / self::TWIPS_PER_MM;
                if ($orientAttr === 'landscape' || $wMm > $hMm + 5.0) {
                    $orientation = 'landscape';
                }
                $longEdge = max($wMm, $hMm);
                if ($longEdge >= 318.0 && $longEdge <= 342.0) {
                    $paperSize = 'F4';
                }
            }

            $pgMar = $xp->query('./w:pgMar', $sectPr)->item(0);
            if ($pgMar instanceof DOMElement) {
                foreach (['top', 'right', 'bottom', 'left'] as $side) {
                    $raw = $this->wAttr($pgMar, $side);
                    if ($raw !== null && is_numeric($raw)) {
                        $mm = ((float) $raw) / self::TWIPS_PER_MM;
                        $margins[$side] = round(max(5.0, min(60.0, $mm)) * 2) / 2;
                    }
                }
            }
        }

        return [
            'paper_size' => $paperSize,
            'orientation' => $orientation,
            'margins_mm' => $margins,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPPr(DOMXPath $xp, DOMElement $pPrNode): array
    {
        $out = [];

        $pStyleNode = $xp->query('./w:pStyle', $pPrNode)->item(0);
        if ($pStyleNode instanceof DOMElement) {
            $sid = $this->wAttr($pStyleNode, 'val');
            if ($sid !== null && $sid !== '') {
                $out['style_id'] = $sid;
            }
        }

        $jcNode = $xp->query('./w:jc', $pPrNode)->item(0);
        if ($jcNode instanceof DOMElement) {
            $jc = strtolower((string) ($this->wAttr($jcNode, 'val') ?? ''));
            $alignMap = [
                'left' => 'left',
                'start' => 'left',
                'center' => 'center',
                'right' => 'right',
                'end' => 'right',
                'both' => 'justify',
                'distribute' => 'justify',
            ];
            if (isset($alignMap[$jc])) {
                $out['align'] = $alignMap[$jc];
            }
        }

        $spNode = $xp->query('./w:spacing', $pPrNode)->item(0);
        if ($spNode instanceof DOMElement) {
            $before = $this->wAttr($spNode, 'before');
            if ($before !== null && is_numeric($before)) {
                $out['space_before_pt'] = round(max(0.0, ((float) $before) / self::TWIPS_PER_PT), 1);
            }
            $after = $this->wAttr($spNode, 'after');
            if ($after !== null && is_numeric($after)) {
                $out['space_after_pt'] = round(max(0.0, ((float) $after) / self::TWIPS_PER_PT), 1);
            }
            $line = $this->wAttr($spNode, 'line');
            $lineRule = strtolower((string) ($this->wAttr($spNode, 'lineRule') ?? 'auto'));
            if ($line !== null && is_numeric($line) && (float) $line > 0) {
                $lineVal = (float) $line;
                if ($lineRule === 'exact' || $lineRule === 'atleast') {
                    $out['line_height_pt'] = round($lineVal / self::TWIPS_PER_PT, 1);
                    $out['line_rule'] = $lineRule;
                } else {
                    $out['line_height'] = DocStyleHelper::sanitizeLineHeight($lineVal / 240.0, 1.15);
                    $out['line_rule'] = 'auto';
                }
            }
        }

        $indNode = $xp->query('./w:ind', $pPrNode)->item(0);
        if ($indNode instanceof DOMElement) {
            foreach ($this->extractIndAttrs($indNode) as $ik => $iv) {
                $out[$ik] = $iv;
            }
        }

        $numPrNode = $xp->query('./w:numPr', $pPrNode)->item(0);
        if ($numPrNode instanceof DOMElement) {
            $numIdNode = $xp->query('./w:numId', $numPrNode)->item(0);
            $ilvlNode = $xp->query('./w:ilvl', $numPrNode)->item(0);
            if ($numIdNode instanceof DOMElement) {
                $nid = $this->wAttr($numIdNode, 'val');
                if ($nid !== null && $nid !== '') {
                    $out['numId'] = $nid;
                    $out['ilvl'] = $ilvlNode instanceof DOMElement ? max(0, (int) ($this->wAttr($ilvlNode, 'val') ?? 0)) : 0;
                }
            }
        }

        $csNode = $xp->query('./w:contextualSpacing', $pPrNode)->item(0);
        if ($csNode instanceof DOMElement) {
            $b = $this->parseBoolAttr($this->wAttr($csNode, 'val'));
            $out['contextual_spacing'] = $b ?? true;
        }

        $knNode = $xp->query('./w:keepNext', $pPrNode)->item(0);
        if ($knNode instanceof DOMElement) {
            $b = $this->parseBoolAttr($this->wAttr($knNode, 'val'));
            $out['keep_next'] = $b ?? true;
        }

        $pbbNode = $xp->query('./w:pageBreakBefore', $pPrNode)->item(0);
        if ($pbbNode instanceof DOMElement) {
            $b = $this->parseBoolAttr($this->wAttr($pbbNode, 'val'));
            $out['page_break_before'] = $b ?? true;
        }

        return $out;
    }

    /**
     * @return array<string, float>
     */
    private function extractIndAttrs(DOMElement $indNode): array
    {
        $out = [];
        $left = $this->wAttr($indNode, 'left') ?? $this->wAttr($indNode, 'start');
        if ($left !== null && is_numeric($left)) {
            $out['indent_left_cm'] = round(max(0.0, ((float) $left) / self::TWIPS_PER_CM), 2);
        }
        $right = $this->wAttr($indNode, 'right') ?? $this->wAttr($indNode, 'end');
        if ($right !== null && is_numeric($right)) {
            $out['indent_right_cm'] = round(max(0.0, ((float) $right) / self::TWIPS_PER_CM), 2);
        }
        $hanging = $this->wAttr($indNode, 'hanging');
        if ($hanging !== null && is_numeric($hanging) && (float) $hanging > 0) {
            $out['hanging_cm'] = round(((float) $hanging) / self::TWIPS_PER_CM, 2);
            $out['first_line_cm'] = 0.0;
        } else {
            $firstLine = $this->wAttr($indNode, 'firstLine');
            if ($firstLine !== null && is_numeric($firstLine)) {
                $out['first_line_cm'] = round(((float) $firstLine) / self::TWIPS_PER_CM, 2);
            }
        }
        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function extractRPr(DOMXPath $xp, DOMElement $rPrNode): array
    {
        $out = [];

        $rStyleNode = $xp->query('./w:rStyle', $rPrNode)->item(0);
        if ($rStyleNode instanceof DOMElement) {
            $rs = $this->wAttr($rStyleNode, 'val');
            if ($rs !== null && $rs !== '') {
                $out['r_style_id'] = $rs;
            }
        }

        $rFonts = $xp->query('./w:rFonts', $rPrNode)->item(0);
        if ($rFonts instanceof DOMElement) {
            $font = $this->resolveFontFromElement($rFonts);
            if ($font !== null && $font !== '') {
                $out['font'] = DocStyleHelper::sanitizeCustomFontName($font);
            }
        }

        $szNode = $xp->query('./w:sz', $rPrNode)->item(0);
        if ($szNode instanceof DOMElement) {
            $halfPt = $this->wAttr($szNode, 'val');
            if ($halfPt !== null && is_numeric($halfPt) && (float) $halfPt > 0) {
                $out['size_pt'] = round(max(6.0, min(72.0, ((float) $halfPt) / 2.0)) * 2) / 2;
            }
        }

        $bNode = $xp->query('./w:b', $rPrNode)->item(0);
        if ($bNode instanceof DOMElement) {
            $b = $this->parseBoolAttr($this->wAttr($bNode, 'val'));
            $out['bold'] = $b ?? true;
        }

        $iNode = $xp->query('./w:i', $rPrNode)->item(0);
        if ($iNode instanceof DOMElement) {
            $i = $this->parseBoolAttr($this->wAttr($iNode, 'val'));
            $out['italic'] = $i ?? true;
        }

        $uNode = $xp->query('./w:u', $rPrNode)->item(0);
        if ($uNode instanceof DOMElement) {
            $uVal = strtolower((string) ($this->wAttr($uNode, 'val') ?? 'single'));
            $out['underline'] = !in_array($uVal, ['none', '0', 'false', 'off'], true);
        }

        return $out;
    }

    private function resolveFontFromElement(DOMElement $rFonts): ?string
    {
        $ascii = trim((string) ($this->wAttr($rFonts, 'ascii') ?? ''));
        if ($ascii !== '') {
            return $ascii;
        }
        $hAnsi = trim((string) ($this->wAttr($rFonts, 'hAnsi') ?? ''));
        if ($hAnsi !== '') {
            return $hAnsi;
        }
        $asciiTheme = strtolower(trim((string) ($this->wAttr($rFonts, 'asciiTheme') ?? '')));
        $hAnsiTheme = strtolower(trim((string) ($this->wAttr($rFonts, 'hAnsiTheme') ?? '')));
        $theme = $asciiTheme !== '' ? $asciiTheme : $hAnsiTheme;
        if ($theme !== '') {
            if (str_contains($theme, 'major') && $this->themeFonts['major'] !== '') {
                return $this->themeFonts['major'];
            }
            if (str_contains($theme, 'minor') && $this->themeFonts['minor'] !== '') {
                return $this->themeFonts['minor'];
            }
        }
        $cs = trim((string) ($this->wAttr($rFonts, 'cs') ?? ''));
        return $cs !== '' ? $cs : null;
    }

    /**
     * @return array{block: array<string, mixed>, is_empty: bool, page_break_before: bool, page_breaks_inside: int, style_id: string, contextual_spacing: bool, eff_size_pt: float, eff_line_height: float}
     */
    private function parseParagraph(DOMXPath $xp, DOMElement $pEl, bool $trackDominant): array
    {
        $directPPr = [];
        $pPrNode = $xp->query('./w:pPr', $pEl)->item(0);
        if ($pPrNode instanceof DOMElement) {
            $directPPr = $this->extractPPr($xp, $pPrNode);
        }

        $styleId = (string) ($directPPr['style_id'] ?? $this->defaultParaStyleId);
        $resolvedStyle = $this->resolveStyle($styleId, 'paragraph');
        $pPr = $this->mergeProps($resolvedStyle['pPr'], $directPPr);
        $baseRPr = $resolvedStyle['rPr'];

        // Merge paragraph-level rPr defaults (w:pPr/w:rPr) if present
        if ($pPrNode instanceof DOMElement) {
            $pMarkRPrNode = $xp->query('./w:rPr', $pPrNode)->item(0);
            if ($pMarkRPrNode instanceof DOMElement) {
                $baseRPr = $this->mergeProps($baseRPr, $this->extractRPr($xp, $pMarkRPrNode));
            }
        }

        $effSize = (float) ($baseRPr['size_pt'] ?? 11.0);
        $effLh = isset($pPr['line_height'])
            ? (float) $pPr['line_height']
            : (isset($pPr['line_height_pt'])
                ? DocStyleHelper::sanitizeLineHeight(((float) $pPr['line_height_pt']) / max(7.0, $effSize), 1.15)
                : 1.15);

        $runs = [];
        $pageBreaksInside = 0;
        $this->collectRunsFromChildren($xp, $pEl, $baseRPr, $runs, $pageBreaksInside);
        $runs = TemplateBlockNormalizer::mergeAdjacentRuns($runs);

        $plainCheck = PengadaanTextRuns::stripInvisible(TemplateBlockNormalizer::runsPlainText($runs));
        $plainNoPb = str_replace(["\x0C", "\u{00A0}", " ", "\t", "\n", "\r"], '', $plainCheck);
        $isEmpty = ($plainNoPb === '');

        if (!$isEmpty && $trackDominant) {
            foreach ($runs as $rn) {
                $len = mb_strlen(str_replace("\x0C", '', (string) ($rn['text'] ?? '')), 'UTF-8');
                if ($len <= 0) {
                    continue;
                }
                if (isset($rn['font'])) {
                    $fk = (string) $rn['font'];
                    $this->fontWeightTally[$fk] = ($this->fontWeightTally[$fk] ?? 0) + $len;
                }
                if (isset($rn['size_pt'])) {
                    $sk = (string) $rn['size_pt'];
                    $this->sizeWeightTally[$sk] = ($this->sizeWeightTally[$sk] ?? 0) + $len;
                }
            }
            $lk = (string) $effLh;
            $this->lhWeightTally[$lk] = ($this->lhWeightTally[$lk] ?? 0) + max(1, mb_strlen($plainNoPb, 'UTF-8'));
        }

        $listMarker = '';
        $numInd = [];
        if (!$isEmpty && isset($pPr['numId']) && (string) $pPr['numId'] !== '0') {
            $listData = $this->nextListMarker((string) $pPr['numId'], (int) ($pPr['ilvl'] ?? 0));
            $listMarker = $listData['marker'];
            $numInd = $listData['ind'];
        }

        $indentLeft = $directPPr['indent_left_cm'] ?? $pPr['indent_left_cm'] ?? $numInd['indent_left_cm'] ?? 0.0;
        $indentRight = $pPr['indent_right_cm'] ?? 0.0;
        $firstLine = $directPPr['first_line_cm'] ?? $pPr['first_line_cm'] ?? $numInd['first_line_cm'] ?? 0.0;
        $hanging = $directPPr['hanging_cm'] ?? $pPr['hanging_cm'] ?? $numInd['hanging_cm'] ?? 0.0;

        $block = [
            'runs' => $runs,
            'align' => (string) ($pPr['align'] ?? 'left'),
            'space_before_pt' => (float) ($pPr['space_before_pt'] ?? 0.0),
            'space_after_pt' => (float) ($pPr['space_after_pt'] ?? 0.0),
            'line_height' => $effLh,
        ];
        if (isset($pPr['line_height_pt']) && (float) $pPr['line_height_pt'] > 0) {
            $block['line_height_pt'] = (float) $pPr['line_height_pt'];
        }
        if ($indentLeft > 0) {
            $block['indent_left_cm'] = (float) $indentLeft;
        }
        if ($indentRight > 0) {
            $block['indent_right_cm'] = (float) $indentRight;
        }
        if ($hanging > 0) {
            $block['hanging_cm'] = (float) $hanging;
        } elseif (abs((float) $firstLine) > 0.001) {
            $block['first_line_cm'] = (float) $firstLine;
        }
        if ($listMarker !== '') {
            $block['list_marker'] = $listMarker;
        }
        if (!empty($pPr['keep_next'])) {
            $block['keep_next'] = true;
        }

        // Heading detection for assistive metadata (never overrides exact style)
        $styleName = strtolower($resolvedStyle['name']);
        if (preg_match('/^(title|heading\s*([1-4]))$/i', $styleName, $hm) === 1) {
            $block['heading_level'] = isset($hm[2]) ? (int) $hm[2] : 1;
        }

        return [
            'block' => $block,
            'is_empty' => $isEmpty,
            'page_break_before' => !empty($pPr['page_break_before']),
            'page_breaks_inside' => $pageBreaksInside,
            'style_id' => $styleId,
            'contextual_spacing' => !empty($pPr['contextual_spacing']),
            'eff_size_pt' => $effSize,
            'eff_line_height' => $effLh,
        ];
    }

    /**
     * Traverse paragraph content skipping w:pPr, w:del, w:instrText, w:fldData.
     *
     * @param array<string, mixed> $baseRPr
     * @param list<array<string, mixed>> $runs
     */
    private function collectRunsFromChildren(
        DOMXPath $xp,
        DOMElement $parent,
        array $baseRPr,
        array &$runs,
        int &$pageBreaksInside
    ): void {
        foreach ($parent->childNodes as $node) {
            if (!$node instanceof DOMElement || $node->namespaceURI !== self::W_NS) {
                continue;
            }
            $name = $node->localName;
            if (in_array($name, ['pPr', 'del', 'moveFrom', 'bookmarkStart', 'bookmarkEnd', 'proofErr', 'commentRangeStart', 'commentRangeEnd'], true)) {
                continue;
            }
            if (in_array($name, ['hyperlink', 'ins', 'smartTag', 'fldSimple', 'moveTo'], true)) {
                $this->collectRunsFromChildren($xp, $node, $baseRPr, $runs, $pageBreaksInside);
                continue;
            }
            if ($name === 'sdt') {
                $content = $xp->query('./w:sdtContent', $node)->item(0);
                if ($content instanceof DOMElement) {
                    $this->collectRunsFromChildren($xp, $content, $baseRPr, $runs, $pageBreaksInside);
                }
                continue;
            }
            if ($name !== 'r') {
                continue;
            }

            $runRPrNode = $xp->query('./w:rPr', $node)->item(0);
            $directRPr = $runRPrNode instanceof DOMElement ? $this->extractRPr($xp, $runRPrNode) : [];
            $rPr = $baseRPr;
            if (isset($directRPr['r_style_id'])) {
                $charStyle = $this->resolveStyle((string) $directRPr['r_style_id'], 'character');
                $rPr = $this->mergeProps($rPr, $charStyle['rPr']);
            }
            $rPr = $this->mergeProps($rPr, $directRPr);

            $textBuf = '';
            $inFieldInstr = false;
            foreach ($node->childNodes as $rc) {
                if (!$rc instanceof DOMElement || $rc->namespaceURI !== self::W_NS) {
                    continue;
                }
                $rName = $rc->localName;
                if ($rName === 'fldChar') {
                    $ft = strtolower((string) ($this->wAttr($rc, 'fldCharType') ?? ''));
                    if ($ft === 'begin') {
                        $inFieldInstr = true;
                    } elseif ($ft === 'separate' || $ft === 'end') {
                        $inFieldInstr = false;
                    }
                    continue;
                }
                if ($inFieldInstr || in_array($rName, ['instrText', 'fldData', 'delText', 'delInstrText', 'rPr', 'lastRenderedPageBreak'], true)) {
                    continue;
                }
                if ($rName === 't') {
                    $textBuf .= $rc->textContent;
                } elseif ($rName === 'tab') {
                    $textBuf .= "\t";
                } elseif ($rName === 'cr') {
                    $textBuf .= "\n";
                } elseif ($rName === 'br') {
                    $brType = strtolower((string) ($this->wAttr($rc, 'type') ?? ''));
                    if ($brType === 'page') {
                        $textBuf .= "\x0C";
                        $pageBreaksInside++;
                    } else {
                        $textBuf .= "\n";
                    }
                } elseif ($rName === 'noBreakHyphen') {
                    $textBuf .= '-';
                }
            }

            $cleanTxt = PengadaanTextRuns::stripInvisible($textBuf);
            if ($cleanTxt === '') {
                continue;
            }
            $entry = [
                'text' => $cleanTxt,
                'bold' => !empty($rPr['bold']),
                'italic' => !empty($rPr['italic']),
                'underline' => !empty($rPr['underline']),
            ];
            if (isset($rPr['font']) && is_string($rPr['font']) && $rPr['font'] !== '') {
                $entry['font'] = $rPr['font'];
            }
            if (isset($rPr['size_pt']) && is_numeric($rPr['size_pt'])) {
                $entry['size_pt'] = (float) $rPr['size_pt'];
            }
            $runs[] = $entry;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseTable(DOMXPath $xp, DOMElement $tblEl): ?array
    {
        $tblPr = $xp->query('./w:tblPr', $tblEl)->item(0);
        $borderMode = null;
        if ($tblPr instanceof DOMElement) {
            $tblBorders = $xp->query('./w:tblBorders', $tblPr)->item(0);
            if ($tblBorders instanceof DOMElement) {
                $borderMode = $this->classifyBordersNode($xp, $tblBorders);
            }
            if ($borderMode === null) {
                $tsNode = $xp->query('./w:tblStyle', $tblPr)->item(0);
                if ($tsNode instanceof DOMElement) {
                    $tsId = $this->wAttr($tsNode, 'val') ?? '';
                    if ($tsId !== '') {
                        $resolvedTs = $this->resolveStyle($tsId, 'table');
                        $borderMode = $resolvedTs['tblBorderMode'];
                    }
                }
            }
        }

        // Column widths from w:tblGrid/w:gridCol
        $gridWidths = [];
        $gridCols = $xp->query('./w:tblGrid/w:gridCol', $tblEl);
        if ($gridCols !== false) {
            foreach ($gridCols as $gc) {
                if ($gc instanceof DOMElement) {
                    $gw = $this->wAttr($gc, 'w');
                    $gridWidths[] = ($gw !== null && is_numeric($gw) && (float) $gw > 0) ? (float) $gw : 1000.0;
                }
            }
        }

        $trNodes = $xp->query('./w:tr', $tblEl);
        if ($trNodes === false || $trNodes->length === 0) {
            return null;
        }

        $rows = [];
        $hasCellBorders = false;
        $hasVisibleCellBorder = false;
        $activeVMerge = []; // logicalCol => ['row_idx' => int, 'cell_idx' => int]
        $maxCols = 0;

        foreach ($trNodes as $trIdx => $tr) {
            if (!$tr instanceof DOMElement) {
                continue;
            }
            $isHeader = ($xp->query('./w:trPr/w:tblHeader', $tr)->length > 0);
            $tcNodes = $xp->query('./w:tc', $tr);
            if ($tcNodes === false) {
                continue;
            }
            $cellsOut = [];
            $logicalCol = 0;
            $fallbackWidths = [];

            foreach ($tcNodes as $tc) {
                if (!$tc instanceof DOMElement) {
                    continue;
                }
                $tcPr = $xp->query('./w:tcPr', $tc)->item(0);
                $colspan = 1;
                $vMergeVal = null;
                $valign = 'top';
                $cellBorders = null;

                if ($tcPr instanceof DOMElement) {
                    $gsNode = $xp->query('./w:gridSpan', $tcPr)->item(0);
                    if ($gsNode instanceof DOMElement) {
                        $colspan = max(1, (int) ($this->wAttr($gsNode, 'val') ?? 1));
                    }
                    $vmNode = $xp->query('./w:vMerge', $tcPr)->item(0);
                    if ($vmNode instanceof DOMElement) {
                        $vMergeVal = strtolower((string) ($this->wAttr($vmNode, 'val') ?? 'continue'));
                    }
                    $vaNode = $xp->query('./w:vAlign', $tcPr)->item(0);
                    if ($vaNode instanceof DOMElement) {
                        $va = strtolower((string) ($this->wAttr($vaNode, 'val') ?? 'top'));
                        $valign = in_array($va, ['center', 'bottom'], true) ? $va : 'top';
                    }
                    $tcWNode = $xp->query('./w:tcW', $tcPr)->item(0);
                    if ($tcWNode instanceof DOMElement && $trIdx === 0 && $gridWidths === []) {
                        $wRaw = (float) ($this->wAttr($tcWNode, 'w') ?? 0);
                        $wType = strtolower((string) ($this->wAttr($tcWNode, 'type') ?? 'dxa'));
                        if ($wRaw > 0 && $wType !== 'auto') {
                            $per = $wRaw / $colspan;
                            for ($k = 0; $k < $colspan; $k++) {
                                $fallbackWidths[] = $per;
                            }
                        }
                    }
                    $cbNode = $xp->query('./w:tcBorders', $tcPr)->item(0);
                    if ($cbNode instanceof DOMElement) {
                        $hasCellBorders = true;
                        $cellBorders = [];
                        foreach (['top', 'right', 'bottom', 'left'] as $side) {
                            $sEl = $xp->query('./w:' . $side, $cbNode)->item(0);
                            if ($sEl instanceof DOMElement) {
                                $bVal = strtolower((string) ($this->wAttr($sEl, 'val') ?? ''));
                                $visible = ($bVal !== '' && $bVal !== 'none' && $bVal !== 'nil');
                                $cellBorders[$side] = $visible;
                                if ($visible) {
                                    $hasVisibleCellBorder = true;
                                }
                            }
                        }
                        if ($cellBorders === []) {
                            $cellBorders = null;
                        }
                    }
                }

                // Handle vertical merge continuation
                if ($vMergeVal === 'continue' && isset($activeVMerge[$logicalCol])) {
                    $origin = $activeVMerge[$logicalCol];
                    $rows[$origin['row_idx']]['cells'][$origin['cell_idx']]['rowspan']++;
                    $cellsOut[] = ['merged_skip' => true, 'colspan' => $colspan, 'rowspan' => 1, 'paragraphs' => []];
                    $logicalCol += $colspan;
                    continue;
                }

                $parasOut = [];
                $pChildren = $xp->query('./w:p', $tc);
                if ($pChildren !== false) {
                    foreach ($pChildren as $cp) {
                        if (!$cp instanceof DOMElement) {
                            continue;
                        }
                        $pp = $this->parseParagraph($xp, $cp, false);
                        $parasOut[] = [
                            'data' => $pp['block'],
                            'is_empty' => $pp['is_empty'],
                        ];
                    }
                }
                // Trim leading/trailing empty paragraphs inside table cells (prevents bloated row heights)
                while ($parasOut !== [] && $parasOut[0]['is_empty']) {
                    array_shift($parasOut);
                }
                while ($parasOut !== [] && $parasOut[count($parasOut) - 1]['is_empty']) {
                    array_pop($parasOut);
                }
                $cleanParas = [];
                foreach ($parasOut as $po) {
                    if ($po['is_empty']) {
                        continue;
                    }
                    $cleanParas[] = $po['data'];
                }
                if ($cleanParas === []) {
                    $cleanParas[] = ['runs' => [], 'align' => 'left', 'space_before_pt' => 0.0, 'space_after_pt' => 0.0];
                }

                $cellEntry = [
                    'colspan' => $colspan,
                    'rowspan' => 1,
                    'valign' => $valign,
                    'paragraphs' => $cleanParas,
                ];
                if ($cellBorders !== null) {
                    $cellEntry['borders'] = $cellBorders;
                }

                $cellIdx = count($cellsOut);
                $cellsOut[] = $cellEntry;

                if ($vMergeVal === 'restart') {
                    for ($k = 0; $k < $colspan; $k++) {
                        $activeVMerge[$logicalCol + $k] = ['row_idx' => count($rows), 'cell_idx' => $cellIdx];
                    }
                } else {
                    for ($k = 0; $k < $colspan; $k++) {
                        unset($activeVMerge[$logicalCol + $k]);
                    }
                }

                $logicalCol += $colspan;
            }

            if ($trIdx === 0 && $gridWidths === [] && $fallbackWidths !== []) {
                $gridWidths = $fallbackWidths;
            }

            if ($cellsOut !== []) {
                $rows[] = ['is_header' => $isHeader, 'cells' => $cellsOut];
                $maxCols = max($maxCols, $logicalCol);
            }
        }

        if ($rows === [] || $maxCols === 0) {
            return null;
        }

        if ($borderMode === null) {
            if ($hasCellBorders) {
                $borderMode = $hasVisibleCellBorder ? 'all' : 'none';
            } else {
                $borderMode = 'none';
            }
        }

        $colWidthsPct = [];
        if (count($gridWidths) === $maxCols) {
            $sum = array_sum($gridWidths);
            if ($sum > 0) {
                $colWidthsPct = array_map(static fn (float $w): float => round(($w / $sum) * 100.0, 2), $gridWidths);
            }
        }
        if (count($colWidthsPct) !== $maxCols) {
            $eq = round(100.0 / $maxCols, 2);
            $colWidthsPct = array_fill(0, $maxCols, $eq);
        }

        return [
            'id' => '',
            'type' => 'rich_table',
            'bordered' => $borderMode,
            'col_widths_pct' => $colWidthsPct,
            'space_before_pt' => 0.0,
            'space_after_pt' => 4.0,
            'rows' => $rows,
        ];
    }

    private function classifyBordersNode(DOMXPath $xp, DOMElement $bordersEl): ?string
    {
        $sides = ['top', 'bottom', 'left', 'right', 'insideH', 'insideV'];
        $seen = [];
        foreach ($sides as $side) {
            $sNode = $xp->query('./w:' . $side, $bordersEl)->item(0);
            if ($sNode instanceof DOMElement) {
                $val = strtolower((string) ($this->wAttr($sNode, 'val') ?? ''));
                $seen[$side] = ($val !== '' && $val !== 'none' && $val !== 'nil');
            }
        }
        if ($seen === []) {
            return null;
        }
        $outerOn = !empty($seen['top']) || !empty($seen['bottom']) || !empty($seen['left']) || !empty($seen['right']);
        $innerOn = !empty($seen['insideH']) || !empty($seen['insideV']);
        if ($outerOn && $innerOn) {
            return 'all';
        }
        if ($outerOn) {
            return 'outer';
        }
        if ($innerOn) {
            return 'all';
        }
        return 'none';
    }

    private function wAttr(DOMElement $el, string $localName): ?string
    {
        if ($el->hasAttributeNS(self::W_NS, $localName)) {
            return $el->getAttributeNS(self::W_NS, $localName);
        }
        if ($el->hasAttribute('w:' . $localName)) {
            return $el->getAttribute('w:' . $localName);
        }
        if ($el->hasAttribute($localName)) {
            return $el->getAttribute($localName);
        }
        return null;
    }

    private function parseBoolAttr(?string $val): ?bool
    {
        if ($val === null) {
            return null;
        }
        $v = strtolower(trim($val));
        if ($v === '') {
            return true;
        }
        if (in_array($v, ['0', 'false', 'off', 'none'], true)) {
            return false;
        }
        if (in_array($v, ['1', 'true', 'on'], true)) {
            return true;
        }
        return null;
    }

    /**
     * @param array<string, int> $tally
     */
    private function topWeightedKey(array $tally): ?string
    {
        if ($tally === []) {
            return null;
        }
        arsort($tally);
        $first = array_key_first($tally);
        return $first !== null ? (string) $first : null;
    }
}
