<?php
session_start();
include 'config/koneksi.php';
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if(!in_array($_SESSION['role'], ['admin', 'kepegawaian'])){ echo "<script>alert('Akses Ditolak! Hanya untuk bagian Kepegawaian.'); window.location='index.php?page=dashboard';</script>"; exit; }

$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Dapatkan data pegawai dan cuti yang diambil pada tahun yang dipilih
$query = "
    SELECT p.id_pegawai, p.nip, p.nama_lengkap, p.jabatan,
           COALESCE(s.sisa_n, 12) + COALESCE(s.sisa_n1, 0) + COALESCE(s.sisa_n2, 0) as sisa_tahunan,
           (SELECT SUM(total_hari) FROM cuti_permohonan cp 
            WHERE cp.id_pegawai = p.id_pegawai AND cp.status = 'approved' AND cp.id_jenis = 1 AND YEAR(cp.tgl_pengajuan) = '$tahun') as tahunan_diambil,
           (SELECT SUM(total_hari) FROM cuti_permohonan cp 
            WHERE cp.id_pegawai = p.id_pegawai AND cp.status = 'approved' AND cp.id_jenis != 1 AND YEAR(cp.tgl_pengajuan) = '$tahun') as lainnya_diambil,
           (SELECT GROUP_CONCAT(CONCAT('• ', j.nama_jenis, ' (', cp.total_hari, 'hr) : ', DATE_FORMAT(cp.tgl_mulai, '%d/%m/%y'), ' s/d ', DATE_FORMAT(cp.tgl_selesai, '%d/%m/%y')) SEPARATOR '<br>') 
            FROM cuti_permohonan cp 
            JOIN cuti_jenis j ON cp.id_jenis = j.id_jenis
            WHERE cp.id_pegawai = p.id_pegawai AND cp.status = 'approved' AND YEAR(cp.tgl_pengajuan) = '$tahun') as riwayat_cuti
    FROM pegawai p
    LEFT JOIN cuti_saldo s ON p.id_pegawai = s.id_pegawai AND s.periode_tahun = '$tahun'
    ORDER BY p.nama_lengkap ASC
";
$result = mysqli_query($koneksi, $query);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Cuti - SARSIP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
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
        
        .card-modern { background: var(--bg-card); border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); overflow: hidden; }
        .header-gradient { background: var(--role-gradient); padding: 2.5rem; color: white; border-radius: 20px 20px 0 0; position: relative; overflow: hidden; }
        .header-gradient::after { content: ''; position: absolute; top: -50%; right: -10%; width: 300px; height: 300px; background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%); border-radius: 50%; }
        
        .table-modern { margin-bottom: 0; border-collapse: separate; border-spacing: 0; }
        .table-modern thead th { background: var(--bg-card); color: var(--text-main); font-weight: 700; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; padding: 1.2rem 1rem; border-bottom: 2px solid var(--border-color); white-space: nowrap; }
        .table-modern tbody td { vertical-align: middle; padding: 1rem; font-size: 0.9rem; border-bottom: 1px solid var(--border-color); color: var(--text-muted); }
        .table-modern tbody tr:hover td { background-color: rgba(var(--role-primary-rgb), 0.02); }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?>

<div class="container-fluid px-0">
    <div class="card card-modern mb-4">
        <div class="header-gradient d-flex justify-content-between align-items-center">
            <div style="position: relative; z-index: 1;">
                <h3 class="fw-bold mb-1">Laporan Rekapitulasi Cuti</h3>
                <p class="mb-0 opacity-75">Daftar riwayat pengambilan dan sisa kuota cuti pegawai tahun <?php echo htmlspecialchars($tahun); ?></p>
            </div>
            <div class="d-flex gap-2" style="position: relative; z-index: 1;">
                <form action="" method="GET" class="d-flex gap-2">
                    <input type="hidden" name="page" value="laporan_cuti">
                    <select name="tahun" class="form-select border-0 shadow-sm rounded-pill" onchange="this.form.submit()">
                        <?php 
                        $thn_skr = date('Y');
                        for($i = $thn_skr-2; $i <= $thn_skr; $i++){
                            $sel = ($i == $tahun) ? 'selected' : '';
                            echo "<option value='$i' $sel>$i</option>";
                        }
                        ?>
                    </select>
                </form>
                <a href="index.php?page=cetak_laporan&tahun=<?php echo $tahun; ?>" target="_blank" class="btn btn-light fw-bold shadow-sm rounded-pill px-4 text-primary">
                    <i class="bi bi-printer me-2"></i>Cetak Laporan
                </a>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-modern table-hover" id="laporanTable">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>NIP / NAMA</th>
                            <th>JABATAN</th>
                            <th class="text-center">CUTI TAHUNAN<br>DIAMBIL</th>
                            <th class="text-center">CUTI LAINNYA<br>DIAMBIL</th>
                            <th>RIWAYAT CUTI (TGL DIAMBIL)</th>
                            <th class="text-center">SISA KUOTA<br>TAHUNAN</th>
                            <th class="text-center">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if(mysqli_num_rows($result) > 0){
                            while($d = mysqli_fetch_assoc($result)){
                                $t_diambil = (int)$d['tahunan_diambil'];
                                $l_diambil = (int)$d['lainnya_diambil'];
                                $sisa = (int)$d['sisa_tahunan'];
                                
                                $status = "Belum Mengambil Cuti";
                                $badge = "bg-secondary";
                                if($t_diambil > 0 || $l_diambil > 0){
                                    $status = "Sudah Mengambil Cuti";
                                    $badge = "bg-success";
                                }
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($d['nama_lengkap']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($d['nip']); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($d['jabatan']); ?></td>
                            <td class="text-center">
                                <?php if($t_diambil > 0): ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $t_diambil; ?> Hari</span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($l_diambil > 0): ?>
                                    <span class="badge bg-info rounded-pill text-dark"><?php echo $l_diambil; ?> Hari</span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if(!empty($d['riwayat_cuti'])): ?>
                                    <div class="small text-muted" style="line-height: 1.4; max-width: 250px;">
                                        <?php echo $d['riwayat_cuti']; ?>
                                    </div>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning text-dark rounded-pill"><?php echo $sisa; ?> Hari</span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo $badge; ?>"><?php echo $status; ?></span>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-4 text-muted'>Tidak ada data pegawai</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#laporanTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' },
        pageLength: 25
    });
});
</script>

</div>

<?php include 'views/footer.php'; ?>
</body>
</html>
