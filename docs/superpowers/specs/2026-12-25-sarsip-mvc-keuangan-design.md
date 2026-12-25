# Spesifikasi Desain — Transformasi E-SAR (`sarsip`) ke PHP Native MVC, Tailwind CSS, Editor Word-Canvas (Gaya SMEAC QR-SAR), & Modul Keuangan E-SPPD

- **Tanggal:** 2026-12-25
- **Instansi:** Kantor Pencarian dan Pertolongan Kelas A Kendari (Badan Nasional Pencarian dan Pertolongan / Basarnas)
- **Status:** Final — Menunggu Persetujuan Pengguna untuk Lanjut ke Rencana Implementasi
- **Ukuran Proyek:** Proyek Penuh (5 Fase Implementasi Terukur)

---

## 1. Konteks, Tujuan, dan Alasan

Aplikasi **E-SAR (`sarsip`)** saat ini merupakan aplikasi PHP prosedural berbasis Bootstrap 5 + MySQLi yang melayani arsip surat, tanda tangan QR, alat PDF, dan manajemen cuti kepegawaian. Kode eksisting memiliki beberapa keterbatasan:

1. **Struktur & Keamanan:** Query SQL, logika bisnis, dan HTML tercampur di dalam file `views/*.php`; routing `index.php` masih menggunakan `file_exists("views/{$page}.php")` tanpa whitelist; password masih menggunakan `md5()`; pengecekan role tersebar di puluhan file dan tidak konsisten; belum ada perlindungan CSRF terpusat.
2. **Pemisahan Peran:** Baru terdapat role `admin` dan `kepegawaian` (akun `admin` saat ini justru tidak bisa membuka halaman cuti). Belum ada akun **Administrator** (akses penuh lintas modul) maupun akun **Keuangan**.
3. **Arsip & Penomoran Surat:** Pola penomoran baru satu format tetap, **Surat Masuk** belum memiliki jalur input tanpa reservasi nomor internal, perpindahan retensi `aktif → inaktif` belum berjalan otomatis, dan belum ada **Laporan Tahunan Terpadu** seluruh jenis surat.
4. **Keuangan / Perjalanan Dinas:** Belum ada modul E-SPPD. Pembuatan SPT, SPD/SPPD, Daftar Penerimaan Uang Saku / Rincian Biaya, dan SPTJM masih dilakukan secara terpisah (Word, Excel, hitung manual).
5. **Editor Dokumen & UI/UX:** Formulir cetak masih HTML statis (`cetak_cuti.php`), belum memiliki kemampuan edit langsung di kertas A4 bergaya **SMEAC `QR-SAR`**. UI/UX belum seragam: tabel belum memakai komponen Data Table Pro terpadu dan notifikasi masih mencampur `alert()`/`confirm()` browser dengan SweetAlert2.

**Tujuan utama:** Mengubah E-SAR menjadi satu aplikasi administrasi dinas terpadu (Manajemen Surat & Arsip Perka BNPP, Kepegawaian/Cuti, dan Keuangan/E-SPPD) dengan arsitektur **PHP Native MVC + Tailwind CSS + JS**, tabel seragam **Data Table Pro**, notifikasi **SweetAlert2 seragam + Toast kanan atas**, **Editor Word-Canvas bergaya SMEAC `QR-SAR`** untuk seluruh dokumen cetak, dan standar keamanan produksi.

---

## 2. Goals, Non-Goals, & Anti-Goals

### Goals
- RBAC terpusat 4 peran: `administrator`, `admin`, `kepegawaian`, dan `keuangan`, lengkap dengan akun baru `administrator` dan `keuangan`.
- Penyempurnaan manajemen surat & arsip sesuai **Perka BNPP** (pola nomor fleksibel per jenis naskah, jalur input Surat Masuk tanpa nomor internal, retensi otomatis `aktif → inaktif`, dan Laporan Tahunan Terpadu seluruh jenis surat).
- Modul Kepegawaian fokus pada **Manajemen Cuti** (mempertahankan logika kuota `N-2 → N-1 → N`, hari libur, import CSV pegawai) yang ditingkatkan UI/UX-nya dan formulir cetaknya memakai **Editor Word-Canvas**.
- Modul **Keuangan / E-SPPD** terpadu: Dashboard & Kalender dinas, Master SBU & MAK, form 1 pintu untuk **2 jenis SPD** (`Mandiri` dan `Kolektif`) × **4 kategori kegiatan** (`Jaldis Umum`, `Operasi SAR`, `Latihan`, `Siaga Khusus`), SPT memilih dari penomoran arsip, **SPTJM auto-number mandiri** (`KU.006/...`), kalkulasi biaya + *terbilang* otomatis, serta ekspor **Cetak, PDF, dan Word (`.docx`)** lewat **Editor Word-Canvas**.
- Migrasi menyeluruh antarmuka ke **PHP Native MVC + Tailwind CSS**, seluruh tabel data menggunakan **Data Table Pro** (Search, Sort, Filter, Pagination), serta notifikasi **SweetAlert2 seragam + Toast kanan atas**.
- Penerapan standar keamanan menyeluruh (PDO prepared statements, CSRF, bcrypt auto-rehash, RBAC server-side, strict XSS escaping, upload aman, routing whitelist, security headers).
- Mempertahankan 100% data eksisting di database `db_sarsip`.

### Non-Goals
- Fitur kepegawaian di luar cuti (absensi harian, SKP, penggajian, kenaikan pangkat, mutasi).
- Sistem akuntansi/anggaran keuangan penuh di luar E-SPPD & pertanggungjawaban perjalanan dinas (SPM/SP2D penuh, rekonsiliasi bank, integrasi live ke SAKTI/OMSPAN).
- Integrasi API live ke aplikasi `QR-SAR` atau layanan eksternal.
- Arsitektur multi-tenant untuk banyak satuan kerja.

### Anti-Goals
- Menghilangkan atau merusak data lama `db_sarsip` (termasuk 179 kode `klasifikasi_arsip`, `users`, `pegawai`, `pejabat`, `cuti_*`, `documents`, `penomoran_surat`).
- Memutus tautan publik QR validasi dokumen yang sudah beredar (`index.php?page=validasi_qr&hash=...`).
- Mencampur dua framework CSS (Bootstrap 5 dan Tailwind CSS) dalam aplikasi hasil akhir.
- Menyisakan `window.alert()`, `window.confirm()`, SQL string concatenation, aksi tulis tanpa CSRF, atau pengecekan role hanya di sisi tampilan/sidebar.
- Menghasilkan PDF/Word yang terpotong, berubah orientasi sembarangan, atau tidak mencerminkan suntingan pengguna di Editor Word-Canvas.

---

## 3. Constraints & Kompatibilitas

- **Runtime & Deployment:** PHP `8.2+` (lingkungan lokal terverifikasi: PHP `8.5.8` dengan ekstensi `pdo_mysql`, `mysqli`, `gd`, `mbstring`, `curl`, `zip`, `fileinfo`), MySQL (`db_sarsip`). **Server produksi menggunakan Nginx** pada subfolder **`/sarsip`** (pengembangan lokal mendukung root `/` seperti `http://localhost:8081` maupun subfolder `/sarsip`).
- **Composer (`composer.json`):** Mempertahankan `setasign/fpdf ^1.8`, `setasign/fpdi ^2.6`, `chillerlan/php-qrcode ^5.0`, serta menambahkan `phpoffice/phpword` untuk ekspor `.docx` native dari server.
- **Tailwind CSS:** Menggunakan `tailwindcss@3.4.17` yang dikompilasi lokal via `package.json` (`assets/css/tailwind.src.css` → `assets/css/tailwind.css --minify`). Server produksi cukup menyajikan file CSS hasil build tanpa perlu menjalankan Node.js saat runtime.
- **Aset Vendor Lokal:** Library JS/CSS inti (SweetAlert2, Chart.js, html2pdf.js, qrcode.js, pdf.js, Sortable.js) dibundel lokal di `assets/vendor/` agar aplikasi tetap berfungsi stabil di jaringan intranet/lokal tanpa bergantung CDN.
- **Migrasi Database Aditif & Idempoten:** Seluruh perubahan skema ditulis sebagai skrip migrasi berurutan di `database/migrations/` dan dijalankan via `php database/migrate.php` dengan tabel pencatat `schema_migrations`.
- **Kompatibilitas Mundur:**
  - Route publik `index.php?page=validasi_qr&hash=...` tetap dipertahankan.
  - Password lama berbasis `md5()` pada akun `admin` dan `kepegawaian` otomatis ter-upgrade ke `password_hash()` (bcrypt) saat pengguna pertama kali berhasil login.
  - View SQL eksisting (`view_sk`, `view_surat_keluar`, `view_surat_masuk`, `view_surat_perintah`, `view_surat_pernyataan`) tetap dijaga kompatibilitasnya atau tidak dipecahkan oleh kolom baru aditif.

---

## 4. Pendekatan Arsitektur yang Dipertimbangkan & Dipilih

