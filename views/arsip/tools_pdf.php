<?php
declare(strict_types=1);

$gsAvailable = !empty($gsAvailable);
$maxPdfMb = (int) ($maxPdfMb ?? 20);
$maxMergeFiles = (int) ($maxMergeFiles ?? 20);
$mergeUrl = AppUrlHelper::url('?action=pdf_merge');
$splitUrl = AppUrlHelper::url('?action=pdf_split');
$workerUrl = AppUrlHelper::asset('js/pdf.worker.min.js');
?>

<div class="space-y-6"
     id="pdf-tools-root"
     data-merge-url="<?= SecurityHelper::e($mergeUrl) ?>"
     data-split-url="<?= SecurityHelper::e($splitUrl) ?>"
     data-worker-url="<?= SecurityHelper::e($workerUrl) ?>"
     data-max-mb="<?= $maxPdfMb ?>"
     data-max-merge="<?= $maxMergeFiles ?>">

    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">Alat PDF (Gabung &amp; Pisah)</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                Gabungkan beberapa PDF atau pilih halaman tertentu secara visual dengan aman.
            </p>
        </div>
        <span class="inline-flex w-fit items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium <?= $gsAvailable ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' ?>">
            <span class="h-2 w-2 rounded-full <?= $gsAvailable ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
            Normalisasi Ghostscript: <?= $gsAvailable ? 'Aktif' : 'Standar (FPDI)' ?>
        </span>
    </div>

    <!-- Main Card -->
    <div class="card-surface overflow-hidden">
        <!-- Tab Bar -->
        <div class="flex flex-wrap gap-2 border-b border-slate-200 bg-slate-50/70 px-4 pt-3 dark:border-slate-800 dark:bg-slate-900/50" role="tablist">
            <button type="button"
                    role="tab"
                    data-pdf-tab="merge"
                    aria-selected="true"
                    class="rounded-t-lg border border-b-0 border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-role-primary dark:border-slate-700 dark:bg-slate-900">
                Gabungkan (Merge)
            </button>
            <button type="button"
                    role="tab"
                    data-pdf-tab="split"
                    aria-selected="false"
                    class="rounded-t-lg border border-b-0 border-transparent px-4 py-2.5 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                Pisahkan (Visual Splitter)
            </button>
        </div>

        <!-- TAB 1: MERGE -->
        <div id="pane-merge" role="tabpanel" class="space-y-5 p-5">
            <div class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-xs text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-200">
                <strong>Petunjuk:</strong> Unggah minimal 2 file PDF (maks. <?= $maxMergeFiles ?> file, <?= $maxPdfMb ?> MB/file), seret kartu untuk mengatur urutan, lalu klik <strong>Proses Gabungkan PDF</strong>.
            </div>

            <div id="merge-drop-zone"
                 tabindex="0"
                 role="button"
                 aria-label="Pilih atau seret file PDF untuk digabungkan"
                 class="flex min-h-[160px] cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center transition hover:border-role-primary hover:bg-role-soft/40 dark:border-slate-700 dark:bg-slate-800/40 dark:hover:border-role-primary">
                <svg class="mb-2 h-10 w-10 text-role-primary" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                <div class="text-sm font-bold text-slate-800 dark:text-slate-100">Klik atau seret file PDF ke sini</div>
                <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Hanya menerima berkas .pdf</div>
                <input type="file" id="merge-file-input" multiple accept=".pdf,application/pdf" class="sr-only">
            </div>

            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    Urutan File (<span id="merge-count">0</span>)
                </h2>
                <button type="button" id="btn-merge-reset"
                        class="text-xs font-semibold text-rose-600 hover:underline dark:text-rose-400">
                    Reset Daftar
                </button>
            </div>

            <div id="merge-grid"
                 class="flex min-h-[140px] flex-wrap items-start gap-4 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                <div id="merge-empty" class="w-full py-10 text-center text-xs text-slate-400">
                    Belum ada file PDF dipilih.
                </div>
            </div>

            <div class="flex justify-end">
                <button type="button" id="btn-merge-submit" class="btn-role px-6 py-2.5 text-sm font-bold">
                    Proses Gabungkan PDF
                </button>
            </div>
        </div>

        <!-- TAB 2: SPLIT -->
        <div id="pane-split" role="tabpanel" class="hidden space-y-5 p-5">
            <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                <strong>Petunjuk:</strong> Unggah 1 file PDF. Klik tombol <strong>&times;</strong> pada halaman yang ingin dibuang, atau ketik rentang halaman manual (contoh: <code>1,3-5</code>).
            </div>

            <div id="split-drop-zone"
                 tabindex="0"
                 role="button"
                 aria-label="Pilih 1 file PDF untuk dipisahkan"
                 class="flex min-h-[160px] cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center transition hover:border-amber-500 hover:bg-amber-50/40 dark:border-slate-700 dark:bg-slate-800/40 dark:hover:border-amber-500">
                <svg class="mb-2 h-10 w-10 text-amber-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z"/>
                </svg>
                <div class="text-sm font-bold text-slate-800 dark:text-slate-100">Pilih 1 file PDF untuk dipisahkan</div>
                <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Maksimal <?= $maxPdfMb ?> MB</div>
                <input type="file" id="split-file-input" accept=".pdf,application/pdf" class="sr-only">
            </div>

            <div id="split-controls" class="hidden space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <span id="split-filename" class="max-w-xs truncate"></span>
                        <span id="split-page-badge" class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-200">0 Halaman</span>
                    </div>
                    <button type="button" id="btn-split-reset"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        Ganti File
                    </button>
                </div>

                <div id="split-grid"
                     class="flex min-h-[140px] flex-wrap items-start gap-4 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 dark:border-slate-800 dark:bg-slate-950/40"></div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 md:col-span-5 dark:border-slate-800 dark:bg-slate-800/50">
                        <label for="split-range-input" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                            Rentang Halaman (opsional)
                        </label>
                        <input type="text"
                               id="split-range-input"
                               placeholder="Otomatis dari pilihan visual, mis. 1,3-5"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Jika dikosongkan, sistem memakai halaman bertanda <strong>Simpan</strong>.
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 md:col-span-4 dark:border-slate-800 dark:bg-slate-800/50">
                        <div class="mb-2 text-xs font-bold text-slate-700 dark:text-slate-300">Mode Keluaran</div>
                        <div class="space-y-2 text-xs">
                            <label class="flex cursor-pointer items-center gap-2 text-slate-700 dark:text-slate-200">
                                <input type="radio" name="split_mode" value="range" checked class="text-role-primary focus:ring-role-primary">
                                Gabung jadi 1 file PDF (Extract)
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-slate-700 dark:text-slate-200">
                                <input type="radio" name="split_mode" value="all" class="text-role-primary focus:ring-role-primary">
                                Pisah per halaman (ZIP Burst)
                            </label>
                        </div>
                    </div>

                    <div class="flex items-end md:col-span-3">
                        <button type="button" id="btn-split-submit"
                                class="w-full rounded-lg bg-amber-500 px-4 py-3 text-sm font-bold text-slate-950 transition hover:bg-amber-600">
                            Proses Pisahkan PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="pdf-loading-overlay"
     class="fixed inset-0 z-50 hidden flex-col items-center justify-center bg-slate-900/60 backdrop-blur-sm">
    <div class="rounded-2xl border border-slate-200 bg-white px-8 py-6 text-center shadow-2xl dark:border-slate-700 dark:bg-slate-900">
        <div class="mx-auto mb-3 h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-orange-600"></div>
        <div id="pdf-loading-text" class="text-sm font-bold text-slate-900 dark:text-white">Memproses PDF...</div>
        <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Mohon tunggu sebentar.</div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('pdf-tools-root');
    if (!root) return;

    const mergeUrl = root.getAttribute('data-merge-url') || '';
    const splitUrl = root.getAttribute('data-split-url') || '';
    const workerUrl = root.getAttribute('data-worker-url') || '';
    const maxBytes = (Number(root.getAttribute('data-max-mb')) || 20) * 1024 * 1024;
    const maxMerge = Number(root.getAttribute('data-max-merge')) || 20;

    const pdfjsLib = window['pdfjs-dist/build/pdf'] || window.pdfjsLib;
    if (pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;
    }

    const overlay = document.getElementById('pdf-loading-overlay');
    const overlayText = document.getElementById('pdf-loading-text');
    function showLoading(msg) {
        overlayText.textContent = msg;
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }
    function hideLoading() {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
    }

    function downloadBlob(blob, filename) {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.setTimeout(function () { window.URL.revokeObjectURL(url); }, 1000);
    }

    // Tabs
    const tabButtons = root.querySelectorAll('[data-pdf-tab]');
    const paneMerge = document.getElementById('pane-merge');
    const paneSplit = document.getElementById('pane-split');
    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-pdf-tab');
            tabButtons.forEach(function (b) {
                const active = b === btn;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
                b.className = active
                    ? 'rounded-t-lg border border-b-0 border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-role-primary dark:border-slate-700 dark:bg-slate-900'
                    : 'rounded-t-lg border border-b-0 border-transparent px-4 py-2.5 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100';
            });
            paneMerge.classList.toggle('hidden', target !== 'merge');
            paneSplit.classList.toggle('hidden', target !== 'split');
        });
    });

    function renderFirstPageThumb(file, container) {
        if (!pdfjsLib) {
            container.textContent = 'PDF';
            return;
        }
        const reader = new FileReader();
        reader.onload = function () {
            const data = new Uint8Array(this.result);
            pdfjsLib.getDocument(data).promise
                .then(function (pdf) { return pdf.getPage(1); })
                .then(function (page) {
                    const vp = page.getViewport({ scale: 0.4 });
                    const cvs = document.createElement('canvas');
                    cvs.width = vp.width;
                    cvs.height = vp.height;
                    cvs.className = 'max-h-full max-w-full bg-white shadow-sm';
                    return page.render({ canvasContext: cvs.getContext('2d'), viewport: vp }).promise.then(function () {
                        container.textContent = '';
                        container.appendChild(cvs);
                    });
                })
                .catch(function () {
                    container.textContent = 'Pratinjau tidak tersedia';
                });
        };
        reader.readAsArrayBuffer(file);
    }

    // ===== TAB 1: MERGE =====
    let mergeFiles = [];
    const mergeDrop = document.getElementById('merge-drop-zone');
    const mergeInput = document.getElementById('merge-file-input');
    const mergeGrid = document.getElementById('merge-grid');
    const mergeEmpty = document.getElementById('merge-empty');
    const mergeCount = document.getElementById('merge-count');

    if (typeof window.Sortable === 'function') {
        new window.Sortable(mergeGrid, {
            animation: 150,
            draggable: '.merge-card',
            ghostClass: 'opacity-40',
        });
    }

    function updateMergeCount() {
        const count = mergeGrid.querySelectorAll('.merge-card').length;
        mergeCount.textContent = String(count);
        mergeEmpty.classList.toggle('hidden', count > 0);
    }

    function addMergeFiles(fileList) {
        Array.from(fileList || []).forEach(function (file) {
            if (!file.name.toLowerCase().endsWith('.pdf') && file.type !== 'application/pdf') {
                window.showToast('File "' + file.name + '" bukan berformat PDF.', 'warning');
                return;
            }
            if (file.size > maxBytes) {
                window.showToast('File "' + file.name + '" melebihi batas ukuran.', 'warning');
                return;
            }
            if (mergeFiles.length >= maxMerge) {
                window.showToast('Maksimal ' + maxMerge + ' file per penggabungan.', 'warning');
                return;
            }

            const id = Date.now() + '-' + Math.random().toString(36).slice(2, 9);
            mergeFiles.push({ id: id, file: file });

            const card = document.createElement('div');
            card.className = 'merge-card relative w-36 cursor-grab rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 dark:border-slate-700 dark:bg-slate-900';
            card.setAttribute('data-id', id);

            const del = document.createElement('button');
            del.type = 'button';
            del.setAttribute('aria-label', 'Hapus file ' + file.name);
            del.className = 'absolute -right-2 -top-2 z-10 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-rose-600 text-xs font-bold text-white shadow hover:bg-rose-700';
            del.textContent = '×';
            del.addEventListener('click', function () {
                card.remove();
                mergeFiles = mergeFiles.filter(function (item) { return item.id !== id; });
                updateMergeCount();
            });
            card.appendChild(del);

            const thumb = document.createElement('div');
            thumb.className = 'flex h-32 items-center justify-center rounded-t-xl bg-slate-100 p-2 text-[10px] text-slate-400 dark:bg-slate-800';
            thumb.textContent = 'Memuat...';
            card.appendChild(thumb);

            const info = document.createElement('div');
            info.className = 'border-t border-slate-100 p-2 text-center dark:border-slate-800';
            const nameEl = document.createElement('div');
            nameEl.className = 'truncate text-[11px] font-semibold text-slate-700 dark:text-slate-200';
            nameEl.title = file.name;
            nameEl.textContent = file.name;
            const sizeEl = document.createElement('div');
            sizeEl.className = 'text-[10px] text-slate-400';
            sizeEl.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
            info.appendChild(nameEl);
            info.appendChild(sizeEl);
            card.appendChild(info);

            mergeGrid.appendChild(card);
            renderFirstPageThumb(file, thumb);
            updateMergeCount();
        });
    }

    mergeDrop.addEventListener('click', function () { mergeInput.click(); });
    mergeDrop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); mergeInput.click(); } });
    mergeDrop.addEventListener('dragover', function (e) { e.preventDefault(); mergeDrop.classList.add('border-role-primary'); });
    mergeDrop.addEventListener('dragleave', function () { mergeDrop.classList.remove('border-role-primary'); });
    mergeDrop.addEventListener('drop', function (e) {
        e.preventDefault();
        mergeDrop.classList.remove('border-role-primary');
        addMergeFiles(e.dataTransfer.files);
    });
    mergeInput.addEventListener('change', function () {
        addMergeFiles(mergeInput.files);
        mergeInput.value = '';
    });

    document.getElementById('btn-merge-reset').addEventListener('click', function () {
        mergeGrid.querySelectorAll('.merge-card').forEach(function (el) { el.remove(); });
        mergeFiles = [];
        updateMergeCount();
    });

    document.getElementById('btn-merge-submit').addEventListener('click', function () {
        const orderedCards = Array.from(mergeGrid.querySelectorAll('.merge-card'));
        if (orderedCards.length < 2) {
            window.showToast('Pilih minimal 2 file PDF untuk digabungkan.', 'warning', 'File Kurang');
            return;
        }

        const formData = new FormData();
        orderedCards.forEach(function (card) {
            const id = card.getAttribute('data-id');
            const entry = mergeFiles.find(function (f) { return f.id === id; });
            if (entry) formData.append('files[]', entry.file);
        });

        showLoading('Menggabungkan ' + orderedCards.length + ' file PDF...');
        window.apiFetch(mergeUrl, { method: 'POST', body: formData })
            .then(function (res) {
                const ct = (res.headers.get('content-type') || '').toLowerCase();
                if (!res.ok || !ct.includes('application/pdf')) {
                    return res.json().catch(function () { return {}; }).then(function (err) {
                        throw new Error(err.message || 'Gagal menggabungkan file PDF.');
                    });
                }
                return res.blob();
            })
            .then(function (blob) {
                downloadBlob(blob, 'Merged_ESAR_' + Date.now() + '.pdf');
                window.showToast('Dokumen PDF berhasil digabungkan.', 'success', 'Berhasil');
            })
            .catch(function (err) {
                window.showToast(err.message || 'Terjadi kesalahan saat menggabungkan PDF.', 'error', 'Gagal');
            })
            .finally(hideLoading);
    });

    // ===== TAB 2: VISUAL SPLIT =====
    let splitFile = null;
    let splitPages = [];
    const splitDrop = document.getElementById('split-drop-zone');
    const splitInput = document.getElementById('split-file-input');
    const splitControls = document.getElementById('split-controls');
    const splitGrid = document.getElementById('split-grid');
    const splitFilename = document.getElementById('split-filename');
    const splitPageBadge = document.getElementById('split-page-badge');
    const splitRangeInput = document.getElementById('split-range-input');

    function resetSplit() {
        splitFile = null;
        splitPages = [];
        splitGrid.textContent = '';
        splitRangeInput.value = '';
        splitInput.value = '';
        splitControls.classList.add('hidden');
        splitDrop.classList.remove('hidden');
    }

    function loadSplitFile(file) {
        if (!file) return;
        if (!file.name.toLowerCase().endsWith('.pdf') && file.type !== 'application/pdf') {
            window.showToast('Harap pilih file berformat PDF.', 'warning');
            return;
        }
        if (file.size > maxBytes) {
            window.showToast('Ukuran file melebihi batas maksimum.', 'warning');
            return;
        }

        splitFile = file;
        splitFilename.textContent = file.name;
        splitDrop.classList.add('hidden');
        splitControls.classList.remove('hidden');
        splitGrid.textContent = '';
        splitPages = [];

        if (!pdfjsLib) {
            window.showToast('Pustaka PDF.js gagal dimuat.', 'error');
            return;
        }

        showLoading('Membaca halaman PDF...');
        const reader = new FileReader();
        reader.onload = function () {
            const bytes = new Uint8Array(this.result);
            pdfjsLib.getDocument(bytes).promise.then(function (pdf) {
                splitPageBadge.textContent = pdf.numPages + ' Halaman';
                const tasks = [];

                for (let i = 1; i <= pdf.numPages; i++) {
                    const state = { pageNum: i, keep: true };
                    splitPages.push(state);

                    const card = document.createElement('div');
                    card.className = 'relative w-36 rounded-xl border border-slate-200 bg-white shadow-sm transition dark:border-slate-700 dark:bg-slate-900';

                    const toggleBtn = document.createElement('button');
                    toggleBtn.type = 'button';
                    toggleBtn.className = 'absolute -right-2 -top-2 z-10 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-rose-600 text-xs font-bold text-white shadow hover:bg-rose-700';
                    toggleBtn.textContent = '×';
                    toggleBtn.title = 'Buang atau kembalikan halaman ' + i;
                    card.appendChild(toggleBtn);

                    const thumb = document.createElement('div');
                    thumb.className = 'flex h-32 items-center justify-center rounded-t-xl bg-slate-100 p-2 text-[10px] text-slate-400 dark:bg-slate-800';
                    thumb.textContent = '...';
                    card.appendChild(thumb);

                    const info = document.createElement('div');
                    info.className = 'flex items-center justify-between border-t border-slate-100 px-2.5 py-1.5 text-[11px] dark:border-slate-800';
                    const titleEl = document.createElement('span');
                    titleEl.className = 'font-semibold text-slate-700 dark:text-slate-200';
                    titleEl.textContent = 'Hal ' + i;
                    const badgeEl = document.createElement('span');
                    badgeEl.className = 'rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300';
                    badgeEl.textContent = 'Simpan';
                    info.appendChild(titleEl);
                    info.appendChild(badgeEl);
                    card.appendChild(info);

                    toggleBtn.addEventListener('click', function () {
                        state.keep = !state.keep;
                        if (state.keep) {
                            card.classList.remove('opacity-40', 'scale-95');
                            badgeEl.className = 'rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300';
                            badgeEl.textContent = 'Simpan';
                            toggleBtn.className = 'absolute -right-2 -top-2 z-10 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-rose-600 text-xs font-bold text-white shadow hover:bg-rose-700';
                            toggleBtn.textContent = '×';
                        } else {
                            card.classList.add('opacity-40', 'scale-95');
                            badgeEl.className = 'rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300';
                            badgeEl.textContent = 'Dibuang';
                            toggleBtn.className = 'absolute -right-2 -top-2 z-10 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-slate-600 text-xs font-bold text-white shadow hover:bg-slate-700';
                            toggleBtn.textContent = '↺';
                        }
                    });

                    splitGrid.appendChild(card);

                    tasks.push(
                        pdf.getPage(i).then(function (page) {
                            const vp = page.getViewport({ scale: 0.35 });
                            const cvs = document.createElement('canvas');
                            cvs.width = vp.width;
                            cvs.height = vp.height;
                            cvs.className = 'max-h-full max-w-full bg-white shadow-sm';
                            return page.render({ canvasContext: cvs.getContext('2d'), viewport: vp }).promise.then(function () {
                                thumb.textContent = '';
                                thumb.appendChild(cvs);
                            });
                        })
                    );
                }

                return Promise.all(tasks);
            }).catch(function () {
                window.showToast('Gagal membaca file PDF. Pastikan file tidak rusak atau diproteksi.', 'error', 'Gagal Membaca');
                resetSplit();
            }).finally(hideLoading);
        };
        reader.readAsArrayBuffer(file);
    }

    splitDrop.addEventListener('click', function () { splitInput.click(); });
    splitDrop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); splitInput.click(); } });
    splitDrop.addEventListener('dragover', function (e) { e.preventDefault(); splitDrop.classList.add('border-amber-500'); });
    splitDrop.addEventListener('dragleave', function () { splitDrop.classList.remove('border-amber-500'); });
    splitDrop.addEventListener('drop', function (e) {
        e.preventDefault();
        splitDrop.classList.remove('border-amber-500');
        if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            loadSplitFile(e.dataTransfer.files[0]);
        }
    });
    splitInput.addEventListener('change', function () {
        if (splitInput.files && splitInput.files.length > 0) {
            loadSplitFile(splitInput.files[0]);
        }
    });
    document.getElementById('btn-split-reset').addEventListener('click', resetSplit);

    document.getElementById('btn-split-submit').addEventListener('click', function () {
        if (!splitFile) {
            window.showToast('Pilih 1 file PDF terlebih dahulu.', 'warning');
            return;
        }
        const manualRange = splitRangeInput.value.trim();
        let rangeString = manualRange;
        if (rangeString === '') {
            const kept = splitPages.filter(function (p) { return p.keep; }).map(function (p) { return p.pageNum; });
            if (kept.length === 0) {
                window.showToast('Sisakan minimal 1 halaman untuk diproses.', 'warning', 'Semua Dibuang');
                return;
            }
            rangeString = kept.join(',');
        } else if (!/^\s*\d+(?:\s*-\s*\d+)?(?:\s*,\s*\d+(?:\s*-\s*\d+)?)*\s*$/.test(rangeString)) {
            window.showToast('Format rentang halaman tidak valid. Contoh: 1,3-5', 'warning', 'Format Salah');
            return;
        }

        const modeEl = root.querySelector('input[name="split_mode"]:checked');
        const mode = modeEl ? modeEl.value : 'range';

        const formData = new FormData();
        formData.append('file_pdf', splitFile);
        formData.append('range_hal', rangeString);
        formData.append('mode_output', mode);

        showLoading('Memisahkan halaman PDF...');
        window.apiFetch(splitUrl, { method: 'POST', body: formData })
            .then(function (res) {
                const ct = (res.headers.get('content-type') || '').toLowerCase();
                const expectedCt = mode === 'all' ? 'application/zip' : 'application/pdf';
                if (!res.ok || !ct.includes(expectedCt)) {
                    return res.json().catch(function () { return {}; }).then(function (err) {
                        throw new Error(err.message || 'Gagal memisahkan file PDF.');
                    });
                }
                return res.blob();
            })
            .then(function (blob) {
                const ext = mode === 'all' ? '.zip' : '.pdf';
                downloadBlob(blob, 'Split_ESAR_' + Date.now() + ext);
                window.showToast('Pemisahan PDF berhasil diselesaikan.', 'success', 'Berhasil');
            })
            .catch(function (err) {
                window.showToast(err.message || 'Terjadi kesalahan saat memisahkan PDF.', 'error', 'Gagal');
            })
            .finally(hideLoading);
    });
});
</script>
