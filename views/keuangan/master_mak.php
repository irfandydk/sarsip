<?php
declare(strict_types=1);

$makList = is_array($makList ?? null) ? $makList : [];
$serapanMap = is_array($serapanMap ?? null) ? $serapanMap : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$tahun = (int) ($tahun ?? SppdModel::currentYearWita());
$totalPaguTahun = (float) ($totalPaguTahun ?? 0);
$totalSerapanTahun = (float) ($totalSerapanTahun ?? 0);
$overPaguCount = (int) ($overPaguCount ?? 0);
$sisaPaguTahun = $totalPaguTahun > 0 ? ($totalPaguTahun - $totalSerapanTahun) : null;
$persenTahun = $totalPaguTahun > 0 ? round(($totalSerapanTahun / $totalPaguTahun) * 100, 1) : 0.0;

$totalAktif = 0;
$makFilterOpts = [];
$detailStore = [];
foreach ($makList as $m) {
    if ((int) ($m['is_active'] ?? 0) === 1) {
        $totalAktif++;
    }
    $km = trim((string) ($m['kode_mak'] ?? ''));
    if ($km !== '' && !isset($makFilterOpts[$km])) {
        $makFilterOpts[$km] = 'MAK ' . $km;
    }
    $mid = (int) ($m['id_mak'] ?? 0);
    if ($mid > 0) {
        $detailStore[$mid] = [
            'id_mak' => $mid,
            'kode_akun' => (string) ($m['kode_akun'] ?? ''),
            'kode_mak' => $km,
            'uraian' => (string) ($m['uraian'] ?? ''),
            'tahun_anggaran' => (int) ($m['tahun_anggaran'] ?? $tahun),
            'pagu_anggaran' => (float) ($m['pagu_anggaran'] ?? 0),
            'is_active' => (int) ($m['is_active'] ?? 0),
            'is_blokir' => (int) ($m['is_blokir'] ?? 0),
            'kode_program' => (string) ($m['kode_program'] ?? ''),
            'uraian_program' => (string) ($m['uraian_program'] ?? ''),
            'kode_kegiatan' => (string) ($m['kode_kegiatan'] ?? ''),
            'uraian_kegiatan' => (string) ($m['uraian_kegiatan'] ?? ''),
            'kode_kro' => (string) ($m['kode_kro'] ?? ''),
            'uraian_kro' => (string) ($m['uraian_kro'] ?? ''),
            'kode_ro' => (string) ($m['kode_ro'] ?? ''),
            'uraian_ro' => (string) ($m['uraian_ro'] ?? ''),
            'kode_komponen' => (string) ($m['kode_komponen'] ?? ''),
            'uraian_komponen' => (string) ($m['uraian_komponen'] ?? ''),
            'kode_subkomponen' => (string) ($m['kode_subkomponen'] ?? ''),
            'uraian_subkomponen' => (string) ($m['uraian_subkomponen'] ?? ''),
            'sumber_alokasi' => (string) ($m['sumber_alokasi'] ?? ''),
            'sumber_dana' => (string) ($m['sumber_dana'] ?? ''),
            'detil_list' => is_array($m['detil_list'] ?? null) ? $m['detil_list'] : [],
        ];
    }
}
ksort($makFilterOpts, SORT_NATURAL);

$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');

