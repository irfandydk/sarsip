<?php
declare(strict_types=1);

final class BackupController extends Controller
{
    public function index(): void
    {
        AuthHelper::requireRoles(['administrator']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $service = new BackupService($pdo);
        $stats = $service->getBackupStats();

        $this->render('admin/backup_restore', [
            'pageTitle' => 'Backup & Restore — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Backup & Restore',
            'breadcrumb' => 'Sistem / Pencadangan Database & Berkas',
            'settings' => $settings,
            'stats' => $stats,
        ], 'app');
    }

    public function downloadDb(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        @set_time_limit(0);

        try {
            $service = new BackupService(Database::pdo());
            $sql = $service->generateSqlDump();
            $filename = 'db_sarsip_' . date('Y-m-d_H-i-s') . '.sql';

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . (string) strlen($sql));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
            echo $sql;
            exit;
        } catch (Throwable $e) {
            $this->flash('error', 'Gagal membuat backup database: ' . $e->getMessage(), 'Backup Gagal');
            $this->redirect(AppUrlHelper::url('?page=backup_restore'));
        }
    }

    public function downloadFiles(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        @set_time_limit(0);
        $zipPath = null;

        try {
            $service = new BackupService(Database::pdo());
            $zipPath = $service->createUploadsZip();
            $filename = 'uploads_sarsip_' . date('Y-m-d_H-i-s') . '.zip';

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . (string) filesize($zipPath));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
            readfile($zipPath);
            @unlink($zipPath);
            exit;
        } catch (Throwable $e) {
            if ($zipPath !== null && is_file($zipPath)) {
                @unlink($zipPath);
            }
            $this->flash('error', 'Gagal membuat arsip file uploads: ' . $e->getMessage(), 'Backup Gagal');
            $this->redirect(AppUrlHelper::url('?page=backup_restore'));
        }
    }

    public function restore(): void
    {
        AuthHelper::requireRoles(['administrator']);
        CsrfHelper::requireValid();

        @set_time_limit(0);

        if (!isset($_FILES['file_sql']) || (int) ($_FILES['file_sql']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->flash('error', 'Silakan pilih file backup .sql terlebih dahulu.', 'Validasi Gagal');
            $this->redirect(AppUrlHelper::url('?page=backup_restore'));
        }

        $tmpDir = UPLOADS_DIR . '/tmp_restore';
        $storedPath = null;

        try {
            $storedName = UploadHelper::store(
                $_FILES['file_sql'],
                'tmp_restore',
                ['sql'],
                [
                    'text/plain',
                    'text/x-sql',
                    'application/sql',
                    'application/x-sql',
                    'text/sql',
                    'application/octet-stream',
                ],
                50 * 1024 * 1024
            );
            $storedPath = $tmpDir . DIRECTORY_SEPARATOR . $storedName;

            $service = new BackupService(Database::pdo());
            $result = $service->restoreSql($storedPath);

            if ($result['ok']) {
                $this->flash('success', $result['message'], 'Restore Berhasil');
            } else {
                $this->flash('error', $result['message'], 'Restore Gagal');
            }
        } catch (Throwable $e) {
            $this->flash('error', $e->getMessage(), 'Restore Ditolak');
        } finally {
            if ($storedPath !== null && is_file($storedPath)) {
                @unlink($storedPath);
            }
            @rmdir($tmpDir);
        }

        $this->redirect(AppUrlHelper::url('?page=backup_restore'));
    }
}
