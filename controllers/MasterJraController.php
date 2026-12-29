<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('MasterJraModel')) {
    require_once $sarsipRoot . '/models/MasterJraModel.php';
}
if (!class_exists('JraRetentionService')) {
    require_once $sarsipRoot . '/services/JraRetentionService.php';
}

final class MasterJraController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];
    private const REDIRECT_URL = '?page=master_kategori&tab=jra';

    public function store(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        try {
            $payload = $this->payloadFromPost();
            (new MasterJraModel(Database::pdo()))->create($payload);
            $this->flash('success', 'Seri Jadwal Retensi Arsip (JRA) berhasil ditambahkan.', 'Berhasil');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterJraController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan seri JRA.', 'Gagal Menyimpan JRA');
        }

        $this->redirect(AppUrlHelper::url(self::REDIRECT_URL));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_jra']) ? (int) $_POST['id_jra'] : 0;
        $model = new MasterJraModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data seri JRA tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url(self::REDIRECT_URL));
        }

        try {
            $payload = $this->payloadFromPost();
            $model->update($id, $payload);
            $this->flash('success', 'Data seri Jadwal Retensi Arsip (JRA) berhasil diperbarui.', 'Tersimpan');
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('MasterJraController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui seri JRA.', 'Gagal Memperbarui JRA');
        }

        $this->redirect(AppUrlHelper::url(self::REDIRECT_URL));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_jra']) ? (int) $_POST['id_jra'] : 0;
        $model = new MasterJraModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data seri JRA tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url(self::REDIRECT_URL));
        }

        if ($model->isReferenced($id)) {
            $this->flash(
                'error',
                'Seri JRA tidak dapat dihapus karena sedang digunakan pada berkas atau dokumen arsip. Nonaktifkan statusnya sebagai alternatif.',
                'Tidak Dapat Dihapus'
            );
            $this->redirect(AppUrlHelper::url(self::REDIRECT_URL));
        }

        try {
            $model->delete($id);
            $this->flash('success', 'Seri JRA berhasil dihapus.', 'Terhapus');
        } catch (Throwable $e) {
            error_log('MasterJraController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Gagal menghapus seri JRA.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url(self::REDIRECT_URL));
    }

    public function recommendApi(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES, true);

        $kode = trim((string) ($_GET['kode_klasifikasi'] ?? $_GET['kode'] ?? ''));
        $kategori = trim((string) ($_GET['kategori'] ?? ''));
        $tglSurat = trim((string) ($_GET['tgl_surat'] ?? ''));

        $result = (new JraRetentionService(Database::pdo()))->recommend(
            $kode,
            $kategori,
            $tglSurat !== '' ? $tglSurat : null
        );

        $this->json([
            'ok' => true,
            'candidates' => $result['candidates'],
            'default' => $result['default'],
            'dates' => $result['dates'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFromPost(): array
    {
        $aktifTahun = max(0, (int) ($_POST['retensi_aktif_tahun'] ?? 0));
        $inaktifTahun = max(0, (int) ($_POST['retensi_inaktif_tahun'] ?? 0));
        $aktifTeks = trim((string) ($_POST['retensi_aktif_teks'] ?? ''));
        if ($aktifTeks === '') {
            $aktifTeks = $aktifTahun . ' Tahun';
        }
        $inaktifTeks = trim((string) ($_POST['retensi_inaktif_teks'] ?? ''));
        if ($inaktifTeks === '') {
            $inaktifTeks = $inaktifTahun . ' Tahun';
        }

        return [
            'kode_seri' => (string) ($_POST['kode_seri'] ?? ''),
            'jenis_jra' => (string) ($_POST['jenis_jra'] ?? 'fasilitatif'),
            'grup_primer' => (string) ($_POST['grup_primer'] ?? ''),
            'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
            'urutan_pedoman' => (int) ($_POST['urutan_pedoman'] ?? 0),
            'nama_seri' => (string) ($_POST['nama_seri'] ?? ''),
            'sub_seri' => (string) ($_POST['sub_seri'] ?? ''),
            'kata_kunci_kategori' => (string) ($_POST['kata_kunci_kategori'] ?? ''),
            'retensi_aktif_tahun' => $aktifTahun,
            'retensi_aktif_pemicu' => (string) ($_POST['retensi_aktif_pemicu'] ?? 'sejak_diciptakan'),
            'retensi_aktif_teks' => $aktifTeks,
            'retensi_inaktif_tahun' => $inaktifTahun,
            'retensi_inaktif_teks' => $inaktifTeks,
            'nasib_akhir' => (string) ($_POST['nasib_akhir'] ?? 'musnah'),
            'skkaad_default' => (string) ($_POST['skkaad_default'] ?? 'Biasa'),
            'keterangan_jra' => (string) ($_POST['keterangan_jra'] ?? ''),
            'is_default_for_kode' => isset($_POST['is_default_for_kode']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
}
