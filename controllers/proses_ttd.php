<?php 
// File: sarsip/proses_ttd.php

// --- DEBUGGING (Hapus tanda // jika masih error) ---
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
// ---------------------------------------------------

session_start();
include 'config/koneksi.php';
require 'vendor/autoload.php';

use setasign\Fpdi\Fpdi;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;

// Pastikan user login
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login"); exit;
}

if(isset($_POST['proses_ttd'])){
    $id_doc   = $_POST['id_doc'];
    
    // 1. TENTUKAN SIGNER ID (PEJABAT)
    if(isset($_POST['signer_id']) && !empty($_POST['signer_id'])){
        $id_pejabat = $_POST['signer_id'];
    } else {
        echo "<script>alert('Pilih Pejabat Penandatangan terlebih dahulu!'); window.location='index.php?page=tanda_tangan';</script>"; exit;
    }

    // ============================================================
    // KEAMANAN 1: CEK DUPLIKASI (PREPARED STATEMENT)
    // ============================================================
    $stmt_cek = $koneksi->prepare("SELECT id_sign, status FROM doc_signers WHERE id_doc = ? AND id_pejabat = ?");
    $stmt_cek->bind_param("ii", $id_doc, $id_pejabat);
    $stmt_cek->execute();
    $result_cek = $stmt_cek->get_result();
    
    $existing_sign = false;
    $id_sign_existing = null;
    
    if($row_cek = $result_cek->fetch_assoc()){
        if($row_cek['status'] == 'signed'){
            $stmt_cek->close();
            echo "<script>alert('GAGAL: Pejabat ini sudah menandatangani dokumen ini sebelumnya!'); window.location='index.php?page=tanda_tangan';</script>"; 
            exit;
        } else {
            $existing_sign = true;
            $id_sign_existing = $row_cek['id_sign'];
        }
    }
    $stmt_cek->close();

    // Ambil Data Posisi TTD
    $qr_list_json = $_POST['qr_list']; 
    $qr_list      = json_decode($qr_list_json, true);
    if(empty($qr_list)) { 
        echo "<script>alert('Error: Data Posisi QR kosong. Silakan atur posisi TTD di halaman sebelumnya.'); window.location='index.php?page=tanda_tangan';</script>"; exit; 
    }

    // ============================================================
    // KEAMANAN 2: AMBIL DATA DOKUMEN (PREPARED STATEMENT)
    // ============================================================
    $stmt_doc = $koneksi->prepare("SELECT * FROM documents WHERE id_doc = ?");
    $stmt_doc->bind_param("i", $id_doc);
    $stmt_doc->execute();
    $result_doc = $stmt_doc->get_result();
    $doc = $result_doc->fetch_assoc();
    $stmt_doc->close();

    if(!$doc){ die("Dokumen tidak ditemukan di database."); }
    
    // ============================================================
    // 3. KEAMANAN AKSES (LOGIKA ANDA TETAP DIPERTAHANKAN)
    // ============================================================
    if($_SESSION['role'] != 'admin' && $doc['kategori'] != 'Arsip Lainnya' && $doc['uploader_id'] != $_SESSION['id_user']){
        // Jika ingin mengaktifkan proteksi hak akses, hilangkan komentar di bawah:
        // echo "<script>alert('AKSES DITOLAK.'); window.location='index.php?page=data_dokumen';</script>"; exit;
    }

    // ============================================================
    // 4. PERSIAPAN FILE & QR (LOGIKA ANDA TETAP)
    // ============================================================
    $path_asli   = 'uploads/doc_asli/' . $doc['file_path'];
    $path_signed = 'uploads/doc_signed/SIGNED_' . $doc['file_path'];
    
    if (!file_exists('uploads/doc_signed/')) { mkdir('uploads/doc_signed/', 0777, true); }

    // Prioritaskan file yang sudah ditandatangani sebelumnya (Multi-sign)
    if(file_exists($path_signed) && filesize($path_signed) > 0){
        $source_file = $path_signed;
    } else {
        $source_file = $path_asli;
    }
    
    $output_file = $path_signed;

    if(!file_exists($source_file)){ die("Error: File fisik dokumen asli tidak ditemukan di server ($source_file)."); }

    $token_unik = md5(uniqid(rand(), true));
    
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
    $base_url_dinamis = $protocol . "://" . $_SERVER['SERVER_NAME'] . dirname($_SERVER['PHP_SELF']) . "/";
    $url_validasi = $base_url_dinamis . "index.php?page=validasi_qr&hash=" . $doc['file_hash'];
    
    $tempQR = 'temp_qr_' . $id_pejabat . '_' . time() . '.png';

    // --- SETTING QR CODE ---
    $options = new QROptions([
        'version'      => QRCode::VERSION_AUTO,
        'scale'        => 10,
        'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
        'eccLevel'     => EccLevel::H, 
        'imageBase64'  => false,
        'imageTransparent' => false, 
    ]);
    
    try {
        (new QRCode($options))->render($url_validasi, $tempQR);
    } catch (\Exception $e) {
        die("Gagal Membuat QR Code: " . $e->getMessage());
    }

    // --- CUSTOM IMAGE LOGO (LOGIKA ANDA TETAP) ---
    $im_qr = @imagecreatefrompng($tempQR);
    if($im_qr){
        $qr_width = imagesx($im_qr);
        $qr_height = imagesy($im_qr);
        
        // Ambil logo dari database
        $logo_db = "";
        $q_set = mysqli_query($koneksi, "SELECT logo, logo_path FROM app_settings LIMIT 1");
        if($q_set && mysqli_num_rows($q_set) > 0){
            $d_set = mysqli_fetch_assoc($q_set);
            $logo_db = !empty($d_set['logo']) ? $d_set['logo'] : ($d_set['logo_path'] ?? '');
        }

        $path_logo_instansi = !empty($logo_db) ? "assets/" . $logo_db : ""; 
        
        if(!empty($path_logo_instansi) && file_exists($path_logo_instansi)){
            $ext = pathinfo($path_logo_instansi, PATHINFO_EXTENSION);
            $im_logo = null;
            if(strtolower($ext) == 'png'){ $im_logo = @imagecreatefrompng($path_logo_instansi); } 
            elseif(in_array(strtolower($ext), ['jpg','jpeg'])){ $im_logo = @imagecreatefromjpeg($path_logo_instansi); }

            if($im_logo){
                $logo_w = imagesx($im_logo); $logo_h = imagesy($im_logo);
                $new_logo_w = $qr_width / 4; 
                $new_logo_h = ($logo_h / $logo_w) * $new_logo_w; 
                $x_pos = ($qr_width - $new_logo_w) / 2;
                $y_pos = ($qr_height - $new_logo_h) / 2;
                imagecopyresampled($im_qr, $im_logo, $x_pos, $y_pos, 0, 0, $new_logo_w, $new_logo_h, $logo_w, $logo_h);
                imagedestroy($im_logo);
            }
        }
        imagepng($im_qr, $tempQR);
        imagedestroy($im_qr);
    }

    // ============================================================
    // 5. PROSES FPDI (PDF PARSING) (LOGIKA ANDA TETAP)
    // ============================================================
    $pdf = new Fpdi();
    
    try {
        $pageCount = $pdf->setSourceFile($source_file);
    } catch (\Exception $e) {
        if(file_exists($tempQR)) unlink($tempQR);
        $pesan_error = "Gagal memproses file PDF. Detail Error: " . $e->getMessage();
        echo "<script>alert('".addslashes($pesan_error)."'); window.location='index.php?page=tanda_tangan';</script>";
        exit;
    }

    for ($i = 1; $i <= $pageCount; $i++) {
        try {
            $tplIdx = $pdf->importPage($i);
            $size = $pdf->getTemplateSize($tplIdx);
            $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';
            $pdf->AddPage($orientation, array($size['width'], $size['height']));
            $pdf->useTemplate($tplIdx);

            foreach($qr_list as $qr) {
                if ($qr['halaman'] == $i) {
                    $final_X = $qr['x_pct'] * $size['width'];
                    $final_Y = $qr['y_pct'] * $size['height'];
                    $final_W = isset($qr['w_pct']) ? ($qr['w_pct'] * $size['width']) : 25;
                    $final_H = $final_W;

                    $pdf->Image($tempQR, $final_X, $final_Y, $final_W, $final_H);

                    if(!isset($db_posX)){
                        $db_posX = $final_X; $db_posY = $final_Y; $db_hal = $i;
                    }
                }
            }
        } catch (\Exception $e) {
            if(file_exists($tempQR)) unlink($tempQR);
            echo "<script>alert('Gagal mengimpor halaman PDF ke-$i. File mungkin diproteksi.'); window.location='index.php?page=tanda_tangan';</script>"; exit;
        }
    }

    // ============================================================
    // 6. SIMPAN FILE & UPDATE DB (BAGIAN INI YANG SUDAH DIPERBAIKI)
    // ============================================================
    try {
        $pdf->Output($output_file, 'F'); 
        @unlink($tempQR); 

        if(file_exists($output_file)){
            $hash_baru = hash_file('sha256', $output_file);
            
            // UPDATE HASH (PREPARED STATEMENT)
            $stmt_upd = $koneksi->prepare("UPDATE documents SET signed_file_hash = ? WHERE id_doc = ?");
            $stmt_upd->bind_param("si", $hash_baru, $id_doc);
            $stmt_upd->execute();
            $stmt_upd->close();
        
            // SIAPKAN DATA INSERT
            $pos_x_db = isset($db_posX) ? $db_posX : 0;
            $pos_y_db = isset($db_posY) ? $db_posY : 0;
            $hal_db   = isset($db_hal)  ? $db_hal  : 1;

            if($existing_sign && !empty($id_sign_existing)) {
                // UPDATE EXISITING RECORD (PREPARED STATEMENT)
                $stmt_upd_signer = $koneksi->prepare("UPDATE doc_signers SET status='signed', qr_token=?, posisi_x=?, posisi_y=?, halaman=?, signed_at=NOW() WHERE id_sign=?");
                $stmt_upd_signer->bind_param("sddii", $token_unik, $pos_x_db, $pos_y_db, $hal_db, $id_sign_existing);
                
                if($stmt_upd_signer->execute()){
                    $stmt_upd_signer->close();
                    header("location:index.php?page=tanda_tangan&pesan=sukses");
                } else { 
                    $error_msg = $stmt_upd_signer->error;
                    $stmt_upd_signer->close();
                    throw new Exception("Gagal mengupdate data ke database: " . $error_msg); 
                }
            } else {
                // INSERT NEW SIGNER (PREPARED STATEMENT)
                $stmt_ins = $koneksi->prepare("INSERT INTO doc_signers (id_doc, id_pejabat, status, qr_token, posisi_x, posisi_y, halaman, signed_at) VALUES (?, ?, 'signed', ?, ?, ?, ?, NOW())");
                $stmt_ins->bind_param("iisddi", $id_doc, $id_pejabat, $token_unik, $pos_x_db, $pos_y_db, $hal_db);
                
                if($stmt_ins->execute()){
                    $stmt_ins->close();
                    header("location:index.php?page=tanda_tangan&pesan=sukses");
                } else { 
                    $error_msg = $stmt_ins->error;
                    $stmt_ins->close();
                    throw new Exception("Gagal menyimpan data ke database: " . $error_msg); 
                }
            }
        } else {
            throw new Exception("Gagal menyimpan file output ke server.");
        }

    } catch (\Exception $e) {
        @unlink($tempQR); 
        echo "<script>alert('TERJADI ERROR: ".addslashes($e->getMessage())."'); window.location='index.php?page=tanda_tangan';</script>";
        exit;
    }
} else {
    header("location:index.php?page=tanda_tangan");
}
?>