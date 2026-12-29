# Modul JRA PED-1/2020, Pemberkasan, & Kepatuhan ASKI UP — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun modul lengkap Jadwal Retensi Arsip (PED-1/2020), pemberkasan (Berkas → Item Arsip), keamanan SKKAAD, layanan/peminjaman arsip, pemindahan arsip inaktif (Word-Canvas SMEAC + `.docx`), laporan resmi *Daftar Berkas* & *Daftar Isi Berkas* (Cetak Lanskap A4 + `.xlsx`), dan rekap otomatis 15 butir *DATA UMUM* ASKI Unit Pengolah di `sarsip`.

**Architecture:** Menambahkan tabel terpisah `master_jra` (seed statis PED-1/2020 lengkap), `arsip_berkas`, `arsip_layanan`, `arsip_pemindahan`, dan `arsip_pemindahan_detail`, serta memperluas `documents`, `app_settings`, dan `keuangan_dokumen_acuan` melalui 2 migrasi idempoten (`016` & `017`). Mesin retensi 3-tahap (`JraRetentionService`), penghitung halaman PDF (`PdfPageCounter`), generator `.xlsx` native (`SimpleXlsxBuilder`), rekap ASKI (`AskiReportService`), serta builder Berita Acara Word-Canvas/Word (`ArsipBaCanvasBuilder` & `ArsipBaWordBuilder`) terintegrasi penuh dengan kontroler MVC dan rute ber-RBAC/CSRF ketat.

**Tech Stack:** PHP 8+ Native MVC (`sarsip`), MySQL/MariaDB `InnoDB` `utf8mb4_unicode_ci`, Tailwind CSS lokal, SweetAlert2 & DataTable Pro lokal, `setasign/fpdi` (terpasang), `phpoffice/phpword` (terpasang), `ZipArchive` bawaan PHP.

**Spec:** [2026-12-29-jra-pemberkasan-aski-design.md](../specs/2026-12-29-jra-pemberkasan-aski-design.md)

## Global Constraints

- PHP 8+ Native MVC (`sarsip`), MySQL/MariaDB `InnoDB` dengan collation `utf8mb4_unicode_ci` (konsisten dengan `014_normalize_collations_and_indexes.php`).
- Frontend Tailwind CSS lokal (**zero CDN**), SweetAlert2 + toast kanan-atas seragam, DataTable Pro lokal, dan **modal JS dengan pencarian & pagination** untuk setiap pemilih yang datanya dapat melebihi 10 baris (Kode Klasifikasi, Berkas, Pegawai Peminjam, Penandatangan).
- Keamanan wajib: RBAC ketat `['administrator', 'admin']` untuk seluruh fitur arsip/JRA/ASKI (`kepegawaian` & `keuangan` HTTP `403`), CSRF token wajib pada seluruh `POST`, seluruh query memakai PDO *prepared statements*, seluruh output HTML memakai `SecurityHelper::e()`, dan validasi path file aman melalui `UploadHelper` & `FileViewController`.
- **Tidak menambah dependensi Composer baru**: gunakan `setasign/fpdi`, `phpoffice/phpword`, dan `ZipArchive` bawaan PHP.
- **Data real & berkas fisik**: jangan hapus file di `uploads/` dan jaga data real (`id_doc=709`, `id_sppd=1855`). Jangan *hardcode* nama/HP pribadi dalam migrasi.
- **Format laporan resmi**: `Daftar Berkas` & `Daftar Isi Berkas` berorientasi Lanskap A4 **tanpa KOP Surat Basarnas** di bagian atas dan **tanpa *fill* warna** pada baris grup maupun baris data (garis hitam, teks grup putih polos cetak tebal).
- **Wajib jalankan `graphify update .`** setelah perubahan kode selesai pada Task 9.
- Seluruh dokumen `SKKAAD IN ('Rahasia', 'Sangat Rahasia')`: tolak unduh/pratinjau PDF via hash QR publik (`HTTP 403`), tampilkan metadata-only di `validasi_qr`, dan sembunyikan/tolak (`HTTP 403`) penautan SPRIN oleh role `keuangan`.
- Pemusnahan (`Musnah`): kunci hingga `tgl_akhir_inaktif IS NOT NULL AND tgl_akhir_inaktif < todayWita()` **dan** `nasib_akhir = 'musnah'`; proses `Musnah` mengubah status menjadi `musnah` **tanpa langsung menghapus PDF fisik**; penghapusan fisik permanen hanya melalui aksi terpisah khusus `administrator` (`berkas_purge_files`).

## Review Focus

1. **PDF terenkripsi/rusak/multi-halaman saat unggah `Input Arsip`** → `PdfPageCounter::countPages()` jatuh aman ke fallback regex `/\/Type\s*\/Page[^s]/` lalu `1` tanpa menggagalkan unggahan; input manual `jumlah_lembar > 0` selalu dihormati *(diuji pada Task 1 & Task 5)*.
2. **Berkas terbuka dengan pemicu berbasis *event* (`selama_berlaku`, `setelah_tidak_berlaku`, dll.)** → `tgl_akhir_aktif = NULL` tidak boleh dilabeli `Permanen` pada `Arsip Aktif` / `Semua Arsip` / `Edit` dan tidak boleh dipindahkan ke `Inaktif` oleh `syncExpired()` sebelum `tutupBerkas()` dipanggil *(diuji pada Task 2 & Task 5)*.
3. **Memindahkan/melepas item `Rahasia` dari berkas campuran** → `arsip_berkas.skkaad` wajib turun kembali ke level tertinggi item yang masih tersisa, disertai hitung ulang `kurun_waktu_awal/akhir`, `no_item_arsip`, dan `tgl_akhir_aktif` *(diuji pada Task 2)*.
4. **`renumberGroup()` dan pindah grup primer pada `berkas_update` saat nomor urut sudah padat** → wajib transaksi + *2-phase offset update* agar tidak pernah memunculkan `Duplicate entry` pada `uq_berkas_tahun_grup_no` *(diuji pada Task 2)*.
5. **Karakter khusus XML (`&`, `<`, `>`, tanda petik, newline) pada judul/uraian + berkas multi-item saat ekspor `.xlsx`** → `SimpleXlsxBuilder` harus menghasilkan paket ZIP+XML valid yang lulus `DOMDocument::loadXML()` dengan rentang `mergeCells` vertikal akurat *(diuji pada Task 7)*.

---

## Peta Struktur File (*File Structure*)

