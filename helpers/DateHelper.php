<?php
declare(strict_types=1);

final class DateHelper
{
    private const BULAN_INDO = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const BULAN_SINGKAT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    private const BULAN_ROMAWI = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public static function todayWita(): string
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (new DateTimeImmutable('now', $tz))->format('Y-m-d');
    }

    public static function currentYearWita(): int
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (int) (new DateTimeImmutable('now', $tz))->format('Y');
    }

    public static function bulanRomawi(int $m): string
    {
        if (!isset(self::BULAN_ROMAWI[$m])) {
            throw new InvalidArgumentException("Nomor bulan tidak valid: {$m}");
        }
        return self::BULAN_ROMAWI[$m];
    }

    public static function formatIndo(?string $date): string
    {
        if ($date === null) {
            return '-';
        }
        $trimmed = trim($date);
        if ($trimmed === '' || $trimmed === '0000-00-00') {
            return '-';
        }

        try {
            $dt = new DateTimeImmutable($trimmed, new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar'));
        } catch (Throwable) {
            return $trimmed;
        }

        $bulan = self::BULAN_INDO[(int) $dt->format('n')] ?? '';
        return $dt->format('j') . ' ' . $bulan . ' ' . $dt->format('Y');
    }

    public static function formatIndoSingkat(?string $date): string
    {
        $dt = self::parseDateStrict($date);
        if ($dt === null) {
            return '';
        }
        return self::formatDateObjSingkat($dt);
    }

    public static function formatRentangTanggalSingkat(string $start, string $end): string
    {
        $dStart = self::parseDateStrict($start);
        $dEnd = self::parseDateStrict($end);
        if ($dStart === null || $dEnd === null) {
            return '';
        }
        if ($dEnd < $dStart) {
            $tmp = $dStart;
            $dStart = $dEnd;
            $dEnd = $tmp;
        }

        $bStart = self::BULAN_SINGKAT[(int) $dStart->format('n')] ?? '';
        $bEnd = self::BULAN_SINGKAT[(int) $dEnd->format('n')] ?? '';

        if ($dStart->format('Y-m-d') === $dEnd->format('Y-m-d')) {
            return 'Tanggal ' . $dStart->format('d') . ' ' . $bStart . ' ' . $dStart->format('Y');
        }
        if ($dStart->format('Y') === $dEnd->format('Y')) {
            if ($dStart->format('m') === $dEnd->format('m')) {
                return 'Tanggal ' . $dStart->format('d') . ' s.d ' . $dEnd->format('d') . ' ' . $bEnd . ' ' . $dEnd->format('Y');
            }
            return 'Tanggal ' . $dStart->format('d') . ' ' . $bStart . ' s.d ' . $dEnd->format('d') . ' ' . $bEnd . ' ' . $dEnd->format('Y');
        }
        return 'Tanggal ' . $dStart->format('d') . ' ' . $bStart . ' ' . $dStart->format('Y')
            . ' s.d ' . $dEnd->format('d') . ' ' . $bEnd . ' ' . $dEnd->format('Y');
    }

    public static function formatRentangPenginapanSingkat(string $start, int $jumlahMalam): string
    {
        if ($jumlahMalam <= 0) {
            return '';
        }
        $dStart = self::parseDateStrict($start);
        if ($dStart === null) {
            return '';
        }

        if ($jumlahMalam === 1) {
            return 'Tanggal ' . self::formatDateObjSingkat($dStart);
        }

        if ($jumlahMalam === 2) {
            $dEnd = $dStart->modify('+1 day');
            $bStart = self::BULAN_SINGKAT[(int) $dStart->format('n')] ?? '';
            $bEnd = self::BULAN_SINGKAT[(int) $dEnd->format('n')] ?? '';
            if ($dStart->format('Y') === $dEnd->format('Y')) {
                if ($dStart->format('m') === $dEnd->format('m')) {
                    return 'Tanggal ' . $dStart->format('d') . ' dan ' . $dEnd->format('d') . ' ' . $bEnd . ' ' . $dEnd->format('Y');
                }
                return 'Tanggal ' . $dStart->format('d') . ' ' . $bStart . ' dan ' . $dEnd->format('d') . ' ' . $bEnd . ' ' . $dEnd->format('Y');
            }
            return 'Tanggal ' . $dStart->format('d') . ' ' . $bStart . ' ' . $dStart->format('Y')
                . ' dan ' . $dEnd->format('d') . ' ' . $bEnd . ' ' . $dEnd->format('Y');
        }

        $dEnd = $dStart->modify('+' . ($jumlahMalam - 1) . ' days');
        return self::formatRentangTanggalSingkat($dStart->format('Y-m-d'), $dEnd->format('Y-m-d'));
    }

    private static function parseDateStrict(?string $date): ?DateTimeImmutable
    {
        if ($date === null) {
            return null;
        }
        $trimmed = trim($date);
        if ($trimmed === '' || $trimmed === '0000-00-00') {
            return null;
        }
        try {
            $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
            return (new DateTimeImmutable($trimmed, $tz))->setTime(0, 0);
        } catch (Throwable) {
            return null;
        }
    }

    private static function formatDateObjSingkat(DateTimeImmutable $dt): string
    {
        $bulan = self::BULAN_SINGKAT[(int) $dt->format('n')] ?? '';
        return $dt->format('d') . ' ' . $bulan . ' ' . $dt->format('Y');
    }

    public static function lamaHariInklusif(string $start, string $end): int
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $dStart = (new DateTimeImmutable($start, $tz))->setTime(0, 0);
        $dEnd = (new DateTimeImmutable($end, $tz))->setTime(0, 0);

        if ($dEnd < $dStart) {
            return 0;
        }

        return (int) $dStart->diff($dEnd)->days + 1;
    }

    /**
     * @param string[] $liburDates Array tanggal libur berformat Y-m-d
     */
    public static function hitungHariKerja(string $start, string $end, array $liburDates = []): int
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $dStart = (new DateTimeImmutable($start, $tz))->setTime(0, 0);
        $dEnd = (new DateTimeImmutable($end, $tz))->setTime(0, 0);

        if ($dEnd < $dStart) {
            return 0;
        }

        $holidaySet = [];
        foreach ($liburDates as $libur) {
            $normalized = substr(trim((string) $libur), 0, 10);
            if ($normalized !== '') {
                $holidaySet[$normalized] = true;
            }
        }

        $workingDays = 0;
        $cursor = $dStart;
        $oneDay = new DateInterval('P1D');

        while ($cursor <= $dEnd) {
            $dayOfWeek = (int) $cursor->format('N'); // 6 = Sat, 7 = Sun
            $ymd = $cursor->format('Y-m-d');
            if ($dayOfWeek < 6 && !isset($holidaySet[$ymd])) {
                $workingDays++;
            }
            $cursor = $cursor->add($oneDay);
        }

        return $workingDays;
    }
}
