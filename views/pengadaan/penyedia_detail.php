<?php
declare(strict_types=1);

$canDelete = !empty($canDelete);
$rekanan = is_array($rekanan ?? null) ? $rekanan : [];
$dokumenList = is_array($dokumenList ?? null) ? $dokumenList : [];
$jenisOptions = is_array($jenisOptions ?? null) ? $jenisOptions : PengadaanRekananModel::JENIS_DOKUMEN_OPTIONS;

$idRek = (int) ($rekanan['id_rekanan'] ?? 0);
$nama = (string) ($rekanan['nama_perusahaan'] ?? '');
$direktur = (string) ($rekanan['nama_direktur'] ?? '');
$npwp = trim((string) ($rekanan['npwp'] ?? ''));
$kualifikasi = strtolower(trim((string) ($rekanan['kualifikasi_usaha'] ?? 'kecil')));
if (!isset(PengadaanRekananModel::KUALIFIKASI_OPTIONS[$kualifikasi])) {
    $kualifikasi = 'kecil';
}
$kualifikasiLabel = PengadaanRekananModel::KUALIFIKASI_OPTIONS[$kualifikasi];
$pemilikManfaat = trim((string) ($rekanan['pemilik_manfaat'] ?? ''));
$alamat = trim((string) ($rekanan['alamat'] ?? ''));
$email = trim((string) ($rekanan['email'] ?? ''));
$noHp = trim((string) ($rekanan['no_hp'] ?? ''));
$bank = trim((string) ($rekanan['nama_bank'] ?? ''));
$noRek = trim((string) ($rekanan['no_rekening'] ?? ''));
$anRek = trim((string) ($rekanan['atas_nama_rekening'] ?? ''));
$jmlKonAktif = (int) ($rekanan['jumlah_kontrak'] ?? 0);
$jmlKonBatal = (int) ($rekanan['jumlah_kontrak_batal'] ?? 0);
$jmlKonTotal = (int) ($rekanan['jumlah_kontrak_total'] ?? 0);
$jmlDok = count($dokumenList);

ob_start();
foreach ($dokumenList as $doc):
    $idDoc = (int) ($doc['id_arsip_rek'] ?? 0);
    $jenis = (string) ($doc['jenis_dokumen'] ?? '');
    $jenisLabel = (string) ($jenisOptions[$jenis] ?? $jenis);
    $nomor = trim((string) ($doc['nomor_dokumen'] ?? ''));
    $tanggal = trim((string) ($doc['tanggal_dokumen'] ?? ''));
    $filePath = trim((string) ($doc['file_path'] ?? ''));
    $hasPdf = $filePath !== '';
    $fileFilter = $hasPdf ? 'ada' : 'kosong';
    $searchText = trim($jenis . ' ' . $jenisLabel . ' ' . $nomor . ' ' . $tanggal);
    $viewUrl = AppUrlHelper::url('?action=file_view&scope=pengadaan_rekanan&id=' . $idDoc);
    $dlUrl = AppUrlHelper::url('?action=file_view&scope=pengadaan_rekanan&id=' . $idDoc . '&variant=download');
    ?>
    <tr data-filter-file="<?= SecurityHelper::e($fileFilter) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td>
            <div class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($jenisLabel) ?></div>
            <?php if ($jenisLabel !== $jenis): ?>
                <div class="font-mono text-[10px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($jenis) ?></div>
            <?php endif; ?>
        </td>
        <td class="font-mono text-xs text-slate-700 dark:text-slate-200"><?= SecurityHelper::e($nomor !== '' ? $nomor : '-') ?></td>
        <td class="whitespace-nowrap font-mono text-xs text-slate-600 tabular-nums dark:text-slate-300"><?= SecurityHelper::e($tanggal !== '' ? $tanggal : '-') ?></td>
        <td class="whitespace-nowrap">
            <?php if ($hasPdf): ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">PDF Tersedia</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Belum Unggah</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <?php if ($hasPdf): ?>
                    <a href="<?= SecurityHelper::e($viewUrl) ?>" target="_blank" rel="noopener" class="tbl-btn-sky">Pratinjau</a>
                    <a href="<?= SecurityHelper::e($dlUrl) ?>" class="tbl-btn-neutral">Unduh</a>
                <?php endif; ?>
                <button type="button"
                        data-edit-doc
                        data-id="<?= $idDoc ?>"
                        data-jenis="<?= SecurityHelper::e($jenis) ?>"
                        data-nomor="<?= SecurityHelper::e($nomor) ?>"
                        data-tanggal="<?= SecurityHelper::e($tanggal) ?>"
                        data-has-pdf="<?= $hasPdf ? '1' : '0' ?>"
                        class="tbl-btn-neutral">
                    Edit
                </button>
                <?php if ($canDelete): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_doc_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus berkas legalitas <?= SecurityHelper::e($jenisLabel) ?>?"
                          data-confirm-title="Hapus Berkas Legalitas"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_rekanan" value="<?= $idRek ?>">
                        <input type="hidden" name="id_arsip_rek" value="<?= $idDoc ?>">
                        <button type="submit" class="tbl-btn-danger">Hapus</button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_penyedia_legalitas';
