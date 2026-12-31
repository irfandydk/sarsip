<?php
declare(strict_types=1);

$kontrak = is_array($kontrak ?? null) ? $kontrak : [];
$isDeleted = !empty($isDeleted);
$canManageDeleted = !empty($canManageDeleted);
$canDeletePdf = !empty($canDeletePdf);
$pokokRows = is_array($pokokRows ?? null) ? $pokokRows : [];
$terminGroups = is_array($terminGroups ?? null) ? $terminGroups : [];
$allDocRows = is_array($allDocRows ?? null) ? $allDocRows : [];
$riwayatList = is_array($riwayatList ?? null) ? $riwayatList : [];
$phaseTimeline = is_array($phaseTimeline ?? null) ? $phaseTimeline : [];
$dataWarnings = is_array($dataWarnings ?? null) ? $dataWarnings : [];
$hasUnnumberedPokok = !empty($hasUnnumberedPokok);
$hasBulkDeletableNomor = false;
foreach ($allDocRows as $drBulk) {
    if (!empty($drBulk['can_delete_nomor']) && trim((string) ($drBulk['nomor_dokumen'] ?? '')) !== '') {
        $hasBulkDeletableNomor = true;
        break;
    }
}

$idKontrak = (int) ($kontrak['id_kontrak'] ?? 0);
$kel = is_array($kontrak['kelengkapan'] ?? null) ? $kontrak['kelengkapan'] : [];
$items = is_array($kontrak['items'] ?? null) ? $kontrak['items'] : [];
$terminList = is_array($kontrak['termin'] ?? null) ? $kontrak['termin'] : [];
$bentuk = strtoupper(trim((string) ($kontrak['bentuk_kontrak'] ?? 'SPK')));
$kat = (string) ($kontrak['kategori_pengadaan'] ?? 'jasa_lainnya');
$cara = (string) ($kontrak['cara_pembayaran'] ?? 'sekaligus');
$jmlTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
$isLockedKontrak = !empty($kontrak['is_kontrak_locked']);

$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$fmtRp = static fn (mixed $v): string => 'Rp ' . number_format((int) round((float) $v), 0, ',', '.');
$fmtTgl = static function (mixed $v): string {
    $s = trim((string) $v);
    if ($s === '' || $s === '0000-00-00') {
        return '-';
    }
    return PengadaanCalculationService::formatTglIndo($s);
};

$bentukBadge = match ($bentuk) {
    'KWT' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    'PERJ' => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    'SP' => 'border-cyan-200 bg-cyan-50 text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-300',
    default => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
};

