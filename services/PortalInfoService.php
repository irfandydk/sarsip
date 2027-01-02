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
 * - Slide 1: Active SAR operations summary from QR-SAR
 * - Slide 2: Aggregate leave & readiness stats (zero names)
 * - Slide 3: General staffing statistics (status, golongan, unit)
 * - Slides 4-9: Dedicated visual slide per job group with full position names & verified totals
 */
final class PortalInfoService
{
    /**
     * Ordered display metadata for dedicated per-group job slides (NO abbreviations).
     *
     * @var array<string, array{title: string, subtitle: string, image: string, image_alt: string, uniform_label: string}>
     */
    private const JABATAN_SLIDE_META = [
        'jf_pranata_pp' => [
            'title' => 'Pranata Pencarian dan Pertolongan',
            'subtitle' => 'Tim inti penyelamat lapangan (rescuer) yang melaksanakan evakuasi dan pertolongan darurat di darat, air, dan ketinggian.',
            'image' => 'images/portal/portal-jab-pranata.webp',
            'image_alt' => 'Ilustrasi petugas Pranata Pencarian dan Pertolongan Basarnas berseragam Pakaian Dinas Lapangan oranye saat operasi penyelamatan',
            'uniform_label' => 'Pakaian Dinas Lapangan Oranye — Rescuer',
        ],
        'awak_kapal' => [
            'title' => 'Awak Kapal Negara SAR',
            'subtitle' => 'Personil maritim pengawak Kapal Negara Pencarian dan Pertolongan untuk misi penyelamatan dan patroli perairan.',
            'image' => 'images/portal/portal-jab-abk.webp',
            'image_alt' => 'Ilustrasi Awak Kapal Negara SAR Basarnas berseragam wearpack oranye dan jaket pelampung di atas dek kapal',
            'uniform_label' => 'Wearpack Awak Kapal & Jaket Pelampung',
        ],
        'pelaksana' => [
            'title' => 'Jabatan Pelaksana',
            'subtitle' => 'Dukungan layanan operasional, pengolahan data, administrasi perkantoran, dan pelayanan kesehatan harian.',
            'image' => 'images/portal/portal-jab-pelaksana.webp',
            'image_alt' => 'Ilustrasi petugas Jabatan Pelaksana Basarnas berseragam Pakaian Dinas Harian oranye di ruang layanan operasional',
            'uniform_label' => 'Pakaian Dinas Harian — Layanan Operasional',
        ],
        'struktural' => [
            'title' => 'Jabatan Struktural',
            'subtitle' => 'Unsur pimpinan dan pejabat pengambil keputusan yang memimpin penyelenggaraan operasi serta sumber daya kantor.',
            'image' => 'images/portal/portal-jab-struktural.webp',
            'image_alt' => 'Ilustrasi empat pejabat struktural Basarnas berseragam Pakaian Dinas Upacara sedang rapat koordinasi di ruang rapat',
            'uniform_label' => 'Pakaian Dinas Upacara — Rapat Unsur Pimpinan',
        ],
        'jf_penata_kelola_pp' => [
            'title' => 'Penata Kelola Pencarian dan Pertolongan',
            'subtitle' => 'Perencana dan pengendali teknis operasi pencarian serta pertolongan, analisis risiko, dan tata kelola misi SAR.',
            'image' => 'images/portal/portal-jab-penata-kelola.webp',
            'image_alt' => 'Ilustrasi petugas Penata Kelola Pencarian dan Pertolongan Basarnas menganalisis peta operasi maritim',
            'uniform_label' => 'Pakaian Dinas Harian — Perencanaan Operasi',
        ],
        'jf_lainnya' => [
            'title' => 'Jabatan Fungsional Lainnya',
            'subtitle' => 'Dukungan keahlian khusus di bidang kepegawaian, kehumasan, publikasi, dan pelayanan medis darurat.',
            'image' => 'images/portal/portal-jab-fungsional-lain.webp',
            'image_alt' => 'Ilustrasi tim Jabatan Fungsional Lainnya Basarnas bidang kepegawaian, kehumasan, dan kesehatan',
            'uniform_label' => 'Pakaian Dinas Harian — SDM, Humas & Kesehatan',
        ],
    ];

