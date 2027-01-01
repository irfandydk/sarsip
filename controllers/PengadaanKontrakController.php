<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanKontrakModel')) {
    require_once $sarsipRoot . '/models/PengadaanKontrakModel.php';
}
if (!class_exists('PengadaanRekananModel')) {
    require_once $sarsipRoot . '/models/PengadaanRekananModel.php';
}
if (!class_exists('PejabatModel')) {
    require_once $sarsipRoot . '/models/PejabatModel.php';
}
if (!class_exists('PenomoranModel')) {
    require_once $sarsipRoot . '/models/PenomoranModel.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('PengadaanDokumenModel')) {
    require_once $sarsipRoot . '/models/PengadaanDokumenModel.php';
}
if (!class_exists('PengadaanDokumentasiModel')) {
    require_once $sarsipRoot . '/models/PengadaanDokumentasiModel.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}
if (!class_exists('PengadaanPenomoranService')) {
    require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
}
if (!class_exists('MasterMakModel')) {
    require_once $sarsipRoot . '/models/MasterMakModel.php';
}

final class PengadaanKontrakController extends Controller
{
    private const OLD_INPUT_KEY = '_pengadaan_kontrak_old';

    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $kontrakModel = new PengadaanKontrakModel($pdo);
        $activeYear = YearContextHelper::resolveYear('tahun');
        $kontrakList = $kontrakModel->allActive($activeYear > 0 ? ['tahun' => $activeYear] : []);
        $canManageDeleted = AuthHelper::hasRole(['administrator']);

        $totalKontrak = count($kontrakList);
        $totalNilai = 0.0;
        $lengkapNomor = 0;
        $sumPersen = 0;
        $tahunSet = [];

        foreach ($kontrakList as $row) {
            $totalNilai += (float) ($row['nilai_kontrak'] ?? 0);
            $target = (int) ($row['target_bernomor'] ?? 0);
            $bernomor = (int) ($row['total_bernomor'] ?? 0);
            if ($target > 0 && $bernomor >= $target) {
                $lengkapNomor++;
            }
            $sumPersen += (int) ($row['persen_bernomor'] ?? 0);
            $tgl = (string) ($row['tanggal_kontrak'] ?? '');
            if (preg_match('/^(\d{4})-/', $tgl, $m) === 1) {
                $tahunSet[$m[1]] = $m[1];
            }
        }
        krsort($tahunSet);

        $deletedCount = $canManageDeleted ? count($kontrakModel->allDeleted()) : 0;

        $this->render('pengadaan/kontrak_list', [
            'pageTitle' => 'Paket Kontrak — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Paket Kontrak',
            'breadcrumb' => 'Pengadaan / Paket Kontrak',
            'settings' => $settings,
            'kontrakList' => $kontrakList,
            'activeYear' => $activeYear,
            'tahunOptions' => $tahunSet,
            'canManageDeleted' => $canManageDeleted,
            'deletedCount' => $deletedCount,
            'stats' => [
                'total_kontrak' => $totalKontrak,
                'total_nilai' => $totalNilai,
                'lengkap_nomor' => $lengkapNomor,
                'rata_persen' => $totalKontrak > 0 ? (int) round($sumPersen / $totalKontrak) : 0,
            ],
        ], 'app');
    }

    public function form(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $kontrakModel = new PengadaanKontrakModel($pdo);
        $rekananModel = new PengadaanRekananModel($pdo);
        $pejabatModel = new PejabatModel($pdo);
        $penomoranModel = new PenomoranModel($pdo);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $isEdit = $id > 0;
        $kontrak = null;

        if ($isEdit) {
            $kontrak = $kontrakModel->findDetail($id);
            if ($kontrak === null) {
                $this->flash('error', 'Data paket kontrak tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak'));
            }
            if ($kontrak['deleted_at'] !== null) {
                $this->flash('error', 'Paket kontrak ini sudah dibatalkan dan tidak dapat diubah.', 'Dibatalkan');
                $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $id));
            }
        }

        $old = $this->consumeOldInput();
        if (!$isEdit && empty($old['kategori_pengadaan']) && isset($_GET['kategori'])) {
            $preKat = strtolower(trim((string) $_GET['kategori']));
            if (isset(PengadaanKategoriService::KATEGORI[$preKat])) {
                $old['kategori_pengadaan'] = $preKat;
            }
        }
        $includePpkId = $isEdit ? (int) ($kontrak['id_ppk'] ?? 0) : 0;
        $ppkList = $pejabatModel->findPpkCandidates($includePpkId);
        $rekananList = $rekananModel->all();

        $unusedNumbers = [
            'SPK' => $penomoranModel->listUnusedByKategori('SPK'),
            'PERJ' => $penomoranModel->listUnusedByKategori('Surat Perjanjian'),
            'KWT' => $penomoranModel->listUnusedByKategori('Kuitansi Pengadaan'),
        ];

        $existingItems = $isEdit ? ($kontrak['items'] ?? []) : [];
        $groupedItems = [];
        foreach ($existingItems as $it) {
            $kat = trim((string) ($it['kategori'] ?? '')) ?: 'Rincian Pekerjaan';
            $groupedItems[$kat][] = $it;
        }
        if (!empty($old['items']) && is_array($old['items'])) {
            $oldGrouped = [];
            foreach ($old['items'] as $oldIt) {
                if (!is_array($oldIt)) {
                    continue;
                }
                if (trim((string) ($oldIt['nama_item'] ?? '')) === '' && PengadaanCalculationService::cleanRupiahInput($oldIt['harga_satuan'] ?? 0) <= 0.0) {
                    continue;
                }
                $kat = trim((string) ($oldIt['kategori'] ?? '')) ?: 'Rincian Pekerjaan';
                $oldGrouped[$kat][] = $oldIt;
            }
            if ($oldGrouped !== []) {
                $groupedItems = $oldGrouped;
            }
        }

        $terminList = $isEdit ? ($kontrak['termin'] ?? []) : [];
        if (!empty($old['termin']) && is_array($old['termin'])) {
            $terminList = array_values(array_filter($old['termin'], 'is_array'));
        }

        $isLocked = $isEdit && !empty($kontrak['is_kontrak_locked']);

        $makModel = new MasterMakModel($pdo);
        $selectedMak = null;
        $selectedMakId = isset($old['id_mak']) && trim((string) $old['id_mak']) !== ''
            ? (int) $old['id_mak']
            : ($isEdit && !empty($kontrak['id_mak']) ? (int) $kontrak['id_mak'] : 0);
        if ($selectedMakId > 0) {
            $selectedMak = $makModel->find($selectedMakId);
        }
        $makTahunOpts = $makModel->tahunList();

        $this->render('pengadaan/kontrak_form', [
            'pageTitle' => ($isEdit ? 'Edit Paket Kontrak' : 'Buat Paket Kontrak') . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $isEdit ? 'Edit Paket Kontrak' : 'Buat Paket Kontrak',
            'breadcrumb' => $isEdit ? 'Pengadaan / Paket Kontrak / Edit' : 'Pengadaan / Paket Kontrak / Baru',
            'settings' => $settings,
            'mode' => $isEdit ? 'edit' : 'create',
            'kontrak' => $kontrak,
            'oldInput' => $old,
            'groupedItems' => $groupedItems,
            'terminList' => $terminList,
            'rekananList' => $rekananList,
            'ppkList' => $ppkList,
            'unusedNumbers' => $unusedNumbers,
            'selectedMak' => $selectedMak,
            'makTahunOpts' => $makTahunOpts,
            'makApiUrl' => AppUrlHelper::url('?api=pengadaan_mak_search'),
            'isLocked' => $isLocked,
            'extraScripts' => [
                'js/pengadaan_kontrak_form.js',
                'js/pengadaan_excel_paste.js',
            ],
        ], 'app');
    }

    public function searchMakApi(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan'], true);

        $q = trim((string) ($_GET['q'] ?? ''));
        $rawTahun = trim((string) ($_GET['tahun'] ?? ''));
        $tahun = ($rawTahun !== '' && ctype_digit($rawTahun)) ? (int) $rawTahun : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $res = (new MasterMakModel(Database::pdo()))->searchForPengadaan($q, $tahun, $page, 10);

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }
        echo json_encode(array_merge(['ok' => true], $res), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function detail(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $model = new PengadaanKontrakModel($pdo);
        $kontrak = $model->findDetail($id);
        if ($kontrak === null) {
            $this->flash('error', 'Data paket kontrak tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak'));
        }

        $settings = (new AppSettingModel($pdo))->get();
        $isDeleted = $kontrak['deleted_at'] !== null;
        $canAdmin = AuthHelper::hasRole(['administrator']);
        if ($isDeleted && !$canAdmin) {
            Router::renderError(403, 'Akses Ditolak', 'Paket kontrak ini telah dibatalkan dan hanya dapat diakses oleh Administrator.', false);
            return;
        }

        $dokModel = new PengadaanDokumenModel($pdo);
        $fotoModel = new PengadaanDokumentasiModel($pdo);
        $dokRowsDb = $dokModel->listByKontrak($id);
        $dokMap = [];
        foreach ($dokRowsDb as $dr) {
            $dokMap[strtoupper((string) ($dr['kode_dokumen'] ?? ''))] = $dr;
        }
        $riwayatList = $dokModel->listRiwayat($id);
        $fotoCounts = $fotoModel->countByKontrak($id);

        $canvasDocs = DocumentCanvasService::listPengadaanDocuments($kontrak);
        $canvasMap = [];
        foreach ($canvasDocs as $cd) {
            $canvasMap[strtoupper((string) ($cd['kode_dokumen'] ?? ''))] = $cd;
        }

        $isTermin = (($kontrak['cara_pembayaran'] ?? 'sekaligus') === 'termin');
        $jmlTermin = max(1, (int) ($kontrak['jumlah_termin'] ?? 1));

        $buildRow = static function (string $kode, bool $lockedByGuard = false, string $guardMsg = '') use (
            $kontrak,
            $dokMap,
            $canvasMap,
            $fotoCounts,
            $isDeleted,
            $canAdmin,
            $jmlTermin,
            $pdo
        ): array {
            $kodeUpper = strtoupper(trim($kode));
            $info = PengadaanPenomoranService::resolveDocInfo($kodeUpper);
            $base = (string) ($info['base_kode'] ?? $kodeUpper);
            $subId = !empty($info['is_termin']) ? (int) ($info['termin_ke'] ?? 1) : 0;
            $tahapAkhir = empty($info['is_termin']) || $subId === $jmlTermin;
            $nama = PengadaanKategoriService::namaDokumen($base, $kontrak, (string) ($info['keterangan'] ?? $kodeUpper), $tahapAkhir);
            $singkatan = PengadaanKategoriService::singkatanDokumen($base, $kontrak, $tahapAkhir);
            $isNumbered = !empty($info['is_numbered']);
            $dbRow = $dokMap[$kodeUpper] ?? null;
            $nomorDok = is_array($dbRow) ? trim((string) ($dbRow['nomor_dokumen'] ?? '')) : '';
            $tglDok = is_array($dbRow) ? trim((string) ($dbRow['tanggal_dokumen'] ?? '')) : '';
            if ($tglDok === '0000-00-00') {
                $tglDok = '';
            }
            $defaultTgl = $tglDok !== '' ? $tglDok : PengadaanPenomoranService::calculateDefaultDate($kodeUpper, $kontrak, $pdo);
            $filePdf = is_array($dbRow) ? trim((string) ($dbRow['file_pdf'] ?? '')) : '';
            $hasPdf = ($filePdf !== '');
            $idDok = is_array($dbRow) ? (int) ($dbRow['id_dokumen'] ?? 0) : 0;
            $isLpp = ($base === 'LPP');
            $canvas = $canvasMap[$kodeUpper] ?? null;

            $statusKey = $hasPdf
                ? 'pdf_sah'
                : ($isNumbered ? ($nomorDok !== '' ? 'bernomor' : 'belum') : 'non_nomor');
            $statusLabel = match ($statusKey) {
                'pdf_sah' => 'PDF Sah',
                'bernomor' => 'Bernomor',
                'non_nomor' => 'Non-nomor',
                default => 'Belum',
            };

            return [
                'kode_dokumen' => $kodeUpper,
                'base_kode' => $base,
                'singkatan' => $singkatan,
                'nama_dokumen' => $nama,
                'fase' => (string) ($info['fase'] ?? 'Lainnya'),
                'urutan' => $info['urutan'] ?? 99,
                'is_numbered' => $isNumbered,
                'is_termin' => !empty($info['is_termin']),
                'termin_ke' => $subId,
                'nama_jenis' => (string) ($info['nama_jenis'] ?? '-'),
                'klasifikasi' => (string) ($info['klasifikasi'] ?? '-'),
                'id_dokumen' => $idDok,
                'id_penomoran' => is_array($dbRow) ? (int) ($dbRow['id_penomoran'] ?? 0) : 0,
                'nomor_dokumen' => $nomorDok,
                'tanggal_dokumen' => $tglDok,
                'default_tanggal' => $defaultTgl,
                'file_pdf' => $filePdf,
                'has_pdf' => $hasPdf,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'canvas' => $canvas,
                'pdf_view_url' => ($hasPdf && $idDok > 0) ? AppUrlHelper::url('?action=file_view&scope=pengadaan_arsip&id=' . $idDok) : '',
                'pdf_dl_url' => ($hasPdf && $idDok > 0) ? AppUrlHelper::url('?action=file_view&scope=pengadaan_arsip&id=' . $idDok . '&variant=download') : '',
                'is_lpp' => $isLpp,
                'foto_count' => $isLpp ? (int) ($fotoCounts[$kodeUpper] ?? 0) : 0,
                'locked_by_guard' => $lockedByGuard,
                'guard_message' => $guardMsg,
                'can_edit_nomor' => (!$isDeleted && $isNumbered && !$hasPdf && !$lockedByGuard),
                'can_delete_nomor' => ($isNumbered && !$hasPdf && !$lockedByGuard && (!$isDeleted || $canAdmin)),
                'can_upload_pdf' => !$isDeleted,
                'can_edit_canvas' => (!$isDeleted && !$hasPdf && is_array($canvas) && !empty($canvas['ready'])),
            ];
        };

        // Pokok document rows
        $pokokCodes = $isTermin
            ? PengadaanKategoriService::dokumenUtamaTermin($kontrak)
            : PengadaanKategoriService::dokumenSekaligus($kontrak);
        if (!$isTermin && PengadaanKategoriService::adaLaporan($kontrak)) {
            $pokokCodes[] = 'LPP';
        }
        $pokokCodes = array_values(array_unique($pokokCodes));
        usort(
            $pokokCodes,
            static fn (string $a, string $b): int => (PengadaanPenomoranService::resolveDocInfo($a)['urutan'] ?? 99)
                <=> (PengadaanPenomoranService::resolveDocInfo($b)['urutan'] ?? 99)
        );
        $pokokRows = array_map(static fn (string $kd): array => $buildRow($kd), $pokokCodes);

        // Termin document groups
        $terminByKe = [];
        foreach ($kontrak['termin'] ?? [] as $tmRow) {
            $terminByKe[(int) ($tmRow['termin_ke'] ?? 0)] = $tmRow;
        }
        $terminGroups = [];
        if ($isTermin) {
            for ($t = 1; $t <= $jmlTermin; $t++) {
                $guard = PengadaanPenomoranService::checkTerminSequentialGuard($id, $t, $pdo);
                $locked = empty($guard['allowed']);
                $guardMsg = (string) ($guard['message'] ?? '');
                $tCodes = ["BAPP_{$t}", "BAST_{$t}", "BAP_{$t}"];
                if (PengadaanKategoriService::adaLaporan($kontrak)) {
                    $tCodes[] = "LPP_{$t}";
                }
                $tRows = array_map(static fn (string $kd): array => $buildRow($kd, $locked, $guardMsg), $tCodes);
                $allNumbered = true;
                foreach ($tRows as $tr) {
                    if ($tr['is_numbered'] && $tr['nomor_dokumen'] === '') {
                        $allNumbered = false;
                        break;
                    }
                }
                $meta = $terminByKe[$t] ?? [
                    'termin_ke' => $t,
                    'nama_termin' => 'Termin ' . PengadaanCalculationService::angkaKeRomawi($t),
                    'persentase' => 0,
                    'nilai_pembayaran' => 0,
                    'keterangan_milestone' => '',
                ];
                $terminGroups[] = [
                    'termin_ke' => $t,
                    'romawi' => PengadaanCalculationService::angkaKeRomawi($t),
                    'nama_termin' => (string) ($meta['nama_termin'] ?? ("Termin {$t}")),
                    'persentase' => (float) ($meta['persentase'] ?? 0),
                    'nilai_pembayaran' => (float) ($meta['nilai_pembayaran'] ?? 0),
                    'keterangan_milestone' => (string) ($meta['keterangan_milestone'] ?? ''),
                    'locked' => $locked,
                    'guard_message' => $guardMsg,
                    'all_numbered' => $allNumbered,
                    'rows' => $tRows,
                ];
            }
        }

        // All rows flattened for timeline & Bulk ZIP modal
        $allDocRows = $pokokRows;
        foreach ($terminGroups as $tg) {
            foreach ($tg['rows'] as $tr) {
                $allDocRows[] = $tr;
            }
        }
        usort($allDocRows, static fn (array $a, array $b): int => ($a['urutan'] ?? 99) <=> ($b['urutan'] ?? 99));

        $phaseOrder = ['Persiapan', 'Pemilihan', 'Kontrak', 'Pelaksanaan', 'Serah Terima', 'Pembayaran', 'Pasca Serah Terima'];
        $phaseStats = [];
        foreach ($allDocRows as $dr) {
            $fase = (string) ($dr['fase'] ?? 'Lainnya');
            if (!isset($phaseStats[$fase])) {
                $phaseStats[$fase] = ['fase' => $fase, 'total' => 0, 'numbered_total' => 0, 'bernomor' => 0, 'pdf' => 0];
            }
            $phaseStats[$fase]['total']++;
            if ($dr['is_numbered']) {
                $phaseStats[$fase]['numbered_total']++;
                if ($dr['nomor_dokumen'] !== '') {
                    $phaseStats[$fase]['bernomor']++;
                }
            }
            if ($dr['has_pdf']) {
                $phaseStats[$fase]['pdf']++;
            }
        }
        $phaseTimeline = [];
        foreach ($phaseOrder as $ph) {
            if (!isset($phaseStats[$ph])) {
                continue;
            }
            $ps = $phaseStats[$ph];
            if ($ps['pdf'] >= $ps['total'] && $ps['total'] > 0) {
                $ps['status'] = 'pdf_sah';
                $ps['label'] = 'PDF Sah';
            } elseif ($ps['numbered_total'] > 0 && $ps['bernomor'] >= $ps['numbered_total']) {
                $ps['status'] = 'bernomor';
                $ps['label'] = 'Bernomor';
            } elseif ($ps['bernomor'] > 0 || $ps['pdf'] > 0) {
                $ps['status'] = 'sebagian';
                $ps['label'] = 'Sebagian';
            } elseif ($ps['numbered_total'] === 0) {
                $ps['status'] = 'non_nomor';
                $ps['label'] = 'Non-nomor';
            } else {
                $ps['status'] = 'belum';
                $ps['label'] = 'Belum';
            }
            $phaseTimeline[] = $ps;
        }

        // Non-blocking completeness alerts
        $kel = is_array($kontrak['kelengkapan'] ?? null) ? $kontrak['kelengkapan'] : [];
        $dataWarnings = array_values(array_filter(array_map('strval', is_array($kel['missing'] ?? null) ? $kel['missing'] : [])));
        if (trim((string) ($kontrak['rekanan_npwp'] ?? '')) === '') {
            $dataWarnings[] = 'NPWP penyedia belum dilengkapi di data master Penyedia.';
        }
        if (trim((string) ($kontrak['nama_bank'] ?? '')) === '' || trim((string) ($kontrak['no_rekening'] ?? '')) === '') {
            $dataWarnings[] = 'Data rekening bank penyedia belum lengkap (diperlukan pada Kuitansi/BAP).';
        }
        if (trim((string) ($kontrak['kode_akun'] ?? '')) === '') {
            $dataWarnings[] = 'Kode akun anggaran (6 digit) belum diisi.';
        }
        $docYears = [];
        foreach ($allDocRows as $dr) {
            $td = trim((string) ($dr['tanggal_dokumen'] ?? ''));
            if (preg_match('/^(\d{4})-/', $td, $ym) === 1) {
                $docYears[$ym[1]] = true;
            }
        }
        if (count($docYears) > 1) {
            ksort($docYears);
            $dataWarnings[] = 'Tanggal dokumen mencakup lebih dari satu tahun anggaran (' . implode(', ', array_keys($docYears)) . '); nomor surat akan terpecah mengikuti tahun tanggal masing-masing dokumen.';
        }
        $dataWarnings = array_values(array_unique($dataWarnings));

        // K4-H07 Fase 2: template kustom sesuai kategori kontrak untuk panel "Dokumen Kustom / Tambahan".
        $customTemplates = [];
        try {
            $cStmt = $pdo->prepare(
                'SELECT id_template, kode_dokumen, nama_dokumen, fase
                 FROM pengadaan_template
                 WHERE is_custom = 1 AND kategori = ?
                 ORDER BY urutan ASC, id_template ASC'
            );
            $cStmt->execute([(string) ($kontrak['kategori_pengadaan'] ?? '')]);
            $customTemplates = $cStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            $customTemplates = [];
        }

        $hasUnnumberedPokok = false;
        foreach ($pokokRows as $pr) {
            if ($pr['is_numbered'] && $pr['nomor_dokumen'] === '' && !$pr['has_pdf']) {
                $hasUnnumberedPokok = true;
                break;
            }
        }

        $this->render('pengadaan/kontrak_detail', [
            'pageTitle' => (string) ($kontrak['nomor_kontrak'] ?: 'Detail Kontrak') . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Detail Paket Kontrak',
            'breadcrumb' => 'Pengadaan / Paket Kontrak / Detail',
            'settings' => $settings,
            'kontrak' => $kontrak,
            'isDeleted' => $isDeleted,
            'canManageDeleted' => $canAdmin,
            'canDeletePdf' => $canAdmin,
            'pokokRows' => $pokokRows,
            'terminGroups' => $terminGroups,
            'allDocRows' => $allDocRows,
            'riwayatList' => $riwayatList,
            'phaseTimeline' => $phaseTimeline,
            'dataWarnings' => $dataWarnings,
            'customTemplates' => $customTemplates,
            'hasUnnumberedPokok' => $hasUnnumberedPokok,
            'extraScripts' => [
                'js/pengadaan_detail.js',
                'js/pengadaan_foto.js',
            ],
        ], 'app');
    }

    public function dibatalkan(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $deletedList = (new PengadaanKontrakModel($pdo))->allDeleted();
        $canManage = AuthHelper::role() === 'administrator';

        $this->render('pengadaan/kontrak_dibatalkan', [
            'pageTitle' => 'Paket Kontrak Dibatalkan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Paket Kontrak Dibatalkan',
            'breadcrumb' => 'Pengadaan / Paket Kontrak / Dibatalkan',
            'settings' => $settings,
            'deletedList' => $deletedList,
            'canManage' => $canManage,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        try {
            $newId = (new PengadaanKontrakModel(Database::pdo()))->create($_POST, AuthHelper::id());
            $this->clearOldInput();
            $pesanSukses = 'Paket kontrak berhasil dibuat.';
            if ((string) ($_POST['auto_provision_all'] ?? '') === '1' && $newId > 0) {
                try {
                    $res = PengadaanPenomoranService::autoProvisionAll($newId, AuthHelper::id(), false);
                    if (!empty($res['status'])) {
                        $pesanSukses .= ' ' . (int) ($res['total_allocated'] ?? 0) . ' nomor dokumen pokok dialokasikan otomatis.';
                    } else {
                        $pesanSukses .= ' Alokasi nomor otomatis belum berhasil: ' . (string) ($res['message'] ?? 'lengkapi data terlebih dahulu');
                    }
                } catch (Throwable $e) {
                    error_log('autoProvisionAll after store: ' . $e->getMessage());
                    $pesanSukses .= ' Paket tersimpan, namun alokasi nomor otomatis dapat dilakukan manual di halaman detail.';
                }
            }
            $this->flash('success', $pesanSukses, 'Berhasil');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $newId));
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->saveOldInput($_POST);
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            $this->saveOldInput($_POST);
            error_log('PengadaanKontrakController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan paket kontrak.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_form'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID paket kontrak tidak valid.', 'Tidak Valid');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak'));
        }

        try {
            $result = (new PengadaanKontrakModel(Database::pdo()))->update($id, $_POST, AuthHelper::id());
            $this->clearOldInput();

            $parts = ['Paket kontrak berhasil diperbarui.'];
            if (!empty($result['disinkron'])) {
                $parts[] = count($result['disinkron']) . ' dokumen disinkronkan (' . implode(', ', $result['disinkron']) . ').';
            }
            if (!empty($result['dibersihkan'])) {
                $parts[] = count($result['dibersihkan']) . ' dokumen tidak berlaku diarsipkan ke riwayat (' . implode(', ', $result['dibersihkan']) . ').';
            }

            $this->flash('success', implode(' ', $parts), 'Tersimpan');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $id));
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->saveOldInput($_POST);
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            $this->saveOldInput($_POST);
            error_log('PengadaanKontrakController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui paket kontrak.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_form&id=' . $id));
    }

    public function softDelete(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $alasan = (string) ($_POST['alasan_hapus'] ?? $_POST['alasan'] ?? '');

        try {
            if ($id > 0 && (new PengadaanKontrakModel(Database::pdo()))->softDelete($id, $alasan, AuthHelper::id())) {
                $this->flash('success', 'Paket kontrak dibatalkan. Nomor surat dan arsip tetap tersimpan dan dapat dipulihkan.', 'Dibatalkan');
            } else {
                $this->flash('error', 'Paket kontrak tidak ditemukan atau sudah dibatalkan.', 'Tidak Ditemukan');
            }
        } catch (Throwable $e) {
            error_log('PengadaanKontrakController::softDelete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat membatalkan paket kontrak.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak'));
    }

    public function restore(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;

        try {
            if ($id > 0 && (new PengadaanKontrakModel(Database::pdo()))->restore($id)) {
                $this->flash('success', 'Paket kontrak berhasil dipulihkan.', 'Dipulihkan');
                $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_detail&id=' . $id));
            }
            $this->flash('error', 'Paket kontrak tidak ditemukan atau tidak berstatus dibatalkan.', 'Tidak Ditemukan');
        } catch (Throwable $e) {
            error_log('PengadaanKontrakController::restore error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memulihkan paket kontrak.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_dibatalkan'));
    }

    public function purge(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_kontrak']) ? (int) $_POST['id_kontrak'] : 0;
        $releaseNumbers = (string) ($_POST['lepas_nomor'] ?? '') === '1';

        try {
            $hasil = $id > 0 ? (new PengadaanKontrakModel(Database::pdo()))->purge($id, $releaseNumbers) : null;
            if (is_array($hasil)) {
                $nomor = $hasil['nomor_kontrak'] !== '' ? $hasil['nomor_kontrak'] : ('#' . $hasil['id_kontrak']);
                $pesan = "Paket {$nomor} dihapus permanen beserta {$hasil['berkas_dihapus']} berkas fisik.";
                $dilepas = is_array($hasil['nomor_dilepas'] ?? null) ? $hasil['nomor_dilepas'] : [];
                if ($dilepas !== []) {
                    $pesan .= ' ' . count($dilepas) . ' nomor surat dilepas ke status Belum Dipakai (' . implode(', ', $dilepas) . ').';
                } else {
                    $pesan .= " Nomor di buku penomoran tetap tercatat 'sudah'.";
                }
                $this->flash('success', $pesan, 'Terhapus Permanen');
            } else {
                $this->flash('error', 'Hanya paket kontrak berstatus dibatalkan yang dapat dihapus permanen.', 'Ditolak');
            }
        } catch (Throwable $e) {
            error_log('PengadaanKontrakController::purge error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus permanen paket kontrak.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_kontrak_dibatalkan'));
    }

    /**
     * @param array<string, mixed> $post
     */
    private function saveOldInput(array $post): void
    {
        unset($post['_csrf'], $post['csrf_token']);
        $_SESSION[self::OLD_INPUT_KEY] = $post;
    }

    /**
     * @return array<string, mixed>
     */
    private function consumeOldInput(): array
    {
        $old = $_SESSION[self::OLD_INPUT_KEY] ?? [];
        unset($_SESSION[self::OLD_INPUT_KEY]);
        return is_array($old) ? $old : [];
    }

    private function clearOldInput(): void
    {
        unset($_SESSION[self::OLD_INPUT_KEY]);
    }
}
