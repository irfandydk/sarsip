<?php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login"); exit;
}
if($_SESSION['role'] != 'admin'){
    die("Akses Ditolak!");
}

// Proses CRUD
if(isset($_POST['aksi'])){
    $aksi = $_POST['aksi'];
    if($aksi == 'tambah'){
        $kode = mysqli_real_escape_string($koneksi, $_POST['kode']);
        $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
        mysqli_query($koneksi, "INSERT INTO master_jenis_naskah (kode_jenis, nama_jenis) VALUES ('$kode', '$nama')");
        header("location:index.php?page=master_kategori&pesan=sukses_tambah"); exit;
    }
    if($aksi == 'edit'){
        $id = (int)$_POST['id_jenis'];
        $kode = mysqli_real_escape_string($koneksi, $_POST['kode']);
        $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
        mysqli_query($koneksi, "UPDATE master_jenis_naskah SET kode_jenis='$kode', nama_jenis='$nama' WHERE id_jenis='$id'");
        header("location:index.php?page=master_kategori&pesan=sukses_update"); exit;
    }
    if($aksi == 'tambah_klasifikasi'){
        $kode = mysqli_real_escape_string($koneksi, $_POST['kode']);
        $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
        $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
        mysqli_query($koneksi, "INSERT INTO klasifikasi_arsip (kode, nama, deskripsi) VALUES ('$kode', '$nama', '$deskripsi')");
        header("location:index.php?page=master_kategori&tab=klasifikasi&pesan=sukses_tambah"); exit;
    }
    if($aksi == 'edit_klasifikasi'){
        $id = (int)$_POST['id_klasifikasi'];
        $kode = mysqli_real_escape_string($koneksi, $_POST['kode']);
        $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
        $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
        mysqli_query($koneksi, "UPDATE klasifikasi_arsip SET kode='$kode', nama='$nama', deskripsi='$deskripsi' WHERE id_klasifikasi='$id'");
        header("location:index.php?page=master_kategori&tab=klasifikasi&pesan=sukses_update"); exit;
    }
}
if(isset($_GET['hapus'])){
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM master_jenis_naskah WHERE id_jenis='$id'");
    header("location:index.php?page=master_kategori&pesan=sukses_hapus"); exit;
}
if(isset($_GET['hapus_klasifikasi'])){
    $id = (int)$_GET['hapus_klasifikasi'];
    mysqli_query($koneksi, "DELETE FROM klasifikasi_arsip WHERE id_klasifikasi='$id'");
    header("location:index.php?page=master_kategori&tab=klasifikasi&pesan=sukses_hapus"); exit;
}

