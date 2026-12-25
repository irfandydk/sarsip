# E-SAR (SARSIP) PHP Native MVC, Tailwind CSS, Word-Canvas & E-SPPD Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mentransformasi aplikasi E-SAR (`sarsip`) menjadi sistem administrasi dinas terpadu (Manajemen Surat & Arsip Perka BNPP, Kepegawaian/Cuti, Keuangan/E-SPPD) berarsitektur PHP Native MVC + Tailwind CSS v3.4 + Data Table Pro + Toast/SweetAlert2 seragam + Shared Word-Canvas Editor (gaya SMEAC `QR-SAR`) dengan keamanan produksi Nginx `/sarsip` tanpa menghilangkan data lama di `db_sarsip`.

**Architecture:** Satu front controller (`index.php`) dengan keamanan HTTP header, session hardening, dan `core/Router.php` berbasis whitelist route (`config/routes.php`) yang mengarahkan `?page=`, `?action=`, dan `?api=` ke controller MVC dengan 100% PDO prepared statements (`ATTR_EMULATE_PREPARES => false`). Seluruh antarmuka memakai satu sistem Tailwind CSS v3.4.17 hasil build lokal, satu komponen `Data Table Pro` (`assets/js/datatable_pro.js`), satu sistem notifikasi Toast `top-end` + SweetAlert2 (`assets/js/app.js`), serta satu mesin **Editor Word-Canvas** (`doc_canvas_editor` + `WordExportService` berbasis `phpoffice/phpword` + `pdf_document_exporter.js`) untuk Formulir Cuti dan seluruh 6 dokumen E-SPPD.

**Tech Stack:** PHP `8.2+` (lokal `8.5.8`), MySQL (`db_sarsip`), PDO, Tailwind CSS `v3.4.17`, Vanilla JS, Data Table Pro, SweetAlert2, Chart.js, html2pdf.js, qrcode.js, pdf.js, Sortable.js, `setasign/fpdf ^1.8`, `setasign/fpdi ^2.6`, `chillerlan/php-qrcode ^5.0`, `phpoffice/phpword`, Nginx (`/sarsip`).

**Spec:** [2026-12-25-sarsip-mvc-keuangan-design.md](file:///Users/irfandydk/antigravity/sarsip/docs/superpowers/specs/2026-12-25-sarsip-mvc-keuangan-design.md)

## Global Constraints

- PHP `8.2+` (teruji lokal di PHP `8.5.8`) dan MySQL `db_sarsip`; timezone wajib `Asia/Makassar` (WITA).
- Target produksi: **Nginx** di subfolder **`/sarsip`** (dev lokal mendukung root `/` seperti `http://localhost:8081` maupun `/sarsip`).
- Data lama `db_sarsip` (179 `klasifikasi_arsip`, `app_settings`, `users`, `pegawai`, `pejabat`, `cuti_*`, `documents`, `penomoran_surat`, 5 SQL views) wajib dipertahankan melalui migrasi aditif & idempoten (`php database/migrate.php`).
- Tepat 4 role aktif: `administrator`, `admin`, `kepegawaian`, `keuangan` (role lama `user`, `pic_*` dihapus); hash MD5 lama pada `admin`/`kepegawaian` otomatis di-rehash ke `PASSWORD_BCRYPT` saat login sukses pertama.
- Route publik QR `index.php?page=validasi_qr&hash=...` wajib tetap bekerja; seluruh file privat dan pratinjau QR disajikan lewat `?action=file_view` (bukan URL langsung `uploads/`).
- UI seragam Tailwind CSS v3.4.17 lokal (`assets/css/tailwind.css`, nol Bootstrap 5 tersisa di fase akhir), vendor JS/CSS lokal di `assets/vendor/`, seluruh tabel data wajib memakai `Data Table Pro` (Search + `<mark>`, Sort, Multi-Filter, Pagination `10/25/50/100`), notifikasi wajib Toast kanan atas (`top-end`) & modal SweetAlert2 seragam (nol `window.alert`/`window.confirm`/`window.prompt`).
- Standar keamanan: 100% PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), CSRF (`_csrf` / `X-CSRF-Token`) pada seluruh POST/PUT/DELETE & AJAX, `AuthHelper::requireRoles()` di server, strict escaping `e()`, upload validasi MIME `finfo_file()` + nama acak + anti path traversal, Word-Canvas `plaintext-only` + `DocStyleHelper` allowlist.

## Review Focus

1. **Idempoten migrasi, counter gabungan `Surat Keluar` (`B`/`R`/`SR`/`T`), & rollover/start-urut `SPTJM`:** `php database/migrate.php` dijalankan 2× berturut-turut tanpa duplikasi akun/kolom; `Surat Keluar` sifat `B` lalu `R` di tahun sama menghasilkan `B-001` lalu `R-002`; `SPTJM` menghormati `sptjm_start_urut` di tahun kosong dan reset ke `1` pada tahun baru tanpa zero-padding (`KU.006/84/...`). *(Dipasang di Task 1, Task 4, Task 10)*
2. **Subpath `/sarsip` vs root `/` URLs, MD5→bcrypt auto-rehash, & proteksi file privat `?action=file_view`:** `AppUrlHelper` membangun URL benar untuk `/sarsip` maupun `/`; akun MD5 lama berhasil login lalu hash DB berubah menjadi `$2y$`; `?action=file_view` menolak path traversal (`../../config/database.php`) dan dokumen privat tanpa izin (403/404) sambil mengizinkan token hash valid pada `validasi_qr`. *(Dipasang di Task 1, Task 2, Task 6)*
3. **Integritas finansial E-SPPD, `ikut_biaya = 0`, & gerbang siklus hidup `SPTJM`:** nominal/total negatif atau hasil manipulasi POST diabaikan/ditolak; `ikut_biaya = 0` menolkan dan mengecualikan peserta dari `sppd_perjalanan.total_biaya` & `sppd_sptjm.jumlah`; penerbitan `SPTJM` ditolak kecuali `status === 'selesai'`; pasca-SPTJM terbit, `keuangan` terkunci dari edit perjalanan sedangkan `administrator` dapat override dengan konfirmasi eksplisit. *(Dipasang di Task 10)*
4. **Sanitasi XSS Word-Canvas, optimistic lock `rev` (409), & deteksi stale `source_hash`:** payload `<script>` atau `javascript:` CSS pada save canvas dibersihkan/dibuang; save dengan `rev` lama mengembalikan HTTP `409`; perubahan data sumber DB setelah draf disimpan menandai `is_stale = true` tanpa menghapus suntingan. *(Dipasang di Task 7)*
5. **Batas RBAC lintas 4 role, CSRF mutlak, & Backup/Restore aman terhadap SQL Views:** request lintas role (mis. `keuangan` menghapus `pegawai`, `admin` mengakses cuti/keuangan/users) atau POST/API tanpa CSRF mengembalikan HTTP `403`; `BackupService` mengekspor base tables terpisah dari 5 SQL views tanpa menghasilkan `INSERT INTO view_*`. *(Dipasang di Task 2, Task 3, Task 8, Task 12)*

---

## Peta Tugas (5 Fase, 12 Tugas)

- **Fase 1 (Task 1–3):** Build tooling, migrasi DB, MVC core, helpers, RBAC 4 role, layout Tailwind, Data Table Pro, Toast/Swal, Dashboard shell, Profil, User, Pengaturan Satker/DIPA, Pejabat, Backup/Restore.
- **Fase 2 (Task 4–6):** Master Jenis Naskah/Klasifikasi, `NumberingHelper` Perka BNPP, Input Arsip 2 mode, Retensi otomatis, Arsip Aktif/Inaktif, Laporan Periode + Laporan Tahunan Terpadu, TTD QR + `validasi_qr`, Alat PDF.
- **Fase 3 (Task 7–8):** Shared Word-Canvas Engine (adaptasi `QR-SAR`), ekspor PDF & `.docx` (`phpoffice/phpword`), Master Pegawai (perluasan kolom + CSV legacy-compatible + akses terbatas `keuangan`), Hari Libur, Manajemen Cuti & Formulir Cuti di Word-Canvas.
- **Fase 4 (Task 9–11):** Master MAK & SBU (2 skema), Dashboard Keuangan (Agenda Hari Ini, Kalender 4 kategori, 4 KPI), Perjalanan Dinas (`Mandiri`/`Kolektif` × 4 kategori) + SPTJM gate `selesai`, 6 template dokumen E-SPPD di Word-Canvas + Laporan Keuangan.
- **Fase 5 (Task 12):** Pembersihan file prosedural Bootstrap legacy, audit keamanan otomatis, full regression suite, Tailwind production build, dan verifikasi live 4 role di `http://localhost:8081`.

---

### Task 1: Build Tooling, Vendor Lokal, Core MVC, Helpers & Migrasi Database Idempoten

**Files:**
- Modify: `composer.json`
- Create: `package.json`, `tailwind.config.js`, `assets/css/tailwind.src.css`, `nginx.conf.sample`
- Create: `assets/vendor/` (salin SweetAlert2, html2pdf, qrcode, sortablejs dari `QR-SAR/assets/vendor/` + unduh/bundel lokal Chart.js; gunakan `assets/js/pdf.min.js` & `pdf.worker.min.js` eksisting)
- Create: `config/app.php`, `config/database.php`, `core/Model.php`, `core/Controller.php`
- Create: `helpers/SecurityHelper.php`, `helpers/AppUrlHelper.php`, `helpers/DateHelper.php`, `helpers/TerbilangHelper.php`, `helpers/FlashHelper.php`, `helpers/UploadHelper.php`
- Create: `database/migrate.php`, `database/migrations/001_alter_core_tables.php`, `database/migrations/002_create_keuangan_tables.php`, `database/migrations/003_create_canvas_drafts.php`, `database/migrations/004_seed_defaults_and_accounts.php`
- Test: `tests/bootstrap.php`, `tests/test_migrations_and_helpers.php`

