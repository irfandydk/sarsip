<?php
declare(strict_types=1);

/**
 * Model katalog & editor redaksi template dokumen Pengadaan (Word-Canvas blok JSON).
 */
final class PengadaanTemplateModel extends Model
{
    private const META_COLUMNS = 'id_template, modul, kode_dokumen, kategori, id_jenis_naskah, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, is_custom, blocks_json, default_blocks_json, page_style_json, default_page_style_json, updated_by, updated_at';

    /** @var list<string> */
    public const MODUL_VALID = ['pengadaan', 'administrasi'];

    /** @var list<string> */
    public const KATEGORI_VALID = ['jasa_lainnya', 'barang', 'konstruksi', 'konsultansi'];

    /** @var array<string, string> */
    public const KATEGORI_ADMINISTRASI = [
        'surat_perintah' => 'Surat Perintah (SPRIN)',
        'surat_keputusan' => 'Surat Keputusan (SK)',
        'surat_keluar' => 'Surat Keluar / Surat Dinas',
        'nota_dinas' => 'Nota Dinas (ND)',
        'surat_keterangan' => 'Surat Keterangan (SKET)',
        'surat_pengantar' => 'Surat Pengantar (SP)',
        'surat_pernyataan' => 'Surat Pernyataan (PNY)',
        'pengumuman' => 'Pengumuman (PENG)',
        'berita_acara' => 'Berita Acara (BAA)',
        'undangan' => 'Surat Undangan',
        'surat_edaran' => 'Surat Edaran (SE)',
        'surat_tugas' => 'Surat Tugas',
        'lainnya' => 'Surat Dinas Lainnya',
    ];

    /** @var array<string, list<string>> */
    private const KATEGORI_TO_JENIS = [
        'surat_perintah' => ['Surat Perintah', 'SPRIN'],
        'surat_keputusan' => ['Surat Keputusan', 'SK'],
        'surat_keluar' => ['Surat Keluar', 'B'],
        'nota_dinas' => ['Nota Dinas', 'ND'],
        'surat_keterangan' => ['Surat Keterangan', 'SKET'],
        'surat_pengantar' => ['Surat Pengantar', 'SP'],
        'surat_pernyataan' => ['Surat Pernyataan', 'PNY'],
        'pengumuman' => ['Pengumuman', 'PENG'],
        'berita_acara' => ['Berita Acara', 'BAA'],
        'undangan' => ['Undangan', 'UN'],
        'surat_edaran' => ['Surat Edaran', 'SE'],
        'surat_tugas' => ['Surat Perintah', 'SPRIN'],
    ];

    /** @var list<string> */
    public const BLOCK_TYPES_NON_STRUCTURAL = [
        'judul', 'kepala_surat', 'tujuan', 'subjudul', 'pasal', 'paragraf',
        'kv_table', 'info_box_table', 'daftar', 'ketentuan_tab', 'ssuk_clauses',
        'sskk_table', 'kuitansi_header', 'tembusan', 'page_break', 'data_table',
        'rich_paragraph', 'rich_table', 'repeater_table',
    ];

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        $modul = strtolower(trim((string) ($filters['modul'] ?? '')));
        if ($modul !== '' && in_array($modul, self::MODUL_VALID, true)) {
            $where[] = 'modul = ?';
            $params[] = $modul;
        }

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
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function allByModul(string $modul, array $filters = []): array
    {
        $cleanModul = in_array(strtolower(trim($modul)), self::MODUL_VALID, true)
            ? strtolower(trim($modul))
            : 'pengadaan';
        $filters['modul'] = $cleanModul;
        return $this->all($filters);
    }

