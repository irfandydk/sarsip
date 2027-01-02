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

        $activeYear = YearContextHelper::resolveYear('tahun');
        $queue = (new DocSignerModel($pdo))->listAllQueue($activeYear);
        $signedCountByDoc = [];
        foreach ($queue as $qRow) {
            if ((string) ($qRow['status'] ?? '') === 'signed') {
                $did = (int) ($qRow['id_doc'] ?? 0);
                if ($did > 0) {
                    $signedCountByDoc[$did] = ($signedCountByDoc[$did] ?? 0) + 1;
                }
            }
        }
        foreach ($queue as &$qRow) {
            $did = (int) ($qRow['id_doc'] ?? 0);
            $qRow['doc_signed_count'] = $signedCountByDoc[$did] ?? 0;
        }
        unset($qRow);

        $docFilter = ['order' => 'desc'];
        if ($activeYear > 0) {
            $docFilter['tahun'] = $activeYear;
        }
        $allDocs = (new DocumentModel($pdo))->listByFilter($docFilter);
        $docs = array_values(array_filter(
            $allDocs,
            static fn (array $d): bool => !NumberingHelper::isSuratMasuk((string) ($d['kategori'] ?? ''))
        ));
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
        if (NumberingHelper::isSuratMasuk((string) ($doc['kategori'] ?? ''))) {
            $this->flash('warning', 'Surat Masuk eksternal tidak memerlukan tanda tangan QR internal.', 'Aksi Ditolak');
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

    public function revoke(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idDoc = (int) ($_POST['id_doc'] ?? 0);
        $modeRaw = strtolower(trim((string) ($_POST['mode'] ?? 'pending')));
        $removeSigners = ($modeRaw === 'hapus');
        $returnRaw = trim((string) ($_POST['return_page'] ?? 'tanda_tangan'));
        $returnPage = in_array($returnRaw, ['tanda_tangan', 'edit_dokumen', 'data_dokumen'], true)
            ? $returnRaw
            : 'tanda_tangan';

        $redirectUrl = $returnPage === 'edit_dokumen' && $idDoc > 0
            ? AppUrlHelper::url('?page=edit_dokumen&id=' . $idDoc)
            : AppUrlHelper::url('?page=' . $returnPage);

        try {
            $service = new QrSignService(Database::pdo());
            $service->revoke($idDoc, $removeSigners);

            if ($removeSigners) {
                $this->flash(
                    'success',
                    'Tanda tangan QR beserta antreannya berhasil dihapus. Dokumen kembali menggunakan file PDF asli sebelum QR.',
                    'TTD QR Dihapus'
                );
            } else {
                $this->flash(
                    'success',
                    'Tanda tangan QR berhasil dibatalkan dan dikembalikan ke antrean Pending. Dokumen kembali menggunakan file PDF asli sebelum QR.',
                    'TTD QR Dibatalkan'
                );
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('[TtdQrController::revoke] ' . $e->getMessage());
            $this->flash(
                'error',
                'Gagal membatalkan tanda tangan QR. Pastikan berkas PDF asli masih tersedia di server.',
                'Gagal Memproses Pembatalan'
            );
        }

        $this->redirect($redirectUrl);
    }

    /**
     * Public QR validation endpoint: index.php?page=validasi_qr&hash=...
     * Must remain accessible without login and compatible with previously printed QR codes.
     */
    public function validasi(): void
    {
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sdToken = strtolower(trim((string) ($_GET['sd_token'] ?? '')));

        if ($sdToken !== '') {
            if (preg_match('/^[a-f0-9]{64}$/', $sdToken) === 1) {
                $stmt = $pdo->prepare(
                    "SELECT sd.id_surat_dinas, sd.nomor_surat, sd.tgl_surat, sd.perihal, sd.sifat_surat,
                            sd.ttd_sub_mode, sd.updated_at,
                            pt.nama_dokumen AS template_nama,
                            pj.nama_lengkap AS pejabat_nama, pj.jabatan AS pejabat_jabatan,
                            pj.nip AS pejabat_nip, pj.pangkat_golongan AS pejabat_pangkat
                     FROM surat_dinas sd
                     LEFT JOIN pengadaan_template pt ON pt.id_template = sd.id_template
                     LEFT JOIN pejabat pj ON pj.id_pejabat = sd.id_pejabat_ttd
                     WHERE sd.qr_token = ? AND sd.ttd_mode = 'qr_esar' AND sd.status = 'final'
                     LIMIT 1"
                );
                $stmt->execute([$sdToken]);
                $sd = $stmt->fetch(PDO::FETCH_ASSOC);
                if (is_array($sd)) {
                    $skkaad = trim((string) ($sd['sifat_surat'] ?? 'Biasa')) ?: 'Biasa';
                    $isClassified = in_array(strtolower($skkaad), ['rahasia', 'sangat rahasia'], true);
                    $this->render('auth/validasi_qr', [
                        'pageTitle' => 'Validasi Surat Dinas — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
                        'settings' => $settings,
                        'isValid' => true,
                        'isPrivate' => false,
                        'isRevoked' => false,
                        'doc' => [
                            'judul' => (string) ($sd['perihal'] ?? 'Surat Dinas'),
                            'nomor_surat' => (string) ($sd['nomor_surat'] ?? '-'),
                            'tgl_surat' => (string) ($sd['tgl_surat'] ?? ''),
                            'kategori' => (string) ($sd['template_nama'] ?? 'Surat Dinas'),
                            'skkaad' => $skkaad,
                        ],
                        'signers' => [
                            [
                                'nama_lengkap' => (string) ($sd['pejabat_nama'] ?? ($settings['nama_pimpinan'] ?? '-')),
                                'jabatan' => (string) ($sd['pejabat_jabatan'] ?? ($settings['jabatan_pimpinan'] ?? '-')),
                                'nip' => (string) ($sd['pejabat_nip'] ?? ($settings['nip_pimpinan'] ?? '')),
                                'signed_at' => (string) ($sd['updated_at'] ?? ''),
                            ],
                        ],
                        'hash' => $sdToken,
                        'previewUrl' => '',
                        'downloadUrl' => '',
                        'isClassified' => $isClassified,
                    ], 'auth');
                    return;
                }
            }
            if (!headers_sent()) {
                http_response_code(404);
            }
            $this->render('auth/validasi_qr', [
                'pageTitle' => 'Verifikasi Surat Dinas Tidak Valid — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
                'settings' => $settings,
                'isValid' => false,
                'doc' => null,
                'signers' => [],
                'hash' => '',
                'previewUrl' => '',
                'downloadUrl' => '',
                'isClassified' => false,
                'isPrivate' => false,
                'isRevoked' => false,
            ], 'auth');
            return;
        }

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
                'isClassified' => false,
                'isPrivate' => false,
                'isRevoked' => false,
            ], 'auth');
            return;
        }

        $doc = $validation['doc'];
        $skkaadRaw = '';
        if (array_key_exists('skkaad', $doc)) {
            $skkaadRaw = trim((string) ($doc['skkaad'] ?? ''));
        } elseif (!empty($doc['id_doc'])) {
            $skStmt = $pdo->prepare('SELECT skkaad FROM documents WHERE id_doc = ? LIMIT 1');
            $skStmt->execute([(int) $doc['id_doc']]);
            $skkaadRaw = trim((string) ($skStmt->fetchColumn() ?: ''));
        }
        $skkaad = $skkaadRaw !== '' ? $skkaadRaw : 'Biasa';
        $doc['skkaad'] = $skkaad;
        $isClassified = in_array(strtolower($skkaad), ['rahasia', 'sangat rahasia'], true);

        // Visibilitas private (non-rahasia) tidak boleh diverifikasi lewat QR publik.
        // Dokumen rahasia tetap boleh menampilkan halaman verifikasi tersamar tanpa akses berkas.
        $docVisibility = strtolower(trim((string) ($doc['visibility'] ?? 'public')));
        if ($docVisibility !== 'public' && !$isClassified) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            $this->render('auth/validasi_qr', [
                'pageTitle' => 'Verifikasi Dokumen Terbatas — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
                'settings' => $settings,
                'isValid' => false,
                'isPrivate' => true,
                'isRevoked' => false,
                'doc' => null,
                'signers' => [],
                'hash' => '',
                'previewUrl' => '',
                'downloadUrl' => '',
                'isClassified' => false,
            ], 'auth');
            return;
        }

        // QR yang telah dibatalkan / belum memiliki TTD QR aktif tidak boleh terbaca valid.
        if (empty($validation['has_active_qr'])) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            $this->render('auth/validasi_qr', [
                'pageTitle' => 'Tanda Tangan QR Dibatalkan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
                'settings' => $settings,
                'isValid' => false,
                'isPrivate' => false,
                'isRevoked' => true,
                'doc' => null,
                'signers' => [],
                'hash' => '',
                'previewUrl' => '',
                'downloadUrl' => '',
                'isClassified' => false,
            ], 'auth');
            return;
        }

        $safeHash = $validation['hash'];
        $previewUrl = $isClassified ? '' : AppUrlHelper::url('?action=file_view&scope=doc&hash=' . rawurlencode($safeHash));
        $downloadUrl = $isClassified ? '' : AppUrlHelper::url('?action=file_view&scope=doc&hash=' . rawurlencode($safeHash) . '&variant=download');

        $this->render('auth/validasi_qr', [
            'pageTitle' => 'Validasi Dokumen — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'settings' => $settings,
            'isValid' => true,
            'isPrivate' => false,
            'isRevoked' => false,
            'doc' => $doc,
            'signers' => $validation['signers'],
            'hash' => $safeHash,
            'previewUrl' => $previewUrl,
            'downloadUrl' => $downloadUrl,
            'isClassified' => $isClassified,
        ], 'auth');
    }
}
