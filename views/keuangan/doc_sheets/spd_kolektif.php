<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_spd_kolektif' (ref. IMG_4815).
 * Ejaan baku "Pertolongan" (tanpa typo "Pertongan").
 * Poin 8 Pengikut: grid 2 kolom bernomor 1..N menggunakan id_peserta-based keys.
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$pesertaAll = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo');

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';

$totalPeserta = count($pesertaAll);
$perCol = max(6, (int) ceil($totalPeserta / 2));
$leftSlots = array_slice($pesertaAll, 0, $perCol);
$rightSlots = array_slice($pesertaAll, $perCol, $perCol);
?>
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="SPD Kolektif">

    <!-- Header ala IMG_4815: Logo + Instansi kiri, Nomor & Tanggal (Sprin) kanan -->
    <div class="mb-2.5 flex items-start justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <img src="<?= SecurityHelper::e($logoUrl) ?>"
                 alt="Logo Basarnas"
                 class="h-12 w-12 shrink-0 object-contain"
                 onerror="this.style.display='none';">
            <div class="leading-tight">
                <div data-field-key="header_instansi"
                     data-orig-value="<?= SecurityHelper::e($fOrig('header_instansi', 'Badan Nasional Pencarian dan Pertolongan')) ?>"
                     data-style-key="header_instansi"
                     data-style-label="Nama Instansi"
                     class="text-[9.5pt] font-bold<?= $fEdited('header_instansi') ?>"><?= SecurityHelper::e($fVal('header_instansi', 'Badan Nasional Pencarian dan Pertolongan')) ?></div>
                <div data-field-key="header_unit"
                     data-orig-value="<?= SecurityHelper::e($fOrig('header_unit', 'Kantor Pencarian dan Pertolongan Kendari')) ?>"
                     data-style-key="header_unit"
                     data-style-label="Nama Unit Kerja"
                     class="text-[8.8pt] font-semibold<?= $fEdited('header_unit') ?>"><?= SecurityHelper::e($fVal('header_unit', 'Kantor Pencarian dan Pertolongan Kendari')) ?></div>
            </div>
        </div>

        <table class="w-[285px] shrink-0 border-collapse text-[8pt] leading-tight">
            <tbody>
                <tr>
                    <td class="w-[52px] whitespace-nowrap py-0.5 align-top">Nomor</td>
                    <td class="w-[10px] py-0.5 align-top">:</td>
                    <td class="py-0.5 font-semibold align-top">
                        <div data-field-key="nomor_dokumen"
                             data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', '-')) ?>"
                             data-style-key="nomor_dokumen"
                             data-style-label="Nomor Sprin / SPD"
                             class="break-words<?= $fEdited('nomor_dokumen') ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', '-')) ?></div>
                    </td>
                </tr>
                <tr>
                    <td class="whitespace-nowrap py-0.5 align-top">Tanggal</td>
                    <td class="py-0.5 align-top">:</td>
                    <td class="py-0.5 align-top">
                        <div data-field-key="tanggal_dokumen"
                             data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_dokumen', '-')) ?>"
                             data-style-key="tanggal_dokumen"
                             data-style-label="Tanggal Sprin / SPD"
                             class="break-words<?= $fEdited('tanggal_dokumen') ?>"><?= SecurityHelper::e($fVal('tanggal_dokumen', '-')) ?></div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Judul SPD -->
    <div class="mb-2 text-center">
        <h2 data-field-key="title"
            data-orig-value="<?= SecurityHelper::e($fOrig('title', 'SURAT PERJALANAN DINAS (SPD)')) ?>"
            data-style-key="title"
            data-style-label="Judul SPD"
            class="inline-block text-[10.5pt] font-bold tracking-wide<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'SURAT PERJALANAN DINAS (SPD)')) ?></h2>
    </div>

    <!-- Tabel 10 Baris SPD Kolektif -->
    <table class="w-full border-collapse border border-black text-[7.6pt] leading-tight">
        <tbody>
            <!-- 1 -->
            <tr class="align-top">
                <td class="w-[4%] border border-black px-2 py-1 text-center font-semibold">1.</td>
                <td class="w-[33%] border border-black px-2 py-1">Pejabat Pembuat Komitmen</td>
                <td colspan="2" class="w-[63%] border border-black px-2 py-1">
                    <div data-field-key="ppk_label"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ppk_label', 'Pejabat Pembuat Komitmen')) ?>"
                         data-style-key="ppk_label"
                         data-style-label="Pejabat Pembuat Komitmen"
                         class="<?= trim($fEdited('ppk_label')) ?>"><?= SecurityHelper::e($fVal('ppk_label', 'Pejabat Pembuat Komitmen')) ?></div>
                </td>
            </tr>
            <!-- 2 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1 text-center font-semibold">2.</td>
                <td class="border border-black px-2 py-1">Nama/NIP pegawai yang melaksanakan perjalanan dinas</td>
                <td colspan="2" class="border border-black px-2 py-1 font-semibold">
                    <div data-field-key="pegawai_nama_nip"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pegawai_nama_nip', '-')) ?>"
                         data-style-key="pegawai_nama_nip"
                         data-style-label="Nama/NIP Pegawai"
                         class="<?= trim($fEdited('pegawai_nama_nip')) ?>"><?= SecurityHelper::e($fVal('pegawai_nama_nip', '-')) ?></div>
                </td>
            </tr>
            <!-- 3 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="3" class="border border-black px-2 py-1 text-center align-top font-semibold">3.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">a.</span><span>Pangkat dan golongan</span></div>
                </td>
                <td colspan="2" class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">a.</span>
                        <span data-field-key="pangkat_golongan" data-orig-value="<?= SecurityHelper::e($fOrig('pangkat_golongan', '-')) ?>" data-style-key="pangkat_golongan" data-style-label="Pangkat/Golongan" class="min-w-0 flex-1<?= $fEdited('pangkat_golongan') ?>"><?= SecurityHelper::e($fVal('pangkat_golongan', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">b.</span><span>Jabatan / Instansi</span></div>
                </td>
                <td colspan="2" class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">b.</span>
                        <span data-field-key="jabatan_instansi" data-orig-value="<?= SecurityHelper::e($fOrig('jabatan_instansi', '-')) ?>" data-style-key="jabatan_instansi" data-style-label="Jabatan/Instansi" class="min-w-0 flex-1<?= $fEdited('jabatan_instansi') ?>"><?= SecurityHelper::e($fVal('jabatan_instansi', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">c.</span><span>Tingkat Biaya perjalanan dinas</span></div>
                </td>
                <td colspan="2" class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">c.</span>
                        <span data-field-key="tingkat_biaya" data-orig-value="<?= SecurityHelper::e($fOrig('tingkat_biaya', 'C')) ?>" data-style-key="tingkat_biaya" data-style-label="Tingkat Biaya" class="min-w-0 flex-1<?= $fEdited('tingkat_biaya') ?>"><?= SecurityHelper::e($fVal('tingkat_biaya', 'C')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 4 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1 text-center align-top font-semibold">4.</td>
                <td class="border border-black px-2 py-1 align-top">Maksud perjalanan dinas</td>
                <td colspan="2" class="border border-black px-2 py-1 align-top">
                    <div data-field-key="maksud_perjalanan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('maksud_perjalanan', '-')) ?>"
                         data-style-key="maksud_perjalanan"
                         data-style-label="Maksud Perjalanan Dinas"
                         class="whitespace-pre-wrap<?= $fEdited('maksud_perjalanan') ?>"><?= SecurityHelper::e($fVal('maksud_perjalanan', '-')) ?></div>
                </td>
            </tr>
            <!-- 5 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1 text-center font-semibold">5.</td>
                <td class="border border-black px-2 py-1">Alat angkutan yang dipergunakan</td>
                <td colspan="2" class="border border-black px-2 py-1">
                    <div data-field-key="alat_angkutan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('alat_angkutan', '-')) ?>"
                         data-style-key="alat_angkutan"
                         data-style-label="Alat Angkutan"
                         class="<?= trim($fEdited('alat_angkutan')) ?>"><?= SecurityHelper::e($fVal('alat_angkutan', '-')) ?></div>
                </td>
            </tr>
            <!-- 6 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="2" class="border border-black px-2 py-1 text-center align-top font-semibold">6.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">a.</span><span>Tempat berangkat</span></div>
                </td>
                <td colspan="2" class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">a.</span>
                        <span data-field-key="tempat_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig('tempat_berangkat', '-')) ?>" data-style-key="tempat_berangkat" data-style-label="Tempat Berangkat" class="min-w-0 flex-1<?= $fEdited('tempat_berangkat') ?>"><?= SecurityHelper::e($fVal('tempat_berangkat', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">b.</span><span>Tempat Tujuan</span></div>
                </td>
                <td colspan="2" class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">b.</span>
                        <span data-field-key="tempat_tujuan" data-orig-value="<?= SecurityHelper::e($fOrig('tempat_tujuan', '-')) ?>" data-style-key="tempat_tujuan" data-style-label="Tempat Tujuan" class="min-w-0 flex-1<?= $fEdited('tempat_tujuan') ?>"><?= SecurityHelper::e($fVal('tempat_tujuan', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 7 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="3" class="border border-black px-2 py-1 text-center align-top font-semibold">7.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">a.</span><span>Lamanya Perjalanan Dinas</span></div>
                </td>
                <td colspan="2" class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">a.</span>
                        <span data-field-key="lama_hari" data-orig-value="<?= SecurityHelper::e($fOrig('lama_hari', '-')) ?>" data-style-key="lama_hari" data-style-label="Lamanya Perjalanan" class="min-w-0 flex-1<?= $fEdited('lama_hari') ?>"><?= SecurityHelper::e($fVal('lama_hari', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">b.</span><span>Tanggal berangkat</span></div>
                </td>
                <td colspan="2" class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">b.</span>
                        <span data-field-key="tgl_berangkat" data-orig-value="<?= SecurityHelper::e($fOrig('tgl_berangkat', '-')) ?>" data-style-key="tgl_berangkat" data-style-label="Tanggal Berangkat" class="min-w-0 flex-1<?= $fEdited('tgl_berangkat') ?>"><?= SecurityHelper::e($fVal('tgl_berangkat', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5"><span class="w-3.5 shrink-0">c.</span><span>Tanggal harus kembali/tiba di tempat baru *)</span></div>
                </td>
                <td colspan="2" class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">c.</span>
                        <span data-field-key="tgl_kembali" data-orig-value="<?= SecurityHelper::e($fOrig('tgl_kembali', '-')) ?>" data-style-key="tgl_kembali" data-style-label="Tanggal Kembali" class="min-w-0 flex-1<?= $fEdited('tgl_kembali') ?>"><?= SecurityHelper::e($fVal('tgl_kembali', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 8. Pengikut — Grid 2 Kolom bernomor 1..N (id_peserta-based keys) -->
            <tr>
                <td class="border border-black px-2 py-1 text-center align-top font-semibold">8.</td>
                <td colspan="3" class="border border-black p-0">
                    <div class="border-b border-black px-2 py-1 font-semibold">Pengikut : Nama &nbsp;|&nbsp; Tanggal Lahir &nbsp;|&nbsp; Keterangan</div>
                    <div class="grid grid-cols-2 divide-x divide-black">
                        <!-- Kolom Kiri (1..$perCol) -->
                        <table class="w-full table-fixed border-collapse text-[6.8pt] leading-tight">
                            <thead>
                                <tr class="text-center font-semibold">
                                    <th class="w-[9%] border-b border-r border-black px-0.5 py-0.5">No</th>
                                    <th class="w-[41%] border-b border-r border-black px-1 py-0.5 text-left">Nama</th>
                                    <th class="w-[25%] border-b border-r border-black px-0.5 py-0.5">Tgl Lahir</th>
                                    <th class="w-[25%] border-b border-black px-1 py-0.5 text-left">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 0; $i < $perCol; $i++): ?>
                                    <?php $rowP = $leftSlots[$i] ?? null; ?>
                                    <tr class="align-top">
                                        <td class="border-b border-r border-black px-1 py-0.5 text-center font-mono"><?= $i + 1 ?></td>
                                        <?php if ($rowP !== null): ?>
                                            <?php
                                            $pid = (int) ($rowP['id_peserta'] ?? 0);
                                            $kn = "peserta_{$pid}_nama";
                                            $kt = "peserta_{$pid}_tgl_lahir";
                                            $kk = "peserta_{$pid}_keterangan";
                                            ?>
                                            <td class="border-b border-r border-black px-1.5 py-0.5">
                                                <div data-field-key="<?= SecurityHelper::e($kn) ?>"
                                                     data-orig-value="<?= SecurityHelper::e($fOrig($kn, '-')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($kn) ?>"
                                                     data-style-label="Pengikut <?= $i + 1 ?> Nama"
                                                     class="<?= trim($fEdited($kn)) ?>"><?= SecurityHelper::e($fVal($kn, '-')) ?></div>
                                            </td>
                                            <td class="border-b border-r border-black px-1 py-0.5 text-center">
                                                <div data-field-key="<?= SecurityHelper::e($kt) ?>"
                                                     data-orig-value="<?= SecurityHelper::e($fOrig($kt, '-')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($kt) ?>"
                                                     data-style-label="Pengikut <?= $i + 1 ?> Tgl Lahir"
                                                     class="<?= trim($fEdited($kt)) ?>"><?= SecurityHelper::e($fVal($kt, '-')) ?></div>
                                            </td>
                                            <td class="border-b border-black px-1.5 py-0.5">
                                                <div data-field-key="<?= SecurityHelper::e($kk) ?>"
                                                     data-orig-value="<?= SecurityHelper::e($fOrig($kk, '-')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($kk) ?>"
                                                     data-style-label="Pengikut <?= $i + 1 ?> Keterangan"
                                                     class="<?= trim($fEdited($kk)) ?>"><?= SecurityHelper::e($fVal($kk, '-')) ?></div>
                                            </td>
                                        <?php else: ?>
                                            <td class="border-b border-r border-black px-1.5 py-0.5">&nbsp;</td>
                                            <td class="border-b border-r border-black px-1 py-0.5">&nbsp;</td>
                                            <td class="border-b border-black px-1.5 py-0.5">&nbsp;</td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>

                        <!-- Kolom Kanan ($perCol+1 .. $perCol*2) -->
                        <table class="w-full table-fixed border-collapse text-[6.8pt] leading-tight">
                            <thead>
                                <tr class="text-center font-semibold">
                                    <th class="w-[9%] border-b border-r border-black px-0.5 py-0.5">No</th>
                                    <th class="w-[41%] border-b border-r border-black px-1 py-0.5 text-left">Nama</th>
                                    <th class="w-[25%] border-b border-r border-black px-0.5 py-0.5">Tgl Lahir</th>
                                    <th class="w-[25%] border-b border-black px-1 py-0.5 text-left">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 0; $i < $perCol; $i++): ?>
                                    <?php $rowP = $rightSlots[$i] ?? null; $num = $perCol + $i + 1; ?>
                                    <tr class="align-top">
                                        <td class="border-b border-r border-black px-1 py-0.5 text-center font-mono"><?= $num ?></td>
                                        <?php if ($rowP !== null): ?>
                                            <?php
                                            $pid = (int) ($rowP['id_peserta'] ?? 0);
                                            $kn = "peserta_{$pid}_nama";
                                            $kt = "peserta_{$pid}_tgl_lahir";
                                            $kk = "peserta_{$pid}_keterangan";
                                            ?>
                                            <td class="border-b border-r border-black px-1.5 py-0.5">
                                                <div data-field-key="<?= SecurityHelper::e($kn) ?>"
                                                     data-orig-value="<?= SecurityHelper::e($fOrig($kn, '-')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($kn) ?>"
                                                     data-style-label="Pengikut <?= $num ?> Nama"
                                                     class="<?= trim($fEdited($kn)) ?>"><?= SecurityHelper::e($fVal($kn, '-')) ?></div>
                                            </td>
                                            <td class="border-b border-r border-black px-1 py-0.5 text-center">
                                                <div data-field-key="<?= SecurityHelper::e($kt) ?>"
                                                     data-orig-value="<?= SecurityHelper::e($fOrig($kt, '-')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($kt) ?>"
                                                     data-style-label="Pengikut <?= $num ?> Tgl Lahir"
                                                     class="<?= trim($fEdited($kt)) ?>"><?= SecurityHelper::e($fVal($kt, '-')) ?></div>
                                            </td>
                                            <td class="border-b border-black px-1.5 py-0.5">
                                                <div data-field-key="<?= SecurityHelper::e($kk) ?>"
                                                     data-orig-value="<?= SecurityHelper::e($fOrig($kk, '-')) ?>"
                                                     data-style-key="<?= SecurityHelper::e($kk) ?>"
                                                     data-style-label="Pengikut <?= $num ?> Keterangan"
                                                     class="<?= trim($fEdited($kk)) ?>"><?= SecurityHelper::e($fVal($kk, '-')) ?></div>
                                            </td>
                                        <?php else: ?>
                                            <td class="border-b border-r border-black px-1.5 py-0.5">&nbsp;</td>
                                            <td class="border-b border-r border-black px-1 py-0.5">&nbsp;</td>
                                            <td class="border-b border-black px-1.5 py-0.5">&nbsp;</td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
            <!-- 9 (aligned sub-rows with rowspan) -->
            <tr class="align-top">
                <td rowspan="3" class="border border-black px-2 py-1 text-center align-top font-semibold">9.</td>
                <td class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">Pembebanan Anggaran:</td>
                <td colspan="2" class="border-x border-b-0 border-t border-black px-2 pb-0.5 pt-1">&nbsp;</td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5 pl-3"><span class="w-3.5 shrink-0">a.</span><span>Instansi</span></div>
                </td>
                <td colspan="2" class="border-x border-y-0 border-black px-2 py-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">a.</span>
                        <span data-field-key="anggaran_instansi" data-orig-value="<?= SecurityHelper::e($fOrig('anggaran_instansi', '-')) ?>" data-style-key="anggaran_instansi" data-style-label="Instansi Anggaran" class="min-w-0 flex-1<?= $fEdited('anggaran_instansi') ?>"><?= SecurityHelper::e($fVal('anggaran_instansi', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <tr class="align-top">
                <td class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5 pl-3"><span class="w-3.5 shrink-0">b.</span><span>Akun</span></div>
                </td>
                <td colspan="2" class="border-x border-b border-t-0 border-black px-2 pb-1 pt-0.5">
                    <div class="flex items-start gap-1.5">
                        <span class="w-3.5 shrink-0">b.</span>
                        <span data-field-key="anggaran_akun" data-orig-value="<?= SecurityHelper::e($fOrig('anggaran_akun', '-')) ?>" data-style-key="anggaran_akun" data-style-label="Akun/MAK" class="min-w-0 flex-1 font-mono<?= $fEdited('anggaran_akun') ?>"><?= SecurityHelper::e($fVal('anggaran_akun', '-')) ?></span>
                    </div>
                </td>
            </tr>
            <!-- 10 -->
            <tr class="align-top">
                <td class="border border-black px-2 py-1 text-center align-top font-semibold">10.</td>
                <td class="border border-black px-2 py-1 align-top">Keterangan lain-lain</td>
                <td colspan="2" class="border border-black px-2 py-1 align-top">
                    <div data-field-key="keterangan_lain"
                         data-orig-value="<?= SecurityHelper::e($fOrig('keterangan_lain', '-')) ?>"
                         data-style-key="keterangan_lain"
                         data-style-label="Keterangan Lain-Lain"
                         class="whitespace-pre-wrap<?= $fEdited('keterangan_lain') ?>"><?= SecurityHelper::e($fVal('keterangan_lain', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Tanda Tangan PPK (bawah kanan, teks rata kiri) -->
    <div class="doc-no-break signature-block mt-4 flex justify-end">
        <div class="w-[280px] text-left text-[8pt] leading-snug">
            <table class="mb-1.5 w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[90px] whitespace-nowrap align-top">Dikeluarkan di</td>
                        <td class="w-[10px] align-top">:</td>
                        <td class="align-top">
                            <div data-field-key="dikeluarkan_di"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('dikeluarkan_di', 'Kendari')) ?>"
                                 data-style-key="dikeluarkan_di"
                                 data-style-label="Dikeluarkan di"
                                 class="<?= trim($fEdited('dikeluarkan_di')) ?>"><?= SecurityHelper::e($fVal('dikeluarkan_di', 'Kendari')) ?></div>
                        </td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap align-top">Tanggal</td>
                        <td class="align-top">:</td>
                        <td class="align-top">
                            <div data-field-key="tanggal_dikeluarkan"
                                 data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_dikeluarkan', '-')) ?>"
                                 data-style-key="tanggal_dikeluarkan"
                                 data-style-label="Tanggal SPD"
                                 class="<?= trim($fEdited('tanggal_dikeluarkan')) ?>"><?= SecurityHelper::e($fVal('tanggal_dikeluarkan', '-')) ?></div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="text-left">
                <div data-field-key="ttd_ppk_jabatan"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?>"
                     data-style-key="ttd_ppk_jabatan"
                     data-style-label="Jabatan PPK"
                     class="font-semibold<?= $fEdited('ttd_ppk_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_jabatan', 'Pejabat Pembuat Komitmen')) ?></div>
                <div data-field-key="ttd_ppk_unit"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_unit', 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?>"
                     data-style-key="ttd_ppk_unit"
                     data-style-label="Unit Kerja PPK"
                     class="<?= trim($fEdited('ttd_ppk_unit')) ?>"><?= SecurityHelper::e($fVal('ttd_ppk_unit', 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?></div>
                <div class="h-12"></div>
                <div data-field-key="ttd_ppk_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nama', '................................')) ?>"
                     data-style-key="ttd_ppk_nama"
                     data-style-label="Nama PPK"
                     class="mb-1 inline-block border-b border-black pb-0.5 font-bold leading-tight<?= $fEdited('ttd_ppk_nama') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nama', '................................')) ?></div>
                <div data-field-key="ttd_ppk_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_ppk_nip', 'NIP. ........................')) ?>"
                     data-style-key="ttd_ppk_nip"
                     data-style-label="NIP PPK"
                     class="text-[7.8pt] leading-tight<?= $fEdited('ttd_ppk_nip') ?>"><?= SecurityHelper::e($fVal('ttd_ppk_nip', 'NIP. ........................')) ?></div>
            </div>
        </div>
    </div>
</article>
