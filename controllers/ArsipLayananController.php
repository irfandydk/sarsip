<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('ArsipLayananModel')) {
    require_once $sarsipRoot . '/models/ArsipLayananModel.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}

final class ArsipLayananController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $model = new ArsipLayananModel($pdo);

        $rawTahun = trim((string) ($_GET['tahun'] ?? ''));
        $selectedTahun = null;
        if ($rawTahun !== '' && ctype_digit($rawTahun)) {
            $yr = (int) $rawTahun;
            if ($yr >= 2000 && $yr <= 2155) {
                $selectedTahun = $yr;
            }
        }

        $filters = [];
        if ($selectedTahun !== null) {
            $filters['tahun'] = $selectedTahun;
        }
        $rawJenis = trim((string) ($_GET['jenis'] ?? ''));
        if (in_array($rawJenis, ArsipLayananModel::JENIS_LIST, true)) {
            $filters['jenis_layanan'] = $rawJenis;
        }
        $rawStatus = trim((string) ($_GET['status'] ?? ''));
        if (in_array($rawStatus, ArsipLayananModel::STATUS_LIST, true)) {
            $filters['status_layanan'] = $rawStatus;
        }

        $rows = $model->list($filters);
        $stats = $model->stats($selectedTahun);
        $availableYears = $model->availableYears();

        $this->render('arsip/layanan', [
            'pageTitle' => 'Layanan & Peminjaman Arsip — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Layanan & Peminjaman Arsip',
            'breadcrumb' => 'Arsip & Persuratan / Layanan Arsip',
            'settings' => $settings,
            'rows' => $rows,
            'stats' => $stats,
            'availableYears' => $availableYears,
            'selectedTahun' => $selectedTahun,
            'todayWita' => RetentionService::todayWita(),
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $model = new ArsipLayananModel(Database::pdo());

        try {
            $jenis = trim((string) ($_POST['jenis_layanan'] ?? ArsipLayananModel::JENIS_PEMINJAMAN));
            if (!in_array($jenis, [ArsipLayananModel::JENIS_PEMINJAMAN, ArsipLayananModel::JENIS_FOTOKOPI], true)) {
                throw new InvalidArgumentException('Pilih jenis layanan Peminjaman Fisik atau Fotokopi / Salinan.');
            }

            $model->create([
                'id_berkas' => isset($_POST['id_berkas']) && (int) $_POST['id_berkas'] > 0 ? (int) $_POST['id_berkas'] : null,
                'id_doc' => isset($_POST['id_doc']) && (int) $_POST['id_doc'] > 0 ? (int) $_POST['id_doc'] : null,
                'jenis_layanan' => $jenis,
                'id_pegawai' => isset($_POST['id_pegawai']) && (int) $_POST['id_pegawai'] > 0 ? (int) $_POST['id_pegawai'] : null,
                'nama_peminjam' => (string) ($_POST['nama_peminjam'] ?? ''),
                'unit_peminjam' => (string) ($_POST['unit_peminjam'] ?? ''),
                'keperluan' => (string) ($_POST['keperluan'] ?? ''),
                'tgl_pinjam' => (string) ($_POST['tgl_pinjam'] ?? RetentionService::todayWita()),
                'tgl_jatuh_tempo' => (string) ($_POST['tgl_jatuh_tempo'] ?? ''),
                'catatan' => (string) ($_POST['catatan'] ?? ''),
            ], (int) AuthHelper::id());

            $this->flash('success', 'Catatan layanan / peminjaman arsip berhasil disimpan.', 'Layanan Tercatat');
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('[ArsipLayananController::store] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan catatan layanan arsip.', 'Gagal Menyimpan');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_layanan'));
    }

    public function kembalikan(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_layanan']) ? (int) $_POST['id_layanan'] : 0;
        $tglKembali = trim((string) ($_POST['tgl_kembali'] ?? ''));
        if ($tglKembali === '') {
            $tglKembali = RetentionService::todayWita();
        }

        try {
            $ok = (new ArsipLayananModel(Database::pdo()))->markReturned($id, $tglKembali);
            if ($ok) {
                $this->flash('success', 'Status peminjaman arsip telah ditandai dikembalikan.', 'Arsip Dikembalikan');
            } else {
                $this->flash('warning', 'Data peminjaman fisik aktif tidak ditemukan atau sudah dikembalikan.', 'Tidak Dapat Diperbarui');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('[ArsipLayananController::kembalikan] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui status pengembalian arsip.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_layanan'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_layanan']) ? (int) $_POST['id_layanan'] : 0;

        try {
            $ok = (new ArsipLayananModel(Database::pdo()))->delete($id);
            if ($ok) {
                $this->flash('success', 'Catatan layanan arsip berhasil dihapus.', 'Terhapus');
            } else {
                $this->flash('warning', 'Data layanan arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (Throwable $e) {
            error_log('[ArsipLayananController::delete] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus catatan layanan arsip.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_layanan'));
    }

    public function searchPegawaiApi(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES, true);

        $q = (string) ($_GET['q'] ?? '');
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

        $result = (new ArsipLayananModel(Database::pdo()))->searchPegawaiMinimal($q, $page, $perPage);
        $this->json([
            'ok' => true,
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'total_pages' => $result['total_pages'],
        ]);
    }
}
