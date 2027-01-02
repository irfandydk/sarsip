/**
 * 4-Step Wizard Form Kontrak Pengadaan (E-SAR)
 * - Pasal 28 dynamic form locking
 * - Auto-generate / pick unused penomoran_surat / manual number modes (SP locked manual)
 * - Pure-digit rupiah input formatting & live termin balancing
 * - Optional localStorage draft restore (never uses native alert/confirm/prompt)
 */
(function (window, document) {
    'use strict';

    const form = document.getElementById('formPengadaanKontrak');
    const cfgEl = document.getElementById('pkWizardConfig');
    if (!form || !cfgEl) return;

    let CFG = {};
    try {
        CFG = JSON.parse(cfgEl.textContent || '{}');
    } catch (err) {
        return;
    }

    const DRAFT_KEY = 'esar:pengadaan_kontrak_draft:' + (CFG.mode === 'edit' ? (form.querySelector('input[name="id_kontrak"]')?.value || 'edit') : 'new');
    let currentStep = 1;
    let terminCounter = 0;
    let draftEnabled = false;
    let draftTimer = null;

    function parseRupiah(val) {
        if (val === undefined || val === null) return 0;
        let s = String(val).trim();
        if (!s) return 0;
        s = s.replace(/^(rp|idr)\.?\s*/i, '').replace(/\s+/g, '');
        s = s.replace(/[,.]\d{1,2}$/, '');
        s = s.replace(/\D/g, '');
        const n = parseInt(s, 10);
        return Number.isNaN(n) ? 0 : Math.max(0, n);
    }

    function formatRibuan(num) {
        return Math.round(Number(num) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }

    function formatRupiah(num) {
        return 'Rp ' + formatRibuan(num);
    }

    function formatInputRibuan(el) {
        if (!el) return;
        const caret = el.selectionStart ?? el.value.length;
        const digitsLeft = el.value.slice(0, caret).replace(/\D/g, '').replace(/^0+(?=\d)/, '').length;
        const digits = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        const formatted = digits ? formatRibuan(parseInt(digits, 10)) : '';
        if (formatted === el.value) return;
        el.value = formatted;
        let pos = 0;
        for (let seen = 0; pos < formatted.length && seen < digitsLeft; pos++) {
            if (/\d/.test(formatted[pos])) seen++;
        }
        if (document.activeElement === el && typeof el.setSelectionRange === 'function') {
            el.setSelectionRange(pos, pos);
        }
    }

    function notify(msg, type, title) {
        if (typeof window.showToast === 'function') {
            window.showToast(msg, type || 'info', title || '');
        }
    }

    function getNilaiKontrak() {
        const el = document.getElementById('pk_nilai_kontrak');
        return el ? parseRupiah(el.value) : 0;
    }

    function getBentuk() {
        const checked = form.querySelector('input[name="bentuk_kontrak"]:checked');
        if (checked) return String(checked.value || '').toUpperCase();
        const hidden = form.querySelector('input[type="hidden"][name="bentuk_kontrak"]');
        return hidden ? String(hidden.value || '').toUpperCase() : '';
    }

    function getCara() {
        const checked = form.querySelector('input[name="cara_pembayaran"]:checked');
        return checked ? String(checked.value) : 'sekaligus';
    }

    function getNomorMode() {
        const checked = form.querySelector('input[name="_nomor_mode"]:checked');
        return checked ? String(checked.value) : 'auto';
    }

    function calonBentuk(kat, metode, nilai) {
        const a = CFG.aturanBentuk || {};
        if (metode === 'e_purchasing') return ['SP'];
        const batasMin = (a.batasSpkMin || {})[kat];
        const bolehKwt = batasMin !== undefined && (a.metodeKwt || []).includes(metode);
        if (nilai <= 0) return bolehKwt ? ['SPK', 'KWT', 'PERJ'] : ['SPK', 'PERJ'];
        if (batasMin !== undefined && nilai <= batasMin) {
            return bolehKwt ? ['KWT', 'SPK'] : ['SPK'];
        }
        return [nilai > ((a.batasSpk || {})[kat] || 0) ? 'PERJ' : 'SPK'];
    }

    function pesanTanpaBentuk(nilai) {
        const a = CFG.aturanBentuk || {};
        return nilai <= (a.kuitansiMin || 0)
            ? 'Nilai s.d. Rp ' + formatRibuan(a.kuitansiMin) + ' cukup Bukti Pembelian (Kuitansi/SPK opsional bila perlu arsip kontrak).'
            : 'Nilai s.d. Rp ' + formatRibuan(a.kuitansiMax) + ' untuk Barang/Jasa Lainnya menggunakan Kuitansi atau SPK (PL) atau SP (E-purchasing).';
    }

    function isiSelectOptions(selectEl, mapObj, preferred) {
        if (!selectEl || !mapObj) return;
        const prev = preferred !== undefined ? preferred : (selectEl.value || selectEl.dataset.awal || '');
        selectEl.textContent = '';
        Object.keys(mapObj).forEach(function (val) {
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = mapObj[val];
            selectEl.appendChild(opt);
        });
        if (prev && Object.prototype.hasOwnProperty.call(mapObj, prev)) {
            selectEl.value = prev;
        }
    }

    function hitungHari() {
        const sEl = document.getElementById('pk_tgl_mulai');
        const eEl = document.getElementById('pk_tgl_selesai');
        const wEl = document.getElementById('pk_waktu_pelaksanaan');
        if (!sEl || !eEl || !wEl) return;
        if (!sEl.value || !eEl.value) {
            wEl.value = 0;
            return;
        }
        const start = new Date(sEl.value + 'T00:00:00');
        const end = new Date(eEl.value + 'T00:00:00');
        const diff = Math.round((end.getTime() - start.getTime()) / 86400000) + 1;
        if (diff > 0) {
            wEl.value = diff;
        } else {
            wEl.value = 0;
            notify('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.', 'warning', 'Jadwal Tidak Valid');
        }
    }

    function populateExistingNumbers(bentuk) {
        const sel = document.getElementById('pk_existing_penomoran_id');
        if (!sel) return;
        const list = (CFG.unusedNumbers || {})[bentuk] || [];
        const current = sel.value || CFG.initExistingPenId || '';
        sel.textContent = '';
        const blank = document.createElement('option');
        blank.value = '';
        blank.textContent = list.length > 0 ? '-- Pilih Nomor Tersedia (' + list.length + ') --' : '-- Tidak Ada Nomor Belum Terpakai --';
        sel.appendChild(blank);
        list.forEach(function (row) {
            const opt = document.createElement('option');
            opt.value = String(row.id_penomoran);
            opt.textContent = String(row.nomor_surat) + (row.perihal ? ' — ' + row.perihal : '');
            sel.appendChild(opt);
        });
        if (current) sel.value = String(current);
    }

    function updateNomorModeUI() {
        if (CFG.isLocked) return;
        const bentuk = getBentuk();
        const isSp = bentuk === 'SP';
        const modeWrap = document.getElementById('pkNomorModeWrap');
        const manualWrap = document.getElementById('pkNomorManualWrap');
        const existingWrap = document.getElementById('pkNomorExistingWrap');
        const noEl = document.getElementById('pk_nomor_kontrak');
        const selEl = document.getElementById('pk_existing_penomoran_id');

        if (modeWrap) modeWrap.classList.toggle('hidden', isSp);
        const spHint = document.getElementById('pkSpNomorHint');
        if (spHint) spHint.classList.toggle('hidden', !isSp);
        form.querySelectorAll('input[name="_nomor_mode"]').forEach(function (r) {
            if (r.value === 'auto' || r.value === 'existing') {
                r.disabled = isSp;
            }
        });
        if (isSp) {
            const manualRadio = form.querySelector('input[name="_nomor_mode"][value="manual"]');
            if (manualRadio) manualRadio.checked = true;
        }

        const mode = isSp ? 'manual' : getNomorMode();
        if (manualWrap) manualWrap.classList.toggle('hidden', mode === 'existing');
        if (existingWrap) existingWrap.classList.toggle('hidden', mode !== 'existing');

        if (noEl) {
            noEl.disabled = mode === 'existing';
            noEl.required = isSp;
            if (mode === 'auto' && !isSp) {
                noEl.placeholder = 'Kosongkan untuk auto-generate saat disimpan';
            } else if (isSp) {
                noEl.placeholder = 'Nomor Surat/Bukti Pesanan e-Katalog';
            } else {
                noEl.placeholder = 'Contoh: ' + (bentuk || 'SPK') + '-001/PL.04.03/XII/SARKDI-2026';
            }
        }
        if (selEl) {
            selEl.disabled = mode !== 'existing';
            selEl.required = mode === 'existing' && !isSp;
            if (mode === 'existing') populateExistingNumbers(bentuk);
        }
    }

    function syncJenisKontrak() {
        const katEl = document.getElementById('pk_kategori');
        const metEl = document.getElementById('pk_metode');
        const jnsEl = document.getElementById('pk_jenis_kontrak');
        if (!katEl || !jnsEl) return;
        const rule = (CFG.petaKategori || {})[katEl.value];
        if (!rule || !rule.jenis) return;
        const filtered = Object.assign({}, rule.jenis);
        if (katEl.value === 'konstruksi' && metEl && metEl.value === 'pengadaan_langsung') {
            delete filtered['Gabungan Lumsum dan Harga Satuan'];
        }
        isiSelectOptions(jnsEl, filtered);
    }

    function ubahKategori() {
        const katEl = document.getElementById('pk_kategori');
        if (!katEl) return;
        const rule = (CFG.petaKategori || {})[katEl.value];
        if (!rule) return;
        isiSelectOptions(document.getElementById('pk_metode'), rule.metode);
        syncJenisKontrak();

        const masaWrap = document.getElementById('pkMasaWrap');
        const masaEl = document.getElementById('pk_masa_pemeliharaan');
        const pengawasWrap = document.getElementById('pkPengawasWrap');
        const pengawasEl = document.getElementById('pk_pengawas_pekerjaan');
        const isKonst = katEl.value === 'konstruksi';
        if (masaWrap) masaWrap.classList.toggle('hidden', !isKonst);
        if (masaEl) {
            masaEl.required = isKonst;
            masaEl.disabled = !isKonst;
            if (isKonst && !masaEl.value) masaEl.value = '180';
        }
        if (pengawasWrap) pengawasWrap.classList.toggle('hidden', !isKonst);
        if (pengawasEl) {
            pengawasEl.disabled = !isKonst;
        }
        perbaruiBentukKontrak();
    }

    function perbaruiBentukKontrak() {
        const katEl = document.getElementById('pk_kategori');
        const metEl = document.getElementById('pk_metode');
        const radios = Array.from(form.querySelectorAll('input[type="radio"][name="bentuk_kontrak"]'));
        const nilai = getNilaiKontrak();
        const errEl = document.getElementById('pkBentukError');

        if (!CFG.isLocked && radios.length && katEl) {
            const calon = calonBentuk(katEl.value, metEl ? metEl.value : '', nilai);
            radios.forEach(function (r) { r.disabled = !calon.includes(r.value); });
            const chosen = radios.find(function (r) { return r.checked; });
            if (!chosen || chosen.disabled) {
                radios.forEach(function (r) { r.checked = false; });
                const first = radios.find(function (r) { return r.value === calon[0]; });
                if (first) first.checked = true;
            }
            if (errEl) {
                errEl.textContent = calon.length ? '' : pesanTanpaBentuk(nilai);
                errEl.classList.toggle('hidden', calon.length > 0);
            }
        }

        const bentuk = getBentuk();
        const isKwt = bentuk === 'KWT';
        const isSp = bentuk === 'SP';
        const infoEl = document.getElementById('pkBentukInfo');
        if (infoEl) {
            const a = CFG.aturanBentuk || {};
            const kMin = a.kuitansiMin || 10000000;
            const kMax = a.kuitansiMax || 50000000;
            const katVal = katEl ? katEl.value : '';
            const isBjl = (katVal === 'barang' || katVal === 'jasa_lainnya');
            let infoMsg = '';
            if (nilai > 0 && nilai <= kMin) {
                infoMsg = '≤ Rp ' + formatRibuan(kMin) + ' cukup Bukti Pembelian & bebas HPS; Kuitansi/SPK opsional bila butuh arsip kontrak.';
            } else if (isBjl && bentuk === 'SPK' && nilai > kMin && nilai <= kMax) {
                infoMsg = 'SPK ≤ Rp ' + formatRibuan(kMax) + ' diperbolehkan bila Kuitansi belum mencukupi kebutuhan (PerLKPP 3/2026).';
            }
            infoEl.textContent = infoMsg;
            infoEl.classList.toggle('hidden', !infoMsg);
        }

        const lblNo = document.getElementById('pkLabelNomor');
        const lblTgl = document.getElementById('pkLabelTanggal');
        if (lblNo) lblNo.textContent = isKwt ? 'Nomor Kuitansi' : (isSp ? 'Nomor Surat/Bukti Pesanan (e-Katalog)' : (bentuk === 'PERJ' ? 'Nomor Surat Perjanjian' : 'Nomor Kontrak / SPK'));
        if (lblTgl) lblTgl.textContent = isKwt ? 'Tanggal Kuitansi *' : (isSp ? 'Tanggal Surat/Bukti Pesanan *' : 'Tanggal Kontrak *');

        const kwtHint = document.getElementById('pkKwtDateHint');
        if (kwtHint) kwtHint.classList.toggle('hidden', !isKwt);
        const tglEl = document.getElementById('pk_tanggal_kontrak');
        const mulaiEl = document.getElementById('pk_tgl_mulai');
        if (tglEl && !CFG.isLocked) tglEl.min = isKwt && mulaiEl ? (mulaiEl.value || '') : '';

        const terminRadio = form.querySelector('input[name="cara_pembayaran"][value="termin"]');
        if (terminRadio) {
            terminRadio.disabled = isKwt;
            if (isKwt && terminRadio.checked) {
                const sek = form.querySelector('input[name="cara_pembayaran"][value="sekaligus"]');
                if (sek) sek.checked = true;
                toggleCaraPembayaran();
            }
        }

        const kwtBox = document.getElementById('pkKwtInfo');
        if (kwtBox) {
            kwtBox.classList.toggle('hidden', !isKwt);
            if (isKwt) {
                const isBarang = (katEl ? katEl.value : '') === 'barang';
                const dppVal = parseRupiah(document.getElementById('pkInputDpp')?.value || 0) || Math.round(nilai / 1.11);
                const ppnVal = Math.max(0, nilai - dppVal);
                const pphVal = Math.round(dppVal * (isBarang ? 0.015 : 0.02));
                const lblPph = document.getElementById('pkKwtPphLabel');
                const valPph = document.getElementById('pkKwtPphVal');
                const valNet = document.getElementById('pkKwtNetVal');
                const statusEl = document.getElementById('pkKwtStatus');
                if (lblPph) lblPph.textContent = isBarang ? 'PPh 22 (1,5%):' : 'PPh 23 (2%):';
                if (valPph) valPph.textContent = formatRupiah(pphVal);
                if (valNet) valNet.textContent = formatRupiah(Math.max(0, dppVal - pphVal));
                if (statusEl) {
                    statusEl.textContent = nilai > 0
                        ? 'Kuitansi: DPP ' + formatRupiah(dppVal) + ' + PPN ' + formatRupiah(ppnVal)
                        : 'Rentang Kuitansi: s.d. Rp 50 jt.';
                }
            }
        }

        const warnEl = document.getElementById('pkNomorWarning');
        const noEl = document.getElementById('pk_nomor_kontrak');
        if (warnEl && noEl && !CFG.isLocked) {
            const valNo = noEl.value.trim();
            const isStdOther = /^(SPK|PERJ|KWT)-/i.test(valNo) && (isSp || !valNo.toUpperCase().startsWith(bentuk + '-'));
            warnEl.textContent = isSp
                ? 'Nomor berpola SPK-/PERJ-/KWT- ditolak untuk e-Katalog. Isi nomor pesanan dari e-Katalog.'
                : 'Nomor berpola bentuk lain akan diterbitkan ulang otomatis sesuai bentuk ' + bentuk + ' saat disimpan.';
            warnEl.classList.toggle('hidden', !isStdOther);
        }

        populateExistingNumbers(bentuk);
        updateNomorModeUI();
    }

    function syncNilaiKontrakDariRincian(grandTotal) {
        const el = document.getElementById('pk_nilai_kontrak');
        const hint = document.getElementById('pkNilaiHint');
        if (!el) return;
        const auto = grandTotal > 0;
        el.readOnly = auto;
        el.classList.toggle('bg-slate-100', auto);
        el.classList.toggle('cursor-not-allowed', auto);
        el.classList.toggle('dark:bg-slate-800/60', auto);
        if (hint) {
            hint.textContent = auto
                ? 'Otomatis dari Total Akhir rincian barang/jasa (termasuk PPN 12%).'
                : 'Isi manual karena rincian barang/jasa masih kosong.';
        }
        if (auto) {
            const formatted = formatRibuan(grandTotal);
            if (el.value !== formatted) el.value = formatted;
        }
        perbaruiBentukKontrak();
        hitungSemuaTermin();
    }

    function reindexTermin() {
        const tbody = document.getElementById('pkTerminBody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr.pk-termin-row'));
        rows.forEach(function (tr, idx) {
            const ke = idx + 1;
            const keEl = tr.querySelector('.pk-termin-ke');
            if (keEl) keEl.textContent = String(ke);
            const namaEl = tr.querySelector('.pk-termin-nama');
            if (namaEl && (!namaEl.value || /^Termin \d+$/.test(namaEl.value))) {
                namaEl.value = 'Termin ' + ke;
            }
            tr.querySelectorAll('input').forEach(function (inp) {
                const nm = inp.getAttribute('name');
                if (nm) inp.setAttribute('name', nm.replace(/termin\[\d*\]/, 'termin[' + idx + ']'));
            });
        });
        const jmlEl = document.getElementById('pkInputJmlTermin');
        if (jmlEl) jmlEl.value = getCara() === 'termin' ? String(rows.length) : '1';
        const selEl = document.getElementById('pkSelectJmlTermin');
        if (selEl && selEl.querySelector('option[value="' + rows.length + '"]')) {
            selEl.value = String(rows.length);
        }
    }

    function tambahBarisTermin(data) {
        const tbody = document.getElementById('pkTerminBody');
        if (!tbody) return;
        const idx = terminCounter++;
        const ke = tbody.querySelectorAll('tr.pk-termin-row').length + 1;
        const d = data || {};

        const tr = document.createElement('tr');
        tr.className = 'pk-termin-row';

        const tdKe = document.createElement('td');
        tdKe.className = 'pk-termin-ke px-2 py-2 text-center font-mono font-bold text-slate-500';
        tdKe.textContent = String(ke);

        const tdNama = document.createElement('td');
        tdNama.className = 'px-2 py-1.5';
        const inpNama = document.createElement('input');
        inpNama.type = 'text';
        inpNama.name = 'termin[' + idx + '][nama_termin]';
        inpNama.value = d.nama_termin || ('Termin ' + ke);
        inpNama.required = true;
        inpNama.className = 'pk-termin-nama w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800';
        tdNama.appendChild(inpNama);

        const tdPct = document.createElement('td');
        tdPct.className = 'px-2 py-1.5';
        const inpPct = document.createElement('input');
        inpPct.type = 'number';
        inpPct.step = '0.01';
        inpPct.min = '0';
        inpPct.max = '100';
        inpPct.name = 'termin[' + idx + '][persentase]';
        inpPct.value = d.persentase !== undefined ? String(d.persentase) : '';
        inpPct.required = true;
        inpPct.className = 'pk-termin-pct w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800';
        inpPct.addEventListener('input', function () {
            const p = parseFloat(inpPct.value) || 0;
            const total = getNilaiKontrak();
            if (total > 0) inpRp.value = formatRibuan(Math.round((p / 100) * total));
            hitungSemuaTermin();
        });
        tdPct.appendChild(inpPct);

        const tdRp = document.createElement('td');
        tdRp.className = 'px-2 py-1.5';
        const inpRp = document.createElement('input');
        inpRp.type = 'text';
        inpRp.inputMode = 'numeric';
        inpRp.name = 'termin[' + idx + '][nilai_pembayaran]';
        inpRp.value = d.nilai_pembayaran !== undefined ? formatRibuan(parseRupiah(d.nilai_pembayaran)) : '';
        inpRp.required = true;
        inpRp.className = 'pk-termin-rp pk-rupiah w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-right font-mono text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800';
        inpRp.addEventListener('input', function () {
            formatInputRibuan(inpRp);
            const rp = parseRupiah(inpRp.value);
            const total = getNilaiKontrak();
            if (total > 0) inpPct.value = String(Number(((rp / total) * 100).toFixed(2)));
            hitungSemuaTermin();
        });
        tdRp.appendChild(inpRp);

        const tdMs = document.createElement('td');
        tdMs.className = 'px-2 py-1.5';
        const inpMs = document.createElement('input');
        inpMs.type = 'text';
        inpMs.name = 'termin[' + idx + '][keterangan_milestone]';
        inpMs.value = d.keterangan_milestone || ('Prestasi Fisik Tahap ' + ke);
        inpMs.className = 'pk-termin-ms w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800';
        tdMs.appendChild(inpMs);

        const tdDel = document.createElement('td');
        tdDel.className = 'px-2 py-1.5 text-center';
        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.textContent = '×';
        btnDel.title = 'Hapus termin';
        btnDel.className = 'rounded px-2 py-1 text-sm font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30';
        btnDel.addEventListener('click', function () {
            if (tbody.querySelectorAll('tr.pk-termin-row').length <= 2) {
                notify('Pembayaran termin minimal 2 tahapan.', 'warning', 'Batas Minimal');
                return;
            }
            tr.remove();
            reindexTermin();
            hitungSemuaTermin();
        });
        tdDel.appendChild(btnDel);

        tr.append(tdKe, tdNama, tdPct, tdRp, tdMs, tdDel);
        tbody.appendChild(tr);
        reindexTermin();
        hitungSemuaTermin();
    }

    function bagiRataTermin() {
        const rows = Array.from(document.querySelectorAll('#pkTerminBody tr.pk-termin-row'));
        const n = rows.length;
        if (n === 0) return;
        const total = getNilaiKontrak();
        const baseP = Math.floor((100 / n) * 100) / 100;
        let sumP = 0;
        let sumRp = 0;
        rows.forEach(function (tr, idx) {
            const p = idx === n - 1 ? Number((100 - sumP).toFixed(2)) : baseP;
            sumP += p;
            const rp = (idx === n - 1 && total > 0) ? (total - sumRp) : Math.round((p / 100) * total);
            sumRp += rp;
            tr.querySelector('.pk-termin-pct').value = String(p);
            tr.querySelector('.pk-termin-rp').value = formatRibuan(rp);
            const msEl = tr.querySelector('.pk-termin-ms');
            if (msEl && (!msEl.value || /^Prestasi Fisik (Tahap|Kumulatif|100%)/.test(msEl.value))) {
                msEl.value = idx === n - 1
                    ? 'Prestasi Fisik 100% & BAST Final'
                    : 'Prestasi Fisik Kumulatif ' + String(Number(sumP.toFixed(2))).replace('.', ',') + '%';
            }
        });
        hitungSemuaTermin();
    }

    function sesuaikanSelisihTermin() {
        const rows = Array.from(document.querySelectorAll('#pkTerminBody tr.pk-termin-row'));
        if (rows.length === 0) return;
        const total = getNilaiKontrak();
        let sumP = 0;
        let sumRp = 0;
        rows.forEach(function (tr, idx) {
            if (idx < rows.length - 1) {
                sumP += parseFloat(tr.querySelector('.pk-termin-pct')?.value) || 0;
                sumRp += parseRupiah(tr.querySelector('.pk-termin-rp')?.value || 0);
            }
        });
        const last = rows[rows.length - 1];
        last.querySelector('.pk-termin-pct').value = String(Number((100 - sumP).toFixed(2)));
        last.querySelector('.pk-termin-rp').value = formatRibuan(Math.max(0, total - sumRp));
        hitungSemuaTermin();
    }

    function hitungSemuaTermin() {
        const rows = Array.from(document.querySelectorAll('#pkTerminBody tr.pk-termin-row'));
        const totalKontrak = getNilaiKontrak();
        let totalP = 0;
        let totalRp = 0;
        rows.forEach(function (tr) {
            totalP += parseFloat(tr.querySelector('.pk-termin-pct')?.value) || 0;
            totalRp += parseRupiah(tr.querySelector('.pk-termin-rp')?.value || 0);
        });
        totalP = Number(totalP.toFixed(2));
        const pctEl = document.getElementById('pkTerminTotalPct');
        const rpEl = document.getElementById('pkTerminTotalRp');
        const badge = document.getElementById('pkTerminStatus');
        const alertBox = document.getElementById('pkTerminAlert');
        const alertMsg = document.getElementById('pkTerminAlertMsg');

        if (pctEl) pctEl.textContent = totalP.toFixed(2) + '%';
        if (rpEl) rpEl.textContent = formatRupiah(totalRp);

        const diffP = Number((100 - totalP).toFixed(2));
        const diffRp = Math.round(totalKontrak - totalRp);
        const balanced = Math.abs(diffP) < 0.01 && (totalKontrak <= 0 || Math.abs(diffRp) <= 1) && rows.length >= 2;

        if (badge) {
            badge.className = 'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ' + (balanced
                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'
                : 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300');
            badge.textContent = balanced ? 'Seimbang 100%' : 'Belum Seimbang';
        }
        if (alertBox && alertMsg) {
            const show = getCara() === 'termin' && !balanced;
            alertBox.classList.toggle('hidden', !show);
            alertBox.classList.toggle('flex', show);
            if (show) {
                alertMsg.textContent = 'Selisih persen: ' + diffP.toFixed(2) + '% | Selisih nominal: ' + formatRupiah(Math.abs(diffRp));
            }
        }
    }

    function ubahJumlahTermin(n) {
        const count = Math.max(2, parseInt(n, 10) || 3);
        const tbody = document.getElementById('pkTerminBody');
        if (!tbody) return;
        tbody.textContent = '';
        terminCounter = 0;
        for (let i = 0; i < count; i++) tambahBarisTermin();
        bagiRataTermin();
    }

    function toggleCaraPembayaran() {
        const isTermin = getCara() === 'termin';
        const wrap = document.getElementById('pkTerminWrap');
        const tbody = document.getElementById('pkTerminBody');
        if (wrap) wrap.classList.toggle('hidden', !isTermin);
        const jmlEl = document.getElementById('pkInputJmlTermin');
        if (isTermin && tbody && tbody.children.length === 0) {
            if (Array.isArray(CFG.initTermin) && CFG.initTermin.length >= 2) {
                CFG.initTermin.forEach(function (t) { tambahBarisTermin(t); });
            } else {
                const sel = document.getElementById('pkSelectJmlTermin');
                ubahJumlahTermin(sel ? sel.value : 3);
            }
        }
        if (jmlEl) {
            jmlEl.value = isTermin ? String(tbody ? tbody.querySelectorAll('tr.pk-termin-row').length : 2) : '1';
        }
        hitungSemuaTermin();
        if (typeof renderSummary === 'function') renderSummary();
    }

    function selectedLabel(selector) {
        const el = form.querySelector(selector);
        if (!el) return '-';
        if (el.tagName === 'SELECT') return el.selectedIndex >= 0 ? el.options[el.selectedIndex].text.trim() : '-';
        return String(el.value || '').trim() || '-';
    }

    function renderSummary() {
        const dl = document.getElementById('pkSummaryGrid');
        if (!dl) return;
        const rows = [
            ['Penyedia', selectedLabel('#pk_id_rekanan')],
            ['PPK', selectedLabel('#pk_id_ppk')],
            ['Paket Pekerjaan', selectedLabel('#pk_nama_pekerjaan')],
            ['Jadwal', selectedLabel('#pk_tgl_mulai') + ' s.d. ' + selectedLabel('#pk_tgl_selesai')],
            ['Kategori / Metode', selectedLabel('#pk_kategori') + ' · ' + selectedLabel('#pk_metode')],
            ['Bentuk / Jenis', (getBentuk() || '-') + ' · ' + selectedLabel('#pk_jenis_kontrak')],
            ['Kode Akun / MAK', selectedLabel('#pk_kode_akun')],
            ['Nomor Kontrak', getNomorMode() === 'existing' ? selectedLabel('#pk_existing_penomoran_id') : (selectedLabel('#pk_nomor_kontrak') === '-' ? 'Auto-generate' : selectedLabel('#pk_nomor_kontrak'))],
            ['Nilai Kontrak', formatRupiah(getNilaiKontrak())],
            ['Pembayaran', getCara() === 'termin'
                ? (function () {
                    const jml = document.getElementById('pkInputJmlTermin');
                    const n = jml && jml.value ? parseInt(jml.value, 10) : document.querySelectorAll('#pkTerminBody tr.pk-termin-row').length;
                    return (isNaN(n) || n < 2 ? document.querySelectorAll('#pkTerminBody tr.pk-termin-row').length || 2 : n) + ' Termin';
                })()
                : 'Sekaligus 100%'],
        ];
        dl.textContent = '';
        rows.forEach(function (pair) {
            const box = document.createElement('div');
            const dt = document.createElement('dt');
            dt.className = 'text-[11px] text-slate-500 dark:text-slate-400';
            dt.textContent = pair[0];
            const dd = document.createElement('dd');
            dd.className = 'font-semibold text-slate-900 dark:text-white break-words';
            dd.textContent = pair[1];
            box.append(dt, dd);
            dl.appendChild(box);
        });
    }

    function validateStep(step) {
        const section = form.querySelector('[data-pk-step="' + step + '"]');
        if (!section) return true;
        const controls = Array.from(section.querySelectorAll('input, select, textarea'));
        for (const el of controls) {
            if (el.disabled || el.type === 'hidden') continue;
            const hiddenParent = el.closest('.hidden');
            if (hiddenParent && section.contains(hiddenParent) && hiddenParent !== section) continue;
            if (!el.checkValidity()) {
                showStep(step);
                el.reportValidity();
                el.focus();
                return false;
            }
        }
        if (step === 2 && getNilaiKontrak() <= 0) {
            showStep(2);
            notify('Nilai kontrak harus lebih besar dari 0.', 'warning', 'Nilai Kosong');
            document.getElementById('pk_nilai_kontrak')?.focus();
            return false;
        }
        if (step === 3) {
            const bentuk = getBentuk();
            if (!bentuk) {
                showStep(3);
                notify(pesanTanpaBentuk(getNilaiKontrak()), 'warning', 'Bentuk Kontrak Tidak Valid');
                return false;
            }
            if (bentuk === 'SP') {
                const noVal = (document.getElementById('pk_nomor_kontrak')?.value || '').trim();
                if (!noVal || /^(SPK|PERJ|KWT)-/i.test(noVal)) {
                    showStep(3);
                    notify('Isi nomor Surat/Bukti Pesanan dari e-Katalog (bukan SPK-/PERJ-/KWT-).', 'warning', 'Nomor SP Tidak Valid');
                    document.getElementById('pk_nomor_kontrak')?.focus();
                    return false;
                }
            }
            if (bentuk !== 'SP' && !CFG.isLocked && getNomorMode() === 'existing') {
                const exSel = document.getElementById('pk_existing_penomoran_id');
                const exVal = parseInt(exSel?.value || '0', 10);
                if (!exVal || exVal <= 0) {
                    showStep(3);
                    notify('Pilih nomor surat yang belum terpakai dari buku penomoran.', 'warning', 'Nomor Eksisting Belum Dipilih');
                    exSel?.focus();
                    return false;
                }
            }
            if (bentuk === 'KWT') {
                const tglKwt = document.getElementById('pk_tanggal_kontrak')?.value || '';
                const tglMulai = document.getElementById('pk_tgl_mulai')?.value || '';
                if (tglKwt && tglMulai && (tglKwt < tglMulai || tglKwt.slice(0, 4) !== tglMulai.slice(0, 4))) {
                    showStep(3);
                    notify('Tanggal Kuitansi harus >= tanggal mulai dan satu tahun anggaran.', 'warning', 'Tanggal Kuitansi');
                    return false;
                }
            }
        }
        if (step === 4 && getCara() === 'termin') {
            const rows = Array.from(document.querySelectorAll('#pkTerminBody tr.pk-termin-row'));
            if (rows.length < 2) {
                showStep(4);
                notify('Minimal 2 tahapan termin.', 'warning', 'Termin Kurang');
                return false;
            }
            const totalKontrak = getNilaiKontrak();
            let sumP = 0;
            let sumRp = 0;
            rows.forEach(function (tr) {
                sumP += parseFloat(tr.querySelector('.pk-termin-pct')?.value) || 0;
                sumRp += parseRupiah(tr.querySelector('.pk-termin-rp')?.value || 0);
            });
            if (Math.abs(100 - sumP) > 0.05 || Math.abs(totalKontrak - sumRp) > 1) {
                showStep(4);
                notify('Total termin wajib 100% dan sama dengan nilai kontrak.', 'warning', 'Termin Belum Seimbang');
                return false;
            }
        }
        return true;
    }

    function showStep(step) {
        currentStep = Math.max(1, Math.min(4, step));
        form.querySelectorAll('[data-pk-step]').forEach(function (el) {
            el.classList.toggle('hidden', Number(el.dataset.pkStep) !== currentStep);
        });
        document.querySelectorAll('[data-pk-step-btn]').forEach(function (btn) {
            const n = Number(btn.dataset.pkStepBtn);
            const active = n === currentStep;
            btn.setAttribute('aria-current', active ? 'step' : 'false');
            btn.className = 'flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold transition ' + (active
                ? 'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-slate-950'
                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800');
        });
        document.getElementById('pkBtnPrev')?.classList.toggle('hidden', currentStep === 1);
        document.getElementById('pkBtnNext')?.classList.toggle('hidden', currentStep === 4);
        document.getElementById('pkBtnSubmit')?.classList.toggle('hidden', currentStep !== 4);
        if (currentStep === 4) {
            toggleCaraPembayaran();
            renderSummary();
        }
    }

    function saveDraft(ev) {
        if (ev && ev.isTrusted) draftEnabled = true;
        if (!draftEnabled) return;
        clearTimeout(draftTimer);
        draftTimer = setTimeout(function () {
            try {
                const scalar = {};
                form.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
                    const nm = el.name;
                    if (nm === '_csrf' || nm === 'csrf_token' || nm === 'id_kontrak' || nm.startsWith('items[') || nm.startsWith('termin[')) return;
                    if (el.type === 'radio') {
                        if (el.checked) scalar[nm] = el.value;
                    } else {
                        scalar[nm] = el.value;
                    }
                });
                const groups = window.PengadaanExcelPaste ? window.PengadaanExcelPaste.collectGroups() : [];
                const termin = Array.from(document.querySelectorAll('#pkTerminBody tr.pk-termin-row')).map(function (tr) {
                    return {
                        nama_termin: tr.querySelector('.pk-termin-nama')?.value || '',
                        persentase: tr.querySelector('.pk-termin-pct')?.value || '',
                        nilai_pembayaran: parseRupiah(tr.querySelector('.pk-termin-rp')?.value || 0),
                        keterangan_milestone: tr.querySelector('.pk-termin-ms')?.value || '',
                    };
                });
                localStorage.setItem(DRAFT_KEY, JSON.stringify({ v: 1, t: Date.now(), step: currentStep, scalar, groups, termin }));
            } catch (e) { /* ignore quota errors */ }
        }, 500);
    }

    function clearDraft() {
        clearTimeout(draftTimer);
        try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* ignore */ }
    }

    function offerDraftRestore() {
        if (CFG.hasOldInput) return;
        let d = null;
        try { d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch (e) { d = null; }
        const banner = document.getElementById('pkDraftBanner');
        if (!d || d.v !== 1 || !banner) return;
        const timeEl = document.getElementById('pkDraftTime');
        if (timeEl) timeEl.textContent = '(' + new Date(d.t).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) + ')';
        banner.classList.remove('hidden');
        banner.classList.add('flex');

        document.getElementById('pkDraftRestore')?.addEventListener('click', function () {
            banner.classList.add('hidden');
            const s = d.scalar || {};
            const lockedFields = ['nomor_kontrak', 'tanggal_kontrak', 'bentuk_kontrak', 'existing_penomoran_id', '_nomor_mode'];
            if (s.kategori_pengadaan) {
                document.getElementById('pk_kategori').value = s.kategori_pengadaan;
                ubahKategori();
            }
            Object.keys(s).forEach(function (nm) {
                if (nm === 'kategori_pengadaan' || nm === '_csrf' || nm === 'csrf_token' || nm === 'id_kontrak' || nm === 'existing_penomoran_id') return;
                if (CFG.isLocked && lockedFields.includes(nm)) return;
                form.querySelectorAll('[name="' + CSS.escape(nm) + '"]').forEach(function (el) {
                    if (CFG.isLocked && el.readOnly) return;
                    if (el.type === 'radio') el.checked = (el.value === s[nm]);
                    else el.value = s[nm];
                    if (nm === 'id_rekanan' && el.tagName === 'SELECT') {
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
            if (window.PengadaanExcelPaste && Array.isArray(d.groups)) {
                window.PengadaanExcelPaste.loadGroups(d.groups);
            }
            if (Array.isArray(d.termin)) {
                CFG.initTermin = d.termin;
                const tb = document.getElementById('pkTerminBody');
                if (tb) tb.textContent = '';
            }
            hitungHari();
            perbaruiBentukKontrak();
            if (!CFG.isLocked && s.existing_penomoran_id) {
                populateExistingNumbers(getBentuk());
                const selPen = document.getElementById('pk_existing_penomoran_id');
                if (selPen) selPen.value = String(s.existing_penomoran_id);
            }
            toggleCaraPembayaran();
            showStep(d.step || 1);
            draftEnabled = true;
        });

        document.getElementById('pkDraftDiscard')?.addEventListener('click', function () {
            banner.classList.add('hidden');
            clearDraft();
            draftEnabled = true;
        });
    }

    function init() {
        // Quick win: chip durasi cepat mengisi tgl_selesai inklusif dari tgl_mulai (bebas pergeseran UTC).
        function formatLocalYmd(dt) {
            const y = dt.getFullYear();
            const m = String(dt.getMonth() + 1).padStart(2, '0');
            const day = String(dt.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + day;
        }
        document.querySelectorAll('[data-pk-durasi]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const hari = parseInt(btn.dataset.pkDurasi || '0', 10);
                const mulaiEl = document.getElementById('pk_tgl_mulai');
                const selesaiEl = document.getElementById('pk_tgl_selesai');
                if (!selesaiEl || !hari) return;
                const baseVal = (mulaiEl && mulaiEl.value) ? mulaiEl.value : (document.getElementById('pk_tanggal_kontrak')?.value || '');
                let d;
                if (/^\d{4}-\d{2}-\d{2}$/.test(baseVal)) {
                    const parts = baseVal.split('-').map(Number);
                    d = new Date(parts[0], parts[1] - 1, parts[2]);
                } else {
                    const now = new Date();
                    d = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                }
                if (isNaN(d.getTime())) return;
                if (mulaiEl && !mulaiEl.value) mulaiEl.value = formatLocalYmd(d);
                d.setDate(d.getDate() + Math.max(0, hari - 1));
                selesaiEl.value = formatLocalYmd(d);
                selesaiEl.dispatchEvent(new Event('change', { bubbles: true }));
                hitungHari();
            });
        });

        // Quick win: modal tambah penyedia cepat (AJAX).
        const qvModal = document.getElementById('pkModalQuickVendor');
        const qvForm = document.getElementById('pkQuickVendorForm');
        const qvMsg = document.getElementById('pkQuickVendorMsg');
        if (qvModal && qvForm) {
            const openQv = function () { if (typeof qvModal.showModal === 'function') qvModal.showModal(); };
            document.getElementById('pkBtnQuickVendor')?.addEventListener('click', openQv);
            qvModal.querySelectorAll('[data-pk-close-vendor]').forEach(function (b) {
                b.addEventListener('click', function () { qvModal.close(); });
            });
            qvForm.addEventListener('submit', function (ev) {
                ev.preventDefault();
                if (qvMsg) { qvMsg.classList.add('hidden'); qvMsg.textContent = ''; }
                const fd = new FormData(qvForm);
                fetch('?action=pengadaan_penyedia_store', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid.' }; }); })
                  .then(function (data) {
                    if (!data || !data.ok) {
                        if (qvMsg) { qvMsg.textContent = (data && data.message) ? data.message : 'Gagal menambah penyedia.'; qvMsg.classList.remove('hidden'); }
                        return;
                    }
                    const sel = document.getElementById('pk_id_rekanan');
                    if (sel) {
                        const opt = document.createElement('option');
                        opt.value = String(data.id_rekanan);
                        opt.textContent = data.nama_perusahaan || 'Penyedia Baru';
                        sel.appendChild(opt);
                        sel.value = String(data.id_rekanan);
                        sel.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    qvForm.reset();
                    qvModal.close();
                }).catch(function () {
                    if (qvMsg) { qvMsg.textContent = 'Gagal menghubungi server.'; qvMsg.classList.remove('hidden'); }
                });
            });
        }

        // Modal Pilih Akun / MAK (Non-Perjalanan Dinas & Non-Gaji)
        const makModal = document.getElementById('modalPengadaanMak');
        const makBtnOpen = document.getElementById('pkBtnOpenMak');
        const makBtnClear = document.getElementById('pkBtnClearMak');
        const makIdInput = document.getElementById('pk_id_mak');
        const makKodeInput = document.getElementById('pk_kode_akun');
        const makInfo = document.getElementById('pkMakInfo');
        const makSearch = document.getElementById('pkMakSearch');
        const makTahun = document.getElementById('pkMakTahun');
        const makBody = document.getElementById('pkMakTableBody');
        const makPageInfo = document.getElementById('pkMakPageInfo');
        const makPrev = document.getElementById('pkMakPrev');
        const makNext = document.getElementById('pkMakNext');

        if (makModal && makBody && CFG.makApiUrl) {
            let makPage = 1;
            let makTotalPages = 1;
            let makTimer = null;

            const makeEl = function (tag, cls, txt) {
                const n = document.createElement(tag);
                if (cls) n.className = cls;
                if (txt !== undefined && txt !== null) n.textContent = String(txt);
                return n;
            };

            const loadMakList = function (page) {
                makPage = Math.max(1, page || 1);
                const params = new URLSearchParams();
                if (makSearch && makSearch.value.trim() !== '') params.set('q', makSearch.value.trim());
                if (makTahun && makTahun.value !== '') params.set('tahun', makTahun.value);
                params.set('page', String(makPage));

                makBody.textContent = '';
                const trL = document.createElement('tr');
                const tdL = makeEl('td', 'px-3 py-6 text-center text-slate-400', 'Memuat daftar akun MAK...');
                tdL.colSpan = 5;
                trL.appendChild(tdL);
                makBody.appendChild(trL);

                const sep = CFG.makApiUrl.includes('?') ? '&' : '?';
                fetch(CFG.makApiUrl + sep + params.toString(), {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        makBody.textContent = '';
                        const items = (data && Array.isArray(data.items)) ? data.items : [];
                        const total = Number((data && data.total) || 0);
                        makPage = Number((data && data.page) || 1);
                        makTotalPages = Math.max(1, Number((data && data.total_pages) || 1));

                        if (makPageInfo) {
                            makPageInfo.textContent = total + ' akun · Hal ' + makPage + '/' + makTotalPages;
                        }
                        if (makPrev) makPrev.disabled = (makPage <= 1);
                        if (makNext) makNext.disabled = (makPage >= makTotalPages);

                        if (items.length === 0) {
                            const trE = document.createElement('tr');
                            const tdE = makeEl('td', 'px-3 py-6 text-center italic text-slate-400', 'Tidak ada akun MAK non-Perjadin yang cocok.');
                            tdE.colSpan = 5;
                            trE.appendChild(tdE);
                            makBody.appendChild(trE);
                            return;
                        }

                        items.forEach(function (it) {
                            const tr = document.createElement('tr');
                            tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/50';

                            const tdKode = makeEl('td', 'px-3 py-2 font-mono text-[11px] font-bold text-slate-900 dark:text-white', it.kode_akun || '-');
                            if (Number(it.tahun_anggaran) > 0) {
                                tdKode.appendChild(makeEl('div', 'text-[10px] font-normal text-slate-500 dark:text-slate-400', 'TA ' + it.tahun_anggaran));
                            }
                            tr.appendChild(tdKode);

                            const tdMak = makeEl('td', 'px-3 py-2 whitespace-nowrap');
                            tdMak.appendChild(makeEl('span', 'rounded bg-amber-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300', it.kode_mak || '-'));
                            if (Number(it.is_blokir) === 1) {
                                tdMak.appendChild(makeEl('div', 'mt-1 inline-block rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'Blokir (*)'));
                            }
                            tr.appendChild(tdMak);

                            tr.appendChild(makeEl('td', 'px-3 py-2 text-slate-700 dark:text-slate-200', it.uraian || '-'));

                            const tdPagu = makeEl('td', 'px-3 py-2 text-right font-mono whitespace-nowrap tabular-nums text-slate-800 dark:text-slate-100', formatRupiah(Number(it.pagu_anggaran || 0)));
                            tdPagu.appendChild(makeEl('div', 'text-[10px] font-normal text-slate-500 dark:text-slate-400', 'Sisa ' + formatRupiah(Number(it.sisa_pagu || 0))));
                            tr.appendChild(tdPagu);

                            const tdAct = makeEl('td', 'px-3 py-2 text-right whitespace-nowrap');
                            const btnPick = makeEl('button', 'btn-role px-2.5 py-1 text-[11px]', 'Pilih');
                            btnPick.type = 'button';
                            btnPick.addEventListener('click', function () {
                                if (makIdInput) makIdInput.value = String(it.id_mak || '');
                                if (makKodeInput) makKodeInput.value = String(it.kode_akun || '');
                                if (makInfo) {
                                    makInfo.textContent = 'MAK ' + (it.kode_mak || '') + ' — ' + (it.uraian || '') + ' · Pagu ' + formatRupiah(Number(it.pagu_anggaran || 0)) + (Number(it.is_blokir) === 1 ? ' [Blokir *]' : '');
                                    makInfo.classList.remove('hidden');
                                }
                                if (makBtnClear) makBtnClear.classList.remove('hidden');
                                saveDraft({ isTrusted: true });
                                makModal.close();
                            });
                            tdAct.appendChild(btnPick);
                            tr.appendChild(tdAct);
                            makBody.appendChild(tr);
                        });
                    })
                    .catch(function () {
                        makBody.textContent = '';
                        const trErr = document.createElement('tr');
                        const tdErr = makeEl('td', 'px-3 py-6 text-center text-red-600 dark:text-red-400', 'Gagal memuat daftar akun MAK.');
                        tdErr.colSpan = 5;
                        trErr.appendChild(tdErr);
                        makBody.appendChild(trErr);
                    });
            };

            if (makBtnOpen) {
                makBtnOpen.addEventListener('click', function () {
                    if (typeof makModal.showModal === 'function') makModal.showModal();
                    loadMakList(1);
                });
            }
            if (makBtnClear) {
                makBtnClear.addEventListener('click', function () {
                    if (makIdInput) makIdInput.value = '';
                    if (makKodeInput) makKodeInput.value = '';
                    if (makInfo) {
                        makInfo.textContent = '';
                        makInfo.classList.add('hidden');
                    }
                    makBtnClear.classList.add('hidden');
                    saveDraft({ isTrusted: true });
                });
            }
            if (makKodeInput) {
                makKodeInput.addEventListener('input', function () {
                    if (makIdInput) makIdInput.value = '';
                    if (makInfo) makInfo.classList.add('hidden');
                    if (makBtnClear) makBtnClear.classList.toggle('hidden', makKodeInput.value.trim() === '');
                });
            }
            if (makSearch) {
                makSearch.addEventListener('input', function () {
                    clearTimeout(makTimer);
                    makTimer = setTimeout(function () { loadMakList(1); }, 250);
                });
            }
            if (makTahun) {
                makTahun.addEventListener('change', function () { loadMakList(1); });
            }
            if (makPrev) makPrev.addEventListener('click', function () { if (makPage > 1) loadMakList(makPage - 1); });
            if (makNext) makNext.addEventListener('click', function () { if (makPage < makTotalPages) loadMakList(makPage + 1); });
            makModal.querySelectorAll('[data-pk-close-mak]').forEach(function (b) {
                b.addEventListener('click', function () { makModal.close(); });
            });
            makModal.addEventListener('click', function (ev) {
                if (ev.target === makModal) makModal.close();
            });
        }

        document.getElementById('pk_tgl_mulai')?.addEventListener('change', function () { hitungHari(); perbaruiBentukKontrak(); });
        document.getElementById('pk_tgl_selesai')?.addEventListener('change', hitungHari);
        document.getElementById('pk_kategori')?.addEventListener('change', ubahKategori);
        document.getElementById('pk_metode')?.addEventListener('change', function () { syncJenisKontrak(); perbaruiBentukKontrak(); });
        document.getElementById('pk_nomor_kontrak')?.addEventListener('input', perbaruiBentukKontrak);
        form.querySelectorAll('input[name="bentuk_kontrak"]').forEach(function (r) { r.addEventListener('change', perbaruiBentukKontrak); });
        form.querySelectorAll('input[name="_nomor_mode"]').forEach(function (r) { r.addEventListener('change', updateNomorModeUI); });
        form.querySelectorAll('input[name="cara_pembayaran"]').forEach(function (r) { r.addEventListener('change', toggleCaraPembayaran); });
        document.getElementById('pk_non_pkp')?.addEventListener('change', function () {
            if (window.PengadaanExcelPaste) window.PengadaanExcelPaste.recalcAll();
        });

        document.getElementById('pkSelectJmlTermin')?.addEventListener('change', function (e) { ubahJumlahTermin(e.target.value); });
        document.getElementById('pkBtnBagiRata')?.addEventListener('click', bagiRataTermin);
        document.getElementById('pkBtnAddTermin')?.addEventListener('click', function () { tambahBarisTermin(); });
        document.getElementById('pkBtnAdjustTermin')?.addEventListener('click', sesuaikanSelisihTermin);

        const nilaiEl = document.getElementById('pk_nilai_kontrak');
        if (nilaiEl) {
            nilaiEl.addEventListener('input', function () {
                formatInputRibuan(nilaiEl);
                perbaruiBentukKontrak();
                hitungSemuaTermin();
            });
        }

        // Convert all .pk-rupiah values to pure digits on submit
        form.addEventListener('formdata', function (ev) {
            form.querySelectorAll('.pk-rupiah[name]').forEach(function (el) {
                if (!el.disabled) {
                    ev.formData.set(el.name, String(parseRupiah(el.value)));
                }
            });
            const cara = getCara();
            if (cara !== 'termin') {
                ev.formData.set('jumlah_termin', '1');
            }
            if (!CFG.isLocked && getBentuk() !== 'SP') {
                const mode = getNomorMode();
                ev.formData.set('_nomor_mode', mode);
                if (mode === 'auto') {
                    ev.formData.set('nomor_kontrak', '');
                    ev.formData.delete('existing_penomoran_id');
                }
            }
        });

        document.querySelectorAll('[data-pk-step-btn]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = Number(btn.dataset.pkStepBtn);
                if (target <= currentStep) {
                    showStep(target);
                    return;
                }
                for (let s = 1; s < target; s++) {
                    if (!validateStep(s)) return;
                }
                showStep(target);
            });
        });

        document.getElementById('pkBtnPrev')?.addEventListener('click', function () { showStep(currentStep - 1); });
        document.getElementById('pkBtnNext')?.addEventListener('click', function () {
            if (validateStep(currentStep)) showStep(currentStep + 1);
        });

        form.addEventListener('submit', function (ev) {
            if (currentStep !== 4) {
                ev.preventDefault();
                if (validateStep(currentStep)) showStep(currentStep + 1);
                return;
            }
            for (let s = 1; s <= 4; s++) {
                if (!validateStep(s)) {
                    ev.preventDefault();
                    return;
                }
            }
            clearDraft();
        });

        form.addEventListener('input', saveDraft);
        form.addEventListener('change', saveDraft);

        ubahKategori();
        // Keep initial selected metode/jenis in edit/old-input mode
        const metEl = document.getElementById('pk_metode');
        if (metEl && metEl.dataset.awal) metEl.value = metEl.dataset.awal;
        const jnsEl = document.getElementById('pk_jenis_kontrak');
        if (jnsEl && jnsEl.dataset.awal) {
            syncJenisKontrak();
            if (Array.from(jnsEl.options).some(function (o) { return o.value === jnsEl.dataset.awal; })) {
                jnsEl.value = jnsEl.dataset.awal;
            }
        }

        hitungHari();
        perbaruiBentukKontrak();
        toggleCaraPembayaran();
        showStep(1);
        offerDraftRestore();
    }

    window.PengadaanKontrakForm = {
        parseRupiah: parseRupiah,
        formatRibuan: formatRibuan,
        formatRupiah: formatRupiah,
        formatInputRibuan: formatInputRibuan,
        syncNilaiKontrakDariRincian: syncNilaiKontrakDariRincian,
        config: CFG,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
