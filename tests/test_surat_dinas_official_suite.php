<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

/**
 * Automated verification suite for the 13 Official KPP Kendari Surat Dinas Templates,
 * 2D Table Merge/Split OOXML integrity, Catchword Section Footers, 3-Mode TTD & QR E-SAR,
 * Optimistic Concurrency Lock, and PermissionService route coverage.
 */

require_once __DIR__ . '/bootstrap.php';
require_once SARSIP_ROOT . '/models/AppSettingModel.php';
require_once SARSIP_ROOT . '/models/PengadaanTemplateModel.php';
require_once SARSIP_ROOT . '/models/SuratDinasModel.php';
require_once SARSIP_ROOT . '/services/doc_template/TemplateBlockNormalizer.php';
require_once SARSIP_ROOT . '/services/doc_template/TemplatePageStyle.php';
require_once SARSIP_ROOT . '/services/doc_template/SuratDinasDocumentComposer.php';
require_once SARSIP_ROOT . '/services/WordExportService.php';
require_once SARSIP_ROOT . '/services/PermissionService.php';
require_once SARSIP_ROOT . '/services/canvas/SuratDinasCanvasBuilder.php';
require_once SARSIP_ROOT . '/services/QrSignService.php';

$pass = 0;
$fail = 0;
$assert = static function (bool $cond, string $label) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo "[PASS] {$label}\n";
    } else {
        $fail++;
        echo "[FAIL] {$label}\n";
    }
};

$pdo = Database::pdo();
$settings = (new AppSettingModel($pdo))->get();
$tplModel = new PengadaanTemplateModel($pdo);

// 1. Verify all 13 official templates exist with exact specs (1.5 line spacing across all 13)
$expected = [
    'SPRIN' => ['F4', 'Bookman Old Style', 12.0, 1.5],
    'SPRIN_LAMP' => ['F4', 'Bookman Old Style', 12.0, 1.5],
    'SPPH' => ['F4', 'Bookman Old Style', 12.0, 1.5],
    'SK' => ['F4', 'Bookman Old Style', 12.0, 1.5],
    'SD_TUNGGAL' => ['A4', 'Arial', 12.0, 1.5],
    'SD_LAMP' => ['A4', 'Arial', 12.0, 1.5],
    'ND' => ['A4', 'Arial', 12.0, 1.5],
    'ND_BIAYA' => ['A4', 'Arial', 12.0, 1.5],
    'SPENG' => ['A4', 'Arial', 12.0, 1.5],
    'PENG' => ['A4', 'Arial', 12.0, 1.5],
    'PNY' => ['A4', 'Arial', 12.0, 1.5],
    'BAA' => ['A4', 'Arial', 12.0, 1.5],
    'SKET' => ['A4', 'Arial', 12.0, 1.5],
];

$tpls = $tplModel->allByModul('administrasi');
$byCode = [];
foreach ($tpls as $t) {
    $byCode[(string) $t['kode_dokumen']] = $t;
}
$assert(count($byCode) >= 13, 'At least 13 administrasi templates present');

$samplePejabat = [
    'id_pejabat' => 1,
    'nama_lengkap' => 'Amiruddin A.S., S.Sos',
    'nip' => '197707142002121003',
    'pangkat_golongan' => 'Pembina (IV/a)',
    'jabatan' => 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
];
$samplePegawai = [
    ['id_pegawai' => 1, 'nama_lengkap' => 'Iwan Gunawan, S.E.', 'nip' => '198206152002121003', 'pangkat_golongan' => 'Penata Tk. I (III/d)', 'jabatan' => 'Kepala Subbagian Umum', 'keterangan' => 'Danru', 'grup' => 'Personil', 'honorarium' => '150000'],
    ['id_pegawai' => 2, 'nama_lengkap' => 'Heri Kuswanto, S.I.P.', 'nip' => '198501012010121001', 'pangkat_golongan' => 'Penata Muda (III/a)', 'jabatan' => 'Pranata SAR Mahir', 'keterangan' => 'Anggota', 'grup' => 'Ranmor R4', 'honorarium' => '100000'],
];

// 2. Compose & export .docx for ALL 13 templates
foreach ($expected as $kode => [$paper, $font, $sz, $lh]) {
    $tpl = $byCode[$kode] ?? null;
    $assert($tpl !== null, "Template {$kode} exists in DB");
    if ($tpl === null) {
        continue;
    }
    $ps = TemplatePageStyle::fromJson($tpl['page_style_json'] ?? null, ['is_pengadaan' => false]);
    $assert($ps['paper_size'] === $paper, "{$kode} paper_size == {$paper} (got {$ps['paper_size']})");
    $assert($ps['font_family'] === $font, "{$kode} font_family == {$font} (got {$ps['font_family']})");
    $assert(abs((float) $ps['font_size_pt'] - $sz) < 0.01, "{$kode} font_size_pt == {$sz}");
    $assert(abs((float) $ps['line_height'] - $lh) < 0.01, "{$kode} line_height == {$lh}");

    $row = [
        'id_surat_dinas' => 0,
        'nomor_surat' => "{$kode}-001/KP.07.01/I/SARKDI-2027",
        'tgl_surat' => '2027-01-02',
        'perihal' => "Uji Coba {$kode}",
        'kepada_yth' => 'Kepala Biro Perencanaan',
        'alamat_tujuan' => 'Jakarta',
        'dasar_hukum' => 'Undang-Undang Nomor 29 Tahun 2014',
        'untuk_tugas' => 'Melaksanakan tugas uji coba sistem E-SAR.',
        'waktu_pelaksanaan' => '2 s.d. 5 Januari 2027',
        'lokasi_kegiatan' => 'Kendari',
        'penutup' => 'Demikian disampaikan, terima kasih.',
        'ttd_mode' => $kode === 'SPRIN' ? 'srikandi' : 'basah',
        'ttd_sub_mode' => in_array($kode, ['SK', 'SPENG', 'BAA', 'SKET'], true) ? 'nip' : 'pangkat',
        'form_payload' => [
            'biaya_items' => [['uraian' => 'Zoom Meeting', 'qty' => 2, 'harga_satuan' => 1500000]],
            'pengantar_items' => [['naskah' => 'Berkas BPJS PPPK', 'banyaknya' => '3 Berkas', 'keterangan' => 'Dikirim dengan hormat']],
            'sk_enable_lamp1' => true,
            'sk_enable_lamp2' => true,
            'sk_lamp2_groups' => [['role' => 'Penanggung Jawab', 'tasks' => ['Mengkoordinasi kegiatan;', 'Menandatangani laporan;']]],
        ],
    ];
    $composed = SuratDinasDocumentComposer::compose($tpl, $row, $settings, $samplePejabat, $samplePegawai);
    $docContract = [
        'doc_type' => 'surat_dinas',
        'ref_id' => 0,
        'sub_id' => 0,
        'orientation' => $composed['page_style']['orientation'],
        'meta' => ['kode_dokumen' => $kode, 'filename' => "TEST_{$kode}"],
        'fields' => [],
        'overrides' => [],
        'styles' => ['global' => [], 'elements' => []],
        'extra' => [
            'blocks' => $composed['blocks'],
            'page_style' => $composed['page_style'],
            'use_kop' => true,
        ],
    ];

    $tmpDocx = sys_get_temp_dir() . "/test_sd_{$kode}_" . bin2hex(random_bytes(4)) . '.docx';
    WordExportService::exportDocx($docContract, $tmpDocx);
    $assert(is_file($tmpDocx) && filesize($tmpDocx) > 1000, "{$kode} exports valid .docx");

    $zip = new ZipArchive();
    $opened = $zip->open($tmpDocx);
    $assert($opened === true, "{$kode} .docx opens as valid ZIP");
    if ($opened === true) {
        $xml = (string) $zip->getFromName('word/document.xml');
        $stylesXml = (string) $zip->getFromName('word/styles.xml');
        $dom = new DOMDocument();
        $okXml = @$dom->loadXML($xml);
        $assert($okXml === true, "{$kode} document.xml is well-formed XML");
        $assert(!str_contains($xml, '<w:shd'), "{$kode} has ZERO table cell shading (<w:shd>)");
        $assert(str_contains($xml, $font), "{$kode} document.xml contains font '{$font}'");
        $assert(str_contains($stylesXml, $font), "{$kode} styles.xml Normal font matches '{$font}' (no Arial 10.5pt leak)");
        $assert(str_contains($stylesXml, 'w:sz w:val="24"'), "{$kode} styles.xml Normal size matches 12pt (sz=24)");
        if ($paper === 'F4') {
            $assert(str_contains($xml, 'w:h="18709"') || str_contains($xml, 'w:h="18708"') || str_contains($xml, 'w:h="18710"'), "{$kode} uses F4 height (~330mm)");
        } else {
            $assert(str_contains($xml, 'w:h="16838"') || str_contains($xml, 'w:h="16837"') || str_contains($xml, 'w:h="16839"'), "{$kode} uses A4 height (~297mm)");
        }
        $assert(substr_count($xml, 'BADAN NASIONAL PENCARIAN DAN PERTOLONGAN') === 1, "{$kode} KOP appears strictly once (Page 1 only)");
        if ($kode === 'SPRIN') {
            $assert(str_contains($xml, '${ttd_pengirim}'), 'SPRIN srikandi mode writes ${ttd_pengirim}');
        }
        if ($kode === 'ND_BIAYA') {
            $assert(str_contains($xml, 'Rp 3.000.000') && str_contains($xml, 'Tiga Juta Rupiah'), 'ND_BIAYA computes total & Terbilang automatically');
        }
        $zip->close();
    }
    @unlink($tmpDocx);
}

