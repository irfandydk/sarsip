<?php
declare(strict_types=1);

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('WordExportService')) {
    require_once $sarsipRoot . '/services/WordExportService.php';
}

final class ArsipBaWordBuilder
{
    /**
     * Built-in PhpWord builder for doc_type = 'arsip_ba_pemindahan'.
     * A4 Portrait, pure official Basarnas KOP Surat, zero table background fill,
     * left-aligned signature blocks matching sarsip convention.
     *
     * @param array<string, mixed> $doc
     */
    public static function build(
        PhpWord $phpWord,
        array $doc,
        string $fontName,
        float $fontSize,
        float $lineHeight
    ): void {
        $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
        $styles = DocStyleHelper::sanitizeStyles(is_array($doc['styles'] ?? null) ? $doc['styles'] : []);
        $elStyles = $styles['elements'];

        $bodySize = max(9.5, min(11.0, $fontSize));
        $smallSize = max(8.5, $bodySize - 0.5);
        $fNorm = ['name' => $fontName, 'size' => $bodySize];
        $fBold = ['name' => $fontName, 'size' => $bodySize, 'bold' => true];
        $fTblNorm = ['name' => $fontName, 'size' => $smallSize];
        $fTblBold = ['name' => $fontName, 'size' => $smallSize, 'bold' => true];

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => (int) round(Converter::cmToTwip(21.0)),
            'pageSizeH' => (int) round(Converter::cmToTwip(29.7)),
            'marginTop' => Converter::cmToTwip(1.4),
            'marginBottom' => Converter::cmToTwip(1.4),
            'marginLeft' => Converter::cmToTwip(1.8),
            'marginRight' => Converter::cmToTwip(1.8),
        ]);

        // Pure official Basarnas KOP Surat (zero table background fill)
        WordExportService::addKopInstansi($section, $meta, $fontName, 17.4);

        // Title & BA Number
        $section->addText(
            WordExportService::mergeFieldText($doc, 'title', 'BERITA ACARA PEMINDAHAN ARSIP INAKTIF'),
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $bodySize + 1.5),
            ['alignment' => Jc::CENTER, 'spaceBefore' => 140, 'spaceAfter' => 20, 'lineHeight' => 1.15]
        );
        $section->addText(
            'NOMOR : ' . WordExportService::mergeFieldText($doc, 'nomor_dokumen', '-'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $bodySize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 180, 'lineHeight' => 1.15]
        );

        // Opening paragraph (PP 28/2012 & Perka ANRI)
        WordExportService::addMultilineText(
            $section,
            WordExportService::mergeFieldText($doc, 'paragraf_pembuka', ''),
            WordExportService::buildFontStyle($elStyles['paragraf_pembuka'] ?? [], $fontName, $bodySize),
            WordExportService::buildParagraphStyle(array_merge(['align' => 'justify'], $elStyles['paragraf_pembuka'] ?? []), $lineHeight)
        );

        $borderlessTbl = [
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'borderTopStyle' => 'none',
            'borderBottomStyle' => 'none',
            'borderLeftStyle' => 'none',
            'borderRightStyle' => 'none',
            'borderInsideHStyle' => 'none',
            'borderInsideVStyle' => 'none',
            'cellMarginTop' => 20,
            'cellMarginBottom' => 20,
            'cellMarginLeft' => 40,
            'cellMarginRight' => 40,
        ];

        $addPartyBlock = static function (string $num, string $prefix, string $sebutanKey) use (
            $section,
            $borderlessTbl,
            $doc,
            $elStyles,
            $fontName,
            $bodySize,
            $fNorm,
            $fBold,
            $lineHeight
        ): void {
            $tbl = $section->addTable($borderlessTbl);
            $rows = [
                [$num, 'Nama', $prefix . '_nama', true],
                ['', 'NIP', $prefix . '_nip', false],
                ['', 'Pangkat / Golongan', $prefix . '_pangkat', false],
                ['', 'Jabatan', $prefix . '_jabatan', false],
            ];
            foreach ($rows as [$noCell, $lbl, $fieldKey, $isBold]) {
                $r = $tbl->addRow(null, ['cantSplit' => true]);
                $r->addCell(Converter::cmToTwip(0.9))->addText($noCell, $fBold, ['spaceAfter' => 0, 'lineHeight' => $lineHeight]);
                $r->addCell(Converter::cmToTwip(4.2))->addText($lbl, $fNorm, ['spaceAfter' => 0, 'lineHeight' => $lineHeight]);
                $r->addCell(Converter::cmToTwip(0.5))->addText(':', $fNorm, ['spaceAfter' => 0, 'lineHeight' => $lineHeight]);
                $valFont = WordExportService::buildFontStyle(
                    array_merge($isBold ? ['bold' => true] : [], $elStyles[$fieldKey] ?? []),
                    $fontName,
                    $bodySize
                );
                $r->addCell(Converter::cmToTwip(11.8))->addText(
                    WordExportService::mergeFieldText($doc, $fieldKey, '-'),
                    $valFont,
                    ['spaceAfter' => 0, 'lineHeight' => $lineHeight]
                );
            }
            $section->addText(
                WordExportService::mergeFieldText($doc, $sebutanKey, ''),
                WordExportService::buildFontStyle($elStyles[$sebutanKey] ?? [], $fontName, $bodySize),
                ['spaceBefore' => 20, 'spaceAfter' => 90, 'indentation' => ['left' => 510], 'lineHeight' => $lineHeight]
            );
        };

        $addPartyBlock('1.', 'pihak1', 'pihak1_sebutan');
        $addPartyBlock('2.', 'pihak2', 'pihak2_sebutan');

        // Transfer statement paragraph
        WordExportService::addMultilineText(
            $section,
            WordExportService::mergeFieldText($doc, 'paragraf_isi', ''),
            WordExportService::buildFontStyle($elStyles['paragraf_isi'] ?? [], $fontName, $bodySize),
            WordExportService::buildParagraphStyle(array_merge(['align' => 'justify'], $elStyles['paragraf_isi'] ?? []), $lineHeight)
        );

        // Plain white bordered summary table (NO fill/shading)
        $sumTbl = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 40,
            'cellMarginBottom' => 40,
            'cellMarginLeft' => 80,
            'cellMarginRight' => 80,
        ]);
        $sumRows = [
            ['Jumlah Berkas Dipindahkan', 'ringkasan_jumlah_berkas', ' berkas'],
            ['Total Item Arsip', 'ringkasan_total_item', ' item'],
            ['Total Lembar Arsip', 'ringkasan_total_lembar', ' lembar'],
            ['Kurun Waktu Arsip', 'ringkasan_kurun_waktu', ''],
            ['Lokasi / Unit Tujuan', 'ringkasan_lokasi_tujuan', ''],
            ['Keterangan Tambahan', 'catatan_keterangan', ''],
        ];
        foreach ($sumRows as [$lbl, $fkey, $suffix]) {
            $sr = $sumTbl->addRow(null, ['cantSplit' => true]);
            $sr->addCell(Converter::cmToTwip(5.8))->addText($lbl, $fTblBold, ['spaceAfter' => 0, 'lineHeight' => 1.15]);
            $sr->addCell(Converter::cmToTwip(11.6))->addText(
                WordExportService::mergeFieldText($doc, $fkey, '-') . $suffix,
                WordExportService::buildFontStyle($elStyles[$fkey] ?? [], $fontName, $smallSize),
                ['spaceAfter' => 0, 'lineHeight' => 1.15]
            );
        }

        $section->addText('', ['size' => 1], ['spaceAfter' => 60]);

        // Closing statement
        WordExportService::addMultilineText(
            $section,
            WordExportService::mergeFieldText($doc, 'paragraf_penutup', ''),
            WordExportService::buildFontStyle($elStyles['paragraf_penutup'] ?? [], $fontName, $bodySize),
            WordExportService::buildParagraphStyle(array_merge(['align' => 'justify'], $elStyles['paragraf_penutup'] ?? []), $lineHeight)
        );

        // Date line above right-hand signature block (text left-aligned per sarsip standard)
        $sigDateTbl = $section->addTable($borderlessTbl);
        $dr = $sigDateTbl->addRow(null, ['cantSplit' => true]);
        $dr->addCell(Converter::cmToTwip(9.4))->addText('', $fNorm, ['spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(8.0))->addText(
            WordExportService::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'),
            WordExportService::buildFontStyle($elStyles['kota_tanggal'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceBefore' => 120, 'spaceAfter' => 60]
        );

        // Two-column signature block (Pihak Pertama & Pihak Kedua — left-aligned text)
        $sigTbl = $section->addTable($borderlessTbl);
        $rSig = $sigTbl->addRow(null, ['cantSplit' => true]);

        $cLeft = $rSig->addCell(Converter::cmToTwip(9.4));
        $cLeft->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak1_label', 'PIHAK PERTAMA,'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['ttd_pihak1_label'] ?? []), $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $cLeft->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak1_sub', 'Yang Menyerahkan,'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak1_sub'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $cLeft->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak1_jabatan', '-'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak1_jabatan'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
        $cLeft->addTextBreak(3);
        $cLeft->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak1_nama', '-'),
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['ttd_pihak1_nama'] ?? []), $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 10, 'lineHeight' => 1.1]
        );
        $cLeft->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak1_pangkat', '-'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak1_pangkat'] ?? [], $fontName, $smallSize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $cLeft->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak1_nip', 'NIP. -'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak1_nip'] ?? [], $fontName, $smallSize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );

        $cRight = $rSig->addCell(Converter::cmToTwip(8.0));
        $cRight->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak2_label', 'PIHAK KEDUA,'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['ttd_pihak2_label'] ?? []), $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $cRight->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak2_sub', 'Yang Menerima,'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak2_sub'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $cRight->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak2_jabatan', '-'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak2_jabatan'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
        $cRight->addTextBreak(3);
        $cRight->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak2_nama', '-'),
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['ttd_pihak2_nama'] ?? []), $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 10, 'lineHeight' => 1.1]
        );
        $cRight->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak2_pangkat', '-'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak2_pangkat'] ?? [], $fontName, $smallSize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $cRight->addText(
            WordExportService::mergeFieldText($doc, 'ttd_pihak2_nip', 'NIP. -'),
            WordExportService::buildFontStyle($elStyles['ttd_pihak2_nip'] ?? [], $fontName, $smallSize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );

        // Centered Mengetahui block (box centered using side spacers, text left-aligned)
        $section->addText('', ['size' => 1], ['spaceAfter' => 100]);
        $mkTbl = $section->addTable($borderlessTbl);
        $mr = $mkTbl->addRow(null, ['cantSplit' => true]);
        $mr->addCell(Converter::cmToTwip(4.7))->addText('', $fNorm, ['spaceAfter' => 0]);
        $mc = $mr->addCell(Converter::cmToTwip(8.0));
        $mc->addText(
            WordExportService::mergeFieldText($doc, 'ttd_mengetahui_label', 'Mengetahui,'),
            WordExportService::buildFontStyle($elStyles['ttd_mengetahui_label'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $mc->addText(
            WordExportService::mergeFieldText($doc, 'ttd_mengetahui_jabatan', '-'),
            WordExportService::buildFontStyle($elStyles['ttd_mengetahui_jabatan'] ?? [], $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.15]
        );
        $mc->addTextBreak(3);
        $mc->addText(
            WordExportService::mergeFieldText($doc, 'ttd_mengetahui_nama', '-'),
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['ttd_mengetahui_nama'] ?? []), $fontName, $bodySize),
            ['alignment' => Jc::START, 'spaceAfter' => 10, 'lineHeight' => 1.1]
        );
        $mkPangkatVal = trim(WordExportService::mergeFieldText($doc, 'ttd_mengetahui_pangkat', '-'));
        if ($mkPangkatVal !== '' && $mkPangkatVal !== '-') {
            $mc->addText(
                $mkPangkatVal,
                WordExportService::buildFontStyle($elStyles['ttd_mengetahui_pangkat'] ?? [], $fontName, $smallSize),
                ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
            );
        }
        $mc->addText(
            WordExportService::mergeFieldText($doc, 'ttd_mengetahui_nip', 'NIP. -'),
            WordExportService::buildFontStyle($elStyles['ttd_mengetahui_nip'] ?? [], $fontName, $smallSize),
            ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.1]
        );
        $mr->addCell(Converter::cmToTwip(4.7))->addText('', $fNorm, ['spaceAfter' => 0]);
    }
}
