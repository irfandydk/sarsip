<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
require_once __DIR__ . '/SecretBox.php';
require_once __DIR__ . '/AiProviderService.php';
require_once __DIR__ . '/TemplateTokenProviderInterface.php';
require_once __DIR__ . '/TemplateBlockNormalizer.php';

/**
 * Asisten AI opsional (multi-provider: Google Gemini / DeepSeek via AiProviderService)
 * untuk menyarankan penggantian teks statis -> {{token}} resmi modul.
 * Tidak pernah mengubah font, margin, alignment, atau spasi.
 */
final class GeminiTokenSuggester
{
    public const ALLOWED_MODELS = AiProviderService::GEMINI_MODELS;

    public const DEFAULT_MODEL = AiProviderService::DEFAULT_GEMINI_MODEL;
    private const MAX_CANDIDATE_NODES = 150;

    /**
     * @param array<string, mixed> $settings
     */
    public static function resolveApiKey(array $settings): string
    {
        return AiProviderService::resolveApiKey('gemini', $settings);
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function isConfigured(array $settings): bool
    {
        return AiProviderService::resolveEffectiveProvider($settings) !== '';
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function apiKeySource(array $settings): string
    {
        return AiProviderService::apiKeySource('gemini', $settings);
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function apiKeyHint(array $settings): string
    {
        return AiProviderService::apiKeyHint('gemini', $settings);
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function resolveModel(array $settings): string
    {
        return AiProviderService::resolveModel('gemini', $settings);
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @param array<string, mixed> $settings
     * @return array{ok: bool, provider?: string, model?: string, message: string, suggestions: list<array{block_id: string, path: string, original_text: string, token: string, reason: string}>}
     */
    public static function suggest(array $blocks, TemplateTokenProviderInterface $provider, array $settings): array
    {
        $activeProvider = AiProviderService::resolveEffectiveProvider($settings);
        if ($activeProvider === '') {
            return [
                'ok' => false,
                'message' => 'API Key AI (Gemini atau DeepSeek) belum diatur di Sistem → AI maupun berkas .env.',
                'suggestions' => [],
            ];
        }

        $entries = self::extractTextEntries($blocks);
        if ($entries === []) {
            return [
                'ok' => true,
                'message' => 'Tidak ada teks kandidat yang perlu dipindai.',
                'suggestions' => [],
            ];
        }

        $allowedTokens = $provider->allowedTokens();
        $descriptions = $provider->tokenDescriptions();
        $tokenCatalogLines = [];
        foreach ($allowedTokens as $tok) {
            $desc = $descriptions[$tok] ?? '';
            $tokenCatalogLines[] = $desc !== '' ? "- {{{$tok}}}: {$desc}" : "- {{{$tok}}}";
        }

        $prompt = "Anda adalah asisten analisis template dokumen pemerintahan Indonesia (Bahasa Indonesia).\n"
            . "Tugas Anda: Identifikasi potongan teks statis (contoh nama perusahaan, nama pejabat, NIP, tanggal, nomor surat/kontrak, nilai rupiah, alamat, NPWP, nama pekerjaan, dll.) yang sebaiknya diganti menjadi variabel {{token}} RESMI.\n"
            . "ATURAN KETAT:\n"
            . "1. HANYA gunakan nama token yang ada di daftar resmi di bawah (tanpa tanda kurung kurawal pada field 'token').\n"
            . "2. 'original_text' HARUS persis sama (verbatim substring) dengan teks yang muncul di entry 'text' bersangkutan.\n"
            . "3. JANGAN sarankan teks yang sudah berupa {{...}} atau label statis seperti 'Nomor', 'Nama', 'NIP', 'Alamat', 'Pasal'.\n"
            . "4. Berikan alasan singkat Bahasa Indonesia.\n"
            . "5. Kembalikan JSON dengan format {\"suggestions\":[{\"block_id\":\"...\",\"path\":\"...\",\"original_text\":\"...\",\"token\":\"...\",\"reason\":\"...\"}]}.\n\n"
            . "DAFTAR TOKEN RESMI ({$provider->moduleKey()}):\n" . implode("\n", $tokenCatalogLines) . "\n\n"
            . "DATA BLOK DOKUMEN (JSON):\n" . json_encode($entries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $schema = [
            'type' => 'object',
            'properties' => [
                'suggestions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'block_id' => ['type' => 'string'],
                            'path' => ['type' => 'string'],
                            'original_text' => ['type' => 'string'],
                            'token' => ['type' => 'string'],
                            'reason' => ['type' => 'string'],
                        ],
                        'required' => ['block_id', 'path', 'original_text', 'token', 'reason'],
                    ],
                ],
            ],
            'required' => ['suggestions'],
        ];

        $res = AiProviderService::requestJson($activeProvider, $prompt, $settings, $schema, 25);
        if (!$res['ok']) {
            return ['ok' => false, 'provider' => $activeProvider, 'message' => $res['message'], 'suggestions' => []];
        }

        $parsed = $res['json'];
        if (!is_array($parsed)) {
            return ['ok' => false, 'provider' => $activeProvider, 'message' => 'Respons AI tidak dapat diurai sebagai JSON.', 'suggestions' => []];
        }

        $validated = self::parseAndValidateSuggestions($parsed, $entries, $allowedTokens);
        $provLabel = AiProviderService::PROVIDERS[$activeProvider] ?? $activeProvider;
        return [
            'ok' => true,
            'provider' => $activeProvider,
            'model' => $res['model'],
            'message' => $validated === []
                ? "Tidak ditemukan teks statis tambahan ({$provLabel})."
                : 'Ditemukan ' . count($validated) . " saran variabel ({$provLabel}). Centang saran yang ingin diterapkan.",
            'suggestions' => $validated,
        ];
    }

    /**
     * Ekstrak dan validasi ketat saran JSON terhadap teks blok asli & whitelist token resmi.
     * Dipublikasikan agar mudah diuji secara unit tanpa koneksi jaringan.
     *
     * @param array<string, mixed> $apiResponse
     * @param list<array{block_id: string, path: string, text: string}> $entries
     * @param list<string> $allowedTokens
     * @return list<array{block_id: string, path: string, original_text: string, token: string, reason: string}>
     */
    public static function parseAndValidateSuggestions(array $apiResponse, array $entries, array $allowedTokens): array
    {
        if (isset($apiResponse['suggestions']) && is_array($apiResponse['suggestions'])) {
            $parsed = $apiResponse;
        } else {
            $jsonText = self::extractOutputText($apiResponse);
            $parsed = $jsonText !== '' ? AiProviderService::decodeJsonPayload($jsonText) : null;
        }
        if (!is_array($parsed) || !isset($parsed['suggestions']) || !is_array($parsed['suggestions'])) {
            return [];
        }

        $entryMap = [];
        foreach ($entries as $e) {
            $entryMap[$e['block_id'] . '|' . $e['path']] = $e['text'];
        }
        $allowedMap = array_fill_keys($allowedTokens, true);

        $out = [];
        $seen = [];
        foreach ($parsed['suggestions'] as $sug) {
            if (!is_array($sug)) {
                continue;
            }
            $blockId = trim((string) ($sug['block_id'] ?? ''));
            $path = trim((string) ($sug['path'] ?? ''));
            $orig = (string) ($sug['original_text'] ?? '');
            $token = strtolower(trim((string) ($sug['token'] ?? ''), " \t\n\r{}"));
            $reason = mb_substr(trim((string) ($sug['reason'] ?? '')), 0, 180, 'UTF-8');

            $ek = $blockId . '|' . $path;
            if (!isset($entryMap[$ek]) || !isset($allowedMap[$token])) {
                continue;
            }
            if (trim($orig) === '' || str_contains($orig, '{{') || str_contains($orig, '}}')) {
                continue;
            }
            if (!str_contains($entryMap[$ek], $orig)) {
                continue;
            }

            $dedupKey = $ek . '|' . $orig . '|' . $token;
            if (isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;

            $out[] = [
                'block_id' => $blockId,
                'path' => $path,
                'original_text' => $orig,
                'token' => $token,
                'reason' => $reason !== '' ? $reason : 'Cocok dengan variabel resmi',
            ];
            if (count($out) >= 80) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $apiResponse
     */
    private static function extractOutputText(array $apiResponse): string
    {
        if (isset($apiResponse['choices'])) {
            return AiProviderService::extractTextFromResponse('deepseek', $apiResponse);
        }
        return AiProviderService::extractTextFromResponse('gemini', $apiResponse);
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @return list<array{block_id: string, path: string, text: string}>
     */
    public static function extractTextEntries(array $blocks): array
    {
        $entries = [];
        $push = static function (string $blockId, string $path, string $text) use (&$entries): void {
            if (count($entries) >= self::MAX_CANDIDATE_NODES) {
                return;
            }
            $t = trim($text);
            if ($t === '' || mb_strlen($t, 'UTF-8') < 2) {
                return;
            }
            $entries[] = [
                'block_id' => $blockId,
                'path' => $path,
                'text' => mb_substr($t, 0, 1200, 'UTF-8'),
            ];
        };

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $id = (string) ($block['id'] ?? '');
            $type = (string) ($block['type'] ?? '');
            if ($id === '' || in_array($type, ['kop', 'foto_grid', 'page_break', 'repeater_table'], true)) {
                continue;
            }
            if ($type === 'data_table' && (($block['source'] ?? 'static') !== 'static')) {
                continue;
            }

            switch ($type) {
                case 'rich_paragraph':
                    $push($id, 'runs', TemplateBlockNormalizer::runsPlainText($block['runs'] ?? []));
                    break;
                case 'rich_table':
                    foreach ($block['rows'] ?? [] as $ri => $row) {
                        foreach ($row['cells'] ?? [] as $ci => $cell) {
                            if (!is_array($cell) || !empty($cell['merged_skip'])) {
                                continue;
                            }
                            foreach ($cell['paragraphs'] ?? [] as $pi => $cp) {
                                $push($id, "rows.{$ri}.cells.{$ci}.paragraphs.{$pi}.runs", TemplateBlockNormalizer::runsPlainText($cp['runs'] ?? []));
                            }
                        }
                    }
                    break;
                case 'paragraf':
                case 'subjudul':
                    $push($id, 'text', (string) ($block['text'] ?? ''));
                    break;
                case 'judul':
                    $push($id, 'title', (string) ($block['title'] ?? ''));
                    foreach ($block['subtitles'] ?? [] as $si => $st) {
                        $push($id, "subtitles.{$si}", (string) $st);
                    }
                    if (isset($block['nomor_template'])) {
                        $push($id, 'nomor_template', (string) $block['nomor_template']);
                    }
                    break;
                case 'kepala_surat':
                    foreach (['kota_tanggal', 'nomor', 'sifat', 'lampiran', 'hal'] as $f) {
                        $push($id, $f, (string) ($block[$f] ?? ''));
                    }
                    break;
                case 'tujuan':
                    foreach ($block['lines'] ?? [] as $li => $ln) {
                        $push($id, "lines.{$li}", (string) $ln);
                    }
                    break;
                case 'kv_table':
                case 'info_box_table':
                    foreach ($block['rows'] ?? [] as $ri => $r) {
                        $push($id, "rows.{$ri}.value", (string) ($r['value'] ?? ''));
                    }
                    break;
                case 'ketentuan_tab':
                    foreach ($block['rows'] ?? [] as $ri => $r) {
                        $push($id, "rows.{$ri}.value", (string) ($r['value'] ?? ''));
                    }
                    break;
                case 'daftar':
                    foreach ($block['items'] ?? [] as $ii => $it) {
                        $push($id, "items.{$ii}.text", (string) ($it['text'] ?? ''));
                    }
                    break;
                case 'data_table':
                    foreach ($block['static_rows'] ?? [] as $ri => $sr) {
                        foreach ($sr as $ci => $val) {
                            $push($id, "static_rows.{$ri}.{$ci}", (string) $val);
                        }
                    }
                    break;
            }
            if (count($entries) >= self::MAX_CANDIDATE_NODES) {
                break;
            }
        }
        return $entries;
    }
}
