<?php
declare(strict_types=1);

$settings = is_array($settings ?? null) ? $settings : [];
$report = is_array($report ?? null) ? $report : [];
$tab = (string) ($tab ?? 'jabatan');
$tahun = (int) ($tahun ?? date('Y'));
$printedAt = (string) ($printedAt ?? date('Y-m-d'));
$kota = (string) ($settings['kota_instansi'] ?? 'Kendari');
$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$fmtPct = static fn (float $n): string => str_replace('.', ',', number_format($n, 1, '.', '')) . '%';

$heading = match ($tab) {
    'golongan' => 'LAPORAN REKAPITULASI PANGKAT & GOLONGAN PEGAWAI',
    'monitoring' => 'LAPORAN MONITORING BUP, KGB & SATYALANCANA KARYA SATYA',
    default => 'LAPORAN STATISTIK JABATAN, JENJANG & TMT JABATAN PEGAWAI',
};
?>
<div class="mx-auto max-w-[1100px] p-6 text-black">
    <div class="no-print mb-6 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
        <div class="text-xs text-slate-600">
            Pratinjau cetak <strong><?= $e($heading) ?></strong> &middot; per <?= $e(DateHelper::formatIndo($printedAt)) ?>.
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Tutup</button>
            <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Cetak / Simpan PDF</button>
        </div>
    </div>

    <?php
    $kopData = $settings;
    require (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . '/views/components/kop_surat.php';
    ?>

    <section class="mb-4 text-center">
        <h1 class="text-base font-bold uppercase tracking-wide"><?= $e($heading) ?></h1>
        <p class="mt-0.5 text-xs">
            <?= $tab === 'monitoring' ? ('Tahun Acuan: <strong>' . $tahun . '</strong> &middot; ') : '' ?>
            Data per tanggal <strong><?= $e(DateHelper::formatIndo($printedAt)) ?></strong>
        </p>
    </section>

    <?php if ($tab === 'jabatan'): ?>
        <?php
        $groups = is_array($report['groups'] ?? null) ? $report['groups'] : [];
        $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
        ?>
        <h2 class="mb-1.5 text-xs font-bold uppercase">I. Rekapitulasi per Kelompok Jabatan &amp; Jenjang (Total: <?= (int) ($report['total_pegawai'] ?? 0) ?> Pegawai)</h2>
        <table class="mb-5 w-full border-collapse border border-black text-[10px]">
            <thead>
                <tr>
                    <th class="border border-black px-2 py-1.5 text-left">KELOMPOK / JABATAN</th>
                    <th class="border border-black px-2 py-1.5 text-left">JENJANG / KELAS</th>
                    <th class="border border-black px-2 py-1.5 text-right">JUMLAH</th>
                    <th class="border border-black px-2 py-1.5 text-right">%</th>
                    <th class="border border-black px-2 py-1.5 text-right">TMT TERISI</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($groups as $g): ?>
                    <tr class="doc-no-break font-bold">
                        <td colspan="2" class="border border-black px-2 py-1"><?= $e($g['group_label']) ?></td>
                        <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) $g['count'] ?></td>
                        <td class="border border-black px-2 py-1 text-right font-mono"><?= $e($fmtPct((float) $g['pct'])) ?></td>
                        <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) $g['tmt_terisi'] ?>/<?= (int) $g['count'] ?></td>
                    </tr>
                    <?php foreach ($g['items'] as $it): ?>
                        <tr class="doc-no-break">
                            <td class="border border-black py-1 pl-5 pr-2"><?= $e($it['jabatan']) ?></td>
                            <td class="border border-black px-2 py-1"><?= $e($it['jenjang']) ?></td>
                            <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) $it['count'] ?></td>
                            <td class="border border-black px-2 py-1 text-right font-mono"><?= $e($fmtPct((float) $it['pct'])) ?></td>
                            <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) $it['tmt_terisi'] ?>/<?= (int) $it['count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2 class="mb-1.5 text-xs font-bold uppercase">II. Daftar Pegawai &amp; TMT Jabatan</h2>
        <table class="w-full border-collapse border border-black text-[9.5px]">
            <thead>
                <tr>
                    <th class="border border-black px-1.5 py-1.5 text-center">NO</th>
                    <th class="border border-black px-2 py-1.5 text-left">NAMA / NIP</th>
                    <th class="border border-black px-2 py-1.5 text-left">STATUS</th>
                    <th class="border border-black px-2 py-1.5 text-left">JABATAN</th>
                    <th class="border border-black px-2 py-1.5 text-left">KELOMPOK / JENJANG</th>
                    <th class="border border-black px-2 py-1.5 text-left">UNIT KERJA</th>
                    <th class="border border-black px-2 py-1.5 text-left">TMT JABATAN</th>
                    <th class="border border-black px-2 py-1.5 text-left">LAMA</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr class="doc-no-break">
                        <td class="border border-black px-1.5 py-1 text-center font-mono"><?= $i + 1 ?></td>
                        <td class="border border-black px-2 py-1">
                            <div class="font-semibold"><?= $e($r['nama_lengkap'] ?? '-') ?></div>
                            <div class="font-mono text-[8.5px]"><?= $e($r['nip'] ?? '-') ?></div>
                        </td>
                        <td class="border border-black px-2 py-1"><?= $e($r['status_label'] ?? 'PNS') ?></td>
                        <td class="border border-black px-2 py-1"><?= $e($r['jabatan'] ?? '-') ?></td>
                        <td class="border border-black px-2 py-1"><?= $e($r['group_label'] ?? '-') ?><?= ($r['jenjang'] ?? '-') !== '-' ? ' (' . $e($r['jenjang']) . ')' : '' ?></td>
                        <td class="border border-black px-2 py-1"><?= $e($r['unit_short'] ?? '-') ?></td>
                        <td class="border border-black px-2 py-1 font-mono"><?= !empty($r['tmt_jabatan_clean']) ? $e(DateHelper::formatIndo((string) $r['tmt_jabatan_clean'])) : '-' ?></td>
                        <td class="border border-black px-2 py-1 font-mono"><?= $e($r['lama_menjabat_label'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($tab === 'golongan'): ?>
        <?php
        $summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
        $units = is_array($report['units'] ?? null) ? $report['units'] : [];
        $matrix = is_array($report['matrix'] ?? null) ? $report['matrix'] : [];
        $colTotals = is_array($report['col_totals'] ?? null) ? $report['col_totals'] : [];
        $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
        ?>
        <h2 class="mb-1.5 text-xs font-bold uppercase">I. Rekapitulasi Golongan / Status &times; Unit Kerja</h2>
        <table class="mb-5 w-full border-collapse border border-black text-[10px]">
            <thead>
                <tr>
                    <th class="border border-black px-2 py-1.5 text-left">GOLONGAN / STATUS</th>
                    <th class="border border-black px-2 py-1.5 text-left">RINCIAN RUANG</th>
                    <?php foreach ($units as $u): ?>
                        <th class="border border-black px-2 py-1.5 text-right"><?= $e($u) ?></th>
                    <?php endforeach; ?>
                    <th class="border border-black px-2 py-1.5 text-right">TOTAL</th>
                    <th class="border border-black px-2 py-1.5 text-right">%</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($summary as $b): ?>
                    <?php
                    $gKey = (string) $b['key'];
                    $subStr = [];
                    foreach ($b['sub_items'] ?? [] as $sub) {
                        $subStr[] = $sub['label'] . ': ' . (int) $sub['count'];
                    }
                    ?>
                    <tr class="doc-no-break">
                        <td class="border border-black px-2 py-1 font-semibold"><?= $e($b['label']) ?></td>
                        <td class="border border-black px-2 py-1"><?= $e($subStr !== [] ? implode(', ', $subStr) : '-') ?></td>
                        <?php foreach ($units as $u): ?>
                            <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) ($matrix[$gKey][$u] ?? 0) ?></td>
                        <?php endforeach; ?>
                        <td class="border border-black px-2 py-1 text-right font-mono font-bold"><?= (int) $b['count'] ?></td>
                        <td class="border border-black px-2 py-1 text-right font-mono"><?= $e($fmtPct((float) $b['pct'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="doc-no-break font-bold">
                    <td colspan="2" class="border border-black px-2 py-1">TOTAL KESELURUHAN</td>
                    <?php foreach ($units as $u): ?>
                        <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) ($colTotals[$u] ?? 0) ?></td>
                    <?php endforeach; ?>
                    <td class="border border-black px-2 py-1 text-right font-mono"><?= (int) ($report['total_pegawai'] ?? 0) ?></td>
                    <td class="border border-black px-2 py-1 text-right font-mono">100,0%</td>
                </tr>
            </tbody>
        </table>

        <h2 class="mb-1.5 text-xs font-bold uppercase">II. Daftar Pegawai per Pangkat &amp; Golongan</h2>
        <table class="w-full border-collapse border border-black text-[9.5px]">
            <thead>
                <tr>
                    <th class="border border-black px-1.5 py-1.5 text-center">NO</th>
                    <th class="border border-black px-2 py-1.5 text-left">NAMA / NIP</th>
                    <th class="border border-black px-2 py-1.5 text-left">STATUS</th>
                    <th class="border border-black px-2 py-1.5 text-left">PANGKAT / GOLONGAN</th>
                    <th class="border border-black px-2 py-1.5 text-left">JABATAN</th>
                    <th class="border border-black px-2 py-1.5 text-left">UNIT KERJA</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr class="doc-no-break">
                        <td class="border border-black px-1.5 py-1 text-center font-mono"><?= $i + 1 ?></td>
                        <td class="border border-black px-2 py-1">
                            <div class="font-semibold"><?= $e($r['nama_lengkap'] ?? '-') ?></div>
                            <div class="font-mono text-[8.5px]"><?= $e($r['nip'] ?? '-') ?></div>
                        </td>
                        <td class="border border-black px-2 py-1"><?= $e($r['status_label'] ?? 'PNS') ?></td>
                        <td class="border border-black px-2 py-1"><?= $e((string) ($r['pangkat_golongan'] ?? '') !== '' ? $r['pangkat_golongan'] : '-') ?></td>
                        <td class="border border-black px-2 py-1"><?= $e($r['jabatan'] ?? '-') ?></td>
                        <td class="border border-black px-2 py-1"><?= $e($r['unit_short'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>
        <?php
        $bupNear = array_values(array_filter($report['bup_rows'] ?? [], static fn (array $r): bool => in_array($r['bup_status'], ['lewat', 'segera', 'mendekati'], true)));
        $kgbYear = array_values(array_filter($report['kgb_rows'] ?? [], static fn (array $r): bool => !empty($r['jatuh_tahun_acuan']) || $r['kgb_status'] === 'segera'));
        $slksYear = array_values(array_filter($report['slks_rows'] ?? [], static fn (array $r): bool => !empty($r['kandidat_tahun_ini'])));
        ?>
        <h2 class="mb-1.5 text-xs font-bold uppercase">I. Proyeksi Pensiun (BUP) &le; 5 Tahun (<?= count($bupNear) ?> Pegawai)</h2>
        <table class="mb-5 w-full border-collapse border border-black text-[9.5px]">
            <thead>
                <tr>
                    <th class="border border-black px-1.5 py-1.5 text-center">NO</th>
                    <th class="border border-black px-2 py-1.5 text-left">NAMA / NIP</th>
                    <th class="border border-black px-2 py-1.5 text-left">JABATAN</th>
                    <th class="border border-black px-2 py-1.5 text-left">TGL LAHIR</th>
                    <th class="border border-black px-2 py-1.5 text-center">BUP</th>
                    <th class="border border-black px-2 py-1.5 text-left">TMT PENSIUN</th>
                    <th class="border border-black px-2 py-1.5 text-left">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bupNear === []): ?>
                    <tr><td colspan="7" class="border border-black px-2 py-3 text-center italic">Tidak ada pegawai yang mendekati BUP dalam 5 tahun ke depan.</td></tr>
                <?php else: ?>
                    <?php foreach ($bupNear as $i => $r): ?>
                        <tr class="doc-no-break">
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= $i + 1 ?></td>
                            <td class="border border-black px-2 py-1"><strong><?= $e($r['nama_lengkap']) ?></strong><br><span class="font-mono text-[8.5px]"><?= $e($r['nip']) ?></span></td>
                            <td class="border border-black px-2 py-1"><?= $e($r['jabatan']) ?></td>
                            <td class="border border-black px-2 py-1 font-mono"><?= $e(DateHelper::formatIndo($r['tanggal_lahir'])) ?></td>
                            <td class="border border-black px-2 py-1 text-center font-mono"><?= (int) $r['bup_usia'] ?> th</td>
                            <td class="border border-black px-2 py-1 font-mono font-semibold"><?= $e(DateHelper::formatIndo($r['tmt_pensiun'])) ?></td>
                            <td class="border border-black px-2 py-1"><?= $e($r['bup_status_label']) ?> (<?= $e($r['sisa_label']) ?>)</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 class="mb-1.5 text-xs font-bold uppercase">II. Jadwal KGB Tahun <?= $tahun ?> / &le; 6 Bulan (<?= count($kgbYear) ?> Pegawai)</h2>
        <table class="mb-5 w-full border-collapse border border-black text-[9.5px]">
            <thead>
                <tr>
                    <th class="border border-black px-1.5 py-1.5 text-center">NO</th>
                    <th class="border border-black px-2 py-1.5 text-left">NAMA / NIP</th>
                    <th class="border border-black px-2 py-1.5 text-left">PANGKAT / STATUS</th>
                    <th class="border border-black px-2 py-1.5 text-left">TMT CPNS</th>
                    <th class="border border-black px-2 py-1.5 text-left">ESTIMASI KGB</th>
                    <th class="border border-black px-2 py-1.5 text-left">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($kgbYear === []): ?>
                    <tr><td colspan="6" class="border border-black px-2 py-3 text-center italic">Tidak ada jadwal KGB jatuh tempo pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($kgbYear as $i => $r): ?>
                        <tr class="doc-no-break">
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= $i + 1 ?></td>
                            <td class="border border-black px-2 py-1"><strong><?= $e($r['nama_lengkap']) ?></strong><br><span class="font-mono text-[8.5px]"><?= $e($r['nip']) ?></span></td>
                            <td class="border border-black px-2 py-1"><?= $e($r['pangkat_golongan']) ?> (<?= $e($r['status_label']) ?>)</td>
                            <td class="border border-black px-2 py-1 font-mono"><?= $e(DateHelper::formatIndo($r['tmt_cpns'])) ?></td>
                            <td class="border border-black px-2 py-1 font-mono font-semibold">
                                <?= $e(DateHelper::formatIndo($r['kgb_berikutnya'])) ?>
                                <?php if (!empty($r['tgl_tahun_acuan']) && $r['tgl_tahun_acuan'] !== $r['kgb_berikutnya']): ?>
                                    <br><span class="text-[8px] font-normal">Acuan <?= $tahun ?>: <?= $e(DateHelper::formatIndo($r['tgl_tahun_acuan'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="border border-black px-2 py-1"><?= $e($r['kgb_status_label']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 class="mb-1.5 text-xs font-bold uppercase">III. Kandidat Satyalancana Karya Satya Tahun <?= $tahun ?> (<?= count($slksYear) ?> Pegawai)</h2>
        <table class="w-full border-collapse border border-black text-[9.5px]">
            <thead>
                <tr>
                    <th class="border border-black px-1.5 py-1.5 text-center">NO</th>
                    <th class="border border-black px-2 py-1.5 text-left">NAMA / NIP</th>
                    <th class="border border-black px-2 py-1.5 text-left">PANGKAT</th>
                    <th class="border border-black px-2 py-1.5 text-left">TMT CPNS</th>
                    <th class="border border-black px-2 py-1.5 text-left">MASA KERJA</th>
                    <th class="border border-black px-2 py-1.5 text-left">USULAN TINGKAT</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($slksYear === []): ?>
                    <tr><td colspan="6" class="border border-black px-2 py-3 text-center italic">Tidak ada kandidat Satyalancana baru pada tahun <?= $tahun ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($slksYear as $i => $r): ?>
                        <tr class="doc-no-break">
                            <td class="border border-black px-1.5 py-1 text-center font-mono"><?= $i + 1 ?></td>
                            <td class="border border-black px-2 py-1"><strong><?= $e($r['nama_lengkap']) ?></strong><br><span class="font-mono text-[8.5px]"><?= $e($r['nip']) ?></span></td>
                            <td class="border border-black px-2 py-1"><?= $e($r['pangkat_golongan']) ?></td>
                            <td class="border border-black px-2 py-1 font-mono"><?= $e(DateHelper::formatIndo($r['tmt_cpns'])) ?></td>
                            <td class="border border-black px-2 py-1 font-mono"><?= $e($r['masa_kerja_label']) ?></td>
                            <td class="border border-black px-2 py-1 font-semibold"><?= $e($r['kandidat_label']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="doc-no-break mt-10 flex justify-end">
        <div class="w-64 text-left text-xs">
            <p><?= $e($kota) ?>, <?= $e(DateHelper::formatIndo($printedAt)) ?></p>
            <p class="mt-0.5 font-semibold"><?= $e((string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor')) ?></p>
            <div class="h-16"></div>
            <p class="font-bold underline"><?= $e((string) ($settings['nama_pimpinan'] ?? '................................')) ?></p>
            <?php if (!empty($settings['nip_pimpinan'])): ?>
                <p>NIP. <?= $e((string) $settings['nip_pimpinan']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
