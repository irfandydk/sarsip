<?php
// File: sarsip/views/data_pejabat.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login" || $_SESSION['role'] != 'admin'){
    header("location:index.php?page=login"); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pejabat Penandatangan - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"]; ?>');
    </script>
    <style>
        body { background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 20px; transition: 0.3s; }
        .card-modern { border: none; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; background: #fff; }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #4361ee, #3f37c9)); color: white; padding: 25px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
    </style>
</head>
<body>
    <?php include 'views/sidebar_menu.php'; ?>
    <div class="main-content">
        <?php include 'views/header_menu.php'; ?>
        
        <div class="container-fluid mt-4">
            <div class="card card-modern">
                <div class="header-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="fw-bold mb-1"><i class="bi bi-person-badge-fill me-2"></i>Pejabat Penandatangan</h4>
                            <p class="mb-0 opacity-75">Kelola daftar pejabat untuk penandatanganan dokumen</p>
                        </div>
                        <button class="btn btn-light text-primary fw-bold rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalTambah">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Pejabat
                        </button>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table id="tablePejabat" class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Nama Lengkap</th>
                                    <th>NIP</th>
                                    <th>Jabatan</th>
                                    <th>Status</th>
                                    <th class="text-center" width="15%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                $query = mysqli_query($koneksi, "SELECT * FROM pejabat ORDER BY id_pejabat DESC");
                                while($row = mysqli_fetch_assoc($query)){
                                ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($row['nip']) ?></td>
                                    <td><?= htmlspecialchars($row['jabatan']) ?></td>
                                    <td>
                                        <?php if($row['is_active'] == 'yes') { ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill">Aktif</span>
                                        <?php } else { ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill">Nonaktif</span>
                                        <?php } ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning text-white rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_pejabat'] ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger rounded-pill px-3" onclick="hapusPejabat(<?= $row['id_pejabat'] ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                
                                <!-- Modal Edit -->
                                <div class="modal fade" id="modalEdit<?= $row['id_pejabat'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content border-0 shadow">
                                            <form action="index.php?action=proses_pejabat" method="POST">
                                                <div class="modal-header border-bottom-0 bg-light">
                                                    <h5 class="modal-title fw-bold">Edit Pejabat</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <input type="hidden" name="aksi" value="edit">
                                                    <input type="hidden" name="id_pejabat" value="<?= $row['id_pejabat'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nama Lengkap</label>
                                                        <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($row['nama_lengkap']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">NIP</label>
                                                        <input type="text" name="nip" class="form-control" value="<?= htmlspecialchars($row['nip']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Jabatan</label>
                                                        <input type="text" name="jabatan" class="form-control" value="<?= htmlspecialchars($row['jabatan']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Status Aktif</label>
                                                        <select name="is_active" class="form-select">
                                                            <option value="yes" <?= $row['is_active']=='yes'?'selected':'' ?>>Aktif</option>
                                                            <option value="no" <?= $row['is_active']=='no'?'selected':'' ?>>Nonaktif</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top-0 bg-light">
                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-warning text-white rounded-pill px-4 fw-bold">Simpan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Tambah -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <form action="index.php?action=proses_pejabat" method="POST">
                    <div class="modal-header border-bottom-0 bg-light">
                        <h5 class="modal-title fw-bold">Tambah Pejabat Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" name="aksi" value="tambah">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">NIP</label>
                            <input type="text" name="nip" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Jabatan</label>
                            <input type="text" name="jabatan" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 bg-light">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#tablePejabat').DataTable();
            
            const urlParams = new URLSearchParams(window.location.search);
            const msg = urlParams.get('msg');
            if(msg === 'add_ok') Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Pejabat berhasil ditambahkan', showConfirmButton: false, timer: 1500 });
            else if(msg === 'edit_ok') Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Data pejabat berhasil diperbarui', showConfirmButton: false, timer: 1500 });
            else if(msg === 'del_ok') Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Pejabat berhasil dihapus', showConfirmButton: false, timer: 1500 });
            else if(msg === 'err') Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan sistem' });
            window.history.replaceState(null, null, window.location.pathname + '?page=data_pejabat');
        });
        
        function hapusPejabat(id) {
            Swal.fire({
                title: 'Hapus Pejabat?',
                text: "Data ini tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "index.php?action=proses_pejabat&aksi=hapus&id=" + id;
                }
            })
        }
    </script>
<?php include "views/footer.php"; ?>
</body>
</html>
