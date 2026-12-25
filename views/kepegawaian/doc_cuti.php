<?php
declare(strict_types=1);

/**
 * Single-source Word-Canvas renderer partial for doc_type='cuti'.
 * Mirrors legacy views/cetak_cuti.php Blocks I–VIII + Catatan footer.
 * IMPORTANT: No CSS `uppercase` class on any editable `[data-field-key]` element
 * so innerText always matches data-orig-value cleanly.
 *
 * @var array<string, mixed> $doc
 * @var string|null          $mode
 */

$meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
$fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
$extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
$jenisList = is_array($extra['jenis_list'] ?? null) ? $extra['jenis_list'] : [];
if ($jenisList === []) {
    $jenisList = [
        ['id_jenis' => 1, 'nama_jenis' => 'Cuti Tahunan'],
        ['id_jenis' => 2, 'nama_jenis' => 'Cuti Besar'],
        ['id_jenis' => 3, 'nama_jenis' => 'Cuti Sakit'],
        ['id_jenis' => 4, 'nama_jenis' => 'Cuti Melahirkan'],
        ['id_jenis' => 5, 'nama_jenis' => 'Cuti Karena Alasan Penting'],
        ['id_jenis' => 6, 'nama_jenis' => 'Cuti Bersama'],
    ];
}
$selectedJenisId = (int) ($meta['selected_jenis_id'] ?? 0);
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop');
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo');

