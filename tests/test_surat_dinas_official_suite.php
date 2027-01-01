<?php
declare(strict_types=1);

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

echo "\nSUMMARY: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
