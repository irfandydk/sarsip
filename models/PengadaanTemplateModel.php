<?php
declare(strict_types=1);

/**
 * Model katalog & editor redaksi template dokumen Pengadaan (Word-Canvas blok JSON).
 */
final class PengadaanTemplateModel extends Model
{
    private const META_COLUMNS = 'id_template, kode_dokumen, kategori, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, blocks_json, default_blocks_json, updated_by, updated_at';

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        $fase = trim((string) ($filters['fase'] ?? ''));
        if ($fase !== '') {
            $where[] = 'fase = ?';
            $params[] = $fase;
        }

        $kategori = trim((string) ($filters['kategori'] ?? ''));
        if ($kategori !== '') {
            $where[] = 'kategori = ?';
            $params[] = $kategori;
        }

        $kode = strtoupper(trim((string) ($filters['kode_dokumen'] ?? '')));
        if ($kode !== '') {
            $where[] = 'kode_dokumen = ?';
            $params[] = $kode;
        }

        if (isset($filters['is_numbered']) && $filters['is_numbered'] !== '' && $filters['is_numbered'] !== null) {
            $where[] = 'is_numbered = ?';
            $params[] = ((int) $filters['is_numbered']) === 1 ? 1 : 0;
        }

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(kode_dokumen LIKE ? OR nama_dokumen LIKE ? OR fase LIKE ? OR kategori LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = 'SELECT ' . self::META_COLUMNS . ' FROM pengadaan_template';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY urutan ASC, kode_dokumen ASC, FIELD(kategori, 'jasa_lainnya', 'barang', 'konstruksi', 'konsultansi'), id_template ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([$this, 'hydrateRow'], $rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT ' . self::META_COLUMNS . ' FROM pengadaan_template WHERE id_template = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->hydrateRow($row) : null;
    }

    /**
     * Cari template berdasarkan kode dokumen & kategori pengadaan; jatuh ke 'jasa_lainnya' (dasar) jika varian tidak ada.
     *
     * @return array<string, mixed>|null
     */
    public function findByKodeKategori(string $kode, string $kategori): ?array
    {
        $cleanKode = strtoupper(trim($kode));
        $cleanKat = strtolower(trim($kategori));
        if ($cleanKode === '') {
            return null;
        }
        if ($cleanKat === '') {
            $cleanKat = 'jasa_lainnya';
        }

        $stmt = $this->db->prepare(
            'SELECT ' . self::META_COLUMNS . '
             FROM pengadaan_template
             WHERE kode_dokumen = ? AND kategori IN (?, \'jasa_lainnya\')
             ORDER BY CASE WHEN kategori = ? THEN 0 ELSE 1 END
             LIMIT 1'
        );
        $stmt->execute([$cleanKode, $cleanKat, $cleanKat]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->hydrateRow($row) : null;
    }

    /**
     * Tipe blok struktural yang tidak boleh dihapus atau diubah ID/tipenya.
     *
     * @param array<string, mixed> $block
     */
    public static function isStructuralBlock(array $block): bool
    {
        $type = strtolower(trim((string) ($block['type'] ?? '')));
        if (in_array($type, ['kop', 'tanda_tangan', 'foto_grid'], true)) {
            return true;
        }
        if ($type === 'data_table') {
            $source = strtolower(trim((string) ($block['source'] ?? '')));
            return $source !== '' && $source !== 'static';
        }
        return false;
    }

    /**
     * Perbarui blocks_json dengan perlindungan blok struktural:
     *  - ID, type, dan source (untuk data_table dinamis) blok struktural wajib tetap utuh.
     *  - Penambahan/penghapusan baris di dalam daftar/tembusan/ssuk_clauses/sskk_table diizinkan.
     *
     * @param list<array<string, mixed>> $blocks
     * @throws InvalidArgumentException
     */
    public function updateBlocks(int $id, array $blocks, int $userId): bool
    {
        if ($id <= 0) {
            return false;
        }

        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }

        if ($blocks === []) {
            throw new InvalidArgumentException('Daftar blok template tidak boleh kosong.');
        }

        $normalized = [];
        $incomingById = [];
        foreach ($blocks as $idx => $block) {
            if (!is_array($block)) {
                throw new InvalidArgumentException("Blok pada indeks {$idx} harus berupa array.");
            }
            $bId = trim((string) ($block['id'] ?? ''));
            $bType = strtolower(trim((string) ($block['type'] ?? '')));
            if ($bId === '' || $bType === '') {
                throw new InvalidArgumentException("Blok pada indeks {$idx} wajib memiliki id dan type.");
            }
            if (isset($incomingById[$bId])) {
                throw new InvalidArgumentException("ID blok duplikat '{$bId}' tidak diperbolehkan.");
            }
            $block['id'] = $bId;
            $block['type'] = $bType;

            // Normalisasi indeks array pada blok daftar/tembusan/ssuk_clauses/sskk_table
            if (in_array($bType, ['daftar', 'tembusan'], true) && isset($block['items']) && is_array($block['items'])) {
                $block['items'] = array_values($block['items']);
            } elseif ($bType === 'ssuk_clauses') {
                if (isset($block['spk_terms']) && is_array($block['spk_terms'])) {
                    $block['spk_terms'] = array_values($block['spk_terms']);
                }
                if (isset($block['ssuk_items']) && is_array($block['ssuk_items'])) {
                    $block['ssuk_items'] = array_values($block['ssuk_items']);
                }
            } elseif ($bType === 'sskk_table' && isset($block['rows']) && is_array($block['rows'])) {
                $block['rows'] = array_values($block['rows']);
            }

            $incomingById[$bId] = $block;
            $normalized[] = $block;
        }

        foreach ($existing['blocks'] as $existingBlock) {
            if (!is_array($existingBlock) || !self::isStructuralBlock($existingBlock)) {
                continue;
            }
            $reqId = trim((string) ($existingBlock['id'] ?? ''));
            $reqType = strtolower(trim((string) ($existingBlock['type'] ?? '')));
            if ($reqId === '') {
                continue;
            }
            if (!isset($incomingById[$reqId])) {
                throw new InvalidArgumentException("Blok struktural '{$reqId}' ({$reqType}) tidak boleh dihapus atau diubah ID-nya.");
            }
            $inc = $incomingById[$reqId];
            if (($inc['type'] ?? '') !== $reqType) {
                throw new InvalidArgumentException("Tipe blok struktural '{$reqId}' tidak boleh diubah dari '{$reqType}'.");
            }
            if ($reqType === 'data_table') {
                $reqSource = strtolower(trim((string) ($existingBlock['source'] ?? '')));
                $incSource = strtolower(trim((string) ($inc['source'] ?? '')));
                if ($incSource !== $reqSource) {
                    throw new InvalidArgumentException("Sumber data blok struktural '{$reqId}' tidak boleh diubah dari '{$reqSource}'.");
                }
            }
        }

        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $actor = $userId > 0 ? $userId : null;

        $stmt = $this->db->prepare(
            'UPDATE pengadaan_template SET blocks_json = ?, updated_by = ?, updated_at = NOW() WHERE id_template = ?'
        );
        return $stmt->execute([$json, $actor, $id]);
    }

    public function resetToDefault(int $id, int $userId): bool
    {
        if ($id <= 0) {
            return false;
        }

        $chk = $this->db->prepare('SELECT 1 FROM pengadaan_template WHERE id_template = ? LIMIT 1');
        $chk->execute([$id]);
        if ($chk->fetchColumn() === false) {
            return false;
        }

        $actor = $userId > 0 ? $userId : null;
        $stmt = $this->db->prepare(
            'UPDATE pengadaan_template SET blocks_json = default_blocks_json, updated_by = ?, updated_at = NOW() WHERE id_template = ?'
        );
        return $stmt->execute([$actor, $id]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateRow(array $row): array
    {
        $blocks = json_decode((string) ($row['blocks_json'] ?? '[]'), true);
        $defaults = json_decode((string) ($row['default_blocks_json'] ?? '[]'), true);

        return [
            'id_template' => (int) ($row['id_template'] ?? 0),
            'kode_dokumen' => (string) ($row['kode_dokumen'] ?? ''),
            'kategori' => (string) ($row['kategori'] ?? 'jasa_lainnya'),
            'nama_dokumen' => (string) ($row['nama_dokumen'] ?? ''),
            'fase' => (string) ($row['fase'] ?? ''),
            'urutan' => (float) ($row['urutan'] ?? 99),
            'is_numbered' => ((int) ($row['is_numbered'] ?? 0)) === 1,
            'orientation' => (($row['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait',
            'use_kop' => ((int) ($row['use_kop'] ?? 1)) === 1,
            'blocks_json' => (string) ($row['blocks_json'] ?? '[]'),
            'default_blocks_json' => (string) ($row['default_blocks_json'] ?? '[]'),
            'blocks' => is_array($blocks) ? $blocks : [],
            'default_blocks' => is_array($defaults) ? $defaults : [],
            'updated_by' => $row['updated_by'] !== null ? (int) $row['updated_by'] : null,
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];
    }
}
