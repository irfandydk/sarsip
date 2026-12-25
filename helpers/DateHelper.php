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
