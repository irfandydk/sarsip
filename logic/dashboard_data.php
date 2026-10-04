<?php
// File: sarsip/logic/dashboard_data.php

// Pastikan file ini tidak diakses langsung
if(!defined('ACCESS_ALLOWED')){
    die("Akses langsung ditolak!");
}

// 1. AMBIL NAMA USER & DATA SESI
$id_user = $_SESSION['id_user'];
$role    = $_SESSION['role']; // Ambil role user
$today   = date('Y-m-d');     // Tanggal hari ini

// Ambil Nama Lengkap
$q_user  = mysqli_query($koneksi, "SELECT nama_lengkap FROM users WHERE id_user='$id_user'");
$d_user  = mysqli_fetch_assoc($q_user);
$nama    = $d_user['nama_lengkap'];

// 2. AUTO-UPDATE RETENSI (Running background logic)
// Memastikan dokumen yang lewat tanggal retensi otomatis jadi inaktif
mysqli_query($koneksi, "UPDATE documents SET status_retensi = 'inaktif' WHERE tgl_retensi < CURDATE() AND status_retensi = 'aktif'");

// 3. STATISTIK ARSIP (COUNTERS)
$q_total   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM documents"));
$q_aktif   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM documents WHERE status_retensi='aktif'"));
$q_inaktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM documents WHERE status_retensi='inaktif'"));

$total_doc   = $q_total['jml'];
$jml_aktif   = $q_aktif['jml'];
$jml_inaktif = $q_inaktif['jml'];

// 4. DATA CHART DOKUMEN (KATEGORI)
$labels_kat = []; 
$data_kat   = [];
$q_chart = mysqli_query($koneksi, "SELECT kategori, COUNT(*) as total FROM documents GROUP BY kategori ORDER BY total DESC");
while($rc = mysqli_fetch_assoc($q_chart)){ 
    $labels_kat[] = $rc['kategori']; 
    $data_kat[]   = $rc['total']; 
}

// 5. RECENT UPLOADS (5 DOKUMEN TERBARU)
$q_recent = mysqli_query($koneksi, "SELECT * FROM documents ORDER BY created_at DESC LIMIT 5");

// ==========================================================
// [TAMBAHAN BARU] LOGIKA MONITORING CUTI
// ==========================================================

// 6. PEGAWAI SEDANG CUTI HARI INI
$query_cuti = "SELECT c.*, p.nama_lengkap, j.nama_jenis 
               FROM cuti_permohonan c
               JOIN pegawai p ON c.id_pegawai = p.id_pegawai
               JOIN cuti_jenis j ON c.id_jenis = j.id_jenis
               WHERE c.tgl_mulai <= '$today' 
               AND c.tgl_selesai >= '$today'
               AND c.status = 'approved'
               ORDER BY c.tgl_selesai ASC";


$res_cuti_now = mysqli_query($koneksi, $query_cuti);
$count_cuti_now = mysqli_num_rows($res_cuti_now);

// TTD PENDING
$q_ttd_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM doc_signers WHERE status='pending'"));
$ttd_pending = $q_ttd_pending['jml'];

$q_cuti_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(c.id_cuti) as jml FROM cuti_permohonan c JOIN pegawai p ON c.id_pegawai = p.id_pegawai WHERE c.status='pending'"));
$cuti_pending = $q_cuti_pending['jml'];

$q_cuti_bulan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(c.id_cuti) as jml FROM cuti_permohonan c JOIN pegawai p ON c.id_pegawai = p.id_pegawai WHERE MONTH(c.tgl_pengajuan)=MONTH(CURDATE()) AND YEAR(c.tgl_pengajuan)=YEAR(CURDATE())"));
$cuti_bulan = $q_cuti_bulan['jml'];

// Data untuk chart trend cuti (Dipindahkan dari dashboard.php agar rapi)
$labels_cuti = [];
$data_cuti_chart = [];
for($i = 5; $i >= 0; $i--){
    $bulan = date('Y-m', strtotime("-$i month"));
    $nama_bulan = date('M Y', strtotime("-$i month"));
    $labels_cuti[] = $nama_bulan;
    $q_c = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(c.id_cuti) as jml FROM cuti_permohonan c JOIN pegawai p ON c.id_pegawai = p.id_pegawai WHERE DATE_FORMAT(c.tgl_pengajuan, '%Y-%m') = '$bulan'"));
    $data_cuti_chart[] = $q_c['jml'];
}


// 7. SISA KUOTA CUTI SAYA (PERSONAL DASHBOARD)
$sisa_cuti_saya = 0; // Admin and Kepegawaian don't have cuti quotas.


// ==========================================================
// HELPER FUNCTIONS
// ==========================================================

function getBadgeColor($cat){
    switch($cat){
        case 'Surat Masuk': return 'bg-primary';
        case 'Surat Keluar': return 'bg-success';
        case 'SK': return 'bg-warning text-dark';
        case 'Surat Perintah': return 'bg-danger';
        case 'Arsip Keuangan': return 'bg-info text-dark';
        case 'Arsip Lainnya': return 'bg-dark'; // Arsip Kepegawaian
        default: return 'bg-secondary';
    }
}
?>