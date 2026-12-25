# E-SPPD Keuangan Refinement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to execute this plan task-by-task.

**Goal:** Menerapkan 5 penyesuaian modul Pengelola Keuangan (E-SPPD): hapus generator SPRINT & gunakan pemilih surat gabungan (`documents` + `penomoran_surat`), seluruh dokumen Keuangan A4 Portrait dengan TTD rata kiri, form Breadcrumbs + Tabs + 4-Step Stepper Wizard, template Rincian Biaya sesuai `IMG_4819.heic` dengan multi-rute transportasi, dan SPTJM otomatis saat status `Selesai` (edit bebas hingga `Selesai`).

**Spec:** [2026-12-25-keuangan-esppd-refinement-design.md](file:///Users/irfandydk/antigravity/sarsip/docs/superpowers/specs/2026-12-25-keuangan-esppd-refinement-design.md)

## Global Constraints
- Branch `main` (basis `195dac4`, do NOT push).
- PHP `8.2+` (lokal `8.5.8`), MySQL `db_sarsip`, timezone `Asia/Makassar` (WITA, nol SQL `CURDATE()`).
- Tailwind CSS v3.4.17 lokal (`assets/css/tailwind.css`), nol Bootstrap/CDN, nol `innerHTML`, nol `window.alert`/`confirm`/`prompt`, `SecurityHelper::e()` ketat, PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), CSRF di seluruh POST.
- Tidak menyentuh `views/kepegawaian/doc_cuti.php`, `.DS_Store`, atau `uploads/cuti/CUTI_APV_20261003015619_144.pdf`.
- Tidak memakai CSS `uppercase` pada elemen `[data-field-key]` (kapitalisasi dilakukan di PHP).
- Test data diisolasi pada tahun masa depan (`2097`/`2098`/`2099`) dan dibersihkan di `finally`.

---

### Task R1: Migrasi `006`, DateHelper Singkat, Pemilih Surat Gabungan, Multi-Rute Transport & Auto-SPTJM saat `Selesai`

**Files:**
- Create: `database/migrations/006_refine_keuangan_esppd.php`
- Modify: `helpers/DateHelper.php`, `models/DocumentModel.php`, `models/SptjmModel.php`, `models/SppdModel.php`, `controllers/FileViewController.php`, `controllers/SppdController.php`, `config/routes.php`
- Modify Tests: `tests/test_migrations_and_helpers.php`, `tests/test_sppd_and_sptjm.php`

**Requirements:**
- Migrasi `006` aditif idempoten (`INFORMATION_SCHEMA` check): `sppd_perjalanan` (`id_doc`, `sptjm_penerima`, `sptjm_uraian`, `sptjm_ppn`, `sptjm_pph`, `sptjm_tgl`), `sppd_peserta` (`penginapan_satuan`, `tgl_uang_harian`, `tgl_penginapan`, `transport_rincian_json`).
- `DateHelper`: `formatIndoSingkat()`, `formatRentangTanggalSingkat()`, `formatRentangPenginapanSingkat()`.
- `DocumentModel::listForSppdSelect()` memprioritaskan kategori `Surat Perintah`.
- `FileViewController`: izinkan `keuangan` membuka PDF `documents` yang tertaut pada `sppd_perjalanan.id_doc` (parameter opsional backward-compatible `bool $linkedToSppd = false` pada `authorizeDocument()`).
- `SptjmModel::issueInTransaction(PDO $db, int $idSppd, int $userId, array $overrides = []): array` idempoten & `FOR UPDATE` + `sppd_sptjm_sequences` high-water mark; `generateForSppd()` mendelegasikan ke sana; hapus route `sptjm_generate` & `SppdController::generateSptjm()`.
- `SppdModel`: `saveWithPeserta()` mendukung `id_doc`, `sptjm_*`, `transport_rincian` (validasi & jumlah ulang server ke `biaya_transport`, tolak negatif, nolkan jika `ikut_biaya = 0`), `penginapan_satuan` (`* jumlah_malam` bila `> 0`), `tgl_uang_harian`, `tgl_penginapan`; `is_locked = ($status === 'selesai' || $sptjm !== null)`; otomatis panggil `SptjmModel::issueInTransaction()` dalam transaksi yang sama saat disimpan/diubah ke `status === 'selesai'`.
- `SppdController`: hapus kartu `sppd_spt`, buat kartu `sppd_sptjm` selalu aktif (`requires_sptjm => false`), perbarui `updateSptjm()` (edit bebas `sppd_perjalanan.sptjm_*` saat belum terkunci; `403` untuk `keuangan` saat terkunci).
- TDD: perbarui test, jalankan `php database/migrate.php && php database/migrate.php`, `php tests/test_migrations_and_helpers.php`, `php tests/test_sppd_and_sptjm.php`, commit eksplisit.

