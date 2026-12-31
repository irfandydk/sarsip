<?php
declare(strict_types=1);

$trip = is_array($trip ?? null) ? $trip : [];
$isAdmin = !empty($isAdmin);
$paguWarning = is_array($paguWarning ?? null) ? $paguWarning : null;
$docCards = is_array($docCards ?? null) ? $docCards : [];

$idSppd = (int) ($trip['id_sppd'] ?? 0);
$jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
$kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
$modeBiaya = SppdModel::resolveModeBiaya($kat, $trip['mode_biaya'] ?? null);
$isUhOnly = ($modeBiaya === 'uang_harian');
$nomorSpd = trim((string) ($trip['nomor_spd'] ?? ''));
$status = (string) ($trip['status'] ?? 'draft');
$mek = (string) ($trip['mekanisme_pembayaran'] ?? '');
$mekLabel = (string) ($trip['mekanisme_label'] ?? 'Belum Ditentukan');
$isLocked = !empty($trip['is_locked']);
$sptjm = is_array($trip['sptjm'] ?? null) ? $trip['sptjm'] : null;
$peserta = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];
$totalBiaya = (float) ($trip['total_biaya'] ?? 0);

$formatRupiah = static function (float $n): string {
    $hasFrac = abs($n - round($n)) > 0.001;
    return 'Rp ' . number_format($n, $hasFrac ? 2 : 0, ',', '.');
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
    <!-- 1. Card Header Informasi Umum -->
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
                    <?php if (in_array($kat, ['latihan', 'siaga_khusus'], true)): ?>
                        <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-200">
                            <?= SecurityHelper::e(SPPD_MODE_BIAYA_LABELS[$modeBiaya] ?? $modeBiaya) ?>
                        </span>
                    <?php endif; ?>
                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold <?= SecurityHelper::e($statusBadge[$status] ?? $statusBadge['draft']) ?>">
                        <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$status] ?? ucfirst($status)) ?>
                    </span>
                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $mek !== '' ? 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300' : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' ?>">
                        <?= SecurityHelper::e($mekLabel) ?>
                    </span>
                    <?php if ($isLocked): ?>
                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            Terkunci
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="font-mono text-xl font-bold text-slate-900 dark:text-white">
                    <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
                </h2>
                <?php if ($nomorSpd !== ''): ?>
                    <div class="font-mono text-xs font-semibold text-slate-600 dark:text-slate-300">
                        Nomor SPD: <?= SecurityHelper::e($nomorSpd) ?>
                    </div>
                <?php endif; ?>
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
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    &larr; Daftar SPPD
                </a>
                <?php if ($hasLinkedPdf): ?>
                    <a href="<?= SecurityHelper::e($linkedPdfUrl) ?>"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-bold text-sky-800 transition hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-200">
                        PDF Sprin
                    </a>
                <?php endif; ?>
                <?php if (!$isLocked && $status !== 'selesai'): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_status')) ?>"
                          method="POST"
                          data-confirm-title="Tetapkan Selesai &amp; Terbitkan Nomor SPTJM?"
                          data-confirm="Menetapkan status Selesai akan menerbitkan nomor resmi SPTJM (KU.006/...) secara otomatis dan mengunci seluruh data perjalanan dinas bagi role Keuangan. Lanjutkan?"
                          data-confirm-ok="Ya, Selesai &amp; Terbitkan SPTJM"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                        <input type="hidden" name="status" value="selesai">
                        <button type="submit"
                                class="rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                            Tetapkan Selesai
                        </button>
                    </form>
                <?php elseif ($status === 'selesai'): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_arsip&id=' . $idSppd)) ?>"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                        Arsip SPPD &rarr;
                    </a>
                <?php endif; ?>
                <?php if (!$isLocked || $isAdmin): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_form&id=' . $idSppd)) ?>"
                       class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                        <?= $isLocked ? 'Edit (Override)' : 'Edit' ?>
                    </a>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_delete')) ?>"
                          method="POST"
                          data-confirm-title="<?= $isLocked ? 'Hapus Data Terkunci (Override Admin)?' : 'Hapus Perjalanan Dinas?' ?>"
                          data-confirm="<?= SecurityHelper::e($isLocked ? 'PERINGATAN: Perjalanan ini sudah memiliki SPTJM (' . (string) ($sptjm['nomor_sptjm'] ?? '') . '). Menghapus perjalanan akan ikut menghapus arsip SPTJM (nomor urut tetap disimpan agar tidak didaur ulang).' : 'Hapus perjalanan dinas ini beserta seluruh pesertanya?') ?>"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                        <?php if ($isLocked && $isAdmin): ?>
                            <input type="hidden" name="admin_override" value="1">
                        <?php endif; ?>
                        <button type="submit"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ringkasan Informasi Umum -->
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
                <div class="line-clamp-1 text-[11px] text-slate-500">
                    <?= SecurityHelper::e((string) ($trip['mak_uraian'] ?? '')) ?>
                </div>
                <?php if (!empty($trip['pejabat_ppk_nama']) || !empty($trip['pejabat_bendahara_nama'])): ?>
                    <div class="mt-1 truncate text-[10px] text-slate-400">
                        PPK: <?= SecurityHelper::e((string) ($trip['pejabat_ppk_nama'] ?? '-')) ?>
                        &middot; Bend: <?= SecurityHelper::e((string) ($trip['pejabat_bendahara_nama'] ?? '-')) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Biaya</div>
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
                    Total biaya saat ini (<strong class="font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah($totalBiaya)) ?></strong>) berbeda dari nilai SPTJM (<strong class="font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) ($sptjm['jumlah'] ?? 0))) ?></strong>) pada nomor <span class="font-mono font-semibold"><?= SecurityHelper::e((string) ($sptjm['nomor_sptjm'] ?? '-')) ?></span>.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Daftar Dokumen (Compact List — overflow-visible agar dropdown Unduh tidak terpotong) -->
    <section class="overflow-visible rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                Daftar Dokumen (<?= count($docCards) ?> dokumen)
            </h3>
            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e(SPPD_JENIS_LABELS[$jenis] ?? ucfirst($jenis)) ?>
            </span>
        </div>

        <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
            <?php foreach ($docCards as $idx => $card): ?>
                <?php
                $isReady = !empty($card['ready']);
                $docTitle = (string) ($card['title'] ?? 'Dokumen');
                $docSub = (string) ($card['subtitle'] ?? '');
                $canvasUrl = (string) ($card['url'] ?? '#');
                $previewUrl = (string) ($card['preview_url'] ?? $canvasUrl);
                $pdfUrl = (string) ($card['pdf_url'] ?? $previewUrl);
                $docxUrl = (string) ($card['docx_url'] ?? '#');
                ?>
                <li class="flex flex-col gap-3 px-4 py-3 transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 font-mono text-xs font-bold text-slate-700 tabular-nums dark:bg-slate-800 dark:text-slate-200">
                            <?= $idx + 1 ?>
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-xs font-bold text-slate-900 dark:text-white">
                                <?= SecurityHelper::e($docTitle) ?>
                            </div>
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                <?= SecurityHelper::e($docSub) ?>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-1.5 sm:justify-end">
                        <?php if ($isReady): ?>
                            <button type="button"
                                    data-doc-preview-btn
                                    data-preview-url="<?= SecurityHelper::e($previewUrl) ?>"
                                    data-preview-title="<?= SecurityHelper::e($docTitle) ?>"
                                    data-edit-url="<?= SecurityHelper::e($canvasUrl) ?>"
                                    data-docx-url="<?= SecurityHelper::e($docxUrl) ?>"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-2.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-500/35 dark:bg-sky-500/15 dark:text-sky-300">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Pratinjau</span>
                            </button>

                            <a href="<?= SecurityHelper::e($canvasUrl) ?>"
                               class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-amber-700 px-2.5 text-xs font-semibold text-white transition hover:bg-amber-800">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit Canvas</span>
                            </a>

                            <div class="relative" data-doc-dl-wrap>
                                <button type="button"
                                        data-doc-dl-toggle
                                        aria-haspopup="menu"
                                        aria-expanded="false"
                                        class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                    <span>Unduh</span>
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div role="menu"
                                     data-doc-dl-menu
                                     class="absolute right-0 z-30 mt-1.5 hidden w-44 origin-top-right rounded-xl border border-slate-200 bg-white py-1 shadow-xl ring-1 ring-slate-900/5 dark:border-slate-700 dark:bg-slate-900 dark:ring-white/10">
                                    <button type="button"
                                            role="menuitem"
                                            data-doc-dl-pdf
                                            data-pdf-url="<?= SecurityHelper::e($pdfUrl) ?>"
                                            data-doc-title="<?= SecurityHelper::e($docTitle) ?>"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">PDF</span>
                                        <span>Unduh PDF</span>
                                    </button>
                                    <a href="<?= SecurityHelper::e($docxUrl) ?>"
                                       role="menuitem"
                                       class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <span class="rounded bg-blue-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">DOC</span>
                                        <span>Unduh Word (.docx)</span>
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="inline-flex h-8 cursor-not-allowed items-center rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 text-[11px] font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800">
                                <?= empty($card['unlocked']) ? 'Menunggu SPTJM' : 'Segera Tersedia' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <!-- 3. Daftar Peserta & Rincian Biaya -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Daftar Peserta &amp; Rincian Biaya (<?= count($peserta) ?> orang, <?= (int) ($trip['jumlah_peserta_ikut_biaya'] ?? 0) ?> ikut biaya)
                </h3>
                <?php if ($kat === 'operasi_sar'): ?>
                    <span class="mt-0.5 inline-flex rounded bg-orange-50 px-2 py-0.5 text-[11px] font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                        Operasi SAR hanya membayarkan Uang Harian
                    </span>
                <?php elseif ($isUhOnly): ?>
                    <span class="mt-0.5 inline-flex rounded bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                        Mode biaya: Uang Harian Saja
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
            <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-700">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    <tr>
                        <th class="px-2 py-2 text-left">No</th>
                        <th class="px-2 py-2 text-left">Pegawai / NIP</th>
                        <th class="px-2 py-2 text-left">Peran</th>
                        <th class="px-2 py-2 text-center">Ikut</th>
                        <th class="px-2 py-2 text-right">Uang Harian</th>
                        <?php if (!$isUhOnly): ?>
                            <th class="px-2 py-2 text-right">Penginapan</th>
                            <th class="px-2 py-2 text-right">Transport</th>
                            <th class="px-2 py-2 text-right">Biaya Lain</th>
                        <?php endif; ?>
                        <th class="px-2 py-2 text-left">Rekening</th>
                        <th class="px-2 py-2 text-right">Total</th>
                        <th class="px-2 py-2 text-center">Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    <?php
                    $canMandiriDoc = ($jenis === 'mandiri') && DocumentCanvasService::hasHandler('sppd_mandiri');
                    $canVisumDoc = ($jenis === 'mandiri') && DocumentCanvasService::hasHandler('sppd_visum');
                    $canRincianDoc = !$isUhOnly && DocumentCanvasService::hasHandler('sppd_rincian_biaya');
                    ?>
                    <?php foreach ($peserta as $i => $p): ?>
                        <?php
                        $ikut = (int) ($p['ikut_biaya'] ?? 0) === 1;
                        $idPeserta = (int) ($p['id_peserta'] ?? 0);
                        $legs = is_array($p['transport_rincian'] ?? null) ? $p['transport_rincian'] : [];
                        $inapSat = (float) ($p['penginapan_satuan'] ?? 0);
                        ?>
                        <tr class="align-top <?= $ikut ? '' : 'opacity-60 text-slate-400' ?>">
                            <td class="px-2 py-2 font-mono tabular-nums"><?= $i + 1 ?></td>
                            <td class="px-2 py-2">
                                <div class="font-semibold <?= $ikut ? 'text-slate-900 dark:text-white' : '' ?>"><?= SecurityHelper::e((string) ($p['nama_lengkap'] ?? '-')) ?></div>
                                <div class="font-mono text-[10px] text-slate-500">
                                    <?= SecurityHelper::e((string) ($p['nip'] ?? '-')) ?>
                                    <?= !empty($p['pangkat_golongan']) ? ' · ' . SecurityHelper::e((string) $p['pangkat_golongan']) : '' ?>
                                </div>
                            </td>
                            <td class="px-2 py-2">
                                <span class="rounded px-2 py-0.5 text-[10px] font-bold <?= ($p['peran'] ?? '') === 'utama' ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' ?>">
                                    <?= ($p['peran'] ?? '') === 'utama' ? 'Utama' : 'Pengikut' ?>
                                </span>
                            </td>
                            <td class="px-2 py-2 text-center">
                                <?php if ($ikut): ?>
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Ya</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-300">Tidak</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-2 py-2 text-right font-mono tabular-nums">
                                <?= SecurityHelper::e($formatRupiah((float) ($p['uang_harian_total'] ?? 0))) ?>
                                <?php if ($ikut): ?>
                                    <div class="text-[10px] text-slate-400"><?= (int) ($p['jumlah_hari'] ?? 0) ?> &times; <?= SecurityHelper::e($formatRupiah((float) ($p['uang_harian_satuan'] ?? 0))) ?></div>
                                    <?php if (!empty($p['tgl_uang_harian'])): ?>
                                        <div class="font-sans text-[10px] text-slate-400"><?= SecurityHelper::e((string) $p['tgl_uang_harian']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <?php if (!$isUhOnly): ?>
                                <td class="px-2 py-2 text-right font-mono tabular-nums">
                                    <?= SecurityHelper::e($formatRupiah((float) ($p['biaya_penginapan'] ?? 0))) ?>
                                    <?php if ($ikut && $inapSat > 0): ?>
                                        <div class="text-[10px] text-slate-400"><?= (int) ($p['jumlah_malam'] ?? 0) ?> &times; <?= SecurityHelper::e($formatRupiah($inapSat)) ?></div>
                                    <?php endif; ?>
                                    <?php if ($ikut && !empty($p['tgl_penginapan'])): ?>
                                        <div class="font-sans text-[10px] text-slate-400"><?= SecurityHelper::e((string) $p['tgl_penginapan']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-2 py-2 text-right font-mono tabular-nums">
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
                                <td class="px-2 py-2 text-right font-mono tabular-nums"><?= SecurityHelper::e($formatRupiah((float) ($p['biaya_lain'] ?? 0))) ?></td>
                            <?php endif; ?>
                            <td class="px-2 py-2 font-mono text-[11px]">
                                <?= SecurityHelper::e((string) ($p['no_rekening_snapshot'] ?? '-')) ?>
                                <?php if (!empty($p['nama_bank_snapshot'])): ?>
                                    <div class="font-sans text-[10px] text-slate-500"><?= SecurityHelper::e((string) $p['nama_bank_snapshot']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-2 py-2 text-right font-mono font-bold tabular-nums <?= $ikut ? 'text-slate-900 dark:text-white' : '' ?>">
                                <?= SecurityHelper::e($formatRupiah((float) ($p['total_biaya'] ?? 0))) ?>
                            </td>
                            <td class="whitespace-nowrap px-2 py-2 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    <?php if ($canMandiriDoc && $idPeserta > 0): ?>
                                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=doc_canvas&doc_type=sppd_mandiri&ref_id=' . $idSppd . '&sub_id=' . $idPeserta)) ?>"
                                           class="rounded border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/35 dark:bg-sky-500/15 dark:text-sky-300">
                                            SPD
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($canVisumDoc && $idPeserta > 0): ?>
                                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=doc_canvas&doc_type=sppd_visum&ref_id=' . $idSppd . '&sub_id=' . $idPeserta)) ?>"
                                           class="rounded border border-violet-200 bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700 hover:bg-violet-100 dark:border-violet-500/35 dark:bg-violet-500/15 dark:text-violet-300">
                                            Visum
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($canRincianDoc && $idPeserta > 0): ?>
                                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=doc_canvas&doc_type=sppd_rincian_biaya&ref_id=' . $idSppd . '&sub_id=' . $idPeserta)) ?>"
                                           class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-300">
                                            Rincian Biaya
                                        </a>
                                    <?php endif; ?>
                                    <?php if ((!$canMandiriDoc && !$canVisumDoc && !$canRincianDoc) || $idPeserta <= 0): ?>
                                        <span class="text-[10px] text-slate-400">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800/80">
                    <tr>
                        <td colspan="<?= $isUhOnly ? 6 : 9 ?>" class="px-2 py-2.5 text-right text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Total Biaya Keseluruhan</td>
                        <td class="px-2 py-2.5 text-right font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah($totalBiaya)) ?></td>
                        <td class="px-2 py-2.5"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>

<!-- Preview Document Modal (<dialog>) -->
<dialog id="modalSppdDocPreview"
        class="w-[96vw] max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
        <h3 id="sppdDocPreviewTitle" class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen</h3>
        <div class="flex shrink-0 items-center gap-2">
            <a id="sppdDocPreviewDocx" href="#" class="btn-secondary">Unduh Word</a>
            <a id="sppdDocPreviewEdit" href="#" class="rounded-lg bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-800">Edit di Canvas</a>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>
    </div>
    <iframe id="sppdDocPreviewFrame"
            title="Pratinjau Dokumen Word-Canvas"
            src="about:blank"
            class="block h-[80vh] w-full border-0 bg-slate-100"></iframe>
</dialog>
