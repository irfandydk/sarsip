<?php
declare(strict_types=1);

$berkas = is_array($berkas ?? null) ? $berkas : [];
$items = is_array($items ?? null) ? $items : [];
$jraRule = is_array($jraRule ?? null) ? $jraRule : null;
$jraCandidates = is_array($jraCandidates ?? null) ? $jraCandidates : [];
$unfiledDocs = is_array($unfiledDocs ?? null) ? $unfiledDocs : [];
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : RetentionService::displayStatusMeta($berkas);
$hasPhysicalFiles = !empty($hasPhysicalFiles);
$today = (string) ($today ?? RetentionService::todayWita());
$isAdministrator = !empty($isAdministrator);
$isLockedDisahkan = !empty($isLockedDisahkan);
$backPage = (string) ($backPage ?? 'arsip_berkas');
$backLabelMap = [
    'arsip_berkas' => 'Kelola Berkas',
    'arsip_inaktif' => 'Arsip Inaktif',
    'data_dokumen' => 'Semua Arsip',
    'surat_arsip' => 'Semua Arsip',
];
$backLabel = $backLabelMap[$backPage] ?? 'Kelola Berkas';

$idBerkas = (int) ($berkas['id_berkas'] ?? 0);
$tahun = (int) ($berkas['tahun_berkas'] ?? 0);
$grup = (string) ($berkas['grup_primer'] ?? 'LAIN');
$noBerkas = (int) ($berkas['no_berkas'] ?? 0);
$kodeKlas = (string) ($berkas['kode_klasifikasi'] ?? '-');
$namaKlas = (string) ($berkas['nama_klasifikasi'] ?? '');
$judul = (string) ($berkas['judul_berkas'] ?? '-');
$kAwal = (int) ($berkas['kurun_waktu_awal'] ?? $tahun);
$kAkhir = (int) ($berkas['kurun_waktu_akhir'] ?? $kAwal);
$kurunText = ($kAwal === $kAkhir) ? (string) $kAwal : ($kAwal . '–' . $kAkhir);
$skkaad = (string) ($berkas['skkaad'] ?? 'Biasa');
$isVital = (int) ($berkas['is_vital'] ?? 0) === 1;
$isTerjaga = (int) ($berkas['is_terjaga'] ?? 0) === 1;
$statusBerkas = strtolower(trim((string) ($berkas['status_berkas'] ?? 'terbuka')));
$statusPeny = strtolower(trim((string) ($berkas['status_penyusutan'] ?? 'aktif')));
$nasib = strtolower(trim((string) ($berkas['nasib_akhir'] ?? 'musnah')));
$tglMulai = trim((string) ($berkas['tgl_mulai_berkas'] ?? ''));
$tglTutup = trim((string) ($berkas['tgl_tutup_berkas'] ?? ''));
$tglAkhirAktif = trim((string) ($berkas['tgl_akhir_aktif'] ?? ''));
$tglAkhirInaktif = trim((string) ($berkas['tgl_akhir_inaktif'] ?? ''));
$pemicu = (string) ($berkas['retensi_aktif_pemicu'] ?? 'sejak_diciptakan');

$canMusnah = ($statusPeny !== 'musnah' && $nasib === 'musnah' && $tglAkhirInaktif !== '' && $tglAkhirInaktif < $today);
$musnahLockReason = '';
if ($statusPeny === 'musnah') {
    $musnahLockReason = 'Berkas sudah berstatus Musnah (final).';
} elseif ($nasib !== 'musnah') {
    $musnahLockReason = "Nasib akhir berkas bukan 'musnah' (saat ini: {$nasib}).";
} elseif ($tglAkhirInaktif === '' || $tglAkhirInaktif >= $today) {
    $musnahLockReason = 'Masa retensi inaktif belum berakhir' . ($tglAkhirInaktif !== '' ? ' (s.d. ' . DateHelper::formatIndo($tglAkhirInaktif) . ')' : '') . '.';
}

