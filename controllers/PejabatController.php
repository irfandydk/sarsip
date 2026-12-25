<?php
declare(strict_types=1);

final class PejabatController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $pejabatList = (new PejabatModel($pdo))->all(false);

        $this->render('admin/pejabat', [
            'pageTitle' => 'Pejabat TTD — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pejabat Penandatangan (TTD)',
            'breadcrumb' => 'Arsip & Persuratan / Master Pejabat TTD',
            'settings' => $settings,
            'pejabatList' => $pejabatList,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $nip = trim((string) ($_POST['nip'] ?? ''));
        $jabatan = trim((string) ($_POST['jabatan'] ?? ''));
        $isActive = (string) ($_POST['is_active'] ?? 'yes');

        if ($nama === '' || $jabatan === '') {
            $this->flash('error', 'Nama lengkap dan jabatan pejabat wajib diisi.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        try {
            (new PejabatModel(Database::pdo()))->create([
                'nama_lengkap' => $nama,
                'nip' => $nip,
                'jabatan' => $jabatan,
                'is_active' => $isActive,
            ]);
            $this->flash('success', 'Data pejabat berhasil ditambahkan.', 'Berhasil');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Menambah Pejabat');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pejabat']) ? (int) $_POST['id_pejabat'] : 0;
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $nip = trim((string) ($_POST['nip'] ?? ''));
        $jabatan = trim((string) ($_POST['jabatan'] ?? ''));
        $isActive = (string) ($_POST['is_active'] ?? 'yes');

        $model = new PejabatModel(Database::pdo());
        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data pejabat tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        if ($nama === '' || $jabatan === '') {
            $this->flash('error', 'Nama lengkap dan jabatan pejabat wajib diisi.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        try {
            $model->update($id, [
                'nama_lengkap' => $nama,
                'nip' => $nip,
                'jabatan' => $jabatan,
                'is_active' => $isActive,
            ]);
            $this->flash('success', 'Data pejabat berhasil diperbarui.', 'Tersimpan');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui Pejabat');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pejabat']) ? (int) $_POST['id_pejabat'] : 0;
        $model = new PejabatModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data pejabat tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        if ($model->isReferenced($id)) {
            $this->flash('error', 'Pejabat ini sedang digunakan sebagai default Pengaturan DIPA atau dokumen perjalanan dinas. Nonaktifkan statusnya atau ubah referensi terlebih dahulu.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Data pejabat berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            $this->flash('error', 'Data pejabat tidak dapat dihapus karena masih digunakan oleh data lain.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
    }
}
