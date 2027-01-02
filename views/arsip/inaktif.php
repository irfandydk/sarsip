<?php
declare(strict_types=1);

$berkasList = is_array($berkasList ?? null) ? $berkasList : [];
$legacyDocs = is_array($legacyDocs ?? null) ? $legacyDocs : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$years = is_array($years ?? null) ? $years : [];
$groupOptions = is_array($groupOptions ?? null) ? $groupOptions : ArsipBerkasModel::OFFICIAL_GROUP_ORDER;
$retentionOptions = is_array($retentionOptions ?? null) ? $retentionOptions : ['1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun', 'Permanen'];
$movedCount = (int) ($movedCount ?? 0);
$today = (string) ($today ?? RetentionService::todayWita());
$isAdministrator = !empty($isAdministrator);

$activeTab = strtolower(trim((string) ($_GET['tab'] ?? 'berkas'))) === 'lepas' ? 'lepas' : 'berkas';

$statusPenyLabels = [
    'inaktif' => 'Inaktif',
    'usul_pindah' => 'Usul Pindah',
    'dipindahkan' => 'Dipindahkan',
    'usul_musnah' => 'Usul Musnah',
    'permanen' => 'Permanen',
    'musnah' => 'Musnah',
];

$skkaadBadgeMap = [
    'Biasa' => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'Terbatas' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'Rahasia' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    'Sangat Rahasia' => 'border-red-300 bg-red-100 text-red-800 dark:border-red-500/40 dark:bg-red-500/20 dark:text-red-200',
];

