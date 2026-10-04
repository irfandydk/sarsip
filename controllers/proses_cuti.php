<?php
// File: sarsip/proses_cuti.php
session_start();
include 'config/koneksi.php';

// Helper Hitung Hari Kerja (PHP)
function hitung_hari_kerja_php($koneksi, $start, $end){
    if(strtotime($end) < strtotime($start)) return 0;
    
    $q_libur = mysqli_query($koneksi, "SELECT tanggal FROM hari_libur");
    $libur_array = [];
    while($r = mysqli_fetch_assoc($q_libur)){ $libur_array[] = $r['tanggal']; }
    
    $total_hari = 0;
    $current = strtotime($start);
    $end_time = strtotime($end);
    
    while($current <= $end_time){
        $day = date('w', $current); // 0=Minggu, 6=Sabtu
        $date_str = date('Y-m-d', $current);
        if($day != 0 && $day != 6 && !in_array($date_str, $libur_array)){
            $total_hari++;
        }
        $current = strtotime('+1 day', $current);
    }
    return $total_hari;
}

$aksi = isset($_POST['aksi']) ? $_POST['aksi'] : (isset($_GET['aksi']) ? $_GET['aksi'] : '');
$tahun_ini = date('Y');

// ==========================================================
// 1. PROSES TAMBAH (INPUT CUTI - PENDING)
// ==========================================================
if($aksi == 'tambah'){
    $id_pegawai = (int)$_POST['id_pegawai'];
    $id_pejabat = (int)$_POST['id_pejabat'];
    $id_atasan = (int)$_POST['id_atasan'];
    $id_jenis   = (int)$_POST['id_jenis'];
    $tgl_mulai  = mysqli_real_escape_string($koneksi, $_POST['tgl_mulai']);
    $tgl_selesai= mysqli_real_escape_string($koneksi, $_POST['tgl_selesai']);
    $alasan     = mysqli_real_escape_string($koneksi, $_POST['alasan']);
    $alamat     = isset($_POST['alamat']) ? mysqli_real_escape_string($koneksi, $_POST['alamat']) : '';
    
    $nomor_surat = isset($_POST['nomor_surat']) ? mysqli_real_escape_string($koneksi, $_POST['nomor_surat']) : '';
    $masa_kerja_tahun = isset($_POST['masa_kerja_tahun']) ? (int)$_POST['masa_kerja_tahun'] : 0;
    $masa_kerja_bulan = isset($_POST['masa_kerja_bulan']) ? (int)$_POST['masa_kerja_bulan'] : 0;

    $q_j = mysqli_query($koneksi, "SELECT kuota_default FROM cuti_jenis WHERE id_jenis='$id_jenis'");
    $d_j = mysqli_fetch_assoc($q_j);
    $total_hari = hitung_hari_kerja_php($koneksi, $tgl_mulai, $tgl_selesai);

    // Cek Kuota (Murni Pengecekan, Belum Potong)
    if($d_j['kuota_default'] > 0){
        $q_s = mysqli_query($koneksi, "SELECT * FROM cuti_saldo WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'");
        $saldo = mysqli_fetch_assoc($q_s);

        if(!$saldo){
            // Auto Insert 12 Hari jika belum ada
            $tahun_lalu = $tahun_ini - 1;
            $q_s_lalu = mysqli_query($koneksi, "SELECT * FROM cuti_saldo WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_lalu'");
            $saldo_lalu = mysqli_fetch_assoc($q_s_lalu);
            
            $new_n1 = 0; $new_n2 = 0;
            if($saldo_lalu){
                $new_n1 = min((int)$saldo_lalu['sisa_n'], 6);
                $new_n2 = min((int)$saldo_lalu['sisa_n1'], 6);
            }
            mysqli_query($koneksi, "INSERT IGNORE INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n, sisa_n1, sisa_n2) VALUES ('$id_pegawai', '$tahun_ini', 12, '$new_n1', '$new_n2')");
            $saldo = ['sisa_n'=>12, 'sisa_n1'=>$new_n1, 'sisa_n2'=>$new_n2]; 
        }

        $total_sisa = $saldo['sisa_n'] + $saldo['sisa_n1'] + $saldo['sisa_n2'];
        if($total_hari > $total_sisa){
            header("location:index.php?page=input_cuti&pesan=kuota_kurang"); exit;
        }
    }

    $q_ins = "INSERT INTO cuti_permohonan (id_pegawai, id_pejabat, id_atasan, id_jenis, tgl_mulai, tgl_selesai, total_hari, alasan, alamat_selama_cuti, nomor_surat, masa_kerja_tahun, masa_kerja_bulan, status) 
              VALUES ('$id_pegawai', '$id_pejabat', '$id_atasan', '$id_jenis', '$tgl_mulai', '$tgl_selesai', '$total_hari', '$alasan', '$alamat', '$nomor_surat', '$masa_kerja_tahun', '$masa_kerja_bulan', 'pending')";
    
    if(mysqli_query($koneksi, $q_ins)){
        header("location:index.php?page=riwayat_cuti&pesan=cuti_berhasil"); exit;
    } else {
        echo "Error: ".mysqli_error($koneksi);
    }
}

