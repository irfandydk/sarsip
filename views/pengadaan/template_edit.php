<?php
declare(strict_types=1);

$template = is_array($template ?? null) ? $template : [];
$idTpl = (int) ($template['id_template'] ?? 0);
$kode = (string) ($template['kode_dokumen'] ?? '');
$nama = (string) ($template['nama_dokumen'] ?? '');
$kategoriLabel = (string) ($kategoriLabel ?? '');
$isCustomized = !empty($isCustomized);
$isCustom = !empty($template['is_custom']);
$faseOptions = is_array($faseOptions ?? null) ? $faseOptions : [];
if ($faseOptions === []) {
    $faseOptions = ['Persiapan', 'Pemilihan', 'Kontrak', 'Pelaksanaan', 'Serah Terima', 'Pasca Serah Terima'];
}
$currentFase = (string) ($template['fase'] ?? '');
if ($currentFase !== '' && !in_array($currentFase, $faseOptions, true)) {
    $faseOptions[] = $currentFase;
}
$previewUrl = (string) ($previewUrl ?? AppUrlHelper::url('?page=doc_canvas&doc_type=pengadaan_tpl&ref_id=' . $idTpl . '&preview=1'));
$tokenGroups = is_array($tokenGroups ?? null) ? $tokenGroups : [];
$blocks = is_array($template['blocks'] ?? null) ? $template['blocks'] : [];

