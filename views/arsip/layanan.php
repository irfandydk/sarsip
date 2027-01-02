<?php
declare(strict_types=1);

$rows = is_array($rows ?? null) ? $rows : [];
$stats = is_array($stats ?? null) ? $stats : [];
$availableYears = is_array($availableYears ?? null) ? $availableYears : [];
$selectedTahun = isset($selectedTahun) && $selectedTahun !== null ? (int) $selectedTahun : null;
$todayWita = (string) ($todayWita ?? RetentionService::todayWita());

$totalCount = (int) ($stats['total'] ?? count($rows));
$dipinjamCount = (int) ($stats['dipinjam'] ?? 0);
$dikembalikanCount = (int) ($stats['dikembalikan'] ?? 0);
$selesaiCount = (int) ($stats['selesai'] ?? 0);
$fotokopiCount = (int) ($stats['fotokopi_salinan'] ?? 0);
$digitalCount = (int) ($stats['akses_digital'] ?? 0);

$jenisLabels = ArsipLayananModel::JENIS_LABELS;
$statusLabels = ArsipLayananModel::STATUS_LABELS;

$pegawaiApiUrl = AppUrlHelper::url('?api=pegawai_search_arsip');
$berkasApiUrl = AppUrlHelper::url('?api=berkas_search');
$storeUrl = AppUrlHelper::url('?action=layanan_store');
$returnUrl = AppUrlHelper::url('?action=layanan_kembalikan');
$deleteUrl = AppUrlHelper::url('?action=layanan_delete');
$selfUrl = AppUrlHelper::url('?page=arsip_layanan');

