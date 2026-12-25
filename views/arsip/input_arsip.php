<?php
declare(strict_types=1);

$activeMode = ($activeMode ?? 'internal') === 'masuk' ? 'masuk' : 'internal';
$today = (string) ($today ?? date('Y-m-d'));
$retentionOptions = is_array($retentionOptions ?? null) ? $retentionOptions : ['1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun', 'Permanen'];
$unusedPenomoran = is_array($unusedPenomoran ?? null) ? $unusedPenomoran : [];
$klasifikasiGroups = is_array($klasifikasiGroups ?? null) ? $klasifikasiGroups : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
?>
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Pilih sumber pencatatan arsip: naskah internal dari <strong>Penomoran Surat</strong> atau <strong>Surat Masuk</strong> dari instansi eksternal.
        </p>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_dokumen')) ?>"
           class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
            &larr; Kembali ke Daftar Arsip
        </a>
    </div>

    <!-- 2-Mode Switcher Tabs -->
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="tablist" aria-label="Mode Input Arsip">
        <button type="button"
                role="tab"
                data-arsip-mode-btn="internal"
                aria-selected="<?= $activeMode === 'internal' ? 'true' : 'false' ?>"
                class="arsip-mode-tab flex items-start gap-3 rounded-xl border p-4 text-left transition">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                </svg>
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-bold text-slate-900 dark:text-white">Mode 1: Dari Penomoran Internal</span>
                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                    Gunakan nomor surat resmi yang telah di-generate (<?= count($unusedPenomoran) ?> tersedia).
                </span>
            </span>
        </button>

        <button type="button"
                role="tab"
                data-arsip-mode-btn="masuk"
                aria-selected="<?= $activeMode === 'masuk' ? 'true' : 'false' ?>"
                class="arsip-mode-tab flex items-start gap-3 rounded-xl border p-4 text-left transition">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-bold text-slate-900 dark:text-white">Mode 2: Surat Masuk (Eksternal)</span>
                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                    Catat nomor pengirim manual &amp; tanggal terima tanpa menyentuh counter internal.
                </span>
            </span>
        </button>
    </div>

    <form id="form-input-arsip"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_store')) ?>"
          method="POST"
          enctype="multipart/form-data"
          class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="mode" id="arsip_mode_input" value="<?= SecurityHelper::e($activeMode) ?>">

        <!-- MODE 1 PANEL -->
        <section id="panel-mode-internal" class="space-y-4 <?= $activeMode === 'internal' ? '' : 'hidden' ?>">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Identitas Naskah Internal</h3>
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=penomoran_surat')) ?>"
                   class="text-xs font-semibold text-role-primary hover:underline">
                    + Generate Nomor Baru
                </a>
            </div>

            <?php if ($unusedPenomoran === []): ?>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    Belum ada nomor surat internal yang berstatus <strong>Belum Dipakai</strong>. Silakan buat nomor terlebih dahulu melalui menu
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=penomoran_surat')) ?>" class="font-semibold underline">Penomoran Surat</a>.
                </div>
            <?php endif; ?>

            <div>
                <label for="id_penomoran" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Pilih Nomor Surat Internal <span class="text-red-500">*</span>
                </label>
                <select id="id_penomoran"
                        name="id_penomoran"
                        data-required-mode="internal"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-mono text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Nomor Surat Belum Terpakai --</option>
                    <?php foreach ($unusedPenomoran as $pen): ?>
                        <?php
                        $pid = (int) ($pen['id_penomoran'] ?? 0);
                        $pNomor = (string) ($pen['nomor_surat'] ?? '');
                        $pKat = (string) ($pen['kategori'] ?? '');
                        $pKlas = (string) ($pen['kode_klasifikasi'] ?? '');
                        $pTgl = (string) ($pen['tanggal'] ?? '');
                        $pPerihal = (string) ($pen['perihal'] ?? '');
                        $pTujuan = (string) ($pen['tujuan_surat'] ?? '');
                        ?>
                        <option value="<?= $pid ?>"
                                data-nomor="<?= SecurityHelper::e($pNomor) ?>"
                                data-kategori="<?= SecurityHelper::e($pKat) ?>"
                                data-klas="<?= SecurityHelper::e($pKlas) ?>"
                                data-tanggal="<?= SecurityHelper::e($pTgl) ?>"
                                data-perihal="<?= SecurityHelper::e($pPerihal) ?>"
                                data-tujuan="<?= SecurityHelper::e($pTujuan) ?>">
                            [<?= SecurityHelper::e($pKat) ?>] <?= SecurityHelper::e($pNomor) ?> — <?= SecurityHelper::e(mb_strimwidth($pPerihal, 0, 55, '…')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Auto-filled read-only summary preview -->
            <div id="penomoran-preview" class="hidden grid grid-cols-1 gap-3 rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs dark:border-blue-500/30 dark:bg-blue-500/10 sm:grid-cols-3">
                <div>
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Jenis Naskah</div>
                    <div id="prev-kategori" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</div>
                </div>
                <div>
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Kode Klasifikasi</div>
                    <div id="prev-klas" class="mt-0.5 font-mono font-semibold text-slate-900 dark:text-white">-</div>
                </div>
                <div>
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Nomor Surat</div>
                    <div id="prev-nomor" class="mt-0.5 font-mono font-semibold text-slate-900 dark:text-white">-</div>
                </div>
            </div>
        </section>

        <!-- MODE 2 PANEL -->
        <section id="panel-mode-masuk" class="space-y-4 <?= $activeMode === 'masuk' ? '' : 'hidden' ?>">
            <div class="border-b border-slate-100 pb-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Identitas Surat Masuk (Eksternal)</h3>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nomor_surat_masuk" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nomor Surat Pengirim <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="nomor_surat_masuk"
                           name="nomor_surat"
                           data-required-mode="masuk"
                           maxlength="100"
                           placeholder="Contoh: B/123/BMKG/I/2026"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="tgl_terima_masuk" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Diterima <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           id="tgl_terima_masuk"
                           name="tgl_terima"
                           data-required-mode="masuk"
                           value="<?= SecurityHelper::e($today) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="asal_surat_masuk" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Asal Surat / Instansi Pengirim <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="asal_surat_masuk"
                           name="asal_surat"
                           data-required-mode="masuk"
                           maxlength="150"
                           placeholder="Contoh: Kantor Gubernur Sultra"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="kode_klasifikasi_masuk" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Kode Klasifikasi Arsip
                    </label>
                    <select id="kode_klasifikasi_masuk"
                            name="kode_klasifikasi"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Kode Klasifikasi (Opsional) --</option>
                        <?php foreach ($klasifikasiGroups as $grp): ?>
                            <?php
                            $items = is_array($grp['items'] ?? null) ? $grp['items'] : [];
                            if ($items === [] && !empty($grp['root_item']) && is_array($grp['root_item'])) {
                                $items = [$grp['root_item']];
                            }
                            if ($items === []) {
                                continue;
                            }
                            ?>
                            <optgroup label="<?= SecurityHelper::e((string) $grp['root_name']) ?>">
                                <?php foreach ($items as $item): ?>
                                    <?php $kKode = (string) ($item['kode'] ?? ''); ?>
                                    <option value="<?= SecurityHelper::e($kKode) ?>">
                                        [<?= SecurityHelper::e($kKode) ?>] <?= SecurityHelper::e((string) ($item['nama'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <!-- SHARED METADATA -->
        <section class="space-y-4 border-t border-slate-200 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Detail Dokumen &amp; Masa Retensi</h3>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="judul_dokumen" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Judul / Perihal Dokumen <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="judul_dokumen"
                           name="judul"
                           required
                           maxlength="200"
                           placeholder="Ringkasan perihal dokumen arsip..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="tgl_surat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Surat <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           id="tgl_surat"
                           name="tgl_surat"
                           required
                           value="<?= SecurityHelper::e($today) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div id="tujuan-wrap">
                    <label for="tujuan_surat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tujuan Surat / Penerima
                    </label>
                    <input type="text"
                           id="tujuan_surat"
                           name="tujuan_surat"
                           maxlength="150"
                           placeholder="Contoh: Seluruh Pegawai / Kepala Basarnas"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="waktu_retensi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Masa Retensi <span class="text-red-500">*</span>
                    </label>
                    <select id="waktu_retensi"
                            name="waktu_retensi"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($retentionOptions as $opt): ?>
                            <option value="<?= SecurityHelper::e($opt) ?>" <?= $opt === '5 Tahun' ? 'selected' : '' ?>>
                                <?= SecurityHelper::e($opt) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="custom">Tanggal Kustom...</option>
                    </select>
                </div>

                <div id="custom-retention-wrap" class="hidden">
                    <label for="tgl_retensi_custom" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Retensi Kustom <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           id="tgl_retensi_custom"
                           name="tgl_retensi_custom"
                           disabled
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div>
                    <label for="visibility" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Visibilitas Arsip
                    </label>
                    <select id="visibility"
                            name="visibility"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="public" selected>Publik Internal (Dapat diverifikasi QR)</option>
                        <option value="private">Privat / Terbatas</option>
                    </select>
                </div>
            </div>

            <!-- Upload PDF -->
            <div>
                <label for="file_dokumen" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Unggah Berkas PDF <span class="text-red-500">*</span>
                </label>
                <div class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-4 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-800/40">
                    <input type="file"
                           id="file_dokumen"
                           name="file_dokumen"
                           accept="application/pdf,.pdf"
                           required
                           class="block w-full text-xs text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-700 dark:text-slate-300 dark:file:bg-slate-700 dark:file:hover:bg-slate-600">
                    <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Hanya file format <strong>.pdf</strong> yang diizinkan (maksimum 15 MB). Hash integritas SHA-256 dihitung otomatis saat penyimpanan.
                    </p>
                </div>
            </div>

            <!-- Multi-select Pejabat TTD QR -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100">Pejabat Penandatangan QR Code (Opsional)</h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Centang pejabat jika dokumen ini memerlukan pembubuhan TTD QR.</p>
                    </div>
                    <input type="search"
                           id="search-pejabat"
                           placeholder="Cari pejabat..."
                           class="mt-2 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 sm:mt-0 sm:w-48">
                </div>
                <?php if ($pejabatList === []): ?>
                    <p class="mt-3 text-xs italic text-slate-500 dark:text-slate-400">Belum ada pejabat aktif di Master Pejabat TTD.</p>
                <?php else: ?>
                    <div id="pejabat-checkbox-grid" class="mt-3 grid max-h-52 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2">
                        <?php foreach ($pejabatList as $pj): ?>
                            <?php
                            $pjId = (int) ($pj['id_pejabat'] ?? 0);
                            $pjNama = (string) ($pj['nama_lengkap'] ?? '');
                            $pjJab = (string) ($pj['jabatan'] ?? '');
                            $pjNip = trim((string) ($pj['nip'] ?? ''));
                            $pjSearch = strtolower($pjNama . ' ' . $pjJab . ' ' . $pjNip);
                            ?>
                            <label data-pejabat-item="<?= SecurityHelper::e($pjSearch) ?>"
                                   class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-900">
                                <input type="checkbox"
                                       name="pejabat_ttd[]"
                                       value="<?= $pjId ?>"
                                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                                <span class="min-w-0">
                                    <span class="block text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($pjNama) ?></span>
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($pjJab) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_dokumen')) ?>"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                Batal
            </a>
            <button type="submit" class="btn-role">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                Simpan Arsip Dokumen
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeInput = document.getElementById('arsip_mode_input');
    const panelInternal = document.getElementById('panel-mode-internal');
    const panelMasuk = document.getElementById('panel-mode-masuk');
    const modeButtons = document.querySelectorAll('[data-arsip-mode-btn]');
    const selectPenomoran = document.getElementById('id_penomoran');
    const previewBox = document.getElementById('penomoran-preview');
    const prevKat = document.getElementById('prev-kategori');
    const prevKlas = document.getElementById('prev-klas');
    const prevNomor = document.getElementById('prev-nomor');
    const judulInput = document.getElementById('judul_dokumen');
    const tglSuratInput = document.getElementById('tgl_surat');
    const tujuanInput = document.getElementById('tujuan_surat');
    const retensiSelect = document.getElementById('waktu_retensi');
    const customWrap = document.getElementById('custom-retention-wrap');
    const customDate = document.getElementById('tgl_retensi_custom');
    const searchPejabat = document.getElementById('search-pejabat');

    function setMode(mode) {
        const isMasuk = mode === 'masuk';
        modeInput.value = isMasuk ? 'masuk' : 'internal';
        panelInternal.classList.toggle('hidden', isMasuk);
        panelMasuk.classList.toggle('hidden', !isMasuk);

        modeButtons.forEach(function (btn) {
            const active = btn.getAttribute('data-arsip-mode-btn') === modeInput.value;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.classList.toggle('border-role-primary', active);
            btn.classList.toggle('bg-role-soft', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('border-slate-200', !active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('dark:border-slate-800', !active);
            btn.classList.toggle('dark:bg-slate-900', !active);
        });

        document.querySelectorAll('[data-required-mode]').forEach(function (el) {
            const reqMode = el.getAttribute('data-required-mode');
            const active = reqMode === modeInput.value;
            el.disabled = !active;
            el.required = active;
        });
    }

    setMode(modeInput.value);
    modeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setMode(btn.getAttribute('data-arsip-mode-btn'));
        });
    });

    if (selectPenomoran) {
        selectPenomoran.addEventListener('change', function () {
            const opt = selectPenomoran.options[selectPenomoran.selectedIndex];
            if (!opt || !opt.value) {
                previewBox.classList.add('hidden');
                return;
            }
            previewBox.classList.remove('hidden');
            prevKat.textContent = opt.getAttribute('data-kategori') || '-';
            prevKlas.textContent = opt.getAttribute('data-klas') || '-';
            prevNomor.textContent = opt.getAttribute('data-nomor') || '-';
            if (opt.getAttribute('data-perihal')) {
                judulInput.value = opt.getAttribute('data-perihal');
            }
            if (opt.getAttribute('data-tanggal')) {
                tglSuratInput.value = opt.getAttribute('data-tanggal');
            }
            if (opt.getAttribute('data-tujuan')) {
                tujuanInput.value = opt.getAttribute('data-tujuan');
            }
        });
    }

    function syncCustomRetention() {
        const isCustom = retensiSelect.value === 'custom';
        customWrap.classList.toggle('hidden', !isCustom);
        customDate.disabled = !isCustom;
        customDate.required = isCustom;
    }
    retensiSelect.addEventListener('change', syncCustomRetention);
    syncCustomRetention();

    if (searchPejabat) {
        searchPejabat.addEventListener('input', function () {
            const q = searchPejabat.value.trim().toLowerCase();
            document.querySelectorAll('[data-pejabat-item]').forEach(function (label) {
                const hay = label.getAttribute('data-pejabat-item') || '';
                label.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        });
    }
});
</script>
