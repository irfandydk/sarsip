<?php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$q = mysqli_query($koneksi, "SELECT c.*, j.nama_jenis, p.nama_lengkap, p.nip, p.jabatan, p.unit_kerja, p.no_hp, p.tmt_cpns,
                                    pj.nama_lengkap as nama_pejabat, pj.nip as nip_pejabat, pj.jabatan as jabatan_pejabat,
                                    at.nama_lengkap as nama_atasan, at.nip as nip_atasan, at.jabatan as jabatan_atasan
                             FROM cuti_permohonan c 
                             JOIN cuti_jenis j ON c.id_jenis = j.id_jenis 
                             JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
                             LEFT JOIN pejabat pj ON c.id_pejabat = pj.id_pejabat
                             LEFT JOIN pejabat at ON c.id_atasan = at.id_pejabat
                             WHERE c.id_cuti = '$id'");
$d = mysqli_fetch_assoc($q);

if(!$d){
    die("Data Cuti tidak ditemukan!");
}

$q_app = mysqli_query($koneksi, "SELECT * FROM app_settings LIMIT 1");
$app = mysqli_fetch_assoc($q_app);

$id_pegawai = $d['id_pegawai'];
$tahun_ini = date('Y');
$q_saldo = mysqli_query($koneksi, "SELECT * FROM cuti_saldo WHERE id_pegawai='$id_pegawai' AND periode_tahun='$tahun_ini'");
$saldo = mysqli_fetch_assoc($q_saldo);
if(!$saldo){
    $saldo = ['sisa_n'=>12, 'sisa_n1'=>0, 'sisa_n2'=>0];
}

$kota_instansi = "Kendari";
// Extract city from alamat_instansi if possible, default to Kendari

// -----------------------------------------
// TMT CPNS / Masa Kerja Logic
// -----------------------------------------
$tmt_date = $d['tmt_cpns'];
// Fallback: If empty, try extracting from NIP (index 8 to 13 = YYYYMM)
if(empty($tmt_date) && !empty($d['nip']) && strlen(preg_replace('/[^0-9]/', '', $d['nip'])) >= 14) {
    $clean_nip = preg_replace('/[^0-9]/', '', $d['nip']);
    $yyyymm = substr($clean_nip, 8, 6);
    $tmt_date = substr($yyyymm, 0, 4) . '-' . substr($yyyymm, 4, 2) . '-01';
}

$masa_kerja_str = "-";
if(!empty($tmt_date)) {
    try {
        $tmt = new DateTime($tmt_date);
        $now = new DateTime($d['tgl_pengajuan']);
        $diff = $tmt->diff($now);
        $masa_kerja_str = str_pad($diff->y, 2, '0', STR_PAD_LEFT) . " Tahun " . str_pad($diff->m, 2, '0', STR_PAD_LEFT) . " Bulan";
    } catch(Exception $e) {}
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Formulir Cuti</title>
    <style>
        @page { margin: 0.5cm 1.5cm 1.5cm 1.5cm; }
        @media print {
            body { padding: 0 !important; margin: 0 !important; }
            .floating-action { display: none !important; }
        }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.3; margin: 0 auto; padding: 0.5cm 40px 20px 40px; color: #000; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 11pt; }
        .table-border, .table-border th, .table-border td { border: 1px solid black; }
        .table-border th, .table-border td { padding: 4px 6px; }
        .no-border, .no-border th, .no-border td { border: none; padding: 3px; }
        .ttd-box { width: 40%; float: right; text-align: center; margin-top: 30px; }
        
        .header-kop { display: flex; align-items: center; border-bottom: 3px solid black; padding-bottom: 10px; margin-bottom: 15px; }
        .header-kop img { height: 90px; margin-right: 20px; }
        .header-kop-text { flex-grow: 1; text-align: center; }
        .header-kop-text h3 { margin: 0; font-size: 14pt; }
        .header-kop-text h2 { margin: 0; font-size: 16pt; }
        .header-kop-text p { margin: 0; font-size: 10pt; }
        
        .kepada-section { margin-bottom: 15px; }
        .judul-surat { text-align: center; font-weight: bold; margin-bottom: 15px; }
        .floating-action { position: fixed; top: 20px; right: 20px; z-index: 999; background: #fff; padding: 10px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: 1px solid #ddd; }
        .floating-action button { padding: 8px 15px; margin: 0 5px; cursor: pointer; background: #0d9488; color: white; border: none; border-radius: 5px; font-weight: bold; }
        .floating-action button.btn-danger { background: #dc3545; }
        
        #print-area {
            width: 800px;
            max-width: 100%;
            margin: 0 auto;
            background-color: #fff;
            padding: 40px 50px; /* Lebar margin dokumen standar */
            min-height: 1123px; /* Tinggi proporsional A4 untuk 800px lebar */
            box-sizing: border-box;
        }
        @media print {
            #print-area { width: 100%; padding: 0; min-height: auto; }
        }
    </style>
</head>
<body>

    <?php if(!isset($_GET['preview'])) { ?>
    <!-- Floating Action Buttons -->
    <div class="floating-action">
        <button onclick="window.print()">Print</button>
        <button class="btn-danger" onclick="downloadPDF()">Download PDF</button>
    </div>
    <?php } ?>

    <div id="print-area">
    <?php if(!empty($app['kop_surat']) && file_exists("assets/".$app['kop_surat'])) { ?>
        <!-- If full kop surat image is provided -->
        <div style="text-align: center; margin-bottom: 15px;">
            <img src="assets/<?php echo $app['kop_surat']; ?>" style="width: 100%; height: auto;">
        </div>
    <?php } else { ?>
        <!-- Default text-based KOP -->
        <div class="header-kop">
            <?php if(!empty($app['logo_path']) && file_exists("assets/".$app['logo_path'])) { ?>
                <img src="assets/<?php echo $app['logo_path']; ?>">
            <?php } ?>
            <div class="header-kop-text">
                <h3><?php echo strtoupper($app['nama_instansi']); ?></h3>
                <h2><?php echo strtoupper($app['nama_unit_kerja']); ?></h2>
                <p>
                    <?php echo $app['alamat_instansi']; ?><br>
                    Email: <?php echo $app['email_instansi']; ?> | Telp: <?php echo $app['telepon_instansi']; ?>
                </p>
            </div>
        </div>
    <?php } ?>
    
    <div class="text-right" style="margin-bottom: 15px;">
        <?php echo $kota_instansi; ?>, <?php echo date('d F Y', strtotime($d['tgl_pengajuan'])); ?>
    </div>

    <div class="kepada-section">
        Kepada<br>
        Yth. <?php echo !empty($d['jabatan_pejabat']) ? $d['jabatan_pejabat'] : $app['jabatan_pimpinan']; ?><br>
        Di<br>
        &nbsp;&nbsp;&nbsp;&nbsp;<?php echo strtoupper($kota_instansi); ?>
    </div>

    <div class="judul-surat" style="text-align: center; margin-bottom: 15px; font-weight: bold; text-decoration: underline;">
        FORMULIR PERMINTAAN DAN PEMBERIAN CUTI<br>
        NOMOR : SIC. <?php echo htmlspecialchars($d['nomor_surat']); ?>
    </div>

    <table class="table-border">
        <tr><td colspan="4" class="bold bg-light">I. DATA PEGAWAI</td></tr>
        <tr>
            <td width="15%">Nama</td>
            <td width="35%"><?php echo htmlspecialchars($d['nama_lengkap']); ?></td>
            <td width="15%">NIP</td>
            <td width="35%"><?php echo htmlspecialchars($d['nip']); ?></td>
        </tr>
        <tr>
            <td>Jabatan</td>
            <td><?php echo htmlspecialchars($d['jabatan']); ?></td>
            <td>Masa Kerja</td>
            <td><?php echo $masa_kerja_str; ?></td>
        </tr>
        <tr>
            <td>Unit Kerja</td>
            <td colspan="3"><?php echo htmlspecialchars($d['unit_kerja']); ?></td>
        </tr>
    </table>

    <table class="table-border">
        <tr><td colspan="4" class="bold bg-light">II. JENIS CUTI YANG DIAMBIL</td></tr>
        <tr>
            <td width="40%">1. Cuti Tahunan</td>
            <td width="10%" class="text-center"><?php echo ($d['id_jenis']==1)?'√':'-'; ?></td>
            <td width="40%">2. Cuti Besar</td>
            <td width="10%" class="text-center"><?php echo ($d['id_jenis']==2)?'√':'-'; ?></td>
        </tr>
        <tr>
            <td>3. Cuti Sakit</td>
            <td class="text-center"><?php echo ($d['id_jenis']==3)?'√':'-'; ?></td>
            <td>4. Cuti Melahirkan</td>
            <td class="text-center"><?php echo ($d['id_jenis']==4)?'√':'-'; ?></td>
        </tr>
        <tr>
            <td>5. Cuti Alasan Penting</td>
            <td class="text-center"><?php echo ($d['id_jenis']==5)?'√':'-'; ?></td>
            <td>6. Cuti di luar Tanggungan Negara</td>
            <td class="text-center"><?php echo ($d['id_jenis']==6)?'√':'-'; ?></td>
        </tr>
        <tr>
            <td>7. Cuti Bersama</td>
            <td class="text-center">-</td>
            <td></td>
            <td class="text-center">-</td>
        </tr>
    </table>

    <table class="table-border">
        <tr><td class="bold bg-light">III. ALASAN CUTI</td></tr>
        <tr><td height="25"><?php echo htmlspecialchars($d['alasan']); ?></td></tr>
    </table>

    <table class="table-border">
        <tr>
            <td width="40%"><?php echo htmlspecialchars($d['nama_jenis']); ?> <?php echo date('Y', strtotime($d['tgl_mulai'])); ?> selama <?php echo $d['total_hari']; ?> Hari Kerja</td>
            <td width="15%">Mulai tanggal</td>
            <td width="20%"><?php echo date('d F Y', strtotime($d['tgl_mulai'])); ?></td>
            <td width="5%" class="text-center">s.d</td>
            <td width="20%"><?php echo date('d F Y', strtotime($d['tgl_selesai'])); ?></td>
        </tr>
    </table>

    <table class="table-border">
        <tr><td colspan="5" class="bold bg-light">V. CATATAN CUTI</td></tr>
        <tr>
            <td colspan="3">1. CUTI TAHUNAN</td>
            <td width="40%">2. CUTI BESAR</td>
            <td width="15%"></td>
        </tr>
        <tr>
            <td width="15%" class="text-center">Tahun</td>
            <td width="15%" class="text-center">Sisa</td>
            <td width="15%" class="text-center">Keterangan</td>
            <td>3. CUTI SAKIT</td>
            <td></td>
        </tr>
        <tr>
            <td class="text-center">N-1</td>
            <td class="text-center"><?php echo $saldo['sisa_n1']; ?></td>
            <td class="text-center">-</td>
            <td>4. CUTI MELAHIRKAN</td>
            <td></td>
        </tr>
        <tr>
            <td class="text-center">N</td>
            <td class="text-center"><?php echo $saldo['sisa_n']; ?></td>
            <td class="text-center">-</td>
            <td>5. CUTI KARENA ALASAN PENTING</td>
            <td></td>
        </tr>
        <tr>
            <td colspan="3"></td>
            <td>6. CUTI DI LUAR TANGGUNGAN NEGARA</td>
            <td></td>
        </tr>
    </table>

    <table class="table-border">
        <tr><td colspan="3" class="bold bg-light">VI. ALAMAT SELAMA MENJALANKAN CUTI</td></tr>
        <tr>
            <td width="50%" valign="top" rowspan="2"><?php echo htmlspecialchars($d['alamat_selama_cuti']); ?></td>
            <td width="10%">TLP</td>
            <td width="40%"><?php echo htmlspecialchars($d['no_hp']); ?></td>
        </tr>
        <tr>
            <td colspan="2" class="text-center" style="padding-top: 15px;">
                Hormat saya,<br><br><br><br>
                <?php echo htmlspecialchars($d['nama_lengkap']); ?><br>
                NIP. <?php echo htmlspecialchars($d['nip']); ?>
            </td>
        </tr>
    </table>

    <table class="table-border">
        <tr><td colspan="4" class="bold bg-light">VII. PERTIMBANGAN ATASAN LANGSUNG</td></tr>
        <tr>
            <td width="25%">DISETUJUI</td>
            <td width="25%">PERUBAHAN</td>
            <td width="25%">DITANGGUHKAN</td>
            <td width="25%">TIDAK DISETUJUI</td>
        </tr>
        <tr>
            <td height="25"></td><td></td><td></td><td></td>
        </tr>
        <tr>
            <td colspan="3"></td>
            <td class="text-center">
                <?php echo !empty($d['jabatan_atasan']) ? $d['jabatan_atasan'] : "Atasan Langsung"; ?><br><br><br><br>
                <?php echo !empty($d['nama_atasan']) ? $d['nama_atasan'] : ".........................................."; ?><br>
                NIP. <?php echo !empty($d['nip_atasan']) ? $d['nip_atasan'] : "......................."; ?>
            </td>
        </tr>
    </table>

    <table class="table-border">
        <tr><td colspan="4" class="bold bg-light">VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI</td></tr>
        <tr>
            <td width="25%">DISETUJUI</td>
            <td width="25%">PERUBAHAN</td>
            <td width="25%">DITANGGUHKAN</td>
            <td width="25%">TIDAK DISETUJUI</td>
        </tr>
        <tr>
            <td height="25"></td><td></td><td></td><td></td>
        </tr>
        <tr>
            <td colspan="3"></td>
            <td class="text-center">
                <?php echo !empty($d['jabatan_pejabat']) ? $d['jabatan_pejabat'] : $app['jabatan_pimpinan']; ?><br><br><br><br>
                <?php echo !empty($d['nama_pejabat']) ? $d['nama_pejabat'] : $app['nama_pimpinan']; ?><br>
                NIP. <?php echo !empty($d['nip_pejabat']) ? $d['nip_pejabat'] : $app['nip_pimpinan']; ?>
            </td>
        </tr>
    </table>

    <div style="font-size: 10pt; margin-top: 15px;">
        Catatan :<br>
        1. Coret yang tidak perlu<br>
        2. Pilih salah satu dengan memberi tanda centang (√)<br>
        3. diisi oleh pejabat yang menangani bidang kepegawaian sebelum PNS mengajukan cuti<br>
        4. Diberikan tanda centang dan alasannya<br>
        (N = Cuti tahun berjalan)<br>
        (N-1 = Sisa cuti 1 tahun sebelumnya)<br>
        (N-2 = Sisa cuti 2 tahun sebelumnya)
    </div>
    </div> <!-- Tutup div #print-area -->
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            const element = document.getElementById('print-area');
            const opt = {
                margin:       [0, 0, 0, 0], // Tidak ada margin tambahan dari js, margin sudah diatur css
                filename:     'Formulir_Cuti_<?php echo htmlspecialchars($d['nomor_surat']); ?>.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'in', format: 'a4', orientation: 'portrait' }
            };

            // Tambahkan class no-print khusus sementara rendering jika perlu
            html2pdf().set(opt).from(element).save();
        }
    </script>
</body>
</html>
