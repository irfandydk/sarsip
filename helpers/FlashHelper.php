<?php
declare(strict_types=1);

final class FlashHelper
{
    private const SESSION_KEY = '_flash_messages';
    private const ALLOWED_TYPES = ['success', 'error', 'warning', 'info'];

    public static function add(string $type, string $message, string $title = ''): void
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && !headers_sent()) {
            session_start();
        }
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }

        $safeType = in_array($type, self::ALLOWED_TYPES, true) ? $type : 'info';
        $_SESSION[self::SESSION_KEY][] = [
            'type' => $safeType,
            'message' => $message,
            'title' => $title,
        ];
    }

    /**
     * @return array<int, array{type: string, message: string, title: string}>
     */
    public static function consume(): array
    {
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            return [];
        }

        $messages = $_SESSION[self::SESSION_KEY];
        unset($_SESSION[self::SESSION_KEY]);
        return $messages;
    }

    private const OLD_INPUT_KEY = '_old_inputs';

    /**
     * Simpan input POST agar form tidak kosong saat validasi/upload gagal.
     *
     * @param array<string, mixed> $input
     */
    public static function setOldInput(string $scope, array $input): void
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && !headers_sent()) {
            session_start();
        }
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        unset($input['csrf_token'], $input['csrf'], $input['_token']);
        $_SESSION[self::OLD_INPUT_KEY][$scope] = $input;
    }

    /**
     * @return array<string, mixed>
     */
    public static function oldInput(string $scope): array
    {
        $val = $_SESSION[self::OLD_INPUT_KEY][$scope] ?? [];
        return is_array($val) ? $val : [];
    }

    public static function clearOldInput(string $scope): void
    {
        if (isset($_SESSION[self::OLD_INPUT_KEY]) && is_array($_SESSION[self::OLD_INPUT_KEY])) {
            unset($_SESSION[self::OLD_INPUT_KEY][$scope]);
        }
    }
}
