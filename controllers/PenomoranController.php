<?php
declare(strict_types=1);

if (!class_exists('NumberingHelper')) {
    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/helpers/NumberingHelper.php';
}

final class PenomoranController extends Controller
{
    /** @return array{scope:string,grup:string,page:string,heading:string,breadcrumb:string} */
    private function scopeMeta(string $scope): array
    {
        if ($scope === 'pengadaan') {
            return [
                'scope' => 'pengadaan',
                'grup' => 'pengadaan',
                'page' => 'pengadaan_penomoran',
                'heading' => 'Penomoran Pengadaan',
                'breadcrumb' => 'Pengadaan Barang dan Jasa / Penomoran Pengadaan',
            ];
        }
        return [
            'scope' => 'arsip',
            'grup' => 'arsip',
            'page' => 'penomoran_surat',
            'heading' => 'Penomoran Surat (Perka BNPP)',
            'breadcrumb' => 'Arsip & Persuratan / Penomoran Surat',
        ];
    }

    public function index(): void
    {
        $this->renderScope('arsip');
    }

    public function pengadaan(): void
    {
        $this->renderScope('pengadaan');
    }

    private function renderScope(string $scope): void
    {
        $meta = $this->scopeMeta($scope);
        $roles = $scope === 'pengadaan'
            ? ['administrator', 'pengadaan']
            : ['administrator', 'admin', 'keuangan', 'pengadaan'];
        AuthHelper::requireRoles($roles);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $jenisModel = new JenisNaskahModel($pdo);
        $klasModel = new KlasifikasiModel($pdo);
        $nomorModel = new PenomoranModel($pdo);

        $role = AuthHelper::role();
        $canManage = $scope === 'pengadaan'
            ? in_array($role, ['administrator', 'pengadaan'], true)
            : in_array($role, ['administrator', 'admin'], true);

        $listJenis = $jenisModel->allByGroup($meta['grup'], true);
        $allowedNames = [];
        foreach ($listJenis as $j) {
            $allowedNames[strtolower(trim((string) ($j['nama_jenis'] ?? '')))] = true;
        }

        $activeYear = YearContextHelper::resolveYear('tahun');
        $nomorFilter = ['exclude_surat_masuk' => true];
        if ($activeYear > 0) {
            $nomorFilter['tahun'] = $activeYear;
        }
        $nomorList = array_values(array_filter(
            $nomorModel->decorateReferenceSummaries($nomorModel->listAll($nomorFilter)),
            static fn (array $row): bool => isset($allowedNames[strtolower(trim((string) ($row['kategori'] ?? '')))])
        ));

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
        if ($activeTab === '' || !isset($allowedNames[strtolower($activeTab)])) {
            $activeTab = 'ALL';
        }

        $this->render('arsip/penomoran', [
            'pageTitle' => $meta['heading'] . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $meta['heading'],
            'breadcrumb' => $meta['breadcrumb'],
            'settings' => $settings,
            'canManage' => $canManage,
            'unitCode' => strtoupper($unitCode),
            'activeTab' => $activeTab,
            'scope' => $scope,
            'listJenisGenerate' => $listJenis,
            'listJenisTabs' => $listJenis,
            'klasifikasiGroups' => $klasModel->groupedForSelect(),
            'nomorList' => $nomorList,
            'years' => $years,
        ], 'app');
    }

