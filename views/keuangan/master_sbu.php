<?php
declare(strict_types=1);

$sbuList = is_array($sbuList ?? null) ? $sbuList : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$kelompokList = is_array($kelompokList ?? null) ? $kelompokList : [];
$acuanList = is_array($acuanList ?? null) ? $acuanList : [];
$provinceList = is_array($provinceList ?? null) ? $provinceList : SbmParserService::provinceList();
$defaultTahun = (int) ($defaultTahun ?? SppdModel::currentYearWita());
$countKota = (int) ($countKota ?? 0);
$countUangSaku = (int) ($countUangSaku ?? 0);
$countReferensi = (int) ($countReferensi ?? 0);
$countHonorarium = (int) ($countHonorarium ?? 0);
$countAktif = (int) ($countAktif ?? 0);

$formatMoney = static function (float $n, string $currency = 'IDR'): string {
    if (strtoupper($currency) === 'USD') {
        return 'US$ ' . number_format($n, 0, ',', '.');
    }
    return 'Rp ' . number_format($n, 0, ',', '.');
};

$katBadgeClasses = [
    'jaldis_umum' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'operasi_sar' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    'latihan' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'siaga_khusus' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
];

$sbuDetailStore = [];
ob_start();
foreach ($sbuList as $idx => $row):
    $id = (int) ($row['id_sbu'] ?? 0);
    $tipe = (string) ($row['tipe_tarif'] ?? MasterSbuModel::TIPE_UANG_SAKU);
    $isKota = ($tipe === MasterSbuModel::TIPE_JALDIS_KOTA);
    $isUangSaku = ($tipe === MasterSbuModel::TIPE_UANG_SAKU);
    $isRef = ($tipe === MasterSbuModel::TIPE_REFERENSI_JALDIS);
    $isHonor = ($tipe === MasterSbuModel::TIPE_HONORARIUM);
    $kodeSbm = trim((string) ($row['kode_sbm'] ?? ''));
    $kelompok = trim((string) ($row['kelompok_sbm'] ?? ''));
    $sifat = trim((string) ($row['sifat_biaya'] ?? ''));
    $satuan = trim((string) ($row['satuan'] ?? ''));
    $mataUang = strtoupper(trim((string) ($row['mata_uang'] ?? 'IDR')));
    $kat = (string) ($row['kategori_kegiatan'] ?? 'jaldis_umum');
    $katLabel = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
    $namaTarif = (string) ($row['nama_tarif'] ?? '');
    $provinsi = (string) ($row['provinsi'] ?? '');
    $kota = (string) ($row['kota_tujuan'] ?? '');
    $harian = (float) ($row['uang_harian'] ?? 0);
    $penginapan = (float) ($row['uang_penginapan'] ?? 0);
    $transport = (float) ($row['uang_transport'] ?? 0);
    $keterangan = trim((string) ($row['keterangan'] ?? ''));
    $rincian = is_array($row['rincian_detail'] ?? null) ? $row['rincian_detail'] : [];
    $thn = (int) ($row['tahun_anggaran'] ?? $defaultTahun);
    $isActive = (int) ($row['is_active'] ?? 0) === 1;

    if ($id > 0 && ($rincian !== [] || $keterangan !== '')) {
        $sbuDetailStore[$id] = [
            'kode_sbm' => $kodeSbm,
            'kelompok_sbm' => $kelompok,
            'sifat_biaya' => $sifat,
            'tipe_label' => MasterSbuModel::TIPE_LABELS[$tipe] ?? $tipe,
            'nama_tarif' => $namaTarif,
            'provinsi' => $provinsi,
            'kota_tujuan' => $kota,
            'satuan' => $satuan,
            'mata_uang' => $mataUang,
            'uang_harian' => $harian,
            'uang_penginapan' => $penginapan,
            'uang_transport' => $transport,
            'keterangan' => $keterangan,
            'tahun_anggaran' => $thn,
            'rincian' => $rincian,
        ];
    }

    $primaryTitle = $isKota && $kota !== '' ? $kota : $namaTarif;
    $showHarian = $harian > 0 || $isKota || $isUangSaku || $isHonor;
    $showPenginapan = $penginapan > 0 || $isKota;
    $showTransport = $transport > 0 || $isKota;
    ?>
    <tr data-filter-tipe="<?= SecurityHelper::e($tipe) ?>"
        data-filter-kelompok="<?= SecurityHelper::e($kelompok !== '' ? $kelompok : ($isUangSaku ? 'Uang Saku Kegiatan' : '-')) ?>"
        data-filter-tahun="<?= $thn ?>"
        data-filter-status="<?= $isActive ? 'aktif' : 'nonaktif' ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="whitespace-nowrap">
            <?php if ($isKota): ?>
                <span class="inline-flex rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">
                    Jaldis per Kota
                </span>
            <?php elseif ($isUangSaku): ?>
                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    Uang Saku Kegiatan
                </span>
            <?php elseif ($isRef): ?>
                <span class="inline-flex rounded-full border border-violet-200 bg-violet-50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-700 dark:border-violet-500/30 dark:bg-violet-500/15 dark:text-violet-300">
                    Referensi Jaldis
                </span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    Honorarium
                </span>
            <?php endif; ?>
            <?php if ($kodeSbm !== ''): ?>
                <div class="mt-1 font-mono text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e($kodeSbm) ?>
                    <?php if ($sifat === 'dapat_dilampaui'): ?>
                        <span class="ml-1 rounded bg-orange-50 px-1 py-0.5 text-[9px] font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">Dapat Dilampaui</span>
                    <?php elseif ($sifat === 'batas_tertinggi'): ?>
                        <span class="ml-1 rounded bg-slate-100 px-1 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Batas Tertinggi</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="min-w-[230px]" data-sort-value="<?= SecurityHelper::e($primaryTitle) ?>">
            <div class="font-semibold text-slate-900 dark:text-slate-100">
                <?= SecurityHelper::e($primaryTitle) ?>
                <?php if ($satuan !== ''): ?>
                    <span class="ml-1 font-mono text-[10px] font-normal text-slate-500 dark:text-slate-400">/ <?= SecurityHelper::e($satuan) ?></span>
                <?php endif; ?>
            </div>
            <?php if ($isKota && $provinsi !== ''): ?>
                <div class="text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($provinsi) ?></div>
            <?php elseif ($isUangSaku): ?>
                <span class="mt-1 inline-flex rounded-md border px-1.5 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($katBadgeClasses[$kat] ?? 'bg-slate-100 text-slate-700') ?>">
                    <?= SecurityHelper::e($katLabel) ?>
                </span>
            <?php elseif ($kelompok !== ''): ?>
                <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($kelompok) ?></div>
            <?php endif; ?>
            <?php if ($keterangan !== ''): ?>
                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($keterangan) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-semibold tabular-nums <?= $showHarian ? 'text-slate-900 dark:text-slate-100' : 'text-slate-400' ?>"
            data-sort-value="<?= number_format($harian, 2, '.', '') ?>">
            <?= $showHarian ? SecurityHelper::e($formatMoney($harian, $mataUang)) : '&mdash;' ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs tabular-nums <?= $showPenginapan ? 'text-slate-700 dark:text-slate-200' : 'text-slate-400' ?>"
            data-sort-value="<?= number_format($penginapan, 2, '.', '') ?>">
            <?= $showPenginapan ? SecurityHelper::e($formatMoney($penginapan, $mataUang)) : '&mdash;' ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs tabular-nums <?= $showTransport ? 'text-slate-700 dark:text-slate-200' : 'text-slate-400' ?>"
            data-sort-value="<?= number_format($transport, 2, '.', '') ?>">
            <?= $showTransport ? SecurityHelper::e($formatMoney($transport, $mataUang)) : '&mdash;' ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300" data-sort-value="<?= $thn ?>">
            <?= $thn ?>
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
                <?php if ($rincian !== []): ?>
                    <button type="button"
                            data-sbu-detail="<?= $id ?>"
                            class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300 dark:hover:bg-sky-500/25">
                        Detail
                    </button>
                <?php endif; ?>
                <button type="button"
                        data-sbu-edit
                        data-id="<?= $id ?>"
                        data-tipe="<?= SecurityHelper::e($tipe) ?>"
                        data-kategori="<?= SecurityHelper::e($kat) ?>"
                        data-nama-tarif="<?= SecurityHelper::e($namaTarif) ?>"
                        data-provinsi="<?= SecurityHelper::e($provinsi) ?>"
                        data-kota="<?= SecurityHelper::e($kota) ?>"
                        data-kode-sbm="<?= SecurityHelper::e($kodeSbm) ?>"
                        data-kelompok-sbm="<?= SecurityHelper::e($kelompok) ?>"
                        data-sifat-biaya="<?= SecurityHelper::e($sifat) ?>"
                        data-satuan="<?= SecurityHelper::e($satuan) ?>"
                        data-mata-uang="<?= SecurityHelper::e($mataUang) ?>"
                        data-keterangan="<?= SecurityHelper::e($keterangan) ?>"
                        data-harian="<?= SecurityHelper::e(number_format($harian, 0, '', '')) ?>"
                        data-penginapan="<?= SecurityHelper::e(number_format($penginapan, 0, '', '')) ?>"
                        data-transport="<?= SecurityHelper::e(number_format($transport, 0, '', '')) ?>"
                        data-tahun="<?= $thn ?>"
                        data-active="<?= $isActive ? '1' : '0' ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_delete')) ?>"
                      method="POST"
                      data-confirm-title="Hapus Tarif SBU?"
                      data-confirm-text="<?= SecurityHelper::e('Hapus tarif ' . $primaryTitle . ' (' . $thn . ')? Tarif yang sedang dipakai SPPD tidak dapat dihapus.') ?>"
                      data-confirm-btn="Ya, Hapus">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_sbu" value="<?= $id ?>">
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

