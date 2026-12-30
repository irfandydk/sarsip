<?php
declare(strict_types=1);

/**
 * Printable Landscape A4 Lampiran Daftar Arsip Inaktif yang Dipindahkan.
 * Zero table background color fill, left-aligned signatures per sarsip convention.
 *
 * @var array<string, mixed> $ba
 * @var array<string, mixed> $settings
 * @var string               $mode ('berkas' | 'isi')
 */

$ba = is_array($ba ?? null) ? $ba : [];
$settings = is_array($settings ?? null) ? $settings : [];
$mode = ($mode ?? 'berkas') === 'isi' ? 'isi' : 'berkas';
$berkasList = is_array($ba['berkas'] ?? null) ? $ba['berkas'] : [];
if (!class_exists('ArsipExcelExportService')) {
    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . '/services/ArsipExcelExportService.php';
}
$groups = ArsipExcelExportService::buildGroupsFromBerkas($berkasList);

$nomorBa = (string) ($ba['nomor_ba'] ?? '-');
$tglIndo = DateHelper::formatIndo((string) ($ba['tgl_pemindahan'] ?? ''));
$kota = (string) ($settings['kota_instansi'] ?? 'Kendari');
$namaUnit = (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari');

$mkNama = trim((string) ($ba['mengetahui_nama'] ?? '')) ?: (trim((string) ($settings['nama_pimpinan'] ?? '')) ?: '................................');
$mkNip = trim((string) ($ba['mengetahui_nip'] ?? '')) ?: trim((string) ($settings['nip_pimpinan'] ?? ''));
$mkPangkat = trim((string) ($ba['mengetahui_pangkat'] ?? ''));
$mkJabatan = trim((string) ($ba['mengetahui_jabatan'] ?? '')) ?: (trim((string) ($settings['jabatan_pimpinan'] ?? '')) ?: ('Kepala ' . $namaUnit));

$p1Pangkat = trim((string) ($ba['pihak_pertama_pangkat'] ?? ''));
$p2Pangkat = trim((string) ($ba['pihak_kedua_pangkat'] ?? ''));

$fmtNip = static function (string $nip): string {
    $c = trim($nip);
    if ($c === '' || $c === '-') {
        return 'NIP. ........................';
    }
    return str_starts_with(strtoupper($c), 'NIP') ? $c : 'NIP. ' . $c;
};
?>
<style>
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; page-break-inside: avoid; }
    }
    .lampiran-tbl thead { display: table-header-group; }
    .lampiran-tbl tr { break-inside: avoid; page-break-inside: avoid; }
</style>

