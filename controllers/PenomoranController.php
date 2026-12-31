<?php
declare(strict_types=1);

if (!class_exists('NumberingHelper')) {
    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/helpers/NumberingHelper.php';
}

final class PenomoranController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin', 'keuangan', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $jenisModel = new JenisNaskahModel($pdo);
        $klasModel = new KlasifikasiModel($pdo);
        $nomorModel = new PenomoranModel($pdo);

        $role = AuthHelper::role();
        $canManage = in_array($role, ['administrator', 'admin'], true);

        // Exclude 'Surat Masuk' from Generate Nomor dropdown per domain ruling
        $listJenisGenerate = $jenisModel->all(true, true);
        $listJenisTabs = $jenisModel->all(false, true);
        $nomorList = $nomorModel->decorateReferenceSummaries(
            $nomorModel->listAll(['exclude_surat_masuk' => true])
        );

        $years = [];
        foreach ($nomorList as $row) {
            $tgl = (string) ($row['tanggal'] ?? '');
            if (strlen($tgl) >= 4) {
                $y = substr($tgl, 0, 4);
                if (ctype_digit($y)) {
                    $years[$y] = $y;
                }
            }
        }
        krsort($years);

        $unitCode = trim((string) ($settings['kode_unit_pencipta'] ?? ''));
        if ($unitCode === '') {
            $unitCode = 'SARKDI';
        }

        $activeTab = trim((string) ($_GET['tab'] ?? 'ALL'));
        if ($activeTab === '' || NumberingHelper::isSuratMasuk($activeTab)) {
            $activeTab = 'ALL';
        }

        $this->render('arsip/penomoran', [
            'pageTitle' => 'Penomoran Surat — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Penomoran Surat (Perka BNPP)',
            'breadcrumb' => 'Arsip & Persuratan / Penomoran Surat',
            'settings' => $settings,
            'canManage' => $canManage,
            'unitCode' => strtoupper($unitCode),
            'activeTab' => $activeTab,
            'listJenisGenerate' => $listJenisGenerate,
            'listJenisTabs' => $listJenisTabs,
            'klasifikasiGroups' => $klasModel->groupedForSelect(),
            'nomorList' => $nomorList,
            'years' => $years,
        ], 'app');
    }

    public function generate(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $user = AuthHelper::user();
        $userId = $user ? (int) ($user['id_user'] ?? 0) : 0;

        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $redirectTab = ($kategori !== '' && !NumberingHelper::isSuratMasuk($kategori))
            ? '&tab=' . rawurlencode($kategori)
            : '';

        try {
            $created = (new PenomoranModel(Database::pdo()))->generate([
                'kategori' => $kategori,
                'sifat_surat' => (string) ($_POST['sifat_surat'] ?? 'B'),
                'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
                'tanggal' => (string) ($_POST['tanggal'] ?? ''),
                'perihal' => (string) ($_POST['perihal'] ?? ''),
                'tujuan_surat' => (string) ($_POST['tujuan_surat'] ?? ''),
            ], $userId);

            $nomor = (string) ($created['nomor_surat'] ?? '');
            $this->flash('success', "Nomor surat berhasil dibuat: {$nomor}", 'Berhasil Generate');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('PenomoranController::generate error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan sistem saat membuat nomor surat. Silakan coba kembali.', 'Gagal Generate Nomor');
        }

        $this->redirect(AppUrlHelper::url('?page=penomoran_surat' . $redirectTab));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_penomoran']) ? (int) $_POST['id_penomoran'] : 0;
        $model = new PenomoranModel(Database::pdo());
        $existing = $model->find($id);

        if ($existing === null) {
            $this->flash('error', 'Data nomor surat tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
        }

        $nomorSurat = (string) ($existing['nomor_surat'] ?? '');
        $summary = $model->referenceSummary($id, $nomorSurat);

        if ($summary['documents']) {
            $this->flash('error', 'Nomor surat ini sudah terpakai pada dokumen arsip dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
        }
        if ($summary['sppd']) {
            $this->flash('error', 'Nomor surat ini sudah dirujuk oleh perjalanan dinas (E-SPPD) dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
        }
        if ($summary['pengadaan_active']) {
            $this->flash('error', 'Nomor surat ini masih dirujuk oleh paket kontrak pengadaan aktif dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
        }
        if ($summary['pengadaan_cancelled']) {
            $this->flash('error', 'Nomor surat ini masih dirujuk oleh paket kontrak pengadaan yang dibatalkan. Pulihkan atau hapus permanen paket tersebut terlebih dahulu.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
        }
        if ($summary['orphan'] && (
            AuthHelper::role() !== 'administrator'
            || (string) ($_POST['lepas_orphan'] ?? '') !== '1'
        )) {
            $this->flash('error', 'Nomor surat yatim (tidak dirujuk dokumen/kontrak mana pun). Pelepasan/penghapusan nomor yatim hanya dapat dilakukan oleh Administrator melalui aksi "Lepas & Hapus".', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
        }

        try {
            $model->delete($id);
            $pesan = $summary['orphan']
                ? 'Nomor surat yatim ' . $nomorSurat . ' berhasil dilepas dan dihapus.'
                : 'Nomor surat ' . $nomorSurat . ' berhasil dihapus.';
            $this->flash('success', $pesan, $summary['orphan'] ? 'Nomor Yatim Dilepas' : 'Terhapus');
        } catch (Throwable) {
            $this->flash('error', 'Gagal menghapus nomor surat.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=penomoran_surat'));
    }
}
