<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PdfToolService')) {
    require_once $sarsipRoot . '/services/PdfToolService.php';
}
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}

final class PdfToolsController extends Controller
{
    private const ALLOWED_ROLES = ['administrator', 'admin'];
    private const MAX_PDF_BYTES = 20 * 1024 * 1024; // 20 MB per file
    private const MAX_MERGE_FILES = 20;

    public function index(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES);

        $settings = (new AppSettingModel(Database::pdo()))->get();
        $gsAvailable = (new PdfToolService())->detectGhostscript() !== null;

        $this->render('arsip/tools_pdf', [
            'pageTitle' => 'Alat PDF — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Alat PDF (Gabung & Pisah)',
            'breadcrumb' => 'Arsip & Persuratan / Alat PDF',
            'settings' => $settings,
            'gsAvailable' => $gsAvailable,
            'maxPdfMb' => (int) (self::MAX_PDF_BYTES / (1024 * 1024)),
            'maxMergeFiles' => self::MAX_MERGE_FILES,
            'extraScripts' => [
                'js/pdf.min.js',
                'vendor/sortablejs/Sortable.min.js',
            ],
        ], 'app');
    }

    public function merge(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES, true);
        CsrfHelper::requireValid(true);

        $outputPath = null;
        try {
            if (!isset($_FILES['files']) || !is_array($_FILES['files']['name'] ?? null)) {
                throw new InvalidArgumentException('Unggah minimal 2 file PDF untuk digabungkan.');
            }

            $names = $_FILES['files']['name'];
            $tmpNames = $_FILES['files']['tmp_name'] ?? [];
            $errors = $_FILES['files']['error'] ?? [];
            $sizes = $_FILES['files']['size'] ?? [];

            $count = count($names);
            if ($count < 2) {
                throw new InvalidArgumentException('Minimal 2 file PDF diperlukan untuk penggabungan.');
            }
            if ($count > self::MAX_MERGE_FILES) {
                throw new InvalidArgumentException('Maksimal ' . self::MAX_MERGE_FILES . ' file PDF per penggabungan.');
            }

            $pdfPaths = [];
            for ($i = 0; $i < $count; $i++) {
                $fileItem = [
                    'name' => (string) ($names[$i] ?? ''),
                    'tmp_name' => (string) ($tmpNames[$i] ?? ''),
                    'error' => (int) ($errors[$i] ?? UPLOAD_ERR_NO_FILE),
                    'size' => (int) ($sizes[$i] ?? 0),
                ];
                $pdfPaths[] = $this->validateUploadedPdf($fileItem, 'File ke-' . ($i + 1));
            }

            $service = new PdfToolService();
            $outputPath = $service->merge($pdfPaths);

            $downloadName = 'Merged_ESAR_' . date('Ymd_His') . '.pdf';
            $this->streamAndCleanup($outputPath, 'application/pdf', $downloadName);
            $outputPath = null;
        } catch (InvalidArgumentException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('[PdfToolsController::merge] ' . $e->getMessage());
            $this->json([
                'ok' => false,
                'message' => 'Gagal menggabungkan file PDF. Pastikan seluruh berkas tidak rusak atau terenkripsi.',
            ], 500);
        } finally {
            if (is_string($outputPath) && is_file($outputPath)) {
                @unlink($outputPath);
            }
        }
    }

    public function split(): void
    {
        AuthHelper::requireRoles(self::ALLOWED_ROLES, true);
        CsrfHelper::requireValid(true);

        $outputPath = null;
        try {
            if (!isset($_FILES['file_pdf']) || !is_array($_FILES['file_pdf'])) {
                throw new InvalidArgumentException('Pilih 1 file PDF terlebih dahulu.');
            }

            $tmpPath = $this->validateUploadedPdf($_FILES['file_pdf'], 'Dokumen PDF');
            $rangeHal = trim((string) ($_POST['range_hal'] ?? ''));
            $mode = strtolower(trim((string) ($_POST['mode_output'] ?? 'range')));
            if (!in_array($mode, ['range', 'all'], true)) {
                $mode = 'range';
            }

            $service = new PdfToolService();
            if ($mode === 'all') {
                $outputPath = $service->splitToZip($tmpPath, $rangeHal);
                $downloadName = 'Split_ESAR_' . date('Ymd_His') . '.zip';
                $this->streamAndCleanup($outputPath, 'application/zip', $downloadName);
            } else {
                $outputPath = $service->split($tmpPath, $rangeHal);
                $downloadName = 'Split_ESAR_' . date('Ymd_His') . '.pdf';
                $this->streamAndCleanup($outputPath, 'application/pdf', $downloadName);
            }
            $outputPath = null;
        } catch (InvalidArgumentException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('[PdfToolsController::split] ' . $e->getMessage());
            $this->json([
                'ok' => false,
                'message' => 'Gagal memisahkan file PDF. Pastikan rentang halaman valid dan berkas tidak terenkripsi.',
            ], 500);
        } finally {
            if (is_string($outputPath) && is_file($outputPath)) {
                @unlink($outputPath);
            }
        }
    }

    /**
     * @param array<string, mixed> $file
     */
    private function validateUploadedPdf(array $file, string $label): string
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException("{$label} gagal diunggah. Pastikan ukuran berkas sesuai batas.");
        }

        $name = (string) ($file['name'] ?? '');
        $tmpName = (string) ($file['tmp_name'] ?? '');
        $reportedSize = (int) ($file['size'] ?? 0);

        if ($name === '' || $tmpName === '' || !is_file($tmpName)) {
            throw new InvalidArgumentException("{$label} tidak ditemukan di server.");
        }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            throw new InvalidArgumentException("{$label} harus berekstensi .pdf.");
        }

        $actualSize = filesize($tmpName);
        if ($reportedSize <= 0 || $actualSize === false || $actualSize <= 0) {
            throw new InvalidArgumentException("{$label} kosong atau rusak.");
        }
        if ($reportedSize > self::MAX_PDF_BYTES || $actualSize > self::MAX_PDF_BYTES) {
            $mb = (int) (self::MAX_PDF_BYTES / (1024 * 1024));
            throw new InvalidArgumentException("{$label} melebihi batas ukuran maksimum {$mb} MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) ($finfo->file($tmpName) ?: ''));
        if ($mime !== 'application/pdf') {
            throw new InvalidArgumentException("{$label} bukan dokumen PDF yang valid.");
        }

        if (!is_uploaded_file($tmpName)) {
            throw new InvalidArgumentException("Sumber unggahan {$label} tidak valid.");
        }

        return $tmpName;
    }

    private function streamAndCleanup(string $absPath, string $mime, string $downloadName): void
    {
        if (!is_file($absPath)) {
            throw new RuntimeException('Berkas keluaran tidak ditemukan.');
        }

        $safeName = SecurityHelper::sanitizeFilename($downloadName);
        $size = filesize($absPath);

        if (!headers_sent()) {
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            header('Content-Length: ' . (string) ($size !== false ? $size : 0));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        readfile($absPath);
        @unlink($absPath);
        exit;
    }
}