**Interfaces:**
- Consumes: `db_sarsip` eksisting (`users`, `app_settings`, `pegawai`, `pejabat`, `klasifikasi_arsip`, `master_jenis_naskah`, `penomoran_surat`, `documents`, `cuti_permohonan`, `hari_libur`, 5 SQL views).
- Produces:
  - `config/database.php`: `Database::pdo(): PDO` (`ATTR_ERRMODE => ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES => false`, timezone WITA `+08:00`).
  - `core/Model.php`: `protected PDO $db`, `transaction(callable $fn): mixed`.
  - `core/Controller.php`: `render(string $view, array $data = [], string $layout = 'app'): void`, `json(array $payload, int $status = 200): void`, `redirect(string $url): void`, `flash(string $type, string $title, string $message = ''): void`.
  - `SecurityHelper::e(?string $v): string`, `sanitizeFilename(string $raw): string`, `allowedSortDir(string $dir): string`.
  - `AppUrlHelper::basePath(): string`, `baseUrl(): string`, `url(string $queryOrPath = ''): string`, `asset(string $path): string`.
  - `DateHelper::bulanRomawi(int $m): string`, `formatIndo(?string $date): string`, `hitungHariKerja(string $start, string $end, array $liburDates): int`, `lamaHariInklusif(string $start, string $end): int`.
  - `TerbilangHelper::rupiah(float|int $angka): string` (mengembalikan e.g. `"Satu juta delapan ratus dua puluh ribu rupiah"`).
  - `FlashHelper::add(string $type, string $message, string $title = ''): void`, `consume(): array`.
  - `UploadHelper::store(array $file, string $subDir, array $allowedExts, array $allowedMimes, int $maxBytes): string` (mengembalikan nama file acak; melempar `RuntimeException` pada pelanggaran MIME/ekstensi/ukuran/path).

