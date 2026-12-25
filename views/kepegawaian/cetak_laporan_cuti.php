<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$laporanList = is_array($laporanList ?? null) ? $laporanList : [];
$tahun = (int) ($tahun ?? date('Y'));
$printedAt = (string) ($printedAt ?? date('Y-m-d'));
$kota = (string) ($settings['kota_instansi'] ?? 'Kendari');
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop');
?>
<div class="mx-auto max-w-[1100px] p-6 text-black">
    <div class="no-print mb-6 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            Pratinjau cetak laporan rekapitulasi cuti tahun <strong><?= $tahun ?></strong> (<strong><?= count($laporanList) ?></strong> pegawai).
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
            <div class="text-lg font-bold uppercase"><?= SecurityHelper::e((string) ($settings['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')) ?></div>
            <div class="text-base font-bold uppercase"><?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?></div>
            <div class="text-xs"><?= SecurityHelper::e((string) ($settings['alamat_instansi'] ?? '')) ?></div>
            <div class="text-xs">
                Email: <?= SecurityHelper::e((string) ($settings['email_instansi'] ?? '-')) ?> |
                Telp: <?= SecurityHelper::e((string) ($settings['telepon_instansi'] ?? '-')) ?>
            </div>
        </div>
    </header>

    <section class="mb-4 text-center">
        <h1 class="text-base font-bold uppercase tracking-wide">LAPORAN REKAPITULASI CUTI PEGAWAI</h1>
        <p class="mt-0.5 text-xs">Tahun Anggaran / Periode: <strong><?= $tahun ?></strong></p>
    </section>

    <table class="w-full border-collapse border border-black text-[10.5px]">
        <thead>
            <tr class="bg-neutral-100">
                <th class="border border-black px-2 py-2 text-center">NO</th>
                <th class="border border-black px-2 py-2 text-left">NAMA / NIP</th>
                <th class="border border-black px-2 py-2 text-left">JABATAN</th>
                <th class="border border-black px-2 py-2 text-center">TAHUNAN DIAMBIL</th>
                <th class="border border-black px-2 py-2 text-center">LAINNYA DIAMBIL</th>
                <th class="border border-black px-2 py-2 text-left">RIWAYAT CUTI DISETUJUI</th>
                <th class="border border-black px-2 py-2 text-center">SISA (N-2/N-1/N)</th>
                <th class="border border-black px-2 py-2 text-center">TOTAL SISA</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($laporanList === []): ?>
                <tr>
                    <td colspan="8" class="border border-black px-3 py-6 text-center italic">Belum ada data pegawai.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($laporanList as $i => $row): ?>
                    <?php
                    $riwayat = is_array($row['riwayat'] ?? null) ? $row['riwayat'] : [];
                    ?>
                    <tr class="doc-no-break">
                        <td class="border border-black px-2 py-1.5 text-center"><?= $i + 1 ?></td>
                        <td class="border border-black px-2 py-1.5">
                            <div class="font-semibold"><?= SecurityHelper::e((string) ($row['nama_lengkap'] ?? '-')) ?></div>
                            <div class="font-mono text-[9.5px]"><?= SecurityHelper::e((string) ($row['nip'] ?? '-')) ?></div>
                        </td>
                        <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e((string) ($row['jabatan'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center font-mono"><?= (int) ($row['tahunan_diambil'] ?? 0) ?> hr</td>
                        <td class="border border-black px-2 py-1.5 text-center font-mono"><?= (int) ($row['lainnya_diambil'] ?? 0) ?> hr</td>
                        <td class="border border-black px-2 py-1.5">
                            <?php if ($riwayat === []): ?>
                                <span class="italic text-neutral-500">-</span>
                            <?php else: ?>
                                <ul class="list-disc pl-4 space-y-0.5">
                                    <?php foreach ($riwayat as $item): ?>
                                        <li>
                                            <?= SecurityHelper::e((string) ($item['nama_jenis'] ?? '-')) ?>
                                            (<?= (int) ($item['total_hari'] ?? 0) ?> hr):
                                            <?= SecurityHelper::e(DateHelper::formatIndo((string) ($item['tgl_mulai'] ?? ''))) ?>
                                            s.d.
                                            <?= SecurityHelper::e(DateHelper::formatIndo((string) ($item['tgl_selesai'] ?? ''))) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td class="border border-black px-2 py-1.5 text-center font-mono">
                            <?= (int) ($row['sisa_n2'] ?? 0) ?> / <?= (int) ($row['sisa_n1'] ?? 0) ?> / <?= (int) ($row['sisa_n'] ?? 0) ?>
                        </td>
                        <td class="border border-black px-2 py-1.5 text-center font-mono font-bold">
                            <?= (int) ($row['total_sisa'] ?? 0) ?> hr
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="doc-no-break mt-10 flex justify-end">
        <div class="w-64 text-center text-xs">
            <p><?= SecurityHelper::e($kota) ?>, <?= SecurityHelper::e(DateHelper::formatIndo($printedAt)) ?></p>
            <p class="mt-0.5 font-semibold"><?= SecurityHelper::e((string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor')) ?></p>
            <div class="h-16"></div>
            <p class="font-bold underline"><?= SecurityHelper::e((string) ($settings['nama_pimpinan'] ?? '................................')) ?></p>
            <?php if (!empty($settings['nip_pimpinan'])): ?>
                <p>NIP. <?= SecurityHelper::e((string) $settings['nip_pimpinan']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
