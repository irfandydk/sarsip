<?php
declare(strict_types=1);

final class AppUrlHelper
{
    public static function basePath(): string
    {
        $envUrl = getenv('APP_URL');
        if ($envUrl !== false && trim($envUrl) !== '') {
            $parsedPath = (string) (parse_url(trim($envUrl), PHP_URL_PATH) ?? '');
            $trimmed = trim($parsedPath, '/');
            return $trimmed === '' ? '' : '/' . $trimmed;
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName === '') {
            return '';
        }

        $dir = dirname($scriptName);
        if ($dir === '/' || $dir === '\\' || $dir === '.' || $dir === '') {
            return '';
        }

        return '/' . trim($dir, '/');
    }

    public static function baseUrl(): string
    {
        $envUrl = getenv('APP_URL');
        if ($envUrl !== false && trim($envUrl) !== '') {
            return rtrim(trim($envUrl), '/');
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
        );
        $scheme = $isHttps ? 'https' : 'http';

        $rawHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $rawHost) === 1 ? $rawHost : 'localhost';

        return $scheme . '://' . $host . self::basePath();
    }

    public static function url(string $queryOrPath = ''): string
    {
        $base = self::basePath();
        $trimmed = trim($queryOrPath);

        if ($trimmed === '') {
            return $base . '/index.php';
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '?')) {
            return $base . '/index.php' . $trimmed;
        }

        return $base . '/' . ltrim($trimmed, '/');
    }

    public static function asset(string $path, bool $versioned = false): string
    {
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        $rel = str_starts_with($clean, 'assets/') ? $clean : 'assets/' . $clean;
        $url = self::basePath() . '/' . $rel;

        if ($versioned) {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            $abs = $root . '/' . $rel;
            if (is_file($abs)) {
                $mtime = filemtime($abs);
                if ($mtime !== false) {
                    $url .= '?v=' . $mtime;
                }
            }
        }

        return $url;
    }
}