- [ ] **Step 1: Tulis test gagal `tests/bootstrap.php` dan `tests/test_migrations_and_helpers.php`**
  - Uji:
    - `test_migrate_idempotent`: jalankan logika migrasi 2× terhadap `db_sarsip`, pastikan 0 error, jumlah baris `klasifikasi_arsip === 179`, `users.role` hanya menerima `['administrator','admin','kepegawaian','keuangan']` (uji nilai `'pic_admin'` gagal / tidak ada di enum), akun `administrator` dan `keuangan` ada dan tidak duplikat, kolom baru pada `app_settings`, `pegawai`, `cuti_permohonan`, `master_jenis_naskah`, `penomoran_surat`, `documents` ada, dan 7 tabel baru (`schema_migrations`, `master_akun_mak`, `master_sbu`, `sppd_perjalanan`, `sppd_peserta`, `sppd_sptjm`, `document_canvas_drafts`) ada.
    - `test_app_url_helper_subpath_and_root`: simulasikan `$_SERVER['SCRIPT_NAME'] = '/sarsip/index.php'` → `basePath() === '/sarsip'` dan `url('?page=validasi_qr&hash=abc')` memuat `/sarsip/index.php?page=validasi_qr&hash=abc`; simulasikan `'/index.php'` → `basePath() === ''` dan `url('?page=dashboard') === '/index.php?page=dashboard'`.
    - `test_terbilang_dan_date_helper`: `TerbilangHelper::rupiah(1820000)` memuat `"satu juta delapan ratus dua puluh ribu rupiah"`; `DateHelper::bulanRomawi(9) === 'IX'`; `DateHelper::lamaHariInklusif('2026-09-27', '2026-09-27') === 1`; `DateHelper::hitungHariKerja('2026-10-05', '2026-10-09', ['2026-10-07']) === 4`.
    - `test_upload_helper_rejects_php_disguised_as_pdf`: file berisi `<?php echo 1;` bernama `fake.pdf` ditolak oleh `UploadHelper::store()`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_migrations_and_helpers.php`
  - Expected: FAIL (`Failed opening required ...` / class tidak ditemukan).

- [ ] **Step 3: Pasang dependensi & buat tooling build + `nginx.conf.sample`**
  - Jalankan `composer require phpoffice/phpword` (tetap menjaga `fpdf`, `fpdi`, `php-qrcode`).
  - Buat `package.json` (`build:css`: `npx tailwindcss@3.4.17 -c tailwind.config.js -i assets/css/tailwind.src.css -o assets/css/tailwind.css --minify`), `tailwind.config.js` (`darkMode: 'class'`, scan `index.php`, `views/**/*.php`, `assets/js/**/*.js`), dan `assets/css/tailwind.src.css` (design tokens, font `Plus Jakarta Sans` & `JetBrains Mono`, tema 4 role: `administrator` `#ea580c`, `admin` `#4361ee`, `kepegawaian` `#0d9488`, `keuangan` `#d97706`, `@media print` & styling Data Table Pro).
  - Salin aset lokal `sweetalert2`, `html2pdf`, `qrcode`, `sortablejs` ke `assets/vendor/` dari `/Users/irfandydk/antigravity/QR-SAR/assets/vendor/`, pindahkan/bundel `chart.umd.min.js` lokal di `assets/vendor/chartjs/` (verifikasi tidak ada `https://cdn.` wajib saat runtime).
  - Buat `nginx.conf.sample` untuk subfolder `/sarsip`: `client_max_body_size 100M;`, `location ^~ /sarsip/uploads/ { deny all; return 403; }`, `location ~* ^/sarsip/(config|core|helpers|models|services|controllers|views|database|docs|vendor|tests|libs)/ { deny all; return 403; }`, security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`), dan blok PHP-FPM ke `index.php`.

- [ ] **Step 4: Implementasikan `config/`, `core/`, `helpers/`, dan `database/migrations/001–004` + `database/migrate.php`**
  - `config/app.php`: `APP_TIMEZONE = 'Asia/Makassar'`, konstanta `ROLES` (`['administrator','admin','kepegawaian','keuangan']`), `SPPD_JENIS` (`['mandiri','kolektif']`), `SPPD_KATEGORI` (`['jaldis_umum','operasi_sar','latihan','siaga_khusus']`).
  - `config/database.php`: baca env `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` dengan default lokal (`localhost`, `db_sarsip`, `root`, `''`) dan fallback `config/koneksi.php` tidak diexpose ke web.
  - `001_alter_core_tables.php`: idempoten cek `INFORMATION_SCHEMA` sebelum `ALTER TABLE` — normalisasi role tak dikenal → `admin`, ubah `users.role` ke `ENUM('administrator','admin','kepegawaian','keuangan') NOT NULL DEFAULT 'admin'`; tambah kolom `app_settings` (`kode_unit_pencipta`, `kota_instansi`, `kode_satker`, `tgl_dipa`, `nomor_dipa`, `id_pejabat_ppk`, `id_pejabat_bendahara`, `sptjm_kode_klas`, `sptjm_start_urut`); `pegawai` (`pangkat_golongan`, `tingkat_biaya`, `tanggal_lahir`, `no_rekening`, `nama_bank`); `cuti_permohonan` (`nomor_urut`); `master_jenis_naskah` (`pola_nomor`, `butuh_sifat`, `butuh_tujuan`, `is_active`); `penomoran_surat` (`sifat_surat`, `created_by`); `documents` (`tgl_terima`).
  - `002_create_keuangan_tables.php`: `master_akun_mak`, `master_sbu`, `sppd_perjalanan`, `sppd_peserta`, `sppd_sptjm` persis sesuai kolom & FK §13.1 spek.
  - `003_create_canvas_drafts.php`: `document_canvas_drafts` dengan `source_hash VARCHAR(64) NULL`, `rev INT DEFAULT 1`, `UNIQUE KEY uq_doc_canvas (doc_type, ref_id, sub_id)`.
  - `004_seed_defaults_and_accounts.php`: idempoten seed akun `administrator` dan `keuangan` dengan `password_hash(..., PASSWORD_BCRYPT)` dari env `SEED_ADMIN_PASSWORD` / `SEED_KEUANGAN_PASSWORD` atau random 16 karakter yang dicetak sekali ke stdout CLI (tanpa menyimpan plaintext di git), update `app_settings` default Kendari (`SARKDI`, `Kendari`, `614816`, `KU.006`, `sptjm_start_urut=1`, default PPK & Bendahara bila cocok di `pejabat`), update `pola_nomor` 5 jenis eksisting + seed `Nota Dinas` (`ND`), `Undangan` (`UN`, `butuh_tujuan=1`), `Surat Edaran` (`SE`), `Surat Masuk` (`SM`), serta contoh `master_akun_mak` (`3948.QHC.001.411.524111` / `524111`) dan `master_sbu` (`130000` Posko, `260000` Lapangan) bila tabel masih kosong.
  - Jalankan `php database/migrate.php && php database/migrate.php` dan `npm run build:css`.

- [ ] **Step 5: Verifikasi test lulus & Commit**
  - Run: `php database/migrate.php && php database/migrate.php && php tests/test_migrations_and_helpers.php && npm run build:css`
  - Expected: migrasi ke-2 melaporkan `0 migrations pending`, seluruh assertion PASS, `assets/css/tailwind.css` terbuat.
  - Commit: `git add composer.json composer.lock package.json tailwind.config.js nginx.conf.sample assets/css/tailwind.src.css assets/css/tailwind.css assets/vendor config/app.php config/database.php core helpers database tests/bootstrap.php tests/test_migrations_and_helpers.php && git commit -m "feat: add MVC core, Tailwind build, vendor assets, helpers, Nginx config, and idempotent migrations"`

---

### Task 2: Whitelist Router, CSRF, Auth/RBAC (4 Role + MD5 Auto-Rehash), `?action=file_view`, Layout Shell, Toast/Swal & `Data Table Pro`

**Files:**
- Create: `config/routes.php`, `core/Router.php`, `helpers/CsrfHelper.php`, `helpers/AuthHelper.php`
- Create: `models/UserModel.php`, `models/AppSettingModel.php`
- Create: `controllers/AuthController.php`, `controllers/FileViewController.php`
- Modify: `index.php` (ganti front controller lama dengan bootstrap MVC + security headers + session hardening + `Router::dispatch()`)
- Create: `views/layouts/app.php`, `views/layouts/auth.php`, `views/layouts/print.php`
- Create: `views/components/sidebar.php`, `views/components/header.php`, `views/components/datatable_pro.php`
- Create: `views/auth/landing.php`
- Create: `assets/js/app.js`, `assets/js/datatable_pro.js`
- Test: `tests/test_auth_rbac_csrf_fileview.php`

**Interfaces:**
- Consumes: `Database::pdo()`, `Controller`, `Model`, `SecurityHelper`, `AppUrlHelper`, `FlashHelper`.
- Produces:
  - `CsrfHelper::token(): string`, `field(): string`, `validate(?string $token): bool`, `requireValid(): void` (403 JSON untuk `?api=` atau flash+redirect/403 untuk POST).
  - `AuthHelper::startSecureSession(): void`, `user(): ?array`, `id(): int`, `role(): string`, `isLoggedIn(): bool`, `hasRole(string|array $roles): bool`, `requireLogin(): void`, `requireRoles(array $roles): void` (HTTP 403), `login(array $userRow): void` (`session_regenerate_id(true)`), `logout(): void`.
  - `UserModel::findByUsername(string $u): ?array`, `verifyAndRehash(string $username, string $plainPassword): ?array`, `all(): array`, `find(int $id): ?array`, `create(array $data): int`, `update(int $id, array $data): bool`, `resetPassword(int $id, string $newPass): bool`, `delete(int $id): bool`.
  - `AppSettingModel::get(): array`, `update(array $data): bool`.
  - `FileViewController::serve(): void` melayani `?action=file_view&scope=doc|cuti|profil|asset&id=...&variant=asli|signed|inline` dan `&hash=...` (khusus QR publik).
  - JS global di `assets/js/app.js`: `window.apiFetch(url, options)` (auto `X-CSRF-Token`), `window.showToast(message, type, title)`, `window.confirmAction({title, text, confirmText, isDanger}): Promise<boolean>`, `window.toggleAppTheme()`.
  - JS global di `assets/js/datatable_pro.js`: `window.DataTablePro.init(tableOrSelector, options)` (Search + `<mark>` via `createTextNode`, Click-to-Sort `aria-sort` + `Intl.Collator('id', {numeric:true})`, Multi-Filter dropdown/pills + Reset, Pagination `10/25/50/100` + navigasi halaman + counter `Menampilkan X–Y dari Z`, Bulk select bar opsional).

- [ ] **Step 1: Tulis test gagal `tests/test_auth_rbac_csrf_fileview.php`**
  - Uji:
    - `test_md5_auto_rehash`: buat user dummy ber-hash `md5('rahasia123')` di transaksi/rollback atau cleanup; panggil `UserModel::verifyAndRehash()` → return array user dan kolom DB `password` diawali `'$2y$'` dan `password_verify('rahasia123', $hash)` true.
    - `test_login_throttle_5_failures`: 5 kegagalan beruntun memicu status terkunci sementara (HTTP 429 / error message throttle).
    - `test_router_rejects_unlisted_page_and_lfi`: `?page=../../config/database` dan `?page=unknown_xyz` mengembalikan HTTP `404` tanpa `include` file arbitrer.
    - `test_csrf_rejects_missing_or_wrong_token`: `CsrfHelper::validate('') === false`, `validate('wrong') === false`, `validate(CsrfHelper::token()) === true`.
    - `test_file_view_blocks_traversal_and_private`: `FileViewController::resolveSafePath('doc_asli', '../../config/database.php')` melempar/return `null` (403/404); user role `keuangan` tidak bisa akses dokumen privat `admin` (403); hash `validasi_qr` sah mengizinkan preview PDF dokumen tsb.
    - `test_no_native_alert_confirm_in_new_js`: grep `assets/js/app.js` & `assets/js/datatable_pro.js` bebas dari `window.alert(`, `window.confirm(`, `window.prompt(`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_auth_rbac_csrf_fileview.php`
  - Expected: FAIL (class/file belum ada).

- [ ] **Step 3: Implementasikan Router, CSRF, Auth/RBAC, `UserModel`, `AppSettingModel`, `FileViewController`, `index.php`**
  - `config/routes.php` mendaftarkan seluruh whitelist route Fase 1–4 (`page`, `action`, `api`) beserta `method`, `controller`, `actionMethod`, `roles` (`null` untuk publik seperti `landing`, `validasi_qr`, `login`, `file_view` hash), dan `csrf` (true default untuk non-GET). Route yang belum dibangun diarahkan dengan status placeholder atau diaktifkan per task.
  - `AuthHelper::startSecureSession()` mengatur `httponly=true`, `samesite='Lax'`, `use_strict_mode=1`, `secure` otomatis saat HTTPS.
  - `index.php` mengirim headers `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, menyetel timezone `Asia/Makassar`, dan memanggil `Router::dispatch()`.
  - `FileViewController` memeriksa `basename` + `realpath` di dalam direktori `uploads/` target, cek otorisasi session/role (atau hash `documents.file_hash` untuk QR publik), dan kirim `Content-Type` sesuai `finfo_file()` + `X-Content-Type-Options: nosniff`.

- [ ] **Step 4: Bangun Layout Tailwind (`app`, `auth`, `print`), Sidebar/Header Role-Aware, `views/auth/landing.php`, `assets/js/app.js`, dan `assets/js/datatable_pro.js`**
  - `sidebar.php`: menu menyesuaikan tepat 4 role (§6.1 spek), desktop collapsible (`sidebar-minimized` tersimpan di `localStorage`) + mobile `<dialog>` drawer.
  - `views/components/datatable_pro.php` & `assets/js/datatable_pro.js`: adaptasi fitur Highlight `<mark>` aman & `Intl.Collator` dari `QR-SAR/assets/js/saas_datatable.js` + tambah **Pagination penuh** (`10/25/50/100`, Pertama/Sebelumnya/Angka/Berikutnya/Terakhir, ringkasan `Menampilkan X–Y dari Z`), Multi-Filter (select/pills + Reset), dan Bulk Bar opsional.
  - `assets/js/app.js`: SweetAlert2 Toast `position: 'top-end'` (auto-render dari `<script id="flashMessages" type="application/json">`), `confirmAction()` adaptif Light/Dark mode, dan `apiFetch()` dengan `X-CSRF-Token`.
  - Rebuild Tailwind (`npm run build:css`).

- [ ] **Step 5: Verifikasi test lulus & Commit**
  - Run: `php tests/test_auth_rbac_csrf_fileview.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add index.php config/routes.php core/Router.php helpers/CsrfHelper.php helpers/AuthHelper.php models/UserModel.php models/AppSettingModel.php controllers/AuthController.php controllers/FileViewController.php views/layouts views/components views/auth/landing.php assets/js/app.js assets/js/datatable_pro.js assets/css/tailwind.css tests/test_auth_rbac_csrf_fileview.php && git commit -m "feat: add whitelist router, 4-role RBAC with MD5 auto-rehash, CSRF, file_view, Tailwind layout, Toast/Swal, and Data Table Pro"`

---

### Task 3: Dashboard Role-Aware (Shell), Profil, Kelola User, Pengaturan Satker/DIPA, Pejabat TTD & View-Safe Backup/Restore

**Files:**
- Create: `models/PejabatModel.php`, `services/BackupService.php`
- Create: `controllers/DashboardController.php`, `controllers/ProfileController.php`, `controllers/UserController.php`, `controllers/SettingController.php`, `controllers/PejabatController.php`, `controllers/BackupController.php`
- Create: `views/dashboard/index.php`, `views/admin/profil.php`, `views/admin/users.php`, `views/admin/user_form.php`, `views/admin/pengaturan.php`, `views/admin/pejabat.php`, `views/admin/backup_restore.php`
- Modify: `config/routes.php` (daftarkan route Task 3)
- Test: `tests/test_admin_master_and_backup.php`

**Interfaces:**
- Consumes: Task 1–2 (`AuthHelper`, `CsrfHelper`, `UserModel`, `AppSettingModel`, `UploadHelper`, `DataTablePro`, `app.js`).
- Produces:
  - `PejabatModel::all(bool $onlyActive = false): array`, `find(int $id): ?array`, `create(array $data): int`, `update(int $id, array $data): bool`, `delete(int $id): bool`.
  - `BackupService::generateSqlDump(): string` (memisahkan `BASE TABLE` dari `VIEW`: `SHOW FULL TABLES`, menulis `CREATE TABLE` + `INSERT` hanya untuk `BASE TABLE`, lalu `CREATE OR REPLACE VIEW` untuk `VIEW`), `createUploadsZip(): string`, `restoreSql(string $filePath): array`.

- [ ] **Step 1: Tulis test gagal `tests/test_admin_master_and_backup.php`**
  - Uji:
    - `test_rbac_user_setting_backup_administrator_only`: role `admin`, `kepegawaian`, `keuangan` mendapat HTTP `403` untuk route `data_user`, `pengaturan`, `backup_restore`; `admin` **bisa** mengakses `data_pejabat` (HTTP 200); `administrator` bisa mengakses semuanya.
    - `test_user_form_only_offers_four_active_roles`: `UserController` menolak role lama `'pic_admin'` / `'user'` (validasi server mengembalikan error).
    - `test_backup_sql_separates_base_tables_and_views`: output `BackupService::generateSqlDump()` memuat `INSERT INTO` untuk tabel nyata dan `CREATE OR REPLACE` untuk 5 SQL views (`view_sk`, `view_surat_keluar`, `view_surat_masuk`, `view_surat_perintah`, `view_surat_pernyataan`) serta **tidak** memuat `INSERT INTO \`view_`.
    - `test_pengaturan_saves_satker_and_dipa_fields`: update `kode_unit_pencipta`, `kota_instansi`, `kode_satker`, `tgl_dipa`, `nomor_dipa`, `id_pejabat_ppk`, `id_pejabat_bendahara`, `sptjm_kode_klas`, `sptjm_start_urut` tersimpan dan terbaca kembali via `AppSettingModel::get()`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_admin_master_and_backup.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan `PejabatModel`, `BackupService`, 6 controller, dan 7 view Tailwind + Data Table Pro**
  - `BackupService`: gunakan `SHOW FULL TABLES`, escaping PDO `quote()`, tanpa `INSERT` ke SQL views; `BackupController` khusus `administrator` + CSRF untuk restore (dan POST + CSRF untuk trigger download/backup).
  - `UserController` & `views/admin/user_form.php`: hanya 4 role (`administrator`, `admin`, `kepegawaian`, `keuangan`), reset password custom/input aman (bukan hardcoded lemah `'admin'`), cegah `administrator` menghapus akun sendiri.
  - `SettingController` & `views/admin/pengaturan.php`: tab *Identitas & Logo/Kop* + tab *Keuangan, DIPA & Penomoran* (`kode_unit_pencipta`, `kota_instansi`, `kode_satker`, `tgl_dipa`, `nomor_dipa`, default PPK/Bendahara, `sptjm_kode_klas`, `sptjm_start_urut`).
  - `DashboardController` & `views/dashboard/index.php`: tampilan awal role-aware (kartu ringkasan dinamis per pilar yang nanti diisi penuh di Task 5, Task 8, Task 9).
  - `ProfileController`: update nama/foto (via `UploadHelper` & preview via `?action=file_view`) dan ganti password bcrypt.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_admin_master_and_backup.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php models/PejabatModel.php services/BackupService.php controllers/DashboardController.php controllers/ProfileController.php controllers/UserController.php controllers/SettingController.php controllers/PejabatController.php controllers/BackupController.php views/dashboard views/admin assets/css/tailwind.css tests/test_admin_master_and_backup.php && git commit -m "feat: add role-aware dashboard shell, profile, user management, DIPA settings, pejabat, and view-safe backup"`

---

### Task 4: Master Jenis Naskah & Klasifikasi + Penomoran Surat Atomik Perka BNPP

**Files:**
- Create: `helpers/NumberingHelper.php`
- Create: `models/JenisNaskahModel.php`, `models/KlasifikasiModel.php`, `models/PenomoranModel.php`
- Create: `controllers/MasterKategoriController.php`, `controllers/PenomoranController.php`
- Create: `views/admin/master_kategori.php`, `views/arsip/penomoran.php`
- Modify: `config/routes.php`
- Test: `tests/test_numbering_perka_bnpp.php`

**Interfaces:**
- Consumes: `Database::pdo()`, `AppSettingModel`, `DateHelper::bulanRomawi()`, `AuthHelper`, `CsrfHelper`, `DataTablePro`.
- Produces:
  - `NumberingHelper::formatPattern(string $pattern, array $tokens): string` (token: `{KODE}`, `{SIFAT}`, `{URUT}`, `{URUT3}`, `{KLAS}`, `{BULAN}`, `{UNIT}`, `{TAHUN}`).
  - `PenomoranModel::generate(array $input, int $userId): array` (transaksi `FOR UPDATE`, mengembalikan row baru; melempar `InvalidArgumentException` untuk `Surat Masuk` karena pencatatan eksternal tidak di-generate).
  - `PenomoranModel::listAll(array $filters = []): array`, `listUnused(): array`, `listForSptSelect(): array` (semua nomor terdaftar/terarsip untuk E-SPPD, kecuali `Surat Masuk`), `markUsed(int $idPenomoran): void`, `delete(int $idPenomoran): bool`.

- [ ] **Step 1: Tulis test gagal `tests/test_numbering_perka_bnpp.php`**
  - Uji:
    - `test_surat_keluar_unified_yearly_counter`: generate 2 nomor `Surat Keluar` di tahun 2099 (sifat `B` lalu sifat `R`) → menghasilkan `B-001/.../SARKDI-2099` lalu `R-002/.../SARKDI-2099` (counter **gabungan** lintas sifat, bukan reset ke 001), dan tahun 2100 reset ke `B-001`.
    - `test_sprin_uses_unit_code_from_app_settings`: mengubah `kode_unit_pencipta` ke `SARKDI` menghasilkan `SPRIN-001/OPS.02.01/IX/SARKDI-2099`.
    - `test_surat_masuk_cannot_auto_generate`: `PenomoranModel::generate(['kategori' => 'Surat Masuk', ...])` melempar exception.
    - `test_keuangan_read_only_penomoran`: role `keuangan` mendapat HTTP `200` pada GET `penomoran_surat` (hanya lihat & copy referensi SPT) dan HTTP `403` pada POST generate/hapus maupun `master_kategori`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_numbering_perka_bnpp.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan `NumberingHelper`, 3 model, 2 controller, dan 2 view Data Table Pro**
  - `PenomoranModel::generate()` memakai transaksi DB + `SELECT MAX(nomor_urut) FROM penomoran_surat WHERE YEAR(tanggal) = ? AND kategori = ? FOR UPDATE` sehingga atomic.
  - `views/arsip/penomoran.php`: tabs/filter per jenis naskah, modal Generate Nomor menampilkan dropdown `Sifat Surat` (`B`, `R`, `SR`, `T`) hanya bila `butuh_sifat=1` dan field `Tujuan` bila `butuh_tujuan=1`, tombol salin nomor memakai Toast `top-end`; tombol tambah/generate/hapus disembunyikan & diblokir server untuk role `keuangan`.
  - `views/admin/master_kategori.php`: tab *Jenis Naskah & Pola Perka BNPP* (CRUD `nama_jenis`, `kode_jenis`, `pola_nomor`, `butuh_sifat`, `butuh_tujuan`, `is_active` + preview live contoh nomor) dan tab *Klasifikasi Arsip* (179 kode eksisting, Data Table Pro).

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_numbering_perka_bnpp.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php helpers/NumberingHelper.php models/JenisNaskahModel.php models/KlasifikasiModel.php models/PenomoranModel.php controllers/MasterKategoriController.php controllers/PenomoranController.php views/admin/master_kategori.php views/arsip/penomoran.php assets/css/tailwind.css tests/test_numbering_perka_bnpp.php && git commit -m "feat: add Perka BNPP numbering engine, master jenis naskah/klasifikasi, and read-only keuangan access"`

---

### Task 5: Input Arsip 2 Mode, Retensi Otomatis, Arsip Aktif/Inaktif & Laporan Tahunan Terpadu

**Files:**
- Create: `models/DocumentModel.php`, `models/DocSignerModel.php`, `services/RetentionService.php`
- Create: `controllers/ArsipController.php`, `controllers/LaporanArsipController.php`
- Create: `views/arsip/input_arsip.php`, `views/arsip/list.php`, `views/arsip/edit.php`, `views/arsip/aktif.php`, `views/arsip/inaktif.php`, `views/arsip/laporan.php`, `views/arsip/cetak_laporan.php`, `views/arsip/cetak_laporan_tahunan.php`
- Modify: `controllers/DashboardController.php`, `views/dashboard/index.php` (isi metrik & chart pilar Arsip), `config/routes.php`
- Test: `tests/test_arsip_retention_laporan.php`

**Interfaces:**
- Consumes: `PenomoranModel`, `KlasifikasiModel`, `JenisNaskahModel`, `PejabatModel`, `UploadHelper`, `FileViewController`, `DataTablePro`, `Chart.js` lokal.
- Produces:
  - `RetentionService::syncExpired(): int` (`UPDATE documents SET status_retensi='inaktif' WHERE status_retensi='aktif' AND tgl_retensi IS NOT NULL AND tgl_retensi < CURDATE()`), `extendRetention(int $idDoc, string $opsi): bool` (`1 Tahun`, `2 Tahun`, `3 Tahun`, `5 Tahun`, `10 Tahun`, `Permanen`, atau `YYYY-MM-DD`).
  - `DocumentModel::createFromPenomoran(...)`, `createSuratMasuk(...)`, `update(...)`, `deleteWithFiles(int $idDoc): bool`, `listByFilter(array $filters): array`, `yearlyMatrix(int $tahun): array` (mengembalikan `['categories' => [...], 'months' => [1..12 => [...]], 'totals' => [...]]`).
  - `DocSignerModel::syncPending(int $idDoc, array $pejabatIds): void`, `listByDoc(int $idDoc): array`, `listAllQueue(): array`.

- [ ] **Step 1: Tulis test gagal `tests/test_arsip_retention_laporan.php`**
  - Uji:
    - `test_surat_masuk_does_not_require_penomoran`: simpan `Surat Masuk` dengan nomor pengirim manual, `tgl_terima`, `asal_surat`, PDF valid → tersimpan tanpa menyentuh `penomoran_surat`.
    - `test_internal_archive_marks_penomoran_used`: simpan arsip mode 1 dari `id_penomoran` → `penomoran_surat.status_terpakai === 'sudah'` dan SHA-256 `file_hash` terisi.
    - `test_retention_auto_moves_expired_to_inaktif`: dokumen dengan `tgl_retensi = kemarin` dan `status_retensi='aktif'` otomatis berubah menjadi `'inaktif'` saat `RetentionService::syncExpired()` dipanggil; dokumen `tgl_retensi = NULL` (Permanen) tetap `'aktif'`.
    - `test_yearly_matrix_counts_all_categories`: dengan 1 Surat Masuk (Jan 2098) dan 1 SPRIN (Mar 2098), `yearlyMatrix(2098)` melaporkan bulan 1 `Surat Masuk === 1`, bulan 3 `Surat Perintah === 1`, dan `grand_total === 2`.
    - `test_rbac_arsip_blocks_kepegawaian_and_keuangan`: kedua role mendapat HTTP `403`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_arsip_retention_laporan.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan `DocumentModel`, `DocSignerModel`, `RetentionService`, controller, dan seluruh view Arsip + Laporan Tahunan**
  - `input_arsip.php`: 2 tab/mode jelas — *Mode 1: Dari Penomoran Internal* & *Mode 2: Surat Masuk (Eksternal)* (`tgl_terima`), pilihan retensi `1/2/3/5/10 Tahun`, `Permanen`, atau *Tanggal Kustom*, multi-select pejabat TTD QR.
  - `aktif.php` & `inaktif.php`: panggil `RetentionService::syncExpired()` saat masuk; `inaktif.php` menyediakan *Penilaian Kembali*, *Tetapkan Permanen*, *Unduh ZIP Terpilih* (ZipArchive aman), dan *Musnahkan* (konfirmasi SweetAlert2 + hapus file fisik aman).
  - `laporan.php`: Tab *Laporan Periode* (filter tanggal, kategori, klasifikasi, retensi, cetak Portrait/Landscape) & Tab *Laporan Tahunan Terpadu* (pilih tahun → kartu ringkasan, grafik Chart.js bulanan, tabel matriks 12 bulan × seluruh kategori + cetak Rekap Tahunan & Daftar Lengkap Tahunan).
  - Semua link lihat/unduh PDF diarahkan ke `?action=file_view&scope=doc&id=...`.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_arsip_retention_laporan.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php models/DocumentModel.php models/DocSignerModel.php services/RetentionService.php controllers/ArsipController.php controllers/LaporanArsipController.php controllers/DashboardController.php views/dashboard/index.php views/arsip assets/css/tailwind.css tests/test_arsip_retention_laporan.php && git commit -m "feat: add 2-mode archive input, auto retention, and yearly correspondence matrix report"`

---

### Task 6: Tanda Tangan QR (Kompatibel `validasi_qr`) & Alat PDF Hardened

**Files:**
- Create: `services/QrSignService.php`, `services/PdfToolService.php`
- Create: `controllers/TtdQrController.php`, `controllers/PdfToolsController.php`
- Create: `views/arsip/tanda_tangan.php`, `views/arsip/form_ttd.php`, `views/auth/validasi_qr.php`, `views/arsip/tools_pdf.php`
- Modify: `config/routes.php`
- Test: `tests/test_ttd_qr_and_pdf_tools.php`

**Interfaces:**
- Consumes: `DocumentModel`, `DocSignerModel`, `PejabatModel`, `AppUrlHelper`, `FileViewController`, `UploadHelper`, `FPDI`, `chillerlan/php-qrcode`, `assets/js/pdf.min.js`, `assets/vendor/sortablejs/`.
- Produces:
  - `QrSignService::stamp(int $idDoc, int $idPejabat, array $qrPlacements): array` (membuat URL validasi memakai `AppUrlHelper::url('?page=validasi_qr&hash=' . $fileHash)`, membubuhkan QR PNG via `chillerlan/php-qrcode` + `FPDI`, mengupdate `doc_signers` & `documents.signed_file_hash`).
  - `PdfToolService::merge(array $pdfPaths): string`, `split(string $pdfPath, string $pageRanges): string` (menggunakan `FPDI` tanpa string interpolation shell; jika Ghostscript terdeteksi gunakan `escapeshellarg()`).

- [ ] **Step 1: Tulis test gagal `tests/test_ttd_qr_and_pdf_tools.php`**
  - Uji:
    - `test_validasi_qr_uses_dynamic_url_and_file_view`: HTML halaman `?page=validasi_qr&hash={validHash}` menampilkan status Valid, riwayat penandatangan, dan `iframe` menunjuk ke `?action=file_view&scope=doc&hash={validHash}` (bukan `uploads/doc_signed/...` langsung).
    - `test_validasi_qr_invalid_hash_returns_404`: hash acak mengembalikan HTTP `404` yang rapi (Tailwind) tanpa stack trace.
    - `test_qr_sign_service_stamps_pdf_and_updates_db`: membuat PDF 1 halaman via `FPDF`, memanggil `QrSignService::stamp()` → file `SIGNED_*.pdf` terbentuk > 0 byte, `doc_signers.status === 'signed'`, `documents.signed_file_hash` terisi.
    - `test_pdf_tool_service_merge_and_split`: gabungkan 2 PDF 1 halaman → PDF 2 halaman; split halaman `2` → PDF 1 halaman; range invalid (`../../etc`) ditolak exception.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_ttd_qr_and_pdf_tools.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan `QrSignService`, `PdfToolService`, 2 controller, dan 4 view Tailwind**
  - Pastikan URL publik `index.php?page=validasi_qr&hash=...` **persis kompatibel** dengan QR yang sudah tercetak sebelumnya.
  - Perbaiki bug RBAC & `uploader_id` (di kode lama kolomnya tidak ada, yang benar `id_user`).

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_ttd_qr_and_pdf_tools.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php services/QrSignService.php services/PdfToolService.php controllers/TtdQrController.php controllers/PdfToolsController.php views/arsip/tanda_tangan.php views/arsip/form_ttd.php views/arsip/tools_pdf.php views/auth/validasi_qr.php assets/css/tailwind.css tests/test_ttd_qr_and_pdf_tools.php && git commit -m "feat: migrate QR signing, public validation via file_view, and hardened PDF tools"`

---

### Task 7: Shared Word-Canvas Engine (Gaya SMEAC `QR-SAR`), PDF Exporter & Word `.docx` Export

**Files:**
- Create: `helpers/DocStyleHelper.php`
- Create: `models/DocumentCanvasModel.php`
- Create: `services/DocumentCanvasService.php`, `services/WordExportService.php`
- Create: `controllers/DocCanvasApiController.php`
- Create: `views/components/doc_canvas_editor.php`
- Create: `assets/js/doc_canvas_editor.js`, `assets/js/pdf_document_exporter.js`
- Modify: `config/routes.php` (daftarkan `?api=canvas_save`, `?api=canvas_reset`, `?action=canvas_export_docx`)
- Test: `tests/test_doc_canvas_engine.php`

**Interfaces:**
- Consumes: `Database::pdo()`, `AuthHelper`, `CsrfHelper`, `AppSettingModel`, `PhpOffice\PhpWord\PhpWord`, `/Users/irfandydk/antigravity/QR-SAR/assets/js/pdf_document_exporter.js` (referensi algoritma potong halaman aman), `QR-SAR/assets/js/pages/renops_dokumen.js` (referensi floating toolbar & undo/redo).
- Produces:
  - `DocStyleHelper::sanitizeTextOverrides(array $raw): array` (plain-text only, strip tag HTML/kontrol berbahaya), `sanitizeStyles(array $raw): array` (allowlist font `Arial|Times New Roman|Calibri|Georgia|Tahoma|Verdana|Courier New`, size `7..24`, `bold`/`italic`/`underline` bool, align `left|center|right|justify`, lineHeight `1|1.15|1.25|1.4|1.5|1.75`), `globalCssVars(array $global): string`, `elementInlineStyle(array $props): string`.
  - `DocumentCanvasModel::find(string $docType, int $refId, int $subId = 0): ?array`, `save(string $docType, int $refId, int $subId, array $overrides, array $styles, string $sourceHash, int $expectedRev, int $userId): array` (melempar `RuntimeException` kode `409` jika `$expectedRev` tidak cocok), `reset(string $docType, int $refId, int $subId): bool`.
  - `DocumentCanvasService::resolve(string $docType, int $refId, int $subId = 0): array` (`['doc_type', 'ref_id', 'sub_id', 'meta', 'fields', 'overrides', 'styles', 'rev', 'source_hash', 'is_stale', 'can_edit', 'back_url', 'title']`), `authorizeDoc(string $docType, int $refId): void` (`cuti` → `administrator|kepegawaian`, `sppd_*` → `administrator|keuangan`).
  - `WordExportService::exportDocx(array $doc, string $outputPath): void` (menghasilkan `.docx` valid ber-kop instansi, menerapkan `overrides` dan font/size global dari `styles`).
  - `views/components/doc_canvas_editor.php` + `assets/js/doc_canvas_editor.js`: shell meja kerja A4, lencana `Otomatis`/`Disunting`, banner non-blokir jika `is_stale`, banner nominal/nomor tidak mengubah DB, `contenteditable="plaintext-only"` + sanitasi paste teks polos (nol `innerHTML`), `Ctrl+S` save dengan `rev`, Undo/Redo (`Ctrl+Z`/`Ctrl+Y`), floating format toolbar di bawah layar (minimizable ke pil `Aa Format`), tombol `Cetak`, `Unduh PDF`, `Unduh Word (.docx)`, `Reset ke Data Asli`.

- [ ] **Step 1: Tulis test gagal `tests/test_doc_canvas_engine.php`**
  - Uji:
    - `test_doc_style_helper_strips_xss_and_invalid_css`: input `fontFamily: 'Comic;background:url(javascript:alert(1))'`, `fontSize: 99`, `text: '<script>alert(1)</script>Halo'` dibersihkan sehingga font ditolak/fallback, size clamped ke `24`, dan `<script>` hilang/escaped.
    - `test_canvas_optimistic_lock_409`: simpan draf `rev=1` → sukses jadi `rev=2`; simpan lagi dengan `expectedRev=1` → melempar kode `409`.
    - `test_canvas_source_hash_detects_stale_without_erasing_overrides`: simpan override pada `source_hash = 'aaa'`; saat `resolve()` mendapat data sumber berbeda (`'bbb'`), `is_stale === true` dan `overrides` tetap utuh.
    - `test_canvas_api_rbac_and_csrf`: request `canvas_save` untuk `doc_type='sppd_sptjm'` oleh role `kepegawaian` atau tanpa CSRF → HTTP `403`.
    - `test_word_export_service_creates_valid_docx`: memanggil `WordExportService::exportDocx()` dengan kontrak dummy + override → file `.docx` terbuat, merupakan arsip ZIP valid berisi `word/document.xml` yang memuat teks override.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_doc_canvas_engine.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan engine Word-Canvas backend & frontend + `WordExportService` + `pdf_document_exporter.js`**
  - Adaptasi `assets/js/pdf_document_exporter.js` dari `QR-SAR` (zoom dinormalkan ke `1` saat render, pemotongan halaman aman antar-baris piksel, dukungan multi-sheet A4 portrait/landscape).
  - `assets/js/doc_canvas_editor.js`: tanpa `innerHTML`, tanpa `window.alert`/`confirm`, pakai `window.apiFetch` & `window.showToast` & `window.confirmAction`.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_doc_canvas_engine.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php helpers/DocStyleHelper.php models/DocumentCanvasModel.php services/DocumentCanvasService.php services/WordExportService.php controllers/DocCanvasApiController.php views/components/doc_canvas_editor.php assets/js/doc_canvas_editor.js assets/js/pdf_document_exporter.js assets/css/tailwind.css tests/test_doc_canvas_engine.php && git commit -m "feat: add shared SMEAC-style Word-Canvas editor, optimistic lock, PDF exporter, and docx export"`

---

### Task 8: Master Pegawai Diperluas, Hari Libur, Manajemen Cuti & Formulir Cuti Word-Canvas

**Files:**
- Create: `models/PegawaiModel.php`, `models/HariLiburModel.php`, `models/CutiModel.php`
- Create: `controllers/PegawaiController.php`, `controllers/HariLiburController.php`, `controllers/CutiController.php`
- Create: `views/kepegawaian/pegawai.php`, `views/kepegawaian/hari_libur.php`, `views/kepegawaian/input_cuti.php`, `views/kepegawaian/edit_cuti.php`, `views/kepegawaian/riwayat_cuti.php`, `views/kepegawaian/rekap_cuti.php`, `views/kepegawaian/laporan_cuti.php`, `views/kepegawaian/cetak_laporan_cuti.php`
- Create: `views/kepegawaian/doc_cuti.php` (single-source renderer partial untuk `doc_type='cuti'`)
- Modify: `services/DocumentCanvasService.php`, `services/WordExportService.php` (tambahkan resolver & docx builder `'cuti'`), `controllers/DashboardController.php`, `views/dashboard/index.php` (isi metrik & chart pilar Cuti), `config/routes.php`
- Test: `tests/test_pegawai_and_cuti.php`

**Interfaces:**
- Consumes: `DocumentCanvasService`, `WordExportService`, `DateHelper`, `UploadHelper`, `NumberingHelper`, `AuthHelper`, `CsrfHelper`, `DataTablePro`.
- Produces:
  - `PegawaiModel::all(): array`, `find(int $id): ?array`, `create(array $data): int`, `updateFull(int $id, array $data): bool`, `updateFinancialFields(int $id, array $data): bool` (hanya `pangkat_golongan`, `tingkat_biaya`, `tanggal_lahir`, `no_rekening`, `nama_bank`), `delete(int $id): bool`, `importCsv(string $path): int` (menerima CSV format lama 6 kolom maupun format baru 11 kolom, delimiter `;` atau `,`).
  - `CutiModel::previewNextNomor(string $tgl): array` (`['nomor_urut' => int, 'nomor_surat' => string]` memakai pola `{URUT3}/KP.06/{BULAN}/{UNIT}-{TAHUN}`), `create(array $data): int`, `update(int $id, array $data): bool`, `approve(int $id, ?string $fileBukti = null, ?int $approvedBy = null): bool` (upload PDF **opsional**; potong kuota `N-2 → N-1 → N`), `delete(int $id): bool` (dipakai juga untuk penolakan; bila `approved`, kuota dikembalikan).
  - `HariLiburModel::all(): array`, `allDates(): array`, `create(string $tgl, string $ket): int`, `delete(int $id): bool`.

- [ ] **Step 1: Tulis test gagal `tests/test_pegawai_and_cuti.php`**
  - Uji:
    - `test_pegawai_csv_imports_legacy_6_and_new_11_columns`: kedua format CSV terimport rapi dengan kolom baru (`pangkat_golongan`, `tingkat_biaya`, `tanggal_lahir`, `no_rekening`, `nama_bank`).
    - `test_keuangan_can_only_update_financial_fields_of_pegawai`: role `keuangan` sukses update `no_rekening` & `pangkat_golongan`, namun nama/NIP/jabatan tidak berubah, dan request tambah/hapus pegawai mengembalikan HTTP `403`.
    - `test_cuti_approve_without_pdf_and_deduct_n2_n1_n`: saldo awal `N-2=2, N-1=3, N=12`; approve cuti `6` hari **tanpa** PDF → sukses, saldo menjadi `N-2=0, N-1=0, N=11`.
    - `test_cuti_delete_rejects_and_refunds_if_approved`: hapus cuti `approved` 6 hari mengembalikan saldo; hapus cuti `pending` tidak mengubah saldo.
    - `test_cuti_auto_number_and_manual_override`: `previewNextNomor()` menghasilkan `001/KP.06/.../SARKDI-{tahun}` otomatis; jika user mengirim nomor manual kustom `'099/KP.06/XII/SARKDI-2099'`, nilai manual disimpan utuh.
    - `test_doc_cuti_renders_via_word_canvas_and_exports_docx`: `DocumentCanvasService::resolve('cuti', $id)` mengembalikan field stabil (`data-field-key`), prefix cetak `SIC. {nomor_surat}`, dan `WordExportService::exportDocx()` menghasilkan `.docx` valid.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_pegawai_and_cuti.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan 3 model, 3 controller, 9 view Kepegawaian + integrasi Word-Canvas `'cuti'`**
  - `views/kepegawaian/riwayat_cuti.php`: tombol *Setujui* membuka modal SweetAlert2/form dengan **upload PDF opsional**; tombol *Tolak / Hapus* memakai modal konfirmasi SweetAlert2 (tidak ada status `rejected`); tombol *Formulir Cuti* membuka Word-Canvas Editor.
  - `views/kepegawaian/pegawai.php`: sembunyikan tombol Tambah/Import/Hapus dan kunci field non-keuangan bagi role `keuangan`.
  - `views/kepegawaian/doc_cuti.php`: template Formulir Permintaan & Pemberian Cuti blok I–VIII (data pegawai, masa kerja otomatis `tmt_cpns`/fallback NIP, jenis cuti, alasan, catatan cuti `N-1`/`N`, alamat, TTD atasan & pejabat) dengan `data-field-key` & `data-style-key`.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_pegawai_and_cuti.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php models/PegawaiModel.php models/HariLiburModel.php models/CutiModel.php controllers/PegawaiController.php controllers/HariLiburController.php controllers/CutiController.php controllers/DashboardController.php services/DocumentCanvasService.php services/WordExportService.php views/kepegawaian views/dashboard/index.php assets/css/tailwind.css tests/test_pegawai_and_cuti.php && git commit -m "feat: migrate pegawai and cuti with optional PDF approval, auto/manual SIC numbering, and Word-Canvas form"`

---

### Task 9: Master Akun/MAK, Master SBU (2 Skema) & Dashboard Keuangan E-SPPD

**Files:**
- Create: `models/MasterMakModel.php`, `models/MasterSbuModel.php`
- Create: `controllers/MasterMakController.php`, `controllers/MasterSbuController.php`, `controllers/KeuanganDashboardController.php`
- Create: `views/keuangan/master_mak.php`, `views/keuangan/master_sbu.php`, `views/keuangan/dashboard.php`
- Modify: `controllers/DashboardController.php`, `views/dashboard/index.php` (isi pilar Keuangan pada dashboard `administrator` dan arahkan `keuangan` ke metrik Keuangan), `config/routes.php`
- Test: `tests/test_keuangan_master_and_dashboard.php`

**Interfaces:**
- Consumes: `Database::pdo()`, `AuthHelper`, `CsrfHelper`, `DateHelper`, `DataTablePro`.
- Produces:
  - `MasterMakModel::all(bool $onlyActive = false): array`, `find(int $id): ?array`, `serapanByMak(int $tahun): array` (hanya `status IN ('aktif','selesai')`), `create()`, `update()`, `delete()`.
  - `MasterSbuModel::all(array $filters = []): array`, `listKota(int $tahun): array`, `listUangSaku(?string $kategori, int $tahun): array`, `create()`, `update()`, `delete()`.
  - `KeuanganDashboardController::index(): void` menyediakan 4 KPI (`total_spt`, `sppd_aktif`, `pegawai_dinas_hari_ini`, `total_serapan` + breakdown 4 kategori), `agenda_hari_ini`, `calendar_events` (bulan terpilih, kode warna 4 kategori), dan `dokumen_terkini` (Data Table Pro).

- [ ] **Step 1: Tulis test gagal `tests/test_keuangan_master_and_dashboard.php`**
  - Uji:
    - `test_master_sbu_supports_two_schemas`: simpan 1 tarif `jaldis_kota` dan 1 tarif `uang_saku_kegiatan` (`operasi_sar`); query filter mengembalikan sesuai skema.
    - `test_serapan_counts_only_aktif_and_selesai`: dengan 4 perjalanan pada MAK yang sama (`draft=100k`, `batal=200k`, `aktif=300k`, `selesai=500k`), `serapanByMak()` mengembalikan `800000`.
    - `test_rbac_keuangan_masters_block_admin_and_kepegawaian`: role `admin` dan `kepegawaian` mendapat HTTP `403`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_keuangan_master_and_dashboard.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan 2 model, 3 controller, dan 3 view Tailwind (Kalender bulanan JS murni + Data Table Pro)**
  - `views/keuangan/dashboard.php`: Agenda Dinas Hari Ini (`tgl_berangkat <= CURDATE() <= tgl_kembali`, status `aktif`/`selesai`), kalender bulanan interaktif berwarna per kategori (`Jaldis Umum`, `Operasi SAR`, `Latihan`, `Siaga Khusus`), 4 KPI, pintasan aksi cepat (`Buat Perjalanan Dinas`, `Master SBU`, `Master MAK`, `Rekap Dinas`), tabel dokumen terkini.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_keuangan_master_and_dashboard.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php models/MasterMakModel.php models/MasterSbuModel.php controllers/MasterMakController.php controllers/MasterSbuController.php controllers/KeuanganDashboardController.php controllers/DashboardController.php views/keuangan/master_mak.php views/keuangan/master_sbu.php views/keuangan/dashboard.php views/dashboard/index.php assets/css/tailwind.css tests/test_keuangan_master_and_dashboard.php && git commit -m "feat: add Master MAK, dual-schema Master SBU, and E-SPPD dashboard with calendar"`

---

### Task 10: Form 1 Pintu Perjalanan Dinas (`Mandiri`/`Kolektif` × 4 Kategori) & Generator `SPTJM` Otomatis

**Files:**
- Create: `models/SppdModel.php`, `models/SptjmModel.php`
- Create: `controllers/SppdController.php`
- Create: `views/keuangan/sppd_list.php`, `views/keuangan/sppd_form.php`, `views/keuangan/sppd_detail.php`
- Modify: `config/routes.php`
- Test: `tests/test_sppd_and_sptjm.php`

**Interfaces:**
- Consumes: `PenomoranModel`, `PegawaiModel`, `PejabatModel`, `MasterSbuModel`, `MasterMakModel`, `AppSettingModel`, `DateHelper`, `TerbilangHelper`, `AuthHelper`, `CsrfHelper`, `DataTablePro`.
- Produces:
  - `SppdModel::saveWithPeserta(array $trip, array $pesertaRows, int $userId, bool $isAdminOverride = false): int` (menghitung ulang seluruh subtotal peserta, menolkan `ikut_biaya = 0`, menolak nilai negatif, memvalidasi `total_biaya` perjalanan di server, cek kunci pasca-SPTJM untuk non-`administrator`).
  - `SppdModel::findDetail(int $idSppd): ?array`, `listByFilter(array $filters): array`, `updateStatus(int $idSppd, string $status, bool $isAdminOverride = false): bool`, `delete(int $idSppd, bool $isAdminOverride = false): bool`, `checkPaguWarning(int $idMak, float $nominalBaru, ?int $excludeSppdId = null): ?array`.
  - `SptjmModel::generateForSppd(int $idSppd, int $userId, array $overrides = []): array` (hanya boleh jika `sppd_perjalanan.status === 'selesai'`; transaksi `FOR UPDATE` per `tahun`; format `{sptjm_kode_klas}/{URUT}/{BULAN_ROMAWI}/{UNIT}-{TAHUN}` **tanpa zero-padding**; hormati `sptjm_start_urut` di tahun kosong dan reset ke `1` pada tahun baru; `ppn`/`pph` flat rupiah tanpa mengurangi bruto `jumlah`).

- [ ] **Step 1: Tulis test gagal `tests/test_sppd_and_sptjm.php`**
  - Uji:
    - `test_server_recalculates_costs_and_excludes_ikut_biaya_zero`: kirim 3 peserta (`1×260000`, `1×130000`, `1×260000` dengan `ikut_biaya=0`) serta `total_biaya` POST palsu `99999999` → server menyimpan `total_biaya === 390000` dan menolak nominal negatif.
    - `test_pagu_warning_is_non_blocking`: perjalanan yang membuat serapan melebihi `pagu_anggaran` MAK tetap tersimpan dan `checkPaguWarning()` mengembalikan pesan peringatan.
    - `test_sptjm_gate_requires_selesai_status`: `generateForSppd()` pada perjalanan `draft` dan `aktif` melempar exception; setelah status diubah ke `selesai`, sukses terbit dengan nomor `KU.006/84/...` (bila `sptjm_start_urut = 84` dan tahun kosong) lalu perjalanan berikutnya `85`, dan di tahun baru reset ke `1`.
    - `test_sptjm_locks_trip_for_keuangan_but_allows_administrator`: pasca-SPTJM terbit, `saveWithPeserta` / `updateStatus` / `delete` oleh `keuangan` ditolak (`403`/exception), sedangkan `administrator` dengan flag override eksplisit diizinkan (dan nomor `sppd_sptjm` tidak didaur ulang).
    - `test_sptjm_ppn_pph_keeps_gross_jumlah`: `jumlah=1820000`, `ppn=100000`, `pph=20000` menyimpan `jumlah === 1820000`, `ppn === 100000`, `pph === 20000`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_sppd_and_sptjm.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan `SppdModel`, `SptjmModel`, `SppdController`, dan 3 view Tailwind**
  - `sppd_form.php`: 1 form terpadu — radio **Jenis SPD** (`Mandiri` / `Kolektif`), pilih **Kategori** (`Jaldis Umum`, `Operasi SAR`, `Latihan`, `Siaga Khusus`), dropdown **Nomor SPT** dari `PenomoranModel::listForSptSelect()` (tampilkan info non-blokir bila nomor sudah dipakai perjalanan lain), `dasar_spt`, `tembusan_spt`, `nomor_spd` opsional, `lama_hari` auto inklusif, pilih 1 Pegawai Utama + multi-select Pegawai Pengikut, baris biaya per peserta dengan auto-fill SBU yang bebas di-override + checkbox `ikut_biaya` + `no_rekening` auto-fill + preview live *Terbilang*.
  - `sppd_detail.php`: tombol *Ubah Status* (`draft` → `aktif` → `selesai` / `batal`), tombol *Terbitkan SPTJM Otomatis* (aktif hanya saat `status === 'selesai'` & belum punya SPTJM; form edit PPN/PPh flat rupiah), kartu tautan ke seluruh dokumen Word-Canvas sesuai jenis (`Mandiri`/`Kolektif`), dan lencana terkunci pasca-SPTJM.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_sppd_and_sptjm.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php models/SppdModel.php models/SptjmModel.php controllers/SppdController.php views/keuangan/sppd_list.php views/keuangan/sppd_form.php views/keuangan/sppd_detail.php assets/css/tailwind.css tests/test_sppd_and_sptjm.php && git commit -m "feat: add unified E-SPPD form, server-verified cost calculator, and selesai-gated SPTJM auto-numbering"`

---

### Task 11: 6 Template Dokumen E-SPPD di Editor Word-Canvas + Laporan Keuangan

**Files:**
- Create: `views/keuangan/doc_sheets/spt.php` (`sppd_spt`)
- Create: `views/keuangan/doc_sheets/spd_kolektif.php` (`sppd_spd_kolektif`, transkrip `IMG_4815`, ejaan baku `Pertolongan`)
- Create: `views/keuangan/doc_sheets/sppd_mandiri_visum.php` (`sppd_mandiri`, `sub_id=id_peserta`, Halaman 1 SPD + Halaman 2 Lembar Visum Blok I–VII)
- Create: `views/keuangan/doc_sheets/uang_saku.php` (`sppd_uang_saku`, transkrip `IMG_4814`)
- Create: `views/keuangan/doc_sheets/rincian_biaya.php` (`sppd_rincian_biaya`, per peserta + `sub_id=0` Daftar Nominatif Gabungan)
- Create: `views/keuangan/doc_sheets/sptjm.php` (`sppd_sptjm`, transkrip verbatim `IMG_4813`)
- Create: `controllers/LaporanKeuanganController.php`, `views/keuangan/laporan.php`, `views/keuangan/cetak_laporan.php`
- Modify: `services/DocumentCanvasService.php`, `services/WordExportService.php` (daftarkan seluruh 6 `doc_type` E-SPPD), `config/routes.php`
- Test: `tests/test_esppd_docs_and_laporan.php`

**Interfaces:**
- Consumes: `DocumentCanvasService`, `WordExportService`, `SppdModel`, `SptjmModel`, `TerbilangHelper`, `DateHelper`, `DataTablePro`.
- Produces: seluruh 6 dokumen E-SPPD siap sunting di Editor Word-Canvas (`?page=doc_canvas&type=...&ref=...&sub=...`), siap `Cetak`, `Unduh PDF`, dan `Unduh Word (.docx)`, plus halaman Rekap/Laporan Keuangan berfilter Tahun/Bulan/Kategori/Jenis SPD/Status.

- [ ] **Step 1: Tulis test gagal `tests/test_esppd_docs_and_laporan.php`**
  - Uji:
    - `test_spd_kolektif_matches_img4815_structure_and_spelling`: HTML `sppd_spd_kolektif` memuat `"Kantor Pencarian dan Pertolongan Kendari"` (tanpa typo `"Pertongan"`), 10 baris poin, grid pengikut bernomor 1..N menggunakan `data-field-key` stabil berbasis `id_peserta`, dan `nomor_spd` default = `nomor_spt`.
    - `test_sppd_mandiri_renders_two_sheets_with_visum`: HTML `sppd_mandiri` memiliki 2 elemen `.page-sheet` (Halaman 1 SPD + Halaman 2 Lembar Visum Blok I–VII).
    - `test_uang_saku_excludes_ikut_biaya_zero_and_matches_total`: dengan 1 peserta `ikut_biaya=0`, peserta tsb tidak muncul di tabel `sppd_uang_saku`, total cocok dengan `sppd_perjalanan.total_biaya`, dan memuat *terbilang*.
    - `test_sptjm_verbatim_text_and_docx_export`: `sppd_sptjm` memuat teks verbatim §9.5 (`"bertanggung jawab secara formal dan material"`, `"bukti-bukti pengeluaran anggaran"`, `"Demikian surat pernyataan ini dibuat dengan sebenarnya."`), dan seluruh 6 `doc_type` menghasilkan `.docx` valid via `WordExportService::exportDocx()`.
    - `test_laporan_keuangan_filters_accurately`: filter kombinasi `kategori='operasi_sar'`, `jenis_spd='kolektif'`, `status='selesai'` mengembalikan baris & total yang tepat.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**
  - Run: `php tests/test_esppd_docs_and_laporan.php`
  - Expected: FAIL.

- [ ] **Step 3: Implementasikan 6 partial Word-Canvas E-SPPD, extender `DocumentCanvasService` & `WordExportService`, serta Laporan Keuangan**
  - Gunakan `data-field-key` berbasis `id_peserta` (bukan index baris) untuk seluruh baris berulang peserta agar aman terhadap reorder/hapus.
  - Pastikan semua teks output melalui `e()` dan setiap nominal memakai `font-mono tabular-nums` di UI / format rupiah baku `Rp 1.820.000` di dokumen cetak.

- [ ] **Step 4: Verifikasi test lulus & Commit**
  - Run: `php tests/test_esppd_docs_and_laporan.php && npm run build:css`
  - Expected: seluruh assertion PASS.
  - Commit: `git add config/routes.php services/DocumentCanvasService.php services/WordExportService.php controllers/LaporanKeuanganController.php views/keuangan/doc_sheets views/keuangan/laporan.php views/keuangan/cetak_laporan.php assets/css/tailwind.css tests/test_esppd_docs_and_laporan.php && git commit -m "feat: add 6 E-SPPD Word-Canvas templates (SPT, SPD, SPPD+Visum, Uang Saku, Rincian Biaya, SPTJM) and keuangan reports"`

---

### Task 12: Pembersihan Kode Legacy, Audit Keamanan Otomatis, Full Test Suite & Verifikasi Live 4 Role

**Files:**
- Delete: file prosedural Bootstrap 5 lama yang telah digantikan (`controllers/cek_login.php`, `controllers/logout.php`, `controllers/proses_*.php`, `controllers/ajax_search.php`, `controllers/download_template_pegawai.php`, `logic/dashboard_data.php`, `logic/backup_data.php`, `components/doc_toolbar.php`, `assets/theme.css`, serta seluruh file `views/*.php` lama di level root `views/` setelah dipastikan tidak dirujuk lagi)
- Delete: `cookies.txt`, `server_log.txt` (file residu debug lokal jika tidak dipakai)
- Create: `tests/test_security_audit.php`, `tests/run_all.php`
- Test: `tests/run_all.php` + smoke test HTTP & browser pada `http://localhost:8081`

**Interfaces:**
- Consumes: seluruh hasil Task 1–11.
- Produces: repositori bersih bebas Bootstrap 5 / legacy prosedural, laporan audit keamanan PASS, seluruh test PASS, Tailwind build produksi terbaru, dan verifikasi live 4 role di server lokal.

- [ ] **Step 1: Tulis `tests/test_security_audit.php` dan `tests/run_all.php`**
  - Audit otomatis memindai seluruh file `.php`, `.js`, dan `.css` aktif (kecuali `vendor/`, `assets/vendor/`, `tests/`, `docs/`):
    - 0 pemakaian `mysqli_query(` / `mysqli_connect(` / `md5(` (kecuali helper rehash login legacy di `UserModel::verifyAndRehash` yang diberi penanda eksplisit).
    - 0 pemakaian `window.alert(`, `window.confirm(`, `window.prompt(`, atau `\balert(` / `\bconfirm(` di JS aplikasi.
    - 0 referensi CDN `cdn.jsdelivr.net/npm/bootstrap` atau `bootstrap.min.css`.
    - 0 link langsung `<a href="uploads/` atau `<iframe src="uploads/` pada `views/`.
    - Pastikan seluruh route POST/PUT/DELETE/API mutasi di `config/routes.php` memiliki `csrf => true` dan `roles` eksplisit.
    - Pastikan `uploads/.htaccess` (lapisan pertahanan tambahan jika dijalankan di Apache) tetap ada dan memblokir eksekusi skrip PHP.
  - `tests/run_all.php` menjalankan seluruh 12 file test (`test_migrations_and_helpers.php` s.d. `test_security_audit.php`) dan mengembalikan exit code `0` hanya jika semuanya PASS.

- [ ] **Step 2: Hapus file legacy Bootstrap/prosedural yang sudah digantikan & rebuild Tailwind**
  - Cek dengan `grep` sebelum hapus agar `config/koneksi.php` (atau file apapun yang masih dipakai test/kompatibilitas) tidak terputus; pindahkan kredensial dev lokal ke `config/database.php` sebelum hapus `config/koneksi.php` bila sudah nol referensi.
  - Jalankan `npm run build:css`.

- [ ] **Step 3: Jalankan seluruh suite pengujian & sintaks check PHP**
  - Run: `find config core helpers models services controllers views database tests -name '*.php' -exec php -l {} + && php tests/run_all.php`
  - Expected: nol syntax error, seluruh suite test PASS (`exit 0`).

- [ ] **Step 4: Verifikasi live di server lokal `http://localhost:8081` (tanpa error PHP/DB/console)**
  - Pastikan dev server lokal masih hidup (restart bila perlu).
  - Uji HTTP `GET /` (landing/login Tailwind 200 OK), lalu gunakan browser subagent untuk login/verifikasi tampilan utama 4 role (`administrator`, `admin`, `kepegawaian`, `keuangan`), Data Table Pro (search/sort/filter/pagination), Toast `top-end`, Word-Canvas Editor Cuti & E-SPPD, dan `?page=validasi_qr&hash=invalid` (404 rapi) — pastikan tidak ada error console/jaringan 500 maupun tampilan terpotong.
  - Pastikan data uji sementara yang dibuat saat test sudah dibersihkan dari `db_sarsip`.

- [ ] **Step 5: Commit pembersihan & test suite**
  - Run: `git status -sb` (pastikan `.DS_Store` tidak ikut ter-stage)
  - Commit: `git status -sb` lalu stage hanya file aplikasi/test terkait (pastikan tidak ada `.DS_Store` yang ikut ter-stage; hapus `cookies.txt` & `server_log.txt` dari tracking bila tracked) dan jalankan `git commit -m "chore: remove legacy Bootstrap procedural files and add security audit + test runner"`.
