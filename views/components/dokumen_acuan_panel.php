<?php
declare(strict_types=1);

/**
 * Reusable authenticated PDF reference panel ("Dokumen Acuan").
 * Expects variables:
 *   - string $acuanModul ('master_sbu' | 'master_mak' | 'master_jra' | 'master_klasifikasi')
 *   - array<int, array<string, mixed>> $acuanList
 *   - int $acuanDefaultTahun
 *   - string $acuanTitle
 *   - string $acuanSubtitle
 *   - string $acuanPlaceholderJudul
 *   - string $acuanPlaceholderNomor
 */
$acuanModul = (string) ($acuanModul ?? 'master_sbu');
$acuanList = is_array($acuanList ?? null) ? $acuanList : [];
$acuanDefaultTahun = (int) ($acuanDefaultTahun ?? SppdModel::currentYearWita());
$acuanTitle = (string) ($acuanTitle ?? 'Dokumen Acuan PDF');
$acuanSubtitle = (string) ($acuanSubtitle ?? 'Dokumen referensi resmi dapat dipratinjau langsung sebagai acuan.');
$acuanPlaceholderJudul = (string) ($acuanPlaceholderJudul ?? 'Standar Biaya Masukan (SBM) Tahun Anggaran 2026');
$acuanPlaceholderNomor = (string) ($acuanPlaceholderNomor ?? 'PMK No. 32 Tahun 2025');

$acuanSafeId = preg_replace('/[^a-zA-Z0-9_]/', '_', $acuanModul) ?: 'acuan';
$fmtBytes = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }
    return $bytes . ' B';
};

