<?php
declare(strict_types=1);

$doc = is_array($doc ?? null) ? $doc : [];
$idDoc = (int) ($doc['id_doc'] ?? 0);
$returnPage = (string) ($returnPage ?? 'data_dokumen');
$retentionOptions = is_array($retentionOptions ?? null) ? $retentionOptions : ['1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun', 'Permanen'];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$klasifikasiGroups = is_array($klasifikasiGroups ?? null) ? $klasifikasiGroups : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$signedIds = is_array($signedPejabatIds ?? null) ? $signedPejabatIds : [];
$pendingIds = is_array($pendingPejabatIds ?? null) ? $pendingPejabatIds : [];

$currentKat = (string) ($doc['kategori'] ?? '');
$currentKlas = (string) ($doc['kode_klasifikasi'] ?? '');
$currentVis = (string) ($doc['visibility'] ?? 'public');
$currentRetStatus = (string) ($doc['status_retensi'] ?? 'aktif');
$currentTglRet = (string) ($doc['tgl_retensi'] ?? '');
$fileViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=inline');
$fileDownloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=download');
?>
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '-')) ?>
            </p>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                Status Retensi:
                <?php if ($currentRetStatus === 'inaktif'): ?>
                    <span class="font-semibold text-red-600 dark:text-red-400">Inaktif</span>
                <?php else: ?>
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">Aktif</span>
                <?php endif; ?>
                &middot;
                <?= $currentTglRet !== '' && $currentTglRet !== '0000-00-00' ? 'Berlaku s.d. ' . SecurityHelper::e(DateHelper::formatIndo($currentTglRet)) : 'Permanen' ?>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= SecurityHelper::e($fileViewUrl) ?>" target="_blank" rel="noopener"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Lihat PDF Saat Ini
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=' . $returnPage)) ?>"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                &larr; Kembali
            </a>
        </div>
    </div>

    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_update')) ?>"
          method="POST"
          enctype="multipart/form-data"
          class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
        <input type="hidden" name="return_page" value="<?= SecurityHelper::e($returnPage) ?>">

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="edit_nomor" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Surat <span class="text-red-500">*</span></label>
                <input type="text" id="edit_nomor" name="nomor_surat" required maxlength="100"
                       value="<?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '')) ?>"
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
                        ?>
                        <option value="<?= SecurityHelper::e($jName) ?>" <?= $jName === $currentKat ? 'selected' : '' ?>>
                            <?= SecurityHelper::e($jName) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (!$seenKat && $currentKat !== ''): ?>
                        <option value="<?= SecurityHelper::e($currentKat) ?>" selected><?= SecurityHelper::e($currentKat) ?></option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="edit_judul" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul / Perihal <span class="text-red-500">*</span></label>
                <input type="text" id="edit_judul" name="judul" required maxlength="200"
                       value="<?= SecurityHelper::e((string) ($doc['judul'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_tgl_surat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Surat <span class="text-red-500">*</span></label>
                <input type="date" id="edit_tgl_surat" name="tgl_surat" required
                       value="<?= SecurityHelper::e((string) ($doc['tgl_surat'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_tgl_terima" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Terima (Surat Masuk)</label>
                <input type="date" id="edit_tgl_terima" name="tgl_terima"
                       value="<?= SecurityHelper::e((string) ($doc['tgl_terima'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_asal" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Asal Surat / Pengirim</label>
                <input type="text" id="edit_asal" name="asal_surat" maxlength="150"
                       value="<?= SecurityHelper::e((string) ($doc['asal_surat'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_tujuan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tujuan Surat / Penerima</label>
                <input type="text" id="edit_tujuan" name="tujuan_surat" maxlength="150"
                       value="<?= SecurityHelper::e((string) ($doc['tujuan_surat'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div>
                <label for="edit_klasifikasi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi</label>
                <select id="edit_klasifikasi" name="kode_klasifikasi"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Tidak Ada / Kosong --</option>
                    <?php foreach ($klasifikasiGroups as $grp): ?>
                        <?php
                        $items = is_array($grp['items'] ?? null) ? $grp['items'] : [];
                        if ($items === [] && !empty($grp['root_item']) && is_array($grp['root_item'])) {
                            $items = [$grp['root_item']];
                        }
                        if ($items === []) continue;
                        ?>
                        <optgroup label="<?= SecurityHelper::e((string) $grp['root_name']) ?>">
                            <?php foreach ($items as $item): ?>
                                <?php $kKode = (string) ($item['kode'] ?? ''); ?>
                                <option value="<?= SecurityHelper::e($kKode) ?>" <?= $kKode === $currentKlas ? 'selected' : '' ?>>
                                    [<?= SecurityHelper::e($kKode) ?>] <?= SecurityHelper::e((string) ($item['nama'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="edit_visibility" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Visibilitas</label>
                <select id="edit_visibility" name="visibility"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="public" <?= $currentVis === 'public' ? 'selected' : '' ?>>Publik Internal</option>
                    <option value="private" <?= $currentVis === 'private' ? 'selected' : '' ?>>Privat / Terbatas</option>
                </select>
            </div>
        </div>

        <!-- Penilaian Kembali Retensi -->
        <section class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pengaturan &amp; Penilaian Kembali Retensi</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit_retensi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tindakan Retensi</label>
                    <select id="edit_retensi" name="retensi_update"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="tetap" selected>Biarkan Sesuai Saat Ini</option>
                        <?php foreach ($retentionOptions as $opt): ?>
                            <option value="<?= SecurityHelper::e($opt) ?>">Perpanjang / Tetapkan: <?= SecurityHelper::e($opt) ?></option>
                        <?php endforeach; ?>
                        <option value="custom">Tanggal Kustom...</option>
                        <option value="force_inaktif">Pindahkan ke Inaktif Sekarang</option>
                    </select>
                </div>
                <div id="edit-custom-ret-wrap" class="hidden">
                    <label for="edit_tgl_retensi_custom" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Retensi Kustom</label>
                    <input type="date" id="edit_tgl_retensi_custom" name="tgl_retensi_custom" disabled
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>
        </section>

        <!-- Optional PDF Replacement -->
        <section class="space-y-2 border-t border-slate-200 pt-5 dark:border-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Ganti Berkas PDF (Opsional)</h3>
                <a href="<?= SecurityHelper::e($fileDownloadUrl) ?>" class="text-xs font-semibold text-role-primary hover:underline">
                    Unduh PDF Saat Ini
                </a>
            </div>
            <input type="file" name="file_dokumen" accept="application/pdf,.pdf"
                   class="block w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <p class="text-[11px] text-amber-700 dark:text-amber-300">
                Perhatian: Mengunggah PDF baru akan menghitung ulang hash SHA-256, menghapus PDF bertanda tangan lama, dan mereset status pejabat penandatangan menjadi <strong>Pending</strong> untuk ditandatangani ulang.
            </p>
            <?php if (!empty($doc['file_hash'])): ?>
                <div class="font-mono text-[10px] text-slate-500 break-all">
                    SHA-256: <?= SecurityHelper::e((string) $doc['file_hash']) ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Pejabat TTD QR -->
        <section class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pejabat Penandatangan QR</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Pejabat yang sudah menandatangani QR tidak dapat dihapus centangnya; Anda dapat menambah atau mengubah antrean pending.</p>
            <div class="grid max-h-56 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2">
                <?php foreach ($pejabatList as $pj): ?>
                    <?php
                    $pjId = (int) ($pj['id_pejabat'] ?? 0);
                    $isSigned = isset($signedIds[$pjId]);
                    $isPending = isset($pendingIds[$pjId]);
                    ?>
                    <label class="flex items-start gap-2.5 rounded-lg border p-2.5 <?= $isSigned ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'cursor-pointer border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800/50' ?>">
                        <input type="checkbox"
                               name="pejabat_ttd[]"
                               value="<?= $pjId ?>"
                               <?= ($isSigned || $isPending) ? 'checked' : '' ?>
                               <?= $isSigned ? 'disabled' : '' ?>
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                        <span class="min-w-0">
                            <span class="flex items-center gap-1.5 text-xs font-semibold text-slate-900 dark:text-white">
                                <?= SecurityHelper::e((string) ($pj['nama_lengkap'] ?? '')) ?>
                                <?php if ($isSigned): ?>
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Signed</span>
                                <?php elseif ($isPending): ?>
                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Pending</span>
                                <?php endif; ?>
                            </span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) ($pj['jabatan'] ?? '')) ?></span>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('edit_retensi');
    const wrap = document.getElementById('edit-custom-ret-wrap');
    const dateInput = document.getElementById('edit_tgl_retensi_custom');
    function sync() {
        const isCustom = sel.value === 'custom';
        wrap.classList.toggle('hidden', !isCustom);
        dateInput.disabled = !isCustom;
        dateInput.required = isCustom;
    }
    sel.addEventListener('change', sync);
    sync();
});
</script>
