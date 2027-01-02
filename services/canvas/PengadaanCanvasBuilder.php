<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
foreach ([
    '/helpers/PengadaanTextRuns.php',
    '/models/PengadaanTemplateModel.php',
    '/models/PejabatModel.php',
    '/services/PengadaanCalculationService.php',
    '/services/PengadaanKategoriService.php',
    '/services/PengadaanPenomoranService.php',
    '/services/DocumentCanvasService.php',
    '/services/doc_template/TemplatePageStyle.php',
    '/services/doc_template/TemplateBlockNormalizer.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

/**
 * Single-source block resolver for all 20 Pengadaan contract documents and pengadaan_tpl previews.
 * Produces resolved blocks + flat $fields map consumed identically by:
 *   - views/pengadaan/canvas_document.php
 *   - services/word/PengadaanWordBuilder.php
 */
final class PengadaanCanvasBuilder
{
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function build(string $docType, int $refId, int $subId, array $settings, PDO $pdo): array
    {
        $tplModel = new PengadaanTemplateModel($pdo);
        $isTplPreview = ($docType === 'pengadaan_tpl');
        $isCustom = ($docType === 'pengadaan_custom');

        if ($isTplPreview) {
            $template = $tplModel->find($refId);
            if ($template === null) {
                throw new RuntimeException('Template dokumen pengadaan tidak ditemukan.', 404);
            }
            $kode = strtoupper((string) $template['kode_dokumen']);
            $kodeDokDb = $kode;
            $fixture = self::buildSampleFixture((string) $template['kategori'], $kode, $settings);
            $kontrak = $fixture['kontrak'];
            $items = $fixture['items'];
            $dokMap = $fixture['dok_map'];
            $rekDokMap = $fixture['rek_dok_map'];
            $terminRows = $fixture['termin_rows'];
            $fotos = [];
            $pejabatMap = $fixture['pejabat_map'];
            $ppk = $pejabatMap['PPK'];
            $subIdEff = 0;
            $canEdit = false;
            $filePdf = '';
            $backUrl = AppUrlHelper::url('?page=pengadaan_template');
        } elseif ($isCustom) {
            // K4-H07 Fase 2: dokumen kustom = template is_custom=1 (sub_id) + kontrak (ref_id).
            $template = $tplModel->find($subId);
            if ($template === null || (int) ($template['is_custom'] ?? 0) !== 1) {
                throw new RuntimeException('Template kustom pengadaan tidak ditemukan.', 404);
            }
            $kode = strtoupper((string) $template['kode_dokumen']);
            $bundle = self::loadContractBundle($refId, 'CUSTOM', $subId, $pdo);
            $kontrak = $bundle['kontrak'];
            $items = $bundle['items'];
            $dokMap = $bundle['dok_map'];
            $rekDokMap = $bundle['rek_dok_map'];
            $terminRows = $bundle['termin_rows'];
            $fotos = $bundle['fotos'];
            $pejabatMap = $bundle['pejabat_map'];
            $ppk = $bundle['ppk'];
            $kodeDokDb = $kode;
            $subIdEff = $subId;
            $filePdf = '';
            $canEdit = ($kontrak['deleted_at'] === null);
            $backUrl = AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $refId);
        } else {
            $kode = strtoupper(substr($docType, 10));
            $bundle = self::loadContractBundle($refId, $kode, $subId, $pdo);
            $kontrak = $bundle['kontrak'];
            $items = $bundle['items'];
            $dokMap = $bundle['dok_map'];
            $rekDokMap = $bundle['rek_dok_map'];
            $terminRows = $bundle['termin_rows'];
            $fotos = $bundle['fotos'];
            $pejabatMap = $bundle['pejabat_map'];
            $ppk = $bundle['ppk'];
            $kodeDokDb = $bundle['kode_dok_db'];
            $subIdEff = $bundle['sub_id'];
            $filePdf = $bundle['file_pdf'];

            $kategori = PengadaanKategoriService::kategori($kontrak);
            $template = $tplModel->findByKodeKategori($kode, $kategori);
            if ($template === null) {
                throw new RuntimeException("Template dokumen '{$kode}' untuk kategori '{$kategori}' tidak ditemukan.", 404);
            }
            $canEdit = ($kontrak['deleted_at'] === null && trim($filePdf) === '');
            $backUrl = AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $refId);
        }

        $calc = PengadaanCalculationService::calculateTaxBreakdown(
            (float) ($kontrak['nilai_kontrak'] ?? 0),
            (float) ($kontrak['dpp'] ?? 0),
            (float) ($kontrak['ppn'] ?? 0)
        );
        $dpp = $calc['dpp'];
        $ppn = $calc['ppn'];
        $nilaiKontrak = $calc['nilai_kontrak'];

        $datasets = self::buildDatasets($kontrak, $items, $dpp, $ppn, $nilaiKontrak, $fotos);
        $tokens = self::buildTokens(
            $kode,
            $kodeDokDb,
            $subIdEff,
            $kontrak,
            $settings,
            $ppk,
            $pejabatMap,
            $dokMap,
            $rekDokMap,
            $terminRows,
            $calc,
            $datasets['hps_calc']
        );

        $rawBlocks = is_array($template['blocks'] ?? null) ? $template['blocks'] : [];
        $bentukKontrak = PengadaanKategoriService::kodeKontrak($kontrak);
        $fields = [];
        $resolvedBlocks = self::resolveBlocks($rawBlocks, $tokens, $datasets, $bentukKontrak, $fields);

        $orientation = (($template['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
        $pageStyle = TemplatePageStyle::fromJson(
            isset($template['page_style_json']) && is_string($template['page_style_json']) ? $template['page_style_json'] : null,
            ['orientation' => $orientation, 'is_pengadaan' => true]
        );
        $orientation = $pageStyle['orientation'];
        $useKop = (bool) ($template['use_kop'] ?? true);
        $nomorAktif = (string) ($tokens['nomor_dokumen'] ?? '');
        $docLabel = $isTplPreview
            ? "{$kode} — {$template['nama_dokumen']} (Contoh)"
            : "{$kodeDokDb} — {$template['nama_dokumen']}";
        $filenameBase = $isTplPreview
            ? "TEMPLATE_{$kode}_{$template['kategori']}"
            : "{$kodeDokDb}_{$refId}";

        $sourceData = [
            'is_template_preview' => $isTplPreview,
            'template_id' => (int) ($template['id_template'] ?? 0),
            'template_blocks' => $rawBlocks,
            'template_page_style' => $pageStyle,
            'kontrak' => $kontrak,
            'items' => $items,
            'dok_map' => $dokMap,
            'rek_dok_map' => $rekDokMap,
            'termin_rows' => $terminRows,
            'fotos' => $fotos,
            'kop' => [
                $settings['kop_judul_baris_1'] ?? '',
                $settings['kop_judul_baris_2'] ?? '',
                $settings['kop_judul_baris_3'] ?? '',
                $settings['kop_alamat_baris_1'] ?? '',
                $settings['kop_alamat_baris_2'] ?? '',
            ],
        ];

        return [
            'title' => $docLabel,
            'orientation' => $orientation,
            'can_edit' => $canEdit,
            'back_url' => $backUrl,
            'partial' => 'pengadaan/canvas_document',
            'meta' => [
                'kode_dokumen' => $kodeDokDb,
                'base_kode' => $kode,
                'nomor_dokumen' => $nomorAktif !== '-' ? $nomorAktif : '',
                'doc_label' => $isTplPreview ? "Pratinjau Template ({$kode})" : (DocumentCanvasService::DOC_TYPE_LABELS[$docType] ?? $kode),
                'filename' => $filenameBase,
                'use_kop' => $useKop,
                'orientation' => $orientation,
                'page_style' => $pageStyle,
                'file_pdf' => $filePdf,
                'is_template_preview' => $isTplPreview,
            ],
            'fields' => $fields,
            'sections' => [],
            'source_data' => $sourceData,
            'extra' => [
                'blocks' => $resolvedBlocks,
                'datasets' => $datasets,
                'page_style' => $pageStyle,
                'use_kop' => $useKop,
                'bentuk_kontrak' => $bentukKontrak,
                'is_template_preview' => $isTplPreview,
                'kode_dokumen' => $kodeDokDb,
                'base_kode' => $kode,
                'id_kontrak' => $isTplPreview ? 0 : $refId,
                'sub_id' => $subIdEff,
                'file_pdf' => $filePdf,
                'orientation' => $orientation,
                'doc_title' => $docLabel,
            ],
        ];
    }

    /**
     * Build sample token dictionary for live Canvas Template Editor preview toggle.
     *
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $settings
     * @return array<string, string>
     */
    public static function buildSampleTokensForTemplate(array $meta, array $settings): array
    {
        $kategori = (string) ($meta['kategori'] ?? 'jasa_lainnya');
        $kode = strtoupper((string) ($meta['kode_dokumen'] ?? 'SPK'));
        $fixture = self::buildSampleFixture($kategori, $kode, $settings);
        $kontrak = $fixture['kontrak'];
        $calc = PengadaanCalculationService::calculateTaxBreakdown(
            (float) ($kontrak['nilai_kontrak'] ?? 0),
            (float) ($kontrak['dpp'] ?? 0),
            (float) ($kontrak['ppn'] ?? 0)
        );
        $datasets = self::buildDatasets($kontrak, $fixture['items'], $calc['dpp'], $calc['ppn'], $calc['nilai_kontrak'], []);
        return self::buildTokens(
            $kode,
            $kode,
            0,
            $kontrak,
            $settings,
            $fixture['pejabat_map']['PPK'],
            $fixture['pejabat_map'],
            $fixture['dok_map'],
            $fixture['rek_dok_map'],
            $fixture['termin_rows'],
            $calc,
            $datasets['hps_calc']
        );
    }

    /**
     * Split text into editable inline runs & register each key in $fields.
     * - Single run: key is $key.
     * - Multi-run (mixed **bold**): keys are {$key}.r0, {$key}.r1, ...
     *
     * @param array<string, string> $fields
     * @return list<array{key: string, text: string, bold: bool}>
     */
    public static function registerTextField(string $key, string $text, array &$fields): array
    {
        $clean = PengadaanTextRuns::stripInvisible($text);
        $runs = PengadaanTextRuns::split($clean);
        if ($runs === []) {
            $fields[$key] = '';
            return [];
        }
        if (count($runs) === 1) {
            $fields[$key] = $runs[0]['text'];
            return [['key' => $key, 'text' => $runs[0]['text'], 'bold' => $runs[0]['bold']]];
        }

        $out = [];
        foreach ($runs as $idx => $run) {
            $rk = "{$key}.r{$idx}";
            $fields[$rk] = $run['text'];
            $out[] = ['key' => $rk, 'text' => $run['text'], 'bold' => $run['bold']];
        }
        return $out;
    }

    /**
     * Resolve effective run text honoring saved Canvas overrides while preserving
     * single boundary spaces between adjacent inline runs.
     *
     * @param array<string, mixed> $doc
     */
    public static function effectiveRunText(array $doc, string $key, string $origText, bool $isMultiRun): string
    {
        $isEdited = DocumentCanvasService::isFieldEdited($doc, $key);
        $val = DocumentCanvasService::fieldValue($doc, $key, $origText);
        if ($isEdited && $isMultiRun && $val !== '') {
            if (preg_match('/^\s/u', $origText) === 1 && preg_match('/^\s/u', $val) !== 1) {
                $val = ' ' . $val;
            }
            if (preg_match('/\s$/u', $origText) === 1 && preg_match('/\s$/u', $val) !== 1) {
                $val .= ' ';
            }
        }
        return $val;
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadContractBundle(int $idKontrak, string $kode, int $subId, PDO $pdo): array
    {
        $kStmt = $pdo->prepare(
            "SELECT k.*,
                    r.nama_perusahaan, r.nama_direktur, r.npwp, r.kualifikasi_usaha, r.pemilik_manfaat,
                    r.alamat AS alamat_perusahaan,
                    r.email AS email_perusahaan, r.no_hp AS no_hp_perusahaan,
                    r.nama_bank, r.no_rekening, r.atas_nama_rekening
             FROM pengadaan_kontrak k
             JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
             WHERE k.id_kontrak = ?
             LIMIT 1"
        );
        $kStmt->execute([$idKontrak]);
        $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($kontrak)) {
            throw new RuntimeException('Paket kontrak pengadaan tidak ditemukan.', 404);
        }
        if ($kontrak['deleted_at'] !== null && (!class_exists('AuthHelper') || AuthHelper::role() !== 'administrator')) {
            throw new RuntimeException('Paket kontrak ini telah dibatalkan dan hanya dapat dilihat oleh Administrator.', 403);
        }

        // PPK snapshot from pejabat (joined to pegawai for current authoritative fields)
        $ppkStmt = $pdo->prepare(
            "SELECT p.id_pejabat,
                    COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_lengkap,
                    COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip,
                    COALESCE(NULLIF(pg.pangkat_golongan, ''), p.pangkat_golongan) AS pangkat_golongan,
                    COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan,
                    p.jabatan_pengelola_keuangan
             FROM pejabat p
             LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
             WHERE p.id_pejabat = ?
             LIMIT 1"
        );
        $ppkStmt->execute([(int) ($kontrak['id_ppk'] ?? 0)]);
        $ppk = $ppkStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ppk)) {
            $ppk = [
                'nama_lengkap' => '-',
                'nip' => '-',
                'jabatan' => 'Pejabat Pembuat Komitmen',
                'jabatan_pengelola_keuangan' => 'Pejabat Pembuat Komitmen',
            ];
        }

        $pejabatModel = new PejabatModel($pdo);
        $pejabatMap = [
            'PPK' => $ppk,
            'KPA' => $pejabatModel->findActiveByPeran('Kuasa Pengguna Anggaran') ?? [],
            'PP' => $pejabatModel->findActiveByPeran('Pejabat Pengadaan') ?? [],
            'BPP' => $pejabatModel->findActiveByPeran('Bendahara Pengeluaran') ?? [],
        ];

        $iStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak_item WHERE id_kontrak = ? ORDER BY no_urut ASC, id_item ASC');
        $iStmt->execute([$idKontrak]);
        $items = $iStmt->fetchAll(PDO::FETCH_ASSOC);

        $dStmt = $pdo->prepare('SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ?');
        $dStmt->execute([$idKontrak]);
        $dokMap = [];
        foreach ($dStmt->fetchAll(PDO::FETCH_ASSOC) as $dr) {
            $dokMap[strtoupper((string) $dr['kode_dokumen'])] = $dr;
        }

        $rStmt = $pdo->prepare('SELECT * FROM pengadaan_rekanan_dokumen WHERE id_rekanan = ? ORDER BY id_arsip_rek DESC');
        $rStmt->execute([(int) ($kontrak['id_rekanan'] ?? 0)]);
        $rekDokMap = [];
        foreach ($rStmt->fetchAll(PDO::FETCH_ASSOC) as $rr) {
            $jns = strtoupper(trim((string) ($rr['jenis_dokumen'] ?? '')));
            if ($jns !== '' && !isset($rekDokMap[$jns])) {
                $rekDokMap[$jns] = $rr;
            }
        }

        $tStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak_termin WHERE id_kontrak = ? ORDER BY termin_ke ASC');
        $tStmt->execute([$idKontrak]);
        $terminRows = $tStmt->fetchAll(PDO::FETCH_ASSOC);

        $isTerminDoc = in_array($kode, ['BAPP', 'BAST', 'BAP', 'LPP'], true)
            && ($kontrak['cara_pembayaran'] ?? 'sekaligus') === 'termin';
        if ($isTerminDoc) {
            $maxTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
            if ($subId < 1 || $subId > $maxTermin) {
                throw new InvalidArgumentException(
                    "Parameter sub_id termin tidak valid untuk {$kode} (harus antara 1 dan {$maxTermin}).",
                    400
                );
            }
            $subIdEff = $subId;
            $kodeDokDb = "{$kode}_{$subIdEff}";
        } else {
            $subIdEff = 0;
            $kodeDokDb = $kode;
        }

        $filePdf = (string) ($dokMap[$kodeDokDb]['file_pdf'] ?? '');

        $fotos = [];
        if ($kode === 'LPP') {
            $fStmt = $pdo->prepare(
                "SELECT id_foto, kategori, file_path, keterangan
                 FROM pengadaan_dokumentasi
                 WHERE id_kontrak = ? AND kode_laporan = ?
                 ORDER BY FIELD(kategori, 'sebelum', 'pelaksanaan', 'sesudah'), id_foto ASC"
            );
            $fStmt->execute([$idKontrak, $kodeDokDb]);
            $fotos = $fStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return [
            'kontrak' => $kontrak,
            'items' => $items,
            'dok_map' => $dokMap,
            'rek_dok_map' => $rekDokMap,
            'termin_rows' => $terminRows,
            'fotos' => $fotos,
            'pejabat_map' => $pejabatMap,
            'ppk' => $ppk,
            'kode_dok_db' => $kodeDokDb,
            'sub_id' => $subIdEff,
            'file_pdf' => $filePdf,
        ];
    }

    /**
     * Realistic fixture for pengadaan_tpl catalogue previews (no DB mutation).
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private static function buildSampleFixture(string $kategori, string $kode, array $settings): array
    {
        $kat = isset(PengadaanKategoriService::KATEGORI[$kategori]) ? $kategori : 'jasa_lainnya';
        $isKwt = ($kode === 'KWT');
        $isPerj = ($kode === 'PERJ');
        $nilai = $isKwt ? 33300000.0 : ($isPerj ? 277500000.0 : 111000000.0);
        $tax = PengadaanCalculationService::calculateTaxBreakdown($nilai);
        $tahun = date('Y');
        $city = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';

        $kontrak = [
            'id_kontrak' => 0,
            'nomor_kontrak' => ($isKwt ? 'KWT-001/KU.01.04/VI/' : ($isPerj ? 'PERJ-001/PL.04.03/VI/' : 'SPK-001/PL.04.03/VI/')) . "SARKDI-{$tahun}",
            'tanggal_kontrak' => "{$tahun}-06-15",
            'nama_pekerjaan' => match ($kat) {
                'barang' => 'Pengadaan Peralatan Komunikasi dan Navigasi SAR',
                'konstruksi' => 'Pekerjaan Rehabilitasi Hanggar Peralatan SAR',
                'konsultansi' => 'Jasa Konsultansi Perencanaan Teknis Gudang Peralatan',
                default => 'Pengadaan Jasa Pemeliharaan Sarana Kantor',
            },
            'kategori_pengadaan' => $kat,
            'metode_pemilihan' => $isPerj ? 'tender' : 'pengadaan_langsung',
            'jenis_kontrak' => 'Lumsum',
            'bentuk_kontrak' => $isKwt ? 'KWT' : ($isPerj ? 'PERJ' : 'SPK'),
            'kode_akun' => '521211',
            'cara_pembayaran' => 'sekaligus',
            'jumlah_termin' => 1,
            'tgl_mulai' => "{$tahun}-06-16",
            'tgl_selesai' => "{$tahun}-07-15",
            'waktu_pelaksanaan' => 30,
            'masa_pemeliharaan' => $kat === 'konstruksi' ? 180 : null,
            'pengawas_pekerjaan' => $kat === 'konstruksi' ? 'Tim Teknis Pengawas / Konsultan Pengawas' : null,
            'nilai_kontrak' => $tax['nilai_kontrak'],
            'dpp' => $tax['dpp'],
            'ppn' => $tax['ppn'],
            'deleted_at' => null,
            'nama_perusahaan' => 'CV. Contoh Mitra Nusantara',
            'nama_direktur' => 'Budi Santoso',
            'npwp' => '0123456789012345',
            'kualifikasi_usaha' => 'kecil',
            'pemilik_manfaat' => 'Budi Santoso',
            'alamat_perusahaan' => "Jl. Contoh Niaga No. 12, {$city}",
            'email_perusahaan' => 'mitra@contoh.co.id',
            'no_hp_perusahaan' => '081234567890',
            'nama_bank' => 'Bank Mandiri',
            'no_rekening' => '1620001234567',
            'atas_nama_rekening' => 'CV. Contoh Mitra Nusantara',
        ];

        $dppInt = (int) round($tax['dpp']);
        $halfA = (int) round($dppInt * 0.6);
        $halfB = $dppInt - $halfA;
        $items = [
            [
                'kategori' => 'Pekerjaan Utama',
                'no_urut' => 1,
                'nama_item' => 'Komponen Paket Utama',
                'spesifikasi' => 'Sesuai spesifikasi teknis KAK',
                'volume' => 1,
                'satuan' => 'Paket',
                'harga_satuan' => $halfA,
                'total_harga' => $halfA,
            ],
            [
                'kategori' => 'Pekerjaan Utama',
                'no_urut' => 2,
                'nama_item' => 'Komponen Pendukung',
                'spesifikasi' => 'Baru dan bergaransi resmi',
                'volume' => 1,
                'satuan' => 'Paket',
                'harga_satuan' => $halfB,
                'total_harga' => $halfB,
            ],
        ];

        $mk = static fn (string $no, string $dt): array => ['nomor_dokumen' => $no, 'tanggal_dokumen' => $dt, 'file_pdf' => null];
        $dokMap = [
            'KAK' => $mk('', "{$tahun}-06-01"),
            'HPS' => $mk('', "{$tahun}-06-04"),
            'UPL' => $mk("B-001/PL.04.02/VI/SARKDI-{$tahun}", "{$tahun}-06-08"),
            'SPES' => $mk("SPES-001/PL.04.02/VI/SARKDI-{$tahun}", "{$tahun}-06-08"),
            'BAKN' => $mk("BA-001/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-10"),
            'BAHPL' => $mk("BA-002/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-11"),
            'SPPBJ' => $mk("SPPBJ-001/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-12"),
            'SPK' => $mk("SPK-001/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-15"),
            'PERJ' => $mk("PERJ-001/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-15"),
            'KWT' => $mk("KWT-001/KU.01.04/VI/SARKDI-{$tahun}", "{$tahun}-06-15"),
            'SPP' => $mk("SPP-001/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-16"),
            'SPMK' => $mk("SPMK-001/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-16"),
            'BAPLK' => $mk("BA-003/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-16"),
            'BARP' => $mk("BA-004/PL.04.03/VI/SARKDI-{$tahun}", "{$tahun}-06-18"),
            'BAPP' => $mk("BAPP-001/PL.04.03/VII/SARKDI-{$tahun}", "{$tahun}-07-15"),
            'BAST' => $mk("BAST-001/PL.04.03/VII/SARKDI-{$tahun}", "{$tahun}-07-15"),
            'BAST_KPA' => $mk("BAST-002/PL.04.03/VII/SARKDI-{$tahun}", "{$tahun}-07-15"),
            'BAP' => $mk("BAP-001/KU.01.04/VII/SARKDI-{$tahun}", "{$tahun}-07-17"),
            'BASTA' => $mk("BAST-003/PL.04.03/I/SARKDI-" . ((int) $tahun + 1), ((int) $tahun + 1) . '-01-12'),
            'SSUK' => $mk('', "{$tahun}-06-15"),
            'SSKK' => $mk('', "{$tahun}-06-15"),
            'LPP' => $mk('', "{$tahun}-07-15"),
        ];

        $rekDokMap = [
            'AKTA_NOTARIS' => ['nomor_dokumen' => '15/NOT/2020', 'tanggal_dokumen' => '2020-05-12'],
        ];

        $pejabatMap = [
            'KPA' => ['nama_lengkap' => 'Drs. Contoh Kepala Kantor', 'nip' => '197501012000011001', 'jabatan' => 'Kuasa Pengguna Anggaran', 'jabatan_pengelola_keuangan' => 'Kuasa Pengguna Anggaran'],
            'PPK' => ['nama_lengkap' => 'Contoh Pejabat PPK, S.E.', 'nip' => '198002022005011002', 'jabatan' => 'Pejabat Pembuat Komitmen', 'jabatan_pengelola_keuangan' => 'Pejabat Pembuat Komitmen'],
            'PP' => ['nama_lengkap' => 'Contoh Pejabat Pengadaan, S.Sos.', 'nip' => '198303032008011003', 'jabatan' => 'Pejabat Pengadaan', 'jabatan_pengelola_keuangan' => 'Pejabat Pengadaan'],
            'BPP' => ['nama_lengkap' => 'Contoh Bendahara, A.Md.', 'nip' => '198704042010011004', 'jabatan' => 'Bendahara Pengeluaran', 'jabatan_pengelola_keuangan' => 'Bendahara Pengeluaran'],
        ];

        return [
            'kontrak' => $kontrak,
            'items' => $items,
            'dok_map' => $dokMap,
            'rek_dok_map' => $rekDokMap,
            'termin_rows' => [],
            'pejabat_map' => $pejabatMap,
        ];
    }

    /**
     * Build dynamic datasets for all data_table & foto_grid sources.
     * Supports 0-item fallback and 2+ category Roman headers + subtotals across SPK, HPS, BAKN, BAST.
     *
     * @param array<string, mixed> $kontrak
     * @param list<array<string, mixed>> $items
     * @param list<array<string, mixed>> $fotos
     * @return array<string, mixed>
     */
    private static function buildDatasets(
        array $kontrak,
        array $items,
        float $dpp,
        float $ppn,
        float $nilaiKontrak,
        array $fotos
    ): array {
        $idKontrak = (int) ($kontrak['id_kontrak'] ?? 0);
        $displayItems = PengadaanCalculationService::buildDisplayItemRows($items, $kontrak, $dpp);
        $hpsCalc = PengadaanCalculationService::computeHpsAndNegotiation($idKontrak, $kontrak, $items, $dpp, $ppn, $nilaiKontrak);

        $bastRows = [];
        foreach ($displayItems as $row) {
            $bastRows[] = [
                'row_type' => $row['row_type'],
                'no' => $row['no'],
                'uraian' => $row['uraian'],
                'volume' => $row['volume'],
                'satuan' => $row['satuan'],
                'kondisi' => $row['kondisi'],
            ];
        }

        // Check if multi-category grouping applies to HPS / BAKN tables as well
        $categories = [];
        foreach ($items as $it) {
            $kat = PengadaanTextRuns::stripInvisible(trim((string) ($it['kategori'] ?? '')));
            if ($kat === '') {
                $kat = 'Rincian Utama';
            }
            $categories[$kat][] = true;
        }
        $isMultiCategory = count($categories) > 1;

        if (!$isMultiCategory) {
            $hpsRows = [];
            foreach ($hpsCalc['tables']['hps'] as $r) {
                $hpsRows[] = array_merge($r, ['row_type' => 'item']);
            }
            $baknTeknis = [];
            foreach ($hpsCalc['tables']['teknis'] as $r) {
                $baknTeknis[] = array_merge($r, [
                    'row_type' => 'item',
                    'spek' => $r['spesifikasi'],
                    'vol_sat' => $r['vol_satuan'],
                    'status' => $r['status_teknis'],
                ]);
            }
            $baknHps = self::mapCalcPriceRows($hpsCalc['tables']['hps']);
            $baknPen = self::mapCalcPriceRows($hpsCalc['tables']['penawaran']);
            $baknNego = self::mapCalcPriceRows($hpsCalc['tables']['negosiasi']);
        } else {
            $grouped = [];
            foreach (array_values($items) as $origIdx => $it) {
                $kat = PengadaanTextRuns::stripInvisible(trim((string) ($it['kategori'] ?? '')));
                if ($kat === '') {
                    $kat = 'Rincian Utama';
                }
                $grouped[$kat][] = $hpsCalc['rows'][$origIdx];
            }

            $hpsRows = [];
            $baknTeknis = [];
            $baknHps = [];
            $baknPen = [];
            $baknNego = [];

            $catIdx = 1;
            foreach ($grouped as $catName => $calcList) {
                $rom = PengadaanCalculationService::angkaKeRomawi($catIdx) . '.';
                $hdrLabel = mb_strtoupper($catName, 'UTF-8');
                $subLabel = 'Subtotal ' . $catName;

                $hpsRows[] = ['row_type' => 'category_header', 'no' => $rom, 'uraian' => $hdrLabel, 'volume' => '', 'satuan' => '', 'harga_satuan' => '', 'total' => '', 'sumber' => ''];
                $baknTeknis[] = ['row_type' => 'category_header', 'no' => $rom, 'uraian' => $hdrLabel, 'spek' => '', 'spesifikasi' => '', 'vol_sat' => '', 'vol_satuan' => '', 'status' => '', 'status_teknis' => ''];
                $baknHps[] = ['row_type' => 'category_header', 'no' => $rom, 'uraian' => $hdrLabel, 'vol' => '', 'volume' => '', 'satuan' => '', 'sat' => '', 'harga_satuan' => '', 'tot' => '', 'total' => ''];
                $baknPen[] = ['row_type' => 'category_header', 'no' => $rom, 'uraian' => $hdrLabel, 'vol' => '', 'volume' => '', 'satuan' => '', 'sat' => '', 'harga_satuan' => '', 'tot' => '', 'total' => ''];
                $baknNego[] = ['row_type' => 'category_header', 'no' => $rom, 'uraian' => $hdrLabel, 'vol' => '', 'volume' => '', 'satuan' => '', 'sat' => '', 'harga_satuan' => '', 'tot' => '', 'total' => ''];

                $sumHps = 0;
                $sumPen = 0;
                $sumNego = 0;
                foreach (array_values($calcList) as $sIdx => $cr) {
                    $no = (string) ($sIdx + 1);
                    $sumHps += (int) $cr['hps_tot_num'];
                    $sumPen += (int) $cr['pen_tot_num'];
                    $sumNego += (int) $cr['nego_tot_num'];

                    $hpsRows[] = [
                        'row_type' => 'item',
                        'no' => $no,
                        'uraian' => $cr['uraian'],
                        'volume' => $cr['volume'],
                        'satuan' => $cr['satuan'],
                        'harga_satuan' => 'Rp' . $cr['hps_sat'],
                        'total' => 'Rp' . $cr['hps_tot'],
                        'sumber' => $cr['sumber'],
                    ];
                    $baknTeknis[] = [
                        'row_type' => 'item',
                        'no' => $no,
                        'uraian' => $cr['uraian'],
                        'spek' => $cr['spesifikasi'],
                        'spesifikasi' => $cr['spesifikasi'],
                        'vol_sat' => $cr['vol_satuan'],
                        'vol_satuan' => $cr['vol_satuan'],
                        'status' => $cr['status_teknis'],
                        'status_teknis' => $cr['status_teknis'],
                    ];
                    $baknHps[] = [
                        'row_type' => 'item',
                        'no' => $no,
                        'uraian' => $cr['uraian'],
                        'vol' => $cr['volume'],
                        'volume' => $cr['volume'],
                        'satuan' => $cr['satuan'],
                        'sat' => 'Rp' . $cr['hps_sat'],
                        'harga_satuan' => 'Rp' . $cr['hps_sat'],
                        'tot' => 'Rp' . $cr['hps_tot'],
                        'total' => 'Rp' . $cr['hps_tot'],
                    ];
                    $baknPen[] = [
                        'row_type' => 'item',
                        'no' => $no,
                        'uraian' => $cr['uraian'],
                        'vol' => $cr['volume'],
                        'volume' => $cr['volume'],
                        'satuan' => $cr['satuan'],
                        'sat' => 'Rp' . $cr['pen_sat'],
                        'harga_satuan' => 'Rp' . $cr['pen_sat'],
                        'tot' => 'Rp' . $cr['pen_tot'],
                        'total' => 'Rp' . $cr['pen_tot'],
                    ];
                    $baknNego[] = [
                        'row_type' => 'item',
                        'no' => $no,
                        'uraian' => $cr['uraian'],
                        'vol' => $cr['volume'],
                        'volume' => $cr['volume'],
                        'satuan' => $cr['satuan'],
                        'sat' => 'Rp' . $cr['nego_sat'],
                        'harga_satuan' => 'Rp' . $cr['nego_sat'],
                        'tot' => 'Rp' . $cr['nego_tot'],
                        'total' => 'Rp' . $cr['nego_tot'],
                    ];
                }

                $hpsFmt = 'Rp' . number_format($sumHps, 0, ',', '.');
                $penFmt = 'Rp' . number_format($sumPen, 0, ',', '.');
                $negoFmt = 'Rp' . number_format($sumNego, 0, ',', '.');

                $hpsRows[] = ['row_type' => 'subtotal', 'no' => '', 'uraian' => $subLabel, 'volume' => '', 'satuan' => '', 'harga_satuan' => '', 'total' => $hpsFmt, 'sumber' => ''];
                $baknHps[] = ['row_type' => 'subtotal', 'no' => '', 'uraian' => $subLabel, 'vol' => '', 'volume' => '', 'satuan' => '', 'sat' => '', 'harga_satuan' => '', 'tot' => $hpsFmt, 'total' => $hpsFmt];
                $baknPen[] = ['row_type' => 'subtotal', 'no' => '', 'uraian' => $subLabel, 'vol' => '', 'volume' => '', 'satuan' => '', 'sat' => '', 'harga_satuan' => '', 'tot' => $penFmt, 'total' => $penFmt];
                $baknNego[] = ['row_type' => 'subtotal', 'no' => '', 'uraian' => $subLabel, 'vol' => '', 'volume' => '', 'satuan' => '', 'sat' => '', 'harga_satuan' => '', 'tot' => $negoFmt, 'total' => $negoFmt];

                $catIdx++;
            }
        }

        // Group LPP photos by kategori in canonical order
        $lppGroups = [
            'sebelum' => [],
            'pelaksanaan' => [],
            'sesudah' => [],
        ];
        foreach ($fotos as $f) {
            $kat = strtolower(trim((string) ($f['kategori'] ?? 'sebelum')));
            if (!isset($lppGroups[$kat])) {
                $kat = 'sebelum';
            }
            $lppGroups[$kat][] = [
                'id_foto' => (int) ($f['id_foto'] ?? 0),
                'kategori' => $kat,
                'file_path' => (string) ($f['file_path'] ?? ''),
                'keterangan' => trim((string) ($f['keterangan'] ?? '')),
            ];
        }

        return [
            'items' => $displayItems,
            'bast_items' => $bastRows,
            'hps_items' => $hpsRows,
            'bakn_teknis' => $baknTeknis,
            'bakn_hps' => $baknHps,
            'bakn_pen' => $baknPen,
            'bakn_nego' => $baknNego,
            'lpp_dokumentasi' => $lppGroups,
            'hps_calc' => $hpsCalc,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function mapCalcPriceRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'row_type' => 'item',
                'no' => (string) ($r['no'] ?? ''),
                'uraian' => (string) ($r['uraian'] ?? ''),
                'vol' => (string) ($r['volume'] ?? ''),
                'volume' => (string) ($r['volume'] ?? ''),
                'satuan' => (string) ($r['satuan'] ?? ''),
                'sat' => (string) ($r['harga_satuan'] ?? ''),
                'harga_satuan' => (string) ($r['harga_satuan'] ?? ''),
                'tot' => (string) ($r['total'] ?? ''),
                'total' => (string) ($r['total'] ?? ''),
            ];
        }
        return $out;
    }

    /**
     * Build complete lowercase token map covering all 140 unique seed tokens.
     *
     * @param array<string, mixed> $kontrak
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $ppk
     * @param array<string, array<string, mixed>> $pejabatMap
     * @param array<string, array<string, mixed>> $dokMap
     * @param array<string, array<string, mixed>> $rekDokMap
     * @param list<array<string, mixed>> $terminRows
     * @param array{dpp: float, ppn: float, nilai_kontrak: float} $calc
     * @param array<string, mixed> $hpsCalc
     * @return array<string, string>
     */
    private static function buildTokens(
        string $kode,
        string $kodeDokDb,
        int $subId,
        array $kontrak,
        array $settings,
        array $ppk,
        array $pejabatMap,
        array $dokMap,
        array $rekDokMap,
        array $terminRows,
        array $calc,
        array $hpsCalc
    ): array {
        $s = static function (mixed $v, string $fallback = '-'): string {
            $clean = PengadaanTextRuns::stripInvisible(trim((string) ($v ?? '')));
            return $clean !== '' ? $clean : $fallback;
        };
        $fmtRp = static fn (float|int $n): string => number_format((int) round(max(0.0, (float) $n)), 0, ',', '.');
        $fmtTgl = static fn (?string $d): string => PengadaanCalculationService::formatTglIndo($d);

        $kat = PengadaanKategoriService::kategori($kontrak);
        $kualifikasiUsaha = strtolower(trim((string) ($kontrak['kualifikasi_usaha'] ?? 'kecil')));
        if (!in_array($kualifikasiUsaha, ['kecil', 'menengah_besar', 'non_sbu'], true)) {
            $kualifikasiUsaha = 'kecil';
        }
        $kualifikasiLabel = match ($kualifikasiUsaha) {
            'menengah_besar' => 'Usaha Menengah / Besar',
            'non_sbu' => 'Konstruksi Non-SBU',
            default => 'Usaha Mikro / Kecil / Koperasi (K1–K3)',
        };
        $pemilikManfaatRaw = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['pemilik_manfaat'] ?? '')));
        $pemilikManfaatKet = $pemilikManfaatRaw !== '' ? $pemilikManfaatRaw : 'Sesuai Data SPSE / Pernyataan Penyedia';
        $pengawasRaw = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['pengawas_pekerjaan'] ?? '')));
        $pengawasPekerjaan = $pengawasRaw !== '' ? $pengawasRaw : 'PPK / Tim Teknis';

        $dpp = $calc['dpp'];
        $ppn = $calc['ppn'];
        $nilaiKontrak = $calc['nilai_kontrak'];
        $pph = PengadaanCalculationService::hitungPph($dpp, $kat, $kualifikasiUsaha);
        $caraBayar = (string) ($kontrak['cara_pembayaran'] ?? 'sekaligus');
        $jmlTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));
        $waktuPel = max(0, (int) ($kontrak['waktu_pelaksanaan'] ?? 0));
        $tahapKak = PengadaanCalculationService::alokasiTahap($waktuPel > 0 ? $waktuPel : 30, $kat);

        $tglKontrakRaw = !empty($kontrak['tanggal_kontrak']) ? (string) $kontrak['tanggal_kontrak'] : date('Y-m-d');
        $tahunAnggaran = date('Y', (int) (strtotime($tglKontrakRaw) ?: time()));

        $docRow = $dokMap[$kodeDokDb] ?? $dokMap[$kode] ?? [];
        $tglDokRaw = !empty($docRow['tanggal_dokumen'])
            ? (string) $docRow['tanggal_dokumen']
            : PengadaanPenomoranService::calculateDefaultDate($kodeDokDb, $kontrak);
        $nomorDok = $s($docRow['nomor_dokumen'] ?? ($kode === 'KWT' || PengadaanKategoriService::isKodeKontrak($kode) ? ($kontrak['nomor_kontrak'] ?? '') : ''));

        $kpa = $pejabatMap['KPA'] ?? [];
        $pp = $pejabatMap['PP'] ?? [];
        $bpp = $pejabatMap['BPP'] ?? [];

        $aktaRow = $rekDokMap['AKTA_NOTARIS'] ?? $rekDokMap['AKTA_PENDIRIAN'] ?? $rekDokMap['AKTA'] ?? [];

        $getDocNo = static fn (string $k): string => $s($dokMap[$k]['nomor_dokumen'] ?? '');
        $getDocTgl = static function (string $k) use ($dokMap, $fmtTgl, $kontrak): string {
            $raw = (string) ($dokMap[$k]['tanggal_dokumen'] ?? '');
            if ($raw === '' || str_starts_with($raw, '0000')) {
                $raw = PengadaanPenomoranService::calculateDefaultDate($k, $kontrak);
            }
            return $fmtTgl($raw);
        };

        $baknRawTgl = (string) ($dokMap['BAKN']['tanggal_dokumen'] ?? '');
        if ($baknRawTgl === '' || str_starts_with($baknRawTgl, '0000')) {
            $baknRawTgl = PengadaanPenomoranService::calculateDefaultDate('BAKN', $kontrak);
        }

        // PHO & pemeliharaan
        $phoKey = ($caraBayar === 'termin') ? "BAST_{$jmlTermin}" : 'BAST';
        $nomorPho = $getDocNo($phoKey);
        $tglPhoRaw = (string) ($dokMap[$phoKey]['tanggal_dokumen'] ?? ($kontrak['tgl_selesai'] ?? $tglKontrakRaw));
        $masaPemeliharaan = max(0, (int) ($kontrak['masa_pemeliharaan'] ?? 0));
        $tglAkhirPem = $masaPemeliharaan > 0
            ? $fmtTgl(date('Y-m-d', strtotime("+{$masaPemeliharaan} days", (int) (strtotime($tglPhoRaw) ?: time()))))
            : '-';

        // Termin / pembayaran strings
        $isTerminMode = ($caraBayar === 'termin' && $subId > 0);
        $activeTermin = null;
        $kumulatif = 100.0;
        if ($isTerminMode && $terminRows !== []) {
            $sumPct = 0.0;
            foreach ($terminRows as $tr) {
                $sumPct += (float) ($tr['persentase'] ?? 0);
                if ((int) ($tr['termin_ke'] ?? 0) === $subId) {
                    $activeTermin = $tr;
                    $kumulatif = min(100.0, $sumPct);
                    break;
                }
            }
        }
        $romTermin = $isTerminMode ? PengadaanCalculationService::angkaKeRomawi($subId) : '';
        $isLastTermin = !$isTerminMode || $subId >= $jmlTermin;
        $nilaiTahap = ($isTerminMode && is_array($activeTermin))
            ? (float) ($activeTermin['nilai_pembayaran'] ?? $nilaiKontrak)
            : $nilaiKontrak;
        $namaTermin = ($isTerminMode && is_array($activeTermin))
            ? $s($activeTermin['nama_termin'] ?? "Termin {$romTermin}")
            : 'Sekaligus (100%)';
        $milestone = ($isTerminMode && is_array($activeTermin))
            ? PengadaanCalculationService::labelMilestone((string) ($activeTermin['keterangan_milestone'] ?? ''), $kumulatif, $isLastTermin)
            : 'Prestasi Fisik 100% & BAST Final';
        $kumulatifFmt = rtrim(rtrim(number_format($kumulatif, 2, ',', '.'), '0'), ',') . '%';

        $labelTerminSpasi = $isTerminMode ? " Termin {$romTermin}" : '';
        $labelTerminUpperSpasi = $isTerminMode ? ' TERMIN ' . strtoupper($romTermin) : '';

        $namaBapp = PengadaanKategoriService::namaDokumen('BAPP', $kontrak, 'Berita Acara Prestasi Pekerjaan', $isLastTermin);
        $namaBast = PengadaanKategoriService::namaDokumen('BAST', $kontrak, 'Berita Acara Serah Terima', $isLastTermin);

        $capaianLabel = $isTerminMode
            ? "{$namaTermin} sebesar {$kumulatifFmt} ({$milestone})"
            : '100% (seratus persen)';
        $tahapanBayar = $isTerminMode ? "{$namaTermin} ({$kumulatifFmt})" : 'sekaligus 100%';
        $ketPenyerahan = $isTerminMode
            ? "hasil pekerjaan {$namaTermin} ({$kumulatifFmt})"
            : 'seluruh hasil pekerjaan 100%';

        $klausulPembayaran = $caraBayar === 'termin'
            ? "Pembayaran dilakukan secara bertahap ({$jmlTermin} termin) sesuai prestasi pekerjaan yang dituangkan dalam Berita Acara Serah Terima dan Berita Acara Pembayaran."
            : 'Pembayaran dilakukan secara sekaligus (100%) setelah seluruh pekerjaan selesai dan diterima dengan baik yang dibuktikan dengan Berita Acara Serah Terima.';

        $klausulPho = $kat === 'konstruksi' && $masaPemeliharaan > 0
            ? "Penyedia berkewajiban melaksanakan masa pemeliharaan selama {$masaPemeliharaan} (" . trim(PengadaanCalculationService::penyebut($masaPemeliharaan)) . ') hari kalender terhitung sejak tanggal Serah Terima Pertama Pekerjaan (PHO).'
            : 'Penyedia menjamin mutu dan keaslian hasil pekerjaan sesuai ketentuan kontrak.';

        $katVars = PengadaanKategoriService::variabel($kontrak);

        $bappDocKey = ($isTerminMode && $subId > 0) ? "BAPP_{$subId}" : 'BAPP';
        $bastDocKey = ($isTerminMode && $subId > 0) ? "BAST_{$subId}" : 'BAST';

        $tokens = [
            // Instansi / Satker
            'kementerian' => $s($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
            'nama_satker' => $s($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'alamat_satker' => $s($settings['alamat_instansi'] ?? (($settings['kop_alamat_baris_1'] ?? '') . ' ' . ($settings['kop_alamat_baris_2'] ?? ''))),
            'email_satker' => $s($settings['email_instansi'] ?? 'kendari@basarnas.go.id'),
            'kode_satker' => $s($settings['kode_satker'] ?? 'SARKDI'),
            'no_hp' => $s($settings['telepon_instansi'] ?? '(0401) 3196557'),
            'tahun_anggaran' => $tahunAnggaran,
            'kode_akun' => $s($kontrak['kode_akun'] ?? ''),
            'kode_mak' => $s(
                !empty($kontrak['mak_kode_mak'])
                    ? $kontrak['mak_kode_mak']
                    : (function (string $ka): string {
                        $ka = trim($ka);
                        if ($ka === '') {
                            return '';
                        }
                        $parts = explode('.', $ka);
                        return trim((string) end($parts));
                    })((string) ($kontrak['kode_akun'] ?? ''))
            ),

            // Pejabat
            'nama_kpa' => $s($kpa['nama_lengkap'] ?? ''),
            'nip_kpa' => $s($kpa['nip'] ?? ''),
            'nama_ppk' => $s($ppk['nama_lengkap'] ?? ''),
            'nip_ppk' => $s($ppk['nip'] ?? ''),
            'jabatan_ppk' => $s($ppk['jabatan_pengelola_keuangan'] ?? 'Pejabat Pembuat Komitmen'),
            'nama_pejabat_pengadaan' => $s($pp['nama_lengkap'] ?? ''),
            'nip_pejabat_pengadaan' => $s($pp['nip'] ?? ''),
            'jabatan_pejabat_pengadaan' => $s($pp['jabatan_pengelola_keuangan'] ?? 'Pejabat Pengadaan'),
            'nama_bendahara' => $s($bpp['nama_lengkap'] ?? ''),
            'nip_bendahara' => $s($bpp['nip'] ?? ''),

            // Penyedia / Legalitas
            'nama_perusahaan' => $s($kontrak['nama_perusahaan'] ?? ''),
            'nama_direktur' => $s($kontrak['nama_direktur'] ?? ''),
            'npwp' => $s($kontrak['npwp'] ?? ''),
            'alamat_perusahaan' => $s($kontrak['alamat_perusahaan'] ?? $kontrak['alamat'] ?? ''),
            'email_perusahaan' => $s($kontrak['email_perusahaan'] ?? $kontrak['email'] ?? ''),
            'no_hp_perusahaan' => $s($kontrak['no_hp_perusahaan'] ?? $kontrak['no_hp'] ?? ''),
            'nama_bank' => $s($kontrak['nama_bank'] ?? ''),
            'no_rekening' => $s($kontrak['no_rekening'] ?? ''),
            'atas_nama_rekening' => $s($kontrak['atas_nama_rekening'] ?? ''),
            'kualifikasi_usaha_label' => $kualifikasiLabel,
            'pemilik_manfaat' => $pemilikManfaatRaw !== '' ? $pemilikManfaatRaw : '-',
            'pemilik_manfaat_ket' => $pemilikManfaatKet,
            'pengawas_pekerjaan' => $pengawasPekerjaan,
            'nomor_akta_notaris' => $s($aktaRow['nomor_dokumen'] ?? ''),
            'tgl_akta_notaris' => !empty($aktaRow['tanggal_dokumen']) ? $fmtTgl((string) $aktaRow['tanggal_dokumen']) : '-',

            // Kontrak / Pekerjaan
            'nama_pekerjaan' => $s($kontrak['nama_pekerjaan'] ?? ''),
            'nomor_kontrak' => $s($kontrak['nomor_kontrak'] ?? ''),
            'tgl_kontrak' => $fmtTgl($kontrak['tanggal_kontrak'] ?? null),
            'tgl_mulai' => $fmtTgl($kontrak['tgl_mulai'] ?? null),
            'tgl_selesai' => $fmtTgl($kontrak['tgl_selesai'] ?? null),
            'waktu_pelaksanaan' => (string) $waktuPel,
            'cara_pembayaran' => $caraBayar === 'termin' ? "Termin ({$jmlTermin} tahap)" : 'Sekaligus (100%)',
            'cara_pembayaran_sskk' => $caraBayar === 'termin' ? "Bertahap / Termin ({$jmlTermin} kali pembayaran)" : 'Sekaligus',
            'klausul_pembayaran' => $klausulPembayaran,
            'klausul_pho' => $klausulPho,

            // KAK Alokasi
            'alokasi_tahap_1' => $tahapKak[0] ?? 'Hari ke 1',
            'alokasi_tahap_2' => $tahapKak[1] ?? 'Hari ke 2',
            'alokasi_tahap_3' => $tahapKak[2] ?? 'Hari ke 3',
            'alokasi_tahap_4' => $tahapKak[3] ?? 'Hari ke 4',
            'alokasi_tahap_5' => $tahapKak[4] ?? 'Hari ke 5',

            // Keuangan & Pajak
            'dpp' => $fmtRp($dpp),
            'ppn' => $fmtRp($ppn),
            'ppn_persen' => (string) ($hpsCalc['ppn_persen'] ?? '12%'),
            'label_ppn' => $ppn <= 0.0 ? 'PPN 0% (Non-PKP)' : 'PPN 12% (11/12 × DPP)',
            'kalimat_ppn' => $ppn <= 0.0
                ? 'tidak dikenakan Pajak Pertambahan Nilai (Penyedia Non-PKP / PPN 0%)'
                : 'termasuk Pajak Pertambahan Nilai (PPN 12% sesuai PMK 131/2024: 12% × 11/12 × DPP)',
            'nilai_kontrak' => $fmtRp($nilaiKontrak),
            'terbilang_nilai' => PengadaanCalculationService::terbilangRupiah($nilaiKontrak),
            'jenis_pph_label' => $pph['jenis'],
            'tarif_pph_label' => $pph['tarif_label'],
            'nilai_pph' => $fmtRp($pph['nilai_pph']),
            'nilai_bersih' => $fmtRp($pph['nilai_bersih']),
            'terbilang_nilai_bersih' => PengadaanCalculationService::terbilangRupiah($pph['nilai_bersih']),

            // HPS / Penawaran / Negosiasi
            'dpp_hps' => (string) $hpsCalc['hps']['dpp_fmt'],
            'ppn_hps' => (string) $hpsCalc['hps']['ppn_fmt'],
            'total_hps' => (string) $hpsCalc['hps']['total_fmt'],
            'terbilang_total_hps' => (string) $hpsCalc['hps']['terbilang_total'],
            'dpp_penawaran' => (string) $hpsCalc['penawaran']['dpp_fmt'],
            'ppn_penawaran' => (string) $hpsCalc['penawaran']['ppn_fmt'],
            'total_penawaran' => (string) $hpsCalc['penawaran']['total_fmt'],
            'terbilang_total_penawaran' => (string) $hpsCalc['penawaran']['terbilang_total'],
            'dpp_negosiasi' => (string) $hpsCalc['negosiasi']['dpp_fmt'],
            'ppn_negosiasi' => (string) $hpsCalc['negosiasi']['ppn_fmt'],
            'total_negosiasi' => (string) $hpsCalc['negosiasi']['total_fmt'],
            'terbilang_total_negosiasi' => (string) $hpsCalc['negosiasi']['terbilang_total'],
            'efisiensi_anggaran' => (string) $hpsCalc['efisiensi']['nilai_fmt'],
            'persen_efisiensi' => (string) $hpsCalc['efisiensi']['persen'],
            'terbilang_efisiensi' => (string) $hpsCalc['efisiensi']['terbilang'],

            // Active doc & cross-refs
            'nomor_dokumen' => $nomorDok,
            'tgl_dokumen' => $fmtTgl($tglDokRaw),
            'kalimat_tanggal' => PengadaanCalculationService::kalimatTanggal($tglDokRaw),
            'tgl_kak' => $getDocTgl('KAK'),
            'tgl_hps' => $getDocTgl('HPS'),
            'nomor_upl' => $getDocNo('UPL'),
            'tgl_upl' => $getDocTgl('UPL'),
            'nomor_spes' => $getDocNo('SPES'),
            'tgl_spes' => $getDocTgl('SPES'),
            'nomor_bakn' => $getDocNo('BAKN'),
            'tgl_bakn' => $getDocTgl('BAKN'),
            'kalimat_tanggal_bakn' => PengadaanCalculationService::kalimatTanggal($baknRawTgl),
            'nomor_penawaran' => $s($dokMap['BAKN']['nomor_dokumen'] ?? '', 'SPH-Penyedia'),
            'tgl_penawaran' => $getDocTgl('UPL'),
            'nomor_bahpl' => $getDocNo('BAHPL'),
            'tgl_bahpl' => $getDocTgl('BAHPL'),
            'nomor_sppbj' => $getDocNo('SPPBJ'),
            'tgl_sppbj' => $getDocTgl('SPPBJ'),
            'nomor_spp' => $getDocNo('SPP'),
            'tgl_spp' => $getDocTgl('SPP'),
            'nomor_spmk' => $getDocNo('SPMK'),
            'tgl_spmk' => $getDocTgl('SPMK'),
            'nomor_bapp' => $getDocNo($bappDocKey),
            'tgl_bapp' => $getDocTgl($bappDocKey),
            'nomor_bast' => $getDocNo($bastDocKey),
            'tgl_bast' => $getDocTgl($bastDocKey),
            'nomor_pho' => $nomorPho,
            'tgl_pho' => $fmtTgl($tglPhoRaw),
            'tgl_akhir_pemeliharaan' => $tglAkhirPem,

            // Termin / Tahap
            'nama_termin' => $namaTermin,
            'milestone_termin' => $milestone,
            'kumulatif_persen' => $kumulatifFmt,
            'nilai_termin' => $fmtRp($nilaiTahap),
            'label_termin_spasi' => $labelTerminSpasi,
            'label_termin_upper_spasi' => $labelTerminUpperSpasi,
            'judul_bapp_termin' => $namaBapp . $labelTerminSpasi,
            'judul_bapp_upper' => mb_strtoupper($namaBapp . $labelTerminSpasi, 'UTF-8'),
            'judul_bast_termin' => $namaBast . $labelTerminSpasi,
            'judul_bast_upper' => mb_strtoupper($namaBast . $labelTerminSpasi, 'UTF-8'),
            'judul_bap_termin' => 'Berita Acara Pembayaran' . $labelTerminSpasi,
            'judul_bap_upper' => mb_strtoupper('Berita Acara Pembayaran' . $labelTerminSpasi, 'UTF-8'),
            'capaian_prestasi_bapp' => $capaianLabel,
            'capaian_prestasi_bap' => $capaianLabel,
            'capaian_serah_terima_bast' => $capaianLabel,
            'nilai_pembayaran_bapp' => $fmtRp($nilaiTahap),
            'terbilang_pembayaran_bapp' => PengadaanCalculationService::terbilangRupiah($nilaiTahap),
            'nilai_pembayaran_bast' => $fmtRp($nilaiTahap),
            'terbilang_pembayaran_bast' => PengadaanCalculationService::terbilangRupiah($nilaiTahap),
            'nilai_pembayaran_bap' => $fmtRp($nilaiTahap),
            'terbilang_pembayaran_bap' => PengadaanCalculationService::terbilangRupiah($nilaiTahap),
            'tahap_pembayaran_bap' => $tahapanBayar,
            'tahapan_bayar_bast' => $tahapanBayar,
            'keterangan_penyerahan_bast' => $ketPenyerahan,
        ];

        // Merge PengadaanKategoriService::variabel() (contains lowercase tokens)
        foreach ($katVars as $vk => $vv) {
            $tokens[strtolower((string) $vk)] = (string) $vv;
        }

        // Second pass: expand nested {{token}} references inside dasar_kontrak / dasar_sppbj / etc.
        foreach ($tokens as $tk => $tv) {
            if (str_contains($tv, '{{')) {
                $tokens[$tk] = self::substituteTokens($tv, $tokens);
            }
        }

        return $tokens;
    }

    /**
     * Replace every {{token}} case-insensitively with its value (empty/missing -> '-'),
     * except suffix tokens like label_termin_spasi which must collapse to an empty string (K4-H06).
     *
     * @param array<string, string> $tokens
     */
    private static function substituteTokens(string $text, array $tokens): string
    {
        if ($text === '' || !str_contains($text, '{{')) {
            return PengadaanTextRuns::stripInvisible($text);
        }

        $emptySuffixTokens = ['label_termin_spasi', 'label_termin_upper_spasi'];

        $replaced = preg_replace_callback(
            '/\{\{([^}]+)\}\}/',
            static function (array $m) use ($tokens, $emptySuffixTokens): string {
                $key = strtolower(trim($m[1]));
                $val = PengadaanTextRuns::stripInvisible($tokens[$key] ?? '');
                if ($val !== '') {
                    return $val;
                }
                return in_array($key, $emptySuffixTokens, true) ? '' : '-';
            },
            $text
        );

        $clean = PengadaanTextRuns::stripInvisible($replaced ?? $text);
        // R-03: jaring pengaman agar "Bank Bank ..." tidak pernah tercetak.
        $clean = preg_replace('/\bBank\s+Bank\s+/iu', 'Bank ', $clean) ?? $clean;
        return $clean;
    }

    /**
     * Public wrapper allowing other modules (e.g. SuratDinasCanvasBuilder) to reuse the exact
     * same block resolver with their own token map and datasets.
     *
     * @param list<array<string, mixed>> $blocks
     * @param array<string, string> $tokens
     * @param array<string, mixed> $datasets
     * @param array<string, string> $fields
     * @return list<array<string, mixed>>
     */
    public static function resolveTemplateBlocks(
        array $blocks,
        array $tokens,
        array $datasets,
        array &$fields,
        string $bentukKontrak = ''
    ): array {
        return self::resolveBlocks($blocks, $tokens, $datasets, $bentukKontrak, $fields);
    }

    /**
     * Resolve all 19 block types into structured blocks with registered $fields entries.
     *
     * @param list<array<string, mixed>> $blocks
     * @param array<string, string> $tokens
     * @param array<string, mixed> $datasets
     * @param array<string, string> $fields
     * @return list<array<string, mixed>>
     */
    private static function resolveBlocks(
        array $blocks,
        array $tokens,
        array $datasets,
        string $bentukKontrak,
        array &$fields
    ): array {
        $hasPpnContext = array_key_exists('label_ppn', $tokens);
        $isNonPkp = $hasPpnContext && str_starts_with((string) ($tokens['label_ppn'] ?? ''), 'PPN 0%');
        $sub = static function (mixed $v) use ($tokens, $hasPpnContext, $isNonPkp): string {
            $t = self::substituteTokens((string) ($v ?? ''), $tokens);
            if ($hasPpnContext) {
                if ($isNonPkp) {
                    // K4-M05: teks PPN 12% hardcoded pada template pabrik menyesuaikan kontrak Non-PKP.
                    $t = str_replace(
                        [
                            'Pajak Pertambahan Nilai (PPN 12% sesuai UU HPP)',
                            'Pajak Pertambahan Nilai (PPN 12%)',
                            'termasuk PPN 12%',
                            'termasuk Pajak Pertambahan Nilai (PPN 12%)',
                            'PPN 12%',
                        ],
                        [
                            'Pajak Pertambahan Nilai (PPN 0% / Non-PKP)',
                            'Pajak Pertambahan Nilai (PPN 0% / Non-PKP)',
                            'tanpa PPN (Non-PKP)',
                            'tanpa Pajak Pertambahan Nilai (Non-PKP)',
                            'PPN 0% (Non-PKP)',
                        ],
                        $t
                    );
                    $t = str_replace('(PPN 0% (Non-PKP))', '(PPN 0% / Non-PKP)', $t);
                } else {
                    $t = str_replace(
                        'Pajak Pertambahan Nilai (PPN 12%)',
                        'Pajak Pertambahan Nilai (PPN 12% sesuai PMK 131/2024: 12% × 11/12 × DPP)',
                        $t
                    );
                }
            }
            return $t;
        };
        $out = [];

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $id = (string) ($block['id'] ?? 'blk_' . count($out));
            $type = (string) ($block['type'] ?? 'paragraf');

            switch ($type) {
                case 'kop':
                    $out[] = ['id' => $id, 'type' => 'kop'];
                    break;

                case 'page_break':
                    $out[] = TemplateBlockNormalizer::sanitizePageBreak(array_merge(['id' => $id], $block));
                    break;

                case 'ttd_qr_slot':
                    $out[] = TemplateBlockNormalizer::sanitizeTtdQrSlot(array_merge(['id' => $id], $block));
                    break;

                case 'doc_foto_grid':
                    $out[] = TemplateBlockNormalizer::sanitizeDocFotoGrid(array_merge(['id' => $id], $block));
                    break;

                case 'judul':
                    $titleText = $sub($block['title'] ?? '');
                    $titleRuns = self::registerTextField($id, $titleText, $fields);
                    $subs = [];
                    foreach ($block['subtitles'] ?? [] as $si => $st) {
                        $sText = $sub($st);
                        $subs[] = ['runs' => self::registerTextField("{$id}.s{$si}", $sText, $fields), 'text' => $sText];
                    }
                    $nomorRuns = [];
                    $nomorText = '';
                    if (isset($block['nomor_template']) && trim((string) $block['nomor_template']) !== '') {
                        $nomorText = $sub($block['nomor_template']);
                        $nomorRuns = self::registerTextField("{$id}.no", $nomorText, $fields);
                    }
                    $out[] = [
                        'id' => $id,
                        'type' => 'judul',
                        'page_break_before' => !empty($block['page_break_before']),
                        'title_runs' => $titleRuns,
                        'subtitles' => $subs,
                        'nomor_text' => $nomorText,
                        'nomor_runs' => $nomorRuns,
                    ];
                    break;

                case 'kepala_surat':
                    $out[] = [
                        'id' => $id,
                        'type' => 'kepala_surat',
                        'kota_tanggal_runs' => self::registerTextField("{$id}.kt", $sub($block['kota_tanggal'] ?? ''), $fields),
                        'nomor_runs' => self::registerTextField("{$id}.no", $sub($block['nomor'] ?? ''), $fields),
                        'sifat_runs' => self::registerTextField("{$id}.sf", $sub($block['sifat'] ?? ''), $fields),
                        'lampiran_runs' => self::registerTextField("{$id}.lp", $sub($block['lampiran'] ?? ''), $fields),
                        'hal_runs' => self::registerTextField("{$id}.hl", $sub($block['hal'] ?? ''), $fields),
                    ];
                    break;

                case 'tujuan':
                    $lines = [];
                    foreach ($block['lines'] ?? [] as $li => $line) {
                        $lines[] = self::registerTextField("{$id}.l{$li}", $sub($line), $fields);
                    }
                    $out[] = ['id' => $id, 'type' => 'tujuan', 'lines' => $lines];
                    break;

                case 'subjudul':
                    $txt = $sub($block['text'] ?? '');
                    $out[] = [
                        'id' => $id,
                        'type' => 'subjudul',
                        'text' => $txt,
                        'runs' => self::registerTextField($id, $txt, $fields),
                    ];
                    break;

                case 'pasal':
                    $out[] = [
                        'id' => $id,
                        'type' => 'pasal',
                        'nomor_runs' => self::registerTextField("{$id}.no", $sub($block['nomor'] ?? ''), $fields),
                        'judul_runs' => self::registerTextField("{$id}.jd", $sub($block['judul'] ?? ''), $fields),
                    ];
                    break;

                case 'paragraf':
                    $txt = $sub($block['text'] ?? '');
                    $pEntry = [
                        'id' => $id,
                        'type' => 'paragraf',
                        'text' => $txt,
                        'align' => (string) ($block['align'] ?? 'justify'),
                        'bold' => !empty($block['bold']),
                        'italic' => !empty($block['italic']),
                        'indent_cm' => (float) ($block['indent_cm'] ?? 0),
                        'runs' => self::registerTextField($id, $txt, $fields),
                    ];
                    foreach (['space_before_pt', 'space_after_pt', 'lineHeight'] as $optMetric) {
                        if (array_key_exists($optMetric, $block) && is_numeric($block[$optMetric])) {
                            $pEntry[$optMetric] = (float) $block[$optMetric];
                        }
                    }
                    $out[] = $pEntry;
                    break;

                case 'rich_paragraph':
                    $out[] = self::resolveRichParagraphBlock($block, $id, $sub, $fields);
                    break;

                case 'rich_table':
                    $cleanTbl = TemplateBlockNormalizer::sanitizeRichTable($block);
                    $rowsResolved = [];
                    foreach ($cleanTbl['rows'] as $ri => $row) {
                        $cellsResolved = [];
                        foreach ($row['cells'] as $ci => $cell) {
                            if (!empty($cell['merged_skip'])) {
                                $cellsResolved[] = $cell;
                                continue;
                            }
                            $parasResolved = [];
                            foreach ($cell['paragraphs'] as $pi => $cp) {
                                $parasResolved[] = self::resolveRichParagraphBlock($cp, "{$id}.r{$ri}c{$ci}p{$pi}", $sub, $fields, false);
                            }
                            $cell['paragraphs'] = $parasResolved;
                            $cellsResolved[] = $cell;
                        }
                        $row['cells'] = $cellsResolved;
                        $rowsResolved[] = $row;
                    }
                    $cleanTbl['id'] = $id;
                    $cleanTbl['rows'] = $rowsResolved;
                    $out[] = $cleanTbl;
                    break;

                case 'repeater_table':
                    $cleanRep = TemplateBlockNormalizer::sanitizeRepeaterTable($block);
                    $source = (string) ($cleanRep['source'] ?? 'items');
                    $srcRows = is_array($datasets[$source] ?? null) ? $datasets[$source] : [];
                    $rowsResolved = [];
                    foreach ($srcRows as $ri => $sr) {
                        $cells = [];
                        foreach ($cleanRep['columns'] as $ci => $col) {
                            $ck = (string) ($col['key'] ?? '');
                            $val = (string) ($sr[$ck] ?? '');
                            $cells[] = [
                                'text' => $val,
                                'runs' => $val !== '' ? self::registerTextField("{$id}.d{$ri}c{$ci}", $val, $fields) : [],
                            ];
                        }
                        $rowsResolved[] = ['cells' => $cells];
                    }
                    $cleanRep['id'] = $id;
                    $cleanRep['rows'] = $rowsResolved;
                    $out[] = $cleanRep;
                    break;

                case 'kv_table':
                case 'info_box_table':
                    $rows = [];
                    foreach ($block['rows'] ?? [] as $ri => $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $lbl = $sub($row['label'] ?? '');
                        $val = $sub($row['value'] ?? '');
                        $rows[] = [
                            'label' => $lbl,
                            'label_runs' => self::registerTextField("{$id}.r{$ri}.l", $lbl, $fields),
                            'value_runs' => self::registerTextField("{$id}.r{$ri}.v", $val, $fields),
                        ];
                    }
                    $out[] = [
                        'id' => $id,
                        'type' => $type,
                        'label_cm' => (float) ($block['label_cm'] ?? ($type === 'info_box_table' ? 5.0 : 4.6)),
                        'indent_cm' => (float) ($block['indent_cm'] ?? 0),
                        'borderless' => array_key_exists('borderless', $block) ? (bool) $block['borderless'] : ($type === 'kv_table'),
                        'rows' => $rows,
                    ];
                    break;

                case 'daftar':
                    $style = (string) ($block['style'] ?? 'number');
                    $start = max(1, (int) ($block['start'] ?? 1));
                    $itemsOut = [];
                    foreach (array_values($block['items'] ?? []) as $ii => $it) {
                        if (!is_array($it)) {
                            continue;
                        }
                        $lbl = isset($it['label']) && trim((string) $it['label']) !== ''
                            ? $sub($it['label'])
                            : ($style === 'number' ? ($start + $ii) . '.' : ($style === 'alpha' ? chr(97 + ($ii % 26)) . '.' : ''));
                        $txt = $sub($it['text'] ?? '');
                        $itemsOut[] = [
                            'label' => $lbl,
                            'runs' => self::registerTextField("{$id}.i{$ii}", $txt, $fields),
                        ];
                    }
                    $out[] = [
                        'id' => $id,
                        'type' => 'daftar',
                        'style' => $style,
                        'start' => $start,
                        'indent_cm' => (float) ($block['indent_cm'] ?? 0),
                        'items' => $itemsOut,
                    ];
                    break;

                case 'ketentuan_tab':
                    $rows = [];
                    foreach ($block['rows'] ?? [] as $ri => $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $rows[] = [
                            'num' => $sub($row['num'] ?? ''),
                            'label' => $sub($row['label'] ?? ''),
                            'value_runs' => self::registerTextField("{$id}.r{$ri}", $sub($row['value'] ?? ''), $fields),
                        ];
                    }
                    $out[] = ['id' => $id, 'type' => 'ketentuan_tab', 'rows' => $rows];
                    break;

                case 'data_table':
                    $source = (string) ($block['source'] ?? 'static');
                    $columns = is_array($block['columns'] ?? null) ? $block['columns'] : [];
                    $bodyRows = [];

                    if (in_array($source, ['items', 'bast_items', 'hps_items', 'bakn_teknis', 'bakn_hps', 'bakn_pen', 'bakn_nego'], true)) {
                        $srcRows = is_array($datasets[$source] ?? null) ? $datasets[$source] : [];
                        foreach ($srcRows as $ri => $sr) {
                            $rowType = (string) ($sr['row_type'] ?? 'item');
                            $cells = [];
                            foreach ($columns as $ci => $col) {
                                $ck = (string) ($col['key'] ?? '');
                                $val = (string) ($sr[$ck] ?? '');
                                if ($rowType === 'item' && $ck === 'harga' && $val === '' && isset($sr['harga_satuan'])) {
                                    $val = (string) $sr['harga_satuan'];
                                }
                                $cells[] = [
                                    'text' => $val,
                                    'runs' => $val !== '' ? self::registerTextField("{$id}.d{$ri}c{$ci}", $val, $fields) : [],
                                ];
                            }
                            $bodyRows[] = ['row_type' => $rowType, 'cells' => $cells];
                        }
                    } else {
                        foreach ($block['static_rows'] ?? [] as $ri => $sr) {
                            if (!is_array($sr)) {
                                continue;
                            }
                            $cells = [];
                            foreach ($columns as $ci => $_col) {
                                $val = $sub($sr[$ci] ?? '');
                                $cells[] = [
                                    'text' => $val,
                                    'runs' => self::registerTextField("{$id}.s{$ri}c{$ci}", $val, $fields),
                                ];
                            }
                            $bodyRows[] = ['row_type' => 'item', 'cells' => $cells];
                        }
                    }

                    $colCount = count($columns);
                    $summaryOut = [];
                    foreach ($block['summary_rows'] ?? [] as $si => $sr) {
                        if (!is_array($sr)) {
                            continue;
                        }
                        $colspan = max(1, (int) ($sr['colspan'] ?? max(1, $colCount - 1)));
                        $valueColspan = max(1, (int) ($sr['value_colspan'] ?? 1));
                        $trailingEmpty = max(0, (int) ($sr['trailing_empty'] ?? max(0, $colCount - $colspan - $valueColspan)));
                        $summaryOut[] = [
                            'label_runs' => self::registerTextField("{$id}.sum{$si}.l", $sub($sr['label'] ?? ''), $fields),
                            'value_runs' => self::registerTextField("{$id}.sum{$si}.v", $sub($sr['value'] ?? ''), $fields),
                            'bold' => !empty($sr['bold']),
                            'colspan' => $colspan,
                            'value_colspan' => $valueColspan,
                            'trailing_empty' => $trailingEmpty,
                        ];
                    }

                    $out[] = [
                        'id' => $id,
                        'type' => 'data_table',
                        'source' => $source,
                        'columns' => $columns,
                        'rows' => $bodyRows,
                        'summary_rows' => $summaryOut,
                    ];
                    break;

                case 'ssuk_clauses':
                    $includeSpk = !empty($block['include_spk_terms']) && $bentukKontrak !== 'PERJ';
                    $spkTermsOut = [];
                    if ($includeSpk) {
                        foreach ($block['spk_terms'] ?? [] as $ti => $term) {
                            if (!is_array($term)) {
                                continue;
                            }
                            $isiOut = [];
                            foreach ($term['isi'] ?? [] as $ii => $isi) {
                                if (!is_array($isi)) {
                                    continue;
                                }
                                $isiOut[] = [
                                    'n' => (string) ($isi['n'] ?? ''),
                                    'd' => (int) ($isi['d'] ?? 0),
                                    'b' => !empty($isi['b']),
                                    'runs' => self::registerTextField("{$id}.st{$ti}.i{$ii}", $sub($isi['t'] ?? ''), $fields),
                                ];
                            }
                            $spkTermsOut[] = [
                                'n' => (string) ($term['n'] ?? ''),
                                'judul_runs' => self::registerTextField("{$id}.st{$ti}.jd", $sub($term['judul'] ?? ''), $fields),
                                'isi' => $isiOut,
                            ];
                        }
                    }

                    $ssukItemsOut = [];
                    foreach ($block['ssuk_items'] ?? [] as $si => $item) {
                        if (!is_array($item)) {
                            continue;
                        }
                        if (isset($item['bab'])) {
                            $ssukItemsOut[] = [
                                'is_bab' => true,
                                'n' => (string) ($item['n'] ?? ''),
                                'bab_runs' => self::registerTextField("{$id}.si{$si}.bab", $sub($item['bab']), $fields),
                            ];
                            continue;
                        }
                        $isiOut = [];
                        foreach ($item['isi'] ?? [] as $ii => $isi) {
                            if (!is_array($isi)) {
                                continue;
                            }
                            $isiOut[] = [
                                'n' => (string) ($isi['n'] ?? ''),
                                'd' => (int) ($isi['d'] ?? 0),
                                'b' => !empty($isi['b']),
                                'runs' => self::registerTextField("{$id}.si{$si}.i{$ii}", $sub($isi['t'] ?? ''), $fields),
                            ];
                        }
                        $ssukItemsOut[] = [
                            'is_bab' => false,
                            'n' => (string) ($item['n'] ?? ''),
                            'judul_runs' => self::registerTextField("{$id}.si{$si}.jd", $sub($item['judul'] ?? ''), $fields),
                            'isi' => $isiOut,
                        ];
                    }

                    $out[] = [
                        'id' => $id,
                        'type' => 'ssuk_clauses',
                        'include_spk_terms' => $includeSpk,
                        'spk_title_runs' => $includeSpk ? self::registerTextField("{$id}.sttl", $sub($block['spk_title'] ?? 'SYARAT UMUM'), $fields) : [],
                        'spk_subtitle_runs' => $includeSpk ? self::registerTextField("{$id}.ssub", $sub($block['spk_subtitle'] ?? ''), $fields) : [],
                        'ssuk_title_runs' => self::registerTextField("{$id}.utl", $sub($block['ssuk_title'] ?? 'SYARAT-SYARAT UMUM KONTRAK (SSUK)'), $fields),
                        'ssuk_subtitle_runs' => self::registerTextField("{$id}.usub", $sub($block['ssuk_subtitle'] ?? ''), $fields),
                        'spk_terms' => $spkTermsOut,
                        'ssuk_items' => $ssukItemsOut,
                    ];
                    break;

                case 'sskk_table':
                    $rowsOut = [];
                    foreach ($block['rows'] ?? [] as $ri => $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $isiOut = [];
                        foreach ($row['isi'] ?? [] as $ii => $isi) {
                            if (!is_array($isi)) {
                                continue;
                            }
                            $isiOut[] = [
                                'b' => !empty($isi['b']),
                                'runs' => self::registerTextField("{$id}.r{$ri}.i{$ii}", $sub($isi['t'] ?? ''), $fields),
                            ];
                        }
                        $rowsOut[] = [
                            'klausul_runs' => self::registerTextField("{$id}.r{$ri}.kl", $sub($row['klausul'] ?? ''), $fields),
                            'no_ssuk' => $sub($row['no_ssuk'] ?? ''),
                            'isi' => $isiOut,
                        ];
                    }
                    $out[] = ['id' => $id, 'type' => 'sskk_table', 'rows' => $rowsOut];
                    break;

                case 'kuitansi_header':
                    $pttd = is_array($block['penerimaan_ttd'] ?? null) ? $block['penerimaan_ttd'] : [];
                    $ttdLines = [];
                    foreach ($pttd['lines'] ?? [] as $li => $ln) {
                        $ttdLines[] = self::registerTextField("{$id}.tl{$li}", $sub($ln), $fields);
                    }
                    $out[] = [
                        'id' => $id,
                        'type' => 'kuitansi_header',
                        'ta_label' => $sub($block['ta_label'] ?? 'Tahun Anggaran'),
                        'ta_value_runs' => self::registerTextField("{$id}.ta", $sub($block['ta_value'] ?? ''), $fields),
                        'mak_label' => $sub($block['mak_label'] ?? 'Mata Anggaran'),
                        'mak_value_runs' => self::registerTextField("{$id}.mak", $sub($block['mak_value'] ?? ''), $fields),
                        'title_runs' => self::registerTextField("{$id}.ttl", $sub($block['title'] ?? 'KUITANSI'), $fields),
                        'nomor_runs' => self::registerTextField("{$id}.no", $sub($block['nomor'] ?? ''), $fields),
                        'sudah_terima_runs' => self::registerTextField("{$id}.st", $sub($block['sudah_terima'] ?? ''), $fields),
                        'uang_sejumlah_runs' => self::registerTextField("{$id}.us", $sub($block['uang_sejumlah'] ?? ''), $fields),
                        'untuk_pembayaran_runs' => self::registerTextField("{$id}.up", $sub($block['untuk_pembayaran'] ?? ''), $fields),
                        'jumlah_box_runs' => self::registerTextField("{$id}.jb", $sub($block['jumlah_box'] ?? ''), $fields),
                        'catatan_pajak_runs' => self::registerTextField("{$id}.cp", $sub($block['catatan_pajak'] ?? ''), $fields),
                        'penerimaan_lines' => $ttdLines,
                        'penerimaan_nama_runs' => self::registerTextField("{$id}.pn", $sub($pttd['nama'] ?? ''), $fields),
                        'penerimaan_nip_runs' => self::registerTextField("{$id}.pr", $sub($pttd['nip_or_role'] ?? ''), $fields),
                        'penerimaan_meterai' => $sub($pttd['meterai'] ?? ''),
                    ];
                    break;

                case 'foto_grid':
                    $out[] = [
                        'id' => $id,
                        'type' => 'foto_grid',
                        'groups' => $datasets['lpp_dokumentasi'] ?? ['sebelum' => [], 'pelaksanaan' => [], 'sesudah' => []],
                    ];
                    break;

                case 'tanda_tangan':
                    $colsOut = [];
                    foreach ($block['columns'] ?? [] as $ci => $col) {
                        if (!is_array($col)) {
                            continue;
                        }
                        $linesOut = [];
                        foreach ($col['lines'] ?? [] as $li => $ln) {
                            $linesOut[] = self::registerTextField("{$id}.c{$ci}.l{$li}", $sub($ln), $fields);
                        }
                        $colsOut[] = [
                            'lines' => $linesOut,
                            'nama_runs' => self::registerTextField("{$id}.c{$ci}.nm", $sub($col['nama'] ?? ''), $fields),
                            'nip_runs' => self::registerTextField("{$id}.c{$ci}.nr", $sub($col['nip_or_role'] ?? ''), $fields),
                            'meterai' => isset($col['meterai']) && trim((string) $col['meterai']) !== '' ? $sub($col['meterai']) : '',
                        ];
                    }
                    $out[] = ['id' => $id, 'type' => 'tanda_tangan', 'columns' => $colsOut];
                    break;

                case 'tembusan':
                    $itemsOut = [];
                    foreach ($block['items'] ?? [] as $ii => $it) {
                        $itemsOut[] = self::registerTextField("{$id}.i{$ii}", $sub($it), $fields);
                    }
                    $out[] = ['id' => $id, 'type' => 'tembusan', 'items' => $itemsOut];
                    break;

                case 'hr_line':
                    $out[] = ['id' => $id, 'type' => 'hr_line'];
                    break;

                default:
                    $txt = $sub($block['text'] ?? '');
                    $out[] = [
                        'id' => $id,
                        'type' => 'paragraf',
                        'text' => $txt,
                        'align' => 'left',
                        'bold' => false,
                        'italic' => false,
                        'indent_cm' => 0.0,
                        'runs' => self::registerTextField($id, $txt, $fields),
                    ];
                    break;
            }
        }

        return $out;
    }

    /**
     * Resolve a v2 rich_paragraph (block or table-cell paragraph) with {{token}} substitution
     * while preserving exact OOXML run-level formatting and spacing.
     *
     * @param array<string, mixed> $block
     * @param callable(mixed): string $sub
     * @param array<string, string> $fields
     * @return array<string, mixed>
     */
    private static function resolveRichParagraphBlock(array $block, string $keyPrefix, callable $sub, array &$fields, bool $withBlockMeta = true): array
    {
        $clean = TemplateBlockNormalizer::sanitizeRichParagraph($block, $withBlockMeta);
        $runsIn = is_array($clean['runs'] ?? null) ? $clean['runs'] : [];
        $runsOut = [];
        $multi = count($runsIn) > 1;
        foreach (array_values($runsIn) as $ri => $r) {
            $txt = $sub($r['text'] ?? '');
            $fk = $multi ? "{$keyPrefix}.r{$ri}" : $keyPrefix;
            $fields[$fk] = $txt;
            $entry = [
                'key' => $fk,
                'text' => $txt,
                'bold' => !empty($r['bold']),
                'italic' => !empty($r['italic']),
                'underline' => !empty($r['underline']),
            ];
            if (!empty($r['strike'])) {
                $entry['strike'] = true;
            }
            if (!empty($r['sup'])) {
                $entry['sup'] = true;
            } elseif (!empty($r['sub'])) {
                $entry['sub'] = true;
            }
            if (isset($r['color']) && is_string($r['color']) && $r['color'] !== '') {
                $entry['color'] = (string) $r['color'];
            }
            if (isset($r['font'])) {
                $entry['font'] = (string) $r['font'];
            }
            if (isset($r['size_pt'])) {
                $entry['size_pt'] = (float) $r['size_pt'];
            }
            $runsOut[] = $entry;
        }
        $clean['runs'] = $runsOut;
        if ($withBlockMeta) {
            $clean['id'] = $keyPrefix;
            $clean['type'] = 'rich_paragraph';
        }
        return $clean;
    }
}