| Pendekatan | Ringkasan | Trade-off | Status |
|---|---|---|---|
| **Opsi A — Evolusi Modular Bootstrap 5** | Menambah file helper RBAC, modul Keuangan, dan Editor di atas struktur prosedural Bootstrap 5 saat ini. | Cepat dikerjakan, tetapi mewarisi pencampuran SQL+HTML, keamanan inkonsisten, dan UI lama. | Ditolak |
| **Opsi B — Hybrid (Prosedural + Mini-MVC)** | Arsip/Cuti tetap Bootstrap 5 prosedural, hanya modul Keuangan & Editor yang memakai Mini-MVC + Tailwind. | Menghasilkan dua arsitektur & dua sistem UI berbeda dalam satu aplikasi; pemeliharaan berat. | Ditolak |
| **Opsi C — Migrasi Penuh ke PHP Native MVC + Tailwind CSS + Data Table Pro + Shared Word-Canvas Editor** | Menata ulang seluruh aplikasi ke PHP Native MVC bersih, 1 sistem UI Tailwind CSS, komponen Data Table Pro seragam, notifikasi Toast/SweetAlert2 terpadu, Shared Word-Canvas Editor, dan hardening keamanan menyeluruh. | Pengerjaan lebih besar dan bertahap (5 fase), tetapi menghasilkan satu arsitektur rapi, aman, konsisten, dan siap dikembangkan jangka panjang. | **Dipilih Pengguna** |

---

## 5. Arsitektur PHP Native MVC & Struktur Direktori

```text
sarsip/
├── index.php                       # Front controller tunggal (bootstrap, security headers, session hardening, dispatch)
├── nginx.conf.sample               # Konfigurasi produksi Nginx untuk subfolder /sarsip (blokir uploads/, folder internal, 100M, headers)
├── composer.json                   # fpdf, fpdi, php-qrcode, phpoffice/phpword
├── package.json                    # Build Tailwind CSS v3.4.17 ke assets/css/tailwind.css
├── tailwind.config.js
├── config/
│   ├── app.php                     # Konstanta app, timezone Asia/Makassar (WITA), role & kategori enums
│   ├── database.php                # Koneksi PDO singleton (ERRMODE_EXCEPTION, EMULATE_PREPARES=false)
│   └── routes.php                  # Whitelist eksplisit route page, action, dan JSON API
├── core/
│   ├── Router.php                  # Dispatcher ?page=, ?action=, ?api= + cek HTTP method & middleware role/CSRF
│   ├── Controller.php              # Base controller: render(), json(), redirect(), flash()
│   └── Model.php                   # Base model: akses PDO + helper transaksi
├── helpers/
│   ├── AuthHelper.php              # Session, role check, requireLogin(), requireRoles(), menu visibility
│   ├── CsrfHelper.php              # Generate, validasi header X-CSRF-Token & field _csrf
│   ├── SecurityHelper.php          # e(), sanitizeFilename(), rate-limit login, validation helpers
│   ├── FlashHelper.php             # Antrean toast/flash session (success/error/warning/info)
│   ├── NumberingHelper.php         # Engine pola nomor Perka BNPP & generator atomik SPTJM
│   ├── TerbilangHelper.php         # Konversi angka rupiah ke teks Bahasa Indonesia
│   ├── DocStyleHelper.php          # Allowlist properti CSS & sanitasi overrides Editor Word-Canvas
│   ├── UploadHelper.php            # Validasi MIME finfo, allowlist ekstensi, batas ukuran, nama acak
│   └── DateHelper.php              # Format tanggal Indonesia, bulan Romawi, hitung hari kerja cuti
├── models/
│   ├── UserModel.php
│   ├── AppSettingModel.php
│   ├── PegawaiModel.php
│   ├── PejabatModel.php
│   ├── KlasifikasiModel.php
│   ├── JenisNaskahModel.php
│   ├── PenomoranModel.php
│   ├── DocumentModel.php
│   ├── DocSignerModel.php
│   ├── CutiModel.php
│   ├── HariLiburModel.php
│   ├── MasterSbuModel.php
│   ├── MasterMakModel.php
│   ├── SppdModel.php
│   ├── SptjmModel.php
│   └── DocumentCanvasModel.php
├── services/
│   ├── RetentionService.php        # Sinkronisasi otomatis aktif -> inaktif & aksi penilaian ulang/musnah
│   ├── DocumentCanvasService.php   # Resolver kontrak data dokumen (Cuti, SPT, SPD, SPPD, Uang Saku, Rincian Biaya, SPTJM)
│   ├── WordExportService.php       # Generator .docx asli via phpoffice/phpword dari kontrak data + overrides
│   ├── QrSignService.php           # Pembubuhan QR TTD PDF (FPDI + chillerlan/php-qrcode)
│   ├── PdfToolService.php          # Merge & Split PDF
│   └── BackupService.php           # Backup DB/uploads & restore aman (khusus administrator)
├── controllers/
│   ├── AuthController.php
│   ├── DashboardController.php
│   ├── ProfileController.php
│   ├── UserController.php
│   ├── SettingController.php
│   ├── PejabatController.php
│   ├── PegawaiController.php
│   ├── PenomoranController.php
│   ├── ArsipController.php
│   ├── LaporanArsipController.php
│   ├── TtdQrController.php
│   ├── PdfToolsController.php
│   ├── BackupController.php
│   ├── CutiController.php
│   ├── HariLiburController.php
│   ├── KeuanganDashboardController.php
│   ├── MasterSbuController.php
│   ├── MasterMakController.php
│   ├── SppdController.php
│   ├── LaporanKeuanganController.php
│   └── DocCanvasApiController.php  # Endpoint JSON save/reset/export Word untuk Editor Word-Canvas
├── views/
│   ├── layouts/
│   │   ├── app.php                 # Shell utama: sidebar, header, toast container, script global
│   │   ├── auth.php                # Layout halaman login / validasi QR publik
│   │   └── print.php               # Layout cetak bersih (@media print)
│   ├── components/
│   │   ├── sidebar.php             # Collapsible desktop rail + mobile drawer (<dialog>), role-aware
│   │   ├── header.php              # Breadcrumb, toggle sidebar, toggle dark mode, menu profil
│   │   ├── datatable_pro.php       # Markup toolbar Search, Filter, Page Size, Pagination, Bulk Bar
│   │   └── doc_canvas_editor.php   # Shell toolbar atas, meja kerja A4, floating format toolbar
│   ├── auth/                       # landing/login, validasi_qr
│   ├── dashboard/                  # index (role-aware: administrator, admin, kepegawaian, keuangan)
│   ├── arsip/                      # penomoran, input_arsip, list, edit, aktif, inaktif, laporan, ttd_qr, form_ttd, tools_pdf
│   ├── kepegawaian/                # pegawai, input_cuti, edit_cuti, riwayat_cuti, rekap_cuti, laporan_cuti, hari_libur, doc_cuti
│   ├── keuangan/                   # dashboard, sppd_list, sppd_form, sppd_detail, master_sbu, master_mak, laporan, doc_sheets/*
│   └── admin/                      # users, user_form, pengaturan, master_kategori, pejabat, backup_restore, profil
├── assets/
│   ├── css/
│   │   ├── tailwind.src.css        # Design tokens, role accent CSS vars, dark mode, print rules
│   │   └── tailwind.css            # Hasil build minify
│   ├── js/
│   │   ├── app.js                  # Theme controller, fetch CSRF wrapper, Toast top-end & SweetAlert2 seragam
│   │   ├── datatable_pro.js        # Mesin Data Table Pro (Search+<mark>, Sort, Multi-Filter, Pagination, Bulk Select)
│   │   ├── doc_canvas_editor.js    # Mesin edit langsung kertas A4 + floating format toolbar + Undo/Redo
│   │   └── pdf_document_exporter.js# Ekspor PDF multi-halaman A4 anti-terpotong (adaptasi dari QR-SAR)
│   └── vendor/                     # Bundel lokal SweetAlert2, Chart.js, html2pdf.js, qrcode.js, pdf.js, Sortable.js
├── database/
│   ├── migrate.php                 # CLI runner idempoten berbasis tabel schema_migrations
│   └── migrations/                 # File SQL/PHP bernomor urut (001_..., 002_...)
└── uploads/                        # .htaccess blokir eksekusi PHP (doc_asli, doc_signed, cuti, profil, sppd)
```

*(Keputusan desain usulan kami: timezone aplikasi diseragamkan ke `Asia/Makassar` / WITA sesuai lokasi Kantor SAR Kendari.)*

---

## 6. RBAC 4 Peran, Akun Baru, & Tema Role

### 6.1 Matriks Hak Akses (Ditegakkan di Server-Side `AuthHelper::requireRoles`)

