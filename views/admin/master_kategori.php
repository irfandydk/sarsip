<?php
declare(strict_types=1);

$unitCode = isset($unitCode) && $unitCode !== '' ? (string) $unitCode : 'SARKDI';
$rawActiveTab = (string) ($activeTab ?? 'jenis');
$activeTab = in_array($rawActiveTab, ['jenis', 'klasifikasi', 'jra'], true) ? $rawActiveTab : 'jenis';
$jraList = is_array($jraList ?? null) ? $jraList : [];
$acuanJraList = is_array($acuanJraList ?? null) ? $acuanJraList : [];
$acuanKlasifikasiList = is_array($acuanKlasifikasiList ?? null) ? $acuanKlasifikasiList : [];
$jraGroupOptions = is_array($jraGroupOptions ?? null) ? $jraGroupOptions : [];
$referencedJraIds = is_array($referencedJraIds ?? null) ? $referencedJraIds : [];
$nowTz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
$nowDt = new DateTimeImmutable('now', $nowTz);
$currentYear = (int) $nowDt->format('Y');
$currentMonth = (int) $nowDt->format('n');
$currentMonthRom = DateHelper::bulanRomawi($currentMonth);

$jenisCount = count($jenisList);
$klasCount = count($klasifikasiList);
$jraCount = count($jraList);

ob_start();
foreach ($jenisList as $jns):
    $jId = (int) ($jns['id_jenis'] ?? 0);
    $jNama = (string) ($jns['nama_jenis'] ?? '');
    $jKode = (string) ($jns['kode_jenis'] ?? '');
    $jPola = (string) ($jns['pola_nomor'] ?? '');
    $jGrup = strtolower(trim((string) ($jns['grup'] ?? 'arsip')));
    if (!in_array($jGrup, ['arsip', 'pengadaan', 'nonaktif'], true)) {
        $jGrup = 'arsip';
    }
    $jButuhSifat = (int) ($jns['butuh_sifat'] ?? 0) === 1;
    $jButuhTujuan = (int) ($jns['butuh_tujuan'] ?? 0) === 1;
    $jActive = (int) ($jns['is_active'] ?? 1) === 1;
    $isSuratMasuk = NumberingHelper::isSuratMasuk($jNama);
    $isSystem = $jenisModel->isSystemType($jNama);
    $sample = $isSuratMasuk
        ? 'Input manual (eksternal)'
        : NumberingHelper::samplePreview($jPola, $jKode, $jButuhSifat, $unitCode, $currentYear, $currentMonth);
    $searchText = trim($jKode . ' ' . $jNama . ' ' . $jPola . ' ' . $sample);
    ?>
    <tr data-filter-status="<?= $jActive ? '1' : '0' ?>"
        data-filter-tipe="<?= $isSuratMasuk ? 'eksternal' : 'internal' ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <span class="inline-flex rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?= SecurityHelper::e($jKode) ?>
            </span>
        </td>
        <td>
            <div class="font-semibold text-slate-900 dark:text-white">
                <?= SecurityHelper::e($jNama) ?>
                <?php if ($jGrup === 'pengadaan'): ?>
                    <span class="ml-1.5 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">PBJ</span>
                <?php elseif ($jGrup === 'nonaktif'): ?>
                    <span class="ml-1.5 inline-flex rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Nonaktif Grup</span>
                <?php endif; ?>
                <?php if ($isSystem): ?>
                    <span class="ml-1.5 inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Sistem</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="font-mono text-xs text-slate-700 dark:text-slate-300">
            <?php if ($isSuratMasuk): ?>
                <span class="italic text-slate-400 dark:text-slate-500">Tanpa auto-generate (eksternal)</span>
            <?php else: ?>
                <?= SecurityHelper::e($jPola !== '' ? $jPola : '-') ?>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs font-medium text-role-soft-text tabular-nums">
            <?= SecurityHelper::e($sample) ?>
        </td>
        <td class="whitespace-nowrap">
            <div class="flex flex-wrap gap-1">
                <?php if ($jButuhSifat): ?>
                    <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Sifat</span>
                <?php endif; ?>
                <?php if ($jButuhTujuan): ?>
                    <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Tujuan</span>
                <?php endif; ?>
                <?php if (!$jButuhSifat && !$jButuhTujuan): ?>
                    <span class="text-xs text-slate-400">-</span>
                <?php endif; ?>
            </div>
        </td>
        <td class="whitespace-nowrap">
            <?php if ($jActive): ?>
                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-edit-jenis
                        data-id="<?= $jId ?>"
                        data-nama="<?= SecurityHelper::e($jNama) ?>"
                        data-kode="<?= SecurityHelper::e($jKode) ?>"
                        data-pola="<?= SecurityHelper::e($jPola) ?>"
                        data-grup="<?= SecurityHelper::e($jGrup) ?>"
                        data-butuh-sifat="<?= $jButuhSifat ? '1' : '0' ?>"
                        data-butuh-tujuan="<?= $jButuhTujuan ? '1' : '0' ?>"
                        data-active="<?= $jActive ? '1' : '0' ?>"
                        data-system="<?= $isSystem ? '1' : '0' ?>"
                        data-surat-masuk="<?= $isSuratMasuk ? '1' : '0' ?>"
                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Edit
                </button>
                <?php if (!$isSystem): ?>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_delete')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Hapus jenis naskah <?= SecurityHelper::e($jNama) ?>?"
                          data-confirm-title="Hapus Jenis Naskah"
                          data-confirm-ok="Ya, Hapus"
                          data-confirm-danger="1">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_jenis" value="<?= $jId ?>">
                        <button type="submit"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$jenisRowsHtml = (string) ob_get_clean();

ob_start();
foreach ($klasifikasiList as $kl):
    $kId = (int) ($kl['id_klasifikasi'] ?? 0);
    $kKode = (string) ($kl['kode'] ?? '');
    $kNama = (string) ($kl['nama'] ?? '');
    $kDesk = (string) ($kl['deskripsi'] ?? '');
    $kPrefix = explode('.', $kKode)[0] ?? '';
    $searchText = trim($kKode . ' ' . $kNama . ' ' . $kDesk);
    ?>
    <tr data-filter-prefix="<?= SecurityHelper::e($kPrefix) ?>"
        data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap font-mono text-xs font-bold text-slate-900 dark:text-white">
            <?= SecurityHelper::e($kKode) ?>
        </td>
        <td class="font-medium text-slate-800 dark:text-slate-100">
            <?= SecurityHelper::e($kNama) ?>
        </td>
        <td class="text-xs text-slate-600 dark:text-slate-400">
            <?= SecurityHelper::e($kDesk !== '' ? $kDesk : '-') ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                        data-edit-klas
                        data-id="<?= $kId ?>"
                        data-kode="<?= SecurityHelper::e($kKode) ?>"
                        data-nama="<?= SecurityHelper::e($kNama) ?>"
                        data-deskripsi="<?= SecurityHelper::e($kDesk) ?>"
                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_delete')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Hapus kode klasifikasi <?= SecurityHelper::e($kKode) ?> — <?= SecurityHelper::e($kNama) ?>?"
                      data-confirm-title="Hapus Klasifikasi Arsip"
                      data-confirm-ok="Ya, Hapus"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_klasifikasi" value="<?= $kId ?>">
                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$klasRowsHtml = (string) ob_get_clean();