$dtSearchPlaceholder = 'Cari jenis atau nomor dokumen legalitas...';
$dtFilters = [
    ['key' => 'file', 'label' => 'Berkas PDF', 'options' => ['ada' => 'PDF Tersedia', 'kosong' => 'Belum Unggah']],
];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Jenis Dokumen', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nomor Dokumen', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Status Berkas', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Belum ada berkas legalitas yang diunggah.';
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_penyedia')) ?>" class="btn-secondary">
            &larr; Kembali ke Daftar Penyedia
        </a>
        <div class="flex items-center gap-2">
            <button type="button" id="btn-edit-profil-penyedia" class="btn-secondary">Edit Profil</button>
            <?php if ($canDelete): ?>
                <?php if ($jmlKonTotal > 0): ?>
                    <button type="button" disabled
                            title="Terhubung dengan <?= $jmlKonTotal ?> paket kontrak (termasuk batal)"
                            class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                        Hapus Penyedia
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
                        <button type="submit" class="tbl-btn-danger py-2 px-3.5">Hapus Penyedia</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <button type="button" id="btn-add-doc" class="btn-role text-xs">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Unggah Legalitas PDF
            </button>
        </div>
    </div>

    <div class="kpi-strip grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Pimpinan / Kontak</div>
            <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($direktur) ?></div>
            <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e($noHp !== '' ? $noHp : '-') ?><?= $email !== '' ? ' · ' . SecurityHelper::e($email) : '' ?>
            </div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">NPWP / Kualifikasi</div>
            <div class="mt-1 font-mono text-sm font-semibold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($npwp !== '' ? $npwp : '-') ?></div>
            <div class="mt-1">
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><?= SecurityHelper::e($kualifikasiLabel) ?></span>
            </div>
            <?php if ($pemilikManfaat !== ''): ?>
                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">BO: <?= SecurityHelper::e($pemilikManfaat) ?></div>
            <?php endif; ?>
            <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($alamat !== '' ? $alamat : '-') ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Rekening</div>
            <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($bank !== '' ? $bank : '-') ?></div>
            <div class="mt-0.5 font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                <?= SecurityHelper::e($noRek !== '' ? $noRek : '-') ?><?= $anRek !== '' ? ' · a.n. ' . SecurityHelper::e($anRek) : '' ?>
            </div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Legalitas / Kontrak</div>
            <div class="mt-1 font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white">
                <?= $jmlDok ?> Berkas &middot;
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak&q=' . rawurlencode($nama))) ?>" class="text-role-primary hover:underline"><?= $jmlKonAktif ?> Kontrak</a>
            </div>
            <?php if ($jmlKonBatal > 0): ?>
                <div class="mt-0.5 text-xs text-amber-700 dark:text-amber-300"><?= $jmlKonBatal ?> kontrak dibatalkan</div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($jmlDok === 0): ?>
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-xs dark:border-slate-700 dark:bg-slate-800/40">
            <span class="text-slate-600 dark:text-slate-300">Belum ada berkas legalitas yang diunggah.</span>
            <button type="button" class="btn-role text-xs" onclick="document.getElementById('btn-edit-profil-penyedia')?.scrollIntoView({behavior:'smooth'})">Unggah Legalitas</button>
        </div>
    <?php endif; ?>
    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>

