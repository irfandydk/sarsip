<?php
declare(strict_types=1);

$pegawaiList = is_array($pegawaiList ?? null) ? $pegawaiList : [];
$isKeuangan = !empty($isKeuangan);
$canManageFull = !empty($canManageFull);

$totalPegawai = count($pegawaiList);
$withRekening = 0;
$withPangkat = 0;
foreach ($pegawaiList as $p) {
    if (trim((string) ($p['no_rekening'] ?? '')) !== '') {
        $withRekening++;
    }
    if (trim((string) ($p['pangkat_golongan'] ?? '')) !== '') {
        $withPangkat++;
    }
}

ob_start();
foreach ($pegawaiList as $idx => $p):
    $id = (int) ($p['id_pegawai'] ?? 0);
    $nama = (string) ($p['nama_lengkap'] ?? '');
    $nip = (string) ($p['nip'] ?? '');
    $jabatan = (string) ($p['jabatan'] ?? '');
    $unit = (string) ($p['unit_kerja'] ?? '');
    $tmt = (string) ($p['tmt_cpns'] ?? '');
    $hp = (string) ($p['no_hp'] ?? '');
    $pangkat = (string) ($p['pangkat_golongan'] ?? '');
    $tingkat = (string) ($p['tingkat_biaya'] ?? 'C');
    $tglLahir = (string) ($p['tanggal_lahir'] ?? '');
    $rek = (string) ($p['no_rekening'] ?? '');
    $bank = (string) ($p['nama_bank'] ?? '');
    ?>
    <tr data-filter-tingkat="<?= SecurityHelper::e($tingkat) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td>
            <div class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($nama) ?></div>
            <div class="font-mono text-xs text-slate-500 dark:text-slate-400">NIP. <?= SecurityHelper::e($nip !== '' ? $nip : '-') ?></div>
        </td>
        <td>
            <div class="text-xs font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e($jabatan !== '' ? $jabatan : '-') ?></div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($unit !== '' ? $unit : '-') ?></div>
        </td>
        <td class="whitespace-nowrap">
            <div class="text-xs font-medium text-slate-800 dark:text-slate-200"><?= SecurityHelper::e($pangkat !== '' ? $pangkat : '-') ?></div>
            <span class="mt-0.5 inline-flex rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                Tingkat <?= SecurityHelper::e($tingkat) ?>
            </span>
        </td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 dark:text-slate-300">
            <div>TMT: <?= SecurityHelper::e($tmt !== '' ? DateHelper::formatIndo($tmt) : '-') ?></div>
            <div class="text-[11px] text-slate-400">Lahir: <?= SecurityHelper::e($tglLahir !== '' ? DateHelper::formatIndo($tglLahir) : '-') ?></div>
        </td>
        <td class="whitespace-nowrap font-mono text-xs">
            <?php if ($rek !== ''): ?>
                <div class="font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e($rek) ?></div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($bank !== '' ? $bank : '-') ?></div>
            <?php else: ?>
                <span class="text-slate-400 italic">Belum diisi</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        data-peg-edit
                        data-id="<?= $id ?>"
                        data-nama="<?= SecurityHelper::e($nama) ?>"
                        data-nip="<?= SecurityHelper::e($nip) ?>"
                        data-jabatan="<?= SecurityHelper::e($jabatan) ?>"
                        data-unit="<?= SecurityHelper::e($unit) ?>"
                        data-tmt="<?= SecurityHelper::e($tmt) ?>"
                        data-hp="<?= SecurityHelper::e($hp) ?>"
                        data-pangkat="<?= SecurityHelper::e($pangkat) ?>"
                        data-tingkat="<?= SecurityHelper::e($tingkat) ?>"
                        data-tgl-lahir="<?= SecurityHelper::e($tglLahir) ?>"
                        data-rek="<?= SecurityHelper::e($rek) ?>"
                        data-bank="<?= SecurityHelper::e($bank) ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <?= $isKeuangan ? 'Edit Keuangan' : 'Edit' ?>
                </button>
                <?php if ($canManageFull): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_delete')) ?>"
                          method="POST"
                          data-confirm-title="Hapus Data Pegawai?"
                          data-confirm-text="<?= SecurityHelper::e('Hapus ' . $nama . ' dari master pegawai?') ?>"
                          data-confirm-btn="Ya, Hapus">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_pegawai" value="<?= $id ?>">
                        <button type="submit"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-6">
    <!-- Top Bar & Stats -->
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge-role"><?= $isKeuangan ? 'Akses Keuangan (Terbatas)' : 'Master Data Pegawai' ?></span>
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    <?= $totalPegawai ?> pegawai &middot; <?= $withPangkat ?> punya pangkat &middot; <?= $withRekening ?> punya rekening
                </span>
            </div>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Daftar Pegawai</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                <?php if ($isKeuangan): ?>
                    Peran Keuangan dapat memperbarui <strong>Pangkat/Golongan, Tingkat Biaya, Tanggal Lahir, No. Rekening, dan Nama Bank</strong> saja. Kolom identitas lainnya terkunci.
                <?php else: ?>
                    Mencakup data kepegawaian sekaligus data keuangan E-SPPD (pangkat, tingkat biaya, tanggal lahir, rekening, bank).
                <?php endif; ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_export')) ?>"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                Export CSV
            </a>
            <?php if ($canManageFull): ?>
                <button type="button" id="btnOpenImportPegawai"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Import CSV
                </button>
                <button type="button" id="btnOpenAddPegawai" class="btn-role">
                    + Tambah Pegawai
                </button>
            <?php endif; ?>
        </div>
    </section>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tablePegawai';
    $dtSearchPlaceholder = 'Cari nama, NIP, jabatan, pangkat, rekening...';
    $dtFilters = [
        [
            'key' => 'tingkat',
            'label' => 'Tingkat Biaya',
            'options' => ['A' => 'Tingkat A', 'B' => 'Tingkat B', 'C' => 'Tingkat C', 'D' => 'Tingkat D'],
        ],
    ];
    $dtPills = [];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Nama / NIP', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jabatan / Unit Kerja', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Pangkat / Tingkat', 'sortable' => true, 'type' => 'text'],
        ['label' => 'TMT / Tgl Lahir', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Rekening / Bank', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-40'],
    ];
    $dtEmptyText = 'Belum ada data pegawai.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<?php if ($canManageFull): ?>
