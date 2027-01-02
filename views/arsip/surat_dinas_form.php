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
$dipaContext = is_array($dipaContext ?? null) ? $dipaContext : [
    'dipa_nomor' => 'DIPA-107.01.1.614816/' . date('Y'),
    'dipa_tanggal' => '1 Desember ' . ((int) date('Y') - 1),
    'dipa_revisi_ke' => '0',
    'kode_satker' => '614816',
];
$initSavedBlocks = is_array($initSavedBlocks ?? null) ? $initSavedBlocks : null;
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);

$actionUrl = AppUrlHelper::url($isEdit ? '?action=surat_dinas_update' : '?action=surat_dinas_store');
$defaultKota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';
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

$fontStacks = is_array($fontStacks ?? null) ? $fontStacks : DocStyleHelper::FONT_STACKS;

// Count templates per category for category filter pill strip
$katCounts = [];
$groupedTemplates = [];
foreach ($templates as $tpl) {
    $kat = (string) ($tpl['kategori'] ?? 'lainnya');
    $lbl = $kategoriLabels[$kat] ?? $kat;
    $katCounts[$kat] = ($katCounts[$kat] ?? 0) + 1;
    $groupedTemplates[$lbl][] = $tpl;
}
$shortKatLabels = [
    'surat_keputusan' => 'SK',
    'surat_perintah' => 'Surat Perintah',
    'surat_keluar' => 'Surat Keluar',
    'surat_pernyataan' => 'Pernyataan',
    'nota_dinas' => 'Nota Dinas',
    'berita_acara' => 'Berita Acara',
    'pengumuman' => 'Pengumuman',
    'surat_keterangan' => 'Keterangan',
    'surat_pengantar' => 'Pengantar',
    'undangan' => 'Undangan',
    'surat_edaran' => 'Edaran',
    'surat_tugas' => 'Surat Tugas',
    'lainnya' => 'Lainnya',
];

