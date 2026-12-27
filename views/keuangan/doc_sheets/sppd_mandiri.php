<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_mandiri' (1 .page-sheet: Lembar SPD 10 baris).
 * Dipisahkan dari Lembar Visum (doc_type='sppd_visum').
 * Poin 3, 6, 7, 9 menggunakan <tr> terpisah + rowspan agar setiap poin kiri/kanan sejajar sempurna.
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
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="Lembar SPD (Mandiri)">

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

        <table class="w-[295px] shrink-0 border-collapse text-[8.8pt] leading-tight">
            <tbody>
                <tr>
                    <td class="w-[56px] whitespace-nowrap py-0.5 align-top">Nomor</td>
                    <td class="w-[10px] py-0.5 align-top">:</td>
                    <td class="py-0.5 font-semibold align-top">
                        <div data-field-key="nomor_dokumen" data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', '-')) ?>" data-style-key="nomor_dokumen" data-style-label="Nomor Sprin / SPD" class="break-words<?= $fEdited('nomor_dokumen') ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', '-')) ?></div>
                    </td>
                </tr>
                <tr>
                    <td class="whitespace-nowrap py-0.5 align-top">Tanggal</td>
                    <td class="py-0.5 align-top">:</td>
                    <td class="py-0.5 align-top">
                        <div data-field-key="tanggal_dokumen" data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_dokumen', '-')) ?>" data-style-key="tanggal_dokumen" data-style-label="Tanggal Sprin / SPD" class="break-words<?= $fEdited('tanggal_dokumen') ?>"><?= SecurityHelper::e($fVal('tanggal_dokumen', '-')) ?></div>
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
            <!-- 1 -->
            <tr class="align-top">
                <td class="w-[5%] border border-black px-2 py-1.5 text-center font-semibold">1.</td>
                <td class="w-[41%] border border-black px-2 py-1.5">Pejabat Pembuat Komitmen</td>
                <td class="w-[54%] border border-black px-2 py-1.5">
                    <div data-field-key="ppk_label" data-orig-value="<?= SecurityHelper::e($fOrig('ppk_label', 'Pejabat Pembuat Komitmen')) ?>" data-style-key="ppk_label" data-style-label="PPK" class="<?= trim($fEdited('ppk_label')) ?>"><?= SecurityHelper::e($fVal('ppk_label', 'Pejabat Pembuat Komitmen')) ?></div>
                </td>
            </tr>
            <!-- 2 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1.5 text-center font-semibold">2.</td>
                <td class="border border-black px-2 py-1.5">Nama / NIP pegawai yang melaksanakan perjalanan dinas</td>
                <td class="border border-black px-2 py-1.5 font-semibold">
                    <div data-field-key="<?= SecurityHelper::e($kNama) ?>"
                         data-orig-value="<?= SecurityHelper::e($fOrig($kNama, '-')) ?>"
                         data-style-key="<?= SecurityHelper::e($kNama) ?>"
                         data-style-label="Nama Pegawai"
                         class="<?= trim($fEdited($kNama)) ?>"><?= SecurityHelper::e($fVal($kNama, '-')) ?></div>
                    <div class="text-[9pt] font-normal">
                        NIP. <span data-field-key="<?= SecurityHelper::e($kNip) ?>"
                                   data-orig-value="<?= SecurityHelper::e($fOrig($kNip, '-')) ?>"
                                   data-style-key="<?= SecurityHelper::e($kNip) ?>"
                                   data-style-label="NIP Pegawai"
                                   class="<?= trim($fEdited($kNip)) ?>"><?= SecurityHelper::e($fVal($kNip, '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 3 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="3" class="border border-black px-2 py-1.5 text-center align-top font-semibold">3.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">a.</span><span>Pangkat dan golongan</span></div>
                </td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">a.</span>
                        <span data-field-key="pangkat_golongan" data-orig-value="<?= SecurityHelper::e($fOrig('pangkat_golongan', '-')) ?>" data-style-key="pangkat_golongan" data-style-label="Pangkat/Golongan" class="min-w-0 flex-1<?= $fEdited('pangkat_golongan') ?>"><?= SecurityHelper::e($fVal('pangkat_golongan', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">b.</span><span>Jabatan / Instansi</span></div>
                </td>
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">b.</span>
                        <span data-field-key="jabatan_instansi" data-orig-value="<?= SecurityHelper::e($fOrig('jabatan_instansi', '-')) ?>" data-style-key="jabatan_instansi" data-style-label="Jabatan/Instansi" class="min-w-0 flex-1<?= $fEdited('jabatan_instansi') ?>"><?= SecurityHelper::e($fVal('jabatan_instansi', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">c.</span><span>Tingkat Biaya perjalanan dinas</span></div>
                </td>
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">c.</span>
                        <span data-field-key="tingkat_biaya" data-orig-value="<?= SecurityHelper::e($fOrig('tingkat_biaya', 'C')) ?>" data-style-key="tingkat_biaya" data-style-label="Tingkat Biaya" class="min-w-0 flex-1<?= $fEdited('tingkat_biaya') ?>"><?= SecurityHelper::e($fVal('tingkat_biaya', 'C')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 4 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">4.</td>
                <td class="border border-black px-2 py-1.5 align-top">Maksud perjalanan dinas</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div data-field-key="maksud_perjalanan" data-orig-value="<?= SecurityHelper::e($fOrig('maksud_perjalanan', '-')) ?>" data-style-key="maksud_perjalanan" data-style-label="Maksud Perjalanan" class="whitespace-pre-wrap<?= $fEdited('maksud_perjalanan') ?>"><?= SecurityHelper::e($fVal('maksud_perjalanan', '-')) ?></div>
                </td>
            </tr>
            <!-- 5 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1.5 text-center font-semibold">5.</td>
                <td class="border border-black px-2 py-1.5">Alat angkutan yang dipergunakan</td>
                <td class="border border-black px-2 py-1.5">
                    <div data-field-key="alat_angkutan" data-orig-value="<?= SecurityHelper::e($fOrig('alat_angkutan', '-')) ?>" data-style-key="alat_angkutan" data-style-label="Alat Angkutan" class="<?= trim($fEdited('alat_angkutan')) ?>"><?= SecurityHelper::e($fVal('alat_angkutan', '-')) ?></div>
                </td>
            </tr>
            <!-- 6 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="2" class="border border-black px-2 py-1.5 text-center align-top font-semibold">6.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">a.</span><span>Tempat berangkat</span></div>
                </td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">a.</span>
                        <span data-field-key="tempat_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig('tempat_berangkat', '-')) ?>" data-style-key="tempat_berangkat" data-style-label="Tempat Berangkat" class="min-w-0 flex-1<?= $fEdited('tempat_berangkat') ?>"><?= SecurityHelper::e($fVal('tempat_berangkat', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">b.</span><span>Tempat Tujuan</span></div>
                </td>
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">b.</span>
                        <span data-field-key="tempat_tujuan" data-orig-value="<?= SecurityHelper::e($fOrig('tempat_tujuan', '-')) ?>" data-style-key="tempat_tujuan" data-style-label="Tempat Tujuan" class="min-w-0 flex-1<?= $fEdited('tempat_tujuan') ?>"><?= SecurityHelper::e($fVal('tempat_tujuan', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 7 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="3" class="border border-black px-2 py-1.5 text-center align-top font-semibold">7.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">a.</span><span>Lamanya Perjalanan Dinas</span></div>
                </td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">a.</span>
                        <span data-field-key="lama_hari" data-orig-value="<?= SecurityHelper::e($fOrig('lama_hari', '-')) ?>" data-style-key="lama_hari" data-style-label="Lamanya Perjalanan" class="min-w-0 flex-1<?= $fEdited('lama_hari') ?>"><?= SecurityHelper::e($fVal('lama_hari', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">b.</span><span>Tanggal berangkat</span></div>
                </td>
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">b.</span>
                        <span data-field-key="tgl_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig('tgl_berangkat', '-')) ?>" data-style-key="tgl_berangkat" data-style-label="Tanggal Berangkat" class="min-w-0 flex-1<?= $fEdited('tgl_berangkat') ?>"><?= SecurityHelper::e($fVal('tgl_berangkat', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-4 shrink-0">c.</span><span>Tanggal harus kembali/tiba di tempat baru *)</span></div>
                </td>
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">c.</span>
                        <span data-field-key="tgl_kembali" data-orig-value="<?= SecurityHelper::e($fOrig('tgl_kembali', '-')) ?>" data-style-key="tgl_kembali" data-style-label="Tanggal Kembali" class="min-w-0 flex-1<?= $fEdited('tgl_kembali') ?>"><?= SecurityHelper::e($fVal('tgl_kembali', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 8 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1.5 text-center font-semibold">8.</td>
                <td class="border border-black px-2 py-1.5">Pengikut : Nama / Tanggal Lahir / Keterangan</td>
                <td class="border border-black px-2 py-1.5 text-center">
                    <div data-field-key="pengikut_kosong" data-orig-value="-" data-style-key="pengikut_kosong" data-style-label="Pengikut" class="<?= trim($fEdited('pengikut_kosong')) ?>"><?= SecurityHelper::e($fVal('pengikut_kosong', '-')) ?></div>
                </td>
            </tr>
            <!-- 9 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="3" class="border border-black px-2 py-1.5 text-center align-top font-semibold">9.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">Pembebanan Anggaran:</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1.5">&nbsp;</td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5 pl-3"><span class="w-4 shrink-0">a.</span><span>Instansi</span></div>
                </td>
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">a.</span>
                        <span data-field-key="anggaran_instansi" data-orig-value="<?= SecurityHelper::e($fOrig('anggaran_instansi', '-')) ?>" data-style-key="anggaran_instansi" data-style-label="Instansi Anggaran" class="min-w-0 flex-1<?= $fEdited('anggaran_instansi') ?>"><?= SecurityHelper::e($fVal('anggaran_instansi', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5 pl-3"><span class="w-4 shrink-0">b.</span><span>Akun</span></div>
                </td>
                <td class="border-x border-b border-t-0 border-black px-2 pb-1.5 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-4 shrink-0">b.</span>
                        <span data-field-key="anggaran_akun" data-orig-value="<?= SecurityHelper::e($fOrig('anggaran_akun', '-')) ?>" data-style-key="anggaran_akun" data-style-label="Akun/MAK" class="min-w-0 flex-1 font-mono<?= $fEdited('anggaran_akun') ?>"><?= SecurityHelper::e($fVal('anggaran_akun', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 10 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1.5 text-center align-top font-semibold">10.</td>
                <td class="border border-black px-2 py-1.5 align-top">Keterangan lain-lain</td>
                <td class="border border-black px-2 py-1.5 align-top">
                    <div data-field-key="keterangan_lain" data-orig-value="<?= SecurityHelper::e($fOrig('keterangan_lain', '-')) ?>" data-style-key="keterangan_lain" data-style-label="Keterangan Lain-Lain" class="whitespace-pre-wrap<?= $fEdited('keterangan_lain') ?>"><?= SecurityHelper::e($fVal('keterangan_lain', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="doc-no-break signature-block mt-8 flex justify-end">
        <div class="w-[295px] text-[9.5pt] leading-snug">
            <table class="mb-2 w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[95px] whitespace-nowrap align-top">Dikeluarkan di</td>
                        <td class="w-[10px] align-top">:</td>
                        <td class="align-top"><div data-field-key="dikeluarkan_di" data-orig-value="<?= SecurityHelper::e($fOrig('dikeluarkan_di', 'Kendari')) ?>" data-style-key="dikeluarkan_di" data-style-label="Dikeluarkan di" class="<?= trim($fEdited('dikeluarkan_di')) ?>"><?= SecurityHelper::e($fVal('dikeluarkan_di', 'Kendari')) ?></div></td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap align-top">Tanggal</td>
                        <td class="align-top">:</td>
                        <td class="align-top"><div data-field-key="tanggal_dikeluarkan" data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_dikeluarkan', '-')) ?>" data-style-key="tanggal_dikeluarkan" data-style-label="Tanggal SPD" class="<?= trim($fEdited('tanggal_dikeluarkan')) ?>"><?= SecurityHelper::e($fVal('tanggal_dikeluarkan', '-')) ?></div></td>
                    </tr>
                </tbody>
            </table>
            <div class="border-t border-black pt-2 text-left">
                <div data-field-key="ttd_ppk_jabatan" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?>" data-style-key="ttd_ppk_jabatan" data-style-label="Jabatan PPK" class="font-semibold<?= $fEdited('ttd_ppk_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                <div data-field-key="ttd_ppk_unit" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_unit', '')) ?>" data-style-key="ttd_ppk_unit" data-style-label="Unit Kerja PPK" class="text-[8.8pt]<?= $fEdited('ttd_ppk_unit') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_unit', '')) ?></div>
                <div class="h-16"></div>
                <div data-field-key="ttd_ppk_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>" data-style-key="ttd_ppk_nama" data-style-label="Nama PPK" class="mb-1 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                <div data-field-key="ttd_ppk_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>" data-style-key="ttd_ppk_nip" data-style-label="NIP PPK" class="text-[9pt] leading-tight<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
            </div>
        </div>
    </div>
</article>
