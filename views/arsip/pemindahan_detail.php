<?php
declare(strict_types=1);

$ba = is_array($ba ?? null) ? $ba : [];
$eligibleBerkas = is_array($eligibleBerkas ?? null) ? $eligibleBerkas : [];
$isDraft = !empty($isDraft);
$hasExcelService = !empty($hasExcelService);

$idBa = (int) ($ba['id_pemindahan'] ?? 0);
$nomorBa = (string) ($ba['nomor_ba'] ?? '-');
$tglBa = (string) ($ba['tgl_pemindahan'] ?? '');
$tahunPel = (int) ($ba['tahun_pelaporan'] ?? 0);
$lokasi = (string) ($ba['lokasi_tujuan'] ?? '');
$keterangan = (string) ($ba['keterangan'] ?? '');
$berkasList = is_array($ba['berkas'] ?? null) ? $ba['berkas'] : [];
$selectedIds = array_map(static fn (array $b): int => (int) $b['id_berkas'], $berkasList);

$pegawaiApiUrl = AppUrlHelper::url('?api=pegawai_search_arsip');
$canvasUrl = AppUrlHelper::url('?page=doc_canvas&doc_type=arsip_ba_pemindahan&ref_id=' . $idBa);
$docxUrl = AppUrlHelper::url('?action=canvas_export_docx&doc_type=arsip_ba_pemindahan&ref_id=' . $idBa . '&sub_id=0');
$lampiranBerkasUrl = AppUrlHelper::url('?page=cetak_lampiran_pemindahan&id=' . $idBa);
$lampiranIsiUrl = AppUrlHelper::url('?page=cetak_lampiran_pemindahan&id=' . $idBa . '&mode=isi');
$exportXlsxUrl = AppUrlHelper::url('?action=export_pemindahan_xlsx&id=' . $idBa);
$updateUrl = AppUrlHelper::url('?action=pemindahan_update');
$sahkanUrl = AppUrlHelper::url('?action=pemindahan_sahkan');
$deleteUrl = AppUrlHelper::url('?action=pemindahan_delete');
?>

