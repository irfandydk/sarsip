<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('DocStyleHelper')) {
    require_once $sarsipRoot . '/helpers/DocStyleHelper.php';
}
if (!class_exists('DocumentCanvasModel')) {
    require_once $sarsipRoot . '/models/DocumentCanvasModel.php';
}
if (!class_exists('DocumentCanvasService')) {
    require_once $sarsipRoot . '/services/DocumentCanvasService.php';
}
if (!class_exists('WordExportService')) {
    require_once $sarsipRoot . '/services/WordExportService.php';
}
if (!class_exists('TemplatePageStyle')) {
    require_once $sarsipRoot . '/services/doc_template/TemplatePageStyle.php';
}
if (!class_exists('TemplateBlockNormalizer')) {
    require_once $sarsipRoot . '/services/doc_template/TemplateBlockNormalizer.php';
}
if (!class_exists('LibreOfficePdfService')) {
    require_once $sarsipRoot . '/services/doc_template/LibreOfficePdfService.php';
}

final class DocCanvasApiController extends Controller
{
    public function show(): void
    {
        $params = $this->readIdentity($_GET, false);
        DocumentCanvasService::authorizeDoc($params['doc_type'], $params['ref_id'], false);

        try {
            $doc = DocumentCanvasService::resolve($params['doc_type'], $params['ref_id'], $params['sub_id']);
        } catch (RuntimeException $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 404;
            Router::renderError($code, 'Dokumen Tidak Tersedia', $e->getMessage(), false);
            return;
        }

        $settings = (new AppSettingModel())->get();
        $isPreview = (string) ($_GET['preview'] ?? '') === '1';
        $autoDownload = strtolower(trim((string) ($_GET['autodownload'] ?? ''))) === 'pdf' ? 'pdf' : '';

        if ($isPreview) {
            $this->render('components/doc_canvas_preview', [
                'pageTitle' => (string) ($doc['title'] ?? 'Pratinjau Dokumen'),
                'settings' => $settings,
                'doc' => $doc,
                'autoDownload' => $autoDownload,
            ], 'none');
            return;
        }

        $navDocs = [];
        $navCurrentIdx = -1;
        $navPrev = null;
        $navNext = null;
        if (str_starts_with($params['doc_type'], 'sppd_')) {
            if (!class_exists('SppdModel')) {
                require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/SppdModel.php';
            }
            $trip = (new SppdModel())->findDetail($params['ref_id']);
            if (is_array($trip)) {
                $navDocs = DocumentCanvasService::listSppdDocuments($trip, true);
                foreach ($navDocs as $idx => $item) {
                    if (
                        (string) ($item['doc_type'] ?? '') === $params['doc_type']
                        && (int) ($item['sub_id'] ?? 0) === $params['sub_id']
                    ) {
                        $navCurrentIdx = $idx;
                        break;
                    }
                }
                if ($navCurrentIdx === -1 && $params['sub_id'] === 0 && in_array($params['doc_type'], ['sppd_mandiri', 'sppd_visum'], true)) {
                    foreach ($navDocs as $idx => $item) {
                        if ((string) ($item['doc_type'] ?? '') === $params['doc_type']) {
                            $navCurrentIdx = $idx;
                            break;
                        }
                    }
                }
                if ($navCurrentIdx > 0) {
                    $navPrev = $navDocs[$navCurrentIdx - 1];
                }
                if ($navCurrentIdx >= 0 && $navCurrentIdx < count($navDocs) - 1) {
                    $navNext = $navDocs[$navCurrentIdx + 1];
                }
            }
        } elseif (str_starts_with($params['doc_type'], 'pengadaan_') && $params['doc_type'] !== 'pengadaan_tpl') {
            $kStmt = Database::pdo()->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
            $kStmt->execute([$params['ref_id']]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($kontrak)) {
                $navDocs = DocumentCanvasService::listPengadaanDocuments($kontrak);
                foreach ($navDocs as $idx => $item) {
                    if (
                        (string) ($item['doc_type'] ?? '') === $params['doc_type']
                        && (int) ($item['sub_id'] ?? 0) === $params['sub_id']
                    ) {
                        $navCurrentIdx = $idx;
                        break;
                    }
                }
                if ($navCurrentIdx > 0) {
                    $navPrev = $navDocs[$navCurrentIdx - 1];
                }
                if ($navCurrentIdx >= 0 && $navCurrentIdx < count($navDocs) - 1) {
                    $navNext = $navDocs[$navCurrentIdx + 1];
                }
            }
        }

        if ($params['doc_type'] === 'surat_dinas') {
            $meta = is_array($doc['meta'] ?? null) ? $doc['meta'] : [];
            $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];
            $rawBlocks = is_array($extra['blocks_raw'] ?? null) ? $extra['blocks_raw'] : [];
            $pageStyle = is_array($extra['page_style'] ?? null) ? $extra['page_style'] : TemplatePageStyle::defaultNew();
            $useKop = !empty($extra['use_kop']);
            $rev = (int) ($extra['rev'] ?? 0);

            ob_start();
            $kopData = $settings;
            require (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/views/components/kop_surat.php';
            $kopHtml = (string) ob_get_clean();

            $this->render('components/template_canvas_editor', [
                'pageTitle' => (string) ($doc['title'] ?? 'Surat Dinas') . ' — Editor Word',
                'pageHeading' => (string) ($meta['kode_dokumen'] ?? 'Surat Dinas'),
                'breadcrumb' => 'Arsip & Persuratan / Surat Dinas / Editor Word',
                'settings' => $settings,
                'tceConfig' => [
                    'editor_mode' => 'document',
                    'surat_dinas_id' => $params['ref_id'],
                    'template_id' => (int) ($doc['source_data']['template_id'] ?? 0),
                    'rev' => $rev,
                    'kode_dokumen' => (string) ($meta['kode_dokumen'] ?? 'SD'),
                    'nama_dokumen' => (string) ($doc['title'] ?? 'Surat Dinas'),
                    'kategori_label' => 'Surat Dinas',
                    'use_kop' => $useKop,
                    'is_customized' => $rev > 1,
                    'back_url' => (string) ($doc['back_url'] ?? AppUrlHelper::url('?page=surat_dinas')),
                    'edit_form_url' => AppUrlHelper::url('?page=surat_dinas_form&id=' . $params['ref_id']),
                    'save_url' => AppUrlHelper::url('?api=surat_dinas_canvas_save'),
                    'resync_url' => AppUrlHelper::url('?api=surat_dinas_canvas_resync'),
                    'export_docx_url' => AppUrlHelper::url('?action=canvas_export_docx&doc_type=surat_dinas&ref_id=' . $params['ref_id']),
                    'export_pdf_url' => LibreOfficePdfService::isAvailable()
                        ? AppUrlHelper::url('?action=canvas_export_pdf&doc_type=surat_dinas&ref_id=' . $params['ref_id'])
                        : '',
                    'pdf_filename' => (string) ($meta['filename'] ?? ('SURAT_DINAS_' . $params['ref_id'])),
                    'blocks' => $rawBlocks,
                    'page_style' => $pageStyle,
                    'kop_html' => $kopHtml,
                ],
                'extraScripts' => array_values(array_filter([
                    LibreOfficePdfService::isAvailable() ? null : 'vendor/html2pdf/html2pdf.bundle.min.js',
                    'js/pdf_document_exporter.js',
                    'js/word_table_manager.js',
                    'js/template_canvas_editor.js',
                ])),
            ], 'app');
            return;
        }

        $this->render('components/doc_canvas_editor', [
            'pageTitle' => (string) ($doc['title'] ?? 'Editor Dokumen') . ' — Word-Canvas',
            'settings' => $settings,
            'doc' => $doc,
            'navDocs' => $navDocs,
            'navCurrentIdx' => $navCurrentIdx,
            'navPrev' => $navPrev,
            'navNext' => $navNext,
            'extraScripts' => array_values(array_filter([
                LibreOfficePdfService::isAvailable() ? null : 'vendor/html2pdf/html2pdf.bundle.min.js',
                'js/pdf_document_exporter.js',
                'js/doc_canvas_editor.js',
            ])),
        ]);
    }

