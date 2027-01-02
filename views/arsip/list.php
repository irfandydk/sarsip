<?php
declare(strict_types=1);

$docs = is_array($docs ?? null) ? $docs : [];
$sppdDocIds = is_array($sppdDocIds ?? null) ? $sppdDocIds : [];
$isAdministrator = !empty($isAdministrator);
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
    $tglTerima = (string) ($row['tgl_terima'] ?? '');
    $idBerkas = !empty($row['id_berkas']) ? (int) $row['id_berkas'] : 0;
    $berkasGrup = (string) ($row['berkas_grup_primer'] ?? '');
    $berkasNo = (int) ($row['berkas_no_berkas'] ?? 0);
    $berkasJudul = (string) ($row['berkas_judul'] ?? '');
    $skkaad = (string) ($row['skkaad'] ?? 'Biasa');
    $isVital = (int) ($row['is_vital'] ?? 0) === 1;
    $statusMeta = RetentionService::displayStatusMeta($row);
    $statusCls = $badgeToneMap[$statusMeta['tone']] ?? $badgeToneMap['slate'];
    $skCls = $skkaadBadgeMap[$skkaad] ?? $skkaadBadgeMap['Biasa'];
    $effectiveRetDate = $idBerkas > 0
        ? trim((string) ($row['berkas_tgl_akhir_aktif'] ?? ''))
        : trim((string) ($row['tgl_retensi'] ?? ''));
    $asal = (string) ($row['asal_surat'] ?? '');
    $tujuan = (string) ($row['tujuan_surat'] ?? '');
    $signedHash = trim((string) ($row['signed_file_hash'] ?? ''));
    $totalSigners = (int) ($row['total_signers'] ?? 0);
    $signedCount = (int) ($row['signed_count'] ?? 0);
    $hasFile = trim((string) ($row['file_path'] ?? '')) !== '';
    $tahun = strlen($tglSurat) >= 4 ? substr($tglSurat, 0, 4) : '';
    $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
    $fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=download');
    $isSppdRef = isset($sppdDocIds[$id]);
    $isRoleRestricted = !$isAdministrator && (
        strtolower(trim((string) ($row['status_retensi'] ?? ''))) === 'inaktif'
        || strtolower(trim((string) ($row['nasib_akhir'] ?? ''))) === 'permanen'
    );
    $isDeletable = ($idBerkas <= 0) && !$isSppdRef && !$isRoleRestricted;
    $lockDeleteTitle = $idBerkas > 0
        ? 'Dokumen sudah diberkaskan — lepaskan lewat Kelola Berkas atau proses penyusutan lewat Arsip Inaktif'
        : ($isSppdRef
            ? 'Dokumen sedang dirujuk oleh perjalanan dinas (E-SPPD) dan tidak dapat dihapus'
            : 'Penghapusan permanen arsip inaktif/permanen hanya dapat dilakukan oleh administrator');
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $asal . ' ' . $tujuan . ' ' . $tglSurat . ' ' . $berkasGrup . ' ' . $berkasJudul . ' ' . $skkaad);
    ?>
    <tr data-row-id="<?= $id ?>"
        data-deletable="<?= $isDeletable ? '1' : '0' ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-status="<?= SecurityHelper::e($statusMeta['code']) ?>"
        data-filter-skkaad="<?= SecurityHelper::e($skkaad) ?>"
        data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td data-dt-no-hl>
            <input type="checkbox"
                   class="dt-row-check h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary"
                   value="<?= $id ?>"
                   aria-label="Pilih dokumen <?= SecurityHelper::e($nomor) ?>">
        </td>
        <td class="max-w-[190px]">
            <div class="break-all font-mono text-[11px] font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 font-mono text-[10px] text-slate-400">
                <?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?>
                <?php if ($signedHash !== ''): ?>
                    &middot; <span class="font-sans font-semibold text-emerald-600 dark:text-emerald-400">QR Signed</span>
                <?php elseif ($totalSigners > 0): ?>
                    &middot; <span class="font-sans text-amber-600 dark:text-amber-400">TTD <?= $signedCount ?>/<?= $totalSigners ?></span>
                <?php endif; ?>
            </div>
        </td>
        <td class="max-w-[230px]">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100" title="<?= SecurityHelper::e($judul) ?>">
                <?= SecurityHelper::e($judul) ?>
            </div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1 text-[10px]">
                <?php if ($idBerkas > 0): ?>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas . '&from=surat_arsip')) ?>"
                       title="<?= SecurityHelper::e($berkasJudul) ?>"
                       class="rounded bg-blue-50 px-1.5 py-0.5 font-mono font-semibold text-blue-700 hover:underline dark:bg-blue-500/15 dark:text-blue-300">
                        <?= SecurityHelper::e($berkasGrup . ' #' . $berkasNo) ?>
                    </a>
                <?php else: ?>
                    <span class="rounded bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Belum diberkaskan</span>
                <?php endif; ?>
                <?php if ($isSppdRef): ?>
                    <span class="rounded bg-indigo-50 px-1.5 py-0.5 font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">E-SPPD</span>
                <?php endif; ?>
                <span class="rounded-full border px-1.5 py-0.5 font-semibold <?= $skCls ?>"><?= SecurityHelper::e($skkaad) ?></span>
                <?php if ($isVital): ?>
                    <span class="rounded bg-orange-100 px-1.5 py-0.5 font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">Vital</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="max-w-[130px]">
            <span class="badge-role text-[10px] leading-tight"><?= SecurityHelper::e($kat) ?></span>
        </td>
        <td class="whitespace-nowrap text-[11px] text-slate-600 tabular-nums dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglSurat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSurat)) ?>
            <?php if ($tglTerima !== '' && $tglTerima !== '0000-00-00'): ?>
                <div class="text-[10px] text-slate-400">Terima: <?= SecurityHelper::e(DateHelper::formatIndo($tglTerima)) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-[11px] tabular-nums">
            <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $statusCls ?>">
                <?= SecurityHelper::e($statusMeta['label']) ?>
            </span>
            <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                <?php if ($effectiveRetDate !== '' && $effectiveRetDate !== '0000-00-00'): ?>
                    s.d. <?= SecurityHelper::e(DateHelper::formatIndo($effectiveRetDate)) ?>
                <?php elseif ($statusMeta['code'] === 'menunggu_tutup'): ?>
                    Berkas terbuka
                <?php elseif ($statusMeta['code'] === 'permanen'): ?>
                    Tanpa batas
                <?php else: ?>
                    -
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1">
                <?php if ($hasFile): ?>
                    <button type="button"
                            data-pdf-preview="<?= SecurityHelper::e($fileViewUrl) ?>"
                            data-pdf-download="<?= SecurityHelper::e($fileDownloadUrl) ?>"
                            data-pdf-title="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Lihat
                    </button>
                <?php else: ?>
                    <span class="rounded bg-slate-100 px-1.5 py-1 text-[10px] italic text-slate-500 dark:bg-slate-800 dark:text-slate-400">PDF dihapus</span>
                <?php endif; ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=edit_dokumen&id=' . $id . '&from=data_dokumen')) ?>"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300 dark:hover:bg-blue-500/20">
                    Edit
                </a>
                <?php if (!$isDeletable): ?>
                    <button type="button"
                            disabled
                            title="<?= SecurityHelper::e($lockDeleteTitle) ?>"
                            class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                        Hapus
                    </button>
                <?php else: ?>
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
                                class="rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_arsip_list';
