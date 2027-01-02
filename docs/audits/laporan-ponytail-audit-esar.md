# Laporan Audit Kualitas Kode & Struktur E-SAR (sarsip)

- **Repository:** `sarsip` (E-SAR — Kantor Pencarian dan Pertolongan Kelas A Kendari)
- **Commit Referensi:** `57412f3`
- **Mode Audit:** Read-only (tanpa eksekusi kode dan tanpa perubahan kode sumber)
- **Total Temuan:** 15 (7 Wajib Diperbaiki, 6 Sebaiknya Diperbaiki, 2 Bagus Jika Dikerjakan)

---

## Ringkasan Temuan

| # | Prioritas | Temuan | Lokasi Utama |
| :-: | :--- | :--- | :--- |
| 1 | Wajib Diperbaiki | Bug tipe data `status_terpakai` (`0`/`1` vs `'belum'`/`'sudah'`) di Surat Dinas | `models/SuratDinasModel.php` |
| 2 | Wajib Diperbaiki | Modul Penomoran & Arsip tidak mengecek tabel `surat_dinas` saat melepas/menghapus nomor | `models/PenomoranModel.php`, `models/DocumentModel.php` |
| 3 | Wajib Diperbaiki | Nama model bawaan Google Gemini `'gemini-helium'` tidak ada di API resmi Google | `services/doc_template/AiProviderService.php` |
| 4 | Wajib Diperbaiki | Hak akses kustom (`permissions_json`) diabaikan saat mengunduh berkas di `FileViewController` | `controllers/FileViewController.php` |
| 5 | Wajib Diperbaiki | Kunci enkripsi API Key (`SecretBox`) bergantung pada `DB_PASS` atau path folder lokal | `services/doc_template/SecretBox.php`, `.env.example` |
| 6 | Wajib Diperbaiki | Berkas foto dokumentasi & QR tidak dihapus dari disk saat Surat Dinas dihapus | `models/SuratDinasModel.php` |
| 7 | Wajib Diperbaiki | Backup SQL ditampung penuh di RAM dan Restore SQL belum punya pengaman kegagalan tengah jalan | `services/BackupService.php`, `controllers/BackupController.php` |
| 8 | Sebaiknya Diperbaiki | `tests/run_all.php` melewatkan 3 test suite utama (6.800+ baris pengujian) | `tests/run_all.php` |
| 9 | Sebaiknya Diperbaiki | Tujuh komponen berisiko tinggi sama sekali belum memiliki tes otomatis | `services/doc_template/`, `controllers/SistemController.php`, `models/MasterDipaModel.php`, `services/KepegawaianReportService.php` |
| 10 | Sebaiknya Diperbaiki | Transaksi tulis `RetentionService::syncExpired()` (`FOR UPDATE`) dijalankan di 17 halaman baca (GET) | `controllers/DashboardController.php`, `controllers/ArsipController.php`, `controllers/LaporanArsipController.php`, `services/RetentionService.php` |
| 11 | Sebaiknya Diperbaiki | Beberapa file terlalu besar karena mencampur banyak pekerjaan berbeda | `assets/js/template_canvas_editor.js`, `services/doc_template/SuratDinasDocumentComposer.php`, `models/SppdModel.php`, `database/seeds/pengadaan_templates_data.php` |
| 12 | Sebaiknya Diperbaiki | Berkas view mati tidak pernah dirender: `views/kepegawaian/laporan_cuti.php` | `views/kepegawaian/laporan_cuti.php`, `controllers/CutiController.php` |
| 13 | Sebaiknya Diperbaiki | Duplikasi fungsi bantu tanggal WITA dan terbilang di beberapa kelas | `models/SppdModel.php`, `services/RetentionService.php`, `helpers/YearContextHelper.php`, `services/PengadaanCalculationService.php`, `helpers/TerbilangHelper.php` |
| 14 | Bagus Jika Dikerjakan | Tambahkan flag `LIBXML_NONET` pada `DOMDocument::loadXML()` di `WordExportService` | `services/WordExportService.php` |
| 15 | Bagus Jika Dikerjakan | Rapikan file sampah `.DS_Store` dan lokasi pustaka pihak ketiga `pdf.min.js` | `assets/js/pdf.min.js`, `assets/js/pdf.worker.min.js`, `.DS_Store` |

