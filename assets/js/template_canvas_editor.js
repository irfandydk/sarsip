/**
 * E-SAR Shared WYSIWYG Word-Canvas Template Editor
 * - Reused by Pengadaan now and Bank Template Dokumen Administrasi next.
 * - Zero native alert/confirm/prompt; zero untrusted innerHTML injection.
 * - Supports all 19 legacy v1 block types + v2 rich_paragraph, rich_table, repeater_table.
 * - Direct inline editing on A4/F4 paper sheets, instant Mode Token <-> Pratinjau Data toggle,
 *   Undo/Redo, Page Setup (paper/orientation/margins/KOP), {{token}} cursor insertion,
 *   and optional Gemini AI variable suggestions.
 */
(function () {
  'use strict';

  const app = document.getElementById('templateCanvasApp');
  if (!app) return;

  let BOOT = {};
  try {
    const el = document.getElementById('templateCanvasBootstrap');
    if (el && el.textContent) BOOT = JSON.parse(el.textContent);
  } catch (e) {
    return;
  }

  const clone = function (v) { return JSON.parse(JSON.stringify(v)); };
  const escStr = function (v) { return v === undefined || v === null ? '' : String(v); };

  const FONT_STACKS = BOOT.font_stacks || {};
  const SAMPLE_TOKENS = BOOT.sample_tokens || {};
  const KOP_HTML = typeof BOOT.kop_html === 'string' ? BOOT.kop_html : '';
  const CSRF_TOKEN = escStr(BOOT.csrf_token || '');

  const isDocMode = String(BOOT.editor_mode || 'template') === 'document';
  let currentRev = Number.isInteger(BOOT.rev) ? BOOT.rev : (parseInt(String(BOOT.rev || 0), 10) || 0);
  const revBadge = document.getElementById('tceRevBadge');
  let blocks = Array.isArray(BOOT.blocks) ? clone(BOOT.blocks) : [];
  let pageStyle = Object.assign({
    paper_size: 'A4',
    orientation: 'portrait',
    margins_mm: { top: 20, right: 20, bottom: 20, left: 25 },
    font_family: 'Arial',
    font_size_pt: 11,
    line_height: 1.15,
    exact_spacing: true,
    has_explicit_style: true,
  }, BOOT.page_style || {});
  if (!pageStyle.margins_mm || typeof pageStyle.margins_mm !== 'object') {
    pageStyle.margins_mm = { top: 20, right: 20, bottom: 20, left: 25 };
  }
  let useKop = Boolean(BOOT.use_kop);
  let mode = 'edit'; // 'edit' | 'preview'
  let selectedBlockIdx = -1;
  let selectedParaRef = null; // reference to active paragraph object (rich_paragraph, paragraf, or cell paragraph)
  let selectedParaEl = null;  // DOM element matching selectedParaRef for instant ruler drag updates
  let lastEditableEl = null;
  let lastRange = null;
  let isDirty = false;
  let isSaving = false;
  let historyTimer = null;
  let autoPagTimer = null;
  let isAutoPaginating = false;
  const paraDomMap = new WeakMap();
  let currentZoom = 1;
  const PX_PER_MM = 3.7795275591;
  const PX_PER_CM = PX_PER_MM * 10;
  const RULER_KEY = 'esar_tce_ruler';
  const GUIDES_KEY = 'esar_tce_guides';

  const undoStack = [];
  const redoStack = [];
  const MAX_HISTORY = 60;

  // DOM refs
  const desk = document.getElementById('tceDesk');
  const rulerSticky = document.getElementById('tceRulerSticky');
  const sheetsWrap = document.getElementById('tceSheetsWrap');
  const tableDock = document.getElementById('tceTableDock');
  const toggleRulerBtn = document.getElementById('tceToggleRuler');
  const toggleGuidesBtn = document.getElementById('tceToggleGuides');
  const zoomPctEl = document.getElementById('tceZoomPct');
  const unsavedBadge = document.getElementById('tceUnsavedBadge');
  const statusBadge = document.getElementById('tceStatusBadge');
  const modeEditBtn = document.getElementById('tceModeEditBtn');
  const modePrevBtn = document.getElementById('tceModePreviewBtn');
  const undoBtn = document.getElementById('tceUndoBtn');
  const redoBtn = document.getElementById('tceRedoBtn');
  const fontSel = document.getElementById('tceFontFamily');
  const fontSizeInput = document.getElementById('tceFontSize');
  const fontDecBtn = document.getElementById('tceFontDec');
  const fontIncBtn = document.getElementById('tceFontInc');
  const boldBtn = document.getElementById('tceBoldBtn');
  const italicBtn = document.getElementById('tceItalicBtn');
  const underlineBtn = document.getElementById('tceUnderlineBtn');
  const strikeBtn = document.getElementById('tceStrikeBtn');
  const supBtn = document.getElementById('tceSupBtn');
  const subBtn = document.getElementById('tceSubBtn');
  const clearFmtBtn = document.getElementById('tceClearFmtBtn');
  const colorBar = document.getElementById('tceColorBar');
  const alignActiveIcon = document.getElementById('tceAlignActiveIcon');
  const lhSel = document.getElementById('tceLineHeight');
  const sbInput = document.getElementById('tceSpaceBefore');
  const saInput = document.getElementById('tceSpaceAfter');
  const indInput = document.getElementById('tceIndentLeft');
  const alignBtns = Array.from(app.querySelectorAll('[data-tce-align]'));
  const applyFontGlobalBtn = document.getElementById('tceApplyFontGlobalBtn');
  const applySpacingGlobalBtn = document.getElementById('tceApplySpacingGlobalBtn');
  const tableMenuEl = document.getElementById('tceTableMenu');
  const tableGridPicker = document.getElementById('tceTableGridPicker');
  const tableGridLabel = document.getElementById('tceTableGridLabel');
  const insertTwoColBtn = document.getElementById('tceInsertTwoColBtn');
  const insertHrBtn = document.getElementById('tceInsertHrBtn');
  const findBtn = document.getElementById('tceFindBtn');
  const findBar = document.getElementById('tceFindBar');
  const findInput = document.getElementById('tceFindInput');
  const replaceInput = document.getElementById('tceReplaceInput');
  const findCountEl = document.getElementById('tceFindCount');
  const ctxMenuEl = document.getElementById('tceContextMenu');
  const wordCountEl = document.getElementById('tceWordCount');
  const pageSetupBtn = document.getElementById('tcePageSetupBtn');
  const pageSummaryEl = document.getElementById('tcePageSummary');
  const useKopToggle = document.getElementById('tceUseKopToggle');
  const activeTargetEl = document.getElementById('tceActiveTarget');
  const saveBtn = document.getElementById('tceSaveBtn');
  const tokenSearch = document.getElementById('tceTokenSearch');
  const aiBtn = document.getElementById('tceAiSuggestBtn');
  const metaBtn = document.getElementById('tceMetaBtn');
  const ZOOM_KEY = 'esar_tce_zoom_mode';
  let zoomMode = 'auto';
  try {
    const savedZ = localStorage.getItem(ZOOM_KEY);
    if (savedZ && (savedZ === 'auto' || !Number.isNaN(parseFloat(savedZ)))) zoomMode = savedZ;
  } catch (e) {}
  let wordCountTimer = null;

  function toast(msg, type, title) {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, type || 'info', title || '');
    }
  }

  function h(tag, attrs, children) {
    const node = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        const v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'className') node.className = String(v);
        else if (k === 'style') node.setAttribute('style', String(v));
        else if (k === 'dataset' && typeof v === 'object') {
          Object.keys(v).forEach(function (dk) { node.dataset[dk] = String(v[dk]); });
        } else if (k === 'text') node.textContent = String(v);
        else node.setAttribute(k, v === true ? '' : String(v));
      });
    }
    if (children) {
      (Array.isArray(children) ? children : [children]).forEach(function (c) {
        if (c === null || c === undefined || c === false) return;
        node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
      });
    }
    return node;
  }

  function isStructural(block) {
    if (!block) return false;
    const t = String(block.type || '').toLowerCase();
    if (t === 'kop' || t === 'tanda_tangan' || t === 'foto_grid') return true;
    if (t === 'data_table') {
      const src = String(block.source || '').toLowerCase();
      return src !== '' && src !== 'static';
    }
    return false;
  }

  function cssFontStack(name) {
    const safe = escStr(name || 'Arial').replace(/['"\\;{}]/g, '').trim() || 'Arial';
    return FONT_STACKS[safe] || ("'" + safe + "', Arial, sans-serif");
  }

  function paperDims() {
    const isF4 = String(pageStyle.paper_size || 'A4').toUpperCase() === 'F4';
    const isLand = pageStyle.orientation === 'landscape';
    const w = isF4 ? 215 : 210;
    const hMm = isF4 ? 330 : 297;
    return isLand ? { w: hMm, h: w } : { w: w, h: hMm };
  }

  function snapshot() {
    return JSON.stringify({ blocks: blocks, pageStyle: pageStyle, useKop: useKop });
  }

  let lastCommittedSnap = snapshot();

  function pushUndo(immediate) {
    const commit = function () {
      const cur = snapshot();
      if (cur === lastCommittedSnap) return;
      undoStack.push(lastCommittedSnap);
      if (undoStack.length > MAX_HISTORY) undoStack.shift();
      redoStack.length = 0;
      lastCommittedSnap = cur;
      updateHistoryBtns();
    };
    if (historyTimer) {
      clearTimeout(historyTimer);
      historyTimer = null;
    }
    if (immediate) {
      commit();
    } else {
      historyTimer = setTimeout(commit, 400);
    }
  }

  function markDirty(immediateUndo) {
    isDirty = true;
    if (unsavedBadge) unsavedBadge.classList.remove('hidden');
    pushUndo(Boolean(immediateUndo));
    if (!isAutoPaginating) {
      scheduleAutoPaginate(immediateUndo ? 120 : 450);
    }
  }

  function updateHistoryBtns() {
    if (undoBtn) undoBtn.disabled = undoStack.length === 0;
    if (redoBtn) redoBtn.disabled = redoStack.length === 0;
  }

  function applyHistorySnap(snapStr) {
    try {
      const s = JSON.parse(snapStr);
      blocks = Array.isArray(s.blocks) ? s.blocks : blocks;
      pageStyle = s.pageStyle || pageStyle;
      useKop = Boolean(s.useKop);
      lastCommittedSnap = snapStr;
      isDirty = true;
      if (unsavedBadge) unsavedBadge.classList.remove('hidden');
      if (useKopToggle) useKopToggle.checked = useKop;
      syncPageToolbar();
      renderAll();
      autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
      updateHistoryBtns();
    } catch (e) {}
  }

  function subTokens(text) {
    const s = escStr(text);
    if (mode !== 'preview' || s.indexOf('{{') === -1) return s;
    return s.replace(/\{\{([^}]+)\}\}/g, function (_, k) {
      const key = String(k || '').trim().toLowerCase();
      if (Object.prototype.hasOwnProperty.call(SAMPLE_TOKENS, key) && SAMPLE_TOKENS[key] !== '') {
        return SAMPLE_TOKENS[key];
      }
      if (key === 'label_termin_spasi' || key === 'label_termin_upper_spasi') return '';
      return '-';
    });
  }

  function appendMultilineText(container, text) {
    const lines = escStr(text).split('\n');
    lines.forEach(function (ln, i) {
      if (i > 0) container.appendChild(document.createElement('br'));
      if (ln !== '') container.appendChild(document.createTextNode(ln));
    });
  }

  function appendPreviewMarkdown(container, rawText) {
    const text = subTokens(rawText);
    const parts = text.split(/(\*\*.+?\*\*)/g);
    parts.forEach(function (p) {
      if (!p) return;
      if (p.length > 4 && p.startsWith('**') && p.endsWith('**')) {
        const s = document.createElement('strong');
        appendMultilineText(s, p.slice(2, -2));
        container.appendChild(s);
      } else {
        appendMultilineText(container, p);
      }
    });
  }

  function sanitizeHex(raw) {
    if (!raw) return null;
    let s = String(raw).trim().toUpperCase();
    const rgbMatch = /^RGB\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)$/i.exec(s);
    if (rgbMatch) {
      const toH = function (v) { return Math.max(0, Math.min(255, parseInt(v, 10))).toString(16).padStart(2, '0').toUpperCase(); };
      s = '#' + toH(rgbMatch[1]) + toH(rgbMatch[2]) + toH(rgbMatch[3]);
    } else if (/^#[0-9A-F]{3}$/.test(s)) {
      s = '#' + s[1] + s[1] + s[2] + s[2] + s[3] + s[3];
    } else if (!/^#[0-9A-F]{6}$/.test(s)) {
      return null;
    }
    return s === '#000000' ? null : s;
  }

  function mergeRuns(runs) {
    const out = [];
    (runs || []).forEach(function (r) {
      if (!r || !r.text) return;
      const norm = {
        text: String(r.text),
        bold: Boolean(r.bold),
        italic: Boolean(r.italic),
        underline: Boolean(r.underline),
      };
      if (r.strike) norm.strike = true;
      if (r.sup) norm.sup = true;
      else if (r.sub) norm.sub = true;
      const hx = sanitizeHex(r.color);
      if (hx) norm.color = hx;
      if (r.font) norm.font = String(r.font);
      if (r.size_pt) norm.size_pt = Number(r.size_pt);
      if (out.length > 0) {
        const prev = out[out.length - 1];
        if (
          prev.bold === norm.bold &&
          prev.italic === norm.italic &&
          prev.underline === norm.underline &&
          Boolean(prev.strike) === Boolean(norm.strike) &&
          Boolean(prev.sup) === Boolean(norm.sup) &&
          Boolean(prev.sub) === Boolean(norm.sub) &&
          (prev.color || null) === (norm.color || null) &&
          (prev.font || null) === (norm.font || null) &&
          (prev.size_pt || null) === (norm.size_pt || null)
        ) {
          prev.text += norm.text;
          return;
        }
      }
      out.push(norm);
    });
    return out;
  }

  function populateRunsIntoEl(el, runs) {
    el.replaceChildren();
    const docFont = String(pageStyle.font_family || 'Arial').toLowerCase();
    const docSize = Number(pageStyle.font_size_pt || 11);
    (runs || []).forEach(function (r) {
      const txt = mode === 'preview' ? subTokens(r.text || '') : escStr(r.text || '');
      if (txt === '') return;
      let node = document.createDocumentFragment();
      appendMultilineText(node, txt);
      const hx = sanitizeHex(r.color);
      const hasDiffFont = r.font && r.font.toLowerCase() !== docFont;
      const hasDiffSize = r.size_pt && Math.abs(r.size_pt - docSize) > 0.05;
      const needsWrap = r.bold || r.italic || r.underline || r.strike || r.sup || r.sub || hx || hasDiffFont || hasDiffSize;
      if (!needsWrap) {
        el.appendChild(node);
        return;
      }
      let cur = node;
      if (r.sub) {
        const sb = document.createElement('sub');
        sb.appendChild(cur);
        cur = sb;
      } else if (r.sup) {
        const sp = document.createElement('sup');
        sp.appendChild(cur);
        cur = sp;
      }
      if (r.strike) {
        const st = document.createElement('s');
        st.appendChild(cur);
        cur = st;
      }
      if (r.underline) {
        const u = document.createElement('u');
        u.appendChild(cur);
        cur = u;
      }
      if (r.italic) {
        const em = document.createElement('em');
        em.appendChild(cur);
        cur = em;
      }
      if (r.bold) {
        const b = document.createElement('strong');
        b.appendChild(cur);
        cur = b;
      }
      if (hasDiffFont || hasDiffSize || hx) {
        const sp = document.createElement('span');
        if (hasDiffFont) {
          sp.dataset.runFont = r.font;
          sp.style.fontFamily = cssFontStack(r.font);
        }
        if (hasDiffSize) {
          sp.dataset.runSize = String(r.size_pt);
          sp.style.fontSize = r.size_pt + 'pt';
        }
        if (hx) {
          sp.dataset.runColor = hx;
          sp.style.color = hx;
        }
        sp.appendChild(cur);
        cur = sp;
      }
      el.appendChild(cur);
    });
  }

  function extractRunsFromDom(root) {
    const out = [];
    const walk = function (node, fmt) {
      if (node.nodeType === 3) {
        const t = (node.nodeValue || '').replace(/\u00A0/g, ' ');
        if (t !== '') {
          const entry = { text: t, bold: fmt.bold, italic: fmt.italic, underline: fmt.underline };
          if (fmt.strike) entry.strike = true;
          if (fmt.sup) entry.sup = true;
          else if (fmt.sub) entry.sub = true;
          if (fmt.color) entry.color = fmt.color;
          if (fmt.font) entry.font = fmt.font;
          if (fmt.size_pt) entry.size_pt = fmt.size_pt;
          out.push(entry);
        }
        return;
      }
      if (node.nodeType !== 1) return;
      const tag = node.tagName.toUpperCase();
      if (tag === 'BR') {
        out.push({ text: '\n', bold: fmt.bold, italic: fmt.italic, underline: fmt.underline });
        return;
      }
      const next = Object.assign({}, fmt);
      if (tag === 'B' || tag === 'STRONG') next.bold = true;
      if (tag === 'I' || tag === 'EM') next.italic = true;
      if (tag === 'U') next.underline = true;
      if (tag === 'S' || tag === 'STRIKE' || tag === 'DEL') next.strike = true;
      if (tag === 'SUP') { next.sup = true; next.sub = false; }
      if (tag === 'SUB') { next.sub = true; next.sup = false; }
      if (node.style) {
        const fw = node.style.fontWeight;
        if (fw === 'bold' || parseInt(fw, 10) >= 600) next.bold = true;
        else if (fw === 'normal' || fw === '400') next.bold = false;
        if (node.style.fontStyle === 'italic') next.italic = true;
        else if (node.style.fontStyle === 'normal') next.italic = false;
        const td = String(node.style.textDecoration || node.style.textDecorationLine || '');
        if (td.indexOf('underline') !== -1) next.underline = true;
        if (td.indexOf('line-through') !== -1) next.strike = true;
        if (node.style.color && (!node.dataset || !node.dataset.runColor)) {
          const hxStyle = sanitizeHex(node.style.color);
          if (hxStyle) next.color = hxStyle;
        }
      }
      if (node.dataset && node.dataset.runFont) next.font = node.dataset.runFont;
      if (node.dataset && node.dataset.runSize) {
        const sv = parseFloat(node.dataset.runSize);
        if (Number.isFinite(sv)) next.size_pt = sv;
      }
      if (node.dataset && node.dataset.runColor) {
        const hx = sanitizeHex(node.dataset.runColor);
        if (hx) next.color = hx;
      }
      const isBlock = (tag === 'DIV' || tag === 'P') && node !== root;
      if (isBlock && out.length > 0) {
        const lastTxt = out[out.length - 1].text;
        if (!lastTxt.endsWith('\n')) {
          out.push({ text: '\n', bold: fmt.bold, italic: fmt.italic, underline: fmt.underline });
        }
      }
      Array.from(node.childNodes).forEach(function (ch) { walk(ch, next); });
    };
    walk(root, { bold: false, italic: false, underline: false, strike: false, sup: false, sub: false, color: null, font: null, size_pt: null });
    // Trim trailing lone newline inserted by browsers
    while (out.length > 0 && out[out.length - 1].text === '\n') out.pop();
    return mergeRuns(out);
  }

  function makePlainEditable(tag, value, onUpdate, opts) {
    const o = opts || {};
    const node = document.createElement(tag);
    if (o.className) node.className = o.className;
    if (o.style) node.setAttribute('style', o.style);
    if (o.label) node.dataset.tceLabel = o.label;
    if (mode === 'preview') {
      appendPreviewMarkdown(node, value);
      return node;
    }
    node.contentEditable = supportsPlaintext() ? 'plaintext-only' : 'true';
    node.setAttribute('spellcheck', 'false');
    appendMultilineText(node, value);
    node.addEventListener('paste', handlePlainPaste);
    node.addEventListener('input', function () {
      const val = node.innerText.replace(/\u00A0/g, ' ').replace(/\r\n?/g, '\n');
      onUpdate(o.singleLine ? val.replace(/\n+/g, ' ') : val.replace(/\n$/, ''));
      markDirty(false);
      if (!node.classList.contains('tce-sheet-catchword')) {
        refreshCatchwordsInPlace();
      }
    });
    node.addEventListener('focus', function () {
      lastEditableEl = node;
      if (typeof o.onFocus === 'function') o.onFocus(node);
      if (activeTargetEl) activeTargetEl.textContent = o.label || 'Sedang menyunting';
      syncRulerHandles();
    });
    node.addEventListener('keydown', function (ev) {
      if (ev.key === 'Tab') {
        handleWordTabKey(ev, node);
        return;
      }
      if (o.singleLine && ev.key === 'Enter') {
        ev.preventDefault();
        node.blur();
      }
    });
    return node;
  }

  function readParaIndents(para) {
    if (!para || typeof para !== 'object') {
      return { left: 0, right: 0, first: 0 };
    }
    const left = Math.max(0, Number(para.indent_left_cm !== undefined ? para.indent_left_cm : (para.indent_cm || 0)));
    const right = Math.max(0, Number(para.indent_right_cm || 0));
    const hang = Math.max(0, Number(para.hanging_cm || 0));
    const first = hang > 0 ? -hang : Number(para.first_line_cm || 0);
    return {
      left: Number.isFinite(left) ? left : 0,
      right: Number.isFinite(right) ? right : 0,
      first: Number.isFinite(first) ? first : 0,
    };
  }

  function writeParaIndents(para, left, right, firstRel) {
    if (!para || typeof para !== 'object') return;
    const lClamped = Math.round(Math.max(0, Math.min(10, left)) * 100) / 100;
    const rClamped = Math.round(Math.max(0, Math.min(10, right)) * 100) / 100;
    const fClamped = Math.round(Math.max(-lClamped, Math.min(8, firstRel)) * 100) / 100;
    para.indent_left_cm = lClamped;
    para.indent_right_cm = rClamped;
    if (para.type === 'paragraf') {
      para.indent_cm = lClamped;
    }
    if (fClamped < -0.001) {
      para.hanging_cm = Math.round(Math.abs(fClamped) * 100) / 100;
      para.first_line_cm = 0;
    } else {
      para.hanging_cm = 0;
      para.first_line_cm = fClamped;
    }
  }

  function applyLiveParaIndentDom(el, para) {
    if (!el || !para) return;
    const ind = readParaIndents(para);
    el.style.paddingLeft = ind.left > 0 ? ind.left + 'cm' : '';
    el.style.paddingRight = ind.right > 0 ? ind.right + 'cm' : '';
    el.style.textIndent = Math.abs(ind.first) > 0.001 ? ind.first + 'cm' : '';
  }

  function handleWordTabKey(ev, el) {
    ev.preventDefault();
    ev.stopPropagation();
    if (mode === 'preview') return;

    const sel = window.getSelection ? window.getSelection() : null;
    const hasSelection = Boolean(sel && sel.rangeCount > 0 && !sel.getRangeAt(0).collapsed);

    if (hasSelection && selectedParaRef) {
      const ind = readParaIndents(selectedParaRef);
      const delta = ev.shiftKey ? -1.27 : 1.27;
      writeParaIndents(selectedParaRef, ind.left + delta, ind.right, ind.first);
      applyLiveParaIndentDom(selectedParaEl || el, selectedParaRef);
      syncBlockToolbar(selectedParaRef);
      syncRulerHandles();
      markDirty(true);
      return;
    }

    if (ev.shiftKey) {
      if (sel && sel.rangeCount > 0) {
        const range = sel.getRangeAt(0);
        const sc = range.startContainer;
        const so = range.startOffset;
        if (sc.nodeType === 3 && so > 0 && (sc.nodeValue || '').charAt(so - 1) === '\t') {
          range.setStart(sc, so - 1);
          range.setEnd(sc, so);
          range.deleteContents();
          sel.removeAllRanges();
          sel.addRange(range);
          el.dispatchEvent(new Event('input', { bubbles: true }));
          return;
        }
      }
      if (selectedParaRef) {
        const ind = readParaIndents(selectedParaRef);
        if (ind.left > 0.001) {
          writeParaIndents(selectedParaRef, Math.max(0, ind.left - 1.27), ind.right, ind.first);
        } else if (ind.first > 0.001) {
          writeParaIndents(selectedParaRef, ind.left, ind.right, 0);
        } else {
          return;
        }
        applyLiveParaIndentDom(selectedParaEl || el, selectedParaRef);
        syncBlockToolbar(selectedParaRef);
        syncRulerHandles();
        markDirty(true);
      }
      return;
    }

    insertTextAtSelection('\t');
    el.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function supportsPlaintext() {
    if (supportsPlaintext._cached !== undefined) return supportsPlaintext._cached;
    try {
      const d = document.createElement('div');
      d.contentEditable = 'plaintext-only';
      supportsPlaintext._cached = d.contentEditable === 'plaintext-only';
    } catch (e) {
      supportsPlaintext._cached = false;
    }
    return supportsPlaintext._cached;
  }

  function handlePlainPaste(ev) {
    const dt = ev.clipboardData || window.clipboardData;
    if (!dt) return;
    const text = dt.getData('text/plain');
    ev.preventDefault();
    insertTextAtSelection(text.replace(/\r\n?/g, '\n'));
    ev.target.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function insertTextAtSelection(text) {
    const sel = window.getSelection ? window.getSelection() : null;
    if (sel && sel.rangeCount > 0) {
      const range = sel.getRangeAt(0);
      range.deleteContents();
      const tn = document.createTextNode(text);
      range.insertNode(tn);
      range.setStartAfter(tn);
      range.setEndAfter(tn);
      sel.removeAllRanges();
      sel.addRange(range);
      lastRange = range.cloneRange();
      return;
    }
    if (typeof document.execCommand === 'function') {
      document.execCommand('insertText', false, text);
    }
  }

  function getCaretTextOffset(root, range) {
    try {
      const pre = range.cloneRange();
      pre.selectNodeContents(root);
      pre.setEnd(range.startContainer, range.startOffset);
      return pre.toString().length;
    } catch (e) {
      return 0;
    }
  }

  function setCaretInEditable(el, charOffset) {
    if (!el) return;
    el.focus();
    const sel = window.getSelection ? window.getSelection() : null;
    if (!sel) return;
    const range = document.createRange();
    let rem = Math.max(0, Number(charOffset) || 0);
    let placed = false;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    let n = walker.nextNode();
    while (n) {
      const len = (n.nodeValue || '').length;
      if (rem <= len) {
        range.setStart(n, rem);
        range.collapse(true);
        placed = true;
        break;
      }
      rem -= len;
      n = walker.nextNode();
    }
    if (!placed) {
      range.selectNodeContents(el);
      range.collapse(false);
    }
    sel.removeAllRanges();
    sel.addRange(range);
    lastRange = range.cloneRange();
    lastEditableEl = el;
  }

  function placeCaretAtEnd(el) {
    if (!el) return;
    setCaretInEditable(el, (el.textContent || '').length);
  }

  function totalRunsLength(runs) {
    return (runs || []).reduce(function (acc, r) { return acc + String((r && r.text) || '').length; }, 0);
  }

  function splitRunsAtOffset(runs, offset) {
    const before = [];
    const after = [];
    let pos = 0;
    (runs || []).forEach(function (r) {
      if (!r || !r.text) return;
      const t = String(r.text);
      const end = pos + t.length;
      if (end <= offset) {
        before.push(Object.assign({}, r));
      } else if (pos >= offset) {
        after.push(Object.assign({}, r));
      } else {
        const cut = offset - pos;
        if (cut > 0) before.push(Object.assign({}, r, { text: t.slice(0, cut) }));
        if (cut < t.length) after.push(Object.assign({}, r, { text: t.slice(cut) }));
      }
      pos = end;
    });
    return { before: mergeRuns(before), after: mergeRuns(after) };
  }

  function nextAutoListMarker(marker) {
    const m = String(marker || '').trim();
    if (!m) return '';
    if (m === '•' || m === '-' || m === '▪') return m;
    const nm = /^(\d+)([.)])$/.exec(m);
    if (nm) return (parseInt(nm[1], 10) + 1) + nm[2];
    const am = /^([a-z])([.)])$/i.exec(m);
    if (am) {
      const ch = am[1];
      const base = ch === ch.toUpperCase() ? 65 : 97;
      return String.fromCharCode(base + ((ch.charCodeAt(0) - base + 1) % 26)) + am[2];
    }
    return '';
  }

  function focusBlockEditable(blockIdx, offset) {
    if (!sheetsWrap) return;
    const blkEl = sheetsWrap.querySelector('.tce-block[data-block-idx="' + blockIdx + '"]');
    const ed = blkEl ? blkEl.querySelector('[data-rich-editable="1"]') : null;
    if (ed) setCaretInEditable(ed, offset);
  }

  function focusTableCellEditable(blockIdx, r, c, paraIdx, offset) {
    if (!sheetsWrap) return;
    const blkEl = sheetsWrap.querySelector('.tce-block[data-block-idx="' + blockIdx + '"]');
    const td = blkEl ? blkEl.querySelector('td[data-wtm-r="' + r + '"][data-wtm-c="' + c + '"]') : null;
    if (!td) return;
    const eds = td.querySelectorAll('[data-rich-editable="1"]');
    const ed = eds[paraIdx] || eds[eds.length - 1] || null;
    if (ed) setCaretInEditable(ed, offset);
  }

  function makeRichParagraphEl(paraObj, label, blockIdx, insideCell, cellRef, paraIdxInCell) {
    const align = ['left', 'center', 'right', 'justify'].indexOf(paraObj.align) !== -1 ? paraObj.align : 'left';
    const sb = Math.max(0, Number(paraObj.space_before_pt || 0));
    const sa = Math.max(0, Number(paraObj.space_after_pt || 0));
    const indL = Math.max(0, Number(paraObj.indent_left_cm || 0));
    const indR = Math.max(0, Number(paraObj.indent_right_cm || 0));
    const hang = Math.max(0, Number(paraObj.hanging_cm || 0));
    const first = Number(paraObj.first_line_cm || 0);
    const lh = paraObj.line_height_pt ? (paraObj.line_height_pt + 'pt') : (paraObj.line_height ? String(paraObj.line_height) : 'inherit');

    const pCss = 'margin:' + sb + 'pt 0 ' + sa + 'pt 0;text-align:' + align + ';line-height:' + lh + ';'
      + (indR > 0 ? 'padding-right:' + indR + 'cm;' : '');

    const editable = document.createElement('div');
    editable.dataset.richEditable = '1';
    editable.dataset.tceLabel = label || 'Paragraf';
    if (insideCell && typeof paraIdxInCell === 'number') {
      editable.dataset.paraIdx = String(paraIdxInCell);
    }
    if (mode !== 'preview') {
      editable.contentEditable = 'true';
      editable.setAttribute('spellcheck', 'false');
      editable.addEventListener('paste', handlePlainPaste);
      editable.addEventListener('input', function () {
        paraObj.runs = extractRunsFromDom(editable);
        markDirty(false);
        scheduleWordCount();
        refreshCatchwordsInPlace();
      });
      editable.addEventListener('focus', function () {
        lastEditableEl = editable;
        selectedBlockIdx = blockIdx;
        selectedParaRef = paraObj;
        selectedParaEl = editable;
        syncBlockToolbar(paraObj);
        highlightSelectedBlock();
        syncRulerHandles();
        syncToolbarFromCaret();
        if (activeTargetEl) activeTargetEl.textContent = label || 'Paragraf';
      });
      editable.addEventListener('keydown', function (ev) {
        if (ev.key === 'Tab') {
          if (!insideCell || ev.ctrlKey || ev.metaKey || ev.altKey) {
            handleWordTabKey(ev, editable);
          }
          return;
        }
        if (ev.key === 'Enter' && !ev.shiftKey && !ev.ctrlKey && !ev.metaKey && !ev.altKey) {
          ev.preventDefault();
          paraObj.runs = extractRunsFromDom(editable);
          const sel = window.getSelection ? window.getSelection() : null;
          const offset = (sel && sel.rangeCount > 0 && editable.contains(sel.getRangeAt(0).startContainer))
            ? getCaretTextOffset(editable, sel.getRangeAt(0))
            : totalRunsLength(paraObj.runs);
          const parts = splitRunsAtOffset(paraObj.runs, offset);
          const curEmpty = totalRunsLength(paraObj.runs) === 0;

          if (paraObj.list_marker && curEmpty) {
            delete paraObj.list_marker;
            delete paraObj.hanging_cm;
            paraObj.indent_left_cm = 0;
            markDirty(true);
            renderAll();
            if (insideCell && cellRef) {
              const tdMatch = /Sel \((\d+),(\d+)\)/.exec(label || '');
              if (tdMatch) focusTableCellEditable(blockIdx, Number(tdMatch[1]) - 1, Number(tdMatch[2]) - 1, paraIdxInCell || 0, 0);
            } else {
              focusBlockEditable(blockIdx, 0);
            }
            return;
          }

          paraObj.runs = parts.before;
          const nextPara = {
            runs: parts.after,
            align: paraObj.align || 'left',
            space_before_pt: 0,
            space_after_pt: Number(paraObj.space_after_pt || 0),
          };
          if (paraObj.line_height) nextPara.line_height = paraObj.line_height;
          if (paraObj.indent_left_cm) nextPara.indent_left_cm = paraObj.indent_left_cm;
          if (paraObj.indent_right_cm) nextPara.indent_right_cm = paraObj.indent_right_cm;
          if (paraObj.hanging_cm) nextPara.hanging_cm = paraObj.hanging_cm;
          const nm = nextAutoListMarker(paraObj.list_marker);
          if (nm) nextPara.list_marker = nm;

          if (insideCell && cellRef && Array.isArray(cellRef.paragraphs)) {
            const pPos = (typeof paraIdxInCell === 'number' ? paraIdxInCell : cellRef.paragraphs.indexOf(paraObj)) + 1;
            cellRef.paragraphs.splice(pPos, 0, nextPara);
            markDirty(true);
            renderAll();
            const tdMatch = /Sel \((\d+),(\d+)\)/.exec(label || '');
            if (tdMatch) focusTableCellEditable(blockIdx, Number(tdMatch[1]) - 1, Number(tdMatch[2]) - 1, pPos, 0);
          } else {
            const newBlk = Object.assign({
              id: 'p_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5),
              type: 'rich_paragraph',
            }, nextPara);
            blocks.splice(blockIdx + 1, 0, newBlk);
            selectedBlockIdx = blockIdx + 1;
            markDirty(true);
            renderAll();
            focusBlockEditable(blockIdx + 1, 0);
          }
          return;
        }
        if (ev.key === 'Backspace' && !ev.ctrlKey && !ev.metaKey && !ev.altKey) {
          const sel = window.getSelection ? window.getSelection() : null;
          if (!sel || sel.rangeCount === 0 || !sel.getRangeAt(0).collapsed) return;
          if (!editable.contains(sel.getRangeAt(0).startContainer)) return;
          if (getCaretTextOffset(editable, sel.getRangeAt(0)) !== 0) return;

          if (paraObj.list_marker) {
            ev.preventDefault();
            delete paraObj.list_marker;
            delete paraObj.hanging_cm;
            paraObj.indent_left_cm = 0;
            markDirty(true);
            renderAll();
            if (insideCell && cellRef) {
              const tdMatch = /Sel \((\d+),(\d+)\)/.exec(label || '');
              if (tdMatch) focusTableCellEditable(blockIdx, Number(tdMatch[1]) - 1, Number(tdMatch[2]) - 1, paraIdxInCell || 0, 0);
            } else {
              focusBlockEditable(blockIdx, 0);
            }
            return;
          }

          if (insideCell && cellRef && Array.isArray(cellRef.paragraphs) && paraIdxInCell > 0) {
            ev.preventDefault();
            paraObj.runs = extractRunsFromDom(editable);
            const prevP = cellRef.paragraphs[paraIdxInCell - 1];
            const joinOff = totalRunsLength(prevP.runs);
            prevP.runs = mergeRuns((prevP.runs || []).concat(paraObj.runs || []));
            cellRef.paragraphs.splice(paraIdxInCell, 1);
            markDirty(true);
            renderAll();
            const tdMatch = /Sel \((\d+),(\d+)\)/.exec(label || '');
            if (tdMatch) focusTableCellEditable(blockIdx, Number(tdMatch[1]) - 1, Number(tdMatch[2]) - 1, paraIdxInCell - 1, joinOff);
            return;
          }

          if (!insideCell && blockIdx > 0 && blocks[blockIdx - 1] && blocks[blockIdx - 1].type === 'rich_paragraph') {
            ev.preventDefault();
            paraObj.runs = extractRunsFromDom(editable);
            const prevB = blocks[blockIdx - 1];
            const joinOff = totalRunsLength(prevB.runs);
            prevB.runs = mergeRuns((prevB.runs || []).concat(paraObj.runs || []));
            blocks.splice(blockIdx, 1);
            selectedBlockIdx = blockIdx - 1;
            markDirty(true);
            renderAll();
            focusBlockEditable(blockIdx - 1, joinOff);
          }
        }
      });
    }
    populateRunsIntoEl(editable, paraObj.runs || []);
    paraDomMap.set(paraObj, editable);
    if (insideCell && (!paraObj.runs || paraObj.runs.length === 0)) {
      editable.style.minHeight = '1em';
    }

    const marker = escStr(paraObj.list_marker || '').trim();
    if (marker !== '') {
      const wrapCss = pCss + 'display:flex;align-items:flex-start;' + (Math.max(0, indL - hang) > 0 ? 'padding-left:' + Math.max(0, indL - hang) + 'cm;' : '');
      const markerW = Math.max(0.55, hang > 0 ? hang : 0.65);
      const markerEl = makePlainEditable('span', marker, function (v) { paraObj.list_marker = v.trim(); }, {
        style: 'min-width:' + markerW + 'cm;flex-shrink:0;padding-right:4px;',
        label: 'Penomoran / Marker',
        singleLine: true,
        onFocus: function () {
          selectedBlockIdx = blockIdx;
          selectedParaRef = paraObj;
          highlightSelectedBlock();
        },
      });
      const wrap = h('div', { style: wrapCss }, [
        markerEl,
        editable,
      ]);
      editable.style.flex = '1';
      editable.style.minWidth = '0';
      return wrap;
    }

    let finalCss = pCss + (indL > 0 ? 'padding-left:' + indL + 'cm;' : '');
    if (hang > 0) finalCss += 'text-indent:-' + hang + 'cm;';
    else if (Math.abs(first) > 0.001) finalCss += 'text-indent:' + first + 'cm;';
    editable.setAttribute('style', finalCss);
    return editable;
  }

  function wrapBlock(block, idx, contentEl) {
    const locked = isStructural(block);
    const wrap = h('div', {
      className: 'tce-block' + (idx === selectedBlockIdx ? ' is-selected' : ''),
      dataset: { blockIdx: String(idx) },
    });
    wrap.addEventListener('mousedown', function () {
      if (mode === 'preview') return;
      selectedBlockIdx = idx;
      if (block.type === 'rich_paragraph' || block.type === 'paragraf') {
        selectedParaRef = block;
        syncBlockToolbar(block);
      }
      highlightSelectedBlock();
    });

    if (mode !== 'preview') {
      const bar = h('div', { className: 'tce-block-bar' });
      bar.appendChild(h('span', { style: 'padding:0 5px;color:#94a3b8;', text: block.type }));
      if (!locked) {
        bar.appendChild(h('button', { type: 'button', title: 'Pindah ke atas', text: '↑' }));
        bar.lastChild.addEventListener('click', function (ev) {
          ev.stopPropagation();
          if (idx > 0) {
            const tmp = blocks[idx - 1];
            blocks[idx - 1] = blocks[idx];
            blocks[idx] = tmp;
            selectedBlockIdx = idx - 1;
            markDirty(true);
            renderAll();
          }
        });
        bar.appendChild(h('button', { type: 'button', title: 'Pindah ke bawah', text: '↓' }));
        bar.lastChild.addEventListener('click', function (ev) {
          ev.stopPropagation();
          if (idx < blocks.length - 1) {
            const tmp = blocks[idx + 1];
            blocks[idx + 1] = blocks[idx];
            blocks[idx] = tmp;
            selectedBlockIdx = idx + 1;
            markDirty(true);
            renderAll();
          }
        });
        bar.appendChild(h('button', { type: 'button', title: 'Tambah paragraf di bawah', text: '+P' }));
        bar.lastChild.addEventListener('click', function (ev) {
          ev.stopPropagation();
          insertBlockAt(idx + 1, 'rich_paragraph');
        });
        const del = h('button', { type: 'button', className: 'is-danger', title: 'Hapus blok', text: '×' });
        del.addEventListener('click', function (ev) {
          ev.stopPropagation();
          blocks.splice(idx, 1);
          selectedBlockIdx = -1;
          markDirty(true);
          renderAll();
        });
        bar.appendChild(del);
      } else {
        bar.appendChild(h('span', { style: 'padding:0 4px;color:#fbbf24;', text: '🔒' }));
      }
      wrap.appendChild(bar);
    }

    wrap.appendChild(contentEl);
    return wrap;
  }

  function syncTableDock() {
    if (!tableDock) return;
    if (mode === 'preview' || selectedBlockIdx < 0 || !sheetsWrap) {
      tableDock.hidden = true;
      tableDock.replaceChildren();
      return;
    }
    const blkEl = sheetsWrap.querySelector('.tce-block[data-block-idx="' + selectedBlockIdx + '"]');
    const wtmWrap = blkEl ? blkEl.querySelector('.wtm-wrap') : null;
    const bar = wtmWrap && wtmWrap._tceTableBar;
    if (!bar) {
      tableDock.hidden = true;
      tableDock.replaceChildren();
      return;
    }
    if (tableDock.firstChild !== bar) {
      tableDock.replaceChildren(bar);
    }
    if (typeof wtmWrap._tceRefreshTableBar === 'function') {
      wtmWrap._tceRefreshTableBar();
    }
    tableDock.hidden = false;
  }

  function clearCanvasSelection() {
    selectedBlockIdx = -1;
    selectedParaRef = null;
    selectedParaEl = null;
    lastEditableEl = null;
    lastRange = null;
    app.querySelectorAll('.tce-block.is-selected').forEach(function (el) { el.classList.remove('is-selected'); });
    app.querySelectorAll('td.is-cell-selected').forEach(function (td) { td.classList.remove('is-cell-selected'); });
    const ae = document.activeElement;
    if (ae && typeof ae.blur === 'function' && ae.closest && ae.closest('.tce-sheet')) {
      ae.blur();
    }
    if (tableDock) {
      tableDock.hidden = true;
      tableDock.replaceChildren();
    }
    closeAllPopovers();
    hideContextMenu();
    if (activeTargetEl) activeTargetEl.textContent = 'Klik teks di kertas untuk menyunting — klik area luar untuk melepas blok';
    syncPageToolbar();
    syncToolbarFormatActiveState({});
  }

  function highlightSelectedBlock() {
    app.querySelectorAll('.tce-block').forEach(function (el) {
      const isSel = Number(el.dataset.blockIdx) === selectedBlockIdx;
      el.classList.toggle('is-selected', isSel);
      if (!isSel) {
        el.querySelectorAll('td.is-cell-selected').forEach(function (td) {
          td.classList.remove('is-cell-selected');
        });
      }
    });
    syncTableDock();
    syncTableMenu();
  }

  function renderBlockContent(block, idx) {
    const type = String(block.type || '');
    const selectThis = function () {
      selectedBlockIdx = idx;
      if (type === 'rich_paragraph' || type === 'paragraf') {
        selectedParaRef = block;
        syncBlockToolbar(block);
      }
      highlightSelectedBlock();
    };

    if (type === 'hr_line') {
      return h('hr', { className: 'tce-hr-line' });
    }

    if (type === 'kop') {
      const kWrap = h('div', { style: 'position:relative;' });
      if (mode !== 'preview') {
        kWrap.appendChild(h('div', {
          className: 'tce-kop-badge-wrap no-print',
          style: 'position:absolute;top:-18px;right:0;z-index:5;pointer-events:none;',
        }, h('span', { className: 'tce-locked-badge no-print', text: 'KOP Resmi Otomatis (Terkunci)' })));
      }
      if (KOP_HTML) {
        // Trusted server-rendered official Basarnas KOP partial
        const parsed = new DOMParser().parseFromString(KOP_HTML, 'text/html');
        Array.from(parsed.body.childNodes).forEach(function (n) { kWrap.appendChild(document.importNode(n, true)); });
      } else {
        kWrap.appendChild(h('div', { style: 'border-bottom:2px solid #000;padding:8px;text-align:center;font-weight:700;', text: 'KOP SURAT RESMI BASARNAS E-SAR' }));
      }
      return kWrap;
    }

    if (type === 'rich_paragraph') {
      return makeRichParagraphEl(block, 'Paragraf Kaya', idx, false);
    }

    if (type === 'rich_table') {
      if (window.EsarWordTableManager && typeof window.EsarWordTableManager.renderInteractiveTable === 'function') {
        return window.EsarWordTableManager.renderInteractiveTable(block, idx, {
          mode: mode,
          makeRichParagraphEl: makeRichParagraphEl,
          markDirty: markDirty,
          renderAll: renderAll,
          selectBlock: function (bIdx) {
            selectedBlockIdx = bIdx;
            highlightSelectedBlock();
          },
          dismissTableBar: function () {
            clearCanvasSelection();
          },
          placeCaretAtEnd: placeCaretAtEnd,
          focusCell: focusTableCellEditable,
          toast: toast,
        });
      }
      return renderRichTable(block, idx);
    }

    if (type === 'ttd_qr_slot') {
      const indCm = Math.max(0, Number(block.indent_left_cm || 7.25));
      const szCm = Math.max(1.4, Math.min(3.5, Number(block.size_cm || 2.1)));
      const sdId = Number(block.surat_dinas_id || BOOT.surat_dinas_id || 0);
      const wrap = h('div', { style: 'margin:4pt 0;padding-left:' + indCm + 'cm;text-align:' + (block.align || 'left') + ';' });
      if (sdId > 0) {
        const baseApp = String(BOOT.save_url || '').split('?')[0] || 'index.php';
        wrap.appendChild(h('img', {
          src: baseApp + '?action=file_view&scope=surat_dinas_qr&id=' + sdId,
          alt: 'QR Tanda Tangan E-SAR',
          style: 'width:' + szCm + 'cm;height:' + szCm + 'cm;object-fit:contain;display:inline-block;',
        }));
      } else {
        wrap.appendChild(h('div', { style: 'display:inline-flex;align-items:center;justify-content:center;width:' + szCm + 'cm;height:' + szCm + 'cm;border:1px dashed #64748b;font-size:8pt;color:#475569;', text: 'QR E-SAR' }));
      }
      return wrap;
    }

    if (type === 'doc_foto_grid') {
      const sdId = Number(block.surat_dinas_id || BOOT.surat_dinas_id || 0);
      const baseApp = String(BOOT.save_url || '').split('?')[0] || 'index.php';
      const wrap = h('div', { style: 'margin:6pt 0;' });
      if (block.title || mode !== 'preview') {
        wrap.appendChild(makePlainEditable('div', block.title || 'DOKUMENTASI', function (v) { block.title = v; }, { style: 'text-align:center;font-weight:700;font-size:1.05em;', label: 'Judul Dokumentasi', onFocus: selectThis, singleLine: true }));
      }
      if (block.subtitle || mode !== 'preview') {
        wrap.appendChild(makePlainEditable('div', block.subtitle || '', function (v) { block.subtitle = v; }, { style: 'text-align:center;font-weight:700;margin-bottom:8pt;', label: 'Subjudul Dokumentasi', onFocus: selectThis, singleLine: true }));
      }
      const items = Array.isArray(block.items) ? block.items : [];
      if (items.length === 0) {
        wrap.appendChild(h('div', { style: 'border:1px dashed #94a3b8;padding:12pt;text-align:center;color:#475569;', text: 'Belum ada foto dokumentasi.' }));
        return wrap;
      }
      const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:separate;border-spacing:8px;background:transparent;table-layout:fixed;' });
      const tb = h('tbody');
      for (let i = 0; i < items.length; i += 2) {
        const tr = h('tr');
        for (let ci = 0; ci < 2; ci++) {
          const f = items[i + ci];
          if (!f || !f.filename) {
            tr.appendChild(h('td', { style: 'width:50%;border:none;' }));
            continue;
          }
          const td = h('td', { style: 'width:50%;vertical-align:top;border:1px solid #94a3b8;padding:5px;background:transparent;' });
          const imgBox = h('div', { style: 'width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#fff;' });
          imgBox.appendChild(h('img', {
            src: baseApp + '?action=file_view&scope=surat_dinas_foto&id=' + sdId + '&file=' + encodeURIComponent(f.filename),
            alt: f.caption || 'Dokumentasi',
            style: 'max-width:100%;max-height:100%;object-fit:contain;display:block;',
          }));
          td.appendChild(imgBox);
          td.appendChild(makePlainEditable('div', f.caption || '', function (v) { f.caption = v; }, { style: 'margin-top:4px;font-size:0.85em;text-align:center;', label: 'Caption Foto', singleLine: true }));
          tr.appendChild(td);
        }
        tb.appendChild(tr);
      }
      tbl.appendChild(tb);
      wrap.appendChild(tbl);
      return wrap;
    }

    if (type === 'repeater_table') {
      return renderRepeaterPreview(block);
    }

    if (type === 'judul') {
      const wrap = h('div', { style: 'margin:8pt 0 10pt 0;text-align:center;line-height:inherit;' });
      wrap.appendChild(makePlainEditable('div', block.title || '', function (v) { block.title = v; }, { style: 'font-size:1.2em;font-weight:700;', label: 'Judul Utama', onFocus: selectThis, singleLine: true }));
      if (!Array.isArray(block.subtitles)) block.subtitles = [];
      block.subtitles.forEach(function (st, si) {
        wrap.appendChild(makePlainEditable('div', st, function (v) { block.subtitles[si] = v; }, { style: 'font-weight:700;margin-top:2px;', label: 'Subjudul ' + (si + 1), onFocus: selectThis, singleLine: true }));
      });
      if (Object.prototype.hasOwnProperty.call(block, 'nomor_template')) {
        wrap.appendChild(makePlainEditable('div', block.nomor_template || '', function (v) { block.nomor_template = v; }, { style: 'margin-top:3px;', label: 'Nomor Dokumen', onFocus: selectThis, singleLine: true }));
      }
      return wrap;
    }

    if (type === 'kepala_surat') {
      const wrap = h('div', { style: 'margin:6pt 0 10pt 0;' });
      wrap.appendChild(makePlainEditable('div', block.kota_tanggal || '', function (v) { block.kota_tanggal = v; }, { style: 'text-align:right;margin-bottom:4pt;', label: 'Kota & Tanggal', onFocus: selectThis, singleLine: true }));
      const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;' });
      const tb = h('tbody');
      [['Nomor', 'nomor'], ['Sifat', 'sifat'], ['Lampiran', 'lampiran'], ['Hal', 'hal']].forEach(function (pair) {
        tb.appendChild(h('tr', { style: 'vertical-align:top;' }, [
          h('td', { style: 'width:15%;padding:1px 0;border:none;', text: pair[0] }),
          h('td', { style: 'width:3%;padding:1px 0;border:none;', text: ':' }),
          h('td', { style: 'width:82%;padding:1px 0;border:none;' }, makePlainEditable('div', block[pair[1]] || '', function (v) { block[pair[1]] = v; }, { label: 'Kepala: ' + pair[0], onFocus: selectThis, singleLine: pair[1] !== 'hal' })),
        ]));
      });
      tbl.appendChild(tb);
      wrap.appendChild(tbl);
      return wrap;
    }

    if (type === 'tujuan') {
      if (!Array.isArray(block.lines)) block.lines = [];
      const wrap = h('div', { style: 'margin:6pt 0 10pt 0;' });
      block.lines.forEach(function (ln, li) {
        wrap.appendChild(makePlainEditable('div', ln, function (v) { block.lines[li] = v; }, { label: 'Baris Tujuan ' + (li + 1), onFocus: selectThis, singleLine: true }));
      });
      if (mode !== 'preview') {
        const ctrl = h('div', { className: 'tce-inline-ctrl' });
        const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Baris Tujuan' });
        add.addEventListener('click', function () { block.lines.push(''); markDirty(true); renderAll(); });
        ctrl.appendChild(add);
        wrap.appendChild(ctrl);
      }
      return wrap;
    }

    if (type === 'subjudul') {
      return makePlainEditable('div', block.text || '', function (v) { block.text = v; }, { style: 'margin:9pt 0 3pt 0;font-weight:700;text-align:left;', label: 'Subjudul', onFocus: selectThis, singleLine: true });
    }

    if (type === 'pasal') {
      const wrap = h('div', { style: 'margin:10pt 0 4pt 0;text-align:center;' });
      wrap.appendChild(makePlainEditable('div', block.nomor || '', function (v) { block.nomor = v; }, { style: 'font-weight:700;', label: 'Nomor Pasal', onFocus: selectThis, singleLine: true }));
      wrap.appendChild(makePlainEditable('div', block.judul || '', function (v) { block.judul = v; }, { style: 'font-weight:700;', label: 'Judul Pasal', onFocus: selectThis, singleLine: true }));
      return wrap;
    }

    if (type === 'paragraf') {
      const al = ['left', 'center', 'right', 'justify'].indexOf(block.align) !== -1 ? block.align : 'justify';
      const sb = block.space_before_pt !== undefined ? Number(block.space_before_pt) : 3;
      const sa = block.space_after_pt !== undefined ? Number(block.space_after_pt) : 3;
      const ind = readParaIndents(block);
      const css = 'margin:' + sb + 'pt 0 ' + sa + 'pt 0;text-align:' + al + ';'
        + (block.bold ? 'font-weight:700;' : '')
        + (block.italic ? 'font-style:italic;' : '')
        + (block.lineHeight ? 'line-height:' + block.lineHeight + ';' : '')
        + (ind.left > 0 ? 'padding-left:' + ind.left + 'cm;' : '')
        + (ind.right > 0 ? 'padding-right:' + ind.right + 'cm;' : '')
        + (Math.abs(ind.first) > 0.001 ? 'text-indent:' + ind.first + 'cm;' : '');
      return makePlainEditable('p', block.text || '', function (v) { block.text = v; }, {
        style: css,
        label: 'Paragraf',
        onFocus: function (node) {
          selectThis();
          selectedParaEl = node;
        },
      });
    }

    if (type === 'kv_table' || type === 'info_box_table') {
      if (!Array.isArray(block.rows)) block.rows = [];
      const isBox = type === 'info_box_table' || block.borderless === false;
      const lblPct = Math.min(50, Math.max(18, Math.round(((Number(block.label_cm || (type === 'info_box_table' ? 5.0 : 4.6))) / 16.0) * 1000) / 10));
      const bCss = isBox ? 'border:1px solid #000;padding:3px 6px;' : 'border:none;padding:1.5px 2px;';
      const wrap = h('div', { style: 'margin:4pt 0 6pt 0;' });
      const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;table-layout:fixed;' });
      const tb = h('tbody');
      block.rows.forEach(function (r, ri) {
        const tr = h('tr', { style: 'vertical-align:top;' });
        tr.appendChild(h('td', { style: 'width:' + lblPct + '%;' + bCss + (type === 'info_box_table' ? 'font-weight:700;' : '') },
          makePlainEditable('div', r.label || '', function (v) { r.label = v; }, { label: 'Label #' + (ri + 1), onFocus: selectThis })
        ));
        if (type === 'kv_table') {
          tr.appendChild(h('td', { style: 'width:3%;' + bCss + 'text-align:center;', text: ':' }));
        }
        const valCell = h('td', { style: bCss });
        valCell.appendChild(makePlainEditable('div', r.value || '', function (v) { r.value = v; }, { label: 'Nilai #' + (ri + 1), onFocus: selectThis }));
        if (mode !== 'preview') {
          const delR = h('button', { type: 'button', className: 'tce-inline-btn is-danger', style: 'float:right;margin-left:4px;', title: 'Hapus baris', text: '×' });
          delR.addEventListener('click', function () { block.rows.splice(ri, 1); markDirty(true); renderAll(); });
          valCell.insertBefore(delR, valCell.firstChild);
        }
        tr.appendChild(valCell);
        tb.appendChild(tr);
      });
      tbl.appendChild(tb);
      wrap.appendChild(tbl);
      if (mode !== 'preview') {
        const ctrl = h('div', { className: 'tce-inline-ctrl' });
        const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Baris' });
        add.addEventListener('click', function () { block.rows.push({ label: '', value: '' }); markDirty(true); renderAll(); });
        ctrl.appendChild(add);
        wrap.appendChild(ctrl);
      }
      return wrap;
    }

    if (type === 'ketentuan_tab') {
      if (!Array.isArray(block.rows)) block.rows = [];
      const wrap = h('div', { style: 'margin:4pt 0 6pt 0;' });
      const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;table-layout:fixed;' });
      const tb = h('tbody');
      block.rows.forEach(function (r, ri) {
        const tr = h('tr', { style: 'vertical-align:top;' });
        tr.appendChild(h('td', { style: 'width:5%;border:none;padding:2px;' }, makePlainEditable('div', r.num || '', function (v) { r.num = v; }, { label: 'No #' + (ri + 1), onFocus: selectThis, singleLine: true })));
        tr.appendChild(h('td', { style: 'width:27%;border:none;padding:2px 4px 2px 0;' }, makePlainEditable('div', r.label || '', function (v) { r.label = v; }, { label: 'Label #' + (ri + 1), onFocus: selectThis })));
        tr.appendChild(h('td', { style: 'width:3%;border:none;padding:2px;text-align:center;', text: ':' }));
        const vc = h('td', { style: 'width:65%;border:none;padding:2px 0 2px 2px;text-align:justify;' });
        if (mode !== 'preview') {
          const del = h('button', { type: 'button', className: 'tce-inline-btn is-danger', style: 'float:right;margin-left:4px;', text: '×' });
          del.addEventListener('click', function () { block.rows.splice(ri, 1); markDirty(true); renderAll(); });
          vc.appendChild(del);
        }
        vc.appendChild(makePlainEditable('div', r.value || '', function (v) { r.value = v; }, { label: 'Isi Ketentuan #' + (ri + 1), onFocus: selectThis }));
        tr.appendChild(vc);
        tb.appendChild(tr);
      });
      tbl.appendChild(tb);
      wrap.appendChild(tbl);
      if (mode !== 'preview') {
        const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Baris Ketentuan' });
        add.addEventListener('click', function () { block.rows.push({ num: (block.rows.length + 1) + '.', label: '', value: '' }); markDirty(true); renderAll(); });
        wrap.appendChild(h('div', { className: 'tce-inline-ctrl' }, add));
      }
      return wrap;
    }

    if (type === 'daftar') {
      if (!Array.isArray(block.items)) block.items = [];
      const ind = Number(block.indent_cm || 0);
      const st = String(block.style || 'number');
      const start = Math.max(1, parseInt(block.start || 1, 10));
      const wrap = h('div', { style: 'margin:3pt 0 5pt ' + ind + 'cm;' });
      block.items.forEach(function (it, ii) {
        const lbl = it.label !== undefined && it.label !== ''
          ? it.label
          : (st === 'alpha' ? String.fromCharCode(97 + (ii % 26)) + '.' : (start + ii) + '.');
        const row = h('div', { style: 'display:flex;align-items:flex-start;gap:5px;margin-bottom:2pt;text-align:justify;' });
        row.appendChild(makePlainEditable('span', lbl, function (v) { it.label = v.trim(); }, { style: 'min-width:18px;flex-shrink:0;', label: 'Penomoran Daftar #' + (ii + 1), onFocus: selectThis, singleLine: true }));
        const ed = makePlainEditable('div', it.text || '', function (v) { it.text = v; }, { style: 'flex:1;', label: 'Item Daftar #' + (ii + 1), onFocus: selectThis });
        row.appendChild(ed);
        if (mode !== 'preview') {
          const del = h('button', { type: 'button', className: 'tce-inline-btn is-danger', title: 'Hapus item', text: '×' });
          del.addEventListener('click', function () { block.items.splice(ii, 1); markDirty(true); renderAll(); });
          row.appendChild(del);
        }
        wrap.appendChild(row);
      });
      if (mode !== 'preview') {
        const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Item Daftar' });
        add.addEventListener('click', function () { block.items.push({ text: '' }); markDirty(true); renderAll(); });
        wrap.appendChild(h('div', { className: 'tce-inline-ctrl' }, add));
      }
      return wrap;
    }

    if (type === 'tembusan') {
      if (!Array.isArray(block.items)) block.items = [];
      const wrap = h('div', { style: 'margin-top:12pt;font-size:0.95em;' });
      wrap.appendChild(h('div', { style: 'font-weight:700;margin-bottom:2pt;', text: 'Tembusan Yth.:' }));
      block.items.forEach(function (it, ii) {
        const row = h('div', { style: 'display:flex;gap:5px;margin-bottom:1pt;' });
        row.appendChild(h('span', { style: 'min-width:16px;', text: (ii + 1) + '.' }));
        row.appendChild(makePlainEditable('div', it, function (v) { block.items[ii] = v; }, { style: 'flex:1;', label: 'Tembusan #' + (ii + 1), onFocus: selectThis, singleLine: true }));
        if (mode !== 'preview') {
          const del = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: '×' });
          del.addEventListener('click', function () { block.items.splice(ii, 1); markDirty(true); renderAll(); });
          row.appendChild(del);
        }
        wrap.appendChild(row);
      });
      if (mode !== 'preview') {
        const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Tembusan' });
        add.addEventListener('click', function () { block.items.push(''); markDirty(true); renderAll(); });
        wrap.appendChild(h('div', { className: 'tce-inline-ctrl' }, add));
      }
      return wrap;
    }

    if (type === 'data_table') {
      return renderDataTable(block, idx, selectThis);
    }

    if (type === 'sskk_table') {
      return renderSskkTable(block, selectThis);
    }

    if (type === 'ssuk_clauses') {
      return renderSsukClauses(block, selectThis);
    }

    if (type === 'kuitansi_header') {
      return renderKuitansiHeader(block, selectThis);
    }

    if (type === 'tanda_tangan') {
      return renderTandaTangan(block, selectThis);
    }

    if (type === 'foto_grid') {
      return h('div', { style: 'margin:8pt 0;border:1px dashed #94a3b8;padding:14pt;text-align:center;font-size:0.95em;color:#475569;' }, [
        h('span', { className: 'tce-locked-badge', text: 'Blok Dinamis Otomatis' }),
        h('div', { style: 'margin-top:4pt;', text: 'Grid Foto Dokumentasi LPP (otomatis terisi saat kontrak memiliki foto).' }),
      ]);
    }

    return makePlainEditable('p', block.text || '', function (v) { block.text = v; }, { label: type || 'Teks', onFocus: selectThis });
  }

  function renderRichTable(block, blockIdx) {
    if (!Array.isArray(block.rows)) block.rows = [];
    const bordered = block.bordered || 'all';
    const tblB = bordered === 'none' ? 'border:none;' : 'border:1px solid #000;';
    const wrap = h('div', { style: 'margin:' + Number(block.space_before_pt || 0) + 'pt 0 ' + Number(block.space_after_pt || 4) + 'pt 0;' });
    const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;table-layout:fixed;font-family:inherit;font-size:inherit;line-height:inherit;' + tblB });
    if (Array.isArray(block.col_widths_pct) && block.col_widths_pct.length > 0) {
      const cg = h('colgroup');
      block.col_widths_pct.forEach(function (w) { cg.appendChild(h('col', { style: 'width:' + w + '%;' })); });
      tbl.appendChild(cg);
    }
    const tb = h('tbody');
    block.rows.forEach(function (row, ri) {
      const tr = h('tr');
      (row.cells || []).forEach(function (cell, ci) {
        if (cell.merged_skip) return;
        let bCss = bordered === 'all' ? 'border:1px solid #000;padding:3px 5px;' : (bordered === 'outer' ? 'border:none;padding:2px 4px;' : 'border:none;padding:1.5px 3px;');
        if (cell.borders && typeof cell.borders === 'object') {
          const parts = [];
          ['top', 'right', 'bottom', 'left'].forEach(function (sd) {
            if (Object.prototype.hasOwnProperty.call(cell.borders, sd)) {
              parts.push('border-' + sd + ':' + (cell.borders[sd] ? '1px solid #000' : 'none'));
            }
          });
          if (parts.length) bCss = parts.join(';') + ';padding:3px 5px;';
        }
        const td = h('td', {
          colspan: cell.colspan > 1 ? String(cell.colspan) : null,
          rowspan: cell.rowspan > 1 ? String(cell.rowspan) : null,
          style: bCss + 'vertical-align:' + (cell.valign === 'center' ? 'middle' : (cell.valign || 'top')) + ';word-break:break-word;',
        });
        if (!Array.isArray(cell.paragraphs) || cell.paragraphs.length === 0) {
          cell.paragraphs = [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }];
        }
        cell.paragraphs.forEach(function (cp, pi) {
          td.appendChild(makeRichParagraphEl(cp, 'Sel (' + (ri + 1) + ',' + (ci + 1) + ')', blockIdx, true));
        });
        tr.appendChild(td);
      });
      tb.appendChild(tr);
    });
    tbl.appendChild(tb);
    wrap.appendChild(tbl);
    if (mode !== 'preview') {
      const ctrl = h('div', { className: 'tce-inline-ctrl' });
      const bSel = h('select', { className: 'tce-inline-btn', dataset: { modalPicker: 'off' } }, [
        h('option', { value: 'all', text: 'Border: Semua' }),
        h('option', { value: 'outer', text: 'Border: Luar' }),
        h('option', { value: 'none', text: 'Tanpa Border' }),
      ]);
      bSel.value = bordered;
      bSel.addEventListener('change', function () { block.bordered = bSel.value; markDirty(true); renderAll(); });
      const addRow = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Baris' });
      addRow.addEventListener('click', function () {
        const colN = (block.col_widths_pct && block.col_widths_pct.length) || 2;
        const cells = [];
        for (let k = 0; k < colN; k++) cells.push({ colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }] });
        block.rows.push({ is_header: false, cells: cells });
        markDirty(true);
        renderAll();
      });
      const delRow = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: '- Baris Terakhir' });
      delRow.addEventListener('click', function () {
        if (block.rows.length > 1) { block.rows.pop(); markDirty(true); renderAll(); }
      });
      ctrl.appendChild(bSel);
      ctrl.appendChild(addRow);
      ctrl.appendChild(delRow);
      wrap.appendChild(ctrl);
    }
    return wrap;
  }

  function renderRepeaterPreview(block) {
    const cols = Array.isArray(block.columns) ? block.columns : [];
    const wrap = h('div', { style: 'margin:5pt 0 7pt 0;' });
    wrap.appendChild(h('div', { style: 'margin-bottom:2px;' }, h('span', { className: 'tce-locked-badge', text: 'Tabel Repeater Otomatis: ' + (block.source || '-') })));
    const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;border:1px solid #000;background:transparent;table-layout:fixed;font-family:inherit;font-size:0.86em;' });
    const cg = h('colgroup');
    const sumW = cols.reduce(function (acc, c) { return acc + Math.max(1, Number(c.width_pct || 10)); }, 0) || 100;
    cols.forEach(function (c) {
      const pct = Math.round((Math.max(1, Number(c.width_pct || 10)) / sumW) * 10000) / 100;
      cg.appendChild(h('col', { style: 'width:' + pct + '%;' }));
    });
    tbl.appendChild(cg);
    const thead = h('thead');
    const hr = h('tr');
    cols.forEach(function (c) {
      hr.appendChild(h('th', { style: 'border:1px solid #000;padding:3px 4px;font-weight:700;text-align:center;word-break:break-word;', text: c.header || c.key }));
    });
    thead.appendChild(hr);
    tbl.appendChild(thead);
    const tb = h('tbody');
    const sr = h('tr');
    cols.forEach(function (c) {
      sr.appendChild(h('td', { style: 'border:1px solid #000;padding:3px 4px;font-style:italic;color:#64748b;font-size:0.82em;overflow-wrap:anywhere;word-break:break-word;text-align:' + (c.align || 'left') + ';', text: '{{' + c.key + '}}' }));
    });
    tb.appendChild(sr);
    tbl.appendChild(tb);
    wrap.appendChild(tbl);
    return wrap;
  }

  function renderDataTable(block, idx, selectThis) {
    const cols = Array.isArray(block.columns) ? block.columns : [];
    const dynamic = block.source && block.source !== 'static';
    const wrap = h('div', { style: 'margin:5pt 0 7pt 0;' });
    if (dynamic && mode !== 'preview') {
      wrap.appendChild(h('div', { style: 'margin-bottom:2px;' }, h('span', { className: 'tce-locked-badge', text: 'Tabel Dinamis: ' + block.source })));
    }
    const totalW = cols.reduce(function (acc, c) { return acc + Math.max(0.5, Number(c.width_cm || 2)); }, 0) || 16;
    const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;border:1px solid #000;background:transparent;font-family:inherit;font-size:0.91em;table-layout:fixed;' });
    const cg = h('colgroup');
    cols.forEach(function (c) {
      cg.appendChild(h('col', { style: 'width:' + (Math.round((Math.max(0.5, Number(c.width_cm || 2)) / totalW) * 10000) / 100) + '%;' }));
    });
    tbl.appendChild(cg);
    const thead = h('thead');
    const hr = h('tr');
    cols.forEach(function (c) {
      hr.appendChild(h('th', { style: 'border:1px solid #000;padding:4px;font-weight:700;text-align:center;', text: c.header || '' }));
    });
    thead.appendChild(hr);
    tbl.appendChild(thead);
    const tb = h('tbody');
    if (dynamic) {
      const dr = h('tr');
      cols.forEach(function (c) {
        dr.appendChild(h('td', { style: 'border:1px solid #000;padding:3px 4px;font-style:italic;color:#64748b;text-align:' + (c.align || 'left') + ';', text: '(auto)' }));
      });
      tb.appendChild(dr);
    } else {
      if (!Array.isArray(block.static_rows)) block.static_rows = [];
      block.static_rows.forEach(function (sRow, ri) {
        const tr = h('tr');
        cols.forEach(function (c, ci) {
          tr.appendChild(h('td', { style: 'border:1px solid #000;padding:3px 4px;text-align:' + (c.align || 'left') + ';' },
            makePlainEditable('div', sRow[ci] || '', function (v) { block.static_rows[ri][ci] = v; }, { label: 'Tabel Baris ' + (ri + 1), onFocus: selectThis })
          ));
        });
        tb.appendChild(tr);
      });
    }
    (block.summary_rows || []).forEach(function (sr, si) {
      const tr = h('tr', { style: sr.bold ? 'font-weight:700;' : '' });
      const cs = Math.max(1, parseInt(sr.colspan || Math.max(1, cols.length - 1), 10));
      const vcs = Math.max(1, parseInt(sr.value_colspan || 1, 10));
      const trail = Math.max(0, parseInt(sr.trailing_empty || Math.max(0, cols.length - cs - vcs), 10));
      tr.appendChild(h('td', { colspan: String(cs), style: 'border:1px solid #000;padding:3px 5px;text-align:right;' },
        makePlainEditable('div', sr.label || '', function (v) { sr.label = v; }, { label: 'Ringkasan Label #' + (si + 1), onFocus: selectThis, singleLine: true })
      ));
      tr.appendChild(h('td', { colspan: String(vcs), style: 'border:1px solid #000;padding:3px 5px;text-align:right;' },
        makePlainEditable('div', sr.value || '', function (v) { sr.value = v; }, { label: 'Ringkasan Nilai #' + (si + 1), onFocus: selectThis, singleLine: true })
      ));
      if (trail > 0) tr.appendChild(h('td', { colspan: String(trail), style: 'border:1px solid #000;padding:3px 4px;' }));
      tb.appendChild(tr);
    });
    tbl.appendChild(tb);
    wrap.appendChild(tbl);
    if (!dynamic && mode !== 'preview') {
      const ctrl = h('div', { className: 'tce-inline-ctrl' });
      const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Baris Tabel' });
      add.addEventListener('click', function () { block.static_rows.push(new Array(cols.length || 2).fill('')); markDirty(true); renderAll(); });
      const del = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: '- Hapus Baris Terakhir' });
      del.addEventListener('click', function () { if (block.static_rows.length > 0) { block.static_rows.pop(); markDirty(true); renderAll(); } });
      ctrl.appendChild(add);
      ctrl.appendChild(del);
      wrap.appendChild(ctrl);
    }
    return wrap;
  }

  function renderSskkTable(block, selectThis) {
    if (!Array.isArray(block.rows)) block.rows = [];
    const wrap = h('div', { style: 'margin:5pt 0 7pt 0;' });
    const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;border:1px solid #000;background:transparent;font-family:inherit;font-size:0.91em;table-layout:fixed;' });
    tbl.appendChild(h('colgroup', {}, [
      h('col', { style: 'width:28.75%;' }),
      h('col', { style: 'width:11.25%;' }),
      h('col', { style: 'width:60%;' }),
    ]));
    tbl.appendChild(h('thead', {}, h('tr', {}, [
      h('th', { style: 'border:1px solid #000;padding:4px;font-weight:700;text-align:center;', text: 'Klausul dalam SSUK' }),
      h('th', { style: 'border:1px solid #000;padding:4px;font-weight:700;text-align:center;', text: 'No. SSUK' }),
      h('th', { style: 'border:1px solid #000;padding:4px;font-weight:700;text-align:center;', text: 'Pengaturan dalam SSKK' }),
    ])));
    const tb = h('tbody');
    block.rows.forEach(function (r, ri) {
      const tr = h('tr', { style: 'vertical-align:top;' });
      tr.appendChild(h('td', { style: 'border:1px solid #000;padding:3px 5px;font-weight:700;' },
        makePlainEditable('div', r.klausul || '', function (v) { r.klausul = v; }, { label: 'SSKK Klausul #' + (ri + 1), onFocus: selectThis })
      ));
      tr.appendChild(h('td', { style: 'border:1px solid #000;padding:3px 4px;text-align:center;' },
        makePlainEditable('div', r.no_ssuk || '', function (v) { r.no_ssuk = v; }, { label: 'No. SSUK #' + (ri + 1), onFocus: selectThis, singleLine: true })
      ));
      const isiTd = h('td', { style: 'border:1px solid #000;padding:3px 5px;text-align:justify;' });
      if (!Array.isArray(r.isi)) r.isi = [{ t: '' }];
      r.isi.forEach(function (item, ii) {
        if (typeof item !== 'object' || !item) { item = { t: escStr(item) }; r.isi[ii] = item; }
        isiTd.appendChild(makePlainEditable('div', item.t || '', function (v) { item.t = v; }, { style: 'margin-bottom:2px;' + (item.b ? 'font-weight:700;' : ''), label: 'SSKK Isi #' + (ri + 1) + '.' + (ii + 1), onFocus: selectThis }));
      });
      if (mode !== 'preview') {
        const ctrl = h('div', { className: 'tce-inline-ctrl' });
        const addI = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Baris' });
        addI.addEventListener('click', function () { r.isi.push({ t: '' }); markDirty(true); renderAll(); });
        const delR = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: 'Hapus Klausul' });
        delR.addEventListener('click', function () { block.rows.splice(ri, 1); markDirty(true); renderAll(); });
        ctrl.appendChild(addI);
        ctrl.appendChild(delR);
        isiTd.appendChild(ctrl);
      }
      tr.appendChild(isiTd);
      tb.appendChild(tr);
    });
    tbl.appendChild(tb);
    wrap.appendChild(tbl);
    if (mode !== 'preview') {
      const add = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Tambah Baris SSKK' });
      add.addEventListener('click', function () { block.rows.push({ klausul: '', no_ssuk: '', isi: [{ t: '' }] }); markDirty(true); renderAll(); });
      wrap.appendChild(h('div', { className: 'tce-inline-ctrl' }, add));
    }
    return wrap;
  }

  function renderSsukClauses(block, selectThis) {
    const wrap = h('div', { style: 'space-y:8pt;' });

    if (block.include_spk_terms) {
      if (!Array.isArray(block.spk_terms)) block.spk_terms = [];
      const hdr = h('div', { style: 'text-align:center;margin-bottom:8pt;' });
      hdr.appendChild(makePlainEditable('div', block.spk_title || 'SYARAT UMUM', function (v) { block.spk_title = v; }, { style: 'font-size:1.15em;font-weight:700;', label: 'Judul Syarat SPK', onFocus: selectThis, singleLine: true }));
      hdr.appendChild(makePlainEditable('div', block.spk_subtitle || '', function (v) { block.spk_subtitle = v; }, { style: 'font-size:1.05em;font-weight:700;', label: 'Subjudul SPK', onFocus: selectThis, singleLine: true }));
      wrap.appendChild(hdr);

      const spkTbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;font-size:0.93em;margin-bottom:14pt;' });
      const spkTb = h('tbody');
      block.spk_terms.forEach(function (term, ti) {
        const tr = h('tr', { style: 'vertical-align:top;' });
        tr.appendChild(h('td', { style: 'width:6%;padding:2px 2px 3px 0;font-weight:700;border:none;' },
          makePlainEditable('div', term.n || '', function (v) { term.n = v; }, { label: 'No SPK #' + (ti + 1), onFocus: selectThis, singleLine: true })
        ));
        const td = h('td', { style: 'width:94%;padding:2px 0 3px 0;border:none;' });
        td.appendChild(makePlainEditable('div', term.judul || '', function (v) { term.judul = v; }, { style: 'font-weight:700;', label: 'Judul Pasal SPK', onFocus: selectThis, singleLine: true }));
        if (!Array.isArray(term.isi)) term.isi = [];
        term.isi.forEach(function (isi, ii) {
          if (typeof isi !== 'object' || !isi) { isi = { t: escStr(isi) }; term.isi[ii] = isi; }
          const row = h('div', { style: 'display:flex;align-items:flex-start;gap:4px;margin-top:2px;padding-left:' + ((Number(isi.d || 0)) * 14) + 'px;text-align:justify;' });
          if (isi.n || mode !== 'preview') {
            row.appendChild(makePlainEditable('span', isi.n || '', function (v) { isi.n = v; }, { style: 'min-width:16px;flex-shrink:0;', label: 'Nomor Ayat', onFocus: selectThis, singleLine: true }));
          }
          row.appendChild(makePlainEditable('div', isi.t || '', function (v) { isi.t = v; }, { style: 'flex:1;' + (isi.b ? 'font-weight:700;' : ''), label: 'Isi SPK ' + (term.n || '') + ' ' + (isi.n || ''), onFocus: selectThis }));
          if (mode !== 'preview') {
            const dx = h('button', { type: 'button', className: 'tce-inline-btn is-danger', style: 'flex-shrink:0;align-self:flex-start;', title: 'Hapus ayat', text: '×' });
            dx.addEventListener('click', function () { term.isi.splice(ii, 1); markDirty(true); renderAll(); });
            row.appendChild(dx);
          }
          td.appendChild(row);
        });
        if (mode !== 'preview') {
          const ctrl = h('div', { className: 'tce-inline-ctrl' });
          const addI = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Ayat' });
          addI.addEventListener('click', function () { term.isi.push({ n: '', t: '' }); markDirty(true); renderAll(); });
          const delT = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: 'Hapus Pasal' });
          delT.addEventListener('click', function () { block.spk_terms.splice(ti, 1); markDirty(true); renderAll(); });
          ctrl.appendChild(addI);
          ctrl.appendChild(delT);
          td.appendChild(ctrl);
        }
        tr.appendChild(td);
        spkTb.appendChild(tr);
      });
      spkTbl.appendChild(spkTb);
      wrap.appendChild(spkTbl);
      if (mode !== 'preview') {
        const addP = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Tambah Pasal Syarat SPK' });
        addP.addEventListener('click', function () { block.spk_terms.push({ n: (block.spk_terms.length + 1) + '.', judul: 'PASAL BARU', isi: [{ t: '' }] }); markDirty(true); renderAll(); });
        wrap.appendChild(h('div', { className: 'tce-inline-ctrl', style: 'margin-bottom:10pt;' }, addP));
      }
    }

    if (!Array.isArray(block.ssuk_items)) block.ssuk_items = [];
    const sHdr = h('div', { style: 'text-align:center;margin-bottom:8pt;margin-top:6pt;' });
    sHdr.appendChild(makePlainEditable('div', block.ssuk_title || 'SYARAT-SYARAT UMUM KONTRAK (SSUK)', function (v) { block.ssuk_title = v; }, { style: 'font-size:1.15em;font-weight:700;', label: 'Judul SSUK', onFocus: selectThis, singleLine: true }));
    sHdr.appendChild(makePlainEditable('div', block.ssuk_subtitle || '', function (v) { block.ssuk_subtitle = v; }, { style: 'font-weight:700;', label: 'Subjudul SSUK', onFocus: selectThis, singleLine: true }));
    wrap.appendChild(sHdr);

    const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;font-size:0.91em;table-layout:fixed;' });
    tbl.appendChild(h('colgroup', {}, [
      h('col', { style: 'width:27.5%;' }),
      h('col', { style: 'width:72.5%;' }),
    ]));
    const tb = h('tbody');
    block.ssuk_items.forEach(function (item, si) {
      if (Object.prototype.hasOwnProperty.call(item, 'bab')) {
        const tr = h('tr');
        const td = h('td', { colspan: '2', style: 'padding:7px 0 3px 0;font-weight:700;font-size:0.95em;border:none;' });
        const row = h('div', { style: 'display:flex;gap:6px;align-items:center;' });
        row.appendChild(makePlainEditable('span', item.n || '', function (v) { item.n = v; }, { label: 'Kode Bab', onFocus: selectThis, singleLine: true }));
        row.appendChild(makePlainEditable('span', item.bab || '', function (v) { item.bab = v; }, { style: 'flex:1;', label: 'Nama Bab SSUK', onFocus: selectThis, singleLine: true }));
        if (mode !== 'preview') {
          const del = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: '×' });
          del.addEventListener('click', function () { block.ssuk_items.splice(si, 1); markDirty(true); renderAll(); });
          row.appendChild(del);
        }
        td.appendChild(row);
        tr.appendChild(td);
        tb.appendChild(tr);
        return;
      }

      const tr = h('tr', { style: 'vertical-align:top;' });
      const leftTd = h('td', { style: 'padding:3px 6px 3px 0;border:none;font-weight:700;' });
      leftTd.appendChild(h('div', { style: 'display:flex;gap:4px;' }, [
        makePlainEditable('span', item.n || '', function (v) { item.n = v; }, { style: 'min-width:16px;flex-shrink:0;', label: 'No Pasal SSUK', onFocus: selectThis, singleLine: true }),
        makePlainEditable('div', item.judul || '', function (v) { item.judul = v; }, { style: 'flex:1;', label: 'Judul Pasal SSUK', onFocus: selectThis }),
      ]));
      const rightTd = h('td', { style: 'padding:3px 0 4px 4px;border:none;text-align:justify;' });
      if (!Array.isArray(item.isi)) item.isi = [];
      item.isi.forEach(function (isi, ii) {
        if (typeof isi !== 'object' || !isi) { isi = { t: escStr(isi) }; item.isi[ii] = isi; }
        const row = h('div', { style: 'display:flex;align-items:flex-start;gap:5px;margin-bottom:2px;padding-left:' + ((Number(isi.d || 0)) * 12) + 'px;' });
        if (isi.n || mode !== 'preview') {
          row.appendChild(makePlainEditable('span', isi.n || '', function (v) { isi.n = v; }, { style: 'min-width:20px;flex-shrink:0;', label: 'Nomor Ayat SSUK', onFocus: selectThis, singleLine: true }));
        }
        row.appendChild(makePlainEditable('div', isi.t || '', function (v) { isi.t = v; }, { style: 'flex:1;' + (isi.b ? 'font-weight:700;' : ''), label: 'Ayat SSUK ' + (item.n || '') + ' ' + (isi.n || ''), onFocus: selectThis }));
        if (mode !== 'preview') {
          const dx = h('button', { type: 'button', className: 'tce-inline-btn is-danger', style: 'flex-shrink:0;align-self:flex-start;', title: 'Hapus ayat', text: '×' });
          dx.addEventListener('click', function () { item.isi.splice(ii, 1); markDirty(true); renderAll(); });
          row.appendChild(dx);
        }
        rightTd.appendChild(row);
      });
      if (mode !== 'preview') {
        const ctrl = h('div', { className: 'tce-inline-ctrl' });
        const addI = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Ayat' });
        addI.addEventListener('click', function () { item.isi.push({ n: '', t: '' }); markDirty(true); renderAll(); });
        const delP = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: 'Hapus Pasal' });
        delP.addEventListener('click', function () { block.ssuk_items.splice(si, 1); markDirty(true); renderAll(); });
        ctrl.appendChild(addI);
        ctrl.appendChild(delP);
        rightTd.appendChild(ctrl);
      }
      tr.appendChild(leftTd);
      tr.appendChild(rightTd);
      tb.appendChild(tr);
    });
    tbl.appendChild(tb);
    wrap.appendChild(tbl);
    if (mode !== 'preview') {
      const ctrl = h('div', { className: 'tce-inline-ctrl', style: 'margin-top:6pt;' });
      const addBab = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Tambah Bab' });
      addBab.addEventListener('click', function () { block.ssuk_items.push({ n: 'A.', bab: 'BAB BARU' }); markDirty(true); renderAll(); });
      const addP = h('button', { type: 'button', className: 'tce-inline-btn', text: '+ Tambah Pasal SSUK' });
      addP.addEventListener('click', function () { block.ssuk_items.push({ n: '1.', judul: 'Pasal Baru', isi: [{ n: '1.1', t: '' }] }); markDirty(true); renderAll(); });
      ctrl.appendChild(addBab);
      ctrl.appendChild(addP);
      wrap.appendChild(ctrl);
    }
    return wrap;
  }

  function renderKuitansiHeader(block, selectThis) {
    const box = h('div', { style: 'border:1.5px solid #000;padding:10pt 12pt;margin:6pt 0 10pt 0;' });
    const topTbl = h('table', { className: 'no-zebra', style: 'margin-left:auto;border-collapse:collapse;font-size:0.93em;margin-bottom:6pt;' });
    topTbl.appendChild(h('tbody', {}, [
      h('tr', {}, [
        h('td', { style: 'border:none;padding:1px 4px;' }, makePlainEditable('span', block.ta_label || 'Tahun Anggaran', function (v) { block.ta_label = v; }, { label: 'Label TA', onFocus: selectThis, singleLine: true })),
        h('td', { style: 'border:none;padding:1px 4px;', text: ':' }),
        h('td', { style: 'border:none;padding:1px 0;font-weight:700;' }, makePlainEditable('span', block.ta_value || '', function (v) { block.ta_value = v; }, { label: 'Nilai TA', onFocus: selectThis, singleLine: true })),
      ]),
      h('tr', {}, [
        h('td', { style: 'border:none;padding:1px 4px;' }, makePlainEditable('span', block.mak_label || 'Mata Anggaran', function (v) { block.mak_label = v; }, { label: 'Label MAK', onFocus: selectThis, singleLine: true })),
        h('td', { style: 'border:none;padding:1px 4px;', text: ':' }),
        h('td', { style: 'border:none;padding:1px 0;font-weight:700;' }, makePlainEditable('span', block.mak_value || '', function (v) { block.mak_value = v; }, { label: 'Nilai MAK', onFocus: selectThis, singleLine: true })),
      ]),
    ]));
    box.appendChild(topTbl);
    box.appendChild(h('div', { style: 'text-align:center;margin-bottom:10pt;' }, [
      makePlainEditable('div', block.title || 'KUITANSI', function (v) { block.title = v; }, { style: 'font-size:1.35em;font-weight:700;letter-spacing:1.5px;text-decoration:underline;', label: 'Judul Kuitansi', onFocus: selectThis, singleLine: true }),
      makePlainEditable('div', block.nomor || '', function (v) { block.nomor = v; }, { style: 'margin-top:2pt;', label: 'Nomor Kuitansi', onFocus: selectThis, singleLine: true }),
    ]));
    const bodyTbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;table-layout:fixed;margin-bottom:10pt;' });
    bodyTbl.appendChild(h('tbody', {}, [
      h('tr', { style: 'vertical-align:top;' }, [
        h('td', { style: 'width:27%;border:none;padding:3px 0;', text: 'Sudah terima dari' }),
        h('td', { style: 'width:3%;border:none;padding:3px 0;', text: ':' }),
        h('td', { style: 'width:70%;border:none;padding:3px 0;' }, makePlainEditable('div', block.sudah_terima || '', function (v) { block.sudah_terima = v; }, { label: 'Sudah Terima Dari', onFocus: selectThis })),
      ]),
      h('tr', { style: 'vertical-align:top;' }, [
        h('td', { style: 'border:none;padding:3px 0;', text: 'Uang sejumlah' }),
        h('td', { style: 'border:none;padding:3px 0;', text: ':' }),
        h('td', { style: 'border:1px solid #000;padding:4px 7px;font-style:italic;font-weight:700;' }, makePlainEditable('div', block.uang_sejumlah || '', function (v) { block.uang_sejumlah = v; }, { label: 'Uang Sejumlah', onFocus: selectThis })),
      ]),
      h('tr', { style: 'vertical-align:top;' }, [
        h('td', { style: 'border:none;padding:5px 0 3px 0;', text: 'Untuk pembayaran' }),
        h('td', { style: 'border:none;padding:5px 0 3px 0;', text: ':' }),
        h('td', { style: 'border:none;padding:5px 0 3px 0;text-align:justify;' }, makePlainEditable('div', block.untuk_pembayaran || '', function (v) { block.untuk_pembayaran = v; }, { label: 'Untuk Pembayaran', onFocus: selectThis })),
      ]),
    ]));
    box.appendChild(bodyTbl);
    const pt = block.penerimaan_ttd || (block.penerimaan_ttd = { lines: [], nama: '', nip_or_role: '', meterai: '' });
    if (!Array.isArray(pt.lines)) pt.lines = [];
    const bot = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;table-layout:fixed;' });
    const leftTd = h('td', { style: 'width:52%;border:none;padding:4px 12px 0 0;vertical-align:top;' }, [
      h('div', { style: 'border-top:2px solid #000;border-bottom:2px solid #000;padding:6px 8px;font-size:1.15em;font-weight:700;display:flex;gap:6px;' }, [
        h('span', { text: 'JUMLAH :' }),
        makePlainEditable('span', block.jumlah_box || '', function (v) { block.jumlah_box = v; }, { style: 'flex:1;', label: 'Jumlah Kuitansi', onFocus: selectThis, singleLine: true }),
      ]),
      makePlainEditable('div', block.catatan_pajak || '', function (v) { block.catatan_pajak = v; }, { style: 'margin-top:4pt;font-size:0.86em;font-style:italic;', label: 'Catatan Pajak', onFocus: selectThis }),
    ]);
    const rightTd = h('td', { style: 'width:48%;border:none;padding:0 0 0 12px;vertical-align:top;' });
    pt.lines.forEach(function (ln, li) {
      rightTd.appendChild(makePlainEditable('div', ln, function (v) { pt.lines[li] = v; }, { label: 'TTD Penerima #' + (li + 1), onFocus: selectThis, singleLine: true }));
    });
    if (pt.meterai) {
      rightTd.appendChild(makePlainEditable('div', pt.meterai, function (v) { pt.meterai = v; }, { style: 'margin:6pt 0;display:inline-block;border:1px dashed #64748b;padding:4px 8px;font-size:0.79em;color:#475569;', label: 'Meterai', onFocus: selectThis, singleLine: true }));
    } else {
      rightTd.appendChild(h('div', { style: 'height:32pt;' }));
    }
    rightTd.appendChild(makePlainEditable('div', pt.nama || '', function (v) { pt.nama = v; }, { style: 'font-weight:700;text-decoration:underline;', label: 'Nama Penerima', onFocus: selectThis, singleLine: true }));
    rightTd.appendChild(makePlainEditable('div', pt.nip_or_role || '', function (v) { pt.nip_or_role = v; }, { label: 'Jabatan/NIP Penerima', onFocus: selectThis, singleLine: true }));
    bot.appendChild(h('tbody', {}, h('tr', {}, [leftTd, rightTd])));
    box.appendChild(bot);
    return box;
  }

  function renderTandaTangan(block, selectThis) {
    const cols = Array.isArray(block.columns) ? block.columns : [];
    const tbl = h('table', { className: 'no-zebra', style: 'width:100%;border-collapse:collapse;background:transparent;margin-top:14pt;table-layout:fixed;font-family:inherit;font-size:inherit;' });
    const tr = h('tr', { style: 'vertical-align:top;' });
    const buildCol = function (col, ci, widthStyle, padStyle) {
      const td = h('td', { style: widthStyle + 'border:none;' + padStyle + 'text-align:left;' });
      if (!Array.isArray(col.lines)) col.lines = [];
      col.lines.forEach(function (ln, li) {
        td.appendChild(makePlainEditable('div', ln, function (v) { col.lines[li] = v; }, { label: 'TTD ' + (ci + 1) + ' Baris ' + (li + 1), onFocus: selectThis, singleLine: true }));
      });
      if (col.meterai) {
        td.appendChild(makePlainEditable('div', col.meterai, function (v) { col.meterai = v; }, { style: 'margin:6pt 0;display:inline-block;border:1px dashed #64748b;padding:4px 8px;font-size:0.79em;color:#475569;', label: 'Meterai', onFocus: selectThis, singleLine: true }));
      } else {
        td.appendChild(h('div', { style: 'height:36pt;' }));
      }
      td.appendChild(makePlainEditable('div', col.nama || '', function (v) { col.nama = v; }, { style: 'font-weight:700;text-decoration:underline;', label: 'Nama TTD ' + (ci + 1), onFocus: selectThis, singleLine: true }));
      td.appendChild(makePlainEditable('div', col.nip_or_role || '', function (v) { col.nip_or_role = v; }, { label: 'NIP/Jabatan TTD ' + (ci + 1), onFocus: selectThis, singleLine: true }));
      return td;
    };
    if (cols.length === 1) {
      tr.appendChild(h('td', { style: 'width:52%;border:none;' }));
      tr.appendChild(buildCol(cols[0], 0, 'width:48%;', ''));
    } else {
      const pct = (100 / Math.max(1, cols.length)).toFixed(1);
      cols.forEach(function (col, ci) {
        tr.appendChild(buildCol(col, ci, 'width:' + pct + '%;', ci === 0 ? 'padding:0 14px 0 0;' : 'padding:0 0 0 14px;'));
      });
    }
    tbl.appendChild(h('tbody', {}, tr));
    return tbl;
  }

  function extractCatchwordText(block) {
    if (!block || typeof block !== 'object') return '';
    let raw = '';
    const pickFromPara = function (p) {
      if (!p || typeof p !== 'object') return '';
      const marker = escStr(p.list_marker || '').trim();
      const body = (p.runs || []).map(function (r) { return r && r.text ? r.text : ''; }).join('').trim();
      const full = marker ? (marker + ' ' + body) : body;
      return full.replace(/\s+/g, ' ').trim();
    };
    const isNoiseCell = function (t) {
      return !t || t === ':' || t === '-' || t === '—';
    };

    if (block.type === 'rich_paragraph') {
      raw = pickFromPara(block);
    } else if (block.type === 'rich_table' && Array.isArray(block.rows)) {
      outer:
      for (let ri = 0; ri < block.rows.length; ri++) {
        const row = block.rows[ri];
        if (!row || !Array.isArray(row.cells)) continue;
        for (let ci = 0; ci < row.cells.length; ci++) {
          const cell = row.cells[ci];
          if (!cell || cell.merged_skip || !Array.isArray(cell.paragraphs)) continue;
          for (let pi = 0; pi < cell.paragraphs.length; pi++) {
            const candidate = pickFromPara(cell.paragraphs[pi]);
            if (!isNoiseCell(candidate)) {
              raw = candidate;
              break outer;
            }
          }
        }
      }
    } else if (typeof block.text === 'string') {
      raw = block.text.trim();
    } else if (block.type === 'pasal') {
      raw = escStr(block.nomor || block.judul || '').trim();
    } else if (block.type === 'judul') {
      raw = escStr(block.title || '').trim();
    }

    const clean = raw.replace(/\s+/g, ' ').trim();
    if (!clean) return '';
    const mPref = clean.match(/^((?:\d+|[a-zA-Z])\.|\(\d+\))\s+([^\s,;.:!?]+)/);
    if (mPref) return mPref[1] + ' ' + mPref[2] + '…';
    const firstWord = clean.split(' ')[0].replace(/[,;.:!?]+$/, '');
    return firstWord ? (firstWord + '…') : '';
  }

  function isTtdBlock(b) {
    if (!b || typeof b !== 'object') return false;
    const t = String(b.type || '');
    const id = String(b.id || '');
    const bind = String(b.bind || '');
    return bind === 'ttd_block' || t === 'tanda_tangan' || t === 'ttd_qr_slot' || id.indexOf('ttd_') === 0;
  }

  function getAtomicGroupEnd(startIdx, arr) {
    const list = arr || blocks;
    let end = startIdx;
    if (isTtdBlock(list[startIdx])) {
      while (end + 1 < list.length && isTtdBlock(list[end + 1])) end++;
      return end;
    }
    while (
      end + 1 < list.length &&
      list[end] &&
      list[end].type === 'rich_paragraph' &&
      list[end].keep_next &&
      list[end + 1] &&
      list[end + 1].type !== 'page_break'
    ) {
      end++;
    }
    return end;
  }

  function relTopInSheet(node, sheet) {
    let y = 0;
    let cur = node;
    while (cur && cur !== sheet) {
      y += cur.offsetTop || 0;
      cur = cur.offsetParent;
    }
    return y;
  }

  function cellHasSubstantialText(cell) {
    if (!cell || cell.merged_skip || !Array.isArray(cell.paragraphs)) return false;
    return cell.paragraphs.some(function (p) {
      const m = escStr(p && p.list_marker).trim();
      const txt = (p && Array.isArray(p.runs))
        ? p.runs.map(function (r) { return r && r.text ? r.text : ''; }).join('').trim()
        : '';
      return (m + txt).trim() !== '';
    });
  }

  function mergeAutoSplitTablesAndCleanBreaks() {
    let changed = false;
    // Step 1: Drop auto_catchword page breaks ONLY (preserve lampiran & manual breaks)
    const noAuto = [];
    for (let i = 0; i < blocks.length; i++) {
      const b = blocks[i];
      if (b && b.type === 'page_break' && b.auto_catchword) {
        changed = true;
        continue;
      }
      noAuto.push(b);
    }

    // Step 2: Re-merge consecutive rich_table parts sharing the same auto_split_group
    const merged = [];
    for (let i = 0; i < noAuto.length; i++) {
      const cur = noAuto[i];
      const prev = merged.length > 0 ? merged[merged.length - 1] : null;
      if (
        cur && cur.type === 'rich_table' && cur.auto_split_group &&
        prev && prev.type === 'rich_table' && prev.auto_split_group === cur.auto_split_group
      ) {
        changed = true;
        const curRows = Array.isArray(cur.rows) ? cur.rows : [];
        if (curRows.length > 0 && curRows[0].split_row_continuation && Array.isArray(prev.rows) && prev.rows.length > 0) {
          const prevLast = prev.rows[prev.rows.length - 1];
          const contRow = curRows[0];
          const pCells = Array.isArray(prevLast.cells) ? prevLast.cells : [];
          const cCells = Array.isArray(contRow.cells) ? contRow.cells : [];
          for (let ci = 0; ci < Math.min(pCells.length, cCells.length); ci++) {
            const pc = pCells[ci];
            const cc = cCells[ci];
            if (!pc || !cc || pc.merged_skip || cc.merged_skip) continue;
            const prevParas = Array.isArray(pc.paragraphs) ? pc.paragraphs : [];
            const contParas = (Array.isArray(cc.paragraphs) ? cc.paragraphs : []).filter(function (p) {
              const m = escStr(p && p.list_marker).trim();
              const t = (p && Array.isArray(p.runs)) ? p.runs.map(function (r) { return r && r.text ? r.text : ''; }).join('').trim() : '';
              return (m + t).trim() !== '';
            });
            if (contParas.length > 0) {
              const cleanPrev = prevParas.filter(function (p) {
                const m = escStr(p && p.list_marker).trim();
                const t = (p && Array.isArray(p.runs)) ? p.runs.map(function (r) { return r && r.text ? r.text : ''; }).join('').trim() : '';
                return (m + t).trim() !== '';
              });
              pc.paragraphs = cleanPrev.concat(contParas);
            } else if (prevParas.length > 1) {
              const nonEmptyPrev = prevParas.filter(function (p) {
                const m = escStr(p && p.list_marker).trim();
                const t = (p && Array.isArray(p.runs)) ? p.runs.map(function (r) { return r && r.text ? r.text : ''; }).join('').trim() : '';
                return (m + t).trim() !== '';
              });
              pc.paragraphs = nonEmptyPrev.length > 0 ? nonEmptyPrev : [prevParas[0]];
            }
          }
          for (let ri = 1; ri < curRows.length; ri++) {
            prev.rows.push(curRows[ri]);
          }
        } else {
          const startRi = cur.auto_split_repeat_header ? 1 : 0;
          for (let ri = startRi; ri < curRows.length; ri++) {
            prev.rows.push(curRows[ri]);
          }
        }
        prev.space_after_pt = cur.space_after_pt;
        continue;
      }
      merged.push(cur);
    }

    // Restore original IDs & clear split metadata when tables are back together
    merged.forEach(function (b) {
      if (b && b.type === 'rich_table' && b.auto_split_group) {
        b.id = b.auto_split_group;
        delete b.auto_split_group;
        delete b.auto_split_part;
        delete b.auto_split_repeat_header;
        if (Array.isArray(b.rows)) {
          b.rows.forEach(function (r) {
            if (r && r.split_row_continuation) delete r.split_row_continuation;
          });
        }
      }
    });

    if (changed) {
      blocks = merged;
    }
    return changed;
  }

  function nextContentBlockAfter(idx) {
    for (let i = idx + 1; i < blocks.length; i++) {
      const b = blocks[i];
      if (!b || b.type === 'page_break') continue;
      if (extractCatchwordText(b)) return b;
    }
    return null;
  }

  function refreshCatchwordsInPlace() {
    if (!sheetsWrap) return;
    const sheets = Array.from(sheetsWrap.querySelectorAll('.tce-sheet'));
    let sheetIdx = 0;
    for (let i = 0; i < blocks.length; i++) {
      const b = blocks[i];
      if (!b || b.type !== 'page_break') continue;
      const sh = sheets[sheetIdx];
      if (!b.is_lampiran && !b.catchword_manual) {
        const nextBlk = nextContentBlockAfter(i);
        const cw = nextBlk ? extractCatchwordText(nextBlk) : '';
        b.catchword = cw;
        if (sh) {
          const cwEl = sh.querySelector('.tce-sheet-catchword');
          if (cwEl && document.activeElement !== cwEl) {
            cwEl.textContent = cw;
          }
        }
      }
      sheetIdx++;
    }
  }

  function getSheetBodyLimitPx(hasCatchword) {
    const dims = paperDims();
    const m = pageStyle.margins_mm || { top: 20, right: 20, bottom: 20, left: 25 };
    const topPx = Number(m.top || 15) * PX_PER_MM;
    const botPx = Number(m.bottom || 15) * PX_PER_MM;
    const maxBottomY = dims.h * PX_PER_MM - botPx;
    const cwReserve = hasCatchword
      ? (Math.ceil((Number(pageStyle.font_size_pt) || 12) * 1.3333 * 1.3) + 10)
      : 0;
    return {
      topPx: topPx,
      maxBodyPx: Math.max(120, maxBottomY - topPx),
      maxBottomY: maxBottomY - cwReserve,
      paperBottomY: dims.h * PX_PER_MM,
    };
  }

  function tableHasSubstantialText(tbl) {
    if (!tbl || !Array.isArray(tbl.rows)) return false;
    return tbl.rows.some(function (row) {
      if (!row || !Array.isArray(row.cells)) return false;
      return row.cells.some(function (c) { return cellHasSubstantialText(c); });
    });
  }

  function splitBorderlessTableAtLimit(tblIdx, tblDom, sheet, limitBottomY) {
    const tblBlk = blocks[tblIdx];
    if (!tblBlk || tblBlk.type !== 'rich_table') return null;
    const isBorderless = tblBlk.bordered === 'none';
    const rows = Array.isArray(tblBlk.rows) ? tblBlk.rows : [];
    if (rows.length === 0) return null;
    const trNodes = Array.from(tblDom.querySelectorAll('table.tce-rich-tbl > tbody > tr'));
    if (trNodes.length === 0) return null;

    // Locate first row whose bottom exceeds limitBottomY
    let overRi = -1;
    for (let ri = 0; ri < Math.min(rows.length, trNodes.length); ri++) {
      const rTop = relTopInSheet(trNodes[ri], sheet);
      const rBot = rTop + (trNodes[ri].offsetHeight || 0);
      if (rBot > limitBottomY + 2) {
        overRi = ri;
        break;
      }
    }
    if (overRi === -1) return null;

    const overRow = rows[overRi];
    const overTr = trNodes[overRi];
    const rowCells = Array.isArray(overRow.cells) ? overRow.cells : [];

    // Paragraph-level split ONLY on borderless layout rows (e.g., SPRIN/SK Untuk 1..4)
    let bestCol = -1;
    let bestParaCount = 1;
    if (isBorderless) {
      rowCells.forEach(function (c, ci) {
        if (!c || c.merged_skip || !Array.isArray(c.paragraphs)) return;
        if (c.paragraphs.length > bestParaCount) {
          bestParaCount = c.paragraphs.length;
          bestCol = ci;
        }
      });
    }

    const grpId = tblBlk.auto_split_group || tblBlk.id || ('tbl_' + Date.now().toString(36));
    const partBase = Number(tblBlk.auto_split_part || 0);

    if (isBorderless && bestCol >= 0) {
      const tdNodes = Array.from(overTr.children).filter(function (n) { return n.tagName === 'TD'; });
      // Map logical column index to visual TD node (skipping merged_skip cells)
      let visIdx = 0;
      let targetTd = null;
      for (let ci = 0; ci <= bestCol && ci < rowCells.length; ci++) {
        if (rowCells[ci] && rowCells[ci].merged_skip) continue;
        if (ci === bestCol) targetTd = tdNodes[visIdx];
        visIdx++;
      }
      if (targetTd) {
        const pNodes = Array.from(targetTd.children).filter(function (n) {
          return !n.classList.contains('tce-col-resizer') && ((n.dataset && n.dataset.richEditable === '1') || n.tagName === 'DIV');
        });
        let pSplit = -1;
        for (let pi = 0; pi < Math.min(bestParaCount, pNodes.length); pi++) {
          const pTop = relTopInSheet(pNodes[pi], sheet);
          const pBot = pTop + (pNodes[pi].offsetHeight || 0);
          if (pBot > limitBottomY + 2) {
            pSplit = pi;
            break;
          }
        }
        if (pSplit >= 1 && pSplit < bestParaCount) {
          const partARow = {
            is_header: Boolean(overRow.is_header),
            cells: rowCells.map(function (c, ci) {
              if (!c || c.merged_skip) return c;
              if (ci === bestCol) {
                return Object.assign({}, c, { paragraphs: c.paragraphs.slice(0, pSplit) });
              }
              return c;
            }),
          };
          const partBRow = {
            is_header: false,
            split_row_continuation: true,
            cells: rowCells.map(function (c, ci) {
              if (!c || c.merged_skip) return c;
              if (ci === bestCol) {
                return Object.assign({}, c, { paragraphs: c.paragraphs.slice(pSplit) });
              }
              return {
                colspan: c.colspan || 1,
                rowspan: 1,
                valign: c.valign || 'top',
                paragraphs: [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }],
              };
            }),
          };
          const partA = Object.assign({}, tblBlk, {
            id: grpId + '_p' + partBase,
            auto_split_group: grpId,
            auto_split_part: partBase,
            space_after_pt: 0,
            rows: rows.slice(0, overRi).concat([partARow]),
          });
          const partB = Object.assign({}, tblBlk, {
            id: grpId + '_p' + (partBase + 1),
            auto_split_group: grpId,
            auto_split_part: partBase + 1,
            space_before_pt: 0,
            rows: [partBRow].concat(rows.slice(overRi + 1)),
          });
          if (!tableHasSubstantialText(partB)) return null;
          return { partA: partA, partB: partB };
        }
      }
    }

    // Row-boundary split (for BOTH borderless & bordered tables, repeating header row on bordered continuation)
    const hasHeaderRow = !isBorderless && rows.length > 1 && Boolean(rows[0].is_header);
    const minSplitRi = hasHeaderRow ? 2 : 1;
    if (overRi >= minSplitRi) {
      const partA = Object.assign({}, tblBlk, {
        id: grpId + '_p' + partBase,
        auto_split_group: grpId,
        auto_split_part: partBase,
        space_after_pt: 0,
        rows: rows.slice(0, overRi),
      });
      const contRows = hasHeaderRow
        ? [clone(rows[0])].concat(rows.slice(overRi))
        : rows.slice(overRi);
      const partB = Object.assign({}, tblBlk, {
        id: grpId + '_p' + (partBase + 1),
        auto_split_group: grpId,
        auto_split_part: partBase + 1,
        auto_split_repeat_header: hasHeaderRow || undefined,
        space_before_pt: 0,
        rows: contRows,
      });
      if (!hasHeaderRow && !tableHasSubstantialText(partB)) return null;
      return { partA: partA, partB: partB };
    }

    return null;
  }

  function updatePageOverflowGuides() {
    if (!sheetsWrap) return;
    const lim = getSheetBodyLimitPx(false);
    sheetsWrap.querySelectorAll('.tce-page-limit-line').forEach(function (n) { n.remove(); });
    sheetsWrap.querySelectorAll('.tce-sheet').forEach(function (sh, sIdx) {
      if (sh.scrollHeight > lim.paperBottomY + 8) {
        const line = h('div', { className: 'tce-page-limit-line no-print', style: 'top:' + lim.paperBottomY.toFixed(1) + 'px;' }, [
          h('span', { text: 'Blok melebihi 1 halaman penuh (Hal. ' + (sIdx + 1) + ') — kecilkan ukuran teks atau pecah blok' }),
        ]);
        sh.appendChild(line);
      }
    });
  }

  function captureActiveCaretState() {
    const active = document.activeElement;
    if (!active || !sheetsWrap || !sheetsWrap.contains(active) || !selectedParaRef) return null;
    const sel = window.getSelection ? window.getSelection() : null;
    if (!sel || sel.rangeCount === 0 || !active.contains(sel.getRangeAt(0).startContainer)) return null;
    return {
      paraObj: selectedParaRef,
      offset: getCaretTextOffset(active, sel.getRangeAt(0)),
    };
  }

  function restoreActiveCaretState(st) {
    if (!st || !st.paraObj) return;
    const target = paraDomMap.get(st.paraObj);
    if (target && document.body.contains(target)) {
      setCaretInEditable(target, st.offset);
      lastEditableEl = target;
      selectedParaEl = target;
      selectedParaRef = st.paraObj;
    }
  }

  function autoPaginateLive(opts) {
    if (isAutoPaginating || !sheetsWrap) return false;
    const o = opts || {};
    isAutoPaginating = true;
    const savedCaret = o.preserveCaret ? captureActiveCaretState() : null;
    const beforeJson = JSON.stringify(blocks);
    let inserted = 0;

    try {
      const mergedAny = mergeAutoSplitTablesAndCleanBreaks();
      renderAll();

      const MAX_PASSES = 8;
      for (let pass = 0; pass < MAX_PASSES; pass++) {
        const limWithCw = getSheetBodyLimitPx(true);
        const limNoCw = getSheetBodyLimitPx(false);
        const sheets = Array.from(sheetsWrap.querySelectorAll('.tce-sheet'));
        let didSplit = false;

        for (let sIdx = 0; sIdx < sheets.length; sIdx++) {
          const sh = sheets[sIdx];
          const bNodes = Array.from(sh.querySelectorAll(':scope > .tce-block'));
          if (bNodes.length === 0) continue;

          // First check if the sheet fits comfortably without needing a catchword break
          const lastNode = bNodes[bNodes.length - 1];
          const sheetEndY = relTopInSheet(lastNode, sh) + (lastNode.offsetHeight || 0);
          if (sheetEndY <= limNoCw.maxBottomY + 2) {
            continue;
          }

          // Walk atomic groups inside this sheet and split at the first group crossing limWithCw.maxBottomY
          let ni = 0;
          while (ni < bNodes.length) {
            const bIdx = Number(bNodes[ni].dataset.blockIdx);
            if (!Number.isFinite(bIdx)) { ni++; continue; }
            const grpEndIdx = getAtomicGroupEnd(bIdx, blocks);
            let groupLastNodeIdx = ni;
            while (groupLastNodeIdx + 1 < bNodes.length && Number(bNodes[groupLastNodeIdx + 1].dataset.blockIdx) <= grpEndIdx) {
              groupLastNodeIdx++;
            }
            const gLastNode = bNodes[groupLastNodeIdx];
            const gBot = relTopInSheet(gLastNode, sh) + (gLastNode.offsetHeight || 0);

            if (gBot > limWithCw.maxBottomY + 2) {
              const blk = blocks[bIdx];
              // Case 1: rich_table (borderless paragraph/row split, or bordered row split with repeated header)
              if (blk && blk.type === 'rich_table' && grpEndIdx === bIdx) {
                const splitRes = splitBorderlessTableAtLimit(bIdx, bNodes[ni], sh, limWithCw.maxBottomY);
                if (splitRes) {
                  const cw = extractCatchwordText(splitRes.partB);
                  blocks.splice(bIdx, 1, splitRes.partA, {
                    id: 'pb_auto_' + Date.now().toString(36) + '_' + inserted,
                    type: 'page_break',
                    is_lampiran: false,
                    auto_catchword: true,
                    catchword: cw,
                  }, splitRes.partB);
                  inserted++;
                  didSplit = true;
                  break;
                }
              }
              // Case 2: Whole atomic group (e.g., TTD cluster or paragraph) overflows — only break if not first item on sheet
              if (ni > 0) {
                const cw = extractCatchwordText(blocks[bIdx]);
                blocks.splice(bIdx, 0, {
                  id: 'pb_auto_' + Date.now().toString(36) + '_' + inserted,
                  type: 'page_break',
                  is_lampiran: false,
                  auto_catchword: true,
                  catchword: cw,
                });
                inserted++;
                didSplit = true;
                break;
              }
            }
            ni = groupLastNodeIdx + 1;
          }
          if (didSplit) {
            renderAll();
            break;
          }
        }
        if (!didSplit) break;
      }

      refreshCatchwordsInPlace();
      const afterJson = JSON.stringify(blocks);
      const changed = afterJson !== beforeJson || mergedAny;
      if (changed && o.markDirtyOnChange && mode !== 'preview') {
        markDirty(false);
      }
      if (o.toastResult) {
        if (inserted > 0) {
          toast(inserted + ' pemisah halaman & kata penyambung diperbarui otomatis.', 'success', 'Paginasi Otomatis');
        } else {
          toast('Semua halaman sudah muat dan kata penyambung mutakhir.', 'info', 'Paginasi Otomatis');
        }
      }
      return changed;
    } finally {
      isAutoPaginating = false;
      if (savedCaret) {
        restoreActiveCaretState(savedCaret);
      }
    }
  }

  function needsPaginationPass() {
    if (!sheetsWrap) return false;
    const limNoCw = getSheetBodyLimitPx(false);
    const limWithCw = getSheetBodyLimitPx(true);
    const sheets = Array.from(sheetsWrap.querySelectorAll('.tce-sheet'));

    for (let sIdx = 0; sIdx < sheets.length; sIdx++) {
      const sh = sheets[sIdx];
      const bNodes = Array.from(sh.querySelectorAll(':scope > .tce-block'));
      if (bNodes.length === 0) continue;
      const lastNode = bNodes[bNodes.length - 1];
      const hasCw = sh.dataset.hasCatchword === '1';
      const limit = hasCw ? limWithCw.maxBottomY : limNoCw.maxBottomY;
      const bottomY = relTopInSheet(lastNode, sh) + (lastNode.offsetHeight || 0);
      if (bottomY > limit + 4) return true;

      // Underflow hysteresis: only pull content back from the next auto-broken sheet if >= 40px free
      if (hasCw && sIdx + 1 < sheets.length && (limWithCw.maxBottomY - bottomY) >= 40) {
        return true;
      }
    }
    return false;
  }

  function scheduleAutoPaginate(delayMs) {
    if (autoPagTimer) clearTimeout(autoPagTimer);
    autoPagTimer = setTimeout(function () {
      autoPagTimer = null;
      if (needsPaginationPass()) {
        autoPaginateLive({ preserveCaret: true, markDirtyOnChange: true });
      } else {
        refreshCatchwordsInPlace();
      }
    }, typeof delayMs === 'number' ? delayMs : 450);
  }

  function autoPaginateCatchwords() {
    autoPaginateLive({ preserveCaret: false, markDirtyOnChange: true, toastResult: true });
  }

  function renderAll() {
    if (!sheetsWrap) return;
    sheetsWrap.replaceChildren();
    const dims = paperDims();
    const m = pageStyle.margins_mm || { top: 20, right: 20, bottom: 20, left: 25 };
    const sheetStyle = 'width:' + dims.w + 'mm;min-height:' + dims.h + 'mm;padding:' + m.top + 'mm ' + m.right + 'mm ' + m.bottom + 'mm ' + m.left + 'mm;'
      + 'font-family:' + cssFontStack(pageStyle.font_family) + ';font-size:' + pageStyle.font_size_pt + 'pt;line-height:' + pageStyle.line_height + ';';

    let curSheet = null;
    const ensureSheet = function () {
      if (!curSheet) {
        curSheet = h('article', {
          className: 'tce-sheet doc-canvas-sheet page-sheet' + (mode === 'preview' ? ' is-preview-mode' : ''),
          style: sheetStyle + 'display:flex;flex-direction:column;',
          'data-pdf-paper': pageStyle.paper_size || 'A4',
          'data-pdf-orientation': pageStyle.orientation || 'portrait',
          'data-pdf-margin-top': String(m.top ?? 15),
          'data-pdf-margin-right': String(m.right ?? 20),
          'data-pdf-margin-bottom': String(m.bottom ?? 15),
          'data-pdf-margin-left': String(m.left ?? 25),
          'data-pdf-footer': '0',
          'data-pdf-exact-page': '1',
        });
        const guide = h('div', {
          className: 'tce-margin-guide no-print',
          'aria-hidden': 'true',
          style: 'top:' + m.top + 'mm;right:' + m.right + 'mm;bottom:' + m.bottom + 'mm;left:' + m.left + 'mm;',
        }, [
          h('span', { className: 'tce-crop-tl' }),
          h('span', { className: 'tce-crop-tr' }),
          h('span', { className: 'tce-crop-bl' }),
          h('span', { className: 'tce-crop-br' }),
          h('span', { className: 'tce-margin-label', text: (pageStyle.paper_size || 'A4') + ' • ' + m.top + '/' + m.right + '/' + m.bottom + '/' + m.left + 'mm' }),
        ]);
        curSheet.appendChild(guide);
        sheetsWrap.appendChild(curSheet);
      }
      return curSheet;
    };

    blocks.forEach(function (block, idx) {
      if (!block || typeof block !== 'object') return;
      if (block.type === 'page_break') {
        const isLamp = Boolean(block.is_lampiran);
        let cw = escStr(block.catchword || '').trim();
        if (!isLamp && !block.catchword_manual && cw === '') {
          const nb = nextContentBlockAfter(idx);
          if (nb) {
            cw = extractCatchwordText(nb);
            block.catchword = cw;
          }
        }
        if (curSheet && !isLamp && cw !== '') {
          curSheet.dataset.hasCatchword = '1';
          const cwEl = makePlainEditable('div', cw, function (v) {
            const cleaned = escStr(v).trim();
            block.catchword = cleaned;
            block.catchword_manual = cleaned !== '';
          }, {
            className: 'tce-sheet-catchword',
            label: 'Kata Penyambung Kanan Bawah',
            singleLine: true,
          });
          curSheet.appendChild(cwEl);
        }
        const div = h('div', { className: 'tce-pb-divider no-print', style: 'max-width:' + dims.w + 'mm;' }, [
          h('span', { text: isLamp ? 'Pemisah Lampiran (Tanpa Kata Penyambung)' : ('Pemisah Halaman' + (cw ? ' • Kata Penyambung: ' + cw : '')) }),
        ]);
        if (mode !== 'preview') {
          if (!isLamp) {
            const cwBtn = h('button', { type: 'button', className: 'tce-inline-btn', text: cw ? 'Ubah Kata' : '+ Kata Penyambung' });
            cwBtn.addEventListener('click', function () {
              const nextBlk = blocks[idx + 1];
              block.catchword = extractCatchwordText(nextBlk) || 'Demikian…';
              markDirty(true);
              renderAll();
            });
            div.appendChild(cwBtn);
          }
          const del = h('button', { type: 'button', className: 'tce-inline-btn is-danger', text: 'Hapus' });
          del.addEventListener('click', function () { blocks.splice(idx, 1); markDirty(true); renderAll(); });
          div.appendChild(del);
        }
        sheetsWrap.appendChild(div);
        curSheet = null;
        return;
      }
      const sh = ensureSheet();
      sh.appendChild(wrapBlock(block, idx, renderBlockContent(block, idx)));
    });

    if (blocks.length === 0) ensureSheet();
    renderRuler();
    fitZoom();
    syncTableDock();
    syncTableMenu();
    scheduleWordCount();
    requestAnimationFrame(updatePageOverflowGuides);
  }

  // ---- Interactive Horizontal Word Ruler ----
  let rulerHandles = null;
  let guideLineEl = null;
  let tooltipEl = null;

  function ensureRulerOverlay() {
    if (!guideLineEl) {
      guideLineEl = h('div', { className: 'tce-ruler-guide-line no-print' });
      document.body.appendChild(guideLineEl);
    }
    if (!tooltipEl) {
      tooltipEl = h('div', { className: 'tce-ruler-tooltip no-print' });
      document.body.appendChild(tooltipEl);
    }
  }

  function renderRuler() {
    if (!rulerSticky) return;
    rulerSticky.replaceChildren();
    const dims = paperDims();
    const m = pageStyle.margins_mm || { top: 20, right: 20, bottom: 20, left: 25 };
    const totalPx = dims.w * PX_PER_MM;
    const leftPx = Number(m.left || 0) * PX_PER_MM;
    const rightPx = Number(m.right || 0) * PX_PER_MM;
    const printableCm = Math.max(4, (dims.w - Number(m.left || 0) - Number(m.right || 0)) / 10);

    const bar = h('div', {
      className: 'tce-ruler-bar',
      style: 'width:' + totalPx.toFixed(1) + 'px;',
    });
    bar.appendChild(h('div', { className: 'tce-ruler-margin is-left', style: 'width:' + leftPx.toFixed(1) + 'px;' }));
    bar.appendChild(h('div', { className: 'tce-ruler-margin is-right', style: 'width:' + rightPx.toFixed(1) + 'px;' }));

    const steps = Math.floor(printableCm * 4);
    for (let i = 0; i <= steps; i++) {
      const cm = i / 4;
      const x = leftPx + cm * PX_PER_CM;
      const isMajor = (i % 4 === 0);
      const isHalf = (!isMajor && i % 2 === 0);
      bar.appendChild(h('div', {
        className: 'tce-ruler-tick ' + (isMajor ? 'is-major' : (isHalf ? 'is-half' : 'is-quarter')),
        style: 'left:' + x.toFixed(1) + 'px;',
      }));
      if (isMajor && cm > 0 && cm < printableCm - 0.15) {
        bar.appendChild(h('span', {
          className: 'tce-ruler-num',
          style: 'left:' + x.toFixed(1) + 'px;',
          text: String(Math.round(cm)),
        }));
      }
    }

    const hFirst = h('div', { className: 'tce-ruler-handle is-first-line', title: 'Indent Baris Pertama (seret)' });
    const hHang = h('div', { className: 'tce-ruler-handle is-hanging', title: 'Indent Gantung / Hanging (seret)' });
    const hLeftAll = h('div', { className: 'tce-ruler-handle is-left-all', title: 'Indent Kiri Blok Paragraf (seret)' });
    const hRight = h('div', { className: 'tce-ruler-handle is-right', title: 'Indent Kanan Paragraf (seret)' });

    [
      { el: hFirst, kind: 'firstLine' },
      { el: hHang, kind: 'hanging' },
      { el: hLeftAll, kind: 'leftAll' },
      { el: hRight, kind: 'rightIndent' },
    ].forEach(function (item) {
      bindRulerHandleDrag(item.el, item.kind, bar, leftPx, printableCm);
      bar.appendChild(item.el);
    });

    rulerHandles = { bar: bar, hFirst: hFirst, hHang: hHang, hLeftAll: hLeftAll, hRight: hRight, leftPx: leftPx, printableCm: printableCm };
    rulerSticky.appendChild(bar);
    syncRulerHandles();
  }

  function ensureActiveParaForRuler() {
    if (selectedParaRef && selectedParaEl && document.body.contains(selectedParaEl)) return true;
    if (selectedParaRef) {
      const blkElSel = selectedBlockIdx >= 0 && sheetsWrap
        ? sheetsWrap.querySelector('.tce-block[data-block-idx="' + selectedBlockIdx + '"]')
        : null;
      const domSel = blkElSel ? (blkElSel.querySelector('[data-rich-editable="1"]') || blkElSel.querySelector('[contenteditable]')) : null;
      if (domSel) {
        selectedParaEl = domSel;
        return true;
      }
    }
    const idx = blocks.findIndex(function (b) { return b && (b.type === 'rich_paragraph' || b.type === 'paragraf'); });
    if (idx >= 0) {
      selectedBlockIdx = idx;
      selectedParaRef = blocks[idx];
      const blkEl = sheetsWrap ? sheetsWrap.querySelector('.tce-block[data-block-idx="' + idx + '"]') : null;
      selectedParaEl = blkEl ? (blkEl.querySelector('[data-rich-editable="1"]') || blkEl.querySelector('[contenteditable]')) : null;
      highlightSelectedBlock();
      return true;
    }
    toast('Klik sebuah paragraf di kertas terlebih dahulu.', 'info', 'Penggaris');
    return false;
  }

  function syncRulerHandles() {
    if (!rulerHandles) return;
    const ind = readParaIndents(selectedParaRef);
    const lp = rulerHandles.leftPx;
    const pc = rulerHandles.printableCm;
    const leftX = lp + ind.left * PX_PER_CM;
    const firstX = lp + (ind.left + ind.first) * PX_PER_CM;
    const rightX = lp + (pc - ind.right) * PX_PER_CM;
    rulerHandles.hFirst.style.left = firstX.toFixed(1) + 'px';
    rulerHandles.hHang.style.left = leftX.toFixed(1) + 'px';
    rulerHandles.hLeftAll.style.left = leftX.toFixed(1) + 'px';
    rulerHandles.hRight.style.left = rightX.toFixed(1) + 'px';
  }

  function bindRulerHandleDrag(handleEl, kind, bar, leftPx, printableCm) {
    handleEl.addEventListener('pointerdown', function (ev) {
      if (mode === 'preview') return;
      if (!ensureActiveParaForRuler()) return;
      ev.preventDefault();
      ev.stopPropagation();
      ensureRulerOverlay();
      handleEl.setPointerCapture(ev.pointerId);

      const startInd = readParaIndents(selectedParaRef);
      const barRect = bar.getBoundingClientRect();
      const snap = ev.shiftKey ? 0.05 : 0.1;
      const quant = function (v) { return Math.round(v / snap) * snap; };

      const onMove = function (mv) {
        const curRect = bar.getBoundingClientRect();
        const scale = curRect.width / Math.max(1, bar.offsetWidth || curRect.width);
        const cmPos = ((mv.clientX - curRect.left) / Math.max(0.2, scale) - leftPx) / PX_PER_CM;

        let newLeft = startInd.left;
        let newRight = startInd.right;
        let newFirst = startInd.first;
        let readout = '';
        let guideCm = cmPos;

        if (kind === 'firstLine') {
          const absFirst = Math.max(0, Math.min(printableCm - startInd.right - 1.5, quant(cmPos)));
          newFirst = absFirst - startInd.left;
          guideCm = absFirst;
          readout = 'Baris 1: ' + absFirst.toFixed(2) + ' cm';
        } else if (kind === 'hanging') {
          const absFirstPinned = startInd.left + startInd.first;
          newLeft = Math.max(0, Math.min(printableCm - startInd.right - 1.5, quant(cmPos)));
          newFirst = absFirstPinned - newLeft;
          guideCm = newLeft;
          readout = 'Indent Kiri: ' + newLeft.toFixed(2) + ' cm';
        } else if (kind === 'leftAll') {
          newLeft = Math.max(0, Math.min(printableCm - startInd.right - 1.5, quant(cmPos)));
          newFirst = startInd.first;
          guideCm = newLeft;
          readout = 'Kiri: ' + newLeft.toFixed(2) + ' cm';
        } else if (kind === 'rightIndent') {
          const absRight = Math.max(startInd.left + 2, Math.min(printableCm, quant(cmPos)));
          newRight = Math.max(0, printableCm - absRight);
          guideCm = absRight;
          readout = 'Kanan: ' + newRight.toFixed(2) + ' cm';
        }

        writeParaIndents(selectedParaRef, newLeft, newRight, newFirst);
        applyLiveParaIndentDom(selectedParaEl, selectedParaRef);
        syncRulerHandles();
        syncBlockToolbar(selectedParaRef);

        const screenX = curRect.left + (leftPx + guideCm * PX_PER_CM) * scale;
        guideLineEl.style.display = 'block';
        guideLineEl.style.left = screenX.toFixed(1) + 'px';
        tooltipEl.style.display = 'block';
        tooltipEl.style.left = (screenX + 8) + 'px';
        tooltipEl.style.top = (barRect.bottom + 6) + 'px';
        tooltipEl.textContent = readout;
      };

      const onUp = function (upEv) {
        handleEl.removeEventListener('pointermove', onMove);
        handleEl.removeEventListener('pointerup', onUp);
        handleEl.removeEventListener('pointercancel', onUp);
        try { handleEl.releasePointerCapture(upEv.pointerId); } catch (e) {}
        if (guideLineEl) guideLineEl.style.display = 'none';
        if (tooltipEl) tooltipEl.style.display = 'none';
        markDirty(true);
      };

      handleEl.addEventListener('pointermove', onMove);
      handleEl.addEventListener('pointerup', onUp);
      handleEl.addEventListener('pointercancel', onUp);
    });
  }

  function fitZoom() {
    if (!desk || !sheetsWrap) return;
    const dims = paperDims();
    const sheetPx = dims.w * PX_PER_MM;
    const avail = Math.max(300, desk.clientWidth - 40);
    const scale = zoomMode === 'auto'
      ? Math.min(1, Math.max(0.45, avail / sheetPx))
      : Math.max(0.5, Math.min(1.5, parseFloat(zoomMode) || 1));
    currentZoom = scale;
    sheetsWrap.style.transform = Math.abs(scale - 1) > 0.005 ? 'scale(' + scale.toFixed(3) + ')' : 'none';
    if (rulerHandles && rulerHandles.bar) {
      rulerHandles.bar.style.transform = Math.abs(scale - 1) > 0.005 ? 'scale(' + scale.toFixed(3) + ')' : 'none';
    }
    if (zoomPctEl) zoomPctEl.textContent = Math.round(scale * 100) + '%';
    app.querySelectorAll('[data-tce-zoom]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-tce-zoom') === zoomMode);
    });
  }

  function syncPageToolbar() {
    if (fontSel) {
      const f = String(pageStyle.font_family || 'Arial');
      if (!Array.from(fontSel.options).some(function (o) { return o.value.toLowerCase() === f.toLowerCase(); })) {
        fontSel.insertBefore(h('option', { value: f, text: f }), fontSel.firstChild);
      }
      fontSel.value = f;
    }
    if (fontSizeInput) fontSizeInput.value = String(pageStyle.font_size_pt || 11);
    if (lhSel) {
      const lh = String(pageStyle.line_height || 1.15);
      let matched = Array.from(lhSel.options).find(function (o) { return Math.abs(parseFloat(o.value) - parseFloat(lh)) < 0.03; });
      if (matched) lhSel.value = matched.value;
    }
    if (pageSummaryEl) {
      const m = pageStyle.margins_mm || {};
      pageSummaryEl.textContent = (pageStyle.paper_size || 'A4') + ' ' + (pageStyle.orientation === 'landscape' ? 'L' : 'P')
        + ' • ' + (m.top ?? 20) + '/' + (m.right ?? 20) + '/' + (m.bottom ?? 20) + '/' + (m.left ?? 25) + 'mm';
    }
    const metaOrient = document.getElementById('tceMetaOrient');
    if (metaOrient) metaOrient.value = pageStyle.orientation || 'portrait';
    const metaKop = document.getElementById('tceMetaUseKop');
    if (metaKop) metaKop.value = useKop ? '1' : '0';
  }

  const ALIGN_ICON_PATHS = {
    left: '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/>',
    center: '<line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/>',
    right: '<line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/>',
    justify: '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
  };

  function setAlignIcon(al) {
    if (!alignActiveIcon) return;
    const modeKey = ALIGN_ICON_PATHS[al] ? al : 'left';
    alignActiveIcon.replaceChildren();
    const lines = modeKey === 'left'
      ? [[3, 6, 21, 6], [3, 12, 15, 12], [3, 18, 18, 18]]
      : (modeKey === 'center'
        ? [[3, 6, 21, 6], [6, 12, 18, 12], [4, 18, 20, 18]]
        : (modeKey === 'right'
          ? [[3, 6, 21, 6], [9, 12, 21, 12], [6, 18, 21, 18]]
          : [[3, 6, 21, 6], [3, 12, 21, 12], [3, 18, 21, 18]]));
    lines.forEach(function (pts) {
      const ln = document.createElementNS('http://www.w3.org/2000/svg', 'line');
      ln.setAttribute('x1', String(pts[0]));
      ln.setAttribute('y1', String(pts[1]));
      ln.setAttribute('x2', String(pts[2]));
      ln.setAttribute('y2', String(pts[3]));
      alignActiveIcon.appendChild(ln);
    });
  }

  function syncToolbarFormatActiveState(st) {
    if (boldBtn) boldBtn.classList.toggle('is-active', Boolean(st.bold));
    if (italicBtn) italicBtn.classList.toggle('is-active', Boolean(st.italic));
    if (underlineBtn) underlineBtn.classList.toggle('is-active', Boolean(st.underline));
    if (strikeBtn) strikeBtn.classList.toggle('is-active', Boolean(st.strike));
    if (supBtn) supBtn.classList.toggle('is-active', Boolean(st.sup));
    if (subBtn) subBtn.classList.toggle('is-active', Boolean(st.sub));
    if (colorBar) colorBar.style.background = st.color || '#000000';
  }

  function syncToolbarFromCaret() {
    if (!lastEditableEl || !sheetsWrap || !sheetsWrap.contains(lastEditableEl)) return;
    const sel = window.getSelection ? window.getSelection() : null;
    let node = (sel && sel.rangeCount > 0 && lastEditableEl.contains(sel.getRangeAt(0).startContainer))
      ? sel.getRangeAt(0).startContainer
      : lastEditableEl;
    if (node.nodeType === 3) node = node.parentElement || lastEditableEl;

    const st = { bold: false, italic: false, underline: false, strike: false, sup: false, sub: false, color: '#000000', font: null, size_pt: null };
    let cur = node;
    while (cur && cur !== lastEditableEl.parentElement) {
      if (cur.nodeType === 1) {
        const tg = cur.tagName.toUpperCase();
        if (tg === 'B' || tg === 'STRONG') st.bold = true;
        if (tg === 'I' || tg === 'EM') st.italic = true;
        if (tg === 'U') st.underline = true;
        if (tg === 'S' || tg === 'STRIKE' || tg === 'DEL') st.strike = true;
        if (tg === 'SUP') st.sup = true;
        if (tg === 'SUB') st.sub = true;
        if (cur.dataset) {
          if (!st.font && cur.dataset.runFont) st.font = cur.dataset.runFont;
          if (!st.size_pt && cur.dataset.runSize) st.size_pt = parseFloat(cur.dataset.runSize);
          if (st.color === '#000000' && cur.dataset.runColor) st.color = cur.dataset.runColor;
        }
      }
      if (cur === lastEditableEl) break;
      cur = cur.parentElement;
    }
    syncToolbarFormatActiveState(st);
    const effFont = st.font || pageStyle.font_family || 'Arial';
    if (fontSel) {
      if (!Array.from(fontSel.options).some(function (o) { return o.value.toLowerCase() === effFont.toLowerCase(); })) {
        fontSel.insertBefore(h('option', { value: effFont, text: effFont }), fontSel.firstChild);
      }
      fontSel.value = effFont;
    }
    const effSize = st.size_pt || pageStyle.font_size_pt || 11;
    if (fontSizeInput) fontSizeInput.value = String(effSize);
    if (selectedParaRef) {
      setAlignIcon(selectedParaRef.align || 'left');
    }
  }

  function syncBlockToolbar(paraObj) {
    if (!paraObj) return;
    const al = paraObj.align || 'left';
    alignBtns.forEach(function (b) {
      b.classList.toggle('is-active', b.dataset.tceAlign === al);
    });
    setAlignIcon(al);
    if (sbInput) sbInput.value = String(paraObj.space_before_pt ?? 0);
    if (saInput) saInput.value = String(paraObj.space_after_pt ?? 0);
    if (indInput) indInput.value = String(paraObj.indent_left_cm ?? paraObj.indent_cm ?? 0);
    if (lhSel) {
      const lh = String(paraObj.line_height || pageStyle.line_height || 1.15);
      const matched = Array.from(lhSel.options).find(function (o) { return Math.abs(parseFloat(o.value) - parseFloat(lh)) < 0.03; });
      if (matched) lhSel.value = matched.value;
    }
  }

  function insertBlockAt(pos, type) {
    const uid = type.slice(0, 4) + '_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5);
    const map = {
      rich_paragraph: { id: uid, type: 'rich_paragraph', runs: [{ text: 'Paragraf baru...', bold: false, italic: false, underline: false }], align: 'justify', space_before_pt: 0, space_after_pt: 4, line_height: Number(pageStyle.line_height || 1.15) },
      subjudul: { id: uid, type: 'subjudul', text: 'Subjudul Baru', editable: true },
      pasal: { id: uid, type: 'pasal', nomor: 'Pasal Baru', judul: 'JUDUL PASAL' },
      daftar: { id: uid, type: 'daftar', style: 'number', start: 1, indent_cm: 0, items: [{ text: 'Poin pertama' }], editable: true },
      rich_table: {
        id: uid,
        type: 'rich_table',
        bordered: 'all',
        col_widths_pct: [50, 50],
        space_before_pt: 2,
        space_after_pt: 6,
        rows: [
          { is_header: true, cells: [
            { colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [{ text: 'Kolom 1', bold: true, italic: false, underline: false }], align: 'center', space_before_pt: 0, space_after_pt: 0 }] },
            { colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [{ text: 'Kolom 2', bold: true, italic: false, underline: false }], align: 'center', space_before_pt: 0, space_after_pt: 0 }] },
          ] },
          { is_header: false, cells: [
            { colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [{ text: '', bold: false, italic: false, underline: false }], align: 'left', space_before_pt: 0, space_after_pt: 0 }] },
            { colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [{ text: '', bold: false, italic: false, underline: false }], align: 'left', space_before_pt: 0, space_after_pt: 0 }] },
          ] },
        ],
      },
      page_break: { id: uid, type: 'page_break' },
      repeater_pegawai: {
        id: uid,
        type: 'repeater_table',
        source: 'pegawai_list',
        bordered: 'all',
        show_header: true,
        space_before_pt: 4,
        space_after_pt: 6,
        columns: (BOOT.repeater_sources && BOOT.repeater_sources.pegawai_list && Array.isArray(BOOT.repeater_sources.pegawai_list.columns))
          ? clone(BOOT.repeater_sources.pegawai_list.columns)
          : [
              { key: 'no', header: 'No', align: 'center', width_pct: 6 },
              { key: 'nama_lengkap', header: 'Nama', align: 'left', width_pct: 28 },
              { key: 'nip', header: 'NIP', align: 'center', width_pct: 20 },
              { key: 'pangkat_golongan', header: 'Pangkat / Gol', align: 'left', width_pct: 18 },
              { key: 'jabatan', header: 'Jabatan', align: 'left', width_pct: 18 },
              { key: 'keterangan', header: 'Ket.', align: 'left', width_pct: 10 },
            ],
      },
    };
    const newBlk = map[type] || map.rich_paragraph;
    const at = Math.max(0, Math.min(blocks.length, pos));
    blocks.splice(at, 0, newBlk);
    selectedBlockIdx = at;
    markDirty(true);
    renderAll();
  }

  function stripInnerProp(rootNode, prop) {
    if (!rootNode || !rootNode.querySelectorAll) return;
    const nodes = Array.from(rootNode.querySelectorAll('*'));
    nodes.forEach(function (el) {
      const tg = el.tagName.toUpperCase();
      if (prop === 'font') {
        if (el.dataset && el.dataset.runFont) delete el.dataset.runFont;
        if (el.style) el.style.fontFamily = '';
      } else if (prop === 'size_pt') {
        if (el.dataset && el.dataset.runSize) delete el.dataset.runSize;
        if (el.style) el.style.fontSize = '';
      } else if (prop === 'color') {
        if (el.dataset && el.dataset.runColor) delete el.dataset.runColor;
        if (el.style) el.style.color = '';
      } else if (prop === 'strike' && (tg === 'S' || tg === 'STRIKE' || tg === 'DEL')) {
        while (el.firstChild) el.parentNode.insertBefore(el.firstChild, el);
        el.remove();
      } else if ((prop === 'sup' || prop === 'sub') && (tg === 'SUP' || tg === 'SUB')) {
        while (el.firstChild) el.parentNode.insertBefore(el.firstChild, el);
        el.remove();
      }
    });
  }

  function applySelectionRunStyle(props) {
    if (mode === 'preview') return false;
    if (lastEditableEl && lastEditableEl.dataset.richEditable === '1' && sheetsWrap && sheetsWrap.contains(lastEditableEl)) {
      const sel = window.getSelection ? window.getSelection() : null;
      const hasRange = Boolean(lastRange && lastEditableEl.contains(lastRange.commonAncestorContainer) && !lastRange.collapsed);
      if (hasRange && sel) {
        lastEditableEl.focus();
        sel.removeAllRanges();
        sel.addRange(lastRange);
        const range = sel.getRangeAt(0);
        const frag = range.extractContents();

        if (props.clear) {
          const plain = document.createTextNode(frag.textContent || '');
          range.insertNode(plain);
          const nr = document.createRange();
          nr.selectNodeContents(plain);
          sel.removeAllRanges();
          sel.addRange(nr);
          lastRange = nr.cloneRange();
        } else {
          Object.keys(props).forEach(function (k) { stripInnerProp(frag, k); });
          let wrap = null;
          if (props.strike) {
            wrap = document.createElement('s');
          } else if (props.sup) {
            wrap = document.createElement('sup');
          } else if (props.sub) {
            wrap = document.createElement('sub');
          } else {
            wrap = document.createElement('span');
            if (props.font) {
              wrap.dataset.runFont = props.font;
              wrap.style.fontFamily = cssFontStack(props.font);
            }
            if (props.size_pt) {
              wrap.dataset.runSize = String(props.size_pt);
              wrap.style.fontSize = props.size_pt + 'pt';
            }
            if (Object.prototype.hasOwnProperty.call(props, 'color')) {
              const hx = sanitizeHex(props.color);
              if (hx) {
                wrap.dataset.runColor = hx;
                wrap.style.color = hx;
              }
            }
          }
          wrap.appendChild(frag);
          range.insertNode(wrap);
          const nr = document.createRange();
          nr.selectNodeContents(wrap);
          sel.removeAllRanges();
          sel.addRange(nr);
          lastRange = nr.cloneRange();
        }
        if (selectedParaRef) {
          selectedParaRef.runs = extractRunsFromDom(lastEditableEl);
        }
        markDirty(true);
        syncToolbarFromCaret();
        return true;
      }

      // Collapsed caret inside a paragraph/cell: apply ONLY to active paragraph (never global!)
      if (selectedParaRef && Array.isArray(selectedParaRef.runs)) {
        selectedParaRef.runs = extractRunsFromDom(lastEditableEl);
        selectedParaRef.runs.forEach(function (r) {
          if (props.clear) {
            r.bold = false; r.italic = false; r.underline = false;
            delete r.strike; delete r.sup; delete r.sub; delete r.color; delete r.font; delete r.size_pt;
            return;
          }
          if (props.font) r.font = props.font;
          if (props.size_pt) r.size_pt = props.size_pt;
          if (Object.prototype.hasOwnProperty.call(props, 'color')) {
            const hx = sanitizeHex(props.color);
            if (hx) r.color = hx; else delete r.color;
          }
          if (props.strike) r.strike = !r.strike;
          if (props.sup) { r.sup = !r.sup; delete r.sub; }
          if (props.sub) { r.sub = !r.sub; delete r.sup; }
        });
        selectedParaRef.runs = mergeRuns(selectedParaRef.runs);
        populateRunsIntoEl(lastEditableEl, selectedParaRef.runs);
        placeCaretAtEnd(lastEditableEl);
        markDirty(true);
        syncToolbarFromCaret();
        return true;
      }
    }
    return false;
  }

  function applyCaseTransform(kind) {
    if (mode === 'preview' || !lastEditableEl || !sheetsWrap || !sheetsWrap.contains(lastEditableEl)) {
      toast('Sorot teks atau klik paragraf terlebih dahulu.', 'info', 'Kapitalisasi');
      return;
    }
    const xf = function (s) {
      if (kind === 'upper') return s.toUpperCase();
      if (kind === 'lower') return s.toLowerCase();
      if (kind === 'title') return s.toLowerCase().replace(/\b\w/g, function (c) { return c.toUpperCase(); });
      return s.toLowerCase().replace(/(^\s*\w|[.!?]\s+\w)/g, function (c) { return c.toUpperCase(); });
    };
    const sel = window.getSelection ? window.getSelection() : null;
    if (lastRange && lastEditableEl.contains(lastRange.commonAncestorContainer) && !lastRange.collapsed && sel) {
      lastEditableEl.focus();
      sel.removeAllRanges();
      sel.addRange(lastRange);
      const frag = lastRange.extractContents();
      const w = document.createTreeWalker(frag, NodeFilter.SHOW_TEXT, null);
      let n = w.nextNode();
      while (n) { n.nodeValue = xf(n.nodeValue || ''); n = w.nextNode(); }
      const holder = document.createElement('span');
      holder.appendChild(frag);
      lastRange.insertNode(holder);
      const first = holder.firstChild;
      const last = holder.lastChild;
      while (holder.firstChild) holder.parentNode.insertBefore(holder.firstChild, holder);
      holder.remove();
      if (first && last) {
        const nr = document.createRange();
        nr.setStartBefore(first);
        nr.setEndAfter(last);
        sel.removeAllRanges();
        sel.addRange(nr);
        lastRange = nr.cloneRange();
      }
      if (selectedParaRef) selectedParaRef.runs = extractRunsFromDom(lastEditableEl);
      markDirty(true);
      return;
    }
    if (selectedParaRef && Array.isArray(selectedParaRef.runs)) {
      selectedParaRef.runs.forEach(function (r) { r.text = xf(r.text || ''); });
      populateRunsIntoEl(lastEditableEl, selectedParaRef.runs);
      markDirty(true);
    }
  }

  function applyInlineCmd(cmd) {
    if (mode === 'preview') return;
    if (lastEditableEl && lastEditableEl.dataset.richEditable === '1') {
      lastEditableEl.focus();
      if (lastRange && lastEditableEl.contains(lastRange.commonAncestorContainer)) {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(lastRange);
      }
      if (cmd === 'strikeThrough') {
        applySelectionRunStyle({ strike: true });
        return;
      }
      document.execCommand(cmd, false, null);
      lastEditableEl.dispatchEvent(new Event('input', { bubbles: true }));
      syncToolbarFromCaret();
      return;
    }
    if (selectedParaRef && selectedParaRef.type === 'paragraf') {
      if (cmd === 'bold') selectedParaRef.bold = !selectedParaRef.bold;
      if (cmd === 'italic') selectedParaRef.italic = !selectedParaRef.italic;
      markDirty(true);
      renderAll();
      return;
    }
    toast('Sorot teks di dalam paragraf terlebih dahulu untuk memformat.', 'info', 'Format Teks');
  }

  // Track caret inside editable canvas elements for accurate {{token}} & live toolbar sync
  document.addEventListener('selectionchange', function () {
    const sel = window.getSelection ? window.getSelection() : null;
    if (!sel || sel.rangeCount === 0) return;
    const r = sel.getRangeAt(0);
    if (sheetsWrap && sheetsWrap.contains(r.commonAncestorContainer)) {
      lastRange = r.cloneRange();
      syncToolbarFromCaret();
    }
  });

  // Token chip click (preventDefault on mousedown keeps focus in paper!)
  app.querySelectorAll('[data-tce-tok-chip]').forEach(function (chip) {
    chip.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    chip.addEventListener('click', function () {
      if (mode === 'preview') {
        toast('Pindahkan ke Mode Token {{...}} untuk menyisipkan variabel.', 'info', 'Mode Pratinjau');
        return;
      }
      const tok = chip.getAttribute('data-tce-tok-chip') || '';
      if (!tok || !lastEditableEl || !sheetsWrap.contains(lastEditableEl)) {
        toast('Klik posisi kursor pada teks di kertas terlebih dahulu.', 'info', 'Sisip Token');
        return;
      }
      lastEditableEl.focus();
      if (lastRange && lastEditableEl.contains(lastRange.commonAncestorContainer)) {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(lastRange);
      }
      insertTextAtSelection(tok);
      lastEditableEl.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });

  if (tokenSearch) {
    tokenSearch.addEventListener('input', function () {
      const q = tokenSearch.value.trim().toLowerCase();
      app.querySelectorAll('[data-tce-tok-group]').forEach(function (grp) {
        let any = false;
        grp.querySelectorAll('[data-tce-tok-chip]').forEach(function (c) {
          const ok = q === '' || (c.getAttribute('data-tce-tok-chip') || '').toLowerCase().indexOf(q) !== -1;
          c.style.display = ok ? '' : 'none';
          if (ok) any = true;
        });
        grp.style.display = any ? '' : 'none';
      });
    });
  }

  app.querySelectorAll('[data-tce-add-block]').forEach(function (b) {
    b.addEventListener('click', function () {
      const t = b.getAttribute('data-tce-add-block');
      const pos = selectedBlockIdx >= 0 ? selectedBlockIdx + 1 : blocks.length;
      insertBlockAt(pos, t);
    });
  });

  // Toolbar bindings
  if (modeEditBtn && modePrevBtn) {
    modeEditBtn.addEventListener('click', function () {
      mode = 'edit';
      modeEditBtn.className = 'rounded-md bg-white px-2.5 py-1 text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white';
      modePrevBtn.className = 'rounded-md px-2.5 py-1 text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white';
      renderAll();
    });
    modePrevBtn.addEventListener('click', function () {
      mode = 'preview';
      modePrevBtn.className = 'rounded-md bg-white px-2.5 py-1 text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white';
      modeEditBtn.className = 'rounded-md px-2.5 py-1 text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white';
      renderAll();
    });
  }

  function closeAllPopovers(exceptId) {
    app.querySelectorAll('.tce-pop-menu').forEach(function (m) {
      if (exceptId && m.id === exceptId) return;
      m.hidden = true;
    });
    app.querySelectorAll('[data-tce-pop]').forEach(function (b) {
      const target = b.getAttribute('data-tce-pop');
      b.setAttribute('aria-expanded', (exceptId && target === exceptId) ? 'true' : 'false');
    });
  }

  app.querySelectorAll('[data-tce-pop]').forEach(function (btn) {
    btn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    btn.addEventListener('click', function (ev) {
      ev.stopPropagation();
      const targetId = btn.getAttribute('data-tce-pop');
      const menu = targetId ? document.getElementById(targetId) : null;
      if (!menu) return;
      const willOpen = menu.hidden;
      closeAllPopovers(willOpen ? targetId : null);
      if (willOpen) {
        if (targetId === 'tceTableMenu') syncTableMenu();
        menu.hidden = false;
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  function clearRunFontOverrides(blockList) {
    (blockList || []).forEach(function (blk) {
      if (!blk || typeof blk !== 'object') return;
      if (Array.isArray(blk.runs)) {
        blk.runs.forEach(function (r) { if (r && typeof r === 'object') { delete r.font; delete r.size_pt; } });
      }
      if (Array.isArray(blk.rows)) {
        blk.rows.forEach(function (row) {
          if (!row || !Array.isArray(row.cells)) return;
          row.cells.forEach(function (cell) {
            if (!cell || !Array.isArray(cell.paragraphs)) return;
            cell.paragraphs.forEach(function (cp) {
              if (cp && Array.isArray(cp.runs)) {
                cp.runs.forEach(function (r) { if (r && typeof r === 'object') { delete r.font; delete r.size_pt; } });
              }
            });
          });
        });
      }
    });
  }

  if (fontSel) {
    fontSel.addEventListener('change', function () {
      const fVal = fontSel.value;
      if (applySelectionRunStyle({ font: fVal })) return;
      pageStyle.font_family = fVal;
      pageStyle.has_explicit_style = true;
      pageStyle.exact_spacing = true;
      markDirty(true);
      renderAll();
    });
  }
  const updateFontSize = function (val) {
    const num = Math.max(7, Math.min(72, Math.round(Number(val) * 2) / 2));
    if (!Number.isFinite(num)) return;
    if (fontSizeInput) fontSizeInput.value = String(num);
    if (applySelectionRunStyle({ size_pt: num })) return;
    pageStyle.font_size_pt = num;
    pageStyle.has_explicit_style = true;
    markDirty(true);
    renderAll();
  };
  if (fontSizeInput) fontSizeInput.addEventListener('change', function () { updateFontSize(fontSizeInput.value); });
  if (fontDecBtn) {
    fontDecBtn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    fontDecBtn.addEventListener('click', function () { updateFontSize((parseFloat(fontSizeInput?.value || pageStyle.font_size_pt || 11)) - 0.5); });
  }
  if (fontIncBtn) {
    fontIncBtn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    fontIncBtn.addEventListener('click', function () { updateFontSize((parseFloat(fontSizeInput?.value || pageStyle.font_size_pt || 11)) + 0.5); });
  }
  [boldBtn, italicBtn, underlineBtn, strikeBtn, supBtn, subBtn, clearFmtBtn].forEach(function (b) {
    if (b) b.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
  });
  if (boldBtn) boldBtn.addEventListener('click', function () { applyInlineCmd('bold'); });
  if (italicBtn) italicBtn.addEventListener('click', function () { applyInlineCmd('italic'); });
  if (underlineBtn) underlineBtn.addEventListener('click', function () { applyInlineCmd('underline'); });
  if (strikeBtn) strikeBtn.addEventListener('click', function () { applySelectionRunStyle({ strike: true }); });
  if (supBtn) supBtn.addEventListener('click', function () { applySelectionRunStyle({ sup: true }); closeAllPopovers(); });
  if (subBtn) subBtn.addEventListener('click', function () { applySelectionRunStyle({ sub: true }); closeAllPopovers(); });
  if (clearFmtBtn) clearFmtBtn.addEventListener('click', function () { applySelectionRunStyle({ clear: true }); });

  app.querySelectorAll('[data-tce-color]').forEach(function (sw) {
    sw.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    sw.addEventListener('click', function () {
      const hex = sw.getAttribute('data-tce-color') || '#000000';
      if (applySelectionRunStyle({ color: hex })) {
        if (colorBar) colorBar.style.background = hex;
      } else {
        toast('Sorot teks atau klik paragraf terlebih dahulu.', 'info', 'Warna Teks');
      }
      closeAllPopovers();
    });
  });

  app.querySelectorAll('[data-tce-case]').forEach(function (btn) {
    btn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    btn.addEventListener('click', function () {
      applyCaseTransform(btn.getAttribute('data-tce-case'));
      closeAllPopovers();
    });
  });

  if (applyFontGlobalBtn) {
    applyFontGlobalBtn.addEventListener('click', function () {
      pageStyle.font_family = (fontSel && fontSel.value) || pageStyle.font_family || 'Arial';
      pageStyle.font_size_pt = Math.max(7, Math.min(72, parseFloat((fontSizeInput && fontSizeInput.value) || pageStyle.font_size_pt || 12)));
      pageStyle.has_explicit_style = true;
      pageStyle.exact_spacing = true;
      clearRunFontOverrides(blocks);
      markDirty(true);
      renderAll();
      closeAllPopovers();
      toast('Font ' + pageStyle.font_family + ' ' + pageStyle.font_size_pt + 'pt diterapkan ke seluruh dokumen.', 'success', 'Font Global');
    });
  }

  if (applySpacingGlobalBtn) {
    applySpacingGlobalBtn.addEventListener('click', function () {
      const val = parseFloat((lhSel && lhSel.value) || pageStyle.line_height || 1.5);
      if (!Number.isFinite(val)) return;
      pageStyle.line_height = val;
      pageStyle.has_explicit_style = true;
      blocks.forEach(function (blk) {
        if (!blk || typeof blk !== 'object') return;
        if (blk.type === 'rich_paragraph') { blk.line_height = val; delete blk.line_height_pt; }
        if (blk.type === 'rich_table' && Array.isArray(blk.rows)) {
          blk.rows.forEach(function (row) {
            (row && Array.isArray(row.cells) ? row.cells : []).forEach(function (cell) {
              (cell && Array.isArray(cell.paragraphs) ? cell.paragraphs : []).forEach(function (cp) {
                cp.line_height = val; delete cp.line_height_pt;
              });
            });
          });
        }
      });
      markDirty(true);
      renderAll();
      closeAllPopovers();
      toast('Spasi ' + val + ' diterapkan ke seluruh dokumen.', 'success', 'Spasi Global');
    });
  }

  alignBtns.forEach(function (btn) {
    btn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    btn.addEventListener('click', function () {
      if (!selectedParaRef) {
        toast('Klik sebuah paragraf terlebih dahulu.', 'info', 'Alignment');
        closeAllPopovers();
        return;
      }
      selectedParaRef.align = btn.dataset.tceAlign;
      syncBlockToolbar(selectedParaRef);
      if (selectedParaEl) selectedParaEl.style.textAlign = btn.dataset.tceAlign;
      markDirty(true);
      closeAllPopovers();
    });
  });

  app.querySelectorAll('[data-tce-list]').forEach(function (btn) {
    btn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    btn.addEventListener('click', function () {
      if (!selectedParaRef) {
        toast('Klik sebuah paragraf terlebih dahulu.', 'info', 'Daftar');
        closeAllPopovers();
        return;
      }
      const kind = btn.getAttribute('data-tce-list');
      if (kind === 'none') {
        delete selectedParaRef.list_marker;
        delete selectedParaRef.hanging_cm;
        selectedParaRef.indent_left_cm = 0;
      } else {
        selectedParaRef.list_marker = kind === 'number' ? '1.' : (kind === 'alpha' ? 'a.' : '•');
        selectedParaRef.indent_left_cm = Math.max(0.75, Number(selectedParaRef.indent_left_cm || 0));
        selectedParaRef.hanging_cm = 0.75;
      }
      markDirty(true);
      renderAll();
      closeAllPopovers();
    });
  });

  app.querySelectorAll('[data-tce-indent]').forEach(function (btn) {
    btn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    btn.addEventListener('click', function () {
      if (!selectedParaRef) {
        toast('Klik sebuah paragraf terlebih dahulu.', 'info', 'Indentasi');
        closeAllPopovers();
        return;
      }
      const dir = btn.getAttribute('data-tce-indent') === 'inc' ? 1.27 : -1.27;
      const ind = readParaIndents(selectedParaRef);
      writeParaIndents(selectedParaRef, ind.left + dir, ind.right, ind.first);
      applyLiveParaIndentDom(selectedParaEl, selectedParaRef);
      syncBlockToolbar(selectedParaRef);
      syncRulerHandles();
      markDirty(true);
      closeAllPopovers();
    });
  });

  app.querySelectorAll('[data-tce-zoom]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      zoomMode = btn.getAttribute('data-tce-zoom') || 'auto';
      try { localStorage.setItem(ZOOM_KEY, zoomMode); } catch (e) {}
      fitZoom();
      closeAllPopovers();
    });
  });

  // Visual 6x6 Table Grid Picker
  if (tableGridPicker) {
    for (let r = 1; r <= 6; r++) {
      for (let c = 1; c <= 6; c++) {
        const cellBtn = h('button', { type: 'button', className: 'tce-grid-cell', title: r + ' baris × ' + c + ' kolom', dataset: { gr: String(r), gc: String(c) } });
        cellBtn.addEventListener('mouseenter', function () {
          if (tableGridLabel) tableGridLabel.textContent = r + ' × ' + c;
          tableGridPicker.querySelectorAll('.tce-grid-cell').forEach(function (b) {
            b.classList.toggle('is-hi', Number(b.dataset.gr) <= r && Number(b.dataset.gc) <= c);
          });
        });
        cellBtn.addEventListener('click', function () {
          const rows = [];
          const widths = new Array(c).fill(Math.round((100 / c) * 100) / 100);
          for (let ri = 0; ri < r; ri++) {
            const cells = [];
            for (let ci = 0; ci < c; ci++) {
              cells.push({ colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }] });
            }
            rows.push({ is_header: ri === 0, cells: cells });
          }
          const pos = selectedBlockIdx >= 0 ? selectedBlockIdx + 1 : blocks.length;
          blocks.splice(pos, 0, { id: 'tbl_' + Date.now().toString(36), type: 'rich_table', bordered: 'all', col_widths_pct: widths, space_before_pt: 4, space_after_pt: 6, rows: rows });
          selectedBlockIdx = pos;
          markDirty(true);
          renderAll();
          closeAllPopovers();
        });
        tableGridPicker.appendChild(cellBtn);
      }
    }
  }

  if (insertTwoColBtn) {
    insertTwoColBtn.addEventListener('click', function () {
      const pos = selectedBlockIdx >= 0 ? selectedBlockIdx + 1 : blocks.length;
      blocks.splice(pos, 0, {
        id: 'col2_' + Date.now().toString(36),
        type: 'rich_table',
        bordered: 'none',
        col_widths_pct: [50, 50],
        space_before_pt: 4,
        space_after_pt: 6,
        rows: [{
          is_header: false,
          cells: [
            { colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [{ text: 'Kolom Kiri', bold: false, italic: false, underline: false }], align: 'left', space_before_pt: 0, space_after_pt: 0 }] },
            { colspan: 1, rowspan: 1, valign: 'top', paragraphs: [{ runs: [{ text: 'Kolom Kanan', bold: false, italic: false, underline: false }], align: 'left', space_before_pt: 0, space_after_pt: 0 }] },
          ],
        }],
      });
      selectedBlockIdx = pos;
      markDirty(true);
      renderAll();
      closeAllPopovers();
    });
  }

  if (insertHrBtn) {
    insertHrBtn.addEventListener('click', function () {
      const pos = selectedBlockIdx >= 0 ? selectedBlockIdx + 1 : blocks.length;
      blocks.splice(pos, 0, { id: 'hr_' + Date.now().toString(36), type: 'hr_line' });
      markDirty(true);
      renderAll();
      closeAllPopovers();
    });
  }

  function getActiveTableApi() {
    if (selectedBlockIdx < 0 || !sheetsWrap) return null;
    const blkEl = sheetsWrap.querySelector('.tce-block[data-block-idx="' + selectedBlockIdx + '"]');
    const wtmWrap = blkEl ? blkEl.querySelector('.wtm-wrap') : null;
    return (wtmWrap && wtmWrap._tceTableApi) || null;
  }

  function populateTableItems(container, api, afterFn, appendMode) {
    if (!appendMode) container.replaceChildren();
    if (!api) {
      container.appendChild(h('div', { style: 'padding:8px;font-size:11px;color:#64748b;', text: 'Klik salah satu sel tabel terlebih dahulu untuk menggunakan perintah baris, kolom, dan penggabungan sel.' }));
      return;
    }
    const st = api.getState();
    const mkItem = function (label, fn, opts) {
      const o = opts || {};
      const b = h('button', { type: 'button', className: 'tce-pop-item' + (o.danger ? ' is-danger' : ''), text: label, disabled: o.disabled ? true : null });
      b.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
      b.addEventListener('click', function (ev) { ev.stopPropagation(); fn(); if (afterFn) afterFn(); });
      return b;
    };
    container.appendChild(h('div', { className: 'tce-pop-heading', text: 'Baris & Kolom' }));
    container.appendChild(mkItem('+ Tambah Poin di Sel', api.addPoint));
    container.appendChild(mkItem('Sisip Baris di Atas', api.insertRowAbove));
    container.appendChild(mkItem('Sisip Baris di Bawah', api.insertRowBelow));
    container.appendChild(mkItem('Hapus Baris Aktif', api.deleteRow, { danger: true }));
    container.appendChild(mkItem('Sisip Kolom di Kiri', api.insertColLeft));
    container.appendChild(mkItem('Sisip Kolom di Kanan', api.insertColRight));
    container.appendChild(mkItem('Hapus Kolom Aktif', api.deleteCol, { danger: true }));
    container.appendChild(h('div', { className: 'tce-pop-sep' }));
    container.appendChild(h('div', { className: 'tce-pop-heading', text: 'Sel & Garis' }));
    container.appendChild(mkItem('Gabung Sel Terpilih', api.merge, { disabled: !st.isMulti }));
    if (st.isMerged) {
      container.appendChild(mkItem('Pisah Sel Gabungan', api.unmerge));
    } else {
      container.appendChild(mkItem('Pisah Sel (2 Kolom)', api.splitCols));
      container.appendChild(mkItem('Pisah Sel (2 Baris)', api.splitRows));
    }
    container.appendChild(mkItem('Border: Semua Garis', function () { api.setBorder('all'); }));
    container.appendChild(mkItem('Border: Luar Saja', function () { api.setBorder('outer'); }));
    container.appendChild(mkItem('Tanpa Border', function () { api.setBorder('none'); }));
  }

  function syncTableMenu() {
    if (!tableMenuEl) return;
    populateTableItems(tableMenuEl, getActiveTableApi(), function () { closeAllPopovers(); });
  }

  // Live Word & Character Counter
  function updateWordCount() {
    if (!wordCountEl || !sheetsWrap) return;
    const text = (sheetsWrap.innerText || '').replace(/\s+/g, ' ').trim();
    const words = text ? text.split(' ').length : 0;
    const chars = text.length;
    wordCountEl.textContent = words.toLocaleString('id-ID') + ' kata • ' + chars.toLocaleString('id-ID') + ' karakter';
  }
  function scheduleWordCount() {
    if (wordCountTimer) clearTimeout(wordCountTimer);
    wordCountTimer = setTimeout(updateWordCount, 180);
  }

  // Floating Find & Replace (Ctrl+F / Ctrl+H)
  let findMatches = [];
  let findCursor = -1;
  function collectEditableNodes() {
    return sheetsWrap ? Array.from(sheetsWrap.querySelectorAll('[data-rich-editable="1"]')) : [];
  }
  function selectFindMatch(m) {
    if (!m || !m.ed) return;
    m.ed.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setCaretInEditable(m.ed, m.start);
    const sel = window.getSelection();
    if (sel && sel.rangeCount > 0) {
      const r = sel.getRangeAt(0);
      try {
        const w = document.createTreeWalker(m.ed, NodeFilter.SHOW_TEXT, null);
        let tn = w.nextNode();
        let cur = 0;
        let endNode = null;
        let endOff = 0;
        while (tn) {
          const l = (tn.nodeValue || '').length;
          if (cur + l >= m.start + m.len) { endNode = tn; endOff = m.start + m.len - cur; break; }
          cur += l;
          tn = w.nextNode();
        }
        if (endNode) {
          r.setEnd(endNode, endOff);
          sel.removeAllRanges();
          sel.addRange(r);
          lastRange = r.cloneRange();
        }
      } catch (e) {}
    }
  }
  function runFind(jumpToIdx, stealFocus) {
    findMatches = [];
    if (sheetsWrap) {
      sheetsWrap.querySelectorAll('.tce-find-active-el').forEach(function (n) { n.classList.remove('tce-find-active-el'); });
    }
    const q = String((findInput && findInput.value) || '').trim().toLowerCase();
    if (!q) {
      findCursor = -1;
      if (findCountEl) findCountEl.textContent = '0/0';
      return;
    }
    collectEditableNodes().forEach(function (ed) {
      const txt = String(ed.textContent || '');
      const low = txt.toLowerCase();
      let from = 0;
      let idx = low.indexOf(q, from);
      while (idx !== -1) {
        findMatches.push({ ed: ed, start: idx, len: q.length });
        from = idx + Math.max(1, q.length);
        idx = low.indexOf(q, from);
      }
    });
    if (findMatches.length === 0) {
      findCursor = -1;
      if (findCountEl) findCountEl.textContent = '0/0';
      return;
    }
    findCursor = ((jumpToIdx ?? 0) % findMatches.length + findMatches.length) % findMatches.length;
    const m = findMatches[findCursor];
    if (findCountEl) findCountEl.textContent = (findCursor + 1) + '/' + findMatches.length;
    m.ed.classList.add('tce-find-active-el');
    m.ed.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (stealFocus) {
      selectFindMatch(m);
    }
  }
  function openFindBar(focusReplace) {
    if (!findBar) return;
    closeAllPopovers();
    findBar.hidden = false;
    if (focusReplace && replaceInput) replaceInput.focus();
    else if (findInput) { findInput.focus(); findInput.select(); }
  }
  if (findBtn) findBtn.addEventListener('click', function () { openFindBar(false); });
  document.getElementById('tceFindClose')?.addEventListener('click', function () {
    if (findBar) findBar.hidden = true;
    if (sheetsWrap) sheetsWrap.querySelectorAll('.tce-find-active-el').forEach(function (n) { n.classList.remove('tce-find-active-el'); });
  });
  findInput?.addEventListener('input', function () { runFind(0, false); });
  findInput?.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); runFind(findCursor + (ev.shiftKey ? -1 : 1), true); } });
  document.getElementById('tceFindPrev')?.addEventListener('click', function () { runFind(findCursor - 1, true); });
  document.getElementById('tceFindNext')?.addEventListener('click', function () { runFind(findCursor + 1, true); });
  document.getElementById('tceReplaceOne')?.addEventListener('click', function () {
    const q = String((findInput && findInput.value) || '');
    const rep = String((replaceInput && replaceInput.value) || '');
    if (!q) return;
    if (findMatches.length === 0) runFind(0, true);
    if (findCursor < 0 || !findMatches[findCursor]) return;
    const m = findMatches[findCursor];
    selectFindMatch(m);
    const sel = window.getSelection();
    if (sel && lastRange && !lastRange.collapsed) {
      insertTextAtSelection(rep);
      m.ed.dispatchEvent(new Event('input', { bubbles: true }));
      markDirty(true);
      runFind(findCursor, false);
    }
  });
  document.getElementById('tceReplaceAll')?.addEventListener('click', function () {
    const q = String((findInput && findInput.value) || '');
    const rep = String((replaceInput && replaceInput.value) || '');
    if (!q) return;
    const re = new RegExp(q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'gi');
    let count = 0;
    const replaceRuns = function (runs) {
      (runs || []).forEach(function (r) {
        if (!r || typeof r.text !== 'string') return;
        const next = r.text.replace(re, function () { count++; return rep; });
        r.text = next;
      });
    };
    blocks.forEach(function (blk) {
      if (!blk) return;
      if (blk.type === 'rich_paragraph') replaceRuns(blk.runs);
      if (blk.type === 'rich_table' && Array.isArray(blk.rows)) {
        blk.rows.forEach(function (row) {
          (row && row.cells || []).forEach(function (cell) {
            (cell && cell.paragraphs || []).forEach(function (cp) { replaceRuns(cp.runs); });
          });
        });
      }
    });
    if (count > 0) {
      markDirty(true);
      renderAll();
      toast(count + ' teks berhasil diganti.', 'success', 'Cari & Ganti');
      runFind(0);
    } else {
      toast('Teks tidak ditemukan.', 'info', 'Cari & Ganti');
    }
  });

  // Custom Right-Click Context Menu on Canvas Paper
  function hideContextMenu() {
    if (ctxMenuEl) { ctxMenuEl.hidden = true; ctxMenuEl.replaceChildren(); }
  }
  if (sheetsWrap && ctxMenuEl) {
    sheetsWrap.addEventListener('contextmenu', function (ev) {
      if (mode === 'preview') return;
      const blkEl = ev.target && ev.target.closest ? ev.target.closest('.tce-block') : null;
      if (!blkEl) return;
      ev.preventDefault();
      closeAllPopovers();
      selectedBlockIdx = Number(blkEl.dataset.blockIdx);
      highlightSelectedBlock();

      ctxMenuEl.replaceChildren();
      const mkCtx = function (label, fn, opts) {
        const o = opts || {};
        const b = h('button', { type: 'button', className: 'tce-pop-item' + (o.danger ? ' is-danger' : ''), text: label });
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });
        b.addEventListener('click', function () { hideContextMenu(); fn(); });
        return b;
      };
      ctxMenuEl.appendChild(mkCtx('Salin (Ctrl+C)', function () { document.execCommand('copy'); }));
      ctxMenuEl.appendChild(mkCtx('Potong (Ctrl+X)', function () { document.execCommand('cut'); }));
      ctxMenuEl.appendChild(mkCtx('Hapus Format Teks', function () { applySelectionRunStyle({ clear: true }); }));
      const tblApi = getActiveTableApi();
      if (tblApi) {
        ctxMenuEl.appendChild(h('div', { className: 'tce-pop-sep' }));
        populateTableItems(ctxMenuEl, tblApi, hideContextMenu, true);
      }
      ctxMenuEl.hidden = false;
      const left = Math.min(window.innerWidth - 230, ev.clientX);
      const top = Math.min(window.innerHeight - 280, ev.clientY);
      ctxMenuEl.style.left = Math.max(8, left) + 'px';
      ctxMenuEl.style.top = Math.max(8, top) + 'px';
    });
  }

  if (lhSel) {
    lhSel.addEventListener('change', function () {
      const val = parseFloat(lhSel.value);
      if (!Number.isFinite(val)) return;
      if (selectedParaRef && selectedParaRef.type === 'rich_paragraph') {
        selectedParaRef.line_height = val;
        delete selectedParaRef.line_height_pt;
      } else {
        pageStyle.line_height = val;
        pageStyle.has_explicit_style = true;
      }
      markDirty(true);
      renderAll();
    });
  }
  if (sbInput) {
    sbInput.addEventListener('change', function () {
      if (!selectedParaRef) return;
      selectedParaRef.space_before_pt = Math.max(0, Math.min(120, parseFloat(sbInput.value) || 0));
      markDirty(true);
      renderAll();
    });
  }
  if (saInput) {
    saInput.addEventListener('change', function () {
      if (!selectedParaRef) return;
      selectedParaRef.space_after_pt = Math.max(0, Math.min(120, parseFloat(saInput.value) || 0));
      markDirty(true);
      renderAll();
    });
  }
  if (indInput) {
    indInput.addEventListener('change', function () {
      if (!selectedParaRef) return;
      const v = Math.max(0, Math.min(10, parseFloat(indInput.value) || 0));
      if (selectedParaRef.type === 'rich_paragraph' || selectedParaRef.runs) {
        selectedParaRef.indent_left_cm = v;
      } else {
        selectedParaRef.indent_cm = v;
      }
      markDirty(true);
      renderAll();
    });
  }

  if (useKopToggle) {
    useKopToggle.addEventListener('change', function () {
      useKop = Boolean(useKopToggle.checked);
      const existingIdx = blocks.findIndex(function (b) { return b && b.type === 'kop'; });
      if (useKop && existingIdx === -1) {
        blocks.unshift({ id: 'kop_01', type: 'kop' });
      } else if (!useKop && existingIdx !== -1) {
        blocks.splice(existingIdx, 1);
      }
      syncPageToolbar();
      markDirty(true);
      renderAll();
    });
  }

  function bindViewToggle(btn, cls, storageKey) {
    if (!btn) return;
    let enabled = true;
    try {
      const saved = localStorage.getItem(storageKey);
      if (saved === '0') enabled = false;
    } catch (e) {}
    const apply = function () {
      app.classList.toggle(cls, enabled);
      btn.classList.toggle('is-active', enabled);
      btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    };
    apply();
    btn.addEventListener('click', function () {
      enabled = !enabled;
      try { localStorage.setItem(storageKey, enabled ? '1' : '0'); } catch (e) {}
      apply();
    });
  }
  bindViewToggle(toggleRulerBtn, 'show-ruler', RULER_KEY);
  bindViewToggle(toggleGuidesBtn, 'show-margin-guides', GUIDES_KEY);

  if (undoBtn) {
    undoBtn.addEventListener('click', function () {
      if (undoStack.length === 0) return;
      redoStack.push(snapshot());
      applyHistorySnap(undoStack.pop());
    });
  }
  if (redoBtn) {
    redoBtn.addEventListener('click', function () {
      if (redoStack.length === 0) return;
      undoStack.push(snapshot());
      applyHistorySnap(redoStack.pop());
    });
  }

  // Dialog helpers
  function openDlg(id) {
    const d = document.getElementById(id);
    if (!d) return;
    if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', 'open');
  }
  function closeDlg(id) {
    const d = document.getElementById(id);
    if (!d) return;
    if (typeof d.close === 'function') d.close(); else d.removeAttribute('open');
  }
  app.querySelectorAll('[data-tce-close]').forEach(function (b) {
    b.addEventListener('click', function () { closeDlg(b.getAttribute('data-tce-close')); });
  });
  app.querySelectorAll('dialog.tce-dialog').forEach(function (d) {
    d.addEventListener('click', function (ev) { if (ev.target === d) closeDlg(d.id); });
  });

  if (pageSetupBtn) {
    pageSetupBtn.addEventListener('click', function () {
      const m = pageStyle.margins_mm || {};
      document.getElementById('tceDlgPaper').value = pageStyle.paper_size || 'A4';
      document.getElementById('tceDlgOrient').value = pageStyle.orientation || 'portrait';
      document.getElementById('tceDlgMTop').value = String(m.top ?? 20);
      document.getElementById('tceDlgMRight').value = String(m.right ?? 20);
      document.getElementById('tceDlgMBottom').value = String(m.bottom ?? 20);
      document.getElementById('tceDlgMLeft').value = String(m.left ?? 25);
      openDlg('tcePageSetupDialog');
    });
  }
  const applyPageBtn = document.getElementById('tceDlgApplyPage');
  if (applyPageBtn) {
    applyPageBtn.addEventListener('click', function () {
      pageStyle.paper_size = document.getElementById('tceDlgPaper').value;
      pageStyle.orientation = document.getElementById('tceDlgOrient').value;
      pageStyle.margins_mm = {
        top: Math.max(5, Math.min(60, parseFloat(document.getElementById('tceDlgMTop').value) || 20)),
        right: Math.max(5, Math.min(60, parseFloat(document.getElementById('tceDlgMRight').value) || 20)),
        bottom: Math.max(5, Math.min(60, parseFloat(document.getElementById('tceDlgMBottom').value) || 20)),
        left: Math.max(5, Math.min(60, parseFloat(document.getElementById('tceDlgMLeft').value) || 25)),
      };
      pageStyle.has_explicit_style = true;
      pageStyle.exact_spacing = true;
      syncPageToolbar();
      markDirty(true);
      renderAll();
      autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
      closeDlg('tcePageSetupDialog');
    });
  }

  if (metaBtn) {
    metaBtn.addEventListener('click', function () {
      syncPageToolbar();
      openDlg('tceMetaDialog');
    });
  }

  const insertTableBtn = document.getElementById('tceInsertTableBtn');
  if (insertTableBtn) {
    insertTableBtn.addEventListener('click', function () {
      const pos = selectedBlockIdx >= 0 ? selectedBlockIdx + 1 : blocks.length;
      if (window.EsarWordTableManager && typeof window.EsarWordTableManager.openInsertTableDialog === 'function') {
        window.EsarWordTableManager.openInsertTableDialog(function (newTbl) {
          blocks.splice(Math.max(0, Math.min(blocks.length, pos)), 0, newTbl);
          selectedBlockIdx = Math.max(0, Math.min(blocks.length - 1, pos));
          markDirty(true);
          renderAll();
        });
      } else {
        insertBlockAt(pos, 'rich_table');
      }
    });
  }

  const insertCatchBreakBtn = document.getElementById('tceInsertCatchBreakBtn');
  if (insertCatchBreakBtn) {
    insertCatchBreakBtn.addEventListener('click', function () {
      const pos = selectedBlockIdx >= 0 ? selectedBlockIdx + 1 : blocks.length;
      const cw = extractCatchwordText(blocks[pos]) || 'Demikian…';
      blocks.splice(pos, 0, {
        id: 'pb_' + Date.now().toString(36),
        type: 'page_break',
        is_lampiran: false,
        auto_catchword: false,
        catchword: cw,
      });
      markDirty(true);
      renderAll();
    });
  }

  const autoCatchwordBtn = document.getElementById('tceAutoCatchwordBtn');
  if (autoCatchwordBtn) {
    autoCatchwordBtn.addEventListener('click', autoPaginateCatchwords);
  }

  const pdfDownloadBtn = document.getElementById('btnDocDownloadPdf');
  if (pdfDownloadBtn) {
    pdfDownloadBtn.addEventListener('click', async function () {
      autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
      const serverPdfUrl = escStr(BOOT.export_pdf_url || '');
      if (serverPdfUrl && isDocMode) {
        const origText = pdfDownloadBtn.textContent;
        pdfDownloadBtn.disabled = true;
        pdfDownloadBtn.textContent = 'Memproses PDF...';
        try {
          const fd = new URLSearchParams();
          fd.set('csrf_token', CSRF_TOKEN);
          fd.set('doc_type', 'surat_dinas');
          fd.set('ref_id', String(BOOT.surat_dinas_id || 0));
          fd.set('sub_id', '0');
          fd.set('id_surat_dinas', String(BOOT.surat_dinas_id || 0));
          fd.set('blocks_payload', JSON.stringify(blocks));
          fd.set('page_style_payload', JSON.stringify(pageStyle));
          fd.set('use_kop_payload', useKop ? '1' : '0');

          const resp = await fetch(serverPdfUrl, {
            method: 'POST',
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-Token': CSRF_TOKEN,
              'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
            },
            body: fd.toString(),
          });
          const ctype = (resp.headers.get('content-type') || '').toLowerCase();
          if (resp.ok && ctype.indexOf('application/pdf') !== -1) {
            const blob = await resp.blob();
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = String(BOOT.pdf_filename || BOOT.kode_dokumen || 'SURAT_DINAS').replace(/\.pdf$/i, '') + '.pdf';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
            toast('Berkas PDF vektor berhasil diunduh (identik dengan Word).', 'success', 'PDF Siap');
            pdfDownloadBtn.disabled = false;
            pdfDownloadBtn.textContent = origText;
            return;
          }
        } catch (err) {
          // Graceful fallback to calibrated client PDF exporter below
        } finally {
          pdfDownloadBtn.disabled = false;
          pdfDownloadBtn.textContent = origText;
        }
      }
      if (typeof window.downloadOfficialPdf === 'function') {
        window.downloadOfficialPdf(BOOT.pdf_filename || BOOT.kode_dokumen || 'SURAT_DINAS', pdfDownloadBtn);
      } else {
        window.print();
      }
    });
  }

  const exportDocxBtn = document.getElementById('tceExportDocxBtn');
  if (exportDocxBtn && isDocMode && BOOT.export_docx_url) {
    exportDocxBtn.addEventListener('click', function (ev) {
      ev.preventDefault();
      autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = String(BOOT.export_docx_url);
      form.style.display = 'none';
      const addField = function (name, val) {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = name;
        inp.value = String(val);
        form.appendChild(inp);
      };
      addField('csrf_token', CSRF_TOKEN);
      addField('doc_type', 'surat_dinas');
      addField('ref_id', String(BOOT.surat_dinas_id || 0));
      addField('sub_id', '0');
      addField('id_surat_dinas', String(BOOT.surat_dinas_id || 0));
      addField('blocks_payload', JSON.stringify(blocks));
      addField('page_style_payload', JSON.stringify(pageStyle));
      addField('use_kop_payload', useKop ? '1' : '0');
      document.body.appendChild(form);
      form.submit();
      setTimeout(function () { form.remove(); }, 500);
    });
  }

  const printBtn = document.getElementById('tcePrintBtn');
  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });

  const resyncBtn = document.getElementById('tceResyncBtn');
  if (resyncBtn && BOOT.resync_url) {
    resyncBtn.addEventListener('click', async function () {
      const ok = typeof window.confirmAction === 'function'
        ? await window.confirmAction({
            title: 'Sinkron Ulang dari Formulir',
            message: 'Seluruh perubahan manual di kanvas ini akan diganti dengan susunan ulang dari data formulir terakhir. Lanjutkan?',
            confirmText: 'Ya, Sinkronkan',
            danger: true,
          })
        : false;
      if (!ok) return;
      const fd = new URLSearchParams();
      fd.set('csrf_token', CSRF_TOKEN);
      fd.set('id_surat_dinas', String(BOOT.surat_dinas_id || 0));
      try {
        const resp = await fetch(BOOT.resync_url, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': CSRF_TOKEN, 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body: fd.toString(),
        });
        const json = await resp.json();
        if (!resp.ok || !json.ok) {
          toast(json.message || 'Gagal menyinkronkan ulang.', 'error', 'Gagal Sinkron');
          return;
        }
        blocks = Array.isArray(json.blocks) ? clone(json.blocks) : blocks;
        pageStyle = json.page_style || pageStyle;
        if (Number.isInteger(json.rev)) currentRev = json.rev;
        if (revBadge) revBadge.textContent = 'rev ' + currentRev;
        isDirty = false;
        if (unsavedBadge) unsavedBadge.classList.add('hidden');
        syncPageToolbar();
        renderAll();
        autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
        toast(json.message || 'Kanvas berhasil disinkronkan ulang.', 'success', 'Tersinkron');
      } catch (e) {
        toast('Terjadi gangguan jaringan.', 'error', 'Gagal Sinkron');
      }
    });
  }

  // Save via AJAX (graceful fallback to form POST)
  async function saveTemplate() {
    if (isSaving) return;
    autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
    isSaving = true;
    const origTxt = saveBtn ? saveBtn.textContent : '';
    if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Menyimpan...'; }

    const fd = new URLSearchParams();
    fd.set('csrf_token', CSRF_TOKEN);
    fd.set('id_template', String(BOOT.template_id || 0));
    if (isDocMode) {
      fd.set('id_surat_dinas', String(BOOT.surat_dinas_id || 0));
      fd.set('rev', String(currentRev));
    }
    fd.set('blocks_payload', JSON.stringify(blocks));
    fd.set('page_style_payload', JSON.stringify(pageStyle));
    fd.set('use_kop_payload', useKop ? '1' : '0');

    try {
      const resp = await fetch(BOOT.save_url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': CSRF_TOKEN,
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        },
        body: fd.toString(),
      });
      const json = await resp.json();
      if (!resp.ok || !json.ok) {
        toast(json.message || 'Gagal menyimpan.', 'error', resp.status === 409 ? 'Konflik Revisi' : 'Gagal Simpan');
      } else {
        isDirty = false;
        if (isDocMode && Number.isInteger(json.rev)) {
          currentRev = json.rev;
          if (revBadge) revBadge.textContent = 'rev ' + currentRev;
        }
        if (unsavedBadge) unsavedBadge.classList.add('hidden');
        if (statusBadge) {
          statusBadge.textContent = 'Dimodifikasi';
          statusBadge.className = 'rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300';
        }
        toast(json.message || 'Berhasil disimpan.', 'success', 'Tersimpan');
      }
    } catch (err) {
      if (!isDocMode) {
        document.getElementById('tceBlocksPayload').value = JSON.stringify(blocks);
        document.getElementById('tcePageStylePayload').value = JSON.stringify(pageStyle);
        document.getElementById('tceUseKopPayload').value = useKop ? '1' : '0';
        document.getElementById('tceSaveForm').submit();
      } else {
        toast('Gagal menghubungi server untuk menyimpan draf.', 'error', 'Gagal Simpan');
      }
    } finally {
      isSaving = false;
      if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = origTxt || (isDocMode ? 'Simpan Draf' : 'Simpan Template'); }
    }
  }
  if (saveBtn) saveBtn.addEventListener('click', saveTemplate);

  // Gemini AI Variable Suggester
  let lastAiSuggestions = [];
  const aiMsgEl = document.getElementById('tceAiMessage');
  const aiListEl = document.getElementById('tceAiList');
  const aiApplyBtn = document.getElementById('tceAiApplyBtn');

  function setValueAtPath(block, path, originalText, token) {
    const repl = '{{' + token + '}}';
    if (path === 'runs' && Array.isArray(block.runs)) {
      let replaced = false;
      block.runs.forEach(function (r) {
        if (!replaced && typeof r.text === 'string' && r.text.indexOf(originalText) !== -1) {
          r.text = r.text.replace(originalText, repl);
          replaced = true;
        }
      });
      return replaced;
    }
    const parts = String(path).split('.');
    let target = block;
    for (let i = 0; i < parts.length - 1; i++) {
      if (!target || typeof target !== 'object') return false;
      target = target[parts[i]];
    }
    const leaf = parts[parts.length - 1];
    if (leaf === 'runs' && target && Array.isArray(target.runs)) {
      let replaced = false;
      target.runs.forEach(function (r) {
        if (!replaced && typeof r.text === 'string' && r.text.indexOf(originalText) !== -1) {
          r.text = r.text.replace(originalText, repl);
          replaced = true;
        }
      });
      return replaced;
    }
    if (target && typeof target[leaf] === 'string' && target[leaf].indexOf(originalText) !== -1) {
      target[leaf] = target[leaf].replace(originalText, repl);
      return true;
    }
    return false;
  }

  if (aiBtn) {
    aiBtn.addEventListener('click', async function () {
      if (!BOOT.ai_configured) {
        toast('Atur Gemini API Key terlebih dahulu di menu Pengaturan > Identitas (opsional).', 'info', 'AI Belum Aktif');
        return;
      }
      aiMsgEl.textContent = 'Memindai isi template dengan Gemini AI...';
      aiListEl.replaceChildren();
      aiApplyBtn.classList.add('hidden');
      openDlg('tceAiDialog');

      const fd = new URLSearchParams();
      fd.set('csrf_token', CSRF_TOKEN);
      fd.set('id_template', String(BOOT.template_id || 0));
      fd.set('blocks_payload', JSON.stringify(blocks));

      try {
        const resp = await fetch(BOOT.ai_suggest_url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': CSRF_TOKEN,
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          },
          body: fd.toString(),
        });
        const json = await resp.json();
        aiMsgEl.textContent = json.message || (json.ok ? 'Selesai memindai.' : 'Gagal memindai AI.');
        lastAiSuggestions = Array.isArray(json.suggestions) ? json.suggestions : [];
        if (lastAiSuggestions.length === 0) return;

        lastAiSuggestions.forEach(function (sug, idx) {
          const cb = h('input', { type: 'checkbox', checked: true, className: 'mt-0.5 h-4 w-4 rounded border-slate-300', dataset: { aiIdx: String(idx) } });
          const row = h('label', { className: 'flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 p-2.5 text-xs hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800/60' }, [
            cb,
            h('div', { className: 'min-w-0 flex-1 space-y-0.5' }, [
              h('div', { className: 'flex flex-wrap items-center gap-1.5 font-mono text-[11px]' }, [
                h('span', { className: 'rounded bg-rose-50 px-1.5 py-0.5 text-rose-800 line-through dark:bg-rose-500/20 dark:text-rose-200', text: sug.original_text }),
                h('span', { text: '→' }),
                h('span', { className: 'rounded bg-emerald-50 px-1.5 py-0.5 font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200', text: '{{' + sug.token + '}}' }),
              ]),
              h('div', { className: 'text-[11px] text-slate-500 dark:text-slate-400', text: sug.reason || '' }),
            ]),
          ]);
          aiListEl.appendChild(row);
        });
        aiApplyBtn.classList.remove('hidden');
      } catch (e) {
        aiMsgEl.textContent = 'Terjadi gangguan jaringan saat menghubungi Gemini AI.';
      }
    });
  }

  if (aiApplyBtn) {
    aiApplyBtn.addEventListener('click', function () {
      let applied = 0;
      aiListEl.querySelectorAll('input[data-ai-idx]:checked').forEach(function (cb) {
        const sug = lastAiSuggestions[Number(cb.dataset.aiIdx)];
        if (!sug) return;
        const blk = blocks.find(function (b) { return b && b.id === sug.block_id; });
        if (blk && setValueAtPath(blk, sug.path, sug.original_text, sug.token)) {
          applied++;
        }
      });
      closeDlg('tceAiDialog');
      if (applied > 0) {
        markDirty(true);
        renderAll();
        toast(applied + ' variabel berhasil diterapkan. Periksa lalu klik Simpan Template.', 'success', 'Saran AI Diterapkan');
      }
    });
  }

  // Keyboard shortcuts (Ctrl+S, Ctrl+Z/Y, Ctrl+B/I/U/Shift+X, Ctrl+Shift+L/E/R/J, Ctrl+F/H, Escape)
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      closeAllPopovers();
      hideContextMenu();
      if (findBar && !findBar.hidden) findBar.hidden = true;
      return;
    }
    if (!(ev.ctrlKey || ev.metaKey)) return;
    const k = ev.key.toLowerCase();
    if (k === 's') {
      ev.preventDefault();
      saveTemplate();
    } else if (k === 'f') {
      ev.preventDefault();
      openFindBar(false);
    } else if (k === 'h') {
      ev.preventDefault();
      openFindBar(true);
    } else if (k === 'b' || k === 'i' || k === 'u') {
      if (lastEditableEl && lastEditableEl.dataset.richEditable === '1' && sheetsWrap && sheetsWrap.contains(document.activeElement)) {
        ev.preventDefault();
        applyInlineCmd(k === 'b' ? 'bold' : (k === 'i' ? 'italic' : 'underline'));
      }
    } else if (ev.shiftKey && k === 'x') {
      if (lastEditableEl && lastEditableEl.dataset.richEditable === '1') {
        ev.preventDefault();
        applySelectionRunStyle({ strike: true });
      }
    } else if (ev.shiftKey && (k === 'l' || k === 'e' || k === 'r' || k === 'j')) {
      if (selectedParaRef) {
        ev.preventDefault();
        const aMap = { l: 'left', e: 'center', r: 'right', j: 'justify' };
        selectedParaRef.align = aMap[k];
        syncBlockToolbar(selectedParaRef);
        if (selectedParaEl) selectedParaEl.style.textAlign = aMap[k];
        markDirty(true);
      }
    } else if (k === 'z' && !ev.shiftKey) {
      if (undoStack.length > 0 || historyTimer) {
        ev.preventDefault();
        if (historyTimer) {
          clearTimeout(historyTimer);
          historyTimer = null;
          const cur = snapshot();
          if (cur !== lastCommittedSnap) {
            undoStack.push(lastCommittedSnap);
            lastCommittedSnap = cur;
          }
        }
        if (undoStack.length > 0) {
          redoStack.push(snapshot());
          applyHistorySnap(undoStack.pop());
        }
      }
    } else if (k === 'y' || (k === 'z' && ev.shiftKey)) {
      if (redoStack.length > 0) {
        ev.preventDefault();
        undoStack.push(snapshot());
        applyHistorySnap(redoStack.pop());
      }
    }
  });

  window.addEventListener('beforeunload', function (ev) {
    if (!isDirty) return;
    ev.preventDefault();
    ev.returnValue = '';
  });

  // Document-wide click-outside clears active block, table cell highlight, dock, popovers & context menu
  document.addEventListener('mousedown', function (ev) {
    const t = ev.target;
    if (!t || !t.closest) return;
    if (!t.closest('.tce-pop-wrap')) closeAllPopovers();
    if (!t.closest('#tceContextMenu')) hideContextMenu();
    if (
      !t.closest('.tce-block') &&
      !t.closest('.tce-sticky') &&
      !t.closest('#tceTableDock') &&
      !t.closest('#tceContextMenu') &&
      !t.closest('#tceFindBar') &&
      !t.closest('.tce-ruler-sticky') &&
      !t.closest('dialog')
    ) {
      clearCanvasSelection();
    }
  });

  if (typeof ResizeObserver !== 'undefined' && desk) {
    new ResizeObserver(fitZoom).observe(desk);
  } else {
    window.addEventListener('resize', fitZoom);
  }

  syncPageToolbar();
  renderAll();
  (function runInitialAutoPaginate() {
    let done = false;
    const run = function () {
      if (done) return;
      done = true;
      autoPaginateLive({ preserveCaret: false, markDirtyOnChange: false });
    };
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () { requestAnimationFrame(run); });
      setTimeout(run, 1200);
    } else {
      setTimeout(run, 120);
    }
  })();
})();
