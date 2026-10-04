<?php
// File: sarsip/proses_dokumen.php

session_start();
include 'config/koneksi.php';

// 1. CEK LOGIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'user';
$aksi = isset($_REQUEST['aksi']) ? $_REQUEST['aksi'] : ''; 
$session_id_user = $_SESSION['id_user'];

// ======================================================================
// FUNGSI CEK HAK AKSES (Validasi Server Side)
// ======================================================================
function is_allowed($role, $category){
    if($role == 'admin') return true;
    
    $personal_cats = ['Arsip Lainnya', 'SK Kepegawaian', 'SKP', 'Sertifikat', 'Ijazah', 'KGB', 'Dokumen Pribadi Lainnya'];
    
    $map = [
        'pic_admin'      => ['Surat Masuk', 'Surat Keluar', 'SK', 'Surat Perintah', 'Surat Pernyataan'],
        'pic_keuangan'   => ['Arsip Keuangan'],
        'pic_ops'        => ['Arsip Operasi SAR'],
        'pic_sumberdaya' => ['Arsip Sumberdaya'],
        'user'           => $personal_cats 
    ];
    
    if(isset($map[$role])){ if(in_array($category, $map[$role])) return true; }
    if($role == 'user' && in_array($category, $personal_cats)) return true;
    
    return false;
}

// ======================================================================
// 1. PROSES TAMBAH (INSERT)
// ======================================================================
if($_SERVER['REQUEST_METHOD'] == 'POST' && $aksi == 'tambah'){
    
    // Validasi data
    if(empty($_POST['nomor_surat']) || empty($_POST['kategori']) || empty($_POST['waktu_retensi'])){
        header("location:index.php?page=input_arsip&pesan=gagal"); exit;
    }

    $nomor      = $_POST['nomor_surat'];
    $tgl_surat  = $_POST['tgl_surat'];
    $judul      = $_POST['judul'];
    $kategori_final = $_POST['kategori'];
    $kode_klas  = $_POST['kode_klasifikasi'];
    $asal       = !empty($_POST['asal_surat']) ? $_POST['asal_surat'] : NULL;
    $tujuan     = !empty($_POST['tujuan_surat']) ? $_POST['tujuan_surat'] : NULL;
    
    // Hitung tgl_retensi berdasarkan waktu_retensi
    $wr = $_POST['waktu_retensi'];
    $tgl_retensi = NULL;
    if($wr == '5 Tahun') {
        $tgl_retensi = date('Y-m-d', strtotime('+5 years', strtotime($tgl_surat)));
    } else if($wr == '10 Tahun') {
        $tgl_retensi = date('Y-m-d', strtotime('+10 years', strtotime($tgl_surat)));
    } // Jika Permanen, biarkan NULL

    $tgl_upload = date('Y-m-d H:i:s');
    
    // Default Owner and Visibility
    $id_user_owner = $session_id_user;
    $visibility    = 'public';

    if(!empty($_FILES['file_dokumen']['name'])){
        
        if ($_FILES['file_dokumen']['error'] !== UPLOAD_ERR_OK) {
            header("location:index.php?page=input_arsip&pesan=gagal"); exit;
        }

        $filename = $_FILES['file_dokumen']['name'];
        $tmp_name = $_FILES['file_dokumen']['tmp_name'];
        $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if($ext == 'pdf'){
            $target_dir = __DIR__ . "/../uploads/doc_asli/";
            if(!file_exists($target_dir)) mkdir($target_dir, 0777, true);

            $clean_cat    = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $kategori_final), 0, 5));
            $new_filename = $clean_cat . "_" . date('YmdHis') . "_" . rand(100,999) . ".pdf";
            $path_upload  = $target_dir . $new_filename;
            
            if(move_uploaded_file($tmp_name, $path_upload)){
                $file_hash = hash_file('sha256', $path_upload);

                $query = "INSERT INTO documents (nomor_surat, tgl_surat, judul, kategori, kode_klasifikasi, file_path, id_user, created_at, file_hash, visibility, asal_surat, tujuan_surat, tgl_retensi, status_retensi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif')";
                
                if($stmt = $koneksi->prepare($query)){
                    $stmt->bind_param("ssssssissssss", 
                        $nomor, $tgl_surat, $judul, $kategori_final, $kode_klas, $new_filename, $id_user_owner, $tgl_upload, $file_hash, $visibility, $asal, $tujuan, $tgl_retensi
                    );
                    
                    if($stmt->execute()){
                        $id_doc_baru = $stmt->insert_id;

                        // Update status penomoran jika ada
                        if(!empty($_POST['id_penomoran'])){
                            $id_p = (int)$_POST['id_penomoran'];
                            mysqli_query($koneksi, "UPDATE penomoran_surat SET status_terpakai='sudah' WHERE id_penomoran=$id_p");
                        }

                        // Insert Signers jika ada (Pejabat TTD QR Code)
                        if(!empty($_POST['pejabat_ttd'])){
                            foreach($_POST['pejabat_ttd'] as $id_signer){
                                $id_s = (int)$id_signer;
                                mysqli_query($koneksi, "INSERT INTO doc_signers (id_doc, id_pejabat, status) VALUES ($id_doc_baru, $id_s, 'pending')");
                            }
                        }

                        header("location:index.php?page=data_dokumen&pesan=dokumen_berhasil");
                    } else { die("Error DB: " . $stmt->error); }
                    $stmt->close();
                }
            } else { header("location:index.php?page=input_arsip&pesan=gagal"); exit; }
        } else { header("location:index.php?page=input_arsip&pesan=gagal"); exit; }
    } else { header("location:index.php?page=input_arsip&pesan=gagal"); exit; }
}


