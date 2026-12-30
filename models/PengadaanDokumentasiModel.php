<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}
if (!class_exists('UploadHelper')) {
    require_once $sarsipRoot . '/helpers/UploadHelper.php';
}
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}

final class PengadaanDokumentasiModel extends Model
{
    public const UPLOAD_SUBDIR = 'pengadaan_dokumentasi';
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const MAX_DIMENSION = 1600;
    public const JPEG_QUALITY = 82;
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public const KATEGORI_LABELS = [
        'sebelum' => 'Sebelum Pelaksanaan (0%)',
        'pelaksanaan' => 'Masa Pelaksanaan (50%)',
        'sesudah' => 'Sesudah Pelaksanaan (100%)',
    ];

    public static function uploadDir(): string
    {
        return UPLOADS_DIR . '/' . self::UPLOAD_SUBDIR;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByLaporan(int $idKontrak, string $kode): array
    {
        $cleanKode = strtoupper(trim($kode));
        if ($idKontrak <= 0 || $cleanKode === '') {
            return [];
        }

        $stmt = $this->db->prepare(
            "SELECT id_foto, id_kontrak, kode_laporan, kategori, file_path, keterangan, diunggah_oleh, diunggah_pada
             FROM pengadaan_dokumentasi
             WHERE id_kontrak = ? AND kode_laporan = ?
             ORDER BY FIELD(kategori, 'sebelum', 'pelaksanaan', 'sesudah'), id_foto ASC"
        );
        $stmt->execute([$idKontrak, $cleanKode]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!is_array($rows)) {
            return [];
        }

        foreach ($rows as &$row) {
            $row['url'] = AppUrlHelper::url('?action=file_view&scope=pengadaan_dokumentasi&id=' . (int) $row['id_foto']);
        }
        unset($row);

        return $rows;
    }

    /**
     * Returns photo count map keyed by uppercase kode_laporan (e.g. ['LPP' => 3] or ['LPP_1' => 2]).
     *
     * @return array<string, int>
     */
    public function countByKontrak(int $idKontrak): array
    {
        if ($idKontrak <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT UPPER(kode_laporan) AS kode, COUNT(*) AS jml
             FROM pengadaan_dokumentasi
             WHERE id_kontrak = ?
             GROUP BY UPPER(kode_laporan)'
        );
        $stmt->execute([$idKontrak]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(string) $row['kode']] = (int) $row['jml'];
        }
        return $map;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $idFoto): ?array
    {
        if ($idFoto <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT id_foto, id_kontrak, kode_laporan, kategori, file_path, keterangan, diunggah_oleh, diunggah_pada
             FROM pengadaan_dokumentasi
             WHERE id_foto = ?
             LIMIT 1'
        );
        $stmt->execute([$idFoto]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * Validate JPG/PNG/WEBP image via finfo + getimagesize + GD, apply JPEG EXIF rotation,
     * resize maintaining aspect ratio to <= 1600px, save as JPEG quality 82 under
     * uploads/pengadaan_dokumentasi/, and insert DB record.
     *
     * @return array<string, mixed>
     */
    public function storePhoto(
        int $idKontrak,
        string $kodeLaporan,
        string $kategori,
        string $tmpPath,
        string $origName,
        ?string $keterangan = null,
        int $userId = 0
    ): array {
        $cleanKode = strtoupper(trim($kodeLaporan));
        $cleanKategori = strtolower(trim($kategori));

        if ($idKontrak <= 0) {
            throw new InvalidArgumentException('ID kontrak tidak valid.');
        }
        if (preg_match('/^LPP(_\d+)?$/', $cleanKode) !== 1) {
            throw new InvalidArgumentException('Kode laporan foto harus LPP atau LPP_N.');
        }
        if (!array_key_exists($cleanKategori, self::KATEGORI_LABELS)) {
            throw new InvalidArgumentException('Kategori foto harus sebelum, pelaksanaan, atau sesudah.');
        }

        $kStmt = $this->db->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
        $kStmt->execute([$idKontrak]);
        $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($kontrak)) {
            throw new RuntimeException('Paket kontrak tidak ditemukan.');
        }
        if ($kontrak['deleted_at'] !== null) {
            throw new RuntimeException('Paket kontrak sudah dibatalkan dan tidak dapat menerima foto baru.');
        }
        if (!PengadaanKategoriService::kodeBerlaku($kontrak, $cleanKode)) {
            throw new InvalidArgumentException("Dokumentasi {$cleanKode} tidak berlaku untuk paket kontrak ini.");
        }

        if ($tmpPath === '' || !is_file($tmpPath) || !is_readable($tmpPath)) {
            throw new InvalidArgumentException('Berkas gambar tidak ditemukan atau tidak dapat dibaca.');
        }
        $size = filesize($tmpPath);
        if ($size === false || $size <= 0) {
            throw new InvalidArgumentException('Berkas gambar kosong atau rusak.');
        }
        if ($size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran foto melebihi batas maksimum 10 MB.');
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new InvalidArgumentException('Format foto harus JPG, PNG, atau WEBP.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string) ($finfo->file($tmpPath) ?: '')));
        if (!in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Isi berkas bukan gambar JPG/PNG/WEBP yang sah.');
        }

        $imgInfo = @getimagesize($tmpPath);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1]) || empty($imgInfo[2])) {
            throw new InvalidArgumentException('Berkas tidak dapat diproses sebagai gambar yang sah.');
        }
        $origW = (int) $imgInfo[0];
        $origH = (int) $imgInfo[1];
        $imgType = (int) $imgInfo[2];

        if (!in_array($imgType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new InvalidArgumentException('Tipe gambar harus JPG, PNG, atau WEBP.');
        }
        if ($origW > 12000 || $origH > 12000 || ($origW * $origH) > 60000000) {
            throw new InvalidArgumentException('Resolusi gambar terlalu besar untuk diproses.');
        }

        $expectedMime = match ($imgType) {
            IMAGETYPE_JPEG => 'image/jpeg',
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_WEBP => 'image/webp',
        };
        if ($detectedMime !== $expectedMime) {
            throw new InvalidArgumentException('Header MIME tidak cocok dengan format gambar.');
        }

        $src = match ($imgType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
            IMAGETYPE_PNG => @imagecreatefrompng($tmpPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($tmpPath),
        };
        if ($src === false) {
            throw new InvalidArgumentException('Gagal membaca data piksel gambar menggunakan GD.');
        }

        // Apply EXIF orientation for JPEG images
        if ($imgType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmpPath);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $rotated = match ($orientation) {
                3 => @imagerotate($src, 180, 0),
                6 => @imagerotate($src, -90, 0),
                8 => @imagerotate($src, 90, 0),
                default => false,
            };
            if ($rotated !== false) {
                $src = $rotated;
            }
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $maxDim = max($srcW, $srcH);
        if ($maxDim > self::MAX_DIMENSION) {
            $scale = self::MAX_DIMENSION / $maxDim;
            $dstW = max(1, (int) round($srcW * $scale));
            $dstH = max(1, (int) round($srcH * $scale));
        } else {
            $dstW = max(1, $srcW);
            $dstH = max(1, $srcH);
        }

        // Composite onto clean white truecolor canvas so transparent PNG/WEBP saves cleanly as JPEG
        $dst = imagecreatetruecolor($dstW, $dstH);
        if ($dst === false) {
            $src = null;
            throw new RuntimeException('Gagal menyiapkan kanvas gambar GD.');
        }
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        $src = null;

        $uploadsRoot = UPLOADS_DIR;
        if (!is_dir($uploadsRoot) && !mkdir($uploadsRoot, 0755, true) && !is_dir($uploadsRoot)) {
            $dst = null;
            throw new RuntimeException('Gagal menyiapkan direktori uploads.');
        }
        $targetDir = self::uploadDir();
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $dst = null;
            throw new RuntimeException('Gagal menyiapkan direktori foto dokumentasi.');
        }
        $realUploadsRoot = realpath($uploadsRoot);
        $realTargetDir = realpath($targetDir);
        if (
            $realUploadsRoot === false
            || $realTargetDir === false
            || !str_starts_with($realTargetDir . DIRECTORY_SEPARATOR, $realUploadsRoot . DIRECTORY_SEPARATOR)
        ) {
            $dst = null;
            throw new RuntimeException('Lokasi penyimpanan foto melanggar batas direktori aman.');
        }

        $filename = bin2hex(random_bytes(16)) . '.jpg';
        $destPath = $realTargetDir . DIRECTORY_SEPARATOR . $filename;
        $savedOk = @imagejpeg($dst, $destPath, self::JPEG_QUALITY);
        $dst = null;
        if (!$savedOk || !is_file($destPath)) {
            @unlink($destPath);
            throw new RuntimeException('Gagal menyimpan hasil kompresi foto JPEG.');
        }
        @chmod($destPath, 0644);

        $cleanKet = trim(PengadaanTextRuns::stripInvisible((string) ($keterangan ?? '')));
        if (mb_strlen($cleanKet, 'UTF-8') > 255) {
            $cleanKet = mb_substr($cleanKet, 0, 255, 'UTF-8');
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO pengadaan_dokumentasi
                    (id_kontrak, kode_laporan, kategori, file_path, keterangan, diunggah_oleh, diunggah_pada)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $idKontrak,
                $cleanKode,
                $cleanKategori,
                $filename,
                $cleanKet !== '' ? $cleanKet : null,
                $userId > 0 ? $userId : null,
            ]);
            $idFoto = (int) $this->db->lastInsertId();
        } catch (Throwable $e) {
            UploadHelper::deleteSafe($targetDir, $filename);
            throw $e;
        }

