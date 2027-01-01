<?php
declare(strict_types=1);

if (!defined('SARSIP_ROOT')) {
    define('SARSIP_ROOT', __DIR__);
}

if (is_file(SARSIP_ROOT . '/vendor/autoload.php')) {
    require_once SARSIP_ROOT . '/vendor/autoload.php';
}

require_once SARSIP_ROOT . '/config/app.php';
require_once SARSIP_ROOT . '/config/database.php';
require_once SARSIP_ROOT . '/core/Model.php';
require_once SARSIP_ROOT . '/core/Controller.php';
require_once SARSIP_ROOT . '/core/Router.php';
require_once SARSIP_ROOT . '/helpers/SecurityHelper.php';
require_once SARSIP_ROOT . '/helpers/AppUrlHelper.php';
require_once SARSIP_ROOT . '/helpers/DateHelper.php';
require_once SARSIP_ROOT . '/helpers/TerbilangHelper.php';
require_once SARSIP_ROOT . '/helpers/FlashHelper.php';
require_once SARSIP_ROOT . '/helpers/UploadHelper.php';
require_once SARSIP_ROOT . '/helpers/CsrfHelper.php';
require_once SARSIP_ROOT . '/helpers/AuthHelper.php';
require_once SARSIP_ROOT . '/helpers/YearContextHelper.php';

spl_autoload_register(static function (string $class): void {
    if (preg_match('/^[A-Z][a-zA-Z0-9]*$/', $class) !== 1) {
        return;
    }

    if (str_ends_with($class, 'Model')) {
        $file = SARSIP_ROOT . '/models/' . $class . '.php';
    } elseif (str_ends_with($class, 'Service')) {
        $file = SARSIP_ROOT . '/services/' . $class . '.php';
    } elseif (str_ends_with($class, 'Controller')) {
        $file = SARSIP_ROOT . '/controllers/' . $class . '.php';
    } elseif (str_ends_with($class, 'Helper')) {
        $file = SARSIP_ROOT . '/helpers/' . $class . '.php';
    } else {
        return;
    }

    if (is_file($file)) {
        require_once $file;
    }
});

// Enforce WITA (Asia/Makassar) timezone & HTTP security headers
date_default_timezone_set(APP_TIMEZONE);

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self' blob:; worker-src 'self' blob:; frame-src 'self' blob:; object-src 'self' blob:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

AuthHelper::startSecureSession();
Router::dispatch();