---

**Apa yang dikerjakan repo ini:**
E-SAR (`sarsip`) adalah aplikasi administrasi perkantoran berbasis PHP Native MVC + MariaDB + Tailwind CSS untuk Kantor Pencarian dan Pertolongan Kelas A Kendari. Aplikasi ini menangani 5 modul utama dalam satu sistem: Arsip & Persuratan (termasuk JRA, Penomoran, TTD QR, dan 44 template Surat Dinas + ekspor Word/PDF LibreOffice), Kepegawaian (Pegawai & Cuti), Keuangan (E-SPPD, SBU, MAK, DIPA), Pengadaan Barang & Jasa, serta Pengaturan Sistem/Backup.
**Asumsi beban kerja:** 1 instansi aktif (~50–150 pegawai, 10–30 staf mengakses bersamaan lintas 5 peran, ribuan surat/arsip per tahun, berjalan di 1 server rumah CasaOS lewat Docker Nginx + PHP-FPM + MariaDB).

---

### Wajib Diperbaiki (*Must Fix*)

1. **Bug tipe data `status_terpakai` (`0`/`1` vs `'belum'`/`'sudah'`) di Surat Dinas** ([SuratDinasModel.php](file:///Users/irfandydk/antigravity/sarsip/models/SuratDinasModel.php#L215-L218), [L355-L376](file:///Users/irfandydk/antigravity/sarsip/models/SuratDinasModel.php#L355-L376), [L583](file:///Users/irfandydk/antigravity/sarsip/models/SuratDinasModel.php#L583))
   - **Apa ini:** Modul Surat Dinas memilih nomor yang belum terpakai, menandainya terpakai saat disimpan, dan melepasnya lagi jika surat dihapus.
   - **Masalah:** Seluruh modul lain (`PenomoranModel`, `DocumentModel`, `PengadaanKontrakModel`) menyimpan kolom `penomoran_surat.status_terpakai` sebagai teks `'belum'` / `'sudah'` (tipe `ENUM`). Namun `SuratDinasModel` menulis dan membandingkannya sebagai angka `0` / `1`. Di MariaDB, angka `1` pada `ENUM('belum','sudah')` justru berarti **`'belum'`**, pengecekan `(int) 'sudah' === 1` selalu bernilai salah, pencarian `= 0` mengembalikan 0 baris (dropdown pilih nomor kosong), dan `SET status_terpakai = 0` saat hapus surat memicu error *strict mode* SQL.
   - **Perbaikan:** Ganti semua `= 0` menjadi `= 'belum'`, semua `= 1` menjadi `= 'sudah'`, dan cek pemakaian dengan `(string) ($pRow['status_terpakai'] ?? '') === 'sudah'`. Hanya ubah 5 baris.
   - **Kalau dibiarkan:** Dropdown pilih nomor surat dinas selalu kosong, nomor yang sudah dipakai Surat Dinas tidak pernah ditandai `'sudah'` sehingga bisa terpakai ganda di modul lain, dan hapus surat bernomor berisiko gagal.

2. **Modul Penomoran & Arsip tidak mengecek tabel `surat_dinas` saat melepas atau menghapus nomor** ([PenomoranModel.php](file:///Users/irfandydk/antigravity/sarsip/models/PenomoranModel.php#L495-L525), [DocumentModel.php](file:///Users/irfandydk/antigravity/sarsip/models/DocumentModel.php#L629-L670))
   - **Apa ini:** Pengaman agar nomor surat resmi yang sedang dipakai modul lain tidak terhapus atau dilepas menjadi `'belum'`.
   - **Masalah:** `PenomoranModel` hanya memeriksa `documents`, `sppd_perjalanan`, dan `pengadaan_*`; `DocumentModel::releaseUnusedPenomoran()` hanya memeriksa `documents`. Keduanya sama sekali tidak mengecek tabel `surat_dinas`.
   - **Perbaikan:** Tambahkan pemeriksaan `SELECT COUNT(*) FROM surat_dinas WHERE id_penomoran = ?` di `PenomoranModel::referenceSummary()` dan `DocumentModel::releaseUnusedPenomoran()`.
   - **Kalau dibiarkan:** Admin bisa menghapus nomor yang sedang aktif di Surat Dinas, atau penghapusan arsip bisa me-reset nomor Surat Dinas kembali ke `'belum'` lalu dipakai surat lain.

3. **Nama model bawaan Google Gemini `'gemini-helium'` tidak ada di API resmi Google** ([AiProviderService.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/AiProviderService.php#L17-L29))
   - **Apa ini:** Daftar pilihan model AI dan model default yang dipakai fitur **Tes Koneksi AI** dan **Deteksi Variabel AI**.
   - **Masalah:** `DEFAULT_GEMINI_MODEL` dan opsi pertama di `GEMINI_MODELS` memakai ID `'gemini-helium'`. Berdasarkan dokumentasi resmi Gemini Interactions API, ID tersebut tidak terdaftar (yang valid misalnya `gemini-3.8-flash`, `gemini-3.5-flash-lite`, `gemini-4-hydrogen`, `gemini-4-neon`). Setiap admin yang mengisi API Key Gemini lalu menguji koneksi dengan opsi bawaan selalu mendapat error HTTP 404.
   - **Perbaikan:** Ganti `'gemini-helium'` menjadi ID model resmi yang valid (misalnya `'gemini-3.8-flash'` atau `'gemini-4-hydrogen'`) pada `GEMINI_MODELS` dan `DEFAULT_GEMINI_MODEL`.
   - **Kalau dibiarkan:** Fitur koneksi Gemini dan deteksi variabel AI selalu gagal dengan error 404 kecuali pengguna memilih model lain secara manual.

4. **Hak akses kustom (`permissions_json`) diabaikan saat mengunduh berkas di `FileViewController`** ([FileViewController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/FileViewController.php#L132-L135), [L204-L207](file:///Users/irfandydk/antigravity/sarsip/controllers/FileViewController.php#L204-L207), [L295-L298](file:///Users/irfandydk/antigravity/sarsip/controllers/FileViewController.php#L295-L298), [L324-L327](file:///Users/irfandydk/antigravity/sarsip/controllers/FileViewController.php#L324-L327), [L374-L377](file:///Users/irfandydk/antigravity/sarsip/controllers/FileViewController.php#L374-L377), [L403-L406](file:///Users/irfandydk/antigravity/sarsip/controllers/FileViewController.php#L403-L406))
   - **Apa ini:** Gerbang tunggal pengunduhan/pratinjau semua file PDF, foto dokumentasi, dan bukti cuti/SPPD/pengadaan.
   - **Masalah:** Rute `file_view` sengaja tidak memakai cek role di `Router` (karena melayani QR publik & logo), tetapi di dalam `FileViewController` pemeriksaan hanya mengecek `$role` mentah—tidak memanggil `PermissionService::can()` seperti pada `surat_dinas_foto`/`surat_dinas_qr`. Dampaknya dua arah: (a) akun ber-role `admin` yang akses modul `arsip`-nya sudah **dicabut** di **Sistem > User** tetap bisa mengunduh seluruh PDF arsip (termasuk Rahasia) lewat URL langsung `?action=file_view&scope=doc&id=X`; (b) akun yang **diberi** izin tambahan lintas modul mendapat 403 setiap membuka lampiran PDF.
   - **Perbaikan:** Ganti semua `in_array($role, [...])` di `FileViewController` menjadi `PermissionService::can($user, '<modul>', 'view')` (`arsip`, `kepegawaian`, `keuangan`, `pengadaan`).
   - **Kalau dibiarkan:** Pembatasan hak akses user kustom bocor untuk pengunduhan berkas PDF, dan user lintas modul tidak bisa melihat lampiran kerjanya.

5. **Kunci enkripsi API Key (`SecretBox`) bergantung pada `DB_PASS` atau path folder lokal** ([SecretBox.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/SecretBox.php#L71-L87), [.env.example](file:///Users/irfandydk/antigravity/sarsip/.env.example#L1-L9))
   - **Apa ini:** Pembungkus enkripsi AES-256-GCM (*SecretBox*) untuk menyimpan API Key Gemini & DeepSeek di tabel `app_settings`.
   - **Masalah:** Variabel `APP_SECRET` tidak didokumentasikan di `.env.example`. Saat `APP_SECRET` tidak disetel, kunci diturunkan dari `DB_PASS`, atau jika kosong, dari path direktori `SARSIP_ROOT . ':sarsip-local'`. Jika password database diganti atau backup SQL di-restore ke server dengan `DB_PASS`/path berbeda, semua API Key AI gagal didekripsi dan hilang diam-diam. Jika `DB_PASS` kosong, siapa pun yang memperoleh file backup SQL bisa langsung mendekripsi API Key.
   - **Perbaikan:** Tambahkan `APP_SECRET=` wajib (32 byte hex acak) di `.env.example`, dan tolak enkripsi/tampilkan peringatan jelas di Pengaturan AI jika `APP_SECRET` belum disetel.
   - **Kalau dibiarkan:** API Key AI hilang setiap kali rotasi password DB atau pemulihan backup lintas server, dan lemah di instalasi lokal.

6. **Berkas foto dokumentasi & QR tidak dihapus dari disk saat Surat Dinas dihapus** ([SuratDinasModel.php](file:///Users/irfandydk/antigravity/sarsip/models/SuratDinasModel.php#L550-L569))
   - **Apa ini:** Penghapusan permanen satu data Surat Dinas beserta draf kanvasnya.
   - **Masalah:** `SuratDinasModel::delete()` hanya menghapus baris di database, tanpa menghapus berkas foto di `uploads/surat_dinas_foto/` (yang tercatat di `form_payload_json`) maupun gambar QR di `uploads/surat_dinas_qr/{qr_token}.png`.
   - **Perbaikan:** Baca `form_payload_json` dan `qr_token` sebelum baris dihapus, lalu hapus berkas fisik yang valid (memakai `basename()` + cek path) setelah transaksi berhasil commit.
   - **Kalau dibiarkan:** Berkas yatim menumpuk permanen di disk dan ikut membesar dalam arsip ZIP backup `uploads/`.

7. **Backup SQL ditampung penuh di RAM dan Restore SQL belum punya pengaman kegagalan tengah jalan** ([BackupService.php](file:///Users/irfandydk/antigravity/sarsip/services/BackupService.php#L29-L125), [L268-L307](file:///Users/irfandydk/antigravity/sarsip/services/BackupService.php#L268-L307), [BackupController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/BackupController.php#L18-L33))
   - **Apa ini:** Fitur unduh dump `.sql` dan pemulihan database dari file `.sql` di menu **Sistem > Backup**.
   - **Masalah:** `generateSqlDump()` menumpuk seluruh isi database ke array `$out` lalu `implode()` menjadi 1 string besar di RAM PHP (2× ukuran DB) sebelum dikirim ke browser—berisiko kehabisan memori saat arsip dan JSON blok Surat Dinas/Template sudah ribuan baris. Selain itu, saat `restoreSql()` gagal di tengah perintah (karena `DROP TABLE`/`CREATE TABLE` di MySQL bersifat *auto-commit* dan tidak bisa di-rollback), database tertinggal dalam kondisi rusak separuh tanpa salinan darurat otomatis.
   - **Perbaikan:** Tulis hasil dump bertahap langsung ke file sementara (`fopen`/`fwrite`) lalu stream dengan `readfile()`, dan simpan auto-snapshot darurat di `tmp` sebelum `restoreSql()` mulai menjalankan `DROP TABLE`.
   - **Kalau dibiarkan:** Backup gagal dengan error memori saat data membesar, dan satu file `.sql` korup saat restore bisa merusak database produksi tanpa jalan kembali instan.

---

### Sebaiknya Diperbaiki (*Should Fix*)

8. **`tests/run_all.php` melewatkan 3 test suite utama (6.800+ baris pengujian)** ([run_all.php](file:///Users/irfandydk/antigravity/sarsip/tests/run_all.php#L10-L26))
   - **Apa ini:** Script runner untuk menjalankan seluruh pengujian otomatis sekaligus sebelum deploy.
   - **Masalah:** Dari 18 berkas `tests/test_*.php`, `run_all.php` hanya mendaftarkan 15 berkas. Tiga suite besar—`test_pejabat_layout_and_user_mgmt.php`, `test_pengadaan_integration.php` (5.056 baris), dan `test_surat_dinas_official_suite.php` (908 baris)—tidak ikut dijalankan.
   - **Perbaikan:** Daftarkan ketiga file tersebut ke array `$suites` di `tests/run_all.php` (atau deteksi otomatis `glob(__DIR__ . '/test_*.php')`).
   - **Kalau dibiarkan:** Menjalankan `php tests/run_all.php` memberi laporan "ALL PASSED" palsu meski Pengadaan, RBAC User, atau Surat Dinas sedang rusak.

9. **Tujuh komponen berisiko tinggi sama sekali belum memiliki tes otomatis** ([DocxOoxmlImporter.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/DocxOoxmlImporter.php), [AiProviderService.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/AiProviderService.php), [SecretBox.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/SecretBox.php), [GeminiTokenSuggester.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/GeminiTokenSuggester.php), [SistemController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/SistemController.php), [MasterDipaModel.php](file:///Users/irfandydk/antigravity/sarsip/models/MasterDipaModel.php), [KepegawaianReportService.php](file:///Users/irfandydk/antigravity/sarsip/services/KepegawaianReportService.php))
   - **Apa ini:** Parser XML unggahan `.docx` (1.518 baris), enkripsi & klien AI, perhitungan BUP/KGB/Satyalancana kepegawaian, serta manajemen DIPA & Sistem 5-tab.
   - **Masalah:** Tidak ada satu pun berkas tes di `tests/` yang memanggil kelas-kelas tersebut. Hal ini langsung terbukti dengan lolosnya bug `'gemini-helium'` (#3) dan kelemahan `SecretBox` (#5).
   - **Perbaikan:** Tambahkan 1 berkas tes ringkas (`tests/test_sistem_ai_kepegawaian_docx.php`) yang menguji round-trip `SecretBox`, validasi model `AiProviderService`, impor `.docx` valid/korup di `DocxOoxmlImporter`, kalkulasi BUP/KGB di `KepegawaianReportService`, dan CRUD `MasterDipaModel`.
   - **Kalau dibiarkan:** Regresi pada impor `.docx`, enkripsi, atau statistik kepegawaian baru ketahuan setelah dipakai operator di produksi.

10. **Transaksi tulis `RetentionService::syncExpired()` (`FOR UPDATE`) dijalankan di 17 halaman baca (GET)** ([DashboardController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/DashboardController.php#L77), [ArsipController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/ArsipController.php#L43), [LaporanArsipController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/LaporanArsipController.php#L31-L468), [RetentionService.php](file:///Users/irfandydk/antigravity/sarsip/services/RetentionService.php#L119-L185))
    - **Apa ini:** Rutinitas pemindahan otomatis arsip aktif yang masa aktifnya lewat hari ini (WITA) ke status inaktif.
    - **Masalah:** `syncExpired()` membuka transaksi DB dengan kunci baris (`FOR UPDATE` pada `arsip_berkas` + 2 query `UPDATE`) setiap kali pengguna membuka Dashboard, Data Arsip, Berkas, atau salah satu dari 11 tab Laporan Arsip. Padahal tanggal WITA hanya berganti **sekali sehari**.
    - **Perbaikan:** Simpan tanggal terakhir sinkronisasi (misal 1 berkas stamp ringan di `sys_get_temp_dir()` atau 1 baris/kolom di `app_settings`) sehingga `syncExpired()` langsung `return 0` bila sudah pernah dijalankan pada tanggal WITA hari ini (kecuali dipaksa lewat tombol sinkron manual).
    - **Kalau dibiarkan:** Permintaan baca (GET) bersamaan saling mengantre kunci tulis database dan memperlambat waktu muat Dashboard/Laporan Arsip.

11. **Beberapa file terlalu besar karena mencampur banyak pekerjaan berbeda** ([template_canvas_editor.js](file:///Users/irfandydk/antigravity/sarsip/assets/js/template_canvas_editor.js) — 4.350 baris; [SuratDinasDocumentComposer.php](file:///Users/irfandydk/antigravity/sarsip/services/doc_template/SuratDinasDocumentComposer.php) — 1.973 baris; [SppdModel.php](file:///Users/irfandydk/antigravity/sarsip/models/SppdModel.php) — 1.883 baris; [pengadaan_templates_data.php](file:///Users/irfandydk/antigravity/sarsip/database/seeds/pengadaan_templates_data.php) — 28.848 baris)
    - **Apa ini:** Mesin editor kanvas, penyusun blok surat dinas, model perjalanan dinas, dan data seed template pengadaan.
    - **Masalah:** `template_canvas_editor.js` mencampur 6 tugas dalam satu IIFE (serializer runs, penggaris horizontal, popover/context menu, Find & Replace, auto-pagination/catchword, dan ekspor AJAX). `SuratDinasDocumentComposer` mencampur metadata 43 template, resolusi token DIPA/TTD, dan builder struktur dokumen. `pengadaan_templates_data.php` menyimpan 28.848 baris array PHP yang berat diparse.
    - **Perbaikan:** Pisahkan berdasarkan tugas nyata saat menyentuh modul tersebut: keluarkan mesin auto-pagination + catchword dan modul ruler/find-replace dari `template_canvas_editor.js`; simpan seed statis besar sebagai JSON yang dibaca saat migrasi/reset saja.
    - **Kalau dibiarkan:** Setiap perbaikan kecil di editor kanvas atau SPPD makin lambat dikerjakan dan rawan memicu regresi di fitur tetangganya.

12. **Berkas view mati tidak pernah dirender: `views/kepegawaian/laporan_cuti.php`** ([laporan_cuti.php](file:///Users/irfandydk/antigravity/sarsip/views/kepegawaian/laporan_cuti.php#L1-L133))
    - **Apa ini:** Halaman lama laporan cuti sebelum digabung ke tab *Laporan Kepegawaian*.
    - **Masalah:** Rute `?page=laporan_cuti` di [CutiController.php](file:///Users/irfandydk/antigravity/sarsip/controllers/CutiController.php#L361-L368) sudah mengalihkan (`redirect`) langsung ke `?page=laporan_kepegawaian&tab=cuti`. Tidak ada satu pun controller atau view di seluruh repo yang me-render `views/kepegawaian/laporan_cuti.php`.
    - **Perbaikan:** Hapus `views/kepegawaian/laporan_cuti.php` (−133 baris). Pertahankan redirect di `CutiController::laporan()` agar tautan/bookmark lama tetap bekerja.
    - **Kalau dibiarkan:** Menyimpan kode UI usang yang tidak terawat dan bisa membingungkan saat mencari tampilan laporan cuti.

13. **Duplikasi fungsi bantu tanggal WITA dan terbilang di beberapa kelas** ([SppdModel.php](file:///Users/irfandydk/antigravity/sarsip/models/SppdModel.php#L23-L33), [RetentionService.php](file:///Users/irfandydk/antigravity/sarsip/services/RetentionService.php#L41-L45), [YearContextHelper.php](file:///Users/irfandydk/antigravity/sarsip/helpers/YearContextHelper.php#L12-L16), [PengadaanCalculationService.php](file:///Users/irfandydk/antigravity/sarsip/services/PengadaanCalculationService.php#L726) vs [TerbilangHelper.php](file:///Users/irfandydk/antigravity/sarsip/helpers/TerbilangHelper.php))
    - **Apa ini:** Helper untuk membaca tanggal/tahun zona waktu WITA (`Asia/Makassar`) dan mengubah nominal rupiah ke kalimat terbilang.
    - **Masalah:** `todayWita()` ditulis dua kali (`SppdModel` & `RetentionService`), `currentYearWita()` ditulis dua kali (`YearContextHelper` & `SppdModel`), dan `PengadaanCalculationService::terbilangRupiah()` mengulang logika yang sudah dimiliki `TerbilangHelper`.
    - **Perbaikan:** Jadikan `DateHelper` (untuk `todayWita()`/`currentYearWita()`) dan `TerbilangHelper` sebagai satu-satunya sumber kebenaran, lalu delegasikan atau hapus salinannya.
    - **Kalau dibiarkan:** Perubahan aturan format tanggal atau ejaan terbilang harus diedit di beberapa tempat dan mudah tidak sinkron.

---

### Bagus Jika Dikerjakan (*Nice to Have*)

14. **Tambahkan flag `LIBXML_NONET` pada `DOMDocument::loadXML()` di `WordExportService`** ([WordExportService.php](file:///Users/irfandydk/antigravity/sarsip/services/WordExportService.php#L802))
    - **Apa ini:** Langkah pasca-proses `.docx` untuk mengubah karakter `\t` menjadi elemen `<w:tab/>`.
    - **Masalah:** Berbeda dengan `DocxOoxmlImporter.php:L423` yang sudah memblokir akses jaringan XML lewat `LIBXML_NONET`, baris ini memanggil `$dom->loadXML($xml)` tanpa flag tersebut.
    - **Perbaikan:** Ubah menjadi `$dom->loadXML($xml, LIBXML_NONET)` (1 baris).
    - **Kalau dibiarkan:** Tidak berdampak langsung hari ini (karena XML berasal dari output PhpWord sendiri), tetapi tidak konsisten dengan standar hardening XML di repo.

15. **Rapikan file sampah `.DS_Store` dan lokasi pustaka pihak ketiga `pdf.min.js`** ([assets/js/pdf.min.js](file:///Users/irfandydk/antigravity/sarsip/assets/js/pdf.min.js), `assets/js/pdf.worker.min.js`, `./.DS_Store`, `services/.DS_Store`, `database/.DS_Store`)
    - **Apa ini:** File metadata Finder macOS dan bundel pustaka PDF.js (880 KB) yang masih berada di folder `assets/js/` bersama JS kustom.
    - **Masalah:** Pustaka pihak ketiga lain (`chartjs`, `html2pdf`, `sortablejs`, `sweetalert2`) sudah rapi di `assets/vendor/`, sedangkan `pdf.min.js` & `pdf.worker.min.js` masih di `assets/js/` sehingga ikut terbaca setiap pencarian/lint JS aplikasi. File `.DS_Store` juga rawan ikut terbawa saat penyalinan manual.
    - **Perbaikan:** Hapus semua `.DS_Store` lokal dan pindahkan `pdf.min.js` + `pdf.worker.min.js` ke `assets/vendor/pdfjs/` (perbarui 2 referensi path script-nya).
    - **Kalau dibiarkan:** Hanya menimbulkan gangguan kecil saat pencarian kode dan pengemasan arsip manual.

---

**Verdict:** Fondasi arsitektur, sanitasi input, CSRF, transaksi penomoran, dan keamanan path file sudah **cukup solid**, tetapi ada **5 hal krusial yang wajib segera diperbaiki** sebelum dipakai intensif: bug `'belum'`/`'sudah'` vs `0`/`1` di `SuratDinasModel` (#1), celah pelepasan nomor `surat_dinas` (#2), model default `'gemini-helium'` yang 404 (#3), celah RBAC kustom di `FileViewController` (#4), dan kunci `SecretBox` tanpa `APP_SECRET` (#5).

**Lean:** Potensi penghematan **−250 s.d. −400 baris** kode mati/duplikat (`laporan_cuti.php`, duplikasi helper WITA/terbilang, perapihan `run_all.php`), **0 dependensi Composer** yang perlu dihapus (keempat paket di `composer.json`—`fpdf`, `fpdi`, `php-qrcode`, `phpword`—aktif terpakai).

**Tidak dicek:**
- Tidak menjalankan kode/tes (`tests/run_all.php`) maupun query live DB sesuai permintaan *tanpa eksekusi kode*.
- Tidak membaca baris demi baris seluruh 28.848 baris data seed `pengadaan_templates_data.php`, seluruh file view HTML statis, seluruh 37 file migrasi lama (`001–036`), serta logika bisnis internal tiap parser PDF (`SbmParserService`, `RkksParserService`).