ob_start();
foreach ($rows as $row):
    $idLayanan = (int) ($row['id_layanan'] ?? 0);
    $jenis = (string) ($row['jenis_layanan'] ?? 'peminjaman_fisik');
    $status = (string) ($row['status_layanan'] ?? 'dipinjam');
    $tglPinjam = (string) ($row['tgl_pinjam'] ?? '');
    $tglJatuhTempo = (string) ($row['tgl_jatuh_tempo'] ?? '');
    $tglKembali = (string) ($row['tgl_kembali'] ?? '');
    $namaPeminjam = (string) ($row['nama_peminjam'] ?? '-');
    $unitPeminjam = (string) ($row['unit_peminjam'] ?? '');
    $keperluan = (string) ($row['keperluan'] ?? '-');
    $catatan = (string) ($row['catatan'] ?? '');
    $idBerkas = $row['id_berkas'] !== null ? (int) $row['id_berkas'] : 0;
    $idDoc = $row['id_doc'] !== null ? (int) $row['id_doc'] : 0;
    $judulBerkas = (string) ($row['judul_berkas'] ?? '');
    $grupPrimer = (string) ($row['grup_primer'] ?? '');
    $noBerkas = isset($row['no_berkas']) && $row['no_berkas'] !== null ? (int) $row['no_berkas'] : 0;
    $tahunBerkas = isset($row['tahun_berkas']) && $row['tahun_berkas'] !== null ? (int) $row['tahun_berkas'] : 0;
    $nomorSurat = (string) ($row['nomor_surat'] ?? '');
    $docJudul = (string) ($row['doc_judul'] ?? '');

    $berkasBadge = '';
    if ($idBerkas > 0 && $grupPrimer !== '' && $noBerkas > 0) {
        $berkasBadge = $grupPrimer . ' #' . $noBerkas . ($tahunBerkas > 0 ? ' (' . $tahunBerkas . ')' : '');
    }

    $jenisCls = match ($jenis) {
        'peminjaman_fisik' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        'fotokopi_salinan' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300',
        default => 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    };
    $statusCls = match ($status) {
        'dipinjam' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        'dikembalikan' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
        default => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    };
    $isOverdue = ($status === 'dipinjam' && $tglJatuhTempo !== '' && $tglJatuhTempo < $todayWita);

    $searchText = trim(implode(' ', [
        $namaPeminjam,
        $unitPeminjam,
        $keperluan,
        $catatan,
        $berkasBadge,
        $judulBerkas,
        $nomorSurat,
        $docJudul,
        $jenisLabels[$jenis] ?? $jenis,
        $statusLabels[$status] ?? $status,
    ]));
    ?>
    <tr data-row-id="<?= $idLayanan ?>"
        data-filter-jenis="<?= SecurityHelper::e($jenis) ?>"
        data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap text-xs tabular-nums text-slate-700 dark:text-slate-200"
            data-sort-value="<?= SecurityHelper::e($tglPinjam) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglPinjam)) ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $jenisCls ?>">
                <?= SecurityHelper::e($jenisLabels[$jenis] ?? $jenis) ?>
            </span>
        </td>
        <td class="max-w-xs">
            <?php if ($berkasBadge !== '' || $judulBerkas !== ''): ?>
                <div class="flex flex-wrap items-center gap-1">
                    <?php if ($berkasBadge !== ''): ?>
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <?= SecurityHelper::e($berkasBadge) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="mt-0.5 line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100">
                    <?= SecurityHelper::e($judulBerkas !== '' ? $judulBerkas : '-') ?>
                </div>
            <?php endif; ?>
            <?php if ($idDoc > 0 && ($nomorSurat !== '' || $docJudul !== '')): ?>
                <div class="<?= $berkasBadge !== '' ? 'mt-0.5 ' : '' ?>text-[11px] text-slate-500 dark:text-slate-400">
                    <?php if ($nomorSurat !== ''): ?>
                        <span class="font-mono font-semibold"><?= SecurityHelper::e($nomorSurat) ?></span>
                    <?php endif; ?>
                    <?php if ($docJudul !== ''): ?>
                        <span><?= $nomorSurat !== '' ? ' — ' : '' ?><?= SecurityHelper::e($docJudul) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($idBerkas === 0 && $idDoc === 0): ?>
                <span class="text-xs italic text-slate-400">-</span>
            <?php endif; ?>
        </td>
        <td class="max-w-[200px]">
            <div class="truncate text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($namaPeminjam) ?></div>
            <?php if ($unitPeminjam !== ''): ?>
                <div class="truncate text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($unitPeminjam) ?></div>
            <?php endif; ?>
        </td>
        <td class="max-w-[220px]">
            <div class="line-clamp-2 text-xs text-slate-700 dark:text-slate-200"><?= SecurityHelper::e($keperluan) ?></div>
            <?php if ($catatan !== ''): ?>
                <div class="mt-0.5 truncate text-[11px] italic text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($catatan) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-[11px] tabular-nums">
            <?php if ($tglJatuhTempo !== ''): ?>
                <div class="<?= $isOverdue ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-slate-600 dark:text-slate-300' ?>">
                    JT: <?= SecurityHelper::e(DateHelper::formatIndo($tglJatuhTempo)) ?>
                    <?php if ($isOverdue): ?>
                        <span class="ml-1 rounded bg-rose-100 px-1 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Terlambat</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($tglKembali !== ''): ?>
                <div class="font-medium text-emerald-700 dark:text-emerald-400">
                    Kembali: <?= SecurityHelper::e(DateHelper::formatIndo($tglKembali)) ?>
                </div>
            <?php elseif ($tglJatuhTempo === ''): ?>
                <span class="text-slate-400">-</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap">
            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $statusCls ?>">
                <?= SecurityHelper::e($statusLabels[$status] ?? $status) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <?php if ($status === 'dipinjam'): ?>
                    <button type="button"
                            data-open-kembali="<?= $idLayanan ?>"
                            data-kembali-nama="<?= SecurityHelper::e($namaPeminjam) ?>"
                            data-kembali-pinjam="<?= SecurityHelper::e($tglPinjam) ?>"
                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25">
                        Tandai Kembali
                    </button>
                <?php endif; ?>
                <form action="<?= SecurityHelper::e($deleteUrl) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Hapus catatan layanan arsip milik <?= SecurityHelper::e($namaPeminjam) ?>?"
                      data-confirm-title="Hapus Layanan Arsip"
                      data-confirm-ok="Ya, Hapus"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_layanan" value="<?= $idLayanan ?>">
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-800 dark:text-rose-400 dark:hover:bg-rose-500/15">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_arsip_layanan';
$dtSearchPlaceholder = 'Cari peminjam, unit, keperluan, berkas, atau nomor surat...';
$dtPills = [
    'key' => 'status',
    'items' => [
        ['value' => 'ALL', 'label' => 'Semua (' . count($rows) . ')'],
        ['value' => 'dipinjam', 'label' => 'Dipinjam'],
        ['value' => 'dikembalikan', 'label' => 'Dikembalikan'],
        ['value' => 'selesai', 'label' => 'Selesai'],
    ],
];
$dtFilters = [
    [
        'key' => 'jenis',
        'label' => 'Jenis Layanan',
        'options' => $jenisLabels,
    ],
];
$dtSelectable = false;
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Jenis', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Berkas / Dokumen', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Peminjam & Unit', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Keperluan', 'sortable' => false, 'type' => 'text'],
    ['label' => 'Jatuh Tempo / Kembali', 'sortable' => false, 'type' => 'text'],
    ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada catatan layanan atau peminjaman arsip.';
