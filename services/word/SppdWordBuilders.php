<?php
declare(strict_types=1);

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;

final class SppdWordBuilders
{
    /**
     * 1. Built-in PhpWord builder for doc_type='sppd_spd_kolektif' (A4 Portrait, IMG_4815).
     *
     * @param array<string, mixed> $doc
     */
    public static function buildSpdKolektifDocument(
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

        WordExportService::addSpdHeader($section, $doc, $meta, $elStyles, $fontName, $fontSize, 17.4);

        $section->addText(
            WordExportService::mergeFieldText($doc, 'title', 'SURAT PERJALANAN DINAS (SPD)'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['title'] ?? []), $fontName, min(11.0, $fontSize)),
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
            WordExportService::addMultilineText($r->addCell(Converter::cmToTwip(5.7)), $label, $fNorm, $pC);
            WordExportService::addMultilineText(
                $r->addCell(Converter::cmToTwip(10.9)),
                WordExportService::mergeFieldText($doc, $key, $val),
                WordExportService::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize),
                $pC
            );
        };

        $addRow('1.', 'Pejabat Pembuat Komitmen', 'Pejabat Pembuat Komitmen', 'ppk_label');
        $addRow('2.', 'Nama/NIP pegawai yang melaksanakan perjalanan dinas', '-', 'pegawai_nama_nip');
        WordExportService::addSpdSubRows(
            $tbl,
            '3.',
            [
                ['a. Pangkat dan golongan', 'a. ' . WordExportService::mergeFieldText($doc, 'pangkat_golongan', '-'), WordExportService::buildFontStyle($elStyles['pangkat_golongan'] ?? [], $fontName, $smallSize)],
                ['b. Jabatan / Instansi', 'b. ' . WordExportService::mergeFieldText($doc, 'jabatan_instansi', '-'), WordExportService::buildFontStyle($elStyles['jabatan_instansi'] ?? [], $fontName, $smallSize)],
                ['c. Tingkat Biaya perjalanan dinas', 'c. ' . WordExportService::mergeFieldText($doc, 'tingkat_biaya', 'C'), WordExportService::buildFontStyle($elStyles['tingkat_biaya'] ?? [], $fontName, $smallSize)],
            ],
            0.8, 5.7, 10.9, $fBold, $fNorm, $pC
        );
        $addRow('4.', 'Maksud perjalanan dinas', '-', 'maksud_perjalanan');
        $addRow('5.', 'Alat angkutan yang dipergunakan', '-', 'alat_angkutan');
        WordExportService::addSpdSubRows(
            $tbl,
            '6.',
            [
                ['a. Tempat berangkat', 'a. ' . WordExportService::mergeFieldText($doc, 'tempat_berangkat', '-'), WordExportService::buildFontStyle($elStyles['tempat_berangkat'] ?? [], $fontName, $smallSize)],
                ['b. Tempat Tujuan', 'b. ' . WordExportService::mergeFieldText($doc, 'tempat_tujuan', '-'), WordExportService::buildFontStyle($elStyles['tempat_tujuan'] ?? [], $fontName, $smallSize)],
            ],
            0.8, 5.7, 10.9, $fBold, $fNorm, $pC
        );
        WordExportService::addSpdSubRows(
            $tbl,
            '7.',
            [
                ['a. Lamanya Perjalanan Dinas', 'a. ' . WordExportService::mergeFieldText($doc, 'lama_hari', '-'), WordExportService::buildFontStyle($elStyles['lama_hari'] ?? [], $fontName, $smallSize)],
                ['b. Tanggal berangkat', 'b. ' . WordExportService::mergeFieldText($doc, 'tgl_berangkat', '-'), WordExportService::buildFontStyle($elStyles['tgl_berangkat'] ?? [], $fontName, $smallSize)],
                ['c. Tanggal harus kembali/tiba di tempat baru *)', 'c. ' . WordExportService::mergeFieldText($doc, 'tgl_kembali', '-'), WordExportService::buildFontStyle($elStyles['tgl_kembali'] ?? [], $fontName, $smallSize)],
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
                    $sr->addCell(Converter::cmToTwip(3.4))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_tgl_lahir", '-'), ['name' => $fontName, 'size' => $pFontSize], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_keterangan", '-'), ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                } else {
                    $sr->addCell(Converter::cmToTwip(3.4))->addText('', ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText('', ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                    $sr->addCell(Converter::cmToTwip(2.0))->addText('', ['name' => $fontName, 'size' => $pFontSize], ['spaceAfter' => 0]);
                }
            }
        }

        WordExportService::addSpdSubRows(
            $tbl,
            '9.',
            [
                ['Pembebanan Anggaran:', '', $fNorm],
                ['   a. Instansi', 'a. ' . WordExportService::mergeFieldText($doc, 'anggaran_instansi', '-'), WordExportService::buildFontStyle($elStyles['anggaran_instansi'] ?? [], $fontName, $smallSize)],
                ['   b. Akun', 'b. ' . WordExportService::mergeFieldText($doc, 'anggaran_akun', '-'), WordExportService::buildFontStyle($elStyles['anggaran_akun'] ?? [], $fontName, $smallSize)],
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
        $dtr1->addCell(Converter::cmToTwip(4.9))->addText(WordExportService::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), $fNorm, ['spaceAfter' => 0]);
        $dtr2 = $dtTbl->addRow();
        $dtr2->addCell(Converter::cmToTwip(2.8))->addText('Tanggal', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(4.9))->addText(WordExportService::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), $fNorm, ['spaceAfter' => 0]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceBefore' => 40, 'spaceAfter' => 10]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_unit', ''), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc->addTextBreak(2);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 15]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 3. Built-in PhpWord builder for doc_type='sppd_mandiri' (1 page: Lembar SPD 10 baris).
     * Dipisahkan dari Lembar Visum (buildSppdVisumDocument).
     *
     * @param array<string, mixed> $doc
     */
    public static function buildSppdMandiriDocument(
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
        WordExportService::addSpdHeader($s1, $doc, $meta, $elStyles, $fontName, $fontSize, 17.4);
        $s1->addText(
            WordExportService::mergeFieldText($doc, 'title', 'SURAT PERJALANAN DINAS (SPD)'),
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 0.5),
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
            WordExportService::addMultilineText($r->addCell(Converter::cmToTwip(7.1), ['valign' => 'top']), $lbl, $fNorm, $pC);
            WordExportService::addMultilineText($r->addCell(Converter::cmToTwip(9.4), ['valign' => 'top']), $val, WordExportService::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize), $pC);
        };

        $addSingle('1.', 'Pejabat Pembuat Komitmen', WordExportService::mergeFieldText($doc, 'ppk_label', 'Pejabat Pembuat Komitmen'), 'ppk_label');
        $addSingle('2.', 'Nama / NIP pegawai yang melaksanakan perjalanan dinas', WordExportService::mergeFieldText($doc, "peserta_{$pid}_nama", '-') . "\nNIP. " . WordExportService::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), "peserta_{$pid}_nama");
        WordExportService::addSpdSubRows(
            $t1,
            '3.',
            [
                ['a. Pangkat dan golongan', 'a. ' . WordExportService::mergeFieldText($doc, 'pangkat_golongan', '-'), WordExportService::buildFontStyle($elStyles['pangkat_golongan'] ?? [], $fontName, $smallSize)],
                ['b. Jabatan / Instansi', 'b. ' . WordExportService::mergeFieldText($doc, 'jabatan_instansi', '-'), WordExportService::buildFontStyle($elStyles['jabatan_instansi'] ?? [], $fontName, $smallSize)],
                ['c. Tingkat Biaya perjalanan dinas', 'c. ' . WordExportService::mergeFieldText($doc, 'tingkat_biaya', 'C'), WordExportService::buildFontStyle($elStyles['tingkat_biaya'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        $addSingle('4.', 'Maksud perjalanan dinas', WordExportService::mergeFieldText($doc, 'maksud_perjalanan', '-'), 'maksud_perjalanan');
        $addSingle('5.', 'Alat angkutan yang dipergunakan', WordExportService::mergeFieldText($doc, 'alat_angkutan', '-'), 'alat_angkutan');
        WordExportService::addSpdSubRows(
            $t1,
            '6.',
            [
                ['a. Tempat berangkat', 'a. ' . WordExportService::mergeFieldText($doc, 'tempat_berangkat', '-'), WordExportService::buildFontStyle($elStyles['tempat_berangkat'] ?? [], $fontName, $smallSize)],
                ['b. Tempat Tujuan', 'b. ' . WordExportService::mergeFieldText($doc, 'tempat_tujuan', '-'), WordExportService::buildFontStyle($elStyles['tempat_tujuan'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        WordExportService::addSpdSubRows(
            $t1,
            '7.',
            [
                ['a. Lamanya Perjalanan Dinas', 'a. ' . WordExportService::mergeFieldText($doc, 'lama_hari', '-'), WordExportService::buildFontStyle($elStyles['lama_hari'] ?? [], $fontName, $smallSize)],
                ['b. Tanggal berangkat', 'b. ' . WordExportService::mergeFieldText($doc, 'tgl_berangkat', '-'), WordExportService::buildFontStyle($elStyles['tgl_berangkat'] ?? [], $fontName, $smallSize)],
                ['c. Tanggal harus kembali/tiba di tempat baru *)', 'c. ' . WordExportService::mergeFieldText($doc, 'tgl_kembali', '-'), WordExportService::buildFontStyle($elStyles['tgl_kembali'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        $addSingle('8.', 'Pengikut : Nama / Tanggal Lahir / Keterangan', WordExportService::mergeFieldText($doc, 'pengikut_kosong', '-'), 'pengikut_kosong');
        WordExportService::addSpdSubRows(
            $t1,
            '9.',
            [
                ['Pembebanan Anggaran:', '', $fNorm],
                ['   a. Instansi', 'a. ' . WordExportService::mergeFieldText($doc, 'anggaran_instansi', '-'), WordExportService::buildFontStyle($elStyles['anggaran_instansi'] ?? [], $fontName, $smallSize)],
                ['   b. Akun', 'b. ' . WordExportService::mergeFieldText($doc, 'anggaran_akun', '-'), WordExportService::buildFontStyle($elStyles['anggaran_akun'] ?? [], $fontName, $smallSize)],
            ],
            0.9, 7.1, 9.4, $fBold, $fNorm, $pC
        );
        $addSingle('10.', 'Keterangan lain-lain', WordExportService::mergeFieldText($doc, 'keterangan_lain', '-'), 'keterangan_lain');

        $s1->addTextBreak(1);
        $sig1 = $s1->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig1->addRow();
        $sr->addCell(Converter::cmToTwip(9.4));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $dtTbl = $sc->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 10]);
        $dtr1 = $dtTbl->addRow();
        $dtr1->addCell(Converter::cmToTwip(2.8))->addText('Dikeluarkan di', $fNorm, ['spaceAfter' => 0]);
        $dtr1->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr1->addCell(Converter::cmToTwip(4.9))->addText(WordExportService::mergeFieldText($doc, 'dikeluarkan_di', 'Kendari'), $fNorm, ['spaceAfter' => 0]);
        $dtr2 = $dtTbl->addRow();
        $dtr2->addCell(Converter::cmToTwip(2.8))->addText('Tanggal', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(0.3))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $dtr2->addCell(Converter::cmToTwip(4.9))->addText(WordExportService::mergeFieldText($doc, 'tanggal_dikeluarkan', '-'), $fNorm, ['spaceAfter' => 0]);
        $sc->addText(
            WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'),
            $fBold,
            [
                'alignment' => Jc::START,
                'borderTopSize' => 6,
                'borderTopColor' => '000000',
                'spaceBefore' => 40,
                'spaceAfter' => 10,
            ]
        );
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_unit', ''), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 15]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 4. Built-in PhpWord builder for doc_type='sppd_visum' (1 page: Lembar Visum Blok I-VII).
     *
     * @param array<string, mixed> $doc
     */
    public static function buildSppdVisumDocument(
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
            ['I.', 'Berangkat dari', WordExportService::mergeFieldText($doc, 'visum_1_dari', ''), false],
            ['', '(Tempat kedudukan)', '', true],
            ['', 'Ke', WordExportService::mergeFieldText($doc, 'visum_1_ke', ''), false],
            ['', 'Pada Tanggal', WordExportService::mergeFieldText($doc, 'visum_1_tanggal', ''), false],
        ]);
        $v1r->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
        $addVisumSigGap($v1r);
        $v1r->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $v1r->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        foreach ([['II', '2'], ['III', '3'], ['IV', '4']] as [$rom, $idx]) {
            $vr = $vt->addRow(null, ['cantSplit' => true]);
            $lc = $vr->addCell(Converter::cmToTwip(8.7));
            $addVisumKv($lc, [
                ["{$rom}.", 'Tiba di', WordExportService::mergeFieldText($doc, "visum_{$idx}_tiba_di", ''), false],
                ['', 'Pada Tanggal', WordExportService::mergeFieldText($doc, "visum_{$idx}_tiba_tgl", ''), false],
            ]);
            $lc->addText('Kepala / Pejabat Tempat Tujuan', $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
            $addVisumSigGap($lc);
            $lc->addText('( .......................................... )', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $lc->addText('NIP. ..............................', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

            $rc = $vr->addCell(Converter::cmToTwip(8.7));
            $addVisumKv($rc, [
                ['', 'Berangkat dari', WordExportService::mergeFieldText($doc, "visum_{$idx}_berangkat_dari", ''), false],
                ['', 'Ke', WordExportService::mergeFieldText($doc, "visum_{$idx}_ke", ''), false],
                ['', 'Pada Tanggal', WordExportService::mergeFieldText($doc, "visum_{$idx}_berangkat_tgl", ''), false],
            ]);
            $rc->addText('Kepala / Pejabat Tempat Tujuan', $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
            $addVisumSigGap($rc);
            $rc->addText('( .......................................... )', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $rc->addText('NIP. ..............................', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        }

        $vr5 = $vt->addRow(null, ['cantSplit' => true]);
        $v5l = $vr5->addCell(Converter::cmToTwip(8.7));
        $addVisumKv($v5l, [
            ['V.', 'Tiba kembali di', WordExportService::mergeFieldText($doc, 'visum_5_tiba_di', ''), false],
            ['', '(Tempat kedudukan)', '', true],
            ['', 'Pada Tanggal', WordExportService::mergeFieldText($doc, 'visum_5_tiba_tgl', ''), false],
        ]);
        $v5l->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fNorm, ['alignment' => Jc::START, 'spaceBefore' => 20, 'spaceAfter' => 0]);
        $addVisumSigGap($v5l);
        $v5l->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $v5l->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $v5r = $vr5->addCell(Converter::cmToTwip(8.7));
        $v5r->addText(
            'Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.',
            $fNorm,
            ['alignment' => Jc::BOTH, 'spaceAfter' => 20, 'lineHeight' => 1.1]
        );
        $v5r->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $addVisumSigGap($v5r);
        $v5r->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $v5r->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $vr6 = $vt->addRow(Converter::cmToTwip(0.95), ['cantSplit' => true]);
        $v6c = $vr6->addCell(Converter::cmToTwip(17.4), ['gridSpan' => 2]);
        $v6c->addText('VI. Catatan Lain-Lain', $fBold, ['spaceAfter' => 10]);
        WordExportService::addMultilineText($v6c, WordExportService::mergeFieldText($doc, 'visum_6_catatan', ''), WordExportService::buildFontStyle($elStyles['visum_6_catatan'] ?? [], $fontName, $smallSize), ['spaceAfter' => 100, 'lineHeight' => $lineHeight]);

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
    public static function buildUangSakuDocument(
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
        $tr1->addCell(Converter::cmToTwip(4.7))->addText(WordExportService::mergeFieldText($doc, 'ta_label', ''), ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr2 = $tmInner->addRow();
        $tr2->addCell(Converter::cmToTwip(2.6))->addText('Mata Anggaran', ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr2->addCell(Converter::cmToTwip(0.3))->addText(':', ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $tr2->addCell(Converter::cmToTwip(4.7))->addText(WordExportService::mergeFieldText($doc, 'mata_anggaran', '-'), ['name' => $fontName, 'size' => $smallSize, 'bold' => true], ['spaceAfter' => 0]);
        $section->addText('', ['size' => 2], ['spaceAfter' => 60]);

        $section->addText(
            WordExportService::mergeFieldText($doc, 'title_line_1', 'DAFTAR PENERIMAAN PENGGANTIAN UANG SAKU'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['title_line_1'] ?? []), $fontName, $fontSize + 0.5),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
        );
        $section->addText(
            WordExportService::mergeFieldText($doc, 'title_line_2', 'DALAM RANGKA -'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['title_line_2'] ?? []), $fontName, $fontSize),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
        );
        $section->addText(
            'TANGGAL : ' . WordExportService::mergeFieldText($doc, 'tanggal_kegiatan', '-'),
            ['name' => $fontName, 'size' => $smallSize, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 10]
        );
        $section->addText(
            'Sesuai SPRINT Nomor : ' . WordExportService::mergeFieldText($doc, 'sprint_nomor', '-'),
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
            $nc->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles["peserta_{$pid}_nama"] ?? []), $fontName, $tblSize), ['spaceAfter' => 0]);
            $nc->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_nip", '-'), $tfNorm, ['spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(2.1))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_hari", '0 hari'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(2.7))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_tarif", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(2.9))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_jumlah", 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r->addCell(Converter::cmToTwip(3.4))->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_rekening", '-'), $tfNorm, ['spaceAfter' => 0]);
        }

        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(11.1), ['gridSpan' => 4])->addText('JUMLAH TOTAL', $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.9))->addText(WordExportService::mergeFieldText($doc, 'total_diterima', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(3.4))->addText('', $tfNorm, ['spaceAfter' => 0]);

        $section->addText(
            'Terbilang : ' . WordExportService::mergeFieldText($doc, 'terbilang', 'Nol rupiah'),
            ['name' => $fontName, 'size' => $smallSize, 'italic' => true, 'bold' => true],
            ['spaceBefore' => 60, 'spaceAfter' => 140, 'lineHeight' => $lineHeight]
        );

        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sc1 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc1->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_atas', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc1->addTextBreak(3);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $sc2 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc2->addText(WordExportService::mergeFieldText($doc, 'ttd_kanan_kota_tgl', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText('', $fNorm, ['spaceAfter' => 10]);
        $sc2->addText(WordExportService::mergeFieldText($doc, 'ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc2->addTextBreak(3);
        $sc2->addText(WordExportService::mergeFieldText($doc, 'ttd_kanan_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText(WordExportService::mergeFieldText($doc, 'ttd_kanan_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 4. Built-in PhpWord builder for doc_type='sppd_rincian_biaya' (A4 Portrait; single verbatim IMG_4819.heic or Daftar Nominatif sub_id=0).
     *
     * @param array<string, mixed> $doc
     */
    public static function buildRincianBiayaDocument(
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
                WordExportService::mergeFieldText($doc, 'title', 'DAFTAR NOMINATIF PERJALANAN DINAS'),
                WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => 'single'], $elStyles['title'] ?? []), $fontName, max(10.0, $fontSize + 0.5)),
                ['alignment' => Jc::CENTER, 'spaceAfter' => 140]
            );

            $metaTbl = $section->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 15]);
            $mr1 = $metaTbl->addRow();
            $mr1->addCell(Converter::cmToTwip(3.0))->addText('KODE SATKER', $fBold, ['spaceAfter' => 0]);
            $mr1->addCell(Converter::cmToTwip(0.4))->addText(':', $fBold, ['spaceAfter' => 0]);
            $mr1->addCell(Converter::cmToTwip(18.0))->addText(WordExportService::mergeFieldText($doc, 'kode_satker', '614816'), $fBold, ['spaceAfter' => 0]);
            $mr2 = $metaTbl->addRow();
            $mr2->addCell(Converter::cmToTwip(3.0))->addText('SATKER', $fBold, ['spaceAfter' => 0]);
            $mr2->addCell(Converter::cmToTwip(0.4))->addText(':', $fBold, ['spaceAfter' => 0]);
            $mr2->addCell(Converter::cmToTwip(18.0))->addText(WordExportService::mergeFieldText($doc, 'nama_satker', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'), $fBold, ['spaceAfter' => 0]);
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
                $r->addCell(Converter::cmToTwip($cw[1]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), $tfBold, ['spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[2]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_pangkat_gol", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[3]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_tujuan", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[4]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_tgl_berangkat", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[5]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_tgl_kembali", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[6]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_lama", '1 Hari'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[7]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_uang_harian", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[8]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_transport", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[9]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_penginapan", 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[10]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_jumlah", 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
                $r->addCell(Converter::cmToTwip($cw[11]), ['valign' => 'center'])->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_keterangan", '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            }

            $tr = $tbl->addRow();
            $lblWidth = $cw[0] + $cw[1] + $cw[2] + $cw[3] + $cw[4] + $cw[5] + $cw[6];
            $tr->addCell(Converter::cmToTwip($lblWidth), ['gridSpan' => 7])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[7]))->addText(WordExportService::mergeFieldText($doc, 'total_uang_harian', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[8]))->addText(WordExportService::mergeFieldText($doc, 'total_transport', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[9]))->addText(WordExportService::mergeFieldText($doc, 'total_penginapan', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[10]))->addText(WordExportService::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $tr->addCell(Converter::cmToTwip($cw[11]))->addText('', $tfNorm, ['spaceAfter' => 0]);

            $section->addText('', [], ['spaceAfter' => 200]);

            $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
            $sr = $sig->addRow();
            $c1 = $sr->addCell(Converter::cmToTwip(13.65));
            $c1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_judul', 'YANG MEMERINTAHKAN PERJALANAN DINAS'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_an', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c1->addText(WordExportService::mergeFieldText($doc, 'ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
            $c1->addTextBreak(3);
            $c1->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c1->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

            $c2 = $sr->addCell(Converter::cmToTwip(13.65));
            $c2->addText(WordExportService::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c2->addText(WordExportService::mergeFieldText($doc, 'ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
            $c2->addTextBreak(4);
            $c2->addText(WordExportService::mergeFieldText($doc, 'ttd_bendahara_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
            $c2->addText(WordExportService::mergeFieldText($doc, 'ttd_bendahara_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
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
            WordExportService::mergeFieldText($doc, 'header_instansi_1', 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi_1'] ?? []), $fontName, $smallSize + 0.5),
            ['alignment' => Jc::START, 'spaceAfter' => 10, 'lineHeight' => 1.05]
        );
        $section->addText(
            WordExportService::mergeFieldText($doc, 'header_instansi_2', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['header_instansi_2'] ?? []), $fontName, $smallSize + 0.5),
            ['alignment' => Jc::START, 'spaceAfter' => 120, 'lineHeight' => 1.05]
        );

        // Centered bold title (NO underline)
        $section->addText(
            WordExportService::mergeFieldText($doc, 'title', 'RINCIAN BIAYA PERJALANAN DINAS'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.0),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 120]
        );

        // 2-line metadata
        $metaTbl = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 15]);
        $mr1 = $metaTbl->addRow();
        $mr1->addCell(Converter::cmToTwip(4.4))->addText('Lampiran SPPD Nomor', $fNorm, ['spaceAfter' => 0]);
        $mr1->addCell(Converter::cmToTwip(0.4))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $mr1->addCell(Converter::cmToTwip(12.6))->addText(WordExportService::mergeFieldText($doc, 'nomor_spd_lampiran', '-'), WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_spd_lampiran'] ?? []), $fontName, $smallSize), ['spaceAfter' => 0]);
        $mr2 = $metaTbl->addRow();
        $mr2->addCell(Converter::cmToTwip(4.4))->addText('Tanggal', $fNorm, ['spaceAfter' => 0]);
        $mr2->addCell(Converter::cmToTwip(0.4))->addText(':', $fNorm, ['spaceAfter' => 0]);
        $mr2->addCell(Converter::cmToTwip(12.6))->addText(WordExportService::mergeFieldText($doc, 'tanggal_spd_lampiran', '-'), WordExportService::buildFontStyle($elStyles['tanggal_spd_lampiran'] ?? [], $fontName, $smallSize), ['spaceAfter' => 0]);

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
                    WordExportService::mergeFieldText($doc, (string) ($tItem['rute_key'] ?? ''), '-'),
                    WordExportService::mergeFieldText($doc, (string) ($tItem['nom_key'] ?? ''), 'Rp 0,00'),
                ];
            }
        } else {
            $transLines[] = [
                WordExportService::mergeFieldText($doc, 'trans_flat_rute', 'Biaya Transportasi'),
                WordExportService::mergeFieldText($doc, 'trans_flat_nominal', 'Rp 0,00'),
            ];
        }
        $r1 = $tbl->addRow();
        $r1->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('1', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $addSubItems($r1->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Transportasi', $transLines);
        $r1->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_transport_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $r1->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_transport_ket', ''), $fNorm, ['spaceAfter' => 0]);

        // 2. Uang Harian
        $r2 = $tbl->addRow();
        $r2->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('2', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $addSubItems($r2->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Uang Harian', [[
            WordExportService::mergeFieldText($doc, 'rincian_uh_rincian', '-'),
            WordExportService::mergeFieldText($doc, 'rincian_uh_subjml', 'Rp 0,00'),
        ]]);
        $r2->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_uh_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $r2->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_uh_ket', ''), $fNorm, ['spaceAfter' => 0]);

        // 3. Penginapan
        $r3 = $tbl->addRow();
        $r3->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('3', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $addSubItems($r3->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Penginapan', [[
            WordExportService::mergeFieldText($doc, 'rincian_penginapan_rincian', '-'),
            WordExportService::mergeFieldText($doc, 'rincian_penginapan_subjml', 'Rp 0,00'),
        ]]);
        $r3->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_penginapan_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $r3->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_penginapan_ket', ''), $fNorm, ['spaceAfter' => 0]);

        // 4. Biaya Lain-lain (ONLY when > 0)
        if ($hasBiayaLain) {
            $r4 = $tbl->addRow();
            $r4->addCell(Converter::cmToTwip(1.1), ['valign' => 'top'])->addText('4', $fNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
            $addSubItems($r4->addCell(Converter::cmToTwip(10.1), ['valign' => 'top']), 'Biaya Lain-lain', [[
                WordExportService::mergeFieldText($doc, 'rincian_lain_rincian', 'Biaya Lain-lain'),
                WordExportService::mergeFieldText($doc, 'rincian_lain_subjml', 'Rp 0,00'),
            ]]);
            $r4->addCell(Converter::cmToTwip(3.3), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_lain_jml', 'Rp 0'), $fNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
            $r4->addCell(Converter::cmToTwip(2.9), ['valign' => 'top'])->addText(WordExportService::mergeFieldText($doc, 'rincian_lain_ket', ''), $fNorm, ['spaceAfter' => 0]);
        }

        // Row JUMLAH (no row number)
        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(1.1))->addText('', $fNorm, ['spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(10.1))->addText('JUMLAH', $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(3.3))->addText(WordExportService::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $fBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.9))->addText('', $fNorm, ['spaceAfter' => 0]);

        // Row Terbilang (merged cols 3+4, zero fill, bold PHP-uppercased)
        $terbRow = $tbl->addRow();
        $terbRow->addCell(Converter::cmToTwip(1.1))->addText('', $fNorm, ['spaceAfter' => 0]);
        $terbRow->addCell(Converter::cmToTwip(10.1))->addText('Terbilang', $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $terbRow->addCell(Converter::cmToTwip(6.2), ['gridSpan' => 2])->addText(
            WordExportService::mergeFieldText($doc, 'terbilang', 'NOL RUPIAH'),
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
        $sc1->addText(WordExportService::mergeFieldText($doc, 'dibayar_sejumlah', 'Rp 0'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 25]);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_bendahara_jabatan', 'Bendahara Pengeluaran'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc1->addTextBreak(3);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_bendahara_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc1->addText(WordExportService::mergeFieldText($doc, 'ttd_bendahara_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

        $sc2 = $sr->addCell(Converter::cmToTwip(8.7));
        $sc2->addText(WordExportService::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText('Telah Menerima jumlah uang sebesar', $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText(WordExportService::mergeFieldText($doc, 'diterima_sebesar', 'Rp 0'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 25]);
        $sc2->addText('Yang Menerima', $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc2->addTextBreak(3);
        $sc2->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_nama", '-'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc2->addText(WordExportService::mergeFieldText($doc, "peserta_{$pid}_nip", 'NIP. -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);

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
            $rr->addCell(Converter::cmToTwip(9.1))->addText(WordExportService::mergeFieldText($doc, $key, $key === 'rampung_sisa' ? 'NIHIL' : 'Rp 0'), $fBold, ['spaceAfter' => 10]);
        }

        // Bottom-right PPK Signature (positioned right, text LEFT-ALIGNED Jc::START)
        $section->addTextBreak(1);
        $ps = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $pr = $ps->addRow();
        $pr->addCell(Converter::cmToTwip(9.4));
        $pc = $pr->addCell(Converter::cmToTwip(8.0));
        $pc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_atas_1', 'AN. KEPALA KANTOR PENCARIAN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $pc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_atas_2', 'DAN PERTOLONGAN KENDARI'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $pc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'PEJABAT PEMBUAT KOMITMEN'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $pc->addTextBreak(3);
        $pc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $pc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }

    /**
     * 5. Built-in PhpWord builder for doc_type='sppd_sptjm' (verbatim Spec §9.5 / IMG_4813, A4 Portrait + preview mode).
     *
     * @param array<string, mixed> $doc
     */
    public static function buildSptjmDocument(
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
            WordExportService::mergeFieldText($doc, 'title', 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'),
            WordExportService::buildFontStyle(array_merge(['bold' => true, 'underline' => true], $elStyles['title'] ?? []), $fontName, $fontSize + 1.0),
            ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
        );
        $section->addText(
            'NOMOR: ' . WordExportService::mergeFieldText($doc, 'nomor_dokumen', '-'),
            WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['nomor_dokumen'] ?? []), $fontName, $fontSize),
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
            $ir->addCell(Converter::cmToTwip(10.3))->addText(WordExportService::mergeFieldText($doc, $key, '-'), WordExportService::buildFontStyle($elStyles[$key] ?? [], $fontName, $smallSize), ['spaceAfter' => 0]);
        }

        $section->addTextBreak(1);
        $section->addText(
            WordExportService::mergeFieldText($doc, 'paragraf_pembuka', ''),
            WordExportService::buildFontStyle($elStyles['paragraf_pembuka'] ?? [], $fontName, $fontSize),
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
        $dr->addCell(Converter::cmToTwip(1.9))->addText(WordExportService::mergeFieldText($doc, 'row_mak', '-'), $tfNorm, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(3.0))->addText(WordExportService::mergeFieldText($doc, 'penerima', '-'), WordExportService::buildFontStyle($elStyles['penerima'] ?? [], $fontName, $tSize), ['spaceAfter' => 0]);
        WordExportService::addMultilineText($dr->addCell(Converter::cmToTwip(5.4)), WordExportService::mergeFieldText($doc, 'uraian', '-'), WordExportService::buildFontStyle($elStyles['uraian'] ?? [], $fontName, $tSize), ['spaceAfter' => 0, 'lineHeight' => 1.15]);
        $dr->addCell(Converter::cmToTwip(2.6))->addText(WordExportService::mergeFieldText($doc, 'jumlah', 'Rp 0'), WordExportService::buildFontStyle(array_merge(['bold' => true], $elStyles['jumlah'] ?? []), $fontName, $tSize), ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.8))->addText(WordExportService::mergeFieldText($doc, 'ppn', 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $dr->addCell(Converter::cmToTwip(1.8))->addText(WordExportService::mergeFieldText($doc, 'pph', 'Rp 0'), $tfNorm, ['alignment' => Jc::END, 'spaceAfter' => 0]);

        $tr = $tbl->addRow();
        $tr->addCell(Converter::cmToTwip(11.2), ['gridSpan' => 4])->addText('JUMLAH', $tfBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(2.6))->addText(WordExportService::mergeFieldText($doc, 'total_jumlah', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(1.8))->addText(WordExportService::mergeFieldText($doc, 'total_ppn', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);
        $tr->addCell(Converter::cmToTwip(1.8))->addText(WordExportService::mergeFieldText($doc, 'total_pph', 'Rp 0'), $tfBold, ['alignment' => Jc::END, 'spaceAfter' => 0]);

        $section->addTextBreak(1);
        $section->addText(
            WordExportService::mergeFieldText($doc, 'paragraf_penutup_1', ''),
            WordExportService::buildFontStyle($elStyles['paragraf_penutup_1'] ?? [], $fontName, $fontSize),
            ['alignment' => Jc::BOTH, 'lineHeight' => $lineHeight, 'spaceAfter' => 100]
        );
        $section->addText(
            WordExportService::mergeFieldText($doc, 'paragraf_penutup_2', 'Demikian surat pernyataan ini dibuat dengan sebenarnya.'),
            WordExportService::buildFontStyle($elStyles['paragraf_penutup_2'] ?? [], $fontName, $fontSize),
            ['spaceAfter' => 160]
        );

        $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $sr = $sig->addRow();
        $sr->addCell(Converter::cmToTwip(9.4));
        $sc = $sr->addCell(Converter::cmToTwip(8.0));
        $sc->addText(WordExportService::mergeFieldText($doc, 'kota_tanggal', 'Kendari, -'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 15]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_kpa', 'An. Kuasa Pengguna Anggaran'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen'), $fBold, ['alignment' => Jc::START, 'spaceAfter' => 0]);
        $sc->addTextBreak(3);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nama', '................................'), array_merge($fBold, ['underline' => 'single']), ['alignment' => Jc::START, 'spaceAfter' => 10]);
        $sc->addText(WordExportService::mergeFieldText($doc, 'ttd_ppk_nip', 'NIP. ........................'), $fNorm, ['alignment' => Jc::START, 'spaceAfter' => 0]);
    }
}