    public function save(): void
    {
        $payload = $this->readPayload();
        $params = $this->readIdentity($payload, true);

        DocumentCanvasService::authorizeDoc($params['doc_type'], $params['ref_id'], true);

        if (!DocumentCanvasService::hasHandler($params['doc_type'])) {
            $this->json([
                'ok' => false,
                'code' => 404,
                'message' => 'Jenis dokumen tidak memiliki handler terdaftar.',
            ], 404);
            return;
        }
        try {
            $current = DocumentCanvasService::resolve($params['doc_type'], $params['ref_id'], $params['sub_id']);
        } catch (RuntimeException | InvalidArgumentException $e) {
            $status = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 400;
            $this->json([
                'ok' => false,
                'code' => $status,
                'message' => $e->getMessage(),
            ], $status);
            return;
        }
        if (($current['can_edit'] ?? true) === false) {
            $this->json([
                'ok' => false,
                'code' => 403,
                'message' => 'Dokumen sudah disahkan dan terkunci dari perubahan.',
            ], 403);
            return;
        }

        $rawOverrides = $payload['overrides'] ?? [];
        if (is_string($rawOverrides)) {
            if (trim($rawOverrides) === '') {
                $rawOverrides = [];
            } else {
                $decoded = json_decode($rawOverrides, true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $this->json(['ok' => false, 'message' => 'JSON overrides tidak valid.'], 400);
                    return;
                }
                $rawOverrides = $decoded;
            }
        }
        if (!is_array($rawOverrides)) {
            $this->json(['ok' => false, 'message' => 'Format overrides tidak valid.'], 400);
            return;
        }

        $rawStyles = $payload['styles'] ?? [];
        if (is_string($rawStyles)) {
            if (trim($rawStyles) === '') {
                $rawStyles = [];
            } else {
                $decoded = json_decode($rawStyles, true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $this->json(['ok' => false, 'message' => 'JSON styles tidak valid.'], 400);
                    return;
                }
                $rawStyles = $decoded;
            }
        }
        if (!is_array($rawStyles)) {
            $this->json(['ok' => false, 'message' => 'Format styles tidak valid.'], 400);
            return;
        }

        $expectedRev = isset($payload['rev']) && is_numeric($payload['rev']) ? (int) $payload['rev'] : -1;
        if ($expectedRev < 0) {
            $this->json(['ok' => false, 'message' => 'Parameter rev wajib berupa angka >= 0.'], 400);
            return;
        }

        $sourceHash = isset($payload['source_hash']) && is_string($payload['source_hash'])
            ? DocumentCanvasModel::sanitizeSourceHash($payload['source_hash'])
            : '';

        if ($sourceHash === '' && is_array($current)) {
            $sourceHash = (string) ($current['source_hash'] ?? '');
        }

        try {
            $model = new DocumentCanvasModel();
            $saved = $model->save(
                $params['doc_type'],
                $params['ref_id'],
                $params['sub_id'],
                $rawOverrides,
                $rawStyles,
                $sourceHash,
                $expectedRev,
                AuthHelper::id()
            );
        } catch (InvalidArgumentException $e) {
            $this->json(['ok' => false, 'code' => 400, 'message' => $e->getMessage()], 400);
            return;
        } catch (RuntimeException $e) {
            $status = $e->getCode() === 409 ? 409 : 500;
            $this->json(['ok' => false, 'code' => $status, 'message' => $e->getMessage()], $status);
            return;
        }

        $this->json([
            'ok' => true,
            'rev' => (int) $saved['rev'],
            'source_hash' => (string) $saved['source_hash'],
            'overrides' => $saved['overrides'],
            'styles' => $saved['styles'],
            'updated_at' => (string) $saved['updated_at'],
            'message' => 'Draf dokumen berhasil disimpan.',
        ]);
    }

