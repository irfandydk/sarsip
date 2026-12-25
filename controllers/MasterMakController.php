<?php
declare(strict_types=1);

final class MasterMakController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $makModel = new MasterMakModel($pdo);

        $defaultYear = SppdModel::currentYearWita();
        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? (int) $_GET['tahun'] : $defaultYear;
        if ($tahun < 2000 || $tahun > 2155) {
            $tahun = $defaultYear;
        }

        $makList = $makModel->all(false);
        $serapanRows = $makModel->serapanByMak($tahun);
        $serapanMap = [];
        $totalPaguTahun = 0.0;
        $totalSerapanTahun = 0.0;
        $overPaguCount = 0;
        foreach ($serapanRows as $row) {
            $serapanMap[(int) $row['id_mak']] = $row;
            if ((int) $row['is_active'] === 1) {
                $totalPaguTahun += (float) $row['pagu_anggaran'];
            }
            $totalSerapanTahun += (float) $row['total_serapan'];
            if (!empty($row['over_pagu'])) {
                $overPaguCount++;
            }
        }

        $tahunList = $makModel->tahunList();
        if (!in_array($tahun, $tahunList, true)) {
            $tahunList[] = $tahun;
            rsort($tahunList);
        }

        $this->render('keuangan/master_mak', [
            'pageTitle' => 'Master Akun / MAK — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Akun / MAK',
            'breadcrumb' => 'Keuangan (E-SPPD) / Master Akun & Pagu Anggaran',
            'settings' => $settings,
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'makList' => $makList,
            'serapanMap' => $serapanMap,
            'totalPaguTahun' => $totalPaguTahun,
            'totalSerapanTahun' => $totalSerapanTahun,
            'overPaguCount' => $overPaguCount,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $tahun = isset($_POST['tahun_anggaran']) && $_POST['tahun_anggaran'] !== ''
            ? (int) $_POST['tahun_anggaran']
            : SppdModel::currentYearWita();

        try {
            (new MasterMakModel(Database::pdo()))->create([
                'kode_akun' => (string) ($_POST['kode_akun'] ?? ''),
                'kode_mak' => (string) ($_POST['kode_mak'] ?? ''),
                'uraian' => (string) ($_POST['uraian'] ?? ''),
                'tahun_anggaran' => $tahun,
                'pagu_anggaran' => $_POST['pagu_anggaran'] ?? 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->flash('success', 'Master Akun/MAK baru berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterMakController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan data Akun/MAK. Silakan coba kembali.', 'Gagal Menyimpan');
        }

        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();
        $this->redirect(AppUrlHelper::url('?page=master_mak&tahun=' . $safeYear));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_mak']) ? (int) $_POST['id_mak'] : 0;
        $tahun = isset($_POST['tahun_anggaran']) && $_POST['tahun_anggaran'] !== ''
            ? (int) $_POST['tahun_anggaran']
            : SppdModel::currentYearWita();
        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();

        $model = new MasterMakModel(Database::pdo());
        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data Akun/MAK tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_mak&tahun=' . $safeYear));
        }

        try {
            $model->update($id, [
                'kode_akun' => (string) ($_POST['kode_akun'] ?? ''),
                'kode_mak' => (string) ($_POST['kode_mak'] ?? ''),
                'uraian' => (string) ($_POST['uraian'] ?? ''),
                'tahun_anggaran' => $tahun,
                'pagu_anggaran' => $_POST['pagu_anggaran'] ?? 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->flash('success', 'Data Akun/MAK berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterMakController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui data Akun/MAK. Silakan coba kembali.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=master_mak&tahun=' . $safeYear));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_mak']) ? (int) $_POST['id_mak'] : 0;
        $tahun = isset($_POST['tahun_redirect']) ? (int) $_POST['tahun_redirect'] : SppdModel::currentYearWita();
        $safeYear = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : SppdModel::currentYearWita();

        $model = new MasterMakModel(Database::pdo());
        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data Akun/MAK tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_mak&tahun=' . $safeYear));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Data Akun/MAK berhasil dihapus.', 'Terhapus');
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('MasterMakController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus data Akun/MAK. Silakan coba kembali.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=master_mak&tahun=' . $safeYear));
    }
}