$renderDocRow = static function (array $row, int $idx) use ($idKontrak, $isDeleted, $canDeletePdf, $e, $fmtTgl): void {
    $kode = (string) $row['kode_dokumen'];
    $nama = (string) $row['nama_dokumen'];
    $fase = (string) $row['fase'];
    $isNumbered = !empty($row['is_numbered']);
    $nomor = (string) ($row['nomor_dokumen'] ?? '');
    $canEditNomor = !empty($row['can_edit_nomor']);
    $canDeleteNomor = !empty($row['can_delete_nomor']) && $nomor !== '';
    $tgl = (string) ($row['tanggal_dokumen'] ?? '');
    $defaultTgl = (string) ($row['default_tanggal'] ?? '');
    $hasPdf = !empty($row['has_pdf']);
    $lockedGuard = !empty($row['locked_by_guard']);
    $guardMsg = (string) ($row['guard_message'] ?? '');
    $statusKey = (string) ($row['status_key'] ?? 'belum');
    $statusLabel = (string) ($row['status_label'] ?? 'Belum');
    $canvas = is_array($row['canvas'] ?? null) ? $row['canvas'] : null;
    $isLpp = !empty($row['is_lpp']);
    $fotoCount = (int) ($row['foto_count'] ?? 0);
    $namaJenis = (string) ($row['nama_jenis'] ?? '-');

    $badgeCls = match ($statusKey) {
        'pdf_sah' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
        'bernomor' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300',
        'non_nomor' => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
        default => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    };
    $zebra = ($idx % 2 === 1) ? 'bg-slate-50/50 dark:bg-slate-800/25' : '';
    ?>
    <tr class="<?= $zebra ?> align-top transition hover:bg-slate-50 dark:hover:bg-slate-800/40" data-row-fase="<?= $e($fase) ?>">
        <td class="whitespace-nowrap px-3 py-3">
            <div class="inline-flex items-center gap-1.5">
                <span class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <?= $e($kode) ?>
                </span>
            </div>
            <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400"><?= $e($fase) ?></div>
        </td>

        <td class="min-w-[200px] px-3 py-3">
            <div class="text-xs font-bold text-slate-900 dark:text-white"><?= $e($nama) ?></div>
            <?php if (!$isNumbered): ?>
                <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">Tanpa penomoran surat</div>
            <?php else: ?>
                <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400"><?= $e($namaJenis) ?> &middot; <?= $e($row['klasifikasi'] ?? '-') ?></div>
            <?php endif; ?>
            <?php if ($lockedGuard): ?>
                <div class="mt-1 inline-flex items-center gap-1 rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300" title="<?= $e($guardMsg) ?>">
                    Terkunci — selesaikan termin sebelumnya
                </div>
            <?php endif; ?>
        </td>

        <td class="min-w-[190px] px-3 py-3">
            <?php if ($isNumbered): ?>
                <?php if ($nomor !== ''): ?>
                    <div class="flex items-start gap-2">
                        <?php if ($canDeleteNomor): ?>
                            <input type="checkbox"
                                   form="formBulkDeleteNomor"
                                   name="kode_dokumen[]"
                                   value="<?= $e($kode) ?>"
                                   class="pg-bulk-nomor-check mt-0.5 h-3.5 w-3.5 shrink-0 rounded border-slate-300 text-red-600 focus:ring-red-500"
                                   aria-label="Pilih nomor <?= $e($kode) ?> untuk dihapus massal">
                        <?php endif; ?>
                        <div class="font-mono text-[11px] font-semibold text-slate-900 dark:text-white"><?= $e($nomor) ?></div>
                    </div>
                <?php else: ?>
                    <div class="text-[11px] italic text-slate-600 dark:text-slate-400">Belum dialokasikan</div>
                <?php endif; ?>
                <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400"><?= $e($fmtTgl($tgl)) ?></div>
                <?php if ($canEditNomor || $canDeleteNomor): ?>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                        <?php if ($canEditNomor): ?>
                            <button type="button"
                                    data-alokasi-btn
                                    data-kode="<?= $e($kode) ?>"
                                    data-nama="<?= $e($nama) ?>"
                                    data-jenis="<?= $e($namaJenis) ?>"
                                    data-nomor="<?= $e($nomor) ?>"
                                    data-tanggal="<?= $e($defaultTgl) ?>"
                                    class="inline-flex items-center gap-1 rounded border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                <?= $nomor !== '' ? 'Edit Nomor' : 'Alokasikan Nomor' ?>
                            </button>
                        <?php endif; ?>
                        <?php if ($canDeleteNomor): ?>
                            <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_delete_nomor')) ?>"
                                  method="POST"
                                  class="inline"
                                  data-confirm="Hapus nomor dokumen <?= $e($kode) ?> (<?= $e($nomor) ?>)? Nomor surat terkait akan dilepas ke status Belum Dipakai bila tidak dirujuk modul lain."
                                  data-confirm-title="Hapus Nomor Dokumen"
                                  data-confirm-ok="Ya, Hapus Nomor"
                                  data-confirm-danger="1">
                                <?= CsrfHelper::field() ?>
                                <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
                                <input type="hidden" name="kode_dokumen" value="<?= $e($kode) ?>">
                                <button type="submit"
                                        class="inline-flex items-center gap-1 rounded border border-red-200 bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                                    Hapus Nomor
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif ($hasPdf): ?>
                    <span class="mt-1 inline-block text-[10px] font-medium text-emerald-700 dark:text-emerald-300">Terkunci PDF sah</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="text-[11px] text-slate-600 dark:text-slate-400">&mdash;</span>
                <?php if ($tgl !== ''): ?>
                    <div class="mt-0.5 font-mono text-[10px] text-slate-500 tabular-nums dark:text-slate-400"><?= $e($fmtTgl($tgl)) ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </td>

        <td class="whitespace-nowrap px-3 py-3 text-center">
            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold <?= $badgeCls ?>">
                <?= $e($statusLabel) ?>
            </span>
        </td>

        <td class="px-3 py-3 text-right">
            <div class="flex flex-wrap items-center justify-end gap-1.5">
                <?php if (is_array($canvas) && !empty($canvas['ready'])): ?>
                    <button type="button"
                            data-pg-preview-btn
                            data-preview-url="<?= $e($canvas['preview_url']) ?>"
                            data-preview-title="<?= $e($canvas['title']) ?>"
                            data-edit-url="<?= $e($canvas['url']) ?>"
                            data-docx-url="<?= $e($canvas['docx_url']) ?>"
                            class="tbl-btn-sky px-2 py-1 text-[11px]">
                        Pratinjau
                    </button>
                    <?php if (!empty($row['can_edit_canvas'])): ?>
                        <a href="<?= $e($canvas['url']) ?>" class="inline-flex h-7 items-center rounded-lg bg-emerald-700 px-2.5 text-[11px] font-semibold text-white transition hover:bg-emerald-800">
                            Edit Canvas
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php
                $hasMoreActions = (is_array($canvas) && !empty($canvas['ready']))
                    || ($hasPdf && $row['pdf_view_url'] !== '')
                    || !empty($row['can_upload_pdf'])
                    || ($hasPdf && $canDeletePdf && !$isDeleted)
                    || $isLpp;
                ?>
                <?php if ($hasMoreActions): ?>
                    <details class="relative inline-block text-left" data-pg-more>
                        <summary class="tbl-btn-neutral inline-flex h-7 cursor-pointer list-none items-center px-2 text-[11px]"
                                 aria-label="Aksi lainnya untuk dokumen <?= $e($kode) ?>">&#8943;</summary>
                        <div class="absolute right-0 z-40 mt-1 w-52 space-y-1 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl dark:border-slate-700 dark:bg-slate-900">
                            <?php if (is_array($canvas) && !empty($canvas['ready'])): ?>
                                <a href="<?= $e($canvas['pdf_url']) ?>" class="block rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Unduh PDF</a>
                                <a href="<?= $e($canvas['docx_url']) ?>" class="block rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Unduh Word (.docx)</a>
                            <?php endif; ?>
                            <?php if ($hasPdf && $row['pdf_view_url'] !== ''): ?>
                                <a href="<?= $e($row['pdf_view_url']) ?>" target="_blank" rel="noopener" class="block rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-500/10">Lihat PDF Sah</a>
                            <?php endif; ?>
                            <?php if (!empty($row['can_upload_pdf'])): ?>
                                <button type="button"
                                        data-upload-pdf-btn
                                        data-kode="<?= $e($kode) ?>"
                                        data-nama="<?= $e($nama) ?>"
                                        data-has-pdf="<?= $hasPdf ? '1' : '0' ?>"
                                        class="block w-full rounded-lg px-2.5 py-1.5 text-left text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <?= $hasPdf ? 'Ganti PDF' : 'Unggah PDF Sah' ?>
                                </button>
                            <?php endif; ?>
                            <?php if ($hasPdf && $canDeletePdf && !$isDeleted): ?>
                                <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_delete_pdf')) ?>"
                                      method="POST"
                                      data-confirm="Lepas PDF sah dokumen <?= $e($kode) ?> dari arsip aktif? File lama tetap tersimpan di Riwayat Arsip."
                                      data-confirm-title="Lepas PDF Sah"
                                      data-confirm-ok="Ya, Lepas"
                                      data-confirm-danger="1">
                                    <?= CsrfHelper::field() ?>
                                    <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
                                    <input type="hidden" name="kode_dokumen" value="<?= $e($kode) ?>">
                                    <button type="submit" class="block w-full rounded-lg px-2.5 py-1.5 text-left text-[11px] font-semibold text-red-700 hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-500/10">Hapus PDF</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($isLpp): ?>
                                <button type="button"
                                        data-foto-btn
                                        data-id-kontrak="<?= $idKontrak ?>"
                                        data-kode-laporan="<?= $e($kode) ?>"
                                        data-locked="<?= $isDeleted ? '1' : '0' ?>"
                                        class="block w-full rounded-lg px-2.5 py-1.5 text-left text-[11px] font-semibold text-indigo-700 hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-indigo-500/10">
                                    Kelola Foto (<span data-foto-count-badge="<?= $e($kode) ?>"><?= $fotoCount ?></span>)
                                </button>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php
};

