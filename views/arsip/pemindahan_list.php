<?php
declare(strict_types=1);

$rows = is_array($rows ?? null) ? $rows : [];
$stats = is_array($stats ?? null) ? $stats : [];
$availableYears = is_array($availableYears ?? null) ? $availableYears : [];
$selectedTahun = isset($selectedTahun) && $selectedTahun !== null ? (int) $selectedTahun : null;
$eligibleBerkas = is_array($eligibleBerkas ?? null) ? $eligibleBerkas : [];
$settings = is_array($settings ?? null) ? $settings : [];
$todayWita = (string) ($todayWita ?? RetentionService::todayWita());
$currentYear = (int) ($currentYear ?? substr($todayWita, 0, 4));

$pegawaiApiUrl = AppUrlHelper::url('?api=pegawai_search_arsip');
$storeUrl = AppUrlHelper::url('?action=pemindahan_store');
$deleteUrl = AppUrlHelper::url('?action=pemindahan_delete');
$selfUrl = AppUrlHelper::url('?page=arsip_pemindahan');

$totalCount = (int) ($stats['total'] ?? count($rows));
$draftCount = (int) ($stats['draft'] ?? 0);
$disahkanCount = (int) ($stats['disahkan'] ?? 0);
$totalBerkasMoved = (int) ($stats['total_berkas_dipindahkan'] ?? 0);

ob_start();
foreach ($rows as $row):
    $idBa = (int) ($row['id_pemindahan'] ?? 0);
    $nomorBa = (string) ($row['nomor_ba'] ?? '-');
    $tglBa = (string) ($row['tgl_pemindahan'] ?? '');
    $tahunPel = (int) ($row['tahun_pelaporan'] ?? 0);
    $p1Nama = (string) ($row['pihak_pertama_nama'] ?? '-');
    $p1Jab = (string) ($row['pihak_pertama_jabatan'] ?? '');
    $p2Nama = (string) ($row['pihak_kedua_nama'] ?? '-');
    $p2Jab = (string) ($row['pihak_kedua_jabatan'] ?? '');
    $jmlBerkas = (int) ($row['jumlah_berkas'] ?? 0);
    $kurun = (string) ($row['kurun_waktu_label'] ?? '-');
    $lokasi = (string) ($row['lokasi_tujuan'] ?? '');
    $status = (string) ($row['status'] ?? 'draft');
    $isDraft = ($status === 'draft');
    $statusCls = $isDraft
        ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300'
        : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300';
    $searchText = trim(implode(' ', [$nomorBa, $p1Nama, $p1Jab, $p2Nama, $p2Jab, $lokasi, $status, (string) $tahunPel]));
    ?>
    <tr data-row-id="<?= $idBa ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $idBa)) ?>"
               class="font-mono text-xs font-bold text-slate-900 hover:text-role-primary dark:text-white">
                <?= SecurityHelper::e($nomorBa) ?>
            </a>
            <div class="mt-0.5 text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e(DateHelper::formatIndo($tglBa)) ?> &middot; TA <?= $tahunPel ?>
            </div>
        </td>
        <td class="max-w-[200px]">
            <div class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($p1Nama) ?></div>
            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($p1Jab) ?></div>
        </td>
        <td class="max-w-[200px]">
            <div class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($p2Nama) ?></div>
            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($p2Jab) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs tabular-nums">
            <div class="font-bold text-slate-900 dark:text-white"><?= $jmlBerkas ?> berkas</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Kurun: <?= SecurityHelper::e($kurun) ?></div>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $statusCls ?>">
                <?= $isDraft ? 'Draft' : 'Disahkan' ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $idBa)) ?>"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">
                    Detail
                </a>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=doc_canvas&doc_type=arsip_ba_pemindahan&ref_id=' . $idBa)) ?>"
                   class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Canvas BA
                </a>
                <?php if ($isDraft): ?>
                    <form action="<?= SecurityHelper::e($deleteUrl) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus draft Berita Acara <?= SecurityHelper::e($nomorBa) ?>? Seluruh berkas akan dikembalikan ke status Inaktif."
                          data-confirm-title="Hapus Draft BA Pemindahan"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_pemindahan" value="<?= $idBa ?>">
                        <button type="submit"
                                class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-800 dark:text-rose-400">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_arsip_pemindahan';
