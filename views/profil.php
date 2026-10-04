<?php
// File: sarsip/profil.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ 
    header("location:index.php?page=login"); exit; 
}

$id_user = $_SESSION['id_user'];
$role    = $_SESSION['role'];

// 1. Ambil Data User Saat Ini
$q_user = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user='$id_user'");
$data   = mysqli_fetch_assoc($q_user);

// 2. Ambil Data App Settings (Untuk Unit Kerja & Instansi Default)
$q_set = mysqli_query($koneksi, "SELECT nama_instansi, nama_unit_kerja FROM app_settings LIMIT 1");
$d_set = mysqli_fetch_assoc($q_set);

// Unit Kerja & Instansi: Default dari settings
$unit_kerja_display = $d_set['nama_unit_kerja'] ?? '';
$instansi_display   = $d_set['nama_instansi'] ?? '';


// Helper Foto
$nama_encode = urlencode($data['nama_lengkap']);
$foto_path = "https://ui-avatars.com/api/?name={$nama_encode}&background=random";
if(!empty($data['foto_path']) && file_exists("uploads/profil/".$data['foto_path'])){
    $foto_path = "uploads/profil/".$data['foto_path'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Saya - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $role; ?>');
    </script>
    
    <style>
        :root {
            --bg-body: #f4f7fe;
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border-color: #f1f5f9;
        }
        [data-bs-theme="dark"] {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: rgba(255,255,255,0.08);
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); transition: background-color 0.3s; }
        .main-content { margin-left: 280px; padding: 20px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        
        .profile-header { 
            background: var(--role-gradient, linear-gradient(135deg, #4361ee, #3f37c9)); 
            height: 140px; 
            border-radius: 16px 16px 0 0; 
        }
        .profile-img { 
            width: 130px; height: 130px; border-radius: 50%; 
            border: 4px solid var(--bg-card); object-fit: cover; 
            margin-top: -65px; background: var(--bg-card); 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .card-profil {
            border: 1px solid var(--border-color);
            border-radius: 16px;
            background: var(--bg-card);
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.06);
            overflow: hidden;
        }
        .form-control, .form-select {
            border-radius: 10px;
            border-color: var(--border-color);
        }
        .form-control:focus {
            border-color: var(--role-primary, #4361ee);
            box-shadow: 0 0 0 3px rgba(var(--role-primary-rgb, 67, 97, 238), 0.1);
        }
        .foto-preview-wrapper {
            position: relative;
            display: inline-block;
        }
        .foto-change-overlay {
            position: absolute; bottom: 10px; right: 10px;
            width: 36px; height: 36px; border-radius: 50%;
            background: var(--role-primary, #4361ee); color: #fff;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: transform 0.2s;
        }
        .foto-change-overlay:hover { transform: scale(1.1); }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4">

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card-profil h-100">
                    <div class="profile-header"></div>
                    <div class="card-body pt-0 text-center px-3 pb-4">
                        <div class="foto-preview-wrapper">
                            <img src="<?php echo $foto_path; ?>?t=<?php echo time(); ?>" class="profile-img mb-3" id="fotoPreview">
                            <label for="fotoInput" class="foto-change-overlay" title="Ganti Foto">
                                <i class="bi bi-camera-fill"></i>
                            </label>
                        </div>
                        <h5 class="fw-bold mb-1" style="color: var(--text-main);"><?php echo htmlspecialchars($data['nama_lengkap']); ?></h5>
                        <p class="small mb-3" style="color: var(--text-muted);"><?php echo htmlspecialchars($data['jabatan']); ?></p>
                        <span class="badge rounded-pill px-3 py-2" style="background: var(--role-badge-bg); color: var(--role-badge-text); font-size: 0.75rem;">
                            <?php echo strtoupper($data['role']); ?>
                        </span>
                        
                        <div class="mt-3 pt-3 border-top text-start small" style="color: var(--text-muted);">
                            <div class="d-flex justify-content-between mb-2">
                                <span>NIP</span>
                                <span class="fw-bold" style="color: var(--text-main);"><?php echo $data['nip'] ?: '-'; ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Unit Kerja</span>
                                <span class="fw-bold" style="color: var(--text-main);"><?php echo $unit_kerja_display ?: '-'; ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Instansi</span>
                                <span class="fw-bold" style="color: var(--text-main);"><?php echo $instansi_display ?: '-'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card-profil h-100">
                    <div class="card-header py-3 fw-bold border-0" style="background: var(--bg-card); color: var(--text-main);">
                        <i class="bi bi-pencil-square me-2" style="color: var(--role-primary);"></i> Edit Profil & Password
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form id="formProfil" action="index.php?action=proses_profil" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="aksi" value="request_update">

                            <!-- Hidden File Input -->
                            <input type="file" name="foto" id="fotoInput" class="d-none" accept="image/jpeg,image/png">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-muted);">Nama Lengkap</label>
                                    <input type="text" name="nama_lengkap" class="form-control" value="<?php echo htmlspecialchars($data['nama_lengkap']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-muted);">NIP</label>
                                    <input type="text" name="nip" class="form-control" value="<?php echo htmlspecialchars($data['nip']); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small" style="color: var(--text-muted);">Jabatan</label>
                                <input type="text" name="jabatan" class="form-control" value="<?php echo htmlspecialchars($data['jabatan']); ?>">
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-muted);">Unit Kerja (Default System)</label>
                                    <input type="text" class="form-control" style="background: var(--bg-body); color: var(--text-muted);" value="<?php echo $unit_kerja_display; ?>" readonly>
                                    </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-muted);">Instansi (Default System)</label>
                                    <input type="text" class="form-control" style="background: var(--bg-body); color: var(--text-muted);" value="<?php echo $instansi_display; ?>" readonly>
                                </div>
                            </div>

                            <div class="row mb-3 border-top pt-3 mt-2">
                                <div class="col-md-12 mb-2">
                                    <label class="form-label fw-bold text-danger small"><i class="bi bi-key me-1"></i> Ganti Password (Opsional)</label>
                                </div>
                                <div class="col-md-6">
                                    <input type="password" name="password_baru" class="form-control" placeholder="Password Baru">
                                </div>
                                <div class="col-md-6">
                                    <input type="password" name="konfirmasi" class="form-control" placeholder="Ulangi Password Baru">
                                </div>
                                <div class="form-text small" style="color: var(--text-muted);">Kosongkan jika tidak ingin mengganti password.</div>
                            </div>

                            <div class="d-flex justify-content-end mt-3">
                                <button type="button" class="btn px-4 fw-bold shadow-sm" style="background: var(--role-gradient); color: #fff; border: none; border-radius: 10px;" onclick="confirmSubmit()">
                                    <i class="bi bi-save me-2"></i> Simpan Perubahan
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
    // Foto Preview
    document.getElementById('fotoInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if(file) {
            // Validate
            const validTypes = ['image/jpeg', 'image/png'];
            if(!validTypes.includes(file.type)) {
                Swal.fire({ icon: 'error', title: 'Format Salah', text: 'Hanya file JPG/PNG yang diizinkan.', customClass: { popup: 'swal-compact' } });
                this.value = '';
                return;
            }
            if(file.size > 2 * 1024 * 1024) {
                Swal.fire({ icon: 'error', title: 'Terlalu Besar', text: 'Ukuran foto maksimal 2MB.', customClass: { popup: 'swal-compact' } });
                this.value = '';
                return;
            }
            // Preview
            const reader = new FileReader();
            reader.onload = function(ev) {
                document.getElementById('fotoPreview').src = ev.target.result;
            };
            reader.readAsDataURL(file);
            
            Swal.fire({ 
                icon: 'info', title: 'Foto Dipilih', text: 'Klik "Simpan Perubahan" untuk menyimpan foto baru.', 
                timer: 2000, timerProgressBar: true, showConfirmButton: false,
                customClass: { popup: 'swal-compact' }
            });
        }
    });

    function confirmSubmit() {
        Swal.fire({
            title: 'Simpan Perubahan?',
            text: "Profil Anda akan diperbarui.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--role-primary').trim() || '#4361ee',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: '<i class="bi bi-save me-1"></i> Ya, Simpan!',
            cancelButtonText: 'Batal',
            customClass: { popup: 'swal-compact' }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('formProfil').submit();
            }
        })
    }
</script>
<?php include "views/footer.php"; ?>
</body>
</html>