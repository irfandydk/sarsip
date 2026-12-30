# Integrasi Modul Pengadaan Barang dan Jasa ke E-SAR — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyatukan aplikasi Pengadaan Barang dan Jasa (`/Users/irfandydk/antigravity/pengadaan`, DB `myia5938_db_pengadaan`) ke dalam E-SAR (`sarsip`, DB `db_sarsip`) di atas satu pondasi penomoran Perka BNPP, klasifikasi PK.3/2018, master `Pejabat Satker`, dan mesin dokumen **Word-Canvas (SMEAC)** berbasis blok tunggal untuk 20 jenis dokumen (+24 varian = 44 template).

**Architecture:** Satu skema blok terstruktur (`pengadaan_template.blocks_json`) menjadi sumber kebenaran tunggal yang dirender oleh 1 renderer Word-Canvas HTML (`views/pengadaan/canvas_document.php`) dan 1 exporter PhpWord `.docx` (`services/word/PengadaanWordBuilder.php`), sehingga bebas dependensi LibreOffice dan bebas selisih tampilan Canvas ↔ Word. Penomoran pengadaan (Cara A) mengalokasikan nomor langsung ke `penomoran_surat` E-SAR melalui `PenomoranModel::generateWithPdo()`, sedangkan seluruh entitas pengadaan berada di 9 tabel berawalan `pengadaan_*` dengan role baru `pengadaan`.

**Tech Stack:** PHP 8.x Native MVC (`declare(strict_types=1)`), MySQL InnoDB (`utf8mb4_unicode_ci`), Tailwind CSS 3.4 offline (`npm run build:css`), `phpoffice/phpword ^1.4`, `setasign/fpdf ^1.8`, `setasign/fpdi ^2.6`, GD, DataTablePro, `modal_picker.js`, SweetAlert + toast kanan atas.