$pemicuLabels = [
    'sejak_diciptakan' => 'Sejak diciptakan',
    'setelah_ta_berakhir' => 'Setelah TA berakhir',
    'setelah_tidak_berlaku' => 'Setelah tidak berlaku (Event)',
    'selama_berlaku' => 'Selama berlaku (Event)',
    'setelah_selesai_tindak_lanjut' => 'Setelah selesai tindak lanjut (Event)',
    'setelah_diperbarui' => 'Setelah diperbarui (Event)',
    'setelah_sk_ditetapkan' => 'Setelah SK ditetapkan',
    'setelah_berhenti_pensiun' => 'Setelah berhenti/pensiun (Event)',
    'setelah_sertifikat' => 'Setelah sertifikat',
];

$nasibLabels = [
    'musnah' => 'Musnah',
    'permanen' => 'Permanen',
    'dinilai_kembali' => 'Dinilai Kembali',
    'berkas_perseorangan' => 'Berkas Perseorangan',
];

$nasibClasses = [
    'musnah' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    'permanen' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    'dinilai_kembali' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'berkas_perseorangan' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300',
];

$jraDataStore = [];
$jraRowsHtml = '';
if ($activeTab === 'jra') {
    ob_start();
    foreach ($jraList as $jr):
        $jraId = (int) ($jr['id_jra'] ?? 0);
        $jraKodeSeri = (string) ($jr['kode_seri'] ?? '');
        $jraJenis = (string) ($jr['jenis_jra'] ?? 'fasilitatif');
        $jraGrup = (string) ($jr['grup_primer'] ?? '');
        $jraKodeKlas = (string) ($jr['kode_klasifikasi'] ?? '');
        $jraNamaKlas = (string) ($jr['nama_klasifikasi'] ?? '');
        $jraNamaSeri = (string) ($jr['nama_seri'] ?? '');
        $jraSubSeri = (string) ($jr['sub_seri'] ?? '');
        $jraKat = (string) ($jr['kata_kunci_kategori'] ?? '');
        $jraAktifTeks = (string) ($jr['retensi_aktif_teks'] ?? '');
        $jraInaktifTeks = (string) ($jr['retensi_inaktif_teks'] ?? '');
        $jraPemicu = (string) ($jr['retensi_aktif_pemicu'] ?? 'sejak_diciptakan');
        $jraNasib = (string) ($jr['nasib_akhir'] ?? 'musnah');
        $jraSkkaad = (string) ($jr['skkaad_default'] ?? 'Biasa');
        $jraActive = (int) ($jr['is_active'] ?? 1) === 1;
        $jraIsDefault = (int) ($jr['is_default_for_kode'] ?? 0) === 1;
        $isRef = !empty($referencedJraIds[$jraId]);

        $jraDataStore[$jraId] = [
            'id_jra' => $jraId,
            'kode_seri' => $jraKodeSeri,
            'jenis_jra' => $jraJenis,
            'grup_primer' => $jraGrup,
            'kode_klasifikasi' => $jraKodeKlas,
            'nama_klasifikasi' => $jraNamaKlas,
            'urutan_pedoman' => (int) ($jr['urutan_pedoman'] ?? 0),
            'nama_seri' => $jraNamaSeri,
            'sub_seri' => $jraSubSeri,
            'kata_kunci_kategori' => $jraKat,
            'retensi_aktif_tahun' => (int) ($jr['retensi_aktif_tahun'] ?? 0),
            'retensi_aktif_pemicu' => $jraPemicu,
            'retensi_aktif_teks' => $jraAktifTeks,
            'retensi_inaktif_tahun' => (int) ($jr['retensi_inaktif_tahun'] ?? 0),
            'retensi_inaktif_teks' => $jraInaktifTeks,
            'nasib_akhir' => $jraNasib,
            'skkaad_default' => $jraSkkaad,
            'keterangan_jra' => (string) ($jr['keterangan_jra'] ?? ''),
            'is_default_for_kode' => $jraIsDefault ? 1 : 0,
            'is_active' => $jraActive ? 1 : 0,
        ];

        $searchJra = trim(implode(' ', [
            $jraKodeSeri,
            $jraJenis,
            $jraGrup,
            $jraKodeKlas,
            $jraNamaKlas,
            $jraNamaSeri,
            $jraSubSeri,
            $jraKat,
            $jraAktifTeks,
            $jraInaktifTeks,
            $nasibLabels[$jraNasib] ?? $jraNasib,
            $jraSkkaad,
        ]));
        ?>
        <tr data-filter-jenis="<?= SecurityHelper::e($jraJenis) ?>"
            data-filter-grup="<?= SecurityHelper::e($jraGrup) ?>"
            data-filter-nasib="<?= SecurityHelper::e($jraNasib) ?>"
            data-filter-status="<?= $jraActive ? '1' : '0' ?>"
            data-search="<?= SecurityHelper::e($searchJra) ?>">
            <td class="whitespace-nowrap">
                <div class="font-mono text-xs font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($jraKodeSeri) ?></div>
                <?php if ($jraIsDefault): ?>
                    <span class="mt-0.5 inline-flex rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">Default Kode</span>
                <?php endif; ?>
            </td>
            <td class="whitespace-nowrap">
                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $jraJenis === 'substantif' ? 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-500/30 dark:bg-violet-500/15 dark:text-violet-300' : 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300' ?>">
                    <?= $jraJenis === 'substantif' ? 'Substantif' : 'Fasilitatif' ?>
                </span>
                <div class="mt-0.5 font-mono text-[11px] font-bold text-slate-700 dark:text-slate-300"><?= SecurityHelper::e($jraGrup) ?></div>
            </td>
            <td class="max-w-[160px]">
                <?php if ($jraKodeKlas !== ''): ?>
                    <div class="font-mono text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($jraKodeKlas) ?></div>
                    <?php if ($jraNamaKlas !== ''): ?>
                        <div class="line-clamp-2 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($jraNamaKlas) ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-xs text-slate-400">-</span>
                <?php endif; ?>
            </td>
            <td class="max-w-xs">
                <div class="text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($jraNamaSeri) ?></div>
                <?php if ($jraSubSeri !== ''): ?>
                    <div class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300"><?= SecurityHelper::e($jraSubSeri) ?></div>
                <?php endif; ?>
                <?php if ($jraKat !== ''): ?>
                    <span class="mt-1 inline-flex rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Kategori: <?= SecurityHelper::e($jraKat) ?>
                    </span>
                <?php endif; ?>
            </td>
            <td class="max-w-[170px] text-xs text-slate-700 dark:text-slate-200">
                <div class="font-medium"><?= SecurityHelper::e($jraAktifTeks) ?></div>
                <div class="text-[10px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($pemicuLabels[$jraPemicu] ?? $jraPemicu) ?></div>
            </td>
            <td class="whitespace-nowrap text-xs font-medium text-slate-700 dark:text-slate-200">
                <?= SecurityHelper::e($jraInaktifTeks) ?>
            </td>
            <td class="whitespace-nowrap">
                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= SecurityHelper::e($nasibClasses[$jraNasib] ?? 'border-slate-200 bg-slate-100 text-slate-700') ?>">
                    <?= SecurityHelper::e($nasibLabels[$jraNasib] ?? $jraNasib) ?>
                </span>
                <div class="mt-0.5 text-[10px] font-medium text-slate-500 dark:text-slate-400">
                    SKKAAD: <?= SecurityHelper::e($jraSkkaad) ?>
                </div>
            </td>
            <td class="whitespace-nowrap">
                <?php if ($jraActive): ?>
                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
                <?php else: ?>
                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
                <?php endif; ?>
            </td>
            <td class="whitespace-nowrap text-right" data-dt-no-hl>
                <div class="inline-flex items-center justify-end gap-1.5">
                    <button type="button"
                            data-edit-jra="<?= $jraId ?>"
                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        Edit
                    </button>
                    <?php if ($isRef): ?>
                        <span title="Sedang dipakai oleh berkas/dokumen arsip"
                              class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-500">
                            Terpakai
                        </span>
                    <?php else: ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=jra_delete')) ?>"
                              method="POST"
                              class="inline"
                              data-confirm="Hapus seri JRA <?= SecurityHelper::e($jraKodeSeri) ?> — <?= SecurityHelper::e($jraNamaSeri) ?>?"
                              data-confirm-title="Hapus Seri JRA"
                              data-confirm-ok="Ya, Hapus"
                              data-confirm-danger="1">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_jra" value="<?= $jraId ?>">
                            <button type="submit"
                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                                Hapus
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php
    endforeach;
    $jraRowsHtml = (string) ob_get_clean();
}
?>
<div class="space-y-4">
    <!-- Unified Header Row: Tabs + Unit & Primary Action -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800">
        <nav class="-mb-px flex flex-wrap gap-1 sm:gap-2" aria-label="Tab Master Kategori">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_kategori&tab=jenis')) ?>"
               class="inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs font-semibold transition sm:px-3.5 sm:text-sm <?= $activeTab === 'jenis' ? 'border-role-primary text-role-soft-text' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' ?>"
               <?= $activeTab === 'jenis' ? 'aria-current="page"' : '' ?>>
                Jenis Naskah &amp; Pola Perka BNPP
                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300"><?= $jenisCount ?></span>
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi')) ?>"
               class="inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs font-semibold transition sm:px-3.5 sm:text-sm <?= $activeTab === 'klasifikasi' ? 'border-role-primary text-role-soft-text' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' ?>"
               <?= $activeTab === 'klasifikasi' ? 'aria-current="page"' : '' ?>>
                Klasifikasi Arsip
                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300"><?= $klasCount ?></span>
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=master_kategori&tab=jra')) ?>"
               class="inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs font-semibold transition sm:px-3.5 sm:text-sm <?= $activeTab === 'jra' ? 'border-role-primary text-role-soft-text' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' ?>"
               <?= $activeTab === 'jra' ? 'aria-current="page"' : '' ?>>
                Jadwal Retensi (JRA)
                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300"><?= $jraCount ?></span>
            </a>
        </nav>

        <div class="flex flex-wrap items-center gap-2 pb-2">
            <span class="hidden rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[11px] font-medium text-slate-500 sm:inline-flex dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                Unit: <?= SecurityHelper::e($unitCode) ?>
            </span>
            <?php if ($activeTab === 'jenis'): ?>
                <button type="button" id="btn-add-jenis" class="btn-role h-9 shrink-0 px-3.5 text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Jenis Naskah
                </button>
            <?php elseif ($activeTab === 'klasifikasi'): ?>
                <button type="button" id="btn-add-klas" class="btn-role h-9 shrink-0 px-3.5 text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Klasifikasi
                </button>
            <?php else: ?>
                <button type="button" id="btn-add-jra" class="btn-role h-9 shrink-0 px-3.5 text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Seri JRA
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($activeTab === 'jenis'): ?>
        <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300">
            <span class="mr-1 font-semibold text-slate-700 dark:text-slate-200">Token:</span>
            <?php foreach (NumberingHelper::SUPPORTED_TOKENS as $tok): ?>
                <code class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><?= SecurityHelper::e($tok) ?></code>
            <?php endforeach; ?>
        </div>

        <?php
        $dtId = 'dt_jenis_naskah';
        $dtSearchPlaceholder = 'Cari kode, nama jenis, atau pola nomor...';
        $dtFilters = [
            ['key' => 'status', 'label' => 'Status', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
            ['key' => 'tipe', 'label' => 'Jalur', 'options' => ['internal' => 'Internal (Generate)', 'eksternal' => 'Eksternal (Manual)']],
        ];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 10;
        $dtColumns = [
            ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Nama Jenis Naskah', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Pola Nomor Perka BNPP', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Contoh Hasil', 'sortable' => false, 'type' => 'text'],
            ['label' => 'Opsi Form', 'sortable' => false, 'type' => 'text'],
            ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $jenisRowsHtml;
        $dtEmptyText = 'Belum ada master jenis naskah.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php elseif ($activeTab === 'klasifikasi'): ?>
        <!-- Panel Dokumen Acuan Resmi PDF Perka BNPP PK.3 Tahun 2018 -->
        <?php
        $acuanModul = DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI;
        $acuanList = $acuanKlasifikasiList;
        $acuanDefaultTahun = 2018;
        $acuanTitle = 'Dokumen Acuan Resmi Klasifikasi Arsip (Perka BNPP PK.3/2018)';
        $acuanSubtitle = 'Unggah dan pratinjau langsung PDF Peraturan Kepala BNPP Nomor PK.3 Tahun 2018 tentang Klasifikasi Arsip.';
        $acuanPlaceholderJudul = 'Peraturan Kepala BNPP Nomor PK.3 Tahun 2018 tentang Klasifikasi Arsip';
        $acuanPlaceholderNomor = 'PK.3 Tahun 2018';
        require SARSIP_ROOT . '/views/components/dokumen_acuan_panel.php';
        ?>

        <?php
        $dtId = 'dt_klasifikasi';
        $dtSearchPlaceholder = 'Cari kode, nama, atau deskripsi klasifikasi...';
        $dtFilters = [
            ['key' => 'prefix', 'label' => 'Kelompok', 'options' => $klasPrefixes],
        ];
        $dtPills = [];
        $dtSelectable = false;
        $dtPageSize = 25;
        $dtColumns = [
            ['label' => 'Kode', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Nama Klasifikasi', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Deskripsi / Keterangan', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $klasRowsHtml;
        $dtEmptyText = 'Belum ada kode klasifikasi arsip.';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php else: ?>
        <!-- Panel Dokumen Acuan Resmi PDF PED-1/2020 -->
        <?php
        $acuanModul = DokumenAcuanModel::MODUL_MASTER_JRA;
        $acuanList = $acuanJraList;
        $acuanDefaultTahun = 2020;
        $acuanTitle = 'Dokumen Acuan Resmi JRA (PED-1/2020 BNPP)';
        $acuanSubtitle = 'Unggah dan pratinjau langsung PDF Pedoman Jadwal Retensi Arsip BNPP (PED-1/2020).';
        $acuanPlaceholderJudul = 'Pedoman JRA BNPP Nomor PED-1 Tahun 2020';
        $acuanPlaceholderNomor = 'PED-1/2020';
        require SARSIP_ROOT . '/views/components/dokumen_acuan_panel.php';
        ?>

        <?php
        $dtId = 'dt_master_jra';
        $dtSearchPlaceholder = 'Cari kode seri, nama seri, sub-seri, atau kode klasifikasi...';
        $dtPills = [
            'key' => 'jenis',
            'items' => [
                ['value' => 'ALL', 'label' => 'Semua (' . $jraCount . ')'],
                ['value' => 'fasilitatif', 'label' => 'Fasilitatif'],
                ['value' => 'substantif', 'label' => 'Substantif'],
            ],
        ];
        $dtFilters = [
            ['key' => 'grup', 'label' => 'Grup Primer', 'options' => $jraGroupOptions],
            ['key' => 'nasib', 'label' => 'Nasib Akhir', 'options' => $nasibLabels],
            ['key' => 'status', 'label' => 'Status', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        ];
        $dtSelectable = false;
        $dtPageSize = 25;
        $dtColumns = [
            ['label' => 'Kode Seri', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Jenis & Grup', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Klasifikasi', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Seri & Sub-Seri Arsip', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Retensi Aktif', 'sortable' => false, 'type' => 'text'],
            ['label' => 'Retensi Inaktif', 'sortable' => false, 'type' => 'text'],
            ['label' => 'Nasib & SKKAAD', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
            ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
        ];
        $dtRowsHtml = $jraRowsHtml;
        $dtEmptyText = 'Belum ada data Jadwal Retensi Arsip (JRA).';
        require SARSIP_ROOT . '/views/components/datatable_pro.php';
        ?>
    <?php endif; ?>
</div>

<!-- Modal Jenis Naskah -->
<dialog id="modal-jenis"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-jenis"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=jenis_naskah_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_jenis" id="jn_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-jenis-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Jenis Naskah</h3>
            <button type="button" data-close-jenis aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="jn_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Jenis Naskah <span class="text-red-500">*</span></label>
                <input type="text" id="jn_nama" name="nama_jenis" required placeholder="Mis. Surat Tugas"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 read-only:bg-slate-100 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:read-only:bg-slate-800/50">
                <p id="jn_system_hint" class="mt-1 hidden text-[11px] text-slate-500 dark:text-slate-400">Nama jenis bawaan sistem dikunci untuk menjaga relasi data lama.</p>
            </div>
            <div>
                <label for="jn_kode" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Jenis <span class="text-red-500">*</span></label>
                <input type="text" id="jn_kode" name="kode_jenis" required placeholder="Mis. ST" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div id="jn_pola_wrap">
            <label for="jn_pola" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pola Nomor Perka BNPP <span class="text-red-500">*</span></label>
            <input type="text" id="jn_pola" name="pola_nomor" maxlength="150"
                   value="{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <div class="mt-2 flex flex-wrap gap-1.5">
                <?php foreach (NumberingHelper::SUPPORTED_TOKENS as $tok): ?>
                    <button type="button"
                            data-insert-token="<?= SecurityHelper::e($tok) ?>"
                            class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 transition hover:border-role-primary hover:text-role-soft-text dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        + <?= SecurityHelper::e($tok) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/70">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Preview Live Contoh Nomor</div>
            <div id="jn_preview" class="mt-1 break-all font-mono text-sm font-bold text-role-soft-text tabular-nums">
                KODE-001/OPS.02.01/<?= SecurityHelper::e($currentMonthRom) ?>/<?= SecurityHelper::e($unitCode) ?>-<?= $currentYear ?>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="jn_grup" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kelompok Modul</label>
                <select id="jn_grup" name="grup"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-role-primary/30 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="arsip">Arsip &amp; Persuratan</option>
                    <option value="pengadaan">Pengadaan Barang &amp; Jasa</option>
                    <option value="nonaktif">Nonaktif / Cadangan</option>
                </select>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                    <input type="checkbox" id="jn_active" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                    Aktif
                </label>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jn_butuh_sifat" name="butuh_sifat" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Butuh Sifat (B/R/SR/T)
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jn_butuh_tujuan" name="butuh_tujuan" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Butuh Tujuan
            </label>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-jenis
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Jenis Naskah</button>
        </div>
    </form>
</dialog>

<!-- Modal Klasifikasi Arsip -->
<dialog id="modal-klas"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-klas"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=klasifikasi_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_klasifikasi" id="kl_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-klas-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Klasifikasi Arsip</h3>
            <button type="button" data-close-klas aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div>
            <label for="kl_kode" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi <span class="text-red-500">*</span></label>
            <input type="text" id="kl_kode" name="kode" required placeholder="Mis. OPS.02.01" maxlength="50"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="kl_nama" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Klasifikasi <span class="text-red-500">*</span></label>
            <input type="text" id="kl_nama" name="nama" required maxlength="255"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="kl_deskripsi" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Deskripsi / Keterangan</label>
            <textarea id="kl_deskripsi" name="deskripsi" rows="3" maxlength="1000"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-klas
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Klasifikasi</button>
        </div>
    </form>
</dialog>

<!-- Modal Seri JRA (PED-1/2020) -->
<dialog id="modal-jra"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-jra"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=jra_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=jra_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=jra_update')) ?>"
          class="space-y-4 p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_jra" id="jra_id" value="">

        <div class="flex items-start justify-between gap-4">
            <h3 id="modal-jra-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Seri JRA</h3>
            <button type="button" data-close-jra aria-label="Tutup"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label for="jra_kode_seri" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Seri <span class="text-red-500">*</span></label>
                <input type="text" id="jra_kode_seri" name="kode_seri" required maxlength="40" placeholder="Mis. FAS-PR-01"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="jra_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis JRA <span class="text-red-500">*</span></label>
                <select id="jra_jenis" name="jenis_jra" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="fasilitatif">Fasilitatif</option>
                    <option value="substantif">Substantif</option>
                </select>
            </div>
            <div>
                <label for="jra_grup" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Grup Primer <span class="text-red-500">*</span></label>
                <input type="text" id="jra_grup" name="grup_primer" required maxlength="20" list="jra_grup_datalist" placeholder="PR / OPS / KSG"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <datalist id="jra_grup_datalist">
                    <?php foreach (ArsipBerkasModel::OFFICIAL_GROUP_ORDER as $gCode => $gLabel): ?>
                        <option value="<?= SecurityHelper::e($gCode) ?>"><?= SecurityHelper::e($gCode . ' — ' . $gLabel) ?></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="jra_kode_klasifikasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi Arsip</label>
                <div class="flex items-center gap-2">
                    <input type="text" id="jra_kode_klasifikasi" name="kode_klasifikasi" maxlength="50" placeholder="Pilih atau ketik kode, mis. KP.05"
                           class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs uppercase text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <button type="button" id="btn-pick-jra-klas"
                            class="shrink-0 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Cari Klasifikasi
                    </button>
                    <button type="button" id="btn-clear-jra-klas"
                            class="hidden shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                        Hapus
                    </button>
                </div>
                <p id="jra_klas_nama_hint" class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"></p>
            </div>
            <div>
                <label for="jra_urutan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Urutan Pedoman</label>
                <input type="number" id="jra_urutan" name="urutan_pedoman" min="0" value="0"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs tabular-nums text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="jra_nama_seri" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Seri Arsip <span class="text-red-500">*</span></label>
                <input type="text" id="jra_nama_seri" name="nama_seri" required maxlength="255"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="jra_sub_seri" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Sub-Seri (opsional)</label>
                <input type="text" id="jra_sub_seri" name="sub_seri" maxlength="255"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label for="jra_kategori" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Kunci Jenis Naskah</label>
                <input type="text" id="jra_kategori" name="kata_kunci_kategori" maxlength="100" placeholder="Mis. Surat Perintah"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="jra_nasib" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nasib Akhir <span class="text-red-500">*</span></label>
                <select id="jra_nasib" name="nasib_akhir" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($nasibLabels as $nVal => $nLbl): ?>
                        <option value="<?= SecurityHelper::e($nVal) ?>"><?= SecurityHelper::e($nLbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="jra_skkaad" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">SKKAAD Default <span class="text-red-500">*</span></label>
                <select id="jra_skkaad" name="skkaad_default" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach (MasterJraModel::SKKAAD_LIST as $skVal): ?>
                        <option value="<?= SecurityHelper::e($skVal) ?>"><?= SecurityHelper::e($skVal) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-800/40">
            <div>
                <label for="jra_aktif_tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Retensi Aktif (Tahun)</label>
                <input type="number" id="jra_aktif_tahun" name="retensi_aktif_tahun" min="0" max="999" required value="2"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>
            <div>
                <label for="jra_pemicu" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pemicu Retensi Aktif</label>
                <select id="jra_pemicu" name="retensi_aktif_pemicu" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    <?php foreach ($pemicuLabels as $pmVal => $pmLbl): ?>
                        <option value="<?= SecurityHelper::e($pmVal) ?>"><?= SecurityHelper::e($pmLbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="jra_aktif_teks" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Teks Retensi Aktif <span class="text-red-500">*</span></label>
                <input type="text" id="jra_aktif_teks" name="retensi_aktif_teks" required maxlength="200" value="2 Tahun"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>

            <div>
                <label for="jra_inaktif_tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Retensi Inaktif (Tahun)</label>
                <input type="number" id="jra_inaktif_tahun" name="retensi_inaktif_tahun" min="0" max="999" required value="3"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>
            <div class="sm:col-span-2">
                <label for="jra_inaktif_teks" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Teks Retensi Inaktif <span class="text-red-500">*</span></label>
                <input type="text" id="jra_inaktif_teks" name="retensi_inaktif_teks" required maxlength="120" value="3 Tahun"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>
        </div>

        <div>
            <label for="jra_keterangan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan JRA (opsional)</label>
            <textarea id="jra_keterangan" name="keterangan_jra" rows="2"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jra_is_default" name="is_default_for_kode" value="1" class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Default untuk Kode Klasifikasi ini
            </label>
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                <input type="checkbox" id="jra_is_active" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                Aktif
            </label>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-jra
                    class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                Batal
            </button>
            <button type="submit" class="btn-role text-xs">Simpan Seri JRA</button>
        </div>
    </form>
</dialog>

<!-- Modal Pencarian Kode Klasifikasi (API klasifikasi_search) -->
<dialog id="modal-klas-picker"
        data-klas-api="<?= SecurityHelper::e(AppUrlHelper::url('?api=klasifikasi_search')) ?>"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex max-h-[82vh] flex-col">
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pilih Kode Klasifikasi Arsip</h3>
            <button type="button" data-dialog-close aria-label="Tutup pencarian"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
            <select id="klas-picker-grup" data-modal-picker="off"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                <option value="">Semua Grup Primer</option>
                <?php foreach (ArsipBerkasModel::OFFICIAL_GROUP_ORDER as $gCode => $gLabel): ?>
                    <option value="<?= SecurityHelper::e($gCode) ?>"><?= SecurityHelper::e($gCode . ' — ' . $gLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="search" id="klas-picker-search" placeholder="Cari kode atau nama klasifikasi..."
                   class="min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            <button type="button" id="klas-picker-go" class="btn-role px-3 py-2 text-xs">Cari</button>
        </div>
        <div id="klas-picker-list" class="min-h-[220px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
        <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
            <span id="klas-picker-info" class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"></span>
            <div class="flex items-center gap-1.5">
                <button type="button" id="klas-picker-prev"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Sebelumnya
                </button>
                <span id="klas-picker-page" class="px-1 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-300">1 / 1</span>
                <button type="button" id="klas-picker-next"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Berikutnya
                </button>
            </div>
        </div>
    </div>
</dialog>

<script>
(function () {
    const UNIT_CODE = <?= json_encode($unitCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const BULAN_ROM = <?= json_encode($currentMonthRom, JSON_HEX_TAG) ?>;
    const TAHUN_NOW = <?= json_encode((string) $currentYear, JSON_HEX_TAG) ?>;

    const jenisDialog = document.getElementById('modal-jenis');
    const jenisForm = document.getElementById('form-jenis');
    const jenisTitle = document.getElementById('modal-jenis-title');
    const jnId = document.getElementById('jn_id');
    const jnNama = document.getElementById('jn_nama');
    const jnKode = document.getElementById('jn_kode');
    const jnPola = document.getElementById('jn_pola');
    const jnPolaWrap = document.getElementById('jn_pola_wrap');
    const jnGrup = document.getElementById('jn_grup');
    const jnSifat = document.getElementById('jn_butuh_sifat');
    const jnTujuan = document.getElementById('jn_butuh_tujuan');
    const jnActive = document.getElementById('jn_active');
    const jnPreview = document.getElementById('jn_preview');
    const jnSystemHint = document.getElementById('jn_system_hint');
    let isCurrentSuratMasuk = false;

    function updatePreview() {
        if (!jnPreview) return;
        if (isCurrentSuratMasuk) {
            jnPreview.textContent = 'Input manual (eksternal — tidak di-generate otomatis)';
            return;
        }
        const pattern = (jnPola.value || '').trim();
        if (pattern === '') {
            jnPreview.textContent = '-';
            return;
        }
        const kode = (jnKode.value || 'KODE').trim().toUpperCase() || 'KODE';
        const sifat = jnSifat.checked ? 'B' : kode;
        const map = {
            '{KODE}': kode,
            '{SIFAT}': sifat,
            '{URUT}': '1',
            '{URUT3}': '001',
            '{KLAS}': 'OPS.02.01',
            '{BULAN}': BULAN_ROM,
            '{UNIT}': UNIT_CODE,
            '{TAHUN}': TAHUN_NOW,
        };
        jnPreview.textContent = pattern.replace(/\{(?:KODE|SIFAT|URUT3|URUT|KLAS|BULAN|UNIT|TAHUN)\}/g, function (m) {
            return Object.prototype.hasOwnProperty.call(map, m) ? map[m] : m;
        });
    }

    function openJenisCreate() {
        isCurrentSuratMasuk = false;
        jenisTitle.textContent = 'Tambah Jenis Naskah';
        jenisForm.setAttribute('action', jenisForm.getAttribute('data-store-url') || '');
        jnId.value = '';
        jnNama.value = '';
        jnNama.readOnly = false;
        jnSystemHint.classList.add('hidden');
        jnKode.value = '';
        jnPola.value = '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';
        jnPola.required = true;
        jnPolaWrap.classList.remove('hidden');
        if (jnGrup) jnGrup.value = 'arsip';
        jnSifat.checked = false;
        jnSifat.disabled = false;
        jnTujuan.checked = false;
        jnActive.checked = true;
        updatePreview();
        jenisDialog.showModal();
    }

    function openJenisEdit(btn) {
        const isSystem = btn.getAttribute('data-system') === '1';
        isCurrentSuratMasuk = btn.getAttribute('data-surat-masuk') === '1';
        jenisTitle.textContent = 'Edit Jenis Naskah & Pola';
        jenisForm.setAttribute('action', jenisForm.getAttribute('data-update-url') || '');
        jnId.value = btn.getAttribute('data-id') || '';
        jnNama.value = btn.getAttribute('data-nama') || '';
        jnNama.readOnly = isSystem;
        jnSystemHint.classList.toggle('hidden', !isSystem);
        jnKode.value = btn.getAttribute('data-kode') || '';
        jnPola.value = btn.getAttribute('data-pola') || '';
        jnPola.required = !isCurrentSuratMasuk;
        jnPolaWrap.classList.toggle('hidden', isCurrentSuratMasuk);
        if (jnGrup) jnGrup.value = btn.getAttribute('data-grup') || 'arsip';
        jnSifat.checked = btn.getAttribute('data-butuh-sifat') === '1';
        jnSifat.disabled = isCurrentSuratMasuk;
        jnTujuan.checked = btn.getAttribute('data-butuh-tujuan') === '1';
        jnActive.checked = btn.getAttribute('data-active') === '1';
        updatePreview();
        jenisDialog.showModal();
    }

    if (jenisDialog && jenisForm) {
        const addJenisBtn = document.getElementById('btn-add-jenis');
        if (addJenisBtn) addJenisBtn.addEventListener('click', openJenisCreate);
        document.querySelectorAll('[data-edit-jenis]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openJenisEdit(btn);
            });
        });
        jenisDialog.querySelectorAll('[data-close-jenis]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                jenisDialog.close();
            });
        });
        jenisDialog.addEventListener('click', function (e) {
            if (e.target === jenisDialog) jenisDialog.close();
        });
        jnKode.addEventListener('input', updatePreview);
        jnPola.addEventListener('input', updatePreview);
        jnSifat.addEventListener('change', function () {
            if (jnSifat.checked && jnPola.value.indexOf('{SIFAT}') === -1 && jnPola.value.indexOf('{KODE}') !== -1) {
                jnPola.value = jnPola.value.replace('{KODE}', '{SIFAT}');
            }
            updatePreview();
        });
        jenisDialog.querySelectorAll('[data-insert-token]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const tok = chip.getAttribute('data-insert-token') || '';
                const start = jnPola.selectionStart || jnPola.value.length;
                const end = jnPola.selectionEnd || jnPola.value.length;
                jnPola.value = jnPola.value.slice(0, start) + tok + jnPola.value.slice(end);
                jnPola.focus();
                jnPola.setSelectionRange(start + tok.length, start + tok.length);
                updatePreview();
            });
        });
    }

    const klasDialog = document.getElementById('modal-klas');
    const klasForm = document.getElementById('form-klas');
    const klasTitle = document.getElementById('modal-klas-title');
    const klId = document.getElementById('kl_id');
    const klKode = document.getElementById('kl_kode');
    const klNama = document.getElementById('kl_nama');
    const klDesk = document.getElementById('kl_deskripsi');

    if (klasDialog && klasForm) {
        const addKlasBtn = document.getElementById('btn-add-klas');
        if (addKlasBtn) {
            addKlasBtn.addEventListener('click', function () {
                klasTitle.textContent = 'Tambah Klasifikasi Arsip';
                klasForm.setAttribute('action', klasForm.getAttribute('data-store-url') || '');
                klId.value = '';
                klKode.value = '';
                klNama.value = '';
                klDesk.value = '';
                klasDialog.showModal();
            });
        }
        document.querySelectorAll('[data-edit-klas]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                klasTitle.textContent = 'Edit Klasifikasi Arsip';
                klasForm.setAttribute('action', klasForm.getAttribute('data-update-url') || '');
                klId.value = btn.getAttribute('data-id') || '';
                klKode.value = btn.getAttribute('data-kode') || '';
                klNama.value = btn.getAttribute('data-nama') || '';
                klDesk.value = btn.getAttribute('data-deskripsi') || '';
                klasDialog.showModal();
            });
        });
        klasDialog.querySelectorAll('[data-close-klas]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                klasDialog.close();
            });
        });
        klasDialog.addEventListener('click', function (e) {
            if (e.target === klasDialog) klasDialog.close();
        });
    }

    const JRA_STORE = <?= json_encode($jraDataStore, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const jraDialog = document.getElementById('modal-jra');
    const jraForm = document.getElementById('form-jra');
    const jraTitle = document.getElementById('modal-jra-title');
    const jraIdInput = document.getElementById('jra_id');
    const jraKodeSeri = document.getElementById('jra_kode_seri');
    const jraJenis = document.getElementById('jra_jenis');
    const jraGrup = document.getElementById('jra_grup');
    const jraKodeKlas = document.getElementById('jra_kode_klasifikasi');
    const jraKlasHint = document.getElementById('jra_klas_nama_hint');
    const jraClearKlas = document.getElementById('btn-clear-jra-klas');
    const jraUrutan = document.getElementById('jra_urutan');
    const jraNamaSeri = document.getElementById('jra_nama_seri');
    const jraSubSeri = document.getElementById('jra_sub_seri');
    const jraKategori = document.getElementById('jra_kategori');
    const jraNasib = document.getElementById('jra_nasib');
    const jraSkkaad = document.getElementById('jra_skkaad');
    const jraAktifTahun = document.getElementById('jra_aktif_tahun');
    const jraPemicu = document.getElementById('jra_pemicu');
    const jraAktifTeks = document.getElementById('jra_aktif_teks');
    const jraInaktifTahun = document.getElementById('jra_inaktif_tahun');
    const jraInaktifTeks = document.getElementById('jra_inaktif_teks');
    const jraKeterangan = document.getElementById('jra_keterangan');
    const jraIsDefault = document.getElementById('jra_is_default');
    const jraIsActive = document.getElementById('jra_is_active');

    function syncJraKlasButtons() {
        if (!jraKodeKlas || !jraClearKlas) return;
        jraClearKlas.classList.toggle('hidden', (jraKodeKlas.value || '').trim() === '');
    }

    function openJraCreate() {
        if (!jraDialog || !jraForm) return;
        jraTitle.textContent = 'Tambah Seri JRA';
        jraForm.setAttribute('action', jraForm.getAttribute('data-store-url') || '');
        jraIdInput.value = '';
        jraKodeSeri.value = '';
        jraJenis.value = 'fasilitatif';
        jraGrup.value = '';
        jraKodeKlas.value = '';
        jraKlasHint.textContent = '';
        jraUrutan.value = '0';
        jraNamaSeri.value = '';
        jraSubSeri.value = '';
        jraKategori.value = '';
        jraNasib.value = 'musnah';
        jraSkkaad.value = 'Biasa';
        jraAktifTahun.value = '2';
        jraPemicu.value = 'sejak_diciptakan';
        jraAktifTeks.value = '2 Tahun';
        jraInaktifTahun.value = '3';
        jraInaktifTeks.value = '3 Tahun';
        jraKeterangan.value = '';
        jraIsDefault.checked = false;
        jraIsActive.checked = true;
        syncJraKlasButtons();
        jraDialog.showModal();
    }

    function openJraEdit(row) {
        if (!jraDialog || !jraForm || !row) return;
        jraTitle.textContent = 'Edit Seri JRA';
        jraForm.setAttribute('action', jraForm.getAttribute('data-update-url') || '');
        jraIdInput.value = String(row.id_jra || '');
        jraKodeSeri.value = String(row.kode_seri || '');
        jraJenis.value = String(row.jenis_jra || 'fasilitatif');
        jraGrup.value = String(row.grup_primer || '');
        jraKodeKlas.value = String(row.kode_klasifikasi || '');
        jraKlasHint.textContent = row.nama_klasifikasi ? String(row.nama_klasifikasi) : '';
        jraUrutan.value = String(row.urutan_pedoman || 0);
        jraNamaSeri.value = String(row.nama_seri || '');
        jraSubSeri.value = String(row.sub_seri || '');
        jraKategori.value = String(row.kata_kunci_kategori || '');
        jraNasib.value = String(row.nasib_akhir || 'musnah');
        jraSkkaad.value = String(row.skkaad_default || 'Biasa');
        jraAktifTahun.value = String(row.retensi_aktif_tahun !== undefined ? row.retensi_aktif_tahun : 0);
        jraPemicu.value = String(row.retensi_aktif_pemicu || 'sejak_diciptakan');
        jraAktifTeks.value = String(row.retensi_aktif_teks || '');
        jraInaktifTahun.value = String(row.retensi_inaktif_tahun !== undefined ? row.retensi_inaktif_tahun : 0);
        jraInaktifTeks.value = String(row.retensi_inaktif_teks || '');
        jraKeterangan.value = String(row.keterangan_jra || '');
        jraIsDefault.checked = Number(row.is_default_for_kode || 0) === 1;
        jraIsActive.checked = Number(row.is_active !== undefined ? row.is_active : 1) === 1;
        syncJraKlasButtons();
        jraDialog.showModal();
    }

    if (jraDialog && jraForm) {
        const addJraBtn = document.getElementById('btn-add-jra');
        if (addJraBtn) addJraBtn.addEventListener('click', openJraCreate);

        document.addEventListener('click', function (e) {
            const editBtn = e.target && typeof e.target.closest === 'function'
                ? e.target.closest('[data-edit-jra]')
                : null;
            if (!editBtn) return;
            const id = editBtn.getAttribute('data-edit-jra') || '';
            if (Object.prototype.hasOwnProperty.call(JRA_STORE, id)) {
                openJraEdit(JRA_STORE[id]);
            }
        });

        jraDialog.querySelectorAll('[data-close-jra]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                jraDialog.close();
            });
        });
        jraDialog.addEventListener('click', function (e) {
            if (e.target === jraDialog) jraDialog.close();
        });
        if (jraKodeKlas) {
            jraKodeKlas.addEventListener('input', function () {
                jraKlasHint.textContent = '';
                syncJraKlasButtons();
            });
        }
        if (jraClearKlas) {
            jraClearKlas.addEventListener('click', function () {
                jraKodeKlas.value = '';
                jraKlasHint.textContent = '';
                syncJraKlasButtons();
            });
        }
    }

    // Modal Pencarian Kode Klasifikasi via api=klasifikasi_search
    const klasPicker = document.getElementById('modal-klas-picker');
    const klasPickerApi = klasPicker ? (klasPicker.getAttribute('data-klas-api') || '') : '';
    const klasPickerGrup = document.getElementById('klas-picker-grup');
    const klasPickerSearch = document.getElementById('klas-picker-search');
    const klasPickerList = document.getElementById('klas-picker-list');
    const klasPickerInfo = document.getElementById('klas-picker-info');
    const klasPickerPage = document.getElementById('klas-picker-page');
    const klasPickerPrev = document.getElementById('klas-picker-prev');
    const klasPickerNext = document.getElementById('klas-picker-next');
    const klasPickerGo = document.getElementById('klas-picker-go');
    const pickJraKlasBtn = document.getElementById('btn-pick-jra-klas');

    let klasPage = 1;
    let klasTotalPages = 1;
    let klasTimer = null;

    function makeNode(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined && text !== null) el.textContent = String(text);
        return el;
    }

    function renderKlasMsg(msg) {
        if (!klasPickerList) return;
        klasPickerList.replaceChildren(
            makeNode('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', msg)
        );
    }

    function loadKlasPage(page) {
        if (!klasPickerApi) return;
        klasPage = Math.max(1, page);
        const grup = klasPickerGrup ? (klasPickerGrup.value || '').trim() : '';
        const q = klasPickerSearch ? (klasPickerSearch.value || '').trim() : '';
        renderKlasMsg('Memuat kode klasifikasi...');

        const sep = klasPickerApi.indexOf('?') === -1 ? '?' : '&';
        const url = klasPickerApi + sep + new URLSearchParams({
            grup: grup,
            q: q,
            page: String(klasPage),
            per_page: '10',
        }).toString();

        const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
        fetcher(url, { method: 'GET' })
            .then(function (resp) {
                if (!resp.ok) throw new Error('Gagal memuat kode klasifikasi (HTTP ' + resp.status + ').');
                return resp.json();
            })
            .then(function (data) {
                const items = Array.isArray(data && data.items) ? data.items : [];
                const total = Number((data && data.total) || 0);
                klasTotalPages = Math.max(1, Number((data && data.total_pages) || 1));
                klasPage = Math.min(klasPage, klasTotalPages);
                klasPickerPage.textContent = klasPage + ' / ' + klasTotalPages;
                klasPickerInfo.textContent = 'Total ' + total + ' klasifikasi';
                klasPickerPrev.disabled = klasPage <= 1;
                klasPickerNext.disabled = klasPage >= klasTotalPages;

                if (items.length === 0) {
                    renderKlasMsg('Tidak ada kode klasifikasi yang cocok.');
                    return;
                }

                const frag = document.createDocumentFragment();
                items.forEach(function (it) {
                    const btn = makeNode(
                        'button',
                        'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800'
                    );
                    btn.type = 'button';
                    const left = makeNode('div', 'min-w-0 flex-1');
                    const top = makeNode('div', 'flex items-center gap-2');
                    top.appendChild(makeNode('span', 'rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-900 dark:bg-slate-900 dark:text-white', it.kode || ''));
                    top.appendChild(makeNode('span', 'text-xs font-semibold text-slate-800 dark:text-slate-100', it.nama || '-'));
                    left.appendChild(top);
                    if (it.deskripsi) {
                        left.appendChild(makeNode('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', it.deskripsi));
                    }
                    btn.appendChild(left);
                    btn.appendChild(makeNode('span', 'shrink-0 text-[11px] font-semibold text-role-primary', 'Pilih'));

                    btn.addEventListener('click', function () {
                        if (jraKodeKlas) {
                            jraKodeKlas.value = String(it.kode || '');
                            if (jraKlasHint) jraKlasHint.textContent = String(it.nama || '');
                            if (jraGrup && (jraGrup.value || '').trim() === '' && it.kode) {
                                jraGrup.value = String(it.kode).split('.')[0] || '';
                            }
                            syncJraKlasButtons();
                        }
                        klasPicker.close();
                    });
                    frag.appendChild(btn);
                });
                klasPickerList.replaceChildren(frag);
            })
            .catch(function (err) {
                klasPickerInfo.textContent = '';
                klasPickerPage.textContent = '1 / 1';
                klasPickerPrev.disabled = true;
                klasPickerNext.disabled = true;
                renderKlasMsg(err && err.message ? err.message : 'Gagal memuat data.');
            });
    }

    if (klasPicker) {
        if (pickJraKlasBtn) {
            pickJraKlasBtn.addEventListener('click', function () {
                if (klasPickerGrup && jraGrup) {
                    const g = (jraGrup.value || '').trim().toUpperCase();
                    const hasOpt = Array.from(klasPickerGrup.options).some(function (o) { return o.value === g; });
                    klasPickerGrup.value = hasOpt ? g : '';
                }
                if (klasPickerSearch) klasPickerSearch.value = '';
                klasPicker.showModal();
                loadKlasPage(1);
            });
        }
        if (klasPickerGrup) {
            klasPickerGrup.addEventListener('change', function () { loadKlasPage(1); });
        }
        if (klasPickerGo) {
            klasPickerGo.addEventListener('click', function () { loadKlasPage(1); });
        }
        if (klasPickerSearch) {
            klasPickerSearch.addEventListener('input', function () {
                if (klasTimer) clearTimeout(klasTimer);
                klasTimer = setTimeout(function () { loadKlasPage(1); }, 250);
            });
        }
        if (klasPickerPrev) {
            klasPickerPrev.addEventListener('click', function () {
                if (klasPage > 1) loadKlasPage(klasPage - 1);
            });
        }
        if (klasPickerNext) {
            klasPickerNext.addEventListener('click', function () {
                if (klasPage < klasTotalPages) loadKlasPage(klasPage + 1);
            });
        }
        klasPicker.addEventListener('click', function (e) {
            if (e.target === klasPicker) klasPicker.close();
        });
    }
})();
</script>
