<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanRekananModel')) {
    require_once $sarsipRoot . '/models/PengadaanRekananModel.php';
}
if (!class_exists('UploadHelper')) {
    require_once $sarsipRoot . '/helpers/UploadHelper.php';
}

final class PengadaanPenyediaController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $rekananList = (new PengadaanRekananModel($pdo))->all();
        $canDelete = AuthHelper::hasRole(['administrator']);

        $totalPenyedia = count($rekananList);
        $terhubungKontrak = 0;
        $totalLegalitas = 0;
        $rekeningLengkap = 0;
        foreach ($rekananList as $r) {
            if ((int) ($r['jumlah_kontrak_total'] ?? 0) > 0) {
                $terhubungKontrak++;
            }
            $totalLegalitas += (int) ($r['jumlah_dokumen'] ?? 0);
            if (trim((string) ($r['nama_bank'] ?? '')) !== '' && trim((string) ($r['no_rekening'] ?? '')) !== '') {
                $rekeningLengkap++;
            }
        }

        $this->render('pengadaan/penyedia_list', [
            'pageTitle' => 'Penyedia Barang dan Jasa — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Penyedia Barang dan Jasa',
            'breadcrumb' => 'Pengadaan / Penyedia Barang dan Jasa',
            'settings' => $settings,
            'rekananList' => $rekananList,
            'canDelete' => $canDelete,
            'stats' => [
                'total_penyedia' => $totalPenyedia,
                'terhubung_kontrak' => $terhubungKontrak,
                'total_legalitas' => $totalLegalitas,
                'rekening_lengkap' => $rekeningLengkap,
            ],
        ], 'app');
    }

    public function detail(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $model = new PengadaanRekananModel($pdo);
        $rekanan = $model->find($id);
        if ($rekanan === null) {
            $this->flash('error', 'Data penyedia tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_penyedia'));
        }

        $settings = (new AppSettingModel($pdo))->get();
        $dokumenList = $model->listDokumen($id);
        $canDelete = AuthHelper::hasRole(['administrator']);

        $this->render('pengadaan/penyedia_detail', [
            'pageTitle' => (string) ($rekanan['nama_perusahaan'] ?? 'Detail Penyedia') . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => (string) ($rekanan['nama_perusahaan'] ?? 'Detail Penyedia'),
            'breadcrumb' => 'Pengadaan / Penyedia / Detail',
            'settings' => $settings,
            'rekanan' => $rekanan,
            'dokumenList' => $dokumenList,
            'canDelete' => $canDelete,
            'jenisOptions' => PengadaanRekananModel::JENIS_DOKUMEN_OPTIONS,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $isAjax = (string) ($_POST['ajax'] ?? '') === '1'
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

        try {
            $payload = $this->extractVendorPost($_POST);
            $newId = (new PengadaanRekananModel(Database::pdo()))->create($payload);
            if ($isAjax) {
                $this->json([
                    'ok' => true,
                    'id_rekanan' => $newId,
                    'nama_perusahaan' => (string) ($payload['nama_perusahaan'] ?? ''),
                    'message' => 'Data penyedia berhasil ditambahkan.',
                ]);
                return;
            }
            $this->flash('success', 'Data penyedia berhasil ditambahkan.', 'Berhasil');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_penyedia_detail&id=' . $newId));
        } catch (InvalidArgumentException | RuntimeException $e) {
            if ($isAjax) {
                $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
                return;
            }
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanPenyediaController::store error: ' . $e->getMessage());
            if ($isAjax) {
                $this->json(['ok' => false, 'message' => 'Terjadi kesalahan saat menyimpan data penyedia.'], 500);
                return;
            }
            $this->flash('error', 'Terjadi kesalahan saat menyimpan data penyedia.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_penyedia'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_rekanan']) ? (int) $_POST['id_rekanan'] : 0;
        $returnToDetail = ((string) ($_POST['return_to'] ?? '') === 'detail') && $id > 0;
        $target = $returnToDetail ? '?page=pengadaan_penyedia_detail&id=' . $id : '?page=pengadaan_penyedia';

        try {
            $model = new PengadaanRekananModel(Database::pdo());
            if ($id <= 0 || !$model->update($id, $this->extractVendorPost($_POST))) {
                $this->flash('error', 'Data penyedia tidak ditemukan.', 'Tidak Ditemukan');
            } else {
                $this->flash('success', 'Data penyedia berhasil diperbarui.', 'Tersimpan');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanPenyediaController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui data penyedia.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_rekanan']) ? (int) $_POST['id_rekanan'] : 0;

        try {
            $model = new PengadaanRekananModel(Database::pdo());
            if ($id <= 0 || !$model->delete($id)) {
                $this->flash('error', 'Data penyedia tidak ditemukan.', 'Tidak Ditemukan');
            } else {
                $this->flash('success', 'Data penyedia beserta berkas legalitasnya berhasil dihapus.', 'Terhapus');
            }
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('PengadaanPenyediaController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus data penyedia.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_penyedia'));
    }

    public function storeDokumen(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idRekanan = isset($_POST['id_rekanan']) ? (int) $_POST['id_rekanan'] : 0;
        $target = $idRekanan > 0 ? '?page=pengadaan_penyedia_detail&id=' . $idRekanan : '?page=pengadaan_penyedia';
        $storedFile = null;

        try {
            $model = new PengadaanRekananModel(Database::pdo());
            if ($idRekanan <= 0 || $model->find($idRekanan) === null) {
                throw new InvalidArgumentException('Data penyedia tidak ditemukan.');
            }

            if (isset($_FILES['file_pdf']) && is_array($_FILES['file_pdf'])) {
                if (is_array($_FILES['file_pdf']['error'] ?? null) || is_array($_FILES['file_pdf']['name'] ?? null) || is_array($_FILES['file_pdf']['tmp_name'] ?? null)) {
                    throw new InvalidArgumentException('Format unggahan berkas PDF tidak valid.');
                }
                $err = (int) ($_FILES['file_pdf']['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($err !== UPLOAD_ERR_NO_FILE) {
                    $storedFile = $this->handlePdfUpload($_FILES['file_pdf']);
                }
            }

            $model->addDokumen($idRekanan, $this->extractDokumenPost($_POST), $storedFile);
            $this->flash('success', 'Berkas legalitas penyedia berhasil disimpan.', 'Berhasil');
        } catch (InvalidArgumentException | RuntimeException $e) {
            if ($storedFile !== null) {
                UploadHelper::deleteSafe(PengadaanRekananModel::uploadDir(), $storedFile);
            }
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            if ($storedFile !== null) {
                UploadHelper::deleteSafe(PengadaanRekananModel::uploadDir(), $storedFile);
            }
            error_log('PengadaanPenyediaController::storeDokumen error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan berkas legalitas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function updateDokumen(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idArsipRek = isset($_POST['id_arsip_rek']) ? (int) $_POST['id_arsip_rek'] : 0;
        $idRekananPost = isset($_POST['id_rekanan']) ? (int) $_POST['id_rekanan'] : 0;
        $target = $idRekananPost > 0 ? '?page=pengadaan_penyedia_detail&id=' . $idRekananPost : '?page=pengadaan_penyedia';
        $storedFile = null;

        try {
            $model = new PengadaanRekananModel(Database::pdo());
            $existing = $model->findDokumen($idArsipRek);
            if ($existing === null) {
                throw new InvalidArgumentException('Berkas legalitas tidak ditemukan.');
            }
            $ownerId = (int) $existing['id_rekanan'];
            if ($idRekananPost > 0 && $idRekananPost !== $ownerId) {
                throw new InvalidArgumentException('Berkas legalitas tidak sesuai dengan penyedia.');
            }
            $target = '?page=pengadaan_penyedia_detail&id=' . $ownerId;

            if (isset($_FILES['file_pdf']) && is_array($_FILES['file_pdf'])) {
                if (is_array($_FILES['file_pdf']['error'] ?? null) || is_array($_FILES['file_pdf']['name'] ?? null) || is_array($_FILES['file_pdf']['tmp_name'] ?? null)) {
                    throw new InvalidArgumentException('Format unggahan berkas PDF tidak valid.');
                }
                $err = (int) ($_FILES['file_pdf']['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($err !== UPLOAD_ERR_NO_FILE) {
                    $storedFile = $this->handlePdfUpload($_FILES['file_pdf']);
                }
            }

            if (!$model->updateDokumen($idArsipRek, $this->extractDokumenPost($_POST), $storedFile)) {
                if ($storedFile !== null) {
                    UploadHelper::deleteSafe(PengadaanRekananModel::uploadDir(), $storedFile);
                    $storedFile = null;
                }
                $this->flash('error', 'Berkas legalitas tidak ditemukan.', 'Tidak Ditemukan');
            } else {
                $this->flash('success', 'Berkas legalitas penyedia berhasil diperbarui.', 'Tersimpan');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            if ($storedFile !== null) {
                UploadHelper::deleteSafe(PengadaanRekananModel::uploadDir(), $storedFile);
            }
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            if ($storedFile !== null) {
                UploadHelper::deleteSafe(PengadaanRekananModel::uploadDir(), $storedFile);
            }
            error_log('PengadaanPenyediaController::updateDokumen error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui berkas legalitas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function deleteDokumen(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $idArsipRek = isset($_POST['id_arsip_rek']) ? (int) $_POST['id_arsip_rek'] : 0;
        $idRekananPost = isset($_POST['id_rekanan']) ? (int) $_POST['id_rekanan'] : 0;
        $target = $idRekananPost > 0 ? '?page=pengadaan_penyedia_detail&id=' . $idRekananPost : '?page=pengadaan_penyedia';

        try {
            $model = new PengadaanRekananModel(Database::pdo());
            $existing = $model->findDokumen($idArsipRek);
            if ($existing === null) {
                $this->flash('error', 'Berkas legalitas tidak ditemukan.', 'Tidak Ditemukan');
            } elseif ($idRekananPost > 0 && $idRekananPost !== (int) $existing['id_rekanan']) {
                $this->flash('error', 'Berkas legalitas tidak sesuai dengan penyedia.', 'Validasi Gagal');
            } else {
                $target = '?page=pengadaan_penyedia_detail&id=' . (int) $existing['id_rekanan'];
                $model->deleteDokumen($idArsipRek);
                $this->flash('success', 'Berkas legalitas penyedia berhasil dihapus.', 'Terhapus');
            }
        } catch (Throwable $e) {
            error_log('PengadaanPenyediaController::deleteDokumen error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus berkas legalitas.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private function extractVendorPost(array $post): array
    {
        return [
            'nama_perusahaan' => (string) ($post['nama_perusahaan'] ?? ''),
            'nama_direktur' => (string) ($post['nama_direktur'] ?? ''),
            'npwp' => (string) ($post['npwp'] ?? ''),
            'kualifikasi_usaha' => (string) ($post['kualifikasi_usaha'] ?? 'kecil'),
            'pemilik_manfaat' => (string) ($post['pemilik_manfaat'] ?? ''),
            'alamat' => (string) ($post['alamat'] ?? ''),
            'email' => (string) ($post['email'] ?? ''),
            'no_hp' => (string) ($post['no_hp'] ?? ''),
            'nama_bank' => (string) ($post['nama_bank'] ?? ''),
            'no_rekening' => (string) ($post['no_rekening'] ?? ''),
            'atas_nama_rekening' => (string) ($post['atas_nama_rekening'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, string>
     */
    private function extractDokumenPost(array $post): array
    {
        $jenisRaw = trim((string) ($post['jenis_dokumen'] ?? ''));
        $jenis = ($jenisRaw === '__custom__')
            ? trim((string) ($post['jenis_dokumen_custom'] ?? ''))
            : $jenisRaw;

        return [
            'jenis_dokumen' => $jenis,
            'nomor_dokumen' => (string) ($post['nomor_dokumen'] ?? ''),
            'tanggal_dokumen' => (string) ($post['tanggal_dokumen'] ?? ''),
        ];
    }

    /**
     * Validate PDF extension, size, %PDF magic bytes, and MIME, then store via UploadHelper::store().
     *
     * @param array<string, mixed> $file
     */
    private function handlePdfUpload(array $file): string
    {
        if (is_array($file['error'] ?? null) || is_array($file['name'] ?? null) || is_array($file['tmp_name'] ?? null)) {
            throw new InvalidArgumentException('Format unggahan berkas PDF tidak valid.');
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(UploadHelper::uploadErrorMessage($error));
        }

        PengadaanRekananModel::assertValidPdfFile(
            (string) ($file['name'] ?? ''),
            (string) ($file['tmp_name'] ?? ''),
            PengadaanRekananModel::MAX_PDF_BYTES
        );

        return UploadHelper::store(
            $file,
            PengadaanRekananModel::UPLOAD_SUBDIR,
            ['pdf'],
            PengadaanRekananModel::ALLOWED_PDF_MIMES,
            PengadaanRekananModel::MAX_PDF_BYTES,
            ['pdf' => PengadaanRekananModel::ALLOWED_PDF_MIMES]
        );
    }
}
