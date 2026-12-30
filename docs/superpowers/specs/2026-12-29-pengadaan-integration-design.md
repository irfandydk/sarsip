# Desain Integrasi Modul Pengadaan Barang dan Jasa ke E-SAR (`sarsip`)

**Tanggal:** 29 Desember 2026  
**Skala Proyek:** Proyek Integrasi Penuh (Multi-Modul)  
**Aplikasi Sumber:** `/Users/irfandydk/antigravity/pengadaan` (database `myia5938_db_pengadaan`)  
**Aplikasi Target:** `/Users/irfandydk/antigravity/sarsip` (E-SAR, database `db_sarsip`)  
**Status:** Menunggu Persetujuan Pengguna (Draft setelah *Builder Check*)

---

## 1. Tujuan & Latar Belakang (*Intent & Why*)

Menyatukan aplikasi **Pengadaan Barang dan Jasa** yang sebelumnya berdiri sendiri ke dalam repository **E-SAR (`sarsip`)** agar seluruh proses administrasi dinas Kantor Pencarian dan Pertolongan Kelas A Kendari — **Arsip & Persuratan**, **Kepegawaian (Cuti)**, **Keuangan (E-SPPD)**, dan **Pengadaan Barang & Jasa** — berjalan di atas **satu pondasi bersama**:

- Satu sistem penomoran naskah dinas resmi Perka BNPP (`master_jenis_naskah` + `penomoran_surat`).
- Satu basis data klasifikasi arsip Perka BNPP Nomor PK.3 Tahun 2018 (313 kode, termasuk `PL.04.01–05` dan `KU.01.04`).
- Satu master pejabat penandatangan (**Pejabat Satker**) yang terhubung ke tabel `pegawai`.
- Satu mesin editor dokumen **Word-Canvas (SMEAC)** untuk pratinjau, penyuntingan langsung di layar, cetak PDF, dan ekspor Word `.docx` dengan **KOP Surat Resmi murni E-SAR** (tanpa dependensi LibreOffice).
- Satu sistem otentikasi, otorisasi (RBAC), Tailwind CSS offline, DataTablePro, modal picker, dan notifikasi SweetAlert/toast.

---

## 2. Sasaran, Non-Goals, dan Anti-Goals

### 2.1 Sasaran (*Goals*)
1. **Mempertahankan 100% aturan bisnis pengadaan** (Perpres 16/2018 jo. 12/2021 jo. 46/2025 & Perlem LKPP 12/2021 jo. 4/2024):
   - 4 kategori pengadaan: `barang`, `konstruksi`, `konsultansi`, `jasa_lainnya`.
   - 6 metode pemilihan: `pengadaan_langsung`, `penunjukan_langsung`, `tender_cepat`, `tender`, `seleksi`, `e_purchasing`.
   - 4 bentuk kontrak: `KWT` (Kuitansi > Rp 10 jt s.d. Rp 50 jt), `SPK`, `PERJ` (Surat Perjanjian), `SP` (Surat/Bukti Pesanan e-Katalog).
   - Skema pembayaran sekaligus & termin bertahap lengkap dengan *sequential guard* (Termin N terkunci sebelum `BAPP`, `BAST`, `BAP` Termin N−1 bernomor).
   - Rincian multi-item & multi-kategori dengan *paste* langsung maupun modal Excel (*pure digits* sanitasi rupiah), kalkulasi ulang server-side DPP, PPN 12% (`11/12 * DPP * 12%`), PPh 22 (1,5% barang) / PPh 23 (2% non-barang).
   - Perhitungan deterministik HPS non-flat (~8,9%–11,4% di atas nilai kontrak, bulat tanpa desimal), Penawaran Penyedia (~4,4%–5,8%), dan perbandingan 4 tabel pada BAKN.
   - Dokumentasi foto Laporan Pelaksanaan Pekerjaan (`LPP` / `LPP_N`) dengan 3 kategori (`sebelum`, `pelaksanaan`, `sesudah`) dan tata letak grid 2×3 (6 foto per halaman).
   - Pengarsipan PDF sah bertanda tangan dengan riwayat versi (`pengadaan_dokumen_riwayat`), siklus hidup kontrak (*soft delete* / pulihkan / hapus permanen oleh `administrator`), dan ekspor massal ZIP (`.docx` & PDF arsip sah).
2. **Konversi penuh 20 jenis dokumen (+24 varian kategori = 44 template)** ke mesin **Word-Canvas (SMEAC)** E-SAR dengan struktur, redaksi pasal, kolom tabel, dan format dokumen tetap setia pada aplikasi lama.
3. **Penomoran terpadu (Cara A)**: Alokasi nomor otomatis dari halaman Detail Paket Kontrak langsung menulis ke `penomoran_surat` E-SAR via `PenomoranModel`, sekaligus mendukung pemilihan nomor yang sudah ada atau input manual (khususnya nomor `SP` dari e-Katalog).
4. **Menu sidebar `Pengadaan Barang & Jasa`** dengan tepat 5 sub-halaman:
   1. `Dashboard Pengadaan`
   2. `Paket Kontrak`
   3. `Penyedia Barang dan Jasa`
   4. `Kelengkapan Dokumen`
   5. `Template Dokumen`
   ditambah **Buku Register Pengadaan** (termasuk ekspor Excel) pada grup **Laporan** E-SAR.
5. **Role & akun baru**: Role `pengadaan` dengan akun `pengadaan` / `Kendari2026` (hash bcrypt). Role `administrator` memiliki akses penuh ke seluruh halaman Pengadaan.
6. **Generalisasi `Pejabat TTD` → `Pejabat Satker`**: Seluruh penamaan tampilan diubah menjadi **Pejabat Satker**, ditambah opsi peran **Pejabat Pengadaan**, dan pegawai *USMAN S.Sos., M.M.* (`id_pegawai = 1551`, NIP `198010102006041002`) didaftarkan sebagai Pejabat Pengadaan.
7. **Migrasi data aktif** dari `myia5938_db_pengadaan`: 3 data Penyedia (+ metadata 1 dokumen NIB), 1 paket kontrak aktif (`SPK-02/PL.04.03/XI/SARKDI-2026`) beserta 16 baris rincian item dan 13 baris status/nomor dokumennya (paket batal `SPK-01` **tidak** dimigrasikan).

### 2.2 Di Luar Ruang Lingkup / Tidak Diduplikasi (*Non-Goals*)
Fitur dari aplikasi Pengadaan lama berikut **tidak** dipindahkan karena sudah tersedia di E-SAR atau digantikan oleh Word-Canvas:
- Master **Klasifikasi Surat & Panduan Penomoran** (menggunakan `klasifikasi_arsip` PK.3/2018 milik E-SAR).
- **Kamus Variabel (`kamus_variabel`)** & alur unggah file `.docx` ber-`${variabel}` (`PhpOffice\PhpWord\TemplateProcessor`).
- Tabel/menu **Pengaturan Satker**, **Manajemen User**, **Backup & Restore**, dan **Audit Trail** terpisah (menggunakan modul sistem E-SAR).
- Halaman **Alat Olah PDF** duplikat (E-SAR sudah memiliki `tools_pdf`).
- Konversi `.docx → .pdf` via **LibreOffice headless (`soffice`)** di server produksi (digantikan langsung oleh pratinjau HTML/CSS Word-Canvas + `html2pdf` / dialog cetak peramban).
- Aplikasi lama `/Users/irfandydk/antigravity/pengadaan` dan database `myia5938_db_pengadaan` tidak diubah maupun dihapus.

### 2.3 Anti-Goals (Hal yang Dianggap Gagal Walau Secara Teknis Berjalan)
- Merusak rute, tabel, skrip uji, atau data *live* modul Arsip, Kepegawaian (Cuti), atau Keuangan (E-SPPD) di `db_sarsip`.
- Terjadinya tabrakan nomor surat antara surat administrasi (`B-...`) dan undangan pengadaan (`UPL`) atau antar kontrak.
- Perbedaan tata letak/redaksi yang mencolok antara pratinjau Word-Canvas, hasil PDF cetak, dan berkas Word `.docx` yang diunduh.
- Penggunaan `alert()`/`confirm()`/`prompt()` bawaan browser, endpoint tanpa CSRF, atau akses berkas unggahan tanpa autentikasi/otorisasi.

---

## 3. Batasan Teknis (*Constraints*)

- **Stack:** PHP Native MVC (`declare(strict_types=1)`), PDO *prepared statements*, MySQL InnoDB `utf8mb4_unicode_ci`.
- **UI/UX:** Tailwind CSS offline (`assets/css/tailwind.src.css` → `assets/css/tailwind.css`), komponen DataTablePro (`views/components/datatable_pro.php`), `modal_picker.js` untuk `<select>` beropsi >10, SweetAlert seragam & toast kanan atas, *zebra row striping* pada seluruh tabel.
- **Dependensi Composer:** Hanya memanfaatkan pustaka yang sudah terpasang di `sarsip/composer.json` (`phpoffice/phpword ^1.4`, `setasign/fpdf ^1.8`, `setasign/fpdi ^2.6`, `chillerlan/php-qrcode ^5.0`). Tidak menambah paket Composer maupun *binary* sistem baru.
- **KOP & Gaya Tabel Dokumen:** Menggunakan KOP Surat Resmi murni E-SAR (`views/components/kop_surat.php` & `WordExportService::addKopInstansi()`), bukan file `kop_surat.png` lama. Sel tabel dokumen mengikuti standar E-SAR (**tanpa warna *fill*/latar berwarna pada sel tabel** — latar putih bersih `#ffffff` dengan garis batas hitam/abu tegas), sedangkan tata letak, hierarki pasal, lebar kolom, dan isi redaksi tetap identik dengan dokumen pengadaan lama.
- **Mandiri (*Self-Contained*):** Seluruh data *seed* template (teks pasal KAK, SSUK, SSKK, dan varian 4 kategori) diekstrak menjadi file PHP/JSON di dalam `sarsip/database/seeds/pengadaan_templates_data.php` sehingga aplikasi saat *runtime* tidak pernah membaca folder `/Users/irfandydk/antigravity/pengadaan`.
- **Zona Waktu & Format:** `Asia/Makassar` (WITA), rupiah bulat tanpa sen dengan pemisah titik (`1.000.000`).

---

## 4. Pendekatan Arsitektur yang Dipertimbangkan (*Approaches*)