$tahunOpts = [];
foreach ($tahunList as $y) {
    $tahunOpts[(string) $y] = (string) $y;
}
$kelompokOpts = [];
foreach ($kelompokList as $kl) {
    $kelompokOpts[$kl] = $kl;
}
if ($countUangSaku > 0) {
    $kelompokOpts['Uang Saku Kegiatan'] = 'Uang Saku Kegiatan';
}
ksort($kelompokOpts);
?>
<div class="space-y-6">
    <!-- Header & Quick Schema Buttons -->
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <span class="badge-role">Standar Biaya Umum &amp; Masukan (SBU / SBM)</span>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Master Tarif Perjalanan Dinas, Uang Saku &amp; Honorarium</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Mendukung auto-fill E-SPPD (<strong>Jaldis per Kota</strong> &amp; <strong>Uang Saku Kegiatan</strong>) serta acuan resmi PMK SBM (<strong>Referensi Jaldis</strong> &amp; <strong>Honorarium</strong>).
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button"
                    id="btnOpenImportSbm"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300 dark:hover:bg-amber-500/25">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12"/>
                </svg>
                Import SBM (PDF)
            </button>
            <button type="button"
                    data-sbu-create
                    data-schema="jaldis_kota"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 transition hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-200 dark:hover:bg-sky-500/25">
                + Tarif Jaldis Kota
            </button>
            <button type="button"
                    data-sbu-create
                    data-schema="uang_saku_kegiatan"
                    class="btn-role text-xs">
                + Tarif Uang Saku
            </button>
        </div>
    </section>

    <!-- Dokumen Acuan SBM (PMK) -->
    <?php
    $acuanModul = DokumenAcuanModel::MODUL_MASTER_SBU;
    $acuanDefaultTahun = $defaultTahun;
    $acuanTitle = 'Dokumen Acuan SBM (PMK Kemenkeu)';
    $acuanSubtitle = 'Unggah peraturan Menteri Keuangan tentang Standar Biaya Masukan (SBM) untuk dipratinjau langsung sebagai acuan.';
    $acuanPlaceholderJudul = 'Standar Biaya Masukan (SBM) Tahun Anggaran ' . $defaultTahun;
    $acuanPlaceholderNomor = 'PMK No. 32 Tahun 2025';
    require SARSIP_ROOT . '/views/components/dokumen_acuan_panel.php';
    ?>

    <!-- Summary Strip -->
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Tarif SBU / SBM</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= count($sbuList) ?></span>
                <span class="text-xs text-emerald-700 dark:text-emerald-400"><?= $countAktif ?> aktif</span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Jaldis Kota &amp; Uang Saku</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="font-mono text-2xl font-bold text-sky-700 tabular-nums dark:text-sky-400"><?= $countKota + $countUangSaku ?></span>
                <span class="text-[11px] text-slate-500 dark:text-slate-400"><?= $countKota ?> kota &middot; <?= $countUangSaku ?> saku</span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Referensi Jaldis (SBM)</div>
            <div class="mt-1 font-mono text-2xl font-bold text-violet-700 tabular-nums dark:text-violet-400"><?= $countReferensi ?></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Standar Honorarium</div>
            <div class="mt-1 font-mono text-2xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400"><?= $countHonorarium ?></div>
        </div>
    </section>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableMasterSbu';
    $dtSearchPlaceholder = 'Cari kota, provinsi, kode SBM, kelompok, atau uraian tarif...';
    $dtPills = [
        'key' => 'tipe',
        'items' => [
            ['value' => 'ALL', 'label' => 'Semua (' . count($sbuList) . ')'],
            ['value' => 'jaldis_kota', 'label' => 'Jaldis per Kota (' . $countKota . ')'],
            ['value' => 'uang_saku_kegiatan', 'label' => 'Uang Saku (' . $countUangSaku . ')'],
            ['value' => 'referensi_jaldis', 'label' => 'Referensi Jaldis (' . $countReferensi . ')'],
            ['value' => 'honorarium', 'label' => 'Honorarium (' . $countHonorarium . ')'],
        ],
    ];
    $dtFilters = [
        ['key' => 'kelompok', 'label' => 'Kelompok SBM', 'options' => $kelompokOpts],
        ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOpts],
        ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
    ];
    $dtSelectable = false;
    $dtPageSize = 15;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Skema / Kode SBM', 'sortable' => true, 'type' => 'text', 'class' => 'w-44'],
        ['label' => 'Tujuan / Nama Tarif', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Uang Harian / Tarif', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Penginapan', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Transport / Tiket', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'TA', 'sortable' => true, 'type' => 'number', 'class' => 'w-16'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text', 'class' => 'w-24'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-44'],
    ];
    $dtEmptyText = 'Belum ada tarif SBU/SBM tersimpan.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Create / Edit 4-Schema Dialog -->
