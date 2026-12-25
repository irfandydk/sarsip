<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('DocumentCanvasModel')) {
    require_once $sarsipRoot . '/models/DocumentCanvasModel.php';
}

final class DocumentCanvasService
{
    public const KNOWN_DOC_TYPES = [
        'cuti',
        'sppd_spt',
        'sppd_spd_kolektif',
        'sppd_mandiri',
        'sppd_uang_saku',
        'sppd_rincian_biaya',
        'sppd_sptjm',
    ];

    public const DOC_TYPE_LABELS = [
        'cuti' => 'Formulir Cuti Pegawai',
        'sppd_spt' => 'Surat Perintah Tugas (SPT)',
        'sppd_spd_kolektif' => 'SPD Kolektif',
        'sppd_mandiri' => 'SPPD Mandiri & Visum',
        'sppd_uang_saku' => 'Daftar Penerimaan Uang Saku',
        'sppd_rincian_biaya' => 'Rincian Biaya Perjalanan Dinas',
        'sppd_sptjm' => 'SPTJM',
    ];

    /**
     * Registry of document data resolver callbacks keyed by doc_type.
     * Signature: fn(int $refId, int $subId, array $settings): array
     *
     * @var array<string, callable>
     */
    private static array $handlers = [];

    public static function registerHandler(string $docType, callable $handler): void
    {
        if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', $docType) !== 1) {
            throw new InvalidArgumentException("Invalid doc_type identifier: {$docType}");
        }
        self::$handlers[$docType] = $handler;
    }

    public static function hasHandler(string $docType): bool
    {
        return array_key_exists($docType, self::$handlers);
    }

    public static function resetHandlers(): void
    {
        self::$handlers = [];
    }

    /**
     * Return allowed roles for a document type (empty array if unknown/disallowed).
     *
     * @return array<int, string>
     */
    public static function allowedRolesForDoc(string $docType): array
    {
        if ($docType === 'cuti') {
            return ['administrator', 'kepegawaian'];
        }
        if (
            str_starts_with($docType, 'sppd_')
            && in_array($docType, self::KNOWN_DOC_TYPES, true)
        ) {
            return ['administrator', 'keuangan'];
        }
        return [];
    }

    /**
     * Enforce authentication and document-level RBAC.
     */
    public static function authorizeDoc(string $docType, int $refId, bool $isApi = false): void
    {
        AuthHelper::requireLogin($isApi);

        $roles = self::allowedRolesForDoc($docType);
        if ($roles === []) {
            Router::renderError(
                403,
                'Jenis Dokumen Tidak Valid',
                'Jenis dokumen yang diminta tidak terdaftar atau tidak diizinkan.',
                $isApi
            );
            return;
        }

        AuthHelper::requireRoles($roles, $isApi);
    }

    /**
     * Resolve document contract merged with saved draft overrides & styles.
     * Preserves overrides even when source_hash changed (sets is_stale=true).
     *
     * @return array<string, mixed>
     */
    public static function resolve(string $docType, int $refId, int $subId = 0, ?PDO $pdo = null): array
    {
        if (!DocumentCanvasModel::isValidIdentity($docType, $refId, $subId)) {
            throw new InvalidArgumentException('Identitas dokumen tidak valid.', 400);
        }

        $conn = $pdo ?? Database::pdo();

        if (!isset(self::$handlers[$docType])) {
            self::ensureBuiltinHandler($docType, $conn);
        }

        if (!isset(self::$handlers[$docType])) {
            throw new RuntimeException("Resolver dokumen untuk tipe '{$docType}' belum terdaftar.", 404);
        }

        $settings = (new AppSettingModel($conn))->get();
        $handler = self::$handlers[$docType];
        $source = $handler($refId, $subId, $settings);

        if (!is_array($source)) {
            throw new RuntimeException("Resolver dokumen '{$docType}' mengembalikan data tidak valid.", 500);
        }

        $meta = is_array($source['meta'] ?? null) ? $source['meta'] : [];
        $meta = array_merge([
            'nama_instansi' => (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
            'nama_unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? ''),
            'telepon_instansi' => (string) ($settings['telepon_instansi'] ?? ''),
            'email_instansi' => (string) ($settings['email_instansi'] ?? ''),
            'kota_instansi' => (string) ($settings['kota_instansi'] ?? 'Kendari'),
            'logo_path' => (string) ($settings['logo_path'] ?? ''),
            'doc_label' => self::DOC_TYPE_LABELS[$docType] ?? strtoupper($docType),
        ], $meta);

        $fields = is_array($source['fields'] ?? null) ? $source['fields'] : [];
        $sections = is_array($source['sections'] ?? null) ? $source['sections'] : [];

        $providedHash = isset($source['source_hash']) && is_string($source['source_hash'])
            ? DocumentCanvasModel::sanitizeSourceHash($source['source_hash'])
            : '';
        $sourceData = is_array($source['source_data'] ?? null)
            ? $source['source_data']
            : ['meta' => $meta, 'fields' => $fields, 'sections' => $sections];
        $sourceHash = $providedHash !== '' ? $providedHash : self::computeSourceHash($sourceData);

        $draft = (new DocumentCanvasModel($conn))->find($docType, $refId, $subId);
        $overrides = $draft !== null ? $draft['overrides'] : [];
        $styles = $draft !== null ? $draft['styles'] : ['global' => [], 'elements' => []];
        $rev = $draft !== null ? (int) $draft['rev'] : 0;
        $savedHash = $draft !== null ? (string) ($draft['source_hash'] ?? '') : '';

        // Non-blocking stale check: NEVER erase overrides when source data changes
        $isStale = ($draft !== null && $savedHash !== '' && !hash_equals($savedHash, $sourceHash));

        $orientation = (($source['orientation'] ?? $meta['orientation'] ?? 'portrait') === 'landscape')
            ? 'landscape'
            : 'portrait';
        $meta['orientation'] = $orientation;

        $title = trim((string) ($source['title'] ?? ($meta['doc_label'] ?? 'Dokumen')));
        $backUrl = trim((string) ($source['back_url'] ?? AppUrlHelper::url('?page=dashboard')));
        $canEdit = array_key_exists('can_edit', $source) ? (bool) $source['can_edit'] : true;
        $partial = isset($source['partial']) && is_string($source['partial']) ? trim($source['partial']) : '';
        $extra = is_array($source['extra'] ?? null) ? $source['extra'] : [];

        return [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => $subId,
            'meta' => $meta,
            'fields' => $fields,
            'sections' => $sections,
            'overrides' => $overrides,
            'styles' => $styles,
            'rev' => $rev,
            'source_hash' => $sourceHash,
            'saved_source_hash' => $savedHash,
            'is_stale' => $isStale,
            'can_edit' => $canEdit,
            'back_url' => $backUrl,
            'title' => $title,
            'orientation' => $orientation,
            'partial' => $partial,
            'extra' => $extra,
            'updated_at' => $draft['updated_at'] ?? null,
            'updated_by' => $draft['updated_by'] ?? null,
        ];
    }

    /**
     * Resolve effective plain-text value for a field (override wins over DB field).
     *
     * @param array<string, mixed> $doc
     */
    public static function fieldValue(array $doc, string $key, string $default = ''): string
    {
        $overrides = is_array($doc['overrides'] ?? null) ? $doc['overrides'] : [];
        if (array_key_exists($key, $overrides)) {
            return (string) $overrides[$key];
        }
        $fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
        if (array_key_exists($key, $fields)) {
            return (string) $fields[$key];
        }
        return $default;
    }

    /**
     * Check whether a field currently has a manual override.
     *
     * @param array<string, mixed> $doc
     */
    public static function isFieldEdited(array $doc, string $key): bool
    {
        $overrides = is_array($doc['overrides'] ?? null) ? $doc['overrides'] : [];
        return array_key_exists($key, $overrides);
    }

    /**
     * Compute a deterministic SHA-256 hash over source document data.
     *
     * @param array<mixed, mixed> $data
     */
    public static function computeSourceHash(array $data): string
    {
        $normalized = self::normalizeForHash($data);
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return hash('sha256', $json === false ? '' : $json);
    }

    private static function ensureBuiltinHandler(string $docType, PDO $conn): void
    {
        if ($docType === 'cuti') {
            $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            if (!class_exists('CutiModel')) {
                require_once $sarsipRoot . '/models/CutiModel.php';
            }
            self::registerHandler('cuti', static function (int $refId, int $subId, array $settings) use ($conn): array {
                return (new CutiModel($conn))->buildCanvasDocument($refId, $settings);
            });
        }
    }

    private static function normalizeForHash(mixed $value): mixed
    {
        if (!is_array($value)) {
            return is_scalar($value) || $value === null ? $value : (string) $value;
        }
        if (array_is_list($value)) {
            return array_map([self::class, 'normalizeForHash'], $value);
        }
        ksort($value);
        $out = [];
        foreach ($value as $k => $v) {
            $out[(string) $k] = self::normalizeForHash($v);
        }
        return $out;
    }
}
