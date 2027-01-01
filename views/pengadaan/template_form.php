<?php
declare(strict_types=1);

$modul = (string) ($modul ?? 'pengadaan');
$isAdm = ($modul === 'administrasi');
$kategoriLabels = is_array($kategoriLabels ?? null) ? $kategoriLabels : [];
$administrasiKategoriLabels = is_array($administrasiKategoriLabels ?? null) ? $administrasiKategoriLabels : [];
$faseOptions = is_array($faseOptions ?? null) ? $faseOptions : [];
$canPengadaan = !empty($canPengadaan);
$canAdministrasi = !empty($canAdministrasi);
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$backHref = AppUrlHelper::url($isAdm ? '?page=administrasi_template' : '?page=pengadaan_template');
$katPengadaanJson = json_encode($kategoriLabels, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$katAdmJson = json_encode($administrasiKategoriLabels, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="mx-auto max-w-3xl space-y-4">
    <div class="surface-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white"><?= $isAdm ? 'Tambah Template Surat Dinas' : 'Tambah Template Dokumen Pengadaan' ?></h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Template baru disimpan sebagai <strong>template kustom</strong> dan dimulai dari kerangka blok yang langsung dapat disunting di Editor Word-Canvas.
                </p>
            </div>
            <a href="<?= $e($backHref) ?>" class="btn-secondary text-xs">Kembali ke Katalog</a>
        </div>

        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_store')) ?>" method="POST" class="mt-5 space-y-4">
            <?= CsrfHelper::field() ?>

            <div>
                <label for="tpl_modul" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Modul Template <span class="text-red-600 dark:text-red-400">*</span></label>
                <?php if ($canPengadaan && $canAdministrasi): ?>
                    <select id="tpl_modul" name="modul"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="administrasi" <?= $isAdm ? 'selected' : '' ?>>Administrasi / Template Surat Dinas</option>
                        <option value="pengadaan" <?= !$isAdm ? 'selected' : '' ?>>Pengadaan Barang &amp; Jasa</option>
                    </select>
                <?php else: ?>
                    <input type="hidden" id="tpl_modul" name="modul" value="<?= $e($modul) ?>">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <?= $isAdm ? 'Administrasi / Template Surat Dinas' : 'Pengadaan Barang & Jasa' ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="tpl_kode" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Dokumen <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input type="text" id="tpl_kode" name="kode_dokumen" required maxlength="20"
                           pattern="[A-Za-z0-9_]{2,20}" placeholder="<?= $isAdm ? 'SPRIN_KHUSUS' : 'SPK_C1' ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">2–20 karakter: huruf, angka, garis bawah.</p>
                </div>
                <div>
                    <label for="tpl_kategori" id="tpl_kategori_label" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300"><?= $isAdm ? 'Jenis Surat Dinas' : 'Varian Kategori' ?> <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="tpl_kategori" name="kategori" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (($isAdm ? $administrasiKategoriLabels : $kategoriLabels) as $kKey => $kLabel): ?>
                            <option value="<?= $e($kKey) ?>"><?= $e($kLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="tpl_urutan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Urutan Tampil</label>
                    <input type="number" id="tpl_urutan" name="urutan" step="0.5" min="0" max="999" value="99"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div>
                <label for="tpl_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Dokumen <span class="text-red-600 dark:text-red-400">*</span></label>
                <input type="text" id="tpl_nama" name="nama_dokumen" required maxlength="200"
                       placeholder="<?= $isAdm ? 'Contoh: Surat Perintah Siaga SAR Khusus' : 'Contoh: Surat Perintah Kerja (SPK) — Varian Khusus' ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div id="tpl_fase_wrap" class="<?= $isAdm ? 'hidden' : '' ?>">
                    <label for="tpl_fase" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Fase</label>
                    <select id="tpl_fase" name="fase"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($faseOptions as $f): ?>
                            <option value="<?= $e($f) ?>"><?= $e($f) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="tpl_orientation" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Orientasi</label>
                    <select id="tpl_orientation" name="orientation"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="portrait">Portrait</option>
                        <option value="landscape">Landscape</option>
                    </select>
                </div>
                <div class="space-y-2 pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                        <input type="checkbox" name="use_kop" value="1" checked class="h-4 w-4 rounded border-slate-300">
                        Gunakan KOP E-SAR
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                        <input type="checkbox" name="is_numbered" value="1" <?= $isAdm ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300">
                        Dokumen bernomor
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <a href="<?= $e($backHref) ?>" class="btn-secondary text-xs">Batal</a>
                <button type="submit" class="btn-role text-xs font-bold">Simpan &amp; Lanjut ke Editor</button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
  var modulEl = document.getElementById('tpl_modul');
  var katSel = document.getElementById('tpl_kategori');
  var katLabel = document.getElementById('tpl_kategori_label');
  var faseWrap = document.getElementById('tpl_fase_wrap');
  var katPengadaan = <?= $katPengadaanJson ?: '{}' ?>;
  var katAdm = <?= $katAdmJson ?: '{}' ?>;
  if (!modulEl || modulEl.tagName !== 'SELECT' || !katSel) return;
  modulEl.addEventListener('change', function () {
    var adm = modulEl.value === 'administrasi';
    var map = adm ? katAdm : katPengadaan;
    if (katLabel) katLabel.textContent = adm ? 'Jenis Surat Dinas *' : 'Varian Kategori *';
    if (faseWrap) faseWrap.classList.toggle('hidden', adm);
    katSel.replaceChildren();
    Object.keys(map).forEach(function (k) {
      var opt = document.createElement('option');
      opt.value = k;
      opt.textContent = map[k];
      katSel.appendChild(opt);
    });
  });
})();
</script>
