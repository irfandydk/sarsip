<?php
declare(strict_types=1);

final class Router
{
    /**
     * Resolve incoming query & HTTP method strictly against the route whitelist.
     * Pure & testable (no include, no side effects, no exit).
     *
     * @param array<string, array<string, array<string, mixed>>> $routes
     * @param array<string, mixed> $get
     * @return array{status: int, channel: string, key: string, route: ?array, allowedMethods: array<int, string>, reason: string}
     */
    public static function resolve(array $routes, array $get, string $method = 'GET'): array
    {
        $httpMethod = strtoupper(trim($method));

        if (array_key_exists('api', $get) && $get['api'] !== '') {
            $channel = 'api';
            $key = is_string($get['api']) ? $get['api'] : '';
        } elseif (array_key_exists('action', $get) && $get['action'] !== '') {
            $channel = 'action';
            $key = is_string($get['action']) ? $get['action'] : '';
        } else {
            $channel = 'page';
            if (array_key_exists('page', $get) && !is_string($get['page'])) {
                $key = '';
            } else {
                $rawPage = $get['page'] ?? 'landing';
                $key = ($rawPage !== '') ? $rawPage : 'landing';
            }
        }

        // Strict whitelist key format: prevents LFI, null bytes, dots, slashes, etc.
        if (preg_match('/^[a-z][a-z0-9_]*$/', $key) !== 1) {
            return [
                'status' => 404,
                'channel' => $channel,
                'key' => $key,
                'route' => null,
                'allowedMethods' => [],
                'reason' => 'Invalid route key',
            ];
        }

        $channelRoutes = $routes[$channel] ?? null;
        if (!is_array($channelRoutes) || !array_key_exists($key, $channelRoutes)) {
            return [
                'status' => 404,
                'channel' => $channel,
                'key' => $key,
                'route' => null,
                'allowedMethods' => [],
                'reason' => 'Route not registered',
            ];
        }

        $route = $channelRoutes[$key];
        $rawAllowed = $route['method'] ?? ['GET'];
        $allowedMethods = array_map(
            static fn (mixed $m): string => strtoupper(trim((string) $m)),
            is_array($rawAllowed) ? $rawAllowed : [$rawAllowed]
        );
        if (in_array('GET', $allowedMethods, true) && !in_array('HEAD', $allowedMethods, true)) {
            $allowedMethods[] = 'HEAD';
        }

        if (!in_array($httpMethod, $allowedMethods, true)) {
            return [
                'status' => 405,
                'channel' => $channel,
                'key' => $key,
                'route' => $route,
                'allowedMethods' => $allowedMethods,
                'reason' => 'Method not allowed',
            ];
        }

        return [
            'status' => 200,
            'channel' => $channel,
            'key' => $key,
            'route' => $route,
            'allowedMethods' => $allowedMethods,
            'reason' => 'OK',
        ];
    }