$q = mysqli_query($koneksi, "SELECT * FROM master_jenis_naskah ORDER BY id_jenis ASC");
$q_klasifikasi = mysqli_query($koneksi, "SELECT * FROM klasifikasi_arsip ORDER BY kode ASC");

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'kategori';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Kategori - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        <h4 class="fw-bold mb-4"><i class="bi bi-tags text-primary me-2"></i>Pengaturan Kategori & Klasifikasi</h4>
        
        <ul class="nav nav-tabs mb-4" id="kategoriTab" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link fw-bold <?php echo ($active_tab == 'kategori') ? 'active' : ''; ?>" href="index.php?page=master_kategori&tab=kategori">
                    Kategori Surat (Master Jenis Naskah)
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link fw-bold <?php echo ($active_tab == 'klasifikasi') ? 'active' : ''; ?>" href="index.php?page=master_kategori&tab=klasifikasi">
                    Klasifikasi Arsip
                </a>
            </li>
        </ul>

        <?php if($active_tab == 'kategori'){ ?>
        <!-- TAB KATEGORI SURAT -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold m-0">Daftar Kategori Surat</h5>
            <button class="btn btn-primary rounded-pill fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle me-2"></i>Tambah Kategori
            </button>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-5">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kode Jenis</th>
                                <th>Nama Kategori</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no=1; 
                            $locked = ['SK', 'Surat Perintah', 'Surat Pernyataan', 'Surat Keluar', 'Pengumuman'];
                            while($r = mysqli_fetch_assoc($q)){ 
                                $is_locked = in_array($r['nama_jenis'], $locked);
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td class="fw-bold font-monospace text-primary"><?php echo htmlspecialchars($r['kode_jenis']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($r['nama_jenis']); ?>
                                    <?php if($is_locked) echo "<span class='badge bg-secondary ms-2 small'>Default System</span>"; ?>
                                </td>
                                <td class="text-center">
                                    <?php if(!$is_locked){ ?>
                                    <button class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEdit<?php echo $r['id_jenis']; ?>"><i class="bi bi-pencil"></i> Edit</button>
                                    <a href="index.php?page=master_kategori&hapus=<?php echo $r['id_jenis']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-alert-hapus"><i class="bi bi-trash"></i> Hapus</a>
                                    <?php } else { ?>
                                    <span class="text-muted small fst-italic">Terkunci</span>
                                    <?php } ?>
                                </td>
                            </tr>

                            <!-- Modal Edit Kategori -->
                            <div class="modal fade" id="modalEdit<?php echo $r['id_jenis']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 rounded-4 shadow">
                                        <form method="POST" action="index.php?page=master_kategori">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fw-bold">Edit Kategori</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="aksi" value="edit">
                                                <input type="hidden" name="id_jenis" value="<?php echo $r['id_jenis']; ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Kode Jenis</label>
                                                    <input type="text" name="kode" class="form-control" value="<?php echo htmlspecialchars($r['kode_jenis']); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Nama Kategori</label>
                                                    <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($r['nama_jenis']); ?>" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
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
        
        <!-- Modal Tambah Kategori -->
        <div class="modal fade" id="modalTambah" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4 shadow">
                    <form method="POST" action="index.php?page=master_kategori">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title fw-bold">Tambah Kategori Baru</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <input type="hidden" name="aksi" value="tambah">
                            <div class="mb-3">
                                <label class="form-label">Kode Jenis (Misal: SK)</label>
                                <input type="text" name="kode" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Kategori (Misal: Surat Keputusan)</label>
                                <input type="text" name="nama" class="form-control" required>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4">Simpan Kategori</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php } ?>

        <?php if($active_tab == 'klasifikasi'){ ?>
        <!-- TAB KLASIFIKASI ARSIP -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold m-0">Daftar Klasifikasi Arsip</h5>
            <button class="btn btn-primary rounded-pill fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKlasifikasi">
                <i class="bi bi-plus-circle me-2"></i>Tambah Klasifikasi
            </button>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-5">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama Klasifikasi</th>
                                <th>Deskripsi</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no=1; 
                            while($rk = mysqli_fetch_assoc($q_klasifikasi)){ 
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td class="fw-bold font-monospace text-success"><?php echo htmlspecialchars($rk['kode']); ?></td>
                                <td><?php echo htmlspecialchars($rk['nama']); ?></td>
                                <td><?php echo htmlspecialchars($rk['deskripsi']); ?></td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEditKlasifikasi<?php echo $rk['id_klasifikasi']; ?>"><i class="bi bi-pencil"></i> Edit</button>
                                    <a href="index.php?page=master_kategori&hapus_klasifikasi=<?php echo $rk['id_klasifikasi']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-alert-hapus"><i class="bi bi-trash"></i> Hapus</a>
                                </td>
                            </tr>

                            <!-- Modal Edit Klasifikasi -->
                            <div class="modal fade" id="modalEditKlasifikasi<?php echo $rk['id_klasifikasi']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 rounded-4 shadow">
                                        <form method="POST" action="index.php?page=master_kategori">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fw-bold">Edit Klasifikasi</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="aksi" value="edit_klasifikasi">
                                                <input type="hidden" name="id_klasifikasi" value="<?php echo $rk['id_klasifikasi']; ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Kode (Misal: 00.0)</label>
                                                    <input type="text" name="kode" class="form-control" value="<?php echo htmlspecialchars($rk['kode']); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Nama Klasifikasi</label>
                                                    <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($rk['nama']); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Deskripsi</label>
                                                    <textarea name="deskripsi" class="form-control" rows="3"><?php echo htmlspecialchars($rk['deskripsi']); ?></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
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

        <!-- Modal Tambah Klasifikasi -->
        <div class="modal fade" id="modalTambahKlasifikasi" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4 shadow">
                    <form method="POST" action="index.php?page=master_kategori">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title fw-bold">Tambah Klasifikasi Baru</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <input type="hidden" name="aksi" value="tambah_klasifikasi">
                            <div class="mb-3">
                                <label class="form-label">Kode (Misal: 00.0)</label>
                                <input type="text" name="kode" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Klasifikasi</label>
                                <input type="text" name="nama" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4">Simpan Klasifikasi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