// Primary table rows: arsip_berkas
ob_start();
foreach ($berkasList as $b):
    $idBerkas = (int) ($b['id_berkas'] ?? 0);
    $tahun = (int) ($b['tahun_berkas'] ?? 0);
    $grup = (string) ($b['grup_primer'] ?? 'LAIN');
    $noBerkas = (int) ($b['no_berkas'] ?? 0);
    $kodeKlas = (string) ($b['kode_klasifikasi'] ?? '-');
    $judul = (string) ($b['judul_berkas'] ?? '-');
    $skkaad = (string) ($b['skkaad'] ?? 'Biasa');
    $statusPeny = strtolower(trim((string) ($b['status_penyusutan'] ?? 'inaktif')));
    $nasib = strtolower(trim((string) ($b['nasib_akhir'] ?? 'musnah')));
    $tglAkhirAktif = trim((string) ($b['tgl_akhir_aktif'] ?? ''));
    $tglAkhirInaktif = trim((string) ($b['tgl_akhir_inaktif'] ?? ''));
    $isInaktifExpired = ($tglAkhirInaktif !== '' && $tglAkhirInaktif < $today);
    $canMusnah = ($statusPeny !== 'musnah' && $nasib === 'musnah' && $isInaktifExpired);
    $jumlahItem = (int) ($b['jumlah_item'] ?? 0);
    $hasPhysicalFiles = (int) ($b['file_count'] ?? 0) > 0;

    $tindakanLabel = match ($nasib) {
        'musnah' => $isInaktifExpired ? 'Siap Usul Musnah' : 'Tunggu Akhir Inaktif',
        'permanen' => $isInaktifExpired ? 'Siap Serah Permanen' : 'Menuju Permanen',
        'dinilai_kembali' => $isInaktifExpired ? 'Perlu Penilaian Kembali' : 'Tunggu Penilaian',
        'berkas_perseorangan' => 'Masuk Berkas Perseorangan',
        default => ucfirst(str_replace('_', ' ', $nasib)),
    };
    $tindakanCls = match (true) {
        $statusPeny === 'musnah' => 'border-slate-300 bg-slate-200 text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300',
        $isInaktifExpired && $nasib === 'musnah' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
        $nasib === 'permanen' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
        $nasib === 'dinilai_kembali' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        default => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300',
    };

    $musnahLockReason = $statusPeny === 'musnah'
        ? 'Sudah berstatus Musnah (final).'
        : ($nasib !== 'musnah'
            ? "Nasib akhir bukan 'musnah' ({$nasib})."
            : 'Masa retensi inaktif belum lewat' . ($tglAkhirInaktif !== '' ? ' (s.d. ' . DateHelper::formatIndo($tglAkhirInaktif) . ')' : '') . '.');
    $searchText = trim($grup . ' ' . $noBerkas . ' ' . $tahun . ' ' . $kodeKlas . ' ' . $judul . ' ' . $skkaad . ' ' . $statusPeny . ' ' . $tindakanLabel);
    ?>
    <tr data-row-id="<?= $idBerkas ?>"
        data-filter-tahun="<?= SecurityHelper::e((string) $tahun) ?>"
        data-filter-grup="<?= SecurityHelper::e($grup) ?>"
        data-filter-penyusutan="<?= SecurityHelper::e($statusPeny) ?>"
        data-filter-nasib="<?= SecurityHelper::e($nasib) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($grup . ' #' . $noBerkas) ?></div>
            <div class="mt-0.5 font-mono text-[10px] text-slate-400">TA <?= $tahun ?> &middot; <?= SecurityHelper::e($kodeKlas) ?></div>
        </td>
        <td class="max-w-xs">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas)) ?>"
               class="line-clamp-2 text-xs font-semibold text-slate-900 hover:text-role-primary dark:text-white">
                <?= SecurityHelper::e($judul) ?>
            </a>
            <div class="mt-0.5 flex flex-wrap items-center gap-1 text-[10px]">
                <span class="text-slate-500 dark:text-slate-400"><?= $jumlahItem ?> item</span>
                <span class="rounded-full border px-1.5 py-0.5 font-semibold <?= $skkaadBadgeMap[$skkaad] ?? $skkaadBadgeMap['Biasa'] ?>"><?= SecurityHelper::e($skkaad) ?></span>
                <?php if ((int) ($b['is_vital'] ?? 0) === 1): ?>
                    <span class="rounded bg-orange-100 px-1.5 py-0.5 font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">Vital</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-[11px] tabular-nums text-slate-600 dark:text-slate-300" data-sort-value="<?= SecurityHelper::e($tglAkhirInaktif ?: '9999-12-31') ?>">
            <div>Aktif: <?= $tglAkhirAktif !== '' ? SecurityHelper::e(DateHelper::formatIndo($tglAkhirAktif)) : '-' ?></div>
            <div class="<?= $isInaktifExpired ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400' ?>">
                Inaktif: <?= $tglAkhirInaktif !== '' ? SecurityHelper::e(DateHelper::formatIndo($tglAkhirInaktif)) : '-' ?>
            </div>
        </td>
        <td class="whitespace-nowrap">
            <div class="flex flex-col items-start gap-1">
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <?= SecurityHelper::e($statusPenyLabels[$statusPeny] ?? $statusPeny) ?>
                </span>
                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $tindakanCls ?>">
                    <?= SecurityHelper::e($tindakanLabel) ?>
                </span>
            </div>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas)) ?>"
                   class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                    Detail
                </a>
                <?php if ($statusPeny === 'musnah'): ?>
                    <?php if ($isAdministrator && $hasPhysicalFiles): ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_purge_files')) ?>"
                              method="POST"
                              class="inline"
                              data-double-confirm="1"
                              data-confirm-title="Hapus Permanen PDF Fisik (1/2)"
                              data-confirm-step1="Hapus permanen seluruh PDF fisik untuk berkas <?= SecurityHelper::e($grup . ' #' . $noBerkas) ?>?"
                              data-confirm-step2="KONFIRMASI KEDUA: Berkas PDF fisik yang dihapus tidak dapat dipulihkan. Metadata tetap disimpan sebagai jejak audit.">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                            <input type="hidden" name="return_page" value="arsip_inaktif">
                            <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                Hapus PDF Fisik
                            </button>
                        </form>
                    <?php elseif ($isAdministrator && !$hasPhysicalFiles): ?>
                        <span class="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                            PDF Terhapus
                        </span>
                    <?php else: ?>
                        <span class="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                            Musnah (Final)
                        </span>
                    <?php endif; ?>
                <?php elseif ($canMusnah): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_set_penyusutan')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Tetapkan berkas <?= SecurityHelper::e($grup . ' #' . $noBerkas) ?> sebagai Musnah? File PDF fisik tidak langsung dihapus."
                          data-confirm-title="Tetapkan Musnah"
                          data-confirm-ok="Ya, Musnah"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                        <input type="hidden" name="status_penyusutan" value="musnah">
                        <input type="hidden" name="return_page" value="arsip_inaktif">
                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">
                            Musnah
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button"
                            disabled
                            title="<?= SecurityHelper::e($musnahLockReason) ?>"
                            class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                        Musnah
                    </button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$berkasRowsHtml = (string) ob_get_clean();