**Baru (Create):**
- `database/migrations/016_add_jra_pemberkasan_aski.php` — DDL tabel JRA, berkas, layanan, pemindahan; perluasan `documents`, `app_settings`, `keuangan_dokumen_acuan`; backfill awal `documents`.
- `database/migrations/017_seed_jra_ped1_2020.php` — Seed statis lengkap ~170+ seri JRA PED-1/2020 (12 Fasilitatif + 7 Substantif), registrasi opsional PDF acuan `master_jra`, dan sinkronisasi awal `id_jra` pada berkas backfill.
- `models/MasterJraModel.php` — CRUD & query rekomendasi seri JRA.
- `models/ArsipBerkasModel.php` — CRUD berkas, penomoran 18 grup primer, tutup/buka berkas, kelola item, `renumberGroup`, `setPenyusutan`, `purgeMusnahFiles`, pencarian paginasi, daftar dokumen belum diberkaskan.
- `models/ArsipLayananModel.php` — CRUD layanan/peminjaman fisik & salinan, log akses digital terdeduplikasi, pencarian pegawai minimal (tanpa PII/rekening).
- `models/ArsipPemindahanModel.php` — CRUD paket pemindahan inaktif, guard 1 BA aktif per berkas, penguncian `disahkan`.
- `services/PdfPageCounter.php` — Pembaca jumlah halaman PDF berbasis FPDI + fallback regex aman.
- `services/JraRetentionService.php` — Mesin retensi 3-tahap, rekomendasi JRA, dan pemformat kalimat baku *Uraian Informasi Arsip*.
- `services/ArsipBaCanvasBuilder.php` — Builder Word-Canvas SMEAC untuk `arsip_ba_pemindahan` (A4 Portrait, KOP resmi murni, tanda tangan rata kiri).
- `services/ArsipBaWordBuilder.php` — Builder ekspor `.docx` konsisten untuk `arsip_ba_pemindahan`.
- `services/SimpleXlsxBuilder.php` — Generator OOXML `.xlsx` native memakai `ZipArchive` (multi-sheet, mergeCells, printTitles, landscape A4).
- `services/ArsipExcelExportService.php` — Penyusun workbook `.xlsx` untuk *Daftar Berkas*, *Daftar Isi Berkas*, *Rekap ASKI UP*, dan *Lampiran Pemindahan*.
- `services/AskiReportService.php` — Penghitung otomatis 15 butir `DATA UMUM` ASKI UP & indikator kesiapan audit.
- `controllers/MasterJraController.php` — Action CRUD JRA & JSON API `jra_recommend`.
- `controllers/ArsipBerkasController.php` — Halaman & action Kelola Berkas, detail, tutup/buka, pindah/lepas/urut item, renumber, penyusutan, purge admin, API `berkas_search`.
- `controllers/ArsipLayananController.php` — Halaman & action Layanan Arsip, API `pegawai_search_arsip` minimal.
- `controllers/ArsipPemindahanController.php` — Halaman & action Pemindahan Inaktif, cetak lampiran, ekspor `.xlsx`.
- `views/arsip/berkas_list.php`, `views/arsip/berkas_detail.php` — UI Kelola Berkas & tab *Belum Diberkaskan*.
- `views/arsip/layanan.php` — UI Pencatatan Layanan / Peminjaman Arsip.
- `views/arsip/pemindahan_list.php`, `views/arsip/pemindahan_detail.php`, `views/arsip/cetak_lampiran_pemindahan.php` — UI & cetak lampiran Pemindahan Inaktif.
- `views/arsip/cetak_daftar_berkas.php`, `views/arsip/cetak_daftar_isi_berkas.php`, `views/arsip/cetak_rekap_aski.php` — Cetak Lanskap A4 identik lampiran 2025 (tanpa KOP, tanpa fill warna).
- `assets/js/arsip_pemberkasan.js` — Modal JS pencarian+pagination (Klasifikasi, Berkas, Pegawai minimal), rekomendasi JRA live, preview kalimat *Uraian Informasi*.
- `tests/test_jra_pemberkasan_aski.php` — Suite pengujian menyeluruh lintas Task 1–8.

**Diubah (Modify):**
- `models/AppSettingModel.php` — Tambah 13 kolom `arsip_*` & `aski_*`.
- `models/DokumenAcuanModel.php` — Tambah `MODUL_MASTER_JRA = 'master_jra'`.
- `models/DocumentModel.php` — Simpan/update kolom pemberkasan/SKKAAD/JRA & filter `listForSppdSelect()`.
- `models/SppdModel.php` — Tolak (`403`) penautan SPRIN `Rahasia`/`Sangat Rahasia` oleh role `keuangan`.
- `services/RetentionService.php` — `syncExpired()` berbasis `arsip_berkas`, `displayStatusMeta()`, propagasi `extendRetention()` ke berkas induk.
- `services/DocumentCanvasService.php` & `services/WordExportService.php` — Registrasi `arsip_ba_pemindahan` (`['administrator', 'admin']`).
- `controllers/FileViewController.php` — Tolak QR `Rahasia`/`Sangat Rahasia` (`403`), RBAC per modul `acuan_keuangan`, hook log `akses_digital` terdeduplikasi.
- `controllers/TtdQrController.php` & `views/auth/validasi_qr.php` — Mode metadata-only untuk dokumen `Rahasia`/`Sangat Rahasia`.
- `controllers/DokumenAcuanController.php` — RBAC per modul (`master_jra` → `['administrator', 'admin']`).
- `controllers/MasterKategoriController.php` & `views/admin/master_kategori.php` — Tab 3 `Jadwal Retensi (JRA)` + panel Acuan PDF PED-1/2020 + API `klasifikasi_search`.
- `controllers/SettingController.php` & `views/admin/pengaturan.php` — Form profil arsip, 3 default penandatangan (modal pegawai), metadata ASKI.
- `controllers/ArsipController.php` & `views/arsip/{input_arsip,edit,list,aktif,inaktif}.php` — Integrasi pemberkasan, `PdfPageCounter`, `uraian_informasi`, lencana `"Menunggu tutup berkas"`, dan tabel berkas inaktif.
- `controllers/LaporanArsipController.php` & `views/arsip/laporan.php` — 4 tab laporan, override 3 penandatangan, 3 aksi cetak + 3 aksi `.xlsx`.
- `config/routes.php` & `views/components/sidebar.php` — Pendaftaran seluruh rute baru, `'admin'` pada `doc_canvas`/canvas API/acuan dengan guard ketat per tipe/modul, dan menu sidebar baru.
- `tests/run_all.php` — Tambah `test_jra_pemberkasan_aski.php`.

---

### Task 1: Migrasi Skema (`016`), Seed JRA PED-1/2020 (`017`), `MasterJraModel`, `PdfPageCounter`, & Perluasan `AppSettingModel`/`DokumenAcuanModel`

**Files:**
- Create: `database/migrations/016_add_jra_pemberkasan_aski.php`
- Create: `database/migrations/017_seed_jra_ped1_2020.php`
- Create: `models/MasterJraModel.php`
- Create: `services/PdfPageCounter.php`
- Modify: `models/AppSettingModel.php`
- Modify: `models/DokumenAcuanModel.php`
- Test: `tests/test_jra_pemberkasan_aski.php`

**Interfaces:**
- Consumes: `Database::pdo()`, `Model`, `UPLOADS_DIR`, `UploadHelper`, `SecurityHelper`, `DateHelper`, sumber PDF PED-1/2020 `/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183537_755c8fe5.pdf` (hanya dibaca saat authoring seed array statis; tidak pernah dibaca saat runtime kecuali salinan opsional acuan PDF jika file ada).
- Produces:
  - Tabel: `master_jra`, `arsip_pemindahan`, `arsip_berkas`, `arsip_pemindahan_detail`, `arsip_layanan`, kolom baru pada `documents`, `app_settings`, `keuangan_dokumen_acuan.modul` ENUM mencakup `'master_jra'`.
  - `MasterJraModel`:
    - `all(array $filters = []): array`
    - `find(int $id): ?array`
    - `findByKodeAndKategori(string $kodeKlas, string $kategori = ''): array` (exact match → fallback parent prefix; terurut prioritas `kata_kunci_kategori`, `is_default_for_kode DESC`, `urutan_pedoman ASC`)
    - `create(array $data): int`
    - `update(int $id, array $data): bool`
    - `delete(int $id): bool`
    - `isReferenced(int $id): bool`
  - `PdfPageCounter::countPages(string $absPath): int`
  - `DokumenAcuanModel::MODUL_MASTER_JRA = 'master_jra'` (masuk `MODUL_LIST`)
  - `AppSettingModel::ALLOWED_COLUMNS` mencakup 13 kolom `arsip_*` dan `aski_*` baru.