    /**
     * Largest-remainder rounding to 1 decimal so percentages sum strictly to 100.0% when total > 0.
     *
     * @param array<int|string, int> $counts
     * @return array<int|string, float>
     */
    public static function percentagesSum100(array $counts): array
    {
        $total = 0;
        foreach ($counts as $c) {
            $total += max(0, (int) $c);
        }
        $out = [];
        if ($total <= 0) {
            foreach ($counts as $k => $_) {
                $out[$k] = 0.0;
            }
            return $out;
        }

        $targetTenths = 1000;
        $sumFloors = 0;
        $floors = [];
        $remainders = [];
        foreach ($counts as $k => $raw) {
            $c = max(0, (int) $raw);
            $exact = ($c * $targetTenths) / $total;
            $fl = (int) floor($exact);
            $floors[$k] = $fl;
            $remainders[$k] = $exact - $fl;
            $sumFloors += $fl;
        }

        $diff = $targetTenths - $sumFloors;
        if ($diff > 0) {
            $keys = array_keys($remainders);
            usort($keys, static function ($a, $b) use ($remainders, $counts): int {
                $cmp = $remainders[$b] <=> $remainders[$a];
                return $cmp !== 0 ? $cmp : ((int) $counts[$b] <=> (int) $counts[$a]);
            });
            for ($i = 0; $i < $diff && $i < count($keys); $i++) {
                $floors[$keys[$i]]++;
            }
        }

        foreach ($floors as $k => $tenths) {
            $out[$k] = round($tenths / 10, 1);
        }
        return $out;
    }

    /**
     * Extract normalized PNS golongan ruang like "II/a", "III/d", "IV/a".
     */
    public static function parseGolonganRuang(string $pangkatGolongan): ?string
    {
        if (preg_match('/\b(IV|III|II|I)\s*\/\s*([a-e])\b/i', $pangkatGolongan, $m) === 1) {
            return strtoupper($m[1]) . '/' . strtolower($m[2]);
        }
        return null;
    }

    /**
     * Map normalized golongan ruang + border style to official Basarnas PDH SVG path.
     */
    public static function rankSvgPath(?string $golRuang, string $border = 'regular'): ?string
    {
        if ($golRuang === null || $golRuang === '') {
            return null;
        }
        $slug = strtolower(str_replace('/', '', $golRuang));
        $allowed = ['iia', 'iib', 'iic', 'iid', 'iiia', 'iiib', 'iiic', 'iiid', 'iva', 'ivb', 'ivc', 'ivd', 'ive'];
        if (!in_array($slug, $allowed, true)) {
            return null;
        }
        $upperAllowed = ['iiia', 'iiib', 'iiic', 'iiid', 'iva', 'ivb', 'ivc', 'ivd', 'ive'];
        if (($border === 'struktural' || $border === 'komando') && in_array($slug, $upperAllowed, true)) {
            return "images/pangkat/pangkat-{$slug}-{$border}.svg";
        }
        return "images/pangkat/pangkat-{$slug}.svg";
    }

    /**
     * Return official Indonesian PNS pangkat title for a normalized golongan ruang.
     */
    public static function pangkatTitle(string $golRuang): string
    {
        $map = [
            'II/a' => 'Pengatur Muda',
            'II/b' => 'Pengatur Muda Tk. I',
            'II/c' => 'Pengatur',
            'II/d' => 'Pengatur Tk. I',
            'III/a' => 'Penata Muda',
            'III/b' => 'Penata Muda Tk. I',
            'III/c' => 'Penata',
            'III/d' => 'Penata Tk. I',
            'IV/a' => 'Pembina',
            'IV/b' => 'Pembina Tk. I',
            'IV/c' => 'Pembina Utama Muda',
            'IV/d' => 'Pembina Utama Madya',
            'IV/e' => 'Pembina Utama',
        ];
        return $map[$golRuang] ?? $golRuang;
    }

