<?php
// File: sarsip/sidebar_menu.php

// 1. LOGIKA AMBIL PENGATURAN (NAMA APP & LOGO)
if(!isset($koneksi)){
    if(file_exists('config/koneksi.php')) include 'config/koneksi.php';
}

// Default Values
$app_name_display = isset($app_name) ? $app_name : "SARSIP"; 
$app_logo_src     = ""; // Default kosong

if(isset($koneksi)){
    $q_setting = @mysqli_query($koneksi, "SELECT * FROM app_settings LIMIT 1");
    if($q_setting && mysqli_num_rows($q_setting) > 0){
        $d_setting = mysqli_fetch_assoc($q_setting);
        
        // Ambil Nama Aplikasi
        if(!empty($d_setting['nama_aplikasi'])) $app_name_display = $d_setting['nama_aplikasi'];
        
        // Ambil Logo (Cek kolom 'logo' dulu, lalu 'logo_path')
        $db_logo = !empty($d_setting['logo']) ? $d_setting['logo'] : ($d_setting['logo_path'] ?? '');
        if(!empty($db_logo) && file_exists('assets/'.$db_logo)){
            $app_logo_src = 'assets/'.$db_logo;
        }
    }
}

// ROLE INFO
$current_role = $_SESSION['role'] ?? 'admin';
$is_admin = ($current_role == 'admin');
$is_kepeg = ($current_role == 'kepegawaian');

// 2. FUNGSI HELPER ACTIVE STATE
$page_param = isset($_GET['page']) ? $_GET['page'] : '';
$current_page = 'index.php' . ($page_param ? '?page=' . $page_param : '');

function set_active($page_check) {
    global $current_page;
    if (is_array($page_check)) { return in_array($current_page, $page_check) ? 'active' : ''; }
    return ($current_page == $page_check) ? 'active' : '';
}

function set_show_collapse($pages_check) {
    global $current_page;
    return in_array($current_page, $pages_check) ? 'show' : '';
}

function set_active_parent($pages_check) {
    global $current_page;
    return in_array($current_page, $pages_check) ? 'fw-bold' : '';
}
?>

<script>
    const storedTheme = localStorage.getItem('theme');
    if (storedTheme) { document.documentElement.setAttribute('data-bs-theme', storedTheme); } 
    else { document.documentElement.setAttribute('data-bs-theme', 'light'); }
    // Set role attribute for theming
    document.documentElement.setAttribute('data-role', '<?php echo $current_role; ?>');
    // Restore sidebar state
    if(localStorage.getItem('sidebarMinimized') === 'true' && window.innerWidth > 768) {
        document.body.classList.add('sidebar-minimized');
    }
</script>

<!-- Role Theme CSS -->
<link rel="stylesheet" href="assets/theme.css">

<button class="btn btn-primary d-md-none rounded-circle shadow-lg" id="btnMobileSidebar" 
        style="position: fixed; top: 15px; left: 15px; z-index: 1060; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center;">
    <i class="bi bi-list fs-4 text-white"></i>
</button>

<div id="sidebarOverlay" class="d-none" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.4); backdrop-filter: blur(2px); z-index: 1040;"></div>