// ==========================================================
// 1.5. PROSES UPLOAD PERSETUJUAN (APPROVED & POTONG KUOTA)
// ==========================================================
elseif($aksi == 'upload_persetujuan'){
    $id_cuti = (int)$_POST['id_cuti'];
    
    $q_c = mysqli_query($koneksi, "SELECT * FROM cuti_permohonan WHERE id_cuti='$id_cuti' AND status='pending'");
    $cuti = mysqli_fetch_assoc($q_c);
    
    if(!$cuti){
        header("location:index.php?page=riwayat_cuti&pesan=cuti_invalid"); exit;
    }
    
    $id_pegawai = $cuti['id_pegawai'];
    $total_hari = $cuti['total_hari'];
    $id_jenis = $cuti['id_jenis'];
    
    // Potong Kuota
    $q_j = mysqli_query($koneksi, "SELECT kuota_default FROM cuti_jenis WHERE id_jenis='$id_jenis'");
    $d_j = mysqli_fetch_assoc($q_j);
    
    if($d_j['kuota_default'] > 0 && $total_hari > 0){
        $q_saldo = mysqli_query($koneksi, "SELECT * FROM cuti_saldo WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'");
        $saldo   = mysqli_fetch_assoc($q_saldo);
        
        $sisa_n = $saldo['sisa_n']; 
        $sisa_n1 = $saldo['sisa_n1']; 
        $sisa_n2 = $saldo['sisa_n2'];
        $total_sisa = $sisa_n + $sisa_n1 + $sisa_n2;

        if($total_hari > $total_sisa){
            header("location:index.php?page=riwayat_cuti&pesan=kuota_kurang"); exit;
        }

        $req = $total_hari;
        if($sisa_n2 > 0){ if($req <= $sisa_n2){ $sisa_n2 -= $req; $req = 0; } else { $req -= $sisa_n2; $sisa_n2 = 0; } }
        if($req > 0 && $sisa_n1 > 0){ if($req <= $sisa_n1){ $sisa_n1 -= $req; $req = 0; } else { $req -= $sisa_n1; $sisa_n1 = 0; } }
        if($req > 0){ $sisa_n -= $req; $req = 0; }

        mysqli_query($koneksi, "UPDATE cuti_saldo SET sisa_n='$sisa_n', sisa_n1='$sisa_n1', sisa_n2='$sisa_n2' WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'");
    }
    
    // Upload Dokumen Persetujuan
    $file_bukti = "";
    if(!empty($_FILES['file_bukti']['name'])){
        $nm = "CUTI_APV_".date('YmdHis')."_".rand(100,999).".pdf";
        $target_dir = __DIR__ . '/../uploads/cuti/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        if(move_uploaded_file($_FILES['file_bukti']['tmp_name'], $target_dir . $nm)){
            $file_bukti = $nm;
        }
    }
    
    $q_upd = "UPDATE cuti_permohonan SET status='approved', file_bukti='$file_bukti', approved_at=NOW() WHERE id_cuti='$id_cuti'";
    mysqli_query($koneksi, $q_upd);
    
    header("location:index.php?page=riwayat_cuti&pesan=cuti_approved"); exit;
}

