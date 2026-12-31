<?php
declare(strict_types=1);

/**
 * Local development router for PHP built-in web server:
 *   php -S localhost:8081 -t /path/to/sarsip /path/to/sarsip/router.php
 *
 * Mirrors nginx.conf.sample access rules so uploads/, tests/, dotfiles,
 * internal directories, and config files return 403 locally too.
 */
$root = realpath(__DIR__);
if ($root === false) {
    http_response_code(500);
    exit('Server misconfiguration');
}

$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$urlPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?? '/');
$decodedPath = rawurldecode($urlPath);
$normalized = str_replace('\\', '/', $decodedPath);

if (str_contains($normalized, "\0") || str_contains($normalized, '..')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// Allow subfolder prefix (/sarsip/...) transparently if requested via subpath
$relPath = $normalized;
if (str_starts_with($relPath, '/sarsip/')) {
    $relPath = substr($relPath, 7);
} elseif ($relPath === '/sarsip') {
    $relPath = '/';
}

// 1. Block dotfiles anywhere in path (.git, .env, .htaccess, .DS_Store, .superpowers, etc.)
if (preg_match('#(?:^|/)\.#', $relPath) === 1) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// 2. Block direct access to uploads/ and internal application directories
$blockedDirs = 'uploads|config|core|helpers|models|services|controllers|views|database|docs|vendor|node_modules|tests|scripts|libs|logic|components|tmp|graphify-out';
if (preg_match('#^/(?:' . $blockedDirs . ')(?:/|$)#i', $relPath) === 1) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// 3. Block config, build, sample, and router files
if (preg_match('#^/(?:composer\.(?:json|lock)|package(?:-lock)?\.json|tailwind\.config\.js|nginx\.conf\.sample|router\.php|cookies\.txt|server_log\.txt|qrsar-server\.(?:log|pid))$#i', $relPath) === 1) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// 3b. Block sensitive extensions (matches production Nginx rules)
if (preg_match('#\.(?:sql|md|env|bak|log|sh|yml|yaml)$#i', $relPath) === 1) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// 4. Block direct execution of any PHP file other than front controller /index.php
if (preg_match('#\.php$#i', $relPath) === 1 && $relPath !== '/index.php') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// 4b. Return 204 for /favicon.ico so browsers never trigger a 302 -> dashboard redirect
if ($relPath === '/favicon.ico') {
    http_response_code(204);
    header('Cache-Control: public, max-age=86400');
    exit;
}

// 5. Serve static files strictly under /assets/ (never PHP)
if (str_starts_with($relPath, '/assets/')) {
    $candidate = realpath($root . $relPath);
    $assetsBase = realpath($root . '/assets');
    if (
        $candidate !== false
        && $assetsBase !== false
        && str_starts_with($candidate, rtrim($assetsBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        && is_file($candidate)
        && strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) !== 'php'
    ) {
        return false;
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not Found');
}

// 6. Route everything else through the front controller
require $root . '/index.php';
