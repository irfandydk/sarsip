<?php
declare(strict_types=1);

$docs = is_array($docs ?? null) ? $docs : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$years = is_array($years ?? null) ? $years : [];
$retentionOptions = is_array($retentionOptions ?? null) ? $retentionOptions : ['1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun', 'Permanen'];
$movedCount = (int) ($movedCount ?? 0);

$pillItems = [['value' => 'ALL', 'label' => 'Semua Jenis']];
foreach ($jenisList as $jn) {
    $name = (string) ($jn['nama_jenis'] ?? '');
    if ($name !== '') {
        $pillItems[] = ['value' => $name, 'label' => $name];
    }
}

ob_start();
foreach ($docs as $row):
    $id = (int) ($row['id_doc'] ?? 0);
    $nomor = (string) ($row['nomor_surat'] ?? '-');
    $judul = (string) ($row['judul'] ?? '-');
    $kat = (string) ($row['kategori'] ?? '-');
    $klas = (string) ($row['kode_klasifikasi'] ?? '');
    $tglSurat = (string) ($row['tgl_surat'] ?? '');
    $tglRet = (string) ($row['tgl_retensi'] ?? '');
    $tahun = strlen($tglSurat) >= 4 ? substr($tglSurat, 0, 4) : '';
    $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
    $fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=download');
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $tglSurat . ' ' . $tglRet);
    ?>
    <tr data-row-id="<?= $id ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td data-dt-no-hl>
            <input type="checkbox"
                   class="dt-row-check h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary"
                   value="<?= $id ?>"
                   aria-label="Pilih dokumen <?= SecurityHelper::e($nomor) ?>">
        </td>
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-400"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></div>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judul) ?></div>
            <div class="mt-0.5 text-[11px] font-semibold text-red-600 dark:text-red-400">Masa retensi berakhir</div>
        </td>
        <td class="whitespace-nowrap">
            <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e($kat) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-xs font-semibold text-red-600 tabular-nums dark:text-red-400"
            data-sort-value="<?= SecurityHelper::e($tglRet) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglRet)) ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <button type="button"
                        data-pdf-preview="<?= SecurityHelper::e($fileViewUrl) ?>"
                        data-pdf-download="<?= SecurityHelper::e($fileDownloadUrl) ?>"
                        data-pdf-title="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Lihat
                </button>
                <button type="button"
                        data-open-extend="<?= $id ?>"
                        data-extend-label="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    Penilaian Kembali
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_extend_retention')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Tetapkan dokumen <?= SecurityHelper::e($nomor) ?> sebagai arsip Permanen dan kembalikan ke Arsip Aktif?"
                      data-confirm-title="Tetapkan Permanen"
                      data-confirm-ok="Ya, Permanen">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_doc" value="<?= $id ?>">
                    <input type="hidden" name="opsi_retensi" value="Permanen">
                    <input type="hidden" name="return_page" value="arsip_inaktif">
                    <button type="submit"
                            class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">
                        Permanen
                    </button>
                </form>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_delete')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Musnahkan permanen arsip <?= SecurityHelper::e($nomor) ?> beserta berkas PDF fisiknya? Tindakan ini tidak dapat dibatalkan."
                      data-confirm-title="Musnahkan Arsip Inaktif"
                      data-confirm-ok="Ya, Musnahkan"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_doc" value="<?= $id ?>">
                    <input type="hidden" name="return_page" value="arsip_inaktif">
                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">
                        Musnahkan
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_arsip_inaktif';
$dtSearchPlaceholder = 'Cari arsip inaktif...';
$dtFilters = [
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
];
$dtPills = ['key' => 'kategori', 'items' => $pillItems];
$dtSelectable = true;
$dtBulkActionsHtml = '
    <button type="button" data-inaktif-bulk="zip"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        Unduh ZIP Terpilih
    </button>
    <button type="button" data-inaktif-bulk="delete"
            class="rounded-lg border border-red-300 bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">
        Musnahkan Terpilih
    </button>';
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Dokumen', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tgl Kedaluwarsa', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Tidak ada arsip inaktif yang menunggu penilaian kembali atau pemusnahan.';
?>
<div class="space-y-5">
    <div class="flex flex-col gap-3 rounded-2xl border border-red-200 bg-red-50/70 p-4 dark:border-red-500/30 dark:bg-red-500/10 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-sm font-bold text-red-900 dark:text-red-200">Pengelolaan Arsip Inaktif (Jatuh Tempo)</h3>
            <p class="mt-0.5 text-xs text-red-800/80 dark:text-red-200/80">
                Dokumen di bawah telah melewati masa retensi. Lakukan <strong>Penilaian Kembali</strong>, tetapkan <strong>Permanen</strong>, unduh arsip cadangan ZIP, atau <strong>Musnahkan</strong>.
            </p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <button type="button" data-inaktif-bulk="zip"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Unduh ZIP Terpilih
            </button>
            <button type="button" data-inaktif-bulk="delete"
                    class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">
                Musnahkan Terpilih
            </button>
        </div>
    </div>

    <?php if ($movedCount > 0): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            Sinkronisasi otomatis baru memindahkan <strong><?= $movedCount ?> dokumen</strong> jatuh tempo ke daftar ini.
        </div>
    <?php endif; ?>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Bulk Forms -->
<form id="inaktif-bulk-zip" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_bulk_zip')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="return_page" value="arsip_inaktif">
    <div data-inaktif-ids></div>
