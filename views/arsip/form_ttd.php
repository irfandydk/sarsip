<?php
declare(strict_types=1);

$doc = is_array($doc ?? null) ? $doc : [];
$pejabatList = is_array($pejabatList ?? null) ? $pejabatList : [];
$signedPejabatIds = is_array($signedPejabatIds ?? null) ? $signedPejabatIds : [];
$signerId = (int) ($signerId ?? 0);
$activeSigner = is_array($activeSigner ?? null) ? $activeSigner : null;
$pdfViewUrl = (string) ($pdfViewUrl ?? '');
$workerUrl = AppUrlHelper::asset('js/pdf.worker.min.js');
$idDoc = (int) ($doc['id_doc'] ?? 0);
$switchBaseUrl = AppUrlHelper::url('?page=form_ttd&id=' . $idDoc . '&ttd_as=');
?>

<div class="space-y-4"
     id="qr-sign-workspace"
     data-pdf-url="<?= SecurityHelper::e($pdfViewUrl) ?>"
     data-worker-url="<?= SecurityHelper::e($workerUrl) ?>"
     data-switch-base="<?= SecurityHelper::e($switchBaseUrl) ?>">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">Penempatan Tanda Tangan QR</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                Letakkan, geser, dan atur ukuran kode QR pada halaman dokumen PDF sebelum menyimpan.
            </p>
        </div>
        <a href="<?= SecurityHelper::e(AppUrlHelper::url('?page=tanda_tangan')) ?>"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
            &larr; Kembali ke Antrean
        </a>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- Left Control Panel -->
        <div class="space-y-4 lg:col-span-4 xl:col-span-3">
            <div class="card-surface space-y-4 p-4">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Dokumen</div>
                    <div class="mt-1 font-mono text-xs font-bold text-slate-900 dark:text-white">
                        <?= SecurityHelper::e((string) ($doc['nomor_surat'] ?? '-')) ?>
                    </div>
                    <div class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                        <?= SecurityHelper::e((string) ($doc['judul'] ?? '-')) ?>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <div>
                    <label for="signer-selector" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Pejabat Penandatangan
                    </label>
                    <select id="signer-selector"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-role-primary focus:outline-none focus:ring-2 focus:ring-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">— Pilih Pejabat —</option>
                        <?php foreach ($pejabatList as $pj): ?>
                            <?php
                            $pid = (int) ($pj['id_pejabat'] ?? 0);
                            $isAlreadySigned = isset($signedPejabatIds[$pid]);
                            $selected = ($pid === $signerId) ? 'selected' : '';
                            $disabled = $isAlreadySigned ? 'disabled' : '';
                            ?>
                            <option value="<?= $pid ?>" <?= $selected ?> <?= $disabled ?>>
                                <?= SecurityHelper::e((string) ($pj['nama_lengkap'] ?? '') . ($isAlreadySigned ? ' (Sudah TTD)' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($activeSigner !== null): ?>
                        <div class="mt-2 rounded-lg border border-role-border bg-role-soft px-3 py-2 text-xs text-role-soft-text">
                            <div class="font-semibold"><?= SecurityHelper::e((string) ($activeSigner['nama_lengkap'] ?? '')) ?></div>
                            <div class="opacity-80"><?= SecurityHelper::e((string) ($activeSigner['jabatan'] ?? '')) ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <!-- Page & Zoom Controls -->
                <div class="space-y-2.5">
                    <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">Navigasi &amp; Zoom</div>
                    <div class="flex items-center justify-between gap-2">
                        <button type="button" id="btn-prev-page"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            &lsaquo; Hal
                        </button>
                        <span id="page-info" class="text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200">Memuat...</span>
                        <button type="button" id="btn-next-page"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Hal &rsaquo;
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="btn-zoom-out"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Zoom Out
                        </button>
                        <button type="button" id="btn-zoom-in"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Zoom In
                        </button>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <!-- Marker controls -->
                <div class="space-y-2">
                    <button type="button" id="btn-add-qr"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        Letakkan QR Baru
                    </button>
                    <p class="rounded-lg bg-slate-50 p-2.5 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/70 dark:text-slate-400">
                        1. Klik <strong>Letakkan QR Baru</strong>.<br>
                        2. Geser kotak QR ke lokasi tanda tangan.<br>
                        3. Tarik titik pojok kanan bawah untuk ubah ukuran.<br>
                        4. Klik tombol <strong>&times;</strong> atau klik kanan untuk menghapus.
                    </p>
                    <div id="marker-count-label" class="text-center text-xs font-medium text-slate-500 dark:text-slate-400">
                        0 QR ditempatkan
                    </div>
                </div>

                <!-- Submit Form -->
                <form action="<?= SecurityHelper::e(AppUrlHelper::url('?action=proses_ttd')) ?>"
                      method="POST"
                      id="form-ttd"
                      class="pt-2">
                    <?= CsrfHelper::field() ?>
                    <input type="hidden" name="id_doc" value="<?= $idDoc ?>">
                    <input type="hidden" name="signer_id" id="input-signer-id" value="<?= $signerId ?>">
                    <input type="hidden" name="qr_list" id="input-qr-list" value="">

                    <button type="button" id="btn-save-ttd"
                            class="btn-role w-full py-2.5 text-sm font-bold shadow-role-glow">
                        Simpan Tanda Tangan QR
                    </button>
                </form>
            </div>
        </div>

        <!-- Right PDF Viewport -->
        <div class="lg:col-span-8 xl:col-span-9">
            <div class="card-surface overflow-auto bg-slate-700/90 p-4 sm:p-6 dark:bg-slate-900" style="min-height: 75vh; max-height: 82vh;">
                <div id="pdf-loading" class="py-16 text-center text-sm text-slate-200">
                    Memuat dokumen PDF...
                </div>
                <div class="flex justify-center">
                    <div id="pdf-stage" class="relative hidden w-fit select-none shadow-2xl">
                        <canvas id="pdf-canvas" class="block bg-white"></canvas>
                        <div id="marker-layer" class="pointer-events-none absolute inset-0"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('qr-sign-workspace');
    if (!root) return;

    const pdfUrl = root.getAttribute('data-pdf-url') || '';
    const workerUrl = root.getAttribute('data-worker-url') || '';
    const switchBase = root.getAttribute('data-switch-base') || '';

    const pdfjsLib = window['pdfjs-dist/build/pdf'] || window.pdfjsLib;
    if (!pdfjsLib) {
        window.showToast('Pustaka PDF.js gagal dimuat.', 'error', 'Gagal Memuat');
        return;
    }
    pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;

    const stage = document.getElementById('pdf-stage');
    const loadingEl = document.getElementById('pdf-loading');
    const canvas = document.getElementById('pdf-canvas');
    const ctx = canvas.getContext('2d');
    const markerLayer = document.getElementById('marker-layer');
    const pageInfo = document.getElementById('page-info');
    const countLabel = document.getElementById('marker-count-label');
    const signerSelector = document.getElementById('signer-selector');
    const inputSignerId = document.getElementById('input-signer-id');
    const inputQrList = document.getElementById('input-qr-list');
    const formTtd = document.getElementById('form-ttd');

    let pdfDoc = null;
    let pageNum = 1;
    let scale = 1.15;
    let markers = [];
    let seq = 1;

    function updateMarkerCount() {
        countLabel.textContent = markers.length + ' QR ditempatkan';
    }

    function renderMarkers() {
        markerLayer.textContent = '';
        const w = canvas.width;
        const h = canvas.height;
        if (!w || !h) return;

        markers.filter(function (m) { return m.page === pageNum; }).forEach(function (m) {
            const el = document.createElement('div');
            el.className = 'pointer-events-auto absolute flex cursor-grab items-center justify-center rounded border-2 border-dashed border-rose-600 bg-amber-300/75 text-[10px] font-bold text-slate-900 shadow-md';
            const sizePx = Math.max(28, m.w_pct * w);
            el.style.left = (m.x_pct * w) + 'px';
            el.style.top = (m.y_pct * h) + 'px';
            el.style.width = sizePx + 'px';
            el.style.height = sizePx + 'px';

            const label = document.createElement('span');
            label.className = 'pointer-events-none select-none rounded bg-white/80 px-1 py-0.5 text-[10px] font-bold text-slate-900';
            label.textContent = 'QR';
            el.appendChild(label);

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.title = 'Hapus QR ini';
            delBtn.setAttribute('aria-label', 'Hapus posisi QR');
            delBtn.className = 'absolute -right-2.5 -top-2.5 flex h-5 w-5 items-center justify-center rounded-full bg-rose-600 text-[11px] font-bold leading-none text-white shadow hover:bg-rose-700';
            delBtn.textContent = '×';
            delBtn.addEventListener('pointerdown', function (ev) { ev.stopPropagation(); });
            delBtn.addEventListener('click', function (ev) {
                ev.stopPropagation();
                removeMarker(m.id);
            });
            el.appendChild(delBtn);

            const handle = document.createElement('div');
            handle.className = 'absolute -bottom-1.5 -right-1.5 h-3.5 w-3.5 cursor-se-resize rounded-full border-2 border-white bg-rose-600 shadow';
            el.appendChild(handle);

            el.addEventListener('contextmenu', function (ev) {
                ev.preventDefault();
                removeMarker(m.id);
            });

            attachDragAndResize(el, handle, m);
            markerLayer.appendChild(el);
        });

        updateMarkerCount();
    }

    function removeMarker(id) {
        markers = markers.filter(function (m) { return m.id !== id; });
        renderMarkers();
    }

    function attachDragAndResize(el, handle, data) {
        el.addEventListener('pointerdown', function (e) {
            if (e.target === handle || e.target.tagName === 'BUTTON') return;
            e.preventDefault();
            const startX = e.clientX;
            const startY = e.clientY;
            const startLeft = parseFloat(el.style.left) || 0;
            const startTop = parseFloat(el.style.top) || 0;
            el.classList.add('cursor-grabbing');
            el.setPointerCapture(e.pointerId);

            function onMove(ev) {
                const maxL = Math.max(0, canvas.width - el.offsetWidth);
                const maxT = Math.max(0, canvas.height - el.offsetHeight);
                const nextL = Math.max(0, Math.min(startLeft + (ev.clientX - startX), maxL));
                const nextT = Math.max(0, Math.min(startTop + (ev.clientY - startY), maxT));
                el.style.left = nextL + 'px';
                el.style.top = nextT + 'px';
                data.x_pct = nextL / canvas.width;
                data.y_pct = nextT / canvas.height;
            }
            function onUp() {
                el.classList.remove('cursor-grabbing');
                el.removeEventListener('pointermove', onMove);
                el.removeEventListener('pointerup', onUp);
                el.removeEventListener('pointercancel', onUp);
            }
            el.addEventListener('pointermove', onMove);
            el.addEventListener('pointerup', onUp);
            el.addEventListener('pointercancel', onUp);
        });

        handle.addEventListener('pointerdown', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const startX = e.clientX;
            const startSize = parseFloat(el.style.width) || 60;
            const leftPos = parseFloat(el.style.left) || 0;
            const topPos = parseFloat(el.style.top) || 0;
            handle.setPointerCapture(e.pointerId);

            function onMove(ev) {
                const maxAllowed = Math.min(canvas.width - leftPos, canvas.height - topPos);
                const nextSize = Math.max(28, Math.min(startSize + (ev.clientX - startX), maxAllowed));
                el.style.width = nextSize + 'px';
                el.style.height = nextSize + 'px';
                data.w_pct = nextSize / canvas.width;
            }
            function onUp() {
                handle.removeEventListener('pointermove', onMove);
                handle.removeEventListener('pointerup', onUp);
                handle.removeEventListener('pointercancel', onUp);
            }
            handle.addEventListener('pointermove', onMove);
            handle.addEventListener('pointerup', onUp);
            handle.addEventListener('pointercancel', onUp);
        });
    }

    function renderPage(num) {
        if (!pdfDoc) return;
        pdfDoc.getPage(num).then(function (page) {
            const viewport = page.getViewport({ scale: scale });
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            pageInfo.textContent = 'Hal ' + num + ' / ' + pdfDoc.numPages;

            return page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function () {
                loadingEl.classList.add('hidden');
                stage.classList.remove('hidden');
                renderMarkers();
            });
        }).catch(function () {
            window.showToast('Gagal merender halaman dokumen PDF.', 'error', 'Gagal Render');
        });
    }

    pdfjsLib.getDocument({ url: pdfUrl, withCredentials: true }).promise.then(function (loaded) {
        pdfDoc = loaded;
        renderPage(pageNum);
    }).catch(function () {
        loadingEl.textContent = 'Gagal memuat file PDF. Pastikan berkas tersedia.';
        window.showToast('Dokumen PDF gagal dimuat untuk penempatan QR.', 'error', 'Gagal Memuat PDF');
    });

    if (signerSelector) {
        signerSelector.addEventListener('change', function () {
            const nextId = signerSelector.value;
            inputSignerId.value = nextId;
            if (nextId && switchBase) {
                window.location.href = switchBase + encodeURIComponent(nextId);
            }
        });
    }

    document.getElementById('btn-prev-page').addEventListener('click', function () {
        if (pdfDoc && pageNum > 1) {
            pageNum--;
            renderPage(pageNum);
        }
    });
    document.getElementById('btn-next-page').addEventListener('click', function () {
        if (pdfDoc && pageNum < pdfDoc.numPages) {
            pageNum++;
            renderPage(pageNum);
        }
    });
    document.getElementById('btn-zoom-in').addEventListener('click', function () {
        if (pdfDoc && scale < 2.4) {
            scale = Math.round((scale + 0.2) * 100) / 100;
            renderPage(pageNum);
        }
    });
    document.getElementById('btn-zoom-out').addEventListener('click', function () {
        if (pdfDoc && scale > 0.5) {
            scale = Math.round((scale - 0.2) * 100) / 100;
            renderPage(pageNum);
        }
    });

    document.getElementById('btn-add-qr').addEventListener('click', function () {
        if (!pdfDoc) {
            window.showToast('Tunggu hingga dokumen PDF selesai dimuat.', 'warning');
            return;
        }
        markers.push({
            id: seq++,
            page: pageNum,
            x_pct: 0.72,
            y_pct: 0.74,
            w_pct: 0.14,
        });
        renderMarkers();
    });

    document.getElementById('btn-save-ttd').addEventListener('click', function () {
        if (!inputSignerId.value || Number(inputSignerId.value) <= 0) {
            window.showToast('Pilih pejabat penandatangan terlebih dahulu.', 'warning', 'Pejabat Belum Dipilih');
            return;
        }
        if (markers.length === 0) {
            window.showToast('Letakkan minimal satu posisi QR pada dokumen PDF.', 'warning', 'Posisi QR Kosong');
            return;
        }

        const payload = markers.map(function (m) {
            return {
                halaman: m.page,
                x_pct: Math.max(0, Math.min(1, m.x_pct)),
                y_pct: Math.max(0, Math.min(1, m.y_pct)),
                w_pct: Math.max(0.02, Math.min(0.8, m.w_pct)),
            };
        });
        inputQrList.value = JSON.stringify(payload);

        window.confirmAction({
            title: 'Simpan Tanda Tangan QR?',
            text: 'Kode QR validasi akan dibubuhkan pada ' + payload.length + ' posisi di dokumen ini.',
            confirmText: 'Ya, Simpan TTD',
            isDanger: false,
        }).then(function (ok) {
            if (ok) {
                formTtd.submit();
            }
        });
    });
});
</script>
