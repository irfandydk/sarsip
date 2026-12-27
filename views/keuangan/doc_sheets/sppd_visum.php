<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_visum' (1 .page-sheet: Lembar Visum Blok I–VII).
 * Tersedia untuk perjalanan dinas Mandiri maupun Kolektif.
 * Seluruh tanda tangan menggunakan rata kiri (text-left).
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';
?>
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="Lembar Visum">

    <table class="w-full border-collapse border border-black text-[9pt] leading-snug">
        <tbody>
            <!-- Blok I -->
            <tr class="align-top">
                <td class="w-1/2 border border-black p-2.5">&nbsp;</td>
                <td class="w-1/2 border border-black p-2.5">
                    <table class="w-full border-collapse">
                        <tbody>
                            <tr><td class="w-[10%] font-bold align-top">I.</td><td class="w-[36%] align-top">Berangkat dari</td><td class="w-[5%] align-top">:</td><td class="align-top"><div data-field-key="visum_1_dari" data-orig-value="<?= SecurityHelper::e($fOrig('visum_1_dari', '')) ?>" data-style-key="visum_1_dari" data-style-label="Visum I Berangkat Dari" class="<?= trim($fEdited('visum_1_dari')) ?>"><?= SecurityHelper::e($fVal('visum_1_dari', '')) ?></div></td></tr>
                            <tr><td></td><td class="text-[8pt] text-neutral-700">(Tempat kedudukan)</td><td></td><td></td></tr>
                            <tr><td></td><td class="align-top">Ke</td><td class="align-top">:</td><td class="align-top"><div data-field-key="visum_1_ke" data-orig-value="<?= SecurityHelper::e($fOrig('visum_1_ke', '')) ?>" data-style-key="visum_1_ke" data-style-label="Visum I Ke" class="<?= trim($fEdited('visum_1_ke')) ?>"><?= SecurityHelper::e($fVal('visum_1_ke', '')) ?></div></td></tr>
                            <tr><td></td><td class="align-top">Pada Tanggal</td><td class="align-top">:</td><td class="align-top"><div data-field-key="visum_1_tanggal" data-orig-value="<?= SecurityHelper::e($fOrig('visum_1_tanggal', '')) ?>" data-style-key="visum_1_tanggal" data-style-label="Visum I Tanggal" class="<?= trim($fEdited('visum_1_tanggal')) ?>"><?= SecurityHelper::e($fVal('visum_1_tanggal', '')) ?></div></td></tr>
                        </tbody>
                    </table>
                    <div class="signature-block doc-no-break mt-2 text-left">
                        <div data-field-key="ttd_ppk_jabatan" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?>" data-style-key="ttd_ppk_jabatan" data-style-label="Jabatan PPK" class="<?= trim($fEdited('ttd_ppk_jabatan')) ?>"><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                        <div class="h-12"></div>
                        <div data-field-key="ttd_ppk_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>" data-style-key="ttd_ppk_nama" data-style-label="Nama PPK" class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                        <div data-field-key="ttd_ppk_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>" data-style-key="ttd_ppk_nip" data-style-label="NIP PPK" class="text-[8.5pt] leading-tight<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                    </div>
                </td>
            </tr>

            <!-- Blok II, III, IV -->
            <?php foreach ([['II', '2'], ['III', '3'], ['IV', '4']] as [$roman, $idx]): ?>
                <tr class="align-top">
                    <td class="border border-black p-2.5">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr><td class="w-[12%] font-bold align-top"><?= $roman ?>.</td><td class="w-[34%] align-top">Tiba di</td><td class="w-[5%] align-top">:</td><td class="align-top"><div data-field-key="visum_<?= $idx ?>_tiba_di" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_tiba_di", '')) ?>" data-style-key="visum_<?= $idx ?>_tiba_di" data-style-label="Visum <?= $roman ?> Tiba Di" class="min-w-[60px]<?= $fEdited("visum_{$idx}_tiba_di") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_tiba_di", '')) ?></div></td></tr>
                                <tr><td></td><td class="align-top">Pada Tanggal</td><td class="align-top">:</td><td class="align-top"><div data-field-key="visum_<?= $idx ?>_tiba_tgl" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_tiba_tgl", '')) ?>" data-style-key="visum_<?= $idx ?>_tiba_tgl" data-style-label="Visum <?= $roman ?> Tgl Tiba" class="min-w-[60px]<?= $fEdited("visum_{$idx}_tiba_tgl") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_tiba_tgl", '')) ?></div></td></tr>
                            </tbody>
                        </table>
                        <div class="signature-block doc-no-break mt-2 text-left">
                            <div>Kepala / Pejabat Tempat Tujuan</div>
                            <div class="h-12"></div>
                            <div class="mb-0.5">( .......................................... )</div>
                            <div class="text-[8pt]">NIP. ..............................</div>
                        </div>
                    </td>
                    <td class="border border-black p-2.5">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr><td class="w-[40%] align-top">Berangkat dari</td><td class="w-[5%] align-top">:</td><td class="align-top"><div data-field-key="visum_<?= $idx ?>_berangkat_dari" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_berangkat_dari", '')) ?>" data-style-key="visum_<?= $idx ?>_berangkat_dari" data-style-label="Visum <?= $roman ?> Berangkat Dari" class="min-w-[60px]<?= $fEdited("visum_{$idx}_berangkat_dari") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_berangkat_dari", '')) ?></div></td></tr>
                                <tr><td class="align-top">Ke</td><td class="align-top">:</td><td class="align-top"><div data-field-key="visum_<?= $idx ?>_ke" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_ke", '')) ?>" data-style-key="visum_<?= $idx ?>_ke" data-style-label="Visum <?= $roman ?> Ke" class="min-w-[60px]<?= $fEdited("visum_{$idx}_ke") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_ke", '')) ?></div></td></tr>
                                <tr><td class="align-top">Pada Tanggal</td><td class="align-top">:</td><td class="align-top"><div data-field-key="visum_<?= $idx ?>_berangkat_tgl" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_berangkat_tgl", '')) ?>" data-style-key="visum_<?= $idx ?>_berangkat_tgl" data-style-label="Visum <?= $roman ?> Tgl Berangkat" class="min-w-[60px]<?= $fEdited("visum_{$idx}_berangkat_tgl") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_berangkat_tgl", '')) ?></div></td></tr>
                            </tbody>
                        </table>
                        <div class="signature-block doc-no-break mt-2 text-left">
                            <div>Kepala / Pejabat Tempat Tujuan</div>
                            <div class="h-12"></div>
                            <div class="mb-0.5">( .......................................... )</div>
                            <div class="text-[8pt]">NIP. ..............................</div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <!-- Blok V -->
            <tr class="align-top">
                <td class="border border-black p-2.5">
                    <table class="w-full border-collapse">
                        <tbody>
                            <tr><td class="w-[10%] font-bold align-top">V.</td><td class="w-[40%] align-top">Tiba kembali di</td><td class="w-[5%] align-top">:</td><td class="align-top"><div data-field-key="visum_5_tiba_di" data-orig-value="<?= SecurityHelper::e($fOrig('visum_5_tiba_di', '')) ?>" data-style-key="visum_5_tiba_di" data-style-label="Visum V Tiba Kembali" class="<?= trim($fEdited('visum_5_tiba_di')) ?>"><?= SecurityHelper::e($fVal('visum_5_tiba_di', '')) ?></div></td></tr>
                            <tr><td></td><td class="text-[8pt] text-neutral-700">(Tempat kedudukan)</td><td></td><td></td></tr>
                            <tr><td></td><td class="align-top">Pada Tanggal</td><td class="align-top">:</td><td class="align-top"><div data-field-key="visum_5_tiba_tgl" data-orig-value="<?= SecurityHelper::e($fOrig('visum_5_tiba_tgl', '')) ?>" data-style-key="visum_5_tiba_tgl" data-style-label="Visum V Tanggal" class="<?= trim($fEdited('visum_5_tiba_tgl')) ?>"><?= SecurityHelper::e($fVal('visum_5_tiba_tgl', '')) ?></div></td></tr>
                        </tbody>
                    </table>
                    <div class="signature-block doc-no-break mt-3 text-left">
                        <div><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                        <div class="h-12"></div>
                        <div class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                        <div class="text-[8.5pt] leading-tight"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                    </div>
                </td>
                <td class="border border-black p-2.5">
                    <p class="text-justify text-[8.5pt] leading-snug">
                        Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
                    </p>
                    <div class="signature-block doc-no-break mt-3 text-left">
                        <div><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                        <div class="h-12"></div>
                        <div class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                        <div class="text-[8.5pt] leading-tight"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                    </div>
                </td>
            </tr>

            <!-- Blok VI -->
            <tr>
                <td colspan="2" class="border border-black p-2.5">
                    <div class="font-bold">VI. Catatan Lain-Lain</div>
                    <div data-field-key="visum_6_catatan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('visum_6_catatan', '')) ?>"
                         data-style-key="visum_6_catatan"
                         data-style-label="Catatan Lain-Lain Visum"
                         class="mt-1 min-h-[28px] whitespace-pre-wrap<?= $fEdited('visum_6_catatan') ?>"><?= SecurityHelper::e($fVal('visum_6_catatan', '')) ?></div>
                </td>
            </tr>

            <!-- Blok VII -->
            <tr>
                <td colspan="2" class="border border-black p-2.5">
                    <div class="font-bold">VII. PERHATIAN :</div>
                    <p class="mt-1 text-justify text-[8.5pt] leading-snug">
                        PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba, serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan Keuangan Negara apabila negara menderita rugi akibat kesalahan, kelalaian, dan kealpaannya.
                    </p>
                </td>
            </tr>
        </tbody>
    </table>
</article>