$dtSearchPlaceholder = 'Cari nomor BA, Pihak Pertama, Pihak Kedua, atau lokasi tujuan...';
$dtPills = [
    'key' => 'status',
    'items' => [
        ['value' => 'ALL', 'label' => 'Semua (' . count($rows) . ')'],
        ['value' => 'draft', 'label' => 'Draft'],
        ['value' => 'disahkan', 'label' => 'Disahkan'],
    ],
];
$dtSelectable = false;
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor BA & Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Pihak Pertama (Penyerah)', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Pihak Kedua (Penerima)', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Ringkasan Berkas', 'sortable' => false, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada Berita Acara Pemindahan arsip inaktif.';
?>

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form action="<?= SecurityHelper::e($selfUrl) ?>" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="arsip_pemindahan">
            <label for="pemindahan-filter-tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun Pelaporan:</label>
            <select id="pemindahan-filter-tahun"
                    name="tahun"
                    data-modal-picker="off"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <option value="all" <?= $selectedTahun === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                <?php foreach ($availableYears as $yr): ?>
                    <option value="<?= (int) $yr ?>" <?= $selectedTahun === (int) $yr ? 'selected' : '' ?>><?= (int) $yr ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Terapkan
            </button>
        </form>

        <button type="button"
                data-open-ba-create
                class="btn-role inline-flex items-center gap-2 text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Buat Berita Acara Pemindahan
        </button>
    </div>

    <div class="kpi-strip grid-cols-2 sm:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total BA</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= $totalCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Draft</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400"><?= $draftCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Disahkan</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400"><?= $disahkanCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-sky-600 dark:text-sky-400">Berkas Dipindahkan</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-sky-600 dark:text-sky-400"><?= $totalBerkasMoved ?></div>
        </div>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Create BA Pemindahan Modal -->
