/**
 * E-SAR Surat Dinas Mode Hybrid Form Controller
 * - Category filter pills & fast search across all 43 Bank Format Surat templates
 * - Slim general-data form synced 0ms with Interactive Hybrid Preview
 * - Safe template switch & Reset Isi Template via non-native <dialog>
 * - Bulk Multi-Select Pegawai, Smart Paste NIP/Nama, and Indonesian Date Range Picker
 * - Serializes directly-edited Hybrid blocks into #sdHybridBlocksJson on submit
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
  const katLabels = BOOT.kategoriLabels || {};
  const allPegawai = Array.isArray(BOOT.pegawai) ? BOOT.pegawai : [];
  const allPejabat = Array.isArray(BOOT.pejabat) ? BOOT.pejabat : [];
  const defaultPejabat = BOOT.defaultPejabat || {};
  const selectedPeg = Array.isArray(BOOT.initPegawai) ? BOOT.initPegawai.slice() : [];
  const initExtra = BOOT.initExtra || {};
  const fp = Object.assign({}, BOOT.initFormPayload || {});
  const dipaContext = BOOT.dipaContext || {};
  const settingsMeta = BOOT.settingsMeta || {};
  const PREVIEW_KEY = 'esar_sd_preview_open';

  const pegById = new Map();
  const pegByNip = new Map();
  allPegawai.forEach(function (p) {
    pegById.set(Number(p.id_pegawai), p);
    const digits = String(p.nip || '').replace(/\D+/g, '');
    if (digits) pegByNip.set(digits, p);
  });

  // DOM refs
  const tplSel = document.getElementById('sdTemplateSelect');
  const tplSearch = document.getElementById('sdTemplateSearch');
  const katBar = document.getElementById('sdCategoryFilterBar');
  const jenisSel = document.getElementById('sdJenisNaskah');
  const tplBadge = document.getElementById('sdTplBadge');
  const tplSpecBar = document.getElementById('sdTplSpecBar');
  const extraWrap = document.getElementById('sdExtraTokensWrap');
  const extraGrid = document.getElementById('sdExtraTokensGrid');
  const pegJsonInput = document.getElementById('sdPegawaiIdsJson');
  const fpJsonInput = document.getElementById('sdFormPayloadJson');
  const hybridJsonInput = document.getElementById('sdHybridBlocksJson');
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

  const pageOuter = document.getElementById('sdPageOuter');
  const previewStatus = document.getElementById('sdPreviewStatus');
  const previewMetaPill = document.getElementById('sdPreviewMetaPill');
  const btnTogglePreview = document.getElementById('btnSdTogglePreview');
  const livePreview = window.EsarSuratDinasLivePreview || null;

  // All template list snapshot for reliable cross-browser filtering
  const allTplEntries = Object.keys(tplMetaMap).map(function (k) {
    return tplMetaMap[k];
  }).sort(function (a, b) {
    return String(a.kategori || '').localeCompare(String(b.kategori || ''))
      || String(a.nama_dokumen || '').localeCompare(String(b.nama_dokumen || ''));
  });

  let activeKatFilter = '';
  let lastSelectedTplId = tplSel ? String(tplSel.value) : '';
  let isRevertingTpl = false;
  let previewVisible = true;
  let showPegHonor = false;
  let showPegGrup = false;
  const dirtyFields = new Set();

  function el(tag, attrs, children) {
    const n = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        const v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'className') n.className = String(v);
        else if (k === 'text') n.textContent = String(v);
        else n.setAttribute(k, v === true ? '' : String(v));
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
    if (typeof window.showToast === 'function') window.showToast(msg, type || 'info', title || '');
  }

  // ---- Non-Native Confirm Dialog ----
  const confirmDlg = document.getElementById('sdHybridConfirmDialog');
  const confirmTitle = document.getElementById('sdHybConfirmTitle');
  const confirmMsg = document.getElementById('sdHybConfirmMsg');
  const confirmOk = document.getElementById('btnSdHybConfirmOk');
  const confirmCancel = document.getElementById('btnSdHybConfirmCancel');
  let confirmCb = null;

  function askConfirm(title, message, onOk, onCancel) {
    if (!confirmDlg || typeof confirmDlg.showModal !== 'function') {
      if (typeof onOk === 'function') onOk();
      return;
    }
    if (confirmTitle) confirmTitle.textContent = title || 'Konfirmasi';
    if (confirmMsg) confirmMsg.textContent = message || '';
    confirmCb = { ok: onOk || null, cancel: onCancel || null };
    confirmDlg.showModal();
  }
  confirmOk?.addEventListener('click', function () {
    const cb = confirmCb; confirmCb = null;
    confirmDlg?.close();
    if (cb && typeof cb.ok === 'function') cb.ok();
  });
  confirmCancel?.addEventListener('click', function () {
    const cb = confirmCb; confirmCb = null;
    confirmDlg?.close();
    if (cb && typeof cb.cancel === 'function') cb.cancel();
  });
  confirmDlg?.addEventListener('cancel', function () {
    const cb = confirmCb; confirmCb = null;
    if (cb && typeof cb.cancel === 'function') cb.cancel();
  });

  // ---- Init Hybrid Preview ----
  function focusBoundTarget(bindKey) {
    let target = null;
    switch (bindKey) {
      case 'nomor_line': {
        const mode = (document.querySelector('input[name="mode_nomor"]:checked') || {}).value || 'pick';
        target = mode === 'manual' ? document.getElementById('sdNomorManual') : (mode === 'auto' ? document.getElementById('sdKodeKlas') : penSel);
        break;
      }
      case 'header_meta':
      case 'perihal_line':
        target = document.getElementById('sdPerihal');
        break;
      case 'tujuan_block':
        target = document.getElementById('sdKepadaYth');
        break;
      case 'pegawai_inline':
      case 'pegawai_table':
        target = pegPicker;
        break;
      case 'ttd_block':
      case 'lampiran_header':
        target = document.getElementById('sdPejabatSelect');
        break;
    }
    if (target) {
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(function () { target.focus?.(); }, 180);
    }
  }

  if (livePreview) {
    livePreview.init({
      fontStacks: BOOT.fontStacks || {},
      onBoundClick: focusBoundTarget,
      onDirtyChange: function (count) {
        if (!previewStatus) return;
        if (count > 0) {
          previewStatus.textContent = count + ' blok diubah';
          previewStatus.className = 'rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300';
        } else {
          previewStatus.textContent = 'Edit Langsung';
          previewStatus.className = 'rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300';
        }
      },
      onMetaUpdate: function (m) {
        if (previewMetaPill) {
          previewMetaPill.textContent = (m.paper_size || 'A4')
            + ' • ' + (m.font_family || 'Arial') + ' ' + (m.font_size_pt || 12) + 'pt'
            + ' • Spasi ' + (m.line_height || 1.5)
            + ' • ' + (m.page_count || 1) + ' hal.';
        }
      },
    });
  }

  // ---- Indonesian Date Picker Range Formatting ----
  const HARI_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const BULAN_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  function parseIsoDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
    if (!m) return null;
    const y = parseInt(m[1], 10), mo = parseInt(m[2], 10), d = parseInt(m[3], 10);
    const dt = new Date(y, mo - 1, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== mo - 1 || dt.getDate() !== d) return null;
    return { y: y, mo: mo, d: d, dayName: HARI_ID[dt.getDay()], monthName: BULAN_ID[mo - 1] };
  }

  function formatIndoDateRange(startIso, endIso, includeDayName) {
    const s = parseIsoDate(startIso);
    let e = parseIsoDate(endIso);
    if (!s && !e) return '';
    if (!s) return (includeDayName ? e.dayName + ', ' : '') + e.d + ' ' + e.monthName + ' ' + e.y;
    if (!e || startIso === endIso) return (includeDayName ? s.dayName + ', ' : '') + s.d + ' ' + s.monthName + ' ' + s.y;
    if (e.y < s.y || (e.y === s.y && (e.mo < s.mo || (e.mo === s.mo && e.d < s.d)))) e = s;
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
      if (waktuSelesaiEl.value && waktuSelesaiEl.value < sVal) waktuSelesaiEl.value = sVal;
    } else {
      waktuSelesaiEl.removeAttribute('min');
    }
    fp.waktu_mulai = waktuMulaiEl.value || '';
    fp.waktu_selesai = waktuSelesaiEl.value || '';
    if (waktuTextEl && (fp.waktu_mulai || fp.waktu_selesai)) {
      const meta = currentMeta();
      waktuTextEl.value = formatIndoDateRange(fp.waktu_mulai, fp.waktu_selesai, meta && meta.kategori === 'pengumuman');
    }
    syncFormPayload();
    syncLive();
  }
  waktuMulaiEl?.addEventListener('change', syncDateRangeText);
  waktuSelesaiEl?.addEventListener('change', syncDateRangeText);

  // ---- Dirty tracking for general fields ----
  ['sdPerihal', 'sdKepadaYth', 'sdAlamatTujuan', 'sdLampiran', 'sdSifat'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('input', function () { dirtyFields.add(id); });
    document.getElementById(id)?.addEventListener('change', function () { dirtyFields.add(id); });
  });

  // ---- Helpers ----
  function currentMeta() {
    return (tplSel && tplMetaMap[String(tplSel.value)]) || null;
  }

  function syncNomorMode() {
    const m = (document.querySelector('input[name="mode_nomor"]:checked') || {}).value || 'pick';
    document.getElementById('sdNomorPickBox')?.classList.toggle('hidden', m !== 'pick');
    document.getElementById('sdNomorAutoBox')?.classList.toggle('hidden', m !== 'auto');
    document.getElementById('sdNomorManualBox')?.classList.toggle('hidden', m !== 'manual');
  }
  document.querySelectorAll('input[name="mode_nomor"]').forEach(function (r) {
    r.addEventListener('change', function () { syncNomorMode(); syncLive(); });
  });
  syncNomorMode();

  penSel?.addEventListener('change', function () {
    const opt = penSel.options[penSel.selectedIndex];
    if (opt && opt.value) {
      const prhEl = document.getElementById('sdPerihal');
      const klasEl = document.getElementById('sdKodeKlas');
      const sifatEl = document.getElementById('sdSifat');
      const tglEl = document.getElementById('sdTglSurat');
      const tujEl = document.getElementById('sdKepadaYth');
      if (prhEl && !prhEl.value.trim() && opt.dataset.perihal) prhEl.value = opt.dataset.perihal;
      if (klasEl && opt.dataset.klas) klasEl.value = opt.dataset.klas;
      if (sifatEl && opt.dataset.sifat) sifatEl.value = opt.dataset.sifat;
      if (tglEl && opt.dataset.tgl) tglEl.value = opt.dataset.tgl;
      if (tujEl && !tujEl.value.trim() && opt.dataset.tujuan) tujEl.value = opt.dataset.tujuan;
    }
    syncLive();
  });

  function resolveSelectedNomor() {
    const m = (document.querySelector('input[name="mode_nomor"]:checked') || {}).value || 'pick';
    if (m === 'pick') {
      if (penSel && penSel.value) {
        const opt = penSel.options[penSel.selectedIndex];
        return String((opt && opt.textContent) || '').split('—')[0].trim() || 'DRAFT';
      }
      return 'DRAFT';
    }
    if (m === 'auto') return '[Otomatis saat disimpan]';
    const man = document.getElementById('sdNomorManual');
    return (man && man.value.trim()) ? man.value.trim() : 'DRAFT';
  }

  function resolvePejabat() {
    const pjSel = document.getElementById('sdPejabatSelect');
    const pid = pjSel ? Number(pjSel.value || 0) : 0;
    if (pid > 0) {
      const found = allPejabat.find(function (p) { return Number(p.id_pejabat) === pid; });
      if (found) return found;
    }
    if (defaultPejabat && defaultPejabat.nama_lengkap) return defaultPejabat;
    return allPejabat[0] || { nama_lengkap: '-', nip: '', pangkat_golongan: '', jabatan: 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari' };
  }

  function collectContext() {
    const meta = currentMeta() || {};
    const pj = resolvePejabat();
    const ttdSub = ttdSubSel ? String(ttdSubSel.value || 'pangkat') : (meta.default_sub_mode || 'pangkat');
    const ttdMode = (form.querySelector('input[name="ttd_mode"]:checked') || {}).value || 'basah';
    const pjSub = ttdSub === 'nip'
      ? (pj.nip ? 'NIP. ' + pj.nip : (pj.pangkat_golongan || ''))
      : (pj.pangkat_golongan || (pj.nip ? 'NIP. ' + pj.nip : ''));

    const pegRows = selectedPeg.map(function (it) {
      const pg = pegById.get(Number(it.id_pegawai));
      if (!pg) return null;
      return {
        id_pegawai: pg.id_pegawai,
        nama_lengkap: pg.nama_lengkap || '-',
        nip: pg.nip || '-',
        pangkat_golongan: pg.pangkat_golongan || '-',
        jabatan: pg.jabatan || '-',
        unit_kerja: pg.unit_kerja || '-',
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

    const getVal = function (id, fb) {
      const n = document.getElementById(id);
      return n ? String(n.value || '') : (fb || '');
    };

    return {
      nomor: resolveSelectedNomor(),
      tgl_raw: getVal('sdTglSurat', ''),
      sifat: getVal('sdSifat', 'Biasa') || 'Biasa',
      lampiran: getVal('sdLampiran', '-') || '-',
      tempat: getVal('sdTempatSurat', BOOT.kotaDefault || 'Kendari') || (BOOT.kotaDefault || 'Kendari'),
      perihal: getVal('sdPerihal', '').trim(),
      kepada: getVal('sdKepadaYth', '').trim(),
      alamat_tujuan: getVal('sdAlamatTujuan', 'Tempat').trim() || 'Tempat',
      waktu: getVal('sdWaktuPelaksanaan', '').trim(),
      lokasi: getVal('sdLokasiKegiatan', '').trim(),
      ttd_atas_nama: getVal('sdTtdAtasNama', '').trim(),
      ttd_mode: ttdMode,
      ttd_sub_mode: ttdSub,
      pj_nama: pj.nama_lengkap || '-',
      pj_nip: pj.nip || '',
      pj_pkt: pj.pangkat_golongan || '',
      pj_jab: pj.jabatan || 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari',
      pj_sub: pjSub,
      pegawai: pegRows,
      extra_tokens: extraTokens,
      settings_meta: settingsMeta,
      dipa: dipaContext,
    };
  }

  function syncPegJson() {
    if (pegJsonInput) pegJsonInput.value = JSON.stringify(selectedPeg);
  }
  function syncFormPayload() {
    if (fpJsonInput) fpJsonInput.value = JSON.stringify(fp);
  }

  function syncLive() {
    if (!livePreview) return;
    const meta = currentMeta();
    if (!meta) return;
    syncPegJson();
    syncFormPayload();
    livePreview.syncFromForm(meta, collectContext());
  }

  // ---- Save buttons ----
  btnSaveOnly?.addEventListener('click', function () { if (openCanvasInput) openCanvasInput.value = '0'; });
  btnSaveCanvas?.addEventListener('click', function () { if (openCanvasInput) openCanvasInput.value = '1'; });

  // ---- Extra Tokens for custom imported templates ----
  function renderExtraTokens(tokens) {
    if (!extraWrap || !extraGrid) return;
    extraGrid.replaceChildren();
    if (!Array.isArray(tokens) || tokens.length === 0) {
      extraWrap.classList.add('hidden');
      return;
    }
    extraWrap.classList.remove('hidden');
    tokens.forEach(function (tok) {
      const lbl = el('label', { className: 'block space-y-1' }, [
        el('span', { className: 'font-semibold text-slate-700 dark:text-slate-300', text: tok.replace(/_/g, ' ') }),
        el('input', {
          type: 'text',
          name: 'extra_tokens[' + tok + ']',
          value: initExtra[tok] || '',
          className: 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800',
        }),
      ]);
      extraGrid.appendChild(lbl);
    });
  }

  // ---- Pegawai Table & Actions ----
  function addPegawaiId(pid) {
    const num = Number(pid);
    if (!num || !pegById.has(num)) return false;
    if (selectedPeg.some(function (x) { return Number(x.id_pegawai) === num; })) return false;
    selectedPeg.push({ id_pegawai: num, keterangan: '', grup: '', honorarium: '' });
    return true;
  }

  function renderPegawaiTable() {
    if (!pegTbody) return;
    pegTbody.replaceChildren();
    const grupHdr = document.getElementById('sdPegGrupColHdr');
    const honorHdr = document.getElementById('sdPegHonorColHdr');
    if (grupHdr) grupHdr.classList.toggle('hidden', !showPegGrup);
    if (honorHdr) honorHdr.classList.toggle('hidden', !showPegHonor);

    if (btnClearPeg) btnClearPeg.classList.toggle('hidden', selectedPeg.length === 0);

    const meta = currentMeta();
    const showSuggest = meta && meta.kode_dokumen === 'SPRIN' && selectedPeg.length > 3;
    if (sprinSuggest) {
      sprinSuggest.classList.toggle('hidden', !showSuggest);
      sprinSuggest.classList.toggle('flex', Boolean(showSuggest));
    }

    if (selectedPeg.length === 0) {
      const cols = 4 + (showPegGrup ? 1 : 0) + (showPegHonor ? 1 : 0);
      pegTbody.appendChild(el('tr', null, [
        el('td', { colspan: String(cols), className: 'px-3 py-4 text-center text-xs text-slate-400', text: 'Belum ada pegawai dipilih.' }),
      ]));
      syncPegJson();
      return;
    }

    selectedPeg.forEach(function (it, idx) {
      const pg = pegById.get(Number(it.id_pegawai));
      if (!pg) return;
      const ketInp = el('input', {
        type: 'text',
        value: it.keterangan || '',
        placeholder: 'Peran / Ket.',
        className: 'w-full rounded border border-slate-200 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800',
      });
      ketInp.addEventListener('input', function () { it.keterangan = ketInp.value; syncLive(); });

      const tds = [
        el('td', { className: 'px-2 py-1.5 text-center font-mono text-[11px] text-slate-500', text: String(idx + 1) }),
        el('td', { className: 'px-2 py-1.5' }, [
          el('div', { className: 'font-semibold text-slate-900 dark:text-white', text: pg.nama_lengkap }),
          el('div', { className: 'text-[10px] text-slate-500 dark:text-slate-400 truncate max-w-[190px]', text: pg.jabatan || pg.nip || '-' }),
        ]),
      ];

      if (showPegGrup) {
        const gInp = el('input', {
          type: 'text',
          value: it.grup || '',
          placeholder: 'Tetap / Baru',
          className: 'w-full rounded border border-slate-200 bg-white px-2 py-1 text-[11px] dark:border-slate-700 dark:bg-slate-800',
        });
        gInp.addEventListener('input', function () { it.grup = gInp.value; syncLive(); });
        tds.push(el('td', { className: 'px-2 py-1.5' }, [gInp]));
      }

      tds.push(el('td', { className: 'px-2 py-1.5' }, [ketInp]));

      if (showPegHonor) {
        const hInp = el('input', {
          type: 'text',
          value: it.honorarium || '',
          placeholder: 'Rp / bln',
          className: 'w-full rounded border border-slate-200 bg-white px-2 py-1 text-[11px] text-right font-mono dark:border-slate-700 dark:bg-slate-800',
        });
        hInp.addEventListener('input', function () { it.honorarium = hInp.value; syncLive(); });
        tds.push(el('td', { className: 'px-2 py-1.5' }, [hInp]));
      }

      const btnUp = el('button', { type: 'button', className: 'rounded px-1 text-[11px] hover:bg-slate-200 dark:hover:bg-slate-700', title: 'Naik', text: '↑' });
      const btnDn = el('button', { type: 'button', className: 'rounded px-1 text-[11px] hover:bg-slate-200 dark:hover:bg-slate-700', title: 'Turun', text: '↓' });
      const btnDel = el('button', { type: 'button', className: 'rounded px-1 text-[11px] font-bold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/20', title: 'Hapus', text: '×' });
      btnUp.addEventListener('click', function () {
        if (idx <= 0) return;
        const tmp = selectedPeg[idx - 1]; selectedPeg[idx - 1] = selectedPeg[idx]; selectedPeg[idx] = tmp;
        renderPegawaiTable(); syncLive();
      });
      btnDn.addEventListener('click', function () {
        if (idx >= selectedPeg.length - 1) return;
        const tmp = selectedPeg[idx + 1]; selectedPeg[idx + 1] = selectedPeg[idx]; selectedPeg[idx] = tmp;
        renderPegawaiTable(); syncLive();
      });
      btnDel.addEventListener('click', function () {
        selectedPeg.splice(idx, 1);
        renderPegawaiTable(); syncLive();
      });
      tds.push(el('td', { className: 'px-2 py-1.5 text-right whitespace-nowrap' }, [btnUp, btnDn, btnDel]));

      pegTbody.appendChild(el('tr', { className: idx % 2 === 1 ? 'bg-slate-50/50 dark:bg-slate-800/30' : '' }, tds));
    });
    syncPegJson();
  }

  btnAddPeg?.addEventListener('click', function () {
    if (!pegPicker || !pegPicker.value) return;
    if (addPegawaiId(pegPicker.value)) {
      pegPicker.value = '';
      renderPegawaiTable();
      syncLive();
    } else {
      toast('Pegawai sudah ada di daftar.', 'warning', 'Duplikat');
    }
  });
  btnClearPeg?.addEventListener('click', function () {
    selectedPeg.length = 0;
    renderPegawaiTable();
    syncLive();
  });
  btnSwitchLamp?.addEventListener('click', function () {
    const found = allTplEntries.find(function (t) { return t.kode_dokumen === 'SPRIN_LAMP'; });
    if (found && tplSel) {
      activeKatFilter = '';
      rebuildTemplateOptions('');
      tplSel.value = String(found.id_template);
      handleTemplateSwitch(String(found.id_template));
    }
  });

  // ---- Existing BAA Fotos ----
  function renderExistingFotos() {
    const wrap = document.getElementById('sdBaaExistingFotos');
    if (!wrap) return;
    wrap.replaceChildren();
    const list = Array.isArray(fp.baa_fotos) ? fp.baa_fotos : [];
    list.forEach(function (f, idx) {
      const card = el('div', { className: 'rounded border border-slate-200 p-1.5 text-[10px] dark:border-slate-700' }, [
        el('div', { className: 'truncate font-mono text-slate-600 dark:text-slate-300', text: f.filename || 'foto' }),
        el('button', { type: 'button', className: 'mt-1 text-rose-600 hover:underline', text: 'Hapus' }),
      ]);
      card.querySelector('button').addEventListener('click', function () {
        list.splice(idx, 1);
        fp.baa_fotos = list;
        syncFormPayload();
        renderExistingFotos();
      });
      wrap.appendChild(card);
    });
  }

  // ---- Unused Penomoran Refresh ----
  function reloadUnusedNumbers(idJenis) {
    if (!BOOT.unusedApiUrl || !penSel) return;
    const url = BOOT.unusedApiUrl + '&id_jenis_naskah=' + encodeURIComponent(String(idJenis || 0))
      + '&include_id=' + encodeURIComponent(String(BOOT.includePenId || 0));
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok || !Array.isArray(d.items)) return;
        const cur = penSel.value;
        penSel.replaceChildren(el('option', { value: '', text: '-- Pilih Nomor Surat --' }));
        d.items.forEach(function (un) {
          const opt = el('option', {
            value: String(un.id_penomoran),
            text: String(un.nomor_surat || '') + ' — ' + String(un.perihal || '').slice(0, 56),
          });
          opt.dataset.perihal = un.perihal || '';
          opt.dataset.klas = un.kode_klasifikasi || '';
          opt.dataset.sifat = un.sifat_surat || 'Biasa';
          opt.dataset.tgl = un.tanggal || '';
          opt.dataset.tujuan = un.tujuan_surat || '';
          if (String(un.id_penomoran) === String(cur)) opt.selected = true;
          penSel.appendChild(opt);
        });
      })
      .catch(function () {});
  }

  // ---- Category Filter Pills & Template Search ----
  function rebuildTemplateOptions(keepId) {
    if (!tplSel) return;
    const q = tplSearch ? String(tplSearch.value || '').trim().toLowerCase() : '';
    const groups = new Map();
    let matchedKeep = false;
    let firstId = '';

    allTplEntries.forEach(function (t) {
      const kat = String(t.kategori || 'lainnya');
      if (activeKatFilter && kat !== activeKatFilter) return;
      const hay = (String(t.kode_dokumen || '') + ' ' + String(t.nama_dokumen || '') + ' ' + String(t.kategori_label || '')).toLowerCase();
      if (q && hay.indexOf(q) === -1) return;
      const grp = katLabels[kat] || t.kategori_label || kat;
      if (!groups.has(grp)) groups.set(grp, []);
      groups.get(grp).push(t);
      const tid = String(t.id_template);
      if (!firstId) firstId = tid;
      if (keepId && tid === String(keepId)) matchedKeep = true;
    });

    tplSel.replaceChildren();
    if (groups.size === 0) {
      tplSel.appendChild(el('option', { value: '', text: '-- Tidak ada template cocok --' }));
      return;
    }
    groups.forEach(function (items, grpLbl) {
      const og = el('optgroup', { label: grpLbl });
      items.forEach(function (t) {
        const isReady = Boolean(t.bank_meta && t.bank_meta.is_ready_preset);
        const tid = String(t.id_template);
        const opt = el('option', {
          value: tid,
          text: (isReady ? '[Siap Pakai] ' : '[Umum] ') + String(t.nama_dokumen || '') + ' (' + String(t.kode_dokumen || '') + ')',
        });
        if (matchedKeep && tid === String(keepId)) opt.selected = true;
        og.appendChild(opt);
      });
      tplSel.appendChild(og);
    });
    if (!matchedKeep && firstId) {
      tplSel.value = firstId;
    }
  }

  katBar?.querySelectorAll('[data-sd-kat]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      activeKatFilter = btn.getAttribute('data-sd-kat') || '';
      katBar.querySelectorAll('[data-sd-kat]').forEach(function (b) {
        b.classList.toggle('is-active', b === btn);
      });
      rebuildTemplateOptions(tplSel ? tplSel.value : '');
      if (tplSel && tplSel.value && tplSel.value !== lastSelectedTplId) {
        handleTemplateSwitch(tplSel.value);
      }
    });
  });

  tplSearch?.addEventListener('input', function () {
    rebuildTemplateOptions(tplSel ? tplSel.value : '');
  });

  // ---- Apply Template Meta & Conditional Fields ----
  function applyTemplateDefaultsToForm(meta, isInitialNew) {
    const bm = meta.bank_meta || {};
    const setIfClean = function (id, val) {
      if (val === undefined || val === null || val === '') return;
      const node = document.getElementById(id);
      if (!node) return;
      if (isInitialNew && !node.value.trim()) {
        node.value = String(val);
      } else if (!dirtyFields.has(id)) {
        node.value = String(val);
      }
    };
    setIfClean('sdPerihal', bm.default_perihal || '');
    setIfClean('sdSifat', bm.default_sifat || 'Biasa');
    setIfClean('sdLampiran', bm.default_lampiran || '-');
    setIfClean('sdKepadaYth', bm.default_kepada_yth || '');
    setIfClean('sdAlamatTujuan', bm.default_alamat_tujuan || 'Tempat');
    if (ttdSubSel && bm.default_ttd_sub_mode && !BOOT.isEdit) {
      ttdSubSel.value = bm.default_ttd_sub_mode;
    }
  }

  function applyFieldVisibility(meta) {
    const bm = meta.bank_meta || {};
    showPegHonor = Boolean(bm.show_pegawai_honor);
    showPegGrup = Boolean(bm.show_pegawai_grup);

    document.querySelectorAll('[data-sd-field]').forEach(function (node) {
      const flag = node.getAttribute('data-sd-field');
      const show = Boolean(bm[flag]);
      node.classList.toggle('hidden', !show);
    });

    const pegStepEl = document.querySelector('#sdStepperBar [data-sd-step-for="sdPegawaiSection"]');
    const pegSecEl = document.getElementById('sdPegawaiSection');
    if (pegStepEl && pegSecEl) {
      pegStepEl.classList.toggle('hidden', pegSecEl.classList.contains('hidden'));
    }
    let stepNum = 1;
    document.querySelectorAll('#sdStepperBar [data-sd-step]').forEach(function (btn) {
      if (btn.classList.contains('hidden')) return;
      const numEl = btn.querySelector('.sd-stepper-num');
      if (numEl) numEl.textContent = String(stepNum).padStart(2, '0');
      stepNum++;
    });
  }

  function commitTemplateLoad(meta, savedBlocksOrNull, fetchNumbers, isInitialNew) {
    if (tplBadge) {
      const isReady = Boolean(meta.bank_meta && meta.bank_meta.is_ready_preset);
      tplBadge.textContent = (isReady ? 'Siap Pakai • ' : '') + (meta.kategori_label || meta.kode_dokumen);
    }
    if (tplSpecBar) {
      tplSpecBar.textContent = 'Format: ' + (meta.paper_size || 'A4')
        + ' • ' + (meta.font_family || 'Arial') + ' ' + (meta.font_size_pt || 12) + 'pt'
        + ' • Spasi ' + (meta.line_height || 1.5)
        + ' • Klik klausul/tabel di pratinjau kanan untuk mengedit isi langsung.';
    }
    applyFieldVisibility(meta);
    if (!BOOT.isEdit) applyTemplateDefaultsToForm(meta, isInitialNew);
    renderExtraTokens(meta.custom_tokens || []);
    if (jenisSel && meta.id_jenis_naskah) {
      Array.from(jenisSel.options).forEach(function (o) {
        if (Number(o.dataset.idJenis || 0) === Number(meta.id_jenis_naskah)) jenisSel.value = o.value;
      });
    }
    renderPegawaiTable();
    if (fetchNumbers) reloadUnusedNumbers(meta.id_jenis_naskah || 0);
    if (livePreview) {
      livePreview.loadTemplate(meta, collectContext(), savedBlocksOrNull);
    }
    lastSelectedTplId = String(meta.id_template);
  }

  function handleTemplateSwitch(nextId) {
    const meta = tplMetaMap[String(nextId)];
    if (!meta) return;
    if (!BOOT.isEdit && livePreview && livePreview.hasDirtyEdits()) {
      askConfirm(
        'Ganti Template Surat?',
        'Anda sudah mengedit isi klausul secara langsung di pratinjau. Mengganti template akan mengganti isi pratinjau dengan format baru.',
        function () {
          dirtyFields.delete('sdPerihal');
          commitTemplateLoad(meta, null, true, false);
        },
        function () {
          if (tplSel) {
            isRevertingTpl = true;
            tplSel.value = lastSelectedTplId;
            tplSel.dispatchEvent(new Event('change', { bubbles: true }));
          }
        }
      );
      return;
    }
    dirtyFields.delete('sdPerihal');
    commitTemplateLoad(meta, null, true, false);
  }

  tplSel?.addEventListener('change', function () {
    if (isRevertingTpl) { isRevertingTpl = false; return; }
    if (tplSel.value) handleTemplateSwitch(tplSel.value);
  });

  document.getElementById('sdHybResetBody')?.addEventListener('click', function () {
    const meta = currentMeta();
    if (!meta || !livePreview) return;
    askConfirm(
      'Reset Isi Template?',
      'Seluruh perubahan klausul, poin, dan tabel yang Anda ketik langsung di pratinjau akan dikembalikan ke redaksi baku template. Data umum di formulir kiri tetap aman.',
      function () {
        livePreview.resetBodyToTemplate(meta, collectContext());
        toast('Isi klausul berhasil dikembalikan ke redaksi baku template.', 'info', 'Reset Isi');
      }
    );
  });

  // ---- Bulk Multi-Select Pegawai Dialog ----
  const bulkDlg = document.getElementById('sdBulkSelectDialog');
  const bulkSearch = document.getElementById('sdBulkSearch');
  const bulkUnitSel = document.getElementById('sdBulkUnitFilter');
  const bulkStatusSel = document.getElementById('sdBulkStatusFilter');
  const bulkSelectAll = document.getElementById('sdBulkSelectAll');
  const bulkCountBadge = document.getElementById('sdBulkCountBadge');
  const bulkShowingInfo = document.getElementById('sdBulkShowingInfo');
  const bulkList = document.getElementById('sdBulkList');
  const btnApplyBulk = document.getElementById('btnSdApplyBulkSelect');
  const bulkCheckedIds = new Set();

  if (bulkUnitSel) {
    const units = Array.from(new Set(allPegawai.map(function (p) { return String(p.unit_kerja || '').trim(); }).filter(Boolean))).sort();
    units.forEach(function (u) { bulkUnitSel.appendChild(el('option', { value: u, text: u })); });
  }

  function getFilteredBulkPegawai() {
    const q = String((bulkSearch && bulkSearch.value) || '').trim().toLowerCase();
    const u = String((bulkUnitSel && bulkUnitSel.value) || '');
    const st = String((bulkStatusSel && bulkStatusSel.value) || '');
    return allPegawai.filter(function (p) {
      if (u && String(p.unit_kerja || '') !== u) return false;
      if (st && String(p.status_kepegawaian || '') !== st) return false;
      if (q) {
        const hay = (p.nama_lengkap + ' ' + p.nip + ' ' + p.jabatan + ' ' + p.unit_kerja).toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });
  }

  function syncBulkCounter(visibleSelectable) {
    if (bulkCountBadge) bulkCountBadge.textContent = bulkCheckedIds.size + ' dipilih';
    if (btnApplyBulk) {
      btnApplyBulk.disabled = bulkCheckedIds.size === 0;
      btnApplyBulk.textContent = bulkCheckedIds.size > 0 ? ('Tambahkan ' + bulkCheckedIds.size + ' Pegawai') : 'Tambahkan Pegawai';
    }
    if (bulkSelectAll) {
      const selCount = visibleSelectable.filter(function (p) { return bulkCheckedIds.has(Number(p.id_pegawai)); }).length;
      bulkSelectAll.checked = visibleSelectable.length > 0 && selCount === visibleSelectable.length;
      bulkSelectAll.indeterminate = selCount > 0 && selCount < visibleSelectable.length;
    }
  }

  function renderBulkList() {
    if (!bulkList) return;
    bulkList.replaceChildren();
    const existingIds = new Set(selectedPeg.map(function (x) { return Number(x.id_pegawai); }));
    const filtered = getFilteredBulkPegawai();
    const visibleSelectable = filtered.filter(function (p) { return !existingIds.has(Number(p.id_pegawai)); });

    if (filtered.length === 0) {
      bulkList.appendChild(el('div', { className: 'p-4 text-center text-xs text-slate-400', text: 'Tidak ada pegawai cocok.' }));
    } else {
      filtered.forEach(function (pg, idx) {
        const pid = Number(pg.id_pegawai);
        const already = existingIds.has(pid);
        const cb = el('input', { type: 'checkbox', className: 'mt-0.5 h-4 w-4 rounded border-slate-300' });
        cb.checked = already || bulkCheckedIds.has(pid);
        cb.disabled = already;
        cb.addEventListener('change', function () {
          if (cb.checked) bulkCheckedIds.add(pid);
          else bulkCheckedIds.delete(pid);
          syncBulkCounter(visibleSelectable);
        });
        const metaParts = [pg.nip || '-', pg.pangkat_golongan || '-', pg.jabatan || '-'];
        const badges = [];
        if (pg.unit_kerja) badges.push(el('span', { className: 'rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-600 dark:bg-slate-800 dark:text-slate-300', text: pg.unit_kerja }));
        if (pg.status_label) badges.push(el('span', { className: 'rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300', text: pg.status_label }));
        if (already) badges.push(el('span', { className: 'rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', text: 'Sudah ada' }));
        bulkList.appendChild(el('label', {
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
        ]));
      });
    }
    if (bulkShowingInfo) bulkShowingInfo.textContent = 'Menampilkan ' + filtered.length + ' dari ' + allPegawai.length + ' pegawai';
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
    getFilteredBulkPegawai().forEach(function (p) {
      const pid = Number(p.id_pegawai);
      if (existingIds.has(pid)) return;
      if (bulkSelectAll.checked) bulkCheckedIds.add(pid);
      else bulkCheckedIds.delete(pid);
    });
    renderBulkList();
  });
  document.getElementById('btnSdBulkClear')?.addEventListener('click', function () { bulkCheckedIds.clear(); renderBulkList(); });
  btnApplyBulk?.addEventListener('click', function () {
    let added = 0;
    allPegawai.forEach(function (p) {
      if (bulkCheckedIds.has(Number(p.id_pegawai)) && addPegawaiId(p.id_pegawai)) added++;
    });
    bulkCheckedIds.clear();
    renderPegawaiTable();
    bulkDlg?.close?.();
    if (added > 0) {
      toast(added + ' pegawai berhasil ditambahkan.', 'success', 'Bulk Select');
      syncLive();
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
      syncLive();
      spDlg?.close?.();
    }
  });

  // ---- Preview Toggle & Full Preview Modal ----
  function applyPreviewVisibility() {
    if (!pageOuter || !btnTogglePreview) return;
    pageOuter.classList.toggle('sd-split-active', previewVisible);
    pageOuter.classList.toggle('sd-split-closed', !previewVisible);
    btnTogglePreview.textContent = previewVisible ? 'Sembunyikan Pratinjau' : 'Tampilkan Pratinjau';
    btnTogglePreview.setAttribute('aria-pressed', previewVisible ? 'true' : 'false');
    if (previewVisible && livePreview) {
      if (typeof requestAnimationFrame === 'function') requestAnimationFrame(function () { livePreview.fitZoom(); });
      else livePreview.fitZoom();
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
    if (previewVisible) syncLive();
  });

  const fullDlg = document.getElementById('sdFullPreviewDialog');
  const openFullPreview = function () { syncLive(); livePreview?.openModalPreview(); };
  ['btnSdOpenFullPreview', 'btnSdExpandPreview', 'btnSdOpenFullPreviewBottom'].forEach(function (id) {
    document.getElementById(id)?.addEventListener('click', openFullPreview);
  });
  document.getElementById('btnCloseSdFullPreview')?.addEventListener('click', function () { fullDlg?.close?.(); });
  fullDlg?.addEventListener('click', function (ev) { if (ev.target === fullDlg) fullDlg.close(); });

  // ---- Stepper Rail ----
  const stepperBtns = Array.from(document.querySelectorAll('#sdStepperBar [data-sd-step]'));
  const setActiveStep = function (secId) {
    stepperBtns.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-sd-step') === secId); });
  };
  stepperBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-sd-step');
      const sec = targetId ? document.getElementById(targetId) : null;
      if (sec) { setActiveStep(targetId); sec.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });
  });

  // ---- Form Input Live Sync ----
  form.addEventListener('input', function (ev) {
    const t = ev.target;
    if (!t || t.type === 'file' || t === tplSearch) return;
    syncLive();
  });
  form.addEventListener('change', function (ev) {
    const t = ev.target;
    if (!t || t.type === 'file' || t === tplSel || t === tplSearch || t === waktuMulaiEl || t === waktuSelesaiEl || t === penSel) return;
    syncLive();
  });

  // ---- Serialize Hybrid Preview Blocks on Submit ----
  form.addEventListener('submit', function () {
    syncPegJson();
    syncFormPayload();
    const resyncCb = form.querySelector('input[name="resync_canvas"]');
    const wantResync = Boolean(resyncCb && resyncCb.checked);
    if (hybridJsonInput) {
      if (!wantResync && livePreview) {
        hybridJsonInput.value = JSON.stringify(livePreview.exportBlocks(collectContext()));
      } else {
        hybridJsonInput.value = '';
      }
    }
  });

  // ---- Initial Load ----
  renderExistingFotos();
  const initMeta = currentMeta();
  if (initMeta) {
    commitTemplateLoad(initMeta, BOOT.isEdit ? BOOT.initSavedBlocks : null, false, !BOOT.isEdit);
  }
  syncFormPayload();
})();
