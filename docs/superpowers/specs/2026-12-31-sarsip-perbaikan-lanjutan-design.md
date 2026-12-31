# Perbaikan Lanjutan Sarsip — Desain (Disetujui 2026-12-31)

## Tujuan
Memperbaiki 7 hal: QR TTE mengarah ke domain (bukan localhost), PDF TTE BSrE gagal upload, form input arsip tidak boleh kosong saat gagal, surat masuk tanpa visibilitas arsip, fungsi visibilitas private/public benar-benar bekerja, kategori penomoran administrasi dipisah dari halaman Pengadaan, dan pembersihan sequence penomoran mati (Cuti mulai nomor 1).

## Keputusan
- **TTE BSrE**: `UploadHelper::assertPdfStructure()` mengizinkan `/OpenAction` berbentuk array destinasi pasif (mis. `[5 0 R /FitH null]`), tetap menolak `/OpenAction` berisi aksi/skrip, `/AA`, `/JavaScript`, dan sejenisnya.
- **QR URL**: produksi memakai `APP_URL=https://app.614816.my.id/sarsip` (prioritas tertinggi `AppUrlHelper`); fallback ke `HTTP_HOST` saat `SERVER_NAME=localhost` tidak dilakukan agar perlindungan Host-spoofing SEC-05 tetap utuh. QR dokumen yang sudah ditandatangani sebelumnya tidak diubah otomatis; lakukan tanda tangan ulang bila perlu.
- **Old input**: nilai POST create/edit arsip disimpan di session per scope dan dipakai ulang saat render setelah gagal; file PDF tidak bisa dipulihkan (catatan tampil).
- **Surat Masuk**: field visibilitas disembunyikan (create/edit); backend memaksa `public` untuk kategori Surat Masuk.
- **Visibilitas**: dokumen `private` tidak dapat diverifikasi/diakses lewat QR publik (kecuali login berwenang); dokumen `public` non-rahasia dapat.
- **Kategori**: tambah kolom `grup` (`arsip`/`pengadaan`). Halaman `penomoran_surat` hanya 9 kategori administrasi (Surat Keluar, Surat Keputusan, Surat Perintah, Surat Pernyataan, Surat Pengantar, Berita Acara, Surat Keterangan, Nota Dinas, Pengumuman); halaman baru `pengadaan_penomoran` di menu Pengadaan hanya 10 kategori pengadaan. `SK` → `Surat Keputusan`. `Undangan`, `Surat Edaran`, `Surat Masuk` dinonaktifkan (`is_active=0`).
- **Sequence**: migrasi idempoten merekonsiliasi `cuti_sequences` dan `penomoran_sequences` terhadap data nyata; baris tanpa data dihapus/direset.

## Non-goals
Tidak mengubah nomor surat historis, data arsip, atau menandatangani ulang dokumen lama secara otomatis.
