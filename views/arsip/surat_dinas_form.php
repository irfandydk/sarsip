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
$defaultPenutup = 'Demikian disampaikan, atas perhatiannya diucapkan terima kasih.';
$initModeNomor = 'pick';
if ($isEdit && empty($existing['id_penomoran']) && trim((string) ($existing['nomor_surat'] ?? '')) !== '') {
    $initModeNomor = 'manual';
}

$initPegawaiItems = $isEdit && is_array($existing['pegawai_items'] ?? null) ? $existing['pegawai_items'] : [];
$initExtraTokens = $isEdit && is_array($existing['extra_tokens'] ?? null) ? $existing['extra_tokens'] : [];
$initFormPayload = $isEdit && is_array($existing['form_payload'] ?? null) ? $existing['form_payload'] : [];
$initTtdMode = $isEdit ? (string) ($existing['ttd_mode'] ?? 'basah') : 'basah';
$initTtdSubMode = $isEdit ? (string) ($existing['ttd_sub_mode'] ?? 'pangkat') : 'pangkat';
$initRev = $isEdit ? (int) ($existing['rev'] ?? 0) : 0;

$profileDefaults = is_array($profileDefaults ?? null) ? $profileDefaults : [];
$fontStacks = is_array($fontStacks ?? null) ? $fontStacks : DocStyleHelper::FONT_STACKS;

