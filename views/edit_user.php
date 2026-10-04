<?php
// File: sarsip/edit_user.php
session_start();
include 'config/koneksi.php';

// Cek Admin
if(!isset($_SESSION['status']) || $_SESSION['role'] != 'admin'){ header("location:index.php?page=dashboard"); exit; }

$id = $_GET['id'];
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user='$id'");
$data  = mysqli_fetch_assoc($query);

if(!$data){ header("location:index.php?page=data_user"); exit; }

// Ambil Default Setting
$q_set = mysqli_query($koneksi, "SELECT nama_instansi, nama_unit_kerja FROM app_settings LIMIT 1");
$d_set = mysqli_fetch_assoc($q_set);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit User - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
        .main-content { margin-left: 280px; padding: 30px; }
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #f59e0b, #d97706)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 100%, rgba(255,255,255,0.2) 0%, transparent 20%); }
        .form-label { font-weight: 600; font-size: 0.9rem; color: #495057; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="header-gradient">
                        <div class="header-pattern"></div>
                        <div class="d-flex justify-content-between align-items-center position-relative">
                            <div>
                                <h4 class="fw-bold mb-1"><i class="bi bi-pencil-square me-2"></i>Edit Pengguna</h4>
                                <p class="mb-0 opacity-75">Perbarui data akun pengguna.</p>
                            </div>
                            <a href="index.php?page=data_user" class="btn btn-light text-warning fw-bold rounded-pill shadow-sm px-4"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <form action="index.php?action=proses_user" method="POST">
                            <input type="hidden" name="edit_user" value="1">
                            <input type="hidden" name="id_user" value="<?php echo $data['id_user']; ?>">

                            <h6 class="text-warning fw-bold mb-3 border-bottom pb-2">Akun</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($data['username']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password Baru (Opsional)</label>
                                    <input type="password" name="password" class="form-control" placeholder="Isi jika ingin mengganti password">
                                </div>
                            </div>

                            <h6 class="text-warning fw-bold mb-3 border-bottom pb-2">Profil</h6>
                            <div class="row g-3 mb-3">
                                <div class="col-12">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" name="nama_lengkap" class="form-control" value="<?php echo htmlspecialchars($data['nama_lengkap']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">NIP / NRP</label>
                                    <input type="text" name="nip" class="form-control" value="<?php echo htmlspecialchars($data['nip']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jabatan</label>
                                    <input type="text" name="jabatan" class="form-control" value="<?php echo htmlspecialchars($data['jabatan']); ?>">
                                </div>
                            </div>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">TMT CPNS</label>
                                    <input type="date" name="tmt_cpns" class="form-control" value="<?php echo htmlspecialchars($data['tmt_cpns']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">No HP</label>
                                    <input type="text" name="no_hp" class="form-control" value="<?php echo htmlspecialchars($data['no_hp']); ?>">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Hak Akses (Role)</label>
                                <select name="role" class="form-select border-warning">
                                    <option value="kepegawaian" <?php echo ($data['role']=='kepegawaian')?'selected':''; ?>>User Kepegawaian (Kelola Cuti)</option>
                                    <option value="admin" <?php echo ($data['role']=='admin')?'selected':''; ?>>Administrator (Surat Dinas)</option>
                                </select>
                            </div>

                            <div class="bg-light p-3 rounded border mb-4">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted">Unit Kerja</label>
                                        <input type="text" name="unit_kerja" class="form-control bg-white" value="<?php echo htmlspecialchars($data['unit_kerja'] ?: $d_set['nama_unit_kerja']); ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted">Instansi</label>
                                        <input type="text" name="instansi" class="form-control bg-white" value="<?php echo htmlspecialchars($data['instansi'] ?: $d_set['nama_instansi']); ?>" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning text-white fw-bold shadow-sm btn-lg"><i class="bi bi-save me-2"></i>Simpan Perubahan</button>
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
    // Alert jika username kembar saat edit
    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.get('pesan') === 'gagal_username'){
        Swal.fire({ icon: 'error', title: 'Gagal', text: 'Username sudah digunakan user lain!' });
    }
</script>
<?php include "views/footer.php"; ?>
</body>
</html>