<dialog id="ba-create-modal"
        data-pegawai-api="<?= SecurityHelper::e($pegawaiApiUrl) ?>"
        class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e($storeUrl) ?>" method="POST" class="flex max-h-[88vh] flex-col">
        <?= CsrfHelper::field() ?>

        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Buat Draft Berita Acara Pemindahan</h2>
            <button type="button" data-dialog-close aria-label="Tutup dialog"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto px-6 py-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="ba-nomor" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Berita Acara *</label>
                    <input type="text" id="ba-nomor" name="nomor_ba" required maxlength="120"
                           placeholder="Mis. BA.01/ADM.05/SARKDI-2026"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="ba-tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Pelaporan</label>
                    <input type="number" id="ba-tahun" name="tahun_pelaporan" min="2000" max="2155" value="<?= $currentYear ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="ba-tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pemindahan *</label>
                    <input type="date" id="ba-tgl" name="tgl_pemindahan" required value="<?= SecurityHelper::e($todayWita) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="ba-lokasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi / Unit Tujuan</label>
                    <input type="text" id="ba-lokasi" name="lokasi_tujuan" maxlength="150"
                           value="<?= SecurityHelper::e(ArsipPemindahanModel::DEFAULT_LOKASI_TUJUAN) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <!-- Pihak Pertama -->
            <fieldset class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                <legend class="px-2 text-xs font-bold text-slate-700 dark:text-slate-200">Pihak Pertama (Yang Menyerahkan)</legend>
                <input type="hidden" name="pihak_pertama_pegawai_id" id="p1-pegawai-id" value="">
                <div class="mb-2 flex items-center justify-end gap-2">
                    <button type="button" data-pick-pegawai="p1"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        Pilih dari Pegawai
                    </button>
                    <button type="button" data-clear-pegawai="p1"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Input Manual
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <input type="text" name="pihak_pertama_nama" id="p1-nama" required maxlength="150" placeholder="Nama lengkap *"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="pihak_pertama_nip" id="p1-nip" maxlength="50" placeholder="NIP"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="pihak_pertama_pangkat" id="p1-pangkat" maxlength="100" placeholder="Pangkat / Golongan"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="pihak_pertama_jabatan" id="p1-jabatan" required maxlength="150" placeholder="Jabatan *"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </fieldset>

            <!-- Pihak Kedua -->
            <fieldset class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                <legend class="px-2 text-xs font-bold text-slate-700 dark:text-slate-200">Pihak Kedua (Yang Menerima / Unit Kearsipan)</legend>
                <input type="hidden" name="pihak_kedua_pegawai_id" id="p2-pegawai-id" value="">
                <div class="mb-2 flex items-center justify-end gap-2">
                    <button type="button" data-pick-pegawai="p2"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        Pilih dari Pegawai
                    </button>
                    <button type="button" data-clear-pegawai="p2"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Penerima Eksternal Manual
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <input type="text" name="pihak_kedua_nama" id="p2-nama" required maxlength="150" placeholder="Nama lengkap *"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="pihak_kedua_nip" id="p2-nip" maxlength="50" placeholder="NIP"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="pihak_kedua_pangkat" id="p2-pangkat" maxlength="100" placeholder="Pangkat / Golongan"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="pihak_kedua_jabatan" id="p2-jabatan" required maxlength="150" placeholder="Jabatan *"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </fieldset>

            <!-- Mengetahui -->
            <fieldset class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                <legend class="px-2 text-xs font-bold text-slate-700 dark:text-slate-200">Mengetahui (opsional, fallback pimpinan Pengaturan)</legend>
                <input type="hidden" name="mengetahui_pegawai_id" id="mk-pegawai-id" value="">
                <div class="mb-2 flex items-center justify-end gap-2">
                    <button type="button" data-pick-pegawai="mk"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        Pilih dari Pegawai
                    </button>
                    <button type="button" data-clear-pegawai="mk"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Input Manual
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <input type="text" name="mengetahui_nama" id="mk-nama" maxlength="150"
                           value="<?= SecurityHelper::e((string) ($settings['nama_pimpinan'] ?? '')) ?>" placeholder="Nama lengkap"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="mengetahui_nip" id="mk-nip" maxlength="50"
                           value="<?= SecurityHelper::e((string) ($settings['nip_pimpinan'] ?? '')) ?>" placeholder="NIP"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="mengetahui_pangkat" id="mk-pangkat" maxlength="100" placeholder="Pangkat / Golongan"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <input type="text" name="mengetahui_jabatan" id="mk-jabatan" maxlength="150"
                           value="<?= SecurityHelper::e((string) ($settings['jabatan_pimpinan'] ?? '')) ?>" placeholder="Jabatan"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </fieldset>

            <div>
                <label for="ba-ket" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Tambahan</label>
                <textarea id="ba-ket" name="keterangan" rows="2"
                          placeholder="Catatan opsional pelaksanaan pemindahan arsip inaktif"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>

            <!-- Eligible Berkas Checklist -->
            <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                        Pilih Berkas Arsip Inaktif (<?= count($eligibleBerkas) ?> tersedia)
                    </span>
                    <input type="search" id="ba-berkas-filter" placeholder="Saring berkas..."
                           class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div id="ba-berkas-list" class="max-h-48 space-y-1.5 overflow-y-auto pr-1">
                    <?php if ($eligibleBerkas === []): ?>
                        <div class="rounded-lg border border-dashed border-slate-300 px-3 py-4 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                            Belum ada berkas berstatus Inaktif / Usul Pindah yang bebas dari BA aktif. Draft tetap dapat dibuat lalu dilengkapi kemudian.
                        </div>
                    <?php else: ?>
                        <?php foreach ($eligibleBerkas as $eb): ?>
                            <?php
                            $ebId = (int) $eb['id_berkas'];
                            $ebLabel = $eb['grup_primer'] . ' #' . $eb['no_berkas'] . ' (' . $eb['tahun_berkas'] . ') — ' . $eb['judul_berkas'];
                            $ebSearch = strtolower($ebLabel . ' ' . $eb['kode_klasifikasi']);
                            ?>
                            <label data-berkas-item="<?= SecurityHelper::e($ebSearch) ?>"
                                   class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800/70">
                                <input type="checkbox" name="berkas_ids[]" value="<?= $ebId ?>" class="mt-0.5 rounded border-slate-300">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($ebLabel) ?></span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                        <?= SecurityHelper::e($eb['kode_klasifikasi']) ?> &middot; Kurun <?= SecurityHelper::e($eb['kurun_waktu_label']) ?> &middot; <?= (int) $eb['jumlah_item'] ?> item / <?= (int) $eb['total_lembar'] ?> lbr &middot; <?= SecurityHelper::e($eb['skkaad']) ?>
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-6 py-3.5 dark:border-slate-800">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Draft BA</button>
        </div>
    </form>
