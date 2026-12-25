<?php
declare(strict_types=1);

final class TerbilangHelper
{
    private const SATUAN = [
        '',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
        'sepuluh',
        'sebelas',
    ];

    public static function rupiah(float|int $angka): string
    {
        $rounded = (int) round($angka);
        if ($rounded === 0) {
            return 'Nol rupiah';
        }

        $prefix = $rounded < 0 ? 'minus ' : '';
        $words = trim(self::kata(abs($rounded)));
        $words = preg_replace('/\s+/', ' ', $words) ?? $words;

        return ucfirst($prefix . $words) . ' rupiah';
    }

    private static function kata(int $n): string
    {
        if ($n < 12) {
            return self::SATUAN[$n];
        }
        if ($n < 20) {
            return self::kata($n - 10) . ' belas';
        }
        if ($n < 100) {
            return self::kata(intdiv($n, 10)) . ' puluh ' . self::kata($n % 10);
        }
        if ($n < 200) {
            return 'seratus ' . self::kata($n - 100);
        }
        if ($n < 1000) {
            return self::kata(intdiv($n, 100)) . ' ratus ' . self::kata($n % 100);
        }
        if ($n < 2000) {
            return 'seribu ' . self::kata($n - 1000);
        }
        if ($n < 1000000) {
            return self::kata(intdiv($n, 1000)) . ' ribu ' . self::kata($n % 1000);
        }
        if ($n < 1000000000) {
            return self::kata(intdiv($n, 1000000)) . ' juta ' . self::kata($n % 1000000);
        }
        if ($n < 1000000000000) {
            return self::kata(intdiv($n, 1000000000)) . ' miliar ' . self::kata($n % 1000000000);
        }
        return self::kata(intdiv($n, 1000000000000)) . ' triliun ' . self::kata($n % 1000000000000);
    }
}
