<?php
declare(strict_types=1);

/**
 * Reusable Data Table Pro component wrapper.
 * Expected variables:
 *   $dtId              (string) unique id
 *   $dtSearchPlaceholder (string) optional
 *   $dtFilters         (array) optional list of ['key' => ..., 'label' => ..., 'options' => [val => label]]
 *   $dtPills           (array) optional ['key' => ..., 'items' => [['value' => 'ALL', 'label' => 'Semua'], ...]]
 *   $dtSelectable      (bool) optional
 *   $dtBulkActionsHtml (string) optional pre-escaped HTML for bulk actions
 *   $dtPageSize        (int) optional default 10
 *   $dtColumns         (array) optional [['label' => ..., 'sortable' => bool, 'type' => 'text'|'number', 'class' => ...]]
 *   $dtRowsHtml        (string) optional pre-rendered <tr> rows (escaped by caller)
 *   $dtEmptyText       (string) optional
 */
$dtId = isset($dtId) && is_string($dtId) && $dtId !== '' ? $dtId : 'dt_pro_' . bin2hex(random_bytes(3));
$dtSearchPlaceholder = (string) ($dtSearchPlaceholder ?? 'Cari data...');
$dtFilters = is_array($dtFilters ?? null) ? $dtFilters : [];
$dtPills = is_array($dtPills ?? null) ? $dtPills : [];
// Deduplicate & auto-promote overcrowded pill strips (> 5 items) into compact filter dropdowns
if (!empty($dtPills['items']) && is_array($dtPills['items'])) {
    $dtPillKey = (string) ($dtPills['key'] ?? 'kategori');
    $dtExistingFilterKeys = array_map(
        static fn (array $f): string => (string) ($f['key'] ?? ''),
        $dtFilters
    );
    if (in_array($dtPillKey, $dtExistingFilterKeys, true)) {
        $dtPills = [];
    } elseif (count($dtPills['items']) > 5) {
        $dtPromotedOpts = [];
        foreach ($dtPills['items'] as $pItem) {
            $pVal = (string) ($pItem['value'] ?? '');
            if ($pVal === '' || $pVal === 'ALL') {
                continue;
            }
            $dtPromotedOpts[$pVal] = (string) ($pItem['label'] ?? $pVal);
        }
        if ($dtPromotedOpts !== []) {
            array_unshift($dtFilters, [
                'key' => $dtPillKey,
                'label' => (string) ($dtPills['label'] ?? ucfirst(str_replace(['_', '-'], ' ', $dtPillKey))),
                'options' => $dtPromotedOpts,
            ]);
        }
        $dtPills = [];
    }
}
$dtSelectable = !empty($dtSelectable);
$dtPageSize = in_array((int) ($dtPageSize ?? 10), [10, 15, 25, 50, 100], true) ? (int) ($dtPageSize ?? 10) : 10;
$dtColumns = is_array($dtColumns ?? null) ? $dtColumns : [];
$dtColCount = count($dtColumns) + ($dtSelectable ? 1 : 0);
$dtEmptyText = (string) ($dtEmptyText ?? 'Tidak ada data yang cocok.');
$dtRowsString = (string) ($dtRowsHtml ?? '');
$dtApproxRows = substr_count($dtRowsString, '<tr');
$dtStartLoading = $dtApproxRows > 0;
$dtSkeletonRows = $dtStartLoading ? min($dtApproxRows, min($dtPageSize, 8)) : 0;
$dtSkeletonCols = max(2, min($dtColCount, 6));
$dtSkWidths = ['w-14', 'w-40', 'w-28', 'w-24', 'w-20', 'w-16'];
?>
<div class="dt-pro-card"
     id="<?= SecurityHelper::e($dtId) ?>_wrap"
     data-dt-root
     data-dt-state="<?= $dtStartLoading ? 'loading' : 'ready' ?>"
     <?= $dtStartLoading ? 'aria-busy="true"' : '' ?>
     data-dt-selectable="<?= $dtSelectable ? 'true' : 'false' ?>"
     data-dt-page-size-default="<?= $dtPageSize ?>">

    <!-- Toolbar: Search + Multi-Filter + Reset -->
    <div class="dt-pro-toolbar">
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
            <div class="relative w-full min-w-[160px] flex-1 sm:max-w-[220px]">
                <svg class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="search"
                       id="<?= SecurityHelper::e($dtId) ?>_search"
                       name="dt_search"
                       data-dt-search
                       placeholder="<?= SecurityHelper::e($dtSearchPlaceholder) ?>"
                       aria-label="<?= SecurityHelper::e($dtSearchPlaceholder) ?>"
                       class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-7 text-xs text-slate-800 placeholder-slate-400 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500 dark:focus:ring-slate-700">
                <button type="button"
                        data-dt-search-clear
                        aria-label="Hapus pencarian"
                        class="hidden absolute right-1 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <?php foreach ($dtFilters as $filter): ?>
                <?php $filterKey = (string) ($filter['key'] ?? ''); ?>
                <select id="<?= SecurityHelper::e($dtId) ?>_filter_<?= SecurityHelper::e($filterKey) ?>"
                        name="dt_filter_<?= SecurityHelper::e($filterKey) ?>"
                        data-dt-filter="<?= SecurityHelper::e($filterKey) ?>"
                        aria-label="<?= SecurityHelper::e((string) ($filter['label'] ?? 'Filter')) ?>"
                        class="h-9 min-w-[116px] max-w-[170px] rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-700 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:focus:ring-slate-700">
                    <option value="">Semua <?= SecurityHelper::e((string) ($filter['label'] ?? '')) ?></option>
                    <?php foreach (($filter['options'] ?? []) as $optVal => $optLabel): ?>
                        <option value="<?= SecurityHelper::e((string) $optVal) ?>"><?= SecurityHelper::e((string) $optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endforeach; ?>

            <?php if ($dtFilters !== [] || $dtPills !== []): ?>
                <button type="button"
                        data-dt-reset
                        class="inline-flex h-9 shrink-0 items-center whitespace-nowrap rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Reset Filter
                </button>
            <?php endif; ?>
        </div>

        <div class="flex shrink-0 items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400">
            <label for="<?= SecurityHelper::e($dtId) ?>_size" class="whitespace-nowrap">Baris:</label>
            <select id="<?= SecurityHelper::e($dtId) ?>_size"
                    data-dt-page-size
                    data-modal-picker="off"
                    class="h-9 rounded-lg border border-slate-300 bg-white px-2 text-xs font-medium text-slate-700 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <?php foreach ([10, 15, 25, 50, 100] as $sz): ?>
                    <option value="<?= $sz ?>" <?= $dtPageSize === $sz ? 'selected' : '' ?>><?= $sz ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if (!empty($dtPills['items']) && is_array($dtPills['items'])): ?>
        <?php $pillKey = (string) ($dtPills['key'] ?? 'kategori'); ?>
        <div class="dt-pro-pills-bar">
            <?php foreach ($dtPills['items'] as $idx => $pill): ?>
                <?php $pVal = (string) ($pill['value'] ?? 'ALL'); ?>
                <button type="button"
                        data-dt-pill="<?= SecurityHelper::e($pillKey) ?>"
                        data-dt-pill-value="<?= SecurityHelper::e($pVal) ?>"
                        aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
                        class="shrink-0 rounded-full border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-600 transition hover:bg-slate-100 aria-pressed:border-role-primary aria-pressed:bg-role-soft aria-pressed:text-role-soft-text dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    <?= SecurityHelper::e((string) ($pill['label'] ?? $pVal)) ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($dtSelectable): ?>
        <div data-dt-bulk-bar aria-hidden="true" class="dt-pro-bulk-bar hidden">
            <div class="flex items-center gap-2">
                <span data-dt-bulk-count class="font-semibold">0 data dipilih</span>
                <button type="button" data-dt-bulk-clear class="underline hover:opacity-80">Batal pilih</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?= $dtBulkActionsHtml ?? '' ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="dt-pro-scroll">
        <table id="<?= SecurityHelper::e($dtId) ?>" class="dt-pro-table">
            <thead>
                <tr>
                    <?php if ($dtSelectable): ?>
                        <th class="w-10" data-dt-no-hl>
                            <input type="checkbox" id="<?= SecurityHelper::e($dtId) ?>_select_all" data-dt-select-all aria-label="Pilih semua baris" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                        </th>
                    <?php endif; ?>
                    <?php foreach ($dtColumns as $col): ?>
                        <?php
                        $sortable = !empty($col['sortable']);
                        $colType = (string) ($col['type'] ?? 'text');
                        $colClass = (string) ($col['class'] ?? '');
                        ?>
                        <th class="<?= SecurityHelper::e($colClass) ?>"
                            <?= $sortable ? 'data-sortable="true" aria-sort="none"' : '' ?>
                            data-type="<?= SecurityHelper::e($colType) ?>">
                            <span class="inline-flex items-center gap-1">
                                <?= SecurityHelper::e((string) ($col['label'] ?? '')) ?>
                                <?php if ($sortable): ?>
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400" aria-hidden="true">↕</span>
                                <?php endif; ?>
                            </span>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?= $dtRowsString ?>
                <tr class="dt-empty-row hidden">
                    <td colspan="<?= max(1, $dtColCount) ?>" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        <?= SecurityHelper::e($dtEmptyText) ?>
                    </td>
                </tr>
            </tbody>
        </table>
        <?php if ($dtStartLoading): ?>
            <div class="dt-pro-skeleton" aria-hidden="true">
                <?php for ($sr = 0; $sr < $dtSkeletonRows; $sr++): ?>
                    <div class="flex items-center gap-4 border-b border-slate-100 px-3 py-3 dark:border-slate-800/80">
                        <?php for ($sc = 0; $sc < $dtSkeletonCols; $sc++): ?>
                            <?php $skW = $dtSkWidths[$sc % count($dtSkWidths)]; ?>
                            <div class="sk-shimmer h-3.5 <?= $sc === 1 ? 'flex-1 max-w-[220px]' : $skW ?>"></div>
                        <?php endfor; ?>
                    </div>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="dt-pro-footer">
        <div data-dt-summary class="tabular-nums">Menampilkan 0 data</div>
        <div data-dt-pagination class="flex flex-wrap items-center gap-1"></div>
        <span data-dt-live-status class="sr-only" aria-live="polite"></span>
    </div>
</div>