| Modul / Fitur | `administrator` | `admin` | `kepegawaian` | `keuangan` |
|---|:---:|:---:|:---:|:---:|
| Dashboard (konten menyesuaikan role) | Semua 3 pilar | Arsip | Cuti | Keuangan |
| Penomoran Surat (CRUD & Generate) | Ya | Ya | — | Lihat daftar (referensi SPT) |
| Arsip Surat (Input 2 mode, Semua, Kategori, Edit/Hapus) | Ya | Ya | — | — |
| Arsip Aktif & Inaktif + Retensi Otomatis | Ya | Ya | — | — |
| Tanda Tangan QR & Alat PDF | Ya | Ya | — | — |
| Laporan Arsip & Laporan Tahunan Terpadu | Ya | Ya | — | — |
| Master Kategori, Jenis Naskah & Klasifikasi | Ya | Ya | — | — |
| Kelola Pejabat TTD | Ya | Ya | — | — |
| Daftar Pegawai (CRUD penuh + Import CSV) | Ya | — | Ya | Lihat & lengkapi kolom keuangan* |
| Manajemen Cuti (Input, Edit, Setujui, Hapus/Tolak, Riwayat, Rekap, Laporan, Hari Libur, Editor Cuti) | Ya | — | Ya | — |
| Keuangan / E-SPPD (Dashboard, Kalender, Form Mandiri/Kolektif, Editor Dokumen, SPTJM, Rekap) | Ya | — | — | Ya |
| Master SBU & Master Akun/MAK | Ya | — | — | Ya |
| Kelola User | Ya | — | — | — |
| Pengaturan Umum, Logo/Kop & Pengaturan Satker/DIPA | Ya | — | — | — |
| Backup & Restore | Ya | — | — | — |
| Profil Sendiri (ganti nama, foto, password) | Ya | Ya | Ya | Ya |

*\*Kolom keuangan pada data pegawai yang boleh diperbarui oleh role `keuangan`: `pangkat_golongan`, `tingkat_biaya`, `tanggal_lahir`, `no_rekening`, dan `nama_bank` (tanpa akses tambah/hapus pegawai).*

*(Keputusan desain usulan kami: `Kelola User`, `Pengaturan Sistem`, dan `Backup & Restore` menjadi eksklusif milik `administrator`, sementara `admin` difokuskan pada operasional surat/arsip kantor. `admin` tetap dapat mengelola `Master Kategori/Klasifikasi` dan `Pejabat TTD` karena langsung dipakai pada aktivitas harian penomoran & TTD QR.)*

### 6.2 Akun Baru, Penghapusan Role Lama & Upgrade Password
- Role lama (`user`, `pic_admin`, `pic_keuangan`, `pic_ops`, `pic_sumberdaya`) sudah tidak aktif dan **dihapus** dari sistem RBAC. Migrasi menormalkan terlebih dahulu jika masih ada baris tak dikenal di `users.role` sebelum mengubah kolom menjadi `ENUM('administrator','admin','kepegawaian','keuangan') NOT NULL DEFAULT 'admin'`.
- Migrasi menambahkan 2 akun baru secara idempoten (tidak menimpa jika username sudah ada):
  - Username `administrator` (role `administrator`, nama: *Administrator Utama*).
  - Username `keuangan` (role `keuangan`, nama: *Pengelola Keuangan*).
  - Password awal di-hash dengan `password_hash()` (bcrypt) dan dihasilkan melalui env/konstanta setup lokal lalu ditampilkan sekali pada output migrasi (tidak disimpan plaintext di repositori), dengan catatan wajib segera diganti lewat menu Profil.
- Akun lama `admin` (administrasi kantor) dan `kepegawaian` tidak dihapus; hash `md5()` otomatis di-rehash ke bcrypt saat login sukses pertama.

### 6.3 Sistem Aksen Tema per Role (Light & Dark Mode)
- `administrator`: Slate + Orange/Basarnas (`#ea580c` / `#f97316`)
- `admin`: Indigo/Blue (`#4361ee` / `#3b82f6`)
- `kepegawaian`: Teal/Emerald (`#0d9488` / `#10b981`)
- `keuangan`: Amber/Gold (`#d97706` / `#f59e0b`)

---

## 7. Modul Manajemen Surat & Arsip (Perka BNPP)

### 7.1 Penomoran Surat Fleksibel Sesuai Perka BNPP
- Tabel `master_jenis_naskah` diperluas dengan kolom:
  - `pola_nomor VARCHAR(150)` — mendukung token `{KODE}`, `{SIFAT}`, `{URUT}`, `{URUT3}`, `{KLAS}`, `{BULAN}` (Romawi `I–XII`), `{UNIT}` (dari `app_settings.kode_unit_pencipta`, default `SARKDI`), `{TAHUN}`.
  - `butuh_sifat TINYINT(1) DEFAULT 0` — menampilkan dropdown derajat pengamanan surat (`B` Biasa, `R` Rahasia, `SR` Sangat Rahasia, `T` Terbatas).
  - `butuh_tujuan TINYINT(1) DEFAULT 0` — menggantikan pengecekan teks `includes("keluar")` di view lama.
  - `is_active TINYINT(1) DEFAULT 1`.
- Nilai awal pola per jenis (sesuai kode di `db_sarsip` & Perka BNPP):
  - `Surat Perintah` (`SPRIN`): `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` → `SPRIN-001/OPS.02.01/IX/SARKDI-2026`
  - `SK` (`SK`): `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}`
  - `Surat Keluar` (`B`, `butuh_sifat=1`, `butuh_tujuan=1`): `{SIFAT}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}`
  - `Surat Pernyataan` (`PNY`): `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}`
  - `Pengumuman` (`PENG`): `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}`
  - Tambahan seed jika belum ada: `Nota Dinas` (`ND`), `Undangan` (`UN`, `butuh_tujuan=1`), `Surat Edaran` (`SE`), serta kategori `Surat Masuk` (`SM`, khusus pencatatan eksternal tanpa generate nomor otomatis).
- Tabel `penomoran_surat` diperluas dengan `sifat_surat VARCHAR(10) NULL` dan `created_by INT NULL`.
- **Integritas Nomor Urut:** Generasi nomor dijalankan di dalam transaksi database (`SELECT MAX(nomor_urut) ... FOR UPDATE`) dengan pengelompokan per `YEAR(tanggal)` dan `kategori`, mencegah duplikasi nomor saat dua pengguna klik *Generate* bersamaan. Khusus **`Surat Keluar`** dengan derajat pengamanan (`B`, `R`, `SR`, `T`), seluruh sifat menggunakan **satu nomor urut tahunan gabungan** (`B-001`, `R-002`, `SR-003`, dst. pada `kategori = 'Surat Keluar'`).

### 7.2 Jalur Input Arsip (2 Mode)
1. **Mode 1 — Dari Penomoran Internal:** Pilih nomor dari `penomoran_surat` dengan `status_terpakai = 'belum'`; field nomor, tanggal, kategori, klasifikasi, perihal, tujuan terisi otomatis; saat arsip tersimpan, status nomor berubah menjadi `'sudah'`.
2. **Mode 2 — Surat Masuk (Eksternal):** Input manual `nomor_surat` pengirim, `asal_surat`, `tgl_surat`, `tgl_terima`, `perihal/judul`, `kode_klasifikasi`, file PDF, dan opsi retensi — **tidak** mewajibkan reservasi penomoran internal.

### 7.3 Retensi Arsip Otomatis (Aktif & Inaktif)
- `RetentionService::syncExpired()` dijalankan secara ringan saat membuka halaman Dashboard, Arsip Aktif, Arsip Inaktif, atau Laporan Arsip: memperbarui `documents` berstatus `'aktif'` menjadi `'inaktif'` apabila `tgl_retensi IS NOT NULL AND tgl_retensi < CURDATE()`.
- Opsi masa retensi saat input/edit arsip: `1 Tahun`, `2 Tahun`, `3 Tahun`, `5 Tahun`, `10 Tahun`, `Permanen` (`tgl_retensi = NULL`), atau *Tanggal Kustom*.
- Halaman **Arsip Inaktif** menyediakan aksi: *Penilaian Kembali* (perpanjang 1/2/3/5 tahun & kembalikan ke Aktif), *Tetapkan Permanen*, *Unduh ZIP Terpilih*, dan *Musnahkan* (konfirmasi SweetAlert2 + hapus record & file fisik secara aman).

### 7.4 Laporan Arsip & Laporan Tahunan Terpadu
- **Tab 1 — Laporan Periode:** Filter tanggal awal–akhir, kategori, klasifikasi, status retensi; Data Table Pro; cetak Portrait/Landscape.
- **Tab 2 — Laporan Tahunan Terpadu:** Pilih Tahun → ringkasan kartu per kategori, grafik batang/garis bulanan (Chart.js), **tabel matriks 12 bulan × seluruh jenis surat** (Surat Masuk, Surat Keluar, SK, Surat Perintah, Surat Pernyataan, Pengumuman, Nota Dinas, Undangan, Lainnya) + total per baris/kolom, serta tombol cetak **Rekap Tahunan** dan **Daftar Lengkap Seluruh Surat Tahun Tersebut**.

### 7.5 Fitur Pendukung Eksisting
- **Tanda Tangan QR (`tanda_tangan`, `form_ttd`, `validasi_qr`):** Dimigrasikan ke MVC + Tailwind dengan menjaga URL verifikasi publik `index.php?page=validasi_qr&hash=...` dan integrasi `QrSignService` (FPDI + `chillerlan/php-qrcode`).
- **Alat PDF (`tools_pdf`):** Merge & Split PDF dengan drag-and-drop lokal (`pdf.min.js` + `Sortable.min.js`) dalam UI Tailwind.
- **Backup & Restore (`backup_restore`):** Khusus `administrator`, terproteksi CSRF, validasi ekstensi & path aman.

---