$nasibLabels = [
    'musnah' => 'Musnah',
    'permanen' => 'Permanen',
    'dinilai_kembali' => 'Dinilai Kembali',
    'berkas_perseorangan' => 'Berkas Perseorangan',
];
$statusPenyLabels = [
    'aktif' => 'Aktif',
    'inaktif' => 'Inaktif',
    'usul_pindah' => 'Usul Pindah',
    'dipindahkan' => 'Dipindahkan',
    'usul_musnah' => 'Usul Musnah',
    'permanen' => 'Permanen',
    'musnah' => 'Musnah',
];
$badgeToneMap = [
    'amber' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'indigo' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
    'slate' => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
];
$skkaadBadgeMap = [
    'Biasa' => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'Terbatas' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'Rahasia' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    'Sangat Rahasia' => 'border-red-300 bg-red-100 text-red-800 dark:border-red-500/40 dark:bg-red-500/20 dark:text-red-200',
];

$klasApiUrl = AppUrlHelper::url('?api=klasifikasi_search');
$berkasApiUrl = AppUrlHelper::url('?api=berkas_search');
$jraApiUrl = AppUrlHelper::url('?api=jra_recommend');
$isFinalMusnah = ($statusPeny === 'musnah');
$isLockedMutation = $isFinalMusnah || $isLockedDisahkan;
$lockBadgeLabel = $isFinalMusnah ? 'Musnah' : 'BA Disahkan';
$itemCount = count($items);
?>
<div class="space-y-5">
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $backPage)) ?>" class="btn-secondary text-xs">&larr; <?= SecurityHelper::e($backLabel) ?></a>
            <?php if ($backPage !== 'arsip_inaktif'): ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_inaktif')) ?>" class="btn-secondary text-xs">Arsip Inaktif</a>
            <?php else: ?>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas')) ?>" class="btn-secondary text-xs">Kelola Berkas</a>
            <?php endif; ?>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($isLockedMutation): ?>
                <button type="button" disabled title="Berkas terkunci (<?= SecurityHelper::e($lockBadgeLabel) ?>)."
                        class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                    Edit Metadata Berkas
                </button>
                <button type="button" disabled title="Berkas terkunci (<?= SecurityHelper::e($lockBadgeLabel) ?>) dan tidak dapat dibuka kembali."
                        class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                    Buka Kembali
                </button>
            <?php else: ?>
                <button type="button" data-open-berkas-edit class="btn-secondary text-xs">Edit Metadata Berkas</button>
                <?php if ($statusBerkas === 'terbuka'): ?>
                    <button type="button" data-open-tutup-berkas class="btn-role text-xs">Tutup Berkas</button>
                <?php else: ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_buka')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Buka kembali berkas ini? Jika pemicu JRA berbasis event, tanggal akhir aktif akan direset ke menunggu tutup berkas."
                          data-confirm-title="Buka Kembali Berkas"
                          data-confirm-ok="Ya, Buka Kembali">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                        <input type="hidden" name="return_page" value="arsip_berkas_detail">
                        <button type="submit" class="btn-secondary text-xs">Buka Kembali</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Header Summary Card -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md bg-slate-900 px-2.5 py-0.5 font-mono text-xs font-bold text-white dark:bg-slate-700">
                        <?= SecurityHelper::e($grup . ' #' . $noBerkas . ' / ' . $tahun) ?>
                    </span>
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $badgeToneMap[$statusMeta['tone']] ?? $badgeToneMap['slate'] ?>">
                        <?= SecurityHelper::e($statusMeta['label']) ?>
                    </span>
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $skkaadBadgeMap[$skkaad] ?? $skkaadBadgeMap['Biasa'] ?>">
                        SKKAAD: <?= SecurityHelper::e($skkaad) ?>
                    </span>
                    <?php if ($isVital): ?>
                        <span class="inline-flex rounded-full border border-orange-200 bg-orange-50 px-2 py-0.5 text-[11px] font-bold text-orange-700 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300">Arsip Vital</span>
                    <?php endif; ?>
                    <?php if ($isTerjaga): ?>
                        <span class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-[11px] font-bold text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-300">Arsip Terjaga</span>
                    <?php endif; ?>
                </div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($judul) ?></h2>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                    <span>Klasifikasi: <strong class="font-mono"><?= SecurityHelper::e($kodeKlas) ?></strong><?= $namaKlas !== '' ? ' — ' . SecurityHelper::e($namaKlas) : '' ?></span>
                    <span>Kurun Waktu: <strong class="font-mono tabular-nums"><?= SecurityHelper::e($kurunText) ?></strong></span>
                    <span>Lokasi: <strong><?= SecurityHelper::e((string) ($berkas['lokasi_simpan'] ?: '-')) ?></strong></span>
                </div>
                <?php if (!empty($berkas['catatan'])): ?>
                    <p class="text-xs italic text-slate-500 dark:text-slate-400">Catatan: <?= SecurityHelper::e((string) $berkas['catatan']) ?></p>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 gap-2 text-center sm:w-56">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/60">
                    <div class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Jumlah Item</div>
                    <div class="font-mono text-lg font-bold tabular-nums text-slate-900 dark:text-white"><?= $itemCount ?></div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/60">
                    <div class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Total Lembar</div>
                    <div class="font-mono text-lg font-bold tabular-nums text-slate-900 dark:text-white"><?= (int) ($berkas['total_lembar'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </section>

    <!-- JRA & Penyusutan Cards -->
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Aturan JRA &amp; Masa Retensi</h3>
            <?php if ($jraRule !== null): ?>
                <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-3 text-xs dark:border-blue-500/30 dark:bg-blue-500/10">
                    <div class="font-mono font-bold text-blue-800 dark:text-blue-200"><?= SecurityHelper::e((string) $jraRule['kode_seri']) ?></div>
                    <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">
                        <?= SecurityHelper::e((string) $jraRule['nama_seri']) ?>
                        <?= !empty($jraRule['sub_seri']) ? ' — ' . SecurityHelper::e((string) $jraRule['sub_seri']) : '' ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-xs italic text-slate-500 dark:text-slate-400">Menggunakan snapshot retensi manual / tanpa tautan seri JRA.</div>
            <?php endif; ?>

            <dl class="grid grid-cols-2 gap-3 text-xs">
                <div>
                    <dt class="text-[11px] text-slate-500 dark:text-slate-400">Status Berkas</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white"><?= $statusBerkas === 'tertutup' ? 'Tertutup' : 'Terbuka' ?></dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500 dark:text-slate-400">Pemicu Retensi</dt>
                    <dd class="mt-0.5 text-xs font-semibold text-slate-800 dark:text-slate-200"><?= SecurityHelper::e(JraRetentionService::pemicuLabel($pemicu)) ?></dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500 dark:text-slate-400">Mulai / Tutup Berkas</dt>
                    <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">
                        <?= $tglMulai !== '' ? SecurityHelper::e(DateHelper::formatIndo($tglMulai)) : '-' ?>
                        /
                        <?= $tglTutup !== '' ? SecurityHelper::e(DateHelper::formatIndo($tglTutup)) : 'Belum ditutup' ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500 dark:text-slate-400">Nasib Akhir</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($nasibLabels[$nasib] ?? $nasib) ?></dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500 dark:text-slate-400">Akhir Masa Aktif</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-slate-900 dark:text-white">
                        <?= $tglAkhirAktif !== '' ? SecurityHelper::e(DateHelper::formatIndo($tglAkhirAktif)) : 'Menunggu tutup berkas' ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500 dark:text-slate-400">Akhir Masa Inaktif</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-slate-900 dark:text-white">
                        <?= $tglAkhirInaktif !== '' ? SecurityHelper::e(DateHelper::formatIndo($tglAkhirInaktif)) : '-' ?>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Status Penyusutan &amp; Pemusnahan</h3>
                <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <?= SecurityHelper::e($statusPenyLabels[$statusPeny] ?? $statusPeny) ?>
                </span>
            </div>

            <?php if ($isLockedDisahkan && !$isFinalMusnah): ?>
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 text-xs text-indigo-900 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-200">
                    Berkas ini terikat pada <strong>Berita Acara Pemindahan yang sudah disahkan</strong> sehingga status dan daftar isinya terkunci permanen pada <strong>Dipindahkan</strong>.
                </div>
            <?php elseif ($statusPeny === 'musnah'): ?>
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                    Berkas ini telah berstatus <strong>Musnah (Final)</strong>. Metadata arsip tetap dipertahankan sebagai jejak audit.
                    <?php if (!$hasPhysicalFiles): ?>
                        <div class="mt-1 font-semibold">Seluruh berkas PDF fisik telah dihapus dari server.</div>
                    <?php endif; ?>
                </div>
                <?php if ($isAdministrator && $hasPhysicalFiles): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_purge_files')) ?>"
                          method="POST"
                          data-double-confirm="1"
                          data-confirm-title="Hapus Permanen PDF Fisik (1/2)"
                          data-confirm-step1="Seluruh berkas PDF fisik di dalam berkas <?= SecurityHelper::e($grup . ' #' . $noBerkas) ?> akan dihapus permanen dari penyimpanan server."
                          data-confirm-step2="KONFIRMASI KEDUA: Berkas PDF fisik tidak dapat dipulihkan. Baris metadata tetap disimpan sebagai jejak audit. Lanjutkan?">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                        <input type="hidden" name="return_page" value="arsip_berkas_detail">
                        <button type="submit" class="rounded-lg bg-red-600 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-red-700">
                            Hapus PDF Fisik (Khusus Administrator)
                        </button>
                    </form>
                <?php elseif (!$isAdministrator && $hasPhysicalFiles): ?>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Penghapusan permanen berkas PDF fisik hanya dapat dilakukan oleh role <strong>administrator</strong>.
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_set_penyusutan')) ?>" method="POST" class="space-y-3">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                    <input type="hidden" name="return_page" value="arsip_berkas_detail">
                    <div>
                        <label for="detail-penyusutan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ubah Status Penyusutan</label>
                        <select id="detail-penyusutan" name="status_penyusutan" data-modal-picker="off"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <?php foreach ($statusPenyLabels as $sVal => $sLabel): ?>
                                <?php if ($sVal === 'musnah' && !$canMusnah) continue; ?>
                                <option value="<?= SecurityHelper::e($sVal) ?>" <?= $sVal === $statusPeny ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e($sLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-role text-xs">Simpan Status Penyusutan</button>
                </form>

                <div class="border-t border-slate-200 pt-3 dark:border-slate-800">
                    <?php if ($canMusnah): ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_set_penyusutan')) ?>"
                              method="POST"
                              data-confirm="Tetapkan status berkas menjadi Musnah? Berkas PDF fisik tidak langsung dihapus dan tetap memerlukan aksi khusus administrator."
                              data-confirm-title="Tetapkan Musnah"
                              data-confirm-ok="Ya, Tetapkan Musnah"
                              data-confirm-danger="1">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                            <input type="hidden" name="status_penyusutan" value="musnah">
                            <input type="hidden" name="return_page" value="arsip_berkas_detail">
                            <button type="submit" class="rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                                Tetapkan Musnah
                            </button>
                        </form>
                    <?php else: ?>
                        <button type="button" disabled title="<?= SecurityHelper::e($musnahLockReason) ?>"
                                class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">
                            Musnah (Terkunci)
                        </button>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($musnahLockReason) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Daftar Item Arsip -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Isi Berkas (<?= $itemCount ?> item)</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Gunakan tombol naik/turun untuk mengatur urutan item pada Daftar Isi Berkas resmi.</p>
            </div>
            <?php if ($unfiledDocs !== [] && !$isLockedMutation): ?>
                <button type="button" data-open-add-item class="btn-role text-xs">+ Tambah Item dari Belum Diberkaskan</button>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-center">No</th>
                        <th class="px-4 py-3">Nomor &amp; Tanggal</th>
                        <th class="px-4 py-3">Uraian Informasi Arsip</th>
                        <th class="px-4 py-3 text-center">Lembar / Media</th>
                        <th class="px-4 py-3">SKKAAD</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if ($items === []): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-xs italic text-slate-500 dark:text-slate-400">
                                Berkas ini belum memiliki item arsip.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $idx => $it): ?>
                            <?php
                            $docId = (int) ($it['id_doc'] ?? 0);
                            $noItem = (int) ($it['no_item_arsip'] ?? ($idx + 1));
                            $itNomor = (string) ($it['nomor_surat'] ?? '-');
                            $itJudul = (string) ($it['judul'] ?? '-');
                            $itUraian = trim((string) ($it['uraian_informasi'] ?? '')) !== '' ? (string) $it['uraian_informasi'] : $itJudul;
                            $itTgl = (string) ($it['tgl_surat'] ?? '');
                            $itLembar = (int) ($it['jumlah_lembar'] ?? 1);
                            $itMedia = (string) ($it['media_arsip'] ?? 'Tekstual');
                            $itSkkaad = (string) ($it['skkaad'] ?? 'Biasa');
                            $itFile = trim((string) ($it['file_path'] ?? ''));
                            $itViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $docId . '&variant=inline');
                            $itDlUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $docId . '&variant=download');
                            ?>
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 text-center">
                                    <div class="inline-flex flex-col items-center gap-0.5">
                                        <span class="font-mono font-bold text-slate-900 dark:text-white"><?= $noItem ?></span>
                                        <div class="flex items-center gap-0.5">
                                            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_reorder_items')) ?>" method="POST" class="inline">
                                                <?= CsrfHelper::field() ?>
                                                <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                                                <input type="hidden" name="move_doc_id" value="<?= $docId ?>">
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" <?= ($isLockedMutation || $idx === 0) ? 'disabled' : '' ?> aria-label="Naikkan item"
                                                        class="rounded border border-slate-200 px-1 py-0.5 text-[10px] hover:bg-slate-100 disabled:opacity-30 dark:border-slate-700 dark:hover:bg-slate-700">&uarr;</button>
                                            </form>
                                            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_reorder_items')) ?>" method="POST" class="inline">
                                                <?= CsrfHelper::field() ?>
                                                <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                                                <input type="hidden" name="move_doc_id" value="<?= $docId ?>">
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" <?= ($isLockedMutation || $idx === $itemCount - 1) ? 'disabled' : '' ?> aria-label="Turunkan item"
                                                        class="rounded border border-slate-200 px-1 py-0.5 text-[10px] hover:bg-slate-100 disabled:opacity-30 dark:border-slate-700 dark:hover:bg-slate-700">&darr;</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-mono font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($itNomor) ?></div>
                                    <div class="mt-0.5 text-[11px] tabular-nums text-slate-500 dark:text-slate-400"><?= SecurityHelper::e(DateHelper::formatIndo($itTgl)) ?></div>
                                </td>
                                <td class="max-w-md px-4 py-3">
                                    <div class="text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($itUraian) ?></div>
                                    <?php if ((int) ($it['is_vital'] ?? 0) === 1): ?>
                                        <span class="mt-1 inline-flex rounded bg-orange-100 px-1.5 py-0.5 text-[10px] font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">Vital</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center tabular-nums">
                                    <div class="font-semibold text-slate-900 dark:text-white"><?= $itLembar ?> lbr</div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($itMedia) ?></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $skkaadBadgeMap[$itSkkaad] ?? $skkaadBadgeMap['Biasa'] ?>">
                                        <?= SecurityHelper::e($itSkkaad) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                        <?php if ($itFile !== ''): ?>
                                            <button type="button"
                                                    data-pdf-preview="<?= SecurityHelper::e($itViewUrl) ?>"
                                                    data-pdf-download="<?= SecurityHelper::e($itDlUrl) ?>"
                                                    data-pdf-title="<?= SecurityHelper::e($itNomor . ' — ' . $itJudul) ?>"
                                                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                Lihat
                                            </button>
                                        <?php else: ?>
                                            <span class="rounded bg-slate-100 px-2 py-1 text-[10px] italic text-slate-500 dark:bg-slate-800 dark:text-slate-400">PDF dihapus</span>
                                        <?php endif; ?>
                                        <?php if (!$isLockedMutation): ?>
                                            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=edit_dokumen&id=' . $docId . '&from=data_dokumen')) ?>"
                                               class="rounded-lg border border-blue-200 bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                                                Edit
                                            </a>
                                            <button type="button"
                                                    data-move-doc="<?= $docId ?>"
                                                    data-move-label="<?= SecurityHelper::e($itNomor) ?>"
                                                    class="rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                                                Pindah
                                            </button>
                                            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_remove_doc')) ?>"
                                                  method="POST"
                                                  class="inline"
                                                  data-confirm="Lepas dokumen <?= SecurityHelper::e($itNomor) ?> dari berkas ini? Snapshot retensi terakhir tetap tersimpan."
                                                  data-confirm-title="Lepas Item Arsip"
                                                  data-confirm-ok="Ya, Lepas">
                                                <?= CsrfHelper::field() ?>
                                                <input type="hidden" name="id_doc" value="<?= $docId ?>">
                                                <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                                                <input type="hidden" name="return_page" value="arsip_berkas_detail">
                                                <button type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                                    Lepas
                                                </button>
                                            </form>
                                        <?php elseif ($isFinalMusnah): ?>
                                            <span class="rounded border border-slate-200 bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                                Terkunci (Musnah)
                                            </span>
                                        <?php else: ?>
                                            <span class="rounded border border-slate-200 bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                                Terkunci (BA Disahkan)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Hidden Move Doc Form -->
