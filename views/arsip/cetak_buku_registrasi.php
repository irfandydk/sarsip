<?php
declare(strict_types=1);

$meta = is_array($meta ?? null) ? $meta : [];
$signers = is_array($signers ?? null) ? $signers : [];
$rows = is_array($rows ?? null) ? $rows : [];
$jenisLabel = (string) ($jenisLabel ?? 'SURAT KEPUTUSAN');
$tahun = (int) ($tahun ?? date('Y'));
$periodeLabel = isset($periodeLabel) && is_string($periodeLabel) ? $periodeLabel : null;
$printedAt = (string) ($printedAt ?? date('Y-m-d'));
$unitNama = mb_strtoupper(trim((string) ($meta['nama_unit_kerja'] ?? '')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari', 'UTF-8');
$kota = (string) (($settings['kota_instansi'] ?? '') ?: 'Kendari');
$petugas = is_array($signers['petugas'] ?? null) ? $signers['petugas'] : [];

$fmtShortDate = static function (string $iso): string {
    $iso = trim($iso);
    if ($iso === '' || $iso === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($iso);
    if ($ts === false) {
        return $iso;
    }
    return date('j-M-Y', $ts);
};
?>
<div class="mx-auto max-w-[1100px] p-6 text-black">
    <div class="no-print mb-6 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            Pratinjau Daftar Registrasi <strong><?= SecurityHelper::e($jenisLabel) ?></strong> (<strong><?= count($rows) ?></strong> baris).
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Cetak / Simpan PDF</button>
        </div>
    </div>

    <section class="mb-5 text-center">
        <h1 class="text-sm font-bold uppercase tracking-wide">DAFTAR REGISTRASI <?= SecurityHelper::e($jenisLabel) ?></h1>
        <div class="text-sm font-bold uppercase tracking-wide"><?= SecurityHelper::e($unitNama) ?></div>
        <div class="text-sm font-bold uppercase tracking-wide">
            TAHUN <?= $tahun ?><?= $periodeLabel !== null ? ' (' . SecurityHelper::e($periodeLabel) . ')' : '' ?>
        </div>
    </section>

    <table class="w-full border-collapse border border-black text-[11px]">
        <thead>
            <tr>
                <th class="w-10 border border-black px-2 py-2 text-center font-bold">NO.</th>
                <th class="w-24 border border-black px-2 py-2 text-center font-bold">TANGGAL TERIMA</th>
                <th class="w-52 border border-black px-2 py-2 text-center font-bold">NOMOR SURAT</th>
                <th class="w-24 border border-black px-2 py-2 text-center font-bold">TANGGAL SURAT</th>
                <th class="border border-black px-2 py-2 text-center font-bold">ISI RINGKAS</th>
                <th class="w-16 border border-black px-2 py-2 text-center font-bold">JUMLAH</th>
                <th class="w-32 border border-black px-2 py-2 text-center font-bold">KET.</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr>
                    <td colspan="7" class="border border-black px-3 py-6 text-center italic">Tidak ada data surat pada periode tersebut.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="doc-no-break align-top">
                        <td class="border border-black px-2 py-1.5 text-center tabular-nums"><?= (int) ($row['no'] ?? 0) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap tabular-nums"><?= SecurityHelper::e($fmtShortDate((string) ($row['tgl_terima'] ?? ''))) ?></td>
                        <td class="border border-black px-2 py-1.5 font-mono text-[10px]"><?= SecurityHelper::e((string) ($row['nomor_surat'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap tabular-nums"><?= SecurityHelper::e($fmtShortDate((string) ($row['tgl_surat'] ?? ''))) ?></td>
                        <td class="border border-black px-2 py-1.5 text-left"><?= SecurityHelper::e((string) ($row['isi_ringkas'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center tabular-nums"><?= $row['jumlah'] !== null ? (int) $row['jumlah'] : '' ?></td>
                        <td class="border border-black px-2 py-1.5 text-left"><?= SecurityHelper::e((string) ($row['ket'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="doc-no-break mt-8 flex justify-end">
        <div class="w-72 text-left text-xs">
            <p><?= SecurityHelper::e($kota) ?>, <?= SecurityHelper::e(DateHelper::formatIndo($printedAt)) ?></p>
            <p class="mt-0.5 font-semibold"><?= SecurityHelper::e((string) ($petugas['jabatan'] ?? 'Pengelola Arsip')) ?></p>
            <div class="h-16"></div>
            <p class="font-bold underline"><?= SecurityHelper::e((string) ($petugas['nama'] ?? '................................')) ?></p>
            <?php if (!empty($petugas['nip'])): ?>
                <p>NIP. <?= SecurityHelper::e((string) $petugas['nip']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
