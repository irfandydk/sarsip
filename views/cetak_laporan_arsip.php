<?php
session_start();
include 'config/koneksi.php';
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }

$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');
$kategori       = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';
$kode_klas      = isset($_GET['kode_klas']) ? mysqli_real_escape_string($koneksi, $_GET['kode_klas']) : '';
$status_retensi = isset($_GET['status_retensi']) ? mysqli_real_escape_string($koneksi, $_GET['status_retensi']) : '';
$orientasi      = isset($_GET['orientasi']) ? $_GET['orientasi'] : 'P';

$page_orientasi = ($orientasi == 'L') ? 'landscape' : 'portrait';

// Dapatkan data kop
$q_app = mysqli_query($koneksi, "SELECT * FROM app_settings LIMIT 1");
$app = mysqli_fetch_assoc($q_app);

// Data laporan
$sql = "SELECT * FROM documents WHERE (tgl_surat BETWEEN '$tgl_awal' AND '$tgl_akhir')";

if(!empty($kategori)){
    if($kategori == 'Lainnya') {
        $sql .= " AND kategori NOT IN ('SK', 'Surat Perintah', 'Surat Pernyataan', 'Surat Keluar', 'Pengumuman') ";
    } else {
        $sql .= " AND kategori = '$kategori' "; 
    }
}
if(!empty($kode_klas)){
    $sql .= " AND kode_klasifikasi = '$kode_klas'";
}
if(!empty($status_retensi)){
    $sql .= " AND status_retensi = '$status_retensi'";
}
if($_SESSION['role'] != 'admin'){
    $id_user = $_SESSION['id_user'];
    $sql .= " AND (visibility = 'public' OR id_user = '$id_user')";
}
$sql .= " ORDER BY tgl_surat ASC";

$result = mysqli_query($koneksi, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Arsip</title>
    <style>
        @page { size: <?php echo $page_orientasi; ?>; margin: 1cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.3; color: #000; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 10pt; }
        th, td { border: 1px solid black; padding: 6px 8px; }
        th { background-color: #f3f4f6; text-align: center; }
        
        .header-kop { display: flex; align-items: center; justify-content: center; border-bottom: 3px solid black; padding-bottom: 15px; margin-bottom: 20px; }
        .header-kop img { height: 80px; margin-right: 20px; }
        .header-kop-text { text-align: center; }
        .header-kop-text h2 { margin: 0; font-size: 16pt; text-transform: uppercase; }
        .header-kop-text h3 { margin: 0; font-size: 14pt; }
        .header-kop-text p { margin: 0; font-size: 10pt; }
        
        .judul-laporan { text-align: center; margin-bottom: 20px; text-transform: uppercase; }
        .judul-laporan h3 { margin: 0; font-size: 14pt; }
        
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; margin: 0; }
        }
        
        .print-btn {
            position: fixed; top: 20px; right: 20px;
            padding: 10px 20px; background: #4361ee; color: white;
            border: none; border-radius: 5px; cursor: pointer;
            font-weight: bold; font-size: 12pt;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .print-btn:hover { background: #3f37c9; }
    </style>
</head>
<body>
    <button class="no-print print-btn" onclick="window.print()">🖨️ Cetak Laporan</button>

    <div class="header-kop">
        <?php 
            $kop_src = "assets/" . ($app['kop_surat'] ?? '');
            if(!empty($app['kop_surat']) && file_exists($kop_src)){
                echo '<img src="'.$kop_src.'" style="height:auto; max-height:100px; width:auto; max-width:100%; margin-right:0;">';
            } else {
        ?>
        <div class="header-kop-text">
            <h2><?php echo htmlspecialchars($app['nama_instansi'] ?? 'NAMA INSTANSI'); ?></h2>
            <h3><?php echo htmlspecialchars($app['nama_unit_kerja'] ?? ''); ?></h3>
            <p><?php echo htmlspecialchars($app['alamat_instansi'] ?? ''); ?></p>
            <p>Email: <?php echo htmlspecialchars($app['email_instansi'] ?? ''); ?> | Telp: <?php echo htmlspecialchars($app['telepon_instansi'] ?? ''); ?></p>
        </div>
        <?php } ?>
    </div>

    <div class="judul-laporan">
        <h3 class="bold">LAPORAN ARSIP DOKUMEN</h3>
        <p>PERIODE: <?php echo date('d/m/Y', strtotime($tgl_awal)); ?> S.D <?php echo date('d/m/Y', strtotime($tgl_akhir)); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="3%">NO</th>
                <th width="15%">NOMOR SURAT</th>
                <th width="10%">TANGGAL</th>
                <th width="25%">PERIHAL / JUDUL</th>
                <th width="15%">KATEGORI</th>
                <th width="10%">KLASIFIKASI</th>
                <th width="10%">STATUS</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            if(mysqli_num_rows($result) > 0){
                while($d = mysqli_fetch_assoc($result)){
                    $tgl = ($d['tgl_surat']!='0000-00-00') ? date('d/m/Y', strtotime($d['tgl_surat'])) : '-';
                    $stat = ($d['status_retensi']=='aktif') ? 'Aktif' : 'Inaktif';
            ?>
            <tr>
                <td class="text-center"><?php echo $no++; ?></td>
                <td class="text-center"><?php echo htmlspecialchars($d['nomor_surat']); ?></td>
                <td class="text-center"><?php echo $tgl; ?></td>
                <td><?php echo htmlspecialchars($d['judul']); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($d['kategori']); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($d['kode_klasifikasi']); ?></td>
                <td class="text-center"><?php echo $stat; ?></td>
            </tr>
            <?php 
                }
            } else {
                echo "<tr><td colspan='7' class='text-center'>Tidak ada data arsip.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>
