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

    public static function registerBuilder(string $docType, callable $builder): void
    {
        if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', $docType) !== 1) {
            throw new InvalidArgumentException("Invalid doc_type identifier: {$docType}");
        }
        self::$builders[$docType] = $builder;
    }

    public static function hasBuilder(string $docType): bool
    {
        return array_key_exists($docType, self::$builders);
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

        $phpWord = new PhpWord();
        $phpWord->getDocInfo()->setTitle((string) ($doc['title'] ?? 'Dokumen E-SAR'));
        $phpWord->getDocInfo()->setCreator('E-SAR — Kantor Pencarian dan Pertolongan Kelas A Kendari');
        $phpWord->setDefaultFontName($fontName);
        $phpWord->setDefaultFontSize($fontSize);
        $phpWord->setDefaultParagraphStyle([
            'lineHeight' => $lineHeight,
            'spaceAfter' => 60,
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
        } finally {
            restore_error_handler();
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
            'size' => isset($clean['fontSizePt']) ? (float) $clean['fontSizePt'] : $defaultSize,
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

        return [
            'alignment' => $alignMap[$align] ?? Jc::START,
            'lineHeight' => isset($clean['lineHeight']) ? (float) $clean['lineHeight'] : $defaultLineHeight,
            'spaceAfter' => 60,
        ];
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
        $logoCell = $row1->addCell(Converter::cmToTwip($wCol1), [
            'vMerge' => 'restart',
            'valign' => 'center',
        ]);
        if ($logoAbs !== '') {
            $logoCell->addImage($logoAbs, [
                'width' => 74,
                'height' => 74,
                'alignment' => Jc::CENTER,
            ]);
        }
        $logoCell->addText(
            'BASARNAS',
            ['name' => 'Helvetica Rounded', 'size' => 11, 'bold' => true, 'color' => 'C00000'],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 0, 'lineHeight' => 1.0]
        );

        $titleCell = $row1->addCell(Converter::cmToTwip($wCol2 + $wCol3), [
            'gridSpan' => 2,
            'valign' => 'bottom',
        ]);
        $titleCell->addText(
            $judul1,
            ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
        $titleCell->addText(
            $judul2,
            ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
        $titleCell->addText(
            $judul3,
            ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 40, 'lineHeight' => 1.15]
        );

        $row2 = $kopTable->addRow(null, ['cantSplit' => true]);
        $row2->addCell(Converter::cmToTwip($wCol1), ['vMerge' => 'continue']);

        $fContact = ['name' => 'Helvetica', 'size' => 8, 'color' => '000000'];
        $addrCell = $row2->addCell(Converter::cmToTwip($wCol2), ['valign' => 'top']);
        $pAddr = ['spaceAfter' => 0, 'lineHeight' => 1.2, 'indentation' => ['left' => 220]];
        $addrCell->addText($alamat1, $fContact, $pAddr);
        $addrCell->addText($alamat2, $fContact, $pAddr);
        $addrCell->addText($website, $fContact, $pAddr);
        $addrCell->addText('e-mail: ' . $email, $fContact, $pAddr);

        $phoneCell = $row2->addCell(Converter::cmToTwip($wCol3), ['valign' => 'top']);
        $pTbl = $phoneCell->addTable(array_merge([
            'width' => 100 * 50,
            'unit' => 'pct',
            'cellMarginTop' => 0,
            'cellMarginBottom' => 0,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 20,
        ], $borderless));
        $pPhone = ['spaceAfter' => 0, 'lineHeight' => 1.2];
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
            $pr->addCell(Converter::cmToTwip($wLbl))->addText($lbl, $fContact, $pPhone);
            $pr->addCell(Converter::cmToTwip($wCol))->addText(':', $fContact, $pPhone);
            $pr->addCell(Converter::cmToTwip($wVal))->addText($val, $fContact, $pPhone);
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
                'lineHeight' => 0.5,
            ]
        );
    }

    private static function ensureBuiltinBuilder(string $docType): void
    {
        $map = [
            'cuti' => 'buildCutiDocument',
            'sppd_spd_kolektif' => 'buildSpdKolektifDocument',
            'sppd_mandiri' => 'buildSppdMandiriDocument',
            'sppd_visum' => 'buildSppdVisumDocument',
            'sppd_uang_saku' => 'buildUangSakuDocument',
            'sppd_rincian_biaya' => 'buildRincianBiayaDocument',
            'sppd_sptjm' => 'buildSptjmDocument',
        ];
        if (isset($map[$docType])) {
            self::registerBuilder($docType, [self::class, $map[$docType]]);
        }
    }

    /**
     * Resolve safe local image path relative to SARSIP_ROOT for PhpWord embedding.
     *
     * @param array<string, mixed> $meta
     */
    private static function resolveLocalLogo(array $meta): string
    {
        $logoRel = ltrim(str_replace('\\', '/', trim((string) ($meta['logo_path'] ?? ''))), '/');
        if ($logoRel === '' || str_contains($logoRel, '..')) {
            return '';
        }
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $candidate = $root . '/' . $logoRel;
        return (is_file($candidate) && @getimagesize($candidate) !== false) ? $candidate : '';
    }

    /**
     * IMG_4815-style SPD header (logo + instansi kiri, Lembar Ke / Kode No / Nomor kanan).
     *
     * @param array<string, mixed> $doc
     * @param array<string, mixed> $meta
     * @param array<string, array<string, mixed>> $elStyles
     */
    private static function addSpdHeader(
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
        $leftW = Converter::cmToTwip($leftWidthCm);
        $rightW = Converter::cmToTwip($rightWidthCm);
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
            $ir->addCell(Converter::cmToTwip(1.6), ['valign' => 'center'])
                ->addImage($logoAbs, ['width' => 38, 'height' => 38]);
            $tc = $ir->addCell(Converter::cmToTwip(max(6.0, $leftWidthCm - 1.8)), ['valign' => 'center']);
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
            $rr->addCell(Converter::cmToTwip(1.6))->addText($lbl, ['name' => $fontName, 'size' => max(7.5, $fontSize - 1.5)], ['spaceAfter' => 0]);
            $rr->addCell(Converter::cmToTwip(0.3))->addText(':', ['name' => $fontName, 'size' => max(7.5, $fontSize - 1.5)], ['spaceAfter' => 0]);
            $rr->addCell(Converter::cmToTwip(5.9))->addText(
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
    private static function addSpdSubRows(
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
            $numCell = $r->addCell(Converter::cmToTwip($wNumCm), $numStyle);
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

            $r->addCell(Converter::cmToTwip($wLblCm), $edgeStyle)->addText($lblText, $fNorm, $pC);
            self::addMultilineText($r->addCell(Converter::cmToTwip($wValCm), $edgeStyle), $valText, $valFont, $pC);
        }
    }

    /**
     * 1. Built-in PhpWord builder for doc_type='sppd_spd_kolektif' (A4 Portrait, IMG_4815).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildSpdKolektifDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $pesertaAll = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(7.0, min(8.2, $fontSize - 2.0));

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(1.0),
            'marginBottom' => Converter::cmToTwip(1.0),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ]);

        self::addSpdHeader($section, $doc, $meta, $elStyles, $fontName, $fontSize, 17.4);

        $section->addText(
            self::mergeFieldText($doc, 'title', 'SURAT PERJALANAN DINAS (SPD)'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['title'] ?? []), $fontName, min(11.0, $fontSize)),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 60]
        );

        $tblStyle = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 25,
            'cellMarginBottom' => 25,
            'cellMarginLeft' => 45,
            'cellMarginRight' => 45,
        ];
        $tbl = $section->addTable($tblStyle);
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $pC = ['spaceAfter' => 0, 'lineHeight' => min(1.15, $lineHeight)];

        $addRow = static function (string $num, string $label, string $val, string $key) use ($tbl, $fBold, $fNorm, $pC, $elStyles, $fontName, $smallSize, $doc): void {
            $r = $tbl->addRow();
            $r->addCell(Converter::cmToTwip(0.8))->addText($num, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            self::addMultilineText($r->addCell(Converter::cmToTwip(5.7)), $label, $fNorm, $pC);
            self::addMultilineText(
                $r->addCell(Converter::cmToTwip(10.9)),
                self::mergeFieldText($doc, $key, $val),
                self::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize),
                $pC
            );
        };

        $addRow('1.', 'Pejabat Pembuat Komitmen', 'Pejabat Pembuat Komitmen', 'ppk_label');
        $addRow('2.', 'Nama/NIP pegawai yang melaksanakan perjalanan dinas', '-', 'pegawai_nama_nip');
        self::addSpdSubRows(
            $tbl,
            '3.',
            [
                ['a. Pangkat dan golongan', 'a. ' . self::mergeFieldText($doc, 'pangkat_golongan', '-'), self::buildFontStyle($elStyles['pangkat_golongan'] ?? [], $fontName, $smallSize)],
                ['b. Jabatan / Instansi', 'b. ' . self::mergeFieldText($doc, 'jabatan_instansi', '-'), self::buildFontStyle($elStyles['jabatan_instansi'] ?? [], $fontName, $smallSize)],
                ['c. Tingkat Biaya perjalanan dinas', 'c. ' . self::mergeFieldText($doc, 'tingkat_biaya', 'C'), self::buildFontStyle($elStyles['tingkat_biaya'] ?? [], $fontName, $smallSize)],
            ],
            0.8, 5.7, 10.9, $fBold, $fNorm, $pC
        );
        $addRow('4.', 'Maksud perjalanan dinas', '-', 'maksud_perjalanan');
        $addRow('5.', 'Alat angkutan yang dipergunakan', '-', 'alat_angkutan');
        self::addSpdSubRows(
            $tbl,
            '6.',
            [
                ['a. Tempat berangkat', 'a. ' . self::mergeFieldText($doc, 'tempat_berangkat', '-'), self::buildFontStyle($elStyles['tempat_berangkat'] ?? [], $fontName, $smallSize)],
                ['b. Tempat Tujuan', 'b. ' . self::mergeFieldText($doc, 'tempat_tujuan', '-'), self::buildFontStyle($elStyles['tempat_tujuan'] ?? [], $fontName, $smallSize)],
            ],
            0.8, 5.7, 10.9, $fBold, $fNorm, $pC
        );
        self::addSpdSubRows(
            $tbl,
            '7.',
            [
                ['a. Lamanya Perjalanan Dinas', 'a. ' . self::mergeFieldText($doc, 'lama_hari', '-'), self::buildFontStyle($elStyles['lama_hari'] ?? [], $fontName, $smallSize)],
                ['b. Tanggal berangkat', 'b. ' . self::mergeFieldText($doc, 'tgl_berangkat', '-'), self::buildFontStyle($elStyles['tgl_berangkat'] ?? [], $fontName, $smallSize)],
                ['c. Tanggal harus kembali/tiba di tempat baru *)', 'c. ' . self::mergeFieldText($doc, 'tgl_kembali', '-'), self::buildFontStyle($elStyles['tgl_kembali'] ?? [], $fontName, $smallSize)],
            ],
            0.8, 5.7, 10.9, $fBold, $fNorm, $pC
        );

        // Row 8: Pengikut 2-column numbered grid (fits A4 Portrait width 16.6cm)
        $r8 = $tbl->addRow();
        $r8->addCell(Converter::cmToTwip(0.8))->addText('8.', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $c8 = $r8->addCell(Converter::cmToTwip(16.6), ['gridSpan' => 2]);
        $c8->addText('Pengikut : Nama | Tanggal Lahir | Keterangan', $fBold, ['spaceAfter' => 20]);

        $perCol = max(6, (int) ceil(count($pesertaAll) / 2));
        $subTbl = $c8->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 4,
            'borderColor' => '000000',
            'cellMargin' => 20,
        ]);
        $pFontSize = 6.5;
        $hr = $subTbl->addRow();
        foreach ([0, 1] as $_side) {
            $hr->addCell(Converter::cmToTwip(0.7))->addText('No', ['name' => $fontName, 'size' => $pFontSize, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr->addCell(Converter::cmToTwip(3.4))->addText('Nama', ['name' => $fontName, 'size' => $pFontSize, 'bold' => true], ['spaceAfter' => 0]);
            $hr->addCell(Converter::cmToTwip(2.0))->addText('Tgl Lahir', ['name' => $fontName, 'size' => $pFontSize, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr->addCell(Converter::cmToTwip(2.0))->addText('Keterangan', ['name' => $fontName, 'size' => $pFontSize, 'bold' => true], ['spaceAfter' => 0]);
        }
        for ($i = 0; $i < $perCol; $i++) {
            $sr = $subTbl->addRow();
            foreach ([$pesertaAll[$i] ?? null, $pesertaAll[$perCol + $i] ?? null] as $sideIdx => $p) {
                $num = $sideIdx === 0 ? ($i + 1) : ($perCol + $i + 1);
                $sr->addCell(Converter::cmToTwip(0.7))->addText((string) $num, ['name' => $fontName, 'size' => $pFontSize], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                if (is_array($p)) {
                    $pid = (int) ($p['id_peserta'] ?? 0);
                    $sr->addCell(Converter::cmToTwip(3.4))->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText(self::mergeFieldText($doc, "peserta_{$pid}_tgl_lahir", '-'), ['name' => $fontName, 'size' => $pFontSize], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText(self::mergeFieldText($doc, "peserta_{$pid}_keterangan", '-'), ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                } else {
                    $sr->addCell(Converter::cmToTwip(3.4))->addText('', ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText('', ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText('', ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                }
            }
        }

        self::addSpdSubRows(
            $tbl,
            '9.',
            [
                ['Pembebanan Anggaran:', '', $fNorm],
                ['   a. Instansi', 'a. ' . self::mergeFieldText($doc, 'anggaran_instansi', '-'), self::buildFontStyle($elStyles['anggaran_instansi'] ?? [], $fontName, $smallSize)],
                ['   b. Akun', 'b. ' . self::mergeFieldText($doc, 'anggaran_akun', '-'), self::buildFontStyle($elStyles['anggaran_akun'] ?? [], $fontName, $smallSize)],
            ],
            0.8, 5.7, 10.9, $fBold, $fNorm, $pC
        );
        $addRow('10.', 'Keterangan lain-lain', '-', 'keterangan_lain');

        $section->addText('', [], ['spaceAfter' => 50]);
        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sr->addCell(Converter::cmToTwip(9.4));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $dtTbl = $sc->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 10]);
        $dtr1 = $dtTbl->addRow();
        $dtr1->addCell(Converter::cmToTwip(2.8))->addText('Dikeluarkan di', $fNorm, ['spaceAfter' => 0]);
        $dtr1->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr1->addCell(Converter::cmToTwip(4.9))->addText(self::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), $fNorm, ['spaceAfter' => 0]);
        $dtr2 = $dtTbl->addRow();
        $dtr2->addCell(Converter::cmToTwip(2.8))->addText('Tanggal', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(4.9))->addText(self::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), $fNorm, ['spaceAfter' => 0]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceBefore' => 40, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_unit', ''), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc->addTextBreak(2);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 15]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 3. Built-in PhpWord builder for doc_type='sppd_mandiri' (1 page: Lembar SPD 10 baris).
     * Dipisahkan dari Lembar Visum (buildSppdVisumDocument).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildSppdMandiriDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $peserta = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
        $pid = (int) ($peserta['id_peserta'] ?? 0);
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(8.0, min(10.0, $fontSize - 1.0));

        $secOpts = [
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(1.2),
            'marginBottom' => Converter::cmToTwip(1.2),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ];

        $s1 = $phpWord->addSection($secOpts);
        self::addSpdHeader($s1, $doc, $meta, $elStyles, $fontName, $fontSize, 17.4);
        $s1->addText(
            self::mergeFieldText($doc, 'title', 'SURAT PERJALANAN DINAS (SPD)'),
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 0.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 100]
        );

        $tblStyle = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 55,
        ];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $pC = ['spaceAfter' => 0, 'lineHeight' => $lineHeight];
        $t1 = $s1->addTable($tblStyle);

        $addSingle = static function (string $num, string $lbl, string $val, string $key) use ($t1, $fBold, $fNorm, $pC, $elStyles, $fontName, $smallSize): void {
            $r = $t1->addRow();
            $r->addCell(Converter::cmToTwip(0.9), ['valign' => 'top'])->addText($num, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            self::addMultilineText($r->addCell(Converter::cmToTwip(7.1), ['valign' => 'top']), $lbl, $fNorm, $pC);
            self::addMultilineText($r->addCell(Converter::cmToTwip(9.4), ['valign' => 'top']), $val, self::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize), $pC);
        };

        $addSingle('1.', 'Pejabat Pembuat Komitmen', self::mergeFieldText($doc, 'ppk_label', 'Pejabat Pembuat Komitmen'), 'ppk_label');
        $addSingle('2.', 'Nama / NIP pegawai yang melaksanakan perjalanan dinas', self::mergeFieldText($doc, "peserta_{$pid}_nama", '-') . "\nNIP. " . self::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), "peserta_{$pid}_nama");
        self::addSpdSubRows(
            $t1,
            '3.',
            [
                ['a. Pangkat dan golongan', 'a. ' . self::mergeFieldText($doc, 'pangkat_golongan', '-'), self::buildFontStyle($elStyles['pangkat_golongan'] ?? [], $fontName, $smallSize)],
                ['b. Jabatan / Instansi', 'b. ' . self::mergeFieldText($doc, 'jabatan_instansi', '-'), self::buildFontStyle($elStyles['jabatan_instansi'] ?? [], $fontName, $smallSize)],
                ['c. Tingkat Biaya perjalanan dinas', 'c. ' . self::mergeFieldText($doc, 'tingkat_biaya', 'C'), self::buildFontStyle($elStyles['tingkat_biaya'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        $addSingle('4.', 'Maksud perjalanan dinas', self::mergeFieldText($doc, 'maksud_perjalanan', '-'), 'maksud_perjalanan');
        $addSingle('5.', 'Alat angkutan yang dipergunakan', self::mergeFieldText($doc, 'alat_angkutan', '-'), 'alat_angkutan');
        self::addSpdSubRows(
            $t1,
            '6.',
            [
                ['a. Tempat berangkat', 'a. ' . self::mergeFieldText($doc, 'tempat_berangkat', '-'), self::buildFontStyle($elStyles['tempat_berangkat'] ?? [], $fontName, $smallSize)],
                ['b. Tempat Tujuan', 'b. ' . self::mergeFieldText($doc, 'tempat_tujuan', '-'), self::buildFontStyle($elStyles['tempat_tujuan'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        self::addSpdSubRows(
            $t1,
            '7.',
            [
                ['a. Lamanya Perjalanan Dinas', 'a. ' . self::mergeFieldText($doc, 'lama_hari', '-'), self::buildFontStyle($elStyles['lama_hari'] ?? [], $fontName, $smallSize)],
                ['b. Tanggal berangkat', 'b. ' . self::mergeFieldText($doc, 'tgl_berangkat', '-'), self::buildFontStyle($elStyles['tgl_berangkat'] ?? [], $fontName, $smallSize)],
                ['c. Tanggal harus kembali/tiba di tempat baru *)', 'c. ' . self::mergeFieldText($doc, 'tgl_kembali', '-'), self::buildFontStyle($elStyles['tgl_kembali'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        $addSingle('8.', 'Pengikut : Nama / Tanggal Lahir / Keterangan', self::mergeFieldText($doc, 'pengikut_kosong', '-'), 'pengikut_kosong');
        self::addSpdSubRows(
            $t1,
            '9.',
            [
                ['Pembebanan Anggaran:', '', $fNorm],
                ['   a. Instansi', 'a. ' . self::mergeFieldText($doc, 'anggaran_instansi', '-'), self::buildFontStyle($elStyles['anggaran_instansi'] ?? [], $fontName, $smallSize)],
                ['   b. Akun', 'b. ' . self::mergeFieldText($doc, 'anggaran_akun', '-'), self::buildFontStyle($elStyles['anggaran_akun'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        $addSingle('10.', 'Keterangan lain-lain', self::mergeFieldText($doc, 'keterangan_lain', '-'), 'keterangan_lain');

        $s1->addTextBreak(1);
        $sig1 = $s1->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig1->addRow();
        $sr->addCell(Converter::cmToTwip(9.4));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $dtTbl = $sc->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 10]);
        $dtr1 = $dtTbl->addRow();
        $dtr1->addCell(Converter::cmToTwip(2.8))->addText('Dikeluarkan di', $fNorm, ['spaceAfter' => 0]);
        $dtr1->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr1->addCell(Converter::cmToTwip(4.9))->addText(self::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), $fNorm, ['spaceAfter' => 0]);
        $dtr2 = $dtTbl->addRow();
        $dtr2->addCell(Converter::cmToTwip(2.8))->addText('Tanggal', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(4.9))->addText(self::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), $fNorm, ['spaceAfter' => 0]);
        $sc->addText(
            self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'),
            $fBold,
            [
                'alignment' => Jc::START,
                'borderTopSize' => 6,
                'borderTopColor' => '000000',
                'spaceBefore' => 40,
                'spaceAfter' => 10,
            ]
        );
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_unit', ''), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 15]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 4. Built-in PhpWord builder for doc_type='sppd_visum' (1 page: Lembar Visum Blok I-VII).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildSppdVisumDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(8.0, min(10.0, $fontSize - 1.0));

        $secOpts = [
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(0.9),
            'marginBottom' => Converter::cmToTwip(0.9),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ];

        $tblStyle = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 35,
            'cellMarginBottom' => 35,
            'cellMarginLeft' => 55,
            'cellMarginRight' => 55,
        ];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $pC = ['spaceAfter' => 0, 'lineHeight' => $lineHeight];

        $s2 = $phpWord->addSection($secOpts);
        $vt = $s2->addTable($tblStyle);

        $addVisumKv = static function (\PhpOffice\PhpWord\Element\Cell $cell, array $rows) use ($fBold, $fNorm, $pC): void {
            $kv = $cell->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 10]);
            foreach ($rows as [$num, $lbl, $val, $isNote]) {
                $r = $kv->addRow();
                $r->addCell(Converter::cmToTwip(0.8))->addText($num, $fBold, $pC);
                if ($isNote) {
                    $r->addCell(Converter::cmToTwip(3.1))->addText($lbl, ['name' => $fNorm['name'], 'size' => max(7.0, $fNorm['size'] - 0.8)], $pC);
                    $r->addCell(Converter::cmToTwip(0.3))->addText('', $fNorm, $pC);
                    $r->addCell(Converter::cmToTwip(4.0))->addText('', $fNorm, $pC);
                } else {
                    $r->addCell(Converter::cmToTwip(3.1))->addText($lbl, $fNorm, $pC);
                    $r->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, $pC);
                    $r->addCell(Converter::cmToTwip(4.0))->addText($val, $fNorm, $pC);
                }
            }
        };

        $addVisumSigGap = static fn (\PhpOffice\PhpWord\Element\Cell $cell) => $cell->addText('', ['size' => 3], ['spaceAfter' => 240, 'lineHeight' => 1.0]);

        $vr1 = $vt->addRow(null, ['cantSplit' => true]);
        $vr1->addCell(Converter::cmToTwip(8.7))->addText('', $fNorm, $pC);
        $v1r = $vr1->addCell(Converter::cmToTwip(8.7));
        $addVisumKv($v1r, [
            ['I.', 'Berangkat dari', self::mergeFieldText($doc, 'visum_1_dari', ''), false],
            ['', '(Tempat kedudukan)', '', true],
            ['', 'Ke', self::mergeFieldText($doc, 'visum_1_ke', ''), false],
            ['', 'Pada Tanggal', self::mergeFieldText($doc, 'visum_1_tanggal', ''), false],
        ]);
        $v1r->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
        $addVisumSigGap($v1r);
        $v1r->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $v1r->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        foreach ([['II', '2'], ['III', '3'], ['IV', '4']] as [$rom, $idx]) {
            $vr = $vt->addRow(null, ['cantSplit' => true]);
            $lc = $vr->addCell(Converter::cmToTwip(8.7));
            $addVisumKv($lc, [
                ["{$rom}.", 'Tiba di', self::mergeFieldText($doc, "visum_{$idx}_tiba_di", ''), false],
                ['', 'Pada Tanggal', self::mergeFieldText($doc, "visum_{$idx}_tiba_tgl", ''), false],
            ]);
            $lc->addText('Kepala / Pejabat Tempat Tujuan', $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
            $addVisumSigGap($lc);
            $lc->addText('( .......................................... )', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $lc->addText('NIP. ..............................', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

            $rc = $vr->addCell(Converter::cmToTwip(8.7));
            $addVisumKv($rc, [
                ['', 'Berangkat dari', self::mergeFieldText($doc, "visum_{$idx}_berangkat_dari", ''), false],
                ['', 'Ke', self::mergeFieldText($doc, "visum_{$idx}_ke", ''), false],
                ['', 'Pada Tanggal', self::mergeFieldText($doc, "visum_{$idx}_berangkat_tgl", ''), false],
            ]);
            $rc->addText('Kepala / Pejabat Tempat Tujuan', $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
            $addVisumSigGap($rc);
            $rc->addText('( .......................................... )', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $rc->addText('NIP. ..............................', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        }

        $vr5 = $vt->addRow(null, ['cantSplit' => true]);
        $v5l = $vr5->addCell(Converter::cmToTwip(8.7));
        $addVisumKv($v5l, [
            ['V.', 'Tiba kembali di', self::mergeFieldText($doc, 'visum_5_tiba_di', ''), false],
            ['', '(Tempat kedudukan)', '', true],
            ['', 'Pada Tanggal', self::mergeFieldText($doc, 'visum_5_tiba_tgl', ''), false],
        ]);
        $v5l->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
        $addVisumSigGap($v5l);
        $v5l->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $v5l->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $v5r = $vr5->addCell(Converter::cmToTwip(8.7));
        $v5r->addText(
            'Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.',
            $fNorm,
            ['alignment' => Jc::BOTH, 'spaceAfter' => 20, 'lineHeight' => 1.1]
        );
        $v5r->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $addVisumSigGap($v5r);
        $v5r->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $v5r->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $vr6 = $vt->addRow(Converter::cmToTwip(0.95), ['cantSplit' => true]);
        $v6c = $vr6->addCell(Converter::cmToTwip(17.4), ['gridSpan' => 2]);
        $v6c->addText('VI. Catatan Lain-Lain', $fBold, ['spaceAfter' => 10]);
        self::addMultilineText($v6c, self::mergeFieldText($doc, 'visum_6_catatan', ''), self::buildFontStyle($elStyles['visum_6_catatan'] ?? [], $fontName, $smallSize), ['spaceAfter' => 100, 'lineHeight' => $lineHeight]);

        $vr7 = $vt->addRow(null, ['cantSplit' => true]);
        $v7c = $vr7->addCell(Converter::cmToTwip(17.4), ['gridSpan' => 2]);
        $v7c->addText('VII. PERHATIAN :', $fBold, ['spaceAfter' => 20]);
        $v7c->addText(
            'PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba, serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan Keuangan Negara apabila negara menderita rugi akibat kesalahan, kelalaian, dan kealpaannya.',
            $fNorm,
            ['alignment' => Jc::BOTH, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
    }

    /**
     * 3. Built-in PhpWord builder for doc_type='sppd_uang_saku' (A4 Portrait, IMG_4814).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildUangSakuDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $pesertaBiaya = is_array($extra['peserta_biaya'] ?? null) ? $extra['peserta_biaya'] : [];
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(7.5, min(9.5, $fontSize - 1.0));
        $tblSize = max(7.0, $smallSize - 0.8);

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(1.2),
            'marginBottom' => Converter::cmToTwip(1.2),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ]);

        $topMeta = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 10]);
        $tmr = $topMeta->addRow();
        $tmr->addCell(Converter::cmToTwip(9.8));
        $tmc = $tmr->addCell(Converter::cmToTwip(7.6));
        $tmInner = $tmc->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 8]);
        $tr1 = $tmInner->addRow();
        $tr1->addCell(Converter::cmToTwip(2.6))->addText('TA', ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr1->addCell(Converter::cmToTwip(0.3))->addText(':', ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr1->addCell(Converter::cmToTwip(4.7))->addText(self::mergeFieldText($doc, 'ta_label', ''), ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr2 = $tmInner->addRow();
        $tr2->addCell(Converter::cmToTwip(2.6))->addText('Mata Anggaran', ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr2->addCell(Converter::cmToTwip(0.3))->addText(':', ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr2->addCell(Converter::cmToTwip(4.7))->addText(self::mergeFieldText($doc, 'mata_anggaran', '-'), ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $section->addText('', ['size' => 2], ['spaceAfter' => 60]);

        $section->addText(
            self::mergeFieldText($doc, 'title_line_1', 'DAFTAR PENERIMAAN PENGGANTIAN UANG SAKU'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['title_line_1'] ?? []), $fontName, $fontSize + 0.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
        );
        $section->addText(
            self::mergeFieldText($doc, 'title_line_2', 'DALAM RANGKA -'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['title_line_2'] ?? []), $fontName, $fontSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
        );
        $section->addText(
            'TANGGAL : ' . self::mergeFieldText($doc, 'tanggal_kegiatan', '-'),
            ['name' => $fontName, 'size' => $smallSize, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 10]
        );
        $section->addText(
            'Sesuai SPRINT Nomor : ' . self::mergeFieldText($doc, 'sprint_nomor', '-'),
            ['name' => $fontName, 'size' => $smallSize],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 100]
        );

        $tbl = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 40,
        ]);
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $tfBold = ['name' => $fontName, 'size' => $tblSize, 'bold' => true];
        $tfNorm = ['name' => $fontName, 'size' => $tblSize];
        $hr = $tbl->addRow();
        foreach ([
            [0.9, 'No'],
            [5.4, 'NAMA/NIP'],
            [2.1, 'JUMLAH HARI'],
            [2.7, 'PENERIMAAN PERHARI'],
            [2.9, 'JUMLAH YANG DITERIMA'],
            [3.4, 'NO.REKENING'],
        ] as [$w, $h]) {
            $hr->addCell(Converter::cmToTwip($w), ['valign' => 'center'])
                ->addText($h, $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        foreach ($pesertaBiaya as $idx => $p) {
            $pid = (int) ($p['id_peserta'] ?? 0);
            $r = $tbl->addRow();
            $r->addCell(Converter::cmToTwip(0.9))->addText((string) ($idx + 1), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $nc = $r->addCell(Converter::cmToTwip(5.4));
            $nc->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), self::buildFontStyle(array_merge(['bold' => true], $elStyles["peserta_{$pid}_nama"] ?? []), $fontName, $tblSize), ['spaceAfter' => 0]);
            $nc->addText(self::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), $tfNorm, ['spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(2.1))->addText(self::mergeFieldText($doc, "peserta_{$pid}_hari", '0 hari'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(2.7))->addText(self::mergeFieldText($doc, "peserta_{$pid}_tarif", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(2.9))->addText(self::mergeFieldText($doc, "peserta_{$pid}_jumlah", 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(3.4))->addText(self::mergeFieldText($doc, "peserta_{$pid}_rekening", '-'), $tfNorm, ['spaceAfter' => 0]);
        }

        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(11.1), ['gridSpan' => 4])->addText('JUMLAH TOTAL', $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.9))->addText(self::mergeFieldText($doc, 'total_diterima', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(3.4))->addText('', $tfNorm, ['spaceAfter' => 0]);

        $section->addText(
            'Terbilang : ' . self::mergeFieldText($doc, 'terbilang', 'Nol rupiah'),
            ['name' => $fontName, 'size' => $smallSize, 'italic' => true, 'bold' => true],
            ['spaceBefore' => 60, 'spaceAfter' => 140, 'lineHeight' => $lineHeight]
        );

        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sc1 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc1->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_atas', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc1->addTextBreak(3);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $sc2 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_kota_tgl', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc2->addTextBreak(3);
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 4. Built-in PhpWord builder for doc_type='sppd_rincian_biaya' (A4 Portrait; single verbatim IMG_4819.heic or Daftar Nominatif sub_id=0).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildRincianBiayaDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $isNominatif = !empty($extra['is_nominatif']);
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(8.0, min(9.8, $fontSize - 0.8));
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];

        if ($isNominatif) {
            $pesertaBiaya = is_array($extra['peserta_biaya'] ?? null) ? $extra['peserta_biaya'] : [];
            $tblSize = max(6.8, min(7.8, $smallSize - 1.0));
            $tfBold = ['name' => $fontName, 'size' => $tblSize, 'bold' => true];
            $tfHeadSmall = ['name' => $fontName, 'size' => max(6.2, $tblSize - 0.6), 'bold' => true];
            $tfNorm = ['name' => $fontName, 'size' => $tblSize];

            // A4 Landscape (29.7 x 21.0 cm, margins 1.2 cm => usable width 27.3 cm)
            $section = $phpWord->addSection([
                'orientation' => 'landscape',
                'pageSizeW' => (int) round(Converter::cmToTwip(29.7)),
                'pageSizeH' => (int) round(Converter::cmToTwip(21.0)),
                'marginTop' => Converter::cmToTwip(1.2),
                'marginBottom' => Converter::cmToTwip(1.2),
                'marginLeft' => Converter::cmToTwip(1.2),
                'marginRight' => Converter::cmToTwip(1.2),
            ]);

            $section->addText(
                self::mergeFieldText($doc, 'title', 'DAFTAR NOMINATIF PERJALANAN DINAS'),
                self::buildFontStyle(array_merge(['bold' => true, 'underline' => 'single'], $elStyles['title'] ?? []), $fontName, max(10.0, $fontSize + 0.5)),
                ['alignment' => Jc::CENTER, 'spaceAfter' => 140]
            );

            $metaTbl = $section->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 15]);
            $mr1 = $metaTbl->addRow();
            $mr1->addCell(Converter::cmToTwip(3.0))->addText('KODE SATKER', $fBold, ['spaceAfter' => 0]);
            $mr1->addCell(Converter::cmToTwip(0.4))->addText(':', $fBold, ['spaceAfter' => 0]);
            $mr1->addCell(Converter::cmToTwip(18.0))->addText(self::mergeFieldText($doc, 'kode_satker', '614816'), $fBold, ['spaceAfter' => 0]);
            $mr2 = $metaTbl->addRow();
            $mr2->addCell(Converter::cmToTwip(3.0))->addText('SATKER', $fBold, ['spaceAfter' => 0]);
            $mr2->addCell(Converter::cmToTwip(0.4))->addText(':', $fBold, ['spaceAfter' => 0]);
            $mr2->addCell(Converter::cmToTwip(18.0))->addText(self::mergeFieldText($doc, 'nama_satker', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'), $fBold, ['spaceAfter' => 0]);
            $section->addText('', [], ['spaceAfter' => 60]);

            // 12 leaf columns totaling exact 27.3 cm (LAMA PERJALANAN 2.2cm prevents mid-word break)
            $cw = [0.9, 3.8, 2.0, 2.6, 1.8, 1.8, 2.2, 2.2, 2.3, 2.2, 2.5, 3.0];
            $tbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 35]);

            $hBg = ['valign' => 'center'];
            $hr1 = $tbl->addRow();
            $hr1->addCell(Converter::cmToTwip($cw[0]), array_merge($hBg, ['vMerge' => 'restart']))->addText('NO', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[1]), array_merge($hBg, ['vMerge' => 'restart']))->addText('NAMA PEGAWAI', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[2]), array_merge($hBg, ['vMerge' => 'restart']))->addText('Pangkat/Gol', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[3]), array_merge($hBg, ['vMerge' => 'restart']))->addText('TUJUAN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[4] + $cw[5]), array_merge($hBg, ['gridSpan' => 2]))->addText('TANGGAL', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[6]), array_merge($hBg, ['vMerge' => 'restart']))->addText('LAMA PERJALANAN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[7] + $cw[8] + $cw[9]), array_merge($hBg, ['gridSpan' => 3]))->addText('BIAYA PERJALANAN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[10]), array_merge($hBg, ['vMerge' => 'restart']))->addText('JUMLAH TOTAL', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr1->addCell(Converter::cmToTwip($cw[11]), array_merge($hBg, ['vMerge' => 'restart']))->addText('KETERANGAN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

            $hr2 = $tbl->addRow();
            foreach ([0, 1, 2, 3] as $ci) {
                $hr2->addCell(Converter::cmToTwip($cw[$ci]), array_merge($hBg, ['vMerge' => 'continue']));
            }
            $hr2->addCell(Converter::cmToTwip($cw[4]), $hBg)->addText('BERANGKAT', $tfHeadSmall, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr2->addCell(Converter::cmToTwip($cw[5]), $hBg)->addText('KEMBALI', $tfHeadSmall, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr2->addCell(Converter::cmToTwip($cw[6]), array_merge($hBg, ['vMerge' => 'continue']));
            $hr2->addCell(Converter::cmToTwip($cw[7]), $hBg)->addText('UANG HARIAN', $tfHeadSmall, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr2->addCell(Converter::cmToTwip($cw[8]), $hBg)->addText('TRANSPORT PEGAWAI', $tfHeadSmall, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr2->addCell(Converter::cmToTwip($cw[9]), $hBg)->addText('PENGINAPAN', $tfHeadSmall, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr2->addCell(Converter::cmToTwip($cw[10]), array_merge($hBg, ['vMerge' => 'continue']));
            $hr2->addCell(Converter::cmToTwip($cw[11]), array_merge($hBg, ['vMerge' => 'continue']));

            foreach ($pesertaBiaya as $idx => $p) {
                $pid = (int) ($p['id_peserta'] ?? 0);
                $r = $tbl->addRow();
                $r->addCell(Converter::cmToTwip($cw[0]), ['valign' => 'center'])->addText((string) ($idx + 1), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[1]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), $tfBold, ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[2]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_pangkat_gol", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[3]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_tujuan", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[4]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_tgl_berangkat", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[5]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_tgl_kembali", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[6]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_lama", '1 Hari'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[7]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_uang_harian", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[8]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_transport", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[9]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_penginapan", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[10]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_jumlah", 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[11]), ['valign' => 'center'])->addText(self::mergeFieldText($doc, "peserta_{$pid}_keterangan", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            }

            $tr = $tbl->addRow();
            $lblWidth = $cw[0] + $cw[1] + $cw[2] + $cw[3] + $cw[4] + $cw[5] + $cw[6];
            $tr->addCell(Converter::cmToTwip($lblWidth), ['gridSpan' => 7])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[7]))->addText(self::mergeFieldText($doc, 'total_uang_harian', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[8]))->addText(self::mergeFieldText($doc, 'total_transport', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[9]))->addText(self::mergeFieldText($doc, 'total_penginapan', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[10]))->addText(self::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[11]))->addText('', $tfNorm, ['spaceAfter' => 0]);

            $section->addText('', [], ['spaceAfter' => 200]);

            $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
            $sr = $sig->addRow();
            $c1 = $sr->addCell(Converter::cmToTwip(13.65));
            $c1->addText(self::mergeFieldText($doc, 'ttd_kiri_judul', 'YANG MEMERINTAHKAN PERJALANAN DINAS'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c1->addText(self::mergeFieldText($doc, 'ttd_kiri_an', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c1->addText(self::mergeFieldText($doc, 'ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
            $c1->addTextBreak(3);
            $c1->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c1->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

            $c2 = $sr->addCell(Converter::cmToTwip(13.65));
            $c2->addText(self::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c2->addText(self::mergeFieldText($doc, 'ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
            $c2->addTextBreak(4);
            $c2->addText(self::mergeFieldText($doc, 'ttd_bendahara_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c2->addText(self::mergeFieldText($doc, 'ttd_bendahara_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
            return;
        }

        // Single participant mode — verbatim IMG_4819.heic (A4 Portrait, content width 17.4cm <= 9900 twips)
        $peserta = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
        $pid = (int) ($peserta['id_peserta'] ?? 0);
        $transportItems = is_array($extra['transport_items'] ?? null) ? $extra['transport_items'] : [];
        $hasBiayaLain = !empty($extra['has_biaya_lain']);
        $subSize = max(7.5, $smallSize - 0.5);
        $fSub = ['name' => $fontName, 'size' => $subSize];

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(1.3),
            'marginBottom' => Converter::cmToTwip(1.3),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ]);

        // Top-left bold uppercase text header (NO logo)
        $section->addText(
            self::mergeFieldText($doc, 'header_instansi_1', 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi_1'] ?? []), $fontName, $smallSize + 0.5),
            ['alignment' => Jc::START, 'spaceAfter' => 10, 'lineHeight' => 1.05]
        );
        $section->addText(
            self::mergeFieldText($doc, 'header_instansi_2', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi_2'] ?? []), $fontName, $smallSize + 0.5),
            ['alignment' => Jc::START, 'spaceAfter' => 120, 'lineHeight' => 1.05]
        );

        // Centered bold title (NO underline)
        $section->addText(
            self::mergeFieldText($doc, 'title', 'RINCIAN BIAYA PERJALANAN DINAS'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.0),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 120]
        );

        // 2-line metadata
        $metaTbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 15]);
        $mr1 = $metaTbl->addRow();
        $mr1->addCell(Converter::cmToTwip(4.4))->addText('Lampiran SPPD Nomor', $fNorm, ['spaceAfter' => 0]);
        $mr1->addCell(Converter::cmToTwip(0.4))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $mr1->addCell(Converter::cmToTwip(12.6))->addText(self::mergeFieldText($doc, 'nomor_spd_lampiran', '-'), self::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_spd_lampiran'] ?? []), $fontName, $smallSize), ['spaceAfter' => 0]);
        $mr2 = $metaTbl->addRow();
        $mr2->addCell(Converter::cmToTwip(4.4))->addText('Tanggal', $fNorm, ['spaceAfter' => 0]);
        $mr2->addCell(Converter::cmToTwip(0.4))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $mr2->addCell(Converter::cmToTwip(12.6))->addText(self::mergeFieldText($doc, 'tanggal_spd_lampiran', '-'), self::buildFontStyle($elStyles['tanggal_spd_lampiran'] ?? [], $fontName, $smallSize), ['spaceAfter' => 0]);

        $section->addText('', [], ['spaceAfter' => 60]);

        $tbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50]);
        $hr = $tbl->addRow();
        foreach ([[1.1, 'No.'], [10.1, 'PERINCIAN BIAYA'], [3.3, 'JUMLAH'], [2.9, 'KETERANGAN']] as [$w, $h]) {
            $hr->addCell(Converter::cmToTwip($w), ['valign' => 'center'])->addText($h, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        // Helper for inner borderless sub-lines inside PERINCIAN BIAYA
        $addSubItems = static function (\PhpOffice\PhpWord\Element\Cell $cell, string $heading, array $lines) use ($fBold, $fSub): void {
            $cell->addText($heading, $fBold, ['spaceAfter' => 20]);
            $sub = $cell->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 10]);
            foreach ($lines as [$lbl, $amt]) {
                $sr = $sub->addRow();
                $sr->addCell(Converter::cmToTwip(6.9))->addText($lbl, $fSub, ['spaceAfter' => 0, 'lineHeight' => 1.1]);
                $sr->addCell(Converter::cmToTwip(2.8))->addText($amt, $fSub, ['alignment' => Jc::END, 'spaceAfter' => 0, 'lineHeight' => 1.1]);
            }
        };

        // 1. Transportasi
        $transLines = [];
        if ($transportItems !== []) {
            foreach ($transportItems as $tItem) {
                $transLines[] = [
                    self::mergeFieldText($doc, (string) ($tItem['rute_key'] ?? ''), '-'),
                    self::mergeFieldText($doc, (string) ($tItem['nom_key'] ?? ''), 'Rp 0,00'),
                ];
            }
        } else {
            $transLines[] = [
                self::mergeFieldText($doc, 'trans_flat_rute', 'Biaya Transportasi'),
                self::mergeFieldText($doc, 'trans_flat_nominal', 'Rp 0,00'),
            ];
        }
        $r1 = $tbl->addRow();
        $r1->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('1', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $addSubItems($r1->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Transportasi', $transLines);
        $r1->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_transport_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $r1->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_transport_ket', ''), $fNorm, ['spaceAfter' => 0]);

        // 2. Uang Harian
        $r2 = $tbl->addRow();
        $r2->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('2', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $addSubItems($r2->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Uang Harian', [[
            self::mergeFieldText($doc, 'rincian_uh_rincian', '-'),
            self::mergeFieldText($doc, 'rincian_uh_subjml', 'Rp 0,00'),
        ]]);
        $r2->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_uh_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $r2->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_uh_ket', ''), $fNorm, ['spaceAfter' => 0]);

        // 3. Penginapan
        $r3 = $tbl->addRow();
        $r3->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('3', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $addSubItems($r3->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Penginapan', [[
            self::mergeFieldText($doc, 'rincian_penginapan_rincian', '-'),
            self::mergeFieldText($doc, 'rincian_penginapan_subjml', 'Rp 0,00'),
        ]]);
        $r3->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_penginapan_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $r3->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_penginapan_ket', ''), $fNorm, ['spaceAfter' => 0]);

        // 4. Biaya Lain-lain (ONLY when > 0)
        if ($hasBiayaLain) {
            $r4 = $tbl->addRow();
            $r4->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('4', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $addSubItems($r4->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Biaya Lain-lain', [[
                self::mergeFieldText($doc, 'rincian_lain_rincian', 'Biaya Lain-lain'),
                self::mergeFieldText($doc, 'rincian_lain_subjml', 'Rp 0,00'),
            ]]);
            $r4->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_lain_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r4->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(self::mergeFieldText($doc, 'rincian_lain_ket', ''), $fNorm, ['spaceAfter' => 0]);
        }

        // Row JUMLAH (no row number)
        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(1.1))->addText('', $fNorm, ['spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(10.1))->addText('JUMLAH', $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.9))->addText('', $fNorm, ['spaceAfter' => 0]);

        // Row Terbilang (merged cols 3+4, zero fill, bold PHP-uppercased)
        $terbRow = $tbl->addRow();
        $terbRow->addCell(Converter::cmToTwip(1.1))->addText('', $fNorm, ['spaceAfter' => 0]);
        $terbRow->addCell(Converter::cmToTwip(10.1))->addText('Terbilang', $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $terbRow->addCell(Converter::cmToTwip(6.2), ['gridSpan' => 2])->addText(
            self::mergeFieldText($doc, 'terbilang', 'NOL RUPIAH'),
            ['name' => $fontName, 'size' => $subSize, 'bold' => true],
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );

        // Dual Signatures (BOTH LEFT-ALIGNED Jc::START)
        $section->addTextBreak(1);
        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sc1 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc1->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc1->addText('Telah dibayar sejumlah', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'dibayar_sejumlah', 'Rp 0'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 25]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_bendahara_jabatan', 'Bendahara Pengeluaran'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc1->addTextBreak(3);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_bendahara_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_bendahara_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $sc2 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc2->addText(self::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText('Telah Menerima jumlah uang sebesar', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, 'diterima_sebesar', 'Rp 0'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 25]);
        $sc2->addText('Yang Menerima', $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc2->addTextBreak(3);
        $sc2->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, "peserta_{$pid}_nip", 'NIP. -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        // Thick black horizontal divider + PERHITUNGAN SPPD RAMPUNG
        $section->addText('', [], ['spaceBefore' => 120, 'spaceAfter' => 60, 'borderTopSize' => 18, 'borderTopColor' => '000000']);
        $section->addText('PERHITUNGAN SPPD RAMPUNG', array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 60]);
        $rt = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        foreach ([
            ['Menetapkan sejumlah', 'rampung_ditetapkan'],
            ['yang telah dibayar semula', 'rampung_semula'],
            ['Sisa Kurang / Lebih', 'rampung_sisa'],
        ] as [$lbl, $key]) {
            $rr = $rt->addRow();
            $rr->addCell(Converter::cmToTwip(7.8))->addText($lbl, $key === 'rampung_sisa' ? $fBold : $fNorm, ['spaceAfter' => 10]);
            $rr->addCell(Converter::cmToTwip(0.5))->addText(':', $fNorm, ['spaceAfter' => 10]);
            $rr->addCell(Converter::cmToTwip(9.1))->addText(self::mergeFieldText($doc, $key, $key === 'rampung_sisa' ? 'NIHIL' : 'Rp 0'), $fBold, ['spaceAfter' => 10]);
        }

        // Bottom-right PPK Signature (positioned right, text LEFT-ALIGNED Jc::START)
        $section->addTextBreak(1);
        $ps = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $pr = $ps->addRow();
        $pr->addCell(Converter::cmToTwip(9.4));
        $pc = $pr->addCell(Converter::cmToTwip(8.0));
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_atas_1', 'AN. KEPALA KANTOR PENCARIAN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_atas_2', 'DAN PERTOLONGAN KENDARI'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'PEJABAT PEMBUAT KOMITMEN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $pc->addTextBreak(3);
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 5. Built-in PhpWord builder for doc_type='sppd_sptjm' (verbatim Spec §9.5 / IMG_4813, A4 Portrait + preview mode).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildSptjmDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $isPreview = !empty($extra['is_preview']);
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(8.5, min(10.0, $fontSize - 0.5));
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(1.6),
            'marginBottom' => Converter::cmToTwip(1.5),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ]);

        if ($isPreview) {
            $section->addText(
                '[PRATINJAU DRAFT — Nomor resmi KU.006/... diterbitkan otomatis saat status Selesai]',
                ['name' => $fontName, 'size' => 8.0, 'italic' => true, 'color' => '92400E'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 80]
            );
        }

        $section->addText(
            self::mergeFieldText($doc, 'title', 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'),
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.0),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
        );
        $section->addText(
            'NOMOR: ' . self::mergeFieldText($doc, 'nomor_dokumen', '-'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $fontSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 150]
        );

        $idTbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 25]);
        foreach ([
            ['1.', 'Nama Satuan Kerja', 'nama_satker'],
            ['2.', 'Kode Satuan Kerja', 'kode_satker'],
            ['3.', 'Tanggal dan Nomor DIPA', 'tgl_nomor_dipa'],
            ['4.', 'Klasifikasi Anggaran', 'klasifikasi_anggaran'],
        ] as [$num, $lbl, $key]) {
            $ir = $idTbl->addRow();
            $ir->addCell(Converter::cmToTwip(0.8))->addText($num, $fBold, ['spaceAfter' => 0]);
            $ir->addCell(Converter::cmToTwip(5.8))->addText($lbl, $fNorm, ['spaceAfter' => 0]);
            $ir->addCell(Converter::cmToTwip(0.5))->addText(':', $fNorm, ['spaceAfter' => 0]);
            $ir->addCell(Converter::cmToTwip(10.3))->addText(self::mergeFieldText($doc, $key, '-'), self::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize), ['spaceAfter' => 0]);
        }

        $section->addTextBreak(1);
        $section->addText(
            self::mergeFieldText($doc, 'paragraf_pembuka', ''),
            self::buildFontStyle($elStyles['paragraf_pembuka'] ?? [], $fontName, $fontSize),
            ['alignment' => Jc::BOTH, 'lineHeight' => $lineHeight, 'spaceAfter' => 120]
        );

        $tbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 40]);
        $tSize = max(7.5, $smallSize - 0.5);
        $tfBold = ['name' => $fontName, 'size' => $tSize, 'bold' => true];
        $tfNorm = ['name' => $fontName, 'size' => $tSize];

        $h1 = $tbl->addRow();
        $h1->addCell(Converter::cmToTwip(0.9), ['vMerge' => 'restart', 'valign' => 'center'])->addText('No', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(1.9), ['vMerge' => 'restart', 'valign' => 'center'])->addText('MAK', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(3.0), ['vMerge' => 'restart', 'valign' => 'center'])->addText('PENERIMA', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(5.4), ['vMerge' => 'restart', 'valign' => 'center'])->addText('URAIAN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(2.6), ['vMerge' => 'restart', 'valign' => 'center'])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(3.6), ['gridSpan' => 2, 'valign' => 'center'])->addText('Pajak yang di pungut bendahara pengeluaran', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $h2 = $tbl->addRow();
        $h2->addCell(Converter::cmToTwip(0.9), ['vMerge' => 'continue']);
        $h2->addCell(Converter::cmToTwip(1.9), ['vMerge' => 'continue']);
        $h2->addCell(Converter::cmToTwip(3.0), ['vMerge' => 'continue']);
        $h2->addCell(Converter::cmToTwip(5.4), ['vMerge' => 'continue']);
        $h2->addCell(Converter::cmToTwip(2.6), ['vMerge' => 'continue']);
        $h2->addCell(Converter::cmToTwip(1.8))->addText('PPN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h2->addCell(Converter::cmToTwip(1.8))->addText('PPH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $dr = $tbl->addRow();
        $dr->addCell(Converter::cmToTwip(0.9))->addText('1', $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.9))->addText(self::mergeFieldText($doc, 'row_mak', '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(3.0))->addText(self::mergeFieldText($doc, 'penerima', '-'), self::buildFontStyle($elStyles['penerima'] ?? [], $fontName, $tSize), ['spaceAfter' => 0]);
        self::addMultilineText($dr->addCell(Converter::cmToTwip(5.4)), self::mergeFieldText($doc, 'uraian', '-'), self::buildFontStyle($elStyles['uraian'] ?? [], $fontName, $tSize), ['spaceAfter' => 0, 'lineHeight' => 1.15]);
        $dr->addCell(Converter::cmToTwip(2.6))->addText(self::mergeFieldText($doc, 'jumlah', 'Rp 0'), self::buildFontStyle(array_merge(['bold' => true], $elStyles['jumlah'] ?? []), $fontName, $tSize), ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.8))->addText(self::mergeFieldText($doc, 'ppn', 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.8))->addText(self::mergeFieldText($doc, 'pph', 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);

        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(11.2), ['gridSpan' => 4])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.6))->addText(self::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(1.8))->addText(self::mergeFieldText($doc, 'total_ppn', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(1.8))->addText(self::mergeFieldText($doc, 'total_pph', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);

        $section->addTextBreak(1);
        $section->addText(
            self::mergeFieldText($doc, 'paragraf_penutup_1', ''),
            self::buildFontStyle($elStyles['paragraf_penutup_1'] ?? [], $fontName, $fontSize),
            ['alignment' => Jc::BOTH, 'lineHeight' => $lineHeight, 'spaceAfter' => 100]
        );
        $section->addText(
            self::mergeFieldText($doc, 'paragraf_penutup_2', 'Demikian surat pernyataan ini dibuat dengan sebenarnya.'),
            self::buildFontStyle($elStyles['paragraf_penutup_2'] ?? [], $fontName, $fontSize),
            ['spaceAfter' => 160]
        );

        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sr->addCell(Converter::cmToTwip(9.4));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $sc->addText(self::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 15]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_kpa', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * Built-in PhpWord builder for doc_type='cuti' (Blocks I-VIII mirroring doc_cuti.php).
     *
     * @param array<string, mixed> $doc
     */
    private static function buildCutiDocument(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $baseSize = min(9.5, max(8.0, $fontSize - 1.0));
        $smallSize = min(8.2, max(7.2, $baseSize - 1.0));

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(0.55),
            'marginBottom' => Converter::cmToTwip(0.55),
            'marginLeft' => Converter::cmToTwip(1.4),
            'marginRight' => Converter::cmToTwip(1.4),
        ]);

        self::addKopInstansi($section, $meta, $fontName, 18.2);

        $tglSurat = self::mergeFieldText($doc, 'tanggal_surat', '');
        $section->addText(
            $tglSurat,
            self::buildFontStyle($elStyles['tanggal_surat'] ?? [], $fontName, $baseSize),
            ['alignment' => Jc::END, 'spaceAfter' => 10, 'lineHeight' => 1.0]
        );

        $kepadaYth = self::mergeFieldText($doc, 'kepada_yth', 'Yth. Kepala Kantor');
        $kepadaKota = self::mergeFieldText($doc, 'kepada_kota', 'KENDARI');
        $section->addText('Kepada', ['name' => $fontName, 'size' => $baseSize], ['spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText($kepadaYth, self::buildFontStyle($elStyles['kepada_yth'] ?? [], $fontName, $baseSize), ['spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText('Di', ['name' => $fontName, 'size' => $baseSize], ['spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText('    ' . $kepadaKota, self::buildFontStyle($elStyles['kepada_kota'] ?? [], $fontName, $baseSize), ['spaceAfter' => 25, 'lineHeight' => 1.0]);

        $title = self::mergeFieldText($doc, 'title', 'FORMULIR PERMINTAAN DAN PEMBERIAN CUTI');
        $nomorDok = self::mergeFieldText($doc, 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? 'SIC. -'));
        $section->addText(
            $title,
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => 'single'], $elStyles['title'] ?? []), $fontName, $baseSize + 0.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.0]
        );
        $section->addText(
            'NOMOR : ' . $nomorDok,
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $baseSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 25, 'lineHeight' => 1.0]
        );

        $tblStyle = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 10,
            'cellMarginBottom' => 10,
            'cellMarginLeft' => 50,
            'cellMarginRight' => 50,
        ];
        $rowNoSplit = ['cantSplit' => true];
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $pCompact = ['spaceAfter' => 0, 'lineHeight' => 1.0];
        $pHdr = ['spaceAfter' => 0, 'lineHeight' => 1.0, 'keepNext' => true];
        $pCenter = ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.0];
        $addSpacer = static fn () => $section->addText('', ['size' => 1], ['spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 0.15]);

        // I. DATA PEGAWAI (18.2 cm total: 2.9 + 6.2 + 2.9 + 6.2)
        $t1 = $section->addTable($tblStyle);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 4])->addText('I. DATA PEGAWAI', $fBold, $pHdr);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(Converter::cmToTwip(2.9))->addText('Nama', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_nama', '-'), self::buildFontStyle($elStyles['pegawai_nama'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addCell(Converter::cmToTwip(2.9))->addText('NIP', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_nip', '-'), self::buildFontStyle($elStyles['pegawai_nip'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(Converter::cmToTwip(2.9))->addText('Jabatan', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_jabatan', '-'), self::buildFontStyle($elStyles['pegawai_jabatan'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addCell(Converter::cmToTwip(2.9))->addText('Masa Kerja', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_masa_kerja', '-'), self::buildFontStyle($elStyles['pegawai_masa_kerja'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(Converter::cmToTwip(2.9))->addText('Unit Kerja', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(15.3), ['gridSpan' => 3])->addText(self::mergeFieldText($doc, 'pegawai_unit_kerja', '-'), self::buildFontStyle($elStyles['pegawai_unit_kerja'] ?? [], $fontName, $smallSize), $pCompact);

        $addSpacer();

        // II. JENIS CUTI (18.2 cm total: 7.5 + 1.6 + 7.5 + 1.6)
        $selectedJenisId = (int) ($meta['selected_jenis_id'] ?? 0);
        $jenisItems = is_array($extra['jenis_list'] ?? null) ? $extra['jenis_list'] : [];
        if ($jenisItems === []) {
            $jenisItems = [
                ['id_jenis' => 1, 'nama_jenis' => 'Cuti Tahunan'],
                ['id_jenis' => 2, 'nama_jenis' => 'Cuti Besar'],
                ['id_jenis' => 3, 'nama_jenis' => 'Cuti Sakit'],
                ['id_jenis' => 4, 'nama_jenis' => 'Cuti Melahirkan'],
                ['id_jenis' => 5, 'nama_jenis' => 'Cuti Karena Alasan Penting'],
                ['id_jenis' => 6, 'nama_jenis' => 'Cuti Bersama'],
            ];
        }
        $t2 = $section->addTable($tblStyle);
        $t2->addRow(null, $rowNoSplit);
        $t2->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 4])->addText('II. JENIS CUTI YANG DIAMBIL', $fBold, $pHdr);
        for ($i = 0; $i < count($jenisItems); $i += 2) {
            $left = $jenisItems[$i];
            $right = $jenisItems[$i + 1] ?? null;
            $t2->addRow(null, $rowNoSplit);
            $lKey = 'jenis_centang_' . (int) $left['id_jenis'];
            $lDefault = ((int) $left['id_jenis'] === $selectedJenisId) ? '√' : '-';
            $t2->addCell(Converter::cmToTwip(7.5))->addText(($i + 1) . '. ' . (string) $left['nama_jenis'], $fNorm, $pCompact);
            $t2->addCell(Converter::cmToTwip(1.6))->addText(
                self::mergeFieldText($doc, $lKey, $lDefault),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles[$lKey] ?? []), $fontName, $smallSize),
                self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$lKey] ?? []), 1.05)
            );
            if ($right !== null) {
                $rKey = 'jenis_centang_' . (int) $right['id_jenis'];
                $rDefault = ((int) $right['id_jenis'] === $selectedJenisId) ? '√' : '-';
                $t2->addCell(Converter::cmToTwip(7.5))->addText(($i + 2) . '. ' . (string) $right['nama_jenis'], $fNorm, $pCompact);
                $t2->addCell(Converter::cmToTwip(1.6))->addText(
                    self::mergeFieldText($doc, $rKey, $rDefault),
                    self::buildFontStyle(array_merge(['bold' => true], $elStyles[$rKey] ?? []), $fontName, $smallSize),
                    self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$rKey] ?? []), 1.05)
                );
            } else {
                $t2->addCell(Converter::cmToTwip(7.5))->addText('', $fNorm, $pCompact);
                $t2->addCell(Converter::cmToTwip(1.6))->addText('-', $fNorm, $pCenter);
            }
        }

        $addSpacer();

        // III. ALASAN CUTI (18.2 cm)
        $t3 = $section->addTable($tblStyle);
        $t3->addRow(null, $rowNoSplit);
        $t3->addCell(Converter::cmToTwip(18.2))->addText('III. ALASAN CUTI', $fBold, $pHdr);
        $t3->addRow(Converter::cmToTwip(0.45), $rowNoSplit);
        self::addMultilineText(
            $t3->addCell(Converter::cmToTwip(18.2)),
            self::mergeFieldText($doc, 'alasan', '-'),
            self::buildFontStyle($elStyles['alasan'] ?? [], $fontName, $smallSize),
            self::buildParagraphStyle($elStyles['alasan'] ?? [], 1.1)
        );

        $addSpacer();

        // IV. LAMANYA CUTI (18.2 cm: 7.3 + 2.6 + 3.6 + 1.1 + 3.6)
        $t4 = $section->addTable($tblStyle);
        $t4->addRow(null, $rowNoSplit);
        $t4->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 5])->addText('IV. LAMANYA CUTI', $fBold, $pHdr);
        $t4->addRow(null, $rowNoSplit);
        $t4->addCell(Converter::cmToTwip(7.3))->addText(self::mergeFieldText($doc, 'lama_cuti_label', '-'), self::buildFontStyle($elStyles['lama_cuti_label'] ?? [], $fontName, $smallSize), $pCompact);
        $t4->addCell(Converter::cmToTwip(2.6))->addText('Mulai tanggal', $fNorm, $pCompact);
        $t4->addCell(Converter::cmToTwip(3.6))->addText(self::mergeFieldText($doc, 'tgl_mulai_label', '-'), self::buildFontStyle($elStyles['tgl_mulai_label'] ?? [], $fontName, $smallSize), $pCenter);
        $t4->addCell(Converter::cmToTwip(1.1))->addText('s.d', $fNorm, $pCenter);
        $t4->addCell(Converter::cmToTwip(3.6))->addText(self::mergeFieldText($doc, 'tgl_selesai_label', '-'), self::buildFontStyle($elStyles['tgl_selesai_label'] ?? [], $fontName, $smallSize), $pCenter);

        $addSpacer();

        // V. CATATAN CUTI (18.2 cm: 2.4 + 2.4 + 3.4 + 7.5 + 2.5)
        $t5 = $section->addTable($tblStyle);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 5])->addText('V. CATATAN CUTI', $fBold, $pHdr);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(Converter::cmToTwip(8.2), ['gridSpan' => 3])->addText('1. CUTI TAHUNAN', $fBold, $pCompact);
        $t5->addCell(Converter::cmToTwip(7.5))->addText('2. CUTI BESAR', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(Converter::cmToTwip(2.4))->addText('Tahun', $fBold, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText('Sisa', $fBold, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.4))->addText('Keterangan', $fBold, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.5))->addText('3. CUTI SAKIT', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(Converter::cmToTwip(2.4))->addText('N-2', $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText(self::mergeFieldText($doc, 'catatan_n2_sisa', '0'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.4))->addText(self::mergeFieldText($doc, 'catatan_n2_ket', '-'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.5))->addText('4. CUTI MELAHIRKAN', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(Converter::cmToTwip(2.4))->addText('N-1', $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText(self::mergeFieldText($doc, 'catatan_n1_sisa', '0'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.4))->addText(self::mergeFieldText($doc, 'catatan_n1_ket', '-'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.5))->addText('5. CUTI KARENA ALASAN PENTING', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(Converter::cmToTwip(2.4))->addText('N', $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText(self::mergeFieldText($doc, 'catatan_n_sisa', '12'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.4))->addText(self::mergeFieldText($doc, 'catatan_n_ket', '-'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.5))->addText('6. CUTI BERSAMA / LAINNYA', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);

        $addSpacer();

        // VI. ALAMAT SELAMA MENJALANKAN CUTI (18.2 cm: 9.1 + 2.0 + 7.1)
        $t6 = $section->addTable($tblStyle);
        $t6->addRow(null, $rowNoSplit);
        $t6->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 3])->addText('VI. ALAMAT SELAMA MENJALANKAN CUTI', $fBold, $pHdr);
        $t6->addRow(null, $rowNoSplit);
        $t6->addCell(Converter::cmToTwip(9.1), ['vMerge' => 'restart', 'valign' => 'top'])
            ->addText(self::mergeFieldText($doc, 'alamat_selama_cuti', '-'), self::buildFontStyle($elStyles['alamat_selama_cuti'] ?? [], $fontName, $smallSize), $pCompact);
        $t6->addCell(Converter::cmToTwip(2.0))->addText('TLP', $fBold, $pCompact);
        $t6->addCell(Converter::cmToTwip(7.1))->addText(self::mergeFieldText($doc, 'no_hp', '-'), $fNorm, $pCompact);
        $t6->addRow(null, $rowNoSplit);
        $t6->addCell(Converter::cmToTwip(9.1), ['vMerge' => 'continue']);
        $sig6 = $t6->addCell(Converter::cmToTwip(9.1), ['gridSpan' => 2]);
        $sig6->addText('Hormat saya,', $fNorm, $pCenter);
        $sig6->addText('', ['size' => 2], ['spaceAfter' => 130, 'lineHeight' => 0.8]);
        $sig6->addText(self::mergeFieldText($doc, 'ttd_pemohon_nama', '-'), $fBold, $pCenter);
        $sig6->addText(self::mergeFieldText($doc, 'ttd_pemohon_nip', '-'), $fNorm, $pCenter);

        $addSpacer();

        // VII. PERTIMBANGAN ATASAN LANGSUNG (symmetric 4 × 4.55 = 18.2 cm; sig row 9.1 + 9.1 cm)
        $t7 = $section->addTable($tblStyle);
        $t7->addRow(null, $rowNoSplit);
        $t7->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 4])->addText('VII. PERTIMBANGAN ATASAN LANGSUNG', $fBold, $pHdr);
        $t7->addRow(null, $rowNoSplit);
        foreach (['DISETUJUI', 'PERUBAHAN', 'DITANGGUHKAN', 'TIDAK DISETUJUI'] as $lbl) {
            $t7->addCell(Converter::cmToTwip(4.55))->addText($lbl, $fBold, $pCenter);
        }
        $t7->addRow(Converter::cmToTwip(0.32), $rowNoSplit);
        for ($c = 1; $c <= 4; $c++) {
            $optKey = 'atasan_opt_' . $c;
            $t7->addCell(Converter::cmToTwip(4.55))->addText(
                self::mergeFieldText($doc, $optKey, ''),
                self::buildFontStyle($elStyles[$optKey] ?? [], $fontName, $smallSize),
                self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$optKey] ?? []), 1.0)
            );
        }
        $t7->addRow(null, $rowNoSplit);
        $t7->addCell(Converter::cmToTwip(9.1), ['gridSpan' => 2])->addText('', $fNorm, $pCompact);
        $sig7 = $t7->addCell(Converter::cmToTwip(9.1), ['gridSpan' => 2]);
        $sig7->addText(self::mergeFieldText($doc, 'ttd_atasan_jabatan', 'Atasan Langsung'), $fNorm, $pCenter);
        $sig7->addText('', ['size' => 2], ['spaceAfter' => 130, 'lineHeight' => 0.8]);
        $sig7->addText(self::mergeFieldText($doc, 'ttd_atasan_nama', '................................'), $fBold, $pCenter);
        $sig7->addText(self::mergeFieldText($doc, 'ttd_atasan_nip', 'NIP. ........................'), $fNorm, $pCenter);

        $addSpacer();

        // VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI (symmetric 4 × 4.55 = 18.2 cm; sig row 9.1 + 9.1 cm)
        $t8 = $section->addTable($tblStyle);
        $t8->addRow(null, $rowNoSplit);
        $t8->addCell(Converter::cmToTwip(18.2), ['gridSpan' => 4])->addText('VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI', $fBold, $pHdr);
        $t8->addRow(null, $rowNoSplit);
        foreach (['DISETUJUI', 'PERUBAHAN', 'DITANGGUHKAN', 'TIDAK DISETUJUI'] as $lbl) {
            $t8->addCell(Converter::cmToTwip(4.55))->addText($lbl, $fBold, $pCenter);
        }
        $t8->addRow(Converter::cmToTwip(0.32), $rowNoSplit);
        for ($c = 1; $c <= 4; $c++) {
            $optKey = 'pejabat_opt_' . $c;
            $t8->addCell(Converter::cmToTwip(4.55))->addText(
                self::mergeFieldText($doc, $optKey, ''),
                self::buildFontStyle($elStyles[$optKey] ?? [], $fontName, $smallSize),
                self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$optKey] ?? []), 1.0)
            );
        }
        $t8->addRow(null, $rowNoSplit);
        $t8->addCell(Converter::cmToTwip(9.1), ['gridSpan' => 2])->addText('', $fNorm, $pCompact);
        $sig8 = $t8->addCell(Converter::cmToTwip(9.1), ['gridSpan' => 2]);
        $sig8->addText(self::mergeFieldText($doc, 'ttd_pejabat_jabatan', 'Kepala Kantor'), $fNorm, $pCenter);
        $sig8->addText('', ['size' => 2], ['spaceAfter' => 130, 'lineHeight' => 0.8]);
        $sig8->addText(self::mergeFieldText($doc, 'ttd_pejabat_nama', '................................'), $fBold, $pCenter);
        $sig8->addText(self::mergeFieldText($doc, 'ttd_pejabat_nip', 'NIP. ........................'), $fNorm, $pCenter);

        $fNote = ['name' => $fontName, 'size' => 6.8];
        $pNote = ['spaceAfter' => 0, 'lineHeight' => 1.0];
        $section->addText('Catatan :', ['name' => $fontName, 'size' => 6.8, 'bold' => true], ['spaceBefore' => 20, 'spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText('1. Coret yang tidak perlu', $fNote, $pNote);
        $section->addText('2. Pilih salah satu dengan memberi tanda centang (√)', $fNote, $pNote);
        $section->addText('3. Diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan cuti', $fNote, $pNote);
        $section->addText('4. Diberikan tanda centang dan alasannya', $fNote, $pNote);
        $section->addText('(N = Cuti tahun berjalan; N-1 = Sisa cuti 1 tahun sebelumnya; N-2 = Sisa cuti 2 tahun sebelumnya)', $fNote, $pNote);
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
            'pageSizeW' => Converter::cmToTwip($orientation === 'landscape' ? 29.7 : 21.0),
            'pageSizeH' => Converter::cmToTwip($orientation === 'landscape' ? 21.0 : 29.7),
            'marginTop' => Converter::cmToTwip(1.5),
            'marginBottom' => Converter::cmToTwip(1.5),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.5),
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
                        $tbl->addCell(Converter::cmToTwip(5.5))->addText(
                            (string) ($kv['label'] ?? ''),
                            ['name' => $fontName, 'size' => $fontSize, 'bold' => true]
                        );
                        $tbl->addCell(Converter::cmToTwip(12.2))->addText(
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
                $tbl->addCell(Converter::cmToTwip(5.5))->addText(
                    $label,
                    ['name' => $fontName, 'size' => $fontSize, 'bold' => true]
                );
                $cell = $tbl->addCell(Converter::cmToTwip(12.2));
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
    private static function addMultilineText($container, string $text, array $fontStyle, array $paraStyle): void
    {
        $lines = preg_split('/\r?\n/', $text) ?: [''];
        foreach ($lines as $line) {
            $container->addText($line, $fontStyle, $paraStyle);
        }
    }
}
