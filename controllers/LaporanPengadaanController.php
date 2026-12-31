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
        $filename = "Buku_Register_Pengadaan_{$cleanSatker}_{$periodeStr}_" . date('Ymd_His') . '.xls';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0, must-revalidate');
        header('Pragma: public');

        $titleInstansi1 = self::sanitizeExcelCell(mb_strtoupper((string) ($settings['nama_instansi'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'), 'UTF-8'));
        $titleInstansi2 = self::sanitizeExcelCell(mb_strtoupper((string) ($settings['nama_unit_kerja'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN KENDARI'), 'UTF-8'));
        $periodeLabel = $filters['tahun'] !== '' ? 'Tahun Anggaran ' . self::sanitizeExcelCell($filters['tahun']) : 'Seluruh Tahun Anggaran';
        $fmtInt = static fn (float|int $n): string => (string) (int) round($n);
        // K4-L08: BOM UTF-8 agar Excel membaca karakter Indonesia dengan benar.
        echo "\xEF\xBB\xBF";
        ?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<!--[if gte mso 9]>
<xml>
  <x:ExcelWorkbook>
    <x:ExcelWorksheets>
      <x:ExcelWorksheet>
        <x:Name>Register Pengadaan</x:Name>
        <x:WorksheetOptions>
          <x:DisplayGridlines/>
        </x:WorksheetOptions>
      </x:ExcelWorksheet>
    </x:ExcelWorksheets>
  </x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
    body { font-family: 'Calibri', Arial, sans-serif; font-size: 11pt; color: #000; }
    .title-instansi { font-size: 12pt; font-weight: bold; text-align: center; }
    .title-laporan { font-size: 14pt; font-weight: bold; text-align: center; }
    .subtitle { font-size: 10pt; text-align: center; color: #333; }
    table.data-table { border-collapse: collapse; width: 100%; margin-top: 12px; }
    table.data-table th { background-color: #ffffff; color: #000000; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #000000; padding: 6px 4px; font-size: 9.5pt; }
    table.data-table td { border: 1px solid #000000; padding: 5px 4px; vertical-align: top; font-size: 9.5pt; background-color: #ffffff; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .text-bold { font-weight: bold; }
    .num-fmt { mso-number-format:"\#\,\#\#0"; }
    .date-fmt { mso-number-format:"yyyy\-mm\-dd"; }
    .txt-fmt { mso-number-format:"\@"; }
</style>
</head>
<body>
    <div class="title-instansi"><?= $titleInstansi1 ?></div>
    <div class="title-instansi"><?= $titleInstansi2 ?></div>
    <div class="title-laporan">BUKU REGISTER KONTRAK PENGADAAN BARANG/JASA</div>
    <div class="subtitle">Periode: <?= $periodeLabel ?> &bull; Tanggal Cetak: <?= date('d/m/Y H:i:s') ?> WITA</div>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 35px;">NO</th>
                <th colspan="2">KONTRAK / SPK / PERJANJIAN</th>
                <th rowspan="2" style="width: 240px;">NAMA PAKET PEKERJAAN</th>
                <th colspan="3">NILAI PEKERJAAN (RP)</th>
                <th colspan="3">PENYEDIA / REKANAN</th>
                <th colspan="2">PEJABAT PEMBUAT KOMITMEN</th>
                <th colspan="3">JANGKA WAKTU</th>
                <th colspan="2">METODE BAYAR</th>
                <th colspan="2">SERAH TERIMA &amp; PEMBAYARAN</th>
                <th colspan="2">STATUS DOKUMEN</th>
            </tr>
            <tr>
                <th style="width: 165px;">NOMOR</th>
                <th style="width: 90px;">TANGGAL</th>
                <th style="width: 110px;">DPP (RP)</th>
                <th style="width: 95px;">PPN 12%</th>
                <th style="width: 120px;">TOTAL NILAI</th>
                <th style="width: 180px;">NAMA PERUSAHAAN</th>
                <th style="width: 135px;">NPWP</th>
                <th style="width: 140px;">DIREKTUR</th>
                <th style="width: 150px;">NAMA PPK</th>
                <th style="width: 145px;">NIP</th>
                <th style="width: 50px;">HARI</th>
                <th style="width: 85px;">MULAI</th>
                <th style="width: 85px;">SELESAI</th>
                <th style="width: 90px;">CARA</th>
                <th style="width: 50px;">TAHAP</th>
                <th style="width: 155px;">NO. BAST</th>
                <th style="width: 155px;">NO. BAP</th>
                <th style="width: 75px;">BERNOMOR</th>
                <th style="width: 70px;">PDF SAH</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr>
                    <td colspan="21" class="text-center">Tidak ada data kontrak pengadaan sesuai filter terpilih.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $i => $r): ?>
                    <?php
                    $caraLabel = (($r['cara_pembayaran'] ?? 'sekaligus') === 'termin') ? 'Termin' : 'Sekaligus';
                    $jmlTahap = (($r['cara_pembayaran'] ?? 'sekaligus') === 'termin') ? max(1, (int) ($r['jumlah_termin'] ?? 1)) : 1;
                    ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td class="txt-fmt"><?= self::sanitizeExcelCell($r['nomor_kontrak'] ?? '') ?></td>
                        <td class="text-center date-fmt"><?= self::sanitizeExcelCell($r['tanggal_kontrak'] ?? '') ?></td>
                        <td><?= self::sanitizeExcelCell($r['nama_pekerjaan'] ?? '') ?></td>
                        <td class="text-right num-fmt"><?= $fmtInt((float) $r['calc_dpp']) ?></td>
                        <td class="text-right num-fmt"><?= $fmtInt((float) $r['calc_ppn']) ?></td>
                        <td class="text-right num-fmt text-bold"><?= $fmtInt((float) $r['nilai_kontrak']) ?></td>
                        <td><?= self::sanitizeExcelCell($r['nama_perusahaan'] ?? '') ?></td>
                        <td class="text-center txt-fmt"><?= self::sanitizeExcelCell($r['npwp'] ?? '') ?></td>
                        <td><?= self::sanitizeExcelCell($r['nama_direktur'] ?? '') ?></td>
                        <td><?= self::sanitizeExcelCell($r['nama_ppk'] ?? '') ?></td>
                        <td class="text-center txt-fmt"><?= self::sanitizeExcelCell($r['nip_ppk'] ?? '') ?></td>
                        <td class="text-center"><?= (int) ($r['waktu_pelaksanaan'] ?? 0) ?></td>
                        <td class="text-center date-fmt"><?= self::sanitizeExcelCell($r['tgl_mulai'] ?? '') ?></td>
                        <td class="text-center date-fmt"><?= self::sanitizeExcelCell($r['tgl_selesai'] ?? '') ?></td>
                        <td class="text-center"><?= $caraLabel ?></td>
                        <td class="text-center"><?= $jmlTahap ?></td>
                        <td class="txt-fmt"><?= self::sanitizeExcelCell($r['no_bast'] ?? '') ?></td>
                        <td class="txt-fmt"><?= self::sanitizeExcelCell($r['no_bap'] ?? '') ?></td>
                        <td class="text-center"><?= (int) $r['total_bernomor'] ?> / <?= (int) $r['target_dok'] ?></td>
                        <td class="text-center"><?= (int) $r['total_pdf'] > 0 ? ((int) $r['total_pdf'] . ' berkas') : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <?php if ($rows !== []): ?>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right text-bold">TOTAL KESELURUHAN (<?= (int) $summary['total_paket'] ?> PAKET)</td>
                    <td class="text-right num-fmt text-bold"><?= $fmtInt((float) $summary['total_dpp']) ?></td>
                    <td class="text-right num-fmt text-bold"><?= $fmtInt((float) $summary['total_ppn']) ?></td>
                    <td class="text-right num-fmt text-bold"><?= $fmtInt((float) $summary['total_nilai']) ?></td>
                    <td colspan="14"></td>
                </tr>
            </tfoot>
        <?php endif; ?>
    </table>
</body>
</html>
        <?php
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadRegisterData(): array
    {
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $tahun = trim((string) ($_GET['tahun'] ?? ''));
        if ($tahun !== '' && preg_match('/^\d{4}$/', $tahun) !== 1) {
            $tahun = '';
        }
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
