<?php
declare(strict_types=1);

$sbuList = is_array($sbuList ?? null) ? $sbuList : [];
$tahunList = is_array($tahunList ?? null) ? $tahunList : [SppdModel::currentYearWita()];
$defaultTahun = (int) ($defaultTahun ?? SppdModel::currentYearWita());
$countKota = (int) ($countKota ?? 0);
$countUangSaku = (int) ($countUangSaku ?? 0);
$countAktif = (int) ($countAktif ?? 0);

$formatRupiah = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');
$katBadgeClasses = [
    'jaldis_umum' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    'operasi_sar' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    'latihan' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
    'siaga_khusus' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
];

ob_start();
foreach ($sbuList as $idx => $row):
    $id = (int) ($row['id_sbu'] ?? 0);
    $tipe = (string) ($row['tipe_tarif'] ?? MasterSbuModel::TIPE_UANG_SAKU);
    $isKota = ($tipe === MasterSbuModel::TIPE_JALDIS_KOTA);
    $kat = (string) ($row['kategori_kegiatan'] ?? 'jaldis_umum');
    $katLabel = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
    $namaTarif = (string) ($row['nama_tarif'] ?? '');
    $provinsi = (string) ($row['provinsi'] ?? '');
    $kota = (string) ($row['kota_tujuan'] ?? '');
    $harian = (float) ($row['uang_harian'] ?? 0);
    $penginapan = (float) ($row['uang_penginapan'] ?? 0);
    $transport = (float) ($row['uang_transport'] ?? 0);
    $thn = (int) ($row['tahun_anggaran'] ?? $defaultTahun);
    $isActive = (int) ($row['is_active'] ?? 0) === 1;
    ?>
    <tr data-filter-tipe="<?= SecurityHelper::e($tipe) ?>"
        data-filter-kategori="<?= SecurityHelper::e($kat) ?>"
        data-filter-tahun="<?= $thn ?>"
        data-filter-status="<?= $isActive ? 'aktif' : 'nonaktif' ?>">
        <td class="whitespace-nowrap font-mono text-xs text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
        <td class="whitespace-nowrap">
            <?php if ($isKota): ?>
                <span class="inline-flex rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">
                    Jaldis per Kota
                </span>
            <?php else: ?>
                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                    Uang Saku Kegiatan
                </span>
            <?php endif; ?>
        </td>
        <td class="min-w-[200px]" data-sort-value="<?= SecurityHelper::e($isKota ? $kota : $namaTarif) ?>">
            <?php if ($isKota): ?>
                <div class="font-semibold text-slate-900 dark:text-slate-100"><?= SecurityHelper::e($kota) ?></div>
                <div class="text-xs text-slate-500 dark:text-slate-400"><?= SecurityHelper::e($provinsi) ?></div>
            <?php else: ?>
                <div class="font-semibold text-slate-900 dark:text-slate-100"><?= SecurityHelper::e($namaTarif) ?></div>
                <span class="mt-1 inline-flex rounded-md border px-1.5 py-0.5 text-[10px] font-semibold <?= SecurityHelper::e($katBadgeClasses[$kat] ?? 'bg-slate-100 text-slate-700') ?>">
                    <?= SecurityHelper::e($katLabel) ?>
                </span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs font-semibold tabular-nums text-slate-900 dark:text-slate-100"
            data-sort-value="<?= number_format($harian, 2, '.', '') ?>">
            <?= SecurityHelper::e($formatRupiah($harian)) ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs tabular-nums <?= $isKota ? 'text-slate-700 dark:text-slate-200' : 'text-slate-400' ?>"
            data-sort-value="<?= number_format($penginapan, 2, '.', '') ?>">
            <?= $isKota ? SecurityHelper::e($formatRupiah($penginapan)) : '&mdash;' ?>
        </td>
        <td class="whitespace-nowrap text-right font-mono text-xs tabular-nums <?= $isKota ? 'text-slate-700 dark:text-slate-200' : 'text-slate-400' ?>"
            data-sort-value="<?= number_format($transport, 2, '.', '') ?>">
            <?= $isKota ? SecurityHelper::e($formatRupiah($transport)) : '&mdash;' ?>
        </td>
        <td class="whitespace-nowrap font-mono text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300" data-sort-value="<?= $thn ?>">
            <?= $thn ?>
        </td>
        <td class="whitespace-nowrap">
            <?php if ($isActive): ?>
                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
            <?php else: ?>
                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
            <?php endif; ?>
        </td>
        <td class="whitespace-nowrap text-right" data-dt-no-hl>
            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        data-sbu-edit
                        data-id="<?= $id ?>"
                        data-tipe="<?= SecurityHelper::e($tipe) ?>"
                        data-kategori="<?= SecurityHelper::e($kat) ?>"
                        data-nama-tarif="<?= SecurityHelper::e($namaTarif) ?>"
                        data-provinsi="<?= SecurityHelper::e($provinsi) ?>"
                        data-kota="<?= SecurityHelper::e($kota) ?>"
                        data-harian="<?= SecurityHelper::e(number_format($harian, 0, '', '')) ?>"
                        data-penginapan="<?= SecurityHelper::e(number_format($penginapan, 0, '', '')) ?>"
                        data-transport="<?= SecurityHelper::e(number_format($transport, 0, '', '')) ?>"
                        data-tahun="<?= $thn ?>"
                        data-active="<?= $isActive ? '1' : '0' ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Edit
                </button>
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_delete')) ?>"
                      method="POST"
                      data-confirm-title="Hapus Tarif SBU?"
                      data-confirm-text="<?= SecurityHelper::e('Hapus tarif ' . ($isKota ? $kota : $namaTarif) . ' (' . $thn . ')? Tarif yang sedang dipakai SPPD tidak dapat dihapus.') ?>"
                      data-confirm-btn="Ya, Hapus">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_sbu" value="<?= $id ?>">
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
<?php
endforeach;
$dtRowsHtml = (string) ob_get_clean();