ob_start();
foreach ($makList as $idx => $row):
    $id = (int) ($row['id_mak'] ?? 0);
    $kodeAkun = (string) ($row['kode_akun'] ?? '');
    $kodeMak = (string) ($row['kode_mak'] ?? '');
    $uraian = (string) ($row['uraian'] ?? '');
    $thnRow = (int) ($row['tahun_anggaran'] ?? $tahun);
    $pagu = (float) ($row['pagu_anggaran'] ?? 0);
    $isActive = (int) ($row['is_active'] ?? 0) === 1;
    $isBlokir = (int) ($row['is_blokir'] ?? 0) === 1;

    $kodeKro = trim((string) ($row['kode_kro'] ?? ''));
    $uraianKro = trim((string) ($row['uraian_kro'] ?? ''));
    $kodeRo = trim((string) ($row['kode_ro'] ?? ''));
    $uraianRo = trim((string) ($row['uraian_ro'] ?? ''));
    $kodeKomp = trim((string) ($row['kode_komponen'] ?? ''));
    $uraianKomp = trim((string) ($row['uraian_komponen'] ?? ''));
    $kodeSub = trim((string) ($row['kode_subkomponen'] ?? ''));
    $uraianSub = trim((string) ($row['uraian_subkomponen'] ?? ''));
    $sumberAlokasi = trim((string) ($row['sumber_alokasi'] ?? ''));
    $detilList = is_array($row['detil_list'] ?? null) ? $row['detil_list'] : [];
    $hasHierarchy = ($kodeKro !== '' || $kodeRo !== '' || $kodeKomp !== '' || $kodeSub !== '' || $detilList !== []);

    $hierParts = [];
    if ($kodeKro !== '') {
        $hierParts[] = 'KRO ' . $kodeKro;
    }
    if ($kodeRo !== '') {
        $hierParts[] = 'RO ' . $kodeRo;
    }
    if ($kodeKomp !== '') {
        $hierParts[] = 'Komp ' . $kodeKomp;
    }
    if ($kodeSub !== '') {
        $hierParts[] = 'Sub ' . $kodeSub;
    }

    $sRow = $serapanMap[$id] ?? null;
    $serapan = $sRow !== null ? (float) ($sRow['total_serapan'] ?? 0) : 0.0;
    $jumlahSppd = $sRow !== null ? (int) ($sRow['jumlah_sppd'] ?? 0) : 0;
    $overPagu = ($pagu > 0.0 && $serapan > $pagu && $thnRow === $tahun);
    $persen = ($pagu > 0.0 && $thnRow === $tahun) ? min(100.0, round(($serapan / $pagu) * 100, 1)) : 0.0;
    $sisaRow = ($pagu > 0.0 && $thnRow === $tahun) ? ($pagu - $serapan) : null;
    ?>
    <tr data-filter-tahun="<?= $thnRow ?>"
        data-filter-status="<?= $isActive ? 'aktif' : 'nonaktif' ?>"
        data-filter-mak="<?= SecurityHelper::e($kodeMak) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="min-w-[210px]" data-sort-value="<?= SecurityHelper::e($kodeAkun) ?>">
            <div class="font-mono text-xs font-semibold text-slate-900 tabular-nums dark:text-slate-100"><?= SecurityHelper::e($kodeAkun) ?></div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                <span class="rounded bg-amber-50 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                    MAK <?= SecurityHelper::e($kodeMak) ?>
                </span>
                <?php if ($isBlokir): ?>
                    <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                        Blokir (*)
                    </span>
                <?php endif; ?>
                <?php if ($overPagu): ?>
                    <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                        Melebihi Pagu
                    </span>
                <?php endif; ?>
                <?php if ($sumberAlokasi !== '' && strcasecmp($sumberAlokasi, 'Base Line') !== 0): ?>
                    <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                        <?= SecurityHelper::e($sumberAlokasi) ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($hierParts !== []): ?>
                <div class="mt-1 font-mono text-[10px] text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e(implode(' · ', $hierParts)) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="min-w-[240px] text-sm text-slate-700 dark:text-slate-200">
            <div><?= SecurityHelper::e($uraian) ?></div>
            <?php if ($hasHierarchy): ?>
                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <?php if ($detilList !== []): ?>
                        <span><?= count($detilList) ?> rincian detil</span>
                    <?php endif; ?>
                    <button type="button"
                            data-mak-detail="<?= $id ?>"
                            class="font-semibold text-amber-700 hover:underline dark:text-amber-400">
                        Lihat Rincian
                    </button>
                </div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200" data-sort-value="<?= $thnRow ?>"><?= $thnRow ?></td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-semibold tabular-nums text-slate-800 dark:text-slate-100" data-sort-value="<?= number_format($pagu, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($pagu)) ?>
        </td>
        <td class="whitespace-nowrap text-right" data-sort-value="<?= number_format($serapan, 2, '.', '') ?>">
            <?php if ($thnRow === $tahun): ?>
                <div class="font-mono text-xs font-semibold tabular-nums <?= $overPagu ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' ?>">
                    <?= SecurityHelper::e($formatRupiah($serapan)) ?>
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                    <?= $jumlahSppd ?> SPPD
                    <?php if ($sisaRow !== null): ?>
                        &middot; Sisa <?= SecurityHelper::e($formatRupiah($sisaRow)) ?>
                    <?php endif; ?>
                </div>
                <?php if ($pagu > 0.0): ?>
                    <div class="mt-1 h-1.5 w-full min-w-[100px] overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div class="h-full rounded-full <?= $overPagu ? 'bg-rose-500' : ($persen >= 80 ? 'bg-amber-500' : 'bg-emerald-500') ?>"
                             style="width: <?= SecurityHelper::e((string) $persen) ?>%"></div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <span class="text-xs text-slate-400">&mdash;</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <?php if ($isActive): ?>
                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center gap-1.5">
                <?php if ($hasHierarchy): ?>
                    <button type="button"
                            data-mak-detail="<?= $id ?>"
                            class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300 dark:hover:bg-amber-500/25">
                        Detail
                    </button>
                <?php endif; ?>
                <button type="button"
                        data-mak-edit
                        data-id="<?= $id ?>"
                        data-kode-akun="<?= SecurityHelper::e($kodeAkun) ?>"
                        data-kode-mak="<?= SecurityHelper::e($kodeMak) ?>"
                        data-uraian="<?= SecurityHelper::e($uraian) ?>"
                        data-tahun="<?= $thnRow ?>"
                        data-pagu="<?= SecurityHelper::e(number_format($pagu, 0, '', '')) ?>"
                        data-active="<?= $isActive ? '1' : '0' ?>"
                        data-blokir="<?= $isBlokir ? '1' : '0' ?>"
                        data-kode-kro="<?= SecurityHelper::e($kodeKro) ?>"
                        data-uraian-kro="<?= SecurityHelper::e($uraianKro) ?>"
                        data-kode-ro="<?= SecurityHelper::e($kodeRo) ?>"
                        data-uraian-ro="<?= SecurityHelper::e($uraianRo) ?>"
                        data-kode-komponen="<?= SecurityHelper::e($kodeKomp) ?>"
                        data-uraian-komponen="<?= SecurityHelper::e($uraianKomp) ?>"
                        data-kode-subkomponen="<?= SecurityHelper::e($kodeSub) ?>"
                        data-uraian-subkomponen="<?= SecurityHelper::e($uraianSub) ?>"
                        data-sumber-alokasi="<?= SecurityHelper::e($sumberAlokasi) ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_delete')) ?>"
                      method="POST"
                      data-confirm-title="Hapus Akun / MAK?"
                      data-confirm-text="<?= SecurityHelper::e('Hapus kode akun ' . $kodeAkun . ' (' . $thnRow . ')? Akun yang sudah dipakai SPPD tidak dapat dihapus.') ?>"
                      data-confirm-btn="Ya, Hapus">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_mak" value="<?= $id ?>">
                    <input type="hidden" name="tahun_redirect" value="<?= $tahun ?>">
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$tahunFilterOpts = [];
foreach ($tahunList as $y) {
    $tahunFilterOpts[(string) $y] = (string) $y;
}
?>
<div class="space-y-6">
    <!-- Top Header & Actions -->
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 md:flex-row md:items-center md:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge-role">DIPA &amp; Klasifikasi Anggaran</span>
                <span class="text-xs text-slate-500 dark:text-slate-400">Serapan dihitung hanya dari SPPD berstatus <strong>aktif</strong> &amp; <strong>selesai</strong></span>
            </div>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Master Akun / MAK (TA <?= $tahun ?>)</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex items-center gap-2">
                <input type="hidden" name="page" value="master_mak">
                <label for="mak_filter_tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun:</label>
                <select id="mak_filter_tahun"
                        name="tahun"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <?php foreach ($tahunList as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= (int) $yr === $tahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <button type="button"
                    id="btnOpenImportRkks"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300 dark:hover:bg-amber-500/25">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12"/>
                </svg>
                Import RKKS (PDF)
            </button>
            <button type="button" data-mak-create class="btn-role">
                + Tambah Akun / MAK
            </button>
        </div>
    </section>

    <!-- Dokumen Acuan RKKS / DIPA -->
    <?php
    $acuanModul = DokumenAcuanModel::MODUL_MASTER_MAK;
    $acuanList = is_array($acuanList ?? null) ? $acuanList : [];
    $acuanDefaultTahun = $tahun;
    $acuanTitle = 'Dokumen Acuan RKKS / DIPA';
    $acuanSubtitle = 'Simpan berkas PDF Rincian Kertas Kerja Satker sebagai referensi pagu & hierarki akun.';
    $acuanPlaceholderJudul = 'Rincian Kertas Kerja Satker (RKKS) T.A. ' . $tahun;
    $acuanPlaceholderNomor = 'RKKS T.A. ' . $tahun;
    require SARSIP_ROOT . '/views/components/dokumen_acuan_panel.php';
    ?>

    <?php if ($overPaguCount > 0): ?>
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <div class="font-semibold">Peringatan Pagu Anggaran</div>
                <p class="mt-0.5 text-xs">
                    Terdapat <strong class="font-mono tabular-nums"><?= $overPaguCount ?></strong> akun/MAK pada TA <?= $tahun ?> yang realisasi serapannya melebihi pagu anggaran. Operasi SAR tetap dapat diproses; silakan koordinasikan revisi DIPA bila diperlukan.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- KPI Strip -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Akun / MAK</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= count($makList) ?></span>
                <span class="text-xs text-emerald-700 dark:text-emerald-400"><?= $totalAktif ?> aktif</span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pagu TA <?= $tahun ?></div>
            <div class="mt-1 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">
                <?= SecurityHelper::e($formatRupiah($totalPaguTahun)) ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Serapan TA <?= $tahun ?></div>
            <div class="mt-1 font-mono text-xl font-bold tabular-nums <?= ($sisaPaguTahun !== null && $sisaPaguTahun < 0) ? 'text-rose-600 dark:text-rose-400' : 'text-amber-700 dark:text-amber-400' ?>">
                <?= SecurityHelper::e($formatRupiah($totalSerapanTahun)) ?>
            </div>
            <?php if ($totalPaguTahun > 0): ?>
                <div class="mt-1 text-[11px] font-mono text-slate-500 tabular-nums dark:text-slate-400"><?= SecurityHelper::e((string) $persenTahun) ?>% dari pagu</div>
            <?php endif; ?>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Sisa Pagu TA <?= $tahun ?></div>
            <div class="mt-1 font-mono text-xl font-bold tabular-nums <?= ($sisaPaguTahun !== null && $sisaPaguTahun < 0) ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?>">
                <?= $sisaPaguTahun !== null ? SecurityHelper::e($formatRupiah($sisaPaguTahun)) : 'Belum diset' ?>
            </div>
        </div>
    </section>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableMasterMak';
    $dtSearchPlaceholder = 'Cari kode akun, KRO, RO, MAK, atau uraian...';
    $dtFilters = [
        ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunFilterOpts],
        ['key' => 'mak', 'label' => 'Kode MAK', 'options' => $makFilterOpts],
        ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
    ];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 15;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Kode Akun / Hierarki', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Uraian', 'sortable' => true, 'type' => 'text'],
        ['label' => 'TA', 'sortable' => true, 'type' => 'number', 'class' => 'w-20'],
        ['label' => 'Pagu Anggaran', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Realisasi TA ' . $tahun, 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text', 'class' => 'w-24'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-48'],
    ];
    $dtEmptyText = 'Belum ada data Master Akun / MAK.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Create / Edit Dialog -->
