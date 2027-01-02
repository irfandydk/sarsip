<?php
declare(strict_types=1);

/**
 * Enkripsi AES-256-GCM ringan untuk menyimpan rahasia konfigurasi opsional (seperti API Key Gemini)
 * di dalam app_settings tanpa memaparkan plaintext di database atau browser.
 */
final class SecretBox
{
    private const PREFIX = 'enc:v1:';
    private const CIPHER = 'aes-256-gcm';
    private const IV_LEN = 12;
    private const TAG_LEN = 16;

    public static function encrypt(string $plaintext): string
    {
        $clean = trim($plaintext);
        if ($clean === '') {
            return '';
        }
        if (!function_exists('openssl_encrypt')) {
            throw new RuntimeException('Ekstensi PHP OpenSSL diperlukan untuk mengenkripsi API Key.');
        }

        if (self::isUsingFallbackKey()) {
            error_log('[SecretBox] APP_SECRET belum disetel di .env; enkripsi menggunakan kunci fallback.');
        }

        $iv = random_bytes(self::IV_LEN);
        $tag = '';
        $cipher = openssl_encrypt($clean, self::CIPHER, self::deriveKey(), OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LEN);
        if (!is_string($cipher) || strlen($tag) !== self::TAG_LEN) {
            throw new RuntimeException('Gagal mengenkripsi kredensial.');
        }

        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $stored): string
    {
        $val = trim($stored);
        if ($val === '') {
            return '';
        }
        if (!str_starts_with($val, self::PREFIX)) {
            return $val;
        }
        if (!function_exists('openssl_decrypt')) {
            return '';
        }

        $raw = base64_decode(substr($val, strlen(self::PREFIX)), true);
        if (!is_string($raw) || strlen($raw) <= self::IV_LEN + self::TAG_LEN) {
            return '';
        }

        $iv = substr($raw, 0, self::IV_LEN);
        $tag = substr($raw, self::IV_LEN, self::TAG_LEN);
        $cipher = substr($raw, self::IV_LEN + self::TAG_LEN);
        $plain = openssl_decrypt($cipher, self::CIPHER, self::deriveKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if (is_string($plain)) {
            return $plain;
        }
        // Fallback compatibility for values encrypted with legacy local deterministic key
        $legacyKey = self::deriveLegacyFallbackKey();
        if ($legacyKey !== '') {
            $legacyPlain = openssl_decrypt($cipher, self::CIPHER, $legacyKey, OPENSSL_RAW_DATA, $iv, $tag);
            if (is_string($legacyPlain)) {
                return $legacyPlain;
            }
        }

        return '';
    }

    public static function maskHint(string $plaintext): string
    {
        $clean = trim($plaintext);
        if ($clean === '') {
            return '';
        }
        $len = strlen($clean);
        if ($len <= 8) {
            return str_repeat('•', max(4, $len));
        }
        return substr($clean, 0, 4) . '••••' . substr($clean, -4);
    }

    public static function hasAppSecret(): bool
    {
        $material = (string) (getenv('APP_SECRET') ?: '');
        if ($material === '' && defined('APP_SECRET')) {
            $material = (string) APP_SECRET;
        }
        return trim($material) !== '';
    }

    public static function isUsingFallbackKey(): bool
    {
        return !self::hasAppSecret();
    }

    private static function deriveLegacyFallbackKey(): string
    {
        $material = (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . ':sarsip-local';
        return hash('sha256', $material . '|esar-gemini-v1', true);
    }

    private static function localKeyFilePath(): string
    {
        $uploadsDir = defined('UPLOADS_DIR')
            ? UPLOADS_DIR
            : ((defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . '/uploads');
        return rtrim($uploadsDir, DIRECTORY_SEPARATOR) . '/.app_secret_key';
    }

    private static function deriveKey(): string
    {
        $material = (string) (getenv('APP_SECRET') ?: '');
        if ($material === '' && defined('APP_SECRET')) {
            $material = (string) APP_SECRET;
        }
        if ($material === '') {
            $material = (string) (getenv('DB_PASS') ?: '');
        }
        if ($material === '' && defined('DB_PASS')) {
            $material = (string) DB_PASS;
        }
        if ($material === '') {
            $keyFile = self::localKeyFilePath();
            if (is_file($keyFile) && is_readable($keyFile)) {
                $loaded = trim((string) file_get_contents($keyFile));
                if (strlen($loaded) >= 32) {
                    $material = $loaded;
                }
            }
            if ($material === '') {
                $dir = dirname($keyFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0750, true);
                }
                $generated = bin2hex(random_bytes(32));
                if (@file_put_contents($keyFile, $generated, LOCK_EX) !== false) {
                    @chmod($keyFile, 0600);
                    $material = $generated;
                } else {
                    $material = (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2)) . ':sarsip-local';
                }
            }
        }
        return hash('sha256', $material . '|esar-gemini-v1', true);
    }
}
