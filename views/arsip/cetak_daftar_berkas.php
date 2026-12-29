<?php
declare(strict_types=1);

/**
 * Printable Landscape A4 Daftar Berkas Tahunan (8 columns, NO Basarnas KOP, NO color fill).
 * Matches official KPP Kelas A Kendari DAFTAR_BERKAS_TAHUN_2025.pdf layout.
 *
 * @var array<int, array{kode: string, label: string, berkas: array<int, array<string, mixed>>}> $groups
 * @var array<string, mixed> $meta
 * @var array<string, array<string, string>> $signers
 * @var int $tahun
 * @var string $statusGroup
 * @var bool $includeMusnah
 */

$groups = is_array($groups ?? null) ? $groups : [];
$meta = is_array($meta ?? null) ? $meta : [];
$signers = is_array($signers ?? null) ? $signers : [];
$tahun = (int) ($tahun ?? date('Y'));
$statusGroup = (string) ($statusGroup ?? 'semua');
$includeMusnah = !empty($includeMusnah);

$pencipta = trim((string) ($meta['arsip_pencipta'] ?? 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari'));
$unit = trim((string) ($meta['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'));
$substansi = trim((string) ($meta['arsip_substansi'] ?? 'Administrasi'));
$alamat = trim((string) ($meta['alamat'] ?? $meta['kop_alamat_baris_1'] ?? $meta['alamat_instansi'] ?? ''));

$statusLabelMap = [
    'aktif' => 'Aktif',
    'inaktif' => 'Inaktif',
    'semua' => $includeMusnah ? 'Semua (Termasuk Musnah)' : 'Semua (Kecuali Musnah)',
];
$statusSubtitle = $statusLabelMap[$statusGroup] ?? $statusLabelMap['semua'];

$fmtKurun = static function (array $b): string {
    $awal = (int) ($b['kurun_waktu_awal'] ?? ($b['tahun_berkas'] ?? 0));
    $akhir = (int) ($b['kurun_waktu_akhir'] ?? $awal);
    if ($awal <= 0 && $akhir <= 0) {
        return '-';
    }
    if ($awal <= 0) {
        return (string) $akhir;
    }
    if ($akhir <= 0 || $awal === $akhir) {
        return (string) $awal;
    }
    return $awal < $akhir ? "{$awal}–{$akhir}" : "{$akhir}–{$awal}";
};

$s1 = is_array($signers['menyetujui'] ?? null) ? $signers['menyetujui'] : [];
$s2 = is_array($signers['petugas'] ?? null) ? $signers['petugas'] : [];
$s3 = is_array($signers['mengetahui'] ?? null) ? $signers['mengetahui'] : [];

$fmtNip = static function (string $nip): string {
    $clean = trim($nip);
    if ($clean === '' || $clean === '-') {
        return '';
    }
    return str_starts_with(strtoupper($clean), 'NIP') ? $clean : 'NIP. ' . $clean;
};
?>
<style>
    @page { size: A4 landscape; margin: 10mm; }
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .no-print { display: none !important; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; page-break-inside: avoid; }
    }
    .daftar-berkas-tbl thead { display: table-header-group; }
    .daftar-berkas-tbl tr { break-inside: avoid; page-break-inside: avoid; }
</style>

<div class="mx-auto max-w-[1180px] p-5 text-black" style="background:#ffffff;color:#000000;font-family:Arial,Helvetica,sans-serif;">
    <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-black/30 px-4 py-3" style="background:#ffffff;">
        <div class="text-xs">
            Pratinjau Cetak <strong>Daftar Berkas Tahun <?= $tahun ?></strong>
            &middot; Filter: <?= SecurityHelper::e($statusSubtitle) ?>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded border border-black px-3 py-1.5 text-xs font-semibold" style="background:#ffffff;color:#000000;">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded border border-black px-4 py-1.5 text-xs font-semibold" style="background:#000000;color:#ffffff;">Cetak / Simpan PDF</button>
        </div>
    </div>

    <header class="mb-4 text-center">
        <h1 class="text-[13pt] font-bold uppercase tracking-wide" style="margin:0;">DAFTAR BERKAS TAHUN <?= $tahun ?></h1>
        <?php if ($statusGroup !== 'semua' || $includeMusnah): ?>
            <p class="mt-0.5 text-[9pt]">Status: <?= SecurityHelper::e($statusSubtitle) ?></p>
        <?php endif; ?>
    </header>

    <table class="mb-3 text-[9.5pt] leading-snug" style="border-collapse:collapse;border:none;background:transparent;">
        <tbody>
            <tr>
                <td class="pr-4 font-semibold whitespace-nowrap align-top">Pencipta Arsip (K/L)</td>
                <td class="pr-2 align-top">:</td>
                <td class="align-top"><?= SecurityHelper::e($pencipta !== '' ? $pencipta : '-') ?></td>
            </tr>
            <tr>
                <td class="pr-4 font-semibold whitespace-nowrap align-top">Unit Kerja/Unit Pengolah</td>
                <td class="pr-2 align-top">:</td>
                <td class="align-top"><?= SecurityHelper::e($unit !== '' ? $unit : '-') ?></td>
            </tr>
            <tr>
                <td class="pr-4 font-semibold whitespace-nowrap align-top">Substansi</td>
                <td class="pr-2 align-top">:</td>
                <td class="align-top"><?= SecurityHelper::e($substansi !== '' ? $substansi : '-') ?></td>
            </tr>
            <tr>
                <td class="pr-4 font-semibold whitespace-nowrap align-top">Alamat Pencipta Arsip</td>
                <td class="pr-2 align-top">:</td>
                <td class="align-top"><?= SecurityHelper::e($alamat !== '' ? $alamat : '-') ?></td>
            </tr>
        </tbody>
    </table>

    <table class="daftar-berkas-tbl w-full border-collapse border border-black text-[8.5pt]" style="background:transparent;">
        <thead>
            <tr class="font-bold">
                <th class="border border-black px-1.5 py-2 text-center align-middle" style="width:4%;">NO</th>
                <th class="border border-black px-1.5 py-2 text-center align-middle" style="width:7%;">No. Berkas</th>
                <th colspan="2" class="border border-black px-1.5 py-2 text-center align-middle" style="width:27%;">KODE KLASIFIKASI</th>
                <th class="border border-black px-2 py-2 text-center align-middle" style="width:32%;">URAIAN INFORMASI BERKAS</th>
                <th class="border border-black px-1.5 py-2 text-center align-middle" style="width:9%;">KURUN WAKTU</th>
                <th class="border border-black px-1.5 py-2 text-center align-middle" style="width:8%;">JUMLAH (Berkas)</th>
                <th class="border border-black px-1.5 py-2 text-center align-middle" style="width:13%;">KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP</th>
            </tr>
            <tr class="font-bold">
                <th class="border border-black px-1 py-1 text-center">(1)</th>
                <th class="border border-black px-1 py-1 text-center">(2)</th>
                <th class="border border-black px-1 py-1 text-center" style="width:9%;">(3)</th>
                <th class="border border-black px-1 py-1 text-center" style="width:18%;">(4)</th>
                <th class="border border-black px-1 py-1 text-center">(5)</th>
                <th class="border border-black px-1 py-1 text-center">(6)</th>
                <th class="border border-black px-1 py-1 text-center">(7)</th>
                <th class="border border-black px-1 py-1 text-center">(8)</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($groups === []): ?>
                <tr>
                    <td colspan="8" class="border border-black px-3 py-6 text-center italic">Belum ada berkas arsip untuk filter yang dipilih.</td>
                </tr>
            <?php else: ?>
                <?php $seq = 1; ?>
                <?php foreach ($groups as $grp): ?>
                    <?php $grpBerkas = is_array($grp['berkas'] ?? null) ? $grp['berkas'] : []; ?>
                    <?php if ($grpBerkas === []) continue; ?>
                    <tr class="font-bold">
                        <td colspan="2" class="border border-black px-2 py-1.5 text-center uppercase"><?= SecurityHelper::e((string) ($grp['kode'] ?? '')) ?></td>
                        <td colspan="6" class="border border-black px-2 py-1.5 text-left uppercase"><?= SecurityHelper::e((string) ($grp['label'] ?? '')) ?></td>
                    </tr>
                    <?php foreach ($grpBerkas as $b): ?>
                        <tr>
                            <td class="border border-black px-1.5 py-1.5 text-center align-top tabular-nums"><?= $seq++ ?></td>
                            <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono tabular-nums"><?= (int) ($b['no_berkas'] ?? 0) ?></td>
                            <td class="border border-black px-1.5 py-1.5 text-center align-top font-mono whitespace-nowrap"><?= SecurityHelper::e((string) ($b['kode_klasifikasi'] ?? '-')) ?></td>
                            <td class="border border-black px-1.5 py-1.5 text-left align-top"><?= SecurityHelper::e(trim((string) ($b['nama_klasifikasi'] ?? '')) ?: '-') ?></td>
                            <td class="border border-black px-2 py-1.5 text-left align-top"><?= SecurityHelper::e(trim((string) ($b['judul_berkas'] ?? '')) ?: '-') ?></td>
                            <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap tabular-nums"><?= SecurityHelper::e($fmtKurun($b)) ?></td>
                            <td class="border border-black px-1.5 py-1.5 text-center align-top tabular-nums">1</td>
                            <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap"><?= SecurityHelper::e((string) ($b['skkaad'] ?? 'Biasa')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- 3-Signatory Block -->
    <div class="mt-8 text-[9.5pt] leading-snug" style="break-inside:avoid;page-break-inside:avoid;">
        <div class="grid grid-cols-2 gap-16">
            <div class="pl-8 text-left">
                <div>Menyetujui,</div>
                <div><?= SecurityHelper::e(trim((string) ($s1['jabatan'] ?? '')) ?: 'Kepala Subbagian Umum') ?></div>
                <div class="h-16"></div>
                <div class="inline-block border-b border-black pb-0.5 font-bold"><?= SecurityHelper::e(trim((string) ($s1['nama'] ?? '')) ?: '................................') ?></div>
                <?php if (trim((string) ($s1['pangkat'] ?? '')) !== ''): ?>
                    <div><?= SecurityHelper::e(trim((string) $s1['pangkat'])) ?></div>
                <?php endif; ?>
                <?php $n1 = $fmtNip((string) ($s1['nip'] ?? '')); if ($n1 !== ''): ?>
                    <div><?= SecurityHelper::e($n1) ?></div>
                <?php endif; ?>
            </div>
            <div class="pl-16 text-left">
                <div>Nama Petugas Arsip,</div>
                <div><?= SecurityHelper::e(trim((string) ($s2['jabatan'] ?? '')) ?: 'Pengelola Arsip') ?></div>
                <div class="h-16"></div>
                <div class="inline-block border-b border-black pb-0.5 font-bold"><?= SecurityHelper::e(trim((string) ($s2['nama'] ?? '')) ?: '................................') ?></div>
                <?php if (trim((string) ($s2['pangkat'] ?? '')) !== ''): ?>
                    <div><?= SecurityHelper::e(trim((string) $s2['pangkat'])) ?></div>
                <?php endif; ?>
                <?php $n2 = $fmtNip((string) ($s2['nip'] ?? '')); if ($n2 !== ''): ?>
                    <div><?= SecurityHelper::e($n2) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="mt-8 flex justify-center">
            <div class="w-[38%] text-left">
                <div>Mengetahui,</div>
                <div><?= SecurityHelper::e(trim((string) ($s3['jabatan'] ?? '')) ?: ('Kepala ' . $unit)) ?></div>
                <div class="h-16"></div>
                <div class="inline-block border-b border-black pb-0.5 font-bold"><?= SecurityHelper::e(trim((string) ($s3['nama'] ?? '')) ?: '................................') ?></div>
                <?php if (trim((string) ($s3['pangkat'] ?? '')) !== ''): ?>
                    <div><?= SecurityHelper::e(trim((string) $s3['pangkat'])) ?></div>
                <?php endif; ?>
                <?php $n3 = $fmtNip((string) ($s3['nip'] ?? '')); if ($n3 !== ''): ?>
                    <div><?= SecurityHelper::e($n3) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
