<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$rows = is_array($rows ?? null) ? $rows : [];
$filters = is_array($filters ?? null) ? $filters : ['tahun' => '', 'cara_bayar' => 'semua', 'status' => 'semua'];
$summary = is_array($summary ?? null) ? $summary : ['total_paket' => 0, 'total_nilai' => 0.0, 'total_dpp' => 0.0, 'total_ppn' => 0.0];
$printedAt = (string) ($printedAt ?? date('Y-m-d'));
$kpa = is_array($kpa ?? null) ? $kpa : null;

$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$fmtRp = static fn (float|int $n): string => number_format((int) round($n), 0, ',', '.');
$kota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';

$filterInfo = [];
$filterInfo[] = 'Tahun: ' . ($filters['tahun'] !== '' ? $filters['tahun'] : 'Semua');
$filterInfo[] = 'Cara Bayar: ' . ($filters['cara_bayar'] === 'semua' ? 'Semua' : ucfirst((string) $filters['cara_bayar']));
$filterInfo[] = 'Status Naskah: ' . match ($filters['status'] ?? 'semua') {
    'lengkap' => 'Lengkap 100%',
    'berjalan' => 'Belum Lengkap',
    'ada_pdf' => 'Ada PDF Sah',
    default => 'Semua',
};

$ttdJabatan = trim((string) ($kpa['jabatan_pengelola_keuangan'] ?? ''));
if ($ttdJabatan === '') {
    $ttdJabatan = (string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor');
}
$ttdNama = trim((string) ($kpa['nama_lengkap'] ?? ''));
if ($ttdNama === '') {
    $ttdNama = (string) ($settings['nama_pimpinan'] ?? '................................');
}
$ttdNip = trim((string) ($kpa['nip'] ?? ''));
if ($ttdNip === '') {
    $ttdNip = (string) ($settings['nip_pimpinan'] ?? '');
}
?>
<style>
    @page {
        size: A4 landscape;
        margin: 10mm;
    }
    .register-cetak-table th,
    .register-cetak-table td {
        background-color: #ffffff;
        color: #000000;
        border: 1px solid #000000;
    }
</style>
<div class="mx-auto max-w-[1160px] bg-white p-4 text-black">
    <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-black bg-white px-4 py-3">
        <div class="text-xs text-black">
            Pratinjau cetak Buku Register Pengadaan (<strong><?= count($rows) ?></strong> paket) &mdash;
            <?= $e(implode(' | ', $filterInfo)) ?>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded border border-black bg-white px-3 py-1.5 text-xs font-semibold text-black">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded border border-black bg-black px-4 py-1.5 text-xs font-semibold text-white">Cetak / Simpan PDF</button>
        </div>
    </div>

    <?php
    $kopData = $settings;
    require (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . '/views/components/kop_surat.php';
    ?>

    <section class="mb-3 text-center">
        <h1 class="text-sm font-bold tracking-wide uppercase">Buku Register Kontrak Pengadaan Barang dan Jasa</h1>
        <p class="mt-0.5 text-[10px]"><?= $e(implode(' • ', $filterInfo)) ?> &bull; Dicetak: <?= $e(DateHelper::formatIndo($printedAt)) ?></p>
    </section>

    <table class="register-cetak-table w-full table-fixed border-collapse text-[6.8pt] leading-tight">
        <thead>
            <tr class="text-center font-bold">
                <th rowspan="2" style="width: 3%;">NO</th>
                <th colspan="2" style="width: 15%;">KONTRAK / SPK</th>
                <th rowspan="2" style="width: 15%;">NAMA PAKET PEKERJAAN</th>
                <th colspan="3" style="width: 18%;">NILAI (RP)</th>
                <th colspan="2" style="width: 14%;">PENYEDIA</th>
                <th rowspan="2" style="width: 10%;">PPK</th>
                <th colspan="2" style="width: 9%;">JANGKA WAKTU</th>
                <th rowspan="2" style="width: 6%;">BAYAR</th>
                <th rowspan="2" style="width: 6%;">BAST</th>
                <th rowspan="2" style="width: 4%;">DOK</th>
            </tr>
            <tr class="text-center font-bold">
                <th>NOMOR</th>
                <th>TANGGAL</th>
                <th>DPP</th>
                <th>PPN 12%</th>
                <th>TOTAL</th>
                <th>PERUSAHAAN</th>
                <th>NPWP</th>
                <th>HARI</th>
                <th>SELESAI</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr>
                    <td colspan="15" class="px-3 py-6 text-center italic">Tidak ada data paket kontrak pengadaan sesuai filter.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $idx => $r): ?>
                    <?php
                    $caraLabel = (($r['cara_pembayaran'] ?? 'sekaligus') === 'termin')
                        ? 'Termin (' . max(1, (int) ($r['jumlah_termin'] ?? 1)) . 'x)'
                        : 'Sekaligus';
                    ?>
                    <tr class="align-top">
                        <td class="px-1 py-1 text-center font-mono"><?= $idx + 1 ?></td>
                        <td class="px-1 py-1 font-mono break-normal"><?= $e($r['nomor_kontrak'] ?? '-') ?></td>
                        <td class="px-1 py-1 text-center font-mono"><?= $e(PengadaanCalculationService::formatTglIndo((string) ($r['tanggal_kontrak'] ?? ''))) ?></td>
                        <td class="px-1 py-1 break-words"><?= $e($r['nama_pekerjaan'] ?? '-') ?></td>
                        <td class="px-1 py-1 text-right font-mono tabular-nums whitespace-nowrap"><?= $e($fmtRp((float) ($r['calc_dpp'] ?? 0))) ?></td>
                        <td class="px-1 py-1 text-right font-mono tabular-nums whitespace-nowrap"><?= $e($fmtRp((float) ($r['calc_ppn'] ?? 0))) ?></td>
                        <td class="px-1 py-1 text-right font-mono font-bold tabular-nums whitespace-nowrap"><?= $e($fmtRp((float) ($r['nilai_kontrak'] ?? 0))) ?></td>
                        <td class="px-1 py-1 break-words">
                            <div><?= $e($r['nama_perusahaan'] ?? '-') ?></div>
                            <div class="text-[6pt]"><?= $e($r['nama_direktur'] ?? '') ?></div>
                        </td>
                        <td class="px-1 py-1 font-mono break-normal whitespace-nowrap"><?= $e($r['npwp'] ?? '-') ?></td>
                        <td class="px-1 py-1 break-words">
                            <div><?= $e($r['nama_ppk'] ?? '-') ?></div>
                            <div class="font-mono text-[6pt]"><?= trim((string) ($r['nip_ppk'] ?? '')) !== '' ? 'NIP. ' . $e($r['nip_ppk']) : '' ?></div>
                        </td>
                        <td class="px-1 py-1 text-center font-mono"><?= (int) ($r['waktu_pelaksanaan'] ?? 0) ?></td>
                        <td class="px-1 py-1 text-center font-mono"><?= $e(PengadaanCalculationService::formatTglIndo((string) ($r['tgl_selesai'] ?? ''))) ?></td>
                        <td class="px-1 py-1 text-center"><?= $e($caraLabel) ?></td>
                        <td class="px-1 py-1 font-mono break-normal"><?= $e($r['no_bast'] ?? '-') ?></td>
                        <td class="px-1 py-1 text-center font-mono"><?= (int) ($r['total_bernomor'] ?? 0) ?>/<?= (int) ($r['target_dok'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="font-bold">
                <td colspan="4" class="px-2 py-1.5 text-right uppercase">Total Keseluruhan (<?= (int) ($summary['total_paket'] ?? 0) ?> Paket)</td>
                <td class="px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap"><?= $e($fmtRp((float) ($summary['total_dpp'] ?? 0))) ?></td>
                <td class="px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap"><?= $e($fmtRp((float) ($summary['total_ppn'] ?? 0))) ?></td>
                <td class="px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap"><?= $e($fmtRp((float) ($summary['total_nilai'] ?? 0))) ?></td>
                <td colspan="8" class="px-1 py-1.5 text-left text-[6.5pt]">
                    Terbilang: <em><?= $e(PengadaanCalculationService::terbilangRupiah((float) ($summary['total_nilai'] ?? 0))) ?></em>
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="mt-8 flex justify-end">
        <div class="w-64 text-left text-[9pt]">
            <p><?= $e($kota) ?>, <?= $e(DateHelper::formatIndo($printedAt)) ?></p>
            <p class="mt-0.5 font-semibold"><?= $e($ttdJabatan) ?></p>
            <div class="h-14"></div>
            <p class="font-bold underline"><?= $e($ttdNama) ?></p>
            <?php if ($ttdNip !== ''): ?>
                <p class="font-mono text-[8.5pt]">NIP. <?= $e($ttdNip) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