    public function generate(): void
    {
        $scope = strtolower(trim((string) ($_POST['scope'] ?? 'arsip'))) === 'pengadaan' ? 'pengadaan' : 'arsip';
        $meta = $this->scopeMeta($scope);
        AuthHelper::requireRoles($scope === 'pengadaan' ? ['administrator', 'pengadaan'] : ['administrator', 'admin']);
        CsrfHelper::requireValid();

        $user = AuthHelper::user();
        $userId = $user ? (int) ($user['id_user'] ?? 0) : 0;

        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $redirectTab = $kategori !== '' ? '&tab=' . rawurlencode($kategori) : '';
        $pdo = Database::pdo();

        try {
            if ($kategori === '') {
                throw new InvalidArgumentException('Jenis naskah (kategori) wajib dipilih.');
            }
            $grupKategori = (new JenisNaskahModel($pdo))->groupOf($kategori);
            if ($grupKategori !== $meta['grup']) {
                throw new InvalidArgumentException(
                    "Jenis naskah '{$kategori}' tidak tersedia di halaman " . $meta['heading'] . '.'
                );
            }

            $created = (new PenomoranModel($pdo))->generate([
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

        $this->redirect(AppUrlHelper::url('?page=' . $meta['page'] . $redirectTab));
    }

    public function bulkDelete(): void
    {
        $scope = strtolower(trim((string) ($_POST['scope'] ?? 'arsip'))) === 'pengadaan' ? 'pengadaan' : 'arsip';
        $meta = $this->scopeMeta($scope);
        AuthHelper::requireRoles($scope === 'pengadaan' ? ['administrator', 'pengadaan'] : ['administrator', 'admin']);
        CsrfHelper::requireValid();

        $rawIds = $_POST['pilih'] ?? [];
        $ids = is_array($rawIds) ? array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn (int $v): bool => $v > 0))) : [];
        if ($ids === []) {
            $this->flash('warning', 'Pilih minimal satu nomor surat untuk dihapus.', 'Tidak Ada Pilihan');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }

        try {
            $model = new PenomoranModel(Database::pdo());
            $res = $model->bulkDeleteEligible($ids, $meta['grup'], AuthHelper::id(), AuthHelper::role() === 'administrator');
            $deleted = is_array($res['deleted'] ?? null) ? $res['deleted'] : [];
            $skipped = is_array($res['skipped'] ?? null) ? $res['skipped'] : [];
            if ($deleted !== []) {
                $pesan = count($deleted) . ' nomor surat berhasil dihapus.';
                if ($skipped !== []) {
                    $parts = [];
                    foreach ($skipped as $alasan => $jumlah) {
                        $parts[] = $jumlah . ' ' . $alasan;
                    }
                    $pesan .= ' Dilewati: ' . implode(', ', $parts) . '.';
                }
                $this->flash('success', $pesan, $skipped !== [] ? 'Dihapus Sebagian' : 'Terhapus');
            } else {
                $parts = [];
                foreach ($skipped as $alasan => $jumlah) {
                    $parts[] = $jumlah . ' ' . $alasan;
                }
                $this->flash('warning', 'Tidak ada nomor surat yang dihapus' . ($parts !== [] ? ' (' . implode(', ', $parts) . ')' : '') . '.', 'Aksi Ditolak');
            }
        } catch (Throwable $e) {
            error_log('PenomoranController::bulkDelete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan sistem saat menghapus nomor surat terpilih.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
    }

    public function delete(): void
    {
        $scope = strtolower(trim((string) ($_POST['scope'] ?? 'arsip'))) === 'pengadaan' ? 'pengadaan' : 'arsip';
        $meta = $this->scopeMeta($scope);
        AuthHelper::requireRoles($scope === 'pengadaan' ? ['administrator', 'pengadaan'] : ['administrator', 'admin']);
        CsrfHelper::requireValid();

        $pdo = Database::pdo();
        $id = isset($_POST['id_penomoran']) ? (int) $_POST['id_penomoran'] : 0;
        $model = new PenomoranModel($pdo);
        $existing = $model->find($id);

        if ($existing === null) {
            $this->flash('error', 'Data nomor surat tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }

        $kategoriExisting = (string) ($existing['kategori'] ?? '');
        if ((new JenisNaskahModel($pdo))->groupOf($kategoriExisting) !== $meta['grup']) {
            $this->flash('error', 'Nomor surat ini bukan bagian dari halaman ' . $meta['heading'] . '.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }

        $nomorSurat = (string) ($existing['nomor_surat'] ?? '');
        $summary = $model->referenceSummary($id, $nomorSurat);

        if ($summary['documents']) {
            $this->flash('error', 'Nomor surat ini sudah terpakai pada dokumen arsip dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }
        if ($summary['sppd']) {
            $this->flash('error', 'Nomor surat ini sudah dirujuk oleh perjalanan dinas (E-SPPD) dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }
        if (!empty($summary['surat_dinas'])) {
            $this->flash('error', 'Nomor surat ini masih dirujuk oleh Surat Dinas dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }
        if ($summary['pengadaan_active']) {
            $this->flash('error', 'Nomor surat ini masih dirujuk oleh paket kontrak pengadaan aktif dan tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }
        if ($summary['pengadaan_cancelled']) {
            $this->flash('error', 'Nomor surat ini masih dirujuk oleh paket kontrak pengadaan yang dibatalkan. Pulihkan atau hapus permanen paket tersebut terlebih dahulu.', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
        }
        if ($summary['orphan'] && (
            AuthHelper::role() !== 'administrator'
            || (string) ($_POST['lepas_orphan'] ?? '') !== '1'
        )) {
            $this->flash('error', 'Nomor surat yatim (tidak dirujuk dokumen/kontrak mana pun). Pelepasan/penghapusan nomor yatim hanya dapat dilakukan oleh Administrator melalui aksi "Lepas & Hapus".', 'Tidak Dapat Dihapus');
            $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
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

        $this->redirect(AppUrlHelper::url('?page=' . $meta['page']));
    }
}
