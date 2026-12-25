<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_sptjm' (ref. IMG_4813 — verbatim Spec §9.5).
 * Gross JUMLAH untouched by flat PPN/PPH.
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$isPreview = !empty($extra['is_preview']);

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';
?>
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="SPTJM">

    <?php if ($isPreview): ?>
        <div class="no-print mb-3 rounded border border-amber-400 bg-amber-50 px-3 py-2 text-[8.8pt] leading-snug text-amber-900">
            <strong>Pratinjau SPTJM (Belum Diterbitkan Resmi):</strong> Nomor resmi <code>KU.006/...</code> akan diterbitkan secara otomatis saat status perjalanan dinas ditetapkan menjadi <strong>Selesai</strong>. Nominal bruto dan parameter SPTJM di bawah selalu mengikuti data terbaru perjalanan dinas.
        </div>
    <?php endif; ?>

    <!-- Judul Bergaris Bawah & Nomor -->
    <div class="mb-6 pt-4 text-center leading-snug">
        <h2 data-field-key="title"
            data-orig-value="<?= SecurityHelper::e($fOrig('title', 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK')) ?>"
            data-style-key="title"
            data-style-label="Judul SPTJM"
            class="inline-block text-[12pt] font-bold underline tracking-wide<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK')) ?></h2>
        <div class="mt-1 text-[10.5pt] font-semibold">
            NOMOR:
            <span data-field-key="nomor_dokumen"
                  data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', '-')) ?>"
                  data-style-key="nomor_dokumen"
                  data-style-label="Nomor SPTJM"
                  class="inline-block font-mono<?= $fEdited('nomor_dokumen') ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', '-')) ?></span>
        </div>
    </div>

    <!-- 4 Poin Identitas Satker & DIPA -->
    <table class="mb-5 w-full border-collapse text-[10pt] leading-relaxed">
        <tbody>
            <tr class="align-top">
                <td class="w-[4%] py-0.5 font-semibold">1.</td>
                <td class="w-[32%] py-0.5">Nama Satuan Kerja</td>
                <td class="w-[3%] py-0.5">:</td>
                <td class="w-[61%] py-0.5">
                    <span data-field-key="nama_satker"
                          data-orig-value="<?= SecurityHelper::e($fOrig('nama_satker', '-')) ?>"
                          data-style-key="nama_satker"
                          data-style-label="Nama Satuan Kerja"
                          class="inline-block<?= $fEdited('nama_satker') ?>"><?= SecurityHelper::e($fVal('nama_satker', '-')) ?></span>
                </td>
            </tr>
            <tr class="align-top">
                <td class="py-0.5 font-semibold">2.</td>
                <td class="py-0.5">Kode Satuan Kerja</td>
                <td class="py-0.5">:</td>
                <td class="py-0.5 font-mono">
                    <span data-field-key="kode_satker"
                          data-orig-value="<?= SecurityHelper::e($fOrig('kode_satker', '-')) ?>"
                          data-style-key="kode_satker"
                          data-style-label="Kode Satuan Kerja"
                          class="inline-block<?= $fEdited('kode_satker') ?>"><?= SecurityHelper::e($fVal('kode_satker', '-')) ?></span>
                </td>
            </tr>
            <tr class="align-top">
                <td class="py-0.5 font-semibold">3.</td>
                <td class="py-0.5">Tanggal dan Nomor DIPA</td>
                <td class="py-0.5">:</td>
                <td class="py-0.5">
                    <span data-field-key="tgl_nomor_dipa"
                          data-orig-value="<?= SecurityHelper::e($fOrig('tgl_nomor_dipa', '-')) ?>"
                          data-style-key="tgl_nomor_dipa"
                          data-style-label="Tanggal dan Nomor DIPA"
                          class="inline-block<?= $fEdited('tgl_nomor_dipa') ?>"><?= SecurityHelper::e($fVal('tgl_nomor_dipa', '-')) ?></span>
                </td>
            </tr>
            <tr class="align-top">
                <td class="py-0.5 font-semibold">4.</td>
                <td class="py-0.5">Klasifikasi Anggaran</td>
                <td class="py-0.5">:</td>
                <td class="py-0.5 font-mono">
                    <span data-field-key="klasifikasi_anggaran"
                          data-orig-value="<?= SecurityHelper::e($fOrig('klasifikasi_anggaran', '-')) ?>"
                          data-style-key="klasifikasi_anggaran"
                          data-style-label="Klasifikasi Anggaran"
                          class="inline-block<?= $fEdited('klasifikasi_anggaran') ?>"><?= SecurityHelper::e($fVal('klasifikasi_anggaran', '-')) ?></span>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Paragraf Pembuka Verbatim §9.5 -->
    <p class="mb-4 text-justify text-[10pt] leading-relaxed">
        <span data-field-key="paragraf_pembuka"
              data-orig-value="<?= SecurityHelper::e($fOrig('paragraf_pembuka', '')) ?>"
              data-style-key="paragraf_pembuka"
              data-style-label="Paragraf Pembuka SPTJM"
              class="inline-block whitespace-pre-wrap<?= $fEdited('paragraf_pembuka') ?>"><?= SecurityHelper::e($fVal('paragraf_pembuka', '')) ?></span>
    </p>

    <!-- Tabel Rincian Tagihan & Pajak -->
    <table class="doc-no-break mb-5 w-full border-collapse border border-black text-[9pt] leading-snug">
        <thead>
            <tr class="bg-slate-100 text-center font-bold">
                <th rowspan="2" class="w-[5%] border border-black px-1.5 py-2">No</th>
                <th rowspan="2" class="w-[11%] border border-black px-1.5 py-2">MAK</th>
                <th rowspan="2" class="w-[19%] border border-black px-1.5 py-2">PENERIMA</th>
                <th rowspan="2" class="w-[29%] border border-black px-1.5 py-2">URAIAN</th>
                <th rowspan="2" class="w-[16%] border border-black px-1.5 py-2">JUMLAH</th>
                <th colspan="2" class="w-[20%] border border-black px-1.5 py-1">Pajak yang di pungut bendahara pengeluaran</th>
            </tr>
            <tr class="bg-slate-100 text-center font-bold">
                <th class="w-[10%] border border-black px-1.5 py-1">PPN</th>
                <th class="w-[10%] border border-black px-1.5 py-1">PPH</th>
            </tr>
        </thead>
        <tbody>
            <tr class="align-top">
                <td class="border border-black px-1.5 py-2 text-center font-mono">1</td>
                <td class="border border-black px-1.5 py-2 text-center font-mono">
                    <div data-field-key="row_mak"
                         data-orig-value="<?= SecurityHelper::e($fOrig('row_mak', '-')) ?>"
                         data-style-key="row_mak"
                         data-style-label="MAK"
                         class="<?= trim($fEdited('row_mak')) ?>"><?= SecurityHelper::e($fVal('row_mak', '-')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2">
                    <div data-field-key="penerima"
                         data-orig-value="<?= SecurityHelper::e($fOrig('penerima', '-')) ?>"
                         data-style-key="penerima"
                         data-style-label="Penerima"
                         class="<?= trim($fEdited('penerima')) ?>"><?= SecurityHelper::e($fVal('penerima', '-')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2">
                    <div data-field-key="uraian"
                         data-orig-value="<?= SecurityHelper::e($fOrig('uraian', '-')) ?>"
                         data-style-key="uraian"
                         data-style-label="Uraian Pembayaran"
                         class="whitespace-pre-wrap<?= $fEdited('uraian') ?>"><?= SecurityHelper::e($fVal('uraian', '-')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2 text-right font-mono font-semibold">
                    <div data-field-key="jumlah"
                         data-orig-value="<?= SecurityHelper::e($fOrig('jumlah', 'Rp 0')) ?>"
                         data-style-key="jumlah"
                         data-style-label="Jumlah Bruto"
                         class="<?= trim($fEdited('jumlah')) ?>"><?= SecurityHelper::e($fVal('jumlah', 'Rp 0')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2 text-right font-mono">
                    <div data-field-key="ppn"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ppn', 'Rp 0')) ?>"
                         data-style-key="ppn"
                         data-style-label="PPN"
                         class="<?= trim($fEdited('ppn')) ?>"><?= SecurityHelper::e($fVal('ppn', 'Rp 0')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2 text-right font-mono">
                    <div data-field-key="pph"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pph', 'Rp 0')) ?>"
                         data-style-key="pph"
                         data-style-label="PPH"
                         class="<?= trim($fEdited('pph')) ?>"><?= SecurityHelper::e($fVal('pph', 'Rp 0')) ?></div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 font-bold">
                <td colspan="4" class="border border-black px-2 py-2 text-center">JUMLAH</td>
                <td class="border border-black px-1.5 py-2 text-right font-mono">
                    <div data-field-key="total_jumlah"
                         data-orig-value="<?= SecurityHelper::e($fOrig('total_jumlah', 'Rp 0')) ?>"
                         data-style-key="total_jumlah"
                         data-style-label="Total Jumlah Bruto"
                         class="<?= trim($fEdited('total_jumlah')) ?>"><?= SecurityHelper::e($fVal('total_jumlah', 'Rp 0')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2 text-right font-mono">
                    <div data-field-key="total_ppn"
                         data-orig-value="<?= SecurityHelper::e($fOrig('total_ppn', 'Rp 0')) ?>"
                         data-style-key="total_ppn"
                         data-style-label="Total PPN"
                         class="<?= trim($fEdited('total_ppn')) ?>"><?= SecurityHelper::e($fVal('total_ppn', 'Rp 0')) ?></div>
                </td>
                <td class="border border-black px-1.5 py-2 text-right font-mono">
                    <div data-field-key="total_pph"
                         data-orig-value="<?= SecurityHelper::e($fOrig('total_pph', 'Rp 0')) ?>"
                         data-style-key="total_pph"
                         data-style-label="Total PPH"
                         class="<?= trim($fEdited('total_pph')) ?>"><?= SecurityHelper::e($fVal('total_pph', 'Rp 0')) ?></div>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- 2 Paragraf Penutup Verbatim §9.5 -->
    <p class="mb-3 text-justify text-[10pt] leading-relaxed">
        <span data-field-key="paragraf_penutup_1"
              data-orig-value="<?= SecurityHelper::e($fOrig('paragraf_penutup_1', '')) ?>"
              data-style-key="paragraf_penutup_1"
              data-style-label="Paragraf Penutup 1"
              class="inline-block whitespace-pre-wrap<?= $fEdited('paragraf_penutup_1') ?>"><?= SecurityHelper::e($fVal('paragraf_penutup_1', '')) ?></span>
    </p>
    <p class="mb-8 text-[10pt] leading-relaxed">
        <span data-field-key="paragraf_penutup_2"
              data-orig-value="<?= SecurityHelper::e($fOrig('paragraf_penutup_2', 'Demikian surat pernyataan ini dibuat dengan sebenarnya.')) ?>"
              data-style-key="paragraf_penutup_2"
              data-style-label="Paragraf Penutup 2"
              class="inline-block<?= $fEdited('paragraf_penutup_2') ?>"><?= SecurityHelper::e($fVal('paragraf_penutup_2', 'Demikian surat pernyataan ini dibuat dengan sebenarnya.')) ?></span>
    </p>

    <!-- Tanda Tangan Kanan PPK (posisi kanan, teks rata kiri) -->
    <div class="doc-no-break signature-block mt-6 flex justify-end">
        <div class="w-[300px] text-left text-[10pt] leading-snug">
            <div data-field-key="kota_tanggal"
                 data-orig-value="<?= SecurityHelper::e($fOrig('kota_tanggal', 'Kendari, -')) ?>"
                 data-style-key="kota_tanggal"
                 data-style-label="Kota dan Tanggal"
                 class="mb-1<?= $fEdited('kota_tanggal') ?>"><?= SecurityHelper::e($fVal('kota_tanggal', 'Kendari, -')) ?></div>
            <div data-field-key="ttd_kpa"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kpa', 'An. Kuasa Pengguna Anggaran')) ?>"
                 data-style-key="ttd_kpa"
                 data-style-label="An. KPA"
                 class="<?= trim($fEdited('ttd_kpa')) ?>"><?= SecurityHelper::e($fVal('ttd_kpa', 'An. Kuasa Pengguna Anggaran')) ?></div>
            <div data-field-key="ttd_ppk_jabatan"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?>"
                 data-style-key="ttd_ppk_jabatan"
                 data-style-label="Jabatan PPK"
                 class="font-semibold<?= $fEdited('ttd_ppk_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
            <div class="h-16"></div>
            <div data-field-key="ttd_ppk_nama"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>"
                 data-style-key="ttd_ppk_nama"
                 data-style-label="Nama PPK"
                 class="font-bold underline<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
            <div data-field-key="ttd_ppk_nip"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>"
                 data-style-key="ttd_ppk_nip"
                 data-style-label="NIP PPK"
                 class="font-mono text-[9.5pt]<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
        </div>
    </div>
</article>