<!-- Add Modal -->
<dialog id="modalAddPegawai"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_store')) ?>" method="POST" class="p-6">
        <?= CsrfHelper::field() ?>
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Tambah Pegawai Baru</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-semibold">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_lengkap" required maxlength="150"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">NIP</label>
                <input type="text" name="nip" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">No. HP</label>
                <input type="text" name="no_hp" maxlength="20"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Jabatan</label>
                <input type="text" name="jabatan" maxlength="100"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Unit Kerja</label>
                <input type="text" name="unit_kerja" maxlength="100"
                       value="<?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">TMT CPNS</label>
                <input type="date" name="tmt_cpns"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Pangkat / Golongan</label>
                <input type="text" name="pangkat_golongan" maxlength="100" placeholder="Mis. Pengatur Tk. I (II/d)"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Tingkat Biaya SPPD</label>
                <select name="tingkat_biaya"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PegawaiModel::TINGKAT_BIAYA_ALLOWED as $tb): ?>
                        <option value="<?= $tb ?>" <?= $tb === 'C' ? 'selected' : '' ?>>Tingkat <?= $tb ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">No. Rekening</label>
                <input type="text" name="no_rekening" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Nama Bank</label>
                <input type="text" name="nama_bank" maxlength="80" placeholder="Mis. BRI, BNI, Mandiri"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="btn-role">Simpan Pegawai</button>
        </div>
    </form>
</dialog>

<!-- Import CSV Modal -->
<dialog id="modalImportPegawai"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_import')) ?>" method="POST" enctype="multipart/form-data" class="p-6">
        <?= CsrfHelper::field() ?>
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Pegawai (CSV)</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>
        <div class="rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200">
            <p class="font-semibold">Kompatibel Format Lama &amp; Baru</p>
            <p class="mt-1">Mendukung delimiter <code>;</code> atau <code>,</code> serta menerima CSV 6 kolom (format lama) maupun 11 kolom (termasuk pangkat, tingkat biaya, tgl lahir, no. rekening, bank).</p>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?action=download_template_pegawai')) ?>"
               class="mt-2 inline-flex font-bold underline">
                Unduh Template CSV 11 Kolom &rarr;
            </a>
        </div>
        <div class="mt-4">
            <label for="peg_file_csv" class="mb-1 block text-xs font-semibold">Pilih Berkas CSV (.csv, maks 5 MB) <span class="text-rose-500">*</span></label>
            <input type="file" id="peg_file_csv" name="file_csv" accept=".csv,text/csv" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="btn-role">Mulai Import</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<!-- Edit Modal (Full for admin/kepegawaian, Financial-only locked for keuangan) -->
