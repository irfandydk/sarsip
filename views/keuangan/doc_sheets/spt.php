<?php
declare(strict_types=1);

/**
 * Word-Canvas template for doc_type='sppd_spt' (Surat Perintah Tugas / SPT).
 * NO CSS uppercase on any editable [data-field-key] element.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$pesertaAll = is_array($extra['peserta'] ?? null) ? $extra['peserta'] : [];
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop');
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo');

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';
$tembusanVal = trim($fVal('tembusan', ''));
?>
<article class="doc-canvas-sheet page-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="Surat Perintah Tugas (SPT)">

    <!-- Kop Instansi -->
    <header class="mb-4 border-b-[3px] border-black pb-2">
        <img src="<?= SecurityHelper::e($kopUrl) ?>"
             alt="Kop Surat"
             class="mx-auto max-h-24 w-full object-contain"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
        <div class="hidden flex items-center gap-4">
            <img src="<?= SecurityHelper::e($logoUrl) ?>"
                 alt="Logo Basarnas"
                 class="h-16 w-16 shrink-0 object-contain"
                 onerror="this.style.display='none';">
            <div class="flex-1 text-center leading-tight">
                <div class="text-[12pt] font-bold">
                    <?= SecurityHelper::e(mb_strtoupper((string) ($meta['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'UTF-8')) ?>
                </div>
                <div class="text-[11pt] font-bold">
                    <?= SecurityHelper::e(mb_strtoupper((string) ($meta['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI'), 'UTF-8')) ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Judul & Nomor -->
    <div class="mb-5 text-center leading-snug">
        <div class="text-[12.5pt] font-bold underline tracking-wide">
            <span data-field-key="title"
                  data-orig-value="<?= SecurityHelper::e($fOrig('title', 'SURAT PERINTAH')) ?>"
                  data-style-key="title"
                  data-style-label="Judul SPT"
                  class="inline-block<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'SURAT PERINTAH')) ?></span>
        </div>
        <div class="mt-1 text-[10.5pt]">
            NOMOR :
            <span data-field-key="nomor_dokumen"
                  data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', '-')) ?>"
                  data-style-key="nomor_dokumen"
                  data-style-label="Nomor SPT"
                  class="inline-block font-mono font-semibold<?= $fEdited('nomor_dokumen') ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', '-')) ?></span>
        </div>
    </div>

    <!-- Dasar -->
    <table class="mb-4 w-full border-collapse text-[10pt] leading-relaxed">
        <tbody>
            <tr class="align-top">
                <td class="w-[15%] py-1 font-semibold">Dasar</td>
                <td class="w-[3%] py-1 text-center">:</td>
                <td class="w-[82%] py-1">
                    <div data-field-key="dasar"
                         data-orig-value="<?= SecurityHelper::e($fOrig('dasar', '-')) ?>"
                         data-style-key="dasar"
                         data-style-label="Dasar SPT"
                         class="whitespace-pre-wrap text-justify<?= $fEdited('dasar') ?>"><?= SecurityHelper::e($fVal('dasar', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- MEMERINTAHKAN -->
    <div class="mb-3 text-center text-[10.5pt] font-bold tracking-wider">MEMERINTAHKAN :</div>

    <!-- Kepada -->
    <table class="mb-4 w-full border-collapse text-[10pt] leading-snug">
        <tbody>
            <tr class="align-top">
                <td class="w-[15%] py-1 font-semibold">Kepada</td>
                <td class="w-[3%] py-1 text-center">:</td>
                <td class="w-[82%] py-1">
                    <table class="w-full border-collapse text-[9.5pt]">
                        <tbody>
                            <?php if ($pesertaAll === []): ?>
                                <tr><td class="py-1 italic">-</td></tr>
                            <?php else: ?>
                                <?php foreach ($pesertaAll as $idx => $p): ?>
                                    <?php
                                    $pid = (int) ($p['id_peserta'] ?? 0);
                                    $kNama = "peserta_{$pid}_nama";
                                    $kNip = "peserta_{$pid}_nip";
                                    $kPangkat = "peserta_{$pid}_pangkat";
                                    $kJabatan = "peserta_{$pid}_jabatan";
                                    ?>
                                    <tr class="doc-no-break align-top">
                                        <td class="w-[6%] py-0.5 font-semibold"><?= $idx + 1 ?>.</td>
                                        <td class="w-[24%] py-0.5">Nama</td>
                                        <td class="w-[3%] py-0.5">:</td>
                                        <td class="w-[67%] py-0.5 font-semibold">
                                            <span data-field-key="<?= SecurityHelper::e($kNama) ?>"
                                                  data-orig-value="<?= SecurityHelper::e($fOrig($kNama, '-')) ?>"
                                                  data-style-key="<?= SecurityHelper::e($kNama) ?>"
                                                  data-style-label="Nama Peserta <?= $idx + 1 ?>"
                                                  class="inline-block<?= $fEdited($kNama) ?>"><?= SecurityHelper::e($fVal($kNama, '-')) ?></span>
                                        </td>
                                    </tr>
                                    <tr class="doc-no-break align-top">
                                        <td></td>
                                        <td class="py-0.5">NIP</td>
                                        <td class="py-0.5">:</td>
                                        <td class="py-0.5 font-mono text-[9pt]">
                                            <span data-field-key="<?= SecurityHelper::e($kNip) ?>"
                                                  data-orig-value="<?= SecurityHelper::e($fOrig($kNip, '-')) ?>"
                                                  data-style-key="<?= SecurityHelper::e($kNip) ?>"
                                                  data-style-label="NIP Peserta <?= $idx + 1 ?>"
                                                  class="inline-block<?= $fEdited($kNip) ?>"><?= SecurityHelper::e($fVal($kNip, '-')) ?></span>
                                        </td>
                                    </tr>
                                    <tr class="doc-no-break align-top">
                                        <td></td>
                                        <td class="py-0.5">Pangkat / Golongan</td>
                                        <td class="py-0.5">:</td>
                                        <td class="py-0.5">
                                            <span data-field-key="<?= SecurityHelper::e($kPangkat) ?>"
                                                  data-orig-value="<?= SecurityHelper::e($fOrig($kPangkat, '-')) ?>"
                                                  data-style-key="<?= SecurityHelper::e($kPangkat) ?>"
                                                  data-style-label="Pangkat Peserta <?= $idx + 1 ?>"
                                                  class="inline-block<?= $fEdited($kPangkat) ?>"><?= SecurityHelper::e($fVal($kPangkat, '-')) ?></span>
                                        </td>
                                    </tr>
                                    <tr class="doc-no-break align-top">
                                        <td class="pb-2"></td>
                                        <td class="pb-2 py-0.5">Jabatan</td>
                                        <td class="pb-2 py-0.5">:</td>
                                        <td class="pb-2 py-0.5">
                                            <span data-field-key="<?= SecurityHelper::e($kJabatan) ?>"
                                                  data-orig-value="<?= SecurityHelper::e($fOrig($kJabatan, '-')) ?>"
                                                  data-style-key="<?= SecurityHelper::e($kJabatan) ?>"
                                                  data-style-label="Jabatan Peserta <?= $idx + 1 ?>"
                                                  class="inline-block<?= $fEdited($kJabatan) ?>"><?= SecurityHelper::e($fVal($kJabatan, '-')) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Untuk -->
    <table class="doc-no-break mb-6 w-full border-collapse text-[10pt] leading-relaxed">
        <tbody>
            <tr class="align-top">
                <td class="w-[15%] py-1 font-semibold">Untuk</td>
                <td class="w-[3%] py-1 text-center">:</td>
                <td class="w-[82%] py-1">
                    <div data-field-key="untuk"
                         data-orig-value="<?= SecurityHelper::e($fOrig('untuk', '-')) ?>"
                         data-style-key="untuk"
                         data-style-label="Uraian Tugas (Untuk)"
                         class="whitespace-pre-wrap text-justify<?= $fEdited('untuk') ?>"><?= SecurityHelper::e($fVal('untuk', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Tanda Tangan Pimpinan -->
    <div class="doc-no-break signature-block mt-8 flex justify-end">
        <div class="w-[290px] text-[10pt] leading-snug">
            <table class="mb-2 w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[42%]">Dikeluarkan di</td>
                        <td class="w-[6%]">:</td>
                        <td>
                            <span data-field-key="dikeluarkan_di"
                                  data-orig-value="<?= SecurityHelper::e($fOrig('dikeluarkan_di', 'Kendari')) ?>"
                                  data-style-key="dikeluarkan_di"
                                  data-style-label="Tempat Dikeluarkan"
                                  class="inline-block<?= $fEdited('dikeluarkan_di') ?>"><?= SecurityHelper::e($fVal('dikeluarkan_di', 'Kendari')) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td>Pada tanggal</td>
                        <td>:</td>
                        <td>
                            <span data-field-key="tanggal_dikeluarkan"
                                  data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_dikeluarkan', '-')) ?>"
                                  data-style-key="tanggal_dikeluarkan"
                                  data-style-label="Tanggal Dikeluarkan"
                                  class="inline-block<?= $fEdited('tanggal_dikeluarkan') ?>"><?= SecurityHelper::e($fVal('tanggal_dikeluarkan', '-')) ?></span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="border-t border-black pt-2 text-center">
                <div data-field-key="ttd_spt_jabatan"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_spt_jabatan', 'Kepala Kantor')) ?>"
                     data-style-key="ttd_spt_jabatan"
                     data-style-label="Jabatan Penandatangan SPT"
                     class="font-semibold<?= $fEdited('ttd_spt_jabatan') ?>"><?= SecurityHelper::e($fVal('ttd_spt_jabatan', 'Kepala Kantor')) ?></div>
                <div class="h-16"></div>
                <div data-field-key="ttd_spt_nama"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_spt_nama', '................................')) ?>"
                     data-style-key="ttd_spt_nama"
                     data-style-label="Nama Penandatangan SPT"
                     class="font-bold underline<?= $fEdited('ttd_spt_nama') ?>"><?= SecurityHelper::e($fVal('ttd_spt_nama', '................................')) ?></div>
                <div data-field-key="ttd_spt_nip"
                     data-orig-value="<?= SecurityHelper::e($fOrig('ttd_spt_nip', 'NIP. ........................')) ?>"
                     data-style-key="ttd_spt_nip"
                     data-style-label="NIP Penandatangan SPT"
                     class="font-mono text-[9.5pt]<?= $fEdited('ttd_spt_nip') ?>"><?= SecurityHelper::e($fVal('ttd_spt_nip', 'NIP. ........................')) ?></div>
            </div>
        </div>
    </div>

    <!-- Tembusan (Opsional) -->
    <?php if ($tembusanVal !== ''): ?>
        <div class="doc-no-break mt-8 text-[9.5pt] leading-snug">
            <div class="font-semibold underline">Tembusan :</div>
            <div data-field-key="tembusan"
                 data-orig-value="<?= SecurityHelper::e($fOrig('tembusan', '')) ?>"
                 data-style-key="tembusan"
                 data-style-label="Tembusan SPT"
                 class="mt-1 whitespace-pre-wrap<?= $fEdited('tembusan') ?>"><?= SecurityHelper::e($tembusanVal) ?></div>
        </div>
    <?php endif; ?>
</article>
