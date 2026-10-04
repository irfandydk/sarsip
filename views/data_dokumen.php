<?php
// File: sarsip/data_dokumen.php
session_start();
include 'config/koneksi.php';

// 1. CEK LOGIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$role    = $_SESSION['role'];
$id_user = $_SESSION['id_user'];

// 2. AMBIL PARAMETER (FILTER & PAGINATION)
$batas   = isset($_GET['batas']) ? (int)$_GET['batas'] : 10;
if(!in_array($batas, [10, 20, 50])) $batas = 10;

$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$halaman_awal = ($halaman > 1) ? ($halaman * $batas) - $batas : 0;

$cari     = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : "";
$kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : "";

// --- LOGIKA SORTING (BARU) ---
// Default sort: created_at DESC (Terbaru di atas)
$sort_col = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_dir = isset($_GET['dir']) ? $_GET['dir'] : 'DESC';

// Validasi kolom agar aman dari SQL Injection
$allowed_cols = ['created_at', 'nomor_surat', 'tgl_surat', 'judul', 'asal_surat', 'tujuan_surat', 'kategori', 'kode_klasifikasi', 'status_retensi'];
if(!in_array($sort_col, $allowed_cols)) $sort_col = 'created_at';
if($sort_dir != 'ASC' && $sort_dir != 'DESC') $sort_dir = 'DESC';

// Helper Function: Membuat Link Sortir (Menjaga filter lain tetap ada)
function sortLink($col, $label, $current_col, $current_dir){
    global $cari, $kategori, $batas;
    
    // Tentukan arah selanjutnya (Toggle)
    $next_dir = ($col == $current_col && $current_dir == 'ASC') ? 'DESC' : 'ASC';
    
    // Ikon indikator
    $icon = '<i class="bi bi-arrow-down-up text-muted opacity-25 ms-1" style="font-size: 0.7em;"></i>';
    if($col == $current_col){
        if($current_dir == 'ASC') $icon = '<i class="bi bi-sort-up text-primary ms-1"></i>';
        else $icon = '<i class="bi bi-sort-down text-primary ms-1"></i>';
    }

    // Build URL
    $url = "?sort=$col&dir=$next_dir&cari=$cari&kategori=$kategori&batas=$batas";
    
    return "<a href='$url' class='text-decoration-none text-dark d-flex align-items-center justify-content-between w-100' title='Klik untuk mengurutkan'>
                <span>$label</span> $icon
            </a>";
}

// 3. BUILD QUERY WHERE
$where = " WHERE 1=1 "; 

if(!empty($kategori)){ if($kategori == 'Lainnya') { $where .= " AND d.kategori NOT IN ('SK', 'Surat Perintah', 'Surat Pernyataan', 'Surat Keluar', 'Pengumuman') "; } else { $where .= " AND d.kategori = '$kategori' "; } }
if($role != 'admin'){ $where .= " AND (d.visibility = 'public' OR d.id_user = '$id_user') "; }
if(!empty($cari)){ 
    $where .= " AND (d.judul LIKE '%$cari%' OR d.nomor_surat LIKE '%$cari%' OR d.asal_surat LIKE '%$cari%' OR d.tujuan_surat LIKE '%$cari%' OR d.kode_klasifikasi LIKE '%$cari%') "; 
}

// 4. HITUNG TOTAL DATA
$q_total = mysqli_query($koneksi, "SELECT count(*) as total FROM documents d $where");
$row_total = mysqli_fetch_assoc($q_total);
$jumlah_data = $row_total['total'];
$total_halaman = ceil($jumlah_data / $batas);

// 5. AMBIL DATA UTAMA (DENGAN ORDER BY DINAMIS)
$query = "SELECT d.*, u.nama_lengkap 
          FROM documents d 
          LEFT JOIN users u ON d.id_user = u.id_user 
          $where 
          ORDER BY d.$sort_col $sort_dir 
          LIMIT $halaman_awal, $batas";
$result = mysqli_query($koneksi, $query);

// Logic Nomor Urut (Mengikuti Sortir atau Statis?)
// Biasanya nomor urut tabel itu 1,2,3 dst (statis) meski datanya diacak.
$nomor = $halaman_awal + 1; 

