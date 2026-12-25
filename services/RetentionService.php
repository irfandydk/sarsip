<?php
declare(strict_types=1);

final class RetentionService
{
    private const DURATION_MODIFIERS = [
        '1 Tahun' => '+1 year',
        '2 Tahun' => '+2 years',
        '3 Tahun' => '+3 years',
        '5 Tahun' => '+5 years',
        '10 Tahun' => '+10 years',
    ];

    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
    }

    /**
     * Standard retention duration choices for UI selects.
     *
     * @return string[]
     */
    public static function options(): array
    {
        return [
            '1 Tahun',
            '2 Tahun',
            '3 Tahun',
            '5 Tahun',
            '10 Tahun',
            'Permanen',
        ];
    }

    /**
     * Current calendar date (YYYY-MM-DD) in APP_TIMEZONE (Asia/Makassar / WITA).
     */
    public static function todayWita(): string
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (new DateTimeImmutable('now', $tz))->format('Y-m-d');
    }

    /**
     * Validate a strict YYYY-MM-DD date string.
     */
    public static function isValidDate(string $value): bool
    {
        $trimmed = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $dt === false
            || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
        ) {
            return false;
        }
        return $dt->format('Y-m-d') === $trimmed;
    }

    /**
     * Resolve a retention option ('1 Tahun', '2 Tahun', '3 Tahun', '5 Tahun', '10 Tahun',
     * 'Permanen', or custom 'YYYY-MM-DD') into a nullable YYYY-MM-DD date.
     */
    public static function computeRetentionDate(string $opsi, ?string $baseDate = null): ?string
    {
        $clean = trim($opsi);
        if ($clean === '') {
            throw new InvalidArgumentException('Pilihan masa retensi wajib diisi.');
        }

        if (strcasecmp($clean, 'Permanen') === 0) {
            return null;
        }

        foreach (self::DURATION_MODIFIERS as $label => $modifier) {
            if (strcasecmp($clean, $label) === 0) {
                $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                $anchor = ($baseDate !== null && self::isValidDate($baseDate))
                    ? new DateTimeImmutable($baseDate, $tz)
                    : new DateTimeImmutable(self::todayWita(), $tz);
                return $anchor->modify($modifier)->format('Y-m-d');
            }
        }

        if (self::isValidDate($clean)) {
            return $clean;
        }

        throw new InvalidArgumentException(
            'Opsi masa retensi tidak valid. Pilih 1/2/3/5/10 Tahun, Permanen, atau tanggal YYYY-MM-DD.'
        );
    }

    /**
     * Determine 'aktif' or 'inaktif' against current WITA date.
     */
    public static function statusForDate(?string $tglRetensi): string
    {
        if ($tglRetensi === null || trim($tglRetensi) === '' || $tglRetensi === '0000-00-00') {
            return 'aktif';
        }
        return $tglRetensi < self::todayWita() ? 'inaktif' : 'aktif';
    }

    /**
     * Move expired active documents to 'inaktif' using PHP WITA date (never raw SQL CURDATE()).
     * Permanent documents (tgl_retensi IS NULL) remain 'aktif'.
     */
    public function syncExpired(): int
    {
        $today = self::todayWita();
        $stmt = $this->db->prepare(
            "UPDATE documents
             SET status_retensi = 'inaktif'
             WHERE status_retensi = 'aktif'
               AND tgl_retensi IS NOT NULL
               AND tgl_retensi < ?"
        );
        $stmt->execute([$today]);
        return $stmt->rowCount();
    }

    /**
     * Re-evaluate / extend a document's retention relative to today (WITA) or set Permanen / custom YYYY-MM-DD.
     */
    public function extendRetention(int $idDoc, string $opsi): bool
    {
        if ($idDoc <= 0) {
            return false;
        }

        $check = $this->db->prepare('SELECT id_doc FROM documents WHERE id_doc = ? LIMIT 1');
        $check->execute([$idDoc]);
        if ($check->fetchColumn() === false) {
            return false;
        }

        $today = self::todayWita();
        $newDate = self::computeRetentionDate($opsi, $today);
        $newStatus = ($newDate === null || $newDate >= $today) ? 'aktif' : 'inaktif';

        $stmt = $this->db->prepare(
            'UPDATE documents SET tgl_retensi = ?, status_retensi = ? WHERE id_doc = ?'
        );
        return $stmt->execute([$newDate, $newStatus, $idDoc]);
    }

    /**
     * Immediately archive a document as inaktif with yesterday's WITA date.
     */
    public function forceInaktif(int $idDoc): bool
    {
        if ($idDoc <= 0) {
            return false;
        }
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $yesterday = (new DateTimeImmutable('now', $tz))->modify('-1 day')->format('Y-m-d');
        $stmt = $this->db->prepare(
            "UPDATE documents SET tgl_retensi = ?, status_retensi = 'inaktif' WHERE id_doc = ?"
        );
        return $stmt->execute([$yesterday, $idDoc]);
    }
}
