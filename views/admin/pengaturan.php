<?php
declare(strict_types=1);

$isTabKeuangan = ($activeTab === 'keuangan');
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo&v=' . time());
$kopUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=kop&v=' . time());
$selectedPpk = (int) ($settings['id_pejabat_ppk'] ?? 0);
$selectedBendahara = (int) ($settings['id_pejabat_bendahara'] ?? 0);
?>
<div class="mx-auto max-w-5xl space-y-6">
    <!-- Tab Navigation -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 dark:border-slate-800" role="tablist">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan&tab=identitas')) ?>"
           role="tab"
           aria-selected="<?= !$isTabKeuangan ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition <?= !$isTabKeuangan ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
            Identitas &amp; Logo/Kop
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan&tab=keuangan')) ?>"
           role="tab"
           aria-selected="<?= $isTabKeuangan ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition <?= $isTabKeuangan ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
            Keuangan, DIPA &amp; Penomoran
        </a>
    </div>

    <?php if (!$isTabKeuangan): ?>
        <!-- Tab 1: Identitas & Logo/Kop -->
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Identitas Aplikasi, Instansi &amp; Kop Surat</h2>

            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengaturan_update')) ?>"
                  method="POST"
                  enctype="multipart/form-data"
                  class="mt-6 space-y-6">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="tab" value="identitas">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="s_nama_app" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Aplikasi</label>
                        <input type="text" id="s_nama_app" name="nama_aplikasi" required
                               value="<?= SecurityHelper::e((string) ($settings['nama_aplikasi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_instansi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Instansi</label>
                        <input type="text" id="s_instansi" name="nama_instansi"
                               value="<?= SecurityHelper::e((string) ($settings['nama_instansi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_unit" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Unit Kerja (Satker)</label>
                        <input type="text" id="s_unit" name="nama_unit_kerja"
                               value="<?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="s_alamat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Instansi</label>
                        <textarea id="s_alamat" name="alamat_instansi" rows="2"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['alamat_instansi'] ?? '')) ?></textarea>
                    </div>

                    <div>
                        <label for="s_email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Email Instansi</label>
                        <input type="email" id="s_email" name="email_instansi"
                               value="<?= SecurityHelper::e((string) ($settings['email_instansi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_telp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Telepon Instansi</label>
                        <input type="text" id="s_telp" name="telepon_instansi"
                               value="<?= SecurityHelper::e((string) ($settings['telepon_instansi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <!-- Pimpinan -->
                <div class="border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h3 class="mb-3 text-sm font-bold text-slate-900 dark:text-white">Data Pimpinan Instansi</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="s_pimpinan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Pimpinan</label>
                            <input type="text" id="s_pimpinan" name="nama_pimpinan"
                                   value="<?= SecurityHelper::e((string) ($settings['nama_pimpinan'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_nip_pimp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">NIP Pimpinan</label>
                            <input type="text" id="s_nip_pimp" name="nip_pimpinan"
                                   value="<?= SecurityHelper::e((string) ($settings['nip_pimpinan'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_jab_pimp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jabatan Pimpinan</label>
                            <input type="text" id="s_jab_pimp" name="jabatan_pimpinan"
                                   value="<?= SecurityHelper::e((string) ($settings['jabatan_pimpinan'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </div>

                <!-- Logo & Pure Official KOP Surat -->
                <div class="space-y-6 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                        <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-200">Logo Instansi</div>
                            <div class="flex h-24 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white p-2 dark:border-slate-700 dark:bg-slate-900">
                                <?php if (!empty($hasLogo)): ?>
                                    <img src="<?= SecurityHelper::e($logoUrl) ?>" alt="Logo instansi" class="max-h-20 object-contain">
                                <?php else: ?>
                                    <span class="text-xs text-slate-400">Belum ada logo</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                   class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white text-xs text-slate-700 file:mr-3 file:border-0 file:bg-slate-200 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:file:bg-slate-700 dark:file:text-slate-200">
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Format PNG/JPG/WEBP, maks. 2 MB.</p>
                        </div>

                        <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:col-span-2 dark:border-slate-800 dark:bg-slate-800/40">
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-200">Pratinjau KOP Surat Resmi (Murni)</div>
                            <div class="overflow-x-auto rounded-lg border border-slate-300 bg-white p-4 text-black shadow-sm">
                                <div class="min-w-[600px]">
                                    <?php
                                    $kopData = $settings;
                                    $kopCacheBust = time();
                                    require (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . '/views/components/kop_surat.php';
                                    ?>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Dibentuk murni dari logo &amp; teks resmi di bawah ini (sinkron dengan Word &amp; PDF).</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="mb-3 text-xs font-bold text-slate-800 dark:text-slate-200">Teks &amp; Kontak KOP Surat Resmi</div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="s_kop_j1" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Baris 1 (11pt Bold)</label>
                                <input type="text" id="s_kop_j1" name="kop_judul_baris_1"
                                       value="<?= SecurityHelper::e((string) ($settings['kop_judul_baris_1'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_j2" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Baris 2 (14pt Bold)</label>
                                <input type="text" id="s_kop_j2" name="kop_judul_baris_2"
                                       value="<?= SecurityHelper::e((string) ($settings['kop_judul_baris_2'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_j3" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Baris 3 (14pt Bold)</label>
                                <input type="text" id="s_kop_j3" name="kop_judul_baris_3"
                                       value="<?= SecurityHelper::e((string) ($settings['kop_judul_baris_3'] ?? 'KENDARI')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_a1" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Baris 1</label>
                                <input type="text" id="s_kop_a1" name="kop_alamat_baris_1"
                                       value="<?= SecurityHelper::e((string) ($settings['kop_alamat_baris_1'] ?? 'Jl. Kapten Pierre Tendean No. 91')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_a2" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Baris 2</label>
                                <input type="text" id="s_kop_a2" name="kop_alamat_baris_2"
                                       value="<?= SecurityHelper::e((string) ($settings['kop_alamat_baris_2'] ?? 'Kec. Baruga Kota Kendari 93116')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_web" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Website Instansi</label>
                                <input type="text" id="s_kop_web" name="website_instansi"
                                       value="<?= SecurityHelper::e((string) ($settings['website_instansi'] ?? 'http://www.basarnas.go.id')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_fax" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Fax</label>
                                <input type="text" id="s_kop_fax" name="fax_instansi"
                                       value="<?= SecurityHelper::e((string) ($settings['fax_instansi'] ?? '(0401) 3196558')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_emg" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Emergency</label>
                                <input type="text" id="s_kop_emg" name="emergency_telp"
                                       value="<?= SecurityHelper::e((string) ($settings['emergency_telp'] ?? '115')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="s_kop_emg_fax" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Emergency Fax</label>
                                <input type="text" id="s_kop_emg_fax" name="emergency_fax"
                                       value="<?= SecurityHelper::e((string) ($settings['emergency_fax'] ?? '-')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Identitas &amp; Logo/Kop</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <!-- Tab 2: Keuangan, DIPA & Penomoran -->
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Pengaturan Keuangan, Satker, DIPA &amp; Penomoran</h2>

            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengaturan_update')) ?>"
                  method="POST"
                  class="mt-6 space-y-5">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="tab" value="keuangan">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="s_kode_unit" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Unit Pencipta</label>
                        <input type="text" id="s_kode_unit" name="kode_unit_pencipta" required
                               value="<?= SecurityHelper::e((string) ($settings['kode_unit_pencipta'] ?? 'SARKDI')) ?>"
                               placeholder="SARKDI"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_kota" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kota Instansi</label>
                        <input type="text" id="s_kota" name="kota_instansi" required
                               value="<?= SecurityHelper::e((string) ($settings['kota_instansi'] ?? 'Kendari')) ?>"
                               placeholder="Kendari"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_kode_satker" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Satuan Kerja (Satker)</label>
                        <input type="text" id="s_kode_satker" name="kode_satker"
                               value="<?= SecurityHelper::e((string) ($settings['kode_satker'] ?? '')) ?>"
                               placeholder="614816"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3 dark:border-slate-800">
                    <div>
                        <label for="s_tgl_dipa" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal DIPA</label>
                        <input type="date" id="s_tgl_dipa" name="tgl_dipa"
                               value="<?= SecurityHelper::e((string) ($settings['tgl_dipa'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="s_nomor_dipa" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor DIPA</label>
                        <input type="text" id="s_nomor_dipa" name="nomor_dipa"
                               value="<?= SecurityHelper::e((string) ($settings['nomor_dipa'] ?? '')) ?>"
                               placeholder="SP DIPA- 107.01.1.614816/2026"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-slate-800">
                    <div>
                        <label for="s_ppk" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Default Pejabat Pembuat Komitmen (PPK)</label>
                        <select id="s_ppk" name="id_pejabat_ppk"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">-- Belum Dipilih --</option>
                            <?php foreach ($pejabatList as $pj): ?>
                                <?php
                                $pjId = (int) ($pj['id_pejabat'] ?? 0);
                                $pjNama = (string) ($pj['nama_lengkap'] ?? '');
                                $pjJabAsli = trim((string) ($pj['jabatan'] ?? ''));
                                $pjJabKeu = trim((string) ($pj['jabatan_pengelola_keuangan'] ?? ''));
                                $pjDisplay = $pjJabKeu !== ''
                                    ? ($pjNama . ' — ' . $pjJabKeu . ($pjJabAsli !== '' ? ' (' . $pjJabAsli . ')' : ''))
                                    : ($pjNama . ($pjJabAsli !== '' ? ' — ' . $pjJabAsli : ''));
                                if (($pj['is_active'] ?? 'yes') !== 'yes') {
                                    $pjDisplay .= ' (Nonaktif)';
                                }
                                ?>
                                <option value="<?= $pjId ?>"
                                        <?= $pjJabKeu !== '' ? 'data-badge="' . SecurityHelper::e($pjJabKeu) . '"' : '' ?>
                                        data-sublabel="<?= SecurityHelper::e($pjJabAsli) ?>"
                                        <?= $selectedPpk === $pjId ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e($pjDisplay) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="s_bendahara" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Default Bendahara Pengeluaran</label>
                        <select id="s_bendahara" name="id_pejabat_bendahara"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option value="">-- Belum Dipilih --</option>
                            <?php foreach ($pejabatList as $pj): ?>
                                <?php
                                $pjId = (int) ($pj['id_pejabat'] ?? 0);
                                $pjNama = (string) ($pj['nama_lengkap'] ?? '');
                                $pjJabAsli = trim((string) ($pj['jabatan'] ?? ''));
                                $pjJabKeu = trim((string) ($pj['jabatan_pengelola_keuangan'] ?? ''));
                                $pjDisplay = $pjJabKeu !== ''
                                    ? ($pjNama . ' — ' . $pjJabKeu . ($pjJabAsli !== '' ? ' (' . $pjJabAsli . ')' : ''))
                                    : ($pjNama . ($pjJabAsli !== '' ? ' — ' . $pjJabAsli : ''));
                                if (($pj['is_active'] ?? 'yes') !== 'yes') {
                                    $pjDisplay .= ' (Nonaktif)';
                                }
                                ?>
                                <option value="<?= $pjId ?>"
                                        <?= $pjJabKeu !== '' ? 'data-badge="' . SecurityHelper::e($pjJabKeu) . '"' : '' ?>
                                        data-sublabel="<?= SecurityHelper::e($pjJabAsli) ?>"
                                        <?= $selectedBendahara === $pjId ? 'selected' : '' ?>>
                                    <?= SecurityHelper::e($pjDisplay) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-slate-800">
                    <div>
                        <label for="s_sptjm_klas" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi SPTJM</label>
                        <input type="text" id="s_sptjm_klas" name="sptjm_kode_klas" required
                               value="<?= SecurityHelper::e((string) ($settings['sptjm_kode_klas'] ?? 'KU.006')) ?>"
                               placeholder="KU.006"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_sptjm_start" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Urut Awal SPTJM</label>
                        <input type="number" id="s_sptjm_start" name="sptjm_start_urut" min="1" required
                               value="<?= (int) ($settings['sptjm_start_urut'] ?? 1) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Pengaturan Keuangan &amp; DIPA</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</div>
