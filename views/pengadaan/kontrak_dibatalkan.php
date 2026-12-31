<?php
declare(strict_types=1);

$deletedList = is_array($deletedList ?? null) ? $deletedList : [];
$canManage = $canManage ?? (AuthHelper::role() === 'administrator');
$fmtRp = static fn (mixed $v): string => 'Rp ' . number_format((int) round((float) $v), 0, ',', '.');

ob_start();
foreach ($deletedList as $row):
    $idKon = (int) ($row['id_kontrak'] ?? 0);
    $nomor = trim((string) ($row['nomor_kontrak'] ?? ''));
    $namaPekerjaan = (string) ($row['nama_pekerjaan'] ?? '');
    $namaRek = trim((string) ($row['nama_perusahaan'] ?? ''));
    $nilai = (float) ($row['nilai_kontrak'] ?? 0);
    $deletedAt = trim((string) ($row['deleted_at'] ?? ''));
    $deletedBy = trim((string) ($row['deleted_by_nama'] ?? ''));
    $alasan = trim((string) ($row['alasan_hapus'] ?? ''));
    $jmlDok = (int) ($row['jumlah_dokumen'] ?? 0);
    $jmlBerkas = (int) ($row['jumlah_berkas'] ?? 0);
    $searchText = trim($nomor . ' ' . $namaPekerjaan . ' ' . $namaRek . ' ' . $alasan . ' ' . $deletedBy);
    ?>
    <tr data-search="<?= SecurityHelper::e($searchText) ?>">
        <td class="whitespace-nowrap">
            <div class="font-mono text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($nomor !== '' ? $nomor : '-') ?></div>
            <div class="mt-0.5 font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                <?= SecurityHelper::e((string) ($row['tanggal_kontrak'] ?? '-')) ?>
            </div>
        </td>
        <td class="min-w-[200px]">
            <div class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e($namaPekerjaan) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($namaRek !== '' ? $namaRek : '-') ?></div>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-bold text-slate-900 tabular-nums dark:text-white" data-sort-value="<?= (int) round($nilai) ?>">
            <?= SecurityHelper::e($fmtRp($nilai)) ?>
        </td>
        <td class="text-xs text-slate-700 dark:text-slate-300">
            <div class="font-mono text-[11px] tabular-nums"><?= SecurityHelper::e($deletedAt !== '' ? $deletedAt : '-') ?></div>
            <?php if ($deletedBy !== ''): ?>
                <div class="text-[11px] text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($deletedBy) ?></div>
            <?php endif; ?>
            <?php if ($alasan !== ''): ?>
                <div class="mt-0.5 text-[11px] italic text-slate-600 dark:text-slate-300"><?= SecurityHelper::e($alasan) ?></div>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs tabular-nums">
            <?= $jmlDok ?> dok · <?= $jmlBerkas ?> berkas
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $idKon)) ?>" class="tbl-btn-sky">Lihat Detail</a>
                <?php if ($canManage): ?>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_kontrak_restore')) ?>"
                      method="POST"
                      class="inline"
                      data-confirm="Pulihkan paket kontrak <?= SecurityHelper::e($nomor !== '' ? $nomor : $namaPekerjaan) ?> ke daftar aktif?"
                      data-confirm-title="Pulihkan Paket Kontrak"
                      data-confirm-ok="Ya, Pulihkan"
                      data-confirm-danger="0">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_kontrak" value="<?= $idKon ?>">
                    <button type="submit" class="tbl-btn-sky">Pulihkan</button>
                </form>

                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=pengadaan_kontrak_purge')) ?>"
                      method="POST"
                      class="inline-flex flex-wrap items-center justify-end gap-1.5"
                      data-confirm="Hapus permanen paket <?= SecurityHelper::e($nomor !== '' ? $nomor : $namaPekerjaan) ?> beserta <?= $jmlBerkas ?> berkas fisik? Tindakan ini tidak dapat dibatalkan. Nomor surat yang tidak dirujuk modul lain akan dilepas ke status 'Belum Dipakai' bila opsi Lepas Nomor dicentang."
                      data-confirm-title="Hapus Permanen Kontrak"
                      data-confirm-ok="Ya, Hapus Permanen"
                      data-confirm-danger="1">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_kontrak" value="<?= $idKon ?>">
                    <label class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-600 dark:text-slate-300"
                           title="Kembalikan nomor surat kontrak ini ke status 'Belum Dipakai' hanya jika tidak dirujuk dokumen arsip, E-SPPD, atau kontrak lain.">
                        <input type="checkbox" name="lepas_nomor" value="1" class="h-3.5 w-3.5 rounded border-slate-300">
                        Lepas nomor
                    </label>
                    <button type="submit" class="tbl-btn-danger">Hapus Permanen</button>
                </form>
                <?php else: ?>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Mode lihat saja</span>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$dtId = 'dt_pengadaan_kontrak_dibatalkan';
$dtSearchPlaceholder = 'Cari nomor kontrak, paket pekerjaan, penyedia, atau alasan...';
$dtFilters = [];
$dtPageSize = 10;
$dtColumns = [
    ['label' => 'Nomor & Tanggal', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Paket Pekerjaan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Nilai Kontrak', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
    ['label' => 'Info Pembatalan', 'sortable' => true, 'type' => 'text'],
    ['label' => 'Arsip', 'sortable' => false, 'type' => 'text', 'class' => 'text-center'],
    ['label' => 'Aksi', 'sortable' => false, 'type' => 'text', 'class' => 'text-right'],
];
$dtEmptyText = 'Tidak ada paket kontrak yang dibatalkan.';
?>
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-slate-500 dark:text-slate-400">
            Paket yang dibatalkan tetap menyimpan nomor surat (<code class="font-mono">sudah</code>) dan berkas arsip hingga dihapus permanen oleh Administrator.
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=pengadaan_kontrak')) ?>" class="btn-secondary text-xs">Kembali ke Paket Aktif</a>
    </div>

    <?php require SARSIP_ROOT . '/views/components/datatable_pro.php'; ?>
</div>
