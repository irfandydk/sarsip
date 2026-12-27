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
        'sppd_spd_kolektif',
        'sppd_mandiri',
        'sppd_visum',
        'sppd_uang_saku',
        'sppd_rincian_biaya',
        'sppd_sptjm',
    ];

    public const BUILTIN_DOC_TYPES = [
        'cuti',
        'sppd_spd_kolektif',
        'sppd_mandiri',
        'sppd_visum',
        'sppd_uang_saku',
        'sppd_rincian_biaya',
        'sppd_sptjm',
    ];

    public const DOC_TYPE_LABELS = [
        'cuti' => 'Formulir Cuti Pegawai',
        'sppd_spd_kolektif' => 'SPD Kolektif',
        'sppd_mandiri' => 'Lembar SPD (Mandiri)',
        'sppd_visum' => 'Lembar Visum',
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
        return array_key_exists($docType, self::$handlers)
            || in_array($docType, self::BUILTIN_DOC_TYPES, true);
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
            'kop_judul_baris_1' => (string) ($settings['kop_judul_baris_1'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'),
            'kop_judul_baris_2' => (string) ($settings['kop_judul_baris_2'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN'),
            'kop_judul_baris_3' => (string) ($settings['kop_judul_baris_3'] ?? 'KENDARI'),
            'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? ''),
            'kop_alamat_baris_1' => (string) ($settings['kop_alamat_baris_1'] ?? 'Jl. Kapten Pierre Tendean No. 91'),
            'kop_alamat_baris_2' => (string) ($settings['kop_alamat_baris_2'] ?? 'Kec. Baruga Kota Kendari 93116'),
            'website_instansi' => (string) ($settings['website_instansi'] ?? 'http://www.basarnas.go.id'),
            'telepon_instansi' => (string) ($settings['telepon_instansi'] ?? ''),
            'fax_instansi' => (string) ($settings['fax_instansi'] ?? '(0401) 3196558'),
            'emergency_telp' => (string) ($settings['emergency_telp'] ?? '115'),
            'emergency_fax' => (string) ($settings['emergency_fax'] ?? '-'),
            'email_instansi' => (string) ($settings['email_instansi'] ?? ''),
            'kota_instansi' => (string) ($settings['kota_instansi'] ?? 'Kendari'),
            'logo_path' => self::resolveLogoAssetPath($settings),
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

        // Protect officially issued SPTJM KU.006/... numbers from stale preview-era overrides.
        if ($docType === 'sppd_sptjm' && empty($extra['is_preview']) && array_key_exists('nomor_dokumen', $overrides)) {
            unset($overrides['nomor_dokumen']);
        }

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
        $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        if ($docType === 'cuti') {
            if (!class_exists('CutiModel')) {
                require_once $sarsipRoot . '/models/CutiModel.php';
            }
            self::registerHandler('cuti', static function (int $refId, int $subId, array $settings) use ($conn): array {
                return (new CutiModel($conn))->buildCanvasDocument($refId, $settings);
            });
            return;
        }

        if (str_starts_with($docType, 'sppd_') && in_array($docType, self::BUILTIN_DOC_TYPES, true)) {
            if (!class_exists('SppdModel')) {
                require_once $sarsipRoot . '/models/SppdModel.php';
            }
            if (!class_exists('DateHelper')) {
                require_once $sarsipRoot . '/helpers/DateHelper.php';
            }
            if (!class_exists('TerbilangHelper')) {
                require_once $sarsipRoot . '/helpers/TerbilangHelper.php';
            }
            self::registerHandler($docType, static function (int $refId, int $subId, array $settings) use ($conn, $docType): array {
                return self::buildSppdCanvasDocument($docType, $refId, $subId, $settings, $conn);
            });
        }
    }

    /**
     * Canonical ordered document list for a trip (shared by sppd_detail and doc_canvas navigator).
     *
     * @param array<string, mixed> $trip
     * @return array<int, array<string, mixed>>
     */
    public static function listSppdDocuments(array $trip, bool $includePengikut = false): array
    {
        $idSppd = (int) ($trip['id_sppd'] ?? 0);
        $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
        $kategori = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
        $isJaldisUmum = ($kategori === 'jaldis_umum');
        $hasSptjm = ($trip['sptjm'] !== null);
        $peserta = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];

        $utamaId = 0;
        foreach ($peserta as $p) {
            if (($p['peran'] ?? '') === 'utama') {
                $utamaId = (int) ($p['id_peserta'] ?? 0);
                break;
            }
        }
        if ($utamaId === 0 && isset($peserta[0]['id_peserta'])) {
            $utamaId = (int) $peserta[0]['id_peserta'];
        }

        $items = [];

        if ($jenis === 'mandiri') {
            $items[] = [
                'doc_type' => 'sppd_mandiri',
                'sub_id' => $utamaId,
                'title' => 'Lembar SPD',
                'subtitle' => count($peserta) > 1
                    ? 'Lembar SPD perorangan pegawai utama (A4 Portrait)'
                    : 'Lembar SPD perorangan (A4 Portrait)',
                'requires_sptjm' => false,
            ];
            $items[] = [
                'doc_type' => 'sppd_visum',
                'sub_id' => $utamaId,
                'title' => 'Lembar Visum',
                'subtitle' => 'Lembar pengesahan tiba/berangkat Blok I–VII (A4 Portrait)',
                'requires_sptjm' => false,
            ];
            if ($isJaldisUmum) {
                $items[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => $utamaId,
                    'title' => 'Rincian Biaya Perjalanan Dinas',
                    'subtitle' => 'Lampiran rincian & kuitansi pegawai utama (khusus Jaldis Umum)',
                    'requires_sptjm' => false,
                ];
            }
            $items[] = [
                'doc_type' => 'sppd_rincian_biaya',
                'sub_id' => 0,
                'title' => 'Daftar Nominatif Perjalanan Dinas',
                'subtitle' => 'Format A4 Landscape — rekap peserta yang ikut biaya',
                'requires_sptjm' => false,
            ];
        } else {
            $items[] = [
                'doc_type' => 'sppd_spd_kolektif',
                'sub_id' => 0,
                'title' => 'SPD Kolektif',
                'subtitle' => 'Lampiran SPD kolektif seluruh peserta (A4 Portrait)',
                'requires_sptjm' => false,
            ];
            $items[] = [
                'doc_type' => 'sppd_visum',
                'sub_id' => 0,
                'title' => 'Lembar Visum',
                'subtitle' => 'Lembar pengesahan tiba/berangkat Blok I–VII (A4 Portrait)',
                'requires_sptjm' => false,
            ];
            $items[] = [
                'doc_type' => 'sppd_uang_saku',
                'sub_id' => 0,
                'title' => 'Daftar Penerimaan Uang Saku',
                'subtitle' => 'Nominatif peserta yang ikut biaya beserta rekening',
                'requires_sptjm' => false,
            ];
            $items[] = [
                'doc_type' => 'sppd_rincian_biaya',
                'sub_id' => 0,
                'title' => 'Daftar Nominatif Perjalanan Dinas',
                'subtitle' => 'Format A4 Landscape — rekap peserta yang ikut biaya',
                'requires_sptjm' => false,
            ];
            if ($isJaldisUmum) {
                $items[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => $utamaId,
                    'title' => 'Rincian Biaya Perjalanan Dinas',
                    'subtitle' => 'Perhitungan biaya pegawai utama (khusus Jaldis Umum)',
                    'requires_sptjm' => false,
                ];
            }
        }

        $items[] = [
            'doc_type' => 'sppd_sptjm',
            'sub_id' => 0,
            'title' => 'SPTJM',
            'subtitle' => $hasSptjm
                ? 'Nomor: ' . (string) ($trip['sptjm']['nomor_sptjm'] ?? '')
                : 'Pratinjau — nomor resmi terbit otomatis saat Selesai',
            'requires_sptjm' => false,
        ];

        if ($includePengikut) {
            foreach ($peserta as $p) {
                $pid = (int) ($p['id_peserta'] ?? 0);
                if ($pid <= 0 || $pid === $utamaId) {
                    continue;
                }
                $nama = trim((string) ($p['nama_lengkap'] ?? 'Pengikut'));
                if ($jenis === 'mandiri') {
                    $items[] = [
                        'doc_type' => 'sppd_mandiri',
                        'sub_id' => $pid,
                        'title' => 'Lembar SPD — ' . $nama,
                        'subtitle' => 'Lembar SPD perorangan pengikut (A4 Portrait)',
                        'requires_sptjm' => false,
                    ];
                    $items[] = [
                        'doc_type' => 'sppd_visum',
                        'sub_id' => $pid,
                        'title' => 'Lembar Visum — ' . $nama,
                        'subtitle' => 'Lembar pengesahan tiba/berangkat pengikut (A4 Portrait)',
                        'requires_sptjm' => false,
                    ];
                }
                if ($isJaldisUmum) {
                    $items[] = [
                        'doc_type' => 'sppd_rincian_biaya',
                        'sub_id' => $pid,
                        'title' => 'Rincian Biaya — ' . $nama,
                        'subtitle' => 'Lampiran rincian biaya pengikut (khusus Jaldis Umum)',
                        'requires_sptjm' => false,
                    ];
                }
            }
        }

        return array_map(static function (array $item) use ($idSppd, $hasSptjm): array {
            $dt = (string) $item['doc_type'];
            $sid = (int) $item['sub_id'];
            $handlerReady = self::hasHandler($dt);
            $unlockedByData = !$item['requires_sptjm'] || $hasSptjm;
            $baseCanvas = '?page=doc_canvas&doc_type=' . rawurlencode($dt)
                . '&ref_id=' . $idSppd
                . '&sub_id=' . $sid;
            $item['ready'] = $handlerReady && $unlockedByData;
            $item['handler_ready'] = $handlerReady;
            $item['unlocked'] = $unlockedByData;
            $item['url'] = AppUrlHelper::url($baseCanvas);
            $item['preview_url'] = AppUrlHelper::url($baseCanvas . '&preview=1');
            $item['pdf_url'] = AppUrlHelper::url($baseCanvas . '&preview=1&autodownload=pdf');
            $item['docx_url'] = AppUrlHelper::url(
                '?action=canvas_export_docx&doc_type=' . rawurlencode($dt)
                . '&ref_id=' . $idSppd
                . '&sub_id=' . $sid
            );
            return $item;
        }, $items);
    }

    /**
     * Single-source data contract builder for all 6 E-SPPD Word-Canvas documents.
     * Uses stable id_peserta-based field keys on every repeatable participant row.
     * All E-SPPD documents use A4 Portrait orientation except Daftar Nominatif (Landscape).
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private static function buildSppdCanvasDocument(
        string $docType,
        int $refId,
        int $subId,
        array $settings,
        PDO $conn
    ): array {
        $trip = (new SppdModel($conn))->findDetail($refId);
        if ($trip === null) {
            throw new RuntimeException('Data perjalanan dinas tidak ditemukan.', 404);
        }

        $kota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';
        $namaInstansi = trim((string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan')) ?: 'Badan Nasional Pencarian dan Pertolongan';
        $namaUnit = trim((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari';
        // Normalize legacy typo defensively in case settings contain it
        $namaInstansi = str_ireplace('Pertongan', 'Pertolongan', $namaInstansi);
        $namaUnit = str_ireplace('Pertongan', 'Pertolongan', $namaUnit);

        $logoRel = self::resolveLogoAssetPath($settings);
        $nomorSpt = trim((string) ($trip['nomor_spt'] ?? '-')) ?: '-';
        $nomorSpdDefault = trim((string) ($trip['nomor_spd'] ?? '')) !== '' ? trim((string) $trip['nomor_spd']) : $nomorSpt;
        $tglSpt = (string) ($trip['tgl_spt'] ?? '');
        $tglDikeluarkan = (string) ($trip['tgl_dikeluarkan'] ?? $tglSpt);
        $tglBerangkat = (string) ($trip['tgl_berangkat'] ?? '');
        $tglKembali = (string) ($trip['tgl_kembali'] ?? '');
        $tahun = (int) substr($tglBerangkat !== '' ? $tglBerangkat : SppdModel::todayWita(), 0, 4);
        $kodeAkun = trim((string) ($trip['mak_kode_akun'] ?? '')) ?: trim((string) ($trip['kode_akun_snapshot'] ?? '')) ?: '-';
        $kodeMak = trim((string) ($trip['mak_kode_mak'] ?? '')) ?: '-';

        $sptNama = trim((string) ($trip['pejabat_spt_nama'] ?? '')) ?: (trim((string) ($settings['nama_pimpinan'] ?? '')) ?: '................................');
        $sptNip = trim((string) ($trip['pejabat_spt_nip'] ?? '')) ?: (trim((string) ($settings['nip_pimpinan'] ?? '')) ?: '........................');
        $sptJabatan = trim((string) ($trip['pejabat_spt_jabatan'] ?? '')) ?: (trim((string) ($settings['jabatan_pimpinan'] ?? '')) ?: 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari');

        $ppkNama = trim((string) ($trip['pejabat_ppk_nama'] ?? '')) ?: '................................';
        $ppkNip = trim((string) ($trip['pejabat_ppk_nip'] ?? '')) ?: '........................';
        $ppkJabatanKeu = trim((string) ($trip['pejabat_ppk_jabatan_keuangan'] ?? '')) ?: 'Pejabat Pembuat Komitmen';

        $bendNama = trim((string) ($trip['pejabat_bendahara_nama'] ?? '')) ?: '................................';
        $bendNip = trim((string) ($trip['pejabat_bendahara_nip'] ?? '')) ?: '........................';
        $bendJabatanKeu = trim((string) ($trip['pejabat_bendahara_jabatan_keuangan'] ?? '')) ?: 'Bendahara Pengeluaran';

        $pesertaAll = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];
        $pesertaUtama = $pesertaAll[0] ?? null;
        $pesertaBiaya = array_values(array_filter(
            $pesertaAll,
            static fn (array $p): bool => (int) ($p['ikut_biaya'] ?? 0) === 1
        ));

        $rp = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');
        $rpDec = static fn (float $n): string => 'Rp ' . number_format($n, 2, ',', '.');
        $safeNomorSlug = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nomorSpt) ?: (string) $refId;
        $backUrl = AppUrlHelper::url('?page=sppd_detail&id=' . $refId);

        $commonMeta = [
            'nama_instansi' => $namaInstansi,
            'nama_unit_kerja' => $namaUnit,
            'kota_instansi' => $kota,
            'logo_path' => $logoRel,
            'tahun_anggaran' => $tahun,
            'kode_akun' => $kodeAkun,
            'kode_mak' => $kodeMak,
            'nomor_spt' => $nomorSpt,
        ];

        $formatDateRange = static function (string $start, string $end): string {
            if ($start === '') {
                return '-';
            }
            if ($end === '' || $start === $end) {
                return DateHelper::formatIndo($start);
            }
            return DateHelper::formatIndo($start) . ' s.d. ' . DateHelper::formatIndo($end);
        };

        $formatTanggalLahir = static function (?string $raw): string {
            $s = trim((string) ($raw ?? ''));
            if ($s === '' || $s === '0000-00-00') {
                return '-';
            }
            return DateHelper::formatIndo($s);
        };

        $formatDmy = static function (string $raw): string {
            $s = trim($raw);
            if ($s === '' || $s === '0000-00-00') {
                return '-';
            }
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
            if ($dt instanceof DateTimeImmutable) {
                return $dt->format('d/m/Y');
            }
            return $s;
        };

        $selectedPeserta = null;
        if ($subId > 0) {
            foreach ($pesertaAll as $p) {
                if ((int) ($p['id_peserta'] ?? 0) === $subId) {
                    $selectedPeserta = $p;
                    break;
                }
            }
            if ($selectedPeserta === null) {
                throw new RuntimeException('Data peserta perjalanan dinas tidak ditemukan.', 404);
            }
        }

        // 1. SPD Kolektif (ref. IMG_4815 — A4 Portrait, ejaan baku Pertolongan)
        if ($docType === 'sppd_spd_kolektif') {
            $utamaNama = (string) ($pesertaUtama['nama_lengkap'] ?? '-');
            $utamaNip = (string) ($pesertaUtama['nip'] ?? '-');
            $utamaPangkat = trim((string) ($pesertaUtama['pangkat_golongan'] ?? '')) ?: '-';
            $utamaJabatan = trim((string) ($pesertaUtama['jabatan'] ?? '')) ?: '-';
            $utamaTingkat = trim((string) ($pesertaUtama['tingkat_biaya'] ?? 'C')) ?: 'C';

            $tglDokumenSpd = $tglSpt !== '' ? DateHelper::formatIndo($tglSpt) : DateHelper::formatIndo($tglDikeluarkan);
            $fields = [
                'title' => 'SURAT PERJALANAN DINAS (SPD)',
                'header_instansi' => 'Badan Nasional Pencarian dan Pertolongan',
                'header_unit' => 'Kantor Pencarian dan Pertolongan Kendari',
                'nomor_dokumen' => $nomorSpt,
                'tanggal_dokumen' => $tglDokumenSpd,
                'ppk_label' => $ppkJabatanKeu,
                'pegawai_nama_nip' => $utamaNama . ' / NIP. ' . $utamaNip,
                'pangkat_golongan' => $utamaPangkat,
                'jabatan_instansi' => $utamaJabatan . ' / ' . $namaUnit,
                'tingkat_biaya' => $utamaTingkat,
                'maksud_perjalanan' => trim((string) ($trip['maksud_perjalanan'] ?? '-')) ?: '-',
                'alat_angkutan' => trim((string) ($trip['alat_angkutan'] ?? '-')) ?: '-',
                'tempat_berangkat' => trim((string) ($trip['tempat_berangkat'] ?? $kota)) ?: $kota,
                'tempat_tujuan' => trim((string) ($trip['tempat_tujuan'] ?? '-')) ?: '-',
                'lama_hari' => (int) ($trip['lama_hari'] ?? 1) . ' (' . trim(str_replace('rupiah', '', mb_strtolower(TerbilangHelper::rupiah((int) ($trip['lama_hari'] ?? 1))))) . ') hari',
                'tgl_berangkat' => DateHelper::formatIndo($tglBerangkat),
                'tgl_kembali' => DateHelper::formatIndo($tglKembali),
                'anggaran_instansi' => $namaUnit,
                'anggaran_akun' => $kodeAkun,
                'keterangan_lain' => trim((string) ($trip['keterangan_lain'] ?? '-')) ?: '-',
                'dikeluarkan_di' => $kota,
                'tanggal_dikeluarkan' => DateHelper::formatIndo($tglDikeluarkan),
                'ttd_ppk_jabatan' => $ppkJabatanKeu,
                'ttd_ppk_unit' => $namaUnit,
                'ttd_ppk_nama' => $ppkNama,
                'ttd_ppk_nip' => 'NIP. ' . $ppkNip,
            ];

            foreach ($pesertaAll as $p) {
                $pid = (int) $p['id_peserta'];
                $fields["peserta_{$pid}_nama"] = (string) ($p['nama_lengkap'] ?? '-');
                $fields["peserta_{$pid}_tgl_lahir"] = $formatTanggalLahir($p['tanggal_lahir'] ?? null);
                $fields["peserta_{$pid}_keterangan"] = trim((string) ($p['keterangan'] ?? '')) !== ''
                    ? trim((string) $p['keterangan'])
                    : ((string) ($p['peran'] ?? '') === 'utama' ? 'Ketua Tim' : 'Anggota');
            }

            return [
                'title' => 'SPD Kolektif',
                'back_url' => $backUrl,
                'orientation' => 'portrait',
                'can_edit' => true,
                'partial' => 'keuangan/doc_sheets/spd_kolektif',
                'meta' => array_merge($commonMeta, [
                    'doc_label' => 'SPD Kolektif',
                    'nomor_dokumen' => $nomorSpt,
                    'tanggal_dokumen' => $tglDokumenSpd,
                    'filename' => 'SPD_Kolektif_' . $safeNomorSlug,
                ]),
                'fields' => $fields,
                'extra' => ['trip' => $trip, 'peserta' => $pesertaAll],
            ];
        }

        // 2. Lembar SPD Mandiri (1 .page-sheet — dipisah dari Lembar Visum)
        if ($docType === 'sppd_mandiri') {
            $p = $selectedPeserta ?? $pesertaUtama;
            if ($p === null) {
                throw new RuntimeException('Data pegawai peserta SPPD tidak ditemukan.', 404);
            }
            $pid = (int) $p['id_peserta'];
            $nomorSpdMandiri = trim((string) ($p['nomor_spd_peserta'] ?? '')) !== ''
                ? trim((string) $p['nomor_spd_peserta'])
                : $nomorSpt;
            $tglDokumenMandiri = $tglSpt !== '' ? DateHelper::formatIndo($tglSpt) : DateHelper::formatIndo($tglDikeluarkan);
            $tujuan = trim((string) ($trip['tempat_tujuan'] ?? '-')) ?: '-';
            $berangkat = trim((string) ($trip['tempat_berangkat'] ?? $kota)) ?: $kota;

            $fields = [
                'title' => 'SURAT PERJALANAN DINAS (SPD)',
                'header_instansi' => 'Badan Nasional Pencarian dan Pertolongan',
                'header_unit' => 'Kantor Pencarian dan Pertolongan Kendari',
                'nomor_dokumen' => $nomorSpdMandiri,
                'tanggal_dokumen' => $tglDokumenMandiri,
                'ppk_label' => $ppkJabatanKeu,
                "peserta_{$pid}_nama" => (string) ($p['nama_lengkap'] ?? '-'),
                "peserta_{$pid}_nip" => (string) ($p['nip'] ?? '-'),
                'pangkat_golongan' => trim((string) ($p['pangkat_golongan'] ?? '')) ?: '-',
                'jabatan_instansi' => (trim((string) ($p['jabatan'] ?? '')) ?: '-') . ' / ' . $namaUnit,
                'tingkat_biaya' => trim((string) ($p['tingkat_biaya'] ?? 'C')) ?: 'C',
                'maksud_perjalanan' => trim((string) ($trip['maksud_perjalanan'] ?? '-')) ?: '-',
                'alat_angkutan' => trim((string) ($trip['alat_angkutan'] ?? '-')) ?: '-',
                'tempat_berangkat' => $berangkat,
                'tempat_tujuan' => $tujuan,
                'lama_hari' => (int) ($trip['lama_hari'] ?? 1) . ' (' . trim(str_replace('rupiah', '', mb_strtolower(TerbilangHelper::rupiah((int) ($trip['lama_hari'] ?? 1))))) . ') hari',
                'tgl_berangkat' => DateHelper::formatIndo($tglBerangkat),
                'tgl_kembali' => DateHelper::formatIndo($tglKembali),
                'pengikut_kosong' => '-',
                'anggaran_instansi' => $namaUnit,
                'anggaran_akun' => $kodeAkun,
                'keterangan_lain' => trim((string) ($trip['keterangan_lain'] ?? '-')) ?: '-',
                'dikeluarkan_di' => $kota,
                'tanggal_dikeluarkan' => DateHelper::formatIndo($tglDikeluarkan),
                'ttd_ppk_jabatan' => $ppkJabatanKeu,
                'ttd_ppk_unit' => $namaUnit,
                'ttd_ppk_nama' => $ppkNama,
                'ttd_ppk_nip' => 'NIP. ' . $ppkNip,
            ];

            return [
                'title' => 'Lembar SPD — ' . (string) ($p['nama_lengkap'] ?? ''),
                'back_url' => $backUrl,
                'orientation' => 'portrait',
                'can_edit' => true,
                'partial' => 'keuangan/doc_sheets/sppd_mandiri',
                'meta' => array_merge($commonMeta, [
                    'doc_label' => 'Lembar SPD (Mandiri)',
                    'nomor_dokumen' => $nomorSpdMandiri,
                    'tanggal_dokumen' => $tglDokumenMandiri,
                    'peserta_id' => $pid,
                    'filename' => 'SPD_Mandiri_' . $safeNomorSlug . '_' . $pid,
                ]),
                'fields' => $fields,
                'extra' => ['trip' => $trip, 'peserta' => $p],
            ];
        }

        // 3. Lembar Visum Blok I–VII (1 .page-sheet — tersedia untuk Mandiri maupun Kolektif)
        if ($docType === 'sppd_visum') {
            $p = $selectedPeserta ?? $pesertaUtama;
            $pid = is_array($p) ? (int) ($p['id_peserta'] ?? 0) : 0;
            $nomorVisum = ($subId > 0 && is_array($p) && trim((string) ($p['nomor_spd_peserta'] ?? '')) !== '')
                ? trim((string) $p['nomor_spd_peserta'])
                : $nomorSpt;
            $tujuan = trim((string) ($trip['tempat_tujuan'] ?? '-')) ?: '-';
            $berangkat = trim((string) ($trip['tempat_berangkat'] ?? $kota)) ?: $kota;

            $fields = [
                'nomor_dokumen' => $nomorVisum,
                'visum_1_dari' => $berangkat,
                'visum_1_ke' => $tujuan,
                'visum_1_tanggal' => DateHelper::formatIndo($tglBerangkat),
                'visum_2_tiba_di' => $tujuan,
                'visum_2_tiba_tgl' => DateHelper::formatIndo($tglBerangkat),
                'visum_2_berangkat_dari' => $tujuan,
                'visum_2_ke' => $berangkat,
                'visum_2_berangkat_tgl' => DateHelper::formatIndo($tglKembali),
                'visum_3_tiba_di' => '',
                'visum_3_tiba_tgl' => '',
                'visum_3_berangkat_dari' => '',
                'visum_3_ke' => '',
                'visum_3_berangkat_tgl' => '',
                'visum_4_tiba_di' => '',
                'visum_4_tiba_tgl' => '',
                'visum_4_berangkat_dari' => '',
                'visum_4_ke' => '',
                'visum_4_berangkat_tgl' => '',
                'visum_5_tiba_di' => $berangkat,
                'visum_5_tiba_tgl' => DateHelper::formatIndo($tglKembali),
                'visum_6_catatan' => trim((string) ($trip['keterangan_lain'] ?? '')),
                'ttd_ppk_jabatan' => $ppkJabatanKeu,
                'ttd_ppk_nama' => $ppkNama,
                'ttd_ppk_nip' => 'NIP. ' . $ppkNip,
            ];

            $visumTitle = ($subId > 0 && is_array($p))
                ? ('Lembar Visum — ' . (string) ($p['nama_lengkap'] ?? ''))
                : ('Lembar Visum — ' . $nomorSpt);

            return [
                'title' => $visumTitle,
                'back_url' => $backUrl,
                'orientation' => 'portrait',
                'can_edit' => true,
                'partial' => 'keuangan/doc_sheets/sppd_visum',
                'meta' => array_merge($commonMeta, [
                    'doc_label' => 'Lembar Visum',
                    'nomor_dokumen' => $nomorVisum,
                    'peserta_id' => $pid,
                    'filename' => 'Visum_SPPD_' . $safeNomorSlug . ($subId > 0 ? '_' . $subId : ''),
                ]),
                'fields' => $fields,
                'extra' => ['trip' => $trip, 'peserta' => $p],
            ];
        }

        // 4. Daftar Penerimaan Penggantian Uang Saku (ref. IMG_4814 — excludes ikut_biaya = 0)
        if ($docType === 'sppd_uang_saku') {
            $maksudUpper = mb_strtoupper(trim((string) ($trip['maksud_perjalanan'] ?? '-')), 'UTF-8');
            $totalBiaya = round((float) ($trip['total_biaya'] ?? 0), 2);
            $fields = [
                'ta_label' => (string) $tahun,
                'mata_anggaran' => $kodeAkun,
                'title_line_1' => 'DAFTAR PENERIMAAN PENGGANTIAN UANG SAKU',
                'title_line_2' => 'DALAM RANGKA ' . $maksudUpper,
                'tanggal_kegiatan' => $formatDateRange($tglBerangkat, $tglKembali),
                'sprint_nomor' => $nomorSpt,
                'total_diterima' => $rp($totalBiaya),
                'terbilang' => TerbilangHelper::rupiah($totalBiaya),
                'ttd_kiri_atas' => 'An. Kuasa Pengguna Anggaran',
                'ttd_kiri_jabatan' => $ppkJabatanKeu,
                'ttd_kiri_nama' => $ppkNama,
                'ttd_kiri_nip' => 'NIP. ' . $ppkNip,
                'ttd_kanan_kota_tgl' => $kota . ', ' . DateHelper::formatIndo($tglDikeluarkan),
                'ttd_kanan_jabatan' => mb_strtoupper($bendJabatanKeu, 'UTF-8'),
                'ttd_kanan_nama' => $bendNama,
                'ttd_kanan_nip' => 'NIP. ' . $bendNip,
            ];

            foreach ($pesertaBiaya as $p) {
                $pid = (int) $p['id_peserta'];
                $rek = trim((string) ($p['no_rekening_snapshot'] ?? $p['pegawai_no_rekening'] ?? ''));
                $bank = trim((string) ($p['nama_bank_snapshot'] ?? $p['pegawai_nama_bank'] ?? ''));
                $rekLabel = $rek !== '' ? ($bank !== '' ? "{$rek} ({$bank})" : $rek) : '-';
                $fields["peserta_{$pid}_nama"] = (string) ($p['nama_lengkap'] ?? '-');
                $fields["peserta_{$pid}_nip"] = (string) ($p['nip'] ?? '-');
                $fields["peserta_{$pid}_hari"] = (string) (int) ($p['jumlah_hari'] ?? 0) . ' hari';
                $fields["peserta_{$pid}_tarif"] = $rp((float) ($p['uang_harian_satuan'] ?? 0));
                $fields["peserta_{$pid}_jumlah"] = $rp((float) ($p['total_biaya'] ?? 0));
                $fields["peserta_{$pid}_rekening"] = $rekLabel;
            }

            return [
                'title' => 'Daftar Penerimaan Uang Saku',
                'back_url' => $backUrl,
                'orientation' => 'portrait',
                'can_edit' => true,
                'partial' => 'keuangan/doc_sheets/uang_saku',
                'meta' => array_merge($commonMeta, [
                    'doc_label' => 'Daftar Penerimaan Uang Saku',
                    'nomor_dokumen' => $nomorSpt,
                    'total_biaya' => $totalBiaya,
                    'terbilang' => TerbilangHelper::rupiah($totalBiaya),
                    'filename' => 'Uang_Saku_' . $safeNomorSlug,
                ]),
                'fields' => $fields,
                'extra' => ['trip' => $trip, 'peserta_biaya' => $pesertaBiaya],
            ];
        }

        // 5. Rincian Biaya Perjalanan Dinas (per peserta sub_id>0 OR Daftar Nominatif Gabungan sub_id=0)
        if ($docType === 'sppd_rincian_biaya') {
            $isNominatif = ($subId === 0);
            if ($isNominatif) {
                $kodeSatker = trim((string) ($settings['kode_satker'] ?? '614816')) ?: '-';
                $satkerLabel = mb_strtoupper(trim($namaUnit), 'UTF-8');
                $tujuanLabel = trim((string) ($trip['tempat_tujuan'] ?? '-')) ?: '-';
                $tglBerangkatDmy = $formatDmy($tglBerangkat);
                $tglKembaliDmy = $formatDmy($tglKembali);
                $sumUh = 0.0;
                $sumTransport = 0.0;
                $sumPenginapan = 0.0;
                $sumJumlah = 0.0;

                $fields = [
                    'title' => 'DAFTAR NOMINATIF PERJALANAN DINAS',
                    'kode_satker' => $kodeSatker,
                    'nama_satker' => $satkerLabel,
                    'ttd_kiri_judul' => 'YANG MEMERINTAHKAN PERJALANAN DINAS',
                    'ttd_kiri_an' => 'An. Kuasa Pengguna Anggaran',
                    'ttd_kiri_jabatan' => $ppkJabatanKeu,
                    'ttd_ppk_nama' => $ppkNama,
                    'ttd_ppk_nip' => 'NIP. ' . $ppkNip,
                    'kota_tanggal' => $kota . ', ' . DateHelper::formatIndo($tglDikeluarkan),
                    'ttd_kanan_jabatan' => mb_strtoupper($bendJabatanKeu, 'UTF-8'),
                    'ttd_bendahara_nama' => $bendNama,
                    'ttd_bendahara_nip' => 'NIP. ' . $bendNip,
                ];
                foreach ($pesertaBiaya as $p) {
                    $pid = (int) $p['id_peserta'];
                    $uh = round((float) ($p['uang_harian_total'] ?? 0), 2);
                    $transPlusLain = round((float) ($p['biaya_transport'] ?? 0) + (float) ($p['biaya_lain'] ?? 0), 2);
                    $peng = round((float) ($p['biaya_penginapan'] ?? 0), 2);
                    $tot = round((float) ($p['total_biaya'] ?? 0), 2);
                    $sumUh = round($sumUh + $uh, 2);
                    $sumTransport = round($sumTransport + $transPlusLain, 2);
                    $sumPenginapan = round($sumPenginapan + $peng, 2);
                    $sumJumlah = round($sumJumlah + $tot, 2);

                    $hari = max(1, (int) ($p['jumlah_hari'] ?? $trip['lama_hari'] ?? 1));
                    $pangkat = trim((string) ($p['pangkat_golongan'] ?? '')) ?: '-';
                    $rek = trim((string) ($p['no_rekening_snapshot'] ?? $p['pegawai_no_rekening'] ?? ''));
                    $ketFallback = trim((string) ($p['keterangan'] ?? '')) ?: '-';

                    $fields["peserta_{$pid}_nama"] = (string) ($p['nama_lengkap'] ?? '-');
                    $fields["peserta_{$pid}_pangkat_gol"] = $pangkat;
                    $fields["peserta_{$pid}_tujuan"] = $tujuanLabel;
                    $fields["peserta_{$pid}_tgl_berangkat"] = $tglBerangkatDmy;
                    $fields["peserta_{$pid}_tgl_kembali"] = $tglKembaliDmy;
                    $fields["peserta_{$pid}_lama"] = "{$hari} Hari";
                    $fields["peserta_{$pid}_uang_harian"] = $rp($uh);
                    $fields["peserta_{$pid}_transport"] = $rp($transPlusLain);
                    $fields["peserta_{$pid}_penginapan"] = $rp($peng);
                    $fields["peserta_{$pid}_jumlah"] = $rp($tot);
                    $fields["peserta_{$pid}_keterangan"] = $rek !== '' ? $rek : $ketFallback;
                }
                $fields['total_uang_harian'] = $rp($sumUh);
                $fields['total_transport'] = $rp($sumTransport);
                $fields['total_penginapan'] = $rp($sumPenginapan);
                $fields['total_jumlah'] = $rp($sumJumlah);

                return [
                    'title' => 'Daftar Nominatif Perjalanan Dinas',
                    'back_url' => $backUrl,
                    'orientation' => 'landscape',
                    'can_edit' => true,
                    'partial' => 'keuangan/doc_sheets/rincian_biaya',
                    'meta' => array_merge($commonMeta, [
                        'doc_label' => 'Daftar Nominatif Perjalanan Dinas',
                        'is_nominatif' => true,
                        'nomor_dokumen' => $nomorSpt,
                        'total_biaya' => $sumJumlah,
                        'filename' => 'Daftar_Nominatif_' . $safeNomorSlug,
                    ]),
                    'fields' => $fields,
                    'extra' => [
                        'trip' => $trip,
                        'is_nominatif' => true,
                        'peserta_biaya' => $pesertaBiaya,
                    ],
                ];
            }

            $p = $selectedPeserta;
            $pid = (int) $p['id_peserta'];
            $ikut = (int) ($p['ikut_biaya'] ?? 0) === 1;
            $nomorSpdPeserta = trim((string) ($p['nomor_spd_peserta'] ?? '')) !== ''
                ? trim((string) $p['nomor_spd_peserta'])
                : $nomorSpdDefault;
            $uhTotal = $ikut ? round((float) ($p['uang_harian_total'] ?? 0), 2) : 0.0;
            $penginapan = $ikut ? round((float) ($p['biaya_penginapan'] ?? 0), 2) : 0.0;
            $transport = $ikut ? round((float) ($p['biaya_transport'] ?? 0), 2) : 0.0;
            $lain = $ikut ? round((float) ($p['biaya_lain'] ?? 0), 2) : 0.0;
            $totalP = $ikut ? round((float) ($p['total_biaya'] ?? 0), 2) : 0.0;

            $hari = (int) ($p['jumlah_hari'] ?? 0);
            $uhSatuan = $ikut ? round((float) ($p['uang_harian_satuan'] ?? 0), 2) : 0.0;
            $tglUhRaw = trim((string) ($p['tgl_uang_harian'] ?? ''));
            $tglUh = $tglUhRaw !== ''
                ? $tglUhRaw
                : (($tglBerangkat !== '' && $tglKembali !== '') ? DateHelper::formatRentangTanggalSingkat($tglBerangkat, $tglKembali) : '');
            $uhSatuanFmt = number_format($uhSatuan, 0, ',', '.');
            $uhLabel = "@Rp.{$uhSatuanFmt} X {$hari} hari" . ($tglUh !== '' ? " ( {$tglUh} )" : '');

            $malam = (int) ($p['jumlah_malam'] ?? 0);
            $pengSatuan = $ikut ? round((float) ($p['penginapan_satuan'] ?? 0), 2) : 0.0;
            if ($ikut && $pengSatuan <= 0.0 && $malam > 0 && $penginapan > 0.0) {
                $pengSatuan = round($penginapan / $malam, 2);
            }
            $tglPengRaw = trim((string) ($p['tgl_penginapan'] ?? ''));
            $tglPeng = $tglPengRaw !== ''
                ? $tglPengRaw
                : (($tglBerangkat !== '' && $malam > 0) ? DateHelper::formatRentangPenginapanSingkat($tglBerangkat, $malam) : '');
            $pengSatuanFmt = number_format($pengSatuan, 0, ',', '.');
            $pengLabel = $malam > 0
                ? "@Rp.{$pengSatuanFmt} X {$malam} hari" . ($tglPeng !== '' ? " ( {$tglPeng} )" : '')
                : '-';

            $legs = ($ikut && is_array($p['transport_rincian'] ?? null)) ? array_values($p['transport_rincian']) : [];
            $transportItems = [];
            $fields = [
                'header_instansi_1' => mb_strtoupper('Badan Nasional Pencarian dan Pertolongan', 'UTF-8'),
                'header_instansi_2' => mb_strtoupper('Kantor Pencarian dan Pertolongan Kendari', 'UTF-8'),
                'title' => 'RINCIAN BIAYA PERJALANAN DINAS',
                'nomor_spd_lampiran' => $nomorSpdPeserta,
                'tanggal_spd_lampiran' => DateHelper::formatIndo($tglDikeluarkan),
                'rincian_transport_jml' => $rp($transport),
                'rincian_transport_ket' => '',
                'rincian_uh_rincian' => $uhLabel,
                'rincian_uh_subjml' => $rpDec($uhTotal),
                'rincian_uh_jml' => $rp($uhTotal),
                'rincian_uh_ket' => '',
                'rincian_penginapan_rincian' => $pengLabel,
                'rincian_penginapan_subjml' => $rpDec($penginapan),
                'rincian_penginapan_jml' => $rp($penginapan),
                'rincian_penginapan_ket' => '',
                'total_jumlah' => $rp($totalP),
                'terbilang' => mb_strtoupper(TerbilangHelper::rupiah($totalP), 'UTF-8'),
                'dibayar_sejumlah' => $rp($totalP),
                'ttd_bendahara_jabatan' => $bendJabatanKeu,
                'ttd_bendahara_nama' => $bendNama,
                'ttd_bendahara_nip' => 'NIP. ' . $bendNip,
                'kota_tanggal' => $kota . ', ' . ($tglDikeluarkan !== '' ? DateHelper::formatIndo($tglDikeluarkan) : date('Y')),
                'diterima_sebesar' => $rp($totalP),
                "peserta_{$pid}_nama" => (string) ($p['nama_lengkap'] ?? '-'),
                "peserta_{$pid}_nip" => 'NIP. ' . ((string) ($p['nip'] ?? '-')),
                'rampung_ditetapkan' => $rp($totalP),
                'rampung_semula' => $rp($totalP),
                'rampung_sisa' => 'NIHIL',
                'ttd_ppk_atas_1' => mb_strtoupper('AN. KEPALA KANTOR PENCARIAN', 'UTF-8'),
                'ttd_ppk_atas_2' => mb_strtoupper('DAN PERTOLONGAN KENDARI', 'UTF-8'),
                'ttd_ppk_jabatan' => mb_strtoupper($ppkJabatanKeu, 'UTF-8'),
                'ttd_ppk_nama' => $ppkNama,
                'ttd_ppk_nip' => 'NIP. ' . $ppkNip,
            ];

            if ($legs !== []) {
                foreach ($legs as $idx => $leg) {
                    $ruteTxt = trim((string) ($leg['rute'] ?? ''));
                    $tglLegTxt = trim((string) ($leg['tanggal'] ?? ''));
                    if ($tglLegTxt !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLegTxt) === 1) {
                        $formatted = DateHelper::formatIndoSingkat($tglLegTxt);
                        if ($formatted !== '') {
                            $tglLegTxt = $formatted;
                        }
                    }
                    $nomLeg = (float) ($leg['nominal'] ?? 0);
                    if ($ruteTxt !== '' && $tglLegTxt !== '') {
                        $labelLeg = "{$ruteTxt} ( Tanggal {$tglLegTxt} )";
                    } elseif ($ruteTxt !== '') {
                        $labelLeg = $ruteTxt;
                    } elseif ($tglLegTxt !== '') {
                        $labelLeg = "( Tanggal {$tglLegTxt} )";
                    } else {
                        $labelLeg = 'Biaya Transportasi';
                    }
                    $ruteKey = "trans_{$idx}_rute";
                    $nomKey = "trans_{$idx}_nominal";
                    $fields[$ruteKey] = $labelLeg;
                    $fields[$nomKey] = $rpDec($nomLeg);
                    $transportItems[] = [
                        'idx' => $idx,
                        'rute_key' => $ruteKey,
                        'nom_key' => $nomKey,
                        'rute' => $labelLeg,
                        'nominal' => $nomLeg,
                    ];
                }
            } else {
                $flatLabel = trim((string) ($trip['alat_angkutan'] ?? '')) ?: 'Biaya Transportasi';
                $fields['trans_flat_rute'] = $flatLabel;
                $fields['trans_flat_nominal'] = $rpDec($transport);
            }

            $hasBiayaLain = ($lain > 0.0);
            if ($hasBiayaLain) {
                $fields['rincian_lain_rincian'] = trim((string) ($p['keterangan'] ?? '')) ?: 'Biaya Lain-lain';
                $fields['rincian_lain_subjml'] = $rpDec($lain);
                $fields['rincian_lain_jml'] = $rp($lain);
                $fields['rincian_lain_ket'] = '';
            }

            $metaRincian = array_merge($commonMeta, [
                'doc_label' => 'Rincian Biaya Perjalanan Dinas',
                'is_nominatif' => false,
                'ikut_biaya' => $ikut,
                'peserta_id' => $pid,
                'nomor_dokumen' => $nomorSpdPeserta,
                'total_biaya' => $totalP,
                'filename' => 'Rincian_Biaya_' . $safeNomorSlug . '_' . $pid,
            ]);

            return [
                'title' => 'Rincian Biaya — ' . (string) ($p['nama_lengkap'] ?? ''),
                'back_url' => $backUrl,
                'orientation' => 'portrait',
                'can_edit' => true,
                'partial' => 'keuangan/doc_sheets/rincian_biaya',
                'meta' => $metaRincian,
                'fields' => $fields,
                'source_data' => [
                    'meta' => $metaRincian,
                    'fields' => $fields,
                    'transport_rincian' => $p['transport_rincian'] ?? [],
                    'penginapan_satuan' => (float) ($p['penginapan_satuan'] ?? 0),
                    'tgl_uang_harian' => $p['tgl_uang_harian'] ?? null,
                    'tgl_penginapan' => $p['tgl_penginapan'] ?? null,
                ],
                'extra' => [
                    'trip' => $trip,
                    'is_nominatif' => false,
                    'peserta' => $p,
                    'ikut_biaya' => $ikut,
                    'transport_items' => $transportItems,
                    'has_biaya_lain' => $hasBiayaLain,
                ],
            ];
        }

        // 5. SPTJM (ref. IMG_4813 — verbatim text §9.5; live preview supported before Selesai)
        $sptjm = is_array($trip['sptjm'] ?? null) ? $trip['sptjm'] : null;
        $isPreview = ($sptjm === null);

        if ($isPreview) {
            $tripSptjmTgl = trim((string) ($trip['sptjm_tgl'] ?? ''));
            $tglSptjm = $tripSptjmTgl !== ''
                ? $tripSptjmTgl
                : ($tglDikeluarkan !== '' ? $tglDikeluarkan : SppdModel::todayWita());
            $previewTahun = (int) substr($tglSptjm, 0, 4);
            $previewBulan = (int) substr($tglSptjm, 5, 2);
            $bulanRomawi = ($previewBulan >= 1 && $previewBulan <= 12)
                ? DateHelper::bulanRomawi($previewBulan)
                : DateHelper::bulanRomawi((int) date('n'));
            $kodeKlas = trim((string) ($settings['sptjm_kode_klas'] ?? 'KU.006')) ?: 'KU.006';
            $unitCode = strtoupper(trim((string) ($settings['kode_unit_pencipta'] ?? 'SARKDI'))) ?: 'SARKDI';
            $nomorSptjm = sprintf('%s/[Otomatis saat Selesai]/%s/%s-%d', $kodeKlas, $bulanRomawi, $unitCode, $previewTahun);

            $kodeSatker = trim((string) ($settings['kode_satker'] ?? '')) ?: '-';
            $tglDipa = (string) ($settings['tgl_dipa'] ?? '');
            $nomorDipa = trim((string) ($settings['nomor_dipa'] ?? '')) ?: '-';
            $klasAnggaran = $kodeAkun;
            $makCol = $kodeMak;

            $namaUtama = trim((string) ($trip['nama_utama'] ?? ($pesertaUtama['nama_lengkap'] ?? '')));
            $defaultPenerima = $namaUtama !== ''
                ? (((string) ($trip['jenis_spd'] ?? 'mandiri') === 'kolektif' && count($pesertaAll) > 1) ? $namaUtama . ' Dkk' : $namaUtama)
                : '-';
            $penerimaVal = trim((string) ($trip['sptjm_penerima'] ?? '')) ?: $defaultPenerima;

            $kat = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
            $katLabel = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
            $defaultUraian = sprintf(
                'Pembayaran %s — %s (SPT: %s)',
                $katLabel,
                trim((string) ($trip['maksud_perjalanan'] ?? '')),
                $nomorSpt
            );
            $uraianVal = trim((string) ($trip['sptjm_uraian'] ?? '')) ?: $defaultUraian;

            $grossJumlah = round((float) ($trip['total_biaya'] ?? 0), 2);
            $ppn = round((float) ($trip['sptjm_ppn'] ?? 0), 2);
            $pph = round((float) ($trip['sptjm_pph'] ?? 0), 2);
            $filenameSptjm = 'SPTJM_Preview_' . $safeNomorSlug;
        } else {
            $nomorSptjm = (string) ($sptjm['nomor_sptjm'] ?? '');
            $kodeSatker = trim((string) ($sptjm['kode_satker_snapshot'] ?? '')) ?: (trim((string) ($settings['kode_satker'] ?? '')) ?: '-');
            $tglDipa = trim((string) ($sptjm['tgl_dipa_snapshot'] ?? '')) ?: (string) ($settings['tgl_dipa'] ?? '');
            $nomorDipa = trim((string) ($sptjm['nomor_dipa_snapshot'] ?? '')) ?: (trim((string) ($settings['nomor_dipa'] ?? '')) ?: '-');
            $klasAnggaran = trim((string) ($sptjm['kode_akun_snapshot'] ?? '')) ?: $kodeAkun;
            $makCol = trim((string) ($sptjm['kode_mak_snapshot'] ?? '')) ?: $kodeMak;
            $penerimaVal = (string) ($sptjm['penerima'] ?? '-');
            $uraianVal = (string) ($sptjm['uraian'] ?? '-');
            $grossJumlah = round((float) ($sptjm['jumlah'] ?? 0), 2);
            $ppn = round((float) ($sptjm['ppn'] ?? 0), 2);
            $pph = round((float) ($sptjm['pph'] ?? 0), 2);
            $tglSptjm = (string) ($sptjm['tgl_sptjm'] ?? $tglDikeluarkan);
            $filenameSptjm = 'SPTJM_' . (preg_replace('/[^A-Za-z0-9_-]+/', '_', $nomorSptjm) ?: (string) $refId);
        }

        $tglNoDipa = ($tglDipa !== '' ? DateHelper::formatIndo($tglDipa) . ' / ' : '') . $nomorDipa;
        $namaSatkerUpper = mb_strtoupper($namaUnit, 'UTF-8');

        $fields = [
            'title' => 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK',
            'nomor_dokumen' => $nomorSptjm,
            'nama_satker' => $namaUnit,
            'kode_satker' => $kodeSatker,
            'tgl_nomor_dipa' => $tglNoDipa,
            'klasifikasi_anggaran' => $klasAnggaran,
            'paragraf_pembuka' => "Yang bertanda tangan di bawah ini, Kuasa Pengguna Anggaran Satuan Kerja {$namaSatkerUpper}, menyatakan bahwa saya bertanggung jawab secara formal dan material dan kebenaran perhitungan pemungutan pajak atas segala pembayaran tagihan yang telah kami perintahkan dalam SPM ini dengan rincian sebagai berikut :",
            'row_mak' => $makCol,
            'penerima' => $penerimaVal,
            'uraian' => $uraianVal,
            'jumlah' => $rp($grossJumlah),
            'ppn' => $rp($ppn),
            'pph' => $rp($pph),
            'total_jumlah' => $rp($grossJumlah),
            'total_ppn' => $rp($ppn),
            'total_pph' => $rp($pph),
            'paragraf_penutup_1' => 'Apabila di kemudian hari ditemukan kerugian negara, saya bersedia mengganti sepenuhnya. Adapun bukti-bukti pengeluaran anggaran dan asli setoran pajak (SSP/BPN) tersebut di atas disimpan oleh Pengguna Anggaran / Kuasa Pengguna Anggaran untuk kelengkapan administrasi dan pemeriksaan aparat pengawasan fungsional.',
            'paragraf_penutup_2' => 'Demikian surat pernyataan ini dibuat dengan sebenarnya.',
            'kota_tanggal' => $kota . ', ' . DateHelper::formatIndo($tglSptjm),
            'ttd_kpa' => 'An. Kuasa Pengguna Anggaran',
            'ttd_ppk_jabatan' => $ppkJabatanKeu,
            'ttd_ppk_nama' => $ppkNama,
            'ttd_ppk_nip' => 'NIP. ' . $ppkNip,
        ];

        $metaSptjm = array_merge($commonMeta, [
            'doc_label' => 'SPTJM',
            'nomor_dokumen' => $nomorSptjm,
            'filename' => $filenameSptjm,
            'gross_jumlah' => $grossJumlah,
            'ppn' => $ppn,
            'pph' => $pph,
            'is_preview' => $isPreview,
        ]);

        return [
            'title' => 'Surat Pernyataan Tanggung Jawab Mutlak (SPTJM)',
            'back_url' => $backUrl,
            'orientation' => 'portrait',
            'can_edit' => true,
            'partial' => 'keuangan/doc_sheets/sptjm',
            'meta' => $metaSptjm,
            'fields' => $fields,
            'source_data' => [
                'meta' => $metaSptjm,
                'fields' => $fields,
                'sptjm_penerima' => $trip['sptjm_penerima'] ?? null,
                'sptjm_uraian' => $trip['sptjm_uraian'] ?? null,
                'sptjm_ppn' => (float) ($trip['sptjm_ppn'] ?? 0),
                'sptjm_pph' => (float) ($trip['sptjm_pph'] ?? 0),
                'sptjm_tgl' => $trip['sptjm_tgl'] ?? null,
                'is_preview' => $isPreview,
            ],
            'extra' => ['trip' => $trip, 'sptjm' => $sptjm, 'is_preview' => $isPreview],
        ];
    }

    /**
     * Resolve an existing local logo file path relative to SARSIP_ROOT for PhpWord image embedding.
     *
     * @param array<string, mixed> $settings
     */
    private static function resolveLogoAssetPath(array $settings): string
    {
        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        $candidates = [];
        foreach (['logo', 'logo_path'] as $key) {
            $raw = ltrim(str_replace('\\', '/', trim((string) ($settings[$key] ?? ''))), '/');
            if ($raw !== '' && !str_contains($raw, '..')) {
                $candidates[] = str_starts_with($raw, 'assets/') ? $raw : 'assets/' . $raw;
                $candidates[] = $raw;
            }
        }
        foreach ($candidates as $rel) {
            $abs = $root . '/' . $rel;
            if (is_file($abs) && @getimagesize($abs) !== false) {
                return $rel;
            }
        }
        return '';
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
