<?php
// File: sarsip/rekap_cuti.php
session_start();
include 'config/koneksi.php';

// Cek Login & Admin
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if($_SESSION['role'] != 'kepegawaian'){ 
    echo "<script>alert('Akses Ditolak! Hanya untuk bagian Kepegawaian.'); window.location='index.php?page=dashboard';</script>"; exit; 
}

$tahun_ini = date('Y');
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';

// QUERY DATA
$where = " WHERE 1=1 ";
if(!empty($cari)){
    $where .= " AND (p.nama_lengkap LIKE '%$cari%' OR p.nip LIKE '%$cari%') ";
}

$query = "SELECT p.id_pegawai, p.nama_lengkap, p.nip, p.jabatan, p.tmt_cpns,
          COALESCE(s.sisa_n, 12) as sisa_n, 
          COALESCE(s.sisa_n1, 0) as sisa_n1, 
          COALESCE(s.sisa_n2, 0) as sisa_n2,
          s.id_saldo
          FROM pegawai p 
          LEFT JOIN cuti_saldo s ON p.id_pegawai = s.id_pegawai AND s.periode_tahun = '$tahun_ini'
          $where
          ORDER BY p.nama_lengkap ASC";

$result = mysqli_query($koneksi, $query);

// Dapatkan rekap penggunaan cuti tahun ini
$q_terpakai = mysqli_query($koneksi, "
    SELECT id_pegawai, id_jenis, SUM(total_hari) as terpakai 
    FROM cuti_permohonan 
    WHERE status='approved' AND YEAR(tgl_mulai) = '$tahun_ini' 
    GROUP BY id_pegawai, id_jenis
");
$terpakai = [];
while($t = mysqli_fetch_assoc($q_terpakai)){
    $terpakai[$t['id_pegawai']][$t['id_jenis']] = $t['terpakai'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Kuota Cuti - SARSIP</title>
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
        :root { --bg-body: #f4f7fe; --bg-card: #fff; --text-main: #1e293b; --text-muted: #64748b; --border-color: #f1f5f9; }
        [data-bs-theme="dark"] { --bg-body: #0f172a; --bg-card: #1e293b; --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: rgba(255,255,255,0.08); }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-muted); transition: background-color 0.3s; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        
        .card-modern {
            border: 1px solid var(--border-color); border-radius: 16px;
            background: var(--bg-card); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); overflow: hidden;
            color: var(--text-main); transition: background-color 0.3s;
        }
        .header-gradient {
            background: var(--role-gradient, linear-gradient(135deg, #0d9488, #059669));
            color: #fff; padding: 2rem; position: relative;
        }
        .header-pattern {
            position: absolute; top: 0; right: 0; bottom: 0; left: 0;
            background-image: radial-gradient(circle at 100% 0%, rgba(255,255,255,0.2) 0%, transparent 20%);
        }
        
        .avatar-initial {
            width: 40px; height: 40px;
            background: #e2e8f0; color: #475569;
            border-radius: 10px; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 16px; margin-right: 15px;
            overflow: hidden;
        }
        .avatar-img { width: 100%; height: 100%; object-fit: cover; }

        /* Table Styling */
        .table-custom th { 
            font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; 
            color: #64748b; background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1rem;
            text-align: center;
        }
        .table-custom td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; text-align: center; color: #334155; }
        .table-custom td.text-start { text-align: left; }
        
        .badge-quota { font-size: 0.9rem; padding: 0.5em 0.8em; border-radius: 8px; width: 50px; display: inline-block;}

        /* ========= DARK MODE OPTIMIZATION ========= */
        [data-bs-theme="dark"] body { background-color: #0f172a; color: #e2e8f0; }
        [data-bs-theme="dark"] .card-modern { background-color: #1e293b; color: #f8fafc; }
        
        /* Text Colors Force Override */
        [data-bs-theme="dark"] .text-dark { color: #f8fafc !important; }
        [data-bs-theme="dark"] .text-muted { color: #94a3b8 !important; }
        [data-bs-theme="dark"] .bg-white { background-color: #1e293b !important; color: #f8fafc; }
        [data-bs-theme="dark"] .bg-light { background-color: #334155 !important; color: #f8fafc; border-color: #475569 !important; }
        
        /* Table Dark Mode */
        [data-bs-theme="dark"] .table-custom th { background-color: #0f172a; color: #94a3b8; border-color: #334155; }
        [data-bs-theme="dark"] .table-custom td { border-color: #334155; color: #f8fafc; }
        [data-bs-theme="dark"] .avatar-initial { background: #334155; color: #e2e8f0; }
        
        /* Form & Inputs */
        [data-bs-theme="dark"] .form-control { background-color: #334155; border-color: #475569; color: #fff; }
        [data-bs-theme="dark"] .form-control:read-only { background-color: #1e293b; color: #94a3b8; }
        [data-bs-theme="dark"] .input-group-text { background-color: #334155; border-color: #475569; color: #94a3b8; }
        
        /* Modal Dark Mode */
        [data-bs-theme="dark"] .modal-content { background-color: #1e293b; color: #f8fafc; border: 1px solid #475569; }
        [data-bs-theme="dark"] .modal-header { border-bottom-color: #334155; }
        [data-bs-theme="dark"] .modal-footer { border-top-color: #334155; }
        [data-bs-theme="dark"] .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        
        <div class="card card-modern">
            
            <div class="header-gradient">
                <div class="header-pattern"></div>
                <div class="d-flex justify-content-between align-items-center position-relative">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="bi bi-speedometer2 me-2"></i>Monitoring Kuota Cuti</h4>
                        <p class="mb-0 opacity-75">Tahun Periode: <strong><?php echo $tahun_ini; ?></strong></p>
                    </div>
                    <div class="d-none d-md-flex gap-3 small bg-white bg-opacity-10 p-2 rounded text-white">
                        <span class="d-flex align-items-center"><span class="badge bg-primary rounded-circle p-1 me-2"> </span> Tahun N</span>
                        <span class="d-flex align-items-center"><span class="badge bg-warning rounded-circle p-1 me-2"> </span> Tahun N-1</span>
                        <span class="d-flex align-items-center"><span class="badge bg-danger rounded-circle p-1 me-2"> </span> Tahun N-2</span>
                    </div>
                </div>
            </div>

            <div class="p-4 border-bottom bg-white">
                <div class="accordion mb-4" id="accordionBKN">
                    <div class="accordion-item border rounded-3 overflow-hidden">
                        <h2 class="accordion-header" id="headingBKN">
                            <button class="accordion-button collapsed fw-bold text-primary bg-primary bg-opacity-10" type="button" data-bs-toggle="collapse" data-bs-target="#collapseBKN">
                                <i class="bi bi-info-circle-fill me-2"></i> Panduan Manajemen Cuti (Peraturan BKN)
                            </button>
                        </h2>
                        <div id="collapseBKN" class="accordion-collapse collapse" data-bs-parent="#accordionBKN">
                            <div class="accordion-body text-muted small bg-light">
                                <ul class="mb-0 ps-3 list-unstyled">
                                    <li class="mb-2"><strong>Cuti Tahunan:</strong> Berhak jika masa kerja > 1 tahun. Kuota 12 hari/tahun. Sisa N-1 & N-2 dapat diakumulasi max 6 hari.</li>
                                    <li class="mb-2"><strong>Cuti Besar:</strong> Maksimal 3 bulan.
                                        <ul class="ps-3 mt-1 text-secondary">
                                            <li>Diambil sekaligus berturut-turut (tidak bisa dicicil).</li>
                                            <li>Harus mengajukan permohonan tertulis.</li>
                                            <li>Syarat: Bekerja minimal 5 tahun secara terus-menerus.</li>
                                            <li>Bisa diambil kembali setelah bekerja terus-menerus 5 tahun sejak cuti besar sebelumnya selesai (dikecualikan untuk ibadah haji pertama).</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2"><strong>Cuti Sakit:</strong> Maksimal 1 tahun, dapat diperpanjang 6 bulan.
                                        <ul class="ps-3 mt-1 text-secondary">
                                            <li>1–14 hari: Wajib melampirkan Surat Keterangan Dokter umum/spesialis.</li>
                                            <li>> 14 hari: Wajib melampirkan Surat Keterangan Dokter Pemerintah.</li>
                                            <li>Gugur kandungan diberikan maksimal 1,5 bulan.</li>
                                            <li>Langsung berlaku kembali setiap kali PNS jatuh sakit (dengan bukti SK Dokter yang sah).</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2"><strong>Cuti Melahirkan:</strong> Maksimal 3 bulan.
                                        <ul class="ps-3 mt-1 text-secondary">
                                            <li>Diajukan secara tertulis menjelang persalinan. Berlaku untuk kelahiran anak ke-1 sampai ke-3.</li>
                                            <li>Kelahiran anak ke-4 dan seterusnya menggunakan hak Cuti Besar.</li>
                                            <li>Dapat diperoleh lagi pada persalinan berikutnya, sepanjang masih untuk anak ke-1 hingga ke-3.</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2"><strong>Cuti Alasan Penting (CAP):</strong> Maksimal 1 bulan.
                                        <ul class="ps-3 mt-1 text-secondary">
                                            <li>Diajukan tertulis dengan dokumen pendukung.</li>
                                            <li>Keluarga inti sakit keras/meninggal, menikah, mendampingi istri melahirkan, bencana alam.</li>
                                            <li>Tidak ada masa tunggu (langsung reset). Bisa diambil kapan saja saat kondisi darurat.</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2"><strong>Cuti di Luar Tanggungan Negara (CLTN):</strong> Maksimal 3 tahun, bisa diperpanjang 1 tahun.
                                        <ul class="ps-3 mt-1 text-secondary">
                                            <li>Syarat: Bekerja minimal 5 tahun, alasan pribadi mendesak.</li>
                                            <li>Konsekuensi: Diberhentikan dari jabatan, tidak digaji, masa cuti tidak dihitung masa kerja.</li>
                                            <li>Dapat diajukan kembali jika aktif + alasan baru + pertimbangan teknis Kepala BKN.</li>
                                        </ul>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <form action="" method="GET" class="d-flex gap-2">
<input type="hidden" name="page" value="rekap_cuti">
                    <div class="input-group" style="max-width: 400px;">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="cari" class="form-control border-start-0 bg-light" placeholder="Cari Nama Pegawai / NIP..." value="<?php echo htmlspecialchars($cari); ?>">
                    </div>
                    <button class="btn btn-primary px-4 fw-bold" type="submit">Cari</button>
                    <?php if(!empty($cari)){ ?>
                        <a href="index.php?page=rekap_cuti" class="btn btn-outline-secondary d-flex align-items-center"><i class="bi bi-arrow-clockwise"></i></a>
                    <?php } ?>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-custom w-100 mb-0">
                    <thead>
                        <tr>
                            <th class="text-start ps-4">Pegawai</th>
                            <th>Sisa N-2</th>
                            <th>Sisa N-1</th>
                            <th>Sisa N</th>
                            <th>Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(mysqli_num_rows($result) > 0){
                            while($row = mysqli_fetch_assoc($result)){
                                $id_peg = $row['id_pegawai'];
                                $total = $row['sisa_n'] + $row['sisa_n1'] + $row['sisa_n2'];
                                $initial = strtoupper(substr($row['nama_lengkap'], 0, 1));
                                
                                $tpk_besar = isset($terpakai[$id_peg][2]) ? $terpakai[$id_peg][2] : 0;
                                $tpk_sakit = isset($terpakai[$id_peg][3]) ? $terpakai[$id_peg][3] : 0;
                                $tpk_melahirkan = isset($terpakai[$id_peg][4]) ? $terpakai[$id_peg][4] : 0;
                                $tpk_penting = isset($terpakai[$id_peg][5]) ? $terpakai[$id_peg][5] : 0;
                                
                                // Logic Foto Profil (pegawai doesn't have foto_path yet, keep simple)
                                $has_foto = false;
                                $img_src = "";
                        ?>
                        <tr>
                            <td class="text-start ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-initial flex-shrink-0">
                                        <?php if($has_foto){ ?>
                                            <img src="<?php echo $img_src; ?>" class="avatar-img" alt="Foto">
                                        <?php } else { echo $initial; } ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo $row['nama_lengkap']; ?></div>
                                        <div class="text-muted small"><?php echo $row['nip'] ? $row['nip'] : '-'; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge-quota bg-danger bg-opacity-10 text-danger fw-bold border border-danger border-opacity-25"><?php echo $row['sisa_n2']; ?></span></td>
                            <td><span class="badge-quota bg-warning bg-opacity-10 text-warning fw-bold border border-warning border-opacity-25"><?php echo $row['sisa_n1']; ?></span></td>
                            <td><span class="badge-quota bg-primary bg-opacity-10 text-primary fw-bold border border-primary border-opacity-25"><?php echo $row['sisa_n']; ?></span></td>
                            <td><span class="fw-bold fs-5 text-dark"><?php echo $total; ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-light border shadow-sm rounded-pill px-3 mb-1" 
                                        onclick="showHakCuti(
                                            '<?php echo addslashes($row['nama_lengkap']); ?>',
                                            '<?php echo $row['nip']; ?>',
                                            '<?php echo $row['tmt_cpns']; ?>',
                                            '<?php echo $row['sisa_n']; ?>',
                                            '<?php echo $row['sisa_n1']; ?>',
                                            '<?php echo $row['sisa_n2']; ?>',
                                            '<?php echo $tpk_besar; ?>',
                                            '<?php echo $tpk_sakit; ?>',
                                            '<?php echo $tpk_melahirkan; ?>',
                                            '<?php echo $tpk_penting; ?>'
                                        )">
                                    <i class="bi bi-info-circle text-info me-1"></i> Hak Cuti
                                </button>
                                <button type="button" class="btn btn-sm btn-light border shadow-sm rounded-pill px-3 mb-1" 
                                        onclick="editSaldo(
                                            '<?php echo $row['id_pegawai']; ?>', 
                                            '<?php echo addslashes($row['nama_lengkap']); ?>',
                                            '<?php echo $row['sisa_n']; ?>',
                                            '<?php echo $row['sisa_n1']; ?>',
                                            '<?php echo $row['sisa_n2']; ?>'
                                        )">
                                    <i class="bi bi-pencil-square text-primary me-1"></i> Koreksi
                                </button>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Data tidak ditemukan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card-footer bg-white border-top py-3 text-center text-muted small">
                <i class="bi bi-info-circle me-1"></i> Data saldo ini terpotong otomatis saat permohonan disetujui. Gunakan "Koreksi" hanya untuk penyesuaian manual.
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="modalKoreksi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-light border-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-fill me-2"></i>Koreksi Saldo Cuti</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="index.php?action=proses_cuti" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="update_saldo">
                    <input type="hidden" name="id_pegawai" id="edit_id_user">
                    
                    <div class="text-center mb-4">
                        <div class="avatar-initial mx-auto mb-2 bg-primary text-white" style="width: 50px; height: 50px; font-size: 20px;">
                            <i class="bi bi-person"></i>
                        </div>
                        <h6 class="fw-bold mb-0 text-dark" id="edit_nama">Nama Pegawai</h6>
                        <span class="badge bg-secondary rounded-pill mt-1">Periode <?php echo $tahun_ini; ?></span>
                    </div>

                    <div class="row g-3">
                        <div class="col-4">
                            <label class="form-label small fw-bold text-danger text-center w-100">Sisa N-2</label>
                            <input type="number" name="sisa_n2" id="edit_n2" class="form-control text-center fw-bold text-danger bg-danger bg-opacity-10 border-danger" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold text-warning text-center w-100">Sisa N-1</label>
                            <input type="number" name="sisa_n1" id="edit_n1" class="form-control text-center fw-bold text-warning bg-warning bg-opacity-10 border-warning" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold text-primary text-center w-100">Sisa N (Ini)</label>
                            <input type="number" name="sisa_n" id="edit_n" class="form-control text-center fw-bold text-primary bg-primary bg-opacity-10 border-primary" required>
                        </div>
                    </div>
                    <div class="form-text mt-3 text-center small text-muted">
                        Ubah angka sesuai data kepegawaian fisik.
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 justify-content-center bg-transparent">
                    <button type="button" class="btn btn-light rounded-pill px-4 border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Koreksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hak Cuti -->
<div class="modal fade" id="modalHakCuti" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-gradient bg-info text-white border-0">
                <h6 class="modal-title fw-bold text-white"><i class="bi bi-list-check me-2"></i>Detail Hak Cuti Pegawai</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-dark">
                <h6 class="fw-bold mb-0" id="hc_nama">-</h6>
                <p class="text-muted small mb-3">Masa Kerja: <span id="hc_mk" class="fw-bold text-primary">-</span></p>
                <div class="list-group list-group-flush border-top">
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div><i class="bi bi-calendar-check text-primary me-2"></i>Cuti Tahunan</div>
                        <span class="badge bg-primary rounded-pill" id="hc_tahunan">-</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div><i class="bi bi-star-fill text-warning me-2"></i>Cuti Besar</div>
                        <span class="badge bg-warning text-dark rounded-pill" id="hc_besar">-</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div><i class="bi bi-heart-pulse-fill text-danger me-2"></i>Cuti Sakit</div>
                        <span class="badge bg-danger rounded-pill" id="hc_sakit">-</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div><i class="bi bi-person-hearts text-success me-2"></i>Cuti Melahirkan</div>
                        <span class="badge bg-success rounded-pill" id="hc_melahirkan">-</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div><i class="bi bi-exclamation-triangle-fill text-secondary me-2"></i>Alasan Penting</div>
                        <span class="badge bg-secondary rounded-pill" id="hc_penting">-</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div><i class="bi bi-briefcase-fill text-dark me-2"></i>Cuti Diluar Tanggungan</div>
                        <span class="badge bg-dark rounded-pill" id="hc_cltn">-</span>
                    </div>
                </div>
                <div class="form-text mt-3 text-center small text-muted">
                    Berdasarkan Peraturan BKN terkait Hak Cuti PNS.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 pb-4 justify-content-center bg-transparent">
                <button type="button" class="btn btn-light rounded-pill px-4 border" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showHakCuti(nama, nip, tmt, n, n1, n2, tBesar, tSakit, tMelahirkan, tPenting) {
        document.getElementById('hc_nama').innerText = nama + " (NIP: " + (nip ? nip : '-') + ")";
        
        // Fallback NIP jika TMT kosong
        if((!tmt || tmt == '') && nip && nip.toString().replace(/[^0-9]/g, '').length >= 14) {
            var cleanNip = nip.toString().replace(/[^0-9]/g, '');
            var yyyymm = cleanNip.substring(8, 14);
            tmt = yyyymm.substring(0,4) + '-' + yyyymm.substring(4,6) + '-01';
        }
        
        var years = 0;
        var months = 0;
        if(tmt && tmt != '') {
            var tmtDate = new Date(tmt);
            var now = new Date();
            var diffTime = Math.abs(now - tmtDate);
            var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 
            years = Math.floor(diffDays / 365.25);
            months = Math.floor((diffDays % 365.25) / 30.44);
            document.getElementById('hc_mk').innerText = years + ' Tahun ' + months + ' Bulan';
        } else {
            document.getElementById('hc_mk').innerText = "Belum Ada TMT/NIP valid";
        }

        // Cuti Tahunan
        var sisaTahunan = (parseInt(n)||0) + (parseInt(n1)||0) + (parseInt(n2)||0);
        document.getElementById('hc_tahunan').innerText = years >= 1 ? sisaTahunan + " Hari Tersisa" : "Belum Berhak (< 1 thn)";
        
        // Cuti Besar (Max 3 bulan, diambil sekaligus)
        var statusBesar = "";
        if (years < 5) {
            statusBesar = "Belum Berhak (< 5 thn)";
        } else if (parseInt(tBesar) > 0) {
            statusBesar = "Sudah Digunakan";
        } else {
            statusBesar = "Tersedia (Max 3 Bln)";
        }
        document.getElementById('hc_besar').innerText = statusBesar;
        
        // Cuti Sakit (Max 365 days)
        var sisaSakit = 365 - (parseInt(tSakit)||0);
        document.getElementById('hc_sakit').innerText = sisaSakit > 0 ? sisaSakit + " Hari Tersisa" : "Habis";
        
        // Cuti Melahirkan (Max 90 days)
        var sisaMelahirkan = 90 - (parseInt(tMelahirkan)||0);
        document.getElementById('hc_melahirkan').innerText = sisaMelahirkan > 0 ? sisaMelahirkan + " Hari Tersisa" : "Habis";
        
        // Alasan Penting (Max 30 days)
        var sisaPenting = 30 - (parseInt(tPenting)||0);
        document.getElementById('hc_penting').innerText = sisaPenting > 0 ? sisaPenting + " Hari Tersisa" : "Habis";
        
        // CLTN
        document.getElementById('hc_cltn').innerText = years >= 5 ? "Berhak (Syarat berlaku)" : "Belum Berhak (< 5 thn)";

        var myModal = new bootstrap.Modal(document.getElementById('modalHakCuti'));
        myModal.show();
    }

    function editSaldo(id, nama, n, n1, n2) {
        document.getElementById('edit_id_user').value = id;
        document.getElementById('edit_nama').innerText = nama;
        document.getElementById('edit_n').value = n;
        document.getElementById('edit_n1').value = n1;
        document.getElementById('edit_n2').value = n2;
        
        var myModal = new bootstrap.Modal(document.getElementById('modalKoreksi'));
        myModal.show();
    }
</script>



<?php include "views/footer.php"; ?>
</body>
</html>