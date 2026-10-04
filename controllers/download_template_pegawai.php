<?php
session_start();
if(!in_array($_SESSION['role'], ['admin', 'kepegawaian'])){ die("Akses Ditolak"); }

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=format_import_pegawai.csv');

$output = fopen('php://output', 'w');
fputs($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // Tambahkan BOM untuk Excel
fputcsv($output, array('Nama Lengkap', 'NIP', 'Jabatan', 'Unit Kerja', 'TMT CPNS (YYYY-MM-DD)', 'No HP'), ';');
fputcsv($output, array('Budi Santoso', '199001012020121001', 'Staf Administrasi', 'Bagian Umum', '2020-12-01', '081234567890'), ';');
fclose($output);
?>
