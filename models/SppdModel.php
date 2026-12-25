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
        $totalMak = (int) ($this->db->query('SELECT COUNT(*) FROM master_akun_mak WHERE is_active = 1')->fetchColumn() ?: 0);
        $totalSbu = (int) ($this->db->query('SELECT COUNT(*) FROM master_sbu WHERE is_active = 1')->fetchColumn() ?: 0);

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
                       (SELECT COUNT(*) FROM sppd_peserta ps WHERE ps.id_sppd = sp.id_sppd) AS jumlah_peserta,
                       (SELECT pg.nama_lengkap
                        FROM sppd_peserta ps2
                        INNER JOIN pegawai pg ON pg.id_pegawai = ps2.id_pegawai
                        WHERE ps2.id_sppd = sp.id_sppd AND ps2.peran = 'utama'
                        ORDER BY ps2.urutan ASC
                        LIMIT 1) AS nama_utama
                FROM sppd_perjalanan sp
                LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak";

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
        $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
        $row['jenis_label'] = SPPD_JENIS_LABELS[$jenis] ?? $jenis;
        return $row;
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
