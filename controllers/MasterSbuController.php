<?php
declare(strict_types=1);

final class MasterSbuController extends Controller
{
    private const TEMP_PREFIX = 'sarsip_sbm_prev_';

    public function index(bool $embedded = true): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sbuModel = new MasterSbuModel($pdo);
        $acuanList = (new DokumenAcuanModel($pdo))->listByModul(DokumenAcuanModel::MODUL_MASTER_SBU);

        $activeYear = YearContextHelper::resolveYear('tahun');
        $allSbu = $sbuModel->all();
        $sbuList = $activeYear > 0
            ? array_values(array_filter($allSbu, static fn (array $r): bool => (int) ($r['tahun_anggaran'] ?? 0) === $activeYear))
            : $allSbu;
        $tahunList = $sbuModel->tahunList();
        $kelompokList = $sbuModel->kelompokList();

        $countKota = 0;
        $countUangSaku = 0;
        $countReferensi = 0;
        $countAktif = 0;
        foreach ($sbuList as $row) {
            $tipe = (string) ($row['tipe_tarif'] ?? '');
            if ($tipe === MasterSbuModel::TIPE_JALDIS_KOTA) {
                $countKota++;
            } elseif ($tipe === MasterSbuModel::TIPE_UANG_SAKU) {
                $countUangSaku++;
            } elseif ($tipe === MasterSbuModel::TIPE_REFERENSI_JALDIS) {
                $countReferensi++;
            }
            if ((int) ($row['is_active'] ?? 0) === 1) {
                $countAktif++;
            }
        }

        $viewName = $embedded ? 'keuangan/master_keuangan' : 'keuangan/master_sbu';
        $this->render($viewName, [
            'pageTitle' => 'Master Keuangan (SBU) — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Keuangan',
            'breadcrumb' => 'Master Data / Keuangan / SBU & SBM Perjalanan Dinas',
            'settings' => $settings,
            'activeTab' => 'sbu',
            'sbuList' => $sbuList,
            'tahunList' => $tahunList,
            'kelompokList' => $kelompokList,
            'acuanList' => $acuanList,
            'defaultTahun' => $activeYear > 0 ? $activeYear : SppdModel::currentYearWita(),
            'activeYear' => $activeYear,
            'countKota' => $countKota,
            'countUangSaku' => $countUangSaku,
            'countReferensi' => $countReferensi,
            'countAktif' => $countAktif,
            'provinceList' => SbmParserService::provinceList(),
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        try {
            $payload = array_merge([
                'tipe_tarif' => (string) ($_POST['tipe_tarif'] ?? ''),
                'kategori_kegiatan' => (string) ($_POST['kategori_kegiatan'] ?? ''),
                'nama_tarif' => (string) ($_POST['nama_tarif'] ?? ''),
                'provinsi' => (string) ($_POST['provinsi'] ?? ''),
                'kota_tujuan' => (string) ($_POST['kota_tujuan'] ?? ''),
                'uang_harian' => $_POST['uang_harian'] ?? 0,
                'uang_penginapan' => $_POST['uang_penginapan'] ?? 0,
                'uang_transport' => $_POST['uang_transport'] ?? 0,
                'tahun_anggaran' => $_POST['tahun_anggaran'] ?? SppdModel::currentYearWita(),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ], $this->collectOptionalSbmPost());

            (new MasterSbuModel(Database::pdo()))->create($payload);
            $this->flash('success', 'Tarif SBU baru berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterSbuController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan tarif SBU. Silakan coba kembali.', 'Gagal Menyimpan');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=sbu'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_sbu']) ? (int) $_POST['id_sbu'] : 0;
        $model = new MasterSbuModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data tarif SBU tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=sbu'));
        }

