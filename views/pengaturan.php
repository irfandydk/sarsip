<?php
// File: sarsip/pengaturan.php
session_start();
include 'config/koneksi.php';

// 1. CEK AKSES ADMIN
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}
if($_SESSION['role'] != 'admin'){
    echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=dashboard';</script>"; exit;
}

// 2. LOGIKA UPDATE DATA
if(isset($_POST['simpan_pengaturan'])){
    // Sanitasi Input
    $app_name   = mysqli_real_escape_string($koneksi, $_POST['nama_aplikasi']);
    $instansi   = mysqli_real_escape_string($koneksi, $_POST['nama_instansi']);
    $unit       = mysqli_real_escape_string($koneksi, $_POST['nama_unit_kerja']);
    $alamat     = mysqli_real_escape_string($koneksi, $_POST['alamat_instansi']);
    
    // Sesuaikan dengan nama kolom di tabel Anda (email_instansi & telepon_instansi)
    $email      = mysqli_real_escape_string($koneksi, $_POST['email']);
    $telp       = mysqli_real_escape_string($koneksi, $_POST['telp_fax']);
    

    // Update Data Teks
    $sql = "UPDATE app_settings SET 
            nama_aplikasi='$app_name', 
            nama_instansi='$instansi', 
            nama_unit_kerja='$unit', 
            alamat_instansi='$alamat',
            email_instansi='$email',
            telepon_instansi='$telp'
            WHERE id=1";
            
    $update = mysqli_query($koneksi, $sql);

    // Pastikan folder assets ada
    if (!is_dir('assets')) { mkdir('assets', 0777, true); }

    // --- LOGIKA UPLOAD LOGO ---
    if(!empty($_FILES['logo']['name'])){
        $ext_allowed = array('png', 'jpg', 'jpeg');
        $filename = $_FILES['logo']['name'];
        $x = explode('.', $filename);
        $ekstensi = strtolower(end($x));
        
        if(in_array($ekstensi, $ext_allowed)){
            // Cek file lama (bisa di kolom 'logo' atau 'logo_path')
            $q_old = mysqli_query($koneksi, "SELECT logo, logo_path FROM app_settings WHERE id=1");
            $d_old = mysqli_fetch_assoc($q_old);
            
            // Hapus file lama jika ada
            if(!empty($d_old['logo']) && file_exists("assets/".$d_old['logo'])){
                unlink("assets/".$d_old['logo']);
            } elseif(!empty($d_old['logo_path']) && file_exists("assets/".$d_old['logo_path'])){
                unlink("assets/".$d_old['logo_path']);
            }

            // Upload Baru
            $new_name = "LOGO_APP_" . date('YmdHis') . "." . $ekstensi;
            if(move_uploaded_file($_FILES['logo']['tmp_name'], 'assets/'.$new_name)){
                // Update ke kolom 'logo' (Kita standar pakai kolom ini)
                mysqli_query($koneksi, "UPDATE app_settings SET logo='$new_name' WHERE id=1");
            }
        }
    }

    // --- LOGIKA UPLOAD KOP SURAT ---
    if(!empty($_FILES['kop_surat']['name'])){
        $ext_allowed = array('png', 'jpg', 'jpeg');
        $filename = $_FILES['kop_surat']['name'];
        $x = explode('.', $filename);
        $ekstensi = strtolower(end($x));
        
        if(in_array($ekstensi, $ext_allowed)){
            // Hapus Kop Lama
            $q_old = mysqli_query($koneksi, "SELECT kop_surat FROM app_settings WHERE id=1");
            $d_old = mysqli_fetch_assoc($q_old);
            if(!empty($d_old['kop_surat']) && file_exists("assets/".$d_old['kop_surat'])){
                unlink("assets/".$d_old['kop_surat']);
            }

            // Upload Baru
            $new_name = "KOP_INSTANSI_" . date('YmdHis') . "." . $ekstensi;
            if(move_uploaded_file($_FILES['kop_surat']['tmp_name'], 'assets/'.$new_name)){
                mysqli_query($koneksi, "UPDATE app_settings SET kop_surat='$new_name' WHERE id=1");
            }
        }
    }

    if($update){
        header("location:index.php?page=pengaturan&pesan=sukses");
    } else {
        header("location:index.php?page=pengaturan&pesan=gagal");
    }
    exit;
}

// 3. AMBIL DATA SAAT INI
$query = mysqli_query($koneksi, "SELECT * FROM app_settings WHERE id=1");
$data  = mysqli_fetch_assoc($query);