// 3. Test 2D table merge (2x2 colspan+rowspan) OOXML correctness
$mergeTbl = TemplateBlockNormalizer::sanitizeRichTable([
    'id' => 't_merge',
    'type' => 'rich_table',
    'bordered' => 'all',
    'col_widths_pct' => [33.3, 33.3, 33.4],
    'rows' => [
        ['is_header' => false, 'cells' => [
            ['colspan' => 2, 'rowspan' => 2, 'valign' => 'center', 'paragraphs' => [['runs' => [['text' => 'MERGED 2x2', 'bold' => true]]]]],
            ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['runs' => [['text' => 'R1C3']]]]],
        ]],
        ['is_header' => false, 'cells' => [
            ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['runs' => [['text' => 'R2C3']]]]],
        ]],
        ['is_header' => false, 'cells' => [
            ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['runs' => [['text' => 'R3C1']]]]],
            ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['runs' => [['text' => 'R3C2']]]]],
            ['colspan' => 1, 'rowspan' => 1, 'valign' => 'top', 'paragraphs' => [['runs' => [['text' => 'R3C3']]]]],
        ]],
    ],
]);
$assert(($mergeTbl['rows'][0]['cells'][1]['merge_dir'] ?? '') === 'h', '2D merge sets horizontal skip dir=h');
$assert(($mergeTbl['rows'][1]['cells'][0]['merge_dir'] ?? '') === 'v', '2D merge sets vertical skip dir=v');
$assert(($mergeTbl['rows'][1]['cells'][0]['colspan'] ?? 0) === 2, '2D merge keeps colspan=2 on vMerge continue');
$assert(($mergeTbl['rows'][1]['cells'][1]['merge_dir'] ?? '') === 'h', '2D merge sets (1,1) skip dir=h');

// Idempotency regression: repeated sanitizeRichTable() must NEVER inflate column counts!
$mergeRe1 = TemplateBlockNormalizer::sanitizeRichTable($mergeTbl);
$mergeRe2 = TemplateBlockNormalizer::sanitizeRichTable($mergeRe1);
$assert(count($mergeRe2['col_widths_pct']) === 3, '2D merge sanitizeRichTable idempotent: stays exactly 3 cols');
$sprinCons = TemplateBlockNormalizer::sanitizeRichTable([
    'id' => 'sp_test', 'type' => 'rich_table', 'bordered' => 'none',
    'col_widths_pct' => [21.0, 3.0, 76.0],
    'rows' => [
        ['is_header' => false, 'cells' => [
            ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Menimbang']]]]],
            ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => ':']]]]],
            ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Isi']]]]],
        ]],
        ['is_header' => false, 'cells' => [
            ['colspan' => 3, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Memberi Perintah']]]]],
            ['merged_skip' => true, 'merge_dir' => 'h', 'colspan' => 1, 'rowspan' => 1, 'paragraphs' => []],
            ['merged_skip' => true, 'merge_dir' => 'h', 'colspan' => 1, 'rowspan' => 1, 'paragraphs' => []],
        ]],
    ],
]);
$sprinCons2 = TemplateBlockNormalizer::sanitizeRichTable($sprinCons);
$assert(count($sprinCons2['col_widths_pct']) === 3 && abs((float) $sprinCons2['col_widths_pct'][0] - 21.0) < 0.01, 'SPRIN colspan=3 table keeps exact [21, 3, 76] widths after repeated sanitize');

$tmpMerge = sys_get_temp_dir() . '/test_merge_' . bin2hex(random_bytes(4)) . '.docx';
WordExportService::exportDocx([
    'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0, 'orientation' => 'portrait',
    'meta' => ['kode_dokumen' => 'MERGE', 'filename' => 'MERGE'], 'fields' => [], 'overrides' => [],
    'styles' => ['global' => [], 'elements' => []],
    'extra' => ['blocks' => [$mergeTbl], 'page_style' => TemplatePageStyle::defaultNew(), 'use_kop' => false],
], $tmpMerge);
$mz = new ZipArchive();
if ($mz->open($tmpMerge) === true) {
    $mxml = (string) $mz->getFromName('word/document.xml');
    $mdom = new DOMDocument();
    $mdom->loadXML($mxml);
    $xp = new DOMXPath($mdom);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $trs = $xp->query('//w:tbl/w:tr');
    $assert($trs->length === 3, '2D merged table emits exactly 3 <w:tr>');
    $assert($xp->query('w:tc', $trs->item(0))->length === 2, 'Row 1 emits exactly 2 <w:tc> (gridSpan=2 + R1C3)');
    $assert($xp->query('w:tc', $trs->item(1))->length === 2, 'Row 2 emits exactly 2 <w:tc> (vMerge continue gridSpan=2 + R2C3)');
    $assert($xp->query('w:tc', $trs->item(2))->length === 3, 'Row 3 emits exactly 3 <w:tc>');
    $assert(str_contains($mxml, 'w:gridSpan w:val="2"'), 'OOXML emits gridSpan=2');
    $assert(str_contains($mxml, 'w:vMerge w:val="restart"'), 'OOXML emits vMerge restart');
    $mz->close();
}
@unlink($tmpMerge);

