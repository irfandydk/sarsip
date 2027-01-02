<?php
declare(strict_types=1);

$pegawaiList = is_array($pegawaiList ?? null) ? $pegawaiList : [];
$isKeuangan = !empty($isKeuangan);
$canManageFull = !empty($canManageFull);

$totalPegawai = count($pegawaiList);
$withRekening = 0;
$withPangkat = 0;
$withTmtJab = 0;
foreach ($pegawaiList as $p) {
    if (trim((string) ($p['no_rekening'] ?? '')) !== '') {
        $withRekening++;
    }
    if (trim((string) ($p['pangkat_golongan'] ?? '')) !== '') {
        $withPangkat++;
    }
    $tjCheck = trim((string) ($p['tmt_jabatan'] ?? ''));
    if ($tjCheck !== '' && $tjCheck !== '0000-00-00') {
        $withTmtJab++;
    }
}

$statusBadgeClasses = [
    'pns' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
    'pppk_penuh_waktu' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'pppk_paruh_waktu' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
];

ob_start();
foreach ($pegawaiList as $idx => $p):
    $id = (int) ($p['id_pegawai'] ?? 0);
    $nama = (string) ($p['nama_lengkap'] ?? '');
    $nip = (string) ($p['nip'] ?? '');
    $statusKey = PegawaiModel::normalizeStatus($p['status_kepegawaian'] ?? null, $nip, (string) ($p['pangkat_golongan'] ?? ''));
    $statusLabel = PegawaiModel::STATUS_LABELS[$statusKey] ?? 'PNS';
    $jabatan = (string) ($p['jabatan'] ?? '');
    $unit = (string) ($p['unit_kerja'] ?? '');
    $tmt = (string) ($p['tmt_cpns'] ?? '');
    $tmtJab = (string) ($p['tmt_jabatan'] ?? '');
    $hp = (string) ($p['no_hp'] ?? '');
    $pangkat = (string) ($p['pangkat_golongan'] ?? '');
    $tingkat = (string) ($p['tingkat_biaya'] ?? 'C');
    $tglLahir = (string) ($p['tanggal_lahir'] ?? '');
    $rek = (string) ($p['no_rekening'] ?? '');
    $bank = (string) ($p['nama_bank'] ?? '');
    ?>
    <tr data-filter-tingkat="<?= SecurityHelper::e($tingkat) ?>"
        data-filter-status="<?= SecurityHelper::e($statusKey) ?>">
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
            <div class="mt-0.5 flex flex-wrap items-center gap-1">
                <span class="inline-flex rounded-full border px-1.5 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($statusBadgeClasses[$statusKey] ?? $statusBadgeClasses['pns']) ?>">
                    <?= SecurityHelper::e($statusLabel) ?>
                </span>
                <span class="inline-flex rounded-full bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    Tk. <?= SecurityHelper::e($tingkat) ?>
                </span>
            </div>
        </td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 dark:text-slate-300">
            <div>CPNS: <?= SecurityHelper::e($tmt !== '' ? DateHelper::formatIndo($tmt) : '-') ?></div>
            <div class="text-[11px] <?= ($tmtJab !== '' && $tmtJab !== '0000-00-00') ? 'text-teal-700 dark:text-teal-400' : 'text-slate-400' ?>">Jab: <?= SecurityHelper::e(($tmtJab !== '' && $tmtJab !== '0000-00-00') ? DateHelper::formatIndo($tmtJab) : '-') ?></div>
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
                        data-peg-edit="<?= $id ?>"
                        class="tbl-btn-neutral">
                    <?= $isKeuangan ? 'Edit Keuangan' : 'Edit' ?>
                </button>
                <?php if ($canManageFull): ?>
                    <button type="button"
                            data-peg-delete="<?= $id ?>"
                            class="tbl-btn-danger">
                        Hapus
                    </button>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-4">
    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <?php if ($isKeuangan): ?>
                <span class="badge-role">Akses Keuangan</span>
            <?php endif; ?>
            <span class="font-mono tabular-nums"><?= $totalPegawai ?> pegawai &middot; <?= $withPangkat ?> pangkat &middot; <?= $withTmtJab ?> TMT jab &middot; <?= $withRekening ?> rekening</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($canManageFull): ?>
                <button type="button"
                        popovertarget="dd_pegawai_tools"
                        aria-expanded="false"
                        class="btn-secondary action-dd-trigger h-9 px-3 text-xs">
                    <span>Aksi Data</span>
                    <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dd_pegawai_tools" popover="auto" data-action-dd-panel class="action-dd-panel w-56">
                    <button type="button" id="btnOpenImportPegawai" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-csv">IMP</span>
                        <span>Import CSV</span>
                    </button>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_export')) ?>" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-xlsx">EXP</span>
                        <span>Export CSV</span>
                    </a>
                    <hr class="action-dd-sep" aria-hidden="true">
                    <button type="button" id="btnOpenBulkTmt" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-print">TMT</span>
                        <span>Update TMT Jabatan</span>
                    </button>
                </div>
                <button type="button" id="btnOpenAddPegawai" class="btn-role h-9 text-xs">
                    + Tambah Pegawai
                </button>
            <?php else: ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_export')) ?>"
                   class="btn-secondary h-9">
                    Export CSV
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tablePegawai';
    $dtSearchPlaceholder = 'Cari nama, NIP, jabatan, pangkat, rekening...';
    $dtFilters = [
        [
            'key' => 'status',
            'label' => 'Status',
            'options' => PegawaiModel::STATUS_LABELS,
        ],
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

<?php
$pegStore = [];
foreach ($pegawaiList as $pItem) {
    $pid = (int) ($pItem['id_pegawai'] ?? 0);
    if ($pid <= 0) continue;
    $pegStore[$pid] = [
        'n' => (string) ($pItem['nama_lengkap'] ?? ''),
        'ip' => (string) ($pItem['nip'] ?? ''),
        'st' => PegawaiModel::normalizeStatus($pItem['status_kepegawaian'] ?? null, (string) ($pItem['nip'] ?? ''), (string) ($pItem['pangkat_golongan'] ?? '')),
        'j' => (string) ($pItem['jabatan'] ?? ''),
        'u' => (string) ($pItem['unit_kerja'] ?? ''),
        'tm' => (string) ($pItem['tmt_cpns'] ?? ''),
        'tj' => (string) ($pItem['tmt_jabatan'] ?? ''),
        'hp' => (string) ($pItem['no_hp'] ?? ''),
        'pg' => (string) ($pItem['pangkat_golongan'] ?? ''),
        'tk' => (string) ($pItem['tingkat_biaya'] ?? 'C'),
        'tl' => (string) ($pItem['tanggal_lahir'] ?? ''),
        'rk' => (string) ($pItem['no_rekening'] ?? ''),
        'bk' => (string) ($pItem['nama_bank'] ?? ''),
    ];
}
?>
<?php if ($canManageFull): ?>
<form id="formPegawaiDelete" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_delete')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="id_pegawai" id="delete_peg_id" value="">
</form>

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
                <label for="add_peg_nama" class="mb-1 block text-xs font-semibold">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" id="add_peg_nama" name="nama_lengkap" required maxlength="150"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_nip" class="mb-1 block text-xs font-semibold">NIP</label>
                <input type="text" id="add_peg_nip" name="nip" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_status" class="mb-1 block text-xs font-semibold">Status Kepegawaian</label>
                <select id="add_peg_status" name="status_kepegawaian" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PegawaiModel::STATUS_LABELS as $stKey => $stLbl): ?>
                        <option value="<?= SecurityHelper::e($stKey) ?>"><?= SecurityHelper::e($stLbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="add_peg_hp" class="mb-1 block text-xs font-semibold">No. HP</label>
                <input type="text" id="add_peg_hp" name="no_hp" maxlength="20"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_jabatan" class="mb-1 block text-xs font-semibold">Jabatan</label>
                <input type="text" id="add_peg_jabatan" name="jabatan" maxlength="100"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="sm:col-span-2">
                <label for="add_peg_unit" class="mb-1 block text-xs font-semibold">Unit Kerja</label>
                <input type="text" id="add_peg_unit" name="unit_kerja" maxlength="100"
                       value="<?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_tmt" class="mb-1 block text-xs font-semibold">TMT CPNS / Pengangkatan</label>
                <input type="date" id="add_peg_tmt" name="tmt_cpns"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_tmt_jab" class="mb-1 block text-xs font-semibold">TMT Jabatan</label>
                <input type="date" id="add_peg_tmt_jab" name="tmt_jabatan"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_tgl_lahir" class="mb-1 block text-xs font-semibold">Tanggal Lahir</label>
                <input type="date" id="add_peg_tgl_lahir" name="tanggal_lahir"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_pangkat" class="mb-1 block text-xs font-semibold">Pangkat / Golongan</label>
                <input type="text" id="add_peg_pangkat" name="pangkat_golongan" maxlength="100" placeholder="Mis. Pengatur Tk. I (II/d) atau V"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <p id="add_peg_pangkat_hint" class="mt-1 hidden text-[11px] text-slate-500 dark:text-slate-400">Untuk PPPK dapat diisi golongan PPPK (mis. V) atau dikosongkan.</p>
            </div>
            <div>
                <label for="add_peg_tingkat" class="mb-1 block text-xs font-semibold">Tingkat Biaya SPPD</label>
                <select id="add_peg_tingkat" name="tingkat_biaya"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PegawaiModel::TINGKAT_BIAYA_ALLOWED as $tb): ?>
                        <option value="<?= $tb ?>" <?= $tb === 'C' ? 'selected' : '' ?>>Tingkat <?= $tb ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="add_peg_rek" class="mb-1 block text-xs font-semibold">No. Rekening</label>
                <input type="text" id="add_peg_rek" name="no_rekening" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="add_peg_bank" class="mb-1 block text-xs font-semibold">Nama Bank</label>
                <input type="text" id="add_peg_bank" name="nama_bank" maxlength="80" placeholder="Mis. BRI, BNI, Mandiri"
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
            <p class="font-semibold">Kompatibel Format 6, 11 &amp; 13 Kolom</p>
            <p class="mt-1">Mendukung delimiter <code>;</code> atau <code>,</code> serta menerima CSV format lama maupun terbaru (termasuk <code>status_kepegawaian</code> dan <code>tmt_jabatan</code>).</p>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?action=download_template_pegawai')) ?>"
               class="mt-2 inline-flex font-bold underline">
                Unduh Template CSV 13 Kolom &rarr;
            </a>
        </div>
        <div class="mt-4">
            <label for="peg_file_csv" class="mb-1 block text-xs font-semibold">Pilih Berkas CSV (.csv, maks 5 MB) <span class="text-rose-500">*</span></label>
            <input type="file" id="peg_file_csv" name="file_csv" accept=".csv,text/csv" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <label class="mt-3 flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
            <input type="checkbox" name="update_existing" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
            <span>Perbarui data pegawai jika NIP sudah terdaftar (termasuk TMT Jabatan &amp; Status)</span>
        </label>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="btn-role">Mulai Import</button>
        </div>
    </form>
