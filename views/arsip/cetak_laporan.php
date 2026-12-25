<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$docs = is_array($docs ?? null) ? $docs : [];
$tglAwal = (string) ($tglAwal ?? '');
$tglAkhir = (string) ($tglAkhir ?? '');
$kategori = (string) ($kategori ?? '');
$kodeKlas = (string) ($kodeKlas ?? '');
$statusRetensi = (string) ($statusRetensi ?? '');
$printedAt = (string) ($printedAt ?? date('Y-m-d'));
$kota = (string) ($settings['kota_instansi'] ?? 'Kendari');
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop');
?>
<div class="mx-auto max-w-[1100px] p-6 text-black">
    <div class="no-print mb-6 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            Pratinjau cetak laporan periode (<strong><?= count($docs) ?></strong> dokumen).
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
            <div class="text-xs">
                Email: <?= SecurityHelper::e((string) ($settings['email_instansi'] ?? '-')) ?> |
                Telp: <?= SecurityHelper::e((string) ($settings['telepon_instansi'] ?? '-')) ?>
            </div>
        </div>
    </header>

    <section class="mb-4 text-center">
        <h1 class="text-base font-bold uppercase tracking-wide">LAPORAN ARSIP DOKUMEN</h1>
        <p class="mt-0.5 text-xs">
            Periode: <strong><?= SecurityHelper::e(DateHelper::formatIndo($tglAwal)) ?></strong> s.d. <strong><?= SecurityHelper::e(DateHelper::formatIndo($tglAkhir)) ?></strong>
        </p>
        <p class="mt-0.5 text-[11px] text-neutral-700">
            Kategori: <?= SecurityHelper::e($kategori !== '' ? $kategori : 'Semua') ?> &middot;
            Klasifikasi: <?= SecurityHelper::e($kodeKlas !== '' ? $kodeKlas : 'Semua') ?> &middot;
            Status Retensi: <?= SecurityHelper::e($statusRetensi !== '' ? ucfirst($statusRetensi) : 'Semua') ?>
        </p>
    </section>

    <table class="w-full border-collapse border border-black text-[11px]">
        <thead>
            <tr class="bg-neutral-100">
                <th class="border border-black px-2 py-2 text-center">NO</th>
                <th class="border border-black px-2 py-2 text-left">NOMOR SURAT</th>
                <th class="border border-black px-2 py-2 text-center">TANGGAL</th>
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
                    <td colspan="8" class="border border-black px-3 py-6 text-center italic">Tidak ada data arsip pada periode tersebut.</td>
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
                        <td class="border border-black px-2 py-1.5 font-mono text-[10px]"><?= SecurityHelper::e((string) ($d['nomor_surat'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e(DateHelper::formatIndo((string) ($d['tgl_surat'] ?? ''))) ?></td>
                        <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e((string) ($d['judul'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5"><?= SecurityHelper::e($asal !== '' ? $asal : ($tujuan !== '' ? $tujuan : '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center whitespace-nowrap"><?= SecurityHelper::e((string) ($d['kategori'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center font-mono text-[10px]"><?= SecurityHelper::e((string) ($d['kode_klasifikasi'] ?? '-')) ?></td>
                        <td class="border border-black px-2 py-1.5 text-center"><?= $st ?></td>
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
