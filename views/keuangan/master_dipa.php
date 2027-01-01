<?php
declare(strict_types=1);

$dipaList = is_array($dipaList ?? null) ? $dipaList : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$activeYear = (int) ($activeYear ?? 0);
$defaultTahun = (int) ($defaultTahun ?? YearContextHelper::currentYearWita());

$dipaPayloadStore = [];
foreach ($dipaList as $d) {
    $did = (int) ($d['id_dipa'] ?? 0);
    if ($did <= 0) {
        continue;
    }
    $dipaPayloadStore[$did] = [
        'id_dipa' => $did,
        'tahun_anggaran' => (int) ($d['tahun_anggaran'] ?? $defaultTahun),
        'kode_satker' => (string) ($d['kode_satker'] ?? ''),
        'nomor_dipa' => (string) ($d['nomor_dipa'] ?? ''),
        'tgl_dipa' => (string) ($d['tgl_dipa'] ?? ''),
        'revisi_ke' => (int) ($d['revisi_ke'] ?? 0),
        'id_pejabat_ppk' => $d['id_pejabat_ppk'] !== null ? (int) $d['id_pejabat_ppk'] : 0,
        'id_pejabat_bendahara' => $d['id_pejabat_bendahara'] !== null ? (int) $d['id_pejabat_bendahara'] : 0,
        'sptjm_kode_klas' => (string) ($d['sptjm_kode_klas'] ?? 'KU.006'),
        'sptjm_start_urut' => (int) ($d['sptjm_start_urut'] ?? 1),
        'spd_kode_prefix' => (string) ($d['spd_kode_prefix'] ?? 'SPD'),
        'spd_kode_klas' => (string) ($d['spd_kode_klas'] ?? 'KU.01.03'),
        'spd_start_urut' => (int) ($d['spd_start_urut'] ?? 1),
        'keterangan' => (string) ($d['keterangan'] ?? ''),
        'is_active' => (int) ($d['is_active'] ?? 1),
    ];
}
$dipaJson = json_encode($dipaPayloadStore, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Daftar DIPA &amp; Penomoran per Tahun Anggaran</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Setiap Tahun Anggaran memiliki Nomor DIPA, Tanggal DIPA, pejabat default (PPK &amp; Bendahara), serta format penomoran SPTJM dan SPD tersendiri.
            </p>
        </div>
        <button type="button" id="btn-add-dipa" class="btn-role shrink-0 text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah DIPA TA Baru
        </button>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-800">
                <thead class="bg-slate-50 dark:bg-slate-800/70">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">TA</th>
                        <th class="px-4 py-3 text-left font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Nomor &amp; Tanggal DIPA</th>
                        <th class="px-4 py-3 text-left font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Kode Satker</th>
                        <th class="px-4 py-3 text-left font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">PPK / Bendahara</th>
                        <th class="px-4 py-3 text-left font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Penomoran SPTJM / SPD</th>
                        <th class="px-4 py-3 text-left font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Status</th>
                        <th class="px-4 py-3 text-right font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if ($dipaList === []): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                Belum ada data DIPA terdaftar. Klik <strong>Tambah DIPA TA Baru</strong> untuk menambahkan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dipaList as $d): ?>
                            <?php
                            $did = (int) ($d['id_dipa'] ?? 0);
                            $ta = (int) ($d['tahun_anggaran'] ?? 0);
                            $isHighlighted = ($activeYear > 0 && $activeYear === $ta);
                            $tgl = trim((string) ($d['tgl_dipa'] ?? ''));
                            $isActive = (int) ($d['is_active'] ?? 1) === 1;
                            ?>
                            <tr class="<?= $isHighlighted ? 'bg-amber-50/60 dark:bg-amber-500/10' : 'odd:bg-white even:bg-slate-50/50 dark:odd:bg-slate-900 dark:even:bg-slate-800/30' ?>">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-sm font-bold text-slate-900 tabular-nums dark:text-white"><?= $ta ?></span>
                                        <?php if ($isHighlighted): ?>
                                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">TA Aktif</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Rev. <?= (int) ($d['revisi_ke'] ?? 0) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs font-semibold text-slate-900 dark:text-white"><?= SecurityHelper::e((string) ($d['nomor_dipa'] ?? '-')) ?></div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Tgl: <?= $tgl !== '' ? SecurityHelper::e(DateHelper::formatIndo($tgl)) : '-' ?>
                                    </div>
                                    <?php if (!empty($d['keterangan'])): ?>
                                        <div class="mt-0.5 text-[11px] italic text-slate-500 dark:text-slate-400"><?= SecurityHelper::e((string) $d['keterangan']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700 dark:text-slate-200">
                                    <?= SecurityHelper::e((string) ($d['kode_satker'] ?: '-')) ?>
                                </td>
                                <td class="px-4 py-3 text-[11px] text-slate-700 dark:text-slate-300">
                                    <div><span class="font-semibold text-slate-500 dark:text-slate-400">PPK:</span> <?= SecurityHelper::e((string) ($d['ppk_nama'] ?: '-')) ?></div>
                                    <div><span class="font-semibold text-slate-500 dark:text-slate-400">Bdh:</span> <?= SecurityHelper::e((string) ($d['bendahara_nama'] ?: '-')) ?></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-700 dark:text-slate-300">
                                    <div>SPTJM: <?= SecurityHelper::e((string) ($d['sptjm_kode_klas'] ?? 'KU.006')) ?> (#<?= (int) ($d['sptjm_start_urut'] ?? 1) ?>)</div>
                                    <div>SPD: <?= SecurityHelper::e((string) ($d['spd_kode_prefix'] ?? 'SPD')) ?><?= !empty($d['spd_kode_klas']) ? '/' . SecurityHelper::e((string) $d['spd_kode_klas']) : '' ?> (#<?= (int) ($d['spd_start_urut'] ?? 1) ?>)</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <?php if ($isActive): ?>
                                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
                                    <?php else: ?>
                                        <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Arsip</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                data-edit-dipa="<?= $did ?>"
                                                class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                            Edit
                                        </button>
                                        <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=dipa_delete')) ?>"
                                              method="POST"
                                              class="inline"
                                              data-confirm="Hapus data DIPA Tahun Anggaran <?= $ta ?>?"
                                              data-confirm-title="Hapus DIPA"
                                              data-confirm-ok="Ya, Hapus"
                                              data-confirm-danger="1">
                                            <?= CsrfHelper::field() ?>
                                            <input type="hidden" name="id_dipa" value="<?= $did ?>">
                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit DIPA -->
<dialog id="modal-dipa"
        class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
    <form id="form-dipa" method="POST" action="<?= SecurityHelper::e(AppUrlHelper::url('?action=dipa_store')) ?>" class="p-6 space-y-5">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_dipa" id="dipa_id" value="">

        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
            <div>
                <h3 id="modal-dipa-title" class="text-base font-bold text-slate-900 dark:text-white">Tambah DIPA Tahun Anggaran</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Satu baris per Tahun Anggaran (TA).</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="dipa_ta" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Anggaran <span class="text-red-500">*</span></label>
                <input type="number" id="dipa_ta" name="tahun_anggaran" min="2000" max="2100" required
                       value="<?= $defaultTahun ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_satker" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Satker</label>
                <input type="text" id="dipa_satker" name="kode_satker" placeholder="614816"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_revisi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Revisi Ke-</label>
                <input type="number" id="dipa_revisi" name="revisi_ke" min="0" max="255" value="0"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="sm:col-span-2">
                <label for="dipa_nomor" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor DIPA <span class="text-red-500">*</span></label>
                <input type="text" id="dipa_nomor" name="nomor_dipa" required placeholder="SP DIPA-107.01.01.614816/2026"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_tgl" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal DIPA</label>
                <input type="date" id="dipa_tgl" name="tgl_dipa"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 dark:border-slate-800">
            <div>
                <label for="dipa_ppk" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Default PPK</label>
                <select id="dipa_ppk" name="id_pejabat_ppk"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Belum Dipilih --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>">
                            <?= SecurityHelper::e((string) $pj['nama_lengkap']) ?><?= !empty($pj['jabatan_pengelola_keuangan']) ? ' — ' . SecurityHelper::e((string) $pj['jabatan_pengelola_keuangan']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="dipa_bend" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Default Bendahara Pengeluaran</label>
                <select id="dipa_bend" name="id_pejabat_bendahara"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">-- Belum Dipilih --</option>
                    <?php foreach ($pejabatList as $pj): ?>
                        <option value="<?= (int) $pj['id_pejabat'] ?>">
                            <?= SecurityHelper::e((string) $pj['nama_lengkap']) ?><?= !empty($pj['jabatan_pengelola_keuangan']) ? ' — ' . SecurityHelper::e((string) $pj['jabatan_pengelola_keuangan']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 dark:border-slate-800">
            <div>
                <label for="dipa_sptjm_klas" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi SPTJM</label>
                <input type="text" id="dipa_sptjm_klas" name="sptjm_kode_klas" value="KU.006" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_sptjm_urut" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Urut Awal SPTJM</label>
                <input type="number" id="dipa_sptjm_urut" name="sptjm_start_urut" min="1" value="1" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_spd_prefix" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Prefix Nomor SPD</label>
                <input type="text" id="dipa_spd_prefix" name="spd_kode_prefix" value="SPD" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_spd_klas" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Klasifikasi SPD (Opsional)</label>
                <input type="text" id="dipa_spd_klas" name="spd_kode_klas" value="KU.01.03"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_spd_urut" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Urut Awal SPD</label>
                <input type="number" id="dipa_spd_urut" name="spd_start_urut" min="1" value="1" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label for="dipa_active" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Status</label>
                <select id="dipa_active" name="is_active"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="1">Aktif</option>
                    <option value="0">Arsip / Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="dipa_ket" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan / Catatan Revisi</label>
                <textarea id="dipa_ket" name="keterangan" rows="2" placeholder="Opsional..."
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Batal</button>
            <button type="submit" class="btn-role text-xs">Simpan DIPA</button>
        </div>
    </form>
</dialog>

<script id="dipaDataJson" type="application/json"><?= $dipaJson ?: '{}' ?></script>
<script>
(function () {
    const dlg = document.getElementById('modal-dipa');
    const form = document.getElementById('form-dipa');
    const titleEl = document.getElementById('modal-dipa-title');
    const storeUrl = <?= json_encode(AppUrlHelper::url('?action=dipa_store'), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
    const updateUrl = <?= json_encode(AppUrlHelper::url('?action=dipa_update'), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
    const defaultTa = <?= (int) $defaultTahun ?>;
    if (!dlg || !form) return;

    let store = {};
    try {
        store = JSON.parse((document.getElementById('dipaDataJson') || {}).textContent || '{}');
    } catch (e) {}

    function fill(data) {
        document.getElementById('dipa_id').value = data.id_dipa || '';
        document.getElementById('dipa_ta').value = data.tahun_anggaran || defaultTa;
        document.getElementById('dipa_satker').value = data.kode_satker || '';
        document.getElementById('dipa_revisi').value = data.revisi_ke || 0;
        document.getElementById('dipa_nomor').value = data.nomor_dipa || '';
        document.getElementById('dipa_tgl').value = data.tgl_dipa || '';
        document.getElementById('dipa_ppk').value = data.id_pejabat_ppk ? String(data.id_pejabat_ppk) : '';
        document.getElementById('dipa_bend').value = data.id_pejabat_bendahara ? String(data.id_pejabat_bendahara) : '';
        document.getElementById('dipa_sptjm_klas').value = data.sptjm_kode_klas || 'KU.006';
        document.getElementById('dipa_sptjm_urut').value = data.sptjm_start_urut || 1;
        document.getElementById('dipa_spd_prefix').value = data.spd_kode_prefix || 'SPD';
        document.getElementById('dipa_spd_klas').value = data.spd_kode_klas || '';
        document.getElementById('dipa_spd_urut').value = data.spd_start_urut || 1;
        document.getElementById('dipa_active').value = String(data.is_active === 0 ? 0 : 1);
        document.getElementById('dipa_ket').value = data.keterangan || '';
    }

    const addBtn = document.getElementById('btn-add-dipa');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            form.action = storeUrl;
            if (titleEl) titleEl.textContent = 'Tambah DIPA Tahun Anggaran Baru';
            fill({});
            dlg.showModal();
        });
    }

    document.querySelectorAll('[data-edit-dipa]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-edit-dipa') || '';
            const rec = store[id];
            if (!rec) return;
            form.action = updateUrl;
            if (titleEl) titleEl.textContent = 'Edit DIPA TA ' + rec.tahun_anggaran;
            fill(rec);
            dlg.showModal();
        });
    });

    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();
</script>
