# Desain Penyesuaian Pengelola Keuangan (E-SPPD)

**Tanggal:** 2026-12-25  
**Status:** Disetujui pengguna  
**Basis Commit:** `195dac4` (branch `main`, tidak di-push)  
**Dokumen Induk:** [2026-12-25-sarsip-mvc-keuangan-design.md](file:///Users/irfandydk/antigravity/sarsip/docs/superpowers/specs/2026-12-25-sarsip-mvc-keuangan-design.md)  
**Lampiran Referensi:** `IMG_4819.heic` (*Rincian Biaya Perjalanan Dinas*)

---

## 1. Tujuan & Latar Belakang

Menyesuaikan modul **Pengelola Keuangan (E-SPPD)** agar mengikuti alur kerja nyata kantor:
1. Menghapus pembuatan SPRINT/SPT di modul Keuangan karena surat dinas sudah dibuat/diarsipkan oleh Admin — staf Keuangan cukup memilih suratnya (dari gabungan **Arsip Surat** dan **Penomoran Surat** belum terarsip).
2. Menyeragamkan seluruh dokumen Keuangan ke orientasi **A4 Portrait** dengan seluruh blok tanda tangan **rata kiri** (`text-left` / `Alignment::JC_LEFT`).
3. Mengubah form input perjalanan dinas menjadi **Breadcrumbs + Tabs + 4-Step Stepper Wizard**.
4. Menyelaraskan template **Rincian Biaya Perjalanan Dinas** dengan contoh fisik `IMG_4819.heic` beserta input **multi-rute transportasi** per peserta.
5. Mengintegrasikan **SPTJM** langsung dalam siklus perjalanan dinas tanpa tombol generate terpisah: perjalanan bebas diedit oleh `keuangan` hingga status ditetapkan **`Selesai`**, saat itu nomor resmi `KU.006/{URUT}/{BULAN}/{UNIT}-{TAHUN}` otomatis terbit dan mengunci data.

*(Non-goal: tidak mengubah `views/kepegawaian/doc_cuti.php`, tidak mengubah data lama `db_sarsip`, tidak menghapus kolom DB lama `dasar_spt`/`tembusan_spt`/`id_pejabat_spt`, tidak menyentuh `.DS_Store` maupun `uploads/cuti/CUTI_APV_20261003015619_144.pdf`.)*

---

## 2. Rincian Desain 5 Penyesuaian

### 2.1 Tanpa Generator SPRINT (`sppd_spt`) + Pemilih Surat Gabungan
- Menghapus template `views/keuangan/doc_sheets/spt.php`, handler `sppd_spt` di `DocumentCanvasService`, builder `buildSptDocument()` di `WordExportService`, kartu `sppd_spt` di `SppdController::buildDocumentCards()`, serta input `dasar_spt`, `tembusan_spt`, `id_pejabat_spt` dari `sppd_form.php` & `sppd_detail.php`.
- Kolom DB lama `dasar_spt`, `tembusan_spt`, `id_pejabat_spt` tetap ada (nullable) untuk kompatibilitas mundur.
- Step 1 `sppd_form.php` menyediakan dropdown **Pilih Surat Dasar** dengan kotak pencarian cepat berisi 2 `<optgroup>`:
  1. **Arsip Surat (Sudah Diarsipkan Admin)** — dari `documents` (diprioritaskan `Surat Perintah` terlebih dahulu, menampilkan `[Kategori] Nomor — Judul`). Memilih opsi ini mengisi `id_doc` (mengosongkan `id_penomoran`) dan auto-isi `nomor_spt`, `tgl_spt`, `maksud_perjalanan`.
  2. **Penomoran Surat (Belum Diarsipkan)** — dari `penomoran_surat` (`status_terpakai = 'belum'`, non-`Surat Masuk`; saat edit juga menyertakan `id_penomoran` yang sudah terhubung meski statusnya `'sudah'`). Memilih opsi ini mengisi `id_penomoran` (mengosongkan `id_doc`) dan auto-isi `nomor_spt`, `tgl_spt`, `maksud_perjalanan`.
  3. Input manual `nomor_spt` & `tgl_spt` tetap tersedia sebagai fallback darurat.
- Halaman `sppd_detail.php` menampilkan tombol **Lihat PDF Surat Dasar** jika `id_doc` memiliki file PDF. `FileViewController` mengizinkan role `keuangan` membuka file `documents` yang tertaut pada `sppd_perjalanan.id_doc` (tanda tangan static `authorizeDocument()` tetap kompatibel ke belakang dengan parameter opsional `bool $linkedToSppd = false`).

### 2.2 Seluruh Dokumen Keuangan A4 Portrait + TTD Rata Kiri
- Semua dokumen Keuangan wajib **A4 Portrait** (210mm × 297mm / `21.0cm × 29.7cm` di PhpWord, `data-pdf-orientation="portrait"`, tanpa class `is-landscape`, dan `LaporanKeuanganController::cetak()` mengembalikan `'orientation' => 'portrait'`):
  - `sppd_spd_kolektif` (`views/keuangan/doc_sheets/spd_kolektif.php`)
  - `sppd_mandiri` (`views/keuangan/doc_sheets/sppd_mandiri_visum.php`, 2 halaman Portrait)
  - `sppd_uang_saku` (`views/keuangan/doc_sheets/uang_saku.php`)
  - `sppd_rincian_biaya` (`views/keuangan/doc_sheets/rincian_biaya.php`, mode tunggal & Daftar Nominatif Gabungan)
  - `sppd_sptjm` (`views/keuangan/doc_sheets/sptjm.php`)
  - `cetak_laporan` (`views/keuangan/cetak_laporan.php`)
- Semua blok tanda tangan pada seluruh 6 tampilan di atas (termasuk Blok I–V Lembar Visum dan 5 builder PhpWord) wajib menggunakan **rata kiri** (`text-left` / `Alignment::JC_LEFT`). Blok tanda tangan kanan tetap berada di sisi kanan halaman (`flex justify-end` atau kolom kanan `grid-cols-2`), tetapi seluruh baris teks di dalamnya rata kiri mengikuti `IMG_4819.heic`.
- Formulir Cuti (`views/kepegawaian/doc_cuti.php`) tidak diubah.

### 2.3 Form Input Perjalanan Dinas: Breadcrumbs + Tabs + 4-Step Stepper Wizard
`views/keuangan/sppd_form.php` memakai:
- **Breadcrumbs** dinamis (`Keuangan (E-SPPD) / Daftar Perjalanan Dinas / Buat|Edit Perjalanan Dinas`).
- **Tabs + Stepper Wizard** interaktif (`role="tablist"`, `role="tab"`, `role="tabpanel"`, `aria-selected`, `aria-current="step"`, ikon centang `✓` untuk langkah selesai).
- Navigasi **`← Sebelumnya`**, **`Lanjut →`**, dan **`Simpan`** dengan validasi per langkah memakai `window.showToast()` (tanpa `alert`/`confirm`/`prompt`, tanpa `innerHTML`). Pada mode edit atau langkah yang sudah dikunjungi, tab dapat diklik langsung.
- Rincian 4 langkah:
  1. **Surat Dasar & Klasifikasi:** Jenis SPD (`Mandiri`/`Kolektif`), Kategori (4), Status (peringatan non-blokir bila langsung memilih `Selesai` karena akan otomatis menerbitkan nomor SPTJM & mengunci data), pemilih surat gabungan berfitur cari, `nomor_spt`, `tgl_spt`, `nomor_spd` (opsional), `lembar_ke`, `kode_no`, `maksud_perjalanan`.
  2. **Jadwal, Rute & Anggaran:** `tgl_berangkat`, `tgl_kembali`, `lama_hari` inklusif otomatis, `tgl_dikeluarkan`, `alat_angkutan`, `tempat_berangkat`, `tempat_tujuan`, `id_sbu_kota`, `id_mak`, `id_pejabat_ppk`, `id_pejabat_bendahara`, `keterangan_lain`.
  3. **Peserta & Rincian Biaya:** Pegawai Utama + `0..N` Pengikut, `ikut_biaya`, tarif SBU auto-fill, `uang_harian_satuan` × `jumlah_hari` + `tgl_uang_harian` (auto-format, bebas diedit), `penginapan_satuan` × `jumlah_malam` + `tgl_penginapan` (auto-format, bebas diedit), sub-baris **Multi-Rute Transportasi** (`+ Tambah Rute`: `rute`, `tanggal`, `nominal`) yang otomatis menjumlah ke `biaya_transport`, `biaya_lain`, `no_rekening_snapshot`/`nama_bank_snapshot`, total + live *Terbilang* + peringatan pagu non-blokir.
  4. **SPTJM & Ringkasan:** `sptjm_penerima` (default otomatis `Nama Utama Dkk` / `Nama Utama`), `sptjm_uraian` (default otomatis), `sptjm_ppn` & `sptjm_pph` (rupiah flat tanpa mengurangi bruto `jumlah`), `sptjm_tgl`, serta ringkasan read-only langkah 1–3 sebelum simpan.

### 2.4 Rincian Biaya sesuai `IMG_4819.heic` + Multi-Rute Transportasi
Migrasi aditif idempoten `database/migrations/006_refine_keuangan_esppd.php`:
- `sppd_perjalanan`:
  - `id_doc INT NULL` + `INDEX idx_sppd_doc (id_doc)`
  - `sptjm_penerima VARCHAR(255) NULL`
  - `sptjm_uraian TEXT NULL`
  - `sptjm_ppn DECIMAL(15,2) NOT NULL DEFAULT 0.00`
  - `sptjm_pph DECIMAL(15,2) NOT NULL DEFAULT 0.00`
  - `sptjm_tgl DATE NULL`
- `sppd_peserta`:
  - `penginapan_satuan DECIMAL(15,2) NOT NULL DEFAULT 0.00`
  - `tgl_uang_harian VARCHAR(120) NULL`
  - `tgl_penginapan VARCHAR(120) NULL`
  - `transport_rincian_json LONGTEXT NULL`

Aturan kalkulasi server (`SppdModel::normalizeAndCalculatePeserta()`):
- Setiap rute transportasi (`rute`, opsional `tanggal`, `nominal`) divalidasi via `MasterMakModel::parseMoney()` (menolak nilai negatif). Bila daftar rute tidak kosong, `biaya_transport` dihitung ulang sebagai jumlah seluruh nominal rute; bila kosong, fallback ke `biaya_transport` flat untuk kompatibilitas mundur.
- Bila `penginapan_satuan > 0`, `biaya_penginapan = round(penginapan_satuan * jumlah_malam, 2)`; bila `penginapan_satuan == 0`, fallback ke `biaya_penginapan` flat.
- Bila `ikut_biaya = 0`, seluruh nominal peserta dinolkan dan dikecualikan dari `total_biaya` perjalanan.

Tata letak `views/keuangan/doc_sheets/rincian_biaya.php` (mode per peserta) & `WordExportService::buildRincianBiayaDocument()` mengikuti `IMG_4819.heic`:
- Header teks kiri atas tanpa logo: `BADAN NASIONAL PENCARIAN DAN PERTOLONGAN` / `KANTOR PENCARIAN DAN PERTOLONGAN KENDARI` (huruf kapital dari PHP, tanpa CSS `uppercase` pada `[data-field-key]`).
- Judul tengah tebal (tanpa garis bawah): `RINCIAN BIAYA PERJALANAN DINAS`.
- Metadata 2 baris: `Lampiran SPPD Nomor : ...` dan `Tanggal : ...`.
- Tabel 4 kolom (`No.` | `PERINCIAN BIAYA` | `JUMLAH` | `KETERANGAN`):
  1. **Transportasi**: daftar rute + `( Tanggal ... )` + nominal `,00` per baris; subtotal di kolom `JUMLAH`.
  2. **Uang Harian**: `@Rp.530.000 X 3 hari ( Tanggal 06 s.d 08 Okt 2026 )` + nominal `,00`; subtotal di kolom `JUMLAH`.
  3. **Penginapan**: `@Rp.500.000 X 2 hari ( Tanggal 06 dan 07 Okt 2026 )` + nominal `,00`; subtotal di kolom `JUMLAH`.
  4. **Biaya Lain-lain**: ditampilkan hanya bila `> 0`.
  - Baris `JUMLAH` (total di kolom `JUMLAH`).
  - Baris `Terbilang` (kolom `JUMLAH` + `KETERANGAN` digabung, latar abu-abu `#e5e5e5`, teks tebal huruf kapital dari PHP).
- Dual TTD rata kiri (**Bendahara Pengeluaran** di kiri, **Yang Menerima** di kanan rata kiri).
- Garis horizontal tebal + judul tengah tebal bergaris bawah `PERHITUNGAN SPPD RAMPUNG`.
- 3 baris: `Menetapkan sejumlah`, `yang telah dibayar semula`, `Sisa Kurang / Lebih` (`NIHIL` bila 0).
- Blok TTD kanan rata kiri: `AN. KEPALA KANTOR PENCARIAN DAN PERTOLONGAN KENDARI` / `PEJABAT PEMBUAT KOMITMEN` / Nama (tebal bergaris bawah) / `NIP. ...`.

### 2.5 SPTJM Terintegrasi Otomatis & Edit Bebas Hingga `Selesai`
- Menghapus route `sptjm_generate`, method `SppdController::generateSptjm()`, dan form *Terbitkan SPTJM Otomatis* di `sppd_detail.php`.
- `is_locked` bernilai `true` bila `status === 'selesai' || $sptjm !== null`.
- Selama status `draft`, `aktif`, atau `batal` (dan belum ada baris `sppd_sptjm`):
  - Role `keuangan` bebas mengedit seluruh data perjalanan, peserta, biaya, maupun parameter `sptjm_*`, serta bebas menghapus perjalanan tanpa menghabiskan nomor urut SPTJM.
  - Dokumen Word-Canvas **SPTJM** langsung dapat dibuka sejak pertama disimpan dalam mode **pratinjau** (`KU.006/[Otomatis saat Selesai]/{BULAN}/{UNIT}-{TAHUN}`, banner `.no-print`, nominal `jumlah` selalu sinkron dengan `total_biaya` terkini).
- Ketika status diubah/disimpan menjadi **`Selesai`**:
  - Di dalam transaksi DB yang sama (`FOR UPDATE`), `SptjmModel::issueInTransaction(PDO $db, int $idSppd, int $userId)` otomatis menerbitkan nomor resmi `KU.006/{URUT}/{BULAN}/{UNIT}-{TAHUN}` tanpa zero-padding (menghormati `sptjm_start_urut`, reset ke `1` pada tahun baru, dan `sppd_sptjm_sequences` high-water mark), menyalin `sptjm_*` serta `jumlah = total_biaya`.
  - Perjalanan langsung **terkunci** bagi `keuangan`; koreksi darurat hanya melalui override eksplisit `administrator` (`admin_override=1`), tanpa mendaur ulang nomor SPTJM.

---

## 3. Pendekatan yang Dipilih

Memperluas arsitektur MVC & Word-Canvas eksisting dengan **1 migrasi aditif idempoten (`006_refine_keuangan_esppd.php`)** dibanding membuat tabel/modul terpisah. Pendekatan ini menjaga kompatibilitas penuh dengan seluruh data & 12 suite test yang sudah ada.