<form id="form-move-doc" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_assign_doc')) ?>" method="POST" class="hidden">
    <?= CsrfHelper::field() ?>
    <input type="hidden" name="id_doc" id="move-doc-id" value="">
    <input type="hidden" name="id_berkas" id="move-target-berkas-id" value="">
    <input type="hidden" name="return_berkas_id" value="<?= $idBerkas ?>">
    <input type="hidden" name="return_page" value="arsip_berkas_detail">
</form>

<!-- Modal Tutup Berkas -->
<dialog id="modal-tutup-berkas"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_tutup')) ?>" method="POST" class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
        <input type="hidden" name="return_page" value="arsip_berkas_detail">
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Tutup Berkas Arsip</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>
        <p class="text-xs text-slate-600 dark:text-slate-300">
            Untuk aturan JRA berbasis pemicu <em>event</em> (mis. <code>selama_berlaku</code>), masa retensi aktif mulai dihitung dari tanggal tutup berkas.
        </p>
        <div>
            <label for="tgl-tutup-berkas" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Tutup Berkas *</label>
            <input type="date" id="tgl-tutup-berkas" name="tgl_tutup_berkas" required value="<?= SecurityHelper::e($today) ?>"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Konfirmasi Tutup Berkas</button>
        </div>
    </form>
