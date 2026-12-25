<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_mandiri' (2 .page-sheet elements):
 *   - Sheet 1: SPD 10 baris untuk 1 pegawai (baris 8 = '-')
 *   - Sheet 2: Lembar Visum 2-kolom baku PMK 113/2012 (Blok I–VII)
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$peserta = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
$pid = (int) ($peserta['id_peserta'] ?? 0);
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo');

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';

$kNama = "peserta_{$pid}_nama";
$kNip = "peserta_{$pid}_nip";
?>
<!-- HALAMAN 1: SPD 10 BARIS -->
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="SPPD Mandiri — Halaman 1">

    <div class="mb-4 flex items-start justify-between gap-4">
        <div class="flex items-center gap-3">
            <img src="<?= SecurityHelper::e($logoUrl) ?>"
                 alt="Logo Basarnas"
                 class="h-14 w-14 shrink-0 object-contain"
                 onerror="this.style.display='none';">
            <div class="leading-tight">
                <div data-field-key="header_instansi"
                     data-orig-value="<?= SecurityHelper::e($fOrig('header_instansi', 'Badan Nasional Pencarian dan Pertolongan')) ?>"
                     data-style-key="header_instansi"
                     data-style-label="Nama Instansi"
                     class="text-[10.5pt] font-bold<?= $fEdited('header_instansi') ?>"><?= SecurityHelper::e($fVal('header_instansi', 'Badan Nasional Pencarian dan Pertolongan')) ?></div>
                <div data-field-key="header_unit"
                     data-orig-value="<?= SecurityHelper::e($fOrig('header_unit', 'Kantor Pencarian dan Pertolongan Kendari')) ?>"
                     data-style-key="header_unit"
                     data-style-label="Nama Unit Kerja"
                     class="text-[9.5pt] font-semibold<?= $fEdited('header_unit') ?>"><?= SecurityHelper::e($fVal('header_unit', 'Kantor Pencarian dan Pertolongan Kendari')) ?></div>
            </div>
        </div>

        <table class="w-[235px] shrink-0 border-collapse text-[9pt] leading-tight">
            <tbody>
                <tr>
                    <td class="w-[36%] py-0.5">Lembar Ke</td>
                    <td class="w-[6%] py-0.5">:</td>
                    <td class="py-0.5">
                        <span data-field-key="lembar_ke" data-orig-value="<?= SecurityHelper::e($fOrig('lembar_ke', '')) ?>" data-style-key="lembar_ke" data-style-label="Lembar Ke" class="inline-block min-w-[40px]<?= $fEdited('lembar_ke') ?>"><?= SecurityHelper::e($fVal('lembar_ke', '')) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Kode No</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <span data-field-key="kode_no" data-orig-value="<?= SecurityHelper::e($fOrig('kode_no', '')) ?>" data-style-key="kode_no" data-style-label="Kode No" class="inline-block min-w-[40px]<?= $fEdited('kode_no') ?>"><?= SecurityHelper::e($fVal('kode_no', '')) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Nomor</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-mono font-semibold">
                        <span data-field-key="nomor_dokumen" data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', '-')) ?>" data-style-key="nomor_dokumen" data-style-label="Nomor SPD" class="inline-block<?= $fEdited('nomor_dokumen') ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', '-')) ?></span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mb-3 text-center">
        <h2 data-field-key="title"
            data-orig-value="<?= SecurityHelper::e($fOrig('title', 'SURAT PERJALANAN DINAS (SPD)')) ?>"
            data-style-key="title"
            data-style-label="Judul SPD"
            class="inline-block text-[11.5pt] font-bold tracking-wide underline<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'SURAT PERJALANAN DINAS (SPD)')) ?></h2>
    </div>

    <table class="w-full border-collapse border border-black text-[9.5pt] leading-snug">
        <tbody>
            <tr>
                <td class="w-[5%] border border-black px-2 py-1.5 text-center font-semibold">1.</td>
                <td class="w-[41%] border border-black px-2 py-1.5">Pejabat Pembuat Komitmen</td>
                <td class="w-[54%] border border-black px-2 py-1.5">
                    <div data-field-key="ppk_label" data-orig-value="<?= SecurityHelper::e($fOrig('ppk_label', 'Pejabat Pembuat Komitmen')) ?>" data-style-key="ppk_label" data-style-label="PPK" class="<?= trim($fEdited('ppk_label')) ?>"><?= SecurityHelper::e($fVal('ppk_label', 'Pejabat Pembuat Komitmen')) ?></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center font-semibold">2.</td>
                <td class="border border-black px-2 py-1.5">Nama / NIP pegawai yang melaksanakan perjalanan dinas</td>
                <td class="border border-black px-2 py-1.5 font-semibold">
                    <span data-field-key="<?= SecurityHelper::e($kNama) ?>"
                          data-orig-value="<?= SecurityHelper::e($fOrig($kNama, '-')) ?>"
                          data-style-key="<?= SecurityHelper::e($kNama) ?>"
                          data-style-label="Nama Pegawai"
                          class="inline-block<?= $fEdited($kNama) ?>"><?= SecurityHelper::e($fVal($kNama, '-')) ?></span>
                    <div class="font-mono text-[9pt] font-normal">
                        NIP. <span data-field-key="<?= SecurityHelper::e($kNip) ?>"
                                   data-orig-value="<?= SecurityHelper::e($fOrig($kNip, '-')) ?>"
                                   data-style-key="<?= SecurityHelper::e($kNip) ?>"
                                   data-style-label="NIP Pegawai"
                                   class="inline-block<?= $fEdited($kNip) ?>"><?= SecurityHelper::e($fVal($kNip, '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">3.</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>a. Pangkat dan golongan</div>
                    <div>b. Jabatan / Instansi</div>
                    <div>c. Tingkat Biaya perjalanan dinas</div>
                </td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>a. <span data-field-key="pangkat_golongan" data-orig-value="<?= SecurityHelper::e($fOrig('pangkat_golongan', '-')) ?>" data-style-key="pangkat_golongan" data-style-label="Pangkat/Golongan" class="inline-block<?= $fEdited('pangkat_golongan') ?>"><?= SecurityHelper::e($fVal('pangkat_golongan', '-')) ?></span></div>
                    <div>b. <span data-field-key="jabatan_instansi" data-orig-value="<?= SecurityHelper::e($fOrig('jabatan_instansi', '-')) ?>" data-style-key="jabatan_instansi" data-style-label="Jabatan/Instansi" class="inline-block<?= $fEdited('jabatan_instansi') ?>"><?= SecurityHelper::e($fVal('jabatan_instansi', '-')) ?></span></div>
                    <div>c. <span data-field-key="tingkat_biaya" data-orig-value="<?= SecurityHelper::e($fOrig('tingkat_biaya', 'C')) ?>" data-style-key="tingkat_biaya" data-style-label="Tingkat Biaya" class="inline-block<?= $fEdited('tingkat_biaya') ?>"><?= SecurityHelper::e($fVal('tingkat_biaya', 'C')) ?></span></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">4.</td>
                <td class="border border-black px-2 py-1.5 align-top">Maksud perjalanan dinas</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div data-field-key="maksud_perjalanan" data-orig-value="<?= SecurityHelper::e($fOrig('maksud_perjalanan', '-')) ?>" data-style-key="maksud_perjalanan" data-style-label="Maksud Perjalanan" class="whitespace-pre-wrap<?= $fEdited('maksud_perjalanan') ?>"><?= SecurityHelper::e($fVal('maksud_perjalanan', '-')) ?></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center font-semibold">5.</td>
                <td class="border border-black px-2 py-1.5">Alat angkutan yang dipergunakan</td>
                <td class="border border-black px-2 py-1.5">
                    <div data-field-key="alat_angkutan" data-orig-value="<?= SecurityHelper::e($fOrig('alat_angkutan', '-')) ?>" data-style-key="alat_angkutan" data-style-label="Alat Angkutan" class="<?= trim($fEdited('alat_angkutan')) ?>"><?= SecurityHelper::e($fVal('alat_angkutan', '-')) ?></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">6.</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>a. Tempat berangkat</div>
                    <div>b. Tempat Tujuan</div>
                </td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>a. <span data-field-key="tempat_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig('tempat_berangkat', '-')) ?>" data-style-key="tempat_berangkat" data-style-label="Tempat Berangkat" class="inline-block<?= $fEdited('tempat_berangkat') ?>"><?= SecurityHelper::e($fVal('tempat_berangkat', '-')) ?></span></div>
                    <div>b. <span data-field-key="tempat_tujuan" data-orig-value="<?= SecurityHelper::e($fOrig('tempat_tujuan', '-')) ?>" data-style-key="tempat_tujuan" data-style-label="Tempat Tujuan" class="inline-block<?= $fEdited('tempat_tujuan') ?>"><?= SecurityHelper::e($fVal('tempat_tujuan', '-')) ?></span></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">7.</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>a. Lamanya Perjalanan Dinas</div>
                    <div>b. Tanggal berangkat</div>
                    <div>c. Tanggal harus kembali/tiba di tempat baru *)</div>
                </td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>a. <span data-field-key="lama_hari" data-orig-value="<?= SecurityHelper::e($fOrig('lama_hari', '-')) ?>" data-style-key="lama_hari" data-style-label="Lamanya Perjalanan" class="inline-block<?= $fEdited('lama_hari') ?>"><?= SecurityHelper::e($fVal('lama_hari', '-')) ?></span></div>
                    <div>b. <span data-field-key="tgl_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig('tgl_berangkat', '-')) ?>" data-style-key="tgl_berangkat" data-style-label="Tanggal Berangkat" class="inline-block<?= $fEdited('tgl_berangkat') ?>"><?= SecurityHelper::e($fVal('tgl_berangkat', '-')) ?></span></div>
                    <div>c. <span data-field-key="tgl_kembali" data-orig-value="<?= SecurityHelper::e($fOrig('tgl_kembali', '-')) ?>" data-style-key="tgl_kembali" data-style-label="Tanggal Kembali" class="inline-block<?= $fEdited('tgl_kembali') ?>"><?= SecurityHelper::e($fVal('tgl_kembali', '-')) ?></span></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center font-semibold">8.</td>
                <td class="border border-black px-2 py-1.5">Pengikut : Nama / Tanggal Lahir / Keterangan</td>
                <td class="border border-black px-2 py-1.5 text-center">
                    <div data-field-key="pengikut_kosong" data-orig-value="-" data-style-key="pengikut_kosong" data-style-label="Pengikut" class="<?= trim($fEdited('pengikut_kosong')) ?>"><?= SecurityHelper::e($fVal('pengikut_kosong', '-')) ?></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">9.</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>Pembebanan Anggaran:</div>
                    <div class="pl-3">a. Instansi</div>
                    <div class="pl-3">b. Akun</div>
                </td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div>&nbsp;</div>
                    <div>a. <span data-field-key="anggaran_instansi" data-orig-value="<?= SecurityHelper::e($fOrig('anggaran_instansi', '-')) ?>" data-style-key="anggaran_instansi" data-style-label="Instansi Anggaran" class="inline-block<?= $fEdited('anggaran_instansi') ?>"><?= SecurityHelper::e($fVal('anggaran_instansi', '-')) ?></span></div>
                    <div>b. <span data-field-key="anggaran_akun" data-orig-value="<?= SecurityHelper::e($fOrig('anggaran_akun', '-')) ?>" data-style-key="anggaran_akun" data-style-label="Akun/MAK" class="inline-block font-mono<?= $fEdited('anggaran_akun') ?>"><?= SecurityHelper::e($fVal('anggaran_akun', '-')) ?></span></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">10.</td>
                <td class="border border-black px-2 py-1.5 align-top">Keterangan lain-lain</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div data-field-key="keterangan_lain" data-orig-value="<?= SecurityHelper::e($fOrig('keterangan_lain', '-')) ?>" data-style-key="keterangan_lain" data-style-label="Keterangan Lain-Lain" class="whitespace-pre-wrap<?= $fEdited('keterangan_lain') ?>"><?= SecurityHelper::e($fVal('keterangan_lain', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="doc-no-break signature-block mt-8 flex justify-end">
        <div class="w-[300px] text-[9.5pt] leading-snug">
            <table class="mb-2 w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[40%]">Dikeluarkan di</td>
                        <td class="w-[6%]">:</td>
                        <td><span data-field-key="dikeluarkan_di" data-orig-value="<?= SecurityHelper::e($fOrig('dikeluarkan_di', 'Kendari')) ?>" data-style-key="dikeluarkan_di" data-style-label="Dikeluarkan di" class="inline-block<?= $fEdited('dikeluarkan_di') ?>"><?= SecurityHelper::e($fVal('dikeluarkan_di', 'Kendari')) ?></span></td>
                    </tr>
                    <tr>
                        <td>Tanggal</td>
                        <td>:</td>
                        <td><span data-field-key="tanggal_dikeluarkan" data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_dikeluarkan', '-')) ?>" data-style-key="tanggal_dikeluarkan" data-style-label="Tanggal SPD" class="inline-block<?= $fEdited('tanggal_dikeluarkan') ?>"><?= SecurityHelper::e($fVal('tanggal_dikeluarkan', '-')) ?></span></td>
                    </tr>
                </tbody>
            </table>
            <div class="border-t border-black pt-2 text-center">
                <div data-field-key="ttd_ppk_jabatan" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?>" data-style-key="ttd_ppk_jabatan" data-style-label="Jabatan PPK" class="font-semibold<?= $fEdited('ttd_ppk_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                <div data-field-key="ttd_ppk_unit" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_unit', '')) ?>" data-style-key="ttd_ppk_unit" data-style-label="Unit Kerja PPK" class="text-[8.8pt]<?= $fEdited('ttd_ppk_unit') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_unit', '')) ?></div>
                <div class="h-16"></div>
                <div data-field-key="ttd_ppk_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>" data-style-key="ttd_ppk_nama" data-style-label="Nama PPK" class="font-bold underline<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                <div data-field-key="ttd_ppk_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>" data-style-key="ttd_ppk_nip" data-style-label="NIP PPK" class="font-mono text-[9pt]<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
            </div>
        </div>
    </div>
</article>

<!-- HALAMAN 2: LEMBAR VISUM (BLOK I–VII) -->
<article class="doc-canvas-sheet page-sheet doc-page-break"
         data-pdf-orientation="portrait"
         data-pdf-header="Lembar Visum — Halaman 2">

    <table class="w-full border-collapse border border-black text-[9pt] leading-snug">
        <tbody>
            <!-- Blok I -->
            <tr class="align-top">
                <td class="w-1/2 border border-black p-2.5">&nbsp;</td>
                <td class="w-1/2 border border-black p-2.5">
                    <table class="w-full border-collapse">
                        <tbody>
                            <tr><td class="w-[10%] font-bold">I.</td><td class="w-[36%]">Berangkat dari</td><td class="w-[5%]">:</td><td><span data-field-key="visum_1_dari" data-orig-value="<?= SecurityHelper::e($fOrig('visum_1_dari', '')) ?>" data-style-key="visum_1_dari" data-style-label="Visum I Berangkat Dari" class="inline-block<?= $fEdited('visum_1_dari') ?>"><?= SecurityHelper::e($fVal('visum_1_dari', '')) ?></span></td></tr>
                            <tr><td></td><td class="text-[8pt] text-neutral-700">(Tempat kedudukan)</td><td></td><td></td></tr>
                            <tr><td></td><td>Ke</td><td>:</td><td><span data-field-key="visum_1_ke" data-orig-value="<?= SecurityHelper::e($fOrig('visum_1_ke', '')) ?>" data-style-key="visum_1_ke" data-style-label="Visum I Ke" class="inline-block<?= $fEdited('visum_1_ke') ?>"><?= SecurityHelper::e($fVal('visum_1_ke', '')) ?></span></td></tr>
                            <tr><td></td><td>Pada Tanggal</td><td>:</td><td><span data-field-key="visum_1_tanggal" data-orig-value="<?= SecurityHelper::e($fOrig('visum_1_tanggal', '')) ?>" data-style-key="visum_1_tanggal" data-style-label="Visum I Tanggal" class="inline-block<?= $fEdited('visum_1_tanggal') ?>"><?= SecurityHelper::e($fVal('visum_1_tanggal', '')) ?></span></td></tr>
                        </tbody>
                    </table>
                    <div class="mt-2 text-center">
                        <div>Pejabat Pembuat Komitmen</div>
                        <div class="h-12"></div>
                        <div class="font-bold underline"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                        <div class="font-mono text-[8.5pt]"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                    </div>
                </td>
            </tr>

            <!-- Blok II, III, IV -->
            <?php foreach ([['II', '2'], ['III', '3'], ['IV', '4']] as [$roman, $idx]): ?>
                <tr class="align-top">
                    <td class="border border-black p-2.5">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr><td class="w-[12%] font-bold"><?= $roman ?>.</td><td class="w-[34%]">Tiba di</td><td class="w-[5%]">:</td><td><span data-field-key="visum_<?= $idx ?>_tiba_di" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_tiba_di", '')) ?>" data-style-key="visum_<?= $idx ?>_tiba_di" data-style-label="Visum <?= $roman ?> Tiba Di" class="inline-block min-w-[60px]<?= $fEdited("visum_{$idx}_tiba_di") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_tiba_di", '')) ?></span></td></tr>
                                <tr><td></td><td>Pada Tanggal</td><td>:</td><td><span data-field-key="visum_<?= $idx ?>_tiba_tgl" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_tiba_tgl", '')) ?>" data-style-key="visum_<?= $idx ?>_tiba_tgl" data-style-label="Visum <?= $roman ?> Tgl Tiba" class="inline-block min-w-[60px]<?= $fEdited("visum_{$idx}_tiba_tgl") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_tiba_tgl", '')) ?></span></td></tr>
                            </tbody>
                        </table>
                        <div class="mt-2 text-center">
                            <div>Kepala / Pejabat Tempat Tujuan</div>
                            <div class="h-12"></div>
                            <div>( .......................................... )</div>
                            <div class="font-mono text-[8pt]">NIP. ..............................</div>
                        </div>
                    </td>
                    <td class="border border-black p-2.5">
                        <table class="w-full border-collapse">
                            <tbody>
                                <tr><td class="w-[40%]">Berangkat dari</td><td class="w-[5%]">:</td><td><span data-field-key="visum_<?= $idx ?>_berangkat_dari" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_berangkat_dari", '')) ?>" data-style-key="visum_<?= $idx ?>_berangkat_dari" data-style-label="Visum <?= $roman ?> Berangkat Dari" class="inline-block min-w-[60px]<?= $fEdited("visum_{$idx}_berangkat_dari") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_berangkat_dari", '')) ?></span></td></tr>
                                <tr><td>Ke</td><td>:</td><td><span data-field-key="visum_<?= $idx ?>_ke" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_ke", '')) ?>" data-style-key="visum_<?= $idx ?>_ke" data-style-label="Visum <?= $roman ?> Ke" class="inline-block min-w-[60px]<?= $fEdited("visum_{$idx}_ke") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_ke", '')) ?></span></td></tr>
                                <tr><td>Pada Tanggal</td><td>:</td><td><span data-field-key="visum_<?= $idx ?>_berangkat_tgl" data-orig-value="<?= SecurityHelper::e($fOrig("visum_{$idx}_berangkat_tgl", '')) ?>" data-style-key="visum_<?= $idx ?>_berangkat_tgl" data-style-label="Visum <?= $roman ?> Tgl Berangkat" class="inline-block min-w-[60px]<?= $fEdited("visum_{$idx}_berangkat_tgl") ?>"><?= SecurityHelper::e($fVal("visum_{$idx}_berangkat_tgl", '')) ?></span></td></tr>
                            </tbody>
                        </table>
                        <div class="mt-2 text-center">
                            <div>Kepala / Pejabat Tempat Tujuan</div>
                            <div class="h-12"></div>
                            <div>( .......................................... )</div>
                            <div class="font-mono text-[8pt]">NIP. ..............................</div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <!-- Blok V -->
            <tr class="align-top">
                <td class="border border-black p-2.5">
                    <table class="w-full border-collapse">
                        <tbody>
                            <tr><td class="w-[10%] font-bold">V.</td><td class="w-[40%]">Tiba kembali di</td><td class="w-[5%]">:</td><td><span data-field-key="visum_5_tiba_di" data-orig-value="<?= SecurityHelper::e($fOrig('visum_5_tiba_di', '')) ?>" data-style-key="visum_5_tiba_di" data-style-label="Visum V Tiba Kembali" class="inline-block<?= $fEdited('visum_5_tiba_di') ?>"><?= SecurityHelper::e($fVal('visum_5_tiba_di', '')) ?></span></td></tr>
                            <tr><td></td><td class="text-[8pt] text-neutral-700">(Tempat kedudukan)</td><td></td><td></td></tr>
                            <tr><td></td><td>Pada Tanggal</td><td>:</td><td><span data-field-key="visum_5_tiba_tgl" data-orig-value="<?= SecurityHelper::e($fOrig('visum_5_tiba_tgl', '')) ?>" data-style-key="visum_5_tiba_tgl" data-style-label="Visum V Tanggal" class="inline-block<?= $fEdited('visum_5_tiba_tgl') ?>"><?= SecurityHelper::e($fVal('visum_5_tiba_tgl', '')) ?></span></td></tr>
                        </tbody>
                    </table>
                    <div class="mt-3 text-center">
                        <div>Pejabat Pembuat Komitmen</div>
                        <div class="h-12"></div>
                        <div class="font-bold underline"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                        <div class="font-mono text-[8.5pt]"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                    </div>
                </td>
                <td class="border border-black p-2.5">
                    <p class="text-justify text-[8.5pt] leading-snug">
                        Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
                    </p>
                    <div class="mt-3 text-center">
                        <div>Pejabat Pembuat Komitmen</div>
                        <div class="h-12"></div>
                        <div class="font-bold underline"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                        <div class="font-mono text-[8.5pt]"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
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