- [ ] **Step 1: Write failing test (Phase 1) in `tests/test_jra_pemberkasan_aski.php`**
  - Uji keberadaan tabel `master_jra`, `arsip_pemindahan`, `arsip_berkas`, `arsip_pemindahan_detail`, `arsip_layanan`, kolom baru di `documents` dan `app_settings`, serta ENUM `master_jra` pada `keuangan_dokumen_acuan`.
  - Uji integritas seed `master_jra`: jumlah >= 150 seri, seluruh 12 grup Fasilitatif (`PR,KS,KU,PL,ADM,HM,HK,KP,DL,OT,PS,DI`) dan 7 grup Substantif (`KBJ,OPS,KSG,KOM,SP,BNG,BNP`) ada, `kode_seri` unik, tidak ada `nasib_akhir` / `retensi_aktif_pemicu` di luar ENUM.
  - Uji `MasterJraModel` CRUD + `findByKodeAndKategori('KP.05', 'Cuti')` mengembalikan >= 3 seri dan `findByKodeAndKategori('KSG.02.01', 'Surat Perintah')` mengembalikan aturan cocok.
  - Uji `PdfPageCounter::countPages()` pada PDF 1 halaman, PDF 3 halaman (dibangkitkan memakai `\FPDF`), serta PDF rusak/non-PDF/path kosong (Review Focus #1: fallback aman mengembalikan `>= 1` tanpa melempar exception).
  - Uji `AppSettingModel::update()` & `get()` menyimpan dan membaca 13 kolom baru (casting `int` untuk `arsip_ttd_*_pegawai_id`, `aski_jumlah_*`; `null` jika kosong) lalu restore nilai semula.
  - Uji `id_doc=709` sudah memiliki `id_berkas` valid (non-null) pasca migrasi dan tidak ada data pribadi ter-*hardcode* di `app_settings` defaults.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (missing tables / `MasterJraModel` / `PdfPageCounter`).

- [ ] **Step 3: Implement `016_add_jra_pemberkasan_aski.php` & `017_seed_jra_ped1_2020.php`**
  - `016`: DDL persis Bagian 5.1–5.8 spec (semua `InnoDB` `utf8mb4_unicode_ci`), cek `INFORMATION_SCHEMA.COLUMNS`/`STATISTICS`/`TABLE_CONSTRAINTS` agar idempoten saat dijalankan ulang; backfill `documents` dengan `id_berkas IS NULL` ke `arsip_berkas` (1 berkas per dokumen, hitung `jumlah_lembar` bila PDF fisik ada di `uploads/doc_asli/`). Tanpa *hardcode* nama/HP pegawai pada kolom `app_settings`.
  - `017`: Ekstrak seluruh seri Fasilitatif (12 bidang) dan Substantif (7 bidang) dari `/Users/irfandydk/.gemini/antigravity/brain/596b13da-6a5e-4d87-874f-f591f9894ec0/.user_uploaded/media_1798528183537_755c8fe5.pdf` ke dalam array PHP statis dengan `INSERT ... ON DUPLICATE KEY UPDATE`; petakan `kode_klasifikasi` ke kode eksisting di `klasifikasi_arsip` (NULL bila tidak ada padanan); salin PDF acuan ke `uploads/acuan_keuangan/` dan registrasikan ke `keuangan_dokumen_acuan` (`modul='master_jra'`) hanya bila berkas sumber lokal ada; sinkronkan `id_jra` dan retensi awal pada berkas hasil backfill.

- [ ] **Step 4: Implement `models/MasterJraModel.php`, `services/PdfPageCounter.php`, dan perluas `models/AppSettingModel.php` & `models/DokumenAcuanModel.php`**
  - `PdfPageCounter::countPages(string $absPath): int` memakai `\setasign\Fpdi\Fpdi::setSourceFile($absPath)` dalam `try/catch`, fallback `preg_match_all('/\/Type\s*\/Page[^s]/', ...)`, lalu minimum `1`.
  - `MasterJraModel` memakai PDO prepared statements dan validasi ENUM ketat (`InvalidArgumentException` pada input tidak valid).
  - `DokumenAcuanModel`: tambah `public const MODUL_MASTER_JRA = 'master_jra';` ke `MODUL_LIST`.
  - `AppSettingModel`: tambah 13 kolom sesuai Bagian 5.7 spec ke `ALLOWED_COLUMNS` dan `$defaults` (`aski_narahubung_nama` = `''`, `aski_narahubung_hp` = `''`, `arsip_ttd_*_pegawai_id` = `null`).

- [ ] **Step 5: Run migration twice (idempotency) & run Phase 1 test**
  - Run: `php database/migrate.php && php database/migrate.php && php tests/test_jra_pemberkasan_aski.php`
  - Expected: `0 migrations pending.` on second run, Phase 1 PASS.

- [ ] **Step 6: Commit**
  - `git add database/migrations/016_add_jra_pemberkasan_aski.php database/migrations/017_seed_jra_ped1_2020.php models/MasterJraModel.php services/PdfPageCounter.php models/AppSettingModel.php models/DokumenAcuanModel.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): add JRA PED-1/2020 schema, seed, MasterJraModel, and PdfPageCounter"`

---

### Task 2: Mesin Retensi 3-Tahap (`JraRetentionService`), `ArsipBerkasModel`, & Pembaruan `RetentionService` + `DocumentModel`

**Files:**
- Create: `services/JraRetentionService.php`
- Create: `models/ArsipBerkasModel.php`
- Modify: `services/RetentionService.php`
- Modify: `models/DocumentModel.php`
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 2)

