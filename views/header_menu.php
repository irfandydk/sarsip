<?php
// File: sarsip/header_menu.php

// Pastikan session aktif
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$current_role = $_SESSION['role'] ?? 'guest';
$is_admin = ($current_role == 'admin');

// Cek apakah session id_user ada untuk menghindari error undefined index
if (!isset($_SESSION['id_user'])) {
    $d_hdr = ['nama_lengkap' => 'Guest', 'role' => 'Guest', 'foto_path' => '', 'jabatan' => '-'];
    $foto_header = "assets/default_profile.png";
} else {
    $id_hdr = $_SESSION['id_user'];
    $q_hdr  = mysqli_query($koneksi, "SELECT foto_path, nama_lengkap, role, jabatan FROM users WHERE id_user='$id_hdr'");
    $d_hdr  = mysqli_fetch_assoc($q_hdr);

    // Logic Foto Profil
    $nama_encode = urlencode($d_hdr['nama_lengkap']);
    $foto_header = "https://ui-avatars.com/api/?name={$nama_encode}&background=random"; 
    if(!empty($d_hdr['foto_path']) && file_exists(__DIR__ . "/../uploads/profil/".$d_hdr['foto_path'])){
        $foto_header = "uploads/profil/".$d_hdr['foto_path'];
    }
}
?>