    public function reset(): void
    {
        $payload = $this->readPayload();
        $params = $this->readIdentity($payload, true);

        DocumentCanvasService::authorizeDoc($params['doc_type'], $params['ref_id'], true);

        if (!DocumentCanvasService::hasHandler($params['doc_type'])) {
            $this->json([
                'ok' => false,
                'code' => 404,
                'message' => 'Jenis dokumen tidak memiliki handler terdaftar.',
            ], 404);
            return;
        }
        try {
            $current = DocumentCanvasService::resolve($params['doc_type'], $params['ref_id'], $params['sub_id']);
        } catch (RuntimeException | InvalidArgumentException $e) {
            $status = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 400;
            $this->json([
                'ok' => false,
                'code' => $status,
                'message' => $e->getMessage(),
            ], $status);
            return;
        }
        if (($current['can_edit'] ?? true) === false) {
            $this->json([
                'ok' => false,
                'code' => 403,
                'message' => 'Dokumen sudah disahkan dan terkunci sehingga tidak dapat direset.',
            ], 403);
            return;
        }

        $model = new DocumentCanvasModel();
        $deleted = $model->reset($params['doc_type'], $params['ref_id'], $params['sub_id']);

        $this->json([
            'ok' => true,
            'deleted' => $deleted,
            'rev' => 0,
            'message' => 'Dokumen berhasil dikembalikan ke data asli.',
        ]);
    }