**Interfaces:**
- Consumes: `MasterJraModel`, `RetentionService::todayWita()`, `DateHelper::formatIndo()`, tabel `arsip_berkas`, `documents`, `klasifikasi_arsip`.
- Produces:
  - `JraRetentionService`:
    - `public const EVENT_TRIGGERS = ['selama_berlaku', 'setelah_tidak_berlaku', 'setelah_selesai_tindak_lanjut', 'setelah_diperbarui', 'setelah_berhenti_pensiun'];`
    - `public static function isEventTrigger(string $pemicu): bool`
    - `public function recommend(string $kodeKlas, string $kategori = '', ?string $tglDasar = null): array` → `['candidates' => array, 'default' => ?array, 'dates' => array]`
    - `public static function computeDates(array $rule, string $tglDasar, string $statusBerkas = 'terbuka', ?string $tglTutup = null): array` → `['tgl_akhir_aktif' => ?string, 'tgl_akhir_inaktif' => ?string, 'nasib_akhir' => string]`
    - `public static function formatUraianInformasi(array $docData, array $settings): string`
  - `ArsipBerkasModel`:
    - `public const OFFICIAL_GROUP_ORDER = ['PR' => 'PERENCANAAN', ..., 'BNP' => 'BINA POTENSI'];` (18 grup persis Bagian 6.1 spec)
    - `public const SKKAAD_RANK = ['Biasa' => 1, 'Terbatas' => 2, 'Rahasia' => 3, 'Sangat Rahasia' => 4];`
    - `all(array $filters = []): array` (terurut menurut `OFFICIAL_GROUP_ORDER`, lalu grup kustom alfabetis, lalu `no_berkas ASC`)
    - `find(int $id): ?array`, `findWithItems(int $id): ?array`
    - `create(array $data, int $userId): int`, `update(int $id, array $data): bool`, `delete(int $id): bool` (tolak hapus jika masih ada item)
    - `nextNoBerkas(PDO $db, int $tahun, string $grupPrimer): int`
    - `tutupBerkas(int $id, string $tglTutup): bool`, `bukaBerkas(int $id): bool`
    - `assignDoc(int $idBerkas, int $idDoc): bool`, `removeDoc(int $idDoc): bool`
    - `reorderItems(int $idBerkas, array $orderedDocIds): bool`
    - `renumberGroup(int $tahun, string $grupPrimer): int` (transaksi + *2-phase offset update* `no_berkas + 1000000`)
    - `recalculateMeta(PDO $db, int $idBerkas): void` (hitung ulang `kurun_waktu_awal/akhir`, `skkaad` turun/naik sesuai item tersisa, `is_vital`, `no_item_arsip`, `tgl_akhir_aktif` dari `MAX(tgl_surat)` untuk non-event, sinkronisasi ke `documents`)
    - `setPenyusutan(int $id, string $newStatus, ?string $catatan = null): bool` (tolak `'musnah'` kecuali `tgl_akhir_inaktif !== null && tgl_akhir_inaktif < todayWita() && nasib_akhir === 'musnah'`; tanpa menghapus PDF fisik)
    - `purgeMusnahFiles(int $id): int` (khusus berkas berstatus `'musnah'`; hapus file fisik via `DocumentModel::safeUnlinkDocFiles()` dan set `file_path = NULL` sebagai jejak audit)
    - `searchPaginated(array $params): array` → `['items' => array, 'total' => int, 'page' => int, 'per_page' => int]`
    - `listUnfiledDocs(array $filters = []): array`
  - `RetentionService`:
    - `syncExpired(): int` (berkas `aktif` dengan `tgl_akhir_aktif IS NOT NULL AND tgl_akhir_aktif < todayWita()` pindah ke `'inaktif'` + sinkronkan item; berkas terbuka `tgl_akhir_aktif IS NULL` **tidak pernah** pindah otomatis; dokumen lepas tetap pakai `tgl_retensi < todayWita()`)
    - `extendRetention(int $idDoc, string $opsi): bool` (propagasi ke `arsip_berkas` induk bila `id_berkas` terisi, lalu sinkronkan item saudara)
    - `public static function displayStatusMeta(array $row): array` → `['code' => 'menunggu_tutup'|'aktif'|'inaktif'|'permanen'|'musnah', 'label' => string, 'tone' => string]`
  - `DocumentModel`:
    - `createFromPenomoran()`, `createSuratMasuk()`, `update()` mendukung field opsional `uraian_informasi`, `jumlah_lembar`, `media_arsip`, `skkaad`, `is_vital`, `id_jra`, `tgl_retensi_inaktif`, `nasib_akhir`; otomatis set `visibility = 'private'` saat `skkaad IN ('Rahasia','Sangat Rahasia')` (kecuali override eksplisit); Mode 1 tetap mengunci `kode_klasifikasi` ke `penomoran_surat`.
    - `listForSppdSelect(bool $onlyPublicOrSp = false, bool $onlySprin = false): array` menyaring keluar `skkaad IN ('Rahasia','Sangat Rahasia')` saat `$onlyPublicOrSp === true`.

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 2 tests**
  - Uji `JraRetentionService::computeDates()` untuk `sejak_diciptakan`, `setelah_ta_berakhir` (harus `YYYY-12-31`), `selama_berlaku` saat `terbuka` (`NULL`) & saat `tertutup` (`tgl_tutup`), serta `setelah_tidak_berlaku` + `retensi_inaktif_tahun`.
  - Uji `formatUraianInformasi()` untuk `Surat Masuk`, `Surat Perintah`, dan `Surat Keluar`.
  - Uji **Review Focus #2**: berkas terbuka `selama_berlaku` (`tgl_akhir_aktif = NULL`) tidak dipindahkan oleh `RetentionService::syncExpired()` dan `displayStatusMeta()` mengembalikan `code='menunggu_tutup'`, bukan `'permanen'`.
  - Uji **Review Focus #3**: berkas berisi 1 item `Biasa` + 1 item `Rahasia` (`skkaad` berkas naik ke `Rahasia`); setelah item `Rahasia` dipindah/dilepas, `arsip_berkas.skkaad` turun kembali ke `Biasa`, `kurun_waktu_awal/akhir` & `no_item_arsip` & `tgl_akhir_aktif` (dari `MAX(tgl_surat)`) dihitung ulang tepat.
  - Uji **Review Focus #4**: `renumberGroup()` pada grup bernomor rapat `1,2,3` setelah hapus nomor `2` menghasilkan `1,2` tanpa error duplikat; `update()` memindahkan berkas dari `PR` ke `KU` mengalokasikan `no_berkas` baru di `KU` tanpa konflik `UNIQUE KEY`.
  - Uji `berkas_delete` ditolak saat berkas masih berisi item; uji `setPenyusutan($id, 'musnah')` ditolak saat `tgl_akhir_inaktif` belum lewat atau `nasib_akhir !== 'musnah'`, dan berhasil saat memenuhi syarat **tanpa** menghapus PDF fisik; uji `purgeMusnahFiles()` menghapus PDF temp fisik hanya pada status `'musnah'`.
  - Uji `extendRetention()` pada dokumen terberkas merambat ke berkas induk dan saudara.
  - Uji `listForSppdSelect(true, true)` mengecualikan `Surat Perintah` berlabel `Rahasia`/`Sangat Rahasia`.
  - Semua record test dibersihkan pada blok `finally`.

- [ ] **Step 2: Run test to verify Phase 2 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (`JraRetentionService` / `ArsipBerkasModel` not found).

- [ ] **Step 3: Implement `services/JraRetentionService.php`, `models/ArsipBerkasModel.php`, and update `services/RetentionService.php` & `models/DocumentModel.php`**
  - Terapkan seluruh signature dan aturan di blok `Interfaces` di atas.

- [ ] **Step 4: Run test & existing arsip retention suite**
  - Run: `php tests/test_jra_pemberkasan_aski.php && php tests/test_arsip_retention_laporan.php`
  - Expected: PASS keduanya tanpa regresi.

- [ ] **Step 5: Commit**
  - `git add services/JraRetentionService.php models/ArsipBerkasModel.php services/RetentionService.php models/DocumentModel.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): add 3-stage JRA retention engine and ArsipBerkasModel"`

---

### Task 3: Penegakan Keamanan SKKAAD (`FileViewController`, `TtdQrController`, `SppdModel`, `DokumenAcuanController`) & Modul Layanan Arsip (`ArsipLayananModel`, `ArsipLayananController`, View)

**Files:**
- Create: `models/ArsipLayananModel.php`
- Create: `controllers/ArsipLayananController.php`
- Create: `views/arsip/layanan.php`
- Modify: `controllers/FileViewController.php`
- Modify: `controllers/TtdQrController.php`
- Modify: `views/auth/validasi_qr.php`
- Modify: `models/SppdModel.php` (validasi `id_doc` sekitar baris 811–823)
- Modify: `controllers/DokumenAcuanController.php`
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 3)

**Interfaces:**
- Consumes: `DocumentModel`, `ArsipBerkasModel`, `DokumenAcuanModel::MODUL_MASTER_JRA`, `AuthHelper`, `CsrfHelper`.
- Produces:
  - `ArsipLayananModel`:
    - `list(array $filters = []): array`
    - `create(array $data, int $userId): int`
    - `markReturned(int $id, string $tglKembali): bool`
    - `delete(int $id): bool`
    - `logDigitalAccess(int $idDoc, int $userId, string $namaUser): void` (dedup per `jenis_layanan='akses_digital'`, `id_user_akses`, `id_doc`, `tgl_pinjam=todayWita()`)
    - `searchPegawaiMinimal(string $q, int $page = 1, int $perPage = 10): array` (HANYA kolom `id_pegawai, nama_lengkap, nip, pangkat_golongan, jabatan, unit_kerja` — tanpa `no_rekening`, `nama_bank`, `tanggal_lahir`, `no_hp`)
  - `ArsipLayananController`: `index()`, `store()`, `kembalikan()`, `delete()`, `searchPegawaiApi()`.
  - `FileViewController::authorizeDocument()`: tolak hash QR publik (`return false` / `403`) bila `skkaad IN ('Rahasia', 'Sangat Rahasia')`; `resolveSafePath`/`serve` cek RBAC per `modul` untuk `acuan_keuangan` (`master_jra` → `['administrator', 'admin']`; `master_sbu`/`master_mak` → `['administrator', 'keuangan']`); catat `ArsipLayananModel::logDigitalAccess()` hanya saat `$user !== null && $hash === '' && $scope === 'doc'` (tidak mencatat QR anonim maupun bulk ZIP).

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 3 tests**
  - Uji `FileViewController::authorizeDocument()` mengembalikan `false` untuk hash QR valid jika `skkaad='Rahasia'` atau `'Sangat Rahasia'`, dan tetap `true` untuk `'Biasa'`/`'Terbatas'`.
  - Uji `TtdQrController::validasi()` pada dokumen `Rahasia` merender status valid dengan nomor/tanggal terbatas tanpa URL `file_view` preview/download dan menampilkan keterangan dokumen rahasia.
  - Uji `SppdModel` menolak penautan `Surat Perintah` berlabel `Rahasia`/`Sangat Rahasia` oleh role `keuangan` dengan exception code `403`.
  - Uji `FileViewController` & `DokumenAcuanController` mengizinkan `admin` pada `master_jra` tetapi menolak (`403`) pada `master_sbu`/`master_mak`, dan menolak `keuangan` pada `master_jra`.
  - Uji `ArsipLayananModel::searchPegawaiMinimal()` tidak mengandung key `no_rekening`, `nama_bank`, `tanggal_lahir`, atau `no_hp`.
  - Uji `ArsipLayananModel` CRUD (`create`, `markReturned`, `delete`) dan `logDigitalAccess()` 2× di hari yang sama hanya menghasilkan 1 baris di `arsip_layanan`.

