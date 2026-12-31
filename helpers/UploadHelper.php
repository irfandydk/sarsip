<?php
declare(strict_types=1);

final class UploadHelper
{
    /**
     * @param array<string, mixed> $file Element from $_FILES
     * @param string[] $allowedExts Lowercase/uppercase extensions without dot
     * @param string[] $allowedMimes Allowed MIME types verified via finfo
     * @param array<string, string[]>|null $extMimeMap Optional per-extension allowed MIME mapping
     * @throws RuntimeException On any upload, extension, MIME, size, or path violation
     */
    public static function store(
        array $file,
        string $subDir,
        array $allowedExts,
        array $allowedMimes,
        int $maxBytes,
        ?array $extMimeMap = null
    ): string {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::uploadErrorMessage($error));
        }

        $cleanSubDir = str_replace('\\', '/', trim($subDir));
        if (
            $cleanSubDir === ''
            || str_starts_with($cleanSubDir, '/')
            || str_contains($cleanSubDir, '..')
            || preg_match('/^[a-zA-Z0-9_\/-]+$/', $cleanSubDir) !== 1
        ) {
            throw new RuntimeException('Direktori tujuan upload tidak valid.');
        }

        $origName = (string) ($file['name'] ?? '');
        $tmpName = (string) ($file['tmp_name'] ?? '');
        $reportedSize = (int) ($file['size'] ?? 0);

        if ($origName === '' || $tmpName === '' || !is_file($tmpName)) {
            throw new RuntimeException('File upload tidak ditemukan atau rusak.');
        }

        if ($maxBytes <= 0) {
            throw new RuntimeException('Batas ukuran file tidak valid.');
        }

        $actualSize = filesize($tmpName);
        if ($reportedSize <= 0 || $actualSize === false || $actualSize <= 0) {
            throw new RuntimeException('Ukuran file tidak valid atau kosong.');
        }
        if ($reportedSize > $maxBytes || $actualSize > $maxBytes) {
            throw new RuntimeException('Ukuran file melebihi batas maksimum yang diizinkan.');
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $normalizedExts = array_map(static fn (string $e): string => strtolower(ltrim(trim($e), '.')), $allowedExts);
        if ($ext === '' || !in_array($ext, $normalizedExts, true)) {
            throw new RuntimeException('Ekstensi file tidak diizinkan: ' . ($ext !== '' ? $ext : '(kosong)'));
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpName);
        $normalizedMimes = array_map(static fn (string $m): string => strtolower(trim($m)), $allowedMimes);
        if ($detectedMime === '' || !in_array(strtolower($detectedMime), $normalizedMimes, true)) {
            throw new RuntimeException('Tipe MIME file tidak diizinkan: ' . ($detectedMime !== '' ? $detectedMime : 'tidak diketahui'));
        }
        self::assertExtMimePair($ext, $detectedMime, $extMimeMap);
        if ($ext === 'pdf') {
            self::assertPdfStructure($tmpName);
        }

        if (!is_uploaded_file($tmpName)) {
            throw new RuntimeException('Sumber file upload tidak valid.');
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $uploadsRoot = $root . '/uploads';
        if (!is_dir($uploadsRoot) && !mkdir($uploadsRoot, 0755, true) && !is_dir($uploadsRoot)) {
            throw new RuntimeException('Gagal menyiapkan direktori uploads.');
        }

        $targetDir = $uploadsRoot . '/' . trim($cleanSubDir, '/');
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Gagal membuat subdirektori upload.');
        }

        $realUploadsRoot = realpath($uploadsRoot);
        $realTargetDir = realpath($targetDir);
        if (
            $realUploadsRoot === false
            || $realTargetDir === false
            || !str_starts_with($realTargetDir . DIRECTORY_SEPARATOR, $realUploadsRoot . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('Path tujuan upload melanggar batas direktori aman.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $realTargetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new RuntimeException('Gagal memindahkan file upload ke lokasi tujuan.');
        }

        @chmod($destination, 0644);
        return $filename;
    }

    /**
     * Basic structural validation for uploaded/processed PDFs to reject fake %PDF- headers and truncated/corrupt blobs.
     *
     * @throws RuntimeException When the file lacks %PDF- magic header, PDF object markers, or %%EOF trailer.
     */
    public static function assertPdfStructure(string $filePath): void
    {
        $fh = @fopen($filePath, 'rb');
        if ($fh === false) {
            throw new RuntimeException('File PDF tidak dapat dibuka untuk validasi struktur.');
        }

        try {
            $head = fread($fh, 1024);
            if (!is_string($head) || !str_contains($head, '%PDF-')) {
                throw new RuntimeException('Berkas bukan dokumen PDF yang valid (header %PDF- tidak ditemukan).');
            }

            $size = filesize($filePath);
            if ($size === false || $size < 32) {
                throw new RuntimeException('Ukuran dokumen PDF tidak valid atau terpotong.');
            }

            // Scan in 256 KB chunks for object markers ('obj'/'endobj') and active PDF script triggers
            rewind($fh);
            $hasObj = false;
            $hasEndObj = false;
            $hasActiveContent = false;
            $carry = '';
            $rawContent = '';
            $collectRaw = ($size <= 25 * 1024 * 1024);
            $activePattern = '/\/(?:JavaScript|JS|Launch|SubmitForm|ImportData|RichMedia|AA|GoToR|XFA|EmbeddedFile|EmbeddedFiles)\b/i';
            while (!feof($fh)) {
                $chunk = fread($fh, 262144);
                if (!is_string($chunk) || $chunk === '') {
                    break;
                }
                $buf = $carry . $chunk;
                if ($collectRaw) {
                    $rawContent .= $chunk;
                }
                if (!$hasObj && preg_match('/\b\d+\s+\d+\s+obj\b/', $buf) === 1) {
                    $hasObj = true;
                }
                if (!$hasEndObj && str_contains($buf, 'endobj')) {
                    $hasEndObj = true;
                }
                $carry = substr($buf, -160);
            }

            // R-02: scan objek PDF di luar isi stream biner (hindari false positive /AA di data terkompresi),
            // lalu inflate stream FlateDecode berbatas untuk mendeteksi payload aktif yang sesungguhnya.
            if (!$hasActiveContent && $collectRaw && $rawContent !== '') {
                $withoutStreams = preg_replace('/stream\r?\n.*?endstream/s', 'stream endstream', $rawContent) ?? $rawContent;
                $decodedNoStreams = self::decodePdfNameHex($withoutStreams);
                if (preg_match($activePattern, $decodedNoStreams) === 1 || self::pdfHasDangerousOpenAction($decodedNoStreams)) {
                    $hasActiveContent = true;
                } else {
                    $hasActiveContent = self::pdfStreamsContainActiveContent($rawContent, $activePattern);
                }
            } elseif (!$hasActiveContent && !$collectRaw) {
                // Fallback berkas >25MB: pindai chunk apa adanya.
                rewind($fh);
                while (!feof($fh)) {
                    $chunk = fread($fh, 262144);
                    if (!is_string($chunk) || $chunk === '') {
                        break;
                    }
                    $decodedChunk = self::decodePdfNameHex($chunk);
                    if (preg_match($activePattern, $decodedChunk) === 1 || self::pdfHasDangerousOpenAction($decodedChunk)) {
                        $hasActiveContent = true;
                        break;
                    }
                }
            }

            if ($hasActiveContent) {
                throw new RuntimeException('Dokumen PDF mengandung konten aktif/skrip yang tidak diizinkan (JavaScript/Launch/SubmitForm/RichMedia/OpenAction/AA/GoToR/XFA/EmbeddedFile).');
            }

            if (!$hasObj || !$hasEndObj) {
                throw new RuntimeException('Struktur objek PDF tidak valid atau berkas rusak.');
            }

            // Verify %%EOF appears near the end of the file (last 2048 bytes)
            $seekOffset = max(0, $size - 2048);
            fseek($fh, $seekOffset);
            $tail = fread($fh, 2048);
            if (!is_string($tail) || !str_contains($tail, '%%EOF')) {
                throw new RuntimeException('Penutup dokumen PDF (%%EOF) tidak ditemukan; berkas mungkin rusak atau terpotong.');
            }
        } finally {
            fclose($fh);
        }
    }

    /**
     * PDF /OpenAction boleh berupa array destinasi pasif (mis. [5 0 R /FitH null])
     * yang lazim di TTE BSrE. Hanya bentuk array tanpa aksi/skrip (atau null) yang diizinkan;
     * kamus aksi, referensi tidak langsung, dan array berisi /S ditolak.
     */
    private static function pdfHasDangerousOpenAction(string $content): bool
    {
        $offset = 0;
        while (($pos = stripos($content, '/OpenAction', $offset)) !== false) {
            $offset = $pos + 11;
            $rest = ltrim(substr($content, $offset));
            if ($rest === '') {
                return true;
            }
            if (preg_match('/^null\b/i', $rest) === 1) {
                continue;
            }
            if ($rest[0] !== '[') {
                return true;
            }
            $depth = 0;
            $end = null;
            $len = strlen($rest);
            $inStr = false;
            for ($i = 0; $i < $len; $i++) {
                $ch = $rest[$i];
                if ($inStr) {
                    if ($ch === '\\') { $i++; continue; }
                    if ($ch === '\'') { $inStr = false; }
                    continue;
                }
                if ($ch === '(') { $inStr = true; continue; }
                if ($ch === '[') { $depth++; }
                elseif ($ch === ']') {
                    $depth--;
                    if ($depth === 0) { $end = $i; break; }
                }
            }
            if ($end === null) {
                return true;
            }
            $arr = substr($rest, 0, $end + 1);
            if (preg_match('/\/(?:S|A|PA|Next|JavaScript|JS|Launch|SubmitForm|ImportData|RichMedia|OpenAction|AA|GoToR|XFA|EmbeddedFile|EmbeddedFiles)\b/i', self::decodePdfNameHex($arr)) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * Decode PDF name hex escapes (#XX) so obfuscated tokens like /J#61vaScript are detected (K4-M01).
     */
    private static function decodePdfNameHex(string $buf): string
    {
        if (!str_contains($buf, '#')) {
            return $buf;
        }
        return (string) preg_replace_callback(
            '/#([0-9A-Fa-f]{2})/',
            static fn (array $m): string => chr((int) hexdec($m[1])),
            $buf
        );
    }

    /**
     * Inflate FlateDecode streams (bounded) and scan their contents for active PDF triggers (K4-M01).
     */
    private static function pdfStreamsContainActiveContent(string $raw, string $activePattern): bool
    {
        if (stripos($raw, 'stream') === false || stripos($raw, 'FlateDecode') === false) {
            return false;
        }
        $maxStreams = 200;
        $maxInflate = 4 * 1024 * 1024;
        $count = 0;
        $offset = 0;
        while ($count < $maxStreams) {
            $sPos = stripos($raw, 'stream', $offset);
            if ($sPos === false) {
                break;
            }
            // Skip the "stream" keyword inside "endstream"
            if ($sPos >= 3 && strtolower(substr($raw, $sPos - 3, 3)) === 'end') {
                $offset = $sPos + 6;
                continue;
            }
            $dictStart = max(0, $sPos - 1024);
            $dict = substr($raw, $dictStart, $sPos - $dictStart);
            $ePos = strpos($raw, 'endstream', $sPos);
            if ($ePos === false) {
                break;
            }
            $dataStart = $sPos + 6;
            if (substr($raw, $dataStart, 2) === "\r\n") {
                $dataStart += 2;
            } elseif (($raw[$dataStart] ?? '') === "\n" || ($raw[$dataStart] ?? '') === "\r") {
                $dataStart += 1;
            }
            $streamData = substr($raw, $dataStart, max(0, $ePos - $dataStart));
            $offset = $ePos + 9;
            $count++;

            if (stripos($dict, 'FlateDecode') === false || $streamData === '' || strlen($streamData) > 2 * 1024 * 1024) {
                continue;
            }
            $trimmed = rtrim($streamData, "\r\n");
            $inflated = @gzinflate($trimmed, $maxInflate);
            if (!is_string($inflated) || $inflated === '') {
                $inflated = @gzuncompress($trimmed, $maxInflate);
            }
            if (is_string($inflated) && $inflated !== '') {
                $decodedInflated = self::decodePdfNameHex($inflated);
                if (preg_match($activePattern, $decodedInflated) === 1) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Optional paired extension -> allowed MIME validation guard.
     *
     * @param array<string, string[]|string>|null $extMimeMap
     */
    public static function assertExtMimePair(string $ext, string $detectedMime, ?array $extMimeMap): void
    {
        if ($extMimeMap === null) {
            return;
        }
        $extKey = strtolower(ltrim(trim($ext), '.'));
        $mimeVal = strtolower(trim($detectedMime));
        foreach ($extMimeMap as $mapExt => $mapMimes) {
            if (strtolower(ltrim(trim((string) $mapExt), '.')) !== $extKey) {
                continue;
            }
            $vals = is_array($mapMimes) ? $mapMimes : [$mapMimes];
            $normalized = array_map(static fn (mixed $m): string => strtolower(trim((string) $m)), $vals);
            if (in_array($mimeVal, $normalized, true)) {
                return;
            }
            throw new RuntimeException('Kombinasi ekstensi dan tipe MIME file tidak cocok.');
        }
        throw new RuntimeException('Ekstensi file tidak terdaftar pada peta MIME yang diizinkan.');
    }

    public static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas unggahan server.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih untuk diunggah.',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori sementara server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke penyimpanan server.',
            UPLOAD_ERR_EXTENSION => 'Unggahan file dihentikan oleh ekstensi PHP.',
            default => 'Terjadi kesalahan saat mengunggah file.',
        };
    }

    /**
     * Unlink a single basename inside an allowlisted directory after strict realpath() boundary validation.
     */
    public static function deleteSafe(string $baseDir, string $filename): bool
    {
        if (
            $filename === ''
            || str_contains($filename, "\0")
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || str_contains($filename, '..')
            || str_starts_with($filename, '.')
            || basename($filename) !== $filename
        ) {
            return false;
        }

        $realBase = realpath($baseDir);
        if ($realBase === false || !is_dir($realBase)) {
            return false;
        }

        $realTarget = realpath($realBase . DIRECTORY_SEPARATOR . $filename);
        if ($realTarget === false || !is_file($realTarget)) {
            return false;
        }

        $prefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realTarget, $prefix)) {
            return false;
        }

        return @unlink($realTarget);
    }
}