</form>
<form id="inaktif-bulk-delete" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_bulk_delete')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="return_page" value="arsip_inaktif">
    <div data-inaktif-ids></div>
</form>

<!-- Modal Penilaian Kembali (<dialog>) -->
<dialog id="modal-extend-retention"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_extend_retention')) ?>" method="POST" class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_doc" id="extend-id-doc" value="">
        <input type="hidden" name="return_page" value="arsip_inaktif">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Penilaian Kembali Retensi</h3>
                <p id="extend-doc-label" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">-</p>
            </div>
            <button type="button" data-close-extend aria-label="Tutup" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div>
            <label for="extend-opsi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Perpanjang Masa Retensi</label>
            <select id="extend-opsi" name="opsi_retensi" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php foreach ($retentionOptions as $opt): ?>
                    <option value="<?= SecurityHelper::e($opt) ?>"><?= SecurityHelper::e($opt) ?></option>
                <?php endforeach; ?>
                <option value="custom">Tanggal Kustom...</option>
            </select>
        </div>

        <div id="extend-custom-wrap" class="hidden">
            <label for="extend-custom-date" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Retensi Baru</label>
            <input type="date" id="extend-custom-date" name="tgl_retensi_custom" disabled
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-extend
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Penilaian</button>
        </div>
    </form>
</dialog>

<!-- PDF Preview Modal -->
<dialog id="inaktif-pdf-modal"
        class="h-[88vh] w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
            <h3 id="inaktif-pdf-title" class="truncate text-sm font-bold">Pratinjau Dokumen PDF</h3>
            <div class="flex items-center gap-2">
                <a id="inaktif-pdf-download" href="#" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Unduh</a>
                <button type="button" data-close-inaktif-pdf aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <iframe id="inaktif-pdf-frame" src="" title="Pratinjau PDF" class="w-full flex-1 bg-slate-100 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const extModal = document.getElementById('modal-extend-retention');
    const extIdInput = document.getElementById('extend-id-doc');
    const extLabel = document.getElementById('extend-doc-label');
    const extOpsi = document.getElementById('extend-opsi');
    const extCustomWrap = document.getElementById('extend-custom-wrap');
    const extCustomDate = document.getElementById('extend-custom-date');

    const pdfModal = document.getElementById('inaktif-pdf-modal');
    const pdfFrame = document.getElementById('inaktif-pdf-frame');
    const pdfTitle = document.getElementById('inaktif-pdf-title');
    const pdfDownload = document.getElementById('inaktif-pdf-download');

    function syncCustom() {
        const isCustom = extOpsi.value === 'custom';
        extCustomWrap.classList.toggle('hidden', !isCustom);
        extCustomDate.disabled = !isCustom;
        extCustomDate.required = isCustom;
    }
    extOpsi.addEventListener('change', syncCustom);
    syncCustom();

    document.addEventListener('click', function (e) {
        const openExt = e.target.closest('[data-open-extend]');
        if (openExt) {
            extIdInput.value = openExt.getAttribute('data-open-extend') || '';
            extLabel.textContent = openExt.getAttribute('data-extend-label') || '-';
            extOpsi.value = '1 Tahun';
            syncCustom();
            extModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-extend]') && extModal.open) {
            extModal.close();
            return;
        }

        const previewBtn = e.target.closest('[data-pdf-preview]');
        if (previewBtn) {
            pdfFrame.src = previewBtn.getAttribute('data-pdf-preview') || '';
            pdfTitle.textContent = previewBtn.getAttribute('data-pdf-title') || 'Pratinjau PDF';
            pdfDownload.href = previewBtn.getAttribute('data-pdf-download') || '#';
            pdfModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-inaktif-pdf]') && pdfModal.open) {
            pdfFrame.src = '';
            pdfModal.close();
            return;
        }

        const bulkBtn = e.target.closest('[data-inaktif-bulk]');
        if (bulkBtn) {
            const action = bulkBtn.getAttribute('data-inaktif-bulk');
            const ids = window.DataTablePro ? window.DataTablePro.getSelectedIds('dt_arsip_inaktif') : [];
            if (ids.length === 0) {
                window.showToast('Pilih minimal satu arsip inaktif terlebih dahulu.', 'warning', 'Tidak Ada Pilihan');
                return;
            }
            const form = document.getElementById(action === 'zip' ? 'inaktif-bulk-zip' : 'inaktif-bulk-delete');
            const holder = form.querySelector('[data-inaktif-ids]');
            holder.textContent = '';
            ids.forEach(function (id) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'pilih[]';
                inp.value = String(id);
                holder.appendChild(inp);
            });
            if (action === 'zip') {
                form.submit();
            } else {
                window.confirmAction({
                    title: 'Musnahkan Arsip Terpilih?',
                    text: ids.length + ' arsip inaktif beserta berkas PDF fisiknya akan dimusnahkan secara permanen.',
                    confirmText: 'Ya, Musnahkan Permanen',
                    isDanger: true,
                }).then(function (ok) {
                    if (ok) form.submit();
                });
            }
        }
    });

    pdfModal.addEventListener('close', function () { pdfFrame.src = ''; });
    pdfModal.addEventListener('click', function (e) { if (e.target === pdfModal) { pdfFrame.src = ''; pdfModal.close(); } });
    extModal.addEventListener('click', function (e) { if (e.target === extModal) extModal.close(); });
});
</script>
