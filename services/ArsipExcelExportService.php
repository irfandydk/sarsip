<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('SimpleXlsxBuilder')) {
    require_once $sarsipRoot . '/services/SimpleXlsxBuilder.php';
}
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
}
if (!class_exists('DateHelper')) {
    require_once $sarsipRoot . '/helpers/DateHelper.php';
}

/**
 * Generates official Excel (.xlsx) reports matching KPP Kelas A Kendari 2025 PDF layouts
 * and ASKI Unit Pengolah workbook structure (zero color fills, no Basarnas KOP on lists).
 */
final class ArsipExcelExportService
{
    private const DAFTAR_BERKAS_WIDTHS = [6, 10, 14, 28, 42, 13, 12, 18];
    private const DAFTAR_ISI_WIDTHS = [6, 9, 26, 13, 22, 10, 17, 44, 8, 12, 13, 16];

    /**
     * Group flat berkas rows into official 18-group PED-1/2020 order (custom groups alphabetically after BNP).
     *
     * @param array<int, array<string, mixed>> $berkasRows
     * @return array<int, array{kode: string, label: string, berkas: array<int, array<string, mixed>>}>
     */
    public static function buildGroupsFromBerkas(array $berkasRows): array
    {
        $buckets = [];
        foreach ($berkasRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $kode = strtoupper(trim((string) ($row['grup_primer'] ?? '')));
            if ($kode === '') {
                $kode = ArsipBerkasModel::extractGrupPrimer((string) ($row['kode_klasifikasi'] ?? ''));
            }
            $buckets[$kode][] = $row;
        }

        $ordered = [];
        foreach (ArsipBerkasModel::OFFICIAL_GROUP_ORDER as $kode => $label) {
            if (isset($buckets[$kode])) {
                $ordered[] = [
                    'kode' => $kode,
                    'label' => $label,
                    'berkas' => $buckets[$kode],
                ];
                unset($buckets[$kode]);
            }
        }

        if ($buckets !== []) {
            ksort($buckets);
            foreach ($buckets as $kode => $rows) {
                $ordered[] = [
                    'kode' => (string) $kode,
                    'label' => (string) $kode,
                    'berkas' => $rows,
                ];
            }
        }

        return $ordered;
    }

