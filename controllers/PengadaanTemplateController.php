<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/helpers/PengadaanTextRuns.php',
    '/models/AppSettingModel.php',
    '/models/PengadaanTemplateModel.php',
    '/services/PengadaanPanduanService.php',
    '/services/doc_template/TemplatePageStyle.php',
    '/services/doc_template/TemplateBlockNormalizer.php',
    '/services/doc_template/DocxOoxmlImporter.php',
    '/services/doc_template/PengadaanTokenProvider.php',
    '/services/doc_template/AdministrasiTokenContract.php',
    '/services/doc_template/GeminiTokenSuggester.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class PengadaanTemplateController extends Controller
{
    /** @var array<string, string> */
    public const KATEGORI_LABELS = [
        'jasa_lainnya' => 'Dasar / Jasa Lainnya',
        'barang' => 'Pengadaan Barang',
        'konstruksi' => 'Pekerjaan Konstruksi',
        'konsultansi' => 'Jasa Konsultansi',
    ];

    /**
     * Daftar ringkas token dinamis {{...}} untuk chip sisip cepat pada editor template.
     *
     * @return array<string, list<string>>
     */
    public static function tokenGroups(): array
    {
        return [
            'Instansi & Pejabat' => [
                'kementerian', 'nama_satker', 'alamat_satker', 'email_satker', 'kode_satker',
                'no_hp', 'tahun_anggaran', 'kode_akun', 'kode_mak',
                'nama_kpa', 'nip_kpa', 'nama_ppk', 'nip_ppk', 'jabatan_ppk',
                'nama_pejabat_pengadaan', 'nip_pejabat_pengadaan', 'jabatan_pejabat_pengadaan',
                'nama_bendahara', 'nip_bendahara',
            ],
            'Penyedia & Legalitas' => [
                'nama_perusahaan', 'nama_direktur', 'npwp', 'kualifikasi_usaha_label',
                'pemilik_manfaat', 'pemilik_manfaat_ket', 'alamat_perusahaan',
                'email_perusahaan', 'no_hp_perusahaan', 'nama_bank', 'no_rekening',
                'atas_nama_rekening', 'nomor_akta_notaris', 'tgl_akta_notaris',
            ],
            'Kontrak & Jadwal' => [
                'nama_pekerjaan', 'nomor_kontrak', 'tgl_kontrak', 'tgl_mulai', 'tgl_selesai',
                'waktu_pelaksanaan', 'terbilang_waktu_pelaksanaan', 'masa_pemeliharaan',
                'terbilang_masa_pemeliharaan', 'pengawas_pekerjaan', 'cara_pembayaran', 'cara_pembayaran_sskk',
                'metode_pemilihan', 'jenis_kontrak', 'sebutan_kontrak', 'singkatan_kontrak',
                'klausul_pembayaran', 'klausul_pho', 'dasar_kontrak', 'dasar_sppbj',
                'kak_dasar_mulai', 'kak_dokumen_kontrak',
                'alokasi_tahap_1', 'alokasi_tahap_2', 'alokasi_tahap_3', 'alokasi_tahap_4', 'alokasi_tahap_5',
            ],
            'Keuangan & Pajak' => [
                'dpp', 'ppn', 'ppn_persen', 'nilai_kontrak', 'terbilang_nilai',
                'jenis_pph_label', 'tarif_pph_label', 'nilai_pph', 'nilai_bersih', 'terbilang_nilai_bersih',
                'dpp_hps', 'ppn_hps', 'total_hps', 'terbilang_total_hps',
                'dpp_penawaran', 'ppn_penawaran', 'total_penawaran', 'terbilang_total_penawaran',
                'dpp_negosiasi', 'ppn_negosiasi', 'total_negosiasi', 'terbilang_total_negosiasi',
                'efisiensi_anggaran', 'persen_efisiensi', 'terbilang_efisiensi',
            ],
            'Dokumen Hulu' => [
                'nomor_dokumen', 'tgl_dokumen', 'kalimat_tanggal', 'kalimat_tanggal_bakn',
                'tgl_kak', 'tgl_hps', 'nomor_upl', 'tgl_upl', 'nomor_spes', 'tgl_spes',
                'nomor_bakn', 'tgl_bakn', 'nomor_penawaran', 'tgl_penawaran',
                'nomor_bahpl', 'tgl_bahpl', 'nomor_sppbj', 'tgl_sppbj',
                'nomor_spp', 'tgl_spp', 'nomor_spmk', 'tgl_spmk', 'nomor_bapp', 'tgl_bapp', 'nomor_bast', 'tgl_bast',
                'nomor_pho', 'tgl_pho', 'tgl_akhir_pemeliharaan',
            ],
            'Termin & Judul' => [
                'nama_termin', 'milestone_termin', 'kumulatif_persen', 'nilai_termin',
                'label_termin_spasi', 'label_termin_upper_spasi',
                'judul_undangan', 'singkatan_undangan', 'judul_hasil_pemilihan',
                'judul_hasil_pemilihan_upper', 'singkatan_hasil_pemilihan',
                'judul_bapp', 'singkatan_bapp', 'judul_bapp_termin', 'judul_bapp_upper',
                'judul_bast', 'singkatan_bast', 'judul_bast_termin', 'judul_bast_upper',
                'judul_bap_termin', 'judul_bap_upper',
                'capaian_prestasi_bapp', 'capaian_prestasi_bap', 'capaian_serah_terima_bast',
                'nilai_pembayaran_bapp', 'terbilang_pembayaran_bapp',
                'nilai_pembayaran_bast', 'terbilang_pembayaran_bast',
                'nilai_pembayaran_bap', 'terbilang_pembayaran_bap',
                'tahap_pembayaran_bap', 'tahapan_bayar_bast', 'keterangan_penyerahan_bast',
            ],
        ];
    }

    private static function authorizeTemplateModul(string $modul, string $action = 'view', bool $isApi = false): void
    {
        AuthHelper::requireLogin($isApi);
        $allowed = ($modul === 'administrasi')
            ? (AuthHelper::can('arsip', $action) || AuthHelper::can('master', $action))
            : (AuthHelper::can('pengadaan', $action) || AuthHelper::can('master', $action));
        if (!$allowed) {
            Router::renderError(
                403,
                'Akses Ditolak',
                'Anda tidak memiliki hak akses untuk mengelola template modul ' . ($modul === 'administrasi' ? 'Administrasi / Surat Dinas' : 'Pengadaan Barang & Jasa') . '.',
                $isApi
            );
        }
    }

    private static function listUrlForModul(string $modul): string
    {
        return AppUrlHelper::url($modul === 'administrasi' ? '?page=administrasi_template' : '?page=pengadaan_template');
    }

    public function index(): void
    {
        self::authorizeTemplateModul('pengadaan', 'view');
        $this->renderCatalog('pengadaan');
    }

    public function indexAdministrasi(): void
    {
        self::authorizeTemplateModul('administrasi', 'view');
        $this->renderCatalog('administrasi');
    }

    private function renderCatalog(string $modul): void
    {
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $templates = (new PengadaanTemplateModel($pdo))->allByModul($modul);
        $isAdm = ($modul === 'administrasi');

        $uniqueCodes = [];
        $numberedCount = 0;
        $customizedCount = 0;
        foreach ($templates as $tpl) {
            $uniqueCodes[(string) $tpl['kode_dokumen']] = true;
            if (!empty($tpl['is_numbered'])) {
                $numberedCount++;
            }
            if ((string) $tpl['blocks_json'] !== (string) $tpl['default_blocks_json']) {
                $customizedCount++;
            }
        }

        $kategoriLabels = $isAdm ? PengadaanTemplateModel::KATEGORI_ADMINISTRASI : self::KATEGORI_LABELS;
        $canPengadaan = AuthHelper::can('pengadaan', 'view') || AuthHelper::can('master', 'view');
        $canAdm = AuthHelper::can('arsip', 'view') || AuthHelper::can('master', 'view');

        $this->render('pengadaan/template_list', [
            'pageTitle' => ($isAdm ? 'Template Surat Dinas — ' : 'Template Dokumen Pengadaan — ') . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $isAdm ? 'Template Surat Dinas' : 'Template Pengadaan',
            'breadcrumb' => $isAdm ? 'Master Data / Administrasi / Template Surat Dinas' : 'Master Data / Pengadaan Barang & Jasa / Template Pengadaan',
            'settings' => $settings,
            'modul' => $modul,
            'templates' => $templates,
            'kategoriLabels' => $kategoriLabels,
            'pengadaanKategoriLabels' => self::KATEGORI_LABELS,
            'administrasiKategoriLabels' => PengadaanTemplateModel::KATEGORI_ADMINISTRASI,
            'faseOptions' => PengadaanPanduanService::FASE,
            'canPengadaan' => $canPengadaan,
            'canAdministrasi' => $canAdm,
            'stats' => [
                'total' => count($templates),
                'kode_unik' => count($uniqueCodes),
                'bernomor' => $numberedCount,
                'customized' => $customizedCount,
            ],
        ], 'app');
    }

    public function editForm(): void
    {
        AuthHelper::requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $tpl = (new PengadaanTemplateModel($pdo))->find($id);

        if ($tpl === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $modul = (string) ($tpl['modul'] ?? 'pengadaan');
        self::authorizeTemplateModul($modul, 'edit');
        $isAdm = ($modul === 'administrasi');

        $provider = $isAdm ? new AdministrasiTokenContract() : new PengadaanTokenProvider();
        $pageStyle = TemplatePageStyle::fromJson(
            isset($tpl['page_style_json']) && is_string($tpl['page_style_json']) ? $tpl['page_style_json'] : null,
            ['orientation' => (string) ($tpl['orientation'] ?? 'portrait'), 'is_pengadaan' => !$isAdm]
        );
        $sampleTokens = $provider->sampleTokens($settings, $tpl);

        ob_start();
        $kopData = $settings;
        require (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/views/components/kop_surat.php';
        $kopHtml = (string) ob_get_clean();

        $kategoriMap = $isAdm ? PengadaanTemplateModel::KATEGORI_ADMINISTRASI : self::KATEGORI_LABELS;
        $previewDocType = $isAdm ? 'administrasi_tpl' : 'pengadaan_tpl';

        $this->render('pengadaan/template_edit', [
            'pageTitle' => 'Edit Template ' . $tpl['kode_dokumen'] . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Canvas Template: ' . $tpl['kode_dokumen'],
            'breadcrumb' => ($isAdm ? 'Administrasi / Template Surat Dinas / ' : 'Pengadaan Barang & Jasa / Template Pengadaan / ') . $tpl['kode_dokumen'],
            'settings' => $settings,
            'template' => $tpl,
            'modul' => $modul,
            'backUrl' => self::listUrlForModul($modul),
            'kategoriLabel' => $kategoriMap[(string) $tpl['kategori']] ?? (string) $tpl['kategori'],
            'isCustomized' => ((string) $tpl['blocks_json'] !== (string) $tpl['default_blocks_json'])
                || ((string) ($tpl['page_style_json'] ?? '') !== (string) ($tpl['default_page_style_json'] ?? '')),
            'faseOptions' => $isAdm ? ['Administrasi'] : PengadaanPanduanService::FASE,
            'previewUrl' => AppUrlHelper::url('?page=doc_canvas&doc_type=' . $previewDocType . '&ref_id=' . $id . '&preview=1'),
            'aiSuggestUrl' => AppUrlHelper::url('?api=pengadaan_template_ai_suggest'),
            'aiConfigured' => GeminiTokenSuggester::isConfigured($settings),
            'tokenGroups' => $provider->tokenGroups(),
            'repeaterSources' => $provider->repeaterSources(),
            'sampleTokens' => $sampleTokens,
            'pageStyle' => $pageStyle,
            'kopHtml' => $kopHtml,
            'extraScripts' => ['js/word_table_manager.js', 'js/template_canvas_editor.js'],
        ], 'app');
    }

    public function update(): void
    {
        AuthHelper::requireLogin();
        CsrfHelper::requireValid();

        $wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $respond = function (bool $ok, string $message, int $id = 0, int $status = 200) use ($wantsJson): void {
            if ($wantsJson) {
                $this->json(['ok' => $ok, 'message' => $message], $status);
                return;
            }
            $this->flash($ok ? 'success' : 'error', $message);
            $this->redirect(AppUrlHelper::url($id > 0 ? '?page=pengadaan_template_edit&id=' . $id : '?page=pengadaan_template'));
        };

        $id = (int) ($_POST['id_template'] ?? 0);
        if ($id <= 0) {
            $respond(false, 'ID template tidak valid.', 0, 400);
            return;
        }

        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $existing = $tplModel->find($id);
        if ($existing === null) {
            $respond(false, 'Template dokumen tidak ditemukan.', 0, 404);
            return;
        }
        self::authorizeTemplateModul((string) ($existing['modul'] ?? 'pengadaan'), 'edit', $wantsJson);

        $rawPayload = $_POST['blocks_payload'] ?? '';
        $decoded = null;
        if (is_string($rawPayload) && trim($rawPayload) !== '') {
            $decoded = json_decode($rawPayload, true);
        } elseif (isset($_POST['blocks']) && is_array($_POST['blocks'])) {
            $decoded = $_POST['blocks'];
        }

        if (!is_array($decoded)) {
            $respond(false, 'Format data redaksi template tidak valid.', $id, 400);
            return;
        }

        $pageStyle = null;
        $rawPs = $_POST['page_style_payload'] ?? '';
        if (is_string($rawPs) && trim($rawPs) !== '') {
            $psDecoded = json_decode($rawPs, true);
            if (is_array($psDecoded)) {
                $pageStyle = TemplatePageStyle::sanitize($psDecoded);
            }
        }

        $useKop = null;
        if (array_key_exists('use_kop_payload', $_POST)) {
            $useKop = ((string) $_POST['use_kop_payload']) === '1';
        }

        try {
            $merged = self::mergeEditedBlocks($existing['blocks'], $decoded, $useKop !== null);
            $ok = $tplModel->updateBlocks($id, $merged, AuthHelper::id(), $pageStyle, $useKop !== null, $useKop);
            if (!$ok) {
                $respond(false, 'Gagal memperbarui template dokumen.', $id, 500);
            } else {
                $respond(true, "Template {$existing['kode_dokumen']} berhasil disimpan.");
            }
        } catch (InvalidArgumentException $e) {
            $respond(false, $e->getMessage(), $id, 400);
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::update error: ' . $e->getMessage());
            $respond(false, 'Terjadi kesalahan saat menyimpan template dokumen.', $id, 500);
        }
    }

    public function aiSuggest(): void
    {
        AuthHelper::requireLogin(true);
        CsrfHelper::requireValid(true);

        $id = (int) ($_POST['id_template'] ?? 0);
        $tpl = (new PengadaanTemplateModel(Database::pdo()))->find($id);
        $modul = (string) ($tpl['modul'] ?? 'pengadaan');
        self::authorizeTemplateModul($modul, 'edit', true);

        $settings = (new AppSettingModel(Database::pdo()))->get();
        $rawPayload = (string) ($_POST['blocks_payload'] ?? '');
        $blocks = json_decode($rawPayload, true);
        if (!is_array($blocks) || $blocks === []) {
            $blocks = is_array($tpl['blocks'] ?? null) ? $tpl['blocks'] : [];
        }
        if ($blocks === []) {
            $this->json(['ok' => false, 'message' => 'Isi template kosong.', 'suggestions' => []], 400);
            return;
        }

        $provider = $modul === 'administrasi' ? new AdministrasiTokenContract() : new PengadaanTokenProvider();
        $result = GeminiTokenSuggester::suggest($blocks, $provider, $settings);
        $this->json($result, $result['ok'] ? 200 : 422);
    }

    public function reset(): void
    {
        AuthHelper::requireLogin();
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        if ($id <= 0) {
            $this->flash('error', 'ID template tidak valid.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $existing = $tplModel->find($id);
        if ($existing === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }
        self::authorizeTemplateModul((string) ($existing['modul'] ?? 'pengadaan'), 'delete');

        if ($tplModel->resetToDefault($id, AuthHelper::id())) {
            $this->flash('success', "Template {$existing['kode_dokumen']} berhasil dikembalikan ke redaksi standar.");
        } else {
            $this->flash('error', 'Gagal mereset template dokumen.');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
    }

    public function createForm(): void
    {
        $reqModul = strtolower(trim((string) ($_GET['modul'] ?? 'pengadaan')));
        $modul = in_array($reqModul, PengadaanTemplateModel::MODUL_VALID, true) ? $reqModul : 'pengadaan';
        self::authorizeTemplateModul($modul, 'edit');

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $isAdm = ($modul === 'administrasi');

        $this->render('pengadaan/template_form', [
            'pageTitle' => ($isAdm ? 'Tambah Template Surat Dinas — ' : 'Tambah Template Dokumen — ') . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $isAdm ? 'Tambah Template Surat Dinas' : 'Tambah Template Pengadaan',
            'breadcrumb' => $isAdm ? 'Master Data / Administrasi / Template Surat Dinas / Tambah' : 'Master Data / Pengadaan Barang & Jasa / Template Pengadaan / Tambah',
            'settings' => $settings,
            'modul' => $modul,
            'kategoriLabels' => self::KATEGORI_LABELS,
            'administrasiKategoriLabels' => PengadaanTemplateModel::KATEGORI_ADMINISTRASI,
            'faseOptions' => PengadaanPanduanService::FASE,
            'canPengadaan' => AuthHelper::can('pengadaan', 'edit') || AuthHelper::can('master', 'edit'),
            'canAdministrasi' => AuthHelper::can('arsip', 'edit') || AuthHelper::can('master', 'edit'),
        ], 'app');
    }

    public function store(): void
    {
        $reqModul = strtolower(trim((string) ($_POST['modul'] ?? 'pengadaan')));
        $modul = in_array($reqModul, PengadaanTemplateModel::MODUL_VALID, true) ? $reqModul : 'pengadaan';
        self::authorizeTemplateModul($modul, 'edit');
        CsrfHelper::requireValid();

        try {
            $tplModel = new PengadaanTemplateModel(Database::pdo());
            $newId = $tplModel->create([
                'modul' => $modul,
                'kode_dokumen' => (string) ($_POST['kode_dokumen'] ?? ''),
                'kategori' => (string) ($_POST['kategori'] ?? ($modul === 'administrasi' ? 'surat_keluar' : 'jasa_lainnya')),
                'nama_dokumen' => (string) ($_POST['nama_dokumen'] ?? ''),
                'fase' => $modul === 'administrasi' ? 'Administrasi' : (string) ($_POST['fase'] ?? 'Persiapan'),
                'urutan' => (string) ($_POST['urutan'] ?? '99'),
                'is_numbered' => isset($_POST['is_numbered']) ? 1 : 0,
                'orientation' => (string) ($_POST['orientation'] ?? 'portrait'),
                'use_kop' => isset($_POST['use_kop']) ? 1 : 0,
            ], AuthHelper::id());
            $this->flash('success', 'Template kustom berhasil dibuat. Susun redaksi dan token {{...}} melalui editor.', 'Template Ditambahkan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $newId));
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menambah template dokumen.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_add&modul=' . $modul));
    }

    public function duplicate(): void
    {
        AuthHelper::requireLogin();
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $src = $tplModel->find($id);
        if ($src === null) {
            $this->flash('error', 'Template sumber tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }
        $modul = (string) ($src['modul'] ?? 'pengadaan');
        self::authorizeTemplateModul($modul, 'edit');

        try {
            $newId = $tplModel->duplicate($id, AuthHelper::id());
            if ($newId === null) {
                $this->flash('error', 'Template sumber tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(self::listUrlForModul($modul));
            }
            $this->flash('success', 'Template berhasil diduplikat menjadi template kustom. Sesuaikan redaksinya.', 'Duplikat Dibuat');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $newId));
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::duplicate error: ' . $e->getMessage());
            $this->flash('error', 'Gagal menduplikat template dokumen.', 'Gagal');
            $this->redirect(self::listUrlForModul($modul));
        }
    }

    public function delete(): void
    {
        AuthHelper::requireLogin();
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $src = $tplModel->find($id);
        if ($src === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }
        $modul = (string) ($src['modul'] ?? 'pengadaan');
        self::authorizeTemplateModul($modul, 'delete');

        try {
            $ok = $tplModel->deleteCustom($id);
            if ($ok) {
                $this->flash('success', 'Template kustom berhasil dihapus.', 'Terhapus');
            } else {
                $this->flash('error', 'Template dokumen tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Gagal menghapus template dokumen.', 'Gagal');
        }

        $this->redirect(self::listUrlForModul($modul));
    }

    public function exportJson(): void
    {
        AuthHelper::requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        $tpl = (new PengadaanTemplateModel(Database::pdo()))->find($id);
        if ($tpl === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Template dokumen tidak ditemukan.');
        }
        self::authorizeTemplateModul((string) ($tpl['modul'] ?? 'pengadaan'), 'view');

        $payload = [
            'meta' => [
                'modul' => $tpl['modul'] ?? 'pengadaan',
                'kode_dokumen' => $tpl['kode_dokumen'],
                'kategori' => $tpl['kategori'],
                'nama_dokumen' => $tpl['nama_dokumen'],
                'fase' => $tpl['fase'],
                'urutan' => $tpl['urutan'],
                'is_numbered' => !empty($tpl['is_numbered']) ? 1 : 0,
                'orientation' => $tpl['orientation'],
                'use_kop' => !empty($tpl['use_kop']) ? 1 : 0,
            ],
            'page_style' => $tpl['page_style'] ?? null,
            'blocks' => $tpl['blocks'],
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $safeKode = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $tpl['kode_dokumen']) ?: 'template';
        $safeKat = preg_replace('/[^a-z0-9_]/', '_', (string) $tpl['kategori']) ?: 'umum';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="template-' . $safeKode . '-' . $safeKat . '.json"');
        echo $json !== false ? $json : '{}';
        exit;
    }

    public function updateMeta(): void
    {
        AuthHelper::requireLogin();
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $existing = $tplModel->find($id);
        if ($existing === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }
        self::authorizeTemplateModul((string) ($existing['modul'] ?? 'pengadaan'), 'edit');

        try {
            $tplModel->updateMeta($id, [
                'nama_dokumen' => (string) ($_POST['nama_dokumen'] ?? $existing['nama_dokumen']),
                'fase' => (string) ($_POST['fase'] ?? $existing['fase']),
                'urutan' => (string) ($_POST['urutan'] ?? $existing['urutan']),
                'is_numbered' => isset($_POST['is_numbered']) ? 1 : 0,
                'orientation' => (string) ($_POST['orientation'] ?? $existing['orientation']),
                'use_kop' => isset($_POST['use_kop']) ? 1 : 0,
            ], AuthHelper::id());
            $this->flash('success', 'Metadata template berhasil diperbarui.');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::updateMeta error: ' . $e->getMessage());
            $this->flash('error', 'Gagal memperbarui metadata template.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
    }

    public function import(): void
    {
        $reqModul = strtolower(trim((string) ($_POST['modul'] ?? 'pengadaan')));
        $modul = in_array($reqModul, PengadaanTemplateModel::MODUL_VALID, true) ? $reqModul : 'pengadaan';
        self::authorizeTemplateModul($modul, 'edit');
        CsrfHelper::requireValid();

        try {
            $file = $_FILES['import_file'] ?? null;
            if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Pilih berkas template (.json atau .docx) yang valid untuk diimpor.');
            }
            $size = (int) ($file['size'] ?? 0);
            if ($size <= 0 || $size > 5 * 1024 * 1024) {
                throw new InvalidArgumentException('Ukuran berkas impor maksimal 5 MB.');
            }
            $origName = (string) ($file['name'] ?? '');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $tmp = (string) ($file['tmp_name'] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new InvalidArgumentException('Sumber berkas impor tidak valid.');
            }

            if ($ext === 'json') {
                $raw = (string) file_get_contents($tmp);
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    throw new InvalidArgumentException('Berkas JSON tidak valid.');
                }
                $metaSrc = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : $decoded;
                $blocksRaw = $decoded['blocks'] ?? ($decoded['blocks_json'] ?? null);
                if (is_string($blocksRaw)) {
                    $blocksRaw = json_decode($blocksRaw, true);
                }
                if (!is_array($blocksRaw) || $blocksRaw === []) {
                    throw new InvalidArgumentException('Berkas JSON harus memuat array "blocks" yang tidak kosong.');
                }
                $blocks = self::sanitizeImportedBlocks($blocksRaw);
                $chosenModul = strtolower(trim((string) ($_POST['modul'] ?? ($metaSrc['modul'] ?? $modul))));
                if (!in_array($chosenModul, PengadaanTemplateModel::MODUL_VALID, true)) {
                    $chosenModul = $modul;
                }
                self::authorizeTemplateModul($chosenModul, 'edit');
                $defaultKat = $chosenModul === 'administrasi' ? 'surat_keluar' : 'jasa_lainnya';
                $katRaw = strtolower(trim((string) ($_POST['kategori'] ?? ($metaSrc['kategori'] ?? $defaultKat))));
                $data = [
                    'modul' => $chosenModul,
                    'kode_dokumen' => (string) ($metaSrc['kode_dokumen'] ?? ('TPL_' . strtoupper(bin2hex(random_bytes(2))))),
                    'kategori' => $katRaw !== '' ? $katRaw : $defaultKat,
                    'nama_dokumen' => (string) (trim((string) ($_POST['nama_dokumen'] ?? '')) ?: ($metaSrc['nama_dokumen'] ?? pathinfo($origName, PATHINFO_FILENAME))),
                    'fase' => $chosenModul === 'administrasi' ? 'Administrasi' : (string) (trim((string) ($_POST['fase'] ?? '')) ?: ($metaSrc['fase'] ?? 'Persiapan')),
                    'urutan' => (string) ($metaSrc['urutan'] ?? '99'),
                    'is_numbered' => isset($_POST['is_numbered']) ? 1 : (!empty($metaSrc['is_numbered']) ? 1 : 0),
                    'orientation' => (string) ($metaSrc['orientation'] ?? 'portrait'),
                    'use_kop' => array_key_exists('use_kop', $metaSrc) ? (!empty($metaSrc['use_kop']) ? 1 : 0) : (!empty($_POST['use_kop']) ? 1 : 0),
                    'blocks' => $blocks,
                    'page_style' => is_array($decoded['page_style'] ?? null) ? TemplatePageStyle::sanitize($decoded['page_style']) : null,
                ];
                $flashMsg = 'Template JSON hasil impor berhasil dibuat di Word-Canvas.';
            } elseif ($ext === 'docx') {
                $wantKop = !empty($_POST['use_kop']);
                $imported = DocxOoxmlImporter::import($tmp, ['use_kop' => $wantKop]);
                $blocks = $imported['blocks'];
                if ($blocks === []) {
                    throw new InvalidArgumentException('Tidak ada paragraf atau tabel yang dapat dibaca dari berkas .docx.');
                }
                $ps = $imported['page_style'];
                $st = $imported['stats'];
                $m = $st['margins_mm'] ?? [];
                $customName = trim((string) ($_POST['nama_dokumen'] ?? ''));
                $katPost = strtolower(trim((string) ($_POST['kategori'] ?? '')));
                if ($modul === 'administrasi') {
                    $katFinal = array_key_exists($katPost, PengadaanTemplateModel::KATEGORI_ADMINISTRASI) ? $katPost : 'surat_keluar';
                    $faseFinal = 'Administrasi';
                } else {
                    $katFinal = in_array($katPost, PengadaanTemplateModel::KATEGORI_VALID, true) ? $katPost : 'jasa_lainnya';
                    $fasePost = trim((string) ($_POST['fase'] ?? 'Persiapan'));
                    $faseFinal = $fasePost !== '' ? mb_substr($fasePost, 0, 40) : 'Persiapan';
                }
                $data = [
                    'modul' => $modul,
                    'kode_dokumen' => 'DOCX_' . strtoupper(bin2hex(random_bytes(2))),
                    'kategori' => $katFinal,
                    'nama_dokumen' => mb_substr($customName !== '' ? $customName : pathinfo($origName, PATHINFO_FILENAME), 0, 180) ?: 'Template Impor DOCX',
                    'fase' => $faseFinal,
                    'urutan' => '99',
                    'is_numbered' => !empty($_POST['is_numbered']) ? 1 : 0,
                    'orientation' => (string) ($ps['orientation'] ?? 'portrait'),
                    'use_kop' => $wantKop ? 1 : 0,
                    'blocks' => $blocks,
                    'page_style' => $ps,
                ];
                $flashMsg = sprintf(
                    'DOCX berhasil diimpor: %s %s, Font %s %spt, Margin %s/%s/%s/%smm, %d paragraf, %d tabel.',
                    (string) ($st['paper_size'] ?? 'A4'),
                    (string) ($st['orientation'] ?? 'portrait'),
                    (string) ($st['font'] ?? 'Arial'),
                    (string) ($st['font_size_pt'] ?? 11),
                    (string) ($m['top'] ?? 20),
                    (string) ($m['right'] ?? 20),
                    (string) ($m['bottom'] ?? 20),
                    (string) ($m['left'] ?? 25),
                    (int) ($st['paragraphs'] ?? 0),
                    (int) ($st['tables'] ?? 0)
                );
            } else {
                throw new InvalidArgumentException('Format berkas harus .json atau .docx.');
            }

            $newId = (new PengadaanTemplateModel(Database::pdo()))->create($data, AuthHelper::id());
            $this->flash('success', $flashMsg, 'Impor Berhasil');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $newId));
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Impor Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::import error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengimpor template dokumen.', 'Impor Gagal');
        }

        $this->redirect(self::listUrlForModul($modul));
    }

    /**
     * @param array<mixed> $blocksRaw
     * @return list<array<string, mixed>>
     */
    private static function sanitizeImportedBlocks(array $blocksRaw): array
    {
        $knownTypes = array_merge(
            ['kop', 'tanda_tangan', 'foto_grid'],
            PengadaanTemplateModel::BLOCK_TYPES_NON_STRUCTURAL
        );
        $out = [];
        $seen = [];
        $seq = 1;
        foreach ($blocksRaw as $b) {
            if (!is_array($b)) {
                continue;
            }
            $type = strtolower(trim((string) ($b['type'] ?? '')));
            if ($type === '' || !in_array($type, $knownTypes, true)) {
                continue;
            }
            $id = trim((string) ($b['id'] ?? ''));
            if ($id === '' || preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,59}$/', $id) !== 1 || isset($seen[$id])) {
                $id = 'imp_' . $seq;
                while (isset($seen[$id])) {
                    $seq++;
                    $id = 'imp_' . $seq;
                }
            }
            $seq++;
            $b['id'] = $id;
            $b['type'] = $type;
            if ($type === 'data_table') {
                $allowedSources = ['static', 'items', 'bast_items', 'hps_items', 'bakn_adm', 'bakn_teknis', 'bakn_hps', 'bakn_pen', 'bakn_nego', 'bakn_rekap', 'kwt_pembayaran'];
                $src = strtolower(trim((string) ($b['source'] ?? 'static')));
                $b['source'] = in_array($src, $allowedSources, true) ? $src : 'static';
            }
            $seen[$id] = true;
            $out[] = $b;
        }
        if ($out === []) {
            throw new InvalidArgumentException('Tidak ada blok template yang dikenali dari berkas impor.');
        }
        return $out;
    }

    /**
     * Kerangka blok bawaan untuk blok non-struktural yang baru ditambahkan (K4-H07).
     *
     * @return array<string, mixed>
     */
    private static function defaultBlockForType(string $type): array
    {
        switch ($type) {
            case 'judul':
                return ['id' => '', 'type' => 'judul', 'title' => '', 'subtitles' => []];
            case 'kepala_surat':
                return ['id' => '', 'type' => 'kepala_surat', 'kota_tanggal' => '', 'nomor' => '', 'sifat' => '', 'lampiran' => '', 'hal' => ''];
            case 'tujuan':
                return ['id' => '', 'type' => 'tujuan', 'lines' => []];
            case 'subjudul':
                return ['id' => '', 'type' => 'subjudul', 'text' => '', 'editable' => true];
            case 'pasal':
                return ['id' => '', 'type' => 'pasal', 'nomor' => '', 'judul' => ''];
            case 'paragraf':
                return ['id' => '', 'type' => 'paragraf', 'text' => '', 'align' => 'justify', 'editable' => true];
            case 'kv_table':
                return ['id' => '', 'type' => 'kv_table', 'rows' => [], 'label_cm' => 4.2];
            case 'info_box_table':
                return ['id' => '', 'type' => 'info_box_table', 'rows' => [], 'label_cm' => 4.2];
            case 'daftar':
                return ['id' => '', 'type' => 'daftar', 'style' => 'decimal', 'start' => 1, 'indent_cm' => 0, 'items' => [], 'editable' => true];
            case 'ketentuan_tab':
                return ['id' => '', 'type' => 'ketentuan_tab', 'rows' => []];
            case 'ssuk_clauses':
                return [
                    'id' => '',
                    'type' => 'ssuk_clauses',
                    'include_spk_terms' => false,
                    'spk_title' => '',
                    'spk_subtitle' => '',
                    'ssuk_title' => '',
                    'ssuk_subtitle' => '',
                    'spk_terms' => [],
                    'ssuk_items' => [],
                ];
            case 'sskk_table':
                return ['id' => '', 'type' => 'sskk_table', 'rows' => []];
            case 'kuitansi_header':
                return [
                    'id' => '',
                    'type' => 'kuitansi_header',
                    'ta_label' => 'Tahun Anggaran',
                    'ta_value' => '{{tahun_anggaran}}',
                    'mak_label' => 'Mata Anggaran',
                    'mak_value' => '',
                    'title' => 'KUITANSI',
                    'nomor' => '',
                    'sudah_terima' => '',
                    'uang_sejumlah' => '',
                    'untuk_pembayaran' => '',
                    'jumlah_box' => '',
                    'catatan_pajak' => '',
                    'penerimaan_ttd' => ['lines' => [], 'nama' => '', 'nip_or_role' => '', 'meterai' => ''],
                ];
            case 'tembusan':
                return ['id' => '', 'type' => 'tembusan', 'items' => []];
            case 'page_break':
                return ['id' => '', 'type' => 'page_break'];
            case 'rich_paragraph':
                return ['id' => '', 'type' => 'rich_paragraph', 'runs' => [], 'align' => 'justify', 'space_before_pt' => 0.0, 'space_after_pt' => 4.0, 'line_height' => 1.15];
            case 'rich_table':
                return ['id' => '', 'type' => 'rich_table', 'bordered' => 'all', 'col_widths_pct' => [50.0, 50.0], 'space_before_pt' => 0.0, 'space_after_pt' => 4.0, 'rows' => []];
            case 'repeater_table':
                return ['id' => '', 'type' => 'repeater_table', 'source' => 'items', 'bordered' => 'all', 'show_header' => true, 'columns' => [], 'space_before_pt' => 0.0, 'space_after_pt' => 4.0];
            case 'data_table':
                return [
                    'id' => '',
                    'type' => 'data_table',
                    'source' => 'static',
                    'columns' => [],
                    'static_rows' => [],
                    'summary_rows' => [],
                ];
            default:
                return ['id' => '', 'type' => $type];
        }
    }

    /**
     * Gabungkan suntingan teks dari editor dengan properti tata letak bawaan tiap blok
     * sehingga metadata (align, indent_cm, width_cm, colspan, source, id, type) tetap utuh.
     *
     * @param list<array<string, mixed>> $existingBlocks
     * @param list<mixed> $incomingBlocks
     * @return list<array<string, mixed>>
     */
    private static function mergeEditedBlocks(array $existingBlocks, array $incomingBlocks, bool $allowKopToggle = false): array
    {
        $clean = static fn (mixed $v): string => PengadaanTextRuns::stripInvisible(str_replace("\r\n", "\n", (string) ($v ?? '')));
        $cleanLines = static function (mixed $v) use ($clean): array {
            if (is_array($v)) {
                return array_values(array_map($clean, $v));
            }
            $str = $clean($v);
            return $str === '' ? [] : explode("\n", $str);
        };

        $existingById = [];
        foreach ($existingBlocks as $eb) {
            if (is_array($eb) && isset($eb['id'])) {
                $existingById[(string) $eb['id']] = $eb;
            }
        }

        $out = [];
        foreach ($incomingBlocks as $inc) {
            if (!is_array($inc)) {
                continue;
            }
            $id = trim((string) ($inc['id'] ?? ''));
            if ($id === '' || !isset($existingById[$id])) {
                // K4-H07: izinkan penambahan blok NON-struktural baru (bukan kop/ttd/foto_grid/data_table dinamis).
                $incType = strtolower(trim((string) ($inc['type'] ?? '')));
                $incSource = strtolower(trim((string) ($inc['source'] ?? '')));
                $isAllowedNew = $incType !== '' && in_array($incType, PengadaanTemplateModel::BLOCK_TYPES_NON_STRUCTURAL, true);
                if ($allowKopToggle && $incType === 'kop') {
                    $isAllowedNew = true;
                }
                if ($incType === 'data_table' && $incSource !== '' && $incSource !== 'static') {
                    $isAllowedNew = false;
                }
                if ($id === '' || !$isAllowedNew) {
                    throw new InvalidArgumentException("ID blok '{$id}' tidak dikenal atau tidak diperbolehkan pada template ini.");
                }
                $base = self::defaultBlockForType($incType);
                $base['id'] = $id;
            } else {
                $base = $existingById[$id];
            }
            $type = strtolower(trim((string) ($base['type'] ?? '')));

            if (PengadaanTemplateModel::isStructuralBlock($base)) {
                $next = $base;
                if ($type === 'tanda_tangan' && isset($inc['columns']) && is_array($inc['columns']) && isset($base['columns']) && is_array($base['columns'])) {
                    foreach ($base['columns'] as $cIdx => $colBase) {
                        if (!isset($inc['columns'][$cIdx]) || !is_array($inc['columns'][$cIdx])) {
                            continue;
                        }
                        $colInc = $inc['columns'][$cIdx];
                        $next['columns'][$cIdx]['lines'] = $cleanLines($colInc['lines'] ?? ($colBase['lines'] ?? []));
                        $next['columns'][$cIdx]['nama'] = $clean($colInc['nama'] ?? ($colBase['nama'] ?? ''));
                        $next['columns'][$cIdx]['nip_or_role'] = $clean($colInc['nip_or_role'] ?? ($colBase['nip_or_role'] ?? ''));
                        if (array_key_exists('meterai', $colBase) || array_key_exists('meterai', $colInc)) {
                            $m = $clean($colInc['meterai'] ?? ($colBase['meterai'] ?? ''));
                            if ($m !== '') {
                                $next['columns'][$cIdx]['meterai'] = $m;
                            } else {
                                unset($next['columns'][$cIdx]['meterai']);
                            }
                        }
                    }
                } elseif ($type === 'data_table' && isset($inc['summary_rows']) && is_array($inc['summary_rows']) && isset($base['summary_rows']) && is_array($base['summary_rows'])) {
                    foreach ($base['summary_rows'] as $sIdx => $srBase) {
                        if (!isset($inc['summary_rows'][$sIdx]) || !is_array($inc['summary_rows'][$sIdx])) {
                            continue;
                        }
                        $next['summary_rows'][$sIdx]['label'] = $clean($inc['summary_rows'][$sIdx]['label'] ?? ($srBase['label'] ?? ''));
                        $next['summary_rows'][$sIdx]['value'] = $clean($inc['summary_rows'][$sIdx]['value'] ?? ($srBase['value'] ?? ''));
                    }
                }
                $out[] = $next;
                continue;
            }

            $next = $base;
            // K4-H07: izinkan perubahan tata letak blok non-struktural (align, bold, italic, lineHeight, indent_cm).
            if (array_key_exists('align', $inc)) {
                $alignIn = strtolower(trim((string) $inc['align']));
                if (in_array($alignIn, ['left', 'center', 'right', 'justify'], true)) {
                    $next['align'] = $alignIn;
                }
            }
            if (array_key_exists('lineHeight', $inc) && is_numeric($inc['lineHeight'])) {
                $lhIn = (float) $inc['lineHeight'];
                if (is_finite($lhIn)) {
                    $next['lineHeight'] = max(0.8, min(3.0, round($lhIn, 2)));
                }
            }
            if (array_key_exists('indent_cm', $inc) && is_numeric($inc['indent_cm'])) {
                $indIn = (float) $inc['indent_cm'];
                if (is_finite($indIn)) {
                    $next['indent_cm'] = max(0.0, min(8.0, round($indIn, 2)));
                }
            }
            foreach (['bold', 'italic'] as $boolProp) {
                if (array_key_exists($boolProp, $inc)) {
                    $bv = $inc[$boolProp];
                    $next[$boolProp] = !($bv === false || $bv === 0 || $bv === '0' || $bv === 'false' || $bv === '');
                }
            }
            switch ($type) {
                case 'judul':
                    $next['title'] = $clean($inc['title'] ?? ($base['title'] ?? ''));
                    $next['subtitles'] = $cleanLines($inc['subtitles'] ?? ($base['subtitles'] ?? []));
                    if (array_key_exists('nomor_template', $base) || array_key_exists('nomor_template', $inc)) {
                        $next['nomor_template'] = $clean($inc['nomor_template'] ?? ($base['nomor_template'] ?? ''));
                    }
                    break;

                case 'kepala_surat':
                    foreach (['kota_tanggal', 'nomor', 'sifat', 'lampiran', 'hal'] as $f) {
                        $next[$f] = $clean($inc[$f] ?? ($base[$f] ?? ''));
                    }
                    break;

                case 'tujuan':
                    $next['lines'] = $cleanLines($inc['lines'] ?? ($base['lines'] ?? []));
                    break;

                case 'rich_paragraph':
                    $next = TemplateBlockNormalizer::sanitizeRichParagraph($inc, true);
                    $next['id'] = $id;
                    break;

                case 'rich_table':
                    $next = TemplateBlockNormalizer::sanitizeRichTable($inc);
                    $next['id'] = $id;
                    break;

                case 'repeater_table':
                    $next = TemplateBlockNormalizer::sanitizeRepeaterTable($inc);
                    $next['id'] = $id;
                    break;

                case 'subjudul':
                case 'paragraf':
                    $next['text'] = $clean($inc['text'] ?? ($base['text'] ?? ''));
                    foreach (['space_before_pt', 'space_after_pt'] as $spKey) {
                        if (array_key_exists($spKey, $inc) && is_numeric($inc[$spKey])) {
                            $next[$spKey] = round(max(0.0, min(120.0, (float) $inc[$spKey])), 1);
                        }
                    }
                    foreach (['indent_left_cm' => [0.0, 10.0], 'indent_right_cm' => [0.0, 10.0], 'first_line_cm' => [-5.0, 8.0], 'hanging_cm' => [0.0, 6.0]] as $iKey => [$iMin, $iMax]) {
                        if (array_key_exists($iKey, $inc) && is_numeric($inc[$iKey])) {
                            $iv = (float) $inc[$iKey];
                            if (is_finite($iv)) {
                                $next[$iKey] = round(max($iMin, min($iMax, $iv)), 2);
                            }
                        }
                    }
                    break;

                case 'pasal':
                    $next['nomor'] = $clean($inc['nomor'] ?? ($base['nomor'] ?? ''));
                    $next['judul'] = $clean($inc['judul'] ?? ($base['judul'] ?? ''));
                    break;

                case 'kv_table':
                case 'info_box_table':
                    if (isset($inc['rows']) && is_array($inc['rows'])) {
                        $rows = [];
                        foreach ($inc['rows'] as $r) {
                            if (!is_array($r)) {
                                continue;
                            }
                            $rows[] = [
                                'label' => $clean($r['label'] ?? ''),
                                'value' => $clean($r['value'] ?? ''),
                            ];
                        }
                        $next['rows'] = $rows;
                    }
                    break;

                case 'ketentuan_tab':
                    if (isset($inc['rows']) && is_array($inc['rows'])) {
                        $rows = [];
                        foreach ($inc['rows'] as $r) {
                            if (!is_array($r)) {
                                continue;
                            }
                            $rows[] = [
                                'num' => $clean($r['num'] ?? ''),
                                'label' => $clean($r['label'] ?? ''),
                                'value' => $clean($r['value'] ?? ''),
                            ];
                        }
                        $next['rows'] = $rows;
                    }
                    break;

                case 'daftar':
                    if (isset($inc['items']) && is_array($inc['items'])) {
                        $items = [];
                        foreach ($inc['items'] as $it) {
                            if (!is_array($it)) {
                                continue;
                            }
                            $entry = ['text' => $clean($it['text'] ?? '')];
                            $lbl = $clean($it['label'] ?? '');
                            if ($lbl !== '') {
                                $entry['label'] = $lbl;
                            }
                            $items[] = $entry;
                        }
                        $next['items'] = $items;
                    }
                    break;

                case 'tembusan':
                    $next['items'] = array_values(array_filter(
                        $cleanLines($inc['items'] ?? ($base['items'] ?? [])),
                        static fn (string $s): bool => trim($s) !== ''
                    ));
                    break;

                case 'data_table':
                    // static data_table only (dynamic already handled in structural guard branch above)
                    if (isset($inc['static_rows']) && is_array($inc['static_rows'])) {
                        $sRows = [];
                        foreach ($inc['static_rows'] as $sr) {
                            if (!is_array($sr)) {
                                continue;
                            }
                            $sRows[] = array_values(array_map($clean, $sr));
                        }
                        $next['static_rows'] = $sRows;
                    }
                    if (isset($inc['summary_rows']) && is_array($inc['summary_rows']) && isset($base['summary_rows']) && is_array($base['summary_rows'])) {
                        foreach ($base['summary_rows'] as $sIdx => $srBase) {
                            if (!isset($inc['summary_rows'][$sIdx]) || !is_array($inc['summary_rows'][$sIdx])) {
                                continue;
                            }
                            $next['summary_rows'][$sIdx]['label'] = $clean($inc['summary_rows'][$sIdx]['label'] ?? ($srBase['label'] ?? ''));
                            $next['summary_rows'][$sIdx]['value'] = $clean($inc['summary_rows'][$sIdx]['value'] ?? ($srBase['value'] ?? ''));
                        }
                    }
                    break;

                case 'kuitansi_header':
                    foreach (['ta_label', 'ta_value', 'mak_label', 'mak_value', 'title', 'nomor', 'sudah_terima', 'uang_sejumlah', 'untuk_pembayaran', 'jumlah_box', 'catatan_pajak'] as $f) {
                        $next[$f] = $clean($inc[$f] ?? ($base[$f] ?? ''));
                    }
                    if (isset($inc['penerimaan_ttd']) && is_array($inc['penerimaan_ttd'])) {
                        $ptBase = is_array($base['penerimaan_ttd'] ?? null) ? $base['penerimaan_ttd'] : [];
                        $ptInc = $inc['penerimaan_ttd'];
                        $next['penerimaan_ttd'] = [
                            'lines' => $cleanLines($ptInc['lines'] ?? ($ptBase['lines'] ?? [])),
                            'nama' => $clean($ptInc['nama'] ?? ($ptBase['nama'] ?? '')),
                            'nip_or_role' => $clean($ptInc['nip_or_role'] ?? ($ptBase['nip_or_role'] ?? '')),
                            'meterai' => $clean($ptInc['meterai'] ?? ($ptBase['meterai'] ?? '')),
                        ];
                    }
                    break;

                case 'sskk_table':
                    if (isset($inc['rows']) && is_array($inc['rows'])) {
                        $rows = [];
                        foreach ($inc['rows'] as $r) {
                            if (!is_array($r)) {
                                continue;
                            }
                            $isiOut = [];
                            foreach (($r['isi'] ?? []) as $isiItem) {
                                if (is_array($isiItem)) {
                                    $entry = ['t' => $clean($isiItem['t'] ?? '')];
                                    if (!empty($isiItem['b'])) {
                                        $entry['b'] = true;
                                    }
                                    $isiOut[] = $entry;
                                } else {
                                    $isiOut[] = ['t' => $clean($isiItem)];
                                }
                            }
                            $rows[] = [
                                'klausul' => $clean($r['klausul'] ?? ''),
                                'no_ssuk' => $clean($r['no_ssuk'] ?? ''),
                                'isi' => $isiOut,
                            ];
                        }
                        $next['rows'] = $rows;
                    }
                    break;

                case 'ssuk_clauses':
                    foreach (['spk_title', 'spk_subtitle', 'ssuk_title', 'ssuk_subtitle'] as $f) {
                        if (array_key_exists($f, $base) || array_key_exists($f, $inc)) {
                            $next[$f] = $clean($inc[$f] ?? ($base[$f] ?? ''));
                        }
                    }
                    if (isset($inc['spk_terms']) && is_array($inc['spk_terms'])) {
                        $terms = [];
                        foreach ($inc['spk_terms'] as $st) {
                            if (!is_array($st)) {
                                continue;
                            }
                            $isiOut = [];
                            foreach (($st['isi'] ?? []) as $isiItem) {
                                if (!is_array($isiItem)) {
                                    $isiOut[] = ['t' => $clean($isiItem)];
                                    continue;
                                }
                                $entry = ['t' => $clean($isiItem['t'] ?? '')];
                                if (isset($isiItem['n']) && $clean($isiItem['n']) !== '') {
                                    $entry['n'] = $clean($isiItem['n']);
                                }
                                if (isset($isiItem['d']) && (int) $isiItem['d'] > 0) {
                                    $entry['d'] = (int) $isiItem['d'];
                                }
                                $isiOut[] = $entry;
                            }
                            $terms[] = [
                                'n' => $clean($st['n'] ?? ''),
                                'judul' => $clean($st['judul'] ?? ''),
                                'isi' => $isiOut,
                            ];
                        }
                        $next['spk_terms'] = $terms;
                    }
                    if (isset($inc['ssuk_items']) && is_array($inc['ssuk_items'])) {
                        $items = [];
                        foreach ($inc['ssuk_items'] as $si) {
                            if (!is_array($si)) {
                                continue;
                            }
                            if (array_key_exists('bab', $si)) {
                                $items[] = [
                                    'n' => $clean($si['n'] ?? ''),
                                    'bab' => $clean($si['bab'] ?? ''),
                                ];
                                continue;
                            }
                            $isiOut = [];
                            foreach (($si['isi'] ?? []) as $isiItem) {
                                if (!is_array($isiItem)) {
                                    $isiOut[] = ['t' => $clean($isiItem)];
                                    continue;
                                }
                                $entry = ['t' => $clean($isiItem['t'] ?? '')];
                                if (isset($isiItem['n']) && $clean($isiItem['n']) !== '') {
                                    $entry['n'] = $clean($isiItem['n']);
                                }
                                if (isset($isiItem['d']) && (int) $isiItem['d'] > 0) {
                                    $entry['d'] = (int) $isiItem['d'];
                                }
                                $isiOut[] = $entry;
                            }
                            $items[] = [
                                'n' => $clean($si['n'] ?? ''),
                                'judul' => $clean($si['judul'] ?? ''),
                                'isi' => $isiOut,
                            ];
                        }
                        $next['ssuk_items'] = $items;
                    }
                    break;

                default:
                    // page_break or unknown block type kept verbatim
                    break;
            }

            $out[] = $next;
        }

        // K4-L09: blok struktural yang tidak ikut payload tetap dipertahankan (tidak boleh terhapus diam-diam).
        $seenIds = [];
        foreach ($out as $ob) {
            if (is_array($ob) && isset($ob['id'])) {
                $seenIds[(string) $ob['id']] = true;
            }
        }
        foreach ($existingBlocks as $eb) {
            if (!is_array($eb) || !isset($eb['id'])) {
                continue;
            }
            $eid = (string) $eb['id'];
            if (!isset($seenIds[$eid]) && PengadaanTemplateModel::isStructuralBlock($eb)) {
                if ($allowKopToggle && strtolower((string) ($eb['type'] ?? '')) === 'kop') {
                    continue;
                }
                $out[] = $eb;
                $seenIds[$eid] = true;
            }
        }

        return $out;
    }
}
