<?php
declare(strict_types=1);

$modul = (string) ($modul ?? 'pengadaan');
$isAdm = ($modul === 'administrasi');
$templates = is_array($templates ?? null) ? $templates : [];
$kategoriLabels = is_array($kategoriLabels ?? null) ? $kategoriLabels : [];
$pengadaanKategoriLabels = is_array($pengadaanKategoriLabels ?? null) ? $pengadaanKategoriLabels : [];
$administrasiKategoriLabels = is_array($administrasiKategoriLabels ?? null) ? $administrasiKategoriLabels : [];
$faseOptions = is_array($faseOptions ?? null) ? $faseOptions : [];
$canPengadaan = !empty($canPengadaan);
$canAdministrasi = !empty($canAdministrasi);
$stats = is_array($stats ?? null) ? $stats : ['total' => count($templates), 'kode_unik' => 0, 'bernomor' => 0, 'customized' => 0];
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);

$previewDocType = $isAdm ? 'administrasi_tpl' : 'pengadaan_tpl';
$faseMap = [];
foreach ($faseOptions as $f) {
    $faseMap[$f] = $f;
}

ob_start();
foreach ($templates as $tpl):
    $idTpl = (int) ($tpl['id_template'] ?? 0);
    $kode = (string) ($tpl['kode_dokumen'] ?? '');
    $kat = (string) ($tpl['kategori'] ?? ($isAdm ? 'surat_keluar' : 'jasa_lainnya'));
    $katLabel = $kategoriLabels[$kat] ?? $kat;
    $nama = (string) ($tpl['nama_dokumen'] ?? '');
    $fase = (string) ($tpl['fase'] ?? '');
    $isNumbered = !empty($tpl['is_numbered']);
    $useKop = !empty($tpl['use_kop']);
    $isCustom = !empty($tpl['is_custom']);
    $isReadyPreset = $isAdm && ($fase === 'Bank Format Siap Pakai');
    $isCustomized = ((string) ($tpl['blocks_json'] ?? '') !== (string) ($tpl['default_blocks_json'] ?? ''));
    $searchText = trim($kode . ' ' . $nama . ' ' . $katLabel . ' ' . $fase);
    ?>
    <tr data-filter-fase="<?= $e($fase) ?>"
        data-filter-kategori="<?= $e($kat) ?>"
        data-filter-nomor="<?= $isNumbered ? '1' : '0' ?>"
        data-search="<?= $e($searchText) ?>">
        <td class="whitespace-nowrap">
            <span class="inline-flex items-center rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <?= $e($kode) ?>
            </span>
        </td>
        <td class="min-w-[230px]">
            <div class="font-semibold text-slate-900 dark:text-white"><?= $e($nama) ?></div>
            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                <?php if ($isAdm && !$isCustom): ?>
                    <?php if ($isReadyPreset): ?>
                        <span class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">
                            Siap Pakai
                        </span>
                    <?php else: ?>
                        <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Format Umum
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
                <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <?= $useKop ? 'KOP E-SAR' : 'Lampiran (Tanpa KOP)' ?>
                </span>
                <?php if ($isCustom): ?>
                    <span class="rounded border border-violet-200 bg-violet-50 px-1.5 py-0.5 font-semibold text-violet-800 dark:border-violet-500/30 dark:bg-violet-500/15 dark:text-violet-300">
                        Kustom
                    </span>
                <?php endif; ?>
                <?php if ($isCustomized): ?>
                    <span class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                        Dimodifikasi
                    </span>
                <?php else: ?>
                    <span class="rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                        Standar
                    </span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-700 dark:text-slate-200"><?= $e($katLabel) ?></td>
        <?php if (!$isAdm): ?>
            <td class="whitespace-nowrap text-xs text-slate-600 dark:text-slate-300"><?= $e($fase) ?></td>
        <?php endif; ?>
        <td class="whitespace-nowrap text-center">
            <?php if ($isNumbered): ?>
                <span class="inline-flex rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">Bernomor</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Tanpa Nomor</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1">
                <?php if ($isAdm && AuthHelper::can('arsip', 'edit')): ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas_form&template_id=' . $idTpl)) ?>"
                       class="tbl-btn-emerald px-2 py-1 text-[11px]"
                       title="Buat surat dinas baru menggunakan template ini">
                        Buat Surat
                    </a>
                <?php endif; ?>
                <a href="<?= $e(AppUrlHelper::url('?page=doc_canvas&doc_type=' . $previewDocType . '&ref_id=' . $idTpl . '&preview=1')) ?>"
                   target="_blank"
                   rel="noopener"
                   class="tbl-btn-sky px-2 py-1 text-[11px]"
                   title="Pratinjau template di Canvas">
                    Pratinjau
                </a>
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $idTpl)) ?>"
                   class="tbl-btn-neutral px-2 py-1 text-[11px]"
                   title="Edit redaksi template">
                    Edit
                </a>
                <button type="button"
                        popovertarget="dd_tpl_row_<?= $idTpl ?>"
                        aria-expanded="false"
                        aria-label="Aksi lainnya untuk template <?= $e($kode) ?>"
                        class="tbl-btn-neutral action-dd-trigger inline-flex items-center px-2 py-1 text-[11px]">&#8943;</button>
                <div id="dd_tpl_row_<?= $idTpl ?>" popover="auto" data-action-dd-panel class="action-dd-panel w-44">
                    <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_duplicate')) ?>" method="POST">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_template" value="<?= $idTpl ?>">
                        <button type="submit" class="action-dd-item">Duplikat</button>
                    </form>
                    <a href="<?= $e(AppUrlHelper::url('?action=pengadaan_template_export&id=' . $idTpl)) ?>"
                       class="action-dd-item">Export JSON</a>
                    <?php if ($isCustom): ?>
                        <hr class="action-dd-sep" aria-hidden="true">
                        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_delete')) ?>"
                              method="POST"
                              data-confirm="Hapus template kustom <?= $e($kode) ?> (<?= $e($katLabel) ?>)? Template standar tidak terpengaruh."
                              data-confirm-title="Hapus Template Kustom"
                              data-confirm-ok="Ya, Hapus"
                              data-confirm-danger="1">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_template" value="<?= $idTpl ?>">
                            <button type="submit" class="action-dd-item action-dd-item-danger">Hapus</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = $isAdm ? 'dt_administrasi_template' : 'dt_pengadaan_template';
