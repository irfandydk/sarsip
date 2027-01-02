<?php
declare(strict_types=1);

$queue = is_array($queue ?? null) ? $queue : [];
$docs = is_array($docs ?? null) ? $docs : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$categories = is_array($categories ?? null) ? $categories : [];
$pendingCount = (int) ($pendingCount ?? 0);
$signedCount = (int) ($signedCount ?? 0);
$totalQueue = count($queue);

ob_start();
foreach ($queue as $row):
    $idDoc = (int) ($row['id_doc'] ?? 0);
    $idPejabat = (int) ($row['id_pejabat'] ?? 0);
    $status = (string) ($row['status'] ?? 'pending');
    $nomor = (string) ($row['nomor_surat'] ?? '-');
    $judul = (string) ($row['judul'] ?? '-');
    $kat = (string) ($row['kategori'] ?? '-');
    $tglSurat = (string) ($row['tgl_surat'] ?? '');
    $namaPejabat = (string) ($row['nama_pejabat'] ?? '-');
    $jabatanPejabat = (string) ($row['jabatan_pejabat'] ?? '');
    $signedAt = (string) ($row['signed_at'] ?? '');
    $fileHash = trim((string) ($row['file_hash'] ?? ''));
    $variant = ($status === 'signed') ? 'signed' : 'asli';
    $viewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=' . $variant);
    $downloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=download');
    $signUrl = AppUrlHelper::url('?page=form_ttd&id=' . $idDoc . '&ttd_as=' . $idPejabat);
    $validasiUrl = $fileHash !== '' ? AppUrlHelper::url('?page=validasi_qr&hash=' . rawurlencode($fileHash)) : '';
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $namaPejabat . ' ' . $jabatanPejabat . ' ' . $status);
    ?>
    <tr data-row-id="<?= (int) ($row['id_sign'] ?? 0) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="max-w-xs">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 line-clamp-2 text-xs text-slate-600 dark:text-slate-300" title="<?= SecurityHelper::e($judul) ?>">
                <?= SecurityHelper::e($judul) ?>
            </div>
        </td>
        <td class="whitespace-nowrap">
            <span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglSurat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSurat)) ?>
        </td>
        <td class="max-w-[200px]">
            <div class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($namaPejabat) ?></div>
            <?php if ($jabatanPejabat !== ''): ?>
                <div class="truncate text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($jabatanPejabat) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-xs">
            <?php if ($status === 'signed'): ?>
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Signed
                </span>
                <?php if ($signedAt !== ''): ?>
                    <div class="mt-0.5 text-[10px] tabular-nums text-slate-400">
                        <?= SecurityHelper::e(date('d/m/Y H:i', strtotime($signedAt) ?: time())) ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Pending
                </span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-pdf-preview="<?= SecurityHelper::e($viewUrl) ?>"
                        data-pdf-download="<?= SecurityHelper::e($downloadUrl) ?>"
                        data-pdf-title="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Lihat
                </button>
                <?php if ($status === 'pending' && $idPejabat > 0): ?>
                    <a href="<?= SecurityHelper::e($signUrl) ?>"
                       class="btn-role px-3 py-1.5 text-xs">
                        Tandatangani (QR)
                    </a>
                <?php elseif ($status === 'signed'): ?>
                    <?php if ($validasiUrl !== ''): ?>
                        <a href="<?= SecurityHelper::e($validasiUrl) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25">
                            Validasi QR
                        </a>
                    <?php endif; ?>
                    <?php
                    $docSignedCnt = (int) ($row['doc_signed_count'] ?? 1);
                    $multiWarn = $docSignedCnt > 1
                        ? " Dokumen ini memiliki {$docSignedCnt} penandatangan; seluruh stempel QR akan dikembalikan ke berkas PDF asli."
                        : '';
                    ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=batal_ttd_qr')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="<?= SecurityHelper::e('Batalkan tanda tangan QR untuk ' . $nomor . ' dan kembalikan ke antrean Pending serta berkas PDF asli?' . $multiWarn) ?>"
                          data-confirm-title="Batalkan TTD QR"
                          data-confirm-ok="Ya, Batalkan QR">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
                        <input type="hidden" name="mode" value="pending">
                        <input type="hidden" name="return_page" value="tanda_tangan">
                        <button type="submit"
                                class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                            Batalkan QR
                        </button>
                    </form>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=batal_ttd_qr')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="<?= SecurityHelper::e('Hapus seluruh tanda tangan QR dan antrean penandatangan untuk ' . $nomor . '? Berkas akan dikembalikan ke PDF asli sebelum QR.' . $multiWarn) ?>"
                          data-confirm-title="Hapus TTD QR"
                          data-confirm-ok="Ya, Hapus QR"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
                        <input type="hidden" name="mode" value="hapus">
                        <input type="hidden" name="return_page" value="tanda_tangan">
                        <button type="submit"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                            Hapus QR
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_tanda_tangan';
$dtSearchPlaceholder = 'Cari nomor surat, perihal, atau pejabat...';
$dtPills = [
    'key' => 'status',
    'items' => [
        ['value' => 'ALL', 'label' => 'Semua (' . $totalQueue . ')'],
        ['value' => 'pending', 'label' => 'Belum Ditandatangani (' . $pendingCount . ')'],
        ['value' => 'signed', 'label' => 'Sudah Ditandatangani (' . $signedCount . ')'],
    ],
];
$dtFilters = [];
if ($categories !== []) {
    $dtFilters[] = ['key' => 'kategori', 'label' => 'Kategori', 'options' => $categories];
}
$dtSelectable = false;
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Dokumen', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Kategori', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tgl. Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Penandatangan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada antrean tanda tangan QR. Gunakan tombol "Tanda Tangani Dokumen" untuk memulai.';
?>