// Secondary tab rows: legacy unfiled documents (id_berkas IS NULL)
ob_start();
foreach ($legacyDocs as $row):
    $id = (int) ($row['id_doc'] ?? 0);
    $nomor = (string) ($row['nomor_surat'] ?? '-');
    $judul = (string) ($row['judul'] ?? '-');
    $kat = (string) ($row['kategori'] ?? '-');
    $klas = (string) ($row['kode_klasifikasi'] ?? '');
    $tglSurat = (string) ($row['tgl_surat'] ?? '');
    $tglRet = (string) ($row['tgl_retensi'] ?? '');
    $tahun = strlen($tglSurat) >= 4 ? substr($tglSurat, 0, 4) : '';
    $fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=inline');
    $fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $id . '&variant=download');
    $searchText = trim($nomor . ' ' . $judul . ' ' . $kat . ' ' . $klas . ' ' . $tglSurat . ' ' . $tglRet);
    ?>
    <tr data-row-id="<?= $id ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-tahun="<?= SecurityHelper::e($tahun) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td data-dt-no-hl>
            <input type="checkbox"
                   class="dt-row-check h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary"
                   value="<?= $id ?>"
                   aria-label="Pilih dokumen <?= SecurityHelper::e($nomor) ?>">
        </td>
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor) ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-400"><?= $klas !== '' ? SecurityHelper::e($klas) : '-' ?></div>
        </td>
        <td class="max-w-xs">
            <div class="line-clamp-2 text-xs font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($judul) ?></div>
            <div class="mt-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400">Dokumen lepas warisan</div>
        </td>
        <td class="whitespace-nowrap">
            <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e($kat) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-xs font-semibold text-red-600 tabular-nums dark:text-red-400"
            data-sort-value="<?= SecurityHelper::e($tglRet) ?>">
            <?= SecurityHelper::e(DateHelper::formatIndo($tglRet)) ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <button type="button"
                        data-pdf-preview="<?= SecurityHelper::e($fileViewUrl) ?>"
                        data-pdf-download="<?= SecurityHelper::e($fileDownloadUrl) ?>"
                        data-pdf-title="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Lihat
                </button>
                <button type="button"
                        data-open-extend="<?= $id ?>"
                        data-extend-label="<?= SecurityHelper::e($nomor . ' — ' . $judul) ?>"
                        class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    Penilaian Kembali
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_extend_retention')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Tetapkan dokumen <?= SecurityHelper::e($nomor) ?> sebagai arsip Permanen?"
                      data-confirm-title="Tetapkan Permanen"
                      data-confirm-ok="Ya, Permanen">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_doc" value="<?= $id ?>">
                    <input type="hidden" name="opsi_retensi" value="Permanen">
                    <input type="hidden" name="return_page" value="arsip_inaktif">
                    <button type="submit"
                            class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">
                        Permanen
                    </button>
                </form>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_delete')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Musnahkan permanen arsip <?= SecurityHelper::e($nomor) ?> beserta berkas PDF fisiknya?"
                      data-confirm-title="Musnahkan Arsip Lepas"
                      data-confirm-ok="Ya, Musnahkan"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_doc" value="<?= $id ?>">
                    <input type="hidden" name="return_page" value="arsip_inaktif">
                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">
                        Musnahkan
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$legacyRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-900" role="tablist">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif&tab=berkas')) ?>"
               role="tab"
               aria-selected="<?= $activeTab === 'berkas' ? 'true' : 'false' ?>"
               class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition <?= $activeTab === 'berkas' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' ?>">
                Daftar Berkas Inaktif (<?= count($berkasList) ?>)
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif&tab=lepas')) ?>"
               role="tab"
               aria-selected="<?= $activeTab === 'lepas' ? 'true' : 'false' ?>"
               class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition <?= $activeTab === 'lepas' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' ?>">
                Dokumen Lepas Warisan (<?= count($legacyDocs) ?>)
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas')) ?>" class="btn-secondary text-xs">
                Kelola Berkas
            </a>
            <?php if ($activeTab === 'lepas'): ?>
                <button type="button"
                        popovertarget="dd_inaktif_bulk"
                        aria-expanded="false"
                        class="btn-secondary action-dd-trigger text-xs">
                    <span>Aksi Massal</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_inaktif_bulk" popover="auto" data-action-dd-panel class="action-dd-panel w-52">
                    <button type="button" data-inaktif-bulk="zip" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-docx">ZIP</span>
                        <span>Unduh ZIP Terpilih</span>
                    </button>
                    <hr class="action-dd-sep" aria-hidden="true">
                    <button type="button" data-inaktif-bulk="delete" class="action-dd-item action-dd-item-danger">
                        <span class="action-dd-badge action-dd-badge-pdf">DEL</span>
                        <span>Musnahkan Terpilih</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($movedCount > 0): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            Sinkronisasi otomatis baru memindahkan <strong><?= $movedCount ?> berkas/dokumen</strong> jatuh tempo ke daftar ini.
        </div>
    <?php endif; ?>

    <?php if ($activeTab === 'berkas'): ?>
        <?php
        $dtId = 'dt_arsip_inaktif_berkas';
        $dtSearchPlaceholder = 'Cari berkas inaktif, kode klasifikasi, atau tindakan akhir...';
        $dtFilters = [
            ['key' => 'tahun', 'label' => 'Tahun', 'options' => $years],
            ['key' => 'grup', 'label' => 'Grup Primer', 'options' => $groupOptions],
            ['key' => 'penyusutan', 'label' => 'Status', 'options' => $statusPenyLabels],
            ['key' => 'nasib', 'label' => 'Nasib Akhir', 'options' => [
                'musnah' => 'Musnah',
                'permanen' => 'Permanen',
                'dinilai_kembali' => 'Dinilai Kembali',
                'berkas_perseorangan' => 'Berkas Perseorangan',
            ]],
        ];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'No. Berkas', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Judul Berkas & SKKAAD', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Jadwal Retensi', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Status & Tindakan Akhir', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $berkasRowsHtml;
        $dtEmptyText = 'Tidak ada berkas inaktif saat ini.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php else: ?>
        <?php
        $jenisOpts = [];
        foreach ($jenisList as $jn) {
            $name = (string) ($jn['nama_jenis'] ?? '');
            if ($name !== '') {
                $jenisOpts[$name] = $name;
            }
        }
        $dtId = 'dt_arsip_inaktif';
        $dtSearchPlaceholder = 'Cari dokumen lepas warisan...';
        $dtFilters = [
            ['key' => 'kategori', 'label' => 'Jenis Naskah', 'options' => $jenisOpts],
            ['key' => 'tahun', 'label' => 'Tahun', 'options' => is_array($legacyYears ?? null) ? $legacyYears : []],
        ];
        $dtPills = [];
        $dtSelectable = true;
        $dtBulkActionsHtml = '
            <button type="button" data-inaktif-bulk="zip"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Unduh ZIP Terpilih
            </button>
            <button type="button" data-inaktif-bulk="delete"
                    class="rounded-lg border border-red-300 bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">
                Musnahkan Terpilih
            </button>';
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'Nomor Surat', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Dokumen', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Jenis Naskah', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Tgl Kedaluwarsa', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $legacyRowsHtml;
        $dtEmptyText = 'Tidak ada dokumen lepas warisan yang inaktif.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php endif; ?>
