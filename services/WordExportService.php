<?php
declare(strict_types=1);

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings as PhpWordSettings;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}

final class WordExportService
{
    /**
     * Custom Word builder callbacks keyed by doc_type.
     * Signature: fn(PhpWord $phpWord, array $doc, string $fontName, float $fontSize, float $lineHeight): void
     *
     * @var array<string, callable>
     */
    private static array $builders = [];

    /** @var list<string> */
    private static array $tempFiles = [];

    /**
     * OOXML twips must be integers (w:w / w:margin / w:sz); PhpWord writes floats verbatim (K4-H04).
     */
    private static function tw(float $cm): int
    {
        return (int) round(Converter::cmToTwip($cm));
    }

    public static function registerTempFile(string $path): void
    {
        if ($path !== '') {
            self::$tempFiles[] = $path;
        }
    }

    public static function registerBuilder(string $docType, callable $builder): void
    {
        if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', $docType) !== 1) {
            throw new InvalidArgumentException("Invalid doc_type identifier: {$docType}");
        }
        self::$builders[$docType] = $builder;
    }

    public static function resetBuilders(): void
    {
        self::$builders = [];
    }

    /**
     * Export a resolved Word-Canvas document contract into a valid .docx file.
     *
     * @param array<string, mixed> $doc
     */
    public static function exportDocx(array $doc, string $outputPath): void
    {
        $dir = dirname($outputPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal membuat direktori tujuan ekspor Word.');
        }

        PhpWordSettings::setOutputEscapingEnabled(true);

        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $global = $styles['global'];
        $fontName = DocStyleHelper::resolveFont((string) ($global['fontFamily'] ?? 'Arial'));
        $fontSize = (float) ($global['fontSizePt'] ?? 10.5);
        $lineHeight = (float) ($global['lineHeight'] ?? 1.25);

        $extraPageStyle = is_array($doc['extra']['page_style'] ?? null) ? $doc['extra']['page_style'] : [];
        $hasExplicitStyle = !empty($extraPageStyle['has_explicit_style']);
        if ($hasExplicitStyle) {
            if (!isset($global['fontFamily']) && !empty($extraPageStyle['font_family'])) {
                $fontName = DocStyleHelper::sanitizeCustomFontName((string) $extraPageStyle['font_family'], $fontName);
            }
            if (!isset($global['fontSizePt']) && isset($extraPageStyle['font_size_pt'])) {
                $fontSize = round(max(7.0, min(24.0, (float) $extraPageStyle['font_size_pt'])) * 2) / 2;
            }
            if (!isset($global['lineHeight']) && isset($extraPageStyle['line_height'])) {
                $lineHeight = DocStyleHelper::sanitizeLineHeight((float) $extraPageStyle['line_height'], $lineHeight);
            }
        }

        $phpWord = new PhpWord();
        $phpWord->getDocInfo()->setTitle((string) ($doc['title'] ?? 'Dokumen E-SAR'));
        $phpWord->getDocInfo()->setCreator('E-SAR — Kantor Pencarian dan Pertolongan Kelas A Kendari');
        $phpWord->setDefaultFontName($fontName);
        $phpWord->setDefaultFontSize($fontSize);
        $phpWord->setDefaultParagraphStyle([
            'lineHeight' => $lineHeight,
            'spaceAfter' => $hasExplicitStyle ? 0 : 60,
        ]);

        $prevHandler = null;
        $prevHandler = set_error_handler(static function (int $severity, string $message, string $file = '', int $line = 0) use (&$prevHandler): bool {
            if (
                ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED)
                && str_contains(str_replace('\\', '/', $file), '/vendor/phpoffice/phpword/')
            ) {
                return true;
            }
            if (is_callable($prevHandler)) {
                return (bool) $prevHandler($severity, $message, $file, $line);
            }
            return false;
        });

        try {
            $docType = (string) ($doc['doc_type'] ?? '');
            if (!isset(self::$builders[$docType])) {
                self::ensureBuiltinBuilder($docType);
            }
            if (isset(self::$builders[$docType])) {
                $builder = self::$builders[$docType];
                $builder($phpWord, $doc, $fontName, $fontSize, $lineHeight);
            } else {
                self::buildDefaultDocument($phpWord, $doc, $fontName, $fontSize, $lineHeight, $styles['elements']);
            }

            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($outputPath);
            self::upgradeTabsToOoxml($outputPath);
        } finally {
            restore_error_handler();
            foreach (self::$tempFiles as $tmpFile) {
                if (is_file($tmpFile)) {
                    @unlink($tmpFile);
                }
            }
            self::$tempFiles = [];
        }

        if (!is_file($outputPath) || filesize($outputPath) === 0) {
            throw new RuntimeException('Gagal menghasilkan berkas Word (.docx).');
        }
    }

    /**
     * Resolve effective plain-text value for a key (override wins over DB field).
     *
     * @param array<string, mixed> $doc
     */
    public static function mergeFieldText(array $doc, string $key, string $fallback = ''): string
    {
        return DocumentCanvasService::fieldValue($doc, $key, $fallback);
    }

    /**
     * Convert DocStyleHelper properties into a PhpWord font style array.
     *
     * @param array<mixed, mixed> $styleProps
     * @return array<string, mixed>
     */
    public static function buildFontStyle(array $styleProps, string $defaultFont, float $defaultSize): array
    {
        $clean = DocStyleHelper::sanitizeStyleProps($styleProps);
        $out = [
            'name' => isset($clean['fontFamily']) ? (string) $clean['fontFamily'] : $defaultFont,
            'size' => round((isset($clean['fontSizePt']) ? (float) $clean['fontSizePt'] : $defaultSize) * 2) / 2,
        ];
        if (array_key_exists('bold', $clean)) {
            $out['bold'] = (bool) $clean['bold'];
        }
        if (array_key_exists('italic', $clean)) {
            $out['italic'] = (bool) $clean['italic'];
        }
        if (array_key_exists('underline', $clean)) {
            $out['underline'] = $clean['underline'] ? 'single' : 'none';
        }
        return $out;
    }

    /**
     * Convert DocStyleHelper properties into a PhpWord paragraph style array.
     *
     * @param array<mixed, mixed> $styleProps
     * @return array<string, mixed>
     */
    public static function buildParagraphStyle(array $styleProps, float $defaultLineHeight): array
    {
        $clean = DocStyleHelper::sanitizeStyleProps($styleProps);
        $alignMap = [
            'left' => Jc::START,
            'center' => Jc::CENTER,
            'right' => Jc::END,
            'justify' => Jc::BOTH,
        ];
        $align = $clean['align'] ?? 'left';
        $lh = isset($clean['lineHeight']) ? (float) $clean['lineHeight'] : $defaultLineHeight;
        $lh = round($lh * 20) / 20; // snap ke 0.05 agar w:line = (lh-1)*240 berupa bilangan bulat

        $pStyle = [
            'alignment' => $alignMap[$align] ?? Jc::START,
            'lineHeight' => $lh,
            'spaceAfter' => 60,
        ];
        $indent = [];
        if (isset($clean['indentLeftCm']) && (float) $clean['indentLeftCm'] > 0) {
            $indent['left'] = self::tw((float) $clean['indentLeftCm']);
        }
        if (isset($clean['indentRightCm']) && (float) $clean['indentRightCm'] > 0) {
            $indent['right'] = self::tw((float) $clean['indentRightCm']);
        }
        if (isset($clean['firstLineCm'])) {
            $fi = (float) $clean['firstLineCm'];
            if ($fi < -0.001) {
                $indent['hanging'] = self::tw(abs($fi));
                $indent['left'] = max((int) ($indent['left'] ?? 0), $indent['hanging']);
            } elseif ($fi > 0.001) {
                $indent['firstLine'] = self::tw($fi);
            }
        }
        if ($indent !== []) {
            $pStyle['indentation'] = $indent;
        }
        return $pStyle;
    }

    /**
     * Add pure official Basarnas / KPP Kendari KOP header onto a PhpWord section.
     * Matches uploaded KOP_SURAT.docx (word/header3.xml) identically with spelling
     * corrected to PERTOLONGAN and zero table background fill.
     *
     * @param array<string, mixed> $meta
     */
    public static function addKopInstansi(
        \PhpOffice\PhpWord\Element\Section $section,
        array $meta,
        string $fontName,
        float $totalWidthCm = 18.0
    ): void {
        $kopVal = static function (string $key, string $default) use ($meta): string {
            $v = trim((string) ($meta[$key] ?? ''));
            return $v !== '' ? $v : $default;
        };

        $judul1 = $kopVal('kop_judul_baris_1', 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN');
        $judul2 = $kopVal('kop_judul_baris_2', 'KANTOR PENCARIAN DAN PERTOLONGAN');
        $judul3 = $kopVal('kop_judul_baris_3', 'KENDARI');
        $alamat1 = $kopVal('kop_alamat_baris_1', 'Jl. Kapten Pierre Tendean No. 91');
        $alamat2 = $kopVal('kop_alamat_baris_2', 'Kec. Baruga Kota Kendari 93116');
        $website = $kopVal('website_instansi', 'http://www.basarnas.go.id');
        $email = $kopVal('email_instansi', 'kendari@basarnas.go.id');
        $telp = $kopVal('telepon_instansi', '(0401) 3196557');
        $fax = $kopVal('fax_instansi', '(0401) 3196558');
        $emergency = $kopVal('emergency_telp', '115');
        $emergencyFax = $kopVal('emergency_fax', '-');

        $logoAbs = self::resolveLocalLogo($meta);

        $wCol1 = round($totalWidthCm * 0.16, 2);
        $wCol2 = round($totalWidthCm * 0.47, 2);
        $wCol3 = round($totalWidthCm - $wCol1 - $wCol2, 2);

        $borderless = [
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'borderTopStyle' => 'none',
            'borderBottomStyle' => 'none',
            'borderLeftStyle' => 'none',
            'borderRightStyle' => 'none',
            'borderInsideHStyle' => 'none',
            'borderInsideVStyle' => 'none',
        ];

        $kopTable = $section->addTable(array_merge([
            'width' => 100 * 50,
            'unit' => 'pct',
            'cellMarginTop' => 0,
            'cellMarginBottom' => 0,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0,
        ], $borderless));

        $row1 = $kopTable->addRow(null, ['cantSplit' => true]);
        $logoCell = $row1->addCell(self::tw($wCol1), [
            'vMerge' => 'restart',
            'valign' => 'center',
        ]);
        if ($logoAbs !== '') {
            $logoCell->addImage($logoAbs, [
                'width' => 72,
                'height' => 72,
                'alignment' => Jc::CENTER,
            ]);
        }
        $logoCell->addText(
            'BASARNAS',
            ['name' => 'Helvetica Rounded', 'size' => 11, 'bold' => true, 'color' => 'C00000'],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 30, 'spaceAfter' => 0, 'spacing' => 242, 'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT]
        );

        $titleCell = $row1->addCell(self::tw($wCol2 + $wCol3), [
            'gridSpan' => 2,
            'valign' => 'bottom',
        ]);
        $titleCell->addText(
            $judul1,
            ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'spacing' => 253, 'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT]
        );
        $titleCell->addText(
            $judul2,
            ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'spacing' => 322, 'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT]
        );
        $titleCell->addText(
            $judul3,
            ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 40, 'spacing' => 322, 'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT]
        );

        $row2 = $kopTable->addRow(null, ['cantSplit' => true]);
        $row2->addCell(self::tw($wCol1), ['vMerge' => 'continue']);

        $fContact = ['name' => 'Helvetica', 'size' => 8, 'color' => '000000'];
        $addrCell = $row2->addCell(self::tw($wCol2), ['valign' => 'top']);
        $pAddr = ['spaceAfter' => 0, 'spacing' => 200, 'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT, 'indentation' => ['left' => 220]];
        $addrCell->addText($alamat1, $fContact, $pAddr);
        $addrCell->addText($alamat2, $fContact, $pAddr);
        $addrCell->addText($website, $fContact, $pAddr);
        $addrCell->addText('e-mail: ' . $email, $fContact, $pAddr);

        $phoneCell = $row2->addCell(self::tw($wCol3), ['valign' => 'top']);
        $pTbl = $phoneCell->addTable(array_merge([
            'width' => 100 * 50,
            'unit' => 'pct',
            'cellMarginTop' => 0,
            'cellMarginBottom' => 0,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 20,
        ], $borderless));
        $pPhone = ['spaceAfter' => 0, 'spacing' => 200, 'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT];
        $wLbl = 2.2;
        $wCol = 0.3;
        $wVal = max(2.5, round($wCol3 - $wLbl - $wCol, 2));
        foreach ([
            ['Telp', $telp],
            ['Fax', $fax],
            ['Emergency', $emergency],
            ['Emergency Fax', $emergencyFax],
        ] as [$lbl, $val]) {
            $pr = $pTbl->addRow(null, ['cantSplit' => true]);
            $pr->addCell(self::tw($wLbl))->addText($lbl, $fContact, $pPhone);
            $pr->addCell(self::tw($wCol))->addText(':', $fContact, $pPhone);
            $pr->addCell(self::tw($wVal))->addText($val, $fContact, $pPhone);
        }

        // Exact official double bottom border rule: <w:bottom w:val="double" w:sz="6" w:color="000000"/>
        $section->addText(
            '',
            ['size' => 1],
            [
                'borderBottomStyle' => 'double',
                'borderBottomSize' => 6,
                'borderBottomColor' => '000000',
                'spaceBefore' => 20,
                'spaceAfter' => 60,
                'spacing' => 40,
                'spacingLineRule' => \PhpOffice\PhpWord\SimpleType\LineSpacingRule::EXACT,
            ]
        );
    }

    private static function ensureBuiltinBuilder(string $docType): void
    {
        if ($docType === 'arsip_ba_pemindahan') {
            if (!class_exists('ArsipBaWordBuilder')) {
                require_once __DIR__ . '/ArsipBaWordBuilder.php';
            }
            self::registerBuilder('arsip_ba_pemindahan', [ArsipBaWordBuilder::class, 'build']);
            return;
        }

        $dir = __DIR__ . '/word';
        if ($docType === 'cuti') {
            if (!class_exists('CutiWordBuilder')) {
                require_once $dir . '/CutiWordBuilder.php';
            }
            self::registerBuilder('cuti', [CutiWordBuilder::class, 'buildCutiDocument']);
            return;
        }
        $sppdMap = [
            'sppd_spd_kolektif' => 'buildSpdKolektifDocument',
            'sppd_mandiri' => 'buildSppdMandiriDocument',
            'sppd_visum' => 'buildSppdVisumDocument',
            'sppd_uang_saku' => 'buildUangSakuDocument',
            'sppd_rincian_biaya' => 'buildRincianBiayaDocument',
            'sppd_sptjm' => 'buildSptjmDocument',
        ];
        if (isset($sppdMap[$docType])) {
            if (!class_exists('SppdWordBuilders')) {
                require_once $dir . '/SppdWordBuilders.php';
            }
            self::registerBuilder($docType, [SppdWordBuilders::class, $sppdMap[$docType]]);
            return;
        }

        if (
            in_array($docType, ['surat_dinas', 'administrasi_tpl'], true)
            || (str_starts_with($docType, 'pengadaan_') && in_array($docType, DocumentCanvasService::KNOWN_DOC_TYPES, true))
        ) {
            if (!class_exists('PengadaanWordBuilder')) {
                require_once $dir . '/PengadaanWordBuilder.php';
            }
            self::registerBuilder($docType, [PengadaanWordBuilder::class, 'build']);
        }
    }

    /**
     * Resolve safe local image path relative to SARSIP_ROOT for PhpWord embedding.
     *
     * @param array<string, mixed> $meta
     */
    public static function resolveLocalLogo(array $meta): string
    {
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $raw = trim((string) ($meta['logo_path'] ?? $meta['logo'] ?? ''));
        $logoRel = ltrim(str_replace('\\', '/', $raw), '/');
        if ($logoRel !== '' && !str_contains($logoRel, '..')) {
            $base = basename($logoRel);
            foreach ([
                $root . '/' . $logoRel,
                $root . '/assets/' . $base,
                $root . '/uploads/profil/' . $base,
                $root . '/uploads/identitas/' . $base,
            ] as $candidate) {
                if (is_file($candidate) && @getimagesize($candidate) !== false) {
                    return $candidate;
                }
            }
        }
        return '';
    }

    /**
     * IMG_4815-style SPD header (logo + instansi kiri, Lembar Ke / Kode No / Nomor kanan).
     *
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $meta
     * @param array<string, array<string, mixed>> $elStyles
     */
    public static function addSpdHeader(
        \PhpOffice\PhpWord\Element\Section $section,
        array $doc,
        array $meta,
        array $elStyles,
        string $fontName,
        float $fontSize,
        int|float $totalWidthCm
    ): void {
        $rightWidthCm = 7.8;
        $leftWidthCm = max(8.0, (float) $totalWidthCm - $rightWidthCm);
        $leftW = self::tw($leftWidthCm);
        $rightW = self::tw($rightWidthCm);
        $tbl = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin' => 20,
        ]);
        $row = $tbl->addRow();
        $leftCell = $row->addCell($leftW, ['valign' => 'center']);
        $logoAbs = self::resolveLocalLogo($meta);
        if ($logoAbs !== '') {
            $inner = $leftCell->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 20]);
            $ir = $inner->addRow();
            $ir->addCell(self::tw(1.6), ['valign' => 'center'])
                ->addImage($logoAbs, ['width' => 38, 'height' => 38]);
            $tc = $ir->addCell(self::tw(max(6.0, $leftWidthCm - 1.8)), ['valign' => 'center']);
            $tc->addText(
                self::mergeFieldText($doc, 'header_instansi', 'Badan Nasional Pencarian dan Pertolongan'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi'] ?? []), $fontName, min(10.0, $fontSize)),
                ['spaceAfter' => 15, 'lineHeight' => 1.05]
            );
            $tc->addText(
                self::mergeFieldText($doc, 'header_unit', 'Kantor Pencarian dan Pertolongan Kendari'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_unit'] ?? []), $fontName, max(8.0, $fontSize - 1.0)),
                ['spaceAfter' => 0, 'lineHeight' => 1.05]
            );
        } else {
            $leftCell->addText(
                self::mergeFieldText($doc, 'header_instansi', 'Badan Nasional Pencarian dan Pertolongan'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi'] ?? []), $fontName, min(10.0, $fontSize)),
                ['spaceAfter' => 15]
            );
            $leftCell->addText(
                self::mergeFieldText($doc, 'header_unit', 'Kantor Pencarian dan Pertolongan Kendari'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_unit'] ?? []), $fontName, max(8.0, $fontSize - 1.0)),
                ['spaceAfter' => 0]
            );
        }

        $rightCell = $row->addCell($rightW, ['valign' => 'top']);
        $rt = $rightCell->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 12]);
        foreach ([
            ['Nomor', 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? '-')],
            ['Tanggal', 'tanggal_dokumen', (string) ($doc['fields']['tanggal_dokumen'] ?? '-')],
        ] as [$lbl, $key, $def]) {
            $rr = $rt->addRow();
            $rr->addCell(self::tw(1.6))->addText($lbl, ['name' => $fontName, 'size' => max(7.5, $fontSize - 1.5)], ['spaceAfter' => 0]);
            $rr->addCell(self::tw(0.3))->addText(':', ['name' => $fontName, 'size' => max(7.5, $fontSize - 1.5)], ['spaceAfter' => 0]);
            $rr->addCell(self::tw(5.9))->addText(
                self::mergeFieldText($doc, $key, $def),
                self::buildFontStyle(array_merge($key === 'nomor_dokumen' ? ['bold' => true] : [], $elStyles[$key] ?? []), $fontName, max(7.5, $fontSize - 1.5)),
                ['spaceAfter' => 0]
            );
        }
        $section->addText('', [], ['spaceAfter' => 30]);
    }

    /**
     * Emit aligned SPD multi-point rows (3, 6, 7, 9) using vMerge on column 1
     * and borderless internal horizontal dividers so left and right points always share one baseline.
     *
     * @param \PhpOffice\PhpWord\Element\Table $tbl
     * @param array<int, array{0: string, 1: string, 2: array<string, mixed>}> $subRows
     * @param array<string, mixed> $fBold
     * @param array<string, mixed> $fNorm
     * @param array<string, mixed> $pC
     */
    public static function addSpdSubRows(
        $tbl,
        string $num,
        array $subRows,
        float $wNumCm,
        float $wLblCm,
        float $wValCm,
        array $fBold,
        array $fNorm,
        array $pC
    ): void {
        $lastIdx = count($subRows) - 1;
        foreach ($subRows as $i => [$lblText, $valText, $valFont]) {
            $r = $tbl->addRow();
            $numStyle = [
                'vMerge' => $i === 0 ? 'restart' : 'continue',
                'valign' => 'top',
            ];
            $numCell = $r->addCell(self::tw($wNumCm), $numStyle);
            if ($i === 0) {
                $numCell->addText($num, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            }

            $edgeStyle = ['valign' => 'top'];
            if ($i > 0) {
                $edgeStyle['borderTopStyle'] = 'none';
                $edgeStyle['borderTopSize'] = 0;
                $edgeStyle['borderTopColor'] = 'FFFFFF';
            }
            if ($i < $lastIdx) {
                $edgeStyle['borderBottomStyle'] = 'none';
                $edgeStyle['borderBottomSize'] = 0;
                $edgeStyle['borderBottomColor'] = 'FFFFFF';
            }

            $r->addCell(self::tw($wLblCm), $edgeStyle)->addText($lblText, $fNorm, $pC);
            self::addMultilineText($r->addCell(self::tw($wValCm), $edgeStyle), $valText, $valFont, $pC);
        }
    }

    /**
     * Fallback generic builder rendering kop, title, sections, and all merged fields/overrides.
     *
     * @param array<string, mixed> $doc
     * @param array<string, array<string, mixed>> $elementStyles
     */
    private static function buildDefaultDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight,
        array $elementStyles
    ): void {
        $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
        $orientation = (($doc['orientation'] ?? $meta['orientation'] ?? 'portrait') === 'landscape')
            ? 'landscape'
            : 'portrait';

        $section = $phpWord->addSection([
            'orientation' => $orientation,
            'pageSizeW' => self::tw($orientation === 'landscape' ? 29.7 : 21.0),
            'pageSizeH' => self::tw($orientation === 'landscape' ? 21.0 : 29.7),
            'marginTop' => self::tw(1.5),
            'marginBottom' => self::tw(1.5),
            'marginLeft' => self::tw(1.8),
            'marginRight' => self::tw(1.5),
        ]);

        self::addKopInstansi($section, $meta, $fontName);

        $title = trim((string) ($doc['title'] ?? ($meta['doc_label'] ?? 'DOKUMEN')));
        if ($title !== '') {
            $section->addText(
                $title,
                self::buildFontStyle(array_merge(['bold' => true], $elementStyles['title'] ?? []), $fontName, $fontSize + 1),
                ['alignment' => Jc::CENTER, 'spaceAfter' => 40]
            );
        }

        $nomor = self::mergeFieldText($doc, 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? ''));
        if ($nomor !== '') {
            $section->addText(
                'Nomor: ' . $nomor,
                ['name' => $fontName, 'size' => $fontSize],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 140]
            );
        }

        $sections = is_array($doc['sections'] ?? null) ? $doc['sections'] : [];
        if ($sections !== []) {
            foreach ($sections as $secDef) {
                if (!is_array($secDef)) {
                    continue;
                }
                $heading = trim((string) ($secDef['heading'] ?? ''));
                if ($heading !== '') {
                    $section->addText(
                        $heading,
                        ['name' => $fontName, 'size' => $fontSize, 'bold' => true],
                        ['spaceBefore' => 100, 'spaceAfter' => 40]
                    );
                }

                $type = (string) ($secDef['type'] ?? 'text');
                if ($type === 'kv' && is_array($secDef['rows'] ?? null)) {
                    $tbl = $section->addTable([
                        'width' => 100 * 50,
                        'unit' => 'pct',
                        'borderSize' => 4,
                        'borderColor' => 'CBD5E1',
                        'cellMargin' => 60,
                    ]);
                    foreach ($secDef['rows'] as $kv) {
                        if (!is_array($kv)) {
                            continue;
                        }
                        $fkey = (string) ($kv['field_key'] ?? '');
                        $val = $fkey !== ''
                            ? self::mergeFieldText($doc, $fkey, (string) ($kv['value'] ?? ''))
                            : (string) ($kv['value'] ?? '');
                        $tbl->addRow();
                        $tbl->addCell(self::tw(5.5))->addText(
                            (string) ($kv['label'] ?? ''),
                            ['name' => $fontName, 'size' => $fontSize, 'bold' => true]
                        );
                        $tbl->addCell(self::tw(12.2))->addText(
                            $val,
                            self::buildFontStyle($elementStyles[$fkey] ?? [], $fontName, $fontSize),
                            self::buildParagraphStyle($elementStyles[$fkey] ?? [], $lineHeight)
                        );
                    }
                } elseif ($type === 'table' && is_array($secDef['rows'] ?? null)) {
                    $tbl = $section->addTable([
                        'width' => 100 * 50,
                        'unit' => 'pct',
                        'borderSize' => 6,
                        'borderColor' => '000000',
                        'cellMargin' => 60,
                    ]);
                    if (is_array($secDef['headers'] ?? null)) {
                        $tbl->addRow();
                        foreach ($secDef['headers'] as $hdr) {
                            $tbl->addCell()->addText(
                                (string) $hdr,
                                ['name' => $fontName, 'size' => max(8.0, $fontSize - 1), 'bold' => true],
                                ['alignment' => Jc::CENTER]
                            );
                        }
                    }
                    foreach ($secDef['rows'] as $r) {
                        if (!is_array($r)) {
                            continue;
                        }
                        $tbl->addRow();
                        foreach ($r as $cell) {
                            if (is_array($cell)) {
                                $ckey = (string) ($cell['field_key'] ?? '');
                                $cval = $ckey !== ''
                                    ? self::mergeFieldText($doc, $ckey, (string) ($cell['value'] ?? ''))
                                    : (string) ($cell['value'] ?? '');
                                $tbl->addCell()->addText(
                                    $cval,
                                    self::buildFontStyle($elementStyles[$ckey] ?? [], $fontName, max(8.0, $fontSize - 0.5)),
                                    self::buildParagraphStyle($elementStyles[$ckey] ?? [], $lineHeight)
                                );
                            } else {
                                $tbl->addCell()->addText(
                                    (string) $cell,
                                    ['name' => $fontName, 'size' => max(8.0, $fontSize - 0.5)]
                                );
                            }
                        }
                    }
                } elseif ($type === 'list' && is_array($secDef['items'] ?? null)) {
                    foreach ($secDef['items'] as $item) {
                        if (is_array($item)) {
                            $ikey = (string) ($item['field_key'] ?? '');
                            $ival = $ikey !== ''
                                ? self::mergeFieldText($doc, $ikey, (string) ($item['value'] ?? ''))
                                : (string) ($item['value'] ?? '');
                        } else {
                            $ival = (string) $item;
                        }
                        $section->addListItem($ival, 0, ['name' => $fontName, 'size' => $fontSize]);
                    }
                } else {
                    $fkey = (string) ($secDef['field_key'] ?? '');
                    $content = $fkey !== ''
                        ? self::mergeFieldText($doc, $fkey, (string) ($secDef['content'] ?? ''))
                        : (string) ($secDef['content'] ?? '');
                    self::addMultilineText(
                        $section,
                        $content,
                        self::buildFontStyle($elementStyles[$fkey] ?? [], $fontName, $fontSize),
                        self::buildParagraphStyle($elementStyles[$fkey] ?? [], $lineHeight)
                    );
                }
            }
            return;
        }

        // Plain fields + overrides fallback table
        $fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
        $overrides = is_array($doc['overrides'] ?? null) ? $doc['overrides'] : [];
        $merged = array_merge($fields, $overrides);

        if ($merged !== []) {
            $tbl = $section->addTable([
                'width' => 100 * 50,
                'unit' => 'pct',
                'borderSize' => 4,
                'borderColor' => 'CBD5E1',
                'cellMargin' => 60,
            ]);
            foreach ($merged as $key => $value) {
                if ($key === 'nomor_dokumen') {
                    continue;
                }
                $label = ucwords(str_replace(['_', '-'], ' ', (string) $key));
                $tbl->addRow();
                $tbl->addCell(self::tw(5.5))->addText(
                    $label,
                    ['name' => $fontName, 'size' => $fontSize, 'bold' => true]
                );
                $cell = $tbl->addCell(self::tw(12.2));
                self::addMultilineText(
                    $cell,
                    (string) $value,
                    self::buildFontStyle($elementStyles[$key] ?? [], $fontName, $fontSize),
                    self::buildParagraphStyle($elementStyles[$key] ?? [], $lineHeight)
                );
            }
        }
    }

    /**
     * @param \PhpOffice\PhpWord\Element\AbstractContainer $container
     * @param array<string, mixed> $fontStyle
     * @param array<string, mixed> $paraStyle
     */
    public static function addMultilineText($container, string $text, array $fontStyle, array $paraStyle): void
    {
        $lines = preg_split('/\r?\n/', $text) ?: [''];
        foreach ($lines as $line) {
            $container->addText($line, $fontStyle, $paraStyle);
        }
    }

    /**
     * Convert literal tab characters inside OOXML <w:t> nodes into native ECMA-376 <w:tab/> elements.
     */
    private static function upgradeTabsToOoxml(string $docxPath): void
    {
        if (!class_exists('ZipArchive') || !is_file($docxPath)) {
            return;
        }
        $zip = new ZipArchive();
        if ($zip->open($docxPath) !== true) {
            return;
        }
        $xml = $zip->getFromName('word/document.xml');
        if (!is_string($xml) || !str_contains($xml, "\t")) {
            $zip->close();
            return;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (!@$dom->loadXML($xml, LIBXML_NONET)) {
            $zip->close();
            return;
        }

        $wNs = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', $wNs);
        $nodes = $xpath->query('//w:t');
        if ($nodes === false) {
            $zip->close();
            return;
        }

        $changed = false;
        $targets = [];
        foreach ($nodes as $node) {
            if ($node instanceof DOMElement && str_contains((string) $node->nodeValue, "\t")) {
                $targets[] = $node;
            }
        }
        foreach ($targets as $tEl) {
            $parent = $tEl->parentNode;
            if (!$parent instanceof DOMElement || $parent->localName !== 'r') {
                continue;
            }
            $parts = explode("\t", (string) $tEl->nodeValue);
            foreach ($parts as $i => $seg) {
                if ($i > 0) {
                    $parent->insertBefore($dom->createElementNS($wNs, 'w:tab'), $tEl);
                }
                if ($seg !== '') {
                    $newT = $dom->createElementNS($wNs, 'w:t');
                    $newT->setAttribute('xml:space', 'preserve');
                    $newT->appendChild($dom->createTextNode($seg));
                    $parent->insertBefore($newT, $tEl);
                }
            }
            $parent->removeChild($tEl);
            $changed = true;
        }

        if ($changed) {
            $updated = $dom->saveXML();
            if (is_string($updated) && $updated !== '') {
                $zip->addFromString('word/document.xml', $updated);
            }
        }
        $zip->close();
    }
}
