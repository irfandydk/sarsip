<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PdfToolService')) {
    require_once $sarsipRoot . '/services/PdfToolService.php';
}
if (!class_exists('SppdArsipModel')) {
    require_once $sarsipRoot . '/models/SppdArsipModel.php';
}
if (!class_exists('FileViewController')) {
    require_once $sarsipRoot . '/controllers/FileViewController.php';
}

final class SppdArsipController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sppdModel = new SppdModel($pdo);
        $arsipModel = new SppdArsipModel($pdo);

        $tahun = isset($_GET['tahun']) && trim((string) $_GET['tahun']) !== ''
            ? (int) $_GET['tahun']
            : 0;
        $filters = [];
        if ($tahun >= 2000 && $tahun <= 2155) {
            $filters['tahun'] = $tahun;
        } else {
            $tahun = 0;
        }

        $selectedId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $selectedTrip = null;
        $berkasList = [];
        $hasLinkedSprin = false;
        $defaultJenis = 'sp2d';
        $trips = [];
        $tahunList = [];
        $stats = [
            'total_selesai' => 0,
            'sudah_berkas' => 0,
            'belum_berkas' => 0,
            'total_berkas' => 0,
            'total_nominal' => 0.0,
        ];
        $pageHeading = 'Arsip SPPD Selesai';
        $breadcrumb = 'Keuangan / Arsip SPPD Selesai';

        if ($selectedId > 0) {
            $detail = $sppdModel->findDetail($selectedId);
            if ($detail === null) {
                $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=sppd_arsip'));
            }
            if ((string) ($detail['status'] ?? '') !== 'selesai') {
                $this->flash('warning', 'Arsip pertanggungjawaban hanya tersedia untuk perjalanan dinas berstatus Selesai.', 'Belum Selesai');
                $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $selectedId));
            }
            $selectedTrip = $detail;
            $berkasList = $arsipModel->listBySppd($selectedId);

            // Check authorized linked Sprin PDF
            if (!empty($selectedTrip['id_doc'])) {
                $resSprin = FileViewController::authorizeAndResolve(
                    'doc',
                    (int) $selectedTrip['id_doc'],
                    'inline',
                    null,
                    AuthHelper::user(),
                    $pdo
                );
                $hasLinkedSprin = ($resSprin['status'] === 200 && is_string($resSprin['path']));
            }

            // Pick smart default jenis_dokumen (SP2D first)
            $present = [];
            foreach ($berkasList as $b) {
                $present[(string) ($b['jenis_dokumen'] ?? '')] = true;
            }
            if (!isset($present['sp2d'])) {
                $defaultJenis = 'sp2d';
            } elseif (!isset($present['spm'])) {
                $defaultJenis = 'spm';
            } elseif (!isset($present['spp'])) {
                $defaultJenis = 'spp';
            } elseif (!isset($present['dokumen_sppd'])) {
                $defaultJenis = 'dokumen_sppd';
            } else {
                $defaultJenis = 'bukti_pendukung';
            }

            $pageHeading = 'Kelola Berkas Arsip SPPD';
            $breadcrumb = 'Keuangan / Arsip SPPD Selesai / ' . (string) ($selectedTrip['nomor_spt'] ?? '');
        } else {
            $trips = $arsipModel->listCompletedTripsWithPipeline($filters);
            $tahunList = $sppdModel->tahunList();

            $totalSelesai = count($trips);
            $sudahBerkas = 0;
            $belumBerkas = 0;
            $totalBerkas = 0;
            $totalNominalSelesai = 0.0;
            foreach ($trips as $t) {
                $docCount = (int) ($t['doc_count'] ?? 0);
                $totalNominalSelesai += (float) ($t['total_biaya'] ?? 0);
                $totalBerkas += $docCount;
                if ($docCount > 0) {
                    $sudahBerkas++;
                } else {
                    $belumBerkas++;
                }
            }
            $stats = [
                'total_selesai' => $totalSelesai,
                'sudah_berkas' => $sudahBerkas,
                'belum_berkas' => $belumBerkas,
                'total_berkas' => $totalBerkas,
                'total_nominal' => $totalNominalSelesai,
            ];
        }

        $this->render('keuangan/sppd_arsip', [
            'pageTitle' => $pageHeading . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $pageHeading,
            'breadcrumb' => $breadcrumb,
            'settings' => $settings,
            'trips' => $trips,
            'tahunList' => $tahunList,
            'activeTahun' => $tahun,
            'selectedTrip' => $selectedTrip,
            'berkasList' => $berkasList,
            'hasLinkedSprin' => $hasLinkedSprin,
            'defaultJenis' => $defaultJenis,
            'todayWita' => SppdModel::todayWita(),
            'stats' => $stats,
            'extraScripts' => [
                'vendor/sortablejs/Sortable.min.js',
                'js/sppd_arsip.js',
            ],
        ], 'app');
    }

    public function upload(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $target = $idSppd > 0 ? '?page=sppd_arsip&id=' . $idSppd : '?page=sppd_arsip';

        try {
            if (!isset($_FILES['file_berkas']) || !is_array($_FILES['file_berkas'])) {
                throw new InvalidArgumentException('Pilih berkas PDF, JPG, atau PNG untuk diunggah.');
            }
            $meta = [
                'jenis_dokumen' => (string) ($_POST['jenis_dokumen'] ?? ''),
                'nomor_dokumen' => (string) ($_POST['nomor_dokumen'] ?? ''),
                'tgl_dokumen' => (string) ($_POST['tgl_dokumen'] ?? ''),
                'judul' => (string) ($_POST['judul'] ?? ''),
                'keterangan' => (string) ($_POST['keterangan'] ?? ''),
            ];
            (new SppdArsipModel(Database::pdo()))->createFromUpload(
                $idSppd,
                $meta,
                $_FILES['file_berkas'],
                AuthHelper::id()
            );
            $this->flash('success', 'Berkas pertanggungjawaban berhasil diunggah dan diurutkan otomatis (SP2D paling depan).', 'Berkas Tersimpan');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Unggah Gagal');
        } catch (Throwable $e) {
            error_log('SppdArsipController::upload error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan berkas arsip SPPD.', 'Unggah Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function updateMeta(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $target = $idSppd > 0 ? '?page=sppd_arsip&id=' . $idSppd : '?page=sppd_arsip';

        try {
            $model = new SppdArsipModel(Database::pdo());
            $existing = $idBerkas > 0 ? $model->find($idBerkas) : null;
            if ($existing === null) {
                throw new InvalidArgumentException('Berkas arsip tidak ditemukan.');
            }
            if ($idSppd > 0 && (int) $existing['id_sppd'] !== $idSppd) {
                Router::renderError(400, 'Permintaan Tidak Valid', 'ID perjalanan dinas tidak sesuai dengan berkas arsip yang diminta.');
                return;
            }
            $updated = $model->updateMeta($idBerkas, [
                'jenis_dokumen' => (string) ($_POST['jenis_dokumen'] ?? ''),
                'nomor_dokumen' => (string) ($_POST['nomor_dokumen'] ?? ''),
                'tgl_dokumen' => (string) ($_POST['tgl_dokumen'] ?? ''),
                'judul' => (string) ($_POST['judul'] ?? ''),
                'keterangan' => (string) ($_POST['keterangan'] ?? ''),
            ]);
            $target = '?page=sppd_arsip&id=' . (int) $updated['id_sppd'];
            $this->flash('success', 'Metadata berkas berhasil diperbarui.', 'Diperbarui');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('SppdArsipController::updateMeta error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui metadata berkas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function updateMekanisme(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $mekanisme = isset($_POST['mekanisme_pembayaran']) ? (string) $_POST['mekanisme_pembayaran'] : null;
        $target = $idSppd > 0 ? '?page=sppd_arsip&id=' . $idSppd : '?page=sppd_arsip';

        try {
            $ok = (new SppdModel(Database::pdo()))->updateMekanismePembayaran($idSppd, $mekanisme);
            if (!$ok) {
                $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
            } else {
                $this->flash('success', 'Mekanisme pembayaran berhasil diperbarui tanpa mengubah nominal SPTJM.', 'Tersimpan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('SppdArsipController::updateMekanisme error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui mekanisme pembayaran.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function reorder(): void
    {
        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        AuthHelper::requireRoles(['administrator', 'keuangan'], $isAjax);
        CsrfHelper::requireValid($isAjax);

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $rawOrder = $_POST['order'] ?? [];
        if (is_string($rawOrder)) {
            $decoded = json_decode($rawOrder, true);
            $rawOrder = is_array($decoded) ? $decoded : explode(',', $rawOrder);
        }
        if (!is_array($rawOrder)) {
            $rawOrder = [];
        }

        try {
            $orderedIds = [];
            foreach ($rawOrder as $v) {
                $trimmed = trim((string) $v);
                if ($trimmed !== '') {
                    $orderedIds[] = (int) $trimmed;
                }
            }
            (new SppdArsipModel(Database::pdo()))->reorder($idSppd, $orderedIds);

            if ($isAjax) {
                $this->json(['ok' => true, 'message' => 'Urutan berkas berhasil disimpan.']);
                return;
            }
            $this->flash('success', 'Urutan berkas berhasil disimpan.', 'Urutan Tersimpan');
        } catch (InvalidArgumentException $e) {
            if ($isAjax) {
                $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
                return;
            }
            $this->flash('error', $e->getMessage(), 'Gagal Mengurutkan');
        } catch (Throwable $e) {
            error_log('SppdArsipController::reorder error: ' . $e->getMessage());
            if ($isAjax) {
                $this->json(['ok' => false, 'message' => 'Terjadi kesalahan saat menyimpan urutan berkas.'], 500);
                return;
            }
            $this->flash('error', 'Terjadi kesalahan saat menyimpan urutan berkas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($idSppd > 0 ? '?page=sppd_arsip&id=' . $idSppd : '?page=sppd_arsip'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $model = new SppdArsipModel(Database::pdo());
        $existing = $idBerkas > 0 ? $model->find($idBerkas) : null;
        if ($existing !== null && $idSppd > 0 && (int) $existing['id_sppd'] !== $idSppd) {
            Router::renderError(400, 'Permintaan Tidak Valid', 'ID perjalanan dinas tidak sesuai dengan berkas arsip yang diminta.');
            return;
        }
        if ($existing !== null) {
            $idSppd = (int) $existing['id_sppd'];
        }
        $target = $idSppd > 0 ? '?page=sppd_arsip&id=' . $idSppd : '?page=sppd_arsip';

        try {
            if ($existing === null) {
                $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            } else {
                $model->delete($idBerkas);
                $this->flash('success', 'Berkas arsip berhasil dihapus.', 'Terhapus');
            }
        } catch (Throwable $e) {
            error_log('SppdArsipController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus berkas arsip.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function mergePdf(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $includeSprin = isset($_POST['include_sprin']) && (string) $_POST['include_sprin'] === '1';
        $target = $idSppd > 0 ? '?page=sppd_arsip&id=' . $idSppd : '?page=sppd_arsip';
        $outputPath = null;

        try {
            $pdo = Database::pdo();
            $trip = (new SppdModel($pdo))->findDetail($idSppd);
            if ($trip === null) {
                throw new InvalidArgumentException('Data perjalanan dinas tidak ditemukan.');
            }
            if ((string) ($trip['status'] ?? '') !== 'selesai') {
                throw new InvalidArgumentException('PDF gabungan arsip hanya tersedia untuk perjalanan dinas berstatus Selesai.');
            }

            $paths = (new SppdArsipModel($pdo))->buildOrderedMergePaths($trip, $includeSprin, AuthHelper::user());
            if ($paths === []) {
                throw new InvalidArgumentException('Belum ada berkas PDF/gambar yang dapat digabungkan untuk perjalanan dinas ini.');
            }

            $outputPath = (new PdfToolService())->mergeDocuments($paths);

            $safeSpt = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($trip['nomor_spt'] ?? ('ID' . $idSppd))) ?? ('ID' . $idSppd);
            $safeSpt = trim($safeSpt, '_');
            if ($safeSpt === '') {
                $safeSpt = 'ID' . $idSppd;
            }
            $downloadName = SecurityHelper::sanitizeFilename('Arsip_SPPD_' . mb_substr($safeSpt, 0, 80, 'UTF-8') . '.pdf');

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $size = filesize($outputPath);
            if (!headers_sent()) {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $downloadName . '"');
                header('Content-Length: ' . (string) ($size !== false ? $size : 0));
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: no-store, no-cache, must-revalidate');
            }
            readfile($outputPath);
            @unlink($outputPath);
            $outputPath = null;
            exit;
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Menggabungkan PDF');
        } catch (Throwable $e) {
            error_log('SppdArsipController::mergePdf error: ' . $e->getMessage());
            $this->flash('error', 'Gagal menggabungkan berkas arsip menjadi PDF. Pastikan tidak ada berkas yang rusak atau terenkripsi.', 'Gagal Menggabungkan PDF');
        } finally {
            if (is_string($outputPath) && is_file($outputPath)) {
                @unlink($outputPath);
            }
        }

        $this->redirect(AppUrlHelper::url($target));
    }
}
