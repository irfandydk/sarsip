<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('NumberingHelper')) {
    require_once $sarsipRoot . '/helpers/NumberingHelper.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('HariLiburModel')) {
    require_once $sarsipRoot . '/models/HariLiburModel.php';
}

final class CutiModel extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const DEFAULT_KLAS = 'KP.06';
    public const DEFAULT_UNIT = 'SARKDI';
    public const NOMOR_PATTERN = '{URUT3}/KP.06/{BULAN}/{UNIT}-{TAHUN}';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jenisAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id_jenis, nama_jenis, kuota_default FROM cuti_jenis ORDER BY id_jenis ASC'
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findJenis(int $idJenis): ?array
    {
        if ($idJenis <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT id_jenis, nama_jenis, kuota_default FROM cuti_jenis WHERE id_jenis = ? LIMIT 1'
        );
        $stmt->execute([$idJenis]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status']) && in_array((string) $filters['status'], [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED], true)) {
            $where[] = 'c.status = ?';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['id_jenis']) && (int) $filters['id_jenis'] > 0) {
            $where[] = 'c.id_jenis = ?';
            $params[] = (int) $filters['id_jenis'];
        }
        if (!empty($filters['id_pegawai']) && (int) $filters['id_pegawai'] > 0) {
            $where[] = 'c.id_pegawai = ?';
            $params[] = (int) $filters['id_pegawai'];
        }
        if (!empty($filters['tahun']) && (int) $filters['tahun'] > 1999) {
            $yr = (int) $filters['tahun'];
            $where[] = 'c.tgl_mulai >= ? AND c.tgl_mulai < ?';
            $params[] = sprintf('%04d-01-01', $yr);
            $params[] = sprintf('%04d-01-01', $yr + 1);
        }

        $sql = "SELECT c.*,
                    j.nama_jenis, j.kuota_default,
                    p.nama_lengkap, p.nip, p.jabatan, p.unit_kerja, p.no_hp, p.tmt_cpns, p.pangkat_golongan, p.status_kepegawaian,
                    COALESCE(NULLIF(pjpg.nama_lengkap, ''), pj.nama_lengkap) AS nama_pejabat,
                    COALESCE(NULLIF(pjpg.nip, ''), pj.nip) AS nip_pejabat,
                    COALESCE(NULLIF(pjpg.jabatan, ''), pj.jabatan) AS jabatan_pejabat,
                    COALESCE(NULLIF(atpg.nama_lengkap, ''), at.nama_lengkap) AS nama_atasan,
                    COALESCE(NULLIF(atpg.nip, ''), at.nip) AS nip_atasan,
                    COALESCE(NULLIF(atpg.jabatan, ''), at.jabatan) AS jabatan_atasan
                FROM cuti_permohonan c
                INNER JOIN cuti_jenis j ON c.id_jenis = j.id_jenis
                INNER JOIN pegawai p ON c.id_pegawai = p.id_pegawai
                LEFT JOIN pejabat pj ON c.id_pejabat = pj.id_pejabat
                LEFT JOIN pegawai pjpg ON pjpg.id_pegawai = pj.id_pegawai
                LEFT JOIN pejabat at ON c.id_atasan = at.id_pejabat
                LEFT JOIN pegawai atpg ON atpg.id_pegawai = at.id_pegawai";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.id_cuti DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT c.*,
                    j.nama_jenis, j.kuota_default,
                    p.nama_lengkap, p.nip, p.jabatan, p.unit_kerja, p.no_hp, p.tmt_cpns, p.pangkat_golongan, p.status_kepegawaian,
                    COALESCE(NULLIF(pjpg.nama_lengkap, ''), pj.nama_lengkap) AS nama_pejabat,
                    COALESCE(NULLIF(pjpg.nip, ''), pj.nip) AS nip_pejabat,
                    COALESCE(NULLIF(pjpg.jabatan, ''), pj.jabatan) AS jabatan_pejabat,
                    COALESCE(NULLIF(atpg.nama_lengkap, ''), at.nama_lengkap) AS nama_atasan,
                    COALESCE(NULLIF(atpg.nip, ''), at.nip) AS nip_atasan,
                    COALESCE(NULLIF(atpg.jabatan, ''), at.jabatan) AS jabatan_atasan
             FROM cuti_permohonan c
             INNER JOIN cuti_jenis j ON c.id_jenis = j.id_jenis
             INNER JOIN pegawai p ON c.id_pegawai = p.id_pegawai
             LEFT JOIN pejabat pj ON c.id_pejabat = pj.id_pejabat
             LEFT JOIN pegawai pjpg ON pjpg.id_pegawai = pj.id_pegawai
             LEFT JOIN pejabat at ON c.id_atasan = at.id_pejabat
             LEFT JOIN pegawai atpg ON atpg.id_pegawai = at.id_pegawai
             WHERE c.id_cuti = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Preview next yearly automatic SIC letter number using sargable date bounds.
     * Pattern: {URUT3}/KP.06/{BULAN}/{UNIT}-{TAHUN}
     *
     * @return array{nomor_urut: int, nomor_surat: string}
     */
    public function previewNextNomor(string $tgl, bool $forUpdate = false): array
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $cleanTgl = trim($tgl);
        try {
            $dt = $cleanTgl !== ''
                ? new DateTimeImmutable($cleanTgl, $tz)
                : new DateTimeImmutable('now', $tz);
        } catch (Throwable) {
            $dt = new DateTimeImmutable('now', $tz);
        }

        $tahun = (int) $dt->format('Y');
        $bulan = (int) $dt->format('n');
        $startBound = sprintf('%04d-01-01 00:00:00', $tahun);
        $endBound = sprintf('%04d-01-01 00:00:00', $tahun + 1);

        // K3-H01: counter tahunan terpusat di cuti_sequences (hindari gap-lock MAX + FOR UPDATE).
        try {
            $pdoSeq = $this->db;
            $selSeq = $pdoSeq->prepare('SELECT last_urut FROM cuti_sequences WHERE tahun = ?' . ($forUpdate ? ' FOR UPDATE' : ''));
            $selSeq->execute([$tahun]);
            $seqVal = $selSeq->fetchColumn();
            if ($seqVal === false) {
                $pdoSeq->prepare('INSERT IGNORE INTO cuti_sequences (tahun, last_urut) VALUES (?, 0)')->execute([$tahun]);
                $selSeq->execute([$tahun]);
                $seqVal = $selSeq->fetchColumn();
            }
            $seqLast = (int) ($seqVal ?: 0);
        } catch (Throwable) {
            $seqLast = 0;
        }
        $maxStmt = $this->db->prepare(
            'SELECT COALESCE(MAX(c.nomor_urut), 0) FROM cuti_permohonan c WHERE c.tgl_pengajuan >= ? AND c.tgl_pengajuan < ?'
        );
        $maxStmt->execute([$startBound, $endBound]);
        $maxUrut = (int) ($maxStmt->fetchColumn() ?: 0);
        $nextUrut = max($seqLast, $maxUrut) + 1;
        if ($forUpdate) {
            try {
                $this->db->prepare('UPDATE cuti_sequences SET last_urut = ? WHERE tahun = ?')->execute([$nextUrut, $tahun]);
            } catch (Throwable) {
            }
        }

        $settings = (new AppSettingModel($this->db))->get();
        $unit = strtoupper(trim((string) ($settings['kode_unit_pencipta'] ?? self::DEFAULT_UNIT)));
        if ($unit === '') {
            $unit = self::DEFAULT_UNIT;
        }

        $nomorSurat = NumberingHelper::formatPattern(self::NOMOR_PATTERN, [
            'URUT' => (string) $nextUrut,
            'URUT3' => str_pad((string) $nextUrut, 3, '0', STR_PAD_LEFT),
            'KLAS' => self::DEFAULT_KLAS,
            'BULAN' => DateHelper::bulanRomawi($bulan),
            'UNIT' => $unit,
            'TAHUN' => (string) $tahun,
        ]);

        return [
            'nomor_urut' => $nextUrut,
            'nomor_surat' => $nomorSurat,
        ];
    }

    /**
     * Read leave balance for display without inserting rows.
     *
     * @return array{sisa_n2: int, sisa_n1: int, sisa_n: int, id_saldo: ?int}
     */
    public function readSaldo(int $idPegawai, int $tahun): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_saldo, sisa_n2, sisa_n1, sisa_n FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ? LIMIT 1'
        );
        $stmt->execute([$idPegawai, $tahun]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            return [
                'id_saldo' => (int) $row['id_saldo'],
                'sisa_n2' => (int) $row['sisa_n2'],
                'sisa_n1' => (int) $row['sisa_n1'],
                'sisa_n' => (int) $row['sisa_n'],
            ];
        }

        $prevStmt = $this->db->prepare(
            'SELECT sisa_n, sisa_n1 FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ? LIMIT 1'
        );
        $prevStmt->execute([$idPegawai, $tahun - 1]);
        $prev = $prevStmt->fetch();

        // PPPK Paruh Waktu tidak memperoleh rollover N-1 / N-2 (KepmenPANRB 16/2025)
        $statusKey = $this->getPegawaiStatusKey($idPegawai);
        if ($statusKey === 'pppk_paruh_waktu') {
            return ['id_saldo' => null, 'sisa_n2' => 0, 'sisa_n1' => 0, 'sisa_n' => 12];
        }

        $rollover = is_array($prev)
            ? self::computeRollover((int) $prev['sisa_n'], (int) $prev['sisa_n1'])
            : self::computeRollover(null, null);

        return array_merge(['id_saldo' => null], $rollover);
    }

    private function getPegawaiStatusKey(int $idPegawai): string
    {
        if ($idPegawai <= 0) {
            return 'pns';
        }
        $st = $this->db->prepare('SELECT status_kepegawaian, nip, pangkat_golongan FROM pegawai WHERE id_pegawai = ? LIMIT 1');
        $st->execute([$idPegawai]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($p)) {
            return 'pns';
        }
        if (!class_exists('PegawaiModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PegawaiModel.php';
        }
        return PegawaiModel::normalizeStatus($p['status_kepegawaian'] ?? null, (string) ($p['nip'] ?? ''), (string) ($p['pangkat_golongan'] ?? ''));
    }

    private static function assertJenisAllowedForStatus(string $statusKey, string $namaJenis): void
    {
        if (!in_array($statusKey, ['pppk_penuh_waktu', 'pppk_paruh_waktu'], true)) {
            return;
        }
        $low = strtolower(trim($namaJenis));
        if (str_contains($low, 'cuti besar')) {
            throw new InvalidArgumentException('Pegawai PPPK tidak berhak atas Cuti Besar (Perka BKN 7/2022).');
        }
        if (str_contains($low, 'alasan penting')) {
            throw new InvalidArgumentException('Pegawai PPPK tidak berhak atas Cuti Karena Alasan Penting (Perka BKN 7/2022).');
        }
    }

    /**
     * Cek bentrok jadwal cuti terhadap perjalanan dinas E-SPPD aktif/selesai.
     *
     * @return array<string, mixed>|null
     */
    public function findSppdOverlap(int $idPegawai, string $tglMulai, string $tglSelesai): ?array
    {
        if ($idPegawai <= 0) {
            return null;
        }
        try {
            $st = $this->db->prepare(
                "SELECT s.id_sppd, s.nomor_spt, s.tgl_berangkat, s.tgl_kembali, s.status
                 FROM sppd_peserta sp
                 INNER JOIN sppd_perjalanan s ON s.id_sppd = sp.id_sppd
                 WHERE sp.id_pegawai = ?
                   AND s.status <> 'batal'
                   AND s.tgl_berangkat <= ?
                   AND s.tgl_kembali >= ?
                 ORDER BY s.tgl_berangkat ASC
                 LIMIT 1"
            );
            $st->execute([$idPegawai, $tglSelesai, $tglMulai]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Compute capped N-2/N-1 rollover from the previous year's balance.
     *
     * @return array{sisa_n2: int, sisa_n1: int, sisa_n: int}
     */
    private static function computeRollover(?int $prevN, ?int $prevN1): array
    {
        return [
            'sisa_n2' => $prevN1 !== null ? min(max(0, $prevN1), 6) : 0,
            'sisa_n1' => $prevN !== null ? min(max(0, $prevN), 6) : 0,
            'sisa_n' => 12,
        ];
    }

    /**
     * Ensure a cuti_saldo row exists for (id_pegawai, periode_tahun) and return it.
     *
     * @return array{id_saldo: int, sisa_n2: int, sisa_n1: int, sisa_n: int}
     */
    public function ensureSaldo(int $idPegawai, int $tahun, bool $forUpdate = false): array
    {
        if ($forUpdate) {
            // K3-H02: cek eksistensi tanpa lock agar tidak mengambil gap lock saat baris belum ada.
            $chk = $this->db->prepare(
                'SELECT id_saldo, sisa_n2, sisa_n1, sisa_n FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ? LIMIT 1'
            );
            $chk->execute([$idPegawai, $tahun]);
            $row = $chk->fetch();
            $seed = null;
            if (!is_array($row)) {
                $seed = $this->readSaldo($idPegawai, $tahun);
                // K3-H02: INSERT ... ON DUPLICATE KEY UPDATE mengambil X lock langsung.
                // INSERT IGNORE memberi S lock lalu SELECT FOR UPDATE upgrade S->X -> deadlock 1213.
                $this->db->prepare(
                    'INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE id_saldo = LAST_INSERT_ID(id_saldo)'
                )->execute([$idPegawai, $tahun, $seed['sisa_n2'], $seed['sisa_n1'], $seed['sisa_n']]);
            }
            // Baris dijamin ada; sekarang FOR UPDATE mengunci row eksisting (bukan gap).
            $lock = $this->db->prepare(
                'SELECT id_saldo, sisa_n2, sisa_n1, sisa_n FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ? LIMIT 1 FOR UPDATE'
            );
            $lock->execute([$idPegawai, $tahun]);
            $row = $lock->fetch();
            if (is_array($row)) {
                return [
                    'id_saldo' => (int) $row['id_saldo'],
                    'sisa_n2' => (int) $row['sisa_n2'],
                    'sisa_n1' => (int) $row['sisa_n1'],
                    'sisa_n' => (int) $row['sisa_n'],
                ];
            }
            // Fallback defensif bila baris gagal dibuat (mis. tanpa unique key).
            $seed = $seed ?? $this->readSaldo($idPegawai, $tahun);
            $this->db->prepare(
                'INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n) VALUES (?, ?, ?, ?, ?)'
            )->execute([$idPegawai, $tahun, $seed['sisa_n2'], $seed['sisa_n1'], $seed['sisa_n']]);
            return [
                'id_saldo' => (int) $this->db->lastInsertId(),
                'sisa_n2' => $seed['sisa_n2'],
                'sisa_n1' => $seed['sisa_n1'],
                'sisa_n' => $seed['sisa_n'],
            ];
        }

        $stmt = $this->db->prepare(
            'SELECT id_saldo, sisa_n2, sisa_n1, sisa_n FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ? LIMIT 1'
        );
        $stmt->execute([$idPegawai, $tahun]);
        $row = $stmt->fetch();

        if (is_array($row)) {
            return [
                'id_saldo' => (int) $row['id_saldo'],
                'sisa_n2' => (int) $row['sisa_n2'],
                'sisa_n1' => (int) $row['sisa_n1'],
                'sisa_n' => (int) $row['sisa_n'],
            ];
        }

        $seed = $this->readSaldo($idPegawai, $tahun);
        $this->db->prepare(
            'INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n2, sisa_n1, sisa_n) VALUES (?, ?, ?, ?, ?)'
        )->execute([$idPegawai, $tahun, $seed['sisa_n2'], $seed['sisa_n1'], $seed['sisa_n']]);
        return [
            'id_saldo' => (int) $this->db->lastInsertId(),
            'sisa_n2' => $seed['sisa_n2'],
            'sisa_n1' => $seed['sisa_n1'],
            'sisa_n' => $seed['sisa_n'],
        ];
    }

    /**
     * Find any existing leave request for the same employee overlapping [tglMulai, tglSelesai].
     *
     * @return array<string, mixed>|null
     */
    public function findOverlapping(
        int $idPegawai,
        string $tglMulai,
        string $tglSelesai,
        ?int $excludeCutiId = null,
        bool $forUpdate = false
    ): ?array {
        $sql = 'SELECT id_cuti, nomor_surat, tgl_mulai, tgl_selesai, status
                FROM cuti_permohonan
                WHERE id_pegawai = ?
                  AND tgl_mulai <= ?
                  AND tgl_selesai >= ?
                  AND status IN (\'pending\', \'approved\')';
        $params = [$idPegawai, $tglSelesai, $tglMulai];

        if ($excludeCutiId !== null && $excludeCutiId > 0) {
            $sql .= ' AND id_cuti <> ?';
            $params[] = $excludeCutiId;
        }
        $sql .= ' ORDER BY tgl_mulai ASC LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Create a pending leave request with auto-or-manual SIC numbering.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        if (!class_exists('PenomoranModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PenomoranModel.php';
        }
        return PenomoranModel::withLockRetry(function () use ($data): int {
            return $this->createInner($data);
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createInner(array $data): int
    {
        $idPegawai = (int) ($data['id_pegawai'] ?? 0);
        $idJenis = (int) ($data['id_jenis'] ?? 0);
        $idPejabat = self::nullableInt($data['id_pejabat'] ?? null);
        $idAtasan = self::nullableInt($data['id_atasan'] ?? null);
        $tglMulai = self::validateDate((string) ($data['tgl_mulai'] ?? ''), 'Tanggal mulai');
        $tglSelesai = self::validateDate((string) ($data['tgl_selesai'] ?? ''), 'Tanggal selesai');
        $alasan = trim((string) ($data['alasan'] ?? ''));
        $alamat = trim((string) ($data['alamat_selama_cuti'] ?? $data['alamat'] ?? ''));

        if ($idPegawai <= 0) {
            throw new InvalidArgumentException('Pegawai wajib dipilih.');
        }
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan cuti wajib diisi.');
        }
        if ($tglSelesai < $tglMulai) {
            throw new InvalidArgumentException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        $jenis = $this->findJenis($idJenis);
        if ($jenis === null) {
            throw new InvalidArgumentException('Jenis cuti tidak ditemukan.');
        }

        $pegStmt = $this->db->prepare('SELECT id_pegawai, tmt_cpns, nip, pangkat_golongan, status_kepegawaian FROM pegawai WHERE id_pegawai = ? LIMIT 1');
        $pegStmt->execute([$idPegawai]);
        $pegawai = $pegStmt->fetch();
        if (!is_array($pegawai)) {
            throw new InvalidArgumentException('Data pegawai tidak ditemukan.');
        }
        if (!class_exists('PegawaiModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PegawaiModel.php';
        }
        $pegStatusKey = PegawaiModel::normalizeStatus(
            $pegawai['status_kepegawaian'] ?? null,
            (string) ($pegawai['nip'] ?? ''),
            (string) ($pegawai['pangkat_golongan'] ?? '')
        );
        self::assertJenisAllowedForStatus($pegStatusKey, (string) ($jenis['nama_jenis'] ?? ''));
        if ($idPejabat !== null) {
            $chk = $this->db->prepare('SELECT COUNT(*) FROM pejabat WHERE id_pejabat = ?');
            $chk->execute([$idPejabat]);
            if ((int) $chk->fetchColumn() === 0) {
                throw new InvalidArgumentException('Pejabat penandatangan tidak ditemukan.');
            }
        }
        if ($idAtasan !== null) {
            $chk = $this->db->prepare('SELECT COUNT(*) FROM pejabat WHERE id_pejabat = ?');
            $chk->execute([$idAtasan]);
            if ((int) $chk->fetchColumn() === 0) {
                throw new InvalidArgumentException('Atasan langsung tidak ditemukan.');
            }
        }

        $liburDates = (new HariLiburModel($this->db))->allDates();
        $totalHari = DateHelper::hitungHariKerja($tglMulai, $tglSelesai, $liburDates);
        if ($totalHari <= 0) {
            throw new InvalidArgumentException('Rentang tanggal tidak memiliki hari kerja aktif.');
        }
        $namaJenisLower = strtolower((string) ($jenis['nama_jenis'] ?? ''));
        if (str_contains($namaJenisLower, 'alasan penting') && $totalHari > 30) {
            throw new InvalidArgumentException('Cuti Karena Alasan Penting maksimal 30 hari kerja.');
        }

        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $rawPengajuan = trim((string) ($data['tgl_pengajuan'] ?? ''));
        if ($rawPengajuan === '') {
            $tglPengajuan = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
        } else {
            try {
                $dtP = new DateTimeImmutable($rawPengajuan, $tz);
                $tglPengajuan = strlen($rawPengajuan) === 10
                    ? $dtP->format('Y-m-d') . ' ' . (new DateTimeImmutable('now', $tz))->format('H:i:s')
                    : $dtP->format('Y-m-d H:i:s');
            } catch (Throwable) {
                throw new InvalidArgumentException('Format tanggal pengajuan tidak valid.');
            }
        }

        $tahunCuti = (int) substr($tglMulai, 0, 4);
        $masaKerja = self::hitungMasaKerja(
            isset($pegawai['tmt_cpns']) ? (string) $pegawai['tmt_cpns'] : null,
            isset($pegawai['nip']) ? (string) $pegawai['nip'] : null,
            substr($tglPengajuan, 0, 10)
        );
        // K3-M13: masa kerja selalu dihitung di server (abaikan hidden input klien).
        $mkTahun = $masaKerja['tahun'];
        $mkBulan = $masaKerja['bulan'];

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $overlap = $this->findOverlapping($idPegawai, $tglMulai, $tglSelesai, null, true);
            if ($overlap !== null) {
                $ovNo = trim((string) ($overlap['nomor_surat'] ?? ''));
                $ovRange = DateHelper::formatIndo((string) $overlap['tgl_mulai']) . ' s.d. ' . DateHelper::formatIndo((string) $overlap['tgl_selesai']);
                throw new InvalidArgumentException(
                    'Tanggal cuti tumpang tindih dengan pengajuan lain'
                    . ($ovNo !== '' ? " ({$ovNo})" : '')
                    . " pada {$ovRange}."
                );
            }

            if (empty($data['ignore_sppd_overlap'])) {
                $sppdOv = $this->findSppdOverlap($idPegawai, $tglMulai, $tglSelesai);
                if ($sppdOv !== null) {
                    $spNo = trim((string) ($sppdOv['nomor_spt'] ?? '-'));
                    $spRange = DateHelper::formatIndo((string) $sppdOv['tgl_berangkat']) . ' s.d. ' . DateHelper::formatIndo((string) $sppdOv['tgl_kembali']);
                    throw new InvalidArgumentException(
                        "Tanggal cuti bentrok dengan perjalanan dinas E-SPPD ({$spNo}) pada {$spRange}."
                    );
                }
            }

            if ((int) ($jenis['kuota_default'] ?? 0) > 0) {
                $saldo = $this->ensureSaldo($idPegawai, $tahunCuti, true);
                $totalSisa = $saldo['sisa_n2'] + $saldo['sisa_n1'] + $saldo['sisa_n'];
                // Hitung hanya cuti pending yang memotong kuota (kuota_default > 0).
                $pendStmt = $this->db->prepare(
                    "SELECT COALESCE(SUM(cp.total_hari), 0)
                     FROM cuti_permohonan cp
                     INNER JOIN cuti_jenis cj ON cj.id_jenis = cp.id_jenis
                     WHERE cp.id_pegawai = ?
                       AND cp.status = 'pending'
                       AND YEAR(cp.tgl_mulai) = ?
                       AND cj.kuota_default > 0"
                );
                $pendStmt->execute([$idPegawai, $tahunCuti]);
                $pendingHari = (int) $pendStmt->fetchColumn();
                if ($totalHari + $pendingHari > $totalSisa) {
                    throw new RuntimeException("Kuota cuti tidak mencukupi (tersedia {$totalSisa} hari, diajukan {$totalHari} hari + {$pendingHari} hari pending).");
                }
            }

            $inputNomorClean = $this->cleanManualNomor((string) ($data['nomor_surat'] ?? ''));
            $previewNomor = trim((string) ($data['preview_nomor_surat'] ?? ''));
            $isExplicitManual = isset($data['nomor_manual'])
                && in_array(strtolower(trim((string) $data['nomor_manual'])), ['1', 'true', 'yes'], true);

            if ($isExplicitManual && $inputNomorClean !== '') {
                // K3-H01: nomor manual tidak menyentuh counter tahunan.
                $nomorSurat = $inputNomorClean;
                $nomorUrut = null;
            } else {
                $preview = $this->previewNextNomor($tglPengajuan, true);
                $useAutoNumber = (
                    $inputNomorClean === ''
                    || $inputNomorClean === $preview['nomor_surat']
                    || (!$isExplicitManual && $previewNomor !== '' && $inputNomorClean === $previewNomor)
                );
                if ($useAutoNumber) {
                    $nomorSurat = $preview['nomor_surat'];
                    $nomorUrut = $preview['nomor_urut'];
                } else {
                    $nomorSurat = $inputNomorClean;
                    $nomorUrut = null;
                }
            }
            if ($nomorSurat !== '') {
                $this->assertNomorUnik($nomorSurat, 0);
            }

            $ins = $this->db->prepare(
                'INSERT INTO cuti_permohonan (
                    id_pegawai, id_pejabat, id_atasan, id_jenis,
                    nomor_surat, nomor_urut, masa_kerja_tahun, masa_kerja_bulan,
                    tgl_pengajuan, tgl_mulai, tgl_selesai, total_hari,
                    alasan, alamat_selama_cuti, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $idPegawai,
                $idPejabat,
                $idAtasan,
                $idJenis,
                $nomorSurat,
                $nomorUrut,
                $mkTahun,
                $mkBulan,
                $tglPengajuan,
                $tglMulai,
                $tglSelesai,
                $totalHari,
                $alasan,
                $alamat,
                self::STATUS_PENDING,
            ]);
            $newId = (int) $this->db->lastInsertId();

            if ($startedTx) {
                $this->db->commit();
            }
            return $newId;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update a pending leave request. Approved rows are locked.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        if (!class_exists('PenomoranModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PenomoranModel.php';
        }
        return PenomoranModel::withLockRetry(function () use ($id, $data): bool {
            return $this->updateTx($id, $data);
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updateTx(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->prepare('SELECT * FROM cuti_permohonan WHERE id_cuti = ? FOR UPDATE');
            $lock->execute([$id]);
            $row = $lock->fetch();
            if (!is_array($row)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return false;
            }
            if ((string) $row['status'] !== self::STATUS_PENDING) {
                throw new RuntimeException('Hanya pengajuan berstatus pending yang dapat diubah.', 409);
            }
            $ok = $this->updateInner($id, $data);
            if ($startedTx) {
                $this->db->commit();
            }
            return $ok;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updateInner(int $id, array $data): bool
    {
        $old = $this->find($id);
        if ($old === null) {
            return false;
        }
        if ((string) $old['status'] !== self::STATUS_PENDING) {
            throw new RuntimeException('Hanya pengajuan berstatus pending yang dapat diubah.', 409);
        }

        $idJenis = array_key_exists('id_jenis', $data) ? (int) $data['id_jenis'] : (int) $old['id_jenis'];
        $idPejabat = array_key_exists('id_pejabat', $data) ? self::nullableInt($data['id_pejabat']) : self::nullableInt($old['id_pejabat']);
        $idAtasan = array_key_exists('id_atasan', $data) ? self::nullableInt($data['id_atasan']) : self::nullableInt($old['id_atasan']);
        $tglMulai = array_key_exists('tgl_mulai', $data)
            ? self::validateDate((string) $data['tgl_mulai'], 'Tanggal mulai')
            : (string) $old['tgl_mulai'];
        $tglSelesai = array_key_exists('tgl_selesai', $data)
            ? self::validateDate((string) $data['tgl_selesai'], 'Tanggal selesai')
            : (string) $old['tgl_selesai'];
        $alasan = array_key_exists('alasan', $data) ? trim((string) $data['alasan']) : (string) $old['alasan'];
        $alamat = array_key_exists('alamat_selama_cuti', $data)
            ? trim((string) $data['alamat_selama_cuti'])
            : (array_key_exists('alamat', $data) ? trim((string) $data['alamat']) : (string) ($old['alamat_selama_cuti'] ?? ''));

        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan cuti wajib diisi.');
        }
        if ($tglSelesai < $tglMulai) {
            throw new InvalidArgumentException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        $jenis = $this->findJenis($idJenis);
        if ($jenis === null) {
            throw new InvalidArgumentException('Jenis cuti tidak ditemukan.');
        }

        $liburDates = (new HariLiburModel($this->db))->allDates();
        $totalHari = DateHelper::hitungHariKerja($tglMulai, $tglSelesai, $liburDates);
        if ($totalHari <= 0) {
            throw new InvalidArgumentException('Rentang tanggal tidak memiliki hari kerja aktif.');
        }

        self::assertJenisAllowedForStatus($this->getPegawaiStatusKey((int) $old['id_pegawai']), (string) ($jenis['nama_jenis'] ?? ''));

        $overlap = $this->findOverlapping((int) $old['id_pegawai'], $tglMulai, $tglSelesai, $id, true);
        if ($overlap !== null) {
            $ovNo = trim((string) ($overlap['nomor_surat'] ?? ''));
            $ovRange = DateHelper::formatIndo((string) $overlap['tgl_mulai']) . ' s.d. ' . DateHelper::formatIndo((string) $overlap['tgl_selesai']);
            throw new InvalidArgumentException(
                'Tanggal cuti tumpang tindih dengan pengajuan lain'
                . ($ovNo !== '' ? " ({$ovNo})" : '')
                . " pada {$ovRange}."
            );
        }

        if (empty($data['ignore_sppd_overlap'])) {
            $sppdOv = $this->findSppdOverlap((int) $old['id_pegawai'], $tglMulai, $tglSelesai);
            if ($sppdOv !== null) {
                $spNo = trim((string) ($sppdOv['nomor_spt'] ?? '-'));
                $spRange = DateHelper::formatIndo((string) $sppdOv['tgl_berangkat']) . ' s.d. ' . DateHelper::formatIndo((string) $sppdOv['tgl_kembali']);
                throw new InvalidArgumentException(
                    "Tanggal cuti bentrok dengan perjalanan dinas E-SPPD ({$spNo}) pada {$spRange}."
                );
            }
        }

        if ((int) ($jenis['kuota_default'] ?? 0) > 0) {
            $tahunCutiUpd = (int) substr($tglMulai, 0, 4);
            $saldo = $this->ensureSaldo((int) $old['id_pegawai'], $tahunCutiUpd, true);
            $totalSisa = $saldo['sisa_n2'] + $saldo['sisa_n1'] + $saldo['sisa_n'];
            $pendStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(cp.total_hari), 0)
                 FROM cuti_permohonan cp
                 INNER JOIN cuti_jenis cj ON cj.id_jenis = cp.id_jenis
                 WHERE cp.id_pegawai = ?
                   AND cp.id_cuti <> ?
                   AND cp.status = 'pending'
                   AND YEAR(cp.tgl_mulai) = ?
                   AND cj.kuota_default > 0"
            );
            $pendStmt->execute([(int) $old['id_pegawai'], $id, $tahunCutiUpd]);
            $pendingHari = (int) $pendStmt->fetchColumn();
            if ($totalHari + $pendingHari > $totalSisa) {
                throw new RuntimeException("Kuota cuti tidak mencukupi (tersedia {$totalSisa} hari, diajukan {$totalHari} hari + {$pendingHari} hari pending).");
            }
        }

        $nomorSurat = (string) ($old['nomor_surat'] ?? '');
        $nomorUrut = $old['nomor_urut'] !== null ? (int) $old['nomor_urut'] : null;
        if (array_key_exists('nomor_surat', $data)) {
            $inputNo = $this->cleanManualNomor((string) $data['nomor_surat']);
            if ($inputNo !== '' && $inputNo !== $nomorSurat) {
                $this->assertNomorUnik($inputNo, $id);
                $nomorSurat = $inputNo;
                $nomorUrut = null;
            }
        }

        $stmt = $this->db->prepare(
            'UPDATE cuti_permohonan SET
                id_pejabat = ?,
                id_atasan = ?,
                id_jenis = ?,
                nomor_surat = ?,
                nomor_urut = ?,
                tgl_mulai = ?,
                tgl_selesai = ?,
                total_hari = ?,
                alasan = ?,
                alamat_selama_cuti = ?
             WHERE id_cuti = ? AND status = ?'
        );

        $ok = $stmt->execute([
            $idPejabat,
            $idAtasan,
            $idJenis,
            $nomorSurat,
            $nomorUrut,
            $tglMulai,
            $tglSelesai,
            $totalHari,
            $alasan,
            $alamat,
            $id,
            self::STATUS_PENDING,
        ]);
        if (!$ok) {
            return false;
        }
        $chk = $this->db->prepare('SELECT status FROM cuti_permohonan WHERE id_cuti = ? LIMIT 1');
        $chk->execute([$id]);
        return (string) ($chk->fetchColumn() ?: '') === self::STATUS_PENDING;
    }

    /**
     * Approve a pending leave request inside a DB transaction.
     * PDF file ($fileBukti) is OPTIONAL.
     * Deducts balance strictly in N-2 -> N-1 -> N order when kuota_default > 0.
     */
    public function approve(int $id, ?string $fileBukti = null, ?int $approvedBy = null): bool
    {
        if (!class_exists('PenomoranModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PenomoranModel.php';
        }
        return PenomoranModel::withLockRetry(function () use ($id, $fileBukti, $approvedBy): bool {
            return $this->approveInner($id, $fileBukti, $approvedBy);
        });
    }

    private function approveInner(int $id, ?string $fileBukti = null, ?int $approvedBy = null): bool
    {
        if ($id <= 0) {
            return false;
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('SELECT * FROM cuti_permohonan WHERE id_cuti = ? FOR UPDATE');
            $stmt->execute([$id]);
            $cuti = $stmt->fetch();

            if (!is_array($cuti)) {
                throw new RuntimeException('Data pengajuan cuti tidak ditemukan.', 404);
            }
            if ((string) $cuti['status'] !== self::STATUS_PENDING) {
                throw new RuntimeException('Hanya pengajuan berstatus menunggu (pending) yang dapat disetujui.', 409);
            }

            $jenis = $this->findJenis((int) $cuti['id_jenis']);
            $totalHari = (int) $cuti['total_hari'];
            $idPegawai = (int) $cuti['id_pegawai'];
            $tahunCuti = (int) substr((string) $cuti['tgl_mulai'], 0, 4);
            // K3-M08: hitung ulang total hari kerja dari kalender hari libur terbaru.
            $liburDates = (new HariLiburModel($this->db))->allDates();
            $recalcTotal = DateHelper::hitungHariKerja((string) $cuti['tgl_mulai'], (string) $cuti['tgl_selesai'], $liburDates);
            if ($recalcTotal > 0 && $recalcTotal !== $totalHari) {
                $totalHari = $recalcTotal;
                $this->db->prepare('UPDATE cuti_permohonan SET total_hari = ? WHERE id_cuti = ?')->execute([$totalHari, $id]);
            }

            $takeN2 = 0;
            $takeN1 = 0;
            $takeN = 0;
            $saldoSnapshot = $this->readSaldo($idPegawai, $tahunCuti);
            if ($jenis !== null && (int) ($jenis['kuota_default'] ?? 0) > 0 && $totalHari > 0) {
                $saldo = $this->ensureSaldo($idPegawai, $tahunCuti, true);
                $sisaN2 = $saldo['sisa_n2'];
                $sisaN1 = $saldo['sisa_n1'];
                $sisaN = $saldo['sisa_n'];
                $totalSisa = $sisaN2 + $sisaN1 + $sisaN;

                if ($totalHari > $totalSisa) {
                    throw new RuntimeException("Kuota cuti tidak mencukupi (tersedia {$totalSisa} hari, dibutuhkan {$totalHari} hari).");
                }

                $req = $totalHari;
                if ($sisaN2 > 0) {
                    $take = min($req, $sisaN2);
                    $sisaN2 -= $take;
                    $req -= $take;
                    $takeN2 = $take;
                }
                if ($req > 0 && $sisaN1 > 0) {
                    $take = min($req, $sisaN1);
                    $sisaN1 -= $take;
                    $req -= $take;
                    $takeN1 = $take;
                }
                if ($req > 0) {
                    $sisaN -= $req;
                    $takeN = $req;
                }

                $updSaldo = $this->db->prepare(
                    'UPDATE cuti_saldo SET sisa_n2 = ?, sisa_n1 = ?, sisa_n = ? WHERE id_saldo = ?'
                );
                $updSaldo->execute([$sisaN2, $sisaN1, $sisaN, $saldo['id_saldo']]);
                $saldoSnapshot = [
                    'sisa_n2' => $sisaN2,
                    'sisa_n1' => $sisaN1,
                    'sisa_n' => $sisaN,
                ];
            }

            $cleanFile = null;
            if ($fileBukti !== null && trim($fileBukti) !== '') {
                $cleanFile = basename(trim($fileBukti));
            }

            $upd = $this->db->prepare(
                'UPDATE cuti_permohonan
                 SET status = ?, file_bukti = ?, approved_by = ?, approved_at = NOW(),
                     dipotong_n2 = ?, dipotong_n1 = ?, dipotong_n = ?
                 WHERE id_cuti = ?'
            );
            $upd->execute([self::STATUS_APPROVED, $cleanFile, $approvedBy, $takeN2, $takeN1, $takeN, $id]);

            try {
                $snapJson = json_encode([
                    'sisa_n2' => (int) ($saldoSnapshot['sisa_n2'] ?? 0),
                    'sisa_n1' => (int) ($saldoSnapshot['sisa_n1'] ?? 0),
                    'sisa_n' => (int) ($saldoSnapshot['sisa_n'] ?? 0),
                ], JSON_UNESCAPED_UNICODE);
                $this->db->prepare('UPDATE cuti_permohonan SET saldo_snapshot_json = ? WHERE id_cuti = ?')->execute([$snapJson, $id]);
            } catch (Throwable) {
                // Safe fallback if migration 037 has not been applied yet
            }

            if ($startedTx) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Reject a pending leave request while keeping its record & SIC number audit trail intact.
     */
    public function reject(int $id, ?int $actorId = null): bool
    {
        if ($id <= 0) {
            return false;
        }
        $st = $this->db->prepare(
            'UPDATE cuti_permohonan
             SET status = ?, approved_by = ?, approved_at = NOW()
             WHERE id_cuti = ? AND status = ?'
        );
        $st->execute([self::STATUS_REJECTED, $actorId, $id, self::STATUS_PENDING]);
        return $st->rowCount() > 0;
    }

    /**
     * Delete a leave request (hard delete).
     * If previously approved and quota-bearing, refunds total_hari back to cuti_saldo.sisa_n.
     * Safely unlinks file_bukti from uploads/cuti/ after commit.
     */
    public function delete(int $id): bool
    {
        if (!class_exists('PenomoranModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/PenomoranModel.php';
        }
        return PenomoranModel::withLockRetry(function () use ($id): bool {
            return $this->deleteInner($id);
        });
    }

    private function deleteInner(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $fileToDelete = null;
        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare('SELECT * FROM cuti_permohonan WHERE id_cuti = ? FOR UPDATE');
            $stmt->execute([$id]);
            $old = $stmt->fetch();

            if (!is_array($old)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return false;
            }

            if ((string) $old['status'] === self::STATUS_APPROVED) {
                $jenis = $this->findJenis((int) $old['id_jenis']);
                $totalHari = (int) $old['total_hari'];
                if ($jenis !== null && (int) ($jenis['kuota_default'] ?? 0) > 0 && $totalHari > 0) {
                    $tahunCuti = (int) substr((string) $old['tgl_mulai'], 0, 4);
                    $saldo = $this->ensureSaldo((int) $old['id_pegawai'], $tahunCuti, true);
                    $dN2 = (int) ($old['dipotong_n2'] ?? 0);
                    $dN1 = (int) ($old['dipotong_n1'] ?? 0);
                    $dN = (int) ($old['dipotong_n'] ?? 0);
                    if ($dN2 + $dN1 + $dN > 0) {
                        // K3-H03: kembalikan tepat per bucket FIFO asal.
                        $updSaldo = $this->db->prepare(
                            'UPDATE cuti_saldo SET sisa_n2 = sisa_n2 + ?, sisa_n1 = sisa_n1 + ?, sisa_n = sisa_n + ? WHERE id_saldo = ?'
                        );
                        $updSaldo->execute([$dN2, $dN1, $dN, $saldo['id_saldo']]);
                    } else {
                        // Fallback baris legacy sebelum kolom bucket ada.
                        $updSaldo = $this->db->prepare(
                            'UPDATE cuti_saldo SET sisa_n = sisa_n + ? WHERE id_saldo = ?'
                        );
                        $updSaldo->execute([$totalHari, $saldo['id_saldo']]);
                    }
                }
            }

            if (!empty($old['file_bukti'])) {
                $fileToDelete = basename(trim((string) $old['file_bukti']));
            }

            try {
                $delDraft = $this->db->prepare(
                    "DELETE FROM document_canvas_drafts WHERE doc_type = 'cuti' AND ref_id = ?"
                );
                $delDraft->execute([$id]);
            } catch (Throwable) {
                // Ignore if drafts table absent in minimal fixture
            }

            $del = $this->db->prepare('DELETE FROM cuti_permohonan WHERE id_cuti = ?');
            $del->execute([$id]);

            if ($startedTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if ($fileToDelete !== null && $fileToDelete !== '' && !str_contains($fileToDelete, '..')) {
            $baseDir = defined('UPLOADS_DIR') ? (UPLOADS_DIR . '/cuti') : (dirname(__DIR__) . '/uploads/cuti');
            $realBase = realpath($baseDir);
            if ($realBase !== false) {
                $realFile = realpath($realBase . DIRECTORY_SEPARATOR . $fileToDelete);
                if (
                    $realFile !== false
                    && is_file($realFile)
                    && str_starts_with($realFile, rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                ) {
                    @unlink($realFile);
                }
            }
        }

        return true;
    }

    public function updateSaldo(int $idPegawai, int $tahun, int $sisaN, int $sisaN1, int $sisaN2): bool
    {
        if ($idPegawai <= 0 || $tahun < 2000 || $tahun > 2100) {
            throw new InvalidArgumentException('Pegawai atau tahun periode saldo tidak valid.');
        }
        $pegChk = $this->db->prepare('SELECT COUNT(*) FROM pegawai WHERE id_pegawai = ?');
        $pegChk->execute([$idPegawai]);
        if ((int) $pegChk->fetchColumn() === 0) {
            throw new InvalidArgumentException('Data pegawai tidak ditemukan.');
        }

        $n = max(0, $sisaN);
        $n1 = max(0, $sisaN1);
        $n2 = max(0, $sisaN2);

        $chk = $this->db->prepare(
            'SELECT id_saldo FROM cuti_saldo WHERE id_pegawai = ? AND periode_tahun = ? LIMIT 1'
        );
        $chk->execute([$idPegawai, $tahun]);
        $existingId = (int) ($chk->fetchColumn() ?: 0);

        if ($existingId > 0) {
            $stmt = $this->db->prepare(
                'UPDATE cuti_saldo SET sisa_n = ?, sisa_n1 = ?, sisa_n2 = ? WHERE id_saldo = ?'
            );
            return $stmt->execute([$n, $n1, $n2, $existingId]);
        }

        $stmt = $this->db->prepare(
            'INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n, sisa_n1, sisa_n2)
             VALUES (?, ?, ?, ?, ?)'
        );
        return $stmt->execute([$idPegawai, $tahun, $n, $n1, $n2]);
    }

    /**
     * Daftar tahun yang memiliki data cuti + tahun aktif (untuk dropdown tahun).
     *
     * @return list<int>
     */
    public function tahunTersedia(): array
    {
        $list = [(int) date('Y')];
        try {
            $rows = $this->db->query(
                'SELECT DISTINCT YEAR(tgl_mulai) AS thn FROM cuti_permohonan WHERE tgl_mulai IS NOT NULL ORDER BY thn DESC'
            )->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rows as $y) {
                $yi = (int) $y;
                if ($yi >= 2000 && $yi <= 2100) {
                    $list[] = $yi;
                }
            }
        } catch (Throwable) {
        }
        $list = array_values(array_unique($list));
        rsort($list);
        return $list;
    }

    /**
     * Rekap quota saldo + approved usage per jenis cuti.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rekapSaldo(int $tahun): array
    {
        $startBound = sprintf('%04d-01-01', $tahun);
        $endBound = sprintf('%04d-01-01', $tahun + 1);

        $stmt = $this->db->prepare(
            'SELECT p.id_pegawai, p.nama_lengkap, p.nip, p.jabatan, p.unit_kerja, p.tmt_cpns,
                    s.id_saldo,
                    s.sisa_n,
                    s.sisa_n1,
                    s.sisa_n2,
                    sp.sisa_n AS prev_n,
                    sp.sisa_n1 AS prev_n1
             FROM pegawai p
             LEFT JOIN cuti_saldo s ON p.id_pegawai = s.id_pegawai AND s.periode_tahun = ?
             LEFT JOIN cuti_saldo sp ON p.id_pegawai = sp.id_pegawai AND sp.periode_tahun = ?
             ORDER BY p.nama_lengkap ASC, p.id_pegawai ASC'
        );
        $stmt->execute([$tahun, $tahun - 1]);
        $rows = $stmt->fetchAll();

        $usedStmt = $this->db->prepare(
            "SELECT id_pegawai, id_jenis, COALESCE(SUM(total_hari), 0) AS terpakai
             FROM cuti_permohonan
             WHERE status = 'approved' AND tgl_mulai >= ? AND tgl_mulai < ?
             GROUP BY id_pegawai, id_jenis"
        );
        $usedStmt->execute([$startBound, $endBound]);
        $usage = [];
        foreach ($usedStmt->fetchAll() as $u) {
            $usage[(int) $u['id_pegawai']][(int) $u['id_jenis']] = (int) $u['terpakai'];
        }

        foreach ($rows as &$r) {
            $pid = (int) $r['id_pegawai'];
            if ($r['id_saldo'] !== null) {
                $r['sisa_n'] = (int) $r['sisa_n'];
                $r['sisa_n1'] = (int) $r['sisa_n1'];
                $r['sisa_n2'] = (int) $r['sisa_n2'];
            } else {
                $rollover = self::computeRollover(
                    $r['prev_n'] !== null ? (int) $r['prev_n'] : null,
                    $r['prev_n1'] !== null ? (int) $r['prev_n1'] : null
                );
                $r['sisa_n'] = $rollover['sisa_n'];
                $r['sisa_n1'] = $rollover['sisa_n1'];
                $r['sisa_n2'] = $rollover['sisa_n2'];
            }
            unset($r['prev_n'], $r['prev_n1']);
            $r['total_sisa'] = $r['sisa_n'] + $r['sisa_n1'] + $r['sisa_n2'];
            $r['usage'] = $usage[$pid] ?? [];
            $r['total_terpakai'] = array_sum($r['usage']);
        }
        unset($r);

        return $rows;
    }

    /**
     * Annual report summary with structured riwayat list (safe from raw HTML concatenation).
     *
     * @return array<int, array<string, mixed>>
     */
    public function laporanTahunan(int $tahun): array
    {
        $startBound = sprintf('%04d-01-01', $tahun);
        $endBound = sprintf('%04d-01-01', $tahun + 1);

        $rows = $this->rekapSaldo($tahun);

        $histStmt = $this->db->prepare(
            "SELECT c.id_cuti, c.id_pegawai, c.id_jenis, j.nama_jenis, c.tgl_mulai, c.tgl_selesai, c.total_hari, c.nomor_surat
             FROM cuti_permohonan c
             INNER JOIN cuti_jenis j ON j.id_jenis = c.id_jenis
             WHERE c.status = 'approved' AND c.tgl_mulai >= ? AND c.tgl_mulai < ?
             ORDER BY c.tgl_mulai ASC, c.id_cuti ASC"
        );
        $histStmt->execute([$startBound, $endBound]);
        $histMap = [];
        foreach ($histStmt->fetchAll() as $h) {
            $histMap[(int) $h['id_pegawai']][] = $h;
        }

        foreach ($rows as &$r) {
            $pid = (int) $r['id_pegawai'];
            $items = $histMap[$pid] ?? [];
            $tahunan = 0;
            $lainnya = 0;
            foreach ($items as $item) {
                if ((int) $item['id_jenis'] === 1) {
                    $tahunan += (int) $item['total_hari'];
                } else {
                    $lainnya += (int) $item['total_hari'];
                }
            }
            $r['tahunan_diambil'] = $tahunan;
            $r['lainnya_diambil'] = $lainnya;
            $r['riwayat'] = $items;
        }
        unset($r);

        return $rows;
    }

    /**
     * Dashboard metrics + 12-month approved series for Cuti pillar.
     *
     * @return array<string, mixed>
     */
    public function dashboardSummary(int $tahun): array
    {
        $startBound = sprintf('%04d-01-01', $tahun);
        $endBound = sprintf('%04d-01-01', $tahun + 1);

        $totalPegawai = (int) ($this->db->query('SELECT COUNT(*) FROM pegawai')->fetchColumn() ?: 0);
        $pending = (int) ($this->db->query(
            "SELECT COUNT(*)
             FROM cuti_permohonan c
             INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
             INNER JOIN cuti_jenis j ON j.id_jenis = c.id_jenis
             WHERE c.status = 'pending'"
        )->fetchColumn() ?: 0);

        $apvStmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM cuti_permohonan c
             INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
             INNER JOIN cuti_jenis j ON j.id_jenis = c.id_jenis
             WHERE c.status = 'approved' AND c.tgl_mulai >= ? AND c.tgl_mulai < ?"
        );
        $apvStmt->execute([$startBound, $endBound]);
        $approvedTahun = (int) ($apvStmt->fetchColumn() ?: 0);

        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
        $todayStmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM cuti_permohonan c
             INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
             INNER JOIN cuti_jenis j ON j.id_jenis = c.id_jenis
             WHERE c.status = 'approved' AND c.tgl_mulai <= ? AND c.tgl_selesai >= ?"
        );
        $todayStmt->execute([$today, $today]);
        $hariIni = (int) ($todayStmt->fetchColumn() ?: 0);

        $monthlyTotals = array_fill(0, 12, 0);
        $mStmt = $this->db->prepare(
            "SELECT MONTH(c.tgl_mulai) AS bulan, COUNT(*) AS jml
             FROM cuti_permohonan c
             INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
             INNER JOIN cuti_jenis j ON j.id_jenis = c.id_jenis
             WHERE c.status = 'approved' AND c.tgl_mulai >= ? AND c.tgl_mulai < ?
             GROUP BY MONTH(c.tgl_mulai)"
        );
        $mStmt->execute([$startBound, $endBound]);
        foreach ($mStmt->fetchAll() as $mr) {
            $idx = (int) $mr['bulan'] - 1;
            if ($idx >= 0 && $idx < 12) {
                $monthlyTotals[$idx] = (int) $mr['jml'];
            }
        }

        $recent = $this->db->query(
            'SELECT c.id_cuti, p.nama_lengkap, c.tgl_mulai, c.tgl_selesai, c.total_hari, c.status
             FROM cuti_permohonan c
             INNER JOIN pegawai p ON p.id_pegawai = c.id_pegawai
             INNER JOIN cuti_jenis j ON j.id_jenis = c.id_jenis
             ORDER BY c.id_cuti DESC
             LIMIT 5'
        )->fetchAll();

        return [
            'total_pegawai' => $totalPegawai,
            'cuti_pending' => $pending,
            'cuti_approved_tahun' => $approvedTahun,
            'cuti_hari_ini' => $hariIni,
            'monthly_totals' => $monthlyTotals,
            'recent_cuti' => $recent,
        ];
    }

    /**
     * Compute length of service from tmt_cpns with fallback to NIP YYYYMM (chars 8..13).
     *
     * @return array{tahun: int, bulan: int, label: string}
     */
    public static function hitungMasaKerja(?string $tmtCpns, ?string $nip, ?string $refDate = null): array
    {
        $dateStr = trim((string) ($tmtCpns ?? ''));
        if ($dateStr === '' || $dateStr === '0000-00-00') {
            $cleanNip = preg_replace('/\D/', '', (string) ($nip ?? '')) ?? '';
            if (strlen($cleanNip) >= 14) {
                $y = (int) substr($cleanNip, 8, 4);
                $m = (int) substr($cleanNip, 12, 2);
                if ($y >= 1950 && $y <= 2100 && $m >= 1 && $m <= 12) {
                    $dateStr = sprintf('%04d-%02d-01', $y, $m);
                }
            }
        }

        if ($dateStr === '') {
            return ['tahun' => 0, 'bulan' => 0, 'label' => '-'];
        }

        try {
            $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
            $tmt = new DateTimeImmutable($dateStr, $tz);
            $ref = ($refDate !== null && trim($refDate) !== '')
                ? new DateTimeImmutable(trim($refDate), $tz)
                : new DateTimeImmutable('now', $tz);
            if ($ref < $tmt) {
                return ['tahun' => 0, 'bulan' => 0, 'label' => '00 Tahun 00 Bulan'];
            }
            $diff = $tmt->diff($ref);
            return [
                'tahun' => (int) $diff->y,
                'bulan' => (int) $diff->m,
                'label' => str_pad((string) $diff->y, 2, '0', STR_PAD_LEFT) . ' Tahun '
                    . str_pad((string) $diff->m, 2, '0', STR_PAD_LEFT) . ' Bulan',
            ];
        } catch (Throwable) {
            return ['tahun' => 0, 'bulan' => 0, 'label' => '-'];
        }
    }

    /**
     * Build Word-Canvas document payload for doc_type='cuti'.
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function buildCanvasDocument(int $id, array $settings): array
    {
        $row = $this->find($id);
        if ($row === null) {
            throw new RuntimeException('Data pengajuan cuti tidak ditemukan.', 404);
        }

        $tahunCuti = (int) substr((string) ($row['tgl_mulai'] ?? date('Y-m-d')), 0, 4);
        $saldo = $this->readSaldo((int) $row['id_pegawai'], $tahunCuti);
        if (($row['status'] ?? '') === self::STATUS_APPROVED && !empty($row['saldo_snapshot_json'])) {
            $snap = json_decode((string) $row['saldo_snapshot_json'], true);
            if (is_array($snap) && isset($snap['sisa_n2'], $snap['sisa_n1'], $snap['sisa_n'])) {
                $saldo = [
                    'id_saldo' => $saldo['id_saldo'] ?? null,
                    'sisa_n2' => (int) $snap['sisa_n2'],
                    'sisa_n1' => (int) $snap['sisa_n1'],
                    'sisa_n' => (int) $snap['sisa_n'],
                ];
            }
        }
        $jenisList = $this->jenisAll();

        $masaKerja = self::hitungMasaKerja(
            isset($row['tmt_cpns']) ? (string) $row['tmt_cpns'] : null,
            isset($row['nip']) ? (string) $row['nip'] : null,
            substr((string) ($row['tgl_pengajuan'] ?? date('Y-m-d')), 0, 10)
        );
        if ($row['masa_kerja_tahun'] !== null && (int) $row['masa_kerja_tahun'] >= 0 && $masaKerja['label'] === '-') {
            $masaKerja['label'] = str_pad((string) ((int) $row['masa_kerja_tahun']), 2, '0', STR_PAD_LEFT)
                . ' Tahun ' . str_pad((string) ((int) ($row['masa_kerja_bulan'] ?? 0)), 2, '0', STR_PAD_LEFT) . ' Bulan';
        }

        $kota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';
        $rawNomor = trim((string) ($row['nomor_surat'] ?? ''));
        $nomorDokumen = $rawNomor !== '' ? 'SIC. ' . $rawNomor : 'SIC. -';
        $safeFileBase = 'Formulir_Cuti_' . ($rawNomor !== '' ? preg_replace('/[^A-Za-z0-9_-]+/', '_', $rawNomor) : $id);

        $jabatanPejabat = trim((string) ($row['jabatan_pejabat'] ?? '')) ?: trim((string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor'));
        $namaPejabat = trim((string) ($row['nama_pejabat'] ?? '')) ?: trim((string) ($settings['nama_pimpinan'] ?? ''));
        $nipPejabat = trim((string) ($row['nip_pejabat'] ?? '')) ?: trim((string) ($settings['nip_pimpinan'] ?? ''));

        $jabatanAtasan = trim((string) ($row['jabatan_atasan'] ?? '')) ?: 'Atasan Langsung';
        $namaAtasan = trim((string) ($row['nama_atasan'] ?? '')) ?: '................................';
        $nipAtasan = trim((string) ($row['nip_atasan'] ?? '')) ?: '........................';

        $lamaKalimat = sprintf(
            '%s %d selama %d Hari Kerja',
            (string) ($row['nama_jenis'] ?? 'Cuti'),
            $tahunCuti,
            (int) ($row['total_hari'] ?? 0)
        );

        $fields = [
            'title' => 'FORMULIR PERMINTAAN DAN PEMBERIAN CUTI',
            'nomor_dokumen' => $nomorDokumen,
            'tanggal_surat' => $kota . ', ' . DateHelper::formatIndo((string) ($row['tgl_pengajuan'] ?? '')),
            'kepada_yth' => 'Yth. ' . $jabatanPejabat,
            'kepada_kota' => strtoupper($kota),
            'pegawai_nama' => (string) ($row['nama_lengkap'] ?? '-'),
            'pegawai_nip' => (string) ($row['nip'] ?? '-'),
            'pegawai_jabatan' => (string) ($row['jabatan'] ?? '-'),
            'pegawai_masa_kerja' => $masaKerja['label'],
            'pegawai_unit_kerja' => (string) ($row['unit_kerja'] ?? (string) ($settings['nama_unit_kerja'] ?? '-')),
            'alasan' => (string) ($row['alasan'] ?? '-'),
            'lama_cuti_label' => $lamaKalimat,
            'tgl_mulai_label' => DateHelper::formatIndo((string) ($row['tgl_mulai'] ?? '')),
            'tgl_selesai_label' => DateHelper::formatIndo((string) ($row['tgl_selesai'] ?? '')),
            'catatan_n2_sisa' => (string) $saldo['sisa_n2'],
            'catatan_n2_ket' => '-',
            'catatan_n1_sisa' => (string) $saldo['sisa_n1'],
            'catatan_n1_ket' => '-',
            'catatan_n_sisa' => (string) $saldo['sisa_n'],
            'catatan_n_ket' => '-',
            'alamat_selama_cuti' => (string) ($row['alamat_selama_cuti'] ?? '-'),
            'no_hp' => (string) ($row['no_hp'] ?? '-'),
            'ttd_pemohon_nama' => (string) ($row['nama_lengkap'] ?? '-'),
            'ttd_pemohon_nip' => 'NIP. ' . ((string) ($row['nip'] ?? '-')),
            'ttd_atasan_jabatan' => $jabatanAtasan,
            'ttd_atasan_nama' => $namaAtasan,
            'ttd_atasan_nip' => 'NIP. ' . $nipAtasan,
            'ttd_pejabat_jabatan' => $jabatanPejabat,
            'ttd_pejabat_nama' => $namaPejabat !== '' ? $namaPejabat : '................................',
            'ttd_pejabat_nip' => 'NIP. ' . ($nipPejabat !== '' ? $nipPejabat : '........................'),
        ];

        // K3-L05: seed key opsional agar field dapat dipilih/di-style di Canvas.
        $selectedJenisId = (int) ($row['id_jenis'] ?? 0);
        for ($ci = 1; $ci <= 6; $ci++) {
            $fields['jenis_centang_' . $ci] = ($ci === $selectedJenisId) ? '✓' : '-';
        }
        for ($oi = 1; $oi <= 4; $oi++) {
            $fields['atasan_opt_' . $oi] = '';
            $fields['pejabat_opt_' . $oi] = '';
        }

        return [
            'title' => 'Formulir Permintaan & Pemberian Cuti',
            'back_url' => AppUrlHelper::url('?page=riwayat_cuti'),
            'orientation' => 'portrait',
            'can_edit' => ((string) ($row['status'] ?? '') !== self::STATUS_APPROVED),
            'partial' => 'kepegawaian/doc_cuti',
            'meta' => [
                'doc_label' => 'Formulir Cuti (SIC)',
                'nomor_dokumen' => $nomorDokumen,
                'nomor_raw' => $rawNomor,
                'filename' => $safeFileBase,
                'kota_instansi' => $kota,
                'tahun_cuti' => $tahunCuti,
                'selected_jenis_id' => (int) ($row['id_jenis'] ?? 0),
                'selected_jenis_nama' => (string) ($row['nama_jenis'] ?? ''),
            ],
            'fields' => $fields,
            'extra' => [
                'cuti' => $row,
                'saldo' => $saldo,
                'jenis_list' => $jenisList,
                'masa_kerja' => $masaKerja,
            ],
        ];
    }

    private function cleanManualNomor(string $no): string
    {
        $no = preg_replace('/[\x00-\x1F\x7F]/u', '', $no) ?? '';
        $no = trim($no);
        while (preg_match('/^SIC\.?\s*/i', $no) === 1) {
            $no = trim((string) preg_replace('/^SIC\.?\s*/i', '', $no));
        }
        return mb_substr($no, 0, 100, 'UTF-8');
    }

    private function assertNomorUnik(string $nomor, int $excludeId = 0): void
    {
        $sql = 'SELECT COUNT(*) FROM cuti_permohonan WHERE nomor_surat = ?';
        $params = [$nomor];
        if ($excludeId > 0) {
            $sql .= ' AND id_cuti <> ?';
            $params[] = $excludeId;
        }
        $st = $this->db->prepare($sql);
        $st->execute($params);
        if ((int) $st->fetchColumn() > 0) {
            throw new InvalidArgumentException('Nomor surat cuti sudah digunakan.');
        }
    }

    private static function validateDate(string $tgl, string $label): string
    {
        $clean = trim($tgl);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $clean, $m) !== 1 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new InvalidArgumentException("{$label} tidak valid (gunakan format YYYY-MM-DD).");
        }
        return $clean;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || (int) $value <= 0) {
            return null;
        }
        return (int) $value;
    }
}
