<?php
declare(strict_types=1);

$isEdit = !empty($isEdit);
$isAdmin = !empty($isAdmin);
$trip = is_array($trip ?? null) ? $trip : [];
$settings = is_array($settings ?? null) ? $settings : [];
$arsipList = is_array($arsipList ?? null) ? $arsipList : [];
$docUsageCounts = is_array($docUsageCounts ?? null) ? $docUsageCounts : [];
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
$sptjm = is_array($trip['sptjm'] ?? null) ? $trip['sptjm'] : null;
$formAction = AppUrlHelper::url($isEdit ? '?action=sppd_update' : '?action=sppd_store');

$valJenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
$valKat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
$valSubKat = (string) ($trip['sub_kategori'] ?? '');
$valDoc = (int) ($trip['id_doc'] ?? 0);
$valPenomoran = (int) ($trip['id_penomoran'] ?? 0);
$valNomorSpt = (string) ($trip['nomor_spt'] ?? '');
$valNomorSpd = (string) ($trip['nomor_spd'] ?? '');
$valTglSpt = (string) ($trip['tgl_spt'] ?? $todayWita);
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
$valPjPpk = (int) ($trip['id_pejabat_ppk'] ?? ($settings['id_pejabat_ppk'] ?? 0));
$valPjBendahara = (int) ($trip['id_pejabat_bendahara'] ?? ($settings['id_pejabat_bendahara'] ?? 0));
$valKetLain = (string) ($trip['keterangan_lain'] ?? '');
$valStatus = (string) ($trip['status'] ?? 'draft');
$valMekanisme = (string) ($trip['mekanisme_pembayaran'] ?? '');

$formatInputMoney = static function (float $n): string {
    return number_format((int) round($n), 0, ',', '.');
};

$valSptjmTgl = $sptjm !== null
    ? (string) ($sptjm['tgl_sptjm'] ?? $todayWita)
    : ((string) ($trip['sptjm_tgl'] ?? '') !== '' ? (string) $trip['sptjm_tgl'] : $todayWita);
$valSptjmPenerima = $sptjm !== null
    ? (string) ($sptjm['penerima'] ?? '')
    : (string) ($trip['sptjm_penerima'] ?? '');
$valSptjmUraian = $sptjm !== null
    ? (string) ($sptjm['uraian'] ?? '')
    : (string) ($trip['sptjm_uraian'] ?? '');
$valSptjmPpn = $sptjm !== null ? (float) ($sptjm['ppn'] ?? 0) : (float) ($trip['sptjm_ppn'] ?? 0);
$valSptjmPph = $sptjm !== null ? (float) ($sptjm['pph'] ?? 0) : (float) ($trip['sptjm_pph'] ?? 0);

$selectedPickerVal = '';
if ($valDoc > 0) {
    $selectedPickerVal = 'doc:' . $valDoc;
} elseif ($valPenomoran > 0) {
    $selectedPickerVal = 'pen:' . $valPenomoran;
}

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

$arsipBoot = [];
foreach ($arsipList as $doc) {
    $dId = (int) ($doc['id_doc'] ?? 0);
    $dKat = trim((string) ($doc['kategori'] ?? 'Surat Perintah'));
    $dNomor = trim((string) ($doc['nomor_surat'] ?? ''));
    $dJudul = trim((string) ($doc['judul'] ?? ''));
    $dTgl = trim((string) ($doc['tgl_surat'] ?? ''));
    $dUsage = (int) ($docUsageCounts[$dId] ?? 0);
    $arsipBoot[] = [
        'value' => 'doc:' . $dId,
        'id' => $dId,
        'source' => 'doc',
        'kategori' => $dKat,
        'nomor' => $dNomor,
        'tanggal' => $dTgl,
        'perihal' => $dJudul,
        'usage' => $dUsage,
    ];
}

$penomoranBoot = [];
foreach ($penomoranList as $pn) {
    $pnId = (int) ($pn['id_penomoran'] ?? 0);
    $pnKat = trim((string) ($pn['kategori'] ?? 'Surat Perintah'));
    $pnNomor = trim((string) ($pn['nomor_surat'] ?? ''));
    $pnPerihal = trim((string) ($pn['perihal'] ?? ''));
    $pnTgl = trim((string) ($pn['tanggal'] ?? ''));
    $pnUsage = (int) ($usageCounts[$pnId] ?? 0);
    $penomoranBoot[] = [
        'value' => 'pen:' . $pnId,
        'id' => $pnId,
        'source' => 'pen',
        'kategori' => $pnKat,
        'nomor' => $pnNomor,
        'tanggal' => $pnTgl,
        'perihal' => $pnPerihal,
        'usage' => $pnUsage,
    ];
}

$makMetaMap = [];
foreach ($makList as $m) {
    $mid = (int) $m['id_mak'];
    $kodeSub = strtoupper(trim((string) ($m['kode_subkomponen'] ?? '')));
    $uraianSub = trim((string) ($m['uraian_subkomponen'] ?? ''));
    $subSuggested = $kodeSub !== ''
        ? ($uraianSub !== '' ? "Sub {$kodeSub} — {$uraianSub}" : "Sub {$kodeSub}")
        : '';
    $makMetaMap[$mid] = [
        'id_mak' => $mid,
        'kode_akun' => (string) ($m['kode_akun'] ?? ''),
        'uraian' => (string) ($m['uraian'] ?? ''),
        'kode_subkomponen' => $kodeSub,
        'uraian_subkomponen' => $uraianSub,
        'sub_suggested' => $subSuggested,
    ];
}

