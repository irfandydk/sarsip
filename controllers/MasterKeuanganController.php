<?php
declare(strict_types=1);

final class MasterKeuanganController extends Controller
{
    public const TABS = ['sbu', 'mak', 'dipa'];

    public function index(?string $forcedTab = null): void
    {
        $pdo = Database::pdo();
        $user = AuthHelper::user();
        if (
            !PermissionService::can($user, 'master', 'view')
            && !PermissionService::can($user, 'keuangan', 'view')
        ) {
            Router::renderError(403, 'Akses Ditolak', 'Akun Anda tidak memiliki izin membuka Master Keuangan.', false);
            return;
        }

        $rawTab = strtolower(trim((string) ($forcedTab ?? $_GET['tab'] ?? 'sbu')));
        $activeTab = in_array($rawTab, self::TABS, true) ? $rawTab : 'sbu';

        if ($activeTab === 'sbu') {
            (new MasterSbuController())->index(true);
            return;
        }
        if ($activeTab === 'mak') {
            (new MasterMakController())->index(true);
            return;
        }

        $settings = (new AppSettingModel($pdo))->get();
        $dipaList = (new MasterDipaModel($pdo))->all();
        $pejabatList = (new PejabatModel($pdo))->all(false);
        $activeYear = YearContextHelper::activeYear();

        $this->render('keuangan/master_keuangan', [
            'pageTitle' => 'Master Keuangan (DIPA) — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Keuangan',
            'breadcrumb' => 'Master Data / Keuangan / DIPA & Penomoran',
            'settings' => $settings,
            'activeTab' => 'dipa',
            'dipaList' => $dipaList,
            'pejabatList' => $pejabatList,
            'activeYear' => $activeYear,
            'defaultTahun' => $activeYear > 0 ? $activeYear : YearContextHelper::currentYearWita(),
        ], 'app');
    }

    public function storeDipa(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        try {
            (new MasterDipaModel(Database::pdo()))->create($_POST);
            $this->flash('success', 'Data DIPA Tahun Anggaran baru berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterKeuanganController::storeDipa error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan data DIPA.', 'Gagal Menyimpan');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=dipa'));
    }

    public function updateDipa(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_dipa']) ? (int) $_POST['id_dipa'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID DIPA tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=dipa'));
        }

        try {
            (new MasterDipaModel(Database::pdo()))->update($id, $_POST);
            $this->flash('success', 'Data DIPA berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterKeuanganController::updateDipa error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui data DIPA.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=dipa'));
    }

    public function deleteDipa(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_dipa']) ? (int) $_POST['id_dipa'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID DIPA tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=dipa'));
        }

        try {
            (new MasterDipaModel(Database::pdo()))->delete($id);
            $this->flash('success', 'Data DIPA berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            error_log('MasterKeuanganController::deleteDipa error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus data DIPA.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=master_keuangan&tab=dipa'));
    }
}