</dialog>

<!-- Modal Edit Metadata Berkas -->
<dialog id="modal-berkas-edit"
        data-jra-api="<?= SecurityHelper::e($jraApiUrl) ?>"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_update')) ?>" method="POST" class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
        <input type="hidden" name="return_page" value="arsip_berkas_detail">
        <input type="hidden" name="kode_klasifikasi" id="edit-berkas-kode" value="<?= SecurityHelper::e($kodeKlas) ?>">

        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Metadata Berkas</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div>
            <label for="edit-berkas-judul" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Berkas *</label>
            <input type="text" id="edit-berkas-judul" name="judul_berkas" required maxlength="255" value="<?= SecurityHelper::e($judul) ?>"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <span class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi</span>
            <button type="button"
                    data-open-klas-picker
                    data-klas-api="<?= SecurityHelper::e($klasApiUrl) ?>"
                    data-target-input="edit-berkas-kode"
                    data-target-label="edit-berkas-kode-label"
                    class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-xs text-slate-700 hover:border-role-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <span id="edit-berkas-kode-label" class="truncate">[<?= SecurityHelper::e($kodeKlas) ?>] <?= SecurityHelper::e($namaKlas) ?></span>
                <span class="shrink-0 font-semibold text-role-primary">Ubah</span>
            </button>
            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Mengubah grup primer otomatis mengalokasikan nomor berkas baru pada grup tujuan.</p>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="edit-berkas-skkaad" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">SKKAAD</label>
                <select id="edit-berkas-skkaad" name="skkaad" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'] as $skOpt): ?>
                        <option value="<?= $skOpt ?>" <?= $skOpt === $skkaad ? 'selected' : '' ?>><?= $skOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="edit-berkas-nasib" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nasib Akhir</label>
                <select id="edit-berkas-nasib" name="nasib_akhir" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($nasibLabels as $nVal => $nLabel): ?>
                        <option value="<?= $nVal ?>" <?= $nVal === $nasib ? 'selected' : '' ?>><?= $nLabel ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="edit-berkas-jra-wrap" class="<?= $jraCandidates === [] ? 'hidden' : '' ?>">
            <label for="edit-berkas-jra" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Seri JRA PED-1/2020</label>
            <select id="edit-berkas-jra" name="id_jra" data-modal-picker="off"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <option value="">-- Tanpa Tautan Seri JRA --</option>
                <?php foreach ($jraCandidates as $jc): ?>
                    <option value="<?= (int) $jc['id_jra'] ?>" <?= (int) ($berkas['id_jra'] ?? 0) === (int) $jc['id_jra'] ? 'selected' : '' ?>>
                        <?= SecurityHelper::e((string) $jc['kode_seri'] . ' — ' . (string) $jc['nama_seri'] . (!empty($jc['sub_seri']) ? ' (' . $jc['sub_seri'] . ')' : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="edit-berkas-lokasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Simpan</label>
                <input type="text" id="edit-berkas-lokasi" name="lokasi_simpan" maxlength="150" value="<?= SecurityHelper::e((string) ($berkas['lokasi_simpan'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="flex flex-col justify-end gap-1.5 pb-1">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="is_vital" value="1" <?= $isVital ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                    Arsip Vital
                </label>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="is_terjaga" value="1" <?= $isTerjaga ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                    Arsip Terjaga
                </label>
            </div>
        </div>

        <div>
            <label for="edit-berkas-catatan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan / Alasan Penyesuaian</label>
            <textarea id="edit-berkas-catatan" name="catatan" rows="2"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($berkas['catatan'] ?? '')) ?></textarea>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<!-- Modal Tambah Item dari Belum Diberkaskan -->
<dialog id="modal-add-unfiled-item"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex max-h-[80vh] flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Masukkan Dokumen Belum Diberkaskan</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>
        <div class="flex-1 space-y-2 overflow-y-auto p-5">
            <?php foreach ($unfiledDocs as $uDoc): ?>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=berkas_assign_doc')) ?>"
                      method="POST"
                      class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-800/50">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_berkas" value="<?= $idBerkas ?>">
                    <input type="hidden" name="id_doc" value="<?= (int) $uDoc['id_doc'] ?>">
                    <input type="hidden" name="return_page" value="arsip_berkas_detail">
                    <div class="min-w-0">
                        <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) $uDoc['nomor_surat']) ?></div>
                        <div class="truncate text-[11px] text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) $uDoc['judul']) ?></div>
                    </div>
                    <button type="submit" class="btn-role shrink-0 px-3 py-1.5 text-xs">Tambahkan</button>
                </form>
            <?php endforeach; ?>
        </div>
    </div>
