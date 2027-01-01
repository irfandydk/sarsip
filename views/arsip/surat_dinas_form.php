<?php
declare(strict_types=1);

$existing = is_array($existing ?? null) ? $existing : null;
$isEdit = ($existing !== null);
$templates = is_array($templates ?? null) ? $templates : [];
$tplMetaMap = is_array($tplMetaMap ?? null) ? $tplMetaMap : [];
$selectedTemplateId = (int) ($selectedTemplateId ?? 0);
$kategoriLabels = is_array($kategoriLabels ?? null) ? $kategoriLabels : [];
$sifatOptions = is_array($sifatOptions ?? null) ? $sifatOptions : ['Biasa'];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$pegawaiList = is_array($pegawaiList ?? null) ? $pegawaiList : [];
$klasifikasiList = is_array($klasifikasiList ?? null) ? $klasifikasiList : [];
$jenisArsipList = is_array($jenisArsipList ?? null) ? $jenisArsipList : [];
$unusedNumbers = is_array($unusedNumbers ?? null) ? $unusedNumbers : [];
$settings = is_array($settings ?? null) ? $settings : [];
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);

$actionUrl = AppUrlHelper::url($isEdit ? '?action=surat_dinas_update' : '?action=surat_dinas_store');
$defaultKota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';
$defaultPenutup = 'Demikian untuk dilaksanakan dengan penuh tanggung jawab.';
$initModeNomor = ($isEdit && !empty($existing['id_penomoran'])) ? 'pick' : 'pick';
if ($isEdit && empty($existing['id_penomoran']) && trim((string) ($existing['nomor_surat'] ?? '')) !== '') {
    $initModeNomor = 'manual';
}

$initPegawaiItems = $isEdit && is_array($existing['pegawai_items'] ?? null) ? $existing['pegawai_items'] : [];
$initExtraTokens = $isEdit && is_array($existing['extra_tokens'] ?? null) ? $existing['extra_tokens'] : [];

