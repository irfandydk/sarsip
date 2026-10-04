<?php
// File: sarsip/edit_dokumen.php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }

$id_doc = isset($_GET['id']) ? $_GET['id'] : 0;
$query = mysqli_query($koneksi, "SELECT * FROM documents WHERE id_doc = '$id_doc'");
$data  = mysqli_fetch_assoc($query);

if(!$data){ echo "<script>alert('Data tidak ditemukan!'); window.location='index.php?page=data_dokumen';</script>"; exit; }

// Cek Hak Akses
if($_SESSION['role'] != 'admin' && $_SESSION['id_user'] != $data['id_user']){
    echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=data_dokumen';</script>"; exit;
}

$is_personal = in_array($data['kategori'], ['Arsip Lainnya', 'SK Kepegawaian', 'SKP', 'Sertifikat', 'Ijazah', 'KGB', 'Dokumen Pribadi Lainnya']);
$isAdmin = ($_SESSION['role'] == 'admin');

// Data Pendukung
$q_klas = mysqli_query($koneksi, "SELECT * FROM klasifikasi_arsip ORDER BY kode ASC"); 
$groups = [];
while($row = mysqli_fetch_assoc($q_klas)){ 
    $parts = explode('.', $row['kode']);
    $root = $parts[0];
    if(!isset($groups[$root])) $groups[$root] = ['root_name' => $root, 'items' => []];
    if(count($parts) == 1) {
        $groups[$root]['root_name'] = $row['kode'] . ' - ' . $row['nama'];
    } else {
        $groups[$root]['items'][] = $row;
    }
}