- [ ] **Step 2: Run test to verify Phase 3 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (SKKAAD guards & `ArsipLayananModel` missing).

- [ ] **Step 3: Implement SKKAAD guards across `FileViewController`, `TtdQrController`, `views/auth/validasi_qr.php`, `SppdModel`, `DokumenAcuanController`**
  - Update query `SELECT` di `FileViewController` agar menyertakan kolom `skkaad` pada `documents` dan `modul` pada `keuangan_dokumen_acuan`.
  - Update `TtdQrController::validasi()` agar mengosongkan `$previewUrl` dan `$downloadUrl` serta mengirim `$isClassified = true` bila `skkaad IN ('Rahasia', 'Sangat Rahasia')`; sesuaikan `views/auth/validasi_qr.php`.
  - Update `SppdModel` baris 811–823 agar menyertakan `skkaad` dan menolak `Rahasia`/`Sangat Rahasia` saat `$restrictDocVisibility` bernilai `true`.
  - Update `DokumenAcuanController` untuk RBAC per modul dan redirect `?page=master_kategori&tab=jra` saat `modul === 'master_jra'`.

- [ ] **Step 4: Implement `models/ArsipLayananModel.php`, `controllers/ArsipLayananController.php`, & `views/arsip/layanan.php`**
  - `views/arsip/layanan.php`: DataTable Pro daftar layanan, filter jenis/status/tahun, modal catat peminjaman fisik/salinan dengan pemilih modal JS Berkas (`api=berkas_search`) dan pemilih modal JS Pegawai (`api=pegawai_search_arsip` + opsi input eksternal manual), tombol `Tandai Kembali` dan `Hapus` (konfirmasi SweetAlert2).

- [ ] **Step 5: Run tests (Phase 3 + existing security/QR/SPPD suites)**
  - Run: `php tests/test_jra_pemberkasan_aski.php && php tests/test_auth_rbac_csrf_fileview.php && php tests/test_ttd_qr_and_pdf_tools.php && php tests/test_security_audit.php`
  - Expected: PASS seluruhnya.

- [ ] **Step 6: Commit**
  - `git add models/ArsipLayananModel.php controllers/ArsipLayananController.php views/arsip/layanan.php controllers/FileViewController.php controllers/TtdQrController.php views/auth/validasi_qr.php models/SppdModel.php controllers/DokumenAcuanController.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): enforce SKKAAD security policy and add Arsip Layanan module"`

---

### Task 4: Master JRA UI (`MasterJraController`, Tab 3 di `master_kategori.php` + Acuan PDF PED-1/2020) & Pengaturan Profil Arsip/ASKI

**Files:**
- Create: `controllers/MasterJraController.php`
- Modify: `controllers/MasterKategoriController.php`
- Modify: `views/admin/master_kategori.php`
- Modify: `controllers/SettingController.php`
- Modify: `views/admin/pengaturan.php`
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 4)

**Interfaces:**
- Consumes: `MasterJraModel`, `JraRetentionService`, `DokumenAcuanModel::listByModul(MODUL_MASTER_JRA)`, `KlasifikasiModel`, `AppSettingModel`, `ArsipLayananModel::searchPegawaiMinimal`.
- Produces:
  - `MasterJraController`: `store()`, `update()`, `delete()`, `recommendApi()` (GET `kode_klasifikasi`, `kategori`, `tgl_surat` → JSON `{ok, candidates, default, dates}`).
  - `MasterKategoriController::index()` mendukung `tab=jra` (`$jraList`, `$acuanJraList`); method baru `searchKlasifikasiApi()` (GET `q`, `grup`, `page`, `per_page` → JSON `{ok, items, total, page, per_page}`).
  - `SettingController::update()` menyimpan 13 kolom baru `arsip_*` & `aski_*`.

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 4 tests**
  - Uji `MasterJraController::recommendApi()` mengembalikan JSON valid dengan `candidates`, `default`, `dates` untuk `KP.05` & `KSG.02.01`.
  - Uji `MasterKategoriController::searchKlasifikasiApi()` mendukung filter `grup='PR'`, pencarian `q`, dan pagination.
  - Uji `MasterJraModel` penolakan hapus bila `isReferenced($id) === true`.
  - Uji `SettingController` menyimpan & memuat ulang field profil arsip, 3 default penandatangan, dan metadata ASKI.

- [ ] **Step 2: Run test to verify Phase 4 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (`MasterJraController` / `searchKlasifikasiApi` missing).

- [ ] **Step 3: Implement `controllers/MasterJraController.php` dan update `MasterKategoriController.php` + `views/admin/master_kategori.php`**
  - Tab 3 `Jadwal Retensi (JRA)` memuat:
    - Panel **Dokumen Acuan Resmi PDF PED-1/2020** (unggah PDF `modul='master_jra'` via `?action=acuan_upload`, modal pratinjau `<iframe>` PDF via `file_view&scope=acuan_keuangan&id=...`, hapus dengan SweetAlert2).
    - DataTable Pro seluruh seri JRA (filter `jenis_jra`, `grup_primer`, `nasib_akhir`, pencarian cepat).
    - Modal `<dialog>` Tambah/Edit Seri JRA dengan modal pencarian Kode Klasifikasi.

- [ ] **Step 4: Update `controllers/SettingController.php` & `views/admin/pengaturan.php`**
  - Tambah bagian **Profil Arsip, Penandatangan Default, & Data Umum ASKI** (gunakan modal pencarian pegawai `pegawai_search_arsip` untuk 3 penandatangan: Menyetujui/Kasubag Umum, Petugas Arsip, Mengetahui/Kepala Kantor — dilengkapi fallback teks ke `nama_pimpinan` bila kosong).

- [ ] **Step 5: Run tests**
  - Run: `php tests/test_jra_pemberkasan_aski.php && php tests/test_admin_master_and_backup.php`
  - Expected: PASS seluruhnya.

- [ ] **Step 6: Commit**
  - `git add controllers/MasterJraController.php controllers/MasterKategoriController.php views/admin/master_kategori.php controllers/SettingController.php views/admin/pengaturan.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): add Master JRA tab, PED-1/2020 reference viewer, and ASKI settings"`

---

### Task 5: Integrasi Input Arsip, Edit Dokumen, Kelola Berkas, Arsip Aktif & Inaktif + `assets/js/arsip_pemberkasan.js`

**Files:**
- Create: `controllers/ArsipBerkasController.php`
- Create: `views/arsip/berkas_list.php`
- Create: `views/arsip/berkas_detail.php`
- Create: `assets/js/arsip_pemberkasan.js`
- Modify: `controllers/ArsipController.php`
- Modify: `views/arsip/input_arsip.php`
- Modify: `views/arsip/edit.php`
- Modify: `views/arsip/list.php`
- Modify: `views/arsip/aktif.php`
- Modify: `views/arsip/inaktif.php`
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 5)

