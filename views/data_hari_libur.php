<?php
// File: sarsip/data_hari_libur.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if($_SESSION['role'] != 'kepegawaian'){ die("Akses Ditolak. Hanya untuk bagian Kepegawaian."); }

// PROSES INPUT
if(isset($_POST['tambah'])){
    $tgl = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $ket = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    mysqli_query($koneksi, "INSERT IGNORE INTO hari_libur (tanggal, keterangan) VALUES ('$tgl', '$ket')");
    echo "<script>window.location='index.php?page=data_hari_libur';</script>";
}
// PROSES HAPUS
if(isset($_GET['hapus'])){
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM hari_libur WHERE id='$id'");
    echo "<script>window.location='index.php?page=data_hari_libur';</script>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Hari Libur - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"]; ?>');
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; } 
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
<?php include 'views/sidebar_menu.php'; ?>
<div class="main-content">
    <?php include 'views/header_menu.php'; ?>
    <div class="container-fluid px-4">
        <h4 class="fw-bold mb-4"><i class="bi bi-calendar-event me-2 text-warning"></i>Kelola Hari Libur</h4>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white fw-bold">Tambah Tanggal Merah</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Keterangan</label>
                                <input type="text" name="keterangan" class="form-control" placeholder="Misal: Idul Fitri" required>
                            </div>
                            <button type="submit" name="tambah" class="btn btn-primary w-100">Simpan</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">Daftar Hari Libur (Tidak Memotong Cuti)</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $q = mysqli_query($koneksi, "SELECT * FROM hari_libur ORDER BY tanggal DESC");
                                while($row = mysqli_fetch_assoc($q)){ 
                                ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($row['tanggal'])); ?></td>
                                    <td><?php echo $row['keterangan']; ?></td>
                                    <td class="text-center">
                                        <a href="?page=data_hari_libur&hapus=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin hapus?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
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
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<?php include "views/footer.php"; ?>
</body>
</html>