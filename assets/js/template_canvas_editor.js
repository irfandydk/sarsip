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
  const lhSel = document.getElementById('tceLineHeight');
  const sbInput = document.getElementById('tceSpaceBefore');
  const saInput = document.getElementById('tceSpaceAfter');
  const indInput = document.getElementById('tceIndentLeft');
  const alignBtns = Array.from(app.querySelectorAll('[data-tce-align]'));
  const pageSetupBtn = document.getElementById('tcePageSetupBtn');
  const pageSummaryEl = document.getElementById('tcePageSummary');
  const useKopToggle = document.getElementById('tceUseKopToggle');
  const activeTargetEl = document.getElementById('tceActiveTarget');
  const saveBtn = document.getElementById('tceSaveBtn');
  const tokenSearch = document.getElementById('tceTokenSearch');
  const aiBtn = document.getElementById('tceAiSuggestBtn');
  const metaBtn = document.getElementById('tceMetaBtn');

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
      if (r.font) norm.font = String(r.font);
      if (r.size_pt) norm.size_pt = Number(r.size_pt);
      if (out.length > 0) {
        const prev = out[out.length - 1];
        if (
          prev.bold === norm.bold &&
          prev.italic === norm.italic &&
          prev.underline === norm.underline &&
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
      const needsWrap = r.bold || r.italic || r.underline || (r.font && r.font.toLowerCase() !== docFont) || (r.size_pt && Math.abs(r.size_pt - docSize) > 0.05);
      if (!needsWrap) {
        el.appendChild(node);
        return;
      }
      let cur = node;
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
      if ((r.font && r.font.toLowerCase() !== docFont) || (r.size_pt && Math.abs(r.size_pt - docSize) > 0.05)) {
        const sp = document.createElement('span');
        if (r.font && r.font.toLowerCase() !== docFont) {
          sp.dataset.runFont = r.font;
          sp.style.fontFamily = cssFontStack(r.font);
        }
        if (r.size_pt && Math.abs(r.size_pt - docSize) > 0.05) {
          sp.dataset.runSize = String(r.size_pt);
          sp.style.fontSize = r.size_pt + 'pt';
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
      if (node.style) {
        const fw = node.style.fontWeight;
        if (fw === 'bold' || parseInt(fw, 10) >= 600) next.bold = true;
        else if (fw === 'normal' || fw === '400') next.bold = false;
        if (node.style.fontStyle === 'italic') next.italic = true;
        else if (node.style.fontStyle === 'normal') next.italic = false;
        if (String(node.style.textDecoration || '').indexOf('underline') !== -1) next.underline = true;
      }
      if (node.dataset && node.dataset.runFont) next.font = node.dataset.runFont;
      if (node.dataset && node.dataset.runSize) {
        const sv = parseFloat(node.dataset.runSize);
        if (Number.isFinite(sv)) next.size_pt = sv;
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
    walk(root, { bold: false, italic: false, underline: false, font: null, size_pt: null });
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

  function makeRichParagraphEl(paraObj, label, blockIdx, insideCell) {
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
    if (mode !== 'preview') {
      editable.contentEditable = 'true';
      editable.setAttribute('spellcheck', 'false');
      editable.addEventListener('paste', handlePlainPaste);
      editable.addEventListener('input', function () {
        paraObj.runs = extractRunsFromDom(editable);
        markDirty(false);
      });
      editable.addEventListener('focus', function () {
        lastEditableEl = editable;
        selectedBlockIdx = blockIdx;
        selectedParaRef = paraObj;
        selectedParaEl = editable;
        syncBlockToolbar(paraObj);
        highlightSelectedBlock();
        syncRulerHandles();
        if (activeTargetEl) activeTargetEl.textContent = label || 'Paragraf';
      });
      editable.addEventListener('keydown', function (ev) {
        if (ev.key === 'Tab') {
          handleWordTabKey(ev, editable);
        }
      });
    }
    populateRunsIntoEl(editable, paraObj.runs || []);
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

  function highlightSelectedBlock() {
    app.querySelectorAll('.tce-block').forEach(function (el) {
      el.classList.toggle('is-selected', Number(el.dataset.blockIdx) === selectedBlockIdx);
    });
    syncTableDock();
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

    if (type === 'kop') {
      const kWrap = h('div', { style: 'position:relative;' });
      if (mode !== 'preview') {
        kWrap.appendChild(h('div', { style: 'display:flex;justify-content:flex-end;margin-bottom:2px;' }, h('span', { className: 'tce-locked-badge', text: 'KOP Resmi Otomatis (Terkunci)' })));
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
            selectedBlockIdx = -1;
            highlightSelectedBlock();
          },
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
    if (block.type === 'rich_paragraph') {
      const marker = escStr(block.list_marker || '').trim();
      const body = (block.runs || []).map(function (r) { return r.text || ''; }).join('').trim();
      raw = marker ? (marker + ' ' + body) : body;
    } else if (block.type === 'rich_table' && Array.isArray(block.rows) && block.rows[0]) {
      const c0 = (block.rows[0].cells || []).find(function (c) { return c && !c.merged_skip; });
      if (c0 && Array.isArray(c0.paragraphs) && c0.paragraphs[0]) {
        raw = (c0.paragraphs[0].runs || []).map(function (r) { return r.text || ''; }).join('').trim();
      }
    } else if (typeof block.text === 'string') {
      raw = block.text.trim();
    }
    const clean = raw.replace(/\s+/g, ' ').trim();
    if (!clean) return '';
    const mPref = clean.match(/^((?:\d+|[a-zA-Z])\.|\(\d+\))\s+([^\s,;.:!?]+)/);
    if (mPref) return mPref[1] + ' ' + mPref[2] + '…';
    const firstWord = clean.split(' ')[0].replace(/[,;.:!?]+$/, '');
    return firstWord ? (firstWord + '…') : '';
  }

  function updatePageOverflowGuides() {
    if (!sheetsWrap) return;
    const dims = paperDims();
    const m = pageStyle.margins_mm || { top: 20, right: 20, bottom: 20, left: 25 };
    const limitPx = dims.h * PX_PER_MM;
    sheetsWrap.querySelectorAll('.tce-page-limit-line').forEach(function (n) { n.remove(); });
    sheetsWrap.querySelectorAll('.tce-sheet').forEach(function (sh, sIdx) {
      if (sh.scrollHeight > limitPx + 8) {
        const line = h('div', { className: 'tce-page-limit-line no-print', style: 'top:' + limitPx.toFixed(1) + 'px;' }, [
          h('span', { text: 'Batas Kertas Hal. ' + (sIdx + 1) + ' (' + (pageStyle.paper_size || 'A4') + ') — klik Auto Kata Penyambung' }),
        ]);
        sh.appendChild(line);
      }
    });
  }

  function autoPaginateCatchwords() {
    blocks = blocks.filter(function (b) { return !(b && b.type === 'page_break' && b.auto_catchword); });
    renderAll();

    const dims = paperDims();
    const m = pageStyle.margins_mm || { top: 20, right: 20, bottom: 20, left: 25 };
    const maxBodyPx = (dims.h - Number(m.top || 15) - Number(m.bottom || 15)) * PX_PER_MM;
    let inserted = 0;

    // Measure block DOM nodes inside each rendered sheet and split non-lampiran overflows.
    const insertIdxList = [];
    Array.from(sheetsWrap.querySelectorAll('.tce-sheet')).forEach(function (sh) {
      const bNodes = Array.from(sh.querySelectorAll(':scope > .tce-block'));
      let accH = 0;
      for (let i = 0; i < bNodes.length; i++) {
        const bEl = bNodes[i];
        const hPx = bEl.getBoundingClientRect().height / Math.max(0.4, currentZoom);
        if (accH > 60 && accH + hPx > maxBodyPx) {
          const bIdx = Number(bEl.dataset.blockIdx);
          if (Number.isFinite(bIdx) && bIdx > 0) {
            insertIdxList.push(bIdx);
            accH = hPx;
          }
        } else {
          accH += hPx;
        }
      }
    });

    insertIdxList.sort(function (a, b) { return b - a; }).forEach(function (bIdx) {
      const nextBlk = blocks[bIdx];
      if (!nextBlk || nextBlk.type === 'page_break') return;
      const cw = extractCatchwordText(nextBlk);
      blocks.splice(bIdx, 0, {
        id: 'pb_auto_' + Date.now().toString(36) + '_' + inserted,
        type: 'page_break',
        is_lampiran: false,
        auto_catchword: true,
        catchword: cw,
      });
      inserted++;
    });

    markDirty(true);
    renderAll();
    if (inserted > 0) {
      toast(inserted + ' pemisah halaman & kata penyambung kanan bawah ditambahkan.', 'success', 'Auto Kata Penyambung');
    } else {
      toast('Semua halaman saat ini sudah muat dalam batas kertas.', 'info', 'Auto Kata Penyambung');
    }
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
        const cw = escStr(block.catchword || '').trim();
        const isLamp = Boolean(block.is_lampiran);
        if (curSheet && cw !== '' && !isLamp) {
          curSheet.dataset.hasCatchword = '1';
          const cwEl = makePlainEditable('div', cw, function (v) { block.catchword = v; }, {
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
    const scale = Math.min(1, Math.max(0.45, avail / sheetPx));
    currentZoom = scale;
    sheetsWrap.style.transform = scale < 0.995 ? 'scale(' + scale.toFixed(3) + ')' : 'none';
    if (rulerHandles && rulerHandles.bar) {
      rulerHandles.bar.style.transform = scale < 0.995 ? 'scale(' + scale.toFixed(3) + ')' : 'none';
    }
    if (zoomPctEl) zoomPctEl.textContent = Math.round(scale * 100) + '%';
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

  function syncBlockToolbar(paraObj) {
    if (!paraObj) return;
    alignBtns.forEach(function (b) {
      b.classList.toggle('is-active', b.dataset.tceAlign === (paraObj.align || 'left'));
    });
    if (sbInput) sbInput.value = String(paraObj.space_before_pt ?? 0);
    if (saInput) saInput.value = String(paraObj.space_after_pt ?? 0);
    if (indInput) indInput.value = String(paraObj.indent_left_cm ?? paraObj.indent_cm ?? 0);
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

  function applyInlineCmd(cmd) {
    if (mode === 'preview') return;
    if (lastEditableEl && lastEditableEl.dataset.richEditable === '1') {
      lastEditableEl.focus();
      if (lastRange && lastEditableEl.contains(lastRange.commonAncestorContainer)) {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(lastRange);
      }
      document.execCommand(cmd, false, null);
      lastEditableEl.dispatchEvent(new Event('input', { bubbles: true }));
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

  // Track caret inside editable canvas elements for accurate {{token}} insertion
  document.addEventListener('selectionchange', function () {
    const sel = window.getSelection ? window.getSelection() : null;
    if (!sel || sel.rangeCount === 0) return;
    const r = sel.getRangeAt(0);
    if (sheetsWrap && sheetsWrap.contains(r.commonAncestorContainer)) {
      lastRange = r.cloneRange();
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

  function clearRunFontOverrides(blockList) {
    (blockList || []).forEach(function (blk) {
      if (!blk || typeof blk !== 'object') return;
      if (Array.isArray(blk.runs)) {
        blk.runs.forEach(function (r) { if (r && typeof r === 'object') delete r.font; });
      }
      if (Array.isArray(blk.rows)) {
        blk.rows.forEach(function (row) {
          if (!row || !Array.isArray(row.cells)) return;
          row.cells.forEach(function (cell) {
            if (!cell || !Array.isArray(cell.paragraphs)) return;
            cell.paragraphs.forEach(function (cp) {
              if (cp && Array.isArray(cp.runs)) {
                cp.runs.forEach(function (r) { if (r && typeof r === 'object') delete r.font; });
              }
            });
          });
        });
      }
    });
  }

  if (fontSel) {
    fontSel.addEventListener('change', function () {
      pageStyle.font_family = fontSel.value;
      pageStyle.has_explicit_style = true;
      pageStyle.exact_spacing = true;
      clearRunFontOverrides(blocks);
      markDirty(true);
      renderAll();
    });
  }
  const updateFontSize = function (val) {
    const num = Math.max(7, Math.min(24, Math.round(Number(val) * 2) / 2));
    if (!Number.isFinite(num)) return;
    pageStyle.font_size_pt = num;
    pageStyle.has_explicit_style = true;
    if (fontSizeInput) fontSizeInput.value = String(num);
    markDirty(true);
    renderAll();
  };
  if (fontSizeInput) fontSizeInput.addEventListener('change', function () { updateFontSize(fontSizeInput.value); });
  if (fontDecBtn) fontDecBtn.addEventListener('click', function () { updateFontSize(Number(pageStyle.font_size_pt || 11) - 0.5); });
  if (fontIncBtn) fontIncBtn.addEventListener('click', function () { updateFontSize(Number(pageStyle.font_size_pt || 11) + 0.5); });
  if (boldBtn) boldBtn.addEventListener('click', function () { applyInlineCmd('bold'); });
  if (italicBtn) italicBtn.addEventListener('click', function () { applyInlineCmd('italic'); });
  if (underlineBtn) underlineBtn.addEventListener('click', function () { applyInlineCmd('underline'); });

  alignBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!selectedParaRef) {
        toast('Klik sebuah paragraf terlebih dahulu.', 'info', 'Alignment');
        return;
      }
      selectedParaRef.align = btn.dataset.tceAlign;
      syncBlockToolbar(selectedParaRef);
      markDirty(true);
      renderAll();
    });
  });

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
    pdfDownloadBtn.addEventListener('click', function () {
      if (typeof window.downloadOfficialPdf === 'function') {
        window.downloadOfficialPdf(BOOT.pdf_filename || BOOT.kode_dokumen || 'SURAT_DINAS', pdfDownloadBtn);
      } else {
        window.print();
      }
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
        toast(json.message || 'Kanvas berhasil disinkronkan ulang.', 'success', 'Tersinkron');
      } catch (e) {
        toast('Terjadi gangguan jaringan.', 'error', 'Gagal Sinkron');
      }
    });
  }

  // Save via AJAX (graceful fallback to form POST)
  async function saveTemplate() {
    if (isSaving) return;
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

  // Keyboard shortcuts (Ctrl+S save, Ctrl+Z undo, Ctrl+B/I/U inline formatting)
  document.addEventListener('keydown', function (ev) {
    if (!(ev.ctrlKey || ev.metaKey)) return;
    const k = ev.key.toLowerCase();
    if (k === 's') {
      ev.preventDefault();
      saveTemplate();
    } else if (k === 'b' || k === 'i' || k === 'u') {
      if (lastEditableEl && lastEditableEl.dataset.richEditable === '1' && sheetsWrap && sheetsWrap.contains(document.activeElement)) {
        ev.preventDefault();
        applyInlineCmd(k === 'b' ? 'bold' : (k === 'i' ? 'italic' : 'underline'));
      }
    } else if (k === 'z' && !ev.shiftKey && !app.contains(document.activeElement?.closest('[contenteditable]'))) {
      ev.preventDefault();
      if (undoBtn && !undoBtn.disabled) undoBtn.click();
    }
  });

  window.addEventListener('beforeunload', function (ev) {
    if (!isDirty) return;
    ev.preventDefault();
    ev.returnValue = '';
  });

  if (desk) {
    desk.addEventListener('mousedown', function (ev) {
      if (ev.target && !ev.target.closest('.tce-block') && !ev.target.closest('.tce-sticky') && !ev.target.closest('#tceTableDock')) {
        selectedBlockIdx = -1;
        highlightSelectedBlock();
        const ae = document.activeElement;
        if (ae && typeof ae.blur === 'function' && ae.closest && ae.closest('.tce-block')) {
          ae.blur();
        }
      }
    });
  }

  if (typeof ResizeObserver !== 'undefined' && desk) {
    new ResizeObserver(fitZoom).observe(desk);
  } else {
    window.addEventListener('resize', fitZoom);
  }

  syncPageToolbar();
  renderAll();
})();
