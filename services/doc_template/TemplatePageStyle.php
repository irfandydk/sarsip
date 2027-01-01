<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}

/**
 * Skema geometri halaman, margin, font dasar, dan mode spasi eksak untuk seluruh template dokumen
 * (Pengadaan sekarang & Bank Template Dokumen Administrasi ke depan).
 */
final class TemplatePageStyle
{
    /** @var array<string, array{width: float, height: float, label: string}> */
    public const PAPER_SIZES = [
        'A4' => ['width' => 210.0, 'height' => 297.0, 'label' => 'A4 (210 × 297 mm)'],
        'F4' => ['width' => 215.0, 'height' => 330.0, 'label' => 'F4 / Folio (215 × 330 mm)'],
    ];

    /**
     * Default standar pabrik untuk template Pengadaan lama (sebelum page_style_json diisi).
     *
     * @return array<string, mixed>
     */
    public static function legacyPengadaanDefaults(string $orientation = 'portrait'): array
    {
        return [
            'paper_size' => 'A4',
            'orientation' => $orientation === 'landscape' ? 'landscape' : 'portrait',
            'margins_mm' => ['top' => 15.0, 'right' => 25.0, 'bottom' => 15.0, 'left' => 25.0],
            'font_family' => 'Arial',
            'font_size_pt' => 9.5,
            'line_height' => 1.3,
            'exact_spacing' => false,
            'has_explicit_style' => false,
        ];
    }