<dialog id="modalMakForm"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form id="formMakModal"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_update')) ?>"
          class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_mak" id="mak_id" value="">
        <input type="hidden" name="has_rkks_form" value="1">

        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 id="mak_modal_title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Akun / MAK</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Digunakan pada SPD, Uang Saku, dan item 4 SPTJM.</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="mak_kode_akun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Akun (DIPA) <span class="text-rose-500">*</span></label>
                    <input type="text" id="mak_kode_akun" name="kode_akun" maxlength="100" required
                           placeholder="3948.QHC.001.411.A.524111"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="mak_kode_mak" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode MAK <span class="text-rose-500">*</span></label>
                    <input type="text" id="mak_kode_mak" name="kode_mak" maxlength="20" required
                           placeholder="524111"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div>
                <label for="mak_uraian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Uraian <span class="text-rose-500">*</span></label>
                <input type="text" id="mak_uraian" name="uraian" maxlength="255" required
                       placeholder="Belanja Perjalanan Dinas Biasa / Operasi SAR"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="mak_tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Anggaran <span class="text-rose-500">*</span></label>
                    <input type="number" id="mak_tahun" name="tahun_anggaran" min="2000" max="2155" required value="<?= $tahun ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="mak_pagu" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pagu Anggaran (Rp)</label>
                    <input type="text" id="mak_pagu" name="pagu_anggaran" inputmode="numeric" value="0"
                           placeholder="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <p class="mt-1 text-[11px] text-slate-400">Isi 0 jika pagu belum ditetapkan.</p>
                </div>
            </div>

            <details id="mak_rkks_details" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-800/40">
                <summary class="cursor-pointer select-none text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Hierarki DIPA / RKKS (KRO, RO, Komponen, Subkomponen &mdash; Opsional)
                </summary>
                <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label for="mak_kode_kro" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Kode KRO</label>
                        <input type="text" id="mak_kode_kro" name="kode_kro" maxlength="30" placeholder="3948.QHC"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="mak_uraian_kro" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Uraian KRO</label>
                        <input type="text" id="mak_uraian_kro" name="uraian_kro" maxlength="255"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="mak_kode_ro" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Kode RO</label>
                        <input type="text" id="mak_kode_ro" name="kode_ro" maxlength="40" placeholder="3948.QHC.001"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="mak_uraian_ro" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Uraian RO</label>
                        <input type="text" id="mak_uraian_ro" name="uraian_ro" maxlength="255"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="mak_kode_komponen" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Kode Komponen</label>
                        <input type="text" id="mak_kode_komponen" name="kode_komponen" maxlength="20" placeholder="411"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="mak_uraian_komponen" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Uraian Komponen</label>
                        <input type="text" id="mak_uraian_komponen" name="uraian_komponen" maxlength="255"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="mak_kode_subkomponen" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Kode Subkomponen</label>
                        <input type="text" id="mak_kode_subkomponen" name="kode_subkomponen" maxlength="20" placeholder="A"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="mak_uraian_subkomponen" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Uraian Subkomponen</label>
                        <input type="text" id="mak_uraian_subkomponen" name="uraian_subkomponen" maxlength="255"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="mak_sumber_alokasi" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Sumber Alokasi</label>
                        <input type="text" id="mak_sumber_alokasi" name="sumber_alokasi" maxlength="150" placeholder="Base Line"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="flex items-end pb-1.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rose-700 dark:text-rose-300">
                            <input type="checkbox" id="mak_is_blokir" name="is_blokir" value="1"
                                   class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            Ditandai Blokir (*)
                        </label>
                    </div>
                </div>
            </details>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" id="mak_is_active" name="is_active" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Aktif (muncul sebagai pilihan pada formulir E-SPPD)
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role" id="mak_submit_btn">Simpan Akun / MAK</button>
        </div>
    </form>
