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

    private static function ensureBuiltinBuilder(string $docType): void
    {
        $map = [
            'cuti' => 'buildCutiDocument',
            'sppd_spt' => 'buildSptDocument',
            'sppd_spd_kolektif' => 'buildSpdKolektifDocument',
            'sppd_mandiri' => 'buildSppdMandiriDocument',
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
        int $totalWidthCm
    ): void {
        $leftW = Converter::cmToTwip($totalWidthCm - 7.5);
        $rightW = Converter::cmToTwip(7.5);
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
            $ir->addCell(Converter::cmToTwip(1.8), ['valign' => 'center'])
                ->addImage($logoAbs, ['width' => 42, 'height' => 42]);
            $tc = $ir->addCell(Converter::cmToTwip($totalWidthCm - 9.5), ['valign' => 'center']);
            $tc->addText(
                self::mergeFieldText($doc, 'header_instansi', 'Badan Nasional Pencarian dan Pertolongan'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi'] ?? []), $fontName, min(11.0, $fontSize)),
                ['spaceAfter' => 15, 'lineHeight' => 1.05]
            );
            $tc->addText(
                self::mergeFieldText($doc, 'header_unit', 'Kantor Pencarian dan Pertolongan Kendari'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_unit'] ?? []), $fontName, max(8.5, $fontSize - 0.5)),
                ['spaceAfter' => 0, 'lineHeight' => 1.05]
            );
        } else {
            $leftCell->addText(
                self::mergeFieldText($doc, 'header_instansi', 'Badan Nasional Pencarian dan Pertolongan'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi'] ?? []), $fontName, min(11.0, $fontSize)),
                ['spaceAfter' => 15]
            );
            $leftCell->addText(
                self::mergeFieldText($doc, 'header_unit', 'Kantor Pencarian dan Pertolongan Kendari'),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles['header_unit'] ?? []), $fontName, max(8.5, $fontSize - 0.5)),
                ['spaceAfter' => 0]
            );
        }

        $rightCell = $row->addCell($rightW, ['valign' => 'top']);
        $rt = $rightCell->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 15]);
        foreach ([
            ['Lembar Ke', 'lembar_ke', ''],
            ['Kode No', 'kode_no', ''],
            ['Nomor', 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? '-')],
        ] as [$lbl, $key, $def]) {
            $rr = $rt->addRow();
            $rr->addCell(Converter::cmToTwip(2.2))->addText($lbl, ['name' => $fontName, 'size' => max(8.0, $fontSize - 1)], ['spaceAfter' => 0]);
            $rr->addCell(Converter::cmToTwip(0.4))->addText(':', ['name' => $fontName, 'size' => max(8.0, $fontSize - 1)], ['spaceAfter' => 0]);
            $rr->addCell(Converter::cmToTwip(4.9))->addText(
                self::mergeFieldText($doc, $key, $def),
                self::buildFontStyle(array_merge($key === 'nomor_dokumen' ? ['bold' => true] : [], $elStyles[$key] ?? []), $fontName, max(8.0, $fontSize - 1)),
                ['spaceAfter' => 0]
            );
        }
        $section->addText('', [], ['spaceAfter' => 40]);
    }

    /**
     * 1. Built-in PhpWord builder for doc_type='sppd_spt'.
     *
     * @param array<string, mixed> $doc
     */
    private static function buildSptDocument(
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

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(1.4),
            'marginBottom' => Converter::cmToTwip(1.4),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.6),
        ]);

        self::addKopInstansi($section, $meta, $fontName);

        $section->addText(
            self::mergeFieldText($doc, 'title', 'SURAT PERINTAH'),
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
        );
        $section->addText(
            'NOMOR : ' . self::mergeFieldText($doc, 'nomor_dokumen', '-'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $fontSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 140]
        );

        $tblDasar = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 30]);
        $rDasar = $tblDasar->addRow();
        $rDasar->addCell(Converter::cmToTwip(2.6))->addText('Dasar', ['name' => $fontName, 'size' => $fontSize, 'bold' => true]);
        $rDasar->addCell(Converter::cmToTwip(0.5))->addText(':', ['name' => $fontName, 'size' => $fontSize]);
        self::addMultilineText(
            $rDasar->addCell(Converter::cmToTwip(14.5)),
            self::mergeFieldText($doc, 'dasar', '-'),
            self::buildFontStyle($elStyles['dasar'] ?? [], $fontName, $fontSize),
            ['alignment' => Jc::BOTH, 'lineHeight' => $lineHeight, 'spaceAfter' => 40]
        );

        $section->addText(
            'MEMERINTAHKAN :',
            ['name' => $fontName, 'size' => $fontSize, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 100, 'spaceAfter' => 80]
        );

        $tblKepada = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 25]);
        foreach ($pesertaAll as $idx => $p) {
            $pid = (int) ($p['id_peserta'] ?? 0);
            $rows = [
                [$idx === 0 ? 'Kepada' : '', $idx === 0 ? ':' : '', ($idx + 1) . '.', 'Nama', self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), "peserta_{$pid}_nama", true],
                ['', '', '', 'NIP', self::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), "peserta_{$pid}_nip", false],
                ['', '', '', 'Pangkat / Gol.', self::mergeFieldText($doc, "peserta_{$pid}_pangkat", '-'), "peserta_{$pid}_pangkat", false],
                ['', '', '', 'Jabatan', self::mergeFieldText($doc, "peserta_{$pid}_jabatan", '-'), "peserta_{$pid}_jabatan", false],
            ];
            foreach ($rows as [$kLbl, $kCol, $numLbl, $fLbl, $val, $fKey, $bold]) {
                $r = $tblKepada->addRow();
                $r->addCell(Converter::cmToTwip(2.6))->addText($kLbl, ['name' => $fontName, 'size' => $fontSize, 'bold' => true], ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(0.5))->addText($kCol, ['name' => $fontName, 'size' => $fontSize], ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(0.8))->addText($numLbl, ['name' => $fontName, 'size' => $fontSize, 'bold' => true], ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(3.3))->addText($fLbl, ['name' => $fontName, 'size' => max(8.5, $fontSize - 0.5)], ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(0.4))->addText(':', ['name' => $fontName, 'size' => max(8.5, $fontSize - 0.5)], ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(10.0))->addText(
                    $val,
                    self::buildFontStyle(array_merge($bold ? ['bold' => true] : [], $elStyles[$fKey] ?? []), $fontName, max(8.5, $fontSize - 0.5)),
                    ['spaceAfter' => $fLbl === 'Jabatan' ? 50 : 0]
                );
            }
        }

        $section->addText('', [], ['spaceAfter' => 60]);
        $tblUntuk = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 30]);
        $rUntuk = $tblUntuk->addRow();
        $rUntuk->addCell(Converter::cmToTwip(2.6))->addText('Untuk', ['name' => $fontName, 'size' => $fontSize, 'bold' => true]);
        $rUntuk->addCell(Converter::cmToTwip(0.5))->addText(':', ['name' => $fontName, 'size' => $fontSize]);
        self::addMultilineText(
            $rUntuk->addCell(Converter::cmToTwip(14.5)),
            self::mergeFieldText($doc, 'untuk', '-'),
            self::buildFontStyle($elStyles['untuk'] ?? [], $fontName, $fontSize),
            ['alignment' => Jc::BOTH, 'lineHeight' => $lineHeight, 'spaceAfter' => 40]
        );

        $section->addTextBreak(1);
        $sigTbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sigTbl->addRow();
        $sr->addCell(Converter::cmToTwip(9.6));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $sc->addText('Dikeluarkan di : ' . self::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), ['name' => $fontName, 'size' => $fontSize], ['spaceAfter' => 10]);
        $sc->addText('Pada tanggal   : ' . self::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), ['name' => $fontName, 'size' => $fontSize], ['spaceAfter' => 60]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_spt_jabatan', 'Kepala Kantor'), self::buildFontStyle(array_merge(['bold' => true], $elStyles['ttd_spt_jabatan'] ?? []), $fontName, $fontSize), ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(self::mergeFieldText($doc, 'ttd_spt_nama', '................................'), self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['ttd_spt_nama'] ?? []), $fontName, $fontSize), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_spt_nip', 'NIP. ........................'), self::buildFontStyle($elStyles['ttd_spt_nip'] ?? [], $fontName, max(8.5, $fontSize - 0.5)), ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $tembusan = trim(self::mergeFieldText($doc, 'tembusan', ''));
        if ($tembusan !== '') {
            $section->addTextBreak(1);
            $section->addText('Tembusan :', ['name' => $fontName, 'size' => max(8.5, $fontSize - 0.5), 'bold' => true, 'underline' => 'single'], ['spaceAfter' => 20]);
            self::addMultilineText($section, $tembusan, self::buildFontStyle($elStyles['tembusan'] ?? [], $fontName, max(8.5, $fontSize - 0.5)), ['spaceAfter' => 15]);
        }
    }

    /**
     * 2. Built-in PhpWord builder for doc_type='sppd_spd_kolektif' (Landscape, IMG_4815).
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
        $smallSize = max(7.5, min(9.5, $fontSize - 1.5));

        $section = $phpWord->addSection([
            'orientation' => 'landscape',
            'pageSizeW' => Converter::cmToTwip(29.7),
            'pageSizeH' => Converter::cmToTwip(21.0),
            'marginTop' => Converter::cmToTwip(1.0),
            'marginBottom' => Converter::cmToTwip(1.0),
            'marginLeft' => Converter::cmToTwip(1.2),
            'marginRight' => Converter::cmToTwip(1.2),
        ]);

        self::addSpdHeader($section, $doc, $meta, $elStyles, $fontName, $fontSize, 27);

        $section->addText(
            self::mergeFieldText($doc, 'title', 'SURAT PERJALANAN DINAS (SPD)'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['title'] ?? []), $fontName, min(12.5, $fontSize + 0.5)),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 80]
        );

        $tblStyle = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 30,
            'cellMarginBottom' => 30,
            'cellMarginLeft' => 60,
            'cellMarginRight' => 60,
        ];
        $tbl = $section->addTable($tblStyle);
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $pC = ['spaceAfter' => 0, 'lineHeight' => min(1.2, $lineHeight)];

        $addRow = static function (string $num, string $label, string $val, string $key) use ($tbl, $fBold, $fNorm, $pC, $elStyles, $fontName, $smallSize, $doc): void {
            $r = $tbl->addRow();
            $r->addCell(Converter::cmToTwip(1.0))->addText($num, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(9.3))->addText($label, $fNorm, $pC);
            self::addMultilineText(
                $r->addCell(Converter::cmToTwip(17.0)),
                self::mergeFieldText($doc, $key, $val),
                self::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize),
                $pC
            );
        };

        $addRow('1.', 'Pejabat Pembuat Komitmen', 'Pejabat Pembuat Komitmen', 'ppk_label');
        $addRow('2.', 'Nama/NIP pegawai yang melaksanakan perjalanan dinas', '-', 'pegawai_nama_nip');
        $addRow(
            '3.',
            "a. Pangkat dan golongan\nb. Jabatan / Instansi\nc. Tingkat Biaya perjalanan dinas",
            'a. ' . self::mergeFieldText($doc, 'pangkat_golongan', '-')
            . "\nb. " . self::mergeFieldText($doc, 'jabatan_instansi', '-')
            . "\nc. " . self::mergeFieldText($doc, 'tingkat_biaya', 'C'),
            '__multi_3__'
        );
        $addRow('4.', 'Maksud perjalanan dinas', '-', 'maksud_perjalanan');
        $addRow('5.', 'Alat angkutan yang dipergunakan', '-', 'alat_angkutan');
        $addRow(
            '6.',
            "a. Tempat berangkat\nb. Tempat Tujuan",
            'a. ' . self::mergeFieldText($doc, 'tempat_berangkat', '-')
            . "\nb. " . self::mergeFieldText($doc, 'tempat_tujuan', '-'),
            '__multi_6__'
        );
        $addRow(
            '7.',
            "a. Lamanya Perjalanan Dinas\nb. Tanggal berangkat\nc. Tanggal harus kembali/tiba di tempat baru *)",
            'a. ' . self::mergeFieldText($doc, 'lama_hari', '-')
            . "\nb. " . self::mergeFieldText($doc, 'tgl_berangkat', '-')
            . "\nc. " . self::mergeFieldText($doc, 'tgl_kembali', '-'),
            '__multi_7__'
        );

        // Row 8: Pengikut 2-column numbered grid
        $r8 = $tbl->addRow();
        $r8->addCell(Converter::cmToTwip(1.0))->addText('8.', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $c8 = $r8->addCell(Converter::cmToTwip(26.3), ['gridSpan' => 2]);
        $c8->addText('Pengikut : Nama | Tanggal Lahir | Keterangan', $fBold, ['spaceAfter' => 20]);

        $perCol = max(6, (int) ceil(count($pesertaAll) / 2));
        $subTbl = $c8->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 4,
            'borderColor' => '000000',
            'cellMargin' => 25,
        ]);
        $hr = $subTbl->addRow();
        foreach ([0, 1] as $_side) {
            $hr->addCell(Converter::cmToTwip(0.9), ['bgColor' => 'F1F5F9'])->addText('No', ['name' => $fontName, 'size' => 7.5, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr->addCell(Converter::cmToTwip(5.5), ['bgColor' => 'F1F5F9'])->addText('Nama', ['name' => $fontName, 'size' => 7.5, 'bold' => true], ['spaceAfter' => 0]);
            $hr->addCell(Converter::cmToTwip(3.1), ['bgColor' => 'F1F5F9'])->addText('Tanggal Lahir', ['name' => $fontName, 'size' => 7.5, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $hr->addCell(Converter::cmToTwip(3.3), ['bgColor' => 'F1F5F9'])->addText('Keterangan', ['name' => $fontName, 'size' => 7.5, 'bold' => true], ['spaceAfter' => 0]);
        }
        for ($i = 0; $i < $perCol; $i++) {
            $sr = $subTbl->addRow();
            foreach ([$pesertaAll[$i] ?? null, $pesertaAll[$perCol + $i] ?? null] as $sideIdx => $p) {
                $num = $sideIdx === 0 ? ($i + 1) : ($perCol + $i + 1);
                $sr->addCell(Converter::cmToTwip(0.9))->addText((string) $num, ['name' => $fontName, 'size' => 7.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                if (is_array($p)) {
                    $pid = (int) ($p['id_peserta'] ?? 0);
                    $sr->addCell(Converter::cmToTwip(5.5))->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), ['name' => $fontName, 'size' => 7.5], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(3.1))->addText(self::mergeFieldText($doc, "peserta_{$pid}_tgl_lahir", '-'), ['name' => $fontName, 'size' => 7.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, "peserta_{$pid}_keterangan", '-'), ['name' => $fontName, 'size' => 7.5], ['spaceAfter' => 0]);
                } else {
                    $sr->addCell(Converter::cmToTwip(5.5))->addText('', ['name' => $fontName, 'size' => 7.5], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(3.1))->addText('', ['name' => $fontName, 'size' => 7.5], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(3.3))->addText('', ['name' => $fontName, 'size' => 7.5], ['spaceAfter' => 0]);
                }
            }
        }

        $addRow(
            '9.',
            "Pembebanan Anggaran:\na. Instansi\nb. Akun",
            'a. ' . self::mergeFieldText($doc, 'anggaran_instansi', '-')
            . "\nb. " . self::mergeFieldText($doc, 'anggaran_akun', '-'),
            '__multi_9__'
        );
        $addRow('10.', 'Keterangan lain-lain', '-', 'keterangan_lain');

        $section->addText('', [], ['spaceAfter' => 60]);
        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sr->addCell(Converter::cmToTwip(18.0));
        $sc = $sr->addCell(Converter::cmToTwip(9.3));
        $sc->addText('Dikeluarkan di : ' . self::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), $fNorm, ['spaceAfter' => 10]);
        $sc->addText('Tanggal        : ' . self::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), $fNorm, ['spaceAfter' => 40]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_unit', ''), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc->addTextBreak(2);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
    }

    /**
     * 3. Built-in PhpWord builder for doc_type='sppd_mandiri' (2 pages: SPD + Lembar Visum Blok I-VII).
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
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(1.2),
            'marginBottom' => Converter::cmToTwip(1.2),
            'marginLeft' => Converter::cmToTwip(1.5),
            'marginRight' => Converter::cmToTwip(1.5),
        ];

        // Page 1: SPD 10 baris
        $s1 = $phpWord->addSection($secOpts);
        self::addSpdHeader($s1, $doc, $meta, $elStyles, $fontName, $fontSize, 18);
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

        $rows1 = [
            ['1.', 'Pejabat Pembuat Komitmen', self::mergeFieldText($doc, 'ppk_label', 'Pejabat Pembuat Komitmen'), 'ppk_label'],
            ['2.', 'Nama / NIP pegawai yang melaksanakan perjalanan dinas', self::mergeFieldText($doc, "peserta_{$pid}_nama", '-') . "\nNIP. " . self::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), "peserta_{$pid}_nama"],
            ['3.', "a. Pangkat dan golongan\nb. Jabatan / Instansi\nc. Tingkat Biaya perjalanan dinas", 'a. ' . self::mergeFieldText($doc, 'pangkat_golongan', '-') . "\nb. " . self::mergeFieldText($doc, 'jabatan_instansi', '-') . "\nc. " . self::mergeFieldText($doc, 'tingkat_biaya', 'C'), '__m3__'],
            ['4.', 'Maksud perjalanan dinas', self::mergeFieldText($doc, 'maksud_perjalanan', '-'), 'maksud_perjalanan'],
            ['5.', 'Alat angkutan yang dipergunakan', self::mergeFieldText($doc, 'alat_angkutan', '-'), 'alat_angkutan'],
            ['6.', "a. Tempat berangkat\nb. Tempat Tujuan", 'a. ' . self::mergeFieldText($doc, 'tempat_berangkat', '-') . "\nb. " . self::mergeFieldText($doc, 'tempat_tujuan', '-'), '__m6__'],
            ['7.', "a. Lamanya Perjalanan Dinas\nb. Tanggal berangkat\nc. Tanggal harus kembali/tiba di tempat baru *)", 'a. ' . self::mergeFieldText($doc, 'lama_hari', '-') . "\nb. " . self::mergeFieldText($doc, 'tgl_berangkat', '-') . "\nc. " . self::mergeFieldText($doc, 'tgl_kembali', '-'), '__m7__'],
            ['8.', 'Pengikut : Nama / Tanggal Lahir / Keterangan', self::mergeFieldText($doc, 'pengikut_kosong', '-'), 'pengikut_kosong'],
            ['9.', "Pembebanan Anggaran:\na. Instansi\nb. Akun", 'a. ' . self::mergeFieldText($doc, 'anggaran_instansi', '-') . "\nb. " . self::mergeFieldText($doc, 'anggaran_akun', '-'), '__m9__'],
            ['10.', 'Keterangan lain-lain', self::mergeFieldText($doc, 'keterangan_lain', '-'), 'keterangan_lain'],
        ];
        foreach ($rows1 as [$num, $lbl, $val, $key]) {
            $r = $t1->addRow();
            $r->addCell(Converter::cmToTwip(1.0))->addText($num, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            self::addMultilineText($r->addCell(Converter::cmToTwip(7.4)), $lbl, $fNorm, $pC);
            self::addMultilineText($r->addCell(Converter::cmToTwip(9.6)), $val, self::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize), $pC);
        }

        $s1->addTextBreak(1);
        $sig1 = $s1->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig1->addRow();
        $sr->addCell(Converter::cmToTwip(10.0));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $sc->addText('Dikeluarkan di : ' . self::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), $fNorm, ['spaceAfter' => 10]);
        $sc->addText('Tanggal        : ' . self::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), $fNorm, ['spaceAfter' => 50]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_unit', ''), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        // Page 2: Lembar Visum Blok I–VII
        $s2 = $phpWord->addSection($secOpts);
        $vt = $s2->addTable($tblStyle);

        $vr1 = $vt->addRow();
        $vr1->addCell(Converter::cmToTwip(9.0))->addText('', $fNorm, $pC);
        $v1r = $vr1->addCell(Converter::cmToTwip(9.0));
        $v1r->addText('I. Berangkat dari : ' . self::mergeFieldText($doc, 'visum_1_dari', ''), $fNorm, $pC);
        $v1r->addText('   Ke : ' . self::mergeFieldText($doc, 'visum_1_ke', ''), $fNorm, $pC);
        $v1r->addText('   Pada Tanggal : ' . self::mergeFieldText($doc, 'visum_1_tanggal', ''), $fNorm, ['spaceAfter' => 30]);
        $v1r->addText('Pejabat Pembuat Komitmen', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $v1r->addTextBreak(2);
        $v1r->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $v1r->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        foreach ([['II', '2'], ['III', '3'], ['IV', '4']] as [$rom, $idx]) {
            $vr = $vt->addRow();
            $lc = $vr->addCell(Converter::cmToTwip(9.0));
            $lc->addText("{$rom}. Tiba di : " . self::mergeFieldText($doc, "visum_{$idx}_tiba_di", ''), $fNorm, $pC);
            $lc->addText('    Pada Tanggal : ' . self::mergeFieldText($doc, "visum_{$idx}_tiba_tgl", ''), $fNorm, ['spaceAfter' => 30]);
            $lc->addText('Kepala / Pejabat Tempat Tujuan', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $lc->addTextBreak(2);
            $lc->addText('( .......................................... )', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
            $lc->addText('NIP. ..............................', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

            $rc = $vr->addCell(Converter::cmToTwip(9.0));
            $rc->addText('Berangkat dari : ' . self::mergeFieldText($doc, "visum_{$idx}_berangkat_dari", ''), $fNorm, $pC);
            $rc->addText('Ke : ' . self::mergeFieldText($doc, "visum_{$idx}_ke", ''), $fNorm, $pC);
            $rc->addText('Pada Tanggal : ' . self::mergeFieldText($doc, "visum_{$idx}_berangkat_tgl", ''), $fNorm, ['spaceAfter' => 30]);
            $rc->addText('Kepala / Pejabat Tempat Tujuan', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $rc->addTextBreak(2);
            $rc->addText('( .......................................... )', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
            $rc->addText('NIP. ..............................', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        $vr5 = $vt->addRow();
        $v5l = $vr5->addCell(Converter::cmToTwip(9.0));
        $v5l->addText('V. Tiba kembali di : ' . self::mergeFieldText($doc, 'visum_5_tiba_di', ''), $fNorm, $pC);
        $v5l->addText('   Pada Tanggal : ' . self::mergeFieldText($doc, 'visum_5_tiba_tgl', ''), $fNorm, ['spaceAfter' => 30]);
        $v5l->addText('Pejabat Pembuat Komitmen', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $v5l->addTextBreak(2);
        $v5l->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $v5l->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $v5r = $vr5->addCell(Converter::cmToTwip(9.0));
        $v5r->addText(
            'Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.',
            $fNorm,
            ['alignment' => Jc::BOTH, 'spaceAfter' => 30, 'lineHeight' => 1.15]
        );
        $v5r->addText('Pejabat Pembuat Komitmen', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $v5r->addTextBreak(2);
        $v5r->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $v5r->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $vr6 = $vt->addRow();
        $v6c = $vr6->addCell(Converter::cmToTwip(18.0), ['gridSpan' => 2]);
        $v6c->addText('VI. Catatan Lain-Lain', $fBold, ['spaceAfter' => 20]);
        self::addMultilineText($v6c, self::mergeFieldText($doc, 'visum_6_catatan', ''), self::buildFontStyle($elStyles['visum_6_catatan'] ?? [], $fontName, $smallSize), $pC);

        $vr7 = $vt->addRow();
        $v7c = $vr7->addCell(Converter::cmToTwip(18.0), ['gridSpan' => 2]);
        $v7c->addText('VII. PERHATIAN :', $fBold, ['spaceAfter' => 20]);
        $v7c->addText(
            'PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba, serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan Keuangan Negara apabila negara menderita rugi akibat kesalahan, kelalaian, dan kealpaannya.',
            $fNorm,
            ['alignment' => Jc::BOTH, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
    }

    /**
     * 4. Built-in PhpWord builder for doc_type='sppd_uang_saku' (Landscape, IMG_4814).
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
        $smallSize = max(8.0, min(10.0, $fontSize - 1.0));

        $section = $phpWord->addSection([
            'orientation' => 'landscape',
            'pageSizeW' => Converter::cmToTwip(29.7),
            'pageSizeH' => Converter::cmToTwip(21.0),
            'marginTop' => Converter::cmToTwip(1.2),
            'marginBottom' => Converter::cmToTwip(1.2),
            'marginLeft' => Converter::cmToTwip(1.3),
            'marginRight' => Converter::cmToTwip(1.3),
        ]);

        $section->addText('TA : ' . self::mergeFieldText($doc, 'ta_label', ''), ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['alignment' => Jc::END, 'spaceAfter' => 10]);
        $section->addText('Mata Anggaran : ' . self::mergeFieldText($doc, 'mata_anggaran', '-'), ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['alignment' => Jc::END, 'spaceAfter' => 80]);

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
            'cellMargin' => 50,
        ]);
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $hr = $tbl->addRow();
        foreach ([
            [1.3, 'No'],
            [9.0, 'NAMA/NIP'],
            [3.2, 'JUMLAH HARI'],
            [4.0, 'PENERIMAAN PERHARI'],
            [4.4, 'JUMLAH YANG DITERIMA'],
            [5.2, 'NO.REKENING'],
        ] as [$w, $h]) {
            $hr->addCell(Converter::cmToTwip($w), ['bgColor' => 'F1F5F9', 'valign' => 'center'])
                ->addText($h, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        foreach ($pesertaBiaya as $idx => $p) {
            $pid = (int) ($p['id_peserta'] ?? 0);
            $r = $tbl->addRow();
            $r->addCell(Converter::cmToTwip(1.3))->addText((string) ($idx + 1), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $nc = $r->addCell(Converter::cmToTwip(9.0));
            $nc->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), self::buildFontStyle(array_merge(['bold' => true], $elStyles["peserta_{$pid}_nama"] ?? []), $fontName, $smallSize), ['spaceAfter' => 0]);
            $nc->addText(self::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), $fNorm, ['spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(3.2))->addText(self::mergeFieldText($doc, "peserta_{$pid}_hari", '0 hari'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(4.0))->addText(self::mergeFieldText($doc, "peserta_{$pid}_tarif", 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(4.4))->addText(self::mergeFieldText($doc, "peserta_{$pid}_jumlah", 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(5.2))->addText(self::mergeFieldText($doc, "peserta_{$pid}_rekening", '-'), $fNorm, ['spaceAfter' => 0]);
        }

        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(17.5), ['gridSpan' => 4, 'bgColor' => 'F8FAFC'])->addText('JUMLAH TOTAL', $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(4.4), ['bgColor' => 'F8FAFC'])->addText(self::mergeFieldText($doc, 'total_diterima', 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(5.2), ['bgColor' => 'F8FAFC'])->addText('', $fNorm, ['spaceAfter' => 0]);

        $section->addText(
            'Terbilang : ' . self::mergeFieldText($doc, 'terbilang', 'Nol rupiah'),
            ['name' => $fontName, 'size' => $smallSize, 'italic' => true, 'bold' => true],
            ['spaceBefore' => 60, 'spaceAfter' => 140, 'lineHeight' => $lineHeight]
        );

        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sc1 = $sr->addCell(Converter::cmToTwip(13.5));
        $sc1->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_atas', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc1->addTextBreak(3);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_kiri_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $sc2 = $sr->addCell(Converter::cmToTwip(13.6));
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_kota_tgl', 'Kendari, -'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc2->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc2->addTextBreak(3);
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, 'ttd_kanan_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
    }

    /**
     * 5. Built-in PhpWord builder for doc_type='sppd_rincian_biaya' (single or Daftar Nominatif sub_id=0).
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
        $smallSize = max(8.5, min(10.5, $fontSize - 0.5));
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];

        if ($isNominatif) {
            $pesertaBiaya = is_array($extra['peserta_biaya'] ?? null) ? $extra['peserta_biaya'] : [];
            $section = $phpWord->addSection([
                'orientation' => 'landscape',
                'pageSizeW' => Converter::cmToTwip(29.7),
                'pageSizeH' => Converter::cmToTwip(21.0),
                'marginTop' => Converter::cmToTwip(1.3),
                'marginBottom' => Converter::cmToTwip(1.3),
                'marginLeft' => Converter::cmToTwip(1.3),
                'marginRight' => Converter::cmToTwip(1.3),
            ]);
            $section->addText(
                self::mergeFieldText($doc, 'title', 'DAFTAR NOMINATIF BIAYA PERJALANAN DINAS'),
                self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 0.5),
                ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
            );
            $section->addText(
                'Lampiran SPD Nomor : ' . self::mergeFieldText($doc, 'nomor_spd_lampiran', '-') . ' | Tanggal : ' . self::mergeFieldText($doc, 'tanggal_spd_lampiran', '-'),
                $fNorm,
                ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
            );
            $section->addText(
                self::mergeFieldText($doc, 'maksud_perjalanan', '-'),
                self::buildFontStyle($elStyles['maksud_perjalanan'] ?? [], $fontName, max(8.0, $smallSize - 0.5)),
                ['alignment' => Jc::CENTER, 'spaceAfter' => 100]
            );

            $tbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50]);
            $hr = $tbl->addRow();
            foreach ([[1.2, 'No'], [7.5, 'Nama / NIP'], [3.7, 'Uang Harian'], [3.5, 'Penginapan'], [3.5, 'Transport'], [3.3, 'Biaya Lain'], [4.4, 'Jumlah']] as [$w, $h]) {
                $hr->addCell(Converter::cmToTwip($w), ['bgColor' => 'F1F5F9'])->addText($h, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            }
            foreach ($pesertaBiaya as $idx => $p) {
                $pid = (int) ($p['id_peserta'] ?? 0);
                $r = $tbl->addRow();
                $r->addCell(Converter::cmToTwip(1.2))->addText((string) ($idx + 1), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $nc = $r->addCell(Converter::cmToTwip(7.5));
                $nc->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), $fBold, ['spaceAfter' => 0]);
                $nc->addText(self::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), $fNorm, ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(3.7))->addText(self::mergeFieldText($doc, "peserta_{$pid}_uang_harian", 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(3.5))->addText(self::mergeFieldText($doc, "peserta_{$pid}_penginapan", 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(3.5))->addText(self::mergeFieldText($doc, "peserta_{$pid}_transport", 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, "peserta_{$pid}_lain", 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip(4.4))->addText(self::mergeFieldText($doc, "peserta_{$pid}_jumlah", 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            }
            $tr = $tbl->addRow();
            $tr->addCell(Converter::cmToTwip(22.7), ['gridSpan' => 6, 'bgColor' => 'F8FAFC'])->addText('JUMLAH TOTAL', $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip(4.4), ['bgColor' => 'F8FAFC'])->addText(self::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);

            $section->addText('Terbilang : ' . self::mergeFieldText($doc, 'terbilang', 'Nol rupiah'), ['name' => $fontName, 'size' => $smallSize, 'italic' => true, 'bold' => true], ['spaceBefore' => 60, 'spaceAfter' => 140]);

            $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
            $sr = $sig->addRow();
            $c1 = $sr->addCell(Converter::cmToTwip(13.5));
            $c1->addText('An. Kuasa Pengguna Anggaran', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
            $c1->addText('Pejabat Pembuat Komitmen', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $c1->addTextBreak(3);
            $c1->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
            $c1->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

            $c2 = $sr->addCell(Converter::cmToTwip(13.6));
            $c2->addText(self::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
            $c2->addText('Bendahara Pengeluaran', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $c2->addTextBreak(3);
            $c2->addText(self::mergeFieldText($doc, 'ttd_bendahara_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
            $c2->addText(self::mergeFieldText($doc, 'ttd_bendahara_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            return;
        }

        // Single participant mode
        $peserta = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
        $pid = (int) ($peserta['id_peserta'] ?? 0);
        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(1.5),
            'marginBottom' => Converter::cmToTwip(1.5),
            'marginLeft' => Converter::cmToTwip(1.6),
            'marginRight' => Converter::cmToTwip(1.6),
        ]);

        $section->addText(
            self::mergeFieldText($doc, 'title', 'RINCIAN BIAYA PERJALANAN DINAS'),
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.0),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 100]
        );
        $section->addText('Lampiran SPD Nomor : ' . self::mergeFieldText($doc, 'nomor_spd_lampiran', '-'), self::buildFontStyle($elStyles['nomor_spd_lampiran'] ?? [], $fontName, $smallSize), ['spaceAfter' => 15]);
        $section->addText('Tanggal            : ' . self::mergeFieldText($doc, 'tanggal_spd_lampiran', '-'), $fNorm, ['spaceAfter' => 100]);

        $tbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 60]);
        $hr = $tbl->addRow();
        foreach ([[1.3, 'No'], [7.8, 'Perincian Biaya'], [4.0, 'Jumlah'], [4.7, 'Keterangan']] as [$w, $h]) {
            $hr->addCell(Converter::cmToTwip($w), ['bgColor' => 'F1F5F9'])->addText($h, $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }
        foreach ([
            ['1.', 'Uang Harian', 'rincian_uh_jml', 'rincian_uh_ket'],
            ['2.', 'Biaya Penginapan', 'rincian_penginapan_jml', 'rincian_penginapan_ket'],
            ['3.', 'Biaya Transport', 'rincian_transport_jml', 'rincian_transport_ket'],
            ['4.', 'Biaya Lain-lain', 'rincian_lain_jml', 'rincian_lain_ket'],
        ] as [$num, $lbl, $kJml, $kKet]) {
            $r = $tbl->addRow();
            $r->addCell(Converter::cmToTwip(1.3))->addText($num, $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(7.8))->addText($lbl, $fNorm, ['spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(4.0))->addText(self::mergeFieldText($doc, $kJml, 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(4.7))->addText(self::mergeFieldText($doc, $kKet, '-'), $fNorm, ['spaceAfter' => 0]);
        }
        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(9.1), ['gridSpan' => 2, 'bgColor' => 'F8FAFC'])->addText('JUMLAH', $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(4.0), ['bgColor' => 'F8FAFC'])->addText(self::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(4.7), ['bgColor' => 'F8FAFC'])->addText('', $fNorm, ['spaceAfter' => 0]);

        $terbRow = $tbl->addRow();
        $terbRow->addCell(Converter::cmToTwip(17.8), ['gridSpan' => 4])->addText(
            'Terbilang : ' . self::mergeFieldText($doc, 'terbilang', 'Nol rupiah'),
            ['name' => $fontName, 'size' => $smallSize, 'italic' => true, 'bold' => true],
            ['spaceAfter' => 0]
        );

        $section->addTextBreak(1);
        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sc1 = $sr->addCell(Converter::cmToTwip(8.9));
        $sc1->addText('Telah dibayar sejumlah', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'dibayar_sejumlah', 'Rp 0'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 25]);
        $sc1->addText('Bendahara Pengeluaran', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc1->addTextBreak(3);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_bendahara_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc1->addText(self::mergeFieldText($doc, 'ttd_bendahara_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $sc2 = $sr->addCell(Converter::cmToTwip(8.9));
        $sc2->addText(self::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc2->addText('Telah menerima jumlah uang sebesar', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, 'diterima_sebesar', 'Rp 0'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $sc2->addText('Yang Menerima', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc2->addTextBreak(3);
        $sc2->addText(self::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc2->addText(self::mergeFieldText($doc, "peserta_{$pid}_nip", 'NIP. -'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $section->addTextBreak(1);
        $section->addText('PERHITUNGAN SPD RAMPUNG', array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 60]);
        $rt = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        foreach ([
            ['Ditetapkan sejumlah', 'rampung_ditetapkan'],
            ['Yang telah dibayar semula', 'rampung_semula'],
            ['Sisa kurang / lebih', 'rampung_sisa'],
        ] as [$lbl, $key]) {
            $rr = $rt->addRow();
            $rr->addCell(Converter::cmToTwip(7.8))->addText($lbl, $key === 'rampung_sisa' ? $fBold : $fNorm, ['spaceAfter' => 10]);
            $rr->addCell(Converter::cmToTwip(0.5))->addText(':', $fNorm, ['spaceAfter' => 10]);
            $rr->addCell(Converter::cmToTwip(9.5))->addText(self::mergeFieldText($doc, $key, 'Rp 0'), $fBold, ['spaceAfter' => 10]);
        }

        $section->addTextBreak(1);
        $ps = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $pr = $ps->addRow();
        $pr->addCell(Converter::cmToTwip(9.2));
        $pc = $pr->addCell(Converter::cmToTwip(8.6));
        $pc->addText('An. Kuasa Pengguna Anggaran', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $pc->addText('Pejabat Pembuat Komitmen', $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $pc->addTextBreak(3);
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $pc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
    }

    /**
     * 6. Built-in PhpWord builder for doc_type='sppd_sptjm' (verbatim Spec §9.5 / IMG_4813).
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
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];
        $smallSize = max(8.5, min(10.0, $fontSize - 0.5));
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(1.8),
            'marginBottom' => Converter::cmToTwip(1.5),
            'marginLeft' => Converter::cmToTwip(1.6),
            'marginRight' => Converter::cmToTwip(1.6),
        ]);

        $section->addText(
            self::mergeFieldText($doc, 'title', 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'),
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.0),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
        );
        $section->addText(
            'NOMOR: ' . self::mergeFieldText($doc, 'nomor_dokumen', '-'),
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $fontSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 160]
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
            $ir->addCell(Converter::cmToTwip(10.7))->addText(self::mergeFieldText($doc, $key, '-'), self::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize), ['spaceAfter' => 0]);
        }

        $section->addTextBreak(1);
        $section->addText(
            self::mergeFieldText($doc, 'paragraf_pembuka', ''),
            self::buildFontStyle($elStyles['paragraf_pembuka'] ?? [], $fontName, $fontSize),
            ['alignment' => Jc::BOTH, 'lineHeight' => $lineHeight, 'spaceAfter' => 120]
        );

        $tbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 45]);
        $tSize = max(7.5, $smallSize - 0.5);
        $tfBold = ['name' => $fontName, 'size' => $tSize, 'bold' => true];
        $tfNorm = ['name' => $fontName, 'size' => $tSize];

        $h1 = $tbl->addRow();
        $h1->addCell(Converter::cmToTwip(0.9), ['vMerge' => 'restart', 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('No', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(2.0), ['vMerge' => 'restart', 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('MAK', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(3.3), ['vMerge' => 'restart', 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('PENERIMA', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(5.2), ['vMerge' => 'restart', 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('URAIAN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(2.8), ['vMerge' => 'restart', 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h1->addCell(Converter::cmToTwip(3.6), ['gridSpan' => 2, 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('Pajak yang di pungut bendahara pengeluaran', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $h2 = $tbl->addRow();
        $h2->addCell(Converter::cmToTwip(0.9), ['vMerge' => 'continue', 'bgColor' => 'F1F5F9']);
        $h2->addCell(Converter::cmToTwip(2.0), ['vMerge' => 'continue', 'bgColor' => 'F1F5F9']);
        $h2->addCell(Converter::cmToTwip(3.3), ['vMerge' => 'continue', 'bgColor' => 'F1F5F9']);
        $h2->addCell(Converter::cmToTwip(5.2), ['vMerge' => 'continue', 'bgColor' => 'F1F5F9']);
        $h2->addCell(Converter::cmToTwip(2.8), ['vMerge' => 'continue', 'bgColor' => 'F1F5F9']);
        $h2->addCell(Converter::cmToTwip(1.8), ['bgColor' => 'F1F5F9'])->addText('PPN', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $h2->addCell(Converter::cmToTwip(1.8), ['bgColor' => 'F1F5F9'])->addText('PPH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $dr = $tbl->addRow();
        $dr->addCell(Converter::cmToTwip(0.9))->addText('1', $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(2.0))->addText(self::mergeFieldText($doc, 'row_mak', '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, 'penerima', '-'), self::buildFontStyle($elStyles['penerima'] ?? [], $fontName, $tSize), ['spaceAfter' => 0]);
        self::addMultilineText($dr->addCell(Converter::cmToTwip(5.2)), self::mergeFieldText($doc, 'uraian', '-'), self::buildFontStyle($elStyles['uraian'] ?? [], $fontName, $tSize), ['spaceAfter' => 0, 'lineHeight' => 1.15]);
        $dr->addCell(Converter::cmToTwip(2.8))->addText(self::mergeFieldText($doc, 'jumlah', 'Rp 0'), self::buildFontStyle(array_merge(['bold' => true], $elStyles['jumlah'] ?? []), $fontName, $tSize), ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.8))->addText(self::mergeFieldText($doc, 'ppn', 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.8))->addText(self::mergeFieldText($doc, 'pph', 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);

        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(11.4), ['gridSpan' => 4, 'bgColor' => 'F8FAFC'])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.8), ['bgColor' => 'F8FAFC'])->addText(self::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(1.8), ['bgColor' => 'F8FAFC'])->addText(self::mergeFieldText($doc, 'total_ppn', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(1.8), ['bgColor' => 'F8FAFC'])->addText(self::mergeFieldText($doc, 'total_pph', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);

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
        $sr->addCell(Converter::cmToTwip(9.6));
        $sc = $sr->addCell(Converter::cmToTwip(8.2));
        $sc->addText(self::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_kpa', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::CENTER, 'spaceAfter' => 10]);
        $sc->addText(self::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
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
        $baseSize = min(11.0, max(8.5, $fontSize));
        $smallSize = max(7.5, $baseSize - 1.0);

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(1.0),
            'marginBottom' => Converter::cmToTwip(1.0),
            'marginLeft' => Converter::cmToTwip(1.5),
            'marginRight' => Converter::cmToTwip(1.5),
        ]);

        self::addKopInstansi($section, $meta, $fontName);

        $tglSurat = self::mergeFieldText($doc, 'tanggal_surat', '');
        $section->addText(
            $tglSurat,
            self::buildFontStyle($elStyles['tanggal_surat'] ?? [], $fontName, $baseSize),
            ['alignment' => Jc::END, 'spaceAfter' => 80, 'lineHeight' => $lineHeight]
        );

        $kepadaYth = self::mergeFieldText($doc, 'kepada_yth', 'Yth. Kepala Kantor');
        $kepadaKota = self::mergeFieldText($doc, 'kepada_kota', 'KENDARI');
        $section->addText('Kepada', ['name' => $fontName, 'size' => $baseSize], ['spaceAfter' => 10]);
        $section->addText($kepadaYth, self::buildFontStyle($elStyles['kepada_yth'] ?? [], $fontName, $baseSize), ['spaceAfter' => 10]);
        $section->addText('Di', ['name' => $fontName, 'size' => $baseSize], ['spaceAfter' => 10]);
        $section->addText('    ' . $kepadaKota, self::buildFontStyle($elStyles['kepada_kota'] ?? [], $fontName, $baseSize), ['spaceAfter' => 100]);

        $title = self::mergeFieldText($doc, 'title', 'FORMULIR PERMINTAAN DAN PEMBERIAN CUTI');
        $nomorDok = self::mergeFieldText($doc, 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? 'SIC. -'));
        $section->addText(
            $title,
            self::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $baseSize + 0.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 10]
        );
        $section->addText(
            'NOMOR : ' . $nomorDok,
            self::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $baseSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 100]
        );

        $tblStyle = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 35,
            'cellMarginBottom' => 35,
            'cellMarginLeft' => 70,
            'cellMarginRight' => 70,
        ];
        $hdrBg = ['bgColor' => 'F1F5F9'];
        $fBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];
        $fNorm = ['name' => $fontName, 'size' => $smallSize];
        $pCompact = ['spaceAfter' => 0, 'lineHeight' => 1.1];
        $pCenter = ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.1];

        // I. DATA PEGAWAI
        $t1 = $section->addTable($tblStyle);
        $t1->addRow();
        $t1->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 4], $hdrBg))
            ->addText('I. DATA PEGAWAI', $fBold, $pCompact);
        $t1->addRow();
        $t1->addCell(Converter::cmToTwip(2.8))->addText('Nama', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_nama', '-'), self::buildFontStyle($elStyles['pegawai_nama'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addCell(Converter::cmToTwip(2.8))->addText('NIP', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_nip', '-'), self::buildFontStyle($elStyles['pegawai_nip'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addRow();
        $t1->addCell(Converter::cmToTwip(2.8))->addText('Jabatan', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_jabatan', '-'), self::buildFontStyle($elStyles['pegawai_jabatan'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addCell(Converter::cmToTwip(2.8))->addText('Masa Kerja', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(6.2))->addText(self::mergeFieldText($doc, 'pegawai_masa_kerja', '-'), self::buildFontStyle($elStyles['pegawai_masa_kerja'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addRow();
        $t1->addCell(Converter::cmToTwip(2.8))->addText('Unit Kerja', $fNorm, $pCompact);
        $t1->addCell(Converter::cmToTwip(15.2), ['gridSpan' => 3])->addText(self::mergeFieldText($doc, 'pegawai_unit_kerja', '-'), self::buildFontStyle($elStyles['pegawai_unit_kerja'] ?? [], $fontName, $smallSize), $pCompact);

        $section->addText('', [], ['spaceAfter' => 60]);

        // II. JENIS CUTI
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
        $t2->addRow();
        $t2->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 4], $hdrBg))
            ->addText('II. JENIS CUTI YANG DIAMBIL', $fBold, $pCompact);
        for ($i = 0; $i < count($jenisItems); $i += 2) {
            $left = $jenisItems[$i];
            $right = $jenisItems[$i + 1] ?? null;
            $t2->addRow();
            $lKey = 'jenis_centang_' . (int) $left['id_jenis'];
            $lDefault = ((int) $left['id_jenis'] === $selectedJenisId) ? 'V' : '-';
            $t2->addCell(Converter::cmToTwip(7.4))->addText(($i + 1) . '. ' . (string) $left['nama_jenis'], $fNorm, $pCompact);
            $t2->addCell(Converter::cmToTwip(1.6))->addText(
                self::mergeFieldText($doc, $lKey, $lDefault),
                self::buildFontStyle(array_merge(['bold' => true], $elStyles[$lKey] ?? []), $fontName, $smallSize),
                self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$lKey] ?? []), 1.1)
            );
            if ($right !== null) {
                $rKey = 'jenis_centang_' . (int) $right['id_jenis'];
                $rDefault = ((int) $right['id_jenis'] === $selectedJenisId) ? 'V' : '-';
                $t2->addCell(Converter::cmToTwip(7.4))->addText(($i + 2) . '. ' . (string) $right['nama_jenis'], $fNorm, $pCompact);
                $t2->addCell(Converter::cmToTwip(1.6))->addText(
                    self::mergeFieldText($doc, $rKey, $rDefault),
                    self::buildFontStyle(array_merge(['bold' => true], $elStyles[$rKey] ?? []), $fontName, $smallSize),
                    self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$rKey] ?? []), 1.1)
                );
            } else {
                $t2->addCell(Converter::cmToTwip(7.4))->addText('', $fNorm, $pCompact);
                $t2->addCell(Converter::cmToTwip(1.6))->addText('-', $fNorm, $pCenter);
            }
        }

        $section->addText('', [], ['spaceAfter' => 60]);

        // III. ALASAN CUTI
        $t3 = $section->addTable($tblStyle);
        $t3->addRow();
        $t3->addCell(Converter::cmToTwip(18.0), $hdrBg)->addText('III. ALASAN CUTI', $fBold, $pCompact);
        $t3->addRow(Converter::cmToTwip(0.9));
        self::addMultilineText(
            $t3->addCell(Converter::cmToTwip(18.0)),
            self::mergeFieldText($doc, 'alasan', '-'),
            self::buildFontStyle($elStyles['alasan'] ?? [], $fontName, $smallSize),
            self::buildParagraphStyle($elStyles['alasan'] ?? [], 1.15)
        );

        $section->addText('', [], ['spaceAfter' => 60]);

        // IV. LAMANYA CUTI
        $t4 = $section->addTable($tblStyle);
        $t4->addRow();
        $t4->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 5], $hdrBg))->addText('IV. LAMANYA CUTI', $fBold, $pCompact);
        $t4->addRow();
        $t4->addCell(Converter::cmToTwip(7.2))->addText(self::mergeFieldText($doc, 'lama_cuti_label', '-'), self::buildFontStyle($elStyles['lama_cuti_label'] ?? [], $fontName, $smallSize), $pCompact);
        $t4->addCell(Converter::cmToTwip(2.6))->addText('Mulai tanggal', $fNorm, $pCompact);
        $t4->addCell(Converter::cmToTwip(3.6))->addText(self::mergeFieldText($doc, 'tgl_mulai_label', '-'), self::buildFontStyle($elStyles['tgl_mulai_label'] ?? [], $fontName, $smallSize), $pCenter);
        $t4->addCell(Converter::cmToTwip(1.0))->addText('s.d', $fNorm, $pCenter);
        $t4->addCell(Converter::cmToTwip(3.6))->addText(self::mergeFieldText($doc, 'tgl_selesai_label', '-'), self::buildFontStyle($elStyles['tgl_selesai_label'] ?? [], $fontName, $smallSize), $pCenter);

        $section->addText('', [], ['spaceAfter' => 60]);

        // V. CATATAN CUTI
        $t5 = $section->addTable($tblStyle);
        $t5->addRow();
        $t5->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 5], $hdrBg))->addText('V. CATATAN CUTI', $fBold, $pCompact);
        $t5->addRow();
        $t5->addCell(Converter::cmToTwip(8.1), ['gridSpan' => 3])->addText('1. CUTI TAHUNAN', $fBold, $pCompact);
        $t5->addCell(Converter::cmToTwip(7.4))->addText('2. CUTI BESAR', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow();
        $t5->addCell(Converter::cmToTwip(2.4))->addText('Tahun', $fBold, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText('Sisa', $fBold, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.3))->addText('Keterangan', $fBold, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.4))->addText('3. CUTI SAKIT', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow();
        $t5->addCell(Converter::cmToTwip(2.4))->addText('N-2', $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText(self::mergeFieldText($doc, 'catatan_n2_sisa', '0'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, 'catatan_n2_ket', '-'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.4))->addText('4. CUTI MELAHIRKAN', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow();
        $t5->addCell(Converter::cmToTwip(2.4))->addText('N-1', $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText(self::mergeFieldText($doc, 'catatan_n1_sisa', '0'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, 'catatan_n1_ket', '-'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.4))->addText('5. CUTI KARENA ALASAN PENTING', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow();
        $t5->addCell(Converter::cmToTwip(2.4))->addText('N', $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(2.4))->addText(self::mergeFieldText($doc, 'catatan_n_sisa', '12'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(3.3))->addText(self::mergeFieldText($doc, 'catatan_n_ket', '-'), $fNorm, $pCenter);
        $t5->addCell(Converter::cmToTwip(7.4))->addText('6. CUTI BERSAMA / LAINNYA', $fNorm, $pCompact);
        $t5->addCell(Converter::cmToTwip(2.5))->addText('', $fNorm, $pCompact);

        $section->addText('', [], ['spaceAfter' => 60]);

        // VI. ALAMAT SELAMA MENJALANKAN CUTI
        $t6 = $section->addTable($tblStyle);
        $t6->addRow();
        $t6->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 3], $hdrBg))->addText('VI. ALAMAT SELAMA MENJALANKAN CUTI', $fBold, $pCompact);
        $t6->addRow();
        $t6->addCell(Converter::cmToTwip(9.0), ['vMerge' => 'restart', 'valign' => 'top'])
            ->addText(self::mergeFieldText($doc, 'alamat_selama_cuti', '-'), self::buildFontStyle($elStyles['alamat_selama_cuti'] ?? [], $fontName, $smallSize), $pCompact);
        $t6->addCell(Converter::cmToTwip(2.0))->addText('TLP', $fBold, $pCompact);
        $t6->addCell(Converter::cmToTwip(7.0))->addText(self::mergeFieldText($doc, 'no_hp', '-'), $fNorm, $pCompact);
        $t6->addRow();
        $t6->addCell(Converter::cmToTwip(9.0), ['vMerge' => 'continue']);
        $sig6 = $t6->addCell(Converter::cmToTwip(9.0), ['gridSpan' => 2]);
        $sig6->addText('Hormat saya,', $fNorm, $pCenter);
        $sig6->addTextBreak(2);
        $sig6->addText(self::mergeFieldText($doc, 'ttd_pemohon_nama', '-'), $fBold, $pCenter);
        $sig6->addText(self::mergeFieldText($doc, 'ttd_pemohon_nip', '-'), $fNorm, $pCenter);

        $section->addText('', [], ['spaceAfter' => 60]);

        // VII. PERTIMBANGAN ATASAN LANGSUNG
        $t7 = $section->addTable($tblStyle);
        $t7->addRow();
        $t7->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 4], $hdrBg))->addText('VII. PERTIMBANGAN ATASAN LANGSUNG', $fBold, $pCompact);
        $t7->addRow();
        foreach (['DISETUJUI', 'PERUBAHAN', 'DITANGGUHKAN', 'TIDAK DISETUJUI'] as $lbl) {
            $t7->addCell(Converter::cmToTwip(4.5))->addText($lbl, $fBold, $pCenter);
        }
        $t7->addRow(Converter::cmToTwip(0.7));
        for ($c = 1; $c <= 4; $c++) {
            $optKey = 'atasan_opt_' . $c;
            $t7->addCell(Converter::cmToTwip(4.5))->addText(
                self::mergeFieldText($doc, $optKey, ''),
                self::buildFontStyle($elStyles[$optKey] ?? [], $fontName, $smallSize),
                self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$optKey] ?? []), 1.1)
            );
        }
        $t7->addRow();
        $t7->addCell(Converter::cmToTwip(11.0), ['gridSpan' => 2])->addText('', $fNorm, $pCompact);
        $sig7 = $t7->addCell(Converter::cmToTwip(7.0), ['gridSpan' => 2]);
        $sig7->addText(self::mergeFieldText($doc, 'ttd_atasan_jabatan', 'Atasan Langsung'), $fNorm, $pCenter);
        $sig7->addTextBreak(2);
        $sig7->addText(self::mergeFieldText($doc, 'ttd_atasan_nama', '................................'), $fBold, $pCenter);
        $sig7->addText(self::mergeFieldText($doc, 'ttd_atasan_nip', 'NIP. ........................'), $fNorm, $pCenter);

        $section->addText('', [], ['spaceAfter' => 60]);

        // VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI
        $t8 = $section->addTable($tblStyle);
        $t8->addRow();
        $t8->addCell(Converter::cmToTwip(18.0), array_merge(['gridSpan' => 4], $hdrBg))->addText('VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI', $fBold, $pCompact);
        $t8->addRow();
        foreach (['DISETUJUI', 'PERUBAHAN', 'DITANGGUHKAN', 'TIDAK DISETUJUI'] as $lbl) {
            $t8->addCell(Converter::cmToTwip(4.5))->addText($lbl, $fBold, $pCenter);
        }
        $t8->addRow(Converter::cmToTwip(0.7));
        for ($c = 1; $c <= 4; $c++) {
            $optKey = 'pejabat_opt_' . $c;
            $t8->addCell(Converter::cmToTwip(4.5))->addText(
                self::mergeFieldText($doc, $optKey, ''),
                self::buildFontStyle($elStyles[$optKey] ?? [], $fontName, $smallSize),
                self::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$optKey] ?? []), 1.1)
            );
        }
        $t8->addRow();
        $t8->addCell(Converter::cmToTwip(11.0), ['gridSpan' => 2])->addText('', $fNorm, $pCompact);
        $sig8 = $t8->addCell(Converter::cmToTwip(7.0), ['gridSpan' => 2]);
        $sig8->addText(self::mergeFieldText($doc, 'ttd_pejabat_jabatan', 'Kepala Kantor'), $fNorm, $pCenter);
        $sig8->addTextBreak(2);
        $sig8->addText(self::mergeFieldText($doc, 'ttd_pejabat_nama', '................................'), $fBold, $pCenter);
        $sig8->addText(self::mergeFieldText($doc, 'ttd_pejabat_nip', 'NIP. ........................'), $fNorm, $pCenter);

        $section->addText('', [], ['spaceAfter' => 40]);
        $section->addText(
            "Catatan: 1. Coret yang tidak perlu  2. Pilih salah satu dengan memberi tanda centang (V)  3. N = Cuti tahun berjalan, N-1 = Sisa 1 tahun sebelumnya, N-2 = Sisa 2 tahun sebelumnya",
            ['name' => $fontName, 'size' => 7.5],
            ['spaceAfter' => 0, 'lineHeight' => 1.1]
        );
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
