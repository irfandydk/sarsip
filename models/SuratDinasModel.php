<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PenomoranModel')) {
    require_once $sarsipRoot . '/models/PenomoranModel.php';
}
if (!class_exists('PengadaanTemplateModel')) {
    require_once $sarsipRoot . '/models/PengadaanTemplateModel.php';
}
if (!class_exists('AdministrasiTokenContract')) {
    require_once $sarsipRoot . '/services/doc_template/AdministrasiTokenContract.php';
}

final class SuratDinasModel extends Model
{
    public const STATUS_VALID = ['draft', 'final'];
    public const SIFAT_OPTIONS = ['Biasa', 'Penting', 'Segera', 'Rahasia', 'Sangat Rahasia', 'Terbatas'];

    /**
     * Core auto-filled token keys handled directly by the Surat Dinas form.
     * Any other {{token}} found in a template renders dynamically under "Variabel Tambahan Template".
     *
     * @return list<string>
     */
    public static function coreTokenKeys(): array
    {
        return (new AdministrasiTokenContract())->allowedTokens();
    }

    /**
     * Recursively scan template blocks for custom {{token}} placeholders not covered by core fields.
     *
     * @param list<array<string, mixed>> $blocks
     * @return list<string>
     */
    public static function extractCustomTokens(array $blocks): array
    {
        $core = array_flip(array_map('strtolower', self::coreTokenKeys()));
        $found = [];
        $walk = static function (mixed $node) use (&$walk, &$found, $core): void {
            if (is_string($node)) {
                if (str_contains($node, '{{') && preg_match_all('/\{\{([^}]+)\}\}/', $node, $m)) {
                    foreach ($m[1] as $rawKey) {
                        $k = strtolower(trim($rawKey));
                        if ($k !== '' && preg_match('/^[a-z][a-z0-9_]{0,59}$/', $k) === 1 && !isset($core[$k])) {
                            $found[$k] = true;
                        }
                    }
                }
                return;
            }
            if (is_array($node)) {
                foreach ($node as $v) {
                    $walk($v);
                }
            }
        };
        $walk($blocks);
        return array_keys($found);
    }

