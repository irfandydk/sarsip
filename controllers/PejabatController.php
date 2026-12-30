<?php
declare(strict_types=1);

final class PejabatController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $pejabatList = (new PejabatModel($pdo))->all(false);
        $canManage = AuthHelper::hasRole(['administrator', 'admin']);
        $pegawaiList = $canManage ? (new PegawaiModel($pdo))->all() : [];

        $this->render('admin/pejabat', [
            'pageTitle' => 'Pejabat Satker — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pejabat Satker',
            'breadcrumb' => 'Master Data / Pejabat Satker',
            'settings' => $settings,
            'pejabatList' => $pejabatList,
            'pegawaiList' => $pegawaiList,
            'canManage' => $canManage,
            'jabatanKeuanganOptions' => PejabatModel::JABATAN_KEUANGAN_OPTIONS,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $pdo = Database::pdo();
        $payload = $this->parsePayload($pdo, $_POST);
        if (!$payload['ok']) {
            $this->flash('error', (string) $payload['error'], 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        try {
            (new PejabatModel($pdo))->create($payload['data']);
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
        $pdo = Database::pdo();
        $model = new PejabatModel($pdo);
        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data pejabat tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        $payload = $this->parsePayload($pdo, $_POST);
        if (!$payload['ok']) {
            $this->flash('error', (string) $payload['error'], 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=data_pejabat'));
        }

        try {
            $model->update($id, $payload['data']);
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
            $this->flash('error', 'Pejabat ini sedang digunakan sebagai default Pengaturan DIPA, dokumen perjalanan dinas, atau paket kontrak pengadaan. Nonaktifkan statusnya atau ubah referensi terlebih dahulu.', 'Tidak Dapat Dihapus');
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

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string, data: array<string, mixed>}
     */
    private function parsePayload(PDO $pdo, array $post): array
    {
        $rawIdPegawai = trim((string) ($post['id_pegawai'] ?? ''));
        $idPegawai = ($rawIdPegawai !== '' && (int) $rawIdPegawai > 0) ? (int) $rawIdPegawai : null;

        $nama = trim((string) ($post['nama_lengkap'] ?? ''));
        $nip = trim((string) ($post['nip'] ?? ''));
        $pangkat = trim((string) ($post['pangkat_golongan'] ?? ''));
        $jabatan = trim((string) ($post['jabatan'] ?? ''));
        $isActive = (string) ($post['is_active'] ?? 'yes');

        $jabKeuRaw = trim((string) ($post['jabatan_pengelola_keuangan'] ?? ''));
        if ($jabKeuRaw === '__custom__') {
            $jabKeu = trim((string) ($post['jabatan_pengelola_keuangan_custom'] ?? ''));
            if ($jabKeu === '') {
                return [
                    'ok' => false,
                    'error' => 'Isi nama jabatan pengelola keuangan manual atau pilih opsi yang tersedia.',
                    'data' => [],
                ];
            }
        } else {
            $jabKeu = $jabKeuRaw;
        }

        if ($idPegawai !== null) {
            $pegawai = (new PegawaiModel($pdo))->find($idPegawai);
            if ($pegawai === null) {
                return [
                    'ok' => false,
                    'error' => 'Data pegawai yang dipilih tidak ditemukan.',
                    'data' => [],
                ];
            }
            $pgNama = trim((string) ($pegawai['nama_lengkap'] ?? ''));
            $pgNip = trim((string) ($pegawai['nip'] ?? ''));
            $pgPangkat = trim((string) ($pegawai['pangkat_golongan'] ?? ''));
            $pgJabatan = trim((string) ($pegawai['jabatan'] ?? ''));
            if ($pgNama !== '') {
                $nama = $pgNama;
            }
            $nip = $pgNip;
            $pangkat = $pgPangkat;
            if ($pgJabatan !== '') {
                $jabatan = $pgJabatan;
            }
        }

        if ($nama === '' || $jabatan === '') {
            return [
                'ok' => false,
                'error' => 'Nama lengkap dan jabatan pejabat wajib diisi.',
                'data' => [],
            ];
        }

        return [
            'ok' => true,
            'data' => [
                'id_pegawai' => $idPegawai,
                'nama_lengkap' => $nama,
                'nip' => $nip,
                'pangkat_golongan' => $pangkat,
                'jabatan' => $jabatan,
                'jabatan_pengelola_keuangan' => $jabKeu === '' ? null : $jabKeu,
                'is_active' => $isActive,
            ],
        ];
    }
}