## 8. Modul Kepegawaian (Manajemen Cuti & Master Pegawai)

- **Perluasan Tabel `pegawai`:**
  - `pangkat_golongan VARCHAR(100) NULL` (mis. `Pengatur Tk. I (II/d)`)
  - `tingkat_biaya ENUM('A','B','C','D') NOT NULL DEFAULT 'C'`
  - `tanggal_lahir DATE NULL` (dibutuhkan untuk kolom 8 SPD Kolektif)
  - `no_rekening VARCHAR(50) NULL` (dibutuhkan untuk Daftar Penerimaan Uang Saku)
  - `nama_bank VARCHAR(80) NULL`
- **Import CSV Pegawai:** Template baru mencakup seluruh kolom di atas; parser tetap menerima file CSV format lama (6 kolom) agar tidak memutus file lama pengguna.
- **Alur & Aturan Cuti (Terkonfirmasi):**
  - Mempertahankan perhitungan hari kerja (dikurangi akhir pekan & `hari_libur`), pemotongan saldo `N-2 → N-1 → N` saat disetujui, penguncian edit untuk cuti yang sudah `approved`, dan hitung otomatis Masa Kerja dari `tmt_cpns` (dengan fallback NIP).
  - **Persetujuan (`approved`):** upload file PDF bukti bertanda tangan bersifat **opsional** — pengajuan dapat disetujui dengan atau tanpa melampirkan PDF.
  - **Penolakan:** tidak menggunakan status `rejected`/revisi; apabila pengajuan cuti ditolak, petugas cukup **menghapus** data pengajuan tersebut (dengan modal konfirmasi SweetAlert2; jika data yang dihapus sebelumnya berstatus `approved`, kuota dikembalikan seperti logika eksisting).
  - **Penomoran Surat Cuti (`SIC.`):** memakai **penomoran mandiri otomatis** (counter tersendiri per tahun pada `cuti_permohonan.nomor_urut`, otomatis prefill di form input cuti dengan pola `{URUT3}/KP.06/{BULAN}/{UNIT}-{TAHUN}` dan prefix tampilan `SIC. ` pada cetakan), **serta field tetap dapat diinput/diubah manual** oleh petugas kepegawaian.
- **Cetak Formulir Cuti dengan Editor Word-Canvas:** Menggantikan `views/cetak_cuti.php` statis. Saat membuka formulir cuti (`doc_type='cuti'`, `ref_id=id_cuti`, `sub_id=0`), data otomatis terisi dari database dan seluruh bagian (kop, tanggal, kepada, nomor `SIC.`, blok I–VIII, catatan, TTD) dapat diedit langsung di kertas A4, disimpan, di-reset, dicetak, diunduh PDF, maupun diunduh `.docx`.

---

## 9. Modul Keuangan / E-SPPD

### 9.1 Pengaturan Satker Keuangan & Master Akun/MAK
- Perluasan `app_settings`:
  - `kode_unit_pencipta VARCHAR(30) DEFAULT 'SARKDI'`
  - `kota_instansi VARCHAR(100) DEFAULT 'Kendari'`
  - `kode_satker VARCHAR(30) NULL` (contoh: `614816`)
  - `tgl_dipa DATE NULL` (contoh: `2025-12-01`)
  - `nomor_dipa VARCHAR(150) NULL` (contoh: `SP DIPA- 107.01.1.614816/2026`)
  - `id_pejabat_ppk INT NULL`
  - `id_pejabat_bendahara INT NULL`
  - `sptjm_kode_klas VARCHAR(30) DEFAULT 'KU.006'`
  - `sptjm_start_urut INT NOT NULL DEFAULT 1` (memudahkan inisialisasi nomor bila aplikasi mulai dipakai di tengah tahun)
- Tabel baru `master_akun_mak`:
  - `id_mak`, `kode_akun VARCHAR(100)` (contoh: `3948.QHC.001.411.524111`), `kode_mak VARCHAR(20)` (contoh: `524111`), `uraian VARCHAR(255)`, `tahun_anggaran YEAR`, `pagu_anggaran DECIMAL(15,2) DEFAULT 0`, `is_active TINYINT(1) DEFAULT 1`.

### 9.2 Dashboard & Monitoring Keuangan
- **4 Kartu KPI:** `Total SPT`, `SPPD Aktif`, `Pegawai Sedang Dinas` (hari ini), `Total Serapan Anggaran` (serta mini breakdown untuk 4 kategori kegiatan & sisa pagu MAK jika pagu diisi).
- **Agenda Dinas Hari Ini:** Daftar pegawai yang sedang bertugas (`tgl_berangkat <= CURDATE() <= tgl_kembali`, status `aktif`/`selesai`) lengkap dengan tujuan, kategori badge, dan link ke detail.
- **Kalender Jadwal Dinas:** Kalender bulanan interaktif (JS murni tanpa library berat) menampilkan rentang tanggal perjalanan dinas dengan kode warna per kategori (`Jaldis Umum`, `Operasi SAR`, `Latihan`, `Siaga Khusus`).
- **Akses Cepat & Dokumen Terkini:** Pintasan buat perjalanan dinas Mandiri/Kolektif, Master SBU, Rekap Dinas, dan tabel daftar perjalanan terbaru berbasis **Data Table Pro**.

### 9.3 Master Tarif / Standar Biaya Umum (`master_sbu`)
Satu tabel master mendukung dua skema tarif:
- **`jaldis_kota`** (untuk `Jaldis Umum` / `Mandiri`): `provinsi`, `kota_tujuan`, `uang_harian`, `uang_penginapan`, `uang_transport`, `tahun_anggaran`, `is_active`.
- **`uang_saku_kegiatan`** (untuk `Operasi SAR`, `Latihan`, `Siaga Khusus`, atau `Kolektif`): `kategori_kegiatan` (`jaldis_umum` | `operasi_sar` | `latihan` | `siaga_khusus`), `nama_tarif` (mis. *Uang Saku Ops SAR — Tim Lapangan* `Rp260.000`, *Uang Saku Ops SAR — Posko/Dukungan* `Rp130.000`), `uang_harian`, `tahun_anggaran`, `is_active`.

### 9.4 Alur 1 Form Terpadu Perjalanan Dinas
1. **Identitas Perjalanan:**
   - **Jenis SPD (Wajib):** `mandiri` (*Mandiri*) atau `kolektif` (*Kolektif*).
   - **Kategori Kegiatan (Wajib):** `jaldis_umum` (*Jaldis Umum*), `operasi_sar` (*Operasi SAR*), `latihan` (*Latihan*), atau `siaga_khusus` (*Siaga Khusus*).
   - **Nomor SPT:** Memilih nomor surat yang sudah terdaftar/terarsip di `penomoran_surat` (memprefill `nomor_spt`, `tgl_spt`, dan `maksud_perjalanan`; bisa mencari nomor berstatus `'belum'` maupun `'sudah'`).
   - **Detail Perjalanan, SPT & Anggaran:** `lembar_ke`, `kode_no`, `dasar_spt` (teks dasar hukum/surat masuk untuk dokumen SPT), `tembusan_spt` (opsional), `maksud_perjalanan`, `alat_angkutan` (mis. RIB, Kendaraan Dinas, Pesawat), `tempat_berangkat` (default dari `kota_instansi`), `tempat_tujuan` (pilihan dari Master SBU kota atau input bebas untuk kab./lokasi operasi), `tgl_berangkat`, `tgl_kembali` (`lama_hari` dihitung otomatis inklusif: selisih hari + 1), `tgl_dikeluarkan`, `keterangan_lain`, `id_mak`, `id_pejabat_ppk` (default dari pengaturan), `id_pejabat_bendahara` (default dari pengaturan), `id_pejabat_spt` (default pimpinan), `status` (`draft`, `aktif`, `selesai`, `batal`).
   - **Aturan Bisnis Terkonfirmasi & Usulan:**
     - **Peserta `Mandiri` maupun `Kolektif`:** Keduanya mendukung `1 Pegawai Utama + 0..N Pegawai Pengikut`. Pada `Mandiri`, setiap peserta yang ditugaskan otomatis memperoleh **1 lembar SPPD terpisah + Lembar Visum** dan **Rincian Biaya** masing-masing (ditambah Daftar Nominatif Gabungan bila peserta > 1). Pada `Kolektif`, seluruh peserta tercantum dalam **1 SPD Kolektif** (kolom 8) dan **1 Daftar Penerimaan Uang Saku**.
     - **Sumber `Nomor SPD`:** Default menggunakan `nomor_spt` (mengikuti scan asli `IMG_4815` yang mencetak `Nomor: SPRIN-314/OPS.02.01/IX/SARKDI-2026`), dengan kolom opsional `nomor_spd` (per perjalanan) dan `nomor_spd_peserta` (per peserta `Mandiri`) bila suatu saat ingin dibedakan secara manual.
     - **Tautan `penomoran_surat`:** Memilih nomor SPT pada E-SPPD tidak mewajibkan status `'belum'`; satu nomor `SPRIN` tetap bisa dipilih walaupun sudah diarsipkan (`'sudah'`). Jika sebelumnya `'belum'`, sistem membiarkannya `'belum'` hingga PDF final diarsipkan di modul Arsip (dengan info non-blokir jika nomor tersebut sudah dipakai perjalanan dinas lain).
     - **Perhitungan `ikut_biaya = 0`:** Peserta dengan `ikut_biaya = 0` tetap tercetak di SPT dan SPD (mis. baris 8 kolektif), namun **dinolkan dan dikecualikan** dari `sppd_perjalanan.total_biaya`, `sppd_sptjm.jumlah`, Daftar Penerimaan Uang Saku, dan Rincian Biaya agar seluruh dokumen keuangan konsisten (sebagaimana `IMG_4814` = `Rp 1.820.000` cocok dengan `IMG_4813` = `Rp 1.820.000`).
     - **Perhitungan `Total Serapan Anggaran` & Pagu MAK:** Hanya status `aktif` dan `selesai` yang dihitung ke serapan anggaran (`draft` dan `batal` dikecualikan). Jika total melebihi `pagu_anggaran` MAK, sistem menampilkan **peringatan visual** (bukan blokir keras, agar misi darurat Operasi SAR tidak terhambat).
     - **Perhitungan `PPN` / `PPh` SPTJM:** Dimasukkan sebagai **nominal Rupiah datar** (default `0`). Mengikuti `IMG_4813`, baris `JUMLAH` menampilkan nilai **bruto** pembayaran (`jumlah`), sedangkan kolom `Pajak yang dipungut bendahara pengeluaran` (`PPN` dan `PPH`) bersifat pencatatan potongan pajak tersendiri (tidak mengubah bruto `JUMLAH`).
