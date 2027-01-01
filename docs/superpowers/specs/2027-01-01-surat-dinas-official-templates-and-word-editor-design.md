# Desain Resmi: 13 Template Surat Dinas KPP Kendari, Form Adaptif, Unified Rich-Block Word Editor, Kata Penyambung Otomatis, & TTD 3 Mode

**Tanggal:** 2027-01-01  
**Status:** Disetujui pengguna  
**Acuan:** Analisis forensik OOXML atas 15 berkas resmi Google Drive Kantor Pencarian dan Pertolongan Kelas A Kendari

## 1. Tujuan & Latar Belakang
- Mengganti 11 starter template Administrasi lama (seragam A4/Arial 11pt/1.15) dengan **13 template resmi** yang mereplikasi presisi tata naskah dinas KPP Kendari (keluarga F4 Bookman Old Style 12pt dan keluarga A4 Arial 12pt spasi 1.5).
- Menghadirkan **form input adaptif** per profil template sehingga operator hanya melihat kolom yang relevan (termasuk smart import pegawai, sub-grup lampiran, tabel item biaya + Terbilang otomatis, multi-pihak/saksi & foto dokumentasi BA).
- Meningkatkan editor Word-Canvas Surat Dinas ke **Unified Rich-Block Word Editor (Opsi A)** di mana setiap surat memiliki salinan blok mandiri (`blocks_json`, `page_style_json`, `rev`), lengkap dengan format B/I/U inline pada teks terblok, **manajemen tabel penuh** (tambah tabel, tambah/hapus baris & kolom, resize kolom interaktif, merge & split sel 2D), serta **kata penyambung kanan bawah otomatis** (`Demikian…`, `Nama…`, `4. Melaksanakan…`).
- Menyediakan **3 mode tanda tangan** per surat (`basah`, `srikandi` `${ttd_pengirim}`, `qr_esar` terintegrasi `validasi_qr`) dan pilihan tampilan bawah nama (`pangkat` vs `nip`).

## 2. Dua Keluarga Format Resmi KPP Kendari
| Keluarga | Template | Kertas & Margin (T/R/B/L mm) | Font & Ukuran | Spasi Baris |
| :--- | :--- | :--- | :--- | :--- |
| **A — Penugasan & Penetapan** | `SPRIN`, `SPRIN_LAMP`, `SPPH`, `SK` | F4 (`215×330mm`) · `17.5/25/17.5/25` (`SPPH`: bawah `12.5`; `SK`: `15/18.5/15/25`) | `Bookman Old Style`, `12pt` | `1.15` (body/konsiderans), `1.5` (TTD) |
| **B — Korespondensi & Keterangan** | `SD_TUNGGAL`, `SD_LAMP`, `ND`, `ND_BIAYA`, `SPENG`, `PENG`, `PNY`, `BAA`, `SKET` | A4 (`210×297mm`) · `15–25 / 20 / 15–22.5 / 25–30` | `Arial`, `12pt` | `1.5` |

- **KOP Surat Resmi:** Murni HTML/CSS/OOXML (bukan gambar banner) dan **hanya muncul pada Halaman 1**.
- **Tanpa Warna Tabel:** Seluruh tabel bebas shading/fill (`background: transparent`, `class="no-zebra"`, tanpa `<w:shd>`).

## 3. Daftar 13 Template Resmi Administrasi
1. `SPRIN` — Surat Perintah (Tanpa Lampiran), default bawah TTD `pangkat`
2. `SPRIN_LAMP` — Surat Perintah (Dengan Lampiran), default `pangkat`
3. `SPPH` — Surat Perintah Pelaksana Harian (PLH), jenis `SPRIN` (`id_jenis=2`), default `pangkat`
4. `SK` — Surat Keputusan (+ Lampiran I & II), default `nip`
5. `SD_TUNGGAL` — Surat Dinas (Tanpa Lampiran), default `pangkat`
6. `SD_LAMP` — Surat Dinas (Dengan Lampiran), default `pangkat`
7. `ND` — Nota Dinas, default `pangkat`
8. `ND_BIAYA` — Nota Dinas Pengajuan Biaya (2 Hal. + Disposisi + Rincian Biaya), default `pangkat`
9. `SPENG` — Surat Pengantar, jenis `SP` (`id_jenis=22`), default `nip`
10. `PENG` — Pengumuman, default `pangkat`
11. `PNY` — Surat Pernyataan, default `pangkat`
12. `BAA` — Berita Acara (+ Opsional Dokumentasi 2×2), default `nip`
13. `SKET` — Surat Keterangan, default `nip`

