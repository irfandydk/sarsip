# Upgrade Modul Keuangan SARSIP Implementation Plan

**Spec:** `docs/superpowers/specs/2026-12-27-keuangan-apbn-arsip-sppd-design.md`

## Langkah Implementasi
- [x] **Step 1:** Simpan spesifikasi desain & rencana implementasi.
- [x] **Step 2:** Konstanta (`config/app.php`), migrasi `011_add_mekanisme_and_sppd_arsip.php`, `models/SppdArsipModel.php`, `FileViewController` (`scope=sppd`), dan `PdfToolService::mergeDocuments()`.
- [x] **Step 3:** Integrasi `mekanisme_pembayaran` pada `SppdModel`, `SppdController`, `sppd_form.php`, `sppd_list.php`, `sppd_detail.php`, `LaporanKeuanganController`, `laporan.php`, dan `cetak_laporan.php`.
- [x] **Step 4:** Bangun `SppdArsipController`, routes, sidebar menu, `views/keuangan/sppd_arsip.php`, dan `assets/js/sppd_arsip.js` (upload, edit meta, drag-and-drop `Sortable.js` + up/down, preview `<dialog>`, merge PDF SP2D-first).
- [x] **Step 5:** Upgrade `KeuanganDashboardController`, `assets/css/tailwind.src.css`, `views/keuangan/dashboard.php`, dan `assets/js/keuangan_dashboard.js` (3 tab, Chart.js Kurva-S/Waterfall/Mekanisme, DIPA Tree Table + Slide-Over Drawer, Simulator, Ctrl+K Command Palette) + `npm run build:css`.
- [x] **Step 6:** Update `tests/test_security_audit.php`, tambah `tests/test_keuangan_apbn_arsip_sppd.php` & daftarkan di `tests/run_all.php`, jalankan `php -l` + `php tests/run_all.php` + verifikasi visual Chrome DevTools.
