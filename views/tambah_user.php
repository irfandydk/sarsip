<?php 
// File: sarsip/tambah_user.php
session_start();

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}
if($_SESSION['role'] != 'admin'){
    header("location:index.php?page=dashboard"); exit;
}

include 'config/koneksi.php';

// AMBIL DEFAULT SETTINGS
$q_set = mysqli_query($koneksi, "SELECT nama_instansi, nama_unit_kerja FROM app_settings LIMIT 1");
$d_set = mysqli_fetch_assoc($q_set);

$default_unit = isset($d_set['nama_unit_kerja']) ? $d_set['nama_unit_kerja'] : '-';
$default_inst = isset($d_set['nama_instansi']) ? $d_set['nama_instansi'] : 'BASARNAS';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah User - SARSIP</title>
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
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 100%, rgba(255,255,255,0.2) 0%, transparent 20%); }
        .form-label { font-weight: 600; color: #495057; }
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
                                    <h4 class="fw-bold mb-1">Tambah User Baru</h4>
                                    <p class="mb-0 opacity-75">Daftarkan akun pegawai atau administrator.</p>
                                </div>
                                <a href="index.php?page=data_user" class="btn btn-light text-primary fw-bold rounded-pill px-4 shadow-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
                            </div>
                        </div>
                        
                        <div class="card-body p-4">
                            <form id="formUser" action="index.php?action=proses_user" method="POST" autocomplete="off">
                                <input type="hidden" name="simpan_user" value="1">
                                
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Username <span class="text-danger">*</span></label>
                                        <input type="text" name="username" class="form-control" required placeholder="Cth: budisantoso">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password" class="form-control" required placeholder="Min. 6 karakter">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_lengkap" class="form-control" required placeholder="Cth: Budi Santoso, S.Kom">
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">NIP / NRP</label>
                                        <input type="text" name="nip" class="form-control" placeholder="Nomor Induk Pegawai">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Jabatan</label>
                                        <input type="text" name="jabatan" class="form-control" placeholder="Cth: Staf Administrasi">
                                    </div>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label">TMT CPNS</label>
                                        <input type="date" name="tmt_cpns" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">No HP</label>
                                        <input type="text" name="no_hp" class="form-control" placeholder="Cth: 08123456789">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label text-primary">Hak Akses (Role) <span class="text-danger">*</span></label>
                                    <select name="role" class="form-select border-primary" required>
                                        <option value="">-- Pilih Level Akses --</option>
                                        <option value="kepegawaian">User Kepegawaian (Kelola Cuti)</option>
                                        <option value="admin">Administrator (Surat Dinas)</option>
                                    </select>
                                </div>

                                <div class="bg-light p-3 rounded border mb-4">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small text-muted">Unit Kerja</label>
                                            <input type="text" name="unit_kerja" class="form-control bg-white fw-bold text-secondary" value="<?php echo htmlspecialchars($default_unit); ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small text-muted">Instansi</label>
                                            <input type="text" name="instansi" class="form-control bg-white fw-bold text-secondary" value="<?php echo htmlspecialchars($default_inst); ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <button type="button" onclick="konfirmasiSimpan()" class="btn btn-primary fw-bold px-5 shadow-sm">Simpan</button>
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
        function konfirmasiSimpan() {
            var form = document.getElementById('formUser');
            if(!form.checkValidity()){ form.reportValidity(); return; }
            
            Swal.fire({
                title: 'Simpan User Baru?',
                text: "Pastikan data sudah benar.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) { form.submit(); }
            })
        }
    </script>
<?php include "views/footer.php"; ?>
</body>
</html>