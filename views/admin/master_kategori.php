<?php
declare(strict_types=1);

$unitCode = isset($unitCode) && $unitCode !== '' ? (string) $unitCode : 'SARKDI';
$activeTab = ($activeTab ?? 'jenis') === 'klasifikasi' ? 'klasifikasi' : 'jenis';
$nowTz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
$nowDt = new DateTimeImmutable('now', $nowTz);
$currentYear = (int) $nowDt->format('Y');
$currentMonth = (int) $nowDt->format('n');
$currentMonthRom = DateHelper::bulanRomawi($currentMonth);

$jenisCount = count($jenisList);
$klasCount = count($klasifikasiList);

ob_start();
foreach ($jenisList as $jns):
    $jId = (int) ($jns['id_jenis'] ?? 0);
    $jNama = (string) ($jns['nama_jenis'] ?? '');
    $jKode = (string) ($jns['kode_jenis'] ?? '');
    $jPola = (string) ($jns['pola_nomor'] ?? '');
    $jButuhSifat = (int) ($jns['butuh_sifat'] ?? 0) === 1;
    $jButuhTujuan = (int) ($jns['butuh_tujuan'] ?? 0) === 1;
    $jActive = (int) ($jns['is_active'] ?? 1) === 1;
    $isSuratMasuk = NumberingHelper::isSuratMasuk($jNama);
    $isSystem = $jenisModel->isSystemType($jNama);
    $sample = $isSuratMasuk
        ? 'Input manual (eksternal)'
        : NumberingHelper::samplePreview($jPola, $jKode, $jButuhSifat, $unitCode, $currentYear, $currentMonth);
    $searchText = trim($jKode . ' ' . $jNama . ' ' . $jPola . ' ' . $sample);
    ?>
    <tr data-filter-status="<?= $jActive ? '1' : '0' ?>"
        data-filter-tipe="<?= $isSuratMasuk ? 'eksternal' : 'internal' ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?= SecurityHelper::e($jKode) ?>
            </span>
        </td>
        <td>
            <div class="font-semibold text-slate-900 dark:text-white">
                <?= SecurityHelper::e($jNama) ?>
                <?php if ($isSystem): ?>
                    <span class="ml-1.5 inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Sistem</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="font-mono text-xs text-slate-700 dark:text-slate-300">
            <?php if ($isSuratMasuk): ?>
                <span class="italic text-slate-400 dark:text-slate-500">Tanpa auto-generate (eksternal)</span>
            <?php else: ?>
                <?= SecurityHelper::e($jPola !== '' ? $jPola : '-') ?>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs font-medium text-role-soft-text tabular-nums">
            <?= SecurityHelper::e($sample) ?>
        </td>
        <td class="whitespace-nowrap">
            <div class="flex flex-wrap gap-1">
                <?php if ($jButuhSifat): ?>
                    <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Sifat</span>
                <?php endif; ?>
                <?php if ($jButuhTujuan): ?>
                    <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Tujuan</span>
                <?php endif; ?>
                <?php if (!$jButuhSifat && !$jButuhTujuan): ?>
                    <span class="text-xs text-slate-400">-</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap">
            <?php if ($jActive): ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-edit-jenis
                        data-id="<?= $jId ?>"
                        data-nama="<?= SecurityHelper::e($jNama) ?>"
                        data-kode="<?= SecurityHelper::e($jKode) ?>"
                        data-pola="<?= SecurityHelper::e($jPola) ?>"
                        data-butuh-sifat="<?= $jButuhSifat ? '1' : '0' ?>"
                        data-butuh-tujuan="<?= $jButuhTujuan ? '1' : '0' ?>"
                        data-active="<?= $jActive ? '1' : '0' ?>"
                        data-system="<?= $isSystem ? '1' : '0' ?>"
                        data-surat-masuk="<?= $isSuratMasuk ? '1' : '0' ?>"
                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Edit
                </button>
                <?php if (!$isSystem): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus jenis naskah <?= SecurityHelper::e($jNama) ?>?"
                          data-confirm-title="Hapus Jenis Naskah"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_jenis" value="<?= $jId ?>">
                        <button type="submit"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$jenisRowsHtml = (string) ob_get_clean();

