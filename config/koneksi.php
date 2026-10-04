<?php
// [BARU] Mencegah Direct Access
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header("Location: ../index.php");
    exit;
}

// File: /config/koneksi.php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_sarsip";

// Melakukan koneksi
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}

// Set base URL
$base_url = "http://localhost/sarsip/";

// --- [FITUR ASLI] AMBIL CONFIG LOGO ---
// Kita bungkus dalam try-catch agar jika tabel belum ada, tidak error fatal
try {
    $q_set = mysqli_query($koneksi, "SELECT * FROM app_settings WHERE id=1");
    if($q_set && mysqli_num_rows($q_set) > 0){
        $d_set = mysqli_fetch_assoc($q_set);
        $logo_db = $d_set['logo_path'];
        $app_name = $d_set['nama_aplikasi'];
    } else {
        $logo_db = "";
        $app_name = "SARSIP";
    }
} catch (Exception $e) {
    $logo_db = "";
    $app_name = "SARSIP";
}

// Cek file fisik
if(!empty($logo_db) && file_exists(__DIR__ . "/../assets/" . $logo_db)){
    $logo_url = "assets/" . $logo_db;
} else {
    $logo_url = "https://via.placeholder.com/150?text=Logo";
}
?>