<?php
// File: sarsip/logic/backup_data.php

if(!defined('ACCESS_ALLOWED')){ die("Akses langsung ditolak!"); }

// Cek Hak Akses (Hanya Admin)
if($_SESSION['role'] != 'admin'){
    echo "<script>alert('Hanya Admin yang boleh mengakses halaman ini!'); window.location='index.php?page=dashboard';</script>";
    exit;
}

// 1. Ambil Nama Database
$db_name_query = mysqli_query($koneksi, "SELECT DATABASE()");
$db_name = mysqli_fetch_row($db_name_query)[0];

// 2. Hitung Ukuran Database (MB)
$size_query = mysqli_query($koneksi, "
    SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
    FROM information_schema.TABLES 
    WHERE table_schema = '$db_name'
");
$db_size = mysqli_fetch_assoc($size_query)['size_mb'];

// 3. Hitung Jumlah Tabel
$tables_query = mysqli_query($koneksi, "SHOW TABLES");
$total_tables = mysqli_num_rows($tables_query);

// 4. Hitung Total File Upload (Estimasi)
$upload_dir = 'uploads/';
$total_files = 0;
$total_size_files = 0;

if (is_dir($upload_dir)) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($upload_dir));
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $total_files++;
            $total_size_files += $file->getSize();
        }
    }
}
// Konversi ke MB
$files_size_mb = round($total_size_files / 1024 / 1024, 2);
?>