**Spec:** [docs/superpowers/specs/2026-12-29-pengadaan-integration-design.md](file:///Users/irfandydk/antigravity/sarsip/docs/superpowers/specs/2026-12-29-pengadaan-integration-design.md)

## Global Constraints

- PHP Native MVC dengan `declare(strict_types=1)` dan PDO *prepared statements* di seluruh model/controller/service.
- Seluruh tabel baru `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`, seluruh FK ke PK inti (`users.id_user`, `pegawai.id_pegawai`, `pejabat.id_pejabat`, `penomoran_surat.id_penomoran`) bertipe **signed `INT`** (bukan `UNSIGNED`), dan bebas trigger/stored procedure/event.
- Tanpa dependensi Composer atau binary sistem baru (tanpa LibreOffice/`soffice`, tanpa unggah `.docx` ber-`${variabel}`, tanpa `kamus_variabel`).
- UI memakai Tailwind CSS offline (`npm run build:css`), DataTablePro dengan *zebra row striping*, `modal_picker.js` untuk `<select>` >10 opsi, SweetAlert + toast kanan atas (nol `alert()`/`confirm()`/`prompt()`).
- Dokumen memakai **KOP Surat Resmi murni E-SAR** (`views/components/kop_surat.php` & `WordExportService::addKopInstansi()`), **tanpa warna *fill* sel tabel** (`#ffffff`, garis tegas), orientasi A4 Portrait.
- Seed 44 template bersifat *self-contained* di `database/seeds/pengadaan_templates_data.php` — kode *runtime* tidak pernah membaca `/Users/irfandydk/antigravity/pengadaan`.
- Zona waktu `Asia/Makassar` (WITA), nominal rupiah bulat tanpa sen (pemisah `.`), semua berkas diunggah lewat `UploadHelper::store()` dan disajikan lewat `FileViewController` (autentikasi + RBAC).
- **Wajib Audit Keamanan E-SAR:** Setiap rute `api` (termasuk `GET`) dan setiap rute `POST` wajib mendeklarasikan `'csrf' => true` dan array `'roles'` non-kosong di `config/routes.php`.
- **Jangan** menjalankan `git commit` atau `git push` tanpa instruksi eksplisit pengguna (perhatikan setiap task mengakhiri langkah dengan verifikasi, bukan commit).
- **Jangan** memodifikasi/menghapus repo sumber `/Users/irfandydk/antigravity/pengadaan` maupun DB `myia5938_db_pengadaan`, dan lindungi seluruh data live `db_sarsip`.

## Review Focus

1. **Karakter Unicode tak terlihat / *bidi mark*** (seperti `U+202C`/`U+202D` pada NPWP `CV. Mitra Persada` di `myia5938_db_pengadaan`) wajib dibersihkan saat migrasi, simpan penyedia/kontrak, XML Word, dan ekspor Excel *(diuji di Task 2 & Task 5)*.
2. **Inline `**bold**` pada Word-Canvas `plaintext-only`**: `PengadaanTextRuns::split()` memecah teks campuran tebal/normal menjadi run inline terpisah (`{blockId}.r0`, `{blockId}.r1`, ...) agar tidak tampil tanda `**` mentah dan *bold* tidak hilang saat disimpan ulang atau diekspor `.docx`/ZIP *(diuji di Task 4)*.
3. **Kontrak 0-item vs 1-kategori vs multi-kategori**: kalkulasi DPP, PPN 12% (`11/12 * DPP * 12%`), PPh 22/23, HPS non-flat, Penawaran, dan BAKN tidak boleh menghasilkan division-by-zero atau tabel kosong pada SPK/HPS/BAKN/BAST/KWT *(diuji di Task 3 & Task 4)*.
4. **Transaksi atomik multi-dokumen**: `autoProvisionAll()` dan `provisionTerminStage()` wajib memakai `PenomoranModel::generateWithPdo()` agar tidak memicu *nested transaction* PDO dan melakukan rollback bersih saat salah satu langkah gagal *(diuji di Task 3)*.
5. **Penguncian & pembersihan saat edit/hapus kontrak**: unggah PDF sah naskah utama mengunci `nomor_kontrak`/`tanggal_kontrak`/`bentuk_kontrak`; perubahan kategori/metode/bentuk/termin memindahkan dokumen yatim ke `pengadaan_dokumen_riwayat` (`peristiwa='pembersihan'`) + menghapus draf Canvas terkait; *date resync* melewati dokumen ber-PDF sah dan menjaga lebar digit nomor migrasi (`-02` vs `-002`); `softDelete` dan `purge` membiarkan `penomoran_surat` berstatus `'sudah'` *(diuji di Task 3 & Task 6)*.

---

## File Structure

### Baru (Create)
- **Migrations & Seed:** `database/migrations/019_create_pengadaan_tables.php`, `database/migrations/020_seed_pengadaan_defaults_and_migrate_data.php`, `database/seeds/pengadaan_templates_data.php`
- **Helper:** `helpers/PengadaanTextRuns.php`
- **Models:** `models/PengadaanTemplateModel.php`, `models/PengadaanRekananModel.php`, `models/PengadaanKontrakModel.php`, `models/PengadaanDokumenModel.php`, `models/PengadaanDokumentasiModel.php`
- **Services & Builders:** `services/PengadaanCalculationService.php`, `services/PengadaanKategoriService.php`, `services/PengadaanPenomoranService.php`, `services/PengadaanPanduanService.php`, `services/PengadaanZipService.php`, `services/canvas/PengadaanCanvasBuilder.php`, `services/word/PengadaanWordBuilder.php`
- **Controllers:** `controllers/PengadaanDashboardController.php`, `controllers/PengadaanKontrakController.php`, `controllers/PengadaanArsipController.php`, `controllers/PengadaanDokumentasiController.php`, `controllers/PengadaanPenyediaController.php`, `controllers/PengadaanReferensiController.php`, `controllers/PengadaanTemplateController.php`, `controllers/LaporanPengadaanController.php`
- **Views:** `views/pengadaan/canvas_document.php`, `views/pengadaan/dashboard.php`, `views/pengadaan/kontrak_list.php`, `views/pengadaan/kontrak_form.php`, `views/pengadaan/kontrak_detail.php`, `views/pengadaan/kontrak_dibatalkan.php`, `views/pengadaan/penyedia_list.php`, `views/pengadaan/penyedia_detail.php`, `views/pengadaan/kelengkapan.php`, `views/pengadaan/template_list.php`, `views/pengadaan/template_edit.php`, `views/pengadaan/laporan.php`, `views/pengadaan/laporan_cetak.php`
- **Assets:** `assets/js/pengadaan_kontrak_form.js`, `assets/js/pengadaan_excel_paste.js`, `assets/js/pengadaan_detail.js`, `assets/js/pengadaan_foto.js`
- **Tests:** `tests/test_pengadaan_integration.php`

### Diubah (Modify)
- `config/app.php`, `config/routes.php`
- `assets/css/tailwind.src.css` (+ rebuild `assets/css/tailwind.css`)
- `helpers/DocStyleHelper.php`
- `models/UserModel.php`, `models/PejabatModel.php`, `models/PenomoranModel.php`
- `services/DocumentCanvasService.php`, `services/WordExportService.php`
- `controllers/AuthController.php`, `controllers/DashboardController.php`, `controllers/PejabatController.php`, `controllers/PenomoranController.php`, `controllers/DocCanvasApiController.php`, `controllers/FileViewController.php`
- `views/components/sidebar.php`, `views/admin/users.php`, `views/admin/pejabat.php`, `views/arsip/penomoran.php`, `views/arsip/input_arsip.php`, `views/arsip/edit.php`, `views/arsip/tanda_tangan.php`, `views/arsip/form_ttd.php`, `views/dashboard/index.php`
- `tests/test_migrations_and_helpers.php`, `tests/test_pejabat_layout_and_user_mgmt.php`, `tests/test_admin_master_and_backup.php`, `tests/test_numbering_perka_bnpp.php`, `tests/test_security_audit.php`

---

### Task 1: Role `pengadaan`, Migration `019`, Pejabat Satker Rename & Auth/Theme/Sidebar Foundation

**Files:**
- Create: `database/migrations/019_create_pengadaan_tables.php`, `tests/test_pengadaan_integration.php`
- Modify: `config/app.php`, `config/routes.php` (L94, L121, L293, L880, L1142, L1149), `assets/css/tailwind.src.css` (rebuild `assets/css/tailwind.css`), `models/UserModel.php` (L78), `models/PejabatModel.php`, `controllers/AuthController.php` (L11–14), `controllers/DashboardController.php` (L12–25), `controllers/PejabatController.php`, `views/admin/users.php` (L4–9), `views/admin/pejabat.php`, `views/arsip/penomoran.php` (L139), `views/arsip/input_arsip.php`, `views/arsip/edit.php`, `views/arsip/tanda_tangan.php`, `views/arsip/form_ttd.php`, `views/dashboard/index.php` (L54, L247), `views/components/sidebar.php`
- Test: `tests/test_migrations_and_helpers.php` (L103), `tests/test_pejabat_layout_and_user_mgmt.php` (L452–464, L510–511), `tests/test_admin_master_and_backup.php` (L185, L193, L232), `tests/test_numbering_perka_bnpp.php` (L347), `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `database/migrate.php` convention (`return static function (PDO $pdo): void`).
- Produces:
  - `ROLES` includes `'pengadaan'`; `ROLE_LABELS['pengadaan'] = 'Pengadaan Barang & Jasa'`.
  - 9 DB tables: `pengadaan_rekanan`, `pengadaan_rekanan_dokumen`, `pengadaan_kontrak`, `pengadaan_kontrak_item`, `pengadaan_kontrak_termin`, `pengadaan_dokumen`, `pengadaan_dokumen_riwayat`, `pengadaan_dokumentasi`, `pengadaan_template` (exact columns/enums/FKs/indexes per Spec §5.3).
  - `PejabatModel::JABATAN_KEUANGAN_OPTIONS` appends `'Pejabat Pengadaan'`.
  - `PejabatModel::findPpkCandidates(int $includePejabatId = 0): array`
  - `PejabatModel::findActiveByPeran(string $peran): ?array`
  - `PejabatModel::isReferenced(int $id): bool` checks `pengadaan_kontrak.id_ppk` (guarded `try/catch` SQLState `42S02`/`42S22`).
  - `PejabatController::index()` accepts `['administrator', 'admin', 'pengadaan']` and passes `bool $canManage` to `views/admin/pejabat.php` (read-only UI for `pengadaan`; header `'Jabatan Pengelola Keuangan'` kept so existing test assertion stays valid).
  - Sidebar group `key='pengadaan'`, `tone='pengadaan'`, `title='Pengadaan Barang & Jasa'`, 5 items (`pengadaan_dashboard`, `pengadaan_kontrak`, `pengadaan_penyedia`, `pengadaan_kelengkapan`, `pengadaan_template`), `laporan_pengadaan` under `laporan`, `data_pejabat` renamed `'Pejabat Satker'`, `penomoran_surat` includes `'pengadaan'`.

- [ ] **Step 1: Update role-count assertions in existing tests & add Task 1 checks to `tests/test_pengadaan_integration.php`**
  - `tests/test_migrations_and_helpers.php` L103: expect `"enum('administrator','admin','kepegawaian','keuangan','pengadaan')"`.
  - `tests/test_pejabat_layout_and_user_mgmt.php` L452–464: include `'Pengadaan Barang &amp; Jasa'` and `'pengadaan'` tone, expect `7` `<details class="sidebar-group"` and `7` summaries.
  - `tests/test_admin_master_and_backup.php` L185, L193, L232: add `'pengadaan'` to denied lists for `data_user`/`pengaturan`/`backup_restore` (note `data_pejabat` is now read-only HTTP 200 for `pengadaan`, 403 on POST mutations) and to `$goodRole`.
  - `tests/test_numbering_perka_bnpp.php` L347: assert `pengadaan` gets HTTP 200 read-only on `penomoran_surat` and HTTP 403 on POST `penomoran_generate`/`penomoran_delete`.
  - `tests/test_pengadaan_integration.php`: assert all 9 `pengadaan_*` tables exist with `utf8mb4_unicode_ci` and signed `INT` FKs; `PejabatModel::JABATAN_KEUANGAN_OPTIONS` contains `'Pejabat Pengadaan'`; `findPpkCandidates()` returns active PPK/KPA rows; `sidebar.php` renders 5 items under `pengadaan` and label `'Pejabat Satker'`.

- [ ] **Step 2: Run new test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`pengadaan_rekanan` table missing / `'pengadaan'` not in `ROLES`).

- [ ] **Step 3: Create `database/migrations/019_create_pengadaan_tables.php`**
  - Idempotently alter `users.role` ENUM to 5 roles (check `INFORMATION_SCHEMA.COLUMNS.COLUMN_TYPE` first).
  - Create all 9 `pengadaan_*` tables matching Spec §5.3 verbatim, using `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` and signed `INT` FK columns.

- [ ] **Step 4: Apply role, Pejabat Satker rename, theme, sidebar, and route-list updates**
  - `config/app.php`, `models/UserModel.php` L78 (`ORDER BY FIELD(role, 'administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan')`), `views/admin/users.php` L4–9 (forest green badge for `'pengadaan'`).
  - `models/PejabatModel.php`: add `'Pejabat Pengadaan'`, `findPpkCandidates()`, `findActiveByPeran()`, extend `isReferenced()`, update duplicate error text at L92 to `'Pejabat Satker'`.
  - `controllers/PejabatController.php`: allow read-only `'pengadaan'` on `index()`, pass `$canManage`, rename `pageTitle`/`pageHeading`/`breadcrumb` to `'Pejabat Satker'`, update delete denial message at L90 to mention *paket kontrak pengadaan*.
  - `views/admin/pejabat.php`, `views/dashboard/index.php` (L54, L247), `views/arsip/input_arsip.php` (L456), `views/arsip/edit.php`, `views/arsip/tanda_tangan.php`, `views/arsip/form_ttd.php`: rename `'Pejabat TTD'`/`'Master Pejabat TTD'` to `'Pejabat Satker'` (keep `'Pejabat Penandatangan Surat Perintah Membayar'` untouched and keep `'Pejabat Penandatangan QR'` context clear); hide Add/Edit/Delete buttons in `pejabat.php` when `!$canManage`.
  - `views/arsip/penomoran.php` L139: replace hardcoded `"Mode Lihat Saja (Keuangan)"` with dynamic role label (`ROLE_LABELS[AuthHelper::role()] ?? 'Lihat Saja'`).
  - `controllers/AuthController.php` L11–14: `'pengadaan'` → `?page=pengadaan_dashboard`.
  - `controllers/DashboardController.php` L12–18: delegate `'pengadaan'` to `PengadaanDashboardController::index()` (create minimal guard if not yet created in Task 8, or `class_exists`/fallback message until Task 8); add `$showPengadaan` flag.
  - `assets/css/tailwind.src.css`: add light/dark `:root[data-role="pengadaan"]` (`#15803d` / `#166534`, dark `#4ade80`) and `.sidebar-group[data-tone="pengadaan"]` (`#3d7253`, dark `#86efac`) per Spec §5.1, then run `npm run build:css`.
  - `views/components/sidebar.php`: add `pengadaan` group (5 items), `laporan_pengadaan` under `laporan`, `'Pejabat Satker'` + `'pengadaan'` on `data_pejabat` & `penomoran_surat`, omit `'pengadaan'` from `home` (`dashboard`), map child routes & `doc_canvas` (`pengadaan_tpl` → `pengadaan_template`, other `pengadaan_*` → `pengadaan_kontrak`), map `$activePage === 'dashboard'` to `pengadaan_dashboard` when `$navRole === 'pengadaan'`.
  - `config/routes.php`: add `'pengadaan'` to `data_pejabat` (L94), `penomoran_surat` (L121), `doc_canvas` (L293), `canvas_export_docx` (L880), `canvas_save` (L1142), `canvas_reset` (L1149).

- [ ] **Step 5: Run migration twice and verify tests**
  - Run: `php database/migrate.php && php database/migrate.php && php -l database/migrations/019_create_pengadaan_tables.php config/app.php config/routes.php models/UserModel.php models/PejabatModel.php controllers/AuthController.php controllers/DashboardController.php controllers/PejabatController.php && php tests/test_migrations_and_helpers.php && php tests/test_pejabat_layout_and_user_mgmt.php && php tests/test_admin_master_and_backup.php && php tests/test_numbering_perka_bnpp.php && php tests/test_pengadaan_integration.php`
  - Expected: Second migrate prints `0 migrations pending`; all listed test scripts PASS.

---

### Task 2: `PengadaanTextRuns`, Self-Contained 44-Template Seed & Migration `020`

**Files:**
- Create: `helpers/PengadaanTextRuns.php`, `database/seeds/pengadaan_templates_data.php`, `database/migrations/020_seed_pengadaan_defaults_and_migrate_data.php`
- Modify: `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `pengadaan_*` tables (Task 1), `users`, `pegawai`, `pejabat`, `master_jenis_naskah`, `penomoran_surat`, and read-only one-time extraction from `/Users/irfandydk/antigravity/pengadaan`.
- Produces:
  - `PengadaanTextRuns::split(string $text): array` — returns `list<array{text: string, bold: bool}>` splitting `**...**` cleanly without leaving raw `**` delimiters.
  - `PengadaanTextRuns::stripInvisible(string $text): string` — strips zero-width & bidi marks (`\u{200B}-\u{200F}`, `\u{202A}-\u{202E}`, `\u{2060}-\u{206F}`, `\u{FEFF}`).
  - `database/seeds/pengadaan_templates_data.php` — returns `list<array{kode_dokumen:string, kategori:string, nama_dokumen:string, fase:string, urutan:float, is_numbered:int, orientation:string, use_kop:int, blocks:array}>` containing all 44 templates (Spec §5.5 matrix: `KAK`×4, `HPS`×1, `UPL`×1, `SPES`×2, `BAKN`×1, `BAHPL`×1, `SPPBJ`×1, `SPK`×4, `PERJ`×4, `KWT`×2, `SSUK`×4, `SSKK`×4, `SPMK`×1, `BAPLK`×1, `BARP`×2, `BAPP`×4, `BAST`×3, `LPP`×2, `BAP`×1, `BASTA`×1) using the 19 allowlisted block types (`kop`, `judul`, `kepala_surat`, `tujuan`, `subjudul`, `pasal`, `paragraf`, `kv_table`, `info_box_table`, `daftar`, `ketentuan_tab`, `data_table`, `ssuk_clauses`, `sskk_table`, `kuitansi_header`, `foto_grid`, `tanda_tangan`, `tembusan`, `page_break`) and `{{token}}` syntax (zero `${var}` remaining).
  - Live data seeded/migrated: user `pengadaan`/`Kendari2026` (bcrypt), `USMAN S.Sos., M.M.` (`198010102006041002`) as `'Pejabat Pengadaan'`, 10 `master_jenis_naskah` rows (`BA`, `SPES`, `SPPBJ`, `SPK`, `PERJ`, `SPMK`, `BAPP`, `BAST`, `KWT`, `BAP`), 44 `pengadaan_template` rows, 3 `pengadaan_rekanan`, 1 `pengadaan_rekanan_dokumen` (`file_path=NULL` when source PDF missing), 1 active `pengadaan_kontrak` (`SPK-02/PL.04.03/XI/SARKDI-2026`), 16 `pengadaan_kontrak_item`, 13 `pengadaan_dokumen`, 9 `penomoran_surat` (`status_terpakai='sudah'`).

- [ ] **Step 1: Add failing Task 2 tests to `tests/test_pengadaan_integration.php`**
  - Test `PengadaanTextRuns::stripInvisible()` removes `U+202D` / `U+202C` / `U+200B` (Review Focus #1).
  - Test `PengadaanTextRuns::split('A **bold** B')` returns 3 runs (`['A ', false]`, `['bold', true]`, `[' B', false]`).
  - Test seed file returns exactly 44 templates matching Spec §5.5 counts, zero `${...}` strings, all block types in the 19-type allowlist, unique `id` per block, `use_kop === 0` iff `SSUK`/`SSKK`.
  - Test DB after Migration `020`: user `pengadaan` verifies against `'Kendari2026'`; `pejabat` has NIP `198010102006041002` with `'Pejabat Pengadaan'`; 10 new `master_jenis_naskah` rows exist (no duplicate `Surat Keluar`/`B`); 44 `pengadaan_template` rows exist; `pengadaan_rekanan` count is 3 and `CV. Mitra Persada` NPWP has zero bidi bytes (Review Focus #1); `SPK-02` exists with 16 items & 13 docs (9 linked to `penomoran_surat` `'sudah'`); `SPK-01` does NOT exist.
  - Test re-running Migration `020` after customizing 1 row's `blocks_json` preserves `blocks_json` while leaving row counts identical.

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanTextRuns` missing / seed missing).

