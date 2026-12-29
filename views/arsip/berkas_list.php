<?php
declare(strict_types=1);

$activeTab = ($activeTab ?? 'berkas') === 'belum' ? 'belum' : 'berkas';
$berkasList = is_array($berkasList ?? null) ? $berkasList : [];
$unfiledDocs = is_array($unfiledDocs ?? null) ? $unfiledDocs : [];
$years = is_array($years ?? null) ? $years : [];
$groupOptions = is_array($groupOptions ?? null) ? $groupOptions : ArsipBerkasModel::OFFICIAL_GROUP_ORDER;
$stats = is_array($stats ?? null) ? $stats : [
    'total' => 0,
    'aktif' => 0,
    'inaktif' => 0,
    'menunggu_tutup' => 0,
    'vital' => 0,
    'belum_diberkaskan' => 0,
];
$movedCount = (int) ($movedCount ?? 0);
$today = (string) ($today ?? RetentionService::todayWita());

$klasApiUrl = AppUrlHelper::url('?api=klasifikasi_search');
$berkasApiUrl = AppUrlHelper::url('?api=berkas_search');
$jraApiUrl = AppUrlHelper::url('?api=jra_recommend');

$statusPenyusutanLabels = [
    'aktif' => 'Aktif',
    'inaktif' => 'Inaktif',
    'usul_pindah' => 'Usul Pindah',
    'dipindahkan' => 'Dipindahkan',
    'usul_musnah' => 'Usul Musnah',
    'permanen' => 'Permanen',
    'musnah' => 'Musnah',
];

$badgeToneMap = [
    'amber' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'indigo' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
    'slate' => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
];

$skkaadBadgeMap = [
    'Biasa' => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'Terbatas' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'Rahasia' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    'Sangat Rahasia' => 'border-red-300 bg-red-100 text-red-800 dark:border-red-500/40 dark:bg-red-500/20 dark:text-red-200',
];

