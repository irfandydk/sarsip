<?php
session_start();
include 'config/koneksi.php';

if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){
    header("location:index.php?page=login&pesan=belum_login"); exit;
}

$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'user';

// Tambah Jenis Naskah Baru
if(isset($_POST['tambah_jenis'])){
    $nama_j = mysqli_real_escape_string($koneksi, $_POST['nama_jenis']);
    $kode_j = mysqli_real_escape_string($koneksi, $_POST['kode_jenis']);
    mysqli_query($koneksi, "INSERT INTO master_jenis_naskah (nama_jenis, kode_jenis) VALUES ('$nama_j', '$kode_j')");
    echo "<script>alert('Jenis Naskah Baru Berhasil Ditambahkan!'); window.location.href='index.php?page=penomoran_surat';</script>";
}

// Ambil Data Jenis Naskah
$q_jenis = mysqli_query($koneksi, "SELECT * FROM master_jenis_naskah ORDER BY nama_jenis ASC");
$list_jenis = [];
while($r_j = mysqli_fetch_assoc($q_jenis)){ $list_jenis[] = $r_j; }

// Ambil Data Klasifikasi
$q_klas = mysqli_query($koneksi, "SELECT * FROM klasifikasi_arsip ORDER BY kode ASC"); 
$groups = [];
while($row = mysqli_fetch_assoc($q_klas)){ 
    $parts = explode('.', $row['kode']);
    $root = $parts[0];
    if(!isset($groups[$root])) $groups[$root] = ['root_name' => $root, 'items' => []];
    if(count($parts) == 1) {
        $groups[$root]['root_name'] = $row['kode'] . ' - ' . $row['nama'];
    } else {
        $groups[$root]['items'][] = $row;
    }
}

// Proses Penambahan Nomor
if(isset($_POST['tambah_nomor'])){
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $kode_klasifikasi = mysqli_real_escape_string($koneksi, $_POST['kode_klasifikasi']);
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $perihal = mysqli_real_escape_string($koneksi, $_POST['perihal']);
    $tujuan = mysqli_real_escape_string($koneksi, $_POST['tujuan_surat']);
    
    // Cari kode_jenis dari master_jenis_naskah berdasarkan nama yang dipilih
    $jenis_naskah = 'B'; // default
    $q_cari_jenis = mysqli_query($koneksi, "SELECT kode_jenis FROM master_jenis_naskah WHERE nama_jenis='$kategori'");
    if($r_cari = mysqli_fetch_assoc($q_cari_jenis)){
        $jenis_naskah = $r_cari['kode_jenis'];
    }
    
    $bulan_romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    $bulan = $bulan_romawi[(int)date('m', strtotime($tanggal))];
    $tahun = date('Y', strtotime($tanggal));
    
    // Generate Nomor Urut berdasarkan Tahun dan Kategori Naskah
    $q_urut = mysqli_query($koneksi, "SELECT MAX(nomor_urut) as last_num FROM penomoran_surat WHERE YEAR(tanggal)='$tahun' AND kategori='$kategori'");
    $d_urut = mysqli_fetch_assoc($q_urut);
    $nomor_urut = $d_urut['last_num'] ? $d_urut['last_num'] + 1 : 1;
    $nomor_urut_pad = str_pad($nomor_urut, 3, '0', STR_PAD_LEFT);
    
    // Format: [JENIS NASKAH]-[NOMOR URUT]/[KODE KLASIFIKASI]/[BULAN]/[UNIT PENCIPTA]-[TAHUN]
    // Contoh: SPRIN-001/KP.06/X/SARKDI-2026
    $nomor_surat = "{$jenis_naskah}-{$nomor_urut_pad}/{$kode_klasifikasi}/{$bulan}/SARKDI-{$tahun}";
    
    $insert = mysqli_query($koneksi, "INSERT INTO penomoran_surat (nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, nomor_urut, status_terpakai) VALUES ('$nomor_surat', '$tanggal', '$perihal', '$tujuan', '$kategori', '$kode_klasifikasi', '$nomor_urut', 'belum')");
    
    if($insert){
        echo "<script>alert('Nomor Surat Berhasil Dibuat: $nomor_surat'); window.location.href='index.php?page=penomoran_surat';</script>";
    } else {
        echo "<script>alert('Gagal membuat nomor surat!');</script>";
    }
}