<dialog id="modalEditPegawai"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_update')) ?>" method="POST" class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_pegawai" id="edit_peg_id">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    <?= $isKeuangan ? 'Perbarui Data Keuangan Pegawai' : 'Edit Data Pegawai' ?>
                </h3>
                <?php if ($isKeuangan): ?>
                    <p class="text-[11px] text-amber-700 dark:text-amber-300">Kolom identitas kepegawaian dikunci untuk peran Keuangan.</p>
                <?php endif; ?>
            </div>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>

        <?php $lockAttr = $isKeuangan ? 'disabled' : ''; ?>
        <?php $lockCls = $isKeuangan ? 'cursor-not-allowed bg-slate-100 text-slate-500 dark:bg-slate-800/50 dark:text-slate-400' : 'bg-white dark:bg-slate-800 dark:text-slate-100'; ?>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-semibold">Nama Lengkap <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_nama" name="nama_lengkap" <?= $lockAttr ?> <?= $isKeuangan ? '' : 'required' ?> maxlength="150"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">NIP <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_nip" name="nip" <?= $lockAttr ?> maxlength="50"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">No. HP <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_hp" name="no_hp" <?= $lockAttr ?> maxlength="20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Jabatan <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_jabatan" name="jabatan" <?= $lockAttr ?> maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Unit Kerja <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_unit" name="unit_kerja" <?= $lockAttr ?> maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-semibold">TMT CPNS <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="date" id="edit_peg_tmt" name="tmt_cpns" <?= $lockAttr ?>
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>

            <!-- 5 Financial Fields (Editable by both kepegawaian/admin AND keuangan) -->
            <div class="mt-2 border-t border-amber-200 pt-3 dark:border-amber-500/30 sm:col-span-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Kolom Data Keuangan &amp; SPPD</span>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Pangkat / Golongan</label>
                <input type="text" id="edit_peg_pangkat" name="pangkat_golongan" maxlength="100" placeholder="Mis. Pengatur Tk. I (II/d)"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Tingkat Biaya SPPD</label>
                <select id="edit_peg_tingkat" name="tingkat_biaya"
                        class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PegawaiModel::TINGKAT_BIAYA_ALLOWED as $tb): ?>
                        <option value="<?= $tb ?>">Tingkat <?= $tb ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Tanggal Lahir</label>
                <input type="date" id="edit_peg_tgl_lahir" name="tanggal_lahir"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Nama Bank</label>
                <input type="text" id="edit_peg_bank" name="nama_bank" maxlength="80"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-semibold">No. Rekening</label>
                <input type="text" id="edit_peg_rek" name="no_rekening" maxlength="50"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 font-mono text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="btn-role">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addDlg = document.getElementById('modalAddPegawai');
    const impDlg = document.getElementById('modalImportPegawai');
    const editDlg = document.getElementById('modalEditPegawai');

    const btnAdd = document.getElementById('btnOpenAddPegawai');
    const btnImp = document.getElementById('btnOpenImportPegawai');
    if (btnAdd && addDlg) btnAdd.addEventListener('click', function () { addDlg.showModal(); });
    if (btnImp && impDlg) btnImp.addEventListener('click', function () { impDlg.showModal(); });

    document.querySelectorAll('[data-peg-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editDlg) return;
            document.getElementById('edit_peg_id').value = btn.dataset.id || '';
            document.getElementById('edit_peg_nama').value = btn.dataset.nama || '';
            document.getElementById('edit_peg_nip').value = btn.dataset.nip || '';
            document.getElementById('edit_peg_jabatan').value = btn.dataset.jabatan || '';
            document.getElementById('edit_peg_unit').value = btn.dataset.unit || '';
            document.getElementById('edit_peg_tmt').value = btn.dataset.tmt || '';
            document.getElementById('edit_peg_hp').value = btn.dataset.hp || '';
            document.getElementById('edit_peg_pangkat').value = btn.dataset.pangkat || '';
            document.getElementById('edit_peg_tingkat').value = btn.dataset.tingkat || 'C';
            document.getElementById('edit_peg_tgl_lahir').value = btn.dataset.tglLahir || '';
            document.getElementById('edit_peg_rek').value = btn.dataset.rek || '';
            document.getElementById('edit_peg_bank').value = btn.dataset.bank || '';
            editDlg.showModal();
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const dlg = btn.closest('dialog');
            if (dlg) dlg.close();
        });
    });

    document.querySelectorAll('form[data-confirm-title]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            window.confirmAction({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                text: form.dataset.confirmText || 'Apakah Anda yakin?',
                confirmText: form.dataset.confirmBtn || 'Ya, Hapus',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    });
});
</script>