</dialog>

<!-- Shared Async Pegawai Picker Modal -->
<dialog id="ba-pegawai-picker"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex max-h-[80vh] flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 id="ba-picker-title" class="text-sm font-bold text-slate-900 dark:text-white">Pilih Pegawai</h3>
            <button type="button" data-dialog-close aria-label="Tutup pencarian"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
            <input type="search" id="ba-picker-search" placeholder="Cari nama, NIP, jabatan, atau unit..."
                   class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            <button type="button" id="ba-picker-go" class="btn-role px-3 py-2 text-xs">Cari</button>
        </div>
        <div id="ba-picker-list" class="min-h-[180px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
        <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
            <span id="ba-picker-info" class="text-[11px] tabular-nums text-slate-500 dark:text-slate-400"></span>
            <div class="flex items-center gap-1.5">
                <button type="button" id="ba-picker-prev" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Sebelumnya</button>
                <span id="ba-picker-page" class="px-1 font-mono text-[11px] tabular-nums text-slate-600 dark:text-slate-300">1 / 1</span>
                <button type="button" id="ba-picker-next" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Berikutnya</button>
            </div>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const createModal = document.getElementById('ba-create-modal');
    const pickerModal = document.getElementById('ba-pegawai-picker');
    const pegawaiApi = createModal ? (createModal.getAttribute('data-pegawai-api') || '') : '';
    const pickerSearch = document.getElementById('ba-picker-search');
    const pickerList = document.getElementById('ba-picker-list');
    const pickerInfo = document.getElementById('ba-picker-info');
    const pickerPage = document.getElementById('ba-picker-page');
    const pickerPrev = document.getElementById('ba-picker-prev');
    const pickerNext = document.getElementById('ba-picker-next');
    const berkasFilter = document.getElementById('ba-berkas-filter');

    let activePrefix = 'p1';
    let curPage = 1;
    let totalPages = 1;
    let timer = null;

    function makeEl(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function renderMessage(text) {
        if (!pickerList) return;
        pickerList.replaceChildren(
            makeEl('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', text)
        );
    }

    function applyPegawai(prefix, item) {
        const idEl = document.getElementById(prefix + '-pegawai-id');
        const namaEl = document.getElementById(prefix + '-nama');
        const nipEl = document.getElementById(prefix + '-nip');
        const pangkatEl = document.getElementById(prefix + '-pangkat');
        const jabEl = document.getElementById(prefix + '-jabatan');
        if (idEl) idEl.value = String(item.id_pegawai || '');
        if (namaEl) namaEl.value = String(item.nama_lengkap || '');
        if (nipEl) nipEl.value = String(item.nip || '');
        if (pangkatEl) pangkatEl.value = String(item.pangkat_golongan || '');
        if (jabEl) jabEl.value = String(item.jabatan || '');
    }

    function loadPegawai(page) {
        curPage = Math.max(1, page);
        const q = pickerSearch ? (pickerSearch.value || '').trim() : '';
        const sep = pegawaiApi.indexOf('?') === -1 ? '?' : '&';
        const url = pegawaiApi + sep + new URLSearchParams({ q: q, page: String(curPage), per_page: '10' }).toString();
        renderMessage('Memuat data pegawai...');
        const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
        fetcher(url, { method: 'GET' })
            .then(function (r) {
                if (!r.ok) throw new Error('Gagal memuat pegawai (HTTP ' + r.status + ').');
                return r.json();
            })
            .then(function (data) {
                const items = Array.isArray(data && data.items) ? data.items : [];
                const total = Number((data && data.total) || items.length || 0);
                totalPages = Math.max(1, Number((data && data.total_pages) || 1));
                pickerPage.textContent = curPage + ' / ' + totalPages;
                pickerInfo.textContent = 'Total ' + total + ' pegawai';
                pickerPrev.disabled = curPage <= 1;
                pickerNext.disabled = curPage >= totalPages;
                if (items.length === 0) {
                    renderMessage('Tidak ada pegawai ditemukan.');
                    return;
                }
                const frag = document.createDocumentFragment();
                items.forEach(function (it) {
                    const btn = makeEl('button', 'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800');
                    btn.type = 'button';
                    const left = makeEl('div', 'min-w-0 flex-1');
                    left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
                    const meta = [];
                    if (it.nip) meta.push('NIP ' + it.nip);
                    if (it.pangkat_golongan) meta.push(it.pangkat_golongan);
                    if (it.jabatan) meta.push(it.jabatan);
                    left.appendChild(makeEl('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', meta.join(' • ') || '-'));
                    btn.appendChild(left);
                    btn.appendChild(makeEl('span', 'shrink-0 text-[11px] font-semibold text-role-primary', 'Pilih'));
                    btn.addEventListener('click', function () {
                        applyPegawai(activePrefix, it);
                        pickerModal.close();
                    });
                    frag.appendChild(btn);
                });
                pickerList.replaceChildren(frag);
            })
            .catch(function (err) {
                renderMessage(err && err.message ? err.message : 'Gagal memuat pegawai.');
            });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-open-ba-create]') && createModal) {
            createModal.showModal();
            return;
        }
        const pickBtn = e.target.closest('[data-pick-pegawai]');
        if (pickBtn && pickerModal) {
            activePrefix = pickBtn.getAttribute('data-pick-pegawai') || 'p1';
            if (pickerSearch) pickerSearch.value = '';
            pickerModal.showModal();
            loadPegawai(1);
            return;
        }
        const clearBtn = e.target.closest('[data-clear-pegawai]');
        if (clearBtn) {
            const p = clearBtn.getAttribute('data-clear-pegawai') || 'p1';
            ['pegawai-id', 'nama', 'nip', 'pangkat', 'jabatan'].forEach(function (suffix) {
                const el = document.getElementById(p + '-' + suffix);
                if (el) el.value = '';
            });
            const namaEl = document.getElementById(p + '-nama');
            if (namaEl) namaEl.focus();
        }
    });

    ['p1', 'p2', 'mk'].forEach(function (prefix) {
        const namaEl = document.getElementById(prefix + '-nama');
        const idEl = document.getElementById(prefix + '-pegawai-id');
        if (namaEl && idEl) {
            namaEl.addEventListener('input', function () {
                idEl.value = '';
            });
        }
    });

    if (berkasFilter) {
        berkasFilter.addEventListener('input', function () {
            const q = (berkasFilter.value || '').trim().toLowerCase();
            document.querySelectorAll('[data-berkas-item]').forEach(function (el) {
                const hay = el.getAttribute('data-berkas-item') || '';
                el.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
            });
        });
    }

    const goBtn = document.getElementById('ba-picker-go');
    if (goBtn) goBtn.addEventListener('click', function () { loadPegawai(1); });
    if (pickerSearch) {
        pickerSearch.addEventListener('input', function () {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function () { loadPegawai(1); }, 260);
        });
    }
    if (pickerPrev) pickerPrev.addEventListener('click', function () { if (curPage > 1) loadPegawai(curPage - 1); });
    if (pickerNext) pickerNext.addEventListener('click', function () { if (curPage < totalPages) loadPegawai(curPage + 1); });

    [createModal, pickerModal].forEach(function (dlg) {
        if (!dlg) return;
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    });
});
</script>
