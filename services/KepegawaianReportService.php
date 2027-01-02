<?php
declare(strict_types=1);

/**
 * Stateless analytics & report service for Kepegawaian:
 * - Jabatan & Jenjang grouping + TMT Jabatan duration
 * - Pangkat & Golongan (IV, III, II, I) + PPPK Penuh Waktu (retains 'V' label if present) & PPPK Paruh Waktu
 * - Automated Monitoring: Proyeksi Pensiun (BUP), Jadwal KGB (2 th), Satyalancana Karya Satya (10/20/30 th)
 */
final class KepegawaianReportService
{
    public const GROUP_META = [
        'struktural' => ['label' => 'Jabatan Struktural', 'order' => 1],
        'jf_pranata_pp' => ['label' => 'JF Pranata Pencarian dan Pertolongan', 'order' => 2],
        'jf_penata_kelola_pp' => ['label' => 'JF Penata Kelola Pencarian dan Pertolongan', 'order' => 3],
        'jf_lainnya' => ['label' => 'Jabatan Fungsional Lainnya', 'order' => 4],
        'awak_kapal' => ['label' => 'Awak Kapal / ABK KN SAR', 'order' => 5],
        'pelaksana' => ['label' => 'Jabatan Pelaksana', 'order' => 6],
        'belum_diisi' => ['label' => 'Belum Diisi', 'order' => 99],
    ];

    private const JENJANG_ORDER = [
        'Kepala Kantor' => 1,
        'Kepala Subbagian' => 2,
        'Kepala Seksi' => 3,
        'Ahli Utama' => 10,
        'Ahli Madya' => 11,
        'Ahli Muda' => 12,
        'Ahli Pertama' => 13,
        'Penyelia' => 20,
        'Mahir' => 21,
        'Terampil' => 22,
        'Pemula' => 23,
        'Kelas I' => 31,
        'Kelas II' => 32,
        'Kelas III' => 33,
        'Pelaksana' => 40,
        '-' => 99,
    ];

    private const GOLONGAN_ORDER = [
        'IV' => ['label' => 'Golongan IV', 'is_pns' => true, 'order' => 1],
        'III' => ['label' => 'Golongan III', 'is_pns' => true, 'order' => 2],
        'II' => ['label' => 'Golongan II', 'is_pns' => true, 'order' => 3],
        'I' => ['label' => 'Golongan I', 'is_pns' => true, 'order' => 4],
        'PPPK_PENUH' => ['label' => 'PPPK Penuh Waktu', 'is_pns' => false, 'order' => 5],
        'PPPK_PARUH' => ['label' => 'PPPK Paruh Waktu', 'is_pns' => false, 'order' => 6],
        'LAINNYA' => ['label' => 'Belum Diisi / Lainnya', 'is_pns' => true, 'order' => 99],
    ];

