<?php
// File: sarsip/controllers/proses_pejabat.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login" || $_SESSION['role'] != 'admin'){
    header("location:index.php?page=login"); exit;
}

$aksi = isset($_REQUEST['aksi']) ? $_REQUEST['aksi'] : '';

if($aksi == 'tambah'){
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $nip = mysqli_real_escape_string($koneksi, $_POST['nip']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    
    $stmt = $koneksi->prepare("INSERT INTO pejabat (nama_lengkap, nip, jabatan) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nama, $nip, $jabatan);
    if($stmt->execute()){
        header("location:index.php?page=data_pejabat&msg=add_ok");
    } else {
        header("location:index.php?page=data_pejabat&msg=err");
    }
}
elseif($aksi == 'edit'){
    $id = (int)$_POST['id_pejabat'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $nip = mysqli_real_escape_string($koneksi, $_POST['nip']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    $is_active = $_POST['is_active'];
    
    $stmt = $koneksi->prepare("UPDATE pejabat SET nama_lengkap=?, nip=?, jabatan=?, is_active=? WHERE id_pejabat=?");
    $stmt->bind_param("ssssi", $nama, $nip, $jabatan, $is_active, $id);
    if($stmt->execute()){
        header("location:index.php?page=data_pejabat&msg=edit_ok");
    } else {
        header("location:index.php?page=data_pejabat&msg=err");
    }
}
elseif($aksi == 'hapus'){
    $id = (int)$_GET['id'];
    $stmt = $koneksi->prepare("DELETE FROM pejabat WHERE id_pejabat=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()){
        header("location:index.php?page=data_pejabat&msg=del_ok");
    } else {
        header("location:index.php?page=data_pejabat&msg=err");
    }
}
?>