<dialog id="modalSbuForm"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form id="formSbuModal"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_update')) ?>"
          class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_sbu" id="sbu_id" value="">

        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 id="sbu_modal_title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Tarif SBU</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pilih skema tarif sesuai jenis kegiatan atau referensi SBM.</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="sbu_tipe" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Skema Tarif <span class="text-rose-500">*</span></label>
                    <select id="sbu_tipe" name="tipe_tarif" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="jaldis_kota">Jaldis per Kota (Auto-fill E-SPPD)</option>
                        <option value="uang_saku_kegiatan">Uang Saku Kegiatan (Auto-fill E-SPPD)</option>
                        <option value="referensi_jaldis">Referensi Jaldis (Tiket/Taksi/Darat/Rapat)</option>
                        <option value="honorarium">Standar Honorarium (SBM)</option>
                    </select>
                </div>
                <div>
                    <label for="sbu_tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Anggaran <span class="text-rose-500">*</span></label>
                    <input type="number" id="sbu_tahun" name="tahun_anggaran" min="2000" max="2155" required value="<?= $defaultTahun ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <!-- Fields for jaldis_kota -->
            <div id="sbu_group_kota" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="sbu_provinsi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Provinsi <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_provinsi" name="provinsi" maxlength="100" placeholder="Sulawesi Tenggara"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="sbu_kota" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kota Tujuan <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_kota" name="kota_tujuan" maxlength="120" placeholder="Baubau"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <!-- Fields for non-jaldis_kota -->
            <div id="sbu_group_kegiatan" class="hidden grid-cols-1 gap-3 sm:grid-cols-2">
                <div id="sbu_wrap_kategori">
                    <label for="sbu_kategori" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kategori Kegiatan <span class="text-rose-500">*</span></label>
                    <select id="sbu_kategori" name="kategori_kegiatan"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (SPPD_KATEGORI_LABELS as $kVal => $kLabel): ?>
                            <option value="<?= SecurityHelper::e($kVal) ?>"><?= SecurityHelper::e($kLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="sbu_wrap_nama" class="sm:col-span-1">
                    <label for="sbu_nama_tarif" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Tarif <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_nama_tarif" name="nama_tarif" maxlength="150"
                           placeholder="Uang Saku Ops SAR — Tim Lapangan"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label for="sbu_harian" id="sbu_label_harian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Uang Harian / Tarif <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_harian" name="uang_harian" inputmode="numeric" required value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div id="sbu_wrap_penginapan">
                    <label for="sbu_penginapan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penginapan / Malam</label>
                    <input type="text" id="sbu_penginapan" name="uang_penginapan" inputmode="numeric" value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div id="sbu_wrap_transport">
                    <label for="sbu_transport" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Transport / Tiket</label>
                    <input type="text" id="sbu_transport" name="uang_transport" inputmode="numeric" value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <details id="sbu_meta_details" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-800/40">
                <summary class="cursor-pointer select-none text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Metadata SBM (Kode Pasal, Kelompok, Satuan, Sifat Biaya &mdash; Opsional)
                </summary>
                <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label for="sbu_kode_sbm" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Kode SBM</label>
                        <input type="text" id="sbu_kode_sbm" name="kode_sbm" maxlength="40" placeholder="I.28.1+30"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sbu_kelompok_sbm" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Kelompok SBM</label>
                        <input type="text" id="sbu_kelompok_sbm" name="kelompok_sbm" maxlength="150"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="sbu_satuan" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Satuan</label>
                        <input type="text" id="sbu_satuan" name="satuan" maxlength="40" placeholder="OH / OB / OK"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="sbu_sifat" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Sifat Biaya</label>
                        <select id="sbu_sifat" name="sifat_biaya"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">—</option>
                            <option value="batas_tertinggi">Batas Tertinggi (Lampiran I)</option>
                            <option value="dapat_dilampaui">Dapat Dilampaui (Lampiran II)</option>
                        </select>
                    </div>
                    <div>
                        <label for="sbu_mata_uang" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Mata Uang</label>
                        <select id="sbu_mata_uang" name="mata_uang"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="IDR">IDR (Rp)</option>
                            <option value="USD">USD (US$)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="sbu_keterangan" class="mb-0.5 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Keterangan Ringkas</label>
                        <input type="text" id="sbu_keterangan" name="keterangan" maxlength="255"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>
            </details>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" id="sbu_is_active" name="is_active" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Aktif (muncul pada daftar acuan dan/atau auto-fill E-SPPD)
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role" id="sbu_submit_btn">Simpan Tarif SBU</button>
        </div>
    </form>
</dialog>

<!-- Detail Modal (rincian_json multi-tier rates) -->
<dialog id="modalSbuDetail"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span id="sbuDetailTipe" class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300"></span>
                    <span id="sbuDetailKode" class="rounded bg-amber-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300"></span>
                    <span id="sbuDetailSifat" class="hidden rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300"></span>
                </div>
                <h3 id="sbuDetailTitle" class="mt-2 text-base font-bold text-slate-900 dark:text-white"></h3>
                <p id="sbuDetailSubtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr>
                        <th class="px-3 py-2">Komponen / Jenjang Tarif</th>
                        <th class="px-3 py-2 text-right">Nilai</th>
                    </tr>
                </thead>
                <tbody id="sbuDetailBody" class="divide-y divide-slate-200 dark:divide-slate-700"></tbody>
            </table>
        </div>

        <div class="mt-5 flex justify-end">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Tutup
            </button>
        </div>
    </div>
</dialog>

<!-- Interactive SBM PDF Import Modal -->
<dialog id="modalSbuImportSbm"
        class="w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Import SBM (PDF PMK Kemenkeu) &mdash; Perjalanan Dinas &amp; Honorarium</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Unggah berkas PDF PMK Standar Biaya Masukan (maks. 25 MB) untuk mengekstrak tarif perjalanan dinas dan honorarium sekaligus menyimpannya sebagai dokumen acuan.
                </p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="formPreviewSbm"
              data-preview-url="<?= SecurityHelper::e(AppUrlHelper::url('?api=sbu_import_sbm_preview')) ?>"
              enctype="multipart/form-data"
              class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700 dark:bg-slate-800/50">
            <?= CsrfHelper::field() ?>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="sbm_file_pdf" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Berkas PDF SBM (.pdf, maks. 25 MB) <span class="text-rose-500">*</span></label>
                    <input type="file" id="sbm_file_pdf" name="file_pdf" accept=".pdf,application/pdf" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="md:col-span-3">
                    <label for="sbm_home_provinsi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Provinsi Satker (Jaldis Lokal)</label>
                    <select id="sbm_home_provinsi" name="home_provinsi"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">— Tanpa Jaldis Kab/Kota Lokal —</option>
                        <?php foreach ($provinceList as $pv): ?>
                            <option value="<?= SecurityHelper::e($pv) ?>" <?= $pv === 'Sulawesi Tenggara' ? 'selected' : '' ?>><?= SecurityHelper::e($pv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="sbm_tahun_override" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">TA (Opsional)</label>
                    <input type="number" id="sbm_tahun_override" name="tahun_anggaran" min="2000" max="2155" placeholder="Otomatis"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="md:col-span-2">
                    <label for="sbm_mode_select" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jika Sudah Ada</label>
                    <select id="sbm_mode_select"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="upsert" selected>Perbarui (Upsert)</option>
                        <option value="skip">Lewati (Skip)</option>
                    </select>
                </div>
            </div>

            <div class="mt-3">
                <div class="mb-1.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">Pilih Kategori yang Diekstrak:</div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach (SbmParserService::CATEGORY_LABELS as $cKey => $cLabel):
                        $checked = in_array($cKey, SbmParserService::DEFAULT_CATEGORIES, true);
                        ?>
                        <label class="inline-flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <input type="checkbox" name="categories[]" value="<?= SecurityHelper::e($cKey) ?>" <?= $checked ? 'checked' : '' ?>
                                   class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <span><?= SecurityHelper::e($cLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Tips: biarkan kategori default aktif untuk fokus Perjalanan Dinas Dalam Negeri &amp; Honorarium Umum.
                </p>
                <button type="submit" id="btnPreviewSbm" class="btn-role">
                    Ekstrak &amp; Pratinjau PDF
                </button>
            </div>
        </form>

        <!-- Preview Result & Group Confirmation Form -->
        <form id="formImportSbmConfirm"
              action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_import_sbm')) ?>"
              method="POST"
              class="mt-4 hidden space-y-3">
            <?= CsrfHelper::field() ?>
            <input type="hidden" name="preview_token" id="sbm_preview_token" value="">
            <input type="hidden" name="mode" id="sbm_confirm_mode" value="upsert">

            <div id="sbmPreviewMeta" class="grid grid-cols-2 gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-950 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-100 sm:grid-cols-5"></div>

            <div>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        <input type="checkbox" id="sbmSelectAllGroups" checked class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                        Pilih Semua Kelompok Tarif
                    </label>
                    <div class="font-mono text-xs text-slate-600 dark:text-slate-300">
                        Terpilih: <strong id="sbmSelectedGroupsCount">0</strong> kelompok &middot; <strong id="sbmSelectedItemsCount">0</strong> baris tarif
                    </div>
                </div>
                <div id="sbmGroupList" class="grid max-h-40 grid-cols-1 gap-1.5 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 dark:border-slate-700 dark:bg-slate-800/30 sm:grid-cols-2 lg:grid-cols-3"></div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <input type="text" id="sbmPreviewSearch" placeholder="Cari cepat pada hasil pratinjau..."
                       class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <span id="sbmPreviewCapNote" class="text-[11px] text-slate-500 dark:text-slate-400"></span>
            </div>

            <div class="max-h-[34vh] overflow-y-auto overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-3 py-2">Kode / Skema</th>
                            <th class="px-3 py-2">Uraian Tarif &amp; Kelompok</th>
                            <th class="px-3 py-2">Satuan</th>
                            <th class="px-3 py-2 text-right">Harian / Tarif</th>
                            <th class="px-3 py-2 text-right">Penginapan</th>
                            <th class="px-3 py-2 text-right">Transport / Tiket</th>
                        </tr>
                    </thead>
                    <tbody id="sbmPreviewBody" class="divide-y divide-slate-200 dark:divide-slate-700"></tbody>
                </table>
            </div>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="simpan_acuan" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Simpan PDF ini sebagai Dokumen Acuan SBM (dapat dipratinjau di halaman ini)
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-dialog-close
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Batal
                </button>
                <button type="submit" id="btnConfirmImportSbm" class="btn-role">
                    Import Kelompok Terpilih ke Master SBU
                </button>
            </div>
        </form>
    </div>
</dialog>

<script type="application/json" id="sbuDetailStore"><?= json_encode($sbuDetailStore, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fmtMoney = function (n, curr) {
        const val = Number(n || 0);
        if (String(curr || 'IDR').toUpperCase() === 'USD') {
            return 'US$ ' + Math.round(val).toLocaleString('id-ID');
        }
        return 'Rp ' + Math.round(val).toLocaleString('id-ID');
    };

    const el = function (tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    };

    // Create / Edit dialog
    const dlg = document.getElementById('modalSbuForm');
    const form = document.getElementById('formSbuModal');
    const titleEl = document.getElementById('sbu_modal_title');
    const submitBtn = document.getElementById('sbu_submit_btn');
    const idInput = document.getElementById('sbu_id');
    const tipeSelect = document.getElementById('sbu_tipe');
    const tahunInput = document.getElementById('sbu_tahun');
    const provInput = document.getElementById('sbu_provinsi');
    const kotaInput = document.getElementById('sbu_kota');
    const katSelect = document.getElementById('sbu_kategori');
    const namaInput = document.getElementById('sbu_nama_tarif');
    const harianInput = document.getElementById('sbu_harian');
    const penginapanInput = document.getElementById('sbu_penginapan');
    const transportInput = document.getElementById('sbu_transport');
    const activeInput = document.getElementById('sbu_is_active');
    const kodeSbmInput = document.getElementById('sbu_kode_sbm');
    const kelompokInput = document.getElementById('sbu_kelompok_sbm');
    const satuanInput = document.getElementById('sbu_satuan');
    const sifatSelect = document.getElementById('sbu_sifat');
    const mataUangSelect = document.getElementById('sbu_mata_uang');
    const keteranganInput = document.getElementById('sbu_keterangan');

    const groupKota = document.getElementById('sbu_group_kota');
    const groupKegiatan = document.getElementById('sbu_group_kegiatan');
    const wrapKategori = document.getElementById('sbu_wrap_kategori');
    const wrapNama = document.getElementById('sbu_wrap_nama');
    const wrapPenginapan = document.getElementById('sbu_wrap_penginapan');
    const wrapTransport = document.getElementById('sbu_wrap_transport');
    const labelHarian = document.getElementById('sbu_label_harian');

    function syncSchemaVisibility() {
        const val = tipeSelect.value;
        const isKota = val === 'jaldis_kota';
        const isUangSaku = val === 'uang_saku_kegiatan';
        const showKotaFields = isKota;
        const showNonKotaFields = !isKota;
        const showExtraMoney = isKota || val === 'referensi_jaldis';

        groupKota.classList.toggle('hidden', !showKotaFields);
        groupKota.classList.toggle('grid', showKotaFields);
        groupKegiatan.classList.toggle('hidden', !showNonKotaFields);
        groupKegiatan.classList.toggle('grid', showNonKotaFields);

        if (wrapKategori) wrapKategori.classList.toggle('hidden', !isUangSaku);
        if (wrapNama) {
            wrapNama.classList.toggle('sm:col-span-2', !isUangSaku);
            wrapNama.classList.toggle('sm:col-span-1', isUangSaku);
        }

        wrapPenginapan.classList.toggle('hidden', !showExtraMoney);
        wrapTransport.classList.toggle('hidden', !showExtraMoney);
        if (labelHarian) {
            labelHarian.textContent = val === 'honorarium' ? 'Besaran Honorarium *' : (isKota ? 'Uang Harian *' : 'Uang Harian / Tarif *');
        }

        provInput.required = isKota;
        provInput.disabled = !isKota;
        kotaInput.required = isKota;
        kotaInput.disabled = !isKota;
        penginapanInput.disabled = !showExtraMoney;
        transportInput.disabled = !showExtraMoney;

        namaInput.required = !isKota;
        namaInput.disabled = isKota;
        if (isKota) {
            namaInput.value = '';
            katSelect.value = 'jaldis_umum';
        }
    }

    if (tipeSelect) {
        tipeSelect.addEventListener('change', syncSchemaVisibility);
    }

    document.querySelectorAll('[data-sbu-create]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            const schema = btn.dataset.schema || 'jaldis_kota';
            form.action = form.dataset.storeUrl || form.action;
            titleEl.textContent = schema === 'jaldis_kota' ? 'Tambah Tarif Jaldis per Kota' : 'Tambah Tarif Uang Saku Kegiatan';
            submitBtn.textContent = 'Simpan Tarif SBU';
            idInput.value = '';
            tipeSelect.value = schema;
            tahunInput.value = '<?= $defaultTahun ?>';
            provInput.value = '';
            kotaInput.value = '';
            katSelect.value = schema === 'jaldis_kota' ? 'jaldis_umum' : 'operasi_sar';
            namaInput.value = '';
            harianInput.value = '0';
            penginapanInput.value = '0';
            transportInput.value = '0';
            kodeSbmInput.value = '';
            kelompokInput.value = '';
            satuanInput.value = '';
            sifatSelect.value = '';
            mataUangSelect.value = 'IDR';
            keteranganInput.value = '';
            activeInput.checked = true;
            syncSchemaVisibility();
            dlg.showModal();
        });
    });

    document.querySelectorAll('[data-sbu-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            form.action = form.dataset.updateUrl || form.action;
            titleEl.textContent = 'Edit Tarif SBU / SBM';
            submitBtn.textContent = 'Simpan Perubahan';
            idInput.value = btn.dataset.id || '';
            tipeSelect.value = btn.dataset.tipe || 'jaldis_kota';
            tahunInput.value = btn.dataset.tahun || '<?= $defaultTahun ?>';
            provInput.value = btn.dataset.provinsi || '';
            kotaInput.value = btn.dataset.kota || '';
            katSelect.value = btn.dataset.kategori || 'jaldis_umum';
            namaInput.value = btn.dataset.tipe === 'jaldis_kota' ? '' : (btn.dataset.namaTarif || '');
            harianInput.value = btn.dataset.harian || '0';
            penginapanInput.value = btn.dataset.penginapan || '0';
            transportInput.value = btn.dataset.transport || '0';
            kodeSbmInput.value = btn.dataset.kodeSbm || '';
            kelompokInput.value = btn.dataset.kelompokSbm || '';
            satuanInput.value = btn.dataset.satuan || '';
            sifatSelect.value = btn.dataset.sifatBiaya || '';
            mataUangSelect.value = btn.dataset.mataUang || 'IDR';
            keteranganInput.value = btn.dataset.keterangan || '';
            activeInput.checked = btn.dataset.active === '1';
            syncSchemaVisibility();
            dlg.showModal();
        });
    });

    // Detail Modal (rincian_json)
    let detailMap = {};
    const storeEl = document.getElementById('sbuDetailStore');
    if (storeEl) {
        try { detailMap = JSON.parse(storeEl.textContent || '{}'); } catch (e) { detailMap = {}; }
    }
    const detailDlg = document.getElementById('modalSbuDetail');
    const prettyLabels = {
        provinsi: 'Provinsi',
        kawasan: 'Kawasan',
        negara: 'Negara',
        asal: 'Kota Asal',
        tujuan: 'Kota/Kabupaten Tujuan',
        kota: 'Kota Tujuan',
        tingkat: 'Tingkat / Golongan',
        bagian: 'Bagian SBM',
        sub_bagian: 'Sub Bagian',
        uraian: 'Uraian',
        satuan: 'Satuan',
        lampiran: 'Lampiran',
        kode: 'Kode SBM',
        mata_uang: 'Mata Uang',
        besaran: 'Besaran Tarif',
        uang_harian_luar_kota: 'Uang Harian — Luar Kota',
        uang_harian_dalam_kota_8jam: 'Uang Harian — Dalam Kota > 8 Jam',
        uang_harian_diklat: 'Uang Harian — Diklat',
        penginapan_eselon_1: 'Penginapan — Pejabat Negara / Wamen / Eselon I',
        penginapan_eselon_2: 'Penginapan — Pejabat Negara Lainnya / Eselon II',
        penginapan_eselon_3_gol4: 'Penginapan — Eselon III / Golongan IV',
        penginapan_eselon_4_gol321: 'Penginapan — Eselon IV / Golongan III / II / I',
        taksi_bandara_one_way: 'Taksi Bandara/Terminal (One Way)',
        taksi_bandara_pp: 'Taksi Bandara/Terminal (PP)',
        transport_one_way: 'Transport Darat (One Way)',
        transport_pp: 'Transport Darat (PP)',
        one_way: 'Tarif One Way',
        pp: 'Tarif PP (2× One Way)',
        luar_kota: 'Luar Kota',
        dalam_kota_8jam: 'Dalam Kota > 8 Jam',
        halfday: 'Paket Halfday',
        fullday: 'Paket Fullday',
        fullboard: 'Paket Fullboard',
        fullboard_uh: 'Uang Harian Fullboard',
        transpor_dalam_kota_pp: 'Transpor Dalam Kab/Kota (PP)',
        bisnis_pp: 'Tiket Bisnis (PP)',
        ekonomi_pp: 'Tiket Ekonomi (PP)',
        eksekutif_pp: 'Tiket Eksekutif (PP)',
        satpam_pengemudi: 'Satpam & Pengemudi (OB)',
        kebersihan_pramubakti: 'Petugas Kebersihan & Pramubakti (OB)',
        golongan_a: 'Golongan A (OH)',
        golongan_b: 'Golongan B (OH)',
        golongan_c: 'Golongan C (OH)',
        golongan_d: 'Golongan D (OH)',
    };
    const numericKeys = new Set([
        'besaran', 'uang_harian_luar_kota', 'uang_harian_dalam_kota_8jam', 'uang_harian_diklat',
        'penginapan_eselon_1', 'penginapan_eselon_2', 'penginapan_eselon_3_gol4', 'penginapan_eselon_4_gol321',
        'taksi_bandara_one_way', 'taksi_bandara_pp', 'transport_one_way', 'transport_pp',
        'one_way', 'pp', 'luar_kota', 'dalam_kota_8jam', 'halfday', 'fullday', 'fullboard',
        'fullboard_uh', 'transpor_dalam_kota_pp', 'bisnis_pp', 'ekonomi_pp', 'eksekutif_pp',
        'satpam_pengemudi', 'kebersihan_pramubakti', 'golongan_a', 'golongan_b', 'golongan_c', 'golongan_d',
    ]);

    document.addEventListener('click', function (ev) {
        const btn = ev.target.closest('[data-sbu-detail]');
        if (!btn || !detailDlg) return;
        const item = detailMap[btn.dataset.sbuDetail];
        if (!item) return;

        document.getElementById('sbuDetailTipe').textContent = item.tipe_label || '-';
        document.getElementById('sbuDetailKode').textContent = item.kode_sbm || '-';
        const sifatBadge = document.getElementById('sbuDetailSifat');
        if (item.sifat_biaya === 'batas_tertinggi') {
            sifatBadge.textContent = 'Batas Tertinggi (Lampiran I)';
            sifatBadge.classList.remove('hidden');
        } else if (item.sifat_biaya === 'dapat_dilampaui') {
            sifatBadge.textContent = 'Dapat Dilampaui (Lampiran II)';
            sifatBadge.classList.remove('hidden');
        } else {
            sifatBadge.classList.add('hidden');
        }
        document.getElementById('sbuDetailTitle').textContent = item.nama_tarif || item.kota_tujuan || '-';
        document.getElementById('sbuDetailSubtitle').textContent = (item.kelompok_sbm || '') + (item.tahun_anggaran ? ' · TA ' + item.tahun_anggaran : '');

        const tbody = document.getElementById('sbuDetailBody');
        tbody.textContent = '';
        const rincian = item.rincian || {};
        const keys = Object.keys(rincian);
        if (keys.length === 0) {
            const tr = document.createElement('tr');
            const td = el('td', 'px-3 py-4 text-center italic text-slate-400', 'Tidak ada rincian tambahan.');
            td.colSpan = 2;
            tr.appendChild(td);
            tbody.appendChild(tr);
        } else {
            keys.forEach(function (k) {
                const v = rincian[k];
                if (v === null || v === undefined || v === '') return;
                const tr = document.createElement('tr');
                tr.appendChild(el('td', 'px-3 py-2 text-slate-600 dark:text-slate-300', prettyLabels[k] || k));
                const isNum = numericKeys.has(k) && !Number.isNaN(Number(v));
                const valTxt = isNum ? fmtMoney(v, item.mata_uang) : String(v);
                tr.appendChild(el('td', 'px-3 py-2 text-right font-mono font-semibold text-slate-900 dark:text-white', valTxt));
                tbody.appendChild(tr);
            });
        }

        detailDlg.showModal();
    });

    // Interactive SBM PDF Import Modal
    const importDlg = document.getElementById('modalSbuImportSbm');
    const btnOpenImport = document.getElementById('btnOpenImportSbm');
    const previewForm = document.getElementById('formPreviewSbm');
    const confirmForm = document.getElementById('formImportSbmConfirm');
    const btnPreview = document.getElementById('btnPreviewSbm');
    const modeSelect = document.getElementById('sbm_mode_select');
    const confirmModeInput = document.getElementById('sbm_confirm_mode');
    const tokenInput = document.getElementById('sbm_preview_token');
    const previewMeta = document.getElementById('sbmPreviewMeta');
    const groupListEl = document.getElementById('sbmGroupList');
    const previewBody = document.getElementById('sbmPreviewBody');
    const selectAllGroupsChk = document.getElementById('sbmSelectAllGroups');
    const selGroupsCountEl = document.getElementById('sbmSelectedGroupsCount');
    const selItemsCountEl = document.getElementById('sbmSelectedItemsCount');
    const previewSearch = document.getElementById('sbmPreviewSearch');
    const capNote = document.getElementById('sbmPreviewCapNote');

    let cachedSbmItems = [];
    let cachedSbmGroups = [];

    const renderSbmPreviewTable = function () {
        if (!previewBody) return;
        const checkedBoxes = groupListEl ? Array.from(groupListEl.querySelectorAll('input[name="selected_groups[]"]:checked')) : [];
        const selectedKeys = new Set(checkedBoxes.map(function (c) { return c.value; }));
        const q = previewSearch ? previewSearch.value.trim().toLowerCase() : '';

        const filtered = cachedSbmItems.filter(function (it) {
            if (!selectedKeys.has(it.group_key)) return false;
            if (!q) return true;
            const hay = ((it.kode_sbm || '') + ' ' + (it.nama_tarif || '') + ' ' + (it.kelompok_sbm || '') + ' ' + (it.provinsi || '')).toLowerCase();
            return hay.includes(q);
        });

        if (selGroupsCountEl) selGroupsCountEl.textContent = String(checkedBoxes.length);
        if (selItemsCountEl) {
            const totalCheckedItems = cachedSbmItems.filter(function (it) { return selectedKeys.has(it.group_key); }).length;
            selItemsCountEl.textContent = String(totalCheckedItems);
        }
        const allBoxes = groupListEl ? groupListEl.querySelectorAll('input[name="selected_groups[]"]') : [];
        if (selectAllGroupsChk && allBoxes.length > 0) {
            selectAllGroupsChk.checked = checkedBoxes.length === allBoxes.length;
            selectAllGroupsChk.indeterminate = checkedBoxes.length > 0 && checkedBoxes.length < allBoxes.length;
        }

        previewBody.textContent = '';
        const cap = 150;
        const shown = filtered.slice(0, cap);
        if (capNote) {
            capNote.textContent = filtered.length > cap
                ? 'Menampilkan ' + cap + ' dari ' + filtered.length + ' baris (seluruh baris kelompok terpilih tetap akan diimpor).'
                : 'Menampilkan ' + filtered.length + ' baris.';
        }

        if (shown.length === 0) {
            const tr = document.createElement('tr');
            const td = el('td', 'px-3 py-6 text-center italic text-slate-400', 'Tidak ada baris tarif untuk pilihan kelompok/pencarian ini.');
            td.colSpan = 6;
            tr.appendChild(td);
            previewBody.appendChild(tr);
            return;
        }

        shown.forEach(function (it) {
            const tr = document.createElement('tr');
            tr.className = 'align-top hover:bg-slate-50 dark:hover:bg-slate-800/40';
            const tdKode = el('td', 'px-3 py-1.5 whitespace-nowrap');
            tdKode.appendChild(el('div', 'font-mono text-[11px] font-bold text-slate-800 dark:text-slate-100', it.kode_sbm || '-'));
            tdKode.appendChild(el('div', 'text-[10px] text-slate-500 dark:text-slate-400', it.tipe_tarif || ''));
            tr.appendChild(tdKode);

            const tdNama = el('td', 'px-3 py-1.5');
            tdNama.appendChild(el('div', 'font-medium text-slate-800 dark:text-slate-100', it.nama_tarif || '-'));
            tdNama.appendChild(el('div', 'text-[10px] text-slate-500 dark:text-slate-400', it.kelompok_sbm || ''));
            tr.appendChild(tdNama);

            tr.appendChild(el('td', 'px-3 py-1.5 whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300', it.satuan || '-'));
            tr.appendChild(el('td', 'px-3 py-1.5 whitespace-nowrap text-right font-mono text-[11px] font-semibold', Number(it.uang_harian) > 0 ? fmtMoney(it.uang_harian, it.mata_uang) : '—'));
            tr.appendChild(el('td', 'px-3 py-1.5 whitespace-nowrap text-right font-mono text-[11px]', Number(it.uang_penginapan) > 0 ? fmtMoney(it.uang_penginapan, it.mata_uang) : '—'));
            tr.appendChild(el('td', 'px-3 py-1.5 whitespace-nowrap text-right font-mono text-[11px]', Number(it.uang_transport) > 0 ? fmtMoney(it.uang_transport, it.mata_uang) : '—'));
            previewBody.appendChild(tr);
        });
    };

    if (btnOpenImport && importDlg) {
        btnOpenImport.addEventListener('click', function () {
            if (confirmForm) confirmForm.classList.add('hidden');
            if (tokenInput) tokenInput.value = '';
            cachedSbmItems = [];
            cachedSbmGroups = [];
            importDlg.showModal();
        });
    }

    if (modeSelect && confirmModeInput) {
        modeSelect.addEventListener('change', function () {
            confirmModeInput.value = modeSelect.value;
        });
    }

    if (selectAllGroupsChk) {
        selectAllGroupsChk.addEventListener('change', function () {
            const boxes = groupListEl ? groupListEl.querySelectorAll('input[name="selected_groups[]"]') : [];
            boxes.forEach(function (chk) { chk.checked = selectAllGroupsChk.checked; });
            renderSbmPreviewTable();
        });
    }

    if (previewSearch) {
        previewSearch.addEventListener('input', renderSbmPreviewTable);
    }

    if (previewForm) {
        previewForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const fileInp = document.getElementById('sbm_file_pdf');
            if (!fileInp || !fileInp.files || fileInp.files.length === 0) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Pilih berkas PDF SBM terlebih dahulu.', 'warning', 'Berkas Belum Dipilih');
                }
                return;
            }

            const csrfInp = previewForm.querySelector('input[name="_csrf"]');
            const csrfToken = csrfInp ? csrfInp.value : '';
            const fd = new FormData(previewForm);
            const origLabel = btnPreview ? btnPreview.textContent : '';
            if (btnPreview) {
                btnPreview.disabled = true;
                btnPreview.textContent = 'Mengekstrak PDF SBM...';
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
                        const msg = (res.json && res.json.message) ? res.json.message : 'Gagal mengekstrak PDF SBM.';
                        if (typeof window.showToast === 'function') {
                            window.showToast(msg, 'error', 'Ekstraksi Gagal');
                        }
                        return;
                    }

                    const meta = res.json.meta || {};
                    cachedSbmItems = Array.isArray(res.json.items) ? res.json.items : [];
                    cachedSbmGroups = Array.isArray(meta.groups) ? meta.groups : [];
                    if (tokenInput) tokenInput.value = res.json.preview_token || '';
                    if (confirmModeInput && modeSelect) confirmModeInput.value = modeSelect.value;

                    if (previewMeta) {
                        previewMeta.textContent = '';
                        const byTipe = meta.counts_by_tipe || {};
                        const cards = [
                            ['Peraturan', meta.nomor_peraturan || 'PMK SBM'],
                            ['Tahun Anggaran', String(meta.tahun_anggaran || '-')],
                            ['Jaldis per Kota', String(byTipe.jaldis_kota || 0) + ' baris'],
                            ['Referensi Jaldis', String(byTipe.referensi_jaldis || 0) + ' baris'],
                            ['Honorarium', String(byTipe.honorarium || 0) + ' baris'],
                        ];
                        cards.forEach(function (mc) {
                            const box = el('div', '');
                            box.appendChild(el('div', 'text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300', mc[0]));
                            box.appendChild(el('div', 'mt-0.5 font-mono text-xs font-bold', mc[1]));
                            previewMeta.appendChild(box);
                        });
                    }

                    if (groupListEl) {
                        groupListEl.textContent = '';
                        cachedSbmGroups.forEach(function (g) {
                            const lbl = el('label', 'inline-flex cursor-pointer items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200');
                            const left = el('span', 'flex min-w-0 items-center gap-1.5');
                            const chk = document.createElement('input');
                            chk.type = 'checkbox';
                            chk.name = 'selected_groups[]';
                            chk.value = g.key || '';
                            chk.checked = true;
                            chk.className = 'h-3.5 w-3.5 shrink-0 rounded border-slate-300 text-amber-600 focus:ring-amber-500';
                            chk.addEventListener('change', renderSbmPreviewTable);
                            left.appendChild(chk);
                            left.appendChild(el('span', 'truncate font-medium', g.label || g.key));
                            lbl.appendChild(left);
                            lbl.appendChild(el('span', 'shrink-0 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300', String(g.count || 0)));
                            groupListEl.appendChild(lbl);
                        });
                    }

                    if (previewSearch) previewSearch.value = '';
                    renderSbmPreviewTable();
                    if (confirmForm) confirmForm.classList.remove('hidden');
                    if (typeof window.showToast === 'function') {
                        window.showToast('Berhasil mengekstrak ' + cachedSbmItems.length + ' baris tarif dari PDF SBM.', 'success', 'Pratinjau Siap');
                    }
                })
                .catch(function () {
                    if (typeof window.showToast === 'function') {
                        window.showToast('Koneksi gagal saat membaca PDF SBM.', 'error', 'Gagal Memproses');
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
            const checked = groupListEl ? groupListEl.querySelectorAll('input[name="selected_groups[]"]:checked') : [];
            if (checked.length === 0) {
                e.preventDefault();
                if (typeof window.showToast === 'function') {
                    window.showToast('Pilih minimal satu kelompok tarif SBM untuk diimpor.', 'warning', 'Tidak Ada Kelompok Dipilih');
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

    document.querySelectorAll('form[data-confirm-title]').forEach(function (confirmFormEl) {
        confirmFormEl.addEventListener('submit', function (e) {
            if (confirmFormEl.dataset.confirmed === '1') return;
            e.preventDefault();
            window.confirmAction({
                title: confirmFormEl.dataset.confirmTitle || 'Konfirmasi',
                text: confirmFormEl.dataset.confirmText || 'Apakah Anda yakin?',
                confirmText: confirmFormEl.dataset.confirmBtn || 'Ya, Hapus',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    confirmFormEl.dataset.confirmed = '1';
                    confirmFormEl.submit();
                }
            });
        });
    });
});
</script>