$activeDoc = null;
foreach ($acuanList as $docRow) {
    if ((int) ($docRow['tahun_anggaran'] ?? 0) === $acuanDefaultTahun) {
        $activeDoc = $docRow;
        break;
    }
}
if ($activeDoc === null && $acuanList !== []) {
    $activeDoc = $acuanList[0];
}
?>
<section class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900" data-acuan-panel="<?= SecurityHelper::e($acuanSafeId) ?>">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex min-w-0 items-center gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
            </span>
            <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                <span class="font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($acuanTitle) ?></span>
                <?php if ($activeDoc !== null): ?>
                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        TA <?= (int) $activeDoc['tahun_anggaran'] ?>
                    </span>
                    <span class="max-w-[280px] truncate text-slate-500 dark:text-slate-400" title="<?= SecurityHelper::e((string) $activeDoc['judul']) ?>">
                        <?= SecurityHelper::e((string) $activeDoc['judul']) ?>
                        (<?= SecurityHelper::e($fmtBytes((int) $activeDoc['file_size'])) ?>)
                    </span>
                <?php else: ?>
                    <span class="text-slate-400 dark:text-slate-500">Belum ada PDF acuan</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-1.5">
            <?php if ($activeDoc !== null):
                $viewUrl = AppUrlHelper::url('?action=file_view&scope=acuan_keuangan&id=' . (int) $activeDoc['id_acuan']);
                $dlUrl = AppUrlHelper::url('?action=file_view&scope=acuan_keuangan&id=' . (int) $activeDoc['id_acuan'] . '&variant=download');
                ?>
                <button type="button"
                        data-acuan-preview="<?= SecurityHelper::e($acuanSafeId) ?>"
                        data-acuan-url="<?= SecurityHelper::e($viewUrl) ?>"
                        data-acuan-dl="<?= SecurityHelper::e($dlUrl) ?>"
                        data-acuan-title="<?= SecurityHelper::e((string) $activeDoc['judul']) ?>"
                        data-acuan-nomor="<?= SecurityHelper::e((string) ($activeDoc['nomor_dokumen'] ?? '')) ?>"
                        class="btn-secondary py-1.5">
                    Pratinjau
                </button>
            <?php endif; ?>
            <button type="button"
                    data-acuan-upload-open="<?= SecurityHelper::e($acuanSafeId) ?>"
                    class="btn-secondary py-1.5">
                <?= $activeDoc !== null ? 'Ganti' : 'Unggah PDF' ?>
            </button>
        </div>
    </div>

    <?php if (count($acuanList) > 1): ?>
        <details class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-700 dark:bg-slate-800/40">
            <summary class="cursor-pointer select-none text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                Riwayat Dokumen Acuan Tersimpan (<?= count($acuanList) ?> berkas)
            </summary>
            <div class="mt-2 divide-y divide-slate-200 dark:divide-slate-700">
                <?php foreach ($acuanList as $docItem):
                    $itemId = (int) $docItem['id_acuan'];
                    $itemView = AppUrlHelper::url('?action=file_view&scope=acuan_keuangan&id=' . $itemId);
                    $itemDl = AppUrlHelper::url('?action=file_view&scope=acuan_keuangan&id=' . $itemId . '&variant=download');
                    ?>
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-xs">
                        <div class="min-w-0">
                            <span class="mr-1.5 rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">TA <?= (int) $docItem['tahun_anggaran'] ?></span>
                            <span class="font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) $docItem['judul']) ?></span>
                            <?php if (!empty($docItem['nomor_dokumen'])): ?>
                                <span class="ml-1 text-slate-500 dark:text-slate-400">(<?= SecurityHelper::e((string) $docItem['nomor_dokumen']) ?>)</span>
                            <?php endif; ?>
                            <div class="font-mono text-[10px] text-slate-500 dark:text-slate-400">
                                <?= SecurityHelper::e((string) $docItem['nama_file_asli']) ?> &middot; <?= SecurityHelper::e($fmtBytes((int) $docItem['file_size'])) ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    data-acuan-preview="<?= SecurityHelper::e($acuanSafeId) ?>"
                                    data-acuan-url="<?= SecurityHelper::e($itemView) ?>"
                                    data-acuan-dl="<?= SecurityHelper::e($itemDl) ?>"
                                    data-acuan-title="<?= SecurityHelper::e((string) $docItem['judul']) ?>"
                                    data-acuan-nomor="<?= SecurityHelper::e((string) ($docItem['nomor_dokumen'] ?? '')) ?>"
                                    class="rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300">
                                Pratinjau
                            </button>
                            <a href="<?= SecurityHelper::e($itemDl) ?>"
                               class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                Unduh
                            </a>
                            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=acuan_delete')) ?>"
                                  method="POST"
                                  data-confirm-title="Hapus Dokumen Acuan?"
                                  data-confirm-text="<?= SecurityHelper::e('Hapus berkas acuan ' . (string) $docItem['judul'] . '?') ?>"
                                  data-confirm-btn="Ya, Hapus">
                                <?= CsrfHelper::field() ?>
                                <input type="hidden" name="id_acuan" value="<?= $itemId ?>">
                                <input type="hidden" name="modul_redirect" value="<?= SecurityHelper::e($acuanModul) ?>">
                                <button type="submit"
                                        class="rounded-md border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>
</section>

<!-- PDF Preview Dialog (lazy-loaded iframe) -->
<dialog id="modalAcuanPreview_<?= SecurityHelper::e($acuanSafeId) ?>"
        class="w-full max-w-6xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex flex-col p-4">
        <div class="mb-3 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 id="acuanPrevTitle_<?= SecurityHelper::e($acuanSafeId) ?>" class="truncate text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen Acuan</h3>
                <p id="acuanPrevNomor_<?= SecurityHelper::e($acuanSafeId) ?>" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="acuanPrevTab_<?= SecurityHelper::e($acuanSafeId) ?>"
                   href="#"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Tab Baru
                </a>
                <a id="acuanPrevDl_<?= SecurityHelper::e($acuanSafeId) ?>"
                   href="#"
                   class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Unduh
                </a>
                <button type="button" data-acuan-close-preview="<?= SecurityHelper::e($acuanSafeId) ?>" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <iframe id="acuanPrevFrame_<?= SecurityHelper::e($acuanSafeId) ?>"
                src="about:blank"
                title="Pratinjau Dokumen Acuan PDF"
                class="h-[75vh] w-full rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<!-- Upload / Replace Reference PDF Dialog -->
