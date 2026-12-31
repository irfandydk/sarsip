<?php
declare(strict_types=1);

final class DokumenAcuanModel extends Model
{
    public const MODUL_MASTER_SBU = 'master_sbu';
    public const MODUL_MASTER_MAK = 'master_mak';
    public const MODUL_MASTER_JRA = 'master_jra';
    public const MODUL_MASTER_KLASIFIKASI = 'master_klasifikasi';
    public const MODUL_PENGADAAN_REGULASI = 'pengadaan_regulasi';

    public const MODUL_LIST = [
        self::MODUL_MASTER_SBU,
        self::MODUL_MASTER_MAK,
        self::MODUL_MASTER_JRA,
        self::MODUL_MASTER_KLASIFIKASI,
        self::MODUL_PENGADAAN_REGULASI,
    ];

    public const MAX_PDF_BYTES = 25 * 1024 * 1024;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByModul(string $modul, ?int $tahun = null): array
    {
        $cleanModul = $this->validateModul($modul);
        $params = [$cleanModul];
        $sql = 'SELECT d.id_acuan, d.modul, d.tahun_anggaran, d.judul, d.nomor_dokumen,
                       d.nama_file_asli, d.file_path, d.file_size, d.uploaded_by,
                       d.created_at, d.updated_at,
                       u.nama_lengkap AS uploaded_by_name
                FROM keuangan_dokumen_acuan d
                LEFT JOIN users u ON u.id_user = d.uploaded_by
                WHERE d.modul = ?';
        if ($tahun !== null) {
            $sql .= ' AND d.tahun_anggaran = ?';
            $params[] = $this->validateTahun($tahun);
        }
        $sql .= ' ORDER BY d.tahun_anggaran DESC, d.updated_at DESC, d.id_acuan DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $row['id_acuan'] = (int) $row['id_acuan'];
            $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
            $row['file_size'] = (int) $row['file_size'];
            $row['uploaded_by'] = $row['uploaded_by'] !== null ? (int) $row['uploaded_by'] : null;
            return $row;
        }, $rows);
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
            'SELECT d.id_acuan, d.modul, d.tahun_anggaran, d.judul, d.nomor_dokumen,
                    d.nama_file_asli, d.file_path, d.file_size, d.uploaded_by,
                    d.created_at, d.updated_at
             FROM keuangan_dokumen_acuan d
             WHERE d.id_acuan = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['id_acuan'] = (int) $row['id_acuan'];
        $row['tahun_anggaran'] = (int) $row['tahun_anggaran'];
        $row['file_size'] = (int) $row['file_size'];
        $row['uploaded_by'] = $row['uploaded_by'] !== null ? (int) $row['uploaded_by'] : null;
        return $row;
    }

    /**
     * Validate and store an uploaded reference PDF via UploadHelper.
     *
     * @param array<string, mixed> $file Element from $_FILES
     */
    public function saveFromUpload(
        string $modul,
        int $tahun,
        string $judul,
        ?string $nomorDokumen,
        array $file,
        ?int $uploadedBy = null
    ): int {
        $cleanModul = $this->validateModul($modul);
        $cleanTahun = $this->validateTahun($tahun);
        $cleanJudul = $this->validateJudul($judul);
        $cleanNomor = $this->validateNomor($nomorDokumen);

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $tmpName === '' || !is_file($tmpName)) {
            throw new InvalidArgumentException('Pilih berkas PDF dokumen acuan yang valid.');
        }
        $this->assertPdfHeader($tmpName);

        $origName = SecurityHelper::sanitizeFilename((string) ($file['name'] ?? 'dokumen_acuan.pdf'));
        if (!str_ends_with(strtolower($origName), '.pdf')) {
            $origName .= '.pdf';
        }
        $fileSize = (int) (filesize($tmpName) ?: 0);

        $storedName = UploadHelper::store(
            $file,
            'acuan_keuangan',
            ['pdf'],
            ['application/pdf', 'application/x-pdf'],
            self::MAX_PDF_BYTES,
            ['pdf' => ['application/pdf', 'application/x-pdf']]
        );

        try {
            return $this->upsertRecord($cleanModul, $cleanTahun, $cleanJudul, $cleanNomor, $origName, $storedName, $fileSize, $uploadedBy);
        } catch (Throwable $e) {
            $savedPath = UPLOADS_DIR . '/acuan_keuangan/' . $storedName;
            if (is_file($savedPath)) {
                @unlink($savedPath);
            }
            throw $e;
        }
    }

    /**
     * Copy a validated local PDF file securely into uploads/acuan_keuangan/ and upsert DB record.
     */
    public function saveFromLocalFile(
        string $modul,
        int $tahun,
        string $judul,
        ?string $nomorDokumen,
        string $sourceAbsPath,
        string $originalName,
        ?int $uploadedBy = null
    ): int {
        $cleanModul = $this->validateModul($modul);
        $cleanTahun = $this->validateTahun($tahun);
        $cleanJudul = $this->validateJudul($judul);
        $cleanNomor = $this->validateNomor($nomorDokumen);

        if ($sourceAbsPath === '' || !is_file($sourceAbsPath) || !is_readable($sourceAbsPath)) {
            throw new InvalidArgumentException('Berkas PDF sumber tidak ditemukan atau tidak dapat dibaca.');
        }

        $actualSize = filesize($sourceAbsPath);
        if ($actualSize === false || $actualSize <= 0 || $actualSize > self::MAX_PDF_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas PDF tidak valid (maks. 25 MB).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) ($finfo->file($sourceAbsPath) ?: ''));
        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            throw new InvalidArgumentException('Tipe berkas tidak dikenali sebagai PDF (' . $mime . ').');
        }
        $this->assertPdfHeader($sourceAbsPath);

        $targetDir = UPLOADS_DIR . '/acuan_keuangan';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Gagal membuat direktori penyimpanan dokumen acuan.');
        }
        $realUploadsRoot = realpath(UPLOADS_DIR);
        $realTargetDir = realpath($targetDir);
        if (
            $realUploadsRoot === false
            || $realTargetDir === false
            || !str_starts_with($realTargetDir . DIRECTORY_SEPARATOR, $realUploadsRoot . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('Direktori dokumen acuan berada di luar batas aman uploads/.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.pdf';
        $destPath = $realTargetDir . DIRECTORY_SEPARATOR . $storedName;
        if (!copy($sourceAbsPath, $destPath)) {
            throw new RuntimeException('Gagal menyalin berkas PDF dokumen acuan.');
        }
        @chmod($destPath, 0644);

        $origName = SecurityHelper::sanitizeFilename($originalName !== '' ? $originalName : 'dokumen_acuan.pdf');
        if (!str_ends_with(strtolower($origName), '.pdf')) {
            $origName .= '.pdf';
        }

        try {
            return $this->upsertRecord($cleanModul, $cleanTahun, $cleanJudul, $cleanNomor, $origName, $storedName, (int) $actualSize, $uploadedBy);
        } catch (Throwable $e) {
            if (is_file($destPath)) {
                @unlink($destPath);
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM keuangan_dokumen_acuan WHERE id_acuan = ?');
        $stmt->execute([$id]);

        $oldFile = (string) ($existing['file_path'] ?? '');
        if ($oldFile !== '') {
            $resolved = class_exists('FileViewController')
                ? FileViewController::resolveSafePath('acuan_keuangan', $oldFile)
                : null;
            if ($resolved !== null && is_file($resolved)) {
                @unlink($resolved);
            } elseif (basename($oldFile) === $oldFile && !str_contains($oldFile, '..')) {
                $fallback = UPLOADS_DIR . '/acuan_keuangan/' . $oldFile;
                if (is_file($fallback)) {
                    @unlink($fallback);
                }
            }
        }

        return $stmt->rowCount() > 0;
    }

    private function upsertRecord(
        string $modul,
        int $tahun,
        string $judul,
        ?string $nomorDokumen,
        string $origName,
        string $storedName,
        int $fileSize,
        ?int $uploadedBy
    ): int {
        $chk = $this->db->prepare(
            'SELECT id_acuan, file_path
             FROM keuangan_dokumen_acuan
             WHERE modul = ? AND tahun_anggaran = ? AND judul = ?
             LIMIT 1'
        );
        $chk->execute([$modul, $tahun, $judul]);
        $existing = $chk->fetch();

        if (is_array($existing)) {
            $id = (int) $existing['id_acuan'];
            $oldFile = (string) ($existing['file_path'] ?? '');

            $upd = $this->db->prepare(
                'UPDATE keuangan_dokumen_acuan
                 SET nomor_dokumen = ?, nama_file_asli = ?, file_path = ?, file_size = ?, uploaded_by = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id_acuan = ?'
            );
            $upd->execute([$nomorDokumen, $origName, $storedName, $fileSize, $uploadedBy, $id]);

            if ($oldFile !== '' && $oldFile !== $storedName && basename($oldFile) === $oldFile && !str_contains($oldFile, '..')) {
                $oldAbs = UPLOADS_DIR . '/acuan_keuangan/' . $oldFile;
                if (is_file($oldAbs)) {
                    @unlink($oldAbs);
                }
            }
            return $id;
        }

        $ins = $this->db->prepare(
            'INSERT INTO keuangan_dokumen_acuan
             (modul, tahun_anggaran, judul, nomor_dokumen, nama_file_asli, file_path, file_size, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$modul, $tahun, $judul, $nomorDokumen, $origName, $storedName, $fileSize, $uploadedBy]);
        return (int) $this->db->lastInsertId();
    }

    private function validateModul(string $modul): string
    {
        $clean = trim($modul);
        if (!in_array($clean, self::MODUL_LIST, true)) {
            throw new InvalidArgumentException('Modul dokumen acuan tidak valid.');
        }
        return $clean;
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }

    private function validateJudul(string $judul): string
    {
        $clean = trim($judul);
        if ($clean === '' || mb_strlen($clean, 'UTF-8') > 200) {
            throw new InvalidArgumentException('Judul dokumen acuan wajib diisi (maksimal 200 karakter).');
        }
        return $clean;
    }

    private function validateNomor(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }
        $clean = trim($nomor);
        if ($clean === '') {
            return null;
        }
        if (mb_strlen($clean, 'UTF-8') > 120) {
            throw new InvalidArgumentException('Nomor dokumen acuan maksimal 120 karakter.');
        }
        return $clean;
    }

    private function assertPdfHeader(string $path): void
    {
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        if (!class_exists('UploadHelper')) {
            require_once $root . '/helpers/UploadHelper.php';
        }
        if (!class_exists('PdfToolService')) {
            require_once $root . '/services/PdfToolService.php';
        }
        try {
            UploadHelper::assertPdfStructure($path);
            (new PdfToolService())->assertReadablePdf($path);
        } catch (RuntimeException $e) {
            throw new InvalidArgumentException($e->getMessage());
        }
    }
}
