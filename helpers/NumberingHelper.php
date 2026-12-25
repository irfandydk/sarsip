<?php
declare(strict_types=1);

final class NumberingHelper
{
    public const ALLOWED_SIFAT = [
        'B' => 'Biasa',
        'R' => 'Rahasia',
        'SR' => 'Sangat Rahasia',
        'T' => 'Terbatas',
    ];

    public const DEFAULT_PATTERN = '{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';
    public const SURAT_KELUAR_PATTERN = '{SIFAT}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}';

    public const SUPPORTED_TOKENS = [
        '{KODE}',
        '{SIFAT}',
        '{URUT}',
        '{URUT3}',
        '{KLAS}',
        '{BULAN}',
        '{UNIT}',
        '{TAHUN}',
    ];

    /**
     * Format a Perka BNPP numbering pattern using single-pass token substitution.
     * Supported tokens: {KODE}, {SIFAT}, {URUT}, {URUT3}, {KLAS}, {BULAN}, {UNIT}, {TAHUN}
     *
     * @param array<string, string|int|float|null> $tokens
     */
    public static function formatPattern(string $pattern, array $tokens): string
    {
        $normalized = [];
        foreach ($tokens as $key => $value) {
            $cleanKey = strtoupper(trim((string) $key, " {}\t\n\r\0\x0B"));
            if ($cleanKey !== '') {
                $normalized[$cleanKey] = $value === null ? '' : (string) $value;
            }
        }

        if (!isset($normalized['URUT3']) && isset($normalized['URUT']) && $normalized['URUT'] !== '') {
            $normalized['URUT3'] = str_pad($normalized['URUT'], 3, '0', STR_PAD_LEFT);
        }
        if (!isset($normalized['URUT']) && isset($normalized['URUT3']) && $normalized['URUT3'] !== '') {
            $normalized['URUT'] = (string) ((int) $normalized['URUT3']);
        }

        $replacements = [
            '{KODE}' => $normalized['KODE'] ?? '',
            '{SIFAT}' => $normalized['SIFAT'] ?? '',
            '{URUT}' => $normalized['URUT'] ?? '',
            '{URUT3}' => $normalized['URUT3'] ?? '',
            '{KLAS}' => $normalized['KLAS'] ?? '',
            '{BULAN}' => $normalized['BULAN'] ?? '',
            '{UNIT}' => $normalized['UNIT'] ?? '',
            '{TAHUN}' => $normalized['TAHUN'] ?? '',
        ];

        return strtr($pattern, $replacements);
    }

    public static function normalizeSifat(?string $sifat): string
    {
        $code = strtoupper(trim((string) ($sifat ?? '')));
        if ($code === '') {
            return 'B';
        }
        if (!array_key_exists($code, self::ALLOWED_SIFAT)) {
            throw new InvalidArgumentException(
                "Sifat surat tidak valid: {$code}. Pilihan yang diizinkan: B, R, SR, T."
            );
        }
        return $code;
    }

    public static function isSuratMasuk(string $kategori): bool
    {
        return strcasecmp(trim($kategori), 'Surat Masuk') === 0;
    }

    public static function samplePreview(
        ?string $pattern,
        string $kodeJenis,
        bool $butuhSifat = false,
        string $unit = 'SARKDI',
        ?int $tahun = null,
        ?int $bulan = null,
        string $klas = 'OPS.02.01'
    ): string {
        $pat = trim((string) ($pattern ?? ''));
        if ($pat === '') {
            return 'Input manual (eksternal)';
        }

        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $now = new DateTimeImmutable('now', $tz);
        $y = $tahun ?? (int) $now->format('Y');
        $m = $bulan ?? (int) $now->format('n');
        $kode = strtoupper(trim($kodeJenis)) !== '' ? strtoupper(trim($kodeJenis)) : 'B';

        return self::formatPattern($pat, [
            'KODE' => $kode,
            'SIFAT' => $butuhSifat ? 'B' : $kode,
            'URUT' => '1',
            'URUT3' => '001',
            'KLAS' => $klas,
            'BULAN' => DateHelper::bulanRomawi($m),
            'UNIT' => trim($unit) !== '' ? strtoupper(trim($unit)) : 'SARKDI',
            'TAHUN' => (string) $y,
        ]);
    }
}
