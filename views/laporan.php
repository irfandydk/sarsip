<?php 
// File: sarsip/laporan.php
session_start();
include 'config/koneksi.php';

// 1. Cek Login
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ 
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

// 2. Ambil Parameter Filter
$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');

$kategori       = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';
$kode_klas      = isset($_GET['kode_klas']) ? mysqli_real_escape_string($koneksi, $_GET['kode_klas']) : '';
$status_retensi = isset($_GET['status_retensi']) ? mysqli_real_escape_string($koneksi, $_GET['status_retensi']) : '';

// 3. LOGIKA CETAK
// (Dihapus karena sudah dihandle via JS di tombol submit)

// 4. LOGIKA QUERY DATA
$exec = null;
$show = isset($_GET['filter']); 

if($show){
    // Base Query
    $sql = "SELECT * FROM documents WHERE (tgl_surat BETWEEN '$tgl_awal' AND '$tgl_akhir')";

    // --- FILTER KATEGORI (LOGIKA BARU GROUPING) ---
    if(!empty($kategori)){
        if($kategori == 'Lainnya') {
            $sql .= " AND kategori NOT IN ('SK', 'Surat Perintah', 'Surat Pernyataan', 'Surat Keluar', 'Pengumuman') ";
        } else {
            $sql .= " AND kategori = '$kategori' "; 
        }
    }

    // Filter Klasifikasi
    if(!empty($kode_klas)){
        $sql .= " AND kode_klasifikasi = '$kode_klas'";
    }

    // Filter Status Retensi
    if(!empty($status_retensi)){
        $sql .= " AND status_retensi = '$status_retensi'";
    }

    // Filter Hak Akses (User biasa hanya lihat Public atau Milik Sendiri)
    if($_SESSION['role'] != 'admin'){
        $id_user = $_SESSION['id_user'];
        $sql .= " AND (visibility = 'public' OR id_user = '$id_user')";
    }

    // Urutkan
    $sql .= " ORDER BY tgl_surat ASC";
    
    $exec = mysqli_query($koneksi, $sql);
}

// Label Header Tabel Dinamis
$label_asal_tujuan = "Asal / Tujuan";
if($kategori == 'Surat Masuk') $label_asal_tujuan = "Asal Surat";
elseif($kategori == 'Surat Keluar') $label_asal_tujuan = "Tujuan Surat";