    /**
     * Detect whether a template uses pegawai_list repeater or any pegawai_* token.
     *
     * @param list<array<string, mixed>> $blocks
     */
    public static function templateUsesPegawai(array $blocks): bool
    {
        $json = json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        return str_contains($json, '"pegawai_list"') || str_contains($json, '{{pegawai_');
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listFiltered(array $filters = [], int $year = 0): array
    {
        $where = [];
        $params = [];

        if ($year > 0) {
            $where[] = 'YEAR(sd.tgl_surat) = ?';
            $params[] = $year;
        }

        $idTpl = (int) ($filters['id_template'] ?? 0);
        if ($idTpl > 0) {
            $where[] = 'sd.id_template = ?';
            $params[] = $idTpl;
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if (in_array($status, self::STATUS_VALID, true)) {
            $where[] = 'sd.status = ?';
            $params[] = $status;
        }

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(sd.nomor_surat LIKE ? OR sd.perihal LIKE ? OR COALESCE(sd.kepada_yth, \'\') LIKE ? OR COALESCE(pt.nama_dokumen, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = 'SELECT sd.*,
                       pt.kode_dokumen AS template_kode,
                       pt.nama_dokumen AS template_nama,
                       pt.kategori AS template_kategori,
                       jn.nama_jenis AS jenis_naskah_nama,
                       pj.nama_lengkap AS pejabat_nama,
                       pj.jabatan AS pejabat_jabatan
                FROM surat_dinas sd
                LEFT JOIN pengadaan_template pt ON pt.id_template = sd.id_template
                LEFT JOIN master_jenis_naskah jn ON jn.id_jenis = sd.id_jenis_naskah
                LEFT JOIN pejabat pj ON pj.id_pejabat = sd.id_pejabat_ttd';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY sd.tgl_surat DESC, sd.id_surat_dinas DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([$this, 'hydrateRow'], $rows);
    }

    /**
     * @return array{total: int, draft: int, final: int}
     */
    public function statsByYear(int $year = 0): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft,
                       SUM(CASE WHEN status = 'final' THEN 1 ELSE 0 END) AS final
                FROM surat_dinas";
        $params = [];
        if ($year > 0) {
            $sql .= ' WHERE YEAR(tgl_surat) = ?';
            $params[] = $year;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'draft' => (int) ($row['draft'] ?? 0),
            'final' => (int) ($row['final'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT sd.*,
                    pt.kode_dokumen AS template_kode,
                    pt.nama_dokumen AS template_nama,
                    pt.kategori AS template_kategori,
                    jn.nama_jenis AS jenis_naskah_nama,
                    pj.nama_lengkap AS pejabat_nama,
                    pj.jabatan AS pejabat_jabatan
             FROM surat_dinas sd
             LEFT JOIN pengadaan_template pt ON pt.id_template = sd.id_template
             LEFT JOIN master_jenis_naskah jn ON jn.id_jenis = sd.id_jenis_naskah
             LEFT JOIN pejabat pj ON pj.id_pejabat = sd.id_pejabat_ttd
             WHERE sd.id_surat_dinas = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $this->hydrateRow($row) : null;
    }

    /**
     * Daftar penomoran_surat belum terpakai untuk dropdown pemilih nomor Surat Dinas.
     *
     * @return list<array<string, mixed>>
     */
    public function listUnusedPenomoran(?int $idJenisNaskah = null, int $year = 0, ?int $includePenomoranId = null): array
    {
        $where = ["(jn.grup = 'arsip' OR p.id_penomoran = ?)"];
        $params = [$includePenomoranId ?? 0];

        if ($includePenomoranId !== null && $includePenomoranId > 0) {
            $where[] = '(p.status_terpakai = 0 OR p.id_penomoran = ?)';
            $params[] = $includePenomoranId;
        } else {
            $where[] = 'p.status_terpakai = 0';
        }

        if ($idJenisNaskah !== null && $idJenisNaskah > 0) {
            $where[] = '(jn.id_jenis = ? OR p.id_penomoran = ?)';
            array_push($params, $idJenisNaskah, $includePenomoranId ?? 0);
        }
        if ($year > 0) {
            $where[] = '(YEAR(p.tanggal) = ? OR p.id_penomoran = ?)';
            array_push($params, $year, $includePenomoranId ?? 0);
        }

        $sql = 'SELECT p.id_penomoran, p.nomor_surat, p.tanggal, p.perihal, p.kategori, p.kode_klasifikasi, p.sifat_surat, p.tujuan_surat, jn.id_jenis
                FROM penomoran_surat p
                LEFT JOIN master_jenis_naskah jn ON LOWER(TRIM(jn.nama_jenis)) = LOWER(TRIM(p.kategori))
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY p.tanggal DESC, p.id_penomoran DESC
                LIMIT 200';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $input
     * @throws InvalidArgumentException
     */
    public function create(array $input, int $userId): int
    {
        return PenomoranModel::withLockRetry(function () use ($input, $userId): int {
            return $this->transaction(fn (PDO $db): int => $this->saveInternal($db, 0, $input, $userId));
        });
    }

    /**
     * @param array<string, mixed> $input
     * @throws InvalidArgumentException
     */
    public function update(int $id, array $input, int $userId): bool
    {
        if ($id <= 0) {
            return false;
        }
        return PenomoranModel::withLockRetry(function () use ($id, $input, $userId): bool {
            return $this->transaction(function (PDO $db) use ($id, $input, $userId): bool {
                $this->saveInternal($db, $id, $input, $userId);
                return true;
            });
        });
    }

    /**
     * @param array<string, mixed> $input
     */
    private function saveInternal(PDO $db, int $id, array $input, int $userId): int
    {
        $existing = null;
        if ($id > 0) {
            $eStmt = $db->prepare('SELECT * FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1 FOR UPDATE');
            $eStmt->execute([$id]);
            $existing = $eStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                throw new InvalidArgumentException('Data surat dinas tidak ditemukan.');
            }
        }

        $idTemplate = (int) ($input['id_template'] ?? ($existing['id_template'] ?? 0));
        $tplStmt = $db->prepare("SELECT id_template, modul, kategori, id_jenis_naskah, nama_dokumen FROM pengadaan_template WHERE id_template = ? AND modul = 'administrasi' LIMIT 1");
        $tplStmt->execute([$idTemplate]);
        $tpl = $tplStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($tpl)) {
            throw new InvalidArgumentException('Template surat dinas (modul Administrasi) wajib dipilih.');
        }

        $tglRaw = trim((string) ($input['tgl_surat'] ?? ''));
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tglRaw);
        if ($dt === false || $dt->format('Y-m-d') !== $tglRaw) {
            throw new InvalidArgumentException('Tanggal surat tidak valid (gunakan format YYYY-MM-DD).');
        }

        $perihal = trim((string) ($input['perihal'] ?? ''));
        if ($perihal === '') {
            throw new InvalidArgumentException('Perihal / Tentang surat wajib diisi.');
        }
        $perihal = mb_substr($perihal, 0, 255, 'UTF-8');

        $sifat = trim((string) ($input['sifat_surat'] ?? 'Biasa'));
        if (!in_array($sifat, self::SIFAT_OPTIONS, true)) {
            $sifat = 'Biasa';
        }
        $status = strtolower(trim((string) ($input['status'] ?? 'draft')));
        if (!in_array($status, self::STATUS_VALID, true)) {
            $status = 'draft';
        }

        $idJenis = isset($tpl['id_jenis_naskah']) && $tpl['id_jenis_naskah'] !== null ? (int) $tpl['id_jenis_naskah'] : null;
        if (!empty($input['id_jenis_naskah']) && (int) $input['id_jenis_naskah'] > 0) {
            $idJenis = (int) $input['id_jenis_naskah'];
        }

        $modeNomor = strtolower(trim((string) ($input['mode_nomor'] ?? 'manual')));
        $oldPenId = $existing !== null && !empty($existing['id_penomoran']) ? (int) $existing['id_penomoran'] : null;
        $newPenId = null;
        $nomorSurat = trim((string) ($input['nomor_surat'] ?? ''));
        $kodeKlas = trim((string) ($input['kode_klasifikasi'] ?? ''));

        if ($modeNomor === 'auto') {
            $jenisNama = '';
            if ($idJenis !== null && $idJenis > 0) {
                $jnStmt = $db->prepare('SELECT nama_jenis FROM master_jenis_naskah WHERE id_jenis = ? AND is_active = 1 LIMIT 1');
                $jnStmt->execute([$idJenis]);
                $jenisNama = (string) ($jnStmt->fetchColumn() ?: '');
            }
            if ($jenisNama === '') {
                $jenisNama = trim((string) ($input['jenis_naskah_nama'] ?? ''));
            }
            if ($jenisNama === '') {
                throw new InvalidArgumentException('Jenis naskah aktif tidak terhubung dengan template ini. Pilih mode Input Manual atau pilih Jenis Naskah.');
            }
            if ($kodeKlas === '') {
                throw new InvalidArgumentException('Kode klasifikasi arsip wajib dipilih untuk generate nomor otomatis.');
            }
            $generated = PenomoranModel::generateWithPdo($db, [
                'kategori' => $jenisNama,
                'kode_klasifikasi' => $kodeKlas,
                'tanggal' => $tglRaw,
                'perihal' => $perihal,
                'tujuan_surat' => trim((string) ($input['kepada_yth'] ?? '')),
                'sifat_surat' => $sifat,
            ], $userId);
            $newPenId = (int) ($generated['id_penomoran'] ?? 0);
            $nomorSurat = (string) ($generated['nomor_surat'] ?? '');
            if ($newPenId > 0) {
                $db->prepare('UPDATE penomoran_surat SET status_terpakai = 1 WHERE id_penomoran = ?')->execute([$newPenId]);
            }
        } elseif ($modeNomor === 'pick') {
            $pickId = (int) ($input['id_penomoran'] ?? 0);
            if ($pickId <= 0) {
                throw new InvalidArgumentException('Pilih nomor surat dari daftar penomoran yang tersedia.');
            }
            $pStmt = $db->prepare('SELECT id_penomoran, nomor_surat, kode_klasifikasi, status_terpakai FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1 FOR UPDATE');
            $pStmt->execute([$pickId]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($pRow)) {
                throw new InvalidArgumentException('Nomor surat yang dipilih tidak ditemukan.');
            }
            if ((int) ($pRow['status_terpakai'] ?? 0) === 1 && $pickId !== $oldPenId) {
                throw new InvalidArgumentException('Nomor surat tersebut sudah digunakan oleh dokumen lain.');
            }
            $newPenId = $pickId;
            $nomorSurat = (string) $pRow['nomor_surat'];
            if ($kodeKlas === '') {
                $kodeKlas = (string) ($pRow['kode_klasifikasi'] ?? '');
            }
            $db->prepare('UPDATE penomoran_surat SET status_terpakai = 1 WHERE id_penomoran = ?')->execute([$newPenId]);
        } else {
            $nomorSurat = mb_substr($nomorSurat, 0, 120, 'UTF-8');
        }

        // Normalize pegawai_items [{id_pegawai, keterangan}]
        $pegawaiItems = self::normalizePegawaiItems($input['pegawai_items'] ?? ($input['pegawai_ids_json'] ?? []));
        $pegawaiJson = json_encode($pegawaiItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // Normalize extra_tokens
        $extraTokens = self::normalizeExtraTokens($input['extra_tokens'] ?? []);
        $extraJson = json_encode($extraTokens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $idPejabat = isset($input['id_pejabat_ttd']) && (int) $input['id_pejabat_ttd'] > 0
            ? (int) $input['id_pejabat_ttd']
            : null;
        if ($idPejabat !== null) {
            $pjChk = $db->prepare('SELECT 1 FROM pejabat WHERE id_pejabat = ? LIMIT 1');
            $pjChk->execute([$idPejabat]);
            if ($pjChk->fetchColumn() === false) {
                $idPejabat = null;
            }
        }

        $actor = $userId > 0 ? $userId : null;
        $values = [
            $idTemplate,
            $idJenis,
            $newPenId,
            $nomorSurat,
            mb_substr($kodeKlas, 0, 40, 'UTF-8'),
            $sifat,
            $tglRaw,
            $perihal,
            mb_substr(trim((string) ($input['lampiran'] ?? '-')) ?: '-', 0, 120, 'UTF-8'),
            mb_substr(trim((string) ($input['tempat_surat'] ?? 'Kendari')) ?: 'Kendari', 0, 120, 'UTF-8'),
            self::nullIfEmpty($input['kepada_yth'] ?? null),
            self::nullIfEmpty($input['alamat_tujuan'] ?? null, 255),
            self::nullIfEmpty($input['dasar_hukum'] ?? null),
            self::nullIfEmpty($input['untuk_tugas'] ?? null),
            self::nullIfEmpty($input['waktu_pelaksanaan'] ?? null, 255),
            self::nullIfEmpty($input['lokasi_kegiatan'] ?? null, 255),
            self::nullIfEmpty($input['penutup'] ?? null),
            self::nullIfEmpty($input['tembusan'] ?? null),
            $idPejabat,
            self::nullIfEmpty($input['ttd_atas_nama'] ?? null, 180),
            $pegawaiJson,
            $extraJson,
            $status,
        ];

        if ($id > 0) {
            $stmt = $db->prepare(
                'UPDATE surat_dinas SET
                    id_template = ?, id_jenis_naskah = ?, id_penomoran = ?, nomor_surat = ?, kode_klasifikasi = ?,
                    sifat_surat = ?, tgl_surat = ?, perihal = ?, lampiran = ?, tempat_surat = ?,
                    kepada_yth = ?, alamat_tujuan = ?, dasar_hukum = ?, untuk_tugas = ?, waktu_pelaksanaan = ?,
                    lokasi_kegiatan = ?, penutup = ?, tembusan = ?, id_pejabat_ttd = ?, ttd_atas_nama = ?,
                    pegawai_ids_json = ?, extra_tokens_json = ?, status = ?, updated_by = ?, updated_at = NOW()
                 WHERE id_surat_dinas = ?'
            );
            $stmt->execute(array_merge($values, [$actor, $id]));
            $resultId = $id;
        } else {
            $stmt = $db->prepare(
                'INSERT INTO surat_dinas (
                    id_template, id_jenis_naskah, id_penomoran, nomor_surat, kode_klasifikasi,
                    sifat_surat, tgl_surat, perihal, lampiran, tempat_surat,
                    kepada_yth, alamat_tujuan, dasar_hukum, untuk_tugas, waktu_pelaksanaan,
                    lokasi_kegiatan, penutup, tembusan, id_pejabat_ttd, ttd_atas_nama,
                    pegawai_ids_json, extra_tokens_json, status, created_by, updated_by
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array_merge($values, [$actor, $actor]));
            $resultId = (int) $db->lastInsertId();
        }

        // Release previously linked number if switched away and no other module references it
        if ($oldPenId !== null && $oldPenId !== $newPenId) {
            self::releasePenomoranIfUnused($db, $oldPenId);
        }

        return $resultId;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        return $this->transaction(static function (PDO $db) use ($id): bool {
            $stmt = $db->prepare('SELECT id_penomoran FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return false;
            }
            $penId = !empty($row['id_penomoran']) ? (int) $row['id_penomoran'] : null;

            $db->prepare("DELETE FROM document_canvas_drafts WHERE doc_type = 'surat_dinas' AND ref_id = ?")->execute([$id]);
            $del = $db->prepare('DELETE FROM surat_dinas WHERE id_surat_dinas = ?');
            $del->execute([$id]);

            if ($penId !== null) {
                self::releasePenomoranIfUnused($db, $penId);
            }
            return $del->rowCount() > 0;
        });
    }

    public static function releasePenomoranIfUnused(PDO $db, int $idPenomoran): void
    {
        if ($idPenomoran <= 0) {
            return;
        }
        $tables = ['documents', 'pengadaan_dokumen', 'pengadaan_kontrak', 'sppd_perjalanan', 'surat_dinas'];
        $totalRefs = 0;
        foreach ($tables as $tbl) {
            $q = $db->prepare("SELECT COUNT(*) FROM `{$tbl}` WHERE id_penomoran = ?");
            $q->execute([$idPenomoran]);
            $totalRefs += (int) $q->fetchColumn();
        }
        if ($totalRefs === 0) {
            $db->prepare('UPDATE penomoran_surat SET status_terpakai = 0 WHERE id_penomoran = ?')->execute([$idPenomoran]);
        }
    }

    /**
     * @return list<array{id_pegawai: int, keterangan: string}>
     */
    public static function normalizePegawaiItems(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        $seen = [];
        foreach ($raw as $item) {
            $pid = 0;
            $ket = '';
            if (is_array($item)) {
                $pid = (int) ($item['id_pegawai'] ?? 0);
                $ket = mb_substr(trim((string) ($item['keterangan'] ?? '')), 0, 120, 'UTF-8');
            } elseif (is_numeric($item)) {
                $pid = (int) $item;
            }
            if ($pid <= 0 || isset($seen[$pid])) {
                continue;
            }
            $seen[$pid] = true;
            $out[] = ['id_pegawai' => $pid, 'keterangan' => $ket];
        }
        return $out;
    }

    /**
     * @return array<string, string>
     */
    public static function normalizeExtraTokens(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $k => $v) {
            $key = strtolower(trim((string) $k));
            if ($key === '' || preg_match('/^[a-z][a-z0-9_]{0,59}$/', $key) !== 1) {
                continue;
            }
            $out[$key] = mb_substr(trim((string) $v), 0, 2000, 'UTF-8');
        }
        return $out;
    }

    private static function nullIfEmpty(mixed $val, int $maxLen = 0): ?string
    {
        $s = trim((string) ($val ?? ''));
        if ($s === '') {
            return null;
        }
        return $maxLen > 0 ? mb_substr($s, 0, $maxLen, 'UTF-8') : $s;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateRow(array $row): array
    {
        $row['id_surat_dinas'] = (int) ($row['id_surat_dinas'] ?? 0);
        $row['id_template'] = (int) ($row['id_template'] ?? 0);
        $row['id_jenis_naskah'] = isset($row['id_jenis_naskah']) && $row['id_jenis_naskah'] !== null ? (int) $row['id_jenis_naskah'] : null;
        $row['id_penomoran'] = isset($row['id_penomoran']) && $row['id_penomoran'] !== null ? (int) $row['id_penomoran'] : null;
        $row['id_pejabat_ttd'] = isset($row['id_pejabat_ttd']) && $row['id_pejabat_ttd'] !== null ? (int) $row['id_pejabat_ttd'] : null;
        $row['pegawai_items'] = self::normalizePegawaiItems($row['pegawai_ids_json'] ?? '[]');
        $row['extra_tokens'] = self::normalizeExtraTokens($row['extra_tokens_json'] ?? '{}');
        return $row;
    }
}
