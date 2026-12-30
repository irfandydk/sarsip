<?php
declare(strict_types=1);

/**
 * Helper pemrosesan teks blok dokumen Pengadaan:
 * 1. Menghapus karakter Unicode tak terlihat / bidi override (mis. pada NPWP hasil copy-paste).
 * 2. Memecah markup **tebal** menjadi run berurutan agar aman untuk Word-Canvas (plaintext-only)
 *    dan PhpWord TextRun tanpa meninggalkan delimiter '**' mentah.
 */
class PengadaanTextRuns
{
    /**
     * Hapus zero-width & bidi marks: U+200B-U+200F, U+202A-U+202E, U+2060-U+206F, U+FEFF.
     */
    public static function stripInvisible(string $text): string
    {
        if ($text === '') {
            return '';
        }
        $cleaned = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{206F}\x{FEFF}]/u', '', $text);
        return $cleaned === null ? $text : $cleaned;
    }

    /**
     * Pecah string bertanda **bold** menjadi daftar run [{text, bold}].
     *
     * @return list<array{text: string, bold: bool}>
     */
    public static function split(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $parts = preg_split('/(\*\*.+?\*\*)/us', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (!is_array($parts)) {
            return [['text' => $text, 'bold' => false]];
        }

        $runs = [];
        foreach ($parts as $part) {
            $isBold = strlen($part) > 4 && str_starts_with($part, '**') && str_ends_with($part, '**');
            $content = $isBold ? substr($part, 2, -2) : $part;
            if ($content === '') {
                continue;
            }
            $runs[] = ['text' => $content, 'bold' => $isBold];
        }

        return $runs;
    }
}