</dialog>

<!-- Detail Hierarchy Modal -->
<dialog id="modalMakDetail"
        class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span id="detail_kode_akun" class="font-mono text-sm font-bold text-slate-900 dark:text-white"></span>
                    <span id="detail_badge_mak" class="rounded bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300"></span>
                    <span id="detail_badge_blokir" class="hidden rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Blokir (*)</span>
                </div>
                <p id="detail_uraian" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="mb-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-700 dark:bg-slate-800/50 sm:grid-cols-4">
            <div>
                <div class="text-slate-500 dark:text-slate-400">Tahun Anggaran</div>
                <div id="detail_tahun" class="mt-0.5 font-mono font-bold text-slate-900 dark:text-white"></div>
            </div>
            <div>
                <div class="text-slate-500 dark:text-slate-400">Pagu Anggaran</div>
                <div id="detail_pagu" class="mt-0.5 font-mono font-bold text-slate-900 dark:text-white"></div>
            </div>
            <div>
                <div class="text-slate-500 dark:text-slate-400">Sumber Alokasi</div>
                <div id="detail_sumber_alokasi" class="mt-0.5 font-medium text-slate-800 dark:text-slate-200"></div>
            </div>
            <div>
                <div class="text-slate-500 dark:text-slate-400">Sumber Dana</div>
                <div id="detail_sumber_dana" class="mt-0.5 font-mono font-medium text-slate-800 dark:text-slate-200"></div>
            </div>
        </div>

        <div class="mb-4">
            <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hierarki Anggaran (DIPA / RKKS)</h4>
            <div id="detail_hierarchy_list" class="grid grid-cols-1 gap-2 sm:grid-cols-2"></div>
        </div>

        <div>
            <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rincian Detil Akun</h4>
            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="w-10 px-3 py-2">No</th>
                            <th class="px-3 py-2">Uraian Detil</th>
                            <th class="px-3 py-2">Volume</th>
                            <th class="px-3 py-2 text-right">Harga Satuan</th>
                            <th class="px-3 py-2 text-right">Jumlah Biaya</th>
                            <th class="px-3 py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody id="detail_rows_body" class="divide-y divide-slate-200 dark:divide-slate-700"></tbody>
                </table>
            </div>
        </div>

        <div class="mt-5 flex justify-end">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Tutup
            </button>
        </div>
    </div>
</dialog>

