<?php 
// File: sarsip/views/tanda_tangan.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$id_user = $_SESSION['id_user'];
$role = $_SESSION['role'];

// Ambil dokumen yang perlu ditandatangani
$q_sign = mysqli_query($koneksi, "
    SELECT ds.*, d.judul, d.nomor_surat, d.tgl_surat, d.kategori, d.file_path, d.file_hash, p.nama_lengkap as nama_pejabat 
    FROM doc_signers ds 
    JOIN documents d ON ds.id_doc = d.id_doc 
    LEFT JOIN pejabat p ON ds.id_pejabat = p.id_pejabat
    ORDER BY d.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanda Tangan QR - SARSIP</title>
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
        <h4 class="fw-bold mb-4"><i class="bi bi-pen-fill text-primary me-2"></i>Tanda Tangan Digital</h4>
        
        <ul class="nav nav-tabs mb-4" id="ttdTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending-tab-pane" type="button" role="tab" aria-controls="pending-tab-pane" aria-selected="true">
                    Belum Ditandatangani
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="signed-tab" data-bs-toggle="tab" data-bs-target="#signed-tab-pane" type="button" role="tab" aria-controls="signed-tab-pane" aria-selected="false">
                    Sudah Ditandatangani
                </button>
            </li>
        </ul>

        <div class="tab-content" id="ttdTabContent">
            <!-- PENDING TAB -->
            <div class="tab-pane fade show active" id="pending-tab-pane" role="tabpanel" aria-labelledby="pending-tab" tabindex="0">
                <div class="row g-4">
                    <?php 
                    $count_pending = 0;
                    mysqli_data_seek($q_sign, 0); // Reset pointer
                    while($r = mysqli_fetch_assoc($q_sign)){ 
                        if($r['status'] == 'pending'){
                            $count_pending++;
                            $file_url = "uploads/doc_asli/" . $r['file_path'];
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card border-0 rounded-4 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle rounded-pill px-3">
                                        <?php echo htmlspecialchars($r['kategori']); ?>
                                    </span>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                </div>
                                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($r['judul']); ?></h5>
                                <p class="text-muted small font-monospace mb-2"><?php echo htmlspecialchars($r['nomor_surat']); ?></p>
                                <p class="text-secondary small mb-3"><i class="bi bi-person-badge me-1"></i> Penandatangan: <strong><?php echo htmlspecialchars($r['nama_pejabat']); ?></strong></p>
                                
                                <div class="d-grid gap-2">
                                    <a href="<?php echo $file_url; ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="bi bi-eye me-2"></i>Lihat Dokumen</a>
                                    <button type="button" onclick="signDokumen(<?php echo $r['id_doc']; ?>, <?php echo $r['id_pejabat']; ?>)" class="btn btn-primary btn-sm rounded-pill"><i class="bi bi-qr-code me-2"></i>Tandatangani (QR)</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php 
                        } 
                    } 
                    if($count_pending == 0) {
                        echo "<div class='col-12'><div class='alert alert-info border-0 shadow-sm'><i class='bi bi-info-circle me-2'></i>Belum ada dokumen yang perlu ditandatangani.</div></div>";
                    }
                    ?>
                </div>
            </div>

            <!-- SIGNED TAB -->
            <div class="tab-pane fade" id="signed-tab-pane" role="tabpanel" aria-labelledby="signed-tab" tabindex="0">
                <div class="row g-4">
                    <?php 
                    $count_signed = 0;
                    mysqli_data_seek($q_sign, 0); // Reset pointer
                    while($r = mysqli_fetch_assoc($q_sign)){ 
                        if($r['status'] == 'signed'){
                            $count_signed++;
                            $file_url = "uploads/doc_signed/SIGNED_" . $r['file_path'];
                            if(!file_exists($file_url)) $file_url = "uploads/doc_asli/" . $r['file_path'];
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card border-0 rounded-4 shadow-sm h-100 bg-light">
                            <div class="card-body opacity-75">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle rounded-pill px-3">
                                        <?php echo htmlspecialchars($r['kategori']); ?>
                                    </span>
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Signed</span>
                                </div>
                                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($r['judul']); ?></h5>
                                <p class="text-muted small font-monospace mb-2"><?php echo htmlspecialchars($r['nomor_surat']); ?></p>
                                <p class="text-secondary small mb-3"><i class="bi bi-person-badge me-1"></i> Penandatangan: <strong><?php echo htmlspecialchars($r['nama_pejabat']); ?></strong></p>
                                
                                <div class="d-grid gap-2">
                                    <a href="<?php echo $file_url; ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill"><i class="bi bi-eye me-2"></i>Lihat Dokumen TTD</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php 
                        } 
                    } 
                    if($count_signed == 0) {
                        echo "<div class='col-12'><div class='alert alert-secondary border-0 shadow-sm'><i class='bi bi-info-circle me-2'></i>Belum ada dokumen yang telah ditandatangani.</div></div>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function signDokumen(id_doc, id_signer){
        window.location.href = 'index.php?page=form_ttd&id=' + id_doc + '&ttd_as=' + id_signer;
    }

    // SWEETALERT PESAN DARI URL
    const urlParams = new URLSearchParams(window.location.search);
    const pesan = urlParams.get('pesan');
    if (pesan) {
        let txt = 'Proses berhasil.';
        let icon = 'success';
        if(pesan === 'signed') txt = 'Dokumen berhasil ditandatangani.';
        if(pesan === 'gagal') { txt = 'Terjadi kesalahan.'; icon = 'error'; }
        
        Swal.fire({ title: (icon==='success'?'Berhasil':'Gagal'), text: txt, icon: icon, timer: 2500, showConfirmButton: false });
        window.history.replaceState(null, null, window.location.pathname);
    }
</script>
</body>
</html>
