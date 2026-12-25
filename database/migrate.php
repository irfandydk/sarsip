<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

if (!defined('SARSIP_ROOT')) {
    define('SARSIP_ROOT', dirname(__DIR__));
}

require_once SARSIP_ROOT . '/config/app.php';
require_once SARSIP_ROOT . '/config/database.php';

$pdo = Database::pdo();

$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(100) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$appliedSet = array_fill_keys($applied, true);

$migrationsDir = __DIR__ . '/migrations';
$files = glob($migrationsDir . '/*.php');
if ($files === false) {
    fwrite(STDERR, "Failed to scan migrations directory: {$migrationsDir}\n");
    exit(1);
}
sort($files, SORT_NATURAL);

$pending = [];
foreach ($files as $file) {
    $version = basename($file, '.php');
    if (!isset($appliedSet[$version])) {
        $pending[] = [$version, $file];
    }
}

if ($pending === []) {
    echo "0 migrations pending.\n";
    exit(0);
}

$recordStmt = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (?)');

foreach ($pending as [$version, $file]) {
    echo "Running migration: {$version}\n";
    $runner = require $file;
    if (!is_callable($runner)) {
        fwrite(STDERR, "Migration {$version} must return a callable(PDO \$pdo): void\n");
        exit(1);
    }

    try {
        $runner($pdo);
        $recordStmt->execute([$version]);
        echo "Applied: {$version}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "Migration {$version} failed: {$e->getMessage()}\n");
        exit(1);
    }
}

echo count($pending) . " migration(s) applied.\n";