// Build rows for Tab 1: Daftar Berkas
ob_start();
foreach ($berkasList as $b):
    $idBerkas = (int) ($b['id_berkas'] ?? 0);
    $tahun = (int) ($b['tahun_berkas'] ?? 0);
    $grup = (string) ($b['grup_primer'] ?? 'LAIN');
    $noBerkas = (int) ($b['no_berkas'] ?? 0);
    $kodeKlas = (string) ($b['kode_klasifikasi'] ?? '-');
    $namaKlas = (string) ($b['nama_klasifikasi'] ?? '');
    $judul = (string) ($b['judul_berkas'] ?? '-');
    $kAwal = (int) ($b['kurun_waktu_awal'] ?? $tahun);
    $kAkhir = (int) ($b['kurun_waktu_akhir'] ?? $kAwal);
    $kurunText = ($kAwal === $kAkhir) ? (string) $kAwal : ($kAwal . '–' . $kAkhir);
    $skkaad = (string) ($b['skkaad'] ?? 'Biasa');
    $isVital = (int) ($b['is_vital'] ?? 0) === 1;
    $isTerjaga = (int) ($b['is_terjaga'] ?? 0) === 1;
    $jumlahItem = (int) ($b['jumlah_item'] ?? 0);
    $totalLembar = (int) ($b['total_lembar'] ?? 0);
    $statusPeny = strtolower(trim((string) ($b['status_penyusutan'] ?? 'aktif')));
    $statusBerkas = strtolower(trim((string) ($b['status_berkas'] ?? 'terbuka')));
    $tglAkhirAktif = trim((string) ($b['tgl_akhir_aktif'] ?? ''));
    $meta = RetentionService::displayStatusMeta($b);
    $metaCls = $badgeToneMap[$meta['tone']] ?? $badgeToneMap['slate'];
    $skCls = $skkaadBadgeMap[$skkaad] ?? $skkaadBadgeMap['Biasa'];
    $searchText = trim($grup . ' ' . $noBerkas . ' ' . $tahun . ' ' . $kodeKlas . ' ' . $namaKlas . ' ' . $judul . ' ' . $skkaad . ' ' . ($b['lokasi_simpan'] ?? ''));
    ?>
    <tr data-row-id="<?= $idBerkas ?>"
        data-filter-tahun="<?= SecurityHelper::e((string) $tahun) ?>"
        data-filter-grup="<?= SecurityHelper::e($grup) ?>"
        data-filter-penyusutan="<?= SecurityHelper::e($statusPeny) ?>"
        data-filter-skkaad="<?= SecurityHelper::e($skkaad) ?>"
        data-filter-vital="<?= $isVital ? '1' : '0' ?>"
        data-filter-status="<?= SecurityHelper::e($meta['code']) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white">
                <?= SecurityHelper::e($grup . ' #' . $noBerkas) ?>
            </div>
            <div class="mt-0.5 font-mono text-[10px] text-slate-500 dark:text-slate-400">
                TA <?= $tahun ?> &middot; <?= $statusBerkas === 'tertutup' ? 'Tertutup' : 'Terbuka' ?>
            </div>
        </td>
        <td class="max-w-[190px]">
            <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($kodeKlas) ?></div>
            <?php if ($namaKlas !== ''): ?>
                <div class="truncate text-[11px] text-slate-500 dark:text-slate-400" title="<?= SecurityHelper::e($namaKlas) ?>"><?= SecurityHelper::e($namaKlas) ?></div>
            <?php endif; ?>
        </td>
        <td class="max-w-xs">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas)) ?>"
               class="line-clamp-2 text-xs font-semibold text-slate-900 hover:text-role-primary dark:text-white dark:hover:text-role-primary">
                <?= SecurityHelper::e($judul) ?>
            </a>
            <?php if (!empty($b['lokasi_simpan'])): ?>
                <div class="mt-0.5 truncate text-[10px] text-slate-500 dark:text-slate-400">Lokasi: <?= SecurityHelper::e((string) $b['lokasi_simpan']) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs tabular-nums text-slate-700 dark:text-slate-200">
            <?= SecurityHelper::e($kurunText) ?>
        </td>
        <td class="whitespace-nowrap text-xs tabular-nums text-slate-700 dark:text-slate-200" data-sort-value="<?= $jumlahItem ?>">
            <span class="font-semibold"><?= $jumlahItem ?></span> item
            <div class="text-[10px] text-slate-500 dark:text-slate-400"><?= $totalLembar ?> lembar</div>
        </td>
        <td class="whitespace-nowrap">
            <div class="flex flex-wrap items-center gap-1">
                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $skCls ?>">
                    <?= SecurityHelper::e($skkaad) ?>
                </span>
                <?php if ($isVital): ?>
                    <span class="inline-flex rounded-full border border-orange-200 bg-orange-50 px-1.5 py-0.5 text-[10px] font-bold text-orange-700 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300">Vital</span>
                <?php endif; ?>
                <?php if ($isTerjaga): ?>
                    <span class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-1.5 py-0.5 text-[10px] font-bold text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-300">Terjaga</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-xs">
            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $metaCls ?>">
                <?= SecurityHelper::e($meta['label']) ?>
            </span>
            <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e($statusPenyusutanLabels[$statusPeny] ?? $statusPeny) ?>
                <?php if ($tglAkhirAktif !== ''): ?>
                    &middot; s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglAkhirAktif)) ?>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas)) ?>"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                    Detail
                </a>
                <?php if ($jumlahItem === 0): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus berkas kosong <?= SecurityHelper::e($grup . ' #' . $noBerkas . ' — ' . $judul) ?>?"
                          data-confirm-title="Hapus Berkas Kosong"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                        <button type="submit"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                            Hapus
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button"
                            disabled
                            title="Pindahkan atau lepas seluruh item terlebih dahulu sebelum menghapus berkas"
                            class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                        Hapus
                    </button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$berkasRowsHtml = (string) ob_get_clean();

// Build rows for Tab 2: Belum Diberkaskan
ob_start();
foreach ($unfiledDocs as $doc):
    $idDoc = (int) ($doc['id_doc'] ?? 0);
    $nomor = (string) ($doc['nomor_surat'] ?? '-');
    $judulDoc = (string) ($doc['judul'] ?? '-');
    $kat = (string) ($doc['kategori'] ?? '-');
    $klas = (string) ($doc['kode_klasifikasi'] ?? '');
    $tglSurat = (string) ($doc['tgl_surat'] ?? '');
    $skDoc = (string) ($doc['skkaad'] ?? 'Biasa');
    $tahunDoc = strlen($tglSurat) >= 4 ? substr($tglSurat, 0, 4) : '';
    $searchDoc = trim($nomor . ' ' . $judulDoc . ' ' . $kat . ' ' . $klas . ' ' . ($doc['asal_surat'] ?? '') . ' ' . ($doc['tujuan_surat'] ?? ''));
    ?>
    <tr data-row-id="<?= $idDoc ?>" data-search="<?= SecurityHelper::e($searchDoc) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-400"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></div>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judulDoc) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($kat) ?> &middot; SKKAAD: <?= SecurityHelper::e($skDoc) ?></div>
        </td>
        <td class="whitespace-nowrap text-xs tabular-nums text-slate-600 dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglSurat) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglSurat)) ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-assign-unfiled="<?= $idDoc ?>"
                        data-unfiled-tahun="<?= SecurityHelper::e($tahunDoc) ?>"
                        data-unfiled-kode="<?= SecurityHelper::e($klas) ?>"
                        data-unfiled-label="<?= SecurityHelper::e($nomor . ' — ' . $judulDoc) ?>"
                        class="btn-role px-2.5 py-1.5 text-xs">
                    Masukkan ke Berkas
                </button>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=edit_dokumen&id=' . $idDoc . '&from=data_dokumen')) ?>"
                   class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Edit
                </a>
            </div>
        </td>
    </tr>
