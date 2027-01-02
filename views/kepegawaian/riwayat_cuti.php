<?php
declare(strict_types=1);

$cutiList = is_array($cutiList ?? null) ? $cutiList : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$activeYear = isset($activeYear) ? (int) $activeYear : 0;
$stats = is_array($stats ?? null) ? $stats : ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'hari_ini' => 0];

$jenisOptions = [];
foreach ($jenisList as $j) {
    $jenisOptions[(string) $j['id_jenis']] = (string) $j['nama_jenis'];
}
$tahunOptions = [];
foreach ($cutiList as $c) {
    $yr = substr((string) ($c['tgl_mulai'] ?? ''), 0, 4);
    if (strlen($yr) === 4 && ctype_digit($yr)) {
        $tahunOptions[$yr] = $yr;
    }
}
krsort($tahunOptions);

ob_start();
foreach ($cutiList as $idx => $c):
    $id = (int) ($c['id_cuti'] ?? 0);
    $status = (string) ($c['status'] ?? 'pending');
    $isApproved = ($status === CutiModel::STATUS_APPROVED);
    $isPending = ($status === CutiModel::STATUS_PENDING);
    $nomorRaw = trim((string) ($c['nomor_surat'] ?? ''));
    $nomorDisplay = $nomorRaw !== '' ? 'SIC. ' . $nomorRaw : '-';
    $tglMulai = (string) ($c['tgl_mulai'] ?? '');
    $tglSelesai = (string) ($c['tgl_selesai'] ?? '');
    $yr = substr($tglMulai, 0, 4);
    $fileBukti = trim((string) ($c['file_bukti'] ?? ''));
    $canvasUrl = AppUrlHelper::url('?page=doc_canvas&doc_type=cuti&ref_id=' . $id . '&sub_id=0');
    $editUrl = AppUrlHelper::url('?page=edit_cuti&id=' . $id);
    $pdfUrl = AppUrlHelper::url('?action=file_view&scope=cuti&id=' . $id);
    $confirmText = $isApproved
        ? 'Cuti ini sudah disetujui. Menghapus akan mengembalikan ' . (int) $c['total_hari'] . ' hari ke kuota pegawai.'
        : 'Menghapus permanen akan menghilangkan riwayat permohonan ini. Gunakan tombol Tolak bila ingin menyimpan jejak nomor SIC.';
    $pegStatusKey = PegawaiModel::normalizeStatus($c['status_kepegawaian'] ?? null, (string) ($c['nip'] ?? ''), (string) ($c['pangkat_golongan'] ?? ''));
    $pegStatusLbl = PegawaiModel::STATUS_LABELS[$pegStatusKey] ?? 'PNS';
    $pegBadgeCls = match ($pegStatusKey) {
        'pppk_penuh_waktu' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
        'pppk_paruh_waktu' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
        default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    };
    ?>
    <tr data-filter-status="<?= SecurityHelper::e($status) ?>"
        data-filter-jenis="<?= SecurityHelper::e((string) ($c['id_jenis'] ?? '')) ?>"
        data-filter-tahun="<?= SecurityHelper::e($yr) ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td>
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($c['nama_lengkap'] ?? '-')) ?></span>
                <span class="inline-flex rounded border px-1.5 py-0.5 text-[9px] font-bold <?= SecurityHelper::e($pegBadgeCls) ?>"><?= SecurityHelper::e($pegStatusLbl) ?></span>
            </div>
            <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                <?= SecurityHelper::e($nomorDisplay) ?>
            </div>
        </td>
        <td>
            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                <?= SecurityHelper::e((string) ($c['nama_jenis'] ?? '-')) ?>
            </span>
        </td>
        <td class="whitespace-nowrap text-xs text-slate-700 dark:text-slate-300"
            data-sort-value="<?= SecurityHelper::e($tglMulai) ?>">
            <div><?= SecurityHelper::e(DateHelper::formatIndo($tglMulai)) ?></div>
            <div class="text-[11px] text-slate-600 dark:text-slate-400">s.d. <?= SecurityHelper::e(DateHelper::formatIndo($tglSelesai)) ?></div>
        </td>
        <td class="whitespace-nowrap text-center font-mono text-xs font-bold tabular-nums"
            data-sort-value="<?= (int) ($c['total_hari'] ?? 0) ?>">
            <?= (int) ($c['total_hari'] ?? 0) ?> hr
        </td>
        <td class="whitespace-nowrap">
            <?php if ($isApproved): ?>
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    Disetujui
                </span>
                <?php if ($fileBukti !== ''): ?>
                    <a href="<?= SecurityHelper::e($pdfUrl) ?>" target="_blank"
                       class="ml-1 inline-flex items-center rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-blue-700 hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-800 dark:text-blue-300">
                        PDF
                    </a>
                <?php endif; ?>
            <?php elseif ($status === CutiModel::STATUS_REJECTED): ?>
                <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                    Ditolak
                </span>
            <?php elseif ($status === CutiModel::STATUS_CANCELLED): ?>
                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    Dibatalkan
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    Menunggu
                </span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                <a href="<?= SecurityHelper::e($canvasUrl) ?>"
                   class="rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1.5 text-xs font-semibold text-teal-700 transition hover:bg-teal-100 dark:border-teal-500/35 dark:bg-teal-500/15 dark:text-teal-300">
                    Formulir Cuti
                </a>
                <?php if ($isPending): ?>
                    <button type="button"
                            data-cuti-approve
                            data-id="<?= $id ?>"
                            data-nama="<?= SecurityHelper::e((string) ($c['nama_lengkap'] ?? '-')) ?>"
                            data-hari="<?= (int) ($c['total_hari'] ?? 0) ?>"
                            data-nomor="<?= SecurityHelper::e($nomorDisplay) ?>"
                            class="rounded-lg bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-800">
                        Setujui
                    </button>
                    <a href="<?= SecurityHelper::e($editUrl) ?>"
                       class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        Edit
                    </a>
                    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cuti_reject')) ?>"
                          method="POST"
                          data-confirm-title="Tolak Pengajuan Cuti?"
                          data-confirm-text="Status akan diubah menjadi Ditolak dan nomor SIC tetap disimpan sebagai jejak audit."
                          data-confirm-btn="Ya, Tolak">
                        <?= CsrfHelper::field() ?>
                        <input type="hidden" name="id_cuti" value="<?= $id ?>">
                        <button type="submit"
                                class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300">
                            Tolak
                        </button>
                    </form>
                <?php endif; ?>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cuti_delete')) ?>"
                      method="POST"
                      data-confirm-title="<?= $isApproved ? 'Hapus & Kembalikan Kuota?' : 'Hapus Permanen Pengajuan?' ?>"
                      data-confirm-text="<?= SecurityHelper::e($confirmText) ?>"
                      data-confirm-btn="<?= $isApproved ? 'Ya, Hapus & Refund' : 'Ya, Hapus' ?>">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_cuti" value="<?= $id ?>">
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();
?>
<div class="space-y-4">
    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Pengajuan cuti pegawai, persetujuan, dan pemantauan pegawai cuti aktif.
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=rekap_cuti')) ?>"
               class="btn-secondary">
                Rekap Kuota
            </a>
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=input_cuti')) ?>" class="btn-role text-xs">
                + Input Cuti Baru
            </a>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="kpi-strip grid-cols-2 lg:grid-cols-4">
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Pengajuan</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) $stats['total'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Menunggu Persetujuan</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-amber-700 tabular-nums dark:text-amber-400"><?= (int) $stats['pending'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Disetujui</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"><?= (int) $stats['approved'] ?></div>
        </div>
        <div class="kpi-cell">
            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Sedang Cuti Hari Ini</div>
            <div class="mt-0.5 font-mono text-xl font-bold text-teal-700 tabular-nums dark:text-teal-400"><?= (int) $stats['hari_ini'] ?></div>
        </div>
    </div>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableRiwayatCuti';
    $dtSearchPlaceholder = 'Cari nama pegawai, nomor SIC, jenis cuti...';
    $dtFilters = [
        ['key' => 'jenis', 'label' => 'Jenis Cuti', 'options' => $jenisOptions],
    ];
    if ($activeYear <= 0 && count($tahunOptions) > 1) {
        $dtFilters[] = ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOptions];
    }
    $dtPills = [
        'key' => 'status',
        'items' => [
            ['value' => 'ALL', 'label' => 'Semua Status'],
            ['value' => 'pending', 'label' => 'Menunggu'],
            ['value' => 'approved', 'label' => 'Disetujui'],
            ['value' => 'rejected', 'label' => 'Ditolak'],
            ['value' => 'cancelled', 'label' => 'Dibatalkan'],
        ],
    ];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Pegawai / Nomor SIC', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Jenis Cuti', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Periode', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Durasi', 'sortable' => true, 'type' => 'number', 'class' => 'text-center'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right'],
    ];
    $dtEmptyText = 'Belum ada riwayat pengajuan cuti.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Approve Modal (Optional PDF Upload) -->
