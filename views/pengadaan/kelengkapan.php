<?php
declare(strict_types=1);

$kategoriAktif = (string) ($kategoriAktif ?? 'barang');
$definisi = (string) ($definisi ?? '');
$batasSpk = (int) ($batasSpk ?? 200000000);
$perFase = is_array($perFase ?? null) ? $perFase : [];
$perMetode = is_array($perMetode ?? null) ? $perMetode : [];
$target = is_array($target ?? null) ? $target : ['sekaligus' => 0, 'termin' => 0];
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
?>
<div class="space-y-4">
    <!-- Acuan Regulasi PerLKPP No. 3 Tahun 2026 -->
    <div class="print:hidden">
        <?php
        $acuanModul = DokumenAcuanModel::MODUL_PENGADAAN_REGULASI;
        $acuanList = is_array($acuanList ?? null) ? $acuanList : [];
        $acuanDefaultTahun = 2026;
        $acuanTitle = 'Acuan Regulasi Pengadaan (PerLKPP No. 3/2026)';
        $acuanSubtitle = 'Peraturan LKPP Nomor 3 Tahun 2026 tentang Pedoman Persiapan dan Pelaksanaan PBJP Melalui Penyedia.';
        $acuanPlaceholderJudul = 'Peraturan LKPP Nomor 3 Tahun 2026';
        $acuanPlaceholderNomor = 'Peraturan LKPP No. 3 Tahun 2026';
        require SARSIP_ROOT . '/views/components/dokumen_acuan_panel.php';
        ?>
    </div>

    <!-- Category Tabs + Print Button -->
    <div class="print:hidden flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Kategori Pengadaan">
            <?php foreach (PengadaanKategoriService::KATEGORI as $kunci => $label): ?>
                <?php $isAktif = ($kunci === $kategoriAktif); ?>
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kelengkapan&kategori=' . $kunci)) ?>"
                   role="tab"
                   aria-selected="<?= $isAktif ? 'true' : 'false' ?>"
                   class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition <?= $isAktif ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-500 dark:bg-emerald-700' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' ?>">
                    <?= $e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <button type="button" onclick="window.print()" class="btn-secondary text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- Summary & Simultaneous/Termin Target -->
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <section class="surface-card p-5 lg:col-span-2">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Panduan &amp; Ceklis Dokumen</div>
            <h2 class="mt-1 text-lg font-bold text-slate-900 dark:text-white"><?= $e(PengadaanKategoriService::KATEGORI[$kategoriAktif] ?? $kategoriAktif) ?></h2>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300"><?= $e($definisi) ?></p>
            <div class="mt-3">
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_kontrak_form&kategori=' . rawurlencode($kategoriAktif))) ?>" class="btn-role text-xs">Buat Paket Ini</a>
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 text-xs sm:grid-cols-2">
                <div>
                    <dt class="font-semibold text-slate-900 dark:text-white">Jenis kontrak berlaku</dt>
                    <dd class="mt-0.5 text-slate-600 dark:text-slate-300"><?= $e(implode(', ', array_keys(PengadaanKategoriService::jenisKontrakBerlaku($kategoriAktif)))) ?></dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-900 dark:text-white">Metode pemilihan</dt>
                    <dd class="mt-0.5 text-slate-600 dark:text-slate-300"><?= $e(implode(', ', PengadaanKategoriService::metodeBerlaku($kategoriAktif))) ?></dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-900 dark:text-white">Bentuk kontrak</dt>
                    <dd class="mt-0.5 text-slate-600 dark:text-slate-300">
                        <?php if (isset(PengadaanKategoriService::KATEGORI_KUITANSI[$kategoriAktif])): ?>
                            Kuitansi s.d. Rp 50 jt (SPK juga boleh bila diperlukan); SPK s.d. Rp <?= $e(number_format($batasSpk, 0, ',', '.')) ?>; di atasnya Surat Perjanjian
                        <?php else: ?>
                            SPK s.d. Rp <?= $e(number_format($batasSpk, 0, ',', '.')) ?>; di atasnya Surat Perjanjian
                        <?php endif; ?>
                    </dd>
                </div>
                <?php if (PengadaanKategoriService::adaFho(['kategori_pengadaan' => $kategoriAktif])): ?>
                    <div>
                        <dt class="font-semibold text-slate-900 dark:text-white">Masa pemeliharaan</dt>
                        <dd class="mt-0.5 text-slate-600 dark:text-slate-300">Wajib diisi sejak PHO; default <?= (int) PengadaanKategoriService::MASA_PEMELIHARAAN_DEFAULT ?> hari kalender</dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>

        <section class="surface-card p-5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Target Dokumen Bernomor</div>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                    <div class="font-mono text-2xl font-bold text-slate-900 tabular-nums dark:text-white"><?= (int) ($target['sekaligus'] ?? 0) ?></div>
                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Sekaligus</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/60">
                    <div class="font-mono text-2xl font-bold text-emerald-700 tabular-nums dark:text-emerald-400"><?= (int) ($target['termin'] ?? 0) ?></div>
                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Termin (2 tahap)</div>
                </div>
            </div>
            <p class="mt-3 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                Dihitung untuk metode Pengadaan Langsung &amp; bentuk SPK. Setiap termin tambahan menambah 3 dokumen bernomor
                (<?= $e(PengadaanKategoriService::singkatanDokumen('BAPP', ['kategori_pengadaan' => $kategoriAktif])) ?>, BAST, BAP).
            </p>
        </section>
    </div>

    <!-- Document Matrix by Phase -->
    <section class="surface-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Dokumen per Fase</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                    <tr>
                        <th class="w-10 px-4 py-2.5 text-center font-semibold">No</th>
                        <th class="min-w-[230px] px-4 py-2.5 font-semibold">Dokumen</th>
                        <th class="whitespace-nowrap px-4 py-2.5 font-semibold">Penerbit</th>
                        <th class="whitespace-nowrap px-4 py-2.5 font-semibold">Pola Nomor E-SAR</th>
                        <th class="min-w-[220px] px-4 py-2.5 font-semibold">Ketentuan Hukum</th>
                        <th class="print:hidden whitespace-nowrap px-4 py-2.5 text-right font-semibold">Pratinjau</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php $no = 1; ?>
                    <?php foreach (PengadaanPanduanService::FASE as $fase): ?>
                        <?php if (empty($perFase[$fase])) { continue; } ?>
                        <tr class="no-zebra-row bg-slate-100/80 dark:bg-slate-800/80">
                            <td colspan="6" class="px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                Fase <?= $e($fase) ?>
                            </td>
                        </tr>
                        <?php foreach ($perFase[$fase] as $idx => $b): ?>
                            <?php $zebra = ($idx % 2 === 1) ? 'bg-slate-50/50 dark:bg-slate-800/25' : ''; ?>
                            <tr class="<?= $zebra ?> align-top">
                                <td class="px-4 py-3 text-center font-mono text-slate-500 tabular-nums"><?= $no++ ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900 dark:text-white"><?= $e($b['nama']) ?></div>
                                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span class="font-mono font-semibold text-slate-700 dark:text-slate-300"><?= $e($b['singkatan']) ?></span> &mdash; <?= $e($b['fungsi']) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300"><?= $e($b['penerbit']) ?></td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <?php if (!empty($b['bernomor'])): ?>
                                        <div class="font-mono text-[11px] font-semibold text-slate-900 dark:text-slate-100"><?= $e($b['pola_penomoran']) ?></div>
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400"><?= $e($b['nama_jenis']) ?></div>
                                    <?php else: ?>
                                        <span class="text-slate-600 dark:text-slate-400">Tanpa nomor</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300"><?= $e($b['syarat']) ?></td>
                                <td class="print:hidden whitespace-nowrap px-4 py-3 text-right">
                                    <?php if (!empty($b['template_id'])): ?>
                                        <a href="<?= $e(AppUrlHelper::url('?page=doc_canvas&doc_type=pengadaan_tpl&ref_id=' . (int) $b['template_id'] . '&preview=1')) ?>"
                                           target="_blank"
                                           rel="noopener"
                                           class="tbl-btn-sky">
                                            Canvas
                                        </a>
                                    <?php else: ?>
                                        <span class="text-[11px] text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Selection Methods & Legal Basis -->
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="surface-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Dokumen Pemilihan per Metode</h3>
            </div>
            <table class="min-w-full divide-y divide-slate-100 text-left text-xs dark:divide-slate-800">
                <tbody>
                    <?php foreach ($perMetode as $idx => $m): ?>
                        <tr class="<?= ($idx % 2 === 1) ? 'bg-slate-50/50 dark:bg-slate-800/25' : '' ?> align-top">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white"><?= $e($m['metode']) ?></td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-emerald-700 dark:text-emerald-400"><?= $e($m['hulu']) ?></td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300"><?= $e($m['catatan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="surface-card space-y-3 p-5 text-xs text-slate-600 dark:text-slate-300">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Catatan Alur &amp; Dasar Hukum</h3>
            <ul class="list-disc space-y-1.5 pl-4 leading-relaxed">
                <li>Dokumen pokok dialokasikan dari halaman Detail Paket Kontrak ke buku <span class="font-mono">penomoran_surat</span> E-SAR; termin berikutnya terkunci hingga termin sebelumnya bernomor lengkap.</li>
                <li>Bentuk kontrak (Kuitansi / SPK / Surat Perjanjian / Surat Pesanan) divalidasi otomatis sesuai Pasal 28 Perpres 46/2025.</li>
                <?php if ($kategoriAktif === 'konstruksi'): ?>
                    <li>BAST tahap terakhir berlaku sebagai PHO; BAST Akhir (FHO) diterbitkan setelah masa pemeliharaan berakhir.</li>
                <?php elseif ($kategoriAktif === 'barang'): ?>
                    <li>Pengadaan Barang menggunakan Surat Perintah Pengiriman (SPP) yang diterbitkan maks. 14 hari kalender sejak Kontrak dan ditandatangani Penyedia maks. 7 hari kalender.</li>
                <?php elseif ($kategoriAktif === 'konsultansi'): ?>
                    <li>Kemajuan pekerjaan dibuktikan dengan Berita Acara Penerimaan Laporan; LPP tidak diterbitkan.</li>
                <?php endif; ?>
            </ul>
            <div class="border-t border-slate-100 pt-2.5 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                Perpres 16/2018 jo. Perpres 12/2021 jo. Perpres 46/2025 &middot; Peraturan LKPP Nomor 3 Tahun 2026 (BNRI Tahun 2026 Nomor 663).
            </div>
        </section>
    </div>
</div>
