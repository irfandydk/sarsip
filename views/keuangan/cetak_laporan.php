<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$trips = is_array($trips ?? null) ? $trips : [];
$groupedByKategori = is_array($groupedByKategori ?? null) ? $groupedByKategori : [];
$bulanOptions = is_array($bulanOptions ?? null) ? $bulanOptions : [];
$activeTahun = (int) ($activeTahun ?? 0);
$activeBulan = (int) ($activeBulan ?? 0);
$activeKategori = (string) ($activeKategori ?? '');
$activeJenis = (string) ($activeJenis ?? '');
$activeStatus = (string) ($activeStatus ?? '');
$printedAt = (string) ($printedAt ?? SppdModel::todayWita());
$summary = is_array($summary ?? null) ? $summary : [
    'jumlah_kegiatan' => 0, 'total_nominal' => 0.0, 'total_serapan' => 0.0,
];

$kota = (string) ($settings['kota_instansi'] ?? 'Kendari');
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop');
$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');

$filterParts = [];
$filterParts[] = 'Tahun: ' . ($activeTahun > 0 ? (string) $activeTahun : 'Semua');
$filterParts[] = 'Bulan: ' . ($activeBulan > 0 ? ($bulanOptions[$activeBulan] ?? (string) $activeBulan) : 'Semua');
$filterParts[] = 'Kategori: ' . ($activeKategori !== '' ? (SPPD_KATEGORI_LABELS[$activeKategori] ?? $activeKategori) : 'Semua');
$filterParts[] = 'Jenis: ' . ($activeJenis !== '' ? (SPPD_JENIS_LABELS[$activeJenis] ?? $activeJenis) : 'Semua');
$filterParts[] = 'Status: ' . ($activeStatus !== '' ? (SppdModel::STATUS_LABELS[$activeStatus] ?? $activeStatus) : 'Semua');
?>
<div class="mx-auto max-w-[820px] p-5 text-black">
    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            Pratinjau cetak rekap perjalanan dinas (<strong><?= count($trips) ?></strong> kegiatan) &mdash;
            <?= SecurityHelper::e(implode(' | ', $filterParts)) ?>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Cetak / Simpan PDF</button>
        </div>
    </div>

    <header class="mb-5 border-b-4 border-double border-black pb-3 text-center">
        <img src="<?= SecurityHelper::e($kopUrl) ?>"
             alt="Kop Surat"
             class="mx-auto max-h-24 w-auto object-contain"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
        <div class="hidden">
            <div class="text-lg font-bold"><?= SecurityHelper::e(mb_strtoupper((string) ($settings['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'UTF-8')) ?></div>
            <div class="text-base font-bold"><?= SecurityHelper::e(mb_strtoupper((string) ($settings['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI'), 'UTF-8')) ?></div>
            <div class="text-xs"><?= SecurityHelper::e((string) ($settings['alamat_instansi'] ?? '')) ?></div>
        </div>
    </header>

    <section class="mb-4 text-center">
        <h1 class="text-base font-bold tracking-wide">REKAPITULASI PERJALANAN DINAS (E-SPPD)</h1>
        <p class="mt-0.5 text-xs"><?= SecurityHelper::e(implode(' • ', $filterParts)) ?></p>
    </section>

    <table class="w-full table-fixed border-collapse border border-black text-[7.5pt] leading-tight">
        <thead>
            <tr class="bg-neutral-100 text-center font-bold">
                <th class="w-[5%] border border-black px-1 py-1.5">NO</th>
                <th class="w-[18%] border border-black px-1 py-1.5">NO. SPRIN</th>
                <th class="w-[12%] border border-black px-1 py-1.5">TANGGAL</th>
                <th class="w-[24%] border border-black px-1.5 py-1.5 text-left">PERIHAL</th>
                <th class="w-[14%] border border-black px-1 py-1.5">KODE AKUN (MAK)</th>
                <th class="w-[14%] border border-black px-1 py-1.5">KATEGORI / SUB</th>
                <th class="w-[13%] border border-black px-1 py-1.5 text-right">TOTAL BIAYA</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($groupedByKategori === []): ?>
                <tr>
                    <td colspan="7" class="border border-black px-3 py-6 text-center italic">Tidak ada data perjalanan dinas sesuai filter.</td>
                </tr>
            <?php else: ?>
                <?php $rowNo = 1; ?>
                <?php foreach ($groupedByKategori as $grp): ?>
                    <tr class="bg-neutral-200 font-bold">
                        <td colspan="7" class="border border-black px-2 py-1 text-left">
                            <?= SecurityHelper::e(mb_strtoupper((string) $grp['label'], 'UTF-8')) ?>
                            (<?= (int) $grp['count'] ?> kegiatan)
                        </td>
                    </tr>
                    <?php foreach ($grp['sub_groups'] as $sg): ?>
                        <tr class="bg-neutral-50 font-semibold italic">
                            <td colspan="7" class="border border-black px-3 py-1 text-left">
                                <?= SecurityHelper::e((string) $sg['label']) ?>
                            </td>
                        </tr>
                        <?php foreach ($sg['items'] as $t): ?>
                            <?php $tglSpt = (string) ($t['tgl_spt'] ?? $t['tgl_berangkat'] ?? ''); ?>
                            <tr class="doc-no-break align-top">
                                <td class="border border-black px-1 py-1 text-center font-mono"><?= $rowNo++ ?></td>
                                <td class="border border-black px-1 py-1 font-mono font-semibold break-words"><?= SecurityHelper::e((string) ($t['nomor_spt'] ?? '-')) ?></td>
                                <td class="border border-black px-1 py-1 text-center break-words"><?= SecurityHelper::e(DateHelper::formatIndo($tglSpt)) ?></td>
                                <td class="border border-black px-1.5 py-1 break-words"><?= SecurityHelper::e((string) ($t['maksud_perjalanan'] ?? '-')) ?></td>
                                <td class="border border-black px-1 py-1 text-center font-mono break-words"><?= SecurityHelper::e((string) ($t['kode_akun'] ?? '-')) ?></td>
                                <td class="border border-black px-1 py-1 break-words">
                                    <div><?= SecurityHelper::e((string) $grp['label']) ?></div>
                                    <div class="text-[6.5pt]"><?= SecurityHelper::e((string) $sg['label']) ?></div>
                                </td>
                                <td class="border border-black px-1 py-1 text-right font-mono font-semibold tabular-nums whitespace-nowrap">
                                    <?= SecurityHelper::e($formatRupiah((float) ($t['total_biaya'] ?? 0))) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="doc-no-break bg-neutral-50 font-semibold">
                            <td colspan="6" class="border border-black px-2 py-1 text-right">
                                Subtotal <?= SecurityHelper::e((string) $sg['label']) ?>
                            </td>
                            <td class="border border-black px-1 py-1 text-right font-mono tabular-nums whitespace-nowrap">
                                <?= SecurityHelper::e($formatRupiah((float) $sg['subtotal'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="doc-no-break bg-neutral-100 font-bold">
                        <td colspan="6" class="border border-black px-2 py-1.5 text-right">
                            Subtotal Kategori <?= SecurityHelper::e((string) $grp['label']) ?>
                        </td>
                        <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                            <?= SecurityHelper::e($formatRupiah((float) $grp['subtotal'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="bg-neutral-200 font-bold">
                <td colspan="6" class="border border-black px-2 py-1.5 text-right">GRAND TOTAL KESELURUHAN</td>
                <td class="border border-black px-1 py-1.5 text-right font-mono tabular-nums whitespace-nowrap">
                    <?= SecurityHelper::e($formatRupiah((float) $summary['total_nominal'])) ?>
                </td>
            </tr>
            <tr>
                <td colspan="7" class="border border-black px-2 py-1.5 text-[7.5pt]">
                    <strong>Terbilang:</strong> <em><?= SecurityHelper::e(TerbilangHelper::rupiah((float) $summary['total_nominal'])) ?></em>
                    &nbsp;|&nbsp;
                    <strong>Serapan (Aktif &amp; Selesai):</strong>
                    <span class="font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) $summary['total_serapan'])) ?></span>
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="doc-no-break signature-block mt-10 flex justify-end">
        <div class="w-64 text-left text-xs">
            <p><?= SecurityHelper::e($kota) ?>, <?= SecurityHelper::e(DateHelper::formatIndo($printedAt)) ?></p>
            <p class="mt-0.5 font-semibold"><?= SecurityHelper::e((string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor')) ?></p>
            <div class="h-16"></div>
            <p class="font-bold underline"><?= SecurityHelper::e((string) ($settings['nama_pimpinan'] ?? '................................')) ?></p>
            <?php if (!empty($settings['nip_pimpinan'])): ?>
                <p class="font-mono">NIP. <?= SecurityHelper::e((string) $settings['nip_pimpinan']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