// ======================================================================
// 2. PROSES UPDATE
// ======================================================================
elseif($aksi == 'update' && isset($_POST['id_doc'])){
    
    $id_doc     = (int)$_POST['id_doc'];
    $nomor      = $_POST['nomor'];
    $tgl_surat  = !empty($_POST['tgl_surat']) ? $_POST['tgl_surat'] : NULL;
    $judul      = $_POST['judul'];
    $kategori   = $_POST['kategori']; 
    $visibility = isset($_POST['visibility']) ? $_POST['visibility'] : 'public';
    $asal       = !empty($_POST['asal_surat']) ? $_POST['asal_surat'] : NULL;
    $tujuan     = !empty($_POST['tujuan_surat']) ? $_POST['tujuan_surat'] : NULL;

    $personal_cats_check = ['SK Kepegawaian', 'SKP', 'Sertifikat', 'Ijazah', 'KGB', 'Dokumen Pribadi Lainnya', 'Arsip Lainnya'];
    
    if(in_array($kategori, $personal_cats_check)){
        $kode_klas = '-';
        $visibility = 'private';
        if($role == 'admin' && !empty($_POST['id_pemilik'])){
             $new_owner = (int)$_POST['id_pemilik'];
             $stmt_own = $koneksi->prepare("UPDATE documents SET id_user=? WHERE id_doc=?");
             $stmt_own->bind_param("ii", $new_owner, $id_doc);
             $stmt_own->execute();
             $stmt_own->close();
        }
    } else {
        $kode_klas = !empty($_POST['kode_klasifikasi']) ? $_POST['kode_klasifikasi'] : NULL;
    }

    // UPDATE RETENSI & STOP ARSIP
    $retensi_upd = isset($_POST['retensi_update']) ? $_POST['retensi_update'] : 'tetap';
    $new_tgl_retensi = null;
    $new_status_retensi = 'aktif'; 
    $update_retensi_flag = false;

    if($retensi_upd != 'tetap'){
        $update_retensi_flag = true;
        if($retensi_upd == 'force_inaktif'){
            $new_tgl_retensi = date('Y-m-d', strtotime('-1 day')); 
            $new_status_retensi = 'inaktif';
        } 
        elseif($retensi_upd == 'permanen'){ 
            $new_tgl_retensi = NULL; 
        } 
        else { 
            $new_tgl_retensi = date('Y-m-d', strtotime("+$retensi_upd years")); 
        }
    }

    $sql = "UPDATE documents SET nomor_surat=?, tgl_surat=?, judul=?, kategori=?, kode_klasifikasi=?, visibility=?, asal_surat=?, tujuan_surat=?";
    if($update_retensi_flag) $sql .= ", tgl_retensi=?, status_retensi=?";
    $sql .= " WHERE id_doc=?";

    if($stmt = $koneksi->prepare($sql)){
        if($update_retensi_flag){
            $stmt->bind_param("ssssssssssi", $nomor, $tgl_surat, $judul, $kategori, $kode_klas, $visibility, $asal, $tujuan, $new_tgl_retensi, $new_status_retensi, $id_doc);
        } else {
            $stmt->bind_param("ssssssssi", $nomor, $tgl_surat, $judul, $kategori, $kode_klas, $visibility, $asal, $tujuan, $id_doc);
        }
        $stmt->execute();
        $stmt->close();
    }

    if(!empty($_FILES['file_dokumen']['name'])){
        $filename = $_FILES['file_dokumen']['name'];
        $tmp_name = $_FILES['file_dokumen']['tmp_name'];
        $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if($ext == 'pdf'){
            $target_dir = __DIR__ . "/../uploads/doc_asli/";
            if(!file_exists($target_dir)) mkdir($target_dir, 0777, true);

            $q_path = mysqli_query($koneksi, "SELECT file_path FROM documents WHERE id_doc='$id_doc'");
            $d_path = mysqli_fetch_assoc($q_path);
            if($d_path && file_exists($target_dir.$d_path['file_path'])) unlink($target_dir.$d_path['file_path']);
            
            $clean_cat = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $kategori), 0, 5));
            $new_filename = $clean_cat . "_" . date('YmdHis') . "_" . rand(100,999) . ".pdf";
            
            if(move_uploaded_file($tmp_name, $target_dir . $new_filename)){
                $file_hash = hash_file('sha256', $target_dir . $new_filename);
                $stmt_upd = $koneksi->prepare("UPDATE documents SET file_path=?, file_hash=? WHERE id_doc=?");
                $stmt_upd->bind_param("ssi", $new_filename, $file_hash, $id_doc);
                $stmt_upd->execute();
                $stmt_upd->close();
            }
        }
    }

    // UPDATE PENANDATANGAN
    if(isset($_POST['pejabat_ttd']) && is_array($_POST['pejabat_ttd'])){
        // Hapus semua signer yang MASIH PENDING
        mysqli_query($koneksi, "DELETE FROM doc_signers WHERE id_doc='$id_doc' AND status='pending'");
        
        // Cek mana saja yang SUDAH SIGNED
        $q_signed = mysqli_query($koneksi, "SELECT id_pejabat FROM doc_signers WHERE id_doc='$id_doc' AND status='signed'");
        $signed_arr = [];
        while($rs = mysqli_fetch_assoc($q_signed)){ $signed_arr[] = $rs['id_pejabat']; }

        foreach($_POST['pejabat_ttd'] as $id_signer){
            $id_signer = (int)$id_signer;
            // Jika tidak ada di array signed, insert sebagai pending
            if(!in_array($id_signer, $signed_arr)){
                mysqli_query($koneksi, "INSERT INTO doc_signers (id_doc, id_pejabat, status) VALUES ('$id_doc', '$id_signer', 'pending')");
            }
        }
    }

    header("location:index.php?page=data_dokumen&pesan=update");
}

