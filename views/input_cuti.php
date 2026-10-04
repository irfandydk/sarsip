<?php
// File: sarsip/input_cuti.php
session_start();
include 'config/koneksi.php';

// 1. Cek Login
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if($_SESSION['role'] != 'kepegawaian'){ 
    echo "<script>alert('Akses Ditolak! Hanya untuk bagian Kepegawaian.'); window.location='index.php?page=dashboard';</script>"; exit; 
}

$tahun_ini = date('Y');
$id_session = $_SESSION['id_user'];

// 2. Ambil Data Libur (Untuk JS)
$libur_array = [];
$q_libur = mysqli_query($koneksi, "SELECT tanggal FROM hari_libur");
while($r_lib = mysqli_fetch_assoc($q_libur)){ $libur_array[] = $r_lib['tanggal']; }
$json_libur = json_encode($libur_array);

// 3. Ambil Jenis Cuti
$q_jenis = mysqli_query($koneksi, "SELECT * FROM cuti_jenis ORDER BY nama_jenis ASC");

// 4. Ambil Data Pegawai
$query_peg = "SELECT p.id_pegawai, p.nama_lengkap, p.nip, p.tmt_cpns, 
              COALESCE(s.sisa_n, 12) as n, COALESCE(s.sisa_n1, 0) as n1, COALESCE(s.sisa_n2, 0) as n2
              FROM pegawai p 
              LEFT JOIN cuti_saldo s ON p.id_pegawai = s.id_pegawai AND s.periode_tahun = '$tahun_ini'
              ORDER BY p.nama_lengkap ASC";
$q_pegawai = mysqli_query($koneksi, $query_peg);

