<?php
// File: sarsip/arsip_aktif.php
session_start();
include 'config/koneksi.php';

// 1. CEK LOGIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$role    = $_SESSION['role'];
$id_user = $_SESSION['id_user'];

// 2. KONFIGURASI PAGINATION & FILTER
$batas   = isset($_GET['batas']) ? (int)$_GET['batas'] : 10;
if(!in_array($batas, [10, 20, 50])) $batas = 10;

$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$halaman_awal = ($halaman > 1) ? ($halaman * $batas) - $batas : 0;
$cari    = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : "";

// 3. QUERY WHERE (STATUS AKTIF)
$where = " WHERE d.status_retensi = 'aktif' "; 

// Kecualikan Arsip Personal agar tidak tercampur (Sesuai logic arsip umum)
$personal_cats = "'Arsip Lainnya', 'SK Kepegawaian', 'SKP', 'Sertifikat', 'Ijazah', 'KGB', 'Dokumen Pribadi Lainnya'";
$where .= " AND d.kategori NOT IN ($personal_cats) ";

// Filter Hak Akses
if($role != 'admin'){
    $where .= " AND (d.visibility = 'public' OR d.id_user = '$id_user') ";
}

// Filter Pencarian
if(!empty($cari)){
    $where .= " AND (d.judul LIKE '%$cari%' OR d.nomor_surat LIKE '%$cari%' OR d.kategori LIKE '%$cari%') ";
}

// 4. HITUNG TOTAL DATA
$q_total = mysqli_query($koneksi, "SELECT count(*) as total FROM documents d $where");
$row_total = mysqli_fetch_assoc($q_total);
$jumlah_data = $row_total['total'];
$total_halaman = ceil($jumlah_data / $batas);

// 5. AMBIL DATA
$query = "SELECT d.*, u.nama_lengkap 
          FROM documents d 
          LEFT JOIN users u ON d.id_user = u.id_user 
          $where 
          ORDER BY d.created_at DESC 
          LIMIT $halaman_awal, $batas";
$result = mysqli_query($koneksi, $query);
$nomor = $halaman_awal + 1;