<div class="space-y-4">
    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Antrean penandatanganan elektronik QR Code dan arsip dokumen sah.
        </p>
        <button type="button"
                data-open-quick-sign
                class="btn-role inline-flex items-center gap-2 text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
            </svg>
            Tanda Tangani Dokumen
        </button>
    </div>

    <!-- KPI Strip -->
    <div class="kpi-strip grid-cols-1 sm:grid-cols-3">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Antrean TTD</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= $totalQueue ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Belum Ditandatangani</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400"><?= $pendingCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Sudah Ditandatangani</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400"><?= $signedCount ?></div>
        </div>
    </div>

    <!-- DataTable Pro -->
    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Quick Sign Dialog -->
<dialog id="quick-sign-modal"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('index.php')) ?>" method="GET" class="p-6">
        <input type="hidden" name="page" value="form_ttd">
        <div class="mb-4 flex items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Pilih Dokumen &amp; Penandatangan</h2>
            <button type="button" data-close-quick-sign aria-label="Tutup dialog"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="space-y-4">
            <div>
                <label for="quick-sign-doc" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Dokumen Arsip</label>
                <select id="quick-sign-doc" name="id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">— Pilih Dokumen —</option>
                    <?php foreach ($docs as $d): ?>
                        <option value="<?= (int) ($d['id_doc'] ?? 0) ?>">
                            <?= SecurityHelper::e((string) ($d['nomor_surat'] ?? '-') . ' — ' . (string) ($d['judul'] ?? '-')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="quick-sign-pejabat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pejabat Penandatangan</label>
                <select id="quick-sign-pejabat" name="ttd_as" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">— Pilih Pejabat Aktif —</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) ($pj['id_pejabat'] ?? 0) ?>">
                            <?= SecurityHelper::e((string) ($pj['nama_lengkap'] ?? '') . ' (' . (string) ($pj['jabatan'] ?? '') . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2">
            <button type="button" data-close-quick-sign
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">
                Lanjut Atur Posisi QR
            </button>
        </div>
    </form>
</dialog>

<!-- PDF Preview Modal (<dialog>) -->
<dialog id="ttd-pdf-modal"
        class="h-[88vh] w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
            <h3 id="ttd-pdf-title" class="truncate text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen PDF</h3>
            <div class="flex items-center gap-2">
                <a id="ttd-pdf-download" href="#"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Unduh PDF
                </a>
                <button type="button" data-close-pdf-modal aria-label="Tutup pratinjau"
                        class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
        <iframe id="ttd-pdf-frame" src="" title="Pratinjau PDF" class="w-full flex-1 bg-slate-100 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pdfModal = document.getElementById('ttd-pdf-modal');
    const pdfFrame = document.getElementById('ttd-pdf-frame');
    const pdfTitle = document.getElementById('ttd-pdf-title');
    const pdfDl = document.getElementById('ttd-pdf-download');
    const quickModal = document.getElementById('quick-sign-modal');

    document.addEventListener('click', function (e) {
        const previewBtn = e.target.closest('[data-pdf-preview]');
        if (previewBtn && pdfModal) {
            pdfFrame.src = previewBtn.getAttribute('data-pdf-preview') || '';
            pdfTitle.textContent = previewBtn.getAttribute('data-pdf-title') || 'Pratinjau PDF';
            pdfDl.href = previewBtn.getAttribute('data-pdf-download') || '#';
            pdfModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-pdf-modal]') && pdfModal && pdfModal.open) {
            pdfFrame.src = '';
            pdfModal.close();
            return;
        }
        if (e.target.closest('[data-open-quick-sign]') && quickModal) {
            quickModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-quick-sign]') && quickModal && quickModal.open) {
            quickModal.close();
        }
    });

    if (pdfModal) {
        pdfModal.addEventListener('close', function () { pdfFrame.src = ''; });
        pdfModal.addEventListener('click', function (e) {
            if (e.target === pdfModal) {
                pdfFrame.src = '';
                pdfModal.close();
            }
        });
    }
    if (quickModal) {
        quickModal.addEventListener('click', function (e) {
            if (e.target === quickModal) quickModal.close();
        });
    }
});
</script>
