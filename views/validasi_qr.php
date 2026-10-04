<?php
// File: sarsip/views/validasi_qr.php
include 'config/koneksi.php';

$hash = isset($_GET['hash']) ? mysqli_real_escape_string($koneksi, $_GET['hash']) : '';

if(empty($hash)){
    die("<h3>Invalid QR Code</h3>");
}

// Cari dokumen berdasarkan hash
$q_doc = mysqli_query($koneksi, "
    SELECT d.*, u.nama_lengkap as owner_name 
    FROM documents d 
    LEFT JOIN users u ON d.id_user = u.id_user 
    WHERE d.file_hash = '$hash'
");
$r_doc = mysqli_fetch_assoc($q_doc);

if(!$r_doc){
    die("<h3>Dokumen Tidak Ditemukan atau Palsu!</h3>");
}

// Ambil riwayat penandatangan
$q_sign = mysqli_query($koneksi, "
    SELECT ds.*, p.nama_lengkap, p.nip, p.jabatan 
    FROM doc_signers ds 
    JOIN pejabat p ON ds.id_pejabat = p.id_pejabat 
    WHERE ds.id_doc = '{$r_doc['id_doc']}' AND ds.status = 'signed'
    ORDER BY ds.signed_at ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Validasi Dokumen - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; padding: 20px; }
        .card-custom { border: none; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
    </style>
</head>
<body>

<div class="container mt-5" style="max-width: 600px;">
    <div class="text-center mb-4">
        <i class="bi bi-shield-check text-success" style="font-size: 4rem;"></i>
        <h3 class="fw-bold text-dark mt-2">Dokumen Valid</h3>
        <p class="text-muted">Dokumen ini telah diverifikasi oleh sistem SARSIP.</p>
    </div>

    <div class="card card-custom mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold border-bottom pb-2 mb-3">Detail Dokumen</h5>
            <table class="table table-borderless table-sm mb-3">
                <tr><td width="40%" class="text-muted">Nomor Surat</td><td class="fw-bold"><?php echo htmlspecialchars($r_doc['nomor_surat']); ?></td></tr>
                <tr><td class="text-muted">Judul / Perihal</td><td class="fw-bold"><?php echo htmlspecialchars($r_doc['judul']); ?></td></tr>
                <tr><td class="text-muted">Tanggal Surat</td><td class="fw-bold"><?php echo date('d M Y', strtotime($r_doc['tgl_surat'])); ?></td></tr>
                <tr><td class="text-muted">Kategori</td><td class="fw-bold"><span class="badge bg-primary rounded-pill"><?php echo htmlspecialchars($r_doc['kategori']); ?></span></td></tr>
                <tr><td class="text-muted">Diunggah Oleh</td><td class="fw-bold"><?php echo htmlspecialchars($r_doc['owner_name'] ?? 'Admin'); ?></td></tr>
            </table>
            
            <div class="d-grid gap-2 mt-3">
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#previewModal">
                    <i class="bi bi-eye me-2"></i>Lihat Dokumen
                </button>
            </div>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-body p-4">
            <h5 class="fw-bold border-bottom pb-2 mb-3">Riwayat Penandatanganan (Digital)</h5>
            <?php if(mysqli_num_rows($q_sign) > 0){ ?>
                <ul class="list-group list-group-flush">
                    <?php while($rs = mysqli_fetch_assoc($q_sign)){ ?>
                        <li class="list-group-item px-0 py-3 d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
                            <div>
                                <div class="fw-bold"><?php echo htmlspecialchars($rs['nama_lengkap']); ?></div>
                                <div class="small text-muted">NIP. <?php echo htmlspecialchars($rs['nip']); ?></div>
                                <div class="small text-muted">Jabatan: <?php echo htmlspecialchars($rs['jabatan']); ?></div>
                                <div class="small text-primary mt-1"><i class="bi bi-clock me-1"></i><?php echo date('d M Y, H:i', strtotime($rs['signed_at'])); ?></div>
                            </div>
                        </li>
                    <?php } ?>
                </ul>
            <?php } else { ?>
                <div class="alert alert-warning text-center mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Belum ada tanda tangan yang dibubuhkan.</div>
            <?php } ?>
        </div>
    </div>
    
    <div class="text-center mt-4">
        <p class="small text-muted">&copy; <?php echo date('Y'); ?> Sistem Informasi Pengarsipan Surat (SARSIP)</p>
    </div>
</div>

<!-- Modal Preview Dokumen -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="previewModalLabel">Pratinjau Dokumen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0" style="height: 80vh;">
        <?php 
            // Cek apakah file signed_ ada
            $file_signed = 'uploads/doc_signed/SIGNED_' . $r_doc['file_path'];
            $file_asli = 'uploads/doc_asli/' . $r_doc['file_path'];
            $file_to_show = file_exists($file_signed) ? $file_signed : $file_asli;
        ?>
        <iframe src="<?php echo $file_to_show; ?>" style="width:100%; height:100%; border:none;"></iframe>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
