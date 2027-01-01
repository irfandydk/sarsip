<?php
declare(strict_types=1);

final class DocStyleHelper
{
    public const ALLOWED_FONTS = [
        'Arial',
        'Times New Roman',
        'Bookman Old Style',
        'Calibri',
        'Cambria',
        'Tahoma',
        'Garamond',
        'Verdana',
        'Georgia',
        'Aptos',
        'Trebuchet MS',
        'Century Gothic',
        'Courier New',
    ];

    public const FONT_STACKS = [
        'Arial' => 'Arial, Helvetica, sans-serif',
        'Times New Roman' => "'Times New Roman', Times, serif",
        'Bookman Old Style' => "'Bookman Old Style', 'Bookman', 'URW Bookman', 'URW Bookman L', Georgia, serif",
        'Calibri' => "Calibri, 'Segoe UI', Arial, sans-serif",
        'Cambria' => "Cambria, Georgia, 'Times New Roman', serif",
        'Tahoma' => 'Tahoma, Geneva, sans-serif',
        'Garamond' => "Garamond, 'EB Garamond', Georgia, serif",
        'Verdana' => 'Verdana, Geneva, sans-serif',
        'Georgia' => 'Georgia, serif',
        'Aptos' => "Aptos, Calibri, 'Segoe UI', Arial, sans-serif",
        'Trebuchet MS' => "'Trebuchet MS', Helvetica, sans-serif",
        'Century Gothic' => "'Century Gothic', Arial, sans-serif",
        'Courier New' => "'Courier New', Courier, monospace",
    ];

    public const ALLOWED_ALIGNS = ['left', 'center', 'right', 'justify'];
    public const ALLOWED_LINE_HEIGHTS = [1.0, 1.08, 1.15, 1.25, 1.3, 1.4, 1.5, 1.75, 2.0];
    public const MIN_FONT_SIZE = 7.0;
    public const MAX_FONT_SIZE = 24.0;

    private const MAX_FIELDS = 1500;
    private const MAX_FIELD_LENGTH = 20000;
    private const KEY_PATTERN = '/^[a-zA-Z0-9][a-zA-Z0-9_.:-]{0,119}$/';

    /**
     * Sanitize field text overrides strictly to plain text.
     *
     * @param array<mixed, mixed> $raw
     * @return array<string, string>
     */
    public static function sanitizeTextOverrides(array $raw): array
    {
        $clean = [];
        $count = 0;

        foreach ($raw as $key => $value) {
            if ($count >= self::MAX_FIELDS) {
                break;
            }
            if (!is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1) {
                continue;
            }
            if ($value === null || (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value))) {
                continue;
            }

            $clean[$key] = self::sanitizePlainText((string) $value);
            $count++;
        }

