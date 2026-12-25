<?php
declare(strict_types=1);

$docs = is_array($docs ?? null) ? $docs : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$years = is_array($years ?? null) ? $years : [];
$stats = is_array($stats ?? null) ? $stats : ['total' => 0, 'aktif' => 0, 'inaktif' => 0, 'signed' => 0];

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
    $tglTerima = (string) ($row['tgl_terima'] ?? '');
    $tglRetensi = (string) ($row['tgl_retensi'] ?? '');
    $status = (string) ($row['status_retensi'] ?? 'aktif');
    $asal = (string) ($row['asal_surat'] ?? '');
    $tujuan = (string) ($row['tujuan_surat'] ?? '');
    $signedHash = trim((string) ($row['signed_file_hash'] ?? ''));
    $totalSigners = (int) ($row['total_signers'] ?? 0);
    $signedCount = (int) ($row['signed_count'] ?? 0);
    $tahun = strlen($tglSurat) >= 4 ? substr($tglSurat, 0, 4) : '';
    $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
    $fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=download');
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $asal . ' ' . $tujuan . ' ' . $tglSurat);
    ?>
    <tr data-row-id="<?= $id ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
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
            <div class="mt-0.5 font-mono text-[11px] text-slate-400">
                <?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?>
                <?php if ($signedHash !== ''): ?>
                    &middot; <span class="font-sans font-semibold text-emerald-600 dark:text-emerald-400">QR Signed</span>
                <?php elseif ($totalSigners > 0): ?>
                    &middot; <span class="font-sans text-amber-600 dark:text-amber-400">TTD <?= $signedCount ?>/<?= $totalSigners ?></span>
                <?php endif; ?>
            </div>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100" title="<?= SecurityHelper::e($judul) ?>">
                <?= SecurityHelper::e($judul) ?>
            </div>
            <?php if ($asal !== '' || $tujuan !== ''): ?>
                <div class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                    <?= $asal !== '' ? 'Dari: ' . SecurityHelper::e($asal) : 'Kepada: ' . SecurityHelper::e($tujuan) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglSurat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSurat)) ?>
            <?php if ($tglTerima !== '' && $tglTerima !== '0000-00-00'): ?>
                <div class="text-[10px] text-slate-400">Terima: <?= SecurityHelper::e(DateHelper::formatIndo($tglTerima)) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-xs tabular-nums">
            <?php if ($status === 'inaktif'): ?>
                <span class="inline-flex rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">
                    Inaktif
                </span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    Aktif
                </span>
            <?php endif; ?>
            <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                <?= $tglRetensi !== '' && $tglRetensi !== '0000-00-00' ? 's.d. ' . SecurityHelper::e(DateHelper::formatIndo($tglRetensi)) : 'Permanen' ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-pdf-preview="<?= SecurityHelper::e($fileViewUrl) ?>"
                        data-pdf-download="<?= SecurityHelper::e($fileDownloadUrl) ?>"
                        data-pdf-title="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Lihat
                </button>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=edit_dokumen&id=' . $id . '&from=data_dokumen')) ?>"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300 dark:hover:bg-blue-500/20">
                    Edit
                </a>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_delete')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Musnahkan arsip <?= SecurityHelper::e($nomor) ?> beserta berkas PDF fisiknya secara permanen?"
                      data-confirm-title="Musnahkan Arsip"
                      data-confirm-ok="Ya, Musnahkan"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_doc" value="<?= $id ?>">
                    <input type="hidden" name="return_page" value="data_dokumen">
                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_arsip_list';
