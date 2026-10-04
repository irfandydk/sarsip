<?php 
// File: sarsip/dashboard.php
session_start();
include 'config/koneksi.php';

// Cek Login
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ 
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

// ==========================================================
// PANGGIL LOGIC
// ==========================================================
define('ACCESS_ALLOWED', true);
include 'logic/dashboard_data.php'; 

// Helper Greeting
$jam = date('H');
if ($jam >= 5 && $jam < 11) { $salam = "Selamat Pagi"; $icon_salam = "bi-brightness-alt-high-fill text-warning"; }
elseif ($jam >= 11 && $jam < 15) { $salam = "Selamat Siang"; $icon_salam = "bi-sun-fill text-warning"; }
elseif ($jam >= 15 && $jam < 18) { $salam = "Selamat Sore"; $icon_salam = "bi-sunset-fill text-orange"; }
else { $salam = "Selamat Malam"; $icon_salam = "bi-moon-stars-fill text-primary"; }

$is_admin = ($role == 'admin');
$is_kepeg = ($role == 'kepegawaian');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $role; ?>');
    </script>
    
    <style>
        :root {
            --border-radius: 16px;
            --bg-body: #f4f7fe;
            --bg-card: rgba(255, 255, 255, 0.95);
            --text-main: #1e293b;
            --text-muted: #64748b;
            --card-shadow: 0 10px 30px -10px rgba(0,0,0,0.08);
            --border-color: #f1f5f9;
            --avatar-bg: #e2e8f0;
            --avatar-text: #475569;
        }

        [data-bs-theme="dark"] {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --card-shadow: 0 10px 30px -10px rgba(0,0,0,0.3);
            --border-color: rgba(255, 255, 255, 0.08);
            --avatar-bg: #334155;
            --avatar-text: #e2e8f0;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-muted); transition: background-color 0.3s, color 0.3s; }
        
        .main-content { margin-left: 280px; padding-bottom: 30px; transition: 0.3s; }
        
        /* Modern Cards */
        .card-modern {
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            background: var(--bg-card);
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            color: var(--text-main);
        }
        .card-modern:hover { transform: translateY(-4px); box-shadow: 0 20px 40px -10px rgba(0,0,0,0.12); }
        
        .text-dark-theme { color: var(--text-main) !important; }
        .text-muted-theme { color: var(--text-muted) !important; }

        /* Stat Icons */
        .stat-icon {
            width: 46px; height: 46px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 0.75rem;
        }
        
        /* Hero Section - uses role gradient */
        .hero-section {
            background: var(--role-gradient, linear-gradient(135deg, #4361ee, #3f37c9));
            border-radius: var(--border-radius);
            padding: 2rem 2.5rem;
            color: white;
            position: relative;
            margin-bottom: 1.5rem;
            box-shadow: 0 20px 40px -10px var(--role-hero-shadow, rgba(67, 97, 238, 0.35));
            /* overflow: visible agar dropdown search tidak terpotong */
        }
        .hero-pattern {
            position: absolute; top: 0; right: 0; bottom: 0; left: 0;
            background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.1) 0%, transparent 20%);
            pointer-events: none;
            border-radius: var(--border-radius);
        }

        /* Avatar Initials */
        .avatar-initial {
            width: 36px; height: 36px;
            background: var(--avatar-bg); color: var(--avatar-text);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 13px;
            margin-right: 10px;
            transition: 0.3s;
        }

        /* Search Box */
        .search-input {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            backdrop-filter: blur(10px);
        }
        .search-input::placeholder { color: rgba(255,255,255,0.7); }
        .search-input:focus { background: rgba(255,255,255,0.25); color: white; border-color: rgba(255,255,255,0.5); box-shadow: none; }
        
        #hasil-pencarian {
            position: absolute; top: 100%; left: 0; right: 0; z-index: 1000;
            margin-top: 10px; border-radius: 12px; overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15); background-color: #ffffff;
        }
        [data-bs-theme="dark"] #hasil-pencarian { background-color: #1e293b; border: 1px solid #334155; }
        [data-bs-theme="dark"] #hasil-pencarian .list-group-item { background-color: #1e293b; color: #f8fafc; border-color: #334155; }
        [data-bs-theme="dark"] #hasil-pencarian .list-group-item:hover { background-color: #334155; }

        /* Table Styling */
        .table-custom th { 
            font-weight: 600; text-transform: uppercase; font-size: 0.72rem; letter-spacing: 0.5px; 
            color: var(--text-muted); background-color: transparent; border-bottom: 2px solid var(--border-color); 
        }
        .table-custom td { padding: 0.85rem 0.5rem; border-bottom: 1px solid var(--border-color); vertical-align: middle; color: var(--text-main); }
        .table-custom tr:last-child td { border-bottom: none; }

        /* Quick action card */
        .quick-action {
            display: flex; align-items: center; gap: 12px;
            padding: 1rem; border-radius: 12px;
            border: 1px solid var(--border-color);
            text-decoration: none; color: var(--text-main);
            transition: all 0.2s;
        }
        .quick-action:hover { 
            border-color: var(--role-primary, #4361ee); 
            background: rgba(var(--role-primary-rgb, 67, 97, 238), 0.04);
            transform: translateX(4px);
            color: var(--text-main);
        }
        .quick-action .qa-icon {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; flex-shrink: 0;
        }

        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 py-3">
        
        <!-- HERO SECTION -->
        <div class="hero-section">
            <div class="hero-pattern"></div>
            <div class="row align-items-center position-relative">
                <div class="col-lg-7 mb-3 mb-lg-0">
                    <div class="d-flex align-items-center mb-2">
                        <i class="<?php echo $icon_salam; ?> fs-5 me-2"></i>
                        <span class="opacity-75"><?php echo $salam; ?>,</span>
                    </div>
                    <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($nama); ?></h3>
                    <p class="mb-0 opacity-75 small">
                        <?php if($is_admin): ?>
                            Dashboard manajemen arsip dan surat dinas Anda.
                        <?php else: ?>
                            Dashboard manajemen cuti dan monitoring pegawai.
                        <?php endif; ?>
                    </p>
                </div>
                <?php if($is_admin): ?>
                <div class="col-lg-5">
                    <div class="position-relative">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 position-absolute text-white" style="z-index: 10; top: 10px; left: 10px;"><i class="bi bi-search"></i></span>
                            <input type="text" id="keyword" class="form-control search-input rounded-pill py-2 ps-5" placeholder="Cari surat, nomor, atau kategori..." autocomplete="off">
                        </div>
                        <div id="hasil-pencarian"></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if($is_admin): ?>
        <!-- ========================================== -->
        <!-- ADMIN DASHBOARD: SURAT DINAS FOCUS -->
        <!-- ========================================== -->
        
        <!-- Stats Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-folder-fill"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($total_doc); ?></h3>
                    <p class="text-muted-theme small mb-0">Total Dokumen</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($jml_aktif); ?></h3>
                    <p class="text-muted-theme small mb-0">Arsip Aktif</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-archive-fill"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($jml_inaktif); ?></h3>
                    <p class="text-muted-theme small mb-0">Arsip Inaktif</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-pen"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($ttd_pending); ?></h3>
                    <p class="text-muted-theme small mb-0">TTD Pending</p>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Chart Kategori -->
            <div class="col-lg-7">
                <div class="card-modern p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark-theme"><i class="bi bi-bar-chart me-2 text-primary"></i>Statistik Kategori Dokumen</h6>
                        <a href="index.php?page=data_dokumen" class="btn btn-sm btn-light rounded-pill px-3 small">Detail</a>
                    </div>
                    <div style="position: relative; height: 240px; width: 100%;">
                        <canvas id="chartKategori"></canvas>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Admin -->
            <div class="col-lg-5">
                <div class="card-modern p-4 h-100">
                    <h6 class="fw-bold mb-3 text-dark-theme"><i class="bi bi-lightning me-2 text-warning"></i>Aksi Cepat</h6>
                    <div class="d-flex flex-column gap-2">
                        <a href="index.php?page=input_arsip" class="quick-action">
                            <div class="qa-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-plus-lg"></i></div>
                            <div>
                                <div class="fw-bold small">Tambah Dokumen</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Upload surat baru ke arsip</div>
                            </div>
                        </a>
                        <a href="index.php?page=surat_masuk" class="quick-action">
                            <div class="qa-icon bg-success bg-opacity-10 text-success"><i class="bi bi-envelope-arrow-down"></i></div>
                            <div>
                                <div class="fw-bold small">Surat Masuk</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Kelola surat masuk terbaru</div>
                            </div>
                        </a>
                        <a href="index.php?page=surat_keluar" class="quick-action">
                            <div class="qa-icon bg-info bg-opacity-10 text-info"><i class="bi bi-envelope-arrow-up"></i></div>
                            <div>
                                <div class="fw-bold small">Surat Keluar</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Kelola surat keluar</div>
                            </div>
                        </a>
                        <a href="index.php?page=tanda_tangan" class="quick-action">
                            <div class="qa-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-pen"></i></div>
                            <div>
                                <div class="fw-bold small">Tanda Tangan QR</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Generate QR Code TTD</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Documents Table -->
        <div class="card-modern p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark-theme"><i class="bi bi-clock-history me-2 text-secondary"></i>5 Arsip Terbaru</h6>
                <a href="index.php?page=data_dokumen" class="btn btn-sm btn-light rounded-pill px-3 small">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom w-100">
                    <thead>
                        <tr>
                            <th>Judul Dokumen</th>
                            <th>Kategori</th>
                            <th>Klasifikasi</th>
                            <th>Tgl Upload</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(mysqli_num_rows($q_recent) > 0){
                            while($dr = mysqli_fetch_assoc($q_recent)){
                                $icon_file = "bi-file-earmark-pdf text-danger";
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="<?php echo $icon_file; ?> fs-5 me-3"></i>
                                    <div>
                                        <div class="fw-bold text-dark-theme" style="font-size: 0.88rem;"><?php echo htmlspecialchars($dr['judul']); ?></div>
                                        <div class="text-muted-theme small"><?php echo htmlspecialchars($dr['nomor_surat']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border fw-normal"><?php echo $dr['kategori']; ?></span></td>
                            <td><?php echo !empty($dr['kode_klasifikasi']) ? '<span class="text-muted-theme small font-monospace">'.$dr['kode_klasifikasi'].'</span>' : '-'; ?></td>
                            <td class="text-muted-theme small"><?php echo date('d M Y', strtotime($dr['created_at'])); ?></td>
                            <td class="text-center">
                                <?php if($dr['status_retensi']=='aktif'){ ?>
                                    <span class="badge bg-success-subtle text-success rounded-pill">Aktif</span>
                                <?php } else { ?>
                                    <span class="badge bg-danger-subtle text-danger rounded-pill">Inaktif</span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-4 text-muted-theme'>Belum ada dokumen.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php else: ?>
        <!-- ========================================== -->
        <!-- KEPEGAWAIAN DASHBOARD: CUTI & MONITORING -->
        <!-- ========================================== -->

        <?php
        // Extra stats for kepegawaian
        $q_total_peg = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM pegawai"));
        $total_peg = $q_total_peg['jml'];
        
        // Cuti by jenis (pie chart)
        $labels_jenis = [];
        $data_jenis = [];
        $q_by_jenis = mysqli_query($koneksi, "SELECT j.nama_jenis, COUNT(c.id_cuti) as total FROM cuti_permohonan c JOIN cuti_jenis j ON c.id_jenis = j.id_jenis JOIN pegawai p ON c.id_pegawai = p.id_pegawai WHERE c.status = 'approved' GROUP BY j.nama_jenis ORDER BY total DESC");
        while($rj = mysqli_fetch_assoc($q_by_jenis)) {
            $labels_jenis[] = $rj['nama_jenis'];
            $data_jenis[] = $rj['total'];
        }
        ?>

        <!-- Stats Row Kepegawaian -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon" style="background: rgba(var(--role-primary-rgb), 0.1); color: var(--role-primary);">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($total_peg); ?></h3>
                    <p class="text-muted-theme small mb-0">Total Pegawai</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-person-walking"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($count_cuti_now); ?></h3>
                    <p class="text-muted-theme small mb-0">Cuti Hari Ini</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card-modern p-3 h-100">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark-theme" style="font-size: 1.5rem;"><?php echo number_format($cuti_bulan); ?></h3>
                    <p class="text-muted-theme small mb-0">Pengajuan Bulan Ini</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <a href="index.php?page=rekap_cuti" class="text-decoration-none">
                    <div class="card-modern p-3 h-100" style="background: var(--role-gradient); color: #fff;">
                        <div class="stat-icon bg-white bg-opacity-20 text-white">
                            <i class="bi bi-speedometer2"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Monitoring</h5>
                        <p class="small mb-0 opacity-75">Kelola Kuota Pegawai <i class="bi bi-arrow-right ms-1"></i></p>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Chart Trend Cuti -->
            <div class="col-lg-7">
                <div class="card-modern p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark-theme"><i class="bi bi-graph-up me-2" style="color: var(--role-primary);"></i>Trend Pengajuan Cuti</h6>
                        <a href="index.php?page=riwayat_cuti" class="btn btn-sm btn-light rounded-pill px-3 small">Riwayat</a>
                    </div>
                    <div style="position: relative; height: 240px; width: 100%;">
                        <canvas id="chartCutiTrend"></canvas>
                    </div>
                </div>
            </div>

            <!-- Pie Chart Jenis Cuti -->
            <div class="col-lg-5">
                <div class="card-modern p-4 h-100">
                    <h6 class="fw-bold mb-3 text-dark-theme"><i class="bi bi-pie-chart me-2" style="color: var(--role-primary);"></i>Distribusi Jenis Cuti</h6>
                    <div style="position: relative; height: 220px; width: 100%;">
                        <canvas id="chartJenisCuti"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Pegawai Cuti Hari Ini -->
            <div class="col-lg-7">
                <div class="card-modern p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark-theme"><i class="bi bi-calendar-minus me-2 text-warning"></i>Pegawai Cuti Hari Ini</h6>
                            <small class="text-muted-theme"><?php echo date('d F Y'); ?></small>
                        </div>
                        <a href="index.php?page=riwayat_cuti" class="btn btn-sm btn-outline-secondary rounded-pill px-3 small">Lihat Semua</a>
                    </div>
                    
                    <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                        <table class="table table-custom w-100">
                            <thead>
                                <tr>
                                    <th>Pegawai</th>
                                    <th>Durasi</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
    <?php if($count_cuti_now > 0){ 
        while($r_now = mysqli_fetch_assoc($res_cuti_now)){
            $initial = strtoupper(substr($r_now['nama_lengkap'], 0, 1));
            $tgl_selesai = date('d/m', strtotime($r_now['tgl_selesai']));
    ?>
    <tr>
        <td>
            <div class="d-flex align-items-center">
                <div class="avatar-initial"><?php echo $initial; ?></div>
                <div>
                    <div class="fw-bold text-dark-theme" style="font-size: 0.88rem;"><?php echo $r_now['nama_lengkap']; ?></div>
                    <div class="text-muted-theme" style="font-size: 0.72rem;"><?php echo $r_now['nama_jenis']; ?></div>
                </div>
            </div>
        </td>
        <td>
            <div class="fw-bold text-dark-theme"><?php echo $r_now['total_hari']; ?> Hari</div>
            <div class="text-muted-theme" style="font-size: 0.72rem;">S.d <?php echo $tgl_selesai; ?></div>
        </td>
        <td class="text-end">
            <span class="badge bg-success-subtle text-success rounded-pill px-2">
                <span class="spinner-grow spinner-grow-sm me-1" style="width: 0.4rem; height: 0.4rem;" role="status"></span>
                Aktif
            </span>
        </td>
    </tr>
    <?php } } else { ?>
    <tr>
        <td colspan="3" class="text-center py-4">
            <div class="mb-2"><i class="bi bi-emoji-smile text-secondary fs-2"></i></div>
            <p class="text-muted-theme small mb-0">Semua pegawai masuk hari ini.</p>
        </td>
    </tr>
    <?php } ?>
</tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Kepegawaian -->
            <div class="col-lg-5">
                <div class="card-modern p-4 h-100">
                    <h6 class="fw-bold mb-3 text-dark-theme"><i class="bi bi-lightning me-2 text-warning"></i>Aksi Cepat</h6>
                    <div class="d-flex flex-column gap-2">
                        <a href="index.php?page=input_cuti" class="quick-action">
                            <div class="qa-icon" style="background: rgba(var(--role-primary-rgb), 0.1); color: var(--role-primary);"><i class="bi bi-plus-lg"></i></div>
                            <div>
                                <div class="fw-bold small">Input Cuti Baru</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Buat permohonan cuti pegawai</div>
                            </div>
                        </a>
                        <a href="index.php?page=data_pegawai" class="quick-action">
                            <div class="qa-icon bg-info bg-opacity-10 text-info"><i class="bi bi-people"></i></div>
                            <div>
                                <div class="fw-bold small">Daftar Pegawai</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Lihat dan kelola data pegawai</div>
                            </div>
                        </a>
                        <a href="index.php?page=rekap_cuti" class="quick-action">
                            <div class="qa-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-speedometer2"></i></div>
                            <div>
                                <div class="fw-bold small">Monitoring Kuota</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Pantau sisa kuota cuti pegawai</div>
                            </div>
                        </a>
                        <a href="index.php?page=data_hari_libur" class="quick-action">
                            <div class="qa-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-calendar-x"></i></div>
                            <div>
                                <div class="fw-bold small">Hari Libur</div>
                                <div class="text-muted-theme" style="font-size: 0.75rem;">Kelola data hari libur nasional</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.05)' : '#f1f5f9';
    const textColor = isDark ? '#94a3b8' : '#64748b';
    const roleColor = getComputedStyle(document.documentElement).getPropertyValue('--role-primary').trim() || '#4361ee';

<?php if($is_admin): ?>
    // ADMIN: Chart Kategori Dokumen
    const inputKeyword = document.getElementById('keyword');
    const hasilContainer = document.getElementById('hasil-pencarian');

    if(inputKeyword){
        inputKeyword.addEventListener('keyup', function() {
            const keyword = this.value;
            if (keyword.length > 0) {
                const xhr = new XMLHttpRequest();
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        hasilContainer.innerHTML = xhr.responseText;
                        hasilContainer.style.display = 'block';
                    }
                }
                xhr.open('POST', 'index.php?action=ajax_search', true);
                xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                xhr.send("keyword=" + keyword);
            } else {
                hasilContainer.style.display = 'none';
            }
        });
        document.addEventListener('click', function(e) {
            if (!inputKeyword.contains(e.target) && !hasilContainer.contains(e.target)) {
                hasilContainer.style.display = 'none';
            }
        });
    }

    const ctxKat = document.getElementById('chartKategori').getContext('2d');
    new Chart(ctxKat, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($labels_kat); ?>,
            datasets: [{
                label: 'Jumlah Dokumen',
                data: <?php echo json_encode($data_kat); ?>,
                backgroundColor: roleColor,
                borderRadius: 6,
                barThickness: 20
            }]
        },
        options: { 
            maintainAspectRatio: false,
            responsive: true, 
            scales: { 
                y: { beginAtZero: true, grid: { color: gridColor, borderDash: [5, 5] }, ticks: { color: textColor } },
                x: { grid: { display: false }, ticks: { color: textColor } }
            }, 
            plugins: { legend: { display: false } } 
        }
    });

