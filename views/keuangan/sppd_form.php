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
$valModeBiaya = SppdModel::resolveModeBiaya($valKat, $trip['mode_biaya'] ?? null);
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
    'modeBiaya' => $valModeBiaya,
    'modeBiayaLabels' => SPPD_MODE_BIAYA_LABELS,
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
    'valSptjmPpn' => $valSptjmPpn,
    'valSptjmPph' => $valSptjmPph,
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
                              ? 'bg-amber-700 text-white'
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

            <!-- Mode Biaya Selector (Khusus Latihan & Siaga Khusus) -->
            <div id="modeBiayaWrap"
                 class="<?= in_array($valKat, ['latihan', 'siaga_khusus'], true) ? 'block' : 'hidden' ?> mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 dark:border-amber-500/35 dark:bg-amber-500/10">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-amber-900 dark:text-amber-200">
                        Skema Pembayaran Biaya (Latihan &amp; Siaga Khusus)
                    </span>
                    <span class="text-[11px] text-amber-800/80 dark:text-amber-300/80">
                        Jaldis Umum selalu Rincian Lengkap; Operasi SAR selalu Uang Harian Saja.
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <?php foreach (SPPD_MODE_BIAYA as $mbKey): ?>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition has-[:checked]:border-amber-600 has-[:checked]:bg-amber-50 has-[:checked]:text-amber-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:has-[:checked]:border-amber-500 dark:has-[:checked]:bg-amber-500/15 dark:has-[:checked]:text-amber-200">
                            <input type="radio" name="mode_biaya" value="<?= SecurityHelper::e($mbKey) ?>"
                                   <?= $valModeBiaya === $mbKey ? 'checked' : '' ?>
                                   class="h-4 w-4 border-slate-300 text-amber-700 focus:ring-amber-600">
                            <div>
                                <div><?= SecurityHelper::e(SPPD_MODE_BIAYA_LABELS[$mbKey] ?? $mbKey) ?></div>
                                <div class="text-[10px] font-normal text-slate-500 dark:text-slate-400">
                                    <?= $mbKey === 'uang_harian' ? 'Hanya membayarkan Uang Harian; non-UH bernilai Rp 0' : 'Uang Harian, Penginapan, Transport &amp; Biaya Lain' ?>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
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
                        Nomor SPD <span class="font-normal text-slate-400">(Otomatis)</span>
                    </label>
                    <input type="text" id="sppd_nomor_spd" name="nomor_spd" maxlength="120"
                           value="<?= SecurityHelper::e($valNomorSpd) ?>"
                           placeholder="Kosongkan = generate otomatis SPD-001/..."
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
                    <div class="h-full w-1/4 rounded-full bg-amber-700"></div>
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
                    <div class="h-full w-2/4 rounded-full bg-amber-700"></div>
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

            <!-- Banner Uang Harian Saja -->
            <div id="opsSarOnlyUhBanner"
                 class="<?= $valModeBiaya === 'uang_harian' ? 'flex' : 'hidden' ?> mb-3 items-start gap-2.5 rounded-xl border border-orange-300 bg-orange-50 px-3.5 py-2.5 text-xs text-orange-900 dark:border-orange-500/40 dark:bg-orange-500/10 dark:text-orange-200">
                <span id="uhOnlyBannerTitle" class="font-bold"><?= $valKat === 'operasi_sar' ? 'Mode Operasi SAR:' : 'Mode Uang Harian Saja:' ?></span>
                <span id="uhOnlyBannerText">Hanya <strong>Uang Harian</strong> yang dibayarkan. Kolom Penginapan, Transportasi, dan Biaya Lain otomatis disembunyikan &amp; bernilai Rp 0 di server.</span>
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
                    <div class="h-full w-3/4 rounded-full bg-amber-700"></div>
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
            <button type="button" data-close-modal="modalExcelPaste" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">×</button>
        </div>
        <div id="excelPasteOrderDesc" class="mb-3 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 font-mono text-[11px] text-sky-900 dark:border-sky-500/35 dark:bg-sky-500/10 dark:text-sky-200"></div>
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <label for="excelPasteStartCol" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Kolom Awal:</label>
            <select id="excelPasteStartCol"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></select>
        </div>
        <textarea id="excelPasteTextarea" rows="8"
                  placeholder="Contoh (angka bulat tanpa titik/koma atau berpemisah ribuan, mis. 530000 atau 530.000):&#10;530000&#10;430000&#10;1.000.000"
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
            <button type="button" data-close-modal="modalSmartImportPegawai" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">×</button>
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
            <button type="button" data-close-modal="modalPesertaDetail" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">×</button>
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