$e = static fn (mixed $v): string => SecurityHelper::e((string) $v);
$blocksJson = json_encode($blocks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
$tokenGroupsJson = json_encode($tokenGroups, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?: '{}';
?>
<div class="space-y-4">
    <!-- Sticky Header Bar -->
    <div class="surface-card sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 p-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= $e(AppUrlHelper::url('?page=pengadaan_template')) ?>" class="text-xs font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">&larr; Katalog</a>
                <span class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><?= $e($kode) ?></span>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400"><?= $e($kategoriLabel) ?></span>
                <?php if ($isCustomized): ?>
                    <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Dimodifikasi</span>
                <?php else: ?>
                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Standar</span>
                <?php endif; ?>
            </div>
            <h2 class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white"><?= $e($nama) ?></h2>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= $e($previewUrl) ?>" target="_blank" rel="noopener" class="btn-secondary text-xs">
                Pratinjau Live Canvas
            </a>

            <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_reset')) ?>"
                  method="POST"
                  class="inline"
                  data-confirm="Kembalikan seluruh redaksi template <?= $e($kode) ?> (<?= $e($kategoriLabel) ?>) ke standar pabrik? Perubahan manual pada template ini akan ditimpa."
                  data-confirm-title="Reset ke Standar"
                  data-confirm-ok="Ya, Reset"
                  data-confirm-danger="1">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="id_template" value="<?= $idTpl ?>">
                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                    Reset ke Standar
                </button>
            </form>

            <button type="submit" form="tplEditForm" class="btn-role text-xs font-bold">
                Simpan Redaksi
            </button>
        </div>
    </div>

    <?php if ($isCustom): ?>
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-violet-200 bg-violet-50/70 px-4 py-2.5 text-xs text-violet-900 dark:border-violet-500/30 dark:bg-violet-500/10 dark:text-violet-200">
            <span class="rounded border border-violet-300 bg-white px-1.5 py-0.5 font-mono text-[10px] font-bold dark:border-violet-500/40 dark:bg-slate-900">KUSTOM</span>
            Template ini dibuat/diduplikat operator (bukan template pabrik) dan dapat dihapus dari katalog.
        </div>
    <?php endif; ?>

    <details class="surface-card p-4">
        <summary class="cursor-pointer select-none text-xs font-bold text-slate-800 dark:text-slate-100">Metadata Template (nama, fase, urutan, bernomor, orientasi, KOP)</summary>
        <form action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_meta')) ?>" method="POST" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <?= CsrfHelper::field() ?>
            <input type="hidden" name="id_template" value="<?= $idTpl ?>">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nama Dokumen</label>
                <input type="text" name="nama_dokumen" value="<?= $e($nama) ?>" required maxlength="200"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Fase</label>
                <select name="fase" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <?php foreach ($faseOptions as $f): ?>
                        <option value="<?= $e($f) ?>" <?= $f === $currentFase ? 'selected' : '' ?>><?= $e($f) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Urutan</label>
                <input type="number" name="urutan" step="0.5" min="0" max="999" value="<?= $e((string) ($template['urutan'] ?? 99)) ?>"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Orientasi</label>
                <select name="orientation" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <option value="portrait" <?= ($template['orientation'] ?? '') !== 'landscape' ? 'selected' : '' ?>>Portrait</option>
                    <option value="landscape" <?= ($template['orientation'] ?? '') === 'landscape' ? 'selected' : '' ?>>Landscape</option>
                </select>
            </div>
            <div class="flex flex-col gap-1.5 pt-4">
                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="use_kop" value="1" <?= !empty($template['use_kop']) ? 'checked' : '' ?> class="h-3.5 w-3.5 rounded border-slate-300">
                    Gunakan KOP
                </label>
                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="is_numbered" value="1" <?= !empty($template['is_numbered']) ? 'checked' : '' ?> class="h-3.5 w-3.5 rounded border-slate-300">
                    Bernomor
                </label>
            </div>
            <div class="flex items-end lg:col-span-6">
                <button type="submit" class="btn-secondary text-xs">Simpan Metadata</button>
            </div>
        </form>
    </details>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <!-- Main Structured Block Editor -->
        <div class="xl:col-span-8 space-y-3">
            <form id="tplEditForm" method="POST" action="<?= $e(AppUrlHelper::url('?action=pengadaan_template_update')) ?>">
                <?= CsrfHelper::field() ?>
                <input type="hidden" name="id_template" value="<?= $idTpl ?>">
                <input type="hidden" name="blocks_payload" id="tplBlocksPayload" value="[]">
                <div class="flex flex-wrap items-center gap-2">
                    <select id="tplAddBlockType"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="">+ Tambah blok non-struktural...</option>
                        <option value="paragraf">Paragraf</option>
                        <option value="subjudul">Subjudul</option>
                        <option value="judul">Judul</option>
                        <option value="pasal">Pasal</option>
                        <option value="kv_table">Tabel Kunci-Nilai</option>
                        <option value="info_box_table">Kotak Info</option>
                        <option value="daftar">Daftar Bernomor</option>
                        <option value="ketentuan_tab">Tabel Ketentuan</option>
                        <option value="tembusan">Tembusan</option>
                        <option value="page_break">Pemisah Halaman</option>
                        <option value="kepala_surat">Kepala Surat</option>
                        <option value="tujuan">Tujuan Surat</option>
                        <option value="data_table">Tabel Statis</option>
                        <option value="kuitansi_header">Header Kuitansi</option>
                        <option value="sskk_table">Tabel SSKK</option>
                        <option value="ssuk_clauses">Klausul SSUK</option>
                    </select>
                    <button type="button" id="tplAddBlockBtn" class="btn-secondary text-xs">Tambah Blok</button>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Blok struktural (KOP, tanda tangan, foto grid, tabel dinamis) tidak dapat ditambah/dihapus.</span>
                </div>
                <div id="tplBlocksContainer" class="mt-3 space-y-3"></div>
            </form>
        </div>

        <!-- Inline Quick-Insert {{token}} Reference Chips -->
        <aside class="xl:col-span-4">
            <div class="surface-card sticky top-36 space-y-3 p-4">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-900 dark:text-white">Sisip Cepat Token <code>{{...}}</code></h3>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Klik token untuk menyisipkan di posisi kursor kotak teks aktif. Gunakan <code>**teks**</code> untuk cetak tebal.</p>
                </div>

                <input type="search" id="tplTokenSearch" placeholder="Filter token..."
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">

                <div id="tplTokenGroups" class="max-h-[60vh] space-y-3 overflow-y-auto pr-1">
                    <?php foreach ($tokenGroups as $groupName => $tokens): ?>
                        <div data-tok-group>
                            <div class="mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?= $e($groupName) ?></div>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($tokens as $tok): ?>
                                    <button type="button"
                                            data-tok-chip="<?= $e('{{' . $tok . '}}') ?>"
                                            class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[10px] text-slate-700 transition hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-emerald-500 dark:hover:bg-emerald-500/20 dark:hover:text-emerald-300">
                                        <?= $e('{{' . $tok . '}}') ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

<script id="tplBlocksData" type="application/json"><?= $blocksJson ?></script>
<script>
(function () {
    'use strict';

    const rawEl = document.getElementById('tplBlocksData');
    const container = document.getElementById('tplBlocksContainer');
    const form = document.getElementById('tplEditForm');
    const payloadInput = document.getElementById('tplBlocksPayload');
    const tokenSearch = document.getElementById('tplTokenSearch');
    if (!rawEl || !container || !form || !payloadInput) return;

    let blocks = [];
    try {
        blocks = JSON.parse(rawEl.textContent || '[]');
    } catch (err) {
        blocks = [];
    }

    let lastFocused = null;
    document.addEventListener('focusin', function (ev) {
        const t = ev.target;
        if (t && (t.tagName === 'TEXTAREA' || (t.tagName === 'INPUT' && t.type === 'text')) && container.contains(t)) {
            lastFocused = t;
        }
    });

    function el(tag, attrs, text) {
        const node = document.createElement(tag);
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                if (k === 'className') {
                    node.className = attrs[k];
                } else {
                    node.setAttribute(k, attrs[k]);
                }
            });
        }
        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }
        return node;
    }

    function isStructural(block) {
        const t = String(block.type || '').toLowerCase();
        if (t === 'kop' || t === 'tanda_tangan' || t === 'foto_grid') return true;
        if (t === 'data_table') {
            const src = String(block.source || '').toLowerCase().trim();
            return src !== '' && src !== 'static';
        }
        return false;
    }

    function inputClass() {
        return 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';
    }

    function makeField(labelText, value, onChange, multiline, rows) {
        const wrap = el('div', { className: 'space-y-1' });
        if (labelText) {
            wrap.appendChild(el('label', { className: 'block text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400' }, labelText));
        }
        const ctrl = multiline
            ? el('textarea', { className: inputClass() + ' font-mono leading-relaxed', rows: String(rows || 3) })
            : el('input', { type: 'text', className: inputClass() + ' font-mono' });
        ctrl.value = value !== undefined && value !== null ? String(value) : '';
        ctrl.addEventListener('input', function () {
            onChange(ctrl.value);
        });
        wrap.appendChild(ctrl);
        return wrap;
    }

    function smallBtn(label, onClick, isDanger) {
        const cls = isDanger
            ? 'rounded border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300'
            : 'rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300';
        const b = el('button', { type: 'button', className: cls }, label);
        b.addEventListener('click', onClick);
        return b;
    }

    function renderAll() {
        while (container.firstChild) {
            container.removeChild(container.firstChild);
        }

        blocks.forEach(function (block, blockIdx) {
            const type = String(block.type || '');
            const locked = isStructural(block);
            const card = el('section', { className: 'surface-card p-4 space-y-3' });

            const hdr = el('div', { className: 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800' });
            const left = el('div', { className: 'flex flex-wrap items-center gap-2' });
            left.appendChild(el('span', { className: 'rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200' }, block.id || '-'));
            left.appendChild(el('span', { className: 'text-xs font-bold text-slate-900 dark:text-white' }, type));
            if (locked) {
                left.appendChild(el('span', { className: 'rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300' }, 'Blok Struktural'));
            }
            hdr.appendChild(left);
            if (type === 'data_table') {
                hdr.appendChild(el('span', { className: 'font-mono text-[10px] text-slate-500 dark:text-slate-400' }, 'source: ' + (block.source || 'static')));
            }
            if (!locked) {
                const ctrls = el('div', { className: 'flex flex-wrap items-center gap-1' });
                ctrls.appendChild(smallBtn('↑', function () {
                    if (blockIdx > 0) {
                        const tmp = blocks[blockIdx - 1];
                        blocks[blockIdx - 1] = block;
                        blocks[blockIdx] = tmp;
                        renderAll();
                    }
                }));
                ctrls.appendChild(smallBtn('↓', function () {
                    if (blockIdx < blocks.length - 1) {
                        const tmp = blocks[blockIdx + 1];
                        blocks[blockIdx + 1] = block;
                        blocks[blockIdx] = tmp;
                        renderAll();
                    }
                }));
                ctrls.appendChild(smallBtn('Hapus Blok', function () {
                    blocks.splice(blockIdx, 1);
                    renderAll();
                }, true));
                hdr.appendChild(ctrls);
            }
            card.appendChild(hdr);

            if (!locked) {
                const layout = el('div', { className: 'flex flex-wrap items-end gap-2' });
                const alignSel = el('select', { className: inputClass() + ' w-auto' });
                [['', 'Align default'], ['left', 'Kiri'], ['center', 'Tengah'], ['right', 'Kanan'], ['justify', 'Justify']].forEach(function (pair) {
                    alignSel.appendChild(el('option', { value: pair[0] }, pair[1]));
                });
                alignSel.value = block.align || '';
                alignSel.addEventListener('change', function () {
                    if (alignSel.value === '') { delete block.align; } else { block.align = alignSel.value; }
                });
                layout.appendChild(alignSel);

                const indWrap = el('div', { className: 'space-y-1' });
                indWrap.appendChild(el('label', { className: 'block text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400' }, 'Indent (cm)'));
                const indIn = el('input', { type: 'number', step: '0.1', min: '0', max: '8', className: inputClass() + ' w-20' });
                indIn.value = block.indent_cm !== undefined && block.indent_cm !== null ? String(block.indent_cm) : '';
                indIn.addEventListener('input', function () {
                    if (indIn.value === '') { delete block.indent_cm; } else { block.indent_cm = parseFloat(indIn.value); }
                });
                indWrap.appendChild(indIn);
                layout.appendChild(indWrap);

                [['bold', 'Tebal'], ['italic', 'Miring']].forEach(function (pair) {
                    const lbl = el('label', { className: 'inline-flex items-center gap-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300' });
                    const cb = el('input', { type: 'checkbox', className: 'h-3.5 w-3.5 rounded border-slate-300' });
                    cb.checked = !!block[pair[0]];
                    cb.addEventListener('change', function () {
                        if (cb.checked) { block[pair[0]] = true; } else { delete block[pair[0]]; }
                    });
                    lbl.appendChild(cb);
                    lbl.appendChild(document.createTextNode(pair[1]));
                    layout.appendChild(lbl);
                });
                card.appendChild(layout);
            }

            const body = el('div', { className: 'space-y-2.5' });

            if (type === 'kop') {
                body.appendChild(el('p', { className: 'text-xs text-slate-500 dark:text-slate-400' }, 'KOP Surat Resmi murni Basarnas E-SAR (otomatis dari Pengaturan Satker).'));
            } else if (type === 'page_break') {
                body.appendChild(el('p', { className: 'text-xs text-slate-500 dark:text-slate-400' }, 'Pemisah halaman eksplisit pada pratinjau cetak & ekspor Word.'));
            } else if (type === 'foto_grid') {
                body.appendChild(el('p', { className: 'text-xs text-slate-500 dark:text-slate-400' }, 'Grid foto dokumentasi LPP otomatis (sebelum, pelaksanaan, sesudah).'));
            } else if (type === 'judul') {
                body.appendChild(makeField('Judul Utama', block.title || '', function (v) { block.title = v; }, false));
                body.appendChild(makeField('Subjudul (1 baris per entri)', (block.subtitles || []).join('\n'), function (v) {
                    block.subtitles = v === '' ? [] : v.split('\n');
                }, true, 2));
                if (Object.prototype.hasOwnProperty.call(block, 'nomor_template')) {
                    body.appendChild(makeField('Format Nomor', block.nomor_template || '', function (v) { block.nomor_template = v; }, false));
                }
            } else if (type === 'kepala_surat') {
                const g = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-2' });
                ['kota_tanggal', 'nomor', 'sifat', 'lampiran'].forEach(function (k) {
                    g.appendChild(makeField(k, block[k] || '', function (v) { block[k] = v; }, false));
                });
                body.appendChild(g);
                body.appendChild(makeField('hal', block.hal || '', function (v) { block.hal = v; }, true, 2));
            } else if (type === 'tujuan') {
                body.appendChild(makeField('Baris Tujuan (1 baris per entri)', (block.lines || []).join('\n'), function (v) {
                    block.lines = v === '' ? [] : v.split('\n');
                }, true, 3));
            } else if (type === 'subjudul') {
                body.appendChild(makeField('Teks Subjudul', block.text || '', function (v) { block.text = v; }, false));
            } else if (type === 'paragraf') {
                const rowCount = Math.max(2, Math.min(8, Math.ceil(String(block.text || '').length / 95)));
                body.appendChild(makeField('Teks Paragraf', block.text || '', function (v) { block.text = v; }, true, rowCount));
            } else if (type === 'pasal') {
                const g = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-3' });
                g.appendChild(makeField('Nomor Pasal', block.nomor || '', function (v) { block.nomor = v; }, false));
                const jw = makeField('Judul Pasal', block.judul || '', function (v) { block.judul = v; }, false);
                jw.className += ' sm:col-span-2';
                g.appendChild(jw);
                body.appendChild(g);
            } else if (type === 'kv_table' || type === 'info_box_table') {
                if (!Array.isArray(block.rows)) block.rows = [];
                block.rows.forEach(function (r, rIdx) {
                    const row = el('div', { className: 'flex items-start gap-2 rounded-lg border border-slate-100 bg-slate-50/70 p-2 dark:border-slate-800 dark:bg-slate-800/40' });
                    const g = el('div', { className: 'flex-1 grid grid-cols-1 gap-2 sm:grid-cols-3' });
                    g.appendChild(makeField('Label', r.label || '', function (v) { r.label = v; }, false));
                    const vw = makeField('Nilai', r.value || '', function (v) { r.value = v; }, true, 1);
                    vw.className += ' sm:col-span-2';
                    g.appendChild(vw);
                    row.appendChild(g);
                    row.appendChild(smallBtn('Hapus Baris', function () {
                        block.rows.splice(rIdx, 1);
                        renderAll();
                    }, true));
                    body.appendChild(row);
                });
                body.appendChild(smallBtn('+ Tambah Baris', function () {
                    block.rows.push({ label: '', value: '' });
                    renderAll();
                }, false));
            } else if (type === 'ketentuan_tab') {
                if (!Array.isArray(block.rows)) block.rows = [];
                block.rows.forEach(function (r, rIdx) {
                    const row = el('div', { className: 'flex items-start gap-2 rounded-lg border border-slate-100 bg-slate-50/70 p-2 dark:border-slate-800 dark:bg-slate-800/40' });
                    const g = el('div', { className: 'flex-1 grid grid-cols-1 gap-2 sm:grid-cols-12' });
                    const nW = makeField('No', r.num || '', function (v) { r.num = v; }, false); nW.className += ' sm:col-span-1';
                    const lW = makeField('Label', r.label || '', function (v) { r.label = v; }, false); lW.className += ' sm:col-span-4';
                    const vW = makeField('Isi', r.value || '', function (v) { r.value = v; }, true, 2); vW.className += ' sm:col-span-7';
                    g.appendChild(nW); g.appendChild(lW); g.appendChild(vW);
                    row.appendChild(g);
                    row.appendChild(smallBtn('Hapus Baris', function () {
                        block.rows.splice(rIdx, 1);
                        renderAll();
                    }, true));
                    body.appendChild(row);
                });
                body.appendChild(smallBtn('+ Tambah Baris', function () {
                    block.rows.push({ num: String(block.rows.length + 1) + '.', label: '', value: '' });
                    renderAll();
                }, false));
            } else if (type === 'daftar') {
                if (!Array.isArray(block.items)) block.items = [];
                block.items.forEach(function (item, idx) {
                    const row = el('div', { className: 'flex items-start gap-2 rounded-lg border border-slate-100 bg-slate-50/70 p-2 dark:border-slate-800 dark:bg-slate-800/40' });
                    row.appendChild(el('span', { className: 'mt-1.5 font-mono text-[10px] font-bold text-slate-600 dark:text-slate-400 w-5 shrink-0' }, (idx + 1) + '.'));
                    const fields = el('div', { className: 'flex-1 grid grid-cols-1 gap-2 sm:grid-cols-4' });
                    if (Object.prototype.hasOwnProperty.call(item, 'label')) {
                        fields.appendChild(makeField('Label', item.label || '', function (v) { item.label = v; }, false));
                        const tw = makeField('Teks', item.text || '', function (v) { item.text = v; }, true, 2);
                        tw.className += ' sm:col-span-3';
                        fields.appendChild(tw);
                    } else {
                        const tw = makeField('', item.text || '', function (v) { item.text = v; }, true, 2);
                        tw.className += ' sm:col-span-4';
                        fields.appendChild(tw);
                    }
                    row.appendChild(fields);
                    row.appendChild(smallBtn('Hapus', function () {
                        block.items.splice(idx, 1);
                        renderAll();
                    }, true));
                    body.appendChild(row);
                });
                body.appendChild(smallBtn('+ Tambah Item Daftar', function () {
                    block.items.push({ text: '' });
                    renderAll();
                }, false));
            } else if (type === 'tembusan') {
                if (!Array.isArray(block.items)) block.items = [];
                block.items.forEach(function (item, idx) {
                    const row = el('div', { className: 'flex items-center gap-2' });
                    const fw = makeField('', item, function (v) { block.items[idx] = v; }, false);
                    fw.className += ' flex-1';
                    row.appendChild(fw);
                    row.appendChild(smallBtn('Hapus', function () {
                        block.items.splice(idx, 1);
                        renderAll();
                    }, true));
                    body.appendChild(row);
                });
                body.appendChild(smallBtn('+ Tambah Tembusan', function () {
                    block.items.push('');
                    renderAll();
                }, false));
            } else if (type === 'tanda_tangan') {
                const g = el('div', { className: 'grid grid-cols-1 gap-3 sm:grid-cols-2' });
                (block.columns || []).forEach(function (col, cIdx) {
                    const box = el('div', { className: 'rounded-lg border border-slate-200 p-3 space-y-2 dark:border-slate-700' });
                    box.appendChild(el('div', { className: 'text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400' }, 'Kolom TTD ' + (cIdx + 1)));
                    box.appendChild(makeField('Baris Jabatan', (col.lines || []).join('\n'), function (v) {
                        col.lines = v === '' ? [] : v.split('\n');
                    }, true, 3));
                    box.appendChild(makeField('Nama', col.nama || '', function (v) { col.nama = v; }, false));
                    box.appendChild(makeField('NIP / Peran', col.nip_or_role || '', function (v) { col.nip_or_role = v; }, false));
                    if (Object.prototype.hasOwnProperty.call(col, 'meterai')) {
                        box.appendChild(makeField('Meterai', col.meterai || '', function (v) { col.meterai = v; }, false));
                    }
                    g.appendChild(box);
                });
                body.appendChild(g);
            } else if (type === 'kuitansi_header') {
                const g = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-2' });
                ['ta_label', 'ta_value', 'mak_label', 'mak_value', 'title', 'nomor', 'jumlah_box'].forEach(function (k) {
                    g.appendChild(makeField(k, block[k] || '', function (v) { block[k] = v; }, false));
                });
                body.appendChild(g);
                ['sudah_terima', 'uang_sejumlah', 'untuk_pembayaran', 'catatan_pajak'].forEach(function (k) {
                    body.appendChild(makeField(k, block[k] || '', function (v) { block[k] = v; }, true, 2));
                });
                if (block.penerimaan_ttd) {
                    const pt = block.penerimaan_ttd;
                    body.appendChild(makeField('TTD Penerima (baris)', (pt.lines || []).join('\n'), function (v) { pt.lines = v === '' ? [] : v.split('\n'); }, true, 3));
                    const g2 = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-3' });
                    g2.appendChild(makeField('Nama Penerima', pt.nama || '', function (v) { pt.nama = v; }, false));
                    g2.appendChild(makeField('Peran Penerima', pt.nip_or_role || '', function (v) { pt.nip_or_role = v; }, false));
                    g2.appendChild(makeField('Meterai', pt.meterai || '', function (v) { pt.meterai = v; }, false));
                    body.appendChild(g2);
                }
            } else if (type === 'data_table') {
                if (!locked && Array.isArray(block.static_rows)) {
                    body.appendChild(el('div', { className: 'text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400' }, 'Baris Tabel Statis'));
                    const smColsMap = { 1: 'sm:grid-cols-1', 2: 'sm:grid-cols-2', 3: 'sm:grid-cols-3', 4: 'sm:grid-cols-4' };
                    block.static_rows.forEach(function (sRow, rIdx) {
                        const smColsCls = smColsMap[Math.max(1, Math.min(4, sRow.length))] || 'sm:grid-cols-1';
                        const row = el('div', { className: 'grid grid-cols-1 items-end gap-2 ' + smColsCls });
                        sRow.forEach(function (cellVal, cIdx) {
                            row.appendChild(makeField('Kol ' + (cIdx + 1), cellVal, function (v) { block.static_rows[rIdx][cIdx] = v; }, true, 1));
                        });
                        row.appendChild(smallBtn('Hapus Baris', function () {
                            block.static_rows.splice(rIdx, 1);
                            renderAll();
                        }, true));
                        body.appendChild(row);
                    });
                    const staticColCount = Math.max(
                        1,
                        (Array.isArray(block.columns) && block.columns.length ? block.columns.length : 0)
                            || (block.static_rows[0] ? block.static_rows[0].length : 0)
                            || 3
                    );
                    body.appendChild(smallBtn('+ Tambah Baris Tabel', function () {
                        block.static_rows.push(new Array(staticColCount).fill(''));
                        renderAll();
                    }, false));
                } else {
                    body.appendChild(el('p', { className: 'text-xs text-slate-500 dark:text-slate-400' }, 'Tabel dinamis otomatis terisi dari data kontrak / kalkulasi HPS & BAKN.'));
                }
                if (Array.isArray(block.summary_rows) && block.summary_rows.length > 0) {
                    body.appendChild(el('div', { className: 'pt-1 text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400' }, 'Baris Ringkasan'));
                    block.summary_rows.forEach(function (sr) {
                        const g = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-2' });
                        g.appendChild(makeField('Label', sr.label || '', function (v) { sr.label = v; }, false));
                        g.appendChild(makeField('Nilai', sr.value || '', function (v) { sr.value = v; }, false));
                        body.appendChild(g);
                    });
                }
            } else if (type === 'sskk_table') {
                if (!Array.isArray(block.rows)) block.rows = [];
                block.rows.forEach(function (r, rIdx) {
                    const box = el('div', { className: 'rounded-lg border border-slate-200 p-3 space-y-2 dark:border-slate-700' });
                    const top = el('div', { className: 'flex items-center justify-between gap-2' });
                    top.appendChild(el('span', { className: 'font-mono text-[10px] font-bold text-slate-500' }, 'Baris #' + (rIdx + 1)));
                    top.appendChild(smallBtn('Hapus Baris', function () { block.rows.splice(rIdx, 1); renderAll(); }, true));
                    box.appendChild(top);
                    const g = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-3' });
                    const kw = makeField('Klausul', r.klausul || '', function (v) { r.klausul = v; }, false); kw.className += ' sm:col-span-2';
                    g.appendChild(kw);
                    g.appendChild(makeField('No. SSUK', r.no_ssuk || '', function (v) { r.no_ssuk = v; }, false));
                    box.appendChild(g);
                    const isiText = (r.isi || []).map(function (i) { return typeof i === 'string' ? i : (i.t || ''); }).join('\n');
                    box.appendChild(makeField('Isi (1 baris per paragraf)', isiText, function (v) {
                        const lines = v === '' ? [] : v.split('\n');
                        r.isi = lines.map(function (line, li) {
                            const prev = (r.isi && r.isi[li] && typeof r.isi[li] === 'object') ? r.isi[li] : {};
                            return prev.b ? { t: line, b: true } : { t: line };
                        });
                    }, true, 2));
                    body.appendChild(box);
                });
                body.appendChild(smallBtn('+ Tambah Baris SSKK', function () {
                    block.rows.push({ klausul: '', no_ssuk: '', isi: [{ t: '' }] });
                    renderAll();
                }, false));
            } else if (type === 'ssuk_clauses') {
                const gH = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-2' });
                ['spk_title', 'spk_subtitle', 'ssuk_title', 'ssuk_subtitle'].forEach(function (k) {
                    if (Object.prototype.hasOwnProperty.call(block, k)) {
                        gH.appendChild(makeField(k, block[k] || '', function (v) { block[k] = v; }, false));
                    }
                });
                body.appendChild(gH);

                // SPK terms
                if (!Array.isArray(block.spk_terms)) block.spk_terms = [];
                const detSpk = el('details', { className: 'rounded-lg border border-slate-200 p-2.5 dark:border-slate-700' });
                detSpk.appendChild(el('summary', { className: 'cursor-pointer text-xs font-bold text-slate-800 dark:text-slate-100' }, 'Syarat Umum SPK (' + block.spk_terms.length + ' pasal)'));
                const spkWrap = el('div', { className: 'mt-2 space-y-2' });
                block.spk_terms.forEach(function (st, idx) {
                    const box = el('div', { className: 'rounded border border-slate-100 bg-slate-50/70 p-2 space-y-1.5 dark:border-slate-800 dark:bg-slate-800/40' });
                    const top = el('div', { className: 'flex items-center justify-between gap-2' });
                    top.appendChild(el('span', { className: 'font-mono text-[10px] font-bold text-slate-500' }, (st.n || '') + ' ' + (st.judul || '')));
                    top.appendChild(smallBtn('Hapus', function () { block.spk_terms.splice(idx, 1); renderAll(); }, true));
                    box.appendChild(top);
                    const hg = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-4' });
                    hg.appendChild(makeField('No', st.n || '', function (v) { st.n = v; }, false));
                    const jw = makeField('Judul', st.judul || '', function (v) { st.judul = v; }, false); jw.className += ' sm:col-span-3';
                    hg.appendChild(jw);
                    box.appendChild(hg);
                    const isiStr = (st.isi || []).map(function (i) { return typeof i === 'string' ? i : (i.t || ''); }).join('\n');
                    box.appendChild(makeField('Ayat (1 baris per entri)', isiStr, function (v) {
                        const prevArr = Array.isArray(st.isi) ? st.isi : [];
                        st.isi = (v === '' ? [] : v.split('\n')).map(function (line, li) {
                            const p = prevArr[li] && typeof prevArr[li] === 'object' ? Object.assign({}, prevArr[li]) : {};
                            p.t = line;
                            return p;
                        });
                    }, true, 2));
                    spkWrap.appendChild(box);
                });
                spkWrap.appendChild(smallBtn('+ Tambah Pasal SPK', function () {
                    block.spk_terms.push({ n: String(block.spk_terms.length + 1) + '.', judul: 'PASAL BARU', isi: [{ t: '' }] });
                    renderAll();
                }, false));
                detSpk.appendChild(spkWrap);
                body.appendChild(detSpk);

                // SSUK items
                if (!Array.isArray(block.ssuk_items)) block.ssuk_items = [];
                const detSsuk = el('details', { className: 'rounded-lg border border-slate-200 p-2.5 dark:border-slate-700' });
                detSsuk.appendChild(el('summary', { className: 'cursor-pointer text-xs font-bold text-slate-800 dark:text-slate-100' }, 'Pasal SSUK (' + block.ssuk_items.length + ' entri)'));
                const ssukWrap = el('div', { className: 'mt-2 space-y-2' });
                block.ssuk_items.forEach(function (si, idx) {
                    const box = el('div', { className: 'rounded border border-slate-100 bg-slate-50/70 p-2 space-y-1.5 dark:border-slate-800 dark:bg-slate-800/40' });
                    const isBab = Object.prototype.hasOwnProperty.call(si, 'bab');
                    const top = el('div', { className: 'flex items-center justify-between gap-2' });
                    top.appendChild(el('span', { className: 'font-mono text-[10px] font-bold text-slate-500' }, (isBab ? 'BAB ' : 'PASAL ') + (si.n || '') + ' ' + (isBab ? si.bab : si.judul)));
                    top.appendChild(smallBtn('Hapus', function () { block.ssuk_items.splice(idx, 1); renderAll(); }, true));
                    box.appendChild(top);
                    if (isBab) {
                        const hg = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-4' });
                        hg.appendChild(makeField('Kode', si.n || '', function (v) { si.n = v; }, false));
                        const bw = makeField('Nama Bab', si.bab || '', function (v) { si.bab = v; }, false); bw.className += ' sm:col-span-3';
                        hg.appendChild(bw);
                        box.appendChild(hg);
                    } else {
                        const hg = el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-4' });
                        hg.appendChild(makeField('No', si.n || '', function (v) { si.n = v; }, false));
                        const jw = makeField('Judul', si.judul || '', function (v) { si.judul = v; }, false); jw.className += ' sm:col-span-3';
                        hg.appendChild(jw);
                        box.appendChild(hg);
                        const isiStr = (si.isi || []).map(function (i) { return typeof i === 'string' ? i : (i.t || ''); }).join('\n');
                        box.appendChild(makeField('Ayat (1 baris per entri)', isiStr, function (v) {
                            const prevArr = Array.isArray(si.isi) ? si.isi : [];
                            si.isi = (v === '' ? [] : v.split('\n')).map(function (line, li) {
                                const p = prevArr[li] && typeof prevArr[li] === 'object' ? Object.assign({}, prevArr[li]) : {};
                                p.t = line;
                                return p;
                            });
                        }, true, 2));
                    }
                    ssukWrap.appendChild(box);
                });
                ssukWrap.appendChild(smallBtn('+ Tambah Pasal SSUK', function () {
                    block.ssuk_items.push({ n: '', judul: 'Klausul Baru', isi: [{ t: '' }] });
                    renderAll();
                }, false));
                detSsuk.appendChild(ssukWrap);
                body.appendChild(detSsuk);
            }

            card.appendChild(body);
            container.appendChild(card);
        });
    }

    // Token chip click -> insert at cursor of last focused input/textarea
    document.querySelectorAll('[data-tok-chip]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tok = btn.getAttribute('data-tok-chip') || '';
            if (!tok) return;
            if (!lastFocused || !container.contains(lastFocused)) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Klik salah satu kotak teks redaksi terlebih dahulu.', 'info', 'Sisip Token');
                }
                return;
            }
            const start = typeof lastFocused.selectionStart === 'number' ? lastFocused.selectionStart : lastFocused.value.length;
            const end = typeof lastFocused.selectionEnd === 'number' ? lastFocused.selectionEnd : start;
            const val = lastFocused.value;
            lastFocused.value = val.slice(0, start) + tok + val.slice(end);
            lastFocused.focus();
            lastFocused.setSelectionRange(start + tok.length, start + tok.length);
            lastFocused.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    if (tokenSearch) {
        tokenSearch.addEventListener('input', function () {
            const q = tokenSearch.value.trim().toLowerCase();
            document.querySelectorAll('[data-tok-group]').forEach(function (grp) {
                let any = false;
                grp.querySelectorAll('[data-tok-chip]').forEach(function (chip) {
                    const txt = (chip.getAttribute('data-tok-chip') || '').toLowerCase();
                    const match = q === '' || txt.indexOf(q) !== -1;
                    chip.style.display = match ? '' : 'none';
                    if (match) any = true;
                });
                grp.style.display = any ? '' : 'none';
            });
        });
    }

    const addBlockType = document.getElementById('tplAddBlockType');
    const addBlockBtn = document.getElementById('tplAddBlockBtn');
    if (addBlockBtn && addBlockType) {
        addBlockBtn.addEventListener('click', function () {
            const t = addBlockType.value;
            if (!t) return;
            const uid = t + '_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5);
            const defaults = {
                paragraf: { id: uid, type: 'paragraf', text: '', align: 'justify', editable: true },
                subjudul: { id: uid, type: 'subjudul', text: '', editable: true },
                judul: { id: uid, type: 'judul', title: '', subtitles: [] },
                pasal: { id: uid, type: 'pasal', nomor: '', judul: '' },
                kv_table: { id: uid, type: 'kv_table', rows: [{ label: '', value: '' }], label_cm: 4.2 },
                info_box_table: { id: uid, type: 'info_box_table', rows: [{ label: '', value: '' }], label_cm: 4.2 },
                daftar: { id: uid, type: 'daftar', style: 'decimal', start: 1, indent_cm: 0, items: [{ text: '' }], editable: true },
                ketentuan_tab: { id: uid, type: 'ketentuan_tab', rows: [{ num: '1.', label: '', value: '' }] },
                tembusan: { id: uid, type: 'tembusan', items: [] },
                page_break: { id: uid, type: 'page_break' },
                kepala_surat: { id: uid, type: 'kepala_surat', kota_tanggal: '', nomor: '', sifat: '', lampiran: '', hal: '' },
                tujuan: { id: uid, type: 'tujuan', lines: [] },
                data_table: {
                    id: uid, type: 'data_table', source: 'static',
                    columns: [
                        { key: 'c0', header: 'Kolom 1', align: 'left', width_cm: 8 },
                        { key: 'c1', header: 'Kolom 2', align: 'left', width_cm: 8 }
                    ],
                    static_rows: [['', '']],
                    summary_rows: []
                },
                kuitansi_header: {
                    id: uid, type: 'kuitansi_header', ta_label: 'Tahun Anggaran', ta_value: '{{tahun_anggaran}}',
                    mak_label: 'Mata Anggaran', mak_value: '', title: 'KUITANSI', nomor: '', sudah_terima: '',
                    uang_sejumlah: '', untuk_pembayaran: '', jumlah_box: '', catatan_pajak: '',
                    penerimaan_ttd: { lines: [], nama: '', nip_or_role: '', meterai: '' }
                },
                sskk_table: { id: uid, type: 'sskk_table', rows: [] },
                ssuk_clauses: { id: uid, type: 'ssuk_clauses', include_spk_terms: false, spk_title: '', spk_subtitle: '', ssuk_title: '', ssuk_subtitle: '', spk_terms: [], ssuk_items: [] }
            };
            blocks.push(defaults[t] || { id: uid, type: t });
            addBlockType.value = '';
            renderAll();
            const cards = container.querySelectorAll('section.surface-card');
            if (cards.length > 0) {
                cards[cards.length - 1].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    form.addEventListener('submit', function () {
        payloadInput.value = JSON.stringify(blocks);
    });

    renderAll();
})();
</script>