### 4.1 Mesin Dokumen (Pilihan Utama)
| Opsi | Ringkasan | Trade-off | Keputusan |
| :--- | :--- | :--- | :--- |
| **Pendekatan 1: *Single-Source Block-Driven Engine*** | Satu skema blok terstruktur (`blocks_json` di `pengadaan_template`) dirender oleh **1 renderer Word-Canvas HTML** dan **1 exporter PhpWord `.docx`**. | Perlu perancangan skema blok yang teliti di awal (17 tipe blok untuk mendukung Kuitansi, HPS 7 kolom, BAKN 4 tabel, LPP grid foto 2×3). Imbalannya: kode ringkas, **nol drift** antara Canvas ↔ Word, dan menu *Template Dokumen* benar-benar dapat menyunting redaksi baku. | **Dipilih pengguna** |
| Pendekatan 2: 20 partial HTML + 20 PhpWord builder terpisah (pola E-SPPD) | Setiap kode dokumen punya file view Canvas dan fungsi PhpWord sendiri. | Untuk 20 dokumen × 4 kategori (44 varian), volume kode membengkak sangat besar (~10.000+ baris duplikat), rawan tidak sinkron, dan menu *Template Dokumen* tidak bisa mengubah struktur pasal. | Ditolak |
| Pendekatan 3: Pertahankan `TemplateProcessor` `.docx` + konversi LibreOffice | Tetap memakai file `.docx` ber-`${variabel}` dan *round-trip* ke HTML/PDF. | Bertentangan dengan Opsi 1 (eliminasi generator variabel), tetap bergantung LibreOffice di server produksi, dan rentan merusak layout saat konversi bolak-balik. | Ditolak |

### 4.2 Halaman Template Dokumen (Opsi 1 — Dipilih)
- Katalog 20 dokumen + 24 varian kategori (44 template) ditampilkan dengan filter kategori & pencarian.
- Setiap template bisa **dipratinjau langsung di Word-Canvas** (memakai data contoh kontrak realistis / *sample fixture*) dan **disunting redaksi/blok bawaannya** lewat editor terstruktur + tombol *Reset ke Standar* (`default_blocks_json`).
- Tidak lagi ada unggah `.docx` ber-`${variabel}` atau *sinkronisasi pratinjau LibreOffice*.

### 4.3 Mekanisme Penomoran Pengadaan (Cara A — Dipilih)
- Menambahkan 10 entri `master_jenis_naskah` baru untuk dokumen pengadaan, sedangkan `UPL` memetakan langsung ke jenis naskah eksisting `Surat Keluar` (`B`) agar nomor urut tahunannya tidak bertabrakan dengan surat keluar administrasi.
- Tombol **Alokasikan Nomor** (satuan / massal / per termin) di halaman Detail Paket Kontrak langsung memanggil `PenomoranModel::generate()` secara atomik sehingga setiap nomor tercatat di `penomoran_surat` dengan `status_terpakai = 'sudah'`, format seragam E-SAR `{URUT3}` (`SPK-001/PL.04.03/XII/SARKDI-2026`, `B-002/PL.04.02/XII/SARKDI-2026`).
- Opsi **Pilih Nomor Eksisting** (modal picker `penomoran_surat` berstatus `'belum'`) dan **Input Manual** (wajib untuk `SP` e-Katalog) tetap didukung.
- `PenomoranController::delete()` menolak penghapusan nomor yang dirujuk oleh `pengadaan_dokumen` atau `pengadaan_kontrak`.

---

## 5. Spesifikasi Teknis Terperinci

### 5.1 Peran (`pengadaan`), Tema Visual, dan Navigasi Sidebar

1. **Konstanta Role (`config/app.php`)**:
   - Tambahkan `'pengadaan'` ke `ROLES`.
   - Tambahkan `'pengadaan' => 'Pengadaan Barang & Jasa'` ke `ROLE_LABELS`.
   - **Sinkronisasi Kelola User & Badge**: Tambahkan `'pengadaan'` pada `ORDER BY FIELD(role, ...)` di `models/UserModel.php` (baris 78) dan `$roleBadgeClasses` di `views/admin/users.php` (baris 4–9).
2. **Tema Role & Warna Aksen (`assets/css/tailwind.src.css` → jalankan `npm run build:css` untuk `assets/css/tailwind.css`)**:
   - Tambahkan palet role `pengadaan` (*forest/sage emerald* agar jelas berbeda dari teal `kepegawaian` `#0d9488`, biru `admin` `#4361ee`, amber `keuangan` `#d97706`, dan oranye `administrator` `#ea580c`):
     - Light: `--role-primary: #15803d; --role-primary-dark: #166534; --role-primary-rgb: 21, 128, 61; --role-accent: #16a34a; --role-soft: #f0fdf4; --role-soft-text: #166534; --role-border: #bbf7d0; --role-gradient: linear-gradient(135deg, #15803d 0%, #166534 100%);`
     - Dark: `--role-primary: #4ade80; --role-primary-dark: #22c55e; --role-primary-rgb: 74, 222, 128; --role-soft: rgba(34, 197, 94, 0.16); --role-soft-text: #86efac; --role-border: rgba(74, 222, 128, 0.35);`
   - Tambahkan `.sidebar-group[data-tone="pengadaan"]` (saturasi rendah selaras grup lain):
     - Light: `--cat-accent: #3d7253; --cat-text: #2a543b; --cat-soft: rgba(61, 114, 83, 0.08); --cat-border: rgba(61, 114, 83, 0.24);`
     - Dark: `--cat-accent: #86efac; --cat-text: #bbf7d0; --cat-soft: rgba(74, 222, 128, 0.11); --cat-border: rgba(134, 239, 172, 0.24);`
3. **Redirect & Dashboard Default**:
   - `AuthController::defaultHomeUrl()`: role `'pengadaan'` → `?page=pengadaan_dashboard` (mengikuti pola `'keuangan'` → `?page=keuangan_dashboard`).
   - `DashboardController::index()`: jika role `'pengadaan'`, delegasikan langsung ke `PengadaanDashboardController::index()`. Untuk `'administrator'`, tambahkan kartu ringkasan kompak Pengadaan (total paket aktif, akumulasi nilai kontrak, rata-rata kesiapan berkas) dan `$showPengadaan = in_array($role, ['administrator', 'pengadaan'], true)`.
4. **Sidebar (`views/components/sidebar.php`)**:
   - **Grup baru** `key: 'pengadaan'`, `tone: 'pengadaan'`, `title: 'Pengadaan Barang & Jasa'` (`roles: ['administrator', 'pengadaan']`):
     - `pengadaan_dashboard` — `Dashboard Pengadaan`
     - `pengadaan_kontrak` — `Paket Kontrak`
     - `pengadaan_penyedia` — `Penyedia Barang dan Jasa`
     - `pengadaan_kelengkapan` — `Kelengkapan Dokumen`
     - `pengadaan_template` — `Template Dokumen`
   - **Grup `arsip`**: ubah `roles` `penomoran_surat` menjadi `['administrator', 'admin', 'keuangan', 'pengadaan']` (baca-saja untuk `pengadaan`; perbarui label `"Mode Lihat Saja (Keuangan)"` di `views/arsip/penomoran.php` baris 139 agar dinamis mengikuti role).
   - **Grup `laporan`**: tambah `laporan_pengadaan` — `Buku Register Pengadaan` (`roles: ['administrator', 'pengadaan']`).
   - **Grup `master`**: ubah label `data_pejabat` menjadi `'Pejabat Satker'` dengan `roles: ['administrator', 'admin', 'pengadaan']` (baca-saja untuk `pengadaan`).
   - **`home` (`Dashboard`)**: biarkan `roles: ['administrator', 'admin', 'kepegawaian']` sehingga user `pengadaan` hanya punya 1 dashboard (`Dashboard Pengadaan`), konsisten dengan user `keuangan`.
   - **`childPageMap` & `doc_canvas`**:
     - `pengadaan_kontrak_form`, `pengadaan_kontrak_detail`, `pengadaan_kontrak_dibatalkan` → `'pengadaan_kontrak'`.
     - `pengadaan_penyedia_detail` → `'pengadaan_penyedia'`.
     - `pengadaan_template_edit` → `'pengadaan_template'`.
     - `doc_canvas`: jika `$activeDocType === 'pengadaan_tpl'` → `'pengadaan_template'`; jika `str_starts_with($activeDocType, 'pengadaan_')` → `'pengadaan_kontrak'`.
   - Pastikan highlight aktif item `pengadaan_dashboard` ketika `$activePage === 'dashboard'` dan `$navRole === 'pengadaan'`.

---

### 5.2 Generalisasi `Pejabat TTD` → `Pejabat Satker`

- **Prinsip aman**: Nama tabel `pejabat`, nama rute `?page=data_pejabat`, dan nama field POST `pejabat_ttd[]` **dipertahankan** agar seluruh form/test lama tidak rusak.
- **Perubahan label tampilan & judul** (semua file berikut):
  - `views/components/sidebar.php` (`'Pejabat TTD'` → `'Pejabat Satker'`)
  - `controllers/PejabatController.php` (`pageTitle`, `pageHeading`, `breadcrumb` → `'Pejabat Satker'`)
  - `views/admin/pejabat.php` (judul modal, konfirmasi hapus, label kolom & dropdown `'Jabatan Pengelola Keuangan / Pengadaan'`)
  - `views/dashboard/index.php` (`'Pejabat TTD Aktif'` / `'Master Pejabat TTD'` → `'Pejabat Satker Aktif'` / `'Master Pejabat Satker'`; tata letak grid kartu pilar `administrator` disesuaikan dari `xl:grid-cols-3` bila kartu Pengadaan ditambahkan)
  - `models/PejabatModel.php` baris 92 (pesan duplikasi pegawai → `'Pegawai ini sudah terdaftar dalam daftar Pejabat Satker.'`)
  - `controllers/PejabatController.php` baris 90 (pesan penolakan hapus sebutkan juga *paket kontrak pengadaan*)
  - `views/arsip/input_arsip.php`, `views/arsip/edit.php`, `views/arsip/tanda_tangan.php`, `views/arsip/form_ttd.php` (ubah teks `'Master Pejabat TTD'` menjadi `'Master Pejabat Satker'`, sementara label kontekstual `'Pejabat Penandatangan QR'` tetap jelas sesuai konteks TTD QR; **jangan** mengubah string resmi APBN `'Pejabat Penandatangan Surat Perintah Membayar'` di `PejabatModel::JABATAN_KEUANGAN_OPTIONS`).
