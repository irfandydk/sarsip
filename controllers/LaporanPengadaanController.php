<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/helpers/PengadaanTextRuns.php',
    '/models/AppSettingModel.php',
    '/models/PejabatModel.php',
    '/models/PengadaanRekananModel.php',
    '/services/PengadaanCalculationService.php',
    '/services/PengadaanPenomoranService.php',
    '/services/PengadaanKategoriService.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class LaporanPengadaanController extends Controller
{
    /**
     * Sanitasi sel Excel untuk mencegah formula injection (CWE-1236) dan bidi spoofing.
     * - Menghapus karakter Unicode tak terlihat / bidi.
     * - Menetralkan awalan '=', '+', '-', '@', "\t", "\r" (termasuk setelah spasi) dengan prefix '.
     * - Meng-escape karakter HTML.
     */
    public static function sanitizeExcelCell(mixed $val): string
    {
        if ($val === null || $val === '') {
            return '-';
        }
        $clean = PengadaanTextRuns::stripInvisible((string) $val);
        // K4-L03: normalisasi NBSP & fullwidth equals agar tidak lolos filter formula injection.
        $clean = str_replace(["\xC2\xA0", '＝'], [' ', '='], $clean);
        $trimmed = trim($clean);
        if ($trimmed === '') {
            return '-';
        }
        $escaped = htmlspecialchars($trimmed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (preg_match('/^[\t\r]/', $clean) === 1 || preg_match('/^[=+\-@\t\r]/', $trimmed) === 1) {
            return "'" . $escaped;
        }
        return $escaped;
    }

    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $data = $this->loadRegisterData();
        $settings = $data['settings'];

        $this->render('pengadaan/laporan', array_merge($data, [
            'pageTitle' => 'Buku Register Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Buku Register Pengadaan',
            'breadcrumb' => 'Laporan / Buku Register Pengadaan',
        ]), 'app');
    }

    public function cetak(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $data = $this->loadRegisterData();
        $settings = $data['settings'];
        $kpa = (new PejabatModel(Database::pdo()))->findActiveByPeran('Kuasa Pengguna Anggaran');

        $this->render('pengadaan/laporan_cetak', array_merge($data, [
            'pageTitle' => 'Cetak Buku Register Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'orientation' => 'landscape',
            'printedAt' => date('Y-m-d'),
            'kpa' => $kpa,
        ]), 'print');
    }

    public function exportExcel(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $data = $this->loadRegisterData();
        $settings = $data['settings'];
        $rows = $data['rows'];
        $filters = $data['filters'];
        $summary = $data['summary'];

        $periodeStr = $filters['tahun'] !== '' ? 'Tahun_' . $filters['tahun'] : 'Semua_Tahun';
        $rawSatker = (string) ($settings['nama_unit_kerja'] ?? $settings['nama_instansi'] ?? 'Satker');
        $cleanSatker = trim((string) preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $rawSatker), '_');
        if ($cleanSatker === '') {
            $cleanSatker = 'Satker';
        }
        $filename = "Buku_Register_Pengadaan_{$cleanSatker}_{$periodeStr}_" . date('Ymd_His') . '.xlsx';

        $xlsxPath = SARSIP_ROOT . '/services/SimpleXlsxBuilder.php';
        if (!class_exists('SimpleXlsxBuilder') && is_file($xlsxPath)) {
            require_once $xlsxPath;
        }
        $xlsx = new SimpleXlsxBuilder();
        $sheet = $xlsx->addSheet('Register Pengadaan', [
            'colWidths' => [5, 22, 13, 36, 16, 15, 18, 28, 19, 22, 24, 21, 8, 13, 13, 13, 8, 22, 22, 12, 11],
            'landscape' => true,
            'fitToWidth' => 1,
            'printTitles' => '6:7',
        ]);

        $cleanText = static function (mixed $val): string {
            $raw = PengadaanTextRuns::stripInvisible((string) ($val ?? ''));
            $raw = str_replace(["\xC2\xA0", '＝'], [' ', '='], $raw);
            return trim($raw) !== '' ? trim($raw) : '-';
        };

        $title1 = mb_strtoupper($cleanText($settings['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'UTF-8');
        $title2 = mb_strtoupper($cleanText($settings['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'), 'UTF-8');
        $periodeLabel = $filters['tahun'] !== '' ? 'Tahun Anggaran ' . $filters['tahun'] : 'Seluruh Tahun Anggaran';

        $xlsx->setRow($sheet, 1, [['v' => $title1, 's' => 'title']], 20);
        $xlsx->addMerge($sheet, 'A1:U1');
        $xlsx->setRow($sheet, 2, [['v' => $title2, 's' => 'title']], 18);
        $xlsx->addMerge($sheet, 'A2:U2');
        $xlsx->setRow($sheet, 3, [['v' => 'BUKU REGISTER KONTRAK PENGADAAN BARANG/JASA', 's' => 'title']], 20);
        $xlsx->addMerge($sheet, 'A3:U3');
        $xlsx->setRow($sheet, 4, [['v' => 'Periode: ' . $periodeLabel . ' • Tanggal Cetak: ' . date('d/m/Y H:i:s') . ' WITA', 's' => 'subtitle']], 16);
        $xlsx->addMerge($sheet, 'A4:U4');

        $xlsx->setRow($sheet, 6, [
            1 => ['v' => 'NO', 's' => 'header'],
            2 => ['v' => 'KONTRAK / SPK / PERJANJIAN', 's' => 'header'],
            3 => ['v' => '', 's' => 'header'],
            4 => ['v' => 'NAMA PAKET PEKERJAAN', 's' => 'header'],
            5 => ['v' => 'NILAI PEKERJAAN (RP)', 's' => 'header'],
            6 => ['v' => '', 's' => 'header'],
            7 => ['v' => '', 's' => 'header'],
            8 => ['v' => 'PENYEDIA / REKANAN', 's' => 'header'],
            9 => ['v' => '', 's' => 'header'],
            10 => ['v' => '', 's' => 'header'],
            11 => ['v' => 'PEJABAT PEMBUAT KOMITMEN', 's' => 'header'],
            12 => ['v' => '', 's' => 'header'],
            13 => ['v' => 'JANGKA WAKTU', 's' => 'header'],
            14 => ['v' => '', 's' => 'header'],
            15 => ['v' => '', 's' => 'header'],
            16 => ['v' => 'METODE BAYAR', 's' => 'header'],
            17 => ['v' => '', 's' => 'header'],
            18 => ['v' => 'SERAH TERIMA & PEMBAYARAN', 's' => 'header'],
            19 => ['v' => '', 's' => 'header'],
            20 => ['v' => 'STATUS DOKUMEN', 's' => 'header'],
            21 => ['v' => '', 's' => 'header'],
        ], 20);
        foreach (['A6:A7', 'B6:C6', 'D6:D7', 'E6:G6', 'H6:J6', 'K6:L6', 'M6:O6', 'P6:Q6', 'R6:S6', 'T6:U6'] as $rng) {
            $xlsx->addMerge($sheet, $rng);
        }
        $xlsx->setRow($sheet, 7, [
            1 => ['v' => '', 's' => 'header'],
            2 => ['v' => 'NOMOR', 's' => 'header'],
            3 => ['v' => 'TANGGAL', 's' => 'header'],
            4 => ['v' => '', 's' => 'header'],
            5 => ['v' => 'DPP (RP)', 's' => 'header'],
            6 => ['v' => 'PPN', 's' => 'header'],
            7 => ['v' => 'TOTAL NILAI', 's' => 'header'],
            8 => ['v' => 'NAMA PERUSAHAAN', 's' => 'header'],
            9 => ['v' => 'NPWP', 's' => 'header'],
            10 => ['v' => 'DIREKTUR', 's' => 'header'],
            11 => ['v' => 'NAMA PPK', 's' => 'header'],
            12 => ['v' => 'NIP', 's' => 'header'],
            13 => ['v' => 'HARI', 's' => 'header'],
            14 => ['v' => 'MULAI', 's' => 'header'],
            15 => ['v' => 'SELESAI', 's' => 'header'],
            16 => ['v' => 'CARA', 's' => 'header'],
            17 => ['v' => 'TAHAP', 's' => 'header'],
            18 => ['v' => 'NO. BAST', 's' => 'header'],
            19 => ['v' => 'NO. BAP', 's' => 'header'],
            20 => ['v' => 'BERNOMOR', 's' => 'header'],
            21 => ['v' => 'PDF SAH', 's' => 'header'],
        ], 20);

        $rIdx = 8;
        if ($rows === []) {
            $xlsx->setRow($sheet, $rIdx, [
                1 => ['v' => 'Tidak ada data kontrak pengadaan sesuai filter terpilih.', 's' => 'data_italic_center'],
            ], 20);
            $xlsx->addMerge($sheet, "A{$rIdx}:U{$rIdx}");
        } else {
            foreach ($rows as $i => $r) {
                $caraLabel = (($r['cara_pembayaran'] ?? 'sekaligus') === 'termin') ? 'Termin' : 'Sekaligus';
                $jmlTahap = (($r['cara_pembayaran'] ?? 'sekaligus') === 'termin') ? max(1, (int) ($r['jumlah_termin'] ?? 1)) : 1;
                $xlsx->setRow($sheet, $rIdx, [
                    ['v' => $i + 1, 's' => 'data_center', 't' => 'n'],
                    ['v' => $cleanText($r['nomor_kontrak'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => $cleanText($r['tanggal_kontrak'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => $cleanText($r['nama_pekerjaan'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => round((float) $r['calc_dpp']), 's' => 'data_num', 't' => 'n'],
                    ['v' => round((float) $r['calc_ppn']), 's' => 'data_num', 't' => 'n'],
                    ['v' => round((float) $r['nilai_kontrak']), 's' => 'data_num', 't' => 'n'],
                    ['v' => $cleanText($r['nama_perusahaan'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => $cleanText($r['npwp'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => $cleanText($r['nama_direktur'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => $cleanText($r['nama_ppk'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => $cleanText($r['nip_ppk'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => (int) ($r['waktu_pelaksanaan'] ?? 0), 's' => 'data_center', 't' => 'n'],
                    ['v' => $cleanText($r['tgl_mulai'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => $cleanText($r['tgl_selesai'] ?? ''), 's' => 'data_center', 't' => 's'],
                    ['v' => $caraLabel, 's' => 'data_center', 't' => 's'],
                    ['v' => $jmlTahap, 's' => 'data_center', 't' => 'n'],
                    ['v' => $cleanText($r['no_bast'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => $cleanText($r['no_bap'] ?? ''), 's' => 'data', 't' => 's'],
                    ['v' => ((int) $r['total_bernomor']) . ' / ' . ((int) $r['target_dok']), 's' => 'data_center', 't' => 's'],
                    ['v' => ((int) $r['total_pdf'] > 0) ? ((int) $r['total_pdf'] . ' berkas') : '-', 's' => 'data_center', 't' => 's'],
                ]);
                $rIdx++;
            }
            $xlsx->setRow($sheet, $rIdx, [
                1 => ['v' => 'TOTAL KESELURUHAN (' . ((int) $summary['total_paket']) . ' PAKET)', 's' => 'data_bold'],
                2 => ['v' => '', 's' => 'data_bold'],
                3 => ['v' => '', 's' => 'data_bold'],
                4 => ['v' => '', 's' => 'data_bold'],
                5 => ['v' => round((float) $summary['total_dpp']), 's' => 'data_num', 't' => 'n'],
                6 => ['v' => round((float) $summary['total_ppn']), 's' => 'data_num', 't' => 'n'],
                7 => ['v' => round((float) $summary['total_nilai']), 's' => 'data_num', 't' => 'n'],
            ], 20);
            $xlsx->addMerge($sheet, "A{$rIdx}:D{$rIdx}");
        }

        $xlsx->streamDownload($filename);
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadRegisterData(): array
    {
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? (string) $resolvedYear : '';
        $ppkId = max(0, (int) ($_GET['ppk_id'] ?? 0));
        $rekananId = max(0, (int) ($_GET['rekanan_id'] ?? 0));
        $caraBayar = strtolower(trim((string) ($_GET['cara_bayar'] ?? 'semua')));
        if (!in_array($caraBayar, ['semua', 'sekaligus', 'termin'], true)) {
            $caraBayar = 'semua';
        }
        $status = strtolower(trim((string) ($_GET['status'] ?? 'semua')));
        if (!in_array($status, ['semua', 'lengkap', 'berjalan', 'ada_pdf'], true)) {
            $status = 'semua';
        }
        $kategori = strtolower(trim((string) ($_GET['kategori'] ?? 'semua')));
        if ($kategori !== 'semua' && !isset(PengadaanKategoriService::KATEGORI[$kategori])) {
            $kategori = 'semua';
        }
        $bentuk = strtoupper(trim((string) ($_GET['bentuk'] ?? 'semua')));
        if (!in_array($bentuk, ['SPK', 'PERJ', 'KWT', 'SP'], true)) {
            $bentuk = 'semua';
        }
        $searchQ = trim(PengadaanTextRuns::stripInvisible((string) ($_GET['q'] ?? '')));

        $tahunList = $pdo->query(
            'SELECT DISTINCT YEAR(tanggal_kontrak) AS thn
             FROM pengadaan_kontrak
             WHERE deleted_at IS NULL AND tanggal_kontrak IS NOT NULL AND YEAR(tanggal_kontrak) > 0
             ORDER BY thn DESC'
        )->fetchAll(PDO::FETCH_COLUMN);

        $ppkOptions = (new PejabatModel($pdo))->findPpkCandidates();
        $rekananOptions = (new PengadaanRekananModel($pdo))->all();

        $where = ['k.deleted_at IS NULL'];
        $params = [];

        if ($tahun !== '') {
            $yr = (int) $tahun;
            $where[] = 'k.tanggal_kontrak >= ? AND k.tanggal_kontrak <= ?';
            $params[] = sprintf('%04d-01-01', $yr);
            $params[] = sprintf('%04d-12-31', $yr);
        }
        if ($ppkId > 0) {
            $where[] = 'k.id_ppk = ?';
            $params[] = $ppkId;
        }
        if ($rekananId > 0) {
            $where[] = 'k.id_rekanan = ?';
            $params[] = $rekananId;
        }
        if ($caraBayar === 'sekaligus' || $caraBayar === 'termin') {
            $where[] = 'k.cara_pembayaran = ?';
            $params[] = $caraBayar;
        }
        if ($kategori !== 'semua') {
            $where[] = 'k.kategori_pengadaan = ?';
            $params[] = $kategori;
        }
        if ($bentuk !== 'semua') {
            $where[] = 'k.bentuk_kontrak = ?';
            $params[] = $bentuk;
        }
        if ($searchQ !== '') {
            $like = '%' . $searchQ . '%';
            $where[] = '(k.nama_pekerjaan LIKE ? OR k.nomor_kontrak LIKE ? OR r.nama_perusahaan LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql = 'SELECT k.*,
                       r.nama_perusahaan, r.nama_direktur, r.npwp, r.email AS email_perusahaan, r.no_hp AS no_hp_perusahaan,
                       COALESCE(NULLIF(pg.nama_lengkap, \'\'), p.nama_lengkap) AS nama_ppk,
                       COALESCE(NULLIF(pg.nip, \'\'), p.nip) AS nip_ppk,
                       COALESCE(dok_stat.total_bernomor, 0) AS total_bernomor,
                       COALESCE(dok_stat.total_pdf, 0) AS total_pdf,
                       spmk.nomor_dokumen AS no_spmk,
                       spmk.tanggal_dokumen AS tgl_spmk,
                       bast.nomor_dokumen AS no_bast,
                       bast.tanggal_dokumen AS tgl_bast,
                       bap.nomor_dokumen AS no_bap,
                       bap.tanggal_dokumen AS tgl_bap
                FROM pengadaan_kontrak k
                LEFT JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
                LEFT JOIN pejabat p ON p.id_pejabat = k.id_ppk
                LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
                LEFT JOIN (
                    SELECT id_kontrak,
                           SUM(CASE WHEN ' . PengadaanPenomoranService::SQL_BERNOMOR . ' THEN 1 ELSE 0 END) AS total_bernomor,
                           SUM(CASE WHEN file_pdf IS NOT NULL AND TRIM(file_pdf) <> \'\' THEN 1 ELSE 0 END) AS total_pdf
                    FROM pengadaan_dokumen
                    GROUP BY id_kontrak
                ) dok_stat ON dok_stat.id_kontrak = k.id_kontrak
                LEFT JOIN (
                    SELECT d.id_kontrak, d.nomor_dokumen, d.tanggal_dokumen
                    FROM pengadaan_dokumen d
                    INNER JOIN (
                        SELECT id_kontrak, COALESCE(termin_ke, 0) AS term_key, MAX(id_dokumen) AS max_id
                        FROM pengadaan_dokumen
                        WHERE kode_dokumen = \'SPMK\'
                        GROUP BY id_kontrak, COALESCE(termin_ke, 0)
                    ) x ON x.max_id = d.id_dokumen
                    INNER JOIN (
                        SELECT id_kontrak, MAX(COALESCE(termin_ke, 0)) AS max_termin
                        FROM pengadaan_dokumen
                        WHERE kode_dokumen = \'SPMK\'
                        GROUP BY id_kontrak
                    ) t ON t.id_kontrak = x.id_kontrak AND t.max_termin = x.term_key
                ) spmk ON spmk.id_kontrak = k.id_kontrak
                LEFT JOIN (
                    SELECT d.id_kontrak, d.nomor_dokumen, d.tanggal_dokumen
                    FROM pengadaan_dokumen d
                    INNER JOIN (
                        SELECT id_kontrak, COALESCE(termin_ke, 0) AS term_key, MAX(id_dokumen) AS max_id
                        FROM pengadaan_dokumen
                        WHERE kode_dokumen = \'BAST\' OR kode_dokumen LIKE \'BAST\\_%\'
                        GROUP BY id_kontrak, COALESCE(termin_ke, 0)
                    ) x ON x.max_id = d.id_dokumen
                    INNER JOIN (
                        SELECT id_kontrak, MAX(COALESCE(termin_ke, 0)) AS max_termin
                        FROM pengadaan_dokumen
                        WHERE kode_dokumen = \'BAST\' OR kode_dokumen LIKE \'BAST\\_%\'
                        GROUP BY id_kontrak
                    ) t ON t.id_kontrak = x.id_kontrak AND t.max_termin = x.term_key
                ) bast ON bast.id_kontrak = k.id_kontrak
                LEFT JOIN (
                    SELECT d.id_kontrak, d.nomor_dokumen, d.tanggal_dokumen
                    FROM pengadaan_dokumen d
                    INNER JOIN (
                        SELECT id_kontrak, COALESCE(termin_ke, 0) AS term_key, MAX(id_dokumen) AS max_id
                        FROM pengadaan_dokumen
                        WHERE kode_dokumen = \'BAP\' OR kode_dokumen LIKE \'BAP\\_%\'
                        GROUP BY id_kontrak, COALESCE(termin_ke, 0)
                    ) x ON x.max_id = d.id_dokumen
                    INNER JOIN (
                        SELECT id_kontrak, MAX(COALESCE(termin_ke, 0)) AS max_termin
                        FROM pengadaan_dokumen
                        WHERE kode_dokumen = \'BAP\' OR kode_dokumen LIKE \'BAP\\_%\'
                        GROUP BY id_kontrak
                    ) t ON t.id_kontrak = x.id_kontrak AND t.max_termin = x.term_key
                ) bap ON bap.id_kontrak = k.id_kontrak
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY k.tanggal_kontrak DESC, k.id_kontrak DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $rows = [];
        $totalNilai = 0.0;
        $totalDpp = 0.0;
        $totalPpn = 0.0;
        $countLengkap = 0;
        $countAdaPdf = 0;

        foreach ($rawRows as $r) {
            $targetDok = PengadaanPenomoranService::calculateExpectedDocumentCount(
                (string) ($r['cara_pembayaran'] ?? 'sekaligus'),
                max(1, (int) ($r['jumlah_termin'] ?? 1)),
                8,
                $r
            );
            $bernomor = (int) ($r['total_bernomor'] ?? 0);
            $pdf = (int) ($r['total_pdf'] ?? 0);
            $isLengkap = ($targetDok > 0 && $bernomor >= $targetDok);
            $hasPdf = ($pdf > 0);

            if ($status === 'lengkap' && !$isLengkap) {
                continue;
            }
            if ($status === 'berjalan' && $isLengkap) {
                continue;
            }
            if ($status === 'ada_pdf' && !$hasPdf) {
                continue;
            }

            $tax = PengadaanCalculationService::calculateTaxBreakdown(
                (float) ($r['nilai_kontrak'] ?? 0),
                (float) ($r['dpp'] ?? 0),
                (float) ($r['ppn'] ?? 0)
            );
            $r['calc_dpp'] = $tax['dpp'];
            $r['calc_ppn'] = $tax['ppn'];
            $r['target_dok'] = $targetDok;
            $r['is_lengkap'] = $isLengkap;

            $totalNilai += (float) ($r['nilai_kontrak'] ?? 0);
            $totalDpp += $tax['dpp'];
            $totalPpn += $tax['ppn'];
            if ($isLengkap) {
                $countLengkap++;
            }
            if ($hasPdf) {
                $countAdaPdf++;
            }

            $rows[] = $r;
        }

        $qsParams = [];
        if ($tahun !== '') {
            $qsParams['tahun'] = $tahun;
        }
        if ($ppkId > 0) {
            $qsParams['ppk_id'] = $ppkId;
        }
        if ($rekananId > 0) {
            $qsParams['rekanan_id'] = $rekananId;
        }
        if ($caraBayar !== 'semua') {
            $qsParams['cara_bayar'] = $caraBayar;
        }
        if ($status !== 'semua') {
            $qsParams['status'] = $status;
        }
        if ($kategori !== 'semua') {
            $qsParams['kategori'] = $kategori;
        }
        if ($bentuk !== 'semua') {
            $qsParams['bentuk'] = $bentuk;
        }
        if ($searchQ !== '') {
            $qsParams['q'] = $searchQ;
        }

        $printUrl = AppUrlHelper::url('?' . http_build_query(['page' => 'cetak_laporan_pengadaan'] + $qsParams));
        $excelUrl = AppUrlHelper::url('?' . http_build_query(['page' => 'laporan_pengadaan_excel'] + $qsParams));

        return [
            'settings' => $settings,
            'rows' => $rows,
            'tahunList' => array_map('intval', is_array($tahunList) ? $tahunList : []),
            'ppkOptions' => $ppkOptions,
            'rekananOptions' => $rekananOptions,
            'filters' => [
                'tahun' => $tahun,
                'ppk_id' => $ppkId,
                'rekanan_id' => $rekananId,
                'cara_bayar' => $caraBayar,
                'status' => $status,
                'kategori' => $kategori,
                'bentuk' => $bentuk,
                'q' => $searchQ,
            ],
            'printUrl' => $printUrl,
            'excelUrl' => $excelUrl,
            'summary' => [
                'total_paket' => count($rows),
                'total_nilai' => $totalNilai,
                'total_dpp' => $totalDpp,
                'total_ppn' => $totalPpn,
                'count_lengkap' => $countLengkap,
                'count_ada_pdf' => $countAdaPdf,
            ],
        ];
    }
}
