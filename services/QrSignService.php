<?php
declare(strict_types=1);

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use setasign\Fpdi\Fpdi;

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocumentModel')) {
    require_once $sarsipRoot . '/models/DocumentModel.php';
}
if (!class_exists('DocSignerModel')) {
    require_once $sarsipRoot . '/models/DocSignerModel.php';
}
if (!class_exists('PejabatModel')) {
    require_once $sarsipRoot . '/models/PejabatModel.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('FileViewController')) {
    require_once $sarsipRoot . '/controllers/FileViewController.php';
}

final class QrSignService
{
    private const MAX_PLACEMENTS = 20;
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
    }

    /**
     * Generate a dynamic QR validation URL, stamp PNG QR code(s) onto the PDF via FPDI,
     * and atomically update documents.signed_file_hash and doc_signers.
     *
     * @param array<int, array<string, mixed>> $qrPlacements
     * @return array<string, mixed>
     */
    public function stamp(int $idDoc, int $idPejabat, array $qrPlacements): array
    {
        if ($idDoc <= 0) {
            throw new InvalidArgumentException('ID dokumen tidak valid.');
        }
        if ($idPejabat <= 0) {
            throw new InvalidArgumentException('Pilih pejabat penandatangan terlebih dahulu.');
        }

        $placements = $this->normalizePlacements($qrPlacements);

        $tempQrPath = null;
        $tempPdfPath = null;
        $startedTx = !$this->db->inTransaction();

        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            // Lock the document row to serialize concurrent signing & multi-sign updates
            $docLockStmt = $this->db->prepare(
                'SELECT id_doc, id_user, file_path, file_hash, signed_file_hash
                 FROM documents
                 WHERE id_doc = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $docLockStmt->execute([$idDoc]);
            $doc = $docLockStmt->fetch();
            if (!is_array($doc)) {
                throw new InvalidArgumentException('Dokumen tidak ditemukan di database.');
            }

            $pejabat = (new PejabatModel($this->db))->find($idPejabat);
            if ($pejabat === null) {
                throw new InvalidArgumentException('Data pejabat penandatangan tidak ditemukan.');
            }

            // Duplicate signature guard (locked inside transaction)
            $dupStmt = $this->db->prepare(
                'SELECT id_sign, status FROM doc_signers WHERE id_doc = ? AND id_pejabat = ? LIMIT 1 FOR UPDATE'
            );
            $dupStmt->execute([$idDoc, $idPejabat]);
            $existingRow = $dupStmt->fetch();

            $existingSignId = null;
            if (is_array($existingRow)) {
                if ((string) ($existingRow['status'] ?? '') === 'signed') {
                    throw new InvalidArgumentException('Pejabat ini sudah menandatangani dokumen ini sebelumnya.');
                }
                $existingSignId = (int) ($existingRow['id_sign'] ?? 0);
            }

            $fileName = (string) ($doc['file_path'] ?? '');
            if (
                $fileName === ''
                || str_contains($fileName, '/')
                || str_contains($fileName, '\\')
                || str_contains($fileName, '..')
                || str_contains($fileName, "\0")
                || basename($fileName) !== $fileName
            ) {
                throw new InvalidArgumentException('Nama berkas dokumen tidak valid.');
            }

            $signedDir = UPLOADS_DIR . '/doc_signed';
            if (!is_dir($signedDir) && !mkdir($signedDir, 0755, true) && !is_dir($signedDir)) {
                throw new RuntimeException('Gagal menyiapkan direktori penyimpanan dokumen bertanda tangan.');
            }
            $realSignedDir = realpath($signedDir);
            if ($realSignedDir === false) {
                throw new RuntimeException('Direktori doc_signed tidak dapat diakses.');
            }

            $existingSignedPath = FileViewController::resolveSafePath('doc_signed', 'SIGNED_' . $fileName);
            $asliPath = FileViewController::resolveSafePath('doc_asli', $fileName);

            // Multi-sign: prefer already signed PDF if present and non-empty
            if ($existingSignedPath !== null && filesize($existingSignedPath) > 0) {
                $sourceFile = $existingSignedPath;
            } elseif ($asliPath !== null && filesize($asliPath) > 0) {
                $sourceFile = $asliPath;
            } else {
                throw new RuntimeException('File fisik dokumen asli tidak ditemukan di server.');
            }

            $signedFileName = 'SIGNED_' . $fileName;
            $outputPath = $realSignedDir . DIRECTORY_SEPARATOR . $signedFileName;
            $basePrefix = rtrim($realSignedDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (!str_starts_with($outputPath, $basePrefix)) {
                throw new InvalidArgumentException('Path tujuan dokumen bertanda tangan tidak valid.');
            }

            // Preserve existing file_hash for QR backward compatibility; generate if missing
            $fileHash = trim((string) ($doc['file_hash'] ?? ''));
            $updatedFileHash = false;
            if ($fileHash === '') {
                $hashSource = $asliPath ?? $sourceFile;
                $computed = hash_file('sha256', $hashSource);
                if (!is_string($computed) || $computed === '') {
                    throw new RuntimeException('Gagal menghitung hash SHA-256 dokumen.');
                }
                $fileHash = $computed;
                $updatedFileHash = true;
            }

            $validationUrl = $this->buildValidationUrl($fileHash);
            $qrToken = bin2hex(random_bytes(32));

            $tempQrPath = sys_get_temp_dir() . '/esar_qr_' . bin2hex(random_bytes(8)) . '.png';
            $tempPdfPath = $realSignedDir . DIRECTORY_SEPARATOR . '.tmp_sign_' . bin2hex(random_bytes(8)) . '.pdf';
            $tempNormalizedPath = null;

            $this->renderQrPng($validationUrl, $tempQrPath);

            $pdf = new Fpdi();
            try {
                $pageCount = $pdf->setSourceFile($sourceFile);
            } catch (Throwable $fpdiErr) {
                $normalized = $this->normalizePdfForFpdi($sourceFile);
                if ($normalized === null) {
                    throw new RuntimeException(
                        'Format PDF terkompresi v1.5+ tidak dapat dibaca langsung. ' . $fpdiErr->getMessage(),
                        0,
                        $fpdiErr
                    );
                }
                $tempNormalizedPath = $normalized;
                $pdf = new Fpdi();
                $pageCount = $pdf->setSourceFile($tempNormalizedPath);
            }
            if ($pageCount < 1) {
                throw new RuntimeException('Dokumen PDF tidak memiliki halaman yang valid.');
            }

            foreach ($placements as $pl) {
                if ($pl['halaman'] > $pageCount) {
                    throw new InvalidArgumentException(
                        "Posisi QR berada pada halaman {$pl['halaman']}, melebihi jumlah halaman PDF ({$pageCount})."
                    );
                }
            }

            $firstPosX = 0.0;
            $firstPosY = 0.0;
            $firstPage = $placements[0]['halaman'];
            $recordedFirst = false;

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $tplIdx = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($tplIdx);
                $width = (float) $size['width'];
                $height = (float) $size['height'];
                $orientation = ($width > $height) ? 'L' : 'P';

                $pdf->AddPage($orientation, [$width, $height]);
                $pdf->useTemplate($tplIdx);

                foreach ($placements as $pl) {
                    if ($pl['halaman'] !== $pageNo) {
                        continue;
                    }

                    $qrWidth = max(8.0, min($pl['w_pct'] * $width, $width, $height));
                    $posX = max(0.0, min($pl['x_pct'] * $width, $width - $qrWidth));
                    $posY = max(0.0, min($pl['y_pct'] * $height, $height - $qrWidth));

                    $pdf->Image($tempQrPath, $posX, $posY, $qrWidth, $qrWidth, 'PNG');

                    if (!$recordedFirst) {
                        $firstPosX = round($posX, 2);
                        $firstPosY = round($posY, 2);
                        $firstPage = $pageNo;
                        $recordedFirst = true;
                    }
                }
            }

            $pdf->Output($tempPdfPath, 'F');

            if (!is_file($tempPdfPath) || filesize($tempPdfPath) === 0) {
                throw new RuntimeException('Gagal menghasilkan file PDF bertanda tangan.');
            }

            $signedHash = hash_file('sha256', $tempPdfPath);
            if (!is_string($signedHash) || $signedHash === '') {
                throw new RuntimeException('Gagal menghitung hash SHA-256 dokumen bertanda tangan.');
            }

            if ($updatedFileHash) {
                $docStmt = $this->db->prepare(
                    'UPDATE documents SET file_hash = ?, signed_file_hash = ? WHERE id_doc = ?'
                );
                $docStmt->execute([$fileHash, $signedHash, $idDoc]);
            } else {
                $docStmt = $this->db->prepare(
                    'UPDATE documents SET signed_file_hash = ? WHERE id_doc = ?'
                );
                $docStmt->execute([$signedHash, $idDoc]);
            }

            if ($existingSignId !== null && $existingSignId > 0) {
                $signStmt = $this->db->prepare(
                    "UPDATE doc_signers
                     SET status = 'signed', qr_token = ?, posisi_x = ?, posisi_y = ?, halaman = ?, signed_at = NOW()
                     WHERE id_sign = ?"
                );
                $signStmt->execute([$qrToken, $firstPosX, $firstPosY, $firstPage, $existingSignId]);
                $signId = $existingSignId;
            } else {
                $signStmt = $this->db->prepare(
                    "INSERT INTO doc_signers (id_doc, id_pejabat, status, qr_token, posisi_x, posisi_y, halaman, signed_at)
                     VALUES (?, ?, 'signed', ?, ?, ?, ?, NOW())"
                );
                $signStmt->execute([$idDoc, $idPejabat, $qrToken, $firstPosX, $firstPosY, $firstPage]);
                $signId = (int) $this->db->lastInsertId();
            }

            if (!@rename($tempPdfPath, $outputPath)) {
                throw new RuntimeException('Gagal memindahkan file PDF bertanda tangan ke lokasi akhir.');
            }
            @chmod($outputPath, 0644);

            if ($startedTx) {
                $this->db->commit();
            }

            return [
                'id_doc' => $idDoc,
                'id_pejabat' => $idPejabat,
                'id_sign' => $signId,
                'signed_path' => $outputPath,
                'signed_filename' => $signedFileName,
                'file_hash' => $fileHash,
                'signed_file_hash' => $signedHash,
                'qr_token' => $qrToken,
                'validation_url' => $validationUrl,
                'page_count' => $pageCount,
                'placements_count' => count($placements),
            ];
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        } finally {
            if (is_string($tempQrPath) && is_file($tempQrPath)) {
                @unlink($tempQrPath);
            }
            if (is_string($tempPdfPath) && is_file($tempPdfPath)) {
                @unlink($tempPdfPath);
            }
            if (isset($tempNormalizedPath) && is_string($tempNormalizedPath) && is_file($tempNormalizedPath)) {
                @unlink($tempNormalizedPath);
            }
        }
    }

    /**
     * Normalize compressed PDF (v1.5+ object streams) down to PDF 1.4 via Ghostscript when available.
     */
    private function normalizePdfForFpdi(string $sourceFile): ?string
    {
        if (!function_exists('exec')) {
            return null;
        }
        $gsBin = null;
        foreach (['/opt/homebrew/bin/gs', '/usr/local/bin/gs', '/usr/bin/gs', 'gs'] as $cand) {
            if ($cand === 'gs') {
                $found = trim((string) @shell_exec('command -v gs 2>/dev/null'));
                if ($found !== '' && is_executable($found)) {
                    $gsBin = $found;
                    break;
                }
            } elseif (is_file($cand) && is_executable($cand)) {
                $gsBin = $cand;
                break;
            }
        }
        if ($gsBin === null) {
            return null;
        }
        $outPath = sys_get_temp_dir() . '/esar_fpdi14_' . bin2hex(random_bytes(8)) . '.pdf';
        $cmd = escapeshellarg($gsBin)
            . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH'
            . ' -sOutputFile=' . escapeshellarg($outPath)
            . ' ' . escapeshellarg($sourceFile) . ' 2>&1';
        $out = [];
        $code = 0;
        @exec($cmd, $out, $code);
        if ($code !== 0 || !is_file($outPath) || filesize($outPath) === 0) {
            if (is_file($outPath)) {
                @unlink($outPath);
            }
            return null;
        }
        return $outPath;
    }

    /**
     * Revoke active QR signatures on a document and revert to the original pre-QR PDF.
     * - $removeSigners = false: reset signed entries back to 'pending' (can be re-signed).
     * - $removeSigners = true: remove all doc_signers entries for the document.
     *
     * @return array<string, mixed>
     */
    public function revoke(int $idDoc, bool $removeSigners = false): array
    {
        if ($idDoc <= 0) {
            throw new InvalidArgumentException('ID dokumen tidak valid.');
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        $fileName = '';
        $hadSignedHash = false;
        $affectedSigners = 0;

        try {
            $docLockStmt = $this->db->prepare(
                'SELECT id_doc, file_path, signed_file_hash FROM documents WHERE id_doc = ? LIMIT 1 FOR UPDATE'
            );
            $docLockStmt->execute([$idDoc]);
            $doc = $docLockStmt->fetch();
            if (!is_array($doc)) {
                throw new InvalidArgumentException('Dokumen tidak ditemukan di database.');
            }

            $signedCntStmt = $this->db->prepare("SELECT COUNT(*) FROM doc_signers WHERE id_doc = ? AND status = 'signed' FOR UPDATE");
            $signedCntStmt->execute([$idDoc]);
            $signedCount = (int) $signedCntStmt->fetchColumn();
            $hadSignedHash = trim((string) ($doc['signed_file_hash'] ?? '')) !== '';

            if (!$hadSignedHash && $signedCount === 0) {
                throw new InvalidArgumentException('Dokumen ini tidak memiliki tanda tangan QR aktif.');
            }

            $fileName = (string) ($doc['file_path'] ?? '');
            if (
                $fileName === ''
                || str_contains($fileName, '/')
                || str_contains($fileName, '\\')
                || str_contains($fileName, '..')
                || str_contains($fileName, "\0")
                || basename($fileName) !== $fileName
            ) {
                throw new InvalidArgumentException('Nama berkas dokumen tidak valid.');
            }

            $asliPath = FileViewController::resolveSafePath('doc_asli', $fileName);
            if ($asliPath === null || filesize($asliPath) <= 0) {
                throw new RuntimeException('Berkas PDF asli sebelum QR tidak ditemukan di server sehingga pembatalan ditolak.');
            }

            $this->db->prepare('UPDATE documents SET signed_file_hash = NULL WHERE id_doc = ?')
                ->execute([$idDoc]);

            $signerModel = new DocSignerModel($this->db);
            if ($removeSigners) {
                $cntAll = $this->db->prepare('SELECT COUNT(*) FROM doc_signers WHERE id_doc = ?');
                $cntAll->execute([$idDoc]);
                $affectedSigners = (int) $cntAll->fetchColumn();
                $signerModel->deleteByDoc($idDoc);
            } else {
                $resetIds = $signerModel->resetSignedToPending($idDoc);
                $affectedSigners = count($resetIds);
            }

            if ($startedTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        // Remove physical SIGNED_* PDF only after DB commit succeeds
        $removedSigned1 = DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', 'SIGNED_' . $fileName);
        $removedSigned2 = DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', $fileName);

        return [
            'id_doc' => $idDoc,
            'file_path' => $fileName,
            'mode' => $removeSigners ? 'hapus' : 'pending',
            'had_signed_hash' => $hadSignedHash,
            'affected_signers' => $affectedSigners,
            'removed_signed_file' => ($removedSigned1 || $removedSigned2),
        ];
    }

    /**
     * Fetch public validation metadata and signed signer history for a given QR hash.
     * Matches documents.file_hash (legacy compatible) or documents.signed_file_hash.
     *
     * @return array{doc: array<string, mixed>, signers: array<int, array<string, mixed>>, hash: string, has_active_qr: bool}|null
     */
    public function findValidationData(string $hash): ?array
    {
        $cleanHash = strtolower(trim($hash));
        if (
            $cleanHash === ''
            || strlen($cleanHash) < 16
            || strlen($cleanHash) > 128
            || preg_match('/^[a-fA-F0-9]+$/', $cleanHash) !== 1
        ) {
            return null;
        }

        $docStmt = $this->db->prepare(
            'SELECT d.id_doc, d.id_user, d.judul, d.nomor_surat, d.tgl_surat, d.kategori,
                    d.kode_klasifikasi, d.asal_surat, d.tujuan_surat, d.file_hash, d.signed_file_hash,
                    d.visibility, d.skkaad, d.status_retensi, d.created_at,
                    u.nama_lengkap AS owner_name
             FROM documents d
             LEFT JOIN users u ON u.id_user = d.id_user
             WHERE d.file_hash = ? OR d.signed_file_hash = ?
             LIMIT 1'
        );
        $docStmt->execute([$cleanHash, $cleanHash]);
        $doc = $docStmt->fetch();

        if (!is_array($doc)) {
            return null;
        }

        $signStmt = $this->db->prepare(
            "SELECT ds.id_sign, ds.id_pejabat, ds.qr_token, ds.halaman, ds.signed_at,
                    COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_lengkap,
                    COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip,
                    COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan
             FROM doc_signers ds
             INNER JOIN pejabat p ON p.id_pejabat = ds.id_pejabat
             LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
             WHERE ds.id_doc = ? AND ds.status = 'signed'
             ORDER BY ds.signed_at ASC, ds.id_sign ASC"
        );
        $signStmt->execute([(int) $doc['id_doc']]);
        $signers = $signStmt->fetchAll();

        $signersArr = is_array($signers) ? $signers : [];
        $hasActiveQr = (trim((string) ($doc['signed_file_hash'] ?? '')) !== '' || $signersArr !== []);

        return [
            'doc' => $doc,
            'signers' => $signersArr,
            'hash' => $cleanHash,
            'has_active_qr' => $hasActiveQr,
        ];
    }

    /**
     * Build a scannable absolute validation URL using AppUrlHelper.
     */
    public function buildValidationUrl(string $fileHash): string
    {
        $relativeUrl = AppUrlHelper::url('?page=validasi_qr&hash=' . rawurlencode($fileHash));
        $baseUrl = AppUrlHelper::baseUrl();
        $basePath = AppUrlHelper::basePath();

        $origin = ($basePath !== '' && str_ends_with($baseUrl, $basePath))
            ? substr($baseUrl, 0, -strlen($basePath))
            : $baseUrl;

        return rtrim($origin, '/') . $relativeUrl;
    }

    /**
     * Build a scannable absolute validation URL for a Surat Dinas QR token.
     */
    public function buildSuratDinasValidationUrl(string $sdToken): string
    {
        $relativeUrl = AppUrlHelper::url('?page=validasi_qr&sd_token=' . rawurlencode($sdToken));
        $baseUrl = AppUrlHelper::baseUrl();
        $basePath = AppUrlHelper::basePath();

        $origin = ($basePath !== '' && str_ends_with($baseUrl, $basePath))
            ? substr($baseUrl, 0, -strlen($basePath))
            : $baseUrl;

        return rtrim($origin, '/') . $relativeUrl;
    }

    /**
     * Generate a standalone high-ECC QR PNG (with optional centered Basarnas logo).
     */
    public function generateStandaloneQrPng(string $url, string $outputPngPath): void
    {
        $this->renderQrPng($url, $outputPngPath);
    }

    /**
     * @param array<int, array<string, mixed>> $rawPlacements
     * @return array<int, array{halaman: int, x_pct: float, y_pct: float, w_pct: float}>
     */
    private function normalizePlacements(array $rawPlacements): array
    {
        if ($rawPlacements === []) {
            throw new InvalidArgumentException('Data posisi QR kosong. Letakkan minimal satu QR pada dokumen.');
        }
        if (count($rawPlacements) > self::MAX_PLACEMENTS) {
            throw new InvalidArgumentException('Jumlah QR dalam satu kali proses maksimal ' . self::MAX_PLACEMENTS . ' posisi.');
        }

        $normalized = [];
        foreach ($rawPlacements as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Format data posisi QR tidak valid.');
            }

            $page = isset($item['halaman']) ? (int) $item['halaman'] : 0;
            $xPct = isset($item['x_pct']) && is_numeric($item['x_pct']) ? (float) $item['x_pct'] : -1.0;
            $yPct = isset($item['y_pct']) && is_numeric($item['y_pct']) ? (float) $item['y_pct'] : -1.0;
            $wPct = isset($item['w_pct']) && is_numeric($item['w_pct']) ? (float) $item['w_pct'] : 0.15;

            if ($page < 1) {
                throw new InvalidArgumentException('Nomor halaman posisi QR tidak valid.');
            }
            if ($xPct < 0.0 || $xPct > 1.0 || $yPct < 0.0 || $yPct > 1.0) {
                throw new InvalidArgumentException('Koordinat posisi QR harus berada di rentang 0 hingga 1.');
            }
            if ($wPct <= 0.01 || $wPct > 0.8) {
                throw new InvalidArgumentException('Ukuran QR tidak valid.');
            }

            $normalized[] = [
                'halaman' => $page,
                'x_pct' => $xPct,
                'y_pct' => $yPct,
                'w_pct' => $wPct,
            ];
        }

        return $normalized;
    }

    /**
     * Render a high-ECC QR PNG with optional safe center institution logo overlay.
     */
    private function renderQrPng(string $url, string $outputPngPath): void
    {
        $options = new QROptions([
            'version' => QRCode::VERSION_AUTO,
            'scale' => 10,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => EccLevel::H,
            'imageBase64' => false,
            'imageTransparent' => false,
        ]);

        (new QRCode($options))->render($url, $outputPngPath);

        if (!is_file($outputPngPath) || filesize($outputPngPath) === 0) {
            throw new RuntimeException('Gagal membuat gambar QR code.');
        }

        if (!extension_loaded('gd')) {
            return;
        }

        $settings = (new AppSettingModel($this->db))->get();
        $logoCandidates = [
            (string) ($settings['logo'] ?? ''),
            (string) ($settings['logo_path'] ?? ''),
        ];

        $logoAbsPath = null;
        foreach ($logoCandidates as $candidate) {
            $resolved = FileViewController::resolveSafePath('asset', $candidate);
            if ($resolved !== null) {
                $logoAbsPath = $resolved;
                break;
            }
        }

        if ($logoAbsPath === null) {
            return;
        }

        $qrImg = @imagecreatefrompng($outputPngPath);
        if ($qrImg === false) {
            return;
        }

        $logoImg = $this->openImageResource($logoAbsPath);
        if ($logoImg === null) {
            return;
        }

        $qrW = imagesx($qrImg);
        $qrH = imagesy($qrImg);
        $logoW = imagesx($logoImg);
        $logoH = imagesy($logoImg);

        if ($logoW > 0 && $logoH > 0) {
            $targetW = (int) round($qrW * 0.22);
            $targetH = (int) round(($logoH / $logoW) * $targetW);
            if ($targetH > (int) round($qrH * 0.22)) {
                $targetH = (int) round($qrH * 0.22);
                $targetW = (int) round(($logoW / $logoH) * $targetH);
            }

            $dstX = (int) round(($qrW - $targetW) / 2);
            $dstY = (int) round(($qrH - $targetH) / 2);
            $pad = max(4, (int) round($qrW * 0.015));

            $white = imagecolorallocate($qrImg, 255, 255, 255);
            if ($white !== false) {
                imagefilledrectangle(
                    $qrImg,
                    max(0, $dstX - $pad),
                    max(0, $dstY - $pad),
                    min($qrW - 1, $dstX + $targetW + $pad),
                    min($qrH - 1, $dstY + $targetH + $pad),
                    $white
                );
            }

            imagecopyresampled($qrImg, $logoImg, $dstX, $dstY, 0, 0, $targetW, $targetH, $logoW, $logoH);
            imagepng($qrImg, $outputPngPath);
        }
    }

    /**
     * @return \GdImage|null
     */
    private function openImageResource(string $path): ?object
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $img = match ($ext) {
            'png' => @imagecreatefrompng($path),
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'gif' => @imagecreatefromgif($path),
            default => false,
        };
        return ($img !== false) ? $img : null;
    }
}