?>

<div class="space-y-4">
    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form action="<?= SecurityHelper::e($selfUrl) ?>" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="arsip_layanan">
            <label for="layanan-filter-tahun" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun:</label>
            <select id="layanan-filter-tahun"
                    name="tahun"
                    data-modal-picker="off"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <option value="all" <?= $selectedTahun === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                <?php foreach ($availableYears as $yr): ?>
                    <option value="<?= (int) $yr ?>" <?= $selectedTahun === (int) $yr ? 'selected' : '' ?>><?= (int) $yr ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                Terapkan
            </button>
        </form>

        <button type="button"
                data-open-layanan-create
                class="btn-role inline-flex items-center gap-2 text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Catat Layanan / Peminjaman
        </button>
    </div>

    <!-- KPI Strip -->
    <div class="kpi-strip grid-cols-2 sm:grid-cols-5">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Layanan</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= $totalCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Sedang Dipinjam</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400"><?= $dipinjamCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Dikembalikan</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400"><?= $dikembalikanCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-sky-600 dark:text-sky-400">Fotokopi / Salinan</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-sky-600 dark:text-sky-400"><?= $fotokopiCount ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400">Akses Digital</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-indigo-600 dark:text-indigo-400"><?= $digitalCount ?></div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400">
        Akses digital pengguna login dicatat otomatis (terdeduplikasi per pengguna, dokumen, dan tanggal) untuk kebutuhan metrik ASKI UP. Akses QR publik anonim dan unduhan ZIP massal tidak dicatat.
    </div>

    <!-- DataTable Pro -->
    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Create Layanan Modal -->
<dialog id="layanan-create-modal"
        data-pegawai-api="<?= SecurityHelper::e($pegawaiApiUrl) ?>"
        data-berkas-api="<?= SecurityHelper::e($berkasApiUrl) ?>"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e($storeUrl) ?>" method="POST" id="layanan-create-form" class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_berkas" id="layanan-id-berkas" value="">
        <input type="hidden" name="id_pegawai" id="layanan-id-pegawai" value="">

        <div class="mb-4 flex items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Catat Layanan / Peminjaman Arsip</h2>
            <button type="button" data-dialog-close aria-label="Tutup dialog"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="layanan-jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Layanan</label>
                    <select id="layanan-jenis" name="jenis_layanan" required data-modal-picker="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="peminjaman_fisik">Peminjaman Fisik</option>
                        <option value="fotokopi_salinan">Fotokopi / Salinan</option>
                    </select>
                </div>
                <div>
                    <label for="layanan-tgl-pinjam" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Layanan / Pinjam</label>
                    <input type="date" id="layanan-tgl-pinjam" name="tgl_pinjam" required value="<?= SecurityHelper::e($todayWita) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <!-- Berkas Picker -->
            <div>
                <div class="mb-1 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Berkas Arsip (opsional)</span>
                    <button type="button" id="layanan-clear-berkas" class="hidden text-[11px] font-semibold text-rose-600 hover:underline dark:text-rose-400">Hapus pilihan</button>
                </div>
                <button type="button" id="layanan-pick-berkas-btn"
                        class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-xs text-slate-600 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <span id="layanan-berkas-label" class="truncate">Pilih berkas arsip melalui pencarian...</span>
                    <span class="shrink-0 font-semibold text-role-primary">Cari</span>
                </button>
            </div>

            <!-- Pegawai / Peminjam Picker -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Identitas Peminjam</span>
                    <div class="flex items-center gap-2">
                        <button type="button" id="layanan-pick-pegawai-btn"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            Pilih dari Pegawai
                        </button>
                        <button type="button" id="layanan-manual-peminjam-btn"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            Input Eksternal Manual
                        </button>
                    </div>
                </div>
                <div id="layanan-pegawai-info" class="mb-2 hidden rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300"></div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="layanan-nama-peminjam" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Nama Peminjam *</label>
                        <input type="text" id="layanan-nama-peminjam" name="nama_peminjam" required maxlength="150"
                               placeholder="Nama lengkap peminjam"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="layanan-unit-peminjam" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Unit / Instansi</label>
                        <input type="text" id="layanan-unit-peminjam" name="unit_peminjam" maxlength="150"
                               placeholder="Subbag / Seksi / Instansi luar"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                </div>
            </div>

            <div>
                <label for="layanan-keperluan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keperluan *</label>
                <input type="text" id="layanan-keperluan" name="keperluan" required maxlength="255"
                       placeholder="Mis. Verifikasi pemeriksaan BPK / referensi surat dinas"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div id="layanan-jatuh-tempo-wrap">
                    <label for="layanan-tgl-jatuh-tempo" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jatuh Tempo Pengembalian</label>
                    <input type="date" id="layanan-tgl-jatuh-tempo" name="tgl_jatuh_tempo"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="layanan-catatan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan (opsional)</label>
                    <input type="text" id="layanan-catatan" name="catatan" maxlength="255"
                           placeholder="Kondisi berkas / jumlah lembar salinan"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-800">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">
                Simpan Layanan
            </button>
        </div>
    </form>