2. **Pemilihan Pegawai Utama & Pengikut + Biaya:**
   - Pilih **1 Pegawai Utama** (`peran = 'utama'`) dan **0..N Pegawai Pengikut** (`peran = 'pengikut'`, multi-select dengan pencarian).
   - Tiap baris peserta menampilkan: `jumlah_hari` (default = `lama_hari`), pilihan tarif Master SBU (auto-fill sesuai kota/kategori), `uang_harian_satuan`, `biaya_penginapan` (malam × tarif, opsional di Mandiri), `biaya_transport` (opsional di Mandiri), `biaya_lain`, `total_biaya` (auto-hitung), dan `no_rekening` (auto-fill dari `pegawai`, tetap bisa diedit untuk snapshot dokumen).
   - **Override per baris diperbolehkan** sehingga dalam 1 tim kolektif dapat terdapat tarif berbeda (mis. Rp130.000 untuk staf posko dan Rp260.000 untuk tim lapangan sebagaimana contoh `IMG_4814`).
   - Subtotal keseluruhan dan teks **terbilang** (`TerbilangHelper`) terhitung otomatis secara real-time di UI dan divalidasi ulang di server saat simpan (anti-tampering).
3. **SPTJM Mandiri Otomatis (Terbit Setelah Perjalanan Selesai):**
   - **Siklus Hidup:** `SPTJM` **hanya dapat diterbitkan setelah `sppd_perjalanan.status = 'selesai'`** (pada status `draft` atau `aktif`, tombol/aksi terbit SPTJM belum aktif, sehingga tidak ada kemungkinan perjalanan dibatalkan setelah SPTJM terbit).
   - Begitu perjalanan berstatus `selesai`, petugas dapat menerbitkan SPTJM otomatis dengan format `{sptjm_kode_klas}/{URUT}/{BULAN_ROMAWI}/{UNIT}-{TAHUN}` — `{URUT}` **tanpa zero-padding** mengikuti scan asli `IMG_4813` (`KU.006/84/IX/SARKDI-2026`) — di dalam transaksi DB `FOR UPDATE`, menghormati `sptjm_start_urut` bila belum ada data di tahun tersebut. Nilai *Item 4 Klasifikasi Anggaran* pada SPTJM otomatis diambil dari `master_akun_mak.kode_akun` (`3948.QHC.001.411.524111`).
   - Setelah SPTJM terbit, data peserta, nominal biaya, dan status perjalanan **dikunci** bagi role `keuangan` untuk menjaga keutuhan pertanggungjawaban (koreksi darurat hanya dapat dilakukan `administrator` melalui konfirmasi eksplisit; nomor urut `sppd_sptjm` yang sudah diterbitkan tidak pernah didaur ulang).
   - Mengisi default: `penerima` (`Nama Utama Dkk` bila peserta > 1, atau `Nama Utama` bila tunggal), `uraian` otomatis (menyebut kategori, maksud, tanggal, lokasi, dan nomor SPT), `jumlah` = total biaya perjalanan, `ppn = 0`, `pph = 0` (PPN/PPh dapat diubah sebelum cetak).

### 9.5 Paket Dokumen E-SPPD (Semua via Editor Word-Canvas)

Berdasarkan 3 foto dokumen contoh (`IMG_4815`, `IMG_4814`, `IMG_4813`) dan spesifikasi kebutuhan:

| # | Dokumen | `doc_type` | `sub_id` | Tersedia Pada | Isi & Format Utama |
|---|---|---|---|---|---|
| 1 | **SPT (Surat Perintah Tugas)** *(template standar dinas)* | `sppd_spt` | `0` | Mandiri & Kolektif | Kop instansi, judul `SURAT PERINTAH`, nomor SPT, `Dasar` (dari `dasar_spt`), `MEMERINTAHKAN: Kepada` daftar pegawai utama & pengikut (`Nama`, `NIP`, `Pangkat/Gol.`, `Jabatan`), `Untuk` (maksud, lokasi, tanggal), tempat/tgl dikeluarkan, TTD Pimpinan, `Tembusan` (opsional). |
| 2 | **SPD Kolektif** *(transkrip ref. `IMG_4815`)* | `sppd_spd_kolektif` | `0` | Kolektif | Kiri atas logo Basarnas + `Badan Nasional Pencarian dan Pertolongan / Kantor Pencarian dan Pertolongan Kendari`; kanan atas `Lembar Ke :`, `Kode No :`, `Nomor : SPRIN-...`; judul `SURAT PERJALANAN DINAS (SPD)`; tabel 10 baris: `1. Pejabat Pembuat Komitmen`, `2. Nama/Nip pegawai yang melaksanakan perjalanan dinas`, `3. a. Pangkat dan golongan / b. Jabatan / Instansi / c. Tingkat Biaya perjalanan dinas`, `4. Maksud perjalanan dinas`, `5. Alat angkutan yang dipergunakan`, `6. a. Tempat berangkat / b. Tempat Tujuan`, `7. a. Lamanya Perjalanan Dinas / b. Tanggal berangkat / c. Tanggal harus kembali/tiba di tempat baru *)`, **`8. Pengikut : Nama | Tanggal Lahir | Keterangan` (grid 2 kolom bernomor 1..6 & 7..12+)**, `9. Pembebanan Anggaran: a. Instansi / b. Akun`, `10. Keterangan lain-lain`; bawah kanan `Dikeluarkan di / Tanggal`, TTD `Pejabat Pembuat Komitmen / Kantor Pencarian dan Pertolongan Kelas A Kendari`. |
| 3 | **SPPD Mandiri + Lembar Visum** *(template baku PMK 113/2012)* | `sppd_mandiri` | `id_peserta` | Mandiri *(1 dokumen per peserta)* | **Halaman 1:** Format SPD 10 baris yang sama khusus 1 pegawai tersebut (baris 8 kosong/`-`). **Halaman 2:** **Lembar Visum** 2-kolom baku: Blok I (`Berangkat dari / Ke / Pada Tanggal` — TTD PPK), Blok II–IV (`Tiba di / Pada Tanggal` & `Berangkat dari / Ke / Pada Tanggal` — TTD Kepala/Pejabat tempat tujuan), Blok V (`Tiba kembali di / Telah diperiksa...` — TTD PPK), Blok VI (`Catatan Lain-Lain`), Blok VII (`PERHATIAN` tanggung jawab pejabat). |
| 4 | **Daftar Penerimaan Penggantian Uang Saku** *(transkrip ref. `IMG_4814`)* | `sppd_uang_saku` | `0` | Kolektif | Kanan atas `TA : {tahun}` & `Mata Anggaran : {kode_akun}`; judul tengah: `DAFTAR PENERIMAAN PENGGANTIAN UANG SAKU` / `DALAM RANGKA {maksud uppercase}` / `TANGGAL : {tgl}` / `Sesuai SPRINT Nomor : {nomor_spt}`; tabel kolom `No | NAMA/NIP | JUMLAH HARI | PENERIMAAN PERHARI | JUMLAH YANG DITERIMA | NO.REKENING`; baris total `Rp {total}` (+ catatan *terbilang* di bawah tabel); dual TTD kiri `An. Kuasa Pengguna Anggaran / Pejabat Pembuat Komitmen` & kanan `BENDAHARA PENGELUARAN`. |
| 5 | **Rincian Biaya Perjalanan Dinas** *(template baku PMK 113/2012)* | `sppd_rincian_biaya` | `id_peserta` | Mandiri *(per peserta + opsi rekap `sub_id=0`)* | Judul `RINCIAN BIAYA PERJALANAN DINAS`, Lampiran SPD Nomor & Tanggal, tabel `No | Perincian Biaya (Uang Harian, Penginapan, Transport, Lainnya) | Jumlah | Keterangan`, `JUMLAH` + `Terbilang`, dual TTD `Telah dibayar sejumlah ... Bendahara Pengeluaran` & `Telah menerima jumlah uang sebesar ... Yang Menerima`, bawah `PERHITUNGAN SPD RAMPUNG` TTD PPK. *(Jika peserta > 1 tersedia juga lembar Daftar Nominatif Gabungan `sub_id=0`).* |
| 6 | **SPTJM** *(transkrip ref. `IMG_4813`)* | `sppd_sptjm` | `0` | Mandiri & Kolektif | Judul tengah bergaris bawah `SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK` + `NOMOR: KU.006/{URUT}/{BULAN}/{UNIT}-{TAHUN}`; blok 4 poin: `1 Nama Satuan Kerja`, `2 Kode Satuan Kerja`, `3 Tanggal dan Nomor DIPA`, `4 Klasifikasi Anggaran` (`kode_akun`); paragraf verbatim: *"Yang bertanda tangan di bawah ini, Kuasa Pengguna Anggaran Satuan Kerja **{nama_satker}**, menyatakan bahwa saya bertanggung jawab secara formal dan material dan kebenaran perhitungan pemungutan pajak atas segala pembayaran tagihan yang telah kami perintahkan dalam SPM ini dengan rincian sebagai berikut :"*; tabel `No | MAK | PENERIMA | URAIAN | JUMLAH | Pajak yang di pungut bendahara pengeluaran (PPN | PPH)`; baris `JUMLAH`; 2 paragraf penutup verbatim bukti pengeluaran SSP/BPN & *"Demikian surat pernyataan ini dibuat dengan sebenarnya."*; TTD kanan `An. Kuasa Pengguna Anggaran / Pejabat Pembuat Komitmen`. |

