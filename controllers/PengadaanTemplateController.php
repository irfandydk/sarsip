<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/helpers/PengadaanTextRuns.php',
    '/models/AppSettingModel.php',
    '/models/PengadaanTemplateModel.php',
    '/services/PengadaanPanduanService.php',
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

    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $templates = (new PengadaanTemplateModel($pdo))->all();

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

        $this->render('pengadaan/template_list', [
            'pageTitle' => 'Template Dokumen Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Template Dokumen',
            'breadcrumb' => 'Pengadaan Barang & Jasa / Template Dokumen',
            'settings' => $settings,
            'templates' => $templates,
            'kategoriLabels' => self::KATEGORI_LABELS,
            'faseOptions' => PengadaanPanduanService::FASE,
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
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $id = (int) ($_GET['id'] ?? 0);
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $tpl = (new PengadaanTemplateModel($pdo))->find($id);

        if ($tpl === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $this->render('pengadaan/template_edit', [
            'pageTitle' => 'Edit Template ' . $tpl['kode_dokumen'] . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Edit Redaksi: ' . $tpl['kode_dokumen'],
            'breadcrumb' => 'Pengadaan Barang & Jasa / Template Dokumen / ' . $tpl['kode_dokumen'],
            'settings' => $settings,
            'template' => $tpl,
            'kategoriLabel' => self::KATEGORI_LABELS[(string) $tpl['kategori']] ?? (string) $tpl['kategori'],
            'isCustomized' => ((string) $tpl['blocks_json'] !== (string) $tpl['default_blocks_json']),
            'faseOptions' => PengadaanPanduanService::FASE,
            'previewUrl' => AppUrlHelper::url('?page=doc_canvas&doc_type=pengadaan_tpl&ref_id=' . $id . '&preview=1'),
            'tokenGroups' => self::tokenGroups(),
        ], 'app');
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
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

        $rawPayload = $_POST['blocks_payload'] ?? '';
        $decoded = null;
        if (is_string($rawPayload) && trim($rawPayload) !== '') {
            $decoded = json_decode($rawPayload, true);
        } elseif (isset($_POST['blocks']) && is_array($_POST['blocks'])) {
            $decoded = $_POST['blocks'];
        }

        if (!is_array($decoded)) {
            $this->flash('error', 'Format data redaksi template tidak valid.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
            return;
        }

        try {
            $merged = self::mergeEditedBlocks($existing['blocks'], $decoded);
            $ok = $tplModel->updateBlocks($id, $merged, AuthHelper::id());
            if (!$ok) {
                $this->flash('error', 'Gagal memperbarui template dokumen.');
            } else {
                $this->flash('success', "Redaksi template {$existing['kode_dokumen']} berhasil disimpan.");
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan template dokumen.');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
    }

    public function reset(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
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

        if ($tplModel->resetToDefault($id, AuthHelper::id())) {
            $this->flash('success', "Template {$existing['kode_dokumen']} berhasil dikembalikan ke redaksi standar.");
        } else {
            $this->flash('error', 'Gagal mereset template dokumen.');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
    }

    public function createForm(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        $this->render('pengadaan/template_form', [
            'pageTitle' => 'Tambah Template Dokumen — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Tambah Template Dokumen',
            'breadcrumb' => 'Pengadaan Barang & Jasa / Template Dokumen / Tambah',
            'settings' => $settings,
            'kategoriLabels' => self::KATEGORI_LABELS,
            'faseOptions' => PengadaanPanduanService::FASE,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        try {
            $tplModel = new PengadaanTemplateModel(Database::pdo());
            $newId = $tplModel->create([
                'kode_dokumen' => (string) ($_POST['kode_dokumen'] ?? ''),
                'kategori' => (string) ($_POST['kategori'] ?? 'jasa_lainnya'),
                'nama_dokumen' => (string) ($_POST['nama_dokumen'] ?? ''),
                'fase' => (string) ($_POST['fase'] ?? 'Persiapan'),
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

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_add'));
    }

    public function duplicate(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        try {
            $newId = (new PengadaanTemplateModel(Database::pdo()))->duplicate($id, AuthHelper::id());
            if ($newId === null) {
                $this->flash('error', 'Template sumber tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            }
            $this->flash('success', 'Template berhasil diduplikat menjadi template kustom. Sesuaikan redaksinya.', 'Duplikat Dibuat');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $newId));
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::duplicate error: ' . $e->getMessage());
            $this->flash('error', 'Gagal menduplikat template dokumen.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
        }
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        try {
            $ok = (new PengadaanTemplateModel(Database::pdo()))->deleteCustom($id);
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

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
    }

    public function exportJson(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $id = (int) ($_GET['id'] ?? 0);
        $tpl = (new PengadaanTemplateModel(Database::pdo()))->find($id);
        if ($tpl === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Template dokumen tidak ditemukan.');
        }

        $payload = [
            'meta' => [
                'kode_dokumen' => $tpl['kode_dokumen'],
                'kategori' => $tpl['kategori'],
                'nama_dokumen' => $tpl['nama_dokumen'],
                'fase' => $tpl['fase'],
                'urutan' => $tpl['urutan'],
                'is_numbered' => !empty($tpl['is_numbered']) ? 1 : 0,
                'orientation' => $tpl['orientation'],
                'use_kop' => !empty($tpl['use_kop']) ? 1 : 0,
            ],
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
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $existing = $tplModel->find($id);
        if ($existing === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
        }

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
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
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
                $data = [
                    'kode_dokumen' => (string) ($metaSrc['kode_dokumen'] ?? ('TPL_' . strtoupper(bin2hex(random_bytes(2))))),
                    'kategori' => (string) ($metaSrc['kategori'] ?? 'jasa_lainnya'),
                    'nama_dokumen' => (string) ($metaSrc['nama_dokumen'] ?? pathinfo($origName, PATHINFO_FILENAME)),
                    'fase' => (string) ($metaSrc['fase'] ?? 'Persiapan'),
                    'urutan' => (string) ($metaSrc['urutan'] ?? '99'),
                    'is_numbered' => !empty($metaSrc['is_numbered']) ? 1 : 0,
                    'orientation' => (string) ($metaSrc['orientation'] ?? 'portrait'),
                    'use_kop' => array_key_exists('use_kop', $metaSrc) ? (!empty($metaSrc['use_kop']) ? 1 : 0) : 1,
                    'blocks' => $blocks,
                ];
            } elseif ($ext === 'docx') {
                $blocks = self::parseDocxBlocks($tmp);
                if ($blocks === []) {
                    throw new InvalidArgumentException('Tidak ada paragraf atau tabel yang dapat dibaca dari berkas .docx.');
                }
                $data = [
                    'kode_dokumen' => 'DOCX_' . strtoupper(bin2hex(random_bytes(2))),
                    'kategori' => 'jasa_lainnya',
                    'nama_dokumen' => mb_substr(pathinfo($origName, PATHINFO_FILENAME), 0, 180) ?: 'Template Impor DOCX',
                    'fase' => 'Persiapan',
                    'urutan' => '99',
                    'is_numbered' => 0,
                    'orientation' => 'portrait',
                    'use_kop' => 0,
                    'blocks' => $blocks,
                ];
            } else {
                throw new InvalidArgumentException('Format berkas harus .json atau .docx.');
            }

            $newId = (new PengadaanTemplateModel(Database::pdo()))->create($data, AuthHelper::id());
            $this->flash('success', 'Template hasil impor berhasil dibuat. Ganti teks statis dengan chip {{token}} bila perlu.', 'Impor Berhasil');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $newId));
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Impor Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::import error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengimpor template dokumen.', 'Impor Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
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
     * Urai word/document.xml (.docx) menjadi blok judul/subjudul/paragraf/kv_table/data_table statis.
     *
     * @return list<array<string, mixed>>
     */
    private static function parseDocxBlocks(string $path): array
    {
        if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive/DOMDocument tidak tersedia untuk impor .docx.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Berkas .docx tidak dapat dibuka (bukan arsip Word yang valid).');
        }
        // Anti zip-bomb: batasi ukuran word/document.xml sebelum dibaca.
        $stat = $zip->statName('word/document.xml');
        if (!is_array($stat) || (int) ($stat['size'] ?? 0) <= 0 || (int) ($stat['size'] ?? 0) > 10 * 1024 * 1024) {
            $zip->close();
            throw new InvalidArgumentException('Ukuran XML di dalam berkas .docx tidak valid atau melebihi 10 MB.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (!is_string($xml) || $xml === '') {
            throw new InvalidArgumentException('Struktur word/document.xml tidak ditemukan pada berkas .docx.');
        }
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            throw new InvalidArgumentException('XML dokumen Word tidak valid.');
        }
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $body = $xp->query('/w:document/w:body')->item(0);
        if (!$body instanceof DOMNode) {
            return [];
        }

        $textOf = static function (DOMNode $node) use ($xp): string {
            $parts = [];
            $nodes = $xp->query('.//w:t | .//w:tab | .//w:br | .//w:cr', $node);
            if ($nodes === false) {
                return '';
            }
            foreach ($nodes as $tn) {
                if ($tn->localName === 't') {
                    $parts[] = $tn->textContent;
                } elseif ($tn->localName === 'tab') {
                    $parts[] = "\t";
                } else {
                    $parts[] = "\n";
                }
            }
            return PengadaanTextRuns::stripInvisible(trim(implode('', $parts)));
        };

        $blocks = [];
        $seq = 1;
        foreach ($body->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            if ($child->localName === 'p') {
                $txt = $textOf($child);
                if ($txt === '') {
                    continue;
                }
                $styleNode = $xp->query('./w:pPr/w:pStyle/@w:val', $child);
                $pStyle = ($styleNode !== false && $styleNode->length > 0) ? (string) $styleNode->item(0)->nodeValue : '';
                if (preg_match('/^(title|heading\s*1)$/i', $pStyle) === 1) {
                    $blocks[] = ['id' => 'imp_j' . $seq++, 'type' => 'judul', 'title' => $txt, 'subtitles' => []];
                } elseif (preg_match('/^(subtitle|heading\s*[23])$/i', $pStyle) === 1) {
                    $blocks[] = ['id' => 'imp_s' . $seq++, 'type' => 'subjudul', 'text' => $txt, 'editable' => true];
                } else {
                    $blocks[] = ['id' => 'imp_p' . $seq++, 'type' => 'paragraf', 'text' => $txt, 'align' => 'justify', 'editable' => true];
                }
            } elseif ($child->localName === 'tbl') {
                $rows = [];
                $trNodes = $xp->query('./w:tr', $child);
                if ($trNodes === false) {
                    continue;
                }
                foreach ($trNodes as $tr) {
                    $cells = [];
                    $tcNodes = $xp->query('./w:tc', $tr);
                    if ($tcNodes === false) {
                        continue;
                    }
                    foreach ($tcNodes as $tc) {
                        $cells[] = $textOf($tc);
                    }
                    if ($cells !== []) {
                        $rows[] = $cells;
                    }
                }
                if ($rows === []) {
                    continue;
                }
                $colCount = 0;
                foreach ($rows as $r) {
                    $colCount = max($colCount, count($r));
                }
                if ($colCount <= 2) {
                    $kvRows = [];
                    foreach ($rows as $r) {
                        $r = array_pad($r, 2, '');
                        if (trim((string) $r[0]) === '' && trim((string) $r[1]) === '') {
                            continue;
                        }
                        $kvRows[] = ['label' => (string) $r[0], 'value' => (string) $r[1]];
                    }
                    if ($kvRows !== []) {
                        $blocks[] = ['id' => 'imp_kv' . $seq++, 'type' => 'kv_table', 'rows' => $kvRows, 'label_cm' => 4.2];
                    }
                } else {
                    $header = array_shift($rows) ?? [];
                    $header = array_pad($header, $colCount, '');
                    $widthCm = round(16.0 / max(1, $colCount), 2);
                    $cols = [];
                    foreach ($header as $i => $h) {
                        $cols[] = ['key' => 'c' . (int) $i, 'header' => (string) $h, 'align' => 'left', 'width_cm' => $widthCm];
                    }
                    $srows = [];
                    foreach ($rows as $r) {
                        $r = array_pad($r, $colCount, '');
                        $srows[] = array_slice(array_values($r), 0, $colCount);
                    }
                    $blocks[] = [
                        'id' => 'imp_tbl' . $seq++,
                        'type' => 'data_table',
                        'source' => 'static',
                        'columns' => $cols,
                        'static_rows' => $srows,
                        'summary_rows' => [],
                    ];
                }
            }
        }
        return $blocks;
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
    private static function mergeEditedBlocks(array $existingBlocks, array $incomingBlocks): array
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

                case 'subjudul':
                case 'paragraf':
                    $next['text'] = $clean($inc['text'] ?? ($base['text'] ?? ''));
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
                $out[] = $eb;
                $seenIds[$eid] = true;
            }
        }

        return $out;
    }
}