// 4. Test catchword section footer isolation (Page 1 has "Demikian…", Page 2 footer empty)
$tmpCw = sys_get_temp_dir() . '/test_cw_' . bin2hex(random_bytes(4)) . '.docx';
WordExportService::exportDocx([
    'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0, 'orientation' => 'portrait',
    'meta' => ['kode_dokumen' => 'CW', 'filename' => 'CW'], 'fields' => [], 'overrides' => [],
    'styles' => ['global' => [], 'elements' => []],
    'extra' => [
        'blocks' => [
            ['id' => 'p1', 'type' => 'rich_paragraph', 'align' => 'left', 'runs' => [['text' => 'Halaman Satu']]],
            ['id' => 'pb1', 'type' => 'page_break', 'is_lampiran' => false, 'catchword' => 'Demikian…', 'auto_catchword' => true],
            ['id' => 'p2', 'type' => 'rich_paragraph', 'align' => 'left', 'runs' => [['text' => 'Demikian disampaikan pada halaman dua.']]],
        ],
        'page_style' => TemplatePageStyle::defaultNew(),
        'use_kop' => false,
    ],
], $tmpCw);
$cz = new ZipArchive();
if ($cz->open($tmpCw) === true) {
    $ftrTexts = [];
    for ($i = 0; $i < $cz->numFiles; $i++) {
        $name = $cz->getNameIndex($i);
        if (preg_match('/^word\/footer\d+\.xml$/', $name) === 1) {
            $ftrTexts[$name] = (string) $cz->getFromName($name);
        }
    }
    $assert(count($ftrTexts) >= 2, 'Catchword export emits >= 2 distinct section footers (Page 1 catchword + Page 2 empty)');
    $hasDemikian = false;
    $hasEmpty = false;
    foreach ($ftrTexts as $fx) {
        if (str_contains($fx, 'Demikian…') && (str_contains($fx, 'w:val="end"') || str_contains($fx, 'w:val="right"'))) {
            $hasDemikian = true;
        } elseif (!str_contains($fx, 'Demikian…')) {
            $hasEmpty = true;
        }
    }
    $assert($hasDemikian, 'Section 1 footer contains right-aligned Demikian…');
    $assert($hasEmpty, 'Section 2 footer is explicitly empty (does not inherit catchword)');
    $cz->close();
}
@unlink($tmpCw);

// 5. Test DB persistence: qr_esar mode, QR PNG generation, and optimistic concurrency lock (409)
$sdModel = new SuratDinasModel($pdo);
$sprinId = (int) $byCode['SPRIN']['id_template'];
$createdId = $sdModel->create([
    'id_template' => $sprinId,
    'mode_nomor' => 'manual',
    'nomor_surat' => 'SPRIN-TEST/01/I/2027',
    'tgl_surat' => '2027-01-02',
    'perihal' => 'Test Suite Auto Check',
    'ttd_mode' => 'qr_esar',
    'ttd_sub_mode' => 'pangkat',
    'pegawai_items' => [['id_pegawai' => 1, 'keterangan' => 'Ketua']],
], 1);
try {
    $saved = $sdModel->find($createdId);
    $assert($saved !== null && preg_match('/^[a-f0-9]{64}$/', (string) $saved['qr_token']) === 1, 'qr_esar mode generates 64-hex qr_token');
    $assert(!empty($saved['blocks']), 'create() composes independent blocks_json');
    $rev0 = (int) $saved['rev'];

    $blocksWithCw = $saved['blocks'];
    $blocksWithCw[] = ['id' => 'pb_cw_chk', 'type' => 'page_break', 'is_lampiran' => false, 'catchword' => 'Demikian…', 'auto_catchword' => true];
    $blocksWithCw[] = ['id' => 'p_cw_2', 'type' => 'rich_paragraph', 'align' => 'left', 'runs' => [['text' => 'Demikian disampaikan.']]];
    $okSave = $sdModel->saveCanvasBlocks($createdId, $blocksWithCw, $saved['page_style'], true, $rev0, 1);
    $assert($okSave['rev'] === $rev0 + 1, 'saveCanvasBlocks increments rev');

    $got409 = false;
    try {
        $sdModel->saveCanvasBlocks($createdId, $blocksWithCw, $saved['page_style'], true, $rev0, 1);
    } catch (RuntimeException $e) {
        $got409 = ($e->getCode() === 409);
    }
    $assert($got409, 'saveCanvasBlocks rejects stale rev with HTTP 409');

    $qrTmp = sys_get_temp_dir() . '/test_sd_qr_' . bin2hex(random_bytes(4)) . '.png';
    $qrSvc = new QrSignService($pdo);
    $qrSvc->generateStandaloneQrPng($qrSvc->buildSuratDinasValidationUrl((string) $saved['qr_token']), $qrTmp);
    $assert(is_file($qrTmp) && filesize($qrTmp) > 200, 'Standalone QR PNG generates cleanly');
    @unlink($qrTmp);

    $tmpQrDocx = sys_get_temp_dir() . '/test_qr_docx_' . bin2hex(random_bytes(4)) . '.docx';
    $resolved = SuratDinasCanvasBuilder::build('surat_dinas', $createdId, $settings, $pdo);
    $hasResolvedCw = false;
    $hasResolvedQr = false;
    foreach ($resolved['extra']['blocks'] as $rb) {
        if (($rb['type'] ?? '') === 'page_break' && ($rb['catchword'] ?? '') === 'Demikian…') {
            $hasResolvedCw = true;
        }
        if (($rb['type'] ?? '') === 'ttd_qr_slot' && ($rb['token'] ?? '') === $saved['qr_token']) {
            $hasResolvedQr = true;
        }
    }
    $assert($hasResolvedCw, 'SuratDinasCanvasBuilder preserves page_break catchword');
    $assert($hasResolvedQr, 'SuratDinasCanvasBuilder preserves ttd_qr_slot block');
    WordExportService::exportDocx([
        'doc_type' => 'surat_dinas', 'ref_id' => $createdId, 'sub_id' => 0,
        'orientation' => $resolved['orientation'], 'meta' => $resolved['meta'],
        'fields' => [], 'overrides' => [], 'styles' => ['global' => [], 'elements' => []],
        'extra' => $resolved['extra'],
    ], $tmpQrDocx);
    $qz = new ZipArchive();
    if ($qz->open($tmpQrDocx) === true) {
        $hasMedia = false;
        for ($i = 0; $i < $qz->numFiles; $i++) {
            if (str_starts_with($qz->getNameIndex($i), 'word/media/')) {
                $hasMedia = true;
            }
        }
        $assert($hasMedia, 'qr_esar .docx embeds QR image in word/media/');
        $qz->close();
    }
    @unlink($tmpQrDocx);
} finally {
    $sdModel->delete($createdId);
}

// 6. Verify aligned colons (5-col single / 6-col multi SPRIN, 5-col SPPH, 4-col Lampiran headers)
$findBlock = static function (array $blocks, string $id): ?array {
    foreach ($blocks as $b) {
        if (is_array($b) && ($b['id'] ?? '') === $id) {
            return $b;
        }
    }
    return null;
};

$sprin1 = SuratDinasDocumentComposer::compose(
    $byCode['SPRIN'],
    ['id_surat_dinas' => 0, 'nomor_surat' => 'SPRIN-1', 'tgl_surat' => '2027-01-02', 'perihal' => 'Uji 1 Pegawai'],
    $settings,
    $samplePejabat,
    [$samplePegawai[0]]
);
$spBody1 = $findBlock($sprin1['blocks'], 'sp_body');
$assert($spBody1 !== null && count($spBody1['col_widths_pct']) === 5, 'SPRIN 1 pegawai uses 5-col aligned Kepada table');
$assert(($spBody1['rows'][3]['cells'][0]['rowspan'] ?? 0) === 4 && ($spBody1['rows'][3]['cells'][1]['rowspan'] ?? 0) === 4, 'SPRIN 1 pegawai spans Kepada & colon over 4 rows');
$assert(($spBody1['rows'][3]['cells'][3]['paragraphs'][0]['runs'][0]['text'] ?? '') === ':', 'SPRIN 1 pegawai Nama has dedicated colon column');
$assert(($spBody1['rows'][6]['cells'][3]['paragraphs'][0]['runs'][0]['text'] ?? '') === ':', 'SPRIN 1 pegawai NIP. has dedicated colon column');

