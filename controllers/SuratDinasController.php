<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/models/AppSettingModel.php',
    '/models/PengadaanTemplateModel.php',
    '/models/SuratDinasModel.php',
    '/models/PejabatModel.php',
    '/models/PegawaiModel.php',
    '/services/doc_template/SuratDinasDocumentComposer.php',
    '/services/canvas/PengadaanCanvasBuilder.php',
    '/helpers/DateHelper.php',
    '/helpers/DocStyleHelper.php',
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

        $profileTahun = (string) ($activeYear > 0 ? $activeYear : date('Y'));
        $dipaCtx = SuratDinasDocumentComposer::loadDipaContext($pdo, $settings, (int) $profileTahun);
        $templates = $tplModel->allByModul('administrasi');
        $tplMetaMap = [];
        foreach ($templates as $t) {
            $tid = (int) $t['id_template'];
            $kode = (string) $t['kode_dokumen'];
            $kat = (string) $t['kategori'];
            $pMeta = SuratDinasDocumentComposer::profileForCode($kode);
            $bankMeta = SuratDinasDocumentComposer::templateMetaForCode($kode, $kat, $profileTahun);
            $ps = is_string($t['page_style_json'] ?? null) && $t['page_style_json'] !== ''
                ? TemplatePageStyle::fromJson($t['page_style_json'], ['is_pengadaan' => false])
                : TemplatePageStyle::defaultNew();
            $sanBlocks = TemplateBlockNormalizer::sanitizeBlocks(is_array($t['blocks'] ?? null) ? $t['blocks'] : []);
            $tplMetaMap[(string) $tid] = [
                'id_template' => $tid,
                'kode_dokumen' => $kode,
                'nama_dokumen' => (string) $t['nama_dokumen'],
                'kategori' => $kat,
                'kategori_label' => PengadaanTemplateModel::KATEGORI_ADMINISTRASI[$kat] ?? $kat,
                'id_jenis_naskah' => $t['id_jenis_naskah'],
                'profile' => $pMeta['profile'],
                'profile_label' => $pMeta['label'],
                'default_sub_mode' => (string) ($bankMeta['default_ttd_sub_mode'] ?? $pMeta['default_sub_mode']),
                'bank_meta' => $bankMeta,
                'paper_size' => (string) ($ps['paper_size'] ?? 'A4'),
                'orientation' => (string) ($ps['orientation'] ?? 'portrait'),
                'margins_mm' => $ps['margins_mm'],
                'font_family' => (string) ($ps['font_family'] ?? 'Arial'),
                'font_size_pt' => (float) ($ps['font_size_pt'] ?? 12.0),
                'line_height' => (float) ($ps['line_height'] ?? 1.5),
                'use_kop' => !empty($t['use_kop']),
                'uses_pegawai' => !empty($bankMeta['show_pegawai'])
                    || SuratDinasModel::templateUsesPegawai($sanBlocks),
                'custom_tokens' => $pMeta['profile'] === 'custom' ? SuratDinasModel::extractCustomTokens($sanBlocks) : [],
                'blocks' => $sanBlocks,
                'custom_blocks' => $pMeta['profile'] === 'custom' ? $sanBlocks : [],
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
            $statusKey = (string) ($pg['status_kepegawaian'] ?? 'pns');
            $pegawaiMapJs[] = [
                'id_pegawai' => (int) $pg['id_pegawai'],
                'nama_lengkap' => (string) ($pg['nama_lengkap'] ?? ''),
                'nip' => (string) ($pg['nip'] ?? ''),
                'pangkat_golongan' => (string) ($pg['pangkat_golongan'] ?? ''),
                'jabatan' => (string) ($pg['jabatan'] ?? ''),
                'unit_kerja' => (string) ($pg['unit_kerja'] ?? ''),
                'status_kepegawaian' => $statusKey,
                'status_label' => PegawaiModel::STATUS_LABELS[$statusKey] ?? 'PNS',
            ];
        }

        $profileDefaults = SuratDinasDocumentComposer::allProfileDefaults($settings, $profileTahun);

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
            'profileDefaults' => $profileDefaults,
            'dipaContext' => $dipaCtx,
            'initSavedBlocks' => ($existing !== null && !empty($existing['blocks']) && is_array($existing['blocks'])) ? $existing['blocks'] : null,
            'previewApiUrl' => AppUrlHelper::url('?api=surat_dinas_preview_html'),
            'fontStacks' => DocStyleHelper::FONT_STACKS,
            'activeYear' => $activeYear,
            'extraScripts' => ['js/surat_dinas_live_preview.js', 'js/surat_dinas_form.js'],
        ], 'app');
    }

    public function store(): void
    {
        AuthHelper::requireCan('arsip', 'edit');
        CsrfHelper::requireValid();

        $openCanvas = ((string) ($_POST['open_canvas'] ?? '0')) === '1';
        try {
            $payload = $_POST;
            $uploadedFotos = $this->handleBaaPhotoUploads();
            if ($uploadedFotos !== []) {
                $payload['uploaded_baa_fotos'] = $uploadedFotos;
            }
            $newId = (new SuratDinasModel(Database::pdo()))->create($payload, AuthHelper::id());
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
            $payload = $_POST;
            $uploadedFotos = $this->handleBaaPhotoUploads();
            if ($uploadedFotos !== []) {
                $payload['uploaded_baa_fotos'] = $uploadedFotos;
            }
            $ok = (new SuratDinasModel(Database::pdo()))->update($id, $payload, AuthHelper::id());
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

    public function previewHtmlApi(): void
    {
        AuthHelper::requireCan('arsip', 'view', true);
        CsrfHelper::requireValid(true);

        $idTemplate = (int) ($_POST['id_template'] ?? 0);
        if ($idTemplate <= 0) {
            $this->json(['ok' => false, 'message' => 'Pilih template surat terlebih dahulu.'], 400);
            return;
        }

        $pdo = Database::pdo();
        $tplModel = new PengadaanTemplateModel($pdo);
        $template = $tplModel->find($idTemplate);
        if ($template === null || (string) ($template['modul'] ?? '') !== 'administrasi') {
            $this->json(['ok' => false, 'message' => 'Template surat dinas tidak ditemukan.'], 404);
            return;
        }

        $settings = (new AppSettingModel($pdo))->get();
        $sdId = (int) ($_POST['id_surat_dinas'] ?? 0);
        $existing = null;
        if ($sdId > 0) {
            $existing = (new SuratDinasModel($pdo))->find($sdId);
        }

        $modeNomor = strtolower(trim((string) ($_POST['mode_nomor'] ?? 'manual')));
        $nomorSurat = trim((string) ($_POST['nomor_surat'] ?? ''));
        if ($modeNomor === 'pick') {
            $pickId = (int) ($_POST['id_penomoran'] ?? 0);
            if ($pickId > 0) {
                $pSt = $pdo->prepare('SELECT nomor_surat FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
                $pSt->execute([$pickId]);
                $nomorSurat = (string) ($pSt->fetchColumn() ?: '');
            } else {
                $nomorSurat = '';
            }
        } elseif ($modeNomor === 'auto') {
            $nomorSurat = '[Otomatis saat disimpan]';
        }

        $tglRaw = trim((string) ($_POST['tgl_surat'] ?? ''));
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tglRaw);
        if ($dt === false || $dt->format('Y-m-d') !== $tglRaw) {
            $tglRaw = date('Y-m-d');
        }

        $pegawaiItems = SuratDinasModel::normalizePegawaiItems($_POST['pegawai_ids_json'] ?? '[]');
        $formPayload = SuratDinasModel::normalizeFormPayload($_POST['form_payload_json'] ?? '{}');
        $extraTokens = SuratDinasModel::normalizeExtraTokens($_POST['extra_tokens'] ?? []);

        if ($existing !== null) {
            $existingFp = is_array($existing['form_payload'] ?? null) ? $existing['form_payload'] : [];
            if (!isset($formPayload['baa_fotos']) && isset($existingFp['baa_fotos'])) {
                $formPayload['baa_fotos'] = $existingFp['baa_fotos'];
            }
        }

        $ttdMode = strtolower(trim((string) ($_POST['ttd_mode'] ?? ($existing['ttd_mode'] ?? 'basah'))));
        if (!in_array($ttdMode, SuratDinasModel::TTD_MODES, true)) {
            $ttdMode = 'basah';
        }
        $pMeta = SuratDinasDocumentComposer::profileForCode((string) ($template['kode_dokumen'] ?? ''));
        $ttdSubMode = strtolower(trim((string) ($_POST['ttd_sub_mode'] ?? ($existing['ttd_sub_mode'] ?? $pMeta['default_sub_mode']))));
        if (!in_array($ttdSubMode, SuratDinasModel::TTD_SUB_MODES, true)) {
            $ttdSubMode = $pMeta['default_sub_mode'];
        }

        $idPejabat = (int) ($_POST['id_pejabat_ttd'] ?? 0);
        $pejabat = $idPejabat > 0 ? (new PejabatModel($pdo))->find($idPejabat) : null;
        $pegawaiRows = SuratDinasModel::loadPegawaiOrdered($pdo, $pegawaiItems);

        $draftRow = [
            'id_surat_dinas' => $sdId,
            'id_template' => $idTemplate,
            'nomor_surat' => $nomorSurat,
            'kode_klasifikasi' => trim((string) ($_POST['kode_klasifikasi'] ?? '')),
            'sifat_surat' => trim((string) ($_POST['sifat_surat'] ?? 'Biasa')) ?: 'Biasa',
            'tgl_surat' => $tglRaw,
            'perihal' => trim((string) ($_POST['perihal'] ?? '')),
            'lampiran' => trim((string) ($_POST['lampiran'] ?? '-')) ?: '-',
            'tempat_surat' => trim((string) ($_POST['tempat_surat'] ?? ($settings['kota_instansi'] ?? 'Kendari'))) ?: 'Kendari',
            'kepada_yth' => trim((string) ($_POST['kepada_yth'] ?? '')),
            'alamat_tujuan' => trim((string) ($_POST['alamat_tujuan'] ?? 'Tempat')) ?: 'Tempat',
            'dasar_hukum' => (string) ($_POST['dasar_hukum'] ?? ''),
            'untuk_tugas' => (string) ($_POST['untuk_tugas'] ?? ''),
            'waktu_pelaksanaan' => trim((string) ($_POST['waktu_pelaksanaan'] ?? '')),
            'lokasi_kegiatan' => trim((string) ($_POST['lokasi_kegiatan'] ?? '')),
            'penutup' => (string) ($_POST['penutup'] ?? ''),
            'tembusan' => (string) ($_POST['tembusan'] ?? ''),
            'ttd_atas_nama' => trim((string) ($_POST['ttd_atas_nama'] ?? '')),
            'ttd_mode' => $ttdMode,
            'ttd_sub_mode' => $ttdSubMode,
            'qr_token' => $existing !== null ? (string) ($existing['qr_token'] ?? '') : '',
            'pegawai_items' => $pegawaiItems,
            'form_payload' => $formPayload,
            'extra_tokens' => $extraTokens,
        ];

        $composed = SuratDinasDocumentComposer::compose($template, $draftRow, $settings, $pejabat, $pegawaiRows);
        $rawBlocks = $composed['blocks'];
        $pageStyle = $composed['page_style'];
        $orientation = (($pageStyle['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';

        $fields = [];
        $resolvedBlocks = PengadaanCanvasBuilder::resolveTemplateBlocks($rawBlocks, [], [], $fields);
        $docLabel = (string) ($template['kode_dokumen'] ?? 'SD') . ($draftRow['perihal'] !== '' ? ' — ' . $draftRow['perihal'] : '');
        $meta = [
            'nama_instansi' => (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
            'nama_unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
            'kop_judul_baris_1' => (string) ($settings['kop_judul_baris_1'] ?? 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN'),
            'kop_judul_baris_2' => (string) ($settings['kop_judul_baris_2'] ?? 'KANTOR PENCARIAN DAN PERTOLONGAN'),
            'kop_judul_baris_3' => (string) ($settings['kop_judul_baris_3'] ?? 'KENDARI'),
            'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? ''),
            'kop_alamat_baris_1' => (string) ($settings['kop_alamat_baris_1'] ?? 'Jl. Kapten Pierre Tendean No. 91'),
            'kop_alamat_baris_2' => (string) ($settings['kop_alamat_baris_2'] ?? 'Kec. Baruga Kota Kendari 93116'),
            'website_instansi' => (string) ($settings['website_instansi'] ?? 'http://www.basarnas.go.id'),
            'telepon_instansi' => (string) ($settings['telepon_instansi'] ?? ''),
            'fax_instansi' => (string) ($settings['fax_instansi'] ?? '(0401) 3196558'),
            'emergency_telp' => (string) ($settings['emergency_telp'] ?? '115'),
            'emergency_fax' => (string) ($settings['emergency_fax'] ?? '-'),
            'email_instansi' => (string) ($settings['email_instansi'] ?? ''),
            'kota_instansi' => (string) ($settings['kota_instansi'] ?? 'Kendari'),
            'kode_dokumen' => (string) ($template['kode_dokumen'] ?? 'SD'),
            'doc_label' => 'Pratinjau Surat Dinas',
            'orientation' => $orientation,
            'page_style' => $pageStyle,
        ];
        $doc = [
            'doc_type' => 'surat_dinas',
            'ref_id' => $sdId,
            'sub_id' => 0,
            'title' => $docLabel,
            'orientation' => $orientation,
            'can_edit' => false,
            'meta' => $meta,
            'fields' => $fields,
            'sections' => [],
            'overrides' => [],
            'styles' => ['global' => [], 'elements' => []],
            'extra' => [
                'blocks' => $resolvedBlocks,
                'blocks_raw' => $rawBlocks,
                'datasets' => [],
                'page_style' => $pageStyle,
                'use_kop' => true,
                'is_template_preview' => false,
                'kode_dokumen' => (string) ($template['kode_dokumen'] ?? 'SD'),
                'file_pdf' => '',
                'orientation' => $orientation,
                'doc_title' => $docLabel,
                'rev' => 0,
            ],
        ];

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        ob_start();
        $mode = 'preview';
        require $root . '/views/pengadaan/canvas_document.php';
        $sheetsHtml = (string) ob_get_clean();

        $baseHref = SecurityHelper::e(rtrim(AppUrlHelper::baseUrl(), '/') . '/');
        $fontCss = '@font-face{font-family:"URW Bookman";src:url("' . SecurityHelper::e(AppUrlHelper::asset('fonts/URWBookman-Light.otf')) . '") format("opentype");font-weight:400;font-style:normal;font-display:swap;}'
            . '@font-face{font-family:"URW Bookman";src:url("' . SecurityHelper::e(AppUrlHelper::asset('fonts/URWBookman-LightItalic.otf')) . '") format("opentype");font-weight:400;font-style:italic;font-display:swap;}'
            . '@font-face{font-family:"URW Bookman";src:url("' . SecurityHelper::e(AppUrlHelper::asset('fonts/URWBookman-Demi.otf')) . '") format("opentype");font-weight:700;font-style:normal;font-display:swap;}'
            . '@font-face{font-family:"URW Bookman";src:url("' . SecurityHelper::e(AppUrlHelper::asset('fonts/URWBookman-DemiItalic.otf')) . '") format("opentype");font-weight:700;font-style:italic;font-display:swap;}';
        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<base href="' . $baseHref . '">'
            . '<style>'
            . $fontCss
            . '*,*::before,*::after{box-sizing:border-box;}'
            . 'html,body{margin:0;padding:0;background:#e2e8f0;color:#000000;}'
            . '.desk{padding:14px;display:flex;flex-direction:column;align-items:center;gap:14px;min-height:100vh;}'
            . '.doc-canvas-sheet{background:#ffffff;color:#000000;border:1px solid rgba(15,23,42,0.14);border-radius:3px;box-shadow:0 8px 24px rgba(15,23,42,0.12);overflow:visible;font-family:var(--doc-font-family,Arial,Helvetica,sans-serif);font-size:var(--doc-font-size,12pt);line-height:var(--doc-line-height,1.5);}'
            . '.doc-canvas-sheet table:not(.kop-table):not(.kop-table table),.doc-canvas-sheet table:not(.kop-table):not(.kop-table table) td,.doc-canvas-sheet table:not(.kop-table):not(.kop-table table) th{font-family:inherit;font-size:inherit;}'
            . '.doc-canvas-sheet table.no-zebra,.doc-canvas-sheet table.no-zebra td,.doc-canvas-sheet table.no-zebra th{background:transparent!important;}'
            . '.doc-canvas-sheet p{margin-top:0;margin-bottom:0;}'
            . '</style></head><body><div class="desk" id="pvDesk">' . $sheetsHtml . '</div>'
            . '<script>(function(){function f(){var d=document.getElementById("pvDesk");if(!d)return;var av=Math.max(220,d.clientWidth-28);d.querySelectorAll(".doc-canvas-sheet").forEach(function(s){s.style.zoom="1";var w=s.offsetWidth||812;var r=Math.min(1,av/w);s.style.zoom=String(r);});}f();window.addEventListener("resize",f);if(typeof ResizeObserver!=="undefined"){new ResizeObserver(f).observe(document.documentElement);}})();</script>'
            . '</body></html>';

        $this->json([
            'ok' => true,
            'html' => $html,
            'meta' => [
                'paper_size' => (string) ($pageStyle['paper_size'] ?? 'A4'),
                'font_family' => (string) ($pageStyle['font_family'] ?? 'Arial'),
                'font_size_pt' => (float) ($pageStyle['font_size_pt'] ?? 12.0),
                'line_height' => (float) ($pageStyle['line_height'] ?? 1.5),
            ],
        ]);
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

    public function saveCanvasApi(): void
    {
        AuthHelper::requireCan('arsip', 'edit', true);
        CsrfHelper::requireValid(true);

        $id = (int) ($_POST['id_surat_dinas'] ?? $_POST['id_template'] ?? 0);
        $rev = isset($_POST['rev']) && is_numeric($_POST['rev']) ? (int) $_POST['rev'] : -1;
        $rawBlocks = (string) ($_POST['blocks_payload'] ?? '');
        $rawStyle = (string) ($_POST['page_style_payload'] ?? '{}');
        $useKop = ((string) ($_POST['use_kop_payload'] ?? '1')) === '1';

        $blocks = json_decode($rawBlocks, true);
        $pageStyle = json_decode($rawStyle, true);
        if ($id <= 0 || $rev < 0 || !is_array($blocks) || !is_array($pageStyle)) {
            $this->json(['ok' => false, 'message' => 'Payload kanvas surat dinas tidak valid.'], 400);
            return;
        }

        try {
            $saved = (new SuratDinasModel(Database::pdo()))->saveCanvasBlocks(
                $id,
                $blocks,
                $pageStyle,
                $useKop,
                $rev,
                AuthHelper::id()
            );
            $this->json([
                'ok' => true,
                'rev' => $saved['rev'],
                'blocks' => $saved['blocks'],
                'page_style' => $saved['page_style'],
                'message' => 'Dokumen surat dinas berhasil disimpan.',
            ]);
        } catch (InvalidArgumentException $e) {
            $this->json(['ok' => false, 'code' => 400, 'message' => $e->getMessage()], 400);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), [404, 409], true) ? $e->getCode() : 500;
            $this->json(['ok' => false, 'code' => $code, 'message' => $e->getMessage()], $code);
        }
    }

    public function resyncCanvasApi(): void
    {
        AuthHelper::requireCan('arsip', 'edit', true);
        CsrfHelper::requireValid(true);

        $id = (int) ($_POST['id_surat_dinas'] ?? 0);
        if ($id <= 0) {
            $this->json(['ok' => false, 'message' => 'ID surat dinas tidak valid.'], 400);
            return;
        }
        try {
            $synced = (new SuratDinasModel(Database::pdo()))->resyncFromForm($id, AuthHelper::id());
            $this->json([
                'ok' => true,
                'rev' => $synced['rev'],
                'blocks' => $synced['blocks'],
                'page_style' => $synced['page_style'],
                'message' => 'Kanvas berhasil disinkronkan ulang dari data formulir.',
            ]);
        } catch (Throwable $e) {
            $code = $e->getCode() === 404 ? 404 : 500;
            $this->json(['ok' => false, 'message' => $e->getMessage()], $code);
        }
    }

    /**
     * Validate and store uploaded Berita Acara documentation photos (MIME via finfo, max 5MB, max 8 files).
     *
     * @return list<array{filename: string, caption: string}>
     */
    private function handleBaaPhotoUploads(): array
    {
        if (empty($_FILES['ba_fotos']) || !is_array($_FILES['ba_fotos']['name'] ?? null)) {
            return [];
        }
        $names = $_FILES['ba_fotos']['name'];
        $tmps = $_FILES['ba_fotos']['tmp_name'] ?? [];
        $errs = $_FILES['ba_fotos']['error'] ?? [];
        $sizes = $_FILES['ba_fotos']['size'] ?? [];
        $captions = is_array($_POST['ba_foto_captions'] ?? null) ? $_POST['ba_foto_captions'] : [];

        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $dir = UPLOADS_DIR . '/surat_dinas_foto';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $saved = [];

        foreach ($names as $idx => $origName) {
            if (count($saved) >= 8) {
                break;
            }
            $err = (int) ($errs[$idx] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Salah satu foto dokumentasi gagal diunggah.');
            }
            $tmp = (string) ($tmps[$idx] ?? '');
            $sz = (int) ($sizes[$idx] ?? 0);
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                continue;
            }
            if ($sz <= 0 || $sz > 5 * 1024 * 1024) {
                throw new InvalidArgumentException('Ukuran foto dokumentasi maksimal 5 MB per berkas.');
            }
            $mime = (string) ($finfo->file($tmp) ?: '');
            if (!isset($allowedMime[$mime])) {
                throw new InvalidArgumentException('Format foto dokumentasi harus JPG, PNG, atau WEBP.');
            }
            $safeFn = 'baa_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowedMime[$mime];
            if (!move_uploaded_file($tmp, $dir . '/' . $safeFn)) {
                throw new RuntimeException('Gagal menyimpan foto dokumentasi ke server.');
            }
            $cap = mb_substr(trim((string) ($captions[$idx] ?? '')), 0, 200, 'UTF-8');
            $saved[] = ['filename' => $safeFn, 'caption' => $cap];
        }
        return $saved;
    }

    /**
     * Jembatan 1-klik: arsipkan Surat Dinas final menjadi dokumen PDF resmi di modul Arsip & siapkan TTD QR.
     */
    public function arsipkan(): void
    {
        AuthHelper::requireRoles(['administrator', 'admin']);
        CsrfHelper::requireValid();

        $id = isset($_POST['id_surat_dinas']) ? (int) $_POST['id_surat_dinas'] : 0;
        if ($id <= 0) {
            $this->flash('error', 'ID surat dinas tidak valid.', 'Gagal');
            $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
        }

        $pdo = Database::pdo();
        $model = new SuratDinasModel($pdo);
        $sd = $model->find($id);
        if ($sd === null) {
            $this->flash('error', 'Surat dinas tidak ditemukan.', 'Tidak Ditemukan');
            $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
        }
        if ((int) ($sd['id_doc'] ?? 0) > 0) {
            $this->flash('info', 'Surat dinas ini sudah diarsipkan. Membuka halaman Tanda Tangan QR.', 'Sudah Terarsip');
            $this->redirect(AppUrlHelper::url('?page=form_ttd&id=' . (int) $sd['id_doc']));
        }
        if ((string) ($sd['status'] ?? 'draft') !== 'final') {
            $this->flash('warning', 'Finalisasi Surat Dinas terlebih dahulu di Editor Kanvas sebelum mengarsipkannya.', 'Masih Draft');
            $this->redirect(AppUrlHelper::url('?page=doc_canvas&doc_type=surat_dinas&ref_id=' . $id));
        }

        $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
        foreach ([
            '/services/DocumentCanvasService.php',
            '/services/WordExportService.php',
            '/services/doc_template/LibreOfficePdfService.php',
            '/services/JraRetentionService.php',
            '/services/RetentionService.php',
            '/services/PdfPageCounter.php',
            '/models/MasterJraModel.php',
            '/models/ArsipBerkasModel.php',
        ] as $rel) {
            $fp = $root . $rel;
            if (is_file($fp)) {
                require_once $fp;
            }
        }

        if (!LibreOfficePdfService::isAvailable()) {
            $this->flash('error', 'LibreOffice tidak tersedia di server untuk menghasilkan PDF resmi secara otomatis. Silakan unduh PDF lalu unggah lewat Input Arsip.', 'Konversi PDF Gagal');
            $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
        }

        $tmpDocx = null;
        $storedName = null;
        $docAsliDir = rtrim(UPLOADS_DIR, DIRECTORY_SEPARATOR) . '/doc_asli';
        if (!is_dir($docAsliDir)) {
            @mkdir($docAsliDir, 0750, true);
        }

        try {
            $doc = DocumentCanvasService::resolve('surat_dinas', $id, 0, $pdo);
            $tmpBase = tempnam(sys_get_temp_dir(), 'esar_sdarsip_');
            if ($tmpBase === false) {
                throw new RuntimeException('Tidak dapat membuat berkas sementara.');
            }
            $tmpDocx = $tmpBase . '.docx';
            @unlink($tmpBase);

            $storedName = 'SD_' . $id . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
            $destPdf = $docAsliDir . '/' . $storedName;

            WordExportService::exportDocx($doc, $tmpDocx);
            LibreOfficePdfService::convertDocxToPdf($tmpDocx, $destPdf);
            if (!is_file($destPdf) || filesize($destPdf) === 0) {
                throw new RuntimeException('Berkas PDF hasil konversi kosong.');
            }
            @chmod($destPdf, 0640);

            $fileHash = hash_file('sha256', $destPdf) ?: '';
            $jumlahLembar = class_exists('PdfPageCounter') ? PdfPageCounter::countPages($destPdf) : 1;

            $nomorSurat = trim((string) ($sd['nomor_surat'] ?? ''));
            $tglSurat = trim((string) ($sd['tgl_surat'] ?? ''));
            if (!RetentionService::isValidDate($tglSurat)) {
                $tglSurat = RetentionService::todayWita();
            }
            $kodeKlas = trim((string) ($sd['kode_klasifikasi'] ?? ''));
            $judul = trim((string) ($sd['perihal'] ?? 'Surat Dinas'));
            $tujuan = trim((string) ($sd['kepada_yth'] ?? ''));
            $skkaadRaw = trim((string) ($sd['sifat_surat'] ?? 'Biasa'));
            $skkaad = in_array($skkaadRaw, ['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'], true) ? $skkaadRaw : 'Biasa';
            $visibility = in_array($skkaad, ['Rahasia', 'Sangat Rahasia'], true) ? 'private' : 'public';

            $kategori = 'Surat Keluar';
            $idJenis = (int) ($sd['id_jenis_naskah'] ?? 0);
            if ($idJenis > 0) {
                $jSt = $pdo->prepare('SELECT nama_jenis FROM master_jenis_naskah WHERE id_jenis = ? LIMIT 1');
                $jSt->execute([$idJenis]);
                $jn = trim((string) ($jSt->fetchColumn() ?: ''));
                if ($jn !== '') {
                    $kategori = $jn;
                }
            }

            $jraSvc = new JraRetentionService($pdo);
            $rec = $kodeKlas !== '' ? $jraSvc->recommend($kodeKlas, $kategori, $tglSurat) : ['default' => null];
            $jraRule = is_array($rec['default'] ?? null) ? $rec['default'] : null;
            $idJra = $jraRule !== null ? (int) $jraRule['id_jra'] : null;
            $tglRetensi = null;
            $tglRetensiInaktif = null;
            $nasibAkhir = 'musnah';
            if ($jraRule !== null) {
                $dates = JraRetentionService::computeDates($jraRule, $tglSurat, 'terbuka', null);
                $tglRetensi = $dates['tgl_akhir_aktif'];
                $tglRetensiInaktif = $dates['tgl_akhir_inaktif'];
                $nasibAkhir = (string) ($dates['nasib_akhir'] ?? 'musnah');
            } else {
                $tglRetensi = RetentionService::computeRetentionDate('5 Tahun', $tglSurat);
            }

            $idPenomoran = (int) ($sd['id_penomoran'] ?? 0);
            $pdo->beginTransaction();

            $insDoc = $pdo->prepare(
                'INSERT INTO documents (
                    id_user, id_penomoran, judul, asal_surat, tujuan_surat,
                    nomor_surat, tgl_surat, kategori, kode_klasifikasi,
                    visibility, file_path, file_hash, tgl_retensi, status_retensi,
                    uraian_informasi, jumlah_lembar, media_arsip, skkaad,
                    is_vital, id_jra, tgl_retensi_inaktif, nasib_akhir
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insDoc->execute([
                AuthHelper::id(),
                $idPenomoran > 0 ? $idPenomoran : null,
                mb_substr($judul, 0, 255, 'UTF-8'),
                '',
                mb_substr($tujuan, 0, 255, 'UTF-8'),
                mb_substr($nomorSurat !== '' ? $nomorSurat : ('SD-' . $id), 0, 120, 'UTF-8'),
                $tglSurat,
                $kategori,
                $kodeKlas,
                $visibility,
                $storedName,
                $fileHash,
                $tglRetensi,
                'aktif',
                mb_substr($judul, 0, 500, 'UTF-8'),
                max(1, $jumlahLembar),
                'tekstual',
                $skkaad,
                0,
                $idJra,
                $tglRetensiInaktif,
                $nasibAkhir,
            ]);
            $newDocId = (int) $pdo->lastInsertId();

            $pdo->prepare('UPDATE surat_dinas SET id_doc = ?, updated_by = ? WHERE id_surat_dinas = ?')
                ->execute([$newDocId, AuthHelper::id(), $id]);
            if ($idPenomoran > 0) {
                $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?")
                    ->execute([$idPenomoran]);
            }
            $idPejabatTtd = (int) ($sd['id_pejabat_ttd'] ?? 0);
            if ($idPejabatTtd > 0) {
                $pdo->prepare("INSERT INTO doc_signers (id_doc, id_pejabat, status) VALUES (?, ?, 'pending')")
                    ->execute([$newDocId, $idPejabatTtd]);
            }

            $pdo->commit();
            $this->flash(
                'success',
                'Surat Dinas berhasil diarsipkan menjadi PDF resmi dan siap dibubuhkan Tanda Tangan QR.',
                'Berhasil Diarsipkan'
            );
            $this->redirect(AppUrlHelper::url('?page=form_ttd&id=' . $newDocId));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($storedName !== null && is_file($docAsliDir . '/' . $storedName)) {
                @unlink($docAsliDir . '/' . $storedName);
            }
            error_log('SuratDinasController::arsipkan error: ' . $e->getMessage());
            $this->flash('error', 'Gagal mengarsipkan Surat Dinas: ' . $e->getMessage(), 'Gagal Mengarsipkan');
            $this->redirect(AppUrlHelper::url('?page=surat_dinas'));
        } finally {
            if ($tmpDocx !== null && is_file($tmpDocx)) {
                @unlink($tmpDocx);
            }
        }
    }
}