    public function exportDocx(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $src = $method === 'POST' ? array_merge($_GET, $this->readPayload()) : $_GET;
        $params = $this->readIdentity($src, false);

        DocumentCanvasService::authorizeDoc($params['doc_type'], $params['ref_id'], false);

        try {
            $doc = $this->resolveDocWithLiveOverride($src, $params, $method === 'POST');
        } catch (RuntimeException $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 404;
            Router::renderError($code, 'Ekspor Word Gagal', $e->getMessage(), false);
            return;
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_docx_');
        if ($tmpBase === false) {
            Router::renderError(500, 'Ekspor Word Gagal', 'Tidak dapat membuat berkas sementara di server.', false);
            return;
        }
        $tmpDocx = $tmpBase . '.docx';
        @unlink($tmpBase);

        try {
            WordExportService::exportDocx($doc, $tmpDocx);

            $rawName = (string) ($doc['meta']['filename'] ?? ($doc['doc_type'] . '_' . $doc['ref_id']));
            $rawName = preg_replace('/\.(docx|pdf)$/i', '', $rawName) ?? $rawName;
            $safeName = SecurityHelper::sanitizeFilename($rawName . '.docx');
            if (!str_ends_with(strtolower($safeName), '.docx')) {
                $safeName .= '.docx';
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
                header('Content-Disposition: attachment; filename="' . $safeName . '"');
                header('Content-Length: ' . (string) filesize($tmpDocx));
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('X-Content-Type-Options: nosniff');
            }
            readfile($tmpDocx);
        } catch (Throwable $e) {
            error_log('[DocCanvasApiController::exportDocx] ' . $e->getMessage());
            Router::renderError(500, 'Ekspor Word Gagal', 'Terjadi kesalahan internal saat membuat berkas Word. Silakan coba kembali.', false);
        } finally {
            if (is_file($tmpDocx)) {
                @unlink($tmpDocx);
            }
        }
    }

    public function exportPdf(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $src = $method === 'POST' ? array_merge($_GET, $this->readPayload()) : $_GET;
        $params = $this->readIdentity($src, $method === 'POST');

        DocumentCanvasService::authorizeDoc($params['doc_type'], $params['ref_id'], false);

        if (!LibreOfficePdfService::isAvailable()) {
            if ($method === 'POST') {
                $this->json([
                    'ok' => false,
                    'fallback' => 'client',
                    'message' => 'LibreOffice tidak tersedia di server.',
                ], 503);
                return;
            }
            $qs = http_build_query([
                'page' => 'doc_canvas',
                'doc_type' => $params['doc_type'],
                'ref_id' => $params['ref_id'],
                'sub_id' => $params['sub_id'],
                'preview' => 1,
                'autodownload' => 'pdf',
            ]);
            header('Location: ' . AppUrlHelper::url('?' . $qs));
            exit;
        }

        try {
            $doc = $this->resolveDocWithLiveOverride($src, $params, $method === 'POST');
        } catch (RuntimeException $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 404;
            if ($method === 'POST') {
                $this->json(['ok' => false, 'code' => $code, 'message' => $e->getMessage()], $code);
                return;
            }
            Router::renderError($code, 'Ekspor PDF Gagal', $e->getMessage(), false);
            return;
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'esar_pdfsrc_');
        if ($tmpBase === false) {
            if ($method === 'POST') {
                $this->json(['ok' => false, 'message' => 'Tidak dapat membuat berkas sementara di server.'], 500);
                return;
            }
            Router::renderError(500, 'Ekspor PDF Gagal', 'Tidak dapat membuat berkas sementara di server.', false);
            return;
        }
        $tmpDocx = $tmpBase . '.docx';
        $tmpPdf = $tmpBase . '.pdf';
        @unlink($tmpBase);

        try {
            WordExportService::exportDocx($doc, $tmpDocx);
            LibreOfficePdfService::convertDocxToPdf($tmpDocx, $tmpPdf);

            $rawName = (string) ($doc['meta']['filename'] ?? ($doc['doc_type'] . '_' . $doc['ref_id']));
            $rawName = preg_replace('/\.(docx|pdf)$/i', '', $rawName) ?? $rawName;
            $safeName = SecurityHelper::sanitizeFilename($rawName . '.pdf');
            if (!str_ends_with(strtolower($safeName), '.pdf')) {
                $safeName .= '.pdf';
            }
            $disposition = ((string) ($src['inline'] ?? '') === '1') ? 'inline' : 'attachment';

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (!headers_sent()) {
                header('Content-Type: application/pdf');
                header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
                header('Content-Length: ' . (string) filesize($tmpPdf));
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('X-Content-Type-Options: nosniff');
            }
            readfile($tmpPdf);
        } catch (Throwable $e) {
            error_log('[DocCanvasApiController::exportPdf] ' . $e->getMessage());
            if ($method === 'POST') {
                $this->json([
                    'ok' => false,
                    'fallback' => 'client',
                    'message' => 'Gagal mengonversi PDF via LibreOffice.',
                ], 500);
                return;
            }
            Router::renderError(500, 'Ekspor PDF Gagal', 'Terjadi kesalahan saat membuat berkas PDF. Silakan coba kembali.', false);
        } finally {
            if (is_file($tmpDocx)) {
                @unlink($tmpDocx);
            }
            if (is_file($tmpPdf)) {
                @unlink($tmpPdf);
            }
        }
    }

    /**
     * Resolve document and optionally overlay unsaved Canvas edits for POST export
     * so `.docx` and server PDF match the live Canvas editor 1:1.
     *
     * @param array<string, mixed> $src
     * @param array{doc_type: string, ref_id: int, sub_id: int} $params
     * @return array<string, mixed>
     */
    private function resolveDocWithLiveOverride(array $src, array $params, bool $allowOverride): array
    {
        $doc = DocumentCanvasService::resolve($params['doc_type'], $params['ref_id'], $params['sub_id']);
        if (!$allowOverride || $params['doc_type'] !== 'surat_dinas') {
            return $doc;
        }
        $rawBlocksStr = isset($src['blocks_payload']) ? (string) $src['blocks_payload'] : '';
        if (trim($rawBlocksStr) === '') {
            return $doc;
        }
        $decodedBlocks = json_decode($rawBlocksStr, true);
        if (!is_array($decodedBlocks)) {
            return $doc;
        }
        $sanitizedBlocks = TemplateBlockNormalizer::sanitizeBlocks($decodedBlocks);
        if (!is_array($doc['extra'] ?? null)) {
            $doc['extra'] = [];
        }
        $currentStyle = is_array($doc['extra']['page_style'] ?? null)
            ? $doc['extra']['page_style']
            : TemplatePageStyle::defaultNew();
        if (isset($src['page_style_payload']) && is_string($src['page_style_payload']) && trim($src['page_style_payload']) !== '') {
            $decodedStyle = json_decode($src['page_style_payload'], true);
            if (is_array($decodedStyle)) {
                $decodedStyle['has_explicit_style'] = true;
                $currentStyle = TemplatePageStyle::sanitize($decodedStyle, $currentStyle);
            }
        }
        $useKop = array_key_exists('use_kop_payload', $src)
            ? ((string) $src['use_kop_payload']) === '1'
            : !empty($doc['extra']['use_kop']);

        if (!class_exists('PengadaanCanvasBuilder')) {
            $sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            require_once $sarsipRoot . '/services/canvas/PengadaanCanvasBuilder.php';
        }
        $fields = is_array($doc['fields'] ?? null) ? $doc['fields'] : [];
        $resolvedBlocks = PengadaanCanvasBuilder::resolveTemplateBlocks($sanitizedBlocks, [], [], $fields);
        if (!$useKop) {
            $resolvedBlocks = array_values(array_filter(
                $resolvedBlocks,
                static fn (array $b): bool => ($b['type'] ?? '') !== 'kop'
            ));
        }

        $doc['fields'] = $fields;
        $doc['orientation'] = (($currentStyle['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
        $doc['meta']['orientation'] = $doc['orientation'];
        $doc['meta']['page_style'] = $currentStyle;
        $doc['extra']['blocks_raw'] = $sanitizedBlocks;
        $doc['extra']['blocks'] = $resolvedBlocks;
        $doc['extra']['page_style'] = $currentStyle;
        $doc['extra']['use_kop'] = $useKop;
        $doc['extra']['orientation'] = $doc['orientation'];
        return $doc;
    }

    /**
     * @return array<string, mixed>
     */
    private function readPayload(): array
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }
        return is_array($_POST) ? $_POST : [];
    }

    /**
     * @param array<string, mixed> $src
     * @return array{doc_type: string, ref_id: int, sub_id: int}
     */
    private function readIdentity(array $src, bool $isApi): array
    {
        $docType = trim((string) ($src['doc_type'] ?? ''));
        $refId = isset($src['ref_id']) && is_numeric($src['ref_id']) ? (int) $src['ref_id'] : 0;
        $subId = isset($src['sub_id']) && is_numeric($src['sub_id']) ? (int) $src['sub_id'] : 0;

        if (!DocumentCanvasModel::isValidIdentity($docType, $refId, $subId)) {
            Router::renderError(
                400,
                'Parameter Dokumen Tidak Valid',
                'Parameter doc_type, ref_id, atau sub_id tidak lengkap atau tidak valid.',
                $isApi
            );
        }

        return [
            'doc_type' => $docType,
            'ref_id' => $refId,
            'sub_id' => $subId,
        ];
    }
}