    public function resolveJenisNaskahId(string $kategoriSlug): ?int
    {
        $slug = strtolower(trim($kategoriSlug));
        $pair = self::KATEGORI_TO_JENIS[$slug] ?? null;
        if ($pair === null) {
            return null;
        }
        [$nama, $kode] = $pair;
        $stmt = $this->db->prepare(
            'SELECT id_jenis FROM master_jenis_naskah
             WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) OR UPPER(TRIM(kode_jenis)) = UPPER(?)
             ORDER BY CASE WHEN LOWER(TRIM(nama_jenis)) = LOWER(?) THEN 0 ELSE 1 END
             LIMIT 1'
        );
        $stmt->execute([$nama, $kode, $nama]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (int) $val : null;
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
             WHERE modul = \'pengadaan\' AND kode_dokumen = ? AND kategori IN (?, \'jasa_lainnya\')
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
     * Perbarui blocks_json (dan opsional page_style_json, use_kop, orientation) dengan perlindungan blok struktural:
     *  - ID, type, dan source (untuk data_table dinamis) blok struktural wajib tetap utuh.
     *  - Blok 'kop' boleh ditambah/dihapus bila $allowKopToggle = true (mengikuti saklar KOP Resmi E-SAR).
     *  - Penambahan/penghapusan baris di dalam daftar/tembusan/ssuk_clauses/sskk_table diizinkan.
     *
     * @param list<array<string, mixed>> $blocks
     * @param array<string, mixed>|null $pageStyle
     * @throws InvalidArgumentException
     */
    public function updateBlocks(int $id, array $blocks, int $userId, ?array $pageStyle = null, bool $allowKopToggle = false, ?bool $useKop = null): bool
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
            if ($allowKopToggle && $reqType === 'kop') {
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

        $sets = ['blocks_json = ?', 'updated_by = ?', 'updated_at = NOW()'];
        $params = [$json, $actor];

        if ($pageStyle !== null) {
            $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            if (!class_exists('TemplatePageStyle')) {
                require_once $sarsipRoot . '/services/doc_template/TemplatePageStyle.php';
            }
            $psClean = TemplatePageStyle::sanitize($pageStyle);
            $sets[] = 'page_style_json = ?';
            $params[] = TemplatePageStyle::toJson($psClean);
            $sets[] = 'orientation = ?';
            $params[] = $psClean['orientation'] === 'landscape' ? 'landscape' : 'portrait';
        }
        if ($useKop !== null) {
            $sets[] = 'use_kop = ?';
            $params[] = $useKop ? 1 : 0;
        }

        $params[] = $id;
        $stmt = $this->db->prepare(
            'UPDATE pengadaan_template SET ' . implode(', ', $sets) . ' WHERE id_template = ?'
        );
        return $stmt->execute($params);
    }

    /**
     * Tambah template kustom baru (is_custom = 1). Bila blocks kosong, gunakan kerangka awal sederhana (K4-H07).
     *
     * @param array<string, mixed> $data
     * @throws InvalidArgumentException
     */
    public function create(array $data, int $userId): int
    {
        $meta = self::validateMeta($data);
        if ($meta['modul'] === 'administrasi' && $meta['id_jenis_naskah'] === null) {
            $meta['id_jenis_naskah'] = $this->resolveJenisNaskahId($meta['kategori']);
        }
        $blocks = $data['blocks'] ?? null;
        if (!is_array($blocks) || $blocks === []) {
            $blocks = self::starterBlocks($meta);
        }
        $json = json_encode(array_values($blocks), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $chk = $this->db->prepare('SELECT id_template FROM pengadaan_template WHERE kode_dokumen = ? AND kategori = ? LIMIT 1');
        $chk->execute([$meta['kode_dokumen'], $meta['kategori']]);
        if ($chk->fetchColumn() !== false) {
            throw new InvalidArgumentException(
                "Template dengan kode {$meta['kode_dokumen']} untuk varian {$meta['kategori']} sudah ada. Gunakan Duplikat/Edit atau pilih kode lain."
            );
        }

        $pageStyleJson = null;
        if (isset($data['page_style']) && is_array($data['page_style'])) {
            $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            if (!class_exists('TemplatePageStyle')) {
                require_once $sarsipRoot . '/services/doc_template/TemplatePageStyle.php';
            }
            $pageStyleJson = TemplatePageStyle::toJson($data['page_style']);
        }

        $stmt = $this->db->prepare(
            'INSERT INTO pengadaan_template
                (modul, kode_dokumen, kategori, id_jenis_naskah, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, is_custom, blocks_json, default_blocks_json, page_style_json, default_page_style_json, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $meta['modul'],
            $meta['kode_dokumen'],
            $meta['kategori'],
            $meta['id_jenis_naskah'],
            $meta['nama_dokumen'],
            $meta['fase'],
            $meta['urutan'],
            $meta['is_numbered'],
            $meta['orientation'],
            $meta['use_kop'],
            $json,
            $json,
            $pageStyleJson,
            $pageStyleJson,
            $userId > 0 ? $userId : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Perbarui metadata template (nama, fase, urutan, bernomor, orientasi, KOP).
     *
     * @param array<string, mixed> $meta
     * @throws InvalidArgumentException
     */
    public function updateMeta(int $id, array $meta, int $userId): bool
    {
        if ($id <= 0) {
            return false;
        }
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }
        $merged = array_merge([
            'modul' => $existing['modul'],
            'kode_dokumen' => $existing['kode_dokumen'],
            'kategori' => $existing['kategori'],
            'id_jenis_naskah' => $existing['id_jenis_naskah'],
            'nama_dokumen' => $existing['nama_dokumen'],
            'fase' => $existing['fase'],
            'urutan' => $existing['urutan'],
            'is_numbered' => $existing['is_numbered'] ? 1 : 0,
            'orientation' => $existing['orientation'],
            'use_kop' => $existing['use_kop'] ? 1 : 0,
        ], $meta);
        $clean = self::validateMeta($merged);
        $stmt = $this->db->prepare(
            'UPDATE pengadaan_template
             SET nama_dokumen = ?, fase = ?, urutan = ?, is_numbered = ?, orientation = ?, use_kop = ?, updated_by = ?, updated_at = NOW()
             WHERE id_template = ?'
        );
        return $stmt->execute([
            $clean['nama_dokumen'],
            $clean['fase'],
            $clean['urutan'],
            $clean['is_numbered'],
            $clean['orientation'],
            $clean['use_kop'],
            $userId > 0 ? $userId : null,
            $id,
        ]);
    }

    /**
     * Duplikat template menjadi template kustom baru dengan kode unik (K4-H07).
     */
    public function duplicate(int $id, int $userId): ?int
    {
        $src = $this->find($id);
        if ($src === null) {
            return null;
        }
        $baseKode = strtoupper((string) $src['kode_dokumen']);
        $kode = null;
        for ($i = 1; $i <= 99; $i++) {
            $suffix = '_D' . $i;
            $cand = substr($baseKode, 0, max(2, 20 - strlen($suffix))) . $suffix;
            $chk = $this->db->prepare('SELECT id_template FROM pengadaan_template WHERE kode_dokumen = ? AND kategori = ? LIMIT 1');
            $chk->execute([$cand, (string) $src['kategori']]);
            if ($chk->fetchColumn() === false) {
                $kode = $cand;
                break;
            }
        }
        if ($kode === null) {
            throw new RuntimeException('Tidak dapat membuat kode duplikat unik untuk template ini.');
        }
        $nama = mb_substr((string) $src['nama_dokumen'] . ' (Salinan)', 0, 200, 'UTF-8');
        $json = json_encode(array_values($src['blocks']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $psJson = ($src['page_style_json'] ?? null) !== null && trim((string) $src['page_style_json']) !== ''
            ? (string) $src['page_style_json']
            : null;
        $stmt = $this->db->prepare(
            'INSERT INTO pengadaan_template
                (modul, kode_dokumen, kategori, id_jenis_naskah, nama_dokumen, fase, urutan, is_numbered, orientation, use_kop, is_custom, blocks_json, default_blocks_json, page_style_json, default_page_style_json, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (string) ($src['modul'] ?? 'pengadaan'),
            $kode,
            (string) $src['kategori'],
            $src['id_jenis_naskah'] ?? null,
            $nama,
            (string) $src['fase'],
            (int) round((float) $src['urutan']) === 0 ? 99 : (float) $src['urutan'] + 1.0,
            !empty($src['is_numbered']) ? 1 : 0,
            (string) $src['orientation'],
            !empty($src['use_kop']) ? 1 : 0,
            $json,
            $json,
            $psJson,
            $psJson,
            $userId > 0 ? $userId : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Hapus template kustom (is_custom=1) beserta draft canvas-nya. Template pabrik ditolak.
     *
     * @throws InvalidArgumentException
     */
    public function deleteCustom(int $id): bool
    {
        $src = $this->find($id);
        if ($src === null) {
            return false;
        }
        if (empty($src['is_custom'])) {
            throw new InvalidArgumentException('Template standar pabrik tidak dapat dihapus. Gunakan Reset ke Standar untuk mengembalikan redaksinya.');
        }
        if (($src['modul'] ?? 'pengadaan') === 'administrasi') {
            $refChk = $this->db->prepare('SELECT COUNT(*) FROM surat_dinas WHERE id_template = ?');
            $refChk->execute([$id]);
            $usedCount = (int) $refChk->fetchColumn();
            if ($usedCount > 0) {
                throw new InvalidArgumentException("Template ini sedang digunakan oleh {$usedCount} Surat Dinas sehingga tidak dapat dihapus.");
            }
        }
        return $this->transaction(static function (PDO $db) use ($id): bool {
            $db->prepare("DELETE FROM document_canvas_drafts WHERE (doc_type IN ('pengadaan_tpl','administrasi_tpl') AND ref_id = ?) OR (doc_type = 'pengadaan_custom' AND sub_id = ?)")->execute([$id, $id]);
            $stmt = $db->prepare('DELETE FROM pengadaan_template WHERE id_template = ? AND is_custom = 1');
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        });
    }

    /**
     * @param array<string, mixed> $raw
     * @return array{modul: string, kode_dokumen: string, kategori: string, id_jenis_naskah: ?int, nama_dokumen: string, fase: string, urutan: float, is_numbered: int, orientation: string, use_kop: int}
     * @throws InvalidArgumentException
     */
    private static function validateMeta(array $raw): array
    {
        $modul = strtolower(trim((string) ($raw['modul'] ?? 'pengadaan')));
        if (!in_array($modul, self::MODUL_VALID, true)) {
            $modul = 'pengadaan';
        }
        $kode = strtoupper(trim((string) ($raw['kode_dokumen'] ?? '')));
        if (preg_match('/^[A-Z0-9][A-Z0-9_]{1,19}$/', $kode) !== 1) {
            throw new InvalidArgumentException('Kode dokumen wajib 2-20 karakter huruf besar/angka/garis bawah (contoh: SPK_C1).');
        }
        $kategori = strtolower(trim((string) ($raw['kategori'] ?? ($modul === 'administrasi' ? 'surat_keluar' : 'jasa_lainnya'))));
        if ($modul === 'administrasi') {
            if (!array_key_exists($kategori, self::KATEGORI_ADMINISTRASI)) {
                throw new InvalidArgumentException('Jenis surat dinas (kategori) tidak valid.');
            }
        } elseif (!in_array($kategori, self::KATEGORI_VALID, true)) {
            throw new InvalidArgumentException('Varian kategori template tidak valid.');
        }
        $idJenis = isset($raw['id_jenis_naskah']) && (int) $raw['id_jenis_naskah'] > 0
            ? (int) $raw['id_jenis_naskah']
            : null;
        $nama = trim((string) ($raw['nama_dokumen'] ?? ''));
        if ($nama === '' || mb_strlen($nama, 'UTF-8') > 200) {
            throw new InvalidArgumentException('Nama dokumen wajib diisi (maksimal 200 karakter).');
        }
        $fase = trim((string) ($raw['fase'] ?? ($modul === 'administrasi' ? 'Administrasi' : 'Persiapan')));
        if ($fase === '') {
            $fase = $modul === 'administrasi' ? 'Administrasi' : 'Persiapan';
        }
        $fase = mb_substr($fase, 0, 40, 'UTF-8');
        $urutan = (float) ($raw['urutan'] ?? 99);
        if (!is_finite($urutan)) {
            $urutan = 99.0;
        }
        $urutan = max(0.0, min(999.0, $urutan));
        $orientation = strtolower(trim((string) ($raw['orientation'] ?? 'portrait')));
        if (!in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }
        $toBit = static function (mixed $v): int {
            if (is_bool($v)) {
                return $v ? 1 : 0;
            }
            $s = strtolower(trim((string) $v));
            return in_array($s, ['1', 'true', 'on', 'yes'], true) ? 1 : 0;
        };

        return [
            'modul' => $modul,
            'kode_dokumen' => $kode,
            'kategori' => $kategori,
            'id_jenis_naskah' => $idJenis,
            'nama_dokumen' => mb_substr($nama, 0, 200, 'UTF-8'),
            'fase' => $fase,
            'urutan' => $urutan,
            'is_numbered' => $toBit($raw['is_numbered'] ?? 1),
            'orientation' => $orientation,
            'use_kop' => $toBit($raw['use_kop'] ?? 1),
        ];
    }

    /**
     * Kerangka blok minimal untuk template baru agar langsung dapat disunting di editor redaksi.
     *
     * @param array<string, mixed> $meta
     * @return list<array<string, mixed>>
     */
    public static function starterBlocks(array $meta): array
    {
        $isAdm = (($meta['modul'] ?? 'pengadaan') === 'administrasi');
        $blocks = [];
        if ((int) ($meta['use_kop'] ?? 1) === 1) {
            $blocks[] = ['id' => 'kop_01', 'type' => 'kop'];
        }
        $blocks[] = [
            'id' => 'judul_02',
            'type' => 'judul',
            'title' => (string) $meta['nama_dokumen'],
            'subtitles' => [],
            'nomor_template' => $isAdm ? 'Nomor: {{nomor_surat}}' : 'Nomor: {{nomor_dokumen}}',
        ];
        $blocks[] = [
            'id' => 'p_03',
            'type' => 'rich_paragraph',
            'align' => 'justify',
            'space_before_pt' => 4.0,
            'space_after_pt' => 6.0,
            'line_height' => 1.15,
            'indent_left_cm' => 0.0,
            'indent_right_cm' => 0.0,
            'first_line_cm' => 0.0,
            'hanging_cm' => 0.0,
            'runs' => [
                ['text' => 'Tuliskan isi dokumen di sini. Gunakan {{token}} untuk data dinamis.', 'bold' => false, 'italic' => false, 'underline' => false],
            ],
        ];
        $blocks[] = [
            'id' => 'ttd_04',
            'type' => 'tanda_tangan',
            'columns' => [
                [
                    'lines' => $isAdm ? ['{{tempat_surat}}, {{tanggal_surat}}', '{{ttd_jabatan}}'] : ['Mengetahui,', 'Pejabat Pembuat Komitmen'],
                    'nama' => $isAdm ? '{{ttd_nama}}' : '{{nama_ppk}}',
                    'nip_or_role' => $isAdm ? 'NIP {{ttd_nip}}' : 'NIP {{nip_ppk}}',
                ],
            ],
        ];
        return $blocks;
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
            'UPDATE pengadaan_template SET blocks_json = default_blocks_json, page_style_json = default_page_style_json, updated_by = ?, updated_at = NOW() WHERE id_template = ?'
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
        $psRaw = isset($row['page_style_json']) && is_string($row['page_style_json']) ? $row['page_style_json'] : null;
        $defPsRaw = isset($row['default_page_style_json']) && is_string($row['default_page_style_json']) ? $row['default_page_style_json'] : null;
        $psArr = ($psRaw !== null && trim($psRaw) !== '') ? json_decode($psRaw, true) : null;

        return [
            'id_template' => (int) ($row['id_template'] ?? 0),
            'modul' => (string) ($row['modul'] ?? 'pengadaan'),
            'kode_dokumen' => (string) ($row['kode_dokumen'] ?? ''),
            'kategori' => (string) ($row['kategori'] ?? 'jasa_lainnya'),
            'id_jenis_naskah' => isset($row['id_jenis_naskah']) && $row['id_jenis_naskah'] !== null ? (int) $row['id_jenis_naskah'] : null,
            'nama_dokumen' => (string) ($row['nama_dokumen'] ?? ''),
            'fase' => (string) ($row['fase'] ?? ''),
            'urutan' => (float) ($row['urutan'] ?? 99),
            'is_numbered' => ((int) ($row['is_numbered'] ?? 0)) === 1,
            'orientation' => (($row['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait',
            'use_kop' => ((int) ($row['use_kop'] ?? 1)) === 1,
            'is_custom' => ((int) ($row['is_custom'] ?? 0)) === 1,
            'blocks_json' => (string) ($row['blocks_json'] ?? '[]'),
            'default_blocks_json' => (string) ($row['default_blocks_json'] ?? '[]'),
            'page_style_json' => $psRaw,
            'default_page_style_json' => $defPsRaw,
            'page_style' => is_array($psArr) ? $psArr : null,
            'blocks' => is_array($blocks) ? $blocks : [],
            'default_blocks' => is_array($defaults) ? $defaults : [],
            'updated_by' => $row['updated_by'] !== null ? (int) $row['updated_by'] : null,
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];
    }
}
