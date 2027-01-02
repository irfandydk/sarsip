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
if (!class_exists('TemplateBlockNormalizer')) {
    require_once $sarsipRoot . '/services/doc_template/TemplateBlockNormalizer.php';
}
if (!class_exists('TemplatePageStyle')) {
    require_once $sarsipRoot . '/services/doc_template/TemplatePageStyle.php';
}
if (!class_exists('SuratDinasDocumentComposer')) {
    require_once $sarsipRoot . '/services/doc_template/SuratDinasDocumentComposer.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}

final class SuratDinasModel extends Model
{
    public const STATUS_VALID = ['draft', 'final'];
    public const SIFAT_OPTIONS = ['Biasa', 'Penting', 'Segera', 'Rahasia', 'Sangat Rahasia', 'Terbatas'];
    public const TTD_MODES = ['basah', 'srikandi', 'qr_esar'];
    public const TTD_SUB_MODES = ['pangkat', 'nip'];

    /**
     * Core auto-filled token keys handled directly by the Surat Dinas form.
     * Any other {{token}} found in a template renders dynamically under "Variabel Tambahan Template".
     *
     * @return list<string>
     */
    public static function coreTokenKeys(): array
    {
        return array_values(array_unique(array_merge(
            (new AdministrasiTokenContract())->allowedTokens(),
            [
                'perihal_upper', 'nama_satker', 'kode_satker',
                'dipa_nomor', 'dipa_tanggal', 'dipa_revisi_ke',
                'ttd_jabatan_line1', 'ttd_jabatan_line2', 'ttd_sub', 'ttd_slot',
                'pegawai_keterangan',
            ]
        )));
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
            $where[] = "(p.status_terpakai = 'belum' OR p.id_penomoran = ?)";
            $params[] = $includePenomoranId;
        } else {
            $where[] = "p.status_terpakai = 'belum'";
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
        $tplStmt = $db->prepare(
            "SELECT id_template, modul, kode_dokumen, kategori, id_jenis_naskah, nama_dokumen, orientation, use_kop, blocks_json, page_style_json
             FROM pengadaan_template WHERE id_template = ? AND modul = 'administrasi' LIMIT 1"
        );
        $tplStmt->execute([$idTemplate]);
        $tpl = $tplStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($tpl)) {
            throw new InvalidArgumentException('Template surat dinas (modul Administrasi) wajib dipilih.');
        }
        $tpl['blocks'] = is_string($tpl['blocks_json'] ?? null) ? (json_decode($tpl['blocks_json'], true) ?: []) : [];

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
                $db->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")->execute([$newPenId]);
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
            if (strtolower(trim((string) ($pRow['status_terpakai'] ?? ''))) === 'sudah' && $pickId !== $oldPenId) {
                throw new InvalidArgumentException('Nomor surat tersebut sudah digunakan oleh dokumen lain.');
            }
            $newPenId = $pickId;
            $nomorSurat = (string) $pRow['nomor_surat'];
            if ($kodeKlas === '') {
                $kodeKlas = (string) ($pRow['kode_klasifikasi'] ?? '');
            }
            $db->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")->execute([$newPenId]);
        } else {
            $nomorSurat = mb_substr($nomorSurat, 0, 120, 'UTF-8');
        }

        // Normalize pegawai_items [{id_pegawai, keterangan, grup, honorarium}]
        $pegawaiItems = self::normalizePegawaiItems($input['pegawai_items'] ?? ($input['pegawai_ids_json'] ?? []));
        $pegawaiJson = json_encode($pegawaiItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // Normalize extra_tokens
        $extraTokens = self::normalizeExtraTokens($input['extra_tokens'] ?? []);
        $extraJson = json_encode($extraTokens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // Normalize structured profile form_payload
        $formPayload = self::normalizeFormPayload($input['form_payload'] ?? ($input['form_payload_json'] ?? []));
        $existingFp = [];
        if ($existing !== null && !empty($existing['form_payload_json']) && is_string($existing['form_payload_json'])) {
            $decFp = json_decode($existing['form_payload_json'], true);
            if (is_array($decFp)) {
                $existingFp = $decFp;
            }
        }
        if (isset($input['uploaded_baa_fotos']) && is_array($input['uploaded_baa_fotos'])) {
            $kept = is_array($formPayload['baa_fotos'] ?? null) ? $formPayload['baa_fotos'] : [];
            $formPayload['baa_fotos'] = array_slice(array_merge($kept, $input['uploaded_baa_fotos']), 0, 8);
        } elseif (!isset($formPayload['baa_fotos']) && isset($existingFp['baa_fotos'])) {
            $formPayload['baa_fotos'] = $existingFp['baa_fotos'];
        }
        $formPayloadJson = json_encode($formPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // TTD mode & sub-mode + unique QR token generation
        $bankMeta = SuratDinasDocumentComposer::templateMetaForCode(
            (string) ($tpl['kode_dokumen'] ?? ''),
            (string) ($tpl['kategori'] ?? ''),
            substr($tglRaw, 0, 4) ?: date('Y')
        );
        $defaultSubMode = (string) ($bankMeta['default_ttd_sub_mode'] ?? 'pangkat');
        $ttdMode = strtolower(trim((string) ($input['ttd_mode'] ?? ($existing['ttd_mode'] ?? 'basah'))));
        if (!in_array($ttdMode, self::TTD_MODES, true)) {
            $ttdMode = 'basah';
        }
        $ttdSubMode = strtolower(trim((string) ($input['ttd_sub_mode'] ?? ($existing['ttd_sub_mode'] ?? $defaultSubMode))));
        if (!in_array($ttdSubMode, self::TTD_SUB_MODES, true)) {
            $ttdSubMode = $defaultSubMode;
        }
        $qrToken = strtolower(trim((string) ($existing['qr_token'] ?? '')));
        if ($ttdMode === 'qr_esar' && preg_match('/^[a-f0-9]{64}$/', $qrToken) !== 1) {
            $qrToken = bin2hex(random_bytes(32));
        }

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
            $ttdMode,
            $ttdSubMode,
            $qrToken !== '' ? $qrToken : null,
            $pegawaiJson,
            $extraJson,
            $formPayloadJson,
            $status,
        ];

        if ($id > 0) {
            $stmt = $db->prepare(
                'UPDATE surat_dinas SET
                    id_template = ?, id_jenis_naskah = ?, id_penomoran = ?, nomor_surat = ?, kode_klasifikasi = ?,
                    sifat_surat = ?, tgl_surat = ?, perihal = ?, lampiran = ?, tempat_surat = ?,
                    kepada_yth = ?, alamat_tujuan = ?, dasar_hukum = ?, untuk_tugas = ?, waktu_pelaksanaan = ?,
                    lokasi_kegiatan = ?, penutup = ?, tembusan = ?, id_pejabat_ttd = ?, ttd_atas_nama = ?,
                    ttd_mode = ?, ttd_sub_mode = ?, qr_token = ?,
                    pegawai_ids_json = ?, extra_tokens_json = ?, form_payload_json = ?, status = ?, updated_by = ?, updated_at = NOW()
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
                    ttd_mode, ttd_sub_mode, qr_token,
                    pegawai_ids_json, extra_tokens_json, form_payload_json, status, created_by, updated_by
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array_merge($values, [$actor, $actor]));
            $resultId = (int) $db->lastInsertId();
        }

        // Persist directly-edited Hybrid Preview blocks when submitted; otherwise compose from DB fields.
        $hybridRaw = isset($input['hybrid_blocks_json']) && is_string($input['hybrid_blocks_json'])
            ? trim($input['hybrid_blocks_json'])
            : '';
        $hybridDecoded = $hybridRaw !== '' ? json_decode($hybridRaw, true) : null;
        $forceResync = ((string) ($input['resync_canvas'] ?? '0')) === '1';

        if (!$forceResync && is_array($hybridDecoded) && array_is_list($hybridDecoded) && $hybridDecoded !== []) {
            $baaFotos = is_array($formPayload['baa_fotos'] ?? null) ? $formPayload['baa_fotos'] : [];
            $finalBlocks = SuratDinasDocumentComposer::finalizeHybridBlocks(
                $hybridDecoded,
                $nomorSurat,
                $resultId,
                $qrToken,
                $baaFotos,
                $perihal
            );
            $psSource = ($existing !== null && (int) ($existing['id_template'] ?? 0) === $idTemplate && !empty($existing['page_style_json']))
                ? (string) $existing['page_style_json']
                : (isset($tpl['page_style_json']) && is_string($tpl['page_style_json']) ? $tpl['page_style_json'] : null);
            $pageStyle = TemplatePageStyle::fromJson(
                $psSource,
                ['orientation' => (string) ($tpl['orientation'] ?? 'portrait'), 'is_pengadaan' => false]
            );
            $pageStyle['has_explicit_style'] = true;
            $pageStyle['exact_spacing'] = true;

            $blocksJson = json_encode($finalBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $styleJson = TemplatePageStyle::toJson($pageStyle);
            $db->prepare(
                'UPDATE surat_dinas SET blocks_json = ?, page_style_json = ?, rev = rev + 1, updated_by = ? WHERE id_surat_dinas = ?'
            )->execute([$blocksJson, $styleJson, $actor, $resultId]);
        } else {
            $shouldCompose = ($id === 0)
                || $forceResync
                || empty($existing['blocks_json']);
            if ($shouldCompose) {
                self::composeAndPersistBlocks($db, $resultId, $tpl, $userId);
            }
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
        $meta = $this->transaction(static function (PDO $db) use ($id): ?array {
            $stmt = $db->prepare('SELECT id_penomoran, form_payload_json, qr_token FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return null;
            }
            $penId = !empty($row['id_penomoran']) ? (int) $row['id_penomoran'] : null;

            $db->prepare("DELETE FROM document_canvas_drafts WHERE doc_type = 'surat_dinas' AND ref_id = ?")->execute([$id]);
            $del = $db->prepare('DELETE FROM surat_dinas WHERE id_surat_dinas = ?');
            $del->execute([$id]);

            if ($penId !== null) {
                self::releasePenomoranIfUnused($db, $penId);
            }
            return [
                'deleted' => $del->rowCount() > 0,
                'form_payload_json' => (string) ($row['form_payload_json'] ?? ''),
                'qr_token' => (string) ($row['qr_token'] ?? ''),
            ];
        });

        if (!is_array($meta) || empty($meta['deleted'])) {
            return false;
        }

        $this->cleanupDeletedFiles($meta['form_payload_json'], $meta['qr_token']);
        return true;
    }

    private function cleanupDeletedFiles(string $formPayloadJson, string $qrToken): void
    {
        if ($formPayloadJson !== '') {
            $payload = json_decode($formPayloadJson, true);
            $fotos = is_array($payload) && is_array($payload['baa_fotos'] ?? null) ? $payload['baa_fotos'] : [];
            $fotoBase = realpath(UPLOADS_DIR . '/surat_dinas_foto');
            if ($fotoBase !== false && is_dir($fotoBase)) {
                $prefix = rtrim($fotoBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                $seen = [];
                foreach ($fotos as $item) {
                    $fn = is_array($item) ? (string) ($item['filename'] ?? '') : (is_string($item) ? $item : '');
                    $fn = trim($fn);
                    if (
                        $fn === ''
                        || isset($seen[$fn])
                        || str_contains($fn, "\0")
                        || str_contains($fn, '/')
                        || str_contains($fn, '\\')
                        || str_contains($fn, '..')
                        || str_starts_with($fn, '.')
                        || basename($fn) !== $fn
                    ) {
                        continue;
                    }
                    $seen[$fn] = true;
                    $chk = $this->db->prepare('SELECT 1 FROM surat_dinas WHERE form_payload_json LIKE ? LIMIT 1');
                    $chk->execute(['%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $fn) . '%']);
                    if ($chk->fetchColumn() !== false) {
                        continue;
                    }
                    $target = realpath($fotoBase . DIRECTORY_SEPARATOR . $fn);
                    if ($target !== false && is_file($target) && str_starts_with($target, $prefix)) {
                        @unlink($target);
                    }
                }
            }
        }

        $cleanToken = strtolower(trim($qrToken));
        if (preg_match('/^[a-f0-9]{64}$/', $cleanToken) === 1) {
            $chk = $this->db->prepare('SELECT 1 FROM surat_dinas WHERE qr_token = ? LIMIT 1');
            $chk->execute([$cleanToken]);
            if ($chk->fetchColumn() === false) {
                $qrBase = realpath(UPLOADS_DIR . '/surat_dinas_qr');
                if ($qrBase !== false && is_dir($qrBase)) {
                    $prefix = rtrim($qrBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                    $qrTarget = realpath($qrBase . DIRECTORY_SEPARATOR . $cleanToken . '.png');
                    if ($qrTarget !== false && is_file($qrTarget) && str_starts_with($qrTarget, $prefix)) {
                        @unlink($qrTarget);
                    }
                }
            }
        }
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
            $db->prepare("UPDATE penomoran_surat SET status_terpakai = 'belum' WHERE id_penomoran = ?")->execute([$idPenomoran]);
        }
    }

    /**
     * Save rich canvas blocks & page style with optimistic concurrency locking (HTTP 409 on stale rev).
     *
     * @param list<mixed> $blocks
     * @param array<string, mixed> $pageStyle
     * @return array{rev: int, blocks: list<array<string, mixed>>, page_style: array<string, mixed>}
     */
    public function saveCanvasBlocks(int $id, array $blocks, array $pageStyle, bool $useKop, int $expectedRev, int $userId): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID surat dinas tidak valid.', 400);
        }
        return $this->transaction(static function (PDO $db) use ($id, $blocks, $pageStyle, $useKop, $expectedRev, $userId): array {
            $stmt = $db->prepare('SELECT rev FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                throw new RuntimeException('Data surat dinas tidak ditemukan.', 404);
            }
            $curRev = (int) ($row['rev'] ?? 0);
            if ($expectedRev !== $curRev) {
                throw new RuntimeException(
                    "Dokumen telah diubah pada tab atau pengguna lain (revisi saat ini: {$curRev}). Muat ulang halaman sebelum menyimpan.",
                    409
                );
            }
            $cleanBlocks = TemplateBlockNormalizer::sanitizeBlocks($blocks);
            if (!$useKop) {
                $cleanBlocks = array_values(array_filter($cleanBlocks, static fn (array $b): bool => ($b['type'] ?? '') !== 'kop'));
            }
            $cleanStyle = TemplatePageStyle::sanitize($pageStyle);
            $cleanStyle['has_explicit_style'] = true;
            $cleanStyle['exact_spacing'] = true;

            $blocksJson = json_encode($cleanBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $styleJson = TemplatePageStyle::toJson($cleanStyle);
            $newRev = $curRev + 1;

            $upd = $db->prepare(
                'UPDATE surat_dinas SET blocks_json = ?, page_style_json = ?, rev = ?, updated_by = ?, updated_at = NOW() WHERE id_surat_dinas = ?'
            );
            $upd->execute([$blocksJson, $styleJson, $newRev, $userId > 0 ? $userId : null, $id]);

            return [
                'rev' => $newRev,
                'blocks' => $cleanBlocks,
                'page_style' => $cleanStyle,
            ];
        });
    }

    /**
     * Re-generate independent canvas blocks from current Surat Dinas DB fields + template.
     *
     * @return array{rev: int, blocks: list<array<string, mixed>>, page_style: array<string, mixed>}
     */
    public function resyncFromForm(int $id, int $userId): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID surat dinas tidak valid.', 400);
        }
        return $this->transaction(static function (PDO $db) use ($id, $userId): array {
            $st = $db->prepare('SELECT id_template, rev FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1 FOR UPDATE');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                throw new RuntimeException('Data surat dinas tidak ditemukan.', 404);
            }
            $tplSt = $db->prepare('SELECT * FROM pengadaan_template WHERE id_template = ? LIMIT 1');
            $tplSt->execute([(int) $row['id_template']]);
            $tpl = $tplSt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($tpl)) {
                throw new RuntimeException('Template induk tidak ditemukan.', 404);
            }
            $tpl['blocks'] = is_string($tpl['blocks_json'] ?? null) ? (json_decode($tpl['blocks_json'], true) ?: []) : [];
            $composed = self::composeAndPersistBlocks($db, $id, $tpl, $userId);
            $revNow = (int) ($db->query('SELECT rev FROM surat_dinas WHERE id_surat_dinas = ' . (int) $id)->fetchColumn() ?: 0);
            return [
                'rev' => $revNow,
                'blocks' => $composed['blocks'],
                'page_style' => $composed['page_style'],
            ];
        });
    }

    /**
     * @param array<string, mixed> $tpl
     * @return array{blocks: list<array<string, mixed>>, page_style: array<string, mixed>}
     */
    private static function composeAndPersistBlocks(PDO $db, int $sdId, array $tpl, int $userId): array
    {
        $rSt = $db->prepare('SELECT * FROM surat_dinas WHERE id_surat_dinas = ? LIMIT 1');
        $rSt->execute([$sdId]);
        $row = $rSt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return ['blocks' => [], 'page_style' => TemplatePageStyle::defaultNew()];
        }
        $row['pegawai_items'] = self::normalizePegawaiItems($row['pegawai_ids_json'] ?? '[]');
        $row['extra_tokens'] = self::normalizeExtraTokens($row['extra_tokens_json'] ?? '{}');
        $row['form_payload'] = self::normalizeFormPayload($row['form_payload_json'] ?? '{}');

        $pejabat = null;
        if (!empty($row['id_pejabat_ttd'])) {
            $pjSt = $db->prepare('SELECT * FROM pejabat WHERE id_pejabat = ? LIMIT 1');
            $pjSt->execute([(int) $row['id_pejabat_ttd']]);
            $found = $pjSt->fetch(PDO::FETCH_ASSOC);
            if (is_array($found)) {
                $pejabat = $found;
            }
        }

        $pegawaiRows = self::loadPegawaiOrdered($db, $row['pegawai_items']);
        $settings = (new AppSettingModel($db))->get();
        $rowYear = (int) (substr((string) ($row['tgl_surat'] ?? ''), 0, 4) ?: date('Y'));
        $dipaCtx = SuratDinasDocumentComposer::loadDipaContext($db, $settings, $rowYear);
        $settings['_dipa_nomor'] = $dipaCtx['dipa_nomor'];
        $settings['_dipa_tanggal'] = $dipaCtx['dipa_tanggal'];
        $settings['_dipa_revisi_ke'] = $dipaCtx['dipa_revisi_ke'];
        $settings['_kode_satker'] = $dipaCtx['kode_satker'];
        $composed = SuratDinasDocumentComposer::compose($tpl, $row, $settings, $pejabat, $pegawaiRows);

        $blocksJson = json_encode($composed['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $styleJson = TemplatePageStyle::toJson($composed['page_style']);

        $upd = $db->prepare(
            'UPDATE surat_dinas SET blocks_json = ?, page_style_json = ?, rev = rev + 1, updated_by = ? WHERE id_surat_dinas = ?'
        );
        $upd->execute([$blocksJson, $styleJson, $userId > 0 ? $userId : null, $sdId]);

        return $composed;
    }

    /**
     * @param list<array<string, mixed>> $pegawaiItems
     * @return list<array<string, mixed>>
     */
    public static function loadPegawaiOrdered(PDO $db, array $pegawaiItems): array
    {
        if ($pegawaiItems === []) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(
            array_map(static fn (array $it): int => (int) ($it['id_pegawai'] ?? 0), $pegawaiItems),
            static fn (int $v): bool => $v > 0
        )));
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $db->prepare(
            "SELECT id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, unit_kerja, tmt_jabatan, status_kepegawaian
             FROM pegawai WHERE id_pegawai IN ({$in})"
        );
        $st->execute($ids);
        $byId = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $pr) {
            $byId[(int) $pr['id_pegawai']] = $pr;
        }
        $out = [];
        foreach ($pegawaiItems as $it) {
            $pid = (int) ($it['id_pegawai'] ?? 0);
            if (!isset($byId[$pid])) {
                continue;
            }
            $pg = $byId[$pid];
            $pg['keterangan'] = (string) ($it['keterangan'] ?? '');
            $pg['grup'] = (string) ($it['grup'] ?? '');
            $pg['honorarium'] = (string) ($it['honorarium'] ?? '');
            $out[] = $pg;
        }
        return $out;
    }

    /**
     * @return list<array{id_pegawai: int, keterangan: string, grup: string, honorarium: string}>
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
            $grup = '';
            $honor = '';
            if (is_array($item)) {
                $pid = (int) ($item['id_pegawai'] ?? 0);
                $ket = mb_substr(trim((string) ($item['keterangan'] ?? '')), 0, 120, 'UTF-8');
                $grup = mb_substr(trim((string) ($item['grup'] ?? '')), 0, 120, 'UTF-8');
                $honor = mb_substr(trim((string) ($item['honorarium'] ?? '')), 0, 40, 'UTF-8');
            } elseif (is_numeric($item)) {
                $pid = (int) $item;
            }
            if ($pid <= 0 || isset($seen[$pid])) {
                continue;
            }
            $seen[$pid] = true;
            $out[] = ['id_pegawai' => $pid, 'keterangan' => $ket, 'grup' => $grup, 'honorarium' => $honor];
        }
        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public static function normalizeFormPayload(mixed $raw): array
    {
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        }
        return is_array($raw) ? $raw : [];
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
        $row['form_payload'] = self::normalizeFormPayload($row['form_payload_json'] ?? '{}');
        $row['blocks'] = is_string($row['blocks_json'] ?? null) && $row['blocks_json'] !== ''
            ? (json_decode($row['blocks_json'], true) ?: [])
            : [];
        $row['page_style'] = is_string($row['page_style_json'] ?? null) && $row['page_style_json'] !== ''
            ? TemplatePageStyle::fromJson($row['page_style_json'], ['is_pengadaan' => false])
            : null;
        $row['ttd_mode'] = in_array((string) ($row['ttd_mode'] ?? 'basah'), self::TTD_MODES, true)
            ? (string) $row['ttd_mode']
            : 'basah';
        $row['ttd_sub_mode'] = in_array((string) ($row['ttd_sub_mode'] ?? 'pangkat'), self::TTD_SUB_MODES, true)
            ? (string) $row['ttd_sub_mode']
            : 'pangkat';
        $row['qr_token'] = (string) ($row['qr_token'] ?? '');
        $row['rev'] = (int) ($row['rev'] ?? 0);
        return $row;
    }
}
