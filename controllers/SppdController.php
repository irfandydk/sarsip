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

        $penomoranList = $penomoranModel->listForSptSelect();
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

        try {
            $tripData = $this->extractTripFromPost($_POST);
            $pesertaRows = $this->extractPesertaFromPost($_POST);
            $idSppd = $sppdModel->saveWithPeserta($tripData, $pesertaRows, $userId, false);
            $saved = $sppdModel->findDetail($idSppd);

            $this->flash('success', 'Perjalanan dinas berhasil disimpan dengan perhitungan biaya terverifikasi server.', 'Tersimpan');
            if ($saved !== null && (string) $saved['status'] !== 'batal' && !empty($saved['id_mak'])) {
                $exclude = in_array((string) $saved['status'], ['aktif', 'selesai'], true) ? $idSppd : null;
                $warning = $sppdModel->checkPaguWarning((int) $saved['id_mak'], (float) $saved['total_biaya'], $exclude);
                if ($warning !== null) {
                    $this->flash('warning', (string) $warning['message'], 'Peringatan Pagu');
                }
            }

            $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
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
        $isAdminOverride = ($user !== null && ($user['role'] ?? '') === 'administrator' && ($_POST['admin_override'] ?? '') === '1');

        try {
            $tripData = $this->extractTripFromPost($_POST);
            $tripData['id_sppd'] = $idSppd;
            $pesertaRows = $this->extractPesertaFromPost($_POST);

            $sppdModel->saveWithPeserta($tripData, $pesertaRows, AuthHelper::id(), $isAdminOverride);
            $saved = $sppdModel->findDetail($idSppd);

            $this->flash('success', 'Perubahan perjalanan dinas berhasil disimpan.', 'Diperbarui');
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
                Router::renderError(403, 'Perjalanan Dinas Terkunci', $e->getMessage());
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
            $ok = (new SppdModel(Database::pdo()))->updateStatus($idSppd, $status, $isAdminOverride);
            if (!$ok) {
                $this->flash('error', 'Data perjalanan dinas tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=sppd_list'));
            }
            $label = SppdModel::STATUS_LABELS[$status] ?? $status;
            $this->flash('success', "Status perjalanan dinas diubah menjadi {$label}.", 'Status Diperbarui');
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

    public function generateSptjm(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;
        if ($idSppd <= 0) {
            $this->flash('error', 'ID perjalanan dinas tidak valid.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=sppd_list'));
        }

        $overrides = [];
        foreach (['penerima', 'uraian', 'tgl_sptjm', 'ppn', 'pph'] as $key) {
            if (array_key_exists($key, $_POST) && trim((string) $_POST[$key]) !== '') {
                $overrides[$key] = (string) $_POST[$key];
            }
        }

        try {
            $sptjm = (new SptjmModel(Database::pdo()))->generateForSppd($idSppd, AuthHelper::id(), $overrides);
            $this->flash(
                'success',
                'SPTJM berhasil diterbitkan dengan nomor ' . $sptjm['nomor_sptjm'] . '. Perjalanan dinas kini terkunci untuk staf keuangan.',
                'SPTJM Diterbitkan'
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Penerbitan SPTJM Ditolak');
        } catch (Throwable $e) {
            error_log('SppdController::generateSptjm error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menerbitkan SPTJM.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=sppd_detail&id=' . $idSppd));
    }

    public function updateSptjm(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $idSptjm = isset($_POST['id_sptjm']) ? (int) $_POST['id_sptjm'] : 0;
        $idSppd = isset($_POST['id_sppd']) ? (int) $_POST['id_sppd'] : 0;

        $data = [];
        foreach (['penerima', 'uraian', 'ppn', 'pph'] as $key) {
            if (array_key_exists($key, $_POST)) {
                $data[$key] = (string) $_POST[$key];
            }
        }

        try {
            $updated = (new SptjmModel(Database::pdo()))->update($idSptjm, $data);
            $idSppd = (int) $updated['id_sppd'];
            $this->flash('success', 'Data pajak/uraian SPTJM berhasil diperbarui tanpa mengubah nomor dan jumlah bruto.', 'SPTJM Diperbarui');
        } catch (InvalidArgumentException|RuntimeException $e) {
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
            'id_penomoran' => (int) ($post['id_penomoran'] ?? 0) ?: null,
            'nomor_spt' => (string) ($post['nomor_spt'] ?? ''),
            'nomor_spd' => (string) ($post['nomor_spd'] ?? ''),
            'tgl_spt' => (string) ($post['tgl_spt'] ?? ''),
            'dasar_spt' => (string) ($post['dasar_spt'] ?? ''),
            'tembusan_spt' => (string) ($post['tembusan_spt'] ?? ''),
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
            'id_pejabat_spt' => (int) ($post['id_pejabat_spt'] ?? 0) ?: null,
            'id_pejabat_ppk' => (int) ($post['id_pejabat_ppk'] ?? 0) ?: null,
            'id_pejabat_bendahara' => (int) ($post['id_pejabat_bendahara'] ?? 0) ?: null,
            'keterangan_lain' => (string) ($post['keterangan_lain'] ?? ''),
        ];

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
            $rows[] = [
                'id_pegawai' => $idPeg,
                'peran' => (string) ($entry['peran'] ?? 'pengikut'),
                'nomor_spd_peserta' => (string) ($entry['nomor_spd_peserta'] ?? ''),
                'ikut_biaya' => $ikutBiaya,
                'id_sbu_tarif' => (int) ($entry['id_sbu_tarif'] ?? 0) ?: null,
                'jumlah_hari' => $entry['jumlah_hari'] ?? '',
                'jumlah_malam' => $entry['jumlah_malam'] ?? 0,
                'uang_harian_satuan' => $entry['uang_harian_satuan'] ?? 0,
                'biaya_penginapan' => $entry['biaya_penginapan'] ?? 0,
                'biaya_transport' => $entry['biaya_transport'] ?? 0,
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
        $hasSptjm = ($trip['sptjm'] !== null);
        $peserta = is_array($trip['peserta'] ?? null) ? $trip['peserta'] : [];
        $utamaId = 0;
        foreach ($peserta as $p) {
            if (($p['peran'] ?? '') === 'utama') {
                $utamaId = (int) $p['id_peserta'];
                break;
            }
        }

        $cards = [
            [
                'doc_type' => 'sppd_spt',
                'sub_id' => 0,
                'title' => 'Surat Perintah Tugas (SPT)',
                'subtitle' => 'Dokumen dasar penugasan personil (A4 Portrait)',
                'requires_sptjm' => false,
            ],
        ];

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
            $cards[] = [
                'doc_type' => 'sppd_rincian_biaya',
                'sub_id' => $utamaId,
                'title' => 'Rincian Biaya Perjalanan Dinas',
                'subtitle' => 'Lampiran rincian & kuitansi pegawai utama',
                'requires_sptjm' => false,
            ];
            if (count($peserta) > 1) {
                $cards[] = [
                    'doc_type' => 'sppd_rincian_biaya',
                    'sub_id' => 0,
                    'title' => 'Daftar Nominatif Gabungan',
                    'subtitle' => 'Rekap rincian biaya seluruh peserta yang ikut biaya',
                    'requires_sptjm' => false,
                ];
            }
        } else {
            $cards[] = [
                'doc_type' => 'sppd_spd_kolektif',
                'sub_id' => 0,
                'title' => 'SPD Kolektif',
                'subtitle' => 'Lampiran SPD kolektif seluruh peserta (Landscape)',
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
                'title' => 'Daftar Nominatif Gabungan',
                'subtitle' => 'Rekap rincian biaya seluruh peserta yang ikut biaya',
                'requires_sptjm' => false,
            ];
            $cards[] = [
                'doc_type' => 'sppd_rincian_biaya',
                'sub_id' => $utamaId,
                'title' => 'Rincian Biaya Perjalanan Dinas',
                'subtitle' => 'Perhitungan biaya pegawai utama (lainnya di tabel peserta)',
                'requires_sptjm' => false,
            ];
        }

        $cards[] = [
            'doc_type' => 'sppd_sptjm',
            'sub_id' => 0,
            'title' => 'SPTJM',
            'subtitle' => $hasSptjm
                ? 'Nomor: ' . (string) ($trip['sptjm']['nomor_sptjm'] ?? '')
                : 'Tersedia setelah status Selesai & SPTJM diterbitkan',
            'requires_sptjm' => true,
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
