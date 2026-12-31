<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $hostEnv = getenv('DB_HOST');
        $portEnv = getenv('DB_PORT');
        $nameEnv = getenv('DB_NAME');
        $userEnv = getenv('DB_USER');
        $passEnv = getenv('DB_PASS');

        $host = ($hostEnv !== false && $hostEnv !== '') ? $hostEnv : 'localhost';
        $port = ($portEnv !== false && $portEnv !== '') ? $portEnv : '3306';
        $name = ($nameEnv !== false && $nameEnv !== '') ? $nameEnv : 'db_sarsip';
        // Production: always set DB_USER & DB_PASS via environment to a least-privilege non-root MySQL user.
        $user = ($userEnv !== false && $userEnv !== '') ? $userEnv : 'root';
        $pass = ($passEnv !== false) ? $passEnv : '';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        // Enforce WITA (+08:00) session timezone to match Asia/Makassar
        $pdo->exec("SET time_zone = '+08:00'");
        // Enforce identical strict SQL mode across MySQL (local) and MariaDB (production)
        $pdo->exec("SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

        self::$pdo = $pdo;
        return self::$pdo;
    }

    public static function resetConnection(): void
    {
        self::$pdo = null;
    }
}