// ======================================================================
// 3. PROSES HAPUS (SATU)
// ======================================================================
elseif($aksi == 'hapus' && isset($_GET['id'])){
    $id = (int)$_GET['id'];
    $q = mysqli_query($koneksi, "SELECT file_path, id_user FROM documents WHERE id_doc='$id'");
    $d = mysqli_fetch_assoc($q);
    
    if($d){
        // Cek kepemilikan
        if($role != 'admin' && $role != 'kepegawaian' && $d['id_user'] != $session_id_user){
            header("location:index.php?page=data_dokumen&pesan=gagal"); exit;
        }

        $path_asli = __DIR__ . "/../uploads/doc_asli/" . $d['file_path'];
        $path_sign = __DIR__ . "/../uploads/doc_signed/SIGNED_" . $d['file_path'];
        
        if(file_exists($path_asli)) unlink($path_asli);
        if(file_exists($path_sign)) unlink($path_sign);
        
        mysqli_query($koneksi, "DELETE FROM documents WHERE id_doc='$id'");
    }
    
    header("location:index.php?page=data_dokumen&pesan=hapus");
} 

// ======================================================================
// 4. PROSES HAPUS BANYAK (BULK DELETE) - [RESTORED]
// ======================================================================
elseif($aksi == 'hapus_banyak' && !empty($_POST['pilih'])){
    foreach($_POST['pilih'] as $id){
        $id = (int)$id;
        $q = mysqli_query($koneksi, "SELECT file_path, id_user FROM documents WHERE id_doc='$id'");
        $d = mysqli_fetch_assoc($q);
        if($d){
            // Cek kepemilikan
            if($role != 'admin' && $role != 'kepegawaian' && $d['id_user'] != $session_id_user) continue;

            $path_asli = __DIR__ . "/../uploads/doc_asli/" . $d['file_path'];
            $path_sign = __DIR__ . "/../uploads/doc_signed/SIGNED_" . $d['file_path'];
            
            if(file_exists($path_asli)) unlink($path_asli);
            if(file_exists($path_sign)) unlink($path_sign);
            
            mysqli_query($koneksi, "DELETE FROM documents WHERE id_doc='$id'");
        }
    }
    header("location:index.php?page=data_dokumen&pesan=hapus"); // Gunakan pesan=hapus agar sweetalert muncul
}