        return $clean;
    }

    public static function sanitizePlainText(string $raw): string
    {
        // Strip script/style blocks including inner payload before removing remaining tags
        $text = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $raw) ?? '';
        $text = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $text) ?? '';
        $text = strip_tags($text);

        // Replace non-breaking spaces and normalize line endings
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Remove dangerous ASCII control characters while preserving \t and \n
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $text) ?? '';

        $lines = array_map(
            static fn (string $line): string => rtrim($line, " \t"),
            explode("\n", $text)
        );
        $text = implode("\n", $lines);
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
        $text = trim($text, "\n\r");

        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, self::MAX_FIELD_LENGTH, 'UTF-8');
        }
        return substr($text, 0, self::MAX_FIELD_LENGTH);
    }

    /**
     * Sanitize style payload with canonical structure ['global' => [...], 'elements' => [...]].
     *
     * @param array<mixed, mixed> $raw
     * @return array{global: array<string, mixed>, elements: array<string, array<string, mixed>>}
     */
    public static function sanitizeStyles(array $raw): array
    {
        $hasWrapper = array_key_exists('global', $raw) || array_key_exists('elements', $raw);
        $rawGlobal = $hasWrapper ? (is_array($raw['global'] ?? null) ? $raw['global'] : []) : $raw;
        $rawElements = $hasWrapper && is_array($raw['elements'] ?? null) ? $raw['elements'] : [];

        $global = self::sanitizeStyleProps($rawGlobal);
        $elements = [];
        $count = 0;

        foreach ($rawElements as $key => $props) {
            if ($count >= self::MAX_FIELDS) {
                break;
            }
            if (!is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1 || !is_array($props)) {
                continue;
            }
            $cleanProps = self::sanitizeStyleProps($props);
            if ($cleanProps !== []) {
                $elements[$key] = $cleanProps;
                $count++;
            }
        }

        return [
            'global' => $global,
            'elements' => $elements,
        ];
    }

    /**
     * @param array<mixed, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeStyleProps(array $raw): array
    {
        $out = [];

        if (isset($raw['fontFamily']) && is_string($raw['fontFamily'])) {
            $font = self::matchAllowedFont($raw['fontFamily']);
            if ($font !== null) {
                $out['fontFamily'] = $font;
            }
        }

        $rawSize = $raw['fontSizePt'] ?? $raw['fontSize'] ?? null;
        if ($rawSize !== null && is_numeric($rawSize)) {
            $size = (float) $rawSize;
            if (is_finite($size)) {
                $clamped = max(self::MIN_FONT_SIZE, min(self::MAX_FONT_SIZE, $size));
                $out['fontSizePt'] = round($clamped * 2) / 2;
            }
        }

        if (array_key_exists('bold', $raw)) {
            $boolVal = self::toBool($raw['bold']);
            if ($boolVal !== null) {
                $out['bold'] = $boolVal;
            }
        } elseif (isset($raw['fontWeight']) && (is_string($raw['fontWeight']) || is_numeric($raw['fontWeight']))) {
            $fw = strtolower(trim((string) $raw['fontWeight']));
            if (in_array($fw, ['bold', '600', '700', '800', '900'], true)) {
                $out['bold'] = true;
            } elseif (in_array($fw, ['normal', '400', '500'], true)) {
                $out['bold'] = false;
            }
        }

        if (array_key_exists('italic', $raw)) {
            $boolVal = self::toBool($raw['italic']);
            if ($boolVal !== null) {
                $out['italic'] = $boolVal;
            }
        } elseif (isset($raw['fontStyle']) && is_string($raw['fontStyle'])) {
            $fs = strtolower(trim($raw['fontStyle']));
            if ($fs === 'italic') {
                $out['italic'] = true;
            } elseif ($fs === 'normal') {
                $out['italic'] = false;
            }
        }

        if (array_key_exists('underline', $raw)) {
            $boolVal = self::toBool($raw['underline']);
            if ($boolVal !== null) {
                $out['underline'] = $boolVal;
            }
        } elseif (isset($raw['textDecoration']) && is_string($raw['textDecoration'])) {
            $td = strtolower(trim($raw['textDecoration']));
            if ($td === 'underline') {
                $out['underline'] = true;
            } elseif ($td === 'none') {
                $out['underline'] = false;
            }
        }

        $rawAlign = $raw['align'] ?? $raw['textAlign'] ?? null;
        if (is_string($rawAlign)) {
            $align = strtolower(trim($rawAlign));
            if (in_array($align, self::ALLOWED_ALIGNS, true)) {
                $out['align'] = $align;
            }
        }

        if (array_key_exists('lineHeight', $raw) && is_numeric($raw['lineHeight'])) {
            $lh = (float) $raw['lineHeight'];
            if (is_finite($lh)) {
                foreach (self::ALLOWED_LINE_HEIGHTS as $allowed) {
                    if (abs($lh - $allowed) < 0.001) {
                        $out['lineHeight'] = $allowed;
                        break;
                    }
                }
            }
        }

        if (array_key_exists('indentLeftCm', $raw) && is_numeric($raw['indentLeftCm'])) {
            $v = (float) $raw['indentLeftCm'];
            if (is_finite($v)) {
                $out['indentLeftCm'] = round(max(0.0, min(10.0, $v)), 2);
            }
        }
        if (array_key_exists('indentRightCm', $raw) && is_numeric($raw['indentRightCm'])) {
            $v = (float) $raw['indentRightCm'];
            if (is_finite($v)) {
                $out['indentRightCm'] = round(max(0.0, min(10.0, $v)), 2);
            }
        }
        if (array_key_exists('firstLineCm', $raw) && is_numeric($raw['firstLineCm'])) {
            $v = (float) $raw['firstLineCm'];
            if (is_finite($v)) {
                $out['firstLineCm'] = round(max(-5.0, min(8.0, $v)), 2);
            }
        }

        return $out;
    }

    public static function resolveFont(string $font, string $fallback = 'Arial'): string
    {
        return self::matchAllowedFont($font) ?? $fallback;
    }

    /**
     * Sanitize an arbitrary OOXML font name while keeping uncommon government fonts intact.
     */
    public static function sanitizeCustomFontName(string $raw, string $fallback = 'Arial'): string
    {
        $trimmed = trim(preg_replace('/\s+/', ' ', str_replace(["'", '"', '\\', ';', '{', '}'], '', $raw)) ?? '');
        if ($trimmed === '') {
            return $fallback;
        }
        $known = self::matchAllowedFont($trimmed);
        if ($known !== null) {
            return $known;
        }
        if (preg_match('/^[A-Za-z0-9 _\-]{1,64}$/', $trimmed) === 1) {
            return $trimmed;
        }
        return $fallback;
    }

    /**
     * Return a safe CSS font-family stack for a known or custom sanitized font name.
     */
    public static function cssFontStackFor(string $fontName): string
    {
        $safe = self::sanitizeCustomFontName($fontName);
        if (isset(self::FONT_STACKS[$safe])) {
            return self::FONT_STACKS[$safe];
        }
        return "'" . $safe . "', Arial, sans-serif";
    }

    /**
     * Clamp line height multiplier to [0.8, 3.0] rounded to nearest 0.05 (matches OOXML integers cleanly).
     */
    public static function sanitizeLineHeight(float $lh, float $fallback = 1.15): float
    {
        if (!is_finite($lh) || $lh <= 0) {
            return $fallback;
        }
        $clamped = max(0.8, min(3.0, $lh));
        return round($clamped * 20) / 20;
    }

    /**
     * Build safe CSS custom property declarations for document root.
     *
     * @param array<mixed, mixed> $global
     */
    public static function globalCssVars(array $global): string
    {
        $clean = self::sanitizeStyleProps($global);
        $parts = [];

        if (isset($clean['fontFamily'])) {
            $parts[] = '--doc-font-family: ' . self::cssFontStackFor((string) $clean['fontFamily']);
        }
        if (isset($clean['fontSizePt'])) {
            $parts[] = '--doc-font-size: ' . self::formatNumber((float) $clean['fontSizePt']) . 'pt';
        }
        if (isset($clean['lineHeight'])) {
            $parts[] = '--doc-line-height: ' . self::formatNumber((float) $clean['lineHeight']);
        }

        return $parts === [] ? '' : implode('; ', $parts) . ';';
    }

    /**
     * Build safe inline CSS declarations for an individual element.
     *
     * @param array<mixed, mixed> $props
     */
    public static function elementInlineStyle(array $props): string
    {
        $clean = self::sanitizeStyleProps($props);
        $parts = [];

        if (isset($clean['fontFamily']) && isset(self::FONT_STACKS[$clean['fontFamily']])) {
            $parts[] = 'font-family: ' . self::FONT_STACKS[$clean['fontFamily']];
        }
        if (isset($clean['fontSizePt'])) {
            $parts[] = 'font-size: ' . self::formatNumber((float) $clean['fontSizePt']) . 'pt';
        }
        if (array_key_exists('bold', $clean)) {
            $parts[] = 'font-weight: ' . ($clean['bold'] ? '700' : '400');
        }
        if (array_key_exists('italic', $clean)) {
            $parts[] = 'font-style: ' . ($clean['italic'] ? 'italic' : 'normal');
        }
        if (array_key_exists('underline', $clean)) {
            $parts[] = 'text-decoration: ' . ($clean['underline'] ? 'underline' : 'none');
        }
        if (isset($clean['align'])) {
            $parts[] = 'text-align: ' . $clean['align'];
        }
        if (isset($clean['lineHeight'])) {
            $parts[] = 'line-height: ' . self::formatNumber((float) $clean['lineHeight']);
        }
        if (isset($clean['indentLeftCm'])) {
            $parts[] = 'padding-left: ' . self::formatNumber((float) $clean['indentLeftCm']) . 'cm';
        }
        if (isset($clean['indentRightCm'])) {
            $parts[] = 'padding-right: ' . self::formatNumber((float) $clean['indentRightCm']) . 'cm';
        }
        if (isset($clean['firstLineCm'])) {
            $parts[] = 'text-indent: ' . self::formatNumber((float) $clean['firstLineCm']) . 'cm';
        }

        return $parts === [] ? '' : implode('; ', $parts) . ';';
    }

    private static function matchAllowedFont(string $raw): ?string
    {
        $trimmed = trim($raw);
        foreach (self::ALLOWED_FONTS as $allowed) {
            if (strcasecmp($trimmed, $allowed) === 0) {
                return $allowed;
            }
        }
        return null;
    }

    private static function toBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            if ((int) $value === 1) {
                return true;
            }
            if ((int) $value === 0) {
                return false;
            }
            return null;
        }
        if (is_string($value)) {
            $v = strtolower(trim($value));
            if (in_array($v, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($v, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }
        return null;
    }

    private static function formatNumber(float $num): string
    {
        $formatted = number_format($num, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    }
}
