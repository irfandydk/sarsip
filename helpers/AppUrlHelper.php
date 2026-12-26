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

    private const HOST_PATTERN = '/^([a-zA-Z0-9](?:[a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*|\[[0-9a-fA-F:]+\])(?::(\d{1,5}))?$/';

    public static function isTrustedProxy(): bool
    {
        $raw = getenv('TRUSTED_PROXIES');
        if ($raw === false || trim($raw) === '') {
            return false;
        }
        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remoteAddr === '') {
            return false;
        }
        $proxies = array_filter(array_map('trim', explode(',', $raw)), static fn (string $p): bool => $p !== '');
        return in_array($remoteAddr, $proxies, true);
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }
        if (self::isTrustedProxy() && strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))) === 'https') {
            return true;
        }
        return false;
    }

    public static function baseUrl(): string
    {
        $envUrl = getenv('APP_URL');
        if ($envUrl !== false && trim($envUrl) !== '') {
            $trimmed = rtrim(trim($envUrl), '/');
            $scheme = strtolower((string) (parse_url($trimmed, PHP_URL_SCHEME) ?? ''));
            if (in_array($scheme, ['http', 'https'], true)) {
                return $trimmed;
            }
        }

        $scheme = self::isHttps() ? 'https' : 'http';
        $host = self::resolveSafeHost();

        return $scheme . '://' . $host . self::basePath();
    }

    private static function resolveSafeHost(): string
    {
        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $hostMatch = [];
        $rawValid = ($rawHost !== '' && preg_match(self::HOST_PATTERN, $rawHost, $hostMatch) === 1);
        $rawHostname = $rawValid ? strtolower((string) $hostMatch[1]) : '';
        $rawPort = ($rawValid && isset($hostMatch[2]) && $hostMatch[2] !== '') ? (string) $hostMatch[2] : '';

        // 1. Strict ALLOWED_HOSTS allowlist when configured
        $allowedEnv = getenv('ALLOWED_HOSTS');
        if ($allowedEnv !== false && trim($allowedEnv) !== '') {
            $allowed = [];
            foreach (explode(',', $allowedEnv) as $entry) {
                $clean = strtolower(trim($entry));
                if ($clean !== '' && preg_match(self::HOST_PATTERN, $clean) === 1) {
                    $allowed[] = $clean;
                }
            }
            if ($allowed !== []) {
                $rawLower = strtolower($rawHost);
                if ($rawValid && (in_array($rawLower, $allowed, true) || in_array($rawHostname, $allowed, true))) {
                    return $rawPort !== '' ? $rawHostname . ':' . $rawPort : $rawHostname;
                }
                return $allowed[0];
            }
        }

        // 2. When web server provides canonical SERVER_NAME, prevent arbitrary Host spoofing
        $serverName = strtolower(trim((string) ($_SERVER['SERVER_NAME'] ?? '')));
        if ($serverName !== '' && $serverName !== '_' && $serverName !== '0.0.0.0' && preg_match(self::HOST_PATTERN, $serverName) === 1) {
            if ($rawValid && $rawHostname === $serverName) {
                return $rawPort !== '' ? $rawHostname . ':' . $rawPort : $rawHostname;
            }
            $port = trim((string) ($_SERVER['SERVER_PORT'] ?? ''));
            if ($port !== '' && ctype_digit($port) && !in_array($port, ['80', '443'], true)) {
                return $serverName . ':' . $port;
            }
            return $serverName;
        }

        // 3. CLI / minimal test fallback
        if ($rawValid) {
            return $rawPort !== '' ? $rawHostname . ':' . $rawPort : $rawHostname;
        }

        return 'localhost';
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

    public static function asset(string $path, bool $versioned = true): string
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