</div>

<!-- Bulk Forms (Legacy tab) -->
<form id="inaktif-bulk-zip" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_bulk_zip')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="return_page" value="arsip_inaktif">
    <div data-inaktif-ids></div>
</form>
<form id="inaktif-bulk-delete" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_bulk_delete')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="return_page" value="arsip_inaktif">
    <div data-inaktif-ids></div>
</form>

<!-- Modal Penilaian Kembali (<dialog>) -->
<dialog id="modal-extend-retention"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_extend_retention')) ?>" method="POST" class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_doc" id="extend-id-doc" value="">
        <input type="hidden" name="return_page" value="arsip_inaktif">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Penilaian Kembali Retensi</h3>
                <p id="extend-doc-label" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">-</p>
            </div>
            <button type="button" data-close-extend aria-label="Tutup" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div>
            <label for="extend-opsi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Perpanjang Masa Retensi</label>
            <select id="extend-opsi" name="opsi_retensi" required data-modal-picker="off"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php foreach ($retentionOptions as $opt): ?>
                    <option value="<?= SecurityHelper::e($opt) ?>"><?= SecurityHelper::e($opt) ?></option>
                <?php endforeach; ?>
                <option value="custom">Tanggal Kustom...</option>
            </select>
        </div>

        <div id="extend-custom-wrap" class="hidden">
            <label for="extend-custom-date" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Retensi Baru</label>
            <input type="date" id="extend-custom-date" name="tgl_retensi_custom" disabled
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-extend class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Penilaian</button>
        </div>
    </form>