$sprin2 = SuratDinasDocumentComposer::compose(
    $byCode['SPRIN'],
    ['id_surat_dinas' => 0, 'nomor_surat' => 'SPRIN-2', 'tgl_surat' => '2027-01-02', 'perihal' => 'Uji 2 Pegawai'],
    $settings,
    $samplePejabat,
    $samplePegawai
);
$spBody2 = $findBlock($sprin2['blocks'], 'sp_body');
$assert($spBody2 !== null && count($spBody2['col_widths_pct']) === 6, 'SPRIN 2 pegawai uses 6-col aligned Kepada table');
$assert(($spBody2['rows'][3]['cells'][0]['rowspan'] ?? 0) === 8, 'SPRIN 2 pegawai spans Kepada over 8 rows');
$assert(str_contains((string) ($spBody2['rows'][1]['cells'][2]['paragraphs'][0]['runs'][0]['text'] ?? ''), 'Undang-Undang Nomor 29 Tahun 2014'), 'SPRIN empty Dasar defaults to UU Nomor 29 Tahun 2014');

$spph1 = SuratDinasDocumentComposer::compose(
    $byCode['SPPH'],
    ['id_surat_dinas' => 0, 'nomor_surat' => 'SPPH-1', 'tgl_surat' => '2027-01-02', 'perihal' => 'Uji PLH'],
    $settings,
    $samplePejabat,
    [$samplePegawai[0]]
);
$plhBody = $findBlock($spph1['blocks'], 'plh_body');
$assert($plhBody !== null && count($plhBody['col_widths_pct']) === 5, 'SPPH 1 pegawai uses 5-col aligned Kepada table');

foreach (['SPRIN_LAMP' => 'sp_lh', 'SK' => 'sk_lh', 'SD_LAMP' => 'sd_lh'] as $lKode => $lId) {
    $lComp = SuratDinasDocumentComposer::compose(
        $byCode[$lKode],
        ['id_surat_dinas' => 0, 'nomor_surat' => "{$lKode}-1", 'tgl_surat' => '2027-01-02', 'perihal' => 'Uji Lampiran'],
        $settings,
        $samplePejabat,
        $samplePegawai
    );
    $lhTbl = $findBlock($lComp['blocks'], $lId);
    $assert($lhTbl !== null && ($lhTbl['type'] ?? '') === 'rich_table' && count($lhTbl['col_widths_pct']) === 4, "{$lKode} Lampiran header uses aligned 4-col borderless table");
}

// 7. Verify template font edit propagates to composed document & .docx styles.xml + document.xml
$customFontTpl = $byCode['SPRIN'];
$customFontPs = json_decode((string) $customFontTpl['page_style_json'], true);
$customFontPs['font_family'] = 'Times New Roman';
$customFontTpl['page_style_json'] = json_encode($customFontPs);
$tnrComp = SuratDinasDocumentComposer::compose(
    $customFontTpl,
    ['id_surat_dinas' => 0, 'nomor_surat' => 'SPRIN-TNR', 'tgl_surat' => '2027-01-02', 'perihal' => 'Uji Override Font'],
    $settings,
    $samplePejabat,
    [$samplePegawai[0]]
);
$assert($tnrComp['page_style']['font_family'] === 'Times New Roman', 'Edited template font_family propagates to composed page_style');
$tmpTnr = sys_get_temp_dir() . '/test_tnr_' . bin2hex(random_bytes(4)) . '.docx';
WordExportService::exportDocx([
    'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0, 'orientation' => 'portrait',
    'meta' => ['kode_dokumen' => 'SPRIN', 'filename' => 'SPRIN_TNR'], 'fields' => [], 'overrides' => [],
    'styles' => ['global' => [], 'elements' => []],
    'extra' => ['blocks' => $tnrComp['blocks'], 'page_style' => $tnrComp['page_style'], 'use_kop' => true],
], $tmpTnr);
$tz = new ZipArchive();
if ($tz->open($tmpTnr) === true) {
    $assert(str_contains((string) $tz->getFromName('word/styles.xml'), 'Times New Roman'), 'Edited template font appears in .docx styles.xml');
    $assert(str_contains((string) $tz->getFromName('word/document.xml'), 'Times New Roman'), 'Edited template font appears in .docx document.xml');
    $tz->close();
}
@unlink($tmpTnr);