<dialog id="modalAcuanUpload_<?= SecurityHelper::e($acuanSafeId) ?>"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=acuan_upload')) ?>"
          method="POST"
          enctype="multipart/form-data"
          class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="modul" value="<?= SecurityHelper::e($acuanModul) ?>">

        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Unggah Dokumen Acuan PDF</h3>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="space-y-3.5">
            <div>
                <label for="acuan_judul_<?= SecurityHelper::e($acuanSafeId) ?>" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Dokumen <span class="text-rose-500">*</span></label>
                <input type="text" id="acuan_judul_<?= SecurityHelper::e($acuanSafeId) ?>" name="judul" maxlength="200" required
                       placeholder="<?= SecurityHelper::e($acuanPlaceholderJudul) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="acuan_nomor_<?= SecurityHelper::e($acuanSafeId) ?>" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Dokumen / Peraturan</label>
                    <input type="text" id="acuan_nomor_<?= SecurityHelper::e($acuanSafeId) ?>" name="nomor_dokumen" maxlength="120"
                           placeholder="<?= SecurityHelper::e($acuanPlaceholderNomor) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="acuan_tahun_<?= SecurityHelper::e($acuanSafeId) ?>" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">TA <span class="text-rose-500">*</span></label>
                    <input type="number" id="acuan_tahun_<?= SecurityHelper::e($acuanSafeId) ?>" name="tahun_anggaran" min="2000" max="2155" required value="<?= $acuanDefaultTahun ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>
            <div>
                <label for="acuan_file_<?= SecurityHelper::e($acuanSafeId) ?>" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Berkas PDF (.pdf, maks. 25 MB) <span class="text-rose-500">*</span></label>
                <input type="file" id="acuan_file_<?= SecurityHelper::e($acuanSafeId) ?>" name="file_pdf" accept=".pdf,application/pdf" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role">Simpan Dokumen Acuan</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const key = <?= json_encode($acuanSafeId) ?>;
    const prevDlg = document.getElementById('modalAcuanPreview_' + key);
    const prevFrame = document.getElementById('acuanPrevFrame_' + key);
    const prevTitle = document.getElementById('acuanPrevTitle_' + key);
    const prevNomor = document.getElementById('acuanPrevNomor_' + key);
    const prevTab = document.getElementById('acuanPrevTab_' + key);
    const prevDl = document.getElementById('acuanPrevDl_' + key);
    const uploadDlg = document.getElementById('modalAcuanUpload_' + key);

    document.querySelectorAll('[data-acuan-preview="' + key + '"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!prevDlg || !prevFrame) return;
            const url = btn.dataset.acuanUrl || 'about:blank';
            const dl = btn.dataset.acuanDl || url;
            if (prevTitle) prevTitle.textContent = btn.dataset.acuanTitle || 'Pratinjau Dokumen Acuan';
            if (prevNomor) prevNomor.textContent = btn.dataset.acuanNomor || '';
            if (prevTab) prevTab.href = url;
            if (prevDl) prevDl.href = dl;
            prevFrame.src = url;
            prevDlg.showModal();
        });
    });

    const resetFrame = function () {
        if (prevFrame) prevFrame.src = 'about:blank';
    };

    document.querySelectorAll('[data-acuan-close-preview="' + key + '"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            resetFrame();
            if (prevDlg) prevDlg.close();
        });
    });

    if (prevDlg) {
        prevDlg.addEventListener('close', resetFrame);
    }

    document.querySelectorAll('[data-acuan-upload-open="' + key + '"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (uploadDlg) uploadDlg.showModal();
        });
    });
});
</script>