- **Perubahan logika `PejabatModel` & `PejabatController`**:
  - Tambahkan `'Pejabat Pengadaan'` ke `PejabatModel::JABATAN_KEUANGAN_OPTIONS` (kolom `jabatan_pengelola_keuangan` bertipe `VARCHAR(150)` bebas, bukan ENUM).
  - **Catatan keterbatasan 1-peran-per-pegawai**: `PejabatModel::create()` melarang 1 `id_pegawai` didaftarkan dua kali di `pejabat`, dan `jabatan_pengelola_keuangan` menyimpan satu string jabatan. Untuk saat ini *USMAN S.Sos., M.M.* belum terdaftar di `pejabat` sehingga tidak ada konflik; bila di masa depan satu pegawai merangkap dua jabatan pengelola (mis. PPK sekaligus Pejabat Pengadaan), diperlukan kolom terpisah `jabatan_pengadaan`.
  - `PejabatController::index()` menerima `['administrator', 'admin', 'pengadaan']` dan meneruskan `$canManage = AuthHelper::hasRole(['administrator', 'admin'])` ke view `views/admin/pejabat.php` (tombol Tambah, Edit, Hapus disembunyikan bila `$canManage === false`). Aksi `pejabat_store`, `pejabat_update`, `pejabat_delete` tetap dibatasi `['administrator', 'admin']`. Pertahankan header kolom `'Jabatan Pengelola Keuangan'` (atau perbarui assertion di `tests/test_pejabat_layout_and_user_mgmt.php` baris 511 bila diubah).
  - `PejabatModel::isReferenced(int $id)`: tambahkan pengecekan terproteksi (`try/catch`) ke `SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_ppk = ?`.
  - Tambahkan method query pada `PejabatModel`:
    - `findPpkCandidates(int $includePejabatId = 0): array` — mengembalikan pejabat aktif dengan `jabatan_pengelola_keuangan IN ('Pejabat Pembuat Komitmen', 'Kuasa Pengguna Anggaran')`, atau `id_pejabat = $includePejabatId` (agar PPK lama kontrak tetap tampil saat edit).
    - `findActiveByPeran(string $peran): ?array` — mencari pejabat aktif pertama berdasarkan `jabatan_pengelola_keuangan` (mis. `'Kuasa Pengguna Anggaran'`, `'Pejabat Pengadaan'`, `'Bendahara Pengeluaran'`).
- **Catatan penandatanganan**: Dokumen pengadaan (UPL, SPES, BAKN, BAHPL, SPPBJ, SPK, PERJ, KWT, SPMK, BAPLK, BARP, BAPP, BAST, BASTA, BAP, LPP) menggunakan `jabatan_pengelola_keuangan` untuk peran pengelola anggaran/pengadaan (mis. *Pejabat Pembuat Komitmen*, *Pejabat Pengadaan*, *Kuasa Pengguna Anggaran*, *Bendahara Pengeluaran*) sesuai format resmi aplikasi pengadaan lama, sedangkan naskah dinas umum E-SAR tetap memakai `jabatan` asli.

---

### 5.3 Skema Database & Strategi Migrasi

#### Migrasi `database/migrations/019_create_pengadaan_tables.php`
Idempoten (`CREATE TABLE IF NOT EXISTS` dan cek `COLUMN_TYPE` sebelum `ALTER TABLE`). Seluruh tabel memakai `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

1. **Perluasan `users.role`**:
   ```sql
   ALTER TABLE users
     MODIFY COLUMN role ENUM('administrator','admin','kepegawaian','keuangan','pengadaan')
     NOT NULL DEFAULT 'admin';
   ```
2. **`pengadaan_rekanan`**:
   - `id_rekanan INT AUTO_INCREMENT PRIMARY KEY`
   - `nama_perusahaan VARCHAR(200) NOT NULL`
   - `nama_direktur VARCHAR(150) NOT NULL`
   - `npwp VARCHAR(50) NULL`, `alamat TEXT NULL`, `email VARCHAR(100) NULL`, `no_hp VARCHAR(30) NULL`
   - `nama_bank VARCHAR(80) NULL`, `no_rekening VARCHAR(60) NULL`, `atas_nama_rekening VARCHAR(150) NULL`
   - `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
   - `INDEX idx_rek_nama (nama_perusahaan)`, `INDEX idx_rek_npwp (npwp)`
3. **`pengadaan_rekanan_dokumen`**:
   - `id_arsip_rek INT AUTO_INCREMENT PRIMARY KEY`
   - `id_rekanan INT NOT NULL` (FK `pengadaan_rekanan.id_rekanan ON DELETE CASCADE`)
   - `jenis_dokumen VARCHAR(100) NOT NULL` (mis. `NIB`, `NPWP_PERUSAHAAN`, `AKTA_NOTARIS`, `KTP_DIREKTUR`, dll.)
   - `nomor_dokumen VARCHAR(100) NULL`, `tanggal_dokumen DATE NULL`
   - `file_path VARCHAR(255) NULL` (basename file PDF di `uploads/pengadaan_rekanan/`)
   - `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
   - `INDEX idx_rek_dok_rekanan (id_rekanan)`
4. **`pengadaan_kontrak`**:
   - `id_kontrak INT AUTO_INCREMENT PRIMARY KEY`
   - `id_rekanan INT NOT NULL` (FK `pengadaan_rekanan.id_rekanan ON DELETE RESTRICT`)
   - `id_ppk INT NOT NULL` (FK `pejabat.id_pejabat ON DELETE RESTRICT`)
   - `id_penomoran INT NULL` (FK `penomoran_surat.id_penomoran ON DELETE SET NULL`)
   - `nomor_kontrak VARCHAR(100) NULL`, `tanggal_kontrak DATE NULL`
   - `nama_pekerjaan TEXT NOT NULL`
   - `kategori_pengadaan ENUM('barang','konstruksi','konsultansi','jasa_lainnya') NOT NULL DEFAULT 'jasa_lainnya'`
   - `metode_pemilihan ENUM('pengadaan_langsung','penunjukan_langsung','tender_cepat','tender','seleksi','e_purchasing') NOT NULL DEFAULT 'pengadaan_langsung'`
   - `jenis_kontrak VARCHAR(60) NOT NULL DEFAULT 'Lumsum'`
   - `bentuk_kontrak ENUM('KWT','SPK','PERJ','SP') NOT NULL DEFAULT 'SPK'`
   - `kode_akun VARCHAR(50) NULL`
   - `cara_pembayaran ENUM('sekaligus','termin') NOT NULL DEFAULT 'sekaligus'`
   - `jumlah_termin INT NOT NULL DEFAULT 1`
   - `tgl_mulai DATE NULL`, `tgl_selesai DATE NULL`, `waktu_pelaksanaan INT NOT NULL DEFAULT 0`
   - `masa_pemeliharaan INT NULL`
   - `nilai_kontrak DECIMAL(15,2) NOT NULL DEFAULT 0.00`, `dpp DECIMAL(15,2) NOT NULL DEFAULT 0.00`, `ppn DECIMAL(15,2) NOT NULL DEFAULT 0.00`
   - `created_by INT NULL`, `updated_by INT NULL`, `deleted_by INT NULL`, `deleted_at DATETIME NULL`, `alasan_hapus VARCHAR(255) NULL`
   - `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
   - Indexes: `idx_pk_tgl (tanggal_kontrak)`, `idx_pk_nomor (nomor_kontrak)`, `idx_pk_deleted (deleted_at)`, `idx_pk_rekanan (id_rekanan)`, `idx_pk_ppk (id_ppk)`, `idx_pk_penomoran (id_penomoran)`
5. **`pengadaan_kontrak_item`**:
   - `id_item INT AUTO_INCREMENT PRIMARY KEY`
   - `id_kontrak INT NOT NULL` (FK `pengadaan_kontrak ON DELETE CASCADE`)
   - `kategori VARCHAR(255) NULL`, `no_urut INT NOT NULL DEFAULT 1`
   - `nama_item VARCHAR(255) NOT NULL`, `spesifikasi TEXT NULL`
   - `volume DECIMAL(12,2) NOT NULL DEFAULT 1.00`, `satuan VARCHAR(50) NOT NULL DEFAULT 'Paket'`
   - `harga_satuan DECIMAL(15,2) NOT NULL DEFAULT 0.00`, `total_harga DECIMAL(15,2) NOT NULL DEFAULT 0.00`
   - `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
   - `INDEX idx_pki_kontrak (id_kontrak, no_urut)`
6. **`pengadaan_kontrak_termin`**:
   - `id_termin INT AUTO_INCREMENT PRIMARY KEY`
   - `id_kontrak INT NOT NULL` (FK `pengadaan_kontrak ON DELETE CASCADE`)
   - `termin_ke INT NOT NULL DEFAULT 1`, `nama_termin VARCHAR(255) NOT NULL DEFAULT 'Termin 1'`
   - `persentase DECIMAL(5,2) NOT NULL DEFAULT 100.00`, `nilai_pembayaran DECIMAL(15,2) NOT NULL DEFAULT 0.00`
   - `keterangan_milestone TEXT NULL`
   - `status_bayar ENUM('draft','lunas') NOT NULL DEFAULT 'draft'`
   - `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
   - `UNIQUE KEY uq_pkt_kontrak_ke (id_kontrak, termin_ke)`