$dtSearchPlaceholder = 'Cari nomor surat, perihal, pengirim, tujuan, atau klasifikasi...';
$dtFilters = [
    ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'inaktif' => 'Inaktif']],
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
];
$dtPills = [
    'key' => 'kategori',
    'items' => $pillItems,
];
$dtSelectable = true;
$dtBulkActionsHtml = '
    <button type="button" data-bulk-action="zip" data-dt-target="dt_arsip_list"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        Unduh ZIP Terpilih
    </button>
    <button type="button" data-bulk-action="delete" data-dt-target="dt_arsip_list"
            class="rounded-lg border border-red-300 bg-red-600 px-3 py-1 text-xs font-semibold text-white transition hover:bg-red-700">
        Musnahkan Terpilih
    </button>';
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Perihal / Ringkasan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Retensi', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada dokumen arsip yang tersimpan.';
?>
<div class="space-y-5">
    <!-- Top Actions -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Seluruh arsip naskah dinas internal dan surat masuk eksternal dengan perlindungan akses berkas terverifikasi.
        </p>
        <div class="flex flex-wrap gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip&mode=masuk')) ?>"
               class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">
                + Surat Masuk
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip&mode=internal')) ?>" class="btn-role text-xs">
                + Input Arsip Baru
            </a>
        </div>
    </div>

    <!-- Compact KPI Strip -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Dokumen</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total'] ?></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Arsip Aktif</div>
            <div class="mt-1 font-mono text-2xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"><?= (int) $stats['aktif'] ?></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Arsip Inaktif</div>
            <div class="mt-1 font-mono text-2xl font-bold text-red-600 tabular-nums dark:text-red-400"><?= (int) $stats['inaktif'] ?></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">TTD QR Selesai</div>
            <div class="mt-1 font-mono text-2xl font-bold text-blue-600 tabular-nums dark:text-blue-400"><?= (int) $stats['signed'] ?></div>
        </div>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Hidden Bulk Forms -->
<form id="bulk-zip-form" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_bulk_zip')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="return_page" value="data_dokumen">
    <div data-bulk-ids></div>
</form>
<form id="bulk-delete-form" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_bulk_delete')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="return_page" value="data_dokumen">
    <div data-bulk-ids></div>
</form>

<!-- PDF Preview Modal (<dialog>) -->
<dialog id="arsip-pdf-modal"
        class="h-[88vh] w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
            <h3 id="arsip-pdf-title" class="truncate text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen PDF</h3>
            <div class="flex items-center gap-2">
                <a id="arsip-pdf-download" href="#" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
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
        <iframe id="arsip-pdf-frame" src="" title="Pratinjau PDF" class="w-full flex-1 bg-slate-100 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('arsip-pdf-modal');
    const frame = document.getElementById('arsip-pdf-frame');
    const titleEl = document.getElementById('arsip-pdf-title');
    const dlLink = document.getElementById('arsip-pdf-download');

    document.addEventListener('click', function (e) {
        const previewBtn = e.target.closest('[data-pdf-preview]');
        if (previewBtn && modal) {
            frame.src = previewBtn.getAttribute('data-pdf-preview') || '';
            titleEl.textContent = previewBtn.getAttribute('data-pdf-title') || 'Pratinjau PDF';
            dlLink.href = previewBtn.getAttribute('data-pdf-download') || '#';
            modal.showModal();
            return;
        }
        if (e.target.closest('[data-close-pdf-modal]') && modal && modal.open) {
            frame.src = '';
            modal.close();
            return;
        }
        const bulkBtn = e.target.closest('[data-bulk-action]');
        if (bulkBtn) {
            const action = bulkBtn.getAttribute('data-bulk-action');
            const dtId = bulkBtn.getAttribute('data-dt-target');
            const ids = window.DataTablePro && dtId ? window.DataTablePro.getSelectedIds(dtId) : [];
            if (ids.length === 0) {
                window.showToast('Pilih minimal satu dokumen terlebih dahulu.', 'warning', 'Tidak Ada Pilihan');
                return;
            }
            const formId = action === 'zip' ? 'bulk-zip-form' : 'bulk-delete-form';
            const form = document.getElementById(formId);
            const container = form.querySelector('[data-bulk-ids]');
            container.textContent = '';
            ids.forEach(function (id) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'pilih[]';
                inp.value = String(id);
                container.appendChild(inp);
            });
            if (action === 'zip') {
                form.submit();
            } else {
                window.confirmAction({
                    title: 'Musnahkan Dokumen Terpilih?',
                    text: ids.length + ' dokumen beserta berkas PDF fisiknya akan dihapus secara permanen.',
                    confirmText: 'Ya, Musnahkan',
                    isDanger: true,
                }).then(function (ok) {
                    if (ok) form.submit();
                });
            }
        }
    });

    if (modal) {
        modal.addEventListener('close', function () {
            frame.src = '';
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                frame.src = '';
                modal.close();
            }
        });
    }
});
</script>