$tplMetaJson = json_encode($tplMetaMap, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$pegawaiJson = json_encode($pegawaiList, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$initPegJson = json_encode($initPegawaiItems, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$initExtraJson = json_encode((object) $initExtraTokens, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$unusedApiUrl = AppUrlHelper::url('?api=surat_dinas_nomor_unused');
$includePenId = $isEdit ? (int) ($existing['id_penomoran'] ?? 0) : 0;

// Group templates by kategori_label
$groupedTemplates = [];
foreach ($templates as $tpl) {
    $kat = (string) ($tpl['kategori'] ?? 'lainnya');
    $lbl = $kategoriLabels[$kat] ?? $kat;
    $groupedTemplates[$lbl][] = $tpl;
}
?>
<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Lengkapi data surat di bawah, lalu lanjutkan ke <strong>Editor Word-Canvas</strong> untuk menyesuaikan tata letak, tab, penggaris, dan ekspor PDF/Word.
        </p>
        <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary text-xs">&larr; Kembali ke Daftar</a>
    </div>

    <form id="suratDinasForm" action="<?= $e($actionUrl) ?>" method="POST" class="space-y-4">
        <?= CsrfHelper::field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_surat_dinas" value="<?= (int) $existing['id_surat_dinas'] ?>">
        <?php endif; ?>
        <input type="hidden" name="pegawai_ids_json" id="sdPegawaiIdsJson" value="<?= $e($initPegJson ?: '[]') ?>">
        <input type="hidden" name="open_canvas" id="sdOpenCanvas" value="1">

        <!-- 1. Pilih Template Surat Dinas -->
        <section class="surface-card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">1. Pilih Template Surat Dinas</h2>
                <span id="sdTplBadge" class="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">-</span>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block space-y-1 text-xs">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Template Surat <span class="text-red-600">*</span></span>
                    <select name="id_template" id="sdTemplateSelect" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($groupedTemplates as $grpLbl => $items): ?>
                            <optgroup label="<?= $e($grpLbl) ?>">
                                <?php foreach ($items as $t): ?>
                                    <option value="<?= (int) $t['id_template'] ?>" <?= (int) $t['id_template'] === $selectedTemplateId ? 'selected' : '' ?>>
                                        <?= $e((string) $t['kode_dokumen'] . ' — ' . (string) $t['nama_dokumen']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1 text-xs">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Jenis Naskah (untuk Penomoran Otomatis)</span>
                    <select name="jenis_naskah_nama" id="sdJenisNaskah"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Sesuai Template --</option>
                        <?php foreach ($jenisArsipList as $jn): ?>
                            <option value="<?= $e((string) $jn['nama_jenis']) ?>" data-id-jenis="<?= (int) $jn['id_jenis'] ?>">
                                <?= $e((string) $jn['nama_jenis'] . ' (' . (string) $jn['kode_jenis'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
        </section>

        <!-- 2. Penomoran & Identitas Surat -->
        <section class="surface-card p-5 space-y-4">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">2. Penomoran &amp; Identitas Surat</h2>

            <div class="flex flex-wrap gap-3 text-xs font-semibold">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="pick" <?= $initModeNomor === 'pick' ? 'checked' : '' ?> class="h-4 w-4">
                    <span>Pilih Penomoran Belum Terpakai</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="auto" class="h-4 w-4">
                    <span>Generate Nomor Otomatis</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="manual" <?= $initModeNomor === 'manual' ? 'checked' : '' ?> class="h-4 w-4">
                    <span>Input Manual / Draft</span>
                </label>
            </div>

            <div id="sdNomorPickBox" class="grid grid-cols-1 gap-3 text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Nomor Surat Tersedia (Penomoran Surat E-SAR)</span>
                    <select name="id_penomoran" id="sdPenomoranSelect"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Nomor Surat --</option>
                        <?php foreach ($unusedNumbers as $un): ?>
                            <option value="<?= (int) $un['id_penomoran'] ?>"
                                    data-perihal="<?= $e((string) ($un['perihal'] ?? '')) ?>"
                                    data-klas="<?= $e((string) ($un['kode_klasifikasi'] ?? '')) ?>"
                                    data-sifat="<?= $e((string) ($un['sifat_surat'] ?? 'Biasa')) ?>"
                                    data-tgl="<?= $e((string) ($un['tanggal'] ?? '')) ?>"
                                    data-tujuan="<?= $e((string) ($un['tujuan_surat'] ?? '')) ?>"
                                    <?= ($isEdit && (int) ($existing['id_penomoran'] ?? 0) === (int) $un['id_penomoran']) ? 'selected' : '' ?>>
                                <?= $e((string) $un['nomor_surat'] . ' — ' . mb_substr((string) ($un['perihal'] ?? ''), 0, 60)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div id="sdNomorAutoBox" class="hidden grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi Arsip <span class="text-red-600">*</span></span>
                    <select name="kode_klasifikasi" id="sdKodeKlas"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Kode Klasifikasi --</option>
                        <?php foreach ($klasifikasiList as $kl): ?>
                            <option value="<?= $e((string) $kl['kode']) ?>" <?= ($isEdit && (string) ($existing['kode_klasifikasi'] ?? '') === (string) $kl['kode']) ? 'selected' : '' ?>>
                                <?= $e((string) $kl['kode'] . ' — ' . (string) $kl['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="flex items-end">
                    <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                        Nomor resmi akan di-generate secara atomik dari modul Penomoran Surat E-SAR saat Anda menyimpan.
                    </p>
                </div>
            </div>

            <div id="sdNomorManualBox" class="hidden text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Nomor Surat Manual (kosongkan jika masih Draft)</span>
                    <input type="text" name="nomor_surat" id="sdNomorManual" maxlength="120"
                           value="<?= $e($existing['nomor_surat'] ?? '') ?>"
                           placeholder="Mis. SPRIN-001/KP.07.01/I/SARKDI-2027"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>

            <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-4">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Tanggal Surat <span class="text-red-600">*</span></span>
                    <input type="date" name="tgl_surat" id="sdTglSurat" required
                           value="<?= $e($existing['tgl_surat'] ?? date('Y-m-d')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Sifat</span>
                    <select name="sifat_surat" id="sdSifat"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($sifatOptions as $sf): ?>
                            <option value="<?= $e($sf) ?>" <?= ($existing['sifat_surat'] ?? 'Biasa') === $sf ? 'selected' : '' ?>><?= $e($sf) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Lampiran</span>
                    <input type="text" name="lampiran" maxlength="120" value="<?= $e($existing['lampiran'] ?? '-') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Tempat Surat</span>
                    <input type="text" name="tempat_surat" maxlength="120" value="<?= $e($existing['tempat_surat'] ?? $defaultKota) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>

            <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Perihal / Tentang <span class="text-red-600">*</span></span>
                    <input type="text" name="perihal" id="sdPerihal" required maxlength="255"
                           value="<?= $e($existing['perihal'] ?? '') ?>"
                           placeholder="Mis. Penugasan Personel Siaga SAR Khusus"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Kepada Yth.</span>
                    <input type="text" name="kepada_yth" id="sdKepadaYth"
                           value="<?= $e($existing['kepada_yth'] ?? '') ?>"
                           placeholder="Mis. Kepala Subbagian Umum / Daftar Nama Terlampir"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Alamat / Kota Tujuan</span>
                    <input type="text" name="alamat_tujuan" maxlength="255"
                           value="<?= $e($existing['alamat_tujuan'] ?? 'di Tempat') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>
        </section>

        <!-- 3. Substansi & Isi Surat -->
        <section class="surface-card p-5 space-y-4">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">3. Substansi &amp; Isi Surat</h2>
            <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Dasar Hukum / Konsiderans</span>
                    <textarea name="dasar_hukum" rows="3" placeholder="1. Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['dasar_hukum'] ?? '') ?></textarea>
                </label>
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Isi Surat / Uraian Tugas (&#123;&#123;untuk_tugas&#125;&#125;)</span>
                    <textarea name="untuk_tugas" rows="4" placeholder="Tuliskan uraian tugas, isi surat, atau keterangan utama..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['untuk_tugas'] ?? '') ?></textarea>
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Waktu Pelaksanaan</span>
                    <input type="text" name="waktu_pelaksanaan" maxlength="255"
                           value="<?= $e($existing['waktu_pelaksanaan'] ?? '') ?>"
                           placeholder="Mis. 2 s.d. 5 Januari 2027"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Lokasi Kegiatan / Tempat</span>
                    <input type="text" name="lokasi_kegiatan" maxlength="255"
                           value="<?= $e($existing['lokasi_kegiatan'] ?? '') ?>"
                           placeholder="Mis. Kantor Pencarian dan Pertolongan Kelas A Kendari"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Penutup</span>
                    <textarea name="penutup" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['penutup'] ?? $defaultPenutup) ?></textarea>
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Tembusan (1 baris per tujuan)</span>
                    <textarea name="tembusan" rows="2" placeholder="Arsip" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['tembusan'] ?? 'Arsip') ?></textarea>
                </label>
            </div>

            <!-- Auto-detected Extra Tokens from Custom Imported Templates -->
            <div id="sdExtraTokensWrap" class="hidden border-t border-slate-100 pt-3 dark:border-slate-800">
                <h3 class="mb-2 text-xs font-bold text-indigo-700 dark:text-indigo-300">Variabel Tambahan Terdeteksi pada Template</h3>
                <div id="sdExtraTokensGrid" class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2"></div>
            </div>
        </section>

        <!-- 4. Daftar Pegawai (SPRIN / SK / Surat Tugas / Surat Keterangan) -->
        <section id="sdPegawaiSection" class="surface-card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">4. Daftar Pegawai</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Otomatis mengisi tabel <code>pegawai_list</code> (SPRIN/SK/BAA) dan token <code>&#123;&#123;pegawai_*&#125;&#125;</code> dari pegawai pertama.</p>
                </div>
                <button type="button" id="btnSdOpenSmartPaste" class="btn-secondary text-xs">Smart Paste NIP / Nama</button>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select id="sdPegawaiPicker" data-modal-picker="off"
                        class="min-w-[260px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih pegawai untuk ditambahkan --</option>
                    <?php foreach ($pegawaiList as $pg): ?>
                        <option value="<?= (int) $pg['id_pegawai'] ?>">
                            <?= $e($pg['nama_lengkap'] . ($pg['nip'] ? ' — ' . $pg['nip'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="btnSdAddPegawai" class="btn-role text-xs">+ Tambah Pegawai</button>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-3 py-2 w-10 text-center">No</th>
                            <th class="px-3 py-2">Nama / NIP</th>
                            <th class="px-3 py-2">Pangkat / Jabatan</th>
                            <th class="px-3 py-2 w-44">Keterangan</th>
                            <th class="px-3 py-2 w-28 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="sdPegawaiTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </section>

        <!-- 5. Pejabat Penandatangan & Status -->
        <section class="surface-card p-5 space-y-4">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">5. Pejabat Penandatangan &amp; Status</h2>
            <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-3">
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Pejabat Satker Penandatangan</span>
                    <select name="id_pejabat_ttd"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Default Pimpinan Satker --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>" <?= ($isEdit && (int) ($existing['id_pejabat_ttd'] ?? 0) === (int) $pj['id_pejabat']) ? 'selected' : '' ?>>
                                <?= $e((string) $pj['nama_lengkap'] . ' — ' . (string) ($pj['jabatan'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Status Dokumen</span>
                    <select name="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="draft" <?= ($existing['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="final" <?= ($existing['status'] ?? 'draft') === 'final' ? 'selected' : '' ?>>Final</option>
                    </select>
                </label>
                <label class="block space-y-1 sm:col-span-3">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Atas Nama (opsional, mis. a.n. Kepala Kantor)</span>
                    <input type="text" name="ttd_atas_nama" maxlength="180"
                           value="<?= $e($existing['ttd_atas_nama'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
            <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary text-xs">Batal</a>
            <button type="submit" id="btnSdSaveOnly" class="btn-secondary text-xs font-semibold">Simpan Saja</button>
            <button type="submit" id="btnSdSaveCanvas" class="btn-role text-xs font-bold">Simpan &amp; Buka di Editor Kanvas</button>
        </div>
    </form>

    <!-- Smart Paste Pegawai Dialog -->
    <dialog id="sdSmartPasteDialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <div class="space-y-3 p-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                <h3 class="text-sm font-bold">Smart Paste Daftar Pegawai (NIP / Nama)</h3>
                <button type="button" id="btnCloseSdSmartPaste" class="rounded px-2 py-1 text-sm font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Tempel daftar NIP atau Nama dari Excel (1 baris = 1 pegawai). Sistem akan mencocokkan sesuai urutan tempel.
            </p>
            <textarea id="sdSmartPasteInput" rows="8" placeholder="199001012015031001&#10;Budi Santoso&#10;..."
                      class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            <div id="sdSmartPasteStatus" class="text-[11px] text-slate-500 dark:text-slate-400"></div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <button type="button" id="btnCancelSdSmartPaste" class="btn-secondary text-xs">Batal</button>
                <button type="button" id="btnApplySdSmartPaste" class="btn-role text-xs font-bold">Tambahkan ke Daftar</button>
            </div>
        </div>
    </dialog>
</div>

<script>
(function () {
  const tplMetaMap = <?= $tplMetaJson ?: '{}' ?>;
  const allPegawai = <?= $pegawaiJson ?: '[]' ?>;
  const selectedPeg = <?= $initPegJson ?: '[]' ?>;
  const initExtra = <?= $initExtraJson ?: '{}' ?>;
  const unusedApiUrl = <?= json_encode($unusedApiUrl, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
  const includePenId = <?= (int) $includePenId ?>;

  const pegById = new Map();
  const pegByNip = new Map();
  allPegawai.forEach(function (p) {
    pegById.set(Number(p.id_pegawai), p);
    const digits = String(p.nip || '').replace(/\D+/g, '');
    if (digits) pegByNip.set(digits, p);
  });

  const tplSel = document.getElementById('sdTemplateSelect');
  const jenisSel = document.getElementById('sdJenisNaskah');
  const tplBadge = document.getElementById('sdTplBadge');
  const extraWrap = document.getElementById('sdExtraTokensWrap');
  const extraGrid = document.getElementById('sdExtraTokensGrid');
  const pegSection = document.getElementById('sdPegawaiSection');
  const pegJsonInput = document.getElementById('sdPegawaiIdsJson');
  const pegTbody = document.getElementById('sdPegawaiTbody');
  const pegPicker = document.getElementById('sdPegawaiPicker');
  const btnAddPeg = document.getElementById('btnSdAddPegawai');
  const openCanvasInput = document.getElementById('sdOpenCanvas');
  const btnSaveOnly = document.getElementById('btnSdSaveOnly');
  const btnSaveCanvas = document.getElementById('btnSdSaveCanvas');

  const boxPick = document.getElementById('sdNomorPickBox');
  const boxAuto = document.getElementById('sdNomorAutoBox');
  const boxManual = document.getElementById('sdNomorManualBox');
  const penSel = document.getElementById('sdPenomoranSelect');

  if (btnSaveOnly) btnSaveOnly.addEventListener('click', function () { openCanvasInput.value = '0'; });
  if (btnSaveCanvas) btnSaveCanvas.addEventListener('click', function () { openCanvasInput.value = '1'; });

  function syncNomorMode() {
    const checked = document.querySelector('input[name="mode_nomor"]:checked');
    const m = checked ? checked.value : 'pick';
    if (boxPick) boxPick.classList.toggle('hidden', m !== 'pick');
    if (boxAuto) boxAuto.classList.toggle('hidden', m !== 'auto');
    if (boxManual) boxManual.classList.toggle('hidden', m !== 'manual');
  }
  document.querySelectorAll('input[name="mode_nomor"]').forEach(function (r) {
    r.addEventListener('change', syncNomorMode);
  });
  syncNomorMode();

  if (penSel) {
    penSel.addEventListener('change', function () {
      const opt = penSel.options[penSel.selectedIndex];
      if (!opt || !opt.value) return;
      const perihalEl = document.getElementById('sdPerihal');
      const tglEl = document.getElementById('sdTglSurat');
      const sifatEl = document.getElementById('sdSifat');
      const tujuanEl = document.getElementById('sdKepadaYth');
      const klasEl = document.getElementById('sdKodeKlas');
      if (perihalEl && !perihalEl.value.trim() && opt.dataset.perihal) perihalEl.value = opt.dataset.perihal;
      if (tglEl && opt.dataset.tgl) tglEl.value = opt.dataset.tgl;
      if (sifatEl && opt.dataset.sifat) sifatEl.value = opt.dataset.sifat;
      if (tujuanEl && !tujuanEl.value.trim() && opt.dataset.tujuan) tujuanEl.value = opt.dataset.tujuan;
      if (klasEl && opt.dataset.klas) klasEl.value = opt.dataset.klas;
    });
  }

  function renderExtraTokens(tokens) {
    if (!extraWrap || !extraGrid) return;
    extraGrid.replaceChildren();
    if (!Array.isArray(tokens) || tokens.length === 0) {
      extraWrap.classList.add('hidden');
      return;
    }
    tokens.forEach(function (tok) {
      const lbl = document.createElement('label');
      lbl.className = 'block space-y-1';
      const sp = document.createElement('span');
      sp.className = 'font-semibold text-slate-700 dark:text-slate-300';
      sp.textContent = tok.replace(/_/g, ' ') + ' ({{' + tok + '}})';
      const inp = document.createElement('input');
      inp.type = 'text';
      inp.name = 'extra_tokens[' + tok + ']';
      inp.value = Object.prototype.hasOwnProperty.call(initExtra, tok) ? String(initExtra[tok] || '') : '';
      inp.className = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';
      lbl.appendChild(sp);
      lbl.appendChild(inp);
      extraGrid.appendChild(lbl);
    });
    extraWrap.classList.remove('hidden');
  }

  function reloadUnusedNumbers(idJenis) {
    if (!penSel || typeof window.apiFetch !== 'function') return;
    const prevVal = penSel.value;
    const sep = unusedApiUrl.indexOf('?') !== -1 ? '&' : '?';
    const qs = sep + 'id_jenis_naskah=' + encodeURIComponent(String(idJenis || 0)) + '&include_id=' + encodeURIComponent(String(includePenId));
    window.apiFetch(unusedApiUrl + qs, { method: 'GET' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok || !Array.isArray(res.items)) return;
        penSel.replaceChildren();
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = res.items.length > 0 ? '-- Pilih Nomor Surat --' : '-- Belum ada nomor tersedia (gunakan Generate Otomatis / Manual) --';
        penSel.appendChild(emptyOpt);
        res.items.forEach(function (item) {
          const o = document.createElement('option');
          o.value = String(item.id_penomoran);
          o.textContent = String(item.nomor_surat || '') + ' — ' + String(item.perihal || '').slice(0, 60);
          o.dataset.perihal = item.perihal || '';
          o.dataset.klas = item.kode_klasifikasi || '';
          o.dataset.sifat = item.sifat_surat || 'Biasa';
          o.dataset.tgl = item.tanggal || '';
          o.dataset.tujuan = item.tujuan_surat || '';
          if (String(item.id_penomoran) === prevVal || (includePenId > 0 && Number(item.id_penomoran) === includePenId)) {
            o.selected = true;
          }
          penSel.appendChild(o);
        });
      })
      .catch(function () {});
  }

  function syncTemplateMeta(fetchNumbers) {
    if (!tplSel) return;
    const meta = tplMetaMap[String(tplSel.value)] || null;
    if (!meta) return;
    if (tplBadge) tplBadge.textContent = meta.kategori_label + (meta.uses_pegawai ? ' • Memuat Daftar Pegawai' : '');
    if (pegSection) pegSection.classList.toggle('ring-2', Boolean(meta.uses_pegawai));
    if (pegSection) pegSection.classList.toggle('ring-sky-200', Boolean(meta.uses_pegawai));
    renderExtraTokens(meta.custom_tokens || []);
    if (jenisSel && meta.id_jenis_naskah) {
      Array.from(jenisSel.options).forEach(function (o) {
        if (Number(o.dataset.idJenis || 0) === Number(meta.id_jenis_naskah)) {
          jenisSel.value = o.value;
        }
      });
    }
    if (fetchNumbers) reloadUnusedNumbers(meta.id_jenis_naskah || 0);
  }
  if (tplSel) tplSel.addEventListener('change', function () { syncTemplateMeta(true); });
  syncTemplateMeta(false);

  // Pegawai list renderer
  function syncPegJson() {
    if (pegJsonInput) pegJsonInput.value = JSON.stringify(selectedPeg);
  }

  function renderPegawaiTable() {
    if (!pegTbody) return;
    pegTbody.replaceChildren();
    if (selectedPeg.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 5;
      td.className = 'px-3 py-4 text-center text-xs text-slate-500 dark:text-slate-400';
      td.textContent = 'Belum ada pegawai ditambahkan.';
      tr.appendChild(td);
      pegTbody.appendChild(tr);
      syncPegJson();
      return;
    }

    selectedPeg.forEach(function (item, idx) {
      const pg = pegById.get(Number(item.id_pegawai));
      if (!pg) return;
      const tr = document.createElement('tr');
      tr.className = idx % 2 === 1 ? 'bg-slate-50/60 dark:bg-slate-800/30' : '';

      const tdNo = document.createElement('td');
      tdNo.className = 'px-3 py-2 text-center font-mono text-slate-500';
      tdNo.textContent = String(idx + 1);

      const tdNama = document.createElement('td');
      tdNama.className = 'px-3 py-2';
      const nDiv = document.createElement('div');
      nDiv.className = 'font-semibold text-slate-900 dark:text-white';
      nDiv.textContent = pg.nama_lengkap;
      const nipDiv = document.createElement('div');
      nipDiv.className = 'font-mono text-[10px] text-slate-500 dark:text-slate-400';
      nipDiv.textContent = pg.nip || '-';
      tdNama.appendChild(nDiv);
      tdNama.appendChild(nipDiv);

      const tdJab = document.createElement('td');
      tdJab.className = 'px-3 py-2 text-[11px] text-slate-700 dark:text-slate-200';
      tdJab.textContent = [pg.pangkat_golongan, pg.jabatan].filter(Boolean).join(' / ') || '-';

      const tdKet = document.createElement('td');
      tdKet.className = 'px-3 py-2';
      const ketIn = document.createElement('input');
      ketIn.type = 'text';
      ketIn.value = item.keterangan || '';
      ketIn.placeholder = 'Opsional...';
      ketIn.className = 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800';
      ketIn.addEventListener('input', function () {
        item.keterangan = ketIn.value;
        syncPegJson();
      });
      tdKet.appendChild(ketIn);

      const tdAct = document.createElement('td');
      tdAct.className = 'px-3 py-2 text-right whitespace-nowrap space-x-1';
      const mkBtn = function (txt, title, fn, cls) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = txt;
        b.title = title;
        b.className = cls || 'tbl-btn-neutral px-1.5 py-0.5 text-[10px]';
        b.addEventListener('click', fn);
        return b;
      };
      tdAct.appendChild(mkBtn('↑', 'Naik', function () {
        if (idx > 0) { const t = selectedPeg[idx - 1]; selectedPeg[idx - 1] = selectedPeg[idx]; selectedPeg[idx] = t; renderPegawaiTable(); }
      }));
      tdAct.appendChild(mkBtn('↓', 'Turun', function () {
        if (idx < selectedPeg.length - 1) { const t = selectedPeg[idx + 1]; selectedPeg[idx + 1] = selectedPeg[idx]; selectedPeg[idx] = t; renderPegawaiTable(); }
      }));
      tdAct.appendChild(mkBtn('×', 'Hapus', function () {
        selectedPeg.splice(idx, 1); renderPegawaiTable();
      }, 'tbl-btn-rose px-1.5 py-0.5 text-[10px]'));

      tr.appendChild(tdNo);
      tr.appendChild(tdNama);
      tr.appendChild(tdJab);
      tr.appendChild(tdKet);
      tr.appendChild(tdAct);
      pegTbody.appendChild(tr);
    });
    syncPegJson();
  }

  function addPegawaiId(pid) {
    const idNum = Number(pid);
    if (!idNum || !pegById.has(idNum)) return false;
    if (selectedPeg.some(function (x) { return Number(x.id_pegawai) === idNum; })) return false;
    selectedPeg.push({ id_pegawai: idNum, keterangan: '' });
    return true;
  }

  if (btnAddPeg && pegPicker) {
    btnAddPeg.addEventListener('click', function () {
      if (addPegawaiId(pegPicker.value)) {
        renderPegawaiTable();
        pegPicker.value = '';
      }
    });
  }

  // Smart Paste dialog
  const spDlg = document.getElementById('sdSmartPasteDialog');
  const spOpen = document.getElementById('btnSdOpenSmartPaste');
  const spClose = document.getElementById('btnCloseSdSmartPaste');
  const spCancel = document.getElementById('btnCancelSdSmartPaste');
  const spApply = document.getElementById('btnApplySdSmartPaste');
  const spInput = document.getElementById('sdSmartPasteInput');
  const spStatus = document.getElementById('sdSmartPasteStatus');

  if (spDlg && spOpen) {
    spOpen.addEventListener('click', function () {
      if (spStatus) spStatus.textContent = '';
      if (typeof spDlg.showModal === 'function') spDlg.showModal();
    });
    [spClose, spCancel].forEach(function (b) {
      if (b) b.addEventListener('click', function () { if (typeof spDlg.close === 'function') spDlg.close(); });
    });
    spDlg.addEventListener('click', function (ev) { if (ev.target === spDlg) spDlg.close(); });
  }
  if (spApply && spInput) {
    spApply.addEventListener('click', function () {
      const lines = spInput.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
      let matched = 0;
      let missed = 0;
      lines.forEach(function (ln) {
        const digits = ln.replace(/\D+/g, '');
        let found = (digits.length >= 8 && pegByNip.has(digits)) ? pegByNip.get(digits) : null;
        if (!found) {
          const lower = ln.toLowerCase();
          found = allPegawai.find(function (p) { return p.nama_lengkap.toLowerCase() === lower; })
            || allPegawai.find(function (p) { return p.nama_lengkap.toLowerCase().includes(lower); })
            || null;
        }
        if (found && addPegawaiId(found.id_pegawai)) {
          matched++;
        } else if (!found) {
          missed++;
        }
      });
      renderPegawaiTable();
      if (spStatus) spStatus.textContent = matched + ' pegawai ditambahkan' + (missed > 0 ? ', ' + missed + ' baris tidak cocok.' : '.');
      if (matched > 0) {
        spInput.value = '';
        if (typeof window.showToast === 'function') {
          window.showToast(matched + ' pegawai berhasil ditambahkan dari Smart Paste.', 'success', 'Smart Paste');
        }
        spDlg.close();
      }
    });
  }

  renderPegawaiTable();
})();
</script>