7. **`pengadaan_dokumen`** (status, penomoran, dan arsip PDF sah tiap dokumen per kontrak/termin):
   - `id_dokumen INT AUTO_INCREMENT PRIMARY KEY`
   - `id_kontrak INT NOT NULL` (FK `pengadaan_kontrak ON DELETE CASCADE`)
   - `id_termin INT NULL` (FK `pengadaan_kontrak_termin ON DELETE SET NULL`)
   - `termin_ke INT NULL`
   - `kode_dokumen VARCHAR(50) NOT NULL` (mis. `KAK`, `SPK`, `BAPP_1`, `BAST_2`, `LPP_1`)
   - `id_penomoran INT NULL` (FK `penomoran_surat ON DELETE SET NULL`)
   - `nomor_dokumen VARCHAR(100) NULL`, `tanggal_dokumen DATE NULL`
   - `file_pdf VARCHAR(255) NULL` (basename PDF arsip sah bertanda tangan di `uploads/pengadaan_arsip/`)
   - `canvas_updated_at DATETIME NULL` (penanda opsional untuk badge *"Perlu Tinjau"* jika data kontrak berubah setelah draft Canvas disimpan)
   - `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
   - `UNIQUE KEY uq_pd_kontrak_kode (id_kontrak, kode_dokumen)`
   - `INDEX idx_pd_penomoran (id_penomoran)`, `INDEX idx_pd_kode (kode_dokumen)`
8. **`pengadaan_dokumen_riwayat`**:
   - `id_riwayat INT AUTO_INCREMENT PRIMARY KEY`
   - `id_dokumen INT NULL`, `id_kontrak INT NOT NULL` (FK `pengadaan_kontrak ON DELETE CASCADE`)
   - `kode_dokumen VARCHAR(50) NOT NULL`, `nomor_dokumen VARCHAR(100) NULL`, `tanggal_dokumen DATE NULL`
   - `file_pdf VARCHAR(255) NULL`
   - `peristiwa ENUM('hapus','ganti_pdf','pembersihan','ganti_nomor') NOT NULL`
   - `alasan VARCHAR(255) NULL`, `dicatat_oleh INT NULL`, `dicatat_pada DATETIME NOT NULL`
   - `INDEX idx_pdr_kontrak_kode (id_kontrak, kode_dokumen)`
9. **`pengadaan_dokumentasi`** (foto LPP):
   - `id_foto INT AUTO_INCREMENT PRIMARY KEY`
   - `id_kontrak INT NOT NULL` (FK `pengadaan_kontrak ON DELETE CASCADE`)
   - `kode_laporan VARCHAR(20) NOT NULL` (`LPP` atau `LPP_N`)
   - `kategori ENUM('sebelum','pelaksanaan','sesudah') NOT NULL`
   - `file_path VARCHAR(255) NOT NULL` (basename JPEG di `uploads/pengadaan_dokumentasi/`)
   - `keterangan VARCHAR(255) NULL`, `diunggah_oleh INT NULL`, `diunggah_pada DATETIME NOT NULL`
   - `INDEX idx_pdok_laporan (id_kontrak, kode_laporan, kategori)`
10. **`pengadaan_template`** (katalog & editor redaksi Word-Canvas):
    - `id_template INT AUTO_INCREMENT PRIMARY KEY`
    - `kode_dokumen VARCHAR(20) NOT NULL` (`KAK`, `HPS`, ..., `KWT`)
    - `kategori VARCHAR(20) NOT NULL DEFAULT 'jasa_lainnya'` (`jasa_lainnya` = dasar, atau `barang`, `konstruksi`, `konsultansi`)
    - `nama_dokumen VARCHAR(200) NOT NULL`
    - `fase VARCHAR(40) NOT NULL` (`Persiapan`, `Pemilihan`, `Kontrak`, `Pelaksanaan`, `Serah Terima`, `Pembayaran`, `Pasca Serah Terima`)
    - `urutan DECIMAL(5,2) NOT NULL DEFAULT 99.00`
    - `is_numbered TINYINT(1) NOT NULL DEFAULT 1`
    - `orientation ENUM('portrait','landscape') NOT NULL DEFAULT 'portrait'`
    - `use_kop TINYINT(1) NOT NULL DEFAULT 1` (`0` khusus `SSUK` & `SSKK`)
    - `blocks_json LONGTEXT NOT NULL` (redaksi aktif yang dipakai Canvas & PhpWord)
    - `default_blocks_json LONGTEXT NOT NULL` (redaksi standar pabrik untuk tombol *Reset ke Standar*)
    - `updated_by INT NULL`, `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`
    - `UNIQUE KEY uq_ptpl_kode_kat (kode_dokumen, kategori)`

*(Total: 9 tabel baru `pengadaan_*` + perubahan ENUM `users.role`.)*

#### Migrasi `database/migrations/020_seed_pengadaan_defaults_and_migrate_data.php`
Idempoten penuh (aman dijalankan berulang kali):
1. **Akun `pengadaan`**: Cek `users WHERE username = 'pengadaan'`; jika belum ada, insert dengan `password_hash('Kendari2026', PASSWORD_BCRYPT)`, `nama_lengkap = 'Pengelola Pengadaan'`, `role = 'pengadaan'`.
2. **Pejabat Pengadaan (*Usman*)**: Cari `pegawai` dengan NIP `'198010102006041002'` (`id_pegawai = 1551`, `USMAN S.Sos., M.M.`). Jika belum terdaftar di `pejabat`, insert ke `pejabat` dengan `jabatan_pengelola_keuangan = 'Pejabat Pengadaan'` dan `is_active = 'yes'`. Jika sudah ada namun `jabatan_pengelola_keuangan` kosong, isi `'Pejabat Pengadaan'`.
3. **Master Jenis Naskah Pengadaan (10 baris baru)**:
   Insert hanya jika `kode_jenis` / `nama_jenis` belum ada:
   | `nama_jenis` | `kode_jenis` | `pola_nomor` | `butuh_sifat` | `butuh_tujuan` |
   | :--- | :--- | :--- | :---: | :---: |
   | Berita Acara Pengadaan | `BA` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | Surat Pesanan | `SPES` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 1 |
   | SPPBJ | `SPPBJ` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 1 |
   | SPK | `SPK` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | Surat Perjanjian | `PERJ` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | SPMK | `SPMK` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | BAPP | `BAPP` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | BAST | `BAST` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | Kuitansi Pengadaan | `KWT` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   | BAP | `BAP` | `{KODE}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN}` | 0 | 0 |
   *(Dokumen `UPL` memetakan ke baris eksisting `Surat Keluar` / `B` — **tidak** membuat baris baru.)*
4. **Seed 44 Template Dokumen**: Muat array dari `database/seeds/pengadaan_templates_data.php`. Untuk setiap `(kode_dokumen, kategori)`: jika belum ada, insert keduanya (`blocks_json` dan `default_blocks_json`); jika sudah ada, perbarui hanya `default_blocks_json`, `nama_dokumen`, `fase`, `urutan`, `use_kop` tanpa menimpa `blocks_json` hasil suntingan pengguna.
5. **Migrasi Data Aktif `myia5938_db_pengadaan`**:
   - Hanya dijalankan jika schema `myia5938_db_pengadaan` dapat dibaca (`INFORMATION_SCHEMA.SCHEMATA`) **dan** tabel `pengadaan_rekanan` serta `pengadaan_kontrak` masih kosong (agar tidak pernah menduplikasi atau menimpa data produksi baru).
   - Salin 3 baris `rekanan` (memetakan `old_id → new_id`, menjaga data tetap bersih dengan `trim()` pada karakter tak terlihat seperti *bidi mark* pada NPWP).
   - Salin baris `arsip_dokumen_perusahaan` (`NIB` milik `id_rekanan = 3`). **Temuan audit:** file fisik `PERUSAHAAN_3_1792800427_842.pdf` tidak ditemukan di `/Users/irfandydk/antigravity/pengadaan`; karena itu migrasi memeriksa keberadaan file fisik dulu — jika ada disalin ke `uploads/pengadaan_rekanan/`, jika tidak ada kolom `file_path` disimpan `NULL` dengan catatan log (tidak menimbulkan error/tautan rusak 404).
   - Salin **hanya kontrak aktif** (`WHERE deleted_at IS NULL`, yaitu `SPK-02/PL.04.03/XI/SARKDI-2026`; kontrak batal `SPK-01` **diabaikan**). Resolusi `id_ppk` berdasarkan NIP `197607282009121004` → `db_sarsip.pejabat.id_pejabat` (Wahyudi).
   - Salin seluruh 16 baris `kontrak_item` milik `SPK-02`.
   - Salin 13 baris `arsip_dokumen` milik `SPK-02`: untuk 9 dokumen bernomor (`SPK`, `UPL`, `BAKN`, `BAHPL`, `SPPBJ`, `SPMK`, `BAPP`, `BAST`, `BAP`), cek apakah `nomor_surat` sudah ada di `db_sarsip.penomoran_surat` (jika ada, tautkan langsung ke `id_penomoran` tersebut). Jika belum ada, sisipkan **apa adanya** (mempertahankan nomor historis 2 digit seperti `B-02/PL.04.02/X/SARKDI-2026`, `SPK-02/...`) dengan `status_terpakai = 'sudah'`; khusus bila kombinasi `(kategori, YEAR(tanggal), nomor_urut)` sudah ada pada tahun 2026, simpan `nomor_urut = NULL` agar tidak menimbulkan duplikasi urutan sambil tetap menjaga `MAX(nomor_urut)` aman. Simpan `id_penomoran` ke `pengadaan_dokumen` (dan `pengadaan_kontrak.id_penomoran` untuk `SPK`). 4 dokumen non-nomor (`KAK`, `HPS`, `SSUK`, `SSKK`) disimpan dengan `id_penomoran = NULL`.

---

### 5.4 Integrasi Penomoran Terpadu (`PenomoranModel` + `PengadaanPenomoranService`)

#### Pemetaan 20 Kode Dokumen Pengadaan → `master_jenis_naskah` & Klasifikasi PK.3/2018
| Kode | Bernomor | `master_jenis_naskah.nama_jenis` | `kode_jenis` | Klasifikasi | Fase | Urutan | Offset Tanggal Default |
| :--- | :---: | :--- | :---: | :---: | :--- | :---: | :--- |
| `KAK` | Tidak | — | — | `PL.04.02` | Persiapan | -1 | H−10 hari kerja dari jangkar |
| `HPS` | Tidak | — | — | `PL.04.02` | Persiapan | 0 | H−7 hari kerja dari jangkar |
| `UPL` | Ya | `Surat Keluar` *(eksisting)* | `B` | `PL.04.02` | Persiapan | 1 | H−5 hari kerja dari jangkar |
| `SPES` | Ya | `Surat Pesanan` | `SPES` | `PL.04.02` | Pemilihan | 1.5 | H−5 hari kerja dari jangkar |
| `BAKN` | Ya | `Berita Acara Pengadaan` | `BA` | `PL.04.03` | Pemilihan | 2 | H−3 hari kerja dari jangkar |
| `BAHPL` | Ya | `Berita Acara Pengadaan` | `BA` | `PL.04.03` | Pemilihan | 3 | H−2 hari kerja dari jangkar |
| `SPPBJ` | Ya | `SPPBJ` | `SPPBJ` | `PL.04.03` | Kontrak | 4 | H−1 hari kerja dari jangkar |
| `SPK` | Ya | `SPK` | `SPK` | `PL.04.03` | Kontrak | 5 | `tanggal_kontrak` |
| `PERJ` | Ya | `Surat Perjanjian` | `PERJ` | `PL.04.03` | Kontrak | 5 | `tanggal_kontrak` |
| `SSUK` | Tidak | — | — | — | Kontrak | 6 | `tanggal_kontrak` |
| `SSKK` | Tidak | — | — | — | Kontrak | 7 | `tanggal_kontrak` |
| `SPMK` | Ya | `SPMK` | `SPMK` | `PL.04.03` | Pelaksanaan | 8 | `tgl_mulai` (mundur hari kerja, ≥ `tgl_kontrak`) |
| `BAPLK` | Ya | `Berita Acara Pengadaan` | `BA` | `PL.04.03` | Pelaksanaan | 8.1 | Sama dengan `SPMK` |
| `BARP` | Ya | `Berita Acara Pengadaan` | `BA` | `PL.04.03` | Pelaksanaan | 8.2 | `SPMK` + 2 hari (maju hari kerja, ≤ `tgl_selesai`) |
| `BAPP` | Ya | `BAPP` | `BAPP` | `PL.04.03` | Serah Terima | 9 | `tgl_selesai` (mundur hari kerja) |
| `BAST` | Ya | `BAST` | `BAST` | `PL.04.03` | Serah Terima | 10 | `tgl_selesai` (mundur hari kerja) |
| `KWT` | Ya | `Kuitansi Pengadaan` | `KWT` | `KU.01.04` | Kontrak | 10.5 | `tanggal_kontrak` |
| `BAP` | Ya | `BAP` | `BAP` | `KU.01.04` | Pembayaran | 11 | `tgl_selesai` + 2 hari (maju hari kerja) |
| `LPP` | Tidak | — | — | — | Serah Terima | 89 | Sama dengan `BAPP` tahap terkait |
| `BASTA` | Ya | `BAST` | `BAST` | `PL.04.03` | Pasca Serah Terima | 90 | `tgl_pho` + `masa_pemeliharaan` hari |

*(Aturan khusus jangkar Kuitansi `KWT`, interpolasi tanggal termin parsial, hari kerja Senin–Jumat, dan penguncian dokumen ber-PDF sah dipertahankan identik dari `DocumentNumberService` lama.)*

#### Perubahan pada `PenomoranModel` & `PenomoranController`
- **`PenomoranModel::isReferencedInPengadaan(int $idPenomoran, string $nomorSurat = ''): bool`** — mengecek referensi di `pengadaan_dokumen.id_penomoran` / `nomor_dokumen` dan `pengadaan_kontrak.id_penomoran` / `nomor_kontrak` (dalam `try/catch` SQLState `42S02`/`42S22` sama seperti `isReferencedInSppd()`).
- **`PenomoranModel::listUnusedByKategori(string $kategori): array`** — dipakai oleh modal picker saat pengguna memilih nomor eksisting dari buku penomoran E-SAR.
- **`PenomoranController::delete()`** — tolak penghapusan jika `$model->isReferencedInPengadaan($id, $nomorSurat)` bernilai `true`.
- **`PengadaanPenomoranService`**:
  - `provisionDocument(int $idKontrak, string $kodeDokumen, ?string $customNomor, ?string $customDate, ?int $existingPenomoranId, int $userId)` — berjalan dalam transaksi:
    - Bila **auto-generate**: memanggil `PenomoranModel::generate()` lalu langsung menandai `status_terpakai = 'sudah'`.
    - Bila **memilih nomor eksisting (`$existingPenomoranId`)**: validasi `status_terpakai === 'belum'` & kategori cocok, ikat ke `pengadaan_dokumen.id_penomoran`, lalu tandai `'sudah'`.
    - Bila **nomor manual (`$customNomor`)**: validasi unik terhadap `pengadaan_dokumen` dan `penomoran_surat` (untuk `SP` e-Katalog cukup disimpan pada `pengadaan_kontrak.nomor_kontrak` tanpa menyentuh `penomoran_surat`).
  - Saat **ganti nomor** akibat perpindahan tahun atau perubahan bentuk kontrak: nomor lama dicatat ke `pengadaan_dokumen_riwayat` (`peristiwa = 'ganti_nomor'`) dan status baris `penomoran_surat` lama **tidak** dikembalikan ke `'belum'` (menjaga jejak audit nomor yang pernah terbit).
  - Saat **ubah tanggal di tahun yang sama**: nomor urut dan **lebar digit aslinya** dipertahankan (sehingga nomor migrasi 2 digit `-02` tetap `-02`, sedangkan nomor baru 3 digit `-002` tetap `-002`); hanya segmen bulan Romawi yang diperbarui secara sinkron di `pengadaan_dokumen` dan `penomoran_surat` (jika belum ada PDF sah dan tidak menimbulkan duplikasi).
  - Saat **pembatalan (`softDelete`) maupun hapus permanen (`purge`) kontrak**: baris `penomoran_surat` yang pernah terbit **tetap berstatus `'sudah'`** dan **tidak** dihapus maupun dikembalikan ke `'belum'` (menjaga jejak audit nomor resmi yang pernah diterbitkan agar tidak dipakai ulang secara otomatis).
  - **Aturan penguncian & pembersihan saat `update` kontrak** (mengikuti `pengadaan/modules/kontrak/proses.php` lama):
    - Jika PDF sah naskah kontrak utama (`SPK` / `PERJ` / `KWT`) sudah diunggah, perubahan `nomor_kontrak`, `tanggal_kontrak`, dan `bentuk_kontrak` **ditolak** (perubahan pasca-penandatanganan melalui adendum).
    - Jika `kategori_pengadaan`, `metode_pemilihan`, `bentuk_kontrak`, atau `jumlah_termin` berubah sehingga ada baris `pengadaan_dokumen` yang tidak lagi berlaku/yatim: catat snapshot-nya ke `pengadaan_dokumen_riwayat` dengan `peristiwa = 'pembersihan'` (berkas PDF fisik tetap disimpan untuk riwayat), hapus baris aktif `pengadaan_dokumen` terkait, hapus draf `document_canvas_drafts` terkait, namun biarkan baris `penomoran_surat` berstatus `'sudah'`.
    - Jika jadwal (`tanggal_kontrak`, `tgl_mulai`, `tgl_selesai`, `jumlah_termin`, `masa_pemeliharaan`) berubah, jalankan sinkronisasi tanggal ulang otomatis pada dokumen bernomor yang belum memiliki PDF sah.
  - **`kode_akun` (`pengadaan_kontrak.kode_akun`)**: menyimpan kode akun 6 digit (mis. `521211`, selaras dengan format Kuitansi lama) sebagai teks bebas (*free-text input* dengan saran opsional), **bukan** FK ketat ke `master_akun_mak` dan **tidak** digabungkan ke perhitungan pagu/serapan E-SPPD (`MasterMakModel`), karena `master_akun_mak` saat ini hanya memuat 11 akun perjalanan dinas (`524111`/`524113`) dan belum memiliki akun belanja pengadaan (`521xxx`/`522xxx`/`523xxx`/`53xxxx`).
  - **Penting (*Keputusan Implementasi*)**: Saat `PenomoranModel::generate()` dipanggil dari `PengadaanPenomoranService` untuk `UPL` (`Surat Keluar`, `butuh_sifat = 1`, `butuh_tujuan = 1`), parameter `sifat_surat` selalu diisi `'B'` dan `tujuan_surat` diisi `nama_perusahaan` penyedia; untuk `SPES` dan `SPPBJ` (`butuh_tujuan = 1`), `tujuan_surat` juga diisi `nama_perusahaan`.
  - **Penting (*Nested Transaction Safety*)**: Karena `PenomoranModel::generate()` membuka `$this->transaction()` sendiri, pastikan `PengadaanPenomoranService` memeriksa `if ($pdo->inTransaction())` — tambahkan metode pembantu `generateWithPdo(PDO $pdo, array $input, int $userId)` pada `PenomoranModel` agar alokasi massal (`autoProvisionAll`) tetap **100% atomik** dalam satu transaksi PDO tanpa error *nested transaction*.

---

### 5.5 Mesin Dokumen Word-Canvas & PhpWord Berbasis Blok (*Single-Source Block Engine*)

#### Daftar Lengkap 20 Dokumen & 24 Varian (44 Template)
| Kode | Varian Kategori | Total | KOP E-SAR | Orientasi |
| :--- | :--- | :---: | :---: | :--- |
| `KAK` | dasar (`jasa_lainnya`), `barang`, `konstruksi`, `konsultansi` | 4 | Ya | Portrait |
| `HPS` | dasar | 1 | Ya | Portrait |
| `UPL` | dasar | 1 | Ya | Portrait |
| `SPES` | dasar, `barang` | 2 | Ya | Portrait |
| `BAKN` | dasar | 1 | Ya | Portrait |
| `BAHPL` | dasar | 1 | Ya | Portrait |
| `SPPBJ` | dasar | 1 | Ya | Portrait |
| `SPK` | dasar, `barang`, `konstruksi`, `konsultansi` | 4 | Ya | Portrait |
| `PERJ` | dasar, `barang`, `konstruksi`, `konsultansi` | 4 | Ya | Portrait |
| `KWT` | dasar, `barang` | 2 | Ya | Portrait |
| `SSUK` | dasar, `barang`, `konstruksi`, `konsultansi` | 4 | Tidak *(Lampiran)* | Portrait |
| `SSKK` | dasar, `barang`, `konstruksi`, `konsultansi` | 4 | Tidak *(Lampiran)* | Portrait |
| `SPMK` | dasar | 1 | Ya | Portrait |
| `BAPLK` | dasar | 1 | Ya | Portrait |
| `BARP` | dasar, `konsultansi` | 2 | Ya | Portrait |
| `BAPP` | dasar, `barang`, `konstruksi`, `konsultansi` | 4 | Ya | Portrait |
| `BAST` | dasar, `barang`, `konstruksi` | 3 | Ya | Portrait |
| `LPP` | dasar, `barang` | 2 | Ya | Portrait |
| `BAP` | dasar | 1 | Ya | Portrait |
| `BASTA` | dasar | 1 | Ya | Portrait |
| **Total** | | **44** | | |

#### Penanganan Inline Bold (`**teks**`) di Word-Canvas (Tanpa Mengubah `doc_canvas_editor.js`)
Karena `assets/js/doc_canvas_editor.js` mengaktifkan `contenteditable="plaintext-only"` dan membaca/menyimpan `el.innerText` serta `DocStyleHelper::sanitizePlainText()` menghapus tag HTML, blok yang memuat `**teks tebal**` campuran **tidak** boleh merender `<strong>` di dalam satu `[data-field-key]` (karena saat disimpan tanda `**` akan hilang) dan **tidak** boleh menampilkan karakter mentah `**` kepada pengguna.
- **Mekanisme (*Single-Source Run Splitting*)**: Helper bersama `PengadaanTextRuns::split(string $text)` memecah teks bertanda `**...**` menjadi run berurutan `[{text, bold}]`.
  - Jika sebuah blok hanya punya 1 run, render normal satu `<span data-field-key="{blockId}">`.
  - Jika sebuah blok punya run campuran (tebal & normal), `canvas_document.php` merender satu `<p>`/`<div>` yang berisi run inline terpisah `<span data-field-key="{blockId}.r0">...</span><strong data-field-key="{blockId}.r1">...</strong>` (tidak ada `**` mentah, *bold* 100% aman saat diedit & disimpan, tidak perlu menyentuh `doc_canvas_editor.js` maupun `DocStyleHelper`!), dan `PengadaanWordBuilder` memancarkan `TextRun` identik dari key `{blockId}.r{i}` yang sama.

#### Skema Blok (`blocks_json` — JSON Array Terurut)
Setiap elemen blok memiliki `id` unik (dipakai sebagai `field_key` di Word-Canvas untuk *override* teks dan *styling* per elemen), `type`, dan properti spesifik. Teks mendukung penanda tebal `**teks**` dan token dinamis `{{nama_token}}` yang disubstitusi saat resolusi (setiap token kosong menjadi `'-'`).

1. **`kop`** — `{id, type: "kop"}`: merender KOP Surat Resmi murni E-SAR (`kop_surat.php` / `WordExportService::addKopInstansi()`).
2. **`judul`** — `{id, type: "judul", title, subtitles: string[], nomor_template?: string, page_break_before?: bool}`: judul tengah tebal + subjudul + nomor dokumen.
3. **`kepala_surat`** — `{id, type: "kepala_surat", kota_tanggal, nomor, sifat, lampiran, hal}`: tata letak kepala surat dinas `UPL` & `SPPBJ` (Nomor/Sifat/Lampiran/Hal + tempat/tanggal di kanan).
4. **`tujuan`** — `{id, type: "tujuan", lines: string[]}`: blok alamat tujuan `Yth. ...`.
5. **`subjudul`** — `{id, type: "subjudul", text, editable?: true}`: subjudul tebal rata kiri (`I. PIHAK KESATU`, `A. HASIL EVALUASI`, dll.).
6. **`pasal`** — `{id, type: "pasal", nomor, judul}`: judul pasal tengah tebal (`Pasal 1` / `ISTILAH DAN UNGKAPAN`).
7. **`paragraf`** — `{id, type: "paragraf", text, align?: "justify"|"left"|"center"|"right", bold?: bool, italic?: bool, indent_cm?: float, editable?: true}`: paragraf utama (mendukung `**bold**` dan `\n`).
8. **`kv_table`** — `{id, type: "kv_table", rows: [{label, value}], label_cm?: float, indent_cm?: float, borderless?: bool}`: tabel identitas tanpa garis (`Nama : ...`, `NIP : ...`, `Paket : ...`).
9. **`info_box_table`** — `{id, type: "info_box_table", rows: [{label, value}], label_cm?: float}`: tabel kotak bergaris 2 kolom (header metadata `SPK`, `SPES`, dan `Lampiran Kuitansi` — **tanpa warna *fill***, label dicetak tebal dengan border tegas).
10. **`daftar`** — `{id, type: "daftar", style: "number"|"alpha"|"none", start?: int, indent_cm?: float, items: [{label?: string, text: string}], editable?: true}`: daftar bernomor/berhuruf dengan *hanging indent* rapi.
11. **`ketentuan_tab`** — `{id, type: "ketentuan_tab", rows: [{num, label, value}]}`: daftar bernomor 3 kolom rapi tanpa garis (dipakai pada `SPMK`).
12. **`data_table`** — `{id, type: "data_table", source: "items"|"bast_items"|"hps_items"|"bakn_adm"|"bakn_teknis"|"bakn_hps"|"bakn_pen"|"bakn_nego"|"bakn_rekap"|"kwt_pembayaran"|"static", columns: [{header, width_cm, align, key}], summary_rows?: [{label, value, bold?, colspan?}], static_rows?: string[][]}`: tabel data bergaris hitam tanpa warna *fill* dengan header berulang (`tblHeader`) saat lintas halaman di Word.
13. **`ssuk_clauses`** — `{id, type: "ssuk_clauses", include_spk_terms?: bool, spk_terms: array, ssuk_items: array}`: menampilkan bagian *Syarat Umum SPK* hanya jika `bentuk_kontrak === 'SPK'` (otomatis disembunyikan untuk `PERJ`), diikuti tabel 2 kolom polos pasal-pasal SSUK (`4.4 cm` judul pasal kiri | `11.6 cm` rincian ayat kanan).
14. **`sskk_table`** — `{id, type: "sskk_table", rows: [{klausul, no_ssuk, isi: array}]}`: tabel 3 kolom bergaris SSKK (`4.6 cm` | `1.8 cm` | `9.6 cm`).
15. **`kuitansi_header`** — `{id, type: "kuitansi_header", ta_label, ta_value, mak_label, mak_value, title, nomor, sudah_terima, uang_sejumlah, untuk_pembayaran, jumlah_box, catatan_pajak, penerimaan_ttd}`: layout khusus halaman 1 Kuitansi bermeterai (kotak terbilang, kotak nominal bergaris tebal, kotak meterai Rp10.000).
16. **`foto_grid`** — `{id, type: "foto_grid", source: "lpp_dokumentasi"}`: lampiran dokumentasi foto `LPP`/`LPP_N` per kategori (`sebelum`, `pelaksanaan`, `sesudah`) dalam grid 2 kolom × 3 baris per halaman (rasio kotak 4:3, tanpa *cropping*, gambar disematkan aman lewat endpoint `file_view` di Canvas dan path fisik JPEG sementara di PhpWord).
17. **`tanda_tangan`** — `{id, type: "tanda_tangan", columns: [{lines: string[], nama: string, nip_or_role: string, meterai?: string}]}`: 1 atau 2 kolom tanda tangan (konsisten rata kiri per konvensi dokumen E-SAR).
18. **`tembusan`** — `{id, type: "tembusan", items: string[]}`: daftar tembusan (`SPPBJ`).
19. **`page_break`** — `{id, type: "page_break"}`: pemisah halaman eksplisit (dipakai antara Perjanjian dan Lampiran Daftar Kuantitas, antara Kuitansi hal. 1 dan Lampiran hal. 2, antara Laporan dan Lampiran Foto LPP, serta antara Syarat Umum SPK dan SSUK).

*(Catatan: di daftar ringkas sebelumnya ada 17 tipe; daftar final mencakup **19 tipe blok** karena `tujuan` dan `tembusan` dipisahkan secara eksplisit agar perataan dan indentasinya bersih di HTML maupun PhpWord.)*

#### Integrasi dengan `DocumentCanvasService`, `WordExportService`, dan `DocStyleHelper`
- **`DocStyleHelper::MAX_FIELDS`**: naikkan dari `500` menjadi `1500` agar dokumen panjang seperti `SSUK` dan `KAK` dapat menyimpan seluruh suntingan per blok tanpa terpotong.
- **Identitas `doc_type` di `document_canvas_drafts`** (kolom `VARCHAR(40)` sudah cukup):
  - 20 dokumen kontrak: `pengadaan_kak`, `pengadaan_hps`, `pengadaan_upl`, `pengadaan_spes`, `pengadaan_bakn`, `pengadaan_bahpl`, `pengadaan_sppbj`, `pengadaan_spk`, `pengadaan_perj`, `pengadaan_kwt`, `pengadaan_ssuk`, `pengadaan_sskk`, `pengadaan_spmk`, `pengadaan_baplk`, `pengadaan_barp`, `pengadaan_bapp`, `pengadaan_bast`, `pengadaan_lpp`, `pengadaan_bap`, `pengadaan_basta`.
  - Pratinjau template katalog: `pengadaan_tpl` (`ref_id = id_template`, `sub_id = 0`, `can_edit = false` karena penyuntingan struktur template dilakukan di halaman `pengadaan_template_edit`).
  - `ref_id = id_kontrak`, `sub_id = termin_ke` (`0` untuk sekaligus/dokumen pokok, `1..N` untuk dokumen termin).
- **RBAC `DocumentCanvasService::allowedRolesForDoc()`**: semua `doc_type` berawalan `'pengadaan_'` yang terdaftar di `KNOWN_DOC_TYPES` mengembalikan `['administrator', 'pengadaan']`.
- **Penguncian edit saat PDF sah sudah diunggah**: Jika `pengadaan_dokumen.file_pdf` tidak kosong, `PengadaanDocumentResolver` mengembalikan `can_edit = false` (tetap bisa pratinjau, cetak, dan ekspor `.docx`).
- **Navigasi Prev/Next di `DocCanvasApiController::show()`**: Untuk `str_starts_with($docType, 'pengadaan_') && $docType !== 'pengadaan_tpl'`, isi `$navDocs`, `$navCurrentIdx`, `$navPrev`, `$navNext` memakai `DocumentCanvasService::listPengadaanDocuments($kontrak)` agar operator bisa berpindah dari `KAK → HPS → UPL → ... → BAP` tanpa kembali ke halaman detail kontrak.
- **Komponen Bersama**:
  - `services/canvas/PengadaanCanvasBuilder.php` — menyelesaikan `blocks_json` dari `pengadaan_template` + data kontrak + kalkulasi `PengadaanCalculationService` + token dinamis + lintas-rujukan dokumen & legalitas penyedia.
  - `views/pengadaan/canvas_document.php` — **1 renderer HTML** untuk ke-19 tipe blok, lengkap dengan atribut `data-field-key`, `data-orig-value`, `data-style-key`, dan `data-style-label` (wajib mengikuti kontrak `assets/js/doc_canvas_editor.js` — **tanpa** class CSS `uppercase` pada elemen `[data-field-key]`, dan class `no-zebra` + `style="background:transparent;"` pada setiap `<table>` di dalam `.doc-canvas-sheet`).
  - `services/word/PengadaanWordBuilder.php` — **1 exporter PhpWord** (didaftarkan lewat `WordExportService::ensureBuiltinBuilder()` untuk semua `pengadaan_*`) untuk ke-19 tipe blok yang menghasilkan `.docx` identik dengan KOP resmi murni E-SAR (`WordExportService::addKopInstansi()`) dan tabel tanpa *fill* berwarna.
  - `services/PengadaanCalculationService.php` — `calculateTaxBreakdown()`, `cleanNumberInput()`, `cleanRupiahInput()`, `hitungPph()`, `computeHpsAndNegotiation()`, `alokasiTahap()`, `labelMilestone()`, `buildDisplayItemRows()`.
  - `services/PengadaanKategoriService.php` — porting aturan `KategoriPengadaanService` (kategori, metode, bentuk kontrak Pasal 28, validasi, dokumen berlaku, label/singkatan, daftar PPK dari `PejabatModel`).
  - `services/PengadaanZipService.php` — ekspor massal ZIP:
    - Mode `'docx'`: me-render setiap dokumen terpilih *on-the-fly* melalui `DocumentCanvasService::resolve()` + `WordExportService::exportDocx()` ke folder sementara `sys_get_temp_dir()` sehingga **seluruh suntingan & styling Word-Canvas ikut terbawa** ke dalam arsip ZIP (`01_KAK.docx`, `02_HPS.docx`, dst.), lalu langsung dibersihkan setelah streaming.
    - Mode `'arsip'`: mengemas berkas PDF sah bertanda tangan dari `uploads/pengadaan_arsip/` secara berurutan.
- **Catatan Ekstraksi Seed (Satu Kali saat Penyiapan Implementasi)**:
  - Skrip *seeder* / generator build-time membaca struktur dari `build_templates.php`, `generate_kak_templates.php`, `template_SPES*.docx`, dan `bin/template_data/` untuk menghasilkan file statis mandiri `database/seeds/pengadaan_templates_data.php` di dalam repo `sarsip`. Setelah file seed selesai dibuat dan diverifikasi, aplikasi E-SAR 100% mandiri tanpa ketergantungan ke repo `pengadaan`.

---

### 5.6 Penyimpanan Berkas & `FileViewController`

Tiga direktori penyimpanan baru (di luar akses langsung web, sama seperti modul lain di E-SAR; ditambahkan ke pengecekan keamanan Nginx/.htaccess):
- Gunakan `UploadHelper::store()` (`uploads/<scope>/`, nama acak `bin2hex(random_bytes(16)).ext`, mode `0644`, verifikasi `finfo` + pasangan ekstensi/MIME) serta `UploadHelper::deleteSafe()` agar selaras konvensi keamanan dan *backup* otomatis `BackupService::createUploadsZip()` di E-SAR.
- `uploads/pengadaan_arsip/` — PDF arsip sah bertanda tangan (maks 20 MB, validasi ekstensi `.pdf` + MIME `finfo` + magic bytes `%PDF`).
- `uploads/pengadaan_rekanan/` — PDF legalitas penyedia (maks 10 MB, validasi `.pdf` + MIME + `%PDF`).
- `uploads/pengadaan_dokumentasi/` — foto dokumentasi LPP (maks 10 MB, JPG/PNG/WEBP → koreksi orientasi EXIF → *resize* maks 1600 px → simpan sebagai JPEG kualitas 82).

Tambahkan 3 scope pada `FileViewController::scopeDirs()` & `authorizeAndResolve()`:
- `'pengadaan_arsip'`, `'pengadaan_rekanan'`, `'pengadaan_dokumentasi'` — wajib login dan role `['administrator', 'pengadaan']` (selain itu HTTP 403). Resolusi file ketat via `resolveSafePath()` dan `id` mengacu ke primary key masing-masing tabel (`id_dokumen` / `id_riwayat`, `id_arsip_rek`, `id_foto`).
- Untuk `pengadaan_arsip`, izinkan query opsional `&history=1` bila `id` merujuk ke `pengadaan_dokumen_riwayat.id_riwayat` agar versi PDF lama tetap bisa dipratinjau/diunduh dari tab Riwayat Arsip.

---

### 5.7 Peta Rute Lengkap (`config/routes.php`)

Seluruh rute halaman (`page`), aksi POST (`action`, wajib CSRF), dan endpoint JSON (`api`).

#### Halaman (`GET`)
| Route `?page=` | Controller::Action | Roles |
| :--- | :--- | :--- |
| `pengadaan_dashboard` | `PengadaanDashboardController::index` | `administrator`, `pengadaan` |
| `pengadaan_kontrak` | `PengadaanKontrakController::index` | `administrator`, `pengadaan` |
| `pengadaan_kontrak_form` | `PengadaanKontrakController::form` | `administrator`, `pengadaan` |
| `pengadaan_kontrak_detail` | `PengadaanKontrakController::detail` | `administrator`, `pengadaan` |
| `pengadaan_kontrak_dibatalkan` | `PengadaanKontrakController::dibatalkan` | `administrator` |
| `pengadaan_penyedia` | `PengadaanPenyediaController::index` | `administrator`, `pengadaan` |
| `pengadaan_penyedia_detail` | `PengadaanPenyediaController::detail` | `administrator`, `pengadaan` |
| `pengadaan_kelengkapan` | `PengadaanReferensiController::kelengkapan` | `administrator`, `pengadaan` |
| `pengadaan_template` | `PengadaanTemplateController::index` | `administrator`, `pengadaan` |
| `pengadaan_template_edit` | `PengadaanTemplateController::editForm` | `administrator`, `pengadaan` |
| `laporan_pengadaan` | `LaporanPengadaanController::index` | `administrator`, `pengadaan` |
| `cetak_laporan_pengadaan` | `LaporanPengadaanController::cetak` | `administrator`, `pengadaan` |
| `laporan_pengadaan_excel` | `LaporanPengadaanController::exportExcel` | `administrator`, `pengadaan` |

*(Serta perluasan array role hardcoded di `config/routes.php`: tambahkan `'pengadaan'` ke `page:data_pejabat` [L94], `page:penomoran_surat` [L121], `page:doc_canvas` [L293], `action:canvas_export_docx` [L880], `api:canvas_save` [L1142], dan `api:canvas_reset` [L1149] dengan validasi granular per tipe dokumen di `DocumentCanvasService::authorizeDoc()`.)*

#### Aksi (`POST`, CSRF wajib) & Download
| Route `?action=` | Controller::Action | Roles |
| :--- | :--- | :--- |
| `pengadaan_kontrak_store` | `PengadaanKontrakController::store` | `administrator`, `pengadaan` |
| `pengadaan_kontrak_update` | `PengadaanKontrakController::update` | `administrator`, `pengadaan` |
| `pengadaan_kontrak_delete` | `PengadaanKontrakController::softDelete` | `administrator` |
| `pengadaan_kontrak_restore` | `PengadaanKontrakController::restore` | `administrator` |
| `pengadaan_kontrak_purge` | `PengadaanKontrakController::purge` | `administrator` |
| `pengadaan_dok_provision` | `PengadaanArsipController::provision` | `administrator`, `pengadaan` |
| `pengadaan_dok_provision_all` | `PengadaanArsipController::provisionAll` | `administrator`, `pengadaan` |
| `pengadaan_dok_provision_termin` | `PengadaanArsipController::provisionTermin` | `administrator`, `pengadaan` |
| `pengadaan_dok_upload_pdf` | `PengadaanArsipController::uploadPdf` | `administrator`, `pengadaan` |
| `pengadaan_dok_delete_pdf` | `PengadaanArsipController::deletePdf` | `administrator` |
| `pengadaan_dok_bulk_zip` | `PengadaanArsipController::bulkZip` | `administrator`, `pengadaan` |
| `pengadaan_penyedia_store` | `PengadaanPenyediaController::store` | `administrator`, `pengadaan` |
| `pengadaan_penyedia_update` | `PengadaanPenyediaController::update` | `administrator`, `pengadaan` |
| `pengadaan_penyedia_delete` | `PengadaanPenyediaController::delete` | `administrator` |
| `pengadaan_penyedia_doc_store` | `PengadaanPenyediaController::storeDokumen` | `administrator`, `pengadaan` |
| `pengadaan_penyedia_doc_update` | `PengadaanPenyediaController::updateDokumen` | `administrator`, `pengadaan` |
| `pengadaan_penyedia_doc_delete` | `PengadaanPenyediaController::deleteDokumen` | `administrator` |
| `pengadaan_template_update` | `PengadaanTemplateController::update` | `administrator`, `pengadaan` |
| `pengadaan_template_reset` | `PengadaanTemplateController::reset` | `administrator`, `pengadaan` |

#### API JSON (`?api=`)
> **Wajib Audit Keamanan E-SAR (`test_security_audit.php` L736–757):** Setiap rute `api` (termasuk `GET`) wajib mendeklarasikan `'csrf' => true` dan array `'roles'` non-kosong (`Router::dispatch()` otomatis melewati pemeriksaan CSRF untuk `GET`/`HEAD`).

| Route `?api=` | Method | CSRF Flag | Controller::Action | Roles |
| :--- | :---: | :---: | :--- | :--- |
| `pengadaan_nomor_unused` | `GET` | `true` | `PengadaanArsipController::apiUnusedNumbers` | `administrator`, `pengadaan` |
| `pengadaan_foto_list` | `GET` | `true` | `PengadaanDokumentasiController::apiList` | `administrator`, `pengadaan` |
| `pengadaan_foto_upload` | `POST` | `true` | `PengadaanDokumentasiController::apiUpload` | `administrator`, `pengadaan` |
| `pengadaan_foto_caption` | `POST` | `true` | `PengadaanDokumentasiController::apiUpdateCaption` | `administrator`, `pengadaan` |
| `pengadaan_foto_delete` | `POST` | `true` | `PengadaanDokumentasiController::apiDelete` | `administrator`, `pengadaan` |

---

### 5.8 Kontrak UI/UX per Halaman (Ringkas & Fokus Fungsi)

Mengikuti standar desain E-SAR (tanpa teks keterangan berlebihan, DataTablePro, *zebra striping*, `modal_picker.js` untuk select >10 opsi, SweetAlert + toast kanan atas):

1. **Dashboard Pengadaan (`views/pengadaan/dashboard.php`)**:
   - Strip KPI kompak: Total Paket Aktif, Akumulasi Nilai Kontrak (TA berjalan), Kesiapan Berkas (bernomor / arsip sah PDF), Mitra Penyedia & Pejabat PPK.
   - Tabel ringkas Paket Terbaru (tautan langsung ke Detail Kontrak) + pintasan *Buat Paket Kontrak*.
2. **Paket Kontrak (`views/pengadaan/kontrak_list.php`, `kontrak_form.php`, `kontrak_detail.php`, `kontrak_dibatalkan.php`)**:
   - *Daftar*: DataTablePro (filter Tahun, Kategori, Bentuk Kontrak, Cara Bayar, Kelengkapan). Tombol menuju *Paket Dibatalkan* khusus `administrator`.
   - *Form Tambah/Edit*: Stepper wizard 4 langkah (1. Para Pihak & Spesifikasi/Jadwal → 2. Rincian Barang/Jasa + Paste Excel langsung & modal + kelompok item → 3. Legalitas/Kategori/Metode/Bentuk Kontrak Pasal 28, Nomor & Tanggal Kontrak [wajib; tombol `#` untuk *auto-generate* dari `PenomoranModel` saat simpan atau input manual untuk `SP` e-Katalog], serta Kode Akun 6 digit *free-text* → 4. Skema Pembayaran & Jadwal Termin bila `termin`). `id_rekanan` memakai `modal_picker.js` bila >10 data. Saat `store()`/`update()`, nomor kontrak utama (`SPK`/`PERJ`/`KWT`) langsung disinkronkan ke `penomoran_surat` & `pengadaan_dokumen` dalam transaksi yang sama (seperti perilaku aplikasi pengadaan lama); untuk `SP` e-Katalog cukup dicatat di `pengadaan_kontrak.nomor_kontrak`.
   - *Detail Kontrak*:
     - Header ringkas + panel **Alur Dokumen per Fase** (*badge* status: Belum / Bernomor / PDF Sah) + indikator **Kelengkapan Data**.
     - Tombol **Alokasikan Semua Nomor Pokok**, **Unduh Massal ZIP** (pilihan: *Word `.docx`* atau *PDF Arsip Sah*), *Edit Kontrak*, *Batalkan Kontrak* (`administrator`).
     - Tabel dokumen pokok (dan grup per Termin untuk kontrak `termin`, dengan indikator terkunci untuk *sequential guard*): tiap baris menampilkan kode, nama, nomor/tanggal (edit/alokasi otomatis/pilih nomor eksisting dari `penomoran_surat`), status PDF sah, tombol **Pratinjau**, **Edit Canvas**, **Download dropdown (PDF / Word `.docx`)**, **Unggah PDF Sah**, serta tombol **Kelola Foto** khusus baris `LPP`/`LPP_N`.
     - Tab/panel **Riwayat Arsip** (`pengadaan_dokumen_riwayat`) dan kartu **Rincian Item & Jadwal Termin**.