*(Keputusan desain usulan kami: untuk menghindari inkonsistensi foto `IMG_4815` yang memiliki typo "Pertongan", template baru menggunakan ejaan baku "Pertolongan". Juga, karena `IMG_4814` hanya menampilkan 9 penerima sementara `IMG_4815` menampilkan 12 personil, setiap baris peserta pada `sppd_peserta` diberi flag `ikut_biaya TINYINT(1) DEFAULT 1` sehingga seseorang bisa tercantum di SPT/SPD namun opsional dikecualikan dari daftar uang saku bila perlu.)*

### 9.6 Laporan & Rekap Keuangan
- Filter Tahun, Bulan, Kategori (4 kategori), Jenis SPD (`Mandiri` / `Kolektif`), Status.
- Tabel **Data Table Pro** + ringkasan total serapan & jumlah kegiatan + cetak Rekap Dinas resmi.

---

## 10. Shared Document Engine — Editor Word-Canvas (Gaya SMEAC `QR-SAR`)

Mengadaptasi pola arsitektur editor dokumen dari proyek referensi lokal `QR-SAR` (`/Users/irfandydk/antigravity/QR-SAR/views/operasi/renops_dokumen.php`, `views/siaga_khusus/dokumen.php`, `assets/js/pages/renops_dokumen.js`, dan `assets/js/pdf_document_exporter.js`) agar dapat dipakai ulang oleh **Formulir Cuti** dan seluruh **6 dokumen E-SPPD**:

- **Penyimpanan Draft (`document_canvas_drafts`):**
  - `id_draft`, `doc_type VARCHAR(40)`, `ref_id INT`, `sub_id INT DEFAULT 0`, `text_overrides_json LONGTEXT`, `styles_json LONGTEXT`, `source_hash VARCHAR(64) NULL`, `rev INT DEFAULT 1`, `updated_by INT NULL`, `updated_at TIMESTAMP`, `UNIQUE KEY uq_doc_canvas (doc_type, ref_id, sub_id)`.
- **Single-Source Renderer & Stabilitas Kunci:**
  - Setiap jenis dokumen memiliki satu template PHP partial yang menerima `$doc` (hasil `DocumentCanvasService`) dan `$mode` (`'editor'` | `'print'`).
  - Setiap teks/sel yang dapat diedit diberi atribut `data-field-key="..."` (untuk baris berulang seperti peserta wajib memakai ID stabil seperti `peserta_{id_peserta}_nama`, **bukan** indeks baris) dan `data-style-key="..."`.
  - **Sinkronisasi Perubahan Data Sumber (`source_hash`):** `DocumentCanvasService` menghitung SHA-256 dari data DB asal setiap dokumen. Bila pengguna mengubah data sumber (mis. tanggal cuti, daftar peserta, nominal) setelah draf disunting, editor menampilkan **banner peringatan non-blokir** (*"Data sumber telah berubah sejak draf terakhir disimpan — periksa kembali atau klik Reset ke Data Asli"*) tanpa menghapus suntingan diam-diam.
  - **Nominal & Nomor Resmi di Canvas:** Tetap dapat diedit untuk kebutuhan cetak darurat/koreksi redaksional (ditandai lencana `Disunting`), disertai peringatan bahwa perubahan di kertas **tidak** mengubah angka/nomor pada laporan database maupun rekap anggaran.
- **Interaksi Edit Langsung di Kertas A4:**
  - Elemen teks/sel menggunakan `contenteditable="plaintext-only"` (dengan fallback `contenteditable="true"` + paste sanitizer teks polos; **tanpa `innerHTML`**).
  - Lencana halus (screen-only) menunjukkan status `Otomatis` (sinkron DB) vs `Disunting` (telah di-override manual), dengan tombol **Reset ke Data Asli** per dokumen.
  - Simpan menggunakan tombol **Simpan Draf** atau `Ctrl+S` (AJAX + `X-CSRF-Token` + optimistic lock `rev` sehingga mencegah penimpaan tak sengaja oleh dua tab/pengguna berbeda).
- **Floating Format Toolbar (Screen-Only, Minimizable ke pil `Aa Format`):**
  - **Undo / Redo** (`Ctrl+Z` / `Ctrl+Y` / `Ctrl+Shift+Z`).
  - Toggle cakupan: **Sel** (elemen aktif) vs **Seluruh Dokumen**.
  - **Font Family:** `Arial`, `Times New Roman`, `Calibri`, `Georgia`, `Tahoma`, `Verdana`, `Courier New`.
  - **Font Size Stepper:** `A-` / `A+` (rentang aman `7pt–24pt`).
  - **B / I / U** (untuk cakupan Sel).
  - **Alignment:** Left, Center, Right, Justify (untuk cakupan Sel).
  - **Line Height:** `1.0`, `1.15`, `1.25`, `1.4`, `1.5`, `1.75`.
  - **Reset Format** (sel atau dokumen).
- **3 Keluaran Resmi:**
  1. **Cetak (`window.print()`):** CSS `@media print` mereset zoom ke `1`, menyembunyikan toolbar/chrome, menjaga ukuran kertas A4 & border tajam.
  2. **Unduh PDF:** Menggunakan `pdf_document_exporter.js` (adaptasi dari `QR-SAR`: zoom dinormalkan ke `1`, pemotongan halaman aman antar-baris piksel, dukungan multi-lembar seperti SPPD + Visum).
  3. **Unduh Word (`.docx`):** Dihasilkan server-side oleh `WordExportService` (`phpoffice/phpword`) berdasarkan data terbaru + `text_overrides_json` + style global (font & ukuran) dari `styles_json`, sehingga file `.docx` benar-benar dapat diedit di Microsoft Word / LibreOffice.

*(Keputusan desain usulan kami: untuk kesederhanaan dan menghindari duplikasi fitur dengan menu **Tanda Tangan QR** di `sarsip`, Editor Word-Canvas di E-SAR fokus pada alur **Draf tersimpan + Reset + Cetak/PDF/Word**, tanpa sistem multi-versi/publikasi token terpisah seperti di `QR-SAR`. Bila arsip final bertanda tangan QR diperlukan, PDF hasil ekspor dapat diunggah ke modul Arsip & ditandatangani di menu Tanda Tangan QR.)*

---

## 11. Standar UI/UX, Data Table Pro, & Notifikasi

### 11.1 Sistem Desain & Layout
- **Tailwind CSS v3.4.17** dengan palet netral `slate` + CSS custom properties aksen per role.
- Tipografi: `Plus Jakarta Sans` (UI), `JetBrains Mono` dengan `tabular-nums` (nomor surat, NIP, nominal rupiah, nomor rekening), font cetak dokumen default `Arial` / `Times New Roman`.
- **Dark Mode penuh** (tersimpan di `localStorage`) dan diterapkan sebelum render untuk mencegah flicker.
- **Sidebar collapsible** di desktop (`sidebar-minimized`) + **Drawer `<dialog>`** responsif di mobile.