$bootJson = json_encode([
    'tplMetaMap' => (object) $tplMetaMap,
    'initSavedBlocks' => $initSavedBlocks,
    'dipaContext' => $dipaContext,
    'settingsMeta' => [
        'nama_instansi' => (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
        'nama_unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
        'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? 'Jl. Kapten Pierre Tendean No. 91, Kendari'),
        'kota_instansi' => $defaultKota,
        'kode_satker' => (string) ($dipaContext['kode_satker'] ?? '614816'),
    ],
    'kategoriLabels' => (object) $kategoriLabels,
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
?>
<style>
  .sd-form-shell {
    max-width: 104rem;
    margin-inline: auto;
    padding-bottom: 5rem;
    transition: max-width 0.2s ease;
  }
  .sd-form-shell.sd-split-closed {
    max-width: 62rem;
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
      grid-template-columns: minmax(0, 0.88fr) minmax(0, 1.12fr);
      gap: 1.35rem;
    }
    .sd-split-active .sd-live-sticky-preview {
      display: block !important;
      position: sticky;
      top: 4.75rem;
      max-height: calc(100vh - 5.75rem);
      overflow-y: auto;
      overflow-x: hidden;
      padding-right: 0.2rem;
      scrollbar-width: thin;
    }
    .sd-split-closed #sdLiveSplitColumn {
      display: none !important;
    }
  }
  .sd-live-sticky-preview::-webkit-scrollbar { width: 6px; }
  .sd-live-sticky-preview::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.55);
    border-radius: 999px;
  }
  .sd-stepper-pill,
  .sd-kat-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    border-radius: 999px;
    border: 1px solid rgba(148, 163, 184, 0.45);
    background: #ffffff;
    padding: 0.28rem 0.68rem;
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color 140ms ease, color 140ms ease, border-color 140ms ease;
  }
  html.dark .sd-stepper-pill,
  html.dark .sd-kat-pill {
    background: #1e293b;
    border-color: #334155;
    color: #cbd5e1;
  }
  .sd-stepper-pill:hover,
  .sd-kat-pill:hover {
    border-color: var(--role-primary, #ea580c);
    color: var(--role-primary, #ea580c);
  }
  .sd-stepper-pill.hidden { display: none; }
  .sd-stepper-pill.is-active,
  .sd-kat-pill.is-active {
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
    min-height: 540px;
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
  .sd-hyb-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.375rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    padding: 0.38rem 0.65rem;
  }
  html.dark .sd-hyb-toolbar {
    border-color: #334155;
    background: #1e293b;
  }
  .sd-hyb-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 1.7rem;
    height: 1.65rem;
    border-radius: 0.375rem;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    padding: 0 0.45rem;
    font-size: 11px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease;
  }
  html.dark .sd-hyb-btn {
    border-color: #475569;
    background: #0f172a;
    color: #e2e8f0;
  }
  .sd-hyb-btn:hover:not(:disabled) {
    border-color: #0284c7;
    color: #0369a1;
    background: #f0f9ff;
  }
  html.dark .sd-hyb-btn:hover:not(:disabled) {
    border-color: #38bdf8;
    color: #7dd3fc;
    background: rgba(56, 189, 248, 0.12);
  }
  .sd-hyb-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
  }
  .sd-hyb-editable {
    outline: 1px solid transparent;
    border-radius: 2px;
    transition: background-color 120ms ease, outline-color 120ms ease;
  }
  .sd-hyb-editable:hover {
    outline: 1px dashed rgba(2, 132, 199, 0.42);
  }
  .sd-hyb-editable:focus,
  .sd-hyb-editable:focus-within {
    outline: 1px dashed rgba(2, 132, 199, 0.72);
    background-color: rgba(14, 165, 233, 0.04);
  }
  .sd-hyb-bound {
    cursor: pointer;
    outline: 1px solid transparent;
    border-radius: 2px;
    transition: outline-color 120ms ease, background-color 120ms ease;
  }
  .sd-hyb-bound:hover {
    outline: 1px dashed rgba(100, 116, 139, 0.45);
    background-color: rgba(148, 163, 184, 0.06);
  }
  .sd-hyb-marker {
    outline: none;
    cursor: text;
  }
  .sd-hyb-cell-focus {
    outline: 1.5px solid rgba(2, 132, 199, 0.65) !important;
    outline-offset: -1px;
  }
</style>