    /**
     * @param array<string, mixed>|null $qrsarOverride
     * @return array{
     *   today_wita: string,
     *   year_wita: int,
     *   operasi_sar: array<string, mixed>,
     *   cuti: array<string, mixed>,
     *   kepegawaian: array<string, mixed>,
     *   pimpinan_struktur: array{kepala_kantor: array<string, mixed>|null, pejabat_bawah: array<int, array<string, mixed>>},
     *   jabatan: array<string, mixed>,
     *   jabatan_slides: array<int, array<string, mixed>>,
     *   integrity: array{pegawai_total: int, sum_status: int, sum_golongan: int, sum_unit: int, sum_jabatan_groups: int, all_valid: bool}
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

        // 2. General staffing & job composition (query only fields needed; NEVER NIP/kontak/rekening/tgl lahir)
        $pegawaiRawRows = [];
        $pegawaiSafeRows = [];
        try {
            $pegawaiRawRows = $pdo->query(
                'SELECT nama_lengkap, status_kepegawaian, pangkat_golongan, jabatan, unit_kerja FROM pegawai'
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($pegawaiRawRows as $r) {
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
            $pegawaiRawRows = [];
            $pegawaiSafeRows = [];
        }

        $golReport = KepegawaianReportService::buildGolonganReport($pegawaiSafeRows);
        $jabReport = KepegawaianReportService::buildJabatanReport($pegawaiSafeRows, $today);

        $totalPegawai = (int) ($golReport['total_pegawai'] ?? 0);
        $totalPns = (int) ($golReport['total_pns'] ?? 0);
        $totalPppkPenuh = (int) ($golReport['total_pppk_penuh'] ?? 0);
        $totalPppkParuh = (int) ($golReport['total_pppk_paruh'] ?? 0);

        // Golongan rows with percentages summing strictly to 100.0%
        $golFiltered = [];
        $golCounts = [];
        foreach (($golReport['summary'] ?? []) as $row) {
            $key = (string) ($row['key'] ?? '');
            $cnt = (int) ($row['count'] ?? 0);
            if ($cnt <= 0 && !in_array($key, ['IV', 'III', 'II', 'PPPK_PENUH', 'PPPK_PARUH'], true)) {
                continue;
            }
            $golFiltered[$key] = $row;
            $golCounts[$key] = $cnt;
        }
        $golPcts = self::percentagesSum100($golCounts);
        $golonganRows = [];
        $golPctByKey = [];
        $sumGolongan = 0;
        foreach ($golFiltered as $key => $row) {
            $cnt = (int) ($row['count'] ?? 0);
            $sumGolongan += $cnt;
            $pct = $golPcts[$key] ?? 0.0;
            $golPctByKey[$key] = $pct;
            $golonganRows[] = [
                'key' => $key,
                'label' => (string) ($row['label'] ?? ''),
                'count' => $cnt,
                'pct' => $pct,
                'is_pns' => (bool) ($row['is_pns'] ?? true),
            ];
        }

        // Sub-rank breakdown (Golongan IV, III, II) with official Basarnas PDH rank SVG paths
        $subRankCounts = ['IV' => [], 'III' => [], 'II' => []];
        foreach ($pegawaiSafeRows as $pr) {
            if (strtolower(trim((string) ($pr['status_kepegawaian'] ?? ''))) !== 'pns') {
                continue;
            }
            $golCode = self::parseGolonganRuang((string) ($pr['pangkat_golongan'] ?? ''));
            if ($golCode === null) {
                continue;
            }
            $grp = explode('/', $golCode)[0];
            if (!isset($subRankCounts[$grp])) {
                continue;
            }
            $subRankCounts[$grp][$golCode] = ($subRankCounts[$grp][$golCode] ?? 0) + 1;
        }
        $subOrder = [
            'IV' => ['IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'],
            'III' => ['III/a', 'III/b', 'III/c', 'III/d'],
            'II' => ['II/a', 'II/b', 'II/c', 'II/d'],
        ];
        $golonganDetail = [];
        $sumGolDetail = 0;
        foreach (['IV', 'III', 'II'] as $grp) {
            $ranks = [];
            $grpTotal = 0;
            foreach ($subOrder[$grp] as $code) {
                $c = (int) ($subRankCounts[$grp][$code] ?? 0);
                if ($c <= 0) {
                    continue;
                }
                $grpTotal += $c;
                $ranks[] = [
                    'code' => $code,
                    'pangkat' => self::pangkatTitle($code),
                    'count' => $c,
                    'svg' => self::rankSvgPath($code, 'regular'),
                ];
            }
            $sumGolDetail += $grpTotal;
            $golonganDetail[$grp] = [
                'label' => 'Golongan ' . $grp,
                'count' => $grpTotal,
                'pct' => $golPctByKey[$grp] ?? 0.0,
                'ranks' => $ranks,
            ];
        }

        // Organizational leadership chart (only structural officials; ZERO NIP/kontak/tgl lahir)
        $kepalaKantor = null;
        $pejabatBawah = [];
        foreach ($pegawaiRawRows as $r) {
            $jabTitle = trim((string) ($r['jabatan'] ?? ''));
            $jabLow = strtolower($jabTitle);
            $isStructural = (str_starts_with($jabLow, 'kepala '))
                && !str_contains($jabLow, 'kamar mesin');
            if (!$isStructural) {
                continue;
            }
            $golCode = self::parseGolonganRuang((string) ($r['pangkat_golongan'] ?? ''));
            $isKomando = str_contains($jabLow, 'kepala kantor');
            $entry = [
                'jabatan' => $jabTitle,
                'nama' => trim((string) ($r['nama_lengkap'] ?? '')),
                'pangkat_golongan' => trim((string) ($r['pangkat_golongan'] ?? '')),
                'gol_code' => $golCode,
                'rank_svg' => self::rankSvgPath($golCode, $isKomando ? 'komando' : 'struktural'),
                'is_komando' => $isKomando,
            ];
            if ($isKomando && $kepalaKantor === null) {
                $kepalaKantor = $entry;
            } else {
                $pejabatBawah[] = $entry;
            }
        }
        usort($pejabatBawah, static function (array $a, array $b): int {
            $rank = static function (string $j): int {
                $l = strtolower($j);
                if (str_contains($l, 'subbagian umum')) {
                    return 1;
                }
                if (str_contains($l, 'operasi dan siaga')) {
                    return 2;
                }
                if (str_contains($l, 'sumber daya')) {
                    return 3;
                }
                return 9;
            };
            $cmp = $rank((string) $a['jabatan']) <=> $rank((string) $b['jabatan']);
            return $cmp !== 0 ? $cmp : strcasecmp((string) $a['jabatan'], (string) $b['jabatan']);
        });
        $pimpinanStruktur = [
            'kepala_kantor' => $kepalaKantor,
            'pejabat_bawah' => $pejabatBawah,
        ];

        // Unit kerja rows with percentages summing strictly to 100.0%
        $unitMap = is_array($golReport['col_totals'] ?? null) ? $golReport['col_totals'] : [];
        arsort($unitMap);
        $unitPcts = self::percentagesSum100($unitMap);
        $unitRows = [];
        $sumUnit = 0;
        foreach ($unitMap as $unitLabel => $cnt) {
            $c = (int) $cnt;
            $sumUnit += $c;
            $unitRows[] = [
                'label' => (string) $unitLabel,
                'count' => $c,
                'pct' => $unitPcts[$unitLabel] ?? 0.0,
            ];
        }

        // Index report groups by group_key
        $groupByKey = [];
        foreach (($jabReport['groups'] ?? []) as $g) {
            $gKey = (string) ($g['group_key'] ?? '');
            if ($gKey !== '') {
                $groupByKey[$gKey] = $g;
            }
        }

        // Build ordered dedicated job slides (skip empty groups; append unknown non-empty groups like belum_diisi safely)
        $orderedKeys = array_keys(self::JABATAN_SLIDE_META);
        foreach (array_keys($groupByKey) as $gKey) {
            if (!in_array($gKey, $orderedKeys, true) && (int) ($groupByKey[$gKey]['count'] ?? 0) > 0) {
                $orderedKeys[] = $gKey;
            }
        }

        $groupCountsForPct = [];
        foreach ($orderedKeys as $k) {
            if (isset($groupByKey[$k]) && (int) ($groupByKey[$k]['count'] ?? 0) > 0) {
                $groupCountsForPct[$k] = (int) $groupByKey[$k]['count'];
            }
        }
        $groupPcts = self::percentagesSum100($groupCountsForPct);

        $jabatanSlides = [];
        $groups = [];
        $pranataJenjang = [];
        $sumJabatanGroups = 0;

        foreach ($orderedKeys as $k) {
            if (!isset($groupByKey[$k]) || (int) ($groupByKey[$k]['count'] ?? 0) <= 0) {
                continue;
            }
            $g = $groupByKey[$k];
            $gCount = (int) ($g['count'] ?? 0);
            $sumJabatanGroups += $gCount;
            $meta = self::JABATAN_SLIDE_META[$k] ?? [
                'title' => (string) ($g['group_label'] ?? $k),
                'subtitle' => 'Rincian formasi pegawai berdasarkan nama jabatan resmi.',
                'image' => 'images/portal/portal-sdm-pegawai.webp',
                'image_alt' => 'Ilustrasi personil Basarnas berseragam resmi',
                'uniform_label' => 'Pakaian Dinas Resmi Basarnas',
            ];

            // Sort items descending by count, then alphabetically
            $rawItems = is_array($g['items'] ?? null) ? $g['items'] : [];
            usort($rawItems, static function (array $a, array $b): int {
                $cmp = ((int) ($b['count'] ?? 0)) <=> ((int) ($a['count'] ?? 0));
                if ($cmp !== 0) {
                    return $cmp;
                }
                return strcasecmp((string) ($a['jabatan'] ?? ''), (string) ($b['jabatan'] ?? ''));
            });

            $itemCounts = [];
            foreach ($rawItems as $iIdx => $it) {
                $itemCounts[$iIdx] = (int) ($it['count'] ?? 0);
            }
            $itemPctsInGroup = self::percentagesSum100($itemCounts);

            $items = [];
            $kelasCounts = [];
            foreach ($rawItems as $iIdx => $it) {
                $jName = (string) ($it['jabatan'] ?? '(Belum Diisi)');
                $jj = (string) ($it['jenjang'] ?? '-');
                $c = (int) ($it['count'] ?? 0);
                $items[] = [
                    'jabatan' => $jName,
                    'jenjang' => $jj,
                    'count' => $c,
                    'pct_in_group' => $itemPctsInGroup[$iIdx] ?? 0.0,
                ];
                if ($k === 'awak_kapal' && $jj !== '-' && $jj !== '') {
                    $kelasCounts[$jj] = ($kelasCounts[$jj] ?? 0) + $c;
                }
                if ($k === 'jf_pranata_pp' && $jj !== '-' && $jj !== '') {
                    $pranataJenjang[] = ['label' => $jj, 'count' => $c];
                }
            }

            $kelasSummary = [];
            if ($kelasCounts !== []) {
                foreach (['Kelas I', 'Kelas II', 'Kelas III'] as $kl) {
                    if (isset($kelasCounts[$kl])) {
                        $kelasSummary[] = ['label' => $kl, 'count' => $kelasCounts[$kl]];
                        unset($kelasCounts[$kl]);
                    }
                }
                foreach ($kelasCounts as $kl => $kc) {
                    $kelasSummary[] = ['label' => $kl, 'count' => $kc];
                }
            }

            $groups[] = [
                'key' => $k,
                'label' => $meta['title'],
                'count' => $gCount,
                'pct' => $groupPcts[$k] ?? 0.0,
            ];

            $jabatanSlides[] = [
                'key' => $k,
                'title' => $meta['title'],
                'subtitle' => $meta['subtitle'],
                'image' => $meta['image'],
                'image_alt' => $meta['image_alt'],
                'uniform_label' => $meta['uniform_label'],
                'count' => $gCount,
                'pct' => $groupPcts[$k] ?? 0.0,
                'items' => $items,
                'items_count' => count($items),
                'kelas_summary' => $kelasSummary,
            ];
        }

        // Exact per-position headcount across all groups (zero names)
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

        $sumStatus = $totalPns + $totalPppkPenuh + $totalPppkParuh;
        $sumGolDetailPlusPppk = $sumGolDetail + $totalPppkPenuh + $totalPppkParuh;
        $allValid = ($sumStatus === $totalPegawai)
            && ($sumGolongan === $totalPegawai)
            && ($sumGolDetailPlusPppk === $totalPegawai)
            && ($sumUnit === $totalPegawai)
            && ($sumJabatanGroups === $totalPegawai);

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
                'total_pns' => $totalPns,
                'total_pppk_penuh' => $totalPppkPenuh,
                'total_pppk_paruh' => $totalPppkParuh,
                'golongan_rows' => $golonganRows,
                'golongan_detail' => $golonganDetail,
                'unit_rows' => $unitRows,
            ],
            'pimpinan_struktur' => $pimpinanStruktur,
            'jabatan' => [
                'total_jabatan_unik' => $totalJabatanUnik,
                'groups' => $groups,
                'pranata_jenjang' => $pranataJenjang,
            ],
            'jabatan_slides' => $jabatanSlides,
            'integrity' => [
                'pegawai_total' => $totalPegawai,
                'sum_status' => $sumStatus,
                'sum_golongan' => $sumGolongan,
                'sum_unit' => $sumUnit,
                'sum_jabatan_groups' => $sumJabatanGroups,
                'all_valid' => $allValid,
            ],
        ];
    }
}