<style>
    /* HEADER STYLING */
    .navbar-glass {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border-bottom: 1px solid rgba(0,0,0,0.04);
        height: 64px;
        transition: all 0.3s ease;
        z-index: 1020;
    }

    [data-bs-theme="dark"] .navbar-glass {
        background: rgba(15, 23, 42, 0.9);
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }

    /* Round Buttons */
    .btn-icon-header {
        width: 40px; height: 40px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        transition: all 0.2s;
        border: 1px solid transparent;
        background: transparent;
    }
    .btn-icon-header:hover, .btn-icon-header:focus {
        background-color: rgba(var(--role-primary-rgb, 67, 97, 238), 0.08);
        color: var(--role-primary, #4361ee);
        transform: translateY(-1px);
    }
    [data-bs-theme="dark"] .btn-icon-header:hover {
        background-color: rgba(255,255,255,0.1);
    }

    /* Dropdown Animation */
    .dropdown-menu-animate {
        opacity: 0;
        transform: translateY(10px);
        transition: opacity 0.3s ease, transform 0.3s ease;
        display: none;
        border: none;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        border-radius: 12px;
        margin-top: 10px !important;
    }
    .dropdown-menu-animate.show {
        display: block;
        opacity: 1;
        transform: translateY(0);
    }
    
    .header-profile-img {
        width: 38px; height: 38px;
        object-fit: cover;
        border: 2px solid var(--role-primary, #4361ee);
        box-shadow: 0 2px 8px rgba(var(--role-primary-rgb, 67, 97, 238), 0.2);
    }
    [data-bs-theme="dark"] .header-profile-img { border-color: #475569; }

    .vr-separator {
        width: 1px; height: 25px; background-color: #e2e8f0; margin: 0 12px;
    }
    [data-bs-theme="dark"] .vr-separator { background-color: #334155; }
    
    .dropdown-toggle-no-caret::after { display: none; }

    /* Role indicator pill */
    .role-indicator {
        font-size: 0.6rem;
        padding: 2px 8px;
        border-radius: 20px;
        font-weight: 700;
        letter-spacing: 0.5px;
        background: var(--role-badge-bg, #dbeafe);
        color: var(--role-badge-text, #1e40af);
    }
</style>

<nav class="navbar navbar-expand navbar-glass sticky-top px-4">
    <div class="container-fluid p-0">
        
        <div class="d-flex align-items-center">
            <button class="btn btn-icon-header text-secondary me-2" id="btnToggleSidebar" title="Minimize / Maximize Sidebar">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="d-none d-md-block">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">
                    <?php echo $is_admin ? 'Admin Panel' : 'Kepegawaian'; ?>
                </small>
                <div class="fw-bold" style="font-size: 0.85rem; line-height: 1; color: var(--text-main, #334155);">
                    <i class="bi bi-calendar-day me-1" style="color: var(--role-primary, #4361ee);"></i> 
                    <?php echo date('d F Y'); ?>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center">
            
            <button class="btn btn-icon-header text-secondary me-1" id="themeToggle" title="Ganti Mode Tampilan">
                <i class="bi bi-moon-stars-fill"></i>
            </button>

            <div class="dropdown me-1">
                <button class="btn btn-icon-header text-secondary position-relative dropdown-toggle-no-caret" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell-fill"></i>
                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle" style="width:8px; height:8px;">
                        <span class="visually-hidden">New alerts</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-animate p-0" style="width: 280px;">
                    <li class="p-3 border-bottom" style="background: var(--role-gradient-soft); border-radius: 12px 12px 0 0;">
                        <div class="fw-bold small" style="color: var(--role-primary);">Notifikasi</div>
                    </li>
                    <li>
                        <div class="list-group list-group-flush">
                            <a href="#" class="list-group-item list-group-item-action border-0 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle p-2 me-3" style="background: rgba(var(--role-primary-rgb), 0.1); color: var(--role-primary);">
                                        <i class="bi bi-info-circle-fill"></i>
                                    </div>
                                    <div>
                                        <div class="small fw-bold" style="color: var(--text-main);">Selamat Datang!</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">Sistem siap digunakan.</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="vr-separator d-none d-sm-block"></div>

            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle-no-caret" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    
                    <div class="text-end me-2 d-none d-sm-block">
                        <div class="fw-bold small mb-0" style="color: var(--text-main, #334155); font-size: 0.85rem;"><?php echo htmlspecialchars($d_hdr['nama_lengkap']); ?></div>
                        <span class="role-indicator"><?php echo strtoupper($d_hdr['role']); ?></span>
                    </div>
                    
                    <img src="<?php echo $foto_header; ?>" alt="User" class="header-profile-img rounded-circle">
                </a>

                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-animate mt-2 p-2 shadow-lg border-0" style="min-width: 200px;">
                    <li class="d-sm-none px-3 py-2 border-bottom mb-2 text-center">
                        <div class="fw-bold" style="color: var(--text-main);"><?php echo htmlspecialchars($d_hdr['nama_lengkap']); ?></div>
                        <div class="small text-muted"><?php echo htmlspecialchars($d_hdr['jabatan']); ?></div>
                    </li>

                    <li>
                        <a class="dropdown-item rounded-2 py-2 mb-1" href="index.php?page=profil">
                            <i class="bi bi-person-gear me-2" style="color: var(--role-primary);"></i> Profil Saya
                        </a>
                    </li>
                    
                    <?php if($is_admin){ ?>
                    <li>
                        <a class="dropdown-item rounded-2 py-2 mb-1" href="index.php?page=pengaturan">
                            <i class="bi bi-sliders me-2 text-warning"></i> Pengaturan App
                        </a>
                    </li>
                    <?php } ?>
                    
                    <li><hr class="dropdown-divider my-1"></li>
                    
                    <li>
                        <a class="dropdown-item rounded-2 py-2 text-danger fw-bold btn-logout" href="index.php?action=logout">
                            <i class="bi bi-box-arrow-right me-2"></i> Keluar
                        </a>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- LOGIKA DARK MODE ---
        const toggleBtn = document.getElementById('themeToggle');
        const icon = toggleBtn.querySelector('i');
        const html = document.documentElement;
        
        const currentTheme = localStorage.getItem('theme') || 'light';
        applyTheme(currentTheme);

        toggleBtn.addEventListener('click', () => {
            const current = html.getAttribute('data-bs-theme');
            const newTheme = current === 'dark' ? 'light' : 'dark';
            applyTheme(newTheme);
            localStorage.setItem('theme', newTheme);
        });

        function applyTheme(theme) {
            html.setAttribute('data-bs-theme', theme);
            if (theme === 'dark') {
                icon.classList.replace('bi-moon-stars-fill', 'bi-sun-fill');
                toggleBtn.classList.add('text-warning');
            } else {
                icon.classList.replace('bi-sun-fill', 'bi-moon-stars-fill');
                toggleBtn.classList.remove('text-warning');
            }
        }

        // --- LOGOUT CONFIRMATION ---
        document.querySelectorAll('.btn-logout').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const href = this.getAttribute('href');
                Swal.fire({
                    title: 'Keluar?',
                    text: 'Anda yakin ingin logout?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#94a3b8',
                    confirmButtonText: '<i class="bi bi-box-arrow-right me-1"></i> Ya, Keluar',
                    cancelButtonText: 'Batal',
                    customClass: { popup: 'swal-compact' }
                }).then((result) => {
                    if (result.isConfirmed) window.location.href = href;
                });
            });
        });
    });
</script>