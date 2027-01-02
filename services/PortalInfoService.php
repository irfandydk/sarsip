<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PegawaiModel')) {
    require_once $sarsipRoot . '/models/PegawaiModel.php';
}
if (!class_exists('KepegawaianReportService')) {
    require_once $sarsipRoot . '/services/KepegawaianReportService.php';
}
if (!class_exists('QrSarFeedService')) {
    require_once $sarsipRoot . '/services/QrSarFeedService.php';
}

/**
 * Aggregates strictly non-PII public information for the login portal carousel:
 * - Active SAR operations summary from QR-SAR
 * - Aggregate leave & readiness stats (zero names)
 * - General staffing statistics (status, golongan, unit)
 * - Job group & per-position headcount (zero names)
 */
final class PortalInfoService
{
    /**
     * @param array<string, mixed>|null $qrsarOverride
     * @return array{
     *   today_wita: string,
     *   year_wita: int,
     *   operasi_sar: array<string, mixed>,
     *   cuti: array<string, mixed>,
     *   kepegawaian: array<string, mixed>,
     *   jabatan: array<string, mixed>
     * }
     */
    public static function build(PDO $pdo, ?array $qrsarOverride = null): array
    {
        $tz = new DateTimeZone('Asia/Makassar');
        $now = new DateTimeImmutable('now', $tz);
        $today = $now->format('Y-m-d');
        $plus7 = $now->modify('+7 days')->format('Y-m-d');
        $year = (int) $now->format('Y');

        // 1. Active SAR operations (read-only non-PII summary from QR-SAR)
        $operasiSar = is_array($qrsarOverride)
            ? $qrsarOverride
            : QrSarFeedService::fetchActiveSummary($pdo);

        // 2. General staffing & job composition (STRICTLY non-PII columns only)
        $pegawaiSafeRows = [];
        try {
            $rawRows = $pdo->query(
                'SELECT status_kepegawaian, pangkat_golongan, jabatan, unit_kerja FROM pegawai'
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rawRows as $r) {
                $pegawaiSafeRows[] = [
                    'nip' => '',
                    'status_kepegawaian' => (string) ($r['status_kepegawaian'] ?? ''),
                    'pangkat_golongan' => (string) ($r['pangkat_golongan'] ?? ''),
                    'jabatan' => (string) ($r['jabatan'] ?? ''),
                    'unit_kerja' => (string) ($r['unit_kerja'] ?? ''),
                    'tmt_jabatan' => '',
                ];
            }
        } catch (Throwable) {
            $pegawaiSafeRows = [];
        }

        $golReport = KepegawaianReportService::buildGolonganReport($pegawaiSafeRows);
        $jabReport = KepegawaianReportService::buildJabatanReport($pegawaiSafeRows, $today);

        $totalPegawai = (int) ($golReport['total_pegawai'] ?? 0);

        $golonganRows = [];
        foreach (($golReport['summary'] ?? []) as $row) {
            $cnt = (int) ($row['count'] ?? 0);
            if ($cnt <= 0 && !in_array((string) ($row['key'] ?? ''), ['IV', 'III', 'II', 'PPPK_PENUH', 'PPPK_PARUH'], true)) {
                continue;
            }
            $golonganRows[] = [
                'key' => (string) ($row['key'] ?? ''),
                'label' => (string) ($row['label'] ?? ''),
                'count' => $cnt,
                'pct' => (float) ($row['pct'] ?? 0.0),
                'is_pns' => (bool) ($row['is_pns'] ?? true),
            ];
        }

        $unitMap = is_array($golReport['col_totals'] ?? null) ? $golReport['col_totals'] : [];
        arsort($unitMap);
        $unitRows = [];
        foreach ($unitMap as $unitLabel => $cnt) {
            $c = (int) $cnt;
            $unitRows[] = [
                'label' => (string) $unitLabel,
                'count' => $c,
                'pct' => $totalPegawai > 0 ? round(($c / $totalPegawai) * 100, 1) : 0.0,
            ];
        }

        // Job groups + Pranata PP jenjang breakdown
        $groups = [];
        $pranataJenjang = [];
        foreach (($jabReport['groups'] ?? []) as $g) {
            $gKey = (string) ($g['group_key'] ?? '');
            $groups[] = [
                'key' => $gKey,
                'label' => (string) ($g['group_label'] ?? ''),
                'count' => (int) ($g['count'] ?? 0),
                'pct' => (float) ($g['pct'] ?? 0.0),
            ];
            if ($gKey === 'jf_pranata_pp') {
                $jenjangCounts = [];
                foreach (($g['items'] ?? []) as $it) {
                    $jj = (string) ($it['jenjang'] ?? '-');
                    if ($jj === '-' || $jj === '') {
                        continue;
                    }
                    $jenjangCounts[$jj] = ($jenjangCounts[$jj] ?? 0) + (int) ($it['count'] ?? 0);
                }
                foreach ($jenjangCounts as $jjLabel => $jjCnt) {
                    $pranataJenjang[] = ['label' => $jjLabel, 'count' => $jjCnt];
                }
            }
        }

        // Exact per-position headcount (zero names)
        $jabCounts = [];
        foreach ($pegawaiSafeRows as $pr) {
            $jName = trim((string) ($pr['jabatan'] ?? ''));
            if ($jName === '') {
                $jName = 'Belum Diisi';
            }
            $jabCounts[$jName] = ($jabCounts[$jName] ?? 0) + 1;
        }
        uksort($jabCounts, static function (string $a, string $b) use ($jabCounts): int {
            $cmp = $jabCounts[$b] <=> $jabCounts[$a];
            return $cmp !== 0 ? $cmp : strcasecmp($a, $b);
        });

        $totalJabatanUnik = count($jabCounts);
        $topJabatan = [];
        $lainnyaCount = 0;
        $lainnyaJenisCount = 0;
        $idx = 0;
        foreach ($jabCounts as $jName => $cnt) {
            if ($idx < 10) {
                $topJabatan[] = [
                    'jabatan' => $jName,
                    'count' => $cnt,
                    'pct' => $totalPegawai > 0 ? round(($cnt / $totalPegawai) * 100, 1) : 0.0,
                ];
            } else {
                $lainnyaCount += $cnt;
                $lainnyaJenisCount++;
            }
            $idx++;
        }

        // 3. Aggregate leave & readiness stats (STRICTLY zero names)
        $sedangCuti = 0;
        $terjadwal7 = 0;
        $disetujuiTahun = 0;
        $byJenisHariIni = [];
        $byUnitHariIni = [];
        try {
            $st1 = $pdo->prepare(
                "SELECT COUNT(DISTINCT id_pegawai)
                 FROM cuti_permohonan
                 WHERE status = 'approved' AND ? BETWEEN tgl_mulai AND tgl_selesai"
            );
            $st1->execute([$today]);
            $sedangCuti = (int) ($st1->fetchColumn() ?: 0);

            $st2 = $pdo->prepare(
                "SELECT COUNT(DISTINCT id_pegawai)
                 FROM cuti_permohonan
                 WHERE status = 'approved' AND tgl_mulai > ? AND tgl_mulai <= ?"
            );
            $st2->execute([$today, $plus7]);
            $terjadwal7 = (int) ($st2->fetchColumn() ?: 0);

            $st3 = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM cuti_permohonan
                 WHERE status = 'approved' AND YEAR(tgl_mulai) = ?"
            );
            $st3->execute([$year]);
            $disetujuiTahun = (int) ($st3->fetchColumn() ?: 0);

            $st4 = $pdo->prepare(
                "SELECT cj.nama_jenis, COUNT(DISTINCT c.id_pegawai) AS cnt
                 FROM cuti_permohonan c
                 INNER JOIN cuti_jenis cj ON cj.id_jenis = c.id_jenis
                 WHERE c.status = 'approved' AND ? BETWEEN c.tgl_mulai AND c.tgl_selesai
                 GROUP BY cj.nama_jenis
                 ORDER BY cnt DESC, cj.nama_jenis ASC
                 LIMIT 5"
            );
            $st4->execute([$today]);
            foreach ($st4->fetchAll(PDO::FETCH_ASSOC) as $jr) {
                $byJenisHariIni[] = [
                    'label' => (string) ($jr['nama_jenis'] ?? 'Cuti'),
                    'count' => (int) ($jr['cnt'] ?? 0),
                ];
            }

            $st5 = $pdo->prepare(
                "SELECT p.unit_kerja, COUNT(DISTINCT c.id_pegawai) AS cnt
                 FROM cuti_permohonan c
                 INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
                 WHERE c.status = 'approved' AND ? BETWEEN c.tgl_mulai AND c.tgl_selesai
                 GROUP BY p.unit_kerja
                 ORDER BY cnt DESC"
            );
            $st5->execute([$today]);
            $unitCutiAgg = [];
            foreach ($st5->fetchAll(PDO::FETCH_ASSOC) as $ur) {
                $short = KepegawaianReportService::shortUnitLabel((string) ($ur['unit_kerja'] ?? ''));
                $unitCutiAgg[$short] = ($unitCutiAgg[$short] ?? 0) + (int) ($ur['cnt'] ?? 0);
            }
            arsort($unitCutiAgg);
            foreach ($unitCutiAgg as $uLabel => $uCnt) {
                $byUnitHariIni[] = ['label' => $uLabel, 'count' => $uCnt];
            }
        } catch (Throwable) {
            $sedangCuti = 0;
            $terjadwal7 = 0;
            $disetujuiTahun = 0;
            $byJenisHariIni = [];
            $byUnitHariIni = [];
        }

