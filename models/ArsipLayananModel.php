<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}

final class ArsipLayananModel extends Model
{
    public const JENIS_PEMINJAMAN = 'peminjaman_fisik';
    public const JENIS_FOTOKOPI = 'fotokopi_salinan';
    public const JENIS_AKSES_DIGITAL = 'akses_digital';

    public const JENIS_LIST = [
        self::JENIS_PEMINJAMAN,
        self::JENIS_FOTOKOPI,
        self::JENIS_AKSES_DIGITAL,
    ];

    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_DIKEMBALIKAN = 'dikembalikan';
    public const STATUS_SELESAI = 'selesai';

    public const STATUS_LIST = [
        self::STATUS_DIPINJAM,
        self::STATUS_DIKEMBALIKAN,
        self::STATUS_SELESAI,
    ];

    public const JENIS_LABELS = [
        self::JENIS_PEMINJAMAN => 'Peminjaman Fisik',
        self::JENIS_FOTOKOPI => 'Fotokopi / Salinan',
        self::JENIS_AKSES_DIGITAL => 'Akses Digital',
    ];

    public const STATUS_LABELS = [
        self::STATUS_DIPINJAM => 'Dipinjam',
        self::STATUS_DIKEMBALIKAN => 'Dikembalikan',
        self::STATUS_SELESAI => 'Selesai',
    ];

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function list(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['jenis_layanan'])) {
            $jenis = trim((string) $filters['jenis_layanan']);
            if (in_array($jenis, self::JENIS_LIST, true)) {
                $where[] = 'l.jenis_layanan = ?';
                $params[] = $jenis;
            }
        }

        if (!empty($filters['status_layanan'])) {
            $status = trim((string) $filters['status_layanan']);
            if (in_array($status, self::STATUS_LIST, true)) {
                $where[] = 'l.status_layanan = ?';
                $params[] = $status;
            }
        }

        if (isset($filters['tahun']) && (int) $filters['tahun'] >= 2000 && (int) $filters['tahun'] <= 2155) {
            $where[] = 'YEAR(l.tgl_pinjam) = ?';
            $params[] = (int) $filters['tahun'];
        }

        if (isset($filters['id_berkas']) && (int) $filters['id_berkas'] > 0) {
            $where[] = 'l.id_berkas = ?';
            $params[] = (int) $filters['id_berkas'];
        }

        if (isset($filters['id_doc']) && (int) $filters['id_doc'] > 0) {
            $where[] = 'l.id_doc = ?';
            $params[] = (int) $filters['id_doc'];
        }

        if (!empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(l.nama_peminjam LIKE ? OR l.unit_peminjam LIKE ? OR l.keperluan LIKE ?
                        OR b.judul_berkas LIKE ? OR d.nomor_surat LIKE ? OR d.judul LIKE ?)';
            array_push($params, $q, $q, $q, $q, $q, $q);
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $sql = 'SELECT l.id_layanan, l.id_berkas, l.id_doc, l.jenis_layanan,
                       l.id_pegawai, l.id_user_akses, l.nama_peminjam, l.unit_peminjam,
                       l.keperluan, l.tgl_pinjam, l.tgl_jatuh_tempo, l.tgl_kembali,
                       l.status_layanan, l.catatan, l.dicatat_oleh, l.created_at,
                       b.tahun_berkas, b.grup_primer, b.no_berkas,
                       b.kode_klasifikasi AS berkas_kode_klasifikasi, b.judul_berkas,
                       d.nomor_surat, d.judul AS doc_judul,
                       p.nip AS pegawai_nip, p.jabatan AS pegawai_jabatan,
                       u.nama_lengkap AS dicatat_oleh_name,
                       ua.nama_lengkap AS user_akses_name
                FROM arsip_layanan l
                LEFT JOIN arsip_berkas b ON b.id_berkas = l.id_berkas
                LEFT JOIN documents d ON d.id_doc = l.id_doc
                LEFT JOIN pegawai p ON p.id_pegawai = l.id_pegawai
                LEFT JOIN users u ON u.id_user = l.dicatat_oleh
                LEFT JOIN users ua ON ua.id_user = l.id_user_akses'
            . $whereSql
            . ' ORDER BY l.tgl_pinjam DESC, l.id_layanan DESC';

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
            'SELECT id_layanan, id_berkas, id_doc, jenis_layanan, id_pegawai, id_user_akses,
                    nama_peminjam, unit_peminjam, keperluan, tgl_pinjam, tgl_jatuh_tempo,
                    tgl_kembali, status_layanan, catatan, dicatat_oleh, created_at
             FROM arsip_layanan
             WHERE id_layanan = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $this->normalizeRow($row) : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data, int $userId): int
    {
        $jenis = trim((string) ($data['jenis_layanan'] ?? self::JENIS_PEMINJAMAN));
        if (!in_array($jenis, self::JENIS_LIST, true)) {
            throw new InvalidArgumentException('Jenis layanan arsip tidak valid.');
        }

        $idBerkas = isset($data['id_berkas']) && (int) $data['id_berkas'] > 0 ? (int) $data['id_berkas'] : null;
        if ($idBerkas !== null) {
            $chkBerkas = $this->db->prepare('SELECT id_berkas FROM arsip_berkas WHERE id_berkas = ? LIMIT 1');
            $chkBerkas->execute([$idBerkas]);
            if ($chkBerkas->fetchColumn() === false) {
                throw new InvalidArgumentException('Berkas arsip yang dipilih tidak ditemukan.');
            }
        }

        $idDoc = isset($data['id_doc']) && (int) $data['id_doc'] > 0 ? (int) $data['id_doc'] : null;
        if ($idDoc !== null) {
            $chkDoc = $this->db->prepare('SELECT id_doc, id_berkas FROM documents WHERE id_doc = ? LIMIT 1');
            $chkDoc->execute([$idDoc]);
            $docRow = $chkDoc->fetch(PDO::FETCH_ASSOC);
            if (!is_array($docRow)) {
                throw new InvalidArgumentException('Dokumen arsip yang dipilih tidak ditemukan.');
            }
            if ($idBerkas === null && $docRow['id_berkas'] !== null && (int) $docRow['id_berkas'] > 0) {
                $idBerkas = (int) $docRow['id_berkas'];
            }
        }

        $idPegawai = isset($data['id_pegawai']) && (int) $data['id_pegawai'] > 0 ? (int) $data['id_pegawai'] : null;
        $namaPeminjam = trim((string) ($data['nama_peminjam'] ?? ''));
        $unitPeminjam = trim((string) ($data['unit_peminjam'] ?? ''));

        if ($idPegawai !== null) {
            $chkPeg = $this->db->prepare(
                'SELECT id_pegawai, nama_lengkap, unit_kerja, jabatan FROM pegawai WHERE id_pegawai = ? LIMIT 1'
            );
            $chkPeg->execute([$idPegawai]);
            $pegRow = $chkPeg->fetch(PDO::FETCH_ASSOC);
            if (!is_array($pegRow)) {
                throw new InvalidArgumentException('Data pegawai peminjam tidak ditemukan.');
            }
            if ($namaPeminjam === '') {
                $namaPeminjam = trim((string) ($pegRow['nama_lengkap'] ?? ''));
            }
            if ($unitPeminjam === '') {
                $unitPeminjam = trim((string) (($pegRow['unit_kerja'] ?? '') !== '' ? $pegRow['unit_kerja'] : ($pegRow['jabatan'] ?? '')));
            }
        }

        if ($namaPeminjam === '') {
            throw new InvalidArgumentException('Nama peminjam wajib diisi.');
        }
        if (mb_strlen($namaPeminjam, 'UTF-8') > 150) {
            $namaPeminjam = mb_substr($namaPeminjam, 0, 150, 'UTF-8');
        }
        $unitPeminjamVal = $unitPeminjam !== '' ? mb_substr($unitPeminjam, 0, 150, 'UTF-8') : null;

        $keperluan = trim((string) ($data['keperluan'] ?? ''));
        if ($keperluan === '') {
            throw new InvalidArgumentException('Keperluan layanan arsip wajib diisi.');
        }
        $keperluan = mb_substr($keperluan, 0, 255, 'UTF-8');

        $tglPinjam = trim((string) ($data['tgl_pinjam'] ?? ''));
        if ($tglPinjam === '') {
            $tglPinjam = RetentionService::todayWita();
        } elseif (!RetentionService::isValidDate($tglPinjam)) {
            throw new InvalidArgumentException('Tanggal pinjam/layanan tidak valid (format YYYY-MM-DD).');
        }

        $rawJatuhTempo = trim((string) ($data['tgl_jatuh_tempo'] ?? ''));
        $tglJatuhTempo = null;
        if ($rawJatuhTempo !== '') {
            if (!RetentionService::isValidDate($rawJatuhTempo)) {
                throw new InvalidArgumentException('Tanggal jatuh tempo tidak valid (format YYYY-MM-DD).');
            }
            if ($rawJatuhTempo < $tglPinjam) {
                throw new InvalidArgumentException('Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.');
            }
            $tglJatuhTempo = $rawJatuhTempo;
        }

        $rawKembali = trim((string) ($data['tgl_kembali'] ?? ''));
        $tglKembali = null;
        if ($rawKembali !== '') {
            if (!RetentionService::isValidDate($rawKembali)) {
                throw new InvalidArgumentException('Tanggal kembali tidak valid (format YYYY-MM-DD).');
            }
            if ($rawKembali < $tglPinjam) {
                throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
            }
            $tglKembali = $rawKembali;
        }

        $statusRaw = trim((string) ($data['status_layanan'] ?? ''));
        if ($statusRaw !== '') {
            if (!in_array($statusRaw, self::STATUS_LIST, true)) {
                throw new InvalidArgumentException('Status layanan arsip tidak valid.');
            }
            $status = $statusRaw;
        } elseif ($jenis === self::JENIS_PEMINJAMAN) {
            $status = $tglKembali !== null ? self::STATUS_DIKEMBALIKAN : self::STATUS_DIPINJAM;
        } else {
            $status = self::STATUS_SELESAI;
        }

        $rawCatatan = trim((string) ($data['catatan'] ?? ''));
        $catatan = $rawCatatan !== '' ? mb_substr($rawCatatan, 0, 255, 'UTF-8') : null;

        $idUserAkses = isset($data['id_user_akses']) && (int) $data['id_user_akses'] > 0
            ? (int) $data['id_user_akses']
            : null;

        $ins = $this->db->prepare(
            'INSERT INTO arsip_layanan (
                id_berkas, id_doc, jenis_layanan, id_pegawai, id_user_akses,
                nama_peminjam, unit_peminjam, keperluan,
                tgl_pinjam, tgl_jatuh_tempo, tgl_kembali,
                status_layanan, catatan, dicatat_oleh
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $idBerkas,
            $idDoc,
            $jenis,
            $idPegawai,
            $idUserAkses,
            $namaPeminjam,
            $unitPeminjamVal,
            $keperluan,
            $tglPinjam,
            $tglJatuhTempo,
            $tglKembali,
            $status,
            $catatan,
            $userId > 0 ? $userId : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function markReturned(int $id, string $tglKembali): bool
    {
        if ($id <= 0) {
            return false;
        }
        $cleanDate = trim($tglKembali);
        if (!RetentionService::isValidDate($cleanDate)) {
            throw new InvalidArgumentException('Tanggal kembali tidak valid (format YYYY-MM-DD).');
        }

        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }
        if (
            (string) ($existing['jenis_layanan'] ?? '') !== self::JENIS_PEMINJAMAN
            || (string) ($existing['status_layanan'] ?? '') !== self::STATUS_DIPINJAM
        ) {
            return false;
        }
        $tglPinjam = (string) ($existing['tgl_pinjam'] ?? '');
        if ($tglPinjam !== '' && $cleanDate < $tglPinjam) {
            throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
        }

        $stmt = $this->db->prepare(
            "UPDATE arsip_layanan
             SET tgl_kembali = ?, status_layanan = 'dikembalikan'
             WHERE id_layanan = ?
               AND jenis_layanan = 'peminjaman_fisik'
               AND status_layanan = 'dipinjam'"
        );
        $stmt->execute([$cleanDate, $id]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM arsip_layanan WHERE id_layanan = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Atomically record a deduplicated digital access log entry per
     * (jenis_layanan='akses_digital', id_user_akses, id_doc, tgl_pinjam=todayWita()).
     */
    public function logDigitalAccess(int $idDoc, int $userId, string $namaUser): void
    {
        if ($idDoc <= 0 || $userId <= 0) {
            return;
        }

        $docStmt = $this->db->prepare('SELECT id_berkas FROM documents WHERE id_doc = ? LIMIT 1');
        $docStmt->execute([$idDoc]);
        $docRow = $docStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($docRow)) {
            return;
        }

        $idBerkas = ($docRow['id_berkas'] !== null && (int) $docRow['id_berkas'] > 0)
            ? (int) $docRow['id_berkas']
            : null;
        $safeNama = trim($namaUser);
        if ($safeNama === '') {
            $safeNama = 'Pengguna #' . $userId;
        }
        $safeNama = mb_substr($safeNama, 0, 150, 'UTF-8');
        $today = RetentionService::todayWita();

        $sql = "INSERT INTO arsip_layanan (
                    id_berkas, id_doc, jenis_layanan, id_pegawai, id_user_akses,
                    nama_peminjam, unit_peminjam, keperluan,
                    tgl_pinjam, status_layanan, dicatat_oleh
                )
                SELECT ?, ?, 'akses_digital', NULL, ?, ?, NULL, 'Pratinjau / unduh arsip digital', ?, 'selesai', ?
                FROM DUAL
                WHERE NOT EXISTS (
                    SELECT 1 FROM arsip_layanan
                    WHERE jenis_layanan = 'akses_digital'
                      AND id_user_akses = ?
                      AND id_doc = ?
                      AND tgl_pinjam = ?
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $idBerkas,
            $idDoc,
            $userId,
            $safeNama,
            $today,
            $userId,
            $userId,
            $idDoc,
            $today,
        ]);
    }

    /**
     * Minimal employee lookup strictly for archive borrower selection (admin/administrator).
     * NEVER selects or returns no_rekening, nama_bank, tanggal_lahir, or no_hp.
     *
     * @return array{items: array<int, array{id_pegawai: int, nama_lengkap: string, nip: string, pangkat_golongan: string, jabatan: string, unit_kerja: string}>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function searchPegawaiMinimal(string $q, int $page = 1, int $perPage = 10): array
    {
        $cleanQ = trim($q);
        $safePage = max(1, $page);
        $safePerPage = max(1, min(50, $perPage));
        $offset = ($safePage - 1) * $safePerPage;

        $whereSql = '';
        $params = [];
        if ($cleanQ !== '') {
            $like = '%' . $cleanQ . '%';
            $whereSql = ' WHERE (nama_lengkap LIKE ? OR nip LIKE ? OR jabatan LIKE ? OR unit_kerja LIKE ?)';
            $params = [$like, $like, $like, $like];
        }

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM pegawai' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = 'SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, unit_kerja
                FROM pegawai'
            . $whereSql
            . ' ORDER BY nama_lengkap ASC, id_pegawai ASC'
            . ' LIMIT ' . $safePerPage . ' OFFSET ' . $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id_pegawai' => (int) $row['id_pegawai'],
                'nama_lengkap' => (string) ($row['nama_lengkap'] ?? ''),
                'nip' => (string) ($row['nip'] ?? ''),
                'pangkat_golongan' => (string) ($row['pangkat_golongan'] ?? ''),
                'jabatan' => (string) ($row['jabatan'] ?? ''),
                'unit_kerja' => (string) ($row['unit_kerja'] ?? ''),
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $safePage,
            'per_page' => $safePerPage,
            'total_pages' => max(1, (int) ceil($total / $safePerPage)),
        ];
    }

    /**
     * @return int[]
     */
    public function availableYears(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT YEAR(tgl_pinjam) AS yr FROM arsip_layanan WHERE tgl_pinjam IS NOT NULL ORDER BY yr DESC'
        );
        $years = $stmt ? array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)) : [];
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        if (!in_array($currentYear, $years, true)) {
            $years[] = $currentYear;
            rsort($years);
        }
        return $years;
    }

    /**
     * @return array{total: int, dipinjam: int, dikembalikan: int, selesai: int, peminjaman_fisik: int, fotokopi_salinan: int, akses_digital: int}
     */
    public function stats(?int $tahun = null): array
    {
        $params = [];
        $whereSql = '';
        if ($tahun !== null && $tahun >= 2000 && $tahun <= 2155) {
            $whereSql = ' WHERE YEAR(tgl_pinjam) = ?';
            $params[] = $tahun;
        }
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status_layanan = 'dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
                SUM(CASE WHEN status_layanan = 'dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan,
                SUM(CASE WHEN status_layanan = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN jenis_layanan = 'peminjaman_fisik' THEN 1 ELSE 0 END) AS peminjaman_fisik,
                SUM(CASE WHEN jenis_layanan = 'fotokopi_salinan' THEN 1 ELSE 0 END) AS fotokopi_salinan,
                SUM(CASE WHEN jenis_layanan = 'akses_digital' THEN 1 ELSE 0 END) AS akses_digital
             FROM arsip_layanan" . $whereSql
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'dipinjam' => (int) ($row['dipinjam'] ?? 0),
            'dikembalikan' => (int) ($row['dikembalikan'] ?? 0),
            'selesai' => (int) ($row['selesai'] ?? 0),
            'peminjaman_fisik' => (int) ($row['peminjaman_fisik'] ?? 0),
            'fotokopi_salinan' => (int) ($row['fotokopi_salinan'] ?? 0),
            'akses_digital' => (int) ($row['akses_digital'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $row['id_layanan'] = (int) $row['id_layanan'];
        $row['id_berkas'] = isset($row['id_berkas']) && $row['id_berkas'] !== null ? (int) $row['id_berkas'] : null;
        $row['id_doc'] = isset($row['id_doc']) && $row['id_doc'] !== null ? (int) $row['id_doc'] : null;
        $row['id_pegawai'] = isset($row['id_pegawai']) && $row['id_pegawai'] !== null ? (int) $row['id_pegawai'] : null;
        $row['id_user_akses'] = isset($row['id_user_akses']) && $row['id_user_akses'] !== null ? (int) $row['id_user_akses'] : null;
        $row['dicatat_oleh'] = isset($row['dicatat_oleh']) && $row['dicatat_oleh'] !== null ? (int) $row['dicatat_oleh'] : null;
        if (array_key_exists('tahun_berkas', $row) && $row['tahun_berkas'] !== null) {
            $row['tahun_berkas'] = (int) $row['tahun_berkas'];
        }
        if (array_key_exists('no_berkas', $row) && $row['no_berkas'] !== null) {
            $row['no_berkas'] = (int) $row['no_berkas'];
        }
        return $row;
    }
}
