# Rancangan Modul Jadwal Retensi Arsip (JRA PED-1/2020), Pemberkasan, & Kepatuhan ASKI Unit Pengolah

**Tanggal:** 29 Desember 2026  
**Proyek:** E-SAR (`sarsip`) — Kantor Pencarian dan Pertolongan Kelas A Kendari  
**Ruang Lingkup:** Opsi B — Paket Lengkap Kepatuhan ASKI Unit Pengolah (Pendekatan 1: Pemberkasan Langsung Terpadu + Master JRA Terpisah)  
**Status:** Disetujui pengguna (29 Desember 2026)

> **Catatan Revisi:** Enam poin teknis pasca *builder-check* (referensi sumber PDF/layout tanpa KOP, endpoint minimal pegawai untuk role `admin`, aturan mutasi berkas/laporan tahunan/ASKI, pembedaan *"Menunggu tutup berkas"* vs *"Permanen"*, serta penghapusan *hardcode* nama/HP pribadi dari migrasi) dan dua keputusan kebijakan pengguna terkait akses SKKAAD `Rahasia`/`Sangat Rahasia` serta penguncian/jejak audit `Musnah` telah seluruhnya disatukan ke dalam dokumen ini (**Bagian 6.6**).

---

## 1. Tujuan & Latar Belakang (*Intent & Why*)

Modul Arsip & Persuratan `sarsip` saat ini mengelola arsip secara datar (1 baris `documents` = 1 surat/item), memakai 1 tanggal retensi manual (`tgl_retensi`), dan hanya mendukung 2 status (`aktif` / `inaktif`). Untuk memenuhi kewajiban pelaporan kearsipan tahunan dan kesiapan Audit Sistem Kearsipan Internal (**ASKI KL — Unit Pengolah**) di Kantor Pencarian dan Pertolongan Kelas A Kendari sesuai **UU No. 43 Tahun 2009**, **PP No. 28 Tahun 2012**, **Perka ANRI No. 9 Tahun 2018**, dan **Pedoman JRA BNPP Nomor PED-1 Tahun 2020**, modul ini diperluas agar dapat:

1. Menghasilkan **Daftar Berkas Tahunan** (format lanskap A4, 8 kolom, pengelompokan 18 grup primer sesuai urutan resmi PED-1/2020, 3 blok tanda tangan) yang identik dengan dokumen pelaporan resmi KPP Kelas A Kendari Tahun 2025.
2. Menghasilkan **Daftar Isi Berkas Tahunan** (format lanskap A4, 12 kolom dengan *rowspan* per berkas, kalimat uraian informasi baku, jumlah lembar otomatis dari berkas PDF, keterangan media, SKKAAD, dan 3 blok tanda tangan) yang identik dengan dokumen pelaporan resmi Tahun 2025.
3. Menghasilkan **Berita Acara Pemindahan Arsip Inaktif** beserta **Lampiran Daftar Arsip Inaktif yang Dipindahkan** melalui editor **Word-Canvas SMEAC** (pratinjau, sunting, cetak PDF, dan unduh `.docx`).
4. Menghasilkan **Rekap Data Umum & Kesiapan ASKI Unit Pengolah** yang menghitung otomatis 15 butir pada sheet `DATA UMUM` instrumen ASKI beserta indikator kesiapan audit secara *real-time*.
5. Menggantikan penetapan retensi manual 1-tanggal menjadi **mesin retensi 3-tahap otomatis sesuai PED-1 Tahun 2020**: **Retensi Aktif** (termasuk berbasis *trigger/event* tutup berkas) → **Retensi Inaktif** → **Nasib Akhir** (`Musnah`, `Permanen`, `Dinilai Kembali`, atau `Masuk Berkas Perseorangan`).

---

## 2. Ruang Lingkup

### 2.1 Goals
- **Master JRA PED-1 Tahun 2020** lengkap (12 bidang Fasilitatif + 7 bidang Substantif) yang terhubung ke 179 kode pada `klasifikasi_arsip`, dilengkapi pratinjau dokumen PDF resmi `PED-1_2020_JRA_(YG_BISA_DISEARCH).pdf` melalui mekanisme Dokumen Acuan yang sudah ada.
- **Pemberkasan (Berkas → Item Arsip)** terintegrasi langsung pada `Input Arsip` (pilihan 1-klik *Buat Berkas Baru* atau *Gabung ke Berkas yang Ada*) dan dilengkapi halaman **Kelola Berkas** untuk menggabungkan, memisahkan, mengurutkan item, membuka/menutup berkas, mengelola tab *Belum Diberkaskan*, serta merapikan nomor berkas per grup primer.
- **Otomasi metadata item arsip**: hitung otomatis jumlah lembar dari PDF (`setasign/fpdi`), bentuk otomatis kalimat baku **Uraian Informasi Arsip**, penandaan **SKKAAD** (`Biasa`, `Terbatas`, `Rahasia`, `Sangat Rahasia`), **Media Arsip** (`Tekstual`, `Elektronik`, `Foto`, `Kartografi`, `Audio/Visual`), serta penanda **Arsip Vital** dan **Arsip Terjaga**.
- **Pencatatan Layanan & Peminjaman Arsip** (pencatatan fisik/salinan manual + pencatatan akses digital terdeduplikasi) untuk memenuhi kriteria ASKI UP 1.2 dan perhitungan jumlah pengguna arsip dalam 1 tahun terakhir.
- **Pemindahan Arsip Inaktif** ke Unit Kearsipan lengkap dengan **Berita Acara Pemindahan** berbasis Word-Canvas SMEAC (PDF + `.docx`) dan **Lampiran Daftar Berkas / Isi Berkas Inaktif yang Dipindahkan**.
- **Ekspor Ganda**: Pratinjau Cetak/PDF Lanskap A4 **dan** ekspor **Excel (`.xlsx`)** untuk Daftar Berkas, Daftar Isi Berkas, Rekap Data Umum ASKI, serta Lampiran Pemindahan Inaktif.
- **Pengaturan Terpusat**: Profil Unit Pengolah, default 3 penandatangan laporan arsip (dari Master Pegawai), dan metadata administratif ASKI di halaman `Pengaturan & DIPA`.

### 2.2 Non-Goals
- Tidak membangun integrasi API ke aplikasi eksternal SRIKANDI ANRI atau tanda tangan elektronik BSrE.
- Tidak membangun manajemen fisik rak/gudang Record Center pusat (cukup 1 kolom bebas `lokasi_simpan`, misalnya `Lemari A / Rak 2 / Boks 03`).
- Tidak mengubah alur kerja modul Kepegawaian (Cuti) atau Keuangan (E-SPPD), serta tidak menghapus laporan periode maupun matriks bulanan yang sudah ada.

### 2.3 Anti-Goals (Kegagalan Walau Secara Teknis Berjalan)
- Form input surat harian menjadi lambat atau membebani operator karena terlalu banyak isian wajib manual (semua default utama harus terisi otomatis dalam 1 klik: berkas baru, rekomendasi JRA, jumlah lembar, dan uraian informasi).
- Nomor berkas dan urutan 18 grup primer tidak cocok dengan urutan resmi PED-1/2020, atau hasil cetak Daftar Berkas/Isi Berkas terpotong berantakan saat dicetak ratusan baris.
- Terjadi regresi pada fitur arsip/SPPD/QR eksisting (`documents.tgl_retensi`, `documents.status_retensi`, pemilih SPRIN pada E-SPPD, validasi QR publik, dan *bulk download* ZIP).
- Terjadi kebocoran RBAC (misalnya role `admin` bisa mengakses canvas `cuti`/`sppd_*` atau dokumen acuan `master_sbu`/`master_mak`, maupun role `keuangan`/`kepegawaian` bisa mengubah arsip, JRA, layanan, atau pemindahan).

---

## 3. Batasan Teknis & Fondasi Sistem (*Constraints*)

