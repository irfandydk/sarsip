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
     * True untuk error lock yang aman di-retry pada batas transaksi (deadlock / lock wait / serialization).
     */
    public static function isRetryableLockError(PDOException $e): bool
    {
        $sqlState = (string) $e->getCode();
        $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
        return $sqlState === '40001' || $driverCode === 1213 || $driverCode === 1205;
    }

    /**
     * Jalankan callback (yang harus memulai transaksi sendiri) dengan retry eksponensial untuk deadlock InnoDB.
     */
    public static function withLockRetry(callable $fn, int $maxAttempts = 5): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $fn();
            } catch (PDOException $e) {
                if (!self::isRetryableLockError($e) || $attempt >= $maxAttempts) {
                    throw $e;
                }
                usleep(random_int(15000, 45000) * $attempt);
            }
        }
    }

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
            ? ('esar_pen_' . $tahun . '_' . substr(hash('sha256', mb_strtolower($rawKategori, 'UTF-8')), 0, 24))
            : null;

        $lockAcquired = false;
        if ($lockKey !== null) {
            $lkStmt = $this->db->prepare('SELECT GET_LOCK(?, 10)');
            $lkStmt->execute([$lockKey]);
            $lockAcquired = ((int) $lkStmt->fetchColumn()) === 1;
        }

        try {
            return self::withLockRetry(function () use ($input, $userId): array {
                return $this->transaction(
                    static fn (PDO $db): array => self::generateWithPdo($db, $input, $userId)
                );
            });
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
        // Lock the annual sequence row first with an exclusive lock so concurrent transactions
        // queue instead of deadlocking on INSERT ... ON DUPLICATE KEY UPDATE lock conversion (K4-C01).
        $seqStmt = $db->prepare(
            'SELECT last_urut FROM penomoran_sequences WHERE tahun = ? AND kategori = ? FOR UPDATE'
        );
        $seqStmt->execute([$tahun, $kategori]);
        $seqRow = $seqStmt->fetchColumn();
        if ($seqRow === false) {
            // Row does not exist yet: insert it (no-op if a concurrent transaction won the race)
            // then take the exclusive lock.
            $ensureSeq = $db->prepare(
                'INSERT IGNORE INTO penomoran_sequences (tahun, kategori, last_urut) VALUES (?, ?, 0)'
            );
            $ensureSeq->execute([$tahun, $kategori]);
            $seqStmt->execute([$tahun, $kategori]);
            $seqRow = $seqStmt->fetchColumn();
        }
        $seqLast = (int) ($seqRow ?: 0);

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
            $wheres[] = "LOWER(TRIM(kategori)) = 'surat perintah'";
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

    /**
     * Hapus banyak nomor surat secara massal sesuai aturan per baris.
     * Nomor 'belum' boleh dihapus; nomor 'sudah' hanya yatim (Administrator);
     * nomor yang masih dirujuk kontrak yang dibatalkan dibersihkan dulu (Administrator).
     *
     * @param array<int, mixed> $ids
     * @return array{deleted: array<int, string>, skipped: array<string, int>}
     */
    public function bulkDeleteEligible(array $ids, string $grupScope, int $userId, bool $isAdministrator): array
    {
        $deleted = [];
        $skipped = [];
        $bump = static function (string $reason) use (&$skipped): void {
            $skipped[$reason] = ($skipped[$reason] ?? 0) + 1;
        };

        foreach ($ids as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0) {
                continue;
            }
            $row = $this->find($id);
            if ($row === null) {
                $bump('tidak ditemukan');
                continue;
            }
            if ($grupScope !== '') {
                $gStmt = $this->db->prepare('SELECT grup FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1');
                $gStmt->execute([trim((string) ($row['kategori'] ?? ''))]);
                $grup = strtolower((string) ($gStmt->fetchColumn() ?: ''));
                if ($grup !== $grupScope) {
                    $bump('bukan kategori ' . $grupScope);
                    continue;
                }
            }
            $nomor = trim((string) ($row['nomor_surat'] ?? ''));
            $summary = $this->referenceSummary($id, $nomor);
            if ($summary['documents'] || $summary['sppd'] || $summary['pengadaan_active'] || !empty($summary['surat_dinas'])) {
                $bump('masih dirujuk modul lain');
                continue;
            }
            $isCancelled = !empty($summary['pengadaan_cancelled']);
            if ($isCancelled) {
                if (!$isAdministrator) {
                    $bump('kontrak dibatalkan (perlu Administrator)');
                    continue;
                }
                if (!$this->detachCancelledContractReferences($id, $userId)) {
                    $bump('gagal melepas referensi kontrak dibatalkan');
                    continue;
                }
                $summary = $this->referenceSummary($id, $nomor);
                if ($summary['documents'] || $summary['sppd'] || $summary['pengadaan_active'] || $summary['pengadaan_cancelled'] || !empty($summary['surat_dinas'])) {
                    $bump('masih dirujuk setelah pelepasan');
                    continue;
                }
            }
            if ((string) ($row['status_terpakai'] ?? '') === 'sudah' && empty($summary['orphan']) && !$isCancelled) {
                $bump('sudah terpakai');
                continue;
            }
            if (!empty($summary['orphan']) && !$isAdministrator) {
                $bump('nomor yatim (perlu Administrator)');
                continue;
            }
            if ($this->delete($id)) {
                $deleted[] = $nomor !== '' ? $nomor : ('#' . $id);
            } else {
                $bump('gagal dihapus');
            }
        }

        return ['deleted' => $deleted, 'skipped' => $skipped];
    }

    private function detachCancelledContractReferences(int $idPenomoran, int $userId): bool
    {
        if (!class_exists('PengadaanPenomoranService')) {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            require_once $root . '/services/PengadaanPenomoranService.php';
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT d.id_kontrak, d.kode_dokumen, k.deleted_at
                 FROM pengadaan_dokumen d
                 JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
                 WHERE d.id_penomoran = ?'
            );
            $stmt->execute([$idPenomoran]);
            $refs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($refs as $ref) {
                if (($ref['deleted_at'] ?? null) === null) {
                    return false;
                }
                $res = PengadaanPenomoranService::deleteDocumentNumber(
                    (int) $ref['id_kontrak'],
                    (string) $ref['kode_dokumen'],
                    $userId
                );
                if (empty($res['status'])) {
                    return false;
                }
            }
            $this->db->prepare(
                'UPDATE pengadaan_kontrak SET id_penomoran = NULL, nomor_kontrak = NULL
                 WHERE id_penomoran = ? AND deleted_at IS NOT NULL'
            )->execute([$idPenomoran]);
            return true;
        } catch (Throwable $e) {
            error_log('PenomoranModel::detachCancelledContractReferences error: ' . $e->getMessage());
            return false;
        }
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
        [$active] = $this->pengadaanReferenceFlags($idPenomoran, $nomorSurat);
        return $active;
    }

    /**
     * Flag referensi pengadaan: kontrak aktif (deleted_at IS NULL) vs kontrak dibatalkan (soft-deleted).
     * Soft-deleted contracts do not count as active references so orphan numbers can be released after purge.
     *
     * @return array{0: bool, 1: bool}
     */
    private function pengadaanReferenceFlags(int $idPenomoran, string $nomorSurat = ''): array
    {
        $cleanNomor = trim($nomorSurat);
        $active = false;
        $cancelled = false;
        try {
            if ($cleanNomor !== '') {
                $dokStmt = $this->db->prepare(
                    'SELECT k.deleted_at
                     FROM pengadaan_dokumen d
                     INNER JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
                     WHERE d.id_penomoran = ? OR (d.id_penomoran IS NULL AND d.nomor_dokumen = ?)'
                );
                $dokStmt->execute([$idPenomoran, $cleanNomor]);
            } else {
                $dokStmt = $this->db->prepare(
                    'SELECT k.deleted_at
                     FROM pengadaan_dokumen d
                     INNER JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
                     WHERE d.id_penomoran = ?'
                );
                $dokStmt->execute([$idPenomoran]);
            }
            foreach ($dokStmt->fetchAll(PDO::FETCH_COLUMN) as $deletedAt) {
                if ($deletedAt === null) {
                    $active = true;
                } else {
                    $cancelled = true;
                }
            }

            if ($cleanNomor !== '') {
                $konStmt = $this->db->prepare(
                    'SELECT deleted_at FROM pengadaan_kontrak
                     WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_kontrak = ?)'
                );
                $konStmt->execute([$idPenomoran, $cleanNomor]);
            } else {
                $konStmt = $this->db->prepare('SELECT deleted_at FROM pengadaan_kontrak WHERE id_penomoran = ?');
                $konStmt->execute([$idPenomoran]);
            }
            foreach ($konStmt->fetchAll(PDO::FETCH_COLUMN) as $deletedAt) {
                if ($deletedAt === null) {
                    $active = true;
                } else {
                    $cancelled = true;
                }
            }
        } catch (PDOException $e) {
            $sqlState = (string) $e->getCode();
            if ($sqlState === '42S02' || $sqlState === '42S22') {
                return [false, false];
            }
            throw $e;
        }
        return [$active, $cancelled];
    }

    public function isReferencedInSuratDinas(int $idPenomoran, string $nomorSurat = ''): bool
    {
        if ($idPenomoran <= 0) {
            return false;
        }
        $cleanNomor = trim($nomorSurat);
        try {
            if ($cleanNomor !== '') {
                $stmt = $this->db->prepare(
                    'SELECT COUNT(*)
                     FROM surat_dinas
                     WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_surat = ?)'
                );
                $stmt->execute([$idPenomoran, $cleanNomor]);
            } else {
                $stmt = $this->db->prepare('SELECT COUNT(*) FROM surat_dinas WHERE id_penomoran = ?');
                $stmt->execute([$idPenomoran]);
            }
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $sqlState = (string) $e->getCode();
            if ($sqlState === '42S02' || $sqlState === '42S22') {
                return false;
            }
            throw $e;
        }
    }

    /**
     * Ringkasan status referensi satu nomor surat lintas modul.
     * `orphan` = status 'sudah' tetapi tidak dirujuk dokumen arsip, E-SPPD, pengadaan, maupun surat dinas.
     *
     * @return array{documents: bool, sppd: bool, pengadaan_active: bool, pengadaan_cancelled: bool, surat_dinas: bool, orphan: bool}
     */
    public function referenceSummary(int $idPenomoran, string $nomorSurat = ''): array
    {
        if ($idPenomoran <= 0) {
            return [
                'documents' => false,
                'sppd' => false,
                'pengadaan_active' => false,
                'pengadaan_cancelled' => false,
                'surat_dinas' => false,
                'orphan' => false,
            ];
        }
        $documents = $this->isReferencedInDocuments($idPenomoran, $nomorSurat);
        $sppd = $this->isReferencedInSppd($idPenomoran);
        [$active, $cancelled] = $this->pengadaanReferenceFlags($idPenomoran, $nomorSurat);
        $suratDinas = $this->isReferencedInSuratDinas($idPenomoran, $nomorSurat);
        $row = $this->find($idPenomoran);
        $isSudah = is_array($row) && (string) ($row['status_terpakai'] ?? '') === 'sudah';
        $orphan = $isSudah && !$documents && !$sppd && !$active && !$cancelled && !$suratDinas;

        return [
            'documents' => $documents,
            'sppd' => $sppd,
            'pengadaan_active' => $active,
            'pengadaan_cancelled' => $cancelled,
            'surat_dinas' => $suratDinas,
            'orphan' => $orphan,
        ];
    }

    /**
     * Lampirkan ringkasan referensi ke setiap baris daftar penomoran (batch, hindari N+1).
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function decorateReferenceSummaries(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }
        $ids = [];
        $nomors = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id_penomoran'] ?? 0);
            if ($id > 0) {
                $ids[$id] = true;
            }
            $nomor = trim((string) ($row['nomor_surat'] ?? ''));
            if ($nomor !== '') {
                $nomors[$nomor] = true;
            }
        }
        $idList = array_keys($ids);
        $nomorList = array_keys($nomors);
        $docIds = [];
        $docNomorOnly = [];
        $sppdIds = [];
        $suratDinasIds = [];
        $suratDinasNomorOnly = [];
        $pengadaanDocRefs = [];
        $pengadaanKonRefs = [];

        try {
            if ($idList !== []) {
                $ph = implode(',', array_fill(0, count($idList), '?'));
                $st = $this->db->prepare("SELECT id_penomoran FROM documents WHERE id_penomoran IN ($ph)");
                $st->execute($idList);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $v) {
                    $docIds[(int) $v] = true;
                }

                $st = $this->db->prepare("SELECT id_penomoran FROM sppd_perjalanan WHERE id_penomoran IN ($ph)");
                $st->execute($idList);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $v) {
                    $sppdIds[(int) $v] = true;
                }

                $st = $this->db->prepare(
                    "SELECT d.id_penomoran, k.deleted_at
                     FROM pengadaan_dokumen d
                     INNER JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
                     WHERE d.id_penomoran IN ($ph)"
                );
                $st->execute($idList);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $pid = (int) ($r['id_penomoran'] ?? 0);
                    if ($pid > 0) {
                        $pengadaanDocRefs[$pid][$r['deleted_at'] === null ? 'active' : 'cancelled'] = true;
                    }
                }

                $st = $this->db->prepare("SELECT id_penomoran, deleted_at FROM pengadaan_kontrak WHERE id_penomoran IN ($ph)");
                $st->execute($idList);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $pid = (int) ($r['id_penomoran'] ?? 0);
                    if ($pid > 0) {
                        $pengadaanKonRefs[$pid][$r['deleted_at'] === null ? 'active' : 'cancelled'] = true;
                    }
                }

                $st = $this->db->prepare("SELECT id_penomoran FROM surat_dinas WHERE id_penomoran IN ($ph)");
                $st->execute($idList);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $v) {
                    $suratDinasIds[(int) $v] = true;
                }
            }

            if ($nomorList !== []) {
                $ph = implode(',', array_fill(0, count($nomorList), '?'));
                $st = $this->db->prepare(
                    "SELECT nomor_surat FROM documents
                     WHERE id_penomoran IS NULL AND LOWER(TRIM(kategori)) <> 'surat masuk' AND nomor_surat IN ($ph)"
                );
                $st->execute($nomorList);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $v) {
                    $docNomorOnly[trim((string) $v)] = true;
                }

                $st = $this->db->prepare(
                    "SELECT d.nomor_dokumen, k.deleted_at
                     FROM pengadaan_dokumen d
                     INNER JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
                     WHERE d.id_penomoran IS NULL AND d.nomor_dokumen IN ($ph)"
                );
                $st->execute($nomorList);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $nm = trim((string) ($r['nomor_dokumen'] ?? ''));
                    if ($nm !== '') {
                        $pengadaanDocRefs['n:' . $nm][$r['deleted_at'] === null ? 'active' : 'cancelled'] = true;
                    }
                }

                $st = $this->db->prepare(
                    "SELECT nomor_kontrak, deleted_at FROM pengadaan_kontrak
                     WHERE id_penomoran IS NULL AND nomor_kontrak IN ($ph)"
                );
                $st->execute($nomorList);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $nm = trim((string) ($r['nomor_kontrak'] ?? ''));
                    if ($nm !== '') {
                        $pengadaanKonRefs['n:' . $nm][$r['deleted_at'] === null ? 'active' : 'cancelled'] = true;
                    }
                }

                $st = $this->db->prepare(
                    "SELECT nomor_surat FROM surat_dinas
                     WHERE id_penomoran IS NULL AND nomor_surat IN ($ph)"
                );
                $st->execute($nomorList);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $v) {
                    $suratDinasNomorOnly[trim((string) $v)] = true;
                }
            }
        } catch (PDOException $e) {
            $sqlState = (string) $e->getCode();
            if ($sqlState !== '42S02' && $sqlState !== '42S22') {
                throw $e;
            }
        }

        foreach ($rows as &$row) {
            $id = (int) ($row['id_penomoran'] ?? 0);
            $nomor = trim((string) ($row['nomor_surat'] ?? ''));
            $documents = isset($docIds[$id]) || isset($docNomorOnly[$nomor]);
            $sppd = isset($sppdIds[$id]);
            $suratDinas = isset($suratDinasIds[$id]) || isset($suratDinasNomorOnly[$nomor]);
            $docFlags = $pengadaanDocRefs[$id] ?? ($pengadaanDocRefs['n:' . $nomor] ?? []);
            $konFlags = $pengadaanKonRefs[$id] ?? ($pengadaanKonRefs['n:' . $nomor] ?? []);
            $active = isset($docFlags['active']) || isset($konFlags['active']);
            $cancelled = isset($docFlags['cancelled']) || isset($konFlags['cancelled']);
            $isSudah = (string) ($row['status_terpakai'] ?? '') === 'sudah';
            $row['reference'] = [
                'documents' => $documents,
                'sppd' => $sppd,
                'pengadaan_active' => $active,
                'pengadaan_cancelled' => $cancelled,
                'surat_dinas' => $suratDinas,
                'orphan' => $isSudah && !$documents && !$sppd && !$active && !$cancelled && !$suratDinas,
            ];
        }
        unset($row);
        return $rows;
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
