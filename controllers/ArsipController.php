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
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
}
if (!class_exists('MasterJraModel')) {
    require_once $sarsipRoot . '/models/MasterJraModel.php';
}
if (!class_exists('JraRetentionService')) {
    require_once $sarsipRoot . '/services/JraRetentionService.php';
}
if (!class_exists('PdfPageCounter')) {
    require_once $sarsipRoot . '/services/PdfPageCounter.php';
}

final class ArsipController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];
    private const ALLOWED_RETURN_PAGES = ['data_dokumen', 'surat_arsip', 'arsip_aktif', 'arsip_inaktif'];
    private const MAX_PDF_BYTES = 15 * 1024 * 1024; // 15 MB
    private const MAX_BULK_ZIP_FILES = 100;
    private const MAX_BULK_ZIP_BYTES = 200 * 1024 * 1024; // 200 MB

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $settings = (new AppSettingModel($pdo))->get();
        $docModel = new DocumentModel($pdo);
        $jenisModel = new JenisNaskahModel($pdo);

        $activeYear = YearContextHelper::resolveYear('tahun');
        $docFilter = ['order' => 'desc'];
        if ($activeYear > 0) {
            $docFilter['tahun'] = $activeYear;
        }
        $docs = $docModel->listByFilter($docFilter);
        $stats = $this->computeListStats($docs);
        $years = $this->extractYears($docs);

        $sppdDocIds = [];
        try {
            foreach ($pdo->query('SELECT DISTINCT id_doc FROM sppd_perjalanan WHERE id_doc IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                $sppdDocIds[(int) $sid] = true;
            }
        } catch (PDOException) {
            // Optional E-SPPD table
        }

        $this->render('arsip/list', [
            'pageTitle' => 'Semua Arsip Dokumen — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Semua Arsip Dokumen',
            'breadcrumb' => 'Arsip & Persuratan / Semua Arsip',
            'settings' => $settings,
            'docs' => $docs,
            'sppdDocIds' => $sppdDocIds,
            'isAdministrator' => AuthHelper::role() === 'administrator',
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
            'oldInput' => FlashHelper::oldInput('input_arsip'),
            'today' => RetentionService::todayWita(),
            'retentionOptions' => RetentionService::options(),
            'unusedPenomoran' => (new PenomoranModel($pdo))->listUnused(),
            'pejabatList' => (new PejabatModel($pdo))->all(true),
            'unitKerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'extraScripts' => ['js/arsip_pemberkasan.js'],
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
            if (!isset($_FILES['file_dokumen']) || !is_array($_FILES['file_dokumen'])) {
                throw new InvalidArgumentException('Berkas PDF dokumen wajib diunggah.');
            }

            try {
                $uploadedFile = UploadHelper::store(
                    $_FILES['file_dokumen'],
                    'doc_asli',
                    ['pdf'],
                    ['application/pdf'],
                    self::MAX_PDF_BYTES,
                    ['pdf' => ['application/pdf']]
                );
            } catch (RuntimeException $uploadErr) {
                throw new InvalidArgumentException($uploadErr->getMessage());
            }

            FlashHelper::clearOldInput('input_arsip');
            $result = $this->persistArchiveFromRequest($_POST, $uploadedFile, $userId, Database::pdo());
            if ($result['mode'] === 'masuk') {
                $this->flash('success', 'Surat Masuk eksternal berhasil diarsipkan dan diberkaskan tanpa mengubah penomoran internal.', 'Arsip Tersimpan');
            } else {
                $this->flash('success', 'Arsip internal berhasil disimpan, diberkaskan, dan status nomor surat ditandai sudah terpakai.', 'Arsip Tersimpan');
            }

            $this->redirect(AppUrlHelper::url('?page=data_dokumen'));
        } catch (InvalidArgumentException $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            FlashHelper::setOldInput('input_arsip', $_POST);
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
            $this->redirect($redirectErr);
        } catch (Throwable $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            error_log('ArsipController::store error: ' . $e->getMessage());
            FlashHelper::setOldInput('input_arsip', $_POST);
            $this->flash('error', 'Terjadi kesalahan sistem saat menyimpan dokumen arsip. Silakan coba kembali.', 'Gagal Menyimpan Arsip');
            $this->redirect($redirectErr);
        }
    }

    /**
     * Persist an uploaded archive (Mode 1 internal or Mode 2 surat masuk) with JRA recommendation,
     * PdfPageCounter fallback, auto Uraian Informasi Arsip, SKKAAD auto-private visibility,
     * and automatic berkas creation or joining.
     *
     * @param array<string, mixed> $post
     * @return array{id_doc: int, id_berkas: ?int, mode: string}
     */
    public function persistArchiveFromRequest(array $post, string $uploadedFile, int $userId, ?PDO $pdo = null): array
    {
        $db = $pdo ?? Database::pdo();
        $mode = strtolower(trim((string) ($post['mode'] ?? 'internal'))) === 'masuk' ? 'masuk' : 'internal';
        $settings = (new AppSettingModel($db))->get();
        $docModel = new DocumentModel($db);
        $berkasModel = new ArsipBerkasModel($db);
        $jraModel = new MasterJraModel($db);
        $jraSvc = new JraRetentionService($db);

        // Validate pemberkasan target upfront before creating document rows
        $pemberkasanMode = strtolower(trim((string) ($post['pemberkasan_mode'] ?? 'baru')));
        if (!in_array($pemberkasanMode, ['baru', 'gabung', 'tanpa'], true)) {
            $pemberkasanMode = 'baru';
        }
        $targetBerkasId = 0;
        if ($pemberkasanMode === 'gabung') {
            $targetBerkasId = (int) ($post['id_berkas_tujuan'] ?? 0);
            if ($targetBerkasId <= 0 || $berkasModel->find($targetBerkasId) === null) {
                throw new InvalidArgumentException('Pilih berkas tujuan yang valid untuk menggabung dokumen.');
            }
        }

        // Resolve authoritative classification, category, date, and title per mode
        $idPenomoran = 0;
        $lockedKodeKlas = '';
        $kategori = 'Surat Masuk';
        $nomorSurat = '';
        $asalSurat = trim((string) ($post['asal_surat'] ?? ''));
        $tujuanSurat = trim((string) ($post['tujuan_surat'] ?? ''));
        $tglSurat = trim((string) ($post['tgl_surat'] ?? ''));
        $judul = trim((string) ($post['judul'] ?? ''));

        if ($mode === 'internal') {
            $idPenomoran = (int) ($post['id_penomoran'] ?? 0);
            $pen = (new PenomoranModel($db))->find($idPenomoran);
            if (!is_array($pen)) {
                throw new InvalidArgumentException('Pilih nomor surat internal yang valid dari daftar Penomoran Surat.');
            }
            // Mode 1 locks kode_klasifikasi strictly to penomoran_surat and strips incoming-only fields
            $lockedKodeKlas = trim((string) ($pen['kode_klasifikasi'] ?? ''));
            $kategori = trim((string) ($pen['kategori'] ?? ''));
            $nomorSurat = trim((string) ($pen['nomor_surat'] ?? ''));
            $asalSurat = '';
            if ($tglSurat === '') {
                $tglSurat = trim((string) ($pen['tanggal'] ?? RetentionService::todayWita()));
            }
            if ($judul === '') {
                $judul = trim((string) ($pen['perihal'] ?? ''));
            }
            if ($tujuanSurat === '') {
                $tujuanSurat = trim((string) ($pen['tujuan_surat'] ?? ''));
            }
            $jStmt = $db->prepare('SELECT butuh_tujuan FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1');
            $jStmt->execute([$kategori]);
            $bt = $jStmt->fetchColumn();
            if ($bt !== false && (int) $bt === 0) {
                $tujuanSurat = '';
            }
        } else {
            $lockedKodeKlas = strtoupper(trim((string) ($post['kode_klasifikasi'] ?? '')));
            $nomorSurat = trim((string) ($post['nomor_surat'] ?? ''));
            // Mode 2 (Surat Masuk) strips internal-only recipient and QR signers
            $tujuanSurat = '';
            if ($tglSurat === '') {
                $tglSurat = RetentionService::todayWita();
            }
        }

        // Resolve JRA rule
        $jraRule = null;
        $idJra = null;
        if (isset($post['id_jra']) && trim((string) $post['id_jra']) !== '' && (int) $post['id_jra'] > 0) {
            $jraRule = $jraModel->find((int) $post['id_jra']);
            if ($jraRule !== null) {
                $idJra = (int) $jraRule['id_jra'];
            }
        } elseif ($lockedKodeKlas !== '') {
            $rec = $jraSvc->recommend($lockedKodeKlas, $kategori, $tglSurat);
            if (is_array($rec['default'])) {
                $jraRule = $rec['default'];
                $idJra = (int) $jraRule['id_jra'];
            }
        }

        // Resolve retention selection ('jra' or empty uses JRA rule; explicit manual option honored)
        $rawWaktu = trim((string) ($post['waktu_retensi'] ?? ''));
        $useJraRetention = ($rawWaktu === '' || strcasecmp($rawWaktu, 'jra') === 0);
        $tglRetensiInaktif = null;
        $nasibAkhir = $jraRule !== null ? (string) ($jraRule['nasib_akhir'] ?? 'musnah') : null;
        $waktuRetensiForDoc = '';

        if ($useJraRetention) {
            if ($jraRule !== null) {
                $dates = JraRetentionService::computeDates($jraRule, $tglSurat, 'terbuka', null);
                $tglRetensiAktif = $dates['tgl_akhir_aktif'];
                $tglRetensiInaktif = $dates['tgl_akhir_inaktif'];
                $nasibAkhir = $dates['nasib_akhir'];
                $waktuRetensiForDoc = $tglRetensiAktif !== null ? $tglRetensiAktif : '';
            } else {
                $waktuRetensiForDoc = '5 Tahun';
            }
        } else {
            $waktuRetensiForDoc = $this->resolveRetentionSelection(
                $rawWaktu,
                (string) ($post['tgl_retensi_custom'] ?? '')
            );
        }

        // Resolve SKKAAD & auto-private visibility (unless explicitly overridden by admin/administrator)
        $rawSkkaad = trim((string) ($post['skkaad'] ?? ''));
        if ($rawSkkaad === '') {
            $skkaad = $jraRule !== null ? (string) ($jraRule['skkaad_default'] ?? 'Biasa') : 'Biasa';
        } else {
            $skkaad = $rawSkkaad;
        }
        if (!isset(ArsipBerkasModel::SKKAAD_RANK[$skkaad])) {
            throw new InvalidArgumentException('Nilai SKKAAD tidak valid.');
        }

        if ($mode === 'masuk') {
            // Surat masuk tidak memerlukan pengaturan visibilitas arsip.
            $visibility = 'public';
        } else {
            $visExplicit = !empty($post['visibility_explicit']);
            if (in_array($skkaad, ['Rahasia', 'Sangat Rahasia'], true) && !$visExplicit) {
                $visibility = 'private';
            } elseif (isset($post['visibility']) && trim((string) $post['visibility']) !== '') {
                $visibility = strtolower(trim((string) $post['visibility'])) === 'private' ? 'private' : 'public';
            } else {
                $visibility = 'public';
            }
        }

        // Resolve jumlah_lembar: manual > 0 honored; blank or 0 triggers PdfPageCounter
        $rawLembar = trim((string) ($post['jumlah_lembar'] ?? ''));
        if ($rawLembar !== '' && ctype_digit($rawLembar) && (int) $rawLembar > 0) {
            $jumlahLembar = (int) $rawLembar;
        } else {
            $absPdf = UPLOADS_DIR . '/doc_asli/' . basename($uploadedFile);
            $jumlahLembar = PdfPageCounter::countPages($absPdf);
        }

        // Resolve uraian_informasi: manual non-empty honored; blank triggers baku generator
        $rawUraian = trim((string) ($post['uraian_informasi'] ?? ''));
        $uraianInformasi = $rawUraian !== ''
            ? $rawUraian
            : JraRetentionService::formatUraianInformasi([
                'kategori' => $kategori,
                'asal_surat' => $asalSurat,
                'tujuan_surat' => $tujuanSurat,
                'nomor_surat' => $nomorSurat,
                'tgl_surat' => $tglSurat,
                'judul' => $judul,
            ], $settings);

        $mediaArsip = trim((string) ($post['media_arsip'] ?? ''));
        if ($mediaArsip === '') {
            $mediaArsip = 'Tekstual';
        }
        $isVital = !empty($post['is_vital']) ? 1 : 0;
        $isTerjaga = !empty($post['is_terjaga']) ? 1 : 0;
        $lokasiSimpan = trim((string) ($post['lokasi_simpan'] ?? ''));
        $pejabatTtd = ($mode === 'masuk')
            ? []
            : ((isset($post['pejabat_ttd']) && is_array($post['pejabat_ttd'])) ? $post['pejabat_ttd'] : []);

        $commonMeta = [
            'judul' => $judul,
            'tgl_surat' => $tglSurat,
            'tujuan_surat' => $tujuanSurat,
            'asal_surat' => $asalSurat,
            'uraian_informasi' => $uraianInformasi,
            'jumlah_lembar' => $jumlahLembar,
            'media_arsip' => $mediaArsip,
            'skkaad' => $skkaad,
            'is_vital' => $isVital,
            'id_jra' => $idJra,
            'tgl_retensi_inaktif' => $tglRetensiInaktif,
            'nasib_akhir' => $nasibAkhir,
            'visibility' => $visibility,
            'file_path' => $uploadedFile,
            'pejabat_ttd' => $pejabatTtd,
        ];

        $berkasStartDate = RetentionService::isValidDate($tglSurat) ? $tglSurat : RetentionService::todayWita();
        $berkasTahun = (int) substr($berkasStartDate, 0, 4);
        $manualDate = null;
        $manualAktifTahun = null;
        $inaktifTahunForManual = $jraRule !== null ? max(0, (int) $jraRule['retensi_inaktif_tahun']) : 1;

        if (!$useJraRetention && $waktuRetensiForDoc !== '') {
            $manualDate = RetentionService::computeRetentionDate($waktuRetensiForDoc, $berkasStartDate);
            if ($manualDate === null) {
                $commonMeta['tgl_retensi'] = null;
                $commonMeta['tgl_retensi_inaktif'] = null;
                $commonMeta['nasib_akhir'] = 'permanen';
                $manualAktifTahun = 0;
            } else {
                $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                $dtManual = new DateTimeImmutable($manualDate, $tz);
                $manualInaktif = $inaktifTahunForManual > 0
                    ? $dtManual->modify("+{$inaktifTahunForManual} years")->format('Y-m-d')
                    : $dtManual->format('Y-m-d');
                $commonMeta['waktu_retensi'] = $manualDate;
                $commonMeta['tgl_retensi_inaktif'] = $manualInaktif;
                $tglRetensiInaktif = $manualInaktif;
                if (preg_match('/^(\d+)\s+tahun$/i', $waktuRetensiForDoc, $mYr) === 1) {
                    $manualAktifTahun = max(0, (int) $mYr[1]);
                }
            }
        } elseif ($waktuRetensiForDoc !== '') {
            $commonMeta['waktu_retensi'] = $waktuRetensiForDoc;
        } else {
            $commonMeta['tgl_retensi'] = null;
        }

        if ($mode === 'masuk') {
            $commonMeta['nomor_surat'] = $nomorSurat;
            $commonMeta['tgl_terima'] = (string) ($post['tgl_terima'] ?? '');
            $commonMeta['kode_klasifikasi'] = $lockedKodeKlas;
        }

        $startedHere = !$db->inTransaction();
        if ($startedHere) {
            $db->beginTransaction();
        }
        try {
            if ($mode === 'masuk') {
                $docId = $docModel->createSuratMasuk($commonMeta, $userId);
            } else {
                $docId = $docModel->createFromPenomoran($commonMeta, $idPenomoran, $userId);
            }

            $linkedBerkasId = null;
            if ($pemberkasanMode === 'gabung' && $targetBerkasId > 0) {
                $berkasModel->assignDoc($targetBerkasId, $docId, true);
                $linkedBerkasId = $targetBerkasId;
            } elseif ($pemberkasanMode === 'baru') {
                $judulBerkasBaru = trim((string) ($post['judul_berkas_baru'] ?? ''));
                if ($judulBerkasBaru === '') {
                    $judulBerkasBaru = $judul;
                }
                $berkasPayload = [
                    'judul_berkas' => $judulBerkasBaru,
                    'kode_klasifikasi' => $lockedKodeKlas !== '' ? $lockedKodeKlas : '-',
                    'id_jra' => $idJra,
                    'tgl_mulai_berkas' => $berkasStartDate,
                    'tahun_berkas' => $berkasTahun,
                    'skkaad' => $skkaad,
                    'is_vital' => $isVital,
                    'is_terjaga' => $isTerjaga,
                    'lokasi_simpan' => $lokasiSimpan,
                ];
                $recomputeDatesOnAssign = true;
                if (!$useJraRetention && $waktuRetensiForDoc !== '') {
                    $recomputeDatesOnAssign = false;
                    $berkasPayload['retensi_aktif_pemicu'] = 'sejak_diciptakan';
                    $berkasPayload['retensi_inaktif_tahun'] = $inaktifTahunForManual;
                    if ($manualAktifTahun !== null) {
                        $berkasPayload['retensi_aktif_tahun'] = $manualAktifTahun;
                    }
                    if ($manualDate === null) {
                        $berkasPayload['nasib_akhir'] = 'permanen';
                        $berkasPayload['tgl_akhir_aktif'] = null;
                        $berkasPayload['tgl_akhir_inaktif'] = null;
                    } else {
                        $berkasPayload['tgl_akhir_aktif'] = $manualDate;
                        $berkasPayload['tgl_akhir_inaktif'] = $tglRetensiInaktif;
                    }
                } elseif ($jraRule === null && $useJraRetention) {
                    $recomputeDatesOnAssign = false;
                    $berkasPayload['retensi_aktif_tahun'] = 5;
                    $berkasPayload['retensi_inaktif_tahun'] = 1;
                    $berkasPayload['retensi_aktif_pemicu'] = 'sejak_diciptakan';
                }
                $linkedBerkasId = $berkasModel->create($berkasPayload, $userId);
                $berkasModel->assignDoc($linkedBerkasId, $docId, $recomputeDatesOnAssign);
            }

            if ($startedHere && $db->inTransaction()) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($startedHere && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        return [
            'id_doc' => $docId,
            'id_berkas' => $linkedBerkasId,
            'mode' => $mode,
        ];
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

        $statusMeta = RetentionService::displayStatusMeta($doc);
        $this->render('arsip/edit', [
            'pageTitle' => 'Edit Arsip — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Edit & Kelola Retensi Dokumen',
            'breadcrumb' => 'Arsip & Persuratan / Edit Arsip',
            'settings' => $settings,
            'doc' => $doc,
            'oldInput' => FlashHelper::oldInput('edit_arsip_' . $idDoc),
            'statusMeta' => $statusMeta,
            'returnPage' => $returnPage,
            'today' => RetentionService::todayWita(),
            'retentionOptions' => RetentionService::options(),
            'jenisList' => (new JenisNaskahModel($pdo))->all(false, false),
            'pejabatList' => (new PejabatModel($pdo))->all(false),
            'docSigners' => $signers,
            'signedPejabatIds' => $signedIds,
            'pendingPejabatIds' => $pendingIds,
            'unitKerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'extraScripts' => ['js/arsip_pemberkasan.js'],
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

            $editKategori = trim((string) ($_POST['kategori'] ?? ''));
            $isMasukUpdate = NumberingHelper::isSuratMasuk($editKategori);
            $updateTujuan = (string) ($_POST['tujuan_surat'] ?? '');
            $updateAsal = (string) ($_POST['asal_surat'] ?? '');
            $updateTglTerima = (string) ($_POST['tgl_terima'] ?? '');
            $updatePejabat = (isset($_POST['pejabat_ttd']) && is_array($_POST['pejabat_ttd']))
                ? $_POST['pejabat_ttd']
                : [];

            if ($isMasukUpdate) {
                $updateTujuan = '';
                $updatePejabat = [];
            } else {
                $updateTglTerima = '';
                $updateAsal = '';
                $jStmt = Database::pdo()->prepare(
                    'SELECT butuh_tujuan FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1'
                );
                $jStmt->execute([$editKategori]);
                $bt = $jStmt->fetchColumn();
                if ($bt !== false && (int) $bt === 0) {
                    $updateTujuan = '';
                }
            }

            $payload = [
                'nomor_surat' => (string) ($_POST['nomor_surat'] ?? ''),
                'tgl_surat' => (string) ($_POST['tgl_surat'] ?? ''),
                'tgl_terima' => $updateTglTerima,
                'judul' => (string) ($_POST['judul'] ?? ''),
                'kategori' => $editKategori,
                'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
                'asal_surat' => $updateAsal,
                'tujuan_surat' => $updateTujuan,
                'retensi_update' => $retensiUpdate,
                'pejabat_ttd' => $updatePejabat,
            ];

            if (array_key_exists('skkaad', $_POST) && trim((string) $_POST['skkaad']) !== '') {
                $payload['skkaad'] = trim((string) $_POST['skkaad']);
            }
            if (array_key_exists('media_arsip', $_POST) && trim((string) $_POST['media_arsip']) !== '') {
                $payload['media_arsip'] = trim((string) $_POST['media_arsip']);
            }
            if (array_key_exists('uraian_informasi', $_POST)) {
                $payload['uraian_informasi'] = (string) $_POST['uraian_informasi'];
            }
            if (array_key_exists('is_vital', $_POST) || isset($_POST['has_archival_fields'])) {
                $payload['is_vital'] = !empty($_POST['is_vital']) ? 1 : 0;
            }
            if (array_key_exists('id_jra', $_POST)) {
                $rawJra = trim((string) $_POST['id_jra']);
                $payload['id_jra'] = ($rawJra !== '' && (int) $rawJra > 0) ? (int) $rawJra : null;
            }

            if ($isMasukUpdate) {
                $payload['visibility'] = 'public';
            } else {
                $visExplicit = !empty($_POST['visibility_explicit']);
                $effSkkaad = (string) ($payload['skkaad'] ?? '');
                if (in_array($effSkkaad, ['Rahasia', 'Sangat Rahasia'], true) && !$visExplicit) {
                    $payload['visibility'] = 'private';
                } elseif (isset($_POST['visibility']) && trim((string) $_POST['visibility']) !== '') {
                    $payload['visibility'] = (string) $_POST['visibility'];
                }
            }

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
                        self::MAX_PDF_BYTES,
                        ['pdf' => ['application/pdf']]
                    );
                } catch (RuntimeException $uploadErr) {
                    throw new InvalidArgumentException($uploadErr->getMessage());
                }
                $payload['file_path'] = $uploadedFile;
            }

            $rawLembar = trim((string) ($_POST['jumlah_lembar'] ?? ''));
            if ($rawLembar !== '' && ctype_digit($rawLembar) && (int) $rawLembar > 0) {
                $payload['jumlah_lembar'] = (int) $rawLembar;
            } elseif ($uploadedFile !== null) {
                $payload['jumlah_lembar'] = PdfPageCounter::countPages(UPLOADS_DIR . '/doc_asli/' . basename($uploadedFile));
            }

            $updated = (new DocumentModel(Database::pdo()))->update($idDoc, $payload);
            if (!$updated) {
                if ($uploadedFile !== null) {
                    DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
                }
                $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
            }

            FlashHelper::clearOldInput('edit_arsip_' . $idDoc);
            $this->flash('success', 'Perubahan data arsip berhasil disimpan.', 'Tersimpan');
            $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
        } catch (InvalidArgumentException $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            FlashHelper::setOldInput('edit_arsip_' . $idDoc, $_POST);
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
            $this->redirect($redirectEdit);
        } catch (Throwable $e) {
            if ($uploadedFile !== null) {
                DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $uploadedFile);
            }
            error_log('ArsipController::update error: ' . $e->getMessage());
            FlashHelper::setOldInput('edit_arsip_' . $idDoc, $_POST);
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
        $activeYear = YearContextHelper::resolveYear('tahun');
        $docFilter = ['status_retensi' => 'aktif', 'order' => 'desc'];
        if ($activeYear > 0) {
            $docFilter['tahun'] = $activeYear;
        }
        $docs = $docModel->listByFilter($docFilter);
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
        $berkasModel = new ArsipBerkasModel($pdo);
        $activeYear = YearContextHelper::resolveYear(['tahun', 'tahun_berkas']);
        $berkasFilter = [
            'status_penyusutan' => ['inaktif', 'usul_pindah', 'dipindahkan', 'usul_musnah', 'permanen', 'musnah'],
        ];
        if ($activeYear > 0) {
            $berkasFilter['tahun_berkas'] = $activeYear;
        }
        $berkasList = $berkasModel->all($berkasFilter);
        $allUnfiled = $berkasModel->listUnfiledDocs();
        $legacyDocs = array_values(array_filter(
            $allUnfiled,
            static function (array $d) use ($activeYear): bool {
                if (strtolower(trim((string) ($d['status_retensi'] ?? 'aktif'))) !== 'inaktif') {
                    return false;
                }
                if ($activeYear > 0) {
                    $tgl = (string) ($d['tgl_surat'] ?? '');
                    return str_starts_with($tgl, (string) $activeYear . '-');
                }
                return true;
            }
        ));
        $jenisList = (new JenisNaskahModel($pdo))->all(false, false);

        $berkasYears = [];
        $groupOptions = ArsipBerkasModel::OFFICIAL_GROUP_ORDER;
        foreach ($berkasList as $b) {
            $yr = (int) ($b['tahun_berkas'] ?? 0);
            if ($yr >= 1900 && $yr <= 2155) {
                $berkasYears[(string) $yr] = (string) $yr;
            }
            $gp = strtoupper(trim((string) ($b['grup_primer'] ?? '')));
            if ($gp !== '' && !isset($groupOptions[$gp])) {
                $groupOptions[$gp] = $gp;
            }
        }
        krsort($berkasYears);

        $this->render('arsip/inaktif', [
            'pageTitle' => 'Arsip Inaktif — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Arsip Inaktif & Penilaian Kembali',
            'breadcrumb' => 'Arsip & Persuratan / Arsip Inaktif',
            'settings' => $settings,
            'berkasList' => $berkasList,
            'legacyDocs' => $legacyDocs,
            'movedCount' => $moved,
            'jenisList' => $jenisList,
            'years' => $berkasYears,
            'legacyYears' => $this->extractYears($legacyDocs),
            'groupOptions' => $groupOptions,
            'retentionOptions' => RetentionService::options(),
            'today' => RetentionService::todayWita(),
            'isAdministrator' => AuthHelper::role() === 'administrator',
            'extraScripts' => ['js/arsip_pemberkasan.js'],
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
            $docModel = new DocumentModel(Database::pdo());
            $existing = $docModel->find($idDoc);
            $isAdminOnlyRestricted = $existing !== null
                && AuthHelper::role() !== 'administrator'
                && (
                    strtolower(trim((string) ($existing['status_retensi'] ?? ''))) === 'inaktif'
                    || strtolower(trim((string) ($existing['nasib_akhir'] ?? ''))) === 'permanen'
                );

            if ($existing === null) {
                $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
            } elseif (!empty($existing['id_berkas'])) {
                $this->flash(
                    'warning',
                    'Dokumen ini tergabung dalam berkas arsip dan tidak dapat dihapus langsung. Lepaskan item melalui Kelola Berkas atau proses penyusutan/hapus PDF fisik melalui Arsip Inaktif.',
                    'Aksi Ditolak'
                );
            } elseif ($docModel->isReferencedInSppd($idDoc)) {
                $this->flash(
                    'warning',
                    'Dokumen arsip ini sedang dirujuk sebagai dasar perjalanan dinas (E-SPPD) dan tidak dapat dihapus.',
                    'Aksi Ditolak'
                );
            } elseif ($isAdminOnlyRestricted) {
                $this->flash(
                    'warning',
                    'Penghapusan permanen arsip berstatus inaktif atau permanen hanya dapat dilakukan oleh role administrator.',
                    'Akses Ditolak'
                );
            } elseif ($docModel->deleteWithFiles($idDoc)) {
                $this->flash('success', 'Dokumen arsip dan berkas fisiknya berhasil dimusnahkan.', 'Berhasil Dimusnahkan');
            } else {
                $this->flash('error', 'Dokumen arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Aksi Ditolak');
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
            $isAdministrator = AuthHelper::role() === 'administrator';
            $count = 0;
            $skippedFiled = 0;
            $skippedSppd = 0;
            $skippedRole = 0;
            foreach ($ids as $id) {
                $existing = $docModel->find($id);
                if ($existing === null) {
                    continue;
                }
                if (!empty($existing['id_berkas'])) {
                    $skippedFiled++;
                    continue;
                }
                if ($docModel->isReferencedInSppd($id)) {
                    $skippedSppd++;
                    continue;
                }
                if (
                    !$isAdministrator
                    && (
                        strtolower(trim((string) ($existing['status_retensi'] ?? ''))) === 'inaktif'
                        || strtolower(trim((string) ($existing['nasib_akhir'] ?? ''))) === 'permanen'
                    )
                ) {
                    $skippedRole++;
                    continue;
                }
                if ($docModel->deleteWithFiles($id)) {
                    $count++;
                }
            }
            $skipParts = [];
            if ($skippedFiled > 0) {
                $skipParts[] = "{$skippedFiled} tergabung dalam berkas";
            }
            if ($skippedSppd > 0) {
                $skipParts[] = "{$skippedSppd} dirujuk oleh E-SPPD";
            }
            if ($skippedRole > 0) {
                $skipParts[] = "{$skippedRole} memerlukan role administrator";
            }
            if ($count === 0 && $skipParts !== []) {
                $this->flash(
                    'warning',
                    'Tidak ada dokumen yang dihapus (' . implode(', ', $skipParts) . ').',
                    'Aksi Ditolak'
                );
            } elseif ($skipParts !== []) {
                $this->flash(
                    'success',
                    "{$count} dokumen lepas berhasil dimusnahkan. Dilewati: " . implode(', ', $skipParts) . '.',
                    'Pemusnahan Sebagian'
                );
            } else {
                $this->flash('success', "{$count} dokumen arsip terpilih berhasil dimusnahkan beserta berkas fisiknya.", 'Pemusnahan Selesai');
            }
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

        if (count($ids) > self::MAX_BULK_ZIP_FILES) {
            $this->flash(
                'warning',
                'Maksimal ' . self::MAX_BULK_ZIP_FILES . ' dokumen per unduhan ZIP. Kurangi jumlah pilihan terlebih dahulu.',
                'Batas Unduhan ZIP'
            );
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
            $totalBytes = 0;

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

                $fileBytes = @filesize($absPath);
                if ($fileBytes !== false) {
                    $totalBytes += $fileBytes;
                    if ($totalBytes > self::MAX_BULK_ZIP_BYTES) {
                        $zip->close();
                        $this->flash(
                            'warning',
                            'Total ukuran berkas terpilih melebihi batas maksimal 200 MB per unduhan ZIP.',
                            'Ukuran ZIP Terlalu Besar'
                        );
                        $this->redirect(AppUrlHelper::url('?page=' . $returnPage));
                    }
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
