<?php
// File: sarsip/riwayat_cuti.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if($_SESSION['role'] != 'kepegawaian'){ 
    echo "<script>alert('Akses Ditolak! Hanya untuk bagian Kepegawaian.'); window.location='index.php?page=dashboard';</script>"; exit; 
}

$role    = $_SESSION['role'];
$id_user = $_SESSION['id_user'];
$today   = date('Y-m-d');

// Kepegawaian dapat melihat semua riwayat
$where = "WHERE 1=1";

// Filter Pencarian
$keyword = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : "";
if(!empty($keyword)){
    $where .= " AND (j.nama_jenis LIKE '%$keyword%' OR p.nama_lengkap LIKE '%$keyword%' OR c.alasan LIKE '%$keyword%')";
}

$query_cuti = "SELECT c.*, j.nama_jenis, p.nama_lengkap, p.nip 
               FROM cuti_permohonan c 
               JOIN cuti_jenis j ON c.id_jenis = j.id_jenis 
               JOIN pegawai p ON c.id_pegawai = p.id_pegawai
               $where
               ORDER BY c.tgl_pengajuan DESC";

$q = mysqli_query($koneksi, $query_cuti);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Cuti</title>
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
            border: 1px solid var(--border-color); border-radius: 16px; background: var(--bg-card);
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); color: var(--text-main);
        }
        .header-gradient {
            background: var(--role-gradient, linear-gradient(135deg, #0d9488, #059669));
            color: #fff; padding: 2rem; border-radius: 16px 16px 0 0;
        }
        .table > :not(caption) > * > * { padding: 1rem 1.5rem; vertical-align: middle; }
        .table-hover tbody tr:hover { background-color: #f8f9fa; }
    </style>
</head>
<body>
<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?>

    <div class="container-fluid px-4 py-4">
        <div class="card card-modern mb-4">
            <div class="header-gradient d-flex justify-content-between align-items-center">
                <div style="z-index: 1;">
                    <h3 class="fw-bold mb-1">Riwayat & Daftar Cuti</h3>
                    <p class="mb-0 opacity-75">Monitor permohonan cuti seluruh pegawai.</p>
                </div>
                <div style="z-index: 1;">
                    <a href="index.php?page=input_cuti" class="btn btn-light shadow-sm rounded-pill px-4 fw-bold" style="color: var(--role-primary);">
                        <i class="bi bi-plus-lg me-2"></i> Input Cuti Baru
                    </a>
                </div>
            </div>

            <div class="card-body p-4 border-bottom">

                <form action="index.php" method="GET" class="row g-2 align-items-center w-50">
                    <input type="hidden" name="page" value="riwayat_cuti">
                    <div class="col-8">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 rounded-start-pill ps-3"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" name="cari" class="form-control border-start-0 bg-light rounded-end-pill" placeholder="Cari nama pegawai, jenis, alasan..." value="<?php echo htmlspecialchars($keyword); ?>">
                        </div>
                    </div>
                    <div class="col-2">
                        <button type="submit" class="btn btn-primary rounded-pill w-100 fw-bold">Cari</button>
                    </div>
                    <?php if(!empty($keyword)) { ?>
                    <div class="col-2">
                        <a href="index.php?page=riwayat_cuti" class="btn btn-outline-secondary rounded-pill w-100 fw-bold">Reset</a>
                    </div>
                    <?php } ?>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-borderless align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase" style="letter-spacing: 0.5px;">
                        <tr>
                            <th class="py-3 px-4 rounded-start">Pegawai</th>
                            <th class="py-3">Jenis Cuti</th>
                            <th class="py-3">Tanggal / Durasi</th>
                            <th class="py-3">Status</th>
                            <th class="py-3">Dokumen</th>
                            <th class="py-3 text-end rounded-end px-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="border-top">
                        <?php 
                        if(mysqli_num_rows($q) > 0){
                            while($row = mysqli_fetch_assoc($q)){
                                
                                $tgl_mulai   = date('d M Y', strtotime($row['tgl_mulai']));
                                $tgl_selesai = date('d M Y', strtotime($row['tgl_selesai']));
                                $nip_display = !empty($row['nip']) ? $row['nip'] : '-';

                                if($row['status'] == 'pending') {
                                    $status_badge = '<span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill border px-3"><i class="bi bi-file-earmark-text me-1"></i>Draft / Pending</span>';
                                } else {
                                    if($row['tgl_selesai'] < $today){
                                        $status_badge = '<span class="badge bg-dark bg-opacity-10 text-dark rounded-pill border px-3"><i class="bi bi-check-all me-1"></i>Selesai</span>';
                                    } elseif($row['tgl_mulai'] <= $today && $row['tgl_selesai'] >= $today){
                                        $status_badge = '<span class="badge bg-success bg-opacity-10 text-success rounded-pill border border-success px-3"><span class="spinner-grow spinner-grow-sm me-1" style="width:0.5rem;height:0.5rem;"></span>Berjalan</span>';
                                    } else {
                                        $status_badge = '<span class="badge bg-primary bg-opacity-10 text-primary rounded-pill border px-3"><i class="bi bi-calendar-check me-1"></i>Disetujui</span>';
                                    }
                                }

                                if(!empty($row['file_bukti'])){
                                    $btn_file = '<a href="uploads/cuti/'.$row['file_bukti'].'" target="_blank" class="btn btn-sm btn-light text-primary border rounded-pill px-3"><i class="bi bi-file-earmark-pdf-fill me-1"></i>Lihat PDF</a>';
                                } else {
                                    $btn_file = '<span class="text-muted small fs-italic">Belum diupload</span>';
                                }
                        ?>
                        <tr>
                            <td class="px-4">
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                <div class="small text-muted">NIP. <?php echo $nip_display; ?></div>
                            </td>
                            <td>
                                <div class="fw-medium text-dark"><?php echo $row['nama_jenis']; ?></div>
                                <div class="small text-muted text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($row['alasan']); ?>"><?php echo htmlspecialchars($row['alasan']); ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-primary mb-1">
                                    <i class="bi bi-calendar3 small me-1"></i> <?php echo $row['total_hari']; ?> Hari Kerja
                                </div>
                                <div class="small text-dark fw-medium"><?php echo $tgl_mulai; ?></div>
                                <div class="small text-muted">s.d <?php echo $tgl_selesai; ?></div>
                            </td>
                            <td><?php echo $status_badge; ?></td>
                            <td><?php echo $btn_file; ?></td>
                            <td class="text-end px-4">
                                <?php if($row['status'] == 'pending') { ?>
                                    <a href="index.php?page=edit_cuti&id=<?php echo $row['id_cuti']; ?>" class="btn btn-sm btn-outline-warning rounded-circle" title="Edit Data">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-success rounded-circle" title="Upload Persetujuan" data-bs-toggle="modal" data-bs-target="#uploadModal<?php echo $row['id_cuti']; ?>">
                                        <i class="bi bi-upload"></i>
                                    </button>
                                <?php } ?>
                                
                                <button type="button" onclick="previewCetak(<?php echo $row['id_cuti']; ?>)" class="btn btn-sm btn-outline-primary rounded-circle" title="Cetak Formulir">
                                    <i class="bi bi-printer-fill"></i>
                                </button>
                                <?php if($row['status'] == 'pending' || $row['tgl_selesai'] >= $today) { ?>
                                    <button onclick="hapusCuti(<?php echo $row['id_cuti']; ?>)" class="btn btn-sm btn-outline-danger rounded-circle" title="Batalkan">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                <?php } else { ?>
                                    <span class="text-muted small"><i class="bi bi-lock-fill"></i></span>
                                <?php } ?>

                                <!-- Modal Upload -->
                                <div class="modal fade" id="uploadModal<?php echo $row['id_cuti']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content text-start">
                                            <form action="index.php?action=proses_cuti" method="POST" enctype="multipart/form-data">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Upload Dokumen Persetujuan</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="small text-muted mb-4">Pastikan formulir telah ditandatangani oleh atasan langsung dan pejabat berwenang sebelum diupload. Mengupload dokumen ini akan <b>memotong kuota cuti</b> pegawai.</p>
                                                    <input type="hidden" name="aksi" value="upload_persetujuan">
                                                    <input type="hidden" name="id_cuti" value="<?php echo $row['id_cuti']; ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Pilih File PDF</label>
                                                        <input type="file" name="file_bukti" class="form-control" accept=".pdf" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                    <button type="submit" class="btn btn-primary">Upload & Potong Kuota</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            </td>
                        </tr>
                        <?php } } else { ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <h6 class="fw-bold">Belum ada data cuti ditemukan.</h6>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
</div>

    <!-- Form Tersembunyi untuk Hapus -->
    <form id="formHapusCuti" action="index.php?action=proses_cuti" method="POST" style="display: none;">
        <input type="hidden" name="aksi" value="hapus">
        <input type="hidden" name="id_cuti" id="hapus_id_cuti" value="">
    </form>

    <!-- Modal Print Preview -->
    <div class="modal fade" id="modalPreviewCetak" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-file-earmark-pdf me-2"></i>Print Preview Formulir Cuti</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="height: 75vh;">
                    <iframe id="iframePreview" src="" style="width: 100%; height: 100%; border: none;"></iframe>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="triggerPrint()"><i class="bi bi-printer me-2"></i>Print</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewCetak(id) {
            var url = 'index.php?page=cetak_cuti&id=' + id + '&preview=1';
            document.getElementById('iframePreview').src = url;
            var myModal = new bootstrap.Modal(document.getElementById('modalPreviewCetak'));
            myModal.show();
        }

        function triggerPrint() {
            var iframe = document.getElementById('iframePreview');
            iframe.contentWindow.print();
        }

        function hapusCuti(id) {
            Swal.fire({
                title: 'Batalkan Cuti?',
                text: "Cuti akan dihapus. Jika berstatus disetujui, kuota akan dikembalikan.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Batalkan!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('hapus_id_cuti').value = id;
                    document.getElementById('formHapusCuti').submit();
                }
            })
        }
    </script>


<?php include "views/footer.php"; ?>
</body>
</html>
