<?php 
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$isAdmin = ($_SESSION['role'] == 'admin');

// Ambil Nomor Surat yang belum terpakai
$q_nomor = mysqli_query($koneksi, "SELECT * FROM penomoran_surat WHERE status_terpakai='belum' ORDER BY id_penomoran DESC");
$list_nomor = [];
while($r_n = mysqli_fetch_assoc($q_nomor)){ $list_nomor[] = $r_n; }

// Ambil Pejabat untuk penandatangan
$q_pejabat = mysqli_query($koneksi, "SELECT id_pejabat, nama_lengkap, nip, jabatan FROM pejabat WHERE is_active = 'yes' ORDER BY nama_lengkap ASC");
$list_pejabat = [];
while($r_p = mysqli_fetch_assoc($q_pejabat)){ $list_pejabat[] = $r_p; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Arsip - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Select2 CSS for better multiple select -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <link rel="stylesheet" href="assets/theme.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        .form-control:read-only { background-color: #f8fafc; }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Input Arsip Final</h4>
                <p class="text-muted mb-0">Upload dokumen fisik berdasarkan nomor surat yang telah di-generate.</p>
            </div>
            <a href="index.php?page=penomoran_surat" class="btn btn-outline-primary fw-bold rounded-pill shadow-sm px-4">
                <i class="bi bi-list-ol me-2"></i>Ke Penomoran
            </a>
        </div>

        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <form action="index.php?action=proses_dokumen" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="aksi" value="tambah">
                    <!-- id_penomoran will be captured here -->
                    
                    <!-- 1. PILIH NOMOR -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">1. Pilih Nomor Surat <span class="text-danger">*</span></label>
                        <select name="id_penomoran" id="selectPenomoran" class="form-select form-select-lg shadow-none border-primary bg-primary bg-opacity-10" required>
                            <option value="">-- Pilih dari Daftar Penomoran (Belum Terpakai) --</option>
                            <?php foreach($list_nomor as $n){ ?>
                                <option value="<?php echo $n['id_penomoran']; ?>" 
                                        data-nomor="<?php echo htmlspecialchars($n['nomor_surat']); ?>"
                                        data-tgl="<?php echo htmlspecialchars($n['tanggal']); ?>"
                                        data-kategori="<?php echo htmlspecialchars($n['kategori']); ?>"
                                        data-perihal="<?php echo htmlspecialchars($n['perihal']); ?>"
                                        data-kode="<?php echo htmlspecialchars($n['kode_klasifikasi']); ?>"
                                        data-tujuan="<?php echo htmlspecialchars($n['tujuan_surat']); ?>">
                                    <?php echo htmlspecialchars($n['nomor_surat']); ?> - <?php echo htmlspecialchars($n['perihal']); ?>
                                </option>
                            <?php } ?>
                        </select>
                        <div class="form-text">Jika nomor tidak ada, silakan buat dulu di menu Penomoran Surat.</div>
                    </div>
                    
                    <hr class="text-muted opacity-25 my-4">

                    <!-- 2. DATA OTOMATIS (READ ONLY) -->
                    <h6 class="fw-bold text-muted mb-3">Data Dokumen (Otomatis dari Penomoran)</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Nomor Surat</label>
                            <input type="text" name="nomor_surat" id="auto_nomor" class="form-control text-primary fw-bold" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal Surat</label>
                            <input type="text" name="tgl_surat" id="auto_tgl" class="form-control" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="kategori" id="auto_kategori" class="form-control" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kode Klasifikasi</label>
                            <input type="text" name="kode_klasifikasi" id="auto_kode" class="form-control" readonly required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Perihal (Judul)</label>
                            <input type="text" name="judul" id="auto_perihal" class="form-control" readonly required>
                        </div>
                        <div class="col-md-6" id="divAsal" style="display:none;">
                            <label class="form-label text-warning">Asal Surat (Input Manual)</label>
                            <input type="text" name="asal_surat" id="input_asal" class="form-control" placeholder="Dari mana surat ini berasal?">
                        </div>
                        <div class="col-md-6" id="divTujuan" style="display:none;">
                            <label class="form-label">Tujuan Surat</label>
                            <input type="text" name="tujuan_surat" id="auto_tujuan" class="form-control" readonly>
                        </div>
                    </div>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- 3. RETENSI, FILE, & TTD -->
                    <h6 class="fw-bold text-muted mb-3">Upload & Pengaturan Retensi</h6>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Waktu Retensi (Expired) <span class="text-danger">*</span></label>
                            <select name="waktu_retensi" class="form-select form-select-lg" required>
                                <option value="">-- Pilih Waktu Retensi --</option>
                                <option value="5 Tahun">5 Tahun</option>
                                <option value="10 Tahun">10 Tahun</option>
                                <option value="Permanen">Permanen</option>
                            </select>
                            <div class="form-text">Terhitung dari tanggal surat.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Upload File PDF (Maks 10MB) <span class="text-danger">*</span></label>
                            <input type="file" name="file_dokumen" class="form-control form-control-lg" accept=".pdf" required>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Penandatangan (QR Code) <span class="badge bg-secondary ms-2">Opsional</span></label>
                            <select name="pejabat_ttd[]" class="form-select select2-multiple" multiple="multiple" data-placeholder="Pilih Pejabat Penandatangan">
                                <?php foreach($list_pejabat as $p){ ?>
                                    <option value="<?php echo $p['id_pejabat']; ?>"><?php echo htmlspecialchars($p['nama_lengkap']); ?> (NIP. <?php echo htmlspecialchars($p['nip']); ?>)</option>
                                <?php } ?>
                            </select>
                            <div class="form-text">Pilih siapa saja yang perlu menandatangani dokumen ini. Mereka akan melihat dokumen ini di menu Tanda Tangan QR.</div>
                        </div>

                        <!-- Pemilik dan Visibility telah dipindahkan ke sistem otomatis -->
                    </div>

                    <div class="mt-5 d-flex gap-2">
                        <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm fw-bold"><i class="bi bi-save me-2"></i>Simpan Arsip</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2-multiple').select2({
            theme: "bootstrap-5",
            width: '100%',
            placeholder: "Pilih Pejabat Penandatangan",
            closeOnSelect: false,
            allowClear: true
        });

        $('#selectPenomoran').on('change', function(){
            var opt = $(this).find('option:selected');
            if(opt.val() != ""){
                $('#auto_nomor').val(opt.data('nomor'));
                $('#auto_tgl').val(opt.data('tgl'));
                $('#auto_kategori').val(opt.data('kategori'));
                $('#auto_perihal').val(opt.data('perihal'));
                $('#auto_kode').val(opt.data('kode'));
                $('#auto_tujuan').val(opt.data('tujuan'));

                var kat = opt.data('kategori').toLowerCase();
                
                // Jika surat masuk, butuh Asal
                if(kat.includes('masuk')){
                    $('#divAsal').show();
                    $('#input_asal').attr('required', true);
                } else {
                    $('#divAsal').hide();
                    $('#input_asal').attr('required', false);
                }

                if(kat.includes('keluar') || kat.includes('dinas')){
                    $('#divTujuan').show();
                } else {
                    $('#divTujuan').hide();
                }
            } else {
                $('#auto_nomor, #auto_tgl, #auto_kategori, #auto_perihal, #auto_kode, #auto_tujuan, #input_asal').val('');
                $('#divAsal, #divTujuan').hide();
                $('#input_asal').attr('required', false);
            }
        });
    });
</script>
</body>
</html>
