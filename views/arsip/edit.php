<?php
declare(strict_types=1);

$doc = is_array($doc ?? null) ? $doc : [];
$idDoc = (int) ($doc['id_doc'] ?? 0);
$returnPage = (string) ($returnPage ?? 'data_dokumen');
$retentionOptions = is_array($retentionOptions ?? null) ? $retentionOptions : ['1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun', 'Permanen'];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$signedIds = is_array($signedPejabatIds ?? null) ? $signedPejabatIds : [];
$pendingIds = is_array($pendingPejabatIds ?? null) ? $pendingPejabatIds : [];
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : RetentionService::displayStatusMeta($doc);
$unitKerja = (string) ($unitKerja ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari');

$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$ov = static function (string $key, string $default = '') use ($oldInput): string {
    if (!array_key_exists($key, $oldInput)) {
        return $default;
    }
    $val = $oldInput[$key];
    return is_scalar($val) ? (string) $val : $default;
};
$currentKat = $ov('kategori', (string) ($doc['kategori'] ?? ''));
$currentKlas = $ov('kode_klasifikasi', (string) ($doc['kode_klasifikasi'] ?? ''));
$currentVis = $ov('visibility', (string) ($doc['visibility'] ?? 'public'));
$currentSkkaad = $ov('skkaad', (string) ($doc['skkaad'] ?? 'Biasa'));
$currentMedia = $ov('media_arsip', (string) ($doc['media_arsip'] ?? 'Tekstual'));
$currentLembar = max(1, (int) $ov('jumlah_lembar', (string) max(1, (int) ($doc['jumlah_lembar'] ?? 1))));
$currentVital = array_key_exists('is_vital', $oldInput) ? ($ov('is_vital') !== '') : ((int) ($doc['is_vital'] ?? 0) === 1);
$currentUraian = $ov('uraian_informasi', (string) ($doc['uraian_informasi'] ?? ''));
$currentIdJra = array_key_exists('id_jra', $oldInput)
    ? (int) $ov('id_jra')
    : ($doc['id_jra'] !== null ? (int) $doc['id_jra'] : 0);
$currentNomor = $ov('nomor_surat', (string) ($doc['nomor_surat'] ?? ''));
$currentJudul = $ov('judul', (string) ($doc['judul'] ?? ''));
$currentTglSurat = $ov('tgl_surat', (string) ($doc['tgl_surat'] ?? ''));
$currentTglTerima = $ov('tgl_terima', (string) ($doc['tgl_terima'] ?? ''));
$currentAsal = $ov('asal_surat', (string) ($doc['asal_surat'] ?? ''));
$currentTujuan = $ov('tujuan_surat', (string) ($doc['tujuan_surat'] ?? ''));
$currentRetensiUpdate = $ov('retensi_update', 'tetap');
$currentTglRetensiCustom = $ov('tgl_retensi_custom', '');
$isSuratMasukDoc = strcasecmp(trim($currentKat), 'Surat Masuk') === 0;
$oldPejabat = array_key_exists('pejabat_ttd', $oldInput) && is_array($oldInput['pejabat_ttd']) ? $oldInput['pejabat_ttd'] : null;
$preserveExplicitPublic = isset($preserveExplicitPublic) ? (bool) $preserveExplicitPublic : false;
if (array_key_exists('visibility_explicit', $oldInput)) {
    $preserveExplicitPublic = $ov('visibility_explicit') === '1';
}
$idBerkas = !empty($doc['id_berkas']) ? (int) $doc['id_berkas'] : 0;
$berkasGrup = (string) ($doc['berkas_grup_primer'] ?? '');
$berkasNo = (int) ($doc['berkas_no_berkas'] ?? 0);
$berkasJudul = (string) ($doc['berkas_judul'] ?? '');
$berkasStatus = (string) ($doc['berkas_status'] ?? '');
$effectiveEndDate = $idBerkas > 0
    ? trim((string) ($doc['berkas_tgl_akhir_aktif'] ?? ''))
    : trim((string) ($doc['tgl_retensi'] ?? ''));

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

$fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=inline');
$fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=download');
$klasApiUrl = AppUrlHelper::url('?api=klasifikasi_search');
$jraApiUrl = AppUrlHelper::url('?api=jra_recommend');
$hasFile = trim((string) ($doc['file_path'] ?? '')) !== '';
?>
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">
                <?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '-')) ?>
            </span>
            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $badgeToneMap[$statusMeta['tone']] ?? $badgeToneMap['slate'] ?>">
                <?= SecurityHelper::e($statusMeta['label']) ?>
            </span>
            <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= $skkaadBadgeMap[$currentSkkaad] ?? $skkaadBadgeMap['Biasa'] ?>">
                SKKAAD: <?= SecurityHelper::e($currentSkkaad) ?>
            </span>
            <?php if ($currentVital): ?>
                <span class="rounded-full border border-orange-200 bg-orange-50 px-2 py-0.5 text-[11px] font-bold text-orange-700 dark:border-orange-500/30 dark:bg-orange-500/15 dark:text-orange-300">Vital</span>
            <?php endif; ?>
            <span class="text-slate-500 dark:text-slate-400">
                <?php if ($effectiveEndDate !== '' && $effectiveEndDate !== '0000-00-00'): ?>
                    s.d. <?= SecurityHelper::e(DateHelper::formatIndo($effectiveEndDate)) ?>
                <?php elseif ($statusMeta['code'] === 'menunggu_tutup'): ?>
                    (berkas masih terbuka)
                <?php elseif ($statusMeta['code'] === 'permanen'): ?>
                    Permanen
                <?php else: ?>
                    -
                <?php endif; ?>
            </span>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($hasFile): ?>
                <a href="<?= SecurityHelper::e($fileViewUrl) ?>" target="_blank" rel="noopener" class="btn-secondary text-xs">
                    Lihat PDF Saat Ini
                </a>
            <?php endif; ?>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $returnPage)) ?>" class="btn-secondary text-xs">
                &larr; Kembali
            </a>
        </div>
    </div>

    <?php if ($idBerkas > 0): ?>
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-xs dark:border-blue-500/30 dark:bg-blue-500/10">
            <div class="min-w-0">
                <span class="font-semibold text-blue-800 dark:text-blue-200">Berkas Induk:</span>
                <span class="ml-1 rounded bg-white px-1.5 py-0.5 font-mono font-bold text-slate-900 dark:bg-slate-800 dark:text-white">
                    <?= SecurityHelper::e($berkasGrup . ' #' . $berkasNo) ?>
                </span>
                <span class="ml-1 font-medium text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($berkasJudul) ?></span>
                <span class="ml-2 text-[11px] text-slate-600 dark:text-slate-300">(<?= $berkasStatus === 'tertutup' ? 'Tertutup' : 'Terbuka' ?>)</span>
            </div>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas)) ?>"
               class="shrink-0 font-semibold text-role-primary hover:underline">
                Kelola Berkas &rarr;
            </a>
        </div>
    <?php else: ?>
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <span>Dokumen ini belum tergabung dalam berkas mana pun.</span>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas&tab=belum')) ?>" class="font-semibold underline">Masukkan ke Berkas &rarr;</a>
        </div>
    <?php endif; ?>

    <form id="form-edit-arsip"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_update')) ?>"
          method="POST"
          enctype="multipart/form-data"
          data-jra-api="<?= SecurityHelper::e($jraApiUrl) ?>"
          data-unit-kerja="<?= SecurityHelper::e($unitKerja) ?>"
          class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
        <input type="hidden" name="return_page" value="<?= SecurityHelper::e($returnPage) ?>">
        <input type="hidden" name="has_archival_fields" value="1">
        <input type="hidden" name="id_jra" id="edit_id_jra" value="<?= $currentIdJra > 0 ? $currentIdJra : '' ?>">
        <?php $preserveExplicitPublic = (in_array($currentSkkaad, ['Rahasia', 'Sangat Rahasia'], true) && $currentVis === 'public'); ?>
        <input type="hidden" name="visibility_explicit" id="edit_visibility_explicit" value="<?= $preserveExplicitPublic ? '1' : '0' ?>">

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="edit_nomor" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Surat <span class="text-red-500">*</span></label>
                <input type="text" id="edit_nomor" name="nomor_surat" required maxlength="100"
                       value="<?= SecurityHelper::e($currentNomor) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_kategori" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Naskah / Kategori <span class="text-red-500">*</span></label>
                <select id="edit_kategori" name="kategori" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php
                    $seenKat = false;
                    foreach ($jenisList as $jn):
                        $jName = (string) ($jn['nama_jenis'] ?? '');
                        if ($jName === '') continue;
                        if ($jName === $currentKat) $seenKat = true;
                        $jIsMasuk = NumberingHelper::isSuratMasuk($jName) ? 1 : 0;
                        $jButuhTujuan = (int) ($jn['butuh_tujuan'] ?? 0);
                        ?>
                        <option value="<?= SecurityHelper::e($jName) ?>"
                                data-is-masuk="<?= $jIsMasuk ?>"
                                data-butuh-tujuan="<?= $jButuhTujuan ?>"
                                <?= $jName === $currentKat ? 'selected' : '' ?>>
                            <?= SecurityHelper::e($jName) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (!$seenKat && $currentKat !== ''): ?>
                        <option value="<?= SecurityHelper::e($currentKat) ?>"
                                data-is-masuk="<?= NumberingHelper::isSuratMasuk($currentKat) ? 1 : 0 ?>"
                                data-butuh-tujuan="1"
                                selected><?= SecurityHelper::e($currentKat) ?></option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="edit_judul" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul / Perihal <span class="text-red-500">*</span></label>
                <input type="text" id="edit_judul" name="judul" required maxlength="200"
                       value="<?= SecurityHelper::e($currentJudul) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_tgl_surat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Surat <span class="text-red-500">*</span></label>
                <input type="date" id="edit_tgl_surat" name="tgl_surat" required
                       value="<?= SecurityHelper::e($currentTglSurat) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div id="edit-tgl-terima-wrap">
                <label for="edit_tgl_terima" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Terima (Surat Masuk)</label>
                <input type="date" id="edit_tgl_terima" name="tgl_terima"
                       value="<?= SecurityHelper::e($currentTglTerima) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div id="edit-asal-wrap">
                <label for="edit_asal" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Asal Surat / Pengirim</label>
                <input type="text" id="edit_asal" name="asal_surat" maxlength="150"
                       value="<?= SecurityHelper::e($currentAsal) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div id="edit-tujuan-wrap">
                <label for="edit_tujuan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tujuan Surat / Penerima</label>
                <input type="text" id="edit_tujuan" name="tujuan_surat" maxlength="150"
                       value="<?= SecurityHelper::e($currentTujuan) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <span class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi</span>
                <input type="hidden" id="edit_klasifikasi" name="kode_klasifikasi" value="<?= SecurityHelper::e($currentKlas) ?>">
                <button type="button"
                        data-open-klas-picker
                        data-klas-api="<?= SecurityHelper::e($klasApiUrl) ?>"
                        data-target-input="edit_klasifikasi"
                        data-target-label="edit-klasifikasi-label"
                        data-allow-clear="1"
                        data-empty-label="Tidak Ada / Kosong"
                        class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-xs text-slate-700 hover:border-role-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <span id="edit-klasifikasi-label" class="truncate"><?= $currentKlas !== '' ? '[' . SecurityHelper::e($currentKlas) . ']' : 'Tidak Ada / Kosong' ?></span>
                    <span class="shrink-0 font-semibold text-role-primary">Cari</span>
                </button>
            </div>

            <div>
                <label for="edit_skkaad" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">SKKAAD</label>
                <select id="edit_skkaad" name="skkaad" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'] as $skOpt): ?>
                        <option value="<?= $skOpt ?>" <?= $skOpt === $currentSkkaad ? 'selected' : '' ?>><?= $skOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="edit_media" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Media Arsip</label>
                <select id="edit_media" name="media_arsip" data-modal-picker="off"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (['Tekstual', 'Elektronik', 'Foto', 'Kartografi', 'Audio/Visual'] as $mOpt): ?>
                        <option value="<?= $mOpt ?>" <?= $mOpt === $currentMedia ? 'selected' : '' ?>><?= $mOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="edit-visibility-wrap" class="<?= $isSuratMasukDoc ? 'hidden' : '' ?>">
                <label for="edit_visibility" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Visibilitas</label>
                <select id="edit_visibility" name="visibility" data-modal-picker="off" <?= $isSuratMasukDoc ? 'disabled' : '' ?>
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="public" <?= $currentVis === 'public' ? 'selected' : '' ?>>Publik Internal</option>
                    <option value="private" <?= $currentVis === 'private' ? 'selected' : '' ?>>Privat / Terbatas</option>
                </select>
            </div>

            <div>
                <label for="edit_lembar" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Lembar</label>
                <input type="number" id="edit_lembar" name="jumlah_lembar" min="0" value="<?= $currentLembar ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Isi 0/kosong saat mengganti PDF untuk hitung otomatis dari halaman PDF baru.</p>
            </div>

            <div class="flex items-center pt-5">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-orange-200 bg-orange-50/70 px-3 py-2 text-xs font-semibold text-orange-800 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-200">
                    <input type="checkbox" name="is_vital" value="1" <?= $currentVital ? 'checked' : '' ?> class="h-4 w-4 rounded border-orange-300 text-orange-600 focus:ring-orange-500">
                    Tandai sebagai Arsip Vital
                </label>
            </div>

            <div class="sm:col-span-2">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="edit_uraian" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Uraian Informasi Arsip</label>
                    <button type="button" id="btn-edit-reset-uraian" class="text-[11px] font-semibold text-role-primary hover:underline">Susun Ulang Baku</button>
                </div>
                <textarea id="edit_uraian" name="uraian_informasi" rows="2"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($currentUraian) ?></textarea>
            </div>
        </div>

        <div id="edit-jra-card" class="rounded-xl border border-blue-200 bg-blue-50/60 p-3 text-xs dark:border-blue-500/30 dark:bg-blue-500/10"></div>

        <!-- Penilaian Kembali Retensi -->
        <section class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengaturan &amp; Penilaian Kembali Retensi</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit_retensi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tindakan Retensi</label>
                    <select id="edit_retensi" name="retensi_update" data-modal-picker="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="tetap" <?= $currentRetensiUpdate === 'tetap' ? 'selected' : '' ?>>Biarkan Sesuai Saat Ini</option>
                        <?php foreach ($retentionOptions as $opt): ?>
                            <option value="<?= SecurityHelper::e($opt) ?>" <?= $currentRetensiUpdate === (string) $opt ? 'selected' : '' ?>>Perpanjang / Tetapkan: <?= SecurityHelper::e($opt) ?></option>
                        <?php endforeach; ?>
                        <option value="custom" <?= $currentRetensiUpdate === 'custom' ? 'selected' : '' ?>>Tanggal Kustom...</option>
                        <option value="force_inaktif" <?= $currentRetensiUpdate === 'force_inaktif' ? 'selected' : '' ?>>Pindahkan ke Inaktif Sekarang</option>
                    </select>
                </div>
                <div id="edit-custom-ret-wrap" class="<?= $currentRetensiUpdate === 'custom' ? '' : 'hidden' ?>">
                    <label for="edit_tgl_retensi_custom" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Retensi Kustom</label>
                    <input type="date" id="edit_tgl_retensi_custom" name="tgl_retensi_custom" value="<?= SecurityHelper::e($currentTglRetensiCustom) ?>" <?= $currentRetensiUpdate === 'custom' ? '' : 'disabled' ?>
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>
        </section>

        <!-- Optional PDF Replacement -->
        <section class="space-y-2 border-t border-slate-200 pt-5 dark:border-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Ganti Berkas PDF (Opsional)</h3>
                <?php if ($hasFile): ?>
                    <a href="<?= SecurityHelper::e($fileDownloadUrl) ?>" class="text-xs font-semibold text-role-primary hover:underline">
                        Unduh PDF Saat Ini
                    </a>
                <?php else: ?>
                    <span class="text-xs italic text-slate-500 dark:text-slate-400">PDF fisik telah dihapus</span>
                <?php endif; ?>
            </div>
            <input type="file" name="file_dokumen" accept="application/pdf,.pdf"
                   class="block w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <p class="text-[11px] text-amber-700 dark:text-amber-300">
                Mengganti PDF akan mereset status TTD QR menjadi <strong>Pending</strong>.
            </p>
            <?php if (!empty($doc['file_hash'])): ?>
                <div class="font-mono text-[10px] text-slate-500 break-all">
                    SHA-256: <?= SecurityHelper::e((string) $doc['file_hash']) ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Pejabat Satker QR -->
        <section id="edit-pejabat-section" class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pejabat Penandatangan QR</h3>
                <input type="search" id="edit-search-pejabat" placeholder="Cari pejabat..."
                       class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 sm:w-52">
            </div>
            <div id="edit-pejabat-grid" class="grid max-h-56 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2">
                <?php foreach ($pejabatList as $pj): ?>
                    <?php
                    $pjId = (int) ($pj['id_pejabat'] ?? 0);
                    $pjNama = (string) ($pj['nama_lengkap'] ?? '');
                    $pjJab = (string) ($pj['jabatan'] ?? '');
                    $pjNip = trim((string) ($pj['nip'] ?? ''));
                    $pjSearch = strtolower($pjNama . ' ' . $pjJab . ' ' . $pjNip);
                    $isSigned = isset($signedIds[$pjId]);
                    $isPending = isset($pendingIds[$pjId]);
                    ?>
                    <label data-edit-pejabat-item="<?= SecurityHelper::e($pjSearch) ?>"
                           class="flex items-start gap-2.5 rounded-lg border p-2.5 <?= $isSigned ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'cursor-pointer border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800/50' ?>">
                        <input type="checkbox"
                               name="pejabat_ttd[]"
                               value="<?= $pjId ?>"
                               data-is-signed="<?= $isSigned ? '1' : '0' ?>"
                               <?= $oldPejabat !== null ? (in_array((string) $pjId, array_map('strval', $oldPejabat), true) ? 'checked' : '') : (($isSigned || $isPending) ? 'checked' : '') ?>
                               <?= $isSigned ? 'disabled' : '' ?>
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                        <span class="min-w-0">
                            <span class="flex items-center gap-1.5 text-xs font-semibold text-slate-900 dark:text-white">
                                <?= SecurityHelper::e($pjNama) ?>
                                <?php if ($isSigned): ?>
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Signed</span>
                                <?php elseif ($isPending): ?>
                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Pending</span>
                                <?php endif; ?>
                            </span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($pjJab) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $returnPage)) ?>"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </a>
            <button type="submit" class="btn-role">Simpan Perubahan</button>
        </div>
    </form>

    <?php $hasActiveQr = (trim((string) ($doc['signed_file_hash'] ?? '')) !== '' || $signedIds !== []); ?>
    <?php if ($hasActiveQr): ?>
        <section class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 shadow-card dark:border-amber-500/30 dark:bg-amber-500/10">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <h3 class="text-sm font-bold text-amber-900 dark:text-amber-200">Status Tanda Tangan QR Aktif</h3>
                    <p class="text-xs text-amber-800 dark:text-amber-300">
                        Dokumen ini memiliki berkas bertanda tangan QR. Anda dapat membatalkan atau menghapus QR untuk kembali ke berkas PDF asli sebelum QR.
                        <?php if (count($signedIds) > 1): ?>
                            <strong>Catatan:</strong> Terdapat <?= count($signedIds) ?> penandatangan; seluruh stempel QR akan dikembalikan ke file asli.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <?php if ($hasFile): ?>
                        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=asli')) ?>"
                           target="_blank" rel="noopener"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Lihat PDF Asli (Sebelum QR)
                        </a>
                    <?php endif; ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=batal_ttd_qr')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="<?= SecurityHelper::e('Batalkan tanda tangan QR dokumen ini dan kembalikan ke status Pending serta PDF asli sebelum QR?') ?>"
                          data-confirm-title="Batalkan TTD QR"
                          data-confirm-ok="Ya, Batalkan QR">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
                        <input type="hidden" name="mode" value="pending">
                        <input type="hidden" name="return_page" value="edit_dokumen">
                        <button type="submit"
                                class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-slate-900 dark:text-amber-300">
                            Batalkan TTD QR
                        </button>
                    </form>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=batal_ttd_qr')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="<?= SecurityHelper::e('Hapus seluruh tanda tangan QR dan antrean penandatangan dokumen ini? Berkas akan dikembalikan ke PDF asli sebelum QR.') ?>"
                          data-confirm-title="Hapus TTD QR"
                          data-confirm-ok="Ya, Hapus QR"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
                        <input type="hidden" name="mode" value="hapus">
                        <input type="hidden" name="return_page" value="edit_dokumen">
                        <button type="submit"
                                class="rounded-lg border border-rose-300 bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                            Hapus TTD QR
                        </button>
                    </form>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form-edit-arsip');
    const sel = document.getElementById('edit_retensi');
    const wrap = document.getElementById('edit-custom-ret-wrap');
    const dateInput = document.getElementById('edit_tgl_retensi_custom');
    const klasInput = document.getElementById('edit_klasifikasi');
    const jraInput = document.getElementById('edit_id_jra');
    const jraCard = document.getElementById('edit-jra-card');
    const skkaadSel = document.getElementById('edit_skkaad');
    const visSel = document.getElementById('edit_visibility');
    const visExplicit = document.getElementById('edit_visibility_explicit');
    const uraianInput = document.getElementById('edit_uraian');
    const resetUraianBtn = document.getElementById('btn-edit-reset-uraian');

    const jraApi = form ? (form.getAttribute('data-jra-api') || '?api=jra_recommend') : '?api=jra_recommend';
    const unitKerja = form ? (form.getAttribute('data-unit-kerja') || '') : '';

    function sync() {
        const isCustom = sel.value === 'custom';
        wrap.classList.toggle('hidden', !isCustom);
        dateInput.disabled = !isCustom;
        dateInput.required = isCustom;
    }
    sel.addEventListener('change', sync);
    sync();

    const kategoriSel = document.getElementById('edit_kategori');
    const editVisibilityWrap = document.getElementById('edit-visibility-wrap');
    const editVisibilitySelect = document.getElementById('edit_visibility');
    function toggleEditVisibility() {
        if (!kategoriSel || !editVisibilityWrap || !editVisibilitySelect) return;
        const isMasuk = (kategoriSel.value || '').trim().toLowerCase() === 'surat masuk';
        editVisibilityWrap.classList.toggle('hidden', isMasuk);
        editVisibilitySelect.disabled = isMasuk;
    }
    toggleEditVisibility();
    if (kategoriSel) kategoriSel.addEventListener('change', toggleEditVisibility);
    const tglTerimaWrap = document.getElementById('edit-tgl-terima-wrap');
    const tglTerimaInput = document.getElementById('edit_tgl_terima');
    const asalWrap = document.getElementById('edit-asal-wrap');
    const asalInput = document.getElementById('edit_asal');
    const tujuanWrap = document.getElementById('edit-tujuan-wrap');
    const tujuanInput = document.getElementById('edit_tujuan');
    const pejabatSection = document.getElementById('edit-pejabat-section');
    const searchPejabat = document.getElementById('edit-search-pejabat');

    function syncEditFieldsByKategori() {
        if (!kategoriSel) return;
        const opt = kategoriSel.options[kategoriSel.selectedIndex];
        const isMasuk = !!(opt && (opt.getAttribute('data-is-masuk') === '1' || opt.value.trim().toLowerCase() === 'surat masuk'));
        const butuhTujuan = !!(opt && opt.getAttribute('data-butuh-tujuan') === '1');

        if (tglTerimaWrap && tglTerimaInput) {
            tglTerimaWrap.classList.toggle('hidden', !isMasuk);
            tglTerimaInput.disabled = !isMasuk;
        }
        if (asalWrap && asalInput) {
            asalWrap.classList.toggle('hidden', !isMasuk);
            asalInput.disabled = !isMasuk;
        }
        if (tujuanWrap && tujuanInput) {
            const showTujuan = !isMasuk && butuhTujuan;
            tujuanWrap.classList.toggle('hidden', !showTujuan);
            tujuanInput.disabled = !showTujuan;
        }
        if (pejabatSection) {
            pejabatSection.classList.toggle('hidden', isMasuk);
            pejabatSection.querySelectorAll('input[name="pejabat_ttd[]"]').forEach(function (cb) {
                const lockedSigned = cb.getAttribute('data-is-signed') === '1';
                cb.disabled = isMasuk || lockedSigned;
            });
        }
    }

    if (kategoriSel) {
        kategoriSel.addEventListener('change', function () {
            syncEditFieldsByKategori();
            refreshJra();
        });
    }
    syncEditFieldsByKategori();

    if (searchPejabat) {
        searchPejabat.addEventListener('input', function () {
            const q = searchPejabat.value.trim().toLowerCase();
            document.querySelectorAll('[data-edit-pejabat-item]').forEach(function (label) {
                const hay = label.getAttribute('data-edit-pejabat-item') || '';
                label.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        });
    }

    if (skkaadSel && visSel) {
        skkaadSel.addEventListener('change', function () {
            if (visExplicit.value !== '1') {
                const isClassified = skkaadSel.value === 'Rahasia' || skkaadSel.value === 'Sangat Rahasia';
                visSel.value = isClassified ? 'private' : 'public';
            }
        });
        visSel.addEventListener('change', function () {
            visExplicit.value = '1';
        });
    }

    if (resetUraianBtn && window.SarsipModals) {
        resetUraianBtn.addEventListener('click', function () {
            uraianInput.value = window.SarsipModals.formatUraianInformasi({
                kategori: document.getElementById('edit_kategori').value,
                asalSurat: document.getElementById('edit_asal').value,
                tujuanSurat: document.getElementById('edit_tujuan').value,
                nomorSurat: document.getElementById('edit_nomor').value,
                tglSurat: document.getElementById('edit_tgl_surat').value,
                judul: document.getElementById('edit_judul').value,
                unitKerja: unitKerja,
            });
        });
    }

    function refreshJra() {
        if (!jraCard || !window.SarsipModals) return;
        const kode = klasInput ? klasInput.value.trim() : '';
        if (!kode) {
            jraCard.classList.add('hidden');
            return;
        }
        jraCard.classList.remove('hidden');
        jraCard.textContent = 'Memuat rekomendasi JRA PED-1/2020...';
        window.SarsipModals.fetchJraRecommendation(jraApi, {
            kodeKlasifikasi: kode,
            kategori: document.getElementById('edit_kategori').value,
            tglSurat: document.getElementById('edit_tgl_surat').value,
        }).then(function (data) {
            window.SarsipModals.renderJraCard(jraCard, data, jraInput.value, function (rule) {
                jraInput.value = rule ? String(rule.id_jra || '') : '';
            });
        }).catch(function () {
            jraCard.classList.add('hidden');
        });
    }
    if (klasInput) {
        klasInput.addEventListener('change', function () {
            jraInput.value = '';
            refreshJra();
        });
    }
    refreshJra();
});
</script>
