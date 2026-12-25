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
 *   - Task 3:  dashboard, profil, data_user, pengaturan, data_pejabat, backup_restore
 *   - Task 4:  master_kategori, penomoran_surat
 *   - Task 5:  input_arsip, surat_arsip, edit_dokumen, arsip_aktif, arsip_inaktif
 *   - Task 6:  laporan_arsip, tanda_tangan, form_ttd, validasi_qr, tools_pdf
 *   - Task 7:  doc_canvas API (save/reset/export_word)
 *   - Task 8:  data_pegawai, data_hari_libur, input_cuti, edit_cuti, riwayat_cuti, rekap_cuti, laporan_cuti, cetak_cuti
 *   - Task 9-11: keuangan_dashboard, master_sbu, master_mak, sppd_*, laporan_keuangan
 */
return [
    'page' => [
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
    ],
    'action' => [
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
    ],
    'api' => [
        // Populated incrementally by subsequent module tasks.
    ],
];
