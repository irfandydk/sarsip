<?php
declare(strict_types=1);

$mode = ($mode ?? 'create') === 'edit' ? 'edit' : 'create';
$isEdit = $mode === 'edit';
$kontrak = is_array($kontrak ?? null) ? $kontrak : [];
$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$groupedItems = is_array($groupedItems ?? null) ? $groupedItems : [];
$terminList = is_array($terminList ?? null) ? $terminList : [];
$rekananList = is_array($rekananList ?? null) ? $rekananList : [];
$ppkList = is_array($ppkList ?? null) ? $ppkList : [];
$unusedNumbers = is_array($unusedNumbers ?? null) ? $unusedNumbers : ['SPK' => [], 'PERJ' => [], 'KWT' => []];
$isLocked = !empty($isLocked);

$val = static function (string $key, mixed $default = '') use ($oldInput, $kontrak, $isEdit): string {
    if (array_key_exists($key, $oldInput) && !is_array($oldInput[$key])) {
        return (string) $oldInput[$key];
    }
    if ($isEdit && array_key_exists($key, $kontrak) && $kontrak[$key] !== null) {
        return (string) $kontrak[$key];
    }
    return (string) $default;
};

$idKontrak = $isEdit ? (int) ($kontrak['id_kontrak'] ?? 0) : 0;
$formAction = AppUrlHelper::url($isEdit ? '?action=pengadaan_kontrak_update' : '?action=pengadaan_kontrak_store');
$selectedRekanan = $val('id_rekanan');
$selectedPpk = $val('id_ppk');
$selectedKategori = $val('kategori_pengadaan', PengadaanKategoriService::DEFAULT_KATEGORI);
if (!isset(PengadaanKategoriService::KATEGORI[$selectedKategori])) {
    $selectedKategori = PengadaanKategoriService::DEFAULT_KATEGORI;
}
$selectedMetode = $val('metode_pemilihan', PengadaanKategoriService::DEFAULT_METODE);
$selectedJenis = $val('jenis_kontrak', 'Lumsum');
$selectedBentuk = strtoupper($val('bentuk_kontrak', $isEdit ? ($kontrak['kode_utama'] ?? 'SPK') : ''));
$selectedCara = $val('cara_pembayaran', 'sekaligus') === 'termin' ? 'termin' : 'sekaligus';
$selectedNonPkp = $val('non_pkp') === '1'
    || ($isEdit && (float) ($kontrak['ppn'] ?? -1) === 0.0
        && isset($kontrak['dpp'], $kontrak['nilai_kontrak'])
        && abs((float) $kontrak['dpp'] - (float) $kontrak['nilai_kontrak']) < 1.0);
$selectedJmlTermin = max(2, (int) ($val('jumlah_termin', count($terminList) ?: 3)));
$tglKontrakValue = $val('tanggal_kontrak');
if (!$isEdit && trim((string) $tglKontrakValue) === '') {
    $tglKontrakValue = date('Y-m-d');
}
$selectedExistingPen = $val('existing_penomoran_id');
$nomorModeDefault = ($selectedExistingPen !== '' || $val('_nomor_mode') === 'existing' || $val('nomor_mode') === 'existing')
    ? 'existing'
    : ($isEdit || $val('nomor_kontrak') !== '' ? 'manual' : 'auto');
if ($selectedBentuk === 'SP') {
    $nomorModeDefault = 'manual';
}

$initGroups = [];
foreach ($groupedItems as $katName => $rows) {
    $cleanRows = [];
    foreach ($rows as $r) {
        if (!is_array($r)) {
            continue;
        }
        $cleanRows[] = [
            'nama_item' => (string) ($r['nama_item'] ?? ''),
            'spesifikasi' => (string) ($r['spesifikasi'] ?? ''),
            'volume' => (string) ($r['volume'] ?? 1),
            'satuan' => (string) ($r['satuan'] ?? 'Unit'),
            'harga_satuan' => (int) round((float) PengadaanCalculationService::cleanRupiahInput($r['harga_satuan'] ?? 0)),
        ];
    }
    if ($cleanRows !== []) {
        $initGroups[] = ['kategori' => (string) $katName, 'rows' => $cleanRows];
    }
}

$initTermin = [];
foreach ($terminList as $tm) {
    if (!is_array($tm)) {
        continue;
    }
    $initTermin[] = [
        'nama_termin' => (string) ($tm['nama_termin'] ?? ''),
        'persentase' => (float) PengadaanCalculationService::cleanNumberInput($tm['persentase'] ?? 0),
        'nilai_pembayaran' => (int) round((float) PengadaanCalculationService::cleanRupiahInput($tm['nilai_pembayaran'] ?? 0)),
        'keterangan_milestone' => (string) ($tm['keterangan_milestone'] ?? ''),
    ];
}

