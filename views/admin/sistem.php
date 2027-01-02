<?php
declare(strict_types=1);

$activeTab = in_array((string) ($activeTab ?? 'user'), SistemController::TABS, true)
    ? (string) $activeTab
    : 'user';

$tabs = [
    'user' => ['label' => 'Pengaturan User', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
    'instansi' => ['label' => 'Instansi & KOP', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
    'arsip' => ['label' => 'Arsip & ASKI', 'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'],
    'ai' => ['label' => 'Asisten AI', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
    'backup' => ['label' => 'Backup & Restore', 'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12'],
];

$signatoryMap = is_array($signatoryMap ?? null) ? $signatoryMap : [];
$logoUrl = AppUrlHelper::url('?action=file_view&scope=asset&type=logo&v=' . time());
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
<div class="mx-auto max-w-6xl space-y-6">
    <!-- Tab Navigation -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 dark:border-slate-800" role="tablist" aria-label="Menu Sistem">
        <?php foreach ($tabs as $tKey => $tMeta): ?>
            <?php $isActive = ($activeTab === $tKey); ?>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sistem&tab=' . $tKey)) ?>"
               role="tab"
               aria-selected="<?= $isActive ? 'true' : 'false' ?>"
               class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition sm:text-sm <?= $isActive ? 'btn-role' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' ?>">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="<?= SecurityHelper::e($tMeta['icon']) ?>"/>
                </svg>
                <span><?= SecurityHelper::e($tMeta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($activeTab === 'user'): ?>
        <?php require SARSIP_ROOT . '/views/admin/users.php'; ?>

    <?php elseif ($activeTab === 'instansi'): ?>
        <section class="surface-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Identitas Aplikasi, Instansi &amp; KOP Surat</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Data pimpinan diambil otomatis dari menu <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=data_pejabat')) ?>" class="font-semibold text-role-primary underline underline-offset-2">Master Data &rarr; Pejabat Satker</a> (KPA / Kepala Kantor aktif).
                    </p>
                </div>
            </div>

            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengaturan_update')) ?>"
                  method="POST"
                  enctype="multipart/form-data"
                  class="mt-6 space-y-6">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="tab" value="instansi">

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
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_unit" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Unit Kerja (Satker)</label>
                        <input type="text" id="s_unit" name="nama_unit_kerja"
                               value="<?= SecurityHelper::e((string) ($settings['nama_unit_kerja'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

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

                    <div class="sm:col-span-2">
                        <label for="s_alamat" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Instansi</label>
                        <textarea id="s_alamat" name="alamat_instansi" rows="2"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['alamat_instansi'] ?? '')) ?></textarea>
                    </div>

                    <div>
                        <label for="s_email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Email Instansi</label>
                        <input type="email" id="s_email" name="email_instansi"
                               value="<?= SecurityHelper::e((string) ($settings['email_instansi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>

                    <div>
                        <label for="s_telp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Telepon Instansi</label>
                        <input type="text" id="s_telp" name="telepon_instansi"
                               value="<?= SecurityHelper::e((string) ($settings['telepon_instansi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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
                            <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,image/jpeg,image/png,image/webp"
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
                                    require SARSIP_ROOT . '/views/components/kop_surat.php';
                                    ?>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Dibentuk murni dari logo &amp; teks resmi (sinkron dengan Word &amp; PDF).</p>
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
                    <button type="submit" class="btn-role">Simpan Instansi &amp; KOP</button>
                </div>
            </form>
        </section>

    <?php elseif ($activeTab === 'arsip'): ?>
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
            : 'Belum diatur pada Pejabat Satker';
        ?>
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Profil Arsip, Penandatangan Default &amp; Data Umum ASKI</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Pengaturan ini mengisi otomatis blok metadata Daftar Berkas, Daftar Isi Berkas, 3 penandatangan laporan, dan data umum ASKI.
            </p>

            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengaturan_update')) ?>"
                  method="POST"
                  class="mt-6 space-y-6">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="tab" value="arsip">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s_arsip_pencipta" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pencipta Arsip (K/L / Satker)</label>
                        <input type="text" id="s_arsip_pencipta" name="arsip_pencipta" maxlength="200"
                               value="<?= SecurityHelper::e((string) ($settings['arsip_pencipta'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="s_arsip_substansi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Substansi / Bidang</label>
                        <input type="text" id="s_arsip_substansi" name="arsip_substansi" maxlength="120"
                               value="<?= SecurityHelper::e((string) ($settings['arsip_substansi'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div class="space-y-4 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Penandatangan Default Daftar Berkas &amp; Daftar Isi Berkas</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <input type="hidden" name="arsip_ttd_menyetujui_pegawai_id" id="sig_menyetujui_id" value="<?= $sigMenyetujuiId !== null ? (int) $sigMenyetujuiId : '' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Menyetujui (Kasubag Umum)</div>
                                    <div id="sig_menyetujui_label" class="mt-1 text-xs text-slate-600 dark:text-slate-300"><?= $sigMenyetujuiText !== '' ? SecurityHelper::e($sigMenyetujuiText) : 'Belum dipilih' ?></div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button" data-pick-signatory="menyetujui" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Pilih Pegawai</button>
                                    <button type="button" data-clear-signatory="menyetujui" class="<?= $sigMenyetujuiText !== '' ? '' : 'hidden ' ?>rounded-lg border border-rose-200 bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">Kosongkan</button>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <input type="hidden" name="arsip_ttd_petugas_pegawai_id" id="sig_petugas_id" value="<?= $sigPetugasId !== null ? (int) $sigPetugasId : '' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Petugas Arsip</div>
                                    <div id="sig_petugas_label" class="mt-1 text-xs text-slate-600 dark:text-slate-300"><?= $sigPetugasText !== '' ? SecurityHelper::e($sigPetugasText) : 'Belum dipilih' ?></div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button" data-pick-signatory="petugas" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Pilih Pegawai</button>
                                    <button type="button" data-clear-signatory="petugas" class="<?= $sigPetugasText !== '' ? '' : 'hidden ' ?>rounded-lg border border-rose-200 bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">Kosongkan</button>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label for="s_petugas_jabatan" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Label Jabatan Petugas pada TTD</label>
                                <input type="text" id="s_petugas_jabatan" name="arsip_ttd_petugas_jabatan" maxlength="120"
                                       value="<?= SecurityHelper::e((string) ($settings['arsip_ttd_petugas_jabatan'] ?? 'Pengelola Arsip')) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:col-span-2 dark:border-slate-800 dark:bg-slate-800/40">
                            <input type="hidden" name="arsip_ttd_mengetahui_pegawai_id" id="sig_mengetahui_id" value="<?= $sigMengetahuiId !== null ? (int) $sigMengetahuiId : '' ?>">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Mengetahui (Kepala Kantor)</div>
                                    <div id="sig_mengetahui_label" data-fallback-text="Fallback Pejabat Satker (KPA): <?= SecurityHelper::e($fallbackPimpinanLabel) ?>" class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                        <?= $sigMengetahuiText !== '' ? SecurityHelper::e($sigMengetahuiText) : ('Fallback Pejabat Satker (KPA): ' . SecurityHelper::e($fallbackPimpinanLabel)) ?>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Bila dikosongkan, otomatis mengambil pejabat KPA / Kepala Kantor aktif dari Master Pejabat Satker.</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button" data-pick-signatory="mengetahui" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Pilih Pegawai</button>
                                    <button type="button" data-clear-signatory="mengetahui" class="<?= $sigMengetahuiText !== '' ? '' : 'hidden ' ?>rounded-lg border border-rose-200 bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">Kosongkan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Data Umum ASKI Unit Pengolah</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                        <div>
                            <label for="s_aski_arsiparis" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Arsiparis</label>
                            <input type="number" id="s_aski_arsiparis" name="aski_jumlah_arsiparis" min="0" max="65535"
                                   value="<?= (int) ($settings['aski_jumlah_arsiparis'] ?? 0) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_aski_pengelola" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Pengelola Arsip</label>
                            <input type="number" id="s_aski_pengelola" name="aski_jumlah_pengelola" min="0" max="65535"
                                   value="<?= (int) ($settings['aski_jumlah_pengelola'] ?? 0) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_aski_narahubung" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Narahubung ASKI</label>
                            <input type="text" id="s_aski_narahubung" name="aski_narahubung_nama" maxlength="150"
                                   value="<?= SecurityHelper::e((string) ($settings['aski_narahubung_nama'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="s_aski_hp" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor HP Narahubung</label>
                            <input type="text" id="s_aski_hp" name="aski_narahubung_hp" maxlength="40"
                                   value="<?= SecurityHelper::e((string) ($settings['aski_narahubung_hp'] ?? '')) ?>"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="s_aski_vital" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Arsip Vital (Butir 13)</label>
                            <textarea id="s_aski_vital" name="aski_arsip_vital_ket" rows="3" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['aski_arsip_vital_ket'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label for="s_aski_terjaga" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Arsip Terjaga (Butir 14)</label>
                            <textarea id="s_aski_terjaga" name="aski_arsip_terjaga_ket" rows="3" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['aski_arsip_terjaga_ket'] ?? '-')) ?></textarea>
                        </div>
                        <div>
                            <label for="s_aski_khas" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Naskah Dinas Khas (Butir 15)</label>
                            <textarea id="s_aski_khas" name="aski_naskah_khas_ket" rows="3" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($settings['aski_naskah_khas_ket'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Profil Arsip &amp; ASKI</button>
                </div>
            </form>
        </section>

        <dialog id="pengaturan-pegawai-picker"
                data-pegawai-api="<?= SecurityHelper::e(AppUrlHelper::url('?api=pegawai_search_arsip')) ?>"
                class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <div class="flex max-h-[82vh] flex-col">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                    <h3 id="pengaturan-picker-title" class="text-sm font-bold text-slate-900 dark:text-white">Pilih Pegawai Penandatangan</h3>
                    <button type="button" data-dialog-close aria-label="Tutup pencarian" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <input type="search" id="pengaturan-picker-search" placeholder="Cari nama, NIP, jabatan, atau unit kerja..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    <button type="button" id="pengaturan-picker-go" class="btn-role px-3 py-2 text-xs">Cari</button>
                </div>
                <div id="pengaturan-picker-list" class="min-h-[200px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
                <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                    <span id="pengaturan-picker-info" class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"></span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="pengaturan-picker-prev" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Sebelumnya</button>
                        <span id="pengaturan-picker-page" class="px-1 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-300">1 / 1</span>
                        <button type="button" id="pengaturan-picker-next" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Berikutnya</button>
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
                menyetujui: { title: 'Pilih Penandatangan Menyetujui (Kasubag Umum)', input: document.getElementById('sig_menyetujui_id'), label: document.getElementById('sig_menyetujui_label'), clearBtn: document.querySelector('[data-clear-signatory="menyetujui"]'), emptyText: 'Belum dipilih' },
                petugas: { title: 'Pilih Penandatangan Petugas Arsip', input: document.getElementById('sig_petugas_id'), label: document.getElementById('sig_petugas_label'), clearBtn: document.querySelector('[data-clear-signatory="petugas"]'), emptyText: 'Belum dipilih' },
                mengetahui: { title: 'Pilih Penandatangan Mengetahui (Kepala Kantor)', input: document.getElementById('sig_mengetahui_id'), label: document.getElementById('sig_mengetahui_label'), clearBtn: document.querySelector('[data-clear-signatory="mengetahui"]'), emptyText: (document.getElementById('sig_mengetahui_label') && document.getElementById('sig_mengetahui_label').getAttribute('data-fallback-text')) || 'Belum dipilih' }
            };
            let activeTargetKey = '', currentPage = 1, totalPages = 1, timer = null;
            function makeEl(tag, cls, text) {
                const el = document.createElement(tag);
                if (cls) el.className = cls;
                if (text !== undefined && text !== null) el.textContent = String(text);
                return el;
            }
            function renderMsg(msg) {
                listEl.replaceChildren(makeEl('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', msg));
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
                    .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .then(function (data) {
                        const items = Array.isArray(data && data.items) ? data.items : [];
                        const total = Number((data && data.total) || 0);
                        totalPages = Math.max(1, Number((data && data.total_pages) || 1));
                        currentPage = Math.min(currentPage, totalPages);
                        pageEl.textContent = currentPage + ' / ' + totalPages;
                        infoEl.textContent = 'Total ' + total + ' pegawai';
                        prevBtn.disabled = currentPage <= 1;
                        nextBtn.disabled = currentPage >= totalPages;
                        if (items.length === 0) { renderMsg('Tidak ada pegawai yang cocok.'); return; }
                        const frag = document.createDocumentFragment();
                        items.forEach(function (it) {
                            const btn = makeEl('button', 'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800');
                            btn.type = 'button';
                            const left = makeEl('div', 'min-w-0 flex-1');
                            left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
                            const meta = [];
                            if (it.nip) meta.push('NIP ' + it.nip);
                            if (it.pangkat_golongan) meta.push(it.pangkat_golongan);
                            if (it.jabatan) meta.push(it.jabatan);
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
                    .catch(function (err) { renderMsg(err && err.message ? err.message : 'Gagal memuat data.'); });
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
            if (searchEl) searchEl.addEventListener('input', function () { if (timer) clearTimeout(timer); timer = setTimeout(function () { loadPage(1); }, 250); });
            if (prevBtn) prevBtn.addEventListener('click', function () { if (currentPage > 1) loadPage(currentPage - 1); });
            if (nextBtn) nextBtn.addEventListener('click', function () { if (currentPage < totalPages) loadPage(currentPage + 1); });
            dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        })();
        </script>

    <?php elseif ($activeTab === 'ai'): ?>
        <?php
        $aiActive = (string) ($aiActiveProvider ?? 'gemini');
        $gSrc = (string) ($geminiKeySource ?? 'none');
        $gHint = (string) ($geminiKeyHint ?? '');
        $gModels = is_array($geminiModels ?? null) ? $geminiModels : AiProviderService::GEMINI_MODELS;
        $gCurrent = (string) ($geminiModelCurrent ?? AiProviderService::DEFAULT_GEMINI_MODEL);

        $dSrc = (string) ($deepseekKeySource ?? 'none');
        $dHint = (string) ($deepseekKeyHint ?? '');
        $dModels = is_array($deepseekModels ?? null) ? $deepseekModels : AiProviderService::DEEPSEEK_MODELS;
        $dCurrent = (string) ($deepseekModelCurrent ?? AiProviderService::DEFAULT_DEEPSEEK_MODEL);
        $testApiUrl = AppUrlHelper::url('?api=ai_test_connection');

        $renderStatusBadge = static function (string $src, string $hint): string {
            if ($src === 'settings') {
                return '<span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">Tersimpan &bull; ' . SecurityHelper::e($hint) . '</span>';
            }
            if ($src === 'env') {
                return '<span class="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-sky-700 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300">Dari .env &bull; ' . SecurityHelper::e($hint) . '</span>';
            }
            return '<span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Belum diatur</span>';
        };
        ?>
        <section class="surface-card p-6">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Pengaturan Multi-Provider AI</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Anda dapat menyimpan API Key Google Gemini dan DeepSeek sekaligus (terenkripsi AES-256-GCM). Provider aktif dipakai terlebih dahulu dan otomatis fallback ke provider lain yang tersedia bila kunci utama belum diisi.
                </p>
            </div>

            <?php if (!empty($aiUsingFallbackSecret)): ?>
                <div role="alert" class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                    <div class="font-bold">Peringatan Keamanan: <code>APP_SECRET</code> Belum Disetel di <code>.env</code></div>
                    <p class="mt-1 leading-relaxed">
                        Saat ini enkripsi API Key AI menggunakan kunci fallback sementara. Agar API Key tetap aman dan tidak hilang saat rotasi password database atau pemulihan backup lintas server, tambahkan <code>APP_SECRET</code> acak 64 karakter hex pada berkas <code>.env</code> (buat dengan <code>openssl rand -hex 32</code>), lalu simpan ulang API Key Anda.
                    </p>
                </div>
            <?php endif; ?>

            <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengaturan_update')) ?>"
                  method="POST"
                  class="mt-6 space-y-6">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="tab" value="ai">

                <!-- Provider Aktif -->
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <div class="mb-2 text-xs font-bold text-slate-800 dark:text-slate-200">Provider AI Utama (Aktif)</div>
                    <div class="flex flex-wrap gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <input type="radio" name="ai_active_provider" value="gemini" <?= $aiActive === 'gemini' ? 'checked' : '' ?> class="h-4 w-4 text-orange-600">
                            <span>Google Gemini</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <input type="radio" name="ai_active_provider" value="deepseek" <?= $aiActive === 'deepseek' ? 'checked' : '' ?> class="h-4 w-4 text-orange-600">
                            <span>DeepSeek</span>
                        </label>
                    </div>
                </div>

                <!-- 2 Provider Cards -->
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- Google Gemini -->
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900/60">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Google Gemini</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Interactions API &bull; structured JSON output</p>
                                </div>
                                <?= $renderStatusBadge($gSrc, $gHint) ?>
                            </div>

                            <div>
                                <label for="s_gemini_key" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">API Key Gemini</label>
                                <input type="password" id="s_gemini_key" name="gemini_api_key" autocomplete="new-password"
                                       placeholder="<?= $gSrc === 'settings' ? 'Kosongkan untuk mempertahankan key tersimpan' : 'AIza...' ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <?php if ($gSrc === 'settings'): ?>
                                    <label class="mt-1.5 inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-rose-700 dark:text-rose-300">
                                        <input type="checkbox" name="clear_gemini_api_key" value="1" class="h-3.5 w-3.5 rounded border-slate-300">
                                        Hapus API Key Gemini tersimpan
                                    </label>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="s_gemini_model" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Model Gemini</label>
                                <select id="s_gemini_model" name="gemini_model"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <?php foreach ($gModels as $mKey => $mLabel): ?>
                                        <option value="<?= SecurityHelper::e((string) $mKey) ?>" <?= $gCurrent === $mKey ? 'selected' : '' ?>>
                                            <?= SecurityHelper::e((string) $mLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <span id="ai-status-gemini" class="text-[11px] text-slate-500 dark:text-slate-400"></span>
                            <button type="button"
                                    data-test-ai="gemini"
                                    data-key-input="s_gemini_key"
                                    data-model-input="s_gemini_model"
                                    data-status-el="ai-status-gemini"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                Tes Koneksi Gemini
                            </button>
                        </div>
                    </div>

                    <!-- DeepSeek -->
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900/60">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">DeepSeek</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Chat Completions API &bull; json_object mode</p>
                                </div>
                                <?= $renderStatusBadge($dSrc, $dHint) ?>
                            </div>

                            <div>
                                <label for="s_deepseek_key" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">API Key DeepSeek</label>
                                <input type="password" id="s_deepseek_key" name="deepseek_api_key" autocomplete="new-password"
                                       placeholder="<?= $dSrc === 'settings' ? 'Kosongkan untuk mempertahankan key tersimpan' : 'sk-...' ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <?php if ($dSrc === 'settings'): ?>
                                    <label class="mt-1.5 inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-rose-700 dark:text-rose-300">
                                        <input type="checkbox" name="clear_deepseek_api_key" value="1" class="h-3.5 w-3.5 rounded border-slate-300">
                                        Hapus API Key DeepSeek tersimpan
                                    </label>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="s_deepseek_model" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Model DeepSeek</label>
                                <select id="s_deepseek_model" name="deepseek_model"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <?php foreach ($dModels as $mKey => $mLabel): ?>
                                        <option value="<?= SecurityHelper::e((string) $mKey) ?>" <?= $dCurrent === $mKey ? 'selected' : '' ?>>
                                            <?= SecurityHelper::e((string) $mLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <span id="ai-status-deepseek" class="text-[11px] text-slate-500 dark:text-slate-400"></span>
                            <button type="button"
                                    data-test-ai="deepseek"
                                    data-key-input="s_deepseek_key"
                                    data-model-input="s_deepseek_model"
                                    data-status-el="ai-status-deepseek"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                Tes Koneksi DeepSeek
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="submit" class="btn-role">Simpan Pengaturan AI</button>
                </div>
            </form>
        </section>

        <script>
        (function () {
            const testUrl = <?= json_encode($testApiUrl, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
            document.querySelectorAll('[data-test-ai]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const provider = btn.getAttribute('data-test-ai') || '';
                    const keyEl = document.getElementById(btn.getAttribute('data-key-input') || '');
                    const modelEl = document.getElementById(btn.getAttribute('data-model-input') || '');
                    const statusEl = document.getElementById(btn.getAttribute('data-status-el') || '');
                    const origText = btn.textContent;

                    btn.disabled = true;
                    btn.textContent = 'Menguji...';
                    if (statusEl) {
                        statusEl.className = 'text-[11px] text-slate-500 dark:text-slate-400';
                        statusEl.textContent = 'Menghubungi layanan...';
                    }

                    window.apiFetch(testUrl, {
                        method: 'POST',
                        body: {
                            provider: provider,
                            api_key: keyEl ? keyEl.value.trim() : '',
                            model: modelEl ? modelEl.value : ''
                        }
                    })
                    .then(function (resp) {
                        return resp.text().then(function (raw) {
                            let data = null;
                            try {
                                data = raw ? JSON.parse(raw) : {};
                            } catch (e) {
                                const snippet = String(raw || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140);
                                return {
                                    ok: false,
                                    data: {
                                        message: 'Respons server tidak valid (HTTP ' + resp.status + ')' + (snippet ? ': ' + snippet : '.')
                                    }
                                };
                            }
                            return { ok: resp.ok && data && data.ok, data: data || {} };
                        });
                    })
                    .then(function (res) {
                        const msg = res.data.message || (res.ok ? 'Koneksi berhasil.' : 'Koneksi gagal.');
                        if (statusEl) {
                            statusEl.className = res.ok
                                ? 'text-[11px] font-semibold text-emerald-700 dark:text-emerald-400'
                                : 'text-[11px] font-semibold text-rose-700 dark:text-rose-400';
                            statusEl.textContent = msg;
                        }
                        if (typeof window.showToast === 'function') {
                            window.showToast(msg, res.ok ? 'success' : 'error', res.ok ? 'Koneksi OK' : 'Koneksi Gagal');
                        }
                    })
                    .catch(function () {
                        const msg = 'Gagal menghubungi server aplikasi.';
                        if (statusEl) {
                            statusEl.className = 'text-[11px] font-semibold text-rose-700 dark:text-rose-400';
                            statusEl.textContent = msg;
                        }
                        if (typeof window.showToast === 'function') {
                            window.showToast(msg, 'error', 'Koneksi Gagal');
                        }
                    })
                    .finally(function () {
                        btn.disabled = false;
                        btn.textContent = origText;
                    });
                });
            });
        })();
        </script>

    <?php else: ?>
        <?php require SARSIP_ROOT . '/views/admin/backup_restore.php'; ?>
    <?php endif; ?>
</div>