    /**
     * @return array{group_key: string, group_label: string, jenjang: string, jenjang_order: int}
     */
    public static function classifyJabatan(string $rawJabatan): array
    {
        $jab = trim($rawJabatan);
        if ($jab === '') {
            return [
                'group_key' => 'belum_diisi',
                'group_label' => self::GROUP_META['belum_diisi']['label'],
                'jenjang' => '-',
                'jenjang_order' => 99,
            ];
        }

        $low = mb_strtolower($jab, 'UTF-8');

        // 1. Struktural (exclude Kepala Kamar Mesin)
        if (
            !str_contains($low, 'kamar mesin')
            && (str_starts_with($low, 'kepala kantor') || str_starts_with($low, 'kepala subbagian') || str_starts_with($low, 'kepala seksi'))
        ) {
            if (str_starts_with($low, 'kepala kantor')) {
                $jenjang = 'Kepala Kantor';
            } elseif (str_starts_with($low, 'kepala subbagian')) {
                $jenjang = 'Kepala Subbagian';
            } else {
                $jenjang = 'Kepala Seksi';
            }
            return [
                'group_key' => 'struktural',
                'group_label' => self::GROUP_META['struktural']['label'],
                'jenjang' => $jenjang,
                'jenjang_order' => self::JENJANG_ORDER[$jenjang] ?? 5,
            ];
        }

        // 2. JF Pranata Pencarian dan Pertolongan
        if (str_contains($low, 'pranata pencarian dan pertolongan')) {
            $jenjang = self::extractJfJenjang($low);
            return [
                'group_key' => 'jf_pranata_pp',
                'group_label' => self::GROUP_META['jf_pranata_pp']['label'],
                'jenjang' => $jenjang,
                'jenjang_order' => self::JENJANG_ORDER[$jenjang] ?? 90,
            ];
        }

        // 3. JF Penata Kelola Pencarian dan Pertolongan
        if (str_contains($low, 'penata kelola pencarian dan pertolongan')) {
            $jenjang = self::extractJfJenjang($low);
            return [
                'group_key' => 'jf_penata_kelola_pp',
                'group_label' => self::GROUP_META['jf_penata_kelola_pp']['label'],
                'jenjang' => $jenjang,
                'jenjang_order' => self::JENJANG_ORDER[$jenjang] ?? 90,
            ];
        }

        // 4. Awak Kapal / ABK KN SAR
        $abkKeywords = [
            'nakhkoda', 'nakhoda', 'mualim', 'masinis', 'kamar mesin',
            'markonis', 'mandor mesin', 'juru mudi', 'juru minyak', 'kelasi',
        ];
        foreach ($abkKeywords as $kw) {
            if (str_contains($low, $kw)) {
                $kelas = '-';
                if (preg_match('/\bkelas\s+(iii|ii|i)\b/i', $jab, $m) === 1) {
                    $kelas = 'Kelas ' . strtoupper($m[1]);
                }
                return [
                    'group_key' => 'awak_kapal',
                    'group_label' => self::GROUP_META['awak_kapal']['label'],
                    'jenjang' => $kelas,
                    'jenjang_order' => self::JENJANG_ORDER[$kelas] ?? 39,
                ];
            }
        }

        // 5. JF Lainnya (contains functional level marker)
        $jfJenjang = self::extractJfJenjang($low);
        if ($jfJenjang !== '-') {
            return [
                'group_key' => 'jf_lainnya',
                'group_label' => self::GROUP_META['jf_lainnya']['label'],
                'jenjang' => $jfJenjang,
                'jenjang_order' => self::JENJANG_ORDER[$jfJenjang] ?? 90,
            ];
        }

        // 6. Pelaksana
        return [
            'group_key' => 'pelaksana',
            'group_label' => self::GROUP_META['pelaksana']['label'],
            'jenjang' => 'Pelaksana',
            'jenjang_order' => 40,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{golongan_key: string, golongan_label: string, ruang: string, ruang_sort: int, is_pns: bool}
     */
    public static function classifyGolongan(array $row): array
    {
        $nip = (string) ($row['nip'] ?? '');
        $pangkat = trim((string) ($row['pangkat_golongan'] ?? ''));
        $status = PegawaiModel::normalizeStatus($row['status_kepegawaian'] ?? null, $nip, $pangkat);

        if ($status === 'pppk_penuh_waktu') {
            $ruangLabel = $pangkat !== '' ? ('Golongan ' . $pangkat) : 'Non-Golongan PNS';
            return [
                'golongan_key' => 'PPPK_PENUH',
                'golongan_label' => self::GOLONGAN_ORDER['PPPK_PENUH']['label'],
                'ruang' => $pangkat !== '' ? $pangkat : '-',
                'ruang_sort' => 50,
                'ruang_group_label' => $ruangLabel,
                'is_pns' => false,
            ];
        }

        if ($status === 'pppk_paruh_waktu') {
            $ruangLabel = $pangkat !== '' ? ('Golongan ' . $pangkat) : 'Non-Golongan PNS';
            return [
                'golongan_key' => 'PPPK_PARUH',
                'golongan_label' => self::GOLONGAN_ORDER['PPPK_PARUH']['label'],
                'ruang' => $pangkat !== '' ? $pangkat : '-',
                'ruang_sort' => 60,
                'ruang_group_label' => $ruangLabel,
                'is_pns' => false,
            ];
        }

        if (preg_match('/\b(IV|III|II|I)\s*\/\s*([a-e])\b/i', $pangkat, $m) === 1) {
            $gol = strtoupper($m[1]);
            $sub = strtolower($m[2]);
            $golIdx = ['IV' => 40, 'III' => 30, 'II' => 20, 'I' => 10][$gol] ?? 0;
            $subIdx = ['e' => 5, 'd' => 4, 'c' => 3, 'b' => 2, 'a' => 1][$sub] ?? 0;
            return [
                'golongan_key' => $gol,
                'golongan_label' => self::GOLONGAN_ORDER[$gol]['label'],
                'ruang' => $gol . '/' . $sub,
                'ruang_sort' => 100 - ($golIdx + $subIdx), // IV/e tertinggi
                'ruang_group_label' => $gol . '/' . $sub,
                'is_pns' => true,
            ];
        }

        return [
            'golongan_key' => 'LAINNYA',
            'golongan_label' => self::GOLONGAN_ORDER['LAINNYA']['label'],
            'ruang' => $pangkat !== '' ? $pangkat : '-',
            'ruang_sort' => 99,
            'ruang_group_label' => $pangkat !== '' ? $pangkat : 'Belum Diisi',
            'is_pns' => true,
        ];
    }

    public static function shortUnitLabel(string $unit): string
    {
        $u = trim($unit);
        if ($u === '') {
            return 'Belum Diisi';
        }
        $low = mb_strtolower($u, 'UTF-8');
        if (str_contains($low, 'operasi dan siaga')) {
            return 'Seksi Operasi & Siaga';
        }
        if (str_contains($low, 'sumber daya')) {
            return 'Seksi Sumber Daya';
        }
        if (str_contains($low, 'subbagian umum')) {
            return 'Subbagian Umum';
        }
        if (str_contains($low, 'kantor pencarian dan pertolongan')) {
            return 'Kantor SAR Kendari';
        }
        return $u;
    }

    /**
     * @return array{tahun: int, bulan: int, total_bulan: int, label: string}
     */
    public static function computeDuration(?string $dateStr, string $refDate): array
    {
        $clean = trim((string) ($dateStr ?? ''));
        if ($clean === '' || $clean === '0000-00-00') {
            return ['tahun' => 0, 'bulan' => 0, 'total_bulan' => -1, 'label' => '-'];
        }
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $clean);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $refDate);
        if ($start === false || $end === false) {
            return ['tahun' => 0, 'bulan' => 0, 'total_bulan' => -1, 'label' => '-'];
        }
        if ($start > $end) {
            return ['tahun' => 0, 'bulan' => 0, 'total_bulan' => 0, 'label' => '< 1 bln'];
        }
        $diff = $start->diff($end);
        $thn = (int) $diff->y;
        $bln = (int) $diff->m;
        $totalBulan = ($thn * 12) + $bln;
        if ($thn === 0 && $bln === 0) {
            $label = '< 1 bln';
        } elseif ($thn === 0) {
            $label = $bln . ' bln';
        } elseif ($bln === 0) {
            $label = $thn . ' th';
        } else {
            $label = $thn . ' th ' . $bln . ' bln';
        }
        return ['tahun' => $thn, 'bulan' => $bln, 'total_bulan' => $totalBulan, 'label' => $label];
    }