        try {
            $payload = array_merge([
                'tipe_tarif' => (string) ($_POST['tipe_tarif'] ?? ''),
                'kategori_kegiatan' => (string) ($_POST['kategori_kegiatan'] ?? ''),
                'nama_tarif' => (string) ($_POST['nama_tarif'] ?? ''),
                'provinsi' => (string) ($_POST['provinsi'] ?? ''),
                'kota_tujuan' => (string) ($_POST['kota_tujuan'] ?? ''),
                'uang_harian' => $_POST['uang_harian'] ?? 0,
                'uang_penginapan' => $_POST['uang_penginapan'] ?? 0,
                'uang_transport' => $_POST['uang_transport'] ?? 0,
                'tahun_anggaran' => $_POST['tahun_anggaran'] ?? SppdModel::currentYearWita(),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ], $this->collectOptionalSbmPost());

            $model->update($id, $payload);
            $this->flash('success', 'Data tarif SBU berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterSbuController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui tarif SBU. Silakan coba kembali.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=sbu'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_sbu']) ? (int) $_POST['id_sbu'] : 0;
        $model = new MasterSbuModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data tarif SBU tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=sbu'));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Data tarif SBU berhasil dihapus.', 'Terhapus');
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('MasterSbuController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus tarif SBU. Silakan coba kembali.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=sbu'));
    }

    public function previewSbm(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan'], true);
        CsrfHelper::requireValid(true);

        $this->cleanupStaleTempFiles();

        try {
            $fileInfo = $this->validateUploadedSbmPdf($_FILES['file_pdf'] ?? null);
            $options = $this->buildSbmOptionsFromPost();

            $parsed = SbmParserService::parsePdfFile($fileInfo['tmp_path'], $options);
            $token = bin2hex(random_bytes(20));

            $tempBasename = self::TEMP_PREFIX . $token . '.pdf';
            $tempPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $tempBasename;
            if (!copy($fileInfo['tmp_path'], $tempPath)) {
                throw new RuntimeException('Gagal menyiapkan salinan sementara PDF SBM.');
            }
            @chmod($tempPath, 0600);

            if (!isset($_SESSION['_sbm_preview_cache']) || !is_array($_SESSION['_sbm_preview_cache'])) {
                $_SESSION['_sbm_preview_cache'] = [];
            }
            $_SESSION['_sbm_preview_cache'][$token] = [
                'created_at' => time(),
                'temp_file' => $tempBasename,
                'orig_name' => $fileInfo['orig_name'],
                'meta' => $parsed['meta'],
                'items' => $parsed['items'],
            ];

            while (count($_SESSION['_sbm_preview_cache']) > 2) {
                $oldest = array_shift($_SESSION['_sbm_preview_cache']);
                if (is_array($oldest) && !empty($oldest['temp_file'])) {
                    $this->removeTempFile((string) $oldest['temp_file']);
                }
            }

            $compactItems = array_map(static fn (array $it): array => [
                'group_key' => (string) ($it['group_key'] ?? ''),
                'tipe_tarif' => (string) ($it['tipe_tarif'] ?? ''),
                'kode_sbm' => (string) ($it['kode_sbm'] ?? ''),
                'kelompok_sbm' => (string) ($it['kelompok_sbm'] ?? ''),
                'nama_tarif' => (string) ($it['nama_tarif'] ?? ''),
                'provinsi' => (string) ($it['provinsi'] ?? ''),
                'satuan' => (string) ($it['satuan'] ?? ''),
                'mata_uang' => (string) ($it['mata_uang'] ?? 'IDR'),
                'uang_harian' => (float) ($it['uang_harian'] ?? 0),
                'uang_penginapan' => (float) ($it['uang_penginapan'] ?? 0),
                'uang_transport' => (float) ($it['uang_transport'] ?? 0),
                'keterangan' => (string) ($it['keterangan'] ?? ''),
            ], $parsed['items']);

            $this->sendJson(200, [
                'ok' => true,
                'preview_token' => $token,
                'orig_name' => $fileInfo['orig_name'],
                'meta' => $parsed['meta'],
                'items' => $compactItems,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->sendJson(422, [
                'ok' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            error_log('MasterSbuController::previewSbm error: ' . $e->getMessage());
            $this->sendJson(500, [
                'ok' => false,
                'message' => 'Gagal mengekstrak berkas PDF SBM. Pastikan berkas berformat PDF berbasis teks dan tidak terenkripsi.',
            ]);
        }
    }

    public function importSbm(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $mode = (($_POST['mode'] ?? 'upsert') === 'skip') ? 'skip' : 'upsert';
        $simpanAcuan = (($_POST['simpan_acuan'] ?? '') === '1');
        $previewToken = trim((string) ($_POST['preview_token'] ?? ''));

        $tempBasename = '';
        $origName = '';

        try {
            $itemsToImport = [];
            $meta = [];

            if ($previewToken !== '') {
                $cache = $_SESSION['_sbm_preview_cache'] ?? [];
                if (!is_array($cache) || !isset($cache[$previewToken]) || !is_array($cache[$previewToken])) {
                    throw new InvalidArgumentException('Sesi pratinjau SBM tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang PDF.');
                }

                $entry = $cache[$previewToken];
                $meta = is_array($entry['meta'] ?? null) ? $entry['meta'] : [];
                $cachedItems = is_array($entry['items'] ?? null) ? $entry['items'] : [];
                $tempBasename = (string) ($entry['temp_file'] ?? '');
                $origName = (string) ($entry['orig_name'] ?? 'SBM.pdf');

                if (array_key_exists('selected_groups', $_POST)) {
                    $selectedRaw = is_array($_POST['selected_groups']) ? $_POST['selected_groups'] : [];
                    $selectedSet = [];
                    foreach ($selectedRaw as $gk) {
                        $k = trim((string) $gk);
                        if ($k !== '') {
                            $selectedSet[$k] = true;
                        }
                    }
                    if ($selectedSet === []) {
                        throw new InvalidArgumentException('Pilih minimal satu kelompok tarif SBM untuk diimpor.');
                    }
                    foreach ($cachedItems as $it) {
                        if (isset($selectedSet[(string) ($it['group_key'] ?? '')])) {
                            $itemsToImport[] = $it;
                        }
                    }
                } else {
                    $itemsToImport = $cachedItems;
                }
            } else {
                $fileInfo = $this->validateUploadedSbmPdf($_FILES['file_pdf'] ?? null);
                $options = $this->buildSbmOptionsFromPost();
                $parsed = SbmParserService::parsePdfFile($fileInfo['tmp_path'], $options);
                $meta = $parsed['meta'];
                $itemsToImport = $parsed['items'];
                $origName = $fileInfo['orig_name'];

                if ($simpanAcuan) {
                    $uid = AuthHelper::id();
                    $tahunAcuan = (int) ($meta['tahun_anggaran'] ?? SppdModel::currentYearWita());
                    $nomorAcuan = isset($meta['nomor_peraturan']) ? (string) $meta['nomor_peraturan'] : null;
                    (new DokumenAcuanModel(Database::pdo()))->saveFromLocalFile(
                        DokumenAcuanModel::MODUL_MASTER_SBU,
                        $tahunAcuan,
                        'Standar Biaya Masukan (SBM) Tahun Anggaran ' . $tahunAcuan,
                        $nomorAcuan,
                        $fileInfo['tmp_path'],
                        $origName,
                        $uid > 0 ? $uid : null
                    );
                    $simpanAcuan = false;
                }
            }

            if ($itemsToImport === []) {
                throw new InvalidArgumentException('Tidak ada baris tarif SBM yang cocok untuk diimpor.');
            }

            $pdo = Database::pdo();
            $summary = (new MasterSbuModel($pdo))->importSbmItems($itemsToImport, $mode);
            $tahun = (int) ($summary['tahun_anggaran'] ?? SppdModel::currentYearWita());

            $acuanNote = '';
            if ($simpanAcuan && $tempBasename !== '') {
                $tempAbs = $this->resolveTempFile($tempBasename);
                if ($tempAbs !== null) {
                    $uid = AuthHelper::id();
                    $nomorAcuan = !empty($meta['nomor_peraturan']) ? (string) $meta['nomor_peraturan'] : null;
                    (new DokumenAcuanModel($pdo))->saveFromLocalFile(
                        DokumenAcuanModel::MODUL_MASTER_SBU,
                        $tahun,
                        'Standar Biaya Masukan (SBM) Tahun Anggaran ' . $tahun,
                        $nomorAcuan,
                        $tempAbs,
                        $origName,
                        $uid > 0 ? $uid : null
                    );
                    $acuanNote = ' Dokumen acuan PDF ikut tersimpan.';
                }
            }

            if ($previewToken !== '' && isset($_SESSION['_sbm_preview_cache'][$previewToken])) {
                unset($_SESSION['_sbm_preview_cache'][$previewToken]);
            }
            if ($tempBasename !== '') {
                $this->removeTempFile($tempBasename);
            }

            $this->flash(
                'success',
                "Berhasil mengimpor SBM TA {$tahun}: {$summary['inserted']} tarif baru, {$summary['updated']} diperbarui, {$summary['skipped']} dilewati." . $acuanNote,
                'Import SBM Selesai'
            );
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Import SBM Gagal');
        } catch (Throwable $e) {
            error_log('MasterSbuController::importSbm error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengimpor data SBM. Perubahan telah dibatalkan.', 'Import SBM Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=sbu'));
    }

    /**
     * @return array<string, mixed>
     */
    private function collectOptionalSbmPost(): array
    {
        $fields = ['kode_sbm', 'kelompok_sbm', 'sifat_biaya', 'satuan', 'mata_uang', 'keterangan'];
        $out = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $_POST)) {
                $out[$f] = (string) $_POST[$f];
            }
        }
        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSbmOptionsFromPost(): array
    {
        $cats = [];
        if (isset($_POST['categories']) && is_array($_POST['categories'])) {
            foreach ($_POST['categories'] as $c) {
                $k = trim((string) $c);
                if (in_array($k, SbmParserService::ALL_CATEGORIES, true)) {
                    $cats[] = $k;
                }
            }
        }
        if ($cats === []) {
            $cats = SbmParserService::DEFAULT_CATEGORIES;
        }

        $homeProv = array_key_exists('home_provinsi', $_POST)
            ? trim((string) $_POST['home_provinsi'])
            : 'Sulawesi Tenggara';

        $overrideTahun = null;
        if (isset($_POST['tahun_anggaran']) && trim((string) $_POST['tahun_anggaran']) !== '') {
            $tCand = (int) $_POST['tahun_anggaran'];
            if ($tCand < 2000 || $tCand > 2155) {
                throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
            }
            $overrideTahun = $tCand;
        }

        return [
            'categories' => $cats,
            'home_provinsi' => $homeProv,
            'tahun_anggaran' => $overrideTahun,
        ];
    }

    /**
     * @return array{tmp_path: string, orig_name: string}
     */
    private function validateUploadedSbmPdf(mixed $file): array
    {
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Pilih berkas PDF SBM yang valid untuk diunggah.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $origName = (string) ($file['name'] ?? 'sbm.pdf');
        $size = (int) ($file['size'] ?? 0);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($ext !== 'pdf') {
            throw new InvalidArgumentException('Hanya berkas berekstensi .pdf yang diizinkan.');
        }
        if ($size <= 0 || $size > DokumenAcuanModel::MAX_PDF_BYTES || !is_uploaded_file($tmpName)) {
            throw new InvalidArgumentException('Ukuran atau sumber berkas PDF tidak valid (maks. 25 MB).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) ($finfo->file($tmpName) ?: ''));
        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            throw new InvalidArgumentException('Tipe berkas tidak dikenali sebagai PDF (' . $mime . ').');
        }

        $fh = fopen($tmpName, 'rb');
        if ($fh === false) {
            throw new InvalidArgumentException('Gagal membaca berkas PDF yang diunggah.');
        }
        $head = (string) fread($fh, 16);
        fclose($fh);
        if (!str_starts_with(ltrim($head), '%PDF-')) {
            throw new InvalidArgumentException('Header berkas tidak sesuai format PDF standar.');
        }

        return [
            'tmp_path' => $tmpName,
            'orig_name' => SecurityHelper::sanitizeFilename($origName),
        ];
    }

    private function resolveTempFile(string $basename): ?string
    {
        if (
            $basename === ''
            || basename($basename) !== $basename
            || !str_starts_with($basename, self::TEMP_PREFIX)
            || !str_ends_with($basename, '.pdf')
        ) {
            return null;
        }
        $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $basename;
        return is_file($path) ? $path : null;
    }

    private function removeTempFile(string $basename): void
    {
        $path = $this->resolveTempFile($basename);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    private function cleanupStaleTempFiles(): void
    {
        $pattern = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::TEMP_PREFIX . '*.pdf';
        $cutoff = time() - 3600;
        foreach (glob($pattern) ?: [] as $file) {
            $mt = @filemtime($file);
            if ($mt !== false && $mt < $cutoff) {
                @unlink($file);
            }
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function sendJson(int $status, array $payload): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