<!-- Interactive RKKS PDF Import Modal -->
<dialog id="modalMakImportRkks"
        class="w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Import RKKS (PDF) &mdash; Ekstraksi KRO, RO hingga Detil Akun</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Unggah PDF <em>Rincian Kertas Kerja Satker</em> (SAKTI/DIPA) berbasis teks untuk mengekstrak hierarki Program, Kegiatan, KRO, RO, Komponen, Subkomponen, Akun/MAK, dan rincian detil secara otomatis.
                </p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="formPreviewRkks"
              data-preview-url="<?= SecurityHelper::e(AppUrlHelper::url('?api=mak_import_rkks_preview')) ?>"
              enctype="multipart/form-data"
              class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700 dark:bg-slate-800/50">
            <?= CsrfHelper::field() ?>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="rkks_file_pdf" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Berkas PDF RKKS (.pdf, maks 10 MB) <span class="text-rose-500">*</span></label>
                    <input type="file" id="rkks_file_pdf" name="file_pdf" accept=".pdf,application/pdf" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="md:col-span-3">
                    <label for="rkks_prefix_filter" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Filter Awalan Akun</label>
                    <input type="text" id="rkks_prefix_filter" name="prefix_filter" value="5241" placeholder="5241 (kosong = semua)"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <div class="mt-1 flex flex-wrap gap-1">
                        <button type="button" data-rkks-prefix="5241" class="rounded border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300">5241</button>
                        <button type="button" data-rkks-prefix="52" class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">52</button>
                        <button type="button" data-rkks-prefix="" class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Semua</button>
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label for="rkks_tahun_override" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">TA (Opsional)</label>
                    <input type="number" id="rkks_tahun_override" name="tahun_anggaran" min="2000" max="2155" placeholder="Otomatis"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="md:col-span-2">
                    <label for="rkks_mode_select" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jika Sudah Ada</label>
                    <select id="rkks_mode_select"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="upsert" selected>Perbarui (Upsert)</option>
                        <option value="skip">Lewati (Skip)</option>
                    </select>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Tips: isi <code>5241</code> khusus perjalanan dinas, atau kosongkan untuk mengekstrak seluruh akun dalam RKKS.
                </p>
                <button type="submit" id="btnPreviewRkks" class="btn-role">
                    Ekstrak &amp; Pratinjau PDF
                </button>
            </div>
        </form>

        <!-- Preview Result Pane -->
        <form id="formImportRkksConfirm"
              action="<?= SecurityHelper::e(AppUrlHelper::url('?action=mak_import_rkks')) ?>"
              method="POST"
              class="mt-4 hidden space-y-3">
            <?= CsrfHelper::field() ?>
            <input type="hidden" name="preview_token" id="rkks_preview_token" value="">
            <input type="hidden" name="mode" id="rkks_confirm_mode" value="upsert">

            <div id="rkksPreviewMeta" class="grid grid-cols-2 gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-950 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-100 sm:grid-cols-5"></div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <label class="inline-flex cursor-pointer items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                    <input type="checkbox" id="rkksSelectAll" checked class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                    Pilih Semua Akun
                </label>
                <div class="font-mono text-xs text-slate-600 dark:text-slate-300">
                    Terpilih: <strong id="rkksSelectedCount">0</strong> akun &middot; Total Pagu: <strong id="rkksSelectedPagu">Rp 0</strong>
                </div>
            </div>

            <div class="max-h-[45vh] overflow-y-auto overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="w-10 px-3 py-2 text-center">Pilih</th>
                            <th class="px-3 py-2">Kode Akun / Hierarki (KRO &rarr; RO &rarr; Komp &rarr; Sub)</th>
                            <th class="px-3 py-2">Uraian &amp; Rincian Detil</th>
                            <th class="px-3 py-2 text-right">Pagu</th>
                        </tr>
                    </thead>
                    <tbody id="rkksPreviewBody" class="divide-y divide-slate-200 dark:divide-slate-700"></tbody>
                </table>
            </div>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="simpan_acuan" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Simpan PDF ini sebagai Dokumen Acuan Master Akun (dapat dipratinjau di halaman ini)
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-dialog-close
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Batal
                </button>
                <button type="submit" id="btnConfirmImportRkks" class="btn-role">
                    Import Terpilih ke Master MAK
                </button>
            </div>
        </form>
    </div>
</dialog>

