<?php
declare(strict_types=1);

final class AuthHelper
{
    private const SESSION_USER_KEY = 'auth_user';
    private const THROTTLE_SESSION_KEY = '_login_throttle';
    public const MAX_LOGIN_ATTEMPTS = 5;
    public const LOGIN_LOCKOUT_SECONDS = 300; // 5 menit

    private static bool $cacheLoaded = false;
    private static int $cachedUserId = 0;
    /** @var array<string, mixed>|null */
    private static ?array $cachedUser = null;

    private static string $currentRouteModule = '';
    private static string $currentRoutePerm = 'view';
    private static bool $currentRouteGranted = false;
    private static bool $currentRouteCustom = false;
    /** @var array<int, string> */
    private static array $currentRouteRoles = [];

    public static function clearUserCache(): void
    {
        self::$cacheLoaded = false;
        self::$cachedUserId = 0;
        self::$cachedUser = null;
    }

    /**
     * @param array<int, string> $routeRoles
     */
    public static function setCurrentRouteContext(
        string $module,
        string $perm,
        bool $granted,
        bool $isCustom = false,
        array $routeRoles = []
    ): void {
        self::$currentRouteModule = $module;
        self::$currentRoutePerm = $perm;
        self::$currentRouteGranted = $granted;
        self::$currentRouteCustom = $isCustom;
        self::$currentRouteRoles = $routeRoles;
    }

    public static function currentModule(): string
    {
        return self::$currentRouteModule;
    }

    private static function ensurePermissionService(): void
    {
        if (!class_exists('PermissionService')) {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            $svc = $root . '/services/PermissionService.php';
            if (is_file($svc)) {
                require_once $svc;
            }
        }
    }

    public static function can(string $module, string $action = 'view'): bool
    {
        self::ensurePermissionService();
        return PermissionService::can(self::user(), $module, $action);
    }

    public static function canEditCurrent(): bool
    {
        if (in_array(self::$currentRouteModule, ['', 'public', 'auth'], true)) {
            return true;
        }
        return self::can(self::$currentRouteModule, 'edit');
    }

    public static function canDeleteCurrent(): bool
    {
        if (in_array(self::$currentRouteModule, ['', 'public', 'auth'], true)) {
            return true;
        }
        return self::can(self::$currentRouteModule, 'delete');
    }