$dtSearchPlaceholder = $isAdm ? 'Cari kode, nama template, atau jenis surat dinas...' : 'Cari kode, nama dokumen, kategori, atau fase...';
$dtPills = [];
$dtFilters = $isAdm
    ? [
        ['key' => 'kategori', 'label' => 'Jenis Surat', 'options' => $kategoriLabels],
        ['key' => 'nomor', 'label' => 'Penomoran', 'options' => ['1' => 'Bernomor', '0' => 'Tanpa Nomor']],
    ]
    : [
        ['key' => 'fase', 'label' => 'Fase', 'options' => $faseMap],
        ['key' => 'kategori', 'label' => 'Varian', 'options' => $kategoriLabels],
        ['key' => 'nomor', 'label' => 'Penomoran', 'options' => ['1' => 'Bernomor', '0' => 'Tanpa Nomor']],
    ];
$dtPageSize = $isAdm ? 50 : 25;
$dtColumns = $isAdm
    ? [
        ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Nama Template Surat', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jenis Surat Dinas', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Nomor', 'sortable' => true, 'type' => 'text', 'class' => 'text-center'],
        ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
    ]
    : [
        ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Nama Dokumen', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Varian Kategori', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Fase', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Nomor', 'sortable' => true, 'type' => 'text', 'class' => 'text-center'],
        ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
    ];
$dtEmptyText = $isAdm ? 'Belum ada template surat dinas yang cocok.' : 'Tidak ada template dokumen pengadaan yang cocok.';