- [ ] **Step 3: Implement `helpers/PengadaanTextRuns.php`**
  - Exact signatures: `public static function split(string $text): array` and `public static function stripInvisible(string $text): string`.

- [ ] **Step 4: Generate self-contained `database/seeds/pengadaan_templates_data.php`**
  - Extract one-time from `/Users/irfandydk/antigravity/pengadaan/bin/build_templates.php`, `generate_kak_templates.php`, `storage/templates/template_SPES*.docx`, and `bin/template_data/` (`kategori.php`, `kak_kategori.php`, `ssuk.json`, `sskk.json`) into clean static PHP arrays returning all 44 templates in the exact 19-block schema of Spec §5.5, converting every `${var}` token to `{{var}}` and stripping any residual PNG kop references (using `{id, type: 'kop'}`).
  - Verify via CLI script that `pengadaan_templates_data.php` has zero references to `/Users/irfandydk/antigravity/pengadaan` and zero `${` tokens.

- [ ] **Step 5: Implement `database/migrations/020_seed_pengadaan_defaults_and_migrate_data.php`**
  - Follow Spec §5.3 Migration `020` steps 1–5 strictly:
    - Idempotent user `pengadaan` (`PASSWORD_BCRYPT`, `'Kendari2026'`).
    - Idempotent `USMAN S.Sos., M.M.` lookup by NIP `198010102006041002`.
    - Idempotent 10 `master_jenis_naskah` rows.
    - Idempotent 44 `pengadaan_template` rows (never overwrite `blocks_json` on existing row).
    - Safe active-data migration from `myia5938_db_pengadaan` only if schema exists in `INFORMATION_SCHEMA.SCHEMATA` AND `pengadaan_rekanan` & `pengadaan_kontrak` are empty; clean NPWP with `PengadaanTextRuns::stripInvisible()`; copy NIB PDF only if `is_file()` (otherwise `file_path = NULL` + `error_log` notice); map `id_ppk` by NIP; insert/link `penomoran_surat` verbatim (set `nomor_urut = NULL` if `(kategori, YEAR(tanggal), nomor_urut)` already exists in `penomoran_surat`).