### 11.2 Komponen Wajib `Data Table Pro` (`assets/js/datatable_pro.js`)
Seluruh tabel data pada aplikasi (Arsip, Penomoran, Aktif, Inaktif, Laporan, Pegawai, Cuti, Rekap Kuota, Hari Libur, User, Pejabat, Kategori/Klasifikasi, Master SBU, Master MAK, Daftar SPPD, Rekap Keuangan) **wajib** memakai komponen Data Table Pro dengan fitur:
1. **Instant Search** lintas kolom dengan highlight `<mark>` aman (DOM `createTextNode`, tanpa `innerHTML` injeksi).
2. **Click-to-Sort** di header kolom (`aria-sort`, `Intl.Collator('id', {numeric: true})`, mendukung `data-sort-value` untuk tanggal ISO & angka rupiah).
3. **Multi-Filter** (dropdown/pill filter sesuai konteks tabel + tombol *Reset Filter*).
4. **Pagination Penuh:** pilihan jumlah baris (`10`, `25`, `50`, `100`), tombol Pertama / Sebelumnya / Nomor Halaman / Berikutnya / Terakhir, dan ringkasan `Menampilkan X–Y dari Z data (difilter dari N)`.
5. **Bulk Selection Bar** (opsional per tabel, mis. untuk Unduh ZIP / Musnahkan di Arsip Inaktif).
6. **Responsif:** wrapper horizontal scroll rapi + sticky header pada tabel lebar.

### 11.3 Notifikasi Seragam (`assets/js/app.js`)
- **Toast Kanan Atas (`position: 'top-end'`):** Menggunakan SweetAlert2 Toast untuk seluruh pesan sukses, gagal, peringatan, dan info — baik dari session flash PHP (setelah redirect form) maupun dari respons AJAX/fetch (mis. simpan draf Word-Canvas, copy nomor surat, ganti tema).
- **Modal Konfirmasi Seragam:** Fungsi global `confirmAction({ title, text, confirmText, isDanger })` berbasis SweetAlert2 yang adaptif Light/Dark mode untuk seluruh aksi hapus, musnahkan, setujui cuti, reset password, dan reset dokumen.
- **Aturan Mutlak:** Tidak ada `window.alert()`, `window.confirm()`, atau `window.prompt()` di seluruh kode aplikasi.

---

## 12. Standar Keamanan

1. **Database & SQL Injection:** 100% query melalui **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`). Nilai dinamis seperti arah/kolom sort atau nama tabel divalidasi dengan whitelist array ketat.
2. **Autentikasi & Session:**
   - `password_hash($pass, PASSWORD_BCRYPT)` untuk seluruh akun baru & perubahan password.
   - Auto-rehash transparan untuk akun lama yang masih memakai `md5()` saat login sukses pertama.
   - Cookie session: `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `Secure` otomatis bila HTTPS, dan `session_regenerate_id(true)` saat login.
   - Pembatasan percobaan login sederhana (throttling per IP/username di session/DB, mis. jeda sementara setelah 5 kegagalan beruntun).
3. **CSRF Protection:** `CsrfHelper` menghasilkan token acak 32 byte per session; **seluruh** request `POST`/`PUT`/`DELETE` (form & AJAX) wajib memvalidasi token (`hash_equals`). Wrapper global `apiFetch()` di `assets/js/app.js` menyisipkan header `X-CSRF-Token` otomatis.
4. **Otorisasi Server-Side:** `Router` + `AuthHelper::requireRoles([...])` memverifikasi status login & role pada setiap controller dan API endpoint (bukan hanya menyembunyikan tombol di sidebar).
5. **XSS & Sanitasi:** Fungsi helper `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) wajib pada seluruh output view. Editor Word-Canvas hanya menyimpan plain-text + properti CSS ter-allowlist di `DocStyleHelper`.
6. **Upload File Aman & Pengiriman File Terproteksi (Nginx `/sarsip`):** Verifikasi MIME asli dengan `finfo_file()`, allowlist ekstensi (`.pdf`, `.jpg`, `.jpeg`, `.png`, `.webp`, `.csv`, `.sql`), batas ukuran per tipe, nama file acak (`random_bytes`), dan cek path traversal (`basename()` / `realpath()`). Seluruh pratinjau/unduh file privat (`documents.visibility='private'`, `uploads/cuti/`, serta pratinjau dokumen di `validasi_qr` publik) disajikan lewat endpoint PHP terotorisasi/ber-token (`?action=file_view`), **bukan** URL langsung ke folder `uploads/`.
7. **Routing, Konfigurasi Nginx (`/sarsip`), Base URL Dinamis & HTTP Headers:** Whitelist ketat di `config/routes.php` (anti-LFI). Base URL dihitung dinamis dari request (`AppUrlHelper` / env opsional `APP_URL`, mendukung produksi di subfolder `/sarsip` maupun dev lokal di root `/`, menggantikan hardcoded `http://localhost/sarsip/` di `config/koneksi.php`). Disertakan `nginx.conf.sample` berisi `client_max_body_size 100M`, blokir akses langsung `/sarsip/uploads/` & eksekusi PHP di dalamnya, `deny all` untuk direktori internal (`config`, `core`, `helpers`, `models`, `services`, `controllers`, `views`, `database`, `docs`, `vendor`), serta security headers (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`). File `.htaccess` di `uploads/` tetap dipertahankan hanya sebagai lapisan pertahanan tambahan bila dijalankan di Apache.
8. **Backup/Restore & File Sensitif:** Dibatasi eksklusif untuk `administrator`, dilindungi CSRF, dan mencegah paparan kredensial DB/log/folder `database/` melalui aturan blokir di `nginx.conf.sample`.
9. **Audit/Integritas Keuangan:** Semua subtotal peserta, total perjalanan, dan nominal SPTJM dihitung ulang di server dari input numerik tervalidasi (`>= 0`); data nominal tidak pernah dipercaya mentah dari hidden input browser.

---

## 13. Rencana Migrasi Database (Aditif & Idempoten)

Migrasi dijalankan lewat `php database/migrate.php` tanpa menghapus tabel/data eksisting:

### 13.1 Tabel Baru
1. `schema_migrations` (`version VARCHAR(100) PRIMARY KEY`, `applied_at TIMESTAMP`)
2. `master_akun_mak` (`id_mak PK`, `kode_akun VARCHAR(100)`, `kode_mak VARCHAR(20)`, `uraian VARCHAR(255)`, `tahun_anggaran YEAR`, `pagu_anggaran DECIMAL(15,2) DEFAULT 0`, `is_active TINYINT(1) DEFAULT 1`, `created_at`)
3. `master_sbu` (`id_sbu PK`, `tipe_tarif ENUM('jaldis_kota','uang_saku_kegiatan')`, `kategori_kegiatan ENUM('jaldis_umum','operasi_sar','latihan','siaga_khusus') NULL`, `nama_tarif VARCHAR(150)`, `provinsi VARCHAR(100) NULL`, `kota_tujuan VARCHAR(120) NULL`, `uang_harian DECIMAL(15,2) DEFAULT 0`, `uang_penginapan DECIMAL(15,2) DEFAULT 0`, `uang_transport DECIMAL(15,2) DEFAULT 0`, `tahun_anggaran YEAR`, `is_active TINYINT(1) DEFAULT 1`, `created_at`)
4. `sppd_perjalanan` (`id_sppd PK`, `jenis_spd ENUM('mandiri','kolektif')`, `kategori_kegiatan ENUM('jaldis_umum','operasi_sar','latihan','siaga_khusus')`, `id_penomoran INT NULL`, `nomor_spt VARCHAR(120)`, `nomor_spd VARCHAR(120) NULL`, `tgl_spt DATE`, `dasar_spt TEXT NULL`, `tembusan_spt TEXT NULL`, `lembar_ke VARCHAR(30) NULL`, `kode_no VARCHAR(50) NULL`, `maksud_perjalanan TEXT`, `alat_angkutan VARCHAR(120)`, `tempat_berangkat VARCHAR(120)`, `tempat_tujuan VARCHAR(150)`, `id_sbu_kota INT NULL`, `tgl_berangkat DATE`, `tgl_kembali DATE`, `lama_hari INT`, `tgl_dikeluarkan DATE`, `id_mak INT NULL`, `kode_akun_snapshot VARCHAR(100) NULL`, `id_pejabat_spt INT NULL`, `id_pejabat_ppk INT NULL`, `id_pejabat_bendahara INT NULL`, `keterangan_lain TEXT NULL`, `total_biaya DECIMAL(15,2) DEFAULT 0`, `status ENUM('draft','aktif','selesai','batal') DEFAULT 'draft'`, `created_by INT NULL`, `created_at`, `updated_at`)
5. `sppd_peserta` (`id_peserta PK`, `id_sppd FK ON DELETE CASCADE`, `id_pegawai INT`, `peran ENUM('utama','pengikut')`, `urutan INT DEFAULT 1`, `nomor_spd_peserta VARCHAR(120) NULL`, `ikut_biaya TINYINT(1) DEFAULT 1`, `id_sbu_tarif INT NULL`, `jumlah_hari INT DEFAULT 1`, `jumlah_malam INT DEFAULT 0`, `uang_harian_satuan DECIMAL(15,2) DEFAULT 0`, `uang_harian_total DECIMAL(15,2) DEFAULT 0`, `biaya_penginapan DECIMAL(15,2) DEFAULT 0`, `biaya_transport DECIMAL(15,2) DEFAULT 0`, `biaya_lain DECIMAL(15,2) DEFAULT 0`, `total_biaya DECIMAL(15,2) DEFAULT 0`, `no_rekening_snapshot VARCHAR(50) NULL`, `nama_bank_snapshot VARCHAR(80) NULL`, `keterangan VARCHAR(255) NULL`)
6. `sppd_sptjm` (`id_sptjm PK`, `id_sppd UNIQUE FK ON DELETE CASCADE`, `nomor_sptjm VARCHAR(120) UNIQUE`, `nomor_urut INT`, `tahun INT`, `penerima VARCHAR(255)`, `uraian TEXT`, `jumlah DECIMAL(15,2) DEFAULT 0`, `ppn DECIMAL(15,2) DEFAULT 0`, `pph DECIMAL(15,2) DEFAULT 0`, `tgl_sptjm DATE`, `kode_satker_snapshot VARCHAR(30)`, `tgl_dipa_snapshot DATE NULL`, `nomor_dipa_snapshot VARCHAR(150) NULL`, `kode_akun_snapshot VARCHAR(100) NULL`, `kode_mak_snapshot VARCHAR(20) NULL`, `created_by INT NULL`, `created_at`, `updated_at`)
7. `document_canvas_drafts` (`id_draft PK`, `doc_type VARCHAR(40)`, `ref_id INT`, `sub_id INT DEFAULT 0`, `text_overrides_json LONGTEXT`, `styles_json LONGTEXT`, `source_hash VARCHAR(64) NULL`, `rev INT DEFAULT 1`, `updated_by INT NULL`, `updated_at`, `UNIQUE KEY uq_doc_canvas (doc_type, ref_id, sub_id)`)

