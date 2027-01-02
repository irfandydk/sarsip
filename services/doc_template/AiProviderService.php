<?php
declare(strict_types=1);

require_once __DIR__ . '/SecretBox.php';

/**
 * Abstraction layer untuk multi-provider AI (Google Gemini & DeepSeek).
 * Menyimpan kunci terenkripsi AES-256-GCM lewat SecretBox dengan fallback .env.
 * Tidak pernah memaparkan API key pada respons HTML/JSON atau log error.
 */
final class AiProviderService
{
    public const PROVIDERS = [
        'gemini' => 'Google Gemini',
        'deepseek' => 'DeepSeek',
    ];

    public const GEMINI_MODELS = [
        'gemini-3.8-flash' => 'Gemini 3.8 Flash (Direkomendasikan — cepat & hemat)',
        'gemini-4-hydrogen' => 'Gemini 4 Hydrogen (Cepat & cerdas)',
        'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite (Sangat cepat & paling hemat)',
        'gemini-4-neon' => 'Gemini 4 Neon (Penalaran tinggi)',
    ];

    public const DEEPSEEK_MODELS = [
        'deepseek-chat' => 'DeepSeek Chat (V3 — cepat & JSON akurat)',
        'deepseek-reasoner' => 'DeepSeek Reasoner (R1 — penalaran mendalam)',
    ];

    public const DEFAULT_PROVIDER = 'gemini';
    public const DEFAULT_GEMINI_MODEL = 'gemini-3.8-flash';
    public const DEFAULT_DEEPSEEK_MODEL = 'deepseek-chat';

    private const GEMINI_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    private const DEEPSEEK_ENDPOINT = 'https://api.deepseek.com/chat/completions';

    public static function isValidProvider(string $provider): bool
    {
        return isset(self::PROVIDERS[strtolower(trim($provider))]);
    }

    /**
     * @return array<string, string>
     */
    public static function modelsForProvider(string $provider): array
    {
        return match (strtolower(trim($provider))) {
            'deepseek' => self::DEEPSEEK_MODELS,
            default => self::GEMINI_MODELS,
        };
    }

