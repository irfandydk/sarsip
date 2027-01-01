<?php
declare(strict_types=1);

final class MasterMakController extends Controller
{
    public function index(bool $embedded = true): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $makModel = new MasterMakModel($pdo);

        $defaultYear = SppdModel::currentYearWita();
        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : $defaultYear;

        $allMak = $makModel->all(false);
        $makList = $resolvedYear > 0
            ? array_values(array_filter($allMak, static fn (array $r): bool => (int) ($r['tahun_anggaran'] ?? 0) === $resolvedYear))
            : $allMak;
        $serapanRows = $makModel->serapanByMak($tahun);
        $serapanMap = [];
        $totalPaguTahun = 0.0;
        $totalSerapanTahun = 0.0;
        $overPaguCount = 0;
        foreach ($serapanRows as $row) {
            $serapanMap[(int) $row['id_mak']] = $row;
            if ((int) $row['is_active'] === 1) {
                $totalPaguTahun += (float) $row['pagu_anggaran'];
            }
            $totalSerapanTahun += (float) $row['total_serapan'];
            if (!empty($row['over_pagu'])) {
                $overPaguCount++;
            }
        }

        $tahunList = $makModel->tahunList();
        if (!in_array($tahun, $tahunList, true)) {
            $tahunList[] = $tahun;
            rsort($tahunList);
        }

        $acuanList = (new DokumenAcuanModel($pdo))->listByModul(DokumenAcuanModel::MODUL_MASTER_MAK);

        $viewName = $embedded ? 'keuangan/master_keuangan' : 'keuangan/master_mak';
        $this->render($viewName, [
            'pageTitle' => 'Master Keuangan (MAK) — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Keuangan',
            'breadcrumb' => 'Master Data / Keuangan / Akun & Pagu Anggaran',
            'settings' => $settings,
            'activeTab' => 'mak',
            'tahun' => $tahun,
            'activeYear' => $resolvedYear,
            'tahunList' => $tahunList,
            'makList' => $makList,
            'acuanList' => $acuanList,
            'serapanMap' => $serapanMap,
            'totalPaguTahun' => $totalPaguTahun,
            'totalSerapanTahun' => $totalSerapanTahun,
            'overPaguCount' => $overPaguCount,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $tahun = isset($_POST['tahun_anggaran']) && $_POST['tahun_anggaran'] !== ''
            ? (int) $_POST['tahun_anggaran']
            : SppdModel::currentYearWita();

        try {
            $payload = array_merge([
                'kode_akun' => (string) ($_POST['kode_akun'] ?? ''),
                'kode_mak' => (string) ($_POST['kode_mak'] ?? ''),
                'uraian' => (string) ($_POST['uraian'] ?? ''),
                'tahun_anggaran' => $tahun,
                'pagu_anggaran' => $_POST['pagu_anggaran'] ?? 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'is_blokir' => isset($_POST['is_blokir']) ? 1 : 0,
            ], $this->collectOptionalRkksPost());

            (new MasterMakModel(Database::pdo()))->create($payload);
            $this->flash('success', 'Master Akun/MAK baru berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterMakController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan data Akun/MAK. Silakan coba kembali.', 'Gagal Menyimpan');
        }

        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();
        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=mak&tahun=' . $safeYear));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_mak']) ? (int) $_POST['id_mak'] : 0;
        $tahun = isset($_POST['tahun_anggaran']) && $_POST['tahun_anggaran'] !== ''
            ? (int) $_POST['tahun_anggaran']
            : SppdModel::currentYearWita();
        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();