### 13.2 Perubahan Aditif pada Tabel Eksisting (`ALTER TABLE`)
- `users`: normalisasi role non-standar (bila ada) lalu ubah enum `role` menjadi tepat 4 peran aktif `ENUM('administrator','admin','kepegawaian','keuangan') NOT NULL DEFAULT 'admin'` (role lama dihapus) + seed akun `administrator` & `keuangan` secara idempoten.
- `app_settings`: tambah `kode_unit_pencipta`, `kota_instansi`, `kode_satker`, `tgl_dipa`, `nomor_dipa`, `id_pejabat_ppk`, `id_pejabat_bendahara`, `sptjm_kode_klas`, `sptjm_start_urut`.
- `pegawai`: tambah `pangkat_golongan`, `tingkat_biaya`, `tanggal_lahir`, `no_rekening`, `nama_bank`.
- `cuti_permohonan`: tambah `nomor_urut INT NULL` (mendukung generator nomor surat cuti otomatis tahunan tanpa mengganggu nomor input manual).
- `master_jenis_naskah`: tambah `pola_nomor`, `butuh_sifat`, `butuh_tujuan`, `is_active`.
- `penomoran_surat`: tambah `sifat_surat`, `created_by`.
- `documents`: tambah `tgl_terima DATE NULL` (khusus Surat Masuk).

---

## 14. Roadmap 5 Fase Implementasi

1. **Fase 1 — Pondasi MVC, Tailwind CSS, Keamanan, RBAC 4 Role & Master Data:**
   - Setup `package.json`/Tailwind build, bundel aset vendor lokal, composer `phpoffice/phpword`, `config/`, `core/`, `helpers/`, `database/migrate.php` + migrasi skema lengkap + akun `administrator` & `keuangan`.
   - Layout Tailwind (`app`, `auth`, `print`), sidebar & header role-aware, `app.js` (CSRF fetch, Toast kanan atas, SweetAlert2 seragam), `datatable_pro.js`.
   - Halaman Login/Auth (bcrypt auto-rehash + throttling), Dashboard skeleton role-aware, Profil, Kelola User, Pengaturan Umum & Satker/DIPA, Kelola Pejabat TTD, Backup & Restore.
2. **Fase 2 — Modul Manajemen Surat & Arsip (Perka BNPP):**
   - Master Jenis Naskah (pola nomor dinamis) & Klasifikasi Arsip, Penomoran Surat atomik (`B`/`R`/`SR`/`T`, `SPRIN`, `SK`, `ND`, `UN`, `PNY`, `PENG`, dll.).
   - Input Arsip 2 mode (Penomoran Internal & Surat Masuk), Daftar Semua Arsip & Kategori, Edit Dokumen, Retensi Otomatis (`RetentionService`), Arsip Aktif & Inaktif (Penilaian Kembali, Permanen, ZIP, Musnahkan).
   - Laporan Arsip Periode & **Laporan Tahunan Terpadu** (matriks 12 bulan × kategori + Chart.js + cetak).
   - Migrasi Tanda Tangan QR (`validasi_qr` tetap kompatibel), Alat PDF (merge & split).
3. **Fase 3 — Shared Editor Word-Canvas & Modul Kepegawaian (Cuti):**
   - `DocumentCanvasModel`, `DocumentCanvasService`, `DocCanvasApiController`, `doc_canvas_editor.php`, `doc_canvas_editor.js`, `pdf_document_exporter.js`, `WordExportService` (`.docx`).
   - Migrasi Pegawai (kolom baru + Import/Export CSV kompatibel mundur), Hari Libur, Input/Edit/Riwayat Cuti, Monitoring Kuota, Laporan Cuti, serta **Formulir Cuti via Editor Word-Canvas** (Cetak/PDF/Word).
4. **Fase 4 — Modul Keuangan / E-SPPD:**
   - Master Akun/MAK & Master SBU (2 tipe: `jaldis_kota` & `uang_saku_kegiatan`).
   - Dashboard Keuangan (Agenda Hari Ini, Kalender Dinas, 4 KPI, Dokumen Terkini).
   - Form 1 pintu Perjalanan Dinas (`Mandiri` / `Kolektif` × 4 kategori), kalkulasi biaya + *terbilang* server-verified, generator SPTJM otomatis (`KU.006/...`).
   - 6 template dokumen Word-Canvas (SPT, SPD Kolektif, SPPD Mandiri + Visum, Daftar Penerimaan Uang Saku, Rincian Biaya + Nominatif, SPTJM) beserta ekspor Cetak, PDF, dan `.docx`.
   - Laporan & Rekap Keuangan (Data Table Pro + cetak).
5. **Fase 5 — Hardening, Pembersihan Kode Legacy & Verifikasi End-to-End:**
   - Hapus sisa file/dependensi Bootstrap 5 prosedural yang sudah tergantikan.
   - Audit keamanan (CSRF, PDO, RBAC lintas 4 role, XSS escaping, `nginx.conf.sample` & endpoint `?action=file_view`, tanpa `alert()`/`confirm()`).
   - Uji end-to-end seluruh alur (login 4 role, migrasi ulang idempoten, penomoran & Surat Masuk, retensi & Laporan Tahunan, Cuti + Word-Canvas + PDF/DOCX, E-SPPD Mandiri & Kolektif + SPTJM + PDF/DOCX, validasi QR publik).

---

## 15. Keputusan Desain Usulan Kami & Ruang untuk Builder

### Keputusan Desain Usulan Kami (Mohon Dicek Saat Meninjau)
- **Timezone:** `Asia/Makassar` (WITA) untuk seluruh tanggal, timestamp, dan kalkulasi hari dinas/cuti.
- **Eksklusivitas Pengaturan Sistem:** `Kelola User`, `Pengaturan Umum/DIPA`, dan `Backup & Restore` khusus `administrator`; `admin` fokus pada surat/arsip (termasuk `Master Kategori/Klasifikasi` dan `Pejabat TTD`).
- **Akses `keuangan` pada Pegawai & Penomoran:** `keuangan` dapat melihat daftar pegawai dan memperbarui kolom keuangan (`pangkat_golongan`, `tingkat_biaya`, `tanggal_lahir`, `no_rekening`, `nama_bank`), serta membaca daftar penomoran surat untuk memilih SPT — tanpa akses hapus pegawai atau ubah penomoran.
- **Flag `ikut_biaya` pada Peserta SPD:** Mengakomodasi kasus seperti dokumen contoh (`IMG_4815` 12 personil vs `IMG_4814` 9 penerima uang saku) di mana peserta tertentu tercatat di SPT/SPD namun opsional dikecualikan dari daftar uang saku.
- **Ejaan Baku Template:** Memperbaiki typo pada scan asli (contoh `IMG_4815`: "Pertongan" → "Pertolongan") di template dokumen baru.
- **Editor Word-Canvas tanpa multi-versi publikasi QR terpisah:** Fokus pada simpan draf/override + Reset + Cetak/PDF/Word; bila butuh TTD QR resmi, dokumen PDF dapat diunggah ke modul TTD QR yang sudah tersedia di E-SAR.
- **Aset Vendor Lokal:** Membundel JS/CSS pihak ketiga di `assets/vendor/` agar stabil di intranet kantor.

### Diserahkan ke Builder
- Penamaan variabel lokal, pemecahan sub-partial view kecil, dan detail utility class Tailwind selama konsisten dengan desain & tema role.
- Struktur seed awal contoh data Master SBU dan Master MAK tahun berjalan (menggunakan nilai dari contoh dokumen bila tersedia, misalnya `3948.QHC.001.411.524111` / `524111` dan tarif contoh `130000` / `260000`) sebagai titik awal yang bisa diubah user.
- Strategi caching/versi aset CSS/JS (`?v=filemtime(...)`).
- Pemetaan detail padding/margin sel Word (`.docx`) di `WordExportService` agar tampilan proporsional A4.