3. **Penyedia Barang dan Jasa (`views/pengadaan/penyedia_list.php`, `penyedia_detail.php`)**:
   - *Daftar*: DataTablePro (nama perusahaan, direktur, NPWP, bank/rekening, jumlah kontrak, jumlah berkas legalitas) + modal Tambah/Edit Penyedia.
   - *Detail*: kartu profil ringkas (Pimpinan/Kontak, NPWP/Alamat, Rekening, Total Legalitas) + DataTablePro berkas legalitas PDF (Upload, Edit metadata/ganti file, Pratinjau via `file_view`, Unduh, Hapus oleh `administrator`).
4. **Kelengkapan Dokumen (`views/pengadaan/kelengkapan.php`)**:
   - Tab 4 kategori pengadaan (`Barang`, `Konstruksi`, `Konsultansi`, `Jasa Lainnya`), menampilkan target dokumen bernomor (sekaligus vs termin), tabel daftar dokumen per fase (penerbit, pola penomoran E-SAR, ketentuan hukum, tautan pratinjau template di Word-Canvas), ringkasan dokumen pemilihan per metode, serta tombol **Cetak / Simpan PDF**.
5. **Template Dokumen (`views/pengadaan/template_list.php`, `template_edit.php`)**:
   - *Katalog*: DataTablePro berisi 44 template (filter Fase, Kategori/Varian, Bernomor/Non-nomor) dengan aksi **Pratinjau Canvas** (`?page=doc_canvas&doc_type=pengadaan_tpl&ref_id={id}&preview=1`) dan **Edit Redaksi**.
   - *Editor Redaksi*: form terstruktur yang menjaga `id` blok struktural tetap stabil (agar override `document_canvas_drafts` tidak yatim):
     - Mengubah teks di dalam seluruh blok yang ada (`judul`, `subjudul`, `pasal`, `paragraf`, `kv_table`, `info_box_table`, `ketentuan_tab`, `kuitansi_header`, `tanda_tangan`).
     - Menambah/menghapus baris pada blok daftar/klausul (`daftar`, `tembusan`, `sskk_table`, `ssuk_clauses`) dengan penomoran key deterministik baru.
     - **Tidak** menyediakan *drag-and-drop*/penghapusan blok struktural (`kop`, `foto_grid`, `tanda_tangan`, `data_table` dinamis). Menampilkan daftar token `{{...}}` yang didukung sebagai bantuan sisip cepat (**bukan** menu Kamus Variabel terpisah), tombol **Simpan Redaksi**, **Pratinjau Live Canvas**, dan **Reset ke Standar**.