</dialog>

<!-- Bulk Update TMT Jabatan Modal (Tempel Excel) -->
<dialog id="modalBulkTmt"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pegawai_bulk_tmt')) ?>" method="POST" class="p-6">
        <?= CsrfHelper::field() ?>
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Update Massal TMT Jabatan</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
            Tempel langsung dari Excel dengan urutan kolom: <strong>NIP</strong> [TAB] <strong>TMT Jabatan</strong> [opsional: Status].<br>
            Format tanggal diterima: <code>2024-03-01</code>, <code>01/03/2024</code>, atau <code>1 Maret 2024</code>.
        </div>
        <div class="mt-3">
            <label for="bulk_tmt_data" class="mb-1 block text-xs font-semibold">Data Tempel Excel <span class="text-rose-500">*</span></label>
            <textarea id="bulk_tmt_data" name="bulk_data" rows="8" required
                      placeholder="197707142002121003&#9;2023-06-01&#10;198206152002121003&#9;01/08/2022"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            <p id="bulk_tmt_preview" class="mt-1 font-mono text-[11px] text-slate-500 dark:text-slate-400">0 baris terdeteksi.</p>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="btn-role">Simpan Update Massal</button>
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
                <label for="edit_peg_nama" class="mb-1 block text-xs font-semibold">Nama Lengkap <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_nama" name="nama_lengkap" <?= $lockAttr ?> <?= $isKeuangan ? '' : 'required' ?> maxlength="150"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label for="edit_peg_nip" class="mb-1 block text-xs font-semibold">NIP <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_nip" name="nip" <?= $lockAttr ?> maxlength="50"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label for="edit_peg_status" class="mb-1 block text-xs font-semibold">Status Kepegawaian <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <select id="edit_peg_status" name="status_kepegawaian" data-modal-picker="off" <?= $lockAttr ?>
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
                    <?php foreach (PegawaiModel::STATUS_LABELS as $stKey => $stLbl): ?>
                        <option value="<?= SecurityHelper::e($stKey) ?>"><?= SecurityHelper::e($stLbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="edit_peg_hp" class="mb-1 block text-xs font-semibold">No. HP <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_hp" name="no_hp" <?= $lockAttr ?> maxlength="20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label for="edit_peg_jabatan" class="mb-1 block text-xs font-semibold">Jabatan <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_jabatan" name="jabatan" <?= $lockAttr ?> maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div class="sm:col-span-2">
                <label for="edit_peg_unit" class="mb-1 block text-xs font-semibold">Unit Kerja <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="text" id="edit_peg_unit" name="unit_kerja" <?= $lockAttr ?> maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label for="edit_peg_tmt" class="mb-1 block text-xs font-semibold">TMT CPNS / Pengangkatan <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="date" id="edit_peg_tmt" name="tmt_cpns" <?= $lockAttr ?>
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>
            <div>
                <label for="edit_peg_tmt_jab" class="mb-1 block text-xs font-semibold">TMT Jabatan <?= $isKeuangan ? '(Terkunci)' : '' ?></label>
                <input type="date" id="edit_peg_tmt_jab" name="tmt_jabatan" <?= $lockAttr ?>
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 <?= $lockCls ?>">
            </div>

            <!-- 5 Financial Fields (Editable by both kepegawaian/admin AND keuangan) -->
            <div class="mt-2 border-t border-amber-200 pt-3 dark:border-amber-500/30 sm:col-span-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Kolom Data Keuangan &amp; SPPD</span>
            </div>
            <div>
                <label for="edit_peg_pangkat" class="mb-1 block text-xs font-semibold">Pangkat / Golongan</label>
                <input type="text" id="edit_peg_pangkat" name="pangkat_golongan" maxlength="100" placeholder="Mis. Pengatur Tk. I (II/d) atau V"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
                <p id="edit_peg_pangkat_hint" class="mt-1 hidden text-[11px] text-slate-500 dark:text-slate-400">Untuk PPPK dapat diisi golongan PPPK (mis. V) atau dikosongkan.</p>
            </div>
            <div>
                <label for="edit_peg_tingkat" class="mb-1 block text-xs font-semibold">Tingkat Biaya SPPD</label>
                <select id="edit_peg_tingkat" name="tingkat_biaya"
                        class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PegawaiModel::TINGKAT_BIAYA_ALLOWED as $tb): ?>
                        <option value="<?= $tb ?>">Tingkat <?= $tb ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="edit_peg_tgl_lahir" class="mb-1 block text-xs font-semibold">Tanggal Lahir</label>
                <input type="date" id="edit_peg_tgl_lahir" name="tanggal_lahir"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="edit_peg_bank" class="mb-1 block text-xs font-semibold">Nama Bank</label>
                <input type="text" id="edit_peg_bank" name="nama_bank" maxlength="80"
                       class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm dark:border-amber-500/50 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="sm:col-span-2">
                <label for="edit_peg_rek" class="mb-1 block text-xs font-semibold">No. Rekening</label>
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

