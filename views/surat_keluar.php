<?php
// File: sarsip/surat_keluar.php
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
if(!in_array($batas, [10, 20, 50])) $batas = 10; // Validasi limit

$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$halaman_awal = ($halaman > 1) ? ($halaman * $batas) - $batas : 0;
$cari    = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : "";

// 3. QUERY WHERE (FILTER KHUSUS SURAT KELUAR)
$where = " WHERE 1=1 "; 

// Filter Hak Akses (User biasa hanya lihat Public atau Milik Sendiri)
if($role != 'admin'){
    $where .= " AND (d.visibility = 'public' OR d.id_user = '$id_user') ";
}

// Filter Pencarian
if(!empty($cari)){
    $where .= " AND (d.judul LIKE '%$cari%' OR d.nomor_surat LIKE '%$cari%' OR d.tujuan_surat LIKE '%$cari%' OR d.kode_klasifikasi LIKE '%$cari%') ";
}

// 4. HITUNG TOTAL DATA (Untuk Pagination)
$q_total = mysqli_query($koneksi, "SELECT count(*) as total FROM view_surat_keluar d $where");
$row_total = mysqli_fetch_assoc($q_total);
$jumlah_data = $row_total['total'];
$total_halaman = ceil($jumlah_data / $batas);

// 5. AMBIL DATA
$query = "SELECT d.*, u.nama_lengkap 
          FROM view_surat_keluar d 
          LEFT JOIN users u ON d.id_user = u.id_user 
          $where 
          ORDER BY d.tgl_surat DESC 
          LIMIT $halaman_awal, $batas";