    /**
     * @param array<int, array<string, mixed>> $pegawaiList
     * @return array<string, mixed>
     */
    public static function buildJabatanReport(array $pegawaiList, string $today): array
    {
        $total = count($pegawaiList);
        $tmtTerisi = 0;
        $groupsRaw = [];
        $rows = [];
        $unitOpts = [];
        $groupOpts = [];
        $jenjangOpts = [];

        foreach ($pegawaiList as $p) {
            $jab = trim((string) ($p['jabatan'] ?? ''));
            $cls = self::classifyJabatan($jab);
            $gKey = $cls['group_key'];
            $gLabel = $cls['group_label'];
            $jenjang = $cls['jenjang'];
            $statusKey = PegawaiModel::normalizeStatus($p['status_kepegawaian'] ?? null, (string) ($p['nip'] ?? ''), (string) ($p['pangkat_golongan'] ?? ''));
            $statusLabel = PegawaiModel::STATUS_LABELS[$statusKey] ?? 'PNS';
            $unitShort = self::shortUnitLabel((string) ($p['unit_kerja'] ?? ''));
            $tmtJab = trim((string) ($p['tmt_jabatan'] ?? ''));
            $hasTmt = ($tmtJab !== '' && $tmtJab !== '0000-00-00');
            if ($hasTmt) {
                $tmtTerisi++;
            }
            $dur = self::computeDuration($hasTmt ? $tmtJab : null, $today);

            if (!isset($groupsRaw[$gKey])) {
                $groupsRaw[$gKey] = [
                    'group_key' => $gKey,
                    'group_label' => $gLabel,
                    'order' => self::GROUP_META[$gKey]['order'] ?? 99,
                    'count' => 0,
                    'tmt_terisi' => 0,
                    'items' => [],
                ];
            }
            $groupsRaw[$gKey]['count']++;
            if ($hasTmt) {
                $groupsRaw[$gKey]['tmt_terisi']++;
            }

            $itemKey = $jenjang . '|' . ($jab !== '' ? $jab : '(Kosong)');
            if (!isset($groupsRaw[$gKey]['items'][$itemKey])) {
                $groupsRaw[$gKey]['items'][$itemKey] = [
                    'jabatan' => $jab !== '' ? $jab : '(Belum Diisi)',
                    'jenjang' => $jenjang,
                    'jenjang_order' => $cls['jenjang_order'],
                    'count' => 0,
                    'tmt_terisi' => 0,
                ];
            }
            $groupsRaw[$gKey]['items'][$itemKey]['count']++;
            if ($hasTmt) {
                $groupsRaw[$gKey]['items'][$itemKey]['tmt_terisi']++;
            }

            $unitOpts[$unitShort] = $unitShort;
            $groupOpts[$gKey] = $gLabel;
            if ($jenjang !== '-') {
                $jenjangOpts[$jenjang] = $jenjang;
            }

            $rows[] = array_merge($p, [
                'group_key' => $gKey,
                'group_label' => $gLabel,
                'jenjang' => $jenjang,
                'unit_short' => $unitShort,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'tmt_jabatan_clean' => $hasTmt ? $tmtJab : '',
                'lama_menjabat_label' => $dur['label'],
                'lama_menjabat_bulan' => $dur['total_bulan'],
            ]);
        }

        uasort($groupsRaw, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
        $groups = [];
        foreach ($groupsRaw as $g) {
            $items = array_values($g['items']);
            usort($items, static function (array $a, array $b): int {
                $ord = $a['jenjang_order'] <=> $b['jenjang_order'];
                if ($ord !== 0) {
                    return $ord;
                }
                return strcasecmp($a['jabatan'], $b['jabatan']);
            });
            foreach ($items as &$it) {
                $it['pct'] = $total > 0 ? round(($it['count'] / $total) * 100, 1) : 0.0;
            }
            unset($it);
            $g['pct'] = $total > 0 ? round(($g['count'] / $total) * 100, 1) : 0.0;
            $g['items'] = $items;
            $groups[] = $g;
        }

        ksort($unitOpts);
        asort($jenjangOpts);

        return [
            'total_pegawai' => $total,
            'total_kelompok' => count($groups),
            'tmt_terisi' => $tmtTerisi,
            'tmt_kosong' => max(0, $total - $tmtTerisi),
            'groups' => $groups,
            'rows' => $rows,
            'unit_options' => $unitOpts,
            'group_options' => $groupOpts,
            'jenjang_options' => $jenjangOpts,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $pegawaiList
     * @return array<string, mixed>
     */
    public static function buildGolonganReport(array $pegawaiList): array
    {
        $total = count($pegawaiList);
        $totalPns = 0;
        $totalPppkPenuh = 0;
        $totalPppkParuh = 0;
        $countGol = ['IV' => 0, 'III' => 0, 'II' => 0, 'I' => 0, 'LAINNYA' => 0];
        $buckets = [];
        $unitSet = [];
        $matrix = [];
        $colTotals = [];
        $rows = [];

        foreach ($pegawaiList as $p) {
            $cls = self::classifyGolongan($p);
            $gKey = $cls['golongan_key'];
            $unitShort = self::shortUnitLabel((string) ($p['unit_kerja'] ?? ''));
            $statusKey = PegawaiModel::normalizeStatus($p['status_kepegawaian'] ?? null, (string) ($p['nip'] ?? ''), (string) ($p['pangkat_golongan'] ?? ''));
            $statusLabel = PegawaiModel::STATUS_LABELS[$statusKey] ?? 'PNS';

            if ($statusKey === 'pppk_penuh_waktu') {
                $totalPppkPenuh++;
            } elseif ($statusKey === 'pppk_paruh_waktu') {
                $totalPppkParuh++;
            } else {
                $totalPns++;
                if (isset($countGol[$gKey])) {
                    $countGol[$gKey]++;
                }
            }

            if (!isset($buckets[$gKey])) {
                $buckets[$gKey] = [
                    'key' => $gKey,
                    'label' => self::GOLONGAN_ORDER[$gKey]['label'] ?? $gKey,
                    'is_pns' => self::GOLONGAN_ORDER[$gKey]['is_pns'] ?? true,
                    'order' => self::GOLONGAN_ORDER[$gKey]['order'] ?? 99,
                    'count' => 0,
                    'sub_map' => [],
                ];
            }
            $buckets[$gKey]['count']++;

            $subKey = $cls['ruang_group_label'];
            if (!isset($buckets[$gKey]['sub_map'][$subKey])) {
                $buckets[$gKey]['sub_map'][$subKey] = [
                    'label' => $subKey,
                    'sort' => $cls['ruang_sort'],
                    'count' => 0,
                ];
            }
            $buckets[$gKey]['sub_map'][$subKey]['count']++;

            $unitSet[$unitShort] = true;
            $matrix[$gKey][$unitShort] = ($matrix[$gKey][$unitShort] ?? 0) + 1;
            $colTotals[$unitShort] = ($colTotals[$unitShort] ?? 0) + 1;

            $rows[] = array_merge($p, [
                'golongan_key' => $gKey,
                'golongan_label' => $cls['golongan_label'],
                'ruang' => $cls['ruang'],
                'ruang_sort' => $cls['ruang_sort'],
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'unit_short' => $unitShort,
            ]);
        }

        // Pastikan baris Golongan IV, III, II, PPPK Penuh Waktu & PPPK Paruh Waktu selalu muncul
        foreach (['IV', 'III', 'II', 'PPPK_PENUH', 'PPPK_PARUH'] as $reqKey) {
            if (!isset($buckets[$reqKey])) {
                $buckets[$reqKey] = [
                    'key' => $reqKey,
                    'label' => self::GOLONGAN_ORDER[$reqKey]['label'],
                    'is_pns' => self::GOLONGAN_ORDER[$reqKey]['is_pns'],
                    'order' => self::GOLONGAN_ORDER[$reqKey]['order'],
                    'count' => 0,
                    'sub_map' => [],
                ];
            }
        }

        uasort($buckets, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
        $summary = [];
        $groupOpts = [];
        foreach ($buckets as $b) {
            $subs = array_values($b['sub_map']);
            usort($subs, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);
            $b['pct'] = $total > 0 ? round(($b['count'] / $total) * 100, 1) : 0.0;
            $b['sub_items'] = $subs;
            unset($b['sub_map']);
            $summary[] = $b;
            $groupOpts[$b['key']] = $b['label'];
        }

        $units = array_keys($unitSet);
        sort($units);

        usort($rows, static function (array $a, array $b): int {
            $s = $a['ruang_sort'] <=> $b['ruang_sort'];
            if ($s !== 0) {
                return $s;
            }
            return strcasecmp((string) ($a['nama_lengkap'] ?? ''), (string) ($b['nama_lengkap'] ?? ''));
        });

        return [
            'total_pegawai' => $total,
            'total_pns' => $totalPns,
            'total_pppk_penuh' => $totalPppkPenuh,
            'total_pppk_paruh' => $totalPppkParuh,
            'count_gol_4' => $countGol['IV'],
            'count_gol_3' => $countGol['III'],
            'count_gol_2' => $countGol['II'],
            'summary' => $summary,
            'units' => $units,
            'matrix' => $matrix,
            'col_totals' => $colTotals,
            'group_options' => $groupOpts,
            'unit_options' => array_combine($units, $units) ?: [],
            'rows' => $rows,
        ];
    }

    /**
     * Monitoring otomatis: Proyeksi Pensiun (BUP), Jadwal KGB (2 tahun), dan Kandidat Satyalancana (10/20/30 tahun).
     *
     * @param array<int, array<string, mixed>> $pegawaiList
     * @return array<string, mixed>
     */
    public static function buildMonitoringReport(array $pegawaiList, int $tahunAcuan, string $today): array
    {
        $todayDt = DateTimeImmutable::createFromFormat('!Y-m-d', $today) ?: new DateTimeImmutable('today');

        $bupRows = [];
        $pppkKontrakRows = [];
        $bupLewat = 0;
        $bup2th = 0;
        $bup5th = 0;

        $kgbRows = [];
        $kgbTahunIni = 0;
        $kgbSegera = 0;

        $slksRows = [];
        $slksKandidatTahunIni = 0;

        foreach ($pegawaiList as $p) {
            $nip = (string) ($p['nip'] ?? '');
            $pangkat = trim((string) ($p['pangkat_golongan'] ?? ''));
            $jab = trim((string) ($p['jabatan'] ?? ''));
            $statusKey = PegawaiModel::normalizeStatus($p['status_kepegawaian'] ?? null, $nip, $pangkat);
            $statusLabel = PegawaiModel::STATUS_LABELS[$statusKey] ?? 'PNS';
            $unitShort = self::shortUnitLabel((string) ($p['unit_kerja'] ?? ''));
            $tglLahir = trim((string) ($p['tanggal_lahir'] ?? ''));
            $tmtCpns = trim((string) ($p['tmt_cpns'] ?? ''));

            // 1. Proyeksi BUP khusus PNS (PPPK mengikuti masa kontrak kerja, bukan pensiun BUP)
            if (in_array($statusKey, ['pppk_penuh_waktu', 'pppk_paruh_waktu'], true)) {
                $pppkKontrakRows[] = [
                    'id_pegawai' => (int) ($p['id_pegawai'] ?? 0),
                    'nama_lengkap' => (string) ($p['nama_lengkap'] ?? '-'),
                    'nip' => $nip,
                    'status_key' => $statusKey,
                    'status_label' => $statusLabel,
                    'jabatan' => $jab !== '' ? $jab : '-',
                    'pangkat_golongan' => $pangkat !== '' ? $pangkat : '-',
                    'unit_short' => $unitShort,
                    'tmt_cpns' => $tmtCpns,
                ];
            } elseif ($tglLahir !== '' && $tglLahir !== '0000-00-00') {
                $lahirDt = DateTimeImmutable::createFromFormat('!Y-m-d', $tglLahir);
                if ($lahirDt !== false) {
                    $bupUsia = self::determineBupUsia($jab);
                    // TMT pensiun = tanggal 1 bulan berikutnya setelah ulang tahun ke-BUP
                    $ulangTahunBup = $lahirDt->modify('+' . $bupUsia . ' years');
                    $tmtPensiunDt = $ulangTahunBup->modify('first day of next month');
                    $tmtPensiunStr = $tmtPensiunDt->format('Y-m-d');

                    $diff = $todayDt->diff($tmtPensiunDt);
                    $monthsLeft = ($diff->invert === 1 ? -1 : 1) * (($diff->y * 12) + $diff->m);
                    $umurTahun = (int) $lahirDt->diff($todayDt)->y;

                    if ($monthsLeft <= 0) {
                        $bupStatus = 'lewat';
                        $bupStatusLabel = 'Jatuh Tempo / Lewat';
                        $bupLewat++;
                    } elseif ($monthsLeft <= 24) {
                        $bupStatus = 'segera';
                        $bupStatusLabel = '≤ 2 Tahun';
                        $bup2th++;
                    } elseif ($monthsLeft <= 60) {
                        $bupStatus = 'mendekati';
                        $bupStatusLabel = '2–5 Tahun';
                        $bup5th++;
                    } else {
                        $bupStatus = 'aman';
                        $bupStatusLabel = '> 5 Tahun';
                    }

                    $sisaLabel = $monthsLeft <= 0
                        ? 'Sudah BUP'
                        : (floor($monthsLeft / 12) > 0
                            ? ((int) floor($monthsLeft / 12) . ' th ' . ($monthsLeft % 12) . ' bln')
                            : ($monthsLeft . ' bln'));

                    $bupRows[] = [
                        'id_pegawai' => (int) ($p['id_pegawai'] ?? 0),
                        'nama_lengkap' => (string) ($p['nama_lengkap'] ?? '-'),
                        'nip' => $nip,
                        'status_key' => $statusKey,
                        'status_label' => $statusLabel,
                        'jabatan' => $jab !== '' ? $jab : '-',
                        'pangkat_golongan' => $pangkat !== '' ? $pangkat : '-',
                        'unit_short' => $unitShort,
                        'tanggal_lahir' => $tglLahir,
                        'umur_tahun' => $umurTahun,
                        'bup_usia' => $bupUsia,
                        'tmt_pensiun' => $tmtPensiunStr,
                        'bulan_tersisa' => $monthsLeft,
                        'sisa_label' => $sisaLabel,
                        'bup_status' => $bupStatus,
                        'bup_status_label' => $bupStatusLabel,
                    ];
                }
            }

            // 2. Jadwal KGB (PNS: +2 th; PPPK Penuh Waktu Gol V: KGB pertama +1 th per PermenPANRB 7/2023 Ps.3(2), lanjut +2 th)
            if (in_array($statusKey, ['pns', 'pppk_penuh_waktu'], true) && $tmtCpns !== '' && $tmtCpns !== '0000-00-00') {
                $cpnsDt = DateTimeImmutable::createFromFormat('!Y-m-d', $tmtCpns);
                if ($cpnsDt !== false) {
                    $isPppkGolV = ($statusKey === 'pppk_penuh_waktu' && preg_match('/\bV\b/i', $pangkat) === 1);
                    $firstOffsetYears = $isPppkGolV ? 1 : 2;
                    $kgbNext = $cpnsDt->modify('+' . $firstOffsetYears . ' years');
                    $guard = 0;
                    while ($kgbNext < $todayDt && $guard < 30) {
                        $kgbNext = $kgbNext->modify('+2 years');
                        $guard++;
                    }
                    // Cek apakah siklus KGB jatuh pada $tahunAcuan (meski tanggalnya sudah lewat di tahun tsb)
                    $cpnsYear = (int) $cpnsDt->format('Y');
                    $yearsDiff = $tahunAcuan - $cpnsYear;
                    $jatuhDiTahunAcuan = ($yearsDiff >= $firstOffsetYears) && ((($yearsDiff - $firstOffsetYears) % 2) === 0);
                    $tglDiTahunAcuan = $jatuhDiTahunAcuan
                        ? sprintf('%04d-%s', $tahunAcuan, $cpnsDt->format('m-d'))
                        : '';
                    $daysToNext = (int) $todayDt->diff($kgbNext)->format('%r%a');
                    $mk = self::computeDuration($tmtCpns, $today);

                    if ($daysToNext >= 0 && $daysToNext <= 180) {
                        $kgbStatus = 'segera';
                        $kgbStatusLabel = '≤ 6 Bulan';
                        $kgbSegera++;
                    } elseif ($jatuhDiTahunAcuan) {
                        $kgbStatus = 'tahun_ini';
                        $kgbStatusLabel = 'Tahun ' . $tahunAcuan;
                    } else {
                        $kgbStatus = 'terjadwal';
                        $kgbStatusLabel = 'Terjadwal';
                    }
                    if ($jatuhDiTahunAcuan) {
                        $kgbTahunIni++;
                    }

                    $kgbRows[] = [
                        'id_pegawai' => (int) ($p['id_pegawai'] ?? 0),
                        'nama_lengkap' => (string) ($p['nama_lengkap'] ?? '-'),
                        'nip' => $nip,
                        'status_key' => $statusKey,
                        'status_label' => $statusLabel,
                        'pangkat_golongan' => $pangkat !== '' ? $pangkat : '-',
                        'unit_short' => $unitShort,
                        'tmt_cpns' => $tmtCpns,
                        'masa_kerja_label' => $mk['label'],
                        'kgb_berikutnya' => $kgbNext->format('Y-m-d'),
                        'hari_menuju' => $daysToNext,
                        'jatuh_tahun_acuan' => $jatuhDiTahunAcuan,
                        'tgl_tahun_acuan' => $tglDiTahunAcuan,
                        'kgb_status' => $kgbStatus,
                        'kgb_status_label' => $kgbStatusLabel,
                    ];
                }
            }

            // 3. Satyalancana Karya Satya (10 / 20 / 30 tahun — khusus PNS dari TMT CPNS)
            if ($statusKey === 'pns' && $tmtCpns !== '' && $tmtCpns !== '0000-00-00') {
                $cpnsDt = DateTimeImmutable::createFromFormat('!Y-m-d', $tmtCpns);
                if ($cpnsDt !== false) {
                    $mk = self::computeDuration($tmtCpns, $today);
                    $mkThn = $mk['tahun'];
                    $cpnsYear = (int) $cpnsDt->format('Y');

                    if ($mkThn >= 30) {
                        $tingkatSekarang = 'XXX (30 Th)';
                    } elseif ($mkThn >= 20) {
                        $tingkatSekarang = 'XX (20 Th)';
                    } elseif ($mkThn >= 10) {
                        $tingkatSekarang = 'X (10 Th)';
                    } else {
                        $tingkatSekarang = 'Belum (< 10 Th)';
                    }

                    $milestoneBerikutnya = null;
                    $tglMilestone = '';
                    $kandidatTahunIni = false;
                    $kandidatLabel = '';

                    foreach ([10 => 'X (10 Th)', 20 => 'XX (20 Th)', 30 => 'XXX (30 Th)'] as $yrMark => $lbl) {
                        $markYear = $cpnsYear + $yrMark;
                        if ($markYear === $tahunAcuan) {
                            $kandidatTahunIni = true;
                            $kandidatLabel = $lbl;
                            $milestoneBerikutnya = $yrMark;
                            $tglMilestone = $cpnsDt->modify('+' . $yrMark . ' years')->format('Y-m-d');
                            break;
                        }
                        if ($milestoneBerikutnya === null && $markYear > $tahunAcuan) {
                            $milestoneBerikutnya = $yrMark;
                            $tglMilestone = $cpnsDt->modify('+' . $yrMark . ' years')->format('Y-m-d');
                        }
                    }

                    if ($kandidatTahunIni) {
                        $slksKandidatTahunIni++;
                    }

                    $slksRows[] = [
                        'id_pegawai' => (int) ($p['id_pegawai'] ?? 0),
                        'nama_lengkap' => (string) ($p['nama_lengkap'] ?? '-'),
                        'nip' => $nip,
                        'jabatan' => $jab !== '' ? $jab : '-',
                        'pangkat_golongan' => $pangkat !== '' ? $pangkat : '-',
                        'unit_short' => $unitShort,
                        'tmt_cpns' => $tmtCpns,
                        'masa_kerja_label' => $mk['label'],
                        'masa_kerja_tahun' => $mkThn,
                        'tingkat_sekarang' => $tingkatSekarang,
                        'target_tingkat' => $milestoneBerikutnya !== null ? ($milestoneBerikutnya . ' Th') : 'Lengkap (≥ 30 Th)',
                        'tgl_milestone' => $tglMilestone,
                        'kandidat_tahun_ini' => $kandidatTahunIni,
                        'kandidat_label' => $kandidatLabel,
                    ];
                }
            }
        }

        usort($bupRows, static fn (array $a, array $b): int => strcmp($a['tmt_pensiun'], $b['tmt_pensiun']));
        usort($kgbRows, static fn (array $a, array $b): int => strcmp($a['kgb_berikutnya'], $b['kgb_berikutnya']));
        usort($slksRows, static function (array $a, array $b): int {
            if ($a['kandidat_tahun_ini'] !== $b['kandidat_tahun_ini']) {
                return $a['kandidat_tahun_ini'] ? -1 : 1;
            }
            $ta = $a['tgl_milestone'] !== '' ? $a['tgl_milestone'] : '9999-12-31';
            $tb = $b['tgl_milestone'] !== '' ? $b['tgl_milestone'] : '9999-12-31';
            return strcmp($ta, $tb);
        });

        return [
            'tahun_acuan' => $tahunAcuan,
            'bup_lewat' => $bupLewat,
            'bup_2th' => $bup2th,
            'bup_5th' => $bup5th,
            'bup_rows' => $bupRows,
            'pppk_kontrak_rows' => $pppkKontrakRows,
            'pppk_kontrak_count' => count($pppkKontrakRows),
            'kgb_tahun_ini' => $kgbTahunIni,
            'kgb_segera' => $kgbSegera,
            'kgb_rows' => $kgbRows,
            'slks_kandidat_tahun_ini' => $slksKandidatTahunIni,
            'slks_rows' => $slksRows,
        ];
    }

    private static function extractJfJenjang(string $low): string
    {
        if (str_contains($low, 'ahli utama')) {
            return 'Ahli Utama';
        }
        if (str_contains($low, 'ahli madya')) {
            return 'Ahli Madya';
        }
        if (str_contains($low, 'ahli muda')) {
            return 'Ahli Muda';
        }
        if (str_contains($low, 'ahli pertama')) {
            return 'Ahli Pertama';
        }
        if (str_contains($low, 'penyelia')) {
            return 'Penyelia';
        }
        if (str_contains($low, 'mahir')) {
            return 'Mahir';
        }
        if (str_contains($low, 'terampil')) {
            return 'Terampil';
        }
        if (str_contains($low, 'pemula')) {
            return 'Pemula';
        }
        return '-';
    }

    private static function determineBupUsia(string $jabatan): int
    {
        $low = mb_strtolower(trim($jabatan), 'UTF-8');
        if (str_contains($low, 'ahli utama')) {
            return 65;
        }
        // Kepala Kantor SAR Kelas A adalah Administrator (Eselon III.a) -> BUP 58 th (UU 20/2023 Ps.55)
        if (str_contains($low, 'ahli madya')) {
            return 60;
        }
        return 58;
    }
}
