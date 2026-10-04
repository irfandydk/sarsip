<?php 
session_start();
include 'config/koneksi.php';

if(isset($_SESSION['status']) && $_SESSION['status'] == "login"){
    header("location:index.php?page=dashboard"); exit;
}

$app_name = "E-ARSIP";
$app_logo = "logo_instansi.png"; 
$q_setting = @mysqli_query($koneksi, "SELECT nama_aplikasi, logo, logo_path FROM app_settings LIMIT 1");
if($q_setting && mysqli_num_rows($q_setting) > 0){
    $d = mysqli_fetch_assoc($q_setting);
    if(!empty($d['nama_aplikasi'])) $app_name = $d['nama_aplikasi'];
    if(!empty($d['logo'])) {
        $app_logo = $d['logo'];
    } elseif(!empty($d['logo_path'])) {
        $app_logo = $d['logo_path'];
    }
}
$logo_url = "assets/" . $app_logo;
$auto_open_login = isset($_GET['pesan']) ? 'true' : 'false';

// Ambil Pegawai Cuti Hari Ini
$query_cuti = "SELECT c.*, p.nama_lengkap, p.jabatan FROM cuti_permohonan c 
               JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
               WHERE c.status = 'approved' AND CURDATE() BETWEEN c.tgl_mulai AND c.tgl_selesai";
