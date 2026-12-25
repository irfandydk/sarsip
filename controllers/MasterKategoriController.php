<?php
declare(strict_types=1);

if (!class_exists('NumberingHelper')) {
    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/helpers/NumberingHelper.php';
}

final class MasterKategoriController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $jenisModel = new JenisNaskahModel($pdo);
        $klasModel = new KlasifikasiModel($pdo);

        $rawTab = strtolower(trim((string) ($_GET['tab'] ?? 'jenis')));
        $activeTab = ($rawTab === 'klasifikasi') ? 'klasifikasi' : 'jenis';

        $unitCode = trim((string) ($settings['kode_unit_pencipta'] ?? ''));
        if ($unitCode === '') {
            $unitCode = 'SARKDI';
        }

        $this->render('admin/master_kategori', [
            'pageTitle' => 'Master Jenis Naskah & Klasifikasi — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Jenis Naskah & Klasifikasi Arsip',
            'breadcrumb' => 'Arsip & Persuratan / Master Kategori',
            'settings' => $settings,
            'unitCode' => strtoupper($unitCode),
            'activeTab' => $activeTab,
            'jenisList' => $jenisModel->all(false, false),
            'jenisModel' => $jenisModel,
            'klasifikasiList' => $klasModel->all(),
            'klasPrefixes' => $klasModel->rootPrefixes(),
        ], 'app');
    }

    public function storeJenis(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        try {
            (new JenisNaskahModel(Database::pdo()))->create([
                'nama_jenis' => (string) ($_POST['nama_jenis'] ?? ''),
                'kode_jenis' => (string) ($_POST['kode_jenis'] ?? ''),
                'pola_nomor' => (string) ($_POST['pola_nomor'] ?? ''),
                'butuh_sifat' => isset($_POST['butuh_sifat']) ? 1 : 0,
                'butuh_tujuan' => isset($_POST['butuh_tujuan']) ? 1 : 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->flash('success', 'Jenis naskah baru berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterKategoriController::storeJenis error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan jenis naskah. Silakan coba kembali.', 'Gagal Menyimpan Jenis Naskah');
        }

        $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
    }

    public function updateJenis(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_jenis']) ? (int) $_POST['id_jenis'] : 0;
        $model = new JenisNaskahModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data jenis naskah tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
        }

        try {
            $model->update($id, [
                'nama_jenis' => (string) ($_POST['nama_jenis'] ?? ''),
                'kode_jenis' => (string) ($_POST['kode_jenis'] ?? ''),
                'pola_nomor' => (string) ($_POST['pola_nomor'] ?? ''),
                'butuh_sifat' => isset($_POST['butuh_sifat']) ? 1 : 0,
                'butuh_tujuan' => isset($_POST['butuh_tujuan']) ? 1 : 0,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $this->flash('success', 'Jenis naskah dan pola penomoran berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterKategoriController::updateJenis error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui jenis naskah. Silakan coba kembali.', 'Gagal Memperbarui Jenis Naskah');
        }

        $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
    }

    public function deleteJenis(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_jenis']) ? (int) $_POST['id_jenis'] : 0;
        $model = new JenisNaskahModel(Database::pdo());
        $existing = $model->find($id);

        if ($existing === null) {
            $this->flash('error', 'Data jenis naskah tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
        }

        if ($model->isSystemType((string) $existing['nama_jenis'])) {
            $this->flash('error', 'Jenis naskah bawaan sistem tidak dapat dihapus. Anda dapat mengubah pola nomornya.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
        }

        if ($model->isReferenced($id)) {
            $this->flash('error', 'Jenis naskah tidak dapat dihapus karena sudah dipakai pada arsip atau penomoran surat. Nonaktifkan statusnya sebagai alternatif.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Jenis naskah berhasil dihapus.', 'Terhapus');
        } catch (Throwable) {
            $this->flash('error', 'Gagal menghapus jenis naskah.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=jenis'));
    }

    public function storeKlasifikasi(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        try {
            (new KlasifikasiModel(Database::pdo()))->create([
                'kode' => (string) ($_POST['kode'] ?? ''),
                'nama' => (string) ($_POST['nama'] ?? ''),
                'deskripsi' => (string) ($_POST['deskripsi'] ?? ''),
            ]);
            $this->flash('success', 'Kode klasifikasi arsip berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterKategoriController::storeKlasifikasi error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan klasifikasi arsip. Silakan coba kembali.', 'Gagal Menyimpan Klasifikasi');
        }

        $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi'));
    }

    public function updateKlasifikasi(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_klasifikasi']) ? (int) $_POST['id_klasifikasi'] : 0;
        $model = new KlasifikasiModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data klasifikasi arsip tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi'));
        }

        try {
            $model->update($id, [
                'kode' => (string) ($_POST['kode'] ?? ''),
                'nama' => (string) ($_POST['nama'] ?? ''),
                'deskripsi' => (string) ($_POST['deskripsi'] ?? ''),
            ]);
            $this->flash('success', 'Data klasifikasi arsip berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterKategoriController::updateKlasifikasi error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui klasifikasi arsip. Silakan coba kembali.', 'Gagal Memperbarui Klasifikasi');
        }

        $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi'));
    }

    public function deleteKlasifikasi(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_klasifikasi']) ? (int) $_POST['id_klasifikasi'] : 0;
        $model = new KlasifikasiModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data klasifikasi arsip tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi'));
        }

        if ($model->isReferenced($id)) {
            $this->flash('error', 'Kode klasifikasi tidak dapat dihapus karena sedang digunakan pada arsip atau penomoran surat.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi'));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Kode klasifikasi arsip berhasil dihapus.', 'Terhapus');
        } catch (Throwable) {
            $this->flash('error', 'Gagal menghapus kode klasifikasi arsip.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=master_kategori&tab=klasifikasi'));
    }
}
