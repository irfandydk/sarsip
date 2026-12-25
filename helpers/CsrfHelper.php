<?php
declare(strict_types=1);

final class CsrfHelper
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && !headers_sent()) {
            AuthHelper::startSecureSession();
        }
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }

        if (
            empty($_SESSION[self::SESSION_KEY])
            || !is_string($_SESSION[self::SESSION_KEY])
            || strlen($_SESSION[self::SESSION_KEY]) !== 64
        ) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function rotate(): string
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . SecurityHelper::e(self::token()) . '">';
    }

    public static function validate(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        $sessionToken = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    public static function requestToken(): ?string
    {
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (is_string($headerToken) && $headerToken !== '') {
            return trim($headerToken);
        }

        if (isset($_POST['_csrf']) && is_string($_POST['_csrf']) && $_POST['_csrf'] !== '') {
            return $_POST['_csrf'];
        }

        if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) && $_POST['csrf_token'] !== '') {
            return $_POST['csrf_token'];
        }

        return null;
    }

    public static function requireValid(bool $isApi = false): void
    {
        $provided = self::requestToken();
        if (self::validate($provided)) {
            return;
        }

        $wantsJson = $isApi
            || (!empty($_GET['api']))
            || (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        if ($wantsJson) {
            Router::renderError(403, 'Token CSRF Tidak Valid', 'Sesi keamanan formulir tidak cocok atau telah kedaluwarsa. Muat ulang halaman lalu coba kembali.', true);
            return;
        }

        FlashHelper::add('error', 'Token keamanan (CSRF) tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.', 'Akses Ditolak');
        Router::renderError(403, 'Token CSRF Tidak Valid', 'Permintaan ditolak demi keamanan karena token formulir tidak cocok atau kedaluwarsa.', false);
    }
}
