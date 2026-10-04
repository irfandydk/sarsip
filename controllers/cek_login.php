<?php 
// File: sarsip/cek_login.php
session_start();
include 'config/koneksi.php';

// Validasi Input Dasar
if(empty($_POST['username']) || empty($_POST['password'])) {
    header("location:index.php?pesan=gagal"); exit;
}

$username = $_POST['username'];
$password = md5($_POST['password']); 

// -----------------------------------------------------------
// PERBAIKAN SECURITY: MENGGUNAKAN PREPARED STATEMENT
// -----------------------------------------------------------

// 1. Siapkan Template Query (Gunakan tanda tanya ?)
$stmt = $koneksi->prepare("SELECT * FROM users WHERE username = ? AND password = ?");

// 2. Binding Parameter ('ss' artinya: string, string)
$stmt->bind_param("ss", $username, $password);

// 3. Eksekusi
$stmt->execute();

// 4. Ambil Hasil
$result = $stmt->get_result();
$cek    = $result->num_rows;

if($cek > 0){
    $row = $result->fetch_assoc();
    
    $_SESSION['username']     = $username;
    $_SESSION['id_user']      = $row['id_user'];
    $_SESSION['nama']         = $row['nama_lengkap'];
    $_SESSION['nama_lengkap'] = $row['nama_lengkap']; // For compatibility with sidebar_menu.php
    $_SESSION['role']         = $row['role']; 
    $_SESSION['status']       = "login";

    header("location:index.php?page=dashboard");
} else {
    header("location:index.php?pesan=gagal");
}

// Tutup statement
$stmt->close();
?>