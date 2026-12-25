<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('DocumentModel')) {
    require_once $sarsipRoot . '/models/DocumentModel.php';
}
if (!class_exists('DocSignerModel')) {
    require_once $sarsipRoot . '/models/DocSignerModel.php';
}
if (!class_exists('FileViewController')) {
    require_once $sarsipRoot . '/controllers/FileViewController.php';
}

final class ArsipController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];
    private const ALLOWED_RETURN_PAGES = ['data_dokumen', 'surat_arsip', 'arsip_aktif', 'arsip_inaktif'];
    private const MAX_PDF_BYTES = 15 * 1024 * 1024; // 15 MB

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $jenisModel = new JenisNaskahModel($pdo);

        $docs = $docModel->listByFilter(['order' => 'desc']);
        $stats = $this->computeListStats($docs);
        $years = $this->extractYears($docs);

        $this->render('arsip/list', [
            'pageTitle' => 'Semua Arsip Dokumen — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Semua Arsip Dokumen',
            'breadcrumb' => 'Arsip & Persuratan / Semua Arsip',
            'settings' => $settings,
            'docs' => $docs,
            'jenisList' => $jenisModel->all(false, false),
            'years' => $years,
            'stats' => $stats,
        ], 'app');
    }

    public function createForm(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $activeMode = strtolower(trim((string) ($_GET['mode'] ?? 'internal'))) === 'masuk' ? 'masuk' : 'internal';

        $this->render('arsip/input_arsip', [
            'pageTitle' => 'Input Arsip Baru — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Input Arsip Baru (2 Mode)',
            'breadcrumb' => 'Arsip & Persuratan / Input Arsip',
            'settings' => $settings,
            'activeMode' => $activeMode,
            'today' => RetentionService::todayWita(),
            'retentionOptions' => RetentionService::options(),
            'unusedPenomoran' => (new PenomoranModel($pdo))->listUnused(),
            'klasifikasiGroups' => (new KlasifikasiModel($pdo))->groupedForSelect(),
            'pejabatList' => (new PejabatModel($pdo))->all(true),
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $user = AuthHelper::user();
        $userId = $user ? (int) ($user['id_user'] ?? 0) : 0;
        $mode = strtolower(trim((string) ($_POST['mode'] ?? 'internal'))) === 'masuk' ? 'masuk' : 'internal';
        $redirectErr = AppUrlHelper::url('?page=input_arsip&mode=' . $mode);

        $uploadedFile = null;
        try {
            $waktuRetensi = $this->resolveRetentionSelection(
                (string) ($_POST['waktu_retensi'] ?? ''),
                (string) ($_POST['tgl_retensi_custom'] ?? '')
            );

            if (!isset($_FILES['file_dokumen']) || !is_array($_FILES['file_dokumen'])) {
                throw new InvalidArgumentException('Berkas PDF dokumen wajib diunggah.');
            }

            try {
                $uploadedFile = UploadHelper::store(
                    $_FILES['file_dokumen'],
                    'doc_asli',
                    ['pdf'],
                    ['application/pdf'],
                    self::MAX_PDF_BYTES
                );
            } catch (RuntimeException $uploadErr) {
                throw new InvalidArgumentException($uploadErr->getMessage());
            }

            $pejabatTtd = (isset($_POST['pejabat_ttd']) && is_array($_POST['pejabat_ttd']))
                ? $_POST['pejabat_ttd']
                : [];
            $visibility = (string) ($_POST['visibility'] ?? 'public');
            $docModel = new DocumentModel(Database::pdo());

            if ($mode === 'masuk') {
                $docModel->createSuratMasuk([
                    'nomor_surat' => (string) ($_POST['nomor_surat'] ?? ''),
                    'tgl_surat' => (string) ($_POST['tgl_surat'] ?? ''),
                    'tgl_terima' => (string) ($_POST['tgl_terima'] ?? ''),
                    'asal_surat' => (string) ($_POST['asal_surat'] ?? ''),
                    'tujuan_surat' => (string) ($_POST['tujuan_surat'] ?? ''),
                    'judul' => (string) ($_POST['judul'] ?? ''),
                    'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
                    'waktu_retensi' => $waktuRetensi,
                    'visibility' => $visibility,
                    'file_path' => $uploadedFile,
                    'pejabat_ttd' => $pejabatTtd,
                ], $userId);
                $this->flash('success', 'Surat Masuk eksternal berhasil diarsipkan tanpa mengubah penomoran internal.', 'Arsip Tersimpan');
            } else {
                $idPenomoran = (int) ($_POST['id_penomoran'] ?? 0);
                $docModel->createFromPenomoran([
                    'judul' => (string) ($_POST['judul'] ?? ''),
                    'tgl_surat' => (string) ($_POST['tgl_surat'] ?? ''),
                    'tujuan_surat' => (string) ($_POST['tujuan_surat'] ?? ''),
                    'asal_surat' => (string) ($_POST['asal_surat'] ?? ''),
                    'waktu_retensi' => $waktuRetensi,
                    'visibility' => $visibility,
                    'file_path' => $uploadedFile,
                    'pejabat_ttd' => $pejabatTtd,
                ], $idPenomoran, $userId);
                $this->flash('success', 'Arsip internal berhasil disimpan dan status nomor surat ditandai sudah terpakai.', 'Arsip Tersimpan');
            }

            $this->redirect(AppUrlHelper::url('?page=data_dokumen'));
        } catch (InvalidArgumentException $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
            $this->redirect($redirectErr);
        } catch (Throwable $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            error_log('ArsipController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan sistem saat menyimpan dokumen arsip. Silakan coba kembali.', 'Gagal Menyimpan Arsip');
            $this->redirect($redirectErr);
        }
    }

    public function editForm(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $idDoc = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $docModel = new DocumentModel($pdo);
        $doc = $docModel->find($idDoc);

        if ($doc === null) {
            $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_dokumen'));
        }

        $returnPage = $this->sanitizeReturnPage((string) ($_GET['from'] ?? 'data_dokumen'));
        $settings = (new AppSettingModel($pdo))->get();
        $signers = (new DocSignerModel($pdo))->listByDoc($idDoc);

        $signedIds = [];
        $pendingIds = [];
        foreach ($signers as $s) {
            $pid = (int) ($s['id_pejabat'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            if ((string) ($s['status'] ?? '') === 'signed') {
                $signedIds[$pid] = true;
            } else {
                $pendingIds[$pid] = true;
            }
        }

        $this->render('arsip/edit', [
            'pageTitle' => 'Edit Arsip — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Edit & Kelola Retensi Dokumen',
            'breadcrumb' => 'Arsip & Persuratan / Edit Arsip',
            'settings' => $settings,
            'doc' => $doc,
            'returnPage' => $returnPage,
            'today' => RetentionService::todayWita(),
            'retentionOptions' => RetentionService::options(),
            'jenisList' => (new JenisNaskahModel($pdo))->all(false, false),
            'klasifikasiGroups' => (new KlasifikasiModel($pdo))->groupedForSelect(),
            'pejabatList' => (new PejabatModel($pdo))->all(false),
            'docSigners' => $signers,
            'signedPejabatIds' => $signedIds,
            'pendingPejabatIds' => $pendingIds,
        ], 'app');
    }

    public function update(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idDoc = isset($_POST['id_doc']) ? (int) $_POST['id_doc'] : 0;
        $returnPage = $this->sanitizeReturnPage((string) ($_POST['return_page'] ?? 'data_dokumen'));
        $redirectEdit = AppUrlHelper::url('?page=edit_dokumen&id=' . $idDoc . '&from=' . $returnPage);

        if ($idDoc <= 0) {
            $this->flash('error', 'ID dokumen tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        }

        $uploadedFile = null;
        try {
            $retensiRaw = trim((string) ($_POST['retensi_update'] ?? 'tetap'));
            if ($retensiRaw === 'custom') {
                $customDate = trim((string) ($_POST['tgl_retensi_custom'] ?? ''));
                if (!RetentionService::isValidDate($customDate)) {
                    throw new InvalidArgumentException('Tanggal retensi kustom wajib diisi dengan format YYYY-MM-DD.');
                }
                $retensiUpdate = $customDate;
            } else {
                $retensiUpdate = $retensiRaw;
            }

            $payload = [
                'nomor_surat' => (string) ($_POST['nomor_surat'] ?? ''),
                'tgl_surat' => (string) ($_POST['tgl_surat'] ?? ''),
                'tgl_terima' => (string) ($_POST['tgl_terima'] ?? ''),
                'judul' => (string) ($_POST['judul'] ?? ''),
                'kategori' => (string) ($_POST['kategori'] ?? ''),
                'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
                'asal_surat' => (string) ($_POST['asal_surat'] ?? ''),
                'tujuan_surat' => (string) ($_POST['tujuan_surat'] ?? ''),
                'visibility' => (string) ($_POST['visibility'] ?? 'public'),
                'retensi_update' => $retensiUpdate,
                'pejabat_ttd' => (isset($_POST['pejabat_ttd']) && is_array($_POST['pejabat_ttd']))
                    ? $_POST['pejabat_ttd']
                    : [],
            ];

            if (
                isset($_FILES['file_dokumen'])
                && is_array($_FILES['file_dokumen'])
                && (int) ($_FILES['file_dokumen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ) {
                try {
                    $uploadedFile = UploadHelper::store(
                        $_FILES['file_dokumen'],
                        'doc_asli',
                        ['pdf'],
                        ['application/pdf'],
                        self::MAX_PDF_BYTES
                    );
                } catch (RuntimeException $uploadErr) {
                    throw new InvalidArgumentException($uploadErr->getMessage());
                }
                $payload['file_path'] = $uploadedFile;
            }

            $updated = (new DocumentModel(Database::pdo()))->update($idDoc, $payload);
            if (!$updated) {
                if ($uploadedFile !== null) {
                    DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
                }
                $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
            }

            $this->flash('success', 'Perubahan data arsip berhasil disimpan.', 'Tersimpan');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        } catch (InvalidArgumentException $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
            $this->redirect($redirectEdit);
        } catch (Throwable $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            error_log('ArsipController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan sistem saat memperbarui arsip. Silakan coba kembali.', 'Gagal Memperbarui');
            $this->redirect($redirectEdit);
        }
    }

    public function aktif(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $moved = (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $docs = $docModel->listByFilter(['status_retensi' => 'aktif', 'order' => 'desc']);
        $jenisList = (new JenisNaskahModel($pdo))->all(false, false);

        $this->render('arsip/aktif', [
            'pageTitle' => 'Arsip Aktif — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Arsip Aktif',
            'breadcrumb' => 'Arsip & Persuratan / Arsip Aktif',
            'settings' => $settings,
            'docs' => $docs,
            'movedCount' => $moved,
            'jenisList' => $jenisList,
            'years' => $this->extractYears($docs),
            'today' => RetentionService::todayWita(),
        ], 'app');
    }

    public function inaktif(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $moved = (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $docs = $docModel->listByFilter(['status_retensi' => 'inaktif', 'order' => 'desc']);
        $jenisList = (new JenisNaskahModel($pdo))->all(false, false);

        $this->render('arsip/inaktif', [
            'pageTitle' => 'Arsip Inaktif — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Arsip Inaktif & Penilaian Kembali',
            'breadcrumb' => 'Arsip & Persuratan / Arsip Inaktif',
            'settings' => $settings,
            'docs' => $docs,
            'movedCount' => $moved,
            'jenisList' => $jenisList,
            'years' => $this->extractYears($docs),
            'retentionOptions' => RetentionService::options(),
            'today' => RetentionService::todayWita(),
        ], 'app');
    }

    public function extendRetention(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idDoc = isset($_POST['id_doc']) ? (int) $_POST['id_doc'] : 0;
        $returnPage = $this->sanitizeReturnPage((string) ($_POST['return_page'] ?? 'arsip_inaktif'));

        try {
            $opsi = $this->resolveRetentionSelection(
                (string) ($_POST['opsi_retensi'] ?? ''),
                (string) ($_POST['tgl_retensi_custom'] ?? '')
            );

            $ok = (new RetentionService(Database::pdo()))->extendRetention($idDoc, $opsi);
            if (!$ok) {
                $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
            } elseif (strcasecmp($opsi, 'Permanen') === 0) {
                $this->flash('success', 'Dokumen berhasil ditetapkan sebagai arsip Permanen dan dikembalikan ke Arsip Aktif.', 'Retensi Diperbarui');
            } else {
                $this->flash('success', "Masa retensi dokumen berhasil diperbarui ({$opsi}).", 'Retensi Diperbarui');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('ArsipController::extendRetention error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui masa retensi dokumen.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idDoc = isset($_POST['id_doc']) ? (int) $_POST['id_doc'] : 0;
        $returnPage = $this->sanitizeReturnPage((string) ($_POST['return_page'] ?? 'data_dokumen'));

        try {
            $deleted = (new DocumentModel(Database::pdo()))->deleteWithFiles($idDoc);
            if ($deleted) {
                $this->flash('success', 'Dokumen arsip dan berkas fisiknya berhasil dimusnahkan.', 'Berhasil Dimusnahkan');
            } else {
                $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (Throwable $e) {
            error_log('ArsipController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memusnahkan dokumen arsip.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
    }

    public function bulkDelete(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $returnPage = $this->sanitizeReturnPage((string) ($_POST['return_page'] ?? 'arsip_inaktif'));
        $ids = $this->parseSelectedIds($_POST['pilih'] ?? []);

        if ($ids === []) {
            $this->flash('warning', 'Pilih minimal satu dokumen untuk dimusnahkan.', 'Tidak Ada Pilihan');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        }

        try {
            $docModel = new DocumentModel(Database::pdo());
            $count = 0;
            foreach ($ids as $id) {
                if ($docModel->deleteWithFiles($id)) {
                    $count++;
                }
            }
            $this->flash('success', "{$count} dokumen arsip terpilih berhasil dimusnahkan beserta berkas fisiknya.", 'Pemusnahan Selesai');
        } catch (Throwable $e) {
            error_log('ArsipController::bulkDelete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memusnahkan dokumen terpilih.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
    }

    public function bulkZip(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $returnPage = $this->sanitizeReturnPage((string) ($_POST['return_page'] ?? 'arsip_inaktif'));
        $ids = $this->parseSelectedIds($_POST['pilih'] ?? []);

        if ($ids === []) {
            $this->flash('warning', 'Pilih minimal satu dokumen untuk diunduh sebagai ZIP.', 'Tidak Ada Pilihan');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        }

        if (!class_exists('ZipArchive')) {
            $this->flash('error', 'Ekstensi PHP ZipArchive tidak tersedia pada server.', 'ZIP Tidak Tersedia');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'esar_zip_');
        if ($tmpZip === false) {
            $this->flash('error', 'Gagal membuat berkas ZIP sementara di server.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        }

        $redirectUrl = null;
        $streamed = false;
        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('ZipArchive::open failed.');
            }

            $docModel = new DocumentModel(Database::pdo());
            $usedNames = [];
            $filesAdded = 0;

            foreach ($ids as $id) {
                $doc = $docModel->find($id);
                if ($doc === null) {
                    continue;
                }
                $stored = (string) ($doc['file_path'] ?? '');
                if ($stored === '') {
                    continue;
                }

                $absPath = FileViewController::resolveSafePath('doc_signed', 'SIGNED_' . $stored)
                    ?? FileViewController::resolveSafePath('doc_signed', $stored)
                    ?? FileViewController::resolveSafePath('doc_asli', $stored);

                if ($absPath === null) {
                    continue;
                }

                $baseLabel = trim((string) ($doc['judul'] ?? ''));
                if ($baseLabel === '') {
                    $baseLabel = 'Dokumen_' . $id;
                }
                $safeName = SecurityHelper::sanitizeFilename($baseLabel);
                $safeName = (string) preg_replace('/\.pdf$/i', '', $safeName);
                if ($safeName === '' || $safeName === 'file') {
                    $safeName = 'Dokumen_' . $id;
                }
                $entryName = $safeName . '.pdf';
                $suffix = 2;
                while (isset($usedNames[strtolower($entryName)])) {
                    $entryName = $safeName . '_' . $suffix . '.pdf';
                    $suffix++;
                }
                $usedNames[strtolower($entryName)] = true;

                if ($zip->addFile($absPath, $entryName)) {
                    $filesAdded++;
                }
            }

            if ($zip->close() !== true) {
                throw new RuntimeException('ZipArchive::close failed.');
            }

            if ($filesAdded === 0 || !is_file($tmpZip) || filesize($tmpZip) === 0) {
                $this->flash('warning', 'Tidak ada berkas fisik PDF yang dapat dikemas ke dalam ZIP.', 'ZIP Kosong');
                $redirectUrl = AppUrlHelper::url('?page=' . $returnPage);
            } else {
                $downloadName = 'Arsip_ESAR_' . date('Ymd_His') . '.zip';
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }

                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $downloadName . '"');
                header('Content-Length: ' . (string) filesize($tmpZip));
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: no-store');
                readfile($tmpZip);
                $streamed = true;
            }
        } catch (Throwable $e) {
            error_log('ArsipController::bulkZip error: ' . $e->getMessage());
            if (!$streamed && !headers_sent()) {
                $this->flash('error', 'Terjadi kesalahan saat membuat arsip ZIP. Silakan coba kembali.', 'Gagal ZIP');
                $redirectUrl = AppUrlHelper::url('?page=' . $returnPage);
            }
        } finally {
            if (is_file($tmpZip)) {
                @unlink($tmpZip);
            }
        }

        if ($streamed) {
            exit;
        }
        if ($redirectUrl !== null) {
            $this->redirect($redirectUrl);
        }
    }

    private function resolveRetentionSelection(string $selection, string $customDate): string
    {
        $clean = trim($selection);
        if (strcasecmp($clean, 'custom') === 0) {
            $date = trim($customDate);
            if (!RetentionService::isValidDate($date)) {
                throw new InvalidArgumentException('Tanggal retensi kustom wajib diisi dengan format YYYY-MM-DD.');
            }
            return $date;
        }
        if ($clean === '') {
            throw new InvalidArgumentException('Masa retensi arsip wajib dipilih.');
        }
        // Validate via RetentionService upfront
        RetentionService::computeRetentionDate($clean, RetentionService::todayWita());
        return $clean;
    }

    private function sanitizeReturnPage(string $candidate): string
    {
        $clean = trim($candidate);
        return in_array($clean, self::ALLOWED_RETURN_PAGES, true) ? $clean : 'data_dokumen';
    }

    /**
     * @return int[]
     */
    private function parseSelectedIds(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $item) {
            $id = (int) $item;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    /**
     * @param array<int, array<string, mixed>> $docs
     * @return array<string, int>
     */
    private function computeListStats(array $docs): array
    {
        $total = count($docs);
        $aktif = 0;
        $inaktif = 0;
        $signed = 0;
        foreach ($docs as $d) {
            if ((string) ($d['status_retensi'] ?? 'aktif') === 'inaktif') {
                $inaktif++;
            } else {
                $aktif++;
            }
            if (trim((string) ($d['signed_file_hash'] ?? '')) !== '') {
                $signed++;
            }
        }
        return [
            'total' => $total,
            'aktif' => $aktif,
            'inaktif' => $inaktif,
            'signed' => $signed,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $docs
     * @return array<string, string>
     */
    private function extractYears(array $docs): array
    {
        $years = [];
        foreach ($docs as $d) {
            $tgl = (string) ($d['tgl_surat'] ?? '');
            if (strlen($tgl) >= 4) {
                $y = substr($tgl, 0, 4);
                if (ctype_digit($y)) {
                    $years[$y] = $y;
                }
            }
        }
        krsort($years);
        return $years;
    }
}