        $aktifBertugas = max(0, $totalPegawai - $sedangCuti);
        $persenAktif = $totalPegawai > 0 ? round(($aktifBertugas / $totalPegawai) * 100, 1) : 100.0;

        return [
            'today_wita' => $today,
            'year_wita' => $year,
            'operasi_sar' => $operasiSar,
            'cuti' => [
                'sedang_cuti_hari_ini' => $sedangCuti,
                'aktif_bertugas' => $aktifBertugas,
                'total_pegawai' => $totalPegawai,
                'persen_aktif' => $persenAktif,
                'terjadwal_7_hari' => $terjadwal7,
                'disetujui_tahun_ini' => $disetujuiTahun,
                'by_jenis_hari_ini' => $byJenisHariIni,
                'by_unit_hari_ini' => $byUnitHariIni,
            ],
            'kepegawaian' => [
                'total_pegawai' => $totalPegawai,
                'total_pns' => (int) ($golReport['total_pns'] ?? 0),
                'total_pppk_penuh' => (int) ($golReport['total_pppk_penuh'] ?? 0),
                'total_pppk_paruh' => (int) ($golReport['total_pppk_paruh'] ?? 0),
                'golongan_rows' => $golonganRows,
                'unit_rows' => $unitRows,
            ],
            'jabatan' => [
                'total_jabatan_unik' => $totalJabatanUnik,
                'groups' => $groups,
                'pranata_jenjang' => $pranataJenjang,
                'top_jabatan' => $topJabatan,
                'lainnya_count' => $lainnyaCount,
                'lainnya_jenis_count' => $lainnyaJenisCount,
            ],
        ];
    }
}
