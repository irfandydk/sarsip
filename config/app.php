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
];

const ROLE_LABELS = [
    'administrator' => 'Administrator',
    'admin' => 'Administrasi & Arsip',
    'kepegawaian' => 'Kepegawaian (Cuti)',
    'keuangan' => 'Keuangan (E-SPPD)',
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

date_default_timezone_set(APP_TIMEZONE);
