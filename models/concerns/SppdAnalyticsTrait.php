<?php
declare(strict_types=1);

trait SppdAnalyticsTrait
{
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
            "SELECT COALESCE(SUM(pagu_anggaran), 0) AS total_pagu,
                    COALESCE(SUM(CASE WHEN is_blokir = 1 THEN pagu_anggaran ELSE 0 END), 0) AS total_blokir
             FROM master_akun_mak
             WHERE tahun_anggaran = ? AND is_active = 1 AND kode_mak LIKE '5241%'"
        );
        $paguStmt->execute([$validTahun]);
        $paguRow = $paguStmt->fetch() ?: [];
        $totalPagu = (float) ($paguRow['total_pagu'] ?? 0);
        $totalPaguBlokir = (float) ($paguRow['total_blokir'] ?? 0);
        $totalPaguEfektif = max(0.0, round($totalPagu - $totalPaguBlokir, 2));

        $totalSerapan = (float) ($summary['total_serapan'] ?? 0);

        $breakdownMekanisme = [];
        foreach (SPPD_MEKANISME as $mekKey) {
            $breakdownMekanisme[$mekKey] = [
                'mekanisme' => $mekKey,
                'label' => SPPD_MEKANISME_LABELS[$mekKey] ?? $mekKey,
                'jumlah' => 0,
                'serapan' => 0.0,
            ];
        }
        $breakdownMekanisme['belum_ditentukan'] = [
            'mekanisme' => 'belum_ditentukan',
            'label' => 'Belum Ditentukan',
            'jumlah' => 0,
            'serapan' => 0.0,
        ];

        $mekStmt = $this->db->prepare(
            "SELECT COALESCE(NULLIF(TRIM(mekanisme_pembayaran), ''), 'belum_ditentukan') AS mek,
                    COUNT(*) AS jumlah,
                    COALESCE(SUM(total_biaya), 0) AS serapan
             FROM sppd_perjalanan
             WHERE YEAR(tgl_berangkat) = ?
               AND status IN ('aktif','selesai')
             GROUP BY mek"
        );
        $mekStmt->execute([$validTahun]);
        foreach ($mekStmt->fetchAll() as $row) {
            $mKey = (string) ($row['mek'] ?? 'belum_ditentukan');
            if (!isset($breakdownMekanisme[$mKey])) {
                $mKey = 'belum_ditentukan';
            }
            $breakdownMekanisme[$mKey]['jumlah'] += (int) $row['jumlah'];
            $breakdownMekanisme[$mKey]['serapan'] = round($breakdownMekanisme[$mKey]['serapan'] + (float) $row['serapan'], 2);
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
        if (!class_exists('SppdArsipModel')) {
            require_once $root . '/models/SppdArsipModel.php';
        }
        $pipelineSummary = (new SppdArsipModel($this->db))->pipelineSummary($validTahun);

        $makCountStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM master_akun_mak WHERE tahun_anggaran = ? AND is_active = 1 AND kode_mak LIKE '5241%'"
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
               AND m.tahun_anggaran = ?
               AND m.is_active = 1
               AND m.kode_mak LIKE '5241%'"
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
            'breakdown_mekanisme' => $breakdownMekanisme,
            'pipeline_summary' => $pipelineSummary,
            'monthly_serapan' => $monthlySerapan,
            'total_pagu' => $totalPagu,
            'total_pagu_blokir' => $totalPaguBlokir,
            'total_pagu_efektif' => $totalPaguEfektif,
            'sisa_pagu' => $totalPagu > 0.0 ? ($totalPagu - $totalSerapan) : null,
            'sisa_pagu_efektif' => $totalPagu > 0.0 ? ($totalPaguEfektif - $totalSerapan) : null,
            'over_pagu' => ($totalPagu > 0.0 && $totalSerapan > $totalPagu),
            'total_mak' => $totalMak,
            'total_sbu' => $totalSbu,
        ];
    }

    /**
     * Map active/completed trips grouped by id_mak for the DIPA Slide-Over Detail Drawer.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function tripsByMakForYear(int $tahun): array
    {
        $validTahun = $this->validateTahun($tahun);
        $stmt = $this->db->prepare(
            "SELECT sp.id_sppd, sp.id_mak, sp.nomor_spt, sp.maksud_perjalanan, sp.tempat_tujuan,
                    sp.tgl_berangkat, sp.tgl_kembali, sp.status, sp.mekanisme_pembayaran,
                    sp.total_biaya, sj.nomor_sptjm,
                    (SELECT MAX(CASE b.jenis_dokumen WHEN 'sp2d' THEN 3 WHEN 'spm' THEN 2 WHEN 'spp' THEN 1 ELSE 0 END)
                     FROM sppd_arsip_dokumen b WHERE b.id_sppd = sp.id_sppd) AS pipeline_stage,
                    (SELECT b2.nomor_dokumen
                     FROM sppd_arsip_dokumen b2
                     WHERE b2.id_sppd = sp.id_sppd AND b2.jenis_dokumen = 'sp2d'
                     ORDER BY b2.urutan ASC, b2.id_berkas ASC
                     LIMIT 1) AS nomor_sp2d
             FROM sppd_perjalanan sp
             LEFT JOIN sppd_sptjm sj ON sj.id_sppd = sp.id_sppd
             WHERE YEAR(sp.tgl_berangkat) = ?
               AND sp.status IN ('aktif','selesai')
               AND sp.id_mak IS NOT NULL
             ORDER BY sp.tgl_berangkat DESC, sp.id_sppd DESC"
        );
        $stmt->execute([$validTahun]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $idMak = (int) $row['id_mak'];
            $mek = isset($row['mekanisme_pembayaran']) && trim((string) $row['mekanisme_pembayaran']) !== ''
                ? (string) $row['mekanisme_pembayaran']
                : null;
            $stage = (int) ($row['pipeline_stage'] ?? 0);
            $map[$idMak][] = [
                'id_sppd' => (int) $row['id_sppd'],
                'nomor_spt' => (string) ($row['nomor_spt'] ?? '-'),
                'maksud_perjalanan' => (string) ($row['maksud_perjalanan'] ?? ''),
                'tempat_tujuan' => (string) ($row['tempat_tujuan'] ?? ''),
                'tgl_berangkat' => (string) ($row['tgl_berangkat'] ?? ''),
                'tgl_kembali' => (string) ($row['tgl_kembali'] ?? ''),
                'status' => (string) ($row['status'] ?? 'aktif'),
                'mekanisme_pembayaran' => $mek,
                'mekanisme_label' => ($mek !== null && isset(SPPD_MEKANISME_LABELS[$mek]))
                    ? SPPD_MEKANISME_LABELS[$mek]
                    : 'Belum Ditentukan',
                'total_biaya' => (float) ($row['total_biaya'] ?? 0),
                'nomor_sptjm' => isset($row['nomor_sptjm']) ? (string) $row['nomor_sptjm'] : null,
                'pipeline_stage' => $stage,
                'nomor_sp2d' => isset($row['nomor_sp2d']) ? (string) $row['nomor_sp2d'] : null,
            ];
        }
        return $map;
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
}
