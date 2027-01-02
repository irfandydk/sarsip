/**
 * Dashboard Keuangan E-SPPD (Self-Hosted, Zero-Chart Lean Runtime)
 * - 3 Instant Tabs: Ringkasan Keuangan, Monitoring DIPA/POK, Simulator Pergeseran Pagu
 * - Slide-Over Detail Drawer (<dialog>), What-If Simulator (<dialog>), Ctrl+K Command Palette (<dialog>)
 * - Formula-safe CSV export
 *
 * Strictly safe DOM construction (createElement + textContent); zero native alert/confirm/prompt.
 */
(function (global) {
  'use strict';

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function fmtRp(num) {
    const n = Math.round(Number(num) || 0);
    const abs = Math.abs(n).toLocaleString('id-ID');
    return n < 0 ? '(Rp ' + abs + ')' : 'Rp ' + abs;
  }

  function fmtRpPlain(num) {
    const n = Math.round(Number(num) || 0);
    return (n < 0 ? '-Rp ' : 'Rp ') + Math.abs(n).toLocaleString('id-ID');
  }

  function fmtShort(num) {
    const n = Number(num) || 0;
    const abs = Math.abs(n);
    const sign = n < 0 ? '-' : '';
    if (abs >= 1e9) return sign + 'Rp ' + (abs / 1e9).toFixed(2).replace('.', ',') + ' M';
    if (abs >= 1e6) return sign + 'Rp ' + (abs / 1e6).toFixed(1).replace('.', ',') + ' Jt';
    return fmtRpPlain(n);
  }

  function fmtPct(num) {
    return (Number(num) || 0).toFixed(1).replace('.', ',') + '%';
  }

  function csvSafeCell(value) {
    let s = String(value === null || value === undefined ? '' : value);
    if (/^[=+\-@\t\r]/.test(s)) {
      s = "'" + s;
    }
    return '"' + s.replace(/"/g, '""') + '"';
  }

  function boot() {
    const dataEl = document.getElementById('keuanganDashboardBoot');
    if (!dataEl) return;
    let payload = {};
    try {
      payload = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
      return;
    }

    const baseMetrics = payload.metrics || {};
    const baseMak = Array.isArray(payload.serapanByMak) ? payload.serapanByMak : [];
    const tripsByMak = payload.tripsByMak || {};
    const recentTrips = Array.isArray(payload.recentTrips) ? payload.recentTrips : [];
    const selesaiTrips = Array.isArray(payload.selesaiTrips) ? payload.selesaiTrips : [];
    const urls = payload.urls || {};
    const katLabels = payload.kategoriLabels || {};
    const tahun = Number(payload.tahun) || new Date().getFullYear();

    const state = {
      tab: 'overview',
      sumber: 'ALL',
      periode: 12,
      search: '',
      showBlokir: true,
      density: 'comfortable',
      simOverrides: {}, // { [id_mak]: delta }
      expandedNodes: new Set(),
      cmdActiveIdx: 0,
      cmdItems: [],
    };

    // Default expand top 2 programs & 4 activities
    baseMak.forEach(function (m) {
      state.expandedNodes.add('prog-' + (m.kode_program || 'LAINNYA'));
      state.expandedNodes.add('keg-' + (m.kode_program || 'LAINNYA') + '-' + (m.kode_kegiatan || 'LAINNYA'));
    });

    function computeState() {
      const filteredMak = baseMak
        .filter(function (m) {
          return state.sumber === 'ALL' || m.sumber_dana === state.sumber;
        })
        .map(function (m) {
          const id = Number(m.id_mak);
          const simDelta = Number(state.simOverrides[id] || 0);
          const isBlokir = Number(m.is_blokir) === 1;
          const paguAwal = Number(m.pagu_anggaran || 0);
          const blokir = isBlokir ? paguAwal : 0;
          const paguEfektif = Math.max(0, paguAwal - blokir + simDelta);
          const realisasi = Number(m.total_serapan || 0);
          const sisa = paguEfektif - realisasi;
          const pct = paguEfektif > 0 ? (realisasi / paguEfektif) * 100 : (realisasi > 0 ? 100 : 0);
          return Object.assign({}, m, {
            simDelta: simDelta,
            paguAwal: paguAwal,
            blokir: blokir,
            paguEfektif: paguEfektif,
            realisasi: realisasi,
            sisa: sisa,
            pct: pct,
          });
        });

      const totals = filteredMak.reduce(function (acc, m) {
        acc.paguAwal += m.paguAwal;
        acc.blokir += m.blokir;
        acc.paguEfektif += m.paguEfektif;
        acc.realisasiMak += m.realisasi;
        return acc;
      }, { paguAwal: 0, blokir: 0, paguEfektif: 0, realisasiMak: 0 });

      const monthlyAll = Array.isArray(baseMetrics.monthly_serapan) ? baseMetrics.monthly_serapan : Array(12).fill(0);
      const monthlySlice = monthlyAll.slice(0, state.periode).map(Number);
      const totalSerapanAll = state.sumber === 'ALL'
        ? monthlySlice.reduce(function (s, v) { return s + v; }, 0)
        : totals.realisasiMak;

      totals.realisasi = totalSerapanAll;
      totals.sisa = totals.paguEfektif - totals.realisasi;
      totals.pctSerapan = totals.paguEfektif > 0 ? (totals.realisasi / totals.paguEfektif) * 100 : 0;
      totals.minusAccounts = filteredMak.filter(function (m) { return m.sisa < -0.01; });
      totals.lowAccounts = filteredMak.filter(function (m) { return !m.is_blokir && m.paguEfektif > 0 && m.pct < 40 && m.sisa >= 0; });
      totals.blokirAccounts = filteredMak.filter(function (m) { return m.blokir > 0; });

      return { accounts: filteredMak, totals: totals, monthlyAll: monthlyAll };
    }

    function setTab(tabName) {
      state.tab = tabName;
      ['overview', 'dipa', 'simulator'].forEach(function (name) {
        const panel = document.getElementById('tab-panel-' + name);
        const btn = document.querySelector('[data-dash-tab="' + name + '"]');
        const isActive = name === tabName;
        if (panel) panel.hidden = !isActive;
        if (btn) {
          btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
          btn.className = isActive
            ? 'inline-flex items-center gap-1.5 rounded-xl bg-role-primary px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition'
            : 'inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700';
        }
      });
      renderAll();
    }

    function renderAll() {
      const computed = computeState();
      const hasSim = Object.keys(state.simOverrides).length > 0;

      const simBanner = document.getElementById('simBanner');
      if (simBanner) {
        simBanner.classList.toggle('hidden', !hasSim);
        simBanner.classList.toggle('flex', hasSim);
      }
      const btnResetSimTab = document.getElementById('btnResetSimTab');
      if (btnResetSimTab) btnResetSimTab.classList.toggle('hidden', !hasSim);

      const badgeMinus = document.getElementById('badgeMinusCount');
      if (badgeMinus) {
        const mc = computed.totals.minusAccounts.length;
        badgeMinus.textContent = String(mc);
        badgeMinus.classList.toggle('hidden', mc === 0);
      }

      updateKpis(computed);
      renderCategoryBullets();
      renderDipaTree(computed);
      renderSimulatorTab(computed);
    }

    function updateKpis(computed) {
      const t = computed.totals;
      const paguEl = document.getElementById('kpiPaguEfektif');
      const blokirEl = document.getElementById('kpiBlokirBadge');
      const realEl = document.getElementById('kpiRealisasi');
      const realPctEl = document.getElementById('kpiRealisasiPct');
      const sisaEl = document.getElementById('kpiSisaPagu');
      const sisaBadgeEl = document.getElementById('kpiSisaBadge');
      const sisaPctEl = document.getElementById('kpiSisaPct');
      const sisaIconWrap = document.getElementById('kpiSisaIconWrap');

      if (paguEl) {
        paguEl.textContent = fmtShort(t.paguEfektif);
        paguEl.title = fmtRpPlain(t.paguEfektif);
      }
      if (blokirEl) blokirEl.textContent = 'Blokir: ' + fmtShort(t.blokir);
      if (realEl) {
        realEl.textContent = fmtShort(t.realisasi);
        realEl.title = fmtRpPlain(t.realisasi);
      }
      const outNomEl = document.getElementById('kpiOutstandingNom');
      if (outNomEl) {
        const pipe = baseMetrics.pipeline_summary || {};
        const outNom = Number(pipe.outstanding_sp2d_nominal || 0);
        outNomEl.textContent = fmtShort(outNom);
        outNomEl.title = fmtRpPlain(outNom);
      }
      if (realPctEl) {
        const targetPct = (state.periode / 12) * 100;
        const diff = t.pctSerapan - targetPct;
        realPctEl.textContent = fmtPct(t.pctSerapan) + ' (' + (diff >= 0 ? '+' : '') + diff.toFixed(1).replace('.', ',') + '% target)';
        realPctEl.className = diff >= -10
          ? 'rounded-full bg-emerald-500/15 px-2 py-0.5 font-mono font-semibold text-emerald-700 tabular-nums dark:text-emerald-400'
          : 'rounded-full bg-amber-500/15 px-2 py-0.5 font-mono font-semibold text-amber-700 tabular-nums dark:text-amber-400';
      }
      if (sisaEl) {
        sisaEl.textContent = fmtShort(t.sisa);
        sisaEl.title = fmtRpPlain(t.sisa);
        sisaEl.className = 'mt-1 font-mono text-2xl font-extrabold tabular-nums ' +
          (t.sisa < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white');
      }
      if (sisaIconWrap) {
        sisaIconWrap.className = 'rounded-xl p-2 ' + (t.minusAccounts.length > 0
          ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'
          : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300');
      }
      if (sisaBadgeEl) {
        if (t.minusAccounts.length > 0) {
          sisaBadgeEl.textContent = t.minusAccounts.length + ' Akun Pagu Minus!';
          sisaBadgeEl.className = 'rounded-full bg-rose-500/15 px-2 py-0.5 font-bold text-rose-600 cursor-pointer dark:text-rose-400';
          sisaBadgeEl.onclick = function () { openSimulatorModal(t.minusAccounts[0].id_mak); };
        } else {
          sisaBadgeEl.textContent = 'Aman';
          sisaBadgeEl.className = 'rounded-full bg-emerald-500/15 px-2 py-0.5 font-semibold text-emerald-700 dark:text-emerald-400';
          sisaBadgeEl.onclick = null;
        }
      }
      if (sisaPctEl) {
        sisaPctEl.textContent = fmtPct(t.paguEfektif > 0 ? Math.max(-999, 100 - t.pctSerapan) : 0);
      }
    }

    function renderCategoryBullets() {
      const wrap = document.getElementById('kategoriBulletWrap');
      if (!wrap) return;
      const bd = baseMetrics.breakdown_kategori || {};
      const barColors = {
        jaldis_umum: 'bg-sky-500',
        operasi_sar: 'bg-orange-500',
        latihan: 'bg-emerald-500',
        siaga_khusus: 'bg-indigo-500',
      };
      const totalSerapan = Object.keys(bd).reduce(function (s, k) { return s + Number((bd[k] && bd[k].serapan) || 0); }, 0);
      const frag = document.createDocumentFragment();
      ['operasi_sar', 'jaldis_umum', 'latihan', 'siaga_khusus'].forEach(function (key) {
        const row = bd[key] || { label: katLabels[key] || key, jumlah: 0, serapan: 0 };
        const val = Number(row.serapan || 0);
        const pct = totalSerapan > 0 ? (val / totalSerapan) * 100 : 0;
        const card = el('div', 'space-y-1.5 rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40');
        const head = el('div', 'flex items-center justify-between gap-2 text-xs');
        head.appendChild(el('span', 'truncate font-bold text-slate-800 dark:text-slate-200', row.label || key));
        head.appendChild(el('span', 'shrink-0 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:text-slate-300', fmtPct(pct)));
        const track = el('div', 'h-2.5 w-full overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-800');
        const fill = el('div', 'h-full rounded-full transition-all duration-300 ' + (barColors[key] || 'bg-slate-500'));
        fill.style.width = Math.min(100, pct).toFixed(1) + '%';
        track.appendChild(fill);
        const foot = el('div', 'flex items-center justify-between gap-2 font-mono text-[11px] text-slate-500 tabular-nums dark:text-slate-400');
        foot.appendChild(el('span', '', fmtShort(val)));
        foot.appendChild(el('span', '', Number(row.jumlah || 0) + ' giat'));
        card.appendChild(head);
        card.appendChild(track);
        card.appendChild(foot);
        frag.appendChild(card);
      });
      wrap.replaceChildren(frag);
    }

    function renderDipaTree(computed) {
      const headRow = document.getElementById('dipaTreeHeaderRow');
      const tbody = document.getElementById('dipaTreeBody');
      const tfoot = document.getElementById('dipaTreeFoot');
      if (!headRow || !tbody || !tfoot) return;

      const pad = state.density === 'compact' ? 'py-2' : 'py-3.5';
      const hFrag = document.createDocumentFragment();
      hFrag.appendChild(el('th', 'px-4 py-3', 'Struktur Program / Kegiatan / Akun MAK'));
      hFrag.appendChild(el('th', 'px-4 py-3 text-right', 'Pagu Efektif'));
      if (state.showBlokir) hFrag.appendChild(el('th', 'px-4 py-3 text-right', 'Blokir'));
      hFrag.appendChild(el('th', 'px-4 py-3 text-right', 'Realisasi SPPD'));
      hFrag.appendChild(el('th', 'px-4 py-3 text-right', 'Sisa Pagu'));
      hFrag.appendChild(el('th', 'px-4 py-3 text-right', '% Serapan'));
      headRow.replaceChildren(hFrag);

      const q = state.search.trim().toLowerCase();
      const filtered = computed.accounts.filter(function (m) {
        if (!q) return true;
        return (m.kode_akun + ' ' + m.uraian + ' ' + m.kode_program + ' ' + m.uraian_program + ' ' + m.kode_kegiatan + ' ' + m.uraian_kegiatan).toLowerCase().includes(q);
      });

      const tree = {};
      filtered.forEach(function (m) {
        const pKey = m.kode_program || 'LAINNYA';
        const kKey = pKey + '-' + (m.kode_kegiatan || 'LAINNYA');
        if (!tree[pKey]) {
          tree[pKey] = { label: pKey + ' — ' + (m.uraian_program || 'Program Lainnya'), pagu: 0, blokir: 0, real: 0, sisa: 0, kegs: {} };
        }
        const p = tree[pKey];
        p.pagu += m.paguEfektif; p.blokir += m.blokir; p.real += m.realisasi; p.sisa += m.sisa;
        if (!p.kegs[kKey]) {
          p.kegs[kKey] = { label: (m.kode_kegiatan || 'LAINNYA') + ' — ' + (m.uraian_kegiatan || 'Kegiatan Lainnya'), pagu: 0, blokir: 0, real: 0, sisa: 0, items: [] };
        }
        const k = p.kegs[kKey];
        k.pagu += m.paguEfektif; k.blokir += m.blokir; k.real += m.realisasi; k.sisa += m.sisa;
        k.items.push(m);
      });

      const bFrag = document.createDocumentFragment();
      Object.keys(tree).sort().forEach(function (pKey) {
        const pData = tree[pKey];
        const pNodeId = 'prog-' + pKey;
        const pOpen = state.expandedNodes.has(pNodeId) || q.length > 0;
        const pPct = pData.pagu > 0 ? (pData.real / pData.pagu) * 100 : 0;

        const pTr = el('tr', 'cursor-pointer bg-slate-50 font-bold text-slate-900 dark:bg-slate-800/60 dark:text-white');
        const pTd = el('td', 'px-4 ' + pad);
        pTd.appendChild(el('span', 'mr-2 inline-block w-3 text-role-primary', pOpen ? '▾' : '▸'));
        pTd.appendChild(document.createTextNode(pData.label));
        pTr.appendChild(pTd);
        pTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtRp(pData.pagu)));
        if (state.showBlokir) pTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums text-amber-600 dark:text-amber-400', fmtRp(pData.blokir)));
        pTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtRp(pData.real)));
        pTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums ' + (pData.sisa < 0 ? 'text-rose-600 dark:text-rose-400' : ''), fmtRp(pData.sisa)));
        pTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtPct(pPct)));
        pTr.addEventListener('click', function () {
          if (state.expandedNodes.has(pNodeId)) state.expandedNodes.delete(pNodeId); else state.expandedNodes.add(pNodeId);
          renderDipaTree(computed);
        });
        bFrag.appendChild(pTr);

        if (!pOpen) return;
        Object.keys(pData.kegs).sort().forEach(function (kKey) {
          const kData = pData.kegs[kKey];
          const kNodeId = 'keg-' + kKey;
          const kOpen = state.expandedNodes.has(kNodeId) || q.length > 0;
          const kPct = kData.pagu > 0 ? (kData.real / kData.pagu) * 100 : 0;

          const kTr = el('tr', 'cursor-pointer bg-white font-semibold text-slate-700 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800/40');
          const kTd = el('td', 'pl-8 pr-4 ' + pad);
          kTd.appendChild(el('span', 'mr-2 inline-block w-3 text-slate-400', kOpen ? '▾' : '▸'));
          kTd.appendChild(document.createTextNode(kData.label));
          kTr.appendChild(kTd);
          kTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtRp(kData.pagu)));
          if (state.showBlokir) kTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums text-amber-600 dark:text-amber-400', fmtRp(kData.blokir)));
          kTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtRp(kData.real)));
          kTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums ' + (kData.sisa < 0 ? 'text-rose-600 dark:text-rose-400' : ''), fmtRp(kData.sisa)));
          kTr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtPct(kPct)));
          kTr.addEventListener('click', function () {
            if (state.expandedNodes.has(kNodeId)) state.expandedNodes.delete(kNodeId); else state.expandedNodes.add(kNodeId);
            renderDipaTree(computed);
          });
          bFrag.appendChild(kTr);

          if (!kOpen) return;
          kData.items.forEach(function (m) {
            const tr = el('tr', 'cursor-pointer transition hover:bg-orange-50/60 dark:hover:bg-orange-500/10 ' + (m.sisa < 0 ? 'bg-rose-50/40 dark:bg-rose-950/20' : ''));
            const tdName = el('td', 'pl-14 pr-4 ' + pad);
            const titleLine = el('div', 'flex flex-wrap items-center gap-2');
            titleLine.appendChild(el('span', 'rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-orange-700 dark:bg-slate-800 dark:text-orange-400', m.kode_mak || m.kode_akun));
            titleLine.appendChild(el('span', 'font-medium text-slate-800 dark:text-slate-200', m.uraian));
            if (m.is_blokir) titleLine.appendChild(el('span', 'rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:text-amber-300', 'Blokir'));
            if (m.simDelta !== 0) titleLine.appendChild(el('span', 'rounded bg-indigo-500/20 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 dark:text-indigo-300', 'Simulasi'));
            tdName.appendChild(titleLine);
            tdName.appendChild(el('div', 'mt-0.5 font-mono text-[10px] text-slate-400', m.kode_akun + ' · ' + m.sumber_dana + ' · ' + m.jumlah_sppd + ' SPPD'));
            tr.appendChild(tdName);
            tr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtRp(m.paguEfektif)));
            if (state.showBlokir) tr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums text-amber-600 dark:text-amber-400', fmtRp(m.blokir)));
            tr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums', fmtRp(m.realisasi)));
            tr.appendChild(el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums ' + (m.sisa < 0 ? 'font-bold text-rose-600 dark:text-rose-400' : ''), fmtRp(m.sisa)));
            const tdPct = el('td', 'whitespace-nowrap px-4 ' + pad + ' text-right font-mono tabular-nums');
            const pctCls = m.sisa < 0 ? 'bg-rose-500/15 text-rose-600' : (m.pct < 40 ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400');
            tdPct.appendChild(el('span', 'rounded-full px-2 py-0.5 text-[11px] font-bold ' + pctCls, fmtPct(m.pct)));
            tr.appendChild(tdPct);
            tr.addEventListener('click', function () { openAccountDrawer(m.id_mak); });
            bFrag.appendChild(tr);
          });
        });
      });

      if (filtered.length === 0) {
        const trEmpty = el('tr');
        const tdEmpty = el('td', 'p-8 text-center text-slate-400', 'Tidak ada akun MAK yang cocok dengan pencarian/filter.');
        tdEmpty.colSpan = state.showBlokir ? 6 : 5;
        trEmpty.appendChild(tdEmpty);
        bFrag.appendChild(trEmpty);
      }
      tbody.replaceChildren(bFrag);

      const fSum = filtered.reduce(function (a, m) {
        a.pagu += m.paguEfektif; a.blokir += m.blokir; a.real += m.realisasi; a.sisa += m.sisa;
        return a;
      }, { pagu: 0, blokir: 0, real: 0, sisa: 0 });
      const fPct = fSum.pagu > 0 ? (fSum.real / fSum.pagu) * 100 : 0;
      const fTr = el('tr');
      fTr.appendChild(el('td', 'whitespace-nowrap px-4 py-3.5', 'GRAND TOTAL (' + filtered.length + ' Akun MAK)'));
      fTr.appendChild(el('td', 'whitespace-nowrap px-4 py-3.5 text-right font-mono tabular-nums', fmtRp(fSum.pagu)));
      if (state.showBlokir) fTr.appendChild(el('td', 'whitespace-nowrap px-4 py-3.5 text-right font-mono tabular-nums text-amber-300', fmtRp(fSum.blokir)));
      fTr.appendChild(el('td', 'whitespace-nowrap px-4 py-3.5 text-right font-mono tabular-nums text-emerald-400', fmtRp(fSum.real)));
      fTr.appendChild(el('td', 'whitespace-nowrap px-4 py-3.5 text-right font-mono tabular-nums', fmtRp(fSum.sisa)));
      fTr.appendChild(el('td', 'whitespace-nowrap px-4 py-3.5 text-right font-mono tabular-nums text-orange-400', fmtPct(fPct)));
      tfoot.replaceChildren(fTr);
    }

    function openAccountDrawer(idMak) {
      const computed = computeState();
      const acc = computed.accounts.find(function (m) { return Number(m.id_mak) === Number(idMak); });
      const dlg = document.getElementById('modalAccountDrawer');
      if (!acc || !dlg) return;

      document.getElementById('drawerKodeAkun').textContent = acc.kode_akun;
      document.getElementById('drawerUraian').textContent = acc.uraian;
      document.getElementById('drawerMeta').textContent = acc.kode_program + ' · ' + acc.kode_kegiatan + ' · ' + acc.sumber_dana + (acc.is_blokir ? ' · BLOKIR' : '');

      const body = document.getElementById('drawerBody');
      const frag = document.createDocumentFragment();

      const grid = el('div', 'grid grid-cols-2 gap-3');
      const c1 = el('div', 'rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950');
      c1.appendChild(el('div', 'text-[11px] text-slate-500', 'Pagu Efektif'));
      c1.appendChild(el('div', 'mt-0.5 font-mono text-sm font-bold tabular-nums', fmtRp(acc.paguEfektif)));
      const c2 = el('div', 'rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950');
      c2.appendChild(el('div', 'text-[11px] text-slate-500', 'Sisa Pagu'));
      c2.appendChild(el('div', 'mt-0.5 font-mono text-sm font-bold tabular-nums ' + (acc.sisa < 0 ? 'text-rose-600 dark:text-rose-400' : ''), fmtRp(acc.sisa)));
      grid.appendChild(c1); grid.appendChild(c2);
      frag.appendChild(grid);

      const progWrap = el('div');
      const progHead = el('div', 'mb-1.5 flex justify-between font-semibold');
      progHead.appendChild(el('span', '', 'Proporsi Serapan'));
      progHead.appendChild(el('span', 'font-mono', fmtPct(acc.pct)));
      const track = el('div', 'h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800');
      const fill = el('div', 'h-full rounded-full ' + (acc.sisa < 0 ? 'bg-rose-500' : 'bg-orange-500'));
      fill.style.width = Math.min(100, acc.pct).toFixed(1) + '%';
      track.appendChild(fill);
      progWrap.appendChild(progHead); progWrap.appendChild(track);
      frag.appendChild(progWrap);

      const trips = Array.isArray(tripsByMak[acc.id_mak]) ? tripsByMak[acc.id_mak] : [];
      const tripSec = el('div', 'space-y-2');
      tripSec.appendChild(el('div', 'font-bold text-slate-800 dark:text-slate-100', 'Perjalanan Dinas Terkait (' + trips.length + ')'));
      if (trips.length === 0) {
        tripSec.appendChild(el('div', 'rounded-xl border border-dashed border-slate-300 p-4 text-center italic text-slate-400 dark:border-slate-700', 'Belum ada SPPD aktif/selesai pada akun ini.'));
      } else {
        trips.forEach(function (tr) {
          const card = el('a', 'block rounded-xl border border-slate-200 bg-slate-50 p-3 transition hover:border-role-primary dark:border-slate-800 dark:bg-slate-950');
          card.href = (urls.sppdDetailBase || '#') + encodeURIComponent(String(tr.id_sppd));
          const top = el('div', 'flex justify-between gap-2 font-mono text-[11px]');
          top.appendChild(el('span', 'font-bold text-role-soft-text', tr.nomor_spt));
          top.appendChild(el('span', 'font-bold tabular-nums', fmtRp(tr.total_biaya)));
          card.appendChild(top);
          card.appendChild(el('div', 'mt-1 text-slate-700 dark:text-slate-300', tr.maksud_perjalanan || tr.tempat_tujuan));
          const meta = el('div', 'mt-1.5 flex flex-wrap gap-1.5 text-[10px]');
          meta.appendChild(el('span', 'rounded bg-slate-200 px-1.5 py-0.5 font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300', tr.mekanisme_label));
          if (tr.nomor_sp2d) meta.appendChild(el('span', 'rounded bg-emerald-500/15 px-1.5 py-0.5 font-mono font-bold text-emerald-700 dark:text-emerald-300', 'SP2D: ' + tr.nomor_sp2d));
          card.appendChild(meta);
          tripSec.appendChild(card);
        });
      }
      frag.appendChild(tripSec);

      if (Array.isArray(acc.detil_list) && acc.detil_list.length > 0) {
        const detSec = el('div', 'space-y-1.5');
        detSec.appendChild(el('div', 'font-bold text-slate-800 dark:text-slate-100', 'Rincian RKKS (' + acc.detil_list.length + ' item)'));
        acc.detil_list.slice(0, 10).forEach(function (d) {
          const r = el('div', 'flex justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-950');
          r.appendChild(el('span', 'truncate text-slate-700 dark:text-slate-300', d.uraian || d.nama || '-'));
          r.appendChild(el('span', 'shrink-0 font-mono font-semibold tabular-nums', fmtRp(d.jumlah || d.total || 0)));
          detSec.appendChild(r);
        });
        frag.appendChild(detSec);
      }

      body.replaceChildren(frag);

      const footer = document.getElementById('drawerFooter');
      if (acc.sisa < 0) {
        const btn = el('button', 'w-full rounded-xl bg-rose-600 py-2.5 text-xs font-bold text-white transition hover:bg-rose-700', 'Tutup Pagu Minus via Simulator →');
        btn.type = 'button';
        btn.addEventListener('click', function () { dlg.close(); openSimulatorModal(acc.id_mak); });
        footer.replaceChildren(btn);
        footer.classList.remove('hidden');
      } else {
        footer.classList.add('hidden');
        footer.replaceChildren();
      }

      dlg.showModal();
    }

    function renderSimulatorTab(computed) {
      const wrap = document.getElementById('simMinusCards');
      if (!wrap) return;
      const frag = document.createDocumentFragment();
      const minus = computed.totals.minusAccounts;
      if (minus.length === 0) {
        const okCard = el('div', 'md:col-span-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-8 text-center dark:border-emerald-800 dark:bg-emerald-950/30');
        okCard.appendChild(el('div', 'text-sm font-bold text-emerald-800 dark:text-emerald-300', 'Tidak Ada Pagu Minus!'));
        okCard.appendChild(el('p', 'mt-1 text-xs text-emerald-700/80 dark:text-emerald-400/80', 'Seluruh akun MAK aktif berada pada posisi saldo positif (aman).'));
        frag.appendChild(okCard);
      } else {
        minus.forEach(function (m) {
          const card = el('div', 'rounded-2xl border border-rose-200 bg-rose-50 p-5 space-y-3 dark:border-rose-800/60 dark:bg-rose-950/30');
          const top = el('div', 'flex items-center justify-between');
          top.appendChild(el('span', 'rounded bg-rose-600 px-2 py-0.5 font-mono text-xs font-bold text-white', m.kode_mak || m.kode_akun));
          top.appendChild(el('span', 'font-mono text-xs font-bold text-rose-600 tabular-nums dark:text-rose-400', fmtRp(m.sisa)));
          card.appendChild(top);
          card.appendChild(el('div', 'text-sm font-bold text-slate-900 dark:text-white', m.uraian));
          card.appendChild(el('div', 'text-xs text-slate-600 dark:text-slate-300', 'Pagu Efektif: ' + fmtRpPlain(m.paguEfektif) + ' · Realisasi: ' + fmtRpPlain(m.realisasi)));
          const btn = el('button', 'w-full rounded-xl border border-rose-300 bg-white py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-600 hover:text-white dark:border-rose-700 dark:bg-slate-900 dark:text-rose-400', 'Tutup Pagu Minus Ini →');
          btn.type = 'button';
          btn.addEventListener('click', function () { openSimulatorModal(m.id_mak); });
          card.appendChild(btn);
          frag.appendChild(card);
        });
      }
      wrap.replaceChildren(frag);
    }

    function openSimulatorModal(presetDstId) {
      const dlg = document.getElementById('modalBudgetSimulator');
      const srcSel = document.getElementById('simSrc');
      const dstSel = document.getElementById('simDst');
      const amtInp = document.getElementById('simAmt');
      const matrixWrap = document.getElementById('simMatrixWrap');
      if (!dlg || !srcSel || !dstSel || !amtInp || !matrixWrap) return;

      const computed = computeState();
      const surplus = computed.accounts.filter(function (m) { return m.sisa > 0; });
      if (computed.accounts.length < 2) {
        if (typeof global.showToast === 'function') global.showToast('Minimal 2 akun MAK diperlukan untuk simulasi.', 'warning');
        return;
      }

      const sFrag = document.createDocumentFragment();
      (surplus.length > 0 ? surplus : computed.accounts).forEach(function (m) {
        const opt = el('option', '', (m.kode_mak || m.kode_akun) + ' — ' + m.uraian.slice(0, 32) + ' (Sisa ' + fmtShort(m.sisa) + ')');
        opt.value = String(m.id_mak);
        sFrag.appendChild(opt);
      });
      srcSel.replaceChildren(sFrag);

      const dFrag = document.createDocumentFragment();
      computed.accounts.forEach(function (m) {
        const tag = m.sisa < 0 ? 'MINUS ' : 'Sisa ';
        const opt = el('option', '', (m.kode_mak || m.kode_akun) + ' — ' + m.uraian.slice(0, 32) + ' (' + tag + fmtShort(Math.abs(m.sisa)) + ')');
        opt.value = String(m.id_mak);
        dFrag.appendChild(opt);
      });
      dstSel.replaceChildren(dFrag);

      if (presetDstId) {
        dstSel.value = String(presetDstId);
      } else if (computed.totals.minusAccounts.length > 0) {
        dstSel.value = String(computed.totals.minusAccounts[0].id_mak);
      }

      function drawMatrix() {
        const sAcc = computed.accounts.find(function (m) { return String(m.id_mak) === srcSel.value; });
        const dAcc = computed.accounts.find(function (m) { return String(m.id_mak) === dstSel.value; });
        const amt = Math.max(0, Number(amtInp.value) || 0);
        if (!sAcc || !dAcc) return;

        const tbl = el('table', 'w-full text-left text-xs');
        const thead = el('thead', 'bg-slate-100 uppercase text-slate-500 dark:bg-slate-800');
        const hr = el('tr');
        hr.appendChild(el('th', 'px-3 py-2', 'Akun'));
        hr.appendChild(el('th', 'px-3 py-2 text-right', 'Sisa Sebelum'));
        hr.appendChild(el('th', 'px-3 py-2 text-right', 'Sisa Sesudah'));
        thead.appendChild(hr);

        const tb = el('tbody', 'divide-y divide-slate-100 font-mono tabular-nums dark:divide-slate-800');
        const r1 = el('tr');
        r1.appendChild(el('td', 'px-3 py-2 font-sans font-semibold', (sAcc.kode_mak || sAcc.kode_akun) + ' (Sumber)'));
        r1.appendChild(el('td', 'px-3 py-2 text-right', fmtRp(sAcc.sisa)));
        r1.appendChild(el('td', 'px-3 py-2 text-right ' + (sAcc.sisa - amt < 0 ? 'font-bold text-rose-600' : ''), fmtRp(sAcc.sisa - amt)));

        const r2 = el('tr');
        r2.appendChild(el('td', 'px-3 py-2 font-sans font-semibold', (dAcc.kode_mak || dAcc.kode_akun) + ' (Tujuan)'));
        r2.appendChild(el('td', 'px-3 py-2 text-right', fmtRp(dAcc.sisa)));
        r2.appendChild(el('td', 'px-3 py-2 text-right ' + (dAcc.sisa + amt < 0 ? 'font-bold text-rose-600' : 'text-emerald-600 font-bold'), fmtRp(dAcc.sisa + amt)));

        tb.appendChild(r1); tb.appendChild(r2);
        tbl.appendChild(thead); tbl.appendChild(tb);
        matrixWrap.replaceChildren(tbl);
      }

      srcSel.onchange = drawMatrix;
      dstSel.onchange = drawMatrix;
      amtInp.oninput = drawMatrix;
      document.getElementById('btnSimAutoFill').onclick = function () {
        const dAcc = computed.accounts.find(function (m) { return String(m.id_mak) === dstSel.value; });
        if (dAcc && dAcc.sisa < 0) {
          amtInp.value = String(Math.ceil(Math.abs(dAcc.sisa)));
          drawMatrix();
        } else if (typeof global.showToast === 'function') {
          global.showToast('Akun tujuan tidak sedang mengalami pagu minus.', 'info');
        }
      };
      document.getElementById('btnSimApply').onclick = function () {
        const sId = Number(srcSel.value);
        const dId = Number(dstSel.value);
        const amt = Number(amtInp.value) || 0;
        if (!sId || !dId || sId === dId || amt <= 0) {
          if (typeof global.showToast === 'function') global.showToast('Pilih dua akun berbeda dengan nominal lebih dari 0.', 'warning');
          return;
        }
        state.simOverrides[sId] = (state.simOverrides[sId] || 0) - amt;
        state.simOverrides[dId] = (state.simOverrides[dId] || 0) + amt;
        dlg.close();
        if (typeof global.showToast === 'function') global.showToast('Simulasi pergeseran ' + fmtShort(amt) + ' diterapkan.', 'success');
        renderAll();
      };

      drawMatrix();
      dlg.showModal();
    }

    function resetSimulation() {
      state.simOverrides = {};
      if (typeof global.showToast === 'function') global.showToast('Simulasi direset ke data DIPA asli.', 'info');
      renderAll();
    }

    function exportDipaCsv() {
      const computed = computeState();
      const headers = ['Kode Akun', 'Kode MAK', 'Uraian', 'Program', 'Kegiatan', 'Sumber Dana', 'Blokir', 'Pagu Awal', 'Pagu Efektif', 'Realisasi SPPD', 'Sisa Pagu', '% Serapan'];
      const lines = [headers.map(csvSafeCell).join(',')];
      computed.accounts.forEach(function (m) {
        lines.push([
          m.kode_akun, m.kode_mak, m.uraian, m.kode_program, m.kode_kegiatan,
          m.sumber_dana, m.blokir, m.paguAwal, m.paguEfektif, m.realisasi, m.sisa, m.pct.toFixed(2),
        ].map(csvSafeCell).join(','));
      });
      const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'Monitoring_DIPA_SARSIP_TA' + tahun + '.csv';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
      if (typeof global.showToast === 'function') global.showToast('File CSV DIPA berhasil diunduh.', 'success');
    }

    function openCommandPalette() {
      const dlg = document.getElementById('modalCommandPalette');
      const inp = document.getElementById('cmdPaletteInput');
      const list = document.getElementById('cmdPaletteList');
      if (!dlg || !inp || !list) return;

      const allItems = [
        { label: 'Tab: Ringkasan Keuangan', group: 'Navigasi', run: function () { setTab('overview'); } },
        { label: 'Tab: Monitoring DIPA / POK', group: 'Navigasi', run: function () { setTab('dipa'); } },
        { label: 'Tab: Simulator Pergeseran Pagu', group: 'Navigasi', run: function () { setTab('simulator'); } },
        { label: 'Buka Simulator Revisi Pagu', group: 'Aksi Cepat', run: function () { openSimulatorModal(); } },
        { label: 'Ekspor CSV DIPA TA ' + tahun, group: 'Aksi Cepat', run: exportDipaCsv },
      ];
      if (urls.sppdArsipList) {
        allItems.push({ label: 'Halaman: Arsip SPPD Selesai', group: 'Halaman', run: function () { global.location.href = urls.sppdArsipList; } });
      }
      if (urls.sppdForm) {
        allItems.push({ label: 'Form: Input Perjalanan Dinas Baru', group: 'Halaman', run: function () { global.location.href = urls.sppdForm; } });
      }
      baseMak.forEach(function (m) {
        allItems.push({
          label: m.kode_akun + ' — ' + m.uraian,
          group: 'Akun MAK',
          run: function () { setTab('dipa'); openAccountDrawer(m.id_mak); },
        });
      });
      recentTrips.forEach(function (t) {
        allItems.push({
          label: t.nomor_spt + ' — ' + (t.tempat_tujuan || t.maksud_perjalanan),
          group: 'SPPD',
          run: function () { if (urls.sppdDetailBase) global.location.href = urls.sppdDetailBase + encodeURIComponent(String(t.id_sppd)); },
        });
      });
      selesaiTrips.forEach(function (s) {
        allItems.push({
          label: (s.nomor_sp2d ? s.nomor_sp2d + ' · ' : '') + s.nomor_spt + ' (' + s.pipeline_label + ')',
          group: 'Arsip SP2D',
          run: function () { if (urls.sppdArsipBase) global.location.href = urls.sppdArsipBase + encodeURIComponent(String(s.id_sppd)); },
        });
      });

      function draw(q) {
        const needle = String(q || '').toLowerCase();
        state.cmdItems = allItems.filter(function (it) {
          return !needle || it.label.toLowerCase().includes(needle) || it.group.toLowerCase().includes(needle);
        }).slice(0, 12);
        state.cmdActiveIdx = 0;

        const frag = document.createDocumentFragment();
        if (state.cmdItems.length === 0) {
          frag.appendChild(el('div', 'p-6 text-center text-slate-400', 'Tidak ditemukan hasil yang cocok.'));
        } else {
          state.cmdItems.forEach(function (it, idx) {
            const btn = el('button', 'flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left transition ' +
              (idx === state.cmdActiveIdx ? 'bg-role-primary text-white' : 'hover:bg-slate-100 dark:hover:bg-slate-800'));
            btn.type = 'button';
            btn.appendChild(el('span', 'truncate font-medium', it.label));
            btn.appendChild(el('span', 'shrink-0 text-[10px] opacity-75', it.group));
            btn.addEventListener('click', function () { dlg.close(); it.run(); });
            frag.appendChild(btn);
          });
        }
        list.replaceChildren(frag);
      }

      inp.value = '';
      draw('');
      inp.oninput = function () { draw(inp.value); };
      inp.onkeydown = function (e) {
        if (!state.cmdItems.length) return;
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          state.cmdActiveIdx = (state.cmdActiveIdx + 1) % state.cmdItems.length;
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          state.cmdActiveIdx = (state.cmdActiveIdx - 1 + state.cmdItems.length) % state.cmdItems.length;
        } else if (e.key === 'Enter') {
          e.preventDefault();
          const chosen = state.cmdItems[state.cmdActiveIdx];
          dlg.close();
          if (chosen) chosen.run();
          return;
        } else {
          return;
        }
        Array.from(list.querySelectorAll('button')).forEach(function (b, idx) {
          b.className = 'flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left transition ' +
            (idx === state.cmdActiveIdx ? 'bg-role-primary text-white' : 'hover:bg-slate-100 dark:hover:bg-slate-800');
        });
      };

      dlg.showModal();
      inp.focus();
    }

    // Bind events
    const tahunSelect = document.getElementById('kd_tahun');
    if (tahunSelect && tahunSelect.form) {
      tahunSelect.addEventListener('change', function () { tahunSelect.form.submit(); });
    }
    const fltSumber = document.getElementById('fltSumber');
    if (fltSumber) fltSumber.addEventListener('change', function () { state.sumber = fltSumber.value; renderAll(); });
    const fltPeriode = document.getElementById('fltPeriode');
    if (fltPeriode) fltPeriode.addEventListener('change', function () { state.periode = Number(fltPeriode.value) || 12; renderAll(); });

    document.querySelectorAll('[data-dash-tab]').forEach(function (btn) {
      btn.addEventListener('click', function () { setTab(btn.getAttribute('data-dash-tab') || 'overview'); });
    });

    const dipaSearch = document.getElementById('dipaSearchInput');
    if (dipaSearch) dipaSearch.addEventListener('input', function () { state.search = dipaSearch.value; renderDipaTree(computeState()); });
    const chkBlokir = document.getElementById('chkShowBlokir');
    if (chkBlokir) chkBlokir.addEventListener('change', function () { state.showBlokir = chkBlokir.checked; renderDipaTree(computeState()); });

    const btnCompact = document.getElementById('btnDensityCompact');
    const btnComfort = document.getElementById('btnDensityComfort');
    if (btnCompact && btnComfort) {
      btnCompact.addEventListener('click', function () {
        state.density = 'compact';
        btnCompact.className = 'rounded-md bg-white px-2.5 py-1 font-semibold text-role-primary shadow-sm dark:bg-slate-900';
        btnComfort.className = 'rounded-md px-2.5 py-1 font-semibold text-slate-500';
        renderDipaTree(computeState());
      });
      btnComfort.addEventListener('click', function () {
        state.density = 'comfortable';
        btnComfort.className = 'rounded-md bg-white px-2.5 py-1 font-semibold text-role-primary shadow-sm dark:bg-slate-900';
        btnCompact.className = 'rounded-md px-2.5 py-1 font-semibold text-slate-500';
        renderDipaTree(computeState());
      });
    }

    const btnExp = document.getElementById('btnTreeExpandAll');
    if (btnExp) btnExp.addEventListener('click', function () {
      baseMak.forEach(function (m) {
        state.expandedNodes.add('prog-' + (m.kode_program || 'LAINNYA'));
        state.expandedNodes.add('keg-' + (m.kode_program || 'LAINNYA') + '-' + (m.kode_kegiatan || 'LAINNYA'));
      });
      renderDipaTree(computeState());
    });
    const btnCol = document.getElementById('btnTreeCollapseAll');
    if (btnCol) btnCol.addEventListener('click', function () { state.expandedNodes.clear(); renderDipaTree(computeState()); });

    const btnOpenSim = document.getElementById('btnOpenSimulator');
    if (btnOpenSim) btnOpenSim.addEventListener('click', function () { openSimulatorModal(); });
    const btnResetSimBanner = document.getElementById('btnResetSimBanner');
    if (btnResetSimBanner) btnResetSimBanner.addEventListener('click', resetSimulation);
    const btnResetSimTab = document.getElementById('btnResetSimTab');
    if (btnResetSimTab) btnResetSimTab.addEventListener('click', resetSimulation);
    const btnExport = document.getElementById('btnExportDipaCsv');
    if (btnExport) btnExport.addEventListener('click', exportDipaCsv);
    const btnCmd = document.getElementById('btnOpenCmdPalette');
    if (btnCmd) btnCmd.addEventListener('click', openCommandPalette);

    // Ctrl+K / Cmd+K shortcut
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        openCommandPalette();
      }
    });

    renderAll();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window);