## 4. Pendekatan Arsitektur yang Dipilih
- **Opsi A (Disetujui):** Memperluas mesin Word-Canvas blok (`template_canvas_editor.php` + `template_canvas_editor.js` + `word_table_manager.js`) menjadi editor ganda (`editor_mode: 'template' | 'document'`). Setiap surat dinas menyimpan `blocks_json` dan `page_style_json` mandiri dengan optimistic locking `rev` (HTTP `409` bila konflik).
- **Opsi B (Ditolak):** Editor `[data-field-key]` statis tidak mendukung penambahan/penghapusan paragraf, merge/split tabel, maupun format inline bebas.

## 5. Kata Penyambung Kanan Bawah (`Demikian…`, `Nama…`, `4. Melaksanakan…`)
- `page_break` diperluas dengan properti `is_lampiran` (bool), `catchword` (string max 120 char), dan `auto_catchword` (bool).
- **Canvas & PDF:** Lembar yang berakhir dengan kata penyambung memakai `display: flex; flex-direction: column` sehingga `.tce-sheet-catchword` terkunci di sudut kanan bawah halaman sebelum pindah halaman.
- **Word `.docx`:** `PengadaanWordBuilder` membagi blok menjadi section per `page_break` berkondisi kata penyambung, menulis kata penyambung rata kanan ke footer section tersebut, lalu membuka section berikutnya dengan `breakType => 'nextPage'` dan footer kosong eksplisit (bila section berikutnya tidak punya kata penyambung) agar tidak diwariskan oleh Word.
- Tombol **Auto Kata Penyambung** menghitung tinggi blok di setiap halaman non-Lampiran dan otomatis menyisipkan `page_break` + ekstrak kata pertama (atau nomor poin + kata pertama) + `…`.

## 6. Manajemen Tabel 2D Penuh
- Modul terpisah `assets/js/word_table_manager.js` (`window.EsarWordTableManager`) menyediakan:
  - Normalisasi grid persegi panjang (`merge_dir: 'h'|'v'`, `colspan`, `rowspan`, `col_widths_pct` jumlah `100%`).
  - Seleksi multi-sel (drag / `Shift+Klik`) dengan ekspansi otomatis jika memotong sel merge.
  - Tambah/hapus baris (atas/bawah) & kolom (kiri/kanan), resize lebar kolom via drag handle dengan indikator cm/%.
  - **Gabung Sel (Merge)** 2D dan **Pisah Sel (Split)** (split balik sel merge atau split 1×1 menjadi 2 kolom / 2 baris tanpa merusak lebar baris tetangga).
  - Toggle border (`all`/`outer`/`none`), vertical align (`top`/`center`/`bottom`), dan `is_header` (`tblHeader`).
- `TemplateWordRenderer::renderRichTable()` melewati slot `merged_skip && merge_dir === 'h'` (tanpa `<w:tc>` ganda) dan memancarkan `vMerge='continue'` (+ `gridSpan` bila > 1) untuk `merge_dir === 'v'`.

## 7. Mode Tanda Tangan & Validasi QR Publik
- `basah`: ruang kosong tanda tangan (~60pt).
- `srikandi`: teks literal `${ttd_pengirim}`.
- `qr_esar`: `qr_token` 64-hex unik pada `surat_dinas`, blok `ttd_qr_slot`, render PNG berlogo Basarnas via `QrSignService::generateStandaloneQrPng()`, diverifikasi di `?page=validasi_qr&sd_token=<token>` (metadata publik saja).

## 8. Skema Database (Migrasi `035`)
- Menambah kolom non-destruktif & idempoten pada `surat_dinas`: `form_payload_json`, `blocks_json`, `page_style_json`, `ttd_mode`, `ttd_sub_mode`, `qr_token`, `rev`, indeks `idx_sd_qr_token`.
- Memperbarui/upsert 13 template resmi (`modul='administrasi' AND is_custom=0`) dan menghapus starter lama non-custom yang tidak direferensikan `surat_dinas`.

## 9. Standar Keamanan & Kualitas
- Zero native `alert/confirm/prompt`, zero untrusted `innerHTML`, CSRF wajib, RBAC `arsip` (`view`/`edit`/`delete`), seluruh rute diklasifikasi di `PermissionService`.
- Validasi MIME (`finfo`) untuk foto BA (maks. 5MB, maks. 8 berkas) di `UPLOADS_DIR/surat_dinas_foto/` dengan pengecekan kepemilikan berkas pada `FileViewController` (anti-IDOR).
- Verifikasi: `php -l`, `npm run build:css`, `test_doc_canvas_engine.php`, `test_surat_dinas_official_suite.php`, uji Chrome end-to-end, dan `graphify update .`.