<div id="sdPageOuter" class="sd-form-shell sd-split-active space-y-3">
    <script id="sdFormBootstrap" type="application/json"><?= $bootJson ?: '{}' ?></script>

    <!-- Compact Header Actions -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            <strong>Mode Hybrid:</strong> atur data umum di formulir kiri &mdash; klik langsung klausul, poin, atau tabel di pratinjau kanan untuk mengedit isi, atau lanjutkan ke <strong>Editor Kanvas Penuh</strong>.
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="btnSdOpenFullPreview" class="btn-secondary text-xs">Pratinjau Penuh</button>
            <button type="button" id="btnSdTogglePreview" class="btn-secondary hidden text-xs xl:inline-flex" aria-pressed="true">Sembunyikan Pratinjau</button>
            <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary text-xs">&larr; Kembali ke Daftar</a>
        </div>
    </div>

    <!-- Stepper Rail (4 crisp steps) -->
    <nav id="sdStepperBar" aria-label="Navigasi langkah surat dinas" class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
        <button type="button" data-sd-step="sd-sec-1" class="sd-stepper-pill is-active"><span class="sd-stepper-num">01</span>Format Surat</button>
        <button type="button" data-sd-step="sd-sec-2" class="sd-stepper-pill"><span class="sd-stepper-num">02</span>Identitas &amp; Nomor</button>
        <button type="button" data-sd-step="sdPegawaiSection" data-sd-step-for="sdPegawaiSection" class="sd-stepper-pill"><span class="sd-stepper-num">03</span>Daftar Pegawai</button>
        <button type="button" data-sd-step="sd-sec-5" class="sd-stepper-pill"><span class="sd-stepper-num">04</span>Pejabat &amp; TTD</button>
    </nav>

    <div id="sdSplitLayout" class="sd-split-grid">
    <!-- ==================== LEFT COLUMN: GENERAL FORM DATA ONLY ==================== -->
    <form id="suratDinasForm" action="<?= $e($actionUrl) ?>" method="POST" enctype="multipart/form-data" class="min-w-0 space-y-4">
        <?= CsrfHelper::field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_surat_dinas" value="<?= (int) $existing['id_surat_dinas'] ?>">
        <?php endif; ?>
        <input type="hidden" name="pegawai_ids_json" id="sdPegawaiIdsJson" value="[]">
        <input type="hidden" name="form_payload_json" id="sdFormPayloadJson" value="{}">
        <input type="hidden" name="hybrid_blocks_json" id="sdHybridBlocksJson" value="">
        <input type="hidden" name="open_canvas" id="sdOpenCanvas" value="1">

        <!-- 1. Pilih Kategori & Format Surat Siap Pakai -->
        <section id="sd-sec-1" class="surface-card scroll-mt-24 p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">1. Pilih Format Surat Siap Pakai</h2>
                <span id="sdTplBadge" class="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">-</span>
            </div>

            <!-- Interactive Category Filter Pills -->
            <div id="sdCategoryFilterBar" class="flex flex-wrap gap-1.5" role="tablist" aria-label="Filter kategori surat">
                <button type="button" data-sd-kat="" class="sd-kat-pill is-active">
                    Semua <span class="font-mono text-[10px] opacity-80">(<?= count($templates) ?>)</span>
                </button>
                <?php foreach ($katCounts as $katKey => $cnt): ?>
                    <button type="button" data-sd-kat="<?= $e($katKey) ?>" class="sd-kat-pill">
                        <?= $e($shortKatLabels[$katKey] ?? ($kategoriLabels[$katKey] ?? $katKey)) ?>
                        <span class="font-mono text-[10px] opacity-80">(<?= (int) $cnt ?>)</span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Cari Cepat Format Surat</span>
                    <input type="search" id="sdTemplateSearch" placeholder="Ketik kata kunci: operasi sar, pengelola anggaran, kkp, sakti, spm..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Template Surat <span class="text-red-600">*</span></span>
                    <select name="id_template" id="sdTemplateSelect" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($groupedTemplates as $grpLbl => $items): ?>
                            <optgroup label="<?= $e($grpLbl) ?>">
                                <?php foreach ($items as $t): ?>
                                    <?php
                                    $tid = (int) $t['id_template'];
                                    $tMeta = $tplMetaMap[(string) $tid] ?? [];
                                    $isReady = !empty($tMeta['bank_meta']['is_ready_preset']);
                                    $prefixTag = $isReady ? '[Siap Pakai] ' : '[Umum] ';
                                    ?>
                                    <option value="<?= $tid ?>"
                                            data-kat="<?= $e((string) ($t['kategori'] ?? 'lainnya')) ?>"
                                            data-search="<?= $e(mb_strtolower((string) $t['kode_dokumen'] . ' ' . (string) $t['nama_dokumen'] . ' ' . $grpLbl, 'UTF-8')) ?>"
                                            <?= $tid === $selectedTemplateId ? 'selected' : '' ?>>
                                        <?= $e($prefixTag . (string) $t['nama_dokumen'] . ' (' . (string) $t['kode_dokumen'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Jenis Naskah (untuk Penomoran Otomatis)</span>
                    <select name="jenis_naskah_nama" id="sdJenisNaskah"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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
                Data umum diatur di formulir kiri; klik langsung klausul, poin, atau tabel di pratinjau kanan untuk mengedit isi.
            </div>
        </section>

        <!-- 2. Penomoran & Identitas Umum Surat -->
        <section id="sd-sec-2" class="surface-card scroll-mt-24 p-4 space-y-3.5">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">2. Penomoran &amp; Identitas Umum</h2>

            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="pick" <?= $initModeNomor === 'pick' ? 'checked' : '' ?> class="h-3.5 w-3.5">
                    <span>Pilih Nomor</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="auto" class="h-3.5 w-3.5">
                    <span>Otomatis</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                    <input type="radio" name="mode_nomor" value="manual" <?= $initModeNomor === 'manual' ? 'checked' : '' ?> class="h-3.5 w-3.5">
                    <span>Manual / Draft</span>
                </label>
            </div>

            <div id="sdNomorPickBox" class="text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Nomor Surat Tersedia (E-SAR)</span>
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
                                <?= $e((string) $un['nomor_surat'] . ' — ' . mb_substr((string) ($un['perihal'] ?? ''), 0, 56)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div id="sdNomorAutoBox" class="hidden space-y-2 text-xs">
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
                <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[11px] text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                    Nomor resmi di-generate atomik saat menyimpan dan otomatis mengganti penanda sementara di pratinjau.
                </p>
            </div>

            <div id="sdNomorManualBox" class="hidden text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Nomor Surat Manual (kosongkan bila Draft)</span>
                    <input type="text" name="nomor_surat" id="sdNomorManual" maxlength="120"
                           value="<?= $e($existing['nomor_surat'] ?? '') ?>"
                           placeholder="Mis. SPRIN-001/KP.07.01/I/SARKDI-2027"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Tanggal Surat <span class="text-red-600">*</span></span>
                    <input type="date" name="tgl_surat" id="sdTglSurat" required
                           value="<?= $e($existing['tgl_surat'] ?? date('Y-m-d')) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Tempat Surat</span>
                    <input type="text" name="tempat_surat" id="sdTempatSurat" maxlength="120" value="<?= $e($existing['tempat_surat'] ?? $defaultKota) ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
                <label class="block space-y-1" data-sd-field="show_sifat">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Sifat</span>
                    <select name="sifat_surat" id="sdSifat"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($sifatOptions as $sf): ?>
                            <option value="<?= $e($sf) ?>" <?= ($existing['sifat_surat'] ?? 'Biasa') === $sf ? 'selected' : '' ?>><?= $e($sf) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1" data-sd-field="show_lampiran">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Lampiran</span>
                    <input type="text" name="lampiran" id="sdLampiran" maxlength="120" value="<?= $e($existing['lampiran'] ?? '-') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>
            </div>

            <div class="space-y-3 text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Perihal / Tentang <span class="text-red-600">*</span></span>
                    <input type="text" name="perihal" id="sdPerihal" required maxlength="255"
                           value="<?= $e($existing['perihal'] ?? '') ?>"
                           placeholder="Mis. Penugasan Personel Operasi SAR / Pengangkatan Pengelola Anggaran"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-sd-field="show_tujuan">
                    <label class="block space-y-1">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Kepada Yth.</span>
                        <textarea name="kepada_yth" id="sdKepadaYth" rows="2" placeholder="Kepala KPPN Kendari&#10;Jl. Mayjen Sutoyo No. 5"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= $e($existing['kepada_yth'] ?? '') ?></textarea>
                    </label>
                    <label class="block space-y-1">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Kota / Alamat Tujuan</span>
                        <input type="text" name="alamat_tujuan" id="sdAlamatTujuan" maxlength="255"
                               value="<?= $e($existing['alamat_tujuan'] ?? 'Tempat') ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </label>
                </div>

                <!-- Compact Schedule & Location (shown only for SPRIN/PENG/BAA/ND_USUL_GIAT) -->
                <div class="space-y-2 rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-700 dark:bg-slate-800/40" data-sd-field="show_jadwal">
                    <span class="block font-semibold text-slate-700 dark:text-slate-300">Jadwal &amp; Lokasi Kegiatan</span>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block space-y-0.5">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">Mulai</span>
                            <input type="date" id="sdWaktuMulai" value="<?= $e((string) ($initFormPayload['waktu_mulai'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                        </label>
                        <label class="block space-y-0.5">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">Selesai</span>
                            <input type="date" id="sdWaktuSelesai" value="<?= $e((string) ($initFormPayload['waktu_selesai'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                        </label>
                    </div>
                    <input type="text" name="waktu_pelaksanaan" id="sdWaktuPelaksanaan" maxlength="255"
                           value="<?= $e($existing['waktu_pelaksanaan'] ?? '') ?>"
                           placeholder="Format tanggal otomatis, mis. 2 s.d. 5 Januari 2027"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                    <input type="text" name="lokasi_kegiatan" id="sdLokasiKegiatan" maxlength="255"
                           value="<?= $e($existing['lokasi_kegiatan'] ?? '') ?>"
                           placeholder="Lokasi kegiatan, mis. Kantor Pencarian dan Pertolongan Kelas A Kendari"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                </div>

                <!-- Optional BAA Foto Dokumentasi -->
                <div class="hidden space-y-2 rounded-lg border border-dashed border-slate-300 p-2.5 dark:border-slate-700" data-sd-field="show_baa_foto">
                    <div class="font-semibold text-slate-700 dark:text-slate-300">Foto Dokumentasi Berita Acara (maks. 8 JPG/PNG/WEBP)</div>
                    <input type="file" name="ba_fotos[]" id="sdBaFotosInput" accept="image/jpeg,image/png,image/webp" multiple
                           class="block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold dark:text-slate-300 dark:file:bg-slate-800">
                    <div id="sdBaaExistingFotos" class="grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                </div>

                <!-- Auto-detected Extra Tokens from Custom Imported Templates -->
                <div id="sdExtraTokensWrap" class="hidden border-t border-slate-100 pt-2.5 dark:border-slate-800">
                    <h3 class="mb-2 text-xs font-bold text-indigo-700 dark:text-indigo-300">Variabel Tambahan Terdeteksi pada Template</h3>
                    <div id="sdExtraTokensGrid" class="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2"></div>
                </div>

                <div class="rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2 text-[11px] text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200">
                    <strong>Tips:</strong> Klausul <em>Menimbang, Mengingat, Dasar, Untuk, Isi Surat, Poin, Tabel Rincian, dan Penutup</em> dapat langsung diketik di kertas <strong>Pratinjau Interaktif</strong> sebelah kanan.
                </div>
            </div>
        </section>

        <!-- 3. Daftar Pegawai (Single / Bulk Select / Smart Paste) -->
        <section id="sdPegawaiSection" data-sd-field="show_pegawai" class="surface-card scroll-mt-24 p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white" id="sdPegawaiHeading">3. Daftar Pegawai</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Otomatis mengisi tabel lampiran atau blok pegawai di pratinjau kanan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" id="btnSdOpenBulkSelect" class="btn-role px-2.5 py-1 text-[11px]">Bulk Select</button>
                    <button type="button" id="btnSdOpenSmartPaste" class="btn-secondary px-2.5 py-1 text-[11px]">Smart Paste</button>
                    <button type="button" id="btnSdClearPegawai" class="tbl-btn-rose hidden px-2 py-1 text-[11px]">Kosongkan</button>
                </div>
            </div>

            <div id="sdSprinLampSuggest" class="hidden flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                <span>Lebih dari 3 pegawai dipilih — disarankan beralih ke template dengan Lampiran.</span>
                <button type="button" id="btnSdSwitchToLamp" class="btn-role px-2 py-1 text-[11px]">Beralih ke SPRIN_LAMP</button>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select id="sdPegawaiPicker" data-modal-picker="off"
                        class="min-w-[200px] flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih pegawai untuk ditambahkan --</option>
                    <?php foreach ($pegawaiList as $pg): ?>
                        <option value="<?= (int) $pg['id_pegawai'] ?>">
                            <?= $e($pg['nama_lengkap'] . ($pg['nip'] ? ' — ' . $pg['nip'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="btnSdAddPegawai" class="btn-role px-2.5 py-1.5 text-[11px]">+ Tambah</button>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-2 py-1.5 w-8 text-center">No</th>
                            <th class="px-2 py-1.5">Nama / Jabatan</th>
                            <th class="px-2 py-1.5 w-28" id="sdPegGrupColHdr">Sub-Grup</th>
                            <th class="px-2 py-1.5 w-32">Ket. / Peran</th>
                            <th class="px-2 py-1.5 w-28" id="sdPegHonorColHdr">Honorarium</th>
                            <th class="px-2 py-1.5 w-20 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="sdPegawaiTbody" class="divide-y divide-slate-100 dark:divide-slate-800"></tbody>
                </table>
            </div>
        </section>

        <!-- 4. Pejabat Penandatangan, Mode TTD & Status -->
        <section id="sd-sec-5" class="surface-card scroll-mt-24 p-4 space-y-3">
            <h2 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900 dark:border-slate-800 dark:text-white">4. Pejabat Penandatangan, Mode TTD &amp; Status</h2>
            <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
                <label class="block space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Pejabat Satker Penandatangan</span>
                    <select name="id_pejabat_ttd" id="sdPejabatSelect"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Default Pimpinan Satker --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>" <?= ($isEdit && (int) ($existing['id_pejabat_ttd'] ?? 0) === (int) $pj['id_pejabat']) ? 'selected' : '' ?>>
                                <?= $e((string) $pj['nama_lengkap'] . ' — ' . (string) ($pj['jabatan'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Status</span>
                    <select name="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="draft" <?= ($existing['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="final" <?= ($existing['status'] ?? 'draft') === 'final' ? 'selected' : '' ?>>Final</option>
                    </select>
                </label>

                <div class="space-y-1 sm:col-span-2">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Mode Slot Tanda Tangan</span>
                    <div class="flex flex-wrap gap-1.5">
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <input type="radio" name="ttd_mode" value="basah" <?= $initTtdMode === 'basah' ? 'checked' : '' ?> class="h-3.5 w-3.5">
                            <span>TTD Basah</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <input type="radio" name="ttd_mode" value="srikandi" <?= $initTtdMode === 'srikandi' ? 'checked' : '' ?> class="h-3.5 w-3.5">
                            <span>SRIKANDI</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <input type="radio" name="ttd_mode" value="qr_esar" <?= $initTtdMode === 'qr_esar' ? 'checked' : '' ?> class="h-3.5 w-3.5">
                            <span>QR E-SAR</span>
                        </label>
                    </div>
                </div>

                <label class="block space-y-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Bawah Nama</span>
                    <select name="ttd_sub_mode" id="sdTtdSubMode"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="pangkat" <?= $initTtdSubMode === 'pangkat' ? 'selected' : '' ?>>Pangkat / Gol.</option>
                        <option value="nip" <?= $initTtdSubMode === 'nip' ? 'selected' : '' ?>>NIP.</option>
                    </select>
                </label>

                <label class="block space-y-1 sm:col-span-3">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Atas Nama (opsional, mis. a.n. Kepala Kantor)</span>
                    <input type="text" name="ttd_atas_nama" id="sdTtdAtasNama" maxlength="180"
                           value="<?= $e($existing['ttd_atas_nama'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </label>

                <?php if ($isEdit && $initRev > 0): ?>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 font-semibold text-amber-900 sm:col-span-3 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        <input type="checkbox" name="resync_canvas" value="1" class="h-4 w-4 rounded border-amber-400">
                        <span>Abaikan editan pratinjau/kanvas lama dan buat ulang dari template awal.</span>
                    </label>
                <?php endif; ?>
            </div>
        </section>

        <!-- Sticky Action Bar -->
        <div class="sticky bottom-3 z-20 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200/90 bg-white/95 px-4 py-2.5 shadow-lg backdrop-blur dark:border-slate-700/90 dark:bg-slate-900/95">
            <button type="button" id="btnSdOpenFullPreviewBottom" class="btn-secondary text-xs">Pratinjau Penuh</button>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary text-xs">Batal</a>
                <button type="submit" id="btnSdSaveOnly" class="btn-secondary text-xs font-semibold">Simpan Saja</button>
                <button type="submit" id="btnSdSaveCanvas" class="btn-role text-xs font-bold">Simpan &amp; Editor Kanvas Penuh</button>
            </div>
        </div>
    </form>

    <!-- ==================== RIGHT COLUMN: INTERACTIVE HYBRID LIVE PREVIEW ==================== -->
    <aside id="sdLiveSplitColumn" class="sd-live-sticky-preview min-w-0">
        <div class="surface-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/90 px-3.5 py-2 dark:border-slate-700 dark:bg-slate-800/80">
                <div class="min-w-0 space-y-0.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xs font-bold text-slate-900 dark:text-white">Pratinjau Interaktif (Mode Hybrid)</h2>
                        <span id="sdPreviewStatus" class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Edit Langsung</span>
                    </div>
                    <div id="sdPreviewMetaPill" class="truncate text-[10px] font-medium text-slate-500 dark:text-slate-400">Menyesuaikan template aktif...</div>
                </div>
                <button type="button" id="btnSdExpandPreview" class="btn-secondary px-2.5 py-1 text-[11px]" title="Buka pratinjau ukuran penuh">Perbesar</button>
            </div>

            <!-- Slim Inline Hybrid Mini-Toolbar -->
            <div id="sdHybridMiniBar" class="sd-hyb-toolbar" role="toolbar" aria-label="Alat cepat edit pratinjau">
                <div class="flex flex-wrap items-center gap-1">
                    <button type="button" id="sdHybBold" class="sd-hyb-btn font-bold" title="Tebal (Ctrl+B)">B</button>
                    <button type="button" id="sdHybItalic" class="sd-hyb-btn italic" title="Miring (Ctrl+I)">I</button>
                    <button type="button" id="sdHybUnderline" class="sd-hyb-btn underline" title="Garis bawah (Ctrl+U)">U</button>
                    <span class="mx-0.5 h-4 w-px bg-slate-300 dark:bg-slate-600" aria-hidden="true"></span>
                    <button type="button" id="sdHybAddPara" class="sd-hyb-btn" title="Tambah paragraf baru di bawah blok aktif">+ Paragraf</button>
                    <button type="button" id="sdHybAddPoint" class="sd-hyb-btn" title="Tambah poin bernomor/huruf baru">+ Poin</button>
                    <button type="button" id="sdHybAddRow" class="sd-hyb-btn" title="Tambah baris di bawah sel tabel aktif" disabled>+ Baris</button>
                    <button type="button" id="sdHybDelRow" class="sd-hyb-btn" title="Hapus baris tabel aktif" disabled>&minus; Baris</button>
                </div>
                <button type="button" id="sdHybResetBody" class="sd-hyb-btn text-amber-700 dark:text-amber-300" title="Kembalikan klausul dan isi ke template bawaan">Reset Isi Template</button>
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

    <!-- Non-Native Confirm Dialog for Hybrid Reset / Template Switch -->
    <dialog id="sdHybridConfirmDialog" class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <div class="space-y-3 p-5">
            <h3 id="sdHybConfirmTitle" class="text-sm font-bold">Konfirmasi</h3>
            <p id="sdHybConfirmMsg" class="text-xs leading-relaxed text-slate-600 dark:text-slate-300"></p>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <button type="button" id="btnSdHybConfirmCancel" class="btn-secondary text-xs">Batal</button>
                <button type="button" id="btnSdHybConfirmOk" class="btn-role text-xs font-bold">Ya, Lanjutkan</button>
            </div>
        </div>
    </dialog>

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
