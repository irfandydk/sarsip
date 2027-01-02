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

$badgeToneMap = [
    'amber' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'indigo' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
    'slate' => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
];
$skkaadBadgeMap = [
    'Biasa' => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'Terbatas' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'Rahasia' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    'Sangat Rahasia' => 'border-red-300 bg-red-100 text-red-800 dark:border-red-500/40 dark:bg-red-500/20 dark:text-red-200',
];

ob_start();
foreach ($docs as $row):
    $id = (int) ($row['id_doc'] ?? 0);
    $nomor = (string) ($row['nomor_surat'] ?? '-');
    $judul = (string) ($row['judul'] ?? '-');
    $kat = (string) ($row['kategori'] ?? '-');
    $klas = (string) ($row['kode_klasifikasi'] ?? '');
    $tglSurat = (string) ($row['tgl_surat'] ?? '');
    $idBerkas = !empty($row['id_berkas']) ? (int) $row['id_berkas'] : 0;
    $berkasGrup = (string) ($row['berkas_grup_primer'] ?? '');
    $berkasNo = (int) ($row['berkas_no_berkas'] ?? 0);
    $berkasJudul = (string) ($row['berkas_judul'] ?? '');
    $skkaad = (string) ($row['skkaad'] ?? 'Biasa');
    $isVital = (int) ($row['is_vital'] ?? 0) === 1;
    $statusMeta = RetentionService::displayStatusMeta($row);
    $badgeCls = $badgeToneMap[$statusMeta['tone']] ?? $badgeToneMap['slate'];
    $skCls = $skkaadBadgeMap[$skkaad] ?? $skkaadBadgeMap['Biasa'];
    $tglRet = $idBerkas > 0
        ? trim((string) ($row['berkas_tgl_akhir_aktif'] ?? ''))
        : trim((string) ($row['tgl_retensi'] ?? ''));
    $tahun = strlen($tglSurat) >= 4 ? substr($tglSurat, 0, 4) : '';
    $sortRet = ($tglRet !== '' && $tglRet !== '0000-00-00') ? $tglRet : ($statusMeta['code'] === 'menunggu_tutup' ? '9999-12-30' : '9999-12-31');
    $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
    $fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=download');
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $tglSurat . ' ' . $berkasGrup . ' ' . $berkasJudul . ' ' . $skkaad);
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-filter-sifatret="<?= SecurityHelper::e($statusMeta['code']) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-400"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></div>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judul) ?></div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1 text-[10px]">
                <?php if ($idBerkas > 0): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas)) ?>"
                       title="<?= SecurityHelper::e($berkasJudul) ?>"
                       class="rounded bg-blue-50 px-1.5 py-0.5 font-mono font-semibold text-blue-700 hover:underline dark:bg-blue-500/15 dark:text-blue-300">
                        <?= SecurityHelper::e($berkasGrup . ' #' . $berkasNo) ?>
                    </a>
                <?php else: ?>
                    <span class="rounded bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Belum diberkaskan</span>
                <?php endif; ?>
                <span class="rounded-full border px-1.5 py-0.5 font-semibold <?= $skCls ?>"><?= SecurityHelper::e($skkaad) ?></span>
                <?php if ($isVital): ?>
                    <span class="rounded bg-orange-100 px-1.5 py-0.5 font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">Vital</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap">
            <span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglSurat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSurat)) ?>
        </td>
        <td class="whitespace-nowrap text-xs tabular-nums" data-sort-value="<?= SecurityHelper::e($sortRet) ?>">
            <?php if ($statusMeta['code'] === 'menunggu_tutup'): ?>
                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $badgeCls ?>">
                    <?= SecurityHelper::e($statusMeta['label']) ?>
                </span>
            <?php elseif ($statusMeta['code'] === 'permanen'): ?>
                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $badgeCls ?>">
                    <?= SecurityHelper::e($statusMeta['label']) ?>
                </span>
            <?php else: ?>
                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $badgeCls ?>">
                    <?= ($tglRet !== '' && $tglRet !== '0000-00-00') ? 's.d. ' . SecurityHelper::e(DateHelper::formatIndo($tglRet)) : SecurityHelper::e($statusMeta['label']) ?>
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
$jenisOpts = [];
foreach ($jenisList as $jn) {
    $name = (string) ($jn['nama_jenis'] ?? '');
    if ($name !== '') {
        $jenisOpts[$name] = $name;
    }
}
$dtFilters = [
    ['key' => 'kategori', 'label' => 'Jenis Naskah', 'options' => $jenisOpts],
    ['key' => 'sifatret', 'label' => 'Status', 'options' => [
        'aktif' => 'Aktif (Berjangka)',
        'menunggu_tutup' => 'Menunggu tutup berkas',
        'permanen' => 'Permanen',
    ]],
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
];
$dtPills = [];
$dtSelectable = false;
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Perihal / Berkas / SKKAAD', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tanggal Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Masa Berlaku / Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Tidak ada dokumen arsip aktif saat ini.';
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Dokumen arsip yang masih berada dalam masa retensi aktif atau berstatus permanen.
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas')) ?>" class="btn-secondary h-9">
                Kelola Berkas
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif')) ?>" class="btn-secondary h-9">
                Arsip Inaktif &rarr;
            </a>
            <button type="button"
                    popovertarget="dd_aktif_create"
                    aria-expanded="false"
                    class="btn-role action-dd-trigger h-9 px-3.5 text-xs">
                <span>+ Input Arsip</span>
                <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div id="dd_aktif_create" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip&mode=internal')) ?>" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-new">INT</span>
                    <span class="min-w-0">
                        <span class="block">Input Arsip Internal</span>
                        <span class="action-dd-sub">SK, SPRIN, ND, Surat Keluar, dll.</span>
                    </span>
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_arsip&mode=masuk')) ?>" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-csv">MSK</span>
                    <span class="min-w-0">
                        <span class="block">Input Surat Masuk</span>
                        <span class="action-dd-sub">Naskah dari instansi eksternal</span>
                    </span>
                </a>
            </div>
        </div>
    </div>

    <?php if ($movedCount > 0): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <strong><?= $movedCount ?> dokumen/berkas</strong> telah melewati masa retensi dan dipindahkan otomatis ke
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