// Helper Warna Badge
function getBadgeColor($cat){
    if(in_array($cat, ['Surat Masuk'])) return 'bg-primary bg-opacity-10 text-primary border-primary';
    if(in_array($cat, ['Surat Keluar'])) return 'bg-success bg-opacity-10 text-success border-success';
    if(in_array($cat, ['SK', 'Surat Perintah'])) return 'bg-warning bg-opacity-10 text-warning border-warning';
    if(in_array($cat, ['Surat Pernyataan'])) return 'bg-info bg-opacity-10 text-info border-info';
    // Arsip Kepegawaian warna Ungu
    if(in_array($cat, ['SK Kepegawaian', 'SKP', 'Sertifikat', 'Ijazah', 'KGB', 'Dokumen Pribadi Lainnya', 'Arsip Lainnya'])) return 'bg-secondary bg-opacity-10 text-secondary border-secondary';
    
    return 'bg-light text-dark border';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Arsip - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"] ?? "admin"; ?>');
    </script>
    
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; }
        
        .card-modern { 
            border: none; border-radius: 16px; background: #fff; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
            position: relative; z-index: 10; 
        }
        .header-gradient { 
            background: var(--role-gradient, linear-gradient(135deg, #FF9966, #FF5E62)); 
            color: #fff; padding: 2rem; position: relative; overflow: hidden;
            border-radius: 16px 16px 0 0;
        }
        .header-pattern { 
            position: absolute; top: 0; right: 0; bottom: 0; left: 0; 
            background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.2) 0%, transparent 20%);
            pointer-events: none; z-index: 0;
        }
        
        .form-label { font-size: 0.8rem; margin-bottom: 0.3rem; font-weight: 600; }
        
        /* Dark Mode */
        [data-bs-theme="dark"] body { background-color: #0f172a; color: #e2e8f0; }
        [data-bs-theme="dark"] .card-modern { background-color: #1e293b; color: #f8fafc; }
        [data-bs-theme="dark"] .form-control, [data-bs-theme="dark"] .form-select { background-color: #334155; border-color: #475569; color: #fff; }
        
        /* Tabel */
        .table-custom th { 
            font-weight: 700; font-size: 0.8rem; color: #475569; background-color: #f1f5f9; 
            padding: 1rem 0.5rem; text-align: center !important; vertical-align: middle !important; 
            white-space: normal !important; border-bottom: 2px solid #e2e8f0;
        }
        [data-bs-theme="dark"] .table-custom th { background-color: #0f172a; color: #94a3b8; border-color: #334155; }
        [data-bs-theme="dark"] .table-custom td { border-color: #334155; }

        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
    </style>
</head>
<body>

    <?php include 'views/sidebar_menu.php'; ?>

    <div class="main-content">
        <?php include 'views/header_menu.php'; ?> 

        <div class="container-fluid px-4 mt-4">
            
            <div class="card card-modern mb-4">
                <div class="header-gradient">
                    <div class="header-pattern"></div>
                    <div class="position-relative">
                        <h4 class="fw-bold mb-1"><i class="bi bi-printer-fill me-2"></i>Pusat Laporan Arsip</h4>
                        <p class="mb-0 opacity-90">Filter dan cetak laporan arsip berdasarkan periode dan kategori.</p>
                    </div>
                </div>
                
                <div class="card-body p-4">
                    <form method="GET" action="index.php" class="row g-3 align-items-end" id="formLaporan">
                        <input type="hidden" name="page" id="pageType" value="laporan">
                        
                        <div class="col-md-2">
                            <label class="form-label text-muted">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" class="form-control" value="<?php echo $tgl_awal; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-muted">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?php echo $tgl_akhir; ?>" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted">Kategori Dokumen</label>
                            <select name="kategori" class="form-select">
                                <option value="">-- Semua Dokumen --</option>
                                <?php
                                $q_kat = mysqli_query($koneksi, "SELECT * FROM master_jenis_naskah ORDER BY nama_jenis ASC");
                                while($k = mysqli_fetch_assoc($q_kat)){
                                    $sel = ($kategori == $k['nama_jenis']) ? 'selected' : '';
                                    echo "<option value='".htmlspecialchars($k['nama_jenis'])."' $sel>".htmlspecialchars($k['nama_jenis'])."</option>";
                                }
                                ?>
                                <option value="Lainnya" <?php echo ($kategori == 'Lainnya') ? 'selected' : ''; ?> class="fw-bold text-primary">-- Arsip Lainnya --</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-muted">Klasifikasi</label>
                            <select name="kode_klas" class="form-select">
                                <option value="">-- Semua --</option>
                                <?php
                                $q_k = mysqli_query($koneksi, "SELECT * FROM klasifikasi_arsip ORDER BY kode ASC");
                                while($k = mysqli_fetch_assoc($q_k)){
                                    $sel = ($kode_klas == $k['kode']) ? 'selected' : '';
                                    echo "<option value='".$k['kode']."' $sel>".$k['kode']."</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted">Status Retensi</label>
                            <select name="status_retensi" class="form-select border-primary bg-primary bg-opacity-10 text-primary fw-bold">
                                <option value="">-- Semua --</option>
                                <option value="aktif" <?php echo ($status_retensi == 'aktif') ? 'selected' : ''; ?>>Aktif (Berlaku)</option>
                                <option value="inaktif" <?php echo ($status_retensi == 'inaktif') ? 'selected' : ''; ?>>Inaktif (Expired)</option>
                            </select>
                        </div>

                        <div class="col-12 mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <label class="fw-bold text-success small mb-0"><i class="bi bi-file-pdf me-1"></i> Orientasi Cetak:</label>
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input" type="radio" name="orientasi" id="optP" value="P" <?php echo (!isset($_GET['orientasi']) || $_GET['orientasi']=='P') ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="optP">Portrait</label>
                                </div>
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input" type="radio" name="orientasi" id="optL" value="L" <?php echo (isset($_GET['orientasi']) && $_GET['orientasi']=='L') ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="optL">Landscape</label>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <a href="index.php?page=laporan" class="btn btn-light border fw-bold px-3 shadow-sm" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                                <button type="submit" name="filter" value="true" onclick="document.getElementById('pageType').value='laporan'; document.getElementById('formLaporan').target='_self';" class="btn btn-primary fw-bold px-4 shadow-sm"><i class="bi bi-search me-1"></i> Preview</button>
                                <button type="submit" name="cetak" value="true" onclick="document.getElementById('pageType').value='cetak_laporan_arsip'; document.getElementById('formLaporan').target='_blank';" class="btn btn-danger fw-bold px-4 shadow-sm"><i class="bi bi-printer-fill me-1"></i> Cetak PDF</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if($show && $exec){ ?>
                <div class="card card-modern">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-secondary"><i class="bi bi-table me-2"></i>Hasil Preview Data</h6>
                        <span class="badge bg-primary rounded-pill px-3"><?php echo mysqli_num_rows($exec); ?> Dokumen</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-custom table-hover w-100 mb-0">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th>Nomor Surat</th>
                                        <th>Tanggal</th>
                                        <th>Perihal / Isi Ringkas</th>
                                        <?php if(empty($kategori) || $kategori == 'Administrasi Umum' || $kategori == 'Arsip Kepegawaian'){ ?><th>Kategori</th><?php } ?>
                                        <th class="text-center">Klasifikasi</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if(mysqli_num_rows($exec) > 0){
                                        $no=1;
                                        while($d = mysqli_fetch_assoc($exec)){
                                            $tgl = ($d['tgl_surat']!='0000-00-00') ? date('d/m/Y', strtotime($d['tgl_surat'])) : '-';
                                            $stat = ($d['status_retensi']=='aktif') 
                                                ? '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3">Aktif</span>' 
                                                : '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-3">Inaktif</span>';
                                            
                                            echo "<tr>";
                                            echo "<td class='text-center text-muted'>" . $no++ . "</td>"; 
                                            echo "<td><div class='fw-bold text-dark font-monospace small'>".htmlspecialchars($d['nomor_surat'])."</div></td>";
                                            echo "<td class='text-center small'>$tgl</td>";
                                            echo "<td>".htmlspecialchars($d['judul'])."</td>";
                                            
                                            if(empty($kategori) || $kategori == 'Administrasi Umum' || $kategori == 'Arsip Kepegawaian'){
                                                echo "<td class='text-center'><span class='badge ".getBadgeColor($d['kategori'])." rounded-pill border'>".$d['kategori']."</span></td>";
                                            }
                                            echo "<td class='text-center font-monospace small'>".(!empty($d['kode_klasifikasi']) ? $d['kode_klasifikasi'] : '-')."</td>";
                                            echo "<td class='text-center'>$stat</td>";
                                            echo "</tr>";
                                        }
                                    } else { 
                                        echo "<tr><td colspan='10' class='text-center py-5 text-muted'><i class='bi bi-inbox fs-1 d-block mb-2 opacity-25'></i>Tidak ada data yang sesuai filter.</td></tr>"; 
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include "views/footer.php"; ?>
</body>
</html>