// ======================================================================
// 5. PROSES DOWNLOAD ZIP (BULK DOWNLOAD) - [RESTORED]
// ======================================================================
elseif($aksi == 'download_zip' && !empty($_POST['pilih'])){
    // Disable error display agar tidak merusak binary ZIP
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('memory_limit', '512M'); // Tambah memory untuk ZIP process

    $zip_name = "Arsip_SARSIP_" . date('Ymd_His') . ".zip";
    $zip_path = __DIR__ . "/../uploads/" . $zip_name; 
    
    // Pastikan folder uploads ada
    if(!file_exists(__DIR__ . "/../uploads/")) mkdir(__DIR__ . "/../uploads/", 0777, true);

    $zip = new ZipArchive();
    if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        die("Gagal membuat file ZIP sementara di server.");
    }

    $stmt_sel = $koneksi->prepare("SELECT file_path, judul, nomor_surat FROM documents WHERE id_doc = ?");
    $files_added = 0;

    foreach($_POST['pilih'] as $id){
        $stmt_sel->bind_param("i", $id); 
        $stmt_sel->execute(); 
        $r = $stmt_sel->get_result()->fetch_assoc();
        
        if($r){
            $path_asli   = __DIR__ . "/../uploads/doc_asli/" . $r['file_path'];
            $path_signed = __DIR__ . "/../uploads/doc_signed/SIGNED_" . $r['file_path'];
            
            // Prioritaskan file Signed, jika tidak ada baru file Asli
            $file_to_add = null;
            if(file_exists($path_signed)) {
                $file_to_add = $path_signed;
            } elseif(file_exists($path_asli)) {
                $file_to_add = $path_asli;
            }

            if($file_to_add){
                $ext = pathinfo($r['file_path'], PATHINFO_EXTENSION);
                
                // Bersihkan nama file dalam ZIP agar rapi
                $clean_judul = preg_replace('/[^A-Za-z0-9_\- ]/', '', $r['judul']);
                if(empty($clean_judul)) $clean_judul = "Dokumen_" . $id;
                
                // Format Nama di Zip: [Nomor] Judul.pdf
                $zip_filename = $clean_judul . "." . $ext;
                
                $zip->addFile($file_to_add, $zip_filename);
                $files_added++;
            }
        }
    }
    $stmt_sel->close(); 
    $zip->close();

    // Serve Download
    if (file_exists($zip_path) && $files_added > 0) {
        if (ob_get_level()) { ob_end_clean(); } // Bersihkan buffer output
        
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($zip_name) . '"');
        header('Content-Length: ' . filesize($zip_path));
        header('Pragma: no-cache');
        header('Expires: 0');
        
        readfile($zip_path);
        
        // Hapus file zip sementara setelah didownload
        unlink($zip_path); 
        exit;
    } else {
        header("location:index.php?page=data_dokumen&pesan=gagal"); exit;
    }

} else {
    // Default redirect
    header("location:index.php?page=data_dokumen");
}
?>