<?php
endforeach;
$unfiledRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-5">
    <!-- Top Tabs & Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-900" role="tablist">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas&tab=berkas')) ?>"
               role="tab"
               aria-selected="<?= $activeTab === 'berkas' ? 'true' : 'false' ?>"
               class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition <?= $activeTab === 'berkas' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' ?>">
                Daftar Berkas (<?= (int) $stats['total'] ?>)
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas&tab=belum')) ?>"
               role="tab"
               aria-selected="<?= $activeTab === 'belum' ? 'true' : 'false' ?>"
               class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition <?= $activeTab === 'belum' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' ?>">
                Belum Diberkaskan
                <?php if ((int) $stats['belum_diberkaskan'] > 0): ?>
                    <span class="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300"><?= (int) $stats['belum_diberkaskan'] ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-open-renumber class="btn-secondary text-xs">
                Rapikan Nomor Berkas
            </button>
            <button type="button" data-open-berkas-create class="btn-role text-xs">
                + Tambah Berkas
            </button>
        </div>
    </div>

    <?php if ($movedCount > 0): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            Sinkronisasi otomatis memindahkan <strong><?= $movedCount ?> berkas/dokumen</strong> melewati masa aktif ke status <strong>Inaktif</strong>.
        </div>
    <?php endif; ?>

    <!-- KPI Strip -->
    <div class="kpi-strip grid-cols-2 lg:grid-cols-5">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Berkas</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= (int) $stats['total'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Berkas Aktif</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400"><?= (int) $stats['aktif'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Menunggu Tutup</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400"><?= (int) $stats['menunggu_tutup'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-600 dark:text-slate-300">Inaktif / Penyusutan</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-700 dark:text-slate-200"><?= (int) $stats['inaktif'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-orange-600 dark:text-orange-400">Arsip Vital</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-orange-600 dark:text-orange-400"><?= (int) $stats['vital'] ?></div>
        </div>
    </div>

    <?php if ($activeTab === 'berkas'): ?>
        <?php
        $dtId = 'dt_arsip_berkas';
        $dtSearchPlaceholder = 'Cari nomor berkas, kode klasifikasi, judul berkas, atau lokasi...';
        $dtFilters = [
            ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
            ['key' => 'grup', 'label' => 'Grup Primer', 'options' => $groupOptions],
            ['key' => 'penyusutan', 'label' => 'Penyusutan', 'options' => $statusPenyusutanLabels],
            ['key' => 'skkaad', 'label' => 'SKKAAD', 'options' => [
                'Biasa' => 'Biasa',
                'Terbatas' => 'Terbatas',
                'Rahasia' => 'Rahasia',
                'Sangat Rahasia' => 'Sangat Rahasia',
            ]],
            ['key' => 'vital', 'label' => 'Vital', 'options' => ['1' => 'Arsip Vital', '0' => 'Non-Vital']],
        ];
        $dtPills = [
            'key' => 'status',
            'items' => [
                ['value' => 'ALL', 'label' => 'Semua Status'],
                ['value' => 'aktif', 'label' => 'Aktif'],
                ['value' => 'menunggu_tutup', 'label' => 'Menunggu Tutup'],
                ['value' => 'inaktif', 'label' => 'Inaktif'],
                ['value' => 'permanen', 'label' => 'Permanen'],
                ['value' => 'musnah', 'label' => 'Musnah'],
            ],
        ];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'No. Berkas', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Klasifikasi', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Uraian / Judul Berkas', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Kurun Waktu', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Isi', 'sortable' => true, 'type' => 'number'],
            ['label' => 'SKKAAD', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $berkasRowsHtml;
        $dtEmptyText = 'Belum ada berkas arsip yang terdaftar.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php else: ?>
        <?php
        $dtId = 'dt_arsip_unfiled';
        $dtSearchPlaceholder = 'Cari dokumen belum diberkaskan...';
        $dtFilters = [];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Perihal / Jenis', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Tanggal Surat', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $unfiledRowsHtml;
        $dtEmptyText = 'Seluruh dokumen arsip telah diberkaskan.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php endif; ?>
</div>

<!-- Hidden Assign Form for Tab Belum Diberkaskan -->
<form id="form-assign-unfiled" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_assign_doc')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="id_doc" id="assign-unfiled-doc-id" value="">
    <input type="hidden" name="id_berkas" id="assign-unfiled-berkas-id" value="">
    <input type="hidden" name="return_page" value="arsip_berkas_belum">
</form>

<!-- Modal Tambah Berkas Baru -->
<dialog id="modal-berkas-create"
        data-klas-api="<?= SecurityHelper::e($klasApiUrl) ?>"
        data-jra-api="<?= SecurityHelper::e($jraApiUrl) ?>"
        data-berkas-api="<?= SecurityHelper::e($berkasApiUrl) ?>"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_store')) ?>" method="POST" class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="kode_klasifikasi" id="new-berkas-kode" value="">
        <input type="hidden" name="id_jra" id="new-berkas-jra" value="">

        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Buat Berkas Arsip Baru</h2>
            <button type="button" data-dialog-close aria-label="Tutup dialog" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div>
            <label for="new-berkas-judul" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul / Uraian Berkas *</label>
            <input type="text" id="new-berkas-judul" name="judul_berkas" required maxlength="255"
                   placeholder="Contoh: Kegiatan Siaga SAR Khusus Nataru"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <span class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi Arsip *</span>
            <button type="button"
                    data-open-klas-picker
                    data-klas-api="<?= SecurityHelper::e($klasApiUrl) ?>"
                    data-target-input="new-berkas-kode"
                    data-target-label="new-berkas-kode-label"
                    class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-xs text-slate-600 hover:border-role-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <span id="new-berkas-kode-label" class="truncate">Pilih kode klasifikasi melalui pencarian...</span>
                <span class="shrink-0 font-semibold text-role-primary">Cari</span>
            </button>
        </div>

        <div id="new-berkas-jra-card" class="hidden rounded-xl border border-blue-200 bg-blue-50/60 p-3 dark:border-blue-500/30 dark:bg-blue-500/10"></div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="new-berkas-tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Mulai Berkas</label>
                <input type="date" id="new-berkas-tgl" name="tgl_mulai_berkas" value="<?= SecurityHelper::e($today) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="new-berkas-skkaad" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">SKKAAD</label>
                <select id="new-berkas-skkaad" name="skkaad" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="Biasa">Biasa</option>
                    <option value="Terbatas">Terbatas</option>
                    <option value="Rahasia">Rahasia</option>
                    <option value="Sangat Rahasia">Sangat Rahasia</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="new-berkas-lokasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Simpan (Opsional)</label>
                <input type="text" id="new-berkas-lokasi" name="lokasi_simpan" maxlength="150" placeholder="Lemari A / Rak 2 / Boks 01"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="flex flex-col justify-end gap-1.5 pb-1">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="is_vital" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                    Tandai sebagai Arsip Vital
                </label>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="is_terjaga" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                    Tandai sebagai Arsip Terjaga
                </label>
            </div>
        </div>

        <div>
            <label for="new-berkas-catatan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan (Opsional)</label>
            <textarea id="new-berkas-catatan" name="catatan" rows="2"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Berkas</button>
        </div>
    </form>
</dialog>

<!-- Modal Rapikan Nomor Berkas -->
<dialog id="modal-berkas-renumber"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_renumber')) ?>"
          method="POST"
          class="space-y-4 p-6"
          data-confirm="Rapikan ulang urutan nomor berkas menjadi 1..N untuk tahun dan grup primer terpilih?"
          data-confirm-title="Rapikan Nomor Berkas"
          data-confirm-ok="Ya, Rapikan">
        <?= CsrfHelper::field() ?>
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Rapikan Nomor Berkas</h2>
            <button type="button" data-dialog-close aria-label="Tutup dialog" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>
        <p class="text-xs text-slate-600 dark:text-slate-300">
            Menyusun ulang <code>no_berkas</code> agar rapat 1..N pada satu kombinasi Tahun &amp; Grup Primer secara atomik.
        </p>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="renumber-tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Berkas *</label>
                <select id="renumber-tahun" name="tahun_berkas" required data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($years as $yr): ?>
                        <option value="<?= SecurityHelper::e($yr) ?>"><?= SecurityHelper::e($yr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="renumber-grup" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Grup Primer *</label>
                <select id="renumber-grup" name="grup_primer" required data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($groupOptions as $gCode => $gLabel): ?>
                        <option value="<?= SecurityHelper::e($gCode) ?>"><?= SecurityHelper::e($gCode . ' — ' . $gLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Rapikan Sekarang</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const createModal = document.getElementById('modal-berkas-create');
    const renumberModal = document.getElementById('modal-berkas-renumber');
    const kodeInput = document.getElementById('new-berkas-kode');
    const jraInput = document.getElementById('new-berkas-jra');
    const jraCard = document.getElementById('new-berkas-jra-card');
    const skkaadSelect = document.getElementById('new-berkas-skkaad');
    const tglInput = document.getElementById('new-berkas-tgl');
    const berkasApi = createModal ? (createModal.getAttribute('data-berkas-api') || '?api=berkas_search') : '?api=berkas_search';
    const jraApi = createModal ? (createModal.getAttribute('data-jra-api') || '?api=jra_recommend') : '?api=jra_recommend';

    let skkaadDirty = false;
    function refreshJra(applySkkaadDefault) {
        if (!kodeInput || !jraCard || !window.SarsipModals) return;
        const shouldApplySkkaad = applySkkaadDefault === true ? true : !skkaadDirty;
        const kode = kodeInput.value.trim();
        if (!kode) {
            jraCard.classList.add('hidden');
            jraInput.value = '';
            return;
        }
        jraCard.classList.remove('hidden');
        jraCard.textContent = 'Memuat rekomendasi JRA PED-1/2020...';
        window.SarsipModals.fetchJraRecommendation(jraApi, {
            kodeKlasifikasi: kode,
            kategori: '',
            tglSurat: tglInput ? tglInput.value : '',
        }).then(function (data) {
            window.SarsipModals.renderJraCard(jraCard, data, jraInput.value, function (rule) {
                jraInput.value = rule ? String(rule.id_jra || '') : '';
                if (shouldApplySkkaad && rule && rule.skkaad_default && skkaadSelect) {
                    skkaadSelect.value = rule.skkaad_default;
                }
            });
        }).catch(function () {
            jraCard.textContent = 'Gagal memuat rekomendasi JRA.';
        });
    }

    if (skkaadSelect) {
        skkaadSelect.addEventListener('change', function () {
            skkaadDirty = true;
        });
    }
    if (kodeInput) {
        kodeInput.addEventListener('change', function () {
            jraInput.value = '';
            skkaadDirty = false;
            refreshJra(true);
        });
    }
    if (tglInput) {
        tglInput.addEventListener('change', function () { refreshJra(false); });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-open-berkas-create]') && createModal) {
            createModal.showModal();
            return;
        }
        if (e.target.closest('[data-open-renumber]') && renumberModal) {
            renumberModal.showModal();
            return;
        }
        const assignBtn = e.target.closest('[data-assign-unfiled]');
        if (assignBtn && window.SarsipModals) {
            const docId = assignBtn.getAttribute('data-assign-unfiled') || '';
            const tahun = assignBtn.getAttribute('data-unfiled-tahun') || '';
            const kode = assignBtn.getAttribute('data-unfiled-kode') || '';
            const label = assignBtn.getAttribute('data-unfiled-label') || '';
            window.SarsipModals.openBerkasPicker({
                apiUrl: berkasApi,
                title: 'Masukkan Dokumen ke Berkas: ' + label,
                tahun: tahun,
                kodeKlasifikasi: kode,
                onSelect: function (berkas) {
                    if (!berkas || !berkas.id_berkas) return;
                    document.getElementById('assign-unfiled-doc-id').value = docId;
                    document.getElementById('assign-unfiled-berkas-id').value = String(berkas.id_berkas);
                    document.getElementById('form-assign-unfiled').submit();
                },
            });
        }
    });

    [createModal, renumberModal].forEach(function (dlg) {
        if (!dlg) return;
        dlg.addEventListener('click', function (e) {
            if (e.target === dlg) dlg.close();
        });
    });
});
</script>
