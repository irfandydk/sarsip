<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}

final class SppdController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sppdModel = new SppdModel($pdo);

        $filters = [];
        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? (int) $_GET['tahun'] : 0;
        if ($tahun >= 2000 && $tahun <= 2155) {
            $filters['tahun'] = $tahun;
        }

        $kategori = isset($_GET['kategori']) && in_array((string) $_GET['kategori'], SPPD_KATEGORI, true)
            ? (string) $_GET['kategori']
            : '';
        if ($kategori !== '') {
            $filters['kategori_kegiatan'] = $kategori;
        }

        $jenis = isset($_GET['jenis']) && in_array((string) $_GET['jenis'], SPPD_JENIS, true)
            ? (string) $_GET['jenis']
            : '';
        if ($jenis !== '') {
            $filters['jenis_spd'] = $jenis;
        }

        $status = isset($_GET['status']) && in_array((string) $_GET['status'], SppdModel::STATUS_LIST, true)
            ? (string) $_GET['status']
            : '';
        if ($status !== '') {
            $filters['status'] = $status;
        }

        $trips = $sppdModel->listByFilter($filters);
        $tahunList = $sppdModel->tahunList();

        $totalNominal = 0.0;
        $countDraft = 0;
        $countAktif = 0;
        $countSelesai = 0;
        $countLocked = 0;
        foreach ($trips as $t) {
            $st = (string) ($t['status'] ?? 'draft');
            if ($st === 'draft') {
                $countDraft++;
            } elseif ($st === 'aktif') {
                $countAktif++;
                $totalNominal += (float) ($t['total_biaya'] ?? 0);
            } elseif ($st === 'selesai') {
                $countSelesai++;
                $totalNominal += (float) ($t['total_biaya'] ?? 0);
            }
            if (!empty($t['is_locked'])) {
                $countLocked++;
            }
        }

        $this->render('keuangan/sppd_list', [
            'pageTitle' => 'Daftar Perjalanan Dinas (E-SPPD) — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Perjalanan Dinas (E-SPPD)',
            'breadcrumb' => 'Keuangan (E-SPPD) / Daftar Perjalanan Dinas',
            'settings' => $settings,
            'trips' => $trips,
            'tahunList' => $tahunList,
            'activeTahun' => $tahun,
            'activeKategori' => $kategori,
            'activeJenis' => $jenis,
            'activeStatus' => $status,
            'stats' => [
                'total' => count($trips),
                'draft' => $countDraft,
                'aktif' => $countAktif,
                'selesai' => $countSelesai,
                'locked' => $countLocked,
                'total_serapan' => $totalNominal,
            ],
        ], 'app');
    }

    public function form(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sppdModel = new SppdModel($pdo);
        $penomoranModel = new PenomoranModel($pdo);
        $documentModel = new DocumentModel($pdo);
        $pegawaiModel = new PegawaiModel($pdo);
        $pejabatModel = new PejabatModel($pdo);
        $makModel = new MasterMakModel($pdo);
        $sbuModel = new MasterSbuModel($pdo);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $isEdit = false;
        $trip = null;
        $user = AuthHelper::user();
        $isAdmin = ($user !== null && ($user['role'] ?? '') === 'administrator');

        if ($id > 0) {
            $trip = $sppdModel->findDetail($id);
            if ($trip === null) {
                $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=sppd_list'));
            }
            if (!empty($trip['is_locked']) && !$isAdmin) {
                $this->flash('warning', 'Perjalanan dinas sudah terkunci karena SPTJM telah diterbitkan. Hanya Administrator yang dapat mengubahnya.', 'Terkunci SPTJM');
                $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $id));
            }
            $isEdit = true;
        }

        // Hanya tampilkan Arsip & Penomoran khusus jenis Surat Perintah (SPRIN), plus tautan existing saat edit
        $arsipList = $documentModel->listForSppdSelect(!$isAdmin, true);
        if ($isEdit && !empty($trip['id_doc'])) {
            $linkedDocId = (int) $trip['id_doc'];
            $hasLinkedDoc = false;
            foreach ($arsipList as $docItem) {
                if ((int) $docItem['id_doc'] === $linkedDocId) {
                    $hasLinkedDoc = true;
                    break;
                }
            }
            if (!$hasLinkedDoc) {
                array_unshift($arsipList, [
                    'id_doc' => $linkedDocId,
                    'nomor_surat' => (string) ($trip['nomor_spt'] ?? ''),
                    'tgl_surat' => (string) ($trip['tgl_spt'] ?? ''),
                    'judul' => (string) ($trip['doc_judul'] ?? $trip['maksud_perjalanan'] ?? ''),
                    'kategori' => (string) ($trip['doc_kategori'] ?? 'Surat Perintah'),
                ]);
            }
        }
        $docUsageCounts = $sppdModel->docUsageCounts($isEdit ? $id : null);

        // Hanya tampilkan penomoran belum terarsip khusus jenis Surat Perintah (SPRIN), plus id_penomoran existing saat edit
        $penomoranList = $penomoranModel->listUnused(true);
        if ($isEdit && !empty($trip['id_penomoran'])) {
            $linkedPnId = (int) $trip['id_penomoran'];
            $hasLinkedPn = false;
            foreach ($penomoranList as $pn) {
                if ((int) $pn['id_penomoran'] === $linkedPnId) {
                    $hasLinkedPn = true;
                    break;
                }
            }
            if (!$hasLinkedPn) {
                $linkedPn = $penomoranModel->find($linkedPnId);
                if ($linkedPn !== null) {
                    array_unshift($penomoranList, $linkedPn);
                }
            }
        }
        $usageCounts = $sppdModel->penomoranUsageCounts($isEdit ? $id : null);
        $pegawaiList = $pegawaiModel->all();

        $pejabatList = $pejabatModel->all(true);
        $assignedPejabatIds = $isEdit
            ? array_filter([(int) ($trip['id_pejabat_spt'] ?? 0), (int) ($trip['id_pejabat_ppk'] ?? 0), (int) ($trip['id_pejabat_bendahara'] ?? 0)])
            : [];
        $existingPejabatIds = array_map(static fn (array $r): int => (int) $r['id_pejabat'], $pejabatList);
        foreach ($assignedPejabatIds as $pid) {
            if (!in_array($pid, $existingPejabatIds, true)) {
                $extra = $pejabatModel->find($pid);
                if ($extra !== null) {
                    $pejabatList[] = $extra;
                    $existingPejabatIds[] = $pid;
                }
            }
        }

        $makList = $makModel->all(true);
        if ($isEdit && !empty($trip['id_mak'])) {
            $assignedMakId = (int) $trip['id_mak'];
            $hasMak = false;
            foreach ($makList as $m) {
                if ((int) $m['id_mak'] === $assignedMakId) {
                    $hasMak = true;
                    break;
                }
            }
            if (!$hasMak) {
                $extraMak = $makModel->find($assignedMakId);
                if ($extraMak !== null) {
                    $makList[] = $extraMak;
                }
            }
        }

        // Map realisasi per MAK so client can show live non-blocking warning
        $makSerapanMap = [];
        foreach ($makModel->tahunList() as $yr) {
            foreach ($makModel->serapanByMak((int) $yr) as $sRow) {
                $makSerapanMap[(int) $sRow['id_mak']] = [
                    'pagu' => (float) $sRow['pagu_anggaran'],
                    'serapan' => (float) $sRow['total_serapan'],
                    'tahun' => (int) $sRow['tahun_anggaran'],
                ];
            }
        }

        $sbuKotaList = $sbuModel->all([
            'tipe_tarif' => MasterSbuModel::TIPE_JALDIS_KOTA,
            'is_active' => 1,
        ]);
        $sbuUangSakuList = $sbuModel->all([
            'tipe_tarif' => MasterSbuModel::TIPE_UANG_SAKU,
            'is_active' => 1,
        ]);

        $this->render('keuangan/sppd_form', [
            'pageTitle' => ($isEdit ? 'Edit Perjalanan Dinas' : 'Input Perjalanan Dinas') . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $isEdit ? 'Edit Perjalanan Dinas (E-SPPD)' : 'Input Perjalanan Dinas 1 Pintu',
            'breadcrumb' => 'Keuangan (E-SPPD) / ' . ($isEdit ? 'Edit Perjalanan Dinas' : 'Form Baru'),
            'settings' => $settings,
            'isEdit' => $isEdit,
            'isAdmin' => $isAdmin,
            'trip' => $trip,
            'arsipList' => $arsipList,
            'docUsageCounts' => $docUsageCounts,
            'penomoranList' => $penomoranList,
            'usageCounts' => $usageCounts,
            'pegawaiList' => $pegawaiList,
            'pejabatList' => $pejabatList,
            'makList' => $makList,
            'makSerapanMap' => $makSerapanMap,
            'sbuKotaList' => $sbuKotaList,
            'sbuUangSakuList' => $sbuUangSakuList,
            'todayWita' => SppdModel::todayWita(),
        ], 'app');
    }

    public function detail(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $sppdModel = new SppdModel($pdo);
        $trip = $sppdModel->findDetail($id);

        if ($trip === null) {
            $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=sppd_list'));
        }

        $settings = (new AppSettingModel($pdo))->get();
        $user = AuthHelper::user();
        $isAdmin = ($user !== null && ($user['role'] ?? '') === 'administrator');

        $paguWarning = null;
        if ((string) $trip['status'] !== 'batal' && !empty($trip['id_mak'])) {
            $exclude = in_array((string) $trip['status'], ['aktif', 'selesai'], true) ? $id : null;
            $paguWarning = $sppdModel->checkPaguWarning((int) $trip['id_mak'], (float) $trip['total_biaya'], $exclude);
        }

        $docCards = $this->buildDocumentCards($trip);

        $this->render('keuangan/sppd_detail', [
            'pageTitle' => 'Detail SPPD ' . ($trip['nomor_spt'] ?? '') . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Detail Perjalanan Dinas',
            'breadcrumb' => 'Keuangan (E-SPPD) / Detail / ' . ($trip['nomor_spt'] ?? ''),
            'settings' => $settings,
            'trip' => $trip,
            'isAdmin' => $isAdmin,
            'paguWarning' => $paguWarning,
            'docCards' => $docCards,
            'todayWita' => SppdModel::todayWita(),
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $pdo = Database::pdo();
        $sppdModel = new SppdModel($pdo);
        $userId = AuthHelper::id();
        $user = AuthHelper::user();
        $restrictDocVisibility = ($user === null || ($user['role'] ?? '') !== 'administrator');

        try {
            $tripData = $this->extractTripFromPost($_POST);
            $pesertaRows = $this->extractPesertaFromPost($_POST);
            $idSppd = $sppdModel->saveWithPeserta($tripData, $pesertaRows, $userId, false, $restrictDocVisibility);
            $saved = $sppdModel->findDetail($idSppd);

            if ($saved !== null && ($saved['sptjm'] !== null) && (($tripData['status'] ?? '') === 'selesai')) {
                $this->flash(
                    'success',
                    'Perjalanan dinas berhasil disimpan & SPTJM otomatis terbit dengan nomor ' . (string) $saved['sptjm']['nomor_sptjm'] . '.',
                    'Tersimpan & SPTJM Terbit'
                );
            } else {
                $this->flash('success', 'Perjalanan dinas berhasil disimpan dengan perhitungan biaya terverifikasi server.', 'Tersimpan');
            }
            if ($saved !== null && (string) $saved['status'] !== 'batal' && !empty($saved['id_mak'])) {
                $exclude = in_array((string) $saved['status'], ['aktif', 'selesai'], true) ? $idSppd : null;
                $warning = $sppdModel->checkPaguWarning((int) $saved['id_mak'], (float) $saved['total_biaya'], $exclude);
                if ($warning !== null) {
                    $this->flash('warning', (string) $warning['message'], 'Peringatan Pagu');
                }
            }

            $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
        } catch (RuntimeException $e) {
            if ($e->getCode() === 403) {
                Router::renderError(403, 'Akses Dokumen Ditolak', $e->getMessage());
                return;
            }
            error_log('SppdController::store runtime error: ' . $e->getMessage());
            $this->flash('error', $e->getMessage(), 'Gagal Menyimpan');
            $this->redirect(AppUrlHelper::url('?page=sppd_form'));
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sppd_form'));
        } catch (Throwable $e) {
            error_log('SppdController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan perjalanan dinas. Silakan periksa input Anda.', 'Gagal Menyimpan');
            $this->redirect(AppUrlHelper::url('?page=sppd_form'));
        }
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        if ($idSppd <= 0) {
            $this->flash('error', 'ID perjalanan dinas tidak valid.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sppd_list'));
        }

        $pdo = Database::pdo();
        $sppdModel = new SppdModel($pdo);
        $user = AuthHelper::user();
        $isAdmin = ($user !== null && ($user['role'] ?? '') === 'administrator');
        $isAdminOverride = ($isAdmin && ($_POST['admin_override'] ?? '') === '1');
        $restrictDocVisibility = !$isAdmin;

        try {
            $tripData = $this->extractTripFromPost($_POST);
            $tripData['id_sppd'] = $idSppd;
            $pesertaRows = $this->extractPesertaFromPost($_POST);
            $hadSptjmBefore = $sppdModel->hasSptjm($idSppd);

            $sppdModel->saveWithPeserta($tripData, $pesertaRows, AuthHelper::id(), $isAdminOverride, $restrictDocVisibility);
            $saved = $sppdModel->findDetail($idSppd);

            if (
                !$hadSptjmBefore
                && $saved !== null
                && $saved['sptjm'] !== null
                && (string) ($saved['status'] ?? '') === 'selesai'
            ) {
                $this->flash(
                    'success',
                    'Perubahan perjalanan dinas berhasil disimpan & SPTJM otomatis terbit dengan nomor ' . (string) $saved['sptjm']['nomor_sptjm'] . '.',
                    'Diperbarui & SPTJM Terbit'
                );
            } else {
                $this->flash('success', 'Perubahan perjalanan dinas berhasil disimpan.', 'Diperbarui');
            }
            if ($saved !== null && (string) $saved['status'] !== 'batal' && !empty($saved['id_mak'])) {
                $exclude = in_array((string) $saved['status'], ['aktif', 'selesai'], true) ? $idSppd : null;
                $warning = $sppdModel->checkPaguWarning((int) $saved['id_mak'], (float) $saved['total_biaya'], $exclude);
                if ($warning !== null) {
                    $this->flash('warning', (string) $warning['message'], 'Peringatan Pagu');
                }
            }

            $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
        } catch (RuntimeException $e) {
            if ($e->getCode() === 403) {
                $heading = str_contains($e->getMessage(), 'dokumen arsip privat')
                    ? 'Akses Dokumen Ditolak'
                    : 'Perjalanan Dinas Terkunci';
                Router::renderError(403, $heading, $e->getMessage());
                return;
            }
            error_log('SppdController::update runtime error: ' . $e->getMessage());
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui');
            $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sppd_form&id=' . $idSppd));
        } catch (Throwable $e) {
            error_log('SppdController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui perjalanan dinas.', 'Gagal Memperbarui');
            $this->redirect(AppUrlHelper::url('?page=sppd_form&id=' . $idSppd));
        }
    }

    public function updateStatus(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $status = strtolower(trim((string) ($_POST['status'] ?? '')));
        $user = AuthHelper::user();
        $isAdminOverride = ($user !== null && ($user['role'] ?? '') === 'administrator' && ($_POST['admin_override'] ?? '') === '1');

        try {
            $pdo = Database::pdo();
            $ok = (new SppdModel($pdo))->updateStatus($idSppd, $status, $isAdminOverride, AuthHelper::id());
            if (!$ok) {
                $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=sppd_list'));
            }
            $label = SppdModel::STATUS_LABELS[$status] ?? $status;
            if ($status === 'selesai') {
                $sptjm = (new SptjmModel($pdo))->findBySppd($idSppd);
                if ($sptjm !== null) {
                    $this->flash(
                        'success',
                        "Status perjalanan dinas diubah menjadi {$label} dan SPTJM otomatis diterbitkan dengan nomor {$sptjm['nomor_sptjm']}.",
                        'Selesai & SPTJM Terbit'
                    );
                } else {
                    $this->flash('success', "Status perjalanan dinas diubah menjadi {$label}.", 'Status Diperbarui');
                }
            } else {
                $this->flash('success', "Status perjalanan dinas diubah menjadi {$label}.", 'Status Diperbarui');
            }
        } catch (RuntimeException $e) {
            if ($e->getCode() === 403) {
                Router::renderError(403, 'Perjalanan Dinas Terkunci', $e->getMessage());
                return;
            }
            $this->flash('error', $e->getMessage(), 'Gagal Mengubah Status');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('SppdController::updateStatus error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengubah status perjalanan dinas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $user = AuthHelper::user();
        $isAdminOverride = ($user !== null && ($user['role'] ?? '') === 'administrator' && ($_POST['admin_override'] ?? '') === '1');

        try {
            $ok = (new SppdModel(Database::pdo()))->delete($idSppd, $isAdminOverride);
            if (!$ok) {
                $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
            } else {
                $this->flash('success', 'Data perjalanan dinas berhasil dihapus.', 'Terhapus');
            }
        } catch (RuntimeException $e) {
            if ($e->getCode() === 403) {
                Router::renderError(403, 'Perjalanan Dinas Terkunci', $e->getMessage());
                return;
            }
            $this->flash('error', $e->getMessage(), 'Gagal Menghapus');
            $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
        } catch (Throwable $e) {
            error_log('SppdController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus perjalanan dinas.', 'Gagal Menghapus');
            $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
        }

        $this->redirect(AppUrlHelper::url('?page=sppd_list'));
    }

    public function updateSptjm(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSptjm = isset($_POST['id_sptjm']) ? (int) $_POST['id_sptjm'] : 0;
        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        $user = AuthHelper::user();
        $isAdmin = ($user !== null && ($user['role'] ?? '') === 'administrator');
        $isAdminOverride = ($isAdmin && ($_POST['admin_override'] ?? '') === '1');

        $pdo = Database::pdo();
        $sppdModel = new SppdModel($pdo);
        $sptjmModel = new SptjmModel($pdo);

        try {
            $sptjm = null;
            if ($idSptjm > 0) {
                $sptjm = $sptjmModel->find($idSptjm);
                if ($sptjm !== null && $idSppd <= 0) {
                    $idSppd = (int) $sptjm['id_sppd'];
                }
            } elseif ($idSppd > 0) {
                $sptjm = $sptjmModel->findBySppd($idSppd);
            }

            if ($idSppd <= 0) {
                throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
            }

            $trip = $sppdModel->findDetail($idSppd);
            if ($trip === null) {
                throw new InvalidArgumentException('Data perjalanan dinas tidak ditemukan.');
            }

            $isLocked = !empty($trip['is_locked']) || ($sptjm !== null);

            if ($isLocked) {
                if (!$isAdminOverride) {
                    Router::renderError(
                        403,
                        'SPTJM Terkunci',
                        'Perjalanan dinas sudah terkunci karena status Selesai / SPTJM telah diterbitkan. Hanya Administrator dengan override eksplisit yang dapat memperbarui SPTJM.'
                    );
                    return;
                }
                if ($sptjm === null) {
                    throw new InvalidArgumentException('Data SPTJM belum ditemukan untuk diperbarui.');
                }

                // Never pass jumlah from POST — keep gross jumlah & nomor_sptjm immutable
                $lockedData = [];
                if (array_key_exists('sptjm_penerima', $_POST)) {
                    $lockedData['penerima'] = (string) $_POST['sptjm_penerima'];
                } elseif (array_key_exists('penerima', $_POST)) {
                    $lockedData['penerima'] = (string) $_POST['penerima'];
                }
                if (array_key_exists('sptjm_uraian', $_POST)) {
                    $lockedData['uraian'] = (string) $_POST['sptjm_uraian'];
                } elseif (array_key_exists('uraian', $_POST)) {
                    $lockedData['uraian'] = (string) $_POST['uraian'];
                }
                if (array_key_exists('sptjm_ppn', $_POST)) {
                    $lockedData['ppn'] = (string) $_POST['sptjm_ppn'];
                } elseif (array_key_exists('ppn', $_POST)) {
                    $lockedData['ppn'] = (string) $_POST['ppn'];
                }
                if (array_key_exists('sptjm_pph', $_POST)) {
                    $lockedData['pph'] = (string) $_POST['sptjm_pph'];
                } elseif (array_key_exists('pph', $_POST)) {
                    $lockedData['pph'] = (string) $_POST['pph'];
                }

                $updated = $sptjmModel->update((int) $sptjm['id_sptjm'], $lockedData);
                $idSppd = (int) $updated['id_sppd'];
                $this->flash('success', 'Data pajak/uraian SPTJM berhasil diperbarui tanpa mengubah nomor dan jumlah bruto.', 'SPTJM Diperbarui');
            } else {
                $draftData = [];
                foreach (['penerima' => 'sptjm_penerima', 'uraian' => 'sptjm_uraian', 'ppn' => 'sptjm_ppn', 'pph' => 'sptjm_pph', 'tgl_sptjm' => 'sptjm_tgl'] as $legacyKey => $newKey) {
                    if (array_key_exists($newKey, $_POST)) {
                        $draftData[$newKey] = (string) $_POST[$newKey];
                    } elseif (array_key_exists($legacyKey, $_POST)) {
                        $draftData[$newKey] = (string) $_POST[$legacyKey];
                    }
                }
                $sppdModel->updateSptjmDraft($idSppd, $draftData);
                $this->flash('success', 'Parameter draf SPTJM berhasil disimpan. Nomor resmi akan terbit otomatis saat status Selesai.', 'Draf SPTJM Disimpan');
            }
        } catch (RuntimeException $e) {
            if ($e->getCode() === 403) {
                Router::renderError(403, 'SPTJM Terkunci', $e->getMessage());
                return;
            }
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('SppdController::updateSptjm error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui SPTJM.', 'Gagal');
        }

        $target = $idSppd > 0 ? '?page=sppd_detail&id=' . $idSppd : '?page=sppd_list';
        $this->redirect(AppUrlHelper::url($target));
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private function extractTripFromPost(array $post): array
    {
        $trip = [
            'jenis_spd' => (string) ($post['jenis_spd'] ?? ''),
            'kategori_kegiatan' => (string) ($post['kategori_kegiatan'] ?? ''),
            'id_doc' => (int) ($post['id_doc'] ?? 0) ?: null,
            'id_penomoran' => (int) ($post['id_penomoran'] ?? 0) ?: null,
            'nomor_spt' => (string) ($post['nomor_spt'] ?? ''),
            'nomor_spd' => (string) ($post['nomor_spd'] ?? ''),
            'tgl_spt' => (string) ($post['tgl_spt'] ?? ''),
            'lembar_ke' => (string) ($post['lembar_ke'] ?? ''),
            'kode_no' => (string) ($post['kode_no'] ?? ''),
            'maksud_perjalanan' => (string) ($post['maksud_perjalanan'] ?? ''),
            'alat_angkutan' => (string) ($post['alat_angkutan'] ?? ''),
            'tempat_berangkat' => (string) ($post['tempat_berangkat'] ?? ''),
            'tempat_tujuan' => (string) ($post['tempat_tujuan'] ?? ''),
            'id_sbu_kota' => (int) ($post['id_sbu_kota'] ?? 0) ?: null,
            'tgl_berangkat' => (string) ($post['tgl_berangkat'] ?? ''),
            'tgl_kembali' => (string) ($post['tgl_kembali'] ?? ''),
            'tgl_dikeluarkan' => (string) ($post['tgl_dikeluarkan'] ?? ''),
            'id_mak' => (int) ($post['id_mak'] ?? 0) ?: null,
            'id_pejabat_ppk' => (int) ($post['id_pejabat_ppk'] ?? 0) ?: null,
            'id_pejabat_bendahara' => (int) ($post['id_pejabat_bendahara'] ?? 0) ?: null,
            'keterangan_lain' => (string) ($post['keterangan_lain'] ?? ''),
        ];

        if (array_key_exists('sub_kategori', $post)) {
            $trip['sub_kategori'] = (string) $post['sub_kategori'];
        }

        // Optional SPTJM draft parameters (only include if sent in POST)
        foreach (['sptjm_penerima', 'sptjm_uraian', 'sptjm_ppn', 'sptjm_pph', 'sptjm_tgl'] as $sKey) {
            if (array_key_exists($sKey, $post)) {
                $trip[$sKey] = (string) $post[$sKey];
            }
        }

        // Preserve legacy fields only if explicitly posted
        foreach (['dasar_spt', 'tembusan_spt'] as $lKey) {
            if (array_key_exists($lKey, $post)) {
                $trip[$lKey] = (string) $post[$lKey];
            }
        }
        if (array_key_exists('id_pejabat_spt', $post)) {
            $trip['id_pejabat_spt'] = (int) $post['id_pejabat_spt'] ?: null;
        }

        // Explicitly do NOT copy total_biaya or lama_hari from POST — always calculated server-side
        if (isset($post['status']) && trim((string) $post['status']) !== '') {
            $trip['status'] = (string) $post['status'];
        }
        return $trip;
    }

    /**
     * @param array<string, mixed> $post
     * @return array<int, array<string, mixed>>
     */
    private function extractPesertaFromPost(array $post): array
    {
        $raw = $post['peserta'] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $rows = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $idPeg = (int) ($entry['id_pegawai'] ?? 0);
            if ($idPeg <= 0) {
                continue;
            }
            // HTML checkbox unchecked omits ikut_biaya key -> treat as 0
            $ikutBiaya = isset($entry['ikut_biaya']) && (string) $entry['ikut_biaya'] === '1' ? 1 : 0;
            $transportRincian = [];
            if (isset($entry['transport_rincian']) && is_array($entry['transport_rincian'])) {
                foreach ($entry['transport_rincian'] as $leg) {
                    if (!is_array($leg)) {
                        continue;
                    }
                    $transportRincian[] = [
                        'rute' => (string) ($leg['rute'] ?? ''),
                        'tanggal' => (string) ($leg['tanggal'] ?? ''),
                        'nominal' => $leg['nominal'] ?? 0,
                    ];
                }
            }

            $rows[] = [
                'id_pegawai' => $idPeg,
                'peran' => (string) ($entry['peran'] ?? 'pengikut'),
                'nomor_spd_peserta' => (string) ($entry['nomor_spd_peserta'] ?? ''),
                'ikut_biaya' => $ikutBiaya,
                'id_sbu_tarif' => (int) ($entry['id_sbu_tarif'] ?? 0) ?: null,
                'jumlah_hari' => $entry['jumlah_hari'] ?? '',
                'jumlah_malam' => $entry['jumlah_malam'] ?? 0,
                'uang_harian_satuan' => $entry['uang_harian_satuan'] ?? 0,
                'tgl_uang_harian' => (string) ($entry['tgl_uang_harian'] ?? ''),
                'penginapan_satuan' => $entry['penginapan_satuan'] ?? 0,
                'biaya_penginapan' => $entry['biaya_penginapan'] ?? 0,
                'tgl_penginapan' => (string) ($entry['tgl_penginapan'] ?? ''),
                'biaya_transport' => $entry['biaya_transport'] ?? 0,
                'transport_rincian' => $transportRincian,
                'biaya_lain' => $entry['biaya_lain'] ?? 0,
                'no_rekening_snapshot' => (string) ($entry['no_rekening_snapshot'] ?? ''),
                'nama_bank_snapshot' => (string) ($entry['nama_bank_snapshot'] ?? ''),
                'keterangan' => (string) ($entry['keterangan'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Build Word-Canvas document cards matching Mandiri / Kolektif.
     * Gracefully flags cards as unavailable when handler is not yet registered in DocumentCanvasService.
     *
     * @param array<string, mixed> $trip
     * @return array<int, array<string, mixed>>
     */
    private function buildDocumentCards(array $trip): array
    {
        $idSppd = (int) ($trip['id_sppd'] ?? 0);
        $jenis = (string) ($trip['jenis_spd'] ?? 'mandiri');
        $kategori = (string) ($trip['kategori_kegiatan'] ?? 'jaldis_umum');
        $isJaldisUmum = ($kategori === 'jaldis_umum');
        $hasSptjm = ($trip['sptjm'] !== null);
        $peserta = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];
        $utamaId = 0;
        foreach ($peserta as $p) {
            if (($p['peran'] ?? '') === 'utama') {
                $utamaId = (int) $p['id_peserta'];
                break;
            }
        }

        $cards = [];

        if ($jenis === 'mandiri') {
            $cards[] = [
                'doc_type' => 'sppd_mandiri',
                'sub_id' => $utamaId,
                'title' => 'SPPD Mandiri & Visum',
                'subtitle' => count($peserta) > 1
                    ? 'Lembar SPD + visum pegawai utama (pengikut di tabel peserta)'
                    : 'Lembar SPD perorangan dan visum tiba/berangkat',
                'requires_sptjm' => false,
            ];
            if ($isJaldisUmum) {
                $cards[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => $utamaId,
                    'title' => 'Rincian Biaya Perjalanan Dinas',
                    'subtitle' => 'Lampiran rincian & kuitansi pegawai utama (khusus Jaldis Umum)',
                    'requires_sptjm' => false,
                ];
            }
            $cards[] = [
                'doc_type' => 'sppd_rincian_biaya',
                'sub_id' => 0,
                'title' => 'Daftar Nominatif Perjalanan Dinas',
                'subtitle' => 'Format A4 Landscape — rekap peserta yang ikut biaya',
                'requires_sptjm' => false,
            ];
        } else {
            $cards[] = [
                'doc_type' => 'sppd_spd_kolektif',
                'sub_id' => 0,
                'title' => 'SPD Kolektif',
                'subtitle' => 'Lampiran SPD kolektif seluruh peserta (A4 Portrait)',
                'requires_sptjm' => false,
            ];
            $cards[] = [
                'doc_type' => 'sppd_uang_saku',
                'sub_id' => 0,
                'title' => 'Daftar Penerimaan Uang Saku',
                'subtitle' => 'Nominatif peserta yang ikut biaya beserta rekening',
                'requires_sptjm' => false,
            ];
            $cards[] = [
                'doc_type' => 'sppd_rincian_biaya',
                'sub_id' => 0,
                'title' => 'Daftar Nominatif Perjalanan Dinas',
                'subtitle' => 'Format A4 Landscape — rekap peserta yang ikut biaya',
                'requires_sptjm' => false,
            ];
            if ($isJaldisUmum) {
                $cards[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => $utamaId,
                    'title' => 'Rincian Biaya Perjalanan Dinas',
                    'subtitle' => 'Perhitungan biaya pegawai utama (khusus Jaldis Umum)',
                    'requires_sptjm' => false,
                ];
            }
        }

        $cards[] = [
            'doc_type' => 'sppd_sptjm',
            'sub_id' => 0,
            'title' => 'SPTJM',
            'subtitle' => $hasSptjm
                ? 'Nomor: ' . (string) ($trip['sptjm']['nomor_sptjm'] ?? '')
                : 'Pratinjau — nomor resmi terbit otomatis saat Selesai',
            'requires_sptjm' => false,
        ];

        return array_map(static function (array $card) use ($idSppd, $hasSptjm): array {
            $handlerReady = DocumentCanvasService::hasHandler((string) $card['doc_type']);
            $unlockedByData = !$card['requires_sptjm'] || $hasSptjm;
            $card['ready'] = $handlerReady && $unlockedByData;
            $card['handler_ready'] = $handlerReady;
            $card['unlocked'] = $unlockedByData;
            $card['url'] = AppUrlHelper::url(
                '?page=doc_canvas&doc_type=' . rawurlencode((string) $card['doc_type'])
                . '&ref_id=' . $idSppd
                . '&sub_id=' . (int) $card['sub_id']
            );
            return $card;
        }, $cards);
    }
}
