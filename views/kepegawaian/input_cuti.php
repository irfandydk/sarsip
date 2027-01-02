<?php
declare(strict_types=1);

$pegawaiList = is_array($pegawaiList ?? null) ? $pegawaiList : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$jenisList = is_array($jenisList ?? null) ? $jenisList : [];
$liburDates = is_array($liburDates ?? null) ? $liburDates : [];
$nextNomor = is_array($nextNomor ?? null) ? $nextNomor : ['nomor_urut' => 1, 'nomor_surat' => ''];
$saldoMap = is_array($saldoMap ?? null) ? $saldoMap : [];
$today = (string) ($today ?? date('Y-m-d'));

$liburJson = json_encode(array_values($liburDates), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$saldoJson = json_encode((object) $saldoMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$jenisMeta = [];
foreach ($jenisList as $j) {
    $jenisMeta[(int) $j['id_jenis']] = (int) ($j['kuota_default'] ?? 0);
}
$jenisJson = json_encode((object) $jenisMeta, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="mx-auto max-w-4xl space-y-4">
    <div class="flex items-center justify-end">
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>"
           class="btn-secondary">
            &larr; Riwayat Cuti
        </a>
    </div>

    <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=cuti_store')) ?>"
          method="POST"
          id="formInputCuti"
          class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <?= CsrfHelper::field() ?>

        <!-- Section 1: Identitas Surat -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="cuti_nomor_surat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nomor Surat Cuti (tanpa prefix <span class="font-mono">SIC.</span>)
                </label>
                <div class="flex overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:ring-2 focus-within:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-800">
                    <span class="inline-flex items-center border-r border-slate-300 bg-slate-100 px-3 font-mono text-xs font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-700 dark:text-slate-200">SIC.</span>
                    <input type="text"
                           id="cuti_nomor_surat"
                           name="nomor_surat"
                           maxlength="100"
                           value="<?= SecurityHelper::e((string) ($nextNomor['nomor_surat'] ?? '')) ?>"
                           placeholder="001/KP.06/XII/SARKDI-2026"
                           class="w-full border-0 bg-transparent px-3 py-2 font-mono text-sm text-slate-900 focus:outline-none dark:text-slate-100">
                </div>
                <input type="hidden" name="preview_nomor_surat" id="cuti_preview_nomor"
                       value="<?= SecurityHelper::e((string) ($nextNomor['nomor_surat'] ?? '')) ?>">
                <input type="hidden" name="nomor_manual" id="cuti_nomor_manual" value="0">
                <p id="cuti_nomor_helper" class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">
                    Otomatis #<?= (int) ($nextNomor['nomor_urut'] ?? 1) ?> &middot; bisa diedit manual
                </p>
            </div>

            <div>
                <label for="cuti_tgl_pengajuan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pengajuan</label>
                <input type="date" id="cuti_tgl_pengajuan" name="tgl_pengajuan"
                       value="<?= SecurityHelper::e($today) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
        </div>

        <!-- Section 2: Pegawai & Info Saldo -->
        <div class="space-y-3 border-t border-slate-100 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">I. Pegawai Pemohon</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="cuti_id_pegawai" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Pegawai <span class="text-rose-600 dark:text-rose-400">*</span></label>
                    <select id="cuti_id_pegawai" name="id_pegawai" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Pegawai --</option>
                        <?php foreach ($pegawaiList as $peg): ?>
                            <?php
                            $pStat = PegawaiModel::normalizeStatus($peg['status_kepegawaian'] ?? null, (string) ($peg['nip'] ?? ''), (string) ($peg['pangkat_golongan'] ?? ''));
                            $pStatLbl = PegawaiModel::STATUS_LABELS[$pStat] ?? 'PNS';
                            ?>
                            <option value="<?= (int) $peg['id_pegawai'] ?>">
                                <?= SecurityHelper::e((string) $peg['nama_lengkap']) ?> — <?= SecurityHelper::e((string) ($peg['nip'] ?? '-')) ?> [<?= SecurityHelper::e($pStatLbl) ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Live Info Card -->
                <div id="pegawaiInfoBox" class="hidden rounded-xl border border-teal-200 bg-teal-50/60 p-4 text-xs dark:border-teal-500/30 dark:bg-teal-500/10 md:col-span-2">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                        <div>
                            <div class="text-slate-500 dark:text-slate-400">Masa Kerja (Otomatis)</div>
                            <div id="info_mk" class="mt-0.5 font-mono font-bold text-slate-900 dark:text-white">-</div>
                        </div>
                        <div>
                            <div class="text-slate-500 dark:text-slate-400">Sisa N-2</div>
                            <div id="info_n2" class="mt-0.5 font-mono text-base font-bold text-slate-900 tabular-nums dark:text-white">0</div>
                        </div>
                        <div>
                            <div class="text-slate-500 dark:text-slate-400">Sisa N-1</div>
                            <div id="info_n1" class="mt-0.5 font-mono text-base font-bold text-slate-900 tabular-nums dark:text-white">0</div>
                        </div>
                        <div>
                            <div class="text-slate-500 dark:text-slate-400">Sisa N / Total</div>
                            <div class="mt-0.5 font-mono text-base font-bold text-teal-700 tabular-nums dark:text-teal-300">
                                <span id="info_n">12</span> <span class="text-xs font-normal text-slate-700 dark:text-slate-300">(Total: <span id="info_total" class="text-slate-700 dark:text-slate-300">12</span> hr)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="masa_kerja_tahun" id="input_mk_tahun" value="">
                <input type="hidden" name="masa_kerja_bulan" id="input_mk_bulan" value="">

                <div>
                    <label for="cuti_id_atasan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Atasan Langsung (TTD Blok VII)</label>
                    <select id="cuti_id_atasan" name="id_atasan"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Pejabat (Opsional) --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>">
                                <?= SecurityHelper::e((string) $pj['nama_lengkap']) ?> (<?= SecurityHelper::e((string) $pj['jabatan']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="cuti_id_pejabat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pejabat Berwenang (TTD Blok VIII)</label>
                    <select id="cuti_id_pejabat" name="id_pejabat"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">-- Default Pimpinan Satker --</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <option value="<?= (int) $pj['id_pejabat'] ?>">
                                <?= SecurityHelper::e((string) $pj['nama_lengkap']) ?> (<?= SecurityHelper::e((string) $pj['jabatan']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Section 3: Jenis, Tanggal & Durasi -->
        <div class="space-y-3 border-t border-slate-100 pt-5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">II. Detail &amp; Durasi Cuti</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="cuti_id_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Cuti <span class="text-rose-600 dark:text-rose-400">*</span></label>
                    <select id="cuti_id_jenis" name="id_jenis" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <?php foreach ($jenisList as $j): ?>
                            <option value="<?= (int) $j['id_jenis'] ?>">
                                <?= SecurityHelper::e((string) $j['nama_jenis']) ?>
                                <?= (int) ($j['kuota_default'] ?? 0) > 0 ? ' (Memotong Kuota)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="cuti_tgl_mulai" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Mulai <span class="text-rose-600 dark:text-rose-400">*</span></label>
                    <input type="date" id="cuti_tgl_mulai" name="tgl_mulai" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label for="cuti_tgl_selesai" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Selesai <span class="text-rose-600 dark:text-rose-400">*</span></label>
                    <input type="date" id="cuti_tgl_selesai" name="tgl_selesai" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm dark:border-slate-800 dark:bg-slate-800/60">
                <div>
                    <span class="text-slate-600 dark:text-slate-400">Estimasi Hari Kerja (tanpa Sabtu/Minggu &amp; libur):</span>
                    <span id="calcHariKerja" class="ml-2 font-mono text-lg font-bold text-teal-700 tabular-nums dark:text-teal-300">0</span>
                    <span class="text-xs text-slate-600 dark:text-slate-300">hari</span>
                </div>
                <div id="calcWarning" class="hidden rounded-full border border-rose-300 bg-rose-50 px-3 py-0.5 text-xs font-semibold text-rose-700 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300"></div>
            </div>
        </div>

        <!-- Section 4: Alasan & Alamat -->
        <div class="space-y-4 border-t border-slate-100 pt-5 dark:border-slate-800">
            <div>
                <label for="cuti_alasan" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alasan Cuti <span class="text-rose-600 dark:text-rose-400">*</span></label>
                <textarea id="cuti_alasan" name="alasan" rows="3" required
                          placeholder="Tuliskan alasan permohonan cuti..."
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>
            <div>
                <label for="cuti_alamat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Selama Menjalankan Cuti</label>
                <textarea id="cuti_alamat" name="alamat_selama_cuti" rows="2"
                          placeholder="Alamat domisili atau tujuan selama menjalankan cuti..."
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-5 dark:border-slate-800">
            <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=riwayat_cuti')) ?>"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                Batal
            </a>
            <button type="submit" class="btn-role">
                Simpan Pengajuan Cuti
            </button>
        </div>
    </form>
</div>

<script id="cutiLiburData" type="application/json"><?= $liburJson ?: '[]' ?></script>
<script id="cutiSaldoData" type="application/json"><?= $saldoJson ?: '{}' ?></script>
<script id="cutiJenisData" type="application/json"><?= $jenisJson ?: '{}' ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const liburSet = new Set(JSON.parse(document.getElementById('cutiLiburData').textContent || '[]'));
    const saldoMap = JSON.parse(document.getElementById('cutiSaldoData').textContent || '{}');
    const jenisMeta = JSON.parse(document.getElementById('cutiJenisData').textContent || '{}');

    const selPeg = document.getElementById('cuti_id_pegawai');
    const selJenis = document.getElementById('cuti_id_jenis');
    const tglMulai = document.getElementById('cuti_tgl_mulai');
    const tglSelesai = document.getElementById('cuti_tgl_selesai');
    const infoBox = document.getElementById('pegawaiInfoBox');
    const calcEl = document.getElementById('calcHariKerja');
    const warnEl = document.getElementById('calcWarning');

    function hitungHariKerja(startStr, endStr) {
        if (!startStr || !endStr || endStr < startStr) return 0;
        const cur = new Date(startStr + 'T00:00:00');
        const end = new Date(endStr + 'T00:00:00');
        let count = 0;
        while (cur <= end) {
            const dow = cur.getDay();
            const y = cur.getFullYear();
            const m = String(cur.getMonth() + 1).padStart(2, '0');
            const d = String(cur.getDate()).padStart(2, '0');
            const iso = y + '-' + m + '-' + d;
            if (dow !== 0 && dow !== 6 && !liburSet.has(iso)) count++;
            cur.setDate(cur.getDate() + 1);
        }
        return count;
    }

    function refreshAll() {
        const pid = selPeg.value;
        const info = pid && saldoMap[pid] ? saldoMap[pid] : null;
        if (info) {
            infoBox.classList.remove('hidden');
            document.getElementById('info_mk').textContent = info.mk_label || '-';
            document.getElementById('info_n2').textContent = String(info.sisa_n2);
            document.getElementById('info_n1').textContent = String(info.sisa_n1);
            document.getElementById('info_n').textContent = String(info.sisa_n);
            document.getElementById('info_total').textContent = String(info.total);
            document.getElementById('input_mk_tahun').value = String(info.mk_tahun);
            document.getElementById('input_mk_bulan').value = String(info.mk_bulan);
        } else {
            infoBox.classList.add('hidden');
        }

        const days = hitungHariKerja(tglMulai.value, tglSelesai.value);
        calcEl.textContent = String(days);
        const kuotaJenis = parseInt(jenisMeta[selJenis.value] || '0', 10);
        if (info && kuotaJenis > 0 && days > info.total) {
            warnEl.textContent = 'Kuota tidak cukup (tersedia ' + info.total + ' hr)';
            warnEl.classList.remove('hidden');
        } else {
            warnEl.classList.add('hidden');
        }
    }

    const nomorInput = document.getElementById('cuti_nomor_surat');
    const previewInput = document.getElementById('cuti_preview_nomor');
    const manualFlag = document.getElementById('cuti_nomor_manual');
    if (nomorInput && previewInput && manualFlag) {
        const helperEl = document.getElementById('cuti_nomor_helper');
        const autoHelperText = helperEl ? helperEl.textContent.trim() : '';
        nomorInput.addEventListener('input', function () {
            const val = nomorInput.value.trim();
            const manual = (val !== '' && val !== previewInput.value.trim());
            manualFlag.value = manual ? '1' : '0';
            if (helperEl) helperEl.textContent = manual ? 'Manual' : autoHelperText;
        });
    }

    selPeg.addEventListener('change', refreshAll);
    selJenis.addEventListener('change', refreshAll);
    tglMulai.addEventListener('change', refreshAll);
    tglSelesai.addEventListener('change', refreshAll);
    refreshAll();
});
</script>