$q_cuti = mysqli_query($koneksi, $query_cuti);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - <?php echo $app_name; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh; overflow-x: hidden;
            background: #f8fafc; color: #334155;
        }
        /* Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,0,0,0.05); padding: 15px 0; z-index: 100;
        }
        .navbar-brand img { height: 40px; margin-right: 10px; }
        .navbar-brand span { font-weight: 700; letter-spacing: 0.5px; color: #0f172a; }
        .btn-login-nav {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: #fff; border: none;
            border-radius: 50px; padding: 10px 25px; font-weight: 600;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3); transition: 0.3s;
        }
        .btn-login-nav:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4); color: white;}

        /* Hero */
        .hero-section {
            padding: 100px 0 60px;
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: white; position: relative; overflow: hidden;
        }
        .hero-section::before {
            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        }
        .hero-title { font-weight: 800; letter-spacing: -1px; }

        /* Card Pegawai Cuti */
        .glass-card {
            background: white; border-radius: 20px;
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0,0,0,0.05); padding: 30px; margin-top: -40px; position: relative; z-index: 10;
        }
        .cuti-item {
            background: #f8fafc; border-left: 4px solid #f59e0b;
            border-radius: 12px; padding: 15px 20px; margin-bottom: 15px;
            transition: 0.3s;
        }
        .cuti-item:hover { transform: translateX(5px); background: #f1f5f9; }

        /* Login Overlay */
        .main-wrapper { transition: filter 0.4s ease, transform 0.4s ease; }
        .main-wrapper.blur-bg { filter: blur(8px); transform: scale(0.98); pointer-events: none; }

        .login-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            display: flex; align-items: center; justify-content: center;
            z-index: 1050; visibility: hidden; opacity: 0; transition: all 0.3s ease;
            background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(5px);
        }
        .login-overlay.active { visibility: visible; opacity: 1; }

        .login-card-modal {
            width: 100%; max-width: 400px; background: white;
            border-radius: 24px; padding: 2.5rem; position: relative;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transform: translateY(50px); opacity: 0; transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .login-overlay.active .login-card-modal { transform: translateY(0); opacity: 1; }
        .btn-close-custom {
            position: absolute; top: 20px; right: 20px; background: transparent; border: none;
            font-size: 1.5rem; color: #94a3b8; transition: 0.3s;
        }
        .btn-close-custom:hover { color: #ef4444; transform: rotate(90deg); }
    </style>
</head>
<body>

    <div class="main-wrapper" id="landingContent">
        <nav class="navbar navbar-expand-lg fixed-top">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center" href="#">
                    <?php if(file_exists($logo_url)): ?>
                        <img src="<?php echo $logo_url; ?>" alt="Logo">
                    <?php else: ?>
                        <i class="bi bi-building fs-2 text-primary me-2"></i>
                    <?php endif; ?>
                    <span><?php echo $app_name; ?></span>
                </a>
                <div class="ms-auto">
                    <button class="btn-login-nav" onclick="toggleLogin(true)">
                        Masuk Sistem <i class="bi bi-arrow-right-short ms-1"></i>
                    </button>
                </div>
            </div>
        </nav>

        <section class="hero-section">
            <div class="container text-center pt-5 pb-5">
                <h1 class="display-5 hero-title mb-3">Portal Informasi Instansi</h1>
                <p class="lead opacity-75 mb-0">Sistem Informasi Arsip Dinas dan Manajemen Kepegawaian terintegrasi.</p>
            </div>
        </section>

        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="glass-card">
                        <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                            <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px;">
                                <i class="bi bi-calendar-event fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0">Informasi Pegawai Cuti / Dinas Luar</h5>
                                <small class="text-muted">Hari Ini: <?php echo date('d M Y'); ?></small>
                            </div>
                        </div>

                        <?php if(mysqli_num_rows($q_cuti) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($q_cuti)): ?>
                                <div class="cuti-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($row['nama_lengkap']); ?></h6>
                                        <small class="text-muted"><i class="bi bi-person-badge me-1"></i> <?php echo htmlspecialchars($row['jabatan']); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-warning text-dark mb-1 rounded-pill">Sedang Cuti</span>
                                        <br>
                                        <small class="text-muted" style="font-size: 0.75rem;">Sampai: <?php echo date('d/m/Y', strtotime($row['tgl_selesai'])); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <img src="https://cdn-icons-png.flaticon.com/512/7486/7486747.png" alt="No Data" style="width: 80px; opacity: 0.5;" class="mb-3">
                                <h6 class="text-muted">Tidak ada pegawai yang sedang cuti hari ini.</h6>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-5 pb-4">
            <small class="text-muted">&copy; <?php echo date('Y'); ?> <b><?php echo $app_name; ?></b>. All Rights Reserved.</small>
        </div>
    </div>

    <!-- Login Modal / Overlay -->
    <div class="login-overlay" id="loginOverlay">
        <div class="position-absolute w-100 h-100" onclick="toggleLogin(false)"></div> 
        <div class="login-card-modal">
            <button class="btn-close-custom" onclick="toggleLogin(false)"><i class="bi bi-x-lg"></i></button>

            <div class="text-center mb-4">
                <?php if(file_exists($logo_url)): ?>
                    <img src="<?php echo $logo_url; ?>" alt="Logo" class="mb-3" style="height: 60px; object-fit: contain;">
                <?php else: ?>
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3" style="width: 60px; height: 60px;">
                        <i class="bi bi-shield-lock fs-2"></i>
                    </div>
                <?php endif; ?>
                <h4 class="fw-bold text-dark">Login Area</h4>
                <p class="text-muted small">Masuk untuk mengelola arsip dan cuti.</p>
            </div>

            <?php if(isset($_GET['pesan'])){ ?>
                <div class="alert alert-danger py-2 small mb-3 text-center rounded-3 border-0 bg-danger bg-opacity-10 text-danger">
                    <?php 
                        if($_GET['pesan'] == "gagal") echo "<i class='bi bi-x-circle me-1'></i> Akun tidak ditemukan / Password salah.";
                        else if($_GET['pesan'] == "logout") echo "<i class='bi bi-check-circle me-1'></i> Anda berhasil logout.";
                        else if($_GET['pesan'] == "belum_login") echo "<i class='bi bi-exclamation-circle me-1'></i> Sesi berakhir, silakan login.";
                    ?>
                </div>
            <?php } ?>

            <form action="index.php?action=cek_login" method="POST" autocomplete="off">
                <div class="form-floating mb-3">
                    <input type="text" class="form-control bg-light border-0" id="username" name="username" placeholder="Username" required>
                    <label for="username">Username</label>
                </div>
                <div class="form-floating mb-4 position-relative">
                    <input type="password" class="form-control bg-light border-0" id="password" name="password" placeholder="Password" required>
                    <label for="password">Password</label>
                    <span class="position-absolute top-50 end-0 translate-middle-y me-3 text-muted" onclick="showPass()" style="cursor:pointer; z-index:10">
                        <i class="bi bi-eye-slash" id="eyeIcon"></i>
                    </span>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 rounded-3 fw-bold" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); border:none;">
                    Masuk Sekarang
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleLogin(show) {
            const landing = document.getElementById('landingContent');
            const overlay = document.getElementById('loginOverlay');
            if(show) {
                landing.classList.add('blur-bg');
                overlay.classList.add('active');
                setTimeout(() => { document.getElementById('username').focus(); }, 300);
            } else {
                landing.classList.remove('blur-bg');
                overlay.classList.remove('active');
            }
        }

        const autoOpen = "<?php echo $auto_open_login; ?>";
        if(autoOpen === 'true'){ toggleLogin(true); }

        function showPass() {
            var x = document.getElementById("password");
            var icon = document.getElementById("eyeIcon");
            if (x.type === "password") { x.type = "text"; icon.className = "bi bi-eye"; } 
            else { x.type = "password"; icon.className = "bi bi-eye-slash"; }
        }
    </script>
<?php include "views/footer.php"; ?>
</body>
</html>