**Interfaces:**
- Consumes: `ArsipBerkasModel`, `JraRetentionService`, `PdfPageCounter`, `RetentionService::displayStatusMeta()`, `DocumentModel`, `api=jra_recommend`, `api=berkas_search`, `api=klasifikasi_search`, `api=pegawai_search_arsip`.
- Produces:
  - `ArsipBerkasController`: `index()`, `detail()`, `store()`, `update()`, `delete()`, `tutup()`, `buka()`, `assignDoc()`, `removeDoc()`, `reorderItems()`, `renumber()`, `setPenyusutan()`, `purgeFiles()` (`action=berkas_purge_files`, khusus `['administrator']`!), `searchApi()`.
  - `assets/js/arsip_pemberkasan.js`: helper global `window.SarsipModals` (modal Klasifikasi, Berkas, Pegawai minimal dengan search + filter + pagination), live rekomendasi JRA, live preview *Uraian Informasi Arsip*.

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 5 tests**
  - Uji `ArsipController::store()` Mode 1 (internal) mengunci `kode_klasifikasi` dari `penomoran_surat`, mengisi `uraian_informasi` baku, menghitung `jumlah_lembar` otomatis lewat `PdfPageCounter` saat kosong/`0` (dan menghormati angka manual `> 0`), serta otomatis membuat berkas baru / menggabung ke berkas yang ada.
  - Uji `ArsipController::store()` Mode 2 (surat masuk) dengan pemilihan klasifikasi + SKKAAD `Rahasia` otomatis menyetel `visibility='private'`.
  - Uji `ArsipBerkasController::purgeFiles()` menolak role `admin` (`HTTP 403`) dan mengizinkan `administrator` pada berkas berstatus `'musnah'`.
  - Uji rendering `views/arsip/aktif.php` & `views/arsip/edit.php` menampilkan `"Menunggu tutup berkas"` (bukan `"Permanen"`) untuk berkas terbuka berbasis event (Review Focus #2).
  - Uji rendering `views/arsip/inaktif.php` menampilkan daftar utama berbasis `arsip_berkas` dengan tombol `Musnah` terkunci bila `tgl_akhir_inaktif` belum lewat atau `nasib_akhir !== 'musnah'`.

- [ ] **Step 2: Run test to verify Phase 5 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (`ArsipBerkasController` & new views missing).

- [ ] **Step 3: Implement `assets/js/arsip_pemberkasan.js` & `controllers/ArsipBerkasController.php` + views `berkas_list.php` & `berkas_detail.php`**
  - `berkas_list.php`: 2 tab (`Daftar Berkas` dengan DataTable Pro + filter tahun/grup/status/SKKAAD/vital + aksi `Rapikan Nomor Berkas` + `Tambah Berkas`; dan tab `Belum Diberkaskan` dengan aksi cepat masukkan ke berkas).
  - `berkas_detail.php`: info berkas, aturan JRA & tombol `Tutup Berkas` / `Buka Kembali`, daftar item urut dengan tombol naik/turun (`berkas_reorder_items`), pindah ke berkas lain, lepas item, ubah status penyusutan, dan tombol `Hapus PDF Fisik` (khusus `administrator` saat status `musnah`, konfirmasi ganda SweetAlert2).

- [ ] **Step 4: Update `controllers/ArsipController.php` & `views/arsip/{input_arsip,edit,list,aktif,inaktif}.php`**
  - `input_arsip.php`: ganti `<select>` 179 kode klasifikasi (Mode 2) dengan tombol modal pencarian JS; tampilkan kartu rekomendasi JRA PED-1/2020 (dropdown jika >1 seri); blok radio Pemberkasan (*Buat Berkas Baru* default / *Gabung ke Berkas yang Ada* via modal); blok SKKAAD, Media Arsip, Jumlah Lembar opsional auto-PDF, Arsip Vital, dan *Uraian Informasi Arsip* live.
  - `edit.php`, `list.php`, `aktif.php`: tampilkan info berkas induk, lencana SKKAAD, serta lencana status memakai `RetentionService::displayStatusMeta()`.
  - `inaktif.php`: tabel utama `arsip_berkas` (`inaktif`, `usul_pindah`, `dipindahkan`, `usul_musnah`, `permanen`, `musnah`) dengan lencana tindakan akhir sesuai `nasib_akhir`, tombol `Musnah` terkunci bila belum memenuhi syarat, tombol `Hapus PDF Fisik` khusus `administrator` untuk status `musnah`, plus tab sekunder untuk dokumen lepas warisan (`id_berkas IS NULL`).

- [ ] **Step 5: Run tests**
  - Run: `php tests/test_jra_pemberkasan_aski.php && php tests/test_arsip_retention_laporan.php`
  - Expected: PASS seluruhnya.

- [ ] **Step 6: Commit**
  - `git add controllers/ArsipBerkasController.php views/arsip/berkas_list.php views/arsip/berkas_detail.php assets/js/arsip_pemberkasan.js controllers/ArsipController.php views/arsip/input_arsip.php views/arsip/edit.php views/arsip/list.php views/arsip/aktif.php views/arsip/inaktif.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): integrate pemberkasan, JRA recommendation, and berkas lifecycle UI"`

---

### Task 6: Pemindahan Arsip Inaktif & Word-Canvas SMEAC Berita Acara (`ArsipPemindahanModel`, `ArsipPemindahanController`, `ArsipBaCanvasBuilder`, `ArsipBaWordBuilder`)

**Files:**
- Create: `models/ArsipPemindahanModel.php`
- Create: `controllers/ArsipPemindahanController.php`
- Create: `services/ArsipBaCanvasBuilder.php`
- Create: `services/ArsipBaWordBuilder.php`
- Create: `views/arsip/pemindahan_list.php`
- Create: `views/arsip/pemindahan_detail.php`
- Create: `views/arsip/cetak_lampiran_pemindahan.php`
- Modify: `services/DocumentCanvasService.php`
- Modify: `services/WordExportService.php`
- Modify: `config/routes.php` (routes pemindahan + tambah `'admin'` pada `doc_canvas`, `canvas_export_docx`, `canvas_save`, `canvas_reset`)
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 6)

**Interfaces:**
- Consumes: `ArsipBerkasModel`, `DocumentCanvasService`, `WordExportService`, `AppSettingModel`, `ArsipLayananModel::searchPegawaiMinimal`.
- Produces:
  - `ArsipPemindahanModel`: `all()`, `find(int $id): ?array`, `findWithBerkas(int $id): ?array`, `create(array $data, array $berkasIds, int $userId): int`, `update(int $id, array $data, array $berkasIds): bool`, `sahkan(int $id): bool`, `delete(int $id): bool`, `listEligibleBerkas(int $excludePemindahanId = 0): array`.
  - `doc_type = 'arsip_ba_pemindahan'` di `DocumentCanvasService` (`allowedRolesForDoc` → `['administrator', 'admin']`) dan `WordExportService`.
  - `ArsipBaCanvasBuilder::build(int $idPemindahan, array $settings, PDO $pdo): array`.
  - `ArsipBaWordBuilder::build(PhpWord $phpWord, array $doc, string $fontName, float $fontSize, float $lineHeight): void`.

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 6 tests**
  - Uji hanya berkas `inaktif`/`usul_pindah` yang bisa masuk BA; 1 berkas tidak bisa masuk 2 BA aktif sekaligus.
  - Uji `draft` dapat diedit/dihapus (mengembalikan berkas ke `inaktif` dan melepas `id_pemindahan`); setelah `sahkan()`, BA terkunci dari edit/hapus dan berkas menjadi `dipindahkan`.
  - Uji `DocumentCanvasService::resolve('arsip_ba_pemindahan', $id)` mengembalikan struktur valid dengan KOP resmi, identitas Pihak Pertama & Kedua, ringkasan jumlah berkas & kurun waktu.
  - Uji `WordExportService::exportDocx()` menghasilkan file `.docx` valid (terbuka via `ZipArchive`, berisi `word/document.xml`).
  - Uji RBAC `DocumentCanvasService::allowedRolesForDoc()`: `'admin'` **hanya** boleh `'arsip_ba_pemindahan'`, ditolak pada `'cuti'` dan `'sppd_*'`; `'keuangan'` & `'kepegawaian'` ditolak pada `'arsip_ba_pemindahan'`.