// 8. Verify profileDefaults covers all 13 profiles with rich official defaults
$allDefs = SuratDinasDocumentComposer::allProfileDefaults($settings, '2027');
$assert(str_contains((string) ($allDefs['sprin']['dasar_hukum'] ?? ''), 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan'), 'profileDefaults(sprin) includes UU 29/2014');
$assert(count($allDefs) >= 14, 'allProfileDefaults() covers all 13 official profiles + custom');
foreach (['sprin', 'sprin_lamp', 'spph', 'sk', 'sd_tunggal', 'sd_lamp', 'nd', 'nd_biaya', 'speng', 'peng', 'pny', 'sket', 'baa'] as $pSlug) {
    $assert(!empty($allDefs[$pSlug]), "profileDefaults('{$pSlug}') is non-empty");
}

// 8b. Verify dynamic schedule/perihal/lokasi inline token resolution & empty collapsing
$sprinDyn = SuratDinasDocumentComposer::compose(
    $byCode['SPRIN'],
    [
        'id_surat_dinas' => 0,
        'nomor_surat' => 'SPRIN-DYN-1',
        'tgl_surat' => '2027-01-02',
        'perihal' => 'Siaga SAR Khusus',
        'waktu_pelaksanaan' => '2 s.d. 5 Januari 2027',
        'lokasi_kegiatan' => 'Pelabuhan Kendari',
        'form_payload' => $allDefs['sprin'],
    ],
    $settings,
    $samplePejabat,
    [$samplePegawai[0]]
);
$sprinDynJson = json_encode($sprinDyn['blocks'], JSON_UNESCAPED_UNICODE);
$assert(str_contains((string) $sprinDynJson, 'Siaga SAR Khusus'), 'SPRIN dynamic token resolves {{perihal}}');
$assert(str_contains((string) $sprinDynJson, '2 s.d. 5 Januari 2027'), 'SPRIN dynamic token resolves {{waktu_pelaksanaan}}');
$assert(str_contains((string) $sprinDynJson, 'Pelabuhan Kendari'), 'SPRIN dynamic token resolves {{lokasi_kegiatan}}');
$assert(!str_contains((string) $sprinDynJson, '{{'), 'SPRIN dynamic composed blocks leak zero raw tokens');

$tmpDyn = sys_get_temp_dir() . '/test_sprin_dyn_' . bin2hex(random_bytes(4)) . '.docx';
WordExportService::exportDocx([
    'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0, 'orientation' => 'portrait',
    'meta' => ['kode_dokumen' => 'SPRIN', 'filename' => 'SPRIN_DYN'], 'fields' => [], 'overrides' => [],
    'styles' => ['global' => [], 'elements' => []],
    'extra' => ['blocks' => $sprinDyn['blocks'], 'page_style' => $sprinDyn['page_style'], 'use_kop' => true],
], $tmpDyn);
$dz = new ZipArchive();
if ($dz->open($tmpDyn) === true) {
    $dXml = (string) $dz->getFromName('word/document.xml');
    $assert(str_contains($dXml, '2 s.d. 5 Januari 2027'), 'SPRIN exported .docx includes resolved waktu_pelaksanaan');
    $assert(str_contains($dXml, 'Pelabuhan Kendari'), 'SPRIN exported .docx includes resolved lokasi_kegiatan');
    $assert(str_contains($dXml, 'Siaga SAR Khusus'), 'SPRIN exported .docx includes resolved perihal');
    $dz->close();
}
@unlink($tmpDyn);

$spphDyn = SuratDinasDocumentComposer::compose(
    $byCode['SPPH'],
    [
        'id_surat_dinas' => 0,
        'nomor_surat' => 'SPPH-DYN-1',
        'tgl_surat' => '2027-01-02',
        'perihal' => 'Pelaksana Harian Kepala Kantor',
        'waktu_pelaksanaan' => '2 s.d. 5 Januari 2027',
        'form_payload' => $allDefs['spph'],
    ],
    $settings,
    $samplePejabat,
    [$samplePegawai[0]]
);
$spphDynJson = json_encode($spphDyn['blocks'], JSON_UNESCAPED_UNICODE);
$assert(str_contains((string) $spphDynJson, '2 s.d. 5 Januari 2027'), 'SPPH dynamic token resolves {{waktu_pelaksanaan}}');
$assert(str_contains((string) $spphDynJson, (string) $samplePegawai[0]['jabatan']), 'SPPH dynamic token resolves {{pegawai_jabatan}}');
$assert(!str_contains((string) $spphDynJson, '{{'), 'SPPH dynamic composed blocks leak zero raw tokens');

$sprinEmptyWaktu = SuratDinasDocumentComposer::compose(
    $byCode['SPRIN'],
    [
        'id_surat_dinas' => 0,
        'nomor_surat' => 'SPRIN-EMP-1',
        'tgl_surat' => '2027-01-02',
        'perihal' => 'Tugas Monitoring',
        'waktu_pelaksanaan' => '',
        'lokasi_kegiatan' => '',
        'form_payload' => $allDefs['sprin'],
    ],
    $settings,
    $samplePejabat,
    [$samplePegawai[0]]
);
$sprinEmpJson = json_encode($sprinEmptyWaktu['blocks'], JSON_UNESCAPED_UNICODE);
$assert(str_contains((string) $sprinEmpJson, 'sesuai jadwal yang telah ditetapkan'), 'SPRIN empty waktu collapses gracefully');
$assert(!str_contains((string) $sprinEmpJson, '{{'), 'SPRIN empty waktu/lokasi leaks zero raw tokens');

// 9. Audit route classifications in PermissionService (including surat_dinas_preview_html)
$previewRule = PermissionService::classifyRoute('api', 'surat_dinas_preview_html');
$assert(($previewRule['module'] ?? '') === 'arsip' && ($previewRule['perm'] ?? '') === 'view', 'surat_dinas_preview_html classified as arsip:view');

$routes = require SARSIP_ROOT . '/config/routes.php';
$unclassified = [];
foreach (['page', 'api', 'action'] as $ch) {
    foreach (array_keys($routes[$ch] ?? []) as $k) {
        $rule = PermissionService::classifyRoute($ch, $k);
        if (!empty($rule['public']) || !empty($rule['special'])) {
            continue;
        }
        if (($rule['module'] ?? '') === '') {
            $unclassified[] = "{$ch}:{$k}";
        }
    }
}
$assert($unclassified === [], 'All routes classified in PermissionService' . ($unclassified ? ' (missing: ' . implode(', ', $unclassified) . ')' : ''));

// 10. Verify per-run font, size_pt, strike, sup, sub, and color across normalizer, HTML & .docx
$runBlock = TemplateBlockNormalizer::sanitizeRichParagraph([
    'id' => 'run_style_test',
    'type' => 'rich_paragraph',
    'align' => 'left',
    'runs' => [
        ['text' => 'Normal ', 'bold' => false, 'italic' => false, 'underline' => false],
        ['text' => 'Arial14', 'bold' => true, 'italic' => false, 'underline' => false, 'font' => 'Arial', 'size_pt' => 14, 'strike' => true, 'color' => '#C00000'],
        ['text' => 'm2', 'bold' => false, 'italic' => false, 'underline' => false, 'sup' => true],
        ['text' => 'H2O', 'bold' => false, 'italic' => false, 'underline' => false, 'sub' => true],
        ['text' => ' DefaultAgain', 'bold' => false, 'italic' => false, 'underline' => false],
    ],
], true);
$assert(($runBlock['runs'][1]['font'] ?? '') === 'Arial', 'Normalizer preserves per-run font');
$assert((float) ($runBlock['runs'][1]['size_pt'] ?? 0) === 14.0, 'Normalizer preserves per-run size_pt');
$assert(!empty($runBlock['runs'][1]['strike']), 'Normalizer preserves per-run strike');
$assert(($runBlock['runs'][1]['color'] ?? '') === '#C00000', 'Normalizer preserves per-run hex color');
$assert(!empty($runBlock['runs'][2]['sup']), 'Normalizer preserves per-run sup');
$assert(!empty($runBlock['runs'][3]['sub']), 'Normalizer preserves per-run sub');

require_once SARSIP_ROOT . '/services/doc_template/TemplateHtmlRenderer.php';
$runHtml = TemplateHtmlRenderer::renderRichParagraph($runBlock, ['overrides' => []], ['font_family' => 'Bookman Old Style', 'font_size_pt' => 12]);
$assert(str_contains($runHtml, 'font-family:Arial') && str_contains($runHtml, 'font-size:14pt'), 'HTML renderer emits per-run font & size');
$assert(str_contains($runHtml, 'line-through') && str_contains($runHtml, '#C00000'), 'HTML renderer emits strike & color');
$assert(str_contains($runHtml, '<sup>m2</sup>') && str_contains($runHtml, '<sub>H2O</sub>'), 'HTML renderer emits sup & sub');

$tmpRun = sys_get_temp_dir() . '/test_runs_' . bin2hex(random_bytes(4)) . '.docx';
WordExportService::exportDocx([
    'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0, 'orientation' => 'portrait',
    'meta' => ['kode_dokumen' => 'SPRIN', 'filename' => 'SPRIN_RUNS'], 'fields' => [], 'overrides' => [],
    'styles' => ['global' => [], 'elements' => []],
    'extra' => [
        'blocks' => [$runBlock, ['id' => 'hr1', 'type' => 'hr_line']],
        'page_style' => ['paper_size' => 'F4', 'orientation' => 'portrait', 'margins_mm' => ['top' => 15, 'right' => 20, 'bottom' => 15, 'left' => 20], 'font_family' => 'Bookman Old Style', 'font_size_pt' => 12, 'line_height' => 1.5, 'has_explicit_style' => true, 'exact_spacing' => true],
        'use_kop' => false,
    ],
], $tmpRun);
$rz = new ZipArchive();
if ($rz->open($tmpRun) === true) {
    $rXml = (string) $rz->getFromName('word/document.xml');
    $assert(str_contains($rXml, 'Arial') && str_contains($rXml, 'Bookman Old Style'), '.docx retains both per-run Arial and default Bookman Old Style');
    $assert((str_contains($rXml, '<w:strike/>') || str_contains($rXml, '<w:strike w:val="1"/>')) && str_contains($rXml, 'w:val="C00000"'), '.docx emits strike and hex color');
    $assert(str_contains($rXml, 'w:val="superscript"') && str_contains($rXml, 'w:val="subscript"'), '.docx emits superscript and subscript');
    $rz->close();
}
@unlink($tmpRun);

// 11. Bank Format Surat Siap Pakai (43 total: 13 base + 30 new) + Hybrid Bind & Persistence
require_once SARSIP_ROOT . '/database/seeds/administrasi_bank_templates_data.php';
$bankRows = administrasi_bank_templates_data();
$assert(count($bankRows) === 30, 'administrasi_bank_templates_data() returns exactly 30 new ready-to-use templates');
$assert(count($byCode) >= 43, 'DB holds at least 43 administrasi templates (got ' . count($byCode) . ')');

// 11a. Validate normalizer bind preservation & stripping
$bindSample = TemplateBlockNormalizer::sanitizeBlocks([
    [
        'id' => 'b_nm', 'type' => 'rich_paragraph', 'align' => 'center', 'bind' => 'nomor_line',
        'runs' => [['text' => 'NOMOR : 1']],
    ],
    [
        'id' => 'b_bad', 'type' => 'rich_paragraph', 'align' => 'left', 'bind' => 'bogus_bind_xyz',
        'runs' => [['text' => 'Biasa']],
    ],
    [
        'id' => 'b_ttd', 'type' => 'rich_paragraph', 'align' => 'left', 'bind' => 'ttd_block',
        'ttd_role_prefix' => 'Kuasa Pengguna Anggaran', 'ttd_with_date' => true, 'ttd_indent_cm' => 7.25,
        'runs' => [['text' => 'Nama']],
    ],
    [
        'id' => 'b_peg', 'type' => 'rich_table', 'bordered' => 'all', 'bind' => 'pegawai_table',
        'pegawai_columns' => [['key' => 'no', 'header' => 'No.', 'align' => 'center', 'width_pct' => 10]],
        'col_widths_pct' => [100],
        'rows' => [['is_header' => true, 'cells' => [['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'No.']]]]]]]],
    ],
]);
$assert(($bindSample[0]['bind'] ?? '') === 'nomor_line', 'Normalizer preserves valid bind=nomor_line');
$assert(!isset($bindSample[1]['bind']), 'Normalizer strips invalid bind value');
$assert(($bindSample[2]['ttd_role_prefix'] ?? '') === 'Kuasa Pengguna Anggaran' && !empty($bindSample[2]['ttd_with_date']), 'Normalizer preserves ttd_block options');
$assert(($bindSample[3]['bind'] ?? '') === 'pegawai_table' && count($bindSample[3]['pegawai_columns'] ?? []) === 1, 'Normalizer preserves pegawai_columns on pegawai_table');

// 11b. Compose & export .docx for ALL 30 new Bank Format Surat templates
$dipaCtx = SuratDinasDocumentComposer::loadDipaContext($pdo, $settings, 2027);
$settingsWithDipa = array_merge($settings, [
    '_dipa_nomor' => $dipaCtx['dipa_nomor'],
    '_dipa_tanggal' => $dipaCtx['dipa_tanggal'],
    '_dipa_revisi_ke' => $dipaCtx['dipa_revisi_ke'],
    '_kode_satker' => $dipaCtx['kode_satker'],
]);
foreach ($bankRows as $br) {
    $bKode = (string) $br['kode_dokumen'];
    $assert(strlen($bKode) <= 20, "Bank kode {$bKode} <= 20 chars");
    $bTpl = $byCode[$bKode] ?? null;
    $assert($bTpl !== null, "Bank template {$bKode} exists in DB");
    if ($bTpl === null) {
        continue;
    }
    $expectedFamilyA = str_starts_with($bKode, 'SK_') || str_starts_with($bKode, 'SPRIN_');
    $expPaper = $expectedFamilyA ? 'F4' : 'A4';
    $expFont = $expectedFamilyA ? 'Bookman Old Style' : 'Arial';
    $bPs = TemplatePageStyle::fromJson($bTpl['page_style_json'] ?? null, ['is_pengadaan' => false]);
    $assert($bPs['paper_size'] === $expPaper && $bPs['font_family'] === $expFont && abs((float) $bPs['font_size_pt'] - 12.0) < 0.01 && abs((float) $bPs['line_height'] - 1.5) < 0.01,
        "Bank {$bKode} matches exact Family spec ({$expPaper} / {$expFont} 12pt lh=1.5)");

    $bMeta = SuratDinasDocumentComposer::templateMetaForCode($bKode, (string) $bTpl['kategori'], '2027');
    $bRow = [
        'id_surat_dinas' => 0,
        'nomor_surat' => "{$bKode}-001/I/SARKDI-2027",
        'tgl_surat' => '2027-01-02',
        'perihal' => (string) ($bMeta['default_perihal'] ?: "Uji Bank {$bKode}"),
        'kepada_yth' => (string) ($bMeta['default_kepada_yth'] ?: 'Kepala KPPN Kendari'),
        'alamat_tujuan' => (string) ($bMeta['default_alamat_tujuan'] ?: 'Tempat'),
        'waktu_pelaksanaan' => '2 s.d. 5 Januari 2027',
        'lokasi_kegiatan' => 'Kendari',
        'ttd_mode' => 'srikandi',
        'ttd_sub_mode' => (string) ($bMeta['default_ttd_sub_mode'] ?? 'nip'),
    ];
    $bComp = SuratDinasDocumentComposer::compose($bTpl, $bRow, $settingsWithDipa, $samplePejabat, $samplePegawai);
    $bJson = json_encode($bComp['blocks'], JSON_UNESCAPED_UNICODE) ?: '';
    $assert(!str_contains($bJson, '{{'), "Bank {$bKode} composed blocks leak zero raw {{tokens}}");

    $bDocx = sys_get_temp_dir() . "/test_bank_{$bKode}_" . bin2hex(random_bytes(4)) . '.docx';
    WordExportService::exportDocx([
        'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0,
        'orientation' => $bComp['page_style']['orientation'],
        'meta' => ['kode_dokumen' => $bKode, 'filename' => "BANK_{$bKode}"],
        'fields' => [], 'overrides' => [], 'styles' => ['global' => [], 'elements' => []],
        'extra' => ['blocks' => $bComp['blocks'], 'page_style' => $bComp['page_style'], 'use_kop' => true],
    ], $bDocx);
    $bz = new ZipArchive();
    $bOpen = $bz->open($bDocx);
    $assert($bOpen === true, "Bank {$bKode} exports valid .docx ZIP");
    if ($bOpen === true) {
        $bx = (string) $bz->getFromName('word/document.xml');
        $bs = (string) $bz->getFromName('word/styles.xml');
        $bDom = new DOMDocument();
        $assert(@$bDom->loadXML($bx) === true, "Bank {$bKode} document.xml well-formed");
        $assert(!str_contains($bx, '<w:shd'), "Bank {$bKode} zero <w:shd> shading");
        $assert(str_contains($bs, $expFont) && str_contains($bx, $expFont), "Bank {$bKode} embeds {$expFont} in styles & document");
        if (in_array($bKode, ['SD_UP_KKP', 'PNY_UP_KPA'], true)) {
            $assert(str_contains($bx, 'w:gridSpan w:val="2"') && str_contains($bx, 'w:vMerge w:val="restart"'), "Bank {$bKode} emits merged-cell OOXML (gridSpan+vMerge)");
        }
        $bz->close();
    }
    @unlink($bDocx);
}

// 11c. Hybrid save persistence: direct clause edit, placeholder nomor replacement, qr_esar stamping
$opssarId = (int) $byCode['SPRIN_OPSSAR']['id_template'];
$hybInputBlocks = [
    ['id' => 'kop_01', 'type' => 'kop'],
    ['id' => 'sprin_opssar_no', 'type' => 'rich_paragraph', 'align' => 'center', 'bind' => 'nomor_line', 'runs' => [['text' => 'NOMOR : [Otomatis saat disimpan]']]],
    ['id' => 'sprin_opssar_custom_clause', 'type' => 'rich_paragraph', 'align' => 'justify', 'runs' => [['text' => 'TEST_HYBRID_CLAUSE_PRESERVED_IN_DB', 'bold' => true]]],
    ['id' => 'sprin_opssar_ttd1_spc', 'type' => 'ttd_qr_slot', 'bind' => 'ttd_block', 'surat_dinas_id' => 0, 'token' => '', 'indent_left_cm' => 7.25, 'size_cm' => 2.1, 'align' => 'left'],
];
$hybId = $sdModel->create([
    'id_template' => $opssarId,
    'mode_nomor' => 'manual',
    'nomor_surat' => 'SPRIN-HYB-999/I/SARKDI-2027',
    'tgl_surat' => '2027-01-02',
    'perihal' => 'Uji Mode Hybrid Operasi SAR',
    'ttd_mode' => 'qr_esar',
    'ttd_sub_mode' => 'pangkat',
    'pegawai_items' => [['id_pegawai' => 1, 'keterangan' => 'Danru']],
    'hybrid_blocks_json' => json_encode($hybInputBlocks, JSON_UNESCAPED_UNICODE),
], 1);
try {
    $hSaved = $sdModel->find($hybId);
    $hJson = json_encode($hSaved['blocks'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    $assert(str_contains($hJson, 'TEST_HYBRID_CLAUSE_PRESERVED_IN_DB'), 'Hybrid save preserves user-edited clause verbatim');
    $assert(str_contains($hJson, 'SPRIN-HYB-999/I/SARKDI-2027') && !str_contains($hJson, '[Otomatis saat disimpan]'), 'Hybrid save replaces temporary nomor placeholder');
    $assert(preg_match('/^[a-f0-9]{64}$/', (string) ($hSaved['qr_token'] ?? '')) === 1, 'Hybrid save generates 64-hex qr_token');
    $qrSlotFound = false;
    foreach ($hSaved['blocks'] ?? [] as $hb) {
        if (($hb['type'] ?? '') === 'ttd_qr_slot' && (int) ($hb['surat_dinas_id'] ?? 0) === $hybId && ($hb['token'] ?? '') === ($hSaved['qr_token'] ?? '')) {
            $qrSlotFound = true;
        }
    }
    $assert($qrSlotFound, 'Hybrid save stamps surat_dinas_id and qr_token onto ttd_qr_slot');

    $hResolved = SuratDinasCanvasBuilder::build('surat_dinas', $hybId, $settings, $pdo);
    $hDocx = sys_get_temp_dir() . '/test_hyb_' . bin2hex(random_bytes(4)) . '.docx';
    WordExportService::exportDocx([
        'doc_type' => 'surat_dinas', 'ref_id' => $hybId, 'sub_id' => 0,
        'orientation' => $hResolved['orientation'], 'meta' => $hResolved['meta'],
        'fields' => [], 'overrides' => [], 'styles' => ['global' => [], 'elements' => []],
        'extra' => $hResolved['extra'],
    ], $hDocx);
    $hz = new ZipArchive();
    if ($hz->open($hDocx) === true) {
        $hXml = (string) $hz->getFromName('word/document.xml');
        $assert(str_contains($hXml, 'TEST_HYBRID_CLAUSE_PRESERVED_IN_DB'), 'Hybrid exported .docx contains user-edited clause');
        $assert(str_contains($hXml, 'SPRIN-HYB-999/I/SARKDI-2027'), 'Hybrid exported .docx contains real nomor');
        $hz->close();
    }
    @unlink($hDocx);
} finally {
    $sdModel->delete($hybId);
}

// 11d. Preview administrasi_tpl on sample new bank templates leaks zero raw {{tokens}}
//      and NO bank template produces stray extra_tokens inputs (core TTD/DIPA tokens recognized)
$strayCustom = [];
foreach ($bankRows as $br) {
    $bk = (string) $br['kode_dokumen'];
    $toks = SuratDinasModel::extractCustomTokens($byCode[$bk]['blocks'] ?? []);
    if ($toks !== []) {
        $strayCustom[] = $bk . ':' . implode(',', $toks);
    }
}
$assert($strayCustom === [], 'Zero stray extra_tokens across all 30 bank templates' . ($strayCustom ? ' (' . implode('; ', $strayCustom) . ')' : ''));

foreach (['SK_PENGELOLA', 'SPRIN_OPSSAR', 'SD_UP_KKP', 'SD_TELAT_SPM', 'PNY_REKON_LK'] as $pvKode) {
    $pvId = (int) ($byCode[$pvKode]['id_template'] ?? 0);
    $pvDoc = SuratDinasCanvasBuilder::build('administrasi_tpl', $pvId, $settings, $pdo);
    $pvJson = json_encode($pvDoc['extra']['blocks'] ?? [], JSON_UNESCAPED_UNICODE) ?: '';
    $assert(!str_contains($pvJson, '{{'), "Template preview {$pvKode} leaks zero raw {{tokens}}");
}

// 12. 1:1 Canvas-PDF-DOCX Parity, cantSplit Fix, Exact Line Spacing, Metadata Round-Trip & LibreOffice Vector PDF
require_once SARSIP_ROOT . '/services/doc_template/LibreOfficePdfService.php';
$pdfPerm = PermissionService::classifyRoute('action', 'canvas_export_pdf', ['doc_type' => 'surat_dinas']);
$assert(($pdfPerm['module'] ?? '') === 'arsip' && ($pdfPerm['perm'] ?? '') === 'view', 'canvas_export_pdf surat_dinas classified as arsip:view');

$splitNorm = TemplateBlockNormalizer::sanitizeBlocks([
    [
        'id' => 'tbl_test_p0', 'type' => 'rich_table', 'bordered' => 'none',
        'auto_split_group' => 'tbl_test', 'auto_split_part' => 0,
        'col_widths_pct' => [20, 5, 75],
        'rows' => [
            ['is_header' => false, 'cells' => [
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Untuk']]]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => ':']]]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => '1. Poin satu']]]]],
            ]],
        ],
    ],
    [
        'id' => 'pb_cw_1', 'type' => 'page_break', 'is_lampiran' => false,
        'auto_catchword' => true, 'catchword' => '2. Poin…', 'catchword_manual' => true,
    ],
    [
        'id' => 'tbl_test_p1', 'type' => 'rich_table', 'bordered' => 'none',
        'auto_split_group' => 'tbl_test', 'auto_split_part' => 1,
        'col_widths_pct' => [20, 5, 75],
        'rows' => [
            ['is_header' => false, 'split_row_continuation' => true, 'cells' => [
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => []]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => []]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => '2. Poin dua']]]]],
            ]],
        ],
    ],
    [
        'id' => 'p_kl', 'type' => 'rich_paragraph', 'align' => 'left',
        'keep_next' => true, 'keep_lines' => true, 'runs' => [['text' => 'Keep test']],
    ],
]);
$assert(($splitNorm[0]['auto_split_group'] ?? '') === 'tbl_test' && ($splitNorm[0]['auto_split_part'] ?? -1) === 0, 'Normalizer preserves auto_split_group & auto_split_part');
$assert(!empty($splitNorm[1]['catchword_manual']), 'Normalizer preserves catchword_manual');
$assert(!empty($splitNorm[2]['rows'][0]['split_row_continuation']), 'Normalizer preserves split_row_continuation');
$assert(!empty($splitNorm[3]['keep_next']) && !empty($splitNorm[3]['keep_lines']), 'Normalizer preserves keep_next & keep_lines');

// Verify OOXML exact line spacing, cantSplit omitted on multi-para borderless rows, kept on bordered rows, and keepNext on TTD cluster
$parityBlocks = [
    [
        'id' => 'p_intro', 'type' => 'rich_paragraph', 'align' => 'left', 'line_height' => 1.5,
        'runs' => [['text' => 'Paragraf uji Bookman 12pt spasi 1.5 eksak.']],
    ],
    [
        'id' => 'tbl_borderless_multi', 'type' => 'rich_table', 'bordered' => 'none',
        'col_widths_pct' => [20, 5, 75],
        'rows' => [
            ['is_header' => false, 'cells' => [
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Untuk']]]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => ':']]]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [
                    ['runs' => [['text' => '1. Poin pertama panjang.']], 'list_marker' => '1.'],
                    ['runs' => [['text' => '2. Poin kedua panjang.']], 'list_marker' => '2.'],
                    ['runs' => [['text' => '3. Poin ketiga panjang.']], 'list_marker' => '3.'],
                ]],
            ]],
        ],
    ],
    [
        'id' => 'tbl_bordered', 'type' => 'rich_table', 'bordered' => 'all',
        'col_widths_pct' => [50, 50],
        'rows' => [
            ['is_header' => true, 'cells' => [
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Kol A']]]]],
                ['colspan' => 1, 'rowspan' => 1, 'paragraphs' => [['runs' => [['text' => 'Kol B']]]]],
            ]],
        ],
    ],
    ['id' => 'ttd_tgl', 'type' => 'rich_paragraph', 'align' => 'left', 'bind' => 'ttd_block', 'runs' => [['text' => 'Kendari, 2 Januari 2027']]],
    ['id' => 'ttd_jab', 'type' => 'rich_paragraph', 'align' => 'left', 'bind' => 'ttd_block', 'runs' => [['text' => 'Kepala Kantor,']]],
    ['id' => 'ttd_nama', 'type' => 'rich_paragraph', 'align' => 'left', 'bind' => 'ttd_block', 'runs' => [['text' => 'AMIRUDDIN']]],
    ['id' => 'ttd_nip', 'type' => 'rich_paragraph', 'align' => 'left', 'bind' => 'ttd_block', 'runs' => [['text' => 'NIP. 197707142002121003']]],
];
$pDocx = sys_get_temp_dir() . '/test_parity_' . bin2hex(random_bytes(4)) . '.docx';
WordExportService::exportDocx([
    'doc_type' => 'surat_dinas', 'ref_id' => 0, 'sub_id' => 0, 'orientation' => 'portrait',
    'meta' => ['kode_dokumen' => 'SPRIN_OPSSAR', 'filename' => 'SPRIN_PARITY'], 'fields' => [], 'overrides' => [],
    'styles' => ['global' => [], 'elements' => []],
    'extra' => [
        'blocks' => $parityBlocks,
        'page_style' => ['paper_size' => 'F4', 'orientation' => 'portrait', 'margins_mm' => ['top' => 17.5, 'right' => 25, 'bottom' => 17.5, 'left' => 25], 'font_family' => 'Bookman Old Style', 'font_size_pt' => 12, 'line_height' => 1.5, 'has_explicit_style' => true, 'exact_spacing' => true],
        'use_kop' => true,
    ],
], $pDocx);
$pz = new ZipArchive();
if ($pz->open($pDocx) === true) {
    $pXml = (string) $pz->getFromName('word/document.xml');
    $assert(str_contains($pXml, 'w:line="360"') && str_contains($pXml, 'w:lineRule="exact"'), '.docx emits exact line spacing w:line="360" w:lineRule="exact" for 12pt @ 1.5');
    $assert(!str_contains($pXml, '<w:shd'), '.docx emits zero <w:shd> shading');
    $assert(str_contains($pXml, '<w:keepNext/>') || str_contains($pXml, '<w:keepNext w:val="1"/>'), '.docx emits <w:keepNext/> on TTD cluster');
    $domP = new DOMDocument();
    $domP->loadXML($pXml);
    $xp = new DOMXPath($domP);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $multiRowCantSplit = 0;
    $hdrRowCantSplit = 0;
    foreach ($xp->query('//w:tr') ?: [] as $trNode) {
        $trTxt = $trNode->textContent ?? '';
        $hasCant = $xp->query('.//w:cantSplit', $trNode)->length > 0;
        if (str_contains($trTxt, 'Poin pertama panjang') && $hasCant) {
            $multiRowCantSplit++;
        }
        if (str_contains($trTxt, 'Kol A') && $hasCant) {
            $hdrRowCantSplit++;
        }
    }
    $assert($multiRowCantSplit === 0, 'Multi-paragraph borderless Untuk row omits <w:cantSplit/>');
    $assert($hdrRowCantSplit >= 1, 'Bordered header row retains <w:cantSplit/>');
    $pz->close();
}

