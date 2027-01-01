# Implementation Plan: 13 Official KPP Kendari Surat Dinas Templates, Adaptive Form, Unified Rich-Block Word Editor, Auto Catchwords & 3-Mode TTD

**Spec:** [2027-01-01-surat-dinas-official-templates-and-word-editor-design.md](../specs/2027-01-01-surat-dinas-official-templates-and-word-editor-design.md)

## Tasks
1. **Spec & Plan Docs** — Simpan dokumen desain dan rencana eksekusi.
2. **13 Official Template Seed & Migration `035`** — Buat `database/seeds/administrasi_official_templates_data.php` dan `database/migrations/035_surat_dinas_official_templates_and_rich_canvas.php`, jalankan `php database/migrate.php` dua kali (idempoten).
3. **Core Normalizer, 2D Table OOXML Fix, Catchword Engine, QR & Renderers** — Perbarui `TemplateBlockNormalizer.php`, `TemplateHtmlRenderer.php`, `TemplateWordRenderer.php`, `PengadaanWordBuilder.php`, `views/pengadaan/canvas_document.php`, `QrSignService.php`, `FileViewController.php`, `TtdQrController.php`, `pdf_document_exporter.js`, dan `doc_canvas_editor.{php,js}`.
4. **Dynamic Composer, Model Upgrade & Adaptive Form** — Buat `SuratDinasDocumentComposer.php` dan `assets/js/surat_dinas_form.js`; perbarui `SuratDinasModel.php`, `SuratDinasCanvasBuilder.php`, `SuratDinasController.php`, `views/arsip/surat_dinas_form.php`, `config/routes.php`, dan `PermissionService.php`.
5. **Unified Rich-Block Word Editor & Table Manager** — Buat `assets/js/word_table_manager.js`; perbarui `template_canvas_editor.php`, `template_canvas_editor.js`, `DocCanvasApiController.php`, dan `PengadaanTemplateController.php`.
6. **Build, Test Suite, Live Chrome Verification & Graphify** — Jalankan `npm run build:css`, `php -l`, `test_doc_canvas_engine.php`, `test_surat_dinas_official_suite.php`, uji Chrome end-to-end, dan `graphify update .`.