<style>
    :root {
        --sidebar-width: 280px;
        --sidebar-bg: #ffffff;
        --sidebar-border: #f1f5f9;
        --text-main: #334155;
        --text-muted: #94a3b8;
        --hover-bg: #f8fafc;
    }

    /* Dark Mode Variables */
    [data-bs-theme="dark"] {
        --sidebar-bg: #1e293b;
        --sidebar-border: #334155;
        --text-main: #e2e8f0;
        --text-muted: #64748b;
        --hover-bg: #334155;
    }

    .sidebar {
        position: fixed; top: 0; left: 0; bottom: 0; 
        width: var(--sidebar-width); height: 100vh;
        overflow-y: auto; z-index: 1050; 
        background-color: var(--sidebar-bg); 
        border-right: 1px solid var(--sidebar-border);
        transition: width 0.3s ease, transform 0.3s ease;
        display: flex; flex-direction: column;
        box-shadow: 4px 0 24px rgba(0,0,0,0.02);
    }
    
    .sidebar-header {
        padding: 1.5rem 1.25rem 1rem;
        text-align: center;
        border-bottom: 1px solid var(--sidebar-border);
    }

    .app-logo {
        width: 50px; height: 50px; object-fit: contain;
        margin-bottom: 8px; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));
        transition: all 0.3s;
    }
    .app-logo:hover { transform: scale(1.05); }

    .nav-label {
        font-size: 0.68rem; font-weight: 700; letter-spacing: 1px;
        color: var(--text-muted); margin-top: 1.2rem; margin-bottom: 0.4rem;
        padding-left: 1rem; text-transform: uppercase;
    }

    .nav-link { 
        color: var(--text-main); padding: 0.65rem 1rem; 
        display: flex; align-items: center; 
        text-decoration: none; transition: 0.2s; 
        border-radius: 10px; margin-bottom: 2px; font-weight: 500; font-size: 0.9rem;
    }
    
    .nav-link i { font-size: 1.1rem; margin-right: 10px; opacity: 0.7; transition: 0.2s; }
    
    .nav-link:hover { background-color: var(--hover-bg); color: var(--role-sidebar-active-text, #2563eb); }
    .nav-link:hover i { opacity: 1; }

    /* Active State Style - uses role CSS vars */
    .nav-link.active { 
        background-color: var(--role-sidebar-active, #eff6ff); 
        color: var(--role-sidebar-active-text, #2563eb); 
        font-weight: 600;
    }
    [data-bs-theme="dark"] .nav-link.active { 
        background-color: var(--role-sidebar-active) !important; 
        color: #fff !important; 
    }

    /* Submenu Style */
    .submenu-wrapper {
        margin-left: 1.5rem; padding-left: 0.5rem;
        border-left: 2px solid var(--sidebar-border);
    }
    .submenu-link { padding: 0.45rem 1rem; font-size: 0.85rem; border-radius: 8px; }
    .submenu-link.active { background-color: transparent; color: var(--role-sidebar-active-text, #2563eb); font-weight: 600; }
    .submenu-link::before { display: none; }

    /* Scrollbar */
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-thumb { background-color: var(--sidebar-border); border-radius: 10px; }

    @media (max-width: 768px) {
        .sidebar { transform: translateX(-100%); }
        .sidebar.show { transform: translateX(0); }
    }

    /* Sidebar bottom card */
    .sidebar-bottom-card {
        margin: 0.5rem 0.75rem 1rem;
        padding: 0.75rem;
        border-radius: 12px;
        border: 1px solid var(--sidebar-border);
        background: var(--role-gradient-soft, #f8fafc);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .sidebar-bottom-card .user-avatar {
        width: 34px; height: 34px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.85rem;
        background: var(--role-primary, #4361ee);
        color: #fff;
        flex-shrink: 0;
    }
</style>

<div class="sidebar" id="sidebarMenu">
    
    <div class="sidebar-header">
        <button type="button" class="btn-close d-md-none position-absolute top-0 end-0 m-3" id="btnCloseSidebar"></button>

        <?php if(!empty($app_logo_src)): ?>
            <img src="<?php echo $app_logo_src; ?>?t=<?php echo time(); ?>" alt="Logo" class="app-logo">
        <?php else: ?>
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-1" 
                 style="width: 50px; height: 50px; background: var(--role-gradient); color: #fff;">
                <i class="bi bi-building fs-4"></i>
            </div>
        <?php endif; ?>

        <h5 class="fw-bold mb-0" style="letter-spacing: -0.5px; font-size: 1rem; color: var(--text-main);">
            <?php echo $app_name_display; ?>
        </h5>
        <small class="d-block mt-1" style="font-size: 0.7rem; color: var(--text-muted);">
            <?php echo $is_admin ? 'Sistem Arsip & Surat Dinas' : 'Manajemen Kepegawaian'; ?>
        </small>
    </div>

    <nav class="flex-grow-1 px-3 pb-2">
        
        <div class="nav-label">Dashboard</div>
        <a href="index.php?page=dashboard" class="nav-link <?php echo set_active('index.php?page=dashboard'); ?>" data-title="Dashboard">
            <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
        </a>

        <?php if($is_kepeg){ ?>
        <!-- ============ KEPEGAWAIAN MENU ============ -->
        <div class="nav-label">Manajemen Cuti</div>
        <a href="index.php?page=data_pegawai" class="nav-link <?php echo set_active('index.php?page=data_pegawai'); ?>" data-title="Daftar Pegawai">
            <i class="bi bi-people"></i> <span>Daftar Pegawai</span>
        </a>
        <a href="index.php?page=input_cuti" class="nav-link <?php echo set_active('index.php?page=input_cuti'); ?>" data-title="Input Cuti">
            <i class="bi bi-calendar-plus"></i> <span>Input Cuti</span>
        </a>
        <a href="index.php?page=riwayat_cuti" class="nav-link <?php echo set_active('index.php?page=riwayat_cuti'); ?>" data-title="Riwayat Cuti">
            <i class="bi bi-clock-history"></i> <span>Riwayat Cuti</span>
        </a>
        <a href="index.php?page=rekap_cuti" class="nav-link <?php echo set_active('index.php?page=rekap_cuti'); ?>" data-title="Monitoring Kuota">
            <i class="bi bi-pie-chart"></i> <span>Monitoring Kuota</span>
        </a>
        <a href="index.php?page=laporan_cuti" class="nav-link <?php echo set_active('index.php?page=laporan_cuti'); ?>" data-title="Laporan Cuti">
            <i class="bi bi-printer"></i> <span>Laporan Cuti</span>
        </a>
        <a href="index.php?page=data_hari_libur" class="nav-link <?php echo set_active('index.php?page=data_hari_libur'); ?>" data-title="Hari Libur">
            <i class="bi bi-calendar-event"></i> <span>Hari Libur</span>
        </a>
        <?php } ?>

        <?php if($is_admin){ ?>
        <!-- ============ ADMIN MENU ============ -->
        <div class="nav-label">Operasional Arsip</div>
        <a href="index.php?page=penomoran_surat" class="nav-link <?php echo set_active('index.php?page=penomoran_surat'); ?>" data-title="Penomoran Surat">
            <i class="bi bi-list-ol"></i> <span>Penomoran Surat</span>
        </a>
        <a href="index.php?page=input_arsip" class="nav-link <?php echo set_active('index.php?page=input_arsip'); ?>" data-title="Input Arsip">
            <i class="bi bi-cloud-arrow-up"></i> <span>Input Arsip</span>
        </a>
        <a href="index.php?page=data_dokumen" class="nav-link <?php echo (!isset($_GET['kategori']) && set_active('index.php?page=data_dokumen') == 'active') ? 'active' : ''; ?>" data-title="Semua Arsip">
            <i class="bi bi-folder2-open"></i> <span>Semua Arsip</span>
        </a>

        <a class="nav-link dropdown-toggle d-flex justify-content-between align-items-center <?php echo isset($_GET['kategori']) ? 'active' : ''; ?>" data-bs-toggle="collapse" href="#collapseKategori" role="button" aria-expanded="<?php echo isset($_GET['kategori']) ? 'true' : 'false'; ?>" aria-controls="collapseKategori">
            <span><i class="bi bi-collection"></i> Kategori Arsip</span>
        </a>
        <div class="collapse <?php echo isset($_GET['kategori']) ? 'show' : ''; ?>" id="collapseKategori">
            <div class="submenu-wrapper">
                <a href="index.php?page=data_dokumen&kategori=Surat Masuk" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='Surat Masuk')?'active':''; ?>">
                    <i class="bi bi-box-arrow-in-right"></i> <span>Surat Masuk</span>
                </a>
                <a href="index.php?page=data_dokumen&kategori=Surat Keluar" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='Surat Keluar')?'active':''; ?>">
                    <i class="bi bi-box-arrow-up-right"></i> <span>Surat Keluar</span>
                </a>
                <a href="index.php?page=data_dokumen&kategori=SK" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='SK')?'active':''; ?>">
                    <i class="bi bi-file-earmark-text"></i> <span>SK (Keputusan)</span>
                </a>
                <a href="index.php?page=data_dokumen&kategori=Surat Perintah" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='Surat Perintah')?'active':''; ?>">
                    <i class="bi bi-file-earmark-person"></i> <span>Surat Perintah</span>
                </a>
                <a href="index.php?page=data_dokumen&kategori=Surat Pernyataan" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='Surat Pernyataan')?'active':''; ?>">
                    <i class="bi bi-file-earmark-check"></i> <span>Surat Pernyataan</span>
                </a>
                <a href="index.php?page=data_dokumen&kategori=Pengumuman" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='Pengumuman')?'active':''; ?>">
                    <i class="bi bi-megaphone"></i> <span>Pengumuman</span>
                </a>
                <a href="index.php?page=data_dokumen&kategori=Lainnya" class="nav-link submenu-link <?php echo (isset($_GET['kategori']) && $_GET['kategori']=='Lainnya')?'active':''; ?>">
                    <i class="bi bi-archive"></i> <span>Arsip Lainnya</span>
                </a>
            </div>
        </div>

        <div class="nav-label">Tanda Tangan & Alat</div>
        <a href="index.php?page=tanda_tangan" class="nav-link <?php echo set_active('index.php?page=tanda_tangan'); ?>" data-title="TTD QR">
            <i class="bi bi-pen"></i> <span>Tanda Tangan QR</span>
        </a>
        <a href="index.php?page=tools_pdf" class="nav-link <?php echo set_active('index.php?page=tools_pdf'); ?>" data-title="PDF Tools">
            <i class="bi bi-file-earmark-pdf"></i> <span>Alat PDF</span>
        </a>
        <a href="index.php?page=laporan" class="nav-link <?php echo set_active('index.php?page=laporan'); ?>" data-title="Laporan">
            <i class="bi bi-printer"></i> <span>Laporan Arsip</span>
        </a>

        <div class="nav-label">Retensi Arsip</div>
        <a href="index.php?page=arsip_aktif" class="nav-link <?php echo set_active('index.php?page=arsip_aktif'); ?>" data-title="Arsip Aktif">
            <i class="bi bi-check-circle text-success"></i> <span>Arsip Aktif</span>
        </a>
        <a href="index.php?page=arsip_inaktif" class="nav-link <?php echo set_active('index.php?page=arsip_inaktif'); ?>" data-title="Arsip Inaktif">
            <i class="bi bi-x-circle text-danger"></i> <span>Arsip Inaktif</span>
        </a>
        
        <div class="nav-label">Administrator</div>
        <a href="index.php?page=pengaturan" class="nav-link <?php echo set_active('index.php?page=pengaturan'); ?>" data-title="Pengaturan">
            <i class="bi bi-sliders"></i> <span>Pengaturan Umum</span>
        </a>
        <a href="index.php?page=master_kategori" class="nav-link <?php echo set_active('index.php?page=master_kategori'); ?>" data-title="Kategori Surat">
            <i class="bi bi-tags"></i> <span>Kategori Arsip</span>
        </a>
        <a href="index.php?page=data_pejabat" class="nav-link <?php echo set_active('index.php?page=data_pejabat'); ?>" data-title="Pejabat TTD">
            <i class="bi bi-person-badge"></i> <span>Kelola Pejabat TTD</span>
        </a>
        <a href="index.php?page=data_user" class="nav-link <?php echo set_active('index.php?page=data_user'); ?>" data-title="Kelola User">
            <i class="bi bi-people"></i> <span>Kelola User</span>
        </a> 
        <a href="index.php?page=backup_restore" class="nav-link <?php echo set_active('index.php?page=backup_restore'); ?>" data-title="Backup">
            <i class="bi bi-hdd-network"></i> <span>Backup & Restore</span>
        </a>
        <?php } ?>



    </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar   = document.getElementById('sidebarMenu');
    const overlay   = document.getElementById('sidebarOverlay');
    const btnMobile = document.getElementById('btnMobileSidebar');
    const btnClose  = document.getElementById('btnCloseSidebar');

    // ========== MOBILE TOGGLE ==========
    function toggleMobileSidebar() {
        sidebar.classList.toggle('show');
        if(sidebar.classList.contains('show')) overlay.classList.remove('d-none');
        else overlay.classList.add('d-none');
    }
    if(btnMobile) btnMobile.addEventListener('click', toggleMobileSidebar);
    if(btnClose) btnClose.addEventListener('click', toggleMobileSidebar);
    if(overlay) overlay.addEventListener('click', toggleMobileSidebar);

    // ========== DESKTOP MINIMIZE/MAXIMIZE ==========
    const btnToggle = document.getElementById('btnToggleSidebar');
    if(btnToggle) {
        btnToggle.addEventListener('click', function() {
            if(window.innerWidth <= 768) {
                // Mobile: use mobile toggle
                toggleMobileSidebar();
            } else {
                // Desktop: minimize/maximize
                document.body.classList.toggle('sidebar-minimized');
                const isMinimized = document.body.classList.contains('sidebar-minimized');
                localStorage.setItem('sidebarMinimized', isMinimized);
                // Update icon
                const icon = this.querySelector('i');
                if(icon) {
                    icon.className = isMinimized ? 'bi bi-arrows-angle-expand fs-5' : 'bi bi-list fs-4';
                }
            }
        });
        // Set initial icon state
        if(document.body.classList.contains('sidebar-minimized')) {
            const icon = btnToggle.querySelector('i');
            if(icon) icon.className = 'bi bi-arrows-angle-expand fs-5';
        }
    }

    // ========== GLOBAL SWEETALERT HAPUS ==========
    document.querySelectorAll('.btn-alert-hapus').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const href = this.getAttribute('href');
            Swal.fire({ 
                title: 'Hapus Data?', 
                text: 'Data yang dihapus tidak dapat dikembalikan!', 
                icon: 'warning', 
                showCancelButton: true, 
                confirmButtonColor: '#ef4444', 
                cancelButtonColor: '#94a3b8',
                confirmButtonText: '<i class="bi bi-trash me-1"></i> Ya, Hapus!',
                cancelButtonText: 'Batal',
                customClass: { popup: 'swal-compact' }
            })
            .then((result) => { if (result.isConfirmed) window.location.href = href; });
        });
    });

    // ========== GLOBAL SWEETALERT FROM URL PARAMS ==========
    const urlParams = new URLSearchParams(window.location.search);
    const pesan = urlParams.get('pesan');
    
    const pesanMap = {
        'sukses': { icon: 'success', title: 'Berhasil!', text: 'Data berhasil disimpan.' },
        'sukses_hapus': { icon: 'success', title: 'Terhapus!', text: 'Data berhasil dihapus.' },
        'sukses_update': { icon: 'success', title: 'Diperbarui!', text: 'Data berhasil diperbarui.' },
        'sukses_tambah': { icon: 'success', title: 'Berhasil!', text: 'Data berhasil ditambahkan.' },
        'gagal': { icon: 'error', title: 'Gagal!', text: 'Username atau Password salah.' },
        'belum_login': { icon: 'warning', title: 'Akses Ditolak', text: 'Silakan login terlebih dahulu.' },
        'profil_updated': { icon: 'success', title: 'Berhasil!', text: 'Profil berhasil diperbarui.' },
        'password_mismatch': { icon: 'error', title: 'Gagal!', text: 'Konfirmasi password tidak cocok.' },
        'foto_invalid': { icon: 'error', title: 'Gagal!', text: 'Format foto harus JPG atau PNG.' },
        'foto_gagal': { icon: 'error', title: 'Gagal!', text: 'Gagal mengupload foto. Cek permission folder.' },
        'cuti_berhasil': { icon: 'success', title: 'Berhasil!', text: 'Data cuti berhasil disimpan.' },
        'cuti_approved': { icon: 'success', title: 'Disetujui!', text: 'Cuti berhasil disetujui dan kuota berkurang.' },
        'cuti_rejected': { icon: 'info', title: 'Ditolak', text: 'Cuti berhasil ditolak.' },
        'cuti_deleted': { icon: 'success', title: 'Terhapus!', text: 'Data cuti berhasil dihapus.' },
        'pegawai_berhasil': { icon: 'success', title: 'Berhasil!', text: 'Data pegawai berhasil disimpan.' },
        'pegawai_hapus': { icon: 'success', title: 'Terhapus!', text: 'Data pegawai berhasil dihapus.' },
        'import_berhasil': { icon: 'success', title: 'Berhasil!', text: 'Data pegawai berhasil diimport.' },
        'user_berhasil': { icon: 'success', title: 'Berhasil!', text: 'Data user berhasil disimpan.' },
        'user_hapus': { icon: 'success', title: 'Terhapus!', text: 'User berhasil dihapus.' },
        'kuota_kurang': { icon: 'error', title: 'Kuota Tidak Cukup!', text: 'Sisa kuota cuti tidak mencukupi permintaan.' },
        'cuti_invalid': { icon: 'error', title: 'Data Tidak Valid!', text: 'Data cuti tidak ditemukan atau sudah disetujui.' },
        'cuti_locked': { icon: 'warning', title: 'Tidak Dapat Diubah!', text: 'Cuti yang sudah disetujui tidak dapat diedit. Hapus dan buat ulang.' },
        'dokumen_berhasil': { icon: 'success', title: 'Berhasil!', text: 'Dokumen berhasil disimpan.' },
        'dokumen_hapus': { icon: 'success', title: 'Terhapus!', text: 'Dokumen berhasil dihapus.' },
        'pengaturan_updated': { icon: 'success', title: 'Tersimpan!', text: 'Pengaturan berhasil diperbarui.' },
        'pejabat_berhasil': { icon: 'success', title: 'Berhasil!', text: 'Data pejabat berhasil disimpan.' },
        'pejabat_hapus': { icon: 'success', title: 'Terhapus!', text: 'Pejabat berhasil dihapus.' },
        'ttd_sukses': { icon: 'success', title: 'Berhasil!', text: 'QR Code TTD berhasil dibubuhkan.' },
    };

    if(pesan && pesanMap[pesan]) {
        const p = pesanMap[pesan];
        Swal.fire({
            icon: p.icon,
            title: p.title,
            text: p.text,
            timer: 2500,
            timerProgressBar: true,
            showConfirmButton: false,
            customClass: { popup: 'swal-compact' }
        });
        // Clean URL
        const cleanUrl = window.location.pathname + '?page=' + (urlParams.get('page') || 'dashboard');
        window.history.replaceState({}, '', cleanUrl);
    }
});
</script>