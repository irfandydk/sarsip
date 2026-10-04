<?php
// File: sarsip/data_pegawai.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if(!in_array($_SESSION['role'], ['admin', 'kepegawaian'])){ 
    echo "<script>alert('Akses Ditolak! Hanya untuk bagian Kepegawaian atau Admin.'); window.location='index.php?page=dashboard';</script>"; exit; 
}

$cari = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';

// QUERY DATA
$where = " WHERE 1=1 ";
if(!empty($cari)){
    $where .= " AND (nama_lengkap LIKE '%$cari%' OR nip LIKE '%$cari%') ";
}

$query = "SELECT * FROM pegawai $where ORDER BY nama_lengkap ASC";
$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pegawai - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"]; ?>');
    </script>
    
    <style>
        :root { --bg-body: #f4f7fe; --bg-card: #fff; --text-main: #1e293b; --text-muted: #64748b; --border-color: #f1f5f9; }
        [data-bs-theme="dark"] { --bg-body: #0f172a; --bg-card: #1e293b; --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: rgba(255,255,255,0.08); }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-muted); transition: background-color 0.3s; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        
        .card-modern {
            border: 1px solid var(--border-color); border-radius: 16px;
            background: var(--bg-card); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden;
            color: var(--text-main); transition: background-color 0.3s;
        }
        .header-gradient {
            background: var(--role-gradient, linear-gradient(135deg, #0d9488, #059669));
            color: #fff; padding: 2rem; position: relative;
        }
        .table-custom th {
            background-color: #f8fafc; color: #64748b; font-weight: 600;
            text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0; padding: 1rem;
        }
        .table-custom td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .table-custom tbody tr:hover { background-color: #f8fafc; }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?>

    <div class="container-fluid px-0">
        <div class="card card-modern mb-4">
            <div class="header-gradient d-flex justify-content-between align-items-center">
                <div style="z-index: 1;">
                    <h3 class="fw-bold mb-1">Daftar Pegawai</h3>
                    <p class="mb-0 opacity-75">Kelola data seluruh pegawai untuk keperluan cuti.</p>
                </div>
                <div style="z-index: 1;" class="d-flex gap-2">
                    <a href="index.php?action=download_template_pegawai" class="btn btn-light fw-bold shadow-sm rounded-pill px-4 text-primary">
                        <i class="bi bi-file-earmark-arrow-down me-2"></i>Format Import
                    </a>
                    <button class="btn btn-warning fw-bold shadow-sm rounded-pill px-4 text-dark" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="bi bi-upload me-2"></i>Import CSV
                    </button>
                    <button class="btn btn-dark fw-bold shadow-sm rounded-pill px-4 text-white" data-bs-toggle="modal" data-bs-target="#modalPegawai">
                        <i class="bi bi-plus-lg me-2"></i>Tambah Pegawai
                    </button>
                </div>
            </div>

            <div class="card-body p-4 border-bottom">
                <form action="index.php" method="GET" class="row g-2 align-items-center w-50">
                    <input type="hidden" name="page" value="data_pegawai">
                    <div class="col-8">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" name="cari" class="form-control border-start-0 ps-0" placeholder="Cari nama atau NIP..." value="<?php echo htmlspecialchars($cari); ?>">
                        </div>
                    </div>
                    <div class="col-4">
                        <button type="submit" class="btn btn-primary rounded-pill w-100 fw-bold">Cari</button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-custom w-100 mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Nama Lengkap</th>
                            <th>NIP</th>
                            <th>Jabatan</th>
                            <th>Unit Kerja</th>
                            <th>TMT CPNS</th>
                            <th>No HP</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if(mysqli_num_rows($result) > 0){
                            while($row = mysqli_fetch_assoc($result)){
                        ?>
                        <tr>
                            <td class="ps-4 text-muted"><?php echo $no++; ?></td>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['nip'] ? $row['nip'] : '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['jabatan'] ? $row['jabatan'] : '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['unit_kerja'] ? $row['unit_kerja'] : '-'); ?></td>
                            <td><?php echo !empty($row['tmt_cpns']) ? date('d-m-Y', strtotime($row['tmt_cpns'])) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($row['no_hp'] ? $row['no_hp'] : '-'); ?></td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-outline-warning rounded-circle" onclick="editPegawai(
                                    '<?php echo $row['id_pegawai']; ?>',
                                    '<?php echo addslashes($row['nama_lengkap']); ?>',
                                    '<?php echo addslashes($row['nip']); ?>',
                                    '<?php echo addslashes($row['jabatan']); ?>',
                                    '<?php echo addslashes($row['unit_kerja']); ?>',
                                    '<?php echo $row['tmt_cpns']; ?>',
                                    '<?php echo addslashes($row['no_hp']); ?>'
                                )"><i class="bi bi-pencil-fill"></i></button>
                                <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="hapusPegawai(<?php echo $row['id_pegawai']; ?>)"><i class="bi bi-trash3-fill"></i></button>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-5 text-muted'>Data tidak ditemukan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-light border-0">
                <h6 class="modal-title fw-bold text-dark" id="modalTitle">Tambah Pegawai</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPegawai" action="index.php?action=proses_pegawai" method="POST">
                <input type="hidden" name="aksi" id="aksi" value="tambah">
                <input type="hidden" name="id_pegawai" id="id_pegawai" value="">
                
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">NIP</label>
                        <input type="text" name="nip" id="nip" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jabatan</label>
                        <input type="text" name="jabatan" id="jabatan" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Unit Kerja</label>
                        <input type="text" name="unit_kerja" id="unit_kerja" class="form-control">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">TMT CPNS</label>
                            <input type="date" name="tmt_cpns" id="tmt_cpns" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">No HP</label>
                            <input type="text" name="no_hp" id="no_hp" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import CSV -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-light border-0">
                <h6 class="modal-title fw-bold text-dark">Import Data Pegawai</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="index.php?action=proses_pegawai" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="import">
                <div class="modal-body p-4 text-center">
                    <i class="bi bi-filetype-csv text-success mb-3 d-block" style="font-size: 3rem;"></i>
                    <p class="small text-muted mb-4">Pastikan file Anda berformat CSV dan sesuai dengan template import.</p>
                    <input type="file" name="file_csv" class="form-control" accept=".csv" required>
                </div>
                <div class="modal-footer border-0 bg-light justify-content-center">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold"><i class="bi bi-upload me-2"></i>Proses Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form id="formHapus" action="index.php?action=proses_pegawai" method="POST" style="display:none;">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_pegawai" id="hapus_id" value="">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editPegawai(id, nama, nip, jabatan, unit, tmt, nohp) {
        document.getElementById('modalTitle').innerText = 'Edit Pegawai';
        document.getElementById('aksi').value = 'update';
        document.getElementById('id_pegawai').value = id;
        document.getElementById('nama_lengkap').value = nama;
        document.getElementById('nip').value = nip;
        document.getElementById('jabatan').value = jabatan;
        document.getElementById('unit_kerja').value = unit;
        document.getElementById('tmt_cpns').value = (tmt && tmt !== '0000-00-00') ? tmt : '';
        document.getElementById('no_hp').value = nohp;
        
        var modal = new bootstrap.Modal(document.getElementById('modalPegawai'));
        modal.show();
    }

    function hapusPegawai(id) {
        Swal.fire({
            title: 'Hapus Pegawai?',
            text: "Data cuti yang terkait pegawai ini mungkin tidak akan muncul dengan benar.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('hapus_id').value = id;
                document.getElementById('formHapus').submit();
            }
        })
    }

    document.getElementById('modalPegawai').addEventListener('hidden.bs.modal', function () {
        document.getElementById('formPegawai').reset();
        document.getElementById('modalTitle').innerText = 'Tambah Pegawai';
        document.getElementById('aksi').value = 'tambah';
        document.getElementById('id_pegawai').value = '';
    });
</script>


<?php include "views/footer.php"; ?>
</body>
</html>
