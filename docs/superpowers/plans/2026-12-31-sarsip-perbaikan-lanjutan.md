# Sarsip Perbaikan Lanjutan — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan 7 perbaikan sarsip yang disetujui (QR domain, TTE BSrE, old input, surat masuk/visibilitas, kategori & halaman penomoran, pembersihan sequence).

**Architecture:** PHP native MVC + PDO; perubahan terpusat di helper (`UploadHelper`, `AppUrlHelper`, `FlashHelper`), controller/model `Arsip`/`Penomoran`, view terkait, dan migrasi bernomor idempoten.

**Tech Stack:** PHP 8.x, MySQL/MariaDB, PHPUnit-less test runner (`tests/*.php`), Tailwind build.

**Spec:** `docs/superpowers/specs/2026-12-31-sarsip-perbaikan-lanjutan-design.md`

## Global Constraints
- Semua migrasi idempoten (`INFORMATION_SCHEMA`), nomor berikutnya `027_...`.
- Jangan ubah data live; fixture uji tahun sintetis dan bersihkan di `finally`.
- Semua 8 suite regresi wajib 0 failed; `php -l`, `npm run build:css` bila ada class baru, `php database/migrate.php` 2× 0 pending.
- Password/secret tidak boleh dicetak.

## Review Focus
- PDF dengan `/OpenAction` pasif lulus; PDF dengan `/OpenAction` aksi/JS tetap ditolak.
- Dengan `APP_URL=https://app.614816.my.id/sarsip`, QR menghasilkan URL domain, bukan localhost.
- Form gagal upload menyimpan semua field teks/pilihan; file harus dipilih ulang.
- Surat masuk tanpa pilihan visibilitas; backend memaksa public; QR private ditolak, public diterima.
- Sequence Cuti mulai 1 setelah data kosong; sequence yang masih punya data terjaga.

---

### Task 1: UploadHelper — OpenAction pasif
**Files:** Modify `helpers/UploadHelper.php`; test `tests/test_ttd_qr_and_pdf_tools.php`.
- [ ] Tambah helper `pdfHasDangerousOpenAction($rawWithoutStreams): bool`: hanya array destinasi (`[...]` tanpa token aktif) / `null` yang diizinkan; selain itu ditolak.
- [ ] Keluarkan `OpenAction` dari `$activePattern`; panggil helper di luar stream.
- [ ] Test: minimal PDF dengan `/OpenAction [5 0 R /FitH null]` lolos; dengan `/OpenAction << /S /JavaScript /JS (x) >>` gagal; sample BSrE nyata lolos.

### Task 2: Konfigurasi APP_URL (QR domain)
**Files:** `.env.example`, `.env` produksi (deploy); test `tests/test_migrations_and_helpers.php` / `test_ttd_qr_and_pdf_tools.php`.
- [ ] Tambahkan `APP_URL=` contoh di `.env.example`; produksi menyetel `APP_URL=https://app.614816.my.id/sarsip`.
- [ ] Pertahankan prioritas `APP_URL` di `AppUrlHelper`; jangan longgarkan Host-spoofing SEC-05.
- [ ] Test `APP_URL=https://app.614816.my.id/sarsip` → `buildValidationUrl()` menghasilkan URL domain `https://app.614816.my.id/sarsip/index.php?page=validasi_qr&hash=...`.

### Task 3: Old input form arsip
**Files:** Modify `helpers/FlashHelper.php`, `controllers/ArsipController.php`, `views/arsip/input_arsip.php`, `views/arsip/edit.php`.
- [ ] `FlashHelper::setOldInput/oldInput/clearOldInput($scope)` dalam session.
- [ ] `store()` simpan POST non-secret saat gagal (InvalidArgumentException/Throwable); sukses clear; `createForm()` kirim `oldInput`; `update()`/`editForm()` juga.
- [ ] View bind value/checked/selected dari `$oldInput` untuk semua field; file input catatan pilih ulang; mode tetap.

### Task 4: Surat masuk & visibilitas private/public
**Files:** Modify `controllers/ArsipController.php`, `views/arsip/input_arsip.php`, `views/arsip/edit.php`, `controllers/FileViewController.php`, `controllers/TtdQrController.php`, `services/QrSignService.php`.
- [ ] Mode masuk: sembunyikan field visibility via JS/PHP; backend force `public` (create/update kategori Surat Masuk).
- [ ] `FileViewController::authorizeDocument` qrHash mensyaratkan `visibility === 'public'` (dan non-rahasia).
- [ ] `QrSignService::findValidationData` sertakan `d.visibility`; `TtdQrController::validasi` tolak private (404/tidak valid) dan kosongkan preview/download.
- [ ] Test: dokumen public lolos validasi QR/file_view hash; private ditolak.

### Task 5: Kategori & halaman penomoran
**Files:** Create `database/migrations/027_penomoran_kategori_grup_dan_cleanup.php`; Modify `models/JenisNaskahModel.php`, `controllers/PenomoranController.php`, `views/arsip/penomoran.php`, `views/components/sidebar.php`, `config/routes.php`, `views/pengadaan/dashboard.php`.
- [ ] Migrasi: kolom `grup`; rename SK → Surat Keputusan (juga sequences/surat); tambah 3 jenis arsip baru; set grup 9 arsip + 10 pengadaan; nonaktifkan Undangan/Surat Edaran/Surat Masuk; cleanup sequences.
- [ ] Controller index/pengadaan dengan filter grup; generate/delete scope-aware; route `pengadaan_penomoran`; sidebar item; link dashboard.
- [ ] Tests: halaman arsip hanya 9 kategori, halaman pengadaan hanya 10, route & generate guard.

### Task 6: Verifikasi & dokumentasi
- [ ] Lint, build CSS bila perlu, migrate 2×, 8 suite + test_ttd_qr_and_pdf_tools + test_arsip_retention_laporan + test_numbering_perka_bnpp + test_auth_rbac_csrf_fileview 0 failed.
- [ ] Runtime: assertPdfStructure sample BSrE; QR URL domain; sequence cleanup test; data uji bersih; graphify update; commit.