</dialog>

<!-- PDF Preview Modal -->
<dialog id="berkas-detail-pdf-modal"
        class="h-[88vh] w-full max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
            <h3 id="bd-pdf-title" class="truncate text-sm font-bold">Pratinjau Dokumen PDF</h3>
            <div class="flex items-center gap-2">
                <a id="bd-pdf-download" href="#" class="btn-secondary px-3 py-1.5 text-xs">Unduh</a>
                <button type="button" data-close-bd-pdf class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
        </div>
        <iframe id="bd-pdf-frame" src="" title="Pratinjau PDF" class="w-full flex-1 bg-slate-100 dark:bg-slate-950"></iframe>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tutupModal = document.getElementById('modal-tutup-berkas');
    const editModal = document.getElementById('modal-berkas-edit');
    const addItemModal = document.getElementById('modal-add-unfiled-item');
    const pdfModal = document.getElementById('berkas-detail-pdf-modal');
    const pdfFrame = document.getElementById('bd-pdf-frame');
    const pdfTitle = document.getElementById('bd-pdf-title');
    const pdfDl = document.getElementById('bd-pdf-download');
    const currentId = <?= (int) $idBerkas ?>;
    const berkasApi = <?= json_encode($berkasApiUrl, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
    const jraApi = editModal ? (editModal.getAttribute('data-jra-api') || '?api=jra_recommend') : '?api=jra_recommend';
    const editKodeInput = document.getElementById('edit-berkas-kode');
    const editJraWrap = document.getElementById('edit-berkas-jra-wrap');
    const editJraSelect = document.getElementById('edit-berkas-jra');

    if (editKodeInput && editJraWrap && editJraSelect && window.SarsipModals) {
        editKodeInput.addEventListener('change', function () {
            const kode = editKodeInput.value.trim();
            if (!kode) {
                editJraWrap.classList.add('hidden');
                const blank = document.createElement('option');
                blank.value = '';
                blank.textContent = '-- Tanpa Tautan Seri JRA --';
                editJraSelect.replaceChildren(blank);
                return;
            }
            window.SarsipModals.fetchJraRecommendation(jraApi, {
                kodeKlasifikasi: kode,
                kategori: '',
                tglSurat: '',
            }).then(function (data) {
                const candidates = Array.isArray(data && data.candidates) ? data.candidates : [];
                const def = data && data.default ? data.default : null;
                const opts = [];
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = '-- Tanpa Tautan Seri JRA --';
                opts.push(emptyOpt);
                candidates.forEach(function (c) {
                    const opt = document.createElement('option');
                    opt.value = String(c.id_jra || '');
                    opt.textContent = (c.kode_seri || '') + ' — ' + (c.nama_seri || '') + (c.sub_seri ? ' (' + c.sub_seri + ')' : '');
                    if (def && Number(def.id_jra) === Number(c.id_jra)) {
                        opt.selected = true;
                    }
                    opts.push(opt);
                });
                editJraSelect.replaceChildren.apply(editJraSelect, opts);
                editJraWrap.classList.toggle('hidden', candidates.length === 0);
            }).catch(function () {
                editJraWrap.classList.add('hidden');
            });
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-open-tutup-berkas]') && tutupModal) {
            tutupModal.showModal();
            return;
        }
        if (e.target.closest('[data-open-berkas-edit]') && editModal) {
            editModal.showModal();
            return;
        }
        if (e.target.closest('[data-open-add-item]') && addItemModal) {
            addItemModal.showModal();
            return;
        }
        const previewBtn = e.target.closest('[data-pdf-preview]');
        if (previewBtn && pdfModal) {
            pdfFrame.src = previewBtn.getAttribute('data-pdf-preview') || '';
            pdfTitle.textContent = previewBtn.getAttribute('data-pdf-title') || 'Pratinjau PDF';
            pdfDl.href = previewBtn.getAttribute('data-pdf-download') || '#';
            pdfModal.showModal();
            return;
        }
        if (e.target.closest('[data-close-bd-pdf]') && pdfModal && pdfModal.open) {
            pdfFrame.src = '';
            pdfModal.close();
            return;
        }
        const moveBtn = e.target.closest('[data-move-doc]');
        if (moveBtn && window.SarsipModals) {
            const docId = moveBtn.getAttribute('data-move-doc') || '';
            const label = moveBtn.getAttribute('data-move-label') || '';
            window.SarsipModals.openBerkasPicker({
                apiUrl: berkasApi,
                title: 'Pindahkan Item ' + label + ' ke Berkas Lain',
                excludeId: currentId,
                onSelect: function (berkas) {
                    if (!berkas || !berkas.id_berkas) return;
                    document.getElementById('move-doc-id').value = docId;
                    document.getElementById('move-target-berkas-id').value = String(berkas.id_berkas);
                    document.getElementById('form-move-doc').submit();
                },
            });
        }
    });

    [tutupModal, editModal, addItemModal, pdfModal].forEach(function (dlg) {
        if (!dlg) return;
        dlg.addEventListener('click', function (e) {
            if (e.target === dlg) {
                if (dlg === pdfModal && pdfFrame) pdfFrame.src = '';
                dlg.close();
            }
        });
    });
    if (pdfModal) {
        pdfModal.addEventListener('close', function () { pdfFrame.src = ''; });
    }
});
</script>
