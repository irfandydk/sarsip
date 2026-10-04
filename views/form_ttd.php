<?php 
// File: sarsip/form_ttd.php
session_start();
include 'config/koneksi.php';

// Validasi ID Dokumen
if(!isset($_GET['id']) || empty($_GET['id'])){
    header("location:index.php?page=tanda_tangan"); exit;
}

$id_doc = mysqli_real_escape_string($koneksi, $_GET['id']);
$query = mysqli_query($koneksi, "SELECT * FROM documents WHERE id_doc='$id_doc'");
$data = mysqli_fetch_assoc($query);

// Validasi Data
if(!$data){
    echo "<script>alert('Dokumen tidak ditemukan!'); window.location='index.php?page=tanda_tangan';</script>"; exit;
}

// 1. TENTUKAN SIAPA YANG AKAN TANDA TANGAN
$signer_id   = isset($_GET['ttd_as']) ? mysqli_real_escape_string($koneksi, $_GET['ttd_as']) : 0;      
$signer_name = "";         

if($signer_id){
    $q_user = mysqli_query($koneksi, "SELECT nama_lengkap, jabatan FROM pejabat WHERE id_pejabat='$signer_id'");
    $d_user = mysqli_fetch_assoc($q_user);
    if($d_user){
        $signer_name = $d_user['nama_lengkap'] . " <br><small class='text-muted'>(" . $d_user['jabatan'] . ")</small>";
    }
}

if(!$signer_id){
    echo "<script>alert('Pilih Pejabat Penandatangan!'); window.location='index.php?page=tanda_tangan';</script>"; exit;
}

// 2. CEK APAKAH ORANG INI ($signer_id) SUDAH TANDA TANGAN DI DOKUMEN INI?
$cek_duplikat = mysqli_query($koneksi, "SELECT * FROM doc_signers WHERE id_doc='$id_doc' AND id_pejabat='$signer_id' AND status='signed'");

if(mysqli_num_rows($cek_duplikat) > 0){
    // Jika Admin salah pilih pejabat (yg sudah TTD), kembalikan agar bisa pilih ulang
    if($_SESSION['role'] == 'admin'){
        echo "<script>
                alert('User yang Anda pilih sudah menandatangani dokumen ini. Silakan pilih user lain.');
                window.location='index.php?page=form_ttd&id=$id_doc';
              </script>";
        exit;
    } 
    // Jika user biasa coba akses ulang
    else {
        echo "<script>
                alert('Anda sudah menandatangani dokumen ini sebelumnya.');
                window.location='index.php?page=tanda_tangan';
              </script>";
        exit;
    }
}

