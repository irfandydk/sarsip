<?php
// File: sarsip/components/doc_toolbar.php

// Default values jika variabel belum diset di file induk
$title            = isset($title) ? $title : 'Dokumen';
$icon             = isset($icon) ? $icon : 'bi-file-earmark-text';
$bg_color         = isset($bg_color) ? $bg_color : 'primary';
$url_tambah       = isset($url_tambah) ? $url_tambah : '#';
$placeholder_cari = isset($placeholder_cari) ? $placeholder_cari : 'Cari data...';

// Ambil parameter URL
$cari  = isset($_GET['cari']) ? $_GET['cari'] : '';
$batas = isset($_GET['batas']) ? (int)$_GET['batas'] : 10;
?>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        
        <div class="d-md-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center">
                <div class="bg-<?php echo $bg_color; ?> bg-opacity-10 text-<?php echo $bg_color; ?> rounded-circle p-3 me-3">
                    <i class="<?php echo $icon; ?> fs-3"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-dark"><?php echo $title; ?></h4>
                    <small class="text-muted">Kelola arsip <?php echo strtolower($title); ?> dengan mudah.</small>
                </div>
            </div>
            
            <div class="mt-3 mt-md-0">
                <?php if($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'pic_admin'){ ?>
                    <a href="<?php echo $url_tambah; ?>" class="btn btn-<?php echo $bg_color; ?> rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-plus-lg me-2"></i>Upload Baru
                    </a>
                <?php } ?>
            </div>
        </div>

        <hr class="opacity-10">

        <div class="row g-3 align-items-center justify-content-between">
            
            <div class="col-md-auto d-flex align-items-center gap-2">
                
                <div class="d-flex align-items-center">
                    <span class="small fw-bold text-muted me-2">Tampil:</span>
                    <form action="" method="GET">
<input type="hidden" name="page" value="doc_toolbar">
                        <input type="hidden" name="cari" value="<?php echo htmlspecialchars($cari); ?>">
                        <select name="batas" class="form-select form-select-sm border-secondary-subtle fw-bold text-center" 
                                onchange="this.form.submit()" style="width: 70px; cursor: pointer;">
                            <option value="10" <?php echo ($batas==10)?'selected':''; ?>>10</option>
                            <option value="20" <?php echo ($batas==20)?'selected':''; ?>>20</option>
                            <option value="50" <?php echo ($batas==50)?'selected':''; ?>>50</option>
                        </select>
                    </form>
                </div>
                
                <div class="vr h-100 mx-2 text-muted"></div>

                <div class="btn-group">
                    <button type="submit" form="formBulk" name="aksi" value="download_zip" 
                            class="btn btn-sm btn-outline-secondary" title="Download ZIP Terpilih">
                        <i class="bi bi-file-zip me-1"></i> ZIP
                    </button>
                    
                    <?php if($_SESSION['role'] == 'admin'){ ?>
                        <button type="button" onclick="confirmBulkDelete()" 
                                class="btn btn-sm btn-outline-danger" title="Hapus Data Terpilih">
                            <i class="bi bi-trash3 me-1"></i> Hapus
                        </button>
                        <button type="submit" form="formBulk" name="aksi" value="hapus_banyak" 
                                id="btnRealHapus" style="display:none;"></button>
                    <?php } ?>
                </div>
            </div>

            <div class="col-md-4">
                <form action="" method="GET">
<input type="hidden" name="page" value="doc_toolbar">
                    <input type="hidden" name="batas" value="<?php echo $batas; ?>">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="cari" class="form-control border-start-0 bg-light" 
                               placeholder="<?php echo $placeholder_cari; ?>" value="<?php echo htmlspecialchars($cari); ?>">
                        <button class="btn btn-<?php echo $bg_color; ?> px-3 fw-bold" type="submit">Cari</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>