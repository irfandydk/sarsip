<?php
declare(strict_types=1);

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;

final class CutiWordBuilder
{
    private static function tw(float $cm): int
    {
        return (int) round(Converter::cmToTwip($cm));
    }

    private static function pt(float $size): float
    {
        return round($size * 2) / 2;
    }

    /**
     * Built-in PhpWord builder for doc_type='cuti' (Blocks I-VIII mirroring doc_cuti.php).
     *
     * @param array<string, mixed> $doc
     */
    public static function buildCutiDocument(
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
        $baseSize = self::pt(min(9.5, max(8.0, $fontSize - 1.0)));
        $smallSize = self::pt(min(8.0, max(7.0, $baseSize - 1.0)));

        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'pageSizeW' => self::tw(21.0),
            'pageSizeH' => self::tw(29.7),
            'marginTop' => self::tw(0.55),
            'marginBottom' => self::tw(0.55),
            'marginLeft' => self::tw(1.4),
            'marginRight' => self::tw(1.4),
        ]);

        WordExportService::addKopInstansi($section, $meta, $fontName, 18.2);

        $tglSurat = WordExportService::mergeFieldText($doc, 'tanggal_surat', '');
        $section->addText(
            $tglSurat,
            WordExportService::buildFontStyle($elStyles['tanggal_surat'] ?? [], $fontName, $baseSize),
            ['alignment' => Jc::END, 'spaceAfter' => 10, 'lineHeight' => 1.0]
        );

        $kepadaYth = WordExportService::mergeFieldText($doc, 'kepada_yth', 'Yth. Kepala Kantor');
        $kepadaKota = WordExportService::mergeFieldText($doc, 'kepada_kota', 'KENDARI');
        $section->addText('Kepada', ['name' => $fontName, 'size' => $baseSize], ['spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText($kepadaYth, WordExportService::buildFontStyle($elStyles['kepada_yth'] ?? [], $fontName, $baseSize), ['spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText('Di', ['name' => $fontName, 'size' => $baseSize], ['spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText('    ' . $kepadaKota, WordExportService::buildFontStyle($elStyles['kepada_kota'] ?? [], $fontName, $baseSize), ['spaceAfter' => 25, 'lineHeight' => 1.0]);

        $title = WordExportService::mergeFieldText($doc, 'title', 'FORMULIR PERMINTAAN DAN PEMBERIAN CUTI');
        $nomorDok = WordExportService::mergeFieldText($doc, 'nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? 'SIC. -'));
        $section->addText(
            $title,
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => 'single'], $elStyles['title'] ?? []), $fontName, $baseSize + 0.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.0]
        );
        $section->addText(
            'NOMOR : ' . $nomorDok,
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $baseSize),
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
        $pLeft = ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.0];
        $addSpacer = static fn () => $section->addText('', ['size' => 1], ['spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 0.15]);

        // I. DATA PEGAWAI (18.2 cm total: 2.9 + 6.2 + 2.9 + 6.2)
        $t1 = $section->addTable($tblStyle);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(self::tw(18.2), ['gridSpan' => 4])->addText('I. DATA PEGAWAI', $fBold, $pHdr);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(self::tw(2.9))->addText('Nama', $fNorm, $pCompact);
        $t1->addCell(self::tw(6.2))->addText(WordExportService::mergeFieldText($doc, 'pegawai_nama', '-'), WordExportService::buildFontStyle($elStyles['pegawai_nama'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addCell(self::tw(2.9))->addText('NIP', $fNorm, $pCompact);
        $t1->addCell(self::tw(6.2))->addText(WordExportService::mergeFieldText($doc, 'pegawai_nip', '-'), WordExportService::buildFontStyle($elStyles['pegawai_nip'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(self::tw(2.9))->addText('Jabatan', $fNorm, $pCompact);
        $t1->addCell(self::tw(6.2))->addText(WordExportService::mergeFieldText($doc, 'pegawai_jabatan', '-'), WordExportService::buildFontStyle($elStyles['pegawai_jabatan'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addCell(self::tw(2.9))->addText('Masa Kerja', $fNorm, $pCompact);
        $t1->addCell(self::tw(6.2))->addText(WordExportService::mergeFieldText($doc, 'pegawai_masa_kerja', '-'), WordExportService::buildFontStyle($elStyles['pegawai_masa_kerja'] ?? [], $fontName, $smallSize), $pCompact);
        $t1->addRow(null, $rowNoSplit);
        $t1->addCell(self::tw(2.9))->addText('Unit Kerja', $fNorm, $pCompact);
        $t1->addCell(self::tw(15.3), ['gridSpan' => 3])->addText(WordExportService::mergeFieldText($doc, 'pegawai_unit_kerja', '-'), WordExportService::buildFontStyle($elStyles['pegawai_unit_kerja'] ?? [], $fontName, $smallSize), $pCompact);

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
        $t2->addCell(self::tw(18.2), ['gridSpan' => 4])->addText('II. JENIS CUTI YANG DIAMBIL', $fBold, $pHdr);
        for ($i = 0; $i < count($jenisItems); $i += 2) {
            $left = $jenisItems[$i];
            $right = $jenisItems[$i + 1] ?? null;
            $t2->addRow(null, $rowNoSplit);
            $lKey = 'jenis_centang_' . (int) $left['id_jenis'];
            $lDefault = ((int) $left['id_jenis'] === $selectedJenisId) ? '✓' : '-';
            $t2->addCell(self::tw(7.5))->addText(($i + 1) . '. ' . (string) $left['nama_jenis'], $fNorm, $pCompact);
            $t2->addCell(self::tw(1.6))->addText(
                WordExportService::mergeFieldText($doc, $lKey, $lDefault),
                WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles[$lKey] ?? []), $fontName, $smallSize),
                WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$lKey] ?? []), 1.05)
            );
            if ($right !== null) {
                $rKey = 'jenis_centang_' . (int) $right['id_jenis'];
                $rDefault = ((int) $right['id_jenis'] === $selectedJenisId) ? '✓' : '-';
                $t2->addCell(self::tw(7.5))->addText(($i + 2) . '. ' . (string) $right['nama_jenis'], $fNorm, $pCompact);
                $t2->addCell(self::tw(1.6))->addText(
                    WordExportService::mergeFieldText($doc, $rKey, $rDefault),
                    WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles[$rKey] ?? []), $fontName, $smallSize),
                    WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$rKey] ?? []), 1.05)
                );
            } else {
                $t2->addCell(self::tw(7.5))->addText('', $fNorm, $pCompact);
                $t2->addCell(self::tw(1.6))->addText('-', $fNorm, $pCenter);
            }
        }

        $addSpacer();

        // III. ALASAN CUTI (18.2 cm)
        $t3 = $section->addTable($tblStyle);
        $t3->addRow(null, $rowNoSplit);
        $t3->addCell(self::tw(18.2))->addText('III. ALASAN CUTI', $fBold, $pHdr);
        $t3->addRow(self::tw(0.45), $rowNoSplit);
        WordExportService::addMultilineText(
            $t3->addCell(self::tw(18.2)),
            WordExportService::mergeFieldText($doc, 'alasan', '-'),
            WordExportService::buildFontStyle($elStyles['alasan'] ?? [], $fontName, $smallSize),
            WordExportService::buildParagraphStyle($elStyles['alasan'] ?? [], 1.1)
        );

        $addSpacer();

        // IV. LAMANYA CUTI (18.2 cm: 7.3 + 2.6 + 3.6 + 1.1 + 3.6)
        $t4 = $section->addTable($tblStyle);
        $t4->addRow(null, $rowNoSplit);
        $t4->addCell(self::tw(18.2), ['gridSpan' => 5])->addText('IV. LAMANYA CUTI', $fBold, $pHdr);
        $t4->addRow(null, $rowNoSplit);
        $t4->addCell(self::tw(7.3))->addText(WordExportService::mergeFieldText($doc, 'lama_cuti_label', '-'), WordExportService::buildFontStyle($elStyles['lama_cuti_label'] ?? [], $fontName, $smallSize), $pCompact);
        $t4->addCell(self::tw(2.6))->addText('Mulai tanggal', $fNorm, $pCompact);
        $t4->addCell(self::tw(3.6))->addText(WordExportService::mergeFieldText($doc, 'tgl_mulai_label', '-'), WordExportService::buildFontStyle($elStyles['tgl_mulai_label'] ?? [], $fontName, $smallSize), $pCenter);
        $t4->addCell(self::tw(1.1))->addText('s.d', $fNorm, $pCenter);
        $t4->addCell(self::tw(3.6))->addText(WordExportService::mergeFieldText($doc, 'tgl_selesai_label', '-'), WordExportService::buildFontStyle($elStyles['tgl_selesai_label'] ?? [], $fontName, $smallSize), $pCenter);

        $addSpacer();

        // V. CATATAN CUTI (18.2 cm: 2.4 + 2.4 + 3.4 + 7.5 + 2.5)
        $t5 = $section->addTable($tblStyle);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(self::tw(18.2), ['gridSpan' => 5])->addText('V. CATATAN CUTI', $fBold, $pHdr);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(self::tw(8.2), ['gridSpan' => 3])->addText('1. CUTI TAHUNAN', $fBold, $pCompact);
        $t5->addCell(self::tw(7.5))->addText('2. CUTI BESAR', $fNorm, $pCompact);
        $t5->addCell(self::tw(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(self::tw(2.4))->addText('Tahun', $fBold, $pCenter);
        $t5->addCell(self::tw(2.4))->addText('Sisa', $fBold, $pCenter);
        $t5->addCell(self::tw(3.4))->addText('Keterangan', $fBold, $pCenter);
        $t5->addCell(self::tw(7.5))->addText('3. CUTI SAKIT', $fNorm, $pCompact);
        $t5->addCell(self::tw(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(self::tw(2.4))->addText('N-2', $fNorm, $pCenter);
        $t5->addCell(self::tw(2.4))->addText(WordExportService::mergeFieldText($doc, 'catatan_n2_sisa', '0'), WordExportService::buildFontStyle($elStyles['catatan_n2_sisa'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles['catatan_n2_sisa'] ?? []), 1.0));
        $t5->addCell(self::tw(3.4))->addText(WordExportService::mergeFieldText($doc, 'catatan_n2_ket', '-'), WordExportService::buildFontStyle($elStyles['catatan_n2_ket'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles['catatan_n2_ket'] ?? []), 1.0));
        $t5->addCell(self::tw(7.5))->addText('4. CUTI MELAHIRKAN', $fNorm, $pCompact);
        $t5->addCell(self::tw(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(self::tw(2.4))->addText('N-1', $fNorm, $pCenter);
        $t5->addCell(self::tw(2.4))->addText(WordExportService::mergeFieldText($doc, 'catatan_n1_sisa', '0'), WordExportService::buildFontStyle($elStyles['catatan_n1_sisa'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles['catatan_n1_sisa'] ?? []), 1.0));
        $t5->addCell(self::tw(3.4))->addText(WordExportService::mergeFieldText($doc, 'catatan_n1_ket', '-'), WordExportService::buildFontStyle($elStyles['catatan_n1_ket'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles['catatan_n1_ket'] ?? []), 1.0));
        $t5->addCell(self::tw(7.5))->addText('5. CUTI KARENA ALASAN PENTING', $fNorm, $pCompact);
        $t5->addCell(self::tw(2.5))->addText('', $fNorm, $pCompact);
        $t5->addRow(null, $rowNoSplit);
        $t5->addCell(self::tw(2.4))->addText('N', $fNorm, $pCenter);
        $t5->addCell(self::tw(2.4))->addText(WordExportService::mergeFieldText($doc, 'catatan_n_sisa', '12'), WordExportService::buildFontStyle($elStyles['catatan_n_sisa'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles['catatan_n_sisa'] ?? []), 1.0));
        $t5->addCell(self::tw(3.4))->addText(WordExportService::mergeFieldText($doc, 'catatan_n_ket', '-'), WordExportService::buildFontStyle($elStyles['catatan_n_ket'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles['catatan_n_ket'] ?? []), 1.0));
        $t5->addCell(self::tw(7.5))->addText('6. CUTI BERSAMA / LAINNYA', $fNorm, $pCompact);
        $t5->addCell(self::tw(2.5))->addText('', $fNorm, $pCompact);

        $addSpacer();

        // VI. ALAMAT SELAMA MENJALANKAN CUTI (18.2 cm: 9.1 + 2.0 + 7.1)
        $t6 = $section->addTable($tblStyle);
        $t6->addRow(null, $rowNoSplit);
        $t6->addCell(self::tw(18.2), ['gridSpan' => 3])->addText('VI. ALAMAT SELAMA MENJALANKAN CUTI', $fBold, $pHdr);
        $t6->addRow(null, $rowNoSplit);
        $t6->addCell(self::tw(9.1), ['vMerge' => 'restart', 'valign' => 'top'])
            ->addText(WordExportService::mergeFieldText($doc, 'alamat_selama_cuti', '-'), WordExportService::buildFontStyle($elStyles['alamat_selama_cuti'] ?? [], $fontName, $smallSize), $pCompact);
        $t6->addCell(self::tw(2.0))->addText('TLP', $fBold, $pCompact);
        $t6->addCell(self::tw(7.1))->addText(WordExportService::mergeFieldText($doc, 'no_hp', '-'), WordExportService::buildFontStyle($elStyles['no_hp'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['no_hp'] ?? [], 1.0));
        $t6->addRow(null, $rowNoSplit);
        $t6->addCell(self::tw(9.1), ['vMerge' => 'continue']);
        $sig6 = $t6->addCell(self::tw(9.1), ['gridSpan' => 2]);
        $sig6->addText('Hormat saya,', $fNorm, $pLeft);
        $sig6->addText('', ['size' => 2], ['spaceAfter' => 130, 'lineHeight' => 0.8]);
        $sig6->addText(WordExportService::mergeFieldText($doc, 'ttd_pemohon_nama', '-'), WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['ttd_pemohon_nama'] ?? []), $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_pemohon_nama'] ?? [], 1.0));
        $sig6->addText(WordExportService::mergeFieldText($doc, 'ttd_pemohon_nip', '-'), WordExportService::buildFontStyle($elStyles['ttd_pemohon_nip'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_pemohon_nip'] ?? [], 1.0));

        $addSpacer();

        // VII. PERTIMBANGAN ATASAN LANGSUNG (symmetric 4 × 4.55 = 18.2 cm; sig row 9.1 + 9.1 cm)
        $t7 = $section->addTable($tblStyle);
        $t7->addRow(null, $rowNoSplit);
        $t7->addCell(self::tw(18.2), ['gridSpan' => 4])->addText('VII. PERTIMBANGAN ATASAN LANGSUNG', $fBold, $pHdr);
        $t7->addRow(null, $rowNoSplit);
        foreach (['DISETUJUI', 'PERUBAHAN', 'DITANGGUHKAN', 'TIDAK DISETUJUI'] as $lbl) {
            $t7->addCell(self::tw(4.55))->addText($lbl, $fBold, $pCenter);
        }
        $t7->addRow(self::tw(0.32), $rowNoSplit);
        for ($c = 1; $c <= 4; $c++) {
            $optKey = 'atasan_opt_' . $c;
            $t7->addCell(self::tw(4.55))->addText(
                WordExportService::mergeFieldText($doc, $optKey, ''),
                WordExportService::buildFontStyle($elStyles[$optKey] ?? [], $fontName, $smallSize),
                WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$optKey] ?? []), 1.0)
            );
        }
        $t7->addRow(null, $rowNoSplit);
        $t7->addCell(self::tw(9.1), ['gridSpan' => 2])->addText('', $fNorm, $pCompact);
        $sig7 = $t7->addCell(self::tw(9.1), ['gridSpan' => 2]);
        $sig7->addText(WordExportService::mergeFieldText($doc, 'ttd_atasan_jabatan', 'Atasan Langsung'), WordExportService::buildFontStyle($elStyles['ttd_atasan_jabatan'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_atasan_jabatan'] ?? [], 1.0));
        $sig7->addText('', ['size' => 2], ['spaceAfter' => 130, 'lineHeight' => 0.8]);
        $sig7->addText(WordExportService::mergeFieldText($doc, 'ttd_atasan_nama', '................................'), WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['ttd_atasan_nama'] ?? []), $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_atasan_nama'] ?? [], 1.0));
        $sig7->addText(WordExportService::mergeFieldText($doc, 'ttd_atasan_nip', 'NIP. ........................'), WordExportService::buildFontStyle($elStyles['ttd_atasan_nip'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_atasan_nip'] ?? [], 1.0));

        $addSpacer();

        // VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI (symmetric 4 × 4.55 = 18.2 cm; sig row 9.1 + 9.1 cm)
        $t8 = $section->addTable($tblStyle);
        $t8->addRow(null, $rowNoSplit);
        $t8->addCell(self::tw(18.2), ['gridSpan' => 4])->addText('VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI', $fBold, $pHdr);
        $t8->addRow(null, $rowNoSplit);
        foreach (['DISETUJUI', 'PERUBAHAN', 'DITANGGUHKAN', 'TIDAK DISETUJUI'] as $lbl) {
            $t8->addCell(self::tw(4.55))->addText($lbl, $fBold, $pCenter);
        }
        $t8->addRow(self::tw(0.32), $rowNoSplit);
        for ($c = 1; $c <= 4; $c++) {
            $optKey = 'pejabat_opt_' . $c;
            $t8->addCell(self::tw(4.55))->addText(
                WordExportService::mergeFieldText($doc, $optKey, ''),
                WordExportService::buildFontStyle($elStyles[$optKey] ?? [], $fontName, $smallSize),
                WordExportService::buildParagraphStyle(array_merge(['align' => 'center'], $elStyles[$optKey] ?? []), 1.0)
            );
        }
        $t8->addRow(null, $rowNoSplit);
        $t8->addCell(self::tw(9.1), ['gridSpan' => 2])->addText('', $fNorm, $pCompact);
        $sig8 = $t8->addCell(self::tw(9.1), ['gridSpan' => 2]);
        $sig8->addText(WordExportService::mergeFieldText($doc, 'ttd_pejabat_jabatan', 'Kepala Kantor'), WordExportService::buildFontStyle($elStyles['ttd_pejabat_jabatan'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_pejabat_jabatan'] ?? [], 1.0));
        $sig8->addText('', ['size' => 2], ['spaceAfter' => 130, 'lineHeight' => 0.8]);
        $sig8->addText(WordExportService::mergeFieldText($doc, 'ttd_pejabat_nama', '................................'), WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['ttd_pejabat_nama'] ?? []), $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_pejabat_nama'] ?? [], 1.0));
        $sig8->addText(WordExportService::mergeFieldText($doc, 'ttd_pejabat_nip', 'NIP. ........................'), WordExportService::buildFontStyle($elStyles['ttd_pejabat_nip'] ?? [], $fontName, $smallSize), WordExportService::buildParagraphStyle($elStyles['ttd_pejabat_nip'] ?? [], 1.0));

        $fNote = ['name' => $fontName, 'size' => 6.8];
        $pNote = ['spaceAfter' => 0, 'lineHeight' => 1.0];
        $section->addText('Catatan :', ['name' => $fontName, 'size' => 6.8, 'bold' => true], ['spaceBefore' => 20, 'spaceAfter' => 0, 'lineHeight' => 1.0]);
        $section->addText('1. Coret yang tidak perlu', $fNote, $pNote);
        $section->addText('2. Pilih salah satu dengan memberi tanda centang (✓)', $fNote, $pNote);
        $section->addText('3. Diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan cuti', $fNote, $pNote);
        $section->addText('4. Diberikan tanda centang dan alasannya', $fNote, $pNote);
        $section->addText('(N = Cuti tahun berjalan; N-1 = Sisa cuti 1 tahun sebelumnya; N-2 = Sisa cuti 2 tahun sebelumnya)', $fNote, $pNote);
    }
}
