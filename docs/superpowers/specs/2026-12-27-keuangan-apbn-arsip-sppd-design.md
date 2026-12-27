# Desain Upgrade Modul Keuangan SARSIP (SiKeu APBN + Mekanisme Pembayaran + Arsip SPPD Selesai)

**Tanggal:** 2026-12-27  
**Status:** Disetujui Pengguna (Opsi A + Pendekatan 1, SP2D paling depan)

## 1. Tujuan & Keputusan yang Disepakati
1. **Dashboard Keuangan (`?page=keuangan_dashboard`)** mengadopsi desain, komponen, grafik interaktif Chart.js, dan animasi transisi `fadeSlide` dari referensi HTML `SiKeu APBN` — dibangun **100% lokal (tanpa CDN eksternal, patuh CSP ketat & offline intranet)** menggunakan data nyata `db_sarsip`.
   - Tab 1: **Ringkasan Eksekutif & Kalender** (4 Bento KPI sparkline cards, Kurva-S bulanan/kumulatif, ring gauge progres pemberkasan SP2D + pegawai dinas hari ini, serapan per kategori kegiatan, peringatan dini & anomali, Waterfall pagu→blokir→efektif→realisasi→sisa, proporsi mekanisme pembayaran, serta Kalender Dinas, Agenda Hari Ini, dan DataTablePro Perjalanan Dinas Terkini).
   - Tab 2: **Monitoring DIPA / POK** (tabel pohon hierarki `Program → Kegiatan → Akun` dari `master_akun_mak`, sticky header/footer GRAND TOTAL, pencarian, toggle kolom Blokir, density `Compact`/`Comfortable`, ekspor CSV aman formula, dan Slide-Over Detail Drawer `<dialog>` berisi daftar SPPD & rincian RKKS per MAK).
   - Tab 3: **Simulator Pergeseran Pagu** (simulasi *what-if* non-destruktif di sisi klien untuk uji tutup pagu minus/blokir, tombol *Tutup Minus Otomatis*, matriks sebelum/sesudah, banner simulasi aktif, dan reset).
   - **Command Palette (`Ctrl+K` / `Cmd+K`)** untuk navigasi cepat antar tab, akun DIPA (buka Drawer), SPPD terkini, dan Arsip SPPD Selesai.
2. **Mekanisme Pembayaran per Perjalanan Dinas (`sppd_perjalanan.mekanisme_pembayaran`)**
   - Nilai valid: `ls_pegawai` (`LS Pegawai`), `ls_bendahara` (`LS Bendahara`), `gup_bendahara` (`GUP Bendahara`), atau `NULL` (*Belum Ditentukan*).
   - Terintegrasi pada Form SPPD (Step 2), Daftar SPPD (filter & badge), Detail SPPD, grafik Dashboard, Laporan Keuangan (filter, rekap, tabel, dan halaman cetak A4 Portrait), serta dapat dilengkapi/diubah pada SPPD berstatus `selesai` di **Arsip SPPD Selesai** oleh role `keuangan` tanpa membuka kunci SPTJM/nominal.
