<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public function landing(): void
    {
        $this->renderLanding(false, '');
    }

    private static function defaultHomeUrl(): string
    {
        $user = AuthHelper::user();
        if (is_array($user) && class_exists('PermissionService') && PermissionService::hasCustomPermissions($user)) {
            if (PermissionService::can($user, 'arsip', 'view') && !in_array((string) ($user['role'] ?? ''), ['keuangan', 'pengadaan'], true)) {
                return AppUrlHelper::url('?page=dashboard');
            }
            if (PermissionService::can($user, 'keuangan', 'view')) {
                return AppUrlHelper::url('?page=keuangan_dashboard');
            }
            if (PermissionService::can($user, 'pengadaan', 'view')) {
                return AppUrlHelper::url('?page=pengadaan_dashboard');
            }
            if (PermissionService::can($user, 'kepegawaian', 'view')) {
                return AppUrlHelper::url('?page=riwayat_cuti');
            }
            if (PermissionService::can($user, 'arsip', 'view')) {
                return AppUrlHelper::url('?page=data_dokumen');
            }
            if (PermissionService::can($user, 'sistem', 'view')) {
                return AppUrlHelper::url('?page=sistem');
            }
            return AppUrlHelper::url('?page=dashboard');
        }
        $page = match (AuthHelper::role()) {
            'keuangan' => '?page=keuangan_dashboard',
            'pengadaan' => '?page=pengadaan_dashboard',
            default => '?page=dashboard',
        };
        return AppUrlHelper::url($page);
    }

    public function loginPage(): void
    {
        if (AuthHelper::isLoggedIn()) {
            $this->redirect(self::defaultHomeUrl());
        }
        $this->renderLanding(true, '');
    }

    private function renderLanding(bool $autoOpenLogin, string $loginError): void
    {
        if (AuthHelper::isLoggedIn()) {
            $this->redirect(self::defaultHomeUrl());
        }

        if (($_GET['pesan'] ?? '') === 'logout') {
            $this->flash('success', 'Anda telah keluar dari sistem.', 'Logout Berhasil');
        }

        $settingModel = new AppSettingModel();
        $settings = $settingModel->get();

        $portalInfo = [];
        try {
            if (!class_exists('PortalInfoService')) {
                $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
                require_once $root . '/services/PortalInfoService.php';
            }
            $portalInfo = PortalInfoService::build(Database::pdo());
        } catch (Throwable $e) {
            error_log('[AuthController::renderLanding] ' . $e->getMessage());
            $portalInfo = [];
        }

        $hasLogo = self::resolveAssetLogoExists($settings);

        $this->render('auth/landing', [
            'pageTitle' => 'Portal Informasi — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'settings' => $settings,
            'hasLogo' => $hasLogo,
            'portalInfo' => $portalInfo,
            'autoOpenLogin' => $autoOpenLogin,
            'loginError' => $loginError,
            'extraScripts' => ['js/portal_landing.js'],
        ], 'auth');
    }

    /**
     * Pure/testable login attempt handler enforcing 5-failure throttling & MD5 auto-rehash.
     *
     * @return array{status: int, user: ?array<string, mixed>, message: string}
     */
    public function attemptLogin(string $username, string $password, string $ip = ''): array
    {
        $cleanUser = trim($username);
        if ($cleanUser === '' || $password === '') {
            return [
                'status' => 400,
                'user' => null,
                'message' => 'Username dan password wajib diisi.',
            ];
        }

        $throttleKey = AuthHelper::throttleKey($cleanUser, $ip);
        if (AuthHelper::isLoginThrottled($throttleKey)) {
            $retryAfter = AuthHelper::throttleRetryAfter($throttleKey);
            $minutes = max(1, (int) ceil($retryAfter / 60));
            return [
                'status' => 429,
                'user' => null,
                'message' => "Terlalu banyak percobaan login gagal. Akun dikunci sementara, silakan tunggu sekitar {$minutes} menit.",
            ];
        }

        $userModel = new UserModel();
        $user = $userModel->verifyAndRehash($cleanUser, $password);

        if ($user === null) {
            $attempts = AuthHelper::recordLoginFailure($throttleKey);
            if ($attempts >= AuthHelper::MAX_LOGIN_ATTEMPTS) {
                $retryAfter = AuthHelper::throttleRetryAfter($throttleKey);
                $minutes = max(1, (int) ceil($retryAfter / 60));
                return [
                    'status' => 429,
                    'user' => null,
                    'message' => "Terlalu banyak percobaan login gagal ({$attempts}x). Silakan tunggu sekitar {$minutes} menit sebelum mencoba lagi.",
                ];
            }
            $sisa = AuthHelper::MAX_LOGIN_ATTEMPTS - $attempts;
            return [
                'status' => 401,
                'user' => null,
                'message' => "Username atau password salah. Sisa percobaan sebelum jeda sementara: {$sisa}.",
            ];
        }

        AuthHelper::clearLoginFailures($throttleKey);
        return [
            'status' => 200,
            'user' => $user,
            'message' => 'Login berhasil.',
        ];
    }

    public function loginPost(): void
    {
        $username = (string) ($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $isAjax = (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        $result = $this->attemptLogin($username, $password, $ip);

        if ($result['status'] === 200 && is_array($result['user'])) {
            AuthHelper::login($result['user']);
            $nama = (string) ($result['user']['nama_lengkap'] ?: $result['user']['username']);
            $this->flash('success', "Selamat datang kembali, {$nama}.", 'Login Berhasil');

            if ($isAjax) {
                $this->json([
                    'ok' => true,
                    'redirect' => self::defaultHomeUrl(),
                    'message' => $result['message'],
                ], 200);
            }
            $this->redirect(self::defaultHomeUrl());
        }

        if ($isAjax) {
            $this->json([
                'ok' => false,
                'message' => $result['message'],
            ], $result['status']);
        }

        if ($result['status'] === 429) {
            http_response_code(429);
            $this->renderLanding(true, $result['message']);
            return;
        }

        $this->flash('error', $result['message'], 'Login Gagal');
        $this->redirect(AppUrlHelper::url('?page=login'));
    }

    public function logout(): void
    {
        AuthHelper::logout();
        $this->redirect(AppUrlHelper::url('?page=landing&pesan=logout'));
    }

    /**
     * @param array<string, mixed> $settings
     */
    private static function resolveAssetLogoExists(array $settings): bool
    {
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        foreach (['logo', 'logo_path'] as $field) {
            $candidate = trim((string) ($settings[$field] ?? ''));
            if ($candidate !== '' && basename($candidate) === $candidate && is_file($root . '/assets/' . $candidate)) {
                return true;
            }
        }
        return false;
    }
}