- [ ] **Step 2: Run test to verify Phase 6 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (`ArsipPemindahanModel` / `arsip_ba_pemindahan` missing).

- [ ] **Step 3: Implement `models/ArsipPemindahanModel.php`, `services/ArsipBaCanvasBuilder.php`, `services/ArsipBaWordBuilder.php`, & register in `DocumentCanvasService` + `WordExportService`**
  - `ArsipBaCanvasBuilder`: A4 Portrait, KOP surat resmi murni, redaksi resmi PP 28/2012 & Perka ANRI, blok tanda tangan rata kiri sesuai standar `sarsip`.
  - `ArsipBaWordBuilder`: konsisten dengan pratinjau Word-Canvas (memakai `DocStyleHelper` dan KOP resmi murni tanpa fill warna pada tabel).

- [ ] **Step 4: Implement `controllers/ArsipPemindahanController.php`, views (`pemindahan_list.php`, `pemindahan_detail.php`, `cetak_lampiran_pemindahan.php`), & register routes in `config/routes.php`**
  - Catatan: method `exportXlsx()` (`action=export_pemindahan_xlsx`) pada `ArsipPemindahanController` memanggil `ArsipExcelExportService::buildLampiranPemindahan()` yang diimplementasikan pada Task 7 (untuk Task 6 cukup delegasikan bila kelas sudah tersedia atau selesaikan *wiring* pada Task 7; tes Task 6 menguji Model/Canvas/Word/RBAC).

- [ ] **Step 5: Run tests (Phase 6 + existing canvas suite)**
  - Run: `php tests/test_jra_pemberkasan_aski.php && php tests/test_doc_canvas_engine.php`
  - Expected: PASS seluruhnya.

- [ ] **Step 6: Commit**
  - `git add models/ArsipPemindahanModel.php controllers/ArsipPemindahanController.php services/ArsipBaCanvasBuilder.php services/ArsipBaWordBuilder.php views/arsip/pemindahan_list.php views/arsip/pemindahan_detail.php views/arsip/cetak_lampiran_pemindahan.php services/DocumentCanvasService.php services/WordExportService.php config/routes.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): add inactive archive transfer and SMEAC BA Pemindahan"`

---

### Task 7: Generator Excel Native (`SimpleXlsxBuilder`), Ekspor Excel Arsip (`ArsipExcelExportService`), & Mesin Rekap ASKI (`AskiReportService`)

**Files:**
- Create: `services/SimpleXlsxBuilder.php`
- Create: `services/ArsipExcelExportService.php`
- Create: `services/AskiReportService.php`
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 7)

**Interfaces:**
- Consumes: `ZipArchive`, `ArsipBerkasModel::OFFICIAL_GROUP_ORDER`, `ArsipBerkasModel::all()`, `ArsipPemindahanModel::findWithBerkas()`, `AppSettingModel`, `arsip_layanan`, `documents`.
- Produces:
  - `SimpleXlsxBuilder`:
    - `addSheet(string $name, array $options = []): int` (options: `colWidths`, `landscape`, `paperSize` default A4 `9`, `fitToWidth`, `fitToHeight`, `printTitles`, `merges`)
    - `setRow(int $sheetIdx, int $row1Based, array $cells, ?float $height = null): void` (tiap cell: scalar atau `['v' => mixed, 's' => string, 't' => 's'|'n']`)
    - `addMerge(int $sheetIdx, string $range): void` (mis. `'A5:A7'`)
    - `save(string $outputPath): void`
    - `streamDownload(string $filename): void`
  - `ArsipExcelExportService`:
    - `buildDaftarBerkas(array $groups, array $meta, array $signers, int $tahun, string $outputPath): void` (8 kolom, tanpa fill warna, tanpa KOP, 3 blok TTD)
    - `buildDaftarIsiBerkas(array $groups, array $meta, array $signers, int $tahun, string $outputPath): void` (12 kolom, vertical `mergeCells` pada kolom A..E per berkas multi-item, tanpa fill warna)
    - `buildRekapAski(array $askiReport, string $outputPath): void` (3 sheet: `DATA UMUM`, `INDIKATOR KESIAPAN`, `DAFTAR ARSIP VITAL`)
    - `buildLampiranPemindahan(array $pemindahan, array $groups, array $meta, string $outputPath): void`
  - `AskiReportService::build(int $tahun): array` → `['tahun', 'data_umum' (15 items), 'indikator', 'overdue_aktif', 'event_terbuka', 'arsip_vital_list', 'arsip_terjaga_list']`

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 7 tests**
  - Uji **Review Focus #5**: judul/uraian berisi `Rapat & Koordinasi <TA> "2026"\nBaris 2` pada `ArsipExcelExportService::buildDaftarIsiBerkas()` dengan 1 berkas berisi 3 item → buka ulang `.xlsx` via `ZipArchive`, pastikan seluruh XML (`[Content_Types].xml`, `xl/workbook.xml`, `xl/styles.xml`, `xl/sharedStrings.xml`, `xl/worksheets/sheet1.xml`) lulus `DOMDocument::loadXML()`, terdapat `mergeCell` vertikal 3 baris pada kolom `A..E`, dan teks ter-*escape* utuh.
  - Uji `AskiReportService::build()` menghitung 15 butir `DATA UMUM`: butir 7, 8, 10 kumulatif lintas tahun atas berkas `aktif`; butir 9 memakai *rolling 365 hari* untuk tahun berjalan dan tahun kalender penuh untuk tahun lampau dengan deduplikasi pengguna unik + rincian fisik vs digital.
  - Uji `ArsipExcelExportService::buildRekapAski()` menghasilkan 3 sheet valid (`DATA UMUM`, `INDIKATOR KESIAPAN`, `DAFTAR ARSIP VITAL`).

- [ ] **Step 2: Run test to verify Phase 7 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (`SimpleXlsxBuilder` / `AskiReportService` missing).

- [ ] **Step 3: Implement `services/SimpleXlsxBuilder.php`, `services/ArsipExcelExportService.php`, & `services/AskiReportService.php`**
  - Sanitasi karakter kontrol XML ilegal (`[\x00-\x08\x0B\x0C\x0E-\x1F]`) dan `htmlspecialchars(..., ENT_XML1 | ENT_QUOTES, 'UTF-8')` di `SimpleXlsxBuilder`.
  - Gaya border hitam tipis, teks grup putih polos bold (tanpa fill warna), `wrapText=1`, `landscape` A4 (`orientation="landscape" paperSize="9"`), `fitToWidth="1" fitToHeight="0"`.

- [ ] **Step 4: Run test**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: Phase 7 PASS.

- [ ] **Step 5: Commit**
  - `git add services/SimpleXlsxBuilder.php services/ArsipExcelExportService.php services/AskiReportService.php tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): add native SimpleXlsxBuilder, Excel exporters, and AskiReportService"`

---

### Task 8: Pusat Laporan Arsip 4-Tab, Cetak Daftar Berkas / Daftar Isi Berkas / Rekap ASKI, Rute Lengkap & Sidebar

