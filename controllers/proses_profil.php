<?php
// File: sarsip/proses_profil.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login"); exit;
}

$id_user = $_SESSION['id_user'];
$role    = $_SESSION['role'];
$aksi    = isset($_POST['aksi']) ? $_POST['aksi'] : '';

if($aksi == 'request_update'){
    
    // 1. TANGKAP INPUT DATA TEKS
    $nama    = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $nip     = mysqli_real_escape_string($koneksi, $_POST['nip']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    
    // Default Unit Kerja & Instansi (Sesuai Settings)
    $q_set = mysqli_query($koneksi, "SELECT nama_instansi, nama_unit_kerja FROM app_settings LIMIT 1");
    $d_set = mysqli_fetch_assoc($q_set);
    $unit_kerja = mysqli_real_escape_string($koneksi, $d_set['nama_unit_kerja']);
    $instansi   = mysqli_real_escape_string($koneksi, $d_set['nama_instansi']);

    // 2. PASSWORD BARU
    $pass_baru = NULL; 
    if(!empty($_POST['password_baru'])){
        if($_POST['password_baru'] == $_POST['konfirmasi']){
            $pass_baru = md5($_POST['password_baru']);
        } else {
            header("location:index.php?page=profil&pesan=password_mismatch");
            exit;
        }
    }

    // 3. UPLOAD FOTO (ALL ROLES SUPPORTED)
    $foto_name = NULL;
    
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK){
        $filename = $_FILES['foto']['name'];
        $tmp      = $_FILES['foto']['tmp_name'];
        $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $valid    = ['jpg','jpeg','png'];

        if(in_array($ext, $valid)){
            // Buat Folder jika belum ada
            $dir = "uploads/profil/";
            if(!is_dir($dir)){
                mkdir($dir, 0777, true);
            }

            // Nama File Unik
            $new_name = "PROFIL_" . $id_user . "_" . date('YmdHis') . "." . $ext;
            $destination = $dir . $new_name;
            
            // Pindahkan File
            if(move_uploaded_file($tmp, $destination)){
                $foto_name = $new_name;
                
                // Hapus foto lama jika ada
                $q_old = mysqli_query($koneksi, "SELECT foto_path FROM users WHERE id_user='$id_user'");
                $d_old = mysqli_fetch_assoc($q_old);
                if(!empty($d_old['foto_path']) && $d_old['foto_path'] != 'default_profile.png'){
                    $old_path = $dir . $d_old['foto_path'];
                    if(file_exists($old_path)){
                        @unlink($old_path);
                    }
                }
            } else {
                header("location:index.php?page=profil&pesan=foto_gagal");
                exit;
            }
        } else {
            header("location:index.php?page=profil&pesan=foto_invalid");
            exit;
        }
    }

    // 4. LOGIKA SIMPAN (DIRECT UPDATE UNTUK SEMUA ROLE)
    $sql_pass = (!empty($pass_baru)) ? ", password='$pass_baru'" : "";
    $sql_foto = (!empty($foto_name)) ? ", foto_path='$foto_name'" : "";

    $q = "UPDATE users SET 
          nama_lengkap='$nama', nip='$nip', jabatan='$jabatan', unit_kerja='$unit_kerja', instansi='$instansi' 
          $sql_pass $sql_foto 
          WHERE id_user='$id_user'";
    
    if(mysqli_query($koneksi, $q)){
        $_SESSION['nama_lengkap'] = $nama; 
        header("location:index.php?page=profil&pesan=profil_updated");
        exit;
    } else {
        echo "Error DB: " . mysqli_error($koneksi);
    }
}
?>