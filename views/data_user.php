<?php 
// File: sarsip/data_user.php
session_start();

// 1. CEK LOGIN & AKSES ADMIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}
if($_SESSION['role'] != 'admin'){
    echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=dashboard';</script>"; exit;
}

include 'config/koneksi.php';

// Helper: Warna Badge Role
function getRoleBadge($role){
    if($role == 'admin') return '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 rounded-pill">Administrator</span>';
    if($role == 'kepegawaian') return '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 rounded-pill">Kepegawaian</span>';
    if($role == 'user') return '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 rounded-pill">Pegawai</span>';
    return '<span class="badge bg-secondary">Unknown</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - SARSIP</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"]; ?>');
    </script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; transition: background-color 0.3s; }
        .main-content { margin-left: 280px; padding: 30px; transition: margin 0.3s; }
        
        .card-modern {
            border: none; border-radius: 16px;
            background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden;
        }
        .header-gradient {
            background: var(--role-gradient, linear-gradient(135deg, #4361ee, #3f37c9));
            color: #fff; padding: 2rem; position: relative;
        }
        .header-pattern {
            position: absolute; top: 0; right: 0; bottom: 0; left: 0;
            background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.2) 0%, transparent 20%);
        }
        
        .avatar-initial {
            width: 38px; height: 38px;
            background: #e0e7ff; color: #4338ca;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 14px; margin-right: 12px;
            overflow: hidden;
        }
        .avatar-img { width: 100%; height: 100%; object-fit: cover; }

        /* DataTables Customization */
        .dataTables_wrapper .dataTables_length select { border-radius: 50px; padding-left: 15px; padding-right: 30px; }
        .dataTables_wrapper .dataTables_filter input { border-radius: 50px; padding-left: 15px; }
        table.dataTable { border-collapse: collapse !important; }
        .table-custom th { 
            font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; 
            color: #64748b; background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1rem;
        }
        .table-custom td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; color: #334155; }

        /* Dark Mode Fixes */
        [data-bs-theme="dark"] .card-modern { background: #1e293b; color: #f8fafc; }
        [data-bs-theme="dark"] .form-control, [data-bs-theme="dark"] .form-select {
            background-color: #334155; border-color: #475569; color: #e0e0e0;
        }
        [data-bs-theme="dark"] .table-custom th { background-color: #0f172a; color: #94a3b8; border-color: #334155; }
        [data-bs-theme="dark"] .table-custom td { border-color: #334155; color: #f8fafc; }
        [data-bs-theme="dark"] .avatar-initial { background: #334155; color: #e2e8f0; }
        [data-bs-theme="dark"] .pagination .page-link { background-color: #1e293b; border-color: #334155; color: #e2e8f0; }
        [data-bs-theme="dark"] .pagination .page-item.active .page-link { background-color: #0d6efd; border-color: #0d6efd; color: #fff; }
        [data-bs-theme="dark"] .dataTables_length, [data-bs-theme="dark"] .dataTables_filter, [data-bs-theme="dark"] .dataTables_info { color: #94a3b8 !important; }

        @media (max-width: 768px) { .main-content { margin-left: 0 !important; padding: 15px; padding-top: 80px; } }
    </style>
</head>
<body>
    
    <?php include 'views/sidebar_menu.php'; ?>

    <div class="main-content">
        <?php include 'views/header_menu.php'; ?>

        <div class="container-fluid mt-4">
            
            <div class="card card-modern">
                
                <div class="header-gradient">
                    <div class="header-pattern"></div>
                    <div class="d-flex justify-content-between align-items-center position-relative">
                        <div>
                            <h4 class="fw-bold mb-1"><i class="bi bi-people-fill me-2"></i>Manajemen Pengguna</h4>
                            <p class="mb-0 opacity-75">Kelola akun, role akses, dan data pegawai.</p>
                        </div>
                        <a href="index.php?page=tambah_user" class="btn btn-light text-primary fw-bold rounded-pill shadow-sm px-4">
                            <i class="bi bi-person-plus-fill me-1"></i> Tambah User
                        </a>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table id="tableUser" class="table table-custom w-100">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Identitas Pegawai</th>
                                    <th>Jabatan & Posisi</th>
                                    <th>Hak Akses</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                $query = mysqli_query($koneksi, "SELECT * FROM users ORDER BY id_user DESC");
                                while($row = mysqli_fetch_assoc($query)){
                                    
                                    // Logic Avatar
                                    $initial = strtoupper(substr($row['nama_lengkap'], 0, 1));
                                    $has_foto = (!empty($row['foto_path']) && file_exists("uploads/profil/".$row['foto_path']));
                                    $img_src = $has_foto ? "uploads/profil/".$row['foto_path'] : "";
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-initial flex-shrink-0">
                                                <?php if($has_foto){ ?>
                                                    <img src="<?php echo $img_src; ?>" class="avatar-img" alt="Foto">
                                                <?php } else { echo $initial; } ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                                <div class="small text-muted font-monospace">
                                                    <i class="bi bi-person me-1"></i><?php echo htmlspecialchars($row['username']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark small"><?php echo htmlspecialchars($row['jabatan']); ?></div>
                                        <div class="text-muted small" style="font-size: 0.75rem;">
                                            NIP. <?php echo !empty($row['nip']) ? htmlspecialchars($row['nip']) : '-'; ?>
                                        </div>
                                        <div class="text-muted small fst-italic">
                                            <?php echo !empty($row['unit_kerja']) ? htmlspecialchars($row['unit_kerja']) : ''; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo getRoleBadge($row['role']); ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group shadow-sm rounded-pill" role="group">
                                            <a href="index.php?page=edit_user&id=<?php echo $row['id_user']; ?>" class="btn btn-sm btn-light border text-warning" title="Edit Data">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            
                                            <div class="btn-group" role="group">
                                                <button id="btnGroupDrop<?php echo $row['id_user']; ?>" type="button" class="btn btn-sm btn-light border text-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Reset Password">
                                                    <i class="bi bi-key-fill"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="btnGroupDrop<?php echo $row['id_user']; ?>">
                                                    <li><button class="dropdown-item small" onclick="konfirmasiReset(<?php echo $row['id_user']; ?>, 'admin')">Reset ke "admin"</button></li>
                                                    <li><button class="dropdown-item small" onclick="konfirmasiReset(<?php echo $row['id_user']; ?>, 'Kendari2026')">Reset ke "Kendari2026"</button></li>
                                                </ul>
                                            </div>
                                            
                                            <?php if($row['id_user'] != $_SESSION['id_user']){ ?>
                                            <button type="button" class="btn btn-sm btn-light border text-danger" 
                                                    onclick="konfirmasiHapus(<?php echo $row['id_user']; ?>)" title="Hapus User">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                            <?php } else { ?>
                                                <button class="btn btn-sm btn-light border text-secondary" disabled title="Akun Sendiri"><i class="bi bi-lock-fill"></i></button>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Inisialisasi DataTables
            $('#tableUser').DataTable({ 
                "language": {
                    "search": "Cari User:",
                    "lengthMenu": "Tampilkan _MENU_ user per halaman",
                    "zeroRecords": "Tidak ada data user ditemukan",
                    "info": "Halaman _PAGE_ dari _PAGES_",
                    "infoEmpty": "Tidak ada data",
                    "infoFiltered": "(difilter dari _MAX_ total data)",
                    "paginate": { "first": "«", "last": "»", "next": "›", "previous": "‹" }
                },
                "columnDefs": [
                    { "orderable": false, "targets": [0, 4] } 
                ]
            });

            // 1. SweetAlert Notifikasi dari URL (PHP Redirect)
            const urlParams = new URLSearchParams(window.location.search);
            const pesan = urlParams.get('pesan');
            if (pesan) {
                if (pesan === 'tambah_sukses') Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'User baru telah ditambahkan.', timer: 2000, showConfirmButton: false });
                else if (pesan === 'update_sukses') Swal.fire({ icon: 'success', title: 'Tersimpan!', text: 'Data user berhasil diperbarui.', timer: 2000, showConfirmButton: false });
                else if (pesan === 'hapus_sukses') Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'User berhasil dihapus.', timer: 2000, showConfirmButton: false });
                else if (pesan === 'reset_sukses') Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Password berhasil direset.', timer: 2000, showConfirmButton: false });
                else if (pesan === 'gagal_username') Swal.fire({ icon: 'error', title: 'Gagal', text: 'Username sudah digunakan orang lain!' });
                else if (pesan === 'gagal') Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan sistem.', });
                
                // Bersihkan URL agar alert tidak muncul saat refresh
                window.history.replaceState(null, null, window.location.pathname);
            }
        });

        // 2. Fungsi SweetAlert Konfirmasi Hapus
        function konfirmasiHapus(id){
            Swal.fire({
                title: 'Hapus User?',
                text: "Akun ini akan dihapus secara permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'index.php?action=proses_user&aksi=hapus&id=' + id;
                }
            })
        }

        // 3. Fungsi SweetAlert Konfirmasi Reset Password
        function konfirmasiReset(id, type){
            Swal.fire({
                title: 'Reset Password?',
                text: "Password user ini akan direset menjadi '" + type + "'.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Reset!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'index.php?action=proses_user&aksi=reset_password&id=' + id + '&type=' + type;
                }
            })
        }
    </script>
<?php include "views/footer.php"; ?>
</body>
</html>