$wizardConfig = [
    'mode' => $mode,
    'isLocked' => $isLocked,
    'makApiUrl' => (string) ($makApiUrl ?? AppUrlHelper::url('?api=pengadaan_mak_search')),
    'petaKategori' => PengadaanKategoriService::petaForm(),
    'aturanBentuk' => [
        'batasSpk' => PengadaanKategoriService::BATAS_SPK,
        'batasSpkMin' => PengadaanKategoriService::BATAS_SPK_MIN,
        'kuitansiMin' => PengadaanKategoriService::BATAS_KUITANSI_MIN,
        'kuitansiMax' => PengadaanKategoriService::BATAS_KUITANSI_MAX,
        'metodeKwt' => array_keys(PengadaanKategoriService::METODE_KUITANSI),
        'label' => PengadaanKategoriService::BENTUK,
    ],
    'unusedNumbers' => $unusedNumbers,
    'initGroups' => $initGroups,
    'initTermin' => $initTermin,
    'initNomorMode' => $nomorModeDefault,
    'initExistingPenId' => $selectedExistingPen,
    'hasOldInput' => $oldInput !== [],
];
$inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';
$labelClass = 'mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300';
$syaratBentuk = [
    'KWT' => 'Barang/JL s.d. Rp 50 jt · Pengadaan Langsung (default)',
    'SPK' => 'Barang/JL s.d. 200 jt · Konstruksi s.d. 400 jt · Konsultansi s.d. 100 jt',
    'PERJ' => 'Di atas batas nilai SPK',
    'SP' => 'Metode E-purchasing (nomor manual e-Katalog)',
];
?>
<div class="mx-auto max-w-6xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-xs text-slate-500 dark:text-slate-400">
            <?= $isEdit ? 'Perbarui data paket kontrak, rincian item, dan skema pembayaran.' : 'Lengkapi 4 langkah untuk membuat paket kontrak baru.' ?>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($isEdit): ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKontrak)) ?>" class="btn-secondary text-xs">Batal</a>
            <?php endif; ?>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak')) ?>" class="btn-secondary text-xs">Daftar Kontrak</a>
        </div>
    </div>

    <div id="pkDraftBanner" class="hidden flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
        <span>Draf belum tersimpan ditemukan <strong id="pkDraftTime"></strong>.</span>
        <div class="flex items-center gap-2">
            <button type="button" id="pkDraftRestore" class="rounded-lg bg-amber-600 px-3 py-1 text-[11px] font-semibold text-white hover:bg-amber-700">Pulihkan</button>
            <button type="button" id="pkDraftDiscard" class="rounded-lg border border-amber-300 px-3 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:text-amber-200">Buang</button>
        </div>
    </div>

    <nav aria-label="Tahapan form kontrak" class="rounded-xl border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
        <ol class="grid grid-cols-2 gap-1.5 sm:grid-cols-4" id="pkStepNav">
            <?php foreach ([1 => 'Para Pihak & Jadwal', 2 => 'Rincian Barang/Jasa', 3 => 'Legalitas & Nomor', 4 => 'Pembayaran & Simpan'] as $no => $judul): ?>
                <li>
                    <button type="button"
                            data-pk-step-btn="<?= $no ?>"
                            aria-current="<?= $no === 1 ? 'step' : 'false' ?>"
                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold transition">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full border text-[11px] font-mono"><?= $no ?></span>
                        <span class="truncate"><?= SecurityHelper::e($judul) ?></span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>

    <form id="formPengadaanKontrak" action="<?= SecurityHelper::e($formAction) ?>" method="POST" novalidate class="space-y-4">
        <?= CsrfHelper::field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
        <?php endif; ?>
        <input type="hidden" name="dpp" id="pkInputDpp" value="<?= (int) round((float) $val('dpp', 0)) ?>">
        <input type="hidden" name="ppn" id="pkInputPpn" value="<?= (int) round((float) $val('ppn', 0)) ?>">

        <!-- STEP 1: Para Pihak & Spesifikasi/Jadwal -->
        <section data-pk-step="1" class="surface-card space-y-4 p-5">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <div class="space-y-3 lg:col-span-6">
                    <h3 class="border-b border-slate-200 pb-2 text-xs font-bold uppercase tracking-wide text-slate-700 dark:border-slate-800 dark:text-slate-200">Para Pihak</h3>
                    <div>
                        <label for="pk_id_rekanan" class="<?= $labelClass ?>">Penyedia / Rekanan <span class="text-red-600 dark:text-red-400">*</span></label>
                        <select id="pk_id_rekanan" name="id_rekanan" required
                                data-picker-title="Pilih Penyedia / Rekanan"
                                data-picker-placeholder="Cari nama perusahaan atau NPWP..."
                                class="<?= $inputClass ?>">
                            <option value="">-- Pilih Penyedia --</option>
                            <?php foreach ($rekananList as $rek): ?>
                                <?php $rid = (string) ($rek['id_rekanan'] ?? ''); ?>
                                <option value="<?= SecurityHelper::e($rid) ?>" <?= $selectedRekanan === $rid ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e((string) ($rek['nama_perusahaan'] ?? '') . (!empty($rek['npwp']) ? ' — ' . $rek['npwp'] : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" id="pkBtnQuickVendor" class="mt-1 text-[11px] font-semibold text-role-primary hover:underline">+ Tambah Penyedia Cepat</button>
                    </div>
                    <div>
                        <label for="pk_id_ppk" class="<?= $labelClass ?>">Pejabat Pembuat Komitmen (PPK) <span class="text-red-600 dark:text-red-400">*</span></label>
                        <select id="pk_id_ppk" name="id_ppk" required class="<?= $inputClass ?>">
                            <option value="">-- Pilih PPK --</option>
                            <?php foreach ($ppkList as $ppk): ?>
                                <?php $pid = (string) ($ppk['id_pejabat'] ?? ''); ?>
                                <option value="<?= SecurityHelper::e($pid) ?>" <?= $selectedPpk === $pid ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e(PengadaanKategoriService::labelPpk($ppk)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="space-y-3 lg:col-span-6">
                    <h3 class="border-b border-slate-200 pb-2 text-xs font-bold uppercase tracking-wide text-slate-700 dark:border-slate-800 dark:text-slate-200">Paket Pekerjaan & Jadwal</h3>
                    <div>
                        <label for="pk_nama_pekerjaan" class="<?= $labelClass ?>">Nama Paket Pekerjaan <span class="text-red-600 dark:text-red-400">*</span></label>
                        <textarea id="pk_nama_pekerjaan" name="nama_pekerjaan" rows="2" required class="<?= $inputClass ?>"
                                  placeholder="Uraian lengkap paket pengadaan barang atau jasa..."><?= SecurityHelper::e($val('nama_pekerjaan')) ?></textarea>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="pk_tgl_mulai" class="<?= $labelClass ?>">Tanggal Mulai <span class="text-red-600 dark:text-red-400">*</span></label>
                            <input type="date" id="pk_tgl_mulai" name="tgl_mulai" required value="<?= SecurityHelper::e($val('tgl_mulai')) ?>" class="<?= $inputClass ?>">
                        </div>
                        <div>
                            <label for="pk_tgl_selesai" class="<?= $labelClass ?>">Tanggal Selesai <span class="text-red-600 dark:text-red-400">*</span></label>
                            <input type="date" id="pk_tgl_selesai" name="tgl_selesai" required value="<?= SecurityHelper::e($val('tgl_selesai')) ?>" class="<?= $inputClass ?>">
                            <div class="mt-1 flex flex-wrap items-center gap-1" id="pkDurasiChips">
                                <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Durasi cepat:</span>
                                <?php foreach ([7, 14, 30, 60, 90] as $durasiHari): ?>
                                    <button type="button" data-pk-durasi="<?= $durasiHari ?>" class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"><?= $durasiHari ?> hr</button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div>
                            <label for="pk_waktu_pelaksanaan" class="<?= $labelClass ?>">Durasi (Hari)</label>
                            <input type="number" id="pk_waktu_pelaksanaan" name="waktu_pelaksanaan" readonly value="<?= SecurityHelper::e($val('waktu_pelaksanaan', 0)) ?>"
                                   class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono text-xs font-bold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- STEP 2: Rincian Barang/Jasa & Excel Paste -->
        <section data-pk-step="2" class="hidden surface-card space-y-4 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-200">Rincian Barang / Jasa (Multi-Kategori)</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="pkBtnOpenPasteModal" class="btn-secondary text-xs">Paste Semua Kelompok</button>
                    <button type="button" id="pkBtnAddGroup" class="btn-role text-xs">+ Kelompok Item</button>
                </div>
            </div>

            <div id="pkGroupContainer" class="space-y-3"></div>

            <div class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="space-y-1 text-xs">
                    <div class="flex justify-between gap-2"><span class="text-slate-600 dark:text-slate-400">Subtotal (DPP)</span><span id="pkSummaryDpp" class="font-mono font-semibold text-slate-900 tabular-nums dark:text-white">Rp 0</span></div>
                    <div class="flex justify-between gap-2"><span id="pkPpnLabel" class="text-slate-600 dark:text-slate-400">PPN 12% (11/12 × DPP)</span><span id="pkSummaryPpn" class="font-mono font-semibold text-slate-900 tabular-nums dark:text-white">Rp 0</span></div>
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-400">
                        <input type="hidden" name="non_pkp" value="0">
                        <input type="checkbox" id="pk_non_pkp" name="non_pkp" value="1" <?= $selectedNonPkp ? 'checked' : '' ?>>
                        <span>Non-PKP (PPN 0%)</span>
                    </label>
                    <div class="flex justify-between gap-2 border-t border-slate-200 pt-1.5 dark:border-slate-700"><span class="font-bold text-slate-900 dark:text-white">Total Akhir (Termasuk PPN)</span><span id="pkSummaryTotal" class="font-mono text-sm font-bold text-emerald-700 tabular-nums dark:text-emerald-400">Rp 0</span></div>
                </div>
                <div>
                    <label for="pk_nilai_kontrak" class="<?= $labelClass ?>">Nilai Kontrak Total (Rp) <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input type="text" id="pk_nilai_kontrak" name="nilai_kontrak" inputmode="numeric" autocomplete="off" required
                           value="<?= SecurityHelper::e($val('nilai_kontrak') !== '' ? number_format((int) round((float) PengadaanCalculationService::cleanRupiahInput($val('nilai_kontrak'))), 0, ',', '.') : '') ?>"
                           class="pk-rupiah w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm font-bold text-slate-900 tabular-nums focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                           placeholder="0">
                    <p id="pkNilaiHint" class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Otomatis dari Total Akhir rincian; isi manual jika rincian kosong.</p>
                </div>
            </div>
        </section>

        <!-- STEP 3: Legalitas, Pasal 28, Nomor Kontrak & Kode Akun -->
        <section data-pk-step="3" class="hidden surface-card space-y-4 p-5">
            <?php if ($isLocked): ?>
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    Naskah kontrak utama sudah memiliki PDF sah: nomor, tanggal, dan bentuk kontrak dikunci.
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label for="pk_kategori" class="<?= $labelClass ?>">Kategori Pengadaan <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="pk_kategori" name="kategori_pengadaan" required class="<?= $inputClass ?>">
                        <?php foreach (PengadaanKategoriService::KATEGORI as $kVal => $kLabel): ?>
                            <option value="<?= SecurityHelper::e($kVal) ?>" <?= $selectedKategori === $kVal ? 'selected' : '' ?>><?= SecurityHelper::e($kLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="pk_metode" class="<?= $labelClass ?>">Metode Pemilihan <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="pk_metode" name="metode_pemilihan" required data-awal="<?= SecurityHelper::e($selectedMetode) ?>" class="<?= $inputClass ?>">
                        <?php foreach (PengadaanKategoriService::metodeBerlaku($selectedKategori) as $mVal => $mLabel): ?>
                            <option value="<?= SecurityHelper::e($mVal) ?>" <?= $selectedMetode === $mVal ? 'selected' : '' ?>><?= SecurityHelper::e($mLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="pkMasaWrap" class="<?= $selectedKategori === 'konstruksi' ? '' : 'hidden' ?>">
                    <label for="pk_masa_pemeliharaan" class="<?= $labelClass ?>">Masa Pemeliharaan (Hari) <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input type="number" min="1" id="pk_masa_pemeliharaan" name="masa_pemeliharaan" value="<?= SecurityHelper::e($val('masa_pemeliharaan')) ?>" placeholder="180" class="<?= $inputClass ?>">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="pk_jenis_kontrak" class="<?= $labelClass ?>">Jenis Kontrak <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="pk_jenis_kontrak" name="jenis_kontrak" required data-awal="<?= SecurityHelper::e($selectedJenis) ?>" class="<?= $inputClass ?>">
                        <?php foreach (PengadaanKategoriService::jenisKontrakBerlaku($selectedKategori, $selectedMetode) as $jVal => $jLabel): ?>
                            <option value="<?= SecurityHelper::e($jVal) ?>" <?= $selectedJenis === $jVal ? 'selected' : '' ?>><?= SecurityHelper::e($jLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="pkPengawasWrap" class="<?= $selectedKategori === 'konstruksi' ? '' : 'hidden' ?>">
                    <label for="pk_pengawas_pekerjaan" class="<?= $labelClass ?>">Pengawas Pekerjaan / Konsultan Pengawas</label>
                    <input type="text" id="pk_pengawas_pekerjaan" name="pengawas_pekerjaan" maxlength="200"
                           value="<?= SecurityHelper::e($val('pengawas_pekerjaan')) ?>"
                           placeholder="Opsional — mis. CV. Konsultan Pengawas / Tim Teknis"
                           <?= $selectedKategori === 'konstruksi' ? '' : 'disabled' ?>
                           class="<?= $inputClass ?>">
                </div>
                <div>
                    <label for="pk_kode_akun" class="<?= $labelClass ?>">Kode Akun / MAK (Non-Perjadin)</label>
                    <?php
                    $selMakRow = is_array($selectedMak ?? null) ? $selectedMak : null;
                    $valIdMak = $val('id_mak', $selMakRow !== null ? (string) ($selMakRow['id_mak'] ?? '') : '');
                    $valKodeAkun = $val('kode_akun', $selMakRow !== null ? (string) ($selMakRow['kode_akun'] ?? '') : '');
                    $selMakDesc = $selMakRow !== null
                        ? trim('MAK ' . (string) ($selMakRow['kode_mak'] ?? '') . ' — ' . (string) ($selMakRow['uraian'] ?? '') . ' · Pagu Rp ' . number_format((float) ($selMakRow['pagu_anggaran'] ?? 0), 0, ',', '.'))
                        : '';
                    ?>
                    <input type="hidden" id="pk_id_mak" name="id_mak" value="<?= SecurityHelper::e($valIdMak) ?>">
                    <div class="flex gap-2">
                        <input type="text" id="pk_kode_akun" name="kode_akun" maxlength="100" value="<?= SecurityHelper::e($valKodeAkun) ?>" placeholder="Pilih dari Master MAK (non-5241, non-51)" class="<?= $inputClass ?> font-mono">
                        <button type="button" id="pkBtnOpenMak" class="btn-secondary shrink-0 whitespace-nowrap text-xs">
                            Pilih MAK
                        </button>
                        <button type="button" id="pkBtnClearMak" class="btn-secondary shrink-0 px-2.5 text-xs <?= ($valIdMak === '' && $valKodeAkun === '') ? 'hidden' : '' ?>" title="Kosongkan pilihan MAK">
                            ×
                        </button>
                    </div>
                    <p id="pkMakInfo" class="mt-1 text-[11px] text-slate-600 dark:text-slate-400 <?= $selMakDesc === '' ? 'hidden' : '' ?>"><?= SecurityHelper::e($selMakDesc) ?></p>
                </div>
            </div>

            <div>
                <div class="<?= $labelClass ?>">Bentuk Kontrak (Pasal 28 Perpres 46/2025)</div>
                <?php if ($isLocked): ?>
                    <input type="hidden" name="bentuk_kontrak" value="<?= SecurityHelper::e($selectedBentuk) ?>">
                <?php endif; ?>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" role="radiogroup">
                    <?php foreach (PengadaanKategoriService::BENTUK as $bKode => $bLabel): ?>
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 p-2.5 text-xs transition hover:bg-slate-50 has-[:checked]:border-role-primary has-[:checked]:bg-slate-50 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-45 dark:border-slate-700 dark:hover:bg-slate-800/50 dark:has-[:checked]:bg-slate-800">
                            <input type="radio" name="bentuk_kontrak" value="<?= SecurityHelper::e($bKode) ?>"
                                   <?= $selectedBentuk === $bKode ? 'checked' : '' ?>
                                   <?= $isLocked ? 'disabled' : '' ?>
                                   class="mt-0.5">
                            <span>
                                <span class="block font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($bLabel) ?></span>
                                <span class="block text-[10px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($syaratBentuk[$bKode]) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p id="pkBentukError" class="mt-1.5 hidden text-xs font-medium text-red-600 dark:text-red-400"></p>
                <p id="pkBentukInfo" class="mt-1.5 hidden text-[11px] font-medium text-sky-700 dark:text-sky-300"></p>
            </div>

            <div class="grid grid-cols-1 gap-3 border-t border-slate-200 pt-3 sm:grid-cols-2 dark:border-slate-800">
                <div class="space-y-2">
                    <div id="pkNomorModeWrap" class="<?= ($isLocked || $selectedBentuk === 'SP') ? 'hidden' : 'flex flex-wrap gap-3 text-[11px] font-semibold' ?>">
                        <label class="inline-flex cursor-pointer items-center gap-1.5">
                            <input type="radio" name="_nomor_mode" value="auto" <?= $nomorModeDefault === 'auto' ? 'checked' : '' ?>>
                            <span>Auto-generate</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5">
                            <input type="radio" name="_nomor_mode" value="existing" <?= $nomorModeDefault === 'existing' ? 'checked' : '' ?>>
                            <span>Pilih Nomor Eksisting</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5">
                            <input type="radio" name="_nomor_mode" value="manual" <?= $nomorModeDefault === 'manual' ? 'checked' : '' ?>>
                            <span>Input Manual</span>
                        </label>
                    </div>

                    <p id="pkSpNomorHint" class="hidden text-[11px] font-medium text-amber-700 dark:text-amber-300">Nomor e-Katalog wajib diinput manual.</p>
                    <div id="pkNomorManualWrap">
                        <label for="pk_nomor_kontrak" id="pkLabelNomor" class="<?= $labelClass ?>">Nomor Kontrak / SPK</label>
                        <input type="text" id="pk_nomor_kontrak" name="nomor_kontrak" maxlength="100"
                               value="<?= SecurityHelper::e($val('nomor_kontrak')) ?>"
                               <?= $isLocked ? 'readonly' : '' ?>
                               class="<?= $inputClass ?> font-mono <?= $isLocked ? 'cursor-not-allowed bg-slate-100 dark:bg-slate-800/60' : '' ?>"
                               placeholder="Kosongkan untuk auto-generate atau isi nomor manual">
                    </div>

                    <div id="pkNomorExistingWrap" class="hidden">
                        <label for="pk_existing_penomoran_id" class="<?= $labelClass ?>">Nomor Belum Terpakai (penomoran_surat)</label>
                        <select id="pk_existing_penomoran_id" name="existing_penomoran_id" <?= $isLocked ? 'disabled' : '' ?> class="<?= $inputClass ?> font-mono">
                            <option value="">-- Pilih Nomor --</option>
                        </select>
                    </div>

                    <p id="pkNomorWarning" class="hidden text-[11px] text-amber-700 dark:text-amber-300"></p>
                </div>

                <div>
                    <label for="pk_tanggal_kontrak" id="pkLabelTanggal" class="<?= $labelClass ?>">Tanggal Kontrak <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input type="date" id="pk_tanggal_kontrak" name="tanggal_kontrak" required
                           value="<?= SecurityHelper::e($val('tanggal_kontrak')) ?>"
                           <?= $isLocked ? 'readonly' : '' ?>
                           class="<?= $inputClass ?> <?= $isLocked ? 'cursor-not-allowed bg-slate-100 dark:bg-slate-800/60' : '' ?>">
                    <p id="pkKwtDateHint" class="mt-1 hidden text-[11px] text-slate-500 dark:text-slate-400">Untuk Kuitansi, tanggal wajib ≥ tanggal mulai dan satu tahun anggaran.</p>
                </div>
            </div>

            <div id="pkKwtInfo" class="hidden rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-700 dark:bg-slate-800/40">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span id="pkKwtStatus" class="font-medium text-slate-700 dark:text-slate-200">Rentang Kuitansi: s.d. Rp 50 jt.</span>
                    <div class="flex items-center gap-4 font-mono tabular-nums">
                        <span id="pkKwtPphLabel" class="text-slate-500 dark:text-slate-400">PPh 22 (1,5%):</span>
                        <span id="pkKwtPphVal" class="font-semibold text-rose-600 dark:text-rose-400">Rp 0</span>
                        <span class="text-slate-500 dark:text-slate-400">Netto:</span>
                        <span id="pkKwtNetVal" class="font-bold text-slate-900 dark:text-white">Rp 0</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- STEP 4: Pembayaran, Jadwal Termin & Ringkasan -->
        <section data-pk-step="4" class="hidden surface-card space-y-4 p-5">
            <div>
                <div class="<?= $labelClass ?>">Cara Pembayaran</div>
                <div class="grid max-w-md grid-cols-2 gap-2">
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-2.5 text-xs font-semibold has-[:checked]:border-role-primary has-[:checked]:bg-slate-50 dark:border-slate-700 dark:has-[:checked]:bg-slate-800">
                        <input type="radio" name="cara_pembayaran" value="sekaligus" <?= $selectedCara !== 'termin' ? 'checked' : '' ?>>
                        <span>Sekaligus (100%)</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-2.5 text-xs font-semibold has-[:checked]:border-role-primary has-[:checked]:bg-slate-50 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-45 dark:border-slate-700 dark:has-[:checked]:bg-slate-800">
                        <input type="radio" name="cara_pembayaran" value="termin" <?= $selectedCara === 'termin' ? 'checked' : '' ?>>
                        <span>Termin Bertahap</span>
                    </label>
                </div>
            </div>

            <div id="pkTerminWrap" class="<?= $selectedCara === 'termin' ? '' : 'hidden' ?> space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs">
                        <label for="pkSelectJmlTermin" class="font-semibold text-slate-600 dark:text-slate-300">Jumlah:</label>
                        <select id="pkSelectJmlTermin" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <?php for ($jt = 2; $jt <= 6; $jt++): ?>
                                <option value="<?= $jt ?>" <?= $selectedJmlTermin === $jt ? 'selected' : '' ?>><?= $jt ?> Termin</option>
                            <?php endfor; ?>
                        </select>
                        <input type="hidden" name="jumlah_termin" id="pkInputJmlTermin" value="<?= $selectedCara === 'termin' ? $selectedJmlTermin : 1 ?>">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="pkBtnBagiRata" class="btn-secondary text-xs">Bagi Rata (%)</button>
                        <button type="button" id="pkBtnAddTermin" class="btn-role text-xs">+ Termin</button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                            <tr>
                                <th class="w-10 px-2 py-2 text-center">Ke</th>
                                <th class="min-w-[140px] px-2 py-2">Nama Tahap</th>
                                <th class="w-28 px-2 py-2 text-right">Persen (%)</th>
                                <th class="w-40 px-2 py-2 text-right">Nilai Bayar (Rp)</th>
                                <th class="min-w-[180px] px-2 py-2">Milestone</th>
                                <th class="w-12 px-2 py-2 text-center">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="pkTerminBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                        <tfoot class="border-t border-slate-200 bg-slate-50 font-bold dark:border-slate-800 dark:bg-slate-800/60">
                            <tr>
                                <td colspan="2" class="px-3 py-2 text-right">Total</td>
                                <td id="pkTerminTotalPct" class="px-2 py-2 text-right font-mono tabular-nums">0.00%</td>
                                <td id="pkTerminTotalRp" class="px-2 py-2 text-right font-mono tabular-nums">Rp 0</td>
                                <td colspan="2" class="px-2 py-2">
                                    <span id="pkTerminStatus" class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold"></span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div id="pkTerminAlert" class="hidden flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <span id="pkTerminAlertMsg"></span>
                    <button type="button" id="pkBtnAdjustTermin" class="rounded-lg bg-amber-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-700">Sesuaikan ke Termin Terakhir</button>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Ringkasan Paket</h4>
                <dl id="pkSummaryGrid" class="grid grid-cols-1 gap-2 text-xs sm:grid-cols-3"></dl>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                <input type="checkbox" name="auto_provision_all" value="1" checked class="accent-emerald-700">
                Langsung alokasikan semua nomor pokok setelah simpan
            </label>
        </section>

        <!-- Navigation Controls -->
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <button type="button" id="pkBtnPrev" class="hidden btn-secondary text-xs">Sebelumnya</button>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" id="pkBtnNext" class="btn-role text-xs">Selanjutnya</button>
                <button type="submit" id="pkBtnSubmit" class="hidden btn-role text-xs"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Paket Kontrak' ?></button>
            </div>
        </div>
    </form>
</div>

<!-- Modal Tambah Penyedia Cepat -->
<dialog id="pkModalQuickVendor" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="pkQuickVendorForm" class="space-y-3 p-5">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Tambah Penyedia Cepat</h3>
            <button type="button" data-pk-close-vendor class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">×</button>
        </div>
        <input type="hidden" name="ajax" value="1">
        <?= CsrfHelper::field() ?>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Nama Perusahaan *</label>
            <input type="text" name="nama_perusahaan" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Direktur</label>
                <input type="text" name="nama_direktur" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">NPWP</label>
                <input type="text" name="npwp" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">No. HP</label>
                <input type="text" name="no_hp" maxlength="20" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Email</label>
                <input type="email" name="email" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
            </div>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Alamat</label>
            <textarea name="alamat" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800"></textarea>
        </div>
        <p id="pkQuickVendorMsg" class="hidden text-xs font-medium text-red-600 dark:text-red-400"></p>
        <div class="flex justify-end gap-2">
            <button type="button" data-pk-close-vendor class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Penyedia</button>
        </div>
    </form>
</dialog>

<!-- Modal Paste Excel -->
<dialog id="pkModalPaste"
        class="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="space-y-4 p-5">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Paste / Import Rincian dari Excel</h3>
            <button type="button" data-pk-close-paste class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">×</button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="pkPasteTargetGroup" class="<?= $labelClass ?>">Kelompok Target</label>
                <select id="pkPasteTargetGroup" class="<?= $inputClass ?>"></select>
            </div>
            <div>
                <div class="<?= $labelClass ?>">Mode Penerapan</div>
                <div class="flex items-center gap-4 pt-1.5 text-xs">
                    <label class="inline-flex cursor-pointer items-center gap-1.5"><input type="radio" name="pkPasteMode" value="append" checked><span>Tambah di Bawah</span></label>
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-red-600 dark:text-red-400"><input type="radio" name="pkPasteMode" value="replace"><span>Ganti Kelompok</span></label>
                </div>
            </div>
        </div>

        <div>
            <div class="mb-1 flex items-center justify-between">
                <label for="pkPasteTextarea" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Data TSV (Uraian · Spesifikasi · Volume · Satuan · Harga)</label>
                <button type="button" id="pkBtnClearPaste" class="text-[11px] font-semibold text-red-600 hover:underline dark:text-red-400">Bersihkan</button>
            </div>
            <textarea id="pkPasteTextarea" rows="5" class="<?= $inputClass ?> font-mono"
                      placeholder="Salin sel dari Excel/Sheets lalu tempel (Ctrl+V / Cmd+V) di sini..."></textarea>
        </div>

        <div id="pkPastePreviewWrap" class="hidden space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold">Pratinjau: <span id="pkPasteCount" class="font-mono">0 baris</span></span>
                <span class="font-mono font-bold text-slate-900 tabular-nums dark:text-white">Subtotal: <span id="pkPasteSubtotal">Rp 0</span></span>
            </div>
            <div class="max-h-56 overflow-auto rounded-lg border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-[11px]">
                    <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-2 py-1.5 text-center">No</th>
                            <th class="px-2 py-1.5">Uraian</th>
                            <th class="px-2 py-1.5">Spesifikasi</th>
                            <th class="px-2 py-1.5 text-center">Vol</th>
                            <th class="px-2 py-1.5">Satuan</th>
                            <th class="px-2 py-1.5 text-right">Harga</th>
                            <th class="px-2 py-1.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody id="pkPastePreviewBody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
            <button type="button" data-pk-close-paste class="btn-secondary text-xs">Batal</button>
            <button type="button" id="pkBtnApplyPaste" disabled class="btn-role text-xs disabled:opacity-40">Terapkan</button>
        </div>
    </div>
</dialog>

<!-- Modal Pilih Akun / MAK (Non-Perjalanan Dinas & Non-Gaji) -->
<dialog id="modalPengadaanMak"
        class="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="space-y-4 p-5">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pilih Akun / MAK Pengadaan</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Menampilkan seluruh MAK aktif selain Perjalanan Dinas (5241) dan Gaji Pegawai (51).</p>
            </div>
            <button type="button" data-pk-close-mak class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">×</button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="pkMakSearch" placeholder="Cari kode akun, MAK, RO, atau uraian..."
                   class="<?= $inputClass ?> min-w-[220px] flex-1">
            <select id="pkMakTahun" class="<?= $inputClass ?> w-auto font-mono">
                <option value="">Semua TA</option>
                <?php foreach (($makTahunOpts ?? []) as $my): ?>
                    <option value="<?= (int) $my ?>"><?= (int) $my ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="max-h-96 overflow-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-300">
                    <tr>
                        <th class="px-3 py-2">Kode Akun</th>
                        <th class="px-3 py-2">MAK</th>
                        <th class="px-3 py-2">Uraian</th>
                        <th class="px-3 py-2 text-right">Pagu</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="pkMakTableBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Memuat daftar akun MAK...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3 text-xs dark:border-slate-800">
            <div id="pkMakPageInfo" class="text-slate-500 dark:text-slate-400">0 akun</div>
            <div class="flex items-center gap-2">
                <button type="button" id="pkMakPrev" class="btn-secondary px-3 py-1 text-xs disabled:opacity-40">&larr; Sebelumnya</button>
                <button type="button" id="pkMakNext" class="btn-secondary px-3 py-1 text-xs disabled:opacity-40">Berikutnya &rarr;</button>
                <button type="button" data-pk-close-mak class="btn-secondary px-3 py-1 text-xs">Tutup</button>
            </div>
        </div>
    </div>
</dialog>

<script id="pkWizardConfig" type="application/json"><?= json_encode($wizardConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