**Files:**
- Create: `views/arsip/cetak_daftar_berkas.php`
- Create: `views/arsip/cetak_daftar_isi_berkas.php`
- Create: `views/arsip/cetak_rekap_aski.php`
- Modify: `controllers/LaporanArsipController.php`
- Modify: `views/arsip/laporan.php`
- Modify: `config/routes.php`
- Modify: `views/components/sidebar.php`
- Test: `tests/test_jra_pemberkasan_aski.php` (extend Phase 8)

**Interfaces:**
- Consumes: `ArsipBerkasModel`, `ArsipExcelExportService`, `AskiReportService`, `AppSettingModel`, `ArsipLayananModel::searchPegawaiMinimal`, `ArsipPemindahanController::exportXlsx()`.
- Produces:
  - `LaporanArsipController`: 4 tab (`daftar_berkas`, `daftar_isi`, `aski`, `periode` / `tahunan`), `cetakDaftarBerkas()`, `cetakDaftarIsiBerkas()`, `cetakRekapAski()`, `exportDaftarBerkasXlsx()`, `exportDaftarIsiBerkasXlsx()`, `exportRekapAskiXlsx()`.
  - Seluruh rute `page`, `action`, `api` di `config/routes.php` sesuai Bagian 7.2 spec (termasuk `api=jra_recommend`, `api=berkas_search`, `api=klasifikasi_search`, `api=pegawai_search_arsip`).
  - Navigasi sidebar: tambah `Kelola Berkas`, `Layanan Arsip`, `Pemindahan Inaktif`, ubah label `Master Kategori` → `Kategori & JRA`, tambah `childPageMap` untuk `arsip_berkas_detail`, `arsip_pemindahan_detail`, dan `doc_canvas?doc_type=arsip_ba_pemindahan`.

- [ ] **Step 1: Extend `tests/test_jra_pemberkasan_aski.php` with failing Phase 8 tests**
  - Uji render `cetak_daftar_berkas.php`: memuat judul `DAFTAR BERKAS TAHUN {Y}`, 4 baris metadata kiri atas, 8 kolom bernomor `(1)`..`(8)`, **TIDAK memuat** KOP surat Basarnas, **TIDAK memuat** class fill warna pada baris grup/data, urutan grup sesuai `OFFICIAL_GROUP_ORDER`, dan 3 blok penandatangan (`Menyetujui,`, `Nama Petugas Arsip,`, `Mengetahui,`).
  - Uji render `cetak_daftar_isi_berkas.php`: memuat 12 kolom `(1)`..`(12)`, `rowspan="3"` tepat pada kolom 1..5 untuk berkas 3 item, tanpa KOP Basarnas.
  - Uji render `cetak_rekap_aski.php`: menampilkan ke-15 butir `DATA UMUM` ASKI.
  - Uji matriks RBAC & CSRF menyeluruh di `config/routes.php` untuk ke-4 role (`administrator`, `admin`, `kepegawaian`, `keuangan`) atas seluruh rute baru & diperbarui (`acuan_upload`, `acuan_delete`, `doc_canvas`, `canvas_save`, `canvas_reset`, `canvas_export_docx`, `berkas_purge_files`).

- [ ] **Step 2: Run test to verify Phase 8 fails**
  - Run: `php tests/test_jra_pemberkasan_aski.php`
  - Expected: FAIL (new views/routes/methods missing).

- [ ] **Step 3: Create `cetak_daftar_berkas.php`, `cetak_daftar_isi_berkas.php`, `cetak_rekap_aski.php` & update `LaporanArsipController.php` + `views/arsip/laporan.php`**
  - Pertahankan tab `Laporan Periode & Matriks` eksisting agar nol regresi.
  - Tampilkan banner peringatan apabila masih ada dokumen lepas (`id_berkas IS NULL`) pada tahun laporan terpilih beserta tautan ke `?page=arsip_berkas&tab=unfiled`.
  - Override 3 penandatangan di filter laporan memakai modal pencarian pegawai `pegawai_search_arsip`.

- [ ] **Step 4: Complete `config/routes.php` & `views/components/sidebar.php` (rebuild `assets/css/tailwind.css` jika ada class utility baru)**
  - Pastikan semua route `POST` memakai `'csrf' => true`, dan semua route baru arsip/JRA/ASKI memakai `'roles' => ['administrator', 'admin']` (kecuali `berkas_purge_files` khusus `['administrator']`).

- [ ] **Step 5: Run full new suite + arsip/security regressions**
  - Run: `php tests/test_jra_pemberkasan_aski.php && php tests/test_arsip_retention_laporan.php && php tests/test_auth_rbac_csrf_fileview.php`
  - Expected: PASS seluruhnya.

- [ ] **Step 6: Commit**
  - `git add views/arsip/cetak_daftar_berkas.php views/arsip/cetak_daftar_isi_berkas.php views/arsip/cetak_rekap_aski.php controllers/LaporanArsipController.php views/arsip/laporan.php config/routes.php views/components/sidebar.php assets/css/tailwind.css tests/test_jra_pemberkasan_aski.php && git commit -m "feat(arsip): add Daftar Berkas, Daftar Isi Berkas, ASKI reports, routes, and sidebar"`

---

### Task 9: Regresi Penuh (15/15 Suites), Refresh Graphify, & Verifikasi Browser Chrome Langsung

**Files:**
- Modify: `tests/run_all.php`

**Interfaces:**
- Consumes: Seluruh hasil Task 1–8 dan dev server `http://localhost:8081`.
- Produces: Test suite 15/15 PASS, Graphify terbarukan, bukti verifikasi browser Chrome langsung.

- [ ] **Step 1: Register `test_jra_pemberkasan_aski.php` in `tests/run_all.php`**
  - Tambah `'test_jra_pemberkasan_aski.php'` ke array `$suites`.

- [ ] **Step 2: Run full test suite & verify migration status**
  - Run: `php database/migrate.php && php tests/run_all.php`
  - Expected: `0 migrations pending.` dan `ALL 15 TEST SUITES PASSED.`

- [ ] **Step 3: Refresh Graphify knowledge graph**
  - Run: `graphify update .`
  - Expected: selesai tanpa error (AST updated).

- [ ] **Step 4: Live Chrome QA across roles (`administrator`, `admin`, `keuangan`)**
  - Verifikasi visual & fungsional di `http://localhost:8081`:
    1. Sidebar `administrator` & `admin`: menu `Kelola Berkas`, `Layanan Arsip`, `Pemindahan Inaktif`, `Kategori & JRA`.
    2. `Master Kategori → Tab JRA`: tabel terisi seri PED-1/2020 + pratinjau PDF acuan terbuka normal.
    3. `Input Arsip`: modal pencarian Kode Klasifikasi, rekomendasi JRA live, preview kalimat *Uraian Informasi*, buat berkas baru & gabung berkas.
    4. `Kelola Berkas`: detail berkas, tutup berkas event-based, tab *Belum Diberkaskan*, dark mode rapi.
    5. `Laporan Arsip` (4 tab): pratinjau cetak `Daftar Berkas`, `Daftar Isi Berkas` (tanpa KOP, tanpa fill warna, 3 TTD), `Rekap ASKI UP`, dan unduh `.xlsx` valid.
    6. `Layanan Arsip`: modal pegawai minimal (tanpa rekening/no HP).
    7. `Pemindahan Inaktif`: buat draft → buka editor **Word-Canvas BA Pemindahan** → pratinjau → hapus draft uji (jaga kebersihan data).
    8. `keuangan`: akses ke `?page=arsip_berkas` / `?page=master_jra` mendapat `HTTP 403`.
    9. `admin`: akses ke `?page=doc_canvas&doc_type=cuti` mendapat `HTTP 403`.

- [ ] **Step 5: Commit `tests/run_all.php` (dan perbaiki jika ada temuan QA lalu commit ulang)**
  - `git add tests/run_all.php && git commit -m "test: register JRA, pemberkasan, and ASKI UP suite in run_all"`
  - Verifikasi `git status -s` bersih (tidak ada file uji tertinggal) dan data real `id_doc=709` tetap utuh.
