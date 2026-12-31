<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/helpers/UploadHelper.php',
    '/helpers/PengadaanTextRuns.php',
    '/models/PenomoranModel.php',
    '/models/PengadaanDokumenModel.php',
    '/services/PengadaanKategoriService.php',
    '/services/PengadaanPenomoranService.php',
    '/services/PengadaanZipService.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class PengadaanArsipController extends Controller
{
    public function provision(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $kode = strtoupper(trim((string) ($_POST['kode_dokumen'] ?? '')));
        $mode = strtolower(trim((string) ($_POST['nomor_mode'] ?? 'auto')));
        $customNomor = trim(PengadaanTextRuns::stripInvisible((string) ($_POST['custom_nomor'] ?? $_POST['nomor_dokumen'] ?? '')));
        $existingPenId = isset($_POST['existing_penomoran_id']) ? (int) $_POST['existing_penomoran_id'] : 0;
        $tglDok = trim((string) ($_POST['tanggal_dokumen'] ?? ''));

        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0 || $kode === '') {
                throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
            }
            if (!in_array($mode, ['auto', 'existing', 'manual'], true)) {
                throw new InvalidArgumentException('Mode penomoran tidak valid.');
            }

            $existing = (new PengadaanDokumenModel(Database::pdo()))->findByKode($idKontrak, $kode);
            if ($existing !== null && trim((string) ($existing['file_pdf'] ?? '')) !== '') {
                throw new InvalidArgumentException("Dokumen {$kode} sudah memiliki PDF sah sehingga nomor dan tanggal terkunci.");
            }

            if ($mode === 'existing') {
                if ($existingPenId <= 0) {
                    throw new InvalidArgumentException('Silakan pilih nomor surat eksisting dari buku penomoran terlebih dahulu.');
                }
                $argNomor = null;
                $argPenId = $existingPenId;
            } elseif ($mode === 'manual') {
                if ($customNomor === '') {
                    throw new InvalidArgumentException('Nomor dokumen manual wajib diisi.');
                }
                $argNomor = $customNomor;
                $argPenId = null;
            } else {
                $argNomor = null;
                $argPenId = null;
            }

            $res = PengadaanPenomoranService::provisionDocument(
                $idKontrak,
                $kode,
                $argNomor,
                $tglDok !== '' ? $tglDok : null,
                $argPenId,
                AuthHelper::id()
            );

            if (!($res['status'] ?? false)) {
                throw new RuntimeException((string) ($res['message'] ?? 'Gagal mengalokasikan nomor dokumen.'));
            }

            $nomorText = !empty($res['nomor_dokumen']) ? (string) $res['nomor_dokumen'] : '(non-penomoran)';
            $this->flash('success', "Dokumen {$kode} berhasil dialokasikan: {$nomorText}.", 'Nomor Disimpan');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Alokasi');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::provision error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengalokasikan nomor dokumen.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function deleteNomor(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $kode = strtoupper(trim((string) ($_POST['kode_dokumen'] ?? '')));
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0 || $kode === '') {
                throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
            }
            $this->assertDeletedContractAdminOnly($idKontrak);
            $res = PengadaanPenomoranService::deleteDocumentNumber($idKontrak, $kode, AuthHelper::id());
            if (!($res['status'] ?? false)) {
                throw new RuntimeException((string) ($res['message'] ?? "Gagal menghapus nomor dokumen {$kode}."));
            }
            $pesan = "Nomor dokumen {$kode} berhasil dihapus.";
            if (!empty($res['released_penomoran'])) {
                $pesan .= ' Nomor surat terkait dikembalikan ke status Belum Dipakai.';
            }
            $this->flash('success', $pesan, 'Nomor Dihapus');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Hapus Nomor');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::deleteNomor error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus nomor dokumen.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function bulkDeleteNomor(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $rawKodes = $_POST['kode_dokumen'] ?? [];
        $kodes = is_array($rawKodes) ? array_values(array_map(static fn ($v): string => strtoupper(trim((string) $v)), $rawKodes)) : [];
        $kodes = array_values(array_unique(array_filter($kodes, static fn (string $v): bool => $v !== '')));
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0) {
                throw new InvalidArgumentException('ID kontrak tidak valid.');
            }
            if ($kodes === []) {
                throw new InvalidArgumentException('Pilih minimal satu nomor dokumen yang akan dihapus.');
            }
            $this->assertDeletedContractAdminOnly($idKontrak);
            $res = PengadaanPenomoranService::bulkDeleteDocumentNumbers($idKontrak, $kodes, AuthHelper::id());
            $deletedCount = (int) ($res['total_deleted'] ?? 0);
            $skipped = is_array($res['skipped'] ?? null) ? $res['skipped'] : [];
            if ($deletedCount > 0) {
                $pesan = "{$deletedCount} nomor dokumen berhasil dihapus.";
                if ($skipped !== []) {
                    $detail = [];
                    foreach ($skipped as $kode => $alasan) {
                        $detail[] = $kode . ': ' . $alasan;
                    }
                    $pesan .= ' Dilewati — ' . implode('; ', array_slice($detail, 0, 5));
                }
                $this->flash('success', $pesan, 'Nomor Dihapus');
            } else {
                $detail = [];
                foreach ($skipped as $kode => $alasan) {
                    $detail[] = $kode . ': ' . $alasan;
                }
                $msg = $detail !== [] ? implode('; ', array_slice($detail, 0, 5)) : 'Tidak ada nomor yang dapat dihapus.';
                throw new RuntimeException($msg);
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Hapus Nomor');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::bulkDeleteNomor error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus nomor dokumen massal.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    /**
     * Kontrak yang sudah dibatalkan hanya boleh diubah datanya oleh Administrator.
     */
    private function assertDeletedContractAdminOnly(int $idKontrak): void
    {
        $stmt = Database::pdo()->prepare('SELECT deleted_at FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
        $stmt->execute([$idKontrak]);
        $deletedAt = $stmt->fetchColumn();
        if ($deletedAt !== false && $deletedAt !== null && AuthHelper::role() !== 'administrator') {
            throw new RuntimeException('Paket kontrak sudah dibatalkan; hanya Administrator yang dapat menghapus nomornya.');
        }
    }

    public function provisionAll(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0) {
                throw new InvalidArgumentException('ID kontrak tidak valid.');
            }
            $res = PengadaanPenomoranService::autoProvisionAll($idKontrak, AuthHelper::id(), false);
            if (!($res['status'] ?? false)) {
                throw new RuntimeException((string) ($res['message'] ?? 'Gagal mengalokasikan nomor dokumen pokok.'));
            }
            $count = (int) ($res['total_allocated'] ?? 0);
            if ($count > 0) {
                $this->flash('success', "{$count} nomor dokumen pokok berhasil dialokasikan secara atomik.", 'Berhasil');
            } else {
                $this->flash('info', 'Seluruh dokumen pokok sudah memiliki nomor atau terkunci PDF sah.', 'Tidak Ada Perubahan');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Alokasi');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::provisionAll error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengalokasikan seluruh nomor pokok.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function provisionTermin(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $terminKe = isset($_POST['termin_ke']) ? (int) $_POST['termin_ke'] : 0;
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0 || $terminKe < 1) {
                throw new InvalidArgumentException('ID kontrak atau urutan termin tidak valid.');
            }
            $res = PengadaanPenomoranService::provisionTerminStage($idKontrak, $terminKe, AuthHelper::id(), false);
            if (!($res['status'] ?? false)) {
                throw new RuntimeException((string) ($res['message'] ?? 'Gagal mengalokasikan nomor dokumen termin.'));
            }
            $count = (int) ($res['total_allocated'] ?? 0);
            $label = (string) ($res['label_termin'] ?? "Termin {$terminKe}");
            if ($count > 0) {
                $this->flash('success', "{$count} nomor dokumen {$label} berhasil dialokasikan.", 'Berhasil');
            } else {
                $this->flash('info', "Seluruh dokumen {$label} sudah bernomor atau terkunci PDF sah.", 'Tidak Ada Perubahan');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Alokasi');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::provisionTermin error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengalokasikan nomor dokumen termin.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function uploadPdf(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $kode = strtoupper(trim((string) ($_POST['kode_dokumen'] ?? '')));
        $alasan = trim(PengadaanTextRuns::stripInvisible((string) ($_POST['alasan'] ?? '')));
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';
        $storedFile = null;

        try {
            if ($idKontrak <= 0 || $kode === '') {
                throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
            }
            if (!isset($_FILES['file_pdf']) || !is_array($_FILES['file_pdf'])) {
                throw new InvalidArgumentException('Pilih berkas PDF sah terlebih dahulu.');
            }
            $file = $_FILES['file_pdf'];
            if (is_array($file['error'] ?? null) || is_array($file['name'] ?? null) || is_array($file['tmp_name'] ?? null)) {
                throw new InvalidArgumentException('Format unggahan berkas PDF tidak valid.');
            }
            $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_OK) {
                throw new RuntimeException(UploadHelper::uploadErrorMessage($err));
            }

            PengadaanDokumenModel::assertValidPdfFile(
                (string) ($file['name'] ?? ''),
                (string) ($file['tmp_name'] ?? ''),
                PengadaanDokumenModel::MAX_PDF_BYTES
            );

            $storedFile = UploadHelper::store(
                $file,
                PengadaanDokumenModel::ARSIP_UPLOAD_SUBDIR,
                ['pdf'],
                PengadaanDokumenModel::ALLOWED_PDF_MIMES,
                PengadaanDokumenModel::MAX_PDF_BYTES,
                ['pdf' => PengadaanDokumenModel::ALLOWED_PDF_MIMES]
            );

            (new PengadaanDokumenModel(Database::pdo()))->attachSignedPdf(
                $idKontrak,
                $kode,
                $storedFile,
                AuthHelper::id(),
                $alasan !== '' ? $alasan : null
            );

            $this->flash('success', "PDF sah dokumen {$kode} berhasil diunggah dan penyuntingan Canvas dikunci.", 'Arsip Tersimpan');
        } catch (InvalidArgumentException | RuntimeException $e) {
            if ($storedFile !== null) {
                UploadHelper::deleteSafe(PengadaanDokumenModel::uploadDir(), $storedFile);
            }
            $this->flash('error', $e->getMessage(), 'Unggah PDF Gagal');
        } catch (Throwable $e) {
            if ($storedFile !== null) {
                UploadHelper::deleteSafe(PengadaanDokumenModel::uploadDir(), $storedFile);
            }
            error_log('PengadaanArsipController::uploadPdf error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan berkas PDF sah.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    /**
     * Upload massal beberapa PDF sah sekaligus (K4 workflow batch upload).
     */
    public function batchUploadPdf(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $alasan = trim(PengadaanTextRuns::stripInvisible((string) ($_POST['alasan'] ?? '')));
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0) {
                throw new InvalidArgumentException('ID kontrak tidak valid.');
            }
            $files = $_FILES['pdf_files'] ?? null;
            if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
                throw new InvalidArgumentException('Pilih minimal satu berkas PDF untuk diunggah.');
            }
            $rawCodes = $_POST['kode_dokumen'] ?? [];
            $codes = is_array($rawCodes) ? array_values($rawCodes) : [];
            $model = new PengadaanDokumenModel(Database::pdo());
            $okCount = 0;
            $errors = [];
            $total = count($files['name']);
            for ($i = 0; $i < $total; $i++) {
                $err = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                if ($err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $origName = (string) ($files['name'][$i] ?? '');
                $tmpName = (string) ($files['tmp_name'][$i] ?? '');
                $code = strtoupper(trim((string) ($codes[$i] ?? '')));
                $stored = null;
                try {
                    if ($err !== UPLOAD_ERR_OK) {
                        throw new RuntimeException(UploadHelper::uploadErrorMessage($err));
                    }
                    if ($code === '') {
                        $code = strtoupper(trim((string) preg_replace('/\.[^.]+$/', '', $origName)));
                    }
                    PengadaanDokumenModel::assertValidPdfFile($origName, $tmpName, PengadaanDokumenModel::MAX_PDF_BYTES);
                    $fileArr = [
                        'name' => $origName,
                        'type' => (string) ($files['type'][$i] ?? ''),
                        'tmp_name' => $tmpName,
                        'error' => $err,
                        'size' => (int) ($files['size'][$i] ?? 0),
                    ];
                    $stored = UploadHelper::store(
                        $fileArr,
                        PengadaanDokumenModel::ARSIP_UPLOAD_SUBDIR,
                        ['pdf'],
                        PengadaanDokumenModel::ALLOWED_PDF_MIMES,
                        PengadaanDokumenModel::MAX_PDF_BYTES,
                        ['pdf' => PengadaanDokumenModel::ALLOWED_PDF_MIMES]
                    );
                    $model->attachSignedPdf($idKontrak, $code, $stored, AuthHelper::id(), $alasan !== '' ? $alasan : 'Upload massal PDF sah');
                    $okCount++;
                } catch (Throwable $e) {
                    if (is_string($stored) && $stored !== '') {
                        UploadHelper::deleteSafe(PengadaanDokumenModel::uploadDir(), $stored);
                    }
                    $errors[] = ($origName !== '' ? $origName : ('berkas #' . ($i + 1))) . ': ' . $e->getMessage();
                }
            }
            if ($okCount > 0) {
                $msg = "{$okCount} berkas PDF sah berhasil diunggah.";
                if ($errors !== []) {
                    $msg .= ' ' . count($errors) . ' gagal: ' . implode(' | ', array_slice($errors, 0, 5));
                }
                $this->flash('success', $msg, 'Upload Massal Selesai');
            } else {
                $this->flash('error', 'Tidak ada berkas yang berhasil diunggah.' . ($errors !== [] ? ' ' . implode(' | ', array_slice($errors, 0, 5)) : ''), 'Upload Massal Gagal');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Upload Massal Gagal');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::batchUploadPdf error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memproses upload massal.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function deletePdf(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $kode = strtoupper(trim((string) ($_POST['kode_dokumen'] ?? '')));
        $alasan = trim(PengadaanTextRuns::stripInvisible((string) ($_POST['alasan'] ?? '')));
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        try {
            if ($idKontrak <= 0 || $kode === '') {
                throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
            }
            (new PengadaanDokumenModel(Database::pdo()))->removeSignedPdf(
                $idKontrak,
                $kode,
                AuthHelper::id(),
                $alasan !== '' ? $alasan : null
            );
            $this->flash('success', "PDF sah dokumen {$kode} dilepas dari arsip aktif. Versi lama tetap tercatat pada Riwayat Arsip.", 'PDF Dilepas');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Menghapus PDF');
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::deletePdf error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat melepas PDF sah.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url($target));
    }

    public function bulkZip(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $idKontrak = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $mode = strtolower(trim((string) ($_POST['mode'] ?? 'docx')));
        $rawKodes = $_POST['kode_dokumen'] ?? [];
        $target = $idKontrak > 0 ? '?page=pengadaan_kontrak_detail&id=' . $idKontrak : '?page=pengadaan_kontrak';

        $zipPath = '';
        try {
            if ($idKontrak <= 0) {
                throw new InvalidArgumentException('ID kontrak tidak valid.');
            }
            if (!in_array($mode, ['docx', 'arsip'], true)) {
                throw new InvalidArgumentException('Mode ekspor ZIP harus "docx" atau "arsip".');
            }

            $pdo = Database::pdo();
            $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($kontrak)) {
                throw new RuntimeException('Paket kontrak tidak ditemukan.');
            }
            $isAdmin = AuthHelper::role() === 'administrator';
            if ($kontrak['deleted_at'] !== null && !$isAdmin) {
                Router::renderError(403, 'Akses Ditolak', 'Paket kontrak ini telah dibatalkan dan tidak dapat diekspor.', false);
                return;
            }

            // K4-I02: kode_dokumen harus array; string skalar ditolak eksplisit.
            if (isset($_POST['kode_dokumen']) && !is_array($_POST['kode_dokumen']) && trim((string) $_POST['kode_dokumen']) !== '') {
                throw new InvalidArgumentException('Format pilihan kode dokumen tidak valid.');
            }
            $requested = [];
            if (is_array($rawKodes)) {
                foreach ($rawKodes as $kd) {
                    $clean = strtoupper(trim((string) $kd));
                    if ($clean !== '' && PengadaanKategoriService::kodeBerlaku($kontrak, $clean)) {
                        $requested[] = $clean;
                    }
                }
                $requested = array_values(array_unique($requested));
                if ($rawKodes !== [] && $requested === []) {
                    throw new InvalidArgumentException('Tidak ada kode dokumen yang valid dipilih.');
                }
            }

            $res = PengadaanZipService::createZip($idKontrak, $requested, $mode, $pdo, $isAdmin);
            $zipPath = (string) ($res['path'] ?? '');
            $count = (int) ($res['count'] ?? 0);

            if ($count <= 0 || $zipPath === '' || !is_file($zipPath)) {
                $msg = $mode === 'arsip'
                    ? 'Belum ada berkas PDF sah yang dapat dikemas ke dalam arsip ZIP.'
                    : 'Tidak ada dokumen yang dapat diekspor ke dalam arsip ZIP.';
                $this->flash('warning', $msg, 'Arsip Kosong');
                $this->redirect(AppUrlHelper::url($target));
            }

            $filename = (string) ($res['filename'] ?? 'PENGADAAN_DOKUMEN.zip');
            $size = (int) filesize($zipPath);

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            if (!headers_sent()) {
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . $size);
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: no-store, no-cache, must-revalidate');
            }

            readfile($zipPath);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Ekspor ZIP');
            $this->redirect(AppUrlHelper::url($target));
        } catch (Throwable $e) {
            error_log('PengadaanArsipController::bulkZip error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyusun arsip ZIP.', 'Gagal');
            $this->redirect(AppUrlHelper::url($target));
        } finally {
            if ($zipPath !== '' && is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }

    public function apiUnusedNumbers(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan'], true);

        $kode = strtoupper(trim((string) ($_GET['kode_dokumen'] ?? '')));
        if ($kode === '') {
            $this->json(['ok' => false, 'message' => 'Parameter kode_dokumen wajib diisi.', 'items' => []], 400);
        }

        $info = PengadaanPenomoranService::resolveDocInfo($kode);
        $baseKode = (string) ($info['base_kode'] ?? '');
        if (!isset(PengadaanPenomoranService::MAPPING[$baseKode])) {
            $this->json(['ok' => false, 'message' => "Kode dokumen '{$kode}' tidak dikenal.", 'items' => []], 400);
        }

        if (empty($info['is_numbered'])) {
            $this->json([
                'ok' => true,
                'kode_dokumen' => $kode,
                'kategori' => '',
                'items' => [],
            ]);
        }

        $kategori = (string) ($info['nama_jenis'] ?? '');
        $rows = (new PenomoranModel(Database::pdo()))->listUnusedByKategori($kategori);

        $items = [];
        foreach ($rows as $row) {
            if ((string) ($row['status_terpakai'] ?? '') !== 'belum') {
                continue;
            }
            if (strcasecmp(trim((string) ($row['kategori'] ?? '')), $kategori) !== 0) {
                continue;
            }
            $items[] = [
                'id_penomoran' => (int) ($row['id_penomoran'] ?? 0),
                'nomor_surat' => (string) ($row['nomor_surat'] ?? ''),
                'tanggal' => (string) ($row['tanggal'] ?? ''),
                'perihal' => (string) ($row['perihal'] ?? ''),
                'kategori' => (string) ($row['kategori'] ?? ''),
                'kode_klasifikasi' => (string) ($row['kode_klasifikasi'] ?? ''),
                'status_terpakai' => (string) ($row['status_terpakai'] ?? ''),
            ];
        }

        $this->json([
            'ok' => true,
            'kode_dokumen' => $kode,
            'kategori' => $kategori,
            'items' => $items,
        ]);
    }
}
