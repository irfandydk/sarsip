<?php
declare(strict_types=1);

$tpl = is_array($template ?? null) ? $template : [];
$idTpl = (int) ($tpl['id_template'] ?? 0);

$tceConfig = [
    'template_id' => $idTpl,
    'kode_dokumen' => (string) ($tpl['kode_dokumen'] ?? ''),
    'nama_dokumen' => (string) ($tpl['nama_dokumen'] ?? ''),
    'kategori_label' => (string) ($kategoriLabel ?? $tpl['kategori'] ?? ''),
    'fase' => (string) ($tpl['fase'] ?? 'Persiapan'),
    'urutan' => (string) ($tpl['urutan'] ?? '99'),
    'is_numbered' => !empty($tpl['is_numbered']),
    'use_kop' => !empty($tpl['use_kop']),
    'is_custom' => !empty($tpl['is_custom']),
    'is_customized' => !empty($isCustomized),
    'back_url' => (string) ($backUrl ?? AppUrlHelper::url('?page=pengadaan_template')),
    'save_url' => AppUrlHelper::url('?action=pengadaan_template_update'),
    'reset_url' => AppUrlHelper::url('?action=pengadaan_template_reset'),
    'meta_url' => AppUrlHelper::url('?action=pengadaan_template_meta'),
    'export_json_url' => AppUrlHelper::url('?action=pengadaan_template_export&id=' . $idTpl),
    'preview_url' => (string) ($previewUrl ?? AppUrlHelper::url('?page=doc_canvas&doc_type=pengadaan_tpl&ref_id=' . $idTpl . '&preview=1')),
    'ai_suggest_url' => (string) ($aiSuggestUrl ?? AppUrlHelper::url('?api=pengadaan_template_ai_suggest')),
    'ai_configured' => !empty($aiConfigured),
    'fase_options' => is_array($faseOptions ?? null) ? $faseOptions : [],
    'blocks' => is_array($tpl['blocks'] ?? null) ? $tpl['blocks'] : [],
    'page_style' => is_array($pageStyle ?? null) ? $pageStyle : [],
    'token_groups' => is_array($tokenGroups ?? null) ? $tokenGroups : [],
    'sample_tokens' => is_array($sampleTokens ?? null) ? $sampleTokens : [],
    'repeater_sources' => is_array($repeaterSources ?? null) ? $repeaterSources : [],
    'kop_html' => (string) ($kopHtml ?? ''),
];

require SARSIP_ROOT . '/views/components/template_canvas_editor.php';
