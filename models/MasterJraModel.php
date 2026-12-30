<?php
declare(strict_types=1);

final class MasterJraModel extends Model
{
    public const JENIS_LIST = [
        'fasilitatif',
        'substantif',
    ];

    public const PEMICU_LIST = [
        'sejak_diciptakan',
        'setelah_ta_berakhir',
        'setelah_tidak_berlaku',
        'selama_berlaku',
        'setelah_selesai_tindak_lanjut',
        'setelah_diperbarui',
        'setelah_sk_ditetapkan',
        'setelah_berhenti_pensiun',
        'setelah_sertifikat',
    ];

    public const NASIB_LIST = [
        'musnah',
        'permanen',
        'dinilai_kembali',
        'berkas_perseorangan',
    ];

    public const SKKAAD_LIST = [
        'Biasa',
        'Terbatas',
        'Rahasia',
        'Sangat Rahasia',
    ];

    private const SELECT_COLS = 'm.id_jra, m.kode_seri, m.jenis_jra, m.grup_primer, m.kode_klasifikasi,
        m.urutan_pedoman, m.nama_seri, m.sub_seri, m.kata_kunci_kategori,
        m.retensi_aktif_tahun, m.retensi_aktif_pemicu, m.retensi_aktif_teks,
        m.retensi_inaktif_tahun, m.retensi_inaktif_teks, m.nasib_akhir,
        m.skkaad_default, m.keterangan_jra, m.is_default_for_kode, m.is_active,
        m.created_at, m.updated_at, k.nama AS nama_klasifikasi';

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (isset($filters['jenis_jra']) && trim((string) $filters['jenis_jra']) !== '') {
            $jenis = trim((string) $filters['jenis_jra']);
            if (in_array($jenis, self::JENIS_LIST, true)) {
                $where[] = 'm.jenis_jra = ?';
                $params[] = $jenis;
            }
        }

        if (isset($filters['grup_primer']) && trim((string) $filters['grup_primer']) !== '') {
            $where[] = 'UPPER(m.grup_primer) = UPPER(?)';
            $params[] = trim((string) $filters['grup_primer']);
        }

        if (isset($filters['kode_klasifikasi']) && trim((string) $filters['kode_klasifikasi']) !== '') {
            $where[] = 'UPPER(m.kode_klasifikasi) = UPPER(?)';
            $params[] = trim((string) $filters['kode_klasifikasi']);
        }

        if (isset($filters['nasib_akhir']) && trim((string) $filters['nasib_akhir']) !== '') {
            $nasib = trim((string) $filters['nasib_akhir']);
            if (in_array($nasib, self::NASIB_LIST, true)) {
                $where[] = 'm.nasib_akhir = ?';
                $params[] = $nasib;
            }
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'm.is_active = ?';
            $params[] = ((int) $filters['is_active']) ? 1 : 0;
        }