$groupedItems = [];
foreach ($items as $it) {
    $cat = trim((string) ($it['kategori'] ?? '')) ?: 'Rincian Pekerjaan';
    $groupedItems[$cat][] = $it;
}

$apiUnusedUrl = AppUrlHelper::url('?api=pengadaan_nomor_unused');
$apiFotoListUrl = AppUrlHelper::url('?api=pengadaan_foto_list');
$apiFotoUploadUrl = AppUrlHelper::url('?api=pengadaan_foto_upload');
$apiFotoCaptionUrl = AppUrlHelper::url('?api=pengadaan_foto_caption');
$apiFotoDeleteUrl = AppUrlHelper::url('?api=pengadaan_foto_delete');
?>
<div class="space-y-4"
     id="pengadaanDetailRoot"
     data-id-kontrak="<?= $idKontrak ?>"
     data-api-unused="<?= $e($apiUnusedUrl) ?>"
     data-api-foto-list="<?= $e($apiFotoListUrl) ?>"
     data-api-foto-upload="<?= $e($apiFotoUploadUrl) ?>"
     data-api-foto-caption="<?= $e($apiFotoCaptionUrl) ?>"
     data-api-foto-delete="<?= $e($apiFotoDeleteUrl) ?>">

    <!-- 1. Header Ringkas -->
    <section class="surface-card p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md border px-2 py-0.5 text-[11px] font-bold <?= $bentukBadge ?>">
                        <?= $e(PengadaanKategoriService::BENTUK[$bentuk] ?? $bentuk) ?>
                    </span>
                    <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <?= $e(PengadaanKategoriService::KATEGORI[$kat] ?? $kat) ?>
                    </span>
                    <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        <?= $e(PengadaanKategoriService::METODE[$kontrak['metode_pemilihan'] ?? ''] ?? ($kontrak['metode_pemilihan'] ?? '-')) ?>
                    </span>
                    <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        <?= $cara === 'termin' ? 'Termin (' . $jmlTermin . 'x)' : 'Sekaligus' ?>
                    </span>
                    <?php if ($isDeleted): ?>
                        <span class="rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-[11px] font-bold text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300">
                            Dibatalkan
                        </span>
                    <?php endif; ?>
                    <?php if ($isLockedKontrak): ?>
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                            Terkunci PDF Sah
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white"><?= $e($kontrak['nama_pekerjaan'] ?? '-') ?></h2>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                    <span class="font-mono font-semibold text-slate-900 dark:text-white"><?= $e($kontrak['nomor_kontrak'] ?: 'Belum bernomor') ?></span>
                    <span>&middot;</span>
                    <span class="font-mono tabular-nums"><?= $e($fmtTgl($kontrak['tanggal_kontrak'] ?? '')) ?></span>
                    <span>&middot;</span>
                    <span>Penyedia: <strong class="text-slate-800 dark:text-slate-100"><?= $e($kontrak['nama_perusahaan'] ?: '-') ?></strong></span>
                    <span>&middot;</span>
                    <span>PPK: <?= $e($kontrak['ppk_nama'] ?: '-') ?></span>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak')) ?>" class="btn-secondary text-xs">
                    &larr; Kembali
                </a>

                <?php if (!$isDeleted && $hasUnnumberedPokok): ?>
                    <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_provision_all')) ?>"
                          method="POST"
                          class="inline"
                          data-confirm="Alokasikan otomatis seluruh nomor dokumen pokok yang belum bernomor dalam satu transaksi?"
                          data-confirm-title="Alokasikan Semua Nomor Pokok"
                          data-confirm-ok="Ya, Alokasikan">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
                        <button type="submit" class="btn-role text-xs">
                            Alokasikan Semua Nomor Pokok
                        </button>
                    </form>
                <?php endif; ?>

                <button type="button" id="btnOpenBulkZip" class="btn-secondary text-xs">
                    Unduh Massal ZIP
                </button>

                <?php if (!$isDeleted): ?>
                    <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak_form&id=' . $idKontrak)) ?>" class="btn-secondary text-xs">
                        Edit Kontrak
                    </a>
                    <?php if ($canManageDeleted): ?>
                        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_kontrak_delete')) ?>"
                              method="POST"
                              class="inline"
                              data-confirm="Batalkan paket kontrak ini? Nomor surat dan berkas arsip tetap tersimpan dan dapat dipulihkan."
                              data-confirm-title="Batalkan Paket Kontrak"
                              data-confirm-ok="Ya, Batalkan"
                              data-confirm-danger="1">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
                            <button type="submit" class="tbl-btn-danger py-2 px-3">Batalkan</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="kpi-strip mt-4 grid-cols-2 lg:grid-cols-4">
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nilai Kontrak</div>
                <div class="mt-0.5 font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= $e($fmtRp($kontrak['nilai_kontrak'] ?? 0)) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">DPP / PPN</div>
                <div class="mt-0.5 font-mono text-xs font-semibold text-slate-700 tabular-nums dark:text-slate-200"><?= $e($fmtRp($kontrak['dpp'] ?? 0)) ?> / <?= $e($fmtRp($kontrak['ppn'] ?? 0)) ?></div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nomor Dokumen</div>
                <div class="mt-0.5 font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($kel['total_bernomor'] ?? 0) ?>/<?= (int) ($kel['target_bernomor'] ?? 0) ?> (<?= (int) ($kel['persen_bernomor'] ?? 0) ?>%)</div>
            </div>
            <div class="kpi-cell">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Arsip PDF Sah</div>
                <div class="mt-0.5 font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($kel['total_pdf'] ?? 0) ?>/<?= (int) ($kel['target_bernomor'] ?? 0) ?></div>
            </div>
        </div>
    </section>

    <!-- 2. Indikator Kelengkapan Data -->
    <?php if ($dataWarnings !== []): ?>
        <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
            <div class="font-bold">Kelengkapan Data (Periksa Sebelum Cetak / Arsip)</div>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                <?php foreach ($dataWarnings as $warn): ?>
                    <?php
                    $wLower = strtolower($warn);
                    $warnLink = '';
                    $warnLabel = 'Perbaiki';
                    if (str_contains($wLower, 'npwp') || str_contains($wLower, 'bank') || str_contains($wLower, 'rekening') || str_contains($wLower, 'penyedia')) {
                        $warnLink = AppUrlHelper::url('?page=pengadaan_penyedia_detail&id=' . (int) ($kontrak['id_rekanan'] ?? 0));
                    } elseif (str_contains($wLower, 'akun') || str_contains($wLower, 'rincian') || str_contains($wLower, 'item') || str_contains($wLower, 'termin') || str_contains($wLower, 'tanggal')) {
                        $warnLink = AppUrlHelper::url('?page=pengadaan_kontrak_form&id=' . $idKontrak);
                    }
                    ?>
                    <li>
                        <?= $e($warn) ?>
                        <?php if ($warnLink !== ''): ?>
                            <a href="<?= $e($warnLink) ?>" class="ml-1 font-semibold underline hover:no-underline"><?= $e($warnLabel) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- 3. Timeline Fase Dokumen -->
    <?php if ($phaseTimeline !== []): ?>
        <section class="surface-card p-4">
            <div class="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Alur Dokumen per Fase</div>
            <?php
            $phGridCls = match (min(7, max(2, count($phaseTimeline)))) {
                2 => 'lg:grid-cols-2',
                3 => 'lg:grid-cols-3',
                4 => 'lg:grid-cols-4',
                5 => 'lg:grid-cols-5',
                6 => 'lg:grid-cols-6',
                default => 'lg:grid-cols-7',
            };
            ?>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 <?= $phGridCls ?>">
                <?php foreach ($phaseTimeline as $ph): ?>
                    <?php
                    $phCls = match ($ph['status']) {
                        'pdf_sah' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
                        'bernomor' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300',
                        'sebagian' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
                        'non_nomor' => 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300',
                        default => 'border-slate-200 bg-white text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400',
                    };
                    ?>
                    <div class="rounded-xl border px-3 py-2 <?= $phCls ?>">
                        <div class="truncate text-[11px] font-bold"><?= $e($ph['fase']) ?></div>
                        <div class="mt-0.5 flex items-center justify-between gap-1 text-[10px]">
                            <span class="font-semibold"><?= $e($ph['label']) ?></span>
                            <span class="font-mono tabular-nums"><?= (int) $ph['bernomor'] ?>/<?= (int) $ph['numbered_total'] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Tab Navigasi -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-slate-800" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-pg-tab="dokumen"
                class="pg-tab-btn rounded-t-lg border-b-2 border-emerald-700 px-4 py-2 text-xs font-bold text-emerald-700 dark:border-emerald-400 dark:text-emerald-300">
            Dokumen (<?= count($allDocRows) ?>)
        </button>
        <button type="button" role="tab" aria-selected="false" data-pg-tab="riwayat"
                class="pg-tab-btn rounded-t-lg border-b-2 border-transparent px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
            Riwayat Arsip (<?= count($riwayatList) ?>)
        </button>
        <button type="button" role="tab" aria-selected="false" data-pg-tab="rincian"
                class="pg-tab-btn rounded-t-lg border-b-2 border-transparent px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
            Rincian Item &amp; Termin
        </button>
    </div>

    <!-- TAB 1: DOKUMEN -->
    <div data-pg-panel="dokumen" class="space-y-4">
        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter fase dokumen">
            <?php foreach (['Semua', 'Persiapan', 'Pemilihan', 'Kontrak', 'Pelaksanaan', 'Serah Terima', 'Pembayaran'] as $faseChip): ?>
                <button type="button" data-phase-chip="<?= $e($faseChip) ?>"
                        class="rounded-full border px-2.5 py-1 text-[11px] font-semibold transition <?= $faseChip === 'Semua' ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' ?>">
                    <?= $e($faseChip) ?>
                </button>
            <?php endforeach; ?>
            <?php if (!$isDeleted): ?>
                <button type="button" id="btnBatchUploadPdf" class="ml-auto btn-secondary text-[11px]">Upload Massal PDF</button>
            <?php endif; ?>
        </div>
        <?php if ($hasBulkDeletableNomor): ?>
            <form id="formBulkDeleteNomor"
                  action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_bulk_delete_nomor')) ?>"
                  method="POST"
                  class="flex flex-wrap items-center gap-3 rounded-xl border border-red-200 bg-red-50/70 px-3 py-2.5 text-xs dark:border-red-500/30 dark:bg-red-500/10"
                  data-confirm="Hapus nomor dari semua dokumen yang dicentang? Nomor surat terkait akan dilepas ke status Belum Dipakai bila tidak dirujuk modul lain."
                  data-confirm-title="Hapus Nomor Terpilih"
                  data-confirm-ok="Ya, Hapus Terpilih"
                  data-confirm-danger="1">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
                <label class="inline-flex cursor-pointer items-center gap-2 font-semibold text-red-800 dark:text-red-200">
                    <input type="checkbox" id="pgBulkNomorSelectAll" class="h-3.5 w-3.5 rounded border-slate-300 text-red-600 focus:ring-red-500">
                    Pilih semua nomor yang dapat dihapus
                </label>
                <span id="bulkHapusNomorCount" class="text-[11px] font-medium text-slate-600 dark:text-slate-300">0 dokumen dipilih</span>
                <button type="submit" id="btnBulkHapusNomor" disabled
                        class="ml-auto inline-flex items-center gap-1 rounded-lg border border-red-300 bg-red-600 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Hapus Nomor Terpilih
                </button>
            </form>
        <?php endif; ?>
        <section class="surface-card overflow-visible p-0">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-200">
                    <?= $cara === 'termin' ? 'Dokumen Pokok' : 'Daftar Dokumen Paket' ?> (<?= count($pokokRows) ?>)
                </h3>
                <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                    <?= $e($fmtTgl($kontrak['tgl_mulai'] ?? '')) ?> &ndash; <?= $e($fmtTgl($kontrak['tgl_selesai'] ?? '')) ?>
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-3 py-2.5">Kode</th>
                            <th class="px-3 py-2.5">Nama Dokumen</th>
                            <th class="px-3 py-2.5">Nomor &amp; Tanggal</th>
                            <th class="px-3 py-2.5 text-center">Status</th>
                            <th class="px-3 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($pokokRows as $i => $row): ?>
                            <?php $renderDocRow($row, $i); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php foreach ($terminGroups as $tg): ?>
            <section class="surface-card overflow-visible p-0">
                <div class="flex flex-col gap-2 border-b border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-800 dark:text-slate-100">
                                <?= $e($tg['nama_termin']) ?> (Termin <?= $e($tg['romawi']) ?>)
                            </h3>
                            <span class="font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:text-slate-300">
                                <?= $e(number_format((float) $tg['persentase'], 2, ',', '.')) ?>% &middot; <?= $e($fmtRp($tg['nilai_pembayaran'])) ?>
                            </span>
                            <?php if (!empty($tg['locked'])): ?>
                                <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                                    Terkunci
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if ($tg['keterangan_milestone'] !== ''): ?>
                            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= $e($tg['keterangan_milestone']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($tg['locked']) && $tg['guard_message'] !== ''): ?>
                            <div class="mt-1 text-[11px] text-amber-700 dark:text-amber-300"><?= $e($tg['guard_message']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if (!$isDeleted && empty($tg['locked']) && empty($tg['all_numbered'])): ?>
                        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_provision_termin')) ?>"
                              method="POST"
                              class="shrink-0"
                              data-confirm="Alokasikan otomatis nomor BAPP, BAST, dan BAP untuk Termin <?= $e($tg['romawi']) ?>?"
                              data-confirm-title="Alokasikan Nomor Termin <?= $e($tg['romawi']) ?>"
                              data-confirm-ok="Ya, Alokasikan">
                            <?= CsrfHelper::field() ?>
                            <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
                            <input type="hidden" name="termin_ke" value="<?= (int) $tg['termin_ke'] ?>">
                            <button type="submit" class="btn-role text-xs">
                                Alokasikan Termin <?= $e($tg['romawi']) ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                            <tr>
                                <th class="px-3 py-2.5">Kode</th>
                                <th class="px-3 py-2.5">Nama Dokumen</th>
                                <th class="px-3 py-2.5">Nomor &amp; Tanggal</th>
                                <th class="px-3 py-2.5 text-center">Status</th>
                                <th class="px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php foreach ($tg['rows'] as $i => $row): ?>
                                <?php $renderDocRow($row, $i); ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>

        <?php if (!empty($customTemplates)): ?>
            <section class="surface-card overflow-hidden p-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                    <div class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-200">Dokumen Kustom / Tambahan</div>
                    <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template')) ?>" class="text-[11px] font-semibold text-role-primary hover:underline">Kelola Template</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                            <tr>
                                <th class="px-3 py-2.5">Kode</th>
                                <th class="px-3 py-2.5">Nama Dokumen</th>
                                <th class="px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php foreach ($customTemplates as $ct): ?>
                                <?php
                                $ctId = (int) ($ct['id_template'] ?? 0);
                                $ctCanvas = '?page=doc_canvas&doc_type=pengadaan_custom&ref_id=' . $idKontrak . '&sub_id=' . $ctId;
                                ?>
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2.5 font-mono font-bold"><?= $e($ct['kode_dokumen'] ?? '-') ?></td>
                                    <td class="px-3 py-2.5"><?= $e($ct['nama_dokumen'] ?? '-') ?></td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="<?= $e(AppUrlHelper::url($ctCanvas . '&preview=1')) ?>" target="_blank" rel="noopener" class="tbl-btn-sky">Pratinjau</a>
                                            <a href="<?= $e(AppUrlHelper::url($ctCanvas)) ?>" class="tbl-btn-neutral">Edit Canvas</a>
                                            <a href="<?= $e(AppUrlHelper::url('?action=canvas_export_docx&doc_type=pengadaan_custom&ref_id=' . $idKontrak . '&sub_id=' . $ctId)) ?>" class="tbl-btn-neutral">Unduh Word (.docx)</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <!-- TAB 2: RIWAYAT ARSIP -->
    <div data-pg-panel="riwayat" class="hidden">
        <section class="surface-card overflow-hidden p-0">
            <div class="border-b border-slate-200 px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-700 dark:border-slate-800 dark:text-slate-200">
                Riwayat Arsip &amp; Perubahan Nomor
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-3 py-2.5">Waktu</th>
                            <th class="px-3 py-2.5">Kode</th>
                            <th class="px-3 py-2.5">Peristiwa</th>
                            <th class="px-3 py-2.5">Nomor &amp; Tanggal</th>
                            <th class="px-3 py-2.5">Alasan</th>
                            <th class="px-3 py-2.5">Dicatat Oleh</th>
                            <th class="px-3 py-2.5 text-right">Berkas Lama</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if ($riwayatList === []): ?>
                            <tr>
                                <td colspan="7" class="px-3 py-6 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada riwayat perubahan nomor atau arsip PDF.
                                </td>
                            </tr>
                        <?php else: foreach ($riwayatList as $idx => $rw): ?>
                            <?php
                            $idRiw = (int) ($rw['id_riwayat'] ?? 0);
                            $ev = (string) ($rw['peristiwa'] ?? '');
                            $evLabel = match ($ev) {
                                'ganti_pdf' => 'Ganti PDF',
                                'hapus' => 'Hapus PDF',
                                'ganti_nomor' => 'Ganti Nomor',
                                'hapus_nomor' => 'Hapus Nomor',
                                'pembersihan' => 'Pembersihan',
                                default => $ev !== '' ? ucwords(str_replace('_', ' ', $ev)) : '-',
                            };
                            $evCls = match ($ev) {
                                'ganti_pdf' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
                                'hapus' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300',
                                'ganti_nomor' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300',
                                'hapus_nomor' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300',
                                default => 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            };
                            $rwFile = trim((string) ($rw['file_pdf'] ?? ''));
                            $rwViewUrl = $rwFile !== '' ? AppUrlHelper::url('?action=file_view&scope=pengadaan_arsip&id=' . $idRiw . '&history=1') : '';
                            ?>
                            <tr class="<?= $idx % 2 === 1 ? 'bg-slate-50/50 dark:bg-slate-800/25' : '' ?>">
                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-[11px] tabular-nums"><?= $e($rw['dicatat_pada'] ?? '-') ?></td>
                                <td class="whitespace-nowrap px-3 py-2.5 font-mono font-bold"><?= $e($rw['kode_dokumen'] ?? '-') ?></td>
                                <td class="whitespace-nowrap px-3 py-2.5">
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold <?= $evCls ?>"><?= $e($evLabel) ?></span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-mono text-[11px]"><?= $e($rw['nomor_dokumen'] ?: '-') ?></div>
                                    <div class="font-mono text-[10px] text-slate-500 tabular-nums"><?= $e($fmtTgl($rw['tanggal_dokumen'] ?? '')) ?></div>
                                </td>
                                <td class="max-w-xs px-3 py-2.5 text-slate-600 dark:text-slate-300"><?= $e($rw['alasan'] ?: '-') ?></td>
                                <td class="whitespace-nowrap px-3 py-2.5"><?= $e($rw['dicatat_oleh_nama'] ?: '-') ?></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                                    <?php if ($rwViewUrl !== ''): ?>
                                        <a href="<?= $e($rwViewUrl) ?>" target="_blank" rel="noopener" class="tbl-btn-sky">Pratinjau Lama</a>
                                    <?php else: ?>
                                        <span class="text-slate-400">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- TAB 3: RINCIAN ITEM & TERMIN -->
    <div data-pg-panel="rincian" class="hidden space-y-4">
        <section class="surface-card overflow-hidden p-0">
            <div class="border-b border-slate-200 px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-700 dark:border-slate-800 dark:text-slate-200">
                Rincian Barang / Jasa (<?= count($items) ?> item)
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                        <tr>
                            <th class="px-3 py-2.5 text-center">No</th>
                            <th class="px-3 py-2.5">Uraian</th>
                            <th class="px-3 py-2.5">Volume</th>
                            <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                            <th class="px-3 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if ($groupedItems === []): ?>
                            <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Tidak ada rincian item terpisah.</td></tr>
                        <?php else:
                            $num = 1;
                            foreach ($groupedItems as $grpName => $grpRows): ?>
                                <?php if (count($groupedItems) > 1 || $grpName !== 'Rincian Pekerjaan'): ?>
                                    <tr class="bg-slate-100/70 dark:bg-slate-800/60">
                                        <td colspan="5" class="px-3 py-2 text-[11px] font-bold text-slate-800 dark:text-slate-200"><?= $e($grpName) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($grpRows as $idx => $it): ?>
                                    <tr class="<?= $idx % 2 === 1 ? 'bg-slate-50/50 dark:bg-slate-800/25' : '' ?>">
                                        <td class="px-3 py-2 text-center font-mono tabular-nums"><?= $num++ ?></td>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-slate-900 dark:text-white"><?= $e($it['nama_item'] ?? '') ?></div>
                                            <?php if (!empty($it['spesifikasi'])): ?>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= $e($it['spesifikasi']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2 font-mono tabular-nums"><?= $e($it['volume'] ?? 1) ?> <?= $e($it['satuan'] ?? '') ?></td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right font-mono tabular-nums"><?= $e($fmtRp($it['harga_satuan'] ?? 0)) ?></td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right font-mono font-semibold tabular-nums"><?= $e($fmtRp($it['total_harga'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot class="border-t border-slate-200 bg-slate-50 text-xs dark:border-slate-800 dark:bg-slate-800/60">
                        <tr>
                            <td colspan="4" class="px-3 py-2 text-right font-semibold text-slate-600 dark:text-slate-300">DPP</td>
                            <td class="px-3 py-2 text-right font-mono font-semibold tabular-nums"><?= $e($fmtRp($kontrak['dpp'] ?? 0)) ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-3 py-2 text-right font-semibold text-slate-600 dark:text-slate-300">PPN</td>
                            <td class="px-3 py-2 text-right font-mono font-semibold tabular-nums"><?= $e($fmtRp($kontrak['ppn'] ?? 0)) ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-3 py-2.5 text-right font-bold uppercase text-slate-800 dark:text-white">Total Nilai Kontrak</td>
                            <td class="px-3 py-2.5 text-right font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= $e($fmtRp($kontrak['nilai_kontrak'] ?? 0)) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <?php if ($terminList !== []): ?>
            <section class="surface-card overflow-hidden p-0">
                <div class="border-b border-slate-200 px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-700 dark:border-slate-800 dark:text-slate-200">
                    Jadwal Termin Pembayaran
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                            <tr>
                                <th class="px-3 py-2.5 text-center">Ke</th>
                                <th class="px-3 py-2.5">Nama Termin</th>
                                <th class="px-3 py-2.5 text-right">Persentase</th>
                                <th class="px-3 py-2.5 text-right">Nilai Pembayaran</th>
                                <th class="px-3 py-2.5">Milestone</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <?php foreach ($terminList as $idx => $tm): ?>
                                <tr class="<?= $idx % 2 === 1 ? 'bg-slate-50/50 dark:bg-slate-800/25' : '' ?>">
                                    <td class="px-3 py-2.5 text-center font-mono"><?= (int) ($tm['termin_ke'] ?? ($idx + 1)) ?></td>
                                    <td class="px-3 py-2.5 font-semibold"><?= $e($tm['nama_termin'] ?? '') ?></td>
                                    <td class="px-3 py-2.5 text-right font-mono tabular-nums"><?= $e(number_format((float) ($tm['persentase'] ?? 0), 2, ',', '.')) ?>%</td>
                                    <td class="px-3 py-2.5 text-right font-mono font-semibold tabular-nums"><?= $e($fmtRp($tm['nilai_pembayaran'] ?? 0)) ?></td>
                                    <td class="px-3 py-2.5"><?= $e($tm['keterangan_milestone'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<!-- Modal 1: Alokasikan / Edit Nomor -->
<dialog id="modalAlokasiNomor"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_provision')) ?>" method="POST" id="formAlokasiNomor" class="space-y-4 p-5">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
        <input type="hidden" name="kode_dokumen" id="alok_kode" value="">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Alokasikan / Edit Nomor</h3>
                <p id="alok_subtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div class="space-y-2">
            <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">Metode Penomoran</div>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700">
                <input type="radio" name="nomor_mode" value="auto" checked class="accent-emerald-700">
                <span class="font-semibold">Otomatis dari buku penomoran E-SAR</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700">
                <input type="radio" name="nomor_mode" value="existing" class="accent-emerald-700">
                <span class="font-semibold">Pilih nomor belum terpakai dari Buku Penomoran Surat</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700">
                <input type="radio" name="nomor_mode" value="manual" class="accent-emerald-700">
                <span class="font-semibold">Input nomor manual</span>
            </label>
        </div>

        <div id="alok_existing_wrap" class="hidden space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="alok_existing_id" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Eksisting Belum Terpakai</label>
                <button type="button" id="alok_open_picker" class="hidden rounded border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Cari via Modal
                </button>
            </div>
            <select name="existing_penomoran_id" id="alok_existing_id" data-modal-picker="off"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <option value="">-- Memuat daftar nomor... --</option>
            </select>
            <div id="alok_existing_selected" class="hidden rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 font-mono text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200"></div>
        </div>

        <div id="alok_manual_wrap" class="hidden space-y-1">
            <label for="alok_custom_nomor" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Dokumen Manual</label>
            <input type="text" name="custom_nomor" id="alok_custom_nomor" maxlength="100"
                   placeholder="Contoh: SPK-05/PL.04.03/XI/SARKDI-2026"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div>
            <label for="alok_tanggal" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Dokumen</label>
            <input type="date" name="tanggal_dokumen" id="alok_tanggal"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-900 focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan Nomor</button>
        </div>
    </form>
</dialog>

<!-- Modal 2: Unggah / Ganti PDF Sah -->
<dialog id="modalUploadPdf"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_upload_pdf')) ?>" method="POST" enctype="multipart/form-data" class="space-y-4 p-5">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
        <input type="hidden" name="kode_dokumen" id="up_pdf_kode" value="">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 id="up_pdf_title" class="text-base font-bold text-slate-900 dark:text-white">Unggah PDF Sah</h3>
                <p id="up_pdf_subtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div id="up_pdf_replace_note" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-200">
            Versi PDF sebelumnya akan dicatat otomatis ke <strong>Riwayat Arsip</strong> dan tidak dihapus.
        </div>

        <div>
            <label for="up_pdf_file" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Berkas PDF Bertanda Tangan (maks 20 MB) <span class="text-red-600 dark:text-red-400">*</span></label>
            <input type="file" name="file_pdf" id="up_pdf_file" accept=".pdf,application/pdf" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded file:border-0 file:bg-emerald-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        </div>

        <div>
            <label for="up_pdf_alasan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan / Alasan (opsional)</label>
            <input type="text" name="alasan" id="up_pdf_alasan" maxlength="255" placeholder="Mis. Hasil scan stempel basah"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Unggah PDF</button>
        </div>
    </form>
</dialog>

<!-- Modal 3: Unduh Massal ZIP -->
<dialog id="modalBulkZip"
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_bulk_zip')) ?>" method="POST" id="formBulkZip" class="space-y-4 p-5">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Unduh Massal ZIP</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pilih format keluaran dan dokumen yang akan dikemas.</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700">
                <input type="radio" name="mode" value="docx" checked class="accent-emerald-700">
                <span class="font-semibold">Word (.docx)</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700">
                <input type="radio" name="mode" value="arsip" class="accent-emerald-700">
                <span class="font-semibold">PDF Arsip Sah</span>
            </label>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-slate-700 dark:text-slate-300">Pilih Dokumen</span>
                <div class="flex items-center gap-2">
                    <button type="button" id="zipSelectAll" class="font-semibold text-emerald-700 hover:underline dark:text-emerald-300">Pilih Semua</button>
                    <button type="button" id="zipClearAll" class="font-semibold text-slate-500 hover:underline dark:text-slate-400">Kosongkan</button>
                </div>
            </div>
            <div class="max-h-60 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2 dark:border-slate-700">
                <?php foreach ($allDocRows as $dr): ?>
                    <label class="flex cursor-pointer items-center justify-between gap-2 rounded px-2 py-1.5 text-xs hover:bg-slate-50 dark:hover:bg-slate-800/60"
                           data-zip-item
                           data-has-pdf="<?= !empty($dr['has_pdf']) ? '1' : '0' ?>">
                        <span class="flex min-w-0 items-center gap-2">
                            <input type="checkbox" name="kode_dokumen[]" value="<?= $e($dr['kode_dokumen']) ?>" checked class="accent-emerald-700">
                            <span class="shrink-0 font-mono text-[11px] font-bold"><?= $e($dr['kode_dokumen']) ?></span>
                            <span class="truncate text-slate-600 dark:text-slate-300"><?= $e($dr['nama_dokumen']) ?></span>
                        </span>
                        <?php if (!empty($dr['has_pdf'])): ?>
                            <span class="shrink-0 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">PDF</span>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Buat &amp; Unduh ZIP</button>
        </div>
    </form>
</dialog>

<!-- Modal 4: Pratinjau Dokumen Canvas -->
<dialog id="modalPengadaanDocPreview"
        class="w-[96vw] max-w-5xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3 dark:border-slate-800">
        <h3 id="pgDocPreviewTitle" class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900 dark:text-white">Pratinjau Dokumen</h3>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" id="pgDocPreviewPrev" class="btn-secondary text-xs" title="Dokumen sebelumnya">&larr; Sebelumnya</button>
            <button type="button" id="pgDocPreviewNext" class="btn-secondary text-xs" title="Dokumen berikutnya">Berikutnya &rarr;</button>
            <a id="pgDocPreviewDocx" href="#" class="btn-secondary text-xs">Unduh Word</a>
            <a id="pgDocPreviewEdit" href="#" class="inline-flex h-8 items-center rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white transition hover:bg-emerald-800">Edit di Canvas</a>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>
    </div>
    <iframe id="pgDocPreviewFrame"
            title="Pratinjau Dokumen Word-Canvas Pengadaan"
            src="about:blank"
            class="block h-[80vh] w-full border-0 bg-slate-100"></iframe>
</dialog>

<!-- Modal Upload Massal PDF Sah -->
<dialog id="modalBatchUploadPdf"
        class="w-[96vw] max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="formBatchUploadPdf" action="<?= $e(AppUrlHelper::url('?action=pengadaan_dok_batch_upload')) ?>" method="POST" enctype="multipart/form-data" class="space-y-4 p-5">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_kontrak" value="<?= $idKontrak ?>">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Upload Massal PDF Sah</h3>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>
        <p class="text-xs text-slate-600 dark:text-slate-300">Pilih beberapa berkas PDF sekaligus. Nama berkas dicocokkan otomatis ke kode dokumen (mis. <code>SPK.pdf</code>, <code>BAST_1.pdf</code>, <code>05_BAP.pdf</code>) dan dapat dikoreksi manual sebelum diunggah.</p>
        <input type="file" id="batchPdfFiles" name="pdf_files[]" accept=".pdf,application/pdf" multiple required
               class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs file:mr-2 file:rounded file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-xs dark:border-slate-700 dark:bg-slate-800">
        <select id="batchKodeTemplate" class="hidden">
            <?php foreach ($allDocRows as $dr): ?>
                <option value="<?= $e($dr['kode_dokumen']) ?>"><?= $e($dr['kode_dokumen']) ?> — <?= $e($dr['nama_dokumen']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="max-h-64 overflow-y-auto rounded-lg border border-slate-200 dark:border-slate-700">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                    <tr><th class="px-3 py-2">Berkas</th><th class="px-3 py-2">Kode Dokumen</th></tr>
                </thead>
                <tbody id="batchPdfRows" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr><td colspan="2" class="px-3 py-4 text-center text-slate-500 dark:text-slate-400">Belum ada berkas dipilih.</td></tr>
                </tbody>
            </table>
        </div>
        <p id="batchPdfMsg" class="hidden text-xs font-medium text-red-600 dark:text-red-400"></p>
        <div class="flex justify-end gap-2">
            <button type="button" data-dialog-close class="btn-secondary text-xs">Batal</button>
            <button type="submit" class="btn-role text-xs">Unggah Semua PDF</button>
        </div>
    </form>
</dialog>

<!-- Modal 5: Kelola Foto Dokumentasi LPP -->
<dialog id="modalFotoLpp"
        class="w-[96vw] max-w-4xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex max-h-[88vh] flex-col">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <div>
                <h3 id="fotoModalTitle" class="text-base font-bold text-slate-900 dark:text-white">Foto Dokumentasi LPP</h3>
                <p id="fotoModalSubtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Format JPG/PNG/WEBP (maks 10 MB), otomatis dikompresi ke JPEG &le; 1600px.</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg px-2 py-1 text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800">&times;</button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto p-5">
            <form id="fotoUploadForm" class="surface-card grid grid-cols-1 gap-3 p-4 sm:grid-cols-12">
                <div class="sm:col-span-3">
                    <label for="fotoKategori" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahap</label>
                    <select id="fotoKategori" name="kategori"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="sebelum">Sebelum (0%)</option>
                        <option value="pelaksanaan">Pelaksanaan (50%)</option>
                        <option value="sesudah">Sesudah (100%)</option>
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label for="fotoFile" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Foto</label>
                    <input type="file" id="fotoFile" name="foto" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>
                <div class="sm:col-span-3">
                    <label for="fotoKeterangan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan</label>
                    <input type="text" id="fotoKeterangan" name="keterangan" maxlength="255" placeholder="Deskripsi foto..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="flex items-end sm:col-span-2">
                    <button type="submit" id="fotoUploadSubmit" class="btn-role w-full justify-center text-xs">Unggah</button>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-1.5" id="fotoFilterTabs">
                <button type="button" data-foto-filter="all" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">Semua</button>
                <button type="button" data-foto-filter="sebelum" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Sebelum (0%)</button>
                <button type="button" data-foto-filter="pelaksanaan" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Pelaksanaan (50%)</button>
                <button type="button" data-foto-filter="sesudah" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Sesudah (100%)</button>
            </div>

            <div id="fotoGridContainer" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"></div>
            <div id="fotoEmptyState" class="hidden rounded-xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Belum ada foto dokumentasi pada kategori ini.
            </div>
        </div>
    </div>
</dialog>
