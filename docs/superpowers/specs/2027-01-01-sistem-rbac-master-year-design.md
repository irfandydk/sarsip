# Desain Redesign Modul Sistem, Granular RBAC, Multi-Provider AI, Master Keuangan Multi-DIPA & Global Active Year Switcher

**Tanggal:** 2027-01-01  
**Status:** Disetujui pengguna (`setuju!`)

## 1. Tujuan & Ruang Lingkup
1. **Halaman Terpadu `Sistem`** (`?page=sistem&tab=user|instansi|arsip|ai|backup`): menggabungkan Kelola User, Instansi (tanpa form Pimpinan), Pengaturan Arsip/ASKI, Pengaturan AI Multi-Provider (Gemini & DeepSeek), serta Backup & Restore dalam 1 halaman bertab.
2. **Granular RBAC Per Modul**: matriks 7 modul (`arsip`, `kepegawaian`, `keuangan`, `pengadaan`, `laporan`, `master`, `sistem`) × 4 tingkat akses (`none` / `readonly` / `edit` / `full`). Role existing bertindak sebagai preset cepat; `users.permissions_json` menyimpan override kustom; ditegakkan di `Router::dispatch()`, `AuthHelper`, dan UI (`data-perm-edit` / `data-perm-delete`).
3. **Pembersihan Tab Instansi & Fallback Pimpinan**: menghapus field `nama_pimpinan`, `nip_pimpinan`, dan `jabatan_pimpinan` dari tab Instansi; `AppSettingModel::get()` melakukan auto-fallback dari `pejabat` aktif (KPA / Kepala Kantor) ketika kolom legacy kosong.
4. **Master Keuangan Terpadu & Multi-DIPA** (`?page=master_keuangan&tab=sbu|mak|dipa`): memindahkan pengaturan DIPA, kode satker, pejabat default, dan format penomoran SPTJM/SPD ke tabel `master_dipa` (unik per `tahun_anggaran`) dengan sinkronisasi mundur ke kolom legacy `app_settings` untuk tahun terbaru.
5. **Reorganisasi Sidebar & Label Kategori Master**:
   - `Pengadaan Barang & Jasa` (operasional) disederhanakan menjadi 4 item: Dashboard Pengadaan, Paket Kontrak, Penomoran Pengadaan, Kelengkapan Dokumen.
   - `Penyedia Barang dan Jasa` & `Template Dokumen` dipindahkan ke **Master Data → Pengadaan Barang & Jasa**.
   - **Master Data** dikelompokkan dengan label kategori: `Administrasi`, `Kepegawaian`, `Keuangan`, `Pengadaan Barang & Jasa`.
   - Menu **Sistem** diringkas menjadi 1 tautan (`?page=sistem`).
6. **Pengaturan AI Multi-Provider**: mendukung Google Gemini (`gemini_api_key`, `gemini_model`) dan DeepSeek (`deepseek_api_key`, `deepseek_model`) secara paralel, pemilih provider aktif (`ai_active_provider`), penyimpanan terenkripsi `SecretBox`, fitur **Tes Koneksi**, serta fallback otomatis di `GeminiTokenSuggester`.
7. **Global Active Year Switcher** (`YearContextHelper`): pemilih tahun aktif di header (`TA YYYY` / `Semua Tahun`) yang disimpan di session dan diterapkan konsisten pada seluruh dashboard, daftar transaksi, arsip, penomoran, cuti, hari libur, SPPD, kontrak pengadaan, dan laporan.

## 2. Backward Compatibility & Keamanan
- Rute lama (`data_user`, `pengaturan`, `backup_restore`, `master_sbu`, `master_mak`) tetap aktif (redirect/delegasi bersih ke halaman bertab).
- Semua mutasi dilindungi CSRF (`CsrfHelper`) dan otorisasi server-side (`Router::dispatch()` + `PermissionService`).
- Kunci API tidak pernah dikembalikan dalam HTML/JS/log dan tidak tertimpa oleh input kosong (hanya terhapus bila checkbox hapus dicentang).
- `return_url` pada `?action=set_active_year` divalidasi sebagai jalur relatif lokal aman (mencegah open redirect).