// 5. Ambil Data Pejabat Penandatangan
$q_pejabat = mysqli_query($koneksi, "SELECT id_pejabat, nama_lengkap, jabatan FROM pejabat WHERE is_active='yes' ORDER BY nama_lengkap ASC");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Cuti - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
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
        :root { --bg-body: #f4f7fe; --bg-card: #fff; --text-main: #1e293b; --text-muted: #64748b; --border-color: #f1f5f9; }
        [data-bs-theme="dark"] { --bg-body: #0f172a; --bg-card: #1e293b; --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: rgba(255,255,255,0.08); }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-muted); }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        
        .card-modern { border: 1px solid var(--border-color); border-radius: 16px; background: var(--bg-card); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); color: var(--text-main); }
        .header-gradient { background: var(--role-gradient, linear-gradient(135deg, #0d9488, #059669)); color: #fff; padding: 2rem; border-radius: 16px 16px 0 0; }
        .form-control, .form-select { border-radius: 8px; padding: 0.6rem 1rem; border-color: var(--border-color); }
        .form-control:focus, .form-select:focus { border-color: var(--role-primary, #0d9488); box-shadow: 0 0 0 0.25rem rgba(var(--role-primary-rgb, 13, 148, 136), 0.15); }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?>

    <div class="container-fluid px-0">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="card card-modern mb-4">
                    <div class="header-gradient">
                        <h3 class="fw-bold mb-1">Form Permohonan Cuti</h3>
                        <p class="mb-0 opacity-75">Isi data permohonan cuti pegawai dengan benar.</p>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        <form id="formCuti" action="index.php?action=proses_cuti" method="POST">
                            <input type="hidden" name="aksi" value="tambah">

<?php
// Auto Generate Nomor Surat
$romawi_bulan = array(1=>"I", 2=>"II", 3=>"III", 4=>"IV", 5=>"V", 6=>"VI", 7=>"VII", 8=>"VIII", 9=>"IX", 10=>"X", 11=>"XI", 12=>"XII");
$bulan_ini = date('n');
$tahun_sekarang = date('Y');

$q_urut = mysqli_query($koneksi, "SELECT MAX(CAST(SUBSTRING_INDEX(nomor_surat, '/', 1) AS UNSIGNED)) as max_num FROM cuti_permohonan WHERE YEAR(tgl_pengajuan) = '$tahun_sekarang'");
$d_urut = mysqli_fetch_assoc($q_urut);
$urutan = ($d_urut['max_num'] ? $d_urut['max_num'] : 0) + 1;

// Format: 001/KP.05.02/VII/SAR KDI-2026
$auto_nomor = str_pad($urutan, 3, "0", STR_PAD_LEFT) . "/KP.05.02/" . $romawi_bulan[$bulan_ini] . "/SAR KDI-" . $tahun_sekarang;
?>

                            <div class="mb-4">
                                <label class="form-label fw-bold text-primary">Nomor Surat / SIC</label>
                                <input type="text" name="nomor_surat" class="form-control" value="<?php echo $auto_nomor; ?>" readonly required>
                                <div class="form-text small">Nomor : SIC akan ditambahkan otomatis saat cetak dokumen.</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold text-primary">Pilih Pegawai</label>
                                <select name="id_pegawai" id="selectPegawai" class="form-select" required>
                                    <option value="">-- Cari Nama Pegawai --</option>
                                    <?php while($p = mysqli_fetch_assoc($q_pegawai)){ 
                                        $total = $p['n'] + $p['n1'] + $p['n2'];
                                    ?>
                                        <option value="<?php echo $p['id_pegawai']; ?>" data-nip="<?php echo $p['nip']; ?>" data-tmt="<?php echo $p['tmt_cpns']; ?>" data-sisa="<?php echo $total; ?>">
                                            <?php echo $p['nama_lengkap']; ?> (NIP: <?php echo $p['nip']; ?>) - Sisa Kuota: <?php echo $total; ?> Hari
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Masa Kerja (Terhitung Otomatis)</label>
                                <input type="text" id="masaKerja" class="form-control bg-light" placeholder="Pilih Pegawai Dulu" readonly>
                                <input type="hidden" id="masaKerjaTahun" name="masa_kerja_tahun" value="0">
                            </div>

                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-bold">Jenis Cuti</label>
                                    <select name="id_jenis" id="jenisCuti" class="form-select" onchange="hitungHariKerja()" required>
                                        <option value="">-- Pilih Jenis --</option>
                                        <?php while($j = mysqli_fetch_assoc($q_jenis)){ ?>
                                            <option value="<?php echo $j['id_jenis']; ?>" data-potong="<?php echo $j['kuota_default']; ?>">
                                                <?php echo $j['nama_jenis']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Tanggal Mulai</label>
                                    <input type="date" name="tgl_mulai" id="tgl_mulai" class="form-control" onchange="hitungHariKerja()" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">Tanggal Selesai</label>
                                    <input type="date" name="tgl_selesai" id="tgl_selesai" class="form-control" onchange="hitungHariKerja()" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold text-success">Total Hari Kerja</label>
                                    <input type="number" name="total_hari" id="total_hari" class="form-control fw-bold text-success bg-light" readonly required>
                                    <div class="form-text small" id="infoHitungan">Otomatis melewati hari libur.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Alasan / Keperluan</label>
                                <textarea name="alasan" class="form-control" rows="2" placeholder="Contoh: Acara Keluarga di Bandung" required></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Alamat Selama Cuti</label>
                                <textarea name="alamat" class="form-control" rows="2" placeholder="Contoh: Jl. Sudirman No. 123, Kendari" required></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold text-primary">Atasan Langsung</label>
                                    <select name="id_atasan" class="form-select" required>
                                        <option value="">-- Pilih Atasan Langsung --</option>
                                        <?php 
                                        mysqli_data_seek($q_pejabat, 0); // Reset pointer
                                        while($pj = mysqli_fetch_assoc($q_pejabat)){ ?>
                                            <option value="<?php echo $pj['id_pejabat']; ?>">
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
                                        while($pj = mysqli_fetch_assoc($q_pejabat)){ ?>
                                            <option value="<?php echo $pj['id_pejabat']; ?>">
                                                <?php echo $pj['nama_lengkap']; ?> - <?php echo $pj['jabatan']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                <a href="index.php?page=riwayat_cuti" class="btn btn-light px-4 border">Batal</a>
                                <button type="button" onclick="confirmSubmit()" class="btn btn-primary px-4 fw-bold shadow-sm">
                                    <i class="bi bi-send-fill me-1"></i> Simpan Permohonan
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const daftarLibur = <?php echo $json_libur; ?>; 
    
    $(document).ready(function() {
        $('#selectPegawai').select2({ theme: 'bootstrap-5', width: '100%' }); 
        $('#selectPejabat').select2({ theme: 'bootstrap-5', width: '100%' }); 
        
        $('#selectPegawai').on('change', function() {
            var selected = $(this).find('option:selected');
            var tmt = selected.data('tmt');
            var nip = selected.data('nip');
            
            // Fallback NIP jika TMT kosong
            if((!tmt || tmt == '') && nip && nip.toString().replace(/[^0-9]/g, '').length >= 14) {
                var cleanNip = nip.toString().replace(/[^0-9]/g, '');
                var yyyymm = cleanNip.substring(8, 14);
                tmt = yyyymm.substring(0,4) + '-' + yyyymm.substring(4,6) + '-01';
            }
            
            if(tmt && tmt != '') {
                var tmtDate = new Date(tmt);
                var now = new Date();
                var diffTime = Math.abs(now - tmtDate);
                var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 
                var years = Math.floor(diffDays / 365.25);
                var months = Math.floor((diffDays % 365.25) / 30.44);
                
                $('#masaKerja').val(years + ' Tahun ' + months + ' Bulan');
                $('#masaKerjaTahun').val(years);
            } else {
                $('#masaKerja').val('-');
                $('#masaKerjaTahun').val(0);
            }
        });

        $('#jenisCuti').on('change', function() {
            var jenisText = $(this).find('option:selected').text().toLowerCase();
            var mkTahun = parseInt($('#masaKerjaTahun').val()) || 0;
            var nipSelected = $('#selectPegawai').val();
            
            if(!nipSelected) {
                Swal.fire('Oops', 'Silakan pilih pegawai terlebih dahulu!', 'warning');
                $(this).val('');
                return;
            }

            // Validasi Peraturan BKN
            if(jenisText.includes('besar')) {
                if(mkTahun < 5) {
                    Swal.fire('Tidak Memenuhi Syarat', 'Cuti Besar hanya untuk PNS dengan masa kerja minimal 5 tahun terus-menerus.', 'error');
                    $(this).val('');
                } else {
                    Swal.fire('Informasi Cuti Besar', 'Cuti Besar maksimal 3 bulan dan harus diambil sekaligus berturut-turut (tidak bisa dicicil).', 'info');
                }
            } else if(jenisText.includes('di luar tanggungan')) {
                if(mkTahun < 5) {
                    Swal.fire('Tidak Memenuhi Syarat', 'Cuti di Luar Tanggungan Negara mensyaratkan masa kerja minimal 5 tahun.', 'error');
                    $(this).val('');
                } else {
                    Swal.fire('Perhatian CLTN', 'CLTN mengakibatkan PNS diberhentikan dari jabatan, tidak digaji, dan masa cuti tidak dihitung sebagai masa kerja.', 'warning');
                }
            } else if(jenisText.includes('tahunan')) {
                if(mkTahun < 1) {
                    Swal.fire('Tidak Memenuhi Syarat', 'Cuti Tahunan mensyaratkan masa kerja minimal 1 tahun.', 'error');
                    $(this).val('');
                }
            } else if(jenisText.includes('melahirkan')) {
                Swal.fire('Informasi Cuti Melahirkan', 'Cuti Melahirkan maksimal 3 bulan, berlaku untuk anak ke-1 hingga ke-3. Untuk persalinan anak ke-4 dan seterusnya wajib menggunakan Cuti Besar.', 'info');
            } else if(jenisText.includes('sakit')) {
                Swal.fire('Syarat Cuti Sakit', 'Sakit 1-14 hari wajib melampirkan SK Dokter biasa. Sakit lebih dari 14 hari WAJIB melampirkan SK Dokter Pemerintah.', 'info');
            } else if(jenisText.includes('alasan penting')) {
                Swal.fire('Syarat Cuti Alasan Penting', 'Maksimal 1 bulan. Wajib melampirkan bukti/dokumen pendukung (keluarga sakit keras/meninggal, menikah, mendampingi istri melahirkan, bencana alam).', 'info');
            }
        });
    });

    function hitungHariKerja() {
        var startVal = document.getElementById("tgl_mulai").value;
        var endVal = document.getElementById("tgl_selesai").value;
        
        if (startVal && endVal) {
            var startDate = new Date(startVal);
            var endDate = new Date(endVal);
            
            if (endDate < startDate) {
                document.getElementById("total_hari").value = 0;
                document.getElementById("infoHitungan").innerHTML = "<span class='text-danger'>Tanggal Selesai salah!</span>";
                return;
            }

            var totalDays = 0;
            var currentDate = new Date(startDate);

            while (currentDate <= endDate) {
                var day = currentDate.getDay(); 
                var y = currentDate.getFullYear();
                var m = String(currentDate.getMonth() + 1).padStart(2, '0');
                var d = String(currentDate.getDate()).padStart(2, '0');
                var str = y + '-' + m + '-' + d;

                if (day !== 6 && day !== 0 && !daftarLibur.includes(str)) {
                    totalDays++;
                }
                currentDate.setDate(currentDate.getDate() + 1);
            }

            document.getElementById("total_hari").value = totalDays;
            if(totalDays === 0){
                document.getElementById("infoHitungan").innerText = "0 Hari (Karena kena Libur/Weekend)";
            } else {
                document.getElementById("infoHitungan").innerText = totalDays + " Hari Kerja Efektif";
            }
        }
    }

    function confirmSubmit() {
        var peg = document.getElementById("selectPegawai").value;
        var tgl1 = document.getElementById("tgl_mulai").value;
        var tgl2 = document.getElementById("tgl_selesai").value;
        var total = document.getElementById("total_hari").value;

        if(!peg || !tgl1 || !tgl2 || total == 0) {
            Swal.fire('Data Belum Lengkap', 'Pastikan semua field terisi dan total hari > 0', 'error');
            return;
        }

        Swal.fire({
            title: 'Kirim Permohonan?',
            text: "Pastikan data tanggal sudah benar.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('formCuti').submit();
            }
        })
    }
</script>



<?php include "views/footer.php"; ?>
</body>
</html>
