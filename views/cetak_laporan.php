<?php
session_start();
include 'config/koneksi.php';
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
if(!in_array($_SESSION['role'], ['admin', 'kepegawaian'])){ echo "<script>alert('Akses Ditolak!'); window.close();</script>"; exit; }

$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Dapatkan data kop
$q_app = mysqli_query($koneksi, "SELECT * FROM app_settings LIMIT 1");
$app = mysqli_fetch_assoc($q_app);

// Data laporan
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
    ORDER BY p.jabatan ASC, p.nama_lengkap ASC
";
$result = mysqli_query($koneksi, $query);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Rekapitulasi Cuti - <?php echo $tahun; ?></title>
    <style>
        @page { size: landscape; margin: 1cm; }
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



    <div class="judul-laporan">
        <h3 class="bold">LAPORAN REKAPITULASI PENGAMBILAN CUTI PEGAWAI</h3>
        <p>PERIODE TAHUN <?php echo htmlspecialchars($tahun); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="3%">NO</th>
                <th width="15%">NAMA LENGKAP</th>
                <th width="10%">NIP</th>
                <th width="12%">JABATAN</th>
                <th width="10%">CUTI TAHUNAN DIAMBIL</th>
                <th width="10%">CUTI LAINNYA DIAMBIL</th>
                <th width="20%">RIWAYAT CUTI</th>
                <th width="10%">SISA KUOTA TAHUNAN</th>
                <th width="10%">KETERANGAN</th>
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
                    $riwayat = !empty($d['riwayat_cuti']) ? $d['riwayat_cuti'] : '-';
                    
                    $status = "Tidak Cuti";
                    if($t_diambil > 0 || $l_diambil > 0){
                        $status = "Cuti";
                    }
            ?>
            <tr>
                <td class="text-center"><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($d['nama_lengkap']); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($d['nip']); ?></td>
                <td><?php echo htmlspecialchars($d['jabatan']); ?></td>
                <td class="text-center"><?php echo ($t_diambil > 0) ? $t_diambil.' Hari' : '-'; ?></td>
                <td class="text-center"><?php echo ($l_diambil > 0) ? $l_diambil.' Hari' : '-'; ?></td>
                <td style="font-size: 9pt;"><?php echo $riwayat; ?></td>
                <td class="text-center"><?php echo $sisa; ?> Hari</td>
                <td class="text-center"><?php echo $status; ?></td>
            </tr>
            <?php 
                }
            } else {
                echo "<tr><td colspan='9' class='text-center'>Tidak ada data pegawai.</td></tr>";
            }
            ?>
        </tbody>
    </table>



    <script>
        // Otomatis buka dialog print saat halaman dimuat
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>