</dialog>

<!-- PDF Preview Modal -->
<dialog id="inaktif-pdf-modal"
        class="h-[88vh] w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
            <h3 id="inaktif-pdf-title" class="truncate text-sm font-bold">Pratinjau Dokumen PDF</h3>
            <div class="flex items-center gap-2">
                <a id="inaktif-pdf-download" href="#" class="btn-secondary px-3 py-1.5 text-xs">Unduh</a>
                <button type="button" data-close-inaktif-pdf aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
        </div>
        <iframe id="inaktif-pdf-frame" src="" title="Pratinjau PDF" class="w-full flex-1 bg-slate-100 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const extModal = document.getElementById('modal-extend-retention');
    const extIdInput = document.getElementById('extend-id-doc');
    const extLabel = document.getElementById('extend-doc-label');
    const extOpsi = document.getElementById('extend-opsi');
    const extCustomWrap = document.getElementById('extend-custom-wrap');
    const extCustomDate = document.getElementById('extend-custom-date');

    const pdfModal = document.getElementById('inaktif-pdf-modal');
    const pdfFrame = document.getElementById('inaktif-pdf-frame');
    const pdfTitle = document.getElementById('inaktif-pdf-title');
    const pdfDownload = document.getElementById('inaktif-pdf-download');

    function syncCustom() {
        const isCustom = extOpsi.value === 'custom';
        extCustomWrap.classList.toggle('hidden', !isCustom);
        extCustomDate.disabled = !isCustom;
        extCustomDate.required = isCustom;
    }
    extOpsi.addEventListener('change', syncCustom);
    syncCustom();

    document.addEventListener('click', function (e) {
        const openExt = e.target.closest('[data-open-extend]');
        if (openExt) {
            extIdInput.value = openExt.getAttribute('data-open-extend') || '';
            extLabel.textContent = openExt.getAttribute('data-extend-label') || '-';
            extOpsi.value = '1 Tahun';
            syncCustom();
            extModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-extend]') && extModal.open) {
            extModal.close();
            return;
        }

        const previewBtn = e.target.closest('[data-pdf-preview]');
        if (previewBtn) {
            pdfFrame.src = previewBtn.getAttribute('data-pdf-preview') || '';
            pdfTitle.textContent = previewBtn.getAttribute('data-pdf-title') || 'Pratinjau PDF';
            pdfDownload.href = previewBtn.getAttribute('data-pdf-download') || '#';
            pdfModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-inaktif-pdf]') && pdfModal.open) {
            pdfFrame.src = '';
            pdfModal.close();
            return;
        }

        const bulkBtn = e.target.closest('[data-inaktif-bulk]');
        if (bulkBtn) {
            const action = bulkBtn.getAttribute('data-inaktif-bulk');
            const ids = window.DataTablePro ? window.DataTablePro.getSelectedIds('dt_arsip_inaktif') : [];
            if (ids.length === 0) {
                window.showToast('Pilih minimal satu arsip inaktif terlebih dahulu.', 'warning', 'Tidak Ada Pilihan');
                return;
            }
            const form = document.getElementById(action === 'zip' ? 'inaktif-bulk-zip' : 'inaktif-bulk-delete');
            const holder = form.querySelector('[data-inaktif-ids]');
            holder.textContent = '';
            ids.forEach(function (id) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'pilih[]';
                inp.value = String(id);
                holder.appendChild(inp);
            });
            if (action === 'zip') {
                form.submit();
            } else {
                window.confirmAction({
                    title: 'Musnahkan Arsip Terpilih?',
                    text: ids.length + ' arsip inaktif beserta berkas PDF fisiknya akan dimusnahkan secara permanen.',
                    confirmText: 'Ya, Musnahkan Permanen',
                    isDanger: true,
                }).then(function (ok) {
                    if (ok) form.submit();
                });
            }
        }
    });

    pdfModal.addEventListener('close', function () { pdfFrame.src = ''; });
    pdfModal.addEventListener('click', function (e) { if (e.target === pdfModal) { pdfFrame.src = ''; pdfModal.close(); } });
    extModal.addEventListener('click', function (e) { if (e.target === extModal) extModal.close(); });
});
</script>