<dialog id="modalApproveCuti"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cuti_approve')) ?>"
          method="POST"
          enctype="multipart/form-data"
          class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_cuti" id="apv_id_cuti">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Setujui Pengajuan Cuti</h3>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">✕</button>
        </div>

        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            <div class="font-bold" id="apv_nama">-</div>
            <div class="mt-0.5 font-mono" id="apv_meta">-</div>
            <div class="mt-1.5">Kuota cuti tahunan akan dipotong berurutan: <strong>N-2 &rarr; N-1 &rarr; N</strong>.</div>
        </div>

        <div class="mt-4">
            <label for="apv_file_bukti" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Upload PDF Bukti Bertanda Tangan <span class="font-normal text-slate-600 dark:text-slate-400">(Opsional)</span>
            </label>
            <input type="file" id="apv_file_bukti" name="file_bukti" accept=".pdf,application/pdf"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Opsional &middot; PDF maks. 10 MB
            </p>
        </div>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">Batal</button>
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                Ya, Setujui Cuti
            </button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dlg = document.getElementById('modalApproveCuti');
    document.querySelectorAll('[data-cuti-approve]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg) return;
            document.getElementById('apv_id_cuti').value = btn.dataset.id || '';
            document.getElementById('apv_nama').textContent = btn.dataset.nama || '-';
            document.getElementById('apv_meta').textContent = (btn.dataset.nomor || '-') + ' · ' + (btn.dataset.hari || '0') + ' hari kerja';
            document.getElementById('apv_file_bukti').value = '';
            dlg.showModal();
        });
    });
});
</script>
