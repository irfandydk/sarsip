<?php
// File: sarsip/proses_user.php
session_start();
include 'config/koneksi.php';

// 1. CEK AKSES ADMIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login" || $_SESSION['role'] != 'admin'){
    header("location:index.php?page=login"); exit;
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';
if(isset($_POST['simpan_user'])) $aksi = 'tambah';
if(isset($_POST['edit_user']))   $aksi = 'update';

// ==========================================================
// A. TAMBAH USER
// ==========================================================
if($aksi == 'tambah'){
    $username = $_POST['username'];
    $nama     = $_POST['nama_lengkap'];
    $role     = $_POST['role'];
    $nip      = $_POST['nip'];
    $jabatan  = $_POST['jabatan'];
    $unit     = $_POST['unit_kerja'];
    $instansi = $_POST['instansi'];
    $tmt_cpns = !empty($_POST['tmt_cpns']) ? $_POST['tmt_cpns'] : NULL;
    $no_hp    = $_POST['no_hp'];
    
    // Validasi: Cek Username Kembar
    $stmt = $koneksi->prepare("SELECT id_user FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if($stmt->get_result()->num_rows > 0){
        header("location:index.php?page=data_user&pesan=gagal_username"); 
        exit;
    }

    $password = md5($_POST['password']);
    $stmt = $koneksi->prepare("INSERT INTO users (username, password, nama_lengkap, role, nip, jabatan, unit_kerja, instansi, tmt_cpns, no_hp, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssssssssss", $username, $password, $nama, $role, $nip, $jabatan, $unit, $instansi, $tmt_cpns, $no_hp);
    
    if($stmt->execute()){
        header("location:index.php?page=data_user&pesan=tambah_sukses");
    } else {
        header("location:index.php?page=data_user&pesan=gagal");
    }
}

// ==========================================================
// B. UPDATE USER
// ==========================================================
elseif($aksi == 'update'){
    $id       = (int)$_POST['id_user'];
    $username = $_POST['username'];
    $nama     = $_POST['nama_lengkap'];
    $role     = $_POST['role'];
    $nip      = $_POST['nip'];
    $jabatan  = $_POST['jabatan'];
    $unit     = $_POST['unit_kerja'];
    $instansi = $_POST['instansi'];
    $tmt_cpns = !empty($_POST['tmt_cpns']) ? $_POST['tmt_cpns'] : NULL;
    $no_hp    = $_POST['no_hp'];

    // Validasi: Cek Username (kecuali punya sendiri)
    $stmt = $koneksi->prepare("SELECT id_user FROM users WHERE username=? AND id_user != ?");
    $stmt->bind_param("si", $username, $id);
    $stmt->execute();
    if($stmt->get_result()->num_rows > 0){
        header("location:index.php?page=data_user&pesan=gagal_username"); 
        exit;
    }

    if(!empty($_POST['password'])){
        $pass = md5($_POST['password']);
        $stmt = $koneksi->prepare("UPDATE users SET username=?, nama_lengkap=?, role=?, nip=?, jabatan=?, unit_kerja=?, instansi=?, tmt_cpns=?, no_hp=?, password=? WHERE id_user=?");
        $stmt->bind_param("ssssssssssi", $username, $nama, $role, $nip, $jabatan, $unit, $instansi, $tmt_cpns, $no_hp, $pass, $id);
    } else {
        $stmt = $koneksi->prepare("UPDATE users SET username=?, nama_lengkap=?, role=?, nip=?, jabatan=?, unit_kerja=?, instansi=?, tmt_cpns=?, no_hp=? WHERE id_user=?");
        $stmt->bind_param("sssssssssi", $username, $nama, $role, $nip, $jabatan, $unit, $instansi, $tmt_cpns, $no_hp, $id);
    }
    
    if($stmt->execute()){
        header("location:index.php?page=data_user&pesan=update_sukses");
    } else {
        header("location:index.php?page=data_user&pesan=gagal");
    }
}

// ==========================================================
// C. HAPUS USER
// ==========================================================
elseif($aksi == 'hapus'){
    $id = (int)$_GET['id'];
    
    if($id == $_SESSION['id_user']){
        header("location:index.php?page=data_user&pesan=gagal"); exit; // Tidak bisa hapus diri sendiri
    }

    // Hapus Foto Profil Lama
    $stmt = $koneksi->prepare("SELECT foto_path FROM users WHERE id_user=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $d_old = $stmt->get_result()->fetch_assoc();
    if(!empty($d_old['foto_path']) && $d_old['foto_path'] != 'default_profile.png'){
        $path = "uploads/profil/" . $d_old['foto_path'];
        if(file_exists($path)) unlink($path);
    }

    $stmt = $koneksi->prepare("DELETE FROM users WHERE id_user=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()){
        header("location:index.php?page=data_user&pesan=hapus_sukses");
    } else {
        header("location:index.php?page=data_user&pesan=gagal");
    }
}


// ==========================================================
// E. RESET PASSWORD
// ==========================================================
elseif($aksi == 'reset_password'){
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $type = isset($_GET['type']) ? $_GET['type'] : '';
    
    if($id == 0 || !in_array($type, ['admin', 'Kendari2026'])){
        header("location:index.php?page=data_user&pesan=gagal"); exit;
    }
    
    $pass = md5($type);
    $stmt = $koneksi->prepare("UPDATE users SET password=? WHERE id_user=?");
    $stmt->bind_param("si", $pass, $id);
    if($stmt->execute()){
        header("location:index.php?page=data_user&pesan=reset_sukses");
    } else {
        header("location:index.php?page=data_user&pesan=gagal");
    }
}
?>
