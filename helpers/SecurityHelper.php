<?php
declare(strict_types=1);

final class SecurityHelper
{
    public static function e(?string $v): string
    {
        return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function sanitizeFilename(string $raw): string
    {
        $normalized = str_replace(["\0", '\\'], ['', '/'], $raw);
        $base = basename($normalized);
        $base = preg_replace('/[\x00-\x1F\x7F]+/', '', $base) ?? '';

        $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
        $stem = pathinfo($base, PATHINFO_FILENAME);

        $stem = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $stem) ?? '';
        $stem = trim($stem, '_-');
        if ($stem === '') {
            $stem = 'file';
        }

        $ext = preg_replace('/[^a-z0-9]+/', '', $ext) ?? '';

        $maxStemLen = $ext !== '' ? max(1, 119 - strlen($ext)) : 120;
        if (strlen($stem) > $maxStemLen) {
            $stem = substr($stem, 0, $maxStemLen);
        }

        return $ext !== '' ? $stem . '.' . $ext : $stem;
    }

    public static function allowedSortDir(string $dir): string
    {
        return strtoupper(trim($dir)) === 'DESC' ? 'DESC' : 'ASC';
    }
}
