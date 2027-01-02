<?php
declare(strict_types=1);

$canManage = !empty($canManage);
$unitCode = isset($unitCode) && $unitCode !== '' ? (string) $unitCode : 'SARKDI';
$activeTab = isset($activeTab) && $activeTab !== '' ? (string) $activeTab : 'ALL';
$scope = isset($scope) && $scope === 'pengadaan' ? 'pengadaan' : 'arsip';
$today = date('Y-m-d');

$pillItems = [['value' => 'ALL', 'label' => 'Semua Jenis']];
foreach ($listJenisTabs as $jt) {
    $jn = (string) ($jt['nama_jenis'] ?? '');
    if ($jn !== '') {
        $pillItems[] = ['value' => $jn, 'label' => $jn];
    }
}

ob_start();
foreach ($nomorList as $row):
    $id = (int) ($row['id_penomoran'] ?? 0);
    $nomor = (string) ($row['nomor_surat'] ?? '');
    $tgl = (string) ($row['tanggal'] ?? '');
    $tahun = strlen($tgl) >= 4 ? substr($tgl, 0, 4) : '';
    $kat = (string) ($row['kategori'] ?? '');
    $klas = (string) ($row['kode_klasifikasi'] ?? '');
    $perihal = (string) ($row['perihal'] ?? '');
    $tujuan = (string) ($row['tujuan_surat'] ?? '');
    $sifat = (string) ($row['sifat_surat'] ?? '');
    $status = (string) ($row['status_terpakai'] ?? 'belum');
    $ref = is_array($row['reference'] ?? null) ? $row['reference'] : [
        'documents' => false,
        'sppd' => false,
        'pengadaan_active' => false,
        'pengadaan_cancelled' => false,
        'surat_dinas' => false,
        'orphan' => false,
    ];
    $statusBadge = 'Belum Dipakai';
    $statusBadgeClass = 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300';
    $statusTitle = 'Nomor belum dipakai.';
    if ($status === 'sudah') {
        if (!empty($ref['orphan'])) {
            $statusBadge = 'Yatim (Orphan)';
            $statusBadgeClass = 'border-red-200 bg-red-50 text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300';
            $statusTitle = 'Nomor berstatus terpakai tetapi tidak dirujuk dokumen arsip, E-SPPD, paket kontrak pengadaan, maupun Surat Dinas.';
        } elseif (!empty($ref['pengadaan_cancelled'])) {
            $statusBadge = 'Kontrak Dibatalkan';
            $statusBadgeClass = 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300';
            $statusTitle = 'Nomor masih dirujuk paket kontrak pengadaan yang dibatalkan (dapat dipulihkan).';
        } elseif (!empty($ref['pengadaan_active'])) {
            $statusBadge = 'Terpakai (Pengadaan)';
            $statusTitle = 'Nomor dirujuk paket kontrak pengadaan aktif.';
        } elseif (!empty($ref['documents'])) {
            $statusBadge = 'Terpakai (Arsip)';
            $statusTitle = 'Nomor terpakai pada dokumen arsip.';
        } elseif (!empty($ref['sppd'])) {
            $statusBadge = 'Terpakai (E-SPPD)';
            $statusTitle = 'Nomor dirujuk perjalanan dinas (E-SPPD).';
        } elseif (!empty($ref['surat_dinas'])) {
            $statusBadge = 'Terpakai (Surat Dinas)';
            $statusTitle = 'Nomor dirujuk pada modul Surat Dinas.';
        } else {
            $statusBadge = 'Terpakai';
        }
        if ($statusBadge === 'Terpakai (Pengadaan)' || $statusBadge === 'Terpakai (Arsip)' || $statusBadge === 'Terpakai (E-SPPD)' || $statusBadge === 'Terpakai (Surat Dinas)') {
            $statusBadgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300';
        }
    }
    $blockedReason = '';
    if ($status === 'sudah' && empty($ref['orphan'])) {
        if (!empty($ref['pengadaan_cancelled'])) {
            $blockedReason = 'Nomor masih dirujuk paket kontrak yang dibatalkan. Pulihkan atau hapus permanen paket tersebut terlebih dahulu.';
        } elseif (!empty($ref['documents'])) {
            $blockedReason = 'Nomor surat sudah terpakai pada dokumen arsip dan tidak dapat dihapus.';
        } elseif (!empty($ref['sppd'])) {
            $blockedReason = 'Nomor surat dirujuk perjalanan dinas (E-SPPD) dan tidak dapat dihapus.';
        } elseif (!empty($ref['surat_dinas'])) {
            $blockedReason = 'Nomor surat masih dirujuk oleh Surat Dinas dan tidak dapat dihapus.';
        } elseif (!empty($ref['pengadaan_active'])) {
            $blockedReason = 'Nomor surat dirujuk paket kontrak pengadaan aktif dan tidak dapat dihapus.';
        } else {
            $blockedReason = 'Nomor surat tidak dapat dihapus.';
        }
    }
    $urut = (int) ($row['nomor_urut'] ?? 0);
    $searchText = trim($nomor . ' ' . $kat . ' ' . $klas . ' ' . $perihal . ' ' . $tujuan . ' ' . $sifat . ' ' . $tgl);
    ?>
    <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td data-dt-no-hl>
            <input type="checkbox"
                   class="dt-row-check h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary"
                   value="<?= $id ?>"
                   aria-label="Pilih nomor <?= SecurityHelper::e($nomor) ?>">
        </td>
        <td class="whitespace-nowrap">
            <div class="flex items-center gap-2">
                <span class="font-mono text-xs font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($nomor) ?></span>
                <?php if ($sifat !== ''): ?>
                    <span class="inline-flex rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300"
                          title="Sifat: <?= SecurityHelper::e(NumberingHelper::ALLOWED_SIFAT[$sifat] ?? $sifat) ?>">
                        <?= SecurityHelper::e($sifat) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-400">Urut #<?= str_pad((string) $urut, 3, '0', STR_PAD_LEFT) ?> &middot; <?= SecurityHelper::e($klas) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-600 tabular-nums dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tgl) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tgl)) ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="badge-role text-[11px]"><?= SecurityHelper::e($kat) ?></span>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs text-slate-800 dark:text-slate-100" title="<?= SecurityHelper::e($perihal) ?>">
                <?= SecurityHelper::e($perihal) ?>
            </div>
        </td>
        <td class="max-w-[180px] text-xs text-slate-600 dark:text-slate-300">
            <?= $tujuan !== '' ? SecurityHelper::e($tujuan) : '<span class="text-slate-400">-</span>' ?>
        </td>
        <td class="whitespace-nowrap">
            <span title="<?= SecurityHelper::e($statusTitle) ?>"
                  class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= $statusBadgeClass ?>">
                <?= SecurityHelper::e($statusBadge) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-copy-nomor="<?= SecurityHelper::e($nomor) ?>"
                        title="Salin nomor surat"
                        aria-label="Salin nomor <?= SecurityHelper::e($nomor) ?>"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    Salin
                </button>
                <?php if ($canManage): ?>
                    <?php
                    $isAdminRole = AuthHelper::role() === 'administrator';
                    $isOrphan = $status === 'sudah' && !empty($ref['orphan']);
                    $canDeleteRow = ($status !== 'sudah') || ($isOrphan && $isAdminRole);
                    $deleteTitle = $isOrphan
                        ? ($isAdminRole
                            ? 'Nomor yatim: tidak dirujuk dokumen arsip, E-SPPD, kontrak pengadaan, maupun Surat Dinas. Lepas & hapus nomor.'
                            : 'Nomor yatim hanya dapat dilepas/dihapus oleh Administrator.')
                        : ($blockedReason !== '' ? $blockedReason : 'Hapus reservasi nomor surat');
                    $confirmMsg = $isOrphan
                        ? 'Nomor surat yatim ' . $nomor . ' tidak dirujuk dokumen/kontrak mana pun. Lepas dan hapus nomor ini?'
                        : 'Hapus reservasi nomor surat ' . $nomor . '?';
                    ?>
                    <?php if ($canDeleteRow): ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=penomoran_delete')) ?>"
                              method="POST"
                              class="inline"
                              data-confirm="<?= SecurityHelper::e($confirmMsg) ?>"
                              data-confirm-title="<?= $isOrphan ? 'Lepas & Hapus Nomor Yatim' : 'Hapus Nomor Surat' ?>"
                              data-confirm-ok="<?= $isOrphan ? 'Ya, Lepas & Hapus' : 'Ya, Hapus' ?>"
                              data-confirm-danger="1">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="scope" value="<?= SecurityHelper::e($scope) ?>">
                            <input type="hidden" name="id_penomoran" value="<?= $id ?>">
                            <?php if ($isOrphan): ?>
                                <input type="hidden" name="lepas_orphan" value="1">
                            <?php endif; ?>
                            <button type="submit"
                                    title="<?= SecurityHelper::e($deleteTitle) ?>"
                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                                <?= $isOrphan ? 'Lepas &amp; Hapus' : 'Hapus' ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <button type="button"
                                disabled
                                title="<?= SecurityHelper::e($deleteTitle) ?>"
                                class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                            Hapus
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_penomoran';
$dtSearchPlaceholder = 'Cari nomor surat, perihal, tujuan, atau klasifikasi...';
$jenisOpts = [];
foreach ($listJenisTabs as $jt) {
    $jn = (string) ($jt['nama_jenis'] ?? '');
    if ($jn !== '') {
        $jenisOpts[$jn] = $jn;
    }
}
$dtFilters = [
    ['key' => 'kategori', 'label' => 'Jenis Naskah', 'options' => $jenisOpts],
    ['key' => 'status', 'label' => 'Status', 'options' => ['belum' => 'Belum Dipakai', 'sudah' => 'Terpakai']],
    ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
];
$dtPills = [];
$dtSelectable = $canManage;
$dtBulkActionsHtml = $canManage
    ? '<button type="button" id="btnBulkDeletePenomoran" class="rounded-lg border border-red-300 bg-red-600 px-3 py-1 text-xs font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:border-slate-300 disabled:bg-slate-200 disabled:text-slate-500 dark:disabled:border-slate-700 dark:disabled:bg-slate-800 dark:disabled:text-slate-400">Hapus Terpilih</button>'
    : '';
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Perihal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tujuan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada data penomoran surat internal.';
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="font-mono text-xs font-medium text-slate-500 dark:text-slate-400">
            Unit: <?= SecurityHelper::e($unitCode) ?>
        </span>
        <?php if ($canManage): ?>
            <button type="button" id="btn-open-generate" class="btn-role shrink-0 text-xs">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Generate Nomor Baru
            </button>
        <?php endif; ?>
    </div>

    <?php if (!$canManage): ?>
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/80 p-3.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <?php $readOnlyRoleLabel = ROLE_LABELS[AuthHelper::role()] ?? 'Lihat Saja'; ?>
                <strong>Mode Lihat Saja (<?= SecurityHelper::e($readOnlyRoleLabel) ?>):</strong> Anda dapat mencari dan menyalin nomor surat sebagai referensi resmi. Pembuatan dan penghapusan nomor surat hanya dapat dilakukan oleh Administrator atau Admin Arsip.
            </div>
        </div>
    <?php endif; ?>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<form id="bulk-delete-penomoran-form"
      action="<?= SecurityHelper::e(AppUrlHelper::url('?action=penomoran_bulk_delete')) ?>"
      method="POST"
      class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="scope" value="<?= SecurityHelper::e($scope) ?>">
    <div data-bulk-ids></div>
