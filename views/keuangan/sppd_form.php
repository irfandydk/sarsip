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
$valDoc = (int) ($trip['id_doc'] ?? 0);
$valPenomoran = (int) ($trip['id_penomoran'] ?? 0);
$valNomorSpt = (string) ($trip['nomor_spt'] ?? '');
$valNomorSpd = (string) ($trip['nomor_spd'] ?? '');
$valTglSpt = (string) ($trip['tgl_spt'] ?? $todayWita);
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
$valPjPpk = (int) ($trip['id_pejabat_ppk'] ?? ($settings['id_pejabat_ppk'] ?? 0));
$valPjBendahara = (int) ($trip['id_pejabat_bendahara'] ?? ($settings['id_pejabat_bendahara'] ?? 0));
$valKetLain = (string) ($trip['keterangan_lain'] ?? '');
$valStatus = (string) ($trip['status'] ?? 'draft');

$formatInputMoney = static function (float $n): string {
    if ($n == 0.0) {
        return '0';
    }
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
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
    $dKat = trim((string) ($doc['kategori'] ?? 'Arsip'));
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
    $pnKat = trim((string) ($pn['kategori'] ?? 'Penomoran'));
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

$bootPayload = [
    'isEdit' => $isEdit,
    'isLocked' => $isLocked,
    'existingId' => (int) ($trip['id_sppd'] ?? 0),
    'existingStatus' => $valStatus,
    'existingMakId' => $valMak,
    'existingTotal' => (float) ($trip['total_biaya'] ?? 0),
    'selectedPickerVal' => $selectedPickerVal,
    'kategoriLabels' => SPPD_KATEGORI_LABELS,
    'jenisLabels' => SPPD_JENIS_LABELS,
    'statusLabels' => SppdModel::STATUS_LABELS,
    'arsipList' => $arsipBoot,
    'penomoranList' => $penomoranBoot,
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
    1 => ['title' => 'Surat Dasar & Klasifikasi', 'short' => 'Surat Dasar'],
    2 => ['title' => 'Jadwal, Rute & Anggaran', 'short' => 'Jadwal & Rute'],
    3 => ['title' => 'Peserta & Rincian Biaya', 'short' => 'Peserta & Biaya'],
    4 => ['title' => 'SPTJM & Ringkasan', 'short' => 'SPTJM & Cek'],
];
?>
<form id="sppdUnifiedForm" action="<?= SecurityHelper::e($formAction) ?>" method="POST" novalidate class="space-y-5">
    <?= CsrfHelper::field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id_sppd" value="<?= (int) $trip['id_sppd'] ?>">
    <?php endif; ?>

    <!-- Breadcrumbs & Header Bar -->
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-card dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 space-y-1">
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
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                <?= $isEdit ? 'Edit Perjalanan Dinas' : 'Buat Perjalanan Dinas (E-SPPD)' ?>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Alur terpadu 4 langkah untuk SPD Mandiri/Kolektif, Rincian Biaya multi-rute, dan draf SPTJM. Total akhir diverifikasi ulang di server.
            </p>
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url($isEdit ? '?page=sppd_detail&id=' . (int) $trip['id_sppd'] : '?page=sppd_list')) ?>"
           class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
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

    <!-- Live Non-Blocking Pagu Warning (Always visible across steps) -->
    <div id="livePaguWarning" role="alert"
         class="hidden items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span id="livePaguWarningText"></span>
    </div>

    <!-- Interactive Tabs + 4-Step Stepper Wizard Bar -->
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
         STEP 1: Surat Dasar & Klasifikasi
         ============================================================ -->
    <div id="wizard-panel-1" role="tabpanel" aria-labelledby="wizard-tab-1" data-wizard-panel="1" class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">1. Surat Dasar &amp; Klasifikasi Perjalanan</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Pilih surat dasar dari Arsip Surat atau Penomoran Surat belum terarsip (atau isi manual), lalu tentukan jenis SPD dan kategori kegiatan.
                </p>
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

            <!-- Helper note when status === 'selesai' is selected on unlocked trip -->
            <div id="statusSelesaiNote"
                 class="<?= ($valStatus === 'selesai' && !$isLocked) ? 'flex' : 'hidden' ?> mt-4 items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    <strong>Perhatian (Non-Blokir):</strong> Menyimpan dengan status <strong>Selesai</strong> akan otomatis menerbitkan nomor resmi SPTJM <span class="font-mono font-semibold">KU.006/{URUT}/{BULAN}/{UNIT}-{TAHUN}</span> dan langsung mengunci perjalanan ini bagi role Keuangan.
                </span>
            </div>

            <!-- Combined Letter Picker (Searchable Arsip Surat + Penomoran Surat) -->
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <input type="hidden" name="id_doc" id="sppd_id_doc" value="<?= $valDoc > 0 ? $valDoc : '' ?>">
                <input type="hidden" name="id_penomoran" id="sppd_id_penomoran" value="<?= $valPenomoran > 0 ? $valPenomoran : '' ?>">

                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label for="suratPickerSelect" class="text-xs font-bold text-slate-800 dark:text-slate-100">
                        Pilih Surat Dasar (Arsip Surat / Penomoran Surat)
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="suratSourceBadge"
                              class="rounded-full border border-slate-300 bg-white px-2.5 py-0.5 text-[10px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <?= $valDoc > 0 ? 'Sumber: Arsip Surat' : ($valPenomoran > 0 ? 'Sumber: Penomoran Surat' : 'Sumber: Input Manual') ?>
                        </span>
                        <span id="suratFilterCount" class="font-mono text-[10px] text-slate-500 dark:text-slate-400"></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <label for="suratSearchInput" class="sr-only">Cari surat dasar</label>
                        <input type="search" id="suratSearchInput"
                               placeholder="Cari nomor, judul, atau kategori..."
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="lg:col-span-8">
                        <select id="suratPickerSelect"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">-- Input Manual --</option>
                            <optgroup label="Arsip Surat (Sudah Diarsipkan Admin)">
                                <?php foreach ($arsipBoot as $item): ?>
                                    <?php
                                    $optLabel = '[' . $item['kategori'] . '] ' . $item['nomor'] . ' — ' . mb_substr($item['perihal'], 0, 70);
                                    if ($item['usage'] > 0) {
                                        $optLabel .= " [Dipakai {$item['usage']} perjalanan]";
                                    }
                                    ?>
                                    <option value="<?= SecurityHelper::e($item['value']) ?>"
                                            data-source="doc"
                                            data-nomor="<?= SecurityHelper::e($item['nomor']) ?>"
                                            data-tanggal="<?= SecurityHelper::e($item['tanggal']) ?>"
                                            data-perihal="<?= SecurityHelper::e($item['perihal']) ?>"
                                            data-kategori="<?= SecurityHelper::e($item['kategori']) ?>"
                                            data-usage="<?= $item['usage'] ?>"
                                            <?= $selectedPickerVal === $item['value'] ? 'selected' : '' ?>>
                                        <?= SecurityHelper::e($optLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Penomoran Surat (Belum Diarsipkan)">
                                <?php foreach ($penomoranBoot as $item): ?>
                                    <?php
                                    $optLabel = '[' . $item['kategori'] . '] ' . $item['nomor'] . ' — ' . mb_substr($item['perihal'], 0, 70);
                                    if ($item['usage'] > 0) {
                                        $optLabel .= " [Dipakai {$item['usage']} perjalanan]";
                                    }
                                    ?>
                                    <option value="<?= SecurityHelper::e($item['value']) ?>"
                                            data-source="pen"
                                            data-nomor="<?= SecurityHelper::e($item['nomor']) ?>"
                                            data-tanggal="<?= SecurityHelper::e($item['tanggal']) ?>"
                                            data-perihal="<?= SecurityHelper::e($item['perihal']) ?>"
                                            data-kategori="<?= SecurityHelper::e($item['kategori']) ?>"
                                            data-usage="<?= $item['usage'] ?>"
                                            <?= $selectedPickerVal === $item['value'] ? 'selected' : '' ?>>
                                        <?= SecurityHelper::e($optLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                </div>
                <p id="suratUsageNote" class="mt-1.5 hidden text-[11px] font-medium text-amber-700 dark:text-amber-400"></p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Memilih surat akan mengisi otomatis Nomor SPT, Tanggal SPT, dan Maksud Perjalanan (bila masih kosong atau belum diubah manual).
                </p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label for="sppd_nomor_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nomor SPT <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="sppd_nomor_spt" name="nomor_spt" required maxlength="120"
                           value="<?= SecurityHelper::e($valNomorSpt) ?>"
                           placeholder="Mis. SPT-12/KP.01/IV/SARKDI-2026"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_tgl_spt" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal SPT <span class="text-rose-500">*</span>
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
                           placeholder="Bila terpisah dari SPT"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_lembar_ke" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lembar Ke</label>
                    <input type="text" id="sppd_lembar_ke" name="lembar_ke" maxlength="30"
                           value="<?= SecurityHelper::e($valLembarKe) ?>"
                           placeholder="Mis. 1"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="sppd_kode_no" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode No</label>
                    <input type="text" id="sppd_kode_no" name="kode_no" maxlength="50"
                           value="<?= SecurityHelper::e($valKodeNo) ?>"
                           placeholder="Mis. KP.01"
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
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Tentukan tanggal berangkat/kembali (lama hari dihitung inklusif otomatis), rute perjalanan, beban anggaran MAK, serta PPK dan Bendahara.
                </p>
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
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div class="md:col-span-2">
                    <label for="sppd_id_mak" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Akun / MAK Beban Anggaran
                    </label>
                    <select id="sppd_id_mak" name="id_mak"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Akun / MAK (Opsional) --</option>
                        <?php foreach ($makList as $m): ?>
                            <?php $mid = (int) $m['id_mak']; ?>
                            <option value="<?= $mid ?>" <?= $valMak === $mid ? 'selected' : '' ?>>
                                <?= SecurityHelper::e((string) $m['kode_akun'] . ' — ' . (string) $m['uraian'] . ' (TA ' . (int) $m['tahun_anggaran'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sppd_pj_ppk" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Pejabat Pembuat Komitmen (PPK)
                    </label>
                    <select id="sppd_pj_ppk" name="id_pejabat_ppk"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih PPK --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>" <?= $valPjPpk === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                                <?= SecurityHelper::e((string) $pj['nama_lengkap'] . ' (' . (string) $pj['jabatan'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sppd_pj_bendahara" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Bendahara Pengeluaran
                    </label>
                    <select id="sppd_pj_bendahara" name="id_pejabat_bendahara"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Bendahara --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>" <?= $valPjBendahara === (int) $pj['id_pejabat'] ? 'selected' : '' ?>>
                                <?= SecurityHelper::e((string) $pj['nama_lengkap'] . ' (' . (string) $pj['jabatan'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2 lg:col-span-4">
                    <label for="sppd_keterangan_lain" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Lain-lain</label>
                    <input type="text" id="sppd_keterangan_lain" name="keterangan_lain" value="<?= SecurityHelper::e($valKetLain) ?>"
                           placeholder="Catatan tambahan untuk dokumen SPD (opsional)"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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
         STEP 3: Peserta & Rincian Biaya (Multi-Rute Transportasi)
         ============================================================ -->
    <div id="wizard-panel-3" role="tabpanel" aria-labelledby="wizard-tab-3" data-wizard-panel="3" hidden class="space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">3A. Personil Perjalanan Dinas</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Pilih 1 Pegawai Utama dan 0..N Pegawai Pengikut (tersedia untuk mode Mandiri maupun Kolektif).
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <label for="sppd_pegawai_utama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Pegawai Utama <span class="text-rose-500">*</span>
                    </label>
                    <select id="sppd_pegawai_utama" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih 1 Pegawai Utama --</option>
                        <?php foreach ($pegawaiList as $pg): ?>
                            <option value="<?= (int) $pg['id_pegawai'] ?>" <?= $utamaId === (int) $pg['id_pegawai'] ? 'selected' : '' ?>>
                                <?= SecurityHelper::e((string) $pg['nama_lengkap'] . (!empty($pg['nip']) ? ' (' . (string) $pg['nip'] . ')' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Rekening dan nama bank diambil otomatis dari Master Pegawai dan dapat disesuaikan pada kartu peserta di bawah.
                    </p>
                </div>

                <div id="pengikutPickerWrap" class="lg:col-span-7">
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Pegawai Pengikut (0..N, Multi-select)
                        </span>
                        <input type="search" id="pengikutSearch" placeholder="Cari nama / NIP..."
                               class="w-52 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">3B. Rincian Biaya &amp; Multi-Rute Transportasi per Peserta</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Hilangkan centang <strong>Ikut Biaya</strong> jika peserta tidak menerima pembiayaan (seluruh nilainya dinolkan server).
                    </p>
                </div>
                <button type="button" id="btnApplySbuKotaAll"
                        class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-500/35 dark:bg-sky-500/15 dark:text-sky-300">
                    Terapkan Tarif Kota SBU ke Semua
                </button>
            </div>

            <div id="pesertaCostList" class="space-y-4"></div>

            <div id="pesertaEmptyHint" class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Pilih Pegawai Utama di atas untuk menampilkan kartu rincian biaya dan transportasi.
            </div>

            <!-- Live Grand Total & Terbilang -->
            <div class="mt-5 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-500/30 dark:bg-amber-500/10 sm:flex-row sm:items-center sm:justify-between">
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
            <!-- SPTJM Draft Configuration -->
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
                        Nomor resmi <span class="font-mono font-semibold">KU.006/{URUT}/{BULAN}/{UNIT}-{TAHUN}</span> otomatis terbit saat status ditetapkan <strong>Selesai</strong>. Jumlah bruto selalu sama dengan total biaya (PPN/PPh tidak mengurangi bruto).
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
                                <input type="number" id="sppd_sptjm_ppn" name="sptjm_ppn" min="0" step="any"
                                       value="<?= SecurityHelper::e($formatInputMoney($valSptjmPpn)) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="sppd_sptjm_pph" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">PPh (Flat Rp)</label>
                                <input type="number" id="sppd_sptjm_pph" name="sptjm_pph" min="0" step="any"
                                       value="<?= SecurityHelper::e($formatInputMoney($valSptjmPph)) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Live Read-Only Summary Card (Steps 1-3 + SPTJM Preview) -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 xl:col-span-7">
                <div class="mb-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">4B. Ringkasan Perjalanan Dinas</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Periksa kembali seluruh informasi sebelum menyimpan. Klik <strong>Ubah</strong> untuk melompat ke langkah terkait.
                    </p>
                </div>

                <div class="space-y-4 text-xs">
                    <!-- Summary Block 1 -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-bold text-slate-800 dark:text-slate-100">1. Surat Dasar &amp; Klasifikasi</span>
                            <button type="button" data-wizard-jump="1" class="text-[11px] font-bold text-amber-700 hover:underline dark:text-amber-400">Ubah</button>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-1.5 sm:grid-cols-2">
                            <div><dt class="text-slate-500 dark:text-slate-400">Jenis / Kategori</dt><dd id="sumJenisKat" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Status</dt><dd id="sumStatus" class="font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Nomor &amp; Tgl SPT</dt><dd id="sumNomorTglSpt" class="font-mono font-semibold text-slate-900 dark:text-white">-</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Sumber Surat</dt><dd id="sumSumberSurat" class="font-semibold text-slate-700 dark:text-slate-200">-</dd></div>
                            <div class="sm:col-span-2"><dt class="text-slate-500 dark:text-slate-400">Maksud Perjalanan</dt><dd id="sumMaksud" class="text-slate-800 dark:text-slate-200">-</dd></div>
                        </dl>
                    </div>

                    <!-- Summary Block 2 -->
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

                    <!-- Summary Block 3 -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-bold text-slate-800 dark:text-slate-100">3. Peserta &amp; Biaya</span>
                            <button type="button" data-wizard-jump="3" class="text-[11px] font-bold text-amber-700 hover:underline dark:text-amber-400">Ubah</button>
                        </div>
                        <div id="sumPesertaCount" class="mb-2 font-semibold text-slate-700 dark:text-slate-200">-</div>
                        <ul id="sumPesertaList" class="divide-y divide-slate-200/80 dark:divide-slate-700/80"></ul>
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

        <!-- Step 4 Footer Navigation -->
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

    const BULAN_INDO = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const BULAN_SINGKAT = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    const pegawaiMap = new Map();
    (boot.pegawai || []).forEach(function (p) { pegawaiMap.set(Number(p.id_pegawai), p); });

    const sbuKotaList = Array.isArray(boot.sbuKota) ? boot.sbuKota : [];
    const sbuUangSakuList = Array.isArray(boot.sbuUangSaku) ? boot.sbuUangSaku : [];
    const sbuAllMap = new Map();
    sbuKotaList.forEach(function (s) { sbuAllMap.set(Number(s.id_sbu), s); });
    sbuUangSakuList.forEach(function (s) { sbuAllMap.set(Number(s.id_sbu), s); });

    const arsipList = Array.isArray(boot.arsipList) ? boot.arsipList : [];
    const penomoranList = Array.isArray(boot.penomoranList) ? boot.penomoranList : [];
    const letterIndex = new Map();
    arsipList.forEach(function (item) { letterIndex.set(item.value, item); });
    penomoranList.forEach(function (item) { letterIndex.set(item.value, item); });

    const makSerapan = boot.makSerapan || {};
    const isEdit = Boolean(boot.isEdit);
    const isLocked = Boolean(boot.isLocked);
    const existingId = Number(boot.existingId || 0);
    const existingStatus = String(boot.existingStatus || 'draft');
    const kategoriLabels = boot.kategoriLabels || {};
    const jenisLabels = boot.jenisLabels || {};
    const statusLabels = boot.statusLabels || {};

    // Participant state keyed by id_pegawai so edits persist across tab switches & toggles
    const rowState = new Map();
    (boot.existingPeserta || []).forEach(function (p) {
        const legs = Array.isArray(p.transport_rincian)
            ? p.transport_rincian.map(function (lg) {
                return {
                    rute: String(lg.rute || ''),
                    tanggal: String(lg.tanggal || ''),
                    nominal: parseExactNum(lg.nominal),
                };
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

    const suratSearchInput = document.getElementById('suratSearchInput');
    const suratPickerSelect = document.getElementById('suratPickerSelect');
    const suratSourceBadge = document.getElementById('suratSourceBadge');
    const suratFilterCount = document.getElementById('suratFilterCount');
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
    const pengikutSearch = document.getElementById('pengikutSearch');
    const pesertaListEl = document.getElementById('pesertaCostList');
    const emptyHint = document.getElementById('pesertaEmptyHint');
    const btnApplyKotaAll = document.getElementById('btnApplySbuKotaAll');
    const grandTotalEl = document.getElementById('liveGrandTotal');
    const terbilangEl = document.getElementById('liveTerbilangText');
    const paguWarningEl = document.getElementById('livePaguWarning');
    const paguWarningText = document.getElementById('livePaguWarningText');

    const sptjmTglInput = document.getElementById('sppd_sptjm_tgl');
    const sptjmPenerimaInput = document.getElementById('sppd_sptjm_penerima');
    const sptjmUraianInput = document.getElementById('sppd_sptjm_uraian');
    const sptjmPpnInput = document.getElementById('sppd_sptjm_ppn');
    const sptjmPphInput = document.getElementById('sppd_sptjm_pph');

    let lastAutoMaksud = '';
    let sptjmPenerimaDirty = Boolean(sptjmPenerimaInput && sptjmPenerimaInput.value.trim() !== '');
    let sptjmUraianDirty = Boolean(sptjmUraianInput && sptjmUraianInput.value.trim() !== '');
    let currentStep = 1;
    let maxVisitedStep = isEdit ? 4 : 1;
    let totalTripCost = 0;

    function notifyWarning(msg, title) {
        if (typeof window.showToast === 'function') {
            window.showToast(String(msg || ''), 'warning', String(title || 'Periksa Kembali'));
        }
    }

    function parseExactNum(v) {
        if (v === null || v === undefined || v === '') return 0;
        if (typeof v === 'number') {
            return isFinite(v) && v >= 0 ? Math.round(v * 100) / 100 : 0;
        }
        const cleaned = String(v).trim().replace(',', '.').replace(/[^\d.-]/g, '');
        const n = Number(cleaned);
        return isFinite(n) && n >= 0 ? Math.round(n * 100) / 100 : 0;
    }

    function formatInputVal(n) {
        const val = parseExactNum(n);
        if (val === 0) return '0';
        const hasFrac = Math.abs(val - Math.trunc(val)) > 0.001;
        return hasFrac ? val.toFixed(2).replace(/\.?0+$/, '') : String(Math.trunc(val));
    }

    function formatRp(num) {
        const val = parseExactNum(num);
        const hasFrac = Math.abs(val - Math.trunc(val)) > 0.001;
        return 'Rp ' + val.toLocaleString('id-ID', {
            minimumFractionDigits: hasFrac ? 2 : 0,
            maximumFractionDigits: hasFrac ? 2 : 0,
        });
    }

    function parseIsoDate(str) {
        const s = String(str || '').trim();
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
        if (!m) return null;
        const y = Number(m[1]);
        const mo = Number(m[2]);
        const d = Number(m[3]);
        const dt = new Date(Date.UTC(y, mo - 1, d));
        if (dt.getUTCFullYear() !== y || dt.getUTCMonth() + 1 !== mo || dt.getUTCDate() !== d) {
            return null;
        }
        return dt;
    }

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function formatIndoFull(ymd) {
        const dt = parseIsoDate(ymd);
        if (!dt) return ymd || '-';
        return dt.getUTCDate() + ' ' + (BULAN_INDO[dt.getUTCMonth() + 1] || '') + ' ' + dt.getUTCFullYear();
    }

    function formatIndoSingkat(ymd) {
        const dt = parseIsoDate(ymd);
        if (!dt) return '';
        return pad2(dt.getUTCDate()) + ' ' + (BULAN_SINGKAT[dt.getUTCMonth() + 1] || '') + ' ' + dt.getUTCFullYear();
    }

    // Mirrors DateHelper::formatRentangTanggalSingkat()
    function formatRentangTanggalSingkat(startYmd, endYmd) {
        let dStart = parseIsoDate(startYmd);
        let dEnd = parseIsoDate(endYmd);
        if (!dStart || !dEnd) return '';
        if (dEnd.getTime() < dStart.getTime()) {
            const tmp = dStart; dStart = dEnd; dEnd = tmp;
        }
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
        return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' ' + dStart.getUTCFullYear()
            + ' s.d ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
    }

    // Mirrors DateHelper::formatRentangPenginapanSingkat()
    function formatRentangPenginapanSingkat(startYmd, jumlahMalam) {
        const nights = Math.floor(parseExactNum(jumlahMalam));
        if (nights <= 0) return '';
        const dStart = parseIsoDate(startYmd);
        if (!dStart) return '';
        if (nights === 1) {
            return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + (BULAN_SINGKAT[dStart.getUTCMonth() + 1] || '') + ' ' + dStart.getUTCFullYear();
        }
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
            return 'Tanggal ' + pad2(dStart.getUTCDate()) + ' ' + bStart + ' ' + dStart.getUTCFullYear()
                + ' dan ' + pad2(dEnd.getUTCDate()) + ' ' + bEnd + ' ' + dEnd.getUTCFullYear();
        }
        const dEnd = new Date(dStart.getTime() + (nights - 1) * 86400000);
        const endIso = dEnd.getUTCFullYear() + '-' + pad2(dEnd.getUTCMonth() + 1) + '-' + pad2(dEnd.getUTCDate());
        return formatRentangTanggalSingkat(startYmd, endIso);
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
        if (senPart > 0) {
            words += ' koma ' + kataTerbilang(senPart).replace(/\s+/g, ' ').trim();
        }
        return words.charAt(0).toUpperCase() + words.slice(1) + ' rupiah';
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
        if (utamaId > 0) list.push({ id: utamaId, peran: 'utama' });
        document.querySelectorAll('.pengikut-checkbox:checked').forEach(function (cb) {
            const id = Number(cb.value);
            if (id > 0 && id !== utamaId) list.push({ id: id, peran: 'pengikut' });
        });
        return list;
    }

    function calcLegsTotal(legs) {
        let sum = 0;
        let hasAny = false;
        (legs || []).forEach(function (lg) {
            const nom = parseExactNum(lg.nominal);
            if (String(lg.rute || '').trim() !== '' || String(lg.tanggal || '').trim() !== '' || nom > 0) {
                hasAny = true;
            }
            sum += nom;
        });
        return { sum: Math.round(sum * 100) / 100, hasAny: hasAny };
    }

    function calcRowTotals(st) {
        if (Number(st.ikut_biaya) !== 1) {
            return { uhTotal: 0, inapTotal: 0, transTotal: 0, lainTotal: 0, total: 0, hasLegs: false };
        }
        const uhTotal = Math.round(parseExactNum(st.jumlah_hari) * parseExactNum(st.uang_harian_satuan) * 100) / 100;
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
                if (attrs[k] !== undefined && attrs[k] !== null) {
                    inp.setAttribute(k, String(attrs[k]));
                }
            });
        }
        return inp;
    }

    // ---------------------------------------------------------
    // Combined Letter Picker (Safe DOM filtering preserving optgroups)
    // ---------------------------------------------------------
    function buildLetterOption(item, currentVal) {
        const opt = document.createElement('option');
        opt.value = item.value;
        opt.dataset.source = item.source;
        opt.dataset.nomor = item.nomor;
        opt.dataset.tanggal = item.tanggal;
        opt.dataset.perihal = item.perihal;
        opt.dataset.kategori = item.kategori;
        opt.dataset.usage = String(item.usage || 0);
        const perihalShort = item.perihal.length > 70 ? item.perihal.slice(0, 70) + '…' : item.perihal;
        let label = '[' + item.kategori + '] ' + item.nomor + ' — ' + perihalShort;
        if (item.usage > 0) {
            label += ' [Dipakai ' + item.usage + ' perjalanan]';
        }
        opt.textContent = label;
        if (currentVal && currentVal === item.value) {
            opt.selected = true;
        }
        return opt;
    }

    function rebuildSuratPicker(query) {
        const q = String(query || '').trim().toLowerCase();
        const currentVal = suratPickerSelect.value || (idDocInput.value ? 'doc:' + idDocInput.value : (idPenomoranInput.value ? 'pen:' + idPenomoranInput.value : ''));

        const matches = function (item) {
            if (q === '') return true;
            const hay = (item.kategori + ' ' + item.nomor + ' ' + item.perihal).toLowerCase();
            return hay.includes(q);
        };

        const filteredArsip = arsipList.filter(function (it) { return matches(it) || it.value === currentVal; });
        const filteredPen = penomoranList.filter(function (it) { return matches(it) || it.value === currentVal; });

        const frag = document.createDocumentFragment();
        const manualOpt = document.createElement('option');
        manualOpt.value = '';
        manualOpt.textContent = '-- Input Manual --';
        if (!currentVal) manualOpt.selected = true;
        frag.appendChild(manualOpt);

        if (filteredArsip.length > 0) {
            const grpA = document.createElement('optgroup');
            grpA.label = 'Arsip Surat (Sudah Diarsipkan Admin)';
            filteredArsip.forEach(function (it) { grpA.appendChild(buildLetterOption(it, currentVal)); });
            frag.appendChild(grpA);
        }
        if (filteredPen.length > 0) {
            const grpP = document.createElement('optgroup');
            grpP.label = 'Penomoran Surat (Belum Diarsipkan)';
            filteredPen.forEach(function (it) { grpP.appendChild(buildLetterOption(it, currentVal)); });
            frag.appendChild(grpP);
        }

        suratPickerSelect.replaceChildren(frag);
        const totalAll = arsipList.length + penomoranList.length;
        const shownCount = filteredArsip.length + filteredPen.length;
        if (suratFilterCount) {
            suratFilterCount.textContent = q === '' ? (totalAll + ' surat tersedia') : ('Menampilkan ' + shownCount + ' dari ' + totalAll);
        }
    }

    function syncSuratMeta(shouldAutofill) {
        const val = suratPickerSelect.value || '';
        const item = letterIndex.get(val) || null;
        if (!item) {
            if (shouldAutofill) {
                idDocInput.value = '';
                idPenomoranInput.value = '';
                if (suratSourceBadge) suratSourceBadge.textContent = 'Sumber: Input Manual';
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

    // ---------------------------------------------------------
    // Status Selesai Warning Note
    // ---------------------------------------------------------
    function syncStatusSelesaiNote() {
        if (!statusSelesaiNote) return;
        const show = statusSel.value === 'selesai' && !isLocked;
        statusSelesaiNote.classList.toggle('hidden', !show);
        statusSelesaiNote.classList.toggle('flex', show);
    }

    // ---------------------------------------------------------
    // Live Grand Total, Pagu Warning & Step 4 Auto-Defaults
    // ---------------------------------------------------------
    function syncSptjmAutoDefaults() {
        if (isLocked) return;
        const active = getActiveParticipants();
        if (sptjmPenerimaInput && !sptjmPenerimaDirty) {
            if (active.length === 0) {
                sptjmPenerimaInput.value = '';
            } else {
                const pgUtama = pegawaiMap.get(active[0].id) || {};
                const namaUtama = String(pgUtama.nama_lengkap || 'Penerima');
                sptjmPenerimaInput.value = active.length > 1
                    ? (namaUtama + ' dkk (' + active.length + ' orang)')
                    : namaUtama;
            }
        }
        if (sptjmUraianInput && !sptjmUraianDirty) {
            const katLabel = kategoriLabels[kategoriSel.value] || kategoriSel.value;
            const maksud = maksudInput.value.trim();
            const noSpt = nomorSptInput.value.trim();
            if (maksud || noSpt) {
                sptjmUraianInput.value = 'Pembayaran ' + katLabel
                    + (maksud ? ' — ' + maksud : '')
                    + (noSpt ? ' (SPT: ' + noSpt + ')' : '');
            }
        }
    }

    function updateGrandTotal() {
        let total = 0;
        pesertaListEl.querySelectorAll('[data-peserta-card]').forEach(function (card) {
            const id = Number(card.dataset.pegawaiId);
            const st = rowState.get(id);
            if (!st) return;
            const calc = calcRowTotals(st);
            const ikut = Number(st.ikut_biaya) === 1;
            card.classList.toggle('opacity-60', !ikut);

            const subEl = card.querySelector('[data-card-subtotal]');
            if (subEl) subEl.textContent = formatRp(calc.total);
            const uhSubEl = card.querySelector('[data-uh-subtotal]');
            if (uhSubEl) uhSubEl.textContent = formatRp(calc.uhTotal);
            const inapSubEl = card.querySelector('[data-inap-subtotal]');
            if (inapSubEl) inapSubEl.textContent = formatRp(calc.inapTotal);
            const transSubEl = card.querySelector('[data-trans-subtotal]');
            if (transSubEl) transSubEl.textContent = formatRp(calc.transTotal);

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

    function updateSummaryPanel() {
        syncSptjmAutoDefaults();
        const jenis = getJenis();
        const setEl = function (id, txt) {
            const el = document.getElementById(id);
            if (el) el.textContent = String(txt || '-');
        };
        setEl('sumJenisKat', (jenisLabels[jenis] || jenis) + ' · ' + (kategoriLabels[kategoriSel.value] || kategoriSel.value));
        setEl('sumStatus', statusLabels[statusSel.value] || statusSel.value);
        setEl('sumNomorTglSpt', (nomorSptInput.value.trim() || '(Belum diisi)') + ' · ' + formatIndoFull(tglSptInput.value));
        const srcItem = letterIndex.get(suratPickerSelect.value || '');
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
        setEl('sumMak', makSel.value ? makSel.options[makSel.selectedIndex].textContent : 'Belum dipilih');
        setEl('sumPpk', ppkSel.value ? ppkSel.options[ppkSel.selectedIndex].textContent : 'Belum dipilih');
        setEl('sumBendahara', bendaharaSel.value ? bendaharaSel.options[bendaharaSel.selectedIndex].textContent : 'Belum dipilih');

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
                const nameSpan = createEl('span', 'font-semibold text-slate-900 dark:text-white', pg.nama_lengkap || 'Pegawai');
                const roleSpan = createEl('span', 'ml-1.5 rounded px-1.5 py-0.5 text-[10px] font-bold ' + (entry.peran === 'utama' ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300'), entry.peran === 'utama' ? 'Utama' : 'Pengikut');
                left.appendChild(nameSpan);
                left.appendChild(roleSpan);
                if (Number(st.ikut_biaya) !== 1) {
                    left.appendChild(createEl('span', 'ml-1.5 text-[10px] text-slate-400', '(Tidak ikut biaya)'));
                } else if (calc.hasLegs) {
                    left.appendChild(createEl('span', 'ml-1.5 text-[10px] text-slate-500', '(' + st.transport_rincian.length + ' rute transport)'));
                }
                const right = createEl('span', 'font-mono text-xs font-bold tabular-nums ' + (Number(st.ikut_biaya) === 1 ? 'text-slate-900 dark:text-white' : 'text-slate-400'), formatRp(calc.total));
                li.appendChild(left);
                li.appendChild(right);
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
    // Participant Cards & Dynamic Multi-Leg Transport Rows
    // ---------------------------------------------------------
    function buildSbuSelect(idx, st) {
        const sel = document.createElement('select');
        sel.name = 'peserta[' + idx + '][id_sbu_tarif]';
        sel.className = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';

        const blank = document.createElement('option');
        blank.value = '';
        blank.textContent = '-- Manual / Pilih SBU --';
        sel.appendChild(blank);

        const activeKat = kategoriSel.value;
        const katGroup = document.createElement('optgroup');
        katGroup.label = 'Uang Saku (' + (kategoriLabels[activeKat] || activeKat) + ')';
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

    function renderPesertaCards() {
        const list = getActiveParticipants();
        pesertaListEl.replaceChildren();

        if (list.length === 0) {
            emptyHint.classList.remove('hidden');
            updateGrandTotal();
            return;
        }
        emptyHint.classList.add('hidden');

        list.forEach(function (entry, idx) {
            const pg = pegawaiMap.get(entry.id) || { nama_lengkap: 'Pegawai', nip: '' };
            const st = ensureDefaultState(entry.id, entry.peran);

            const card = createEl('article', 'rounded-xl border border-slate-200 bg-slate-50/50 p-4 transition-opacity dark:border-slate-700 dark:bg-slate-800/30');
            card.dataset.pesertaCard = '1';
            card.dataset.pegawaiId = String(entry.id);

            card.appendChild(createInput('hidden', 'peserta[' + idx + '][id_pegawai]', entry.id, ''));
            card.appendChild(createInput('hidden', 'peserta[' + idx + '][peran]', entry.peran, ''));

            // Card Header
            const header = createEl('div', 'mb-3 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 pb-3 dark:border-slate-700/80');
            const titleWrap = createEl('div', 'min-w-0');
            const badgeRow = createEl('div', 'flex flex-wrap items-center gap-2');
            badgeRow.appendChild(createEl(
                'span',
                entry.peran === 'utama'
                    ? 'rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                    : 'rounded bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200',
                entry.peran === 'utama' ? 'Utama' : 'Pengikut'
            ));
            badgeRow.appendChild(createEl('span', 'text-sm font-bold text-slate-900 dark:text-white', pg.nama_lengkap || '-'));
            titleWrap.appendChild(badgeRow);
            if (pg.nip || pg.pangkat_golongan) {
                const subMeta = [pg.nip ? 'NIP ' + pg.nip : '', pg.pangkat_golongan || ''].filter(Boolean).join(' · ');
                titleWrap.appendChild(createEl('div', 'mt-0.5 font-mono text-[10px] text-slate-500 dark:text-slate-400', subMeta));
            }
            header.appendChild(titleWrap);

            const rightControls = createEl('div', 'flex flex-wrap items-center gap-4');
            const ikutLabel = createEl('label', 'inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200');
            const ikutCb = document.createElement('input');
            ikutCb.type = 'checkbox';
            ikutCb.name = 'peserta[' + idx + '][ikut_biaya]';
            ikutCb.value = '1';
            ikutCb.checked = Number(st.ikut_biaya) === 1;
            ikutCb.className = 'h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500';
            ikutCb.addEventListener('change', function () {
                st.ikut_biaya = ikutCb.checked ? 1 : 0;
                updateGrandTotal();
            });
            ikutLabel.appendChild(ikutCb);
            ikutLabel.appendChild(document.createTextNode('Ikut Biaya'));
            rightControls.appendChild(ikutLabel);

            const subWrap = createEl('div', 'text-right');
            subWrap.appendChild(createEl('div', 'text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400', 'Subtotal'));
            const subVal = createEl('div', 'font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white', 'Rp 0');
            subVal.dataset.cardSubtotal = '1';
            subWrap.appendChild(subVal);
            rightControls.appendChild(subWrap);
            header.appendChild(rightControls);
            card.appendChild(header);

            // Row 1: Meta (SBU, No SPD Peserta, Rekening, Bank, Keterangan)
            const metaGrid = createEl('div', 'mb-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5');
            const makeLabeledField = function (labelText, child) {
                const wrap = createEl('div', '');
                wrap.appendChild(createEl('label', 'mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400', labelText));
                wrap.appendChild(child);
                return wrap;
            };
            const sbuSel = buildSbuSelect(idx, st);
            metaGrid.appendChild(makeLabeledField('Tarif SBU (Auto-Fill)', sbuSel));

            const spdOpt = createInput('text', 'peserta[' + idx + '][nomor_spd_peserta]', st.nomor_spd_peserta,
                'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'Opsional', maxlength: 120 });
            spdOpt.addEventListener('input', function () { st.nomor_spd_peserta = spdOpt.value; });
            metaGrid.appendChild(makeLabeledField('No. SPD Peserta', spdOpt));

            const rekInp = createInput('text', 'peserta[' + idx + '][no_rekening_snapshot]', st.no_rekening_snapshot,
                'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'No. Rekening', maxlength: 50 });
            rekInp.addEventListener('input', function () { st.no_rekening_snapshot = rekInp.value; });
            metaGrid.appendChild(makeLabeledField('No. Rekening', rekInp));

            const bankInp = createInput('text', 'peserta[' + idx + '][nama_bank_snapshot]', st.nama_bank_snapshot,
                'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'BRI / BNI / Mandiri', maxlength: 80 });
            bankInp.addEventListener('input', function () { st.nama_bank_snapshot = bankInp.value; });
            metaGrid.appendChild(makeLabeledField('Nama Bank', bankInp));

            const ketInp = createInput('text', 'peserta[' + idx + '][keterangan]', st.keterangan,
                'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'Catatan baris', maxlength: 255 });
            ketInp.addEventListener('input', function () { st.keterangan = ketInp.value; });
            metaGrid.appendChild(makeLabeledField('Keterangan', ketInp));
            card.appendChild(metaGrid);

            // Row 2: Uang Harian & Penginapan & Biaya Lain
            const costGrid = createEl('div', 'grid grid-cols-1 gap-3 lg:grid-cols-12');

            // Uang Harian box
            const uhBox = createEl('div', 'rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900 lg:col-span-5');
            const uhHead = createEl('div', 'mb-2 flex items-center justify-between');
            uhHead.appendChild(createEl('span', 'text-[11px] font-bold text-slate-800 dark:text-slate-100', 'Uang Harian'));
            const uhSub = createEl('span', 'font-mono text-[11px] font-bold text-amber-700 tabular-nums dark:text-amber-400', 'Rp 0');
            uhSub.dataset.uhSubtotal = '1';
            uhHead.appendChild(uhSub);
            uhBox.appendChild(uhHead);

            const uhFields = createEl('div', 'grid grid-cols-12 gap-2');
            const hariWrap = createEl('div', 'col-span-4');
            hariWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Hari'));
            const hariInp = createInput('number', 'peserta[' + idx + '][jumlah_hari]', Math.floor(parseExactNum(st.jumlah_hari)),
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-center font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 1 });
            hariInp.addEventListener('input', function () {
                st.jumlah_hari = Math.floor(parseExactNum(hariInp.value));
                updateGrandTotal();
            });
            hariWrap.appendChild(hariInp);
            uhFields.appendChild(hariWrap);

            const uhSatWrap = createEl('div', 'col-span-8');
            uhSatWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Satuan (Rp)'));
            const uhSatInp = createInput('number', 'peserta[' + idx + '][uang_harian_satuan]', formatInputVal(st.uang_harian_satuan),
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 'any' });
            uhSatInp.addEventListener('input', function () {
                st.uang_harian_satuan = parseExactNum(uhSatInp.value);
                updateGrandTotal();
            });
            uhSatWrap.appendChild(uhSatInp);
            uhFields.appendChild(uhSatWrap);

            const tglUhWrap = createEl('div', 'col-span-12');
            tglUhWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Teks Tanggal Uang Harian (editable)'));
            const tglUhInp = createInput('text', 'peserta[' + idx + '][tgl_uang_harian]', st.tgl_uang_harian,
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'Mis. Tanggal 06 s.d 08 Okt 2026', maxlength: 120 });
            tglUhInp.addEventListener('input', function () {
                st.tgl_uang_harian = tglUhInp.value;
                st.tgl_uh_dirty = true;
            });
            tglUhWrap.appendChild(tglUhInp);
            uhFields.appendChild(tglUhWrap);
            uhBox.appendChild(uhFields);
            costGrid.appendChild(uhBox);

            // Penginapan box
            const inapBox = createEl('div', 'rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900 lg:col-span-5');
            const inapHead = createEl('div', 'mb-2 flex items-center justify-between');
            inapHead.appendChild(createEl('span', 'text-[11px] font-bold text-slate-800 dark:text-slate-100', 'Penginapan'));
            const inapSub = createEl('span', 'font-mono text-[11px] font-bold text-amber-700 tabular-nums dark:text-amber-400', 'Rp 0');
            inapSub.dataset.inapSubtotal = '1';
            inapHead.appendChild(inapSub);
            inapBox.appendChild(inapHead);

            const inapFields = createEl('div', 'grid grid-cols-12 gap-2');
            const malamWrap = createEl('div', 'col-span-3');
            malamWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Malam'));
            const malamInp = createInput('number', 'peserta[' + idx + '][jumlah_malam]', Math.floor(parseExactNum(st.jumlah_malam)),
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-center font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 1 });
            malamWrap.appendChild(malamInp);
            inapFields.appendChild(malamWrap);

            const inapSatWrap = createEl('div', 'col-span-5');
            inapSatWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Satuan/Mlm (Rp)'));
            const inapSatInp = createInput('number', 'peserta[' + idx + '][penginapan_satuan]', formatInputVal(st.penginapan_satuan),
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 'any' });
            inapSatWrap.appendChild(inapSatInp);
            inapFields.appendChild(inapSatWrap);

            const inapFlatWrap = createEl('div', 'col-span-4');
            inapFlatWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Total Flat'));
            const inapFlatInp = createInput('number', 'peserta[' + idx + '][biaya_penginapan]', formatInputVal(st.biaya_penginapan),
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 'any' });
            inapFlatWrap.appendChild(inapFlatInp);
            inapFields.appendChild(inapFlatWrap);

            const tglInapWrap = createEl('div', 'col-span-12');
            tglInapWrap.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Teks Tanggal Penginapan (editable)'));
            const tglInapInp = createInput('text', 'peserta[' + idx + '][tgl_penginapan]', st.tgl_penginapan,
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { placeholder: 'Mis. Tanggal 06 dan 07 Okt 2026', maxlength: 120 });
            tglInapInp.addEventListener('input', function () {
                st.tgl_penginapan = tglInapInp.value;
                st.tgl_inap_dirty = true;
            });
            tglInapWrap.appendChild(tglInapInp);
            inapFields.appendChild(tglInapWrap);
            inapBox.appendChild(inapFields);

            const syncPenginapanLock = function () {
                const useUnit = parseExactNum(st.penginapan_satuan) > 0;
                if (useUnit) {
                    const tot = Math.round(parseExactNum(st.penginapan_satuan) * parseExactNum(st.jumlah_malam) * 100) / 100;
                    st.biaya_penginapan = tot;
                    inapFlatInp.value = formatInputVal(tot);
                }
                inapFlatInp.readOnly = useUnit;
                inapFlatInp.classList.toggle('bg-slate-100', useUnit);
                inapFlatInp.classList.toggle('dark:bg-slate-800/80', useUnit);
                inapFlatInp.classList.toggle('font-bold', useUnit);
            };
            malamInp.addEventListener('input', function () {
                st.jumlah_malam = Math.floor(parseExactNum(malamInp.value));
                if (!st.tgl_inap_dirty) {
                    st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, st.jumlah_malam);
                    tglInapInp.value = st.tgl_penginapan;
                }
                syncPenginapanLock();
                updateGrandTotal();
            });
            inapSatInp.addEventListener('input', function () {
                st.penginapan_satuan = parseExactNum(inapSatInp.value);
                syncPenginapanLock();
                updateGrandTotal();
            });
            inapFlatInp.addEventListener('input', function () {
                if (parseExactNum(st.penginapan_satuan) === 0) {
                    st.biaya_penginapan = parseExactNum(inapFlatInp.value);
                    updateGrandTotal();
                }
            });
            syncPenginapanLock();
            costGrid.appendChild(inapBox);

            // Biaya Lain-lain box
            const lainBox = createEl('div', 'rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900 lg:col-span-2');
            lainBox.appendChild(createEl('div', 'mb-2 text-[11px] font-bold text-slate-800 dark:text-slate-100', 'Biaya Lain-lain'));
            lainBox.appendChild(createEl('label', 'mb-0.5 block text-[10px] text-slate-500', 'Nominal (Rp)'));
            const lainInp = createInput('number', 'peserta[' + idx + '][biaya_lain]', formatInputVal(st.biaya_lain),
                'w-full rounded border border-slate-300 bg-white px-2 py-1 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 'any' });
            lainInp.addEventListener('input', function () {
                st.biaya_lain = parseExactNum(lainInp.value);
                updateGrandTotal();
            });
            lainBox.appendChild(lainInp);
            lainBox.appendChild(createEl('p', 'mt-2 text-[10px] text-slate-400', 'Tampil di Rincian Biaya bila > 0.'));
            costGrid.appendChild(lainBox);
            card.appendChild(costGrid);

            // Row 3: Multi-Leg Transportation Rincian
            const transBox = createEl('div', 'mt-3 rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900');
            const transHead = createEl('div', 'mb-2 flex flex-wrap items-center justify-between gap-2');
            const transTitleWrap = createEl('div', 'flex items-center gap-2');
            transTitleWrap.appendChild(createEl('span', 'text-[11px] font-bold text-slate-800 dark:text-slate-100', 'Rincian Transportasi (Multi-Rute)'));
            const transSub = createEl('span', 'font-mono text-[11px] font-bold text-amber-700 tabular-nums dark:text-amber-400', 'Rp 0');
            transSub.dataset.transSubtotal = '1';
            transTitleWrap.appendChild(transSub);
            transHead.appendChild(transTitleWrap);

            const addLegBtn = createEl('button', 'inline-flex items-center gap-1 rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300', '+ Tambah Rute');
            addLegBtn.type = 'button';
            transHead.appendChild(addLegBtn);
            transBox.appendChild(transHead);

            const legsContainer = createEl('div', 'space-y-2');
            transBox.appendChild(legsContainer);

            const transTotalRow = createEl('div', 'mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800');
            const transTotalLabel = createEl('label', 'text-[11px] font-semibold text-slate-600 dark:text-slate-300', 'Total Transport (otomatis jika ada rute, atau input flat bila tanpa rute)');
            transTotalRow.appendChild(transTotalLabel);
            const transInp = createInput('number', 'peserta[' + idx + '][biaya_transport]', formatInputVal(st.biaya_transport),
                'w-40 rounded border border-slate-300 bg-white px-2.5 py-1 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
                { min: 0, step: 'any' });
            transInp.addEventListener('input', function () {
                if (!calcLegsTotal(st.transport_rincian).hasAny) {
                    st.biaya_transport = parseExactNum(transInp.value);
                    updateGrandTotal();
                }
            });
            transTotalRow.appendChild(transInp);
            transBox.appendChild(transTotalRow);

            const syncTransportTotalLock = function () {
                const legInfo = calcLegsTotal(st.transport_rincian);
                if (legInfo.hasAny) {
                    st.biaya_transport = legInfo.sum;
                    transInp.value = formatInputVal(legInfo.sum);
                }
                transInp.readOnly = legInfo.hasAny;
                transInp.classList.toggle('bg-slate-100', legInfo.hasAny);
                transInp.classList.toggle('dark:bg-slate-800/80', legInfo.hasAny);
                transInp.classList.toggle('font-bold', legInfo.hasAny);
            };

            const renderLegs = function () {
                legsContainer.replaceChildren();
                if (st.transport_rincian.length === 0) {
                    legsContainer.appendChild(createEl('div', 'text-[11px] italic text-slate-400', 'Belum ada sub-rute. Gunakan "+ Tambah Rute" untuk memecah tiket/taksi, atau isi nominal flat di bawah.'));
                    syncTransportTotalLock();
                    updateGrandTotal();
                    return;
                }
                st.transport_rincian.forEach(function (leg, j) {
                    const row = createEl('div', 'grid grid-cols-12 items-center gap-2');

                    const ruteInp = createInput('text', 'peserta[' + idx + '][transport_rincian][' + j + '][rute]', leg.rute,
                        'col-span-12 rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 sm:col-span-5',
                        { placeholder: 'Kendari ke Jakarta', maxlength: 255 });
                    ruteInp.addEventListener('input', function () {
                        leg.rute = ruteInp.value;
                        syncTransportTotalLock();
                        updateGrandTotal();
                    });

                    // Preserve legacy non-ISO date strings cleanly while using date picker for ISO/empty
                    const existingTgl = String(leg.tanggal || '').trim();
                    const isLegacyTextDate = existingTgl !== '' && !parseIsoDate(existingTgl);
                    const tglLegInp = createInput(
                        isLegacyTextDate ? 'text' : 'date',
                        'peserta[' + idx + '][transport_rincian][' + j + '][tanggal]',
                        existingTgl,
                        'col-span-6 rounded border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 sm:col-span-3',
                        { maxlength: 80 }
                    );
                    tglLegInp.addEventListener('input', function () {
                        leg.tanggal = tglLegInp.value;
                        syncTransportTotalLock();
                        updateGrandTotal();
                    });

                    const nomLegInp = createInput('number', 'peserta[' + idx + '][transport_rincian][' + j + '][nominal]', formatInputVal(leg.nominal),
                        'col-span-5 rounded border border-slate-300 bg-white px-2 py-1.5 text-right font-mono text-xs tabular-nums focus:border-amber-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 sm:col-span-3',
                        { min: 0, step: 'any', placeholder: '0' });
                    nomLegInp.addEventListener('input', function () {
                        leg.nominal = parseExactNum(nomLegInp.value);
                        syncTransportTotalLock();
                        updateGrandTotal();
                    });

                    const delBtn = createEl('button', 'col-span-1 inline-flex h-8 w-full items-center justify-center rounded border border-rose-200 bg-rose-50 text-sm font-bold text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300', '×');
                    delBtn.type = 'button';
                    delBtn.setAttribute('aria-label', 'Hapus rute ' + (j + 1));
                    delBtn.addEventListener('click', function () {
                        st.transport_rincian.splice(j, 1);
                        renderLegs();
                    });

                    row.appendChild(ruteInp);
                    row.appendChild(tglLegInp);
                    row.appendChild(nomLegInp);
                    row.appendChild(delBtn);
                    legsContainer.appendChild(row);
                });
                syncTransportTotalLock();
                updateGrandTotal();
            };

            addLegBtn.addEventListener('click', function () {
                st.transport_rincian.push({
                    rute: '',
                    tanggal: tglBerangkatInput.value || '',
                    nominal: 0,
                });
                renderLegs();
            });

            renderLegs();
            card.appendChild(transBox);

            // Auto-fill SBU when dropdown changes
            sbuSel.addEventListener('change', function () {
                const sbuId = Number(sbuSel.value || 0);
                st.id_sbu_tarif = sbuId;
                const sbu = sbuAllMap.get(sbuId);
                if (sbu) {
                    st.uang_harian_satuan = parseExactNum(sbu.uang_harian);
                    uhSatInp.value = formatInputVal(st.uang_harian_satuan);
                    if (sbu.tipe_tarif === 'jaldis_kota') {
                        const nights = Math.max(0, Math.floor(parseExactNum(st.jumlah_hari)) - 1);
                        st.jumlah_malam = nights;
                        malamInp.value = String(nights);
                        st.penginapan_satuan = parseExactNum(sbu.uang_penginapan);
                        inapSatInp.value = formatInputVal(st.penginapan_satuan);
                        if (!st.tgl_inap_dirty) {
                            st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, nights);
                            tglInapInp.value = st.tgl_penginapan;
                        }
                        syncPenginapanLock();
                        if (!calcLegsTotal(st.transport_rincian).hasAny) {
                            st.biaya_transport = parseExactNum(sbu.uang_transport);
                            transInp.value = formatInputVal(st.biaya_transport);
                        }
                    }
                    updateGrandTotal();
                }
            });

            pesertaListEl.appendChild(card);
        });

        updateGrandTotal();
    }

    // ---------------------------------------------------------
    // Wizard Validation & Tab Navigation
    // ---------------------------------------------------------
    function parseRawNumber(v) {
        if (v === null || v === undefined) return NaN;
        const raw = String(v).trim();
        if (raw === '') return 0;
        const n = Number(raw.replace(',', '.'));
        return isFinite(n) ? n : NaN;
    }

    function findNegativeInputInPanel(step) {
        const panel = document.querySelector('[data-wizard-panel="' + step + '"]');
        if (!panel) return null;
        const numInputs = panel.querySelectorAll('input[type="number"]');
        for (let i = 0; i < numInputs.length; i++) {
            const inp = numInputs[i];
            if (inp.disabled) continue;
            const n = parseRawNumber(inp.value);
            if (isFinite(n) && n < 0) {
                return inp;
            }
        }
        return null;
    }

    function validateStep(step) {
        if (step === 1) {
            if (!nomorSptInput.value.trim()) {
                nomorSptInput.focus();
                return 'Nomor SPT wajib diisi pada Langkah 1.';
            }
            if (!parseIsoDate(tglSptInput.value)) {
                tglSptInput.focus();
                return 'Tanggal SPT wajib diisi dengan format tanggal yang valid.';
            }
            if (!maksudInput.value.trim()) {
                maksudInput.focus();
                return 'Maksud perjalanan dinas wajib diisi pada Langkah 1.';
            }
            return '';
        }
        if (step === 2) {
            const d1 = parseIsoDate(tglBerangkatInput.value);
            const d2 = parseIsoDate(tglKembaliInput.value);
            if (!d1 || !d2) {
                if (!d1) tglBerangkatInput.focus(); else tglKembaliInput.focus();
                return 'Tanggal berangkat dan tanggal kembali wajib diisi.';
            }
            if (d2.getTime() < d1.getTime()) {
                tglKembaliInput.focus();
                return 'Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.';
            }
            return '';
        }
        if (step === 3) {
            if (Number(utamaSel.value || 0) <= 0) {
                utamaSel.focus();
                return 'Pilih 1 Pegawai Utama pada Langkah 3.';
            }
            const negInp = findNegativeInputInPanel(3);
            if (negInp) {
                negInp.focus();
                return 'Nominal biaya dan jumlah hari/malam pada Langkah 3 tidak boleh bernilai negatif.';
            }
            return '';
        }
        if (step === 4) {
            const negInp = findNegativeInputInPanel(4);
            if (negInp) {
                negInp.focus();
                return 'Nilai PPN/PPh pada Langkah 4 tidak boleh bernilai negatif.';
            }
            return '';
        }
        return '';
    }

    function updateWizardTabStyles() {
        document.querySelectorAll('[data-wizard-tab]').forEach(function (tab) {
            const s = Number(tab.dataset.wizardTab);
            const badge = tab.querySelector('[data-step-badge]');
            const isActive = (s === currentStep);
            const isDone = !isActive && s <= maxVisitedStep && s < 4 && validateStepSilent(s);

            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
            tab.setAttribute('tabindex', isActive ? '0' : '-1');
            if (isActive) {
                tab.setAttribute('aria-current', 'step');
            } else {
                tab.removeAttribute('aria-current');
            }

            tab.className = 'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus:ring-2 focus:ring-amber-500/40 ' + (
                isActive
                    ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-500/20 text-amber-900 dark:border-amber-500 dark:bg-amber-500/15 dark:text-amber-200'
                    : (isDone
                        ? 'border-emerald-200 bg-emerald-50/50 text-emerald-900 hover:border-emerald-300 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200'
                        : 'border-slate-200 bg-slate-50/70 text-slate-600 hover:border-slate-300 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400 dark:hover:border-slate-700')
            );

            if (badge) {
                badge.className = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full font-mono text-xs font-bold transition ' + (
                    isActive
                        ? 'bg-amber-600 text-white'
                        : (isDone
                            ? 'bg-emerald-600 text-white'
                            : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300')
                );
                badge.textContent = isDone ? '✓' : String(s);
            }
        });

        document.querySelectorAll('[data-wizard-panel]').forEach(function (panel) {
            const p = Number(panel.dataset.wizardPanel);
            panel.hidden = (p !== currentStep);
        });
    }

    function validateStepSilent(step) {
        if (step === 1) {
            return Boolean(nomorSptInput.value.trim() && parseIsoDate(tglSptInput.value) && maksudInput.value.trim());
        }
        if (step === 2) {
            const d1 = parseIsoDate(tglBerangkatInput.value);
            const d2 = parseIsoDate(tglKembaliInput.value);
            return Boolean(d1 && d2 && d2.getTime() >= d1.getTime());
        }
        if (step === 3) {
            return Number(utamaSel.value || 0) > 0 && findNegativeInputInPanel(3) === null;
        }
        if (step === 4) {
            return findNegativeInputInPanel(4) === null;
        }
        return true;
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
                    notifyWarning(err, 'Lengkapi Langkah ' + s);
                    return;
                }
            }
        }

        currentStep = nextStep;
        if (currentStep > maxVisitedStep) {
            maxVisitedStep = currentStep;
        }
        updateWizardTabStyles();
        if (currentStep === 4) {
            updateSummaryPanel();
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Wire tab buttons & keyboard arrows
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
                const delta = ev.key === 'ArrowRight' ? 1 : -1;
                const nextIdx = (index + delta + tabButtons.length) % tabButtons.length;
                tabButtons[nextIdx].focus();
            }
        });
    });

    document.querySelectorAll('[data-wizard-next]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            goToStep(Number(btn.dataset.wizardNext), true);
        });
    });
    document.querySelectorAll('[data-wizard-prev]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            goToStep(Number(btn.dataset.wizardPrev), false);
        });
    });
    document.querySelectorAll('[data-wizard-jump]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            goToStep(Number(btn.dataset.wizardJump), false);
        });
    });

    // Final submit validation across all steps (since novalidate avoids hidden-field silent blocks)
    form.addEventListener('submit', function (ev) {
        if (overrideCb && !overrideCb.checked) {
            ev.preventDefault();
            overrideCb.focus();
            notifyWarning('Centang konfirmasi override Administrator terlebih dahulu.', 'Konfirmasi Wajib');
            return;
        }
        for (let s = 1; s <= 4; s++) {
            const err = validateStep(s);
            if (err) {
                ev.preventDefault();
                currentStep = s;
                updateWizardTabStyles();
                // Re-focus after panel unhidden
                validateStep(s);
                notifyWarning(err, 'Lengkapi Langkah ' + s);
                return;
            }
        }
        syncSptjmAutoDefaults();
    });

    // Wire form controls
    if (suratSearchInput) {
        suratSearchInput.addEventListener('input', function () {
            rebuildSuratPicker(suratSearchInput.value);
        });
    }
    if (suratPickerSelect) {
        suratPickerSelect.addEventListener('change', function () {
            syncSuratMeta(true);
        });
    }
    kategoriSel.addEventListener('change', function () {
        renderPesertaCards();
        if (currentStep === 4) updateSummaryPanel();
    });
    statusSel.addEventListener('change', function () {
        syncStatusSelesaiNote();
        updateGrandTotal();
        if (currentStep === 4) updateSummaryPanel();
    });
    utamaSel.addEventListener('change', function () {
        renderPesertaCards();
        if (currentStep === 4) updateSummaryPanel();
    });
    makSel.addEventListener('change', updateGrandTotal);

    document.querySelectorAll('.pengikut-checkbox').forEach(function (cb) {
        cb.addEventListener('change', renderPesertaCards);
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
            notifyWarning('Pilih Referensi SBU Kota terlebih dahulu di Langkah 2.', 'SBU Belum Dipilih');
            return;
        }
        const lama = Math.max(1, computeLamaHari());
        const nights = Math.max(0, lama - 1);
        const rangeUh = formatRentangTanggalSingkat(tglBerangkatInput.value, tglKembaliInput.value);
        const rangeInap = formatRentangPenginapanSingkat(tglBerangkatInput.value, nights);

        pesertaListEl.querySelectorAll('[data-peserta-card]').forEach(function (card) {
            const id = Number(card.dataset.pegawaiId);
            const st = rowState.get(id);
            if (!st || Number(st.ikut_biaya) !== 1) return;
            st.id_sbu_tarif = sbuId;
            st.jumlah_hari = lama;
            st.jumlah_malam = nights;
            st.uang_harian_satuan = parseExactNum(sbu.uang_harian);
            st.penginapan_satuan = parseExactNum(sbu.uang_penginapan);
            st.biaya_penginapan = Math.round(st.penginapan_satuan * nights * 100) / 100;
            if (!st.tgl_uh_dirty) st.tgl_uang_harian = rangeUh;
            if (!st.tgl_inap_dirty) st.tgl_penginapan = rangeInap;
            if (!calcLegsTotal(st.transport_rincian).hasAny) {
                st.biaya_transport = parseExactNum(sbu.uang_transport);
            }
        });
        renderPesertaCards();
    });

    function onDateChange() {
        const days = computeLamaHari();
        if (days > 0) {
            const rangeUh = formatRentangTanggalSingkat(tglBerangkatInput.value, tglKembaliInput.value);
            rowState.forEach(function (st) {
                if (!isEdit && Number(st.jumlah_hari) <= 1) {
                    st.jumlah_hari = days;
                }
                if (!st.tgl_uh_dirty) {
                    st.tgl_uang_harian = rangeUh;
                }
                if (!st.tgl_inap_dirty && Number(st.jumlah_malam) > 0) {
                    st.tgl_penginapan = formatRentangPenginapanSingkat(tglBerangkatInput.value, st.jumlah_malam);
                }
            });
            renderPesertaCards();
        }
    }
    tglBerangkatInput.addEventListener('change', onDateChange);
    tglKembaliInput.addEventListener('change', onDateChange);

    if (sptjmPenerimaInput) {
        sptjmPenerimaInput.addEventListener('input', function () { sptjmPenerimaDirty = true; });
    }
    if (sptjmUraianInput) {
        sptjmUraianInput.addEventListener('input', function () { sptjmUraianDirty = true; });
    }
    if (sptjmPpnInput) {
        sptjmPpnInput.addEventListener('input', function () { if (currentStep === 4) updateSummaryPanel(); });
    }
    if (sptjmPphInput) {
        sptjmPphInput.addEventListener('input', function () { if (currentStep === 4) updateSummaryPanel(); });
    }
    if (sptjmTglInput) {
        sptjmTglInput.addEventListener('change', function () { if (currentStep === 4) updateSummaryPanel(); });
    }

    // Initialize
    computeLamaHari();
    rebuildSuratPicker('');
    syncSuratMeta(false);
    syncStatusSelesaiNote();
    renderPesertaCards();
    updateWizardTabStyles();
    if (isEdit) {
        updateSummaryPanel();
    }
});
</script>
