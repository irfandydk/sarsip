<?php
declare(strict_types=1);

if (!class_exists('NumberingHelper')) {
    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/helpers/NumberingHelper.php';
}

final class JenisNaskahModel extends Model
{
    private const COLUMNS = 'id_jenis, nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active, grup';

    private const SYSTEM_NAMES = [
        'SK',
        'Surat Keputusan',
        'Surat Perintah',
        'Surat Pernyataan',
        'Surat Keluar',
        'Pengumuman',
        'Surat Masuk',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(bool $onlyActive = false, bool $excludeSuratMasuk = false): array
    {
        $wheres = [];
        if ($onlyActive) {
            $wheres[] = 'is_active = 1';
        }
        if ($excludeSuratMasuk) {
            $wheres[] = "LOWER(TRIM(nama_jenis)) <> 'surat masuk'";
        }

        $sql = 'SELECT ' . self::COLUMNS . ' FROM master_jenis_naskah';
        if ($wheres !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $wheres);
        }
        $sql .= ' ORDER BY id_jenis ASC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allByGroup(string $grup, bool $onlyActive = true): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM master_jenis_naskah WHERE grup = ?';
        if ($onlyActive) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY id_jenis ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$grup]);
        return $stmt->fetchAll();
    }

    /**
     * Daftar jenis surat yang relevan untuk Laporan & Buku Registrasi Arsip:
     * seluruh jenis grup 'arsip' aktif + 'Surat Masuk' + kategori aktual yang sudah tercatat di documents.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForArsipReport(): array
    {
        $rows = $this->db->query(
            "SELECT " . self::COLUMNS . "
             FROM master_jenis_naskah
             WHERE (grup = 'arsip' AND is_active = 1)
                OR LOWER(TRIM(nama_jenis)) = 'surat masuk'
                OR nama_jenis IN (SELECT DISTINCT kategori FROM documents WHERE kategori IS NOT NULL AND TRIM(kategori) <> '')
             ORDER BY
                CASE LOWER(TRIM(nama_jenis))
                    WHEN 'surat keputusan' THEN 1
                    WHEN 'surat perintah' THEN 2
                    WHEN 'surat keluar' THEN 3
                    WHEN 'surat masuk' THEN 4
                    WHEN 'nota dinas' THEN 5
                    WHEN 'surat pernyataan' THEN 6
                    WHEN 'pengumuman' THEN 7
                    WHEN 'surat pengantar' THEN 8
                    WHEN 'berita acara' THEN 9
                    WHEN 'surat keterangan' THEN 10
                    ELSE 99
                END ASC,
                id_jenis ASC"
        )->fetchAll();

        $seen = [];
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $r) {
            $key = strtolower(trim((string) ($r['nama_jenis'] ?? '')));
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $r;
        }

        // Ensure Surat Masuk always exists even if row was missing/deleted
        if (!isset($seen['surat masuk'])) {
            $out[] = [
                'id_jenis' => 0,
                'nama_jenis' => 'Surat Masuk',
                'kode_jenis' => 'SM',
                'pola_nomor' => null,
                'butuh_sifat' => 0,
                'butuh_tujuan' => 0,
                'is_active' => 1,
                'grup' => 'arsip',
            ];
            $seen['surat masuk'] = true;
        }

        // Include any legacy/free-text categories actually present in documents
        $docCats = $this->db->query(
            "SELECT DISTINCT TRIM(kategori) AS kat FROM documents WHERE kategori IS NOT NULL AND TRIM(kategori) <> '' ORDER BY kat ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($docCats as $cat) {
            $c = trim((string) $cat);
            $k = strtolower($c);
            if ($c === '' || isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = [
                'id_jenis' => 0,
                'nama_jenis' => $c,
                'kode_jenis' => '',
                'pola_nomor' => null,
                'butuh_sifat' => 0,
                'butuh_tujuan' => 0,
                'is_active' => 1,
                'grup' => 'arsip',
            ];
        }

        return $out;
    }

    public function groupOf(string $namaJenis): string
    {
        $stmt = $this->db->prepare('SELECT grup FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($namaJenis)]);
        $g = $stmt->fetchColumn();
        return is_string($g) ? strtolower($g) : '';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM master_jenis_naskah WHERE id_jenis = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function isSystemType(string $namaJenis): bool
    {
        $needle = strtolower(trim($namaJenis));
        foreach (self::SYSTEM_NAMES as $sysName) {
            if (strtolower($sysName) === $needle) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $nama = trim((string) ($data['nama_jenis'] ?? ''));
        $kode = strtoupper(trim((string) ($data['kode_jenis'] ?? '')));
        $butuhSifat = !empty($data['butuh_sifat']) ? 1 : 0;
        $butuhTujuan = !empty($data['butuh_tujuan']) ? 1 : 0;
        $isActive = array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1;
        $grup = trim((string) ($data['grup'] ?? 'arsip'));
        if (!in_array($grup, ['arsip', 'pengadaan', 'nonaktif'], true)) {
            $grup = 'arsip';
        }

        if ($nama === '' || $kode === '') {
            throw new InvalidArgumentException('Nama jenis naskah dan kode jenis wajib diisi.');
        }

        if ($this->existsName($nama)) {
            throw new InvalidArgumentException("Jenis naskah '{$nama}' sudah terdaftar.");
        }

        $isSuratMasuk = NumberingHelper::isSuratMasuk($nama);
        $rawPola = trim((string) ($data['pola_nomor'] ?? ''));
        if ($isSuratMasuk) {
            $pola = null;
            $butuhSifat = 0;
        } elseif ($rawPola === '') {
            $pola = $butuhSifat === 1 ? NumberingHelper::SURAT_KELUAR_PATTERN : NumberingHelper::DEFAULT_PATTERN;
        } else {
            if (mb_strlen($rawPola) > 150) {
                throw new InvalidArgumentException('Pola nomor maksimal 150 karakter.');
            }
            $pola = $rawPola;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO master_jenis_naskah (nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active, grup)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nama, $kode, $pola, $butuhSifat, $butuhTujuan, $isActive, $grup]);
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

        $currentNama = (string) $existing['nama_jenis'];
        $isSystem = $this->isSystemType($currentNama);

        $nama = array_key_exists('nama_jenis', $data) ? trim((string) $data['nama_jenis']) : $currentNama;
        if ($isSystem) {
            $nama = $currentNama;
        } elseif ($nama === '') {
            throw new InvalidArgumentException('Nama jenis naskah wajib diisi.');
        } elseif (strcasecmp($nama, $currentNama) !== 0 && $this->isReferenced($id)) {
            throw new InvalidArgumentException('Nama jenis naskah tidak dapat diubah karena sudah digunakan pada data arsip atau penomoran.');
        } elseif ($this->existsName($nama, $id)) {
            throw new InvalidArgumentException("Jenis naskah '{$nama}' sudah terdaftar.");
        }

        $kode = array_key_exists('kode_jenis', $data)
            ? strtoupper(trim((string) $data['kode_jenis']))
            : (string) $existing['kode_jenis'];
        if ($kode === '') {
            throw new InvalidArgumentException('Kode jenis wajib diisi.');
        }

        $butuhSifat = array_key_exists('butuh_sifat', $data)
            ? (!empty($data['butuh_sifat']) ? 1 : 0)
            : (int) $existing['butuh_sifat'];
        $butuhTujuan = array_key_exists('butuh_tujuan', $data)
            ? (!empty($data['butuh_tujuan']) ? 1 : 0)
            : (int) $existing['butuh_tujuan'];
        $isActive = array_key_exists('is_active', $data)
            ? (!empty($data['is_active']) ? 1 : 0)
            : (int) $existing['is_active'];
        $grup = array_key_exists('grup', $data)
            ? trim((string) $data['grup'])
            : (string) ($existing['grup'] ?? 'arsip');
        if (!in_array($grup, ['arsip', 'pengadaan', 'nonaktif'], true)) {
            $grup = (string) ($existing['grup'] ?? 'arsip');
        }

        $isSuratMasuk = NumberingHelper::isSuratMasuk($nama);
        if ($isSuratMasuk) {
            $pola = null;
            $butuhSifat = 0;
        } else {
            $rawPola = array_key_exists('pola_nomor', $data)
                ? trim((string) $data['pola_nomor'])
                : trim((string) ($existing['pola_nomor'] ?? ''));
            if ($rawPola === '') {
                throw new InvalidArgumentException('Pola nomor wajib diisi untuk jenis naskah internal.');
            }
            if (mb_strlen($rawPola) > 150) {
                throw new InvalidArgumentException('Pola nomor maksimal 150 karakter.');
            }
            $pola = $rawPola;
        }

        $stmt = $this->db->prepare(
            'UPDATE master_jenis_naskah
             SET nama_jenis = ?, kode_jenis = ?, pola_nomor = ?, butuh_sifat = ?, butuh_tujuan = ?, is_active = ?, grup = ?
             WHERE id_jenis = ?'
        );
        return $stmt->execute([$nama, $kode, $pola, $butuhSifat, $butuhTujuan, $isActive, $grup, $id]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM master_jenis_naskah WHERE id_jenis = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function isReferenced(int $id): bool
    {
        $row = $this->find($id);
        if ($row === null) {
            return false;
        }
        $name = (string) $row['nama_jenis'];

        $pStmt = $this->db->prepare('SELECT COUNT(*) FROM penomoran_surat WHERE kategori = ?');
        $pStmt->execute([$name]);
        if ((int) $pStmt->fetchColumn() > 0) {
            return true;
        }

        $dStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE kategori = ?');
        $dStmt->execute([$name]);
        return (int) $dStmt->fetchColumn() > 0;
    }

    private function existsName(string $nama, int $excludeId = 0): bool
    {
        if ($excludeId > 0) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) AND id_jenis <> ?'
            );
            $stmt->execute([trim($nama), $excludeId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?)'
            );
            $stmt->execute([trim($nama)]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }
}