$katPengadaanJson = json_encode($pengadaanKategoriLabels, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$katAdmJson = json_encode($administrasiKategoriLabels, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <?php if ($canPengadaan && $canAdministrasi): ?>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100/90 p-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800/80" role="tablist" aria-label="Pilih Bank Template">
                <a href="<?= $e(AppUrlHelper::url('?page=administrasi_template')) ?>"
                   class="rounded-lg px-3.5 py-1.5 transition <?= $isAdm ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' ?>">
                    Template Surat Dinas (Administrasi)
                </a>
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template')) ?>"
                   class="rounded-lg px-3.5 py-1.5 transition <?= !$isAdm ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' ?>">
                    Template Pengadaan Barang &amp; Jasa
                </a>
            </div>
        <?php else: ?>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?php if ($isAdm): ?>
                    Bank template surat dinas resmi (SPRIN, SK, Nota Dinas, Surat Keluar, Berita Acara, dll.) untuk modul <strong>Buat Surat Dinas</strong>.
                <?php else: ?>
                    Kelola redaksi template kontrak &amp; pengadaan, atau tambah/duplikat/impor template kustom (.json / .docx).
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($isAdm && AuthHelper::can('arsip', 'edit')): ?>
                <a href="<?= $e(AppUrlHelper::url('?page=surat_dinas')) ?>" class="btn-secondary h-9 text-xs">Daftar Surat Dinas</a>
            <?php endif; ?>
            <button type="button"
                    popovertarget="dd_tpl_create"
                    aria-expanded="false"
                    class="btn-role action-dd-trigger h-9 px-3.5 text-xs">
                <span>+ Tambah Template</span>
                <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div id="dd_tpl_create" popover="auto" data-action-dd-panel class="action-dd-panel w-60">
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template_add&modul=' . $modul)) ?>" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-new">BARU</span>
                    <span class="min-w-0">
                        <span class="block">Buat Template Baru</span>
                        <span class="action-dd-sub">Mulai dari kanvas Word kosong</span>
                    </span>
                </a>
                <button type="button" id="btnOpenTplImportModal" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-docx">IMP</span>
                    <span class="min-w-0">
                        <span class="block">Import DOCX / JSON</span>
                        <span class="action-dd-sub">Berkas .docx tanpa KOP / .json</span>
                    </span>
                </button>
            </div>
        </div>
    </div>

    <dialog id="tplImportDialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_import')) ?>"
              method="POST"
              enctype="multipart/form-data"
              class="space-y-4 p-5">
            <?= CsrfHelper::field() ?>
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Import Template (.docx / .json)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Membaca font, ukuran, margin, alignment, spasi, penomoran, dan tabel langsung dari XML asli Word.</p>
                </div>
                <button type="button" id="btnCloseTplImportModal" class="rounded-lg px-2 py-1 text-sm font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>
            <div class="space-y-3 text-xs">
                <label class="block space-y-1">
                    <span class="font-semibold">Berkas Word (.docx tanpa KOP) atau JSON (.json)</span>
                    <input type="file" name="import_file" accept=".json,.docx" required
                           class="w-full rounded-lg border border-slate-300 bg-white p-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:file:bg-slate-700 dark:file:text-slate-100">
                </label>
                <label class="block space-y-1">
                    <span class="font-semibold">Nama Dokumen (opsional, default dari nama berkas)</span>
                    <input type="text" name="nama_dokumen" maxlength="200" placeholder="<?= $isAdm ? 'Mis. Surat Perintah Siaga Khusus' : 'Mis. Surat Pesanan Khusus' ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                </label>

                <label class="block space-y-1">
                    <span class="font-semibold">Modul Template</span>
                    <?php if ($canPengadaan && $canAdministrasi): ?>
                        <select name="modul" id="tplImportModul" data-modal-picker="off"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <option value="administrasi" <?= $isAdm ? 'selected' : '' ?>>Administrasi / Template Surat Dinas</option>
                            <option value="pengadaan" <?= !$isAdm ? 'selected' : '' ?>>Pengadaan Barang &amp; Jasa</option>
                        </select>
                    <?php else: ?>
                        <input type="hidden" name="modul" id="tplImportModul" value="<?= $e($modul) ?>">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <?= $isAdm ? 'Administrasi / Template Surat Dinas' : 'Pengadaan Barang & Jasa' ?>
                        </div>
                    <?php endif; ?>
                </label>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="block space-y-1" id="tplImportKatWrap">
                        <span class="font-semibold" id="tplImportKatLabel"><?= $isAdm ? 'Jenis Surat Dinas' : 'Varian Kategori' ?></span>
                        <select name="kategori" id="tplImportKategori" data-modal-picker="off"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <?php foreach ($kategoriLabels as $kKey => $kLbl): ?>
                                <option value="<?= $e($kKey) ?>"><?= $e($kLbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="block space-y-1 <?= $isAdm ? 'hidden' : '' ?>" id="tplImportFaseWrap">
                        <span class="font-semibold">Fase Pengadaan</span>
                        <select name="fase" id="tplImportFase" data-modal-picker="off"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <?php foreach ($faseOptions as $fOpt): ?>
                                <option value="<?= $e($fOpt) ?>"><?= $e($fOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <div class="flex flex-wrap gap-4 pt-1">
                    <label class="inline-flex cursor-pointer items-center gap-2 font-semibold">
                        <input type="checkbox" name="use_kop" value="1" <?= $isAdm ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300">
                        <span>Sertakan KOP Resmi Basarnas E-SAR</span>
                    </label>
                    <label class="inline-flex cursor-pointer items-center gap-2 font-semibold">
                        <input type="checkbox" name="is_numbered" value="1" <?= $isAdm ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300">
                        <span>Dokumen Bernomor Resmi</span>
                    </label>
                </div>
                <p class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[11px] text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200">
                    Hasil impor langsung terbuka di <strong>Editor Word-Canvas</strong> dengan penggaris, tombol Tab, batas kertas, dan saran <em>Deteksi AI</em>.
                </p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <button type="button" id="btnCancelTplImportModal" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="btn-role text-xs">Import &amp; Buka di Canvas</button>
            </div>
        </form>
    </dialog>
    <script>
    (function () {
      var dlg = document.getElementById('tplImportDialog');
      var openBtn = document.getElementById('btnOpenTplImportModal');
      var closeBtn = document.getElementById('btnCloseTplImportModal');
      var cancelBtn = document.getElementById('btnCancelTplImportModal');
      var modulEl = document.getElementById('tplImportModul');
      var katSel = document.getElementById('tplImportKategori');
      var katLabel = document.getElementById('tplImportKatLabel');
      var faseWrap = document.getElementById('tplImportFaseWrap');
      var katPengadaan = <?= $katPengadaanJson ?: '{}' ?>;
      var katAdm = <?= $katAdmJson ?: '{}' ?>;

      function syncModulFields() {
        if (!modulEl || !katSel) return;
        var isAdmMode = modulEl.value === 'administrasi';
        var map = isAdmMode ? katAdm : katPengadaan;
        if (katLabel) katLabel.textContent = isAdmMode ? 'Jenis Surat Dinas' : 'Varian Kategori';
        if (faseWrap) faseWrap.classList.toggle('hidden', isAdmMode);
        katSel.replaceChildren();
        Object.keys(map).forEach(function (k) {
          var opt = document.createElement('option');
          opt.value = k;
          opt.textContent = map[k];
          katSel.appendChild(opt);
        });
      }
      if (modulEl && modulEl.tagName === 'SELECT') {
        modulEl.addEventListener('change', syncModulFields);
      }

      if (!dlg || !openBtn) return;
      openBtn.addEventListener('click', function () {
        syncModulFields();
        if (typeof dlg.showModal === 'function') { dlg.showModal(); } else { dlg.setAttribute('open', 'open'); }
      });
      [closeBtn, cancelBtn].forEach(function (b) {
        if (b) b.addEventListener('click', function () {
          if (typeof dlg.close === 'function') { dlg.close(); } else { dlg.removeAttribute('open'); }
        });
      });
      dlg.addEventListener('click', function (ev) {
        if (ev.target === dlg && typeof dlg.close === 'function') dlg.close();
      });
    })();
    </script>

    <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Template</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['total'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Jenis Dokumen</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['kode_unik'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Bernomor</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($stats['bernomor'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Dimodifikasi</div>
            <div class="mt-0.5 font-mono text-lg font-bold text-amber-700 tabular-nums dark:text-amber-400"><?= (int) ($stats['customized'] ?? 0) ?></div>
        </div>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>