<script type="application/json" id="pegawaiDataStore"><?= json_encode($pegStore, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addDlg = document.getElementById('modalAddPegawai');
    const impDlg = document.getElementById('modalImportPegawai');
    const editDlg = document.getElementById('modalEditPegawai');
    const delForm = document.getElementById('formPegawaiDelete');
    const delIdInput = document.getElementById('delete_peg_id');

    let pegStore = {};
    const storeEl = document.getElementById('pegawaiDataStore');
    if (storeEl) {
        try { pegStore = JSON.parse(storeEl.textContent || '{}'); } catch (e) { pegStore = {}; }
    }

    const btnAdd = document.getElementById('btnOpenAddPegawai');
    const btnImp = document.getElementById('btnOpenImportPegawai');
    const btnBulk = document.getElementById('btnOpenBulkTmt');
    const bulkDlg = document.getElementById('modalBulkTmt');
    const bulkTa = document.getElementById('bulk_tmt_data');
    const bulkPrev = document.getElementById('bulk_tmt_preview');

    function syncPangkatHint(selectId, hintId) {
        const sel = document.getElementById(selectId);
        const hint = document.getElementById(hintId);
        if (!sel || !hint) return;
        const isPppk = sel.value === 'pppk_penuh_waktu' || sel.value === 'pppk_paruh_waktu';
        hint.classList.toggle('hidden', !isPppk);
    }

    const addStatusSel = document.getElementById('add_peg_status');
    const editStatusSel = document.getElementById('edit_peg_status');
    if (addStatusSel) {
        addStatusSel.addEventListener('change', function () { syncPangkatHint('add_peg_status', 'add_peg_pangkat_hint'); });
    }
    if (editStatusSel) {
        editStatusSel.addEventListener('change', function () { syncPangkatHint('edit_peg_status', 'edit_peg_pangkat_hint'); });
    }

    if (btnAdd && addDlg) btnAdd.addEventListener('click', function () {
        syncPangkatHint('add_peg_status', 'add_peg_pangkat_hint');
        addDlg.showModal();
    });
    if (btnImp && impDlg) btnImp.addEventListener('click', function () { impDlg.showModal(); });
    if (btnBulk && bulkDlg) btnBulk.addEventListener('click', function () { bulkDlg.showModal(); });
    if (bulkTa && bulkPrev) {
        bulkTa.addEventListener('input', function () {
            const lines = bulkTa.value.split(/\r\n|\r|\n/).map(function (l) { return l.trim(); }).filter(Boolean);
            let valid = 0;
            lines.forEach(function (line, idx) {
                const parts = line.split(/[\t;|,]/);
                const first = (parts[0] || '').trim();
                if (idx === 0 && /nip/i.test(first)) return;
                if (first.replace(/\D/g, '').length >= 8) valid++;
            });
            bulkPrev.textContent = valid + ' baris NIP siap diproses.';
        });
    }

    document.addEventListener('click', function (ev) {
        const editBtn = ev.target.closest('[data-peg-edit]');
        if (editBtn && editDlg) {
            const id = editBtn.dataset.pegEdit || '';
            const row = pegStore[id];
            if (!row) return;
            document.getElementById('edit_peg_id').value = id;
            document.getElementById('edit_peg_nama').value = row.n || '';
            document.getElementById('edit_peg_nip').value = row.ip || '';
            if (editStatusSel) editStatusSel.value = row.st || 'pns';
            document.getElementById('edit_peg_jabatan').value = row.j || '';
            document.getElementById('edit_peg_unit').value = row.u || '';
            document.getElementById('edit_peg_tmt').value = row.tm || '';
            const editTj = document.getElementById('edit_peg_tmt_jab');
            if (editTj) editTj.value = row.tj || '';
            document.getElementById('edit_peg_hp').value = row.hp || '';
            document.getElementById('edit_peg_pangkat').value = row.pg || '';
            document.getElementById('edit_peg_tingkat').value = row.tk || 'C';
            document.getElementById('edit_peg_tgl_lahir').value = row.tl || '';
            document.getElementById('edit_peg_rek').value = row.rk || '';
            document.getElementById('edit_peg_bank').value = row.bk || '';
            syncPangkatHint('edit_peg_status', 'edit_peg_pangkat_hint');
            editDlg.showModal();
            return;
        }

        const delBtn = ev.target.closest('[data-peg-delete]');
        if (delBtn && delForm && delIdInput) {
            const id = delBtn.dataset.pegDelete || '';
            const row = pegStore[id] || {};
            window.confirmAction({
                title: 'Hapus Data Pegawai?',
                text: 'Hapus ' + (row.n || 'pegawai ini') + ' dari master pegawai?',
                confirmText: 'Ya, Hapus',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    delIdInput.value = id;
                    delForm.submit();
                }
            });
        }
    });
});
</script>