ob_start();
foreach ($klasifikasiList as $kl):
    $kId = (int) ($kl['id_klasifikasi'] ?? 0);
    $kKode = (string) ($kl['kode'] ?? '');
    $kNama = (string) ($kl['nama'] ?? '');
    $kDesk = (string) ($kl['deskripsi'] ?? '');
    $kPrefix = explode('.', $kKode)[0] ?? '';
    $searchText = trim($kKode . ' ' . $kNama . ' ' . $kDesk);
    ?>
    <tr data-filter-prefix="<?= SecurityHelper::e($kPrefix) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap font-mono text-xs font-bold text-slate-900 dark:text-white">
            <?= SecurityHelper::e($kKode) ?>
        </td>
        <td class="font-medium text-slate-800 dark:text-slate-100">
            <?= SecurityHelper::e($kNama) ?>
        </td>
        <td class="text-xs text-slate-600 dark:text-slate-400">
            <?= SecurityHelper::e($kDesk !== '' ? $kDesk : '-') ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-edit-klas
                        data-id="<?= $kId ?>"
                        data-kode="<?= SecurityHelper::e($kKode) ?>"
                        data-nama="<?= SecurityHelper::e($kNama) ?>"
                        data-deskripsi="<?= SecurityHelper::e($kDesk) ?>"
                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_delete')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Hapus kode klasifikasi <?= SecurityHelper::e($kKode) ?> — <?= SecurityHelper::e($kNama) ?>?"
                      data-confirm-title="Hapus Klasifikasi Arsip"
                      data-confirm-ok="Ya, Hapus"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_klasifikasi" value="<?= $kId ?>">
                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$klasRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Kelola pola penomoran dinamis Perka BNPP (unit pencipta aktif: <span class="font-mono font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e($unitCode) ?></span>) dan daftar kode klasifikasi arsip.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($activeTab === 'jenis'): ?>
                <button type="button" id="btn-add-jenis" class="btn-role shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Jenis Naskah
                </button>
            <?php else: ?>
                <button type="button" id="btn-add-klas" class="btn-role shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Klasifikasi
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="border-b border-slate-200 dark:border-slate-800">
        <nav class="-mb-px flex flex-wrap gap-2" aria-label="Tab Master Kategori">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_kategori&tab=jenis')) ?>"
               class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition <?= $activeTab === 'jenis' ? 'border-role-primary text-role-soft-text' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' ?>"
               <?= $activeTab === 'jenis' ? 'aria-current="page"' : '' ?>>
                Jenis Naskah &amp; Pola Perka BNPP
                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300"><?= $jenisCount ?></span>
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi')) ?>"
               class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition <?= $activeTab === 'klasifikasi' ? 'border-role-primary text-role-soft-text' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' ?>"
               <?= $activeTab === 'klasifikasi' ? 'aria-current="page"' : '' ?>>
                Klasifikasi Arsip
                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300"><?= $klasCount ?></span>
            </a>
        </nav>
    </div>

    <?php if ($activeTab === 'jenis'): ?>
        <div class="rounded-xl border border-slate-200 bg-white/80 p-4 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300">
            <div class="mb-2 font-semibold text-slate-800 dark:text-slate-100">Token Pola Penomoran yang Didukung</div>
            <div class="flex flex-wrap gap-1.5">
                <?php foreach (NumberingHelper::SUPPORTED_TOKENS as $tok): ?>
                    <code class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><?= SecurityHelper::e($tok) ?></code>
                <?php endforeach; ?>
            </div>
            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                Untuk <strong>Surat Keluar</strong> dengan opsi <em>Sifat</em> aktif (<code class="font-mono">B</code>, <code class="font-mono">R</code>, <code class="font-mono">SR</code>, <code class="font-mono">T</code>), nomor urut tahunan memakai counter gabungan lintas sifat.
            </p>
        </div>

        <?php
        $dtId = 'dt_jenis_naskah';
        $dtSearchPlaceholder = 'Cari kode, nama jenis, atau pola nomor...';
        $dtFilters = [
            ['key' => 'status', 'label' => 'Status', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
            ['key' => 'tipe', 'label' => 'Jalur', 'options' => ['internal' => 'Internal (Generate)', 'eksternal' => 'Eksternal (Manual)']],
        ];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Nama Jenis Naskah', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Pola Nomor Perka BNPP', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Contoh Hasil', 'sortable' => false, 'type' => 'text'],
            ['label' => 'Opsi Form', 'sortable' => false, 'type' => 'text'],
            ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $jenisRowsHtml;
        $dtEmptyText = 'Belum ada master jenis naskah.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php else: ?>
        <?php
        $dtId = 'dt_klasifikasi';
        $dtSearchPlaceholder = 'Cari kode, nama, atau deskripsi klasifikasi...';
        $dtFilters = [
            ['key' => 'prefix', 'label' => 'Kelompok', 'options' => $klasPrefixes],
        ];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 25;
        $dtColumns = [
            ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Nama Klasifikasi', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Deskripsi / Keterangan', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $klasRowsHtml;
        $dtEmptyText = 'Belum ada kode klasifikasi arsip.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php endif; ?>
</div>

<!-- Modal Jenis Naskah -->
<dialog id="modal-jenis"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-jenis"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_jenis" id="jn_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-jenis-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Jenis Naskah</h3>
            <button type="button" data-close-jenis aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="jn_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Jenis Naskah <span class="text-red-500">*</span></label>
                <input type="text" id="jn_nama" name="nama_jenis" required placeholder="Mis. Surat Tugas"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 read-only:bg-slate-100 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:read-only:bg-slate-800/50">
                <p id="jn_system_hint" class="mt-1 hidden text-[11px] text-slate-500 dark:text-slate-400">Nama jenis bawaan sistem dikunci untuk menjaga relasi data lama.</p>
            </div>
            <div>
                <label for="jn_kode" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Jenis <span class="text-red-500">*</span></label>
                <input type="text" id="jn_kode" name="kode_jenis" required placeholder="Mis. ST" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div id="jn_pola_wrap">
            <label for="jn_pola" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pola Nomor Perka BNPP <span class="text-red-500">*</span></label>
            <input type="text" id="jn_pola" name="pola_nomor" maxlength="150"
                   value="{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <div class="mt-2 flex flex-wrap gap-1.5">
                <?php foreach (NumberingHelper::SUPPORTED_TOKENS as $tok): ?>
                    <button type="button"
                            data-insert-token="<?= SecurityHelper::e($tok) ?>"
                            class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 transition hover:border-role-primary hover:text-role-soft-text dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        + <?= SecurityHelper::e($tok) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/70">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Preview Live Contoh Nomor</div>
            <div id="jn_preview" class="mt-1 break-all font-mono text-sm font-bold text-role-soft-text tabular-nums">
                KODE-001/OPS.02.01/<?= SecurityHelper::e($currentMonthRom) ?>/<?= SecurityHelper::e($unitCode) ?>-<?= $currentYear ?>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jn_butuh_sifat" name="butuh_sifat" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Butuh Sifat (B/R/SR/T)
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jn_butuh_tujuan" name="butuh_tujuan" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Butuh Tujuan
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jn_active" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Aktif
            </label>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-jenis
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Jenis Naskah</button>
        </div>
    </form>
</dialog>

<!-- Modal Klasifikasi Arsip -->
<dialog id="modal-klas"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-klas"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_klasifikasi" id="kl_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-klas-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Klasifikasi Arsip</h3>
            <button type="button" data-close-klas aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div>
            <label for="kl_kode" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi <span class="text-red-500">*</span></label>
            <input type="text" id="kl_kode" name="kode" required placeholder="Mis. OPS.02.01" maxlength="50"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="kl_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Klasifikasi <span class="text-red-500">*</span></label>
            <input type="text" id="kl_nama" name="nama" required maxlength="255"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="kl_deskripsi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Deskripsi / Keterangan</label>
            <textarea id="kl_deskripsi" name="deskripsi" rows="2" maxlength="255"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-klas
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Klasifikasi</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const UNIT_CODE = <?= json_encode($unitCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const BULAN_ROM = <?= json_encode($currentMonthRom, JSON_HEX_TAG) ?>;
    const TAHUN_NOW = <?= json_encode((string) $currentYear, JSON_HEX_TAG) ?>;

    const jenisDialog = document.getElementById('modal-jenis');
    const jenisForm = document.getElementById('form-jenis');
    const jenisTitle = document.getElementById('modal-jenis-title');
    const jnId = document.getElementById('jn_id');
    const jnNama = document.getElementById('jn_nama');
    const jnKode = document.getElementById('jn_kode');
    const jnPola = document.getElementById('jn_pola');
    const jnPolaWrap = document.getElementById('jn_pola_wrap');
    const jnSifat = document.getElementById('jn_butuh_sifat');
    const jnTujuan = document.getElementById('jn_butuh_tujuan');
    const jnActive = document.getElementById('jn_active');
    const jnPreview = document.getElementById('jn_preview');
    const jnSystemHint = document.getElementById('jn_system_hint');
    let isCurrentSuratMasuk = false;

    function updatePreview() {
        if (!jnPreview) return;
        if (isCurrentSuratMasuk) {
            jnPreview.textContent = 'Input manual (eksternal — tidak di-generate otomatis)';
            return;
        }
        const pattern = (jnPola.value || '').trim();
        if (pattern === '') {
            jnPreview.textContent = '-';
            return;
        }
        const kode = (jnKode.value || 'KODE').trim().toUpperCase() || 'KODE';
        const sifat = jnSifat.checked ? 'B' : kode;
        const map = {
            '{KODE}': kode,
            '{SIFAT}': sifat,
            '{URUT}': '1',
            '{URUT3}': '001',
            '{KLAS}': 'OPS.02.01',
            '{BULAN}': BULAN_ROM,
            '{UNIT}': UNIT_CODE,
            '{TAHUN}': TAHUN_NOW,
        };
        jnPreview.textContent = pattern.replace(/\{(?:KODE|SIFAT|URUT3|URUT|KLAS|BULAN|UNIT|TAHUN)\}/g, function (m) {
            return Object.prototype.hasOwnProperty.call(map, m) ? map[m] : m;
        });
    }

    function openJenisCreate() {
        isCurrentSuratMasuk = false;
        jenisTitle.textContent = 'Tambah Jenis Naskah';
        jenisForm.setAttribute('action', jenisForm.getAttribute('data-store-url') || '');
        jnId.value = '';
        jnNama.value = '';
        jnNama.readOnly = false;
        jnSystemHint.classList.add('hidden');
        jnKode.value = '';
        jnPola.value = '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';
        jnPola.required = true;
        jnPolaWrap.classList.remove('hidden');
        jnSifat.checked = false;
        jnSifat.disabled = false;
        jnTujuan.checked = false;
        jnActive.checked = true;
        updatePreview();
        jenisDialog.showModal();
    }

    function openJenisEdit(btn) {
        const isSystem = btn.getAttribute('data-system') === '1';
        isCurrentSuratMasuk = btn.getAttribute('data-surat-masuk') === '1';
        jenisTitle.textContent = 'Edit Jenis Naskah & Pola';
        jenisForm.setAttribute('action', jenisForm.getAttribute('data-update-url') || '');
        jnId.value = btn.getAttribute('data-id') || '';
        jnNama.value = btn.getAttribute('data-nama') || '';
        jnNama.readOnly = isSystem;
        jnSystemHint.classList.toggle('hidden', !isSystem);
        jnKode.value = btn.getAttribute('data-kode') || '';
        jnPola.value = btn.getAttribute('data-pola') || '';
        jnPola.required = !isCurrentSuratMasuk;
        jnPolaWrap.classList.toggle('hidden', isCurrentSuratMasuk);
        jnSifat.checked = btn.getAttribute('data-butuh-sifat') === '1';
        jnSifat.disabled = isCurrentSuratMasuk;
        jnTujuan.checked = btn.getAttribute('data-butuh-tujuan') === '1';
        jnActive.checked = btn.getAttribute('data-active') === '1';
        updatePreview();
        jenisDialog.showModal();
    }

    if (jenisDialog && jenisForm) {
        const addJenisBtn = document.getElementById('btn-add-jenis');
        if (addJenisBtn) addJenisBtn.addEventListener('click', openJenisCreate);
        document.querySelectorAll('[data-edit-jenis]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openJenisEdit(btn);
            });
        });
        jenisDialog.querySelectorAll('[data-close-jenis]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                jenisDialog.close();
            });
        });
        jenisDialog.addEventListener('click', function (e) {
            if (e.target === jenisDialog) jenisDialog.close();
        });
        jnKode.addEventListener('input', updatePreview);
        jnPola.addEventListener('input', updatePreview);
        jnSifat.addEventListener('change', function () {
            if (jnSifat.checked && jnPola.value.indexOf('{SIFAT}') === -1 && jnPola.value.indexOf('{KODE}') !== -1) {
                jnPola.value = jnPola.value.replace('{KODE}', '{SIFAT}');
            }
            updatePreview();
        });
        jenisDialog.querySelectorAll('[data-insert-token]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const tok = chip.getAttribute('data-insert-token') || '';
                const start = jnPola.selectionStart || jnPola.value.length;
                const end = jnPola.selectionEnd || jnPola.value.length;
                jnPola.value = jnPola.value.slice(0, start) + tok + jnPola.value.slice(end);
                jnPola.focus();
                jnPola.setSelectionRange(start + tok.length, start + tok.length);
                updatePreview();
            });
        });
    }

    const klasDialog = document.getElementById('modal-klas');
    const klasForm = document.getElementById('form-klas');
    const klasTitle = document.getElementById('modal-klas-title');
    const klId = document.getElementById('kl_id');
    const klKode = document.getElementById('kl_kode');
    const klNama = document.getElementById('kl_nama');
    const klDesk = document.getElementById('kl_deskripsi');

    if (klasDialog && klasForm) {
        const addKlasBtn = document.getElementById('btn-add-klas');
        if (addKlasBtn) {
            addKlasBtn.addEventListener('click', function () {
                klasTitle.textContent = 'Tambah Klasifikasi Arsip';
                klasForm.setAttribute('action', klasForm.getAttribute('data-store-url') || '');
                klId.value = '';
                klKode.value = '';
                klNama.value = '';
                klDesk.value = '';
                klasDialog.showModal();
            });
        }
        document.querySelectorAll('[data-edit-klas]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                klasTitle.textContent = 'Edit Klasifikasi Arsip';
                klasForm.setAttribute('action', klasForm.getAttribute('data-update-url') || '');
                klId.value = btn.getAttribute('data-id') || '';
                klKode.value = btn.getAttribute('data-kode') || '';
                klNama.value = btn.getAttribute('data-nama') || '';
                klDesk.value = btn.getAttribute('data-deskripsi') || '';
                klasDialog.showModal();
            });
        });
        klasDialog.querySelectorAll('[data-close-klas]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                klasDialog.close();
            });
        });
        klasDialog.addEventListener('click', function (e) {
            if (e.target === klasDialog) klasDialog.close();
        });
    }
})();
</script>
