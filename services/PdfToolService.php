<?php
declare(strict_types=1);

use setasign\Fpdi\Fpdi;

final class PdfToolService
{
    public const PAGE_RANGE_REGEX = '/^\s*\d+(?:\s*-\s*\d+)?(?:\s*,\s*\d+(?:\s*-\s*\d+)?)*\s*$/';
    private const MAX_MERGE_FILES = 30;
    private const MAX_OUTPUT_PAGES = 500;

    /**
     * Merge multiple PDF files into a single PDF using FPDI.
     * Falls back to safe Ghostscript repair (with escapeshellarg) only if FPDI fails to parse a file.
     *
     * @param string[] $pdfPaths
     * @return string Absolute path to the merged PDF file
     */
    public function merge(array $pdfPaths, ?string $outputPath = null): string
    {
        $paths = array_values($pdfPaths);
        if (count($paths) < 2) {
            throw new InvalidArgumentException('Pilih minimal 2 file PDF untuk digabungkan.');
        }
        if (count($paths) > self::MAX_MERGE_FILES) {
            throw new InvalidArgumentException('Maksimal ' . self::MAX_MERGE_FILES . ' file PDF per penggabungan.');
        }

        foreach ($paths as $idx => $rawPath) {
            if (!is_string($rawPath)) {
                throw new InvalidArgumentException('Path file PDF ke-' . ($idx + 1) . ' tidak valid.');
            }
            $this->assertValidPdfFile($rawPath);
        }

        $targetPath = $this->resolveOutputPath($outputPath, 'merged_', '.pdf');
        $tempFiles = [];

        try {
            $pdf = new Fpdi();
            $totalPages = 0;

            foreach ($paths as $idx => $path) {
                $usablePath = $this->prepareReadablePdf($pdf, $path, $tempFiles, 'file ke-' . ($idx + 1));
                $pageCount = $pdf->setSourceFile($usablePath);

                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                    $totalPages++;
                    if ($totalPages > self::MAX_OUTPUT_PAGES) {
                        throw new InvalidArgumentException('Jumlah total halaman melebihi batas maksimal (' . self::MAX_OUTPUT_PAGES . ' halaman).');
                    }

                    $tplIdx = $pdf->importPage($pageNo);
                    $size = $pdf->getTemplateSize($tplIdx);
                    $w = (float) $size['width'];
                    $h = (float) $size['height'];
                    $orientation = ($w > $h) ? 'L' : 'P';

                    $pdf->AddPage($orientation, [$w, $h]);
                    $pdf->useTemplate($tplIdx);
                }
            }

            $pdf->Output($targetPath, 'F');
            if (!is_file($targetPath) || filesize($targetPath) === 0) {
                throw new RuntimeException('Gagal menyimpan file hasil penggabungan PDF.');
            }
            @chmod($targetPath, 0600);

            return $targetPath;
        } catch (Throwable $e) {
            if ($outputPath === null && is_file($targetPath)) {
                @unlink($targetPath);
            }
            throw $e;
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Extract specified page ranges from a PDF into a single PDF using FPDI.
     *
     * @return string Absolute path to the split PDF file
     */
    public function split(string $pdfPath, string $pageRanges, ?string $outputPath = null): string
    {
        $this->assertValidPdfFile($pdfPath);
        $this->assertValidRangeSyntax($pageRanges);

        $targetPath = $this->resolveOutputPath($outputPath, 'split_', '.pdf');
        $tempFiles = [];

        try {
            $probe = new Fpdi();
            $usablePath = $this->prepareReadablePdf($probe, $pdfPath, $tempFiles, 'dokumen sumber');
            $pageCount = $probe->setSourceFile($usablePath);

            $pagesToKeep = self::parsePageRanges($pageRanges, $pageCount);

            $outPdf = new Fpdi();
            $outPdf->setSourceFile($usablePath);

            foreach ($pagesToKeep as $pNum) {
                $tplIdx = $outPdf->importPage($pNum);
                $size = $outPdf->getTemplateSize($tplIdx);
                $w = (float) $size['width'];
                $h = (float) $size['height'];
                $orientation = ($w > $h) ? 'L' : 'P';

                $outPdf->AddPage($orientation, [$w, $h]);
                $outPdf->useTemplate($tplIdx);
            }

            $outPdf->Output($targetPath, 'F');
            if (!is_file($targetPath) || filesize($targetPath) === 0) {
                throw new RuntimeException('Gagal menyimpan file hasil pemisahan PDF.');
            }
            @chmod($targetPath, 0600);

            return $targetPath;
        } catch (Throwable $e) {
            if ($outputPath === null && is_file($targetPath)) {
                @unlink($targetPath);
            }
            throw $e;
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Burst selected pages of a PDF into individual PDF files packed in a ZIP archive.
     *
     * @return string Absolute path to the generated ZIP file
     */
    public function splitToZip(string $pdfPath, string $pageRanges): string
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi ZipArchive tidak tersedia di server.');
        }

        $this->assertValidPdfFile($pdfPath);
        $this->assertValidRangeSyntax($pageRanges);

        $zipPath = $this->resolveOutputPath(null, 'split_burst_', '.zip');
        $tempFiles = [];

        try {
            $probe = new Fpdi();
            $usablePath = $this->prepareReadablePdf($probe, $pdfPath, $tempFiles, 'dokumen sumber');
            $pageCount = $probe->setSourceFile($usablePath);

            $pagesToKeep = self::parsePageRanges($pageRanges, $pageCount);

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat arsip ZIP hasil pemisahan PDF.');
            }

            $caught = null;
            try {
                foreach ($pagesToKeep as $pNum) {
                    $singlePdf = new Fpdi();
                    $singlePdf->setSourceFile($usablePath);
                    $tplIdx = $singlePdf->importPage($pNum);
                    $size = $singlePdf->getTemplateSize($tplIdx);
                    $w = (float) $size['width'];
                    $h = (float) $size['height'];
                    $orientation = ($w > $h) ? 'L' : 'P';

                    $singlePdf->AddPage($orientation, [$w, $h]);
                    $singlePdf->useTemplate($tplIdx);

                    $pdfBytes = $singlePdf->Output('S');
                    if (!$zip->addFromString("Halaman_{$pNum}.pdf", $pdfBytes)) {
                        throw new RuntimeException("Gagal menambahkan Halaman_{$pNum}.pdf ke arsip ZIP.");
                    }
                }
            } catch (Throwable $innerError) {
                $caught = $innerError;
                throw $innerError;
            } finally {
                if (!$zip->close()) {
                    if ($caught === null) {
                        throw new RuntimeException('Gagal menyelesaikan penulisan arsip ZIP.');
                    }
                    error_log('[PdfToolService::splitToZip] ZipArchive::close failed after error: ' . $caught->getMessage());
                }
            }

            if (!is_file($zipPath) || filesize($zipPath) === 0) {
                throw new RuntimeException('File ZIP hasil pemisahan kosong.');
            }
            @chmod($zipPath, 0600);

            return $zipPath;
        } catch (Throwable $e) {
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            throw $e;
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Strictly parse and validate a page-range string like "1, 3-5, 8".
     *
     * @return int[]
     */
    public static function parsePageRanges(string $pageRanges, int $pageCount): array
    {
        if ($pageCount < 1) {
            throw new InvalidArgumentException('Dokumen PDF tidak memiliki halaman yang dapat diproses.');
        }

        if (preg_match(self::PAGE_RANGE_REGEX, $pageRanges) !== 1) {
            throw new InvalidArgumentException('Format rentang halaman tidak valid. Gunakan contoh: 1,3-5.');
        }

        $pages = [];
        $parts = explode(',', $pageRanges);
        foreach ($parts as $rawPart) {
            $token = trim($rawPart);
            if ($token === '') {
                throw new InvalidArgumentException('Format rentang halaman tidak valid.');
            }

            if (str_contains($token, '-')) {
                $bounds = explode('-', $token);
                if (count($bounds) !== 2) {
                    throw new InvalidArgumentException("Rentang halaman tidak valid: {$token}");
                }
                $start = (int) trim($bounds[0]);
                $end = (int) trim($bounds[1]);
                if ($start < 1 || $end < 1 || $start > $end || $end > $pageCount) {
                    throw new InvalidArgumentException(
                        "Rentang halaman {$start}-{$end} berada di luar batas dokumen (1-{$pageCount})."
                    );
                }
                for ($p = $start; $p <= $end; $p++) {
                    $pages[] = $p;
                    if (count($pages) > self::MAX_OUTPUT_PAGES) {
                        throw new InvalidArgumentException('Jumlah halaman keluaran melebihi batas maksimal (' . self::MAX_OUTPUT_PAGES . ').');
                    }
                }
            } else {
                $p = (int) $token;
                if ($p < 1 || $p > $pageCount) {
                    throw new InvalidArgumentException(
                        "Halaman {$p} berada di luar batas dokumen (1-{$pageCount})."
                    );
                }
                $pages[] = $p;
                if (count($pages) > self::MAX_OUTPUT_PAGES) {
                    throw new InvalidArgumentException('Jumlah halaman keluaran melebihi batas maksimal (' . self::MAX_OUTPUT_PAGES . ').');
                }
            }
        }

        if ($pages === []) {
            throw new InvalidArgumentException('Minimal 1 halaman harus dipilih.');
        }

        return $pages;
    }

    /**
     * Detect Ghostscript binary safely without invoking a shell.
     */
    public function detectGhostscript(): ?string
    {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        $binaryName = $isWindows ? 'gswin64c.exe' : 'gs';

        $knownCandidates = $isWindows
            ? []
            : ['/opt/homebrew/bin/gs', '/usr/local/bin/gs', '/usr/bin/gs', '/bin/gs'];

        foreach ($knownCandidates as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        $pathEnv = (string) (getenv('PATH') ?: '');
        if ($pathEnv !== '') {
            foreach (explode(PATH_SEPARATOR, $pathEnv) as $dir) {
                $dir = trim($dir);
                if ($dir === '') {
                    continue;
                }
                $candidate = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $binaryName;
                if (is_file($candidate) && is_executable($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Safely repair a PDF with Ghostscript using escapeshellarg() for every argument.
     */
    public function repairWithGhostscript(string $inputPath, string $outputPath): bool
    {
        $gsBin = $this->detectGhostscript();
        if ($gsBin === null) {
            return false;
        }

        $realInput = realpath($inputPath);
        if ($realInput === false || !is_file($realInput)) {
            return false;
        }

        $tmpDir = $this->tempDir();
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

        if ($isWindows) {
            $envPrefix = 'set "TMP=' . str_replace('"', '', $tmpDir) . '" && set "TEMP=' . str_replace('"', '', $tmpDir) . '" && ';
        } else {
            $envPrefix = 'TMPDIR=' . escapeshellarg($tmpDir) . ' ';
        }

        $command = $envPrefix
            . escapeshellarg($gsBin)
            . ' -dSAFER -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH'
            . ' -sOutputFile=' . escapeshellarg($outputPath)
            . ' ' . escapeshellarg($realInput)
            . ' 2>&1';

        $output = [];
        $exitCode = 1;
        exec($command, $output, $exitCode);

        if ($exitCode !== 0 || !is_file($outputPath) || filesize($outputPath) === 0) {
            error_log('[PdfToolService::repairWithGhostscript] exit=' . $exitCode . ' msg=' . implode(' | ', $output));
            return false;
        }

        return true;
    }

    private function assertValidRangeSyntax(string $pageRanges): void
    {
        if (preg_match(self::PAGE_RANGE_REGEX, $pageRanges) !== 1) {
            throw new InvalidArgumentException('Format rentang halaman tidak valid. Gunakan contoh: 1,3-5.');
        }
    }

    private function assertValidPdfFile(string $path): void
    {
        if ($path === '' || str_contains($path, "\0") || !is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('File PDF tidak ditemukan atau tidak dapat dibaca.');
        }

        $size = filesize($path);
        if ($size === false || $size <= 0) {
            throw new InvalidArgumentException('File PDF kosong.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) ($finfo->file($path) ?: ''));
        if ($mime !== 'application/pdf') {
            throw new InvalidArgumentException('Berkas yang diberikan bukan dokumen PDF yang valid.');
        }
    }

    /**
     * Try loading $path with FPDI; if unsupported compression causes a parse error,
     * attempt optional Ghostscript normalization into a temp file.
     *
     * @param string[] $tempFiles
     */
    private function prepareReadablePdf(Fpdi $fpdi, string $path, array &$tempFiles, string $label): string
    {
        try {
            $fpdi->setSourceFile($path);
            return $path;
        } catch (Throwable) {
            $repairedPath = $this->tempDir() . DIRECTORY_SEPARATOR . 'fixed_' . bin2hex(random_bytes(8)) . '.pdf';
            $tempFiles[] = $repairedPath;

            if (!$this->repairWithGhostscript($path, $repairedPath)) {
                throw new InvalidArgumentException(
                    "Gagal membaca {$label}. File PDF mungkin terenkripsi, rusak, atau memakai kompresi yang tidak didukung."
                );
            }

            try {
                $fpdi->setSourceFile($repairedPath);
                return $repairedPath;
            } catch (Throwable) {
                throw new InvalidArgumentException(
                    "Gagal membaca {$label} meskipun sudah dicoba normalisasi otomatis."
                );
            }
        }
    }

    private function resolveOutputPath(?string $outputPath, string $prefix, string $ext): string
    {
        if ($outputPath !== null && trim($outputPath) !== '') {
            if (str_contains($outputPath, "\0")) {
                throw new InvalidArgumentException('Path keluaran PDF tidak valid.');
            }
            $dir = dirname($outputPath);
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('Gagal membuat direktori keluaran PDF.');
            }
            return $outputPath;
        }

        return $this->tempDir() . DIRECTORY_SEPARATOR . $prefix . bin2hex(random_bytes(8)) . $ext;
    }

    private function tempDir(): string
    {
        $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'esar_pdf_tools';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal menyiapkan direktori sementara pemrosesan PDF.');
        }
        return realpath($dir) ?: $dir;
    }
}