$fVal = static fn (string $k, string $default = ''): string => DocumentCanvasService::fieldValue($doc, $k, $default);
$fOrig = static fn (string $k, string $default = ''): string => array_key_exists($k, $fields) ? (string) $fields[$k] : $default;
$fEdited = static fn (string $k): string => DocumentCanvasService::isFieldEdited($doc, $k) ? ' doc-canvas-edited' : '';
?>
<article class="doc-canvas-sheet"
         data-pdf-orientation="portrait"
         data-pdf-header="Formulir Cuti (SIC)">

    <!-- Kop Instansi -->
    <header class="mb-3 border-b-[3px] border-black pb-2">
        <img src="<?= SecurityHelper::e($kopUrl) ?>"
             alt="Kop Surat"
             class="mx-auto max-h-24 w-full object-contain"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
        <div class="hidden flex items-center gap-4">
            <img src="<?= SecurityHelper::e($logoUrl) ?>"
                 alt="Logo"
                 class="h-16 w-16 shrink-0 object-contain"
                 onerror="this.style.display='none';">
            <div class="flex-1 text-center leading-tight">
                <div class="text-[12pt] font-bold">
                    <?= SecurityHelper::e(mb_strtoupper((string) ($meta['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'))) ?>
                </div>
                <div class="text-[11pt] font-bold">
                    <?= SecurityHelper::e(mb_strtoupper((string) ($meta['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI'))) ?>
                </div>
                <div class="mt-0.5 text-[8.5pt]">
                    <?= SecurityHelper::e((string) ($meta['alamat_instansi'] ?? '')) ?>
                    <?php if (!empty($meta['email_instansi']) || !empty($meta['telepon_instansi'])): ?>
                        <br>
                        <?php if (!empty($meta['email_instansi'])): ?>Email: <?= SecurityHelper::e((string) $meta['email_instansi']) ?><?php endif; ?>
                        <?php if (!empty($meta['email_instansi']) && !empty($meta['telepon_instansi'])): ?> | <?php endif; ?>
                        <?php if (!empty($meta['telepon_instansi'])): ?>Telp: <?= SecurityHelper::e((string) $meta['telepon_instansi']) ?><?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Tanggal & Tujuan -->
    <div class="mb-2 text-right text-[10pt]">
        <span data-field-key="tanggal_surat"
              data-orig-value="<?= SecurityHelper::e($fOrig('tanggal_surat')) ?>"
              data-style-key="tanggal_surat"
              data-style-label="Tanggal Surat"
              class="inline-block<?= $fEdited('tanggal_surat') ?>"><?= SecurityHelper::e($fVal('tanggal_surat')) ?></span>
    </div>

    <div class="mb-3 text-[10pt] leading-snug">
        <div>Kepada</div>
        <div>
            <span data-field-key="kepada_yth"
                  data-orig-value="<?= SecurityHelper::e($fOrig('kepada_yth')) ?>"
                  data-style-key="kepada_yth"
                  data-style-label="Kepada Yth."
                  class="inline-block<?= $fEdited('kepada_yth') ?>"><?= SecurityHelper::e($fVal('kepada_yth')) ?></span>
        </div>
        <div>Di</div>
        <div class="pl-5">
            <span data-field-key="kepada_kota"
                  data-orig-value="<?= SecurityHelper::e($fOrig('kepada_kota')) ?>"
                  data-style-key="kepada_kota"
                  data-style-label="Kota Tujuan"
                  class="inline-block<?= $fEdited('kepada_kota') ?>"><?= SecurityHelper::e($fVal('kepada_kota')) ?></span>
        </div>
    </div>

    <!-- Judul & Nomor SIC. -->
    <div class="mb-3 text-center leading-snug">
        <div class="text-[11pt] font-bold underline">
            <span data-field-key="title"
                  data-orig-value="<?= SecurityHelper::e($fOrig('title', 'FORMULIR PERMINTAAN DAN PEMBERIAN CUTI')) ?>"
                  data-style-key="title"
                  data-style-label="Judul Formulir"
                  class="inline-block<?= $fEdited('title') ?>"><?= SecurityHelper::e($fVal('title', 'FORMULIR PERMINTAAN DAN PEMBERIAN CUTI')) ?></span>
        </div>
        <div class="mt-0.5 text-[10pt] font-bold">
            NOMOR :
            <span data-field-key="nomor_dokumen"
                  data-orig-value="<?= SecurityHelper::e($fOrig('nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? 'SIC. -'))) ?>"
                  data-style-key="nomor_dokumen"
                  data-style-label="Nomor Surat Cuti (SIC)"
                  class="inline-block font-mono<?= $fEdited('nomor_dokumen') ?>"><?= SecurityHelper::e($fVal('nomor_dokumen', (string) ($meta['nomor_dokumen'] ?? 'SIC. -'))) ?></span>
        </div>
    </div>

    <!-- I. DATA PEGAWAI -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="4" class="border border-black px-2 py-1 text-left font-bold">I. DATA PEGAWAI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="w-[16%] border border-black px-2 py-1">Nama</td>
                <td class="w-[34%] border border-black px-2 py-1">
                    <div data-field-key="pegawai_nama"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pegawai_nama', '-')) ?>"
                         data-style-key="pegawai_nama"
                         data-style-label="Nama Pegawai"
                         class="<?= trim($fEdited('pegawai_nama')) ?>"><?= SecurityHelper::e($fVal('pegawai_nama', '-')) ?></div>
                </td>
                <td class="w-[16%] border border-black px-2 py-1">NIP</td>
                <td class="w-[34%] border border-black px-2 py-1">
                    <div data-field-key="pegawai_nip"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pegawai_nip', '-')) ?>"
                         data-style-key="pegawai_nip"
                         data-style-label="NIP Pegawai"
                         class="font-mono<?= $fEdited('pegawai_nip') ?>"><?= SecurityHelper::e($fVal('pegawai_nip', '-')) ?></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1">Jabatan</td>
                <td class="border border-black px-2 py-1">
                    <div data-field-key="pegawai_jabatan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pegawai_jabatan', '-')) ?>"
                         data-style-key="pegawai_jabatan"
                         data-style-label="Jabatan Pegawai"
                         class="<?= trim($fEdited('pegawai_jabatan')) ?>"><?= SecurityHelper::e($fVal('pegawai_jabatan', '-')) ?></div>
                </td>
                <td class="border border-black px-2 py-1">Masa Kerja</td>
                <td class="border border-black px-2 py-1">
                    <div data-field-key="pegawai_masa_kerja"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pegawai_masa_kerja', '-')) ?>"
                         data-style-key="pegawai_masa_kerja"
                         data-style-label="Masa Kerja"
                         class="<?= trim($fEdited('pegawai_masa_kerja')) ?>"><?= SecurityHelper::e($fVal('pegawai_masa_kerja', '-')) ?></div>
                </td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1">Unit Kerja</td>
                <td colspan="3" class="border border-black px-2 py-1">
                    <div data-field-key="pegawai_unit_kerja"
                         data-orig-value="<?= SecurityHelper::e($fOrig('pegawai_unit_kerja', '-')) ?>"
                         data-style-key="pegawai_unit_kerja"
                         data-style-label="Unit Kerja"
                         class="<?= trim($fEdited('pegawai_unit_kerja')) ?>"><?= SecurityHelper::e($fVal('pegawai_unit_kerja', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- II. JENIS CUTI YANG DIAMBIL -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="4" class="border border-black px-2 py-1 text-left font-bold">II. JENIS CUTI YANG DIAMBIL</th>
            </tr>
        </thead>
        <tbody>
            <?php for ($i = 0; $i < count($jenisList); $i += 2): ?>
                <?php
                $left = $jenisList[$i];
                $right = $jenisList[$i + 1] ?? null;
                $lKey = 'jenis_centang_' . (int) $left['id_jenis'];
                $lMark = ((int) $left['id_jenis'] === $selectedJenisId) ? '√' : '-';
                ?>
                <tr>
                    <td class="w-[41%] border border-black px-2 py-1"><?= ($i + 1) ?>. <?= SecurityHelper::e((string) $left['nama_jenis']) ?></td>
                    <td class="w-[9%] border border-black px-2 py-1 text-center font-bold">
                        <div data-field-key="<?= SecurityHelper::e($lKey) ?>"
                             data-orig-value="<?= SecurityHelper::e($lMark) ?>"
                             data-style-key="<?= SecurityHelper::e($lKey) ?>"
                             data-style-label="Centang <?= SecurityHelper::e((string) $left['nama_jenis']) ?>"
                             class="<?= trim($fEdited($lKey)) ?>"><?= SecurityHelper::e($fVal($lKey, $lMark)) ?></div>
                    </td>
                    <?php if ($right !== null): ?>
                        <?php
                        $rKey = 'jenis_centang_' . (int) $right['id_jenis'];
                        $rMark = ((int) $right['id_jenis'] === $selectedJenisId) ? '√' : '-';
                        ?>
                        <td class="w-[41%] border border-black px-2 py-1"><?= ($i + 2) ?>. <?= SecurityHelper::e((string) $right['nama_jenis']) ?></td>
                        <td class="w-[9%] border border-black px-2 py-1 text-center font-bold">
                            <div data-field-key="<?= SecurityHelper::e($rKey) ?>"
                                 data-orig-value="<?= SecurityHelper::e($rMark) ?>"
                                 data-style-key="<?= SecurityHelper::e($rKey) ?>"
                                 data-style-label="Centang <?= SecurityHelper::e((string) $right['nama_jenis']) ?>"
                                 class="<?= trim($fEdited($rKey)) ?>"><?= SecurityHelper::e($fVal($rKey, $rMark)) ?></div>
                        </td>
                    <?php else: ?>
                        <td class="w-[41%] border border-black px-2 py-1"></td>
                        <td class="w-[9%] border border-black px-2 py-1 text-center">-</td>
                    <?php endif; ?>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <!-- III. ALASAN CUTI -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th class="border border-black px-2 py-1 text-left font-bold">III. ALASAN CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border border-black px-2 py-2 align-top">
                    <div data-field-key="alasan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('alasan', '-')) ?>"
                         data-style-key="alasan"
                         data-style-label="Alasan Cuti"
                         class="min-h-[26px] whitespace-pre-wrap<?= $fEdited('alasan') ?>"><?= SecurityHelper::e($fVal('alasan', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- IV. LAMANYA CUTI -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="5" class="border border-black px-2 py-1 text-left font-bold">IV. LAMANYA CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="w-[40%] border border-black px-2 py-1">
                    <div data-field-key="lama_cuti_label"
                         data-orig-value="<?= SecurityHelper::e($fOrig('lama_cuti_label', '-')) ?>"
                         data-style-key="lama_cuti_label"
                         data-style-label="Lama Cuti"
                         class="<?= trim($fEdited('lama_cuti_label')) ?>"><?= SecurityHelper::e($fVal('lama_cuti_label', '-')) ?></div>
                </td>
                <td class="w-[14%] border border-black px-2 py-1">Mulai tanggal</td>
                <td class="w-[20%] border border-black px-2 py-1 text-center">
                    <div data-field-key="tgl_mulai_label"
                         data-orig-value="<?= SecurityHelper::e($fOrig('tgl_mulai_label', '-')) ?>"
                         data-style-key="tgl_mulai_label"
                         data-style-label="Tanggal Mulai"
                         class="<?= trim($fEdited('tgl_mulai_label')) ?>"><?= SecurityHelper::e($fVal('tgl_mulai_label', '-')) ?></div>
                </td>
                <td class="w-[6%] border border-black px-1 py-1 text-center">s.d</td>
                <td class="w-[20%] border border-black px-2 py-1 text-center">
                    <div data-field-key="tgl_selesai_label"
                         data-orig-value="<?= SecurityHelper::e($fOrig('tgl_selesai_label', '-')) ?>"
                         data-style-key="tgl_selesai_label"
                         data-style-label="Tanggal Selesai"
                         class="<?= trim($fEdited('tgl_selesai_label')) ?>"><?= SecurityHelper::e($fVal('tgl_selesai_label', '-')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- V. CATATAN CUTI -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="5" class="border border-black px-2 py-1 text-left font-bold">V. CATATAN CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="3" class="border border-black px-2 py-1 font-bold">1. CUTI TAHUNAN</td>
                <td class="w-[41%] border border-black px-2 py-1">2. CUTI BESAR</td>
                <td class="w-[14%] border border-black px-2 py-1"></td>
            </tr>
            <tr>
                <td class="w-[13%] border border-black px-2 py-1 text-center font-semibold">Tahun</td>
                <td class="w-[13%] border border-black px-2 py-1 text-center font-semibold">Sisa</td>
                <td class="w-[19%] border border-black px-2 py-1 text-center font-semibold">Keterangan</td>
                <td class="border border-black px-2 py-1">3. CUTI SAKIT</td>
                <td class="border border-black px-2 py-1"></td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1 text-center">N-2</td>
                <td class="border border-black px-2 py-1 text-center font-mono">
                    <div data-field-key="catatan_n2_sisa"
                         data-orig-value="<?= SecurityHelper::e($fOrig('catatan_n2_sisa', '0')) ?>"
                         data-style-key="catatan_n2_sisa"
                         data-style-label="Sisa Cuti N-2"
                         class="<?= trim($fEdited('catatan_n2_sisa')) ?>"><?= SecurityHelper::e($fVal('catatan_n2_sisa', '0')) ?></div>
                </td>
                <td class="border border-black px-2 py-1 text-center">
                    <div data-field-key="catatan_n2_ket"
                         data-orig-value="<?= SecurityHelper::e($fOrig('catatan_n2_ket', '-')) ?>"
                         data-style-key="catatan_n2_ket"
                         data-style-label="Keterangan N-2"
                         class="<?= trim($fEdited('catatan_n2_ket')) ?>"><?= SecurityHelper::e($fVal('catatan_n2_ket', '-')) ?></div>
                </td>
                <td class="border border-black px-2 py-1">4. CUTI MELAHIRKAN</td>
                <td class="border border-black px-2 py-1"></td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1 text-center">N-1</td>
                <td class="border border-black px-2 py-1 text-center font-mono">
                    <div data-field-key="catatan_n1_sisa"
                         data-orig-value="<?= SecurityHelper::e($fOrig('catatan_n1_sisa', '0')) ?>"
                         data-style-key="catatan_n1_sisa"
                         data-style-label="Sisa Cuti N-1"
                         class="<?= trim($fEdited('catatan_n1_sisa')) ?>"><?= SecurityHelper::e($fVal('catatan_n1_sisa', '0')) ?></div>
                </td>
                <td class="border border-black px-2 py-1 text-center">
                    <div data-field-key="catatan_n1_ket"
                         data-orig-value="<?= SecurityHelper::e($fOrig('catatan_n1_ket', '-')) ?>"
                         data-style-key="catatan_n1_ket"
                         data-style-label="Keterangan N-1"
                         class="<?= trim($fEdited('catatan_n1_ket')) ?>"><?= SecurityHelper::e($fVal('catatan_n1_ket', '-')) ?></div>
                </td>
                <td class="border border-black px-2 py-1">5. CUTI KARENA ALASAN PENTING</td>
                <td class="border border-black px-2 py-1"></td>
            </tr>
            <tr>
                <td class="border border-black px-2 py-1 text-center">N</td>
                <td class="border border-black px-2 py-1 text-center font-mono">
                    <div data-field-key="catatan_n_sisa"
                         data-orig-value="<?= SecurityHelper::e($fOrig('catatan_n_sisa', '12')) ?>"
                         data-style-key="catatan_n_sisa"
                         data-style-label="Sisa Cuti N"
                         class="<?= trim($fEdited('catatan_n_sisa')) ?>"><?= SecurityHelper::e($fVal('catatan_n_sisa', '12')) ?></div>
                </td>
                <td class="border border-black px-2 py-1 text-center">
                    <div data-field-key="catatan_n_ket"
                         data-orig-value="<?= SecurityHelper::e($fOrig('catatan_n_ket', '-')) ?>"
                         data-style-key="catatan_n_ket"
                         data-style-label="Keterangan N"
                         class="<?= trim($fEdited('catatan_n_ket')) ?>"><?= SecurityHelper::e($fVal('catatan_n_ket', '-')) ?></div>
                </td>
                <td class="border border-black px-2 py-1">6. CUTI BERSAMA / LAINNYA</td>
                <td class="border border-black px-2 py-1"></td>
            </tr>
        </tbody>
    </table>

    <!-- VI. ALAMAT SELAMA MENJALANKAN CUTI -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="3" class="border border-black px-2 py-1 text-left font-bold">VI. ALAMAT SELAMA MENJALANKAN CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" class="w-[52%] border border-black px-2 py-2 align-top">
                    <div data-field-key="alamat_selama_cuti"
                         data-orig-value="<?= SecurityHelper::e($fOrig('alamat_selama_cuti', '-')) ?>"
                         data-style-key="alamat_selama_cuti"
                         data-style-label="Alamat Selama Cuti"
                         class="min-h-[60px] whitespace-pre-wrap<?= $fEdited('alamat_selama_cuti') ?>"><?= SecurityHelper::e($fVal('alamat_selama_cuti', '-')) ?></div>
                </td>
                <td class="w-[10%] border border-black px-2 py-1 font-semibold">TLP</td>
                <td class="w-[38%] border border-black px-2 py-1 font-mono">
                    <div data-field-key="no_hp"
                         data-orig-value="<?= SecurityHelper::e($fOrig('no_hp', '-')) ?>"
                         data-style-key="no_hp"
                         data-style-label="Nomor Telepon"
                         class="<?= trim($fEdited('no_hp')) ?>"><?= SecurityHelper::e($fVal('no_hp', '-')) ?></div>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="border border-black px-2 py-2 text-center">
                    <div>Hormat saya,</div>
                    <div class="h-12"></div>
                    <div data-field-key="ttd_pemohon_nama"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pemohon_nama', '-')) ?>"
                         data-style-key="ttd_pemohon_nama"
                         data-style-label="Nama Pemohon"
                         class="font-bold<?= $fEdited('ttd_pemohon_nama') ?>"><?= SecurityHelper::e($fVal('ttd_pemohon_nama', '-')) ?></div>
                    <div data-field-key="ttd_pemohon_nip"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pemohon_nip', 'NIP. -')) ?>"
                         data-style-key="ttd_pemohon_nip"
                         data-style-label="NIP Pemohon"
                         class="font-mono text-[9pt]<?= $fEdited('ttd_pemohon_nip') ?>"><?= SecurityHelper::e($fVal('ttd_pemohon_nip', 'NIP. -')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- VII. PERTIMBANGAN ATASAN LANGSUNG -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="4" class="border border-black px-2 py-1 text-left font-bold">VII. PERTIMBANGAN ATASAN LANGSUNG</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center font-semibold">
                <td class="w-1/4 border border-black px-2 py-1">DISETUJUI</td>
                <td class="w-1/4 border border-black px-2 py-1">PERUBAHAN</td>
                <td class="w-1/4 border border-black px-2 py-1">DITANGGUHKAN</td>
                <td class="w-1/4 border border-black px-2 py-1">TIDAK DISETUJUI</td>
            </tr>
            <tr>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="atasan_opt_1" data-orig-value="" data-style-key="atasan_opt_1" data-style-label="Atasan: Disetujui"><?= SecurityHelper::e($fVal('atasan_opt_1', '')) ?></div>
                </td>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="atasan_opt_2" data-orig-value="" data-style-key="atasan_opt_2" data-style-label="Atasan: Perubahan"><?= SecurityHelper::e($fVal('atasan_opt_2', '')) ?></div>
                </td>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="atasan_opt_3" data-orig-value="" data-style-key="atasan_opt_3" data-style-label="Atasan: Ditangguhkan"><?= SecurityHelper::e($fVal('atasan_opt_3', '')) ?></div>
                </td>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="atasan_opt_4" data-orig-value="" data-style-key="atasan_opt_4" data-style-label="Atasan: Tidak Disetujui"><?= SecurityHelper::e($fVal('atasan_opt_4', '')) ?></div>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="border border-black px-2 py-1"></td>
                <td colspan="2" class="border border-black px-2 py-2 text-center">
                    <div data-field-key="ttd_atasan_jabatan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_atasan_jabatan', 'Atasan Langsung')) ?>"
                         data-style-key="ttd_atasan_jabatan"
                         data-style-label="Jabatan Atasan Langsung"
                         class="<?= trim($fEdited('ttd_atasan_jabatan')) ?>"><?= SecurityHelper::e($fVal('ttd_atasan_jabatan', 'Atasan Langsung')) ?></div>
                    <div class="h-12"></div>
                    <div data-field-key="ttd_atasan_nama"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_atasan_nama', '................................')) ?>"
                         data-style-key="ttd_atasan_nama"
                         data-style-label="Nama Atasan Langsung"
                         class="font-bold<?= $fEdited('ttd_atasan_nama') ?>"><?= SecurityHelper::e($fVal('ttd_atasan_nama', '................................')) ?></div>
                    <div data-field-key="ttd_atasan_nip"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_atasan_nip', 'NIP. ........................')) ?>"
                         data-style-key="ttd_atasan_nip"
                         data-style-label="NIP Atasan Langsung"
                         class="font-mono text-[9pt]<?= $fEdited('ttd_atasan_nip') ?>"><?= SecurityHelper::e($fVal('ttd_atasan_nip', 'NIP. ........................')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI -->
    <table class="doc-no-break mb-2 w-full border-collapse border border-black text-[9.5pt]">
        <thead>
            <tr class="bg-slate-100">
                <th colspan="4" class="border border-black px-2 py-1 text-left font-bold">VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center font-semibold">
                <td class="w-1/4 border border-black px-2 py-1">DISETUJUI</td>
                <td class="w-1/4 border border-black px-2 py-1">PERUBAHAN</td>
                <td class="w-1/4 border border-black px-2 py-1">DITANGGUHKAN</td>
                <td class="w-1/4 border border-black px-2 py-1">TIDAK DISETUJUI</td>
            </tr>
            <tr>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="pejabat_opt_1" data-orig-value="" data-style-key="pejabat_opt_1" data-style-label="Pejabat: Disetujui"><?= SecurityHelper::e($fVal('pejabat_opt_1', '')) ?></div>
                </td>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="pejabat_opt_2" data-orig-value="" data-style-key="pejabat_opt_2" data-style-label="Pejabat: Perubahan"><?= SecurityHelper::e($fVal('pejabat_opt_2', '')) ?></div>
                </td>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="pejabat_opt_3" data-orig-value="" data-style-key="pejabat_opt_3" data-style-label="Pejabat: Ditangguhkan"><?= SecurityHelper::e($fVal('pejabat_opt_3', '')) ?></div>
                </td>
                <td class="h-7 border border-black px-2 py-1 text-center">
                    <div data-field-key="pejabat_opt_4" data-orig-value="" data-style-key="pejabat_opt_4" data-style-label="Pejabat: Tidak Disetujui"><?= SecurityHelper::e($fVal('pejabat_opt_4', '')) ?></div>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="border border-black px-2 py-1"></td>
                <td colspan="2" class="border border-black px-2 py-2 text-center">
                    <div data-field-key="ttd_pejabat_jabatan"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pejabat_jabatan', 'Kepala Kantor')) ?>"
                         data-style-key="ttd_pejabat_jabatan"
                         data-style-label="Jabatan Pejabat Berwenang"
                         class="<?= trim($fEdited('ttd_pejabat_jabatan')) ?>"><?= SecurityHelper::e($fVal('ttd_pejabat_jabatan', 'Kepala Kantor')) ?></div>
                    <div class="h-12"></div>
                    <div data-field-key="ttd_pejabat_nama"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pejabat_nama', '................................')) ?>"
                         data-style-key="ttd_pejabat_nama"
                         data-style-label="Nama Pejabat Berwenang"
                         class="font-bold<?= $fEdited('ttd_pejabat_nama') ?>"><?= SecurityHelper::e($fVal('ttd_pejabat_nama', '................................')) ?></div>
                    <div data-field-key="ttd_pejabat_nip"
                         data-orig-value="<?= SecurityHelper::e($fOrig('ttd_pejabat_nip', 'NIP. ........................')) ?>"
                         data-style-key="ttd_pejabat_nip"
                         data-style-label="NIP Pejabat Berwenang"
                         class="font-mono text-[9pt]<?= $fEdited('ttd_pejabat_nip') ?>"><?= SecurityHelper::e($fVal('ttd_pejabat_nip', 'NIP. ........................')) ?></div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Catatan Kaki -->
    <div class="doc-no-break mt-2 text-[8pt] leading-snug text-neutral-800">
        <div class="font-bold">Catatan :</div>
        <div>1. Coret yang tidak perlu</div>
        <div>2. Pilih salah satu dengan memberi tanda centang (√)</div>
        <div>3. Diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan cuti</div>
        <div>4. Diberikan tanda centang dan alasannya</div>
        <div>(N = Cuti tahun berjalan; N-1 = Sisa cuti 1 tahun sebelumnya; N-2 = Sisa cuti 2 tahun sebelumnya)</div>
    </div>
</article>
