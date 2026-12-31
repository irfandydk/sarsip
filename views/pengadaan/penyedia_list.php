<?php
declare(strict_types=1);

$canDelete = !empty($canDelete);
$rekananList = is_array($rekananList ?? null) ? $rekananList : [];
$stats = is_array($stats ?? null) ? $stats : [
    'total_penyedia' => count($rekananList),
    'terhubung_kontrak' => 0,
    'total_legalitas' => 0,
    'rekening_lengkap' => 0,
];

ob_start();
foreach ($rekananList as $rek):
    $idRek = (int) ($rek['id_rekanan'] ?? 0);
    $nama = (string) ($rek['nama_perusahaan'] ?? '');
    $direktur = (string) ($rek['nama_direktur'] ?? '');
    $npwp = trim((string) ($rek['npwp'] ?? ''));
    $alamat = trim((string) ($rek['alamat'] ?? ''));
    $email = trim((string) ($rek['email'] ?? ''));
    $noHp = trim((string) ($rek['no_hp'] ?? ''));
    $bank = trim((string) ($rek['nama_bank'] ?? ''));
    $noRek = trim((string) ($rek['no_rekening'] ?? ''));
    $anRek = trim((string) ($rek['atas_nama_rekening'] ?? ''));
    $jmlKonAktif = (int) ($rek['jumlah_kontrak'] ?? 0);
    $jmlKonBatal = (int) ($rek['jumlah_kontrak_batal'] ?? 0);
    $jmlKonTotal = (int) ($rek['jumlah_kontrak_total'] ?? 0);
    $jmlDok = (int) ($rek['jumlah_dokumen'] ?? 0);
    $rekFilter = ($bank !== '' && $noRek !== '') ? 'lengkap' : 'belum';
    $konFilter = $jmlKonTotal > 0 ? 'ada' : 'kosong';
    $searchText = trim($nama . ' ' . $direktur . ' ' . $npwp . ' ' . $email . ' ' . $noHp . ' ' . $bank . ' ' . $noRek);
    ?>
    <tr data-filter-kontrak="<?= SecurityHelper::e($konFilter) ?>"
        data-filter-rekening="<?= SecurityHelper::e($rekFilter) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_penyedia_detail&id=' . $idRek)) ?>"
               class="font-semibold text-slate-900 hover:underline dark:text-white">
                <?= SecurityHelper::e($nama) ?>
            </a>
            <?php if ($noHp !== '' || $email !== ''): ?>
                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e(implode(' · ', array_filter([$noHp, $email], static fn (string $s): bool => $s !== ''))) ?>
                </div>
            <?php endif; ?>
        </td>
        <td class="text-xs text-slate-700 dark:text-slate-200"><?= SecurityHelper::e($direktur) ?></td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 tabular-nums dark:text-slate-300">
            <?= SecurityHelper::e($npwp !== '' ? $npwp : '-') ?>
        </td>
        <td class="text-xs text-slate-700 dark:text-slate-300">
            <?php if ($bank !== '' || $noRek !== ''): ?>
                <div class="font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($bank !== '' ? $bank : '-') ?></div>
                <div class="font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400"><?= SecurityHelper::e($noRek !== '' ? $noRek : '-') ?></div>
            <?php else: ?>
                <span class="text-slate-600 dark:text-slate-400">-</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-center" data-sort-value="<?= $jmlKonAktif ?>">
            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <?= $jmlKonAktif ?>
            </span>
            <?php if ($jmlKonBatal > 0): ?>
                <div class="mt-0.5 text-[10px] text-amber-700 dark:text-amber-300"><?= $jmlKonBatal ?> batal</div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-center">
            <span class="inline-flex items-center rounded-full border <?= $jmlDok > 0 ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' ?> px-2.5 py-0.5 font-mono text-xs font-semibold tabular-nums">
                <?= $jmlDok ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_penyedia_detail&id=' . $idRek)) ?>"
                   class="tbl-btn-sky">
                    Detail
                </a>
                <button type="button"
                        data-edit-penyedia
                        data-id="<?= $idRek ?>"
                        data-nama="<?= SecurityHelper::e($nama) ?>"
                        data-direktur="<?= SecurityHelper::e($direktur) ?>"
                        data-npwp="<?= SecurityHelper::e($npwp) ?>"
                        data-kualifikasi="<?= SecurityHelper::e((string) ($rek['kualifikasi_usaha'] ?? 'kecil')) ?>"
                        data-pemilik-manfaat="<?= SecurityHelper::e((string) ($rek['pemilik_manfaat'] ?? '')) ?>"
                        data-alamat="<?= SecurityHelper::e($alamat) ?>"
                        data-email="<?= SecurityHelper::e($email) ?>"
                        data-no-hp="<?= SecurityHelper::e($noHp) ?>"
                        data-bank="<?= SecurityHelper::e($bank) ?>"
                        data-no-rek="<?= SecurityHelper::e($noRek) ?>"
                        data-an-rek="<?= SecurityHelper::e($anRek) ?>"
                        class="tbl-btn-neutral">
                    Edit
                </button>
                <?php if ($canDelete): ?>
                    <?php if ($jmlKonTotal > 0): ?>
                        <button type="button" disabled
                                title="Terhubung dengan <?= $jmlKonTotal ?> paket kontrak (termasuk batal)"
                                class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                            Hapus
                        </button>
                    <?php else: ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_delete')) ?>"
                              method="POST"
                              class="inline"
                              data-confirm="Hapus penyedia <?= SecurityHelper::e($nama) ?> beserta seluruh berkas legalitasnya?"
                              data-confirm-title="Hapus Penyedia"
                              data-confirm-ok="Ya, Hapus"
                              data-confirm-danger="1">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_rekanan" value="<?= $idRek ?>">
                            <button type="submit" class="tbl-btn-danger">Hapus</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_pengadaan_penyedia';