        $row = $this->find($idFoto);
        if (!is_array($row)) {
            throw new RuntimeException('Gagal memuat ulang metadata foto yang baru disimpan.');
        }
        $row['url'] = AppUrlHelper::url('?action=file_view&scope=pengadaan_dokumentasi&id=' . $idFoto);
        return $row;
    }

    public function updateCaption(int $idFoto, string $keterangan): bool
    {
        $existing = $this->findWithContract($idFoto);
        if ($existing === null) {
            return false;
        }
        if ($existing['kontrak_deleted_at'] !== null) {
            throw new RuntimeException('Paket kontrak sudah dibatalkan; keterangan foto dokumentasi tidak dapat diubah.');
        }

        $cleanKet = trim(PengadaanTextRuns::stripInvisible($keterangan));
        if (mb_strlen($cleanKet, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Keterangan foto maksimal 255 karakter.');
        }

        $stmt = $this->db->prepare('UPDATE pengadaan_dokumentasi SET keterangan = ? WHERE id_foto = ?');
        $stmt->execute([$cleanKet !== '' ? $cleanKet : null, $idFoto]);
        return true;
    }

    public function deletePhoto(int $idFoto): bool
    {
        $existing = $this->findWithContract($idFoto);
        if ($existing === null) {
            return false;
        }
        if ($existing['kontrak_deleted_at'] !== null) {
            throw new RuntimeException('Paket kontrak sudah dibatalkan; foto dokumentasi tidak dapat dihapus.');
        }

        $stmt = $this->db->prepare('DELETE FROM pengadaan_dokumentasi WHERE id_foto = ?');
        $stmt->execute([$idFoto]);
        if ($stmt->rowCount() <= 0) {
            return false;
        }

        $filePath = trim((string) ($existing['file_path'] ?? ''));
        if ($filePath !== '') {
            UploadHelper::deleteSafe(self::uploadDir(), $filePath);
        }
        return true;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findWithContract(int $idFoto): ?array
    {
        if ($idFoto <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT d.id_foto, d.id_kontrak, d.kode_laporan, d.kategori, d.file_path, d.keterangan, d.diunggah_oleh, d.diunggah_pada,
                    k.deleted_at AS kontrak_deleted_at
             FROM pengadaan_dokumentasi d
             LEFT JOIN pengadaan_kontrak k ON k.id_kontrak = d.id_kontrak
             WHERE d.id_foto = ?
             LIMIT 1'
        );
        $stmt->execute([$idFoto]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }
}
