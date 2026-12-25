<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}

final class DocumentCanvasModel extends Model
{
    private const COLUMNS = 'id_draft, doc_type, ref_id, sub_id, text_overrides_json, styles_json, source_hash, rev, updated_by, updated_at';

    /**
     * Find a saved draft by document identity.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $docType, int $refId, int $subId = 0): ?array
    {
        if (!self::isValidIdentity($docType, $refId, $subId)) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ? LIMIT 1'
        );
        $stmt->execute([$docType, $refId, $subId]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        return $this->hydrateRow($row);
    }

    /**
     * Save or update a canvas draft with optimistic concurrency locking (HTTP 409 on revision mismatch).
     *
     * @param array<mixed, mixed> $overrides
     * @param array<mixed, mixed> $styles
     * @return array<string, mixed>
     * @throws RuntimeException with code 409 when $expectedRev does not match DB revision
     */
    public function save(
        string $docType,
        int $refId,
        int $subId,
        array $overrides,
        array $styles,
        string $sourceHash,
        int $expectedRev,
        int $userId
    ): array {
        if (!self::isValidIdentity($docType, $refId, $subId)) {
            throw new InvalidArgumentException('Identitas dokumen tidak valid.', 400);
        }
        if ($expectedRev < 0) {
            throw new InvalidArgumentException('Revisi dokumen tidak valid.', 400);
        }

        $cleanOverrides = DocStyleHelper::sanitizeTextOverrides($overrides);
        $cleanStyles = DocStyleHelper::sanitizeStyles($styles);
        $cleanHash = self::sanitizeSourceHash($sourceHash);

        $overridesJson = json_encode($cleanOverrides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stylesJson = json_encode($cleanStyles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($overridesJson === false || $stylesJson === false) {
            throw new RuntimeException('Gagal mengodekan data draf dokumen.', 500);
        }

        $actorId = $userId > 0 ? $userId : null;

        try {
            return $this->transaction(function (PDO $pdo) use (
                $docType,
                $refId,
                $subId,
                $overridesJson,
                $stylesJson,
                $cleanHash,
                $expectedRev,
                $actorId
            ): array {
                $sel = $pdo->prepare(
                    'SELECT id_draft, rev FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ? FOR UPDATE'
                );
                $sel->execute([$docType, $refId, $subId]);
                $existing = $sel->fetch();

                if (!is_array($existing)) {
                    if ($expectedRev !== 0) {
                        throw new RuntimeException(
                            'Draf tidak ditemukan atau revisi sudah berubah. Muat ulang halaman lalu coba lagi.',
                            409
                        );
                    }

                    $ins = $pdo->prepare(
                        'INSERT INTO document_canvas_drafts (doc_type, ref_id, sub_id, text_overrides_json, styles_json, source_hash, rev, updated_by) '
                        . 'VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
                    );
                    $ins->execute([
                        $docType,
                        $refId,
                        $subId,
                        $overridesJson,
                        $stylesJson,
                        $cleanHash !== '' ? $cleanHash : null,
                        $actorId,
                    ]);
                } else {
                    $currentRev = (int) $existing['rev'];
                    if ($expectedRev !== $currentRev) {
                        throw new RuntimeException(
                            "Draf telah diubah oleh pengguna atau tab lain (revisi saat ini: {$currentRev}). Muat ulang halaman untuk menghindari penimpaan.",
                            409
                        );
                    }

                    $nextRev = $currentRev + 1;
                    $upd = $pdo->prepare(
                        'UPDATE document_canvas_drafts '
                        . 'SET text_overrides_json = ?, styles_json = ?, source_hash = ?, rev = ?, updated_by = ? '
                        . 'WHERE id_draft = ?'
                    );
                    $upd->execute([
                        $overridesJson,
                        $stylesJson,
                        $cleanHash !== '' ? $cleanHash : null,
                        $nextRev,
                        $actorId,
                        (int) $existing['id_draft'],
                    ]);
                }

                $reload = $pdo->prepare(
                    'SELECT ' . self::COLUMNS . ' FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ? LIMIT 1'
                );
                $reload->execute([$docType, $refId, $subId]);
                $saved = $reload->fetch();
                if (!is_array($saved)) {
                    throw new RuntimeException('Gagal membaca ulang draf yang baru disimpan.', 500);
                }

                return $this->hydrateRow($saved);
            });
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new RuntimeException(
                    'Konflik penyimpanan draf bersamaan. Muat ulang halaman lalu coba kembali.',
                    409,
                    $e
                );
            }
            throw $e;
        }
    }

    public function reset(string $docType, int $refId, int $subId = 0): bool
    {
        if (!self::isValidIdentity($docType, $refId, $subId)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'DELETE FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ?'
        );
        $stmt->execute([$docType, $refId, $subId]);
        return $stmt->rowCount() > 0;
    }

    public static function isValidIdentity(string $docType, int $refId, int $subId): bool
    {
        return preg_match('/^[a-z][a-z0-9_]{0,39}$/', $docType) === 1
            && $refId > 0
            && $subId >= 0;
    }

    public static function sanitizeSourceHash(string $hash): string
    {
        $trimmed = trim($hash);
        if ($trimmed === '') {
            return '';
        }
        return preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $trimmed) === 1 ? $trimmed : '';
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateRow(array $row): array
    {
        $rawOverrides = json_decode((string) ($row['text_overrides_json'] ?? '{}'), true);
        $rawStyles = json_decode((string) ($row['styles_json'] ?? '{}'), true);

        return [
            'id_draft' => (int) ($row['id_draft'] ?? 0),
            'doc_type' => (string) ($row['doc_type'] ?? ''),
            'ref_id' => (int) ($row['ref_id'] ?? 0),
            'sub_id' => (int) ($row['sub_id'] ?? 0),
            'overrides' => is_array($rawOverrides) ? DocStyleHelper::sanitizeTextOverrides($rawOverrides) : [],
            'styles' => is_array($rawStyles) ? DocStyleHelper::sanitizeStyles($rawStyles) : ['global' => [], 'elements' => []],
            'source_hash' => (string) ($row['source_hash'] ?? ''),
            'rev' => (int) ($row['rev'] ?? 1),
            'updated_by' => $row['updated_by'] !== null ? (int) $row['updated_by'] : null,
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];
    }
}
