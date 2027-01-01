/**
 * E-SAR Adaptive Surat Dinas Multi-Profile Form Controller
 * - Live Split-Pane Preview synced directly with SuratDinasDocumentComposer
 * - Bulk Multi-Select Pegawai Modal (searchable, unit/status filter, select-all)
 * - Indonesian Date Picker Range (auto-formatted waktu_pelaksanaan)
 * - Pre-filled Official Profile Defaults (UU 29/2014 & Basarnas KPP Kendari)
 * Zero native dialogs, zero untrusted innerHTML.
 */
(function () {
  'use strict';

  const bootEl = document.getElementById('sdFormBootstrap');
  const form = document.getElementById('suratDinasForm');
  if (!bootEl || !form) return;

  let BOOT = {};
  try {
    BOOT = JSON.parse(bootEl.textContent || '{}');
  } catch (e) {
    return;
  }

  const tplMetaMap = BOOT.tplMetaMap || {};
  const profileDefaultsMap = BOOT.profileDefaults || {};
  const allPegawai = Array.isArray(BOOT.pegawai) ? BOOT.pegawai : [];
  const allPejabat = Array.isArray(BOOT.pejabat) ? BOOT.pejabat : [];
  const defaultPejabat = BOOT.defaultPejabat || {};
  const selectedPeg = Array.isArray(BOOT.initPegawai) ? BOOT.initPegawai.slice() : [];
  const initExtra = BOOT.initExtra || {};
  const fp = Object.assign({}, BOOT.initFormPayload || {});
  const PREVIEW_KEY = 'esar_sd_preview_open';

  const pegById = new Map();
  const pegByNip = new Map();
  allPegawai.forEach(function (p) {
    pegById.set(Number(p.id_pegawai), p);
    const digits = String(p.nip || '').replace(/\D+/g, '');
    if (digits) pegByNip.set(digits, p);
  });

  const tplSel = document.getElementById('sdTemplateSelect');
  const jenisSel = document.getElementById('sdJenisNaskah');
  const tplBadge = document.getElementById('sdTplBadge');
  const tplSpecBar = document.getElementById('sdTplSpecBar');
  const extraWrap = document.getElementById('sdExtraTokensWrap');
  const extraGrid = document.getElementById('sdExtraTokensGrid');
  const pegJsonInput = document.getElementById('sdPegawaiIdsJson');
  const fpJsonInput = document.getElementById('sdFormPayloadJson');
  const pegTbody = document.getElementById('sdPegawaiTbody');
  const pegPicker = document.getElementById('sdPegawaiPicker');
  const btnAddPeg = document.getElementById('btnSdAddPegawai');
  const btnClearPeg = document.getElementById('btnSdClearPegawai');
  const openCanvasInput = document.getElementById('sdOpenCanvas');
  const btnSaveOnly = document.getElementById('btnSdSaveOnly');
  const btnSaveCanvas = document.getElementById('btnSdSaveCanvas');
  const ttdSubSel = document.getElementById('sdTtdSubMode');
  const sprinSuggest = document.getElementById('sdSprinLampSuggest');
  const btnSwitchLamp = document.getElementById('btnSdSwitchToLamp');
  const penSel = document.getElementById('sdPenomoranSelect');
  const waktuMulaiEl = document.getElementById('sdWaktuMulai');
  const waktuSelesaiEl = document.getElementById('sdWaktuSelesai');
  const waktuTextEl = document.getElementById('sdWaktuPelaksanaan');

  // Preview DOM refs (zero-flicker in-DOM live preview)
  const pageOuter = document.getElementById('sdPageOuter');
  const previewStatus = document.getElementById('sdPreviewStatus');
  const previewMetaPill = document.getElementById('sdPreviewMetaPill');
  const btnTogglePreview = document.getElementById('btnSdTogglePreview');
  const livePreview = window.EsarSuratDinasLivePreview || null;

  let currentProfile = 'sprin';
  let previewVisible = true;
  let isApplyingDefaults = false;

  if (livePreview) {
    livePreview.init({ fontStacks: BOOT.fontStacks || {} });
  }

  // Track which fields the user manually edited so switching templates never overwrites user input
  const dirtyFields = new Set();
  const lastAppliedDefaults = {};

  function el(tag, attrs, children) {
    const n = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        if (k === 'className') n.className = String(attrs[k]);
        else if (k === 'text') n.textContent = String(attrs[k]);
        else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) n.setAttribute(k, attrs[k] === true ? '' : String(attrs[k]));
      });
    }
    if (children) {
      (Array.isArray(children) ? children : [children]).forEach(function (ch) {
        if (ch) n.appendChild(typeof ch === 'string' ? document.createTextNode(ch) : ch);
      });
    }
    return n;
  }

  function toast(msg, type, title) {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, type || 'info', title || '');
    }
  }

  function terbilang(n) {
    n = Math.floor(Math.abs(Number(n) || 0));
    const words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    if (n < 12) return words[n];
    if (n < 20) return terbilang(n - 10) + ' Belas';
    if (n < 100) return terbilang(Math.floor(n / 10)) + ' Puluh' + (n % 10 ? ' ' + terbilang(n % 10) : '');
    if (n < 200) return 'Seratus' + (n % 100 ? ' ' + terbilang(n - 100) : '');
    if (n < 1000) return terbilang(Math.floor(n / 100)) + ' Ratus' + (n % 100 ? ' ' + terbilang(n % 100) : '');
    if (n < 2000) return 'Seribu' + (n % 1000 ? ' ' + terbilang(n - 1000) : '');
    if (n < 1000000) return terbilang(Math.floor(n / 1000)) + ' Ribu' + (n % 1000 ? ' ' + terbilang(n % 1000) : '');
    if (n < 1000000000) return terbilang(Math.floor(n / 1000000)) + ' Juta' + (n % 1000000 ? ' ' + terbilang(n % 1000000) : '');
    return terbilang(Math.floor(n / 1000000000)) + ' Miliar' + (n % 1000000000 ? ' ' + terbilang(n % 1000000000) : '');
  }

  function fmtRp(n) {
    return 'Rp ' + Math.max(0, Math.round(Number(n) || 0)).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  // ---- Indonesian Date Picker Range Formatting ----
  const HARI_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const BULAN_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  function parseIsoDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
    if (!m) return null;
    const y = parseInt(m[1], 10);
    const mo = parseInt(m[2], 10);
    const d = parseInt(m[3], 10);
    const dt = new Date(y, mo - 1, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== mo - 1 || dt.getDate() !== d) return null;
    return { y: y, mo: mo, d: d, dayName: HARI_ID[dt.getDay()], monthName: BULAN_ID[mo - 1] };
  }

  function formatIndoDateRange(startIso, endIso, includeDayName) {
    const s = parseIsoDate(startIso);
    let e = parseIsoDate(endIso);
    if (!s && !e) return '';
    if (!s) return (includeDayName ? e.dayName + ', ' : '') + e.d + ' ' + e.monthName + ' ' + e.y;
    if (!e || startIso === endIso) {
      return (includeDayName ? s.dayName + ', ' : '') + s.d + ' ' + s.monthName + ' ' + s.y;
    }
    if (e.y < s.y || (e.y === s.y && (e.mo < s.mo || (e.mo === s.mo && e.d < s.d)))) {
      e = s;
    }
    if (s.y === e.y && s.mo === e.mo && s.d === e.d) {
      return (includeDayName ? s.dayName + ', ' : '') + s.d + ' ' + s.monthName + ' ' + s.y;
    }
    if (s.y === e.y && s.mo === e.mo) {
      return (includeDayName ? s.dayName + ' s.d. ' + e.dayName + ', ' : '') + s.d + ' s.d. ' + e.d + ' ' + s.monthName + ' ' + s.y;
    }
    if (s.y === e.y) {
      return (includeDayName ? s.dayName + ', ' : '') + s.d + ' ' + s.monthName + ' s.d. '
        + (includeDayName ? e.dayName + ', ' : '') + e.d + ' ' + e.monthName + ' ' + s.y;
    }
    return (includeDayName ? s.dayName + ', ' : '') + s.d + ' ' + s.monthName + ' ' + s.y + ' s.d. '
      + (includeDayName ? e.dayName + ', ' : '') + e.d + ' ' + e.monthName + ' ' + e.y;
  }

  function syncDateRangeText() {
    if (!waktuMulaiEl || !waktuSelesaiEl) return;
    const sVal = waktuMulaiEl.value || '';
    if (sVal) {
      waktuSelesaiEl.min = sVal;
      if (waktuSelesaiEl.value && waktuSelesaiEl.value < sVal) {
        waktuSelesaiEl.value = sVal;
      }
    } else {
      waktuSelesaiEl.removeAttribute('min');
    }
    fp.waktu_mulai = waktuMulaiEl.value || '';
    fp.waktu_selesai = waktuSelesaiEl.value || '';
    if (waktuTextEl && (fp.waktu_mulai || fp.waktu_selesai)) {
      waktuTextEl.value = formatIndoDateRange(fp.waktu_mulai, fp.waktu_selesai, currentProfile === 'peng');
    }
    syncFormPayload();
    schedulePreview(false);
  }
  waktuMulaiEl?.addEventListener('change', syncDateRangeText);
  waktuSelesaiEl?.addEventListener('change', syncDateRangeText);

  // ---- Official Pre-Filled Defaults Engine ----
  const simpleDefaultFields = [
    { key: 'dasar_hukum', id: 'sdDasarHukum' },
    { key: 'untuk_tugas', id: 'sdUntukTugas' },
    { key: 'kepada_yth', id: 'sdKepadaYth' },
    { key: 'alamat_tujuan', id: 'sdAlamatTujuan' },
    { key: 'lampiran', id: 'sdLampiran' },
    { key: 'lokasi_kegiatan', id: 'sdLokasiKegiatan' },
    { key: 'penutup', id: 'sdPenutup' },
    { key: 'tembusan', id: 'sdTembusan' },
  ];
  const fpScalarDefaultFields = [
    { key: 'sk_penetap', id: 'sdSkPenetap' },
    { key: 'sk_col4_header', id: 'sdSkCol4Header' },
    { key: 'plh_alasan', id: 'sdPlhAlasan' },
    { key: 'plh_jabatan', id: 'sdPlhJabatan' },
    { key: 'peng_subtitle', id: 'sdPengSubtitle' },
    { key: 'peng_waktu', id: 'sdPengWaktu' },
    { key: 'peng_pakaian', id: 'sdPengPakaian' },
    { key: 'nd_dari', id: 'sdNdDari' },
    { key: 'nd_pengaju_jabatan', id: 'sdNdPengajuJab' },
    { key: 'lampiran_title', id: 'sdLampTitle' },
    { key: 'sd_col5_header', id: 'sdCol5Header' },
  ];
  const fpArrayDefaultKeys = ['menimbang', 'mengingat', 'memperhatikan', 'untuk_list', 'diktum', 'biaya_items', 'pengantar_items'];

  function markFieldDirty(key) {
    if (!isApplyingDefaults) dirtyFields.add(key);
  }

  simpleDefaultFields.forEach(function (f) {
    document.getElementById(f.id)?.addEventListener('input', function () { markFieldDirty(f.key); });
  });
  fpScalarDefaultFields.forEach(function (f) {
    document.getElementById(f.id)?.addEventListener('input', function () { markFieldDirty(f.key); });
  });

  function applyProfileDefaults(profile, force) {
    const defs = profileDefaultsMap[profile];
    if (!defs || typeof defs !== 'object') return;
    isApplyingDefaults = true;
    try {
      simpleDefaultFields.forEach(function (f) {
        const node = document.getElementById(f.id);
        if (!node) return;
        const nextVal = Object.prototype.hasOwnProperty.call(defs, f.key) ? String(defs[f.key] || '') : '';
        if (!nextVal && !force) return;
        const curVal = String(node.value || '');
        const wasDefault = lastAppliedDefaults[f.key] !== undefined && curVal === String(lastAppliedDefaults[f.key]);
        if (force || (!dirtyFields.has(f.key) && (curVal.trim() === '' || wasDefault))) {
          if (nextVal !== '') {
            node.value = nextVal;
            lastAppliedDefaults[f.key] = nextVal;
            if (force) dirtyFields.delete(f.key);
          }
        }
      });

      fpScalarDefaultFields.forEach(function (f) {
        const node = document.getElementById(f.id);
        if (!Object.prototype.hasOwnProperty.call(defs, f.key)) return;
        const nextVal = String(defs[f.key] || '');
        const curVal = fp[f.key] !== undefined && fp[f.key] !== null ? String(fp[f.key]) : (node ? String(node.value || '') : '');
        const wasDefault = lastAppliedDefaults[f.key] !== undefined && curVal === String(lastAppliedDefaults[f.key]);
        if (force || (!dirtyFields.has(f.key) && (curVal.trim() === '' || wasDefault))) {
          fp[f.key] = nextVal;
          if (node) node.value = nextVal;
          lastAppliedDefaults[f.key] = nextVal;
          if (force) dirtyFields.delete(f.key);
        }
      });

      fpArrayDefaultKeys.forEach(function (k) {
        if (!Object.prototype.hasOwnProperty.call(defs, k) || !Array.isArray(defs[k])) return;
        const curEmpty = !Array.isArray(fp[k]) || fp[k].length === 0 || (fp[k].length === 1 && typeof fp[k][0] === 'object' && fp[k][0] !== null && !String(fp[k][0].uraian || fp[k][0].naskah || fp[k][0].isi || '').trim());
        const curJson = JSON.stringify(fp[k] || []);
        const wasDefault = lastAppliedDefaults[k] !== undefined && curJson === lastAppliedDefaults[k];
        if (force || (!dirtyFields.has(k) && (curEmpty || wasDefault))) {
          fp[k] = JSON.parse(JSON.stringify(defs[k]));
          lastAppliedDefaults[k] = JSON.stringify(fp[k]);
          if (force) dirtyFields.delete(k);
        }
      });

      ['menimbang', 'mengingat', 'memperhatikan', 'untuk_list'].forEach(renderLineList);
      renderDiktum();
      renderBiaya();
      renderPengantar();
      syncFormPayload();
    } finally {
      isApplyingDefaults = false;
    }
  }

  document.getElementById('btnSdResetDefaults')?.addEventListener('click', function () {
    applyProfileDefaults(currentProfile, true);
    toast('Acuan baku resmi telah diisi ulang pada formulir.', 'info', 'Acuan Baku');
    schedulePreview(true);
  });

  // ---- Save Mode Buttons ----
  if (btnSaveOnly) btnSaveOnly.addEventListener('click', function () { openCanvasInput.value = '0'; });
  if (btnSaveCanvas) btnSaveCanvas.addEventListener('click', function () { openCanvasInput.value = '1'; });

  // ---- Nomor Mode Toggle ----
  function syncNomorMode() {
    const checked = document.querySelector('input[name="mode_nomor"]:checked');
    const m = checked ? checked.value : 'pick';
    document.getElementById('sdNomorPickBox')?.classList.toggle('hidden', m !== 'pick');
    document.getElementById('sdNomorAutoBox')?.classList.toggle('hidden', m !== 'auto');
    document.getElementById('sdNomorManualBox')?.classList.toggle('hidden', m !== 'manual');
  }
  document.querySelectorAll('input[name="mode_nomor"]').forEach(function (r) {
    r.addEventListener('change', function () { syncNomorMode(); schedulePreview(false); });
  });
  syncNomorMode();

  if (penSel) {
    penSel.addEventListener('change', function () {
      const opt = penSel.options[penSel.selectedIndex];
      if (!opt || !opt.value) return;
      const setIfEmpty = function (id, val) {
        const node = document.getElementById(id);
        if (node && !String(node.value || '').trim() && val) node.value = val;
      };
      setIfEmpty('sdPerihal', opt.dataset.perihal);
      setIfEmpty('sdKepadaYth', opt.dataset.tujuan);
      const tglEl = document.getElementById('sdTglSurat');
      if (tglEl && opt.dataset.tgl) tglEl.value = opt.dataset.tgl;
      const sifatEl = document.getElementById('sdSifat');
      if (sifatEl && opt.dataset.sifat) sifatEl.value = opt.dataset.sifat;
      const klasEl = document.getElementById('sdKodeKlas');
      if (klasEl && opt.dataset.klas) klasEl.value = opt.dataset.klas;
      schedulePreview(false);
    });
  }

  // ---- Dynamic Line List Helpers (menimbang, mengingat, memperhatikan, untuk_list) ----
  const listContainers = {
    menimbang: { id: 'sdMenimbangList', prefix: 'alpha', placeholder: 'bahwa dalam rangka ...;' },
    mengingat: { id: 'sdMengingatList', prefix: 'num', placeholder: 'Undang-Undang Nomor ...;' },
    memperhatikan: { id: 'sdMemperhatikanList', prefix: 'num', placeholder: 'Daftar Isian Pelaksanaan Anggaran (DIPA) ...' },
    untuk_list: { id: 'sdUntukList', prefix: 'num', placeholder: 'Melaksanakan tugas ...;' },
  };

  function getList(key) {
    if (!Array.isArray(fp[key])) fp[key] = [];
    return fp[key];
  }

  function renderLineList(key) {
    const cfg = listContainers[key];
    const box = cfg ? document.getElementById(cfg.id) : null;
    if (!box) return;
    const arr = getList(key);
    box.replaceChildren();
    arr.forEach(function (val, idx) {
      const lbl = cfg.prefix === 'alpha' ? String.fromCharCode(97 + (idx % 26)) + '.' : (idx + 1) + '.';
      const ta = el('textarea', {
        rows: 2,
        placeholder: cfg.placeholder,
        className: 'flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800',
      });
      ta.value = val || '';
      ta.addEventListener('input', function () {
        arr[idx] = ta.value;
        markFieldDirty(key);
        syncFormPayload();
        schedulePreview(false);
      });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-2 py-1 text-[10px]', text: '×' });
      del.addEventListener('click', function () {
        arr.splice(idx, 1);
        markFieldDirty(key);
        renderLineList(key);
        syncFormPayload();
        schedulePreview(false);
      });
      box.appendChild(el('div', { className: 'flex items-start gap-2' }, [
        el('span', { className: 'mt-1.5 w-5 shrink-0 font-mono font-bold text-slate-500', text: lbl }),
        ta,
        del,
      ]));
    });
  }

  document.querySelectorAll('[data-sd-add-line]').forEach(function (b) {
    b.addEventListener('click', function () {
      const key = b.getAttribute('data-sd-add-line');
      getList(key).push('');
      markFieldDirty(key);
      renderLineList(key);
      syncFormPayload();
    });
  });

  // ---- SK Diktum ----
  function renderDiktum() {
    const box = document.getElementById('sdDiktumList');
    if (!box) return;
    if (!Array.isArray(fp.diktum)) fp.diktum = [];
    box.replaceChildren();
    const defaults = ['Menetapkan', 'KESATU', 'KEDUA', 'KETIGA', 'KEEMPAT'];
    fp.diktum.forEach(function (row, idx) {
      const lblIn = el('input', { type: 'text', placeholder: defaults[idx] || 'DIKTUM', className: 'w-32 shrink-0 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800' });
      lblIn.value = row.label || '';
      lblIn.addEventListener('input', function () { row.label = lblIn.value; markFieldDirty('diktum'); syncFormPayload(); schedulePreview(false); });
      const valTa = el('textarea', { rows: 2, placeholder: 'Isi ketetapan diktum...', className: 'flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800' });
      valTa.value = row.isi || '';
      valTa.addEventListener('input', function () { row.isi = valTa.value; markFieldDirty('diktum'); syncFormPayload(); schedulePreview(false); });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-2 py-1 text-[10px]', text: '×' });
      del.addEventListener('click', function () { fp.diktum.splice(idx, 1); markFieldDirty('diktum'); renderDiktum(); syncFormPayload(); schedulePreview(false); });
      box.appendChild(el('div', { className: 'flex items-start gap-2' }, [lblIn, valTa, del]));
    });
  }
  document.getElementById('btnSdAddDiktum')?.addEventListener('click', function () {
    if (!Array.isArray(fp.diktum)) fp.diktum = [];
    const nextLbl = ['Menetapkan', 'KESATU', 'KEDUA', 'KETIGA', 'KEEMPAT', 'KELIMA'][fp.diktum.length] || 'DIKTUM';
    fp.diktum.push({ label: nextLbl, isi: '' });
    markFieldDirty('diktum');
    renderDiktum();
    syncFormPayload();
  });

  // ---- SK Lampiran II Roles ----
  function renderLamp2() {
    const box = document.getElementById('sdSkLamp2List');
    if (!box) return;
    if (!Array.isArray(fp.sk_lamp2_groups)) fp.sk_lamp2_groups = [];
    box.replaceChildren();
    fp.sk_lamp2_groups.forEach(function (grp, gi) {
      const roleIn = el('input', { type: 'text', placeholder: 'Nama Peran (mis. Penanggung Jawab / Ketua)', className: 'flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800' });
      roleIn.value = grp.role || '';
      roleIn.addEventListener('input', function () { grp.role = roleIn.value; syncFormPayload(); schedulePreview(false); });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-2 py-1 text-[10px]', text: 'Hapus Peran' });
      del.addEventListener('click', function () { fp.sk_lamp2_groups.splice(gi, 1); renderLamp2(); syncFormPayload(); schedulePreview(false); });
      const ta = el('textarea', { rows: 3, placeholder: '1 baris = 1 uraian tugas...', className: 'w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800' });
      ta.value = Array.isArray(grp.tasks) ? grp.tasks.join('\n') : '';
      ta.addEventListener('input', function () {
        grp.tasks = ta.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
        syncFormPayload();
        schedulePreview(false);
      });
      box.appendChild(el('div', { className: 'space-y-1.5 rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-700 dark:bg-slate-800/50' }, [
        el('div', { className: 'flex items-center gap-2' }, [roleIn, del]),
        ta,
      ]));
    });
  }
  document.getElementById('btnSdAddLamp2Role')?.addEventListener('click', function () {
    if (!Array.isArray(fp.sk_lamp2_groups)) fp.sk_lamp2_groups = [];
    fp.sk_lamp2_groups.push({ role: '', tasks: [] });
    renderLamp2();
    syncFormPayload();
  });

  // ---- ND Biaya Table ----
  function renderBiaya() {
    const tbody = document.getElementById('sdBiayaTbody');
    const grandEl = document.getElementById('sdBiayaGrand');
    const terbEl = document.getElementById('sdBiayaTerbilang');
    if (!tbody) return;
    if (!Array.isArray(fp.biaya_items)) fp.biaya_items = [];
    if (fp.biaya_items.length === 0) fp.biaya_items.push({ uraian: '', qty: 1, harga_satuan: 0 });
    tbody.replaceChildren();
    const calcGrand = function () {
      let grand = 0;
      fp.biaya_items.forEach(function (it, i) {
        const sub = Math.max(1, parseInt(it.qty || 1, 10)) * Math.max(0, parseInt(String(it.harga_satuan || 0).replace(/\D+/g, ''), 10) || 0);
        grand += sub;
        const sc = document.getElementById('sdBiayaSub_' + i);
        if (sc) sc.textContent = fmtRp(sub);
      });
      if (grandEl) grandEl.textContent = fmtRp(grand);
      if (terbEl) terbEl.textContent = '(' + (grand > 0 ? terbilang(grand) : 'Nol') + ' Rupiah)';
    };
    fp.biaya_items.forEach(function (it, idx) {
      const uIn = el('input', { type: 'text', placeholder: 'Uraian barang/layanan', className: 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800' });
      uIn.value = it.uraian || '';
      uIn.addEventListener('input', function () { it.uraian = uIn.value; markFieldDirty('biaya_items'); syncFormPayload(); schedulePreview(false); });
      const qIn = el('input', { type: 'number', min: 1, className: 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-center font-mono text-xs dark:border-slate-700 dark:bg-slate-800' });
      qIn.value = String(it.qty || 1);
      qIn.addEventListener('input', function () { it.qty = Math.max(1, parseInt(qIn.value, 10) || 1); markFieldDirty('biaya_items'); calcGrand(); syncFormPayload(); schedulePreview(false); });
      const hIn = el('input', { type: 'text', placeholder: '0', className: 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-right font-mono text-xs dark:border-slate-700 dark:bg-slate-800' });
      hIn.value = it.harga_satuan ? String(it.harga_satuan).replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
      hIn.addEventListener('input', function () {
        const raw = parseInt(hIn.value.replace(/\D+/g, ''), 10) || 0;
        it.harga_satuan = raw;
        markFieldDirty('biaya_items');
        calcGrand();
        syncFormPayload();
        schedulePreview(false);
      });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-1.5 py-0.5 text-[10px]', text: '×' });
      del.addEventListener('click', function () { fp.biaya_items.splice(idx, 1); markFieldDirty('biaya_items'); renderBiaya(); syncFormPayload(); schedulePreview(false); });
      tbody.appendChild(el('tr', { className: idx % 2 === 1 ? 'bg-slate-50/60 dark:bg-slate-800/30' : '' }, [
        el('td', { className: 'px-2 py-1.5 text-center font-mono text-slate-500', text: String(idx + 1) }),
        el('td', { className: 'px-2 py-1.5' }, uIn),
        el('td', { className: 'px-2 py-1.5' }, qIn),
        el('td', { className: 'px-2 py-1.5' }, hIn),
        el('td', { id: 'sdBiayaSub_' + idx, className: 'px-2 py-1.5 text-right font-mono', text: 'Rp 0' }),
        el('td', { className: 'px-2 py-1.5 text-center' }, del),
      ]));
    });
    calcGrand();
  }
  document.getElementById('btnSdAddBiaya')?.addEventListener('click', function () {
    if (!Array.isArray(fp.biaya_items)) fp.biaya_items = [];
    fp.biaya_items.push({ uraian: '', qty: 1, harga_satuan: 0 });
    markFieldDirty('biaya_items');
    renderBiaya();
    syncFormPayload();
  });

  // ---- SPENG Rows ----
  function renderPengantar() {
    const box = document.getElementById('sdPengantarList');
    if (!box) return;
    if (!Array.isArray(fp.pengantar_items)) fp.pengantar_items = [];
    if (fp.pengantar_items.length === 0) fp.pengantar_items.push({ naskah: '', banyaknya: '1 (Satu) Berkas', keterangan: 'Dikirim dengan hormat.' });
    box.replaceChildren();
    fp.pengantar_items.forEach(function (it, idx) {
      const nIn = el('input', { type: 'text', placeholder: 'Naskah dinas yang dikirimkan...', className: 'flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800' });
      nIn.value = it.naskah || '';
      nIn.addEventListener('input', function () { it.naskah = nIn.value; markFieldDirty('pengantar_items'); syncFormPayload(); schedulePreview(false); });
      const bIn = el('input', { type: 'text', placeholder: 'Banyaknya', className: 'w-36 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800' });
      bIn.value = it.banyaknya || '';
      bIn.addEventListener('input', function () { it.banyaknya = bIn.value; markFieldDirty('pengantar_items'); syncFormPayload(); schedulePreview(false); });
      const kIn = el('input', { type: 'text', placeholder: 'Keterangan', className: 'w-44 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800' });
      kIn.value = it.keterangan || '';
      kIn.addEventListener('input', function () { it.keterangan = kIn.value; markFieldDirty('pengantar_items'); syncFormPayload(); schedulePreview(false); });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-2 py-1 text-[10px]', text: '×' });
      del.addEventListener('click', function () { fp.pengantar_items.splice(idx, 1); markFieldDirty('pengantar_items'); renderPengantar(); syncFormPayload(); schedulePreview(false); });
      box.appendChild(el('div', { className: 'flex flex-wrap items-center gap-2' }, [
        el('span', { className: 'w-5 font-mono font-bold text-slate-500', text: (idx + 1) + '.' }),
        nIn, bIn, kIn, del,
      ]));
    });
  }
  document.getElementById('btnSdAddPengantar')?.addEventListener('click', function () {
    if (!Array.isArray(fp.pengantar_items)) fp.pengantar_items = [];
    fp.pengantar_items.push({ naskah: '', banyaknya: '1 (Satu) Berkas', keterangan: 'Dikirim dengan hormat.' });
    markFieldDirty('pengantar_items');
    renderPengantar();
    syncFormPayload();
  });

  // ---- BAA Parties ----
  function renderBaaParties() {
    const box = document.getElementById('sdBaaPartyList');
    if (!box) return;
    if (!Array.isArray(fp.baa_parties)) fp.baa_parties = [];
    if (fp.baa_parties.length === 0 && allPejabat[0]) {
      const pj = allPejabat[0];
      fp.baa_parties.push({ nama: pj.nama_lengkap, nip: pj.nip, pangkat: pj.pangkat_golongan, jabatan: pj.jabatan, selaku: 'Kepala Unit Pengolah / Unit Kerja', ttd_col: 'kiri' });
    }
    box.replaceChildren();
    fp.baa_parties.forEach(function (pt, idx) {
      const mkIn = function (ph, k) {
        const inp = el('input', { type: 'text', placeholder: ph, className: 'rounded border border-slate-300 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800' });
        inp.value = pt[k] || '';
        inp.addEventListener('input', function () { pt[k] = inp.value; syncFormPayload(); schedulePreview(false); });
        return inp;
      };
      const colSel = el('select', { className: 'rounded border border-slate-300 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800' }, [
        el('option', { value: 'kiri', text: 'TTD Kolom Kiri' }),
        el('option', { value: 'kanan', text: 'TTD Kolom Kanan' }),
      ]);
      colSel.value = pt.ttd_col || 'kiri';
      colSel.addEventListener('change', function () { pt.ttd_col = colSel.value; syncFormPayload(); schedulePreview(false); });
      const quickPeg = el('select', { className: 'rounded border border-slate-300 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800' }, [
        el('option', { value: '', text: 'Ambil dari Master Pegawai...' }),
      ].concat(allPegawai.map(function (pg) { return el('option', { value: String(pg.id_pegawai), text: pg.nama_lengkap }); })));
      quickPeg.addEventListener('change', function () {
        const found = pegById.get(Number(quickPeg.value));
        if (found) {
          pt.nama = found.nama_lengkap || '';
          pt.nip = found.nip || '';
          pt.pangkat = found.pangkat_golongan || '';
          pt.jabatan = found.jabatan || '';
          renderBaaParties();
          syncFormPayload();
          schedulePreview(false);
        }
      });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-2 py-1 text-[10px]', text: 'Hapus' });
      del.addEventListener('click', function () { fp.baa_parties.splice(idx, 1); renderBaaParties(); syncFormPayload(); schedulePreview(false); });

      box.appendChild(el('div', { className: 'space-y-2 rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-700 dark:bg-slate-800/40' }, [
        el('div', { className: 'flex flex-wrap items-center justify-between gap-2' }, [
          el('span', { className: 'font-bold text-slate-700 dark:text-slate-200', text: 'Pihak / Saksi #' + (idx + 1) }),
          el('div', { className: 'flex items-center gap-2' }, [quickPeg, colSel, del]),
        ]),
        el('div', { className: 'grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3' }, [
          mkIn('Nama lengkap', 'nama'),
          mkIn('NIP', 'nip'),
          mkIn('Pangkat / Gol.', 'pangkat'),
          mkIn('Jabatan', 'jabatan'),
          mkIn('Selaku (mis. Saksi I)', 'selaku'),
        ]),
      ]));
    });
  }
  document.getElementById('btnSdAddBaaParty')?.addEventListener('click', function () {
    if (!Array.isArray(fp.baa_parties)) fp.baa_parties = [];
    fp.baa_parties.push({ nama: '', nip: '', pangkat: '', jabatan: '', selaku: 'Saksi', ttd_col: 'kanan' });
    renderBaaParties();
    syncFormPayload();
    schedulePreview(false);
  });

  // ---- BAA Existing Photos ----
  function renderExistingFotos() {
    const box = document.getElementById('sdBaaExistingFotos');
    if (!box) return;
    box.replaceChildren();
    if (!Array.isArray(fp.baa_fotos) || fp.baa_fotos.length === 0) return;
    fp.baa_fotos.forEach(function (f, idx) {
      const capIn = el('input', { type: 'text', placeholder: 'Keterangan foto...', className: 'w-full rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] dark:border-slate-700 dark:bg-slate-800' });
      capIn.value = f.caption || '';
      capIn.addEventListener('input', function () { f.caption = capIn.value; syncFormPayload(); schedulePreview(false); });
      const del = el('button', { type: 'button', className: 'tbl-btn-rose px-1.5 py-0.5 text-[10px]', text: 'Hapus' });
      del.addEventListener('click', function () { fp.baa_fotos.splice(idx, 1); renderExistingFotos(); syncFormPayload(); schedulePreview(false); });
      box.appendChild(el('div', { className: 'space-y-1 rounded border border-slate-200 p-1.5 text-[10px] dark:border-slate-700' }, [
        el('div', { className: 'truncate font-mono text-slate-600 dark:text-slate-300', text: f.filename || 'foto' }),
        capIn, del,
      ]));
    });
  }

  // ---- Bind Simple fp Inputs ----
  function bindFpInput(id, key, isCheckbox) {
    const node = document.getElementById(id);
    if (!node) return;
    if (isCheckbox) {
      if (Object.prototype.hasOwnProperty.call(fp, key)) node.checked = Boolean(fp[key]);
      node.addEventListener('change', function () {
        fp[key] = Boolean(node.checked);
        if (id === 'sdSkEnableLamp2') {
          document.getElementById('sdSkLamp2Wrap')?.classList.toggle('hidden', !node.checked);
        }
        syncFormPayload();
        schedulePreview(false);
      });
    } else {
      if (fp[key] !== undefined && fp[key] !== null && String(fp[key]) !== '') node.value = String(fp[key]);
      node.addEventListener('input', function () {
        fp[key] = node.value;
        syncFormPayload();
        schedulePreview(false);
      });
    }
  }
  bindFpInput('sdSkPenetap', 'sk_penetap');
  bindFpInput('sdSkEnableLamp1', 'sk_enable_lamp1', true);
  bindFpInput('sdSkEnableLamp2', 'sk_enable_lamp2', true);
  bindFpInput('sdSkCol4Header', 'sk_col4_header');
  bindFpInput('sdPlhAlasan', 'plh_alasan');
  bindFpInput('sdPlhJabatan', 'plh_jabatan');
  bindFpInput('sdPengSubtitle', 'peng_subtitle');
  bindFpInput('sdPengWaktu', 'peng_waktu');
  bindFpInput('sdPengPakaian', 'peng_pakaian');
  bindFpInput('sdNdDari', 'nd_dari');
  bindFpInput('sdNdPengajuJab', 'nd_pengaju_jabatan');
  bindFpInput('sdLampTitle', 'lampiran_title');
  bindFpInput('sdCol5Header', 'sd_col5_header');
  bindFpInput('sdIncludePegInline', 'include_pegawai_inline', true);
  bindFpInput('sdBaaOpening', 'baa_opening');
  if (fp.sk_enable_lamp2) document.getElementById('sdSkLamp2Wrap')?.classList.remove('hidden');

  function syncFormPayload() {
    if (fpJsonInput) fpJsonInput.value = JSON.stringify(fp);
  }

  // ---- Extra Custom Tokens ----
  function renderExtraTokens(tokens) {
    if (!extraWrap || !extraGrid) return;
    extraGrid.replaceChildren();
    if (!Array.isArray(tokens) || tokens.length === 0) {
      extraWrap.classList.add('hidden');
      return;
    }
    tokens.forEach(function (tok) {
      const inp = el('input', {
        type: 'text',
        name: 'extra_tokens[' + tok + ']',
        className: 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800',
      });
      inp.value = Object.prototype.hasOwnProperty.call(initExtra, tok) ? String(initExtra[tok] || '') : '';
      inp.addEventListener('input', function () { schedulePreview(false); });
      extraGrid.appendChild(el('label', { className: 'block space-y-1' }, [
        el('span', { className: 'font-semibold text-slate-700 dark:text-slate-300', text: tok.replace(/_/g, ' ') + ' ({{' + tok + '}})' }),
        inp,
      ]));
    });
    extraWrap.classList.remove('hidden');
  }

  function reloadUnusedNumbers(idJenis) {
    if (!penSel || typeof window.apiFetch !== 'function') return;
    const prevVal = penSel.value;
    const sep = BOOT.unusedApiUrl.indexOf('?') !== -1 ? '&' : '?';
    const qs = sep + 'id_jenis_naskah=' + encodeURIComponent(String(idJenis || 0)) + '&include_id=' + encodeURIComponent(String(BOOT.includePenId || 0));
    window.apiFetch(BOOT.unusedApiUrl + qs, { method: 'GET' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok || !Array.isArray(res.items)) return;
        penSel.replaceChildren();
        penSel.appendChild(el('option', { value: '', text: res.items.length > 0 ? '-- Pilih Nomor Surat --' : '-- Belum ada nomor tersedia (gunakan Generate Otomatis / Manual) --' }));
        res.items.forEach(function (item) {
          const o = el('option', { value: String(item.id_penomoran), text: String(item.nomor_surat || '') + ' — ' + String(item.perihal || '').slice(0, 60) });
          o.dataset.perihal = item.perihal || '';
          o.dataset.klas = item.kode_klasifikasi || '';
          o.dataset.sifat = item.sifat_surat || 'Biasa';
          o.dataset.tgl = item.tanggal || '';
          o.dataset.tujuan = item.tujuan_surat || '';
          if (String(item.id_penomoran) === prevVal || (BOOT.includePenId > 0 && Number(item.id_penomoran) === Number(BOOT.includePenId))) o.selected = true;
          penSel.appendChild(o);
        });
      }).catch(function () {});
  }

  // ---- Pegawai List Management ----
  function syncPegJson() {
    if (pegJsonInput) pegJsonInput.value = JSON.stringify(selectedPeg);
    if (btnClearPeg) btnClearPeg.classList.toggle('hidden', selectedPeg.length === 0);
    if (sprinSuggest) {
      const showSug = currentProfile === 'sprin' && selectedPeg.length > 3;
      sprinSuggest.classList.toggle('hidden', !showSug);
      sprinSuggest.classList.toggle('flex', showSug);
    }
  }

  function renderPegawaiTable() {
    if (!pegTbody) return;
    pegTbody.replaceChildren();
    const showGrup = currentProfile === 'sprin_lamp';
    const showHonor = currentProfile === 'sk';
    document.getElementById('sdPegGrupColHdr')?.classList.toggle('hidden', !showGrup);
    document.getElementById('sdPegHonorColHdr')?.classList.toggle('hidden', !showHonor);

    if (selectedPeg.length === 0) {
      const td = el('td', { colspan: 7, className: 'px-3 py-4 text-center text-xs text-slate-500 dark:text-slate-400', text: 'Belum ada pegawai ditambahkan.' });
      pegTbody.appendChild(el('tr', null, td));
      syncPegJson();
      return;
    }

    selectedPeg.forEach(function (item, idx) {
      const pg = pegById.get(Number(item.id_pegawai));
      if (!pg) return;
      const tr = el('tr', { className: idx % 2 === 1 ? 'bg-slate-50/60 dark:bg-slate-800/30' : '' });
      tr.appendChild(el('td', { className: 'px-2 py-2 text-center font-mono text-slate-500', text: String(idx + 1) }));
      tr.appendChild(el('td', { className: 'px-2 py-2' }, [
        el('div', { className: 'font-semibold text-slate-900 dark:text-white', text: pg.nama_lengkap }),
        el('div', { className: 'font-mono text-[10px] text-slate-500 dark:text-slate-400', text: pg.nip || '-' }),
      ]));
      tr.appendChild(el('td', { className: 'px-2 py-2 text-[11px] text-slate-700 dark:text-slate-200', text: [pg.pangkat_golongan, pg.jabatan].filter(Boolean).join(' / ') || '-' }));

      const grupTd = el('td', { className: 'px-2 py-2' + (showGrup ? '' : ' hidden') });
      const grupIn = el('input', { type: 'text', placeholder: 'Mis. Personil', className: 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800' });
      grupIn.value = item.grup || '';
      grupIn.addEventListener('input', function () { item.grup = grupIn.value; syncPegJson(); schedulePreview(false); });
      grupTd.appendChild(grupIn);
      tr.appendChild(grupTd);

      const ketTd = el('td', { className: 'px-2 py-2' });
      const ketIn = el('input', { type: 'text', placeholder: 'Ket. / Peran', className: 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800' });
      ketIn.value = item.keterangan || '';
      ketIn.addEventListener('input', function () { item.keterangan = ketIn.value; syncPegJson(); schedulePreview(false); });
      ketTd.appendChild(ketIn);
      tr.appendChild(ketTd);

      const honTd = el('td', { className: 'px-2 py-2' + (showHonor ? '' : ' hidden') });
      const honIn = el('input', { type: 'text', placeholder: '150000', className: 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-right font-mono text-[11px] dark:border-slate-700 dark:bg-slate-800' });
      honIn.value = item.honorarium || '';
      honIn.addEventListener('input', function () { item.honorarium = honIn.value; syncPegJson(); schedulePreview(false); });
      honTd.appendChild(honIn);
      tr.appendChild(honTd);

      const actTd = el('td', { className: 'px-2 py-2 text-right whitespace-nowrap space-x-1' });
      const mkB = function (txt, fn, cls) {
        const b = el('button', { type: 'button', className: cls || 'tbl-btn-neutral px-1.5 py-0.5 text-[10px]', text: txt });
        b.addEventListener('click', fn);
        return b;
      };
      actTd.appendChild(mkB('↑', function () { if (idx > 0) { const t = selectedPeg[idx - 1]; selectedPeg[idx - 1] = selectedPeg[idx]; selectedPeg[idx] = t; renderPegawaiTable(); schedulePreview(false); } }));
      actTd.appendChild(mkB('↓', function () { if (idx < selectedPeg.length - 1) { const t = selectedPeg[idx + 1]; selectedPeg[idx + 1] = selectedPeg[idx]; selectedPeg[idx] = t; renderPegawaiTable(); schedulePreview(false); } }));
      actTd.appendChild(mkB('×', function () { selectedPeg.splice(idx, 1); renderPegawaiTable(); schedulePreview(false); }, 'tbl-btn-rose px-1.5 py-0.5 text-[10px]'));
      tr.appendChild(actTd);
      pegTbody.appendChild(tr);
    });
    syncPegJson();
  }

  function addPegawaiId(pid) {
    const idNum = Number(pid);
    if (!idNum || !pegById.has(idNum)) return false;
    if (selectedPeg.some(function (x) { return Number(x.id_pegawai) === idNum; })) return false;
    selectedPeg.push({ id_pegawai: idNum, keterangan: '', grup: '', honorarium: '' });
    return true;
  }

  btnAddPeg?.addEventListener('click', function () {
    if (pegPicker && addPegawaiId(pegPicker.value)) {
      renderPegawaiTable();
      pegPicker.value = '';
      schedulePreview(false);
    }
  });

  btnClearPeg?.addEventListener('click', async function () {
    if (selectedPeg.length === 0) return;
    const ok = typeof window.confirmAction === 'function'
      ? await window.confirmAction({
          title: 'Kosongkan Daftar Pegawai',
          message: 'Hapus seluruh ' + selectedPeg.length + ' pegawai dari daftar surat ini?',
          confirmText: 'Ya, Kosongkan',
          danger: true,
        })
      : false;
    if (!ok) return;
    selectedPeg.length = 0;
    renderPegawaiTable();
    schedulePreview(false);
  });

  btnSwitchLamp?.addEventListener('click', function () {
    if (!tplSel) return;
    const match = Object.values(tplMetaMap).find(function (m) { return m && m.kode_dokumen === 'SPRIN_LAMP'; });
    if (match) {
      tplSel.value = String(match.id_template);
      syncTemplateMeta(true, true);
      toast('Template dialihkan ke SPRIN Dengan Lampiran.', 'info', 'Template Diperbarui');
    }
  });

  // ---- Bulk Multi-Select Pegawai Modal ----
  const bulkDlg = document.getElementById('sdBulkSelectDialog');
  const bulkSearch = document.getElementById('sdBulkSearch');
  const bulkUnitSel = document.getElementById('sdBulkUnitFilter');
  const bulkStatusSel = document.getElementById('sdBulkStatusFilter');
  const bulkSelectAll = document.getElementById('sdBulkSelectAll');
  const bulkCountBadge = document.getElementById('sdBulkCountBadge');
  const bulkList = document.getElementById('sdBulkList');
  const bulkShowingInfo = document.getElementById('sdBulkShowingInfo');
  const btnApplyBulk = document.getElementById('btnSdApplyBulkSelect');
  const bulkCheckedIds = new Set();

  if (bulkUnitSel) {
    const units = Array.from(new Set(allPegawai.map(function (p) { return String(p.unit_kerja || '').trim(); }).filter(Boolean))).sort();
    units.forEach(function (u) {
      bulkUnitSel.appendChild(el('option', { value: u, text: u }));
    });
  }

  function getFilteredBulkPegawai() {
    const q = String(bulkSearch?.value || '').trim().toLowerCase();
    const unit = String(bulkUnitSel?.value || '').trim();
    const st = String(bulkStatusSel?.value || '').trim();
    return allPegawai.filter(function (p) {
      if (unit && String(p.unit_kerja || '').trim() !== unit) return false;
      if (st && String(p.status_kepegawaian || '').trim() !== st) return false;
      if (q) {
        const hay = [p.nama_lengkap, p.nip, p.jabatan, p.pangkat_golongan, p.unit_kerja].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });
  }

  function syncBulkCounter(visibleSelectable) {
    const n = bulkCheckedIds.size;
    if (bulkCountBadge) bulkCountBadge.textContent = n + ' dipilih';
    if (btnApplyBulk) btnApplyBulk.textContent = n > 0 ? ('Tambahkan (' + n + ') Pegawai') : 'Tambahkan Pegawai';
    if (bulkSelectAll && Array.isArray(visibleSelectable)) {
      if (visibleSelectable.length === 0) {
        bulkSelectAll.checked = false;
        bulkSelectAll.indeterminate = false;
      } else {
        const checkedCount = visibleSelectable.filter(function (p) { return bulkCheckedIds.has(Number(p.id_pegawai)); }).length;
        bulkSelectAll.checked = checkedCount === visibleSelectable.length;
        bulkSelectAll.indeterminate = checkedCount > 0 && checkedCount < visibleSelectable.length;
      }
    }
  }

  function renderBulkList() {
    if (!bulkList) return;
    const existingIds = new Set(selectedPeg.map(function (x) { return Number(x.id_pegawai); }));
    const filtered = getFilteredBulkPegawai();
    const visibleSelectable = filtered.filter(function (p) { return !existingIds.has(Number(p.id_pegawai)); });
    bulkList.replaceChildren();

    if (filtered.length === 0) {
      bulkList.appendChild(el('div', { className: 'p-4 text-center text-xs text-slate-500 dark:text-slate-400', text: 'Tidak ada pegawai yang cocok dengan filter.' }));
    } else {
      filtered.forEach(function (pg, idx) {
        const pid = Number(pg.id_pegawai);
        const already = existingIds.has(pid);
        const cb = el('input', {
          type: 'checkbox',
          className: 'mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300',
          disabled: already ? true : null,
        });
        cb.checked = already || bulkCheckedIds.has(pid);
        if (!already) {
          cb.addEventListener('change', function () {
            if (cb.checked) bulkCheckedIds.add(pid);
            else bulkCheckedIds.delete(pid);
            syncBulkCounter(visibleSelectable);
          });
        }
        const metaParts = [pg.nip || '-', pg.pangkat_golongan, pg.jabatan].filter(Boolean);
        const badges = [];
        if (pg.unit_kerja) {
          badges.push(el('span', { className: 'rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-600 dark:bg-slate-800 dark:text-slate-300', text: pg.unit_kerja }));
        }
        if (pg.status_label) {
          badges.push(el('span', { className: 'rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300', text: pg.status_label }));
        }
        if (already) {
          badges.push(el('span', { className: 'rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', text: 'Sudah ada' }));
        }
        const row = el('label', {
          className: 'flex items-start gap-2.5 px-3 py-2 text-xs '
            + (already ? 'cursor-not-allowed opacity-60 ' : 'cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50 ')
            + (idx % 2 === 1 ? 'bg-slate-50/40 dark:bg-slate-800/20' : ''),
        }, [
          cb,
          el('div', { className: 'min-w-0 flex-1 space-y-0.5' }, [
            el('div', { className: 'font-semibold text-slate-900 dark:text-white', text: pg.nama_lengkap }),
            el('div', { className: 'truncate text-[11px] text-slate-600 dark:text-slate-300', text: metaParts.join(' • ') }),
            badges.length > 0 ? el('div', { className: 'flex flex-wrap gap-1 pt-0.5' }, badges) : null,
          ]),
        ]);
        bulkList.appendChild(row);
      });
    }

    if (bulkShowingInfo) {
      bulkShowingInfo.textContent = 'Menampilkan ' + filtered.length + ' dari ' + allPegawai.length + ' pegawai';
    }
    syncBulkCounter(visibleSelectable);
  }

  document.getElementById('btnSdOpenBulkSelect')?.addEventListener('click', function () {
    bulkCheckedIds.clear();
    if (bulkSearch) bulkSearch.value = '';
    if (bulkUnitSel) bulkUnitSel.value = '';
    if (bulkStatusSel) bulkStatusSel.value = '';
    renderBulkList();
    bulkDlg?.showModal?.();
  });
  ['btnCloseSdBulkSelect', 'btnCancelSdBulkSelect'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('click', function () { bulkDlg?.close?.(); });
  });
  bulkDlg?.addEventListener('click', function (ev) { if (ev.target === bulkDlg) bulkDlg.close(); });
  bulkSearch?.addEventListener('input', renderBulkList);
  bulkUnitSel?.addEventListener('change', renderBulkList);
  bulkStatusSel?.addEventListener('change', renderBulkList);
  bulkSelectAll?.addEventListener('change', function () {
    const existingIds = new Set(selectedPeg.map(function (x) { return Number(x.id_pegawai); }));
    const visibleSelectable = getFilteredBulkPegawai().filter(function (p) { return !existingIds.has(Number(p.id_pegawai)); });
    visibleSelectable.forEach(function (p) {
      const pid = Number(p.id_pegawai);
      if (bulkSelectAll.checked) bulkCheckedIds.add(pid);
      else bulkCheckedIds.delete(pid);
    });
    renderBulkList();
  });
  document.getElementById('btnSdBulkClear')?.addEventListener('click', function () {
    bulkCheckedIds.clear();
    renderBulkList();
  });
  btnApplyBulk?.addEventListener('click', function () {
    let added = 0;
    allPegawai.forEach(function (p) {
      const pid = Number(p.id_pegawai);
      if (bulkCheckedIds.has(pid) && addPegawaiId(pid)) added++;
    });
    bulkCheckedIds.clear();
    renderPegawaiTable();
    bulkDlg?.close?.();
    if (added > 0) {
      toast(added + ' pegawai berhasil ditambahkan ke daftar.', 'success', 'Bulk Select');
      schedulePreview(false);
    }
  });

  // ---- Smart Paste Dialog ----
  const spDlg = document.getElementById('sdSmartPasteDialog');
  document.getElementById('btnSdOpenSmartPaste')?.addEventListener('click', function () {
    const st = document.getElementById('sdSmartPasteStatus');
    if (st) st.textContent = '';
    spDlg?.showModal?.();
  });
  ['btnCloseSdSmartPaste', 'btnCancelSdSmartPaste'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('click', function () { spDlg?.close?.(); });
  });
  spDlg?.addEventListener('click', function (ev) { if (ev.target === spDlg) spDlg.close(); });
  document.getElementById('btnApplySdSmartPaste')?.addEventListener('click', function () {
    const inp = document.getElementById('sdSmartPasteInput');
    const st = document.getElementById('sdSmartPasteStatus');
    if (!inp) return;
    const lines = inp.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
    let matched = 0, missed = 0;
    lines.forEach(function (ln) {
      const digits = ln.replace(/\D+/g, '');
      let found = (digits.length >= 8 && pegByNip.has(digits)) ? pegByNip.get(digits) : null;
      if (!found) {
        const lower = ln.toLowerCase();
        found = allPegawai.find(function (p) { return p.nama_lengkap.toLowerCase() === lower; })
          || allPegawai.find(function (p) { return p.nama_lengkap.toLowerCase().includes(lower); })
          || null;
      }
      if (found && addPegawaiId(found.id_pegawai)) matched++;
      else if (!found) missed++;
    });
    renderPegawaiTable();
    if (st) st.textContent = matched + ' pegawai ditambahkan' + (missed > 0 ? ', ' + missed + ' baris tidak cocok.' : '.');
    if (matched > 0) {
      inp.value = '';
      toast(matched + ' pegawai berhasil ditambahkan.', 'success', 'Smart Paste');
      schedulePreview(false);
      spDlg?.close?.();
    }
  });

  // ---- Zero-Flicker In-DOM Realtime Preview (0ms, no iframe, no network) ----
  function applyPreviewVisibility() {
    if (!pageOuter || !btnTogglePreview) return;
    pageOuter.classList.toggle('sd-split-active', previewVisible);
    pageOuter.classList.toggle('sd-split-closed', !previewVisible);
    btnTogglePreview.textContent = previewVisible ? 'Sembunyikan Pratinjau' : 'Tampilkan Pratinjau';
    btnTogglePreview.setAttribute('aria-pressed', previewVisible ? 'true' : 'false');
    if (previewVisible && livePreview) {
      if (typeof requestAnimationFrame === 'function') {
        requestAnimationFrame(function () { livePreview.fitZoom(); });
      } else {
        livePreview.fitZoom();
      }
    }
  }

  try {
    if (localStorage.getItem(PREVIEW_KEY) === '0') previewVisible = false;
  } catch (e) {}
  applyPreviewVisibility();

  btnTogglePreview?.addEventListener('click', function () {
    previewVisible = !previewVisible;
    try { localStorage.setItem(PREVIEW_KEY, previewVisible ? '1' : '0'); } catch (e) {}
    applyPreviewVisibility();
    if (previewVisible) syncLivePreview();
  });

  function resolveSelectedNomor() {
    const checked = document.querySelector('input[name="mode_nomor"]:checked');
    const m = checked ? checked.value : 'pick';
    if (m === 'pick') {
      if (penSel && penSel.value) {
        const opt = penSel.options[penSel.selectedIndex];
        const raw = opt ? String(opt.textContent || '') : '';
        return raw.split('—')[0].trim() || 'DRAFT';
      }
      return 'DRAFT';
    }
    if (m === 'auto') return '[Otomatis saat disimpan]';
    const man = document.getElementById('sdNomorManual');
    return (man && man.value.trim()) ? man.value.trim() : 'DRAFT';
  }

  function resolvePejabat() {
    const pjSel = form.querySelector('[name="id_pejabat_ttd"]');
    const pid = pjSel ? Number(pjSel.value || 0) : 0;
    if (pid > 0) {
      const found = allPejabat.find(function (p) { return Number(p.id_pejabat) === pid; });
      if (found) return found;
    }
    if (defaultPejabat && defaultPejabat.nama_lengkap) return defaultPejabat;
    return allPejabat[0] || { nama_lengkap: '-', nip: '', pangkat_golongan: '', jabatan: 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari' };
  }

  function collectLiveState() {
    const meta = (tplSel && tplMetaMap[String(tplSel.value)]) || { profile: currentProfile, paper_size: 'A4', font_family: 'Arial', font_size_pt: 12, line_height: 1.5, use_kop: true, custom_blocks: [] };
    const pj = resolvePejabat();
    const ttdSub = ttdSubSel ? String(ttdSubSel.value || 'pangkat') : (meta.default_sub_mode || 'pangkat');
    const ttdModeEl = form.querySelector('input[name="ttd_mode"]:checked');
    const ttdMode = ttdModeEl ? String(ttdModeEl.value || 'basah') : 'basah';
    const pjSub = ttdSub === 'nip'
      ? (pj.nip ? 'NIP. ' + pj.nip : (pj.pangkat_golongan || ''))
      : (pj.pangkat_golongan || (pj.nip ? 'NIP. ' + pj.nip : ''));

    const pegRows = selectedPeg.map(function (it) {
      const pg = pegById.get(Number(it.id_pegawai));
      if (!pg) return null;
      return {
        nama_lengkap: pg.nama_lengkap || '-',
        nip: pg.nip || '-',
        pangkat_golongan: pg.pangkat_golongan || '-',
        jabatan: pg.jabatan || '-',
        keterangan: it.keterangan || '',
        grup: it.grup || '',
        honorarium: it.honorarium || '',
      };
    }).filter(Boolean);

    const extraTokens = {};
    form.querySelectorAll('[name^="extra_tokens["]').forEach(function (inp) {
      const m = /^extra_tokens\[([^\]]+)\]$/.exec(String(inp.name || ''));
      if (m) extraTokens[m[1]] = inp.value || '';
    });

    const getVal = function (sel, fallback) {
      const node = form.querySelector(sel);
      return node ? String(node.value || '') : (fallback || '');
    };

    const rawTemb = getVal('#sdTembusan', '');
    const tembusan = rawTemb.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);

    return {
      meta: meta,
      ctx: {
        nomor: resolveSelectedNomor(),
        tgl_raw: getVal('#sdTglSurat', ''),
        sifat: getVal('#sdSifat', 'Biasa') || 'Biasa',
        lampiran: getVal('#sdLampiran', '-') || '-',
        tempat: getVal('[name="tempat_surat"]', BOOT.kotaDefault || 'Kendari') || (BOOT.kotaDefault || 'Kendari'),
        perihal: getVal('#sdPerihal', '').trim(),
        kepada: getVal('#sdKepadaYth', '').trim(),
        alamat_tujuan: getVal('#sdAlamatTujuan', 'Tempat').trim() || 'Tempat',
        dasar: getVal('#sdDasarHukum', '').trim(),
        untuk: getVal('#sdUntukTugas', '').trim(),
        waktu: getVal('#sdWaktuPelaksanaan', '').trim(),
        lokasi: getVal('#sdLokasiKegiatan', '').trim(),
        penutup: getVal('#sdPenutup', '').trim(),
        tembusan: tembusan,
        ttd_atas_nama: getVal('[name="ttd_atas_nama"]', '').trim(),
        ttd_mode: ttdMode,
        ttd_sub_mode: ttdSub,
        pj_nama: pj.nama_lengkap || '-',
        pj_nip: pj.nip || '',
        pj_pkt: pj.pangkat_golongan || '',
        pj_jab: pj.jabatan || 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
        pj_sub: pjSub,
        pegawai: pegRows,
        extra_tokens: extraTokens,
        fp: Object.assign({}, fp),
      },
      onMeta: function (m) {
        if (previewMetaPill) {
          previewMetaPill.textContent = (m.paper_size || 'A4')
            + ' • ' + (m.font_family || 'Arial') + ' ' + (m.font_size_pt || 12) + 'pt'
            + ' • Spasi ' + (m.line_height || 1.5)
            + ' • ' + (m.page_count || 1) + ' hal.';
        }
        if (previewStatus) previewStatus.textContent = 'Realtime';
      },
    };
  }

  function syncLivePreview() {
    if (!livePreview) return;
    syncPegJson();
    syncFormPayload();
    livePreview.render(collectLiveState());
  }

  function schedulePreview() {
    syncLivePreview();
  }

  // Full-Size Preview Modal (works on both desktop & smaller viewports)
  const fullDlg = document.getElementById('sdFullPreviewDialog');
  const openFullPreview = function () {
    syncLivePreview();
    livePreview?.openModalPreview();
  };
  ['btnSdOpenFullPreview', 'btnSdExpandPreview', 'btnSdOpenFullPreviewBottom'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('click', openFullPreview);
  });
  document.getElementById('btnCloseSdFullPreview')?.addEventListener('click', function () {
    fullDlg?.close?.();
  });
  fullDlg?.addEventListener('click', function (ev) {
    if (ev.target === fullDlg) fullDlg.close();
  });

  // BRA-SAR Style Stepper Rail (smooth scroll + IntersectionObserver)
  const stepperBtns = Array.from(document.querySelectorAll('#sdStepperBar [data-sd-step]'));
  const setActiveStep = function (secId) {
    stepperBtns.forEach(function (b) {
      b.classList.toggle('is-active', b.getAttribute('data-sd-step') === secId);
    });
  };
  stepperBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-sd-step');
      const sec = targetId ? document.getElementById(targetId) : null;
      if (sec) {
        setActiveStep(targetId);
        sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
  if (typeof IntersectionObserver !== 'undefined') {
    const secIds = ['sd-sec-1', 'sd-sec-2', 'sd-sec-3', 'sdPegawaiSection', 'sd-sec-5'];
    const obs = new IntersectionObserver(function (entries) {
      const visible = entries.filter(function (en) { return en.isIntersecting; });
      if (visible.length === 0) return;
      visible.sort(function (a, b) { return a.boundingClientRect.top - b.boundingClientRect.top; });
      setActiveStep(visible[0].target.id);
    }, { rootMargin: '-18% 0px -65% 0px', threshold: [0, 0.25] });
    secIds.forEach(function (id) {
      const sec = document.getElementById(id);
      if (sec) obs.observe(sec);
    });
  }

  // Trigger instant preview sync on any non-file form input/change
  form.addEventListener('input', function (ev) {
    if (ev.target && ev.target.type === 'file') return;
    syncLivePreview();
  });
  form.addEventListener('change', function (ev) {
    if (ev.target && (ev.target.type === 'file' || ev.target === tplSel || ev.target === waktuMulaiEl || ev.target === waktuSelesaiEl)) return;
    syncLivePreview();
  });

  // ---- Apply Adaptive Profile Visibility ----
  function syncTemplateMeta(fetchNumbers, applyDefaults) {
    if (!tplSel) return;
    const meta = tplMetaMap[String(tplSel.value)] || null;
    if (!meta) return;
    currentProfile = meta.profile || 'custom';

    if (tplBadge) tplBadge.textContent = meta.profile_label || meta.kategori_label || meta.kode_dokumen;
    if (tplSpecBar) {
      tplSpecBar.textContent = 'Format Resmi: ' + (meta.paper_size || 'A4')
        + ' • Font: ' + (meta.font_family || 'Arial') + ' ' + (meta.font_size_pt || 12) + 'pt'
        + ' • Spasi Baris: ' + (meta.line_height || 1.5)
        + ' • Default Bawah TTD: ' + (meta.default_sub_mode === 'nip' ? 'NIP.' : 'Pangkat / Golongan');
    }

    if (!BOOT.isEdit && ttdSubSel && meta.default_sub_mode) {
      ttdSubSel.value = meta.default_sub_mode;
    }

    document.querySelectorAll('[data-sd-show]').forEach(function (node) {
      const allowed = (node.getAttribute('data-sd-show') || '').split(',').map(function (s) { return s.trim(); });
      node.classList.toggle('hidden', allowed.indexOf(currentProfile) === -1);
    });
    const pegStepEl = document.querySelector('#sdStepperBar [data-sd-step-for="sdPegawaiSection"]');
    const pegSecEl = document.getElementById('sdPegawaiSection');
    if (pegStepEl && pegSecEl) {
      pegStepEl.classList.toggle('hidden', pegSecEl.classList.contains('hidden'));
    }

    const pegHead = document.getElementById('sdPegawaiHeading');
    if (pegHead) {
      pegHead.textContent = currentProfile === 'nd_biaya'
        ? '4. Pegawai Pengaju Rincian Biaya (Hal. 2)'
        : (currentProfile === 'spph' ? '4. Pegawai Penerima Tugas PLH (1 Orang)' : '4. Daftar Pegawai');
    }
    if (applyDefaults) {
      applyProfileDefaults(currentProfile, false);
    }
    if (waktuMulaiEl && waktuMulaiEl.value && (!BOOT.isEdit || !waktuTextEl?.value.trim())) {
      syncDateRangeText();
    }
    renderExtraTokens(meta.custom_tokens || []);
    if (jenisSel && meta.id_jenis_naskah) {
      Array.from(jenisSel.options).forEach(function (o) {
        if (Number(o.dataset.idJenis || 0) === Number(meta.id_jenis_naskah)) jenisSel.value = o.value;
      });
    }
    renderPegawaiTable();
    if (fetchNumbers) reloadUnusedNumbers(meta.id_jenis_naskah || 0);
    schedulePreview(true);
  }

  tplSel?.addEventListener('change', function () { syncTemplateMeta(true, !BOOT.isEdit); });
  form.addEventListener('submit', function () {
    syncPegJson();
    syncFormPayload();
  });

  // Initial renders
  ['menimbang', 'mengingat', 'memperhatikan', 'untuk_list'].forEach(renderLineList);
  renderDiktum();
  renderLamp2();
  renderBiaya();
  renderPengantar();
  renderBaaParties();
  renderExistingFotos();
  syncTemplateMeta(false, !BOOT.isEdit);
  syncFormPayload();
})();