// Helper Hitung Sisa Waktu
function hitungSisa($tgl_retensi){
    if(empty($tgl_retensi)) return "<span class='badge bg-dark'>Permanen</span>";
    
    $exp = new DateTime($tgl_retensi);
    $now = new DateTime();
    
    if($exp < $now) return "<span class='badge bg-danger'>Expired</span>";
    
    $diff = $now->diff($exp);
    $days = $diff->days;
    
    if($days > 365){
        return "<span class='badge bg-success'>".floor($days/365)." Tahun</span>";
    } elseif($days > 30){
        return "<span class='badge bg-info text-dark'>".floor($days/30)." Bulan</span>";
    } else {
        return "<span class='badge bg-warning text-dark'>$days Hari</span>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Arsip Aktif - SARSIP</title>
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
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }

        /* Modern Card */
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden; }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #10b981, #059669)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.15) 0%, transparent 20%); }

        /* Table */
        .table-modern { border-collapse: separate; border-spacing: 0; width: 100%; }
        .table-modern thead th {
            background-color: #f0fdf4; color: #166534;
            font-weight: 700; text-transform: uppercase; font-size: 0.75rem;
            letter-spacing: 0.5px; padding: 1rem; vertical-align: middle;
            border-bottom: 2px solid #bbf7d0; text-align: center; white-space: normal !important;
        }
        .table-modern tbody td {
            vertical-align: middle; padding: 1rem; font-size: 0.9rem;
            border-bottom: 1px solid #f1f5f9; white-space: normal !important; word-wrap: break-word; color: #334155;
        }
        .table-modern tbody tr:hover { background-color: #f0fdf4; transition: 0.2s; }

        /* Badge */
        .badge-subtle { padding: 0.5em 0.8em; border-radius: 6px; font-weight: 600; font-size: 0.75rem; border: 1px solid transparent; }
        .bg-gray-subtle { background-color: #f1f5f9; color: #475569; border-color: #cbd5e1; }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        
        <div class="card card-modern">
            
            <div class="header-gradient">
                <div class="header-pattern"></div>
                <div class="d-flex justify-content-between align-items-center position-relative">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="bi bi-archive-fill me-2"></i>Arsip Aktif</h4>
                        <p class="mb-0 opacity-75">Monitoring dokumen yang masih dalam masa retensi (berlaku).</p>
                    </div>
                </div>
            </div>

            <div class="p-4 border-bottom bg-white">
                <div class="row g-3 align-items-center">
                    <div class="col-md-6 d-flex align-items-center gap-2">
                        <span class="small fw-bold text-muted">Tampil:</span>
                        <form action="" method="GET">
<input type="hidden" name="page" value="arsip_aktif">
                            <input type="hidden" name="cari" value="<?php echo htmlspecialchars($cari); ?>">
                            <select name="batas" class="form-select form-select-sm border-success text-success fw-bold" onchange="this.form.submit()" style="width: 70px;">
                                <option value="10" <?php echo ($batas==10)?'selected':''; ?>>10</option>
                                <option value="20" <?php echo ($batas==20)?'selected':''; ?>>20</option>
                                <option value="50" <?php echo ($batas==50)?'selected':''; ?>>50</option>
                            </select>
                        </form>
                        <div class="vr h-100 mx-2 text-muted"></div>
                        <span class="small text-muted">Total: <b><?php echo $jumlah_data; ?></b> Arsip</span>
                    </div>

                    <div class="col-md-6">
                       <form action="" method="GET">
<input type="hidden" name="page" value="arsip_aktif">
                            <input type="hidden" name="batas" value="<?php echo $batas; ?>">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" name="cari" class="form-control border-start-0 bg-light" placeholder="Cari Judul, Nomor, Kategori..." value="<?php echo htmlspecialchars($cari); ?>">
                                <button class="btn btn-success px-4 fw-bold" type="submit">Cari</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="50" class="text-center">No</th>
                            <th>Dokumen</th>
                            <th class="text-center">Kategori</th>
                            <th class="text-center">Masa Retensi</th>
                            <th class="text-center">Sisa Waktu</th>
                            <th width="120" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(mysqli_num_rows($result) > 0){
                            while($row = mysqli_fetch_assoc($result)){
                                $path_asli = "uploads/doc_asli/" . $row['file_path'];
                                $path_signed = "uploads/doc_signed/SIGNED_" . $row['file_path'];
                                $file_url = (!empty($row['signed_file_hash']) && file_exists($path_signed)) ? $path_signed : $path_asli;
                                
                                $tgl_retensi_str = !empty($row['tgl_retensi']) ? date('d M Y', strtotime($row['tgl_retensi'])) : "Selamanya";
                        ?>
                        <tr>
                            <td class="text-center fw-bold text-muted"><?php echo $nomor++; ?></td>
                            
                            <td>
                                <div class="fw-bold text-dark text-break" style="max-width: 300px;">
                                    <?php echo htmlspecialchars($row['judul']); ?>
                                </div>
                                <div class="small text-muted font-monospace mt-1">
                                    <?php echo htmlspecialchars($row['nomor_surat']); ?>
                                </div>
                            </td>
                            
                            <td class="text-center">
                                <span class="badge badge-subtle bg-gray-subtle border border-secondary border-opacity-25">
                                    <?php echo $row['kategori']; ?>
                                </span>
                            </td>
                            
                            <td class="text-center small text-secondary">
                                s.d. <?php echo $tgl_retensi_str; ?>
                            </td>
                            
                            <td class="text-center">
                                <?php echo hitungSisa($row['tgl_retensi']); ?>
                            </td>

                            <td class="text-center">
                                <div class="btn-group btn-group-sm shadow-sm rounded">
                                    
                                    <button type="button" class="btn btn-light border btn-preview" 
                                            data-url="<?php echo $file_url; ?>" 
                                            data-title="<?php echo htmlspecialchars($row['judul']); ?>" 
                                            title="Lihat">
                                        <i class="bi bi-eye text-primary"></i>
                                    </button>
                                    
                                    <a href="<?php echo $file_url; ?>" download class="btn btn-light border" title="Download">
                                        <i class="bi bi-download text-dark"></i>
                                    </a>

                                    <?php if($role == 'admin' || $row['id_user'] == $id_user){ ?>
                                        <a href="index.php?page=edit_dokumen&id=<?php echo $row['id_doc']; ?>" class="btn btn-light border" title="Edit / Update Retensi">
                                            <i class="bi bi-pencil-square text-warning"></i>
                                        </a>
                                    <?php } ?>

                                </div>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-5 text-muted fst-italic'>Tidak ada arsip aktif ditemukan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white py-3 border-top-0 d-flex justify-content-between align-items-center">
                <small class="text-muted">Halaman <?php echo $halaman; ?> dari <?php echo $total_halaman; ?></small>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?php if($halaman <= 1) echo 'disabled'; ?>">
                            <a class="page-link" href="?page=arsip_aktif&halaman=<?php echo $halaman-1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>">Prev</a>
                        </li>
                        <?php for($x=1; $x<=$total_halaman; $x++){ ?>
                            <li class="page-item <?php if($halaman == $x) echo 'active'; ?>">
                                <a class="page-link border-success text-success <?php if($halaman == $x) echo 'bg-success text-white'; ?>" href="?page=arsip_aktif&halaman=<?php echo $x; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>"><?php echo $x; ?></a>
                            </li>
                        <?php } ?>
                        <li class="page-item <?php if($halaman >= $total_halaman) echo 'disabled'; ?>">
                            <a class="page-link" href="?page=arsip_aktif&halaman=<?php echo $halaman+1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content h-100 rounded-4 overflow-hidden border-0">
            <div class="modal-header py-2 bg-dark text-white">
                <h6 class="modal-title" id="previewTitle"><i class="bi bi-file-earmark-pdf me-2"></i>Preview Arsip</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="height: 85vh; background-color: #333;">
                <iframe id="pdfFrame" src="" width="100%" height="100%" style="border:none;"></iframe>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
        const pdfFrame = document.getElementById('pdfFrame');
        const previewTitle = document.getElementById('previewTitle');

        document.body.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-preview');
            if (btn) {
                const url = btn.getAttribute('data-url');
                const title = btn.getAttribute('data-title');
                pdfFrame.src = url + "#toolbar=0";
                previewTitle.innerText = "Preview: " + title;
                previewModal.show();
            }
        });
        
        document.getElementById('previewModal').addEventListener('hidden.bs.modal', function () {
            pdfFrame.src = "";
        });
    });
</script>
<?php include "views/footer.php"; ?>
</body>
</html>