$bootPayload = [
    'isEdit' => $isEdit,
    'isLocked' => $isLocked,
    'existingId' => (int) ($trip['id_sppd'] ?? 0),
    'existingStatus' => $valStatus,
    'existingMakId' => $valMak,
    'existingTotal' => (float) ($trip['total_biaya'] ?? 0),
    'selectedPickerVal' => $selectedPickerVal,
    'initialPengikutIds' => array_values($pengikutIds),
    'kategoriLabels' => SPPD_KATEGORI_LABELS,
    'jenisLabels' => SPPD_JENIS_LABELS,
    'statusLabels' => SppdModel::STATUS_LABELS,
    'arsipList' => $arsipBoot,
    'penomoranList' => $penomoranBoot,
    'makMeta' => $makMetaMap,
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
        'tgl_uang_harian' => (string) ($p['tgl_uang_harian'] ?? ''),
        'penginapan_satuan' => (float) ($p['penginapan_satuan'] ?? 0),
        'biaya_penginapan' => (float) ($p['biaya_penginapan'] ?? 0),
        'tgl_penginapan' => (string) ($p['tgl_penginapan'] ?? ''),
        'biaya_transport' => (float) ($p['biaya_transport'] ?? 0),
        'transport_rincian' => is_array($p['transport_rincian'] ?? null) ? array_values(array_map(static fn (array $leg): array => [
            'rute' => (string) ($leg['rute'] ?? ''),
            'tanggal' => (string) ($leg['tanggal'] ?? ''),
            'nominal' => (float) ($leg['nominal'] ?? 0),
        ], $p['transport_rincian'])) : [],
        'biaya_lain' => (float) ($p['biaya_lain'] ?? 0),
        'no_rekening_snapshot' => (string) ($p['no_rekening_snapshot'] ?? ''),
        'nama_bank_snapshot' => (string) ($p['nama_bank_snapshot'] ?? ''),
        'keterangan' => (string) ($p['keterangan'] ?? ''),
    ], $existingPeserta),
];
$bootJson = json_encode($bootPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

$wizardSteps = [
    1 => ['title' => 'Surat Perintah & Klasifikasi', 'short' => 'Sprin'],
    2 => ['title' => 'Jadwal, Rute & Anggaran', 'short' => 'Jadwal & Rute'],
    3 => ['title' => 'Peserta & Tabel Biaya', 'short' => 'Peserta & Biaya'],
    4 => ['title' => 'SPTJM & Ringkasan', 'short' => 'SPTJM & Cek'],
];
?>
<form id="sppdUnifiedForm" action="<?= SecurityHelper::e($formAction) ?>" method="POST" novalidate class="space-y-5">
    <?= CsrfHelper::field() ?>
    <input type="hidden" id="sppd_peserta_json" name="peserta_json" value="">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id_sppd" value="<?= (int) $trip['id_sppd'] ?>">
    <?php endif; ?>

    <!-- Breadcrumbs & Header Bar -->
    <div class="flex flex-col gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=keuangan_dashboard')) ?>"
                   class="hover:text-amber-700 dark:hover:text-amber-400">
                    Keuangan (E-SPPD)
                </a>
                <span aria-hidden="true">/</span>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_list')) ?>"
                   class="hover:text-amber-700 dark:hover:text-amber-400">
                    Daftar Perjalanan Dinas
                </a>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-slate-900 dark:text-slate-100" aria-current="page">
                    <?= $isEdit ? 'Edit Perjalanan Dinas' : 'Buat Perjalanan Dinas' ?>
                    <?php if ($isEdit && $valNomorSpt !== ''): ?>
                        <span class="font-mono text-[11px] font-bold text-amber-700 dark:text-amber-400">
                            (<?= SecurityHelper::e($valNomorSpt) ?>)
                        </span>
                    <?php endif; ?>
                </span>
            </nav>
            <h2 class="mt-0.5 text-base font-bold text-slate-900 dark:text-white">
                <?= $isEdit ? 'Edit Perjalanan Dinas' : 'Buat Perjalanan Dinas (E-SPPD)' ?>
            </h2>
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url($isEdit ? '?page=sppd_detail&id=' . (int) $trip['id_sppd'] : '?page=sppd_list')) ?>"
           class="btn-secondary shrink-0">
            &larr; Kembali
        </a>
    </div>

    <?php if ($isEdit && $isLocked && $isAdmin): ?>
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <div class="font-bold">
                Perjalanan Terkunci SPTJM<?= $sptjm !== null ? ' (' . SecurityHelper::e((string) ($sptjm['nomor_sptjm'] ?? '')) . ')' : '' ?> &mdash; Mode Override Administrator
            </div>
            <p class="mt-1">Mengubah perjalanan ini tidak akan mengubah atau mendaur ulang nomor SPTJM resmi yang sudah terbit.</p>
            <label class="mt-2.5 inline-flex cursor-pointer items-center gap-2 font-semibold">
                <input type="checkbox" id="adminOverrideCheckbox" name="admin_override" value="1" required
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

    <!-- Stepper Wizard Bar -->
    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div role="tablist" aria-label="Tahapan Formulir Perjalanan Dinas" class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($wizardSteps as $sNum => $sMeta): ?>
                <?php $isInitialActive = ($sNum === 1); ?>
                <button type="button"
                        role="tab"
                        id="wizard-tab-<?= $sNum ?>"
                        data-wizard-tab="<?= $sNum ?>"
                        aria-controls="wizard-panel-<?= $sNum ?>"
                        aria-selected="<?= $isInitialActive ? 'true' : 'false' ?>"
                        <?= $isInitialActive ? 'aria-current="step"' : '' ?>
                        tabindex="<?= $isInitialActive ? '0' : '-1' ?>"
                        class="flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus:ring-2 focus:ring-amber-500/40 <?= $isInitialActive
                            ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-500/20 text-amber-900 dark:border-amber-500 dark:bg-amber-500/15 dark:text-amber-200'
                            : 'border-slate-200 bg-slate-50/70 text-slate-600 hover:border-slate-300 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400 dark:hover:border-slate-700' ?>">
                    <span data-step-badge="<?= $sNum ?>"
                          class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full font-mono text-xs font-bold transition <?= $isInitialActive
                              ? 'bg-amber-600 text-white'
                              : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' ?>">
                        <?= $sNum ?>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[10px] font-bold uppercase tracking-wider opacity-75">Langkah <?= $sNum ?></span>
                        <span class="block truncate text-xs font-bold"><?= SecurityHelper::e($sMeta['title']) ?></span>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ============================================================
         STEP 1: Surat Perintah (SPRIN) & Klasifikasi
         ============================================================ -->
    <div id="wizard-panel-1" role="tabpanel" aria-labelledby="wizard-tab-1" data-wizard-panel="1" class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">1. Surat Perintah (SPRIN) &amp; Klasifikasi Perjalanan</h3>
            </div>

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
                                    <div class="text-[10px] font-normal text-slate-500 dark:text-slate-400">
                                        <?= $jKey === 'mandiri' ? '1 Utama + 0..N Pengikut (Visum/org)' : 'Utama + pengikut' ?>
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
                            Status Perjalanan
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

            <div id="statusSelesaiNote"
                 class="<?= ($valStatus === 'selesai' && !$isLocked) ? 'flex' : 'hidden' ?> mt-4 items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    <strong>Perhatian (Non-Blokir):</strong> Menyimpan dengan status <strong>Selesai</strong> akan otomatis menerbitkan nomor resmi SPTJM <span class="font-mono font-semibold">KU.006/{URUT}/{BULAN}/{UNIT}-{TAHUN}</span> dan langsung mengunci perjalanan ini bagi role Keuangan.
                </span>
            </div>

            <!-- SPRIN Modal Picker Card (NO dropdown!) -->
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <input type="hidden" name="id_doc" id="sppd_id_doc" value="<?= $valDoc > 0 ? $valDoc : '' ?>">
                <input type="hidden" name="id_penomoran" id="sppd_id_penomoran" value="<?= $valPenomoran > 0 ? $valPenomoran : '' ?>">
                <input type="hidden" id="sppd_selected_surat_key" value="<?= SecurityHelper::e($selectedPickerVal) ?>">

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">
                        Pilih Surat Perintah (SPRIN)
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="suratSourceBadge"
                              class="rounded-full border border-slate-300 bg-white px-2.5 py-0.5 text-[10px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <?= $valDoc > 0 ? 'Sumber: Arsip Surat' : ($valPenomoran > 0 ? 'Sumber: Penomoran Surat' : 'Sumber: Input Manual') ?>
                        </span>
                        <span id="suratFilterCount" class="font-mono text-[10px] text-slate-500 dark:text-slate-400">
                            <?= count($arsipBoot) + count($penomoranBoot) ?> SPRIN tersedia
                        </span>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2.5">
                    <div id="selectedSprinSummary"
                         class="min-w-[240px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        <div id="selectedSprinNomor" class="font-mono font-bold text-slate-900 dark:text-white">
                            <?= $valDoc > 0 || $valPenomoran > 0 ? SecurityHelper::e($valNomorSpt !== '' ? $valNomorSpt : 'SPRIN Terhubung') : 'Belum memilih SPRIN (Mode Input Manual)' ?>
                        </div>
                        <div id="selectedSprinMeta" class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                            <?= $valDoc > 0 || $valPenomoran > 0 ? SecurityHelper::e($valMaksud !== '' ? $valMaksud : 'Tautan surat tersimpan.') : 'Klik tombol "Pilih SPRIN" untuk mencari dan memilih dari modal.' ?>
                        </div>
                    </div>
                    <button type="button" id="btnOpenSprinPicker"
                            class="btn-role shrink-0 px-4 py-2.5 text-xs font-bold">
                        Pilih SPRIN...
                    </button>
                    <button type="button" id="btnClearSprinPicker"
                            class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Input Manual
                    </button>
                </div>
                <p id="suratUsageNote" class="mt-1.5 hidden text-[11px] font-medium text-amber-700 dark:text-amber-400"></p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label for="sppd_nomor_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nomor Sprin / SPT <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="sppd_nomor_spt" name="nomor_spt" required maxlength="120"
                           value="<?= SecurityHelper::e($valNomorSpt) ?>"
                           placeholder="Mis. SPRIN-12/KP.01/IV/SARKDI-2026"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_tgl_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Sprin / SPT <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="sppd_tgl_spt" name="tgl_spt" required value="<?= SecurityHelper::e($valTglSpt) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_nomor_spd" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nomor SPD <span class="font-normal text-slate-400">(Opsional)</span>
                    </label>
                    <input type="text" id="sppd_nomor_spd" name="nomor_spd" maxlength="120"
                           value="<?= SecurityHelper::e($valNomorSpd) ?>"
                           placeholder="Default mengikuti No. Sprin"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div class="md:col-span-2 lg:col-span-4">
                    <label for="sppd_sub_kategori" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Sub Kategori Laporan <span class="font-normal text-slate-400">(Otomatis dari MAK atau isi manual: Sub A, Sub B, Sub C)</span>
                    </label>
                    <input type="text" id="sppd_sub_kategori" name="sub_kategori" maxlength="150"
                           value="<?= SecurityHelper::e($valSubKat) ?>"
                           placeholder="Mis. Sub A — Penyelenggaraan Operasi SAR"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div class="md:col-span-2 lg:col-span-4">
                    <label for="sppd_maksud" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Maksud Perjalanan Dinas <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="sppd_maksud" name="maksud_perjalanan" rows="3" required
                              placeholder="Jelaskan maksud pelaksanaan tugas perjalanan dinas..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($valMaksud) ?></textarea>
                </div>
            </div>
        </section>

        <!-- Step 1 Footer Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <span class="text-xs font-medium text-slate-400">Langkah awal</span>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Langkah 1 dari 4</span>
                <div class="hidden h-1.5 w-24 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700 sm:block">
                    <div class="h-full w-1/4 rounded-full bg-amber-600"></div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($isEdit): ?>
                    <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                        Simpan Cepat
                    </button>
                <?php endif; ?>
                <button type="button" data-wizard-next="2" class="btn-role px-5 py-2 text-xs font-bold">
                    Lanjut &rarr;
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         STEP 2: Jadwal, Rute & Anggaran
         ============================================================ -->
    <div id="wizard-panel-2" role="tabpanel" aria-labelledby="wizard-tab-2" data-wizard-panel="2" hidden class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">2. Jadwal, Rute, Akun/MAK &amp; Pejabat Penandatangan</h3>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="sppd_tgl_berangkat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Berangkat <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="sppd_tgl_berangkat" name="tgl_berangkat" required value="<?= SecurityHelper::e($valTglBerangkat) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_tgl_kembali" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Kembali <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="sppd_tgl_kembali" name="tgl_kembali" required value="<?= SecurityHelper::e($valTglKembali) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_alat_angkutan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alat Angkutan</label>
                    <input type="text" id="sppd_alat_angkutan" name="alat_angkutan" maxlength="120" value="<?= SecurityHelper::e($valAlat) ?>"
                           placeholder="Pesawat / Kendaraan Darat / RIB"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_tempat_berangkat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Berangkat</label>
                    <input type="text" id="sppd_tempat_berangkat" name="tempat_berangkat" maxlength="120" value="<?= SecurityHelper::e($valTempatBerangkat) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_id_sbu_kota" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Referensi SBU Kota <span class="font-normal text-slate-400">(Auto-fill)</span>
                    </label>
                    <select id="sppd_id_sbu_kota" name="id_sbu_kota"
                            data-modal-picker="1"
                            data-picker-title="Pilih Referensi SBU Kota"
                            data-picker-placeholder="Cari kota atau provinsi..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Kota SBU (Opsional) --</option>
                        <?php foreach ($sbuKotaList as $sk): ?>
                            <option value="<?= (int) $sk['id_sbu'] ?>"
                                    data-kota="<?= SecurityHelper::e((string) ($sk['kota_tujuan'] ?? '')) ?>"
                                    data-badge="<?= SecurityHelper::e((string) ($sk['provinsi'] ?? '')) ?>"
                                    data-sublabel="UH Rp <?= SecurityHelper::e(number_format((float) $sk['uang_harian'], 0, ',', '.')) ?> · Inap Rp <?= SecurityHelper::e(number_format((float) $sk['uang_penginapan'], 0, ',', '.')) ?> · Trans Rp <?= SecurityHelper::e(number_format((float) $sk['uang_transport'], 0, ',', '.')) ?>"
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
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div class="md:col-span-2">
                    <label for="sppd_id_mak" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Akun / MAK Beban Anggaran
                    </label>
                    <select id="sppd_id_mak" name="id_mak"
                            data-modal-picker="1"
                            data-picker-title="Pilih Akun / MAK Beban Anggaran"
                            data-picker-placeholder="Cari kode akun, sub komponen, atau uraian..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Akun / MAK (Opsional) --</option>
                        <?php foreach ($makList as $m): ?>
                            <?php
                            $mid = (int) $m['id_mak'];
                            $subInfo = $makMetaMap[$mid]['sub_suggested'] ?? '';
                            ?>
                            <option value="<?= $mid ?>"
                                    data-badge="TA <?= (int) $m['tahun_anggaran'] ?>"
                                    data-sublabel="<?= SecurityHelper::e(($subInfo !== '' ? $subInfo . ' · ' : '') . 'Pagu Rp ' . number_format((float) ($m['pagu_anggaran'] ?? 0), 0, ',', '.')) ?>"
                                    <?= $valMak === $mid ? 'selected' : '' ?>>
                                <?= SecurityHelper::e((string) $m['kode_akun'] . ' — ' . (string) $m['uraian']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sppd_pj_ppk" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Pejabat Pembuat Komitmen (PPK)
                    </label>
                    <select id="sppd_pj_ppk" name="id_pejabat_ppk"
                            data-picker-title="Pilih Pejabat Pembuat Komitmen (PPK)"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih PPK --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <?php
                            $pjNama = (string) ($pj['nama_lengkap'] ?? '');
                            $pjJabAsli = trim((string) ($pj['jabatan'] ?? ''));
                            $pjJabKeu = trim((string) ($pj['jabatan_pengelola_keuangan'] ?? ''));
                            $pjOptLabel = $pjJabKeu !== ''
                                ? ($pjNama . ' — ' . $pjJabKeu . ($pjJabAsli !== '' ? ' (' . $pjJabAsli . ')' : ''))
                                : ($pjNama . ($pjJabAsli !== '' ? ' (' . $pjJabAsli . ')' : ''));
                            ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>"
                                    <?= $pjJabKeu !== '' ? 'data-badge="' . SecurityHelper::e($pjJabKeu) . '"' : '' ?>
                                    data-sublabel="<?= SecurityHelper::e($pjJabAsli) ?>"
                                    <?= $valPjPpk === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                                <?= SecurityHelper::e($pjOptLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sppd_pj_bendahara" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Bendahara Pengeluaran
                    </label>
                    <select id="sppd_pj_bendahara" name="id_pejabat_bendahara"
                            data-picker-title="Pilih Bendahara Pengeluaran"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Bendahara --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <?php
                            $pjNama = (string) ($pj['nama_lengkap'] ?? '');
                            $pjJabAsli = trim((string) ($pj['jabatan'] ?? ''));
                            $pjJabKeu = trim((string) ($pj['jabatan_pengelola_keuangan'] ?? ''));
                            $pjOptLabel = $pjJabKeu !== ''
                                ? ($pjNama . ' — ' . $pjJabKeu . ($pjJabAsli !== '' ? ' (' . $pjJabAsli . ')' : ''))
                                : ($pjNama . ($pjJabAsli !== '' ? ' (' . $pjJabAsli . ')' : ''));
                            ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>"
                                    <?= $pjJabKeu !== '' ? 'data-badge="' . SecurityHelper::e($pjJabKeu) . '"' : '' ?>
                                    data-sublabel="<?= SecurityHelper::e($pjJabAsli) ?>"
                                    <?= $valPjBendahara === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                                <?= SecurityHelper::e($pjOptLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label for="sppd_keterangan_lain" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Lain-lain</label>
                    <input type="text" id="sppd_keterangan_lain" name="keterangan_lain" value="<?= SecurityHelper::e($valKetLain) ?>"
                           placeholder="Catatan tambahan untuk dokumen SPD (opsional)"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_mekanisme" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Mekanisme Pembayaran
                    </label>
                    <select id="sppd_mekanisme" name="mekanisme_pembayaran" data-modal-picker="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Belum Ditentukan --</option>
                        <?php foreach (SPPD_MEKANISME_LABELS as $mKey => $mLabel): ?>
                            <option value="<?= SecurityHelper::e($mKey) ?>" <?= $valMekanisme === $mKey ? 'selected' : '' ?>>
                                <?= SecurityHelper::e($mLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <!-- Step 2 Footer Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <button type="button" data-wizard-prev="1"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                &larr; Sebelumnya
            </button>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Langkah 2 dari 4</span>
                <div class="hidden h-1.5 w-24 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700 sm:block">
                    <div class="h-full w-2/4 rounded-full bg-amber-600"></div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($isEdit): ?>
                    <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                        Simpan Cepat
                    </button>
                <?php endif; ?>
                <button type="button" data-wizard-next="3" class="btn-role px-5 py-2 text-xs font-bold">
                    Lanjut &rarr;
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         STEP 3: Peserta & Tabel Rincian Biaya (Excel Pasteable)
         ============================================================ -->
    <div id="wizard-panel-3" role="tabpanel" aria-labelledby="wizard-tab-3" data-wizard-panel="3" hidden class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">3A. Pilih Pegawai Peserta</h3>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <label for="sppd_pegawai_utama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Pegawai Utama <span class="text-rose-500">*</span>
                    </label>
                    <select id="sppd_pegawai_utama" required
                            data-modal-picker="1"
                            data-picker-title="Pilih Pegawai Utama"
                            data-picker-placeholder="Cari nama, NIP, atau jabatan..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih 1 Pegawai Utama --</option>
                        <?php foreach ($pegawaiList as $pg): ?>
                            <option value="<?= (int) $pg['id_pegawai'] ?>"
                                    data-badge="<?= SecurityHelper::e((string) ($pg['pangkat_golongan'] ?? '')) ?>"
                                    data-sublabel="<?= SecurityHelper::e(trim((string) ($pg['nip'] ?? '') . ' · ' . (string) ($pg['jabatan'] ?? ''))) ?>"
                                    <?= $utamaId === (int) $pg['id_pegawai'] ? 'selected' : '' ?>>
                                <?= SecurityHelper::e((string) $pg['nama_lengkap'] . (!empty($pg['nip']) ? ' (' . (string) $pg['nip'] . ')' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="lg:col-span-7">
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Pegawai Pengikut (<span id="pengikutSelectedCount" class="font-mono font-bold">0</span> terpilih)
                        </span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="btnOpenSmartImportPegawai"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200">
                                Smart Import / Paste Pegawai
                            </button>
                            <button type="button" id="btnOpenPengikutModal"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                                + Pilih Pengikut (Modal)
                            </button>
                            <button type="button" id="btnClearPengikut"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                Kosongkan
                            </button>
                        </div>
                    </div>
                    <div id="pengikutChipsWrap"
                         class="flex max-h-32 min-h-[54px] flex-wrap items-center gap-1.5 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-2.5 dark:border-slate-700 dark:bg-slate-800/40"></div>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-3 flex flex-col gap-3 border-b border-slate-100 pb-3 dark:border-slate-800 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">3B. Tabel Rincian Biaya</h3>
                    <span id="pesertaTableCountBadge"
                          class="rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-600 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">0 peserta</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="btnOpenExcelPaste"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200">
                        Tempel dari Excel
                    </button>
                    <button type="button" id="btnApplySbuKotaAll"
                            class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-500/35 dark:bg-sky-500/15 dark:text-sky-300">
                        Terapkan SBU Kota ke Semua
                    </button>
                </div>
            </div>

            <!-- Banner Operasi SAR -->
            <div id="opsSarOnlyUhBanner"
                 class="<?= $valKat === 'operasi_sar' ? 'flex' : 'hidden' ?> mb-3 items-start gap-2.5 rounded-xl border border-orange-300 bg-orange-50 px-3.5 py-2.5 text-xs text-orange-900 dark:border-orange-500/40 dark:bg-orange-500/10 dark:text-orange-200">
                <span class="font-bold">Mode Operasi SAR:</span>
                <span>Hanya <strong>Uang Harian</strong> yang dibayarkan. Kolom Penginapan, Transportasi, dan Biaya Lain otomatis disembunyikan &amp; bernilai Rp 0 di server.</span>
            </div>

            <div id="pesertaTableWrap" class="hidden max-h-[65vh] overflow-auto rounded-xl border border-slate-300 dark:border-slate-700">
                <table id="pesertaExcelTable" class="min-w-full border-collapse text-xs">
                    <thead id="pesertaExcelHead" class="sticky top-0 z-10 bg-slate-100 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300"></thead>
                    <tbody id="pesertaCostList" class="divide-y divide-slate-200 bg-white dark:divide-slate-700 dark:bg-slate-900"></tbody>
                </table>
            </div>

            <div id="pesertaEmptyHint" class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Pilih Pegawai Utama di atas untuk menampilkan tabel rincian biaya siap tempel dari Excel.
            </div>

            <p id="excelPasteHint" class="mt-2 text-[11px] text-slate-500 dark:text-slate-400"></p>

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

        <!-- Step 3 Footer Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <button type="button" data-wizard-prev="2"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                &larr; Sebelumnya
            </button>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Langkah 3 dari 4</span>
                <div class="hidden h-1.5 w-24 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700 sm:block">
                    <div class="h-full w-3/4 rounded-full bg-amber-600"></div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($isEdit): ?>
                    <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                        Simpan Cepat
                    </button>
                <?php endif; ?>
                <button type="button" data-wizard-next="4" class="btn-role px-5 py-2 text-xs font-bold">
                    Lanjut &rarr;
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         STEP 4: SPTJM & Ringkasan
         ============================================================ -->
    <div id="wizard-panel-4" role="tabpanel" aria-labelledby="wizard-tab-4" data-wizard-panel="4" hidden class="space-y-4">
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 xl:col-span-5">
                <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">4A. Draf SPTJM</h3>
                        <?php if ($sptjm !== null): ?>
                            <span class="rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 font-mono text-[10px] font-bold text-emerald-800 dark:border-emerald-500/35 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <?= SecurityHelper::e((string) ($sptjm['nomor_sptjm'] ?? '')) ?>
                            </span>
                        <?php else: ?>
                            <span class="rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-300">
                                Pratinjau Draft
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Otomatis terbit saat status ditetapkan <strong>Selesai</strong>. Bruto = total biaya.
                    </p>
                </div>

                <?php if ($isLocked && $sptjm !== null): ?>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-xs text-amber-900 dark:border-amber-500/35 dark:bg-amber-500/10 dark:text-amber-200">
                        <div class="font-bold">SPTJM Resmi Sudah Terbit</div>
                        <p class="mt-1">
                            Nomor dan nominal bruto terkunci. Untuk memperbarui penerima, uraian, atau PPN/PPh pada SPTJM yang sudah terbit, gunakan panel Override Administrator di halaman Detail SPPD.
                        </p>
                        <dl class="mt-3 space-y-1 border-t border-amber-200/70 pt-2 text-[11px] dark:border-amber-500/25">
                            <div class="flex justify-between gap-2"><dt class="opacity-75">Tanggal SPTJM</dt><dd class="font-mono font-semibold"><?= SecurityHelper::e(DateHelper::formatIndo($valSptjmTgl)) ?></dd></div>
                            <div class="flex justify-between gap-2"><dt class="opacity-75">Penerima</dt><dd class="text-right font-semibold"><?= SecurityHelper::e($valSptjmPenerima) ?></dd></div>
                            <div class="flex justify-between gap-2"><dt class="opacity-75">PPN / PPh</dt><dd class="font-mono tabular-nums">Rp <?= SecurityHelper::e(number_format($valSptjmPpn, 0, ',', '.')) ?> / Rp <?= SecurityHelper::e(number_format($valSptjmPph, 0, ',', '.')) ?></dd></div>
                        </dl>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <div>
                            <label for="sppd_sptjm_tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal SPTJM</label>
                            <input type="date" id="sppd_sptjm_tgl" name="sptjm_tgl" value="<?= SecurityHelper::e($valSptjmTgl) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="sppd_sptjm_penerima" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Penerima <span class="font-normal text-slate-400">(Auto-default)</span>
                            </label>
                            <input type="text" id="sppd_sptjm_penerima" name="sptjm_penerima" maxlength="255"
                                   value="<?= SecurityHelper::e($valSptjmPenerima) ?>"
                                   placeholder="Otomatis: Nama Utama dkk (N orang)"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="sppd_sptjm_uraian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Uraian Pembayaran <span class="font-normal text-slate-400">(Auto-default)</span>
                            </label>
                            <textarea id="sppd_sptjm_uraian" name="sptjm_uraian" rows="3"
                                      placeholder="Otomatis dari kategori, maksud perjalanan, dan nomor SPT"
                                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($valSptjmUraian) ?></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="sppd_sptjm_ppn" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPN (Flat Rp)</label>
                                <input type="text" id="sppd_sptjm_ppn" inputmode="numeric" data-money-input="1" autocomplete="off"
                                       value="<?= SecurityHelper::e($formatInputMoney($valSptjmPpn)) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <input type="hidden" id="sppd_sptjm_ppn_raw" name="sptjm_ppn" value="<?= (int) round($valSptjmPpn) ?>">
                            </div>
                            <div>
                                <label for="sppd_sptjm_pph" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPh (Flat Rp)</label>
                                <input type="text" id="sppd_sptjm_pph" inputmode="numeric" data-money-input="1" autocomplete="off"
                                       value="<?= SecurityHelper::e($formatInputMoney($valSptjmPph)) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <input type="hidden" id="sppd_sptjm_pph_raw" name="sptjm_pph" value="<?= (int) round($valSptjmPph) ?>">
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 xl:col-span-7">
                <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">4B. Ringkasan Perjalanan Dinas</h3>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-bold text-slate-800 dark:text-slate-100">1. Surat Perintah &amp; Klasifikasi</span>
                            <button type="button" data-wizard-jump="1" class="text-[11px] font-bold text-amber-700 hover:underline dark:text-amber-400">Ubah</button>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-1.5 sm:grid-cols-2">
                            <div><dt class="text-slate-500 dark:text-slate-400">Jenis / Kategori</dt><dd id="sumJenisKat" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Sub Kategori Laporan</dt><dd id="sumSubKat" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Status</dt><dd id="sumStatus" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Nomor &amp; Tgl Sprin</dt><dd id="sumNomorTglSpt" class="font-mono font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div class="sm:col-span-2"><dt class="text-slate-500 dark:text-slate-400">Sumber Surat</dt><dd id="sumSumberSurat" class="font-semibold text-slate-700 dark:text-slate-200">-</dd></div>
                            <div class="sm:col-span-2"><dt class="text-slate-500 dark:text-slate-400">Maksud Perjalanan</dt><dd id="sumMaksud" class="text-slate-800 dark:text-slate-200">-</dd></div>
                        </dl>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-bold text-slate-800 dark:text-slate-100">2. Jadwal, Rute &amp; Anggaran</span>
                            <button type="button" data-wizard-jump="2" class="text-[11px] font-bold text-amber-700 hover:underline dark:text-amber-400">Ubah</button>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-1.5 sm:grid-cols-2">
                            <div><dt class="text-slate-500 dark:text-slate-400">Jadwal &amp; Lama Hari</dt><dd id="sumJadwal" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Rute &amp; Angkutan</dt><dd id="sumRute" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div class="sm:col-span-2"><dt class="text-slate-500 dark:text-slate-400">Akun / MAK</dt><dd id="sumMak" class="font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">PPK</dt><dd id="sumPpk" class="text-slate-800 dark:text-slate-200">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Bendahara</dt><dd id="sumBendahara" class="text-slate-800 dark:text-slate-200">-</dd></div>
                        </dl>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-bold text-slate-800 dark:text-slate-100">3. Peserta &amp; Biaya</span>
                            <button type="button" data-wizard-jump="3" class="text-[11px] font-bold text-amber-700 hover:underline dark:text-amber-400">Ubah</button>
                        </div>
                        <div id="sumPesertaCount" class="mb-2 font-semibold text-slate-700 dark:text-slate-200">-</div>
                        <ul id="sumPesertaList" class="max-h-72 overflow-y-auto pr-1 divide-y divide-slate-200/80 dark:divide-slate-700/80"></ul>
                        <div class="mt-3 flex flex-col gap-1 border-t border-slate-200 pt-3 dark:border-slate-700 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">Estimasi Bruto SPTJM / Terbilang</div>
                                <div id="sumTerbilang" class="italic text-slate-700 dark:text-slate-300">Nol rupiah</div>
                                <div id="sumPajakInfo" class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">PPN: Rp 0 &middot; PPh: Rp 0</div>
                            </div>
                            <div id="sumGrandTotal" class="font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white">Rp 0</div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <button type="button" data-wizard-prev="3"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                &larr; Sebelumnya
            </button>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Langkah 4 dari 4</span>
                <div class="hidden h-1.5 w-24 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700 sm:block">
                    <div class="h-full w-full rounded-full bg-emerald-600"></div>
                </div>
            </div>
            <button type="submit" class="btn-role px-6 py-2.5 text-xs font-bold">
                <?= $isEdit ? 'Simpan Perubahan Perjalanan' : 'Simpan Perjalanan Dinas' ?>
            </button>
        </div>
    </div>
</form>

<!-- Modal: Paste Massal dari Excel -->
<dialog id="modalExcelPaste"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="mb-3 flex items-start justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Tempel Data Rincian Biaya dari Excel</h3>
            <button type="button" data-close-modal="modalExcelPaste" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">×</button>
        </div>
        <div id="excelPasteOrderDesc" class="mb-3 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 font-mono text-[11px] text-sky-900 dark:border-sky-500/35 dark:bg-sky-500/10 dark:text-sky-200"></div>
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <label for="excelPasteStartCol" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Kolom Awal:</label>
            <select id="excelPasteStartCol"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></select>
        </div>
        <textarea id="excelPasteTextarea" rows="8"
                  placeholder="Contoh (dipisah Tab dari Excel, atau 1 kolom vertikal 100 baris):&#10;530000&#10;430000&#10;1000000"
                  class="w-full rounded-xl border border-slate-300 bg-white p-3 font-mono text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" data-close-modal="modalExcelPaste"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="button" id="btnApplyExcelPaste" class="btn-role px-4 py-2 text-xs font-bold">Terapkan ke Tabel</button>
        </div>
    </div>
</dialog>

<!-- Modal: Smart Import / Paste Daftar Pegawai -->
<dialog id="modalSmartImportPegawai"
        class="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex max-h-[88vh] flex-col p-6">
        <div class="mb-3 flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Smart Import / Paste Daftar Pegawai</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Cocokkan otomatis berdasarkan <strong>NIP</strong> (unik), <strong>No. Rekening</strong> (unik), atau <strong>Nama</strong> sesuai urutan baris yang ditempel.
                </p>
            </div>
            <button type="button" data-close-modal="modalSmartImportPegawai" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">×</button>
        </div>

        <textarea id="smartImportTextarea" rows="6"
                  placeholder="Tempel daftar NIP, No. Rekening, atau Nama Pegawai dari Excel (1 baris = 1 pegawai)..."
                  class="w-full rounded-xl border border-slate-300 bg-white p-3 font-mono text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-4">
                <span class="font-semibold text-slate-700 dark:text-slate-300">Mode Import:</span>
                <label class="inline-flex cursor-pointer items-center gap-1.5">
                    <input type="radio" name="smart_import_mode" value="replace" class="text-amber-600 focus:ring-amber-500">
                    <span>Ganti seluruh daftar (ikuti persis urutan paste)</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1.5">
                    <input type="radio" name="smart_import_mode" value="append" class="text-amber-600 focus:ring-amber-500">
                    <span>Tambahkan ke daftar saat ini</span>
                </label>
            </div>
            <button type="button" id="btnSmartImportToggleFilter"
                    class="hidden rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Hanya Perlu Cek
            </button>
        </div>

        <div id="smartImportSummary" class="mt-3 hidden flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800/50"></div>
        <div id="smartImportReadyBanner" class="mt-2 hidden rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 dark:border-emerald-500/35 dark:bg-emerald-500/15 dark:text-emerald-200"></div>

        <div id="smartImportPreviewWrap" class="mt-3 hidden max-h-[38vh] overflow-auto rounded-xl border border-slate-200 dark:border-slate-700">
            <table class="min-w-full border-collapse text-xs no-zebra">
                <thead class="sticky top-0 z-10 bg-slate-100 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr>
                        <th class="w-10 border border-slate-200 px-2 py-2 text-center dark:border-slate-700">No</th>
                        <th class="min-w-[160px] border border-slate-200 px-2.5 py-2 text-left dark:border-slate-700">Data Paste</th>
                        <th class="w-36 border border-slate-200 px-2 py-2 text-left dark:border-slate-700">Status</th>
                        <th class="min-w-[260px] border border-slate-200 px-2.5 py-2 text-left dark:border-slate-700">Pegawai Terpilih</th>
                    </tr>
                </thead>
                <tbody id="smartImportPreviewBody" class="divide-y divide-slate-200 bg-white dark:divide-slate-700 dark:bg-slate-900"></tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
            <button type="button" data-close-modal="modalSmartImportPegawai"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="button" id="btnApplySmartImport" disabled class="btn-role px-4 py-2 text-xs font-bold">Masukkan 0 Pegawai</button>
        </div>
    </div>
</dialog>

<!-- Modal: Detail Peserta & Multi-Rute Transportasi -->
<dialog id="modalPesertaDetail"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h3 id="mpdTitle" class="text-base font-bold text-slate-900 dark:text-white">Detail Peserta</h3>
                <p id="mpdSubtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" data-close-modal="modalPesertaDetail" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">×</button>
        </div>
        <div class="space-y-4 text-xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="mpd_nomor_spd" class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">No. SPD Peserta (Opsional)</label>
                    <input type="text" id="mpd_nomor_spd" maxlength="120" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="mpd_nama_bank" class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Nama Bank</label>
                    <input type="text" id="mpd_nama_bank" maxlength="80" placeholder="Mandiri" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="sm:col-span-2">
                    <label for="mpd_tgl_uh" class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Teks Tanggal Uang Harian (editable)</label>
                    <input type="text" id="mpd_tgl_uh" maxlength="120" placeholder="Mis. Tanggal 06 s.d 08 Okt 2026" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div id="mpdNonSarSection" class="space-y-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="mpd_tgl_inap" class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Teks Tanggal Penginapan (editable)</label>
                        <input type="text" id="mpd_tgl_inap" maxlength="120" placeholder="Mis. Tanggal 06 dan 07 Okt 2026" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="mpd_inap_flat" class="mb-1 block font-semibold text-slate-700 dark:text-slate-300">Penginapan Total Flat (Rp)</label>
                        <input type="text" id="mpd_inap_flat" inputmode="numeric" data-money-input="1" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <p class="mt-0.5 text-[10px] text-slate-400">Otomatis dikunci jika Inap/Mlm &gt; 0.</p>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-800/40">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="font-bold text-slate-800 dark:text-slate-100">Rincian Transportasi Multi-Rute</span>
                        <button type="button" id="btnMpdAddLeg" class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300">+ Tambah Rute</button>
                    </div>
                    <div id="mpdLegsContainer" class="space-y-2"></div>
                </div>
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-close-modal="modalPesertaDetail"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="button" id="btnMpdSave" class="btn-role px-4 py-2 text-xs font-bold">Simpan Detail</button>
        </div>
    </div>
</dialog>

<script id="sppdFormBootstrap" type="application/json"><?= $bootJson ?: '{}' ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bootEl = document.getElementById('sppdFormBootstrap');
    if (!bootEl) return;

    let boot = {};
    try { boot = JSON.parse(bootEl.textContent || '{}'); } catch (e) { return; }

    const BULAN_INDO = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const BULAN_SINGKAT = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    const pegawaiList = Array.isArray(boot.pegawai) ? boot.pegawai : [];
    const pegawaiMap = new Map();
    pegawaiList.forEach(function (p) { pegawaiMap.set(Number(p.id_pegawai), p); });

    const sbuKotaList = Array.isArray(boot.sbuKota) ? boot.sbuKota : [];
    const sbuUangSakuList = Array.isArray(boot.sbuUangSaku) ? boot.sbuUangSaku : [];
    const sbuAllMap = new Map();
    sbuKotaList.forEach(function (s) { sbuAllMap.set(Number(s.id_sbu), s); });
    sbuUangSakuList.forEach(function (s) { sbuAllMap.set(Number(s.id_sbu), s); });

    const arsipList = Array.isArray(boot.arsipList) ? boot.arsipList : [];
    const penomoranList = Array.isArray(boot.penomoranList) ? boot.penomoranList : [];
    const allSprinItems = arsipList.concat(penomoranList);
    const letterIndex = new Map();
    allSprinItems.forEach(function (item) { letterIndex.set(item.value, item); });

    const makMeta = boot.makMeta || {};
    const makSerapan = boot.makSerapan || {};
    const isEdit = Boolean(boot.isEdit);
    const isLocked = Boolean(boot.isLocked);
    const existingId = Number(boot.existingId || 0);
    const existingStatus = String(boot.existingStatus || 'draft');
    const kategoriLabels = boot.kategoriLabels || {};
    const jenisLabels = boot.jenisLabels || {};
    const statusLabels = boot.statusLabels || {};

    let selectedPengikutIds = Array.isArray(boot.initialPengikutIds)
        ? boot.initialPengikutIds.map(function (v) { return Number(v); }).filter(function (v) { return v > 0; })
        : [];

    const rowState = new Map();
    (boot.existingPeserta || []).forEach(function (p) {
        const legs = Array.isArray(p.transport_rincian)
            ? p.transport_rincian.map(function (lg) {
                return { rute: String(lg.rute || ''), tanggal: String(lg.tanggal || ''), nominal: parseExactNum(lg.nominal) };
            })
            : [];
        rowState.set(Number(p.id_pegawai), {
            id_pegawai: Number(p.id_pegawai),
            peran: String(p.peran || 'pengikut'),
            nomor_spd_peserta: String(p.nomor_spd_peserta || ''),
            ikut_biaya: Number(p.ikut_biaya) === 1 ? 1 : 0,
            id_sbu_tarif: Number(p.id_sbu_tarif || 0),
            jumlah_hari: Number(p.jumlah_hari || 1),
            jumlah_malam: Number(p.jumlah_malam || 0),
            uang_harian_satuan: parseExactNum(p.uang_harian_satuan),
            tgl_uang_harian: String(p.tgl_uang_harian || ''),
            tgl_uh_dirty: Boolean(String(p.tgl_uang_harian || '').trim() !== ''),
            penginapan_satuan: parseExactNum(p.penginapan_satuan),
            biaya_penginapan: parseExactNum(p.biaya_penginapan),
            tgl_penginapan: String(p.tgl_penginapan || ''),
            tgl_inap_dirty: Boolean(String(p.tgl_penginapan || '').trim() !== ''),
            biaya_transport: parseExactNum(p.biaya_transport),
            transport_rincian: legs,
            biaya_lain: parseExactNum(p.biaya_lain),
            no_rekening_snapshot: String(p.no_rekening_snapshot || ''),
            nama_bank_snapshot: String(p.nama_bank_snapshot || ''),
            keterangan: String(p.keterangan || ''),
        });
    });

    const form = document.getElementById('sppdUnifiedForm');
    const overrideCb = document.getElementById('adminOverrideCheckbox');
    const kategoriSel = document.getElementById('sppd_kategori');
    const statusSel = document.getElementById('sppd_status');
    const statusSelesaiNote = document.getElementById('statusSelesaiNote');
    const subKatInput = document.getElementById('sppd_sub_kategori');

    const selectedSuratKeyInput = document.getElementById('sppd_selected_surat_key');
    const btnOpenSprinPicker = document.getElementById('btnOpenSprinPicker');
    const btnClearSprinPicker = document.getElementById('btnClearSprinPicker');
    const selectedSprinNomor = document.getElementById('selectedSprinNomor');
    const selectedSprinMeta = document.getElementById('selectedSprinMeta');
    const suratSourceBadge = document.getElementById('suratSourceBadge');
    const suratUsageNote = document.getElementById('suratUsageNote');
    const idDocInput = document.getElementById('sppd_id_doc');
    const idPenomoranInput = document.getElementById('sppd_id_penomoran');

    const nomorSptInput = document.getElementById('sppd_nomor_spt');
    const tglSptInput = document.getElementById('sppd_tgl_spt');
    const maksudInput = document.getElementById('sppd_maksud');

    const tglBerangkatInput = document.getElementById('sppd_tgl_berangkat');
    const tglKembaliInput = document.getElementById('sppd_tgl_kembali');
    const lamaHariDisplay = document.getElementById('sppd_lama_hari_display');
    const alatInput = document.getElementById('sppd_alat_angkutan');
    const berangkatInput = document.getElementById('sppd_tempat_berangkat');
    const sbuKotaSel = document.getElementById('sppd_id_sbu_kota');
    const tujuanInput = document.getElementById('sppd_tempat_tujuan');
    const makSel = document.getElementById('sppd_id_mak');
    const ppkSel = document.getElementById('sppd_pj_ppk');
    const bendaharaSel = document.getElementById('sppd_pj_bendahara');

    const utamaSel = document.getElementById('sppd_pegawai_utama');
    const btnOpenPengikutModal = document.getElementById('btnOpenPengikutModal');
    const btnOpenSmartImportPegawai = document.getElementById('btnOpenSmartImportPegawai');
    const btnClearPengikut = document.getElementById('btnClearPengikut');
    const pengikutChipsWrap = document.getElementById('pengikutChipsWrap');
    const pengikutSelectedCount = document.getElementById('pengikutSelectedCount');
    const pesertaTableCountBadge = document.getElementById('pesertaTableCountBadge');
    const pesertaJsonInput = document.getElementById('sppd_peserta_json');

    const modalSmartImport = document.getElementById('modalSmartImportPegawai');
    const smartImportTextarea = document.getElementById('smartImportTextarea');
    const smartImportSummary = document.getElementById('smartImportSummary');
    const smartImportReadyBanner = document.getElementById('smartImportReadyBanner');
    const smartImportPreviewWrap = document.getElementById('smartImportPreviewWrap');
    const smartImportPreviewBody = document.getElementById('smartImportPreviewBody');
    const btnSmartImportToggleFilter = document.getElementById('btnSmartImportToggleFilter');
    const btnApplySmartImport = document.getElementById('btnApplySmartImport');

    const opsSarOnlyUhBanner = document.getElementById('opsSarOnlyUhBanner');
    const pesertaTableWrap = document.getElementById('pesertaTableWrap');
    const pesertaExcelHead = document.getElementById('pesertaExcelHead');
    const pesertaListEl = document.getElementById('pesertaCostList');
    const emptyHint = document.getElementById('pesertaEmptyHint');
    const excelPasteHint = document.getElementById('excelPasteHint');
    const btnApplyKotaAll = document.getElementById('btnApplySbuKotaAll');
    const btnOpenExcelPaste = document.getElementById('btnOpenExcelPaste');
    const modalExcelPaste = document.getElementById('modalExcelPaste');
    const excelPasteOrderDesc = document.getElementById('excelPasteOrderDesc');
    const excelPasteStartCol = document.getElementById('excelPasteStartCol');
    const excelPasteTextarea = document.getElementById('excelPasteTextarea');
    const btnApplyExcelPaste = document.getElementById('btnApplyExcelPaste');

    const modalPesertaDetail = document.getElementById('modalPesertaDetail');
    const mpdInapFlatInput = document.getElementById('mpd_inap_flat');
    const btnMpdAddLeg = document.getElementById('btnMpdAddLeg');
    const btnMpdSave = document.getElementById('btnMpdSave');
    const mpdLegsContainer = document.getElementById('mpdLegsContainer');
    let mpdActivePegId = 0;
    let mpdDraftLegs = [];

    const grandTotalEl = document.getElementById('liveGrandTotal');
    const terbilangEl = document.getElementById('liveTerbilangText');
    const paguWarningEl = document.getElementById('livePaguWarning');
    const paguWarningText = document.getElementById('livePaguWarningText');

    const sptjmTglInput = document.getElementById('sppd_sptjm_tgl');
    const sptjmPenerimaInput = document.getElementById('sppd_sptjm_penerima');
    const sptjmUraianInput = document.getElementById('sppd_sptjm_uraian');
    const sptjmPpnInput = document.getElementById('sppd_sptjm_ppn');
    const sptjmPphInput = document.getElementById('sppd_sptjm_pph');
    const sptjmPpnRawInput = document.getElementById('sppd_sptjm_ppn_raw');
    const sptjmPphRawInput = document.getElementById('sppd_sptjm_pph_raw');

    const grid = window.SppdSmartGrid;
    const pegawaiIndex = grid ? grid.buildPegawaiIndex(pegawaiList) : null;
    let smartImportRows = [];
    let smartImportStats = null;
    let smartImportFilterOnlyIssues = false;
    let smartImportTimer = null;

    const COL_LABELS = {
        jumlah_hari: 'Hari',
        uang_harian_satuan: 'Uang Harian/Hr',
        jumlah_malam: 'Malam',
        penginapan_satuan: 'Inap/Mlm',
        biaya_transport: 'Transport',
        biaya_lain: 'Biaya Lain',
        no_rekening_snapshot: 'No. Rekening',
        keterangan: 'Keterangan',
    };
    const NUMERIC_PASTE_COLS = new Set(['jumlah_hari', 'uang_harian_satuan', 'jumlah_malam', 'penginapan_satuan', 'biaya_transport', 'biaya_lain']);
    const MONEY_PASTE_COLS = new Set(['uang_harian_satuan', 'penginapan_satuan', 'biaya_transport', 'biaya_lain']);

    let lastAutoMaksud = '';
    let subKatDirty = Boolean(subKatInput && subKatInput.value.trim() !== '');
    let sptjmPenerimaDirty = Boolean(sptjmPenerimaInput && sptjmPenerimaInput.value.trim() !== '');
    let sptjmUraianDirty = Boolean(sptjmUraianInput && sptjmUraianInput.value.trim() !== '');
    let currentStep = 1;
    let maxVisitedStep = isEdit ? 4 : 1;
    let totalTripCost = 0;

    function isOpsSar() {
        return kategoriSel.value === 'operasi_sar';
    }

    function getPasteColumns() {
        if (isOpsSar()) {
            return ['jumlah_hari', 'uang_harian_satuan', 'no_rekening_snapshot', 'keterangan'];
        }
        return ['jumlah_hari', 'uang_harian_satuan', 'jumlah_malam', 'penginapan_satuan', 'biaya_transport', 'biaya_lain', 'no_rekening_snapshot', 'keterangan'];
    }

    function notify(msg, type, title) {
        if (typeof window.showToast === 'function') {
            window.showToast(String(msg || ''), type || 'info', String(title || 'Informasi'));
        }
    }

    function parseExactNum(v) {
        if (grid && typeof grid.parseRupiahInt === 'function') {
            return grid.parseRupiahInt(v);
        }
        const n = Math.round(Number(String(v ?? '').replace(/\D/g, '')) || 0);
        return n > 0 ? n : 0;
    }

    function formatInputVal(n) {
        if (grid && typeof grid.formatRupiahInt === 'function') {
            return grid.formatRupiahInt(n);
        }
        return String(parseExactNum(n));
    }

    function formatRp(num) {
        return 'Rp ' + formatInputVal(num);
    }

    function parseIsoDate(str) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(str || '').trim());
        if (!m) return null;
        const y = Number(m[1]), mo = Number(m[2]), d = Number(m[3]);
        const dt = new Date(Date.UTC(y, mo - 1, d));
        return (dt.getUTCFullYear() === y && dt.getUTCMonth() + 1 === mo && dt.getUTCDate() === d) ? dt : null;
    }

    function pad2(n) { return n < 10 ? '0' + n : String(n); }

    function formatIndoFull(ymd) {
        const dt = parseIsoDate(ymd);
        return dt ? (dt.getUTCDate() + ' ' + (BULAN_INDO[dt.getUTCMonth() + 1] || '') + ' ' + dt.getUTCFullYear()) : (ymd || '-');
    }

    function formatRentangTanggalSingkat(startYmd, endYmd) {
        let dStart = parseIsoDate(startYmd), dEnd = parseIsoDate(endYmd);
        if (!dStart || !dEnd) return '';
        if (dEnd.getTime() < dStart.getTime()) { const tmp = dStart; dStart = dEnd; dEnd = tmp; }
        const bStart = BULAN_SINGKAT[dStart.getUTCMonth() + 1] || '';
        const bEnd = BULAN_SINGKAT[dEnd.getUTCMonth() + 1] || '';
        if (dStart.getTime() === dEnd.getTime()) {
            return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' ' + dStart.getUTCFullYear();
        }
        if (dStart.getUTCFullYear() === dEnd.getUTCFullYear()) {
            if (dStart.getUTCMonth() === dEnd.getUTCMonth()) {
                return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' s.d ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
            }
            return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' s.d ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
        }
        return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' ' + dStart.getUTCFullYear() + ' s.d ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
    }

    function formatRentangPenginapanSingkat(startYmd, jumlahMalam) {
        const nights = Math.floor(parseExactNum(jumlahMalam));
        const dStart = parseIsoDate(startYmd);
        if (nights <= 0 || !dStart) return '';
        if (nights === 1) return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + (BULAN_SINGKAT[dStart.getUTCMonth() + 1] || '') + ' ' + dStart.getUTCFullYear();
        if (nights === 2) {
            const dEnd = new Date(dStart.getTime() + 86400000);
            const bStart = BULAN_SINGKAT[dStart.getUTCMonth() + 1] || '';
            const bEnd = BULAN_SINGKAT[dEnd.getUTCMonth() + 1] || '';
            if (dStart.getUTCFullYear() === dEnd.getUTCFullYear()) {
                if (dStart.getUTCMonth() === dEnd.getUTCMonth()) {
                    return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' dan ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
                }
                return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' dan ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
            }
            return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' ' + dStart.getUTCFullYear() + ' dan ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
        }
        const dEnd = new Date(dStart.getTime() + (nights - 1) * 86400000);
        return formatRentangTanggalSingkat(startYmd, dEnd.getUTCFullYear() + '-' + pad2(dEnd.getUTCMonth() + 1) + '-' + pad2(dEnd.getUTCDate()));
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
        const val = parseExactNum(angka);
        const intPart = Math.floor(val);
        const senPart = Math.round((val - intPart) * 100);
        if (intPart === 0 && senPart === 0) return 'Nol rupiah';
        let words = intPart > 0 ? kataTerbilang(intPart).replace(/\s+/g, ' ').trim() : 'nol';
        if (senPart > 0) words += ' koma ' + kataTerbilang(senPart).replace(/\s+/g, ' ').trim();
        return words.charAt(0).toUpperCase() + words.slice(1) + ' rupiah';
    }

    function createEl(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined && text !== null) el.textContent = String(text);
        return el;
    }

    function createInput(type, name, value, extraClass, attrs) {
        const inp = document.createElement('input');
        inp.type = type;
        if (name) inp.name = name;
        inp.value = value === null || value === undefined ? '' : String(value);
        if (extraClass) inp.className = extraClass;
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                if (attrs[k] !== undefined && attrs[k] !== null) inp.setAttribute(k, String(attrs[k]));
            });
        }
        return inp;
    }

    function getJenis() {
        const checked = document.querySelector('input[name="jenis_spd"]:checked');
        return checked ? checked.value : 'mandiri';
    }

    function computeLamaHari() {
        const d1 = parseIsoDate(tglBerangkatInput.value);
        const d2 = parseIsoDate(tglKembaliInput.value);
        if (!d1 || !d2) return 0;
        if (d2.getTime() < d1.getTime()) {
            lamaHariDisplay.value = '0 hari (tidak valid)';
            return 0;
        }
        const days = Math.floor((d2.getTime() - d1.getTime()) / 86400000) + 1;
        lamaHariDisplay.value = days + ' hari';
        return days;
    }

    function getActiveParticipants() {
        const utamaId = Number(utamaSel.value || 0);
        const list = [];
        const seen = new Set();
        if (utamaId > 0) {
            list.push({ id: utamaId, peran: 'utama' });
            seen.add(utamaId);
        }
        selectedPengikutIds.forEach(function (id) {
            const num = Number(id);
            if (num > 0 && !seen.has(num)) {
                list.push({ id: num, peran: 'pengikut' });
                seen.add(num);
            }
        });
        return list;
    }

    function calcLegsTotal(legs) {
        let sum = 0;
        let hasAny = false;
        (legs || []).forEach(function (lg) {
            const nom = parseExactNum(lg.nominal);
            if (String(lg.rute || '').trim() !== '' || nom > 0) hasAny = true;
            sum += nom;
        });
        return { sum: Math.round(sum * 100) / 100, hasAny: hasAny };
    }

    function calcRowTotals(st) {
        if (Number(st.ikut_biaya) !== 1) {
            return { uhTotal: 0, inapTotal: 0, transTotal: 0, lainTotal: 0, total: 0, hasLegs: false };
        }
        const uhTotal = Math.round(parseExactNum(st.jumlah_hari) * parseExactNum(st.uang_harian_satuan) * 100) / 100;
        if (isOpsSar()) {
            return { uhTotal: uhTotal, inapTotal: 0, transTotal: 0, lainTotal: 0, total: uhTotal, hasLegs: false };
        }
        const inapSat = parseExactNum(st.penginapan_satuan);
        const inapTotal = inapSat > 0
            ? Math.round(inapSat * parseExactNum(st.jumlah_malam) * 100) / 100
            : parseExactNum(st.biaya_penginapan);
        const legInfo = calcLegsTotal(st.transport_rincian);
        const transTotal = legInfo.hasAny ? legInfo.sum : parseExactNum(st.biaya_transport);
        const lainTotal = parseExactNum(st.biaya_lain);
        return {
            uhTotal: uhTotal,
            inapTotal: inapTotal,
            transTotal: transTotal,
            lainTotal: lainTotal,
            total: Math.round((uhTotal + inapTotal + transTotal + lainTotal) * 100) / 100,
            hasLegs: legInfo.hasAny,
        };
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
                tgl_uang_harian: formatRentangTanggalSingkat(tglBerangkatInput.value, tglKembaliInput.value),
                tgl_uh_dirty: false,
                penginapan_satuan: 0,
                biaya_penginapan: 0,
                tgl_penginapan: '',
                tgl_inap_dirty: false,
                biaya_transport: 0,
                transport_rincian: [],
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

    // ---------------------------------------------------------
    // SPRIN Modal Picker (preserves unindexed links on edit)
    // ---------------------------------------------------------
    function syncSuratMeta(shouldAutofill) {
        const val = selectedSuratKeyInput ? (selectedSuratKeyInput.value || '') : '';
        const item = letterIndex.get(val) || null;
        if (!item) {
            if (shouldAutofill) {
                idDocInput.value = '';
                idPenomoranInput.value = '';
                if (suratSourceBadge) suratSourceBadge.textContent = 'Sumber: Input Manual';
                if (selectedSprinNomor) selectedSprinNomor.textContent = 'Belum memilih SPRIN (Mode Input Manual)';
                if (selectedSprinMeta) selectedSprinMeta.textContent = 'Klik tombol "Pilih SPRIN" untuk mencari dan memilih dari modal.';
                if (suratUsageNote) suratUsageNote.classList.add('hidden');
                return;
            }
            const hasDoc = Number(idDocInput.value || 0) > 0;
            const hasPen = Number(idPenomoranInput.value || 0) > 0;
            if (suratSourceBadge) {
                if (hasDoc) {
                    suratSourceBadge.textContent = 'Sumber: Arsip Surat (terhubung)';
                } else if (hasPen) {
                    suratSourceBadge.textContent = 'Sumber: Penomoran Surat (terhubung)';
                } else {
                    suratSourceBadge.textContent = 'Sumber: Input Manual';
                }
            }
            if (suratUsageNote) suratUsageNote.classList.add('hidden');
            return;
        }

        if (item.source === 'doc') {
            idDocInput.value = String(item.id);
            idPenomoranInput.value = '';
            if (suratSourceBadge) suratSourceBadge.textContent = 'Sumber: Arsip Surat';
        } else {
            idDocInput.value = '';
            idPenomoranInput.value = String(item.id);
            if (suratSourceBadge) suratSourceBadge.textContent = 'Sumber: Penomoran Surat';
        }

        if (selectedSprinNomor) selectedSprinNomor.textContent = item.nomor || 'SPRIN';
        if (selectedSprinMeta) {
            selectedSprinMeta.textContent = (item.tanggal ? formatIndoFull(item.tanggal) + ' · ' : '') + (item.perihal || '-');
        }

        if (shouldAutofill) {
            if (item.nomor) nomorSptInput.value = item.nomor;
            if (item.tanggal) tglSptInput.value = item.tanggal;
            if (item.perihal && (maksudInput.value.trim() === '' || maksudInput.value === lastAutoMaksud)) {
                maksudInput.value = item.perihal;
                lastAutoMaksud = item.perihal;
            }
        }

        if (suratUsageNote) {
            if (item.usage > 0) {
                suratUsageNote.textContent = 'Info (non-blokir): Surat ini sudah digunakan pada ' + item.usage + ' perjalanan dinas lain.';
                suratUsageNote.classList.remove('hidden');
            } else {
                suratUsageNote.classList.add('hidden');
            }
        }
    }

    if (btnOpenSprinPicker) {
        btnOpenSprinPicker.addEventListener('click', function () {
            if (!window.ModalPicker) return;
            const modalItems = allSprinItems.map(function (it) {
                const badgeCls = it.source === 'doc'
                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'
                    : 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300';
                return {
                    value: it.value,
                    label: it.nomor || '(Tanpa Nomor)',
                    badge: it.source === 'doc' ? 'Arsip SPRIN' : 'Penomoran SPRIN',
                    badgeClass: badgeCls,
                    sublabel: (it.tanggal ? formatIndoFull(it.tanggal) + ' — ' : '') + (it.perihal || '-') + (it.usage > 0 ? ' [Dipakai ' + it.usage + 'x]' : ''),
                    searchText: it.kategori + ' ' + it.nomor + ' ' + it.perihal,
                };
            });
            window.ModalPicker.open({
                title: 'Pilih Surat Perintah (SPRIN)',
                subtitle: 'Gabungan Arsip Surat & Penomoran Surat khusus jenis Surat Perintah.',
                placeholder: 'Cari nomor SPRIN atau perihal...',
                items: modalItems,
                selectedValue: selectedSuratKeyInput ? selectedSuratKeyInput.value : '',
                allowClear: true,
                clearLabel: 'Input Manual / Lepas',
                pageSize: 10,
                onSelect: function (picked) {
                    if (selectedSuratKeyInput) selectedSuratKeyInput.value = picked ? picked.value : '';
                    syncSuratMeta(true);
                },
                onClear: function () {
                    if (selectedSuratKeyInput) selectedSuratKeyInput.value = '';
                    syncSuratMeta(true);
                },
            });
        });
    }

    if (btnClearSprinPicker) {
        btnClearSprinPicker.addEventListener('click', function () {
            if (selectedSuratKeyInput) selectedSuratKeyInput.value = '';
            syncSuratMeta(true);
        });
    }

    // ---------------------------------------------------------
    // Pegawai Pengikut Multi-Select Modal & Chips
    // ---------------------------------------------------------
    function renderPengikutChips() {
        const utamaId = Number(utamaSel.value || 0);
        selectedPengikutIds = selectedPengikutIds.filter(function (id) { return id > 0 && id !== utamaId; });
        if (pengikutSelectedCount) pengikutSelectedCount.textContent = String(selectedPengikutIds.length);
        if (!pengikutChipsWrap) return;
        pengikutChipsWrap.replaceChildren();
        if (selectedPengikutIds.length === 0) {
            pengikutChipsWrap.appendChild(createEl('span', 'text-xs italic text-slate-400', 'Belum ada pegawai pengikut dipilih.'));
            return;
        }
        selectedPengikutIds.forEach(function (pid) {
            const pg = pegawaiMap.get(pid) || { nama_lengkap: 'Pegawai #' + pid };
            const chip = createEl('span', 'inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100');
            chip.appendChild(document.createTextNode(pg.nama_lengkap || ('Pegawai #' + pid)));
            const rm = createEl('button', 'rounded-full px-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600', '×');
            rm.type = 'button';
            rm.setAttribute('aria-label', 'Hapus pengikut ' + (pg.nama_lengkap || ''));
            rm.addEventListener('click', function () {
                selectedPengikutIds = selectedPengikutIds.filter(function (x) { return x !== pid; });
                renderPengikutChips();
                renderPesertaTable();
            });
            chip.appendChild(rm);
            pengikutChipsWrap.appendChild(chip);
        });
    }

    if (btnOpenPengikutModal) {
        btnOpenPengikutModal.addEventListener('click', function () {
            if (!window.ModalPicker) return;
            const utamaId = Number(utamaSel.value || 0);
            const items = pegawaiList
                .filter(function (pg) { return Number(pg.id_pegawai) !== utamaId; })
                .map(function (pg) {
                    return {
                        value: String(pg.id_pegawai),
                        label: pg.nama_lengkap || '-',
                        badge: pg.pangkat_golongan || '',
                        sublabel: [pg.nip ? 'NIP ' + pg.nip : '', pg.jabatan || ''].filter(Boolean).join(' · '),
                        searchText: (pg.nama_lengkap || '') + ' ' + (pg.nip || '') + ' ' + (pg.jabatan || ''),
                    };
                });
            window.ModalPicker.open({
                title: 'Pilih Pegawai Pengikut',
                subtitle: 'Centang satu atau lebih pegawai pengikut perjalanan dinas.',
                placeholder: 'Cari nama, NIP, atau jabatan...',
                items: items,
                multi: true,
                selectedValues: selectedPengikutIds.map(String),
                allowClear: true,
                clearLabel: 'Bersihkan Pilihan',
                pageSize: 10,
                onApply: function (chosen) {
                    const chosenIds = (chosen || []).map(function (c) { return Number(c.value); });
                    const chosenSet = new Set(chosenIds);
                    const kept = selectedPengikutIds.filter(function (id) { return chosenSet.has(id); });
                    const keptSet = new Set(kept);
                    const added = chosenIds.filter(function (id) { return !keptSet.has(id); });
                    selectedPengikutIds = kept.concat(added);
                    renderPengikutChips();
                    renderPesertaTable();
                },
            });
        });
    }

    // ---------------------------------------------------------
    // Smart Import / Paste Daftar Pegawai (NIP / Rekening / Nama)
    // ---------------------------------------------------------
    function getSmartImportMode() {
        const checked = document.querySelector('input[name="smart_import_mode"]:checked');
        return checked && checked.value === 'replace' ? 'replace' : 'append';
    }

    function getResolvedSmartImportIds() {
        const seen = new Set();
        const ids = [];
        smartImportRows.forEach(function (r) {
            if (r.skipped || r.status === 'duplicate') return;
            const id = Number(r.selectedId || 0);
            if (id > 0 && !seen.has(id)) {
                seen.add(id);
                ids.push(id);
            }
        });
        return ids;
    }

    function makeStatusBadge(row) {
        if (row.skipped && row.status !== 'duplicate') {
            return { text: 'Dilewati', cls: 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' };
        }
        if (row.status === 'duplicate') {
            return {
                text: row.duplicateOfExisting ? 'Sudah Ada' : 'Duplikat',
                cls: 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
            };
        }
        if (row.status === 'matched') {
            if (row.matchBy === 'nip') {
                return { text: 'Cocok (NIP)', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' };
            }
            if (row.matchBy === 'rekening') {
                return { text: 'Cocok (Rekening)', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' };
            }
            if (row.matchBy === 'nama_tanpa_gelar') {
                return { text: 'Cocok (Nama*)', cls: 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300' };
            }
            return { text: 'Cocok (Nama)', cls: 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300' };
        }
        if (row.status === 'fuzzy') {
            return { text: 'Mirip (Cek)', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' };
        }
        if (row.status === 'ambiguous') {
            return { text: 'Ganda (Pilih)', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' };
        }
        return { text: 'Tidak Ketemu', cls: 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300' };
    }

    function openSmartImportRowPicker(row) {
        if (!window.ModalPicker) return;
        const candidateIds = new Set((row.candidates || []).map(function (c) { return Number(c.pg.id_pegawai); }));
        const ordered = [];
        (row.candidates || []).forEach(function (c) {
            ordered.push({ pg: c.pg, isCandidate: true });
        });
        pegawaiList.forEach(function (pg) {
            if (!candidateIds.has(Number(pg.id_pegawai))) {
                ordered.push({ pg: pg, isCandidate: false });
            }
        });
        const items = ordered.map(function (entry) {
            const pg = entry.pg;
            return {
                value: String(pg.id_pegawai),
                label: pg.nama_lengkap || '-',
                badge: entry.isCandidate ? 'Saran' : (pg.pangkat_golongan || ''),
                badgeClass: entry.isCandidate ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : '',
                sublabel: [pg.nip ? 'NIP ' + pg.nip : '', pg.no_rekening ? 'Rek ' + pg.no_rekening : ''].filter(Boolean).join(' · '),
                searchText: (pg.nama_lengkap || '') + ' ' + (pg.nip || '') + ' ' + (pg.no_rekening || '') + ' ' + (pg.jabatan || ''),
            };
        });
        window.ModalPicker.open({
            title: 'Pilih Pegawai — Baris ' + row.lineNo,
            subtitle: 'Data paste: ' + row.raw,
            placeholder: 'Cari nama, NIP, atau no. rekening...',
            items: items,
            selectedValue: row.selectedId > 0 ? String(row.selectedId) : '',
            allowClear: true,
            clearLabel: 'Kosongkan',
            pageSize: 10,
            onSelect: function (picked) {
                const pid = Number(picked ? picked.value : 0);
                row.selectedId = pid;
                row.matchedPegawai = pegawaiMap.get(pid) || null;
                row.skipped = false;
                if (pid > 0) {
                    row.status = 'matched';
                    row.matchBy = 'manual';
                } else {
                    row.status = 'unmatched';
                }
                renderSmartImportPreview();
            },
            onClear: function () {
                row.selectedId = 0;
                row.matchedPegawai = null;
                row.status = 'unmatched';
                renderSmartImportPreview();
            },
        });
    }

    function renderSmartImportPreview() {
        if (!smartImportPreviewBody || !smartImportSummary || !btnApplySmartImport) return;

        const mode = getSmartImportMode();
        const readyIds = getResolvedSmartImportIds();
        const hasRows = smartImportRows.length > 0;

        smartImportSummary.classList.toggle('hidden', !hasRows);
        smartImportSummary.classList.toggle('flex', hasRows);
        if (smartImportPreviewWrap) smartImportPreviewWrap.classList.toggle('hidden', !hasRows);

        let cNip = 0, cRek = 0, cNama = 0, cIssue = 0, cDup = 0;
        smartImportRows.forEach(function (r) {
            if (r.status === 'duplicate') cDup++;
            else if (r.status === 'matched' && !r.skipped) {
                if (r.matchBy === 'nip') cNip++;
                else if (r.matchBy === 'rekening') cRek++;
                else cNama++;
            } else if (!r.skipped) {
                cIssue++;
            }
        });

        smartImportSummary.replaceChildren();
        const addChip = function (txt, cls) {
            smartImportSummary.appendChild(createEl('span', 'rounded-full px-2.5 py-0.5 font-semibold ' + cls, txt));
        };
        if (hasRows) {
            if (cNip > 0) addChip('NIP: ' + cNip, 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300');
            if (cRek > 0) addChip('Rekening: ' + cRek, 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300');
            if (cNama > 0) addChip('Nama/Manual: ' + cNama, 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300');
            if (cIssue > 0) addChip('Perlu Cek: ' + cIssue, 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300');
            if (cDup > 0) addChip('Duplikat: ' + cDup, 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200');
            if (smartImportStats && smartImportStats.headerSkipped) {
                addChip('Header dilewati otomatis', 'bg-slate-100 text-slate-600 dark:bg-slate-700/70 dark:text-slate-300');
            }
        }

        if (btnSmartImportToggleFilter) {
            btnSmartImportToggleFilter.classList.toggle('hidden', cIssue === 0);
            btnSmartImportToggleFilter.textContent = smartImportFilterOnlyIssues ? 'Tampilkan Semua' : ('Hanya Perlu Cek (' + cIssue + ')');
        }

        const allUniqueReady = hasRows && cIssue === 0 && (cNip + cRek) > 0 && cNama === 0 && readyIds.length > 0;
        if (smartImportReadyBanner) {
            smartImportReadyBanner.classList.toggle('hidden', !allUniqueReady);
            if (allUniqueReady) {
                smartImportReadyBanner.textContent = 'Seluruh ' + readyIds.length + ' pegawai cocok unik via NIP / No. Rekening sesuai urutan paste. Siap dimasukkan dalam 1 klik.';
            }
        }

        smartImportPreviewBody.replaceChildren();
        const shownRows = smartImportFilterOnlyIssues
            ? smartImportRows.filter(function (r) { return r.status !== 'matched' && r.status !== 'duplicate' && !r.skipped; })
            : smartImportRows;

        shownRows.forEach(function (row, idx) {
            const tr = createEl('tr', (idx % 2 === 1 ? 'bg-slate-50/70 dark:bg-slate-800/40' : 'bg-white dark:bg-slate-900') + (row.skipped ? ' opacity-55' : ''));
            tr.appendChild(createEl('td', 'border border-slate-200 px-2 py-1.5 text-center font-mono text-[11px] text-slate-500 dark:border-slate-700', row.lineNo));

            const rawTd = createEl('td', 'border border-slate-200 px-2.5 py-1.5 font-mono text-[11px] text-slate-700 dark:border-slate-700 dark:text-slate-200', row.raw);
            if (row.hint) {
                rawTd.appendChild(createEl('div', 'mt-0.5 font-sans text-[10px] text-amber-700 dark:text-amber-400', row.hint));
            }
            tr.appendChild(rawTd);

            const stTd = createEl('td', 'border border-slate-200 px-2 py-1.5 dark:border-slate-700');
            const badge = makeStatusBadge(row);
            stTd.appendChild(createEl('span', 'inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold ' + badge.cls, badge.text));
            tr.appendChild(stTd);

            const pgTd = createEl('td', 'border border-slate-200 px-2.5 py-1.5 dark:border-slate-700');
            const wrap = createEl('div', 'flex flex-wrap items-center justify-between gap-2');
            const info = createEl('div', 'min-w-0');
            const pg = row.selectedId > 0 ? pegawaiMap.get(row.selectedId) : row.matchedPegawai;
            if (pg && row.status !== 'duplicate') {
                info.appendChild(createEl('div', 'font-semibold text-slate-900 dark:text-white', pg.nama_lengkap || '-'));
                const metaParts = [];
                if (pg.nip) metaParts.push('NIP ' + pg.nip);
                if (pg.no_rekening) metaParts.push((pg.nama_bank || 'Bank') + ' ' + pg.no_rekening);
                if (metaParts.length > 0) info.appendChild(createEl('div', 'font-mono text-[10px] text-slate-500 dark:text-slate-400', metaParts.join(' · ')));
            } else if (pg && row.status === 'duplicate') {
                info.appendChild(createEl('div', 'text-[11px] italic text-slate-500 dark:text-slate-400', (pg.nama_lengkap || '-') + (row.duplicateOfExisting ? ' (sudah di daftar)' : ' (baris duplikat)')));
            } else {
                info.appendChild(createEl('div', 'text-[11px] italic text-slate-400', 'Belum dipilih'));
            }
            wrap.appendChild(info);

            if (row.status !== 'duplicate') {
                const actions = createEl('div', 'flex shrink-0 items-center gap-1.5');
                const pickBtn = createEl('button', 'rounded border border-amber-300 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300',
                    row.selectedId > 0 ? 'Ganti' : 'Pilih Pegawai...');
                pickBtn.type = 'button';
                pickBtn.addEventListener('click', function () { openSmartImportRowPicker(row); });
                actions.appendChild(pickBtn);

                if (row.status === 'fuzzy' || row.status === 'ambiguous' || row.status === 'unmatched' || row.skipped) {
                    const skipBtn = createEl('button', 'rounded border border-slate-300 bg-white px-2 py-1 text-[10px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300',
                        row.skipped ? 'Pulihkan' : 'Lewati');
                    skipBtn.type = 'button';
                    skipBtn.addEventListener('click', function () {
                        row.skipped = !row.skipped;
                        renderSmartImportPreview();
                    });
                    actions.appendChild(skipBtn);
                }
                wrap.appendChild(actions);
            }
            pgTd.appendChild(wrap);
            tr.appendChild(pgTd);
            smartImportPreviewBody.appendChild(tr);
        });

        btnApplySmartImport.disabled = readyIds.length === 0;
        btnApplySmartImport.textContent = mode === 'replace'
            ? ('Masukkan ' + readyIds.length + ' Pegawai (Urut Paste)')
            : ('Tambahkan ' + readyIds.length + ' Pegawai');
    }

    function runSmartImportAnalysis() {
        if (!grid || !pegawaiIndex || !smartImportTextarea) return;
        const raw = smartImportTextarea.value || '';
        if (!raw.trim()) {
            smartImportRows = [];
            smartImportStats = null;
            smartImportFilterOnlyIssues = false;
            renderSmartImportPreview();
            return;
        }
        const existingIds = new Set(getActiveParticipants().map(function (e) { return e.id; }));
        const result = grid.matchPegawaiLines(raw, pegawaiIndex, existingIds, getSmartImportMode());
        smartImportRows = result.rows;
        smartImportStats = result.stats;
        renderSmartImportPreview();
    }

    if (btnOpenSmartImportPegawai && modalSmartImport) {
        btnOpenSmartImportPegawai.addEventListener('click', function () {
            const hasActive = getActiveParticipants().length > 0;
            const defaultMode = hasActive ? 'append' : 'replace';
            document.querySelectorAll('input[name="smart_import_mode"]').forEach(function (r) {
                r.checked = (r.value === defaultMode);
            });
            smartImportFilterOnlyIssues = false;
            if (smartImportTextarea) smartImportTextarea.value = '';
            smartImportRows = [];
            smartImportStats = null;
            renderSmartImportPreview();
            modalSmartImport.showModal();
            if (smartImportTextarea) smartImportTextarea.focus();
        });
    }
    if (smartImportTextarea) {
        smartImportTextarea.addEventListener('input', function () {
            if (smartImportTimer) clearTimeout(smartImportTimer);
            smartImportTimer = setTimeout(runSmartImportAnalysis, 120);
        });
    }
    document.querySelectorAll('input[name="smart_import_mode"]').forEach(function (radio) {
        radio.addEventListener('change', runSmartImportAnalysis);
    });
    if (btnSmartImportToggleFilter) {
        btnSmartImportToggleFilter.addEventListener('click', function () {
            smartImportFilterOnlyIssues = !smartImportFilterOnlyIssues;
            renderSmartImportPreview();
        });
    }
    if (btnApplySmartImport && modalSmartImport) {
        btnApplySmartImport.addEventListener('click', function () {
            const mode = getSmartImportMode();
            const finalIds = getResolvedSmartImportIds();
            if (finalIds.length === 0) {
                notify('Belum ada pegawai valid yang siap dimasukkan.', 'warning', 'Smart Import');
                return;
            }

            if (mode === 'replace' || Number(utamaSel.value || 0) <= 0) {
                utamaSel.value = String(finalIds[0]);
                if (window.ModalPicker && typeof window.ModalPicker.refresh === 'function') {
                    window.ModalPicker.refresh(utamaSel);
                }
                if (mode === 'replace') {
                    selectedPengikutIds = finalIds.slice(1);
                } else {
                    const seen = new Set([finalIds[0]]);
                    selectedPengikutIds.forEach(function (id) { seen.add(id); });
                    finalIds.slice(1).forEach(function (id) {
                        if (!seen.has(id)) {
                            seen.add(id);
                            selectedPengikutIds.push(id);
                        }
                    });
                }
            } else {
                const utamaId = Number(utamaSel.value || 0);
                const seen = new Set([utamaId]);
                selectedPengikutIds.forEach(function (id) { seen.add(id); });
                finalIds.forEach(function (id) {
                    if (!seen.has(id)) {
                        seen.add(id);
                        selectedPengikutIds.push(id);
                    }
                });
            }

            // Initialize default state (bank, no_rekening, jumlah_hari, tgl_uang_harian) preserving exact order
            getActiveParticipants().forEach(function (entry) {
                ensureDefaultState(entry.id, entry.peran);
            });

            renderPengikutChips();
            renderPesertaTable();
            if (currentStep === 4) updateSummaryPanel();
            modalSmartImport.close();

            const totalActive = getActiveParticipants().length;
            const pengikutTotal = Math.max(0, totalActive - 1);
            notify(
                'Berhasil mengimpor ' + finalIds.length + ' pegawai sesuai urutan (1 Utama + ' + pengikutTotal + ' Pengikut).',
                'success',
                'Smart Import Berhasil'
            );
        });
    }

    if (btnClearPengikut) {
        btnClearPengikut.addEventListener('click', function () {
            selectedPengikutIds = [];
            renderPengikutChips();
            renderPesertaTable();
        });
    }

    // ---------------------------------------------------------
    // Status, Grand Total, Pagu Warning & Summary
    // ---------------------------------------------------------
    function syncStatusSelesaiNote() {
        if (!statusSelesaiNote) return;
        const show = statusSel.value === 'selesai' && !isLocked;
        statusSelesaiNote.classList.toggle('hidden', !show);
        statusSelesaiNote.classList.toggle('flex', show);
    }

    function syncSptjmAutoDefaults() {
        if (isLocked) return;
        const active = getActiveParticipants();
        if (sptjmPenerimaInput && !sptjmPenerimaDirty) {
            if (active.length === 0) {
                sptjmPenerimaInput.value = '';
            } else {
                const pgUtama = pegawaiMap.get(active[0].id) || {};
                const namaUtama = String(pgUtama.nama_lengkap || 'Penerima');
                sptjmPenerimaInput.value = active.length > 1 ? (namaUtama + ' dkk (' + active.length + ' orang)') : namaUtama;
            }
        }
        if (sptjmUraianInput && !sptjmUraianDirty) {
            const katLabel = kategoriLabels[kategoriSel.value] || kategoriSel.value;
            const maksud = maksudInput.value.trim();
            const noSpt = nomorSptInput.value.trim();
            if (maksud || noSpt) {
                sptjmUraianInput.value = 'Pembayaran ' + katLabel + (maksud ? ' — ' + maksud : '') + (noSpt ? ' (SPT: ' + noSpt + ')' : '');
            }
        }
    }

    function updateGrandTotal() {
        let total = 0;
        pesertaListEl.querySelectorAll('[data-peserta-row]').forEach(function (tr) {
            const id = Number(tr.dataset.pegawaiId);
            const st = rowState.get(id);
            if (!st) return;
            const calc = calcRowTotals(st);
            const ikut = Number(st.ikut_biaya) === 1;
            tr.classList.toggle('opacity-55', !ikut);
            const totEl = tr.querySelector('[data-row-total]');
            if (totEl) totEl.textContent = formatRp(calc.total);
            total += calc.total;
        });

        totalTripCost = Math.round(total * 100) / 100;
        grandTotalEl.textContent = formatRp(totalTripCost);
        terbilangEl.textContent = terbilangRupiah(totalTripCost);

        const idMak = Number(makSel.value || 0);
        const info = makSerapan[idMak];
        if (statusSel.value !== 'batal' && info && Number(info.pagu) > 0) {
            let baseSerapan = Number(info.serapan || 0);
            if (existingId > 0 && (existingStatus === 'aktif' || existingStatus === 'selesai') && Number(boot.existingMakId || 0) === idMak) {
                baseSerapan = Math.max(0, baseSerapan - Number(boot.existingTotal || 0));
            }
            const proj = baseSerapan + totalTripCost;
            if (proj > Number(info.pagu)) {
                paguWarningText.textContent = 'Peringatan Pagu (Non-Blokir): Proyeksi serapan MAK menjadi ' +
                    formatRp(proj) + ' dan melebihi pagu ' + formatRp(info.pagu) +
                    ' sebesar ' + formatRp(proj - Number(info.pagu)) + '. Data tetap dapat disimpan.';
                paguWarningEl.classList.remove('hidden');
                paguWarningEl.classList.add('flex');
                return;
            }
        }
        paguWarningEl.classList.add('hidden');
        paguWarningEl.classList.remove('flex');
    }

    function updateSummaryPanel() {
        syncSptjmAutoDefaults();
        const jenis = getJenis();
        const setEl = function (id, txt) {
            const el = document.getElementById(id);
            if (el) el.textContent = String(txt || '-');
        };
        setEl('sumJenisKat', (jenisLabels[jenis] || jenis) + ' · ' + (kategoriLabels[kategoriSel.value] || kategoriSel.value));
        setEl('sumSubKat', (subKatInput && subKatInput.value.trim()) || 'Otomatis dari MAK / Umum');
        setEl('sumStatus', statusLabels[statusSel.value] || statusSel.value);
        setEl('sumNomorTglSpt', (nomorSptInput.value.trim() || '(Belum diisi)') + ' · ' + formatIndoFull(tglSptInput.value));
        const srcItem = letterIndex.get(selectedSuratKeyInput ? selectedSuratKeyInput.value : '');
        let sumberLabel = 'Input Manual';
        if (srcItem) {
            sumberLabel = (srcItem.source === 'doc' ? 'Arsip Surat: ' : 'Penomoran Surat: ') + srcItem.nomor;
        } else if (Number(idDocInput.value || 0) > 0) {
            sumberLabel = 'Arsip Surat (terhubung)';
        } else if (Number(idPenomoranInput.value || 0) > 0) {
            sumberLabel = 'Penomoran Surat (terhubung)';
        }
        setEl('sumSumberSurat', sumberLabel);
        setEl('sumMaksud', maksudInput.value.trim() || '-');

        const lama = computeLamaHari();
        setEl('sumJadwal', formatIndoFull(tglBerangkatInput.value) + ' s.d. ' + formatIndoFull(tglKembaliInput.value) + ' (' + lama + ' hari)');
        setEl('sumRute', (berangkatInput.value.trim() || '-') + ' → ' + (tujuanInput.value.trim() || '-') + ' (' + (alatInput.value.trim() || '-') + ')');
        setEl('sumMak', makSel.value && makSel.options[makSel.selectedIndex] ? makSel.options[makSel.selectedIndex].textContent : 'Belum dipilih');
        setEl('sumPpk', ppkSel.value && ppkSel.options[ppkSel.selectedIndex] ? ppkSel.options[ppkSel.selectedIndex].textContent : 'Belum dipilih');
        setEl('sumBendahara', bendaharaSel.value && bendaharaSel.options[bendaharaSel.selectedIndex] ? bendaharaSel.options[bendaharaSel.selectedIndex].textContent : 'Belum dipilih');

        const active = getActiveParticipants();
        const ul = document.getElementById('sumPesertaList');
        if (ul) {
            ul.replaceChildren();
            let ikutCount = 0;
            active.forEach(function (entry) {
                const pg = pegawaiMap.get(entry.id) || {};
                const st = ensureDefaultState(entry.id, entry.peran);
                const calc = calcRowTotals(st);
                if (Number(st.ikut_biaya) === 1) ikutCount++;

                const li = createEl('li', 'flex flex-wrap items-center justify-between gap-2 py-1.5');
                const left = createEl('div', 'min-w-0');
                left.appendChild(createEl('span', 'font-semibold text-slate-900 dark:text-white', pg.nama_lengkap || 'Pegawai'));
                left.appendChild(createEl('span', 'ml-1.5 rounded px-1.5 py-0.5 text-[10px] font-bold ' + (entry.peran === 'utama' ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300'), entry.peran === 'utama' ? 'Utama' : 'Pengikut'));
                if (Number(st.ikut_biaya) !== 1) {
                    left.appendChild(createEl('span', 'ml-1.5 text-[10px] text-slate-400', '(Tidak ikut biaya)'));
                } else if (!isOpsSar() && calc.hasLegs) {
                    left.appendChild(createEl('span', 'ml-1.5 text-[10px] text-slate-500', '(' + st.transport_rincian.length + ' rute transport)'));
                }
                li.appendChild(left);
                li.appendChild(createEl('span', 'font-mono text-xs font-bold tabular-nums ' + (Number(st.ikut_biaya) === 1 ? 'text-slate-900 dark:text-white' : 'text-slate-400'), formatRp(calc.total)));
                ul.appendChild(li);
            });
            setEl('sumPesertaCount', active.length + ' peserta (' + ikutCount + ' ikut biaya)');
        }

        setEl('sumGrandTotal', formatRp(totalTripCost));
        setEl('sumTerbilang', terbilangRupiah(totalTripCost));
        const ppnVal = sptjmPpnInput ? parseExactNum(sptjmPpnInput.value) : Number(<?= json_encode($valSptjmPpn) ?>);
        const pphVal = sptjmPphInput ? parseExactNum(sptjmPphInput.value) : Number(<?= json_encode($valSptjmPph) ?>);
        setEl('sumPajakInfo', 'PPN: ' + formatRp(ppnVal) + ' · PPh: ' + formatRp(pphVal) + (sptjmTglInput ? ' · Tgl: ' + formatIndoFull(sptjmTglInput.value) : ''));
    }

    // ---------------------------------------------------------
    // Spreadsheet-style Excel-Pasteable Cost Table (Step 3B)
    // ---------------------------------------------------------
    function applyPasteMatrix(rawText, startRowIdx, startColIdx) {
        const matrix = grid && typeof grid.parseExcelClipboardMatrix === 'function'
            ? grid.parseExcelClipboardMatrix(rawText)
            : [];
        if (matrix.length === 0) return 0;

        const cols = getPasteColumns();
        const active = getActiveParticipants();
        let appliedCells = 0;
        let filledRows = 0;
        let overflowRows = 0;
        let lockedTransportSkipped = 0;
        let firstColKey = '';
        const touchedCols = new Set();

        matrix.forEach(function (cells, rOff) {
            const targetRowIdx = startRowIdx + rOff;
            if (targetRowIdx >= active.length) {
                overflowRows++;
                return;
            }
            const st = ensureDefaultState(active[targetRowIdx].id, active[targetRowIdx].peran);
            const rowEl = pesertaListEl.querySelector('tr[data-row-idx="' + targetRowIdx + '"]');
            let rowChanged = false;

            cells.forEach(function (rawCell, cOff) {
                const colIdx = startColIdx + cOff;
                if (colIdx >= cols.length) return;
                const key = cols[colIdx];
                const trimmed = String(rawCell || '').trim();
                let updatedVal = null;

                if (key === 'jumlah_hari') {
                    st.jumlah_hari = Math.floor(parseExactNum(trimmed));
                    updatedVal = String(st.jumlah_hari);
                    appliedCells++;
                    rowChanged = true;
                } else if (key === 'uang_harian_satuan') {
                    st.uang_harian_satuan = parseExactNum(trimmed);
                    updatedVal = formatInputVal(st.uang_harian_satuan);
                    appliedCells++;
                    rowChanged = true;
                } else if (key === 'jumlah_malam' && !isOpsSar()) {
                    st.jumlah_malam = Math.floor(parseExactNum(trimmed));
                    if (!st.tgl_inap_dirty) st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, st.jumlah_malam);
                    if (st.penginapan_satuan > 0) {
                        st.biaya_penginapan = st.penginapan_satuan * st.jumlah_malam;
                    }
                    updatedVal = String(st.jumlah_malam);
                    appliedCells++;
                    rowChanged = true;
                } else if (key === 'penginapan_satuan' && !isOpsSar()) {
                    st.penginapan_satuan = parseExactNum(trimmed);
                    if (st.penginapan_satuan > 0) {
                        st.biaya_penginapan = st.penginapan_satuan * st.jumlah_malam;
                    }
                    updatedVal = formatInputVal(st.penginapan_satuan);
                    appliedCells++;
                    rowChanged = true;
                } else if (key === 'biaya_transport' && !isOpsSar()) {
                    if (!calcLegsTotal(st.transport_rincian).hasAny) {
                        st.biaya_transport = parseExactNum(trimmed);
                        updatedVal = formatInputVal(st.biaya_transport);
                        appliedCells++;
                        rowChanged = true;
                    } else {
                        lockedTransportSkipped++;
                    }
                } else if (key === 'biaya_lain' && !isOpsSar()) {
                    st.biaya_lain = parseExactNum(trimmed);
                    updatedVal = formatInputVal(st.biaya_lain);
                    appliedCells++;
                    rowChanged = true;
                } else if (key === 'no_rekening_snapshot') {
                    st.no_rekening_snapshot = trimmed.slice(0, 50);
                    updatedVal = st.no_rekening_snapshot;
                    appliedCells++;
                    rowChanged = true;
                } else if (key === 'keterangan') {
                    st.keterangan = trimmed.slice(0, 255);
                    updatedVal = st.keterangan;
                    appliedCells++;
                    rowChanged = true;
                }

                if (updatedVal !== null) {
                    if (!firstColKey) firstColKey = key;
                    touchedCols.add(key);
                    if (rowEl) {
                        const cellInp = rowEl.querySelector('[data-col-key="' + key + '"]');
                        if (cellInp) cellInp.value = updatedVal;
                    }
                }
            });

            if (rowChanged) filledRows++;
        });

        updateGrandTotal();

        const isMulti = matrix.length > 1 || touchedCols.size > 1 || overflowRows > 0 || lockedTransportSkipped > 0;
        if (appliedCells > 0 && isMulti) {
            const colDesc = touchedCols.size === 1 ? (' di kolom ' + (COL_LABELS[firstColKey] || firstColKey)) : (' (' + appliedCells + ' sel)');
            const startNo = startRowIdx + 1;
            const endNo = startRowIdx + filledRows;
            let msg = 'Baris ' + startNo + (endNo > startNo ? ' s.d. ' + endNo : '') + ' (' + filledRows + ' baris) terisi' + colDesc + '.';
            if (overflowRows > 0) msg += ' ' + overflowRows + ' baris clipboard dilewati karena melebihi jumlah peserta.';
            if (lockedTransportSkipped > 0) msg += ' ' + lockedTransportSkipped + ' baris Transport dilewati karena memakai multi-rute.';
            notify(msg, overflowRows > 0 ? 'warning' : 'success', 'Paste Excel Berhasil');
        } else if (appliedCells === 0 && (overflowRows > 0 || lockedTransportSkipped > 0)) {
            notify('Tidak ada sel yang terisi (' + lockedTransportSkipped + ' rute terkunci, ' + overflowRows + ' baris di luar jumlah peserta).', 'warning', 'Paste Excel');
        }
        return appliedCells;
    }

    function openSbuRowPicker(st) {
        if (!window.ModalPicker) return;
        const activeKat = kategoriSel.value;
        const items = [];
        sbuUangSakuList.filter(function (s) { return s.kategori_kegiatan === activeKat; }).forEach(function (s) {
            items.push({
                value: String(s.id_sbu),
                label: s.nama_tarif,
                badge: 'Uang Saku',
                badgeClass: 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                sublabel: 'Tarif Harian: ' + formatRp(s.uang_harian),
            });
        });
        sbuKotaList.forEach(function (s) {
            items.push({
                value: String(s.id_sbu),
                label: s.nama_tarif,
                badge: 'Jaldis Kota',
                badgeClass: 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300',
                sublabel: 'UH ' + formatRp(s.uang_harian) + ' · Inap ' + formatRp(s.uang_penginapan) + ' · Trans ' + formatRp(s.uang_transport),
            });
        });

        window.ModalPicker.open({
            title: 'Pilih Tarif SBU Baris',
            subtitle: 'Otomatis mengisi uang harian' + (isOpsSar() ? '.' : ', penginapan, dan transport.'),
            placeholder: 'Cari kota atau nama tarif SBU...',
            items: items,
            selectedValue: st.id_sbu_tarif > 0 ? String(st.id_sbu_tarif) : '',
            allowClear: true,
            clearLabel: 'Manual / Kosongkan',
            pageSize: 10,
            onSelect: function (picked) {
                const sbuId = Number(picked ? picked.value : 0);
                st.id_sbu_tarif = sbuId;
                const sbu = sbuAllMap.get(sbuId);
                if (sbu) {
                    st.uang_harian_satuan = parseExactNum(sbu.uang_harian);
                    if (!isOpsSar() && sbu.tipe_tarif === 'jaldis_kota') {
                        const nights = Math.max(0, Math.floor(parseExactNum(st.jumlah_hari)) - 1);
                        st.jumlah_malam = nights;
                        st.penginapan_satuan = parseExactNum(sbu.uang_penginapan);
                        st.biaya_penginapan = Math.round(st.penginapan_satuan * nights * 100) / 100;
                        if (!st.tgl_inap_dirty) st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, nights);
                        if (!calcLegsTotal(st.transport_rincian).hasAny) st.biaya_transport = parseExactNum(sbu.uang_transport);
                    }
                }
                renderPesertaTable();
            },
            onClear: function () {
                st.id_sbu_tarif = 0;
                renderPesertaTable();
            },
        });
    }

    function renderMpdLegs() {
        if (!mpdLegsContainer) return;
        mpdLegsContainer.replaceChildren();
        if (mpdDraftLegs.length === 0) {
            mpdLegsContainer.appendChild(createEl('div', 'text-[11px] italic text-slate-400', 'Belum ada sub-rute. Gunakan "+ Tambah Rute" atau isi Transport flat di tabel.'));
            return;
        }
        mpdDraftLegs.forEach(function (leg, j) {
            const row = createEl('div', 'grid grid-cols-12 items-center gap-2');
            const ruteInp = createInput('text', '', leg.rute, 'col-span-12 rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 sm:col-span-5', { placeholder: 'Kendari ke Jakarta', maxlength: 255 });
            ruteInp.addEventListener('input', function () { leg.rute = ruteInp.value; });

            const existingTgl = String(leg.tanggal || '').trim();
            const isLegacyText = existingTgl !== '' && !parseIsoDate(existingTgl);
            const tglInp = createInput(isLegacyText ? 'text' : 'date', '', existingTgl, 'col-span-6 rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 sm:col-span-3', { maxlength: 80 });
            tglInp.addEventListener('input', function () { leg.tanggal = tglInp.value; });

            const nomInp = createInput('text', '', formatInputVal(leg.nominal), 'col-span-5 rounded border border-slate-300 bg-white px-2 py-1.5 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 sm:col-span-3', { inputmode: 'numeric', 'data-money-input': '1', placeholder: '0', autocomplete: 'off' });
            if (grid && typeof grid.formatMoneyInputLive === 'function') {
                grid.formatMoneyInputLive(nomInp, function (val) { leg.nominal = val; });
            } else {
                nomInp.addEventListener('input', function () { leg.nominal = parseExactNum(nomInp.value); });
            }

            const delBtn = createEl('button', 'col-span-1 inline-flex h-8 items-center justify-center rounded border border-rose-200 bg-rose-50 text-sm font-bold text-rose-600 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300', '×');
            delBtn.type = 'button';
            delBtn.addEventListener('click', function () {
                mpdDraftLegs.splice(j, 1);
                renderMpdLegs();
            });

            row.appendChild(ruteInp);
            row.appendChild(tglInp);
            row.appendChild(nomInp);
            row.appendChild(delBtn);
            mpdLegsContainer.appendChild(row);
        });
    }

    function openPesertaDetailModal(idPeg) {
        const st = rowState.get(idPeg);
        const pg = pegawaiMap.get(idPeg) || { nama_lengkap: 'Pegawai' };
        if (!st || !modalPesertaDetail) return;

        mpdActivePegId = idPeg;
        document.getElementById('mpdTitle').textContent = 'Detail & Rute — ' + (pg.nama_lengkap || 'Pegawai');
        document.getElementById('mpd_nomor_spd').value = st.nomor_spd_peserta || '';
        document.getElementById('mpd_nama_bank').value = st.nama_bank_snapshot || '';
        document.getElementById('mpd_tgl_uh').value = st.tgl_uang_harian || '';
        document.getElementById('mpd_tgl_inap').value = st.tgl_penginapan || '';
        const inapFlat = document.getElementById('mpd_inap_flat');
        inapFlat.value = formatInputVal(st.biaya_penginapan);
        inapFlat.disabled = parseExactNum(st.penginapan_satuan) > 0;

        const nonSar = document.getElementById('mpdNonSarSection');
        if (nonSar) nonSar.classList.toggle('hidden', isOpsSar());

        mpdDraftLegs = (st.transport_rincian || []).map(function (lg) {
            return { rute: String(lg.rute || ''), tanggal: String(lg.tanggal || ''), nominal: parseExactNum(lg.nominal) };
        });
        renderMpdLegs();
        modalPesertaDetail.showModal();
    }

    if (btnMpdAddLeg) {
        btnMpdAddLeg.addEventListener('click', function () {
            mpdDraftLegs.push({ rute: '', tanggal: '', nominal: 0 });
            renderMpdLegs();
        });
    }
    if (btnMpdSave) {
        btnMpdSave.addEventListener('click', function () {
            const st = rowState.get(mpdActivePegId);
            if (!st) return;
            st.nomor_spd_peserta = document.getElementById('mpd_nomor_spd').value.trim();
            st.nama_bank_snapshot = document.getElementById('mpd_nama_bank').value.trim();
            const newTglUh = document.getElementById('mpd_tgl_uh').value.trim();
            if (newTglUh !== st.tgl_uang_harian) st.tgl_uh_dirty = true;
            st.tgl_uang_harian = newTglUh;

            if (!isOpsSar()) {
                const newTglInap = document.getElementById('mpd_tgl_inap').value.trim();
                if (newTglInap !== st.tgl_penginapan) st.tgl_inap_dirty = true;
                st.tgl_penginapan = newTglInap;
                if (parseExactNum(st.penginapan_satuan) === 0) {
                    st.biaya_penginapan = parseExactNum(document.getElementById('mpd_inap_flat').value);
                }
                st.transport_rincian = mpdDraftLegs.filter(function (lg) {
                    return String(lg.rute || '').trim() !== '' || parseExactNum(lg.nominal) > 0;
                });
                const legInfo = calcLegsTotal(st.transport_rincian);
                if (legInfo.hasAny) st.biaya_transport = legInfo.sum;
            }
            if (modalPesertaDetail && modalPesertaDetail.open) modalPesertaDetail.close();
            renderPesertaTable();
        });
    }

    function renderExcelHeader() {
        const sar = isOpsSar();
        const hr = document.createElement('tr');
        const cols = [
            { txt: 'No', cls: 'w-9 text-center' },
            { txt: 'Pegawai', cls: 'min-w-[180px] text-left' },
            { txt: 'Ikut', cls: 'w-11 text-center' },
            { txt: 'SBU', cls: 'min-w-[115px] text-left' },
            { txt: 'Hari', cls: 'w-16 text-center' },
            { txt: 'Uang Harian/Hr', cls: 'w-28 text-right' },
        ];
        if (!sar) {
            cols.push(
                { txt: 'Mlm', cls: 'w-14 text-center' },
                { txt: 'Inap/Mlm', cls: 'w-28 text-right' },
                { txt: 'Transport', cls: 'w-32 text-right' },
                { txt: 'Biaya Lain', cls: 'w-24 text-right' }
            );
        }
        cols.push(
            { txt: 'No. Rekening', cls: 'min-w-[150px] text-left' },
            { txt: 'Keterangan', cls: 'min-w-[130px] text-left' },
            { txt: 'Total', cls: 'w-28 text-right' },
            { txt: 'Detail', cls: 'w-20 text-center' }
        );
        cols.forEach(function (c) {
            hr.appendChild(createEl('th', 'border border-slate-300 px-2 py-2 dark:border-slate-700 ' + c.cls, c.txt));
        });
        pesertaExcelHead.replaceChildren(hr);

        const orderTxt = sar
            ? 'Urutan kolom Excel (paste dari kolom Hari): Hari ⇥ Uang Harian/Hr ⇥ No. Rekening ⇥ Keterangan'
            : 'Urutan kolom Excel (paste dari kolom Hari): Hari ⇥ Uang Harian/Hr ⇥ Malam ⇥ Inap/Mlm ⇥ Transport ⇥ Biaya Lain ⇥ No. Rekening ⇥ Keterangan';
        if (excelPasteHint) excelPasteHint.textContent = orderTxt;
        if (excelPasteOrderDesc) excelPasteOrderDesc.textContent = orderTxt;
        if (excelPasteStartCol) {
            const prevVal = excelPasteStartCol.value;
            excelPasteStartCol.replaceChildren();
            getPasteColumns().forEach(function (k, i) {
                const opt = document.createElement('option');
                opt.value = String(i);
                opt.textContent = COL_LABELS[k] || k;
                excelPasteStartCol.appendChild(opt);
            });
            if (prevVal && Number(prevVal) < getPasteColumns().length) {
                excelPasteStartCol.value = prevVal;
            }
        }
        if (opsSarOnlyUhBanner) {
            opsSarOnlyUhBanner.classList.toggle('hidden', !sar);
            opsSarOnlyUhBanner.classList.toggle('flex', sar);
        }
    }

    function wirePaste(inp, rowIdx, colKey) {
        inp.setAttribute('data-row-idx', String(rowIdx));
        inp.setAttribute('data-col-key', colKey);
        inp.addEventListener('paste', function (ev) {
            const raw = (ev.clipboardData || window.clipboardData)?.getData('text') || '';
            const isMulti = raw.indexOf('\t') !== -1 || raw.indexOf('\n') !== -1 || raw.indexOf('\r') !== -1;
            const isNumericCol = NUMERIC_PASTE_COLS.has(colKey);
            if (!isMulti && !isNumericCol) return;
            ev.preventDefault();
            const colIdx = getPasteColumns().indexOf(colKey);
            if (colIdx !== -1) applyPasteMatrix(raw, rowIdx, colIdx);
        });
        inp.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Enter' && ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return;
            const delta = ev.key === 'ArrowUp' ? -1 : 1;
            const target = pesertaListEl.querySelector('[data-row-idx="' + (rowIdx + delta) + '"][data-col-key="' + colKey + '"]');
            if (target) {
                ev.preventDefault();
                target.focus();
                if (typeof target.select === 'function') target.select();
            }
        });
    }

    function wireIntCountInput(inp, onVal) {
        inp.inputMode = 'numeric';
        inp.setAttribute('inputmode', 'numeric');
        inp.setAttribute('data-int-input', '1');
        inp.autocomplete = 'off';
        inp.addEventListener('focus', function () {
            if (inp.value === '0' && typeof inp.select === 'function') inp.select();
        });
        inp.addEventListener('input', function () {
            const digits = String(inp.value || '').replace(/\D/g, '');
            inp.value = digits;
            onVal(digits === '' ? 0 : (parseInt(digits, 10) || 0));
        });
        inp.addEventListener('blur', function () {
            const val = parseExactNum(inp.value);
            inp.value = String(val);
            onVal(val);
        });
    }

    function renderPesertaTable() {
        const sar = isOpsSar();
        const list = getActiveParticipants();
        renderExcelHeader();
        pesertaListEl.replaceChildren();
        if (pesertaTableCountBadge) {
            pesertaTableCountBadge.textContent = list.length + ' peserta';
        }

        if (list.length === 0) {
            pesertaTableWrap.classList.add('hidden');
            emptyHint.classList.remove('hidden');
            updateGrandTotal();
            return;
        }
        pesertaTableWrap.classList.remove('hidden');
        emptyHint.classList.add('hidden');

        const cellCls = 'border border-slate-200 px-1.5 py-1.5 align-middle dark:border-slate-700';
        const inpBase = 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100';

        list.forEach(function (entry, idx) {
            const pg = pegawaiMap.get(entry.id) || { nama_lengkap: 'Pegawai', nip: '' };
            const st = ensureDefaultState(entry.id, entry.peran);
            const legInfo = calcLegsTotal(st.transport_rincian);

            const tr = document.createElement('tr');
            tr.dataset.pesertaRow = '1';
            tr.dataset.pegawaiId = String(entry.id);
            tr.dataset.rowIdx = String(idx);
            tr.className = 'hover:bg-amber-50/30 dark:hover:bg-slate-800/40';

            // Row number (all participant fields submitted via single #sppd_peserta_json payload)
            const noTd = createEl('td', cellCls + ' text-center font-mono text-[11px] text-slate-500', String(idx + 1));
            tr.appendChild(noTd);

            // Pegawai
            const pgTd = createEl('td', cellCls);
            const nameLine = createEl('div', 'flex items-center gap-1.5');
            nameLine.appendChild(createEl('span', entry.peran === 'utama'
                ? 'rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                : 'rounded bg-slate-200 px-1.5 py-0.5 text-[9px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200',
                entry.peran === 'utama' ? 'U' : 'P'));
            nameLine.appendChild(createEl('span', 'font-semibold text-slate-900 dark:text-white', pg.nama_lengkap || '-'));
            pgTd.appendChild(nameLine);
            if (pg.nip) pgTd.appendChild(createEl('div', 'font-mono text-[10px] text-slate-400', pg.nip));
            tr.appendChild(pgTd);

            // Ikut Biaya checkbox
            const ikutTd = createEl('td', cellCls + ' text-center');
            const ikutCb = document.createElement('input');
            ikutCb.type = 'checkbox';
            ikutCb.value = '1';
            ikutCb.checked = Number(st.ikut_biaya) === 1;
            ikutCb.className = 'h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500';
            ikutCb.addEventListener('change', function () {
                st.ikut_biaya = ikutCb.checked ? 1 : 0;
                updateGrandTotal();
            });
            ikutTd.appendChild(ikutCb);
            tr.appendChild(ikutTd);

            // SBU picker button
            const sbuTd = createEl('td', cellCls);
            const chosenSbu = st.id_sbu_tarif > 0 ? sbuAllMap.get(st.id_sbu_tarif) : null;
            const sbuBtn = createEl('button', 'w-full truncate rounded border border-slate-300 bg-slate-50 px-2 py-1 text-left text-[10px] font-medium text-slate-700 hover:border-amber-400 hover:bg-amber-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200',
                chosenSbu ? chosenSbu.nama_tarif : 'Pilih SBU...');
            sbuBtn.type = 'button';
            sbuBtn.title = chosenSbu ? chosenSbu.nama_tarif : 'Pilih Tarif SBU';
            sbuBtn.addEventListener('click', function () { openSbuRowPicker(st); });
            sbuTd.appendChild(sbuBtn);
            tr.appendChild(sbuTd);

            // Hari
            const hariTd = createEl('td', cellCls);
            const hariInp = createInput('text', '', Math.floor(parseExactNum(st.jumlah_hari)), inpBase + ' text-center font-mono tabular-nums', { inputmode: 'numeric', 'data-int-input': '1' });
            wireIntCountInput(hariInp, function (val) {
                st.jumlah_hari = val;
                updateGrandTotal();
            });
            wirePaste(hariInp, idx, 'jumlah_hari');
            hariTd.appendChild(hariInp);
            tr.appendChild(hariTd);

            // Uang Harian Satuan
            const uhTd = createEl('td', cellCls);
            const uhInp = createInput('text', '', formatInputVal(st.uang_harian_satuan), inpBase + ' text-right font-mono tabular-nums', { inputmode: 'numeric', 'data-money-input': '1' });
            if (grid && typeof grid.formatMoneyInputLive === 'function') {
                grid.formatMoneyInputLive(uhInp, function (val) {
                    st.uang_harian_satuan = val;
                    updateGrandTotal();
                });
            }
            wirePaste(uhInp, idx, 'uang_harian_satuan');
            uhTd.appendChild(uhInp);
            tr.appendChild(uhTd);

            // Non-Operasi SAR columns
            if (!sar) {
                const mlmTd = createEl('td', cellCls);
                const mlmInp = createInput('text', '', Math.floor(parseExactNum(st.jumlah_malam)), inpBase + ' text-center font-mono tabular-nums', { inputmode: 'numeric', 'data-int-input': '1' });
                wireIntCountInput(mlmInp, function (val) {
                    st.jumlah_malam = val;
                    if (!st.tgl_inap_dirty) st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, st.jumlah_malam);
                    if (parseExactNum(st.penginapan_satuan) > 0) {
                        st.biaya_penginapan = parseExactNum(st.penginapan_satuan) * st.jumlah_malam;
                    }
                    updateGrandTotal();
                });
                wirePaste(mlmInp, idx, 'jumlah_malam');
                mlmTd.appendChild(mlmInp);
                tr.appendChild(mlmTd);

                const inapTd = createEl('td', cellCls);
                const inapInp = createInput('text', '', formatInputVal(st.penginapan_satuan), inpBase + ' text-right font-mono tabular-nums', { inputmode: 'numeric', 'data-money-input': '1' });
                if (grid && typeof grid.formatMoneyInputLive === 'function') {
                    grid.formatMoneyInputLive(inapInp, function (val) {
                        st.penginapan_satuan = val;
                        if (val > 0) {
                            st.biaya_penginapan = val * st.jumlah_malam;
                        }
                        updateGrandTotal();
                    });
                }
                wirePaste(inapInp, idx, 'penginapan_satuan');
                inapTd.appendChild(inapInp);
                tr.appendChild(inapTd);

                const transTd = createEl('td', cellCls);
                const transInp = createInput('text', '', formatInputVal(legInfo.hasAny ? legInfo.sum : st.biaya_transport), inpBase + ' text-right font-mono tabular-nums' + (legInfo.hasAny ? ' bg-slate-100 font-bold dark:bg-slate-800/80' : ''), { inputmode: 'numeric', 'data-money-input': '1' });
                transInp.readOnly = legInfo.hasAny;
                if (grid && typeof grid.formatMoneyInputLive === 'function') {
                    grid.formatMoneyInputLive(transInp, function (val) {
                        if (!legInfo.hasAny) {
                            st.biaya_transport = val;
                            updateGrandTotal();
                        }
                    });
                }
                wirePaste(transInp, idx, 'biaya_transport');
                transTd.appendChild(transInp);
                if (legInfo.hasAny) {
                    const ruteInfo = createEl('div', 'mt-0.5 text-right text-[9px] font-semibold text-amber-700 dark:text-amber-400', st.transport_rincian.length + ' rute (via Detail)');
                    transTd.appendChild(ruteInfo);
                }
                tr.appendChild(transTd);

                const lainTd = createEl('td', cellCls);
                const lainInp = createInput('text', '', formatInputVal(st.biaya_lain), inpBase + ' text-right font-mono tabular-nums', { inputmode: 'numeric', 'data-money-input': '1' });
                if (grid && typeof grid.formatMoneyInputLive === 'function') {
                    grid.formatMoneyInputLive(lainInp, function (val) {
                        st.biaya_lain = val;
                        updateGrandTotal();
                    });
                }
                wirePaste(lainInp, idx, 'biaya_lain');
                lainTd.appendChild(lainInp);
                tr.appendChild(lainTd);
            }

            // No. Rekening
            const rekTd = createEl('td', cellCls);
            const rekInp = createInput('text', '', st.no_rekening_snapshot, inpBase + ' font-mono', { maxlength: 50, placeholder: 'No. Rek' });
            rekInp.addEventListener('input', function () { st.no_rekening_snapshot = rekInp.value; });
            wirePaste(rekInp, idx, 'no_rekening_snapshot');
            rekTd.appendChild(rekInp);
            tr.appendChild(rekTd);

            // Keterangan
            const ketTd = createEl('td', cellCls);
            const ketInp = createInput('text', '', st.keterangan, inpBase, { maxlength: 255, placeholder: 'Catatan' });
            ketInp.addEventListener('input', function () { st.keterangan = ketInp.value; });
            wirePaste(ketInp, idx, 'keterangan');
            ketTd.appendChild(ketInp);
            tr.appendChild(ketTd);

            // Total
            const totTd = createEl('td', cellCls + ' text-right font-mono text-xs font-bold tabular-nums text-slate-900 dark:text-white whitespace-nowrap');
            totTd.dataset.rowTotal = '1';
            totTd.textContent = 'Rp 0';
            tr.appendChild(totTd);

            // Detail / Rute button
            const detTd = createEl('td', cellCls + ' text-center');
            const detBtn = createEl('button', 'rounded border border-slate-300 bg-white px-2 py-1 text-[10px] font-bold text-slate-700 hover:border-amber-400 hover:bg-amber-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200',
                !sar && legInfo.hasAny ? ('Rute (' + st.transport_rincian.length + ')') : 'Detail');
            detBtn.type = 'button';
            detBtn.addEventListener('click', function () { openPesertaDetailModal(entry.id); });
            detTd.appendChild(detBtn);
            tr.appendChild(detTd);

            pesertaListEl.appendChild(tr);
        });

        updateGrandTotal();
    }

    // Excel Bulk Paste Modal
    if (btnOpenExcelPaste && modalExcelPaste) {
        btnOpenExcelPaste.addEventListener('click', function () {
            if (getActiveParticipants().length === 0) {
                notify('Pilih minimal 1 Pegawai Utama terlebih dahulu.', 'warning', 'Peserta Kosong');
                return;
            }
            if (excelPasteTextarea) excelPasteTextarea.value = '';
            modalExcelPaste.showModal();
        });
    }
    if (btnApplyExcelPaste && modalExcelPaste) {
        btnApplyExcelPaste.addEventListener('click', function () {
            const raw = excelPasteTextarea ? excelPasteTextarea.value : '';
            if (!raw.trim()) {
                notify('Tempel data tabel dari Excel terlebih dahulu.', 'warning', 'Data Kosong');
                return;
            }
            const startCol = excelPasteStartCol ? (Number(excelPasteStartCol.value) || 0) : 0;
            applyPasteMatrix(raw, 0, startCol);
            modalExcelPaste.close();
        });
    }
    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const dlg = document.getElementById(btn.dataset.closeModal);
            if (dlg && dlg.open) dlg.close();
        });
    });

    // ---------------------------------------------------------
    // Wizard Validation & Navigation
    // ---------------------------------------------------------
    function parseRawNumber(v) {
        if (grid && typeof grid.parseSignedRupiahInt === 'function') {
            return grid.parseSignedRupiahInt(v);
        }
        const raw = String(v ?? '').trim();
        if (raw === '') return 0;
        const n = Number(raw.replace(',', '.'));
        return isFinite(n) ? n : NaN;
    }

    function findNegativeInputInPanel(step) {
        const panel = document.querySelector('[data-wizard-panel="' + step + '"]');
        if (!panel) return null;
        const numInputs = panel.querySelectorAll('input[type="number"], input[data-money-input], input[data-int-input]');
        for (let i = 0; i < numInputs.length; i++) {
            const inp = numInputs[i];
            if (inp.disabled) continue;
            const n = parseRawNumber(inp.value);
            if (isFinite(n) && n < 0) return inp;
        }
        return null;
    }

    function validateStep(step) {
        if (step === 1) {
            if (!nomorSptInput.value.trim()) { nomorSptInput.focus(); return 'Nomor Sprin / SPT wajib diisi pada Langkah 1.'; }
            if (!parseIsoDate(tglSptInput.value)) { tglSptInput.focus(); return 'Tanggal Sprin / SPT wajib diisi dengan format valid.'; }
            if (!maksudInput.value.trim()) { maksudInput.focus(); return 'Maksud perjalanan dinas wajib diisi pada Langkah 1.'; }
            return '';
        }
        if (step === 2) {
            const d1 = parseIsoDate(tglBerangkatInput.value), d2 = parseIsoDate(tglKembaliInput.value);
            if (!d1 || !d2) { (d1 ? tglKembaliInput : tglBerangkatInput).focus(); return 'Tanggal berangkat dan tanggal kembali wajib diisi.'; }
            if (d2.getTime() < d1.getTime()) { tglKembaliInput.focus(); return 'Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.'; }
            return '';
        }
        if (step === 3) {
            if (Number(utamaSel.value || 0) <= 0) { return 'Pilih 1 Pegawai Utama pada Langkah 3.'; }
            const negInp = findNegativeInputInPanel(3);
            if (negInp) { negInp.focus(); return 'Nominal biaya dan jumlah hari/malam pada Langkah 3 tidak boleh negatif.'; }
            return '';
        }
        if (step === 4) {
            const negInp = findNegativeInputInPanel(4);
            if (negInp) { negInp.focus(); return 'Nilai PPN/PPh pada Langkah 4 tidak boleh negatif.'; }
            return '';
        }
        return '';
    }

    function validateStepSilent(step) {
        if (step === 1) return Boolean(nomorSptInput.value.trim() && parseIsoDate(tglSptInput.value) && maksudInput.value.trim());
        if (step === 2) {
            const d1 = parseIsoDate(tglBerangkatInput.value), d2 = parseIsoDate(tglKembaliInput.value);
            return Boolean(d1 && d2 && d2.getTime() >= d1.getTime());
        }
        if (step === 3) return Number(utamaSel.value || 0) > 0 && findNegativeInputInPanel(3) === null;
        if (step === 4) return findNegativeInputInPanel(4) === null;
        return true;
    }

    function updateWizardTabStyles() {
        document.querySelectorAll('[data-wizard-tab]').forEach(function (tab) {
            const s = Number(tab.dataset.wizardTab);
            const badge = tab.querySelector('[data-step-badge]');
            const isActive = (s === currentStep);
            const isDone = !isActive && s <= maxVisitedStep && s < 4 && validateStepSilent(s);

            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
            tab.setAttribute('tabindex', isActive ? '0' : '-1');
            if (isActive) tab.setAttribute('aria-current', 'step'); else tab.removeAttribute('aria-current');

            tab.className = 'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus:ring-2 focus:ring-amber-500/40 ' + (
                isActive
                    ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-500/20 text-amber-900 dark:border-amber-500 dark:bg-amber-500/15 dark:text-amber-200'
                    : (isDone
                        ? 'border-emerald-200 bg-emerald-50/50 text-emerald-900 hover:border-emerald-300 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200'
                        : 'border-slate-200 bg-slate-50/70 text-slate-600 hover:border-slate-300 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400 dark:hover:border-slate-700')
            );
            if (badge) {
                badge.className = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full font-mono text-xs font-bold transition ' + (
                    isActive ? 'bg-amber-600 text-white' : (isDone ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300')
                );
                badge.textContent = isDone ? '✓' : String(s);
            }
        });
        document.querySelectorAll('[data-wizard-panel]').forEach(function (panel) {
            panel.hidden = (Number(panel.dataset.wizardPanel) !== currentStep);
        });
    }

    function goToStep(target, enforceValidation) {
        const nextStep = Math.max(1, Math.min(4, Number(target)));
        if (nextStep === currentStep) {
            if (nextStep === 4) updateSummaryPanel();
            return;
        }
        if (enforceValidation && nextStep > currentStep) {
            for (let s = currentStep; s < nextStep; s++) {
                const err = validateStep(s);
                if (err) {
                    currentStep = s;
                    updateWizardTabStyles();
                    notify(err, 'warning', 'Lengkapi Langkah ' + s);
                    return;
                }
            }
        }
        currentStep = nextStep;
        if (currentStep > maxVisitedStep) maxVisitedStep = currentStep;
        updateWizardTabStyles();
        if (currentStep === 4) updateSummaryPanel();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    const tabButtons = Array.from(document.querySelectorAll('[data-wizard-tab]'));
    tabButtons.forEach(function (btn, index) {
        btn.addEventListener('click', function () {
            const target = Number(btn.dataset.wizardTab);
            const freeJump = isEdit || target <= maxVisitedStep || target <= currentStep;
            goToStep(target, !freeJump);
        });
        btn.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft') {
                ev.preventDefault();
                tabButtons[(index + (ev.key === 'ArrowRight' ? 1 : -1) + tabButtons.length) % tabButtons.length].focus();
            }
        });
    });
    document.querySelectorAll('[data-wizard-next]').forEach(function (btn) {
        btn.addEventListener('click', function () { goToStep(Number(btn.dataset.wizardNext), true); });
    });
    document.querySelectorAll('[data-wizard-prev]').forEach(function (btn) {
        btn.addEventListener('click', function () { goToStep(Number(btn.dataset.wizardPrev), false); });
    });
    document.querySelectorAll('[data-wizard-jump]').forEach(function (btn) {
        btn.addEventListener('click', function () { goToStep(Number(btn.dataset.wizardJump), false); });
    });

    function buildPesertaJsonPayload() {
        const sar = isOpsSar();
        return getActiveParticipants().map(function (entry) {
            const st = ensureDefaultState(entry.id, entry.peran);
            const legs = sar ? [] : (st.transport_rincian || []).map(function (lg) {
                return {
                    rute: String(lg.rute || ''),
                    tanggal: String(lg.tanggal || ''),
                    nominal: parseExactNum(lg.nominal),
                };
            });
            return {
                id_pegawai: entry.id,
                peran: entry.peran,
                nomor_spd_peserta: String(st.nomor_spd_peserta || ''),
                ikut_biaya: Number(st.ikut_biaya) === 1 ? 1 : 0,
                id_sbu_tarif: Number(st.id_sbu_tarif || 0) || null,
                jumlah_hari: Math.floor(parseExactNum(st.jumlah_hari)),
                jumlah_malam: sar ? 0 : Math.floor(parseExactNum(st.jumlah_malam)),
                uang_harian_satuan: parseExactNum(st.uang_harian_satuan),
                tgl_uang_harian: String(st.tgl_uang_harian || ''),
                penginapan_satuan: sar ? 0 : parseExactNum(st.penginapan_satuan),
                biaya_penginapan: sar ? 0 : parseExactNum(st.biaya_penginapan),
                tgl_penginapan: sar ? '' : String(st.tgl_penginapan || ''),
                biaya_transport: sar ? 0 : parseExactNum(st.biaya_transport),
                transport_rincian: legs,
                biaya_lain: sar ? 0 : parseExactNum(st.biaya_lain),
                no_rekening_snapshot: String(st.no_rekening_snapshot || ''),
                nama_bank_snapshot: String(st.nama_bank_snapshot || ''),
                keterangan: String(st.keterangan || ''),
            };
        });
    }

    form.addEventListener('submit', function (ev) {
        if (overrideCb && !overrideCb.checked) {
            ev.preventDefault();
            overrideCb.focus();
            notify('Centang konfirmasi override Administrator terlebih dahulu.', 'warning', 'Konfirmasi Wajib');
            return;
        }
        for (let s = 1; s <= 4; s++) {
            const err = validateStep(s);
            if (err) {
                ev.preventDefault();
                currentStep = s;
                updateWizardTabStyles();
                validateStep(s);
                notify(err, 'warning', 'Lengkapi Langkah ' + s);
                return;
            }
        }
        syncSptjmAutoDefaults();
        if (sptjmPpnInput && sptjmPpnRawInput) {
            sptjmPpnRawInput.value = String(parseExactNum(sptjmPpnInput.value));
        }
        if (sptjmPphInput && sptjmPphRawInput) {
            sptjmPphRawInput.value = String(parseExactNum(sptjmPphInput.value));
        }
        if (pesertaJsonInput) {
            pesertaJsonInput.value = JSON.stringify(buildPesertaJsonPayload());
        }
    });

    // Wire inputs
    if (subKatInput) subKatInput.addEventListener('input', function () { subKatDirty = true; });
    kategoriSel.addEventListener('change', function () {
        renderPesertaTable();
        if (currentStep === 4) updateSummaryPanel();
    });
    statusSel.addEventListener('change', function () {
        syncStatusSelesaiNote();
        updateGrandTotal();
        if (currentStep === 4) updateSummaryPanel();
    });
    utamaSel.addEventListener('change', function () {
        renderPengikutChips();
        renderPesertaTable();
        if (currentStep === 4) updateSummaryPanel();
    });
    makSel.addEventListener('change', function () {
        const mid = Number(makSel.value || 0);
        const meta = makMeta[mid];
        if (meta && meta.sub_suggested && subKatInput && !subKatDirty) {
            subKatInput.value = meta.sub_suggested;
        }
        updateGrandTotal();
    });
    sbuKotaSel.addEventListener('change', function () {
        const opt = sbuKotaSel.options[sbuKotaSel.selectedIndex];
        if (opt && opt.value && opt.dataset.kota && tujuanInput.value.trim() === '') {
            tujuanInput.value = opt.dataset.kota;
        }
    });
    btnApplyKotaAll.addEventListener('click', function () {
        const sbuId = Number(sbuKotaSel.value || 0);
        const sbu = sbuAllMap.get(sbuId);
        if (!sbu) {
            notify('Pilih Referensi SBU Kota terlebih dahulu di Langkah 2.', 'warning', 'SBU Belum Dipilih');
            return;
        }
        const lama = Math.max(1, computeLamaHari());
        const nights = Math.max(0, lama - 1);
        const rangeUh = formatRentangTanggalSingkat(tglBerangkatInput.value, tglKembaliInput.value);
        const rangeInap = formatRentangPenginapanSingkat(tglBerangkatInput.value, nights);

        pesertaListEl.querySelectorAll('[data-peserta-row]').forEach(function (tr) {
            const st = rowState.get(Number(tr.dataset.pegawaiId));
            if (!st || Number(st.ikut_biaya) !== 1) return;
            st.id_sbu_tarif = sbuId;
            st.jumlah_hari = lama;
            st.uang_harian_satuan = parseExactNum(sbu.uang_harian);
            if (!st.tgl_uh_dirty) st.tgl_uang_harian = rangeUh;
            if (!isOpsSar()) {
                st.jumlah_malam = nights;
                st.penginapan_satuan = parseExactNum(sbu.uang_penginapan);
                st.biaya_penginapan = Math.round(st.penginapan_satuan * nights * 100) / 100;
                if (!st.tgl_inap_dirty) st.tgl_penginapan = rangeInap;
                if (!calcLegsTotal(st.transport_rincian).hasAny) st.biaya_transport = parseExactNum(sbu.uang_transport);
            }
        });
        renderPesertaTable();
    });

    function onDateChange() {
        const days = computeLamaHari();
        if (days > 0) {
            const rangeUh = formatRentangTanggalSingkat(tglBerangkatInput.value, tglKembaliInput.value);
            rowState.forEach(function (st) {
                if (!isEdit && Number(st.jumlah_hari) <= 1) st.jumlah_hari = days;
                if (!st.tgl_uh_dirty) st.tgl_uang_harian = rangeUh;
                if (!st.tgl_inap_dirty && Number(st.jumlah_malam) > 0) {
                    st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, st.jumlah_malam);
                }
            });
            renderPesertaTable();
        }
    }
    tglBerangkatInput.addEventListener('change', onDateChange);
    tglKembaliInput.addEventListener('change', onDateChange);

    if (sptjmPenerimaInput) sptjmPenerimaInput.addEventListener('input', function () { sptjmPenerimaDirty = true; });
    if (sptjmUraianInput) sptjmUraianInput.addEventListener('input', function () { sptjmUraianDirty = true; });
    if (sptjmPpnInput) {
        if (grid && typeof grid.formatMoneyInputLive === 'function') {
            grid.formatMoneyInputLive(sptjmPpnInput, function (val) {
                if (sptjmPpnRawInput) sptjmPpnRawInput.value = String(val);
                if (currentStep === 4) updateSummaryPanel();
            });
        } else {
            sptjmPpnInput.addEventListener('input', function () {
                if (sptjmPpnRawInput) sptjmPpnRawInput.value = String(parseExactNum(sptjmPpnInput.value));
                if (currentStep === 4) updateSummaryPanel();
            });
        }
    }
    if (sptjmPphInput) {
        if (grid && typeof grid.formatMoneyInputLive === 'function') {
            grid.formatMoneyInputLive(sptjmPphInput, function (val) {
                if (sptjmPphRawInput) sptjmPphRawInput.value = String(val);
                if (currentStep === 4) updateSummaryPanel();
            });
        } else {
            sptjmPphInput.addEventListener('input', function () {
                if (sptjmPphRawInput) sptjmPphRawInput.value = String(parseExactNum(sptjmPphInput.value));
                if (currentStep === 4) updateSummaryPanel();
            });
        }
    }
    if (mpdInapFlatInput && grid && typeof grid.formatMoneyInputLive === 'function') {
        grid.formatMoneyInputLive(mpdInapFlatInput);
    }
    if (sptjmTglInput) sptjmTglInput.addEventListener('change', function () { if (currentStep === 4) updateSummaryPanel(); });

    // Initialize
    computeLamaHari();
    syncSuratMeta(false);
    syncStatusSelesaiNote();
    renderPengikutChips();
    renderPesertaTable();
    updateWizardTabStyles();
    if (isEdit) updateSummaryPanel();
});
</script>