- [ ] **Step 6: Run migration twice and verify tests**
  - Run: `php database/migrate.php && php database/migrate.php && php -l helpers/PengadaanTextRuns.php database/seeds/pengadaan_templates_data.php database/migrations/020_seed_pengadaan_defaults_and_migrate_data.php && php tests/test_pengadaan_integration.php`
  - Expected: `0 migrations pending` on second run; all Task 2 tests PASS.

---

### Task 3: Procurement Domain Services & Unified `PenomoranModel` Integration

**Files:**
- Create: `services/PengadaanCalculationService.php`, `services/PengadaanKategoriService.php`, `services/PengadaanPenomoranService.php`
- Modify: `models/PenomoranModel.php`, `controllers/PenomoranController.php`, `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `PengadaanTextRuns`, `PejabatModel::findPpkCandidates()`, `NumberingHelper`, `DateHelper`, `master_jenis_naskah`, `penomoran_surat`, `pengadaan_*` tables.
- Produces:
  - `PengadaanCalculationService`:
    - `calculateTaxBreakdown(float|int $nilaiKontrak, float|int $dpp = 0, float|int $ppn = 0): array` (`['dpp', 'ppn', 'nilai_kontrak']`, PPN = `round((11/12) * dpp * 0.12)`)
    - `cleanNumberInput(mixed $val): float`
    - `cleanRupiahInput(mixed $val): float` (integer rupiah, strips `Rp`/`IDR`, trailing `,00`/`.50`, non-digits)
    - `hitungPph(float $dpp, string $kategori): array` (`['jenis', 'tarif_label', 'tarif_dec', 'nilai_pph', 'nilai_bersih']`; barang = PPh 22 `1,5%`, non-barang = PPh 23 `2%`)
    - `computeHpsAndNegotiation(int $idKontrak, array $kontrak, array $items, float $dpp, float $ppn, float $nilaiKontrak): array` (deterministic non-flat HPS 8.9%–11.4%, Penawaran 4.4%–5.8%, integer rounded, BAKN 4-table datasets; works identically with 0 items fallback!)
    - `alokasiTahap(int $hari, string $kategori): array`
    - `labelMilestone(string $label, float $kumulatifPersen, bool $terakhir): string`
    - `buildDisplayItemRows(array $items, array $kontrak, float $dpp): array` (supports 0-item, 1-category flat, and multi-category Roman headers + subtotals)
    - `angkaKeRomawi(int $number): string`
  - `PengadaanKategoriService`:
    - Constants `KATEGORI`, `METODE`, `BENTUK`, `BATAS_SPK`, `BATAS_SPK_MIN`, `BATAS_KUITANSI_MIN`, `BATAS_KUITANSI_MAX`, `MASA_PEMELIHARAAN_DEFAULT`.
    - `metodeBerlaku(string $kategori): array`, `jenisKontrakBerlaku(string $kategori): array`, `bentukBerlaku(string $kategori, string $metode, float $nilai): ?string`, `validasi(...)`, `validasiKuitansi(...)`, `validasiBentuk(...)`, `validasiTanggalKuitansi(...)`, `dokumenPokok(array $k): array`, `dokumenSekaligus(array $k): array`, `dokumenUtamaTermin(array $k): array`, `kodeBerlaku(array $k, string $kode): bool`, `jumlahPokokBernomor(array $k): int`, `namaDokumen(...)`, `singkatanDokumen(...)`, `variabel(array $k): array`, `petaForm(): array`, `adaPemilihanLangsung()`, `adaSpmk()`, `adaLaporan()`, `adaFho()`, `isKuitansi()`, `isSuratPesanan()`, `isSuratPerjanjian()`, `kodeKontrak()`, `sebutanKontrak()`, `singkatanKontrak()`.
  - `PenomoranModel` additions:
    - `generateWithPdo(PDO $db, array $input, int $userId): array` (shared core extracted from `generate()` so callers already inside a PDO transaction avoid nested transactions)
    - `isReferencedInPengadaan(int $idPenomoran, string $nomorSurat = ''): bool` (checks `pengadaan_dokumen` & `pengadaan_kontrak`, wrapped in SQLState `42S02`/`42S22` `try/catch`)
    - `listUnusedByKategori(string $kategori): array`
  - `PengadaanPenomoranService`:
    - `MAPPING` matching Spec §5.4 verbatim (`UPL` → `Surat Keluar` / `B` / `PL.04.02`, 10 new jenis naskah, 5 non-numbered).
    - `resolveDocInfo(string $kodeDokumen): array`, `isNumberedDocument(string $kodeDokumen): bool`, `calculateDefaultDate(string $kodeDokumen, array $kontrak): string`, `adjustToWorkingDay(int $ts, string $dir = 'backward'): string`, `geserHariKerja(int $ts, int $hari): string`, `akhirPemeliharaan(array $kontrak): string`.
    - `provisionDocument(int $idKontrak, string $kodeDokumen, ?string $customNomor, ?string $customDate, ?int $existingPenomoranId, int $userId, ?PDO $existingPdo = null): array`
    - `autoProvisionAll(int $idKontrak, int $userId, bool $overwrite = false): array`
    - `provisionTerminStage(int $idKontrak, int $terminKe, int $userId, bool $overwrite = false): array`
    - `checkTerminSequentialGuard(int $idKontrak, int $terminKe): array`
    - `resyncDocumentDates(int $idKontrak, int $userId, ?PDO $existingPdo = null): array` (skips signed PDFs; preserves original digit width `-02` vs `-002` in same year!)
    - `rekapKelengkapan(): array`

- [ ] **Step 1: Add failing Task 3 tests to `tests/test_pengadaan_integration.php`**
  - Tax breakdown (`11/12 * DPP * 12%`) top-down & bottom-up within ±1 Rp; PPh 22 (`barang`) vs PPh 23 (`jasa_lainnya`).
  - **Review Focus #3:** `computeHpsAndNegotiation()` and `buildDisplayItemRows()` tested for 0 items (fallback single package, zero warnings/div-by-zero), 1 category (flat), and 2+ categories (Roman headers + subtotals); HPS non-flat between 8.5%–12% rounded integer.
  - `PengadaanKategoriService` Pasal 28 rules (≤10M null, 10M–50M KWT only PL Barang/JL, 50M–200M SPK Barang/JL, >400M Konstruksi PERJ, E-purchasing SP).
  - **Review Focus #4:** `autoProvisionAll()` allocates `KAK..BAP` inside ONE transaction via `generateWithPdo()`; `UPL` creates a `Surat Keluar` (`B-...`) row with `sifat_surat='B'` and `tujuan_surat=nama_perusahaan` and marks `status_terpakai='sudah'`; simulated failure mid-sequence rolls back cleanly leaving zero orphan rows in `penomoran_surat` or `pengadaan_dokumen`.
  - Sequential guard blocks `Termin 2` until `BAPP_1`/`BAST_1`/`BAP_1` are numbered.
  - **Review Focus #5 (resync):** Changing date within same year preserves `-02` width for migrated 2-digit numbers and `-003` width for new 3-digit numbers, updates Roman month synchronously in both `pengadaan_dokumen` & `penomoran_surat`, and skips any doc whose `file_pdf` is non-empty.
  - `PenomoranModel::isReferencedInPengadaan()` returns `true` for linked numbers and `PenomoranController::delete()` rejects deletion (clean up test records via transaction rollback / teardown).

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanCalculationService` not found).

