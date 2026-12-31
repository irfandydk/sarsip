<?php
declare(strict_types=1);

if (!defined('SARSIP_ROOT')) {
    define('SARSIP_ROOT', dirname(__DIR__));
}

const APP_TIMEZONE = 'Asia/Makassar';
const APP_NAME_DEFAULT = 'E-SAR (Elektronik-Sistem Arsip)';
const UPLOADS_DIR = SARSIP_ROOT . '/uploads';

const ROLES = [
    'administrator',
    'admin',
    'kepegawaian',
    'keuangan',
    'pengadaan',
];

const ROLE_LABELS = [
    'administrator' => 'Administrator',
    'admin' => 'Administrasi & Arsip',
    'kepegawaian' => 'Kepegawaian (Cuti)',
    'keuangan' => 'Keuangan (E-SPPD)',
    'pengadaan' => 'Pengadaan Barang & Jasa',
];

const SPPD_JENIS = [
    'mandiri',
    'kolektif',
];

const SPPD_JENIS_LABELS = [
    'mandiri' => 'Mandiri',
    'kolektif' => 'Kolektif',
];

const SPPD_KATEGORI = [
    'jaldis_umum',
    'operasi_sar',
    'latihan',
    'siaga_khusus',
];

const SPPD_KATEGORI_LABELS = [
    'jaldis_umum' => 'Jaldis Umum',
    'operasi_sar' => 'Operasi SAR',
    'latihan' => 'Latihan',
    'siaga_khusus' => 'Siaga Khusus',
];

const SPPD_MODE_BIAYA = [
    'rincian_lengkap',
    'uang_harian',
];

const SPPD_MODE_BIAYA_LABELS = [
    'rincian_lengkap' => 'Rincian Lengkap',
    'uang_harian' => 'Uang Harian Saja',
];

const SPPD_MEKANISME = [
    'ls_pegawai',
    'ls_bendahara',
    'gup_bendahara',
];

const SPPD_MEKANISME_LABELS = [
    'ls_pegawai' => 'LS Pegawai',
    'ls_bendahara' => 'LS Bendahara',
    'gup_bendahara' => 'GUP Bendahara',
];

const SPPD_ARSIP_JENIS = [
    'sp2d',
    'spm',
    'spp',
    'dokumen_sppd',
    'bukti_pendukung',
    'lainnya',
];

const SPPD_ARSIP_JENIS_LABELS = [
    'sp2d' => 'SP2D',
    'spm' => 'SPM',
    'spp' => 'SPP',
    'dokumen_sppd' => 'Dokumen SPPD / SPTJM',
    'bukti_pendukung' => 'Bukti Pendukung (Kuitansi/Tiket/Hotel)',
    'lainnya' => 'Dokumen Lainnya',
];

const SPPD_ARSIP_JENIS_ORDER = [
    'sp2d' => 1000,
    'spm' => 2000,
    'spp' => 3000,
    'dokumen_sppd' => 4000,
    'bukti_pendukung' => 5000,
    'lainnya' => 6000,
];

date_default_timezone_set(APP_TIMEZONE);
