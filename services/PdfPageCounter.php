<?php
declare(strict_types=1);

final class PdfPageCounter
{
    private const MAX_REGEX_BYTES = 64 * 1024 * 1024;

    /**
     * Count total pages of a PDF file safely.
     * Uses FPDI first, falls back to /Type /Page regex scan, and always returns >= 1 without throwing.
     */
    public static function countPages(string $absPath): int
    {
        $path = trim($absPath);
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            return 1;
        }

        $size = @filesize($path);
        if ($size === false || $size <= 0) {
            return 1;
        }

        if (class_exists(\setasign\Fpdi\Fpdi::class)) {
            try {
                $fpdi = new \setasign\Fpdi\Fpdi();
                $count = (int) $fpdi->setSourceFile($path);
                if ($count >= 1) {
                    return $count;
                }
            } catch (\Throwable) {
                // Fall through to lightweight regex fallback.
            }
        }

        if ($size <= self::MAX_REGEX_BYTES) {
            try {
                $content = @file_get_contents($path);
                if (is_string($content) && $content !== '') {
                    $matches = [];
                    $count = @preg_match_all('/\/Type\s*\/Page[^s]/', $content, $matches);
                    if (is_int($count) && $count >= 1) {
                        return $count;
                    }
                }
            } catch (\Throwable) {
                // Safe fallback below.
            }
        }

        return 1;
    }
}
