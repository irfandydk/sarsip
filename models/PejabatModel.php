<?php
declare(strict_types=1);

final class PejabatModel extends Model
{
    public const JABATAN_KEUANGAN_OPTIONS = [
        'Kuasa Pengguna Anggaran',
        'Pejabat Pembuat Komitmen',
        'Pejabat Penandatangan Surat Perintah Membayar',
        'Bendahara Pengeluaran',
        'Bendahara Pengeluaran Pembantu',
        'Pejabat Pengadaan',
    ];

    private const SELECT_SQL = "
        SELECT p.id_pejabat,
               p.id_pegawai,
               COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_lengkap,
               COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip,
               COALESCE(NULLIF(pg.pangkat_golongan, ''), p.pangkat_golongan) AS pangkat_golongan,
               COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan,
               p.jabatan_pengelola_keuangan,
               p.is_active,
               CASE WHEN pg.id_pegawai IS NOT NULL THEN 1 ELSE 0 END AS is_linked_pegawai
        FROM pejabat p
        LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai";

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $onlyActive = false): array
    {
        $sql = self::SELECT_SQL;
        if ($onlyActive) {
            $sql .= " WHERE p.is_active = 'yes'";
        }
        $sql .= ' ORDER BY p.is_active ASC, nama_lengkap ASC, p.id_pejabat ASC';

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
        $stmt = $this->db->prepare(self::SELECT_SQL . ' WHERE p.id_pejabat = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByPegawaiId(int $idPegawai, ?int $excludePejabatId = null): ?array
    {
        if ($idPegawai <= 0) {
            return null;
        }
        $sql = 'SELECT id_pejabat, id_pegawai, nama_lengkap FROM pejabat WHERE id_pegawai = ?';
        $params = [$idPegawai];
        if ($excludePejabatId !== null && $excludePejabatId > 0) {
            $sql .= ' AND id_pejabat <> ?';
            $params[] = $excludePejabatId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $idPegawai = self::nullablePositiveInt($data['id_pegawai'] ?? null);
        $nama = trim((string) ($data['nama_lengkap'] ?? ''));
        $nip = self::nullableString($data['nip'] ?? null);
        $pangkat = self::nullableString($data['pangkat_golongan'] ?? null, 100);
        $jabatan = trim((string) ($data['jabatan'] ?? ''));
        $jabatanKeu = self::nullableString($data['jabatan_pengelola_keuangan'] ?? null, 150);
        $isActive = self::normalizeActive($data['is_active'] ?? 'yes');

        if ($idPegawai !== null) {
            if ($this->findByPegawaiId($idPegawai) !== null) {
                throw new InvalidArgumentException('Pegawai ini sudah terdaftar dalam daftar Pejabat Satker.');
            }
            $pg = $this->findPegawaiSnapshot($idPegawai);
            if ($pg === null) {
                throw new InvalidArgumentException('Data pegawai yang dipilih tidak ditemukan.');
            }
            $pgNama = trim((string) ($pg['nama_lengkap'] ?? ''));
            $pgNip = self::nullableString($pg['nip'] ?? null);
            $pgPangkat = self::nullableString($pg['pangkat_golongan'] ?? null, 100);
            $pgJabatan = trim((string) ($pg['jabatan'] ?? ''));

            if ($pgNama !== '') {
                $nama = $pgNama;
            }
            $nip = $pgNip;
            $pangkat = $pgPangkat;
            if ($pgJabatan !== '') {
                $jabatan = $pgJabatan;
            }
        }

        if ($nama === '' || $jabatan === '') {
            throw new InvalidArgumentException('Nama lengkap dan jabatan pejabat wajib diisi.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO pejabat (id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, jabatan_pengelola_keuangan, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$idPegawai, $nama, $nip, $pangkat, $jabatan, $jabatanKeu, $isActive]);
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

        $hasIdPegawai = array_key_exists('id_pegawai', $data);
        $idPegawai = $hasIdPegawai ? self::nullablePositiveInt($data['id_pegawai']) : null;

        if ($hasIdPegawai && $idPegawai !== null) {
            if ($this->findByPegawaiId($idPegawai, $id) !== null) {
                throw new InvalidArgumentException('Pegawai ini sudah terdaftar pada data pejabat lain.');
            }
            $pg = $this->findPegawaiSnapshot($idPegawai);
            if ($pg === null) {
                throw new InvalidArgumentException('Data pegawai yang dipilih tidak ditemukan.');
            }

            $pgNama = trim((string) ($pg['nama_lengkap'] ?? ''));
            $pgNip = self::nullableString($pg['nip'] ?? null);
            $pgPangkat = self::nullableString($pg['pangkat_golongan'] ?? null, 100);
            $pgJabatan = trim((string) ($pg['jabatan'] ?? ''));

            $nama = $pgNama !== '' ? $pgNama : trim((string) ($data['nama_lengkap'] ?? ''));
            $jabatan = $pgJabatan !== '' ? $pgJabatan : trim((string) ($data['jabatan'] ?? ''));
            if ($nama === '' || $jabatan === '') {
                throw new InvalidArgumentException('Nama lengkap dan jabatan pejabat wajib diisi.');
            }

            $sets[] = 'id_pegawai = ?';
            $params[] = $idPegawai;
            $sets[] = 'nama_lengkap = ?';
            $params[] = $nama;
            $sets[] = 'nip = ?';
            $params[] = $pgNip;
            $sets[] = 'pangkat_golongan = ?';
            $params[] = $pgPangkat;
            $sets[] = 'jabatan = ?';
            $params[] = $jabatan;
        } else {
            if ($hasIdPegawai) {
                $sets[] = 'id_pegawai = NULL';
            }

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

            if (array_key_exists('pangkat_golongan', $data)) {
                $sets[] = 'pangkat_golongan = ?';
                $params[] = self::nullableString($data['pangkat_golongan'], 100);
            }

            if (array_key_exists('jabatan', $data)) {
                $jabatan = trim((string) $data['jabatan']);
                if ($jabatan === '') {
                    throw new InvalidArgumentException('Jabatan pejabat wajib diisi.');
                }
                $sets[] = 'jabatan = ?';
                $params[] = $jabatan;
            }
        }

        if (array_key_exists('jabatan_pengelola_keuangan', $data)) {
            $sets[] = 'jabatan_pengelola_keuangan = ?';
            $params[] = self::nullableString($data['jabatan_pengelola_keuangan'], 150);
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
            $dipaStmt = $this->db->prepare(
                'SELECT COUNT(*) FROM master_dipa WHERE id_pejabat_ppk = ? OR id_pejabat_bendahara = ?'
            );
            $dipaStmt->execute([$id, $id]);
            if ((int) $dipaStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (PDOException $e) {
            $state = (string) $e->getCode();
            if (!in_array($state, ['42S02', '42S22'], true)) {
                throw $e;
            }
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

        try {
            $kontrakStmt = $this->db->prepare('SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_ppk = ?');
            $kontrakStmt->execute([$id]);
            if ((int) $kontrakStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (PDOException $e) {
            $state = (string) $e->getCode();
            if (!in_array($state, ['42S02', '42S22'], true)) {
                throw $e;
            }
        }

        try {
            $signStmt = $this->db->prepare('SELECT COUNT(*) FROM doc_signers WHERE id_pejabat = ?');
            $signStmt->execute([$id]);
            if ((int) $signStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (PDOException $e) {
            $state = (string) $e->getCode();
            if (!in_array($state, ['42S02', '42S22'], true)) {
                throw $e;
            }
        }

        try {
            $cutiStmt = $this->db->prepare('SELECT COUNT(*) FROM cuti_permohonan WHERE id_pejabat = ? OR id_atasan = ?');
            $cutiStmt->execute([$id, $id]);
            if ((int) $cutiStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (PDOException $e) {
            $state = (string) $e->getCode();
            if (!in_array($state, ['42S02', '42S22'], true)) {
                throw $e;
            }
        }

        return false;
    }

    /**
     * Return active PPK/KPA candidates, optionally retaining an existing kontrak PPK even if inactive/changed.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findPpkCandidates(int $includePejabatId = 0): array
    {
        $sql = self::SELECT_SQL . "
            WHERE (p.is_active = 'yes' AND p.jabatan_pengelola_keuangan IN ('Pejabat Pembuat Komitmen', 'Kuasa Pengguna Anggaran'))";
        $params = [];
        if ($includePejabatId > 0) {
            $sql .= ' OR p.id_pejabat = ?';
            $params[] = $includePejabatId;
        }
        $sql .= ' ORDER BY p.is_active ASC, nama_lengkap ASC, p.id_pejabat ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Find the first active pejabat matching a jabatan_pengelola_keuangan role label.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveByPeran(string $peran): ?array
    {
        $role = trim($peran);
        if ($role === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            self::SELECT_SQL . " WHERE p.is_active = 'yes' AND p.jabatan_pengelola_keuangan = ? ORDER BY p.id_pejabat ASC LIMIT 1"
        );
        $stmt->execute([$role]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPegawaiSnapshot(int $idPegawai): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan FROM pegawai WHERE id_pegawai = ? LIMIT 1'
        );
        $stmt->execute([$idPegawai]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    private static function normalizeActive(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }
        $v = strtolower(trim((string) $value));
        return in_array($v, ['yes', '1', 'true', 'aktif'], true) ? 'yes' : 'no';
    }

    private static function nullablePositiveInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $n = (int) $value;
        return $n > 0 ? $n : null;
    }

    private static function nullableString(mixed $value, ?int $maxLen = null): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }
        if ($maxLen !== null && mb_strlen($s, 'UTF-8') > $maxLen) {
            $s = mb_substr($s, 0, $maxLen, 'UTF-8');
        }
        return $s;
    }
}
