<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_rincian_biaya':
 *   - sub_id > 0 : Rincian Biaya Perjalanan Dinas per peserta (PMK 113/2012)
 *   - sub_id = 0 : Daftar Nominatif Gabungan (hanya ikut_biaya = 1)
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
             data-pdf-header="Daftar Nominatif Biaya Perjalanan Dinas">

        <div class="mb-4 text-center leading-snug">
            <h2 data-field-key="title"
                data-orig-value="<?= SecurityHelper::e($fOrig('title', 'DAFTAR NOMINATIF BIAYA PERJALANAN DINAS')) ?>"
                data-style-key="title"
                data-style-label="Judul Daftar Nominatif"
                class="inline-block text-[11.5pt] font-bold underline<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'DAFTAR NOMINATIF BIAYA PERJALANAN DINAS')) ?></h2>
            <div class="mt-1 text-[9.5pt]">
                Lampiran SPD Nomor :
                <span data-field-key="nomor_spd_lampiran" data-orig-value="<?= SecurityHelper::e($fOrig('nomor_spd_lampiran', '-')) ?>" data-style-key="nomor_spd_lampiran" data-style-label="Nomor SPD" class="inline-block font-mono font-semibold<?= $fEdited('nomor_spd_lampiran') ?>"><?= SecurityHelper::e($fVal('nomor_spd_lampiran', '-')) ?></span>
                &nbsp;|&nbsp; Tanggal :
                <span data-field-key="tanggal_spd_lampiran" data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_spd_lampiran', '-')) ?>" data-style-key="tanggal_spd_lampiran" data-style-label="Tanggal SPD" class="inline-block<?= $fEdited('tanggal_spd_lampiran') ?>"><?= SecurityHelper::e($fVal('tanggal_spd_lampiran', '-')) ?></span>
            </div>
            <div class="mt-0.5 text-[9pt]">
                <span data-field-key="maksud_perjalanan" data-orig-value="<?= SecurityHelper::e($fOrig('maksud_perjalanan', '-')) ?>" data-style-key="maksud_perjalanan" data-style-label="Maksud Perjalanan" class="inline-block<?= $fEdited('maksud_perjalanan') ?>"><?= SecurityHelper::e($fVal('maksud_perjalanan', '-')) ?></span>
            </div>
        </div>

        <table class="w-full border-collapse border border-black text-[9pt]">
            <thead>
                <tr class="bg-slate-100 text-center font-bold">
                    <th class="w-[5%] border border-black px-2 py-2">No</th>
                    <th class="w-[27%] border border-black px-2 py-2">Nama / NIP</th>
                    <th class="w-[14%] border border-black px-2 py-2">Uang Harian</th>
                    <th class="w-[13%] border border-black px-2 py-2">Penginapan</th>
                    <th class="w-[13%] border border-black px-2 py-2">Transport</th>
                    <th class="w-[12%] border border-black px-2 py-2">Biaya Lain</th>
                    <th class="w-[16%] border border-black px-2 py-2">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pesertaBiaya === []): ?>
                    <tr><td colspan="7" class="border border-black px-3 py-4 text-center italic">Tidak ada peserta dengan hak biaya (ikut biaya).</td></tr>
                <?php else: ?>
                    <?php foreach ($pesertaBiaya as $idx => $p): ?>
                        <?php $pid = (int) ($p['id_peserta'] ?? 0); ?>
                        <tr class="doc-no-break">
                            <td class="border border-black px-2 py-1.5 text-center font-mono"><?= $idx + 1 ?></td>
                            <td class="border border-black px-2 py-1.5">
                                <div data-field-key="peserta_<?= $pid ?>_nama" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nama", '-')) ?>" data-style-key="peserta_<?= $pid ?>_nama" data-style-label="Nama <?= $idx + 1 ?>" class="font-semibold<?= $fEdited("peserta_{$pid}_nama") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nama", '-')) ?></div>
                                <div data-field-key="peserta_<?= $pid ?>_nip" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nip", '-')) ?>" data-style-key="peserta_<?= $pid ?>_nip" data-style-label="NIP <?= $idx + 1 ?>" class="font-mono text-[8.2pt]<?= $fEdited("peserta_{$pid}_nip") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nip", '-')) ?></div>
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono"><div data-field-key="peserta_<?= $pid ?>_uang_harian" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_uang_harian", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_uang_harian" data-style-label="Uang Harian <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_uang_harian")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_uang_harian", 'Rp 0')) ?></div></td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono"><div data-field-key="peserta_<?= $pid ?>_penginapan" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_penginapan", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_penginapan" data-style-label="Penginapan <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_penginapan")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_penginapan", 'Rp 0')) ?></div></td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono"><div data-field-key="peserta_<?= $pid ?>_transport" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_transport", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_transport" data-style-label="Transport <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_transport")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_transport", 'Rp 0')) ?></div></td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono"><div data-field-key="peserta_<?= $pid ?>_lain" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_lain", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_lain" data-style-label="Biaya Lain <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_lain")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_lain", 'Rp 0')) ?></div></td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono font-bold"><div data-field-key="peserta_<?= $pid ?>_jumlah" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_jumlah", 'Rp 0')) ?>" data-style-key="peserta_<?= $pid ?>_jumlah" data-style-label="Jumlah <?= $idx + 1 ?>" class="<?= trim($fEdited("peserta_{$pid}_jumlah")) ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_jumlah", 'Rp 0')) ?></div></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="bg-slate-50 font-bold">
                    <td colspan="6" class="border border-black px-2 py-2 text-right">JUMLAH TOTAL</td>
                    <td class="border border-black px-2 py-2 text-right font-mono">
                        <div data-field-key="total_jumlah" data-orig-value="<?= SecurityHelper::e($fOrig('total_jumlah', 'Rp 0')) ?>" data-style-key="total_jumlah" data-style-label="Jumlah Total" class="<?= trim($fEdited('total_jumlah')) ?>"><?= SecurityHelper::e($fVal('total_jumlah', 'Rp 0')) ?></div>
                    </td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-2 text-[9pt]">
            <span class="font-semibold">Terbilang :</span>
            <span data-field-key="terbilang" data-orig-value="<?= SecurityHelper::e($fOrig('terbilang', 'Nol rupiah')) ?>" data-style-key="terbilang" data-style-label="Terbilang" class="inline-block italic font-semibold<?= $fEdited('terbilang') ?>"><?= SecurityHelper::e($fVal('terbilang', 'Nol rupiah')) ?></span>
        </div>

        <div class="doc-no-break signature-block mt-8 grid grid-cols-2 gap-8 text-[9.2pt] text-center">
            <div>
                <div>An. Kuasa Pengguna Anggaran</div>
                <div class="font-semibold">Pejabat Pembuat Komitmen</div>
                <div class="h-14"></div>
                <div data-field-key="ttd_ppk_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>" data-style-key="ttd_ppk_nama" data-style-label="Nama PPK" class="font-bold underline<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                <div data-field-key="ttd_ppk_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>" data-style-key="ttd_ppk_nip" data-style-label="NIP PPK" class="font-mono text-[8.8pt]<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
            </div>
            <div>
                <div data-field-key="kota_tanggal" data-orig-value="<?= SecurityHelper::e($fOrig('kota_tanggal', 'Kendari, -')) ?>" data-style-key="kota_tanggal" data-style-label="Kota dan Tanggal" class="<?= trim($fEdited('kota_tanggal')) ?>"><?= SecurityHelper::e($fVal('kota_tanggal', 'Kendari, -')) ?></div>
                <div class="font-semibold">Bendahara Pengeluaran</div>
                <div class="h-14"></div>
                <div data-field-key="ttd_bendahara_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nama', '................................')) ?>" data-style-key="ttd_bendahara_nama" data-style-label="Nama Bendahara" class="font-bold underline<?= $fEdited('ttd_bendahara_nama') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nama', '................................')) ?></div>
                <div data-field-key="ttd_bendahara_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nip', 'NIP. ........................')) ?>" data-style-key="ttd_bendahara_nip" data-style-label="NIP Bendahara" class="font-mono text-[8.8pt]<?= $fEdited('ttd_bendahara_nip') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nip', 'NIP. ........................')) ?></div>
            </div>
        </div>
    </article>