6. **Buku Register Pengadaan (`views/pengadaan/laporan.php`, `laporan_cetak.php`)**:
   - Terletak di grup **Laporan** sidebar E-SAR. Filter Tahun, PPK, Penyedia, Cara Bayar, Status Naskah, dan Pencarian.
   - Tabel ringkas + tombol **Cetak Register** (A4 Landscape dengan KOP resmi murni E-SAR) dan **Ekspor Excel** (`.xls` sanitasi formula injection `=`, `+`, `-`, `@`).

---

## 6. Strategi Pengujian & Verifikasi

1. **Syntax & Assets:** `php -l` pada seluruh file PHP baru & yang diubah; kompilasi ulang `assets/css/tailwind.css` via CLI Tailwind lokal tanpa warning error.
2. **Idempotensi Migrasi:** Jalankan `database/migrate.php` dua kali berturut-turut; pastikan run kedua melaporkan `0 migrations pending`, user `pengadaan` ada (login `Kendari2026` sukses), `USMAN S.Sos., M.M.` terdaftar sebagai `Pejabat Pengadaan`, 10 `master_jenis_naskah` baru ada, 44 `pengadaan_template` ter-seed, dan `SPK-02` + 3 penyedia + 16 item + 9 nomor `penomoran_surat` termigrasi tanpa duplikasi.
3. **Pengujian Regresi E-SAR (Update Test Lama):**
   - `tests/test_migrations_and_helpers.php`: sesuaikan assertion ENUM `users.role` (baris 103) dari 4 menjadi 5 role (`'administrator','admin','kepegawaian','keuangan','pengadaan'`).
   - `tests/test_security_audit.php`: perluas `$reqRole` & `$roleMatrix` (baris 799–842) untuk role `pengadaan` (akses diizinkan ke halaman pengadaan + read-only `penomoran_surat`/`data_pejabat`, HTTP 403 ke Arsip/Cuti/Keuangan/User/Settings/Backup dan aksi tulis `pejabat_*`/`penomoran_*`).
   - `tests/test_pejabat_layout_and_user_mgmt.php`: sesuaikan assertion jumlah dropdown sidebar `administrator` dari `6` menjadi `7` (baris 452–462) karena penambahan grup `Pengadaan Barang & Jasa`, serta baris 511 bila label kolom `Jabatan Pengelola Keuangan` diubah.
   - `tests/test_admin_master_and_backup.php` (baris 185, 193, 232) & `tests/test_numbering_perka_bnpp.php` (baris 347): tambahkan `pengadaan` pada daftar role uji.
   - Jalankan seluruh test suite eksisting (`test_numbering_perka_bnpp`, `test_arsip_retention_laporan`, `test_keuangan_master_and_dashboard`, `test_security_audit`, `test_jra_pemberkasan_aski` dengan catatan `id_doc=709` lama).