// Helper Warna Badge
function getBadgeColor($cat){
    switch($cat){
        case 'Surat Masuk': return 'bg-primary'; 
        case 'Surat Keluar': return 'bg-success'; 
        case 'SK': return 'bg-warning text-dark'; 
        case 'Surat Perintah': return 'bg-danger'; 
        case 'Surat Pernyataan': return 'bg-info text-dark'; 
        case 'Arsip Keuangan': return 'bg-dark';
        default: return 'bg-secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Semua Dokumen - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $role; ?>');
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }

        /* TABEL MODERN */
        .table-modern { border-collapse: separate; border-spacing: 0; width: 100%; }
        .table-modern thead th {
            background-color: #f8fafc; color: #475569;
            font-weight: 700; text-transform: uppercase; font-size: 0.75rem;
            letter-spacing: 0.5px; padding: 0.8rem 1rem; vertical-align: middle;
            border-bottom: 2px solid #e2e8f0; 
            cursor: pointer; transition: background 0.2s;
        }
        .table-modern thead th:hover { background-color: #e2e8f0; }
        .table-modern tbody td {
            vertical-align: middle; padding: 1rem; font-size: 0.9rem;
            border-bottom: 1px solid #f1f5f9; white-space: normal !important; word-wrap: break-word; color: #334155;
        }
        
        .table-modern tbody tr:nth-of-type(odd) { background-color: #ffffff; }
        .table-modern tbody tr:nth-of-type(even) { background-color: #f8fafc; }
        .table-modern tbody tr:hover { background-color: #f1f5f9; transition: 0.2s; }

        /* Styles Helper */
        .badge-subtle { padding: 0.5em 0.8em; border-radius: 6px; font-weight: 600; font-size: 0.75rem; border: 1px solid transparent; }
        .bg-gray-subtle { background-color: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        
        /* DARK MODE */
        [data-bs-theme="dark"] body { background-color: #0f172a; }
        [data-bs-theme="dark"] .table-modern thead th { background-color: #1e293b; color: #94a3b8; border-color: #334155; }
        [data-bs-theme="dark"] .table-modern thead th:hover { background-color: #334155; }
        [data-bs-theme="dark"] .table-modern tbody td { color: #e2e8f0; border-color: #334155; }
        [data-bs-theme="dark"] .table-modern tbody tr:nth-of-type(odd) { background-color: #1e293b; }
        [data-bs-theme="dark"] .table-modern tbody tr:nth-of-type(even) { background-color: #0f172a; }
        [data-bs-theme="dark"] .table-modern tbody tr:hover { background-color: #334155; }
        [data-bs-theme="dark"] .bg-white { background-color: #1e293b !important; color: #fff; }
        [data-bs-theme="dark"] .text-dark { color: #f1f5f9 !important; }
        [data-bs-theme="dark"] .text-muted { color: #94a3b8 !important; }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        
        <?php 
            $title = "Semua Dokumen";
            $icon  = "bi-folder2-open";
            $bg_color = "primary";
            $url_tambah = "index.php?page=input_arsip"; 
            $placeholder_cari = "Cari Judul, Nomor, Asal...";
            
            if(file_exists('components/doc_toolbar.php')) include 'components/doc_toolbar.php';
        ?>

        <?php if(!empty($kategori)){ ?>
            <div class="alert alert-light border-start border-4 border-primary shadow-sm d-flex align-items-center mb-4 py-2">
                <i class="bi bi-funnel-fill text-primary me-2"></i>
                <div class="flex-grow-1 small">
                    Memfilter Kategori: <strong><?php echo htmlspecialchars($kategori); ?></strong>
                </div>
                <a href="index.php?page=data_dokumen" class="btn btn-sm btn-close" title="Hapus Filter"></a>
            </div>
        <?php } ?>

        <form action="index.php?action=proses_dokumen" method="POST" id="formBulk">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="40" class="text-center p-0"><div class="p-2"><input class="form-check-input" type="checkbox" id="checkAll"></div></th>
                                
                                <th width="50" class="text-center">
                                    <?php echo sortLink('created_at', 'No', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="150">
                                    <?php echo sortLink('nomor_surat', 'Nomor Surat', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="120">
                                    <?php echo sortLink('tgl_surat', 'Tanggal', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="250">
                                    <?php echo sortLink('judul', 'Judul / Perihal', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="200">Asal / Tujuan</th> <th width="120">
                                    <?php echo sortLink('kategori', 'Kategori', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="100">
                                    <?php echo sortLink('kode_klasifikasi', 'Kode', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="120">
                                    <?php echo sortLink('status_retensi', 'Status', $sort_col, $sort_dir); ?>
                                </th>
                                
                                <th width="100" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if(mysqli_num_rows($result) > 0){
                                while($row = mysqli_fetch_assoc($result)){
                                    // Path File
                                    $path_asli = "uploads/doc_asli/" . $row['file_path'];
                                    $path_signed = "uploads/doc_signed/SIGNED_" . $row['file_path'];
                                    $file_url = (!empty($row['signed_file_hash']) && file_exists($path_signed)) ? $path_signed : $path_asli;

                                    // Badge Retensi
                                    $status_ret = $row['status_retensi'];
                                    $cls_ret = ($status_ret == 'aktif') ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle';
                                    if(!empty($row['tgl_retensi']) && $row['tgl_retensi'] < date('Y-m-d')) {
                                        $status_ret = 'Expired'; $cls_ret = 'bg-danger-subtle text-danger border border-danger-subtle';
                                    }

                                    // LOGIKA ASAL / TUJUAN
                                    $info_asal_tujuan = "-";
                                    if($row['kategori'] == 'Surat Masuk' && !empty($row['asal_surat'])){
                                        $info_asal_tujuan = "<span class='text-muted small'>Dari:</span><br><span class='fw-bold text-dark'>".htmlspecialchars($row['asal_surat'])."</span>";
                                    } elseif($row['kategori'] == 'Surat Keluar' && !empty($row['tujuan_surat'])){
                                        $info_asal_tujuan = "<span class='text-muted small'>Kpd:</span><br><span class='fw-bold text-dark'>".htmlspecialchars($row['tujuan_surat'])."</span>";
                                    } elseif(!empty($row['asal_surat'])){
                                        $info_asal_tujuan = htmlspecialchars($row['asal_surat']);
                                    }
                            ?>
                            <tr>
                                <td class="text-center">
                                    <input class="form-check-input check-item" type="checkbox" name="pilih[]" value="<?php echo $row['id_doc']; ?>">
                                </td>
                                <td class="text-center fw-bold text-muted"><?php echo $nomor++; ?></td>
                                
                                <td>
                                    <div class="fw-bold font-monospace text-primary small">
                                        <?php echo htmlspecialchars($row['nomor_surat']); ?>
                                    </div>
                                </td>
                                
                                <td class="small">
                                    <?php echo date('d M Y', strtotime($row['tgl_surat'])); ?>
                                </td>
                                
                                <td>
                                    <div class="fw-semibold text-dark text-break" style="max-width: 280px;">
                                        <?php echo htmlspecialchars($row['judul']); ?>
                                    </div>
                                </td>
                                
                                <td><?php echo $info_asal_tujuan; ?></td>
                                
                                <td>
                                    <a href="?page=data_dokumen&kategori=<?php echo urlencode($row['kategori']); ?>&cari=<?php echo $cari; ?>&sort=<?php echo $sort_col; ?>&dir=<?php echo $sort_dir; ?>" 
                                       class="badge <?php echo getBadgeColor($row['kategori']); ?> bg-opacity-75 rounded-1 p-2 w-100 border border-light shadow-sm text-decoration-none">
                                        <?php echo $row['kategori']; ?>
                                    </a>
                                </td>
                                
                                <td class="text-center">
                                    <?php if(!empty($row['kode_klasifikasi'])){ ?>
                                        <span class="badge badge-subtle bg-gray-subtle">
                                            <?php echo htmlspecialchars($row['kode_klasifikasi']); ?>
                                        </span>
                                    <?php } else { echo "-"; } ?>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge badge-subtle <?php echo $cls_ret; ?> rounded-pill px-3">
                                        <?php echo ucfirst($status_ret); ?>
                                    </span>
                                </td>

                                <td class="text-center">
                                    <div class="btn-group btn-group-sm shadow-sm rounded">
                                        <a href="<?php echo $file_url; ?>" download class="btn btn-light border" title="Download">
                                            <i class="bi bi-download text-dark"></i>
                                        </a>
                                        
                                        <button type="button" class="btn btn-light border btn-preview" 
                                                data-url="<?php echo $file_url; ?>" 
                                                data-title="<?php echo htmlspecialchars($row['judul']); ?>" 
                                                title="Lihat">
                                            <i class="bi bi-eye text-primary"></i>
                                        </button>
                                        
                                        <?php if($role == 'admin' || $row['id_user'] == $id_user){ ?>
                                            <a href="index.php?page=edit_dokumen&id=<?php echo $row['id_doc']; ?>" class="btn btn-light border" title="Edit">
                                                <i class="bi bi-pencil text-warning"></i>
                                            </a>
                                            <button type="button" onclick="hapusSatu(<?php echo $row['id_doc']; ?>)" class="btn btn-light border" title="Hapus">
                                                <i class="bi bi-trash text-danger"></i>
                                            </button>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='10' class='text-center py-5 text-muted fst-italic'>Tidak ada dokumen ditemukan.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white py-3 border-top-0 d-flex justify-content-between align-items-center">
                    <small class="text-muted">Total <b><?php echo $jumlah_data; ?></b> dokumen.</small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?php if($halaman <= 1) echo 'disabled'; ?>">
                                <a class="page-link" href="?page=data_dokumen&halaman=<?php echo $halaman-1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>&kategori=<?php echo $kategori; ?>&sort=<?php echo $sort_col; ?>&dir=<?php echo $sort_dir; ?>">Prev</a>
                            </li>
                            
                            <?php 
                            $start_page = max(1, $halaman - 2);
                            $end_page = min($total_halaman, $halaman + 2);
                            if($start_page > 1) { echo '<li class="page-item"><a class="page-link" href="?page=data_dokumen&halaman=1&sort='.$sort_col.'&dir='.$sort_dir.'">1</a></li>'; if($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; }

                            for($x=$start_page; $x<=$end_page; $x++){ 
                            ?>
                                <li class="page-item <?php if($halaman == $x) echo 'active'; ?>">
                                    <a class="page-link" href="?page=data_dokumen&halaman=<?php echo $x; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>&kategori=<?php echo $kategori; ?>&sort=<?php echo $sort_col; ?>&dir=<?php echo $sort_dir; ?>"><?php echo $x; ?></a>
                                </li>
                            <?php } 
                            if($end_page < $total_halaman) { if($end_page < $total_halaman - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; echo '<li class="page-item"><a class="page-link" href="?page=data_dokumen&halaman='.$total_halaman.'&sort='.$sort_col.'&dir='.$sort_dir.'">'.$total_halaman.'</a></li>'; }
                            ?>

                            <li class="page-item <?php if($halaman >= $total_halaman) echo 'disabled'; ?>">
                                <a class="page-link" href="?page=data_dokumen&halaman=<?php echo $halaman+1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>&kategori=<?php echo $kategori; ?>&sort=<?php echo $sort_col; ?>&dir=<?php echo $sort_dir; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content h-100 rounded-4 overflow-hidden border-0">
            <div class="modal-header py-2 bg-dark text-white">
                <h6 class="modal-title" id="previewTitle"><i class="bi bi-file-earmark-pdf me-2"></i>Preview Dokumen</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="height: 85vh; background-color: #333;">
                <iframe id="pdfFrame" src="" width="100%" height="100%" style="border:none;"></iframe>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // 1. LOGIC CHECK ALL
    document.getElementById('checkAll').addEventListener('change', function() {
        document.querySelectorAll('.check-item').forEach(c => c.checked = this.checked);
    });

    // 2. LOGIC BULK DELETE
    function confirmBulkDelete(){
        if(document.querySelectorAll('.check-item:checked').length === 0){ 
            Swal.fire('Info', 'Silakan centang dokumen terlebih dahulu.', 'info'); 
            return; 
        }
        Swal.fire({ 
            title: 'Hapus Terpilih?', 
            text: "Data akan dihapus permanen!",
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonText: 'Ya, Hapus!',
            confirmButtonColor: '#d33'
        }).then((r)=>{ 
            if(r.isConfirmed) document.getElementById('btnRealHapus').click(); 
        });
    }

    // 3. LOGIC HAPUS SATU
    function hapusSatu(id){
        Swal.fire({ 
            title: 'Hapus?', 
            text: "Data akan dihapus permanen.",
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonText: 'Ya, Hapus!',
            confirmButtonColor: '#d33'
        }).then((r)=>{ 
            if(r.isConfirmed) window.location.href = 'index.php?action=proses_dokumen&aksi=hapus&id=' + id; 
        });
    }

    // 4. LOGIC PREVIEW (Menggunakan Event Delegation agar aman dari tanda kutip)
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

    // 5. SWEETALERT PESAN DARI URL
    const urlParams = new URLSearchParams(window.location.search);
    const pesan = urlParams.get('pesan');
    if (pesan) {
        let txt = 'Proses berhasil.';
        if(pesan === 'sukses') txt = 'Data berhasil disimpan.';
        if(pesan === 'update') txt = 'Data berhasil diperbarui.';
        if(pesan === 'hapus') txt = 'Data telah dihapus.';
        
        Swal.fire({ title: 'Berhasil', text: txt, icon: 'success', timer: 2000, showConfirmButton: false });
        window.history.replaceState(null, null, window.location.pathname);
    }
</script>

<?php include "views/footer.php"; ?>
</body>
</html>