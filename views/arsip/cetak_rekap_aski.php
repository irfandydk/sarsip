<?php
declare(strict_types=1);

/**
 * Printable Landscape A4 Rekap Data Umum & Kesiapan ASKI Unit Pengolah.
 *
 * @var array<string, mixed> $askiReport
 * @var array<string, mixed> $meta
 * @var array<string, array<string, string>> $signers
 * @var string $printedAt
 */

$askiReport = is_array($askiReport ?? null) ? $askiReport : [];
$meta = is_array($meta ?? null) ? $meta : [];
$signers = is_array($signers ?? null) ? $signers : [];
$tahun = (int) ($askiReport['tahun'] ?? date('Y'));
$dataUmum = is_array($askiReport['data_umum'] ?? null) ? $askiReport['data_umum'] : [];
$indikator = is_array($askiReport['indikator'] ?? null) ? $askiReport['indikator'] : [];
$overdue = is_array($askiReport['overdue_aktif'] ?? null) ? $askiReport['overdue_aktif'] : [];
$eventOpen = is_array($askiReport['event_terbuka'] ?? null) ? $askiReport['event_terbuka'] : [];
$vitalList = is_array($askiReport['arsip_vital_list'] ?? null) ? $askiReport['arsip_vital_list'] : [];
$terjagaList = is_array($askiReport['arsip_terjaga_list'] ?? null) ? $askiReport['arsip_terjaga_list'] : [];
$unit = trim((string) ($meta['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'));
$printedAt = (string) ($printedAt ?? date('Y-m-d'));

$breakdown = null;
foreach ($dataUmum as $it) {
    if ((int) ($it['no'] ?? 0) === 9 && is_array($it['breakdown'] ?? null)) {
        $breakdown = $it['breakdown'];
        break;
    }
}

$combinedVital = [];
foreach ($vitalList as $b) {
    $id = (int) ($b['id_berkas'] ?? 0);
    $combinedVital[$id] = ['row' => $b, 'vital' => true, 'terjaga' => !empty($b['is_terjaga'])];
}
foreach ($terjagaList as $b) {
    $id = (int) ($b['id_berkas'] ?? 0);
    if (isset($combinedVital[$id])) {
        $combinedVital[$id]['terjaga'] = true;
    } else {
        $combinedVital[$id] = ['row' => $b, 'vital' => !empty($b['is_vital']), 'terjaga' => true];
    }
}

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
?>
<style>
    @page { size: A4 landscape; margin: 10mm; }
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .no-print { display: none !important; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; page-break-inside: avoid; }
    }
    .aski-tbl thead { display: table-header-group; }
    .aski-tbl tr { break-inside: avoid; page-break-inside: avoid; }
</style>

