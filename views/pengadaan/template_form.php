<?php
declare(strict_types=1);

$kategoriLabels = is_array($kategoriLabels ?? null) ? $kategoriLabels : [];
$faseOptions = is_array($faseOptions ?? null) ? $faseOptions : [];
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
?>
<div class="mx-auto max-w-3xl space-y-4">
    <div class="surface-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Tambah Template Dokumen Pengadaan</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Template baru disimpan sebagai <strong>template kustom</strong> (tidak mengubah 44 template pabrik)
                    dan dimulai dari kerangka blok sederhana yang langsung dapat disunting di editor redaksi.
                </p>
            </div>
            <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template')) ?>" class="btn-secondary text-xs">Kembali ke Katalog</a>
        </div>

        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_store')) ?>" method="POST" class="mt-5 space-y-4">
            <?= CsrfHelper::field() ?>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="tpl_kode" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Dokumen <span class="text-red-600 dark:text-red-400">*</span></label>
                    <input type="text" id="tpl_kode" name="kode_dokumen" required maxlength="20"
                           pattern="[A-Za-z0-9_]{2,20}" placeholder="SPK_C1"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">2–20 karakter: huruf, angka, garis bawah.</p>
                </div>
                <div>
                    <label for="tpl_kategori" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Varian Kategori <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select id="tpl_kategori" name="kategori" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($kategoriLabels as $kKey => $kLabel): ?>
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
                       placeholder="Contoh: Surat Perintah Kerja (SPK) — Varian Khusus"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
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
                        <input type="checkbox" name="is_numbered" value="1" class="h-4 w-4 rounded border-slate-300">
                        Dokumen bernomor
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template')) ?>" class="btn-secondary text-xs">Batal</a>
                <button type="submit" class="btn-role text-xs font-bold">Simpan &amp; Lanjut ke Editor</button>
            </div>
        </form>
    </div>
</div>
