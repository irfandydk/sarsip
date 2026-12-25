<?php
declare(strict_types=1);

/**
 * SppdModel — Read/dashboard query source shared by KeuanganDashboardController & DashboardController.
 * Task 10 extends this class with write/detail methods without duplicating read queries.
 */
final class SppdModel extends Model
{
    public const STATUS_LIST = ['draft', 'aktif', 'selesai', 'batal'];

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    public static function todayWita(): string
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (new DateTimeImmutable('now', $tz))->format('Y-m-d');
    }

    public static function currentYearWita(): int
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (int) (new DateTimeImmutable('now', $tz))->format('Y');
    }

    public static function currentMonthWita(): int
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (int) (new DateTimeImmutable('now', $tz))->format('n');
    }

    /**
     * Ringkasan KPI dashboard keuangan untuk tahun anggaran tertentu.
     * Serapan anggaran HANYA menghitung status IN ('aktif', 'selesai').
     *
     * @return array<string, mixed>
     */
    public function dashboardMetrics(int $tahun): array
    {
        $validTahun = $this->validateTahun($tahun);
        $today = self::todayWita();

        $summaryStmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_spt,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft_count,
                SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS sppd_aktif,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS sppd_selesai,
                SUM(CASE WHEN status = 'batal' THEN 1 ELSE 0 END) AS sppd_batal,
                COALESCE(SUM(CASE WHEN status IN ('aktif','selesai') THEN total_biaya ELSE 0 END), 0) AS total_serapan
             FROM sppd_perjalanan
             WHERE YEAR(tgl_berangkat) = ?"
        );
        $summaryStmt->execute([$validTahun]);
        $summary = $summaryStmt->fetch() ?: [];

        $onDutyStmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT ps.id_pegawai)
             FROM sppd_peserta ps
             INNER JOIN sppd_perjalanan sp ON sp.id_sppd = ps.id_sppd
             WHERE sp.status IN ('aktif','selesai')
               AND ? BETWEEN sp.tgl_berangkat AND sp.tgl_kembali"
        );
        $onDutyStmt->execute([$today]);
        $pegawaiDinas = (int) ($onDutyStmt->fetchColumn() ?: 0);

        $breakdown = [];
        foreach (SPPD_KATEGORI as $kat) {
            $breakdown[$kat] = [
                'kategori' => $kat,
                'label' => SPPD_KATEGORI_LABELS[$kat] ?? $kat,
                'jumlah' => 0,
                'serapan' => 0.0,
            ];
        }

        $katStmt = $this->db->prepare(
            "SELECT kategori_kegiatan,
                    COUNT(*) AS jumlah,
                    COALESCE(SUM(total_biaya), 0) AS serapan
             FROM sppd_perjalanan
             WHERE YEAR(tgl_berangkat) = ?
               AND status IN ('aktif','selesai')
             GROUP BY kategori_kegiatan"
        );
        $katStmt->execute([$validTahun]);
        foreach ($katStmt->fetchAll() as $row) {
            $k = (string) ($row['kategori_kegiatan'] ?? '');
            if (isset($breakdown[$k])) {
                $breakdown[$k]['jumlah'] = (int) $row['jumlah'];
                $breakdown[$k]['serapan'] = (float) $row['serapan'];
            }
        }

        $monthlySerapan = array_fill(0, 12, 0.0);
        $monthStmt = $this->db->prepare(
            "SELECT MONTH(tgl_berangkat) AS bulan,
                    COALESCE(SUM(total_biaya), 0) AS serapan
             FROM sppd_perjalanan
             WHERE YEAR(tgl_berangkat) = ?
               AND status IN ('aktif','selesai')
             GROUP BY MONTH(tgl_berangkat)"
        );
        $monthStmt->execute([$validTahun]);
        foreach ($monthStmt->fetchAll() as $row) {
            $m = (int) ($row['bulan'] ?? 0);
            if ($m >= 1 && $m <= 12) {
                $monthlySerapan[$m - 1] = (float) $row['serapan'];
            }
        }

        $paguStmt = $this->db->prepare(
            'SELECT COALESCE(SUM(pagu_anggaran), 0)
             FROM master_akun_mak
             WHERE tahun_anggaran = ? AND is_active = 1'
        );
        $paguStmt->execute([$validTahun]);
        $totalPagu = (float) ($paguStmt->fetchColumn() ?: 0);

        $totalSerapan = (float) ($summary['total_serapan'] ?? 0);

        $makCountStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM master_akun_mak WHERE tahun_anggaran = ? AND is_active = 1'
        );
        $makCountStmt->execute([$validTahun]);
        $totalMak = (int) ($makCountStmt->fetchColumn() ?: 0);

        $sbuCountStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM master_sbu WHERE tahun_anggaran = ? AND is_active = 1'
        );
        $sbuCountStmt->execute([$validTahun]);
        $totalSbu = (int) ($sbuCountStmt->fetchColumn() ?: 0);

        $serapanMakStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(sp.total_biaya), 0)
             FROM sppd_perjalanan sp
             INNER JOIN master_akun_mak m ON m.id_mak = sp.id_mak
             WHERE YEAR(sp.tgl_berangkat) = ?
               AND sp.status IN ('aktif','selesai')
               AND m.tahun_anggaran = ?"
        );
        $serapanMakStmt->execute([$validTahun, $validTahun]);
        $serapanMakTerpetakan = (float) ($serapanMakStmt->fetchColumn() ?: 0);
        $serapanNonMak = max(0.0, round($totalSerapan - $serapanMakTerpetakan, 2));

        return [
            'today' => $today,
            'tahun' => $validTahun,
            'total_spt' => (int) ($summary['total_spt'] ?? 0),
            'draft_count' => (int) ($summary['draft_count'] ?? 0),
            'sppd_aktif' => (int) ($summary['sppd_aktif'] ?? 0),
            'sppd_selesai' => (int) ($summary['sppd_selesai'] ?? 0),
            'sppd_batal' => (int) ($summary['sppd_batal'] ?? 0),
            'pegawai_dinas_hari_ini' => $pegawaiDinas,
            'total_serapan' => $totalSerapan,
            'serapan_mak_terpetakan' => $serapanMakTerpetakan,
            'serapan_non_mak' => $serapanNonMak,
            'breakdown_kategori' => $breakdown,
            'monthly_serapan' => $monthlySerapan,
            'total_pagu' => $totalPagu,
            'sisa_pagu' => $totalPagu > 0.0 ? ($totalPagu - $totalSerapan) : null,
            'over_pagu' => ($totalPagu > 0.0 && $totalSerapan > $totalPagu),
            'total_mak' => $totalMak,
            'total_sbu' => $totalSbu,
        ];
    }

    /**
     * Daftar pegawai yang sedang melaksanakan perjalanan dinas pada tanggal $today (WITA).
     *
     * @return array<int, array<string, mixed>>
     */
    public function agendaHariIni(string $today): array
    {
        $validDate = $this->validateDateYmd($today);
        $stmt = $this->db->prepare(
            "SELECT sp.id_sppd, sp.nomor_spt, sp.jenis_spd, sp.kategori_kegiatan,
                    sp.maksud_perjalanan, sp.tempat_tujuan, sp.tgl_berangkat, sp.tgl_kembali,
                    sp.lama_hari, sp.status, sp.total_biaya,
                    ps.id_peserta, ps.id_pegawai, ps.peran, ps.total_biaya AS total_biaya_peserta,
                    pg.nama_lengkap AS nama_pegawai, pg.nip, pg.jabatan
             FROM sppd_peserta ps
             INNER JOIN sppd_perjalanan sp ON sp.id_sppd = ps.id_sppd
             LEFT JOIN pegawai pg ON pg.id_pegawai = ps.id_pegawai
             WHERE sp.status IN ('aktif','selesai')
               AND ? BETWEEN sp.tgl_berangkat AND sp.tgl_kembali
             ORDER BY sp.tgl_kembali ASC, sp.id_sppd ASC, ps.urutan ASC"
        );
        $stmt->execute([$validDate]);
        return array_map(static function (array $row): array {
            $row['id_sppd'] = (int) $row['id_sppd'];
            $row['id_peserta'] = (int) $row['id_peserta'];
            $row['id_pegawai'] = (int) $row['id_pegawai'];
            $row['lama_hari'] = (int) $row['lama_hari'];
            $row['total_biaya'] = (float) $row['total_biaya'];
            $row['total_biaya_peserta'] = (float) $row['total_biaya_peserta'];
            $row['kategori_label'] = SPPD_KATEGORI_LABELS[(string) $row['kategori_kegiatan']] ?? (string) $row['kategori_kegiatan'];
            return $row;
        }, $stmt->fetchAll());
    }

    /**
     * Ambil seluruh perjalanan dinas non-batal yang bersinggungan dengan bulan/tahun terpilih.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calendarEvents(int $tahun, int $bulan): array
    {
        $validTahun = $this->validateTahun($tahun);
        if ($bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException('Nomor bulan harus berada pada rentang 1–12.');
        }

        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $startDt = new DateTimeImmutable(sprintf('%04d-%02d-01', $validTahun, $bulan), $tz);
        $monthStart = $startDt->format('Y-m-d');
        $monthEnd = $startDt->format('Y-m-t');

        $stmt = $this->db->prepare(
            "SELECT sp.id_sppd, sp.nomor_spt, sp.jenis_spd, sp.kategori_kegiatan,
                    sp.maksud_perjalanan, sp.tempat_tujuan, sp.tgl_berangkat, sp.tgl_kembali,
                    sp.lama_hari, sp.status, sp.total_biaya,
                    COUNT(ps.id_peserta) AS jumlah_peserta
             FROM sppd_perjalanan sp
             LEFT JOIN sppd_peserta ps ON ps.id_sppd = sp.id_sppd
             WHERE sp.status IN ('draft','aktif','selesai')
               AND sp.tgl_berangkat <= ?
               AND sp.tgl_kembali >= ?
             GROUP BY sp.id_sppd, sp.nomor_spt, sp.jenis_spd, sp.kategori_kegiatan,
                      sp.maksud_perjalanan, sp.tempat_tujuan, sp.tgl_berangkat, sp.tgl_kembali,
                      sp.lama_hari, sp.status, sp.total_biaya
             ORDER BY sp.tgl_berangkat ASC, sp.id_sppd ASC"
        );
        $stmt->execute([$monthEnd, $monthStart]);

        return array_map(static function (array $row): array {
            $kat = (string) $row['kategori_kegiatan'];
            $row['id_sppd'] = (int) $row['id_sppd'];
            $row['lama_hari'] = (int) $row['lama_hari'];
            $row['total_biaya'] = (float) $row['total_biaya'];
            $row['jumlah_peserta'] = (int) $row['jumlah_peserta'];
            $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
            $row['jenis_label'] = SPPD_JENIS_LABELS[(string) $row['jenis_spd']] ?? (string) $row['jenis_spd'];
            return $row;
        }, $stmt->fetchAll());
    }

    /**
     * Daftar perjalanan dinas terbaru untuk tabel Dokumen Terkini / Dashboard.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentTrips(int $limit = 10): array
    {
        $safeLimit = max(1, min(100, $limit));
        $sql = "SELECT sp.id_sppd, sp.jenis_spd, sp.kategori_kegiatan, sp.nomor_spt, sp.nomor_spd,
                       sp.tgl_spt, sp.maksud_perjalanan, sp.tempat_berangkat, sp.tempat_tujuan,
                       sp.tgl_berangkat, sp.tgl_kembali, sp.lama_hari, sp.id_mak,
                       COALESCE(NULLIF(sp.kode_akun_snapshot, ''), m.kode_akun) AS kode_akun,
                       m.kode_mak, sp.total_biaya, sp.status, sp.created_at,
                       (SELECT COUNT(*) FROM sppd_peserta ps WHERE ps.id_sppd = sp.id_sppd) AS jumlah_peserta,
                       (SELECT pg.nama_lengkap
                        FROM sppd_peserta ps2
                        INNER JOIN pegawai pg ON pg.id_pegawai = ps2.id_pegawai
                        WHERE ps2.id_sppd = sp.id_sppd AND ps2.peran = 'utama'
                        ORDER BY ps2.urutan ASC
                        LIMIT 1) AS nama_utama
                FROM sppd_perjalanan sp
                LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
                ORDER BY sp.tgl_berangkat DESC, sp.id_sppd DESC
                LIMIT {$safeLimit}";

        $rows = $this->db->query($sql)->fetchAll();
        return array_map([$this, 'hydrateTripRow'], $rows);
    }

    /**
     * Filter daftar perjalanan dinas (dipakai ulang oleh Task 10 & Task 11).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listByFilter(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (isset($filters['tahun']) && $filters['tahun'] !== '') {
            $where[] = 'YEAR(sp.tgl_berangkat) = ?';
            $params[] = $this->validateTahun((int) $filters['tahun']);
        }

        if (isset($filters['bulan']) && $filters['bulan'] !== '') {
            $bulan = (int) $filters['bulan'];
            if ($bulan < 1 || $bulan > 12) {
                throw new InvalidArgumentException('Filter bulan harus berada pada rentang 1–12.');
            }
            $where[] = 'MONTH(sp.tgl_berangkat) = ?';
            $params[] = $bulan;
        }

        if (isset($filters['kategori_kegiatan']) && $filters['kategori_kegiatan'] !== '') {
            $kat = (string) $filters['kategori_kegiatan'];
            if (!in_array($kat, SPPD_KATEGORI, true)) {
                throw new InvalidArgumentException('Filter kategori kegiatan tidak valid.');
            }
            $where[] = 'sp.kategori_kegiatan = ?';
            $params[] = $kat;
        }

        if (isset($filters['jenis_spd']) && $filters['jenis_spd'] !== '') {
            $jenis = (string) $filters['jenis_spd'];
            if (!in_array($jenis, SPPD_JENIS, true)) {
                throw new InvalidArgumentException('Filter jenis SPD tidak valid.');
            }
            $where[] = 'sp.jenis_spd = ?';
            $params[] = $jenis;
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $status = (string) $filters['status'];
            if (!in_array($status, self::STATUS_LIST, true)) {
                throw new InvalidArgumentException('Filter status SPPD tidak valid.');
            }
            $where[] = 'sp.status = ?';
            $params[] = $status;
        }

        if (isset($filters['id_mak']) && (int) $filters['id_mak'] > 0) {
            $where[] = 'sp.id_mak = ?';
            $params[] = (int) $filters['id_mak'];
        }

        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(sp.nomor_spt LIKE ? OR sp.maksud_perjalanan LIKE ? OR sp.tempat_tujuan LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT sp.id_sppd, sp.jenis_spd, sp.kategori_kegiatan, sp.nomor_spt, sp.nomor_spd,
                       sp.tgl_spt, sp.maksud_perjalanan, sp.tempat_berangkat, sp.tempat_tujuan,
                       sp.tgl_berangkat, sp.tgl_kembali, sp.lama_hari, sp.id_mak,
                       COALESCE(NULLIF(sp.kode_akun_snapshot, ''), m.kode_akun) AS kode_akun,
                       m.kode_mak, sp.total_biaya, sp.status, sp.created_at,
                       sj.id_sptjm, sj.nomor_sptjm,
                       (SELECT COUNT(*) FROM sppd_peserta ps WHERE ps.id_sppd = sp.id_sppd) AS jumlah_peserta,
                       (SELECT pg.nama_lengkap
                        FROM sppd_peserta ps2
                        INNER JOIN pegawai pg ON pg.id_pegawai = ps2.id_pegawai
                        WHERE ps2.id_sppd = sp.id_sppd AND ps2.peran = 'utama'
                        ORDER BY ps2.urutan ASC
                        LIMIT 1) AS nama_utama
                FROM sppd_perjalanan sp
                LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
                LEFT JOIN sppd_sptjm sj ON sj.id_sppd = sp.id_sppd";

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY sp.tgl_berangkat DESC, sp.id_sppd DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateTripRow'], $stmt->fetchAll());
    }

    /**
     * @return int[]
     */
    public function tahunList(): array
    {
        $years = [self::currentYearWita()];
        $rows = $this->db->query('SELECT DISTINCT YEAR(tgl_berangkat) FROM sppd_perjalanan ORDER BY 1 DESC')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $yr) {
            $y = (int) $yr;
            if ($y >= 2000 && $y <= 2155 && !in_array($y, $years, true)) {
                $years[] = $y;
            }
        }
        rsort($years);
        return $years;
    }

    /**
     * Ambil detail lengkap perjalanan dinas beserta peserta, pejabat, MAK, SBU, dan SPTJM.
     *
     * @return array<string, mixed>|null
     */
    public function findDetail(int $idSppd): ?array
    {
        if ($idSppd <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT sp.*,
                    m.kode_akun AS mak_kode_akun,
                    m.kode_mak AS mak_kode_mak,
                    m.uraian AS mak_uraian,
                    m.tahun_anggaran AS mak_tahun_anggaran,
                    m.pagu_anggaran AS mak_pagu_anggaran,
                    sbu.nama_tarif AS sbu_kota_nama,
                    sbu.provinsi AS sbu_kota_provinsi,
                    sbu.kota_tujuan AS sbu_kota_tujuan,
                    pn.nomor_surat AS penomoran_nomor_surat,
                    pn.perihal AS penomoran_perihal,
                    pn.tanggal AS penomoran_tanggal,
                    pspt.nama_lengkap AS pejabat_spt_nama,
                    pspt.nip AS pejabat_spt_nip,
                    pspt.jabatan AS pejabat_spt_jabatan,
                    pppk.nama_lengkap AS pejabat_ppk_nama,
                    pppk.nip AS pejabat_ppk_nip,
                    pppk.jabatan AS pejabat_ppk_jabatan,
                    pbnd.nama_lengkap AS pejabat_bendahara_nama,
                    pbnd.nip AS pejabat_bendahara_nip,
                    pbnd.jabatan AS pejabat_bendahara_jabatan
             FROM sppd_perjalanan sp
             LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
             LEFT JOIN master_sbu sbu ON sbu.id_sbu = sp.id_sbu_kota
             LEFT JOIN penomoran_surat pn ON pn.id_penomoran = sp.id_penomoran
             LEFT JOIN pejabat pspt ON pspt.id_pejabat = sp.id_pejabat_spt
             LEFT JOIN pejabat pppk ON pppk.id_pejabat = sp.id_pejabat_ppk
             LEFT JOIN pejabat pbnd ON pbnd.id_pejabat = sp.id_pejabat_bendahara
             WHERE sp.id_sppd = ?
             LIMIT 1"
        );
        $stmt->execute([$idSppd]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $pesertaStmt = $this->db->prepare(
            "SELECT ps.*,
                    pg.nama_lengkap,
                    pg.nip,
                    pg.jabatan,
                    pg.unit_kerja,
                    pg.pangkat_golongan,
                    pg.tingkat_biaya,
                    pg.tanggal_lahir,
                    pg.no_rekening AS pegawai_no_rekening,
                    pg.nama_bank AS pegawai_nama_bank,
                    sbu.nama_tarif AS sbu_nama_tarif,
                    sbu.tipe_tarif AS sbu_tipe_tarif
             FROM sppd_peserta ps
             LEFT JOIN pegawai pg ON pg.id_pegawai = ps.id_pegawai
             LEFT JOIN master_sbu sbu ON sbu.id_sbu = ps.id_sbu_tarif
             WHERE ps.id_sppd = ?
             ORDER BY FIELD(ps.peran, 'utama', 'pengikut'), ps.urutan ASC, ps.id_peserta ASC"
        );
        $pesertaStmt->execute([$idSppd]);
        $peserta = [];
        $ikutBiayaCount = 0;
        $namaUtama = null;

        foreach ($pesertaStmt->fetchAll() as $p) {
            $p['id_peserta'] = (int) $p['id_peserta'];
            $p['id_sppd'] = (int) $p['id_sppd'];
            $p['id_pegawai'] = (int) $p['id_pegawai'];
            $p['urutan'] = (int) $p['urutan'];
            $p['ikut_biaya'] = (int) $p['ikut_biaya'];
            $p['id_sbu_tarif'] = $p['id_sbu_tarif'] !== null ? (int) $p['id_sbu_tarif'] : null;
            $p['jumlah_hari'] = (int) $p['jumlah_hari'];
            $p['jumlah_malam'] = (int) $p['jumlah_malam'];
            $p['uang_harian_satuan'] = (float) $p['uang_harian_satuan'];
            $p['uang_harian_total'] = (float) $p['uang_harian_total'];
            $p['biaya_penginapan'] = (float) $p['biaya_penginapan'];
            $p['biaya_transport'] = (float) $p['biaya_transport'];
            $p['biaya_lain'] = (float) $p['biaya_lain'];
            $p['total_biaya'] = (float) $p['total_biaya'];
            if ($p['ikut_biaya'] === 1) {
                $ikutBiayaCount++;
            }
            if ($namaUtama === null && ($p['peran'] ?? '') === 'utama') {
                $namaUtama = (string) ($p['nama_lengkap'] ?? '');
            }
            $peserta[] = $p;
        }

        $sptjmStmt = $this->db->prepare('SELECT * FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
        $sptjmStmt->execute([$idSppd]);
        $sptjmRow = $sptjmStmt->fetch();
        $sptjm = null;
        if (is_array($sptjmRow)) {
            $sptjmRow['id_sptjm'] = (int) $sptjmRow['id_sptjm'];
            $sptjmRow['id_sppd'] = (int) $sptjmRow['id_sppd'];
            $sptjmRow['nomor_urut'] = (int) $sptjmRow['nomor_urut'];
            $sptjmRow['tahun'] = (int) $sptjmRow['tahun'];
            $sptjmRow['jumlah'] = (float) $sptjmRow['jumlah'];
            $sptjmRow['ppn'] = (float) $sptjmRow['ppn'];
            $sptjmRow['pph'] = (float) $sptjmRow['pph'];
            $sptjmRow['terbilang'] = TerbilangHelper::rupiah((float) $sptjmRow['jumlah']);
            $sptjm = $sptjmRow;
        }

        $penomoranUsageCount = 0;
        if ($row['id_penomoran'] !== null && (int) $row['id_penomoran'] > 0) {
            $uStmt = $this->db->prepare(
                'SELECT COUNT(*) FROM sppd_perjalanan WHERE id_penomoran = ? AND id_sppd <> ?'
            );
            $uStmt->execute([(int) $row['id_penomoran'], $idSppd]);
            $penomoranUsageCount = (int) $uStmt->fetchColumn();
        }

        $kat = (string) ($row['kategori_kegiatan'] ?? '');
        $jenis = (string) ($row['jenis_spd'] ?? '');
        $status = (string) ($row['status'] ?? 'draft');
        $totalBiaya = (float) ($row['total_biaya'] ?? 0);

        $row['id_sppd'] = (int) $row['id_sppd'];
        $row['id_penomoran'] = $row['id_penomoran'] !== null ? (int) $row['id_penomoran'] : null;
        $row['id_sbu_kota'] = $row['id_sbu_kota'] !== null ? (int) $row['id_sbu_kota'] : null;
        $row['id_mak'] = $row['id_mak'] !== null ? (int) $row['id_mak'] : null;
        $row['id_pejabat_spt'] = $row['id_pejabat_spt'] !== null ? (int) $row['id_pejabat_spt'] : null;
        $row['id_pejabat_ppk'] = $row['id_pejabat_ppk'] !== null ? (int) $row['id_pejabat_ppk'] : null;
        $row['id_pejabat_bendahara'] = $row['id_pejabat_bendahara'] !== null ? (int) $row['id_pejabat_bendahara'] : null;
        $row['lama_hari'] = (int) $row['lama_hari'];
        $row['total_biaya'] = $totalBiaya;
        $row['mak_pagu_anggaran'] = $row['mak_pagu_anggaran'] !== null ? (float) $row['mak_pagu_anggaran'] : null;
        $row['mak_tahun_anggaran'] = $row['mak_tahun_anggaran'] !== null ? (int) $row['mak_tahun_anggaran'] : null;
        $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
        $row['jenis_label'] = SPPD_JENIS_LABELS[$jenis] ?? $jenis;
        $row['status_label'] = self::STATUS_LABELS[$status] ?? ucfirst($status);
        $row['peserta'] = $peserta;
        $row['jumlah_peserta'] = count($peserta);
        $row['jumlah_peserta_ikut_biaya'] = $ikutBiayaCount;
        $row['nama_utama'] = $namaUtama;
        $row['sptjm'] = $sptjm;
        $row['is_locked'] = ($sptjm !== null);
        $row['penomoran_usage_count'] = $penomoranUsageCount;
        $row['terbilang'] = TerbilangHelper::rupiah($totalBiaya);

        return $row;
    }

    public function hasSptjm(int $idSppd): bool
    {
        if ($idSppd <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT 1 FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
        $stmt->execute([$idSppd]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Hitung jumlah pemakaian masing-masing id_penomoran pada sppd_perjalanan (info non-blokir).
     *
     * @return array<int, int>
     */
    public function penomoranUsageCounts(?int $excludeSppdId = null): array
    {
        if ($excludeSppdId !== null && $excludeSppdId > 0) {
            $stmt = $this->db->prepare(
                'SELECT id_penomoran, COUNT(*) AS cnt
                 FROM sppd_perjalanan
                 WHERE id_penomoran IS NOT NULL AND id_sppd <> ?
                 GROUP BY id_penomoran'
            );
            $stmt->execute([$excludeSppdId]);
        } else {
            $stmt = $this->db->query(
                'SELECT id_penomoran, COUNT(*) AS cnt
                 FROM sppd_perjalanan
                 WHERE id_penomoran IS NOT NULL
                 GROUP BY id_penomoran'
            );
        }

        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[(int) $r['id_penomoran']] = (int) $r['cnt'];
        }
        return $map;
    }

    /**
     * Simpan (insert/update) perjalanan dinas beserta seluruh peserta dalam 1 transaksi atomik.
     * - Menghitung ulang lama_hari inklusif dan seluruh biaya peserta di server (mengabaikan total_biaya klien).
     * - Menolak nominal negatif pada seluruh kolom biaya dan kuantitas hari/malam.
     * - Menolkan dan mengecualikan peserta dengan ikut_biaya = 0 dari total_biaya.
     * - Menolak perubahan pasca-SPTJM untuk non-administrator (RuntimeException code 403).
     * - Override administrator TIDAK mengubah atau mendaur ulang sppd_sptjm.
     *
     * @param array<string, mixed> $trip
     * @param array<int, array<string, mixed>> $pesertaRows
     */
    public function saveWithPeserta(array $trip, array $pesertaRows, int $userId, bool $isAdminOverride = false): int
    {
        $existingId = isset($trip['id_sppd']) && (int) $trip['id_sppd'] > 0 ? (int) $trip['id_sppd'] : 0;

        $jenisSpd = strtolower(trim((string) ($trip['jenis_spd'] ?? '')));
        if (!in_array($jenisSpd, SPPD_JENIS, true)) {
            throw new InvalidArgumentException('Jenis SPD harus mandiri atau kolektif.');
        }

        $kategori = strtolower(trim((string) ($trip['kategori_kegiatan'] ?? '')));
        if (!in_array($kategori, SPPD_KATEGORI, true)) {
            throw new InvalidArgumentException('Kategori kegiatan tidak valid.');
        }

        $tglSpt = $this->validateDateYmd((string) ($trip['tgl_spt'] ?? ''));
        $tglBerangkat = $this->validateDateYmd((string) ($trip['tgl_berangkat'] ?? ''));
        $tglKembali = $this->validateDateYmd((string) ($trip['tgl_kembali'] ?? ''));
        $lamaHari = DateHelper::lamaHariInklusif($tglBerangkat, $tglKembali);
        if ($lamaHari <= 0) {
            throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.');
        }

        $rawTglDikeluarkan = trim((string) ($trip['tgl_dikeluarkan'] ?? ''));
        $tglDikeluarkan = $rawTglDikeluarkan !== '' ? $this->validateDateYmd($rawTglDikeluarkan) : $tglSpt;

        $maksud = trim((string) ($trip['maksud_perjalanan'] ?? ''));
        if ($maksud === '') {
            throw new InvalidArgumentException('Maksud perjalanan dinas wajib diisi.');
        }

        $nomorSpd = self::nullableTrimmed($trip['nomor_spd'] ?? null, 120);
        $dasarSpt = self::nullableTrimmed($trip['dasar_spt'] ?? null);
        $tembusanSpt = self::nullableTrimmed($trip['tembusan_spt'] ?? null);
        $lembarKe = self::nullableTrimmed($trip['lembar_ke'] ?? null, 30);
        $kodeNo = self::nullableTrimmed($trip['kode_no'] ?? null, 50);
        $alatAngkutan = self::nullableTrimmed($trip['alat_angkutan'] ?? null, 120);
        $tempatBerangkat = self::nullableTrimmed($trip['tempat_berangkat'] ?? null, 120);
        $tempatTujuan = self::nullableTrimmed($trip['tempat_tujuan'] ?? null, 150);
        $keteranganLain = self::nullableTrimmed($trip['keterangan_lain'] ?? null);

        $idPenomoran = isset($trip['id_penomoran']) && (int) $trip['id_penomoran'] > 0 ? (int) $trip['id_penomoran'] : null;
        $idSbuKota = isset($trip['id_sbu_kota']) && (int) $trip['id_sbu_kota'] > 0 ? (int) $trip['id_sbu_kota'] : null;
        $idMak = isset($trip['id_mak']) && (int) $trip['id_mak'] > 0 ? (int) $trip['id_mak'] : null;
        $idPejabatSpt = isset($trip['id_pejabat_spt']) && (int) $trip['id_pejabat_spt'] > 0 ? (int) $trip['id_pejabat_spt'] : null;
        $idPejabatPpk = isset($trip['id_pejabat_ppk']) && (int) $trip['id_pejabat_ppk'] > 0 ? (int) $trip['id_pejabat_ppk'] : null;
        $idPejabatBendahara = isset($trip['id_pejabat_bendahara']) && (int) $trip['id_pejabat_bendahara'] > 0 ? (int) $trip['id_pejabat_bendahara'] : null;

        $requestedStatus = isset($trip['status']) && trim((string) $trip['status']) !== ''
            ? strtolower(trim((string) $trip['status']))
            : null;
        if ($requestedStatus !== null && !in_array($requestedStatus, self::STATUS_LIST, true)) {
            throw new InvalidArgumentException('Status perjalanan dinas tidak valid.');
        }

        if ($pesertaRows === []) {
            throw new InvalidArgumentException('Minimal 1 pegawai peserta wajib ditambahkan.');
        }

        return $this->transaction(function (PDO $db) use (
            $existingId,
            $isAdminOverride,
            $jenisSpd,
            $kategori,
            $idPenomoran,
            $trip,
            $nomorSpd,
            $tglSpt,
            $dasarSpt,
            $tembusanSpt,
            $lembarKe,
            $kodeNo,
            $maksud,
            $alatAngkutan,
            $tempatBerangkat,
            $tempatTujuan,
            $idSbuKota,
            $tglBerangkat,
            $tglKembali,
            $lamaHari,
            $tglDikeluarkan,
            $idMak,
            $idPejabatSpt,
            $idPejabatPpk,
            $idPejabatBendahara,
            $keteranganLain,
            $requestedStatus,
            $pesertaRows,
            $userId
        ): int {
            $status = $requestedStatus ?? 'draft';

            if ($existingId > 0) {
                $chkStmt = $db->prepare('SELECT id_sppd, status FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
                $chkStmt->execute([$existingId]);
                $existingRow = $chkStmt->fetch();
                if (!is_array($existingRow)) {
                    throw new InvalidArgumentException('Data perjalanan dinas tidak ditemukan.');
                }

                $lockStmt = $db->prepare('SELECT id_sptjm FROM sppd_sptjm WHERE id_sppd = ? FOR UPDATE');
                $lockStmt->execute([$existingId]);
                if ($lockStmt->fetchColumn() !== false && !$isAdminOverride) {
                    throw new RuntimeException(
                        'Perjalanan dinas sudah terkunci karena SPTJM telah diterbitkan. Hanya Administrator yang dapat mengubah data ini.',
                        403
                    );
                }

                if ($requestedStatus === null) {
                    $status = (string) ($existingRow['status'] ?? 'draft');
                }
            }

            // Validate optional penomoran_surat link (reuse across trips is non-blocking)
            $nomorSpt = trim((string) ($trip['nomor_spt'] ?? ''));
            if ($idPenomoran !== null) {
                $pnStmt = $db->prepare('SELECT id_penomoran, nomor_surat, kategori FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
                $pnStmt->execute([$idPenomoran]);
                $pnRow = $pnStmt->fetch();
                if (!is_array($pnRow)) {
                    throw new InvalidArgumentException('Nomor surat yang dipilih tidak ditemukan di Penomoran Surat.');
                }
                if (strtolower(trim((string) ($pnRow['kategori'] ?? ''))) === 'surat masuk') {
                    throw new InvalidArgumentException('Surat Masuk tidak dapat digunakan sebagai Nomor SPT perjalanan dinas.');
                }
                if ($nomorSpt === '') {
                    $nomorSpt = trim((string) ($pnRow['nomor_surat'] ?? ''));
                }
            }

            if ($nomorSpt === '' || mb_strlen($nomorSpt) > 120) {
                throw new InvalidArgumentException('Nomor SPT wajib diisi (maksimal 120 karakter).');
            }

            // Validate optional SBU kota
            if ($idSbuKota !== null) {
                $sbuChk = $db->prepare('SELECT id_sbu FROM master_sbu WHERE id_sbu = ? LIMIT 1');
                $sbuChk->execute([$idSbuKota]);
                if ($sbuChk->fetchColumn() === false) {
                    throw new InvalidArgumentException('Tarif SBU kota tujuan tidak ditemukan.');
                }
            }

            // Validate optional MAK & capture snapshot
            $kodeAkunSnapshot = null;
            if ($idMak !== null) {
                $makStmt = $db->prepare('SELECT id_mak, kode_akun FROM master_akun_mak WHERE id_mak = ? LIMIT 1');
                $makStmt->execute([$idMak]);
                $makRow = $makStmt->fetch();
                if (!is_array($makRow)) {
                    throw new InvalidArgumentException('Akun/MAK yang dipilih tidak ditemukan.');
                }
                $kodeAkunSnapshot = (string) ($makRow['kode_akun'] ?? '');
            }

            // Validate optional pejabat IDs
            foreach (['Pejabat SPT' => $idPejabatSpt, 'PPK' => $idPejabatPpk, 'Bendahara' => $idPejabatBendahara] as $label => $pid) {
                if ($pid !== null) {
                    $pjChk = $db->prepare('SELECT id_pejabat FROM pejabat WHERE id_pejabat = ? LIMIT 1');
                    $pjChk->execute([$pid]);
                    if ($pjChk->fetchColumn() === false) {
                        throw new InvalidArgumentException("{$label} yang dipilih tidak ditemukan.");
                    }
                }
            }

            // Validate & calculate all participants server-side (ignore any client-sent totals)
            $normalizedPeserta = $this->normalizeAndCalculatePeserta($db, $jenisSpd, $lamaHari, $pesertaRows);
            $tripTotalBiaya = 0.0;
            foreach ($normalizedPeserta as $np) {
                $tripTotalBiaya = round($tripTotalBiaya + (float) $np['total_biaya'], 2);
            }

            if ($existingId > 0) {
                $upd = $db->prepare(
                    'UPDATE sppd_perjalanan SET
                        jenis_spd = ?, kategori_kegiatan = ?, id_penomoran = ?, nomor_spt = ?, nomor_spd = ?,
                        tgl_spt = ?, dasar_spt = ?, tembusan_spt = ?, lembar_ke = ?, kode_no = ?,
                        maksud_perjalanan = ?, alat_angkutan = ?, tempat_berangkat = ?, tempat_tujuan = ?,
                        id_sbu_kota = ?, tgl_berangkat = ?, tgl_kembali = ?, lama_hari = ?, tgl_dikeluarkan = ?,
                        id_mak = ?, kode_akun_snapshot = ?, id_pejabat_spt = ?, id_pejabat_ppk = ?,
                        id_pejabat_bendahara = ?, keterangan_lain = ?, total_biaya = ?, status = ?
                     WHERE id_sppd = ?'
                );
                $upd->execute([
                    $jenisSpd, $kategori, $idPenomoran, $nomorSpt, $nomorSpd,
                    $tglSpt, $dasarSpt, $tembusanSpt, $lembarKe, $kodeNo,
                    $maksud, $alatAngkutan, $tempatBerangkat, $tempatTujuan,
                    $idSbuKota, $tglBerangkat, $tglKembali, $lamaHari, $tglDikeluarkan,
                    $idMak, $kodeAkunSnapshot, $idPejabatSpt, $idPejabatPpk,
                    $idPejabatBendahara, $keteranganLain, $tripTotalBiaya, $status,
                    $existingId,
                ]);
                $idSppd = $existingId;
                $db->prepare('DELETE FROM sppd_peserta WHERE id_sppd = ?')->execute([$idSppd]);
            } else {
                $ins = $db->prepare(
                    'INSERT INTO sppd_perjalanan (
                        jenis_spd, kategori_kegiatan, id_penomoran, nomor_spt, nomor_spd,
                        tgl_spt, dasar_spt, tembusan_spt, lembar_ke, kode_no,
                        maksud_perjalanan, alat_angkutan, tempat_berangkat, tempat_tujuan,
                        id_sbu_kota, tgl_berangkat, tgl_kembali, lama_hari, tgl_dikeluarkan,
                        id_mak, kode_akun_snapshot, id_pejabat_spt, id_pejabat_ppk,
                        id_pejabat_bendahara, keterangan_lain, total_biaya, status, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $jenisSpd, $kategori, $idPenomoran, $nomorSpt, $nomorSpd,
                    $tglSpt, $dasarSpt, $tembusanSpt, $lembarKe, $kodeNo,
                    $maksud, $alatAngkutan, $tempatBerangkat, $tempatTujuan,
                    $idSbuKota, $tglBerangkat, $tglKembali, $lamaHari, $tglDikeluarkan,
                    $idMak, $kodeAkunSnapshot, $idPejabatSpt, $idPejabatPpk,
                    $idPejabatBendahara, $keteranganLain, $tripTotalBiaya, $status,
                    $userId > 0 ? $userId : null,
                ]);
                $idSppd = (int) $db->lastInsertId();
            }

            $insPeserta = $db->prepare(
                'INSERT INTO sppd_peserta (
                    id_sppd, id_pegawai, peran, urutan, nomor_spd_peserta, ikut_biaya,
                    id_sbu_tarif, jumlah_hari, jumlah_malam, uang_harian_satuan, uang_harian_total,
                    biaya_penginapan, biaya_transport, biaya_lain, total_biaya,
                    no_rekening_snapshot, nama_bank_snapshot, keterangan
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($normalizedPeserta as $np) {
                $insPeserta->execute([
                    $idSppd,
                    $np['id_pegawai'],
                    $np['peran'],
                    $np['urutan'],
                    $np['nomor_spd_peserta'],
                    $np['ikut_biaya'],
                    $np['id_sbu_tarif'],
                    $np['jumlah_hari'],
                    $np['jumlah_malam'],
                    $np['uang_harian_satuan'],
                    $np['uang_harian_total'],
                    $np['biaya_penginapan'],
                    $np['biaya_transport'],
                    $np['biaya_lain'],
                    $np['total_biaya'],
                    $np['no_rekening_snapshot'],
                    $np['nama_bank_snapshot'],
                    $np['keterangan'],
                ]);
            }

            return $idSppd;
        });
    }

    public function updateStatus(int $idSppd, string $status, bool $isAdminOverride = false): bool
    {
        if ($idSppd <= 0) {
            return false;
        }
        $normalized = strtolower(trim($status));
        if (!in_array($normalized, self::STATUS_LIST, true)) {
            throw new InvalidArgumentException('Status perjalanan dinas tidak valid.');
        }

        return $this->transaction(static function (PDO $db) use ($idSppd, $normalized, $isAdminOverride): bool {
            $stmt = $db->prepare('SELECT id_sppd FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
            $stmt->execute([$idSppd]);
            if ($stmt->fetchColumn() === false) {
                return false;
            }

            $lockStmt = $db->prepare('SELECT id_sptjm FROM sppd_sptjm WHERE id_sppd = ? FOR UPDATE');
            $lockStmt->execute([$idSppd]);
            if ($lockStmt->fetchColumn() !== false && !$isAdminOverride) {
                throw new RuntimeException(
                    'Perjalanan dinas sudah terkunci karena SPTJM telah diterbitkan. Hanya Administrator yang dapat mengubah status.',
                    403
                );
            }

            $upd = $db->prepare('UPDATE sppd_perjalanan SET status = ? WHERE id_sppd = ?');
            $upd->execute([$normalized, $idSppd]);
            return true;
        });
    }

    public function delete(int $idSppd, bool $isAdminOverride = false): bool
    {
        if ($idSppd <= 0) {
            return false;
        }

        return $this->transaction(static function (PDO $db) use ($idSppd, $isAdminOverride): bool {
            $stmt = $db->prepare('SELECT id_sppd FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
            $stmt->execute([$idSppd]);
            if ($stmt->fetchColumn() === false) {
                return false;
            }

            $lockStmt = $db->prepare('SELECT id_sptjm, tahun, nomor_urut FROM sppd_sptjm WHERE id_sppd = ? FOR UPDATE');
            $lockStmt->execute([$idSppd]);
            $sptjmRow = $lockStmt->fetch();
            if (is_array($sptjmRow)) {
                if (!$isAdminOverride) {
                    throw new RuntimeException(
                        'Perjalanan dinas sudah terkunci karena SPTJM telah diterbitkan. Hanya Administrator yang dapat menghapus data ini.',
                        403
                    );
                }

                // Preserve issued SPTJM sequence high-water mark before ON DELETE CASCADE removes sppd_sptjm
                $seqStmt = $db->prepare(
                    'INSERT INTO sppd_sptjm_sequences (tahun, last_urut)
                     VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE last_urut = GREATEST(last_urut, VALUES(last_urut))'
                );
                $seqStmt->execute([(int) $sptjmRow['tahun'], (int) $sptjmRow['nomor_urut']]);
            }

            $del = $db->prepare('DELETE FROM sppd_perjalanan WHERE id_sppd = ?');
            $del->execute([$idSppd]);
            return $del->rowCount() > 0;
        });
    }

    /**
     * Cek peringatan pagu MAK (non-blokir untuk operasi SAR darurat).
     * Mengembalikan array detail peringatan bila proyeksi serapan > pagu, atau null bila aman/tanpa pagu.
     *
     * @return array<string, mixed>|null
     */
    public function checkPaguWarning(int $idMak, float $nominalBaru, ?int $excludeSppdId = null): ?array
    {
        if ($idMak <= 0) {
            return null;
        }

        $makStmt = $this->db->prepare(
            'SELECT id_mak, kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran
             FROM master_akun_mak
             WHERE id_mak = ?
             LIMIT 1'
        );
        $makStmt->execute([$idMak]);
        $mak = $makStmt->fetch();
        if (!is_array($mak)) {
            return null;
        }

        $pagu = (float) $mak['pagu_anggaran'];
        if ($pagu <= 0.0) {
            return null;
        }

        $tahun = (int) $mak['tahun_anggaran'];
        $sql = "SELECT COALESCE(SUM(total_biaya), 0)
                FROM sppd_perjalanan
                WHERE id_mak = ?
                  AND status IN ('aktif', 'selesai')
                  AND YEAR(tgl_berangkat) = ?";
        $params = [$idMak, $tahun];
        if ($excludeSppdId !== null && $excludeSppdId > 0) {
            $sql .= ' AND id_sppd <> ?';
            $params[] = $excludeSppdId;
        }

        $sumStmt = $this->db->prepare($sql);
        $sumStmt->execute($params);
        $serapanSaatIni = (float) ($sumStmt->fetchColumn() ?: 0);
        $nominal = max(0.0, round($nominalBaru, 2));
        $proyeksi = round($serapanSaatIni + $nominal, 2);

        if ($proyeksi <= $pagu) {
            return null;
        }

        $selisih = round($proyeksi - $pagu, 2);
        $persen = round(($proyeksi / $pagu) * 100, 1);

        return [
            'over_pagu' => true,
            'id_mak' => (int) $mak['id_mak'],
            'kode_akun' => (string) $mak['kode_akun'],
            'kode_mak' => (string) $mak['kode_mak'],
            'uraian' => (string) $mak['uraian'],
            'tahun_anggaran' => $tahun,
            'pagu_anggaran' => $pagu,
            'serapan_saat_ini' => $serapanSaatIni,
            'nominal_baru' => $nominal,
            'proyeksi_serapan' => $proyeksi,
            'selisih_lebih' => $selisih,
            'persen_serapan' => $persen,
            'message' => sprintf(
                'Peringatan Pagu: Akun %s (%s) TA %d akan melebihi pagu sebesar Rp %s (proyeksi Rp %s dari pagu Rp %s). Data perjalanan tetap disimpan.',
                (string) $mak['kode_akun'],
                (string) $mak['kode_mak'],
                $tahun,
                number_format($selisih, 0, ',', '.'),
                number_format($proyeksi, 0, ',', '.'),
                number_format($pagu, 0, ',', '.')
            ),
        ];
    }

    /**
     * Validasi dan hitung ulang seluruh komponen biaya peserta di server.
     *
     * @param array<int, array<string, mixed>> $pesertaRows
     * @return array<int, array<string, mixed>>
     */
    private function normalizeAndCalculatePeserta(PDO $db, string $jenisSpd, int $lamaHari, array $pesertaRows): array
    {
        $seenPegawai = [];
        $rawList = [];
        $utamaCount = 0;

        foreach ($pesertaRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $idPegawai = (int) ($row['id_pegawai'] ?? 0);
            if ($idPegawai <= 0) {
                continue;
            }
            if (isset($seenPegawai[$idPegawai])) {
                throw new InvalidArgumentException('Pegawai yang sama tidak boleh ditambahkan lebih dari satu kali dalam satu perjalanan dinas.');
            }
            $seenPegawai[$idPegawai] = true;

            $peran = strtolower(trim((string) ($row['peran'] ?? 'pengikut')));
            if (!in_array($peran, ['utama', 'pengikut'], true)) {
                $peran = 'pengikut';
            }
            if ($peran === 'utama') {
                $utamaCount++;
            }

            $rawList[] = array_merge($row, [
                'id_pegawai' => $idPegawai,
                'peran' => $peran,
            ]);
        }

        if ($rawList === []) {
            throw new InvalidArgumentException('Minimal 1 pegawai peserta wajib dipilih.');
        }

        if ($utamaCount > 1) {
            throw new InvalidArgumentException('Setiap perjalanan dinas hanya boleh memiliki 1 Pegawai Utama.');
        }
        if ($utamaCount === 0) {
            $rawList[0]['peran'] = 'utama';
        }

        // Put utama first, preserve relative order for pengikut
        usort($rawList, static function (array $a, array $b): int {
            if ($a['peran'] === $b['peran']) {
                return 0;
            }
            return $a['peran'] === 'utama' ? -1 : 1;
        });

        $pegStmt = $db->prepare('SELECT id_pegawai, nama_lengkap, no_rekening, nama_bank FROM pegawai WHERE id_pegawai = ? LIMIT 1');
        $sbuChk = $db->prepare('SELECT id_sbu FROM master_sbu WHERE id_sbu = ? LIMIT 1');

        $result = [];
        $urutan = 1;
        foreach ($rawList as $item) {
            $idPegawai = (int) $item['id_pegawai'];
            $pegStmt->execute([$idPegawai]);
            $peg = $pegStmt->fetch();
            if (!is_array($peg)) {
                throw new InvalidArgumentException("Data pegawai (ID {$idPegawai}) tidak ditemukan.");
            }

            $idSbuTarif = isset($item['id_sbu_tarif']) && (int) $item['id_sbu_tarif'] > 0 ? (int) $item['id_sbu_tarif'] : null;
            if ($idSbuTarif !== null) {
                $sbuChk->execute([$idSbuTarif]);
                if ($sbuChk->fetchColumn() === false) {
                    throw new InvalidArgumentException("Tarif SBU peserta (ID {$idSbuTarif}) tidak ditemukan.");
                }
            }

            $ikutBiaya = self::parseFlag($item['ikut_biaya'] ?? 1);

            $jumlahHari = self::parseNonNegativeInt(
                $item['jumlah_hari'] ?? $lamaHari,
                $lamaHari,
                'Jumlah hari peserta'
            );
            $jumlahMalam = self::parseNonNegativeInt(
                $item['jumlah_malam'] ?? 0,
                0,
                'Jumlah malam peserta'
            );

            // Always validate non-negative money even when ikut_biaya === 0
            $uangHarianSatuan = MasterMakModel::parseMoney($item['uang_harian_satuan'] ?? 0, 'Uang harian satuan');
            $biayaPenginapan = MasterMakModel::parseMoney($item['biaya_penginapan'] ?? 0, 'Biaya penginapan');
            $biayaTransport = MasterMakModel::parseMoney($item['biaya_transport'] ?? 0, 'Biaya transport');
            $biayaLain = MasterMakModel::parseMoney($item['biaya_lain'] ?? 0, 'Biaya lain-lain');

            if ($ikutBiaya === 0) {
                $uangHarianSatuan = 0.0;
                $uangHarianTotal = 0.0;
                $biayaPenginapan = 0.0;
                $biayaTransport = 0.0;
                $biayaLain = 0.0;
                $rowTotal = 0.0;
            } else {
                $uangHarianTotal = round($jumlahHari * $uangHarianSatuan, 2);
                $rowTotal = round($uangHarianTotal + $biayaPenginapan + $biayaTransport + $biayaLain, 2);
            }

            $noRek = self::nullableTrimmed($item['no_rekening_snapshot'] ?? null, 50)
                ?? self::nullableTrimmed($peg['no_rekening'] ?? null, 50);
            $namaBank = self::nullableTrimmed($item['nama_bank_snapshot'] ?? null, 80)
                ?? self::nullableTrimmed($peg['nama_bank'] ?? null, 80);

            $result[] = [
                'id_pegawai' => $idPegawai,
                'peran' => $item['peran'],
                'urutan' => $urutan++,
                'nomor_spd_peserta' => self::nullableTrimmed($item['nomor_spd_peserta'] ?? null, 120),
                'ikut_biaya' => $ikutBiaya,
                'id_sbu_tarif' => $idSbuTarif,
                'jumlah_hari' => $jumlahHari,
                'jumlah_malam' => $jumlahMalam,
                'uang_harian_satuan' => $uangHarianSatuan,
                'uang_harian_total' => $uangHarianTotal,
                'biaya_penginapan' => $biayaPenginapan,
                'biaya_transport' => $biayaTransport,
                'biaya_lain' => $biayaLain,
                'total_biaya' => $rowTotal,
                'no_rekening_snapshot' => $noRek,
                'nama_bank_snapshot' => $namaBank,
                'keterangan' => self::nullableTrimmed($item['keterangan'] ?? null, 255),
            ];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateTripRow(array $row): array
    {
        $kat = (string) ($row['kategori_kegiatan'] ?? '');
        $jenis = (string) ($row['jenis_spd'] ?? '');
        $row['id_sppd'] = (int) $row['id_sppd'];
        $row['id_mak'] = $row['id_mak'] !== null ? (int) $row['id_mak'] : null;
        $row['lama_hari'] = (int) $row['lama_hari'];
        $row['total_biaya'] = (float) $row['total_biaya'];
        $row['jumlah_peserta'] = (int) ($row['jumlah_peserta'] ?? 0);
        $row['id_sptjm'] = isset($row['id_sptjm']) && $row['id_sptjm'] !== null ? (int) $row['id_sptjm'] : null;
        $row['nomor_sptjm'] = isset($row['nomor_sptjm']) && $row['nomor_sptjm'] !== null ? (string) $row['nomor_sptjm'] : null;
        $row['is_locked'] = ($row['id_sptjm'] !== null);
        $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
        $row['jenis_label'] = SPPD_JENIS_LABELS[$jenis] ?? $jenis;
        return $row;
    }

    private static function parseFlag(mixed $raw): int
    {
        if (is_bool($raw)) {
            return $raw ? 1 : 0;
        }
        $v = strtolower(trim((string) $raw));
        if (in_array($v, ['1', 'true', 'on', 'yes'], true)) {
            return 1;
        }
        return 0;
    }

    private static function parseNonNegativeInt(mixed $raw, int $default, string $label): int
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return $default;
        }
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if (!preg_match('/^-?\d+$/', $trimmed)) {
                throw new InvalidArgumentException("{$label} harus berupa bilangan bulat.");
            }
            $val = (int) $trimmed;
        } elseif (is_int($raw) || is_float($raw)) {
            $val = (int) $raw;
        } else {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        if ($val < 0) {
            throw new InvalidArgumentException("{$label} tidak boleh bernilai negatif.");
        }
        return $val;
    }

    private static function nullableTrimmed(mixed $raw, ?int $maxLen = null): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return null;
        }
        if ($maxLen !== null && mb_strlen($s) > $maxLen) {
            throw new InvalidArgumentException("Input teks melebihi batas maksimal {$maxLen} karakter.");
        }
        return $s;
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }

    private function validateDateYmd(string $date): string
    {
        $trimmed = trim($date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }
        [$y, $m, $d] = array_map('intval', explode('-', $trimmed));
        if (!checkdate($m, $d, $y)) {
            throw new InvalidArgumentException("Tanggal tidak valid: {$trimmed}");
        }
        return $trimmed;
    }
}