<div class="space-y-4">
    <!-- Top Header & Action Bar -->
    <div class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_pemindahan')) ?>"
                   class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    &larr; Kembali
                </a>
                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold <?= $isDraft ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300' : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300' ?>">
                    <?= $isDraft ? 'Draft (Dapat Diubah)' : 'Disahkan (Terkunci)' ?>
                </span>
            </div>
            <h2 class="mt-2 font-mono text-lg font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomorBa) ?></h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Tanggal <?= SecurityHelper::e(DateHelper::formatIndo($tglBa)) ?> &middot; Tahun Pelaporan <?= $tahunPel ?> &middot; Tujuan: <?= SecurityHelper::e($lokasi) ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e($canvasUrl) ?>"
               class="btn-role inline-flex items-center gap-1.5 text-xs">
                Editor Word-Canvas BA
            </a>
            <button type="button"
                    popovertarget="dd_ba_export"
                    aria-expanded="false"
                    class="btn-secondary action-dd-trigger h-9 px-3 text-xs">
                <span>Unduh / Cetak</span>
                <svg class="action-dd-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div id="dd_ba_export" popover="auto" data-action-dd-panel class="action-dd-panel w-60">
                <a href="<?= SecurityHelper::e($docxUrl) ?>" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-docx">DOCX</span>
                    <span class="min-w-0">
                        <span class="block">Unduh Word (.docx)</span>
                        <span class="action-dd-sub">Naskah Berita Acara</span>
                    </span>
                </a>
                <a href="<?= SecurityHelper::e($lampiranBerkasUrl) ?>" target="_blank" rel="noopener" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-pdf">PDF</span>
                    <span class="min-w-0">
                        <span class="block">Cetak Lampiran (PDF)</span>
                        <span class="action-dd-sub">Daftar berkas dipindahkan</span>
                    </span>
                </a>
                <a href="<?= SecurityHelper::e($lampiranIsiUrl) ?>" target="_blank" rel="noopener" class="action-dd-item">
                    <span class="action-dd-badge action-dd-badge-print">ISI</span>
                    <span class="min-w-0">
                        <span class="block">Lampiran Isi Berkas</span>
                        <span class="action-dd-sub">Rincian item dalam berkas</span>
                    </span>
                </a>
                <hr class="action-dd-sep" aria-hidden="true">
                <?php if ($hasExcelService): ?>
                    <a href="<?= SecurityHelper::e($exportXlsxUrl) ?>" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-xlsx">XLSX</span>
                        <span>Ekspor Excel (.xlsx)</span>
                    </a>
                <?php else: ?>
                    <button type="button" disabled title="Tersedia setelah layanan ArsipExcelExportService aktif" class="action-dd-item">
                        <span class="action-dd-badge action-dd-badge-xlsx">XLSX</span>
                        <span>Ekspor Excel (.xlsx)</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!$isDraft): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            Berita Acara ini sudah <strong>Disahkan</strong>. Metadata, daftar berkas, dan status pemindahan telah dikunci sebagai jejak audit kearsipan.
        </div>
    <?php else: ?>
        <div class="flex flex-wrap items-center justify-end gap-2">
            <button type="button" data-open-ba-edit
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Edit Metadata &amp; Berkas
            </button>
            <form action="<?= SecurityHelper::e($sahkanUrl) ?>" method="POST" class="inline"
                  data-confirm="Sahkan Berita Acara <?= SecurityHelper::e($nomorBa) ?>? Setelah disahkan, BA terkunci dan seluruh berkas berubah status menjadi Dipindahkan."
                  data-confirm-title="Sahkan Pemindahan Arsip"
                  data-confirm-ok="Ya, Sahkan">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="id_pemindahan" value="<?= $idBa ?>">
                <button type="submit"
                        <?= count($berkasList) === 0 ? 'disabled title="Tambahkan minimal 1 berkas terlebih dahulu"' : '' ?>
                        class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Sahkan Pemindahan
                </button>
            </form>
            <form action="<?= SecurityHelper::e($deleteUrl) ?>" method="POST" class="inline"
                  data-confirm="Hapus draft Berita Acara <?= SecurityHelper::e($nomorBa) ?>? Seluruh berkas akan dikembalikan ke status Inaktif."
                  data-confirm-title="Hapus Draft BA Pemindahan"
                  data-confirm-ok="Ya, Hapus"
                  data-confirm-danger="1">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="id_pemindahan" value="<?= $idBa ?>">
                <button type="submit"
                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                    Hapus Draft
                </button>
            </form>
        </div>
    <?php endif; ?>

    <!-- KPI Summary -->
    <div class="kpi-strip grid-cols-2 sm:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Jumlah Berkas</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= (int) ($ba['jumlah_berkas'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Item Arsip</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= (int) ($ba['total_item'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Lembar</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= (int) ($ba['total_lembar'] ?? 0) ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kurun Waktu</div>
            <div class="mt-0.5 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($ba['kurun_waktu_label'] ?? '-')) ?></div>
        </div>
    </div>

    <!-- Signatories Grid -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Pihak Pertama (Penyerah)</div>
            <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($ba['pihak_pertama_nama'] ?? '-')) ?></div>
            <div class="text-xs text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($ba['pihak_pertama_jabatan'] ?? '-')) ?></div>
            <div class="mt-1 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e((string) ($ba['pihak_pertama_pangkat'] ?? '-')) ?> &middot; NIP <?= SecurityHelper::e((string) ($ba['pihak_pertama_nip'] ?? '-')) ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Pihak Kedua (Penerima)</div>
            <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($ba['pihak_kedua_nama'] ?? '-')) ?></div>
            <div class="text-xs text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) ($ba['pihak_kedua_jabatan'] ?? '-')) ?></div>
            <div class="mt-1 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e((string) ($ba['pihak_kedua_pangkat'] ?? '-')) ?> &middot; NIP <?= SecurityHelper::e((string) ($ba['pihak_kedua_nip'] ?? '-')) ?>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Mengetahui</div>
            <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) (($ba['mengetahui_nama'] ?? '') !== '' ? $ba['mengetahui_nama'] : ($settings['nama_pimpinan'] ?? '-'))) ?></div>
            <div class="text-xs text-slate-600 dark:text-slate-300"><?= SecurityHelper::e((string) (($ba['mengetahui_jabatan'] ?? '') !== '' ? $ba['mengetahui_jabatan'] : ($settings['jabatan_pimpinan'] ?? '-'))) ?></div>
            <div class="mt-1 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                NIP <?= SecurityHelper::e((string) (($ba['mengetahui_nip'] ?? '') !== '' ? $ba['mengetahui_nip'] : ($settings['nip_pimpinan'] ?? '-'))) ?>
            </div>
        </div>
    </div>

    <?php if ($keterangan !== ''): ?>
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-700 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300">
            <span class="font-bold">Keterangan:</span> <?= SecurityHelper::e($keterangan) ?>
        </div>
    <?php endif; ?>

    <!-- Attached Berkas Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Berkas Arsip Inaktif yang Dipindahkan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-2.5 text-center">No</th>
                        <th class="px-4 py-2.5">No. Berkas</th>
                        <th class="px-4 py-2.5">Kode Klasifikasi</th>
                        <th class="px-4 py-2.5">Judul Berkas</th>
                        <th class="px-4 py-2.5 text-center">Kurun Waktu</th>
                        <th class="px-4 py-2.5 text-center">Item / Lbr</th>
                        <th class="px-4 py-2.5 text-center">SKKAAD</th>
                        <th class="px-4 py-2.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if ($berkasList === []): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center italic text-slate-500 dark:text-slate-400">
                                Belum ada berkas arsip yang dimasukkan ke dalam Berita Acara ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($berkasList as $b): ?>
                            <tr>
                                <td class="px-4 py-2.5 text-center font-mono"><?= (int) ($b['no_urut_pindah'] ?? 1) ?></td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-mono font-bold text-slate-900 dark:text-white">
                                    <?= SecurityHelper::e($b['grup_primer'] . ' #' . $b['no_berkas']) ?>
                                    <div class="text-[10px] font-normal text-slate-400">TA <?= (int) $b['tahun_berkas'] ?></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-mono text-slate-700 dark:text-slate-300">
                                    <?= SecurityHelper::e((string) $b['kode_klasifikasi']) ?>
                                </td>
                                <td class="max-w-sm px-4 py-2.5">
                                    <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . (int) $b['id_berkas'])) ?>"
                                       class="font-semibold text-slate-900 hover:text-role-primary dark:text-white">
                                        <?= SecurityHelper::e((string) $b['judul_berkas']) ?>
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-center font-mono"><?= SecurityHelper::e((string) $b['kurun_waktu_label']) ?></td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-center tabular-nums"><?= (int) $b['jumlah_item'] ?> / <?= (int) $b['total_lembar'] ?></td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-center"><?= SecurityHelper::e((string) $b['skkaad']) ?></td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-center">
                                    <?php
                                    $bStRaw = (string) ($b['status_penyusutan'] ?? '');
                                    $bStLabel = match ($bStRaw) {
                                        'usul_pindah' => 'Usul Pindah',
                                        'dipindahkan' => 'Dipindahkan',
                                        'inaktif' => 'Inaktif',
                                        'usul_musnah' => 'Usul Musnah',
                                        'musnah' => 'Musnah',
                                        'permanen' => 'Permanen',
                                        'aktif' => 'Aktif',
                                        default => ucfirst(str_replace('_', ' ', $bStRaw)),
                                    };
                                    ?>
                                    <span class="rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <?= SecurityHelper::e($bStLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isDraft): ?>
    <!-- Edit Draft Modal -->
    <dialog id="ba-edit-modal"
            data-pegawai-api="<?= SecurityHelper::e($pegawaiApiUrl) ?>"
            class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <form action="<?= SecurityHelper::e($updateUrl) ?>" method="POST" class="flex max-h-[88vh] flex-col">
            <?= CsrfHelper::field() ?>
            <input type="hidden" name="id_pemindahan" value="<?= $idBa ?>">

            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Edit Draft Berita Acara Pemindahan</h2>
                <button type="button" data-dialog-close aria-label="Tutup dialog"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto px-6 py-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="edit-ba-nomor" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Berita Acara *</label>
                        <input type="text" id="edit-ba-nomor" name="nomor_ba" required maxlength="120" value="<?= SecurityHelper::e($nomorBa) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="edit-ba-tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Pelaporan</label>
                        <input type="number" id="edit-ba-tahun" name="tahun_pelaporan" min="2000" max="2155" value="<?= $tahunPel ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="edit-ba-tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pemindahan *</label>
                        <input type="date" id="edit-ba-tgl" name="tgl_pemindahan" required value="<?= SecurityHelper::e($tglBa) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label for="edit-ba-lokasi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi / Unit Tujuan</label>
                        <input type="text" id="edit-ba-lokasi" name="lokasi_tujuan" maxlength="150" value="<?= SecurityHelper::e($lokasi) ?>"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <fieldset class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                    <legend class="px-2 text-xs font-bold text-slate-700 dark:text-slate-200">Pihak Pertama (Yang Menyerahkan)</legend>
                    <input type="hidden" name="pihak_pertama_pegawai_id" id="ep1-pegawai-id" value="<?= SecurityHelper::e((string) ($ba['pihak_pertama_pegawai_id'] ?? '')) ?>">
                    <div class="mb-2 flex items-center justify-end gap-2">
                        <button type="button" data-pick-pegawai="ep1" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Pilih dari Pegawai</button>
                        <button type="button" data-clear-pegawai="ep1" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Input Manual</button>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <input type="text" name="pihak_pertama_nama" id="ep1-nama" required maxlength="150" value="<?= SecurityHelper::e((string) ($ba['pihak_pertama_nama'] ?? '')) ?>" placeholder="Nama lengkap *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="pihak_pertama_nip" id="ep1-nip" maxlength="50" value="<?= SecurityHelper::e((string) ($ba['pihak_pertama_nip'] ?? '')) ?>" placeholder="NIP" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="pihak_pertama_pangkat" id="ep1-pangkat" maxlength="100" value="<?= SecurityHelper::e((string) ($ba['pihak_pertama_pangkat'] ?? '')) ?>" placeholder="Pangkat / Golongan" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="pihak_pertama_jabatan" id="ep1-jabatan" required maxlength="150" value="<?= SecurityHelper::e((string) ($ba['pihak_pertama_jabatan'] ?? '')) ?>" placeholder="Jabatan *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </fieldset>

                <fieldset class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                    <legend class="px-2 text-xs font-bold text-slate-700 dark:text-slate-200">Pihak Kedua (Yang Menerima / Unit Kearsipan)</legend>
                    <input type="hidden" name="pihak_kedua_pegawai_id" id="ep2-pegawai-id" value="<?= SecurityHelper::e((string) ($ba['pihak_kedua_pegawai_id'] ?? '')) ?>">
                    <div class="mb-2 flex items-center justify-end gap-2">
                        <button type="button" data-pick-pegawai="ep2" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Pilih dari Pegawai</button>
                        <button type="button" data-clear-pegawai="ep2" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Penerima Eksternal Manual</button>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <input type="text" name="pihak_kedua_nama" id="ep2-nama" required maxlength="150" value="<?= SecurityHelper::e((string) ($ba['pihak_kedua_nama'] ?? '')) ?>" placeholder="Nama lengkap *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="pihak_kedua_nip" id="ep2-nip" maxlength="50" value="<?= SecurityHelper::e((string) ($ba['pihak_kedua_nip'] ?? '')) ?>" placeholder="NIP" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="pihak_kedua_pangkat" id="ep2-pangkat" maxlength="100" value="<?= SecurityHelper::e((string) ($ba['pihak_kedua_pangkat'] ?? '')) ?>" placeholder="Pangkat / Golongan" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="pihak_kedua_jabatan" id="ep2-jabatan" required maxlength="150" value="<?= SecurityHelper::e((string) ($ba['pihak_kedua_jabatan'] ?? '')) ?>" placeholder="Jabatan *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </fieldset>

                <fieldset class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                    <legend class="px-2 text-xs font-bold text-slate-700 dark:text-slate-200">Mengetahui</legend>
                    <input type="hidden" name="mengetahui_pegawai_id" id="emk-pegawai-id" value="<?= SecurityHelper::e((string) ($ba['mengetahui_pegawai_id'] ?? '')) ?>">
                    <div class="mb-2 flex items-center justify-end gap-2">
                        <button type="button" data-pick-pegawai="emk" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Pilih dari Pegawai</button>
                        <button type="button" data-clear-pegawai="emk" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Input Manual</button>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <input type="text" name="mengetahui_nama" id="emk-nama" maxlength="150" value="<?= SecurityHelper::e((string) ($ba['mengetahui_nama'] ?? '')) ?>" placeholder="Nama lengkap" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="mengetahui_nip" id="emk-nip" maxlength="50" value="<?= SecurityHelper::e((string) ($ba['mengetahui_nip'] ?? '')) ?>" placeholder="NIP" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="mengetahui_pangkat" id="emk-pangkat" maxlength="100" value="<?= SecurityHelper::e((string) ($ba['mengetahui_pangkat'] ?? '')) ?>" placeholder="Pangkat / Golongan" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <input type="text" name="mengetahui_jabatan" id="emk-jabatan" maxlength="150" value="<?= SecurityHelper::e((string) ($ba['mengetahui_jabatan'] ?? '')) ?>" placeholder="Jabatan" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                </fieldset>

                <div>
                    <label for="edit-ba-ket" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Tambahan</label>
                    <textarea id="edit-ba-ket" name="keterangan" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e($keterangan) ?></textarea>
                </div>

                <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Pilih Berkas Arsip Inaktif (<?= count($eligibleBerkas) ?>)</span>
                        <input type="search" id="edit-berkas-filter" placeholder="Saring berkas..."
                               class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    </div>
                    <div class="max-h-48 space-y-1.5 overflow-y-auto pr-1">
                        <?php foreach ($eligibleBerkas as $eb): ?>
                            <?php
                            $ebId = (int) $eb['id_berkas'];
                            $ebLabel = $eb['grup_primer'] . ' #' . $eb['no_berkas'] . ' (' . $eb['tahun_berkas'] . ') — ' . $eb['judul_berkas'];
                            $checked = in_array($ebId, $selectedIds, true);
                            ?>
                            <label data-edit-berkas-item="<?= SecurityHelper::e(strtolower($ebLabel . ' ' . $eb['kode_klasifikasi'])) ?>"
                                   class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800/70">
                                <input type="checkbox" name="berkas_ids[]" value="<?= $ebId ?>" <?= $checked ? 'checked' : '' ?> class="mt-0.5 rounded border-slate-300">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-slate-800 dark:text-slate-100"><?= SecurityHelper::e($ebLabel) ?></span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                        <?= SecurityHelper::e($eb['kode_klasifikasi']) ?> &middot; Kurun <?= SecurityHelper::e($eb['kurun_waktu_label']) ?> &middot; <?= (int) $eb['jumlah_item'] ?> item / <?= (int) $eb['total_lembar'] ?> lbr
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-6 py-3.5 dark:border-slate-800">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
                <button type="submit" class="btn-role text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <dialog id="ba-detail-pegawai-picker"
            class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <div class="flex max-h-[80vh] flex-col">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pilih Pegawai</h3>
                <button type="button" data-dialog-close aria-label="Tutup pencarian" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                <input type="search" id="bad-picker-search" placeholder="Cari nama, NIP, jabatan..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                <button type="button" id="bad-picker-go" class="btn-role px-3 py-2 text-xs">Cari</button>
            </div>
            <div id="bad-picker-list" class="min-h-[180px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3"></div>
            <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3 dark:border-slate-800">
                <span id="bad-picker-info" class="text-[11px] tabular-nums text-slate-500"></span>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="bad-picker-prev" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">Sebelumnya</button>
                    <span id="bad-picker-page" class="px-1 font-mono text-[11px]">1 / 1</span>
                    <button type="button" id="bad-picker-next" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">Berikutnya</button>
                </div>
            </div>
        </div>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const editModal = document.getElementById('ba-edit-modal');
        const pickerModal = document.getElementById('ba-detail-pegawai-picker');
        const pegawaiApi = editModal ? (editModal.getAttribute('data-pegawai-api') || '') : '';
        const pSearch = document.getElementById('bad-picker-search');
        const pList = document.getElementById('bad-picker-list');
        const pInfo = document.getElementById('bad-picker-info');
        const pPage = document.getElementById('bad-picker-page');
        const pPrev = document.getElementById('bad-picker-prev');
        const pNext = document.getElementById('bad-picker-next');
        const bFilter = document.getElementById('edit-berkas-filter');
        let activePrefix = 'ep1';
        let curPage = 1;
        let totalPages = 1;
        let timer = null;

        function makeEl(tag, cls, text) {
            const el = document.createElement(tag);
            if (cls) el.className = cls;
            if (text !== undefined && text !== null) el.textContent = String(text);
            return el;
        }

        function renderMessage(text) {
            if (!pList) return;
            pList.replaceChildren(
                makeEl('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400', text)
            );
        }

        function loadPegawai(page) {
            curPage = Math.max(1, page);
            const q = pSearch ? (pSearch.value || '').trim() : '';
            const sep = pegawaiApi.indexOf('?') === -1 ? '?' : '&';
            const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
            renderMessage('Memuat data pegawai...');
            fetcher(pegawaiApi + sep + new URLSearchParams({ q: q, page: String(curPage), per_page: '10' }).toString(), { method: 'GET' })
                .then(function (r) {
                    if (!r.ok) throw new Error('Gagal memuat pegawai (HTTP ' + r.status + ').');
                    return r.json();
                })
                .then(function (data) {
                    const items = Array.isArray(data && data.items) ? data.items : [];
                    totalPages = Math.max(1, Number((data && data.total_pages) || 1));
                    pPage.textContent = curPage + ' / ' + totalPages;
                    pInfo.textContent = 'Total ' + Number((data && data.total) || 0) + ' pegawai';
                    pPrev.disabled = curPage <= 1;
                    pNext.disabled = curPage >= totalPages;
                    if (items.length === 0) {
                        renderMessage('Tidak ada pegawai ditemukan.');
                        return;
                    }
                    const frag = document.createDocumentFragment();
                    items.forEach(function (it) {
                        const btn = makeEl('button', 'flex w-full items-start justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2 text-left hover:border-role-primary dark:border-slate-700');
                        btn.type = 'button';
                        const left = makeEl('div', 'min-w-0 flex-1');
                        left.appendChild(makeEl('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
                        left.appendChild(makeEl('div', 'text-[11px] text-slate-500', [it.nip ? 'NIP ' + it.nip : '', it.jabatan || ''].filter(Boolean).join(' • ')));
                        btn.appendChild(left);
                        btn.appendChild(makeEl('span', 'text-[11px] font-semibold text-role-primary', 'Pilih'));
                        btn.addEventListener('click', function () {
                            document.getElementById(activePrefix + '-pegawai-id').value = String(it.id_pegawai || '');
                            document.getElementById(activePrefix + '-nama').value = String(it.nama_lengkap || '');
                            document.getElementById(activePrefix + '-nip').value = String(it.nip || '');
                            document.getElementById(activePrefix + '-pangkat').value = String(it.pangkat_golongan || '');
                            document.getElementById(activePrefix + '-jabatan').value = String(it.jabatan || '');
                            pickerModal.close();
                        });
                        frag.appendChild(btn);
                    });
                    pList.replaceChildren(frag);
                })
                .catch(function (err) {
                    if (pInfo) pInfo.textContent = '';
                    if (pPage) pPage.textContent = '1 / 1';
                    if (pPrev) pPrev.disabled = true;
                    if (pNext) pNext.disabled = true;
                    renderMessage(err && err.message ? err.message : 'Gagal memuat pegawai.');
                });
        }

        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-open-ba-edit]') && editModal) {
                editModal.showModal();
                return;
            }
            const pick = e.target.closest('[data-pick-pegawai]');
            if (pick && pickerModal) {
                activePrefix = pick.getAttribute('data-pick-pegawai') || 'ep1';
                if (pSearch) pSearch.value = '';
                pickerModal.showModal();
                loadPegawai(1);
                return;
            }
            const clearBtn = e.target.closest('[data-clear-pegawai]');
            if (clearBtn) {
                const p = clearBtn.getAttribute('data-clear-pegawai') || 'ep1';
                const idEl = document.getElementById(p + '-pegawai-id');
                const namaEl = document.getElementById(p + '-nama');
                if (idEl) idEl.value = '';
                if (namaEl) namaEl.focus();
            }
        });

        ['ep1', 'ep2', 'emk'].forEach(function (prefix) {
            const n = document.getElementById(prefix + '-nama');
            const i = document.getElementById(prefix + '-pegawai-id');
            if (n && i) n.addEventListener('input', function () { i.value = ''; });
        });

        if (bFilter) {
            bFilter.addEventListener('input', function () {
                const q = (bFilter.value || '').trim().toLowerCase();
                document.querySelectorAll('[data-edit-berkas-item]').forEach(function (el) {
                    const hay = el.getAttribute('data-edit-berkas-item') || '';
                    el.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
                });
            });
        }
        const goBtn = document.getElementById('bad-picker-go');
        if (goBtn) goBtn.addEventListener('click', function () { loadPegawai(1); });
        if (pSearch) {
            pSearch.addEventListener('input', function () {
                if (timer) clearTimeout(timer);
                timer = setTimeout(function () { loadPegawai(1); }, 260);
            });
        }
        if (pPrev) pPrev.addEventListener('click', function () { if (curPage > 1) loadPegawai(curPage - 1); });
        if (pNext) pNext.addEventListener('click', function () { if (curPage < totalPages) loadPegawai(curPage + 1); });

        [editModal, pickerModal].forEach(function (dlg) {
            if (!dlg) return;
            dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        });
    });
    </script>
<?php endif; ?>
