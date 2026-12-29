<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type = 'arsip_ba_pemindahan'.
 * A4 Portrait, pure official Basarnas KOP Surat, PP 28/2012 & Perka ANRI wording,
 * zero table background fill, left-aligned signatures per sarsip convention.
 * NO CSS uppercase on editable [data-field-key] elements.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$statusBa = (string) ($meta['status_ba'] ?? 'draft');

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';
?>
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="Berita Acara Pemindahan Arsip">

    <?php if ($statusBa === 'disahkan'): ?>
        <div class="no-print mb-3 rounded border border-emerald-300 bg-emerald-50 px-3 py-2 text-[8.8pt] leading-snug text-emerald-900">
            <strong>Berita Acara Telah Disahkan (Terkunci):</strong> Dokumen ini hanya dapat dilihat, dicetak ke PDF, atau diunduh sebagai Word (.docx).
        </div>
    <?php endif; ?>

    <?php
    $kopData = $meta;
    require $sarsipRoot . '/views/components/kop_surat.php';
    ?>

    <div class="mb-5 pt-3 text-center leading-snug">
        <h2 data-field-key="title"
            data-orig-value="<?= SecurityHelper::e($fOrig('title', 'BERITA ACARA PEMINDAHAN ARSIP INAKTIF')) ?>"
            data-style-key="title"
            data-style-label="Judul Berita Acara"
            class="inline-block border-b border-black pb-0.5 text-[12pt] font-bold tracking-wide<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'BERITA ACARA PEMINDAHAN ARSIP INAKTIF')) ?></h2>
        <div class="mt-1 text-[10.5pt] font-bold">
            NOMOR :
            <span data-field-key="nomor_dokumen"
                  data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', '-')) ?>"
                  data-style-key="nomor_dokumen"
                  data-style-label="Nomor Berita Acara"
                  class="<?= trim($fEdited('nomor_dokumen')) ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', '-')) ?></span>
        </div>
    </div>

    <div data-field-key="paragraf_pembuka"
         data-orig-value="<?= SecurityHelper::e($fOrig('paragraf_pembuka', '')) ?>"
         data-style-key="paragraf_pembuka"
         data-style-label="Paragraf Pembuka"
         class="mb-3 text-justify text-[10pt] leading-relaxed whitespace-pre-wrap<?= $fEdited('paragraf_pembuka') ?>"><?= SecurityHelper::e($fVal('paragraf_pembuka', '')) ?></div>

    <!-- Pihak Pertama -->
    <div class="mb-3">
        <table class="no-zebra w-full border-collapse text-[10pt] leading-snug" style="background:transparent;">
            <tbody>
                <tr class="align-top">
                    <td class="w-[5%] py-0.5 font-bold">1.</td>
                    <td class="w-[24%] py-0.5">Nama</td>
                    <td class="w-[3%] py-0.5">:</td>
                    <td class="w-[68%] py-0.5 font-bold">
                        <div data-field-key="pihak1_nama"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak1_nama', '-')) ?>"
                             data-style-key="pihak1_nama"
                             data-style-label="Nama Pihak Pertama"
                             class="<?= trim($fEdited('pihak1_nama')) ?>"><?= SecurityHelper::e($fVal('pihak1_nama', '-')) ?></div>
                    </td>
                </tr>
                <tr class="align-top">
                    <td class="py-0.5"></td>
                    <td class="py-0.5">NIP</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="pihak1_nip"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak1_nip', '-')) ?>"
                             data-style-key="pihak1_nip"
                             data-style-label="NIP Pihak Pertama"
                             class="<?= trim($fEdited('pihak1_nip')) ?>"><?= SecurityHelper::e($fVal('pihak1_nip', '-')) ?></div>
                    </td>
                </tr>
                <tr class="align-top">
                    <td class="py-0.5"></td>
                    <td class="py-0.5">Pangkat / Golongan</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="pihak1_pangkat"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak1_pangkat', '-')) ?>"
                             data-style-key="pihak1_pangkat"
                             data-style-label="Pangkat Pihak Pertama"
                             class="<?= trim($fEdited('pihak1_pangkat')) ?>"><?= SecurityHelper::e($fVal('pihak1_pangkat', '-')) ?></div>
                    </td>
                </tr>
                <tr class="align-top">
                    <td class="py-0.5"></td>
                    <td class="py-0.5">Jabatan</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="pihak1_jabatan"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak1_jabatan', '-')) ?>"
                             data-style-key="pihak1_jabatan"
                             data-style-label="Jabatan Pihak Pertama"
                             class="<?= trim($fEdited('pihak1_jabatan')) ?>"><?= SecurityHelper::e($fVal('pihak1_jabatan', '-')) ?></div>
                    </td>
                </tr>
            </tbody>
        </table>
        <div data-field-key="pihak1_sebutan"
             data-orig-value="<?= SecurityHelper::e($fOrig('pihak1_sebutan', 'Selanjutnya disebut sebagai PIHAK PERTAMA (Yang Menyerahkan).')) ?>"
             data-style-key="pihak1_sebutan"
             data-style-label="Keterangan Pihak Pertama"
             class="mt-1 pl-[5%] text-[10pt] leading-snug<?= $fEdited('pihak1_sebutan') ?>"><?= SecurityHelper::e($fVal('pihak1_sebutan', 'Selanjutnya disebut sebagai PIHAK PERTAMA (Yang Menyerahkan).')) ?></div>
    </div>

    <!-- Pihak Kedua -->
    <div class="mb-4">
        <table class="no-zebra w-full border-collapse text-[10pt] leading-snug" style="background:transparent;">
            <tbody>
                <tr class="align-top">
                    <td class="w-[5%] py-0.5 font-bold">2.</td>
                    <td class="w-[24%] py-0.5">Nama</td>
                    <td class="w-[3%] py-0.5">:</td>
                    <td class="w-[68%] py-0.5 font-bold">
                        <div data-field-key="pihak2_nama"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak2_nama', '-')) ?>"
                             data-style-key="pihak2_nama"
                             data-style-label="Nama Pihak Kedua"
                             class="<?= trim($fEdited('pihak2_nama')) ?>"><?= SecurityHelper::e($fVal('pihak2_nama', '-')) ?></div>
                    </td>
                </tr>
                <tr class="align-top">
                    <td class="py-0.5"></td>
                    <td class="py-0.5">NIP</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="pihak2_nip"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak2_nip', '-')) ?>"
                             data-style-key="pihak2_nip"
                             data-style-label="NIP Pihak Kedua"
                             class="<?= trim($fEdited('pihak2_nip')) ?>"><?= SecurityHelper::e($fVal('pihak2_nip', '-')) ?></div>
                    </td>
                </tr>
                <tr class="align-top">
                    <td class="py-0.5"></td>
                    <td class="py-0.5">Pangkat / Golongan</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="pihak2_pangkat"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak2_pangkat', '-')) ?>"
                             data-style-key="pihak2_pangkat"
                             data-style-label="Pangkat Pihak Kedua"
                             class="<?= trim($fEdited('pihak2_pangkat')) ?>"><?= SecurityHelper::e($fVal('pihak2_pangkat', '-')) ?></div>
                    </td>
                </tr>
                <tr class="align-top">
                    <td class="py-0.5"></td>
                    <td class="py-0.5">Jabatan</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="pihak2_jabatan"
                             data-orig-value="<?= SecurityHelper::e($fOrig('pihak2_jabatan', '-')) ?>"
                             data-style-key="pihak2_jabatan"
                             data-style-label="Jabatan Pihak Kedua"
                             class="<?= trim($fEdited('pihak2_jabatan')) ?>"><?= SecurityHelper::e($fVal('pihak2_jabatan', '-')) ?></div>
                    </td>
                </tr>
            </tbody>
        </table>
        <div data-field-key="pihak2_sebutan"
             data-orig-value="<?= SecurityHelper::e($fOrig('pihak2_sebutan', 'Selanjutnya disebut sebagai PIHAK KEDUA (Yang Menerima).')) ?>"
             data-style-key="pihak2_sebutan"
             data-style-label="Keterangan Pihak Kedua"
             class="mt-1 pl-[5%] text-[10pt] leading-snug<?= $fEdited('pihak2_sebutan') ?>"><?= SecurityHelper::e($fVal('pihak2_sebutan', 'Selanjutnya disebut sebagai PIHAK KEDUA (Yang Menerima).')) ?></div>
    </div>

    <div data-field-key="paragraf_isi"
         data-orig-value="<?= SecurityHelper::e($fOrig('paragraf_isi', '')) ?>"
         data-style-key="paragraf_isi"
         data-style-label="Paragraf Isi Pemindahan"
         class="mb-4 text-justify text-[10pt] leading-relaxed whitespace-pre-wrap<?= $fEdited('paragraf_isi') ?>"><?= SecurityHelper::e($fVal('paragraf_isi', '')) ?></div>

    <!-- Plain White Bordered Summary Table (Zero Color Fill) -->
    <table class="doc-no-break no-zebra mb-4 w-full border-collapse border border-black text-[9.5pt] leading-snug" style="background:transparent;">
        <tbody>
            <tr>
                <td class="w-[34%] border border-black px-2.5 py-1.5 font-bold">Jumlah Berkas Dipindahkan</td>
                <td class="w-[66%] border border-black px-2.5 py-1.5">
                    <span data-field-key="ringkasan_jumlah_berkas"
                          data-orig-value="<?= SecurityHelper::e($fOrig('ringkasan_jumlah_berkas', '0')) ?>"
                          data-style-key="ringkasan_jumlah_berkas"
                          data-style-label="Jumlah Berkas"
                          class="<?= trim($fEdited('ringkasan_jumlah_berkas')) ?>"><?= SecurityHelper::e($fVal('ringkasan_jumlah_berkas', '0')) ?></span> berkas
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2.5 py-1.5 font-bold">Total Item Arsip</td>
                <td class="border border-black px-2.5 py-1.5">
                    <span data-field-key="ringkasan_total_item"
                          data-orig-value="<?= SecurityHelper::e($fOrig('ringkasan_total_item', '0')) ?>"
                          data-style-key="ringkasan_total_item"
                          data-style-label="Total Item Arsip"
                          class="<?= trim($fEdited('ringkasan_total_item')) ?>"><?= SecurityHelper::e($fVal('ringkasan_total_item', '0')) ?></span> item
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2.5 py-1.5 font-bold">Total Lembar Arsip</td>
                <td class="border border-black px-2.5 py-1.5">
                    <span data-field-key="ringkasan_total_lembar"
                          data-orig-value="<?= SecurityHelper::e($fOrig('ringkasan_total_lembar', '0')) ?>"
                          data-style-key="ringkasan_total_lembar"
                          data-style-label="Total Lembar Arsip"
                          class="<?= trim($fEdited('ringkasan_total_lembar')) ?>"><?= SecurityHelper::e($fVal('ringkasan_total_lembar', '0')) ?></span> lembar
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2.5 py-1.5 font-bold">Kurun Waktu Arsip</td>
                <td class="border border-black px-2.5 py-1.5">
                    <span data-field-key="ringkasan_kurun_waktu"
                          data-orig-value="<?= SecurityHelper::e($fOrig('ringkasan_kurun_waktu', '-')) ?>"
                          data-style-key="ringkasan_kurun_waktu"
                          data-style-label="Kurun Waktu"
                          class="<?= trim($fEdited('ringkasan_kurun_waktu')) ?>"><?= SecurityHelper::e($fVal('ringkasan_kurun_waktu', '-')) ?></span>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2.5 py-1.5 font-bold">Lokasi / Unit Tujuan</td>
                <td class="border border-black px-2.5 py-1.5">
                    <span data-field-key="ringkasan_lokasi_tujuan"
                          data-orig-value="<?= SecurityHelper::e($fOrig('ringkasan_lokasi_tujuan', '-')) ?>"
                          data-style-key="ringkasan_lokasi_tujuan"
                          data-style-label="Lokasi Tujuan"
                          class="<?= trim($fEdited('ringkasan_lokasi_tujuan')) ?>"><?= SecurityHelper::e($fVal('ringkasan_lokasi_tujuan', '-')) ?></span>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2.5 py-1.5 font-bold">Keterangan Tambahan</td>
                <td class="border border-black px-2.5 py-1.5">
                    <span data-field-key="catatan_keterangan"
                          data-orig-value="<?= SecurityHelper::e($fOrig('catatan_keterangan', '-')) ?>"
                          data-style-key="catatan_keterangan"
                          data-style-label="Keterangan Tambahan"
                          class="whitespace-pre-wrap<?= $fEdited('catatan_keterangan') ?>"><?= SecurityHelper::e($fVal('catatan_keterangan', '-')) ?></span>
                </td>
            </tr>
        </tbody>
    </table>

    <div data-field-key="paragraf_penutup"
         data-orig-value="<?= SecurityHelper::e($fOrig('paragraf_penutup', '')) ?>"
         data-style-key="paragraf_penutup"
         data-style-label="Paragraf Penutup"
         class="mb-6 text-justify text-[10pt] leading-relaxed whitespace-pre-wrap<?= $fEdited('paragraf_penutup') ?>"><?= SecurityHelper::e($fVal('paragraf_penutup', '')) ?></div>

    <!-- Signature Section (Left-aligned text per sarsip convention) -->
    <div class="doc-no-break signature-block mt-4 text-[10pt] leading-snug">
        <div class="mb-2 flex justify-end">
            <div class="w-[46%] text-left">
                <span data-field-key="kota_tanggal"
                      data-orig-value="<?= SecurityHelper::e($fOrig('kota_tanggal', 'Kendari, -')) ?>"
                      data-style-key="kota_tanggal"
                      data-style-label="Kota dan Tanggal"
                      class="<?= trim($fEdited('kota_tanggal')) ?>"><?= SecurityHelper::e($fVal('kota_tanggal', 'Kendari, -')) ?></span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-8">
            <div class="text-left">
                <div data-field-key="ttd_pihak1_label"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak1_label', 'PIHAK PERTAMA,')) ?>"
                     data-style-key="ttd_pihak1_label"
                     data-style-label="Label Pihak Pertama"
                     class="font-bold<?= $fEdited('ttd_pihak1_label') ?>"><?= SecurityHelper::e($fVal('ttd_pihak1_label', 'PIHAK PERTAMA,')) ?></div>
                <div data-field-key="ttd_pihak1_sub"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak1_sub', 'Yang Menyerahkan,')) ?>"
                     data-style-key="ttd_pihak1_sub"
                     data-style-label="Sublabel Pihak Pertama"
                     class="<?= trim($fEdited('ttd_pihak1_sub')) ?>"><?= SecurityHelper::e($fVal('ttd_pihak1_sub', 'Yang Menyerahkan,')) ?></div>
                <div data-field-key="ttd_pihak1_jabatan"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak1_jabatan', '-')) ?>"
                     data-style-key="ttd_pihak1_jabatan"
                     data-style-label="Jabatan TTD Pihak Pertama"
                     class="<?= trim($fEdited('ttd_pihak1_jabatan')) ?>"><?= SecurityHelper::e($fVal('ttd_pihak1_jabatan', '-')) ?></div>
                <div class="h-16"></div>
                <div data-field-key="ttd_pihak1_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak1_nama', '-')) ?>"
                     data-style-key="ttd_pihak1_nama"
                     data-style-label="Nama TTD Pihak Pertama"
                     class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_pihak1_nama') ?>"><?= SecurityHelper::e($fVal('ttd_pihak1_nama', '-')) ?></div>
                <div data-field-key="ttd_pihak1_pangkat"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak1_pangkat', '-')) ?>"
                     data-style-key="ttd_pihak1_pangkat"
                     data-style-label="Pangkat TTD Pihak Pertama"
                     class="text-[9.5pt] leading-tight<?= $fEdited('ttd_pihak1_pangkat') ?>"><?= SecurityHelper::e($fVal('ttd_pihak1_pangkat', '-')) ?></div>
                <div data-field-key="ttd_pihak1_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak1_nip', 'NIP. -')) ?>"
                     data-style-key="ttd_pihak1_nip"
                     data-style-label="NIP TTD Pihak Pertama"
                     class="text-[9.5pt] leading-tight<?= $fEdited('ttd_pihak1_nip') ?>"><?= SecurityHelper::e($fVal('ttd_pihak1_nip', 'NIP. -')) ?></div>
            </div>

            <div class="text-left">
                <div data-field-key="ttd_pihak2_label"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak2_label', 'PIHAK KEDUA,')) ?>"
                     data-style-key="ttd_pihak2_label"
                     data-style-label="Label Pihak Kedua"
                     class="font-bold<?= $fEdited('ttd_pihak2_label') ?>"><?= SecurityHelper::e($fVal('ttd_pihak2_label', 'PIHAK KEDUA,')) ?></div>
                <div data-field-key="ttd_pihak2_sub"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak2_sub', 'Yang Menerima,')) ?>"
                     data-style-key="ttd_pihak2_sub"
                     data-style-label="Sublabel Pihak Kedua"
                     class="<?= trim($fEdited('ttd_pihak2_sub')) ?>"><?= SecurityHelper::e($fVal('ttd_pihak2_sub', 'Yang Menerima,')) ?></div>
                <div data-field-key="ttd_pihak2_jabatan"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak2_jabatan', '-')) ?>"
                     data-style-key="ttd_pihak2_jabatan"
                     data-style-label="Jabatan TTD Pihak Kedua"
                     class="<?= trim($fEdited('ttd_pihak2_jabatan')) ?>"><?= SecurityHelper::e($fVal('ttd_pihak2_jabatan', '-')) ?></div>
                <div class="h-16"></div>
                <div data-field-key="ttd_pihak2_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak2_nama', '-')) ?>"
                     data-style-key="ttd_pihak2_nama"
                     data-style-label="Nama TTD Pihak Kedua"
                     class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_pihak2_nama') ?>"><?= SecurityHelper::e($fVal('ttd_pihak2_nama', '-')) ?></div>
                <div data-field-key="ttd_pihak2_pangkat"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak2_pangkat', '-')) ?>"
                     data-style-key="ttd_pihak2_pangkat"
                     data-style-label="Pangkat TTD Pihak Kedua"
                     class="text-[9.5pt] leading-tight<?= $fEdited('ttd_pihak2_pangkat') ?>"><?= SecurityHelper::e($fVal('ttd_pihak2_pangkat', '-')) ?></div>
                <div data-field-key="ttd_pihak2_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pihak2_nip', 'NIP. -')) ?>"
                     data-style-key="ttd_pihak2_nip"
                     data-style-label="NIP TTD Pihak Kedua"
                     class="text-[9.5pt] leading-tight<?= $fEdited('ttd_pihak2_nip') ?>"><?= SecurityHelper::e($fVal('ttd_pihak2_nip', 'NIP. -')) ?></div>
            </div>
        </div>

        <div class="mt-8 flex justify-center">
            <div class="w-[46%] text-left">
                <div data-field-key="ttd_mengetahui_label"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_mengetahui_label', 'Mengetahui,')) ?>"
                     data-style-key="ttd_mengetahui_label"
                     data-style-label="Label Mengetahui"
                     class="<?= trim($fEdited('ttd_mengetahui_label')) ?>"><?= SecurityHelper::e($fVal('ttd_mengetahui_label', 'Mengetahui,')) ?></div>
                <div data-field-key="ttd_mengetahui_jabatan"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_mengetahui_jabatan', '-')) ?>"
                     data-style-key="ttd_mengetahui_jabatan"
                     data-style-label="Jabatan Mengetahui"
                     class="<?= trim($fEdited('ttd_mengetahui_jabatan')) ?>"><?= SecurityHelper::e($fVal('ttd_mengetahui_jabatan', '-')) ?></div>
                <div class="h-16"></div>
                <div data-field-key="ttd_mengetahui_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_mengetahui_nama', '-')) ?>"
                     data-style-key="ttd_mengetahui_nama"
                     data-style-label="Nama Mengetahui"
                     class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_mengetahui_nama') ?>"><?= SecurityHelper::e($fVal('ttd_mengetahui_nama', '-')) ?></div>
                <?php $mkPangkatDisplay = trim($fVal('ttd_mengetahui_pangkat', '-')); ?>
                <?php if ($mkPangkatDisplay !== '' && $mkPangkatDisplay !== '-'): ?>
                    <div data-field-key="ttd_mengetahui_pangkat"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_mengetahui_pangkat', '-')) ?>"
                         data-style-key="ttd_mengetahui_pangkat"
                         data-style-label="Pangkat Mengetahui"
                         class="text-[9.5pt] leading-tight<?= $fEdited('ttd_mengetahui_pangkat') ?>"><?= SecurityHelper::e($mkPangkatDisplay) ?></div>
                <?php endif; ?>
                <div data-field-key="ttd_mengetahui_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_mengetahui_nip', 'NIP. -')) ?>"
                     data-style-key="ttd_mengetahui_nip"
                     data-style-label="NIP Mengetahui"
                     class="text-[9.5pt] leading-tight<?= $fEdited('ttd_mengetahui_nip') ?>"><?= SecurityHelper::e($fVal('ttd_mengetahui_nip', 'NIP. -')) ?></div>
            </div>
        </div>
    </div>
</article>
