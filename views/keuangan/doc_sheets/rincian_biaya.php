<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_rincian_biaya':
 *   - sub_id > 0 : Rincian Biaya Perjalanan Dinas per peserta (verbatim IMG_4819.heic, A4 Portrait)
 *   - sub_id = 0 : Daftar Nominatif Perjalanan Dinas (verbatim IMG_4828.png, A4 Landscape)
 * All signature blocks are left-aligned (text-left).
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$isNominatif = !empty($extra['is_nominatif']);

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';

if ($isNominatif):
    $pesertaBiaya = is_array($extra['peserta_biaya'] ?? null) ? $extra['peserta_biaya'] : [];
    ?>
    <article class="doc-canvas-sheet page-sheet is-landscape"
             data-pdf-orientation="landscape"
             data-pdf-header="Daftar Nominatif Perjalanan Dinas">

        <div class="mb-3 text-center leading-snug">
            <h2 data-field-key="title"
                data-orig-value="<?= SecurityHelper::e($fOrig('title', 'DAFTAR NOMINATIF PERJALANAN DINAS')) ?>"
                data-style-key="title"
                data-style-label="Judul Daftar Nominatif"
                class="inline-block text-[11pt] font-bold tracking-wide underline<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'DAFTAR NOMINATIF PERJALANAN DINAS')) ?></h2>
        </div>

        <table class="mb-2.5 border-collapse text-[8pt] font-bold leading-snug">
            <tbody>
                <tr>
                    <td class="pr-2 py-0.5 whitespace-nowrap">KODE SATKER</td>
                    <td class="pr-2 py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="kode_satker"
                             data-orig-value="<?= SecurityHelper::e($fOrig('kode_satker', '614816')) ?>"
                             data-style-key="kode_satker"
                             data-style-label="Kode Satker"
                             class="<?= trim($fEdited('kode_satker')) ?>"><?= SecurityHelper::e($fVal('kode_satker', '614816')) ?></div>
                    </td>
                </tr>
                <tr>
                    <td class="pr-2 py-0.5 whitespace-nowrap">SATKER</td>
                    <td class="pr-2 py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="nama_satker"
                             data-orig-value="<?= SecurityHelper::e($fOrig('nama_satker', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI')) ?>"
                             data-style-key="nama_satker"
                             data-style-label="Nama Satker"
                             class="<?= trim($fEdited('nama_satker')) ?>"><?= SecurityHelper::e($fVal('nama_satker', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI')) ?></div>
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="w-full table-fixed border-collapse border border-black text-[7pt] leading-tight">
            <thead>
                <tr class="text-center font-bold">
                    <th rowspan="2" class="w-[3.2%] border border-black px-1 py-1.5">NO</th>
                    <th rowspan="2" class="w-[14.2%] border border-black px-1 py-1.5">NAMA PEGAWAI</th>
                    <th rowspan="2" class="w-[7.5%] border border-black px-1 py-1.5">Pangkat/Gol</th>
                    <th rowspan="2" class="w-[9.5%] border border-black px-1 py-1.5">TUJUAN</th>
                    <th colspan="2" class="w-[13.2%] border border-black px-1 py-1">TANGGAL</th>
                    <th rowspan="2" class="w-[8.0%] border border-black px-1 py-1.5">LAMA PERJALANAN</th>
                    <th colspan="3" class="w-[24.0%] border border-black px-1 py-1">BIAYA PERJALANAN</th>
                    <th rowspan="2" class="w-[9.2%] border border-black px-1 py-1.5">JUMLAH TOTAL</th>
                    <th rowspan="2" class="w-[11.2%] border border-black px-1 py-1.5">KETERANGAN</th>
                </tr>
                <tr class="text-center font-bold text-[6.4pt]">
                    <th class="w-[6.6%] border border-black px-1 py-1">BERANGKAT</th>
                    <th class="w-[6.6%] border border-black px-1 py-1">KEMBALI</th>
                    <th class="w-[8.0%] border border-black px-1 py-1">UANG HARIAN</th>
                    <th class="w-[8.0%] border border-black px-1 py-1">TRANSPORT PEGAWAI</th>
                    <th class="w-[8.0%] border border-black px-1 py-1">PENGINAPAN</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pesertaBiaya === []): ?>
                    <tr><td colspan="12" class="border border-black px-3 py-5 text-center italic">Tidak ada peserta dengan hak biaya (ikut biaya).</td></tr>
                <?php else: ?>
                    <?php foreach ($pesertaBiaya as $idx => $p): ?>
                        <?php $pid = (int) ($p['id_peserta'] ?? 0); ?>
                        <tr class="doc-no-break align-middle">
                            <td class="border border-black px-1 py-1.5 text-center font-mono"><?= $idx + 1 ?></td>
                            <td class="border border-black px-1.5 py-1.5 break-words">
                                <div data-field-key="peserta_<?= $pid ?>_nama" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nama", '-')) ?>" data-style-key="peserta_<?= $pid ?>_nama" data-style-label="Nama <?= $idx + 1 ?>" class="font-semibold<?= $fEdited("peserta_{$pid}_nama") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nama", '-')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-center break-words">
                                <div data-field-key="peserta_<?= $pid ?>_pangkat_gol" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_pangkat_gol", '-')) ?>" data-style-key="peserta_<?= $pid ?>_pangkat_gol" data-style-label="Pangkat/Gol <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_pangkat_gol")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_pangkat_gol", '-')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-center break-words">
                                <div data-field-key="peserta_<?= $pid ?>_tujuan" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_tujuan", '-')) ?>" data-style-key="peserta_<?= $pid ?>_tujuan" data-style-label="Tujuan <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_tujuan")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_tujuan", '-')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-center font-mono whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_tgl_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_tgl_berangkat", '-')) ?>" data-style-key="peserta_<?= $pid ?>_tgl_berangkat" data-style-label="Berangkat <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_tgl_berangkat")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_tgl_berangkat", '-')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-center font-mono whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_tgl_kembali" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_tgl_kembali", '-')) ?>" data-style-key="peserta_<?= $pid ?>_tgl_kembali" data-style-label="Kembali <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_tgl_kembali")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_tgl_kembali", '-')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-center whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_lama" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_lama", '1 Hari')) ?>" data-style-key="peserta_<?= $pid ?>_lama" data-style-label="Lama <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_lama")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_lama", '1 Hari')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_uang_harian" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_uang_harian", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_uang_harian" data-style-label="Uang Harian <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_uang_harian")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_uang_harian", 'Rp 0')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_transport" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_transport", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_transport" data-style-label="Transport <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_transport")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_transport", 'Rp 0')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_penginapan" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_penginapan", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_penginapan" data-style-label="Penginapan <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_penginapan")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_penginapan", 'Rp 0')) ?></div>
                            </td>
                            <td class="border border-black px-1 py-1.5 text-right font-mono font-bold tabular-nums whitespace-nowrap">
                                <div data-field-key="peserta_<?= $pid ?>_jumlah" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_jumlah", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_jumlah" data-style-label="Jumlah <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_jumlah")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_jumlah", 'Rp 0')) ?></div>
                            </td>
                            <td class="border border-black px-1.5 py-1.5 text-center font-mono text-[6.5pt] break-words">
                                <div data-field-key="peserta_<?= $pid ?>_keterangan" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_keterangan", '-')) ?>" data-style-key="peserta_<?= $pid ?>_keterangan" data-style-label="Keterangan <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_keterangan")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_keterangan", '-')) ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="font-bold">
                    <td colspan="7" class="border border-black px-2 py-1.5 text-center tracking-wide">JUMLAH</td>
                    <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                        <div data-field-key="total_uang_harian" data-orig-value="<?= SecurityHelper::e($fOrig('total_uang_harian', 'Rp 0')) ?>" data-style-key="total_uang_harian" data-style-label="Total Uang Harian" class="<?= trim($fEdited('total_uang_harian')) ?>"><?= SecurityHelper::e($fVal('total_uang_harian', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                        <div data-field-key="total_transport" data-orig-value="<?= SecurityHelper::e($fOrig('total_transport', 'Rp 0')) ?>" data-style-key="total_transport" data-style-label="Total Transport" class="<?= trim($fEdited('total_transport')) ?>"><?= SecurityHelper::e($fVal('total_transport', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                        <div data-field-key="total_penginapan" data-orig-value="<?= SecurityHelper::e($fOrig('total_penginapan', 'Rp 0')) ?>" data-style-key="total_penginapan" data-style-label="Total Penginapan" class="<?= trim($fEdited('total_penginapan')) ?>"><?= SecurityHelper::e($fVal('total_penginapan', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                        <div data-field-key="total_jumlah" data-orig-value="<?= SecurityHelper::e($fOrig('total_jumlah', 'Rp 0')) ?>" data-style-key="total_jumlah" data-style-label="Jumlah Total" class="<?= trim($fEdited('total_jumlah')) ?>"><?= SecurityHelper::e($fVal('total_jumlah', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-1 py-1.5"></td>
                </tr>
            </tfoot>
        </table>

        <div class="doc-no-break signature-block mt-8 grid grid-cols-2 gap-12 px-4 text-[8.5pt] leading-snug">
            <div class="text-left">
                <div data-field-key="ttd_kiri_judul" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_judul', 'YANG MEMERINTAHKAN PERJALANAN DINAS')) ?>" data-style-key="ttd_kiri_judul" data-style-label="Judul TTD Kiri" class="font-bold<?= $fEdited('ttd_kiri_judul') ?>"><?= SecurityHelper::e($fVal('ttd_kiri_judul', 'YANG MEMERINTAHKAN PERJALANAN DINAS')) ?></div>
                <div data-field-key="ttd_kiri_an" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_an', 'An. Kuasa Pengguna Anggaran')) ?>" data-style-key="ttd_kiri_an" data-style-label="An. KPA" class="<?= trim($fEdited('ttd_kiri_an')) ?>"><?= SecurityHelper::e($fVal('ttd_kiri_an', 'An. Kuasa Pengguna Anggaran')) ?></div>
                <div data-field-key="ttd_kiri_jabatan" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen')) ?>" data-style-key="ttd_kiri_jabatan" data-style-label="Jabatan PPK" class="font-semibold<?= $fEdited('ttd_kiri_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_kiri_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                <div class="h-14"></div>
                <div data-field-key="ttd_ppk_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>" data-style-key="ttd_ppk_nama" data-style-label="Nama PPK" class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                <div data-field-key="ttd_ppk_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>" data-style-key="ttd_ppk_nip" data-style-label="NIP PPK" class="text-[8pt] leading-tight<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
            </div>
            <div class="text-left">
                <div data-field-key="kota_tanggal" data-orig-value="<?= SecurityHelper::e($fOrig('kota_tanggal', 'Kendari, -')) ?>" data-style-key="kota_tanggal" data-style-label="Kota dan Tanggal" class="<?= trim($fEdited('kota_tanggal')) ?>"><?= SecurityHelper::e($fVal('kota_tanggal', 'Kendari, -')) ?></div>
                <div data-field-key="ttd_kanan_jabatan" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN')) ?>" data-style-key="ttd_kanan_jabatan" data-style-label="Jabatan Bendahara" class="font-bold<?= $fEdited('ttd_kanan_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_kanan_jabatan', 'BENDAHARA PENGELUARAN')) ?></div>
                <div class="h-[68px]"></div>
                <div data-field-key="ttd_bendahara_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nama', '................................')) ?>" data-style-key="ttd_bendahara_nama" data-style-label="Nama Bendahara" class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_bendahara_nama') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nama', '................................')) ?></div>
                <div data-field-key="ttd_bendahara_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nip', 'NIP. ........................')) ?>" data-style-key="ttd_bendahara_nip" data-style-label="NIP Bendahara" class="text-[8pt] leading-tight<?= $fEdited('ttd_bendahara_nip') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nip', 'NIP. ........................')) ?></div>
            </div>
        </div>
    </article>
<?php else:
    $peserta = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
    $pid = (int) ($peserta['id_peserta'] ?? 0);
    $ikutBiaya = array_key_exists('ikut_biaya', $extra) ? (bool) $extra['ikut_biaya'] : true;
    $transportItems = is_array($extra['transport_items'] ?? null) ? $extra['transport_items'] : [];
    $hasBiayaLain = !empty($extra['has_biaya_lain']);
    ?>
    <article class="doc-canvas-sheet page-sheet"
             data-pdf-orientation="portrait"
             data-pdf-header="Rincian Biaya Perjalanan Dinas">

        <?php if (!$ikutBiaya): ?>
            <div class="no-print mb-3 rounded border border-amber-400 bg-amber-50 px-3 py-2 text-[8.8pt] text-amber-900">
                <strong>Catatan:</strong> Peserta ini ditandai <strong>tidak ikut biaya</strong> (dikecualikan dari total perjalanan dinas), sehingga seluruh nominal rincian dihitung <strong>Rp 0</strong>.
            </div>
        <?php endif; ?>

        <!-- Header teks kiri atas tanpa logo (verbatim IMG_4819.heic; uppercase dari PHP) -->
        <div class="mb-4 text-left leading-tight">
            <div data-field-key="header_instansi_1"
                 data-orig-value="<?= SecurityHelper::e($fOrig('header_instansi_1', 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')) ?>"
                 data-style-key="header_instansi_1"
                 data-style-label="Header Instansi Baris 1"
                 class="text-[9.5pt] font-bold<?= $fEdited('header_instansi_1') ?>"><?= SecurityHelper::e($fVal('header_instansi_1', 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')) ?></div>
            <div data-field-key="header_instansi_2"
                 data-orig-value="<?= SecurityHelper::e($fOrig('header_instansi_2', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI')) ?>"
                 data-style-key="header_instansi_2"
                 data-style-label="Header Instansi Baris 2"
                 class="text-[9.5pt] font-bold<?= $fEdited('header_instansi_2') ?>"><?= SecurityHelper::e($fVal('header_instansi_2', 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI')) ?></div>
        </div>

        <!-- Judul tengah tebal TANPA garis bawah -->
        <div class="mb-4 text-center leading-snug">
            <h2 data-field-key="title"
                data-orig-value="<?= SecurityHelper::e($fOrig('title', 'RINCIAN BIAYA PERJALANAN DINAS')) ?>"
                data-style-key="title"
                data-style-label="Judul Rincian Biaya"
                class="inline-block text-[11.5pt] font-bold tracking-wide<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'RINCIAN BIAYA PERJALANAN DINAS')) ?></h2>
        </div>

        <!-- Metadata 2 baris -->
        <table class="mb-3 w-full border-collapse text-[9.2pt] leading-snug">
            <tbody>
                <tr>
                    <td class="w-[27%] py-0.5">Lampiran SPPD Nomor</td>
                    <td class="w-[3%] py-0.5">:</td>
                    <td class="py-0.5 font-semibold">
                        <div data-field-key="nomor_spd_lampiran"
                             data-orig-value="<?= SecurityHelper::e($fOrig('nomor_spd_lampiran', '-')) ?>"
                             data-style-key="nomor_spd_lampiran"
                             data-style-label="Nomor SPPD Lampiran"
                             class="<?= trim($fEdited('nomor_spd_lampiran')) ?>"><?= SecurityHelper::e($fVal('nomor_spd_lampiran', '-')) ?></div>
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Tanggal</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <div data-field-key="tanggal_spd_lampiran"
                             data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_spd_lampiran', '-')) ?>"
                             data-style-key="tanggal_spd_lampiran"
                             data-style-label="Tanggal SPPD Lampiran"
                             class="<?= trim($fEdited('tanggal_spd_lampiran')) ?>"><?= SecurityHelper::e($fVal('tanggal_spd_lampiran', '-')) ?></div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel 4 Kolom verbatim IMG_4819.heic -->
        <table class="w-full table-fixed border-collapse border border-black text-[9pt] leading-snug">
            <thead>
                <tr class="text-center font-bold">
                    <th class="w-[7%] border border-black px-1.5 py-2">No.</th>
                    <th class="w-[57%] border border-black px-2 py-2">PERINCIAN BIAYA</th>
                    <th class="w-[19%] border border-black px-2 py-2">JUMLAH</th>
                    <th class="w-[17%] border border-black px-2 py-2">KETERANGAN</th>
                </tr>
            </thead>
            <tbody>
                <!-- 1. Transportasi -->
                <tr class="align-top">
                    <td class="border border-black px-1.5 py-2 text-center font-mono">1</td>
                    <td class="border border-black px-2 py-2">
                        <div class="font-semibold">Transportasi</div>
                        <div class="mt-0.5 space-y-0.5 text-[8.4pt]">
                            <?php if ($transportItems !== []): ?>
                                <?php foreach ($transportItems as $tItem): ?>
                                    <?php
                                    $rk = (string) ($tItem['rute_key'] ?? '');
                                    $nk = (string) ($tItem['nom_key'] ?? '');
                                    ?>
                                    <div class="flex items-start justify-between gap-2">
                                        <div data-field-key="<?= SecurityHelper::e($rk) ?>"
                                             data-orig-value="<?= SecurityHelper::e($fOrig($rk, '-')) ?>"
                                             data-style-key="<?= SecurityHelper::e($rk) ?>"
                                             data-style-label="Rute Transport <?= ((int) ($tItem['idx'] ?? 0)) + 1 ?>"
                                             class="min-w-0 flex-1<?= $fEdited($rk) ?>"><?= SecurityHelper::e($fVal($rk, '-')) ?></div>
                                        <div data-field-key="<?= SecurityHelper::e($nk) ?>"
                                             data-orig-value="<?= SecurityHelper::e($fOrig($nk, 'Rp 0,00')) ?>"
                                             data-style-key="<?= SecurityHelper::e($nk) ?>"
                                             data-style-label="Nominal Transport <?= ((int) ($tItem['idx'] ?? 0)) + 1 ?>"
                                             class="shrink-0 whitespace-nowrap text-right font-mono tabular-nums<?= $fEdited($nk) ?>"><?= SecurityHelper::e($fVal($nk, 'Rp 0,00')) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="flex items-start justify-between gap-2">
                                    <div data-field-key="trans_flat_rute"
                                         data-orig-value="<?= SecurityHelper::e($fOrig('trans_flat_rute', 'Biaya Transportasi')) ?>"
                                         data-style-key="trans_flat_rute"
                                         data-style-label="Rincian Transportasi"
                                         class="min-w-0 flex-1<?= $fEdited('trans_flat_rute') ?>"><?= SecurityHelper::e($fVal('trans_flat_rute', 'Biaya Transportasi')) ?></div>
                                    <div data-field-key="trans_flat_nominal"
                                         data-orig-value="<?= SecurityHelper::e($fOrig('trans_flat_nominal', 'Rp 0,00')) ?>"
                                         data-style-key="trans_flat_nominal"
                                         data-style-label="Subtotal Transportasi"
                                         class="shrink-0 whitespace-nowrap text-right font-mono tabular-nums<?= $fEdited('trans_flat_nominal') ?>"><?= SecurityHelper::e($fVal('trans_flat_nominal', 'Rp 0,00')) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="border border-black px-2 py-2 text-right font-mono tabular-nums">
                        <div data-field-key="rincian_transport_jml"
                             data-orig-value="<?= SecurityHelper::e($fOrig('rincian_transport_jml', 'Rp 0')) ?>"
                             data-style-key="rincian_transport_jml"
                             data-style-label="Jumlah Transportasi"
                             class="whitespace-nowrap<?= $fEdited('rincian_transport_jml') ?>"><?= SecurityHelper::e($fVal('rincian_transport_jml', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-2 py-2">
                        <div data-field-key="rincian_transport_ket"
                             data-orig-value="<?= SecurityHelper::e($fOrig('rincian_transport_ket', '')) ?>"
                             data-style-key="rincian_transport_ket"
                             data-style-label="Ket Transportasi"
                             class="<?= trim($fEdited('rincian_transport_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_transport_ket', '')) ?></div>
                    </td>
                </tr>

                <!-- 2. Uang Harian -->
                <tr class="align-top">
                    <td class="border border-black px-1.5 py-2 text-center font-mono">2</td>
                    <td class="border border-black px-2 py-2">
                        <div class="font-semibold">Uang Harian</div>
                        <div class="mt-0.5 flex items-start justify-between gap-2 text-[8.4pt]">
                            <div data-field-key="rincian_uh_rincian"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('rincian_uh_rincian', '-')) ?>"
                                 data-style-key="rincian_uh_rincian"
                                 data-style-label="Rincian Uang Harian"
                                 class="min-w-0 flex-1<?= $fEdited('rincian_uh_rincian') ?>"><?= SecurityHelper::e($fVal('rincian_uh_rincian', '-')) ?></div>
                            <div data-field-key="rincian_uh_subjml"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('rincian_uh_subjml', 'Rp 0,00')) ?>"
                                 data-style-key="rincian_uh_subjml"
                                 data-style-label="Subtotal Uang Harian"
                                 class="shrink-0 whitespace-nowrap text-right font-mono tabular-nums<?= $fEdited('rincian_uh_subjml') ?>"><?= SecurityHelper::e($fVal('rincian_uh_subjml', 'Rp 0,00')) ?></div>
                        </div>
                    </td>
                    <td class="border border-black px-2 py-2 text-right font-mono tabular-nums">
                        <div data-field-key="rincian_uh_jml"
                             data-orig-value="<?= SecurityHelper::e($fOrig('rincian_uh_jml', 'Rp 0')) ?>"
                             data-style-key="rincian_uh_jml"
                             data-style-label="Jumlah Uang Harian"
                             class="whitespace-nowrap<?= $fEdited('rincian_uh_jml') ?>"><?= SecurityHelper::e($fVal('rincian_uh_jml', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-2 py-2">
                        <div data-field-key="rincian_uh_ket"
                             data-orig-value="<?= SecurityHelper::e($fOrig('rincian_uh_ket', '')) ?>"
                             data-style-key="rincian_uh_ket"
                             data-style-label="Ket Uang Harian"
                             class="<?= trim($fEdited('rincian_uh_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_uh_ket', '')) ?></div>
                    </td>
                </tr>

                <!-- 3. Penginapan -->
                <tr class="align-top">
                    <td class="border border-black px-1.5 py-2 text-center font-mono">3</td>
                    <td class="border border-black px-2 py-2">
                        <div class="font-semibold">Penginapan</div>
                        <div class="mt-0.5 flex items-start justify-between gap-2 text-[8.4pt]">
                            <div data-field-key="rincian_penginapan_rincian"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('rincian_penginapan_rincian', '-')) ?>"
                                 data-style-key="rincian_penginapan_rincian"
                                 data-style-label="Rincian Penginapan"
                                 class="min-w-0 flex-1<?= $fEdited('rincian_penginapan_rincian') ?>"><?= SecurityHelper::e($fVal('rincian_penginapan_rincian', '-')) ?></div>
                            <div data-field-key="rincian_penginapan_subjml"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('rincian_penginapan_subjml', 'Rp 0,00')) ?>"
                                 data-style-key="rincian_penginapan_subjml"
                                 data-style-label="Subtotal Penginapan"
                                 class="shrink-0 whitespace-nowrap text-right font-mono tabular-nums<?= $fEdited('rincian_penginapan_subjml') ?>"><?= SecurityHelper::e($fVal('rincian_penginapan_subjml', 'Rp 0,00')) ?></div>
                        </div>
                    </td>
                    <td class="border border-black px-2 py-2 text-right font-mono tabular-nums">
                        <div data-field-key="rincian_penginapan_jml"
                             data-orig-value="<?= SecurityHelper::e($fOrig('rincian_penginapan_jml', 'Rp 0')) ?>"
                             data-style-key="rincian_penginapan_jml"
                             data-style-label="Jumlah Penginapan"
                             class="whitespace-nowrap<?= $fEdited('rincian_penginapan_jml') ?>"><?= SecurityHelper::e($fVal('rincian_penginapan_jml', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-2 py-2">
                        <div data-field-key="rincian_penginapan_ket"
                             data-orig-value="<?= SecurityHelper::e($fOrig('rincian_penginapan_ket', '')) ?>"
                             data-style-key="rincian_penginapan_ket"
                             data-style-label="Ket Penginapan"
                             class="<?= trim($fEdited('rincian_penginapan_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_penginapan_ket', '')) ?></div>
                    </td>
                </tr>

                <!-- 4. Biaya Lain-lain (HANYA dirender jika biaya_lain > 0) -->
                <?php if ($hasBiayaLain): ?>
                    <tr class="align-top">
                        <td class="border border-black px-1.5 py-2 text-center font-mono">4</td>
                        <td class="border border-black px-2 py-2">
                            <div class="font-semibold">Biaya Lain-lain</div>
                            <div class="mt-0.5 flex items-start justify-between gap-2 text-[8.4pt]">
                                <div data-field-key="rincian_lain_rincian"
                                     data-orig-value="<?= SecurityHelper::e($fOrig('rincian_lain_rincian', 'Biaya Lain-lain')) ?>"
                                     data-style-key="rincian_lain_rincian"
                                     data-style-label="Rincian Biaya Lain"
                                     class="min-w-0 flex-1<?= $fEdited('rincian_lain_rincian') ?>"><?= SecurityHelper::e($fVal('rincian_lain_rincian', 'Biaya Lain-lain')) ?></div>
                                <div data-field-key="rincian_lain_subjml"
                                     data-orig-value="<?= SecurityHelper::e($fOrig('rincian_lain_subjml', 'Rp 0,00')) ?>"
                                     data-style-key="rincian_lain_subjml"
                                     data-style-label="Subtotal Biaya Lain"
                                     class="shrink-0 whitespace-nowrap text-right font-mono tabular-nums<?= $fEdited('rincian_lain_subjml') ?>"><?= SecurityHelper::e($fVal('rincian_lain_subjml', 'Rp 0,00')) ?></div>
                            </div>
                        </td>
                        <td class="border border-black px-2 py-2 text-right font-mono tabular-nums">
                            <div data-field-key="rincian_lain_jml"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('rincian_lain_jml', 'Rp 0')) ?>"
                                 data-style-key="rincian_lain_jml"
                                 data-style-label="Jumlah Biaya Lain"
                                 class="whitespace-nowrap<?= $fEdited('rincian_lain_jml') ?>"><?= SecurityHelper::e($fVal('rincian_lain_jml', 'Rp 0')) ?></div>
                        </td>
                        <td class="border border-black px-2 py-2">
                            <div data-field-key="rincian_lain_ket"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('rincian_lain_ket', '')) ?>"
                                 data-style-key="rincian_lain_ket"
                                 data-style-label="Ket Biaya Lain"
                                 class="<?= trim($fEdited('rincian_lain_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_lain_ket', '')) ?></div>
                        </td>
                    </tr>
                <?php endif; ?>

                <!-- Baris JUMLAH -->
                <tr class="font-bold">
                    <td class="border border-black px-1.5 py-2"></td>
                    <td class="border border-black px-2 py-2 text-left">JUMLAH</td>
                    <td class="border border-black px-2 py-2 text-right font-mono tabular-nums">
                        <div data-field-key="total_jumlah"
                             data-orig-value="<?= SecurityHelper::e($fOrig('total_jumlah', 'Rp 0')) ?>"
                             data-style-key="total_jumlah"
                             data-style-label="Total Rincian"
                             class="whitespace-nowrap<?= $fEdited('total_jumlah') ?>"><?= SecurityHelper::e($fVal('total_jumlah', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-2 py-2"></td>
                </tr>

                <!-- Baris Terbilang (tanpa warna fill, bold PHP uppercase) -->
                <tr class="align-top">
                    <td class="border border-black px-1.5 py-2"></td>
                    <td class="border border-black px-2 py-2 font-semibold">Terbilang</td>
                    <td colspan="2" class="border border-black px-2 py-2 font-bold leading-snug">
                        <div data-field-key="terbilang"
                             data-orig-value="<?= SecurityHelper::e($fOrig('terbilang', 'NOL RUPIAH')) ?>"
                             data-style-key="terbilang"
                             data-style-label="Terbilang"
                             class="<?= trim($fEdited('terbilang')) ?>"><?= SecurityHelper::e($fVal('terbilang', 'NOL RUPIAH')) ?></div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Dual TTD Bendahara & Penerima (KEDUANYA RATA KIRI) -->
        <div class="doc-no-break signature-block mt-6 grid grid-cols-2 gap-8 text-[9pt] leading-snug">
            <div class="text-left">
                <div>&nbsp;</div>
                <div>Telah dibayar sejumlah</div>
                <div data-field-key="dibayar_sejumlah"
                     data-orig-value="<?= SecurityHelper::e($fOrig('dibayar_sejumlah', 'Rp 0')) ?>"
                     data-style-key="dibayar_sejumlah"
                     data-style-label="Dibayar Sejumlah"
                     class="font-mono font-semibold tabular-nums<?= $fEdited('dibayar_sejumlah') ?>"><?= SecurityHelper::e($fVal('dibayar_sejumlah', 'Rp 0')) ?></div>
                <div data-field-key="ttd_bendahara_jabatan"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_jabatan', 'Bendahara Pengeluaran')) ?>"
                     data-style-key="ttd_bendahara_jabatan"
                     data-style-label="Jabatan Bendahara"
                     class="mt-2 font-semibold<?= $fEdited('ttd_bendahara_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_jabatan', 'Bendahara Pengeluaran')) ?></div>
                <div class="h-14"></div>
                <div data-field-key="ttd_bendahara_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nama', '................................')) ?>"
                     data-style-key="ttd_bendahara_nama"
                     data-style-label="Nama Bendahara"
                     class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_bendahara_nama') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nama', '................................')) ?></div>
                <div data-field-key="ttd_bendahara_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nip', 'NIP. ........................')) ?>"
                     data-style-key="ttd_bendahara_nip"
                     data-style-label="NIP Bendahara"
                     class="text-[8.5pt] leading-tight<?= $fEdited('ttd_bendahara_nip') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nip', 'NIP. ........................')) ?></div>
            </div>
            <div class="text-left">
                <div data-field-key="kota_tanggal"
                     data-orig-value="<?= SecurityHelper::e($fOrig('kota_tanggal', 'Kendari, -')) ?>"
                     data-style-key="kota_tanggal"
                     data-style-label="Kota dan Tanggal"
                     class="<?= trim($fEdited('kota_tanggal')) ?>"><?= SecurityHelper::e($fVal('kota_tanggal', 'Kendari, -')) ?></div>
                <div>Telah Menerima jumlah uang sebesar</div>
                <div data-field-key="diterima_sebesar"
                     data-orig-value="<?= SecurityHelper::e($fOrig('diterima_sebesar', 'Rp 0')) ?>"
                     data-style-key="diterima_sebesar"
                     data-style-label="Diterima Sebesar"
                     class="font-mono font-semibold tabular-nums<?= $fEdited('diterima_sebesar') ?>"><?= SecurityHelper::e($fVal('diterima_sebesar', 'Rp 0')) ?></div>
                <div class="mt-2 font-semibold">Yang Menerima</div>
                <div class="h-14"></div>
                <div data-field-key="peserta_<?= $pid ?>_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nama", '-')) ?>"
                     data-style-key="peserta_<?= $pid ?>_nama"
                     data-style-label="Nama Penerima"
                     class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited("peserta_{$pid}_nama") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nama", '-')) ?></div>
                <div data-field-key="peserta_<?= $pid ?>_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nip", 'NIP. -')) ?>"
                     data-style-key="peserta_<?= $pid ?>_nip"
                     data-style-label="NIP Penerima"
                     class="text-[8.5pt] leading-tight<?= $fEdited("peserta_{$pid}_nip") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nip", 'NIP. -')) ?></div>
            </div>
        </div>

        <!-- PERHITUNGAN SPPD RAMPUNG -->
        <div class="doc-no-break mt-7 border-t-2 border-black pt-4">
            <div class="mb-3 text-center text-[10.5pt] font-bold underline">PERHITUNGAN SPPD RAMPUNG</div>
            <table class="mb-5 w-full border-collapse text-[9.2pt]">
                <tbody>
                    <tr>
                        <td class="w-[46%] py-0.5">Menetapkan sejumlah</td>
                        <td class="w-[4%] py-0.5">:</td>
                        <td class="py-0.5 font-semibold tabular-nums"><div data-field-key="rampung_ditetapkan" data-orig-value="<?= SecurityHelper::e($fOrig('rampung_ditetapkan', 'Rp 0')) ?>" data-style-key="rampung_ditetapkan" data-style-label="SPPD Rampung Ditetapkan" class="<?= trim($fEdited('rampung_ditetapkan')) ?>"><?= SecurityHelper::e($fVal('rampung_ditetapkan', 'Rp 0')) ?></div></td>
                    </tr>
                    <tr>
                        <td class="py-0.5">yang telah dibayar semula</td>
                        <td class="py-0.5">:</td>
                        <td class="py-0.5 tabular-nums"><div data-field-key="rampung_semula" data-orig-value="<?= SecurityHelper::e($fOrig('rampung_semula', 'Rp 0')) ?>" data-style-key="rampung_semula" data-style-label="SPPD Rampung Semula" class="<?= trim($fEdited('rampung_semula')) ?>"><?= SecurityHelper::e($fVal('rampung_semula', 'Rp 0')) ?></div></td>
                    </tr>
                    <tr>
                        <td class="py-0.5 font-bold">Sisa Kurang / Lebih</td>
                        <td class="py-0.5">:</td>
                        <td class="py-0.5 font-bold tabular-nums"><div data-field-key="rampung_sisa" data-orig-value="<?= SecurityHelper::e($fOrig('rampung_sisa', 'NIHIL')) ?>" data-style-key="rampung_sisa" data-style-label="SPPD Rampung Sisa" class="<?= trim($fEdited('rampung_sisa')) ?>"><?= SecurityHelper::e($fVal('rampung_sisa', 'NIHIL')) ?></div></td>
                    </tr>
                </tbody>
            </table>

            <!-- TTD Kanan PPK (posisi kanan, teks RATA KIRI) -->
            <div class="signature-block flex justify-end">
                <div class="w-[285px] text-left text-[9pt] leading-snug">
                    <div data-field-key="ttd_ppk_atas_1"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_atas_1', 'AN. KEPALA KANTOR PENCARIAN')) ?>"
                         data-style-key="ttd_ppk_atas_1"
                         data-style-label="TTD PPK Baris 1"
                         class="font-semibold<?= $fEdited('ttd_ppk_atas_1') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_atas_1', 'AN. KEPALA KANTOR PENCARIAN')) ?></div>
                    <div data-field-key="ttd_ppk_atas_2"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_atas_2', 'DAN PERTOLONGAN KENDARI')) ?>"
                         data-style-key="ttd_ppk_atas_2"
                         data-style-label="TTD PPK Baris 2"
                         class="font-semibold<?= $fEdited('ttd_ppk_atas_2') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_atas_2', 'DAN PERTOLONGAN KENDARI')) ?></div>
                    <div data-field-key="ttd_ppk_jabatan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_jabatan', 'PEJABAT PEMBUAT KOMITMEN')) ?>"
                         data-style-key="ttd_ppk_jabatan"
                         data-style-label="Jabatan PPK Rampung"
                         class="font-semibold<?= $fEdited('ttd_ppk_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'PEJABAT PEMBUAT KOMITMEN')) ?></div>
                    <div class="h-14"></div>
                    <div data-field-key="ttd_ppk_nama"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>"
                         data-style-key="ttd_ppk_nama"
                         data-style-label="Nama PPK Rampung"
                         class="mb-0.5 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                    <div data-field-key="ttd_ppk_nip"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>"
                         data-style-key="ttd_ppk_nip"
                         data-style-label="NIP PPK Rampung"
                         class="text-[8.5pt] leading-tight<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                </div>
            </div>
        </div>
    </article>
<?php endif; ?>
