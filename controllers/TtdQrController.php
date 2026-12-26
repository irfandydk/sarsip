<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('QrSignService')) {
    require_once $sarsipRoot . '/services/QrSignService.php';
}
if (!class_exists('DocumentModel')) {
    require_once $sarsipRoot . '/models/DocumentModel.php';
}
if (!class_exists('DocSignerModel')) {
    require_once $sarsipRoot . '/models/DocSignerModel.php';
}
if (!class_exists('PejabatModel')) {
    require_once $sarsipRoot . '/models/PejabatModel.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}

final class TtdQrController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();

        // Fetch full queue including d.file_hash for validation links
        $queueStmt = $pdo->query(
            "SELECT ds.id_sign, ds.id_doc, ds.id_pejabat, ds.status, ds.qr_token,
                    ds.posisi_x, ds.posisi_y, ds.halaman, ds.signed_at,
                    d.nomor_surat, d.judul, d.kategori, d.tgl_surat, d.file_path,
                    d.file_hash, d.signed_file_hash,
                    COALESCE(NULLIF(pg.nama_lengkap, ''), p.nama_lengkap) AS nama_pejabat,
                    COALESCE(NULLIF(pg.nip, ''), p.nip) AS nip_pejabat,
                    COALESCE(NULLIF(pg.jabatan, ''), p.jabatan) AS jabatan_pejabat
             FROM doc_signers ds
             INNER JOIN documents d ON d.id_doc = ds.id_doc
             LEFT JOIN pejabat p ON p.id_pejabat = ds.id_pejabat
             LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
             ORDER BY CASE WHEN ds.status = 'pending' THEN 0 ELSE 1 END, d.created_at DESC, ds.id_sign DESC"
        );
        $queue = $queueStmt ? $queueStmt->fetchAll() : [];

        $docs = (new DocumentModel($pdo))->listByFilter(['order' => 'desc']);
        $pejabatList = (new PejabatModel($pdo))->all(true);

        $categories = [];
        $pendingCount = 0;
        $signedCount = 0;
        foreach ($queue as $row) {
            $kat = trim((string) ($row['kategori'] ?? ''));
            if ($kat !== '') {
                $categories[$kat] = $kat;
            }
            if ((string) ($row['status'] ?? '') === 'signed') {
                $signedCount++;
            } else {
                $pendingCount++;
            }
        }
        ksort($categories);

        $this->render('arsip/tanda_tangan', [
            'pageTitle' => 'Tanda Tangan QR — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Tanda Tangan QR Digital',
            'breadcrumb' => 'Arsip & Persuratan / Tanda Tangan QR',
            'settings' => $settings,
            'queue' => $queue,
            'docs' => $docs,
            'pejabatList' => $pejabatList,
            'categories' => $categories,
            'pendingCount' => $pendingCount,
            'signedCount' => $signedCount,
        ], 'app');
    }

    public function form(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $idDoc = (int) ($_GET['id'] ?? 0);
        if ($idDoc <= 0) {
            $this->flash('warning', 'Pilih dokumen yang akan ditandatangani terlebih dahulu.', 'Dokumen Diperlukan');
            $this->redirect(AppUrlHelper::url('?page=tanda_tangan'));
        }

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $doc = (new DocumentModel($pdo))->find($idDoc);

        if ($doc === null) {
            $this->flash('error', 'Dokumen tidak ditemukan di database.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=tanda_tangan'));
        }

        $pejabatList = (new PejabatModel($pdo))->all(true);
        $docSigners = (new DocSignerModel($pdo))->listByDoc($idDoc);

        $signedPejabatIds = [];
        foreach ($docSigners as $ds) {
            if ((string) ($ds['status'] ?? '') === 'signed') {
                $signedPejabatIds[(int) ($ds['id_pejabat'] ?? 0)] = true;
            }
        }

        $signerId = (int) ($_GET['ttd_as'] ?? 0);
        $activeSigner = null;

        if ($signerId > 0) {
            if (isset($signedPejabatIds[$signerId])) {
                $this->flash(
                    'warning',
                    'Pejabat yang dipilih sudah menandatangani dokumen ini. Silakan pilih pejabat lain.',
                    'Sudah Ditandatangani'
                );
                $signerId = 0;
            } else {
                foreach ($pejabatList as $pj) {
                    if ((int) ($pj['id_pejabat'] ?? 0) === $signerId) {
                        $activeSigner = $pj;
                        break;
                    }
                }
                if ($activeSigner === null) {
                    $this->flash('warning', 'Pejabat penandatangan tidak aktif atau tidak ditemukan.');
                    $signerId = 0;
                }
            }
        }

        if ($signerId === 0) {
            foreach ($pejabatList as $pj) {
                $pid = (int) ($pj['id_pejabat'] ?? 0);
                if ($pid > 0 && !isset($signedPejabatIds[$pid])) {
                    $signerId = $pid;
                    $activeSigner = $pj;
                    break;
                }
            }
        }

        $pdfViewUrl = AppUrlHelper::url('?action=file_view&scope=doc&id=' . $idDoc . '&variant=inline&t=' . time());

        $this->render('arsip/form_ttd', [
            'pageTitle' => 'Penempatan QR Code — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Penempatan Tanda Tangan QR',
            'breadcrumb' => 'Arsip & Persuratan / Tanda Tangan QR / Penempatan QR',
            'settings' => $settings,
            'doc' => $doc,
            'pejabatList' => $pejabatList,
            'signedPejabatIds' => $signedPejabatIds,
            'signerId' => $signerId,
            'activeSigner' => $activeSigner,
            'pdfViewUrl' => $pdfViewUrl,
            'extraScripts' => ['js/pdf.min.js'],
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idDoc = (int) ($_POST['id_doc'] ?? 0);
        $signerId = (int) ($_POST['signer_id'] ?? 0);
        $qrListRaw = (string) ($_POST['qr_list'] ?? '');

        $fallbackUrl = $idDoc > 0
            ? AppUrlHelper::url('?page=form_ttd&id=' . $idDoc . ($signerId > 0 ? '&ttd_as=' . $signerId : ''))
            : AppUrlHelper::url('?page=tanda_tangan');

        try {
            $decoded = json_decode($qrListRaw, true);
            if (!is_array($decoded) || $decoded === []) {
                throw new InvalidArgumentException('Data posisi QR kosong. Letakkan minimal satu QR pada dokumen.');
            }

            $service = new QrSignService(Database::pdo());
            $service->stamp($idDoc, $signerId, $decoded);

            $this->flash(
                'success',
                'Tanda tangan QR berhasil dibubuhkan dan hash dokumen telah diperbarui.',
                'Berhasil Ditandatangani'
            );
            $this->redirect(AppUrlHelper::url('?page=tanda_tangan'));
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
            $this->redirect($fallbackUrl);
        } catch (Throwable $e) {
            error_log('[TtdQrController::store] ' . $e->getMessage());
            $this->flash(
                'error',
                'Terjadi kesalahan saat membubuhkan tanda tangan QR pada dokumen PDF. Pastikan berkas tidak rusak atau diproteksi.',
                'Gagal Memproses TTD'
            );
            $this->redirect($fallbackUrl);
        }
    }

    /**
     * Public QR validation endpoint: index.php?page=validasi_qr&hash=...
     * Must remain accessible without login and compatible with previously printed QR codes.
     */
    public function validasi(): void
    {
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $hash = trim((string) ($_GET['hash'] ?? ''));

        $validation = (new QrSignService($pdo))->findValidationData($hash);

        if ($validation === null) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            $this->render('auth/validasi_qr', [
                'pageTitle' => 'Verifikasi Dokumen Tidak Valid — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
                'settings' => $settings,
                'isValid' => false,
                'doc' => null,
                'signers' => [],
                'hash' => '',
                'previewUrl' => '',
                'downloadUrl' => '',
            ], 'auth');
            return;
        }

        $safeHash = $validation['hash'];
        $previewUrl = AppUrlHelper::url('?action=file_view&scope=doc&hash=' . rawurlencode($safeHash));
        $downloadUrl = AppUrlHelper::url('?action=file_view&scope=doc&hash=' . rawurlencode($safeHash) . '&variant=download');

        $this->render('auth/validasi_qr', [
            'pageTitle' => 'Validasi Dokumen — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'settings' => $settings,
            'isValid' => true,
            'doc' => $validation['doc'],
            'signers' => $validation['signers'],
            'hash' => $safeHash,
            'previewUrl' => $previewUrl,
            'downloadUrl' => $downloadUrl,
        ], 'auth');
    }
}
