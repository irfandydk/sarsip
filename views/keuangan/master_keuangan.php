<?php
declare(strict_types=1);

$activeTab = in_array((string) ($activeTab ?? 'sbu'), MasterKeuanganController::TABS, true)
    ? (string) $activeTab
    : 'sbu';

$mkTabs = [
    'sbu' => ['label' => 'Master SBU / SBM', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
    'mak' => ['label' => 'Master Akun / MAK', 'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4'],
    'dipa' => ['label' => 'DIPA & Penomoran', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
];
$mkTahun = (int) ($tahun ?? YearContextHelper::currentYearWita());
$mkTahunList = is_array($tahunList ?? null) && $tahunList !== [] ? $tahunList : [$mkTahun];
?>
<div class="space-y-4">
    <!-- Unified Header Row: Tabs + Contextual Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
        <div class="inline-flex flex-wrap rounded-xl border border-slate-200 bg-slate-100/90 p-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800/80" role="tablist" aria-label="Sub Halaman Master Keuangan">
            <?php foreach ($mkTabs as $tKey => $tMeta): ?>
                <?php $isActive = ($activeTab === $tKey); ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_keuangan&tab=' . $tKey)) ?>"
                   role="tab"
                   aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition <?= $isActive ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' ?>">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($tMeta['icon']) ?>"/>
                    </svg>
                    <span><?= SecurityHelper::e($tMeta['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($activeTab === 'sbu'): ?>
                <button type="button"
                        popovertarget="dd_sbu_actions"
                        aria-expanded="false"
                        class="btn-role action-dd-trigger h-9 px-3.5 text-xs">
                    <span>+ Tambah / Impor Tarif</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_sbu_actions" popover="auto" data-action-dd-panel class="action-dd-panel w-60">
                    <button type="button" data-sbu-create data-schema="jaldis_kota" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-new">KOT</span>
                        <span class="min-w-0">
                            <span class="block">Tarif Jaldis per Kota</span>
                            <span class="action-dd-sub">Uang harian, penginapan &amp; transport</span>
                        </span>
                    </button>
                    <button type="button" data-sbu-create data-schema="uang_saku_kegiatan" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-csv">SAK</span>
                        <span class="min-w-0">
                            <span class="block">Tarif Uang Saku Kegiatan</span>
                            <span class="action-dd-sub">Operasi SAR, latihan &amp; siaga</span>
                        </span>
                    </button>
                    <hr class="action-dd-sep" aria-hidden="true">
                    <button type="button" id="btnOpenImportSbm" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span class="min-w-0">
                            <span class="block">Import SBM (PDF PMK)</span>
                            <span class="action-dd-sub">Ekstrak tarif dari dokumen PMK</span>
                        </span>
                    </button>
                </div>
            <?php elseif ($activeTab === 'mak'): ?>
                <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex items-center gap-1.5">
                    <input type="hidden" name="page" value="master_keuangan">
                    <input type="hidden" name="tab" value="mak">
                    <label for="mak_filter_tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">TA</label>
                    <select id="mak_filter_tahun"
                            name="tahun"
                            onchange="this.form.submit()"
                            class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 font-mono text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <?php foreach ($mkTahunList as $yr): ?>
                            <option value="<?= (int) $yr ?>" <?= (int) $yr === $mkTahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <button type="button"
                        popovertarget="dd_mak_actions"
                        aria-expanded="false"
                        class="btn-role action-dd-trigger h-9 px-3.5 text-xs">
                    <span>+ Tambah / Impor MAK</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_mak_actions" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                    <button type="button" data-mak-create class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-new">MAK</span>
                        <span class="min-w-0">
                            <span class="block">Tambah Akun / MAK</span>
                            <span class="action-dd-sub">Input manual kode &amp; pagu</span>
                        </span>
                    </button>
                    <hr class="action-dd-sep" aria-hidden="true">
                    <button type="button" id="btnOpenImportRkks" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                        <span class="min-w-0">
                            <span class="block">Import RKKS (PDF)</span>
                            <span class="action-dd-sub">Ekstrak pagu &amp; akun DIPA</span>
                        </span>
                    </button>
                </div>
            <?php else: ?>
                <button type="button" id="btn-add-dipa" class="btn-role h-9 shrink-0 px-3.5 text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah DIPA TA Baru
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($activeTab === 'sbu'): ?>
        <?php require SARSIP_ROOT . '/views/keuangan/master_sbu.php'; ?>
    <?php elseif ($activeTab === 'mak'): ?>
        <?php require SARSIP_ROOT . '/views/keuangan/master_mak.php'; ?>
    <?php else: ?>
        <?php require SARSIP_ROOT . '/views/keuangan/master_dipa.php'; ?>
    <?php endif; ?>
</div>
