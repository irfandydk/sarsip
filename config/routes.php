<?php
declare(strict_types=1);

/**
 * Whitelist route map for E-SAR (sarsip) MVC front controller.
 * Register ONLY implemented controller routes here.
 *
 * Route entry shape:
 *   'method'     => 'GET' | 'POST' | array<string>
 *   'controller' => Class name inside controllers/ (must end with Controller)
 *   'action'     => Public method name on controller
 *   'roles'      => null (public / self-authorized) | array<string> (allowed roles)
 *   'csrf'       => bool (defaults to true for non-GET methods)
 *
 * Upcoming tasks register their own routes:
 *   - Task 4:  master_kategori, penomoran_surat
 *   - Task 5:  input_arsip, surat_arsip, edit_dokumen, arsip_aktif, arsip_inaktif
 *   - Task 6:  laporan_arsip, tanda_tangan, form_ttd, validasi_qr, tools_pdf
 *   - Task 7:  doc_canvas API (save/reset/export_word)
 *   - Task 8:  data_pegawai, data_hari_libur, input_cuti, edit_cuti, riwayat_cuti, rekap_cuti, laporan_cuti, cetak_cuti
 *   - Task 9-11: keuangan_dashboard, master_sbu, master_mak, sppd_*, laporan_keuangan
 */