<script type="application/json" id="makDetailStore"><?= json_encode($detailStore, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatRp = function (n) {
        const val = Number(n || 0);
        return 'Rp ' + Math.round(val).toLocaleString('id-ID');
    };

    const el = function (tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    };

    // Parse detail store
    let detailMap = {};
    const storeEl = document.getElementById('makDetailStore');
    if (storeEl) {
        try { detailMap = JSON.parse(storeEl.textContent || '{}'); } catch (e) { detailMap = {}; }
    }

    // Create / Edit modal
    const dlg = document.getElementById('modalMakForm');
    const form = document.getElementById('formMakModal');
    const titleEl = document.getElementById('mak_modal_title');
    const submitBtn = document.getElementById('mak_submit_btn');
    const idInput = document.getElementById('mak_id');
    const kodeAkunInput = document.getElementById('mak_kode_akun');
    const kodeMakInput = document.getElementById('mak_kode_mak');
    const uraianInput = document.getElementById('mak_uraian');
    const tahunInput = document.getElementById('mak_tahun');
    const paguInput = document.getElementById('mak_pagu');
    const activeInput = document.getElementById('mak_is_active');
    const blokirInput = document.getElementById('mak_is_blokir');
    const rkksDetailsEl = document.getElementById('mak_rkks_details');

    const rkksFieldIds = {
        kodeKro: 'mak_kode_kro',
        uraianKro: 'mak_uraian_kro',
        kodeRo: 'mak_kode_ro',
        uraianRo: 'mak_uraian_ro',
        kodeKomponen: 'mak_kode_komponen',
        uraianKomponen: 'mak_uraian_komponen',
        kodeSubkomponen: 'mak_kode_subkomponen',
        uraianSubkomponen: 'mak_uraian_subkomponen',
        sumberAlokasi: 'mak_sumber_alokasi',
    };

    if (kodeAkunInput && kodeMakInput) {
        kodeAkunInput.addEventListener('blur', function () {
            if (kodeMakInput.value.trim() !== '') return;
            const parts = kodeAkunInput.value.trim().split('.');
            const last = parts[parts.length - 1] || '';
            if (/^\d{4,10}$/.test(last)) {
                kodeMakInput.value = last;
            }
        });
    }

    document.querySelectorAll('[data-mak-create]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            form.action = form.dataset.storeUrl || form.action;
            titleEl.textContent = 'Tambah Akun / MAK';
            submitBtn.textContent = 'Simpan Akun / MAK';
            idInput.value = '';
            kodeAkunInput.value = '';
            kodeMakInput.value = '';
            uraianInput.value = '';
            tahunInput.value = '<?= $tahun ?>';
            paguInput.value = '0';
            activeInput.checked = true;
            if (blokirInput) blokirInput.checked = false;
            Object.values(rkksFieldIds).forEach(function (fid) {
                const inp = document.getElementById(fid);
                if (inp) inp.value = '';
            });
            if (rkksDetailsEl) rkksDetailsEl.open = false;
            dlg.showModal();
        });
    });

    document.querySelectorAll('[data-mak-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            form.action = form.dataset.updateUrl || form.action;
            titleEl.textContent = 'Edit Akun / MAK';
            submitBtn.textContent = 'Simpan Perubahan';
            idInput.value = btn.dataset.id || '';
            kodeAkunInput.value = btn.dataset.kodeAkun || '';
            kodeMakInput.value = btn.dataset.kodeMak || '';
            uraianInput.value = btn.dataset.uraian || '';
            tahunInput.value = btn.dataset.tahun || '<?= $tahun ?>';
            paguInput.value = btn.dataset.pagu || '0';
            activeInput.checked = btn.dataset.active === '1';
            if (blokirInput) blokirInput.checked = btn.dataset.blokir === '1';
            let hasAny = btn.dataset.blokir === '1';
            Object.keys(rkksFieldIds).forEach(function (dsKey) {
                const inp = document.getElementById(rkksFieldIds[dsKey]);
                const val = btn.dataset[dsKey] || '';
                if (inp) inp.value = val;
                if (val !== '') hasAny = true;
            });
            if (rkksDetailsEl) rkksDetailsEl.open = hasAny;
            dlg.showModal();
        });
    });

    // Detail hierarchy modal
    const detailDlg = document.getElementById('modalMakDetail');
    document.querySelectorAll('[data-mak-detail]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.makDetail || '';
            const item = detailMap[id];
            if (!detailDlg || !item) return;

            document.getElementById('detail_kode_akun').textContent = item.kode_akun || '-';
            document.getElementById('detail_badge_mak').textContent = 'MAK ' + (item.kode_mak || '-');
            const badgeBlokir = document.getElementById('detail_badge_blokir');
            if (badgeBlokir) badgeBlokir.classList.toggle('hidden', Number(item.is_blokir) !== 1);
            document.getElementById('detail_uraian').textContent = item.uraian || '-';
            document.getElementById('detail_tahun').textContent = String(item.tahun_anggaran || '-');
            document.getElementById('detail_pagu').textContent = formatRp(item.pagu_anggaran);
            document.getElementById('detail_sumber_alokasi').textContent = item.sumber_alokasi || '-';
            document.getElementById('detail_sumber_dana').textContent = item.sumber_dana || '-';

            const hierList = document.getElementById('detail_hierarchy_list');
            hierList.textContent = '';
            const levels = [
                ['Program', item.kode_program, item.uraian_program],
                ['Kegiatan', item.kode_kegiatan, item.uraian_kegiatan],
                ['KRO', item.kode_kro, item.uraian_kro],
                ['RO', item.kode_ro, item.uraian_ro],
                ['Komponen', item.kode_komponen, item.uraian_komponen],
                ['Subkomponen', item.kode_subkomponen, item.uraian_subkomponen],
            ];
            let addedLevel = false;
            levels.forEach(function (lv) {
                if (!lv[1] && !lv[2]) return;
                addedLevel = true;
                const card = el('div', 'rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/40');
                card.appendChild(el('div', 'text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400', lv[0]));
                const line = el('div', 'mt-0.5 text-xs text-slate-800 dark:text-slate-200');
                if (lv[1]) line.appendChild(el('span', 'mr-1.5 font-mono font-semibold text-amber-800 dark:text-amber-300', lv[1]));
                line.appendChild(document.createTextNode(lv[2] || '-'));
                card.appendChild(line);
                hierList.appendChild(card);
            });
            if (!addedLevel) {
                hierList.appendChild(el('div', 'text-xs italic text-slate-400 sm:col-span-2', 'Belum ada metadata hierarki RKKS untuk akun ini.'));
            }

            const tbody = document.getElementById('detail_rows_body');
            tbody.textContent = '';
            const details = Array.isArray(item.detil_list) ? item.detil_list : [];
            if (details.length === 0) {
                const tr = document.createElement('tr');
                const td = el('td', 'px-3 py-4 text-center italic text-slate-400', 'Belum ada rincian detil akun.');
                td.colSpan = 6;
                tr.appendChild(td);
                tbody.appendChild(tr);
            } else {
                details.forEach(function (d, idx) {
                    const tr = document.createElement('tr');
                    tr.appendChild(el('td', 'px-3 py-2 font-mono text-slate-500', String(idx + 1)));
                    tr.appendChild(el('td', 'px-3 py-2 text-slate-800 dark:text-slate-200', d.uraian || '-'));
                    tr.appendChild(el('td', 'px-3 py-2 whitespace-nowrap font-mono text-slate-600 dark:text-slate-300', d.volume || '-'));
                    tr.appendChild(el('td', 'px-3 py-2 whitespace-nowrap text-right font-mono text-slate-700 dark:text-slate-300', formatRp(d.harga_satuan)));
                    tr.appendChild(el('td', 'px-3 py-2 whitespace-nowrap text-right font-mono font-semibold text-slate-900 dark:text-white', formatRp(d.jumlah)));
                    const stTd = el('td', 'px-3 py-2 whitespace-nowrap text-center');
                    if (d.is_blokir) {
                        stTd.appendChild(el('span', 'rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'Blokir (*)'));
                    } else {
                        stTd.appendChild(el('span', 'rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', 'Aktif'));
                    }
                    tr.appendChild(stTd);
                    tbody.appendChild(tr);
                });
            }

            detailDlg.showModal();
        });
    });

    // Interactive RKKS Import Modal
    const importDlg = document.getElementById('modalMakImportRkks');
    const btnOpenImport = document.getElementById('btnOpenImportRkks');
    const previewForm = document.getElementById('formPreviewRkks');
    const confirmForm = document.getElementById('formImportRkksConfirm');
    const btnPreview = document.getElementById('btnPreviewRkks');
    const prefixInput = document.getElementById('rkks_prefix_filter');
    const modeSelect = document.getElementById('rkks_mode_select');
    const confirmModeInput = document.getElementById('rkks_confirm_mode');
    const tokenInput = document.getElementById('rkks_preview_token');
    const previewMeta = document.getElementById('rkksPreviewMeta');
    const previewBody = document.getElementById('rkksPreviewBody');
    const selectAllChk = document.getElementById('rkksSelectAll');
    const selCountEl = document.getElementById('rkksSelectedCount');
    const selPaguEl = document.getElementById('rkksSelectedPagu');

    const updateSelectedSummary = function () {
        const checks = previewBody ? previewBody.querySelectorAll('input[name="selected_codes[]"]') : [];
        let count = 0;
        let sum = 0;
        checks.forEach(function (chk) {
            if (chk.checked) {
                count++;
                sum += Number(chk.dataset.pagu || 0);
            }
        });
        if (selCountEl) selCountEl.textContent = String(count);
        if (selPaguEl) selPaguEl.textContent = formatRp(sum);
        if (selectAllChk && checks.length > 0) {
            selectAllChk.checked = (count === checks.length);
            selectAllChk.indeterminate = (count > 0 && count < checks.length);
        }
    };

    if (btnOpenImport && importDlg) {
        btnOpenImport.addEventListener('click', function () {
            if (confirmForm) confirmForm.classList.add('hidden');
            if (tokenInput) tokenInput.value = '';
            importDlg.showModal();
        });
    }

    document.querySelectorAll('[data-rkks-prefix]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (prefixInput) prefixInput.value = btn.dataset.rkksPrefix || '';
        });
    });

    if (modeSelect && confirmModeInput) {
        modeSelect.addEventListener('change', function () {
            confirmModeInput.value = modeSelect.value;
        });
    }

    if (selectAllChk) {
        selectAllChk.addEventListener('change', function () {
            const checks = previewBody ? previewBody.querySelectorAll('input[name="selected_codes[]"]') : [];
            checks.forEach(function (chk) { chk.checked = selectAllChk.checked; });
            updateSelectedSummary();
        });
    }

    if (previewForm) {
        previewForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const fileInp = document.getElementById('rkks_file_pdf');
            if (!fileInp || !fileInp.files || fileInp.files.length === 0) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Pilih berkas PDF RKKS terlebih dahulu.', 'warning', 'Berkas Belum Dipilih');
                }
                return;
            }

            const csrfInp = previewForm.querySelector('input[name="_csrf"]');
            const csrfToken = csrfInp ? csrfInp.value : '';
            const fd = new FormData(previewForm);
            const origLabel = btnPreview ? btnPreview.textContent : '';
            if (btnPreview) {
                btnPreview.disabled = true;
                btnPreview.textContent = 'Mengekstrak PDF...';
            }

            fetch(previewForm.dataset.previewUrl || '', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrfToken, 'Accept': 'application/json' },
                body: fd,
            })
                .then(function (resp) {
                    return resp.json().then(function (json) {
                        return { ok: resp.ok, json: json };
                    });
                })
                .then(function (res) {
                    if (!res.ok || !res.json || !res.json.ok) {
                        const msg = (res.json && res.json.message) ? res.json.message : 'Gagal mengekstrak PDF RKKS.';
                        if (typeof window.showToast === 'function') {
                            window.showToast(msg, 'error', 'Ekstraksi Gagal');
                        }
                        return;
                    }

                    const meta = res.json.meta || {};
                    const items = Array.isArray(res.json.items) ? res.json.items : [];
                    if (tokenInput) tokenInput.value = res.json.preview_token || '';
                    if (confirmModeInput && modeSelect) confirmModeInput.value = modeSelect.value;

                    if (previewMeta) {
                        previewMeta.textContent = '';
                        const metaCards = [
                            ['Satker', (meta.satker_kode ? meta.satker_kode + ' — ' : '') + (meta.satker_nama || 'Terdeteksi')],
                            ['Tahun Anggaran', String(meta.tahun_anggaran || '-')],
                            ['Total Akun Dokumen', String(meta.total_accounts_all || 0) + ' akun'],
                            ['Hasil Filter', String(items.length) + ' akun' + (meta.blokir_count_filtered ? ' (' + meta.blokir_count_filtered + ' blokir)' : '')],
                            ['Total Pagu Filter', formatRp(meta.total_pagu_filtered)],
                        ];
                        metaCards.forEach(function (mc) {
                            const box = el('div', '');
                            box.appendChild(el('div', 'text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300', mc[0]));
                            box.appendChild(el('div', 'mt-0.5 font-mono text-xs font-bold', mc[1]));
                            previewMeta.appendChild(box);
                        });
                    }

                    if (previewBody) {
                        previewBody.textContent = '';
                        if (items.length === 0) {
                            const tr = document.createElement('tr');
                            const td = el('td', 'px-3 py-6 text-center italic text-slate-400', 'Tidak ada akun yang cocok dengan filter awalan tersebut.');
                            td.colSpan = 4;
                            tr.appendChild(td);
                            previewBody.appendChild(tr);
                        } else {
                            items.forEach(function (it) {
                                const tr = document.createElement('tr');
                                tr.className = 'align-top hover:bg-slate-50 dark:hover:bg-slate-800/40';

                                const tdChk = el('td', 'px-3 py-2 text-center');
                                const chk = document.createElement('input');
                                chk.type = 'checkbox';
                                chk.name = 'selected_codes[]';
                                chk.value = it.kode_akun || '';
                                chk.checked = true;
                                chk.dataset.pagu = String(it.pagu_anggaran || 0);
                                chk.className = 'h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500';
                                chk.addEventListener('change', updateSelectedSummary);
                                tdChk.appendChild(chk);
                                tr.appendChild(tdChk);

                                const tdKode = el('td', 'px-3 py-2');
                                tdKode.appendChild(el('div', 'font-mono text-xs font-bold text-slate-900 dark:text-white', it.kode_akun || '-'));
                                const badgeRow = el('div', 'mt-0.5 flex flex-wrap gap-1');
                                badgeRow.appendChild(el('span', 'rounded bg-amber-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300', 'MAK ' + (it.kode_mak || '-')));
                                if (Number(it.is_blokir) === 1) {
                                    badgeRow.appendChild(el('span', 'rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'Blokir (*)'));
                                }
                                if (it.sumber_alokasi && String(it.sumber_alokasi).toLowerCase() !== 'base line') {
                                    badgeRow.appendChild(el('span', 'rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-500/15 dark:text-sky-300', it.sumber_alokasi));
                                }
                                tdKode.appendChild(badgeRow);
                                const hierBits = [];
                                if (it.kode_kro) hierBits.push('KRO ' + it.kode_kro);
                                if (it.kode_ro) hierBits.push('RO ' + it.kode_ro);
                                if (it.kode_komponen) hierBits.push('Komp ' + it.kode_komponen);
                                if (it.kode_subkomponen) hierBits.push('Sub ' + it.kode_subkomponen);
                                if (hierBits.length > 0) {
                                    tdKode.appendChild(el('div', 'mt-1 font-mono text-[10px] text-slate-500 dark:text-slate-400', hierBits.join(' → ')));
                                }
                                tr.appendChild(tdKode);

                                const tdUraian = el('td', 'px-3 py-2');
                                tdUraian.appendChild(el('div', 'font-medium text-slate-800 dark:text-slate-200', it.uraian || '-'));
                                const dets = Array.isArray(it.details) ? it.details : [];
                                if (dets.length > 0) {
                                    const ul = el('ul', 'mt-1 space-y-0.5 text-[11px] text-slate-500 dark:text-slate-400');
                                    dets.forEach(function (d) {
                                        const li = el('li', '');
                                        const lbl = '• ' + (d.uraian || '-') + (d.volume ? ' (' + d.volume + ' × ' + formatRp(d.harga_satuan) + ')' : '') + ' = ' + formatRp(d.jumlah) + (d.is_blokir ? ' [Blokir *]' : '');
                                        li.textContent = lbl;
                                        ul.appendChild(li);
                                    });
                                    tdUraian.appendChild(ul);
                                }
                                tr.appendChild(tdUraian);

                                const tdPagu = el('td', 'whitespace-nowrap px-3 py-2 text-right font-mono text-xs font-bold text-slate-900 dark:text-white', formatRp(it.pagu_anggaran));
                                tr.appendChild(tdPagu);

                                previewBody.appendChild(tr);
                            });
                        }
                    }

                    updateSelectedSummary();
                    if (confirmForm) confirmForm.classList.remove('hidden');
                    if (typeof window.showToast === 'function') {
                        window.showToast('Berhasil mengekstrak ' + items.length + ' akun dari PDF RKKS.', 'success', 'Pratinjau Siap');
                    }
                })
                .catch(function () {
                    if (typeof window.showToast === 'function') {
                        window.showToast('Koneksi gagal saat membaca PDF RKKS.', 'error', 'Gagal Memproses');
                    }
                })
                .finally(function () {
                    if (btnPreview) {
                        btnPreview.disabled = false;
                        btnPreview.textContent = origLabel;
                    }
                });
        });
    }

    if (confirmForm) {
        confirmForm.addEventListener('submit', function (e) {
            const checked = previewBody ? previewBody.querySelectorAll('input[name="selected_codes[]"]:checked') : [];
            if (checked.length === 0) {
                e.preventDefault();
                if (typeof window.showToast === 'function') {
                    window.showToast('Pilih minimal satu akun untuk diimpor.', 'warning', 'Tidak Ada Akun Dipilih');
                }
            }
        });
    }

    document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const parentDlg = btn.closest('dialog');
            if (parentDlg) parentDlg.close();
        });
    });

    document.querySelectorAll('form[data-confirm-title]').forEach(function (cForm) {
        cForm.addEventListener('submit', function (e) {
            if (cForm.dataset.confirmed === '1') return;
            e.preventDefault();
            window.confirmAction({
                title: cForm.dataset.confirmTitle || 'Konfirmasi',
                text: cForm.dataset.confirmText || 'Apakah Anda yakin?',
                confirmText: cForm.dataset.confirmBtn || 'Ya, Hapus',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    cForm.dataset.confirmed = '1';
                    cForm.submit();
                }
            });
        });
    });
});
</script>
