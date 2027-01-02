<?php
declare(strict_types=1);

final class MasterMakModel extends Model
{
    public const SCOPE_ALL = 'all';
    public const SCOPE_PERJADIN = 'perjadin';
    public const SCOPE_NON_PERJADIN = 'non_perjadin';

    private const SELECT_COLUMNS = 'id_mak, kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active, created_at,
        kode_program, uraian_program, kode_kegiatan, uraian_kegiatan,
        kode_kro, uraian_kro, kode_ro, uraian_ro,
        kode_komponen, uraian_komponen, kode_subkomponen, uraian_subkomponen,
        sumber_alokasi, sumber_dana, is_blokir, detil_json';

    private const RKKS_TEXT_LIMITS = [
        'kode_program' => 30,
        'uraian_program' => 255,
        'kode_kegiatan' => 20,
        'uraian_kegiatan' => 255,
        'kode_kro' => 30,
        'uraian_kro' => 255,
        'kode_ro' => 40,
        'uraian_ro' => 255,
        'kode_komponen' => 20,
        'uraian_komponen' => 255,
        'kode_subkomponen' => 20,
        'uraian_subkomponen' => 255,
        'sumber_alokasi' => 150,
        'sumber_dana' => 30,
    ];

    public static function parseMoney(mixed $raw, string $label = 'Nominal'): float
    {
        if (is_int($raw) || is_float($raw)) {
            $val = (float) $raw;
            if (!is_finite($val) || $val < 0) {
                throw new InvalidArgumentException("{$label} tidak boleh bernilai negatif.");
            }
            return round($val, 2);
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return 0.0;
        }

        // Strip leading currency prefix (Rp, Rp., IDR) and whitespace, then reject any unexpected characters (e.g. 1e5, abc)
        $cleaned = preg_replace('/^(?:Rp\.?|IDR)\s*/i', '', $str) ?? $str;
        $cleaned = preg_replace('/\s+/', '', $cleaned) ?? '';
        if ($cleaned === '' || $cleaned === '-') {
            throw new InvalidArgumentException("{$label} harus berupa angka yang valid.");
        }
        if (preg_match('/^-?[\d.,]+$/', $cleaned) !== 1) {
            throw new InvalidArgumentException("{$label} harus berupa angka yang valid.");
        }
        if (str_starts_with($cleaned, '-')) {
            throw new InvalidArgumentException("{$label} tidak boleh bernilai negatif.");
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned) === 1) {
            $normalized = str_replace(['.', ','], ['', '.'], $cleaned);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $cleaned) === 1) {
            $normalized = str_replace(',', '.', $cleaned);
        } else {
            $normalized = str_replace(',', '', $cleaned);
        }

        if (!is_numeric($normalized)) {
            throw new InvalidArgumentException("{$label} harus berupa angka yang valid.");
        }

        $val = (float) $normalized;
        if (!is_finite($val) || $val < 0) {
            throw new InvalidArgumentException("{$label} tidak boleh bernilai negatif.");
        }

        return round($val, 2);
    }

    public static function isPerjalananDinasKode(string $kodeMak): bool
    {
        return str_starts_with(trim($kodeMak), '5241');
    }

    public static function isGajiKode(string $kodeMak): bool
    {
        return str_starts_with(trim($kodeMak), '51');
    }

    private static function scopeSqlClause(string $scope, string $alias = ''): string
    {
        $p = $alias !== '' ? ($alias . '.') : '';
        return match ($scope) {
            self::SCOPE_PERJADIN => "{$p}kode_mak LIKE '5241%'",
            self::SCOPE_NON_PERJADIN => "({$p}kode_mak NOT LIKE '5241%' AND {$p}kode_mak NOT LIKE '51%')",
            default => '',
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $onlyActive = false, string $scope = self::SCOPE_ALL): array
    {
        $wheres = [];
        if ($onlyActive) {
            $wheres[] = 'is_active = 1';
        }
        $scopeSql = self::scopeSqlClause($scope);
        if ($scopeSql !== '') {
            $wheres[] = $scopeSql;
        }
        $sql = 'SELECT ' . self::SELECT_COLUMNS . ' FROM master_akun_mak';
        if ($wheres !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $wheres);
        }
        $sql .= ' ORDER BY tahun_anggaran DESC, kode_akun ASC, id_mak ASC';

        $rows = $this->db->query($sql)->fetchAll();
        return array_map([self::class, 'hydrateRow'], $rows);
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
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM master_akun_mak
             WHERE id_mak = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return self::hydrateRow($row);
    }

    /**
     * Hitung realisasi/serapan per MAK untuk tahun anggaran tertentu dari SPPD dan Pengadaan.
     * Menggunakan subquery agregat terpisah agar tidak terjadi duplikasi kartesian.
     * - SPPD: HANYA status 'aktif' atau 'selesai' ('draft' dan 'batal' dikecualikan).
     * - Pengadaan: HANYA kontrak aktif (deleted_at IS NULL) yang memiliki id_mak.
     *
     * @return array<int, array<string, mixed>>
     */
    public function serapanByMak(int $tahun, string $scope = self::SCOPE_ALL): array
    {
        $validTahun = $this->validateTahun($tahun);
        $wheres = ['m.tahun_anggaran = ?'];
        $scopeSql = self::scopeSqlClause($scope, 'm');
        if ($scopeSql !== '') {
            $wheres[] = $scopeSql;
        }

        $sql = "SELECT m.id_mak, m.kode_akun, m.kode_mak, m.uraian, m.tahun_anggaran, m.pagu_anggaran, m.is_active,
                       m.kode_program, m.uraian_program, m.kode_kegiatan, m.uraian_kegiatan,
                       m.kode_kro, m.uraian_kro, m.kode_ro, m.uraian_ro,
                       m.kode_komponen, m.uraian_komponen, m.kode_subkomponen, m.uraian_subkomponen,
                       m.sumber_alokasi, m.sumber_dana, m.is_blokir, m.detil_json,
                       COALESCE(sp_agg.serapan_sppd, 0) AS serapan_sppd,
                       COALESCE(sp_agg.jumlah_sppd, 0) AS jumlah_sppd,
                       COALESCE(pk_agg.serapan_pengadaan, 0) AS serapan_pengadaan,
                       COALESCE(pk_agg.jumlah_kontrak, 0) AS jumlah_kontrak
                FROM master_akun_mak m
                LEFT JOIN (
                    SELECT id_mak,
                           SUM(total_biaya) AS serapan_sppd,
                           COUNT(*) AS jumlah_sppd
                    FROM sppd_perjalanan
                    WHERE status IN ('aktif', 'selesai')
                      AND YEAR(tgl_berangkat) = ?
                      AND id_mak IS NOT NULL
                    GROUP BY id_mak
                ) sp_agg ON sp_agg.id_mak = m.id_mak
                LEFT JOIN (
                    SELECT id_mak,
                           SUM(nilai_kontrak) AS serapan_pengadaan,
                           COUNT(*) AS jumlah_kontrak
                    FROM pengadaan_kontrak
                    WHERE deleted_at IS NULL
                      AND YEAR(COALESCE(tanggal_kontrak, created_at)) = ?
                      AND id_mak IS NOT NULL
                    GROUP BY id_mak
                ) pk_agg ON pk_agg.id_mak = m.id_mak
                WHERE " . implode(' AND ', $wheres) . "
                ORDER BY m.kode_akun ASC, m.id_mak ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$validTahun, $validTahun, $validTahun]);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $row = self::hydrateRow($row);
            $pagu = (float) $row['pagu_anggaran'];
            $serapanSppd = (float) ($row['serapan_sppd'] ?? 0);
            $serapanPengadaan = (float) ($row['serapan_pengadaan'] ?? 0);
            $serapan = round($serapanSppd + $serapanPengadaan, 2);
            $row['serapan_sppd'] = $serapanSppd;
            $row['jumlah_sppd'] = (int) ($row['jumlah_sppd'] ?? 0);
            $row['serapan_pengadaan'] = $serapanPengadaan;
            $row['jumlah_kontrak'] = (int) ($row['jumlah_kontrak'] ?? 0);
            $row['total_serapan'] = $serapan;
            $row['sisa_pagu'] = $pagu - $serapan;
            $row['over_pagu'] = ($pagu > 0.0 && $serapan > $pagu);
            $row['persen_serapan'] = $pagu > 0.0 ? round(($serapan / $pagu) * 100, 1) : 0.0;
            return $row;
        }, $rows);
    }

    /**
     * Peta pagu & realisasi seluruh MAK aktif dalam 1 query agregat (menghindari N+1 per tahun).
     *
     * @return array<int, array{pagu: float, serapan: float, serapan_sppd: float, serapan_pengadaan: float, tahun: int}>
     */
    public function serapanAllActive(string $scope = self::SCOPE_ALL): array
    {
        $wheres = ['m.is_active = 1'];
        $scopeSql = self::scopeSqlClause($scope, 'm');
        if ($scopeSql !== '') {
            $wheres[] = $scopeSql;
        }

        $sql = "SELECT m.id_mak, m.tahun_anggaran, m.pagu_anggaran,
                       COALESCE(sp_agg.serapan_sppd, 0) AS serapan_sppd,
                       COALESCE(pk_agg.serapan_pengadaan, 0) AS serapan_pengadaan
                FROM master_akun_mak m
                LEFT JOIN (
                    SELECT id_mak, YEAR(tgl_berangkat) AS thn, SUM(total_biaya) AS serapan_sppd
                    FROM sppd_perjalanan
                    WHERE status IN ('aktif', 'selesai') AND id_mak IS NOT NULL
                    GROUP BY id_mak, YEAR(tgl_berangkat)
                ) sp_agg ON sp_agg.id_mak = m.id_mak AND sp_agg.thn = m.tahun_anggaran
                LEFT JOIN (
                    SELECT id_mak, YEAR(COALESCE(tanggal_kontrak, created_at)) AS thn, SUM(nilai_kontrak) AS serapan_pengadaan
                    FROM pengadaan_kontrak
                    WHERE deleted_at IS NULL AND id_mak IS NOT NULL
                    GROUP BY id_mak, YEAR(COALESCE(tanggal_kontrak, created_at))
                ) pk_agg ON pk_agg.id_mak = m.id_mak AND pk_agg.thn = m.tahun_anggaran
                WHERE " . implode(' AND ', $wheres);
        $rows = $this->db->query($sql)->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $sp = (float) $row['serapan_sppd'];
            $pk = (float) $row['serapan_pengadaan'];
            $map[(int) $row['id_mak']] = [
                'pagu' => (float) $row['pagu_anggaran'],
                'serapan_sppd' => $sp,
                'serapan_pengadaan' => $pk,
                'serapan' => round($sp + $pk, 2),
                'tahun' => (int) $row['tahun_anggaran'],
            ];
        }
        return $map;
    }

    /**
     * Pencarian berpaginasi MAK aktif non-Perjadin & non-Gaji untuk Modal Picker Pengadaan.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function searchForPengadaan(string $q = '', ?int $tahun = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $wheres = [
            'm.is_active = 1',
            'COALESCE(m.is_blokir, 0) = 0',
            self::scopeSqlClause(self::SCOPE_NON_PERJADIN, 'm'),
        ];
        $params = [];

        if ($tahun !== null && $tahun >= 2000 && $tahun <= 2155) {
            $wheres[] = 'm.tahun_anggaran = ?';
            $params[] = $tahun;
        }
        $cleanQ = trim($q);
        if ($cleanQ !== '') {
            $like = '%' . $cleanQ . '%';
            $wheres[] = '(m.kode_akun LIKE ? OR m.kode_mak LIKE ? OR m.uraian LIKE ? OR COALESCE(m.kode_ro, \'\') LIKE ? OR COALESCE(m.uraian_ro, \'\') LIKE ? OR COALESCE(m.uraian_komponen, \'\') LIKE ? OR COALESCE(m.uraian_subkomponen, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $wheres);

        $cntStmt = $this->db->prepare("SELECT COUNT(*) FROM master_akun_mak m WHERE {$whereSql}");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $sql = "SELECT m.id_mak, m.kode_akun, m.kode_mak, m.uraian, m.tahun_anggaran,
                       m.pagu_anggaran, m.is_blokir, m.kode_kro, m.kode_ro, m.kode_komponen, m.kode_subkomponen,
                       COALESCE(pk_agg.serapan_pengadaan, 0) AS serapan_pengadaan
                FROM master_akun_mak m
                LEFT JOIN (
                    SELECT id_mak, YEAR(COALESCE(tanggal_kontrak, created_at)) AS thn, SUM(nilai_kontrak) AS serapan_pengadaan
                    FROM pengadaan_kontrak
                    WHERE deleted_at IS NULL AND id_mak IS NOT NULL
                    GROUP BY id_mak, YEAR(COALESCE(tanggal_kontrak, created_at))
                ) pk_agg ON pk_agg.id_mak = m.id_mak AND pk_agg.thn = m.tahun_anggaran
                WHERE {$whereSql}
                ORDER BY m.tahun_anggaran DESC, m.kode_akun ASC, m.id_mak ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach (is_array($rows) ? $rows : [] as $r) {
            $pagu = (float) ($r['pagu_anggaran'] ?? 0);
            $serapan = (float) ($r['serapan_pengadaan'] ?? 0);
            $items[] = [
                'id_mak' => (int) $r['id_mak'],
                'kode_akun' => (string) ($r['kode_akun'] ?? ''),
                'kode_mak' => (string) ($r['kode_mak'] ?? ''),
                'uraian' => (string) ($r['uraian'] ?? ''),
                'tahun_anggaran' => (int) ($r['tahun_anggaran'] ?? 0),
                'pagu_anggaran' => $pagu,
                'serapan_pengadaan' => $serapan,
                'sisa_pagu' => $pagu - $serapan,
                'is_blokir' => (int) ($r['is_blokir'] ?? 0),
                'kode_ro' => (string) ($r['kode_ro'] ?? ''),
                'kode_komponen' => (string) ($r['kode_komponen'] ?? ''),
                'kode_subkomponen' => (string) ($r['kode_subkomponen'] ?? ''),
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $clean = $this->validatePayload($data, null, null);
        $stmt = $this->db->prepare(
            'INSERT INTO master_akun_mak (
                kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active,
                kode_program, uraian_program, kode_kegiatan, uraian_kegiatan,
                kode_kro, uraian_kro, kode_ro, uraian_ro,
                kode_komponen, uraian_komponen, kode_subkomponen, uraian_subkomponen,
                sumber_alokasi, sumber_dana, is_blokir, detil_json
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['kode_akun'],
            $clean['kode_mak'],
            $clean['uraian'],
            $clean['tahun_anggaran'],
            $clean['pagu_anggaran'],
            $clean['is_active'],
            $clean['kode_program'],
            $clean['uraian_program'],
            $clean['kode_kegiatan'],
            $clean['uraian_kegiatan'],
            $clean['kode_kro'],
            $clean['uraian_kro'],
            $clean['kode_ro'],
            $clean['uraian_ro'],
            $clean['kode_komponen'],
            $clean['uraian_komponen'],
            $clean['kode_subkomponen'],
            $clean['uraian_subkomponen'],
            $clean['sumber_alokasi'],
            $clean['sumber_dana'],
            $clean['is_blokir'],
            $clean['detil_json'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }
        $clean = $this->validatePayload($data, $id, $existing);
        $stmt = $this->db->prepare(
            'UPDATE master_akun_mak
             SET kode_akun = ?, kode_mak = ?, uraian = ?, tahun_anggaran = ?, pagu_anggaran = ?, is_active = ?,
                 kode_program = ?, uraian_program = ?, kode_kegiatan = ?, uraian_kegiatan = ?,
                 kode_kro = ?, uraian_kro = ?, kode_ro = ?, uraian_ro = ?,
                 kode_komponen = ?, uraian_komponen = ?, kode_subkomponen = ?, uraian_subkomponen = ?,
                 sumber_alokasi = ?, sumber_dana = ?, is_blokir = ?, detil_json = ?
             WHERE id_mak = ?'
        );
        $stmt->execute([
            $clean['kode_akun'],
            $clean['kode_mak'],
            $clean['uraian'],
            $clean['tahun_anggaran'],
            $clean['pagu_anggaran'],
            $clean['is_active'],
            $clean['kode_program'],
            $clean['uraian_program'],
            $clean['kode_kegiatan'],
            $clean['uraian_kegiatan'],
            $clean['kode_kro'],
            $clean['uraian_kro'],
            $clean['kode_ro'],
            $clean['uraian_ro'],
            $clean['kode_komponen'],
            $clean['uraian_komponen'],
            $clean['kode_subkomponen'],
            $clean['uraian_subkomponen'],
            $clean['sumber_alokasi'],
            $clean['sumber_dana'],
            $clean['is_blokir'],
            $clean['detil_json'],
            $id,
        ]);

        return true;
    }

    /**
     * Bulk import parsed RKKS items inside a single transaction.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array{inserted: int, updated: int, skipped: int, total_pagu: float, tahun_anggaran: int}
     */
    public function importRkksItems(array $items, string $mode = 'upsert'): array
    {
        if (!in_array($mode, ['upsert', 'skip'], true)) {
            throw new InvalidArgumentException('Mode import RKKS tidak valid.');
        }
        if ($items === []) {
            throw new InvalidArgumentException('Tidak ada akun RKKS yang dipilih untuk diimpor.');
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $totalPagu = 0.0;
        $lastTahun = SppdModel::currentYearWita();

        try {
            $findExisting = $this->db->prepare(
                'SELECT ' . self::SELECT_COLUMNS . '
                 FROM master_akun_mak
                 WHERE kode_akun = ? AND tahun_anggaran = ?
                 LIMIT 1'
            );

            $insertStmt = $this->db->prepare(
                'INSERT INTO master_akun_mak (
                    kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active,
                    kode_program, uraian_program, kode_kegiatan, uraian_kegiatan,
                    kode_kro, uraian_kro, kode_ro, uraian_ro,
                    kode_komponen, uraian_komponen, kode_subkomponen, uraian_subkomponen,
                    sumber_alokasi, sumber_dana, is_blokir, detil_json
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $updateStmt = $this->db->prepare(
                'UPDATE master_akun_mak
                 SET kode_mak = ?, uraian = ?, pagu_anggaran = ?, is_active = ?,
                     kode_program = ?, uraian_program = ?, kode_kegiatan = ?, uraian_kegiatan = ?,
                     kode_kro = ?, uraian_kro = ?, kode_ro = ?, uraian_ro = ?,
                     kode_komponen = ?, uraian_komponen = ?, kode_subkomponen = ?, uraian_subkomponen = ?,
                     sumber_alokasi = ?, sumber_dana = ?, is_blokir = ?, detil_json = ?
                 WHERE id_mak = ?'
            );

            foreach ($items as $item) {
                $kodeAkunRaw = trim((string) ($item['kode_akun'] ?? ''));
                $tahunRaw = isset($item['tahun_anggaran']) && $item['tahun_anggaran'] !== ''
                    ? (int) $item['tahun_anggaran']
                    : SppdModel::currentYearWita();
                $tahun = $this->validateTahun($tahunRaw);
                $lastTahun = $tahun;

                $findExisting->execute([$kodeAkunRaw, $tahun]);
                $existingRow = $findExisting->fetch();
                $existing = is_array($existingRow) ? self::hydrateRow($existingRow) : null;

                if ($existing !== null) {
                    if ($mode === 'skip') {
                        $skipped++;
                        continue;
                    }
                    $itemForUpdate = $item;
                    if (!array_key_exists('is_active', $itemForUpdate)) {
                        $itemForUpdate['is_active'] = (int) $existing['is_active'];
                    }
                    $clean = $this->validatePayload($itemForUpdate, (int) $existing['id_mak'], $existing);
                    $updateStmt->execute([
                        $clean['kode_mak'],
                        $clean['uraian'],
                        $clean['pagu_anggaran'],
                        $clean['is_active'],
                        $clean['kode_program'],
                        $clean['uraian_program'],
                        $clean['kode_kegiatan'],
                        $clean['uraian_kegiatan'],
                        $clean['kode_kro'],
                        $clean['uraian_kro'],
                        $clean['kode_ro'],
                        $clean['uraian_ro'],
                        $clean['kode_komponen'],
                        $clean['uraian_komponen'],
                        $clean['kode_subkomponen'],
                        $clean['uraian_subkomponen'],
                        $clean['sumber_alokasi'],
                        $clean['sumber_dana'],
                        $clean['is_blokir'],
                        $clean['detil_json'],
                        (int) $existing['id_mak'],
                    ]);
                    $updated++;
                    $totalPagu += (float) $clean['pagu_anggaran'];
                } else {
                    $itemForInsert = $item;
                    if (!array_key_exists('is_active', $itemForInsert)) {
                        $itemForInsert['is_active'] = 1;
                    }
                    $clean = $this->validatePayload($itemForInsert, null, null);
                    $insertStmt->execute([
                        $clean['kode_akun'],
                        $clean['kode_mak'],
                        $clean['uraian'],
                        $clean['tahun_anggaran'],
                        $clean['pagu_anggaran'],
                        $clean['is_active'],
                        $clean['kode_program'],
                        $clean['uraian_program'],
                        $clean['kode_kegiatan'],
                        $clean['uraian_kegiatan'],
                        $clean['kode_kro'],
                        $clean['uraian_kro'],
                        $clean['kode_ro'],
                        $clean['uraian_ro'],
                        $clean['kode_komponen'],
                        $clean['uraian_komponen'],
                        $clean['kode_subkomponen'],
                        $clean['uraian_subkomponen'],
                        $clean['sumber_alokasi'],
                        $clean['sumber_dana'],
                        $clean['is_blokir'],
                        $clean['detil_json'],
                    ]);
                    $inserted++;
                    $totalPagu += (float) $clean['pagu_anggaran'];
                }
            }

            if ($startedTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'total_pagu' => round($totalPagu, 2),
            'tahun_anggaran' => $lastTahun,
        ];
    }

    public function delete(int $id): bool
    {
        if ($id <= 0 || $this->find($id) === null) {
            return false;
        }

        $chk = $this->db->prepare('SELECT COUNT(*) FROM sppd_perjalanan WHERE id_mak = ?');
        $chk->execute([$id]);
        if ((int) $chk->fetchColumn() > 0) {
            throw new InvalidArgumentException(
                'Akun/MAK sedang digunakan pada data perjalanan dinas sehingga tidak dapat dihapus. Nonaktifkan statusnya sebagai gantinya.'
            );
        }

        $chkPk = $this->db->prepare('SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_mak = ?');
        $chkPk->execute([$id]);
        if ((int) $chkPk->fetchColumn() > 0) {
            throw new InvalidArgumentException(
                'Akun/MAK sedang digunakan pada paket kontrak pengadaan sehingga tidak dapat dihapus. Nonaktifkan statusnya sebagai gantinya.'
            );
        }

        $stmt = $this->db->prepare('DELETE FROM master_akun_mak WHERE id_mak = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return int[]
     */
    public function tahunList(): array
    {
        $currentYear = SppdModel::currentYearWita();
        $years = [$currentYear];
        $rows = $this->db->query('SELECT DISTINCT tahun_anggaran FROM master_akun_mak ORDER BY tahun_anggaran DESC')->fetchAll(PDO::FETCH_COLUMN);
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
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private function validatePayload(array $data, ?int $excludeId, ?array $existing = null): array
    {
        $kodeAkun = trim((string) ($data['kode_akun'] ?? ''));
        if ($kodeAkun === '' || mb_strlen($kodeAkun) > 100) {
            throw new InvalidArgumentException('Kode akun wajib diisi (maksimal 100 karakter).');
        }

        $kodeMak = trim((string) ($data['kode_mak'] ?? ''));
        if ($kodeMak === '') {
            // Ambil segmen terakhir setelah titik bila kosong
            $parts = explode('.', $kodeAkun);
            $kodeMak = trim((string) end($parts));
        }
        if ($kodeMak === '' || mb_strlen($kodeMak) > 20) {
            throw new InvalidArgumentException('Kode MAK wajib diisi (maksimal 20 karakter).');
        }
        if (self::isGajiKode($kodeMak)) {
            throw new InvalidArgumentException('Akun Belanja Pegawai / Gaji (awalan 51) tidak dikelola di Master MAK.');
        }

        $uraian = trim((string) ($data['uraian'] ?? ''));
        if ($uraian === '' || mb_strlen($uraian) > 255) {
            throw new InvalidArgumentException('Uraian akun/MAK wajib diisi (maksimal 255 karakter).');
        }

        $tahunRaw = isset($data['tahun_anggaran']) && $data['tahun_anggaran'] !== ''
            ? (int) $data['tahun_anggaran']
            : SppdModel::currentYearWita();
        $tahun = $this->validateTahun($tahunRaw);

        $pagu = self::parseMoney($data['pagu_anggaran'] ?? 0, 'Pagu anggaran');
        $isActive = !isset($data['is_active']) || (int) $data['is_active'] === 1 ? 1 : 0;

        $dupSql = 'SELECT COUNT(*) FROM master_akun_mak WHERE kode_akun = ? AND tahun_anggaran = ?';
        $dupParams = [$kodeAkun, $tahun];
        if ($excludeId !== null) {
            $dupSql .= ' AND id_mak <> ?';
            $dupParams[] = $excludeId;
        }
        $dupStmt = $this->db->prepare($dupSql);
        $dupStmt->execute($dupParams);
        if ((int) $dupStmt->fetchColumn() > 0) {
            throw new InvalidArgumentException("Kode akun {$kodeAkun} untuk tahun anggaran {$tahun} sudah terdaftar.");
        }

        $rkks = $this->normalizeRkksFields($data, $existing);

        return array_merge([
            'kode_akun' => $kodeAkun,
            'kode_mak' => $kodeMak,
            'uraian' => $uraian,
            'tahun_anggaran' => $tahun,
            'pagu_anggaran' => $pagu,
            'is_active' => $isActive,
        ], $rkks);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private function normalizeRkksFields(array $data, ?array $existing): array
    {
        $out = [];
        foreach (self::RKKS_TEXT_LIMITS as $field => $maxLen) {
            if (array_key_exists($field, $data)) {
                $val = trim((string) ($data[$field] ?? ''));
                if ($val === '') {
                    $out[$field] = null;
                } else {
                    $out[$field] = mb_strlen($val, 'UTF-8') > $maxLen
                        ? mb_substr($val, 0, $maxLen, 'UTF-8')
                        : $val;
                }
            } elseif ($existing !== null) {
                $out[$field] = $existing[$field] ?? null;
            } else {
                $out[$field] = null;
            }
        }

        if (array_key_exists('is_blokir', $data)) {
            $out['is_blokir'] = ((int) $data['is_blokir'] === 1) ? 1 : 0;
        } elseif ($existing !== null) {
            $out['is_blokir'] = (int) ($existing['is_blokir'] ?? 0);
        } else {
            $out['is_blokir'] = 0;
        }

        if (array_key_exists('details', $data) && is_array($data['details'])) {
            $encoded = json_encode(array_values($data['details']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $out['detil_json'] = ($encoded !== false) ? $encoded : null;
        } elseif (array_key_exists('detil_json', $data)) {
            $rawJson = $data['detil_json'];
            if ($rawJson === null || trim((string) $rawJson) === '') {
                $out['detil_json'] = null;
            } else {
                $decoded = json_decode((string) $rawJson, true);
                if (is_array($decoded)) {
                    $encoded = json_encode(array_values($decoded), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $out['detil_json'] = ($encoded !== false) ? $encoded : null;
                } else {
                    $out['detil_json'] = null;
                }
            }
        } elseif ($existing !== null) {
            $out['detil_json'] = $existing['detil_json'] ?? null;
        } else {
            $out['detil_json'] = null;
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function hydrateRow(array $row): array
    {
        $row['id_mak'] = (int) ($row['id_mak'] ?? 0);
        $row['tahun_anggaran'] = (int) ($row['tahun_anggaran'] ?? 0);
        $row['pagu_anggaran'] = (float) ($row['pagu_anggaran'] ?? 0);
        $row['is_active'] = (int) ($row['is_active'] ?? 0);
        $row['is_blokir'] = (int) ($row['is_blokir'] ?? 0);
        $row['detil_list'] = self::decodeDetilJson($row['detil_json'] ?? null);
        return $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function decodeDetilJson(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_filter($decoded, 'is_array'));
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }
}
