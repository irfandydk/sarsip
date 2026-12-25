<?php
declare(strict_types=1);

final class KlasifikasiModel extends Model
{
    private const COLUMNS = 'id_klasifikasi, kode, nama, deskripsi';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->db->query('SELECT ' . self::COLUMNS . ' FROM klasifikasi_arsip ORDER BY kode ASC');
        return $stmt->fetchAll();
    }

    /**
     * Group klasifikasi codes by their root segment (e.g. PR, KP, OPS, KU) for <optgroup> selects.
     * Single-segment codes without dotted children are included as selectable items in their group.
     *
     * @return array<string, array{root_code: string, root_name: string, root_item: ?array<string, mixed>, items: array<int, array<string, mixed>>}>
     */
    public function groupedForSelect(): array
    {
        $rows = $this->all();
        $groups = [];

        foreach ($rows as $row) {
            $kode = (string) ($row['kode'] ?? '');
            $parts = explode('.', $kode);
            $root = $parts[0] !== '' ? $parts[0] : 'LAIN';

            if (!isset($groups[$root])) {
                $groups[$root] = [
                    'root_code' => $root,
                    'root_name' => $root,
                    'root_item' => null,
                    'items' => [],
                ];
            }

            if (count($parts) === 1) {
                $groups[$root]['root_name'] = $kode . ' - ' . (string) ($row['nama'] ?? '');
                $groups[$root]['root_item'] = $row;
            } else {
                $groups[$root]['items'][] = $row;
            }
        }

        foreach ($groups as &$group) {
            if ($group['items'] === [] && is_array($group['root_item'])) {
                $group['items'][] = $group['root_item'];
            }
        }
        unset($group);

        return $groups;
    }

    /**
     * @return array<int, string>
     */
    public function rootPrefixes(): array
    {
        $groups = $this->groupedForSelect();
        $options = [];
        foreach ($groups as $root => $meta) {
            $options[$root] = $meta['root_name'];
        }
        return $options;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM klasifikasi_arsip WHERE id_klasifikasi = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByKode(string $kode): ?array
    {
        $clean = strtoupper(trim($kode));
        if ($clean === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM klasifikasi_arsip WHERE UPPER(TRIM(kode)) = ? LIMIT 1'
        );
        $stmt->execute([$clean]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $kode = strtoupper(trim((string) ($data['kode'] ?? '')));
        $nama = trim((string) ($data['nama'] ?? ''));
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        if ($kode === '' || $nama === '') {
            throw new InvalidArgumentException('Kode dan nama klasifikasi arsip wajib diisi.');
        }

        if ($this->existsKode($kode)) {
            throw new InvalidArgumentException("Kode klasifikasi '{$kode}' sudah terdaftar.");
        }

        $stmt = $this->db->prepare(
            'INSERT INTO klasifikasi_arsip (kode, nama, deskripsi) VALUES (?, ?, ?)'
        );
        $stmt->execute([$kode, $nama, $deskripsi]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }

        $kode = array_key_exists('kode', $data)
            ? strtoupper(trim((string) $data['kode']))
            : (string) $existing['kode'];
        $nama = array_key_exists('nama', $data)
            ? trim((string) $data['nama'])
            : (string) $existing['nama'];
        $deskripsi = array_key_exists('deskripsi', $data)
            ? trim((string) $data['deskripsi'])
            : (string) ($existing['deskripsi'] ?? '');

        if ($kode === '' || $nama === '') {
            throw new InvalidArgumentException('Kode dan nama klasifikasi arsip wajib diisi.');
        }

        if (strcasecmp($kode, (string) $existing['kode']) !== 0 && $this->isReferenced($id)) {
            throw new InvalidArgumentException('Kode klasifikasi tidak dapat diubah karena sudah dipakai pada dokumen atau penomoran.');
        }

        if ($this->existsKode($kode, $id)) {
            throw new InvalidArgumentException("Kode klasifikasi '{$kode}' sudah terdaftar.");
        }

        $stmt = $this->db->prepare(
            'UPDATE klasifikasi_arsip SET kode = ?, nama = ?, deskripsi = ? WHERE id_klasifikasi = ?'
        );
        return $stmt->execute([$kode, $nama, $deskripsi, $id]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM klasifikasi_arsip WHERE id_klasifikasi = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function isReferenced(int $id): bool
    {
        $row = $this->find($id);
        if ($row === null) {
            return false;
        }
        $kode = (string) $row['kode'];

        $pStmt = $this->db->prepare('SELECT COUNT(*) FROM penomoran_surat WHERE kode_klasifikasi = ?');
        $pStmt->execute([$kode]);
        if ((int) $pStmt->fetchColumn() > 0) {
            return true;
        }

        $dStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE kode_klasifikasi = ?');
        $dStmt->execute([$kode]);
        return (int) $dStmt->fetchColumn() > 0;
    }

    private function existsKode(string $kode, int $excludeId = 0): bool
    {
        if ($excludeId > 0) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM klasifikasi_arsip WHERE UPPER(TRIM(kode)) = UPPER(?) AND id_klasifikasi <> ?'
            );
            $stmt->execute([trim($kode), $excludeId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM klasifikasi_arsip WHERE UPPER(TRIM(kode)) = UPPER(?)'
            );
            $stmt->execute([trim($kode)]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }
}
