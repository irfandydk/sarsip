<?php
declare(strict_types=1);

final class CutiController extends Controller
{
    public function createForm(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $cutiModel = new CutiModel($pdo);
        $pegawaiList = (new PegawaiModel($pdo))->all();
        $pejabatList = (new PejabatModel($pdo))->all(true);
        $jenisList = $cutiModel->jenisAll();
        $liburDates = (new HariLiburModel($pdo))->allDates();
        $today = date('Y-m-d');
        $nextNomor = $cutiModel->previewNextNomor($today);
        $tahunIni = (int) date('Y');

        $saldoMap = [];
        foreach ($pegawaiList as $peg) {
            $pid = (int) $peg['id_pegawai'];
            $saldo = $cutiModel->readSaldo($pid, $tahunIni);
            $mk = CutiModel::hitungMasaKerja(
                isset($peg['tmt_cpns']) ? (string) $peg['tmt_cpns'] : null,
                isset($peg['nip']) ? (string) $peg['nip'] : null,
                $today
            );
            $saldoMap[$pid] = [
                'sisa_n2' => $saldo['sisa_n2'],
                'sisa_n1' => $saldo['sisa_n1'],
                'sisa_n' => $saldo['sisa_n'],
                'total' => $saldo['sisa_n2'] + $saldo['sisa_n1'] + $saldo['sisa_n'],
                'mk_tahun' => $mk['tahun'],
                'mk_bulan' => $mk['bulan'],
                'mk_label' => $mk['label'],
                'unit_kerja' => (string) ($peg['unit_kerja'] ?? ''),
                'jabatan' => (string) ($peg['jabatan'] ?? ''),
                'no_hp' => (string) ($peg['no_hp'] ?? ''),
            ];
        }

        $this->render('kepegawaian/input_cuti', [
            'pageTitle' => 'Input Permohonan Cuti — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Input Permohonan Cuti',
            'breadcrumb' => 'Kepegawaian / Formulir Pengajuan Baru',
            'settings' => $settings,
            'pegawaiList' => $pegawaiList,
            'pejabatList' => $pejabatList,
            'jenisList' => $jenisList,
            'liburDates' => $liburDates,
            'nextNomor' => $nextNomor,
            'saldoMap' => $saldoMap,
            'today' => $today,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        try {
            $idCuti = (new CutiModel(Database::pdo()))->create($_POST);
            $this->flash('success', 'Pengajuan cuti berhasil disimpan dengan status Menunggu Persetujuan.', 'Berhasil');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti&highlight=' . $idCuti));
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Menyimpan Cuti');
            $this->redirect(AppUrlHelper::url('?page=input_cuti'));
        } catch (PDOException $e) {
            error_log('CutiController::store PDO error: ' . $e->getMessage());
            $msg = ((string) $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062)
                ? 'Nomor surat cuti sudah digunakan.'
                : 'Terjadi kesalahan basis data saat menyimpan pengajuan cuti.';
            $this->flash('error', $msg, 'Gagal Menyimpan Cuti');
            $this->redirect(AppUrlHelper::url('?page=input_cuti'));
        } catch (Throwable $e) {
            error_log('CutiController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan pengajuan cuti.', 'Gagal Menyimpan Cuti');
            $this->redirect(AppUrlHelper::url('?page=input_cuti'));
        }
    }

    public function editForm(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $cutiModel = new CutiModel($pdo);
        $cuti = $cutiModel->find($id);

        if ($cuti === null) {
            $this->flash('error', 'Data pengajuan cuti tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }

        if ((string) $cuti['status'] === CutiModel::STATUS_APPROVED) {
            $this->flash('warning', 'Pengajuan cuti yang sudah disetujui terkunci dan tidak dapat diedit.', 'Data Terkunci');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }

        $settings = (new AppSettingModel($pdo))->get();
        $pejabatList = (new PejabatModel($pdo))->all(true);
        $jenisList = $cutiModel->jenisAll();
        $liburDates = (new HariLiburModel($pdo))->allDates();
        $tahunCuti = (int) substr((string) $cuti['tgl_mulai'], 0, 4);
        $saldo = $cutiModel->readSaldo((int) $cuti['id_pegawai'], $tahunCuti);

        $this->render('kepegawaian/edit_cuti', [
            'pageTitle' => 'Edit Pengajuan Cuti — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Edit Pengajuan Cuti',
            'breadcrumb' => 'Kepegawaian / Edit Permohonan #' . $id,
            'settings' => $settings,
            'cuti' => $cuti,
            'pejabatList' => $pejabatList,
            'jenisList' => $jenisList,
            'liburDates' => $liburDates,
            'saldo' => $saldo,
        ], 'app');
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_cuti']) ? (int) $_POST['id_cuti'] : 0;
        $cutiModel = new CutiModel(Database::pdo());

        try {
            $ok = $cutiModel->update($id, $_POST);
            if ($ok) {
                $this->flash('success', 'Perubahan pengajuan cuti berhasil disimpan.', 'Tersimpan');
            } else {
                $this->flash('error', 'Data pengajuan cuti tidak ditemukan.', 'Tidak Ditemukan');
            }
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui Cuti');
            $this->redirect(AppUrlHelper::url($id > 0 ? '?page=edit_cuti&id=' . $id : '?page=riwayat_cuti'));
        } catch (PDOException $e) {
            error_log('CutiController::update PDO error: ' . $e->getMessage());
            $this->flash('error', ((int) ($e->errorInfo[1] ?? 0) === 1062) ? 'Nomor surat cuti sudah digunakan.' : 'Terjadi kesalahan basis data saat memperbarui pengajuan cuti.', 'Gagal Memperbarui Cuti');
            $this->redirect(AppUrlHelper::url($id > 0 ? '?page=edit_cuti&id=' . $id : '?page=riwayat_cuti'));
        } catch (Throwable $e) {
            error_log('CutiController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui pengajuan cuti.', 'Gagal Memperbarui Cuti');
            $this->redirect(AppUrlHelper::url($id > 0 ? '?page=edit_cuti&id=' . $id : '?page=riwayat_cuti'));
        }
    }

    public function riwayat(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $cutiModel = new CutiModel($pdo);
        $activeYear = YearContextHelper::resolveYear('tahun');
        $list = $cutiModel->all($activeYear > 0 ? ['tahun' => $activeYear] : []);
        $jenisList = $cutiModel->jenisAll();
        $today = date('Y-m-d');

        $stats = [
            'total' => count($list),
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'hari_ini' => 0,
        ];
        foreach ($list as $row) {
            $st = (string) ($row['status'] ?? 'pending');
            if ($st === CutiModel::STATUS_APPROVED) {
                $stats['approved']++;
                if ((string) $row['tgl_mulai'] <= $today && (string) $row['tgl_selesai'] >= $today) {
                    $stats['hari_ini']++;
                }
            } elseif ($st === CutiModel::STATUS_PENDING) {
                $stats['pending']++;
            } elseif ($st === CutiModel::STATUS_REJECTED) {
                $stats['rejected']++;
            } elseif ($st === CutiModel::STATUS_CANCELLED) {
                $stats['cancelled']++;
            }
        }

        $this->render('kepegawaian/riwayat_cuti', [
            'pageTitle' => 'Riwayat Cuti — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Riwayat & Persetujuan Cuti',
            'breadcrumb' => 'Kepegawaian / Daftar Pengajuan Cuti',
            'settings' => $settings,
            'cutiList' => $list,
            'jenisList' => $jenisList,
            'stats' => $stats,
            'activeYear' => $activeYear,
        ], 'app');
    }

    public function approve(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_cuti']) ? (int) $_POST['id_cuti'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID pengajuan cuti tidak valid.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }

        $storedFile = null;
        $uploaded = $_FILES['file_bukti'] ?? null;
        if (
            is_array($uploaded)
            && (int) ($uploaded['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            && trim((string) ($uploaded['name'] ?? '')) !== ''
        ) {
            try {
                $storedFile = UploadHelper::store(
                    $uploaded,
                    'cuti',
                    ['pdf'],
                    ['application/pdf'],
                    10 * 1024 * 1024
                );
            } catch (Throwable $e) {
                $this->flash('error', 'Gagal mengunggah PDF bukti cuti: ' . $e->getMessage(), 'Upload Gagal');
                $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
            }
        }

        try {
            $model = new CutiModel(Database::pdo());
            $before = $model->find($id);
            $jenis = $before !== null ? $model->findJenis((int) $before['id_jenis']) : null;
            $berkuota = $jenis !== null && (int) ($jenis['kuota_default'] ?? 0) > 0;
            $model->approve($id, $storedFile, AuthHelper::id());
            if (!$berkuota) {
                $msg = 'Pengajuan cuti disetujui (tidak memotong kuota cuti tahunan).';
            } else {
                $msg = $storedFile !== null
                    ? 'Pengajuan cuti disetujui dengan lampiran PDF dan kuota telah dipotong (N-2 → N-1 → N).'
                    : 'Pengajuan cuti disetujui (tanpa lampiran PDF) dan kuota telah dipotong (N-2 → N-1 → N).';
            }
            $this->flash('success', $msg, 'Cuti Disetujui');
        } catch (InvalidArgumentException | RuntimeException $e) {
            if ($storedFile !== null) {
                $target = UPLOADS_DIR . '/cuti/' . basename($storedFile);
                if (is_file($target)) {
                    @unlink($target);
                }
            }
            $this->flash('error', $e->getMessage(), 'Persetujuan Gagal');
        } catch (Throwable $e) {
            error_log('CutiController::approve error: ' . $e->getMessage());
            if ($storedFile !== null) {
                $target = UPLOADS_DIR . '/cuti/' . basename($storedFile);
                if (is_file($target)) {
                    @unlink($target);
                }
            }
            $this->flash('error', 'Terjadi kesalahan saat menyetujui pengajuan cuti.', 'Persetujuan Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
    }

    public function reject(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_cuti']) ? (int) $_POST['id_cuti'] : 0;
        $model = new CutiModel(Database::pdo());
        $old = $model->find($id);
        if ($old === null) {
            $this->flash('error', 'Data pengajuan cuti tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }
        if ((string) ($old['status'] ?? '') !== CutiModel::STATUS_PENDING) {
            $this->flash('error', 'Hanya pengajuan berstatus menunggu yang dapat ditolak.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }
        if ($model->reject($id, AuthHelper::id())) {
            $this->flash('success', 'Pengajuan cuti ditandai Ditolak. Nomor SIC tetap tersimpan sebagai jejak audit.', 'Cuti Ditolak');
        } else {
            $this->flash('error', 'Gagal menolak pengajuan cuti.', 'Gagal');
        }
        $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_cuti']) ? (int) $_POST['id_cuti'] : 0;
        $model = new CutiModel(Database::pdo());
        $old = $model->find($id);

        if ($old === null) {
            $this->flash('error', 'Data pengajuan cuti tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }

        $wasApproved = ((string) $old['status'] === CutiModel::STATUS_APPROVED);

        try {
            $model->delete($id);
            $msg = $wasApproved
                ? 'Cuti yang telah disetujui berhasil dihapus dan kuota cuti telah dikembalikan.'
                : 'Pengajuan cuti berhasil ditolak dan dihapus.';
            $this->flash('success', $msg, 'Terhapus');
        } catch (Throwable $e) {
            $this->flash('error', 'Gagal menghapus pengajuan cuti: ' . $e->getMessage(), 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
    }

    public function rekap(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : (int) date('Y');

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $cutiModel = new CutiModel($pdo);
        $rekapList = $cutiModel->rekapSaldo($tahun);
        $jenisList = $cutiModel->jenisAll();

        $this->render('kepegawaian/rekap_cuti', [
            'pageTitle' => 'Rekap Kuota Cuti ' . $tahun . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Monitoring & Rekap Kuota Cuti',
            'breadcrumb' => 'Kepegawaian / Saldo Cuti Tahun ' . $tahun,
            'settings' => $settings,
            'tahun' => $tahun,
            'tahunList' => $cutiModel->tahunTersedia(),
            'rekapList' => $rekapList,
            'jenisList' => $jenisList,
        ], 'app');
    }

    public function updateSaldo(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $idPegawai = isset($_POST['id_pegawai']) ? (int) $_POST['id_pegawai'] : 0;
        $tahunRaw = trim((string) ($_POST['periode_tahun'] ?? ''));
        $tahunInt = filter_var($tahunRaw, FILTER_VALIDATE_INT);
        $tahun = ($tahunInt !== false && $tahunInt >= 2000 && $tahunInt <= 2100) ? (int) $tahunInt : (int) date('Y');

        $parseSaldo = static function (string $key, int $default) : int {
            $raw = trim((string) ($_POST[$key] ?? ''));
            if ($raw === '') {
                return $default;
            }
            $val = filter_var($raw, FILTER_VALIDATE_INT);
            if ($val === false || $val < 0 || $val > 60) {
                throw new InvalidArgumentException('Nilai saldo cuti harus bilangan bulat 0 s.d. 60.');
            }
            return (int) $val;
        };

        try {
            $sisaN = $parseSaldo('sisa_n', 12);
            $sisaN1 = $parseSaldo('sisa_n1', 0);
            $sisaN2 = $parseSaldo('sisa_n2', 0);
            (new CutiModel(Database::pdo()))->updateSaldo($idPegawai, $tahun, $sisaN, $sisaN1, $sisaN2);
            $this->flash('success', 'Saldo kuota cuti pegawai berhasil diperbarui.', 'Saldo Tersimpan');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui Saldo');
        } catch (Throwable $e) {
            error_log('CutiController::updateSaldo error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui saldo cuti.', 'Gagal Memperbarui Saldo');
        }

        $this->redirect(AppUrlHelper::url('?page=rekap_cuti&tahun=' . $tahun));
    }

    public function laporan(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : (int) date('Y');

        $this->redirect(AppUrlHelper::url('?page=laporan_kepegawaian&tab=cuti&tahun=' . $tahun));
    }

    public function cetakLaporan(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $resolvedYear = YearContextHelper::resolveYear('tahun');
        $tahun = $resolvedYear > 0 ? $resolvedYear : (int) date('Y');

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $laporanList = (new CutiModel($pdo))->laporanTahunan($tahun);

        $this->render('kepegawaian/cetak_laporan_cuti', [
            'pageTitle' => 'Cetak Laporan Cuti ' . $tahun,
            'orientation' => 'landscape',
            'settings' => $settings,
            'tahun' => $tahun,
            'laporanList' => $laporanList,
            'printedAt' => date('Y-m-d'),
        ], 'print');
    }

    public function cetakCuti(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID pengajuan cuti tidak valid.', 'Tidak Valid');
            $this->redirect(AppUrlHelper::url('?page=riwayat_cuti'));
        }

        $this->redirect(AppUrlHelper::url('?page=doc_canvas&doc_type=cuti&ref_id=' . $id . '&sub_id=0'));
    }
}
