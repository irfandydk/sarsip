<?php
declare(strict_types=1);

$trips = is_array($trips ?? null) ? $trips : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$activeTahun = (int) ($activeTahun ?? 0);
$selectedTrip = is_array($selectedTrip ?? null) ? $selectedTrip : null;
$berkasList = is_array($berkasList ?? null) ? $berkasList : [];
$hasLinkedSprin = !empty($hasLinkedSprin);
$defaultJenis = (string) ($defaultJenis ?? 'sp2d');
$todayWita = (string) ($todayWita ?? SppdModel::todayWita());
$stats = is_array($stats ?? null) ? $stats : [
    'total_selesai' => 0, 'sudah_berkas' => 0, 'belum_berkas' => 0, 'total_berkas' => 0, 'total_nominal' => 0.0,
];

$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');
$formatBytes = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0, ',', '.') . ' KB';
    }
    return $bytes . ' B';
};

$jenisPillStyles = [
    'sp2d' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'spm' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'spp' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
    'dokumen_sppd' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
    'bukti_pendukung' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    'lainnya' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
];

$mekanismeStyles = [
    'ls_pegawai' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'ls_bendahara' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
    'gup_bendahara' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
];
$mekanismeOptions = SPPD_MEKANISME_LABELS + ['__empty__' => 'Belum Ditentukan'];

$tahunOptions = [];
foreach ($tahunList as $yr) {
    $tahunOptions[(string) $yr] = (string) $yr;
}

