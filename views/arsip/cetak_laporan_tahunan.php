<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$tahun = (int) ($tahun ?? date('Y'));
$mode = ($mode ?? 'rekap') === 'lengkap' ? 'lengkap' : 'rekap';
$matrix = is_array($matrix ?? null) ? $matrix : ['categories' => [], 'months' => [], 'totals' => []];
$docs = is_array($docs ?? null) ? $docs : [];
$printedAt = (string) ($printedAt ?? date('Y-m-d'));
$kota = (string) ($settings['kota_instansi'] ?? 'Kendari');
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop');

$categories = is_array($matrix['categories'] ?? null) ? $matrix['categories'] : [];
$months = is_array($matrix['months'] ?? null) ? $matrix['months'] : [];
$totals = is_array($matrix['totals'] ?? null) ? $matrix['totals'] : [];
$byCategory = is_array($totals['by_category'] ?? null) ? $totals['by_category'] : [];

$bulanNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
?>
<div class="mx-auto max-w-[1150px] p-6 text-black">
    <div class="no-print mb-6 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            <?= $mode === 'rekap' ? 'Pratinjau Cetak Rekap Matriks Tahunan' : 'Pratinjau Cetak Daftar Lengkap Tahunan' ?> <strong><?= $tahun ?></strong>.
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Cetak / Simpan PDF</button>
        </div>
    </div>

    <!-- Kop Surat -->
    <header class="mb-5 border-b-4 border-double border-black pb-3 text-center">
        <img src="<?= SecurityHelper::e($kopUrl) ?>"
             alt="Kop Surat"
             class="mx-auto max-h-24 w-auto object-contain"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
        <div class="hidden">
            <div class="text-lg font-bold uppercase"><?= SecurityHelper::e((string) ($settings['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')) ?></div>
            <div class="text-base font-bold uppercase"><?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?></div>
            <div class="text-xs"><?= SecurityHelper::e((string) ($settings['alamat_instansi'] ?? '')) ?></div>
        </div>
    </header>

    <section class="mb-4 text-center">
        <h1 class="text-base font-bold uppercase tracking-wide">
            <?= $mode === 'rekap' ? 'REKAPITULASI MATRIKS KORESPONDENSI &amp; ARSIP TAHUN ' . $tahun : 'DAFTAR LENGKAP ARSIP DOKUMEN TAHUN ' . $tahun ?>
        </h1>
        <p class="mt-0.5 text-xs">
            Total: <strong><?= (int) ($totals['grand_total'] ?? 0) ?></strong> Dokumen &middot;
            Surat Masuk: <strong><?= (int) ($totals['surat_masuk'] ?? 0) ?></strong> &middot;
            Naskah Internal: <strong><?= (int) ($totals['surat_internal'] ?? 0) ?></strong> &middot;
            Aktif: <strong><?= (int) ($totals['aktif'] ?? 0) ?></strong> &middot;
            Inaktif: <strong><?= (int) ($totals['inaktif'] ?? 0) ?></strong>
        </p>
    </section>

    <?php if ($mode === 'rekap'): ?>
        <table class="w-full border-collapse border border-black text-[10px]">
            <thead>
                <tr class="bg-neutral-100">
                    <th class="border border-black px-2 py-2 text-left">BULAN</th>
                    <?php foreach ($categories as $cat): ?>
                        <th class="border border-black px-1.5 py-2 text-center"><?= SecurityHelper::e($cat) ?></th>
                    <?php endforeach; ?>
                    <th class="border border-black bg-neutral-200 px-2 py-2 text-center font-bold">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <?php $mRow = is_array($months[$m] ?? null) ? $months[$m] : []; ?>
                    <tr>
                        <td class="border border-black px-2 py-1.5 font-semibold"><?= SecurityHelper::e($bulanNames[$m]) ?></td>
                        <?php foreach ($categories as $cat): ?>
                            <td class="border border-black px-1.5 py-1.5 text-center font-mono"><?= (int) ($mRow[$cat] ?? 0) ?></td>
                        <?php endforeach; ?>
                        <td class="border border-black bg-neutral-50 px-2 py-1.5 text-center font-mono font-bold"><?= (int) ($mRow['_total'] ?? 0) ?></td>
                    </tr>
                <?php endfor; ?>
            </tbody>
            <tfoot>
                <tr class="bg-neutral-200 font-bold">
                    <td class="border border-black px-2 py-2 uppercase">TOTAL</td>
                    <?php foreach ($categories as $cat): ?>
                        <td class="border border-black px-1.5 py-2 text-center font-mono"><?= (int) ($byCategory[$cat] ?? 0) ?></td>
                    <?php endforeach; ?>
                    <td class="border border-black px-2 py-2 text-center font-mono"><?= (int) ($totals['grand_total'] ?? 0) ?></td>
                </tr>
            </tfoot>
        </table>
    <?php else: ?>
        <table class="w-full border-collapse border border-black text-[10px]">
            <thead>
                <tr class="bg-neutral-100">
                    <th class="border border-black px-2 py-2 text-center">NO</th>
                    <th class="border border-black px-2 py-2 text-left">NOMOR SURAT</th>
                    <th class="border border-black px-2 py-2 text-center">TGL SURAT</th>
                    <th class="border border-black px-2 py-2 text-left">PERIHAL / JUDUL</th>
                    <th class="border border-black px-2 py-2 text-left">ASAL / TUJUAN</th>
                    <th class="border border-black px-2 py-2 text-center">KATEGORI</th>
                    <th class="border border-black px-2 py-2 text-center">KLAS.</th>
                    <th class="border border-black px-2 py-2 text-center">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($docs === []): ?>
                    <tr>
                        <td colspan="8" class="border border-black px-3 py-6 text-center italic">Tidak ada arsip tercatat pada tahun <?= $tahun ?>.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($docs as $i => $d): ?>
                        <?php
                        $asal = trim((string) ($d['asal_surat'] ?? ''));
                        $tujuan = trim((string) ($d['tujuan_surat'] ?? ''));
                        $st = (string) ($d['status_retensi'] ?? 'aktif') === 'inaktif' ? 'Inaktif' : 'Aktif';
                        ?>
                        <tr class="doc-no-break">
                            <td class="border border-black px-2 py-1.5 text-center"><?= $i + 1 ?></td>
                            <td class="border border-black px-2 py-1.5 font-mono"><?= SecurityHelper::e((string) ($d['nomor_surat'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e(DateHelper::formatIndo((string) ($d['tgl_surat'] ?? ''))) ?></td>
                            <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e((string) ($d['judul'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e($asal !== '' ? $asal : ($tujuan !== '' ? $tujuan : '-')) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e((string) ($d['kategori'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center font-mono"><?= SecurityHelper::e((string) ($d['kode_klasifikasi'] ?? '-')) ?></td>
                            <td class="border border-black px-2 py-1.5 text-center"><?= $st ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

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
