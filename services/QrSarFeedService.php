<?php
declare(strict_types=1);

/**
 * Read-only, strictly non-PII summary feed from the companion QR-SAR database.
 * NEVER selects pelapor names/phones, victim names, chronologies, or WhatsApp texts.
 * Gracefully degrades to connected=false when the database is unreachable or lacks SELECT grant.
 */
final class QrSarFeedService
{
    /**
     * @return array{
     *   connected: bool,
     *   active_count: int,
     *   active_ops: array<int, array<string, mixed>>,
     *   stats: array{total: int, active: int, closed: int, korban_selamat: int, korban_dp: int, korban_md: int},
     *   by_jenis: array<int, array{jenis: string, count: int}>,
     *   updated_at_wita: string
     * }
     */
    public static function fetchActiveSummary(?PDO $fallbackPdo = null, ?string $overrideDbName = null): array
    {
        $tz = new DateTimeZone('Asia/Makassar');
        $now = new DateTimeImmutable('now', $tz);
        $empty = [
            'connected' => false,
            'active_count' => 0,
            'active_ops' => [],
            'stats' => [
                'total' => 0,
                'active' => 0,
                'closed' => 0,
                'korban_selamat' => 0,
                'korban_dp' => 0,
                'korban_md' => 0,
            ],
            'by_jenis' => [],
            'updated_at_wita' => $now->format('Y-m-d H:i:s'),
        ];

        $rawDbName = $overrideDbName !== null ? $overrideDbName : self::env('QRSAR_DB_NAME', 'qrsar');
        $dbName = trim($rawDbName);
        if (preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbName) !== 1) {
            return $empty;
        }

