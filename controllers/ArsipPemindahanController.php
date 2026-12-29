<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('ArsipPemindahanModel')) {
    require_once $sarsipRoot . '/models/ArsipPemindahanModel.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('DateHelper')) {
    require_once $sarsipRoot . '/helpers/DateHelper.php';
}

final class ArsipPemindahanController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $model = new ArsipPemindahanModel($pdo);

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
        $rawStatus = strtolower(trim((string) ($_GET['status'] ?? '')));
        if (in_array($rawStatus, ArsipPemindahanModel::STATUS_LIST, true)) {
            $filters['status'] = $rawStatus;
        }

        $rows = $model->all($filters);
        $stats = $model->stats($selectedTahun);
        $availableYears = $model->availableYears();
        $eligibleBerkas = $model->listEligibleBerkas(0);
        $todayWita = RetentionService::todayWita();

        $this->render('arsip/pemindahan_list', [
            'pageTitle' => 'Pemindahan Arsip Inaktif — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Pemindahan Arsip Inaktif',
            'breadcrumb' => 'Arsip & Persuratan / Pemindahan Inaktif',
            'settings' => $settings,
            'rows' => $rows,
            'stats' => $stats,
            'availableYears' => $availableYears,
            'selectedTahun' => $selectedTahun,
            'eligibleBerkas' => $eligibleBerkas,
            'todayWita' => $todayWita,
            'currentYear' => (int) substr($todayWita, 0, 4),
        ], 'app');
    }

    public function detail(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $model = new ArsipPemindahanModel($pdo);
        $ba = $model->findWithBerkas($id, false);
        if ($ba === null) {
            Router::renderError(404, 'Berita Acara Tidak Ditemukan', 'Data Berita Acara Pemindahan yang diminta tidak ditemukan.', false);
            return;
        }

        $settings = (new AppSettingModel($pdo))->get();
        $isDraft = ((string) ($ba['status'] ?? 'draft')) === ArsipPemindahanModel::STATUS_DRAFT;
        $eligibleBerkas = $isDraft ? $model->listEligibleBerkas($id) : [];

        $this->render('arsip/pemindahan_detail', [
            'pageTitle' => 'Detail BA Pemindahan ' . ($ba['nomor_ba'] ?? '') . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Detail Berita Acara Pemindahan',
            'breadcrumb' => 'Arsip & Persuratan / Pemindahan Inaktif / Detail',
            'settings' => $settings,
            'ba' => $ba,
            'eligibleBerkas' => $eligibleBerkas,
            'isDraft' => $isDraft,
            'hasExcelService' => is_file((defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/services/ArsipExcelExportService.php'),
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $model = new ArsipPemindahanModel(Database::pdo());
        $berkasIds = $this->readBerkasIds($_POST['berkas_ids'] ?? []);

        try {
            $newId = $model->create($this->readBaPayload($_POST), $berkasIds, (int) AuthHelper::id());
            $this->flash('success', 'Draft Berita Acara Pemindahan berhasil dibuat.', 'Draft Tersimpan');
            $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $newId));
            return;
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Validasi Gagal');
        } catch (Throwable $e) {
            error_log('[ArsipPemindahanController::store] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan Berita Acara Pemindahan.', 'Gagal Menyimpan');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pemindahan']) ? (int) $_POST['id_pemindahan'] : 0;
        if ($id <= 0) {
            $this->flash('warning', 'ID Berita Acara tidak valid.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan'));
            return;
        }

        $model = new ArsipPemindahanModel(Database::pdo());
        $berkasIds = $this->readBerkasIds($_POST['berkas_ids'] ?? []);

        try {
            $ok = $model->update($id, $this->readBaPayload($_POST), $berkasIds);
            if ($ok) {
                $this->flash('success', 'Draft Berita Acara Pemindahan berhasil diperbarui.', 'Perubahan Disimpan');
            } else {
                $this->flash('warning', 'Berita Acara Pemindahan tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Diubah');
        } catch (Throwable $e) {
            error_log('[ArsipPemindahanController::update] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat memperbarui Berita Acara Pemindahan.', 'Gagal Memperbarui');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $id));
    }

    public function sahkan(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pemindahan']) ? (int) $_POST['id_pemindahan'] : 0;
        if ($id <= 0) {
            $this->flash('warning', 'ID Berita Acara tidak valid.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan'));
            return;
        }

        $model = new ArsipPemindahanModel(Database::pdo());

        try {
            $ok = $model->sahkan($id);
            if ($ok) {
                $this->flash('success', 'Berita Acara Pemindahan telah disahkan dan seluruh berkas terkait berstatus Dipindahkan.', 'Pemindahan Disahkan');
            } else {
                $this->flash('warning', 'Berita Acara Pemindahan tidak ditemukan.', 'Tidak Ditemukan');
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Tidak Dapat Disahkan');
        } catch (Throwable $e) {
            error_log('[ArsipPemindahanController::sahkan] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat mengesahkan Berita Acara Pemindahan.', 'Gagal Mengesahkan');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $id));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pemindahan']) ? (int) $_POST['id_pemindahan'] : 0;
        $model = new ArsipPemindahanModel(Database::pdo());

        try {
            $ok = $model->delete($id);
            if ($ok) {
                $this->flash('success', 'Draft Berita Acara Pemindahan dihapus dan seluruh berkas dikembalikan ke status Inaktif.', 'Draft Dihapus');
                $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan'));
                return;
            }
            $this->flash('warning', 'Berita Acara Pemindahan tidak ditemukan.', 'Tidak Ditemukan');
        } catch (InvalidArgumentException $e) {
            $this->flash('warning', $e->getMessage(), 'Terkunci');
            $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan_detail&id=' . $id));
            return;
        } catch (Throwable $e) {
            error_log('[ArsipPemindahanController::delete] ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menghapus Berita Acara Pemindahan.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=arsip_pemindahan'));
    }

    public function cetakLampiran(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $mode = strtolower(trim((string) ($_GET['mode'] ?? 'berkas'))) === 'isi' ? 'isi' : 'berkas';

        $pdo = Database::pdo();
        $model = new ArsipPemindahanModel($pdo);
        $ba = $model->findWithBerkas($id, $mode === 'isi');
        if ($ba === null) {
            Router::renderError(404, 'Berita Acara Tidak Ditemukan', 'Data Berita Acara Pemindahan tidak ditemukan.', false);
            return;
        }

        $settings = (new AppSettingModel($pdo))->get();
        $this->render('arsip/cetak_lampiran_pemindahan', [
            'pageTitle' => 'Lampiran BA Pemindahan ' . ($ba['nomor_ba'] ?? ''),
            'orientation' => 'landscape',
            'settings' => $settings,
            'ba' => $ba,
            'mode' => $mode,
        ], 'print');
    }

    public function exportXlsx(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $pdo = Database::pdo();
        $ba = (new ArsipPemindahanModel($pdo))->findWithBerkas($id, true);
        if ($ba === null) {
            Router::renderError(404, 'Berita Acara Tidak Ditemukan', 'Data Berita Acara Pemindahan tidak ditemukan.', false);
            return;
        }

        $svcPath = (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/services/ArsipExcelExportService.php';
        if (!class_exists('ArsipExcelExportService')) {
            require_once $svcPath;
        }

        $settings = (new AppSettingModel($pdo))->get();
        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_pindah_');
        if ($tmpBase === false) {
            Router::renderError(500, 'Ekspor Excel Gagal', 'Tidak dapat membuat berkas sementara di server.', false);
            return;
        }
        $tmpXlsx = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        try {
            $groups = ArsipExcelExportService::buildGroupsFromBerkas(is_array($ba['berkas'] ?? null) ? $ba['berkas'] : []);
            $meta = [
                'nama_unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? ''),
                'arsip_pencipta' => (string) ($settings['arsip_pencipta'] ?? ''),
                'arsip_substansi' => (string) ($settings['arsip_substansi'] ?? ''),
                'alamat' => (string) ($settings['kop_alamat_baris_1'] ?? ($settings['alamat_instansi'] ?? '')),
                'nama_pimpinan' => (string) ($settings['nama_pimpinan'] ?? ''),
                'nip_pimpinan' => (string) ($settings['nip_pimpinan'] ?? ''),
                'jabatan_pimpinan' => (string) ($settings['jabatan_pimpinan'] ?? ''),
            ];
            ArsipExcelExportService::buildLampiranPemindahan($ba, $groups, $meta, $tmpXlsx);
            $safeSlug = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($ba['nomor_ba'] ?? (string) $id)) ?: (string) $id;
            $safeName = SecurityHelper::sanitizeFilename('Lampiran_Pemindahan_' . $safeSlug . '.xlsx');
            if (!str_ends_with(strtolower($safeName), '.xlsx')) {
                $safeName .= '.xlsx';
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $safeName . '"');
                header('Content-Length: ' . (string) filesize($tmpXlsx));
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('X-Content-Type-Options: nosniff');
            }
            readfile($tmpXlsx);
        } catch (Throwable $e) {
            error_log('[ArsipPemindahanController::exportXlsx] ' . $e->getMessage());
            Router::renderError(500, 'Ekspor Excel Gagal', 'Terjadi kesalahan saat membuat berkas Excel Lampiran Pemindahan.', false);
        } finally {
            if (is_file($tmpXlsx)) {
                @unlink($tmpXlsx);
            }
        }
    }

    /**
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private function readBaPayload(array $src): array
    {
        return [
            'nomor_ba' => (string) ($src['nomor_ba'] ?? ''),
            'tgl_pemindahan' => (string) ($src['tgl_pemindahan'] ?? ''),
            'tahun_pelaporan' => isset($src['tahun_pelaporan']) ? (int) $src['tahun_pelaporan'] : (int) substr(RetentionService::todayWita(), 0, 4),
            'pihak_pertama_pegawai_id' => isset($src['pihak_pertama_pegawai_id']) && (int) $src['pihak_pertama_pegawai_id'] > 0 ? (int) $src['pihak_pertama_pegawai_id'] : null,
            'pihak_pertama_nama' => (string) ($src['pihak_pertama_nama'] ?? ''),
            'pihak_pertama_nip' => (string) ($src['pihak_pertama_nip'] ?? ''),
            'pihak_pertama_pangkat' => (string) ($src['pihak_pertama_pangkat'] ?? ''),
            'pihak_pertama_jabatan' => (string) ($src['pihak_pertama_jabatan'] ?? ''),
            'pihak_kedua_pegawai_id' => isset($src['pihak_kedua_pegawai_id']) && (int) $src['pihak_kedua_pegawai_id'] > 0 ? (int) $src['pihak_kedua_pegawai_id'] : null,
            'pihak_kedua_nama' => (string) ($src['pihak_kedua_nama'] ?? ''),
            'pihak_kedua_nip' => (string) ($src['pihak_kedua_nip'] ?? ''),
            'pihak_kedua_pangkat' => (string) ($src['pihak_kedua_pangkat'] ?? ''),
            'pihak_kedua_jabatan' => (string) ($src['pihak_kedua_jabatan'] ?? ''),
            'mengetahui_pegawai_id' => isset($src['mengetahui_pegawai_id']) && (int) $src['mengetahui_pegawai_id'] > 0 ? (int) $src['mengetahui_pegawai_id'] : null,
            'mengetahui_nama' => (string) ($src['mengetahui_nama'] ?? ''),
            'mengetahui_nip' => (string) ($src['mengetahui_nip'] ?? ''),
            'mengetahui_pangkat' => (string) ($src['mengetahui_pangkat'] ?? ''),
            'mengetahui_jabatan' => (string) ($src['mengetahui_jabatan'] ?? ''),
            'lokasi_tujuan' => (string) ($src['lokasi_tujuan'] ?? ''),
            'keterangan' => (string) ($src['keterangan'] ?? ''),
        ];
    }

    /**
     * @return int[]
     */
    private function readBerkasIds(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $val) {
            if (is_numeric($val) && (int) $val > 0) {
                $ids[] = (int) $val;
            }
        }
        return array_values(array_unique($ids));
    }
}
