<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('NumberingHelper')) {
    require_once $sarsipRoot . '/helpers/NumberingHelper.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}

final class PenomoranModel extends Model
{
    private const COLUMNS = 'id_penomoran, nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat, created_by, created_at';

    /**
     * Atomically generate and persist a new Perka BNPP document number.
     * Surat Keluar shares one unified annual counter across all sifat (B, R, SR, T).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function generate(array $input, int $userId): array
    {
        $rawKategori = trim((string) ($input['kategori'] ?? ''));
        $tanggalRaw = trim((string) ($input['tanggal'] ?? ''));
        $tahun = 0;
        if (preg_match('/^(\d{4})-\d{2}-\d{2}$/', $tanggalRaw, $m) === 1) {
            $tahun = (int) $m[1];
        }
        $lockKey = ($rawKategori !== '' && $tahun > 0 && !$this->db->inTransaction())
            ? ('esar_pen_' . $tahun . '_' . substr(md5(mb_strtolower($rawKategori, 'UTF-8')), 0, 24))
            : null;

        $lockAcquired = false;
        if ($lockKey !== null) {
            $lkStmt = $this->db->prepare('SELECT GET_LOCK(?, 10)');
            $lkStmt->execute([$lockKey]);
            $lockAcquired = ((int) $lkStmt->fetchColumn()) === 1;
        }

        try {
            $maxAttempts = 5;
            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                try {
                    return $this->transaction(
                        static fn (PDO $db): array => self::generateWithPdo($db, $input, $userId)
                    );
                } catch (PDOException $e) {
                    $sqlState = (string) $e->getCode();
                    $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
                    $retryable = ($sqlState === '40001') || $driverCode === 1213 || $driverCode === 1205;
                    if (!$retryable || $attempt >= $maxAttempts) {
                        throw $e;
                    }
                    usleep(random_int(15000, 45000) * $attempt);
                }
            }
            throw new RuntimeException('Gagal mengalokasikan nomor surat secara atomik.');
        } finally {
            if ($lockAcquired && $lockKey !== null) {
                try {
                    $relStmt = $this->db->prepare('SELECT RELEASE_LOCK(?)');
                    $relStmt->execute([$lockKey]);
                } catch (Throwable) {
                    // Best-effort lock release
                }
            }
        }
    }

    /**
     * Core number generation executed directly on a supplied PDO connection
     * so callers already inside a PDO transaction avoid nested transactions.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function generateWithPdo(PDO $db, array $input, int $userId): array
    {
        $rawKategori = trim((string) ($input['kategori'] ?? ''));
        if ($rawKategori === '') {
            throw new InvalidArgumentException('Jenis naskah (kategori) wajib dipilih.');
        }

        if (NumberingHelper::isSuratMasuk($rawKategori)) {
            throw new InvalidArgumentException(
                'Surat Masuk tidak dapat di-generate otomatis karena dicatat dari nomor pengirim eksternal.'
            );
        }

        $kodeKlas = trim((string) ($input['kode_klasifikasi'] ?? ''));
        if ($kodeKlas === '') {
            throw new InvalidArgumentException('Kode klasifikasi arsip wajib dipilih.');
        }

        $tanggalRaw = trim((string) ($input['tanggal'] ?? ''));
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalRaw);
        $dtErrors = DateTimeImmutable::getLastErrors();
        if (
            $dt === false
            || (is_array($dtErrors) && (($dtErrors['warning_count'] ?? 0) > 0 || ($dtErrors['error_count'] ?? 0) > 0))
            || $dt->format('Y-m-d') !== $tanggalRaw
        ) {
            throw new InvalidArgumentException('Tanggal surat tidak valid (gunakan format YYYY-MM-DD).');
        }

        $perihal = PengadaanTextRuns::stripInvisible(trim((string) ($input['perihal'] ?? '')));
        if ($perihal === '') {
            throw new InvalidArgumentException('Perihal / Hal surat wajib diisi.');
        }

        $tujuan = PengadaanTextRuns::stripInvisible(trim((string) ($input['tujuan_surat'] ?? '')));
        $tahun = (int) $dt->format('Y');
        $bulan = (int) $dt->format('n');
        $bulanRomawi = DateHelper::bulanRomawi($bulan);

        $jenisStmt = $db->prepare(
            'SELECT id_jenis, nama_jenis, kode_jenis, pola_nomor, butuh_sifat, butuh_tujuan, is_active
             FROM master_jenis_naskah
             WHERE LOWER(TRIM(nama_jenis)) = LOWER(?)
             LIMIT 1'
        );
        $jenisStmt->execute([$rawKategori]);
        $jenis = $jenisStmt->fetch();

        if (!is_array($jenis)) {
            throw new InvalidArgumentException("Jenis naskah '{$rawKategori}' tidak ditemukan di Master Jenis Naskah.");
        }
        if ((int) ($jenis['is_active'] ?? 0) !== 1) {
            throw new InvalidArgumentException("Jenis naskah '{$jenis['nama_jenis']}' sedang nonaktif.");
        }

        $kategori = (string) $jenis['nama_jenis'];
        if (NumberingHelper::isSuratMasuk($kategori)) {
            throw new InvalidArgumentException(
                'Surat Masuk tidak dapat di-generate otomatis karena dicatat dari nomor pengirim eksternal.'
            );
        }

        $pattern = trim((string) ($jenis['pola_nomor'] ?? ''));
        if ($pattern === '') {
            throw new InvalidArgumentException("Pola nomor untuk '{$kategori}' belum dikonfigurasi.");
        }

        $butuhSifat = (int) ($jenis['butuh_sifat'] ?? 0) === 1;
        $sifatSurat = $butuhSifat
            ? NumberingHelper::normalizeSifat((string) ($input['sifat_surat'] ?? 'B'))
            : null;

        $butuhTujuan = (int) ($jenis['butuh_tujuan'] ?? 0) === 1;
        if ($butuhTujuan && $tujuan === '') {
            throw new InvalidArgumentException("Tujuan surat wajib diisi untuk jenis naskah '{$kategori}'.");
        }
        if (!$butuhTujuan) {
            $tujuan = '';
        }

        $klasStmt = $db->prepare(
            'SELECT kode FROM klasifikasi_arsip WHERE UPPER(TRIM(kode)) = UPPER(?) LIMIT 1'
        );
        $klasStmt->execute([$kodeKlas]);
        $matchedKlas = $klasStmt->fetchColumn();
        if ($matchedKlas === false) {
            throw new InvalidArgumentException("Kode klasifikasi '{$kodeKlas}' tidak ditemukan di Klasifikasi Arsip.");
        }
        $canonicalKlas = (string) $matchedKlas;

        $unitStmt = $db->query('SELECT kode_unit_pencipta FROM app_settings ORDER BY id ASC LIMIT 1');
        $rawUnit = $unitStmt->fetchColumn();
        $unitCode = ($rawUnit !== false && trim((string) $rawUnit) !== '')
            ? strtoupper(trim((string) $rawUnit))
            : 'SARKDI';

        // Atomic annual sequence lock via dedicated penomoran_sequences row (eliminates InnoDB gap-lock deadlocks).
        // For Surat Keluar, all sifat (B, R, SR, T) share one unified annual counter.
        $yearStart = sprintf('%04d-01-01', $tahun);
        $yearEnd = sprintf('%04d-01-01', $tahun + 1);
        $ensureSeq = $db->prepare(
            'INSERT INTO penomoran_sequences (tahun, kategori, last_urut) VALUES (?, ?, 0)
             ON DUPLICATE KEY UPDATE last_urut = last_urut'
        );
        $ensureSeq->execute([$tahun, $kategori]);

        $seqStmt = $db->prepare(
            'SELECT last_urut FROM penomoran_sequences WHERE tahun = ? AND kategori = ? FOR UPDATE'
        );
        $seqStmt->execute([$tahun, $kategori]);
        $seqLast = (int) ($seqStmt->fetchColumn() ?: 0);

        // Non-locking reconciliation against penomoran_surat so manually imported numbers never collide
        $maxStmt = $db->prepare(
            'SELECT COALESCE(MAX(nomor_urut), 0) FROM penomoran_surat WHERE tanggal >= ? AND tanggal < ? AND kategori = ?'
        );
        $maxStmt->execute([$yearStart, $yearEnd, $kategori]);
        $tableMax = (int) ($maxStmt->fetchColumn() ?: 0);

        $nextUrut = max($seqLast, $tableMax) + 1;

        $updSeq = $db->prepare('UPDATE penomoran_sequences SET last_urut = ? WHERE tahun = ? AND kategori = ?');
        $updSeq->execute([$nextUrut, $tahun, $kategori]);

        $nextUrut3 = str_pad((string) $nextUrut, 3, '0', STR_PAD_LEFT);

        $kodeJenis = strtoupper(trim((string) ($jenis['kode_jenis'] ?? '')));
        $nomorSurat = NumberingHelper::formatPattern($pattern, [
            'KODE' => $kodeJenis,
            'SIFAT' => $sifatSurat ?? $kodeJenis,
            'URUT' => (string) $nextUrut,
            'URUT3' => $nextUrut3,
            'KLAS' => $canonicalKlas,
            'BULAN' => $bulanRomawi,
            'UNIT' => $unitCode,
            'TAHUN' => (string) $tahun,
        ]);

        $insertStmt = $db->prepare(
            "INSERT INTO penomoran_surat
             (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai, sifat_surat, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'belum', ?, ?)"
        );
        $insertStmt->execute([
            $nomorSurat,
            $tanggalRaw,
            $perihal,
            $tujuan,
            $kategori,
            $canonicalKlas,
            $nextUrut,
            $sifatSurat,
            $userId > 0 ? $userId : null,
        ]);

        $newId = (int) $db->lastInsertId();
        $fetchStmt = $db->prepare('SELECT ' . self::COLUMNS . ' FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
        $fetchStmt->execute([$newId]);
        $row = $fetchStmt->fetch();

        if (!is_array($row)) {
            throw new RuntimeException('Gagal memuat ulang nomor surat yang baru dibuat.');
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listAll(array $filters = []): array
    {
        $wheres = [];
        $params = [];

        if (!empty($filters['kategori']) && is_string($filters['kategori'])) {
            $wheres[] = 'kategori = ?';
            $params[] = trim($filters['kategori']);
        }

        if (!empty($filters['tahun'])) {
            $wheres[] = 'YEAR(tanggal) = ?';
            $params[] = (int) $filters['tahun'];
        }

        if (!empty($filters['status_terpakai']) && in_array($filters['status_terpakai'], ['belum', 'sudah'], true)) {
            $wheres[] = 'status_terpakai = ?';
            $params[] = $filters['status_terpakai'];
        }

        if (!empty($filters['exclude_surat_masuk'])) {
            $wheres[] = "LOWER(TRIM(kategori)) <> 'surat masuk'";
        }

        if (!empty($filters['only_sprin'])) {
            $wheres[] = "(LOWER(TRIM(kategori)) = 'surat perintah' OR UPPER(TRIM(nomor_surat)) LIKE 'SPRIN%')";
        }

        if (!empty($filters['q']) && is_string($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $wheres[] = '(nomor_surat LIKE ? OR perihal LIKE ? OR tujuan_surat LIKE ? OR kode_klasifikasi LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = 'SELECT ' . self::COLUMNS . ' FROM penomoran_surat';
        if ($wheres !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $wheres);
        }
        $sql .= ' ORDER BY tanggal DESC, id_penomoran DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Unused internal numbers eligible for Mode 1 Arsip input (or SPRIN-only for E-SPPD).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listUnused(bool $onlySprin = false): array
    {
        $filters = [
            'status_terpakai' => 'belum',
            'exclude_surat_masuk' => true,
        ];
        if ($onlySprin) {
            $filters['only_sprin'] = true;
        }
        $rows = $this->listAll($filters);
        if ($rows === []) {
            return [];
        }

        $jenisMeta = [];
        foreach ($this->db->query('SELECT nama_jenis, butuh_sifat, butuh_tujuan FROM master_jenis_naskah')->fetchAll(PDO::FETCH_ASSOC) as $j) {
            $k = mb_strtolower(trim((string) ($j['nama_jenis'] ?? '')), 'UTF-8');
            if ($k !== '') {
                $jenisMeta[$k] = [
                    'butuh_sifat' => (int) ($j['butuh_sifat'] ?? 0),
                    'butuh_tujuan' => (int) ($j['butuh_tujuan'] ?? 0),
                ];
            }
        }
        foreach ($rows as &$r) {
            $k = mb_strtolower(trim((string) ($r['kategori'] ?? '')), 'UTF-8');
            $r['butuh_sifat'] = $jenisMeta[$k]['butuh_sifat'] ?? 0;
            $r['butuh_tujuan'] = $jenisMeta[$k]['butuh_tujuan'] ?? 0;
        }
        unset($r);
        return $rows;
    }

    /**
     * All registered or archived internal numbers for E-SPPD SPT selection, excluding Surat Masuk.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForSptSelect(): array
    {
        return $this->listAll([
            'exclude_surat_masuk' => true,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $idPenomoran): ?array
    {
        if ($idPenomoran <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
        $stmt->execute([$idPenomoran]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function markUsed(int $idPenomoran): void
    {
        if ($idPenomoran <= 0) {
            return;
        }
        $stmt = $this->db->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?");
        $stmt->execute([$idPenomoran]);
    }

    public function isReferencedInDocuments(int $idPenomoran, string $nomorSurat = ''): bool
    {
        if ($idPenomoran <= 0) {
            return false;
        }
        $cleanNomor = trim($nomorSurat);
        if ($cleanNomor !== '') {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM documents
                 WHERE id_penomoran = ?
                    OR (id_penomoran IS NULL AND LOWER(TRIM(kategori)) <> 'surat masuk' AND nomor_surat = ?)"
            );
            $stmt->execute([$idPenomoran, $cleanNomor]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE id_penomoran = ?');
            $stmt->execute([$idPenomoran]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $idPenomoran): bool
    {
        if ($idPenomoran <= 0) {
            return false;
        }
        return $this->transaction(static function (PDO $db) use ($idPenomoran): bool {
            $sel = $db->prepare('SELECT tanggal, kategori FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1 FOR UPDATE');
            $sel->execute([$idPenomoran]);
            $meta = $sel->fetch(PDO::FETCH_ASSOC);
            if (!is_array($meta)) {
                return false;
            }

            $stmt = $db->prepare('DELETE FROM penomoran_surat WHERE id_penomoran = ?');
            $stmt->execute([$idPenomoran]);
            $deleted = $stmt->rowCount() > 0;

            if ($deleted) {
                $tgl = trim((string) ($meta['tanggal'] ?? ''));
                $kat = trim((string) ($meta['kategori'] ?? ''));
                if ($kat !== '' && preg_match('/^(\d{4})-/', $tgl, $m) === 1) {
                    $tahun = (int) $m[1];
                    $yearStart = sprintf('%04d-01-01', $tahun);
                    $yearEnd = sprintf('%04d-01-01', $tahun + 1);
                    $seqLock = $db->prepare(
                        'SELECT last_urut FROM penomoran_sequences WHERE tahun = ? AND kategori = ? FOR UPDATE'
                    );
                    $seqLock->execute([$tahun, $kat]);
                    if ($seqLock->fetchColumn() !== false) {
                        $maxStmt = $db->prepare(
                            'SELECT COALESCE(MAX(nomor_urut), 0) FROM penomoran_surat WHERE tanggal >= ? AND tanggal < ? AND kategori = ?'
                        );
                        $maxStmt->execute([$yearStart, $yearEnd, $kat]);
                        $newLast = (int) ($maxStmt->fetchColumn() ?: 0);
                        $upd = $db->prepare(
                            'UPDATE penomoran_sequences SET last_urut = ? WHERE tahun = ? AND kategori = ?'
                        );
                        $upd->execute([$newLast, $tahun, $kat]);
                    }
                }
            }

            return $deleted;
        });
    }

    public function isReferencedInSppd(int $idPenomoran): bool
    {
        if ($idPenomoran <= 0) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM sppd_perjalanan WHERE id_penomoran = ?');
            $stmt->execute([$idPenomoran]);
            if ((int) $stmt->fetchColumn() > 0) {
                return true;
            }
            $docRefStmt = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM sppd_perjalanan sp
                 INNER JOIN documents d ON d.id_doc = sp.id_doc
                 WHERE d.id_penomoran = ?'
            );
            $docRefStmt->execute([$idPenomoran]);
            return (int) $docRefStmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $sqlState = (string) $e->getCode();
            if ($sqlState === '42S02' || $sqlState === '42S22') {
                return false;
            }
            throw $e;
        }
    }

    public function isReferencedInPengadaan(int $idPenomoran, string $nomorSurat = ''): bool
    {
        if ($idPenomoran <= 0) {
            return false;
        }
        $cleanNomor = trim($nomorSurat);
        try {
            if ($cleanNomor !== '') {
                $dokStmt = $this->db->prepare(
                    'SELECT COUNT(*) FROM pengadaan_dokumen
                     WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_dokumen = ?)'
                );
                $dokStmt->execute([$idPenomoran, $cleanNomor]);
            } else {
                $dokStmt = $this->db->prepare('SELECT COUNT(*) FROM pengadaan_dokumen WHERE id_penomoran = ?');
                $dokStmt->execute([$idPenomoran]);
            }
            if ((int) $dokStmt->fetchColumn() > 0) {
                return true;
            }

            if ($cleanNomor !== '') {
                $konStmt = $this->db->prepare(
                    'SELECT COUNT(*) FROM pengadaan_kontrak
                     WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_kontrak = ?)'
                );
                $konStmt->execute([$idPenomoran, $cleanNomor]);
            } else {
                $konStmt = $this->db->prepare('SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_penomoran = ?');
                $konStmt->execute([$idPenomoran]);
            }
            return (int) $konStmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $sqlState = (string) $e->getCode();
            if ($sqlState === '42S02' || $sqlState === '42S22') {
                return false;
            }
            throw $e;
        }
    }

    /**
     * Unused internal numbers filtered by kategori (used by Pengadaan existing-number picker).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listUnusedByKategori(string $kategori): array
    {
        $clean = trim($kategori);
        if ($clean === '' || NumberingHelper::isSuratMasuk($clean)) {
            return [];
        }
        return $this->listAll([
            'kategori' => $clean,
            'status_terpakai' => 'belum',
            'exclude_surat_masuk' => true,
        ]);
    }
}