<div class="mx-auto max-w-[1150px] p-6 text-black" style="background:#ffffff;color:#000000;">
    <div class="no-print mb-5 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            Pratinjau Cetak <strong><?= $mode === 'isi' ? 'Lampiran Daftar Isi Berkas Inaktif yang Dipindahkan' : 'Lampiran Daftar Berkas Inaktif yang Dipindahkan' ?></strong>
            &middot; BA: <span class="font-mono"><?= SecurityHelper::e($nomorBa) ?></span>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="mb-4 text-left text-[9.5pt] leading-snug">
        <div>Lampiran Berita Acara Pemindahan Arsip Inaktif</div>
        <div>Nomor : <strong><?= SecurityHelper::e($nomorBa) ?></strong></div>
        <div>Tanggal : <?= SecurityHelper::e($tglIndo) ?></div>
    </div>

    <section class="mb-4 text-center">
        <h1 class="text-[12pt] font-bold uppercase">
            <?= $mode === 'isi' ? 'DAFTAR ISI BERKAS ARSIP INAKTIF YANG DIPINDAHKAN' : 'DAFTAR BERKAS ARSIP INAKTIF YANG DIPINDAHKAN' ?>
        </h1>
        <p class="mt-0.5 text-[9.5pt]">
            Unit Pengolah: <?= SecurityHelper::e($namaUnit) ?> &middot; Tujuan: <?= SecurityHelper::e((string) ($ba['lokasi_tujuan'] ?? '-')) ?>
        </p>
    </section>

    <?php if ($mode === 'berkas'): ?>
        <table class="lampiran-tbl w-full border-collapse border border-black text-[9pt]" style="background:transparent;">
            <thead>
                <tr class="font-bold">
                    <th class="border border-black px-2 py-2 text-center">NO</th>
                    <th class="border border-black px-2 py-2 text-center">NO. BERKAS</th>
                    <th colspan="2" class="border border-black px-2 py-2 text-center">KODE KLASIFIKASI</th>
                    <th class="border border-black px-2 py-2 text-left">URAIAN INFORMASI BERKAS</th>
                    <th class="border border-black px-2 py-2 text-center">KURUN WAKTU</th>
                    <th class="border border-black px-2 py-2 text-center">JUMLAH (Berkas / Item / Lbr)</th>
                    <th class="border border-black px-2 py-2 text-center">KET. SKKAAD</th>
                </tr>
                <tr class="text-[8pt] font-bold">
                    <?php for ($ci = 1; $ci <= 8; $ci++): ?>
                        <th class="border border-black px-1 py-1 text-center">(<?= $ci ?>)</th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($groups === []): ?>
                    <tr>
                        <td colspan="8" class="border border-black px-3 py-6 text-center italic">Belum ada berkas terdaftar dalam Berita Acara ini.</td>
                    </tr>
                <?php else: ?>
                    <?php $seq = 1; ?>
                    <?php foreach ($groups as $grp): ?>
                        <tr class="font-bold">
                            <td colspan="2" class="border border-black px-2 py-1 text-center uppercase"><?= SecurityHelper::e((string) $grp['kode']) ?></td>
                            <td colspan="6" class="border border-black px-2 py-1 uppercase"><?= SecurityHelper::e((string) $grp['label']) ?></td>
                        </tr>
                        <?php foreach ($grp['berkas'] as $b): ?>
                            <tr>
                                <td class="border border-black px-2 py-1.5 text-center"><?= $seq++ ?></td>
                                <td class="border border-black px-2 py-1.5 text-center font-mono"><?= SecurityHelper::e(($b['grup_primer'] ?? $grp['kode']) . ' #' . $b['no_berkas']) ?></td>
                                <td class="border border-black px-2 py-1.5 text-center font-mono whitespace-nowrap"><?= SecurityHelper::e((string) $b['kode_klasifikasi']) ?></td>
                                <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e((string) ($b['nama_klasifikasi'] ?? '-')) ?></td>
                                <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e((string) $b['judul_berkas']) ?></td>
                                <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e((string) $b['kurun_waktu_label']) ?></td>
                                <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap">1 berkas (<?= (int) $b['jumlah_item'] ?> item / <?= (int) $b['total_lembar'] ?> lbr)</td>
                                <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e((string) $b['skkaad']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php else: ?>
        <table class="lampiran-tbl w-full border-collapse border border-black text-[8pt]" style="background:transparent;">
            <thead>
                <tr class="font-bold">
                    <th class="border border-black px-1.5 py-2 text-center">NO</th>
                    <th class="border border-black px-1.5 py-2 text-center">NO BERKAS</th>
                    <th class="border border-black px-1.5 py-2 text-left">JUDUL BERKAS</th>
                    <th colspan="2" class="border border-black px-1.5 py-2 text-center">KODE KLASIFIKASI</th>
                    <th class="border border-black px-1.5 py-2 text-center">NO ITEM</th>
                    <th class="border border-black px-1.5 py-2 text-center">TANGGAL</th>
                    <th class="border border-black px-1.5 py-2 text-left">URAIAN INFORMASI ARSIP</th>
                    <th class="border border-black px-1.5 py-2 text-center">TAHUN</th>
                    <th class="border border-black px-1.5 py-2 text-center">JUMLAH (Lbr)</th>
                    <th class="border border-black px-1.5 py-2 text-center">KET. MEDIA</th>
                    <th class="border border-black px-1.5 py-2 text-center">SKKAAD</th>
                </tr>
                <tr class="text-[7.5pt] font-bold">
                    <?php for ($ci = 1; $ci <= 12; $ci++): ?>
                        <th class="border border-black px-1 py-1 text-center">(<?= $ci ?>)</th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($groups === []): ?>
                    <tr>
                        <td colspan="12" class="border border-black px-3 py-6 text-center italic">Belum ada berkas terdaftar dalam Berita Acara ini.</td>
                    </tr>
                <?php else: ?>
                    <?php $seq = 1; ?>
                    <?php foreach ($groups as $grp): ?>
                        <tr class="font-bold">
                            <td colspan="2" class="border border-black px-1.5 py-1 text-center uppercase"><?= SecurityHelper::e((string) $grp['kode']) ?></td>
                            <td colspan="10" class="border border-black px-2 py-1 uppercase"><?= SecurityHelper::e((string) $grp['label']) ?></td>
                        </tr>
                        <?php foreach ($grp['berkas'] as $b): ?>
                            <?php
                            $items = is_array($b['items'] ?? null) ? $b['items'] : [];
                            $rowspan = max(1, count($items));
                            $rowNo = $seq++;
                            if ($items === []):
                            ?>
                                <tr>
                                    <td class="border border-black px-1.5 py-1.5 text-center align-top"><?= $rowNo ?></td>
                                    <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= SecurityHelper::e(($b['grup_primer'] ?? $grp['kode']) . ' #' . $b['no_berkas']) ?></td>
                                    <td class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e((string) $b['judul_berkas']) ?></td>
                                    <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= SecurityHelper::e((string) $b['kode_klasifikasi']) ?></td>
                                    <td class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e((string) ($b['nama_klasifikasi'] ?? '-')) ?></td>
                                    <td colspan="7" class="border border-black px-1.5 py-1.5 text-center italic">Belum ada item dokumen di dalam berkas.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $iPos => $it): ?>
                                    <?php $tglSrt = (string) ($it['tgl_surat'] ?? ''); ?>
                                    <tr>
                                        <?php if ($iPos === 0): ?>
                                            <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 text-center align-top"><?= $rowNo ?></td>
                                            <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= SecurityHelper::e(($b['grup_primer'] ?? $grp['kode']) . ' #' . $b['no_berkas']) ?></td>
                                            <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e((string) $b['judul_berkas']) ?></td>
                                            <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= SecurityHelper::e((string) $b['kode_klasifikasi']) ?></td>
                                            <td rowspan="<?= $rowspan ?>" class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e((string) ($b['nama_klasifikasi'] ?? '-')) ?></td>
                                        <?php endif; ?>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= (int) ($it['no_item_arsip'] ?? ($iPos + 1)) ?></td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap"><?= SecurityHelper::e(DateHelper::formatIndo($tglSrt)) ?></td>
                                        <td class="border border-black px-1.5 py-1.5 align-top"><?= SecurityHelper::e((string) (($it['uraian_informasi'] ?? '') !== '' ? $it['uraian_informasi'] : ($it['judul'] ?? '-'))) ?></td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= SecurityHelper::e(substr($tglSrt, 0, 4) ?: '-') ?></td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono"><?= (int) ($it['jumlah_lembar'] ?? 1) ?></td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top"><?= SecurityHelper::e((string) ($it['media_arsip'] ?? 'Tekstual')) ?></td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top"><?= SecurityHelper::e((string) ($it['skkaad'] ?? 'Biasa')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Signature Section (Left-aligned text per sarsip convention) -->
    <div class="doc-no-break mt-8 text-[9.5pt] leading-snug" style="break-inside:avoid;">
        <div class="mb-2 flex justify-end">
            <div class="w-[34%] text-left"><?= SecurityHelper::e($kota . ', ' . $tglIndo) ?></div>
        </div>
        <div class="grid grid-cols-2 gap-12">
            <div class="text-left">
                <div class="font-bold">PIHAK PERTAMA,</div>
                <div>Yang Menyerahkan,</div>
                <div><?= SecurityHelper::e((string) ($ba['pihak_pertama_jabatan'] ?? '-')) ?></div>
                <div class="h-16"></div>
                <div class="inline-block border-b border-black pb-0.5 font-bold"><?= SecurityHelper::e((string) ($ba['pihak_pertama_nama'] ?? '-')) ?></div>
                <?php if ($p1Pangkat !== '' && $p1Pangkat !== '-'): ?>
                    <div><?= SecurityHelper::e($p1Pangkat) ?></div>
                <?php endif; ?>
                <div><?= SecurityHelper::e($fmtNip((string) ($ba['pihak_pertama_nip'] ?? ''))) ?></div>
            </div>
            <div class="text-left">
                <div class="font-bold">PIHAK KEDUA,</div>
                <div>Yang Menerima,</div>
                <div><?= SecurityHelper::e((string) ($ba['pihak_kedua_jabatan'] ?? '-')) ?></div>
                <div class="h-16"></div>
                <div class="inline-block border-b border-black pb-0.5 font-bold"><?= SecurityHelper::e((string) ($ba['pihak_kedua_nama'] ?? '-')) ?></div>
                <?php if ($p2Pangkat !== '' && $p2Pangkat !== '-'): ?>
                    <div><?= SecurityHelper::e($p2Pangkat) ?></div>
                <?php endif; ?>
                <div><?= SecurityHelper::e($fmtNip((string) ($ba['pihak_kedua_nip'] ?? ''))) ?></div>
            </div>
        </div>
        <div class="mt-8 flex justify-center">
            <div class="w-[34%] text-left">
                <div>Mengetahui,</div>
                <div><?= SecurityHelper::e($mkJabatan) ?></div>
                <div class="h-16"></div>
                <div class="inline-block border-b border-black pb-0.5 font-bold"><?= SecurityHelper::e($mkNama) ?></div>
                <?php if ($mkPangkat !== '' && $mkPangkat !== '-'): ?>
                    <div><?= SecurityHelper::e($mkPangkat) ?></div>
                <?php endif; ?>
                <div><?= SecurityHelper::e($fmtNip($mkNip)) ?></div>
            </div>
        </div>
    </div>
</div>
