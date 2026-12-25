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
        if ($docType === 'cuti') {
            self::registerBuilder('cuti', [self::class, 'buildCutiDocument']);
        }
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
