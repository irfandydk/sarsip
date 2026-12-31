/**
 * Multi-category item groups & Excel paste engine (direct table Ctrl+V + modal TSV paste)
 * - Pure-digit rupiah sanitization (strips Rp/IDR/thousand separators/decimal cents)
 * - Live DPP + PPN 12% (11/12 * DPP * 12%) + Total Akhir calculation
 * - Uses window.showToast & window.confirmAction exclusively (no native browser dialogs)
 */
(function (window, document) {
    'use strict';

    const container = document.getElementById('pkGroupContainer');
    const modal = document.getElementById('pkModalPaste');
    if (!container) return;

    let activeGroupCard = null;
    let parsedCache = [];

    function api() {
        return window.PengadaanKontrakForm || {
            parseRupiah: function (v) {
                let s = String(v || '').trim().replace(/^(rp|idr)\.?\s*/i, '').replace(/\s+/g, '');
                s = s.replace(/[,.]\d{1,2}$/, '').replace(/\D/g, '');
                return parseInt(s, 10) || 0;
            },
            formatRibuan: function (n) { return Math.round(Number(n) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 }); },
            formatRupiah: function (n) { return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 }); },
            formatInputRibuan: function () {},
            syncNilaiKontrakDariRincian: function () {},
            config: {},
        };
    }

    function notify(msg, type, title) {
        if (typeof window.showToast === 'function') {
            window.showToast(msg, type || 'info', title || '');
        }
    }

    function romawi(num) {
        const map = [[1000, 'M'], [900, 'CM'], [500, 'D'], [400, 'CD'], [100, 'C'], [90, 'XC'], [50, 'L'], [40, 'XL'], [10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']];
        let out = '';
        let n = num;
        map.forEach(function (pair) {
            while (n >= pair[0]) {
                out += pair[1];
                n -= pair[0];
            }
        });
        return out || 'I';
    }

    function cleanVolume(val) {
        let s = String(val ?? '').trim();
        if (!s) return 1;
        if (s.includes(',') && s.includes('.')) s = s.replace(/\./g, '').replace(',', '.');
        else if (s.includes(',')) s = s.replace(',', '.');
        s = s.replace(/[^0-9.-]/g, '');
        const n = parseFloat(s);
        return Number.isNaN(n) || n <= 0 ? 1 : n;
    }

    function cleanExcelText(val) {
        let s = String(val ?? '').trim();
        if (s.startsWith('"') && s.endsWith('"') && s.length >= 2) {
            s = s.slice(1, -1).replace(/""/g, '"').trim();
        }
        return s;
    }

    function parseTsv(rawText) {
        if (!rawText || !rawText.trim()) return [];
        const lines = rawText.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
        while (lines.length && lines[lines.length - 1].trim() === '') lines.pop();
        let rows = lines.map(function (ln) { return ln.split('\t').map(cleanExcelText); });
        if (rows.length > 1) {
            const head = rows[0].join(' ').toLowerCase();
            if ((head.includes('uraian') || head.includes('nama item') || head.includes('nama barang') || head.includes('pekerjaan')) &&
                (head.includes('vol') || head.includes('satuan') || head.includes('harga') || head.includes('spek'))) {
                rows.shift();
            }
        }
        return rows;
    }

    function mapRows(rawRows, targetKey) {
        const ORDER = ['nama_item', 'spesifikasi', 'volume', 'satuan', 'harga_satuan'];
        const startIdx = Math.max(0, ORDER.indexOf(targetKey || 'nama_item'));
        const out = [];
        rawRows.forEach(function (cols) {
            if (!cols.length || cols.every(function (c) { return c.trim() === ''; })) return;
            const obj = { nama_item: '', spesifikasi: '', volume: 1, satuan: 'Unit', harga_satuan: 0 };
            if (cols.length === 1) {
                const v = cols[0];
                if (targetKey === 'volume') obj.volume = cleanVolume(v);
                else if (targetKey === 'harga_satuan') obj.harga_satuan = api().parseRupiah(v);
                else obj[targetKey] = v;
                obj._onlyKey = targetKey;
            } else {
                cols.forEach(function (v, cIdx) {
                    const key = ORDER[startIdx + cIdx];
                    if (!key) return;
                    if (key === 'volume') obj.volume = cleanVolume(v);
                    else if (key === 'harga_satuan') obj.harga_satuan = api().parseRupiah(v);
                    else if (key === 'satuan') obj.satuan = v || 'Unit';
                    else obj[key] = v;
                });
            }
            out.push(obj);
        });
        return out;
    }

    function recalcAll() {
        const cards = Array.from(container.querySelectorAll('.pk-group-card'));
        let grandDpp = 0;
        let globalIdx = 0;

        cards.forEach(function (card, gIdx) {
            const rom = romawi(gIdx + 1);
            const badge = card.querySelector('.pk-group-roman');
            if (badge) badge.textContent = rom;
            const katInput = card.querySelector('.pk-group-name');
            const katName = (katInput && katInput.value.trim()) ? katInput.value.trim() : ('Kelompok ' + rom);
            const lblSub = card.querySelector('.pk-group-sublabel');
            if (lblSub) lblSub.textContent = katName;

            let subtotal = 0;
            card.querySelectorAll('.pk-item-row').forEach(function (tr, rIdx) {
                const noCell = tr.querySelector('.pk-item-no');
                if (noCell) noCell.textContent = String(rIdx + 1);
                const katHidden = tr.querySelector('.pk-item-kat');
                if (katHidden) katHidden.value = katName;

                const vol = cleanVolume(tr.querySelector('.pk-item-vol')?.value || 1);
                const hrgEl = tr.querySelector('.pk-item-harga');
                const hrg = hrgEl ? api().parseRupiah(hrgEl.value) : 0;
                const tot = Math.round(vol * hrg);
                const totEl = tr.querySelector('.pk-item-total');
                if (totEl) totEl.value = api().formatRibuan(tot);
                subtotal += tot;

                tr.querySelectorAll('input[name^="items["]').forEach(function (inp) {
                    inp.name = inp.name.replace(/items\[\d*\]/, 'items[' + globalIdx + ']');
                });
                globalIdx++;
            });

            const subEl = card.querySelector('.pk-group-subtotal');
            if (subEl) subEl.textContent = api().formatRupiah(subtotal);
            grandDpp += subtotal;
        });

        const ppnLbl = document.getElementById('pkPpnLabel');
        const nonPkp = !!(document.getElementById('pk_non_pkp')?.checked);
        if (ppnLbl) ppnLbl.textContent = nonPkp ? 'PPN 0% (Non-PKP)' : 'PPN 12% (11/12 × DPP)';
        const grandPpn = nonPkp ? 0 : Math.round((11 / 12) * grandDpp * 0.12);
        const grandTotal = grandDpp + grandPpn;

        const dppInp = document.getElementById('pkInputDpp');
        const ppnInp = document.getElementById('pkInputPpn');
        if (dppInp) dppInp.value = String(grandDpp);
        if (ppnInp) ppnInp.value = String(grandPpn);

        const dppTxt = document.getElementById('pkSummaryDpp');
        const ppnTxt = document.getElementById('pkSummaryPpn');
        const totTxt = document.getElementById('pkSummaryTotal');
        if (dppTxt) dppTxt.textContent = api().formatRupiah(grandDpp);
        if (ppnTxt) ppnTxt.textContent = api().formatRupiah(grandPpn);
        if (totTxt) totTxt.textContent = api().formatRupiah(grandTotal);

        api().syncNilaiKontrakDariRincian(grandTotal);
    }

    function addItemRow(card, data) {
        const tbody = card.querySelector('.pk-group-body');
        if (!tbody) return null;
        const d = data || {};
        const tr = document.createElement('tr');
        tr.className = 'pk-item-row';

        const tdNo = document.createElement('td');
        tdNo.className = 'pk-item-no px-2 py-1.5 text-center font-mono text-slate-400';

        function makeInput(cls, name, val, ph, type) {
            const inp = document.createElement('input');
            inp.type = type || 'text';
            inp.name = name;
            inp.value = val;
            inp.placeholder = ph || '';
            inp.className = cls + ' w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800';
            return inp;
        }

        const tdNama = document.createElement('td');
        tdNama.className = 'px-1.5 py-1.5';
        const inpNama = makeInput('pk-item-nama', 'items[0][nama_item]', d.nama_item || '', 'Uraian item');
        const inpKat = document.createElement('input');
        inpKat.type = 'hidden';
        inpKat.name = 'items[0][kategori]';
        inpKat.className = 'pk-item-kat';
        tdNama.append(inpNama, inpKat);

        const tdSpek = document.createElement('td');
        tdSpek.className = 'px-1.5 py-1.5';
        tdSpek.appendChild(makeInput('pk-item-spek', 'items[0][spesifikasi]', d.spesifikasi || '', 'Spesifikasi'));

        const tdVol = document.createElement('td');
        tdVol.className = 'px-1.5 py-1.5';
        const inpVol = makeInput('pk-item-vol text-center font-mono tabular-nums', 'items[0][volume]', d.volume !== undefined ? String(d.volume) : '1', '1', 'number');
        inpVol.step = 'any';
        inpVol.min = '0.01';
        inpVol.addEventListener('input', recalcAll);
        tdVol.appendChild(inpVol);

        const tdSat = document.createElement('td');
        tdSat.className = 'px-1.5 py-1.5';
        tdSat.appendChild(makeInput('pk-item-sat', 'items[0][satuan]', d.satuan || 'Unit', 'Unit'));

        const tdHrg = document.createElement('td');
        tdHrg.className = 'px-1.5 py-1.5';
        const inpHrg = makeInput('pk-item-harga pk-rupiah text-right font-mono tabular-nums', 'items[0][harga_satuan]', api().formatRibuan(api().parseRupiah(d.harga_satuan || 0)), '0');
        inpHrg.inputMode = 'numeric';
        inpHrg.addEventListener('focus', function () { if (inpHrg.value === '0') inpHrg.value = ''; });
        inpHrg.addEventListener('blur', function () { if (inpHrg.value.trim() === '') { inpHrg.value = '0'; recalcAll(); } });
        inpHrg.addEventListener('input', function () { api().formatInputRibuan(inpHrg); recalcAll(); });
        tdHrg.appendChild(inpHrg);

        const tdTot = document.createElement('td');
        tdTot.className = 'px-1.5 py-1.5';
        const inpTot = makeInput('pk-item-total text-right font-mono font-bold tabular-nums bg-slate-100 dark:bg-slate-800/60', 'items[0][total_harga]', '0', '0');
        inpTot.readOnly = true;
        inpTot.tabIndex = -1;
        tdTot.appendChild(inpTot);

        const tdDel = document.createElement('td');
        tdDel.className = 'px-1.5 py-1.5 text-center';
        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.textContent = '×';
        btnDel.title = 'Hapus baris';
        btnDel.className = 'rounded px-2 py-1 text-sm font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30';
        btnDel.addEventListener('click', function () { tr.remove(); recalcAll(); });
        tdDel.appendChild(btnDel);

        tr.append(tdNo, tdNama, tdSpek, tdVol, tdSat, tdHrg, tdTot, tdDel);
        tbody.appendChild(tr);
        recalcAll();
        return tr;
    }

    function addGroup(kategoriName, rows) {
        const card = document.createElement('div');
        card.className = 'pk-group-card rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/30';

        const header = document.createElement('div');
        header.className = 'mb-2.5 flex flex-wrap items-center justify-between gap-2';

        const left = document.createElement('div');
        left.className = 'flex flex-1 items-center gap-2 min-w-[220px]';
        const roman = document.createElement('span');
        roman.className = 'pk-group-roman inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-emerald-100 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300';
        const katInp = document.createElement('input');
        katInp.type = 'text';
        katInp.value = kategoriName || 'Rincian Pekerjaan';
        katInp.placeholder = 'Nama kelompok item';
        katInp.className = 'pk-group-name flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white';
        katInp.addEventListener('input', recalcAll);
        left.append(roman, katInp);

        const actions = document.createElement('div');
        actions.className = 'flex items-center gap-1.5';
        const btnPaste = document.createElement('button');
        btnPaste.type = 'button';
        btnPaste.textContent = 'Paste ke Kelompok Ini';
        btnPaste.className = 'btn-secondary px-2.5 py-1 text-[11px]';
        btnPaste.addEventListener('click', function () { openPasteModal(card); });
        const btnRow = document.createElement('button');
        btnRow.type = 'button';
        btnRow.textContent = '+ Baris';
        btnRow.className = 'btn-role px-2.5 py-1 text-[11px]';
        btnRow.addEventListener('click', function () { addItemRow(card); });
        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.textContent = 'Hapus';
        btnDel.className = 'tbl-btn-danger';
        btnDel.addEventListener('click', function () {
            if (container.querySelectorAll('.pk-group-card').length <= 1) {
                notify('Minimal harus ada 1 kelompok item.', 'warning', 'Tidak Dapat Dihapus');
                return;
            }
            const removeFn = function () { card.remove(); recalcAll(); };
            if (typeof window.confirmAction === 'function') {
                window.confirmAction({
                    title: 'Hapus Kelompok?',
                    text: 'Seluruh baris item di kelompok ini akan dihapus.',
                    confirmText: 'Ya, Hapus',
                    isDanger: true,
                }).then(function (ok) { if (ok) removeFn(); });
            }
        });
        actions.append(btnPaste, btnRow, btnDel);
        header.append(left, actions);

        const tableWrap = document.createElement('div');
        tableWrap.className = 'overflow-x-auto rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900';
        const table = document.createElement('table');
        table.className = 'w-full text-left text-xs';
        const thead = document.createElement('thead');
        thead.className = 'border-b border-slate-200 bg-slate-50 text-[11px] text-slate-600 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300';
        const htr = document.createElement('tr');
        [['No', 'w-9 text-center'], ['Uraian', 'min-w-[180px]'], ['Spesifikasi', 'min-w-[130px]'], ['Vol', 'w-20 text-center'], ['Satuan', 'w-24'], ['Harga Satuan (Rp)', 'w-32 text-right'], ['Total (Rp)', 'w-32 text-right'], ['', 'w-10 text-center']].forEach(function (h) {
            const th = document.createElement('th');
            th.className = 'px-2 py-2 ' + h[1];
            th.textContent = h[0];
            htr.appendChild(th);
        });
        thead.appendChild(htr);

        const tbody = document.createElement('tbody');
        tbody.className = 'pk-group-body divide-y divide-slate-100 dark:divide-slate-800';

        const tfoot = document.createElement('tfoot');
        tfoot.className = 'border-t border-slate-200 bg-slate-50 text-xs font-bold dark:border-slate-800 dark:bg-slate-800/60';
        const ftr = document.createElement('tr');
        const fLabel = document.createElement('td');
        fLabel.colSpan = 6;
        fLabel.className = 'px-3 py-1.5 text-right text-slate-600 dark:text-slate-300';
        fLabel.append('Subtotal ', Object.assign(document.createElement('span'), { className: 'pk-group-sublabel' }), ':');
        const fVal = document.createElement('td');
        fVal.className = 'pk-group-subtotal px-2 py-1.5 text-right font-mono tabular-nums text-slate-900 dark:text-white';
        fVal.textContent = 'Rp 0';
        ftr.append(fLabel, fVal, document.createElement('td'));
        tfoot.appendChild(ftr);

        table.append(thead, tbody, tfoot);
        tableWrap.appendChild(table);
        card.append(header, tableWrap);
        container.appendChild(card);

        if (Array.isArray(rows) && rows.length > 0) {
            rows.forEach(function (r) { addItemRow(card, r); });
        } else {
            addItemRow(card);
        }
        recalcAll();
        return card;
    }

    function applyItemsToCard(card, items, mode, startRow) {
        const tbody = card.querySelector('.pk-group-body');
        if (!tbody) return;
        if (mode === 'replace') {
            tbody.textContent = '';
            startRow = 0;
        }
        let existing = Array.from(tbody.querySelectorAll('.pk-item-row'));
        items.forEach(function (it, idx) {
            const targetIdx = mode === 'append' ? existing.length : (startRow + idx);
            let tr = existing[targetIdx];
            if (!tr) {
                tr = addItemRow(card);
                existing = Array.from(tbody.querySelectorAll('.pk-item-row'));
            }
            if (it._onlyKey) {
                const selectorMap = {
                    nama_item: '.pk-item-nama',
                    spesifikasi: '.pk-item-spek',
                    volume: '.pk-item-vol',
                    satuan: '.pk-item-sat',
                    harga_satuan: '.pk-item-harga',
                };
                const el = tr.querySelector(selectorMap[it._onlyKey]);
                if (el) {
                    el.value = it._onlyKey === 'harga_satuan' ? api().formatRibuan(it.harga_satuan) : String(it[it._onlyKey]);
                }
            } else {
                if (it.nama_item) tr.querySelector('.pk-item-nama').value = it.nama_item;
                if (it.spesifikasi !== undefined) tr.querySelector('.pk-item-spek').value = it.spesifikasi;
                tr.querySelector('.pk-item-vol').value = String(it.volume);
                if (it.satuan) tr.querySelector('.pk-item-sat').value = it.satuan;
                tr.querySelector('.pk-item-harga').value = api().formatRibuan(it.harga_satuan);
            }
        });
        recalcAll();
    }

    function handleDirectPaste(ev) {
        const target = ev.target;
        if (!target || target.tagName !== 'INPUT' || !target.closest('.pk-group-body')) return;
        const text = (ev.clipboardData || window.clipboardData)?.getData('text/plain') || '';
        if (!text) return;

        if (!text.includes('\n') && !text.includes('\t')) {
            if (target.classList.contains('pk-item-harga')) {
                ev.preventDefault();
                target.value = api().formatRibuan(api().parseRupiah(text));
                recalcAll();
            }
            return;
        }

        ev.preventDefault();
        const card = target.closest('.pk-group-card');
        const rows = Array.from(card.querySelectorAll('.pk-item-row'));
        const startIdx = Math.max(0, rows.indexOf(target.closest('.pk-item-row')));
        let colKey = 'nama_item';
        if (target.classList.contains('pk-item-spek')) colKey = 'spesifikasi';
        else if (target.classList.contains('pk-item-vol')) colKey = 'volume';
        else if (target.classList.contains('pk-item-sat')) colKey = 'satuan';
        else if (target.classList.contains('pk-item-harga')) colKey = 'harga_satuan';

        const items = mapRows(parseTsv(text), colKey);
        if (!items.length) return;
        applyItemsToCard(card, items, 'cursor', startIdx);
        notify('Berhasil menempelkan ' + items.length + ' baris dari Excel.', 'success', 'Paste Berhasil');
    }

    function openPasteModal(card) {
        if (!modal) return;
        activeGroupCard = card || container.querySelector('.pk-group-card');
        const sel = document.getElementById('pkPasteTargetGroup');
        if (sel) {
            sel.textContent = '';
            container.querySelectorAll('.pk-group-card').forEach(function (c, idx) {
                const opt = document.createElement('option');
                opt.value = String(idx);
                opt.textContent = romawi(idx + 1) + '. ' + (c.querySelector('.pk-group-name')?.value.trim() || 'Kelompok');
                if (c === activeGroupCard) opt.selected = true;
                sel.appendChild(opt);
            });
        }
        modal.showModal();
        setTimeout(function () { document.getElementById('pkPasteTextarea')?.focus(); }, 60);
    }

    function previewModalPaste() {
        const txt = document.getElementById('pkPasteTextarea')?.value || '';
        const wrap = document.getElementById('pkPastePreviewWrap');
        const tbody = document.getElementById('pkPastePreviewBody');
        const btnApply = document.getElementById('pkBtnApplyPaste');
        const cntEl = document.getElementById('pkPasteCount');
        const subEl = document.getElementById('pkPasteSubtotal');

        parsedCache = mapRows(parseTsv(txt), 'nama_item');
        if (!parsedCache.length) {
            if (wrap) wrap.classList.add('hidden');
            if (btnApply) btnApply.disabled = true;
            return;
        }
        if (wrap) wrap.classList.remove('hidden');
        if (btnApply) btnApply.disabled = false;
        if (cntEl) cntEl.textContent = parsedCache.length + ' baris';

        let subtotal = 0;
        tbody.textContent = '';
        parsedCache.forEach(function (it, idx) {
            const tot = Math.round(cleanVolume(it.volume) * api().parseRupiah(it.harga_satuan));
            subtotal += tot;
            const tr = document.createElement('tr');
            [String(idx + 1), it.nama_item || '-', it.spesifikasi || '-', String(it.volume), it.satuan || 'Unit', api().formatRibuan(it.harga_satuan), api().formatRibuan(tot)].forEach(function (val, ci) {
                const td = document.createElement('td');
                td.className = 'px-2 py-1.5 ' + (ci === 0 || ci === 3 ? 'text-center font-mono' : (ci >= 5 ? 'text-right font-mono tabular-nums' : ''));
                td.textContent = val;
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
        if (subEl) subEl.textContent = api().formatRupiah(subtotal);
    }

    function applyModalPaste() {
        if (!parsedCache.length) return;
        const sel = document.getElementById('pkPasteTargetGroup');
        const cards = container.querySelectorAll('.pk-group-card');
        const targetCard = cards[parseInt(sel?.value || '0', 10)] || cards[0];
        if (!targetCard) return;
        const mode = document.querySelector('input[name="pkPasteMode"]:checked')?.value || 'append';
        applyItemsToCard(targetCard, parsedCache, mode, 0);
        modal.close();
        document.getElementById('pkPasteTextarea').value = '';
        parsedCache = [];
        previewModalPaste();
        notify('Data Excel berhasil diterapkan ke tabel rincian.', 'success', 'Import Berhasil');
    }

    function collectGroups() {
        return Array.from(container.querySelectorAll('.pk-group-card')).map(function (card) {
            return {
                kategori: card.querySelector('.pk-group-name')?.value || '',
                rows: Array.from(card.querySelectorAll('.pk-item-row')).map(function (tr) {
                    return {
                        nama_item: tr.querySelector('.pk-item-nama')?.value || '',
                        spesifikasi: tr.querySelector('.pk-item-spek')?.value || '',
                        volume: tr.querySelector('.pk-item-vol')?.value || '1',
                        satuan: tr.querySelector('.pk-item-sat')?.value || 'Unit',
                        harga_satuan: api().parseRupiah(tr.querySelector('.pk-item-harga')?.value || 0),
                    };
                }).filter(function (r) { return r.nama_item || r.spesifikasi || r.harga_satuan > 0; }),
            };
        });
    }

    function loadGroups(groups) {
        container.textContent = '';
        const list = Array.isArray(groups) && groups.length ? groups : [{ kategori: 'Rincian Pekerjaan', rows: [] }];
        list.forEach(function (g) { addGroup(g.kategori, g.rows || []); });
        recalcAll();
    }

    function init() {
        document.getElementById('pkBtnAddGroup')?.addEventListener('click', function () { addGroup('Kelompok Baru'); });
        document.getElementById('pkBtnOpenPasteModal')?.addEventListener('click', function () { openPasteModal(null); });
        document.getElementById('pkPasteTextarea')?.addEventListener('input', previewModalPaste);
        document.getElementById('pkBtnClearPaste')?.addEventListener('click', function () {
            document.getElementById('pkPasteTextarea').value = '';
            previewModalPaste();
        });
        document.getElementById('pkBtnApplyPaste')?.addEventListener('click', applyModalPaste);
        if (modal) {
            modal.querySelectorAll('[data-pk-close-paste]').forEach(function (b) {
                b.addEventListener('click', function () { modal.close(); });
            });
            modal.addEventListener('click', function (ev) { if (ev.target === modal) modal.close(); });
        }
        container.addEventListener('paste', handleDirectPaste);

        const initGroups = (api().config && Array.isArray(api().config.initGroups)) ? api().config.initGroups : [];
        loadGroups(initGroups);
    }

    window.PengadaanExcelPaste = {
        collectGroups: collectGroups,
        loadGroups: loadGroups,
        recalcAll: recalcAll,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