<?php else: ?>
    // KEPEGAWAIAN: Chart Trend Cuti
    const ctxTrend = document.getElementById('chartCutiTrend').getContext('2d');
    new Chart(ctxTrend, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($labels_cuti); ?>,
            datasets: [{
                label: 'Pengajuan Cuti',
                data: <?php echo json_encode($data_cuti_chart); ?>,
                borderColor: roleColor,
                backgroundColor: roleColor + '20',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: roleColor,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            maintainAspectRatio: false,
            responsive: true,
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor, borderDash: [5, 5] }, ticks: { color: textColor, stepSize: 1 } },
                x: { grid: { display: false }, ticks: { color: textColor } }
            },
            plugins: { legend: { display: false } }
        }
    });

    // Pie Chart Jenis Cuti
    const ctxJenis = document.getElementById('chartJenisCuti');
    if(ctxJenis) {
        new Chart(ctxJenis.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($labels_jenis); ?>,
                datasets: [{
                    data: <?php echo json_encode($data_jenis); ?>,
                    backgroundColor: ['#0d9488', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899'],
                    borderWidth: 2,
                    borderColor: isDark ? '#1e293b' : '#fff'
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: textColor, padding: 12, font: { size: 11 }, usePointStyle: true }
                    }
                }
            }
        });
    }
<?php endif; ?>
</script>

<?php include "views/footer.php"; ?>
</body>
</html>