<div class="mx-auto max-w-[1180px] p-5 text-black" style="background:#ffffff;color:#000000;font-family:Arial,Helvetica,sans-serif;">
    <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-black/30 px-4 py-3" style="background:#ffffff;">
        <div class="text-xs">
            Pratinjau Cetak <strong>Rekap Data Umum &amp; Kesiapan ASKI UP Tahun <?= $tahun ?></strong>
            &middot; Dicetak: <?= SecurityHelper::e(DateHelper::formatIndo($printedAt)) ?>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded border border-black px-3 py-1.5 text-xs font-semibold" style="background:#ffffff;color:#000000;">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded border border-black px-4 py-1.5 text-xs font-semibold" style="background:#000000;color:#ffffff;">Cetak / Simpan PDF</button>
        </div>
    </div>

    <header class="mb-4 text-center">
        <h1 class="text-[13pt] font-bold uppercase tracking-wide" style="margin:0;">REKAP DATA UMUM &amp; KESIAPAN ASKI UNIT PENGOLAH TAHUN <?= $tahun ?></h1>
        <p class="mt-0.5 text-[9pt]"><?= SecurityHelper::e($unit) ?> &middot; Tanggal Rekap: <?= SecurityHelper::e(DateHelper::formatIndo($printedAt)) ?></p>
    </header>

    <!-- 1. DATA UMUM (15 Butir) -->
    <h2 class="mb-1.5 text-[10pt] font-bold uppercase">I. DATA UMUM UNIT PENGOLAH (15 BUTIR RESMI)</h2>
    <table class="aski-tbl mb-4 w-full border-collapse border border-black text-[8.5pt]" style="background:transparent;">
        <thead>
            <tr class="font-bold">
                <th class="border border-black px-1.5 py-2 text-center" style="width:4%;">NO</th>
                <th class="border border-black px-2 py-2 text-left" style="width:28%;">URAIAN</th>
                <th class="border border-black px-2 py-2 text-left" style="width:28%;">NILAI / ISIAN</th>
                <th class="border border-black px-1.5 py-2 text-center" style="width:10%;">SATUAN</th>
                <th class="border border-black px-2 py-2 text-left" style="width:30%;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dataUmum as $idx => $item): ?>
                <tr>
                    <td class="border border-black px-1.5 py-1.5 text-center align-top tabular-nums"><?= (int) ($item['no'] ?? ($idx + 1)) ?></td>
                    <td class="border border-black px-2 py-1.5 text-left align-top font-semibold"><?= SecurityHelper::e((string) ($item['label'] ?? '')) ?></td>
                    <td class="border border-black px-2 py-1.5 text-left align-top"><?= SecurityHelper::e((string) ($item['nilai'] ?? '')) ?></td>
                    <td class="border border-black px-1.5 py-1.5 text-center align-top whitespace-nowrap"><?= SecurityHelper::e((string) ($item['satuan'] ?? '')) ?></td>
                    <td class="border border-black px-2 py-1.5 text-left align-top"><?= SecurityHelper::e((string) ($item['keterangan'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (is_array($breakdown)): ?>
        <p class="mb-5 text-[8pt]">
            <strong>Rincian Pengguna Arsip (Butir 9):</strong>
            <?= ($breakdown['mode'] ?? '') === 'rolling_365' ? '365 Hari Bergulir' : 'Tahun Kalender Penuh' ?>
            (<?= SecurityHelper::e((string) ($breakdown['window_start'] ?? '-')) ?> s.d. <?= SecurityHelper::e((string) ($breakdown['window_end'] ?? '-')) ?>)
            &middot; Peminjaman Fisik: <strong><?= (int) ($breakdown['peminjaman_fisik'] ?? 0) ?></strong>
            &middot; Fotokopi / Salinan: <strong><?= (int) ($breakdown['fotokopi_salinan'] ?? 0) ?></strong>
            &middot; Total Layanan: <strong><?= (int) ($breakdown['total_layanan'] ?? 0) ?></strong>
            &middot; Pengguna Unik: <strong><?= (int) ($breakdown['unique_users'] ?? 0) ?></strong>
        </p>
    <?php endif; ?>

    <!-- 2. INDIKATOR KESIAPAN -->
    <h2 class="mb-1.5 text-[10pt] font-bold uppercase">II. INDIKATOR KESIAPAN AUDIT ASKI UP</h2>
    <table class="aski-tbl mb-5 w-full border-collapse border border-black text-[8.5pt]" style="background:transparent;">
        <thead>
            <tr class="font-bold">
                <th class="border border-black px-1.5 py-2 text-center" style="width:4%;">NO</th>
                <th class="border border-black px-2 py-2 text-left" style="width:27%;">INDIKATOR</th>
                <th class="border border-black px-1.5 py-2 text-center" style="width:15%;">CAPAIAN</th>
                <th class="border border-black px-1.5 py-2 text-center" style="width:20%;">TARGET / ACUAN</th>
                <th class="border border-black px-1.5 py-2 text-center" style="width:9%;">STATUS</th>
                <th class="border border-black px-2 py-2 text-left" style="width:25%;">DETAIL / TINDAK LANJUT</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($indikator as $idx => $ind): ?>
                <tr>
                    <td class="border border-black px-1.5 py-1.5 text-center align-top tabular-nums"><?= $idx + 1 ?></td>
                    <td class="border border-black px-2 py-1.5 text-left align-top font-semibold"><?= SecurityHelper::e((string) ($ind['label'] ?? '')) ?></td>
                    <td class="border border-black px-1.5 py-1.5 text-center align-top"><?= SecurityHelper::e((string) ($ind['nilai'] ?? '')) ?></td>
                    <td class="border border-black px-1.5 py-1.5 text-center align-top"><?= SecurityHelper::e((string) ($ind['target'] ?? '')) ?></td>
                    <td class="border border-black px-1.5 py-1.5 text-center align-top font-bold uppercase"><?= SecurityHelper::e((string) ($ind['status'] ?? '')) ?></td>
                    <td class="border border-black px-2 py-1.5 text-left align-top"><?= SecurityHelper::e((string) ($ind['detail'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- 3. OVERDUE & EVENT TERBUKA -->
    <div class="mb-5" style="break-inside:avoid;page-break-inside:avoid;">
        <h2 class="mb-1.5 text-[10pt] font-bold uppercase">III. BERKAS AKTIF MELEWATI BATAS RETENSI AKTIF (OVERDUE)</h2>
        <table class="aski-tbl mb-4 w-full border-collapse border border-black text-[8pt]" style="background:transparent;">
            <thead>
                <tr class="font-bold">
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:4%;">NO</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:18%;">NO. BERKAS / KODE</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:8%;">TAHUN</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:15%;">BATAS RETENSI AKTIF</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:15%;">NASIB AKHIR</th>
                    <th class="border border-black px-2 py-1.5 text-left">JUDUL BERKAS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($overdue === []): ?>
                    <tr><td colspan="6" class="border border-black px-2 py-3 text-center italic">Tidak ada berkas aktif yang melewati batas retensi aktif.</td></tr>
                <?php else: ?>
                    <?php foreach ($overdue as $idx => $b): ?>
                        <tr>
                            <td class="border border-black px-1.5 py-1 text-center tabular-nums"><?= $idx + 1 ?></td>
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= SecurityHelper::e(($b['grup_primer'] ?? '') . ' #' . ($b['no_berkas'] ?? '') . ' / ' . ($b['kode_klasifikasi'] ?? '-')) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center tabular-nums"><?= (int) ($b['tahun_berkas'] ?? 0) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center whitespace-nowrap"><?= SecurityHelper::e(DateHelper::formatIndo((string) ($b['tgl_akhir_aktif'] ?? ''))) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center"><?= SecurityHelper::e((string) ($b['nasib_akhir'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1 text-left"><?= SecurityHelper::e((string) ($b['judul_berkas'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 class="mb-1.5 text-[10pt] font-bold uppercase">IV. BERKAS TERBUKA DENGAN PEMICU BERBASIS EVENT</h2>
        <table class="aski-tbl w-full border-collapse border border-black text-[8pt]" style="background:transparent;">
            <thead>
                <tr class="font-bold">
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:4%;">NO</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:18%;">NO. BERKAS / KODE</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:8%;">TAHUN</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:22%;">PEMICU RETENSI</th>
                    <th class="border border-black px-2 py-1.5 text-left">JUDUL BERKAS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($eventOpen === []): ?>
                    <tr><td colspan="5" class="border border-black px-2 py-3 text-center italic">Tidak ada berkas terbuka berbasis event saat ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($eventOpen as $idx => $b): ?>
                        <tr>
                            <td class="border border-black px-1.5 py-1 text-center tabular-nums"><?= $idx + 1 ?></td>
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= SecurityHelper::e(($b['grup_primer'] ?? '') . ' #' . ($b['no_berkas'] ?? '') . ' / ' . ($b['kode_klasifikasi'] ?? '-')) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center tabular-nums"><?= (int) ($b['tahun_berkas'] ?? 0) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center"><?= SecurityHelper::e((string) ($b['retensi_aktif_pemicu'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1 text-left"><?= SecurityHelper::e((string) ($b['judul_berkas'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 5. ARSIP VITAL & TERJAGA -->
    <div class="mb-6" style="break-inside:avoid;page-break-inside:avoid;">
        <h2 class="mb-1.5 text-[10pt] font-bold uppercase">V. DAFTAR ARSIP VITAL DAN ARSIP TERJAGA</h2>
        <table class="aski-tbl w-full border-collapse border border-black text-[8pt]" style="background:transparent;">
            <thead>
                <tr class="font-bold">
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:4%;">NO</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:12%;">NO. BERKAS</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:12%;">KODE KLASIFIKASI</th>
                    <th class="border border-black px-2 py-1.5 text-left">JUDUL BERKAS</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:11%;">KURUN WAKTU</th>
                    <th class="border border-black px-1.5 py-1.5 text-center" style="width:13%;">KATEGORI</th>
                    <th class="border border-black px-2 py-1.5 text-left" style="width:18%;">LOKASI / SKKAAD</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($combinedVital === []): ?>
                    <tr><td colspan="7" class="border border-black px-2 py-3 text-center italic">Belum ada berkas yang ditandai sebagai Arsip Vital atau Arsip Terjaga.</td></tr>
                <?php else: ?>
                    <?php $vSeq = 1; ?>
                    <?php foreach ($combinedVital as $entry): ?>
                        <?php
                        $b = $entry['row'];
                        $kat = ($entry['vital'] && $entry['terjaga'])
                            ? 'Vital & Terjaga'
                            : ($entry['vital'] ? 'Arsip Vital' : 'Arsip Terjaga');
                        $loc = (trim((string) ($b['lokasi_simpan'] ?? '')) ?: '-') . ' / ' . ((string) ($b['skkaad'] ?? 'Biasa'));
                        ?>
                        <tr>
                            <td class="border border-black px-1.5 py-1 text-center tabular-nums"><?= $vSeq++ ?></td>
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= SecurityHelper::e(($b['grup_primer'] ?? '') . ' #' . ($b['no_berkas'] ?? '')) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= SecurityHelper::e((string) ($b['kode_klasifikasi'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1 text-left"><?= SecurityHelper::e((string) ($b['judul_berkas'] ?? '-')) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center whitespace-nowrap tabular-nums"><?= SecurityHelper::e($fmtKurun($b)) ?></td>
                            <td class="border border-black px-1.5 py-1 text-center whitespace-nowrap"><?= SecurityHelper::e($kat) ?></td>
                            <td class="border border-black px-2 py-1 text-left"><?= SecurityHelper::e($loc) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 3-Signatory Block -->
    <div class="mt-8 text-[9pt] leading-snug" style="break-inside:avoid;page-break-inside:avoid;">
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
