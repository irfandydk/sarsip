<?php
declare(strict_types=1);

$rawTab = (string) ($activeTab ?? 'identitas');
$activeTab = in_array($rawTab, ['identitas', 'keuangan', 'arsip'], true) ? $rawTab : 'identitas';
$isTabKeuangan = ($activeTab === 'keuangan');
$isTabArsip = ($activeTab === 'arsip');
$signatoryMap = is_array($signatoryMap ?? null) ? $signatoryMap : [];
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo&v=' . time());
$selectedPpk = (int) ($settings['id_pejabat_ppk'] ?? 0);
$selectedBendahara = (int) ($settings['id_pejabat_bendahara'] ?? 0);
$formatSignatoryText = static function (?int $pegId) use ($signatoryMap): string {
    if ($pegId === null || $pegId <= 0 || !isset($signatoryMap[$pegId])) {
        return '';
    }
    $p = $signatoryMap[$pegId];
    $parts = [(string) ($p['nama_lengkap'] ?? '-')];
    if (!empty($p['nip'])) {
        $parts[] = 'NIP ' . (string) $p['nip'];
    }
    if (!empty($p['jabatan'])) {
        $parts[] = (string) $p['jabatan'];
    }
    return implode(' • ', $parts);
};
?>
<div class="mx-auto max-w-5xl space-y-6">
    <!-- Tab Navigation -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 dark:border-slate-800" role="tablist">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan&tab=identitas')) ?>"
           role="tab"
           aria-selected="<?= $activeTab === 'identitas' ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition <?= $activeTab === 'identitas' ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
            Identitas &amp; Logo/Kop
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan&tab=keuangan')) ?>"
           role="tab"
           aria-selected="<?= $isTabKeuangan ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition <?= $isTabKeuangan ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
            Keuangan, DIPA &amp; Penomoran
        </a>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengaturan&tab=arsip')) ?>"
           role="tab"
           aria-selected="<?= $isTabArsip ? 'true' : 'false' ?>"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition <?= $isTabArsip ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
            Arsip, Penandatangan &amp; ASKI
        </a>
    </div>

    <?php if ($activeTab === 'identitas'): ?>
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

                <!-- Asisten AI Template (Opsional) -->
                <div class="border-t border-slate-100 pt-5 dark:border-slate-800">
                    <?php
                    $aiKeySource = (string) ($aiKeySource ?? 'none');
                    $aiKeyHint = (string) ($aiKeyHint ?? '');
                    $aiModels = is_array($aiModels ?? null) ? $aiModels : (class_exists('AiProviderService') ? AiProviderService::GEMINI_MODELS : ['gemini-3.8-flash' => 'Gemini 3.8 Flash']);
                    $aiModelCurrent = (string) ($aiModelCurrent ?? (class_exists('AiProviderService') ? AiProviderService::DEFAULT_GEMINI_MODEL : 'gemini-3.8-flash'));
                    ?>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Asisten AI Template Dokumen (Opsional)</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Hanya dipakai untuk tombol <em>Deteksi Variabel AI</em> saat impor dokumen. Format font, margin, alignment, dan spasi tetap dibaca langsung dari berkas Word (.docx) secara offline.</p>
                        </div>
                        <?php if ($aiKeySource === 'settings'): ?>
                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif &bull; <?= SecurityHelper::e($aiKeyHint) ?></span>
                        <?php elseif ($aiKeySource === 'env'): ?>
                            <span class="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-sky-700 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300">Aktif dari .env &bull; <?= SecurityHelper::e($aiKeyHint) ?></span>
                        <?php else: ?>
                            <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Belum diatur (Mode Offline)</span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="s_gemini_key" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Gemini API Key Baru (Terenkripsi AES-256-GCM)</label>
                            <input type="password" id="s_gemini_key" name="gemini_api_key" autocomplete="new-password"
                                   placeholder="<?= $aiKeySource === 'settings' ? 'Biarkan kosong untuk tetap memakai key tersimpan' : 'Masukkan API Key Gemini (opsional)' ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <?php if ($aiKeySource === 'settings'): ?>
                                <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] font-medium text-rose-700 dark:text-rose-300">
                                    <input type="checkbox" name="clear_gemini_api_key" value="1" class="h-3.5 w-3.5 rounded border-slate-300">
                                    Hapus API Key tersimpan
                                </label>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="s_gemini_model" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Model Gemini</label>
                            <select id="s_gemini_model" name="gemini_model"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <?php foreach ($aiModels as $mKey => $mLabel): ?>
                                    <option value="<?= SecurityHelper::e((string) $mKey) ?>" <?= $aiModelCurrent === $mKey ? 'selected' : '' ?>>
                                        <?= SecurityHelper::e((string) $mLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Identitas &amp; Logo/Kop</button>
                </div>
            </form>
        </section>
    <?php elseif ($isTabKeuangan): ?>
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

                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3 dark:border-slate-800">
                    <div>
                        <label for="s_spd_prefix" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Prefix Nomor SPD</label>
                        <input type="text" id="s_spd_prefix" name="spd_kode_prefix" required
                               value="<?= SecurityHelper::e((string) ($settings['spd_kode_prefix'] ?? 'SPD')) ?>"
                               placeholder="SPD"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_spd_klas" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi SPD <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" id="s_spd_klas" name="spd_kode_klas"
                               value="<?= SecurityHelper::e((string) ($settings['spd_kode_klas'] ?? 'KU.01.03')) ?>"
                               placeholder="KU.01.03"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_spd_start" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Urut Awal SPD</label>
                        <input type="number" id="s_spd_start" name="spd_start_urut" min="1" required
                               value="<?= (int) ($settings['spd_start_urut'] ?? 1) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Pengaturan Keuangan &amp; DIPA</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <?php
        $sigMenyetujuiId = $settings['arsip_ttd_menyetujui_pegawai_id'] ?? null;
        $sigPetugasId = $settings['arsip_ttd_petugas_pegawai_id'] ?? null;
        $sigMengetahuiId = $settings['arsip_ttd_mengetahui_pegawai_id'] ?? null;

        $sigMenyetujuiText = $formatSignatoryText($sigMenyetujuiId);
        $sigPetugasText = $formatSignatoryText($sigPetugasId);
        $sigMengetahuiText = $formatSignatoryText($sigMengetahuiId);

        $fallbackPimpinanNama = trim((string) ($settings['nama_pimpinan'] ?? ''));
        $fallbackPimpinanNip = trim((string) ($settings['nip_pimpinan'] ?? ''));
        $fallbackPimpinanLabel = $fallbackPimpinanNama !== ''
            ? $fallbackPimpinanNama . ($fallbackPimpinanNip !== '' ? ' (NIP ' . $fallbackPimpinanNip . ')' : '')
            : 'Belum diisi di tab Identitas';
        ?>
        <!-- Tab 3: Profil Arsip, Penandatangan Default, & Data Umum ASKI -->
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Profil Arsip, Penandatangan Default &amp; Data Umum ASKI</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Pengaturan ini mengisi otomatis blok metadata Daftar Berkas, Daftar Isi Berkas, 3 penandatangan laporan, dan 15 butir sheet DATA UMUM ASKI Unit Pengolah.
            </p>

            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengaturan_update')) ?>"
                  method="POST"
                  class="mt-6 space-y-6">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="tab" value="arsip">

                <!-- 1. Profil Pencipta Arsip -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s_arsip_pencipta" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pencipta Arsip (K/L / Satker)</label>
                        <input type="text" id="s_arsip_pencipta" name="arsip_pencipta" maxlength="200"
                               value="<?= SecurityHelper::e((string) ($settings['arsip_pencipta'] ?? '')) ?>"
                               placeholder="TU Kantor Pencarian dan Pertolongan Kelas A Kendari"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="s_arsip_substansi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Substansi / Bidang</label>
                        <input type="text" id="s_arsip_substansi" name="arsip_substansi" maxlength="120"
                               value="<?= SecurityHelper::e((string) ($settings['arsip_substansi'] ?? '')) ?>"
                               placeholder="Administrasi"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <!-- 2. 3 Default Penandatangan -->
                <div class="space-y-4 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Penandatangan Default Daftar Berkas &amp; Daftar Isi Berkas</h3>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <!-- Menyetujui / Kasubag Umum -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <input type="hidden" name="arsip_ttd_menyetujui_pegawai_id" id="sig_menyetujui_id"
                                   value="<?= $sigMenyetujuiId !== null ? (int) $sigMenyetujuiId : '' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Menyetujui (Kasubag Umum)</div>
                                    <div id="sig_menyetujui_label" class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                        <?= $sigMenyetujuiText !== '' ? SecurityHelper::e($sigMenyetujuiText) : 'Belum dipilih' ?>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button"
                                            data-pick-signatory="menyetujui"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                        Pilih Pegawai
                                    </button>
                                    <button type="button"
                                            data-clear-signatory="menyetujui"
                                            class="<?= $sigMenyetujuiText !== '' ? '' : 'hidden ' ?>rounded-lg border border-rose-200 bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                        Kosongkan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Petugas Arsip -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <input type="hidden" name="arsip_ttd_petugas_pegawai_id" id="sig_petugas_id"
                                   value="<?= $sigPetugasId !== null ? (int) $sigPetugasId : '' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Petugas Arsip</div>
                                    <div id="sig_petugas_label" class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                        <?= $sigPetugasText !== '' ? SecurityHelper::e($sigPetugasText) : 'Belum dipilih' ?>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button"
                                            data-pick-signatory="petugas"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                        Pilih Pegawai
                                    </button>
                                    <button type="button"
                                            data-clear-signatory="petugas"
                                            class="<?= $sigPetugasText !== '' ? '' : 'hidden ' ?>rounded-lg border border-rose-200 bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                        Kosongkan
                                    </button>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label for="s_petugas_jabatan" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Label Jabatan Petugas pada TTD</label>
                                <input type="text" id="s_petugas_jabatan" name="arsip_ttd_petugas_jabatan" maxlength="120"
                                       value="<?= SecurityHelper::e((string) ($settings['arsip_ttd_petugas_jabatan'] ?? 'Pengelola Arsip')) ?>"
                                       placeholder="Pengelola Arsip"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <!-- Mengetahui / Kepala Kantor -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:col-span-2 dark:border-slate-800 dark:bg-slate-800/40">
                            <input type="hidden" name="arsip_ttd_mengetahui_pegawai_id" id="sig_mengetahui_id"
                                   value="<?= $sigMengetahuiId !== null ? (int) $sigMengetahuiId : '' ?>">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Mengetahui (Kepala Kantor)</div>
                                    <div id="sig_mengetahui_label"
                                         data-fallback-text="Menggunakan fallback Data Pimpinan: <?= SecurityHelper::e($fallbackPimpinanLabel) ?>"
                                         class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                        <?= $sigMengetahuiText !== '' ? SecurityHelper::e($sigMengetahuiText) : ('Menggunakan fallback Data Pimpinan: ' . SecurityHelper::e($fallbackPimpinanLabel)) ?>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Bila dikosongkan, cetakan otomatis memakai field <span class="font-mono">nama_pimpinan</span> &amp; <span class="font-mono">nip_pimpinan</span> dari tab Identitas.
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button"
                                            data-pick-signatory="mengetahui"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                        Pilih Pegawai
                                    </button>
                                    <button type="button"
                                            data-clear-signatory="mengetahui"
                                            class="<?= $sigMengetahuiText !== '' ? '' : 'hidden ' ?>rounded-lg border border-rose-200 bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                        Kosongkan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Metadata Data Umum ASKI -->
                <div class="space-y-4 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Data Umum ASKI Unit Pengolah</h3>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                        <div>
                            <label for="s_aski_arsiparis" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Arsiparis</label>
                            <input type="number" id="s_aski_arsiparis" name="aski_jumlah_arsiparis" min="0" max="65535"
                                   value="<?= (int) ($settings['aski_jumlah_arsiparis'] ?? 0) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_aski_pengelola" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Pengelola Arsip</label>
                            <input type="number" id="s_aski_pengelola" name="aski_jumlah_pengelola" min="0" max="65535"
                                   value="<?= (int) ($settings['aski_jumlah_pengelola'] ?? 0) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_aski_narahubung" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Narahubung ASKI</label>
                            <input type="text" id="s_aski_narahubung" name="aski_narahubung_nama" maxlength="150"
                                   value="<?= SecurityHelper::e((string) ($settings['aski_narahubung_nama'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_aski_hp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor HP Narahubung</label>
                            <input type="text" id="s_aski_hp" name="aski_narahubung_hp" maxlength="40"
                                   value="<?= SecurityHelper::e((string) ($settings['aski_narahubung_hp'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="s_aski_vital" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Arsip Vital (Butir 13)</label>
                            <textarea id="s_aski_vital" name="aski_arsip_vital_ket" rows="3"
                                      placeholder="Catatan kategori arsip vital unit pengolah..."
                                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['aski_arsip_vital_ket'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label for="s_aski_terjaga" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Arsip Terjaga (Butir 14)</label>
                            <textarea id="s_aski_terjaga" name="aski_arsip_terjaga_ket" rows="3"
                                      placeholder="-"
                                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['aski_arsip_terjaga_ket'] ?? '-')) ?></textarea>
                        </div>
                        <div>
                            <label for="s_aski_khas" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Naskah Dinas Khas (Butir 15)</label>
                            <textarea id="s_aski_khas" name="aski_naskah_khas_ket" rows="3"
                                      placeholder="Mis. Berita Acara Operasi SAR, Surat Perintah Siaga..."
                                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['aski_naskah_khas_ket'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Profil Arsip &amp; ASKI</button>
                </div>
            </form>
        </section>

        <!-- Modal Pencarian Pegawai untuk 3 Penandatangan Default (API pegawai_search_arsip) -->
        <dialog id="pengaturan-pegawai-picker"
                data-pegawai-api="<?= SecurityHelper::e(AppUrlHelper::url('?api=pegawai_search_arsip')) ?>"
                class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <div class="flex max-h-[82vh] flex-col">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h3 id="pengaturan-picker-title" class="text-sm font-bold text-slate-900 dark:text-white">Pilih Pegawai Penandatangan</h3>
                    <button type="button" data-dialog-close aria-label="Tutup pencarian"
                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <input type="search" id="pengaturan-picker-search" placeholder="Cari nama, NIP, jabatan, atau unit kerja..."
                           class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    <button type="button" id="pengaturan-picker-go" class="btn-role px-3 py-2 text-xs">Cari</button>
                </div>
                <div id="pengaturan-picker-list" class="min-h-[200px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
                <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <span id="pengaturan-picker-info" class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"></span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="pengaturan-picker-prev"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Sebelumnya
                        </button>
                        <span id="pengaturan-picker-page" class="px-1 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-300">1 / 1</span>
                        <button type="button" id="pengaturan-picker-next"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </dialog>

        <script>
        (function () {
            const dlg = document.getElementById('pengaturan-pegawai-picker');
            if (!dlg) return;
            const apiUrl = dlg.getAttribute('data-pegawai-api') || '';
            const titleEl = document.getElementById('pengaturan-picker-title');
            const searchEl = document.getElementById('pengaturan-picker-search');
            const listEl = document.getElementById('pengaturan-picker-list');
            const infoEl = document.getElementById('pengaturan-picker-info');
            const pageEl = document.getElementById('pengaturan-picker-page');
            const prevBtn = document.getElementById('pengaturan-picker-prev');
            const nextBtn = document.getElementById('pengaturan-picker-next');
            const goBtn = document.getElementById('pengaturan-picker-go');

            const targets = {
                menyetujui: {
                    title: 'Pilih Penandatangan Menyetujui (Kasubag Umum)',
                    input: document.getElementById('sig_menyetujui_id'),
                    label: document.getElementById('sig_menyetujui_label'),
                    clearBtn: document.querySelector('[data-clear-signatory="menyetujui"]'),
                    emptyText: 'Belum dipilih'
                },
                petugas: {
                    title: 'Pilih Penandatangan Petugas Arsip',
                    input: document.getElementById('sig_petugas_id'),
                    label: document.getElementById('sig_petugas_label'),
                    clearBtn: document.querySelector('[data-clear-signatory="petugas"]'),
                    emptyText: 'Belum dipilih'
                },
                mengetahui: {
                    title: 'Pilih Penandatangan Mengetahui (Kepala Kantor)',
                    input: document.getElementById('sig_mengetahui_id'),
                    label: document.getElementById('sig_mengetahui_label'),
                    clearBtn: document.querySelector('[data-clear-signatory="mengetahui"]'),
                    emptyText: (document.getElementById('sig_mengetahui_label') && document.getElementById('sig_mengetahui_label').getAttribute('data-fallback-text')) || 'Belum dipilih'
                }
            };

            let activeTargetKey = '';
            let currentPage = 1;
            let totalPages = 1;
            let timer = null;

            function makeEl(tag, cls, text) {
                const el = document.createElement(tag);
                if (cls) el.className = cls;
                if (text !== undefined && text !== null) el.textContent = String(text);
                return el;
            }

            function renderMsg(msg) {
                listEl.replaceChildren(
                    makeEl('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', msg)
                );
            }

            function loadPage(page) {
                if (!apiUrl) return;
                currentPage = Math.max(1, page);
                const q = searchEl ? (searchEl.value || '').trim() : '';
                renderMsg('Memuat data pegawai...');
                const sep = apiUrl.indexOf('?') === -1 ? '?' : '&';
                const url = apiUrl + sep + new URLSearchParams({ q: q, page: String(currentPage), per_page: '10' }).toString();
                const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;

                fetcher(url, { method: 'GET' })
                    .then(function (resp) {
                        if (!resp.ok) throw new Error('Gagal memuat data pegawai (HTTP ' + resp.status + ').');
                        return resp.json();
                    })
                    .then(function (data) {
                        const items = Array.isArray(data && data.items) ? data.items : [];
                        const total = Number((data && data.total) || 0);
                        totalPages = Math.max(1, Number((data && data.total_pages) || 1));
                        currentPage = Math.min(currentPage, totalPages);
                        pageEl.textContent = currentPage + ' / ' + totalPages;
                        infoEl.textContent = 'Total ' + total + ' pegawai';
                        prevBtn.disabled = currentPage <= 1;
                        nextBtn.disabled = currentPage >= totalPages;

                        if (items.length === 0) {
                            renderMsg('Tidak ada pegawai yang cocok.');
                            return;
                        }

                        const frag = document.createDocumentFragment();
                        items.forEach(function (it) {
                            const btn = makeEl(
                                'button',
                                'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800'
                            );
                            btn.type = 'button';
                            const left = makeEl('div', 'min-w-0 flex-1');
                            left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
                            const meta = [];
                            if (it.nip) meta.push('NIP ' + it.nip);
                            if (it.pangkat_golongan) meta.push(it.pangkat_golongan);
                            if (it.jabatan) meta.push(it.jabatan);
                            if (it.unit_kerja) meta.push(it.unit_kerja);
                            left.appendChild(makeEl('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', meta.join(' • ') || '-'));
                            btn.appendChild(left);
                            btn.appendChild(makeEl('span', 'shrink-0 text-[11px] font-semibold text-role-primary', 'Pilih'));

                            btn.addEventListener('click', function () {
                                const tgt = targets[activeTargetKey];
                                if (tgt && tgt.input && tgt.label) {
                                    tgt.input.value = String(it.id_pegawai || '');
                                    const disp = [it.nama_lengkap || '-'];
                                    if (it.nip) disp.push('NIP ' + it.nip);
                                    if (it.jabatan) disp.push(it.jabatan);
                                    tgt.label.textContent = disp.join(' • ');
                                    if (tgt.clearBtn) tgt.clearBtn.classList.remove('hidden');
                                }
                                dlg.close();
                            });
                            frag.appendChild(btn);
                        });
                        listEl.replaceChildren(frag);
                    })
                    .catch(function (err) {
                        infoEl.textContent = '';
                        pageEl.textContent = '1 / 1';
                        prevBtn.disabled = true;
                        nextBtn.disabled = true;
                        renderMsg(err && err.message ? err.message : 'Gagal memuat data.');
                    });
            }

            document.querySelectorAll('[data-pick-signatory]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const key = btn.getAttribute('data-pick-signatory') || '';
                    if (!targets[key]) return;
                    activeTargetKey = key;
                    titleEl.textContent = targets[key].title;
                    if (searchEl) searchEl.value = '';
                    dlg.showModal();
                    loadPage(1);
                });
            });

            document.querySelectorAll('[data-clear-signatory]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const key = btn.getAttribute('data-clear-signatory') || '';
                    const tgt = targets[key];
                    if (!tgt) return;
                    if (tgt.input) tgt.input.value = '';
                    if (tgt.label) tgt.label.textContent = tgt.emptyText;
                    btn.classList.add('hidden');
                });
            });

            if (goBtn) goBtn.addEventListener('click', function () { loadPage(1); });
            if (searchEl) {
                searchEl.addEventListener('input', function () {
                    if (timer) clearTimeout(timer);
                    timer = setTimeout(function () { loadPage(1); }, 250);
                });
            }
            if (prevBtn) prevBtn.addEventListener('click', function () { if (currentPage > 1) loadPage(currentPage - 1); });
            if (nextBtn) nextBtn.addEventListener('click', function () { if (currentPage < totalPages) loadPage(currentPage + 1); });
            dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        })();
        </script>
    <?php endif; ?>
</div>
