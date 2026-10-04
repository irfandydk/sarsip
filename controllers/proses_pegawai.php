<?php
// File: sarsip/proses_pegawai.php
session_start();
include 'config/koneksi.php';

if(!in_array($_SESSION['role'], ['admin', 'kepegawaian'])){ die("Akses Ditolak"); }

$aksi = isset($_POST['aksi']) ? $_POST['aksi'] : (isset($_GET['aksi']) ? $_GET['aksi'] : '');

if($aksi == 'tambah'){
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $nip = mysqli_real_escape_string($koneksi, $_POST['nip']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    $unit_kerja = mysqli_real_escape_string($koneksi, $_POST['unit_kerja']);
    $tmt_cpns = !empty($_POST['tmt_cpns']) ? $_POST['tmt_cpns'] : NULL;
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);

    $q = "INSERT INTO pegawai (nama_lengkap, nip, jabatan, unit_kerja, tmt_cpns, no_hp) 
          VALUES ('$nama', '$nip', '$jabatan', '$unit_kerja', " . ($tmt_cpns ? "'$tmt_cpns'" : "NULL") . ", '$no_hp')";
    
    if(mysqli_query($koneksi, $q)){
        header("location:index.php?page=data_pegawai&pesan=pegawai_berhasil"); exit;
    } else {
        echo "Error: ".mysqli_error($koneksi);
    }
}
elseif($aksi == 'update'){
    $id = (int)$_POST['id_pegawai'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $nip = mysqli_real_escape_string($koneksi, $_POST['nip']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    $unit_kerja = mysqli_real_escape_string($koneksi, $_POST['unit_kerja']);
    $tmt_cpns = !empty($_POST['tmt_cpns']) ? $_POST['tmt_cpns'] : NULL;
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);

    $tmt_sql = $tmt_cpns ? "'$tmt_cpns'" : "NULL";
    $q = "UPDATE pegawai SET nama_lengkap='$nama', nip='$nip', jabatan='$jabatan', unit_kerja='$unit_kerja', tmt_cpns=$tmt_sql, no_hp='$no_hp' WHERE id_pegawai='$id'";
    
    if(mysqli_query($koneksi, $q)){
        header("location:index.php?page=data_pegawai&pesan=sukses_update"); exit;
    } else {
        echo "Error: ".mysqli_error($koneksi);
    }
}
elseif($aksi == 'hapus'){
    $id = (int)$_POST['id_pegawai'];
    if(mysqli_query($koneksi, "DELETE FROM pegawai WHERE id_pegawai='$id'")){
        header("location:index.php?page=data_pegawai&pesan=pegawai_hapus"); exit;
    }
}
elseif($aksi == 'import'){
    if(!empty($_FILES['file_csv']['name'])){
        $file = $_FILES['file_csv']['tmp_name'];
        $handle = fopen($file, "r");
        $row = 0;
        
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $row++;
            if($row == 1) continue; // Skip header
            
            $nama = mysqli_real_escape_string($koneksi, $data[0]);
            $nip = mysqli_real_escape_string($koneksi, $data[1]);
            $jabatan = mysqli_real_escape_string($koneksi, $data[2]);
            $unit = mysqli_real_escape_string($koneksi, $data[3]);
            $tmt = !empty($data[4]) ? mysqli_real_escape_string($koneksi, $data[4]) : NULL;
            $nohp = mysqli_real_escape_string($koneksi, $data[5]);
            
            if(!empty($nama)){
                $tmt_sql = $tmt ? "'$tmt'" : "NULL";
                mysqli_query($koneksi, "INSERT INTO pegawai (nama_lengkap, nip, jabatan, unit_kerja, tmt_cpns, no_hp) VALUES ('$nama', '$nip', '$jabatan', '$unit', $tmt_sql, '$nohp')");
            }
        }
        fclose($handle);
        header("location:index.php?page=data_pegawai&pesan=import_berhasil"); exit;
    }
}
?>