</dialog>

<!-- Mark Returned Modal -->
<dialog id="layanan-kembali-modal"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e($returnUrl) ?>" method="POST" class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_layanan" id="kembali-id-layanan" value="">

        <div class="mb-4 flex items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Tandai Arsip Dikembalikan</h2>
            <button type="button" data-dialog-close aria-label="Tutup dialog"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <p id="kembali-summary" class="mb-4 text-xs text-slate-600 dark:text-slate-300"></p>
        <div>
            <label for="kembali-tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pengembalian *</label>
            <input type="date" id="kembali-tgl" name="tgl_kembali" required value="<?= SecurityHelper::e($todayWita) ?>"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <div class="mt-6 flex items-center justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">
                Simpan Pengembalian
            </button>
        </div>
    </form>
</dialog>

<!-- Async Search Picker Modal (shared for Pegawai & Berkas) -->
<dialog id="layanan-async-picker"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex max-h-[82vh] flex-col">
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 id="layanan-picker-title" class="text-sm font-bold text-slate-900 dark:text-white">Pilih Data</h3>
            <button type="button" data-dialog-close aria-label="Tutup pencarian"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
            <input type="search" id="layanan-picker-search" placeholder="Ketik kata kunci pencarian..."
                   class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            <button type="button" id="layanan-picker-go"
                    class="btn-role px-3 py-2 text-xs">
                Cari
            </button>
        </div>
        <div id="layanan-picker-list" class="min-h-[200px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
        <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
            <span id="layanan-picker-info" class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"></span>
            <div class="flex items-center gap-1.5">
                <button type="button" id="layanan-picker-prev"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Sebelumnya
                </button>
                <span id="layanan-picker-page" class="px-1 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-300">1 / 1</span>
                <button type="button" id="layanan-picker-next"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const createModal = document.getElementById('layanan-create-modal');
    const kembaliModal = document.getElementById('layanan-kembali-modal');
    const asyncPicker = document.getElementById('layanan-async-picker');

    const pegawaiApi = createModal ? (createModal.getAttribute('data-pegawai-api') || '') : '';
    const berkasApi = createModal ? (createModal.getAttribute('data-berkas-api') || '') : '';

    const jenisSelect = document.getElementById('layanan-jenis');
    const jtWrap = document.getElementById('layanan-jatuh-tempo-wrap');
    const idBerkasInput = document.getElementById('layanan-id-berkas');
    const berkasLabel = document.getElementById('layanan-berkas-label');
    const clearBerkasBtn = document.getElementById('layanan-clear-berkas');

    const idPegawaiInput = document.getElementById('layanan-id-pegawai');
    const namaInput = document.getElementById('layanan-nama-peminjam');
    const unitInput = document.getElementById('layanan-unit-peminjam');
    const pegawaiInfo = document.getElementById('layanan-pegawai-info');

    const pickerTitle = document.getElementById('layanan-picker-title');
    const pickerSearch = document.getElementById('layanan-picker-search');
    const pickerList = document.getElementById('layanan-picker-list');
    const pickerInfo = document.getElementById('layanan-picker-info');
    const pickerPage = document.getElementById('layanan-picker-page');
    const pickerPrev = document.getElementById('layanan-picker-prev');
    const pickerNext = document.getElementById('layanan-picker-next');

    let pickerState = { mode: '', page: 1, totalPages: 1 };
    let searchTimer = null;

    function makeEl(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function syncJenisVisibility() {
        if (!jenisSelect || !jtWrap) return;
        const isPinjam = jenisSelect.value === 'peminjaman_fisik';
        jtWrap.classList.toggle('hidden', !isPinjam);
    }

    function renderPickerMessage(text) {
        if (!pickerList) return;
        pickerList.replaceChildren(
            makeEl('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', text)
        );
    }

    function buildUrl(base, params) {
        const sep = base.indexOf('?') === -1 ? '?' : '&';
        return base + sep + new URLSearchParams(params).toString();
    }

    function loadPickerPage(page) {
        if (!pickerState.mode) return;
        pickerState.page = Math.max(1, page);
        const q = pickerSearch ? (pickerSearch.value || '').trim() : '';
        const base = pickerState.mode === 'pegawai' ? pegawaiApi : berkasApi;
        renderPickerMessage('Memuat data...');

        const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
        fetcher(buildUrl(base, { q: q, page: String(pickerState.page), per_page: '10' }), { method: 'GET' })
            .then(function (resp) {
                if (!resp.ok) {
                    if (pickerState.mode === 'berkas' && resp.status === 404) {
                        throw new Error('Endpoint pencarian berkas belum tersedia.');
                    }
                    throw new Error('Gagal memuat data (HTTP ' + resp.status + ').');
                }
                return resp.json();
            })
            .then(function (data) {
                const items = Array.isArray(data && data.items) ? data.items : [];
                const total = Number((data && data.total) || items.length || 0);
                const totalPages = Math.max(1, Number((data && data.total_pages) || Math.ceil(total / 10) || 1));
                pickerState.totalPages = totalPages;
                pickerPage.textContent = pickerState.page + ' / ' + totalPages;
                pickerInfo.textContent = 'Total ' + total + ' data';
                pickerPrev.disabled = pickerState.page <= 1;
                pickerNext.disabled = pickerState.page >= totalPages;

                if (items.length === 0) {
                    renderPickerMessage('Tidak ada data yang cocok dengan pencarian.');
                    return;
                }

                const frag = document.createDocumentFragment();
                items.forEach(function (it) {
                    const btn = makeEl(
                        'button',
                        'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800'
                    );
                    btn.type = 'button';
                    const left = makeEl('div', 'min-w-0 flex-1');
                    if (pickerState.mode === 'pegawai') {
                        left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
                        const meta = [];
                        if (it.nip) meta.push('NIP ' + it.nip);
                        if (it.pangkat_golongan) meta.push(it.pangkat_golongan);
                        if (it.jabatan) meta.push(it.jabatan);
                        if (it.unit_kerja) meta.push(it.unit_kerja);
                        left.appendChild(makeEl('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', meta.join(' • ') || '-'));
                        btn.addEventListener('click', function () {
                            idPegawaiInput.value = String(it.id_pegawai || '');
                            namaInput.value = String(it.nama_lengkap || '');
                            unitInput.value = String(it.unit_kerja || it.jabatan || '');
                            pegawaiInfo.textContent = 'Pegawai terpilih: ' + (it.nama_lengkap || '-') + (it.nip ? ' (NIP ' + it.nip + ')' : '');
                            pegawaiInfo.classList.remove('hidden');
                            asyncPicker.close();
                        });
                    } else {
                        const codeLabel = ((it.grup_primer || '') + (it.no_berkas ? ' #' + it.no_berkas : '') + (it.tahun_berkas ? ' (' + it.tahun_berkas + ')' : '')).trim();
                        const titleText = (codeLabel ? codeLabel + ' — ' : '') + (it.judul_berkas || it.label || '-');
                        left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', titleText));
                        const bMeta = [];
                        if (it.kode_klasifikasi) bMeta.push(it.kode_klasifikasi);
                        if (it.skkaad) bMeta.push('SKKAAD: ' + it.skkaad);
                        if (it.status_penyusutan) bMeta.push(it.status_penyusutan);
                        left.appendChild(makeEl('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', bMeta.join(' • ') || '-'));
                        btn.addEventListener('click', function () {
                            idBerkasInput.value = String(it.id_berkas || '');
                            berkasLabel.textContent = titleText;
                            clearBerkasBtn.classList.remove('hidden');
                            asyncPicker.close();
                        });
                    }
                    btn.appendChild(left);
                    btn.appendChild(makeEl('span', 'shrink-0 text-[11px] font-semibold text-role-primary', 'Pilih'));
                    frag.appendChild(btn);
                });
                pickerList.replaceChildren(frag);
            })
            .catch(function (err) {
                pickerInfo.textContent = '';
                pickerPage.textContent = '1 / 1';
                pickerPrev.disabled = true;
                pickerNext.disabled = true;
                renderPickerMessage(err && err.message ? err.message : 'Gagal memuat data.');
            });
    }

    function openPicker(mode) {
        if (!asyncPicker) return;
        pickerState.mode = mode;
        pickerTitle.textContent = mode === 'pegawai' ? 'Pilih Pegawai Peminjam' : 'Pilih Berkas Arsip';
        pickerSearch.value = '';
        pickerSearch.placeholder = mode === 'pegawai' ? 'Cari nama, NIP, jabatan, atau unit...' : 'Cari judul berkas atau kode klasifikasi...';
        asyncPicker.showModal();
        loadPickerPage(1);
    }

    if (jenisSelect) {
        jenisSelect.addEventListener('change', syncJenisVisibility);
        syncJenisVisibility();
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-open-layanan-create]') && createModal) {
            createModal.showModal();
            return;
        }
        const kembaliBtn = e.target.closest('[data-open-kembali]');
        if (kembaliBtn && kembaliModal) {
            const id = kembaliBtn.getAttribute('data-open-kembali') || '';
            const nama = kembaliBtn.getAttribute('data-kembali-nama') || '-';
            const tglPinjam = kembaliBtn.getAttribute('data-kembali-pinjam') || '';
            document.getElementById('kembali-id-layanan').value = id;
            const summary = document.getElementById('kembali-summary');
            summary.textContent = 'Catat pengembalian arsip yang dipinjam oleh ' + nama + (tglPinjam ? ' sejak ' + tglPinjam : '') + '.';
            const kTgl = document.getElementById('kembali-tgl');
            if (tglPinjam) kTgl.setAttribute('min', tglPinjam);
            kembaliModal.showModal();
        }
    });

    const pickBerkasBtn = document.getElementById('layanan-pick-berkas-btn');
    if (pickBerkasBtn) {
        pickBerkasBtn.addEventListener('click', function () { openPicker('berkas'); });
    }
    if (clearBerkasBtn) {
        clearBerkasBtn.addEventListener('click', function () {
            idBerkasInput.value = '';
            berkasLabel.textContent = 'Pilih berkas arsip melalui pencarian...';
            clearBerkasBtn.classList.add('hidden');
        });
    }

    const pickPegawaiBtn = document.getElementById('layanan-pick-pegawai-btn');
    if (pickPegawaiBtn) {
        pickPegawaiBtn.addEventListener('click', function () { openPicker('pegawai'); });
    }
    const manualBtn = document.getElementById('layanan-manual-peminjam-btn');
    if (manualBtn) {
        manualBtn.addEventListener('click', function () {
            idPegawaiInput.value = '';
            pegawaiInfo.textContent = '';
            pegawaiInfo.classList.add('hidden');
            namaInput.focus();
        });
    }
    if (namaInput && idPegawaiInput && pegawaiInfo) {
        namaInput.addEventListener('input', function () {
            if (idPegawaiInput.value !== '') {
                idPegawaiInput.value = '';
            }
            pegawaiInfo.textContent = '';
            pegawaiInfo.classList.add('hidden');
        });
    }

    const pickerGo = document.getElementById('layanan-picker-go');
    if (pickerGo) {
        pickerGo.addEventListener('click', function () { loadPickerPage(1); });
    }
    if (pickerSearch) {
        pickerSearch.addEventListener('input', function () {
            if (searchTimer) clearTimeout(searchTimer);
            searchTimer = setTimeout(function () { loadPickerPage(1); }, 260);
        });
    }
    if (pickerPrev) {
        pickerPrev.addEventListener('click', function () {
            if (pickerState.page > 1) loadPickerPage(pickerState.page - 1);
        });
    }
    if (pickerNext) {
        pickerNext.addEventListener('click', function () {
            if (pickerState.page < pickerState.totalPages) loadPickerPage(pickerState.page + 1);
        });
    }

    [createModal, kembaliModal, asyncPicker].forEach(function (dlg) {
        if (!dlg) return;
        dlg.addEventListener('click', function (e) {
            if (e.target === dlg) dlg.close();
        });
    });
});
</script>
