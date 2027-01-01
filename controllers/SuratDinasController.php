<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/models/AppSettingModel.php',
    '/models/PengadaanTemplateModel.php',
    '/models/SuratDinasModel.php',
    '/models/PejabatModel.php',
    '/models/PegawaiModel.php',
    '/helpers/DateHelper.php',
    '/helpers/YearContextHelper.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class SuratDinasController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireCan('arsip', 'view');

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $activeYear = YearContextHelper::activeYear();
        $sdModel = new SuratDinasModel($pdo);
        $tplModel = new PengadaanTemplateModel($pdo);

        $rows = $sdModel->listFiltered([], $activeYear);
        $stats = $sdModel->statsByYear($activeYear);
        $templates = $tplModel->allByModul('administrasi');

        $templateOptions = [];
        foreach ($templates as $t) {
            $templateOptions[(string) $t['id_template']] = (string) $t['kode_dokumen'] . ' — ' . (string) $t['nama_dokumen'];
        }

        $this->render('arsip/surat_dinas_list', [
            'pageTitle' => 'Buat Surat Dinas — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Surat Dinas',
            'breadcrumb' => 'Arsip & Persuratan / Buat Surat Dinas',
            'settings' => $settings,
            'activeYear' => $activeYear,
            'rows' => $rows,
            'stats' => $stats,
            'templateCount' => count($templates),
            'templateOptions' => $templateOptions,
            'kategoriLabels' => PengadaanTemplateModel::KATEGORI_ADMINISTRASI,
            'canEdit' => AuthHelper::can('arsip', 'edit'),
            'canDelete' => AuthHelper::can('arsip', 'delete'),
            'canManageTemplates' => AuthHelper::can('master', 'view') || AuthHelper::can('arsip', 'view'),
        ], 'app');
    }

    public function form(): void
    {
        AuthHelper::requireCan('arsip', 'edit');

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $tplModel = new PengadaanTemplateModel($pdo);
        $sdModel = new SuratDinasModel($pdo);
        $activeYear = YearContextHelper::activeYear();

        $id = (int) ($_GET['id'] ?? 0);
        $existing = null;
        if ($id > 0) {
            $existing = $sdModel->find($id);
            if ($existing === null) {
                $this->flash('error', 'Data surat dinas tidak ditemukan.', 'Tidak Ditemukan');
                $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
                return;
            }
        }

        $templates = $tplModel->allByModul('administrasi');
        $tplMetaMap = [];
        foreach ($templates as $t) {
            $tid = (int) $t['id_template'];
            $tplMetaMap[(string) $tid] = [
                'id_template' => $tid,
                'kode_dokumen' => (string) $t['kode_dokumen'],
                'nama_dokumen' => (string) $t['nama_dokumen'],
                'kategori' => (string) $t['kategori'],
                'kategori_label' => PengadaanTemplateModel::KATEGORI_ADMINISTRASI[(string) $t['kategori']] ?? (string) $t['kategori'],
                'id_jenis_naskah' => $t['id_jenis_naskah'],
                'uses_pegawai' => SuratDinasModel::templateUsesPegawai($t['blocks']),
                'custom_tokens' => SuratDinasModel::extractCustomTokens($t['blocks']),
            ];
        }

        $selectedTemplateId = $existing !== null
            ? (int) $existing['id_template']
            : (int) ($_GET['template_id'] ?? ($templates[0]['id_template'] ?? 0));

        $pejabatList = (new PejabatModel($pdo))->all(true);
        $pegawaiList = (new PegawaiModel($pdo))->all();
        $klasifikasiList = $pdo->query('SELECT id_klasifikasi, kode, nama FROM klasifikasi_arsip ORDER BY kode ASC')->fetchAll(PDO::FETCH_ASSOC);
        $jenisArsipList = $pdo->query("SELECT id_jenis, nama_jenis, kode_jenis FROM master_jenis_naskah WHERE grup = 'arsip' AND is_active = 1 ORDER BY nama_jenis ASC")->fetchAll(PDO::FETCH_ASSOC);

        $includePenId = $existing !== null ? ($existing['id_penomoran'] ?? null) : null;
        $unusedNumbers = $sdModel->listUnusedPenomoran(null, $activeYear, $includePenId);

        $pegawaiMapJs = [];
        foreach ($pegawaiList as $pg) {
            $pegawaiMapJs[] = [
                'id_pegawai' => (int) $pg['id_pegawai'],
                'nama_lengkap' => (string) ($pg['nama_lengkap'] ?? ''),
                'nip' => (string) ($pg['nip'] ?? ''),
                'pangkat_golongan' => (string) ($pg['pangkat_golongan'] ?? ''),
                'jabatan' => (string) ($pg['jabatan'] ?? ''),
            ];
        }

        $this->render('arsip/surat_dinas_form', [
            'pageTitle' => ($existing !== null ? 'Edit Surat Dinas — ' : 'Buat Surat Dinas Baru — ') . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => $existing !== null ? 'Edit Surat Dinas' : 'Buat Surat Dinas Baru',
            'breadcrumb' => 'Arsip & Persuratan / Surat Dinas / ' . ($existing !== null ? 'Edit' : 'Buat Baru'),
            'settings' => $settings,
            'existing' => $existing,
            'templates' => $templates,
            'tplMetaMap' => $tplMetaMap,
            'selectedTemplateId' => $selectedTemplateId,
            'kategoriLabels' => PengadaanTemplateModel::KATEGORI_ADMINISTRASI,
            'sifatOptions' => SuratDinasModel::SIFAT_OPTIONS,
            'pejabatList' => $pejabatList,
            'pegawaiList' => $pegawaiMapJs,
            'klasifikasiList' => $klasifikasiList,
            'jenisArsipList' => $jenisArsipList,
            'unusedNumbers' => $unusedNumbers,
            'activeYear' => $activeYear,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireCan('arsip', 'edit');
        CsrfHelper::requireValid();

        $openCanvas = ((string) ($_POST['open_canvas'] ?? '0')) === '1';
        try {
            $newId = (new SuratDinasModel(Database::pdo()))->create($_POST, AuthHelper::id());
            $this->flash('success', 'Surat dinas berhasil dibuat.', 'Tersimpan');
            if ($openCanvas) {
                $this->redirect(AppUrlHelper::url('?page=doc_canvas&doc_type=surat_dinas&ref_id=' . $newId));
                return;
            }
            $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
            return;
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('SuratDinasController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan surat dinas.', 'Gagal');
        }

        $tplId = (int) ($_POST['id_template'] ?? 0);
        $this->redirect(AppUrlHelper::url('?page=surat_dinas_form' . ($tplId > 0 ? '&template_id=' . $tplId : '')));
    }

    public function update(): void
    {
        AuthHelper::requireCan('arsip', 'edit');
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_surat_dinas'] ?? 0);
        $openCanvas = ((string) ($_POST['open_canvas'] ?? '0')) === '1';
        try {
            $ok = (new SuratDinasModel(Database::pdo()))->update($id, $_POST, AuthHelper::id());
            if (!$ok) {
                throw new InvalidArgumentException('Data surat dinas tidak ditemukan.');
            }
            $this->flash('success', 'Surat dinas berhasil diperbarui.', 'Diperbarui');
            if ($openCanvas) {
                $this->redirect(AppUrlHelper::url('?page=doc_canvas&doc_type=surat_dinas&ref_id=' . $id));
                return;
            }
            $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
            return;
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('SuratDinasController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui surat dinas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=surat_dinas_form&id=' . $id));
    }

    public function delete(): void
    {
        AuthHelper::requireCan('arsip', 'delete');
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_surat_dinas'] ?? 0);
        try {
            if ((new SuratDinasModel(Database::pdo()))->delete($id)) {
                $this->flash('success', 'Surat dinas berhasil dihapus.', 'Terhapus');
            } else {
                $this->flash('error', 'Data surat dinas tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (Throwable $e) {
            error_log('SuratDinasController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Gagal menghapus surat dinas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
    }

    public function unusedNumbersApi(): void
    {
        AuthHelper::requireCan('arsip', 'view', true);

        $idJenis = (int) ($_GET['id_jenis_naskah'] ?? 0);
        $includeId = (int) ($_GET['include_id'] ?? 0);
        $activeYear = YearContextHelper::activeYear();

        $rows = (new SuratDinasModel(Database::pdo()))->listUnusedPenomoran(
            $idJenis > 0 ? $idJenis : null,
            $activeYear,
            $includeId > 0 ? $includeId : null
        );
        $this->json(['ok' => true, 'items' => $rows]);
    }
}
