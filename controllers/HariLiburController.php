<?php
declare(strict_types=1);

final class HariLiburController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $activeYear = YearContextHelper::resolveYear('tahun');
        $liburList = (new HariLiburModel($pdo))->all(null);

        $this->render('kepegawaian/hari_libur', [
            'pageTitle' => 'Hari Libur Nasional — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Kalender Hari Libur',
            'breadcrumb' => 'Kepegawaian / Pengaturan Hari Libur Cuti',
            'settings' => $settings,
            'liburList' => $liburList,
            'activeYear' => $activeYear,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        try {
            (new HariLiburModel(Database::pdo()))->create($tanggal, $keterangan);
            $this->flash('success', 'Hari libur berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (PDOException $e) {
            error_log('HariLiburController::store PDO error: ' . $e->getMessage());
            $this->flash('error', ((int) ($e->errorInfo[1] ?? 0) === 1062) ? 'Tanggal hari libur sudah terdaftar.' : 'Terjadi kesalahan basis data saat menyimpan hari libur.', 'Gagal');
        } catch (Throwable $e) {
            error_log('HariLiburController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan hari libur.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=data_hari_libur'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        try {
            $ok = (new HariLiburModel(Database::pdo()))->update($id, $tanggal, $keterangan);
            if ($ok) {
                $this->flash('success', 'Hari libur berhasil diperbarui.', 'Tersimpan');
            } else {
                $this->flash('error', 'Data hari libur tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (PDOException $e) {
            error_log('HariLiburController::update PDO error: ' . $e->getMessage());
            $this->flash('error', ((int) ($e->errorInfo[1] ?? 0) === 1062) ? 'Tanggal hari libur sudah terdaftar.' : 'Terjadi kesalahan basis data saat memperbarui hari libur.', 'Gagal');
        } catch (Throwable $e) {
            error_log('HariLiburController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui hari libur.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=data_hari_libur'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $model = new HariLiburModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data hari libur tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_hari_libur'));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Hari libur berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            error_log('HariLiburController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus hari libur.', 'Gagal');
        }
        $this->redirect(AppUrlHelper::url('?page=data_hari_libur'));
    }
}
