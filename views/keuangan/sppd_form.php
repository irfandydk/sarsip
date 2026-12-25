<?php
declare(strict_types=1);

$isEdit = !empty($isEdit);
$isAdmin = !empty($isAdmin);
$trip = is_array($trip ?? null) ? $trip : [];
$settings = is_array($settings ?? null) ? $settings : [];
$penomoranList = is_array($penomoranList ?? null) ? $penomoranList : [];
$usageCounts = is_array($usageCounts ?? null) ? $usageCounts : [];
$pegawaiList = is_array($pegawaiList ?? null) ? $pegawaiList : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$makList = is_array($makList ?? null) ? $makList : [];
$makSerapanMap = is_array($makSerapanMap ?? null) ? $makSerapanMap : [];
$sbuKotaList = is_array($sbuKotaList ?? null) ? $sbuKotaList : [];
$sbuUangSakuList = is_array($sbuUangSakuList ?? null) ? $sbuUangSakuList : [];
$todayWita = (string) ($todayWita ?? SppdModel::todayWita());

$isLocked = !empty($trip['is_locked']);
$formAction = AppUrlHelper::url($isEdit ? '?action=sppd_update' : '?action=sppd_store');

$valJenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
$valKat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
$valPenomoran = (int) ($trip['id_penomoran'] ?? 0);
$valNomorSpt = (string) ($trip['nomor_spt'] ?? '');
$valNomorSpd = (string) ($trip['nomor_spd'] ?? '');
$valTglSpt = (string) ($trip['tgl_spt'] ?? $todayWita);
$valDasarSpt = (string) ($trip['dasar_spt'] ?? '');
$valTembusanSpt = (string) ($trip['tembusan_spt'] ?? '');
$valLembarKe = (string) ($trip['lembar_ke'] ?? '');
$valKodeNo = (string) ($trip['kode_no'] ?? '');
$valMaksud = (string) ($trip['maksud_perjalanan'] ?? '');
$valAlat = (string) ($trip['alat_angkutan'] ?? 'Kendaraan Darat');
$valTempatBerangkat = (string) ($trip['tempat_berangkat'] ?? ($settings['kota_instansi'] ?? 'Kendari'));
$valTempatTujuan = (string) ($trip['tempat_tujuan'] ?? '');
$valSbuKota = (int) ($trip['id_sbu_kota'] ?? 0);
$valTglBerangkat = (string) ($trip['tgl_berangkat'] ?? $todayWita);
$valTglKembali = (string) ($trip['tgl_kembali'] ?? $todayWita);
$valLamaHari = (int) ($trip['lama_hari'] ?? max(1, DateHelper::lamaHariInklusif($valTglBerangkat, $valTglKembali)));
$valTglDikeluarkan = (string) ($trip['tgl_dikeluarkan'] ?? $todayWita);
$valMak = (int) ($trip['id_mak'] ?? 0);
$valPjSpt = (int) ($trip['id_pejabat_spt'] ?? 0);
$valPjPpk = (int) ($trip['id_pejabat_ppk'] ?? ($settings['id_pejabat_ppk'] ?? 0));
$valPjBendahara = (int) ($trip['id_pejabat_bendahara'] ?? ($settings['id_pejabat_bendahara'] ?? 0));
$valKetLain = (string) ($trip['keterangan_lain'] ?? '');
$valStatus = (string) ($trip['status'] ?? 'draft');

$existingPeserta = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];
$utamaId = 0;
$pengikutIds = [];
foreach ($existingPeserta as $p) {
    if (($p['peran'] ?? '') === 'utama') {
        $utamaId = (int) $p['id_pegawai'];
    } else {
        $pengikutIds[] = (int) $p['id_pegawai'];
    }
}

