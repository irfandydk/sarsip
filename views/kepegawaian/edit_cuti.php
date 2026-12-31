<?php
declare(strict_types=1);

$cuti = is_array($cuti ?? null) ? $cuti : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$liburDates = is_array($liburDates ?? null) ? $liburDates : [];
$saldo = is_array($saldo ?? null) ? $saldo : ['sisa_n2' => 0, 'sisa_n1' => 0, 'sisa_n' => 12];
$totalSaldo = (int) $saldo['sisa_n2'] + (int) $saldo['sisa_n1'] + (int) $saldo['sisa_n'];

$liburJson = json_encode(array_values($liburDates), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$jenisMeta = [];
foreach ($jenisList as $j) {
    $jenisMeta[(int) $j['id_jenis']] = (int) ($j['kuota_default'] ?? 0);
}
$jenisJson = json_encode((object) $jenisMeta, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="mx-auto max-w-4xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
            <?php
            $stEdit = (string) ($cuti['status'] ?? 'pending');
            $stBadge = $stEdit === CutiModel::STATUS_APPROVED ? 'Disetujui' : ($stEdit === CutiModel::STATUS_PENDING ? 'Menunggu' : ucfirst($stEdit));
            $stCls = $stEdit === CutiModel::STATUS_APPROVED
                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300'
                : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300';
            ?>
            <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold <?= $stCls ?>"><?= SecurityHelper::e($stBadge) ?></span>
            <span class="font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($cuti['nama_lengkap'] ?? '-')) ?></span>
            <span class="font-mono">NIP <?= SecurityHelper::e((string) ($cuti['nip'] ?? '-')) ?></span>
            <span class="font-mono">Diajukan: <?= SecurityHelper::e((string) ($cuti['tgl_pengajuan'] ?? '-')) ?></span>
            <span class="font-mono">Masa kerja: <?= (int) ($cuti['masa_kerja_tahun'] ?? 0) ?> th <?= (int) ($cuti['masa_kerja_bulan'] ?? 0) ?> bln</span>
            <span class="font-mono">Kuota: <?= $totalSaldo ?> hr (N-2:<?= (int) $saldo['sisa_n2'] ?> / N-1:<?= (int) $saldo['sisa_n1'] ?> / N:<?= (int) $saldo['sisa_n'] ?>)</span>
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>"
           class="btn-secondary shrink-0">
            &larr; Kembali
        </a>
    </div>

    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cuti_update')) ?>"
          method="POST"
          class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_cuti" value="<?= (int) ($cuti['id_cuti'] ?? 0) ?>">

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="edit_nomor_surat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Surat Cuti</label>
                <div class="flex overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:ring-2 focus-within:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-800">
                    <span class="inline-flex items-center border-r border-slate-300 bg-slate-100 px-3 font-mono text-xs font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-700 dark:text-slate-200">SIC.</span>
                    <input type="text" id="edit_nomor_surat" name="nomor_surat" maxlength="100"
                           value="<?= SecurityHelper::e((string) ($cuti['nomor_surat'] ?? '')) ?>"
                           class="w-full border-0 bg-transparent px-3 py-2 font-mono text-sm text-slate-900 focus:outline-none dark:text-slate-100">
                </div>
            </div>
            <div>
                <label for="edit_id_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Cuti <span class="text-rose-600 dark:text-rose-400">*</span></label>
                <select id="edit_id_jenis" name="id_jenis" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($jenisList as $j): ?>
                        <option value="<?= (int) $j['id_jenis'] ?>" <?= (int) $j['id_jenis'] === (int) ($cuti['id_jenis'] ?? 0) ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $j['nama_jenis']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="edit_tgl_mulai" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Mulai <span class="text-rose-600 dark:text-rose-400">*</span></label>
                <input type="date" id="edit_tgl_mulai" name="tgl_mulai" required
                       value="<?= SecurityHelper::e((string) ($cuti['tgl_mulai'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="edit_tgl_selesai" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Selesai <span class="text-rose-600 dark:text-rose-400">*</span></label>
                <input type="date" id="edit_tgl_selesai" name="tgl_selesai" required
                       value="<?= SecurityHelper::e((string) ($cuti['tgl_selesai'] ?? '')) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm dark:border-slate-800 dark:bg-slate-800/60">
            <div>
                <span class="text-slate-600 dark:text-slate-400">Durasi Hari Kerja:</span>
                <span id="editCalcHari" class="ml-2 font-mono text-lg font-bold text-teal-700 tabular-nums dark:text-teal-300"><?= (int) ($cuti['total_hari'] ?? 0) ?></span>
                <span class="text-xs text-slate-600 dark:text-slate-300">hari</span>
            </div>
            <div id="editCalcWarn" class="hidden rounded-full border border-rose-300 bg-rose-50 px-3 py-0.5 text-xs font-semibold text-rose-700 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300"></div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="edit_id_atasan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Atasan Langsung</label>
                <select id="edit_id_atasan" name="id_atasan"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Pilih Pejabat (Opsional) --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>" <?= (int) $pj['id_pejabat'] === (int) ($cuti['id_atasan'] ?? 0) ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $pj['nama_lengkap']) ?> (<?= SecurityHelper::e((string) $pj['jabatan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="edit_id_pejabat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pejabat Berwenang</label>
                <select id="edit_id_pejabat" name="id_pejabat"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Default Pimpinan Satker --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>" <?= (int) $pj['id_pejabat'] === (int) ($cuti['id_pejabat'] ?? 0) ? 'selected' : '' ?>>
                            <?= SecurityHelper::e((string) $pj['nama_lengkap']) ?> (<?= SecurityHelper::e((string) $pj['jabatan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label for="edit_alasan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alasan Cuti <span class="text-rose-600 dark:text-rose-400">*</span></label>
            <textarea id="edit_alasan" name="alasan" rows="3" required
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($cuti['alasan'] ?? '')) ?></textarea>
        </div>

        <div>
            <label for="edit_alamat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Selama Cuti</label>
            <textarea id="edit_alamat" name="alamat_selama_cuti" rows="2"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"><?= SecurityHelper::e((string) ($cuti['alamat_selama_cuti'] ?? '')) ?></textarea>
        </div>

        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-5 dark:border-slate-800">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </a>
            <button type="submit" class="btn-role">Simpan Perubahan</button>
        </div>
    </form>
</div>

<script id="editCutiLibur" type="application/json"><?= $liburJson ?: '[]' ?></script>
<script id="editCutiJenis" type="application/json"><?= $jenisJson ?: '{}' ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const liburSet = new Set(JSON.parse(document.getElementById('editCutiLibur').textContent || '[]'));
    const jenisMeta = JSON.parse(document.getElementById('editCutiJenis').textContent || '{}');
    const maxSaldo = <?= $totalSaldo ?>;
    const selJenis = document.getElementById('edit_id_jenis');
    const tStart = document.getElementById('edit_tgl_mulai');
    const tEnd = document.getElementById('edit_tgl_selesai');
    const out = document.getElementById('editCalcHari');
    const warn = document.getElementById('editCalcWarn');

    function recalc() {
        if (!tStart.value || !tEnd.value || tEnd.value < tStart.value) {
            out.textContent = '0';
            warn.classList.add('hidden');
            return;
        }
        const cur = new Date(tStart.value + 'T00:00:00');
        const end = new Date(tEnd.value + 'T00:00:00');
        let c = 0;
        while (cur <= end) {
            const dow = cur.getDay();
            const iso = cur.getFullYear() + '-' + String(cur.getMonth() + 1).padStart(2, '0') + '-' + String(cur.getDate()).padStart(2, '0');
            if (dow !== 0 && dow !== 6 && !liburSet.has(iso)) c++;
            cur.setDate(cur.getDate() + 1);
        }
        out.textContent = String(c);
        const kuota = parseInt(jenisMeta[selJenis.value] || '0', 10);
        if (kuota > 0 && c > maxSaldo) {
            warn.textContent = 'Kuota tidak cukup (tersedia ' + maxSaldo + ' hr)';
            warn.classList.remove('hidden');
        } else {
            warn.classList.add('hidden');
        }
    }
    selJenis.addEventListener('change', recalc);
    tStart.addEventListener('change', recalc);
    tEnd.addEventListener('change', recalc);
    recalc();
});
</script>