// Proses Hapus
if(isset($_GET['hapus'])){
    $id_h = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM penomoran_surat WHERE id_penomoran=$id_h");
    echo "<script>alert('Data dihapus!'); window.location.href='index.php?page=penomoran_surat';</script>";
}

// Tab Aktif
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : (count($list_jenis) > 0 ? $list_jenis[0]['nama_jenis'] : '');

// Ambil Data Penomoran berdasarkan Kategori (Tab Aktif)
if ($active_tab != '') {
    $q_nomor = mysqli_query($koneksi, "SELECT * FROM penomoran_surat WHERE kategori='".mysqli_real_escape_string($koneksi, $active_tab)."' ORDER BY id_penomoran DESC");
} else {
    $q_nomor = mysqli_query($koneksi, "SELECT * FROM penomoran_surat ORDER BY id_penomoran DESC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penomoran Surat - SARSIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f7fe; }
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding-top: 80px; } }
        .card-modern { border: none; border-radius: 16px; background: #fff; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<?php include 'views/sidebar_menu.php'; ?>

<div class="main-content">
    <?php include 'views/header_menu.php'; ?> 

    <div class="container-fluid px-4 mt-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-list-ol text-primary me-2"></i>Monitoring Penomoran Surat</h4>
                <p class="text-muted mb-0">Generate dan pantau reservasi nomor surat dinas.</p>
            </div>
            <button class="btn btn-primary fw-bold shadow-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle me-2"></i>Generate Nomor Baru
            </button>
        </div>

        <!-- TABS KATEGORI SURAT -->
        <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3" id="kategoriTabs">
            <?php foreach($list_jenis as $jns){ ?>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-4 fw-bold <?php echo ($active_tab == $jns['nama_jenis']) ? 'active' : 'bg-white text-secondary shadow-sm'; ?>" href="index.php?page=penomoran_surat&tab=<?php echo urlencode($jns['nama_jenis']); ?>">
                        <?php echo htmlspecialchars($jns['nama_jenis']); ?>
                    </a>
                </li>
            <?php } ?>
        </ul>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th>Nomor Surat</th>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Perihal</th>
                                <th>Tujuan</th>
                                <th>Status</th>
                                <th class="text-end px-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no=1; 
                            while($d = mysqli_fetch_assoc($q_nomor)){ 
                                $badge = $d['status_terpakai'] == 'sudah' ? '<span class="badge bg-success">Terpakai</span>' : '<span class="badge bg-warning text-dark">Belum Dipakai</span>';
                            ?>
                            <tr>
                                <td class="px-4 fw-bold text-muted"><?php echo $no++; ?></td>
                                <td class="fw-bold text-primary"><?php echo htmlspecialchars($d['nomor_surat']); ?></td>
                                <td><?php echo date('d M Y', strtotime($d['tanggal'])); ?></td>
                                <td><?php echo htmlspecialchars($d['kategori']); ?></td>
                                <td><div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($d['perihal']); ?>"><?php echo htmlspecialchars($d['perihal']); ?></div></td>
                                <td><?php echo htmlspecialchars($d['tujuan_surat']); ?></td>
                                <td><?php echo $badge; ?></td>
                                <td class="text-end px-4">
                                    <button class="btn btn-sm btn-light text-primary border shadow-sm btn-copy" data-nomor="<?php echo htmlspecialchars($d['nomor_surat']); ?>" title="Copy Nomor"><i class="bi bi-clipboard"></i></button>
                                    <a href="index.php?page=penomoran_surat&hapus=<?php echo $d['id_penomoran']; ?>" class="btn btn-sm btn-light text-danger border shadow-sm" onclick="return confirm('Hapus nomor ini?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php } ?>
                            <?php if(mysqli_num_rows($q_nomor) == 0){ ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data penomoran surat.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Tambah Nomor -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 rounded-4 shadow">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Generate Nomor Surat</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="">
          <div class="modal-body p-4">
              <div class="row g-3">
                  <div class="col-md-6">
                      <label class="form-label fw-bold">Jenis Naskah (Kategori)</label>
                      <div class="input-group">
                          <select name="kategori" id="pilihKategori" class="form-select" onchange="cekTujuan()" required>
                              <option value="">-- Pilih Jenis --</option>
                              <?php foreach($list_jenis as $j){ ?>
                                  <option value="<?php echo htmlspecialchars($j['nama_jenis']); ?>" data-kode="<?php echo htmlspecialchars($j['kode_jenis']); ?>" <?php if($active_tab == $j['nama_jenis']) echo 'selected'; ?>>
                                      <?php echo htmlspecialchars($j['nama_jenis']); ?> (<?php echo htmlspecialchars($j['kode_jenis']); ?>)
                                  </option>
                              <?php } ?>
                          </select>
                          <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTambahJenis" title="Tambah Jenis Naskah Baru">
                              <i class="bi bi-plus-lg"></i>
                          </button>
                      </div>
                  </div>
                  <div class="col-md-6">
                      <label class="form-label fw-bold">Tanggal Surat</label>
                      <input type="date" name="tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                  </div>
                  <div class="col-md-12">
                      <label class="form-label fw-bold">Klasifikasi Arsip</label>
                      <select name="kode_klasifikasi" class="form-select" required>
                          <option value="">-- Pilih Klasifikasi --</option>
                          <?php 
                          foreach($groups as $g){
                              if(empty($g['items'])) continue;
                              echo "<optgroup label='".htmlspecialchars($g['root_name'])."'>";
                              foreach($g['items'] as $item){
                                  $indent = str_repeat("&nbsp;&nbsp;", count(explode('.', $item['kode'])) - 2);
                                  $ket = !empty($item['deskripsi']) ? " - " . $item['deskripsi'] : "";
                                  echo "<option value='".$item['kode']."'>".$indent."[".$item['kode']."] ".$item['nama'].$ket."</option>";
                              }
                              echo "</optgroup>";
                          }
                          ?>
                      </select>
                  </div>
                  <div class="col-md-12">
                      <label class="form-label fw-bold">Perihal / Hal</label>
                      <input type="text" name="perihal" class="form-control" placeholder="Masukkan perihal dokumen..." required>
                  </div>
                  <div class="col-md-12" id="divTujuan" style="display:none;">
                      <label class="form-label fw-bold">Tujuan Surat</label>
                      <input type="text" name="tujuan_surat" id="inputTujuan" class="form-control" placeholder="Kepada Yth...">
                  </div>
              </div>
          </div>
          <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="tambah_nomor" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold"><i class="bi bi-gear-fill me-2"></i>Generate</button>
          </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tambah Jenis Naskah Baru -->
<div class="modal fade" id="modalTambahJenis" tabindex="-1">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow">
      <div class="modal-header border-bottom-0 pb-0">
        <h6 class="modal-title fw-bold">Tambah Jenis Naskah</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="">
          <div class="modal-body p-4">
              <div class="mb-3">
                  <label class="form-label fw-bold">Nama Kategori</label>
                  <input type="text" name="nama_jenis" class="form-control" placeholder="Cth: Surat Edaran" required>
              </div>
              <div class="mb-0">
                  <label class="form-label fw-bold">Kode Kategori</label>
                  <input type="text" name="kode_jenis" class="form-control" placeholder="Cth: SE" required>
                  <div class="form-text">Kode yang akan muncul di nomor surat.</div>
              </div>
          </div>
          <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTambah">Kembali</button>
            <button type="submit" name="tambah_jenis" class="btn btn-primary rounded-pill px-3 shadow-sm fw-bold">Simpan</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cekTujuan() {
    var kat = document.getElementById("pilihKategori").value;
    var divTujuan = document.getElementById("divTujuan");
    var inputTujuan = document.getElementById("inputTujuan");
    
    // Asumsi: Surat yang butuh Tujuan biasanya mengandung kata "Keluar" atau "Dinas"
    // Atur kondisi sesuai kebutuhan bisnis
    if(kat.toLowerCase().includes("keluar") || kat.toLowerCase().includes("dinas")) {
        divTujuan.style.display = "block";
        inputTujuan.required = true;
    } else {
        divTujuan.style.display = "none";
        inputTujuan.required = false;
        inputTujuan.value = "";
    }
}
// Panggil saat awal load jika ada value
cekTujuan();

document.querySelectorAll('.btn-copy').forEach(btn => {
    btn.addEventListener('click', function() {
        const text = this.getAttribute('data-nomor');
        navigator.clipboard.writeText(text).then(() => {
            const icon = this.querySelector('i');
            icon.classList.replace('bi-clipboard', 'bi-check-lg');
            icon.classList.add('text-success');
            setTimeout(() => {
                icon.classList.replace('bi-check-lg', 'bi-clipboard');
                icon.classList.remove('text-success');
            }, 2000);
        });
    });
});
</script>
</body>
</html>