    /**
     * Default untuk template baru / impor `.docx`.
     *
     * @return array<string, mixed>
     */
    public static function defaultNew(string $orientation = 'portrait'): array
    {
        return [
            'paper_size' => 'A4',
            'orientation' => $orientation === 'landscape' ? 'landscape' : 'portrait',
            'margins_mm' => ['top' => 20.0, 'right' => 20.0, 'bottom' => 20.0, 'left' => 25.0],
            'font_family' => 'Arial',
            'font_size_pt' => 11.0,
            'line_height' => 1.15,
            'exact_spacing' => true,
            'has_explicit_style' => true,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public static function sanitize(array $raw, array $defaults = []): array
    {
        $base = array_merge(self::defaultNew(), $defaults);
        $baseMargins = is_array($base['margins_mm'] ?? null)
            ? $base['margins_mm']
            : ['top' => 20.0, 'right' => 20.0, 'bottom' => 20.0, 'left' => 25.0];

        $paper = strtoupper(trim((string) ($raw['paper_size'] ?? $base['paper_size'] ?? 'A4')));
        if (!isset(self::PAPER_SIZES[$paper])) {
            $paper = 'A4';
        }

        $orientation = strtolower(trim((string) ($raw['orientation'] ?? $base['orientation'] ?? 'portrait')));
        if (!in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }

        $rawMargins = is_array($raw['margins_mm'] ?? null) ? $raw['margins_mm'] : [];
        $margins = [];
        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            $val = array_key_exists($side, $rawMargins) && is_numeric($rawMargins[$side])
                ? (float) $rawMargins[$side]
                : (float) ($baseMargins[$side] ?? 20.0);
            if (!is_finite($val)) {
                $val = (float) ($baseMargins[$side] ?? 20.0);
            }
            $margins[$side] = round(max(5.0, min(60.0, $val)) * 2) / 2;
        }

        $fontFamily = DocStyleHelper::sanitizeCustomFontName(
            (string) ($raw['font_family'] ?? $base['font_family'] ?? 'Arial'),
            (string) ($base['font_family'] ?? 'Arial')
        );

        $rawSize = array_key_exists('font_size_pt', $raw) && is_numeric($raw['font_size_pt'])
            ? (float) $raw['font_size_pt']
            : (float) ($base['font_size_pt'] ?? 11.0);
        if (!is_finite($rawSize)) {
            $rawSize = 11.0;
        }
        $fontSizePt = round(max(7.0, min(24.0, $rawSize)) * 2) / 2;

        $rawLh = array_key_exists('line_height', $raw) && is_numeric($raw['line_height'])
            ? (float) $raw['line_height']
            : (float) ($base['line_height'] ?? 1.15);
        $lineHeight = DocStyleHelper::sanitizeLineHeight($rawLh, (float) ($base['line_height'] ?? 1.15));

        $exactSpacing = array_key_exists('exact_spacing', $raw)
            ? self::toBool($raw['exact_spacing'], true)
            : (bool) ($base['exact_spacing'] ?? true);

        return [
            'paper_size' => $paper,
            'orientation' => $orientation,
            'margins_mm' => $margins,
            'font_family' => $fontFamily,
            'font_size_pt' => $fontSizePt,
            'line_height' => $lineHeight,
            'exact_spacing' => $exactSpacing,
            'has_explicit_style' => array_key_exists('has_explicit_style', $raw)
                ? self::toBool($raw['has_explicit_style'], true)
                : (bool) ($base['has_explicit_style'] ?? true),
        ];
    }

    /**
     * @param array<string, mixed> $fallbackOpts
     * @return array<string, mixed>
     */
    public static function fromJson(?string $json, array $fallbackOpts = []): array
    {
        $orientation = (($fallbackOpts['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
        $isPengadaan = !empty($fallbackOpts['is_pengadaan']);
        $defaults = $isPengadaan
            ? self::legacyPengadaanDefaults($orientation)
            : self::defaultNew($orientation);

        $raw = trim((string) ($json ?? ''));
        if ($raw === '') {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || $decoded === []) {
            return $defaults;
        }

        $decoded['has_explicit_style'] = true;
        return self::sanitize($decoded, $defaults);
    }

    /**
     * Serialisasi tanpa field runtime `has_explicit_style`.
     *
     * @param array<string, mixed> $style
     */
    public static function toJson(array $style): string
    {
        $clean = self::sanitize($style);
        unset($clean['has_explicit_style']);
        return json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * Dimensi kertas aktual & lebar area konten dalam cm sesuai orientasi & margin.
     *
     * @param array<string, mixed> $style
     * @return array{width: float, height: float, content_width_cm: float}
     */
    public static function paperDimensionsMm(array $style): array
    {
        $paper = strtoupper((string) ($style['paper_size'] ?? 'A4'));
        $spec = self::PAPER_SIZES[$paper] ?? self::PAPER_SIZES['A4'];
        $w = $spec['width'];
        $h = $spec['height'];
        if (($style['orientation'] ?? 'portrait') === 'landscape') {
            [$w, $h] = [$h, $w];
        }
        $m = is_array($style['margins_mm'] ?? null)
            ? $style['margins_mm']
            : ['top' => 15.0, 'right' => 25.0, 'bottom' => 15.0, 'left' => 25.0];
        $contentMm = max(60.0, $w - (float) ($m['left'] ?? 20.0) - (float) ($m['right'] ?? 20.0));

        return [
            'width' => $w,
            'height' => $h,
            'content_width_cm' => round($contentMm / 10.0, 2),
        ];
    }

    /**
     * Bangun inline CSS untuk elemen lembar kertas `<article class="doc-canvas-sheet">`.
     *
     * @param array<string, mixed> $style
     */
    public static function sheetInlineStyle(array $style): string
    {
        $dims = self::paperDimensionsMm($style);
        $m = is_array($style['margins_mm'] ?? null)
            ? $style['margins_mm']
            : ['top' => 15.0, 'right' => 25.0, 'bottom' => 15.0, 'left' => 25.0];
        $fontStack = DocStyleHelper::cssFontStackFor((string) ($style['font_family'] ?? 'Arial'));
        $sizePt = self::fmtNum((float) ($style['font_size_pt'] ?? 11.0));
        $lh = self::fmtNum((float) ($style['line_height'] ?? 1.15));

        return sprintf(
            'width:%smm;min-height:%smm;padding:%smm %smm %smm %smm;color:#000000;background:#ffffff;'
            . '--doc-font-family:%s;--doc-font-size:%spt;--doc-line-height:%s;'
            . 'font-family:var(--doc-font-family);font-size:var(--doc-font-size);line-height:var(--doc-line-height);',
            self::fmtNum($dims['width']),
            self::fmtNum($dims['height']),
            self::fmtNum((float) ($m['top'] ?? 15.0)),
            self::fmtNum((float) ($m['right'] ?? 25.0)),
            self::fmtNum((float) ($m['bottom'] ?? 15.0)),
            self::fmtNum((float) ($m['left'] ?? 25.0)),
            $fontStack,
            $sizePt,
            $lh
        );
    }

    /**
     * Bangun atribut data-* agar pdf_document_exporter.js menghasilkan margin & ukuran kertas identik.
     *
     * @param array<string, mixed> $style
     */
    public static function pdfDataAttributes(array $style): string
    {
        $paper = strtolower((string) ($style['paper_size'] ?? 'A4'));
        if (!in_array($paper, ['a4', 'f4'], true)) {
            $paper = 'a4';
        }
        $orientation = (($style['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
        $m = is_array($style['margins_mm'] ?? null)
            ? $style['margins_mm']
            : ['top' => 15.0, 'right' => 25.0, 'bottom' => 15.0, 'left' => 25.0];

        return sprintf(
            'data-pdf-paper="%s" data-pdf-orientation="%s" data-pdf-margin-top="%s" data-pdf-margin-right="%s" data-pdf-margin-bottom="%s" data-pdf-margin-left="%s"',
            $paper,
            $orientation,
            self::fmtNum((float) ($m['top'] ?? 15.0)),
            self::fmtNum((float) ($m['right'] ?? 25.0)),
            self::fmtNum((float) ($m['bottom'] ?? 15.0)),
            self::fmtNum((float) ($m['left'] ?? 25.0))
        );
    }

    private static function toBool(mixed $v, bool $default): bool
    {
        if (is_bool($v)) {
            return $v;
        }
        if (is_int($v) || is_float($v)) {
            return (int) $v !== 0;
        }
        if (is_string($v)) {
            $s = strtolower(trim($v));
            if (in_array($s, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($s, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }
        return $default;
    }

    private static function fmtNum(float $val): string
    {
        $s = number_format($val, 2, '.', '');
        return rtrim(rtrim($s, '0'), '.');
    }
}