- [ ] **Step 3: Implement `PengadaanCalculationService.php`, `PengadaanKategoriService.php`, `PenomoranModel` additions, `PenomoranController::delete()` guard, and `PengadaanPenomoranService.php`**
  - Port pure calculation/rule logic faithfully from `/Users/irfandydk/antigravity/pengadaan/app/Services/DocumentGeneratorService.php`, `KategoriPengadaanService.php`, `config/workflow_helper.php`, and `DocumentNumberService.php`, switching numbering persistence strictly to `PenomoranModel::generateWithPdo()` + `penomoran_surat`.
  - Extract `generateWithPdo()` inside `PenomoranModel::generate()` so existing callers behave identically.

- [ ] **Step 4: Run verification tests**
  - Run: `php -l services/PengadaanCalculationService.php services/PengadaanKategoriService.php services/PengadaanPenomoranService.php models/PenomoranModel.php controllers/PenomoranController.php && php tests/test_numbering_perka_bnpp.php && php tests/test_pengadaan_integration.php`
  - Expected: All PASS.

---

### Task 4: Single-Source Block-Driven Word-Canvas Renderer, PhpWord Exporter & Bulk ZIP Service

**Files:**
- Create: `models/PengadaanTemplateModel.php`, `services/canvas/PengadaanCanvasBuilder.php`, `views/pengadaan/canvas_document.php`, `services/word/PengadaanWordBuilder.php`, `services/PengadaanZipService.php`
- Modify: `helpers/DocStyleHelper.php` (`MAX_FIELDS = 1500`), `services/DocumentCanvasService.php`, `controllers/DocCanvasApiController.php` (add `pengadaan_*` `navDocs`), `services/WordExportService.php` (`ensureBuiltinBuilder`), `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `PengadaanTextRuns`, `PengadaanCalculationService`, `PengadaanKategoriService`, `PengadaanPenomoranService`, `PejabatModel::findActiveByPeran()`, `DocumentCanvasService`, `WordExportService::addKopInstansi()`.
- Produces:
  - `PengadaanTemplateModel`: `all(array $filters = []): array`, `find(int $id): ?array`, `findByKodeKategori(string $kode, string $kategori): ?array`, `updateBlocks(int $id, array $blocks, int $userId): bool`, `resetToDefault(int $id, int $userId): bool`.
  - `DocumentCanvasService::KNOWN_DOC_TYPES` / `BUILTIN_DOC_TYPES` / `DOC_TYPE_LABELS` extended with 20 `pengadaan_{kode}` + `pengadaan_tpl`; `allowedRolesForDoc()` returns `['administrator', 'pengadaan']`; `listPengadaanDocuments(array $kontrak): array`.
  - `PengadaanCanvasBuilder::build(string $docType, int $refId, int $subId, array $settings, PDO $pdo): array` (handles `pengadaan_tpl` sample fixture with `can_edit=false` and all 20 contract docs, setting `can_edit=false` when `file_pdf` is non-empty, resolving cross-refs, legalitas, item/HPS/BAKN/LPP datasets, and substituting `{{token}}` → value or `'-'`).
  - `views/pengadaan/canvas_document.php`: renders all 19 block types using `data-field-key`, `data-orig-value`, `data-style-key`, `data-style-label`, **zero** CSS `uppercase` on `[data-field-key]`, `no-zebra` + `background:transparent` on all tables, and `PengadaanTextRuns::split()` run splitting for inline `**bold**`.
  - `PengadaanWordBuilder::build(PhpWord $phpWord, array $doc, string $fontName, float $fontSize, float $lineHeight): void`: mirrors all 19 block types identically using `WordExportService::addKopInstansi()` and zero table cell background fill.
  - `PengadaanZipService::createZip(int $idKontrak, array $kodeList, string $mode, PDO $pdo): array` (`mode`: `'docx'` rendered on-the-fly with Canvas overrides & styles, or `'arsip'` packaging uploaded signed PDFs).

- [ ] **Step 1: Add failing Task 4 tests to `tests/test_pengadaan_integration.php`**
  - Loop all **44 templates** via `DocumentCanvasService::resolve('pengadaan_tpl', $tplId, 0)` → assert HTML renders without PHP warnings, zero raw `{{` or `${`, and `WordExportService::exportDocx()` writes a valid ZIP OpenXML `.docx` (>1 KB, `word/document.xml` valid XML, zero raw `{{` or `**` artifacts, zero table cell `w:shd` color fill).
  - **Review Focus #2 (inline bold parity):** Resolve `SPK` for `SPK-02` containing a mixed `**bold**` paragraph; assert rendered HTML has `<strong data-field-key="...">` (zero literal `**`), saving an edited run via `DocumentCanvasModel::save()` preserves the sibling bold run across reload AND in exported `.docx` `w:b` XML.
  - **Review Focus #3 (0-item & multi-category docs):** Test `SPK`, `HPS`, `BAKN`, `BAST`, and `KWT` with 0 items and with 2 categories — verify Roman headers & subtotals appear in both HTML and `.docx`.
  - Verify `can_edit === false` when `pengadaan_dokumen.file_pdf` is set.
  - Verify `PengadaanZipService::createZip(..., 'docx')` contains chronological `01_KAK.docx` etc. and reflects saved Canvas text overrides.
  - Verify `DocCanvasApiController::show()` populates `navDocs` prev/next for `pengadaan_spk` and omits it for `pengadaan_tpl`.

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanTemplateModel` / `pengadaan_tpl` unknown).

- [ ] **Step 3: Bump `DocStyleHelper::MAX_FIELDS = 1500` and implement `PengadaanTemplateModel`, `PengadaanCanvasBuilder`, `canvas_document.php`, `PengadaanWordBuilder`, `PengadaanZipService`**
  - Handle `LPP` foto_grid safely: HTML uses `?action=file_view&scope=pengadaan_dokumentasi&id={id_foto}`; PhpWord prepares a 4:3 white-padded temp JPEG (cleaned in `finally`).
  - Handle `SSUK` `include_spk_terms`: hidden when `bentuk_kontrak === 'PERJ'`.
  - Ensure `PengadaanCanvasBuilder` substitutes `{{token}}` dynamically and passes `source_data` hash so stale detection works non-destructively.

- [ ] **Step 4: Wire `DocumentCanvasService`, `DocCanvasApiController`, and `WordExportService`**
  - Register `pengadaan_*` & `pengadaan_tpl` cleanly in `KNOWN_DOC_TYPES`, `BUILTIN_DOC_TYPES`, `DOC_TYPE_LABELS`, `allowedRolesForDoc()`, `ensureBuiltinHandler()`, `ensureBuiltinBuilder()`, and `navDocs`.

- [ ] **Step 5: Run verification tests**
  - Run: `php -l helpers/DocStyleHelper.php models/PengadaanTemplateModel.php services/canvas/PengadaanCanvasBuilder.php services/word/PengadaanWordBuilder.php services/PengadaanZipService.php services/DocumentCanvasService.php services/WordExportService.php controllers/DocCanvasApiController.php views/pengadaan/canvas_document.php && php tests/test_pengadaan_integration.php`
  - Expected: All 44 templates resolve & export valid `.docx`; all Task 4 tests PASS.

---

### Task 5: Penyedia Barang dan Jasa Module & `FileViewController` Scopes

**Files:**
- Modify: `controllers/FileViewController.php` (add 3 scopes), `config/routes.php`
- Create: `models/PengadaanRekananModel.php`, `controllers/PengadaanPenyediaController.php`, `views/pengadaan/penyedia_list.php`, `views/pengadaan/penyedia_detail.php`
- Test: `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `UploadHelper`, `PengadaanTextRuns::stripInvisible()`, `pengadaan_rekanan`, `pengadaan_rekanan_dokumen`, `pengadaan_kontrak`, `pengadaan_dokumen`, `pengadaan_dokumen_riwayat`, `pengadaan_dokumentasi`.
- Produces:
  - `FileViewController` scopes `'pengadaan_arsip'` (supports `&history=1` for `pengadaan_dokumen_riwayat`), `'pengadaan_rekanan'`, `'pengadaan_dokumentasi'` — strictly authorized for `['administrator', 'pengadaan']`.
  - `PengadaanRekananModel`: `all(): array` (with kontrak & doc counts), `find(int $id): ?array`, `create(array $data): int`, `update(int $id, array $data): bool`, `delete(int $id): bool` (blocked if referenced by any contract incl. soft-deleted), `listDokumen(int $idRekanan): array`, `findDokumen(int $idArsipRek): ?array`, `addDokumen(...)`, `updateDokumen(...)`, `deleteDokumen(...)`.
  - Routes: `page:pengadaan_penyedia`, `page:pengadaan_penyedia_detail`, `action:pengadaan_penyedia_store`, `action:pengadaan_penyedia_update`, `action:pengadaan_penyedia_delete` (`administrator` only), `action:pengadaan_penyedia_doc_store`, `action:pengadaan_penyedia_doc_update`, `action:pengadaan_penyedia_doc_delete` (`administrator` only).

- [ ] **Step 1: Add failing Task 5 tests to `tests/test_pengadaan_integration.php`**
  - **Review Focus #1:** Inserting a vendor with bidi-wrapped NPWP `"\u{202D}0023346455811000\u{202C}"` strips invisible chars and detects duplicate against existing `CV. Mitra Persada`.
  - Vendor CRUD, delete blocked when linked to `pengadaan_kontrak`, delete allowed + cleans up PDF when unlinked.
  - Reject non-PDF or fake `%PDF` extension mismatch on legalitas upload.
  - `FileViewController::authorizeAndResolve()` returns HTTP 200 for `pengadaan` & `administrator`, HTTP 403 for `admin`/`kepegawaian`/`keuangan`/unauthenticated, and rejects `../` traversal on all 3 new scopes.

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanRekananModel` missing / scope rejected).

- [ ] **Step 3: Implement `FileViewController` 3 scopes, `PengadaanRekananModel`, `PengadaanPenyediaController`, views (`penyedia_list.php`, `penyedia_detail.php`) with DataTablePro + zebra striping + SweetAlert, and register routes in `config/routes.php`**

- [ ] **Step 4: Run verification tests**
  - Run: `php -l controllers/FileViewController.php models/PengadaanRekananModel.php controllers/PengadaanPenyediaController.php views/pengadaan/penyedia_list.php views/pengadaan/penyedia_detail.php config/routes.php && php tests/test_pengadaan_integration.php`
  - Expected: All Task 5 tests PASS.

---

### Task 6: Paket Kontrak CRUD, 4-Step Wizard, Excel Paste & Contract Lifecycle

**Files:**
- Create: `models/PengadaanKontrakModel.php`, `controllers/PengadaanKontrakController.php`, `views/pengadaan/kontrak_list.php`, `views/pengadaan/kontrak_form.php`, `views/pengadaan/kontrak_dibatalkan.php`, `assets/js/pengadaan_kontrak_form.js`, `assets/js/pengadaan_excel_paste.js`
- Modify: `config/routes.php`, `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `PengadaanCalculationService`, `PengadaanKategoriService`, `PengadaanPenomoranService`, `PengadaanRekananModel`, `PejabatModel::findPpkCandidates()`, `DocumentCanvasModel`.
- Produces:
  - `PengadaanKontrakModel`: `allActive(array $filters = []): array`, `allDeleted(): array`, `findDetail(int $id): ?array`, `create(array $payload, int $userId): int`, `update(int $id, array $payload, int $userId): array` (returns `['disinkron'=>..., 'dibersihkan'=>...]`), `softDelete(int $id, ?string $alasan, int $userId): bool`, `restore(int $id): bool`, `purge(int $id): ?array`, `periksaKelengkapan(int $id): array`.
  - Routes: `page:pengadaan_kontrak`, `page:pengadaan_kontrak_form`, `page:pengadaan_kontrak_detail`, `page:pengadaan_kontrak_dibatalkan` (`administrator`), `action:pengadaan_kontrak_store`, `action:pengadaan_kontrak_update`, `action:pengadaan_kontrak_delete` (`administrator`), `action:pengadaan_kontrak_restore` (`administrator`), `action:pengadaan_kontrak_purge` (`administrator`).

- [ ] **Step 1: Add failing Task 6 tests to `tests/test_pengadaan_integration.php`**
  - Creating a contract validates Pasal 28 rules, recalculates item totals & DPP/PPN server-side (ignoring tampered POST totals), accepts free-text 6-digit `kode_akun` (e.g. `521211`), and binds main contract number (`SPK`/`PERJ`/`KWT`) transactionally into `penomoran_surat` (`status_terpakai='sudah'`) & `pengadaan_dokumen`.
  - Creating an `SP` e-Katalog contract stores manual number without inserting into `penomoran_surat` and rejects `SPK-`/`PERJ-`/`KWT-` pattern.
  - **Review Focus #5:**
    - When main contract doc has `file_pdf` set, changing `nomor_kontrak`, `tanggal_kontrak`, or `bentuk_kontrak` is rejected.
    - When `cara_pembayaran` switches `termin → sekaligus` or `kategori` changes, orphan/inapplicable `pengadaan_dokumen` rows are snapshotted into `pengadaan_dokumen_riwayat` (`peristiwa='pembersihan'`), deleted from `pengadaan_dokumen` & `document_canvas_drafts`, while `penomoran_surat` stays `'sudah'`.
    - `softDelete` hides contract from `allActive()` & keeps `penomoran_surat` `'sudah'`; `restore` brings it back; `purge` permanently deletes contract + physical files while keeping `penomoran_surat` `'sudah'`.
  - Non-`administrator` (`pengadaan`) gets HTTP 403 on `softDelete`, `restore`, `purge`, and `pengadaan_kontrak_dibatalkan`.

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanKontrakModel` missing).

- [ ] **Step 3: Implement `PengadaanKontrakModel`, `PengadaanKontrakController`, views (`kontrak_list.php`, `kontrak_form.php`, `kontrak_dibatalkan.php`), JS (`pengadaan_kontrak_form.js`, `pengadaan_excel_paste.js`), and routes**
  - Port 4-step wizard & Excel paste (direct table paste + modal paste + multi-category groups + pure-digit rupiah display/submit + live termin balancing + Pasal 28 locking) using E-SAR UI standards (DataTablePro, `modal_picker.js` on `id_rekanan` when >10, SweetAlert + toast, zero native `alert`/`confirm`).

- [ ] **Step 4: Run verification tests**
  - Run: `php -l models/PengadaanKontrakModel.php controllers/PengadaanKontrakController.php views/pengadaan/kontrak_list.php views/pengadaan/kontrak_form.php views/pengadaan/kontrak_dibatalkan.php config/routes.php && php tests/test_pengadaan_integration.php`
  - Expected: All Task 6 tests PASS.

---

### Task 7: Contract Detail Workspace, Signed PDF Upload, LPP Photo Documentation & Bulk ZIP UI

**Files:**
- Create: `models/PengadaanDokumenModel.php`, `models/PengadaanDokumentasiModel.php`, `controllers/PengadaanArsipController.php`, `controllers/PengadaanDokumentasiController.php`, `views/pengadaan/kontrak_detail.php`, `assets/js/pengadaan_detail.js`, `assets/js/pengadaan_foto.js`
- Modify: `config/routes.php`, `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `PengadaanKontrakModel`, `PengadaanPenomoranService`, `PengadaanZipService`, `PenomoranModel::listUnusedByKategori()`, `UploadHelper`, `DocumentCanvasService::listPengadaanDocuments()`.
- Produces:
  - `PengadaanDokumenModel`: `listByKontrak(int $idKontrak): array`, `findByKode(int $idKontrak, string $kode): ?array`, `listRiwayat(int $idKontrak): array`, `recordRiwayat(array $doc, string $peristiwa, ?string $alasan, int $userId): void`, `attachSignedPdf(...)`, `removeSignedPdf(...)`.
  - `PengadaanDokumentasiModel`: `listByLaporan(int $idKontrak, string $kode): array`, `countByKontrak(int $idKontrak): array`, `storePhoto(...)` (GD validate JPG/PNG/WEBP, EXIF rotate, resize ≤1600px, save JPEG q82 under `uploads/pengadaan_dokumentasi/`), `updateCaption(...)`, `deletePhoto(...)`.
  - Routes (`action` + `api`, every `api` route MUST have `'csrf' => true` & non-empty `'roles'`): `pengadaan_dok_provision`, `pengadaan_dok_provision_all`, `pengadaan_dok_provision_termin`, `pengadaan_dok_upload_pdf`, `pengadaan_dok_delete_pdf` (`administrator`), `pengadaan_dok_bulk_zip`, `api:pengadaan_nomor_unused` (`GET`, `csrf: true`), `api:pengadaan_foto_list` (`GET`, `csrf: true`), `api:pengadaan_foto_upload` (`POST`, `csrf: true`), `api:pengadaan_foto_caption` (`POST`, `csrf: true`), `api:pengadaan_foto_delete` (`POST`, `csrf: true`).

- [ ] **Step 1: Add failing Task 7 tests to `tests/test_pengadaan_integration.php`**
  - `apiUnusedNumbers` returns only `status_terpakai='belum'` rows matching mapped `master_jenis_naskah` category.
  - Uploading signed PDF validates `%PDF` magic bytes; re-uploading snapshots previous PDF to `pengadaan_dokumen_riwayat` (`peristiwa='ganti_pdf'`) without deleting previous physical file.
  - `pengadaan` gets HTTP 403 on `pengadaan_dok_delete_pdf`.
  - `PengadaanDokumentasiModel::storePhoto()` accepts a generated PNG/JPG fixture, converts to JPEG ≤1600px, updates caption, deletes row + file safely, and rejects non-image bytes.
  - `PengadaanArsipController::bulkZip()` returns valid non-empty ZIP archive in both `'docx'` and `'arsip'` modes.

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanDokumenModel` missing).

- [ ] **Step 3: Implement models, controllers, `kontrak_detail.php`, `pengadaan_detail.js`, `pengadaan_foto.js`, and routes**
  - `kontrak_detail.php` includes: header ringkas + phase timeline + data completeness alert + bulk ZIP modal (`.docx` / PDF arsip) + document rows (pokok & sequential-locked termin groups) with **Alokasikan/Edit Nomor** modal (auto, pick unused `penomoran_surat` via `modal_picker.js`, or manual), **Pratinjau**, **Edit Canvas**, **Download dropdown (PDF / Word `.docx`)**, **Unggah PDF Sah**, **Kelola Foto** (`LPP`/`LPP_N`) + **Riwayat Arsip** tab + item/termin tables.

- [ ] **Step 4: Run verification tests**
  - Run: `php -l models/PengadaanDokumenModel.php models/PengadaanDokumentasiModel.php controllers/PengadaanArsipController.php controllers/PengadaanDokumentasiController.php views/pengadaan/kontrak_detail.php config/routes.php && php tests/test_pengadaan_integration.php`
  - Expected: All Task 7 tests PASS.

---

### Task 8: Dashboard Pengadaan, Kelengkapan Dokumen, Template Dokumen Editor & Buku Register

**Files:**
- Create: `controllers/PengadaanDashboardController.php`, `views/pengadaan/dashboard.php`, `services/PengadaanPanduanService.php`, `controllers/PengadaanReferensiController.php`, `views/pengadaan/kelengkapan.php`, `controllers/PengadaanTemplateController.php`, `views/pengadaan/template_list.php`, `views/pengadaan/template_edit.php`, `controllers/LaporanPengadaanController.php`, `views/pengadaan/laporan.php`, `views/pengadaan/laporan_cetak.php`
- Modify: `controllers/DashboardController.php`, `views/dashboard/index.php` (add compact Pengadaan pillar card for `administrator`), `config/routes.php`, `tests/test_pengadaan_integration.php`

**Interfaces:**
- Consumes: `PengadaanKontrakModel`, `PengadaanRekananModel`, `PengadaanPenomoranService`, `PengadaanKategoriService`, `PengadaanTemplateModel`, `PengadaanCalculationService`, `PengadaanTextRuns::stripInvisible()`, `PejabatModel`, `AppSettingModel`, `kop_surat.php`.
- Produces:
  - Routes: `page:pengadaan_dashboard`, `page:pengadaan_kelengkapan`, `page:pengadaan_template`, `page:pengadaan_template_edit`, `action:pengadaan_template_update`, `action:pengadaan_template_reset`, `page:laporan_pengadaan`, `page:cetak_laporan_pengadaan`, `page:laporan_pengadaan_excel`.
  - `LaporanPengadaanController::sanitizeExcelCell(mixed $val): string` (neutralizes leading `=`, `+`, `-`, `@`, `\t`, `\r` with `'`, escapes HTML, strips invisible chars).

- [ ] **Step 1: Add failing Task 8 tests to `tests/test_pengadaan_integration.php`**
  - `PengadaanPanduanService` returns ordered rows & exact simultaneous/termin counts for all 4 categories (`barang`, `konstruksi`, `konsultansi`, `jasa_lainnya`).
  - `PengadaanTemplateModel` update preserves structural block `id`s, allows add/remove inside `daftar`/`tembusan`/`ssuk_clauses`/`sskk_table`, rejects deleting structural blocks (`kop`, `tanda_tangan`, `foto_grid`, dynamic `data_table`), and `resetToDefault()` restores `default_blocks_json`.
  - `LaporanPengadaanController::sanitizeExcelCell('=CMD()')` returns `"'=CMD()"` (plus `+`, `-`, `@` prefixed with `'`, and bidi chars stripped).

- [ ] **Step 2: Run test to verify failure**
  - Run: `php tests/test_pengadaan_integration.php`
  - Expected: FAIL (`PengadaanPanduanService` / `LaporanPengadaanController` missing).

- [ ] **Step 3: Implement Dashboard, Kelengkapan, Template catalog/editor, Buku Register (+ A4 Landscape cetak + Excel `.xls`), administrator Dashboard pillar card, and routes**
  - `template_edit.php` shows inline `{{token}}` reference chips (quick insert, NOT a separate Kamus Variabel menu), Save, Live Canvas Preview, and Reset to Standard (with SweetAlert confirm).
  - `laporan_cetak.php` uses pure official Basarnas KOP murni (`kop_surat.php`), A4 landscape, clean borders, no colored table fills.

- [ ] **Step 4: Run verification tests**
  - Run: `php -l controllers/PengadaanDashboardController.php services/PengadaanPanduanService.php controllers/PengadaanReferensiController.php controllers/PengadaanTemplateController.php controllers/LaporanPengadaanController.php views/pengadaan/dashboard.php views/pengadaan/kelengkapan.php views/pengadaan/template_list.php views/pengadaan/template_edit.php views/pengadaan/laporan.php views/pengadaan/laporan_cetak.php controllers/DashboardController.php views/dashboard/index.php config/routes.php && php tests/test_pengadaan_integration.php`
  - Expected: All Task 8 tests PASS.

---

### Task 9: Security Audit Update, Full Regression Suite, Live HTTP Check & Graphify Update

**Files:**
- Modify: `tests/test_security_audit.php` (L799–842: 5-role RBAC matrix including `'pengadaan'`, all new `pengadaan_*` pages/actions/APIs, and `FileViewController` 3 scopes)

- [ ] **Step 1: Update `tests/test_security_audit.php` for 5-role RBAC matrix**
  - Add `'pengadaan'` to `$reqRole` and `$roleMatrix`: allowed HTTP 200 on `pengadaan_*`, `laporan_pengadaan*`, `data_pejabat` (read-only), `penomoran_surat` (read-only), `dashboard`/`profil`; denied HTTP 403 on Arsip/Cuti/Keuangan/User/Settings/Backup and write actions `pejabat_*`/`penomoran_*`/`pengadaan_kontrak_delete`/`purge`/`pengadaan_penyedia_delete`/`doc_delete`/`pengadaan_dok_delete_pdf`.

- [ ] **Step 2: Run full regression suite & CSS check**
  - Run:
    `npm run build:css && php database/migrate.php && php tests/test_pengadaan_integration.php && php tests/test_migrations_and_helpers.php && php tests/test_numbering_perka_bnpp.php && php tests/test_arsip_retention_laporan.php && php tests/test_keuangan_master_and_dashboard.php && php tests/test_pejabat_layout_and_user_mgmt.php && php tests/test_admin_master_and_backup.php && php tests/test_security_audit.php`
  - Expected: `0 migrations pending`; all suites PASS (for `tests/test_jra_pemberkasan_aski.php`, run separately and confirm only the pre-existing deleted `id_doc=709` check fails, zero new regressions).

- [ ] **Step 3: Live HTTP verification on `http://localhost:8081` & cleanup check**
  - Verify real HTTP 200 responses (zero PHP Fatal/Warning/Notice) via PHP router/curl session for both `pengadaan` (`Kendari2026`) and `administrator` across all 6 pages (`pengadaan_dashboard`, `pengadaan_kontrak`, `pengadaan_kontrak_form`, `pengadaan_kontrak_detail?id=...`, `pengadaan_penyedia`, `pengadaan_kelengkapan`, `pengadaan_template`, `laporan_pengadaan`, `cetak_laporan_pengadaan`, `doc_canvas` for `SPK-02` & `pengadaan_tpl`).
  - Verify zero test debris left in `db_sarsip` (`SPK-02`, 3 rekanan, Usman, `pengadaan`, 44 templates, and pre-existing E-SAR data intact).

- [ ] **Step 4: Run `graphify update .` and report status**
  - Run: `graphify update .`
  - Report modified/created files, test totals, and any follow-ups (leave working tree uncommitted until user asks to commit/push).
