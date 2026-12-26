<?php
declare(strict_types=1);

final class PegawaiController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian', 'keuangan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $pegawaiList = (new PegawaiModel($pdo))->all();
        $role = AuthHelper::role();
        $isKeuangan = ($role === 'keuangan');
        $canManageFull = in_array($role, ['administrator', 'kepegawaian'], true);

        $this->render('kepegawaian/pegawai', [
            'pageTitle' => 'Master Pegawai — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Master Data Pegawai',
            'breadcrumb' => $isKeuangan
                ? 'Kepegawaian / Daftar Pegawai (Pembaruan Data Keuangan)'
                : 'Kepegawaian / Master Data Pegawai',
            'settings' => $settings,
            'pegawaiList' => $pegawaiList,
            'role' => $role,
            'isKeuangan' => $isKeuangan,
            'canManageFull' => $canManageFull,
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        try {
            (new PegawaiModel(Database::pdo()))->create($_POST);
            $this->flash('success', 'Data pegawai baru berhasil ditambahkan.', 'Berhasil');
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Menambah Pegawai');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian', 'keuangan']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pegawai']) ? (int) $_POST['id_pegawai'] : 0;
        $model = new PegawaiModel(Database::pdo());

        if ($id <= 0 || $model->find($id) === null) {
            $this->flash('error', 'Data pegawai tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
        }

        $role = AuthHelper::role();

        try {
            if ($role === 'keuangan') {
                // Strictly allow ONLY financial columns for keuangan role
                $financialPayload = [];
                foreach (PegawaiModel::FINANCIAL_FIELDS as $field) {
                    if (array_key_exists($field, $_POST)) {
                        $financialPayload[$field] = $_POST[$field];
                    }
                }
                $model->updateFinancialFields($id, $financialPayload);
                $this->flash('success', 'Data keuangan pegawai (pangkat, tingkat biaya, tgl lahir, rekening, bank) berhasil diperbarui.', 'Tersimpan');
            } else {
                $model->updateFull($id, $_POST);
                $this->flash('success', 'Data pegawai berhasil diperbarui.', 'Tersimpan');
            }
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Gagal Memperbarui Pegawai');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
    }

    public function delete(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_pegawai']) ? (int) $_POST['id_pegawai'] : 0;
        $model = new PegawaiModel(Database::pdo());

        try {
            $result = $model->deleteSafe($id);
            if ($result === 'not_found') {
                $this->flash('error', 'Data pegawai tidak ditemukan.', 'Tidak Ditemukan');
            } elseif ($result === 'referenced') {
                $this->flash('error', 'Pegawai ini masih memiliki riwayat cuti atau perjalanan dinas sehingga tidak dapat dihapus.', 'Tidak Dapat Dihapus');
            } else {
                $this->flash('success', 'Data pegawai berhasil dihapus.', 'Terhapus');
            }
        } catch (Throwable) {
            $this->flash('error', 'Data pegawai gagal dihapus karena masih terkait dengan data lain.', 'Gagal Menghapus');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
    }

    public function import(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);
        CsrfHelper::requireValid();

        $file = $_FILES['file_csv'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Pilih berkas CSV yang valid untuk diimpor.', 'Berkas Tidak Valid');
            $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $origName = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($ext !== 'csv') {
            $this->flash('error', 'Hanya berkas berekstensi .csv yang diizinkan.', 'Format Ditolak');
            $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
        }

        if ($size <= 0 || $size > 5 * 1024 * 1024 || !is_uploaded_file($tmpName)) {
            $this->flash('error', 'Ukuran atau sumber berkas CSV tidak valid (maks. 5 MB).', 'Format Ditolak');
            $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) ($finfo->file($tmpName) ?: ''));
        $allowedMimes = [
            'text/csv',
            'text/plain',
            'application/csv',
            'application/vnd.ms-excel',
            'text/x-comma-separated-values',
            'text/comma-separated-values',
        ];
        if (!in_array($mime, $allowedMimes, true)) {
            $this->flash('error', 'Tipe berkas tidak dikenali sebagai CSV (' . $mime . ').', 'Format Ditolak');
            $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
        }

        try {
            $count = (new PegawaiModel(Database::pdo()))->importCsv($tmpName);
            $this->flash('success', "Berhasil mengimpor {$count} data pegawai dari CSV.", 'Import Selesai');
        } catch (Throwable $e) {
            $this->flash('error', 'Gagal mengimpor CSV: ' . $e->getMessage(), 'Import Gagal');
        }

        $this->redirect(AppUrlHelper::url('?page=data_pegawai'));
    }

    public function export(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian', 'keuangan']);

        $rows = (new PegawaiModel(Database::pdo()))->all();
        $filename = 'data_pegawai_' . date('Ymd_His') . '.csv';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . SecurityHelper::sanitizeFilename($filename) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, PegawaiModel::CSV_HEADERS_NEW, ';', '"', '\\');
            foreach ($rows as $r) {
                fputcsv($out, [
                    SecurityHelper::sanitizeCsvCell((string) ($r['nama_lengkap'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['nip'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['jabatan'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['unit_kerja'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['tmt_cpns'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['no_hp'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['pangkat_golongan'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['tingkat_biaya'] ?? 'C')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['tanggal_lahir'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['no_rekening'] ?? '')),
                    SecurityHelper::sanitizeCsvCell((string) ($r['nama_bank'] ?? '')),
                ], ';', '"', '\\');
            }
            fclose($out);
        }
        exit;
    }

    public function downloadTemplate(): void
    {
        AuthHelper::requireRoles(['administrator', 'kepegawaian']);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_import_pegawai_11kolom.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo PegawaiModel::csvTemplate();
        exit;
    }
}