<!-- Edit Profil Penyedia Modal -->
<dialog id="modal-profil-penyedia"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_update')) ?>" method="POST" class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_rekanan" value="<?= $idRek ?>">
        <input type="hidden" name="return_to" value="detail">

        <div class="flex items-start justify-between gap-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Profil Penyedia</h3>
            <button type="button" data-close-profil aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="ed_nama" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Perusahaan <span class="text-red-600 dark:text-red-400">*</span></label>
                <input type="text" id="ed_nama" name="nama_perusahaan" required maxlength="200" value="<?= SecurityHelper::e($nama) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="ed_direktur" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Direktur / Pimpinan <span class="text-red-600 dark:text-red-400">*</span></label>
                <input type="text" id="ed_direktur" name="nama_direktur" required maxlength="150" value="<?= SecurityHelper::e($direktur) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="ed_npwp" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">NPWP</label>
                <input type="text" id="ed_npwp" name="npwp" maxlength="50" value="<?= SecurityHelper::e($npwp) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="ed_kualifikasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kualifikasi Usaha</label>
                <select id="ed_kualifikasi" name="kualifikasi_usaha" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (PengadaanRekananModel::KUALIFIKASI_OPTIONS as $kVal => $kLabel): ?>
                        <option value="<?= SecurityHelper::e($kVal) ?>" <?= $kualifikasi === $kVal ? 'selected' : '' ?>><?= SecurityHelper::e($kLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="ed_pemilik_manfaat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pemilik Manfaat (Opsional)</label>
                <input type="text" id="ed_pemilik_manfaat" name="pemilik_manfaat" maxlength="200" value="<?= SecurityHelper::e($pemilikManfaat) ?>" placeholder="Nama pemilik manfaat / BO"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="sm:col-span-2">
                <label for="ed_alamat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat</label>
                <textarea id="ed_alamat" name="alamat" rows="2" maxlength="2000"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($alamat) ?></textarea>
            </div>
            <div>
                <label for="ed_email" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
                <input type="email" id="ed_email" name="email" maxlength="100" value="<?= SecurityHelper::e($email) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="ed_hp" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. HP / Telepon</label>
                <input type="text" id="ed_hp" name="no_hp" maxlength="30" value="<?= SecurityHelper::e($noHp) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-3 dark:border-slate-800">
            <div>
                <label for="ed_bank" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Bank</label>
                <input type="text" id="ed_bank" name="nama_bank" maxlength="80" value="<?= SecurityHelper::e($bank) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="ed_no_rek" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Rekening</label>
                <input type="text" id="ed_no_rek" name="no_rekening" maxlength="60" value="<?= SecurityHelper::e($noRek) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="ed_an_rek" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Atas Nama Rekening</label>
                <input type="text" id="ed_an_rek" name="atas_nama_rekening" maxlength="150" value="<?= SecurityHelper::e($anRek) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-profil class="btn-secondary">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<!-- Add / Edit Berkas Legalitas Modal -->
<dialog id="modal-doc"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-doc"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_doc_store')) ?>"
          method="POST"
          enctype="multipart/form-data"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_doc_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_penyedia_doc_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_rekanan" value="<?= $idRek ?>">
        <input type="hidden" name="id_arsip_rek" id="doc_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-doc-title" class="text-base font-bold text-slate-900 dark:text-white">Unggah Berkas Legalitas</h3>
            <button type="button" data-close-doc aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="space-y-3">
            <div>
                <label for="doc_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Dokumen <span class="text-red-600 dark:text-red-400">*</span></label>
                <select id="doc_jenis" name="jenis_dokumen" required data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($jenisOptions as $val => $lbl): ?>
                        <option value="<?= SecurityHelper::e((string) $val) ?>"><?= SecurityHelper::e((string) $lbl) ?></option>
                    <?php endforeach; ?>
                    <option value="__custom__">Ketik Manual...</option>
                </select>
                <input type="text" id="doc_jenis_custom" name="jenis_dokumen_custom" maxlength="100" placeholder="Nama jenis dokumen..."
                       class="mt-2 hidden w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="doc_nomor" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Dokumen</label>
                    <input type="text" id="doc_nomor" name="nomor_dokumen" maxlength="100"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="doc_tanggal" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Dokumen</label>
                    <input type="date" id="doc_tanggal" name="tanggal_dokumen"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div>
                <label for="doc_file" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Berkas PDF (maks. 10 MB)</label>
                <input type="file" id="doc_file" name="file_pdf" accept=".pdf,application/pdf"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:file:bg-slate-700 dark:file:text-slate-100">
                <p id="doc_file_note" class="mt-1 hidden text-[11px] text-slate-500 dark:text-slate-400">Biarkan kosong jika tidak mengganti berkas PDF saat ini.</p>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-doc class="btn-secondary">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Legalitas</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const profilDialog = document.getElementById('modal-profil-penyedia');
    const profilBtn = document.getElementById('btn-edit-profil-penyedia');
    if (profilDialog && profilBtn) {
        profilBtn.addEventListener('click', function () { profilDialog.showModal(); });
        profilDialog.querySelectorAll('[data-close-profil]').forEach(function (b) {
            b.addEventListener('click', function () { profilDialog.close(); });
        });
        profilDialog.addEventListener('click', function (e) { if (e.target === profilDialog) profilDialog.close(); });
    }

    const docDialog = document.getElementById('modal-doc');
    const docForm = document.getElementById('form-doc');
    const docTitle = document.getElementById('modal-doc-title');
    const docId = document.getElementById('doc_id');
    const docJenis = document.getElementById('doc_jenis');
    const docJenisCustom = document.getElementById('doc_jenis_custom');
    const docNomor = document.getElementById('doc_nomor');
    const docTanggal = document.getElementById('doc_tanggal');
    const docFile = document.getElementById('doc_file');
    const docFileNote = document.getElementById('doc_file_note');
    const addDocBtn = document.getElementById('btn-add-doc');
    if (!docDialog || !docForm) return;

    function syncCustomJenis() {
        const isCustom = docJenis.value === '__custom__';
        docJenisCustom.classList.toggle('hidden', !isCustom);
        docJenisCustom.required = isCustom;
        if (!isCustom) docJenisCustom.value = '';
    }

    function applyJenis(val) {
        const v = (val || '').trim();
        let found = false;
        for (let i = 0; i < docJenis.options.length; i++) {
            const ov = docJenis.options[i].value;
            if (ov === v && ov !== '__custom__') {
                found = true;
                break;
            }
        }
        if (found) {
            docJenis.value = v;
            syncCustomJenis();
        } else {
            docJenis.value = '__custom__';
            syncCustomJenis();
            docJenisCustom.value = v;
        }
    }

    function openAddDoc() {
        docTitle.textContent = 'Unggah Berkas Legalitas';
        docForm.setAttribute('action', docForm.getAttribute('data-store-url') || '');
        docId.value = '';
        docJenis.value = 'NIB';
        syncCustomJenis();
        docNomor.value = '';
        docTanggal.value = '';
        docFile.value = '';
        docFileNote.classList.add('hidden');
        docDialog.showModal();
    }

    function openEditDoc(btn) {
        docTitle.textContent = 'Edit Berkas Legalitas';
        docForm.setAttribute('action', docForm.getAttribute('data-update-url') || '');
        docId.value = btn.getAttribute('data-id') || '';
        applyJenis(btn.getAttribute('data-jenis') || '');
        docNomor.value = btn.getAttribute('data-nomor') || '';
        docTanggal.value = btn.getAttribute('data-tanggal') || '';
        docFile.value = '';
        docFileNote.classList.toggle('hidden', btn.getAttribute('data-has-pdf') !== '1');
        docDialog.showModal();
    }

    docJenis.addEventListener('change', syncCustomJenis);
    if (addDocBtn) addDocBtn.addEventListener('click', openAddDoc);
    document.querySelectorAll('[data-edit-doc]').forEach(function (btn) {
        btn.addEventListener('click', function () { openEditDoc(btn); });
    });
    docDialog.querySelectorAll('[data-close-doc]').forEach(function (btn) {
        btn.addEventListener('click', function () { docDialog.close(); });
    });
    docDialog.addEventListener('click', function (e) { if (e.target === docDialog) docDialog.close(); });
})();
</script>
