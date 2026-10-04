<?php
// File: sarsip/arsip_inaktif.php
session_start();
include 'config/koneksi.php';

// 1. CEK LOGIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$role    = $_SESSION['role'];
$id_user = $_SESSION['id_user'];

// 2. KONFIGURASI
$batas   = isset($_GET['batas']) ? (int)$_GET['batas'] : 10;
if(!in_array($batas, [10, 20, 50])) $batas = 10;

$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$halaman_awal = ($halaman > 1) ? ($halaman * $batas) - $batas : 0;
$cari    = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : "";

// 3. QUERY WHERE (STATUS INAKTIF)
$where = " WHERE d.status_retensi = 'inaktif' "; 

if($role != 'admin'){
    $where .= " AND (d.visibility = 'public' OR d.id_user = '$id_user') ";
}

if(!empty($cari)){
    $where .= " AND (d.judul LIKE '%$cari%' OR d.nomor_surat LIKE '%$cari%' OR d.kategori LIKE '%$cari%') ";
}

// 4. HITUNG TOTAL
$q_total = mysqli_query($koneksi, "SELECT count(*) as total FROM documents d $where");
$row_total = mysqli_fetch_assoc($q_total);
$jumlah_data = $row_total['total'];
$total_halaman = ceil($jumlah_data / $batas);

// 5. AMBIL DATA
$query = "SELECT d.*, u.nama_lengkap 
          FROM documents d 
          LEFT JOIN users u ON d.id_user = u.id_user 
          $where 
          ORDER BY d.tgl_retensi DESC 
          LIMIT $halaman_awal, $batas";
