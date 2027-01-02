<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('NumberingHelper')) {
    require_once $sarsipRoot . '/helpers/NumberingHelper.php';
}
if (!class_exists('MasterJraModel')) {
    require_once $sarsipRoot . '/models/MasterJraModel.php';
}
if (!class_exists('DokumenAcuanModel')) {
    require_once $sarsipRoot . '/models/DokumenAcuanModel.php';
}
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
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
        $jraModel = new MasterJraModel($pdo);

        $rawTab = strtolower(trim((string) ($_GET['tab'] ?? 'jenis')));
        $activeTab = in_array($rawTab, ['jenis', 'klasifikasi', 'jra'], true) ? $rawTab : 'jenis';

        $unitCode = trim((string) ($settings['kode_unit_pencipta'] ?? ''));
        if ($unitCode === '') {
            $unitCode = 'SARKDI';
        }

        $jraList = $jraModel->all();
        $acuanJraList = ($activeTab === 'jra')
            ? (new DokumenAcuanModel($pdo))->listByModul(DokumenAcuanModel::MODUL_MASTER_JRA)
            : [];
        $acuanKlasifikasiList = ($activeTab === 'klasifikasi')
            ? (new DokumenAcuanModel($pdo))->listByModul(DokumenAcuanModel::MODUL_MASTER_KLASIFIKASI)
            : [];

        $jraGroupOptions = [];
        foreach (ArsipBerkasModel::OFFICIAL_GROUP_ORDER as $grpCode => $grpLabel) {
            $jraGroupOptions[$grpCode] = $grpCode . ' — ' . $grpLabel;
        }
        $referencedJraIds = [];
        if ($activeTab === 'jra') {
            $refStmt = $pdo->query(
                'SELECT DISTINCT id_jra FROM arsip_berkas WHERE id_jra IS NOT NULL
                 UNION
                 SELECT DISTINCT id_jra FROM documents WHERE id_jra IS NOT NULL'
            );
            foreach ($refStmt->fetchAll(PDO::FETCH_COLUMN) as $rid) {
                $referencedJraIds[(int) $rid] = true;
            }
            foreach ($jraList as $jRow) {
                $g = strtoupper(trim((string) ($jRow['grup_primer'] ?? '')));
                if ($g !== '' && !isset($jraGroupOptions[$g])) {
                    $jraGroupOptions[$g] = $g;
                }
            }
        }

        $this->render('admin/master_kategori', [
            'pageTitle' => 'Master Jenis Naskah, Klasifikasi & JRA — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Jenis Naskah, Klasifikasi & JRA',
            'breadcrumb' => 'Arsip & Persuratan / Master Kategori & JRA',
            'settings' => $settings,
            'unitCode' => strtoupper($unitCode),
            'activeTab' => $activeTab,
            'jenisList' => $jenisModel->all(false, false),
            'jenisModel' => $jenisModel,
            'klasifikasiList' => $klasModel->all(),
            'klasPrefixes' => $klasModel->rootPrefixes(),
            'jraList' => $jraList,
            'acuanJraList' => $acuanJraList,
            'acuanKlasifikasiList' => $acuanKlasifikasiList,
            'jraGroupOptions' => $jraGroupOptions,
            'referencedJraIds' => $referencedJraIds,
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
                'grup' => (string) ($_POST['grup'] ?? 'arsip'),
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
                'grup' => (string) ($_POST['grup'] ?? 'arsip'),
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

    public function searchKlasifikasiApi(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin'], true);

        $q = trim((string) ($_GET['q'] ?? ''));
        $grup = strtoupper(trim((string) ($_GET['grup'] ?? '')));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($_GET['per_page'] ?? 10)));

        $where = [];
        $params = [];

        if ($grup !== '') {
            $where[] = '(UPPER(TRIM(kode)) = ? OR UPPER(TRIM(kode)) LIKE ?)';
            $params[] = $grup;
            $params[] = $grup . '.%';
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(kode LIKE ? OR nama LIKE ? OR deskripsi LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $whereSql = $where !== [] ? (' WHERE ' . implode(' AND ', $where)) : '';
        $pdo = Database::pdo();

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM klasifikasi_arsip' . $whereSql);
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $safePage = min($page, $totalPages);
        $offset = ($safePage - 1) * $perPage;

        $sql = 'SELECT id_klasifikasi, kode, nama, deskripsi
                FROM klasifikasi_arsip' . $whereSql . '
                ORDER BY kode ASC
                LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id_klasifikasi' => (int) ($row['id_klasifikasi'] ?? 0),
                'kode' => (string) ($row['kode'] ?? ''),
                'nama' => (string) ($row['nama'] ?? ''),
                'deskripsi' => (string) ($row['deskripsi'] ?? ''),
            ];
        }

        $this->json([
            'ok' => true,
            'items' => $items,
            'total' => $total,
            'page' => $safePage,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ]);
    }
}