$list_users = [];
if($isAdmin){
    $q_u = mysqli_query($koneksi, "SELECT id_user, nama_lengkap, nip FROM users ORDER BY nama_lengkap ASC");
    while($r_u = mysqli_fetch_assoc($q_u)){ $list_users[] = $r_u; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Dokumen - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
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
        
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden; }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #f59e0b, #d97706)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.15) 0%, transparent 20%); }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card card-modern">
                    
                    <div class="header-gradient">
                        <div class="header-pattern"></div>
                        <div class="d-flex justify-content-between align-items-center position-relative">
                            <div>
                                <h4 class="fw-bold mb-1"><i class="bi bi-pencil-square me-2"></i>Edit Dokumen</h4>
                                <p class="mb-0 opacity-75">Perbarui metadata atau status retensi arsip.</p>
                            </div>
                            <a href="javascript:history.back()" class="btn btn-white bg-white text-warning fw-bold rounded-pill px-4 shadow-sm border-0">
                                <i class="bi bi-arrow-left me-2"></i>Kembali
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <form action="index.php?action=proses_dokumen" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="aksi" value="update">
                            <input type="hidden" name="id_doc" value="<?php echo $data['id_doc']; ?>">
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold">Kategori Dokumen</label>
                                <select name="kategori" id="kategoriSelect" class="form-select bg-light fw-bold text-dark" onchange="updateForm()" required>
                                    <?php
                                    $q_kat = mysqli_query($koneksi, "SELECT * FROM master_jenis_naskah ORDER BY nama_jenis ASC");
                                    $is_lainnya = true;
                                    while($k = mysqli_fetch_assoc($q_kat)){
                                        $sel = ($data['kategori'] == $k['nama_jenis']) ? 'selected' : '';
                                        if($sel == 'selected') $is_lainnya = false;
                                        echo "<option value='".htmlspecialchars($k['nama_jenis'])."' $sel>".htmlspecialchars($k['nama_jenis'])."</option>";
                                    }
                                    ?>
                                    <option value="Lainnya" <?php echo ($is_lainnya)?'selected':''; ?>>Arsip Lainnya (Input Manual)</option>
                                </select>
                            </div>

                            <div class="mb-4 p-3 bg-warning bg-opacity-10 rounded border border-warning" id="divSubLainnya" style="display:none;">
                                <label class="form-label fw-bold text-dark">Jenis Dokumen</label>
                                <select name="sub_kategori_lainnya" id="subKategoriSelect" class="form-select border-warning">
                                    <option value="SK Kepegawaian" <?php echo ($data['kategori']=='SK Kepegawaian')?'selected':''; ?>>SK Kepegawaian</option>
                                    <option value="SKP" <?php echo ($data['kategori']=='SKP')?'selected':''; ?>>SKP</option>
                                    <option value="Sertifikat" <?php echo ($data['kategori']=='Sertifikat')?'selected':''; ?>>Sertifikat</option>
                                    <option value="Ijazah" <?php echo ($data['kategori']=='Ijazah')?'selected':''; ?>>Ijazah</option>
                                    <option value="KGB" <?php echo ($data['kategori']=='KGB')?'selected':''; ?>>Kenaikan Gaji Berkala</option>
                                    <option value="Dokumen Pribadi Lainnya" <?php echo ($data['kategori']=='Dokumen Pribadi Lainnya')?'selected':''; ?>>Lainnya</option>
                                </select>

                            </div>

                            <div class="mb-3" id="divKlasifikasi">
                                <label class="form-label fw-bold">Klasifikasi Arsip</label>
                                <select name="kode_klasifikasi" id="pilihKlasifikasi" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    <?php 
                                    foreach($groups as $g){
                                        if(empty($g['items'])) continue;
                                        echo "<optgroup label='".htmlspecialchars($g['root_name'])."'>";
                                        foreach($g['items'] as $item){
                                            $indent = str_repeat("&nbsp;&nbsp;", count(explode('.', $item['kode'])) - 2);
                                            $ket = !empty($item['deskripsi']) ? " - " . $item['deskripsi'] : "";
                                            $sel = ($data['kode_klasifikasi'] == $item['kode']) ? 'selected' : '';
                                            echo "<option value='".$item['kode']."' $sel>".$indent."[".$item['kode']."] ".$item['nama'].$ket."</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <?php
                                // Fetch existing signers
                                $q_sign = mysqli_query($koneksi, "SELECT id_pejabat FROM doc_signers WHERE id_doc='".$data['id_doc']."'");
                                $existing_signers = [];
                                while($s = mysqli_fetch_assoc($q_sign)){ $existing_signers[] = $s['id_pejabat']; }
                                
                                // Ambil daftar semua pejabat
                                $q_pejabat = mysqli_query($koneksi, "SELECT id_pejabat, nama_lengkap, jabatan FROM pejabat WHERE is_active = 'yes' ORDER BY nama_lengkap ASC");
                                ?>
                                <label class="form-label fw-bold">Pejabat Penandatangan</label>
                                <select name="pejabat_ttd[]" id="pilihPejabat" class="form-select select2-multiple" multiple="multiple" data-placeholder="Pilih Pejabat Penandatangan">
                                    <?php 
                                    while($r_p = mysqli_fetch_assoc($q_pejabat)){
                                        $sel = in_array($r_p['id_pejabat'], $existing_signers) ? 'selected' : '';
                                        echo "<option value='".$r_p['id_pejabat']."' $sel>".htmlspecialchars($r_p['nama_lengkap'])." - ".htmlspecialchars($r_p['jabatan'])."</option>";
                                    }
                                    ?>
                                </select>
                                <div class="form-text small text-muted">Hanya dapat mengubah penandatangan yang berstatus belum menandatangani (pending).</div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-bold">Nomor Dokumen</label>
                                    <input type="text" name="nomor" class="form-control" value="<?php echo htmlspecialchars($data['nomor_surat']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Tanggal</label>
                                    <input type="date" name="tgl_surat" class="form-control" value="<?php echo $data['tgl_surat']; ?>" required>
                                </div>
                            </div>

                            <div class="mb-3" id="divAsal" style="display:none;">
                                <label class="form-label fw-bold">Asal Surat</label>
                                <input type="text" name="asal_surat" class="form-control" value="<?php echo htmlspecialchars($data['asal_surat']); ?>">
                            </div>
                            <div class="mb-3" id="divTujuan" style="display:none;">
                                <label class="form-label fw-bold">Tujuan Surat</label>
                                <input type="text" name="tujuan_surat" class="form-control" value="<?php echo htmlspecialchars($data['tujuan_surat']); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Judul / Perihal</label>
                                <input type="text" name="judul" class="form-control" value="<?php echo htmlspecialchars($data['judul']); ?>" required>
                            </div>

                            <div class="mb-3 p-3 bg-light rounded border border-secondary" id="divRetensi">
                                <label class="form-label fw-bold text-success"><i class="bi bi-clock-history me-1"></i> Update Status Retensi</label>
                                <select name="retensi_update" class="form-select border-success fw-bold">
                                    <option value="tetap" selected>-- Biarkan Tetap (Berjalan) --</option>
                                    <option value="force_inaktif" class="text-danger bg-danger bg-opacity-10">⚠ Set Inaktif / Arsipkan (Expired)</option>
                                    <option disabled>----------------</option>
                                    <option value="1">Perpanjang +1 Tahun</option>
                                    <option value="5">Perpanjang +5 Tahun</option>
                                    <option value="permanen">Ubah jadi Permanen</option>
                                </select>
                                <div class="form-text small">Pilih <b>Set Inaktif</b> untuk memindahkan dokumen ke menu Arsip Inaktif secara paksa.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Ganti File Fisik</label>
                                <div class="d-flex align-items-center mb-2 p-2 border rounded">
                                    <i class="bi bi-file-earmark-pdf text-danger fs-4 me-2"></i>
                                    <div class="text-truncate small text-muted flex-grow-1"><?php echo $data['file_path']; ?></div>
                                </div>
                                <input type="file" name="file_dokumen" class="form-control" accept=".pdf">
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" name="update" class="btn btn-warning btn-lg text-white fw-bold shadow-sm">
                                    <i class="bi bi-pencil-square me-2"></i>Update Data
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#pilihKlasifikasi').select2({ theme: 'bootstrap-5', width: '100%' });
        if($('#pilihPemilik').length) $('#pilihPemilik').select2({ theme: 'bootstrap-5', width: '100%' });
        if($('#pilihPejabat').length) $('#pilihPejabat').select2({ theme: 'bootstrap-5', width: '100%', placeholder: 'Pilih Pejabat Penandatangan', allowClear: true });
        updateForm(); 
    });

    function updateForm() {
        var kategori = document.getElementById("kategoriSelect").value;
        var divSub = document.getElementById("divSubLainnya");
        var subSel = document.getElementById("subKategoriSelect");
        var divAsal = document.getElementById("divAsal");
        var divTujuan = document.getElementById("divTujuan");
        var divRet = document.getElementById("divRetensi");
        var divKlas = document.getElementById("divKlasifikasi");

        // Reset
        divSub.style.display = "none";
        divAsal.style.display = "none";
        divTujuan.style.display = "none";
        divRet.style.display = "block";
        divKlas.style.display = "block";

        // Logic Personal
        if(kategori === "Lainnya"){
            divSub.style.display = "block";
            // Swap Name
            document.getElementById("kategoriSelect").removeAttribute("name"); 
            subSel.setAttribute("name", "kategori"); 
            divRet.style.display = "none"; 
            divKlas.style.display = "none";
        } else {
            document.getElementById("kategoriSelect").setAttribute("name", "kategori");
            subSel.removeAttribute("name");
        }

        if(kategori === "Surat Masuk") divAsal.style.display = "block";
        if(kategori === "Surat Keluar") divTujuan.style.display = "block";
    }
</script>
<?php include "views/footer.php"; ?>
</body>
</html>