$dtSearchPlaceholder = 'Cari perusahaan, direktur, NPWP, bank, atau rekening...';
$dtFilters = [
    ['key' => 'kontrak', 'label' => 'Kontrak', 'options' => ['ada' => 'Terhubung Kontrak', 'kosong' => 'Belum Ada Kontrak']],
    ['key' => 'rekening', 'label' => 'Rekening', 'options' => ['lengkap' => 'Rekening Lengkap', 'belum' => 'Belum Lengkap']],
];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nama Perusahaan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Direktur / Pimpinan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'NPWP', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Bank / Rekening', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Kontrak', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
    ['label' => 'Legalitas', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada data penyedia barang dan jasa.';
?>
<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="kpi-strip grid-cols-2 sm:grid-cols-4 flex-1 max-w-3xl">
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Penyedia</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total_penyedia'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Ber-Kontrak</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['terhubung_kontrak'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Berkas Legalitas</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total_legalitas'] ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Rekening Lengkap</div>
                <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['rekening_lengkap'] ?></div>
            </div>
        </div>

        <button type="button" id="btn-add-penyedia" class="btn-role shrink-0 text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Penyedia
        </button>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<dialog id="modal-penyedia"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-penyedia"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_rekanan" id="py_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-penyedia-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Penyedia</h3>
            <button type="button" data-close-penyedia aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="py_nama" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Perusahaan <span class="text-red-600 dark:text-red-400">*</span></label>
                <input type="text" id="py_nama" name="nama_perusahaan" required maxlength="200"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="py_direktur" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Direktur / Pimpinan <span class="text-red-600 dark:text-red-400">*</span></label>
                <input type="text" id="py_direktur" name="nama_direktur" required maxlength="150"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="py_npwp" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">NPWP</label>
                <input type="text" id="py_npwp" name="npwp" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="py_kualifikasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kualifikasi Usaha</label>
                <select id="py_kualifikasi" name="kualifikasi_usaha" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PengadaanRekananModel::KUALIFIKASI_OPTIONS as $kVal => $kLabel): ?>
                        <option value="<?= SecurityHelper::e($kVal) ?>"><?= SecurityHelper::e($kLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="py_pemilik_manfaat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pemilik Manfaat (Opsional)</label>
                <input type="text" id="py_pemilik_manfaat" name="pemilik_manfaat" maxlength="200" placeholder="Nama pemilik manfaat / BO"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="sm:col-span-2">
                <label for="py_alamat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat</label>
                <textarea id="py_alamat" name="alamat" rows="2" maxlength="2000"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>

            <div>
                <label for="py_email" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
                <input type="email" id="py_email" name="email" maxlength="100"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="py_hp" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. HP / Telepon</label>
                <input type="text" id="py_hp" name="no_hp" maxlength="30"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-3 dark:border-slate-800">
            <div>
                <label for="py_bank" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Bank</label>
                <input type="text" id="py_bank" name="nama_bank" maxlength="80"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="py_no_rek" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Rekening</label>
                <input type="text" id="py_no_rek" name="no_rekening" maxlength="60"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="py_an_rek" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Atas Nama Rekening</label>
                <input type="text" id="py_an_rek" name="atas_nama_rekening" maxlength="150"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-penyedia class="btn-secondary">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Penyedia</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const dialog = document.getElementById('modal-penyedia');
    const form = document.getElementById('form-penyedia');
    const titleEl = document.getElementById('modal-penyedia-title');
    const fields = {
        id: document.getElementById('py_id'),
        nama: document.getElementById('py_nama'),
        direktur: document.getElementById('py_direktur'),
        npwp: document.getElementById('py_npwp'),
        kualifikasi: document.getElementById('py_kualifikasi'),
        pemilikManfaat: document.getElementById('py_pemilik_manfaat'),
        alamat: document.getElementById('py_alamat'),
        email: document.getElementById('py_email'),
        hp: document.getElementById('py_hp'),
        bank: document.getElementById('py_bank'),
        noRek: document.getElementById('py_no_rek'),
        anRek: document.getElementById('py_an_rek'),
    };
    const addBtn = document.getElementById('btn-add-penyedia');
    if (!dialog || !form) return;

    function openCreate() {
        titleEl.textContent = 'Tambah Penyedia';
        form.setAttribute('action', form.getAttribute('data-store-url') || '');
        Object.values(fields).forEach(function (el) { if (el) el.value = ''; });
        if (fields.kualifikasi) fields.kualifikasi.value = 'kecil';
        dialog.showModal();
    }

    function openEdit(btn) {
        titleEl.textContent = 'Edit Penyedia';
        form.setAttribute('action', form.getAttribute('data-update-url') || '');
        fields.id.value = btn.getAttribute('data-id') || '';
        fields.nama.value = btn.getAttribute('data-nama') || '';
        fields.direktur.value = btn.getAttribute('data-direktur') || '';
        fields.npwp.value = btn.getAttribute('data-npwp') || '';
        if (fields.kualifikasi) fields.kualifikasi.value = btn.getAttribute('data-kualifikasi') || 'kecil';
        if (fields.pemilikManfaat) fields.pemilikManfaat.value = btn.getAttribute('data-pemilik-manfaat') || '';
        fields.alamat.value = btn.getAttribute('data-alamat') || '';
        fields.email.value = btn.getAttribute('data-email') || '';
        fields.hp.value = btn.getAttribute('data-no-hp') || '';
        fields.bank.value = btn.getAttribute('data-bank') || '';
        fields.noRek.value = btn.getAttribute('data-no-rek') || '';
        fields.anRek.value = btn.getAttribute('data-an-rek') || '';
        dialog.showModal();
    }

    if (addBtn) addBtn.addEventListener('click', openCreate);
    document.querySelectorAll('[data-edit-penyedia]').forEach(function (btn) {
        btn.addEventListener('click', function () { openEdit(btn); });
    });
    dialog.querySelectorAll('[data-close-penyedia]').forEach(function (btn) {
        btn.addEventListener('click', function () { dialog.close(); });
    });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) dialog.close();
    });
})();
</script>