$bootJson = json_encode([
    'tplMetaMap' => (object) $tplMetaMap,
    'profileDefaults' => (object) $profileDefaults,
    'fontStacks' => (object) $fontStacks,
    'csrfToken' => CsrfHelper::token(),
    'pegawai' => $pegawaiList,
    'pejabat' => array_map(static fn (array $pj): array => [
        'id_pejabat' => (int) ($pj['id_pejabat'] ?? 0),
        'nama_lengkap' => (string) ($pj['nama_lengkap'] ?? ''),
        'nip' => (string) ($pj['nip'] ?? ''),
        'pangkat_golongan' => (string) ($pj['pangkat_golongan'] ?? ''),
        'jabatan' => (string) ($pj['jabatan'] ?? ''),
    ], $pejabatList),
    'defaultPejabat' => [
        'nama_lengkap' => (string) ($settings['nama_pimpinan'] ?? ''),
        'nip' => (string) ($settings['nip_pimpinan'] ?? ''),
        'pangkat_golongan' => '',
        'jabatan' => (string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari'),
    ],
    'initPegawai' => $initPegawaiItems,
    'initExtra' => (object) $initExtraTokens,
    'initFormPayload' => (object) $initFormPayload,
    'isEdit' => $isEdit,
    'initTtdSubMode' => $initTtdSubMode,
    'unusedApiUrl' => AppUrlHelper::url('?api=surat_dinas_nomor_unused'),
    'includePenId' => $isEdit ? (int) ($existing['id_penomoran'] ?? 0) : 0,
    'kotaDefault' => $defaultKota,
], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// Group templates by kategori_label
$groupedTemplates = [];
foreach ($templates as $tpl) {
    $kat = (string) ($tpl['kategori'] ?? 'lainnya');
    $lbl = $kategoriLabels[$kat] ?? $kat;
    $groupedTemplates[$lbl][] = $tpl;
}
?>
<style>
  .sd-form-shell {
    max-width: 98rem;
    margin-inline: auto;
    padding-bottom: 5rem;
    transition: max-width 0.2s ease;
  }
  .sd-form-shell.sd-split-closed {
    max-width: 64rem;
  }
  .sd-split-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
    align-items: start;
  }
  .sd-live-sticky-preview {
    display: none;
  }
  @media (min-width: 1200px) {
    .sd-split-active .sd-split-grid {
      grid-template-columns: minmax(0, 1.12fr) minmax(0, 0.88fr);
      gap: 1.5rem;
    }
    .sd-split-active .sd-live-sticky-preview {
      display: block !important;
      position: sticky;
      top: 5rem;
      max-height: calc(100vh - 6.25rem);
      overflow-y: auto;
      overflow-x: hidden;
      padding-right: 0.2rem;
      scrollbar-width: thin;
    }
    .sd-split-closed #sdLiveSplitColumn {
      display: none !important;
    }
  }
  .sd-live-sticky-preview::-webkit-scrollbar {
    width: 6px;
  }
  .sd-live-sticky-preview::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.55);
    border-radius: 999px;
  }
  .sd-stepper-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    border-radius: 999px;
    border: 1px solid rgba(148, 163, 184, 0.45);
    background: #ffffff;
    padding: 0.32rem 0.72rem;
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color 140ms ease, color 140ms ease, border-color 140ms ease;
  }
  html.dark .sd-stepper-pill {
    background: #1e293b;
    border-color: #334155;
    color: #cbd5e1;
  }
  .sd-stepper-pill:hover {
    border-color: var(--role-primary, #ea580c);
    color: var(--role-primary, #ea580c);
  }
  .sd-stepper-pill.hidden {
    display: none;
  }
  .sd-stepper-pill.is-active {
    background: var(--role-primary, #ea580c);
    border-color: var(--role-primary, #ea580c);
    color: var(--role-on-primary, #ffffff);
  }
  .sd-stepper-num {
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 10px;
    font-weight: 700;
    opacity: 0.8;
  }
  .sd-paper-frame {
    padding: 14px;
    background-color: #e2e8f0;
    background-image: radial-gradient(rgba(100, 116, 139, 0.22) 1px, transparent 1px);
    background-size: 16px 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-height: 520px;
  }
  html.dark .sd-paper-frame {
    background-color: #0f172a;
    background-image: radial-gradient(rgba(148, 163, 184, 0.14) 1px, transparent 1px);
  }
  .sd-sheets-stack {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
    transform-origin: top center;
  }
  .sd-paper-sheet {
    position: relative;
    background: #ffffff;
    color: #000000;
    box-sizing: border-box;
    border: 1px solid rgba(15, 23, 42, 0.14);
    border-radius: 3px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.14);
    overflow: visible;
  }
  .sd-paper-sheet table:not(.kop-table):not(.kop-table table),
  .sd-paper-sheet table:not(.kop-table):not(.kop-table table) td,
  .sd-paper-sheet table:not(.kop-table):not(.kop-table table) th {
    font-family: inherit;
    font-size: inherit;
  }
  .sd-paper-sheet table.no-zebra,
  .sd-paper-sheet table.no-zebra td,
  .sd-paper-sheet table.no-zebra th {
    background: transparent !important;
  }
  .sd-paper-sheet p {
    margin-top: 0;
    margin-bottom: 0;
  }
  .sd-sheet-badge {
    position: absolute;
    top: -10px;
    right: 10px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    padding: 1px 8px;
    font-family: ui-sans-serif, system-ui, sans-serif;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.03em;
  }
</style>

<div id="sdPageOuter" class="sd-form-shell sd-split-active space-y-3.5">
    <script id="sdFormBootstrap" type="application/json"><?= $bootJson ?: '{}' ?></script>

    <!-- Compact Header Actions -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Pilih template resmi KPP Kendari — formulir &amp; <strong>Pratinjau Realtime</strong> tersinkron instan (0ms), lalu lanjutkan ke <strong>Editor Word-Canvas</strong> bila perlu.
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="btnSdOpenFullPreview" class="btn-secondary text-xs">Pratinjau Penuh</button>
            <button type="button" id="btnSdTogglePreview" class="btn-secondary hidden text-xs xl:inline-flex" aria-pressed="true">Sembunyikan Pratinjau</button>
            <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary text-xs">&larr; Kembali ke Daftar</a>
        </div>
    </div>

    <!-- BRA-SAR Style Stepper Rail -->
    <nav id="sdStepperBar" aria-label="Navigasi langkah surat dinas" class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
        <button type="button" data-sd-step="sd-sec-1" class="sd-stepper-pill is-active"><span class="sd-stepper-num">01</span>Template</button>
        <button type="button" data-sd-step="sd-sec-2" class="sd-stepper-pill"><span class="sd-stepper-num">02</span>Penomoran</button>
        <button type="button" data-sd-step="sd-sec-3" class="sd-stepper-pill"><span class="sd-stepper-num">03</span>Substansi</button>
        <button type="button" data-sd-step="sdPegawaiSection" data-sd-step-for="sdPegawaiSection" class="sd-stepper-pill"><span class="sd-stepper-num">04</span>Pegawai</button>
        <button type="button" data-sd-step="sd-sec-5" class="sd-stepper-pill"><span class="sd-stepper-num">05</span>Pejabat &amp; TTD</button>
    </nav>

    <div id="sdSplitLayout" class="sd-split-grid">
    <form id="suratDinasForm" action="<?= $e($actionUrl) ?>" method="POST" enctype="multipart/form-data" class="min-w-0 space-y-4">
        <?= CsrfHelper::field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_surat_dinas" value="<?= (int) $existing['id_surat_dinas'] ?>">
        <?php endif; ?>
        <input type="hidden" name="pegawai_ids_json" id="sdPegawaiIdsJson" value="[]">
        <input type="hidden" name="form_payload_json" id="sdFormPayloadJson" value="{}">
        <input type="hidden" name="open_canvas" id="sdOpenCanvas" value="1">

        <!-- 1. Pilih Template Surat Dinas -->
        <section id="sd-sec-1" class="surface-card scroll-mt-28 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">1. Pilih Template Resmi</h2>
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
            <div id="sdTplSpecBar" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                Standar format akan menyesuaikan otomatis saat memilih template.
            </div>
        </section>

        <!-- 2. Penomoran & Identitas Surat -->
        <section id="sd-sec-2" class="surface-card scroll-mt-28 p-5 space-y-4">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">2. Penomoran &amp; Identitas Surat</h2>

            <div class="flex flex-wrap gap-3 text-xs font-semibold">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="pick" <?= $initModeNomor === 'pick' ? 'checked' : '' ?> class="h-4 w-4">
                    <span>Pilih Nomor Belum Terpakai</span>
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

            <div id="sdNomorPickBox" class="text-xs">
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
                        Nomor resmi akan di-generate secara atomik dari modul Penomoran Surat E-SAR saat menyimpan.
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
                <label class="block space-y-1" data-sd-show="sd_tunggal,sd_lamp,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Sifat</span>
                    <select name="sifat_surat" id="sdSifat"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($sifatOptions as $sf): ?>
                            <option value="<?= $e($sf) ?>" <?= ($existing['sifat_surat'] ?? 'Biasa') === $sf ? 'selected' : '' ?>><?= $e($sf) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1" data-sd-show="sd_tunggal,sd_lamp,speng,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Lampiran</span>
                    <input type="text" name="lampiran" id="sdLampiran" maxlength="120" value="<?= $e($existing['lampiran'] ?? '-') ?>"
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
                    <span class="font-semibold text-slate-700 dark:text-slate-300" id="sdPerihalLabel">Perihal / Tentang <span class="text-red-600">*</span></span>
                    <input type="text" name="perihal" id="sdPerihal" required maxlength="255"
                           value="<?= $e($existing['perihal'] ?? '') ?>"
                           placeholder="Mis. Penugasan Personel Siaga SAR Khusus"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1" data-sd-show="sd_tunggal,sd_lamp,nd,nd_biaya,speng,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300" id="sdKepadaLabel">Kepada Yth. (bisa multi-baris)</span>
                    <textarea name="kepada_yth" id="sdKepadaYth" rows="2" placeholder="Mis. Kepala Balai Pelatihan SDM Pencarian dan Pertolongan"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['kepada_yth'] ?? '') ?></textarea>
                </label>
                <label class="block space-y-1" data-sd-show="sd_tunggal,sd_lamp,speng,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Kota / Alamat Tujuan</span>
                    <input type="text" name="alamat_tujuan" id="sdAlamatTujuan" maxlength="255"
                           value="<?= $e($existing['alamat_tujuan'] ?? 'Tempat') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>
        </section>

        <!-- 3. Substansi Dinamis Sesuai Jenis Surat -->
        <section id="sd-sec-3" class="surface-card scroll-mt-28 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white" id="sdSubstansiHeading">3. Substansi &amp; Isi Surat</h2>
                <button type="button" id="btnSdResetDefaults" class="btn-secondary px-2.5 py-1 text-[11px]" title="Isi ulang teks acuan resmi sesuai jenis surat">Isi Acuan Baku</button>
            </div>

            <!-- Panel: SPRIN / SPRIN_LAMP / SK Menimbang -->
            <div data-sd-show="sprin,sprin_lamp,sk" class="space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Menimbang (poin a., b., c. …)</span>
                    <button type="button" data-sd-add-line="menimbang" class="btn-secondary px-2 py-1 text-[11px]">+ Poin Menimbang</button>
                </div>
                <div id="sdMenimbangList" class="space-y-2"></div>
            </div>

            <!-- Panel: SK Khusus -->
            <div data-sd-show="sk" class="space-y-3 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Jabatan Penetap SK</span>
                    <input type="text" id="sdSkPenetap" placeholder="KUASA PENGGUNA ANGGARAN / Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Mengingat (poin 1., 2., …)</span>
                        <button type="button" data-sd-add-line="mengingat" class="btn-secondary px-2 py-1 text-[11px]">+ Poin Mengingat</button>
                    </div>
                    <div id="sdMengingatList" class="space-y-2"></div>
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Memperhatikan</span>
                        <button type="button" data-sd-add-line="memperhatikan" class="btn-secondary px-2 py-1 text-[11px]">+ Poin Memperhatikan</button>
                    </div>
                    <div id="sdMemperhatikanList" class="space-y-2"></div>
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Diktum (Menetapkan, KESATU, KEDUA, …)</span>
                        <button type="button" id="btnSdAddDiktum" class="btn-secondary px-2 py-1 text-[11px]">+ Diktum</button>
                    </div>
                    <div id="sdDiktumList" class="space-y-2"></div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" id="sdSkEnableLamp1" checked class="h-4 w-4 rounded border-slate-300">
                        <span>Sertakan Lampiran I (Tabel Tim &amp; Honorarium)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" id="sdSkEnableLamp2" class="h-4 w-4 rounded border-slate-300">
                        <span>Sertakan Lampiran II (Uraian Tugas per Peran)</span>
                    </label>
                    <label class="block space-y-1 sm:col-span-2">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Judul Kolom ke-4 Lampiran I</span>
                        <input type="text" id="sdSkCol4Header" value="HONORARIUM PER BULAN"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                    </label>
                </div>
                <div id="sdSkLamp2Wrap" class="hidden space-y-2 rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Uraian Tugas Lampiran II (per Peran)</span>
                        <button type="button" id="btnSdAddLamp2Role" class="btn-secondary px-2 py-1 text-[11px]">+ Peran / Tugas</button>
                    </div>
                    <div id="sdSkLamp2List" class="space-y-2"></div>
                </div>
            </div>

            <!-- Panel: PLH Khusus -->
            <div data-sd-show="spph" class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Alasan Penunjukan PLH</span>
                    <input type="text" id="sdPlhAlasan" value="Melaksanakan Cuti Tahunan"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Jabatan yang di-PLH-kan</span>
                    <input type="text" id="sdPlhJabatan" value="Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
            </div>

            <!-- Panel: Dasar Hukum (SPRIN/SPPH/SD) -->
            <div data-sd-show="sprin,sprin_lamp,spph,sd_tunggal,sd_lamp,custom" class="space-y-1 text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300" id="sdDasarLabel">Dasar / Paragraf Pembuka (1 baris = 1 poin / paragraf)</span>
                    <textarea name="dasar_hukum" id="sdDasarHukum" rows="3" placeholder="Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['dasar_hukum'] ?? '') ?></textarea>
                </label>
            </div>

            <!-- Panel: SPRIN / SPPH Poin Untuk -->
            <div data-sd-show="sprin,sprin_lamp,spph" class="space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Poin Untuk (1., 2., 3., …)</span>
                    <button type="button" data-sd-add-line="untuk_list" class="btn-secondary px-2 py-1 text-[11px]">+ Poin Untuk</button>
                </div>
                <div id="sdUntukList" class="space-y-2"></div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Variabel otomatis: <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] dark:bg-slate-800">{{perihal}}</code>, <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] dark:bg-slate-800">{{waktu_pelaksanaan}}</code>, <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] dark:bg-slate-800">{{lokasi_kegiatan}}</code>
                </p>
            </div>

            <!-- Panel: Isi Paragraf Utama (SD, ND, PENG, PNY, SKET, BAA, custom) -->
            <div data-sd-show="sd_tunggal,sd_lamp,nd,peng,pny,sket,baa,custom" class="text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300" id="sdUntukTextLabel">Isi Surat / Uraian Pernyataan</span>
                    <textarea name="untuk_tugas" id="sdUntukTugas" rows="4" placeholder="Tuliskan isi utama surat, pengumuman, pernyataan, atau keterangan..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['untuk_tugas'] ?? '') ?></textarea>
                </label>
            </div>

            <!-- Panel: Pengumuman Detail -->
            <div data-sd-show="peng" class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Subjudul Pengumuman</span>
                    <input type="text" id="sdPengSubtitle" placeholder="Mis. PENGANTAR TUGAS ..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Waktu (Jam)</span>
                    <input type="text" id="sdPengWaktu" value="09.00 WITA s.d. Selesai"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Pakaian</span>
                    <input type="text" id="sdPengPakaian" value="PDH"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
            </div>

            <!-- Panel: Nota Dinas Pengirim -->
            <div data-sd-show="nd,nd_biaya" class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Dari (Jabatan Pengirim Nota Dinas)</span>
                    <input type="text" id="sdNdDari" placeholder="Mis. Kepala Subbagian Umum"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="block space-y-1" data-sd-show="nd_biaya">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Dari Hal. 2 (Jabatan Pengaju Rincian)</span>
                    <input type="text" id="sdNdPengajuJab" placeholder="Mis. PIC Teknologi dan Informasi (TI)"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
            </div>

            <!-- Panel: ND_BIAYA Item Biaya + Live Terbilang -->
            <div data-sd-show="nd_biaya" class="space-y-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Rincian Item Biaya (Hal. 2 Nota Dinas)</span>
                    <button type="button" id="btnSdAddBiaya" class="btn-secondary px-2 py-1 text-[11px]">+ Item Biaya</button>
                </div>
                <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-semibold uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <tr>
                                <th class="px-2 py-1.5 w-10 text-center">No</th>
                                <th class="px-2 py-1.5">Uraian</th>
                                <th class="px-2 py-1.5 w-20 text-center">Jumlah</th>
                                <th class="px-2 py-1.5 w-36 text-right">Harga Satuan (Rp)</th>
                                <th class="px-2 py-1.5 w-36 text-right">Total</th>
                                <th class="px-2 py-1.5 w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="sdBiayaTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                        <tfoot>
                            <tr class="border-t border-slate-200 font-bold dark:border-slate-700">
                                <td colspan="4" class="px-2 py-2 text-right">Total :</td>
                                <td id="sdBiayaGrand" class="px-2 py-2 text-right font-mono">Rp 0</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-[11px] text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200">
                    <strong>Terbilang:</strong> <span id="sdBiayaTerbilang">(Nol Rupiah)</span>
                </div>
            </div>

            <!-- Panel: SPENG Tabel Naskah Dikirim -->
            <div data-sd-show="speng" class="space-y-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Daftar Naskah Dinas yang Dikirimkan</span>
                    <button type="button" id="btnSdAddPengantar" class="btn-secondary px-2 py-1 text-[11px]">+ Baris Naskah</button>
                </div>
                <div id="sdPengantarList" class="space-y-2"></div>
            </div>

            <!-- Panel: Lampiran Title / Kolom 5 Kustom -->
            <div data-sd-show="sprin_lamp,sd_lamp" class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2 dark:border-slate-800">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Judul Lampiran</span>
                    <input type="text" id="sdLampTitle" placeholder="Daftar Nama Pegawai / Usulan Peserta"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
                <label class="block space-y-1" data-sd-show="sd_lamp">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Nama Kolom ke-5 Tabel Lampiran</span>
                    <input type="text" id="sdCol5Header" value="Jenjang / Ket."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>
            </div>

            <!-- Toggle Pegawai Inline (SD_TUNGGAL / ND) -->
            <div data-sd-show="sd_tunggal,nd" class="text-xs">
                <label class="inline-flex cursor-pointer items-center gap-2 font-semibold text-slate-700 dark:text-slate-300">
                    <input type="checkbox" id="sdIncludePegInline" class="h-4 w-4 rounded border-slate-300">
                    <span>Sertakan Blok Identitas 1 Pegawai di Dalam Isi Surat (Nama / NIP / Pangkat / Jabatan)</span>
                </label>
            </div>

            <!-- Panel: BAA Multi-Party & Foto Dokumentasi -->
            <div data-sd-show="baa" class="space-y-4 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Kalimat Pembuka Tanggal &amp; Tempat (opsional — kosongkan untuk otomatis)</span>
                    <textarea id="sdBaaOpening" rows="2" placeholder="Pada hari ini Senin Tanggal ... bertempat di ..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800"></textarea>
                </label>
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Pihak &amp; Saksi Berita Acara (Posisi TTD Kiri / Kanan)</span>
                        <button type="button" id="btnSdAddBaaParty" class="btn-secondary px-2 py-1 text-[11px]">+ Tambah Pihak / Saksi</button>
                    </div>
                    <div id="sdBaaPartyList" class="space-y-2"></div>
                </div>
                <div class="space-y-2 rounded-lg border border-dashed border-slate-300 p-3 dark:border-slate-700">
                    <div class="font-semibold text-slate-700 dark:text-slate-300">Foto Dokumentasi Berita Acara (Opsional, maks. 8 foto JPG/PNG/WEBP, 5 MB/berkas)</div>
                    <input type="file" name="ba_fotos[]" id="sdBaFotosInput" accept="image/jpeg,image/png,image/webp" multiple
                           class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold hover:file:bg-slate-200 dark:text-slate-300 dark:file:bg-slate-800">
                    <div id="sdBaaExistingFotos" class="grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                </div>
            </div>

            <!-- Waktu & Lokasi -->
            <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                <div data-sd-show="sprin,sprin_lamp,spph,peng,custom" class="space-y-2 sm:col-span-2">
                    <span class="block font-semibold text-slate-700 dark:text-slate-300" id="sdWaktuLabel">Waktu / Rentang Tanggal Pelaksanaan</span>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto_1fr] sm:items-center">
                        <label class="block space-y-1">
                            <span class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tanggal Mulai</span>
                            <input type="date" id="sdWaktuMulai" value="<?= $e((string) ($initFormPayload['waktu_mulai'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                        <span class="hidden pt-4 text-center text-xs font-semibold text-slate-500 sm:inline">s.d.</span>
                        <label class="block space-y-1">
                            <span class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Tanggal Selesai</span>
                            <input type="date" id="sdWaktuSelesai" value="<?= $e((string) ($initFormPayload['waktu_selesai'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </label>
                    </div>
                    <label class="block space-y-1">
                        <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Hasil Format Tanggal pada Dokumen (otomatis terisi, dapat disesuaikan manual)</span>
                        <input type="text" name="waktu_pelaksanaan" id="sdWaktuPelaksanaan" maxlength="255"
                               value="<?= $e($existing['waktu_pelaksanaan'] ?? '') ?>"
                               placeholder="Otomatis terisi dari rentang tanggal, mis. 2 s.d. 5 Januari 2027"
                               class="w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-100">
                    </label>
                </div>
                <label class="block space-y-1 sm:col-span-2" data-sd-show="sprin,sprin_lamp,peng,baa,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Lokasi Kegiatan / Tempat</span>
                    <input type="text" name="lokasi_kegiatan" id="sdLokasiKegiatan" maxlength="255"
                           value="<?= $e($existing['lokasi_kegiatan'] ?? '') ?>"
                           placeholder="Mis. Kantor Pencarian dan Pertolongan Kelas A Kendari"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1" data-sd-show="sd_tunggal,sd_lamp,nd,peng,pny,sket,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Penutup</span>
                    <textarea name="penutup" id="sdPenutup" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['penutup'] ?? $defaultPenutup) ?></textarea>
                </label>
                <label class="block space-y-1" data-sd-show="sprin,sprin_lamp,sk,sd_tunggal,sd_lamp,custom">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Tembusan (1 baris per tujuan, opsional)</span>
                    <textarea name="tembusan" id="sdTembusan" rows="2" placeholder="Kosongkan bila tidak ada" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['tembusan'] ?? '') ?></textarea>
                </label>
            </div>

            <!-- Auto-detected Extra Tokens from Custom Imported Templates -->
            <div id="sdExtraTokensWrap" class="hidden border-t border-slate-100 pt-3 dark:border-slate-800">
                <h3 class="mb-2 text-xs font-bold text-indigo-700 dark:text-indigo-300">Variabel Tambahan Terdeteksi pada Template</h3>
                <div id="sdExtraTokensGrid" class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2"></div>
            </div>
        </section>

        <!-- 4. Daftar Pegawai (Adaptif) -->
        <section id="sdPegawaiSection" data-sd-show="sprin,sprin_lamp,spph,sk,sd_tunggal,sd_lamp,nd,nd_biaya,pny,sket,custom" class="surface-card scroll-mt-28 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white" id="sdPegawaiHeading">4. Daftar Pegawai</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400" id="sdPegawaiHint">Pilih pegawai satu per satu, pilih banyak sekaligus (Bulk Select), atau Smart Paste NIP / Nama.</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" id="btnSdOpenBulkSelect" class="btn-role px-2.5 py-1.5 text-xs">Pilih Banyak (Bulk Select)</button>
                    <button type="button" id="btnSdOpenSmartPaste" class="btn-secondary text-xs">Smart Paste NIP / Nama</button>
                    <button type="button" id="btnSdClearPegawai" class="tbl-btn-rose hidden px-2.5 py-1.5 text-xs">Kosongkan</button>
                </div>
            </div>

            <div id="sdSprinLampSuggest" class="hidden flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                <span>Lebih dari 3 pegawai dipilih — disarankan beralih ke template <strong>SPRIN Dengan Lampiran</strong> agar rapi.</span>
                <button type="button" id="btnSdSwitchToLamp" class="btn-role px-2.5 py-1 text-[11px]">Beralih ke SPRIN_LAMP</button>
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
                            <th class="px-2 py-2 w-10 text-center">No</th>
                            <th class="px-2 py-2">Nama / NIP</th>
                            <th class="px-2 py-2">Pangkat / Jabatan</th>
                            <th class="px-2 py-2 w-36" id="sdPegGrupColHdr">Sub-Grup</th>
                            <th class="px-2 py-2 w-40">Ket. / Peran</th>
                            <th class="px-2 py-2 w-32" id="sdPegHonorColHdr">Honorarium</th>
                            <th class="px-2 py-2 w-24 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="sdPegawaiTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </section>

        <!-- 5. Pejabat Penandatangan, Mode TTD & Status -->
        <section id="sd-sec-5" class="surface-card scroll-mt-28 p-5 space-y-4">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">5. Pejabat Penandatangan, Mode TTD &amp; Status</h2>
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

                <div class="space-y-1.5 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Mode Slot Tanda Tangan</span>
                    <div class="flex flex-wrap gap-2">
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <input type="radio" name="ttd_mode" value="basah" <?= $initTtdMode === 'basah' ? 'checked' : '' ?> class="h-4 w-4">
                            <span>TTD Basah / Kosong</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <input type="radio" name="ttd_mode" value="srikandi" <?= $initTtdMode === 'srikandi' ? 'checked' : '' ?> class="h-4 w-4">
                            <span>SRIKANDI (<code>${ttd_pengirim}</code>)</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <input type="radio" name="ttd_mode" value="qr_esar" <?= $initTtdMode === 'qr_esar' ? 'checked' : '' ?> class="h-4 w-4">
                            <span>QR Code E-SAR (Verifikasi Publik)</span>
                        </label>
                    </div>
                </div>

                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Identitas Bawah Nama</span>
                    <select name="ttd_sub_mode" id="sdTtdSubMode"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="pangkat" <?= $initTtdSubMode === 'pangkat' ? 'selected' : '' ?>>Pangkat / Golongan</option>
                        <option value="nip" <?= $initTtdSubMode === 'nip' ? 'selected' : '' ?>>NIP.</option>
                    </select>
                </label>

                <label class="block space-y-1 sm:col-span-3">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Atas Nama (opsional, mis. a.n. Kepala Kantor)</span>
                    <input type="text" name="ttd_atas_nama" maxlength="180"
                           value="<?= $e($existing['ttd_atas_nama'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <?php if ($isEdit && $initRev > 0): ?>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 font-semibold text-amber-900 sm:col-span-3 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        <input type="checkbox" name="resync_canvas" value="1" class="h-4 w-4 rounded border-amber-400">
                        <span>Perbarui ulang isi kanvas dari perubahan formulir ini (menimpa edit manual sebelumnya di kanvas).</span>
                    </label>
                <?php endif; ?>
            </div>
        </section>

        <!-- Sticky Action Bar -->
        <div class="sticky bottom-3 z-20 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200/90 bg-white/95 px-4 py-3 shadow-lg backdrop-blur dark:border-slate-700/90 dark:bg-slate-900/95">
            <button type="button" id="btnSdOpenFullPreviewBottom" class="btn-secondary text-xs">Pratinjau Penuh</button>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary text-xs">Batal</a>
                <button type="submit" id="btnSdSaveOnly" class="btn-secondary text-xs font-semibold">Simpan Saja</button>
                <button type="submit" id="btnSdSaveCanvas" class="btn-role text-xs font-bold">Simpan &amp; Buka di Editor Kanvas</button>
            </div>
        </div>
    </form>

    <!-- BRA-SAR Style Sticky In-DOM Realtime Preview -->
    <aside id="sdLiveSplitColumn" class="sd-live-sticky-preview min-w-0">
        <div class="surface-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/90 px-4 py-2.5 dark:border-slate-700 dark:bg-slate-800/80">
                <div class="min-w-0 space-y-0.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xs font-bold text-slate-900 dark:text-white">Pratinjau Langsung</h2>
                        <span id="sdPreviewStatus" class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Realtime</span>
                    </div>
                    <div id="sdPreviewMetaPill" class="truncate text-[10px] font-medium text-slate-500 dark:text-slate-400">Menyesuaikan template aktif...</div>
                </div>
                <button type="button" id="btnSdExpandPreview" class="btn-secondary px-2.5 py-1 text-[11px]" title="Buka pratinjau ukuran penuh">Perbesar</button>
            </div>
            <div id="sdLivePaperFrame" class="sd-paper-frame">
                <div id="sdLiveSheetsStack" class="sd-sheets-stack">
                    <div id="sdLiveSheet1" class="sd-paper-sheet">
                        <div id="sdLiveKopHost">
                            <?php
                            $kopData = $settings;
                            require (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . '/views/components/kop_surat.php';
                            ?>
                        </div>
                        <div id="sdLiveBody1"></div>
                    </div>
                    <div id="sdLiveExtraSheets" class="flex flex-col items-center gap-3.5"></div>
                </div>
            </div>
        </div>
    </aside>
    </div>

    <!-- Full-Size Preview Modal -->
    <dialog id="sdFullPreviewDialog" class="h-[92vh] w-[calc(100%-2rem)] max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <div class="flex h-full flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3 dark:border-slate-700 dark:bg-slate-800">
                <div class="min-w-0">
                    <h3 class="text-sm font-bold">Pratinjau Ukuran Penuh</h3>
                    <p id="sdFullPreviewMeta" class="text-[11px] text-slate-500 dark:text-slate-400">Menyesuaikan ukuran kertas...</p>
                </div>
                <button type="button" id="btnCloseSdFullPreview" class="btn-secondary px-3 py-1.5 text-xs font-semibold">Tutup</button>
            </div>
            <div id="sdFullPreviewBody" class="sd-paper-frame flex-1 overflow-auto p-5"></div>
        </div>
    </dialog>

    <!-- Bulk Multi-Select Pegawai Dialog -->
    <dialog id="sdBulkSelectDialog" class="w-[calc(100%-2rem)] max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <div class="space-y-3 p-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-bold">Pilih Banyak Pegawai (Bulk Select)</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Centang beberapa pegawai lintas unit kerja, lalu klik Tambahkan sekaligus.</p>
                </div>
                <button type="button" id="btnCloseSdBulkSelect" class="rounded px-2 py-1 text-sm font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
            <div class="grid grid-cols-1 gap-2 text-xs sm:grid-cols-3">
                <input type="search" id="sdBulkSearch" placeholder="Cari nama, NIP, jabatan, unit..."
                       class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 sm:col-span-1 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <select id="sdBulkUnitFilter" data-modal-picker="off"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Unit Kerja</option>
                </select>
                <select id="sdBulkStatusFilter" data-modal-picker="off"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="pns">PNS</option>
                    <option value="pppk_penuh_waktu">PPPK Penuh Waktu</option>
                    <option value="pppk_paruh_waktu">PPPK Paruh Waktu</option>
                </select>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800/60">
                <label class="inline-flex cursor-pointer items-center gap-2 font-semibold">
                    <input type="checkbox" id="sdBulkSelectAll" class="h-4 w-4 rounded border-slate-300">
                    <span>Pilih Semua (Hasil Filter)</span>
                </label>
                <div class="flex items-center gap-2">
                    <span id="sdBulkCountBadge" class="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">0 dipilih</span>
                    <button type="button" id="btnSdBulkClear" class="text-[11px] font-semibold text-rose-600 hover:underline dark:text-rose-400">Bersihkan Pilihan</button>
                </div>
            </div>
            <div id="sdBulkList" class="max-h-[50vh] divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700"></div>
            <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <span id="sdBulkShowingInfo" class="text-[11px] text-slate-500 dark:text-slate-400"></span>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnCancelSdBulkSelect" class="btn-secondary text-xs">Batal</button>
                    <button type="button" id="btnSdApplyBulkSelect" class="btn-role text-xs font-bold">Tambahkan Pegawai</button>
                </div>
            </div>
        </div>
    </dialog>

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
