<?php
declare(strict_types=1);

final class SppdArsipModel extends Model
{
    public const MAX_FILE_BYTES = 20 * 1024 * 1024;

    public const ALLOWED_EXTS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/x-pdf',
        'image/jpeg',
        'image/png',
    ];

    public const EXT_MIME_MAP = [
        'pdf' => ['application/pdf', 'application/x-pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
    ];

    public const PIPELINE_LABELS = [
        0 => 'SPPD Selesai',
        1 => 'SPP',
        2 => 'SPM',
        3 => 'SP2D Terbit',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listBySppd(int $idSppd): array
    {
        if ($idSppd <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT b.id_berkas, b.id_sppd, b.jenis_dokumen, b.nomor_dokumen, b.tgl_dokumen,
                    b.judul, b.keterangan, b.file_path, b.nama_file_asli, b.mime_type,
                    b.file_size, b.urutan, b.uploaded_by, b.created_at,
                    u.nama_lengkap AS uploaded_by_name
             FROM sppd_arsip_dokumen b
             LEFT JOIN users u ON u.id_user = b.uploaded_by
             WHERE b.id_sppd = ?
             ORDER BY b.urutan ASC, b.id_berkas ASC'
        );
        $stmt->execute([$idSppd]);
        return array_map([self::class, 'hydrateBerkas'], $stmt->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $idBerkas): ?array
    {
        if ($idBerkas <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT b.id_berkas, b.id_sppd, b.jenis_dokumen, b.nomor_dokumen, b.tgl_dokumen,
                    b.judul, b.keterangan, b.file_path, b.nama_file_asli, b.mime_type,
                    b.file_size, b.urutan, b.uploaded_by, b.created_at,
                    u.nama_lengkap AS uploaded_by_name
             FROM sppd_arsip_dokumen b
             LEFT JOIN users u ON u.id_user = b.uploaded_by
             WHERE b.id_berkas = ?
             LIMIT 1'
        );
        $stmt->execute([$idBerkas]);
        $row = $stmt->fetch();
        return is_array($row) ? self::hydrateBerkas($row) : null;
    }

    /**
     * Validate and store an uploaded archive file (PDF/JPG/JPEG/PNG) for a completed SPPD trip.
     *
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $file Element from $_FILES
     */
    public function createFromUpload(int $idSppd, array $meta, array $file, ?int $uploadedBy = null): int
    {
        $this->assertTripSelesai($idSppd);
        $cleanMeta = $this->validateMeta($meta);

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $tmpName === '' || !is_file($tmpName)) {
            throw new InvalidArgumentException('Pilih berkas PDF/JPG/PNG yang valid untuk diunggah.');
        }

        $origRaw = (string) ($file['name'] ?? 'berkas_sppd');
        $ext = strtolower(pathinfo($origRaw, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTS, true)) {
            throw new InvalidArgumentException('Format berkas harus PDF, JPG, JPEG, atau PNG.');
        }

        $detectedMime = $this->validateFileContent($tmpName, $ext);
        $fileSize = (int) (filesize($tmpName) ?: 0);
        $origName = self::sanitizeOriginalFilename($origRaw, $ext);

        $storedName = UploadHelper::store(
            $file,
            'sppd',
            self::ALLOWED_EXTS,
            self::ALLOWED_MIMES,
            self::MAX_FILE_BYTES,
            self::EXT_MIME_MAP
        );

        try {
            return $this->insertWithOrder($idSppd, $cleanMeta, $storedName, $origName, $detectedMime, $fileSize, $uploadedBy);
        } catch (Throwable $e) {
            $abs = UPLOADS_DIR . '/sppd/' . $storedName;
            if (is_file($abs)) {
                @unlink($abs);
            }
            throw $e;
        }
    }

    /**
     * Store a validated local file (PDF/JPG/JPEG/PNG) into uploads/sppd/ for CLI seeding/testing.
     *
     * @param array<string, mixed> $meta
     */
    public function createFromLocalFile(
        int $idSppd,
        array $meta,
        string $sourceAbsPath,
        string $originalName,
        ?int $uploadedBy = null
    ): int {
        $this->assertTripSelesai($idSppd);
        $cleanMeta = $this->validateMeta($meta);

        if ($sourceAbsPath === '' || !is_file($sourceAbsPath) || !is_readable($sourceAbsPath)) {
            throw new InvalidArgumentException('Berkas sumber tidak ditemukan atau tidak dapat dibaca.');
        }
        $actualSize = filesize($sourceAbsPath);
        if ($actualSize === false || $actualSize <= 0 || $actualSize > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas tidak valid (maks. 20 MB).');
        }

        $ext = strtolower(pathinfo($originalName !== '' ? $originalName : $sourceAbsPath, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTS, true)) {
            throw new InvalidArgumentException('Format berkas harus PDF, JPG, JPEG, atau PNG.');
        }

        $detectedMime = $this->validateFileContent($sourceAbsPath, $ext);
        UploadHelper::assertExtMimePair($ext, $detectedMime, self::EXT_MIME_MAP);

        $targetDir = UPLOADS_DIR . '/sppd';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Gagal menyiapkan direktori uploads/sppd.');
        }
        $realRoot = realpath(UPLOADS_DIR);
        $realDir = realpath($targetDir);
        if ($realRoot === false || $realDir === false || !str_starts_with($realDir . DIRECTORY_SEPARATOR, $realRoot . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Direktori arsip SPPD berada di luar batas aman uploads/.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $realDir . DIRECTORY_SEPARATOR . $storedName;
        if (!copy($sourceAbsPath, $destPath)) {
            throw new RuntimeException('Gagal menyalin berkas arsip SPPD.');
        }
        @chmod($destPath, 0644);

        $origName = self::sanitizeOriginalFilename($originalName !== '' ? $originalName : $storedName, $ext);

        try {
            return $this->insertWithOrder($idSppd, $cleanMeta, $storedName, $origName, $detectedMime, (int) $actualSize, $uploadedBy);
        } catch (Throwable $e) {
            if (is_file($destPath)) {
                @unlink($destPath);
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    public function updateMeta(int $idBerkas, array $meta): array
    {
        $existing = $this->find($idBerkas);
        if ($existing === null) {
            throw new InvalidArgumentException('Berkas arsip tidak ditemukan.');
        }

        $clean = $this->validateMeta($meta, $existing);

        $stmt = $this->db->prepare(
            'UPDATE sppd_arsip_dokumen
             SET jenis_dokumen = ?, nomor_dokumen = ?, tgl_dokumen = ?, judul = ?, keterangan = ?
             WHERE id_berkas = ?'
        );
        $stmt->execute([
            $clean['jenis_dokumen'],
            $clean['nomor_dokumen'],
            $clean['tgl_dokumen'],
            $clean['judul'],
            $clean['keterangan'],
            $idBerkas,
        ]);

        return $this->find($idBerkas) ?? $existing;
    }

    /**
     * Persist custom file order for a single SPPD trip (rejects any foreign IDs to prevent IDOR).
     *
     * @param array<int, int|string> $orderedIds
     */
    public function reorder(int $idSppd, array $orderedIds): void
    {
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }

        $this->transaction(static function (PDO $db) use ($idSppd, $orderedIds): void {
            $stmt = $db->prepare(
                'SELECT id_berkas FROM sppd_arsip_dokumen
                 WHERE id_sppd = ?
                 ORDER BY urutan ASC, id_berkas ASC
                 FOR UPDATE'
            );
            $stmt->execute([$idSppd]);
            $existingIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if ($existingIds === []) {
                return;
            }
            $existingSet = array_fill_keys($existingIds, true);

            $finalOrder = [];
            $seen = [];
            foreach ($orderedIds as $rawId) {
                $id = (int) $rawId;
                if ($id <= 0 || !isset($existingSet[$id])) {
                    throw new InvalidArgumentException('Daftar urutan memuat ID berkas yang tidak valid untuk perjalanan dinas ini.');
                }
                if (!isset($seen[$id])) {
                    $finalOrder[] = $id;
                    $seen[$id] = true;
                }
            }

            foreach ($existingIds as $eid) {
                if (!isset($seen[$eid])) {
                    $finalOrder[] = $eid;
                }
            }

            $upd = $db->prepare('UPDATE sppd_arsip_dokumen SET urutan = ? WHERE id_berkas = ? AND id_sppd = ?');
            foreach ($finalOrder as $idx => $berkasId) {
                $upd->execute([($idx + 1) * 10, $berkasId, $idSppd]);
            }
        });
    }

    public function delete(int $idBerkas): bool
    {
        $existing = $this->find($idBerkas);
        if ($existing === null) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM sppd_arsip_dokumen WHERE id_berkas = ?');
        $stmt->execute([$idBerkas]);

        self::unlinkStoredFile((string) ($existing['file_path'] ?? ''));

        return $stmt->rowCount() > 0;
    }

    /**
     * List all completed ('selesai') SPPD trips with SPP -> SPM -> SP2D pipeline status.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listCompletedTripsWithPipeline(array $filters = []): array
    {
        $where = ["sp.status = 'selesai'"];
        $params = [];

        if (isset($filters['tahun']) && $filters['tahun'] !== '' && (int) $filters['tahun'] > 0) {
            $yr = (int) $filters['tahun'];
            if ($yr < 2000 || $yr > 2155) {
                throw new InvalidArgumentException('Tahun harus berada pada rentang 2000–2155.');
            }
            $where[] = 'YEAR(sp.tgl_berangkat) = ?';
            $params[] = $yr;
        }

        if (isset($filters['kategori_kegiatan']) && $filters['kategori_kegiatan'] !== '') {
            $kat = (string) $filters['kategori_kegiatan'];
            if (!in_array($kat, SPPD_KATEGORI, true)) {
                throw new InvalidArgumentException('Filter kategori kegiatan tidak valid.');
            }
            $where[] = 'sp.kategori_kegiatan = ?';
            $params[] = $kat;
        }

        if (isset($filters['mekanisme_pembayaran']) && $filters['mekanisme_pembayaran'] !== '') {
            $mek = (string) $filters['mekanisme_pembayaran'];
            if ($mek === '__empty__') {
                $where[] = '(sp.mekanisme_pembayaran IS NULL OR sp.mekanisme_pembayaran = \'\')';
            } elseif (in_array($mek, SPPD_MEKANISME, true)) {
                $where[] = 'sp.mekanisme_pembayaran = ?';
                $params[] = $mek;
            } else {
                throw new InvalidArgumentException('Filter mekanisme pembayaran tidak valid.');
            }
        }

        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(sp.nomor_spt LIKE ? OR sp.maksud_perjalanan LIKE ? OR sp.tempat_tujuan LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT sp.id_sppd, sp.jenis_spd, sp.kategori_kegiatan, sp.id_doc, sp.nomor_spt, sp.nomor_spd,
                       sp.tgl_spt, sp.maksud_perjalanan, sp.tempat_berangkat, sp.tempat_tujuan,
                       sp.tgl_berangkat, sp.tgl_kembali, sp.lama_hari, sp.id_mak,
                       COALESCE(NULLIF(sp.kode_akun_snapshot, ''), m.kode_akun) AS kode_akun,
                       sp.total_biaya, sp.status, sp.mekanisme_pembayaran,
                       d.file_path AS doc_file_path, d.signed_file_hash AS doc_signed_file_hash,
                       d.judul AS doc_judul, d.kategori AS doc_kategori,
                       sj.id_sptjm, sj.nomor_sptjm,
                       (SELECT COUNT(*) FROM sppd_peserta ps WHERE ps.id_sppd = sp.id_sppd) AS jumlah_peserta,
                       (SELECT pg.nama_lengkap
                        FROM sppd_peserta ps2
                        INNER JOIN pegawai pg ON pg.id_pegawai = ps2.id_pegawai
                        WHERE ps2.id_sppd = sp.id_sppd AND ps2.peran = 'utama'
                        ORDER BY ps2.urutan ASC
                        LIMIT 1) AS nama_utama
                FROM sppd_perjalanan sp
                LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
                LEFT JOIN documents d ON d.id_doc = sp.id_doc
                LEFT JOIN sppd_sptjm sj ON sj.id_sppd = sp.id_sppd
                WHERE " . implode(' AND ', $where) . '
                ORDER BY sp.tgl_berangkat DESC, sp.id_sppd DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $tripRows = $stmt->fetchAll();

        if ($tripRows === []) {
            return [];
        }

        $ids = array_map(static fn (array $r): int => (int) $r['id_sppd'], $tripRows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $docStmt = $this->db->prepare(
            "SELECT id_sppd, jenis_dokumen, nomor_dokumen, tgl_dokumen
             FROM sppd_arsip_dokumen
             WHERE id_sppd IN ({$placeholders})
             ORDER BY urutan ASC, id_berkas ASC"
        );
        $docStmt->execute($ids);

        $docAgg = [];
        foreach ($docStmt->fetchAll() as $dr) {
            $sid = (int) $dr['id_sppd'];
            if (!isset($docAgg[$sid])) {
                $docAgg[$sid] = [
                    'count' => 0,
                    'has_spp' => false,
                    'has_spm' => false,
                    'has_sp2d' => false,
                    'nomor_spp' => null,
                    'nomor_spm' => null,
                    'nomor_sp2d' => null,
                    'tgl_sp2d' => null,
                ];
            }
            $docAgg[$sid]['count']++;
            $jenis = (string) ($dr['jenis_dokumen'] ?? '');
            $nomor = trim((string) ($dr['nomor_dokumen'] ?? ''));
            $tgl = trim((string) ($dr['tgl_dokumen'] ?? ''));
            if ($jenis === 'spp') {
                $docAgg[$sid]['has_spp'] = true;
                if ($docAgg[$sid]['nomor_spp'] === null && $nomor !== '') {
                    $docAgg[$sid]['nomor_spp'] = $nomor;
                }
            } elseif ($jenis === 'spm') {
                $docAgg[$sid]['has_spm'] = true;
                if ($docAgg[$sid]['nomor_spm'] === null && $nomor !== '') {
                    $docAgg[$sid]['nomor_spm'] = $nomor;
                }
            } elseif ($jenis === 'sp2d') {
                $docAgg[$sid]['has_sp2d'] = true;
                if ($docAgg[$sid]['nomor_sp2d'] === null && $nomor !== '') {
                    $docAgg[$sid]['nomor_sp2d'] = $nomor;
                }
                if ($docAgg[$sid]['tgl_sp2d'] === null && $tgl !== '') {
                    $docAgg[$sid]['tgl_sp2d'] = $tgl;
                }
            }
        }

        $stageFilter = isset($filters['pipeline_stage']) && $filters['pipeline_stage'] !== ''
            ? (int) $filters['pipeline_stage']
            : null;

        $result = [];
        foreach ($tripRows as $row) {
            $sid = (int) $row['id_sppd'];
            $agg = $docAgg[$sid] ?? [
                'count' => 0,
                'has_spp' => false,
                'has_spm' => false,
                'has_sp2d' => false,
                'nomor_spp' => null,
                'nomor_spm' => null,
                'nomor_sp2d' => null,
                'tgl_sp2d' => null,
            ];

            $stage = 0;
            if ($agg['has_sp2d']) {
                $stage = 3;
            } elseif ($agg['has_spm']) {
                $stage = 2;
            } elseif ($agg['has_spp']) {
                $stage = 1;
            }

            if ($stageFilter !== null && $stage !== $stageFilter) {
                continue;
            }

            $kat = (string) ($row['kategori_kegiatan'] ?? '');
            $jenisSpd = (string) ($row['jenis_spd'] ?? '');
            $mek = isset($row['mekanisme_pembayaran']) && trim((string) $row['mekanisme_pembayaran']) !== ''
                ? (string) $row['mekanisme_pembayaran']
                : null;

            $hasLinkedPdf = !empty($row['id_doc']) && !empty($row['doc_file_path']);
            $row['id_sppd'] = $sid;
            $row['id_doc'] = !empty($row['id_doc']) ? (int) $row['id_doc'] : null;
            $row['id_mak'] = !empty($row['id_mak']) ? (int) $row['id_mak'] : null;
            $row['lama_hari'] = (int) ($row['lama_hari'] ?? 1);
            $row['total_biaya'] = (float) ($row['total_biaya'] ?? 0);
            $row['jumlah_peserta'] = (int) ($row['jumlah_peserta'] ?? 0);
            $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
            $row['jenis_label'] = SPPD_JENIS_LABELS[$jenisSpd] ?? $jenisSpd;
            $row['mekanisme_pembayaran'] = $mek;
            $row['mekanisme_label'] = ($mek !== null && isset(SPPD_MEKANISME_LABELS[$mek]))
                ? SPPD_MEKANISME_LABELS[$mek]
                : 'Belum Ditentukan';
            $row['doc_count'] = (int) $agg['count'];
            $row['has_spp'] = $agg['has_spp'];
            $row['has_spm'] = $agg['has_spm'];
            $row['has_sp2d'] = $agg['has_sp2d'];
            $row['nomor_spp'] = $agg['nomor_spp'];
            $row['nomor_spm'] = $agg['nomor_spm'];
            $row['nomor_sp2d'] = $agg['nomor_sp2d'];
            $row['tgl_sp2d'] = $agg['tgl_sp2d'];
            $row['pipeline_stage'] = $stage;
            $row['pipeline_label'] = self::PIPELINE_LABELS[$stage] ?? 'SPPD Selesai';
            $row['has_linked_sprin_pdf'] = $hasLinkedPdf;

            $result[] = $row;
        }

        return $result;
    }

    /**
     * Pipeline summary metrics for completed SPPD trips in a fiscal year.
     *
     * @return array<string, mixed>
     */
    public function pipelineSummary(int $tahun): array
    {
        $trips = $this->listCompletedTripsWithPipeline(['tahun' => $tahun]);
        $summary = [
            'total_selesai' => 0,
            'stage_0' => 0,
            'stage_1' => 0,
            'stage_2' => 0,
            'stage_3' => 0,
            'outstanding_sp2d_count' => 0,
            'outstanding_sp2d_nominal' => 0.0,
            'sp2d_terbit_nominal' => 0.0,
            'total_nominal_selesai' => 0.0,
            'pct_sp2d_terbit' => 0.0,
        ];

        foreach ($trips as $t) {
            $summary['total_selesai']++;
            $nominal = (float) ($t['total_biaya'] ?? 0);
            $summary['total_nominal_selesai'] = round($summary['total_nominal_selesai'] + $nominal, 2);
            $stage = (int) ($t['pipeline_stage'] ?? 0);
            $stageKey = 'stage_' . $stage;
            if (isset($summary[$stageKey])) {
                $summary[$stageKey]++;
            }
            if ($stage === 3) {
                $summary['sp2d_terbit_nominal'] = round($summary['sp2d_terbit_nominal'] + $nominal, 2);
            } else {
                $summary['outstanding_sp2d_count']++;
                $summary['outstanding_sp2d_nominal'] = round($summary['outstanding_sp2d_nominal'] + $nominal, 2);
            }
        }

        if ($summary['total_selesai'] > 0) {
            $summary['pct_sp2d_terbit'] = round(($summary['stage_3'] / $summary['total_selesai']) * 100, 1);
        }

        return $summary;
    }

    /**
     * Build ordered list of verified absolute file paths ready for PdfToolService::mergeDocuments().
     * When $includeLinkedSprin is true and the linked document is authorized, Sprin is inserted
     * right after the last SP2D/SPM/SPP entry (before Dokumen SPPD/SPTJM).
     *
     * @param array<string, mixed> $trip
     * @param array<string, mixed>|null $user
     * @return string[]
     */
    public function buildOrderedMergePaths(array $trip, bool $includeLinkedSprin, ?array $user): array
    {
        $idSppd = (int) ($trip['id_sppd'] ?? 0);
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        if (!class_exists('FileViewController')) {
            require_once $root . '/controllers/FileViewController.php';
        }

        $files = $this->listBySppd($idSppd);
        $sprinPath = null;

        if ($includeLinkedSprin && !empty($trip['id_doc'])) {
            $resolved = FileViewController::authorizeAndResolve(
                'doc',
                (int) $trip['id_doc'],
                'inline',
                null,
                $user,
                $this->db
            );
            if ($resolved['status'] === 200 && is_string($resolved['path']) && is_file($resolved['path'])) {
                $sprinPath = $resolved['path'];
            }
        }

        $paths = [];
        $insertAt = 0;
        $hasFrontDocs = false;

        foreach ($files as $f) {
            $abs = FileViewController::resolveSafePath('sppd', (string) ($f['file_path'] ?? ''));
            if ($abs === null) {
                continue;
            }
            $paths[] = $abs;
            $jenis = (string) ($f['jenis_dokumen'] ?? '');
            if (in_array($jenis, ['sp2d', 'spm', 'spp'], true)) {
                $insertAt = count($paths);
                $hasFrontDocs = true;
            }
        }

        if ($sprinPath !== null) {
            $position = $hasFrontDocs ? $insertAt : 0;
            array_splice($paths, $position, 0, [$sprinPath]);
        }

        return $paths;
    }

    public static function unlinkStoredFile(string $filename): void
    {
        if ($filename === '' || basename($filename) !== $filename || str_contains($filename, '..')) {
            return;
        }
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        if (!class_exists('FileViewController')) {
            require_once $root . '/controllers/FileViewController.php';
        }
        $resolved = FileViewController::resolveSafePath('sppd', $filename);
        if ($resolved !== null && is_file($resolved)) {
            @unlink($resolved);
        }
    }

    /**
     * @param array<string, mixed> $cleanMeta
     */
    private function insertWithOrder(
        int $idSppd,
        array $cleanMeta,
        string $storedName,
        string $origName,
        string $mimeType,
        int $fileSize,
        ?int $uploadedBy
    ): int {
        return $this->transaction(static function (PDO $db) use (
            $idSppd,
            $cleanMeta,
            $storedName,
            $origName,
            $mimeType,
            $fileSize,
            $uploadedBy
        ): int {
            $jenis = (string) $cleanMeta['jenis_dokumen'];
            $base = SPPD_ARSIP_JENIS_ORDER[$jenis] ?? 6000;

            $rowsStmt = $db->prepare(
                'SELECT id_berkas, jenis_dokumen, urutan
                 FROM sppd_arsip_dokumen
                 WHERE id_sppd = ?
                 ORDER BY urutan ASC, id_berkas ASC
                 FOR UPDATE'
            );
            $rowsStmt->execute([$idSppd]);
            $existingRows = $rowsStmt->fetchAll();

            $maxOrder = 0;
            foreach ($existingRows as $er) {
                $u = (int) $er['urutan'];
                if ($u > $maxOrder) {
                    $maxOrder = $u;
                }
            }

            $isCustomReordered = ($existingRows !== [] && $maxOrder < 1000);
            $insertOrder = $base;

            if (!$isCustomReordered) {
                $maxInBucket = null;
                foreach ($existingRows as $er) {
                    $u = (int) $er['urutan'];
                    if ($u >= $base && $u <= $base + 999) {
                        $maxInBucket = $maxInBucket === null ? $u : max($maxInBucket, $u);
                    }
                }
                $insertOrder = $maxInBucket !== null ? min($base + 999, $maxInBucket + 1) : $base;
            }

            $ins = $db->prepare(
                'INSERT INTO sppd_arsip_dokumen (
                    id_sppd, jenis_dokumen, nomor_dokumen, tgl_dokumen, judul, keterangan,
                    file_path, nama_file_asli, mime_type, file_size, urutan, uploaded_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $idSppd,
                $jenis,
                $cleanMeta['nomor_dokumen'],
                $cleanMeta['tgl_dokumen'],
                $cleanMeta['judul'],
                $cleanMeta['keterangan'],
                $storedName,
                $origName,
                $mimeType,
                $fileSize,
                $insertOrder,
                ($uploadedBy !== null && $uploadedBy > 0) ? $uploadedBy : null,
            ]);
            $newId = (int) $db->lastInsertId();

            if ($isCustomReordered) {
                $insertPos = 0;
                if ($jenis === 'sp2d') {
                    // Slot right after contiguous leading SP2D rows from index 0
                    foreach ($existingRows as $idx => $er) {
                        if ((string) $er['jenis_dokumen'] === 'sp2d') {
                            $insertPos = $idx + 1;
                        } else {
                            break;
                        }
                    }
                } else {
                    // Slot right after the last row with canonical priority <= $base so SP2D stays at the front
                    foreach ($existingRows as $idx => $er) {
                        $erBase = SPPD_ARSIP_JENIS_ORDER[(string) $er['jenis_dokumen']] ?? 6000;
                        if ($erBase <= $base) {
                            $insertPos = $idx + 1;
                        }
                    }
                }
                $orderedIds = array_map(static fn (array $er): int => (int) $er['id_berkas'], $existingRows);
                array_splice($orderedIds, $insertPos, 0, [$newId]);

                $updOrder = $db->prepare('UPDATE sppd_arsip_dokumen SET urutan = ? WHERE id_berkas = ? AND id_sppd = ?');
                foreach ($orderedIds as $idx => $bid) {
                    $updOrder->execute([($idx + 1) * 10, $bid, $idSppd]);
                }
            }

            return $newId;
        });
    }

    private function assertTripSelesai(int $idSppd): void
    {
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }
        $stmt = $this->db->prepare('SELECT status FROM sppd_perjalanan WHERE id_sppd = ? LIMIT 1');
        $stmt->execute([$idSppd]);
        $status = $stmt->fetchColumn();
        if ($status === false) {
            throw new InvalidArgumentException('Data perjalanan dinas tidak ditemukan.');
        }
        if ((string) $status !== 'selesai') {
            throw new InvalidArgumentException('Arsip dokumen pertanggungjawaban hanya tersedia untuk perjalanan dinas berstatus Selesai.');
        }
    }

    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed>|null $existing
     * @return array{jenis_dokumen: string, nomor_dokumen: ?string, tgl_dokumen: ?string, judul: string, keterangan: ?string}
     */
    private function validateMeta(array $meta, ?array $existing = null): array
    {
        $jenisRaw = array_key_exists('jenis_dokumen', $meta)
            ? strtolower(trim((string) $meta['jenis_dokumen']))
            : (string) ($existing['jenis_dokumen'] ?? '');
        if (!in_array($jenisRaw, SPPD_ARSIP_JENIS, true)) {
            throw new InvalidArgumentException('Jenis dokumen arsip SPPD tidak valid.');
        }

        $nomorRaw = array_key_exists('nomor_dokumen', $meta)
            ? trim((string) ($meta['nomor_dokumen'] ?? ''))
            : trim((string) ($existing['nomor_dokumen'] ?? ''));
        if (mb_strlen($nomorRaw, 'UTF-8') > 120) {
            throw new InvalidArgumentException('Nomor dokumen maksimal 120 karakter.');
        }
        $nomor = $nomorRaw !== '' ? $nomorRaw : null;

        $tglRaw = array_key_exists('tgl_dokumen', $meta)
            ? trim((string) ($meta['tgl_dokumen'] ?? ''))
            : trim((string) ($existing['tgl_dokumen'] ?? ''));
        $tgl = null;
        if ($tglRaw !== '') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRaw) !== 1) {
                throw new InvalidArgumentException('Format tanggal dokumen harus YYYY-MM-DD.');
            }
            [$y, $m, $d] = array_map('intval', explode('-', $tglRaw));
            if (!checkdate($m, $d, $y)) {
                throw new InvalidArgumentException('Tanggal dokumen tidak valid.');
            }
            $tgl = $tglRaw;
        }

        $judulRaw = array_key_exists('judul', $meta)
            ? trim((string) ($meta['judul'] ?? ''))
            : trim((string) ($existing['judul'] ?? ''));
        if ($judulRaw === '') {
            $label = SPPD_ARSIP_JENIS_LABELS[$jenisRaw] ?? strtoupper($jenisRaw);
            $judulRaw = $nomor !== null ? "{$label} {$nomor}" : $label;
        }
        if (mb_strlen($judulRaw, 'UTF-8') > 200) {
            throw new InvalidArgumentException('Judul berkas maksimal 200 karakter.');
        }

        $ketRaw = array_key_exists('keterangan', $meta)
            ? trim((string) ($meta['keterangan'] ?? ''))
            : trim((string) ($existing['keterangan'] ?? ''));
        if (mb_strlen($ketRaw, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Keterangan berkas maksimal 255 karakter.');
        }
        $ket = $ketRaw !== '' ? $ketRaw : null;

        return [
            'jenis_dokumen' => $jenisRaw,
            'nomor_dokumen' => $nomor,
            'tgl_dokumen' => $tgl,
            'judul' => $judulRaw,
            'keterangan' => $ket,
        ];
    }

    private function validateFileContent(string $absPath, string $ext): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = strtolower((string) ($finfo->file($absPath) ?: ''));
        if (!in_array($detected, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Tipe isi berkas tidak didukung (' . ($detected !== '' ? $detected : 'tidak diketahui') . '). Gunakan PDF, JPG, atau PNG.');
        }

        if ($ext === 'pdf') {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            if (!class_exists('UploadHelper')) {
                require_once $root . '/helpers/UploadHelper.php';
            }
            if (!class_exists('PdfToolService')) {
                require_once $root . '/services/PdfToolService.php';
            }
            try {
                UploadHelper::assertPdfStructure($absPath);
                (new PdfToolService())->assertReadablePdf($absPath);
            } catch (RuntimeException $e) {
                throw new InvalidArgumentException($e->getMessage());
            }
            return 'application/pdf';
        }

        $imgInfo = @getimagesize($absPath);
        if ($imgInfo === false || (int) ($imgInfo[0] ?? 0) < 1 || (int) ($imgInfo[1] ?? 0) < 1) {
            throw new InvalidArgumentException('Berkas gambar rusak atau tidak valid.');
        }
        $imgMime = strtolower((string) ($imgInfo['mime'] ?? ''));
        if (!in_array($imgMime, ['image/jpeg', 'image/png'], true)) {
            throw new InvalidArgumentException('Format gambar tidak didukung. Gunakan JPG atau PNG.');
        }
        return $imgMime;
    }

    private static function sanitizeOriginalFilename(string $raw, string $ext): string
    {
        $safe = SecurityHelper::sanitizeFilename($raw);
        if ($safe === '') {
            $safe = 'berkas_sppd.' . $ext;
        }
        if (!str_ends_with(strtolower($safe), '.' . $ext)) {
            $safe .= '.' . $ext;
        }
        return mb_substr($safe, 0, 240, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function hydrateBerkas(array $row): array
    {
        $jenis = (string) ($row['jenis_dokumen'] ?? 'lainnya');
        $mime = strtolower((string) ($row['mime_type'] ?? ''));
        $row['id_berkas'] = (int) ($row['id_berkas'] ?? 0);
        $row['id_sppd'] = (int) ($row['id_sppd'] ?? 0);
        $row['file_size'] = (int) ($row['file_size'] ?? 0);
        $row['urutan'] = (int) ($row['urutan'] ?? 0);
        $row['uploaded_by'] = $row['uploaded_by'] !== null ? (int) $row['uploaded_by'] : null;
        $row['jenis_label'] = SPPD_ARSIP_JENIS_LABELS[$jenis] ?? strtoupper($jenis);
        $row['is_pdf'] = str_contains($mime, 'pdf');
        $row['is_image'] = str_starts_with($mime, 'image/');
        return $row;
    }
}