$tahunOpts = [];
foreach ($tahunList as $y) {
    $tahunOpts[(string) $y] = (string) $y;
}
?>
<div class="space-y-6">
    <!-- Header & Quick Schema Buttons -->
    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <span class="badge-role">Standar Biaya Umum &middot; 2 Skema</span>
            <h2 class="mt-2 text-lg font-bold text-slate-900 dark:text-white">Master Tarif Perjalanan Dinas &amp; Uang Saku</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Mendukung <strong>Jaldis per Kota</strong> (uang harian, penginapan, transport) dan <strong>Uang Saku Kegiatan</strong> (Operasi SAR, Latihan, Siaga Khusus, Jaldis Umum).
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button"
                    data-sbu-create
                    data-schema="jaldis_kota"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 transition hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-200 dark:hover:bg-sky-500/25">
                + Tarif Jaldis Kota
            </button>
            <button type="button"
                    data-sbu-create
                    data-schema="uang_saku_kegiatan"
                    class="btn-role text-xs">
                + Tarif Uang Saku Kegiatan
            </button>
        </div>
    </section>

    <!-- Summary Strip -->
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Tarif SBU</div>
            <div class="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= count($sbuList) ?></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Jaldis per Kota</div>
            <div class="mt-1 font-mono text-2xl font-bold text-sky-700 tabular-nums dark:text-sky-400"><?= $countKota ?></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Uang Saku Kegiatan</div>
            <div class="mt-1 font-mono text-2xl font-bold text-amber-700 tabular-nums dark:text-amber-400"><?= $countUangSaku ?></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Tarif Aktif</div>
            <div class="mt-1 font-mono text-2xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400"><?= $countAktif ?></div>
        </div>
    </section>

    <!-- Data Table Pro -->
    <?php
    $dtId = 'tableMasterSbu';
    $dtSearchPlaceholder = 'Cari kota, provinsi, atau nama tarif...';
    $dtPills = [
        'key' => 'tipe',
        'items' => [
            ['value' => 'ALL', 'label' => 'Semua Skema (' . count($sbuList) . ')'],
            ['value' => 'jaldis_kota', 'label' => 'Jaldis per Kota (' . $countKota . ')'],
            ['value' => 'uang_saku_kegiatan', 'label' => 'Uang Saku Kegiatan (' . $countUangSaku . ')'],
        ],
    ];
    $dtFilters = [
        ['key' => 'kategori', 'label' => 'Kategori', 'options' => SPPD_KATEGORI_LABELS],
        ['key' => 'tahun', 'label' => 'Tahun', 'options' => $tahunOpts],
        ['key' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
    ];
    $dtSelectable = false;
    $dtPageSize = 10;
    $dtColumns = [
        ['label' => 'No', 'sortable' => false, 'class' => 'w-12'],
        ['label' => 'Skema', 'sortable' => true, 'type' => 'text', 'class' => 'w-40'],
        ['label' => 'Tujuan / Nama Tarif', 'sortable' => true, 'type' => 'text'],
        ['label' => 'Uang Harian', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Penginapan', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'Transport', 'sortable' => true, 'type' => 'number', 'class' => 'text-right'],
        ['label' => 'TA', 'sortable' => true, 'type' => 'number', 'class' => 'w-16'],
        ['label' => 'Status', 'sortable' => true, 'type' => 'text', 'class' => 'w-24'],
        ['label' => 'Aksi', 'sortable' => false, 'class' => 'text-right w-36'],
    ];
    $dtEmptyText = 'Belum ada tarif SBU tersimpan.';
    require SARSIP_ROOT . '/views/components/datatable_pro.php';
    ?>
</div>

<!-- Create / Edit Dual-Schema Dialog -->
<dialog id="modalSbuForm"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <form id="formSbuModal"
          action="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_store')) ?>"
          method="POST"
          data-store-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_store')) ?>"
          data-update-url="<?= SecurityHelper::e(AppUrlHelper::url('?action=sbu_update')) ?>"
          class="p-6">
        <?= CsrfHelper::field() ?>
        <input type="hidden" name="id_sbu" id="sbu_id" value="">

        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 id="sbu_modal_title" class="text-base font-bold text-slate-900 dark:text-white">Tambah Tarif SBU</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pilih skema tarif sesuai jenis kegiatan perjalanan dinas.</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="sbu_tipe" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Skema Tarif <span class="text-rose-500">*</span></label>
                    <select id="sbu_tipe" name="tipe_tarif" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="jaldis_kota">Jaldis per Kota</option>
                        <option value="uang_saku_kegiatan">Uang Saku Kegiatan</option>
                    </select>
                </div>
                <div>
                    <label for="sbu_tahun" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Anggaran <span class="text-rose-500">*</span></label>
                    <input type="number" id="sbu_tahun" name="tahun_anggaran" min="2000" max="2155" required value="<?= $defaultTahun ?>"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <!-- Fields for jaldis_kota -->
            <div id="sbu_group_kota" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="sbu_provinsi" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Provinsi <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_provinsi" name="provinsi" maxlength="100" placeholder="Sulawesi Tenggara"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="sbu_kota" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kota Tujuan <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_kota" name="kota_tujuan" maxlength="120" placeholder="Baubau"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <!-- Fields for uang_saku_kegiatan -->
            <div id="sbu_group_kegiatan" class="hidden grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="sbu_kategori" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kategori Kegiatan <span class="text-rose-500">*</span></label>
                    <select id="sbu_kategori" name="kategori_kegiatan"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach (SPPD_KATEGORI_LABELS as $kVal => $kLabel): ?>
                            <option value="<?= SecurityHelper::e($kVal) ?>"><?= SecurityHelper::e($kLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="sbu_nama_tarif" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Tarif <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_nama_tarif" name="nama_tarif" maxlength="150"
                           placeholder="Uang Saku Ops SAR — Tim Lapangan"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label for="sbu_harian" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Uang Harian (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" id="sbu_harian" name="uang_harian" inputmode="numeric" required value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div id="sbu_wrap_penginapan">
                    <label for="sbu_penginapan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penginapan / Malam</label>
                    <input type="text" id="sbu_penginapan" name="uang_penginapan" inputmode="numeric" value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div id="sbu_wrap_transport">
                    <label for="sbu_transport" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Transport (Rp)</label>
                    <input type="text" id="sbu_transport" name="uang_transport" inputmode="numeric" value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                <input type="checkbox" id="sbu_is_active" name="is_active" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Aktif (tersedia untuk auto-fill pada formulir E-SPPD)
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-dialog-close
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </button>
            <button type="submit" class="btn-role" id="sbu_submit_btn">Simpan Tarif SBU</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dlg = document.getElementById('modalSbuForm');
    const form = document.getElementById('formSbuModal');
    const titleEl = document.getElementById('sbu_modal_title');
    const submitBtn = document.getElementById('sbu_submit_btn');
    const idInput = document.getElementById('sbu_id');
    const tipeSelect = document.getElementById('sbu_tipe');
    const tahunInput = document.getElementById('sbu_tahun');
    const provInput = document.getElementById('sbu_provinsi');
    const kotaInput = document.getElementById('sbu_kota');
    const katSelect = document.getElementById('sbu_kategori');
    const namaInput = document.getElementById('sbu_nama_tarif');
    const harianInput = document.getElementById('sbu_harian');
    const penginapanInput = document.getElementById('sbu_penginapan');
    const transportInput = document.getElementById('sbu_transport');
    const activeInput = document.getElementById('sbu_is_active');

    const groupKota = document.getElementById('sbu_group_kota');
    const groupKegiatan = document.getElementById('sbu_group_kegiatan');
    const wrapPenginapan = document.getElementById('sbu_wrap_penginapan');
    const wrapTransport = document.getElementById('sbu_wrap_transport');

    function syncSchemaVisibility() {
        const isKota = tipeSelect.value === 'jaldis_kota';
        groupKota.classList.toggle('hidden', !isKota);
        groupKota.classList.toggle('grid', isKota);
        groupKegiatan.classList.toggle('hidden', isKota);
        groupKegiatan.classList.toggle('grid', !isKota);
        wrapPenginapan.classList.toggle('hidden', !isKota);
        wrapTransport.classList.toggle('hidden', !isKota);

        provInput.required = isKota;
        provInput.disabled = !isKota;
        kotaInput.required = isKota;
        kotaInput.disabled = !isKota;
        penginapanInput.disabled = !isKota;
        transportInput.disabled = !isKota;

        namaInput.required = !isKota;
        namaInput.disabled = isKota;
        if (isKota) {
            namaInput.value = '';
            katSelect.value = 'jaldis_umum';
        }
    }

    if (tipeSelect) {
        tipeSelect.addEventListener('change', syncSchemaVisibility);
    }

    document.querySelectorAll('[data-sbu-create]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            const schema = btn.dataset.schema || 'jaldis_kota';
            form.action = form.dataset.storeUrl || form.action;
            titleEl.textContent = schema === 'jaldis_kota' ? 'Tambah Tarif Jaldis per Kota' : 'Tambah Tarif Uang Saku Kegiatan';
            submitBtn.textContent = 'Simpan Tarif SBU';
            idInput.value = '';
            tipeSelect.value = schema;
            tahunInput.value = '<?= $defaultTahun ?>';
            provInput.value = '';
            kotaInput.value = '';
            katSelect.value = schema === 'jaldis_kota' ? 'jaldis_umum' : 'operasi_sar';
            namaInput.value = '';
            harianInput.value = '0';
            penginapanInput.value = '0';
            transportInput.value = '0';
            activeInput.checked = true;
            syncSchemaVisibility();
            dlg.showModal();
        });
    });

    document.querySelectorAll('[data-sbu-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!dlg || !form) return;
            form.action = form.dataset.updateUrl || form.action;
            titleEl.textContent = 'Edit Tarif SBU';
            submitBtn.textContent = 'Simpan Perubahan';
            idInput.value = btn.dataset.id || '';
            tipeSelect.value = btn.dataset.tipe || 'jaldis_kota';
            tahunInput.value = btn.dataset.tahun || '<?= $defaultTahun ?>';
            provInput.value = btn.dataset.provinsi || '';
            kotaInput.value = btn.dataset.kota || '';
            katSelect.value = btn.dataset.kategori || 'jaldis_umum';
            namaInput.value = btn.dataset.tipe === 'jaldis_kota' ? '' : (btn.dataset.namaTarif || '');
            harianInput.value = btn.dataset.harian || '0';
            penginapanInput.value = btn.dataset.penginapan || '0';
            transportInput.value = btn.dataset.transport || '0';
            activeInput.checked = btn.dataset.active === '1';
            syncSchemaVisibility();
            dlg.showModal();
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const parentDlg = btn.closest('dialog');
            if (parentDlg) parentDlg.close();
        });
    });

    document.querySelectorAll('form[data-confirm-title]').forEach(function (confirmForm) {
        confirmForm.addEventListener('submit', function (e) {
            if (confirmForm.dataset.confirmed === '1') return;
            e.preventDefault();
            window.confirmAction({
                title: confirmForm.dataset.confirmTitle || 'Konfirmasi',
                text: confirmForm.dataset.confirmText || 'Apakah Anda yakin?',
                confirmText: confirmForm.dataset.confirmBtn || 'Ya, Hapus',
                isDanger: true,
            }).then(function (ok) {
                if (ok) {
                    confirmForm.dataset.confirmed = '1';
                    confirmForm.submit();
                }
            });
        });
    });
});
</script>