- **Stack:** PHP 8+ Native MVC (`sarsip`), MySQL/MariaDB `InnoDB` dengan collation `utf8mb4_unicode_ci` (konsisten dengan migrasi `014_normalize_collations_and_indexes.php`).
- **UI & Aset Lokal (Zero CDN):** Tailwind CSS lokal, SweetAlert2 & toast kanan-atas seragam, DataTable Pro lokal, serta **modal JS dengan pencarian & pagination** untuk setiap pemilih yang datanya dapat melebihi 10 baris (Kode Klasifikasi, Berkas, Pegawai Peminjam, dan Penandatangan).
- **Keamanan:** RBAC ketat per route dan per controller (`administrator` & `admin` untuk seluruh fitur arsip/JRA/ASKI), token CSRF wajib pada seluruh `POST`, seluruh query memakai PDO *prepared statements*, seluruh output HTML memakai `SecurityHelper::e()`, serta pengamanan path file melalui `UploadHelper` dan `FileViewController`.
- **Tanpa Dependensi Composer Baru:** Memanfaatkan pustaka yang sudah terpasang:
  - `setasign/fpdi` untuk membaca jumlah halaman PDF secara otomatis.
  - `phpoffice/phpword` untuk mengekspor Berita Acara Pemindahan ke `.docx`.
  - `ZipArchive` bawaan PHP untuk kelas generator OOXML `.xlsx` mandiri (`services/SimpleXlsxBuilder.php`).
- **Data Real & Berkas Fisik:** Tidak menghapus berkas pada `uploads/` dan menjaga seluruh data arsip yang sudah ada (saat ini terdapat 1 dokumen real `id_doc=709`).

---

## 4. Pendekatan yang Dipertimbangkan (*Approaches*)

| Pendekatan | Ringkasan | Pertimbangan (*Trade-off*) | Keputusan |
|---|---|---|---|
| **Pendekatan 1: Pemberkasan Langsung Terpadu + Master JRA Terpisah** | Menambah `master_jra`, `arsip_berkas`, perluasan `documents`, `arsip_layanan`, dan `arsip_pemindahan`; pemberkasan dilakukan langsung di `Input Arsip` (default 1 klik Buat Berkas Baru / Gabung) disertai halaman `Kelola Berkas`. | Ada 1 blok ringkas tambahan di form input (sudah terisi otomatis), tetapi seluruh berkas, status retensi JRA, dan metrik ASKI selalu sinkron *real-time* tanpa kerja rekap ganda akhir tahun. | **Dipilih** |
| **Pendekatan 2: Input Datar + Batch Pemberkasan Terpisah** | Form `Input Arsip` tetap minimal tanpa pilihan berkas; surat masuk antrean *Belum Diberkaskan* lalu dikelompokkan berkala oleh Pengelola Arsip. | Input staf TU paling cepat, namun antrean rawan menumpuk dan angka ASKI tidak *real-time*. Kebutuhannya tetap diakomodasi melalui tab opsional *Belum Diberkaskan* pada Pendekatan 1. | Tidak dipilih |
| **Pendekatan 3: Tanpa Tabel Berkas (Agregasi `GROUP BY` di `documents`)** | Hanya menambah kolom `judul_berkas`, `no_berkas`, `skkaad`, dan JRA langsung pada `documents` / `klasifikasi_arsip`. | Perubahan skema paling kecil, namun rawan typo yang memecah berkas, gagal melacak status Buka/Tutup berkas untuk pemicu JRA berbasis *event*, dan menyulitkan Berita Acara Pemindahan tingkat berkas. | Tidak dipilih |

---

## 5. Desain Skema Database & Migrasi

Dua file migrasi idempoten baru (seluruh tabel menggunakan `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`):

- **`database/migrations/016_add_jra_pemberkasan_aski.php`**: DDL tabel baru, perluasan kolom tabel eksisting (`INFORMATION_SCHEMA` check agar idempoten), perluasan `keuangan_dokumen_acuan.modul`, serta *backfill* awal baris `documents` yang belum diberkaskan.
- **`database/migrations/017_seed_jra_ped1_2020.php`**: *Seed* lengkap ~170+ seri JRA PED-1 Tahun 2020 (12 bidang Fasilitatif + 7 bidang Substantif) **tertanam sebagai array PHP statis** di dalam file migrasi *(keputusan perancang: diekstrak dari berkas sumber resmi `media_1798528183537_755c8fe5.pdf` saat authoring agar instalasi baru/server produksi tidak bergantung pada path `.user_uploaded/`)*, penyalinan opsional PDF acuan ke `uploads/acuan_keuangan/` dan registrasi di `keuangan_dokumen_acuan` (`modul='master_jra'`) hanya jika berkas sumber lokal tersedia (atau diunggah ulang lewat UI Acuan), serta sinkronisasi awal referensi `id_jra` dan retensi 3-tahap pada berkas hasil *backfill*.

**Berkas Sumber Resmi Acuan Perancang (lokal):**
- PED-1/2020: `/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183537_755c8fe5.pdf`
- ASKI UP 2026 (`DATA UMUM`): `/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183540_e187b4d4.xlsx`
- Daftar Berkas 2025: `/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183565_3e960447.pdf`
- Daftar Isi Berkas 2025: `/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183606_00533533.pdf`

### 5.1 Tabel `master_jra`
| Kolom | Tipe & Constraint | Keterangan |
|---|---|---|
| `id_jra` | `INT AUTO_INCREMENT PK` | Identitas seri JRA |
| `kode_seri` | `VARCHAR(40) NOT NULL UNIQUE` | Mis. `FAS-PR-01`, `SUB-OPS-03` |
| `jenis_jra` | `ENUM('fasilitatif','substantif') NOT NULL` | Lampiran I / Lampiran II PED-1/2020 |
| `grup_primer` | `VARCHAR(20) NOT NULL` | `PR`, `KS`, ..., `BNP`, atau `KBJ` (Kebijakan Substantif) |
| `kode_klasifikasi` | `VARCHAR(50) NULL` | Mengacu ke `klasifikasi_arsip.kode` terdekat (NULL hanya jika belum ada padanan spesifik) |
| `urutan_pedoman` | `INT NOT NULL DEFAULT 0` | Menjaga urutan baca sesuai PED-1/2020 |
| `nama_seri` | `VARCHAR(255) NOT NULL` | Jenis/seri arsip tingkat 1 |
| `sub_seri` | `VARCHAR(255) NULL` | Rincian sub-seri bila ada (mis. *Cuti Besar*, *Cuti Tahunan*) |
| `kata_kunci_kategori` | `VARCHAR(100) NULL` | Petunjuk pencocokan dengan `documents.kategori` (mis. `'Surat Perintah'`) |
| `retensi_aktif_tahun` | `SMALLINT UNSIGNED NOT NULL DEFAULT 1` | `0` untuk *Selama berlaku* murni tanpa tambahan tahun setelah tutup |
| `retensi_aktif_pemicu` | `ENUM('sejak_diciptakan','setelah_ta_berakhir','setelah_tidak_berlaku','selama_berlaku','setelah_selesai_tindak_lanjut','setelah_diperbarui','setelah_sk_ditetapkan','setelah_berhenti_pensiun','setelah_sertifikat') NOT NULL DEFAULT 'sejak_diciptakan'` | Pemicu perhitungan masa aktif |
| `retensi_aktif_teks` | `VARCHAR(200) NOT NULL` | Teks resmi PED-1/2020 (mis. *"2 tahun setelah tahun anggaran berakhir"*) |
| `retensi_inaktif_tahun` | `SMALLINT UNSIGNED NOT NULL DEFAULT 1` | Lama masa inaktif (tahun) setelah masa aktif selesai |
| `retensi_inaktif_teks` | `VARCHAR(120) NOT NULL` | Teks resmi masa inaktif (mis. *"3 tahun"*) |
| `nasib_akhir` | `ENUM('musnah','permanen','dinilai_kembali','berkas_perseorangan') NOT NULL DEFAULT 'musnah'` | Ketentuan penyusutan akhir |
| `skkaad_default` | `ENUM('Biasa','Terbatas','Rahasia','Sangat Rahasia') NOT NULL DEFAULT 'Biasa'` | Rekomendasi awal klasifikasi keamanan |
| `keterangan_jra` | `TEXT NULL` | Catatan pengecualian resmi PED-1/2020 |
| `is_default_for_kode` | `TINYINT(1) NOT NULL DEFAULT 0` | Penanda aturan bawaan bila 1 kode punya > 1 seri |
| `is_active` | `TINYINT(1) NOT NULL DEFAULT 1` | Status aktif seri |
| `created_at` / `updated_at` | `TIMESTAMP` | Audit waktu |