---

### Task R2: Form Breadcrumbs + Tabs + 4-Step Stepper Wizard & Pembaruan `sppd_detail.php`

**Files:**
- Modify: `views/keuangan/sppd_form.php`, `views/keuangan/sppd_detail.php`, `assets/css/tailwind.css`
- Modify Tests: `tests/test_sppd_and_sptjm.php` (tambahkan assertion HTML wizard, combined picker, tanpa `dasar_spt`/`tembusan_spt`/`id_pejabat_spt`/`sptjm_generate`, tombol PDF Surat Dasar)

**Requirements:**
- `sppd_form.php`: Breadcrumbs dinamis, Tabs & 4-Step Stepper Wizard (`role="tablist"`, `aria-selected`, `aria-current="step"`, ✓ selesai, validasi per langkah dengan `window.showToast()`, klik tab bebas pada mode edit/langkah terkunjungi).
- Step 1: pemilih surat gabungan searchable (`<optgroup>` Arsip Surat + Penomoran Surat), hapus input `dasar_spt`, `tembusan_spt`, `id_pejabat_spt`.
- Step 3: input `penginapan_satuan`, `tgl_uang_harian`, `tgl_penginapan`, dan sub-baris dinamis **Rincian Transportasi** (`+ Tambah Rute`: `rute`, `tanggal`, `nominal`) dengan DOM `createElement`/`textContent` (nol `innerHTML`).
- Step 4: konfigurasi `sptjm_penerima`, `sptjm_uraian`, `sptjm_ppn`, `sptjm_pph`, `sptjm_tgl` + ringkasan langkah 1–3.
- `sppd_detail.php`: hapus baris `Pejabat SPT` & form *Terbitkan SPTJM Otomatis*; tambah tombol **Lihat PDF Surat Dasar** bila `id_doc` terhubung; tombol **Tetapkan Selesai & Terbitkan Nomor SPTJM** dengan `data-confirm*`; panel edit SPTJM (bebas sebelum `Selesai`, terkunci bagi `keuangan` saat `Selesai`, override `administrator`); tampilkan rincian multi-rute transportasi pada tabel peserta.

---

### Task R3: Hapus `sppd_spt`, Seragamkan A4 Portrait + TTD Rata Kiri & Template `IMG_4819.heic`

**Files:**
- Delete: `views/keuangan/doc_sheets/spt.php`
- Modify: `services/DocumentCanvasService.php`, `services/WordExportService.php`, `controllers/LaporanKeuanganController.php`
- Modify: `views/keuangan/doc_sheets/{spd_kolektif,sppd_mandiri_visum,uang_saku,rincian_biaya,sptjm}.php`, `views/keuangan/cetak_laporan.php`, `assets/css/tailwind.css`
- Modify Tests: `tests/test_esppd_docs_and_laporan.php`, `tests/test_security_audit.php`

**Requirements:**
- Hapus total `sppd_spt` (file partial, konstanta, handler, `.docx` builder, referensi di test).
- Seluruh 5 dokumen Word-Canvas E-SPPD + `cetak_laporan.php` wajib A4 **Portrait** (nol `is-landscape`, nol `data-pdf-orientation="landscape"`, `21.0cm × 29.7cm` di PhpWord, lebar tabel pas Portrait).
- Seluruh blok tanda tangan pada seluruh 5 dokumen E-SPPD (termasuk Visum Page 2 Blok I–V) + `cetak_laporan.php` + 5 builder PhpWord wajib **rata kiri** (`text-left` / `Alignment::JC_LEFT`).
- Single-peserta `rincian_biaya.php` & `WordExportService::buildRincianBiayaDocument()` mengikuti `IMG_4819.heic` verbatim (header teks kiri tanpa logo, `Transportasi` multi-rute, `Uang Harian`, `Penginapan`, `Biaya Lain-lain` bila `> 0`, `Terbilang` latar abu-abu KAPITAL PHP, dual TTD rata kiri, `PERHITUNGAN SPPD RAMPUNG` + `NIHIL`, TTD PPK rata kiri, seluruh field memiliki `<?= $fEdited(...) ?>`).
- `sppd_sptjm` dapat dibuka sebagai pratinjau live sebelum `Selesai` (nomor pratinjau + banner `.no-print`, sinkron dengan `total_biaya` & `sppd_perjalanan.sptjm_*`), dan beralih ke nomor resmi saat `Selesai`.
- Verifikasi: `npm run build:css`, `php -l`, `php tests/run_all.php` (12/12 PASS), nol baris sisa DB.