</form>

<?php if ($canManage): ?>
<!-- Modal Generate Nomor Surat (<dialog>) -->
<dialog id="modal-generate-nomor"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-generate-nomor"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=penomoran_generate')) ?>"
          method="POST"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="scope" value="<?= SecurityHelper::e($scope) ?>">

        <div class="flex items-start justify-between gap-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Generate Nomor Surat Baru</h3>
            <button type="button" data-close-generate aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="gen_kategori" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Naskah <span class="text-red-500">*</span></label>
                <select id="gen_kategori" name="kategori" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Jenis Naskah --</option>
                    <?php foreach ($listJenisGenerate as $jg): ?>
                        <?php
                        $jNama = (string) ($jg['nama_jenis'] ?? '');
                        if (NumberingHelper::isSuratMasuk($jNama)) {
                            continue;
                        }
                        ?>
                        <option value="<?= SecurityHelper::e($jNama) ?>"
                                data-kode="<?= SecurityHelper::e((string) ($jg['kode_jenis'] ?? '')) ?>"
                                data-pola="<?= SecurityHelper::e((string) ($jg['pola_nomor'] ?? '')) ?>"
                                data-butuh-sifat="<?= (int) ($jg['butuh_sifat'] ?? 0) ?>"
                                data-butuh-tujuan="<?= (int) ($jg['butuh_tujuan'] ?? 0) ?>"
                                <?= $activeTab === $jNama ? 'selected' : '' ?>>
                            <?= SecurityHelper::e($jNama) ?> (<?= SecurityHelper::e((string) ($jg['kode_jenis'] ?? '')) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="gen_tanggal" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Surat <span class="text-red-500">*</span></label>
                <input type="date" id="gen_tanggal" name="tanggal" value="<?= SecurityHelper::e($today) ?>" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div id="field-sifat-wrap" class="hidden">
            <label for="gen_sifat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Sifat Surat (Derajat Pengamanan) <span class="text-red-500">*</span></label>
            <select id="gen_sifat" name="sifat_surat" disabled
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php foreach (NumberingHelper::ALLOWED_SIFAT as $sCode => $sLabel): ?>
                    <option value="<?= SecurityHelper::e($sCode) ?>"><?= SecurityHelper::e($sCode) ?> — <?= SecurityHelper::e($sLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="gen_klasifikasi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Klasifikasi Arsip <span class="text-red-500">*</span></label>
            <select id="gen_klasifikasi" name="kode_klasifikasi" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <option value="">-- Pilih Kode Klasifikasi --</option>
                <?php foreach ($klasifikasiGroups as $grp): ?>
                    <?php
                    $items = is_array($grp['items'] ?? null) ? $grp['items'] : [];
                    if ($items === [] && !empty($grp['root_item']) && is_array($grp['root_item'])) {
                        $items = [$grp['root_item']];
                    }
                    if ($items === []) continue;
                    ?>
                    <optgroup label="<?= SecurityHelper::e((string) $grp['root_name']) ?>">
                        <?php foreach ($items as $item): ?>
                            <?php
                            $kKode = (string) ($item['kode'] ?? '');
                            $depth = max(0, count(explode('.', $kKode)) - 2);
                            $prefix = str_repeat('— ', $depth);
                            $desc = trim((string) ($item['deskripsi'] ?? ''));
                            $label = $prefix . '[' . $kKode . '] ' . (string) ($item['nama'] ?? '') . ($desc !== '' ? ' — ' . $desc : '');
                            ?>
                            <option value="<?= SecurityHelper::e($kKode) ?>"><?= SecurityHelper::e($label) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="gen_perihal" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Perihal / Hal <span class="text-red-500">*</span></label>
            <input type="text" id="gen_perihal" name="perihal" required placeholder="Masukkan perihal atau ringkasan isi surat..."
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div id="field-tujuan-wrap" class="hidden">
            <label for="gen_tujuan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tujuan Surat <span class="text-red-500">*</span></label>
            <input type="text" id="gen_tujuan" name="tujuan_surat" disabled placeholder="Kepada Yth..."
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/70">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Preview Format Nomor (Nomor Urut Ditetapkan Saat Simpan)</div>
            <div id="preview-nomor-hasil" class="mt-1 break-all font-mono text-sm font-bold text-role-soft-text tabular-nums">
                Pilih jenis naskah untuk melihat preview...
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-generate
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Generate Nomor</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<script>
(function () {
    const UNIT_CODE = <?= json_encode($unitCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const INITIAL_TAB = <?= json_encode($activeTab, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const ROMAN_MONTHS = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    function copyTextFallback(text) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            return true;
        } catch (err) {
            return false;
        } finally {
            document.body.removeChild(ta);
        }
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-copy-nomor]');
        if (!btn) return;
        const nomor = btn.getAttribute('data-copy-nomor') || '';
        if (!nomor) return;

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(nomor).then(function () {
                window.showToast('Nomor surat disalin: ' + nomor, 'success', 'Tersalin');
            }).catch(function () {
                if (copyTextFallback(nomor)) {
                    window.showToast('Nomor surat disalin: ' + nomor, 'success', 'Tersalin');
                } else {
                    window.showToast('Tidak dapat menyalin otomatis. Salin manual: ' + nomor, 'warning', 'Salin Manual');
                }
            });
        } else if (copyTextFallback(nomor)) {
            window.showToast('Nomor surat disalin: ' + nomor, 'success', 'Tersalin');
        } else {
            window.showToast('Tidak dapat menyalin otomatis. Salin manual: ' + nomor, 'warning', 'Salin Manual');
        }
    });

    // Activate filter/pill matching ?tab= query after DataTablePro initializes
    if (INITIAL_TAB && INITIAL_TAB !== 'ALL') {
        const activateTabPill = function () {
            const sel = document.querySelector('select[data-dt-filter="kategori"]');
            if (sel) {
                sel.value = INITIAL_TAB;
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.ModalPicker && typeof window.ModalPicker.refresh === 'function') {
                    window.ModalPicker.refresh(sel);
                }
                return;
            }
            const pills = document.querySelectorAll('[data-dt-pill="kategori"]');
            for (let i = 0; i < pills.length; i++) {
                if ((pills[i].getAttribute('data-dt-pill-value') || '') === INITIAL_TAB) {
                    pills[i].click();
                    break;
                }
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(activateTabPill, 0);
            });
        } else {
            setTimeout(activateTabPill, 0);
        }
    }

    // Bulk delete nomor surat terpilih
    const bulkDeleteBtn = document.getElementById('btnBulkDeletePenomoran');
    const bulkDeleteForm = document.getElementById('bulk-delete-penomoran-form');
    function tblSelectedIds() {
        return window.DataTablePro && typeof window.DataTablePro.getSelectedIds === 'function'
            ? window.DataTablePro.getSelectedIds('dt_penomoran')
            : [];
    }
    function syncBulkDeleteBtn() {
        if (bulkDeleteBtn) bulkDeleteBtn.disabled = tblSelectedIds().length === 0;
    }
    document.addEventListener('change', function (e) {
        if (e.target && (e.target.classList.contains('dt-row-check') || e.target.hasAttribute('data-dt-select-all'))) {
            setTimeout(syncBulkDeleteBtn, 0);
        }
    });
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-dt-bulk-clear]')) {
            setTimeout(syncBulkDeleteBtn, 0);
        }
        if (!e.target.closest('#btnBulkDeletePenomoran')) return;
        if (!bulkDeleteBtn || bulkDeleteBtn.disabled) return;
        const ids = tblSelectedIds();
        if (ids.length === 0) {
            window.showToast('Pilih minimal satu nomor surat terlebih dahulu.', 'warning', 'Tidak Ada Pilihan');
            return;
        }
        if (!bulkDeleteForm) return;
        const container = bulkDeleteForm.querySelector('[data-bulk-ids]');
        if (container) {
            container.textContent = '';
            ids.forEach(function (id) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'pilih[]';
                inp.value = String(id);
                container.appendChild(inp);
            });
        }
        const confirmFn = typeof window.confirmAction === 'function' ? window.confirmAction : null;
        const submitNow = function () { bulkDeleteForm.submit(); };
        if (confirmFn) {
            confirmFn({
                title: 'Hapus Nomor Surat Terpilih?',
                text: ids.length + ' nomor surat terpilih akan dihapus. Nomor terpakai/terkunci akan dilewati; nomor milik kontrak dibatalkan memerlukan hak Administrator.',
                confirmText: 'Ya, Hapus Terpilih',
                isDanger: true,
            }).then(function (ok) { if (ok) submitNow(); });
        } else {
            submitNow();
        }
    });
    setTimeout(syncBulkDeleteBtn, 0);

    const dialog = document.getElementById('modal-generate-nomor');
    if (!dialog) return;

    const openBtn = document.getElementById('btn-open-generate');
    const katEl = document.getElementById('gen_kategori');
    const tglEl = document.getElementById('gen_tanggal');
    const sifatWrap = document.getElementById('field-sifat-wrap');
    const sifatEl = document.getElementById('gen_sifat');
    const klasEl = document.getElementById('gen_klasifikasi');
    const tujuanWrap = document.getElementById('field-tujuan-wrap');
    const tujuanEl = document.getElementById('gen_tujuan');
    const previewEl = document.getElementById('preview-nomor-hasil');

    function syncDynamicFields() {
        const opt = katEl.options[katEl.selectedIndex];
        const hasOpt = opt && opt.value !== '';
        const butuhSifat = hasOpt && opt.getAttribute('data-butuh-sifat') === '1';
        const butuhTujuan = hasOpt && opt.getAttribute('data-butuh-tujuan') === '1';

        sifatWrap.classList.toggle('hidden', !butuhSifat);
        sifatEl.disabled = !butuhSifat;
        sifatEl.required = butuhSifat;

        tujuanWrap.classList.toggle('hidden', !butuhTujuan);
        tujuanEl.disabled = !butuhTujuan;
        tujuanEl.required = butuhTujuan;

        if (!hasOpt) {
            previewEl.textContent = 'Pilih jenis naskah untuk melihat preview...';
            return;
        }

        const pola = opt.getAttribute('data-pola') || '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';
        const kode = opt.getAttribute('data-kode') || 'B';
        const sifat = butuhSifat ? (sifatEl.value || 'B') : kode;
        const klas = klasEl.value || 'OPS.02.01';

        let year = String(new Date().getFullYear());
        let monthRom = ROMAN_MONTHS[new Date().getMonth() + 1] || 'I';
        if (tglEl.value && /^\d{4}-\d{2}-\d{2}$/.test(tglEl.value)) {
            const parts = tglEl.value.split('-');
            year = parts[0];
            monthRom = ROMAN_MONTHS[parseInt(parts[1], 10)] || 'I';
        }

        const tokens = {
            '{KODE}': kode,
            '{SIFAT}': sifat,
            '{URUT}': 'X',
            '{URUT3}': 'XXX',
            '{KLAS}': klas,
            '{BULAN}': monthRom,
            '{UNIT}': UNIT_CODE,
            '{TAHUN}': year,
        };
        previewEl.textContent = pola.replace(/\{(?:KODE|SIFAT|URUT3|URUT|KLAS|BULAN|UNIT|TAHUN)\}/g, function (m) {
            return Object.prototype.hasOwnProperty.call(tokens, m) ? tokens[m] : m;
        });
    }

    if (openBtn) {
        openBtn.addEventListener('click', function () {
            syncDynamicFields();
            dialog.showModal();
        });
    }
    dialog.querySelectorAll('[data-close-generate]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            dialog.close();
        });
    });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) dialog.close();
    });

    katEl.addEventListener('change', syncDynamicFields);
    sifatEl.addEventListener('change', syncDynamicFields);
    klasEl.addEventListener('change', syncDynamicFields);
    tglEl.addEventListener('change', syncDynamicFields);
    syncDynamicFields();
})();
</script>
