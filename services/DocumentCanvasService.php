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
        'arsip_ba_pemindahan',
        'surat_dinas',
        'administrasi_tpl',
        'sppd_spd_kolektif',
        'sppd_mandiri',
        'sppd_visum',
        'sppd_uang_saku',
        'sppd_rincian_biaya',
        'sppd_sptjm',
        'pengadaan_tpl',
        'pengadaan_custom',
        'pengadaan_kak',
        'pengadaan_hps',
        'pengadaan_upl',
        'pengadaan_spes',
        'pengadaan_bakn',
        'pengadaan_bahpl',
        'pengadaan_sppbj',
        'pengadaan_spk',
        'pengadaan_perj',
        'pengadaan_kwt',
        'pengadaan_ssuk',
        'pengadaan_sskk',
        'pengadaan_spp',
        'pengadaan_spmk',
        'pengadaan_baplk',
        'pengadaan_barp',
        'pengadaan_bapp',
        'pengadaan_bast',
        'pengadaan_bast_kpa',
        'pengadaan_lpp',
        'pengadaan_bap',
        'pengadaan_basta',
    ];

    public const BUILTIN_DOC_TYPES = [
        'cuti',
        'arsip_ba_pemindahan',
        'surat_dinas',
        'administrasi_tpl',
        'sppd_spd_kolektif',
        'sppd_mandiri',
        'sppd_visum',
        'sppd_uang_saku',
        'sppd_rincian_biaya',
        'sppd_sptjm',
        'pengadaan_tpl',
        'pengadaan_custom',
        'pengadaan_kak',
        'pengadaan_hps',
        'pengadaan_upl',
        'pengadaan_spes',
        'pengadaan_bakn',
        'pengadaan_bahpl',
        'pengadaan_sppbj',
        'pengadaan_spk',
        'pengadaan_perj',
        'pengadaan_kwt',
        'pengadaan_ssuk',
        'pengadaan_sskk',
        'pengadaan_spp',
        'pengadaan_spmk',
        'pengadaan_baplk',
        'pengadaan_barp',
        'pengadaan_bapp',
        'pengadaan_bast',
        'pengadaan_bast_kpa',
        'pengadaan_lpp',
        'pengadaan_bap',
        'pengadaan_basta',
    ];

    public const DOC_TYPE_LABELS = [
        'cuti' => 'Formulir Cuti Pegawai',
        'arsip_ba_pemindahan' => 'Berita Acara Pemindahan Arsip',
        'surat_dinas' => 'Surat Dinas',
        'administrasi_tpl' => 'Pratinjau Template Surat Dinas',
        'sppd_spd_kolektif' => 'SPD Kolektif',
        'sppd_mandiri' => 'Lembar SPD (Mandiri)',
        'sppd_visum' => 'Lembar Visum',
        'sppd_uang_saku' => 'Daftar Penerimaan Uang Saku',
        'sppd_rincian_biaya' => 'Rincian Biaya Perjalanan Dinas',
        'sppd_sptjm' => 'SPTJM',
        'pengadaan_tpl' => 'Pratinjau Template Pengadaan',
        'pengadaan_custom' => 'Dokumen Kustom Pengadaan',
        'pengadaan_kak' => 'Kerangka Acuan Kerja (KAK)',
        'pengadaan_hps' => 'Harga Perkiraan Sendiri (HPS)',
        'pengadaan_upl' => 'Undangan Pengadaan Langsung',
        'pengadaan_spes' => 'Surat Pesanan Barang/Jasa',
        'pengadaan_bakn' => 'BA Evaluasi, Klarifikasi & Negosiasi',
        'pengadaan_bahpl' => 'BA Hasil Pengadaan Langsung',
        'pengadaan_sppbj' => 'SPPBJ',
        'pengadaan_spk' => 'Surat Perintah Kerja (SPK)',
        'pengadaan_perj' => 'Surat Perjanjian',
        'pengadaan_kwt' => 'Kuitansi Pengadaan',
        'pengadaan_ssuk' => 'Syarat-Syarat Umum Kontrak (SSUK)',
        'pengadaan_sskk' => 'Syarat-Syarat Khusus Kontrak (SSKK)',
        'pengadaan_spp' => 'Surat Perintah Pengiriman (SPP)',
        'pengadaan_spmk' => 'Surat Perintah Mulai Kerja (SPMK)',
        'pengadaan_baplk' => 'BA Penyerahan Lokasi Kerja',
        'pengadaan_barp' => 'BA Rapat Persiapan Pelaksanaan',
        'pengadaan_bapp' => 'Berita Acara Prestasi/Pemeriksaan',
        'pengadaan_bast' => 'Berita Acara Serah Terima (BAST)',
        'pengadaan_bast_kpa' => 'BAST PPK kepada KPA',
        'pengadaan_lpp' => 'Laporan Pelaksanaan Pekerjaan (LPP)',
        'pengadaan_bap' => 'Berita Acara Pembayaran (BAP)',
        'pengadaan_basta' => 'BA Serah Terima Akhir (FHO)',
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
        if (in_array($docType, ['arsip_ba_pemindahan', 'surat_dinas', 'administrasi_tpl'], true)) {
            return ['administrator', 'admin'];
        }
        if ($docType === 'cuti') {
            return ['administrator', 'kepegawaian'];
        }
        if (
            str_starts_with($docType, 'sppd_')
            && in_array($docType, self::KNOWN_DOC_TYPES, true)
        ) {
            return ['administrator', 'keuangan'];
        }
        if (
            str_starts_with($docType, 'pengadaan_')
            && in_array($docType, self::KNOWN_DOC_TYPES, true)
        ) {
            return ['administrator', 'pengadaan'];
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
        if ($docType === 'arsip_ba_pemindahan') {
            if (!class_exists('ArsipBaCanvasBuilder')) {
                require_once __DIR__ . '/ArsipBaCanvasBuilder.php';
            }
            self::registerHandler('arsip_ba_pemindahan', static function (int $refId, int $subId, array $settings) use ($conn): array {
                return ArsipBaCanvasBuilder::build($refId, $settings, $conn);
            });
            return;
        }
        if (in_array($docType, ['surat_dinas', 'administrasi_tpl'], true)) {
            if (!class_exists('SuratDinasCanvasBuilder')) {
                require_once __DIR__ . '/canvas/SuratDinasCanvasBuilder.php';
            }
            self::registerHandler($docType, static function (int $refId, int $subId, array $settings) use ($conn, $docType): array {
                return SuratDinasCanvasBuilder::build($docType, $refId, $settings, $conn);
            });
            return;
        }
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
            if (!class_exists('SppdCanvasBuilder')) {
                require_once __DIR__ . '/canvas/SppdCanvasBuilder.php';
            }
            self::registerHandler($docType, static function (int $refId, int $subId, array $settings) use ($conn, $docType): array {
                return SppdCanvasBuilder::build($docType, $refId, $subId, $settings, $conn);
            });
            return;
        }

        if (str_starts_with($docType, 'pengadaan_') && in_array($docType, self::BUILTIN_DOC_TYPES, true)) {
            if (!class_exists('PengadaanCanvasBuilder')) {
                require_once __DIR__ . '/canvas/PengadaanCanvasBuilder.php';
            }
            self::registerHandler($docType, static function (int $refId, int $subId, array $settings) use ($conn, $docType): array {
                return PengadaanCanvasBuilder::build($docType, $refId, $subId, $settings, $conn);
            });
        }
    }

    /**
     * Canonical ordered document list for a Pengadaan contract (shared by kontrak_detail & doc_canvas navigator).
     *
     * @param array<string, mixed> $kontrak
     * @return list<array<string, mixed>>
     */
    public static function listPengadaanDocuments(array $kontrak): array
    {
        $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        if (!class_exists('PengadaanKategoriService')) {
            require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
        }
        if (!class_exists('PengadaanPenomoranService')) {
            require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
        }

        $idKontrak = (int) ($kontrak['id_kontrak'] ?? 0);
        $codes = [];
        if (($kontrak['cara_pembayaran'] ?? 'sekaligus') === 'termin') {
            $codes = PengadaanKategoriService::dokumenUtamaTermin($kontrak);
            $jml = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
            for ($t = 1; $t <= $jml; $t++) {
                array_push($codes, "BAPP_{$t}", "BAST_{$t}", "BAP_{$t}");
                if (PengadaanKategoriService::adaLaporan($kontrak)) {
                    $codes[] = "LPP_{$t}";
                }
            }
        } else {
            $codes = PengadaanKategoriService::dokumenSekaligus($kontrak);
            if (PengadaanKategoriService::adaLaporan($kontrak)) {
                $codes[] = 'LPP';
            }
        }

        usort(
            $codes,
            static fn (string $a, string $b): int => (PengadaanPenomoranService::resolveDocInfo($a)['urutan'] ?? 99)
                <=> (PengadaanPenomoranService::resolveDocInfo($b)['urutan'] ?? 99)
        );

        $items = [];
        $jmlTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
        foreach ($codes as $kode) {
            $info = PengadaanPenomoranService::resolveDocInfo($kode);
            $base = (string) $info['base_kode'];
            $subId = $info['is_termin'] ? (int) $info['termin_ke'] : 0;
            $dt = 'pengadaan_' . strtolower($base);
            if (!in_array($dt, self::KNOWN_DOC_TYPES, true)) {
                continue;
            }
            $tahapAkhir = !$info['is_termin'] || $subId === $jmlTermin;
            $nama = PengadaanKategoriService::namaDokumen($base, $kontrak, (string) $info['keterangan'], $tahapAkhir);
            if ($info['is_termin']) {
                $nama .= ' (' . (string) $info['label_termin'] . ')';
            }
            $baseCanvas = '?page=doc_canvas&doc_type=' . rawurlencode($dt)
                . '&ref_id=' . $idKontrak
                . '&sub_id=' . $subId;

            $items[] = [
                'kode_dokumen' => $kode,
                'doc_type' => $dt,
                'sub_id' => $subId,
                'title' => "{$kode} — {$nama}",
                'subtitle' => (string) ($info['fase'] ?? ''),
                'ready' => self::hasHandler($dt),
                'url' => AppUrlHelper::url($baseCanvas),
                'preview_url' => AppUrlHelper::url($baseCanvas . '&preview=1'),
                'pdf_url' => AppUrlHelper::url(
                    '?action=canvas_export_pdf&doc_type=' . rawurlencode($dt)
                    . '&ref_id=' . $idKontrak
                    . '&sub_id=' . $subId
                ),
                'docx_url' => AppUrlHelper::url(
                    '?action=canvas_export_docx&doc_type=' . rawurlencode($dt)
                    . '&ref_id=' . $idKontrak
                    . '&sub_id=' . $subId
                ),
            ];
        }

        return $items;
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
        if (!class_exists('SppdModel')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/SppdModel.php';
        }
        $modeBiaya = SppdModel::resolveModeBiaya($kategori, $trip['mode_biaya'] ?? null);
        $hasRincianLengkap = ($modeBiaya === 'rincian_lengkap');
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
            if ($hasRincianLengkap) {
                $items[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => $utamaId,
                    'title' => 'Rincian Biaya Perjalanan Dinas',
                    'subtitle' => 'Lampiran rincian & kuitansi pegawai utama',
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
            if ($hasRincianLengkap) {
                $items[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => $utamaId,
                    'title' => 'Rincian Biaya Perjalanan Dinas',
                    'subtitle' => 'Perhitungan biaya pegawai utama',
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
                if ($hasRincianLengkap) {
                    $items[] = [
                        'doc_type' => 'sppd_rincian_biaya',
                        'sub_id' => $pid,
                        'title' => 'Rincian Biaya — ' . $nama,
                        'subtitle' => 'Lampiran rincian biaya pengikut',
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
            $item['pdf_url'] = AppUrlHelper::url(
                '?action=canvas_export_pdf&doc_type=' . rawurlencode($dt)
                . '&ref_id=' . $idSppd
                . '&sub_id=' . $sid
            );
            $item['docx_url'] = AppUrlHelper::url(
                '?action=canvas_export_docx&doc_type=' . rawurlencode($dt)
                . '&ref_id=' . $idSppd
                . '&sub_id=' . $sid
            );
            return $item;
        }, $items);
    }

    /**
     * Resolve an existing local logo file path relative to SARSIP_ROOT for PhpWord image embedding.
     *
     * @param array<string, mixed> $settings
     */
    public static function resolveLogoAssetPath(array $settings): string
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
