<?php
declare(strict_types=1);

final class PejabatModel extends Model
{
    private const COLUMNS = 'id_pejabat, nama_lengkap, nip, jabatan, is_active';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM pejabat';
        if ($onlyActive) {
            $sql .= " WHERE is_active = 'yes'";
        }
        $sql .= ' ORDER BY is_active ASC, nama_lengkap ASC, id_pejabat ASC';

        $stmt = $this->db->query($sql);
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
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM pejabat WHERE id_pejabat = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $nama = trim((string) ($data['nama_lengkap'] ?? ''));
        $nip = self::nullableString($data['nip'] ?? null);
        $jabatan = trim((string) ($data['jabatan'] ?? ''));
        $isActive = self::normalizeActive($data['is_active'] ?? 'yes');

        if ($nama === '' || $jabatan === '') {
            throw new InvalidArgumentException('Nama lengkap dan jabatan pejabat wajib diisi.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO pejabat (nama_lengkap, nip, jabatan, is_active) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nama, $nip, $jabatan, $isActive]);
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

        $sets = [];
        $params = [];

        if (array_key_exists('nama_lengkap', $data)) {
            $nama = trim((string) $data['nama_lengkap']);
            if ($nama === '') {
                throw new InvalidArgumentException('Nama lengkap pejabat wajib diisi.');
            }
            $sets[] = 'nama_lengkap = ?';
            $params[] = $nama;
        }

        if (array_key_exists('nip', $data)) {
            $sets[] = 'nip = ?';
            $params[] = self::nullableString($data['nip']);
        }

        if (array_key_exists('jabatan', $data)) {
            $jabatan = trim((string) $data['jabatan']);
            if ($jabatan === '') {
                throw new InvalidArgumentException('Jabatan pejabat wajib diisi.');
            }
            $sets[] = 'jabatan = ?';
            $params[] = $jabatan;
        }

        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = ?';
            $params[] = self::normalizeActive($data['is_active']);
        }

        if ($sets === []) {
            return false;
        }

        $params[] = $id;
        $stmt = $this->db->prepare('UPDATE pejabat SET ' . implode(', ', $sets) . ' WHERE id_pejabat = ?');
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM pejabat WHERE id_pejabat = ?');
        return $stmt->execute([$id]);
    }

    public function isReferenced(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $settingStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM app_settings WHERE id_pejabat_ppk = ? OR id_pejabat_bendahara = ?'
        );
        $settingStmt->execute([$id, $id]);
        if ((int) $settingStmt->fetchColumn() > 0) {
            return true;
        }

        try {
            $sppdStmt = $this->db->prepare(
                'SELECT COUNT(*) FROM sppd_perjalanan WHERE id_pejabat_spt = ? OR id_pejabat_ppk = ? OR id_pejabat_bendahara = ?'
            );
            $sppdStmt->execute([$id, $id, $id]);
            if ((int) $sppdStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (Throwable) {
            // Table may not exist in older fixtures; ignore safely.
        }

        return false;
    }

    private static function normalizeActive(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }
        $v = strtolower(trim((string) $value));
        return in_array($v, ['yes', '1', 'true', 'aktif'], true) ? 'yes' : 'no';
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        return $s === '' ? null : $s;
    }
}
