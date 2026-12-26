<?php
declare(strict_types=1);

$trip = is_array($trip ?? null) ? $trip : [];
$isAdmin = !empty($isAdmin);
$paguWarning = is_array($paguWarning ?? null) ? $paguWarning : null;
$docCards = is_array($docCards ?? null) ? $docCards : [];
$todayWita = (string) ($todayWita ?? SppdModel::todayWita());

$idSppd = (int) ($trip['id_sppd'] ?? 0);
$jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
$kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
$status = (string) ($trip['status'] ?? 'draft');
$isLocked = !empty($trip['is_locked']);
$sptjm = is_array($trip['sptjm'] ?? null) ? $trip['sptjm'] : null;
$peserta = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];
$totalBiaya = (float) ($trip['total_biaya'] ?? 0);

$formatRupiah = static function (float $n): string {
    $hasFrac = abs($n - round($n)) > 0.001;
    return 'Rp ' . number_format($n, $hasFrac ? 2 : 0, ',', '.');
};
$formatInputMoney = static function (float $n): string {
    if ($n == 0.0) {
        return '0';
    }
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
};
$formatLegDate = static function (string $raw): string {
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return '';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
        return DateHelper::formatIndoSingkat($trimmed);
    }
    return $trimmed;
};

$statusBadge = [
    'draft' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    'aktif' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/35',
    'selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/35',
    'batal' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-500/20 dark:text-rose-300 dark:border-rose-500/35',
];

$katBadge = [
    'jaldis_umum' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'operasi_sar' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    'latihan' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'siaga_khusus' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
];

$defaultPenerima = '';
if ($peserta !== []) {
    $namaUtama = (string) ($peserta[0]['nama_lengkap'] ?? 'Penerima');
    $defaultPenerima = count($peserta) > 1
        ? sprintf('%s dkk (%d orang)', $namaUtama, count($peserta))
        : $namaUtama;
}
$defaultUraian = sprintf(
    'Pembayaran %s — %s (SPT: %s)',
    SPPD_KATEGORI_LABELS[$kat] ?? $kat,
    trim((string) ($trip['maksud_perjalanan'] ?? '')),
    trim((string) ($trip['nomor_spt'] ?? ''))
);

$draftSptjmTgl = (string) ($trip['sptjm_tgl'] ?? '') !== '' ? (string) $trip['sptjm_tgl'] : $todayWita;
$draftSptjmPenerima = trim((string) ($trip['sptjm_penerima'] ?? '')) !== '' ? (string) $trip['sptjm_penerima'] : $defaultPenerima;
$draftSptjmUraian = trim((string) ($trip['sptjm_uraian'] ?? '')) !== '' ? (string) $trip['sptjm_uraian'] : $defaultUraian;
$draftSptjmPpn = (float) ($trip['sptjm_ppn'] ?? 0);
$draftSptjmPph = (float) ($trip['sptjm_pph'] ?? 0);

$hasLinkedPdf = !empty($trip['id_doc']) && !empty($trip['doc_file_path']);
$linkedPdfUrl = $hasLinkedPdf
    ? AppUrlHelper::url(
        '?action=file_view&scope=doc&id=' . (int) $trip['id_doc']
        . '&variant=' . (!empty($trip['doc_signed_file_hash']) ? 'signed' : 'asli')
        . '&inline=1'
    )
    : '';