$bootPayload = [
    'isEdit' => $isEdit,
    'existingId' => (int) ($trip['id_sppd'] ?? 0),
    'existingStatus' => $valStatus,
    'pegawai' => array_map(static fn (array $pg): array => [
        'id_pegawai' => (int) $pg['id_pegawai'],
        'nama_lengkap' => (string) ($pg['nama_lengkap'] ?? ''),
        'nip' => (string) ($pg['nip'] ?? ''),
        'jabatan' => (string) ($pg['jabatan'] ?? ''),
        'pangkat_golongan' => (string) ($pg['pangkat_golongan'] ?? ''),
        'tingkat_biaya' => (string) ($pg['tingkat_biaya'] ?? 'C'),
        'no_rekening' => (string) ($pg['no_rekening'] ?? ''),
        'nama_bank' => (string) ($pg['nama_bank'] ?? ''),
    ], $pegawaiList),
    'sbuKota' => array_map(static fn (array $s): array => [
        'id_sbu' => (int) $s['id_sbu'],
        'tipe_tarif' => (string) $s['tipe_tarif'],
        'kategori_kegiatan' => (string) ($s['kategori_kegiatan'] ?? ''),
        'nama_tarif' => (string) $s['nama_tarif'],
        'kota_tujuan' => (string) ($s['kota_tujuan'] ?? ''),
        'provinsi' => (string) ($s['provinsi'] ?? ''),
        'uang_harian' => (float) $s['uang_harian'],
        'uang_penginapan' => (float) $s['uang_penginapan'],
        'uang_transport' => (float) $s['uang_transport'],
        'tahun_anggaran' => (int) $s['tahun_anggaran'],
    ], $sbuKotaList),
    'sbuUangSaku' => array_map(static fn (array $s): array => [
        'id_sbu' => (int) $s['id_sbu'],
        'tipe_tarif' => (string) $s['tipe_tarif'],
        'kategori_kegiatan' => (string) ($s['kategori_kegiatan'] ?? ''),
        'nama_tarif' => (string) $s['nama_tarif'],
        'uang_harian' => (float) $s['uang_harian'],
        'uang_penginapan' => 0.0,
        'uang_transport' => 0.0,
        'tahun_anggaran' => (int) $s['tahun_anggaran'],
    ], $sbuUangSakuList),
    'makSerapan' => $makSerapanMap,
    'existingPeserta' => array_map(static fn (array $p): array => [
        'id_pegawai' => (int) $p['id_pegawai'],
        'peran' => (string) ($p['peran'] ?? 'pengikut'),
        'nomor_spd_peserta' => (string) ($p['nomor_spd_peserta'] ?? ''),
        'ikut_biaya' => (int) ($p['ikut_biaya'] ?? 1),
        'id_sbu_tarif' => $p['id_sbu_tarif'] !== null ? (int) $p['id_sbu_tarif'] : 0,
        'jumlah_hari' => (int) ($p['jumlah_hari'] ?? $valLamaHari),
        'jumlah_malam' => (int) ($p['jumlah_malam'] ?? 0),
        'uang_harian_satuan' => (float) ($p['uang_harian_satuan'] ?? 0),
        'biaya_penginapan' => (float) ($p['biaya_penginapan'] ?? 0),
        'biaya_transport' => (float) ($p['biaya_transport'] ?? 0),
        'biaya_lain' => (float) ($p['biaya_lain'] ?? 0),
        'no_rekening_snapshot' => (string) ($p['no_rekening_snapshot'] ?? ''),
        'nama_bank_snapshot' => (string) ($p['nama_bank_snapshot'] ?? ''),
        'keterangan' => (string) ($p['keterangan'] ?? ''),
    ], $existingPeserta),
];
$bootJson = json_encode($bootPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<form id="sppdUnifiedForm" action="<?= SecurityHelper::e($formAction) ?>" method="POST" class="space-y-6">
    <?= CsrfHelper::field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id_sppd" value="<?= (int) $trip['id_sppd'] ?>">
    <?php endif; ?>

    <!-- Header bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                <?= $isEdit ? 'Edit Perjalanan Dinas' : 'Form 1 Pintu Perjalanan Dinas (E-SPPD)' ?>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                1 input menghasilkan data dasar SPT, SPD Mandiri/Kolektif, Daftar Uang Saku, Rincian Biaya, dan SPTJM. Total biaya selalu diverifikasi ulang oleh server.
            </p>
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url($isEdit ? '?page=sppd_detail&id=' . (int) $trip['id_sppd'] : '?page=sppd_list')) ?>"
           class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            &larr; Kembali
        </a>
    </div>

    <?php if ($isEdit && $isLocked && $isAdmin): ?>
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <div class="font-bold">Perjalanan Terkunci SPTJM (<?= SecurityHelper::e((string) ($trip['sptjm']['nomor_sptjm'] ?? '')) ?>) &mdash; Mode Override Administrator</div>
            <p class="mt-1">Mengubah perjalanan ini tidak akan mengubah atau mendaur ulang nomor SPTJM yang sudah terbit.</p>
            <label class="mt-2.5 inline-flex cursor-pointer items-center gap-2 font-semibold">
                <input type="checkbox" name="admin_override" value="1" required
                       class="h-4 w-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                <span>Saya mengonfirmasi override Administrator atas data yang terkunci SPTJM</span>
            </label>
        </div>
    <?php endif; ?>

    <!-- Live Non-Blocking Pagu Warning -->
    <div id="livePaguWarning" role="alert"
         class="hidden items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span id="livePaguWarningText"></span>
    </div>

    <!-- Section 1: Jenis SPD & Kategori -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 text-sm font-bold text-slate-900 dark:text-white">1. Jenis SPD &amp; Kategori Kegiatan</h3>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <span class="mb-2 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis SPD <span class="text-rose-500">*</span></span>
                <div class="grid grid-cols-2 gap-3">
                    <?php foreach (SPPD_JENIS as $jKey): ?>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs font-semibold text-slate-700 transition has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:text-amber-900 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:has-[:checked]:border-amber-500 dark:has-[:checked]:bg-amber-500/15 dark:has-[:checked]:text-amber-200">
                            <input type="radio" name="jenis_spd" value="<?= SecurityHelper::e($jKey) ?>"
                                   <?= $valJenis === $jKey ? 'checked' : '' ?>
                                   class="h-4 w-4 border-slate-300 text-amber-600 focus:ring-amber-500">
                            <div>
                                <div><?= SecurityHelper::e(SPPD_JENIS_LABELS[$jKey]) ?></div>
                                <div class="font-normal text-[10px] text-slate-500 dark:text-slate-400">
                                    <?= $jKey === 'mandiri' ? '1 pegawai utama (Visum)' : 'Utama + pengikut' ?>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="sppd_kategori" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Kategori Kegiatan <span class="text-rose-500">*</span>
                    </label>
                    <select id="sppd_kategori" name="kategori_kegiatan" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (SPPD_KATEGORI as $kKey): ?>
                            <option value="<?= SecurityHelper::e($kKey) ?>" <?= $valKat === $kKey ? 'selected' : '' ?>>
                                <?= SecurityHelper::e(SPPD_KATEGORI_LABELS[$kKey]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sppd_status" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Status Awal
                    </label>
                    <select id="sppd_status" name="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (SppdModel::STATUS_LIST as $st): ?>
                            <option value="<?= SecurityHelper::e($st) ?>" <?= $valStatus === $st ? 'selected' : '' ?>>
                                <?= SecurityHelper::e(SppdModel::STATUS_LABELS[$st]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Penomoran SPT & Surat Tugas -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 text-sm font-bold text-slate-900 dark:text-white">2. Penomoran SPT, Dasar &amp; Tujuan</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <label for="sppd_id_penomoran" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Ambil Nomor SPT dari Penomoran Surat <span class="font-normal text-slate-400">(Opsional — dapat dipakai ulang)</span>
                </label>
                <select id="sppd_id_penomoran" name="id_penomoran"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Input Nomor SPT Manual / Pilih dari Penomoran --</option>
                    <?php foreach ($penomoranList as $pn): ?>
                        <?php
                        $pnId = (int) ($pn['id_penomoran'] ?? 0);
                        $cnt = (int) ($usageCounts[$pnId] ?? 0);
                        $label = (string) $pn['nomor_surat'] . ' — ' . mb_substr((string) ($pn['perihal'] ?? ''), 0, 50);
                        if ($cnt > 0) {
                            $label .= " [Sudah dipakai {$cnt} perjalanan lain]";
                        }
                        ?>
                        <option value="<?= $pnId ?>"
                                data-nomor="<?= SecurityHelper::e((string) $pn['nomor_surat']) ?>"
                                data-tanggal="<?= SecurityHelper::e((string) ($pn['tanggal'] ?? '')) ?>"
                                data-usage="<?= $cnt ?>"
                                <?= $valPenomoran === $pnId ? 'selected' : '' ?>>
                            <?= SecurityHelper::e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p id="penomoranUsageNote" class="mt-1 hidden text-[11px] font-medium text-amber-700 dark:text-amber-400"></p>
            </div>

            <div>
                <label for="sppd_tgl_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tanggal SPT <span class="text-rose-500">*</span>
                </label>
                <input type="date" id="sppd_tgl_spt" name="tgl_spt" required value="<?= SecurityHelper::e($valTglSpt) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_nomor_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nomor SPT <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="sppd_nomor_spt" name="nomor_spt" required maxlength="120"
                       value="<?= SecurityHelper::e($valNomorSpt) ?>"
                       placeholder="Mis. SPT-12/KP.01/IV/SARKDI-2026"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_nomor_spd" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nomor SPD <span class="font-normal text-slate-400">(Opsional)</span>
                </label>
                <input type="text" id="sppd_nomor_spd" name="nomor_spd" maxlength="120"
                       value="<?= SecurityHelper::e($valNomorSpd) ?>"
                       placeholder="Bila ada nomor SPD terpisah"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="sppd_lembar_ke" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lembar Ke</label>
                    <input type="text" id="sppd_lembar_ke" name="lembar_ke" maxlength="30"
                           value="<?= SecurityHelper::e($valLembarKe) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="sppd_kode_no" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode No</label>
                    <input type="text" id="sppd_kode_no" name="kode_no" maxlength="50"
                           value="<?= SecurityHelper::e($valKodeNo) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="md:col-span-2 lg:col-span-3">
                <label for="sppd_maksud" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Maksud Perjalanan Dinas <span class="text-rose-500">*</span>
                </label>
                <textarea id="sppd_maksud" name="maksud_perjalanan" rows="2" required
                          placeholder="Jelaskan maksud pelaksanaan tugas perjalanan dinas..."
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($valMaksud) ?></textarea>
            </div>

            <div class="md:col-span-2">
                <label for="sppd_dasar_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Dasar SPT <span class="font-normal text-slate-400">(1 baris per poin dasar hukum/surat)</span>
                </label>
                <textarea id="sppd_dasar_spt" name="dasar_spt" rows="2"
                          placeholder="Contoh: Nota Dinas Kepala Seksi Operasi dan Siaga..."
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($valDasarSpt) ?></textarea>
            </div>

            <div>
                <label for="sppd_tembusan_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tembusan SPT
                </label>
                <textarea id="sppd_tembusan_spt" name="tembusan_spt" rows="2"
                          placeholder="Contoh: Arsip / PPK"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($valTembusanSpt) ?></textarea>
            </div>
        </div>
    </section>

    <!-- Section 3: Jadwal, Lokasi, SBU Kota, MAK & Pejabat -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 text-sm font-bold text-slate-900 dark:text-white">3. Jadwal, Rute, Akun/MAK &amp; Pejabat Penandatangan</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="sppd_tgl_berangkat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tanggal Berangkat <span class="text-rose-500">*</span>
                </label>
                <input type="date" id="sppd_tgl_berangkat" name="tgl_berangkat" required value="<?= SecurityHelper::e($valTglBerangkat) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_tgl_kembali" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tanggal Kembali <span class="text-rose-500">*</span>
                </label>
                <input type="date" id="sppd_tgl_kembali" name="tgl_kembali" required value="<?= SecurityHelper::e($valTglKembali) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_lama_hari_display" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Lama Hari (Inklusif Otomatis)
                </label>
                <input type="text" id="sppd_lama_hari_display" readonly value="<?= $valLamaHari ?> hari"
                       class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono text-sm font-bold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">
            </div>

            <div>
                <label for="sppd_tgl_dikeluarkan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tanggal Dikeluarkan
                </label>
                <input type="date" id="sppd_tgl_dikeluarkan" name="tgl_dikeluarkan" value="<?= SecurityHelper::e($valTglDikeluarkan) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_alat_angkutan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alat Angkutan</label>
                <input type="text" id="sppd_alat_angkutan" name="alat_angkutan" maxlength="120" value="<?= SecurityHelper::e($valAlat) ?>"
                       placeholder="Pesawat / Kendaraan Darat / RIB"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_tempat_berangkat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Berangkat</label>
                <input type="text" id="sppd_tempat_berangkat" name="tempat_berangkat" maxlength="120" value="<?= SecurityHelper::e($valTempatBerangkat) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_id_sbu_kota" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Referensi SBU Kota <span class="font-normal text-slate-400">(Auto-fill)</span>
                </label>
                <select id="sppd_id_sbu_kota" name="id_sbu_kota"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Kota SBU (Opsional) --</option>
                    <?php foreach ($sbuKotaList as $sk): ?>
                        <option value="<?= (int) $sk['id_sbu'] ?>"
                                data-kota="<?= SecurityHelper::e((string) ($sk['kota_tujuan'] ?? '')) ?>"
                                <?= $valSbuKota === (int) $sk['id_sbu'] ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $sk['nama_tarif']) ?> (<?= (int) $sk['tahun_anggaran'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="sppd_tempat_tujuan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Tujuan</label>
                <input type="text" id="sppd_tempat_tujuan" name="tempat_tujuan" maxlength="150" value="<?= SecurityHelper::e($valTempatTujuan) ?>"
                       placeholder="Mis. Kolaka / Jakarta"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="md:col-span-2">
                <label for="sppd_id_mak" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Akun / MAK Beban Anggaran
                </label>
                <select id="sppd_id_mak" name="id_mak"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Akun / MAK (Opsional) --</option>
                    <?php foreach ($makList as $m): ?>
                        <?php $mid = (int) $m['id_mak']; ?>
                        <option value="<?= $mid ?>" <?= $valMak === $mid ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $m['kode_akun'] . ' — ' . (string) $m['uraian'] . ' (TA ' . (int) $m['tahun_anggaran'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="sppd_keterangan_lain" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Lain-lain</label>
                <input type="text" id="sppd_keterangan_lain" name="keterangan_lain" value="<?= SecurityHelper::e($valKetLain) ?>"
                       placeholder="Catatan tambahan (opsional)"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="sppd_pj_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pejabat Penandatangan SPT</label>
                <select id="sppd_pj_spt" name="id_pejabat_spt"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Pejabat SPT --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>" <?= $valPjSpt === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $pj['nama_lengkap'] . ' (' . (string) $pj['jabatan'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="sppd_pj_ppk" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pejabat Pembuat Komitmen (PPK)</label>
                <select id="sppd_pj_ppk" name="id_pejabat_ppk"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih PPK --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>" <?= $valPjPpk === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $pj['nama_lengkap'] . ' (' . (string) $pj['jabatan'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2 lg:col-span-2">
                <label for="sppd_pj_bendahara" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bendahara Pengeluaran</label>
                <select id="sppd_pj_bendahara" name="id_pejabat_bendahara"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Bendahara --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>" <?= $valPjBendahara === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $pj['nama_lengkap'] . ' (' . (string) $pj['jabatan'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </section>

    <!-- Section 4: Pegawai Utama & Pengikut -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 text-sm font-bold text-slate-900 dark:text-white">4. Personil Perjalanan Dinas</h3>
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <label for="sppd_pegawai_utama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Pegawai Utama <span class="text-rose-500">*</span>
                </label>
                <select id="sppd_pegawai_utama" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih 1 Pegawai Utama --</option>
                    <?php foreach ($pegawaiList as $pg): ?>
                        <option value="<?= (int) $pg['id_pegawai'] ?>" <?= $utamaId === (int) $pg['id_pegawai'] ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $pg['nama_lengkap'] . (!empty($pg['nip']) ? ' (' . (string) $pg['nip'] . ')' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Nomor rekening dan nama bank otomatis diambil dari Master Pegawai dan dapat disesuaikan per baris di tabel biaya di bawah.
                </p>
            </div>

            <div id="pengikutPickerWrap" class="lg:col-span-7 <?= $valJenis === 'kolektif' ? '' : 'hidden' ?>">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Pegawai Pengikut (Multi-select)
                    </span>
                    <input type="search" id="pengikutSearch" placeholder="Cari nama / NIP..."
                           class="w-48 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div id="pengikutChecklist"
                     class="grid max-h-48 grid-cols-1 gap-1.5 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-700 dark:bg-slate-800/40 sm:grid-cols-2">
                    <?php foreach ($pegawaiList as $pg): ?>
                        <?php $pgId = (int) $pg['id_pegawai']; ?>
                        <label data-pengikut-item="<?= SecurityHelper::e(strtolower((string) $pg['nama_lengkap'] . ' ' . (string) ($pg['nip'] ?? ''))) ?>"
                               class="flex cursor-pointer items-center gap-2 rounded-lg border border-transparent bg-white px-2.5 py-1.5 text-xs hover:border-amber-300 dark:bg-slate-900 dark:hover:border-amber-500/40">
                            <input type="checkbox" class="pengikut-checkbox h-3.5 w-3.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                                   value="<?= $pgId ?>"
                                   <?= in_array($pgId, $pengikutIds, true) ? 'checked' : '' ?>>
                            <span class="min-w-0 truncate">
                                <span class="font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) $pg['nama_lengkap']) ?></span>
                                <?php if (!empty($pg['nip'])): ?>
                                    <span class="block font-mono text-[10px] text-slate-400"><?= SecurityHelper::e((string) $pg['nip']) ?></span>
                                <?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 5: Rincian Biaya Per Peserta & Live Terbilang -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">5. Rincian Biaya per Peserta (Auto-Fill SBU, Bebas Override)</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Hilangkan centang <strong>Ikut Biaya</strong> bagi pegawai yang tidak menerima pembiayaan (seluruh nilainya dinolkan server).
                </p>
            </div>
            <button type="button" id="btnApplySbuKotaAll"
                    class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-500/35 dark:bg-sky-500/15 dark:text-sky-300">
                Terapkan Tarif Kota SBU ke Semua
            </button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
            <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-700">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Pegawai &amp; Peran</th>
                        <th class="px-2 py-2.5 text-center">Ikut<br>Biaya</th>
                        <th class="min-w-[160px] px-2 py-2.5 text-left">Tarif SBU</th>
                        <th class="w-16 px-2 py-2.5 text-center">Hari</th>
                        <th class="w-16 px-2 py-2.5 text-center">Malam</th>
                        <th class="min-w-[115px] px-2 py-2.5 text-right">Uang Harian<br>(Satuan)</th>
                        <th class="min-w-[115px] px-2 py-2.5 text-right">Penginapan</th>
                        <th class="min-w-[115px] px-2 py-2.5 text-right">Transport</th>
                        <th class="min-w-[105px] px-2 py-2.5 text-right">Biaya Lain</th>
                        <th class="min-w-[130px] px-2 py-2.5 text-left">Rekening &amp; Bank</th>
                        <th class="min-w-[120px] px-3 py-2.5 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody id="pesertaCostBody" class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900"></tbody>
            </table>
        </div>

        <div id="pesertaEmptyHint" class="mt-3 rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
            Pilih Pegawai Utama di Bagian 4 untuk menampilkan baris rincian biaya.
        </div>

        <!-- Live Grand Total & Terbilang -->
        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-500/30 dark:bg-amber-500/10 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">Terbilang (Estimasi Live)</div>
                <div id="liveTerbilangText" class="mt-0.5 text-sm font-semibold italic text-slate-800 dark:text-slate-100">Nol rupiah</div>
            </div>
            <div class="sm:text-right">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">Total Biaya Perjalanan</div>
                <div id="liveGrandTotal" class="mt-0.5 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white">Rp 0</div>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url($isEdit ? '?page=sppd_detail&id=' . (int) $trip['id_sppd'] : '?page=sppd_list')) ?>"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            Batal
        </a>
        <button type="submit" class="btn-role px-6 py-2.5 text-xs font-bold">
            <?= $isEdit ? 'Simpan Perubahan Perjalanan' : 'Simpan Perjalanan Dinas' ?>
        </button>
    </div>
</form>

<script id="sppdFormBootstrap" type="application/json"><?= $bootJson ?: '{}' ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bootEl = document.getElementById('sppdFormBootstrap');
    if (!bootEl) return;

    let boot = {};
    try {
        boot = JSON.parse(bootEl.textContent || '{}');
    } catch (e) {
        return;
    }

    const pegawaiMap = new Map();
    (boot.pegawai || []).forEach(function (p) {
        pegawaiMap.set(Number(p.id_pegawai), p);
    });

    const sbuKotaList = Array.isArray(boot.sbuKota) ? boot.sbuKota : [];
    const sbuUangSakuList = Array.isArray(boot.sbuUangSaku) ? boot.sbuUangSaku : [];
    const sbuAllMap = new Map();
    sbuKotaList.forEach(function (s) { sbuAllMap.set(Number(s.id_sbu), s); });
    sbuUangSakuList.forEach(function (s) { sbuAllMap.set(Number(s.id_sbu), s); });

    const makSerapan = boot.makSerapan || {};
    const existingId = Number(boot.existingId || 0);
    const existingStatus = String(boot.existingStatus || 'draft');

    // Keep live state keyed by id_pegawai so edits persist when toggling checkboxes
    const rowState = new Map();
    (boot.existingPeserta || []).forEach(function (p) {
        rowState.set(Number(p.id_pegawai), Object.assign({}, p));
    });

    const form = document.getElementById('sppdUnifiedForm');
    const kategoriSel = document.getElementById('sppd_kategori');
    const statusSel = document.getElementById('sppd_status');
    const penomoranSel = document.getElementById('sppd_id_penomoran');
    const penomoranNote = document.getElementById('penomoranUsageNote');
    const nomorSptInput = document.getElementById('sppd_nomor_spt');
    const tglSptInput = document.getElementById('sppd_tgl_spt');
    const tglBerangkatInput = document.getElementById('sppd_tgl_berangkat');
    const tglKembaliInput = document.getElementById('sppd_tgl_kembali');
    const lamaHariDisplay = document.getElementById('sppd_lama_hari_display');
    const sbuKotaSel = document.getElementById('sppd_id_sbu_kota');
    const tempatTujuanInput = document.getElementById('sppd_tempat_tujuan');
    const makSel = document.getElementById('sppd_id_mak');
    const utamaSel = document.getElementById('sppd_pegawai_utama');
    const pengikutWrap = document.getElementById('pengikutPickerWrap');
    const pengikutSearch = document.getElementById('pengikutSearch');
    const costBody = document.getElementById('pesertaCostBody');
    const emptyHint = document.getElementById('pesertaEmptyHint');
    const grandTotalEl = document.getElementById('liveGrandTotal');
    const terbilangEl = document.getElementById('liveTerbilangText');
    const paguWarningEl = document.getElementById('livePaguWarning');
    const paguWarningText = document.getElementById('livePaguWarningText');
    const btnApplyKotaAll = document.getElementById('btnApplySbuKotaAll');

    function getJenis() {
        const checked = document.querySelector('input[name="jenis_spd"]:checked');
        return checked ? checked.value : 'mandiri';
    }

    function computeLamaHari() {
        const s = tglBerangkatInput.value;
        const e = tglKembaliInput.value;
        if (!s || !e) return 1;
        const d1 = new Date(s + 'T00:00:00');
        const d2 = new Date(e + 'T00:00:00');
        if (isNaN(d1.getTime()) || isNaN(d2.getTime()) || d2 < d1) {
            lamaHariDisplay.value = '0 hari (tidak valid)';
            return 0;
        }
        const days = Math.round((d2.getTime() - d1.getTime()) / 86400000) + 1;
        lamaHariDisplay.value = days + ' hari';
        return days;
    }

    function formatRp(num) {
        const val = Math.round(Number(num) || 0);
        return 'Rp ' + val.toLocaleString('id-ID');
    }

    function parseNum(v) {
        const n = Number(String(v || '').replace(/[^\d.-]/g, ''));
        return isFinite(n) && n >= 0 ? n : 0;
    }

    const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    function kataTerbilang(n) {
        n = Math.floor(Math.abs(n));
        if (n < 12) return SATUAN[n];
        if (n < 20) return kataTerbilang(n - 10) + ' belas';
        if (n < 100) return kataTerbilang(Math.floor(n / 10)) + ' puluh ' + kataTerbilang(n % 10);
        if (n < 200) return 'seratus ' + kataTerbilang(n - 100);
        if (n < 1000) return kataTerbilang(Math.floor(n / 100)) + ' ratus ' + kataTerbilang(n % 100);
        if (n < 2000) return 'seribu ' + kataTerbilang(n - 1000);
        if (n < 1000000) return kataTerbilang(Math.floor(n / 1000)) + ' ribu ' + kataTerbilang(n % 1000);
        if (n < 1000000000) return kataTerbilang(Math.floor(n / 1000000)) + ' juta ' + kataTerbilang(n % 1000000);
        if (n < 1000000000000) return kataTerbilang(Math.floor(n / 1000000000)) + ' miliar ' + kataTerbilang(n % 1000000000);
        return kataTerbilang(Math.floor(n / 1000000000000)) + ' triliun ' + kataTerbilang(n % 1000000000000);
    }

    function terbilangRupiah(angka) {
        const rounded = Math.round(Number(angka) || 0);
        if (rounded === 0) return 'Nol rupiah';
        const words = kataTerbilang(rounded).replace(/\s+/g, ' ').trim();
        return words.charAt(0).toUpperCase() + words.slice(1) + ' rupiah';
    }

    function getSelectedPengikutIds() {
        if (getJenis() !== 'kolektif') return [];
        const utamaId = Number(utamaSel.value || 0);
        const ids = [];
        document.querySelectorAll('.pengikut-checkbox:checked').forEach(function (cb) {
            const id = Number(cb.value);
            if (id > 0 && id !== utamaId) {
                ids.push(id);
            }
        });
        return ids;
    }

    function ensureDefaultState(idPeg, peran) {
        if (!rowState.has(idPeg)) {
            const pg = pegawaiMap.get(idPeg) || {};
            const lama = Math.max(1, computeLamaHari());
            rowState.set(idPeg, {
                id_pegawai: idPeg,
                peran: peran,
                nomor_spd_peserta: '',
                ikut_biaya: 1,
                id_sbu_tarif: 0,
                jumlah_hari: lama,
                jumlah_malam: 0,
                uang_harian_satuan: 0,
                biaya_penginapan: 0,
                biaya_transport: 0,
                biaya_lain: 0,
                no_rekening_snapshot: String(pg.no_rekening || ''),
                nama_bank_snapshot: String(pg.nama_bank || ''),
                keterangan: '',
            });
        } else {
            rowState.get(idPeg).peran = peran;
        }
        return rowState.get(idPeg);
    }

    function updateGrandTotal() {
        let total = 0;
        costBody.querySelectorAll('tr[data-pegawai-id]').forEach(function (tr) {
            const id = Number(tr.dataset.pegawaiId);
            const st = rowState.get(id);
            if (!st) return;
            const ikut = Number(st.ikut_biaya) === 1;
            const sub = ikut
                ? (parseNum(st.jumlah_hari) * parseNum(st.uang_harian_satuan))
                  + parseNum(st.biaya_penginapan)
                  + parseNum(st.biaya_transport)
                  + parseNum(st.biaya_lain)
                : 0;
            const subEl = tr.querySelector('[data-row-subtotal]');
            if (subEl) subEl.textContent = formatRp(sub);
            tr.classList.toggle('opacity-55', !ikut);
            total += sub;
        });

        grandTotalEl.textContent = formatRp(total);
        terbilangEl.textContent = terbilangRupiah(total);

        const idMak = Number(makSel.value || 0);
        const info = makSerapan[idMak];
        if (statusSel.value !== 'batal' && info && Number(info.pagu) > 0) {
            let baseSerapan = Number(info.serapan || 0);
            if (existingId > 0 && (existingStatus === 'aktif' || existingStatus === 'selesai') && Number(boot.existingMakId || 0) === idMak) {
                baseSerapan = Math.max(0, baseSerapan - Number(boot.existingTotal || 0));
            }
            const proj = baseSerapan + total;
            if (proj > Number(info.pagu)) {
                const over = proj - Number(info.pagu);
                paguWarningText.textContent = 'Peringatan Pagu (Non-Blokir): Proyeksi serapan MAK menjadi ' +
                    formatRp(proj) + ' dan melebihi pagu ' + formatRp(info.pagu) +
                    ' sebesar ' + formatRp(over) + '. Data tetap dapat disimpan.';
                paguWarningEl.classList.remove('hidden');
                paguWarningEl.classList.add('flex');
                return;
            }
        }
        paguWarningEl.classList.add('hidden');
        paguWarningEl.classList.remove('flex');
    }

    function createInput(type, name, value, extraClass, attrs) {
        const inp = document.createElement('input');
        inp.type = type;
        inp.name = name;
        inp.value = value === null || value === undefined ? '' : String(value);
        inp.className = extraClass;
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                inp.setAttribute(k, String(attrs[k]));
            });
        }
        return inp;
    }

    function buildSbuSelect(idx, st) {
        const sel = document.createElement('select');
        sel.name = 'peserta[' + idx + '][id_sbu_tarif]';
        sel.className = 'w-full rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';

        const blank = document.createElement('option');
        blank.value = '';
        blank.textContent = '-- Manual / Pilih SBU --';
        sel.appendChild(blank);

        const activeKat = kategoriSel.value;
        const katGroup = document.createElement('optgroup');
        katGroup.label = 'Uang Saku (' + activeKat + ')';
        sbuUangSakuList.filter(function (s) { return s.kategori_kegiatan === activeKat; }).forEach(function (s) {
            const opt = document.createElement('option');
            opt.value = String(s.id_sbu);
            opt.textContent = s.nama_tarif + ' (' + formatRp(s.uang_harian) + ')';
            if (Number(st.id_sbu_tarif) === Number(s.id_sbu)) opt.selected = true;
            katGroup.appendChild(opt);
        });
        if (katGroup.children.length > 0) sel.appendChild(katGroup);

        const kotaGroup = document.createElement('optgroup');
        kotaGroup.label = 'Jaldis per Kota';
        sbuKotaList.forEach(function (s) {
            const opt = document.createElement('option');
            opt.value = String(s.id_sbu);
            opt.textContent = s.nama_tarif + ' (' + formatRp(s.uang_harian) + ')';
            if (Number(st.id_sbu_tarif) === Number(s.id_sbu)) opt.selected = true;
            kotaGroup.appendChild(opt);
        });
        if (kotaGroup.children.length > 0) sel.appendChild(kotaGroup);

        return sel;
    }

    function renderPesertaRows() {
        const utamaId = Number(utamaSel.value || 0);
        const list = [];
        if (utamaId > 0) {
            list.push({ id: utamaId, peran: 'utama' });
        }
        getSelectedPengikutIds().forEach(function (pid) {
            list.push({ id: pid, peran: 'pengikut' });
        });

        costBody.replaceChildren();
        if (list.length === 0) {
            emptyHint.classList.remove('hidden');
            updateGrandTotal();
            return;
        }
        emptyHint.classList.add('hidden');

        list.forEach(function (entry, idx) {
            const pg = pegawaiMap.get(entry.id) || { nama_lengkap: 'Pegawai', nip: '' };
            const st = ensureDefaultState(entry.id, entry.peran);

            const tr = document.createElement('tr');
            tr.dataset.pegawaiId = String(entry.id);
            tr.className = 'align-top transition-opacity';

            // Col 1: Nama & Peran + hidden inputs
            const tdName = document.createElement('td');
            tdName.className = 'px-3 py-2.5';
            const nameDiv = document.createElement('div');
            nameDiv.className = 'font-semibold text-slate-900 dark:text-white';
            nameDiv.textContent = String(pg.nama_lengkap || '-');
            tdName.appendChild(nameDiv);

            const metaDiv = document.createElement('div');
            metaDiv.className = 'mt-0.5 flex flex-wrap items-center gap-1.5';
            const roleBadge = document.createElement('span');
            roleBadge.className = entry.peran === 'utama'
                ? 'rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                : 'rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300';
            roleBadge.textContent = entry.peran === 'utama' ? 'Utama' : 'Pengikut';
            metaDiv.appendChild(roleBadge);
            if (pg.nip) {
                const nipSpan = document.createElement('span');
                nipSpan.className = 'font-mono text-[10px] text-slate-400';
                nipSpan.textContent = String(pg.nip);
                metaDiv.appendChild(nipSpan);
            }
            tdName.appendChild(metaDiv);

            tdName.appendChild(createInput('hidden', 'peserta[' + idx + '][id_pegawai]', entry.id, ''));
            tdName.appendChild(createInput('hidden', 'peserta[' + idx + '][peran]', entry.peran, ''));

            const spdOpt = createInput('text', 'peserta[' + idx + '][nomor_spd_peserta]', st.nomor_spd_peserta || '',
                'mt-1.5 w-full rounded border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[10px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
                { placeholder: 'No. SPD peserta (opsional)' });
            spdOpt.addEventListener('input', function () { st.nomor_spd_peserta = spdOpt.value; });
            tdName.appendChild(spdOpt);
            tr.appendChild(tdName);

            // Col 2: Ikut Biaya checkbox
            const tdIkut = document.createElement('td');
            tdIkut.className = 'px-2 py-2.5 text-center';
            const ikutCb = document.createElement('input');
            ikutCb.type = 'checkbox';
            ikutCb.name = 'peserta[' + idx + '][ikut_biaya]';
            ikutCb.value = '1';
            ikutCb.checked = Number(st.ikut_biaya) === 1;
            ikutCb.className = 'mt-1 h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500';
            ikutCb.addEventListener('change', function () {
                st.ikut_biaya = ikutCb.checked ? 1 : 0;
                updateGrandTotal();
            });
            tdIkut.appendChild(ikutCb);
            tr.appendChild(tdIkut);

            // Col 3: SBU select
            const tdSbu = document.createElement('td');
            tdSbu.className = 'px-2 py-2.5';
            const sbuSel = buildSbuSelect(idx, st);
            tdSbu.appendChild(sbuSel);
            const ketInp = createInput('text', 'peserta[' + idx + '][keterangan]', st.keterangan || '',
                'mt-1.5 w-full rounded border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
                { placeholder: 'Ket. baris (opsional)' });
            ketInp.addEventListener('input', function () { st.keterangan = ketInp.value; });
            tdSbu.appendChild(ketInp);
            tr.appendChild(tdSbu);

            // Col 4: Jumlah Hari
            const tdHari = document.createElement('td');
            tdHari.className = 'px-2 py-2.5';
            const hariInp = createInput('number', 'peserta[' + idx + '][jumlah_hari]', st.jumlah_hari,
                'w-16 rounded-md border border-slate-300 bg-white px-2 py-1 text-center font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 1 });
            hariInp.addEventListener('input', function () { st.jumlah_hari = parseNum(hariInp.value); updateGrandTotal(); });
            tdHari.appendChild(hariInp);
            tr.appendChild(tdHari);

            // Col 5: Jumlah Malam
            const tdMalam = document.createElement('td');
            tdMalam.className = 'px-2 py-2.5';
            const malamInp = createInput('number', 'peserta[' + idx + '][jumlah_malam]', st.jumlah_malam,
                'w-16 rounded-md border border-slate-300 bg-white px-2 py-1 text-center font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 1 });
            malamInp.addEventListener('input', function () { st.jumlah_malam = parseNum(malamInp.value); });
            tdMalam.appendChild(malamInp);
            tr.appendChild(tdMalam);

            // Helper for currency input cells
            function addMoneyCell(field) {
                const td = document.createElement('td');
                td.className = 'px-2 py-2.5';
                const inp = createInput('number', 'peserta[' + idx + '][' + field + ']', Math.round(Number(st[field] || 0)),
                    'w-full rounded-md border border-slate-300 bg-white px-2 py-1 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                    { min: 0, step: 100 });
                inp.addEventListener('input', function () {
                    st[field] = parseNum(inp.value);
                    updateGrandTotal();
                });
                td.appendChild(inp);
                tr.appendChild(td);
                return inp;
            }

            const harianInp = addMoneyCell('uang_harian_satuan');
            const inapInp = addMoneyCell('biaya_penginapan');
            const transInp = addMoneyCell('biaya_transport');
            addMoneyCell('biaya_lain');

            // Auto-fill SBU when dropdown changes (user remains free to override inputs!)
            sbuSel.addEventListener('change', function () {
                const sbuId = Number(sbuSel.value || 0);
                st.id_sbu_tarif = sbuId;
                const sbu = sbuAllMap.get(sbuId);
                if (sbu) {
                    st.uang_harian_satuan = Number(sbu.uang_harian || 0);
                    harianInp.value = String(Math.round(st.uang_harian_satuan));
                    if (sbu.tipe_tarif === 'jaldis_kota') {
                        const nights = Math.max(0, parseNum(st.jumlah_hari) - 1);
                        st.jumlah_malam = nights;
                        malamInp.value = String(nights);
                        st.biaya_penginapan = Number(sbu.uang_penginapan || 0) * nights;
                        st.biaya_transport = Number(sbu.uang_transport || 0);
                        inapInp.value = String(Math.round(st.biaya_penginapan));
                        transInp.value = String(Math.round(st.biaya_transport));
                    }
                    updateGrandTotal();
                }
            });

            // Col 10: Rekening & Bank
            const tdRek = document.createElement('td');
            tdRek.className = 'px-2 py-2.5 space-y-1';
            const rekInp = createInput('text', 'peserta[' + idx + '][no_rekening_snapshot]', st.no_rekening_snapshot || '',
                'w-full rounded border border-slate-300 bg-white px-2 py-1 font-mono text-[11px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'No. Rekening', maxlength: 50 });
            rekInp.addEventListener('input', function () { st.no_rekening_snapshot = rekInp.value; });
            const bankInp = createInput('text', 'peserta[' + idx + '][nama_bank_snapshot]', st.nama_bank_snapshot || '',
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'Nama Bank', maxlength: 80 });
            bankInp.addEventListener('input', function () { st.nama_bank_snapshot = bankInp.value; });
            tdRek.appendChild(rekInp);
            tdRek.appendChild(bankInp);
            tr.appendChild(tdRek);

            // Col 11: Subtotal
            const tdSub = document.createElement('td');
            tdSub.className = 'whitespace-nowrap px-3 py-2.5 text-right font-mono text-xs font-bold text-slate-900 tabular-nums dark:text-white';
            tdSub.dataset.rowSubtotal = '1';
            tr.appendChild(tdSub);

            costBody.appendChild(tr);
        });

        updateGrandTotal();
    }

    function updatePenomoranNote() {
        const opt = penomoranSel.options[penomoranSel.selectedIndex];
        if (!opt || !opt.value) {
            penomoranNote.classList.add('hidden');
            return;
        }
        const usage = Number(opt.dataset.usage || 0);
        if (usage > 0) {
            penomoranNote.textContent = 'Info (non-blokir): Nomor SPT ini sudah digunakan oleh ' + usage + ' perjalanan dinas lain.';
            penomoranNote.classList.remove('hidden');
        } else {
            penomoranNote.classList.add('hidden');
        }
    }

    // Event wiring
    document.querySelectorAll('input[name="jenis_spd"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            pengikutWrap.classList.toggle('hidden', getJenis() !== 'kolektif');
            renderPesertaRows();
        });
    });

    kategoriSel.addEventListener('change', renderPesertaRows);
    utamaSel.addEventListener('change', renderPesertaRows);
    makSel.addEventListener('change', updateGrandTotal);
    statusSel.addEventListener('change', updateGrandTotal);

    document.querySelectorAll('.pengikut-checkbox').forEach(function (cb) {
        cb.addEventListener('change', renderPesertaRows);
    });

    if (pengikutSearch) {
        pengikutSearch.addEventListener('input', function () {
            const q = pengikutSearch.value.trim().toLowerCase();
            document.querySelectorAll('[data-pengikut-item]').forEach(function (label) {
                const hay = label.dataset.pengikutItem || '';
                label.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        });
    }

    penomoranSel.addEventListener('change', function () {
        const opt = penomoranSel.options[penomoranSel.selectedIndex];
        if (opt && opt.value) {
            if (opt.dataset.nomor) nomorSptInput.value = opt.dataset.nomor;
            if (opt.dataset.tanggal) tglSptInput.value = opt.dataset.tanggal;
        }
        updatePenomoranNote();
    });

    sbuKotaSel.addEventListener('change', function () {
        const opt = sbuKotaSel.options[sbuKotaSel.selectedIndex];
        if (opt && opt.value && opt.dataset.kota && tempatTujuanInput.value.trim() === '') {
            tempatTujuanInput.value = opt.dataset.kota;
        }
    });

    btnApplyKotaAll.addEventListener('click', function () {
        const sbuId = Number(sbuKotaSel.value || 0);
        const sbu = sbuAllMap.get(sbuId);
        if (!sbu) return;
        const lama = Math.max(1, computeLamaHari());
        const nights = Math.max(0, lama - 1);
        costBody.querySelectorAll('tr[data-pegawai-id]').forEach(function (tr) {
            const id = Number(tr.dataset.pegawaiId);
            const st = rowState.get(id);
            if (!st || Number(st.ikut_biaya) !== 1) return;
            st.id_sbu_tarif = sbuId;
            st.jumlah_hari = lama;
            st.jumlah_malam = nights;
            st.uang_harian_satuan = Number(sbu.uang_harian || 0);
            st.biaya_penginapan = Number(sbu.uang_penginapan || 0) * nights;
            st.biaya_transport = Number(sbu.uang_transport || 0);
        });
        renderPesertaRows();
    });

    function onDateChange() {
        const days = computeLamaHari();
        if (days > 0) {
            costBody.querySelectorAll('tr[data-pegawai-id]').forEach(function (tr) {
                const st = rowState.get(Number(tr.dataset.pegawaiId));
                if (st && Number(st.jumlah_hari) <= 1 && !boot.isEdit) {
                    st.jumlah_hari = days;
                }
            });
            renderPesertaRows();
        }
    }
    tglBerangkatInput.addEventListener('change', onDateChange);
    tglKembaliInput.addEventListener('change', onDateChange);

    // Seed initial existing MAK/Total metadata for accurate edit-mode pagu warning
    boot.existingMakId = Number(makSel.value || 0);
    boot.existingTotal = 0;
    (boot.existingPeserta || []).forEach(function (p) {
        if (Number(p.ikut_biaya) === 1) {
            boot.existingTotal += (Number(p.jumlah_hari || 0) * Number(p.uang_harian_satuan || 0))
                + Number(p.biaya_penginapan || 0)
                + Number(p.biaya_transport || 0)
                + Number(p.biaya_lain || 0);
        }
    });

    computeLamaHari();
    updatePenomoranNote();
    renderPesertaRows();
});
</script>
