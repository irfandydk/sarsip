<?php
declare(strict_types=1);

/**
 * Mengelola konteks Tahun Anggaran / Tahun Aktif global per sesi pengguna.
 * Nilai 0 berarti "Semua Tahun"; nilai 2000..2100 memfokuskan tampilan pada tahun berkenaan.
 */
final class YearContextHelper
{
    public const SESSION_KEY = 'active_year';

    public static function currentYearWita(): int
    {
        if (!class_exists('DateHelper')) {
            require_once __DIR__ . '/DateHelper.php';
        }
        return DateHelper::currentYearWita();
    }

    public static function activeYear(): int
    {
        if (isset($_SESSION) && is_array($_SESSION) && array_key_exists(self::SESSION_KEY, $_SESSION)) {
            $raw = $_SESSION[self::SESSION_KEY];
            if ($raw === 0 || $raw === '0' || $raw === 'all') {
                return 0;
            }
            $yi = (int) $raw;
            if ($yi >= 2000 && $yi <= 2100) {
                return $yi;
            }
        }
        return self::currentYearWita();
    }

    public static function setActiveYear(int $year): void
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        if ($year === 0) {
            $_SESSION[self::SESSION_KEY] = 0;
            return;
        }
        if ($year >= 2000 && $year <= 2100) {
            $_SESSION[self::SESSION_KEY] = $year;
        } else {
            $_SESSION[self::SESSION_KEY] = self::currentYearWita();
        }
    }

    /**
     * Resolve tahun efektif untuk controller/model:
     * prioritas query param eksplisit (?tahun=, ?tahun_berkas=, ?ta=), lalu session active_year.
     *
     * @param string|list<string>|null $paramNames
     * @param array<string, mixed>|null $get
     */
    public static function resolveYear(string|array|null $paramNames = 'tahun', ?array $get = null): int
    {
        $source = $get ?? $_GET;
        $names = is_array($paramNames)
            ? $paramNames
            : ($paramNames !== null && $paramNames !== '' ? [$paramNames] : ['tahun']);

        foreach ($names as $name) {
            if (!array_key_exists($name, $source)) {
                continue;
            }
            $raw = strtolower(trim((string) $source[$name]));
            if ($raw === '') {
                continue;
            }
            if ($raw === '0' || $raw === 'all' || $raw === 'semua') {
                return 0;
            }
            if (ctype_digit($raw)) {
                $yi = (int) $raw;
                if ($yi >= 2000 && $yi <= 2100) {
                    return $yi;
                }
            }
        }
        return self::activeYear();
    }

    /**
     * @return list<int>
     */
    public static function availableYears(?PDO $pdo = null): array
    {
        $now = self::currentYearWita();
        $years = [
            $now => true,
            ($now - 1) => true,
            ($now + 1) => true,
        ];

        $active = self::activeYear();
        if ($active >= 2000 && $active <= 2100) {
            $years[$active] = true;
        }

        if ($pdo === null && class_exists('Database')) {
            try {
                $pdo = Database::pdo();
            } catch (Throwable) {
                $pdo = null;
            }
        }

        if ($pdo instanceof PDO) {
            $queries = [
                'SELECT DISTINCT tahun_anggaran FROM master_dipa',
                'SELECT DISTINCT YEAR(tgl_berangkat) FROM sppd_perjalanan WHERE tgl_berangkat IS NOT NULL',
                'SELECT DISTINCT YEAR(tanggal_kontrak) FROM pengadaan_kontrak WHERE tanggal_kontrak IS NOT NULL',
                'SELECT DISTINCT YEAR(tanggal) FROM penomoran_surat WHERE tanggal IS NOT NULL',
                'SELECT DISTINCT YEAR(tgl_surat) FROM documents WHERE tgl_surat IS NOT NULL',
                'SELECT DISTINCT YEAR(tgl_mulai) FROM cuti_permohonan WHERE tgl_mulai IS NOT NULL',
                'SELECT DISTINCT YEAR(tanggal) FROM hari_libur WHERE tanggal IS NOT NULL',
                'SELECT DISTINCT tahun_anggaran FROM master_akun_mak WHERE tahun_anggaran IS NOT NULL',
                'SELECT DISTINCT tahun_anggaran FROM master_sbu WHERE tahun_anggaran IS NOT NULL',
            ];
            foreach ($queries as $sql) {
                try {
                    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($rows ?: [] as $y) {
                        $yi = (int) $y;
                        if ($yi >= 2000 && $yi <= 2100) {
                            $years[$yi] = true;
                        }
                    }
                } catch (Throwable) {
                    // Ignore missing tables/columns safely
                }
            }
        }

        $list = array_keys($years);
        rsort($list, SORT_NUMERIC);
        return $list;
    }

    public static function sanitizeReturnUrl(string $raw, string $fallback = '?page=dashboard'): string
    {
        $url = trim($raw);
        if ($url === '' || str_contains($url, "\r") || str_contains($url, "\n")) {
            return $fallback;
        }
        if (str_starts_with($url, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) === 1) {
            return $fallback;
        }
        if (str_starts_with($url, '?')) {
            return self::stripYearParams($url);
        }
        if (str_starts_with($url, '/')) {
            return self::stripYearParams($url);
        }
        if (str_starts_with($url, 'index.php')) {
            return self::stripYearParams($url);
        }
        return $fallback;
    }

    public static function stripYearParams(string $url): string
    {
        $qPos = strpos($url, '?');
        if ($qPos === false) {
            return $url;
        }
        $prefix = substr($url, 0, $qPos);
        $rest = substr($url, $qPos + 1);
        $hashPos = strpos($rest, '#');
        $hash = '';
        if ($hashPos !== false) {
            $hash = substr($rest, $hashPos);
            $rest = substr($rest, 0, $hashPos);
        }
        parse_str($rest, $params);
        unset($params['tahun'], $params['tahun_berkas'], $params['year'], $params['ta'], $params['tahun_anggaran']);
        $newQuery = http_build_query($params);
        return $prefix . ($newQuery !== '' ? '?' . $newQuery : '') . $hash;
    }
}