4. **Test Suite Baru `tests/test_pengadaan_integration.php`:**
   - Kalkulasi `11/12 * DPP * 12%`, PPh 22/23, pembulatan HPS non-flat, Penawaran, dan BAKN.
   - Aturan `PengadaanKategoriService` (batas KWT/SPK/PERJ/SP, validasi metode/jenis/masa pemeliharaan).
   - Alokasi penomoran terpadu ke `penomoran_surat` (termasuk `UPL` → `Surat Keluar` / `B`, transaksi atomik multi-dokumen, *sequential guard* termin, blokir hapus nomor terpakai di `PenomoranController`, proteksi hapus `PejabatModel::isReferenced()`).
   - Resolusi **seluruh 44 template** di Word-Canvas + ekspor `.docx` valid via `WordExportService::exportDocx()` (periksa tidak ada token `{{...}}` mentah tersisa, ukuran >0, valid ZIP OpenXML).
   - Ekspor ZIP massal mode `'docx'` (memastikan override Canvas ikut terbawa) dan mode `'arsip'`.
   - Validasi upload PDF (`%PDF`), foto LPP, dan RBAC `FileViewController` untuk 3 scope baru.
5. **Verifikasi Browser/HTTP Live (`http://localhost:8081`)**: login sebagai `pengadaan` dan `administrator`, cek HTTP 200 di seluruh 6 halaman utama + `doc_canvas` + pratinjau template + cetak register, serta `graphify update .`.