    public static function requireCan(string $module, string $action = 'view', bool $isApi = false): void
    {
        self::requireLogin($isApi);
        if (self::can($module, $action)) {
            return;
        }
        $wantsJson = $isApi
            || (!empty($_GET['api']))
            || (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
        Router::renderError(
            403,
            'Akses Ditolak',
            'Hak akses modul akun Anda tidak mengizinkan tindakan ini.',
            $wantsJson
        );
    }

    private static function computePasswordSig(string $passwordHash): string
    {
        return hash('sha256', $passwordHash);
    }

    private static function isHttps(): bool
    {
        return AppUrlHelper::isHttps();
    }

    public static function startSecureSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_name('ESARSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        $u = $_SESSION[self::SESSION_USER_KEY] ?? null;
        if (!is_array($u)) {
            return null;
        }
        $id = (int) ($u['id_user'] ?? 0);
        $role = (string) ($u['role'] ?? '');
        if ($id <= 0 || !in_array($role, ROLES, true)) {
            return null;
        }

        if (self::$cacheLoaded && self::$cachedUserId === $id) {
            return self::$cachedUser;
        }

        try {
            $stmt = Database::pdo()->prepare(
                'SELECT id_user, username, nama_lengkap, nip, jabatan, unit_kerja, instansi, role, permissions_json, foto_path, password
                 FROM users
                 WHERE id_user = ?
                 LIMIT 1'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
        } catch (Throwable) {
            // Fail closed if DB verification fails
            return null;
        }

        if (!is_array($row)) {
            self::logout();
            return null;
        }

        $dbRole = (string) ($row['role'] ?? '');
        if (!in_array($dbRole, ROLES, true)) {
            self::logout();
            return null;
        }

        $sessionSig = (string) ($u['password_sig'] ?? '');
        if ($sessionSig !== '') {
            $currentSig = self::computePasswordSig((string) ($row['password'] ?? ''));
            if (!hash_equals($sessionSig, $currentSig)) {
                self::logout();
                return null;
            }
        }

        $fresh = [
            'id_user' => (int) $row['id_user'],
            'username' => (string) ($row['username'] ?? ''),
            'nama_lengkap' => (string) ($row['nama_lengkap'] ?? ''),
            'nip' => (string) ($row['nip'] ?? ''),
            'jabatan' => (string) ($row['jabatan'] ?? ''),
            'unit_kerja' => (string) ($row['unit_kerja'] ?? ''),
            'instansi' => (string) ($row['instansi'] ?? ''),
            'role' => $dbRole,
            'permissions_json' => $row['permissions_json'] !== null ? (string) $row['permissions_json'] : null,
            'foto_path' => (string) ($row['foto_path'] ?? ''),
        ];
        if ($sessionSig !== '') {
            $fresh['password_sig'] = $sessionSig;
        }

        $_SESSION[self::SESSION_USER_KEY] = $fresh;
        $_SESSION['id_user'] = $fresh['id_user'];
        $_SESSION['username'] = $fresh['username'];
        $_SESSION['nama_lengkap'] = $fresh['nama_lengkap'];
        $_SESSION['role'] = $fresh['role'];

        self::$cacheLoaded = true;
        self::$cachedUserId = $id;
        self::$cachedUser = $fresh;

        return $fresh;
    }

    public static function id(): int
    {
        $u = self::user();
        return $u !== null ? (int) $u['id_user'] : 0;
    }

    public static function role(): string
    {
        $u = self::user();
        return $u !== null ? (string) $u['role'] : '';
    }

    public static function isLoggedIn(): bool
    {
        return self::user() !== null;
    }

    /**
     * @param string|array<int, string> $roles
     */
    public static function hasRole(string|array $roles): bool
    {
        if (!self::isLoggedIn()) {
            return false;
        }
        $allowed = is_array($roles) ? $roles : [$roles];
        return in_array(self::role(), $allowed, true);
    }

    public static function requireLogin(bool $isApi = false): void
    {
        if (self::isLoggedIn()) {
            return;
        }

        $wantsJson = $isApi
            || (!empty($_GET['api']))
            || (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        if ($wantsJson) {
            Router::renderError(401, 'Belum Login', 'Sesi Anda telah berakhir. Silakan masuk kembali.', true);
            return;
        }

        FlashHelper::add('warning', 'Sesi Anda telah berakhir. Silakan masuk terlebih dahulu.', 'Perlu Login');
        header('Location: ' . AppUrlHelper::url('?page=login'));
        exit;
    }

    /**
     * @param array<int, string> $roles
     */
    public static function requireRoles(array $roles, bool $isApi = false): void
    {
        self::requireLogin($isApi);

        if (
            self::$currentRouteCustom
            && self::$currentRouteGranted
            && (self::$currentRouteRoles === [] || array_diff(self::$currentRouteRoles, $roles) === [])
        ) {
            return;
        }

        if (self::hasRole($roles)) {
            return;
        }

        $wantsJson = $isApi
            || (!empty($_GET['api']))
            || (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        Router::renderError(
            403,
            'Akses Ditolak',
            'Peran akun Anda tidak memiliki izin untuk mengakses halaman atau fitur ini.',
            $wantsJson
        );
    }

    /**
     * @param array<string, mixed> $userRow
     */
    public static function login(array $userRow): void
    {
        self::startSecureSession();

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $role = (string) ($userRow['role'] ?? '');
        if (!in_array($role, ROLES, true)) {
            throw new RuntimeException('Role pengguna tidak valid.');
        }

        $userId = (int) ($userRow['id_user'] ?? 0);
        $passwordHash = isset($userRow['password']) ? (string) $userRow['password'] : '';
        if ($passwordHash === '' && $userId > 0) {
            try {
                $pStmt = Database::pdo()->prepare('SELECT password FROM users WHERE id_user = ? LIMIT 1');
                $pStmt->execute([$userId]);
                $passwordHash = (string) ($pStmt->fetchColumn() ?: '');
            } catch (Throwable) {
                $passwordHash = '';
            }
        }

        $sessionUser = [
            'id_user' => $userId,
            'username' => (string) ($userRow['username'] ?? ''),
            'nama_lengkap' => (string) ($userRow['nama_lengkap'] ?? ''),
            'nip' => (string) ($userRow['nip'] ?? ''),
            'jabatan' => (string) ($userRow['jabatan'] ?? ''),
            'unit_kerja' => (string) ($userRow['unit_kerja'] ?? ''),
            'instansi' => (string) ($userRow['instansi'] ?? ''),
            'role' => $role,
            'permissions_json' => isset($userRow['permissions_json']) && $userRow['permissions_json'] !== null
                ? (string) $userRow['permissions_json']
                : null,
            'foto_path' => (string) ($userRow['foto_path'] ?? ''),
        ];
        if ($passwordHash !== '') {
            $sessionUser['password_sig'] = self::computePasswordSig($passwordHash);
        }

        $_SESSION[self::SESSION_USER_KEY] = $sessionUser;

        // Legacy compatibility keys read by any untouched transition code
        $_SESSION['status'] = 'login';
        $_SESSION['id_user'] = $userId;
        $_SESSION['username'] = (string) ($userRow['username'] ?? '');
        $_SESSION['nama_lengkap'] = (string) ($userRow['nama_lengkap'] ?? '');
        $_SESSION['role'] = $role;

        self::clearUserCache();
        CsrfHelper::rotate();
    }

    public static function refreshSessionPasswordSig(int $userId): void
    {
        if (
            $userId <= 0
            || !isset($_SESSION[self::SESSION_USER_KEY])
            || !is_array($_SESSION[self::SESSION_USER_KEY])
            || (int) ($_SESSION[self::SESSION_USER_KEY]['id_user'] ?? 0) !== $userId
        ) {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        try {
            $pStmt = Database::pdo()->prepare('SELECT password FROM users WHERE id_user = ? LIMIT 1');
            $pStmt->execute([$userId]);
            $passwordHash = (string) ($pStmt->fetchColumn() ?: '');
            if ($passwordHash !== '') {
                $_SESSION[self::SESSION_USER_KEY]['password_sig'] = self::computePasswordSig($passwordHash);
            }
        } catch (Throwable) {
            // Leave existing sig; next request will re-verify safely.
        }

        self::clearUserCache();
    }

    public static function logout(): void
    {
        self::clearUserCache();
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
            session_destroy();
        }
    }

    public static function throttleStorePath(): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'esar_login_throttle.json';
    }

    public static function throttleKey(string $username, string $ip = ''): string
    {
        $cleanUser = strtolower(trim($username));
        $cleanIp = $ip !== '' ? trim($ip) : (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        return hash('sha256', $cleanIp . '|' . $cleanUser);
    }

    public static function isLoginThrottled(string $key, ?int $now = null): bool
    {
        return self::throttleRetryAfter($key, $now) > 0;
    }

    public static function throttleRetryAfter(string $key, ?int $now = null): int
    {
        $ts = $now ?? time();

        $fileRetry = 0;
        self::withThrottleStore(static function (array &$store) use ($key, $ts, &$fileRetry): bool {
            $dirty = self::pruneThrottleStore($store, $ts);
            $entry = $store[$key] ?? null;
            if (is_array($entry)) {
                $lockedUntil = (int) ($entry['locked_until'] ?? 0);
                if ($lockedUntil > $ts) {
                    $fileRetry = $lockedUntil - $ts;
                }
            }
            return $dirty;
        });

        $sessionRetry = 0;
        $sessionEntry = $_SESSION[self::THROTTLE_SESSION_KEY][$key] ?? null;
        if (is_array($sessionEntry)) {
            $lockedUntil = (int) ($sessionEntry['locked_until'] ?? 0);
            if ($lockedUntil <= $ts) {
                if ($lockedUntil > 0) {
                    unset($_SESSION[self::THROTTLE_SESSION_KEY][$key]);
                }
            } else {
                $sessionRetry = $lockedUntil - $ts;
            }
        }

        return max($fileRetry, $sessionRetry);
    }

    public static function recordLoginFailure(string $key, ?int $now = null): int
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        $ts = $now ?? time();

        $updatedEntry = ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];
        $fileOk = self::withThrottleStore(static function (array &$store) use ($key, $ts, &$updatedEntry): bool {
            self::pruneThrottleStore($store, $ts);
            $entry = $store[$key] ?? ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];

            // Reset sliding window after lockout or window expiration
            if ((int) ($entry['locked_until'] ?? 0) > 0 && (int) $entry['locked_until'] <= $ts) {
                $entry = ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];
            } elseif (($ts - (int) ($entry['first_at'] ?? $ts)) > self::LOGIN_LOCKOUT_SECONDS) {
                $entry = ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];
            }

            $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
            if ($entry['count'] >= self::MAX_LOGIN_ATTEMPTS) {
                $entry['locked_until'] = $ts + self::LOGIN_LOCKOUT_SECONDS;
            }

            $store[$key] = $entry;
            $updatedEntry = $entry;
            return true;
        });

