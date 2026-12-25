<?php
declare(strict_types=1);

$docs = is_array($docs ?? null) ? $docs : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$years = is_array($years ?? null) ? $years : [];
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
    $isPerm = ($tglRet === '' || $tglRet === '0000-00-00');
    $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
    $fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=download');
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $tglSurat);
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-filter-sifatret="<?= $isPerm ? 'permanen' : 'berjangka' ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-400"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></div>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judul) ?></div>
        </td>
        <td class="whitespace-nowrap">
            <span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglSurat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSurat)) ?>
        </td>
        <td class="whitespace-nowrap text-xs tabular-nums" data-sort-value="<?= $isPerm ? '9999-12-31' : SecurityHelper::e($tglRet) ?>">
            <?php if ($isPerm): ?>
                <span class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">
                    Permanen
                </span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglRet)) ?>
                </span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        data-pdf-preview="<?= SecurityHelper::e($fileViewUrl) ?>"
                        data-pdf-download="<?= SecurityHelper::e($fileDownloadUrl) ?>"
                        data-pdf-title="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Lihat
                </button>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=edit_dokumen&id=' . $id . '&from=arsip_aktif')) ?>"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                    Edit
                </a>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_arsip_aktif';
$dtSearchPlaceholder = 'Cari arsip aktif...';
$dtFilters = [
    ['key' => 'sifatret', 'label' => 'Retensi', 'options' => ['berjangka' => 'Berjangka', 'permanen' => 'Permanen']],
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
];
$dtPills = ['key' => 'kategori', 'items' => $pillItems];
$dtSelectable = false;
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Perihal / Judul', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tanggal Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Masa Berlaku', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Tidak ada dokumen arsip aktif saat ini.';
?>
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Dokumen aktif yang masih dalam masa retensi atau ditetapkan <strong>Permanen</strong>. Pemeriksaan jatuh tempo dilakukan otomatis (WITA).
        </p>
        <div class="flex flex-wrap gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif')) ?>"
               class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">
                Lihat Arsip Inaktif &rarr;
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip')) ?>" class="btn-role text-xs">+ Input Arsip</a>
        </div>
    </div>

    <?php if ($movedCount > 0): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <strong><?= $movedCount ?> dokumen</strong> telah melewati masa retensi dan dipindahkan otomatis ke
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif')) ?>" class="font-semibold underline">Arsip Inaktif</a>.
        </div>
    <?php endif; ?>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<dialog id="aktif-pdf-modal"
        class="h-[88vh] w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
            <h3 id="aktif-pdf-title" class="truncate text-sm font-bold">Pratinjau Dokumen PDF</h3>
            <div class="flex items-center gap-2">
                <a id="aktif-pdf-download" href="#" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Unduh</a>
                <button type="button" data-close-aktif-pdf aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <iframe id="aktif-pdf-frame" src="" title="Pratinjau PDF" class="w-full flex-1 bg-slate-100 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('aktif-pdf-modal');
    const frame = document.getElementById('aktif-pdf-frame');
    const titleEl = document.getElementById('aktif-pdf-title');
    const dlLink = document.getElementById('aktif-pdf-download');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-pdf-preview]');
        if (btn && modal) {
            frame.src = btn.getAttribute('data-pdf-preview') || '';
            titleEl.textContent = btn.getAttribute('data-pdf-title') || 'Pratinjau PDF';
            dlLink.href = btn.getAttribute('data-pdf-download') || '#';
            modal.showModal();
        } else if (e.target.closest('[data-close-aktif-pdf]') && modal && modal.open) {
            frame.src = '';
            modal.close();
        }
    });
    if (modal) {
        modal.addEventListener('close', function () { frame.src = ''; });
        modal.addEventListener('click', function (e) { if (e.target === modal) { frame.src = ''; modal.close(); } });
    }
});
</script>
