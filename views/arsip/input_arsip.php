<?php
declare(strict_types=1);

$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$ov = static function (string $key, string $default = '') use ($oldInput): string {
    if (!array_key_exists($key, $oldInput)) {
        return $default;
    }
    $val = $oldInput[$key];
    return is_scalar($val) ? (string) $val : $default;
};
$activeMode = ($ov('mode', (string) ($activeMode ?? 'internal')) === 'masuk') ? 'masuk' : 'internal';
$oldPemberkasan = $ov('pemberkasan_mode', 'baru');
if (!in_array($oldPemberkasan, ['baru', 'gabung', 'tanpa'], true)) {
    $oldPemberkasan = 'baru';
}
$oldPejabat = is_array($oldInput['pejabat_ttd'] ?? null) ? $oldInput['pejabat_ttd'] : [];
$today = (string) ($today ?? date('Y-m-d'));
$retentionOptions = is_array($retentionOptions ?? null) ? $retentionOptions : ['1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun', 'Permanen'];
$unusedPenomoran = is_array($unusedPenomoran ?? null) ? $unusedPenomoran : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$unitKerja = (string) ($unitKerja ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari');

$jraApiUrl = AppUrlHelper::url('?api=jra_recommend');
$klasApiUrl = AppUrlHelper::url('?api=klasifikasi_search');
$berkasApiUrl = AppUrlHelper::url('?api=berkas_search');
?>
<div class="mx-auto max-w-4xl space-y-4">
    <div class="flex items-center justify-between gap-2">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas')) ?>" class="btn-secondary text-xs">
            Kelola Berkas
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_dokumen')) ?>" class="btn-secondary text-xs">
            &larr; Daftar Arsip
        </a>
    </div>

    <!-- 2-Mode Switcher Tabs -->
    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="tablist" aria-label="Mode Input Arsip">
        <button type="button"
                role="tab"
                data-arsip-mode-btn="internal"
                aria-selected="<?= $activeMode === 'internal' ? 'true' : 'false' ?>"
                class="arsip-mode-tab flex items-center gap-3 rounded-xl border px-4 py-3 text-left transition">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                </svg>
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-bold text-slate-900 dark:text-white">Penomoran Internal</span>
                <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                    <?= count($unusedPenomoran) ?> nomor belum dipakai
                </span>
            </span>
        </button>

        <button type="button"
                role="tab"
                data-arsip-mode-btn="masuk"
                aria-selected="<?= $activeMode === 'masuk' ? 'true' : 'false' ?>"
                class="arsip-mode-tab flex items-center gap-3 rounded-xl border px-4 py-3 text-left transition">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-bold text-slate-900 dark:text-white">Surat Masuk (Eksternal)</span>
                <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                    Nomor pengirim manual
                </span>
            </span>
        </button>
    </div>

    <form id="form-input-arsip"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=arsip_store')) ?>"
          method="POST"
          enctype="multipart/form-data"
          data-jra-api="<?= SecurityHelper::e($jraApiUrl) ?>"
          data-klas-api="<?= SecurityHelper::e($klasApiUrl) ?>"
          data-berkas-api="<?= SecurityHelper::e($berkasApiUrl) ?>"
          data-unit-kerja="<?= SecurityHelper::e($unitKerja) ?>"
          class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="mode" id="arsip_mode_input" value="<?= SecurityHelper::e($activeMode) ?>">
        <input type="hidden" name="id_jra" id="arsip_id_jra" value="<?= SecurityHelper::e($ov('id_jra')) ?>">
        <input type="hidden" name="visibility_explicit" id="arsip_visibility_explicit" value="<?= SecurityHelper::e($ov('visibility_explicit', '0')) ?>">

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
                        $pSifat = trim((string) ($pen['sifat_surat'] ?? ''));
                        $pButuhTujuan = (int) ($pen['butuh_tujuan'] ?? 0);
                        ?>
                        <option value="<?= $pid ?>"
                                <?= $ov('id_penomoran') === (string) $pid ? 'selected' : '' ?>
                                data-nomor="<?= SecurityHelper::e($pNomor) ?>"
                                data-kategori="<?= SecurityHelper::e($pKat) ?>"
                                data-klas="<?= SecurityHelper::e($pKlas) ?>"
                                data-tanggal="<?= SecurityHelper::e($pTgl) ?>"
                                data-perihal="<?= SecurityHelper::e($pPerihal) ?>"
                                data-tujuan="<?= SecurityHelper::e($pTujuan) ?>"
                                data-sifat="<?= SecurityHelper::e($pSifat) ?>"
                                data-butuh-tujuan="<?= $pButuhTujuan ?>">
                            [<?= SecurityHelper::e($pKat) ?>] <?= SecurityHelper::e($pNomor) ?> — <?= SecurityHelper::e(mb_strimwidth($pPerihal, 0, 55, '…')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Auto-filled read-only summary preview (kode_klasifikasi locked to penomoran_surat) -->
            <div id="penomoran-preview" class="hidden grid grid-cols-1 gap-3 rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs dark:border-blue-500/30 dark:bg-blue-500/10 sm:grid-cols-4">
                <div>
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Jenis Naskah</div>
                    <div id="prev-kategori" class="mt-0.5 font-semibold text-slate-900 dark:text-white">-</div>
                </div>
                <div>
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Kode Klasifikasi (Terkunci)</div>
                    <div id="prev-klas" class="mt-0.5 font-mono font-semibold text-slate-900 dark:text-white">-</div>
                </div>
                <div>
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Nomor Surat</div>
                    <div id="prev-nomor" class="mt-0.5 font-mono font-semibold text-slate-900 dark:text-white">-</div>
                </div>
                <div id="prev-sifat-wrap" class="hidden">
                    <div class="text-[11px] font-medium text-blue-700 dark:text-blue-300">Sifat Surat</div>
                    <div id="prev-sifat" class="mt-0.5 inline-flex rounded border border-amber-200 bg-amber-50 px-2 py-0.5 font-mono font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200">-</div>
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
                           value="<?= SecurityHelper::e($ov('nomor_surat')) ?>"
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
                           value="<?= SecurityHelper::e($ov('tgl_terima', $today)) ?>"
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
                           value="<?= SecurityHelper::e($ov('asal_surat')) ?>"
                           placeholder="Contoh: Kantor Gubernur Sultra"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Kode Klasifikasi Arsip
                    </span>
                    <input type="hidden" id="kode_klasifikasi_masuk" name="kode_klasifikasi" value="<?= SecurityHelper::e($ov('kode_klasifikasi')) ?>">
                    <button type="button"
                            id="btn-pick-klasifikasi-masuk"
                            data-open-klas-picker
                            data-klas-api="<?= SecurityHelper::e($klasApiUrl) ?>"
                            data-target-input="kode_klasifikasi_masuk"
                            data-target-label="klasifikasi-masuk-label"
                            data-allow-clear="1"
                            data-empty-label="Pilih Kode Klasifikasi (Pencarian Modal)..."
                            class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-xs text-slate-700 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <span id="klasifikasi-masuk-label" class="truncate text-slate-500 dark:text-slate-400"><?= $ov('kode_klasifikasi') !== '' ? SecurityHelper::e($ov('kode_klasifikasi')) : 'Pilih Kode Klasifikasi (Pencarian Modal)...' ?></span>
                        <span class="shrink-0 font-semibold text-role-primary">Cari</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- JRA RECOMMENDATION CARD -->
        <section id="jra-recommend-card" class="rounded-xl border border-blue-200 bg-blue-50/60 p-4 text-xs dark:border-blue-500/30 dark:bg-blue-500/10">
            <div class="text-slate-600 dark:text-slate-300">
                Pilih <strong>Nomor Surat Internal</strong> atau <strong>Kode Klasifikasi</strong> untuk menampilkan rekomendasi otomatis Jadwal Retensi Arsip (JRA PED-1/2020).
            </div>
        </section>

        <!-- PEMBERKASAN BLOCK -->
        <section class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-slate-900 dark:text-white">Pemberkasan (Berkas Arsip)</h3>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Otomatis membentuk nomor berkas per tahun &amp; grup primer</span>
            </div>

            <div class="grid gap-2.5 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-900">
                    <input type="radio" name="pemberkasan_mode" value="baru" <?= $oldPemberkasan === 'baru' ? 'checked' : '' ?> class="mt-0.5 h-4 w-4 text-role-primary focus:ring-role-primary">
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 dark:text-white">Buat Berkas Baru</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">Default 1-klik; memesan no. berkas berikutnya</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-900">
                    <input type="radio" name="pemberkasan_mode" value="gabung" <?= $oldPemberkasan === 'gabung' ? 'checked' : '' ?> class="mt-0.5 h-4 w-4 text-role-primary focus:ring-role-primary">
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 dark:text-white">Gabung ke Berkas yang Ada</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">Masukkan sebagai item baru di dalam berkas terpilih</span>
                    </span>
                </label>
            </div>

            <div id="pemberkasan-baru-wrap" class="grid gap-3 pt-1 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="judul_berkas_baru" class="mb-1 block text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                        Judul Berkas Baru (otomatis mengikuti Perihal bila dibiarkan)
                    </label>
                    <input type="text" id="judul_berkas_baru" name="judul_berkas_baru" maxlength="255"
                           value="<?= SecurityHelper::e($ov('judul_berkas_baru')) ?>"
                           placeholder="Otomatis mengikuti judul/perihal dokumen..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>
                <div>
                    <label for="lokasi_simpan" class="mb-1 block text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                        Lokasi Simpan Fisik (Opsional)
                    </label>
                    <input type="text" id="lokasi_simpan" name="lokasi_simpan" maxlength="150"
                           value="<?= SecurityHelper::e($ov('lokasi_simpan')) ?>"
                           placeholder="Contoh: Lemari A / Rak 2 / Boks 01"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                </div>
                <div class="flex items-end pb-1.5">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                        <input type="checkbox" name="is_terjaga" value="1" <?= $ov('is_terjaga') !== '' ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                        Tandai Berkas sebagai Arsip Terjaga
                    </label>
                </div>
            </div>

            <div id="pemberkasan-gabung-wrap" class="hidden space-y-2 pt-1">
                <input type="hidden" name="id_berkas_tujuan" id="id_berkas_tujuan" value="<?= SecurityHelper::e($ov('id_berkas_tujuan')) ?>">
                <button type="button" id="btn-pick-berkas-tujuan"
                        class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-xs text-slate-700 transition hover:border-role-primary dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    <span id="berkas-tujuan-label" class="truncate text-slate-500 dark:text-slate-400">Pilih berkas tujuan melalui pencarian...</span>
                    <span class="shrink-0 font-semibold text-role-primary">Cari Berkas</span>
                </button>
            </div>
        </section>

        <!-- SHARED METADATA & ATRIBUT KEARSIPAN -->
        <section class="space-y-4 border-t border-slate-200 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Detail Dokumen, Atribut Kearsipan &amp; Retensi</h3>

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
                           value="<?= SecurityHelper::e($ov('judul')) ?>"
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
                           value="<?= SecurityHelper::e($ov('tujuan_surat')) ?>"
                           placeholder="Contoh: Seluruh Pegawai / Kepala Basarnas"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <!-- SKKAAD & Media & Lembar -->
                <div>
                    <label for="skkaad" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        SKKAAD (Keamanan &amp; Akses)
                    </label>
                    <select id="skkaad" name="skkaad" data-modal-picker="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (['Biasa' => 'Biasa', 'Terbatas' => 'Terbatas', 'Rahasia' => 'Rahasia (auto Privat)', 'Sangat Rahasia' => 'Sangat Rahasia (auto Privat)'] as $skVal => $skLabel): ?>
                            <option value="<?= SecurityHelper::e($skVal) ?>" <?= $ov('skkaad', 'Biasa') === $skVal ? 'selected' : '' ?>><?= SecurityHelper::e($skLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="media_arsip" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Media Arsip
                    </label>
                    <select id="media_arsip" name="media_arsip" data-modal-picker="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (['Tekstual', 'Elektronik', 'Foto', 'Kartografi', 'Audio/Visual'] as $medOpt): ?>
                            <option value="<?= $medOpt ?>" <?= $ov('media_arsip', 'Tekstual') === $medOpt ? 'selected' : '' ?>><?= $medOpt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="jumlah_lembar" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Jumlah Lembar (Opsional)
                    </label>
                    <input type="number"
                           id="jumlah_lembar"
                           name="jumlah_lembar"
                           min="0"
                           value="<?= SecurityHelper::e($ov('jumlah_lembar')) ?>"
                           placeholder="Kosong / 0 = hitung otomatis dari PDF"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Isi angka &gt; 0 untuk override manual, atau biarkan kosong agar dihitung otomatis dari halaman PDF.</p>
                </div>

                <div class="flex items-center pt-5">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-orange-200 bg-orange-50/70 px-3 py-2 text-xs font-semibold text-orange-800 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-200">
                        <input type="checkbox" id="is_vital" name="is_vital" value="1" <?= $ov('is_vital') !== '' ? 'checked' : '' ?> class="h-4 w-4 rounded border-orange-300 text-orange-600 focus:ring-orange-500">
                        Tandai sebagai Arsip Vital
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="uraian_informasi" class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Uraian Informasi Arsip (Kalimat Baku Daftar Isi Berkas)
                        </label>
                        <button type="button" id="btn-reset-uraian" class="text-[11px] font-semibold text-role-primary hover:underline">
                            Susun Ulang Otomatis
                        </button>
                    </div>
                    <textarea id="uraian_informasi"
                              name="uraian_informasi"
                              rows="2"
                              placeholder="Terisi otomatis sesuai pola resmi Daftar Isi Berkas 2025..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($ov('uraian_informasi')) ?></textarea>
                </div>

                <div>
                    <label for="waktu_retensi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Masa Retensi <span class="text-red-500">*</span>
                    </label>
                    <select id="waktu_retensi"
                            name="waktu_retensi"
                            required
                            data-modal-picker="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="jra" <?= $ov('waktu_retensi', 'jra') === 'jra' ? 'selected' : '' ?>>Sesuai JRA PED-1/2020 (Otomatis)</option>
                        <?php foreach ($retentionOptions as $opt): ?>
                            <option value="<?= SecurityHelper::e($opt) ?>" <?= $ov('waktu_retensi') === (string) $opt ? 'selected' : '' ?>>Override Manual: <?= SecurityHelper::e($opt) ?></option>
                        <?php endforeach; ?>
                        <option value="custom" <?= $ov('waktu_retensi') === 'custom' ? 'selected' : '' ?>>Tanggal Kustom...</option>
                    </select>
                </div>

                <div id="custom-retention-wrap" class="hidden">
                    <label for="tgl_retensi_custom" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Tanggal Retensi Kustom <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           id="tgl_retensi_custom"
                           name="tgl_retensi_custom"
                           value="<?= SecurityHelper::e($ov('tgl_retensi_custom')) ?>"
                           <?= $ov('waktu_retensi') === 'custom' ? '' : 'disabled' ?>
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                <div id="visibility-field-wrap" class="<?= $activeMode === 'masuk' ? 'hidden' : '' ?>">
                    <label for="visibility" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Visibilitas Arsip
                    </label>
                    <select id="visibility"
                            name="visibility"
                            data-modal-picker="off"
                            <?= $activeMode === 'masuk' ? 'disabled' : '' ?>
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="public" <?= $ov('visibility', 'public') !== 'private' ? 'selected' : '' ?>>Publik Internal (Dapat diverifikasi QR)</option>
                        <option value="private" <?= $ov('visibility', 'public') === 'private' ? 'selected' : '' ?>>Privat / Terbatas</option>
                    </select>
                    <p id="visibility-auto-note" class="mt-1 hidden text-[10px] font-medium text-rose-600 dark:text-rose-400">
                        Otomatis disetel ke Privat karena SKKAAD Rahasia / Sangat Rahasia.
                    </p>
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
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        PDF &middot; maks. 15 MB
                    </p>
                    <?php if ($oldInput !== []): ?>
                        <p class="mt-1.5 text-[11px] font-medium text-amber-700 dark:text-amber-300">
                            Nilai form sebelumnya sudah dipertahankan. Demi keamanan browser, berkas PDF perlu dipilih ulang.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Multi-select Pejabat Satker QR -->
            <div id="pejabat-ttd-section" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100">Pejabat Penandatangan QR (Opsional)</h4>
                    <input type="search"
                           id="search-pejabat"
                           placeholder="Cari pejabat..."
                           class="mt-2 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 sm:mt-0 sm:w-48">
                </div>
                <?php if ($pejabatList === []): ?>
                    <p class="mt-3 text-xs italic text-slate-500 dark:text-slate-400">Belum ada pejabat aktif di Master Pejabat Satker.</p>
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
                                       <?= in_array((string) $pjId, array_map('strval', $oldPejabat), true) ? 'checked' : '' ?>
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
    const form = document.getElementById('form-input-arsip');
    const modeInput = document.getElementById('arsip_mode_input');
    const panelInternal = document.getElementById('panel-mode-internal');
    const panelMasuk = document.getElementById('panel-mode-masuk');
    const modeButtons = document.querySelectorAll('[data-arsip-mode-btn]');
    const selectPenomoran = document.getElementById('id_penomoran');
    const previewBox = document.getElementById('penomoran-preview');
    const prevKat = document.getElementById('prev-kategori');
    const prevKlas = document.getElementById('prev-klas');
    const prevNomor = document.getElementById('prev-nomor');
    const prevSifatWrap = document.getElementById('prev-sifat-wrap');
    const prevSifat = document.getElementById('prev-sifat');
    const tujuanWrap = document.getElementById('tujuan-wrap');
    const pejabatSection = document.getElementById('pejabat-ttd-section');
    const nomorMasukInput = document.getElementById('nomor_surat_masuk');
    const asalMasukInput = document.getElementById('asal_surat_masuk');
    const klasMasukInput = document.getElementById('kode_klasifikasi_masuk');
    const judulInput = document.getElementById('judul_dokumen');
    const judulBerkasBaru = document.getElementById('judul_berkas_baru');
    const tglSuratInput = document.getElementById('tgl_surat');
    const tujuanInput = document.getElementById('tujuan_surat');
    const uraianInput = document.getElementById('uraian_informasi');
    const resetUraianBtn = document.getElementById('btn-reset-uraian');
    const jraCard = document.getElementById('jra-recommend-card');
    const idJraInput = document.getElementById('arsip_id_jra');
    const skkaadSelect = document.getElementById('skkaad');
    const visibilitySelect = document.getElementById('visibility');
    const visExplicitInput = document.getElementById('arsip_visibility_explicit');
    const visAutoNote = document.getElementById('visibility-auto-note');
    const visibilityWrap = document.getElementById('visibility-field-wrap');
    const retensiSelect = document.getElementById('waktu_retensi');
    const customWrap = document.getElementById('custom-retention-wrap');
    const customDate = document.getElementById('tgl_retensi_custom');
    const searchPejabat = document.getElementById('search-pejabat');
    const berkasBaruWrap = document.getElementById('pemberkasan-baru-wrap');
    const berkasGabungWrap = document.getElementById('pemberkasan-gabung-wrap');
    const berkasTujuanInput = document.getElementById('id_berkas_tujuan');
    const berkasTujuanLabel = document.getElementById('berkas-tujuan-label');
    const pickBerkasBtn = document.getElementById('btn-pick-berkas-tujuan');

    const jraApi = form ? (form.getAttribute('data-jra-api') || '?api=jra_recommend') : '?api=jra_recommend';
    const berkasApi = form ? (form.getAttribute('data-berkas-api') || '?api=berkas_search') : '?api=berkas_search';
    const unitKerja = form ? (form.getAttribute('data-unit-kerja') || '') : '';

    let uraianDirty = false;
    let berkasTitleDirty = false;
    let skkaadDirty = false;
    let currentPenKat = '';
    let currentPenKlas = '';
    let currentPenNomor = '';

    function getActiveContext() {
        const isMasuk = modeInput.value === 'masuk';
        return {
            kategori: isMasuk ? 'Surat Masuk' : (currentPenKat || 'Naskah Dinas'),
            kodeKlasifikasi: isMasuk ? (klasMasukInput ? klasMasukInput.value.trim() : '') : currentPenKlas,
            nomorSurat: isMasuk ? (nomorMasukInput ? nomorMasukInput.value.trim() : '') : currentPenNomor,
            asalSurat: isMasuk ? (asalMasukInput ? asalMasukInput.value.trim() : '') : '',
            tujuanSurat: tujuanInput ? tujuanInput.value.trim() : '',
            tglSurat: tglSuratInput ? tglSuratInput.value.trim() : '',
            judul: judulInput ? judulInput.value.trim() : '',
            unitKerja: unitKerja,
        };
    }

    function updateUraianLive(force) {
        if (!uraianInput || !window.SarsipModals) return;
        if (uraianDirty && !force) return;
        const ctx = getActiveContext();
        uraianInput.value = window.SarsipModals.formatUraianInformasi(ctx);
    }

    function syncVisibilityForSkkaad() {
        if (!skkaadSelect || !visibilitySelect) return;
        const isClassified = skkaadSelect.value === 'Rahasia' || skkaadSelect.value === 'Sangat Rahasia';
        if (visExplicitInput.value !== '1') {
            visibilitySelect.value = isClassified ? 'private' : 'public';
        }
        if (visAutoNote) {
            visAutoNote.classList.toggle('hidden', !(isClassified && visExplicitInput.value !== '1'));
        }
    }

    function syncDirectionFields() {
        const isMasuk = modeInput.value === 'masuk';
        let showTujuan = false;
        if (!isMasuk && selectPenomoran) {
            const opt = selectPenomoran.options[selectPenomoran.selectedIndex];
            showTujuan = !!(opt && opt.value && opt.getAttribute('data-butuh-tujuan') === '1');
        }
        if (tujuanWrap && tujuanInput) {
            tujuanWrap.classList.toggle('hidden', !showTujuan);
            tujuanInput.disabled = !showTujuan;
            if (!showTujuan) {
                tujuanInput.value = '';
            }
        }
        if (visibilityWrap) {
            visibilityWrap.classList.toggle('hidden', isMasuk);
        }
        if (visibilitySelect) {
            visibilitySelect.disabled = isMasuk;
        }
        if (pejabatSection) {
            pejabatSection.classList.toggle('hidden', isMasuk);
            pejabatSection.querySelectorAll('input[name="pejabat_ttd[]"]').forEach(function (cb) {
                cb.disabled = isMasuk;
                if (isMasuk) cb.checked = false;
            });
        }
    }

    function refreshJra(applySkkaadDefault) {
        if (!jraCard || !window.SarsipModals) return;
        const shouldApplySkkaad = applySkkaadDefault === true ? true : !skkaadDirty;
        const ctx = getActiveContext();
        if (!ctx.kodeKlasifikasi) {
            idJraInput.value = '';
            jraCard.textContent = 'Pilih Nomor Surat Internal atau Kode Klasifikasi untuk menampilkan rekomendasi otomatis Jadwal Retensi Arsip (JRA PED-1/2020).';
            return;
        }
        jraCard.textContent = 'Memuat rekomendasi JRA PED-1/2020...';
        window.SarsipModals.fetchJraRecommendation(jraApi, {
            kodeKlasifikasi: ctx.kodeKlasifikasi,
            kategori: ctx.kategori,
            tglSurat: ctx.tglSurat,
        }).then(function (data) {
            window.SarsipModals.renderJraCard(jraCard, data, idJraInput.value, function (rule) {
                idJraInput.value = rule ? String(rule.id_jra || '') : '';
                if (shouldApplySkkaad && rule && rule.skkaad_default && skkaadSelect) {
                    skkaadSelect.value = rule.skkaad_default;
                    syncVisibilityForSkkaad();
                }
            });
        }).catch(function () {
            jraCard.textContent = 'Gagal memuat rekomendasi JRA PED-1/2020.';
        });
    }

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
        idJraInput.value = '';
        skkaadDirty = false;
        syncDirectionFields();
        refreshJra(true);
        updateUraianLive(false);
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
                if (prevSifatWrap) prevSifatWrap.classList.add('hidden');
                currentPenKat = '';
                currentPenKlas = '';
                currentPenNomor = '';
                idJraInput.value = '';
                skkaadDirty = false;
                syncDirectionFields();
                refreshJra(true);
                updateUraianLive(false);
                return;
            }
            previewBox.classList.remove('hidden');
            currentPenKat = opt.getAttribute('data-kategori') || '';
            currentPenKlas = opt.getAttribute('data-klas') || '';
            currentPenNomor = opt.getAttribute('data-nomor') || '';
            const sifatVal = opt.getAttribute('data-sifat') || '';
            prevKat.textContent = currentPenKat || '-';
            prevKlas.textContent = currentPenKlas || '-';
            prevNomor.textContent = currentPenNomor || '-';
            if (prevSifatWrap && prevSifat) {
                prevSifatWrap.classList.toggle('hidden', sifatVal === '');
                prevSifat.textContent = sifatVal || '-';
            }
            if (opt.getAttribute('data-perihal')) {
                judulInput.value = opt.getAttribute('data-perihal');
                if (!berkasTitleDirty && judulBerkasBaru) {
                    judulBerkasBaru.value = judulInput.value;
                }
            }
            if (opt.getAttribute('data-tanggal')) {
                tglSuratInput.value = opt.getAttribute('data-tanggal');
            }
            syncDirectionFields();
            if (opt.getAttribute('data-butuh-tujuan') === '1' && opt.getAttribute('data-tujuan')) {
                tujuanInput.value = opt.getAttribute('data-tujuan');
            }
            idJraInput.value = '';
            skkaadDirty = false;
            refreshJra(true);
            updateUraianLive(false);
        });
    }

    if (klasMasukInput) {
        klasMasukInput.addEventListener('change', function () {
            idJraInput.value = '';
            skkaadDirty = false;
            refreshJra(true);
        });
    }
    [judulInput, tglSuratInput, tujuanInput, nomorMasukInput, asalMasukInput].forEach(function (inp) {
        if (!inp) return;
        inp.addEventListener('input', function () {
            if (inp === judulInput && !berkasTitleDirty && judulBerkasBaru) {
                judulBerkasBaru.value = judulInput.value;
            }
            updateUraianLive(false);
        });
        inp.addEventListener('change', function () {
            if (inp === tglSuratInput) refreshJra(false);
            updateUraianLive(false);
        });
    });

    if (judulBerkasBaru) {
        judulBerkasBaru.addEventListener('input', function () {
            berkasTitleDirty = judulBerkasBaru.value.trim() !== '';
        });
    }
    if (uraianInput) {
        uraianInput.addEventListener('input', function () {
            uraianDirty = uraianInput.value.trim() !== '';
        });
    }
    if (resetUraianBtn) {
        resetUraianBtn.addEventListener('click', function () {
            uraianDirty = false;
            updateUraianLive(true);
        });
    }

    if (skkaadSelect) {
        skkaadSelect.addEventListener('change', function () {
            skkaadDirty = true;
            syncVisibilityForSkkaad();
        });
    }
    if (visibilitySelect) {
        visibilitySelect.addEventListener('change', function () {
            visExplicitInput.value = '1';
            if (visAutoNote) visAutoNote.classList.add('hidden');
        });
    }

    function syncPemberkasanMode() {
        const checked = document.querySelector('input[name="pemberkasan_mode"]:checked');
        const isGabung = checked && checked.value === 'gabung';
        berkasBaruWrap.classList.toggle('hidden', isGabung);
        berkasGabungWrap.classList.toggle('hidden', !isGabung);
    }
    document.querySelectorAll('input[name="pemberkasan_mode"]').forEach(function (r) {
        r.addEventListener('change', syncPemberkasanMode);
    });
    syncPemberkasanMode();

    if (pickBerkasBtn && window.SarsipModals) {
        pickBerkasBtn.addEventListener('click', function () {
            const ctx = getActiveContext();
            const year = ctx.tglSurat && ctx.tglSurat.length >= 4 ? ctx.tglSurat.slice(0, 4) : '';
            window.SarsipModals.openBerkasPicker({
                apiUrl: berkasApi,
                tahun: year,
                kodeKlasifikasi: ctx.kodeKlasifikasi,
                selectedId: berkasTujuanInput.value,
                onSelect: function (b) {
                    if (!b || !b.id_berkas) return;
                    berkasTujuanInput.value = String(b.id_berkas);
                    berkasTujuanLabel.textContent = (b.grup_primer || '') + ' #' + (b.no_berkas || '') + ' (' + (b.tahun_berkas || '') + ') — ' + (b.judul_berkas || '');
                    berkasTujuanLabel.classList.remove('text-slate-500', 'dark:text-slate-400');
                },
            });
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