Index: `KEY idx_jra_klas (kode_klasifikasi, is_default_for_kode)`, `KEY idx_jra_grup (jenis_jra, grup_primer, urutan_pedoman)`.

### 5.2 Tabel `arsip_pemindahan`
Dibuat sebelum `arsip_berkas` agar FK langsung terdefinisi bersih.
- `id_pemindahan` `INT AUTO_INCREMENT PK`
- `nomor_ba` `VARCHAR(120) NOT NULL`
- `tgl_pemindahan` `DATE NOT NULL`
- `tahun_pelaporan` `SMALLINT UNSIGNED NOT NULL`
- `pihak_pertama_pegawai_id` `INT NULL` (FK `pegawai.id_pegawai ON DELETE SET NULL`, default Kepala Subbagian Umum / Kepala Unit Pengolah)
- `pihak_pertama_nama` `VARCHAR(150) NOT NULL`, `pihak_pertama_nip` `VARCHAR(50) NULL`, `pihak_pertama_pangkat` `VARCHAR(100) NULL`, `pihak_pertama_jabatan` `VARCHAR(150) NOT NULL`
- `pihak_kedua_pegawai_id` `INT NULL` (FK `pegawai.id_pegawai ON DELETE SET NULL`, opsional bila penerima berasal dari Unit Kearsipan Pusat/Eselon I)
- `pihak_kedua_nama` `VARCHAR(150) NOT NULL`, `pihak_kedua_nip` `VARCHAR(50) NULL`, `pihak_kedua_pangkat` `VARCHAR(100) NULL`, `pihak_kedua_jabatan` `VARCHAR(150) NOT NULL`
- `mengetahui_pegawai_id` `INT NULL` (FK `pegawai.id_pegawai ON DELETE SET NULL`, default Kepala Kantor)
- `mengetahui_nama` `VARCHAR(150) NULL`, `mengetahui_nip` `VARCHAR(50) NULL`, `mengetahui_pangkat` `VARCHAR(100) NULL`, `mengetahui_jabatan` `VARCHAR(150) NULL`
- `lokasi_tujuan` `VARCHAR(150) NOT NULL DEFAULT 'Unit Kearsipan Kantor Pencarian dan Pertolongan Kelas A Kendari'`
- `keterangan` `TEXT NULL`
- `status` `ENUM('draft','disahkan') NOT NULL DEFAULT 'draft'`
- `created_by` `INT NULL`, `created_at` / `updated_at` `TIMESTAMP`

### 5.3 Tabel `arsip_berkas`
- `id_berkas` `INT AUTO_INCREMENT PK`
- `tahun_berkas` `SMALLINT UNSIGNED NOT NULL`
- `grup_primer` `VARCHAR(20) NOT NULL` (segmen pertama `kode_klasifikasi`, fallback `'LAIN'` bila kosong)
- `no_berkas` `INT UNSIGNED NOT NULL` (nomor urut `1..N` per `(tahun_berkas, grup_primer)`)
- `kode_klasifikasi` `VARCHAR(50) NOT NULL`
- `id_jra` `INT NULL` (FK `master_jra.id_jra ON DELETE SET NULL`)
- `judul_berkas` `VARCHAR(255) NOT NULL`
- `kurun_waktu_awal` `SMALLINT UNSIGNED NOT NULL`
- `kurun_waktu_akhir` `SMALLINT UNSIGNED NOT NULL`
- `skkaad` `ENUM('Biasa','Terbatas','Rahasia','Sangat Rahasia') NOT NULL DEFAULT 'Biasa'`
- `is_vital` `TINYINT(1) NOT NULL DEFAULT 0`
- `is_terjaga` `TINYINT(1) NOT NULL DEFAULT 0`
- `lokasi_simpan` `VARCHAR(150) NULL`
- `status_berkas` `ENUM('terbuka','tertutup') NOT NULL DEFAULT 'terbuka'`
- `tgl_mulai_berkas` `DATE NOT NULL`
- `tgl_tutup_berkas` `DATE NULL`
- `retensi_aktif_tahun` `SMALLINT UNSIGNED NOT NULL DEFAULT 1` (snapshot efektif)
- `retensi_inaktif_tahun` `SMALLINT UNSIGNED NOT NULL DEFAULT 1` (snapshot efektif)
- `retensi_aktif_pemicu` `VARCHAR(40) NOT NULL DEFAULT 'sejak_diciptakan'`
- `tgl_akhir_aktif` `DATE NULL` (`NULL` bila pemicu berbasis *event* dan berkas masih `terbuka`)
- `tgl_akhir_inaktif` `DATE NULL`
- `nasib_akhir` `ENUM('musnah','permanen','dinilai_kembali','berkas_perseorangan') NOT NULL DEFAULT 'musnah'`
- `status_penyusutan` `ENUM('aktif','inaktif','usul_pindah','dipindahkan','usul_musnah','musnah','permanen') NOT NULL DEFAULT 'aktif'`
- `id_pemindahan` `INT NULL` (FK `arsip_pemindahan.id_pemindahan ON DELETE SET NULL`)
- `catatan` `TEXT NULL`
- `created_by` `INT NULL`, `created_at` / `updated_at` `TIMESTAMP`

Constraints & Indexes:
- `UNIQUE KEY uq_berkas_tahun_grup_no (tahun_berkas, grup_primer, no_berkas)`
- `KEY idx_berkas_tahun_status (tahun_berkas, status_penyusutan)`
- `KEY idx_berkas_klas (kode_klasifikasi)`
- `KEY idx_berkas_akhir_aktif (status_penyusutan, tgl_akhir_aktif)`
- `KEY idx_berkas_vital (is_vital, status_penyusutan)`

### 5.4 Tabel `arsip_pemindahan_detail`
- `id_detail` `INT AUTO_INCREMENT PK`
- `id_pemindahan` `INT NOT NULL` (FK `arsip_pemindahan.id_pemindahan ON DELETE CASCADE`)
- `id_berkas` `INT NOT NULL` (FK `arsip_berkas.id_berkas ON DELETE CASCADE`)
- `no_urut_pindah` `INT UNSIGNED NOT NULL DEFAULT 1`
- `UNIQUE KEY uq_pemindahan_berkas (id_pemindahan, id_berkas)`

### 5.5 Perluasan Tabel `documents`
Kolom baru (ditambahkan hanya jika belum ada):
- `id_berkas` `INT NULL` (FK `arsip_berkas.id_berkas ON DELETE SET NULL`)
- `no_item_arsip` `INT UNSIGNED NOT NULL DEFAULT 1`
- `uraian_informasi` `TEXT NULL`
- `jumlah_lembar` `INT UNSIGNED NOT NULL DEFAULT 1`
- `media_arsip` `VARCHAR(40) NOT NULL DEFAULT 'Tekstual'`
- `skkaad` `ENUM('Biasa','Terbatas','Rahasia','Sangat Rahasia') NOT NULL DEFAULT 'Biasa'`
- `is_vital` `TINYINT(1) NOT NULL DEFAULT 0`
- `id_jra` `INT NULL` (FK `master_jra.id_jra ON DELETE SET NULL`)
- `tgl_retensi_inaktif` `DATE NULL`
- `nasib_akhir` `ENUM('musnah','permanen','dinilai_kembali','berkas_perseorangan') NULL`

Indexes: `KEY idx_doc_berkas_item (id_berkas, no_item_arsip)`, `KEY idx_doc_skkaad (skkaad)`, `KEY idx_doc_vital (is_vital)`.

**Kompatibilitas Mundur (*Backward Compatibility*):** Kolom `tgl_retensi`, `status_retensi`, dan `visibility` tetap dipertahankan dan disinkronkan otomatis (`tgl_retensi = tgl_akhir_aktif`, `status_retensi = 'aktif' | 'inaktif'`, serta `visibility = 'private'` otomatis apabila `skkaad` bernilai `Rahasia` atau `Sangat Rahasia` kecuali diubah eksplisit oleh administrator/admin).

