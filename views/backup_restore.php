<?php
// File: sarsip/backup_restore.php
session_start();
include 'config/koneksi.php';

// Cek Login & Admin
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}
if($_SESSION['role'] != 'admin'){
    echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=dashboard';</script>"; exit;
}

// 1. PANGGIL LOGIC STATISTIK (Embedded Logic agar tidak perlu file terpisah)
$db_name = "db_sarsip"; // Nama Default jika gagal ambil
if ($result = mysqli_query($koneksi, "SELECT DATABASE()")) {
    $row = mysqli_fetch_row($result);
    $db_name = $row[0];
}

// Hitung Ukuran DB
$db_size = 0;
$total_tables = 0;
$q_size = mysqli_query($koneksi, "SHOW TABLE STATUS");
while($row = mysqli_fetch_assoc($q_size)) {
    $db_size += $row["Data_length"] + $row["Index_length"];
    $total_tables++;
}
$db_size_mb = round($db_size / 1024 / 1024, 2);

// Hitung Ukuran File Uploads
$upload_dir = 'uploads';
$files_size = 0;
if(is_dir($upload_dir)){
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($upload_dir)) as $file){
        $files_size += $file->getSize();
    }
}
$files_size_mb = round($files_size / 1024 / 1024, 2);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Backup & Restore - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"] ?? "admin"; ?>');
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; height: 100%; transition: transform 0.2s; }
        .card-modern:hover { transform: translateY(-5px); }
        
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #11998e, #38ef7d)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.2) 0%, transparent 20%); }

        .stat-box { background: #f8fafc; padding: 15px; border-radius: 12px; margin-bottom: 10px; border: 1px solid #e2e8f0; }
        .stat-value { font-size: 1.2rem; font-weight: 700; color: #334155; }
        .stat-label { font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Custom File Input */
        .file-upload-wrapper { position: relative; width: 100%; height: 100px; border: 2px dashed #cbd5e1; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #f8fafc; transition: 0.2s; }
        .file-upload-wrapper:hover { border-color: #3b82f6; background: #eff6ff; }
        .file-upload-wrapper input[type="file"] { position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .file-upload-text { text-align: center; color: #64748b; pointer-events: none; }

        /* Dark Mode */
        [data-bs-theme="dark"] .card-modern { background: #1e293b; color: #f8fafc; }
        [data-bs-theme="dark"] .stat-box { background: #0f172a; border-color: #334155; }
        [data-bs-theme="dark"] .stat-value { color: #e2e8f0; }
        [data-bs-theme="dark"] .file-upload-wrapper { background: #0f172a; border-color: #475569; }

        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    
    <?php include 'views/header_menu.php'; ?>

    <div class="container-fluid mt-4">
        
        <div class="card card-modern mb-4" style="height: auto;">
            <div class="header-gradient">
                <div class="header-pattern"></div>
                <h4 class="fw-bold mb-1"><i class="bi bi-database-fill-gear me-2"></i>Backup & Restore</h4>
                <p class="mb-0 opacity-75">Amankan data arsip secara berkala untuk mencegah kehilangan data.</p>
            </div>
        </div>

        <div class="row g-4">
            
            <div class="col-md-4">
                <div class="card card-modern">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-activity me-2"></i>Status Penyimpanan</h6>
                        
                        <div class="stat-box d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $total_tables; ?></div>
                                <div class="stat-label">Total Tabel</div>
                            </div>
                            <i class="bi bi-table fs-2 text-primary opacity-25"></i>
                        </div>

                        <div class="stat-box d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $db_size_mb; ?> MB</div>
                                <div class="stat-label">Ukuran Database</div>
                            </div>
                            <i class="bi bi-database fs-2 text-success opacity-25"></i>
                        </div>

                        <div class="stat-box d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $files_size_mb; ?> MB</div>
                                <div class="stat-label">File Arsip (Uploads)</div>
                            </div>
                            <i class="bi bi-folder fs-2 text-warning opacity-25"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-modern">
                    <div class="card-body p-4 d-flex flex-column">
                        <h6 class="fw-bold text-success mb-3"><i class="bi bi-cloud-download-fill me-2"></i>Backup Data</h6>
                        <p class="text-muted small mb-4">Unduh file backup untuk disimpan di tempat aman (Komputer/Cloud).</p>
                        
                        <div class="d-grid gap-3 mt-auto">
                            <button onclick="downloadBackup('db')" class="btn btn-success fw-bold py-2 shadow-sm text-start ps-3">
                                <i class="bi bi-filetype-sql fs-5 me-2 align-middle"></i> Backup Database (.sql)
                            </button>
                            
                            <button onclick="downloadBackup('file')" class="btn btn-outline-dark fw-bold py-2 shadow-sm text-start ps-3">
                                <i class="bi bi-file-earmark-zip fs-5 me-2 align-middle"></i> Backup File Arsip (.zip)
                            </button>
                        </div>
                        
                        <div class="mt-3 text-center">
                            <small class="text-secondary x-small fst-italic"><i class="bi bi-info-circle me-1"></i>Backup file .zip mungkin memakan waktu.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-modern">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-danger mb-3"><i class="bi bi-cloud-upload-fill me-2"></i>Restore Database</h6>
                        <p class="text-muted small mb-3">Kembalikan database dari file <b>.sql</b>. <br><span class="text-danger fw-bold">PERINGATAN:</span> Data saat ini akan ditimpa!</p>
                        
                        <form action="index.php?action=proses_backup" method="POST" enctype="multipart/form-data" id="formRestore">
                            <input type="hidden" name="restore" value="1">
                            
                            <div class="file-upload-wrapper mb-2" style="height: 70px;">
                                <input type="file" name="file_sql" accept=".sql" onchange="updateFileName(this, 'fileNameSql')">
                                <div class="file-upload-text">
                                    <i class="bi bi-database fs-4 d-block mb-1"></i>
                                    <span id="fileNameSql" class="small">File Database (.sql)</span>
                                </div>
                            </div>
                            
                            <div class="file-upload-wrapper mb-3" style="height: 70px;">
                                <input type="file" name="file_zip" accept=".zip" onchange="updateFileName(this, 'fileNameZip')">
                                <div class="file-upload-text">
                                    <i class="bi bi-folder-zip fs-4 d-block mb-1"></i>
                                    <span id="fileNameZip" class="small">File Arsip (.zip)</span>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="button" class="btn btn-danger fw-bold py-2 shadow-sm" onclick="confirmRestore()">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i> Restore Sekarang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // 1. UPDATE FILE NAME DISPLAY
    function updateFileName(input, id) {
        const display = document.getElementById(id);
        if (input.files && input.files[0]) {
            display.innerHTML = '<span class="text-primary fw-bold">' + input.files[0].name + '</span>';
        } else {
            display.innerText = 'Pilih File';
        }
    }

    // 2. LOADING DOWNLOAD
    function downloadBackup(type) {
        let title = type === 'db' ? 'Memproses Database...' : 'Mengompres File...';
        let text = type === 'db' ? 'File SQL akan segera diunduh.' : 'Mohon tunggu, proses ZIP sedang berjalan.';
        
        Swal.fire({
            title: title,
            text: text,
            icon: 'info',
            timer: 4000,
            timerProgressBar: true,
            didOpen: () => { Swal.showLoading() }
        });
        // Redirect
        window.location.href = 'index.php?action=proses_backup&aksi=backup_' + type;
    }

    // 3. KONFIRMASI RESTORE
    function confirmRestore() {
        const fileSql = document.querySelector('input[name="file_sql"]');
        const fileZip = document.querySelector('input[name="file_zip"]');
        
        if (!fileSql.files.length && !fileZip.files.length) {
            Swal.fire('Pilih File!', 'Silakan pilih file .sql atau .zip terlebih dahulu.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Yakin Restore Database?',
            html: "Data saat ini akan <b>DIHAPUS & DIGANTI</b> dengan data backup.<br>Tindakan ini tidak dapat dibatalkan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Restore!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Sedang Merestore...',
                    text: 'Mohon tunggu dan jangan tutup halaman ini.',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading() }
                });
                document.getElementById('formRestore').submit();
            }
        });
    }

    // 4. NOTIFIKASI HASIL
    const urlParams = new URLSearchParams(window.location.search);
    const pesan = urlParams.get('pesan');
    if (pesan === 'sukses_restore') {
        Swal.fire({ icon: 'success', title: 'Restore Berhasil!', text: 'Database telah dikembalikan ke versi backup.', timer: 3000 });
        window.history.replaceState(null, null, window.location.pathname);
    } else if (pesan === 'gagal_upload') {
        Swal.fire({ icon: 'error', title: 'Gagal!', text: 'File backup tidak valid atau kosong.' });
    }
</script>
<?php include "views/footer.php"; ?>
</body>
</html>