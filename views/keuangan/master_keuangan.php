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
?>
<div class="space-y-6">
    <!-- Tab Navigation Master Keuangan -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 dark:border-slate-800" role="tablist" aria-label="Sub Halaman Master Keuangan">
        <?php foreach ($mkTabs as $tKey => $tMeta): ?>
            <?php $isActive = ($activeTab === $tKey); ?>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_keuangan&tab=' . $tKey)) ?>"
               role="tab"
               aria-selected="<?= $isActive ? 'true' : 'false' ?>"
               class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition sm:text-sm <?= $isActive ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($tMeta['icon']) ?>"/>
                </svg>
                <span><?= SecurityHelper::e($tMeta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($activeTab === 'sbu'): ?>
        <?php require SARSIP_ROOT . '/views/keuangan/master_sbu.php'; ?>
    <?php elseif ($activeTab === 'mak'): ?>
        <?php require SARSIP_ROOT . '/views/keuangan/master_mak.php'; ?>
    <?php else: ?>
        <?php require SARSIP_ROOT . '/views/keuangan/master_dipa.php'; ?>
    <?php endif; ?>
</div>