// ==========================================================
// 2. PROSES HAPUS / BATALKAN (KEMBALIKAN KUOTA JIKA APPROVED)
// ==========================================================
elseif($aksi == 'hapus'){
    $id_cuti = (int)$_POST['id_cuti'];
    
    $q_old = mysqli_query($koneksi, "SELECT * FROM cuti_permohonan WHERE id_cuti='$id_cuti'");
    $old   = mysqli_fetch_assoc($q_old);
    
    if($old){
        if($old['status'] == 'approved'){
            // Kembalikan Kuota
            $id_pegawai = $old['id_pegawai'];
            $total_hari_kembali = $old['total_hari'];
            $q_j = mysqli_query($koneksi, "SELECT kuota_default FROM cuti_jenis WHERE id_jenis='".$old['id_jenis']."'");
            $d_j = mysqli_fetch_assoc($q_j);
            if($d_j['kuota_default'] > 0){
                mysqli_query($koneksi, "UPDATE cuti_saldo SET sisa_n = sisa_n + $total_hari_kembali WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'");
            }
        }

        if(!empty($old['file_bukti']) && file_exists(__DIR__ . "/../uploads/cuti/".$old['file_bukti'])){
            unlink(__DIR__ . "/../uploads/cuti/".$old['file_bukti']);
        }

        mysqli_query($koneksi, "DELETE FROM cuti_permohonan WHERE id_cuti='$id_cuti'");
        header("location:index.php?page=riwayat_cuti&pesan=cuti_deleted"); exit;
    }
}

// ==========================================================
// 3. PROSES UPDATE (EDIT DATA CUTI PENDING)
// ==========================================================
elseif($aksi == 'update'){
    $id_cuti = (int)$_POST['id_cuti'];
    $id_pegawai = (int)$_POST['id_pegawai'];
    $id_pejabat = (int)$_POST['id_pejabat'];
    $id_atasan = (int)$_POST['id_atasan'];
    $id_jenis_baru = (int)$_POST['id_jenis'];
    $tgl_mulai = mysqli_real_escape_string($koneksi, $_POST['tgl_mulai']);
    $tgl_selesai = mysqli_real_escape_string($koneksi, $_POST['tgl_selesai']);
    $alasan = mysqli_real_escape_string($koneksi, $_POST['alasan']);
    $alamat = isset($_POST['alamat']) ? mysqli_real_escape_string($koneksi, $_POST['alamat']) : '';
    
    $q_old = mysqli_query($koneksi, "SELECT status FROM cuti_permohonan WHERE id_cuti='$id_cuti'");
    $old = mysqli_fetch_assoc($q_old);
    
    if($old['status'] == 'approved'){
        header("location:index.php?page=riwayat_cuti&pesan=cuti_locked"); exit;
    }

    $total_hari_baru = hitung_hari_kerja_php($koneksi, $tgl_mulai, $tgl_selesai);
    $q_upd = "UPDATE cuti_permohonan SET 
              id_pejabat='$id_pejabat', id_atasan='$id_atasan', id_jenis='$id_jenis_baru', tgl_mulai='$tgl_mulai', tgl_selesai='$tgl_selesai', total_hari='$total_hari_baru', alasan='$alasan', alamat_selama_cuti='$alamat' 
              WHERE id_cuti='$id_cuti'";
    
    if(mysqli_query($koneksi, $q_upd)){
        header("location:index.php?page=riwayat_cuti&pesan=sukses_update"); exit;
    }
}

// ==========================================================
// 4. KOREKSI SALDO MANUAL (KEPEGAWAIAN ONLY)
// ==========================================================
elseif($aksi == 'update_saldo'){
    if($_SESSION['role'] != 'kepegawaian'){ die("Akses Ditolak"); }

    $id_pegawai = (int)$_POST['id_pegawai'];
    $sisa_n  = (int)$_POST['sisa_n'];
    $sisa_n1 = (int)$_POST['sisa_n1'];
    $sisa_n2 = (int)$_POST['sisa_n2'];
    
    $cek = mysqli_query($koneksi, "SELECT id_saldo FROM cuti_saldo WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'");
    if(mysqli_num_rows($cek) > 0){
        $q = "UPDATE cuti_saldo SET sisa_n='$sisa_n', sisa_n1='$sisa_n1', sisa_n2='$sisa_n2' WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'";
    } else {
        $q = "INSERT INTO cuti_saldo (id_pegawai, periode_tahun, sisa_n, sisa_n1, sisa_n2) VALUES ('$id_pegawai', '$tahun_ini', '$sisa_n', '$sisa_n1', '$sisa_n2')";
    }
    mysqli_query($koneksi, $q);
    header("location:index.php?page=rekap_cuti&pesan=sukses_update"); exit;
}
?>
