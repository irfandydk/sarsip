# Shared Word-Canvas Template Engine v2 & High-Fidelity DOCX Importer

**Date:** 2027-01-01
**Status:** Approved (Pendekatan A)

## 1. Intent & Goals
1. **Direct WYSIWYG Word-Canvas Template Editing:** Replace the legacy field-by-field block form in `views/pengadaan/template_edit.php` with a shared A4/F4 Word-Canvas editor where clauses (including SSUK, SSKK, SPK, Perjanjian, and imported `.docx` templates) are edited directly on the paper sheet.
2. **Deterministic High-Fidelity `.docx` Import (No KOP):** Parse OOXML (`word/document.xml`, `word/styles.xml`, `word/numbering.xml`, `word/theme/theme1.xml`, and `w:sectPr`) with exact font family, font size, 4-side margins, paper size/orientation, alignment, line spacing, paragraph spacing before/after, indentation, numbering, inline formatting, and complex tables (`colspan`/`rowspan`, borders, multi-paragraph cells) — **zero double-spacing and zero duplicate-paragraph bugs**.
3. **Optional Gemini AI Token Suggester:** When an Administrator configures a Gemini API key in Pengaturan (encrypted at rest) or `.env`, offer an optional **"Deteksi Variabel AI"** button using `gemini-helium` via the Interactions REST API (`store: false`, structured JSON schema) to propose verbatim static-text → `{{token}}` replacements for operator checkbox approval without ever altering OOXML layout or typography.
4. **Shared Foundation for Future Bank Template Dokumen Administrasi:** House the core engine under `services/doc_template/` with pluggable `TemplateTokenProviderInterface` so Administrasi letters (SPRIN, SK, Surat Tugas, Undangan, Nota Dinas, Berita Acara, etc. with single and multi-pegawai `repeater_table` blocks) can reuse the exact same editor, importer, and renderers without rewriting code.

## 2. Non-Goals & Anti-Goals
- Do not break any of the 46 existing factory Pengadaan templates or dynamic contract calculations (HPS, BAKN, BAST, LPP, Kuitansi, SSUK, SSKK).
- Zero table cell background color fills (`w:shd` / CSS backgrounds) on document tables.
- Keep official pure-HTML/Word Basarnas KOP (`views/components/kop_surat.php` / `WordExportService::addKopInstansi()`).
- Zero mandatory dependency on internet or AI — the entire system works 100% offline.
- Do not migrate `pengadaan_template` into a cross-module table yet (keep existing schema intact and add `page_style_json` + `default_page_style_json`).

## 3. Data Schema (Migration `032`)
- `pengadaan_template`:
  - `page_style_json LONGTEXT NULL` — explicit paper/margin/font/spacing metadata (`paper_size`, `orientation`, `margins_mm`, `font_family`, `font_size_pt`, `line_height`, `exact_spacing`).
  - `default_page_style_json LONGTEXT NULL` — baseline snapshot for `Reset Standar`.
- `app_settings`:
  - `gemini_api_key TEXT NULL` — AES-256-GCM encrypted (`enc:v1:...`), never returned in plaintext to browsers.
  - `gemini_model VARCHAR(60) NOT NULL DEFAULT 'gemini-helium'`.

## 4. Shared Engine Layout (`services/doc_template/`)
- `SecretBox.php` — AES-256-GCM encryption/decryption & masked key hint.
- `TemplatePageStyle.php` — page geometry (`A4` 210×297 mm, `F4` 215×330 mm), margins (5–60 mm), font, size (7–24 pt), line height (0.8–3.0), `exact_spacing`, CSS inline style & PDF data attribute helpers.
- `TemplateBlockNormalizer.php` — validation/normalization for v2 blocks (`rich_paragraph`, `rich_table`, `repeater_table`), inline `runs[]`, exact spacing/indentation, and adjacent run merging.
- `TemplateTokenProviderInterface.php` — contract for module token groups, descriptions, allowed whitelist, repeater sources, and live preview sample tokens.
- `PengadaanTokenProvider.php` — active provider wrapping Pengadaan tokens, repeaters, and `PengadaanCanvasBuilder::buildSampleTokensForTemplate()`.
- `AdministrasiTokenContract.php` — ready blueprint for Bank Template Dokumen Administrasi (`nomor_surat`, `tanggal_surat`, `kode_klasifikasi`, `perihal`, `pimpinan`, `pegawai_utama.*`, plus repeaters `pegawai_list`, `dasar_list`, `tembusan_list`).
- `DocxOoxmlImporter.php` — deterministic ZipArchive + DOMXPath OOXML importer with strict archive limits (`LIBXML_NONET | LIBXML_NOCDATA`), theme font resolution, `basedOn` style cascade (honoring explicit `0`/`false`), `numbering.xml` multi-level marker resolution, `contextualSpacing` handling, empty-paragraph vertical spacer folding, run merging, soft line breaks vs page breaks, and rich table span/border/multi-paragraph extraction.
- `TemplateHtmlRenderer.php` — exact HTML/Canvas rendering for `rich_paragraph`, `rich_table`, and `repeater_table` (zero table fills, zero legacy `3pt` margin stacking when `exact_spacing` is active).
- `TemplateWordRenderer.php` — exact PhpWord rendering mirroring `TemplateHtmlRenderer` (integer twips, half-point font sizes, zero `w:shd`, explicit margins/paper size, multi-paragraph cells).
- `GeminiTokenSuggester.php` — optional May-2026 Interactions REST API client (`gemini-helium`, `store: false`, JSON schema `response_format`) with strict server-side post-validation against block paths, verbatim substrings, and provider token whitelist.

## 5. Anti-Double-Spacing Rules
1. Never treat OOXML `0` (`w:before="0"`, `w:after="0"`, `w:left="0"`) or `<w:b w:val="0"/>` as missing/falsy.
2. When `exact_spacing: true`, renderers apply exact `space_before_pt` / `space_after_pt` without adding hardcoded `margin: 3pt 0` or `spaceAfter: 45`.
3. Collapse consecutive empty `<w:p/>` paragraphs into bounded vertical spacing on adjacent content blocks instead of emitting blank paragraph elements; trim leading/trailing empty paragraphs in body and table cells.
4. Keep `<w:br/>` and `<w:cr/>` as soft line breaks inside the same paragraph (`\n` / `addTextBreak(1)`) and emit `page_break` blocks only on `<w:br w:type="page"/>` or `w:pageBreakBefore`.
5. Ignore `<w:del>`, `<w:instrText>`, `<w:fldData>`, and `word/header*.xml` / `word/footer*.xml`.

## 6. Security Boundaries
- CSRF & RBAC (`['administrator', 'pengadaan']`) enforced on all template edit, import, and AI suggest endpoints.
- Anti zip-bomb limits on `.docx` upload (≤ 5 MB archive, ≤ 10 MB `document.xml`, ≤ 5 MB auxiliary XML parts, ≤ 2,500 blocks, ≤ 250 tables).
- `LIBXML_NONET | LIBXML_NOCDATA` on all XML parsing.
- Gemini API key encrypted via `SecretBox` (AES-256-GCM), masked in UI, omitted from JS bootstrap JSON, and never overwritten when unrelated Pengaturan fields are saved.
- `store: false` on Gemini Interactions API requests so agency documents are not retained externally.