        $model = new MasterMakModel(Database::pdo());
        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data Akun/MAK tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=mak&tahun=' . $safeYear));
        }

        try {
            $payload = array_merge([
                'kode_akun' => (string) ($_POST['kode_akun'] ?? ''),
                'kode_mak' => (string) ($_POST['kode_mak'] ?? ''),
                'uraian' => (string) ($_POST['uraian'] ?? ''),
                'tahun_anggaran' => $tahun,
                'pagu_anggaran' => $_POST['pagu_anggaran'] ?? 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ], $this->collectOptionalRkksPost());

            if (array_key_exists('has_rkks_form', $_POST)) {
                $payload['is_blokir'] = isset($_POST['is_blokir']) ? 1 : 0;
            }

            $model->update($id, $payload);
            $this->flash('success', 'Data Akun/MAK berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterMakController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui data Akun/MAK. Silakan coba kembali.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=mak&tahun=' . $safeYear));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_mak']) ? (int) $_POST['id_mak'] : 0;
        $tahun = isset($_POST['tahun_redirect']) ? (int) $_POST['tahun_redirect'] : SppdModel::currentYearWita();
        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();

        $model = new MasterMakModel(Database::pdo());
        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data Akun/MAK tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=mak&tahun=' . $safeYear));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Data Akun/MAK berhasil dihapus.', 'Terhapus');
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('MasterMakController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus data Akun/MAK. Silakan coba kembali.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=mak&tahun=' . $safeYear));
    }

    public function previewRkks(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan'], true);
        CsrfHelper::requireValid(true);

        try {
            $tmpPath = $this->validateUploadedRkksPdf($_FILES['file_pdf'] ?? null);
            $prefixFilter = array_key_exists('prefix_filter', $_POST)
                ? trim((string) $_POST['prefix_filter'])
                : '';
            $excludePrefix = array_key_exists('exclude_prefix', $_POST)
                ? trim((string) $_POST['exclude_prefix'])
                : '51';
            $overrideTahun = null;
            if (isset($_POST['tahun_anggaran']) && trim((string) $_POST['tahun_anggaran']) !== '') {
                $tCand = (int) $_POST['tahun_anggaran'];
                if ($tCand < 2000 || $tCand > 2155) {
                    throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
                }
                $overrideTahun = $tCand;
            }

            $parsed = RkksParserService::parsePdfFile($tmpPath, $prefixFilter, $overrideTahun, $excludePrefix);
            $token = bin2hex(random_bytes(20));

            $tempBasename = 'sarsip_rkks_prev_' . $token . '.pdf';
            $tempPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $tempBasename;
            @copy($tmpPath, $tempPath);
            @chmod($tempPath, 0600);
            $origName = SecurityHelper::sanitizeFilename((string) ($_FILES['file_pdf']['name'] ?? 'rkks.pdf'));

            // Cleanup stale temp RKKS previews (> 1 hour)
            $cutoff = time() - 3600;
            foreach (glob(rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'sarsip_rkks_prev_*.pdf') ?: [] as $oldF) {
                $mt = @filemtime($oldF);
                if ($mt !== false && $mt < $cutoff) {
                    @unlink($oldF);
                }
            }

            if (!isset($_SESSION['_rkks_preview_cache']) || !is_array($_SESSION['_rkks_preview_cache'])) {
                $_SESSION['_rkks_preview_cache'] = [];
            }
            $_SESSION['_rkks_preview_cache'][$token] = [
                'created_at' => time(),
                'temp_file' => $tempBasename,
                'orig_name' => $origName,
                'meta' => $parsed['meta'],
                'items' => $parsed['items'],
            ];
            while (count($_SESSION['_rkks_preview_cache']) > 3) {
                $evicted = array_shift($_SESSION['_rkks_preview_cache']);
                if (is_array($evicted) && !empty($evicted['temp_file'])) {
                    $evName = (string) $evicted['temp_file'];
                    if (basename($evName) === $evName && str_starts_with($evName, 'sarsip_rkks_prev_')) {
                        @unlink(rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $evName);
                    }
                }
            }

            $this->sendJson(200, [
                'ok' => true,
                'preview_token' => $token,
                'meta' => $parsed['meta'],
                'items' => $parsed['items'],
            ]);
        } catch (InvalidArgumentException $e) {
            $this->sendJson(422, [
                'ok' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            error_log('MasterMakController::previewRkks error: ' . $e->getMessage());
            $this->sendJson(500, [
                'ok' => false,
                'message' => 'Gagal mengekstrak berkas PDF RKKS. Pastikan berkas tidak rusak atau terenkripsi.',
            ]);
        }
    }

    public function importRkks(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $mode = (($_POST['mode'] ?? 'upsert') === 'skip') ? 'skip' : 'upsert';
        $simpanAcuan = (($_POST['simpan_acuan'] ?? '') === '1');
        $safeYear = SppdModel::currentYearWita();
        $previewToken = trim((string) ($_POST['preview_token'] ?? ''));
        $tempBasename = '';
        $origName = '';
        $cachedMeta = [];

        try {
            $itemsToImport = [];

            if ($previewToken !== '') {
                $cache = $_SESSION['_rkks_preview_cache'] ?? [];
                if (!is_array($cache) || !isset($cache[$previewToken]) || !is_array($cache[$previewToken])) {
                    throw new InvalidArgumentException('Sesi pratinjau RKKS tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang PDF.');
                }

                $cachedItems = is_array($cache[$previewToken]['items'] ?? null) ? $cache[$previewToken]['items'] : [];
                $cachedMeta = is_array($cache[$previewToken]['meta'] ?? null) ? $cache[$previewToken]['meta'] : [];
                $tempBasename = (string) ($cache[$previewToken]['temp_file'] ?? '');
                $origName = (string) ($cache[$previewToken]['orig_name'] ?? 'rkks.pdf');
                if (isset($cachedMeta['tahun_anggaran'])) {
                    $t = (int) $cachedMeta['tahun_anggaran'];
                    if ($t >= 2000 && $t <= 2155) {
                        $safeYear = $t;
                    }
                }

                if (array_key_exists('selected_codes', $_POST)) {
                    $selectedRaw = is_array($_POST['selected_codes']) ? $_POST['selected_codes'] : [];
                    $selectedSet = [];
                    foreach ($selectedRaw as $code) {
                        $c = trim((string) $code);
                        if ($c !== '') {
                            $selectedSet[$c] = true;
                        }
                    }
                    if ($selectedSet === []) {
                        throw new InvalidArgumentException('Pilih minimal satu akun untuk diimpor ke Master MAK.');
                    }
                    foreach ($cachedItems as $it) {
                        if (isset($selectedSet[(string) ($it['kode_akun'] ?? '')])) {
                            $itemsToImport[] = $it;
                        }
                    }
                } else {
                    $itemsToImport = $cachedItems;
                }
            } else {
                $tmpPath = $this->validateUploadedRkksPdf($_FILES['file_pdf'] ?? null);
                $origName = SecurityHelper::sanitizeFilename((string) ($_FILES['file_pdf']['name'] ?? 'rkks.pdf'));
                $prefixFilter = array_key_exists('prefix_filter', $_POST)
                    ? trim((string) $_POST['prefix_filter'])
                    : '';
                $excludePrefix = array_key_exists('exclude_prefix', $_POST)
                    ? trim((string) $_POST['exclude_prefix'])
                    : '51';
                $overrideTahun = null;
                if (isset($_POST['tahun_anggaran']) && trim((string) $_POST['tahun_anggaran']) !== '') {
                    $tCand = (int) $_POST['tahun_anggaran'];
                    if ($tCand < 2000 || $tCand > 2155) {
                        throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
                    }
                    $overrideTahun = $tCand;
                }
                $parsed = RkksParserService::parsePdfFile($tmpPath, $prefixFilter, $overrideTahun, $excludePrefix);
                $cachedMeta = $parsed['meta'];
                $itemsToImport = $parsed['items'];
                $safeYear = (int) ($parsed['meta']['tahun_anggaran'] ?? $safeYear);

                if ($simpanAcuan) {
                    $uid = AuthHelper::id();
                    $satkerKode = !empty($cachedMeta['satker_kode']) ? (string) $cachedMeta['satker_kode'] : '';
                    $satkerNama = !empty($cachedMeta['satker_nama']) ? (string) $cachedMeta['satker_nama'] : '';
                    $judulAcuan = 'Rincian Kertas Kerja Satker (RKKS) T.A. ' . $safeYear . ($satkerNama !== '' ? ' — ' . $satkerNama : '');
                    $nomorAcuan = 'RKKS T.A. ' . $safeYear . ($satkerKode !== '' ? ' (Satker ' . $satkerKode . ')' : '');
                    (new DokumenAcuanModel(Database::pdo()))->saveFromLocalFile(
                        DokumenAcuanModel::MODUL_MASTER_MAK,
                        $safeYear,
                        mb_substr($judulAcuan, 0, 200),
                        mb_substr($nomorAcuan, 0, 120),
                        $tmpPath,
                        $origName,
                        $uid > 0 ? $uid : null
                    );
                    $simpanAcuan = false;
                }
            }

            if ($itemsToImport === []) {
                throw new InvalidArgumentException('Tidak ada akun yang cocok untuk diimpor.');
            }

            $pdo = Database::pdo();
            $summary = (new MasterMakModel($pdo))->importRkksItems($itemsToImport, $mode);
            $safeYear = (int) ($summary['tahun_anggaran'] ?? $safeYear);

            $acuanNote = '';
            if ($simpanAcuan && $tempBasename !== '' && basename($tempBasename) === $tempBasename && str_starts_with($tempBasename, 'sarsip_rkks_prev_')) {
                $tempAbs = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $tempBasename;
                if (is_file($tempAbs)) {
                    $uid = AuthHelper::id();
                    $satkerKode = !empty($cachedMeta['satker_kode']) ? (string) $cachedMeta['satker_kode'] : '';
                    $satkerNama = !empty($cachedMeta['satker_nama']) ? (string) $cachedMeta['satker_nama'] : '';
                    $judulAcuan = 'Rincian Kertas Kerja Satker (RKKS) T.A. ' . $safeYear . ($satkerNama !== '' ? ' — ' . $satkerNama : '');
                    $nomorAcuan = 'RKKS T.A. ' . $safeYear . ($satkerKode !== '' ? ' (Satker ' . $satkerKode . ')' : '');
                    (new DokumenAcuanModel($pdo))->saveFromLocalFile(
                        DokumenAcuanModel::MODUL_MASTER_MAK,
                        $safeYear,
                        mb_substr($judulAcuan, 0, 200),
                        mb_substr($nomorAcuan, 0, 120),
                        $tempAbs,
                        $origName,
                        $uid > 0 ? $uid : null
                    );
                    $acuanNote = ' Dokumen acuan PDF ikut tersimpan.';
                }
            }

            if ($previewToken !== '' && isset($_SESSION['_rkks_preview_cache'][$previewToken])) {
                unset($_SESSION['_rkks_preview_cache'][$previewToken]);
            }
            if ($tempBasename !== '' && basename($tempBasename) === $tempBasename && str_starts_with($tempBasename, 'sarsip_rkks_prev_')) {
                $tempAbs = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $tempBasename;
                if (is_file($tempAbs)) {
                    @unlink($tempAbs);
                }
            }

            $paguFormatted = 'Rp ' . number_format((float) $summary['total_pagu'], 0, ',', '.');
            $this->flash(
                'success',
                "Berhasil mengimpor RKKS TA {$safeYear}: {$summary['inserted']} akun baru, {$summary['updated']} diperbarui, {$summary['skipped']} dilewati (Total Pagu {$paguFormatted})." . $acuanNote,
                'Import RKKS Selesai'
            );
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Import RKKS Gagal');
        } catch (Throwable $e) {
            error_log('MasterMakController::importRkks error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengimpor data RKKS. Perubahan telah dibatalkan.', 'Import RKKS Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=mak&tahun=' . $safeYear));
    }

    /**
     * @return array<string, mixed>
     */
    private function collectOptionalRkksPost(): array
    {
        $fields = [
            'kode_program', 'uraian_program',
            'kode_kegiatan', 'uraian_kegiatan',
            'kode_kro', 'uraian_kro',
            'kode_ro', 'uraian_ro',
            'kode_komponen', 'uraian_komponen',
            'kode_subkomponen', 'uraian_subkomponen',
            'sumber_alokasi', 'sumber_dana',
            'detil_json',
        ];
        $out = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $_POST)) {
                $out[$f] = (string) $_POST[$f];
            }
        }
        return $out;
    }

    private function validateUploadedRkksPdf(mixed $file): string
    {
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Pilih berkas PDF RKKS yang valid untuk diunggah.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $origName = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($ext !== 'pdf') {
            throw new InvalidArgumentException('Hanya berkas berekstensi .pdf yang diizinkan.');
        }
        if ($size <= 0 || $size > 10 * 1024 * 1024 || !is_uploaded_file($tmpName)) {
            throw new InvalidArgumentException('Ukuran atau sumber berkas PDF tidak valid (maks. 10 MB).');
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

        return $tmpName;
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