// Tentukan File yang akan ditampilkan (Original atau yang sudah ada TTD orang lain)
$path_signed = "uploads/doc_signed/SIGNED_" . $data['file_path'];
$source_file = file_exists($path_signed) ? $path_signed : "uploads/doc_asli/" . $data['file_path'];
$file_url = $source_file . "?t=" . time(); // Tambah timestamp agar tidak cache
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Form Tanda Tangan - SARSIP</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
    
    <style>
        body { overflow: hidden; } /* Mencegah scroll ganda */
        #pdf-wrapper { background-color: #525659; padding: 20px; height: 100vh; overflow: auto; display: flex; justify-content: center; }
        #pdf-container { position: relative; width: fit-content; box-shadow: 0 0 15px rgba(0,0,0,0.5); }
        
        /* Marker Style (Kotak Kuning QR) */
        .qr-marker {
            background-color: rgba(255, 235, 59, 0.7); 
            border: 2px dashed #dc3545;
            position: absolute; 
            cursor: grab;
            display: flex; align-items: center; justify-content: center;
            font-weight: bold; font-size: 10px; color: black;
            z-index: 100; user-select: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            border-radius: 4px;
        }
        .qr-marker:active { cursor: grabbing; }
        
        /* Handle Resize di Pojok Kanan Bawah */
        .resize-handle {
            width: 12px; height: 12px;
            background-color: #dc3545;
            position: absolute; right: -6px; bottom: -6px;
            cursor: se-resize;
            border-radius: 50%;
            z-index: 101;
            border: 2px solid white;
        }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 bg-light border-end p-3 d-flex flex-column shadow-sm" style="height: 100vh; overflow-y: auto; z-index: 10;">
                
                <?php if($_SESSION['role'] == 'admin'): ?>
                <div class="card mb-3 border-warning shadow-sm">
                    <div class="card-body bg-warning bg-opacity-10 p-2">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-person-badge-fill text-warning fs-4 me-2"></i>
                            <div class="lh-1">
                                <span class="fw-bold small text-dark d-block">Mode Administrator</span>
                                <small class="text-muted" style="font-size: 11px;">Tanda tangan sebagai:</small>
                            </div>
                        </div>
                        <form>
                            <select class="form-select form-select-sm border-warning text-dark" 
                                    onchange="window.location.href='?page=form_ttd&id=<?php echo $id_doc; ?>&ttd_as='+this.value">
                                
                                <option value="">-- Pilih Pejabat --</option>
                                <?php
                                $q_users = mysqli_query($koneksi, "SELECT * FROM pejabat WHERE is_active='yes' ORDER BY nama_lengkap ASC");
                                
                                while($u = mysqli_fetch_array($q_users)){
                                    // Cek apakah pejabat ini SUDAH tanda tangan di dokumen ini?
                                    $cek_sudah = mysqli_query($koneksi, "SELECT * FROM doc_signers WHERE id_doc='$id_doc' AND id_pejabat='".$u['id_pejabat']."'");
                                    $is_signed = mysqli_num_rows($cek_sudah) > 0;
                                    
                                    $selected = ($u['id_pejabat'] == $signer_id) ? 'selected' : '';
                                    
                                    // Jika pejabat sudah tanda tangan, disable pilihannya agar tidak dipilih lagi
                                    $disabled = ($is_signed) ? 'disabled' : ''; 
                                    $label_status = ($is_signed) ? ' (Sudah TTD)' : '';
                                    
                                    echo "<option value='".$u['id_pejabat']."' $selected $disabled>".$u['nama_lengkap']." $label_status</option>";
                                }
                                ?>
                            </select>
                        </form>
                    </div>
                </div>
                <hr class="my-2">
                <?php endif; ?>

                <h5 class="fw-bold" style="color: var(--primary-orange);"><i class="bi bi-qr-code-scan me-2"></i>Posisi QR Code</h5>
                
                <div class="mb-3">
                    <label class="fw-bold small text-muted">Judul Dokumen:</label>
                    <p class="lh-sm mb-0 small text-truncate" title="<?php echo $data['judul']; ?>">
                        <?php echo $data['judul']; ?>
                    </p>
                </div>

                <div class="alert alert-primary py-2 mb-3 shadow-sm">
                    <small class="fw-bold text-dark">Penandatangan Aktif:</small><br>
                    <span class="text-primary fw-bold small"><?php echo $signer_name; ?></span>
                </div>

                <div class="mb-3">
                    <label class="fw-bold small mb-1">Navigasi Halaman</label>
                    <div class="input-group input-group-sm mb-2">
                        <button class="btn btn-outline-dark" id="prev-page"><i class="bi bi-chevron-left"></i></button>
                        <span class="input-group-text bg-white fw-bold w-50 justify-content-center" id="page-info">Page 1</span>
                        <button class="btn btn-outline-dark" id="next-page"><i class="bi bi-chevron-right"></i></button>
                    </div>
                    <div class="btn-group btn-group-sm w-100">
                        <button class="btn btn-outline-secondary" onclick="zoomOut()"><i class="bi bi-zoom-out"></i> Zoom Out</button>
                        <button class="btn btn-outline-secondary" onclick="zoomIn()"><i class="bi bi-zoom-in"></i> Zoom In</button>
                    </div>
                </div>

                <div class="mb-3 p-3 bg-white border rounded shadow-sm text-center">
                    <label class="fw-bold text-success small mb-2 d-block">Tambahkan QR Code</label>
                    <button class="btn btn-success btn-sm w-100 shadow-sm" onclick="addMarker()">
                        <i class="bi bi-plus-circle me-1"></i> Letakkan QR Baru
                    </button>
                    <small class="text-muted d-block mt-2 text-start bg-light p-2 rounded" style="font-size: 0.75em;">
                        <i class="bi bi-info-circle me-1"></i> <strong>Panduan:</strong><br>
                        1. Klik tombol di atas.<br>
                        2. Geser kotak kuning ke posisi yang diinginkan.<br>
                        3. Tarik titik merah untuk mengubah ukuran.<br>
                        4. Klik kanan untuk menghapus.
                    </small>
                </div>

                <div class="mt-auto pb-3">
                    <form action="index.php?action=proses_ttd" method="POST" id="form-ttd">
                        <input type="hidden" name="signer_id" value="<?php echo $signer_id; ?>">
                        <input type="hidden" name="id_doc" value="<?php echo $data['id_doc']; ?>">
                        <input type="hidden" name="proses_ttd" value="1">
                        <input type="hidden" name="qr_list" id="input-qr-list">
                        
                        <button type="button" onclick="simpanSemua()" class="btn btn-primary w-100 py-3 fw-bold shadow">
                            <i class="bi bi-check-circle-fill me-2"></i> SIMPAN TANDA TANGAN
                        </button>
                        <a href="index.php?page=tanda_tangan" class="btn btn-link text-danger w-100 text-center mt-2 text-decoration-none">
                            <i class="bi bi-arrow-left"></i> Batal / Kembali
                        </a>
                    </form>
                </div>
            </div>

            <div class="col-md-9 p-0 bg-secondary">
                <div id="pdf-wrapper">
                    <div id="pdf-container">
                        <canvas id="the-canvas"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        var url = '<?php echo $file_url; ?>';
        var pdfjsLib = window['pdfjs-dist/build/pdf'];
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';

        var pdfDoc = null, pageNum = 1, scale = 1.2,
            canvas = document.getElementById('the-canvas'),
            ctx = canvas.getContext('2d'),
            container = document.getElementById('pdf-container');

        var markers = []; 
        var uniqueIdCounter = 0;

        // --- 1. RENDER PDF ---
        function renderPage(num) {
            pdfDoc.getPage(num).then(function(page) {
                var viewport = page.getViewport({scale: scale});
                canvas.height = viewport.height; 
                canvas.width = viewport.width;
                
                var renderContext = { canvasContext: ctx, viewport: viewport };
                
                page.render(renderContext).promise.then(function(){
                    renderMarkersForPage(num); 
                });
                
                document.getElementById('page-info').textContent = 'Halaman ' + num + ' / ' + pdfDoc.numPages;
            });
        }

        // --- 2. MANAJEMEN MARKER (QR CODE) ---
        function addMarker() {
            var id = uniqueIdCounter++;
            markers.push({
                id: id, page: pageNum,
                x_percent: 0.1, y_percent: 0.1, 
                w_percent: 0.15, h_percent: 0.0 
            });
            renderMarkersForPage(pageNum);
        }

        function removeMarker(id) {
            if(confirm("Hapus posisi QR ini?")) {
                markers = markers.filter(m => m.id !== id);
                renderMarkersForPage(pageNum);
            }
        }

        function renderMarkersForPage(pNum) {
            // Hapus marker lama dari DOM
            document.querySelectorAll('.qr-marker').forEach(e => e.remove());
            
            // Ambil marker untuk halaman ini
            var pageMarkers = markers.filter(m => m.page === pNum);

            pageMarkers.forEach(m => {
                var el = document.createElement('div');
                el.className = 'qr-marker';
                el.innerHTML = '<i class="bi bi-qr-code fs-1 opacity-50"></i>';
                el.id = 'marker-' + m.id;
                
                // Konversi Persen ke Pixel
                var leftPos = m.x_percent * canvas.width;
                var topPos  = m.y_percent * canvas.height;
                var widthPx = m.w_percent * canvas.width;
                var heightPx = widthPx; // Paksa Persegi (Aspect Ratio 1:1)

                el.style.left = leftPos + 'px'; 
                el.style.top  = topPos + 'px';
                el.style.width = widthPx + 'px'; 
                el.style.height = heightPx + 'px';

                // Tambah Handle Resize
                var handle = document.createElement('div');
                handle.className = 'resize-handle';
                el.appendChild(handle);

                setupInteractions(el, handle, m);

                el.addEventListener('contextmenu', function(e){ 
                    e.preventDefault(); 
                    removeMarker(m.id); 
                });
                
                container.appendChild(el);
            });
        }

        // --- 3. INTERAKSI DRAG & RESIZE ---
        function setupInteractions(markerEl, handleEl, markerData) {
            var isMoving = false; var isResizing = false;
            var startX, startY, startLeft, startTop, startWidth;

            // EVENT: MULAI GESER
            markerEl.addEventListener('mousedown', function(e) {
                if(e.target === handleEl) return; 
                isMoving = true;
                startX = e.clientX; startY = e.clientY;
                startLeft = parseFloat(markerEl.style.left); 
                startTop = parseFloat(markerEl.style.top);
                markerEl.style.cursor = 'grabbing';
                e.stopPropagation();
            });

            // EVENT: MULAI RESIZE
            handleEl.addEventListener('mousedown', function(e) {
                isResizing = true;
                startX = e.clientX;
                startWidth = parseFloat(markerEl.style.width);
                e.stopPropagation(); e.preventDefault();
            });

            // EVENT: PERGERAKAN MOUSE
            window.addEventListener('mousemove', function(e) {
                if (isMoving) {
                    var dx = e.clientX - startX; var dy = e.clientY - startY;
                    var newLeft = startLeft + dx; var newTop  = startTop + dy;
                    
                    // Batasi agar tidak keluar area
                    var maxW = canvas.width - markerEl.offsetWidth; 
                    var maxH = canvas.height - markerEl.offsetHeight;
                    newLeft = Math.max(0, Math.min(newLeft, maxW)); 
                    newTop  = Math.max(0, Math.min(newTop, maxH));

                    markerEl.style.left = newLeft + 'px'; 
                    markerEl.style.top  = newTop + 'px';
                    
                    // Simpan data dalam bentuk Persen (Responsif)
                    markerData.x_percent = newLeft / canvas.width; 
                    markerData.y_percent = newTop / canvas.height;
                }
                
                if (isResizing) {
                    var dx = e.clientX - startX;
                    var newWidth = startWidth + dx;
                    
                    newWidth = Math.max(30, newWidth); // Min 30px
                    
                    var maxWidthAvailable = canvas.width - parseFloat(markerEl.style.left);
                    var maxHeightAvailable = canvas.height - parseFloat(markerEl.style.top);
                    var maxAllowed = Math.min(maxWidthAvailable, maxHeightAvailable);
                    
                    newWidth = Math.min(newWidth, maxAllowed);

                    markerEl.style.width = newWidth + 'px'; 
                    markerEl.style.height = newWidth + 'px'; // Tetap persegi

                    markerData.w_percent = newWidth / canvas.width; 
                    markerData.h_percent = newWidth / canvas.height;
                }
            });

            window.addEventListener('mouseup', function() {
                isMoving = false; isResizing = false;
                markerEl.style.cursor = 'grab';
            });
        }

        // --- 4. INISIALISASI ---
        pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) { 
            pdfDoc = pdfDoc_; 
            renderPage(pageNum); 
        });

        document.getElementById('prev-page').addEventListener('click', () => { if(pageNum>1){ pageNum--; renderPage(pageNum);} });
        document.getElementById('next-page').addEventListener('click', () => { if(pageNum<pdfDoc.numPages){ pageNum++; renderPage(pageNum);} });
        function zoomIn(){ scale += 0.2; renderPage(pageNum); }
        function zoomOut(){ if(scale > 0.4) { scale -= 0.2; renderPage(pageNum); } }

        // --- 5. SIMPAN DATA ---
        function simpanSemua() {
            if(markers.length === 0) {
                alert("Harap letakkan minimal satu QR Code pada dokumen.");
                return;
            }

            var finalData = markers.map(m => {
                return {
                    halaman: m.page,
                    x_pct: m.x_percent,
                    y_pct: m.y_percent,
                    w_pct: m.w_percent
                };
            });

            document.getElementById('input-qr-list').value = JSON.stringify(finalData);

            if(confirm("Apakah posisi tanda tangan sudah benar?")) {
                document.getElementById('form-ttd').submit();
            }
        }
    </script>
<?php include "views/footer.php"; ?>
</body>
</html>