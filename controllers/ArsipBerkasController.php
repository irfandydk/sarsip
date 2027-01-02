<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
}
if (!class_exists('MasterJraModel')) {
    require_once $sarsipRoot . '/models/MasterJraModel.php';
}
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('JraRetentionService')) {
    require_once $sarsipRoot . '/services/JraRetentionService.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}

final class ArsipBerkasController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];
    private const PURGE_ROLES = ['administrator'];
    private const ALLOWED_RETURN_PAGES = ['arsip_berkas', 'arsip_berkas_detail', 'arsip_inaktif', 'data_dokumen', 'surat_arsip'];

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $movedCount = (new RetentionService($pdo))->syncExpired();
        $settings = (new AppSettingModel($pdo))->get();
        $berkasModel = new ArsipBerkasModel($pdo);

        $rawTab = strtolower(trim((string) ($_GET['tab'] ?? 'berkas')));
        $activeTab = in_array($rawTab, ['belum', 'unfiled'], true) ? 'belum' : 'berkas';

        $activeYear = YearContextHelper::resolveYear(['tahun', 'tahun_berkas']);
        $berkasList = $berkasModel->all($activeYear > 0 ? ['tahun_berkas' => $activeYear] : []);
        $unfiledDocs = $berkasModel->listUnfiledDocs($activeYear > 0 ? ['tahun' => $activeYear] : []);

        $years = [];
        $groupOptions = ArsipBerkasModel::OFFICIAL_GROUP_ORDER;
        $stats = [
            'total' => count($berkasList),
            'aktif' => 0,
            'inaktif' => 0,
            'menunggu_tutup' => 0,
            'vital' => 0,
            'belum_diberkaskan' => count($unfiledDocs),
        ];

        foreach ($berkasList as $b) {
            $yr = (int) ($b['tahun_berkas'] ?? 0);
            if ($yr >= 1900 && $yr <= 2155) {
                $years[(string) $yr] = (string) $yr;
            }
            $gp = strtoupper(trim((string) ($b['grup_primer'] ?? '')));
            if ($gp !== '' && !isset($groupOptions[$gp])) {
                $groupOptions[$gp] = $gp;
            }
            $meta = RetentionService::displayStatusMeta($b);
            if ($meta['code'] === 'menunggu_tutup') {
                $stats['menunggu_tutup']++;
            }
            $sp = strtolower(trim((string) ($b['status_penyusutan'] ?? 'aktif')));
            if ($sp === 'aktif') {
                $stats['aktif']++;
            } else {
                $stats['inaktif']++;
            }
            if ((int) ($b['is_vital'] ?? 0) === 1) {
                $stats['vital']++;
            }
        }
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $years[(string) $currentYear] = (string) $currentYear;
        krsort($years);

        $this->render('arsip/berkas_list', [
            'pageTitle' => 'Kelola Berkas Arsip — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Kelola Berkas Arsip (Pemberkasan)',
            'breadcrumb' => 'Arsip & Persuratan / Kelola Berkas',
            'settings' => $settings,
            'activeTab' => $activeTab,
            'berkasList' => $berkasList,
            'unfiledDocs' => $unfiledDocs,
            'years' => $years,
            'groupOptions' => $groupOptions,
            'stats' => $stats,
            'movedCount' => $movedCount,
            'today' => RetentionService::todayWita(),
            'isAdministrator' => AuthHelper::role() === 'administrator',
            'extraScripts' => ['js/arsip_pemberkasan.js'],
        ], 'app');
    }

    public function detail(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $idBerkas = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        (new RetentionService($pdo))->syncExpired();

        $berkasModel = new ArsipBerkasModel($pdo);
        $berkas = $berkasModel->findWithItems($idBerkas);
        if ($berkas === null) {
            $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=arsip_berkas'));
        }

        $settings = (new AppSettingModel($pdo))->get();
        $jraRule = null;
        if (!empty($berkas['id_jra'])) {
            $jraRule = (new MasterJraModel($pdo))->find((int) $berkas['id_jra']);
        }
        $jraCandidates = (new MasterJraModel($pdo))->findByKodeAndKategori((string) ($berkas['kode_klasifikasi'] ?? ''));
        $unfiledDocs = $berkasModel->listUnfiledDocs();

        $items = is_array($berkas['items'] ?? null) ? $berkas['items'] : [];
        $hasPhysicalFiles = false;
        foreach ($items as $it) {
            if (trim((string) ($it['file_path'] ?? '')) !== '') {
                $hasPhysicalFiles = true;
                break;
            }
        }

        $isLockedDisahkan = strtolower(trim((string) ($berkas['status_penyusutan'] ?? ''))) === 'dipindahkan';
        $baPemindahanStatus = '';
        if (!empty($berkas['id_pemindahan'])) {
            $baStmt = $pdo->prepare('SELECT status FROM arsip_pemindahan WHERE id_pemindahan = ? LIMIT 1');
            $baStmt->execute([(int) $berkas['id_pemindahan']]);
            $baRaw = $baStmt->fetchColumn();
            if ($baRaw !== false) {
                $baPemindahanStatus = strtolower(trim((string) $baRaw));
                if ($baPemindahanStatus === 'disahkan') {
                    $isLockedDisahkan = true;
                }
            }
        }
        $rawFrom = trim((string) ($_GET['from'] ?? 'arsip_berkas'));
        $allowedBackPages = ['arsip_berkas', 'arsip_inaktif', 'data_dokumen', 'surat_arsip'];
        $backPage = in_array($rawFrom, $allowedBackPages, true) ? $rawFrom : 'arsip_berkas';

        $this->render('arsip/berkas_detail', [
            'pageTitle' => 'Detail Berkas #' . (int) $berkas['no_berkas'] . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Detail Berkas Arsip',
            'breadcrumb' => 'Arsip & Persuratan / Kelola Berkas / Detail',
            'settings' => $settings,
            'berkas' => $berkas,
            'items' => $items,
            'jraRule' => $jraRule,
            'jraCandidates' => $jraCandidates,
            'unfiledDocs' => $unfiledDocs,
            'statusMeta' => RetentionService::displayStatusMeta($berkas),
            'hasPhysicalFiles' => $hasPhysicalFiles,
            'isLockedDisahkan' => $isLockedDisahkan,
            'backPage' => $backPage,
            'today' => RetentionService::todayWita(),
            'isAdministrator' => AuthHelper::role() === 'administrator',
            'extraScripts' => ['js/arsip_pemberkasan.js'],
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $userId = (int) AuthHelper::id();
        try {
            $payload = [
                'judul_berkas' => (string) ($_POST['judul_berkas'] ?? ''),
                'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
                'tahun_berkas' => isset($_POST['tahun_berkas']) && (int) $_POST['tahun_berkas'] > 0 ? (int) $_POST['tahun_berkas'] : null,
                'tgl_mulai_berkas' => (string) ($_POST['tgl_mulai_berkas'] ?? RetentionService::todayWita()),
                'skkaad' => (string) ($_POST['skkaad'] ?? 'Biasa'),
                'is_vital' => isset($_POST['is_vital']) ? 1 : 0,
                'is_terjaga' => isset($_POST['is_terjaga']) ? 1 : 0,
                'lokasi_simpan' => (string) ($_POST['lokasi_simpan'] ?? ''),
                'catatan' => (string) ($_POST['catatan'] ?? ''),
            ];
            if (isset($_POST['id_jra']) && trim((string) $_POST['id_jra']) !== '') {
                $payload['id_jra'] = (int) $_POST['id_jra'];
            }
            if ($payload['tahun_berkas'] === null) {
                unset($payload['tahun_berkas']);
            }
            if (trim((string) ($_POST['kode_klasifikasi'] ?? '')) === '') {
                throw new InvalidArgumentException('Kode klasifikasi berkas wajib dipilih.');
            }

            $id = (new ArsipBerkasModel(Database::pdo()))->create($payload, $userId);
            $this->flash('success', 'Berkas arsip baru berhasil dibuat.', 'Berkas Dibuat');
            $this->redirect(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $id));
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::store error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat membuat berkas arsip.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_berkas'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $redirectUrl = $this->resolveReturnUrl((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'), $idBerkas);

        try {
            $payload = [
                'judul_berkas' => (string) ($_POST['judul_berkas'] ?? ''),
                'kode_klasifikasi' => (string) ($_POST['kode_klasifikasi'] ?? ''),
                'skkaad' => (string) ($_POST['skkaad'] ?? 'Biasa'),
                'is_vital' => isset($_POST['is_vital']) ? 1 : 0,
                'is_terjaga' => isset($_POST['is_terjaga']) ? 1 : 0,
                'lokasi_simpan' => (string) ($_POST['lokasi_simpan'] ?? ''),
                'catatan' => (string) ($_POST['catatan'] ?? ''),
            ];
            if (array_key_exists('id_jra', $_POST)) {
                $rawJra = trim((string) $_POST['id_jra']);
                $payload['id_jra'] = $rawJra !== '' && (int) $rawJra > 0 ? (int) $rawJra : null;
            }
            if (isset($_POST['tahun_berkas']) && (int) $_POST['tahun_berkas'] >= 1900) {
                $payload['tahun_berkas'] = (int) $_POST['tahun_berkas'];
            }
            if (isset($_POST['tgl_mulai_berkas']) && trim((string) $_POST['tgl_mulai_berkas']) !== '') {
                $payload['tgl_mulai_berkas'] = trim((string) $_POST['tgl_mulai_berkas']);
            }
            if (isset($_POST['nasib_akhir']) && trim((string) $_POST['nasib_akhir']) !== '') {
                $payload['nasib_akhir'] = trim((string) $_POST['nasib_akhir']);
            }
            if (array_key_exists('tgl_akhir_aktif', $_POST) && trim((string) $_POST['tgl_akhir_aktif']) !== '') {
                $payload['tgl_akhir_aktif'] = trim((string) $_POST['tgl_akhir_aktif']);
            }
            if (array_key_exists('tgl_akhir_inaktif', $_POST) && trim((string) $_POST['tgl_akhir_inaktif']) !== '') {
                $payload['tgl_akhir_inaktif'] = trim((string) $_POST['tgl_akhir_inaktif']);
            }

            $ok = (new ArsipBerkasModel(Database::pdo()))->update($idBerkas, $payload);
            if ($ok) {
                $this->flash('success', 'Metadata berkas arsip berhasil diperbarui.', 'Tersimpan');
            } else {
                $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui berkas arsip.', 'Gagal');
        }

        $this->redirect($redirectUrl);
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        try {
            $ok = (new ArsipBerkasModel(Database::pdo()))->delete($idBerkas);
            if ($ok) {
                $this->flash('success', 'Berkas arsip kosong berhasil dihapus.', 'Terhapus');
            } else {
                $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Dihapus');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::delete error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus berkas arsip.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_berkas'));
    }

    public function tutup(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $tglTutup = trim((string) ($_POST['tgl_tutup_berkas'] ?? ''));
        if ($tglTutup === '') {
            $tglTutup = RetentionService::todayWita();
        }

        try {
            $ok = (new ArsipBerkasModel(Database::pdo()))->tutupBerkas($idBerkas, $tglTutup);
            if ($ok) {
                $this->flash('success', 'Berkas berhasil ditutup dan jadwal retensi JRA telah dihitung ulang.', 'Berkas Ditutup');
            } else {
                $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::tutup error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menutup berkas.', 'Gagal');
        }

        $this->redirect($this->resolveReturnUrl((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'), $idBerkas));
    }

    public function buka(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        try {
            $ok = (new ArsipBerkasModel(Database::pdo()))->bukaBerkas($idBerkas);
            if ($ok) {
                $this->flash('success', 'Berkas berhasil dibuka kembali.', 'Berkas Dibuka');
            } else {
                $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Diizinkan');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::buka error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat membuka kembali berkas.', 'Gagal');
        }

        $this->redirect($this->resolveReturnUrl((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'), $idBerkas));
    }

    public function assignDoc(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $idDoc = isset($_POST['id_doc']) ? (int) $_POST['id_doc'] : 0;
        $returnBerkasId = isset($_POST['return_berkas_id']) ? (int) $_POST['return_berkas_id'] : $idBerkas;
        $returnPage = trim((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'));

        try {
            $ok = (new ArsipBerkasModel(Database::pdo()))->assignDoc($idBerkas, $idDoc);
            if ($ok) {
                $this->flash('success', 'Dokumen berhasil dimasukkan / dipindahkan ke berkas tujuan.', 'Berhasil');
            } else {
                $this->flash('warning', 'Berkas tujuan atau dokumen tidak ditemukan.', 'Gagal');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Diizinkan');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::assignDoc error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memasukkan dokumen ke berkas.', 'Gagal');
        }

        if ($returnPage === 'arsip_berkas_belum') {
            $this->redirect(AppUrlHelper::url('?page=arsip_berkas&tab=belum'));
        }
        $this->redirect($this->resolveReturnUrl($returnPage, $returnBerkasId > 0 ? $returnBerkasId : $idBerkas));
    }

    public function removeDoc(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idDoc = isset($_POST['id_doc']) ? (int) $_POST['id_doc'] : 0;
        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;

        try {
            $ok = (new ArsipBerkasModel(Database::pdo()))->removeDoc($idDoc);
            if ($ok) {
                $this->flash('success', 'Dokumen berhasil dilepas dari berkas. Nilai retensi terakhir tetap tersimpan sebagai snapshot.', 'Item Dilepas');
            } else {
                $this->flash('warning', 'Dokumen tidak ditemukan atau belum tergabung dalam berkas.', 'Gagal');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Diizinkan');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::removeDoc error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat melepas dokumen dari berkas.', 'Gagal');
        }

        $this->redirect($this->resolveReturnUrl((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'), $idBerkas));
    }

    public function reorderItems(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $model = new ArsipBerkasModel(Database::pdo());

        try {
            $orderedIds = [];
            if (isset($_POST['ordered_doc_ids']) && is_array($_POST['ordered_doc_ids'])) {
                $orderedIds = array_values(array_filter(array_map('intval', $_POST['ordered_doc_ids']), static fn (int $v): bool => $v > 0));
            } elseif (isset($_POST['move_doc_id'], $_POST['direction'])) {
                $moveId = (int) $_POST['move_doc_id'];
                $dir = strtolower(trim((string) $_POST['direction']));
                $berkas = $model->findWithItems($idBerkas);
                if ($berkas !== null) {
                    $ids = array_map(static fn (array $r): int => (int) $r['id_doc'], $berkas['items'] ?? []);
                    $idx = array_search($moveId, $ids, true);
                    if ($idx !== false) {
                        $swapIdx = $dir === 'up' ? $idx - 1 : $idx + 1;
                        if (isset($ids[$swapIdx])) {
                            [$ids[$idx], $ids[$swapIdx]] = [$ids[$swapIdx], $ids[$idx]];
                        }
                    }
                    $orderedIds = $ids;
                }
            }

            if ($orderedIds !== [] && $model->reorderItems($idBerkas, $orderedIds)) {
                $this->flash('success', 'Urutan item arsip di dalam berkas berhasil diperbarui.', 'Urutan Disimpan');
            } else {
                $this->flash('warning', 'Tidak ada perubahan urutan item yang valid.', 'Peringatan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Diizinkan');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::reorderItems error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengurutkan item berkas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas));
    }

    public function renumber(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $tahun = isset($_POST['tahun_berkas']) ? (int) $_POST['tahun_berkas'] : 0;
        $grup = strtoupper(trim((string) ($_POST['grup_primer'] ?? '')));

        try {
            if ($tahun < 1900 || $tahun > 2155 || $grup === '') {
                throw new InvalidArgumentException('Pilih tahun dan grup primer yang valid untuk dirapikan.');
            }
            $count = (new ArsipBerkasModel(Database::pdo()))->renumberGroup($tahun, $grup);
            if ($count > 0) {
                $this->flash('success', "Berhasil merapikan {$count} nomor berkas pada grup {$grup} tahun {$tahun}.", 'Nomor Dirapikan');
            } else {
                $this->flash('info', "Tidak ada berkas pada grup {$grup} tahun {$tahun} untuk dirapikan.", 'Tidak Ada Data');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::renumber error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat merapikan nomor berkas.', 'Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_berkas'));
    }

    public function setPenyusutan(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        $newStatus = strtolower(trim((string) ($_POST['status_penyusutan'] ?? '')));
        $catatan = isset($_POST['catatan']) ? (string) $_POST['catatan'] : null;

        try {
            $ok = (new ArsipBerkasModel(Database::pdo()))->setPenyusutan($idBerkas, $newStatus, $catatan);
            if ($ok) {
                $this->flash('success', "Status penyusutan berkas berhasil diubah menjadi '{$newStatus}'.", 'Status Diperbarui');
            } else {
                $this->flash('error', 'Berkas arsip tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Aksi Ditolak');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::setPenyusutan error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengubah status penyusutan berkas.', 'Gagal');
        }

        $this->redirect($this->resolveReturnUrl((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'), $idBerkas));
    }

    public function purgeFiles(): void
    {
        AuthHelper::requireRoles(self::PURGE_ROLES);
        CsrfHelper::requireValid();

        $idBerkas = isset($_POST['id_berkas']) ? (int) $_POST['id_berkas'] : 0;
        try {
            $purged = (new ArsipBerkasModel(Database::pdo()))->purgeMusnahFiles($idBerkas);
            if ($purged > 0) {
                $this->flash(
                    'success',
                    "{$purged} berkas PDF fisik berhasil dihapus permanen. Metadata arsip tetap tersimpan sebagai jejak audit.",
                    'PDF Fisik Dihapus'
                );
            } else {
                $this->flash('info', 'Tidak ada berkas PDF fisik tersisa pada berkas ini.', 'Sudah Bersih');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Aksi Ditolak');
        } catch (Throwable $e) {
            error_log('ArsipBerkasController::purgeFiles error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus berkas PDF fisik.', 'Gagal');
        }

        $this->redirect($this->resolveReturnUrl((string) ($_POST['return_page'] ?? 'arsip_berkas_detail'), $idBerkas));
    }

    public function searchApi(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES, true);

        $params = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
            'per_page' => min(50, max(1, (int) ($_GET['per_page'] ?? 10))),
        ];
        if (!empty($_GET['tahun_berkas']) || !empty($_GET['tahun'])) {
            $params['tahun_berkas'] = (int) ($_GET['tahun_berkas'] ?? $_GET['tahun']);
        }
        if (!empty($_GET['grup_primer']) || !empty($_GET['grup'])) {
            $params['grup_primer'] = trim((string) ($_GET['grup_primer'] ?? $_GET['grup']));
        }
        if (!empty($_GET['kode_klasifikasi']) || !empty($_GET['kode_klas'])) {
            $params['kode_klasifikasi'] = trim((string) ($_GET['kode_klasifikasi'] ?? $_GET['kode_klas']));
        }
        if (!empty($_GET['status_penyusutan'])) {
            $params['status_penyusutan'] = trim((string) $_GET['status_penyusutan']);
        }
        if (!empty($_GET['status_group'])) {
            $params['status_group'] = trim((string) $_GET['status_group']);
        }
        if (!empty($_GET['status_berkas'])) {
            $params['status_berkas'] = trim((string) $_GET['status_berkas']);
        }
        if (isset($_GET['is_vital']) && $_GET['is_vital'] !== '') {
            $params['is_vital'] = (int) $_GET['is_vital'];
        }
        $rawIncludeMusnah = $_GET['include_musnah'] ?? null;
        $params['include_musnah'] = ($rawIncludeMusnah !== null && $rawIncludeMusnah !== '')
            ? (filter_var($rawIncludeMusnah, FILTER_VALIDATE_BOOLEAN) === true)
            : false;

        $result = (new ArsipBerkasModel(Database::pdo()))->searchPaginated($params);
        $totalPages = max(1, (int) ceil($result['total'] / max(1, $result['per_page'])));

        $this->json([
            'ok' => true,
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'total_pages' => $totalPages,
        ]);
    }

    private function resolveReturnUrl(string $candidate, int $idBerkas): string
    {
        $clean = trim($candidate);
        if (!in_array($clean, self::ALLOWED_RETURN_PAGES, true)) {
            $clean = $idBerkas > 0 ? 'arsip_berkas_detail' : 'arsip_berkas';
        }
        if ($clean === 'arsip_berkas_detail' && $idBerkas > 0) {
            return AppUrlHelper::url('?page=arsip_berkas_detail&id=' . $idBerkas);
        }
        return AppUrlHelper::url('?page=' . ($clean === 'arsip_berkas_detail' ? 'arsip_berkas' : $clean));
    }
}