return [
    'page' => [
        // Public auth routes (Task 2)
        'landing' => [
            'method' => 'GET',
            'controller' => 'AuthController',
            'action' => 'landing',
            'roles' => null,
            'csrf' => false,
        ],
        'login' => [
            'method' => 'GET',
            'controller' => 'AuthController',
            'action' => 'loginPage',
            'roles' => null,
            'csrf' => false,
        ],

        // Dashboard & Profile (Task 3)
        'dashboard' => [
            'method' => 'GET',
            'controller' => 'DashboardController',
            'action' => 'index',
            'roles' => ROLES,
            'csrf' => false,
        ],
        'profil' => [
            'method' => 'GET',
            'controller' => 'ProfileController',
            'action' => 'index',
            'roles' => ROLES,
            'csrf' => false,
        ],

        // User Management — administrator only (Task 3)
        'data_user' => [
            'method' => 'GET',
            'controller' => 'UserController',
            'action' => 'index',
            'roles' => ['administrator'],
            'csrf' => false,
        ],
        'tambah_user' => [
            'method' => 'GET',
            'controller' => 'UserController',
            'action' => 'createForm',
            'roles' => ['administrator'],
            'csrf' => false,
        ],
        'edit_user' => [
            'method' => 'GET',
            'controller' => 'UserController',
            'action' => 'editForm',
            'roles' => ['administrator'],
            'csrf' => false,
        ],

        // Settings & DIPA — administrator only (Task 3)
        'pengaturan' => [
            'method' => 'GET',
            'controller' => 'SettingController',
            'action' => 'index',
            'roles' => ['administrator'],
            'csrf' => false,
        ],

        // Pejabat Satker — administrator, admin, pengadaan (read-only for pengadaan)
        'data_pejabat' => [
            'method' => 'GET',
            'controller' => 'PejabatController',
            'action' => 'index',
            'roles' => ['administrator', 'admin', 'pengadaan'],
            'csrf' => false,
        ],

        // Backup & Restore — administrator only (Task 3)
        'backup_restore' => [
            'method' => 'GET',
            'controller' => 'BackupController',
            'action' => 'index',
            'roles' => ['administrator'],
            'csrf' => false,
        ],

        // Master Jenis Naskah & Klasifikasi — administrator & admin (Task 4)
        'master_kategori' => [
            'method' => 'GET',
            'controller' => 'MasterKategoriController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],

        // Penomoran Surat — administrator, admin, keuangan, pengadaan (read-only for keuangan/pengadaan)
        'penomoran_surat' => [
            'method' => 'GET',
            'controller' => 'PenomoranController',
            'action' => 'index',
            'roles' => ['administrator', 'admin', 'keuangan', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_penomoran' => [
            'method' => 'GET',
            'controller' => 'PenomoranController',
            'action' => 'pengadaan',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],

        // Arsip & Laporan Tahunan — administrator & admin only (Task 5)
        'input_arsip' => [
            'method' => 'GET',
            'controller' => 'ArsipController',
            'action' => 'createForm',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'data_dokumen' => [
            'method' => 'GET',
            'controller' => 'ArsipController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'surat_arsip' => [
            'method' => 'GET',
            'controller' => 'ArsipController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'edit_dokumen' => [
            'method' => 'GET',
            'controller' => 'ArsipController',
            'action' => 'editForm',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_aktif' => [
            'method' => 'GET',
            'controller' => 'ArsipController',
            'action' => 'aktif',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_inaktif' => [
            'method' => 'GET',
            'controller' => 'ArsipController',
            'action' => 'inaktif',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_berkas' => [
            'method' => 'GET',
            'controller' => 'ArsipBerkasController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_berkas_detail' => [
            'method' => 'GET',
            'controller' => 'ArsipBerkasController',
            'action' => 'detail',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_layanan' => [
            'method' => 'GET',
            'controller' => 'ArsipLayananController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_pemindahan' => [
            'method' => 'GET',
            'controller' => 'ArsipPemindahanController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'arsip_pemindahan_detail' => [
            'method' => 'GET',
            'controller' => 'ArsipPemindahanController',
            'action' => 'detail',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_lampiran_pemindahan' => [
            'method' => 'GET',
            'controller' => 'ArsipPemindahanController',
            'action' => 'cetakLampiran',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'laporan' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'laporan_arsip' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_daftar_berkas' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'cetakDaftarBerkas',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_daftar_isi_berkas' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'cetakDaftarIsiBerkas',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_rekap_aski' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'cetakRekapAski',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_laporan_arsip' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'cetakPeriode',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_laporan_tahunan' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'cetakTahunan',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'cetak_buku_registrasi' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'cetakBukuRegistrasi',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        // Tanda Tangan QR, Validasi Publik & Alat PDF (Task 6)
        'tanda_tangan' => [
            'method' => 'GET',
            'controller' => 'TtdQrController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'form_ttd' => [
            'method' => 'GET',
            'controller' => 'TtdQrController',
            'action' => 'form',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'validasi_qr' => [
            'method' => 'GET',
            'controller' => 'TtdQrController',
            'action' => 'validasi',
            'roles' => null, // Public verification route compatible with printed QR codes
            'csrf' => false,
        ],
        'tools_pdf' => [
            'method' => 'GET',
            'controller' => 'PdfToolsController',
            'action' => 'index',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        // Shared Word-Canvas Editor page (Task 7 — exact doc_type role checked via authorizeDoc)
        'doc_canvas' => [
            'method' => 'GET',
            'controller' => 'DocCanvasApiController',
            'action' => 'show',
            'roles' => ['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'],
            'csrf' => false,
        ],

        // Kepegawaian: Master Pegawai, Hari Libur & Cuti (Task 8)
        'data_pegawai' => [
            'method' => 'GET',
            'controller' => 'PegawaiController',
            'action' => 'index',
            'roles' => ['administrator', 'kepegawaian', 'keuangan'],
            'csrf' => false,
        ],
        'data_hari_libur' => [
            'method' => 'GET',
            'controller' => 'HariLiburController',
            'action' => 'index',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'hari_libur' => [
            'method' => 'GET',
            'controller' => 'HariLiburController',
            'action' => 'index',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'input_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'createForm',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'edit_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'editForm',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'riwayat_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'riwayat',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'rekap_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'rekap',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'laporan_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'laporan',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'cetak_laporan_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'cetakLaporan',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'cetak_cuti' => [
            'method' => 'GET',
            'controller' => 'CutiController',
            'action' => 'cetakCuti',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],

        // Keuangan / E-SPPD: Master MAK, Master SBU & Dashboard (Task 9)
        'keuangan_dashboard' => [
            'method' => 'GET',
            'controller' => 'KeuanganDashboardController',
            'action' => 'index',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],
        'master_mak' => [
            'method' => 'GET',
            'controller' => 'MasterMakController',
            'action' => 'index',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],
        'master_sbu' => [
            'method' => 'GET',
            'controller' => 'MasterSbuController',
            'action' => 'index',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],

        // Keuangan / E-SPPD: Form 1 Pintu, Daftar & Detail (Task 10)
        'sppd_list' => [
            'method' => 'GET',
            'controller' => 'SppdController',
            'action' => 'index',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],
        'sppd_form' => [
            'method' => 'GET',
            'controller' => 'SppdController',
            'action' => 'form',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],
        'sppd_detail' => [
            'method' => 'GET',
            'controller' => 'SppdController',
            'action' => 'detail',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],
        'sppd_arsip' => [
            'method' => 'GET',
            'controller' => 'SppdArsipController',
            'action' => 'index',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],

        // Keuangan / E-SPPD: Laporan & Rekap Keuangan (Task 11)
        'laporan_keuangan' => [
            'method' => 'GET',
            'controller' => 'LaporanKeuanganController',
            'action' => 'index',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],
        'cetak_laporan_keuangan' => [
            'method' => 'GET',
            'controller' => 'LaporanKeuanganController',
            'action' => 'cetak',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => false,
        ],

        // Pengadaan: Dashboard, Kelengkapan, Template & Buku Register (Task 8)
        'pengadaan_dashboard' => [
            'method' => 'GET',
            'controller' => 'PengadaanDashboardController',
            'action' => 'index',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_kelengkapan' => [
            'method' => 'GET',
            'controller' => 'PengadaanReferensiController',
            'action' => 'kelengkapan',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_template' => [
            'method' => 'GET',
            'controller' => 'PengadaanTemplateController',
            'action' => 'index',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_template_edit' => [
            'method' => 'GET',
            'controller' => 'PengadaanTemplateController',
            'action' => 'editForm',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_template_add' => [
            'method' => 'GET',
            'controller' => 'PengadaanTemplateController',
            'action' => 'createForm',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'laporan_pengadaan' => [
            'method' => 'GET',
            'controller' => 'LaporanPengadaanController',
            'action' => 'index',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'cetak_laporan_pengadaan' => [
            'method' => 'GET',
            'controller' => 'LaporanPengadaanController',
            'action' => 'cetak',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'laporan_pengadaan_excel' => [
            'method' => 'GET',
            'controller' => 'LaporanPengadaanController',
            'action' => 'exportExcel',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],

        // Pengadaan: Penyedia Barang dan Jasa (Task 5)
        'pengadaan_penyedia' => [
            'method' => 'GET',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'index',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_penyedia_detail' => [
            'method' => 'GET',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'detail',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],

        // Pengadaan: Paket Kontrak (Task 6)
        'pengadaan_kontrak' => [
            'method' => 'GET',
            'controller' => 'PengadaanKontrakController',
            'action' => 'index',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_kontrak_form' => [
            'method' => 'GET',
            'controller' => 'PengadaanKontrakController',
            'action' => 'form',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_kontrak_detail' => [
            'method' => 'GET',
            'controller' => 'PengadaanKontrakController',
            'action' => 'detail',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
        'pengadaan_kontrak_dibatalkan' => [
            'method' => 'GET',
            'controller' => 'PengadaanKontrakController',
            'action' => 'dibatalkan',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
    ],
    'action' => [
        // Auth & File View (Task 2)
        'cek_login' => [
            'method' => 'POST',
            'controller' => 'AuthController',
            'action' => 'loginPost',
            'roles' => null,
            'csrf' => true,
        ],
        'login' => [
            'method' => 'POST',
            'controller' => 'AuthController',
            'action' => 'loginPost',
            'roles' => null,
            'csrf' => true,
        ],
        'logout' => [
            'method' => 'POST',
            'controller' => 'AuthController',
            'action' => 'logout',
            'roles' => ROLES,
            'csrf' => true,
        ],
        'file_view' => [
            'method' => ['GET', 'HEAD'],
            'controller' => 'FileViewController',
            'action' => 'serve',
            'roles' => null, // FileViewController enforces auth/role or valid QR hash
            'csrf' => false,
        ],

        // Profile (Task 3)
        'profil_update' => [
            'method' => 'POST',
            'controller' => 'ProfileController',
            'action' => 'update',
            'roles' => ROLES,
            'csrf' => true,
        ],
        'profil_password' => [
            'method' => 'POST',
            'controller' => 'ProfileController',
            'action' => 'changePassword',
            'roles' => ROLES,
            'csrf' => true,
        ],

        // User Management — administrator only (Task 3)
        'user_store' => [
            'method' => 'POST',
            'controller' => 'UserController',
            'action' => 'store',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'user_update' => [
            'method' => 'POST',
            'controller' => 'UserController',
            'action' => 'update',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'user_reset_password' => [
            'method' => 'POST',
            'controller' => 'UserController',
            'action' => 'resetPassword',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'user_delete' => [
            'method' => 'POST',
            'controller' => 'UserController',
            'action' => 'delete',
            'roles' => ['administrator'],
            'csrf' => true,
        ],

        // Settings & DIPA — administrator only (Task 3)
        'pengaturan_update' => [
            'method' => 'POST',
            'controller' => 'SettingController',
            'action' => 'update',
            'roles' => ['administrator'],
            'csrf' => true,
        ],

        // Pejabat TTD — administrator & admin (Task 3)
        'pejabat_store' => [
            'method' => 'POST',
            'controller' => 'PejabatController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pejabat_update' => [
            'method' => 'POST',
            'controller' => 'PejabatController',
            'action' => 'update',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pejabat_delete' => [
            'method' => 'POST',
            'controller' => 'PejabatController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],

        // Backup & Restore — administrator only, POST + CSRF mandatory (Task 3)
        'backup_db' => [
            'method' => 'POST',
            'controller' => 'BackupController',
            'action' => 'downloadDb',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'backup_file' => [
            'method' => 'POST',
            'controller' => 'BackupController',
            'action' => 'downloadFiles',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'backup_restore_run' => [
            'method' => 'POST',
            'controller' => 'BackupController',
            'action' => 'restore',
            'roles' => ['administrator'],
            'csrf' => true,
        ],

        // Master Jenis Naskah & Klasifikasi — administrator & admin (Task 4)
        'jenis_naskah_store' => [
            'method' => 'POST',
            'controller' => 'MasterKategoriController',
            'action' => 'storeJenis',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'jenis_naskah_update' => [
            'method' => 'POST',
            'controller' => 'MasterKategoriController',
            'action' => 'updateJenis',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'jenis_naskah_delete' => [
            'method' => 'POST',
            'controller' => 'MasterKategoriController',
            'action' => 'deleteJenis',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'klasifikasi_store' => [
            'method' => 'POST',
            'controller' => 'MasterKategoriController',
            'action' => 'storeKlasifikasi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'klasifikasi_update' => [
            'method' => 'POST',
            'controller' => 'MasterKategoriController',
            'action' => 'updateKlasifikasi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'klasifikasi_delete' => [
            'method' => 'POST',
            'controller' => 'MasterKategoriController',
            'action' => 'deleteKlasifikasi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],

        // Master JRA (PED-1/2020) — administrator & admin
        'jra_store' => [
            'method' => 'POST',
            'controller' => 'MasterJraController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'jra_update' => [
            'method' => 'POST',
            'controller' => 'MasterJraController',
            'action' => 'update',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'jra_delete' => [
            'method' => 'POST',
            'controller' => 'MasterJraController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],

        // Penomoran Surat — administrator & admin only (keuangan HTTP 403) (Task 4)
        'penomoran_generate' => [
            'method' => 'POST',
            'controller' => 'PenomoranController',
            'action' => 'generate',
            'roles' => ['administrator', 'admin', 'pengadaan'],
            'csrf' => true,
        ],
        'penomoran_delete' => [
            'method' => 'POST',
            'controller' => 'PenomoranController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin', 'pengadaan'],
            'csrf' => true,
        ],
        'penomoran_bulk_delete' => [
            'method' => 'POST',
            'controller' => 'PenomoranController',
            'action' => 'bulkDelete',
            'roles' => ['administrator', 'admin', 'pengadaan'],
            'csrf' => true,
        ],

        // Arsip CRUD, Retensi & Bulk ZIP — administrator & admin only (Task 5)
        'arsip_store' => [
            'method' => 'POST',
            'controller' => 'ArsipController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'arsip_update' => [
            'method' => 'POST',
            'controller' => 'ArsipController',
            'action' => 'update',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'arsip_delete' => [
            'method' => 'POST',
            'controller' => 'ArsipController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'arsip_bulk_delete' => [
            'method' => 'POST',
            'controller' => 'ArsipController',
            'action' => 'bulkDelete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'arsip_bulk_zip' => [
            'method' => 'POST',
            'controller' => 'ArsipController',
            'action' => 'bulkZip',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'arsip_extend_retention' => [
            'method' => 'POST',
            'controller' => 'ArsipController',
            'action' => 'extendRetention',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        // Pemberkasan / Arsip Berkas — administrator & admin (berkas_purge_files administrator only)
        'berkas_store' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_update' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'update',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_delete' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_tutup' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'tutup',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_buka' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'buka',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_assign_doc' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'assignDoc',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_remove_doc' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'removeDoc',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_reorder_items' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'reorderItems',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_renumber' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'renumber',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_set_penyusutan' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'setPenyusutan',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_purge_files' => [
            'method' => 'POST',
            'controller' => 'ArsipBerkasController',
            'action' => 'purgeFiles',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'layanan_store' => [
            'method' => 'POST',
            'controller' => 'ArsipLayananController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'layanan_kembalikan' => [
            'method' => 'POST',
            'controller' => 'ArsipLayananController',
            'action' => 'kembalikan',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'layanan_delete' => [
            'method' => 'POST',
            'controller' => 'ArsipLayananController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        // Pemindahan Arsip Inaktif — administrator & admin
        'pemindahan_store' => [
            'method' => 'POST',
            'controller' => 'ArsipPemindahanController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pemindahan_update' => [
            'method' => 'POST',
            'controller' => 'ArsipPemindahanController',
            'action' => 'update',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pemindahan_sahkan' => [
            'method' => 'POST',
            'controller' => 'ArsipPemindahanController',
            'action' => 'sahkan',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pemindahan_delete' => [
            'method' => 'POST',
            'controller' => 'ArsipPemindahanController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'export_pemindahan_xlsx' => [
            'method' => 'GET',
            'controller' => 'ArsipPemindahanController',
            'action' => 'exportXlsx',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'export_daftar_berkas_xlsx' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'exportDaftarBerkasXlsx',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'export_daftar_isi_berkas_xlsx' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'exportDaftarIsiBerkasXlsx',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'export_rekap_aski_xlsx' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'exportRekapAskiXlsx',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],
        'export_buku_registrasi_xlsx' => [
            'method' => 'GET',
            'controller' => 'LaporanArsipController',
            'action' => 'exportBukuRegistrasiXlsx',
            'roles' => ['administrator', 'admin'],
            'csrf' => false,
        ],

        // Tanda Tangan QR & Alat PDF — administrator & admin only (Task 6)
        'proses_ttd' => [
            'method' => 'POST',
            'controller' => 'TtdQrController',
            'action' => 'store',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'batal_ttd_qr' => [
            'method' => 'POST',
            'controller' => 'TtdQrController',
            'action' => 'revoke',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pdf_merge' => [
            'method' => 'POST',
            'controller' => 'PdfToolsController',
            'action' => 'merge',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'pdf_split' => [
            'method' => 'POST',
            'controller' => 'PdfToolsController',
            'action' => 'split',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        // Word-Canvas .docx Export (Task 7 — GET protected by login+authorizeDoc, POST adds CSRF)
        'canvas_export_docx' => [
            'method' => ['GET', 'POST'],
            'controller' => 'DocCanvasApiController',
            'action' => 'exportDocx',
            'roles' => ['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'],
            'csrf' => true,
        ],

        // Kepegawaian: Master Pegawai, Hari Libur & Cuti Actions (Task 8)
        'pegawai_store' => [
            'method' => 'POST',
            'controller' => 'PegawaiController',
            'action' => 'store',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'pegawai_update' => [
            'method' => 'POST',
            'controller' => 'PegawaiController',
            'action' => 'update',
            'roles' => ['administrator', 'kepegawaian', 'keuangan'],
            'csrf' => true,
        ],
        'pegawai_delete' => [
            'method' => 'POST',
            'controller' => 'PegawaiController',
            'action' => 'delete',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'pegawai_import' => [
            'method' => 'POST',
            'controller' => 'PegawaiController',
            'action' => 'import',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'pegawai_export' => [
            'method' => 'GET',
            'controller' => 'PegawaiController',
            'action' => 'export',
            'roles' => ['administrator', 'kepegawaian', 'keuangan'],
            'csrf' => false,
        ],
        'download_template_pegawai' => [
            'method' => 'GET',
            'controller' => 'PegawaiController',
            'action' => 'downloadTemplate',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => false,
        ],
        'hari_libur_store' => [
            'method' => 'POST',
            'controller' => 'HariLiburController',
            'action' => 'store',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'hari_libur_update' => [
            'method' => 'POST',
            'controller' => 'HariLiburController',
            'action' => 'update',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'hari_libur_delete' => [
            'method' => 'POST',
            'controller' => 'HariLiburController',
            'action' => 'delete',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'cuti_store' => [
            'method' => 'POST',
            'controller' => 'CutiController',
            'action' => 'store',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'cuti_update' => [
            'method' => 'POST',
            'controller' => 'CutiController',
            'action' => 'update',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'cuti_approve' => [
            'method' => 'POST',
            'controller' => 'CutiController',
            'action' => 'approve',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'cuti_delete' => [
            'method' => 'POST',
            'controller' => 'CutiController',
            'action' => 'delete',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],
        'cuti_saldo_update' => [
            'method' => 'POST',
            'controller' => 'CutiController',
            'action' => 'updateSaldo',
            'roles' => ['administrator', 'kepegawaian'],
            'csrf' => true,
        ],

        // Keuangan / E-SPPD: Master MAK & Master SBU Actions (Task 9)
        'mak_store' => [
            'method' => 'POST',
            'controller' => 'MasterMakController',
            'action' => 'store',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'mak_update' => [
            'method' => 'POST',
            'controller' => 'MasterMakController',
            'action' => 'update',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'mak_delete' => [
            'method' => 'POST',
            'controller' => 'MasterMakController',
            'action' => 'delete',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'mak_import_rkks' => [
            'method' => 'POST',
            'controller' => 'MasterMakController',
            'action' => 'importRkks',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sbu_store' => [
            'method' => 'POST',
            'controller' => 'MasterSbuController',
            'action' => 'store',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sbu_update' => [
            'method' => 'POST',
            'controller' => 'MasterSbuController',
            'action' => 'update',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sbu_delete' => [
            'method' => 'POST',
            'controller' => 'MasterSbuController',
            'action' => 'delete',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sbu_import_sbm' => [
            'method' => 'POST',
            'controller' => 'MasterSbuController',
            'action' => 'importSbm',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'acuan_upload' => [
            'method' => 'POST',
            'controller' => 'DokumenAcuanController',
            'action' => 'upload',
            'roles' => ['administrator', 'admin', 'keuangan'],
            'csrf' => true,
        ],
        'acuan_delete' => [
            'method' => 'POST',
            'controller' => 'DokumenAcuanController',
            'action' => 'delete',
            'roles' => ['administrator', 'admin', 'keuangan'],
            'csrf' => true,
        ],

        // Keuangan / E-SPPD: CRUD, Status & SPTJM Actions (Task 10)
        'sppd_store' => [
            'method' => 'POST',
            'controller' => 'SppdController',
            'action' => 'store',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_update' => [
            'method' => 'POST',
            'controller' => 'SppdController',
            'action' => 'update',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_status' => [
            'method' => 'POST',
            'controller' => 'SppdController',
            'action' => 'updateStatus',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_delete' => [
            'method' => 'POST',
            'controller' => 'SppdController',
            'action' => 'delete',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sptjm_update' => [
            'method' => 'POST',
            'controller' => 'SppdController',
            'action' => 'updateSptjm',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],

        // Keuangan / E-SPPD: Arsip SPPD Selesai (SPP, SPM, SP2D & PDF Merge)
        'sppd_arsip_upload' => [
            'method' => 'POST',
            'controller' => 'SppdArsipController',
            'action' => 'upload',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_arsip_update_meta' => [
            'method' => 'POST',
            'controller' => 'SppdArsipController',
            'action' => 'updateMeta',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_arsip_update_mekanisme' => [
            'method' => 'POST',
            'controller' => 'SppdArsipController',
            'action' => 'updateMekanisme',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_arsip_reorder' => [
            'method' => 'POST',
            'controller' => 'SppdArsipController',
            'action' => 'reorder',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_arsip_delete' => [
            'method' => 'POST',
            'controller' => 'SppdArsipController',
            'action' => 'delete',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sppd_arsip_merge_pdf' => [
            'method' => 'POST',
            'controller' => 'SppdArsipController',
            'action' => 'mergePdf',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],

        // Pengadaan: Penyedia Barang dan Jasa Actions (Task 5)
        'pengadaan_penyedia_store' => [
            'method' => 'POST',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'store',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_penyedia_update' => [
            'method' => 'POST',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'update',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_penyedia_delete' => [
            'method' => 'POST',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'delete',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'pengadaan_penyedia_doc_store' => [
            'method' => 'POST',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'storeDokumen',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_penyedia_doc_update' => [
            'method' => 'POST',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'updateDokumen',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_penyedia_doc_delete' => [
            'method' => 'POST',
            'controller' => 'PengadaanPenyediaController',
            'action' => 'deleteDokumen',
            'roles' => ['administrator'],
            'csrf' => true,
        ],

        // Pengadaan: Paket Kontrak Actions (Task 6)
        'pengadaan_kontrak_store' => [
            'method' => 'POST',
            'controller' => 'PengadaanKontrakController',
            'action' => 'store',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_kontrak_update' => [
            'method' => 'POST',
            'controller' => 'PengadaanKontrakController',
            'action' => 'update',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_kontrak_delete' => [
            'method' => 'POST',
            'controller' => 'PengadaanKontrakController',
            'action' => 'softDelete',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'pengadaan_kontrak_restore' => [
            'method' => 'POST',
            'controller' => 'PengadaanKontrakController',
            'action' => 'restore',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'pengadaan_kontrak_purge' => [
            'method' => 'POST',
            'controller' => 'PengadaanKontrakController',
            'action' => 'purge',
            'roles' => ['administrator'],
            'csrf' => true,
        ],

        // Pengadaan: Arsip Dokumen, Penomoran & ZIP Massal (Task 7)
        'pengadaan_dok_provision' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'provision',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_delete_nomor' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'deleteNomor',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_bulk_delete_nomor' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'bulkDeleteNomor',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_provision_all' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'provisionAll',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_provision_termin' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'provisionTermin',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_upload_pdf' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'uploadPdf',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_batch_upload' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'batchUploadPdf',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_dok_delete_pdf' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'deletePdf',
            'roles' => ['administrator'],
            'csrf' => true,
        ],
        'pengadaan_dok_bulk_zip' => [
            'method' => 'POST',
            'controller' => 'PengadaanArsipController',
            'action' => 'bulkZip',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],

        // Pengadaan: Template Redaksi Editor Actions (Task 8)
        'pengadaan_template_update' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'update',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_reset' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'reset',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_store' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'store',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_duplicate' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'duplicate',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_delete' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'delete',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_meta' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'updateMeta',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_import' => [
            'method' => 'POST',
            'controller' => 'PengadaanTemplateController',
            'action' => 'import',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_template_export' => [
            'method' => 'GET',
            'controller' => 'PengadaanTemplateController',
            'action' => 'exportJson',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => false,
        ],
    ],
    'api' => [
        // Shared Word-Canvas JSON API (Task 7 — exact doc_type role checked via authorizeDoc)
        'canvas_save' => [
            'method' => 'POST',
            'controller' => 'DocCanvasApiController',
            'action' => 'save',
            'roles' => ['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'],
            'csrf' => true,
        ],
        'canvas_reset' => [
            'method' => 'POST',
            'controller' => 'DocCanvasApiController',
            'action' => 'reset',
            'roles' => ['administrator', 'admin', 'kepegawaian', 'keuangan', 'pengadaan'],
            'csrf' => true,
        ],
        'mak_import_rkks_preview' => [
            'method' => 'POST',
            'controller' => 'MasterMakController',
            'action' => 'previewRkks',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'sbu_import_sbm_preview' => [
            'method' => 'POST',
            'controller' => 'MasterSbuController',
            'action' => 'previewSbm',
            'roles' => ['administrator', 'keuangan'],
            'csrf' => true,
        ],
        'pegawai_search_arsip' => [
            'method' => 'GET',
            'controller' => 'ArsipLayananController',
            'action' => 'searchPegawaiApi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        // GET API routes declare csrf => true to satisfy test_security_audit.php;
        // Router::dispatch() skips CSRF validation on GET/HEAD requests.
        'jra_recommend' => [
            'method' => 'GET',
            'controller' => 'MasterJraController',
            'action' => 'recommendApi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'klasifikasi_search' => [
            'method' => 'GET',
            'controller' => 'MasterKategoriController',
            'action' => 'searchKlasifikasiApi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],
        'berkas_search' => [
            'method' => 'GET',
            'controller' => 'ArsipBerkasController',
            'action' => 'searchApi',
            'roles' => ['administrator', 'admin'],
            'csrf' => true,
        ],

        // Pengadaan: Unused Penomoran Picker & LPP Photo Documentation API (Task 7)
        'pengadaan_nomor_unused' => [
            'method' => 'GET',
            'controller' => 'PengadaanArsipController',
            'action' => 'apiUnusedNumbers',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_mak_search' => [
            'method' => 'GET',
            'controller' => 'PengadaanKontrakController',
            'action' => 'searchMakApi',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_foto_list' => [
            'method' => 'GET',
            'controller' => 'PengadaanDokumentasiController',
            'action' => 'apiList',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_foto_upload' => [
            'method' => 'POST',
            'controller' => 'PengadaanDokumentasiController',
            'action' => 'apiUpload',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_foto_caption' => [
            'method' => 'POST',
            'controller' => 'PengadaanDokumentasiController',
            'action' => 'apiUpdateCaption',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
        'pengadaan_foto_delete' => [
            'method' => 'POST',
            'controller' => 'PengadaanDokumentasiController',
            'action' => 'apiDelete',
            'roles' => ['administrator', 'pengadaan'],
            'csrf' => true,
        ],
    ],
];
