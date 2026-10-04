<?php
// File: sarsip/edit_cuti.php
session_start();
include 'config/koneksi.php';

// 1. Cek Login
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }

// 2. Ambil ID & Validasi
$id_cuti = isset($_GET['id']) ? $_GET['id'] : '';
$q = mysqli_query($koneksi, "SELECT c.*, p.nama_lengkap, p.nip 
                             FROM cuti_permohonan c 
                             JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
                             WHERE c.id_cuti='$id_cuti'");
$data = mysqli_fetch_assoc($q);

if(!$data){ echo "<script>alert('Data tidak ditemukan!'); window.location='index.php?page=riwayat_cuti';</script>"; exit; }

// 3. Cek Hak Akses (Hanya Kepegawaian)
if($_SESSION['role'] != 'kepegawaian'){
    echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=riwayat_cuti';</script>"; exit;
}

// 4. Data Pendukung (Libur & Jenis Cuti)
$libur_array = [];
$q_libur = mysqli_query($koneksi, "SELECT tanggal FROM hari_libur");
while($r_lib = mysqli_fetch_assoc($q_libur)){ $libur_array[] = $r_lib['tanggal']; }
$json_libur = json_encode($libur_array);

$q_jenis = mysqli_query($koneksi, "SELECT * FROM cuti_jenis ORDER BY nama_jenis ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Permohonan Cuti - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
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
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        
        .card-modern {
            border: none; border-radius: 16px;
            background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05);
        }
        .header-gradient {
            background: var(--role-gradient, linear-gradient(135deg, #0d9488, #059669));
            color: #fff; padding: 2rem; border-radius: 16px 16px 0 0;
            position: relative; overflow: hidden;
        }
        .header-pattern {
            position: absolute; top: 0; right: 0; bottom: 0; left: 0;
            background-image: radial-gradient(circle at 100% 100%, rgba(255,255,255,0.2) 0%, transparent 20%);
        }
        
        [data-bs-theme="dark"] .card-modern { background: #1e293b; color: #f8fafc; }
        [data-bs-theme="dark"] .form-control, [data-bs-theme="dark"] .form-select { 
            background-color: #334155; border-color: #475569; color: #f8fafc; 
        }
        [data-bs-theme="dark"] .form-control:read-only { background-color: #1e293b; }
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
                        <h4 class="fw-bold mb-1"><i class="bi bi-pencil-square me-2"></i>Edit Permohonan Cuti</h4>
                        <p class="mb-0 opacity-75">Perbarui data tanggal atau lampiran bukti cuti.</p>
                    </div>

                    <div class="card-body p-4">
                        <form id="formEdit" action="index.php?action=proses_cuti" method="POST">
                            <input type="hidden" name="aksi" value="update">
                            <input type="hidden" name="id_cuti" value="<?php echo $data['id_cuti']; ?>">
                            <input type="hidden" name="id_pegawai" value="<?php echo $data['id_pegawai']; ?>">
                            
                            <input type="hidden" name="total_hari_lama" value="<?php echo $data['total_hari']; ?>">
                            <input type="hidden" name="id_jenis_lama" value="<?php echo $data['id_jenis']; ?>">

                            <div class="mb-4 p-3 rounded-3 bg-light border border-dashed">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                    <div>
                                        <label class="small text-muted fw-bold text-uppercase">Nama Pegawai</label>
                                        <div class="fw-bold text-dark"><?php echo $data['nama_lengkap']; ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-bold">Jenis Cuti</label>
                                    <select name="id_jenis" id="jenisCuti" class="form-select" onchange="hitungHariKerja()" required>
                                        <?php while($j = mysqli_fetch_assoc($q_jenis)){ 
                                            $sel = ($j['id_jenis'] == $data['id_jenis']) ? 'selected' : '';
                                        ?>
                                            <option value="<?php echo $j['id_jenis']; ?>" data-potong="<?php echo $j['kuota_default']; ?>" <?php echo $sel; ?>>
                                                <?php echo $j['nama_jenis']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Tanggal Mulai</label>
                                    <input type="date" name="tgl_mulai" id="tgl_mulai" class="form-control" value="<?php echo $data['tgl_mulai']; ?>" onchange="hitungHariKerja()" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Tanggal Selesai</label>
                                    <input type="date" name="tgl_selesai" id="tgl_selesai" class="form-control" value="<?php echo $data['tgl_selesai']; ?>" onchange="hitungHariKerja()" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold text-primary">Total Hari (Baru)</label>
                                    <input type="number" name="total_hari" id="total_hari" class="form-control fw-bold text-primary" value="<?php echo $data['total_hari']; ?>" readonly>
                                    <div class="form-text small" id="infoHitungan">Sabtu, Minggu & Libur Nasional dilewati.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Alasan Cuti</label>
                                <textarea name="alasan" class="form-control" rows="2" required><?php echo htmlspecialchars($data['alasan']); ?></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Alamat Selama Cuti</label>
                                <textarea name="alamat" class="form-control" rows="2" required><?php echo htmlspecialchars($data['alamat_selama_cuti']); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold text-primary">Atasan Langsung</label>
                                    <select name="id_atasan" class="form-select" required>
                                        <option value="">-- Pilih Atasan Langsung --</option>
                                        <?php 
                                        $q_pejabat = mysqli_query($koneksi, "SELECT * FROM pejabat WHERE is_active='yes' ORDER BY nama_lengkap ASC");
                                        while($pj = mysqli_fetch_assoc($q_pejabat)){ 
                                            $sel = ($pj['id_pejabat'] == $data['id_atasan']) ? 'selected' : '';
                                        ?>
                                            <option value="<?php echo $pj['id_pejabat']; ?>" <?php echo $sel; ?>>
                                                <?php echo $pj['nama_lengkap']; ?> - <?php echo $pj['jabatan']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold text-primary">Pejabat Penandatangan</label>
                                    <select name="id_pejabat" class="form-select" required>
                                        <option value="">-- Pilih Pejabat --</option>
                                        <?php 
                                        mysqli_data_seek($q_pejabat, 0); // Reset pointer
                                        while($pj = mysqli_fetch_assoc($q_pejabat)){ 
                                            $sel = ($pj['id_pejabat'] == $data['id_pejabat']) ? 'selected' : '';
                                        ?>
                                            <option value="<?php echo $pj['id_pejabat']; ?>" <?php echo $sel; ?>>
                                                <?php echo $pj['nama_lengkap']; ?> - <?php echo $pj['jabatan']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between border-top pt-4">
                                <a href="index.php?page=riwayat_cuti" class="btn btn-light px-4 border">Kembali</a>
                                <button type="button" onclick="confirmUpdate()" class="btn btn-warning px-4 fw-bold shadow-sm">
                                    <i class="bi bi-arrow-repeat me-1"></i> Update & Hitung Ulang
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
<script>
    // DATA LIBUR DARI PHP
    const daftarLibur = <?php echo $json_libur; ?>;

    // JALANKAN HITUNGAN SAAT LOAD AGAR SINKRON
    document.addEventListener("DOMContentLoaded", function(){
        hitungHariKerja();
    });

    function hitungHariKerja() {
        var startVal = document.getElementById("tgl_mulai").value;
        var endVal = document.getElementById("tgl_selesai").value;
        
        if (startVal && endVal) {
            var startDate = new Date(startVal);
            var endDate = new Date(endVal);
            
            // Validasi Tanggal Terbalik
            if (endDate < startDate) {
                document.getElementById("total_hari").value = 0;
                document.getElementById("infoHitungan").innerHTML = "<span class='text-danger'>Tanggal Selesai tidak boleh sebelum Tanggal Mulai!</span>";
                return;
            }

            var totalDays = 0;
            var currentDate = new Date(startDate);

            while (currentDate <= endDate) {
                var day = currentDate.getDay(); // 0=Minggu, 6=Sabtu
                
                // Format ke YYYY-MM-DD
                var y = currentDate.getFullYear();
                var m = String(currentDate.getMonth() + 1).padStart(2, '0');
                var d = String(currentDate.getDate()).padStart(2, '0');
                var strDate = y + '-' + m + '-' + d;

                // Cek Weekend & Libur Nasional
                if (day !== 6 && day !== 0 && !daftarLibur.includes(strDate)) {
                    totalDays++;
                }
                
                currentDate.setDate(currentDate.getDate() + 1);
            }

            document.getElementById("total_hari").value = totalDays;
            
            if(totalDays === 0){
                document.getElementById("infoHitungan").innerText = "0 Hari (Karena kena Libur/Weekend)";
            } else {
                document.getElementById("infoHitungan").innerText = "Total " + totalDays + " Hari Kerja Efektif";
            }
        }
    }

    function confirmUpdate() {
        Swal.fire({
            title: 'Update Data Cuti?',
            text: "Kuota cuti akan dihitung ulang berdasarkan tanggal baru.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107', // Warning color
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Update!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('formEdit').submit();
            }
        })
    }
</script>

<?php include "views/footer.php"; ?>
</body>
</html>