$result = mysqli_query($koneksi, $query);
$nomor = $halaman_awal + 1;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Arsip Inaktif - SARSIP</title>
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

        /* Card Theme Danger */
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden; }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #ef4444, #b91c1c)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.15) 0%, transparent 20%); }

        /* Table */
        .table-modern { border-collapse: separate; border-spacing: 0; width: 100%; }
        .table-modern thead th {
            background-color: #fef2f2; color: #991b1b;
            font-weight: 700; text-transform: uppercase; font-size: 0.75rem;
            letter-spacing: 0.5px; padding: 1rem; vertical-align: middle;
            border-bottom: 2px solid #fca5a5; text-align: center; white-space: normal !important;
        }
        .table-modern tbody td {
            vertical-align: middle; padding: 1rem; font-size: 0.9rem;
            border-bottom: 1px solid #f1f5f9; white-space: normal !important; word-wrap: break-word; color: #334155;
        }
        .table-modern tbody tr:hover { background-color: #fef2f2; transition: 0.2s; }
        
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
                        <h4 class="fw-bold mb-1"><i class="bi bi-trash3-fill me-2"></i>Arsip Inaktif</h4>
                        <p class="mb-0 opacity-75">Dokumen expired yang perlu dimusnahkan atau dinilai kembali.</p>
                    </div>
                </div>
            </div>

            <div class="p-4 border-bottom bg-white">
                <div class="row g-3 align-items-center">
                    <div class="col-md-5">
                        <div class="d-flex gap-2">
                            <?php if($role == 'admin'){ ?>
                            <button type="button" class="btn btn-outline-danger fw-bold" onclick="confirmBulkDelete()">
                                <i class="bi bi-fire me-2"></i>Musnahkan Terpilih
                            </button>
                            <?php } ?>
                            
                            <button type="submit" form="formBulk" name="aksi" value="download_zip" class="btn btn-outline-secondary fw-bold">
                                <i class="bi bi-file-zip me-2"></i>Download ZIP
                            </button>
                        </div>
                    </div>

                    <div class="col-md-7">
                       <form action="" method="GET">
<input type="hidden" name="page" value="arsip_inaktif">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" name="cari" class="form-control border-start-0 bg-light" placeholder="Cari Arsip Inaktif..." value="<?php echo htmlspecialchars($cari); ?>">
                                <button class="btn btn-danger px-4 fw-bold" type="submit">Cari</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <form action="index.php?action=proses_dokumen" method="POST" id="formBulk">
                <input type="hidden" name="aksi" value="hapus_banyak" id="btnRealHapus">
                
                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="40"><input class="form-check-input" type="checkbox" id="checkAll"></th>
                                <th width="50" class="text-center">No</th>
                                <th>Dokumen</th>
                                <th class="text-center">Kategori</th>
                                <th class="text-center">Tgl Expired</th>
                                <th width="140" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if(mysqli_num_rows($result) > 0){
                                while($row = mysqli_fetch_assoc($result)){
                                    $path_asli = "uploads/doc_asli/" . $row['file_path'];
                                    $path_signed = "uploads/doc_signed/SIGNED_" . $row['file_path'];
                                    $file_url = (!empty($row['signed_file_hash']) && file_exists($path_signed)) ? $path_signed : $path_asli;
                            ?>
                            <tr>
                                <td class="text-center"><input class="form-check-input check-item" type="checkbox" name="pilih[]" value="<?php echo $row['id_doc']; ?>"></td>
                                <td class="text-center fw-bold text-muted"><?php echo $nomor++; ?></td>
                                
                                <td>
                                    <div class="fw-bold text-dark text-break text-decoration-line-through text-muted" style="max-width: 300px;">
                                        <?php echo htmlspecialchars($row['judul']); ?>
                                    </div>
                                    <div class="small text-danger mt-1">Status: Kadaluarsa</div>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge badge-subtle bg-gray-subtle"><?php echo $row['kategori']; ?></span>
                                </td>
                                
                                <td class="text-center fw-bold text-danger">
                                    <?php echo date('d M Y', strtotime($row['tgl_retensi'])); ?>
                                </td>

                                <td class="text-center">
                                    <div class="btn-group btn-group-sm shadow-sm rounded">
                                        <button type="button" class="btn btn-light border btn-preview" data-url="<?php echo $file_url; ?>" data-title="<?php echo htmlspecialchars($row['judul']); ?>" title="Lihat"><i class="bi bi-eye text-primary"></i></button>
                                        
                                        <?php if($role == 'admin' || $row['id_user'] == $id_user){ ?>
                                            <a href="index.php?page=edit_dokumen&id=<?php echo $row['id_doc']; ?>" class="btn btn-light border" title="Perpanjang/Restore"><i class="bi bi-arrow-counterclockwise text-success"></i></a>
                                            <button type="button" onclick="hapusSatu(<?php echo $row['id_doc']; ?>)" class="btn btn-light border" title="Musnahkan"><i class="bi bi-fire text-danger"></i></button>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='6' class='text-center py-5 text-muted fst-italic'>Tidak ada arsip inaktif.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white py-3 border-top-0 d-flex justify-content-between align-items-center">
                    <small class="text-muted">Total <b><?php echo $jumlah_data; ?></b> dokumen inaktif.</small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?php if($halaman <= 1) echo 'disabled'; ?>">
                                <a class="page-link" href="?page=arsip_inaktif&halaman=<?php echo $halaman-1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>">Prev</a>
                            </li>
                            <?php for($x=1; $x<=$total_halaman; $x++){ ?>
                                <li class="page-item <?php if($halaman == $x) echo 'active'; ?>">
                                    <a class="page-link border-danger text-danger <?php if($halaman == $x) echo 'bg-danger text-white'; ?>" href="?page=arsip_inaktif&halaman=<?php echo $x; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>"><?php echo $x; ?></a>
                                </li>
                            <?php } ?>
                            <li class="page-item <?php if($halaman >= $total_halaman) echo 'disabled'; ?>">
                                <a class="page-link" href="?page=arsip_inaktif&halaman=<?php echo $halaman+1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </form>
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
        
        document.getElementById('previewModal').addEventListener('hidden.bs.modal', function () { pdfFrame.src = ""; });

        const checkAll = document.getElementById('checkAll');
        if(checkAll){
            checkAll.addEventListener('change', function() { 
                document.querySelectorAll('.check-item').forEach(c => c.checked = this.checked); 
            });
        }
    });

    function confirmBulkDelete(){ 
        if(document.querySelectorAll('.check-item:checked').length === 0){ Swal.fire('Info', 'Pilih dokumen dulu.', 'info'); return; }
        Swal.fire({ title: 'Musnahkan?', text: "Data dihapus PERMANEN!", icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Musnahkan!', confirmButtonColor: '#d33' })
        .then((r)=>{ if(r.isConfirmed) document.getElementById('formBulk').submit(); }); 
    }
    
    function hapusSatu(id){ 
        Swal.fire({ title: 'Musnahkan?', text: "Arsip ini akan dihapus permanen.", icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Hapus!', confirmButtonColor: '#d33' })
        .then((r)=>{ if(r.isConfirmed) window.location.href = 'index.php?action=proses_dokumen&aksi=hapus&id=' + id; }); 
    }
    
    const urlParams = new URLSearchParams(window.location.search);
    const pesan = urlParams.get('pesan');
    if (pesan) { Swal.fire({ title: 'Berhasil', text: 'Data telah diproses.', icon: 'success', timer: 2000, showConfirmButton: false }); window.history.replaceState(null, null, window.location.pathname); }
</script>
<?php include "views/footer.php"; ?>
</body>
</html>