### 5.6 Tabel `arsip_layanan`
- `id_layanan` `INT AUTO_INCREMENT PK`
- `id_berkas` `INT NULL` (FK `arsip_berkas.id_berkas ON DELETE SET NULL`)
- `id_doc` `INT NULL` (FK `documents.id_doc ON DELETE SET NULL`)
- `jenis_layanan` `ENUM('peminjaman_fisik','fotokopi_salinan','akses_digital') NOT NULL DEFAULT 'peminjaman_fisik'`
- `id_pegawai` `INT NULL` (FK `pegawai.id_pegawai ON DELETE SET NULL`)
- `id_user_akses` `INT NULL` (untuk log otomatis akses digital user login)
- `nama_peminjam` `VARCHAR(150) NOT NULL`
- `unit_peminjam` `VARCHAR(150) NULL`
- `keperluan` `VARCHAR(255) NOT NULL`
- `tgl_pinjam` `DATE NOT NULL`
- `tgl_jatuh_tempo` `DATE NULL`
- `tgl_kembali` `DATE NULL`
- `status_layanan` `ENUM('dipinjam','dikembalikan','selesai') NOT NULL DEFAULT 'dipinjam'`
- `catatan` `VARCHAR(255) NULL`
- `dicatat_oleh` `INT NULL`, `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

Indexes: `KEY idx_layanan_tgl_jenis (tgl_pinjam, jenis_layanan)`, `KEY idx_layanan_status (status_layanan)`, `KEY idx_layanan_dedup (jenis_layanan, id_user_akses, id_doc, tgl_pinjam)`.

### 5.7 Perluasan `app_settings` *(keputusan perancang: tanpa data pribadi di migrasi)*
- `arsip_pencipta` `VARCHAR(200) DEFAULT 'TU Kantor Pencarian dan Pertolongan Kelas A Kendari'`
- `arsip_substansi` `VARCHAR(120) DEFAULT 'Administrasi'`
- `arsip_ttd_menyetujui_pegawai_id` `INT NULL` *(diatur administrator di `Pengaturan & DIPA`; tanpa hardcode ID/nama pegawai di migrasi)*
- `arsip_ttd_petugas_pegawai_id` `INT NULL` *(diatur administrator di `Pengaturan & DIPA`)*
- `arsip_ttd_petugas_jabatan` `VARCHAR(120) DEFAULT 'Pengelola Arsip'`
- `arsip_ttd_mengetahui_pegawai_id` `INT NULL` *(diatur administrator di `Pengaturan & DIPA`; jika `NULL`, tampilan cetak melakukan fallback ke `nama_pimpinan` / `nip_pimpinan` di `app_settings`)*
- `aski_jumlah_arsiparis` `SMALLINT UNSIGNED NOT NULL DEFAULT 0`
- `aski_jumlah_pengelola` `SMALLINT UNSIGNED NOT NULL DEFAULT 0`
- `aski_narahubung_nama` `VARCHAR(150) NULL` *(diisi dari `Pengaturan & DIPA`)*
- `aski_narahubung_hp` `VARCHAR(40) NULL` *(diisi dari `Pengaturan & DIPA`)*
- `aski_arsip_vital_ket` `TEXT NULL` *(diisi dari `Pengaturan & DIPA`, misalnya daftar kategori arsip vital)*
- `aski_arsip_terjaga_ket` `TEXT NULL` *(default `'-'`)*
- `aski_naskah_khas_ket` `TEXT NULL` *(diisi dari `Pengaturan & DIPA`)*

### 5.8 Perluasan `keuangan_dokumen_acuan`
- Ubah ENUM `modul` menjadi `ENUM('master_sbu','master_mak','master_jra') NOT NULL`.
- Tambah konstanta `DokumenAcuanModel::MODUL_MASTER_JRA = 'master_jra'`.
- Perbarui RBAC per modul di `DokumenAcuanController`:
  - `master_jra` → `['administrator', 'admin']` (redirect ke `?page=master_kategori&tab=jra`).
  - `master_sbu` dan `master_mak` → `['administrator', 'keuangan']`.
- Perbarui `FileViewController` pada `scope='acuan_keuangan'` agar membaca kolom `modul` dari record lalu memverifikasi RBAC sesuai modulnya (`admin` hanya boleh membuka PDF `master_jra`, `keuangan` hanya boleh membuka PDF `master_sbu`/`master_mak`, `administrator` boleh semua).

### 5.9 Backfill Data Eksisting
Untuk setiap baris `documents` dengan `id_berkas IS NULL` (saat ini `id_doc=709`):
- Migrasi `016` membuatkan 1 record `arsip_berkas` (`tahun_berkas` dari `YEAR(tgl_surat)`, `grup_primer` dari prefix `kode_klasifikasi`, `no_berkas` urut `1..N`), mengisi `uraian_informasi` dengan format baku, menghitung `jumlah_lembar` jika file PDF fisik ditemukan di `uploads/doc_asli/` (fallback `1`), mengatur `media_arsip='Tekstual'`, `skkaad='Biasa'`, serta menghubungkan `documents.id_berkas`.
- Akhir migrasi `017` mencocokkan `id_jra` default berdasarkan `(kode_klasifikasi, kategori)` untuk berkas & dokumen hasil *backfill*, lalu menghitung ulang `tgl_akhir_aktif`, `tgl_akhir_inaktif`, `nasib_akhir`, dan menyinkronkan `documents.tgl_retensi`.

---

## 6. Aturan Bisnis & Mesin Perhitungan (*Business Rules*)

### 6.1 Urutan Resmi 18 Grup Primer (`ArsipBerkasModel::OFFICIAL_GROUP_ORDER`)
1. `PR` — `PERENCANAAN`
2. `KS` — `KERJASAMA`
3. `KU` — `KEUANGAN`
4. `PL` — `PERLENGKAPAN`
5. `ADM` — `ADMINISTRASI`
6. `HM` — `HUMAS`
7. `HK` — `HUKUM`
8. `KP` — `KEPEGAWAIAN`
9. `DL` — `PENDIDIKAN DAN PELATIHAN`
10. `OT` — `ORGANISASI DAN TATA LAKSANA`
11. `PS` — `PENGAWASAN`
12. `DI` — `DATA DAN INFORMASI`
13. `OPS` — `OPERASI`
14. `KSG` — `KESIAPSIAGAAN`
15. `KOM` — `SISTEM KOMUNIKASI`
16. `SP` — `SARANA DAN PRASARANA`
17. `BNG` — `BINA TENAGA`
18. `BNP` — `BINA POTENSI`

Grup kustom di luar 18 kode di atas ditempatkan sesudah `BNP` dalam urutan alfabetis.

### 6.2 Mesin Retensi 3-Tahap (`services/JraRetentionService.php`)
- **Rekomendasi JRA** berdasarkan `(kode_klasifikasi, kategori)`:
  1. Cari kecocokan persis `master_jra.kode_klasifikasi = :kode` (aktif). Prioritaskan baris yang `kata_kunci_kategori`-nya cocok dengan `kategori` (mis. `'Surat Perintah'`), lalu `is_default_for_kode = 1`, lalu `urutan_pedoman ASC`.
  2. Jika tidak ada kecocokan persis, lakukan *fallback* ke prefiks induk (`PR.01.02` → `PR.01` → `PR`).
  3. Bila sebuah kode memiliki > 1 seri JRA (mis. `KP.05` Cuti memiliki 3 seri: Cuti Tahunan/Sakit/Bersalin/Alasan Penting, Cuti Besar, CLTN), UI menampilkan dropdown pilihan seri JRA yang ter-preselect ke aturan *default* agar operator cukup 1 klik bila ingin mengganti.
- **Rumus Hitung Tanggal:**
  - Titik acuan `tgl_dasar` untuk pemicu non-*event* *(keputusan perancang, sesuai kaidah pemberkasan ANRI)*: menggunakan tanggal surat **terbaru** di dalam berkas (`MAX(tgl_surat)`, fallback `tgl_mulai_berkas`) dan dihitung ulang setiap kali item ditambah, dihapus, atau dipindah.
  - `sejak_diciptakan`, `setelah_sk_ditetapkan`, `setelah_sertifikat`: `tgl_akhir_aktif = tgl_dasar + retensi_aktif_tahun tahun`.
  - `setelah_ta_berakhir`: `tgl_akhir_aktif = (tahun(tgl_dasar) + retensi_aktif_tahun) . '-12-31'`.
  - Pemicu berbasis *event* (`selama_berlaku`, `setelah_tidak_berlaku`, `setelah_selesai_tindak_lanjut`, `setelah_diperbarui`, `setelah_berhenti_pensiun`):
    - Saat `status_berkas = 'terbuka'`: `tgl_akhir_aktif = NULL`, `tgl_akhir_inaktif = NULL` (UI menampilkan lencana *"Selama berlaku / Menunggu tutup berkas"*).
    - Saat operator mengklik **Tutup Berkas** dengan tanggal tutup (`tgl_tutup_berkas`, default hari ini WITA): sistem menghitung `tgl_akhir_aktif = tgl_tutup_berkas + retensi_aktif_tahun tahun` (untuk `selama_berlaku` dengan `retensi_aktif_tahun = 0`, `tgl_akhir_aktif = tgl_tutup_berkas`).
  - `tgl_akhir_inaktif`: bila `tgl_akhir_aktif !== NULL`, maka `tgl_akhir_inaktif = tgl_akhir_aktif + retensi_inaktif_tahun tahun`.
  - Operator tetap dapat melakukan penyesuaian manual tanggal atau nasib akhir dengan catatan alasan.
- **Pembedaan `"Menunggu tutup berkas"` vs `"Permanen"` & Propagasi Manual *(keputusan perancang)*:**
  - Seluruh tampilan dokumen eksisting (`surat_arsip`, `arsip_aktif`, `edit_dokumen`, `laporan`) membaca status berkas induk (`status_berkas`, `nasib_akhir`, `tgl_akhir_aktif`) agar tidak salah melabeli `tgl_retensi = NULL` pada berkas terbuka sebagai *"Permanen"*.
    - Tampilkan lencana kuning **`Menunggu tutup berkas`** bila `tgl_akhir_aktif IS NULL` dan `status_berkas = 'terbuka'`.
    - Tampilkan lencana nila **`Permanen`** hanya bila `nasib_akhir = 'permanen'` (atau dokumen lepas warisan lama tanpa berkas dengan `tgl_retensi IS NULL`).
  - Aksi manual `arsip_extend_retention` pada dokumen yang sudah diberkaskan otomatis merambat (*propagate*) ke `arsip_berkas` induk lalu menyinkronkan seluruh item saudaranya agar tidak terjadi selisih data.
- **Sinkronisasi Otomatis (`RetentionService::syncExpired()`):**
  - Berkas berstatus `aktif` dengan `tgl_akhir_aktif IS NOT NULL AND tgl_akhir_aktif < todayWita()` otomatis berpindah ke `status_penyusutan = 'inaktif'`, lalu seluruh `documents` di dalamnya disinkronkan (`status_retensi = 'inaktif'`, `tgl_retensi = tgl_akhir_aktif`, `tgl_retensi_inaktif = tgl_akhir_inaktif`, `nasib_akhir = berkas.nasib_akhir`).
  - Dokumen lepas (`id_berkas IS NULL`) tetap memakai logika `tgl_retensi < todayWita()` agar kompatibel mundur.
  - Di halaman **Arsip Inaktif**, berkas yang melewati `tgl_akhir_inaktif` menampilkan lencana tindakan akhir sesuai `nasib_akhir`: *Siap Usul Musnah*, *Siap Serah Permanen*, *Perlu Penilaian Kembali*, atau *Masuk Berkas Perseorangan*.

### 6.3 Auto-Format Uraian Informasi Arsip & Penghitung Lembar PDF (`services/PdfPageCounter.php`)
- Pola kalimat baku identik dengan `DAFTAR_ISI_BERKAS_TAHUN_2025.pdf`:
  - `Surat Masuk`: `"Surat Masuk dari {asal_surat} kepada {tujuan_surat ?: 'Kepala ' . nama_unit_kerja} Nomor: {nomor_surat} Tanggal {tgl_surat_indo} hal {judul}"`
  - `Surat Perintah`: `"Surat Perintah {asal_surat ?: 'Kepala ' . nama_unit_kerja} kepada {tujuan_surat ?: '-'} Nomor: {nomor_surat} Tanggal {tgl_surat_indo} hal {judul}"`
  - Jenis lain (`Surat Keluar`, `SK`, `Nota Dinas`, `Undangan`, `Surat Edaran`, `Pengumuman`, `Surat Pernyataan`, dll.): `"{kategori} dari {asal_surat ?: 'Kepala ' . nama_unit_kerja} kepada {tujuan_surat ?: '-'} Nomor: {nomor_surat} Tanggal {tgl_surat_indo} hal {judul}"`
- Nilai ditampilkan langsung secara *live* pada form Input/Edit Arsip, disimpan di `documents.uraian_informasi`, dan tetap dapat disunting manual kapan saja.
- `PdfPageCounter::countPages(string $absPath): int` memakai `\setasign\Fpdi\Fpdi::setSourceFile($absPath)` dalam `try/catch`, dengan *fallback* regex `/\/Type\s*\/Page[^s]/` dan *fallback* aman `1` bila gagal. Saat unggah/perbarui di `ArsipController`, nilai kosong/`0` memicu pengisian otomatis dari PDF, sedangkan nilai manual `> 0` selalu dihormati.

### 6.4 Penomoran Berkas, Kurun Waktu, Eskalasi SKKAAD, & Siklus Hidup *(keputusan perancang)*
- **Mode 1 (`Input Arsip` internal):** `kode_klasifikasi` tetap terkunci mengikuti `penomoran_surat` sebagai sumber kebenaran; mesin JRA otomatis memberi rekomendasi dari kode tersebut.
- Setiap penambahan, penghapusan, atau pemindahan item dalam sebuah Berkas otomatis menghitung ulang:
  - `kurun_waktu_awal` = `MIN(YEAR(tgl_surat))` item (fallback `tahun_berkas`), `kurun_waktu_akhir` = `MAX(YEAR(tgl_surat))` item (ditampilkan `2025` bila sama, atau `2024–2025` bila berbeda).
  - `arsip_berkas.skkaad` dihitung ulang ke tingkat tertinggi item yang **masih tersisa** di dalamnya (`Biasa` < `Terbatas` < `Rahasia` < `Sangat Rahasia`), sehingga dapat turun kembali bila item `Rahasia` dipindahkan keluar.
  - `arsip_berkas.is_vital` bernilai `1` jika salah satu item ditandai vital (tanda vital manual di level berkas tidak dihapus diam-diam oleh perhitungan ulang item).
  - `no_item_arsip` otomatis urut `1, 2, 3, ...` menurut `tgl_surat ASC, id_doc ASC` (kecuali diubah manual oleh operator di `Kelola Berkas`).
  - Item yang dipindahkan ke berkas lain mewarisi `id_jra`, `tgl_retensi`, `tgl_retensi_inaktif`, dan `nasib_akhir` berkas tujuan; item yang dilepas (`id_berkas = NULL`) menyimpan nilai terakhirnya sebagai *snapshot*.
- **Perubahan grup primer berkas:** Jika `berkas_update` mengubah `kode_klasifikasi` ke grup primer berbeda (mis. `PR` → `KU`), sistem mengalokasikan ulang `no_berkas` berikutnya pada `(tahun_berkas, grup_primer_baru)` di dalam transaksi DB.
- **Penghapusan berkas (`berkas_delete`):** Ditolak bila masih terdapat item di dalam berkas tersebut (operator harus memindahkan atau melepas item terlebih dahulu agar tidak memutus tautan arsip tanpa sengaja).
- **Siklus hidup `arsip_inaktif` & `arsip_pemindahan`:**
  - Halaman **Arsip Inaktif** beralih ke tabel utama berbasis **`arsip_berkas`** (`status_penyusutan IN ('inaktif','usul_pindah','dipindahkan','usul_musnah','permanen')`) dengan tab/bagian sekunder untuk dokumen lepas lama (`id_berkas IS NULL`).
  - Hanya berkas berstatus `inaktif` atau `usul_pindah` yang dapat dimasukkan ke dalam Berita Acara Pemindahan.
  - Satu berkas hanya dapat terikat pada satu BA Pemindahan aktif (`arsip_berkas.id_pemindahan` sebagai tautan aktif tunggal; `arsip_pemindahan_detail` menyimpan rincian urut item dalam BA tersebut).
  - BA Pemindahan berstatus `draft` dapat diedit/dihapus (penghapusan mengembalikan status berkas ke `inaktif` dan melepas `id_pemindahan`). BA berstatus `disahkan` terkunci dari sunting/hapus/lepas item dan menetapkan status berkas menjadi `dipindahkan`.
- Aksi **Rapikan Ulang Nomor Berkas** per `(tahun_berkas, grup_primer)` tersedia di `Kelola Berkas`, dijalankan di dalam transaksi DB (`SELECT ... FOR UPDATE` dengan pembaruan 2-tahap lewat offset sementara agar bebas bentrok `UNIQUE KEY`).

### 6.5 Pencatatan Layanan & Akses Arsip (ASKI UP 1.2)
- **Manual:** Pencatatan peminjaman berkas/dokumen fisik dan permintaan fotokopi/salinan (peminjam dapat dipilih dari modal Pegawai via endpoint minimal `pegawai_search_arsip` atau diketik manual untuk pihak eksternal).
- **Otomatis (aktif default):** Saat user login membuka pratinjau atau mengunduh dokumen melalui `FileViewController` (`scope='doc'`), sistem mencatat 1 baris `jenis_layanan='akses_digital'` terdeduplikasi per `(id_user_akses, id_doc, tanggal_hari_ini)`. Akses QR publik anonim dan unduhan `arsip_bulk_zip` **tidak dicatat** *(keputusan perancang: mencegah penggelembungan metrik)*.
- **Cakupan butir 9 ASKI** *(keputusan perancang)*: jendela waktu adalah **365 hari bergulir hingga hari ini** bila tahun terpilih = tahun berjalan, atau **tahun kalender penuh** (`1 Jan – 31 Des {tahun}`) bila meninjau tahun lampau. Deduplikasi pengguna unik menggunakan kunci `(pegawai:{id_pegawai})`, `(user:{id_user_akses})`, atau `(ext:{nama_peminjam_huruf_kecil})` dengan rincian transparan **Layanan Fisik/Salinan** dan **Akses Digital**.

### 6.6 Kebijakan Keamanan SKKAAD & Pemusnahan Arsip *(Disetujui Pengguna)*
1. **Akses Dokumen `Rahasia` / `Sangat Rahasia`:**
   - `FileViewController::authorizeDocument()` & `serve()` menolak pratinjau maupun unduhan PDF publik melalui hash QR (`HTTP 403`) apabila `documents.skkaad IN ('Rahasia', 'Sangat Rahasia')`.
   - `TtdQrController::validasi()` dan `views/auth/validasi_qr.php` tetap menampilkan status keaslian dokumen (valid/penandatangan serta nomor dan tanggal terbatas), namun **menyembunyikan tautan pratinjau & unduhan PDF** disertai keterangan bahwa dokumen bersifat rahasia.
   - `DocumentModel::listForSppdSelect()` dan validasi `id_doc` pada `SppdModel` menyembunyikan dan menolak (`HTTP 403`) penautan `Surat Perintah` berlabel `Rahasia` atau `Sangat Rahasia` oleh role `keuangan`.
2. **Pemusnahan Arsip (`Musnah`) & Penguncian Masa Inaktif:**
   - Aksi `Musnah` pada `arsip_berkas` dikunci hingga `tgl_akhir_inaktif IS NOT NULL AND tgl_akhir_inaktif < todayWita()` **dan** `nasib_akhir = 'musnah'`.
   - Saat operator memproses `Musnah`, sistem mengubah `status_penyusutan = 'musnah'` (metadata dan jejak audit tetap tersimpan) **tanpa langsung menghapus berkas PDF fisik** dari `uploads/doc_asli/` maupun `uploads/doc_signed/`.
   - Penghapusan permanen berkas PDF fisik untuk berkas berstatus `musnah` disediakan sebagai aksi terpisah khusus role **`administrator`** (`berkas_purge_files`) dengan konfirmasi ganda SweetAlert2.

---

## 7. Arsitektur Antarmuka, Rute, & Kontroler

### 7.1 RBAC & Navigasi Sidebar (`views/components/sidebar.php`)
Seluruh rute arsip, JRA, layanan, pemindahan, dan ASKI terbatas pada role `['administrator', 'admin']` (role `kepegawaian` dan `keuangan` mendapat HTTP `403`).

- Kategori **Arsip & Persuratan**:
  - `Penomoran Surat` (`penomoran_surat`)
  - `Input Arsip` (`input_arsip`)
  - `Kelola Berkas` (`arsip_berkas` — baru)
  - `Semua Arsip` (`surat_arsip`)
  - `Arsip Aktif` (`arsip_aktif`)
  - `Arsip Inaktif` (`arsip_inaktif`)
  - `Layanan Arsip` (`arsip_layanan` — baru)
  - `Pemindahan Inaktif` (`arsip_pemindahan` — baru)
  - `Tanda Tangan QR` (`tanda_tangan`)
  - `Alat PDF` (`tools_pdf`)
- Kategori **Laporan**: `Laporan Arsip` (`laporan_arsip`, diperluas menjadi 4 tab: `Daftar Berkas`, `Daftar Isi Berkas`, `Rekap ASKI UP`, dan `Laporan Periode & Matriks`).
- Kategori **Master Data**: `Kategori & JRA` (`master_kategori`, diperluas menjadi 3 tab: `Jenis Naskah`, `Klasifikasi Arsip`, dan `Jadwal Retensi (JRA)` disertai panel Acuan PDF PED-1/2020).
- Pemetaan route anak pada sidebar:
  - `arsip_berkas_detail` → `arsip_berkas`
  - `arsip_pemindahan_detail` → `arsip_pemindahan`
  - `doc_canvas` dengan `doc_type=arsip_ba_pemindahan` → `arsip_pemindahan`

### 7.2 Daftar Rute Baru & Diperbarui (`config/routes.php`)
- **Page (`GET`, roles `['administrator', 'admin']`):**
  - `arsip_berkas` → `ArsipBerkasController::index`
  - `arsip_berkas_detail` → `ArsipBerkasController::detail`
  - `arsip_layanan` → `ArsipLayananController::index`
  - `arsip_pemindahan` → `ArsipPemindahanController::index`
  - `arsip_pemindahan_detail` → `ArsipPemindahanController::detail`
  - `cetak_daftar_berkas` → `LaporanArsipController::cetakDaftarBerkas`
  - `cetak_daftar_isi_berkas` → `LaporanArsipController::cetakDaftarIsiBerkas`
  - `cetak_rekap_aski` → `LaporanArsipController::cetakRekapAski`
  - `cetak_lampiran_pemindahan` → `ArsipPemindahanController::cetakLampiran`
  - Perbarui `doc_canvas`: tambahkan `'admin'` pada `roles` route; otorisasi ketat per `doc_type` tetap ditegakkan di `DocumentCanvasService::authorizeDoc()` (`admin` hanya berwenang membuka `arsip_ba_pemindahan`).
- **Action (`POST` + CSRF wajib, kecuali ekspor `GET` dengan login + RBAC):**
  - `MasterJraController`: `jra_store`, `jra_update`, `jra_delete`.
  - `ArsipBerkasController`: `berkas_store`, `berkas_update`, `berkas_delete`, `berkas_tutup`, `berkas_buka`, `berkas_assign_doc`, `berkas_remove_doc`, `berkas_reorder_items`, `berkas_renumber`, `berkas_set_penyusutan`.
  - `ArsipLayananController`: `layanan_store`, `layanan_kembalikan`, `layanan_delete`.
  - `ArsipPemindahanController`: `pemindahan_store`, `pemindahan_update`, `pemindahan_sahkan`, `pemindahan_delete`.
  - Ekspor Excel (`GET`): `export_daftar_berkas_xlsx`, `export_daftar_isi_berkas_xlsx`, `export_rekap_aski_xlsx` (`LaporanArsipController`), `export_pemindahan_xlsx` (`ArsipPemindahanController`).
  - Perbarui `acuan_upload`, `acuan_delete`, `canvas_export_docx`, `canvas_save`, `canvas_reset`: tambahkan `'admin'` pada `roles` route dengan validasi modul/`doc_type` ketat di controller dan service.
- **API JSON (`GET`, roles `['administrator', 'admin']`):**
  - `jra_recommend` → `MasterJraController::recommendApi` (parameter: `kode_klasifikasi`, `kategori`, `tgl_surat`; respons: daftar seri JRA yang cocok, aturan default, teks retensi, estimasi tanggal aktif/inaktif, dan SKKAAD default).
  - `berkas_search` → `ArsipBerkasController::searchApi` (pencarian, filter tahun/grup/kode/status, pagination JSON untuk modal pilih Berkas).
  - `klasifikasi_search` → `MasterKategoriController::searchKlasifikasiApi` (pencarian kode/nama, filter 18 grup primer, pagination JSON untuk modal pilih Kode Klasifikasi).
  - `pegawai_search_arsip` → `ArsipLayananController::searchPegawaiApi` *(keputusan perancang: endpoint khusus `['administrator', 'admin']` dengan field minimal `id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, unit_kerja` tanpa mengekspos `no_rekening`, `nama_bank`, `tanggal_lahir`, maupun `no_hp` — `PegawaiController` tetap tertutup untuk role `admin`)*.

### 7.3 Alur Form `Input Arsip` & `Edit Dokumen`
- Dropdown `<select>` 179 kode klasifikasi diganti tombol/input **Modal Pencarian Kode Klasifikasi** (pencarian + filter 18 grup primer + pagination).
- Setelah Kode Klasifikasi dan Jenis Naskah dipilih, muncul kartu ringkas **Rekomendasi JRA PED-1/2020** (seri aktif, masa aktif, masa inaktif, nasib akhir, SKKAAD default). Jika kode memiliki > 1 seri JRA, dropdown pilihan seri ditampilkan; jika hanya 1 seri, langsung terpilih otomatis.
- Blok **Pemberkasan** (2 pilihan radio):
  - `(•) Buat Berkas Baru` *(default)* — judul berkas otomatis mengikuti field Perihal/Judul (tetap dapat disunting terpisah) dan memesan `No. Berkas` berikutnya untuk grup primer & tahun surat.
  - `( ) Gabung ke Berkas yang Ada` — tombol **Pilih Berkas** membuka modal pencarian JS (`api=berkas_search`, otomatis terfilter pada tahun & kode klasifikasi yang sama, dengan opsi melepas filter).
- Blok **Atribut Kearsipan**:
  - `SKKAAD` (`Biasa`, `Terbatas`, `Rahasia`, `Sangat Rahasia`, otomatis mengikuti JRA).
  - `Media Arsip` (`Tekstual` default, `Elektronik`, `Foto`, `Kartografi`, `Audio/Visual`).
  - `Jumlah Lembar` (input angka opsional; kosong/`0` berarti dihitung otomatis dari jumlah halaman PDF).
  - Centang `Tandai sebagai Arsip Vital`.
  - Field `Uraian Informasi Arsip` (terisi otomatis secara *live* sesuai format kalimat baku 2025 dan tetap dapat disunting).

---

## 8. Spesifikasi Keluaran Dokumen Resmi

### 8.1 Daftar Berkas Tahunan
- **Implementasi:** `views/arsip/cetak_daftar_berkas.php` (Cetak/PDF Lanskap A4) dan `ArsipExcelExportService::buildDaftarBerkas()` (`.xlsx`).
- **Tata Letak:** `@page { size: A4 landscape; margin: 10mm; }`, `thead { display: table-header-group; }`, `tr { break-inside: avoid; }`. **Tanpa KOP Surat Basarnas** di bagian atas *(terkonfirmasi dari halaman 1 PDF `DAFTAR_BERKAS_TAHUN_2025.pdf` dan `DAFTAR_ISI_BERKAS_TAHUN_2025.pdf`)* — langsung judul tengah cetak tebal, diikuti blok metadata 4 baris di kiri atas, lalu tabel berbingkai putih polos (tanpa *fill* warna pada baris grup maupun baris data).
- **Aturan Filter Laporan Tahunan *(keputusan perancang)*:**
  - Disaring berdasarkan `arsip_berkas.tahun_berkas = {TAHUN}` agar selaras dengan nomor urut `no_berkas` tahunan. Dokumen lepas (`id_berkas IS NULL`) tidak masuk ke tabel resmi, tetapi UI menampilkan peringatan dengan tautan ke tab *Belum Diberkaskan* bila masih ada dokumen lepas pada tahun tersebut.
  - Sub-filter status: **`Aktif`** (`status_penyusutan = 'aktif'`), **`Inaktif`** (`status_penyusutan IN ('inaktif','usul_pindah','dipindahkan','usul_musnah','permanen')`), **`Semua`** (seluruh berkas kecuali `musnah`, ditambah centang opsional *Sertakan berkas berstatus Musnah*).
- **Blok Metadata Kiri Atas (4 baris):**
  - `Pencipta Arsip (K/L)` : `app_settings.arsip_pencipta`
  - `Unit Kerja/Unit Pengolah` : `app_settings.nama_unit_kerja`
  - `Substansi` : `app_settings.arsip_substansi`
  - `Alamat Pencipta Arsip` : `app_settings.kop_alamat_baris_1` / `app_settings.alamat_instansi`
- **Judul Tengah Bold:** `DAFTAR BERKAS TAHUN {TAHUN}` (dengan sub-filter status opsional: *Aktif* / *Semua* / *Inaktif*).
- **8 Kolom:**
  1. `NO` — nomor urut global `1..N`
  2. `No. Berkas` — nomor berkas per grup primer
  3. `KODE KLASIFIKASI` (kolom kode, mis. `PR.01.02`; header `colspan=2`)
  4. *(bagian dari `KODE KLASIFIKASI`)* — nama klasifikasi (mis. *Rencana dan Program Jangka Menengah*)
  5. `URAIAN INFORMASI BERKAS` — `arsip_berkas.judul_berkas`
  6. `KURUN WAKTU` — `2025` atau `2024–2025`
  7. `JUMLAH (Berkas)` — `1`
  8. `KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP` — `Biasa` / `Terbatas` / `Rahasia` / `Sangat Rahasia`
- **Pemisah Grup Primer:** Baris pemisah cetak tebal putih polos `PR | PERENCANAAN`, dst. (konsisten dengan PDF 2025 dan preferensi tanpa *fill* warna pada tabel dokumen), mengikuti urutan 18 grup PED-1/2020. Hanya grup yang memiliki berkas pada tahun & filter terpilih yang ditampilkan.
- **Blok 3 Penandatangan (bagian akhir, `break-inside: avoid`):**
  - Baris atas kiri: `Menyetujui,` / `Kepala Subbagian Umum` / ruang TTD / Nama / Pangkat (Golongan).
  - Baris atas kanan: `Nama Petugas Arsip,` / `Pengelola Arsip` / ruang TTD / Nama / Pangkat (Golongan).
  - Baris bawah tengah: `Mengetahui,` / `Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari` / ruang TTD / Nama / Pangkat (Golongan).
  - Terisi otomatis dari default `app_settings` dan dapat diganti sementara dari filter Laporan Arsip sebelum cetak/ekspor.

### 8.2 Daftar Isi Berkas Tahunan
- **Implementasi:** `views/arsip/cetak_daftar_isi_berkas.php` dan `ArsipExcelExportService::buildDaftarIsiBerkas()`.
- **Header, Pengelompokan 18 Grup, & 3 Blok TTD:** Identik dengan Daftar Berkas Tahunan.
- **Judul Tengah Bold:** `DAFTAR ISI BERKAS TAHUN {TAHUN}`.
- **12 Kolom (parent–child *rowspan* per berkas):**
  1. `NO` (*rowspan* seluruh item berkas)
  2. `NO BERKAS` (*rowspan*)
  3. `JUDUL BERKAS` (*rowspan*)
  4. `KODE KLASIFIKASI` — kode (*rowspan*, header `colspan=2`)
  5. *(bagian dari `KODE KLASIFIKASI`)* — nama klasifikasi (*rowspan*)
  6. `NO ITEM ARSIP` (`1, 2, ...` per berkas)
  7. `TANGGAL` (format Indonesia: `14 Januari 2025`)
  8. `URAIAN INFORMASI ARSIP` (`documents.uraian_informasi`)
  9. `TAHUN` (`YEAR(tgl_surat)`)
  10. `JUMLAH ARSIP (Lembar)` (`documents.jumlah_lembar`)
  11. `KETERANGAN` (`documents.media_arsip`, default `Tekstual`)
  12. `KET. KLASIFIKASI KEAMANAN DAN AKSES ARSIP` (`documents.skkaad`)
- Pada ekspor Excel `.xlsx`, kolom `(1)..(5)` memakai `mergeCells` vertikal otomatis untuk berkas dengan > 1 item.

### 8.3 Generator Excel Native (`services/SimpleXlsxBuilder.php`)
- Membangun berkas OOXML `.xlsx` valid memakai `ZipArchive` bawaan PHP (`[Content_Types].xml`, `_rels/.rels`, `xl/workbook.xml`, `xl/_rels/workbook.xml.rels`, `xl/styles.xml`, `xl/sharedStrings.xml`, `xl/worksheets/sheet*.xml`).
- Fitur yang didukung: multi-sheet, `mergeCells` horizontal & vertikal, gaya header/grup/data/center/wrap/border, lebar kolom kustom, pengulangan baris header cetak (`printTitles`), dan orientasi cetak lanskap A4 (`fitToWidth=1`, `fitToHeight=0`).

### 8.4 Berita Acara Pemindahan Arsip Inaktif (Word-Canvas SMEAC + `.docx`)
- Terdaftar sebagai `doc_type = 'arsip_ba_pemindahan'` pada `DocumentCanvasService` dan `WordExportService`.
- Komponen baru:
  - `services/ArsipBaCanvasBuilder.php` (layout A4 Portrait dengan KOP Surat resmi murni, nomor BA, redaksi resmi pemindahan sesuai PP 28/2012 & Perka ANRI, identitas Pihak Pertama & Pihak Kedua, ringkasan jumlah berkas & kurun waktu yang dipindahkan, serta tanda tangan rata kiri mengikuti konvensi `sarsip`).
  - `services/ArsipBaWordBuilder.php` (ekspor `.docx` konsisten dengan pratinjau Word-Canvas).
- Halaman detail pemindahan menyediakan tautan langsung ke **Lampiran Daftar Berkas / Isi Berkas Inaktif yang Dipindahkan** (cetak PDF & ekspor `.xlsx`).

### 8.5 Rekap Data Umum & Kesiapan ASKI Unit Pengolah (`services/AskiReportService.php`)
Menghasilkan 15 butir resmi sheet `DATA UMUM` ASKI UP *(keputusan perancang: butir 7, 8, dan 10 bersifat **kumulatif atas seluruh berkas berstatus `aktif`** lintas tahun, selaras dengan lembar `DATA UMUM` 2026 yang mencatat arsip aktif tertua `2023`; butir 9 memakai aturan jendela waktu di Bagian 6.5)*:
1–4. Nama Instansi, Unit Pengolah, Alamat, dan Penanggung Jawab (dari `app_settings`).  
5–6. Jumlah Arsiparis dan Jumlah Pengelola Arsip (dari `app_settings`).  
7. **Volume Arsip Aktif** (jumlah `arsip_berkas` berstatus `aktif`, satuan `Berkas`).  
8. **Jumlah Arsip Aktif yang Telah Terdaftar** (jumlah `arsip_berkas` aktif yang memiliki `kode_klasifikasi` valid & minimal 1 item terdaftar, satuan `Berkas`).  
9. **Jumlah Pengguna Arsip dalam 1 Tahun Terakhir** (dari `arsip_layanan`, menampilkan pengguna unik serta rincian Layanan Fisik/Salinan & Akses Digital).  
10. **Tahun Arsip Aktif Tertua yang Masih Disimpan** (`MIN(kurun_waktu_awal)` pada berkas aktif).  
11–12. Nama Narahubung dan Nomor HP (dari `app_settings`).  
13. **Arsip Vital** (gabungan ringkasan berkas `is_vital=1` + catatan manual `aski_arsip_vital_ket`).  
14. **Arsip Terjaga** (gabungan ringkasan berkas `is_terjaga=1` + catatan manual `aski_arsip_terjaga_ket`).  
15. **Naskah Dinas Khas** (dari `aski_naskah_khas_ket`).

**Panel Kesiapan Audit ASKI UP** (indikator status merah/kuning/hijau):
- Rasio surat yang sudah diberkaskan vs belum diberkaskan.
- Rasio berkas dengan klasifikasi sekunder/tersier & kelengkapan SKKAAD.
- Daftar **Berkas Aktif yang Melewati Batas Retensi Aktif JRA** (peringatan ASKI 1.3.A.4 / 1.3.B.4 dengan aksi langsung ke Arsip Inaktif / Pemindahan).
- Daftar **Berkas Terbuka** dengan pemicu JRA berbasis *event* agar mudah ditutup saat kegiatan selesai.
- Ekspor **Cetak Ringkasan ASKI** dan **Excel `.xlsx`** 3 sheet (`DATA UMUM`, `INDIKATOR KESIAPAN`, `DAFTAR ARSIP VITAL`).

---

## 9. Keputusan yang Diserahkan ke Implementer (*What's Left to the Builder*)

- Detail penataan utilitas CSS Tailwind, pilihan ikon SVG inline pada halaman baru, pemecahan modul JS di `assets/js/` (mis. `arsip_pemberkasan.js`), dan struktur method internal model/service selama kontrak skema, rute, RBAC, dan format dokumen tetap terpenuhi.

---

## 10. Strategi Pengujian & Verifikasi

1. **Test suite PHP baru (`tests/test_jra_pemberkasan_aski.php`):**
   - Integritas *seed* `master_jra` (seluruh 12 bidang Fasilitatif + 7 bidang Substantif terisi, `kode_seri` unik, enum valid).
   - Mesin retensi 3-tahap: `sejak_diciptakan`, `setelah_ta_berakhir`, `selama_berlaku`, `setelah_tidak_berlaku` sebelum & sesudah tutup berkas, transisi otomatis `syncExpired()`, serta nasib akhir.
   - Pemberkasan CRUD, urutan resmi 18 grup primer, auto-numbering `no_berkas`, renumbering bebas bentrok `UNIQUE KEY`, eskalasi SKKAAD & `is_vital`, auto-format uraian informasi, dan `PdfPageCounter` pada berkas PDF nyata.
   - Pencatatan layanan arsip, deduplikasi akses digital, dan akurasi perhitungan 15 butir `AskiReportService`.
   - Paket pemindahan inaktif, `DocumentCanvasService::resolve('arsip_ba_pemindahan', ...)`, serta `WordExportService::exportDocx()` menghasilkan arsip `.docx` valid.
   - Validasi `.xlsx` dari `SimpleXlsxBuilder` (buka ulang sebagai `ZipArchive`, cek XML *well-formed*, `mergeCells`, header/data Daftar Berkas & Daftar Isi Berkas).
   - Uji RBAC & CSRF: role `admin` berwenang pada `arsip_ba_pemindahan` & `master_jra`, namun HTTP `403` pada `cuti`/`sppd_*`/`master_sbu`/`master_mak`; role `keuangan` & `kepegawaian` HTTP `403` pada seluruh rute arsip/JRA/ASKI.
2. **Regresi:** Seluruh 14 test suite eksisting tetap 100% PASS.
3. **Verifikasi Browser Langsung (Chrome):** Alur lengkap `Input Arsip` → `Kelola Berkas` → `Cetak Daftar Berkas & Daftar Isi Berkas` → `Rekap ASKI` → `Layanan Arsip` → `Pemindahan Inaktif` & editor `Word-Canvas BA Pemindahan`.