// Verify surat_dinas canvas_document.php emits data-pdf-footer="0" and no data-pdf-header
$pvOpsDoc = SuratDinasCanvasBuilder::build('administrasi_tpl', (int) ($byCode['SPRIN_OPSSAR']['id_template'] ?? 0), $settings, $pdo);
$pvOpsDoc['doc_type'] = 'surat_dinas';
ob_start();
$doc = $pvOpsDoc;
$mode = 'preview';
require SARSIP_ROOT . '/views/pengadaan/canvas_document.php';
$opsHtml = (string) ob_get_clean();
$assert(str_contains($opsHtml, 'data-pdf-footer="0"'), 'canvas_document.php sets data-pdf-footer="0" for surat_dinas');
$assert(!str_contains($opsHtml, 'data-pdf-header='), 'canvas_document.php omits data-pdf-header for surat_dinas');
$assert(!str_contains($opsHtml, 'KOP Resmi Otomatis'), 'canvas_document.php leaks zero locked KOP badge');
$assert(WordExportService::resolveLocalLogo($settings) !== '', 'WordExportService::resolveLocalLogo resolves Basarnas logo');
$assert(($pvOpsDoc['meta']['logo_path'] ?? '') !== '', 'SuratDinasCanvasBuilder populates meta.logo_path');

// Verify Laporan views are untouched (no data-pdf-footer="0" injected)
$laporanWithZeroFooter = [];
foreach (glob(SARSIP_ROOT . '/views/*/laporan*.php') ?: [] as $lf) {
    if (str_contains((string) file_get_contents($lf), 'data-pdf-footer="0"')) {
        $laporanWithZeroFooter[] = basename($lf);
    }
}
$assert($laporanWithZeroFooter === [], 'Laporan views retain PDF page numbers (none have data-pdf-footer="0")');

// Verify LibreOffice PDF conversion when soffice is available locally
if (LibreOfficePdfService::isAvailable()) {
    $pPdf = sys_get_temp_dir() . '/test_parity_' . bin2hex(random_bytes(4)) . '.pdf';
    LibreOfficePdfService::convertDocxToPdf($pDocx, $pPdf);
    $assert(is_file($pPdf) && filesize($pPdf) > 5000, 'LibreOfficePdfService produces non-empty PDF');
    $magic = is_file($pPdf) ? (string) file_get_contents($pPdf, false, null, 0, 5) : '';
    $assert($magic === '%PDF-', 'LibreOffice output has valid %PDF- magic header');
    @unlink($pPdf);
}
@unlink($pDocx);

echo "\nSUMMARY: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