        if (isset($filters['q']) && trim((string) $filters['q']) !== '') {
            $like = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(m.kode_seri LIKE ? OR m.nama_seri LIKE ? OR m.sub_seri LIKE ? OR m.kode_klasifikasi LIKE ? OR m.kata_kunci_kategori LIKE ? OR m.keterangan_jra LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT ' . self::SELECT_COLS . '
                FROM master_jra m
                LEFT JOIN klasifikasi_arsip k ON k.kode = m.kode_klasifikasi';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY FIELD(m.jenis_jra, 'fasilitatif', 'substantif'), m.urutan_pedoman ASC, m.id_jra ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([$this, 'normalizeRow'], $rows);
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
            'SELECT ' . self::SELECT_COLS . '
             FROM master_jra m
             LEFT JOIN klasifikasi_arsip k ON k.kode = m.kode_klasifikasi
             WHERE m.id_jra = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $this->normalizeRow($row) : null;
    }

    /**
     * Find active JRA series matching a classification code (exact match -> parent prefix fallback),
     * sorted by category keyword match, is_default_for_kode DESC, urutan_pedoman ASC.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByKodeAndKategori(string $kodeKlas, string $kategori = ''): array
    {
        $cleanKode = strtoupper(trim($kodeKlas));
        if ($cleanKode === '' || $cleanKode === '-') {
            return [];
        }

        $parts = array_values(array_filter(explode('.', $cleanKode), static fn (string $p): bool => $p !== ''));
        $candidates = [];
        for ($len = count($parts); $len >= 1; $len--) {
            $candidates[] = implode('.', array_slice($parts, 0, $len));
        }

        $rows = [];
        $stmt = $this->db->prepare(
            'SELECT ' . self::SELECT_COLS . '
             FROM master_jra m
             LEFT JOIN klasifikasi_arsip k ON k.kode = m.kode_klasifikasi
             WHERE m.is_active = 1 AND UPPER(TRIM(m.kode_klasifikasi)) = ?
             ORDER BY m.is_default_for_kode DESC, m.urutan_pedoman ASC, m.id_jra ASC'
        );
        foreach ($candidates as $candidate) {
            $stmt->execute([$candidate]);
            $matched = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($matched !== []) {
                $rows = array_map([$this, 'normalizeRow'], $matched);
                break;
            }
        }

        if ($rows === []) {
            $chk = $this->db->prepare('SELECT 1 FROM klasifikasi_arsip WHERE UPPER(TRIM(kode)) = ? LIMIT 1');
            $chk->execute([$cleanKode]);
            if ($chk->fetchColumn() !== false) {
                $fallbackStmt = $this->db->prepare(
                    'SELECT ' . self::SELECT_COLS . '
                     FROM master_jra m
                     LEFT JOIN klasifikasi_arsip k ON k.kode = m.kode_klasifikasi
                     WHERE m.is_active = 1 AND UPPER(TRIM(m.kode_klasifikasi)) LIKE ?
                     ORDER BY m.is_default_for_kode DESC, m.urutan_pedoman ASC, m.id_jra ASC'
                );
                if (count($parts) >= 2) {
                    $fallbackStmt->execute([$parts[0] . '.' . $parts[1] . '.%']);
                    $matched = $fallbackStmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($matched !== []) {
                        $rows = array_map([$this, 'normalizeRow'], $matched);
                    }
                }
                if ($rows === [] && isset($parts[0]) && $parts[0] !== '') {
                    $grpStmt = $this->db->prepare(
                        'SELECT ' . self::SELECT_COLS . '
                         FROM master_jra m
                         LEFT JOIN klasifikasi_arsip k ON k.kode = m.kode_klasifikasi
                         WHERE m.is_active = 1 AND UPPER(TRIM(m.grup_primer)) = ?
                         ORDER BY m.is_default_for_kode DESC, m.urutan_pedoman ASC, m.id_jra ASC'
                    );
                    $grpStmt->execute([$parts[0]]);
                    $matched = $grpStmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($matched !== []) {
                        $rows = array_map([$this, 'normalizeRow'], $matched);
                    }
                }
            }
        }

        if ($rows === []) {
            return [];
        }

        $cleanKat = mb_strtolower(trim($kategori), 'UTF-8');
        usort($rows, static function (array $a, array $b) use ($cleanKat): int {
            $rank = static function (array $row) use ($cleanKat): int {
                if ($cleanKat === '') {
                    return 2;
                }
                $kw = mb_strtolower(trim((string) ($row['kata_kunci_kategori'] ?? '')), 'UTF-8');
                if ($kw === '') {
                    return 2;
                }
                if ($kw === $cleanKat) {
                    return 0;
                }
                if (str_contains($cleanKat, $kw) || str_contains($kw, $cleanKat)) {
                    return 1;
                }
                return 2;
            };

            $ra = $rank($a);
            $rb = $rank($b);
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            if ($a['is_default_for_kode'] !== $b['is_default_for_kode']) {
                return $b['is_default_for_kode'] <=> $a['is_default_for_kode'];
            }
            if ($a['urutan_pedoman'] !== $b['urutan_pedoman']) {
                return $a['urutan_pedoman'] <=> $b['urutan_pedoman'];
            }
            return $a['id_jra'] <=> $b['id_jra'];
        });

        return $rows;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $clean = $this->validate($data, 0);
        $stmt = $this->db->prepare(
            'INSERT INTO master_jra (
                kode_seri, jenis_jra, grup_primer, kode_klasifikasi, urutan_pedoman,
                nama_seri, sub_seri, kata_kunci_kategori,
                retensi_aktif_tahun, retensi_aktif_pemicu, retensi_aktif_teks,
                retensi_inaktif_tahun, retensi_inaktif_teks,
                nasib_akhir, skkaad_default, keterangan_jra, is_default_for_kode, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['kode_seri'],
            $clean['jenis_jra'],
            $clean['grup_primer'],
            $clean['kode_klasifikasi'],
            $clean['urutan_pedoman'],
            $clean['nama_seri'],
            $clean['sub_seri'],
            $clean['kata_kunci_kategori'],
            $clean['retensi_aktif_tahun'],
            $clean['retensi_aktif_pemicu'],
            $clean['retensi_aktif_teks'],
            $clean['retensi_inaktif_tahun'],
            $clean['retensi_inaktif_teks'],
            $clean['nasib_akhir'],
            $clean['skkaad_default'],
            $clean['keterangan_jra'],
            $clean['is_default_for_kode'],
            $clean['is_active'],
        ]);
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
        $merged = array_merge($existing, $data);
        $clean = $this->validate($merged, $id);

        $stmt = $this->db->prepare(
            'UPDATE master_jra SET
                kode_seri = ?, jenis_jra = ?, grup_primer = ?, kode_klasifikasi = ?, urutan_pedoman = ?,
                nama_seri = ?, sub_seri = ?, kata_kunci_kategori = ?,
                retensi_aktif_tahun = ?, retensi_aktif_pemicu = ?, retensi_aktif_teks = ?,
                retensi_inaktif_tahun = ?, retensi_inaktif_teks = ?,
                nasib_akhir = ?, skkaad_default = ?, keterangan_jra = ?, is_default_for_kode = ?, is_active = ?
             WHERE id_jra = ?'
        );
        return $stmt->execute([
            $clean['kode_seri'],
            $clean['jenis_jra'],
            $clean['grup_primer'],
            $clean['kode_klasifikasi'],
            $clean['urutan_pedoman'],
            $clean['nama_seri'],
            $clean['sub_seri'],
            $clean['kata_kunci_kategori'],
            $clean['retensi_aktif_tahun'],
            $clean['retensi_aktif_pemicu'],
            $clean['retensi_aktif_teks'],
            $clean['retensi_inaktif_tahun'],
            $clean['retensi_inaktif_teks'],
            $clean['nasib_akhir'],
            $clean['skkaad_default'],
            $clean['keterangan_jra'],
            $clean['is_default_for_kode'],
            $clean['is_active'],
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM master_jra WHERE id_jra = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function isReferenced(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $bStmt = $this->db->prepare('SELECT COUNT(*) FROM arsip_berkas WHERE id_jra = ?');
        $bStmt->execute([$id]);
        if ((int) $bStmt->fetchColumn() > 0) {
            return true;
        }

        $dStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE id_jra = ?');
        $dStmt->execute([$id]);
        return (int) $dStmt->fetchColumn() > 0;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function validate(array $data, int $excludeId): array
    {
        $kodeSeri = strtoupper(trim((string) ($data['kode_seri'] ?? '')));
        if ($kodeSeri === '' || mb_strlen($kodeSeri, 'UTF-8') > 40) {
            throw new InvalidArgumentException('Kode seri JRA wajib diisi (maks. 40 karakter).');
        }
        if ($this->existsKodeSeri($kodeSeri, $excludeId)) {
            throw new InvalidArgumentException("Kode seri JRA '{$kodeSeri}' sudah terdaftar.");
        }

        $jenis = trim((string) ($data['jenis_jra'] ?? ''));
        if (!in_array($jenis, self::JENIS_LIST, true)) {
            throw new InvalidArgumentException('Jenis JRA tidak valid (fasilitatif/substantif).');
        }

        $grup = strtoupper(trim((string) ($data['grup_primer'] ?? '')));
        if ($grup === '' || mb_strlen($grup, 'UTF-8') > 20) {
            throw new InvalidArgumentException('Grup primer JRA wajib diisi (maks. 20 karakter).');
        }

        $kodeKlasRaw = trim((string) ($data['kode_klasifikasi'] ?? ''));
        $kodeKlas = $kodeKlasRaw === '' ? null : strtoupper($kodeKlasRaw);
        if ($kodeKlas !== null && mb_strlen($kodeKlas, 'UTF-8') > 50) {
            throw new InvalidArgumentException('Kode klasifikasi maksimal 50 karakter.');
        }

        $namaSeri = trim((string) ($data['nama_seri'] ?? ''));
        if ($namaSeri === '' || mb_strlen($namaSeri, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Nama seri JRA wajib diisi (maks. 255 karakter).');
        }

        $subSeriRaw = trim((string) ($data['sub_seri'] ?? ''));
        $subSeri = $subSeriRaw === '' ? null : $subSeriRaw;
        if ($subSeri !== null && mb_strlen($subSeri, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Sub-seri JRA maksimal 255 karakter.');
        }

        $kwRaw = trim((string) ($data['kata_kunci_kategori'] ?? ''));
        $kw = $kwRaw === '' ? null : $kwRaw;
        if ($kw !== null && mb_strlen($kw, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Kata kunci kategori maksimal 100 karakter.');
        }

        $aktifTahun = (int) ($data['retensi_aktif_tahun'] ?? 0);
        if ($aktifTahun < 0 || $aktifTahun > 999) {
            throw new InvalidArgumentException('Retensi aktif (tahun) harus antara 0–999.');
        }

        $pemicu = trim((string) ($data['retensi_aktif_pemicu'] ?? 'sejak_diciptakan'));
        if (!in_array($pemicu, self::PEMICU_LIST, true)) {
            throw new InvalidArgumentException('Pemicu retensi aktif tidak valid.');
        }

        $aktifTeks = trim((string) ($data['retensi_aktif_teks'] ?? ''));
        if ($aktifTeks === '' || mb_strlen($aktifTeks, 'UTF-8') > 200) {
            throw new InvalidArgumentException('Teks retensi aktif wajib diisi (maks. 200 karakter).');
        }

        $inaktifTahun = (int) ($data['retensi_inaktif_tahun'] ?? 0);
        if ($inaktifTahun < 0 || $inaktifTahun > 999) {
            throw new InvalidArgumentException('Retensi inaktif (tahun) harus antara 0–999.');
        }

        $inaktifTeks = trim((string) ($data['retensi_inaktif_teks'] ?? ''));
        if ($inaktifTeks === '' || mb_strlen($inaktifTeks, 'UTF-8') > 120) {
            throw new InvalidArgumentException('Teks retensi inaktif wajib diisi (maks. 120 karakter).');
        }

        $nasib = trim((string) ($data['nasib_akhir'] ?? ''));
        if (!in_array($nasib, self::NASIB_LIST, true)) {
            throw new InvalidArgumentException('Nasib akhir JRA tidak valid.');
        }

        $skkaad = trim((string) ($data['skkaad_default'] ?? 'Biasa'));
        if (!in_array($skkaad, self::SKKAAD_LIST, true)) {
            throw new InvalidArgumentException('SKKAAD default tidak valid.');
        }

        $ketRaw = trim((string) ($data['keterangan_jra'] ?? ''));
        $ket = $ketRaw === '' ? null : $ketRaw;

        return [
            'kode_seri' => $kodeSeri,
            'jenis_jra' => $jenis,
            'grup_primer' => $grup,
            'kode_klasifikasi' => $kodeKlas,
            'urutan_pedoman' => (int) ($data['urutan_pedoman'] ?? 0),
            'nama_seri' => $namaSeri,
            'sub_seri' => $subSeri,
            'kata_kunci_kategori' => $kw,
            'retensi_aktif_tahun' => $aktifTahun,
            'retensi_aktif_pemicu' => $pemicu,
            'retensi_aktif_teks' => $aktifTeks,
            'retensi_inaktif_tahun' => $inaktifTahun,
            'retensi_inaktif_teks' => $inaktifTeks,
            'nasib_akhir' => $nasib,
            'skkaad_default' => $skkaad,
            'keterangan_jra' => $ket,
            'is_default_for_kode' => !empty($data['is_default_for_kode']) ? 1 : 0,
            'is_active' => array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1,
        ];
    }

    private function existsKodeSeri(string $kodeSeri, int $excludeId): bool
    {
        if ($excludeId > 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM master_jra WHERE UPPER(kode_seri) = UPPER(?) AND id_jra <> ?');
            $stmt->execute([$kodeSeri, $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM master_jra WHERE UPPER(kode_seri) = UPPER(?)');
            $stmt->execute([$kodeSeri]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $row['id_jra'] = (int) $row['id_jra'];
        $row['urutan_pedoman'] = (int) ($row['urutan_pedoman'] ?? 0);
        $row['retensi_aktif_tahun'] = (int) ($row['retensi_aktif_tahun'] ?? 0);
        $row['retensi_inaktif_tahun'] = (int) ($row['retensi_inaktif_tahun'] ?? 0);
        $row['is_default_for_kode'] = (int) ($row['is_default_for_kode'] ?? 0);
        $row['is_active'] = (int) ($row['is_active'] ?? 1);
        return $row;
    }
}