---

## 7. Keputusan yang Ditetapkan Perancang (*Author Calls — termasuk tindak lanjut Builder Check*)

Seluruh poin di bawah ini adalah pilihan teknis/default yang saya tetapkan agar dokumen siap direncanakan; silakan koreksi bila ada yang tidak sesuai sebelum implementasi dimulai:

1. **Inline `**bold**` pada Word-Canvas (*Run Splitting*)**: Teks bertanda `**...**` dipecah menjadi run inline terpisah (`{blockId}.r0`, `{blockId}.r1`, ...) oleh helper `PengadaanTextRuns::split()` sehingga tampil WYSIWYG tanpa tanda `**` mentah, tetap aman diedit dengan `plaintext-only` `doc_canvas_editor.js`, dan menghasilkan `TextRun` `.docx` yang identik.
2. **Kode Akun 6 Digit (*Free-Text*, Terpisah dari Pagu E-SPPD)**: `pengadaan_kontrak.kode_akun` memakai input teks bebas 6 digit (mis. `521211`) dan **tidak** dikaitkan ke pagu/serapan `master_akun_mak` E-SPPD karena `master_akun_mak` saat ini hanya memuat 11 akun perjalanan dinas (`524111`/`524113`). *(Jika Anda ingin pagu pengadaan ikut dihitung di `master_akun_mak` setelah RKKS pengadaan diimpor, beri tahu saat meninjau desain ini.)*
3. **Status `penomoran_surat` saat Kontrak Dibatalkan / Dihapus Permanen**: Nomor yang pernah terbit tetap berstatus `'sudah'` di `penomoran_surat` (tidak dihapus dan tidak di-reset ke `'belum'`) agar nomor resmi tidak pernah dipakai ulang secara otomatis dan jejak audit tetap utuh.
4. **Kebijakan Migrasi Nomor 2 Digit `SPK-02` (`B-02/...`, dll.)**: Nomor historis dimigrasikan apa adanya ke `penomoran_surat`; bila `(kategori, tahun, nomor_urut)` sudah ada pada produksi, `nomor_urut` diset `NULL` agar tidak bertabrakan, dan sinkronisasi tanggal pada tahun yang sama mempertahankan lebar digit aslinya (`-02` tetap `-02`, `-002` tetap `-002`).
5. **Penguncian & Pembersihan Saat Edit Kontrak**: Nomor, tanggal, dan bentuk kontrak terkunci bila PDF sah naskah kontrak utama sudah diunggah; dokumen yatim akibat perubahan kategori/metode/bentuk/termin otomatis dipindahkan ke `pengadaan_dokumen_riwayat` (`peristiwa = 'pembersihan'`).
6. **Input Nomor Kontrak di Wizard Langkah 3**: Tetap mengikuti alur aplikasi pengadaan lama — `nomor_kontrak` diisi/dialokasikan otomatis dari Langkah 3 saat kontrak disimpan (bukan dibiarkan kosong); dokumen lainnya (`UPL`, `BAKN`, `BAHPL`, `SPPBJ`, `SPMK`, `BAPP`, `BAST`, `BAP`, `BASTA`) dialokasikan dari halaman Detail Kontrak.
7. **Batas Editor `Template Dokumen`**: Teks seluruh blok dapat disunting dan baris/item dalam `daftar`, `tembusan`, `ssuk_clauses`, serta `sskk_table` dapat ditambah/dihapus; blok struktural (`kop`, `tanda_tangan`, `foto_grid`, tabel dinamis) tidak dapat dihapus/diurut ulang agar `id` blok stabil.
8. **Tema warna role `pengadaan`**: Hijau *sage/forest* (`#15803d`) dipilih agar jelas berbeda dari teal `kepegawaian`, biru `admin`, amber `keuangan`, atau oranye `administrator`.
9. **Aksi destruktif (hapus permanen kontrak, hapus penyedia, hapus dokumen legalitas, hapus PDF arsip sah)**: Dibatasi khusus untuk role `administrator` (selaras konvensi E-SAR dan `require_role('admin')` di aplikasi pengadaan lama).
10. **Ekspor Buku Register Excel**: Menggunakan format HTML-Excel `.xls` dengan sanitasi *formula injection* (`sanitize_excel_cell`) seperti aplikasi lama agar tata letak multi-row header 21 kolom tetap identik.
11. **File `PERUSAHAAN_3_1792800427_842.pdf` yang hilang di folder sumber**: Metadata baris NIB tetap dimigrasikan dengan `file_path = NULL` dan catatan log migrasi; pengguna cukup mengunggah ulang PDF NIB di menu Penyedia bila diperlukan.
12. **Edit Redaksi `pengadaan_template`**: Perubahan template hanya berlaku pada dokumen yang belum memiliki override manual di `document_canvas_drafts`; override manual pengguna di tiap kontrak tetap aman.

## 8. Diserahkan kepada Implementer (*Left to the Builder*)

- Rincian kelas utilitas Tailwind dalam batas token desain E-SAR, penataan mikro spasi form stepper, dan pemisahan file JS (`assets/js/pengadaan_kontrak_form.js`, `assets/js/pengadaan_excel_paste.js`, `assets/js/pengadaan_detail.js`, `assets/js/pengadaan_foto.js`).
- Struktur internal helper *escaping*/parsing token `{{...}}` di `PengadaanCanvasBuilder` dan `PengadaanWordBuilder` selama hasil HTML Canvas dan `.docx` konsisten 100%.
- Rincian fixture data contoh realistis untuk mode pratinjau `pengadaan_tpl` pada halaman *Template Dokumen*.
