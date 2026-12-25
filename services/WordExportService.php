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
     * Add standard Basarnas / KPP Kendari kop header onto a PhpWord section.
     *
     * @param array<string, mixed> $meta
     */
    public static function addKopInstansi(
        \PhpOffice\PhpWord\Element\Section $section,
        array $meta,
        string $fontName
    ): void {
        $namaInstansi = strtoupper(trim((string) ($meta['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')));
        $namaUnit = strtoupper(trim((string) ($meta['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI')));
        $alamat = trim((string) ($meta['alamat_instansi'] ?? ''));
        $telp = trim((string) ($meta['telepon_instansi'] ?? ''));
        $email = trim((string) ($meta['email_instansi'] ?? ''));

        $logoRel = ltrim(str_replace('\\', '/', trim((string) ($meta['logo_path'] ?? ''))), '/');
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $logoAbs = '';
        if ($logoRel !== '' && !str_contains($logoRel, '..')) {
            $candidate = $root . '/' . $logoRel;
            if (is_file($candidate) && @getimagesize($candidate) !== false) {
                $logoAbs = $candidate;
            }
        }

        $kopTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderBottomSize' => 18,
            'borderBottomColor' => '000000',
            'cellMarginTop' => 40,
            'cellMarginBottom' => 80,
            'cellMarginLeft' => 40,
            'cellMarginRight' => 40,
        ]);
        $row = $kopTable->addRow();

        if ($logoAbs !== '') {
            $logoCell = $row->addCell(Converter::cmToTwip(2.2), ['valign' => 'center']);
            $logoCell->addImage($logoAbs, ['width' => 46, 'height' => 46, 'alignment' => Jc::CENTER]);
        }

        $textCellWidth = $logoAbs !== '' ? Converter::cmToTwip(15.6) : Converter::cmToTwip(17.8);
        $textCell = $row->addCell($textCellWidth, ['valign' => 'center']);
        $textCell->addText(
            $namaInstansi,
            ['name' => $fontName, 'size' => 11, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 20, 'lineHeight' => 1.1]
        );
        $textCell->addText(
            $namaUnit,
            ['name' => $fontName, 'size' => 10, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 20, 'lineHeight' => 1.1]
        );

        $contactParts = array_filter([$alamat, $telp !== '' ? "Telp: {$telp}" : '', $email !== '' ? "Email: {$email}" : '']);
        if ($contactParts !== []) {
            $textCell->addText(
                implode(' | ', $contactParts),
                ['name' => $fontName, 'size' => 8],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 20, 'lineHeight' => 1.05]
            );
        }

        $section->addTextBreak(1);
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