3. **Halaman Baru: Arsip SPPD Selesai (`?page=sppd_arsip`)**
   - Menu sidebar `Arsip SPPD Selesai` di grup *Keuangan* untuk role `administrator` dan `keuangan`.
   - Daftar SPPD berstatus `selesai` dengan *inline pipeline stepper* (`SPPD Selesai → SPP → SPM → SP2D Terbit`) dan filter Tahun, Kategori, Mekanisme, serta Tahap Pipeline.
   - Pengelolaan berkas pada tabel `sppd_arsip_dokumen` (disimpan di `uploads/sppd/`, diakses aman lewat `FileViewController` `scope=sppd`, tidak pernah link langsung ke `/uploads/`).
   - Menerima `PDF`, `JPG`, `JPEG`, `PNG` (maks. 20 MB per file, validasi ekstensi+MIME berpasangan + header `%PDF-` / `getimagesize()`).
   - **Urutan default penggabungan (SP2D paling depan):**
     1. `sp2d` — **SP2D** (prioritas `1000`)
     2. `spm` — **SPM** (prioritas `2000`)
     3. `spp` — **SPP** (prioritas `3000`)
     4. *(Opsional: PDF Surat Perintah/Sprin tertaut dari Arsip Surat disisipkan tepat setelah kelompok `sp2d`/`spm`/`spp` dan sebelum `dokumen_sppd`)*
     5. `dokumen_sppd` — **Dokumen SPPD / SPTJM** (prioritas `4000`)
     6. `bukti_pendukung` — **Bukti Pendukung (Kuitansi/Tiket/Hotel)** (prioritas `5000`)
     7. `lainnya` — **Dokumen Lainnya** (prioritas `6000`)
   - Urutan dapat diubah lewat drag-and-drop (`Sortable.js` lokal) maupun tombol naik/turun (`POST ?action=sppd_arsip_reorder`).
   - Unduh paket arsip dalam **1 file PDF gabungan berurutan** (`POST ?action=sppd_arsip_merge_pdf` → `Arsip_SPPD_<NoSPT>.pdf`) via `PdfToolService::mergeDocuments()` (FPDI + fallback normalisasi Ghostscript + konversi otomatis gambar JPG/PNG ke halaman A4 Portrait proporsional melalui GD).

## 2. Non-Goals & Batasan
- Tidak menambahkan modul transaksi Kas Bendahara (UP/TUP/LPJ) atau input penilaian Skor IKPA (mengikuti Opsi A: 100% data nyata E-SPPD).
- Tidak mengubah aturan kunci SPTJM: nominal biaya SPPD & data SPTJM tetap terkunci (`403`) bagi role `keuangan` setelah status `selesai`.
- Tidak menggunakan CDN eksternal, tidak menggunakan `alert()`/`confirm()`/`prompt()`, dan menjaga `cetak_laporan.php` tetap A4 Portrait.

## 3. Skema Database (Migrasi `011_add_mekanisme_and_sppd_arsip.php`)
- `ALTER TABLE sppd_perjalanan ADD COLUMN mekanisme_pembayaran VARCHAR(30) NULL DEFAULT NULL AFTER status` + index `idx_sppd_mekanisme`.
- `CREATE TABLE IF NOT EXISTS sppd_arsip_dokumen`:
  - `id_berkas INT AUTO_INCREMENT PRIMARY KEY`
  - `id_sppd INT NOT NULL` (FK ke `sppd_perjalanan.id_sppd ON DELETE CASCADE ON UPDATE CASCADE`)
  - `jenis_dokumen VARCHAR(30) NOT NULL`
  - `nomor_dokumen VARCHAR(120) NULL`
  - `tgl_dokumen DATE NULL`
  - `judul VARCHAR(200) NOT NULL`
  - `keterangan VARCHAR(255) NULL`
  - `file_path VARCHAR(255) NOT NULL`
  - `nama_file_asli VARCHAR(255) NOT NULL`
  - `mime_type VARCHAR(80) NOT NULL`
  - `file_size INT UNSIGNED NOT NULL DEFAULT 0`
  - `urutan INT NOT NULL DEFAULT 0`
  - `uploaded_by INT NULL` (FK ke `users.id_user ON DELETE SET NULL ON UPDATE CASCADE`)
  - `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`
  - `INDEX idx_sppd_arsip_sppd_order (id_sppd, urutan, id_berkas)`
  - `INDEX idx_sppd_arsip_jenis (jenis_dokumen)`

## 4. Keamanan & Aksesibilitas
- CSRF wajib pada seluruh aksi `POST` (`sppd_arsip_*`).
- RBAC ketat `['administrator', 'keuangan']` pada halaman, aksi, dan `FileViewController` `scope=sppd`.
- Pencegahan IDOR pada `reorder()`: setiap ID berkas diverifikasi milik `id_sppd` target sebelum pembaruan.
- DOM JS menggunakan `document.createElement` + `textContent` (bebas XSS).
- Seluruh modal/drawer/command palette memakai `<dialog>` asli dan menghormati `@media (prefers-reduced-motion: reduce)`.
- Ekspor CSV di klien menyanitasi prefix formula (`=`, `+`, `-`, `@`, `\t`, `\r`).