        // Fallback to session calculation only if the temp store cannot be opened
        if (!$fileOk) {
            $entry = $_SESSION[self::THROTTLE_SESSION_KEY][$key] ?? ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];
            if ((int) ($entry['locked_until'] ?? 0) > 0 && (int) $entry['locked_until'] <= $ts) {
                $entry = ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];
            } elseif (($ts - (int) ($entry['first_at'] ?? $ts)) > self::LOGIN_LOCKOUT_SECONDS) {
                $entry = ['count' => 0, 'first_at' => $ts, 'locked_until' => 0];
            }
            $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
            if ($entry['count'] >= self::MAX_LOGIN_ATTEMPTS) {
                $entry['locked_until'] = $ts + self::LOGIN_LOCKOUT_SECONDS;
            }
            $updatedEntry = $entry;
        }

        $_SESSION[self::THROTTLE_SESSION_KEY][$key] = $updatedEntry;
        return (int) $updatedEntry['count'];
    }

    public static function clearLoginFailures(string $key): void
    {
        if (isset($_SESSION[self::THROTTLE_SESSION_KEY][$key])) {
            unset($_SESSION[self::THROTTLE_SESSION_KEY][$key]);
        }

        $ts = time();
        self::withThrottleStore(static function (array &$store) use ($key, $ts): bool {
            $dirty = self::pruneThrottleStore($store, $ts);
            if (array_key_exists($key, $store)) {
                unset($store[$key]);
                return true;
            }
            return $dirty;
        });
    }

    /**
     * Atomically read/modify/write the locked server-side throttle JSON store (mode 0600).
     *
     * @param callable(array<string, array<string, int>>): bool $callback Returns true to persist changes.
     */
    private static function withThrottleStore(callable $callback): bool
    {
        $path = self::throttleStorePath();
        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return false;
        }
        @chmod($path, 0600);

        try {
            if (!flock($fp, LOCK_EX)) {
                return false;
            }

            rewind($fp);
            $raw = stream_get_contents($fp);
            $decoded = ($raw !== false && trim($raw) !== '') ? json_decode($raw, true) : [];
            $store = is_array($decoded) ? $decoded : [];

            $shouldWrite = (bool) $callback($store);
            if ($shouldWrite) {
                $encoded = json_encode($store, JSON_UNESCAPED_SLASHES);
                if ($encoded !== false) {
                    ftruncate($fp, 0);
                    rewind($fp);
                    fwrite($fp, $encoded);
                    fflush($fp);
                }
            }
            return true;
        } finally {
            @flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * @param array<string, mixed> $store
     */
    private static function pruneThrottleStore(array &$store, int $ts): bool
    {
        $dirty = false;
        foreach ($store as $k => $entry) {
            if (!is_array($entry)) {
                unset($store[$k]);
                $dirty = true;
                continue;
            }
            $lockedUntil = (int) ($entry['locked_until'] ?? 0);
            $firstAt = (int) ($entry['first_at'] ?? 0);
            if (
                ($lockedUntil > 0 && $lockedUntil <= $ts)
                || ($lockedUntil <= 0 && ($ts - $firstAt) > self::LOGIN_LOCKOUT_SECONDS)
            ) {
                unset($store[$k]);
                $dirty = true;
            }
        }
        return $dirty;
    }
}
