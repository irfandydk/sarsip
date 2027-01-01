<?php
declare(strict_types=1);

final class HariLiburModel extends Model
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(?int $tahun = null): array
    {
        if ($tahun !== null && $tahun >= 2000 && $tahun <= 2100) {
            $stmt = $this->db->prepare(
                'SELECT id, tanggal, keterangan FROM hari_libur WHERE YEAR(tanggal) = ? ORDER BY tanggal DESC, id DESC'
            );
            $stmt->execute([$tahun]);
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query(
            'SELECT id, tanggal, keterangan FROM hari_libur ORDER BY tanggal DESC, id DESC'
        );
        return $stmt->fetchAll();
    }

    /**
     * @return string[] Array of Y-m-d holiday date strings
     */
    public function allDates(): array
    {
        $stmt = $this->db->query('SELECT tanggal FROM hari_libur ORDER BY tanggal ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $dates = [];
        foreach ($rows as $tgl) {
            $clean = substr(trim((string) $tgl), 0, 10);
            if ($clean !== '' && $clean !== '0000-00-00') {
                $dates[] = $clean;
            }
        }
        return $dates;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id, tanggal, keterangan FROM hari_libur WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(string $tgl, string $ket): int
    {
        $cleanDate = self::validateDate($tgl);
        $cleanKet = trim($ket);
        if ($cleanKet === '') {
            throw new InvalidArgumentException('Keterangan hari libur wajib diisi.');
        }

        $stmt = $this->db->prepare('INSERT INTO hari_libur (tanggal, keterangan) VALUES (?, ?)');
        $stmt->execute([$cleanDate, $cleanKet]);
        self::clearPenomoranHolidayCache();
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $tgl, string $ket): bool
    {
        if ($id <= 0 || $this->find($id) === null) {
            return false;
        }
        $cleanDate = self::validateDate($tgl);
        $cleanKet = trim($ket);
        if ($cleanKet === '') {
            throw new InvalidArgumentException('Keterangan hari libur wajib diisi.');
        }

        $stmt = $this->db->prepare('UPDATE hari_libur SET tanggal = ?, keterangan = ? WHERE id = ?');
        $ok = $stmt->execute([$cleanDate, $cleanKet, $id]);
        self::clearPenomoranHolidayCache();
        return $ok;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM hari_libur WHERE id = ?');
        $ok = $stmt->execute([$id]);
        self::clearPenomoranHolidayCache();
        return $ok;
    }

    private static function clearPenomoranHolidayCache(): void
    {
        if (class_exists('PengadaanPenomoranService')) {
            PengadaanPenomoranService::resetHolidayCache();
        }
    }

    private static function validateDate(string $tgl): string
    {
        $clean = trim($tgl);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $clean, $m) !== 1 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new InvalidArgumentException('Format tanggal hari libur harus YYYY-MM-DD yang valid.');
        }
        return $clean;
    }
}