    /**
     * Dispatch the current HTTP request using config/routes.php.
     *
     * @param array<string, array<string, array<string, mixed>>>|null $routes
     */
    public static function dispatch(?array $routes = null): void
    {
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        if (!class_exists('YearContextHelper') && is_file($root . '/helpers/YearContextHelper.php')) {
            require_once $root . '/helpers/YearContextHelper.php';
        }
        if ($routes === null) {
            $routesFile = $root . '/config/routes.php';
            $routes = is_file($routesFile) ? require $routesFile : [];
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $resolved = self::resolve($routes, $_GET, $method);
        $channel = $resolved['channel'];
        $isApi = ($channel === 'api');

        if ($resolved['status'] === 404) {
            self::renderError(404, 'Halaman Tidak Ditemukan', 'Rute yang Anda minta tidak tersedia atau belum diaktifkan.', $isApi);
            return;
        }

        if ($resolved['status'] === 405) {
            if (!empty($resolved['allowedMethods'])) {
                header('Allow: ' . implode(', ', $resolved['allowedMethods']));
            }
            self::renderError(405, 'Metode Tidak Diizinkan', 'Metode HTTP yang digunakan tidak didukung oleh rute ini.', $isApi);
            return;
        }

        $route = $resolved['route'];
        if (!is_array($route)) {
            self::renderError(404, 'Halaman Tidak Ditemukan', 'Rute tidak valid.', $isApi);
            return;
        }

        // Enforce CSRF on non-GET requests (defaults to true unless explicitly false)
        $requiresCsrf = array_key_exists('csrf', $route)
            ? (bool) $route['csrf']
            : ($method !== 'GET' && $method !== 'HEAD');

        if ($requiresCsrf && $method !== 'GET' && $method !== 'HEAD') {
            CsrfHelper::requireValid($isApi);
        }

        // Enforce RBAC roles & granular per-module permissions when configured
        if (isset($route['roles']) && is_array($route['roles'])) {
            AuthHelper::requireLogin($isApi);
            if (!class_exists('PermissionService')) {
                $permSvc = $root . '/services/PermissionService.php';
                if (is_file($permSvc)) {
                    require_once $permSvc;
                }
            }
            $user = AuthHelper::user();
            $isCustom = PermissionService::hasCustomPermissions($user);
            $classified = PermissionService::classifyRoute($channel, $resolved['key'], $_GET, $_POST);
            $permAllowed = PermissionService::canAccessClassified($user, $classified);

            if ($isCustom) {
                if (!$permAllowed) {
                    AuthHelper::setCurrentRouteContext($classified['module'], $classified['perm'], false, true, $route['roles']);
                    $msg = match ($classified['perm']) {
                        'edit' => 'Akun Anda hanya memiliki akses Lihat Saja (read-only) untuk modul ini.',
                        'delete' => 'Akun Anda tidak memiliki izin hapus pada modul ini.',
                        default => 'Akun Anda tidak memiliki izin untuk mengakses modul atau fitur ini.',
                    };
                    self::renderError(403, 'Akses Ditolak', $msg, $isApi);
                    return;
                }
                AuthHelper::setCurrentRouteContext($classified['module'], $classified['perm'], true, true, $route['roles']);
            } else {
                AuthHelper::setCurrentRouteContext($classified['module'], $classified['perm'], $permAllowed, false, $route['roles']);
                AuthHelper::requireRoles($route['roles'], $isApi);
            }
        } else {
            AuthHelper::setCurrentRouteContext('public', 'view', true, false);
        }

        $controllerClass = (string) ($route['controller'] ?? '');
        $actionMethod = (string) ($route['action'] ?? '');

        if (
            preg_match('/^[A-Z][a-zA-Z0-9]*Controller$/', $controllerClass) !== 1
            || preg_match('/^[a-z][a-zA-Z0-9]*$/', $actionMethod) !== 1
        ) {
            self::renderError(500, 'Konfigurasi Rute Tidak Valid', 'Target controller atau method tidak valid.', $isApi);
            return;
        }

        $controllerFile = $root . '/controllers/' . $controllerClass . '.php';
        if (!is_file($controllerFile)) {
            self::renderError(404, 'Halaman Tidak Ditemukan', 'Modul controller belum tersedia.', $isApi);
            return;
        }

        require_once $controllerFile;

        if (!class_exists($controllerClass)) {
            self::renderError(500, 'Kesalahan Internal', 'Kelas controller tidak ditemukan.', $isApi);
            return;
        }

        $instance = new $controllerClass();
        if (!method_exists($instance, $actionMethod)) {
            self::renderError(500, 'Kesalahan Internal', 'Aksi controller tidak ditemukan.', $isApi);
            return;
        }
        $refMethod = new ReflectionMethod($instance, $actionMethod);
        if (!$refMethod->isPublic() || $refMethod->isConstructor() || $refMethod->isDestructor()) {
            self::renderError(500, 'Kesalahan Internal', 'Aksi controller tidak dapat diakses.', $isApi);
            return;
        }

        $instance->{$actionMethod}();
    }

    public static function renderError(int $status, string $title, string $message, bool $isJson = false): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }

        if ($isJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'ok' => false,
                'status' => $status,
                'error' => $title,
                'message' => $message,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $safeTitle = SecurityHelper::e($title);
        $safeMessage = SecurityHelper::e($message);
        $homeUrl = SecurityHelper::e(AppUrlHelper::url('?page=landing'));
        $cssUrl = SecurityHelper::e(AppUrlHelper::asset('css/tailwind.css'));

        echo "<!DOCTYPE html>\n<html lang=\"id\">\n<head>\n"
            . "<meta charset=\"UTF-8\">\n"
            . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n"
            . "<title>{$status} — {$safeTitle}</title>\n"
            . "<link rel=\"stylesheet\" href=\"{$cssUrl}\">\n"
            . "</head>\n"
            . "<body class=\"flex min-h-screen items-center justify-center bg-slate-50 px-4 text-slate-800 dark:bg-slate-950 dark:text-slate-100\">\n"
            . "<div class=\"w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-card dark:border-slate-800 dark:bg-slate-900\">\n"
            . "<div class=\"mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-100 font-mono text-xl font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300\">{$status}</div>\n"
            . "<h1 class=\"text-xl font-bold text-slate-900 dark:text-white\">{$safeTitle}</h1>\n"
            . "<p class=\"mt-2 text-sm text-slate-600 dark:text-slate-400\">{$safeMessage}</p>\n"
            . "<div class=\"mt-6 flex justify-center gap-3\">\n"
            . "<a href=\"{$homeUrl}\" class=\"inline-flex items-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700\">Kembali ke Beranda</a>\n"
            . "</div>\n</div>\n</body>\n</html>";
        exit;
    }
}
