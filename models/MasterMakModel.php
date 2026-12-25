<?php
declare(strict_types=1);

final class MasterMakModel extends Model
{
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

        // Remove Rp prefix and spaces
        $cleaned = preg_replace('/[^\d.,-]/', '', $str) ?? '';
        if ($cleaned === '' || $cleaned === '-') {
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

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT id_mak, kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active, created_at
                FROM master_akun_mak';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY tahun_anggaran DESC, kode_akun ASC, id_mak ASC';

        $rows = $this->db->query($sql)->fetchAll();
        return array_map(static function (array $row): array {
            $row['id_mak'] = (int) $row['id_mak'];
            $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
            $row['pagu_anggaran'] = (float) $row['pagu_anggaran'];
            $row['is_active'] = (int) $row['is_active'];
            return $row;
        }, $rows);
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
            'SELECT id_mak, kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active, created_at
             FROM master_akun_mak
             WHERE id_mak = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $row['id_mak'] = (int) $row['id_mak'];
        $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
        $row['pagu_anggaran'] = (float) $row['pagu_anggaran'];
        $row['is_active'] = (int) $row['is_active'];
        return $row;
    }

    /**
     * Hitung realisasi/serapan per MAK untuk tahun anggaran tertentu.
     * HANYA menghitung perjalanan dinas berstatus 'aktif' atau 'selesai' ('draft' dan 'batal' dikecualikan).
     *
     * @return array<int, array<string, mixed>>
     */
    public function serapanByMak(int $tahun): array
    {
        $validTahun = $this->validateTahun($tahun);
        $stmt = $this->db->prepare(
            "SELECT m.id_mak, m.kode_akun, m.kode_mak, m.uraian, m.tahun_anggaran, m.pagu_anggaran, m.is_active,
                    COALESCE(SUM(CASE WHEN sp.status IN ('aktif','selesai') AND YEAR(sp.tgl_berangkat) = ? THEN sp.total_biaya ELSE 0 END), 0) AS total_serapan,
                    COUNT(CASE WHEN sp.status IN ('aktif','selesai') AND YEAR(sp.tgl_berangkat) = ? THEN sp.id_sppd ELSE NULL END) AS jumlah_sppd
             FROM master_akun_mak m
             LEFT JOIN sppd_perjalanan sp ON sp.id_mak = m.id_mak
             WHERE m.tahun_anggaran = ?
             GROUP BY m.id_mak, m.kode_akun, m.kode_mak, m.uraian, m.tahun_anggaran, m.pagu_anggaran, m.is_active
             ORDER BY m.kode_akun ASC, m.id_mak ASC"
        );
        $stmt->execute([$validTahun, $validTahun, $validTahun]);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $pagu = (float) $row['pagu_anggaran'];
            $serapan = (float) $row['total_serapan'];
            $row['id_mak'] = (int) $row['id_mak'];
            $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
            $row['pagu_anggaran'] = $pagu;
            $row['is_active'] = (int) $row['is_active'];
            $row['total_serapan'] = $serapan;
            $row['jumlah_sppd'] = (int) $row['jumlah_sppd'];
            $row['sisa_pagu'] = $pagu - $serapan;
            $row['over_pagu'] = ($pagu > 0.0 && $serapan > $pagu);
            $row['persen_serapan'] = $pagu > 0.0 ? round(($serapan / $pagu) * 100, 1) : 0.0;
            return $row;
        }, $rows);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $clean = $this->validatePayload($data, null);
        $stmt = $this->db->prepare(
            'INSERT INTO master_akun_mak (kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran, is_active)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['kode_akun'],
            $clean['kode_mak'],
            $clean['uraian'],
            $clean['tahun_anggaran'],
            $clean['pagu_anggaran'],
            $clean['is_active'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0 || $this->find($id) === null) {
            return false;
        }
        $clean = $this->validatePayload($data, $id);
        $stmt = $this->db->prepare(
            'UPDATE master_akun_mak
             SET kode_akun = ?, kode_mak = ?, uraian = ?, tahun_anggaran = ?, pagu_anggaran = ?, is_active = ?
             WHERE id_mak = ?'
        );
        $stmt->execute([
            $clean['kode_akun'],
            $clean['kode_mak'],
            $clean['uraian'],
            $clean['tahun_anggaran'],
            $clean['pagu_anggaran'],
            $clean['is_active'],
            $id,
        ]);

        return true;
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
     * @return array<string, mixed>
     */
    private function validatePayload(array $data, ?int $excludeId): array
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

        return [
            'kode_akun' => $kodeAkun,
            'kode_mak' => $kodeMak,
            'uraian' => $uraian,
            'tahun_anggaran' => $tahun,
            'pagu_anggaran' => $pagu,
            'is_active' => $isActive,
        ];
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }
}
