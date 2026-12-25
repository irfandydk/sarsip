<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_uang_saku' (ref. IMG_4814).
 * Excludes ikut_biaya = 0 rows. Total matches sppd_perjalanan.total_biaya + terbilang.
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$pesertaBiaya = is_array($extra['peserta_biaya'] ?? null) ? $extra['peserta_biaya'] : [];

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';
?>
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="Daftar Penerimaan Uang Saku">

    <!-- TA & Mata Anggaran (kanan atas) -->
    <div class="mb-2.5 flex justify-end">
        <table class="border-collapse text-[8.2pt] leading-tight">
            <tbody>
                <tr>
                    <td class="pr-2 font-semibold">TA</td>
                    <td class="pr-2">:</td>
                    <td>
                        <span data-field-key="ta_label"
                              data-orig-value="<?= SecurityHelper::e($fOrig('ta_label', '')) ?>"
                              data-style-key="ta_label"
                              data-style-label="Tahun Anggaran"
                              class="inline-block font-mono font-semibold<?= $fEdited('ta_label') ?>"><?= SecurityHelper::e($fVal('ta_label', '')) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="pr-2 font-semibold">Mata Anggaran</td>
                    <td class="pr-2">:</td>
                    <td>
                        <span data-field-key="mata_anggaran"
                              data-orig-value="<?= SecurityHelper::e($fOrig('mata_anggaran', '-')) ?>"
                              data-style-key="mata_anggaran"
                              data-style-label="Mata Anggaran"
                              class="inline-block font-mono font-semibold<?= $fEdited('mata_anggaran') ?>"><?= SecurityHelper::e($fVal('mata_anggaran', '-')) ?></span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Judul Tengah -->
    <div class="mb-4 text-center leading-snug">
        <div class="text-[11pt] font-bold">
            <span data-field-key="title_line_1"
                  data-orig-value="<?= SecurityHelper::e($fOrig('title_line_1', 'DAFTAR PENERIMAAN PENGGANTIAN UANG SAKU')) ?>"
                  data-style-key="title_line_1"
                  data-style-label="Judul Baris 1"
                  class="inline-block<?= $fEdited('title_line_1') ?>"><?= SecurityHelper::e($fVal('title_line_1', 'DAFTAR PENERIMAAN PENGGANTIAN UANG SAKU')) ?></span>
        </div>
        <div class="text-[10.5pt] font-bold">
            <span data-field-key="title_line_2"
                  data-orig-value="<?= SecurityHelper::e($fOrig('title_line_2', 'DALAM RANGKA -')) ?>"
                  data-style-key="title_line_2"
                  data-style-label="Judul Baris 2"
                  class="inline-block<?= $fEdited('title_line_2') ?>"><?= SecurityHelper::e($fVal('title_line_2', 'DALAM RANGKA -')) ?></span>
        </div>
        <div class="mt-0.5 text-[9.5pt] font-semibold">
            TANGGAL :
            <span data-field-key="tanggal_kegiatan"
                  data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_kegiatan', '-')) ?>"
                  data-style-key="tanggal_kegiatan"
                  data-style-label="Tanggal Kegiatan"
                  class="inline-block<?= $fEdited('tanggal_kegiatan') ?>"><?= SecurityHelper::e($fVal('tanggal_kegiatan', '-')) ?></span>
        </div>
        <div class="text-[9.5pt]">
            Sesuai SPRINT Nomor :
            <span data-field-key="sprint_nomor"
                  data-orig-value="<?= SecurityHelper::e($fOrig('sprint_nomor', '-')) ?>"
                  data-style-key="sprint_nomor"
                  data-style-label="Nomor SPRINT"
                  class="inline-block font-mono font-semibold<?= $fEdited('sprint_nomor') ?>"><?= SecurityHelper::e($fVal('sprint_nomor', '-')) ?></span>
        </div>
    </div>

    <!-- Tabel Penerima Uang Saku (hanya ikut_biaya = 1) -->
    <table class="w-full table-fixed border-collapse border border-black text-[7.8pt] leading-tight">
        <thead>
            <tr class="bg-slate-100 text-center font-bold">
                <th class="w-[5%] border border-black px-1 py-1.5">No</th>
                <th class="w-[31%] border border-black px-1.5 py-1.5">NAMA/NIP</th>
                <th class="w-[12%] border border-black px-1 py-1.5">JUMLAH HARI</th>
                <th class="w-[16%] border border-black px-1 py-1.5">PENERIMAAN PERHARI</th>
                <th class="w-[17%] border border-black px-1 py-1.5">JUMLAH YANG DITERIMA</th>
                <th class="w-[19%] border border-black px-1 py-1.5">NO.REKENING</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($pesertaBiaya === []): ?>
                <tr>
                    <td colspan="6" class="border border-black px-3 py-4 text-center italic">Tidak ada peserta dengan hak uang saku (ikut biaya).</td>
                </tr>
            <?php else: ?>
                <?php foreach ($pesertaBiaya as $idx => $p): ?>
                    <?php
                    $pid = (int) ($p['id_peserta'] ?? 0);
                    $kNama = "peserta_{$pid}_nama";
                    $kNip = "peserta_{$pid}_nip";
                    $kHari = "peserta_{$pid}_hari";
                    $kTarif = "peserta_{$pid}_tarif";
                    $kJml = "peserta_{$pid}_jumlah";
                    $kRek = "peserta_{$pid}_rekening";
                    ?>
                    <tr class="doc-no-break align-middle">
                        <td class="border border-black px-1 py-1 text-center font-mono"><?= $idx + 1 ?></td>
                        <td class="border border-black px-1.5 py-1 break-words">
                            <div data-field-key="<?= SecurityHelper::e($kNama) ?>"
                                 data-orig-value="<?= SecurityHelper::e($fOrig($kNama, '-')) ?>"
                                 data-style-key="<?= SecurityHelper::e($kNama) ?>"
                                 data-style-label="Nama Penerima <?= $idx + 1 ?>"
                                 class="font-semibold<?= $fEdited($kNama) ?>"><?= SecurityHelper::e($fVal($kNama, '-')) ?></div>
                            <div data-field-key="<?= SecurityHelper::e($kNip) ?>"
                                 data-orig-value="<?= SecurityHelper::e($fOrig($kNip, '-')) ?>"
                                 data-style-key="<?= SecurityHelper::e($kNip) ?>"
                                 data-style-label="NIP Penerima <?= $idx + 1 ?>"
                                 class="font-mono text-[7pt]<?= $fEdited($kNip) ?>"><?= SecurityHelper::e($fVal($kNip, '-')) ?></div>
                        </td>
                        <td class="border border-black px-1 py-1 text-center">
                            <div data-field-key="<?= SecurityHelper::e($kHari) ?>"
                                 data-orig-value="<?= SecurityHelper::e($fOrig($kHari, '0 hari')) ?>"
                                 data-style-key="<?= SecurityHelper::e($kHari) ?>"
                                 data-style-label="Jumlah Hari <?= $idx + 1 ?>"
                                 class="<?= trim($fEdited($kHari)) ?>"><?= SecurityHelper::e($fVal($kHari, '0 hari')) ?></div>
                        </td>
                        <td class="border border-black px-1 py-1 text-right font-mono">
                            <div data-field-key="<?= SecurityHelper::e($kTarif) ?>"
                                 data-orig-value="<?= SecurityHelper::e($fOrig($kTarif, 'Rp 0')) ?>"
                                 data-style-key="<?= SecurityHelper::e($kTarif) ?>"
                                 data-style-label="Tarif Perhari <?= $idx + 1 ?>"
                                 class="<?= trim($fEdited($kTarif)) ?>"><?= SecurityHelper::e($fVal($kTarif, 'Rp 0')) ?></div>
                        </td>
                        <td class="border border-black px-1 py-1 text-right font-mono font-semibold">
                            <div data-field-key="<?= SecurityHelper::e($kJml) ?>"
                                 data-orig-value="<?= SecurityHelper::e($fOrig($kJml, 'Rp 0')) ?>"
                                 data-style-key="<?= SecurityHelper::e($kJml) ?>"
                                 data-style-label="Jumlah Diterima <?= $idx + 1 ?>"
                                 class="<?= trim($fEdited($kJml)) ?>"><?= SecurityHelper::e($fVal($kJml, 'Rp 0')) ?></div>
                        </td>
                        <td class="border border-black px-1 py-1 font-mono text-[7.2pt] break-words">
                            <div data-field-key="<?= SecurityHelper::e($kRek) ?>"
                                 data-orig-value="<?= SecurityHelper::e($fOrig($kRek, '-')) ?>"
                                 data-style-key="<?= SecurityHelper::e($kRek) ?>"
                                 data-style-label="No Rekening <?= $idx + 1 ?>"
                                 class="<?= trim($fEdited($kRek)) ?>"><?= SecurityHelper::e($fVal($kRek, '-')) ?></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 font-bold">
                <td colspan="4" class="border border-black px-1.5 py-1.5 text-right">JUMLAH TOTAL</td>
                <td class="border border-black px-1 py-1.5 text-right font-mono">
                    <div data-field-key="total_diterima"
                         data-orig-value="<?= SecurityHelper::e($fOrig('total_diterima', 'Rp 0')) ?>"
                         data-style-key="total_diterima"
                         data-style-label="Total Uang Saku"
                         class="<?= trim($fEdited('total_diterima')) ?>"><?= SecurityHelper::e($fVal('total_diterima', 'Rp 0')) ?></div>
                </td>
                <td class="border border-black px-1 py-1.5"></td>
            </tr>
        </tfoot>
    </table>

    <!-- Terbilang -->
    <div class="doc-no-break mt-2 text-[9pt]">
        <span class="font-semibold">Terbilang :</span>
        <span data-field-key="terbilang"
              data-orig-value="<?= SecurityHelper::e($fOrig('terbilang', 'Nol rupiah')) ?>"
              data-style-key="terbilang"
              data-style-label="Terbilang Uang Saku"
              class="inline-block italic font-semibold<?= $fEdited('terbilang') ?>"><?= SecurityHelper::e($fVal('terbilang', 'Nol rupiah')) ?></span>
    </div>

    <!-- Dual TTD: PPK (kiri) & Bendahara Pengeluaran (kanan) — keduanya rata kiri -->
    <div class="doc-no-break signature-block mt-6 grid grid-cols-2 gap-8 text-[8.8pt] leading-snug">
        <div class="text-left">
            <div>&nbsp;</div>
            <div data-field-key="ttd_kiri_atas"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_atas', 'An. Kuasa Pengguna Anggaran')) ?>"
                 data-style-key="ttd_kiri_atas"
                 data-style-label="TTD Kiri Atas"
                 class="<?= trim($fEdited('ttd_kiri_atas')) ?>"><?= SecurityHelper::e($fVal('ttd_kiri_atas', 'An. Kuasa Pengguna Anggaran')) ?></div>
            <div data-field-key="ttd_kiri_jabatan"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen')) ?>"
                 data-style-key="ttd_kiri_jabatan"
                 data-style-label="Jabatan PPK"
                 class="font-semibold<?= $fEdited('ttd_kiri_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
            <div class="h-14"></div>
            <div data-field-key="ttd_kiri_nama"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_nama', '................................')) ?>"
                 data-style-key="ttd_kiri_nama"
                 data-style-label="Nama PPK"
                 class="font-bold underline<?= $fEdited('ttd_kiri_nama') ?>"><?= SecurityHelper::e($fVal('ttd_kiri_nama', '................................')) ?></div>
            <div data-field-key="ttd_kiri_nip"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_nip', 'NIP. ........................')) ?>"
                 data-style-key="ttd_kiri_nip"
                 data-style-label="NIP PPK"
                 class="font-mono text-[8.2pt]<?= $fEdited('ttd_kiri_nip') ?>"><?= SecurityHelper::e($fVal('ttd_kiri_nip', 'NIP. ........................')) ?></div>
        </div>

        <div class="text-left">
            <div data-field-key="ttd_kanan_kota_tgl"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kanan_kota_tgl', 'Kendari, -')) ?>"
                 data-style-key="ttd_kanan_kota_tgl"
                 data-style-label="Kota dan Tanggal"
                 class="<?= trim($fEdited('ttd_kanan_kota_tgl')) ?>"><?= SecurityHelper::e($fVal('ttd_kanan_kota_tgl', 'Kendari, -')) ?></div>
            <div>&nbsp;</div>
            <div data-field-key="ttd_kanan_jabatan"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN')) ?>"
                 data-style-key="ttd_kanan_jabatan"
                 data-style-label="Jabatan Bendahara"
                 class="font-semibold<?= $fEdited('ttd_kanan_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN')) ?></div>
            <div class="h-14"></div>
            <div data-field-key="ttd_kanan_nama"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kanan_nama', '................................')) ?>"
                 data-style-key="ttd_kanan_nama"
                 data-style-label="Nama Bendahara"
                 class="font-bold underline<?= $fEdited('ttd_kanan_nama') ?>"><?= SecurityHelper::e($fVal('ttd_kanan_nama', '................................')) ?></div>
            <div data-field-key="ttd_kanan_nip"
                 data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kanan_nip', 'NIP. ........................')) ?>"
                 data-style-key="ttd_kanan_nip"
                 data-style-label="NIP Bendahara"
                 class="font-mono text-[8.2pt]<?= $fEdited('ttd_kanan_nip') ?>"><?= SecurityHelper::e($fVal('ttd_kanan_nip', 'NIP. ........................')) ?></div>
        </div>
    </div>
</article>