$dtSearchPlaceholder = 'Cari nomor surat, perihal, berkas, SKKAAD, atau klasifikasi...';
$jenisOpts = [];
foreach ($jenisList as $jn) {
    $name = (string) ($jn['nama_jenis'] ?? '');
    if ($name !== '') {
        $jenisOpts[$name] = $name;
    }
}
$dtFilters = [
    ['key' => 'kategori', 'label' => 'Jenis Naskah', 'options' => $jenisOpts],
    ['key' => 'status', 'label' => 'Status', 'options' => [
        'aktif' => 'Aktif',
        'menunggu_tutup' => 'Menunggu tutup berkas',
        'inaktif' => 'Inaktif',
        'permanen' => 'Permanen',
        'musnah' => 'Musnah',
    ]],
    ['key' => 'skkaad', 'label' => 'SKKAAD', 'options' => [
        'Biasa' => 'Biasa',
        'Terbatas' => 'Terbatas',
        'Rahasia' => 'Rahasia',
        'Sangat Rahasia' => 'Sangat Rahasia',
    ]],
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
];
$dtPills = [];
$dtSelectable = true;
$dtBulkActionsHtml = '
    <button type="button" data-bulk-action="zip" data-dt-target="dt_arsip_list"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        Unduh ZIP Terpilih
    </button>
    <button type="button" data-bulk-action="delete" data-dt-target="dt_arsip_list"
            class="rounded-lg border border-red-300 bg-red-600 px-3 py-1 text-xs font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:border-slate-300 disabled:bg-slate-200 disabled:text-slate-500 dark:disabled:border-slate-700 dark:disabled:bg-slate-800 dark:disabled:text-slate-400">
        Musnahkan Terpilih
    </button>';
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Perihal / Berkas / SKKAAD', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status & Retensi', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada dokumen arsip yang tersimpan.';
?>
<div class="space-y-4">
    <!-- Top Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Seluruh arsip naskah dinas internal dan surat masuk beserta status retensi dan tanda tangan QR.
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas')) ?>" class="btn-secondary h-9">
                Kelola Berkas
            </a>
            <button type="button"
                    popovertarget="dd_arsip_create"
                    aria-expanded="false"
                    class="btn-role action-dd-trigger h-9 px-3.5 text-xs">
                <span>+ Input Arsip</span>
                <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div id="dd_arsip_create" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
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

    <!-- Compact KPI Strip -->
    <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Dokumen</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Arsip Aktif</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"><?= (int) $stats['aktif'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Arsip Inaktif</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-red-600 tabular-nums dark:text-red-400"><?= (int) $stats['inaktif'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">TTD QR Selesai</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-blue-600 tabular-nums dark:text-blue-400"><?= (int) $stats['signed'] ?></div>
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
    const bulkDeleteBtn = document.querySelector('[data-bulk-action="delete"][data-dt-target="dt_arsip_list"]');

    function getSelectedDeletableCount() {
        const ids = window.DataTablePro ? window.DataTablePro.getSelectedIds('dt_arsip_list') : [];
        let deletable = 0;
        ids.forEach(function (id) {
            const row = document.querySelector('#dt_arsip_list tr[data-row-id="' + id + '"]');
            if (row && row.getAttribute('data-deletable') === '1') deletable++;
        });
        return { total: ids.length, deletable: deletable };
    }

    function syncBulkDeleteState() {
        if (!bulkDeleteBtn) return;
        const info = getSelectedDeletableCount();
        const blocked = info.total > 0 && info.deletable === 0;
        bulkDeleteBtn.disabled = blocked;
        bulkDeleteBtn.title = blocked
            ? 'Semua dokumen terpilih sudah diberkaskan, dirujuk E-SPPD, atau memerlukan role administrator'
            : (info.deletable < info.total
                ? 'Hanya ' + info.deletable + ' dari ' + info.total + ' dokumen terpilih yang dapat dihapus langsung'
                : 'Musnahkan dokumen lepas terpilih');
    }

    document.addEventListener('change', function (e) {
        if (e.target && (e.target.classList.contains('dt-row-check') || e.target.hasAttribute('data-dt-select-all'))) {
            setTimeout(syncBulkDeleteState, 0);
        }
    });

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-dt-bulk-clear]')) {
            setTimeout(syncBulkDeleteState, 0);
        }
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
            if (bulkBtn.disabled) return;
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
                const info = getSelectedDeletableCount();
                if (info.deletable === 0) {
                    window.showToast('Tidak ada dokumen terpilih yang dapat dihapus langsung.', 'warning', 'Aksi Ditolak');
                    return;
                }
                const confirmMsg = info.deletable < info.total
                    ? info.deletable + ' dokumen lepas akan dihapus permanen. ' + (info.total - info.deletable) + ' dokumen lainnya (diberkaskan/E-SPPD/inaktif) akan dilewati.'
                    : info.deletable + ' dokumen beserta berkas PDF fisiknya akan dihapus secara permanen.';
                window.confirmAction({
                    title: 'Musnahkan Dokumen Terpilih?',
                    text: confirmMsg,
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
