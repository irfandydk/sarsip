<?php
declare(strict_types=1);

final class MasterSbuController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $sbuModel = new MasterSbuModel($pdo);

        $sbuList = $sbuModel->all();
        $tahunList = $sbuModel->tahunList();

        $countKota = 0;
        $countUangSaku = 0;
        $countAktif = 0;
        foreach ($sbuList as $row) {
            if (($row['tipe_tarif'] ?? '') === MasterSbuModel::TIPE_JALDIS_KOTA) {
                $countKota++;
            } else {
                $countUangSaku++;
            }
            if ((int) ($row['is_active'] ?? 0) === 1) {
                $countAktif++;
            }
        }

        $this->render('keuangan/master_sbu', [
            'pageTitle' => 'Master SBU (Standar Biaya Umum) — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master SBU (Standar Biaya Umum)',
            'breadcrumb' => 'Keuangan (E-SPPD) / Master Tarif Dua Skema',
            'settings' => $settings,
            'sbuList' => $sbuList,
            'tahunList' => $tahunList,
            'defaultTahun' => SppdModel::currentYearWita(),
            'countKota' => $countKota,
            'countUangSaku' => $countUangSaku,
            'countAktif' => $countAktif,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        try {
            (new MasterSbuModel(Database::pdo()))->create([
                'tipe_tarif' => (string) ($_POST['tipe_tarif'] ?? ''),
                'kategori_kegiatan' => (string) ($_POST['kategori_kegiatan'] ?? ''),
                'nama_tarif' => (string) ($_POST['nama_tarif'] ?? ''),
                'provinsi' => (string) ($_POST['provinsi'] ?? ''),
                'kota_tujuan' => (string) ($_POST['kota_tujuan'] ?? ''),
                'uang_harian' => $_POST['uang_harian'] ?? 0,
                'uang_penginapan' => $_POST['uang_penginapan'] ?? 0,
                'uang_transport' => $_POST['uang_transport'] ?? 0,
                'tahun_anggaran' => $_POST['tahun_anggaran'] ?? SppdModel::currentYearWita(),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->flash('success', 'Tarif SBU baru berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterSbuController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan tarif SBU. Silakan coba kembali.', 'Gagal Menyimpan');
        }

        $this->redirect(AppUrlHelper::url('?page=master_sbu'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_sbu']) ? (int) $_POST['id_sbu'] : 0;
        $model = new MasterSbuModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data tarif SBU tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_sbu'));
        }

        try {
            $model->update($id, [
                'tipe_tarif' => (string) ($_POST['tipe_tarif'] ?? ''),
                'kategori_kegiatan' => (string) ($_POST['kategori_kegiatan'] ?? ''),
                'nama_tarif' => (string) ($_POST['nama_tarif'] ?? ''),
                'provinsi' => (string) ($_POST['provinsi'] ?? ''),
                'kota_tujuan' => (string) ($_POST['kota_tujuan'] ?? ''),
                'uang_harian' => $_POST['uang_harian'] ?? 0,
                'uang_penginapan' => $_POST['uang_penginapan'] ?? 0,
                'uang_transport' => $_POST['uang_transport'] ?? 0,
                'tahun_anggaran' => $_POST['tahun_anggaran'] ?? SppdModel::currentYearWita(),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->flash('success', 'Data tarif SBU berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterSbuController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui tarif SBU. Silakan coba kembali.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=master_sbu'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_sbu']) ? (int) $_POST['id_sbu'] : 0;
        $model = new MasterSbuModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data tarif SBU tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_sbu'));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Data tarif SBU berhasil dihapus.', 'Terhapus');
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('MasterSbuController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus tarif SBU. Silakan coba kembali.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=master_sbu'));
    }
}