$result = mysqli_query($koneksi, $query);
$nomor = $halaman_awal + 1;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keluar - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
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

        /* TABEL MODERN STYLING (TEMA HIJAU UNTUK SURAT KELUAR) */
        .table-modern { border-collapse: separate; border-spacing: 0; width: 100%; }
        .table-modern thead th {
            background-color: #f0fdf4; /* Hijau Sangat Muda */
            color: #15803d; /* Hijau Tua */
            font-weight: 700; text-transform: uppercase; font-size: 0.75rem;
            letter-spacing: 0.5px; padding: 1rem; vertical-align: middle;
            border-bottom: 2px solid #bbf7d0; text-align: center; white-space: nowrap;
        }
        .table-modern tbody td {
            vertical-align: middle; padding: 1rem; font-size: 0.9rem;
            border-bottom: 1px solid #f1f5f9; white-space: normal !important; word-wrap: break-word; color: #334155;
        }
        
        /* Striped & Hover */
        .table-modern tbody tr:nth-of-type(odd) { background-color: #ffffff; }
        .table-modern tbody tr:nth-of-type(even) { background-color: #f8fafc; }
        .table-modern tbody tr:hover { background-color: #f0fdf4; transition: 0.2s; }

        /* Badge Styles */
        .badge-subtle { padding: 0.5em 0.8em; border-radius: 6px; font-weight: 600; font-size: 0.75rem; border: 1px solid transparent; }
        .bg-green-subtle { background-color: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .bg-gray-subtle { background-color: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        
        /* DARK MODE */
        [data-bs-theme="dark"] body { background-color: #0f172a; }
        [data-bs-theme="dark"] .table-modern thead th { background-color: #064e3b; color: #6ee7b7; border-color: #065f46; }
        [data-bs-theme="dark"] .table-modern tbody td { color: #e2e8f0; border-color: #334155; }
        [data-bs-theme="dark"] .table-modern tbody tr:nth-of-type(odd) { background-color: #1e293b; }
        [data-bs-theme="dark"] .table-modern tbody tr:nth-of-type(even) { background-color: #0f172a; }
        [data-bs-theme="dark"] .table-modern tbody tr:hover { background-color: #064e3b; }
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
            // Konfigurasi Toolbar khusus Surat Keluar
            $title = "Surat Keluar";
            $icon  = "bi-send-fill";
            $bg_color = "success"; // Tema Hijau
            $url_tambah = "index.php?page=input_arsip&kategori=Surat Keluar";
            $placeholder_cari = "Cari Judul, Nomor, Tujuan...";
            
            // Sertakan file toolbar modular
            if(file_exists('components/doc_toolbar.php')) include 'components/doc_toolbar.php';
        ?>

        <form action="index.php?action=proses_dokumen" method="POST" id="formBulk">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="40" class="text-center"><input class="form-check-input" type="checkbox" id="checkAll"></th>
                                <th width="50" class="text-center">No</th>
                                <th>Nomor Surat</th>
                                <th>Tanggal Surat</th>
                                <th>Perihal</th>
                                <th>Tujuan Surat</th>
                                <th class="text-center">Kategori</th>
                                <th class="text-center">Klasifikasi</th>
                                <th class="text-center">Status</th>
                                <th width="100" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if(mysqli_num_rows($result) > 0){
                                while($row = mysqli_fetch_assoc($result)){
                                    // Logic Path File
                                    $path_asli = "uploads/doc_asli/" . $row['file_path'];
                                    $path_signed = "uploads/doc_signed/SIGNED_" . $row['file_path'];
                                    $file_url = (!empty($row['signed_file_hash']) && file_exists($path_signed)) ? $path_signed : $path_asli;

                                    // Logic Status Retensi
                                    $status_ret = $row['status_retensi'];
                                    // Warna Badge Status (Aktif=Hijau/Biru Muda, Expired=Merah)
                                    $cls_ret = ($status_ret == 'aktif') ? 'bg-green-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle';
                                    
                                    // Cek Expired by Date
                                    if(!empty($row['tgl_retensi']) && $row['tgl_retensi'] < date('Y-m-d')) {
                                        $status_ret = 'Expired'; 
                                        $cls_ret = 'bg-danger-subtle text-danger border border-danger-subtle';
                                    }
                            ?>
                            <tr>
                                <td class="text-center">
                                    <input class="form-check-input check-item" type="checkbox" name="pilih[]" value="<?php echo $row['id_doc']; ?>">
                                </td>
                                <td class="text-center fw-bold text-muted"><?php echo $nomor++; ?></td>
                                
                                <td>
                                    <div class="fw-bold font-monospace text-success">
                                        <?php echo htmlspecialchars($row['nomor_surat']); ?>
                                    </div>
                                    
                                </td>
                                <td>
                                    <div class="small text-muted">
                                        <i class="bi bi-calendar3 me-1"></i><?php echo date('d M Y', strtotime($row['tgl_surat'])); ?>
                                    </div>
                                </td>
                                
                                <td>
                                    <div class="fw-semibold text-dark text-break" style="max-width: 300px;">
                                        <?php echo htmlspecialchars($row['judul']); ?>
                                    </div>
                                    
                                </td>

                                <td>
                                        <div class="small text-secondary mt-1 badge badge-subtle bg-green-subtle" >
                                        <i class="bi bi-box-arrow-right me-1" ></i><?php echo !empty($row['tujuan_surat']) ? htmlspecialchars($row['tujuan_surat']) : '-'; ?>
                                        </div>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge badge-subtle bg-green-subtle">
                                        <?php echo $row['kategori']; ?>
                                    </span>
                                </td>
                                
                                <td class="text-center">
                                    <?php echo !empty($row['kode_klasifikasi']) ? 
                                        '<span class="badge badge-subtle bg-gray-subtle">'.$row['kode_klasifikasi'].'</span>' : '-'; ?>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge <?php echo $cls_ret; ?> rounded-pill px-3">
                                        <?php echo ucfirst($status_ret); ?>
                                    </span>
                                </td>

                                <td class="text-center">
                                    <div class="btn-group btn-group-sm shadow-sm rounded">
                                        <a href="<?php echo $file_url; ?>" download class="btn btn-light border" title="Download">
                                            <i class="bi bi-download text-dark"></i>
                                        </a>
                                        <button type="button" class="btn btn-light border" 
                                                onclick="previewFile('<?php echo $file_url; ?>', '<?php echo htmlspecialchars($row['judul']); ?>')" title="Lihat">
                                            <i class="bi bi-eye text-success"></i>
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
                                echo "<tr><td colspan='8' class='text-center py-5 text-muted fst-italic'>Tidak ada surat keluar ditemukan.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white py-3 border-top-0 d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        Total <b><?php echo $jumlah_data; ?></b> data • Halaman <?php echo $halaman; ?> dari <?php echo $total_halaman; ?>
                    </small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?php if($halaman <= 1) echo 'disabled'; ?>">
                                <a class="page-link" href="?page=surat_keluar&halaman=<?php echo $halaman-1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>">Prev</a>
                            </li>
                            <?php for($x=1; $x<=$total_halaman; $x++){ ?>
                                <li class="page-item <?php if($halaman == $x) echo 'active'; ?>">
                                    <a class="page-link" href="?page=surat_keluar&halaman=<?php echo $x; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>"><?php echo $x; ?></a>
                                </li>
                            <?php } ?>
                            <li class="page-item <?php if($halaman >= $total_halaman) echo 'disabled'; ?>">
                                <a class="page-link" href="?page=surat_keluar&halaman=<?php echo $halaman+1; ?>&batas=<?php echo $batas; ?>&cari=<?php echo $cari; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content h-100 rounded-4 overflow-hidden">
            <div class="modal-header py-2 bg-dark text-white">
                <h6 class="modal-title" id="previewTitle">Preview Dokumen</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe id="pdfFrame" src="" width="100%" height="100%" style="border:none;"></iframe>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Logic Check All
    document.getElementById('checkAll').addEventListener('change', function() {
        document.querySelectorAll('.check-item').forEach(c => c.checked = this.checked);
    });
    
    // Logic Bulk Delete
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

    // Logic Hapus Satu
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

    // Logic Preview
    function previewFile(url, title){
        document.getElementById('pdfFrame').src = url + "#toolbar=0";
        document.getElementById('previewTitle').innerText = title;
        new bootstrap.Modal(document.getElementById('previewModal')).show();
    }
    
    // Logic SweetAlert dari URL Param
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