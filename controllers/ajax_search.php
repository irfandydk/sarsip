<?php
// File: sarsip/ajax_search.php
session_start();
include 'config/koneksi.php';

// Cek Login
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ exit; }

if(!empty($_POST["keyword"])) {
    
    $key     = mysqli_real_escape_string($koneksi, $_POST["keyword"]);
    $role    = $_SESSION['role'];
    $id_user = $_SESSION['id_user'];

    // 1. FILTER PRIVASI
    $filter_user = ($role != 'admin') ? " AND (d.visibility='public' OR d.id_user='$id_user') " : "";

    // 2. QUERY PENCARIAN
    $query = "SELECT d.*, u.nama_lengkap 
              FROM documents d
              LEFT JOIN users u ON d.id_user = u.id_user
              WHERE (d.judul LIKE '%$key%' OR d.nomor_surat LIKE '%$key%' OR d.kategori LIKE '%$key%') 
              $filter_user
              ORDER BY d.created_at DESC LIMIT 5";
              
    $result = mysqli_query($koneksi, $query);

    // 3. TAMPILKAN HASIL (Style Adaptif Tema Gelap/Terang)
    if(mysqli_num_rows($result) > 0) {
        echo '<div class="list-group shadow-sm">';
        while($row = mysqli_fetch_assoc($result)) {
            
            // Tentukan warna badge
            $kategori = $row['kategori'];
            $badge_color = 'bg-secondary';
            if($kategori == 'Surat Masuk') $badge_color = 'bg-primary';
            if($kategori == 'Surat Keluar') $badge_color = 'bg-success';
            if($kategori == 'SK') $badge_color = 'bg-warning text-dark';
            
            // Link menuju halaman dokumen dengan filter pencarian otomatis
            $link_dokumen = "index.php?page=data_dokumen&cari=" . urlencode($row['judul']);
            
            ?>
            <div class="list-group-item list-group-item-action p-3 border-0 border-bottom">
                <div class="d-flex w-100 justify-content-between align-items-center">
                    <div style="flex: 1;">
                        <div class="d-flex align-items-center mb-1">
                            <span class="badge <?php echo $badge_color; ?> rounded-pill me-2" style="font-size: 0.7rem;"><?php echo $row['kategori']; ?></span>
                            <small class="text-body-secondary"><i class="bi bi-hash"></i> <?php echo $row['nomor_surat']; ?></small>
                        </div>
                        <h6 class="mb-1 fw-bold text-body text-wrap"><?php echo $row['judul']; ?></h6>
                        <small class="text-body-secondary fst-italic" style="font-size: 0.8rem;">
                            <i class="bi bi-person me-1"></i><?php echo $row['nama_lengkap']; ?> &bull; <?php echo date('d/m/Y', strtotime($row['created_at'])); ?>
                        </small>
                    </div>
                    
                    <div class="ms-3">
                        <a href="<?php echo $link_dokumen; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                            Lihat Dokumen <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php
        }
        echo '</div>';
    } else {
        echo '<div class="alert alert-secondary text-center border-0 mb-0 py-3 text-body-secondary"><i class="bi bi-search me-2"></i>Dokumen tidak ditemukan.</div>';
    }
}
?>