    /**
     * Daftar Berkas Tahunan (8 columns, A4 landscape, NO Basarnas KOP, NO fill, 3 signers).
     *
     * @param array<int|string, mixed> $groups
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $signers
     */
    public static function buildDaftarBerkas(
        array $groups,
        array $meta,
        array $signers,
        int $tahun,
        string $outputPath
    ): void {
        $xlsx = new SimpleXlsxBuilder();
        $s = $xlsx->addSheet('Daftar Berkas', [
            'colWidths' => self::DAFTAR_BERKAS_WIDTHS,
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$8:$9',
        ]);

        $xlsx->setRow($s, 1, [
            ['v' => 'DAFTAR BERKAS TAHUN ' . $tahun, 's' => 'title'],
        ], 24);
        $xlsx->addMerge($s, 'A1:H1');

        self::writeMetadataBlock($xlsx, $s, $meta, 'C', 'D', 'H', 3);

        // Header rows (8 columns)
        $xlsx->setRow($s, 8, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'No. Berkas', 's' => 'header'],
            ['v' => 'KODE KLASIFIKASI', 's' => 'header'],
            ['v' => '', 's' => 'header'],
            ['v' => 'URAIAN INFORMASI BERKAS', 's' => 'header'],
            ['v' => 'KURUN WAKTU', 's' => 'header'],
            ['v' => 'JUMLAH (Berkas)', 's' => 'header'],
            ['v' => 'KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP', 's' => 'header'],
        ], 36);
        $xlsx->addMerge($s, 'C8:D8');

        $xlsx->setRow($s, 9, [
            ['v' => '(1)', 's' => 'header'],
            ['v' => '(2)', 's' => 'header'],
            ['v' => '(3)', 's' => 'header'],
            ['v' => '(4)', 's' => 'header'],
            ['v' => '(5)', 's' => 'header'],
            ['v' => '(6)', 's' => 'header'],
            ['v' => '(7)', 's' => 'header'],
            ['v' => '(8)', 's' => 'header'],
        ], 17);

        $normalized = self::normalizeGroups($groups);
        $row = 10;
        $seq = 1;

        if ($normalized === []) {
            $xlsx->setRow($s, $row, self::blankBorderedRow(8, 'data_italic_center', 'Belum ada berkas arsip untuk filter yang dipilih.'), 24);
            $xlsx->addMerge($s, "A{$row}:H{$row}");
            $row++;
        } else {
            foreach ($normalized as $grp) {
                $xlsx->setRow($s, $row, [
                    ['v' => $grp['kode'], 's' => 'group_center'],
                    ['v' => '', 's' => 'group_center'],
                    ['v' => $grp['label'], 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                ], 20);
                $xlsx->addMerge($s, "A{$row}:B{$row}");
                $xlsx->addMerge($s, "C{$row}:H{$row}");
                $row++;

                foreach ($grp['berkas'] as $b) {
                    $namaKlas = trim((string) ($b['nama_klasifikasi'] ?? '')) ?: '-';
                    $judul = trim((string) ($b['judul_berkas'] ?? '')) ?: '-';
                    $kurun = self::formatKurunWaktu($b);
                    $height = self::estimateRowHeight([
                        [$namaKlas, 28],
                        [$judul, 42],
                    ], 19.0);

                    $xlsx->setRow($s, $row, [
                        ['v' => $seq++, 's' => 'data_num', 't' => 'n'],
                        ['v' => (int) ($b['no_berkas'] ?? 0), 's' => 'data_num', 't' => 'n'],
                        ['v' => (string) ($b['kode_klasifikasi'] ?? '-'), 's' => 'data_center'],
                        ['v' => $namaKlas, 's' => 'data'],
                        ['v' => $judul, 's' => 'data'],
                        ['v' => $kurun, 's' => 'data_center'],
                        ['v' => 1, 's' => 'data_num', 't' => 'n'],
                        ['v' => (string) ($b['skkaad'] ?? 'Biasa'), 's' => 'data_center'],
                    ], $height);
                    $row++;
                }
            }
        }

        self::writeThreeSigners($xlsx, $s, $row + 1, $signers, $meta, [
            'left' => ['A', 'D'],
            'right' => ['F', 'H'],
            'center' => ['D', 'F'],
        ]);

        $xlsx->save($outputPath);
    }

    /**
     * Daftar Isi Berkas Tahunan (12 columns, vertical mergeCells on A..E for multi-item berkas,
     * A4 landscape, NO Basarnas KOP, NO fill, 3 signers).
     *
     * @param array<int|string, mixed> $groups
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $signers
     */
    public static function buildDaftarIsiBerkas(
        array $groups,
        array $meta,
        array $signers,
        int $tahun,
        string $outputPath
    ): void {
        $xlsx = new SimpleXlsxBuilder();
        $s = $xlsx->addSheet('Daftar Isi Berkas', [
            'colWidths' => self::DAFTAR_ISI_WIDTHS,
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$8:$9',
        ]);

        $xlsx->setRow($s, 1, [
            ['v' => 'DAFTAR ISI BERKAS TAHUN ' . $tahun, 's' => 'title'],
        ], 24);
        $xlsx->addMerge($s, 'A1:L1');

        self::writeMetadataBlock($xlsx, $s, $meta, 'C', 'D', 'L', 3);

        self::writeDaftarIsiTableHeader($xlsx, $s, 8);

        $row = self::writeDaftarIsiBody($xlsx, $s, 10, $groups);

        self::writeThreeSigners($xlsx, $s, $row + 1, $signers, $meta, [
            'left' => ['A', 'D'],
            'right' => ['I', 'L'],
            'center' => ['E', 'H'],
        ]);

        $xlsx->save($outputPath);
    }

    /**
     * Rekap Data Umum & Kesiapan ASKI Unit Pengolah (3 sheets: DATA UMUM, INDIKATOR KESIAPAN, DAFTAR ARSIP VITAL).
     *
     * @param array<string, mixed> $askiReport
     * @param array<string, mixed>|null $signers
     * @param array<string, mixed> $meta
     */
    public static function buildRekapAski(
        array $askiReport,
        string $outputPath,
        ?array $signers = null,
        array $meta = []
    ): void {
        $tahun = (int) ($askiReport['tahun'] ?? date('Y'));
        $dataUmum = is_array($askiReport['data_umum'] ?? null) ? $askiReport['data_umum'] : [];
        $indikator = is_array($askiReport['indikator'] ?? null) ? $askiReport['indikator'] : [];
        $overdue = is_array($askiReport['overdue_aktif'] ?? null) ? $askiReport['overdue_aktif'] : [];
        $eventOpen = is_array($askiReport['event_terbuka'] ?? null) ? $askiReport['event_terbuka'] : [];
        $vitalList = is_array($askiReport['arsip_vital_list'] ?? null) ? $askiReport['arsip_vital_list'] : [];
        $terjagaList = is_array($askiReport['arsip_terjaga_list'] ?? null) ? $askiReport['arsip_terjaga_list'] : [];

        $xlsx = new SimpleXlsxBuilder();

        // Sheet 1: DATA UMUM
        $s1 = $xlsx->addSheet('DATA UMUM', [
            'colWidths' => [6, 38, 42, 14, 46],
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$3:$3',
        ]);
        $xlsx->setRow($s1, 1, [['v' => 'DATA UMUM UNIT PENGOLAH (ASKI UP) TAHUN ' . $tahun, 's' => 'title']], 24);
        $xlsx->addMerge($s1, 'A1:E1');
        $xlsx->setRow($s1, 3, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'URAIAN', 's' => 'header'],
            ['v' => 'NILAI / ISIAN', 's' => 'header'],
            ['v' => 'SATUAN', 's' => 'header'],
            ['v' => 'KETERANGAN', 's' => 'header'],
        ], 26);

        $r = 4;
        $breakdown = null;
        foreach ($dataUmum as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $no = (int) ($item['no'] ?? ($idx + 1));
            $label = (string) ($item['label'] ?? '');
            $val = $item['nilai'] ?? '';
            $satuan = (string) ($item['satuan'] ?? '');
            $ket = (string) ($item['keterangan'] ?? '');
            if ($no === 9 && isset($item['breakdown']) && is_array($item['breakdown'])) {
                $breakdown = $item['breakdown'];
            }

            $isNum = is_int($val) || (is_float($val) && is_finite($val));
            $valStyle = $isNum ? ($no === 10 ? 'data_num' : 'data_int') : 'data';
            $height = self::estimateRowHeight([
                [$label, 38],
                [(string) $val, 42],
                [$ket, 46],
            ], 20.0);

            $xlsx->setRow($s1, $r, [
                ['v' => $no, 's' => 'data_num', 't' => 'n'],
                ['v' => $label, 's' => 'data_bold'],
                ['v' => $val, 's' => $valStyle, 't' => $isNum ? 'n' : 's'],
                ['v' => $satuan, 's' => 'data_center'],
                ['v' => $ket, 's' => 'data'],
            ], $height);
            $r++;
        }

        if (is_array($breakdown)) {
            $r++;
            $xlsx->setRow($s1, $r, [['v' => 'Rincian Layanan Pengguna Arsip (Butir 9)', 's' => 'section_label']], 20);
            $xlsx->addMerge($s1, "A{$r}:E{$r}");
            $r++;
            $modeLabel = ($breakdown['mode'] ?? '') === 'rolling_365' ? '365 Hari Bergulir' : 'Tahun Kalender Penuh';
            $xlsx->setRow($s1, $r, [
                ['v' => 'Periode', 's' => 'header'],
                ['v' => 'Peminjaman Fisik', 's' => 'header'],
                ['v' => 'Fotokopi / Salinan', 's' => 'header'],
                ['v' => 'Total Layanan', 's' => 'header'],
                ['v' => 'Pengguna Unik (Terdeduplikasi)', 's' => 'header'],
            ], 24);
            $r++;
            $xlsx->setRow($s1, $r, [
                ['v' => $modeLabel . ' (' . ($breakdown['window_start'] ?? '-') . ' s.d. ' . ($breakdown['window_end'] ?? '-') . ')', 's' => 'data_center'],
                ['v' => (int) ($breakdown['peminjaman_fisik'] ?? 0), 's' => 'data_int', 't' => 'n'],
                ['v' => (int) ($breakdown['fotokopi_salinan'] ?? 0), 's' => 'data_int', 't' => 'n'],
                ['v' => (int) ($breakdown['total_layanan'] ?? 0), 's' => 'data_int', 't' => 'n'],
                ['v' => (int) ($breakdown['unique_users'] ?? 0), 's' => 'data_int', 't' => 'n'],
            ], 26);
            $r++;
        }

        if (is_array($signers)) {
            self::writeThreeSigners($xlsx, $s1, $r + 2, $signers, $meta, [
                'left' => ['A', 'B'],
                'right' => ['D', 'E'],
                'center' => ['B', 'D'],
            ]);
        }

        // Sheet 2: INDIKATOR KESIAPAN
        $s2 = $xlsx->addSheet('INDIKATOR KESIAPAN', [
            'colWidths' => [6, 36, 18, 28, 16, 40],
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$3:$3',
        ]);
        $xlsx->setRow($s2, 1, [['v' => 'INDIKATOR KESIAPAN AUDIT ASKI UP TAHUN ' . $tahun, 's' => 'title']], 24);
        $xlsx->addMerge($s2, 'A1:F1');
        $xlsx->setRow($s2, 3, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'INDIKATOR', 's' => 'header'],
            ['v' => 'CAPAIAN', 's' => 'header'],
            ['v' => 'TARGET / ACUAN', 's' => 'header'],
            ['v' => 'STATUS', 's' => 'header'],
            ['v' => 'DETAIL / TINDAK LANJUT', 's' => 'header'],
        ], 26);

        $r2 = 4;
        if ($indikator === []) {
            $xlsx->setRow($s2, $r2, self::blankBorderedRow(6, 'data_italic_center', 'Belum ada data indikator.'), 22);
            $xlsx->addMerge($s2, "A{$r2}:F{$r2}");
            $r2++;
        } else {
            foreach ($indikator as $idx => $ind) {
                $label = (string) ($ind['label'] ?? '');
                $nilai = (string) ($ind['nilai'] ?? '');
                $target = (string) ($ind['target'] ?? '');
                $status = strtoupper((string) ($ind['status'] ?? ''));
                $detail = (string) ($ind['detail'] ?? '');
                $height = self::estimateRowHeight([
                    [$label, 36],
                    [$target, 28],
                    [$detail, 40],
                ], 20.0);

                $xlsx->setRow($s2, $r2, [
                    ['v' => $idx + 1, 's' => 'data_num', 't' => 'n'],
                    ['v' => $label, 's' => 'data_bold'],
                    ['v' => $nilai, 's' => 'data_center'],
                    ['v' => $target, 's' => 'data_center'],
                    ['v' => $status, 's' => 'data_bold_center'],
                    ['v' => $detail, 's' => 'data'],
                ], $height);
                $r2++;
            }
        }

        // Sub-section: Berkas Aktif Overdue
        $r2++;
        $xlsx->setRow($s2, $r2, [['v' => 'BERKAS AKTIF MELEWATI BATAS RETENSI AKTIF (OVERDUE)', 's' => 'section_label']], 20);
        $xlsx->addMerge($s2, "A{$r2}:F{$r2}");
        $r2++;
        $xlsx->setRow($s2, $r2, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'NO. BERKAS / KODE', 's' => 'header'],
            ['v' => 'TAHUN', 's' => 'header'],
            ['v' => 'BATAS RETENSI AKTIF', 's' => 'header'],
            ['v' => 'NASIB AKHIR', 's' => 'header'],
            ['v' => 'JUDUL BERKAS', 's' => 'header'],
        ], 24);
        $r2++;
        if ($overdue === []) {
            $xlsx->setRow($s2, $r2, self::blankBorderedRow(6, 'data_italic_center', 'Tidak ada berkas aktif yang melewati batas retensi aktif.'), 20);
            $xlsx->addMerge($s2, "A{$r2}:F{$r2}");
            $r2++;
        } else {
            foreach ($overdue as $idx => $b) {
                $judul = (string) ($b['judul_berkas'] ?? '-');
                $xlsx->setRow($s2, $r2, [
                    ['v' => $idx + 1, 's' => 'data_num', 't' => 'n'],
                    ['v' => ($b['grup_primer'] ?? '') . ' #' . ($b['no_berkas'] ?? '') . ' / ' . ($b['kode_klasifikasi'] ?? '-'), 's' => 'data_center'],
                    ['v' => (int) ($b['tahun_berkas'] ?? 0), 's' => 'data_num', 't' => 'n'],
                    ['v' => DateHelper::formatIndo((string) ($b['tgl_akhir_aktif'] ?? '')), 's' => 'data_center'],
                    ['v' => (string) ($b['nasib_akhir'] ?? '-'), 's' => 'data_center'],
                    ['v' => $judul, 's' => 'data'],
                ], self::estimateRowHeight([[$judul, 40]], 19.0));
                $r2++;
            }
        }

        // Sub-section: Berkas Event Terbuka
        $r2++;
        $xlsx->setRow($s2, $r2, [['v' => 'BERKAS TERBUKA DENGAN PEMICU JRA BERBASIS EVENT', 's' => 'section_label']], 20);
        $xlsx->addMerge($s2, "A{$r2}:F{$r2}");
        $r2++;
        $xlsx->setRow($s2, $r2, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'NO. BERKAS / KODE', 's' => 'header'],
            ['v' => 'TAHUN', 's' => 'header'],
            ['v' => 'PEMICU RETENSI', 's' => 'header'],
            ['v' => 'STATUS', 's' => 'header'],
            ['v' => 'JUDUL BERKAS', 's' => 'header'],
        ], 24);
        $r2++;
        if ($eventOpen === []) {
            $xlsx->setRow($s2, $r2, self::blankBorderedRow(6, 'data_italic_center', 'Tidak ada berkas terbuka berbasis event saat ini.'), 20);
            $xlsx->addMerge($s2, "A{$r2}:F{$r2}");
            $r2++;
        } else {
            foreach ($eventOpen as $idx => $b) {
                $judul = (string) ($b['judul_berkas'] ?? '-');
                $xlsx->setRow($s2, $r2, [
                    ['v' => $idx + 1, 's' => 'data_num', 't' => 'n'],
                    ['v' => ($b['grup_primer'] ?? '') . ' #' . ($b['no_berkas'] ?? '') . ' / ' . ($b['kode_klasifikasi'] ?? '-'), 's' => 'data_center'],
                    ['v' => (int) ($b['tahun_berkas'] ?? 0), 's' => 'data_num', 't' => 'n'],
                    ['v' => (string) ($b['retensi_aktif_pemicu'] ?? '-'), 's' => 'data_center'],
                    ['v' => 'Menunggu tutup berkas', 's' => 'data_center'],
                    ['v' => $judul, 's' => 'data'],
                ], self::estimateRowHeight([[$judul, 40]], 19.0));
                $r2++;
            }
        }

        // Sheet 3: DAFTAR ARSIP VITAL
        $s3 = $xlsx->addSheet('DAFTAR ARSIP VITAL', [
            'colWidths' => [6, 12, 16, 40, 14, 18, 28],
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$3:$3',
        ]);
        $xlsx->setRow($s3, 1, [['v' => 'DAFTAR ARSIP VITAL DAN ARSIP TERJAGA', 's' => 'title']], 24);
        $xlsx->addMerge($s3, 'A1:G1');
        $xlsx->setRow($s3, 3, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'NO. BERKAS', 's' => 'header'],
            ['v' => 'KODE KLASIFIKASI', 's' => 'header'],
            ['v' => 'JUDUL BERKAS', 's' => 'header'],
            ['v' => 'KURUN WAKTU', 's' => 'header'],
            ['v' => 'KATEGORI', 's' => 'header'],
            ['v' => 'LOKASI SIMPAN / SKKAAD', 's' => 'header'],
        ], 26);

        $combined = [];
        foreach ($vitalList as $b) {
            $id = (int) ($b['id_berkas'] ?? 0);
            $combined[$id] = ['row' => $b, 'vital' => true, 'terjaga' => !empty($b['is_terjaga'])];
        }
        foreach ($terjagaList as $b) {
            $id = (int) ($b['id_berkas'] ?? 0);
            if (isset($combined[$id])) {
                $combined[$id]['terjaga'] = true;
            } else {
                $combined[$id] = ['row' => $b, 'vital' => !empty($b['is_vital']), 'terjaga' => true];
            }
        }

        $r3 = 4;
        if ($combined === []) {
            $xlsx->setRow($s3, $r3, self::blankBorderedRow(7, 'data_italic_center', 'Belum ada berkas yang ditandai sebagai Arsip Vital atau Arsip Terjaga.'), 24);
            $xlsx->addMerge($s3, "A{$r3}:G{$r3}");
        } else {
            $seq = 1;
            foreach ($combined as $entry) {
                $b = $entry['row'];
                $kat = ($entry['vital'] && $entry['terjaga'])
                    ? 'Vital & Terjaga'
                    : ($entry['vital'] ? 'Arsip Vital' : 'Arsip Terjaga');
                $lokasi = trim((string) ($b['lokasi_simpan'] ?? '')) ?: '-';
                $skkaad = (string) ($b['skkaad'] ?? 'Biasa');
                $judul = (string) ($b['judul_berkas'] ?? '-');
                $locText = $lokasi . ' / ' . $skkaad;

                $xlsx->setRow($s3, $r3, [
                    ['v' => $seq++, 's' => 'data_num', 't' => 'n'],
                    ['v' => ($b['grup_primer'] ?? '') . ' #' . ($b['no_berkas'] ?? ''), 's' => 'data_center'],
                    ['v' => (string) ($b['kode_klasifikasi'] ?? '-'), 's' => 'data_center'],
                    ['v' => $judul, 's' => 'data'],
                    ['v' => self::formatKurunWaktu($b), 's' => 'data_center'],
                    ['v' => $kat, 's' => 'data_center'],
                    ['v' => $locText, 's' => 'data'],
                ], self::estimateRowHeight([[$judul, 40], [$locText, 28]], 20.0));
                $r3++;
            }
        }

        $xlsx->save($outputPath);
    }

    /**
     * Lampiran Daftar Berkas & Daftar Isi Berkas Inaktif yang Dipindahkan.
     *
     * @param array<string, mixed> $pemindahan
     * @param array<int|string, mixed> $groups
     * @param array<string, mixed> $meta
     */
    public static function buildLampiranPemindahan(
        array $pemindahan,
        array $groups,
        array $meta,
        string $outputPath
    ): void {
        $xlsx = new SimpleXlsxBuilder();
        $nomorBa = trim((string) ($pemindahan['nomor_ba'] ?? '-')) ?: '-';
        $tglBa = DateHelper::formatIndo((string) ($pemindahan['tgl_pemindahan'] ?? ''));
        $unit = trim((string) ($meta['nama_unit_kerja'] ?? $meta['unit_pengolah'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $tujuan = trim((string) ($pemindahan['lokasi_tujuan'] ?? 'Unit Kearsipan'));

        $baSigners = [
            'left' => [
                'heading' => 'PIHAK PERTAMA (Yang Menyerahkan),',
                'jabatan' => (string) ($pemindahan['pihak_pertama_jabatan'] ?? '-'),
                'nama' => (string) ($pemindahan['pihak_pertama_nama'] ?? '-'),
                'pangkat' => (string) ($pemindahan['pihak_pertama_pangkat'] ?? ''),
                'nip' => (string) ($pemindahan['pihak_pertama_nip'] ?? ''),
            ],
            'right' => [
                'heading' => 'PIHAK KEDUA (Yang Menerima),',
                'jabatan' => (string) ($pemindahan['pihak_kedua_jabatan'] ?? '-'),
                'nama' => (string) ($pemindahan['pihak_kedua_nama'] ?? '-'),
                'pangkat' => (string) ($pemindahan['pihak_kedua_pangkat'] ?? ''),
                'nip' => (string) ($pemindahan['pihak_kedua_nip'] ?? ''),
            ],
            'center' => [
                'heading' => 'Mengetahui,',
                'jabatan' => trim((string) ($pemindahan['mengetahui_jabatan'] ?? '')) ?: (trim((string) ($meta['jabatan_pimpinan'] ?? '')) ?: ('Kepala ' . $unit)),
                'nama' => trim((string) ($pemindahan['mengetahui_nama'] ?? '')) ?: (trim((string) ($meta['nama_pimpinan'] ?? '')) ?: '................................'),
                'pangkat' => (string) ($pemindahan['mengetahui_pangkat'] ?? ''),
                'nip' => trim((string) ($pemindahan['mengetahui_nip'] ?? '')) ?: trim((string) ($meta['nip_pimpinan'] ?? '')),
            ],
        ];

        // Sheet 1: Lampiran Daftar Berkas (8 cols)
        $s1 = $xlsx->addSheet('Lampiran Daftar Berkas', [
            'colWidths' => [6, 12, 14, 26, 40, 13, 20, 15],
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$8:$9',
        ]);

        $xlsx->setRow($s1, 1, [['v' => 'LAMPIRAN BERITA ACARA PEMINDAHAN ARSIP INAKTIF', 's' => 'title']], 22);
        $xlsx->addMerge($s1, 'A1:H1');
        $xlsx->setRow($s1, 2, [['v' => 'DAFTAR BERKAS ARSIP INAKTIF YANG DIPINDAHKAN', 's' => 'subtitle']], 18);
        $xlsx->addMerge($s1, 'A2:H2');

        self::writeBaMetaRows($xlsx, $s1, $nomorBa, $tglBa, $unit, $tujuan, 'C', 'D', 'H', 3);

        $xlsx->setRow($s1, 8, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'NO. BERKAS', 's' => 'header'],
            ['v' => 'KODE KLASIFIKASI', 's' => 'header'],
            ['v' => '', 's' => 'header'],
            ['v' => 'URAIAN INFORMASI BERKAS', 's' => 'header'],
            ['v' => 'KURUN WAKTU', 's' => 'header'],
            ['v' => 'JUMLAH (Berkas / Item / Lbr)', 's' => 'header'],
            ['v' => 'KET. SKKAAD', 's' => 'header'],
        ], 34);
        $xlsx->addMerge($s1, 'C8:D8');
        $xlsx->setRow($s1, 9, [
            ['v' => '(1)', 's' => 'header'],
            ['v' => '(2)', 's' => 'header'],
            ['v' => '(3)', 's' => 'header'],
            ['v' => '(4)', 's' => 'header'],
            ['v' => '(5)', 's' => 'header'],
            ['v' => '(6)', 's' => 'header'],
            ['v' => '(7)', 's' => 'header'],
            ['v' => '(8)', 's' => 'header'],
        ], 17);

        $normalized = self::normalizeGroups($groups);
        $r1 = 10;
        $seq = 1;
        if ($normalized === []) {
            $xlsx->setRow($s1, $r1, self::blankBorderedRow(8, 'data_italic_center', 'Belum ada berkas terdaftar dalam Berita Acara ini.'), 24);
            $xlsx->addMerge($s1, "A{$r1}:H{$r1}");
            $r1++;
        } else {
            foreach ($normalized as $grp) {
                $xlsx->setRow($s1, $r1, [
                    ['v' => $grp['kode'], 's' => 'group_center'],
                    ['v' => '', 's' => 'group_center'],
                    ['v' => $grp['label'], 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                    ['v' => '', 's' => 'group'],
                ], 20);
                $xlsx->addMerge($s1, "A{$r1}:B{$r1}");
                $xlsx->addMerge($s1, "C{$r1}:H{$r1}");
                $r1++;

                foreach ($grp['berkas'] as $b) {
                    $namaKlas = trim((string) ($b['nama_klasifikasi'] ?? '')) ?: '-';
                    $judul = trim((string) ($b['judul_berkas'] ?? '')) ?: '-';
                    $jmlItem = isset($b['jumlah_item']) ? (int) $b['jumlah_item'] : (is_array($b['items'] ?? null) ? count($b['items']) : 0);
                    $jmlLbr = isset($b['total_lembar']) ? (int) $b['total_lembar'] : 0;
                    $jmlText = "1 berkas ({$jmlItem} item / {$jmlLbr} lbr)";

                    $xlsx->setRow($s1, $r1, [
                        ['v' => $seq++, 's' => 'data_num', 't' => 'n'],
                        ['v' => ($b['grup_primer'] ?? $grp['kode']) . ' #' . ($b['no_berkas'] ?? ''), 's' => 'data_center'],
                        ['v' => (string) ($b['kode_klasifikasi'] ?? '-'), 's' => 'data_center'],
                        ['v' => $namaKlas, 's' => 'data'],
                        ['v' => $judul, 's' => 'data'],
                        ['v' => self::formatKurunWaktu($b), 's' => 'data_center'],
                        ['v' => $jmlText, 's' => 'data_center'],
                        ['v' => (string) ($b['skkaad'] ?? 'Biasa'), 's' => 'data_center'],
                    ], self::estimateRowHeight([[$namaKlas, 26], [$judul, 40]], 19.0));
                    $r1++;
                }
            }
        }

        self::writeCustomSigners($xlsx, $s1, $r1 + 1, $baSigners, [
            'left' => ['A', 'D'],
            'right' => ['F', 'H'],
            'center' => ['D', 'F'],
        ]);

        // Sheet 2: Lampiran Daftar Isi (12 cols with vertical mergeCells A..E)
        $s2 = $xlsx->addSheet('Lampiran Daftar Isi', [
            'colWidths' => self::DAFTAR_ISI_WIDTHS,
            'landscape' => true,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$8:$9',
        ]);
        $xlsx->setRow($s2, 1, [['v' => 'LAMPIRAN BERITA ACARA PEMINDAHAN ARSIP INAKTIF', 's' => 'title']], 22);
        $xlsx->addMerge($s2, 'A1:L1');
        $xlsx->setRow($s2, 2, [['v' => 'DAFTAR ISI BERKAS ARSIP INAKTIF YANG DIPINDAHKAN', 's' => 'subtitle']], 18);
        $xlsx->addMerge($s2, 'A2:L2');

        self::writeBaMetaRows($xlsx, $s2, $nomorBa, $tglBa, $unit, $tujuan, 'C', 'D', 'L', 3);
        self::writeDaftarIsiTableHeader($xlsx, $s2, 8);
        $r2 = self::writeDaftarIsiBody($xlsx, $s2, 10, $normalized, [
            'formatBerkasCode' => true,
            'emptyText' => 'Belum ada berkas terdaftar dalam Berita Acara ini.',
        ]);

        self::writeCustomSigners($xlsx, $s2, $r2 + 1, $baSigners, [
            'left' => ['A', 'D'],
            'right' => ['I', 'L'],
            'center' => ['E', 'H'],
        ]);

        $xlsx->save($outputPath);
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function writeMetadataBlock(
        SimpleXlsxBuilder $xlsx,
        int $s,
        array $meta,
        string $labelEndCol,
        string $valStartCol,
        string $valEndCol,
        int $startRow
    ): void {
        $pencipta = trim((string) ($meta['arsip_pencipta'] ?? $meta['pencipta'] ?? 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $unit = trim((string) ($meta['nama_unit_kerja'] ?? $meta['unit_pengolah'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $substansi = trim((string) ($meta['arsip_substansi'] ?? $meta['substansi'] ?? 'Administrasi'));
        $alamat = trim((string) ($meta['alamat'] ?? $meta['kop_alamat_baris_1'] ?? $meta['alamat_instansi'] ?? ''));

        $rows = [
            ['Pencipta Arsip (K/L)', $pencipta],
            ['Unit Kerja/Unit Pengolah', $unit],
            ['Substansi', $substansi],
            ['Alamat Pencipta Arsip', $alamat !== '' ? $alamat : '-'],
        ];

        $labelEndIdx = SimpleXlsxBuilder::colIndex($labelEndCol);
        $valStartIdx = SimpleXlsxBuilder::colIndex($valStartCol);

        foreach ($rows as $i => [$label, $val]) {
            $r = $startRow + $i;
            $cells = [1 => ['v' => $label, 's' => 'meta_label']];
            for ($c = 2; $c <= $labelEndIdx; $c++) {
                $cells[$c] = ['v' => '', 's' => 'meta_label'];
            }
            $cells[$valStartIdx] = ['v' => ': ' . $val, 's' => 'meta_value'];
            $xlsx->setRow($s, $r, $cells, 16);
            $xlsx->addMerge($s, "A{$r}:{$labelEndCol}{$r}");
            $xlsx->addMerge($s, "{$valStartCol}{$r}:{$valEndCol}{$r}");
        }
    }

    private static function writeBaMetaRows(
        SimpleXlsxBuilder $xlsx,
        int $s,
        string $nomorBa,
        string $tglBa,
        string $unit,
        string $tujuan,
        string $labelEndCol,
        string $valStartCol,
        string $valEndCol,
        int $startRow
    ): void {
        $rows = [
            ['Nomor Berita Acara', $nomorBa],
            ['Tanggal Pemindahan', $tglBa],
            ['Unit Pengolah', $unit],
            ['Unit Kearsipan Tujuan', $tujuan],
        ];
        $valStartIdx = SimpleXlsxBuilder::colIndex($valStartCol);
        foreach ($rows as $i => [$label, $val]) {
            $r = $startRow + $i;
            $xlsx->setRow($s, $r, [
                1 => ['v' => $label, 's' => 'meta_label'],
                $valStartIdx => ['v' => ': ' . $val, 's' => 'meta_value'],
            ], 16);
            $xlsx->addMerge($s, "A{$r}:{$labelEndCol}{$r}");
            $xlsx->addMerge($s, "{$valStartCol}{$r}:{$valEndCol}{$r}");
        }
    }

    private static function writeDaftarIsiTableHeader(SimpleXlsxBuilder $xlsx, int $s, int $rowHeader): void
    {
        $rowNum = $rowHeader + 1;
        $xlsx->setRow($s, $rowHeader, [
            ['v' => 'NO', 's' => 'header'],
            ['v' => 'NO BERKAS', 's' => 'header'],
            ['v' => 'JUDUL BERKAS', 's' => 'header'],
            ['v' => 'KODE KLASIFIKASI', 's' => 'header'],
            ['v' => '', 's' => 'header'],
            ['v' => 'NO ITEM ARSIP', 's' => 'header'],
            ['v' => 'TANGGAL', 's' => 'header'],
            ['v' => 'URAIAN INFORMASI ARSIP', 's' => 'header'],
            ['v' => 'TAHUN', 's' => 'header'],
            ['v' => 'JUMLAH ARSIP (Lembar)', 's' => 'header'],
            ['v' => 'KETERANGAN', 's' => 'header'],
            ['v' => 'KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP', 's' => 'header'],
        ], 38);
        $xlsx->addMerge($s, "D{$rowHeader}:E{$rowHeader}");

        $numCells = [];
        for ($i = 1; $i <= 12; $i++) {
            $numCells[] = ['v' => "({$i})", 's' => 'header'];
        }
        $xlsx->setRow($s, $rowNum, $numCells, 17);
    }

    /**
     * Buku Registrasi / Daftar Registrasi per Jenis Surat (7 columns, zero color fills, AutoFilter).
     * Matches official Kendari registration book layout:
     *   NO. | TANGGAL TERIMA | NOMOR SURAT | TANGGAL SURAT | ISI RINGKAS | JUMLAH | KET.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, mixed> $meta
     */
    public static function buildBukuRegistrasi(
        array $rows,
        string $jenisLabel,
        array $meta,
        int $tahun,
        string $outputPath,
        ?string $periodeLabel = null,
        bool $landscape = false
    ): void {
        $unitNama = mb_strtoupper(
            trim((string) ($meta['nama_unit_kerja'] ?? '')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari',
            'UTF-8'
        );
        $title1 = 'DAFTAR REGISTRASI ' . mb_strtoupper(trim($jenisLabel), 'UTF-8');
        $title3 = ($periodeLabel !== null && trim($periodeLabel) !== '')
            ? 'TAHUN ' . $tahun . ' (' . trim($periodeLabel) . ')'
            : 'TAHUN ' . $tahun;

        $lastDataRow = max(6, 5 + count($rows));

        $xlsx = new SimpleXlsxBuilder();
        $widths = [7, 16, 30, 16, 52, 10, 20];
        $sheetTitle = trim((string) preg_replace('/^DAFTAR REGISTRASI\s+/i', '', $title1)) ?: 'Registrasi';
        $s = $xlsx->addSheet($sheetTitle, [
            'colWidths' => $widths,
            'landscape' => $landscape,
            'paperSize' => 9,
            'fitToWidth' => 1,
            'fitToHeight' => 0,
            'printTitles' => '$5:$5',
            'autoFilter' => 'A5:G' . $lastDataRow,
        ]);

        $xlsx->setRow($s, 1, [['v' => $title1, 's' => 'title']], 22);
        $xlsx->addMerge($s, 'A1:G1');
        $xlsx->setRow($s, 2, [['v' => $unitNama, 's' => 'title']], 20);
        $xlsx->addMerge($s, 'A2:G2');
        $xlsx->setRow($s, 3, [['v' => $title3, 's' => 'title']], 20);
        $xlsx->addMerge($s, 'A3:G3');
        $xlsx->setRow($s, 4, [], 10);

        $xlsx->setRow($s, 5, [
            ['v' => 'NO.', 's' => 'header'],
            ['v' => 'TANGGAL TERIMA', 's' => 'header'],
            ['v' => 'NOMOR SURAT', 's' => 'header'],
            ['v' => 'TANGGAL SURAT', 's' => 'header'],
            ['v' => 'ISI RINGKAS', 's' => 'header'],
            ['v' => 'JUMLAH', 's' => 'header'],
            ['v' => 'KET.', 's' => 'header'],
        ], 28);

        $fmtShortDate = static function (string $iso): string {
            $iso = trim($iso);
            if ($iso === '' || $iso === '0000-00-00') {
                return '-';
            }
            $ts = strtotime($iso);
            if ($ts === false) {
                return $iso;
            }
            return date('j-M-Y', $ts);
        };

        if ($rows === []) {
            $xlsx->setRow($s, 6, self::blankBorderedRow(7, 'data_italic_center', 'Tidak ada data surat pada periode ini.'), 24);
            $xlsx->addMerge($s, 'A6:G6');
        } else {
            $rIdx = 6;
            foreach ($rows as $i => $row) {
                $no = isset($row['no']) ? (int) $row['no'] : ($i + 1);
                $tglTerima = $fmtShortDate((string) ($row['tgl_terima'] ?? ''));
                $nomor = (string) ($row['nomor_surat'] ?? '-');
                $tglSurat = $fmtShortDate((string) ($row['tgl_surat'] ?? ''));
                $isi = (string) ($row['isi_ringkas'] ?? '-');
                $jumlah = array_key_exists('jumlah', $row) && $row['jumlah'] !== null ? (int) $row['jumlah'] : null;
                $ket = (string) ($row['ket'] ?? '');

                $height = self::estimateRowHeight([
                    [$nomor, $widths[2]],
                    [$isi, $widths[4]],
                    [$ket, $widths[6]],
                ], 20.0, 13.5);

                $xlsx->setRow($s, $rIdx, [
                    ['v' => $no, 's' => 'data_num', 't' => 'n'],
                    ['v' => $tglTerima, 's' => 'data_center'],
                    ['v' => $nomor, 's' => 'data'],
                    ['v' => $tglSurat, 's' => 'data_center'],
                    ['v' => $isi, 's' => 'data'],
                    $jumlah !== null ? ['v' => $jumlah, 's' => 'data_num', 't' => 'n'] : ['v' => '', 's' => 'data_center'],
                    ['v' => $ket, 's' => 'data'],
                ], $height);
                $rIdx++;
            }
        }

        $xlsx->save($outputPath);
    }

    /**
     * @param array<int|string, mixed> $groups
     * @param array{formatBerkasCode?: bool, emptyText?: string} $options
     * @return int Next available row index
     */
    private static function writeDaftarIsiBody(
        SimpleXlsxBuilder $xlsx,
        int $s,
        int $startRow,
        array $groups,
        array $options = []
    ): int {
        $formatBerkasCode = !empty($options['formatBerkasCode']);
        $emptyText = trim((string) ($options['emptyText'] ?? 'Belum ada berkas arsip untuk filter yang dipilih.'));
        if ($emptyText === '') {
            $emptyText = 'Belum ada berkas arsip untuk filter yang dipilih.';
        }
        $normalized = self::normalizeGroups($groups);
        $row = $startRow;
        $seq = 1;

        if ($normalized === []) {
            $xlsx->setRow($s, $row, self::blankBorderedRow(12, 'data_italic_center', $emptyText), 24);
            $xlsx->addMerge($s, "A{$row}:L{$row}");
            return $row + 1;
        }

        foreach ($normalized as $grp) {
            $groupCells = [
                ['v' => $grp['kode'], 's' => 'group_center'],
                ['v' => '', 's' => 'group_center'],
                ['v' => $grp['label'], 's' => 'group'],
            ];
            for ($c = 4; $c <= 12; $c++) {
                $groupCells[] = ['v' => '', 's' => 'group'];
            }
            $xlsx->setRow($s, $row, $groupCells, 20);
            $xlsx->addMerge($s, "A{$row}:B{$row}");
            $xlsx->addMerge($s, "C{$row}:L{$row}");
            $row++;

            foreach ($grp['berkas'] as $b) {
                $berkasNo = $seq++;
                $noBerkas = (int) ($b['no_berkas'] ?? 0);
                $noBerkasCell = $formatBerkasCode
                    ? ['v' => ($b['grup_primer'] ?? $grp['kode']) . ' #' . ($b['no_berkas'] ?? ''), 's' => 'data_center']
                    : ['v' => $noBerkas, 's' => 'data_num', 't' => 'n'];
                $judul = trim((string) ($b['judul_berkas'] ?? '')) ?: '-';
                $kodeKlas = (string) ($b['kode_klasifikasi'] ?? '-');
                $namaKlas = trim((string) ($b['nama_klasifikasi'] ?? '')) ?: '-';
                $items = is_array($b['items'] ?? null) ? array_values($b['items']) : [];

                if ($items === []) {
                    $emptyCells = [
                        ['v' => $berkasNo, 's' => 'data_num', 't' => 'n'],
                        $noBerkasCell,
                        ['v' => $judul, 's' => 'data'],
                        ['v' => $kodeKlas, 's' => 'data_center'],
                        ['v' => $namaKlas, 's' => 'data'],
                        ['v' => 'Belum ada item dokumen di dalam berkas.', 's' => 'data_italic_center'],
                    ];
                    for ($c = 7; $c <= 12; $c++) {
                        $emptyCells[] = ['v' => '', 's' => 'data_italic_center'];
                    }
                    $height = self::estimateRowHeight([[$judul, 26], [$namaKlas, 22]], 22.0);
                    $xlsx->setRow($s, $row, $emptyCells, $height);
                    $xlsx->addMerge($s, "F{$row}:L{$row}");
                    $row++;
                    continue;
                }

                $firstRow = $row;
                $itemCount = count($items);
                $minParentHeight = self::estimateRowHeight([[$judul, 26], [$namaKlas, 22]], 19.0);
                $perItemMin = $itemCount > 1 ? max(18.0, $minParentHeight / $itemCount) : $minParentHeight;

                foreach ($items as $iPos => $it) {
                    $tglRaw = trim((string) ($it['tgl_surat'] ?? ''));
                    $tglIndo = DateHelper::formatIndo($tglRaw !== '' ? $tglRaw : null);
                    $tahunStr = substr($tglRaw, 0, 4);
                    $tahunVal = (ctype_digit($tahunStr) && strlen($tahunStr) === 4) ? (int) $tahunStr : '-';
                    $uraianRaw = (string) ($it['uraian_informasi'] ?? '');
                    $uraian = trim($uraianRaw) !== '' ? $uraianRaw : ((string) ($it['judul'] ?? '-'));
                    $lembar = max(1, (int) ($it['jumlah_lembar'] ?? 1));
                    $media = trim((string) ($it['media_arsip'] ?? '')) ?: 'Tekstual';
                    $skkaad = trim((string) ($it['skkaad'] ?? '')) ?: 'Biasa';

                    $height = self::estimateRowHeight([
                        [$uraian, 44],
                        [$iPos === 0 && $itemCount === 1 ? $judul : '', 26],
                    ], $perItemMin);

                    $rowCells = $iPos === 0
                        ? [
                            ['v' => $berkasNo, 's' => 'data_num', 't' => 'n'],
                            $noBerkasCell,
                            ['v' => $judul, 's' => 'data'],
                            ['v' => $kodeKlas, 's' => 'data_center'],
                            ['v' => $namaKlas, 's' => 'data'],
                        ]
                        : [
                            ['v' => '', 's' => 'data_center'],
                            ['v' => '', 's' => 'data_center'],
                            ['v' => '', 's' => 'data'],
                            ['v' => '', 's' => 'data_center'],
                            ['v' => '', 's' => 'data'],
                        ];

                    $rowCells[] = ['v' => (int) ($it['no_item_arsip'] ?? ($iPos + 1)), 's' => 'data_num', 't' => 'n'];
                    $rowCells[] = ['v' => $tglIndo, 's' => 'data_center'];
                    $rowCells[] = ['v' => $uraian, 's' => 'data'];
                    $rowCells[] = is_int($tahunVal)
                        ? ['v' => $tahunVal, 's' => 'data_num', 't' => 'n']
                        : ['v' => '-', 's' => 'data_center'];
                    $rowCells[] = ['v' => $lembar, 's' => 'data_num', 't' => 'n'];
                    $rowCells[] = ['v' => $media, 's' => 'data_center'];
                    $rowCells[] = ['v' => $skkaad, 's' => 'data_center'];

                    $xlsx->setRow($s, $row, $rowCells, $height);
                    $row++;
                }

                if ($itemCount > 1) {
                    $lastRow = $firstRow + $itemCount - 1;
                    foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
                        $xlsx->addMerge($s, "{$col}{$firstRow}:{$col}{$lastRow}");
                    }
                }
            }
        }

        return $row;
    }

    /**
     * Write official 3-signer block (Menyetujui, Nama Petugas Arsip, Mengetahui).
     *
     * @param array<string, mixed> $signers
     * @param array<string, mixed> $meta
     * @param array{left: array{0: string, 1: string}, right: array{0: string, 1: string}, center: array{0: string, 1: string}} $spans
     */
    private static function writeThreeSigners(
        SimpleXlsxBuilder $xlsx,
        int $s,
        int $startRow,
        array $signers,
        array $meta,
        array $spans
    ): void {
        $unit = trim((string) ($meta['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $s1 = is_array($signers['menyetujui'] ?? null) ? $signers['menyetujui'] : [];
        $s2 = is_array($signers['petugas'] ?? null) ? $signers['petugas'] : [];
        $s3 = is_array($signers['mengetahui'] ?? null) ? $signers['mengetahui'] : [];

        self::writeCustomSigners($xlsx, $s, $startRow, [
            'left' => [
                'heading' => 'Menyetujui,',
                'jabatan' => trim((string) ($s1['jabatan'] ?? '')) ?: 'Kepala Subbagian Umum',
                'nama' => trim((string) ($s1['nama'] ?? '')) ?: '................................',
                'pangkat' => trim((string) ($s1['pangkat'] ?? '')),
                'nip' => trim((string) ($s1['nip'] ?? '')),
            ],
            'right' => [
                'heading' => 'Nama Petugas Arsip,',
                'jabatan' => trim((string) ($s2['jabatan'] ?? '')) ?: 'Pengelola Arsip',
                'nama' => trim((string) ($s2['nama'] ?? '')) ?: '................................',
                'pangkat' => trim((string) ($s2['pangkat'] ?? '')),
                'nip' => trim((string) ($s2['nip'] ?? '')),
            ],
            'center' => [
                'heading' => 'Mengetahui,',
                'jabatan' => trim((string) ($s3['jabatan'] ?? '')) ?: ('Kepala ' . $unit),
                'nama' => trim((string) ($s3['nama'] ?? '')) ?: '................................',
                'pangkat' => trim((string) ($s3['pangkat'] ?? '')),
                'nip' => trim((string) ($s3['nip'] ?? '')),
            ],
        ], $spans);
    }

    /**
     * @param array{left: array<string, string>, right: array<string, string>, center: array<string, string>} $blocks
     * @param array{left: array{0: string, 1: string}, right: array{0: string, 1: string}, center: array{0: string, 1: string}} $spans
     */
    private static function writeCustomSigners(
        SimpleXlsxBuilder $xlsx,
        int $s,
        int $startRow,
        array $blocks,
        array $spans
    ): void {
        [$l1, $l2] = $spans['left'];
        [$r1, $r2] = $spans['right'];
        [$c1, $c2] = $spans['center'];
        $lIdx = SimpleXlsxBuilder::colIndex($l1);
        $rIdx = SimpleXlsxBuilder::colIndex($r1);
        $cIdx = SimpleXlsxBuilder::colIndex($c1);

        $left = $blocks['left'];
        $right = $blocks['right'];
        $center = $blocks['center'];

        $xlsx->setRow($s, $startRow, [
            $lIdx => ['v' => $left['heading'], 's' => 'signer'],
            $rIdx => ['v' => $right['heading'], 's' => 'signer'],
        ], 16);
        $xlsx->addMerge($s, "{$l1}{$startRow}:{$l2}{$startRow}");
        $xlsx->addMerge($s, "{$r1}{$startRow}:{$r2}{$startRow}");

        $rowJab = $startRow + 1;
        $xlsx->setRow($s, $rowJab, [
            $lIdx => ['v' => $left['jabatan'], 's' => 'signer'],
            $rIdx => ['v' => $right['jabatan'], 's' => 'signer'],
        ], 16);
        $xlsx->addMerge($s, "{$l1}{$rowJab}:{$l2}{$rowJab}");
        $xlsx->addMerge($s, "{$r1}{$rowJab}:{$r2}{$rowJab}");

        // Blank signature space
        $xlsx->setRow($s, $startRow + 2, [], 18);
        $xlsx->setRow($s, $startRow + 3, [], 18);
        $xlsx->setRow($s, $startRow + 4, [], 18);

        $rowNama = $startRow + 5;
        $xlsx->setRow($s, $rowNama, [
            $lIdx => ['v' => $left['nama'], 's' => 'signer_underline'],
            $rIdx => ['v' => $right['nama'], 's' => 'signer_underline'],
        ], 16);
        $xlsx->addMerge($s, "{$l1}{$rowNama}:{$l2}{$rowNama}");
        $xlsx->addMerge($s, "{$r1}{$rowNama}:{$r2}{$rowNama}");

        $rowSub = $startRow + 6;
        $leftSub = self::formatSignerSubtitle($left['pangkat'] ?? '', $left['nip'] ?? '');
        $rightSub = self::formatSignerSubtitle($right['pangkat'] ?? '', $right['nip'] ?? '');
        $rowSubHeight = (str_contains($leftSub, "\n") || str_contains($rightSub, "\n")) ? 30.0 : 16.0;
        $xlsx->setRow($s, $rowSub, [
            $lIdx => ['v' => $leftSub, 's' => 'signer'],
            $rIdx => ['v' => $rightSub, 's' => 'signer'],
        ], $rowSubHeight);
        $xlsx->addMerge($s, "{$l1}{$rowSub}:{$l2}{$rowSub}");
        $xlsx->addMerge($s, "{$r1}{$rowSub}:{$r2}{$rowSub}");

        // Bottom centered signer: Mengetahui
        $cRow = $startRow + 8;
        $xlsx->setRow($s, $cRow, [$cIdx => ['v' => $center['heading'], 's' => 'signer']], 16);
        $xlsx->addMerge($s, "{$c1}{$cRow}:{$c2}{$cRow}");

        $cRowJab = $cRow + 1;
        $xlsx->setRow($s, $cRowJab, [$cIdx => ['v' => $center['jabatan'], 's' => 'signer']], 16);
        $xlsx->addMerge($s, "{$c1}{$cRowJab}:{$c2}{$cRowJab}");

        $xlsx->setRow($s, $cRow + 2, [], 18);
        $xlsx->setRow($s, $cRow + 3, [], 18);
        $xlsx->setRow($s, $cRow + 4, [], 18);

        $cRowNama = $cRow + 5;
        $xlsx->setRow($s, $cRowNama, [$cIdx => ['v' => $center['nama'], 's' => 'signer_underline']], 16);
        $xlsx->addMerge($s, "{$c1}{$cRowNama}:{$c2}{$cRowNama}");

        $cRowSub = $cRow + 6;
        $centerSub = self::formatSignerSubtitle($center['pangkat'] ?? '', $center['nip'] ?? '');
        $cRowSubHeight = str_contains($centerSub, "\n") ? 30.0 : 16.0;
        $xlsx->setRow($s, $cRowSub, [$cIdx => ['v' => $centerSub, 's' => 'signer']], $cRowSubHeight);
        $xlsx->addMerge($s, "{$c1}{$cRowSub}:{$c2}{$cRowSub}");
    }

    private static function formatSignerSubtitle(string $pangkat, string $nip): string
    {
        $parts = [];
        $p = trim($pangkat);
        if ($p !== '' && $p !== '-') {
            $parts[] = $p;
        }
        $n = trim($nip);
        if ($n !== '' && $n !== '-') {
            $parts[] = str_starts_with(strtoupper($n), 'NIP') ? $n : 'NIP. ' . $n;
        }
        return implode("\n", $parts);
    }

    /**
     * Accept flexible group shapes:
     * - list of ['kode' => ..., 'label' => ..., 'berkas' => [...]]
     * - associative map ['PR' => ['label' => ..., 'berkas' => [...]]] or ['PR' => [berkasRow, ...]]
     *
     * @param array<int|string, mixed> $groups
     * @return array<int, array{kode: string, label: string, berkas: array<int, array<string, mixed>>}>
     */
    private static function normalizeGroups(array $groups): array
    {
        if ($groups === []) {
            return [];
        }

        $out = [];
        if (array_is_list($groups)) {
            foreach ($groups as $g) {
                if (!is_array($g)) {
                    continue;
                }
                $kode = strtoupper(trim((string) ($g['kode'] ?? $g['grup_primer'] ?? '')));
                $berkas = is_array($g['berkas'] ?? null) ? array_values($g['berkas']) : [];
                if ($berkas === []) {
                    continue;
                }
                if ($kode === '') {
                    $kode = ArsipBerkasModel::extractGrupPrimer((string) ($berkas[0]['kode_klasifikasi'] ?? ''));
                }
                $label = trim((string) ($g['label'] ?? (ArsipBerkasModel::OFFICIAL_GROUP_ORDER[$kode] ?? $kode)));
                $out[] = ['kode' => $kode, 'label' => $label, 'berkas' => $berkas];
            }
            return $out;
        }

        foreach ($groups as $key => $val) {
            if (!is_array($val)) {
                continue;
            }
            $kode = strtoupper(trim((string) $key));
            if (isset($val['berkas']) && is_array($val['berkas'])) {
                $berkas = array_values($val['berkas']);
                $label = trim((string) ($val['label'] ?? (ArsipBerkasModel::OFFICIAL_GROUP_ORDER[$kode] ?? $kode)));
            } else {
                $berkas = array_values($val);
                $label = ArsipBerkasModel::OFFICIAL_GROUP_ORDER[$kode] ?? $kode;
            }
            if ($berkas !== []) {
                $out[] = ['kode' => $kode, 'label' => $label, 'berkas' => $berkas];
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $berkas
     */
    private static function formatKurunWaktu(array $berkas): string
    {
        if (isset($berkas['kurun_waktu_label']) && trim((string) $berkas['kurun_waktu_label']) !== '') {
            return (string) $berkas['kurun_waktu_label'];
        }
        $awal = (int) ($berkas['kurun_waktu_awal'] ?? ($berkas['tahun_berkas'] ?? 0));
        $akhir = (int) ($berkas['kurun_waktu_akhir'] ?? $awal);
        if ($awal <= 0 && $akhir <= 0) {
            return '-';
        }
        if ($awal <= 0) {
            return (string) $akhir;
        }
        if ($akhir <= 0 || $awal === $akhir) {
            return (string) $awal;
        }
        return $awal < $akhir ? "{$awal}–{$akhir}" : "{$akhir}–{$awal}";
    }

    /**
     * @return array<int, array{v: string, s: string}>
     */
    private static function blankBorderedRow(int $colCount, string $style, string $firstText): array
    {
        $cells = [['v' => $firstText, 's' => $style]];
        for ($i = 2; $i <= $colCount; $i++) {
            $cells[] = ['v' => '', 's' => $style];
        }
        return $cells;
    }

    /**
     * Estimate Excel row height (pt) for wrapped text across columns.
     *
     * @param array<int, array{0: string, 1: float|int}> $textWidthPairs
     */
    private static function estimateRowHeight(array $textWidthPairs, float $minHeight = 18.0, float $lineHeight = 13.5): float
    {
        $maxLines = 1;
        foreach ($textWidthPairs as [$text, $colWidth]) {
            $clean = SimpleXlsxBuilder::sanitizeText((string) $text);
            if ($clean === '') {
                continue;
            }
            $charsPerLine = max(8, (int) floor(((float) $colWidth) * 1.05));
            $lines = 0;
            foreach (explode("\n", $clean) as $part) {
                $len = mb_strlen($part, 'UTF-8');
                $lines += max(1, (int) ceil($len / $charsPerLine));
            }
            if ($lines > $maxLines) {
                $maxLines = $lines;
            }
        }
        return max($minHeight, ($maxLines * $lineHeight) + 5.0);
    }
}