    public static function defaultModelForProvider(string $provider): string
    {
        return match (strtolower(trim($provider))) {
            'deepseek' => self::DEFAULT_DEEPSEEK_MODEL,
            default => self::DEFAULT_GEMINI_MODEL,
        };
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function resolveActiveProvider(array $settings): string
    {
        $p = strtolower(trim((string) ($settings['ai_active_provider'] ?? '')));
        return isset(self::PROVIDERS[$p]) ? $p : self::DEFAULT_PROVIDER;
    }

    /**
     * Resolve effective provider: active provider if configured, otherwise fallback to the other configured provider.
     *
     * @param array<string, mixed> $settings
     */
    public static function resolveEffectiveProvider(array $settings): string
    {
        $active = self::resolveActiveProvider($settings);
        if (self::isConfigured($active, $settings)) {
            return $active;
        }
        foreach (array_keys(self::PROVIDERS) as $candidate) {
            if ($candidate !== $active && self::isConfigured($candidate, $settings)) {
                return $candidate;
            }
        }
        return '';
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function resolveApiKey(string $provider, array $settings): string
    {
        $prov = strtolower(trim($provider));
        [$col, $envKey] = self::providerCredentialKeys($prov);
        if ($col === '') {
            return '';
        }

        $stored = (string) ($settings[$col] ?? '');
        if ($stored !== '') {
            $dec = SecretBox::decrypt($stored);
            if ($dec !== '') {
                return $dec;
            }
        }
        $env = getenv($envKey);
        return is_string($env) ? trim($env) : '';
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function isConfigured(string $provider, array $settings): bool
    {
        return self::resolveApiKey($provider, $settings) !== '';
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function apiKeySource(string $provider, array $settings): string
    {
        $prov = strtolower(trim($provider));
        [$col, $envKey] = self::providerCredentialKeys($prov);
        if ($col === '') {
            return 'none';
        }
        $stored = (string) ($settings[$col] ?? '');
        if ($stored !== '' && SecretBox::decrypt($stored) !== '') {
            return 'settings';
        }
        $env = getenv($envKey);
        if (is_string($env) && trim($env) !== '') {
            return 'env';
        }
        return 'none';
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function apiKeyHint(string $provider, array $settings): string
    {
        return SecretBox::maskHint(self::resolveApiKey($provider, $settings));
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function resolveModel(string $provider, array $settings): string
    {
        $prov = strtolower(trim($provider));
        $col = $prov === 'deepseek' ? 'deepseek_model' : 'gemini_model';
        $allowed = self::modelsForProvider($prov);
        $model = trim((string) ($settings[$col] ?? ''));
        return isset($allowed[$model]) ? $model : self::defaultModelForProvider($prov);
    }

    /**
     * Execute a JSON generation request against Gemini Interactions API or DeepSeek Chat Completions.
     *
     * @param array<string, mixed> $settings
     * @param array<string, mixed>|null $jsonSchema Optional JSON schema (used by Gemini structured output).
     * @return array{ok: bool, provider: string, model: string, http_code: int, text: string, json: ?array<string, mixed>, message: string}
     */
    public static function requestJson(
        string $provider,
        string $prompt,
        array $settings,
        ?array $jsonSchema = null,
        int $timeoutSeconds = 25,
        string $overrideKey = '',
        string $overrideModel = ''
    ): array {
        $prov = strtolower(trim($provider));
        if (!isset(self::PROVIDERS[$prov])) {
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => '',
                'http_code' => 0,
                'text' => '',
                'json' => null,
                'message' => 'Provider AI tidak dikenali.',
            ];
        }

        $apiKey = trim($overrideKey) !== '' ? trim($overrideKey) : self::resolveApiKey($prov, $settings);
        $label = self::PROVIDERS[$prov];
        if ($apiKey === '') {
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => '',
                'http_code' => 0,
                'text' => '',
                'json' => null,
                'message' => "API Key {$label} belum diatur di Pengaturan Sistem maupun berkas .env.",
            ];
        }
        if (!function_exists('curl_init')) {
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => '',
                'http_code' => 0,
                'text' => '',
                'json' => null,
                'message' => 'Ekstensi PHP cURL tidak tersedia di server.',
            ];
        }

        $allowedModels = self::modelsForProvider($prov);
        $modelCandidate = trim($overrideModel);
        $model = ($modelCandidate !== '' && isset($allowedModels[$modelCandidate]))
            ? $modelCandidate
            : self::resolveModel($prov, $settings);

        if ($prov === 'deepseek') {
            $endpoint = self::DEEPSEEK_ENDPOINT;
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ];
            $payload = [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Balas HANYA dengan objek JSON yang valid tanpa teks pengantar maupun blok markdown.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'stream' => false,
            ];
            if ($model !== 'deepseek-reasoner') {
                $payload['response_format'] = ['type' => 'json_object'];
            }
        } else {
            $endpoint = self::GEMINI_ENDPOINT;
            $headers = [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
                'Api-Revision: 2026-05-20',
            ];
            $payload = [
                'model' => $model,
                'store' => false,
                'input' => $prompt,
            ];
            if (is_array($jsonSchema) && $jsonSchema !== []) {
                $payload['response_format'] = [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => $jsonSchema,
                ];
            } else {
                $payload['response_format'] = [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                ];
            }
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => max(5, min(60, $timeoutSeconds)),
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $rawResp = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        $ch = null;

        if (!is_string($rawResp) || $rawResp === '') {
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => $model,
                'http_code' => $httpCode,
                'text' => '',
                'json' => null,
                'message' => "Gagal menghubungi layanan {$label}" . ($curlErr !== '' ? ": {$curlErr}" : '.'),
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            error_log("[AiProviderService:{$prov}] HTTP {$httpCode}");
            $hint = match ($httpCode) {
                400 => "Permintaan ke {$label} ditolak (periksa nama model atau format permintaan).",
                401, 403 => "API Key {$label} tidak valid atau tidak memiliki izin.",
                402 => "Saldo / kuota berbayar {$label} tidak mencukupi.",
                404 => "Model {$model} tidak ditemukan pada layanan {$label}.",
                429 => "Batas kuota {$label} sementara tercapai. Coba lagi sebentar.",
                default => "Layanan {$label} mengembalikan kode HTTP {$httpCode}.",
            };
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => $model,
                'http_code' => $httpCode,
                'text' => '',
                'json' => null,
                'message' => $hint,
            ];
        }

        $decoded = json_decode($rawResp, true);
        if (!is_array($decoded)) {
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => $model,
                'http_code' => $httpCode,
                'text' => '',
                'json' => null,
                'message' => "Respons {$label} tidak dapat diurai sebagai JSON.",
            ];
        }

        $text = self::extractTextFromResponse($prov, $decoded);
        $json = self::decodeJsonPayload($text);

        return [
            'ok' => true,
            'provider' => $prov,
            'model' => $model,
            'http_code' => $httpCode,
            'text' => $text,
            'json' => $json,
            'message' => 'OK',
        ];
    }

    /**
     * Test connectivity & latency for a provider (supports unsaved key/model override from Settings UI).
     *
     * @param array<string, mixed> $settings
     * @return array{ok: bool, provider: string, model: string, latency_ms: int, message: string}
     */
    public static function testConnection(
        string $provider,
        array $settings,
        string $overrideKey = '',
        string $overrideModel = ''
    ): array {
        $prov = strtolower(trim($provider));
        $start = microtime(true);
        $res = self::requestJson(
            $prov,
            'Balas tepat dengan objek JSON berikut tanpa penjelasan tambahan: {"status":"ok"}',
            $settings,
            [
                'type' => 'object',
                'properties' => [
                    'status' => ['type' => 'string'],
                ],
                'required' => ['status'],
            ],
            15,
            $overrideKey,
            $overrideModel
        );
        $latencyMs = (int) round((microtime(true) - $start) * 1000);

        if (!$res['ok']) {
            return [
                'ok' => false,
                'provider' => $prov,
                'model' => $res['model'],
                'latency_ms' => $latencyMs,
                'message' => $res['message'],
            ];
        }

        $label = self::PROVIDERS[$prov] ?? ucfirst($prov);
        return [
            'ok' => true,
            'provider' => $prov,
            'model' => $res['model'],
            'latency_ms' => $latencyMs,
            'message' => "Koneksi ke {$label} ({$res['model']}) berhasil dalam {$latencyMs} ms.",
        ];
    }

    /**
     * Extract model text output from either Gemini Interactions API or DeepSeek Chat Completions response.
     *
     * @param array<string, mixed> $apiResponse
     */
    public static function extractTextFromResponse(string $provider, array $apiResponse): string
    {
        $prov = strtolower(trim($provider));
        if ($prov === 'deepseek') {
            $choices = $apiResponse['choices'] ?? null;
            if (is_array($choices) && isset($choices[0]['message']['content'])) {
                return (string) $choices[0]['message']['content'];
            }
            return '';
        }

        // Gemini Interactions API shape
        if (isset($apiResponse['steps']) && is_array($apiResponse['steps'])) {
            for ($i = count($apiResponse['steps']) - 1; $i >= 0; $i--) {
                $step = $apiResponse['steps'][$i];
                if (!is_array($step) || ($step['type'] ?? '') !== 'model_output') {
                    continue;
                }
                $texts = [];
                foreach ($step['content'] ?? [] as $part) {
                    if (is_array($part) && ($part['type'] ?? '') === 'text' && isset($part['text'])) {
                        $texts[] = (string) $part['text'];
                    }
                }
                if ($texts !== []) {
                    return implode('', $texts);
                }
            }
        }
        if (isset($apiResponse['outputs']) && is_array($apiResponse['outputs'])) {
            for ($i = count($apiResponse['outputs']) - 1; $i >= 0; $i--) {
                $out = $apiResponse['outputs'][$i];
                if (is_array($out) && isset($out['text'])) {
                    return (string) $out['text'];
                }
            }
        }
        return '';
    }

    /**
     * Decode JSON payload cleanly (handles optional ```json fences returned by reasoning models).
     *
     * @return array<string, mixed>|null
     */
    public static function decodeJsonPayload(string $text): ?array
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/is', $trimmed, $m) === 1) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $start = strpos($trimmed, '{');
        $end = strrpos($trimmed, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($trimmed, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function providerCredentialKeys(string $provider): array
    {
        return match ($provider) {
            'gemini' => ['gemini_api_key', 'GEMINI_API_KEY'],
            'deepseek' => ['deepseek_api_key', 'DEEPSEEK_API_KEY'],
            default => ['', ''],
        };
    }
}