?>
<div class="space-y-6">
    <!-- Top Summary Banner -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?>
                    </span>
                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($katBadge[$kat] ?? $katBadge['jaldis_umum']) ?>">
                        <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kat] ?? $kat) ?>
                    </span>
                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold <?= SecurityHelper::e($statusBadge[$status] ?? $statusBadge['draft']) ?>">
                        <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?>
                    </span>
                    <?php if ($isLocked): ?>
                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            Terkunci Pasca-SPTJM
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="font-mono text-xl font-bold text-slate-900 dark:text-white">
                    <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
                </h2>
                <p class="max-w-3xl text-sm text-slate-600 dark:text-slate-300">
                    <?= SecurityHelper::e((string) ($trip['maksud_perjalanan'] ?? '')) ?>
                </p>
                <?php if ((int) ($trip['penomoran_usage_count'] ?? 0) > 0): ?>
                    <p class="text-[11px] font-medium text-amber-700 dark:text-amber-400">
                        Info (non-blokir): Nomor SPT ini juga ditautkan pada <?= (int) $trip['penomoran_usage_count'] ?> perjalanan dinas lain.
                    </p>
                <?php endif; ?>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_list')) ?>"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    &larr; Daftar SPPD
                </a>
                <?php if ($hasLinkedPdf): ?>
                    <a href="<?= SecurityHelper::e($linkedPdfUrl) ?>"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-bold text-sky-800 transition hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-200">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        Lihat PDF Surat Dasar
                    </a>
                <?php endif; ?>
                <?php if (!$isLocked || $isAdmin): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_form&id=' . $idSppd)) ?>"
                       class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                        <?= $isLocked ? 'Edit (Override Admin)' : 'Edit Data' ?>
                    </a>
                <?php endif; ?>
                <?php if (!$isLocked || $isAdmin): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_delete')) ?>"
                          method="POST"
                          data-confirm-title="<?= $isLocked ? 'Hapus Data Terkunci (Override Admin)?' : 'Hapus Perjalanan Dinas?' ?>"
                          data-confirm="<?= SecurityHelper::e($isLocked ? 'PERINGATAN: Perjalanan ini sudah memiliki SPTJM (' . (string) ($sptjm['nomor_sptjm'] ?? '') . '). Menghapus perjalanan akan ikut menghapus arsip SPTJM (nomor urut tetap disimpan di penjaga urutan agar tidak didaur ulang). Untuk membatalkan tanpa menghapus arsip SPTJM, ubah status ke Batal.' : 'Hapus perjalanan dinas ini beserta seluruh pesertanya?') ?>"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                        <?php if ($isLocked && $isAdmin): ?>
                            <input type="hidden" name="admin_override" value="1">
                        <?php endif; ?>
                        <button type="submit"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">
                            <?= $isLocked ? 'Hapus (Override)' : 'Hapus' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cost Summary Bar -->
        <div class="mt-5 grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Periode Dinas</div>
                <div class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-white">
                    <?= SecurityHelper::e(DateHelper::formatIndo((string) ($trip['tgl_berangkat'] ?? ''))) ?>
                    &ndash;
                    <?= SecurityHelper::e(DateHelper::formatIndo((string) ($trip['tgl_kembali'] ?? ''))) ?>
                </div>
                <div class="font-mono text-[11px] text-slate-500 tabular-nums"><?= (int) ($trip['lama_hari'] ?? 1) ?> hari inklusif</div>
            </div>
            <div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Rute &amp; Angkutan</div>
                <div class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-white">
                    <?= SecurityHelper::e((string) ($trip['tempat_berangkat'] ?? '-')) ?> &rarr; <?= SecurityHelper::e((string) ($trip['tempat_tujuan'] ?? '-')) ?>
                </div>
                <div class="text-[11px] text-slate-500"><?= SecurityHelper::e((string) ($trip['alat_angkutan'] ?? '-')) ?></div>
            </div>
            <div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Akun / MAK</div>
                <div class="mt-0.5 font-mono text-xs font-bold text-slate-900 dark:text-white">
                    <?= SecurityHelper::e(trim((string) ($trip['mak_kode_akun'] ?? '')) ?: trim((string) ($trip['kode_akun_snapshot'] ?? '')) ?: '-') ?>
                </div>
                <div class="line-clamp-1 text-[11px] text-slate-500"><?= SecurityHelper::e((string) ($trip['mak_uraian'] ?? '')) ?></div>
            </div>
            <div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Biaya (Terverifikasi Server)</div>
                <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                    <?= SecurityHelper::e($formatRupiah($totalBiaya)) ?>
                </div>
                <div class="text-[11px] italic text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) ($trip['terbilang'] ?? 'Nol rupiah')) ?></div>
            </div>
        </div>
    </section>

    <?php if ($paguWarning !== null): ?>
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <div class="font-bold">Peringatan Pagu MAK (Non-Blokir)</div>
                <p class="mt-0.5"><?= SecurityHelper::e((string) $paguWarning['message']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($sptjm !== null && abs((float) ($sptjm['jumlah'] ?? 0) - $totalBiaya) > 0.01): ?>
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <div class="font-bold">Selisih Nominal Pasca-Override Administrator</div>
                <p class="mt-0.5">
                    Total biaya perjalanan saat ini (<strong class="font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah($totalBiaya)) ?></strong>) berbeda dari nilai SPTJM yang dibekukan (<strong class="font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) ($sptjm['jumlah'] ?? 0))) ?></strong>) pada nomor <span class="font-mono font-semibold"><?= SecurityHelper::e((string) ($sptjm['nomor_sptjm'] ?? '-')) ?></span>. Tinjau kembali dokumen pertanggungjawaban bila diperlukan.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Status Control + Integrated SPTJM Panel -->
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <!-- Ubah Status Card -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 xl:col-span-5">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Siklus Status Perjalanan</h3>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Data bebas diedit selama <strong>Draft</strong>, <strong>Aktif</strong>, atau <strong>Batal</strong>. Menetapkan status <strong>Selesai</strong> akan menerbitkan nomor resmi SPTJM <span class="font-mono font-semibold">KU.006/...</span> secara otomatis dan mengunci data bagi Keuangan.
            </p>

            <?php if ($isLocked && !$isAdmin): ?>
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    Status terkunci karena perjalanan telah selesai / SPTJM telah diterbitkan. Hubungi Administrator bila diperlukan koreksi.
                </div>
            <?php else: ?>
                <div class="mt-4 flex flex-wrap gap-2">
                    <?php foreach (SppdModel::STATUS_LIST as $st): ?>
                        <?php
                        $isCurrent = ($status === $st);
                        $targetLabel = SppdModel::STATUS_LABELS[$st] ?? ucfirst($st);
                        $isLockingFinalize = (!$isLocked && $st === 'selesai' && !$isCurrent);
                        ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_status')) ?>"
                              method="POST"
                              <?php if ($isLocked && $isAdmin && !$isCurrent): ?>
                                  data-confirm-title="Konfirmasi Override Status (Terkunci SPTJM)"
                                  data-confirm="<?= SecurityHelper::e('Perjalanan ini sudah terkunci pasca-SPTJM (' . (string) ($sptjm['nomor_sptjm'] ?? '') . '). Mengubah status menjadi ' . $targetLabel . ' adalah override Administrator dan akan mempertahankan nomor SPTJM yang sudah terbit. Lanjutkan?') ?>"
                                  data-confirm-ok="Ya, Ubah Status"
                                  data-confirm-danger="1"
                              <?php elseif ($isLockingFinalize): ?>
                                  data-confirm-title="Tetapkan Selesai &amp; Terbitkan Nomor SPTJM?"
                                  data-confirm="Menetapkan status Selesai akan menerbitkan nomor resmi SPTJM (KU.006/...) secara otomatis dan mengunci seluruh data perjalanan dinas bagi role Keuangan. Perubahan selanjutnya hanya dapat dilakukan Administrator. Lanjutkan?"
                                  data-confirm-ok="Ya, Selesai &amp; Terbitkan SPTJM"
                                  data-confirm-danger="1"
                              <?php endif; ?>>
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                            <input type="hidden" name="status" value="<?= SecurityHelper::e($st) ?>">
                            <?php if ($isLocked && $isAdmin): ?>
                                <input type="hidden" name="admin_override" value="1">
                            <?php endif; ?>
                            <button type="submit"
                                    <?= $isCurrent ? 'disabled' : '' ?>
                                    class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition <?= $isCurrent
                                        ? 'cursor-default border-amber-500 bg-amber-600 text-white'
                                        : ($isLockingFinalize
                                            ? 'border-emerald-600 bg-emerald-600 font-bold text-white hover:bg-emerald-700'
                                            : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700') ?>">
                                <?php if ($isLockingFinalize): ?>
                                    Tetapkan Selesai &amp; Terbitkan Nomor SPTJM
                                <?php else: ?>
                                    <?= SecurityHelper::e($targetLabel) ?>
                                    <?= $isCurrent ? ' (Aktif)' : '' ?>
                                <?php endif; ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Ringkasan Referensi & Pejabat -->
            <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-xs dark:border-slate-800">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Sub Kategori Laporan</dt>
                    <dd class="text-right font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e(SppdModel::resolveSubKategori($trip)) ?></dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Tanggal SPT / SPD</dt>
                    <dd class="text-right font-mono text-slate-800 dark:text-slate-200">
                        <?= SecurityHelper::e(DateHelper::formatIndo((string) ($trip['tgl_spt'] ?? ''))) ?>
                        <?php if (!empty($trip['nomor_spd'])): ?>
                            &middot; <?= SecurityHelper::e((string) $trip['nomor_spd']) ?>
                        <?php endif; ?>
                    </dd>
                </div>
                <?php if (!empty($trip['id_doc'])): ?>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Sumber Arsip</dt>
                        <dd class="text-right font-semibold text-slate-800 dark:text-slate-200">
                            <?= SecurityHelper::e(trim((string) ($trip['doc_kategori'] ?? 'Arsip Surat')) . ' — ' . trim((string) ($trip['doc_judul'] ?? ''))) ?>
                        </dd>
                    </div>
                <?php elseif (!empty($trip['id_penomoran'])): ?>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">Sumber Penomoran</dt>
                        <dd class="text-right font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">
                            <?= SecurityHelper::e((string) ($trip['penomoran_nomor_surat'] ?? '-')) ?>
                        </dd>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">PPK</dt>
                    <dd class="text-right">
                        <div class="font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($trip['pejabat_ppk_nama'] ?? '-')) ?></div>
                        <?php if (trim((string) ($trip['pejabat_ppk_jabatan_keuangan'] ?? '')) !== ''): ?>
                            <div class="text-[10px] font-medium text-amber-700 dark:text-amber-400"><?= SecurityHelper::e((string) $trip['pejabat_ppk_jabatan_keuangan']) ?></div>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500 dark:text-slate-400">Bendahara</dt>
                    <dd class="text-right">
                        <div class="font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) ($trip['pejabat_bendahara_nama'] ?? '-')) ?></div>
                        <?php if (trim((string) ($trip['pejabat_bendahara_jabatan_keuangan'] ?? '')) !== ''): ?>
                            <div class="text-[10px] font-medium text-amber-700 dark:text-amber-400"><?= SecurityHelper::e((string) $trip['pejabat_bendahara_jabatan_keuangan']) ?></div>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Integrated SPTJM Card (Draft Editor before Selesai, Locked/Override after) -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 xl:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">SPTJM (Surat Pernyataan Tanggung Jawab Mutlak)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Nomor resmi terbit otomatis saat status <strong>Selesai</strong>. PPN &amp; PPh disimpan sebagai rupiah flat tanpa mengurangi bruto jumlah.
                    </p>
                </div>
                <?php if ($sptjm !== null): ?>
                    <span class="rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 font-mono text-[11px] font-bold text-emerald-800 dark:border-emerald-500/35 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <?= SecurityHelper::e((string) $sptjm['nomor_sptjm']) ?>
                    </span>
                <?php elseif (!$isLocked): ?>
                    <span class="rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-300">
                        Pratinjau Draft — Nomor resmi terbit otomatis saat Selesai
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!$isLocked): ?>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sptjm_update')) ?>" method="POST" class="mt-4 space-y-3">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="draft_sptjm_tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal SPTJM</label>
                            <input type="date" id="draft_sptjm_tgl" name="sptjm_tgl" value="<?= SecurityHelper::e($draftSptjmTgl) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Bruto (Sinkron Otomatis)</label>
                            <input type="text" readonly value="<?= SecurityHelper::e($formatRupiah($totalBiaya)) ?>"
                                   class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono text-xs font-bold text-slate-800 tabular-nums dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-100">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="draft_sptjm_penerima" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penerima</label>
                            <input type="text" id="draft_sptjm_penerima" name="sptjm_penerima" maxlength="255"
                                   value="<?= SecurityHelper::e($draftSptjmPenerima) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="draft_sptjm_uraian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Uraian Pembayaran</label>
                            <textarea id="draft_sptjm_uraian" name="sptjm_uraian" rows="2"
                                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($draftSptjmUraian) ?></textarea>
                        </div>
                        <div>
                            <label for="draft_sptjm_ppn" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPN (Flat Rp)</label>
                            <input type="number" id="draft_sptjm_ppn" name="sptjm_ppn" min="0" step="any"
                                   value="<?= SecurityHelper::e($formatInputMoney($draftSptjmPpn)) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="draft_sptjm_pph" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPh (Flat Rp)</label>
                            <input type="number" id="draft_sptjm_pph" name="sptjm_pph" min="0" step="any"
                                   value="<?= SecurityHelper::e($formatInputMoney($draftSptjmPph)) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">
                            Bebas diubah sebelum status ditetapkan <strong>Selesai</strong>.
                        </span>
                        <button type="submit"
                                class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                            Simpan Draf SPTJM
                        </button>
                    </div>
                </form>
            <?php elseif ($sptjm !== null): ?>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Tanggal Terbit</div>
                        <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e(DateHelper::formatIndo((string) $sptjm['tgl_sptjm'])) ?></div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Jumlah Bruto (Tetap)</div>
                        <div class="font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah((float) $sptjm['jumlah'])) ?></div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Satker / DIPA Snapshot</div>
                        <div class="truncate font-mono text-[11px] text-slate-700 dark:text-slate-300">
                            <?= SecurityHelper::e((string) ($sptjm['kode_satker_snapshot'] ?? '-')) ?>
                            <?= !empty($sptjm['nomor_dipa_snapshot']) ? ' · ' . SecurityHelper::e((string) $sptjm['nomor_dipa_snapshot']) : '' ?>
                        </div>
                    </div>
                </div>

                <?php if ($isAdmin): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sptjm_update')) ?>" method="POST" class="mt-4 space-y-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_sptjm" value="<?= (int) $sptjm['id_sptjm'] ?>">
                        <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                        <input type="hidden" name="admin_override" value="1">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="upd_sptjm_penerima" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penerima (Override Admin)</label>
                                <input type="text" id="upd_sptjm_penerima" name="sptjm_penerima" maxlength="255"
                                       value="<?= SecurityHelper::e((string) $sptjm['penerima']) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="upd_sptjm_uraian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Uraian (Override Admin)</label>
                                <textarea id="upd_sptjm_uraian" name="sptjm_uraian" rows="2"
                                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) $sptjm['uraian']) ?></textarea>
                            </div>
                            <div>
                                <label for="upd_sptjm_ppn" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPN (Flat Rp)</label>
                                <input type="number" id="upd_sptjm_ppn" name="sptjm_ppn" min="0" step="any"
                                       value="<?= SecurityHelper::e($formatInputMoney((float) $sptjm['ppn'])) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="upd_sptjm_pph" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPh (Flat Rp)</label>
                                <input type="number" id="upd_sptjm_pph" name="sptjm_pph" min="0" step="any"
                                       value="<?= SecurityHelper::e($formatInputMoney((float) $sptjm['pph'])) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                                Simpan Override PPN / PPh &amp; Uraian
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <dl class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                        <div>
                            <dt class="text-[11px] text-slate-500 dark:text-slate-400">Penerima</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) $sptjm['penerima']) ?></dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-slate-500 dark:text-slate-400">Uraian</dt>
                            <dd class="text-slate-800 dark:text-slate-200"><?= SecurityHelper::e((string) $sptjm['uraian']) ?></dd>
                        </div>
                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <div>
                                <dt class="text-[11px] text-slate-500 dark:text-slate-400">PPN (Flat Rp)</dt>
                                <dd class="font-mono font-semibold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah((float) $sptjm['ppn'])) ?></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] text-slate-500 dark:text-slate-400">PPh (Flat Rp)</dt>
                                <dd class="font-mono font-semibold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah((float) $sptjm['pph'])) ?></dd>
                            </div>
                        </div>
                    </dl>
                <?php endif; ?>
            <?php else: ?>
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    Perjalanan dinas dalam status terkunci tanpa catatan SPTJM resmi.
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Word-Canvas Document Cards -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                Dokumen Word-Canvas (<?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?>)
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Kartu dokumen menyesuaikan jenis dan kategori perjalanan dinas. Seluruh dokumen dapat disunting dan diekspor ke .docx / .pdf (Daftar Nominatif berformat A4 Landscape, lainnya A4 Portrait).
            </p>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($docCards as $card): ?>
                <div class="flex flex-col justify-between rounded-xl border p-4 <?= !empty($card['ready']) ? 'border-amber-200 bg-amber-50/50 dark:border-amber-500/30 dark:bg-amber-500/10' : 'border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-800/40' ?>">
                    <div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) $card['title']) ?></div>
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) $card['subtitle']) ?></div>
                    </div>
                    <div class="mt-3">
                        <?php if (!empty($card['ready'])): ?>
                            <a href="<?= SecurityHelper::e((string) $card['url']) ?>"
                               class="inline-flex w-full items-center justify-center rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-700">
                                Buka Word-Canvas &rarr;
                            </a>
                        <?php elseif (empty($card['unlocked'])): ?>
                            <span class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                Menunggu SPTJM
                            </span>
                        <?php else: ?>
                            <span class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                Segera Tersedia
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Daftar Peserta & Rincian Biaya -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Daftar Peserta &amp; Rincian Biaya (<?= count($peserta) ?> orang, <?= (int) ($trip['jumlah_peserta_ikut_biaya'] ?? 0) ?> ikut biaya)
                </h3>
                <?php if ($kat === 'operasi_sar'): ?>
                    <p class="mt-0.5 text-[11px] font-medium text-orange-700 dark:text-orange-300">
                        Kategori Operasi SAR hanya membayarkan Uang Harian (Penginapan, Transport, dan Biaya Lain otomatis Rp 0).
                    </p>
                <?php elseif ($kat !== 'jaldis_umum'): ?>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Dokumen Rincian Biaya perorangan hanya diterbitkan untuk kategori Jaldis Umum.
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
            <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-700">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    <tr>
                        <th class="px-3 py-2.5 text-left">No</th>
                        <th class="px-3 py-2.5 text-left">Pegawai / NIP</th>
                        <th class="px-3 py-2.5 text-left">Peran</th>
                        <th class="px-3 py-2.5 text-center">Ikut Biaya</th>
                        <th class="px-3 py-2.5 text-right">Uang Harian</th>
                        <th class="px-3 py-2.5 text-right">Penginapan</th>
                        <th class="px-3 py-2.5 text-right">Transport</th>
                        <th class="px-3 py-2.5 text-right">Biaya Lain</th>
                        <th class="px-3 py-2.5 text-left">Rekening &amp; Bank</th>
                        <th class="px-3 py-2.5 text-right">Total</th>
                        <th class="px-3 py-2.5 text-center">Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    <?php
                    $canMandiriDoc = ($jenis === 'mandiri') && DocumentCanvasService::hasHandler('sppd_mandiri');
                    $canRincianDoc = ($kat === 'jaldis_umum') && DocumentCanvasService::hasHandler('sppd_rincian_biaya');
                    ?>
                    <?php foreach ($peserta as $i => $p): ?>
                        <?php
                        $ikut = (int) ($p['ikut_biaya'] ?? 0) === 1;
                        $idPeserta = (int) ($p['id_peserta'] ?? 0);
                        $legs = is_array($p['transport_rincian'] ?? null) ? $p['transport_rincian'] : [];
                        $inapSat = (float) ($p['penginapan_satuan'] ?? 0);
                        ?>
                        <tr class="align-top <?= $ikut ? '' : 'bg-slate-50/70 text-slate-400 dark:bg-slate-800/30' ?>">
                            <td class="px-3 py-2.5 font-mono tabular-nums"><?= $i + 1 ?></td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold <?= $ikut ? 'text-slate-900 dark:text-white' : '' ?>"><?= SecurityHelper::e((string) ($p['nama_lengkap'] ?? '-')) ?></div>
                                <div class="font-mono text-[10px] text-slate-500">
                                    <?= SecurityHelper::e((string) ($p['nip'] ?? '-')) ?>
                                    <?= !empty($p['pangkat_golongan']) ? ' · ' . SecurityHelper::e((string) $p['pangkat_golongan']) : '' ?>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="rounded px-2 py-0.5 text-[10px] font-bold <?= ($p['peran'] ?? '') === 'utama' ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' ?>">
                                    <?= ($p['peran'] ?? '') === 'utama' ? 'Utama' : 'Pengikut' ?>
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <?php if ($ikut): ?>
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Ya</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-300">Tidak (Rp 0)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums">
                                <?= SecurityHelper::e($formatRupiah((float) ($p['uang_harian_total'] ?? 0))) ?>
                                <?php if ($ikut): ?>
                                    <div class="text-[10px] text-slate-400"><?= (int) ($p['jumlah_hari'] ?? 0) ?> &times; <?= SecurityHelper::e($formatRupiah((float) ($p['uang_harian_satuan'] ?? 0))) ?></div>
                                    <?php if (!empty($p['tgl_uang_harian'])): ?>
                                        <div class="font-sans text-[10px] text-slate-400"><?= SecurityHelper::e((string) $p['tgl_uang_harian']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums">
                                <?= SecurityHelper::e($formatRupiah((float) ($p['biaya_penginapan'] ?? 0))) ?>
                                <?php if ($ikut && $inapSat > 0): ?>
                                    <div class="text-[10px] text-slate-400"><?= (int) ($p['jumlah_malam'] ?? 0) ?> &times; <?= SecurityHelper::e($formatRupiah($inapSat)) ?></div>
                                <?php endif; ?>
                                <?php if ($ikut && !empty($p['tgl_penginapan'])): ?>
                                    <div class="font-sans text-[10px] text-slate-400"><?= SecurityHelper::e((string) $p['tgl_penginapan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="min-w-[190px] px-3 py-2.5 text-right font-mono tabular-nums">
                                <div><?= SecurityHelper::e($formatRupiah((float) ($p['biaya_transport'] ?? 0))) ?></div>
                                <?php if ($ikut && $legs !== []): ?>
                                    <ul class="mt-1 space-y-0.5 border-t border-slate-100 pt-1 text-left font-sans text-[10px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                        <?php foreach ($legs as $leg): ?>
                                            <?php $legDate = $formatLegDate((string) ($leg['tanggal'] ?? '')); ?>
                                            <li class="flex items-start justify-between gap-2">
                                                <span class="min-w-0">
                                                    <?= SecurityHelper::e((string) ($leg['rute'] ?? '-')) ?>
                                                    <?php if ($legDate !== ''): ?>
                                                        <span class="block text-[9px] text-slate-400"><?= SecurityHelper::e($legDate) ?></span>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="shrink-0 font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) ($leg['nominal'] ?? 0))) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) ($p['biaya_lain'] ?? 0))) ?></td>
                            <td class="px-3 py-2.5 font-mono text-[11px]">
                                <?= SecurityHelper::e((string) ($p['no_rekening_snapshot'] ?? '-')) ?>
                                <?php if (!empty($p['nama_bank_snapshot'])): ?>
                                    <div class="font-sans text-[10px] text-slate-500"><?= SecurityHelper::e((string) $p['nama_bank_snapshot']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right font-mono font-bold tabular-nums <?= $ikut ? 'text-slate-900 dark:text-white' : '' ?>">
                                <?= SecurityHelper::e($formatRupiah((float) ($p['total_biaya'] ?? 0))) ?>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    <?php if ($canMandiriDoc && $idPeserta > 0): ?>
                                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=doc_canvas&doc_type=sppd_mandiri&ref_id=' . $idSppd . '&sub_id=' . $idPeserta)) ?>"
                                           class="rounded border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/35 dark:bg-sky-500/15 dark:text-sky-300">
                                            SPPD+Visum
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($canRincianDoc && $idPeserta > 0): ?>
                                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=doc_canvas&doc_type=sppd_rincian_biaya&ref_id=' . $idSppd . '&sub_id=' . $idPeserta)) ?>"
                                           class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-300">
                                            Rincian Biaya
                                        </a>
                                    <?php endif; ?>
                                    <?php if ((!$canMandiriDoc && !$canRincianDoc) || $idPeserta <= 0): ?>
                                        <span class="text-[10px] text-slate-400">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800/80">
                    <tr>
                        <td colspan="9" class="px-3 py-3 text-right text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Total Biaya Keseluruhan</td>
                        <td class="px-3 py-3 text-right font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah($totalBiaya)) ?></td>
                        <td class="px-3 py-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