        try {
            $pdo = self::resolveConnection($fallbackPdo, $dbName);
            if (!$pdo instanceof PDO) {
                return $empty;
            }

            $tblOp = "`{$dbName}`.`Operasi`";
            $tblKor = "`{$dbName}`.`Korban`";

            // 1. Active operations (OPEN & not closed) — strict non-PII columns only
            $activeSql = "SELECT
                    o.id_operasi,
                    o.nama_operasi,
                    o.jenis_kejadian,
                    o.lokasi_kejadian,
                    o.waktu_kejadian,
                    o.waktu_berangkat,
                    o.jumlah_pob,
                    COALESCE(k.total_korban, 0) AS total_korban,
                    COALESCE(k.korban_s, 0) AS korban_s,
                    COALESCE(k.korban_md, 0) AS korban_md,
                    COALESCE(k.korban_dp, 0) AS korban_dp,
                    COALESCE(k.korban_h, 0) AS korban_h
                FROM {$tblOp} o
                LEFT JOIN (
                    SELECT id_operasi,
                           COUNT(*) AS total_korban,
                           SUM(status_korban = 'S') AS korban_s,
                           SUM(status_korban = 'MD') AS korban_md,
                           SUM(status_korban = 'DP') AS korban_dp,
                           SUM(status_korban = 'H') AS korban_h
                    FROM {$tblKor}
                    GROUP BY id_operasi
                ) k ON k.id_operasi = o.id_operasi
                WHERE o.status = 'OPEN' AND o.waktu_selesai IS NULL
                ORDER BY o.id_operasi DESC
                LIMIT 4";

            $activeRows = $pdo->query($activeSql)->fetchAll(PDO::FETCH_ASSOC);
            $activeOps = [];
            foreach ($activeRows as $row) {
                $refDt = self::parseWitaDateTime((string) ($row['waktu_berangkat'] ?: ($row['waktu_kejadian'] ?? '')), $tz);
                $hariKe = 1;
                if ($refDt !== null) {
                    $dStart = $refDt->setTime(0, 0, 0);
                    $dNow = $now->setTime(0, 0, 0);
                    $diffDays = (int) $dStart->diff($dNow)->format('%r%a');
                    $hariKe = max(1, $diffDays + 1);
                }

                $lokasi = trim((string) ($row['lokasi_kejadian'] ?? ''));
                $lokasi = $lokasi !== '' ? self::truncate($lokasi, 90) : 'Lokasi dalam pemantauan';

                $activeOps[] = [
                    'id_operasi' => (int) ($row['id_operasi'] ?? 0),
                    'nama_operasi' => self::truncate(trim((string) ($row['nama_operasi'] ?? 'Operasi SAR')), 120),
                    'jenis_kejadian' => trim((string) ($row['jenis_kejadian'] ?? '')) ?: 'Operasi SAR',
                    'lokasi_kejadian' => $lokasi,
                    'waktu_kejadian' => (string) ($row['waktu_kejadian'] ?? ''),
                    'hari_ke' => $hariKe,
                    'jumlah_pob' => (int) ($row['jumlah_pob'] ?? 0),
                    'total_korban' => (int) ($row['total_korban'] ?? 0),
                    'korban_s' => (int) ($row['korban_s'] ?? 0),
                    'korban_dp' => (int) ($row['korban_dp'] ?? 0) + (int) ($row['korban_h'] ?? 0),
                    'korban_md' => (int) ($row['korban_md'] ?? 0),
                ];
            }

            // 2. Aggregate totals across all operations
            $statRow = $pdo->query(
                "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'OPEN' AND waktu_selesai IS NULL THEN 1 ELSE 0 END) AS active,
                    SUM(CASE WHEN status = 'CLOSED' OR waktu_selesai IS NOT NULL THEN 1 ELSE 0 END) AS closed
                 FROM {$tblOp}"
            )->fetch(PDO::FETCH_ASSOC) ?: [];

            $korRow = $pdo->query(
                "SELECT
                    SUM(CASE WHEN status_korban = 'S' THEN 1 ELSE 0 END) AS s,
                    SUM(CASE WHEN status_korban IN ('DP', 'H') THEN 1 ELSE 0 END) AS dp,
                    SUM(CASE WHEN status_korban = 'MD' THEN 1 ELSE 0 END) AS md
                 FROM {$tblKor}"
            )->fetch(PDO::FETCH_ASSOC) ?: [];

            $jenisRows = $pdo->query(
                "SELECT COALESCE(NULLIF(TRIM(jenis_kejadian), ''), 'Lainnya') AS jenis, COUNT(*) AS cnt
                 FROM {$tblOp}
                 GROUP BY jenis
                 ORDER BY cnt DESC, jenis ASC
                 LIMIT 4"
            )->fetchAll(PDO::FETCH_ASSOC);

            $byJenis = [];
            foreach ($jenisRows as $jr) {
                $byJenis[] = [
                    'jenis' => (string) ($jr['jenis'] ?? 'Lainnya'),
                    'count' => (int) ($jr['cnt'] ?? 0),
                ];
            }

            $activeTotal = (int) ($statRow['active'] ?? count($activeOps));

            return [
                'connected' => true,
                'active_count' => $activeTotal,
                'active_ops' => $activeOps,
                'stats' => [
                    'total' => (int) ($statRow['total'] ?? 0),
                    'active' => $activeTotal,
                    'closed' => (int) ($statRow['closed'] ?? 0),
                    'korban_selamat' => (int) ($korRow['s'] ?? 0),
                    'korban_dp' => (int) ($korRow['dp'] ?? 0),
                    'korban_md' => (int) ($korRow['md'] ?? 0),
                ],
                'by_jenis' => $byJenis,
                'updated_at_wita' => $now->format('Y-m-d H:i:s'),
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    private static function resolveConnection(?PDO $fallbackPdo, string $dbName): ?PDO
    {
        $user = self::env('QRSAR_DB_USER', '');
        if ($user !== '') {
            $host = self::env('QRSAR_DB_HOST', self::env('DB_HOST', '127.0.0.1'));
            $port = self::env('QRSAR_DB_PORT', self::env('DB_PORT', '3306'));
            $pass = self::env('QRSAR_DB_PASS', '');
            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 2,
            ]);
            $pdo->exec("SET time_zone = '+08:00'");
            return $pdo;
        }

        return $fallbackPdo;
    }

    private static function env(string $key, string $default): string
    {
        $val = getenv($key);
        if ($val === false || $val === '') {
            return $default;
        }
        return (string) $val;
    }

    private static function parseWitaDateTime(string $raw, DateTimeZone $tz): ?DateTimeImmutable
    {
        $clean = trim($raw);
        if ($clean === '' || str_starts_with($clean, '0000-00-00')) {
            return null;
        }
        try {
            return new DateTimeImmutable($clean, $tz);
        } catch (Throwable) {
            return null;
        }
    }

    private static function truncate(string $text, int $max): string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
        if (mb_strlen($clean, 'UTF-8') <= $max) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, max(1, $max - 1), 'UTF-8')) . '…';
    }
}