$dtRowsHtml = '';
if ($selectedTrip === null) {
    ob_start();
    foreach ($trips as $idx => $trip):
        $idSppd = (int) ($trip['id_sppd'] ?? 0);
        $kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
        $mek = (string) ($trip['mekanisme_pembayaran'] ?? '');
        $mekFilterVal = $mek !== '' ? $mek : '__empty__';
        $mekLabel = (string) ($trip['mekanisme_label'] ?? 'Belum Ditentukan');
        $docCount = (int) ($trip['doc_count'] ?? 0);
        $biaya = (float) ($trip['total_biaya'] ?? 0);
        $tglBerangkat = (string) ($trip['tgl_berangkat'] ?? '');
        $yr = substr($tglBerangkat, 0, 4);
        $canMergeRow = ($docCount > 0 || !empty($trip['has_linked_sprin_pdf']));
        $manageUrl = AppUrlHelper::url('?page=sppd_arsip&id=' . $idSppd . ($activeTahun > 0 ? '&tahun=' . $activeTahun : ''));
        ?>
        <tr data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
            data-filter-mekanisme="<?= SecurityHelper::e($mekFilterVal) ?>"
            data-filter-berkas="<?= $docCount > 0 ? 'ada' : 'belum' ?>"
            data-filter-tahun="<?= SecurityHelper::e($yr) ?>">
            <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
            <td class="min-w-[210px]" data-sort-value="<?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '')) ?>">
                <a href="<?= SecurityHelper::e($manageUrl) ?>"
                   class="font-mono text-xs font-bold text-slate-900 hover:text-role-soft-text hover:underline dark:text-white">
                    <?= SecurityHelper::e((string) ($trip['nomor_spt'] ?? '-')) ?>
                </a>
                <div class="mt-0.5 line-clamp-1 text-[11px] text-slate-500 dark:text-slate-400">
                    <?= SecurityHelper::e((string) ($trip['tempat_tujuan'] ?? '-')) ?>
                    <?php if (!empty($trip['nama_utama'])): ?>
                        &middot; <?= SecurityHelper::e((string) $trip['nama_utama']) ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($trip['nomor_sptjm'])): ?>
                    <div class="mt-0.5 font-mono text-[10px] text-slate-400">SPTJM: <?= SecurityHelper::e((string) $trip['nomor_sptjm']) ?></div>
                <?php endif; ?>
            </td>
            <td class="whitespace-nowrap">
                <span class="inline-flex rounded-md border px-2 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($mekanismeStyles[$mek] ?? 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400') ?>">
                    <?= SecurityHelper::e($mekLabel) ?>
                </span>
            </td>
            <td class="whitespace-nowrap text-center font-mono text-xs" data-sort-value="<?= $docCount ?>">
                <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold <?= $docCount > 0 ? 'border-slate-300 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200' : 'border-dashed border-slate-300 bg-slate-50 text-slate-400 dark:border-slate-700 dark:bg-slate-900' ?>">
                    <?= $docCount ?> berkas
                </span>
            </td>
            <td class="whitespace-nowrap text-right font-mono text-xs font-bold tabular-nums text-slate-900 dark:text-white"
                data-sort-value="<?= number_format($biaya, 2, '.', '') ?>">
                <?= SecurityHelper::e($formatRupiah($biaya)) ?>
            </td>
            <td class="whitespace-nowrap text-right" data-dt-no-hl>
                <div class="inline-flex items-center justify-end gap-1.5">
                    <a href="<?= SecurityHelper::e($manageUrl) ?>"
                       class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/35 dark:bg-amber-500/15 dark:text-amber-300">
                        Kelola Berkas
                    </a>
                    <?php if ($canMergeRow): ?>
                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_merge_pdf')) ?>" method="POST" class="inline">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_sppd" value="<?= $idSppd ?>">
                            <input type="hidden" name="include_sprin" value="1">
                            <button type="submit"
                                    title="Unduh PDF Gabungan (SP2D paling depan)"
                                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/35 dark:bg-emerald-500/15 dark:text-emerald-300">
                                Unduh PDF
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php
    endforeach;
    $dtRowsHtml = (string) ob_get_clean();
}
?>
<div class="view-enter space-y-5">
    <?php if ($selectedTrip !== null): ?>
        <!-- Focused Workspace Pemberkasan SPPD Terpilih -->
        <?php
        $selId = (int) $selectedTrip['id_sppd'];
        $selMek = (string) ($selectedTrip['mekanisme_pembayaran'] ?? '');
        $canMergeSel = ($berkasList !== [] || $hasLinkedSprin);
        ?>
        <section class="sikeu-card view-enter overflow-hidden" aria-label="Workspace Pemberkasan SPPD">
            <div class="flex flex-col gap-4 border-b border-slate-200 bg-slate-50/70 p-5 dark:border-slate-800 dark:bg-slate-900/80 lg:flex-row lg:items-start lg:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-emerald-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Selesai</span>
                        <?php if (!empty($selectedTrip['sptjm']['nomor_sptjm'])): ?>
                            <span class="rounded-full border border-slate-300 bg-white px-2.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <?= SecurityHelper::e((string) $selectedTrip['sptjm']['nomor_sptjm']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h2 class="font-mono text-lg font-extrabold text-slate-900 dark:text-white">
                        <?= SecurityHelper::e((string) ($selectedTrip['nomor_spt'] ?? '-')) ?>
                    </h2>
                    <p class="max-w-3xl text-xs text-slate-600 dark:text-slate-300">
                        <?= SecurityHelper::e((string) ($selectedTrip['maksud_perjalanan'] ?? '')) ?>
                        &mdash; <span class="font-semibold"><?= SecurityHelper::e((string) ($selectedTrip['tempat_tujuan'] ?? '-')) ?></span>
                        &middot; <span class="font-mono font-bold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah((float) ($selectedTrip['total_biaya'] ?? 0))) ?></span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_arsip' . ($activeTahun > 0 ? '&tahun=' . $activeTahun : ''))) ?>" class="btn-secondary">
                        &larr; Kembali ke Daftar Arsip SPPD
                    </a>
                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=sppd_detail&id=' . $selId)) ?>" class="btn-secondary">
                        Detail SPPD
                    </a>
                </div>
            </div>

            <!-- Inline Controls: Mekanisme Pembayaran + Merge PDF Download -->
            <div class="flex flex-col gap-3 border-b border-slate-200 bg-white px-5 py-3.5 dark:border-slate-800 dark:bg-slate-900 lg:flex-row lg:items-center lg:justify-between">
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_update_mekanisme')) ?>" method="POST" class="flex flex-wrap items-center gap-2">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_sppd" value="<?= $selId ?>">
                    <label for="arsip_mekanisme" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Mekanisme Pembayaran:</label>
                    <select id="arsip_mekanisme" name="mekanisme_pembayaran" data-modal-picker="off"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Belum Ditentukan --</option>
                        <?php foreach (SPPD_MEKANISME_LABELS as $mKey => $mLabel): ?>
                            <option value="<?= SecurityHelper::e($mKey) ?>" <?= $selMek === $mKey ? 'selected' : '' ?>>
                                <?= SecurityHelper::e($mLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-secondary">Simpan</button>
                </form>

                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_merge_pdf')) ?>" method="POST" class="flex flex-wrap items-center gap-3">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_sppd" value="<?= $selId ?>">
                    <?php if ($hasLinkedSprin): ?>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input type="checkbox" name="include_sprin" value="1" checked
                                   class="h-4 w-4 rounded border-slate-300 text-role-primary focus:ring-role-primary">
                            <span>Sertakan PDF Sprin</span>
                        </label>
                    <?php endif; ?>
                    <button type="submit"
                            <?= $canMergeSel ? '' : 'disabled' ?>
                            class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh PDF Gabungan</span>
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-12">
                <!-- Left: Ordered Draggable File List -->
                <div class="space-y-3 lg:col-span-7">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            Daftar Berkas (<?= count($berkasList) ?> file)
                        </h3>
                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                            Urutan baku: <b>SP2D</b> &rarr; SPM &rarr; SPP<?= $hasLinkedSprin ? ' &rarr; Sprin' : '' ?> &rarr; SPPD/SPTJM &rarr; Bukti &rarr; Lainnya
                        </span>
                    </div>

                    <?php if ($berkasList === []): ?>
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-400">
                            Belum ada berkas yang diunggah. Gunakan formulir di sebelah kanan untuk mengunggah SP2D, SPM, SPP, dan bukti pendukung lainnya.
                        </div>
                    <?php else: ?>
                        <ul id="sppdArsipSortableList"
                            data-sppd-id="<?= $selId ?>"
                            data-reorder-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_reorder')) ?>"
                            class="space-y-2.5">
                            <?php foreach ($berkasList as $bIdx => $b): ?>
                                <?php
                                $bId = (int) $b['id_berkas'];
                                $bJenis = (string) ($b['jenis_dokumen'] ?? 'lainnya');
                                $viewUrl = AppUrlHelper::url('?action=file_view&scope=sppd&id=' . $bId . '&inline=1');
                                $dlUrl = AppUrlHelper::url('?action=file_view&scope=sppd&id=' . $bId . '&variant=download');
                                ?>
                                <li data-berkas-id="<?= $bId ?>"
                                    class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/70 sm:flex-row sm:items-center">
                                    <div class="flex min-w-0 flex-1 items-start gap-3">
                                        <button type="button"
                                                data-drag-handle
                                                title="Geser untuk mengubah urutan PDF"
                                                aria-label="Geser urutan berkas"
                                                class="mt-0.5 flex h-8 w-7 shrink-0 cursor-grab items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-400 hover:text-slate-700 active:cursor-grabbing dark:border-slate-700 dark:bg-slate-900">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8M8 15h8"/></svg>
                                        </button>
                                        <span data-order-badge
                                              class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-900 font-mono text-xs font-bold text-white tabular-nums dark:bg-slate-100 dark:text-slate-900">
                                            <?= $bIdx + 1 ?>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="rounded border px-2 py-0.5 text-[10px] font-bold <?= SecurityHelper::e($jenisPillStyles[$bJenis] ?? $jenisPillStyles['lainnya']) ?>">
                                                    <?= SecurityHelper::e((string) ($b['jenis_label'] ?? strtoupper($bJenis))) ?>
                                                </span>
                                                <?php if (!empty($b['nomor_dokumen'])): ?>
                                                    <span class="font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                                                        <?= SecurityHelper::e((string) $b['nomor_dokumen']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($b['tgl_dokumen'])): ?>
                                                    <span class="font-mono text-[10px] text-slate-400">
                                                        <?= SecurityHelper::e(DateHelper::formatIndoSingkat((string) $b['tgl_dokumen'])) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-1 truncate text-xs font-bold text-slate-900 dark:text-white">
                                                <?= SecurityHelper::e((string) ($b['judul'] ?? '-')) ?>
                                            </div>
                                            <div class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                                                <?= SecurityHelper::e((string) ($b['nama_file_asli'] ?? '')) ?>
                                                &middot; <?= SecurityHelper::e($formatBytes((int) ($b['file_size'] ?? 0))) ?>
                                                &middot; <?= !empty($b['is_pdf']) ? 'PDF' : 'Gambar' ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 flex-wrap items-center gap-1.5 sm:justify-end">
                                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-900">
                                            <button type="button" data-move-up aria-label="Naikkan urutan"
                                                    class="px-1.5 py-1 text-slate-500 hover:text-slate-900 disabled:opacity-30 dark:hover:text-white">&uarr;</button>
                                            <button type="button" data-move-down aria-label="Turunkan urutan"
                                                    class="border-l border-slate-200 px-1.5 py-1 text-slate-500 hover:text-slate-900 disabled:opacity-30 dark:border-slate-700 dark:hover:text-white">&darr;</button>
                                        </div>
                                        <button type="button"
                                                data-preview-url="<?= SecurityHelper::e($viewUrl) ?>"
                                                data-preview-title="<?= SecurityHelper::e((string) ($b['judul'] ?? 'Pratinjau Berkas')) ?>"
                                                data-preview-type="<?= !empty($b['is_pdf']) ? 'pdf' : 'image' ?>"
                                                class="tbl-btn-sky">
                                            Pratinjau
                                        </button>
                                        <a href="<?= SecurityHelper::e($dlUrl) ?>" class="tbl-btn-neutral">Unduh</a>
                                        <button type="button"
                                                data-edit-meta
                                                data-id-berkas="<?= $bId ?>"
                                                data-id-sppd="<?= $selId ?>"
                                                data-jenis="<?= SecurityHelper::e($bJenis) ?>"
                                                data-nomor="<?= SecurityHelper::e((string) ($b['nomor_dokumen'] ?? '')) ?>"
                                                data-tgl="<?= SecurityHelper::e((string) ($b['tgl_dokumen'] ?? '')) ?>"
                                                data-judul="<?= SecurityHelper::e((string) ($b['judul'] ?? '')) ?>"
                                                data-keterangan="<?= SecurityHelper::e((string) ($b['keterangan'] ?? '')) ?>"
                                                class="tbl-btn-neutral">
                                            Edit
                                        </button>
                                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_delete')) ?>"
                                              method="POST"
                                              data-confirm-title="Hapus Berkas Arsip?"
                                              data-confirm-text="<?= SecurityHelper::e('Hapus berkas ' . (string) ($b['judul'] ?? '') . ' dari arsip perjalanan dinas ini?') ?>"
                                              data-confirm-btn="Ya, Hapus">
                                            <?= CsrfHelper::field() ?>
                                            <input type="hidden" name="id_berkas" value="<?= $bId ?>">
                                            <input type="hidden" name="id_sppd" value="<?= $selId ?>">
                                            <button type="submit" class="tbl-btn-danger">Hapus</button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Geser ikon garis atau gunakan tombol &uarr; / &darr; untuk mengatur urutan halaman sebelum mengunduh PDF gabungan.
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Right: Upload Form -->
                <div class="lg:col-span-5">
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_upload')) ?>"
                          method="POST"
                          enctype="multipart/form-data"
                          class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_sppd" value="<?= $selId ?>">

                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Unggah Berkas Pendukung</h3>

                        <div>
                            <label for="up_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Dokumen <span class="text-rose-500">*</span></label>
                            <select id="up_jenis" name="jenis_dokumen" required data-modal-picker="off"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                <?php foreach (SPPD_ARSIP_JENIS_LABELS as $jKey => $jLabel): ?>
                                    <option value="<?= SecurityHelper::e($jKey) ?>" <?= $defaultJenis === $jKey ? 'selected' : '' ?>>
                                        <?= SecurityHelper::e($jLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="up_nomor" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Dokumen</label>
                                <input type="text" id="up_nomor" name="nomor_dokumen" maxlength="120"
                                       placeholder="Mis. 260192837461"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="up_tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Dokumen</label>
                                <input type="date" id="up_tgl" name="tgl_dokumen" value="<?= SecurityHelper::e($todayWita) ?>"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div>
                            <label for="up_judul" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Berkas</label>
                            <input type="text" id="up_judul" name="judul" maxlength="200"
                                   placeholder="Opsional — otomatis mengikuti jenis & nomor"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        </div>

                        <div>
                            <label for="up_ket" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan</label>
                            <input type="text" id="up_ket" name="keterangan" maxlength="255"
                                   placeholder="Catatan singkat (opsional)"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        </div>

                        <div>
                            <label for="up_file" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">File PDF / JPG / PNG (Maks. 20 MB) <span class="text-rose-500">*</span></label>
                            <input type="file" id="up_file" name="file_berkas" required
                                   accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-slate-900 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:file:bg-slate-700">
                        </div>

                        <button type="submit" class="btn-role w-full text-xs font-bold">
                            Unggah Berkas
                        </button>
                    </form>
                </div>
            </div>
        </section>
    <?php else: ?>
        <!-- KPI Cards (Daftar Arsip SPPD Selesai) -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total SPPD Selesai</div>
                        <div class="mt-1 font-mono text-2xl font-extrabold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total_selesai'] ?></div>
                    </div>
                    <span class="rounded-xl bg-slate-100 p-2 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                    <?= (int) $stats['total_berkas'] ?> total berkas tersimpan
                </div>
            </div>

            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Sudah Ada Berkas</div>
                        <div class="mt-1 font-mono text-2xl font-extrabold text-emerald-700 tabular-nums dark:text-emerald-400"><?= (int) $stats['sudah_berkas'] ?></div>
                    </div>
                    <span class="rounded-xl bg-emerald-50 p-2 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                    <?php $pctDone = $stats['total_selesai'] > 0 ? round(($stats['sudah_berkas'] / $stats['total_selesai']) * 100, 1) : 0.0; ?>
                    <?= number_format($pctDone, 1, ',', '.') ?>% terarsipkan
                </div>
            </div>

            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Belum Ada Berkas</div>
                        <div class="mt-1 font-mono text-2xl font-extrabold text-amber-600 tabular-nums dark:text-amber-400"><?= (int) $stats['belum_berkas'] ?></div>
                    </div>
                    <span class="rounded-xl bg-amber-50 p-2 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-[11px] text-slate-500 dark:text-slate-400">Belum memiliki lampiran file</div>
            </div>

            <div class="sikeu-kpi">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Nilai SPPD</div>
                        <div class="mt-1 font-mono text-xl font-extrabold text-slate-900 tabular-nums dark:text-white"><?= SecurityHelper::e($formatRupiah((float) $stats['total_nominal'])) ?></div>
                    </div>
                    <span class="rounded-xl bg-sky-50 p-2 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1m9-9a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-[11px] text-slate-500 dark:text-slate-400">Akumulasi perjalanan selesai</div>
            </div>
        </section>

        <!-- Completed Trips Table (Data Table Pro) -->
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Perjalanan Dinas Selesai</h2>
                <form method="GET" action="<?= SecurityHelper::e(AppUrlHelper::url('')) ?>" class="flex items-center gap-2">
                    <input type="hidden" name="page" value="sppd_arsip">
                    <label for="arsip_tahun_filter" class="text-xs font-medium text-slate-500 dark:text-slate-400">Tahun</label>
                    <select id="arsip_tahun_filter" name="tahun" data-modal-picker="off" data-auto-submit
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs font-semibold dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <option value="">Semua Tahun</option>
                        <?php foreach ($tahunList as $yr): ?>
                            <option value="<?= (int) $yr ?>" <?= (int) $yr === $activeTahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php
            $dtId = 'tableSppdArsip';
            $dtSearchPlaceholder = 'Cari nomor SPT, tujuan, pegawai, atau SPTJM...';
            $dtFilters = [
                ['key' => 'kategori', 'label' => 'Kategori', 'options' => SPPD_KATEGORI_LABELS],
                ['key' => 'mekanisme', 'label' => 'Mekanisme', 'options' => $mekanismeOptions],
            ];
            if ($activeTahun === 0) {
                $dtFilters[] = ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOptions];
            }
            $dtPills = [
                'key' => 'berkas',
                'items' => [
                    ['value' => 'ALL', 'label' => 'Semua'],
                    ['value' => 'ada', 'label' => 'Sudah Ada Berkas'],
                    ['value' => 'belum', 'label' => 'Belum Ada Berkas'],
                ],
            ];
            $dtSelectable = false;
            $dtPageSize = 15;
            $dtColumns = [
                ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
                ['label' => 'Nomor SPT / Tujuan', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Mekanisme', 'sortable' => true, 'type' => 'text'],
                ['label' => 'Berkas', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
                ['label' => 'Total Biaya', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
                ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right'],
            ];
            $dtEmptyText = 'Belum ada perjalanan dinas berstatus Selesai.';
            require SARSIP_ROOT . '/views/components/datatable_pro.php';
            ?>
        </section>
    <?php endif; ?>
</div>

<!-- Preview Dialog -->
<dialog id="modalArsipPreview"
        class="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
        <h3 id="previewArsipTitle" class="truncate text-sm font-bold text-slate-900 dark:text-white">Pratinjau Berkas</h3>
        <div class="flex items-center gap-2">
            <a id="previewArsipNewTab" href="#" target="_blank" rel="noopener" class="btn-secondary">Buka Tab Baru</a>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">&times;</button>
        </div>
    </div>
    <div id="previewArsipBody" class="flex min-h-[70vh] items-center justify-center bg-slate-100 p-2 dark:bg-slate-950"></div>
</dialog>

<!-- Edit Metadata Dialog -->
<dialog id="modalArsipEditMeta"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sppd_arsip_update_meta')) ?>" method="POST" class="p-5 space-y-3">
        <?= CsrfHelper::field() ?>
        <input type="hidden" id="edit_id_berkas" name="id_berkas" value="">
        <input type="hidden" id="edit_id_sppd" name="id_sppd" value="">

        <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Edit Metadata Berkas</h3>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div>
            <label for="edit_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Dokumen</label>
            <select id="edit_jenis" name="jenis_dokumen" required data-modal-picker="off"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <?php foreach (SPPD_ARSIP_JENIS_LABELS as $jKey => $jLabel): ?>
                    <option value="<?= SecurityHelper::e($jKey) ?>"><?= SecurityHelper::e($jLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="edit_nomor" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Dokumen</label>
                <input type="text" id="edit_nomor" name="nomor_dokumen" maxlength="120"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="edit_tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal</label>
                <input type="date" id="edit_tgl" name="tgl_dokumen"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div>
            <label for="edit_judul" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Berkas</label>
            <input type="text" id="edit_judul" name="judul" required maxlength="200"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="edit_ket" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan</label>
            <input type="text" id="edit_ket" name="keterangan" maxlength="255"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-dialog-close class="btn-secondary">Batal</button>
            <button type="submit" class="btn-role text-xs font-bold">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
