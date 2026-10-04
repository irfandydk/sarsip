<?php
// File: sarsip/tools_pdf.php
session_start();
include 'config/koneksi.php';
if(!isset($_SESSION['status']) || $_SESSION['status'] != "login"){ header("location:index.php?page=login"); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Tools - SARSIP</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="assets/js/pdf.min.js"></script>
    <script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'assets/js/pdf.worker.min.js';</script>
    <script src="assets/js/Sortable.min.js"></script>

    <script>
        const storedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        document.documentElement.setAttribute('data-role', '<?php echo $_SESSION["role"] ?? "admin"; ?>');
    </script>
    <link rel="stylesheet" href="assets/theme.css">

    <style>
        :root {
            --bs-font-sans-serif: 'Inter', sans-serif;
            --primary-soft: #eef2ff;
        }

        body { background-color: #f8f9fa; }
        .main-content { margin-left: 280px; padding: 2rem; transition: margin-left 0.3s ease; }
        @media (max-width: 992px) { .main-content { margin-left: 0; padding-top: 5rem; } }

        /* --- UI Styles Umum --- */
        .upload-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
            background-color: #f8fafc;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
        }
        .upload-zone:hover, .upload-zone.active {
            border-color: #0d6efd;
            background-color: var(--primary-soft);
        }

        /* --- Style Card (Merge & Split) --- */
        .file-card-wrapper {
            width: 150px;
            margin-bottom: 1rem;
            margin-right: 1rem;
            position: relative;
            transition: transform 0.2s;
        }
        .file-card-wrapper:hover { transform: translateY(-5px); z-index: 10; }
        
        .file-card {
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .thumb-area {
            height: 140px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
            position: relative;
        }
        .thumb-area canvas {
            max-width: 100%;
            max-height: 100%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            background: white;
        }

        .file-info { padding: 10px; background: white; border-top: 1px solid #f1f5f9; text-align: center; }
        .file-name { font-size: 0.8rem; font-weight: 600; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
        .page-badge { font-size: 10px; background: #e2e8f0; color: #64748b; padding: 2px 6px; border-radius: 4px; margin-top: 4px; display: inline-block; }

        /* Tombol Hapus Floating */
        .btn-delete-float {
            position: absolute; top: -8px; right: -8px; width: 26px; height: 26px;
            background: #ef4444; color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 4px rgba(239, 68, 68, 0.3); border: 2px solid white;
            cursor: pointer; transition: all 0.2s; z-index: 20;
        }
        .btn-delete-float:hover { background: #dc2626; transform: scale(1.1); }

        /* Grid Containers */
        #pdfGrid, #splitGrid {
            min-height: 120px; padding: 1rem; border-radius: 16px;
            background: #fff; border: 1px solid #e2e8f0;
            display: flex; flex-wrap: wrap; align-items: flex-start;
        }

        .loading-overlay {
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255,255,255,0.85); backdrop-filter: blur(4px);
            z-index: 9999; display: none;
            flex-direction: column; align-items: center; justify-content: center;
        }
    </style>
</head>
<body>

    <?php include 'views/sidebar_menu.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">PDF Tools</h3>
                <p class="text-muted mb-0">Kelola file PDF Anda dengan mudah dan cepat.</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 bg-white">
            <div class="card-header bg-transparent border-0 p-4 pb-0">
                <ul class="nav nav-pills mb-3" id="toolsTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active d-flex align-items-center fw-bold" id="merge-tab" data-bs-toggle="tab" data-bs-target="#merge-pane" type="button" role="tab">
                            <i class="bi bi-stack me-2"></i> Gabungkan (Merge)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link d-flex align-items-center fw-bold" id="split-tab" data-bs-toggle="tab" data-bs-target="#split-pane" type="button" role="tab">
                            <i class="bi bi-grid-3x3-gap me-2"></i> Visual Splitter
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4 pt-2">
                <div class="tab-content">
                    
                    <div class="tab-pane fade show active" id="merge-pane" role="tabpanel">
                        <div class="alert alert-light border-0 shadow-sm d-flex align-items-center mb-4 text-primary">
                            <i class="bi bi-info-circle-fill me-3 fs-5"></i>
                            <div>
                                <strong>Petunjuk Merge:</strong> Upload banyak file, geser kotak untuk mengurutkan, lalu klik Gabungkan.
                            </div>
                        </div>

                        <div class="upload-zone mb-4" id="mergeDropArea" onclick="document.getElementById('fileInputMerge').click()">
                            <div class="text-center">
                                <i class="bi bi-cloud-plus text-primary fs-1 mb-2"></i>
                                <h6 class="fw-bold text-dark">Klik atau Drag File PDF Disini</h6>
                                <input type="file" id="fileInputMerge" multiple accept=".pdf" hidden>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold m-0 text-secondary">Urutan File:</h6>
                            <button class="btn btn-link text-danger text-decoration-none btn-sm" onclick="resetMerge()">Reset</button>
                        </div>

                        <div id="pdfGrid" class="mb-4">
                            <div class="text-center w-100 py-5 text-muted" id="emptyTextMerge">
                                <small>Belum ada file dipilih</small>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button class="btn btn-primary fw-bold py-2 shadow-sm" onclick="mergeFiles()">
                                <i class="bi bi-check-lg me-2"></i> Proses Gabungkan PDF
                            </button>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="split-pane" role="tabpanel">
                        <div class="alert alert-light border-0 shadow-sm d-flex align-items-center mb-4 text-warning-emphasis">
                            <i class="bi bi-scissors me-3 fs-5"></i>
                            <div>
                                <strong>Petunjuk Split:</strong> Upload 1 File PDF. Sistem akan menampilkan semua halaman. <br>
                                Klik tombol <strong>(X)</strong> pada halaman yang ingin Anda <strong>BUANG</strong>. Halaman tersisa akan disimpan.
                            </div>
                        </div>

                        <div class="upload-zone mb-4" id="splitDropArea" onclick="document.getElementById('fileInputSplit').click()">
                            <div class="text-center" id="splitUploadContent">
                                <i class="bi bi-file-earmark-pdf text-warning fs-1 mb-2"></i>
                                <h6 class="fw-bold text-dark">Pilih 1 File PDF untuk Diproses</h6>
                                <input type="file" id="fileInputSplit" accept=".pdf" hidden>
                            </div>
                        </div>

                        <form id="formSplit" action="index.php?action=proses_tools" method="POST" enctype="multipart/form-data" target="_blank">
                            <input type="hidden" name="aksi" value="split">
                            <input type="file" name="file_pdf" id="realSplitInput" class="d-none">
                            <input type="hidden" name="tipe_split" id="tipe_split_input" value="range">
                            <input type="hidden" name="range_hal" id="range_hal_input" value="">
                        
                            <div id="splitControls" class="d-none mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold m-0">Halaman Dokumen: <span id="pageCountBadge" class="badge bg-secondary">0</span></h6>
                                    <div>
                                        <button type="button" class="btn btn-sm btn-outline-secondary me-1" onclick="resetSplitFiles()">Ganti File</button>
                                    </div>
                                </div>

                                <div id="splitGrid" class="mb-4">
                                    </div>

                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <div class="p-3 bg-light rounded border">
                                            <label class="form-label fw-bold small text-muted">Mode Output:</label>
                                            <div class="d-flex gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="mode_output" id="outOne" value="range" checked onchange="updateSplitMode('range')">
                                                    <label class="form-check-label small" for="outOne">Gabung jadi 1 File (Extract)</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="mode_output" id="outMany" value="all" onchange="updateSplitMode('all')">
                                                    <label class="form-check-label small" for="outMany">Pisah jadi banyak file (Burst)</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button type="button" class="btn btn-warning w-100 fw-bold py-2 shadow-sm text-dark" onclick="processSplit()">
                                            <i class="bi bi-box-seam me-2"></i> Proses Halaman Tersisa
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>

                    </div>

                </div>
            </div>
        </div>
    </div>

    <div id="loadingOverlay" class="loading-overlay">
        <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
        <h5 class="fw-bold text-dark" id="loadingText">Sedang Memproses...</h5>
        <p class="text-muted">Mohon tunggu sebentar...</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        const loadingOverlay = document.getElementById("loadingOverlay");
        const loadingText = document.getElementById("loadingText");

        function showLoading(text){
            loadingText.innerText = text;
            loadingOverlay.style.display = 'flex';
        }
        function hideLoading(){
            loadingOverlay.style.display = 'none';
        }

        /* =========================================
           LOGIC TAB 1: MERGE PDF (Tetap Seperti Sebelumnya)
           ========================================= */
        let mergeStorage = []; 
        const mergeDrop = document.getElementById("mergeDropArea");
        const mergeInput = document.getElementById("fileInputMerge");
        const pdfGrid = document.getElementById("pdfGrid");
        const emptyMerge = document.getElementById("emptyTextMerge");

        new Sortable(pdfGrid, { animation: 150, ghostClass: 'opacity-50', handle: '.file-card-wrapper' });

        mergeDrop.addEventListener("dragover", (e) => { e.preventDefault(); mergeDrop.classList.add("active"); });
        mergeDrop.addEventListener("dragleave", () => { mergeDrop.classList.remove("active"); });
        mergeDrop.addEventListener("drop", (e) => { e.preventDefault(); mergeDrop.classList.remove("active"); handleMergeFiles(e.dataTransfer.files); });
        mergeInput.addEventListener("change", () => { handleMergeFiles(mergeInput.files); });

        function handleMergeFiles(files) {
            if (files.length > 0) {
                emptyMerge.style.display = "none";
                Array.from(files).forEach(file => {
                    if (file.type === "application/pdf") addMergeCard(file);
                    else alert("File " + file.name + " bukan PDF!");
                });
            }
        }

        function addMergeCard(file) {
            const id = Date.now() + '-' + Math.random().toString(36).substr(2, 9);
            mergeStorage.push({ id: id, file: file });

            const div = document.createElement("div");
            div.className = "file-card-wrapper";
            div.setAttribute("data-id", id);
            div.innerHTML = `
                <button class="btn-delete-float" onclick="removeMerge('${id}')" title="Hapus">&times;</button>
                <div class="file-card">
                    <div class="thumb-area" id="thumb-${id}">
                        <div class="spinner-border text-primary spinner-border-sm"></div>
                    </div>
                    <div class="file-info">
                        <span class="file-name" title="${file.name}">${file.name}</span>
                        <small class="text-muted" style="font-size: 11px;">${(file.size/1024/1024).toFixed(2)} MB</small>
                    </div>
                </div>`;
            pdfGrid.appendChild(div);
            renderThumbnail(file, `thumb-${id}`);
        }

        window.removeMerge = function(id) {
            document.querySelector(`div[data-id="${id}"]`)?.remove();
            mergeStorage = mergeStorage.filter(f => f.id !== id);
            if(mergeStorage.length === 0) emptyMerge.style.display = "block";
        }

        window.resetMerge = function() {
            pdfGrid.innerHTML = ''; pdfGrid.appendChild(emptyMerge); emptyMerge.style.display = "block";
            mergeStorage = []; mergeInput.value = "";
        }

        window.mergeFiles = function() {
            const gridItems = document.querySelectorAll('#pdfGrid > div[data-id]');
            if(gridItems.length < 2) { alert("Minimal 2 file PDF!"); return; }

            showLoading("Menggabungkan PDF...");
            
            const formData = new FormData();
            formData.append('aksi', 'merge_ajax');
            let totalSize = 0;

            gridItems.forEach(item => {
                const id = item.getAttribute('data-id');
                const f = mergeStorage.find(x => x.id === id);
                if(f) { formData.append('files[]', f.file); totalSize += f.file.size; }
            });

            if(totalSize > 20 * 1024 * 1024 && !confirm("Ukuran > 20MB. Lanjutkan?")) { hideLoading(); return; }

            fetch('index.php?action=proses_tools', { method: 'POST', body: formData })
            .then(res => res.ok ? res.blob() : res.text().then(t => { throw new Error(t); }))
            .then(blob => {
                if(blob.size < 100) return blob.text().then(t => { if(t.includes("Error")) throw new Error(t); return blob; });
                return blob;
            })
            .then(blob => {
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a'); a.href = url; 
                a.download = "Merged_Sarsip_" + Date.now() + ".pdf";
                document.body.appendChild(a); a.click(); a.remove();
                hideLoading();
            })
            .catch(e => { console.error(e); alert("Gagal: " + e.message); hideLoading(); });
        }


        /* =========================================
           LOGIC TAB 2: VISUAL SPLIT PDF (NEW FEATURE!)
           ========================================= */
        let splitFile = null; // Menyimpan file PDF aktif
        let splitPages = [];  // Menyimpan status halaman (deleted or not)
        
        const splitDrop = document.getElementById("splitDropArea");
        const splitInput = document.getElementById("fileInputSplit");
        const splitControls = document.getElementById("splitControls");
        const splitGrid = document.getElementById("splitGrid");
        const pageCountBadge = document.getElementById("pageCountBadge");

        splitDrop.addEventListener("dragover", (e) => { e.preventDefault(); splitDrop.classList.add("active"); });
        splitDrop.addEventListener("dragleave", () => { splitDrop.classList.remove("active"); });
        splitDrop.addEventListener("drop", (e) => { e.preventDefault(); splitDrop.classList.remove("active"); handleSplitFile(e.dataTransfer.files); });
        splitInput.addEventListener("change", () => { handleSplitFile(splitInput.files); });

        function handleSplitFile(files) {
            if (files.length > 0) {
                const file = files[0];
                if(file.type !== "application/pdf") { alert("Harus file PDF!"); return; }
                
                splitFile = file;
                // Sembunyikan uploader, tampilkan grid
                splitDrop.classList.add('d-none');
                splitControls.classList.remove('d-none');
                
                renderAllPages(file);
            }
        }

        async function renderAllPages(file) {
            showLoading("Membaca Halaman PDF...");
            splitGrid.innerHTML = ''; 
            splitPages = []; 

            const fileReader = new FileReader();
            fileReader.onload = async function() {
                const typedarray = new Uint8Array(this.result);
                try {
                    const pdf = await pdfjsLib.getDocument(typedarray).promise;
                    const total = pdf.numPages;
                    pageCountBadge.innerText = total + " Halaman";

                    for (let i = 1; i <= total; i++) {
                        // Tambahkan ke array tracking (default: keep = true)
                        splitPages.push({ pageNum: i, keep: true });

                        // Buat elemen Card Halaman
                        const div = document.createElement("div");
                        div.className = "file-card-wrapper";
                        div.id = `page-card-${i}`;
                        div.innerHTML = `
                            <button type="button" class="btn-delete-float" onclick="togglePage(${i})" title="Buang Halaman Ini">
                                <i class="bi bi-x"></i>
                            </button>
                            <div class="file-card">
                                <div class="thumb-area" id="split-thumb-${i}">
                                    <div class="spinner-border text-warning spinner-border-sm"></div>
                                </div>
                                <div class="file-info py-1">
                                    <span class="file-name">Halaman ${i}</span>
                                    <span class="page-badge text-bg-success" id="badge-${i}">Keep</span>
                                </div>
                            </div>`;
                        splitGrid.appendChild(div);

                        // Render Thumbnail Asynchronous
                        pdf.getPage(i).then(page => {
                            const scale = 0.4;
                            const viewport = page.getViewport({ scale: scale });
                            const canvas = document.createElement('canvas');
                            const context = canvas.getContext('2d');
                            canvas.height = viewport.height;
                            canvas.width = viewport.width;
                            page.render({ canvasContext: context, viewport: viewport }).promise.then(() => {
                                const container = document.getElementById(`split-thumb-${i}`);
                                if(container) { container.innerHTML = ''; container.appendChild(canvas); }
                            });
                        });
                    }
                    hideLoading();

                } catch (e) {
                    alert("Gagal membaca PDF: " + e.message);
                    hideLoading();
                    resetSplitFiles();
                }
            };
            fileReader.readAsArrayBuffer(file);
        }

        // Fungsi Toggle Hapus/Keep Halaman
        window.togglePage = function(pageNum) {
            const index = pageNum - 1;
            const status = splitPages[index].keep;
            
            // Toggle status
            splitPages[index].keep = !status;
            
            // Update UI
            const card = document.getElementById(`page-card-${pageNum}`);
            const badge = document.getElementById(`badge-${pageNum}`);
            const btn = card.querySelector('.btn-delete-float');
            
            if(splitPages[index].keep) {
                // Restore
                card.style.opacity = "1";
                card.style.transform = "scale(1)";
                badge.className = "page-badge text-bg-success";
                badge.innerText = "Keep";
                btn.innerHTML = '<i class="bi bi-x"></i>';
                btn.classList.replace('bg-secondary', 'bg-danger');
            } else {
                // Mark as Deleted
                card.style.opacity = "0.4";
                card.style.transform = "scale(0.9)";
                badge.className = "page-badge text-bg-danger";
                badge.innerText = "Dibuang";
                btn.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i>';
                btn.classList.replace('bg-danger', 'bg-secondary');
            }
        }

        window.resetSplitFiles = function() {
            splitFile = null;
            splitPages = [];
            splitGrid.innerHTML = '';
            splitControls.classList.add('d-none');
            splitDrop.classList.remove('d-none');
            splitInput.value = "";
        }

        window.updateSplitMode = function(val) {
            document.getElementById('tipe_split_input').value = val;
        }

        // SUBMIT PROSES SPLIT
        window.processSplit = function() {
            // 1. Hitung Halaman yang tersisa
            const pagesToKeep = splitPages.filter(p => p.keep).map(p => p.pageNum);
            
            if(pagesToKeep.length === 0) {
                alert("Anda membuang semua halaman! Sisakan minimal 1 halaman.");
                return;
            }

            // 2. Siapkan String Range (Contoh: "1,3,5,6")
            const rangeString = pagesToKeep.join(',');
            document.getElementById('range_hal_input').value = rangeString;

            // 3. Inject File ke Input Form
            // Kita pakai DataTransfer API untuk mengisi input type="file" secara programatik
            const dt = new DataTransfer();
            dt.items.add(splitFile);
            document.getElementById('realSplitInput').files = dt.files;

            // 4. Submit Form
            document.getElementById('formSplit').submit();
        }

        // Helper Render Thumbnail Umum
        function renderThumbnail(file, containerId) {
            const fileReader = new FileReader();
            fileReader.onload = function() {
                const typedarray = new Uint8Array(this.result);
                pdfjsLib.getDocument(typedarray).promise.then(pdf => pdf.getPage(1)).then(page => {
                    const viewport = page.getViewport({ scale: 0.5 });
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');
                    canvas.height = viewport.height;
                    canvas.width = viewport.width;
                    page.render({ canvasContext: context, viewport: viewport }).promise.then(() => {
                        const el = document.getElementById(containerId);
                        if(el) { el.innerHTML = ''; el.appendChild(canvas); }
                    });
                });
            };
            fileReader.readAsArrayBuffer(file);
        }

    </script>
<?php include "views/footer.php"; ?>
</body>
</html>