// Helper untuk Logo (Cek 'logo' dulu, kalau kosong cek 'logo_path')
$current_logo = !empty($data['logo']) ? $data['logo'] : ($data['logo_path'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - SARSIP</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="assets/theme.css">
    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"]; ?>');
    </script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden; }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #4361ee, #3f37c9)); color: #fff; padding: 2rem; position: relative; }
        .header-pattern { position: absolute; top: 0; right: 0; bottom: 0; left: 0; background-image: radial-gradient(circle at 100% 100%, rgba(255,255,255,0.2) 0%, transparent 20%); }
        
        .form-label { font-weight: 600; font-size: 0.9rem; color: #475569; }
        .preview-box { 
            width: 100%; min-height: 120px; border: 2px dashed #cbd5e1; border-radius: 8px; 
            padding: 10px; background: #f8fafc; display: flex; align-items: center; justify-content: center;
        }
        .preview-img { max-width: 100%; max-height: 150px; object-fit: contain; }

        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
    </style>
</head>
<body>
    
    <?php include 'views/sidebar_menu.php'; ?>

    <div class="main-content">
        <?php include 'views/header_menu.php'; ?>

        <div class="container-fluid mt-4">
            
            <form action="" method="POST" enctype="multipart/form-data" id="formSetting">
            <input type="hidden" name="simpan_pengaturan" value="1">

            <div class="row justify-content-center">
                
                <div class="col-lg-7 mb-4">
                    <div class="card card-modern h-100">
                        <div class="header-gradient">
                            <div class="header-pattern"></div>
                            <h4 class="fw-bold mb-1"><i class="bi bi-sliders me-2"></i>Pengaturan Umum</h4>
                            <p class="mb-0 opacity-75">Identitas aplikasi dan informasi instansi.</p>
                        </div>
                        <div class="card-body p-4">
                            
                            <h6 class="text-primary fw-bold mb-3 border-bottom pb-2">1. Identitas Aplikasi</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Nama Aplikasi</label>
                                    <input type="text" name="nama_aplikasi" class="form-control" value="<?php echo htmlspecialchars($data['nama_aplikasi'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nama Instansi</label>
                                    <input type="text" name="nama_instansi" class="form-control" value="<?php echo htmlspecialchars($data['nama_instansi'] ?? ''); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Unit Kerja (Default)</label>
                                    <input type="text" name="nama_unit_kerja" class="form-control" value="<?php echo htmlspecialchars($data['nama_unit_kerja'] ?? ''); ?>">
                                </div>
                            </div>

                            <h6 class="text-primary fw-bold mb-3 border-bottom pb-2">2. Kontak Instansi</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <label class="form-label">Alamat Lengkap</label>
                                    <textarea name="alamat_instansi" class="form-control" rows="2"><?php echo htmlspecialchars($data['alamat_instansi'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email Instansi</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($data['email_instansi'] ?? ''); ?>" placeholder="contoh@basarnas.go.id">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telpon / Fax</label>
                                    <input type="text" name="telp_fax" class="form-control" value="<?php echo htmlspecialchars($data['telepon_instansi'] ?? ''); ?>" placeholder="(021) 1234567">
                                </div>
                            </div>



                        </div>
                    </div>
                </div>

                <div class="col-lg-5 mb-4">
                    <div class="card card-modern h-100">
                        <div class="card-body p-4">
                            <h6 class="text-primary fw-bold mb-3 border-bottom pb-2"><i class="bi bi-images me-2"></i>Logo & Kop Surat</h6>

                            <div class="mb-4">
                                <label class="form-label">Logo Aplikasi</label>
                                <div class="preview-box mb-2">
                                    <?php 
                                        $logo_src = "assets/" . $current_logo;
                                        if(!empty($current_logo) && file_exists($logo_src)){
                                            echo '<img src="'.$logo_src.'?t='.time().'" class="preview-img" id="prevLogo">';
                                        } else {
                                            echo '<span class="text-muted small fst-italic" id="phLogo">Belum ada logo</span><img src="" class="preview-img d-none" id="prevLogo">';
                                        }
                                    ?>
                                </div>
                                <input type="file" name="logo" class="form-control form-control-sm" accept="image/*" onchange="previewFile(this, 'prevLogo', 'phLogo')">
                                <div class="form-text small">Tampil di Halaman Login & Sidebar.</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Kop Surat (Laporan)</label>
                                <div class="preview-box mb-2">
                                    <?php 
                                        $kop_src = "assets/" . ($data['kop_surat'] ?? '');
                                        if(!empty($data['kop_surat']) && file_exists($kop_src)){
                                            echo '<img src="'.$kop_src.'?t='.time().'" class="preview-img" id="prevKop">';
                                        } else {
                                            echo '<span class="text-muted small fst-italic" id="phKop">Belum ada kop surat</span><img src="" class="preview-img d-none" id="prevKop">';
                                        }
                                    ?>
                                </div>
                                <input type="file" name="kop_surat" class="form-control form-control-sm" accept="image/*" onchange="previewFile(this, 'prevKop', 'phKop')">
                                <div class="form-text small">Disarankan format Landscape (memanjang).</div>
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm py-2">
                                    <i class="bi bi-save me-2"></i>Simpan Pengaturan
                                </button>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
            </form>

        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi Preview Gambar
        function previewFile(input, imgId, phId){
            var file = input.files[0];
            if(file){
                var reader = new FileReader();
                reader.onload = function(){
                    var img = document.getElementById(imgId);
                    var ph = document.getElementById(phId);
                    img.src = reader.result;
                    img.classList.remove('d-none');
                    if(ph) ph.classList.add('d-none');
                }
                reader.readAsDataURL(file);
            }
        }

        // SweetAlert Notifikasi
        const urlParams = new URLSearchParams(window.location.search);
        const pesan = urlParams.get('pesan');
        if(pesan === 'sukses'){
            Swal.fire({ icon: 'success', title: 'Tersimpan!', text: 'Pengaturan berhasil diperbarui.', timer: 2000, showConfirmButton: false });
            window.history.replaceState(null, null, window.location.pathname);
        } else if(pesan === 'gagal'){
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menyimpan.' });
        }
    </script>
<?php include "views/footer.php"; ?>
</body>
</html>