<?php else:
    $peserta = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
    $pid = (int) ($peserta['id_peserta'] ?? 0);
    $ikutBiaya = array_key_exists('ikut_biaya', $extra) ? (bool) $extra['ikut_biaya'] : true;
    ?>
    <article class="doc-canvas-sheet page-sheet"
             data-pdf-orientation="portrait"
             data-pdf-header="Rincian Biaya Perjalanan Dinas">

        <?php if (!$ikutBiaya): ?>
            <div class="no-print mb-3 rounded border border-amber-400 bg-amber-50 px-3 py-2 text-[8.8pt] text-amber-900">
                <strong>Catatan:</strong> Peserta ini ditandai <strong>tidak ikut biaya</strong> (dikecualikan dari total perjalanan dinas), sehingga seluruh nominal rincian dihitung <strong>Rp 0</strong>.
            </div>
        <?php endif; ?>

        <div class="mb-4 text-center leading-snug">
            <h2 data-field-key="title"
                data-orig-value="<?= SecurityHelper::e($fOrig('title', 'RINCIAN BIAYA PERJALANAN DINAS')) ?>"
                data-style-key="title"
                data-style-label="Judul Rincian Biaya"
                class="inline-block text-[12pt] font-bold underline<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'RINCIAN BIAYA PERJALANAN DINAS')) ?></h2>
        </div>

        <table class="mb-3 w-full border-collapse text-[9.5pt] leading-snug">
            <tbody>
                <tr>
                    <td class="w-[26%] py-0.5">Lampiran SPD Nomor</td>
                    <td class="w-[3%] py-0.5">:</td>
                    <td class="py-0.5 font-mono font-semibold">
                        <span data-field-key="nomor_spd_lampiran"
                              data-orig-value="<?= SecurityHelper::e($fOrig('nomor_spd_lampiran', '-')) ?>"
                              data-style-key="nomor_spd_lampiran"
                              data-style-label="Nomor SPD Lampiran"
                              class="inline-block<?= $fEdited('nomor_spd_lampiran') ?>"><?= SecurityHelper::e($fVal('nomor_spd_lampiran', '-')) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="py-0.5">Tanggal</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5">
                        <span data-field-key="tanggal_spd_lampiran"
                              data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_spd_lampiran', '-')) ?>"
                              data-style-key="tanggal_spd_lampiran"
                              data-style-label="Tanggal SPD Lampiran"
                              class="inline-block<?= $fEdited('tanggal_spd_lampiran') ?>"><?= SecurityHelper::e($fVal('tanggal_spd_lampiran', '-')) ?></span>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Rincian Biaya -->
        <table class="w-full border-collapse border border-black text-[9.5pt] leading-snug">
            <thead>
                <tr class="bg-slate-100 text-center font-bold">
                    <th class="w-[7%] border border-black px-2 py-2">No</th>
                    <th class="w-[45%] border border-black px-2 py-2">Perincian Biaya</th>
                    <th class="w-[22%] border border-black px-2 py-2">Jumlah</th>
                    <th class="w-[26%] border border-black px-2 py-2">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="border border-black px-2 py-2 text-center font-mono">1.</td>
                    <td class="border border-black px-2 py-2">Uang Harian</td>
                    <td class="border border-black px-2 py-2 text-right font-mono"><div data-field-key="rincian_uh_jml" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_uh_jml', 'Rp 0')) ?>" data-style-key="rincian_uh_jml" data-style-label="Jumlah Uang Harian" class="<?= trim($fEdited('rincian_uh_jml')) ?>"><?= SecurityHelper::e($fVal('rincian_uh_jml', 'Rp 0')) ?></div></td>
                    <td class="border border-black px-2 py-2"><div data-field-key="rincian_uh_ket" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_uh_ket', '-')) ?>" data-style-key="rincian_uh_ket" data-style-label="Ket Uang Harian" class="<?= trim($fEdited('rincian_uh_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_uh_ket', '-')) ?></div></td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-2 text-center font-mono">2.</td>
                    <td class="border border-black px-2 py-2">Biaya Penginapan</td>
                    <td class="border border-black px-2 py-2 text-right font-mono"><div data-field-key="rincian_penginapan_jml" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_penginapan_jml', 'Rp 0')) ?>" data-style-key="rincian_penginapan_jml" data-style-label="Jumlah Penginapan" class="<?= trim($fEdited('rincian_penginapan_jml')) ?>"><?= SecurityHelper::e($fVal('rincian_penginapan_jml', 'Rp 0')) ?></div></td>
                    <td class="border border-black px-2 py-2"><div data-field-key="rincian_penginapan_ket" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_penginapan_ket', '-')) ?>" data-style-key="rincian_penginapan_ket" data-style-label="Ket Penginapan" class="<?= trim($fEdited('rincian_penginapan_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_penginapan_ket', '-')) ?></div></td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-2 text-center font-mono">3.</td>
                    <td class="border border-black px-2 py-2">Biaya Transport</td>
                    <td class="border border-black px-2 py-2 text-right font-mono"><div data-field-key="rincian_transport_jml" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_transport_jml', 'Rp 0')) ?>" data-style-key="rincian_transport_jml" data-style-label="Jumlah Transport" class="<?= trim($fEdited('rincian_transport_jml')) ?>"><?= SecurityHelper::e($fVal('rincian_transport_jml', 'Rp 0')) ?></div></td>
                    <td class="border border-black px-2 py-2"><div data-field-key="rincian_transport_ket" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_transport_ket', '-')) ?>" data-style-key="rincian_transport_ket" data-style-label="Ket Transport" class="<?= trim($fEdited('rincian_transport_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_transport_ket', '-')) ?></div></td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-2 text-center font-mono">4.</td>
                    <td class="border border-black px-2 py-2">Biaya Lain-lain</td>
                    <td class="border border-black px-2 py-2 text-right font-mono"><div data-field-key="rincian_lain_jml" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_lain_jml', 'Rp 0')) ?>" data-style-key="rincian_lain_jml" data-style-label="Jumlah Biaya Lain" class="<?= trim($fEdited('rincian_lain_jml')) ?>"><?= SecurityHelper::e($fVal('rincian_lain_jml', 'Rp 0')) ?></div></td>
                    <td class="border border-black px-2 py-2"><div data-field-key="rincian_lain_ket" data-orig-value="<?= SecurityHelper::e($fOrig('rincian_lain_ket', '-')) ?>" data-style-key="rincian_lain_ket" data-style-label="Ket Biaya Lain" class="<?= trim($fEdited('rincian_lain_ket')) ?>"><?= SecurityHelper::e($fVal('rincian_lain_ket', '-')) ?></div></td>
                </tr>
                <tr class="bg-slate-50 font-bold">
                    <td colspan="2" class="border border-black px-2 py-2 text-right">JUMLAH</td>
                    <td class="border border-black px-2 py-2 text-right font-mono">
                        <div data-field-key="total_jumlah" data-orig-value="<?= SecurityHelper::e($fOrig('total_jumlah', 'Rp 0')) ?>" data-style-key="total_jumlah" data-style-label="Total Rincian" class="<?= trim($fEdited('total_jumlah')) ?>"><?= SecurityHelper::e($fVal('total_jumlah', 'Rp 0')) ?></div>
                    </td>
                    <td class="border border-black px-2 py-2"></td>
                </tr>
                <tr>
                    <td colspan="4" class="border border-black px-2 py-2">
                        <span class="font-semibold">Terbilang :</span>
                        <span data-field-key="terbilang" data-orig-value="<?= SecurityHelper::e($fOrig('terbilang', 'Nol rupiah')) ?>" data-style-key="terbilang" data-style-label="Terbilang" class="inline-block italic font-semibold<?= $fEdited('terbilang') ?>"><?= SecurityHelper::e($fVal('terbilang', 'Nol rupiah')) ?></span>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Dual TTD Bendahara & Penerima -->
        <div class="doc-no-break signature-block mt-6 grid grid-cols-2 gap-8 text-[9.2pt] leading-snug">
            <div class="text-center">
                <div>Telah dibayar sejumlah</div>
                <div data-field-key="dibayar_sejumlah" data-orig-value="<?= SecurityHelper::e($fOrig('dibayar_sejumlah', 'Rp 0')) ?>" data-style-key="dibayar_sejumlah" data-style-label="Dibayar Sejumlah" class="font-mono font-semibold<?= $fEdited('dibayar_sejumlah') ?>"><?= SecurityHelper::e($fVal('dibayar_sejumlah', 'Rp 0')) ?></div>
                <div class="mt-2 font-semibold">Bendahara Pengeluaran</div>
                <div class="h-14"></div>
                <div data-field-key="ttd_bendahara_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nama', '................................')) ?>" data-style-key="ttd_bendahara_nama" data-style-label="Nama Bendahara" class="font-bold underline<?= $fEdited('ttd_bendahara_nama') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nama', '................................')) ?></div>
                <div data-field-key="ttd_bendahara_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_bendahara_nip', 'NIP. ........................')) ?>" data-style-key="ttd_bendahara_nip" data-style-label="NIP Bendahara" class="font-mono text-[8.8pt]<?= $fEdited('ttd_bendahara_nip') ?>"><?= SecurityHelper::e($fVal('ttd_bendahara_nip', 'NIP. ........................')) ?></div>
            </div>
            <div class="text-center">
                <div data-field-key="kota_tanggal" data-orig-value="<?= SecurityHelper::e($fOrig('kota_tanggal', 'Kendari, -')) ?>" data-style-key="kota_tanggal" data-style-label="Kota dan Tanggal" class="<?= trim($fEdited('kota_tanggal')) ?>"><?= SecurityHelper::e($fVal('kota_tanggal', 'Kendari, -')) ?></div>
                <div>Telah menerima jumlah uang sebesar</div>
                <div data-field-key="diterima_sebesar" data-orig-value="<?= SecurityHelper::e($fOrig('diterima_sebesar', 'Rp 0')) ?>" data-style-key="diterima_sebesar" data-style-label="Diterima Sebesar" class="font-mono font-semibold<?= $fEdited('diterima_sebesar') ?>"><?= SecurityHelper::e($fVal('diterima_sebesar', 'Rp 0')) ?></div>
                <div class="mt-1 font-semibold">Yang Menerima</div>
                <div class="h-12"></div>
                <div data-field-key="peserta_<?= $pid ?>_nama" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nama", '-')) ?>" data-style-key="peserta_<?= $pid ?>_nama" data-style-label="Nama Penerima" class="font-bold underline<?= $fEdited("peserta_{$pid}_nama") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nama", '-')) ?></div>
                <div data-field-key="peserta_<?= $pid ?>_nip" data-orig-value="<?= SecurityHelper::e($fOrig("peserta_{$pid}_nip", 'NIP. -')) ?>" data-style-key="peserta_<?= $pid ?>_nip" data-style-label="NIP Penerima" class="font-mono text-[8.8pt]<?= $fEdited("peserta_{$pid}_nip") ?>"><?= SecurityHelper::e($fVal("peserta_{$pid}_nip", 'NIP. -')) ?></div>
            </div>
        </div>

        <!-- PERHITUNGAN SPD RAMPUNG -->
        <div class="doc-no-break mt-8 border-t-2 border-black pt-4">
            <div class="mb-3 text-center text-[10.5pt] font-bold underline">PERHITUNGAN SPD RAMPUNG</div>
            <table class="mb-4 w-full border-collapse text-[9.5pt]">
                <tbody>
                    <tr>
                        <td class="w-[46%] py-0.5">Ditetapkan sejumlah</td>
                        <td class="w-[4%] py-0.5">:</td>
                        <td class="py-0.5 font-mono font-semibold"><span data-field-key="rampung_ditetapkan" data-orig-value="<?= SecurityHelper::e($fOrig('rampung_ditetapkan', 'Rp 0')) ?>" data-style-key="rampung_ditetapkan" data-style-label="SPD Rampung Ditetapkan" class="inline-block<?= $fEdited('rampung_ditetapkan') ?>"><?= SecurityHelper::e($fVal('rampung_ditetapkan', 'Rp 0')) ?></span></td>
                    </tr>
                    <tr>
                        <td class="py-0.5">Yang telah dibayar semula</td>
                        <td class="py-0.5">:</td>
                        <td class="py-0.5 font-mono"><span data-field-key="rampung_semula" data-orig-value="<?= SecurityHelper::e($fOrig('rampung_semula', 'Rp 0')) ?>" data-style-key="rampung_semula" data-style-label="SPD Rampung Semula" class="inline-block<?= $fEdited('rampung_semula') ?>"><?= SecurityHelper::e($fVal('rampung_semula', 'Rp 0')) ?></span></td>
                    </tr>
                    <tr>
                        <td class="py-0.5 font-bold">Sisa kurang / lebih</td>
                        <td class="py-0.5">:</td>
                        <td class="py-0.5 font-mono font-bold"><span data-field-key="rampung_sisa" data-orig-value="<?= SecurityHelper::e($fOrig('rampung_sisa', 'Rp 0')) ?>" data-style-key="rampung_sisa" data-style-label="SPD Rampung Sisa" class="inline-block<?= $fEdited('rampung_sisa') ?>"><?= SecurityHelper::e($fVal('rampung_sisa', 'Rp 0')) ?></span></td>
                    </tr>
                </tbody>
            </table>

            <div class="signature-block flex justify-end">
                <div class="w-[290px] text-center text-[9.2pt] leading-snug">
                    <div>An. Kuasa Pengguna Anggaran</div>
                    <div class="font-semibold">Pejabat Pembuat Komitmen</div>
                    <div class="h-14"></div>
                    <div data-field-key="ttd_ppk_nama" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>" data-style-key="ttd_ppk_nama" data-style-label="Nama PPK Rampung" class="font-bold underline<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                    <div data-field-key="ttd_ppk_nip" data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>" data-style-key="ttd_ppk_nip" data-style-label="NIP PPK Rampung" class="font-mono text-[8.8pt]<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
                </div>
            </div>
        </div>
    </article>
<?php endif; ?>
