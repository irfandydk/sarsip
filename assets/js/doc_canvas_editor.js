/**
 * E-SAR (sarsip) Shared Word-Canvas Editor (SMEAC QR-SAR pattern)
 * - Plain-text direct editing (contenteditable="plaintext-only" + paste sanitizer)
 * - Zero markup string injection, zero native browser dialogs
 * - Uses window.apiFetch, window.showToast, window.confirmAction
 * - Optimistic concurrency lock via rev (HTTP 409 handling)
 * - Unified Undo/Redo (text + global/element format styles)
 * - Floating format toolbar minimizable to "Aa Format" pill
 */
(function () {
  'use strict';

  const app = document.getElementById('docCanvasApp');
  if (!app) return;

  const asPlainObj = function (v) {
    return (v && typeof v === 'object' && !Array.isArray(v)) ? Object.assign({}, v) : {};
  };

  let BOOT = {
    doc_type: app.dataset.docType || '',
    ref_id: parseInt(app.dataset.refId || '0', 10) || 0,
    sub_id: parseInt(app.dataset.subId || '0', 10) || 0,
    rev: parseInt(app.dataset.rev || '0', 10) || 0,
    source_hash: '',
    can_edit: app.dataset.canEdit === '1',
    title: document.title || 'Dokumen',
    filename: 'DOKUMEN_ESAR',
    fields: {},
    overrides: {},
    styles: { global: {}, elements: {} },
    save_url: 'index.php?api=canvas_save',
    reset_url: 'index.php?api=canvas_reset',
    export_docx_url: 'index.php?action=canvas_export_docx',
  };

  try {
    const bootEl = document.getElementById('docCanvasBootstrap');
    if (bootEl && bootEl.textContent) {
      BOOT = Object.assign(BOOT, JSON.parse(bootEl.textContent));
    }
  } catch (err) {
    // keep default BOOT
  }

  const FONT_STACKS = {
    'Arial': 'Arial, Helvetica, sans-serif',
    'Times New Roman': "'Times New Roman', Times, serif",
    'Bookman Old Style': "'Bookman Old Style', 'Bookman', 'URW Bookman', 'URW Bookman L', Georgia, serif",
    'Calibri': "Calibri, 'Segoe UI', Arial, sans-serif",
    'Cambria': "Cambria, Georgia, 'Times New Roman', serif",
    'Tahoma': 'Tahoma, Geneva, sans-serif',
    'Garamond': "Garamond, 'EB Garamond', Georgia, serif",
    'Verdana': 'Verdana, Geneva, sans-serif',
    'Georgia': 'Georgia, serif',
    'Aptos': "Aptos, Calibri, 'Segoe UI', Arial, sans-serif",
    'Trebuchet MS': "'Trebuchet MS', Helvetica, sans-serif",
    'Century Gothic': "'Century Gothic', Arial, sans-serif",
    'Courier New': "'Courier New', Courier, monospace",
  };
  const MIN_PT = 7;
  const MAX_PT = 24;
  const MAX_HISTORY = 80;
  const COLLAPSE_KEY = 'esar_doc_fmt_collapsed';

  const origFields = asPlainObj(BOOT.fields);
  const overrides = asPlainObj(BOOT.overrides);
  const rawStyles = asPlainObj(BOOT.styles);
  const rawEls = asPlainObj(rawStyles.elements);
  const cleanEls = {};
  Object.keys(rawEls).forEach(function (k) {
    const props = asPlainObj(rawEls[k]);
    if (Object.keys(props).length > 0) cleanEls[k] = props;
  });
  const docStyles = {
    global: asPlainObj(rawStyles.global),
    elements: cleanEls,
  };

  let rev = Number.isInteger(BOOT.rev) ? BOOT.rev : (parseInt(String(BOOT.rev || 0), 10) || 0);
  let canEdit = Boolean(BOOT.can_edit);
  let textDirty = false;
  let stylesDirty = false;
  let activeEl = null;
  let formatScope = 'element';
  let isSaving = false;

  const undoStack = [];
  const redoStack = [];
  const pendingTextMap = new Map();

  const $ = function (sel, root) { return (root || document).querySelector(sel); };
  const $$ = function (sel, root) { return Array.from((root || document).querySelectorAll(sel)); };

  const docWrap = $('#doc-canvas-doc-wrap');
  const desk = $('#doc-canvas-desk');
  const rulerSticky = $('#wceRulerSticky');
  const btnToggleRuler = $('#btnDocToggleRuler');
  const btnToggleGuides = $('#btnDocToggleGuides');
  const zoomPctEl = $('#docZoomPct');
  const PX_PER_CM = 37.795275591;
  const RULER_KEY = 'esar_wce_ruler';
  const GUIDES_KEY = 'esar_wce_guides';
  const badgeStatus = $('#docStatusBadge');
  const badgeRev = $('#docRevBadge');
  const badgeUnsaved = $('#docUnsavedBadge');

  const btnSave = $('#btnDocSaveDraft');
  const btnReset = $('#btnDocResetDraft');
  const btnPrint = $('#btnDocPrint');
  const btnPdf = $('#btnDocDownloadPdf');
  const btnDocx = $('#btnDocExportDocx');

  const floatingBar = $('#docFloatingFormatBar');
  const expandBtn = $('#docFloatingFormatExpand');
  const minimizeBtn = $('#btnDocFmtMinimize');
  const btnUndo = $('#btnDocFmtUndo');
  const btnRedo = $('#btnDocFmtRedo');
  const btnScope = $('#btnDocFmtScope');
  const scopeTextEl = $('#docFmtScopeText');
  const targetLabelEl = $('#docFmtTargetLabel');
  const fontSelect = $('#docFmtFont');
  const sizeValEl = $('#docFmtSizeVal');
  const btnDec = $('#btnDocFmtSizeDec');
  const btnInc = $('#btnDocFmtSizeInc');
  const btnBold = $('#btnDocFmtBold');
  const btnItalic = $('#btnDocFmtItalic');
  const btnUnderline = $('#btnDocFmtUnderline');
  const lineHeightSelect = $('#docFmtLineHeight');
  const btnResetFmt = $('#btnDocFmtReset');
  const alignButtons = $$('.doc-fmt-align', app);
  const elOnlyButtons = $$('.doc-fmt-el-only', app);

  function toast(message, type, title) {
    if (typeof window.showToast === 'function') {
      window.showToast(message, type || 'info', title || '');
    }
  }

  function confirmModal(opts) {
    if (typeof window.confirmAction === 'function') {
      return window.confirmAction(opts);
    }
    return Promise.resolve(false);
  }

  function normalizePlainText(raw) {
    return String(raw || '')
      .replace(/\u00A0/g, ' ')
      .replace(/\r\n?/g, '\n')
      .replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/g, '')
      .split('\n')
      .map(function (ln) { return ln.replace(/[ \t]+$/, ''); })
      .join('\n')
      .replace(/\n{3,}/g, '\n\n')
      .replace(/^\n+|\n+$/g, '');
  }

  function fieldText(el) {
    return normalizePlainText(el ? el.innerText : '');
  }

  const cloneObj = function (o) {
    return JSON.parse(JSON.stringify(o || {}));
  };

  const cloneNodes = function (el) {
    return Array.from(el.childNodes).map(function (n) { return n.cloneNode(true); });
  };

  function nodesEqual(a, b) {
    if (a.length !== b.length) return false;
    for (let i = 0; i < a.length; i++) {
      if (!a[i].isEqualNode(b[i])) return false;
    }
    return true;
  }

  function restoreNodes(el, snapshot) {
    el.replaceChildren.apply(el, snapshot.map(function (n) { return n.cloneNode(true); }));
  }

  const supportsPlaintextOnly = (function () {
    try {
      const d = document.createElement('div');
      d.contentEditable = 'plaintext-only';
      return d.contentEditable === 'plaintext-only';
    } catch (err) {
      return false;
    }
  })();

  function insertPlainTextAtCursor(text) {
    const sel = window.getSelection ? window.getSelection() : null;
    if (sel && sel.rangeCount > 0) {
      const range = sel.getRangeAt(0);
      range.deleteContents();
      const node = document.createTextNode(text);
      range.insertNode(node);
      range.setStartAfter(node);
      range.setEndAfter(node);
      sel.removeAllRanges();
      sel.addRange(range);
      return;
    }
    if (typeof document.execCommand === 'function') {
      document.execCommand('insertText', false, text);
    }
  }

  function hasUnsaved() {
    return textDirty || stylesDirty;
  }

  function syncStatusBadges() {
    const edited = Object.keys(overrides).length > 0 || rev > 0;
    if (badgeStatus) {
      badgeStatus.textContent = edited ? 'Disunting' : 'Otomatis';
      badgeStatus.className = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold ' +
        (edited
          ? 'border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/20 dark:text-amber-300'
          : 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/20 dark:text-emerald-300');
    }
    if (badgeRev) {
      badgeRev.textContent = 'rev ' + String(rev);
    }
    if (badgeUnsaved) {
      const show = hasUnsaved();
      badgeUnsaved.classList.toggle('hidden', !show);
      badgeUnsaved.classList.toggle('inline-flex', show);
    }
  }

  function syncFieldEditedClass(el) {
    const key = el.dataset.fieldKey;
    if (!key) return;
    const isEdited = Object.prototype.hasOwnProperty.call(overrides, key);
    el.classList.toggle('doc-canvas-edited', isEdited);
  }

  function recordFieldChange(el) {
    const key = el.dataset.fieldKey;
    if (!key) return;
    const current = fieldText(el);
    const hasOrig = Object.prototype.hasOwnProperty.call(origFields, key);
    const origVal = hasOrig ? normalizePlainText(origFields[key]) : '';

    if (hasOrig && current === origVal) {
      delete overrides[key];
    } else if (!hasOrig && current === '') {
      delete overrides[key];
    } else {
      overrides[key] = current;
    }
    textDirty = true;
    syncFieldEditedClass(el);
    syncStatusBadges();
  }

  function collectAllFieldOverrides() {
    $$('[data-field-key]', app).forEach(function (el) {
      if (!el.isContentEditable) return;
      const key = el.dataset.fieldKey;
      if (!key) return;
      const current = fieldText(el);
      const hasOrig = Object.prototype.hasOwnProperty.call(origFields, key);
      const origVal = hasOrig ? normalizePlainText(origFields[key]) : '';

      if (hasOrig && current === origVal) {
        delete overrides[key];
      } else if (!hasOrig && current === '') {
        delete overrides[key];
      } else {
        overrides[key] = current;
      }
      syncFieldEditedClass(el);
    });
  }

  function updateHistoryButtons() {
    if (btnUndo) btnUndo.disabled = undoStack.length === 0;
    if (btnRedo) btnRedo.disabled = redoStack.length === 0;
  }

  function pushHistory(entry) {
    undoStack.push(entry);
    if (undoStack.length > MAX_HISTORY) undoStack.shift();
    redoStack.length = 0;
    updateHistoryButtons();
  }

  function flushPendingText(targetEl) {
    const targets = targetEl ? [targetEl] : Array.from(pendingTextMap.keys());
    targets.forEach(function (el) {
      const pending = pendingTextMap.get(el);
      if (!pending) return;
      clearTimeout(pending.timer);
      pendingTextMap.delete(el);
      const afterNodes = cloneNodes(el);
      if (!nodesEqual(pending.beforeNodes, afterNodes)) {
        pushHistory({ type: 'text', el: el, beforeNodes: pending.beforeNodes, afterNodes: afterNodes });
        el._wceLastNodes = afterNodes;
      }
    });
  }

  function applyGlobalCssVars() {
    if (!docWrap) return;
    const g = asPlainObj(docStyles.global);
    if (g.fontFamily && FONT_STACKS[g.fontFamily]) {
      docWrap.style.setProperty('--doc-font-family', FONT_STACKS[g.fontFamily]);
    } else {
      docWrap.style.removeProperty('--doc-font-family');
    }
    const size = g.fontSizePt !== undefined ? g.fontSizePt : g.fontSize;
    if (size !== undefined && size !== null && size !== '') {
      docWrap.style.setProperty('--doc-font-size', String(size) + 'pt');
    } else {
      docWrap.style.removeProperty('--doc-font-size');
    }
    if (g.lineHeight !== undefined && g.lineHeight !== null && g.lineHeight !== '') {
      docWrap.style.setProperty('--doc-line-height', String(g.lineHeight));
    } else {
      docWrap.style.removeProperty('--doc-line-height');
    }
  }

  function applyElementStyleProps(styleKey) {
    if (!styleKey) return;
    const selector = '[data-style-key="' + (window.CSS && CSS.escape ? CSS.escape(styleKey) : styleKey.replace(/"/g, '\\"')) + '"]';
    const el = app.querySelector(selector);
    if (!el) return;
    const p = asPlainObj(docStyles.elements[styleKey]);

    if (p.fontFamily && FONT_STACKS[p.fontFamily]) {
      el.style.setProperty('--el-ff', FONT_STACKS[p.fontFamily]);
      el.dataset.sFf = '1';
    } else {
      el.style.removeProperty('--el-ff');
      delete el.dataset.sFf;
    }

    const size = p.fontSizePt !== undefined ? p.fontSizePt : p.fontSize;
    if (size !== undefined && size !== null && size !== '') {
      el.style.setProperty('--el-fs', String(size) + 'pt');
      el.dataset.sFs = '1';
    } else {
      el.style.removeProperty('--el-fs');
      delete el.dataset.sFs;
    }

    if (p.lineHeight !== undefined && p.lineHeight !== null && p.lineHeight !== '') {
      el.style.setProperty('--el-lh', String(p.lineHeight));
      el.dataset.sLh = '1';
      const lhBlock = el.closest('p, td, th, li, div');
      if (lhBlock && lhBlock !== el) lhBlock.style.lineHeight = String(p.lineHeight);
    } else {
      el.style.removeProperty('--el-lh');
      delete el.dataset.sLh;
      const lhBlockClear = el.closest('p, td, th, li, div');
      if (lhBlockClear && lhBlockClear !== el) lhBlockClear.style.lineHeight = '';
    }

    const isBold = Object.prototype.hasOwnProperty.call(p, 'bold')
      ? Boolean(p.bold)
      : (p.fontWeight ? p.fontWeight === 'bold' : null);
    if (isBold !== null) {
      el.style.setProperty('--el-fw', isBold ? '700' : '400');
      el.dataset.sFw = '1';
    } else {
      el.style.removeProperty('--el-fw');
      delete el.dataset.sFw;
    }

    const isItalic = Object.prototype.hasOwnProperty.call(p, 'italic')
      ? Boolean(p.italic)
      : (p.fontStyle ? p.fontStyle === 'italic' : null);
    if (isItalic !== null) {
      el.style.setProperty('--el-fst', isItalic ? 'italic' : 'normal');
      el.dataset.sFst = '1';
    } else {
      el.style.removeProperty('--el-fst');
      delete el.dataset.sFst;
    }

    const isUnderline = Object.prototype.hasOwnProperty.call(p, 'underline')
      ? Boolean(p.underline)
      : (p.textDecoration ? p.textDecoration === 'underline' : null);
    if (isUnderline !== null) {
      el.style.setProperty('--el-td', isUnderline ? 'underline' : 'none');
      el.dataset.sTd = '1';
    } else {
      el.style.removeProperty('--el-td');
      delete el.dataset.sTd;
    }

    const align = p.align || p.textAlign || '';
    if (align && ['left', 'center', 'right', 'justify'].includes(align)) {
      el.style.setProperty('--el-ta', align);
      el.dataset.sTa = align;
      const taBlock = el.closest('p, td, th, li, div');
      if (taBlock && taBlock !== el) taBlock.style.textAlign = align;
    } else {
      el.style.removeProperty('--el-ta');
      delete el.dataset.sTa;
      const taBlockClear = el.closest('p, td, th, li, div');
      if (taBlockClear && taBlockClear !== el) taBlockClear.style.textAlign = '';
    }

    const ownerBlock = el.closest('p, li, div') || el;
    const setIndent = function (propName, cssVar, dataFlag, cssProp, val) {
      if (val !== undefined && val !== null && Number.isFinite(Number(val))) {
        const str = String(Number(val)) + 'cm';
        el.style.setProperty(cssVar, str);
        el.dataset[dataFlag] = '1';
        if (ownerBlock && ownerBlock !== el) ownerBlock.style[cssProp] = str;
      } else {
        el.style.removeProperty(cssVar);
        delete el.dataset[dataFlag];
        if (ownerBlock && ownerBlock !== el) ownerBlock.style[cssProp] = '';
      }
    };
    setIndent('indentLeftCm', '--el-il', 'sIl', 'paddingLeft', p.indentLeftCm);
    setIndent('indentRightCm', '--el-ir', 'sIr', 'paddingRight', p.indentRightCm);
    setIndent('firstLineCm', '--el-fi', 'sFi', 'textIndent', p.firstLineCm);
  }

  function applyAllSavedStyles() {
    applyGlobalCssVars();
    Object.keys(docStyles.elements).forEach(applyElementStyleProps);
  }

  function matchFontName(computedFont) {
    const lower = String(computedFont || '').toLowerCase();
    const names = Object.keys(FONT_STACKS);
    for (let i = 0; i < names.length; i++) {
      if (lower.includes(names[i].toLowerCase())) return names[i];
    }
    return 'Arial';
  }

  function pxToPtHalf(pxVal) {
    const px = parseFloat(pxVal);
    if (!Number.isFinite(px) || px <= 0) return 10.5;
    return Math.round(((px * 72) / 96) * 2) / 2;
  }

  function getEffectiveScope() {
    if (!activeEl || !activeEl.dataset.styleKey) return 'global';
    return formatScope === 'global' ? 'global' : 'element';
  }

  function getCurrentFontSizePt(scope) {
    if (scope === 'element' && activeEl) {
      const p = asPlainObj(docStyles.elements[activeEl.dataset.styleKey]);
      const sz = p.fontSizePt !== undefined ? p.fontSizePt : p.fontSize;
      if (Number.isFinite(Number(sz))) return Number(sz);
      return pxToPtHalf(window.getComputedStyle(activeEl).fontSize);
    }
    const gs = docStyles.global.fontSizePt !== undefined ? docStyles.global.fontSizePt : docStyles.global.fontSize;
    if (Number.isFinite(Number(gs))) return Number(gs);
    return 10.5;
  }

  function setBtnActive(btn, isActive) {
    if (!btn) return;
    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    btn.classList.toggle('bg-orange-100', isActive);
    btn.classList.toggle('text-orange-700', isActive);
    btn.classList.toggle('dark:bg-orange-500/25', isActive);
    btn.classList.toggle('dark:text-orange-300', isActive);
  }

  function syncToolbarUi() {
    const scope = getEffectiveScope();
    const isEl = scope === 'element' && activeEl;

    if (scopeTextEl) scopeTextEl.textContent = scope === 'global' ? 'Semua' : 'Sel';
    if (btnScope) {
      btnScope.classList.toggle('border-orange-400', scope === 'global');
      btnScope.classList.toggle('text-orange-700', scope === 'global');
      btnScope.classList.toggle('dark:text-orange-300', scope === 'global');
    }
    if (targetLabelEl) {
      const label = scope === 'global' ? 'Seluruh Dok.' : (activeEl.dataset.styleLabel || activeEl.dataset.styleKey || 'Sel aktif');
      targetLabelEl.textContent = label;
      targetLabelEl.title = label;
    }

    elOnlyButtons.forEach(function (b) { b.disabled = !isEl; });

    let curFont = 'Arial';
    let curSize = 10.5;
    let curLh = '1.25';
    let curBold = false;
    let curItalic = false;
    let curUnderline = false;
    let curAlign = 'left';

    if (isEl) {
      const p = asPlainObj(docStyles.elements[activeEl.dataset.styleKey]);
      const cs = window.getComputedStyle(activeEl);
      curFont = p.fontFamily || matchFontName(cs.fontFamily);
      const sz = p.fontSizePt !== undefined ? p.fontSizePt : p.fontSize;
      curSize = Number.isFinite(Number(sz)) ? Number(sz) : pxToPtHalf(cs.fontSize);
      curLh = p.lineHeight !== undefined ? String(p.lineHeight) : '1.25';
      curBold = Object.prototype.hasOwnProperty.call(p, 'bold')
        ? Boolean(p.bold)
        : (parseInt(cs.fontWeight, 10) >= 600);
      curItalic = Object.prototype.hasOwnProperty.call(p, 'italic')
        ? Boolean(p.italic)
        : (cs.fontStyle === 'italic');
      const deco = cs.textDecorationLine || cs.textDecoration || '';
      curUnderline = Object.prototype.hasOwnProperty.call(p, 'underline')
        ? Boolean(p.underline)
        : String(deco).includes('underline');
      const ta = p.align || p.textAlign || cs.textAlign || 'left';
      curAlign = ta === 'start' ? 'left' : (ta === 'end' ? 'right' : ta);
    } else {
      const g = asPlainObj(docStyles.global);
      curFont = g.fontFamily || 'Arial';
      const gs = g.fontSizePt !== undefined ? g.fontSizePt : g.fontSize;
      curSize = Number.isFinite(Number(gs)) ? Number(gs) : 10.5;
      curLh = g.lineHeight !== undefined ? String(g.lineHeight) : '1.25';
    }

    if (fontSelect) fontSelect.value = FONT_STACKS[curFont] ? curFont : 'Arial';
    if (sizeValEl) sizeValEl.textContent = String(Number(curSize.toFixed(1))) + 'pt';
    if (lineHeightSelect) {
      const opts = Array.from(lineHeightSelect.options).map(function (o) { return o.value; });
      if (opts.includes(curLh)) {
        lineHeightSelect.value = curLh;
      } else {
        const target = parseFloat(curLh) || 1.25;
        let closest = '1.25';
        let minDiff = Infinity;
        opts.forEach(function (ov) {
          const diff = Math.abs(parseFloat(ov) - target);
          if (diff < minDiff) { minDiff = diff; closest = ov; }
        });
        lineHeightSelect.value = closest;
      }
    }

    setBtnActive(btnBold, Boolean(isEl && curBold));
    setBtnActive(btnItalic, Boolean(isEl && curItalic));
    setBtnActive(btnUnderline, Boolean(isEl && curUnderline));
    alignButtons.forEach(function (b) {
      setBtnActive(b, Boolean(isEl && b.dataset.align === curAlign));
    });
    syncRulerHandles();
  }

  function mutateStyle(mutator, forceScope) {
    if (!canEdit) return;
    flushPendingText();
    const scope = forceScope || getEffectiveScope();
    if (scope === 'element') {
      if (!activeEl || !activeEl.dataset.styleKey) return;
      const key = activeEl.dataset.styleKey;
      const before = cloneObj(docStyles.elements[key] || {});
      const next = cloneObj(before);
      mutator(next);
      if (Object.keys(next).length === 0) delete docStyles.elements[key];
      else docStyles.elements[key] = next;
      const after = cloneObj(docStyles.elements[key] || {});
      if (JSON.stringify(before) !== JSON.stringify(after)) {
        pushHistory({ type: 'style', scope: 'element', key: key, before: before, after: after });
        applyElementStyleProps(key);
        stylesDirty = true;
        syncStatusBadges();
      }
    } else {
      const before = cloneObj(docStyles.global || {});
      const next = cloneObj(before);
      mutator(next);
      docStyles.global = next;
      const after = cloneObj(docStyles.global || {});
      if (JSON.stringify(before) !== JSON.stringify(after)) {
        pushHistory({ type: 'style', scope: 'global', key: '', before: before, after: after });
        applyGlobalCssVars();
        stylesDirty = true;
        syncStatusBadges();
      }
    }
    syncToolbarUi();
  }

  function applyHistoryEntry(entry, direction) {
    if (!entry) return;
    if (entry.type === 'text' && entry.el) {
      const nodes = direction === 'undo' ? entry.beforeNodes : entry.afterNodes;
      restoreNodes(entry.el, nodes);
      entry.el._wceLastNodes = cloneNodes(entry.el);
      recordFieldChange(entry.el);
      setActiveEditable(entry.el);
    } else if (entry.type === 'style') {
      const snapshot = cloneObj(direction === 'undo' ? entry.before : entry.after);
      if (entry.scope === 'global') {
        docStyles.global = snapshot;
        applyGlobalCssVars();
      } else if (entry.key) {
        if (Object.keys(snapshot).length === 0) delete docStyles.elements[entry.key];
        else docStyles.elements[entry.key] = snapshot;
        applyElementStyleProps(entry.key);
      }
      stylesDirty = true;
      syncStatusBadges();
      syncToolbarUi();
    }
  }

  function doUndo() {
    flushPendingText();
    const entry = undoStack.pop();
    if (!entry) return;
    redoStack.push(entry);
    applyHistoryEntry(entry, 'undo');
    updateHistoryButtons();
  }

  function doRedo() {
    flushPendingText();
    const entry = redoStack.pop();
    if (!entry) return;
    undoStack.push(entry);
    applyHistoryEntry(entry, 'redo');
    updateHistoryButtons();
  }

  function setActiveEditable(el) {
    if (activeEl === el) {
      syncToolbarUi();
      return;
    }
    if (activeEl) activeEl.classList.remove('is-fmt-active');
    activeEl = el || null;
    if (activeEl) activeEl.classList.add('is-fmt-active');
    syncToolbarUi();
  }

  function seedOrigField(el) {
    const key = el.dataset.fieldKey;
    if (!key || Object.prototype.hasOwnProperty.call(origFields, key)) return;
    if (el.hasAttribute('data-orig-value')) {
      origFields[key] = String(el.getAttribute('data-orig-value') || '');
    } else if (!Object.prototype.hasOwnProperty.call(overrides, key)) {
      origFields[key] = fieldText(el);
    }
  }

  function armEditable(el) {
    if (!canEdit) return;
    seedOrigField(el);
    if (!el.hasAttribute('data-style-key') && el.dataset.fieldKey) {
      el.dataset.styleKey = el.dataset.fieldKey;
    }
    el.setAttribute('contenteditable', supportsPlaintextOnly ? 'plaintext-only' : 'true');
    el._wceLastNodes = cloneNodes(el);

    el.addEventListener('paste', function (e) {
      e.preventDefault();
      flushPendingText(el);
      const beforeNodes = cloneNodes(el);
      const clip = e.clipboardData || window.clipboardData;
      const raw = clip ? clip.getData('text/plain') : '';
      const clean = normalizePlainText(raw);
      insertPlainTextAtCursor(clean);
      const afterNodes = cloneNodes(el);
      if (!nodesEqual(beforeNodes, afterNodes)) {
        pushHistory({ type: 'text', el: el, beforeNodes: beforeNodes, afterNodes: afterNodes });
        el._wceLastNodes = afterNodes;
      }
      recordFieldChange(el);
    });

    el.addEventListener('focus', function () {
      setActiveEditable(el);
    });

    el.addEventListener('input', function () {
      recordFieldChange(el);
      const existing = pendingTextMap.get(el);
      const beforeNodes = existing ? existing.beforeNodes : (el._wceLastNodes || cloneNodes(el));
      if (existing) clearTimeout(existing.timer);
      const timer = setTimeout(function () {
        pendingTextMap.delete(el);
        const afterNodes = cloneNodes(el);
        if (!nodesEqual(beforeNodes, afterNodes)) {
          pushHistory({ type: 'text', el: el, beforeNodes: beforeNodes, afterNodes: afterNodes });
          el._wceLastNodes = afterNodes;
        }
      }, 350);
      pendingTextMap.set(el, { beforeNodes: beforeNodes, timer: timer });
    });

    el.addEventListener('blur', function () {
      flushPendingText(el);
    });

    el.addEventListener('keydown', function (e) {
      if (e.key !== 'Tab') return;
      e.preventDefault();
      e.stopPropagation();
      setActiveEditable(el);

      const sel = window.getSelection ? window.getSelection() : null;
      const hasSel = Boolean(sel && sel.rangeCount > 0 && !sel.getRangeAt(0).collapsed);

      if (hasSel && el.dataset.styleKey) {
        const delta = e.shiftKey ? -1.27 : 1.27;
        mutateStyle(function (st) {
          const cur = Number.isFinite(Number(st.indentLeftCm)) ? Number(st.indentLeftCm) : 0;
          const next = Math.round(Math.max(0, Math.min(10, cur + delta)) * 100) / 100;
          if (next <= 0.001) delete st.indentLeftCm;
          else st.indentLeftCm = next;
        }, 'element');
        return;
      }

      if (e.shiftKey) {
        if (sel && sel.rangeCount > 0) {
          const range = sel.getRangeAt(0);
          const sc = range.startContainer;
          const so = range.startOffset;
          if (sc.nodeType === 3 && so > 0 && (sc.nodeValue || '').charAt(so - 1) === '\t') {
            flushPendingText(el);
            const beforeNodes = cloneNodes(el);
            range.setStart(sc, so - 1);
            range.setEnd(sc, so);
            range.deleteContents();
            sel.removeAllRanges();
            sel.addRange(range);
            const afterNodes = cloneNodes(el);
            if (!nodesEqual(beforeNodes, afterNodes)) {
              pushHistory({ type: 'text', el: el, beforeNodes: beforeNodes, afterNodes: afterNodes });
              el._wceLastNodes = afterNodes;
            }
            recordFieldChange(el);
            return;
          }
        }
        if (el.dataset.styleKey) {
          mutateStyle(function (st) {
            const cur = Number.isFinite(Number(st.indentLeftCm)) ? Number(st.indentLeftCm) : 0;
            if (cur > 0.001) {
              const next = Math.round(Math.max(0, cur - 1.27) * 100) / 100;
              if (next <= 0.001) delete st.indentLeftCm;
              else st.indentLeftCm = next;
            } else if (Number.isFinite(Number(st.firstLineCm)) && Number(st.firstLineCm) > 0.001) {
              delete st.firstLineCm;
            }
          }, 'element');
        }
        return;
      }

      flushPendingText(el);
      const beforeNodes = cloneNodes(el);
      insertPlainTextAtCursor('\t');
      const afterNodes = cloneNodes(el);
      if (!nodesEqual(beforeNodes, afterNodes)) {
        pushHistory({ type: 'text', el: el, beforeNodes: beforeNodes, afterNodes: afterNodes });
        el._wceLastNodes = afterNodes;
      }
      recordFieldChange(el);
    });
  }

  async function saveDraft(silentSuccess) {
    if (!canEdit || isSaving) return true;
    flushPendingText();
    collectAllFieldOverrides();

    isSaving = true;
    if (btnSave) btnSave.disabled = true;

    try {
      const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
      const res = await fetcher(BOOT.save_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: {
          doc_type: BOOT.doc_type,
          ref_id: BOOT.ref_id,
          sub_id: BOOT.sub_id,
          rev: rev,
          source_hash: BOOT.source_hash || '',
          overrides: overrides,
          styles: docStyles,
        },
      });

      let data = {};
      try { data = await res.json(); } catch (err) { data = {}; }

      if (res.status === 409) {
        const msg = data.message || 'Draf telah berubah di tab/pengguna lain. Muat ulang halaman sebelum menyimpan ulang.';
        toast(msg, 'error', 'Konflik Revisi (409)');
        const reloadNow = await confirmModal({
          title: 'Konflik Revisi Draf',
          text: msg + ' Muat ulang halaman sekarang?',
          confirmText: 'Muat Ulang',
          cancelText: 'Tetap di Sini',
          isDanger: true,
        });
        if (reloadNow) {
          textDirty = false;
          stylesDirty = false;
          window.location.reload();
        }
        return false;
      }

      if (!res.ok || !data.ok) {
        toast(data.message || ('Gagal menyimpan draf (' + res.status + ').'), 'error', 'Gagal Menyimpan');
        return false;
      }

      rev = Number.isInteger(data.rev) ? data.rev : (parseInt(String(data.rev || rev + 1), 10) || rev + 1);
      textDirty = false;
      stylesDirty = false;
      syncStatusBadges();
      if (!silentSuccess) {
        toast(data.message || 'Draf dokumen berhasil disimpan.', 'success', 'Tersimpan');
      }
      return true;
    } catch (err) {
      toast('Terjadi kesalahan jaringan saat menyimpan draf.', 'error', 'Kesalahan');
      return false;
    } finally {
      isSaving = false;
      if (btnSave) btnSave.disabled = false;
    }
  }

  async function resetDraft() {
    if (!canEdit) return;
    const confirmed = await confirmModal({
      title: 'Reset ke Data Asli?',
      text: 'Seluruh suntingan teks dan format manual pada dokumen ini akan dihapus dan dikembalikan ke data database.',
      confirmText: 'Ya, Reset',
      cancelText: 'Batal',
      isDanger: true,
    });
    if (!confirmed) return;

    if (btnReset) btnReset.disabled = true;
    try {
      const fetcher = typeof window.apiFetch === 'function' ? window.apiFetch : fetch;
      const res = await fetcher(BOOT.reset_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: {
          doc_type: BOOT.doc_type,
          ref_id: BOOT.ref_id,
          sub_id: BOOT.sub_id,
        },
      });
      let data = {};
      try { data = await res.json(); } catch (err) { data = {}; }
      if (!res.ok || !data.ok) {
        toast(data.message || 'Gagal mereset draf dokumen.', 'error');
        if (btnReset) btnReset.disabled = false;
        return;
      }
      textDirty = false;
      stylesDirty = false;
      toast('Dokumen dikembalikan ke data asli.', 'success');
      window.location.reload();
    } catch (err) {
      toast('Terjadi kesalahan jaringan saat mereset dokumen.', 'error');
      if (btnReset) btnReset.disabled = false;
    }
  }

  // ---- Auto fit-to-width zoom (screen only; print & PDF normalize to 1) ----
  let sheets = [];
  let sheetWidths = [];

  function measureSheets() {
    sheets = desk ? $$('.doc-canvas-sheet, .page-sheet', desk) : [];
    sheetWidths = sheets.map(function (sh) {
      const prevZoom = sh.style.zoom;
      sh.style.zoom = '1';
      const w = sh.offsetWidth || 794;
      sh.style.zoom = prevZoom;
      return w;
    });
  }

  let rulerState = null;
  let wceGuideLine = null;
  let wceTooltip = null;

  function ensureWceOverlay() {
    if (!wceGuideLine) {
      wceGuideLine = document.createElement('div');
      wceGuideLine.className = 'wce-ruler-guide-line no-print';
      document.body.appendChild(wceGuideLine);
    }
    if (!wceTooltip) {
      wceTooltip = document.createElement('div');
      wceTooltip.className = 'wce-ruler-tooltip no-print';
      document.body.appendChild(wceTooltip);
    }
  }

  function activeStyleIndentObj() {
    if (!activeEl || !activeEl.dataset.styleKey) return { left: 0, right: 0, first: 0 };
    const p = asPlainObj(docStyles.elements[activeEl.dataset.styleKey]);
    return {
      left: Number.isFinite(Number(p.indentLeftCm)) ? Math.max(0, Number(p.indentLeftCm)) : 0,
      right: Number.isFinite(Number(p.indentRightCm)) ? Math.max(0, Number(p.indentRightCm)) : 0,
      first: Number.isFinite(Number(p.firstLineCm)) ? Number(p.firstLineCm) : 0,
    };
  }

  function syncRulerHandles() {
    if (!rulerState) return;
    const ind = activeStyleIndentObj();
    const lp = rulerState.leftPx;
    const pc = rulerState.printableCm;
    rulerState.hFirst.style.left = (lp + (ind.left + ind.first) * PX_PER_CM).toFixed(1) + 'px';
    rulerState.hHang.style.left = (lp + ind.left * PX_PER_CM).toFixed(1) + 'px';
    rulerState.hLeftAll.style.left = (lp + ind.left * PX_PER_CM).toFixed(1) + 'px';
    rulerState.hRight.style.left = (lp + (pc - ind.right) * PX_PER_CM).toFixed(1) + 'px';
  }

  function initRulerAndGuides() {
    // Attach paper margin guides to every sheet
    sheets.forEach(function (sh) {
      if (sh.querySelector('.wce-margin-guide')) return;
      const prevZoom = sh.style.zoom;
      sh.style.zoom = '1';
      const cs = window.getComputedStyle(sh);
      const pTop = cs.paddingTop;
      const pRight = cs.paddingRight;
      const pBottom = cs.paddingBottom;
      const pLeft = cs.paddingLeft;
      sh.style.zoom = prevZoom;

      const guide = document.createElement('div');
      guide.className = 'wce-margin-guide no-print';
      guide.setAttribute('aria-hidden', 'true');
      guide.style.top = pTop;
      guide.style.right = pRight;
      guide.style.bottom = pBottom;
      guide.style.left = pLeft;
      ['wce-crop-tl', 'wce-crop-tr', 'wce-crop-bl', 'wce-crop-br'].forEach(function (cls) {
        const sp = document.createElement('span');
        sp.className = cls;
        guide.appendChild(sp);
      });
      sh.appendChild(guide);
    });

    if (!rulerSticky || sheets.length === 0) return;
    rulerSticky.replaceChildren();
    const sh0 = sheets[0];
    const prevZoom = sh0.style.zoom;
    sh0.style.zoom = '1';
    const cs = window.getComputedStyle(sh0);
    const totalPx = sheetWidths[0] || sh0.offsetWidth || 794;
    const leftPx = parseFloat(cs.paddingLeft) || 68;
    const rightPx = parseFloat(cs.paddingRight) || 57;
    sh0.style.zoom = prevZoom;
    const printableCm = Math.max(4, (totalPx - leftPx - rightPx) / PX_PER_CM);

    const bar = document.createElement('div');
    bar.className = 'wce-ruler-bar';
    bar.style.width = totalPx.toFixed(1) + 'px';

    const mLeft = document.createElement('div');
    mLeft.className = 'wce-ruler-margin is-left';
    mLeft.style.width = leftPx.toFixed(1) + 'px';
    const mRight = document.createElement('div');
    mRight.className = 'wce-ruler-margin is-right';
    mRight.style.width = rightPx.toFixed(1) + 'px';
    bar.appendChild(mLeft);
    bar.appendChild(mRight);

    const steps = Math.floor(printableCm * 4);
    for (let i = 0; i <= steps; i++) {
      const cm = i / 4;
      const x = leftPx + cm * PX_PER_CM;
      const isMajor = (i % 4 === 0);
      const isHalf = (!isMajor && i % 2 === 0);
      const tick = document.createElement('div');
      tick.className = 'wce-ruler-tick ' + (isMajor ? 'is-major' : (isHalf ? 'is-half' : 'is-quarter'));
      tick.style.left = x.toFixed(1) + 'px';
      bar.appendChild(tick);
      if (isMajor && cm > 0 && cm < printableCm - 0.15) {
        const num = document.createElement('span');
        num.className = 'wce-ruler-num';
        num.style.left = x.toFixed(1) + 'px';
        num.textContent = String(Math.round(cm));
        bar.appendChild(num);
      }
    }

    const mkHandle = function (cls, title, kind) {
      const el = document.createElement('div');
      el.className = 'wce-ruler-handle ' + cls;
      el.title = title;
      el.addEventListener('pointerdown', function (ev) {
        if (!canEdit) return;
        if (!activeEl || !activeEl.dataset.styleKey) {
          toast('Klik teks di kertas terlebih dahulu sebelum menggeser penggaris.', 'info', 'Penggaris');
          return;
        }
        ev.preventDefault();
        ev.stopPropagation();
        ensureWceOverlay();
        el.setPointerCapture(ev.pointerId);
        const startInd = activeStyleIndentObj();
        const owner = activeEl.closest('p, li, div') || activeEl;
        const snap = ev.shiftKey ? 0.05 : 0.1;
        const quant = function (v) { return Math.round(v / snap) * snap; };
        let pending = { left: startInd.left, right: startInd.right, first: startInd.first };

        const onMove = function (mv) {
          const rect = bar.getBoundingClientRect();
          const scale = rect.width / Math.max(1, bar.offsetWidth || rect.width);
          const cmPos = ((mv.clientX - rect.left) / Math.max(0.2, scale) - leftPx) / PX_PER_CM;
          let guideCm = cmPos;
          let readout = '';

          if (kind === 'firstLine') {
            const absFirst = Math.max(0, Math.min(printableCm - startInd.right - 1.5, quant(cmPos)));
            pending = { left: startInd.left, right: startInd.right, first: Math.round((absFirst - startInd.left) * 100) / 100 };
            guideCm = absFirst;
            readout = 'Baris 1: ' + absFirst.toFixed(2) + ' cm';
          } else if (kind === 'hanging') {
            const absPinned = startInd.left + startInd.first;
            const nl = Math.max(0, Math.min(printableCm - startInd.right - 1.5, quant(cmPos)));
            pending = { left: Math.round(nl * 100) / 100, right: startInd.right, first: Math.round((absPinned - nl) * 100) / 100 };
            guideCm = nl;
            readout = 'Indent Kiri: ' + nl.toFixed(2) + ' cm';
          } else if (kind === 'leftAll') {
            const nl = Math.max(0, Math.min(printableCm - startInd.right - 1.5, quant(cmPos)));
            pending = { left: Math.round(nl * 100) / 100, right: startInd.right, first: startInd.first };
            guideCm = nl;
            readout = 'Kiri: ' + nl.toFixed(2) + ' cm';
          } else if (kind === 'rightIndent') {
            const absR = Math.max(startInd.left + 2, Math.min(printableCm, quant(cmPos)));
            const nr = Math.max(0, Math.round((printableCm - absR) * 100) / 100);
            pending = { left: startInd.left, right: nr, first: startInd.first };
            guideCm = absR;
            readout = 'Kanan: ' + nr.toFixed(2) + ' cm';
          }

          owner.style.paddingLeft = pending.left > 0 ? pending.left + 'cm' : '';
          owner.style.paddingRight = pending.right > 0 ? pending.right + 'cm' : '';
          owner.style.textIndent = Math.abs(pending.first) > 0.001 ? pending.first + 'cm' : '';

          rulerState.hFirst.style.left = (leftPx + (pending.left + pending.first) * PX_PER_CM).toFixed(1) + 'px';
          rulerState.hHang.style.left = (leftPx + pending.left * PX_PER_CM).toFixed(1) + 'px';
          rulerState.hLeftAll.style.left = (leftPx + pending.left * PX_PER_CM).toFixed(1) + 'px';
          rulerState.hRight.style.left = (leftPx + (printableCm - pending.right) * PX_PER_CM).toFixed(1) + 'px';

          const screenX = rect.left + (leftPx + guideCm * PX_PER_CM) * scale;
          wceGuideLine.style.display = 'block';
          wceGuideLine.style.left = screenX.toFixed(1) + 'px';
          wceTooltip.style.display = 'block';
          wceTooltip.style.left = (screenX + 8) + 'px';
          wceTooltip.style.top = (rect.bottom + 6) + 'px';
          wceTooltip.textContent = readout;
        };

        const onUp = function (upEv) {
          el.removeEventListener('pointermove', onMove);
          el.removeEventListener('pointerup', onUp);
          el.removeEventListener('pointercancel', onUp);
          try { el.releasePointerCapture(upEv.pointerId); } catch (e) {}
          if (wceGuideLine) wceGuideLine.style.display = 'none';
          if (wceTooltip) wceTooltip.style.display = 'none';

          mutateStyle(function (st) {
            if (pending.left > 0.001) st.indentLeftCm = pending.left; else delete st.indentLeftCm;
            if (pending.right > 0.001) st.indentRightCm = pending.right; else delete st.indentRightCm;
            if (Math.abs(pending.first) > 0.001) st.firstLineCm = pending.first; else delete st.firstLineCm;
          }, 'element');
        };

        el.addEventListener('pointermove', onMove);
        el.addEventListener('pointerup', onUp);
        el.addEventListener('pointercancel', onUp);
      });
      return el;
    };

    const hFirst = mkHandle('is-first-line', 'Indent Baris Pertama (seret)', 'firstLine');
    const hHang = mkHandle('is-hanging', 'Indent Gantung (seret)', 'hanging');
    const hLeftAll = mkHandle('is-left-all', 'Indent Kiri (seret)', 'leftAll');
    const hRight = mkHandle('is-right', 'Indent Kanan (seret)', 'rightIndent');
    bar.appendChild(hFirst);
    bar.appendChild(hHang);
    bar.appendChild(hLeftAll);
    bar.appendChild(hRight);

    rulerState = { bar: bar, hFirst: hFirst, hHang: hHang, hLeftAll: hLeftAll, hRight: hRight, leftPx: leftPx, printableCm: printableCm };
    rulerSticky.appendChild(bar);
    syncRulerHandles();
  }

  function bindWceToggle(btn, cls, storageKey) {
    if (!btn) return;
    let enabled = true;
    try { if (localStorage.getItem(storageKey) === '0') enabled = false; } catch (e) {}
    const apply = function () {
      app.classList.toggle(cls, enabled);
      btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
      btn.classList.toggle('border-orange-300', enabled);
      btn.classList.toggle('bg-orange-50', enabled);
      btn.classList.toggle('text-orange-800', enabled);
      btn.classList.toggle('border-slate-300', !enabled);
      btn.classList.toggle('bg-white', !enabled);
      btn.classList.toggle('text-slate-600', !enabled);
    };
    apply();
    btn.addEventListener('click', function () {
      enabled = !enabled;
      try { localStorage.setItem(storageKey, enabled ? '1' : '0'); } catch (e) {}
      apply();
    });
  }
  bindWceToggle(btnToggleRuler, 'show-ruler', RULER_KEY);
  bindWceToggle(btnToggleGuides, 'show-margin-guides', GUIDES_KEY);

  function fitZoom() {
    if (!desk || sheets.length === 0) return;
    const avail = Math.max(240, desk.clientWidth - 48);
    let minRatio = 1;
    sheets.forEach(function (sh, i) {
      const ratio = Math.min(1, avail / (sheetWidths[i] || 794));
      sh.style.zoom = String(ratio);
      if (i === 0) minRatio = ratio;
    });
    if (rulerState && rulerState.bar) {
      rulerState.bar.style.transform = minRatio < 0.995 ? 'scale(' + minRatio.toFixed(3) + ')' : 'none';
    }
    if (zoomPctEl) {
      zoomPctEl.textContent = String(Math.max(10, Math.round(minRatio * 100))) + '%';
    }
  }

  // ---- Toolbar Bindings ----
  function bumpFontSize(delta) {
    const scope = getEffectiveScope();
    const cur = getCurrentFontSizePt(scope);
    const nextPt = Math.max(MIN_PT, Math.min(MAX_PT, Math.round((cur + delta) * 2) / 2));
    mutateStyle(function (st) { st.fontSizePt = nextPt; }, scope);
  }

  function toggleBold() {
    if (getEffectiveScope() !== 'element' || !activeEl) return;
    const cs = window.getComputedStyle(activeEl);
    const p = asPlainObj(docStyles.elements[activeEl.dataset.styleKey]);
    const curBold = Object.prototype.hasOwnProperty.call(p, 'bold')
      ? Boolean(p.bold)
      : (parseInt(cs.fontWeight, 10) >= 600);
    mutateStyle(function (st) { st.bold = !curBold; delete st.fontWeight; }, 'element');
  }

  function toggleItalic() {
    if (getEffectiveScope() !== 'element' || !activeEl) return;
    const cs = window.getComputedStyle(activeEl);
    const p = asPlainObj(docStyles.elements[activeEl.dataset.styleKey]);
    const curItalic = Object.prototype.hasOwnProperty.call(p, 'italic')
      ? Boolean(p.italic)
      : (cs.fontStyle === 'italic');
    mutateStyle(function (st) { st.italic = !curItalic; delete st.fontStyle; }, 'element');
  }

  function toggleUnderline() {
    if (getEffectiveScope() !== 'element' || !activeEl) return;
    const cs = window.getComputedStyle(activeEl);
    const p = asPlainObj(docStyles.elements[activeEl.dataset.styleKey]);
    const deco = cs.textDecorationLine || cs.textDecoration || '';
    const curU = Object.prototype.hasOwnProperty.call(p, 'underline')
      ? Boolean(p.underline)
      : String(deco).includes('underline');
    mutateStyle(function (st) { st.underline = !curU; delete st.textDecoration; }, 'element');
  }

  function setFmtBarCollapsed(collapsed) {
    if (!floatingBar || !expandBtn) return;
    floatingBar.classList.toggle('hidden', collapsed);
    floatingBar.classList.toggle('flex', !collapsed);
    expandBtn.classList.toggle('hidden', !collapsed);
    expandBtn.classList.toggle('inline-flex', collapsed);
    try { sessionStorage.setItem(COLLAPSE_KEY, collapsed ? '1' : '0'); } catch (err) {}
  }

  if (floatingBar) {
    $$('button', floatingBar).forEach(function (btn) {
      btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
    });
  }

  if (btnSave) btnSave.addEventListener('click', function () { saveDraft(false); });
  if (btnReset) btnReset.addEventListener('click', resetDraft);
  if (btnPrint) {
    btnPrint.addEventListener('click', function () {
      flushPendingText();
      window.print();
    });
  }
  if (btnPdf) {
    btnPdf.addEventListener('click', function () {
      flushPendingText();
      if (typeof window.downloadOfficialPdf === 'function') {
        window.downloadOfficialPdf(BOOT.filename || null, btnPdf);
      } else {
        window.print();
      }
    });
  }
  if (btnDocx) {
    btnDocx.addEventListener('click', async function (ev) {
      if (!canEdit || !hasUnsaved()) return;
      ev.preventDefault();
      const ok = await saveDraft(true);
      if (ok) {
        window.location.href = btnDocx.href;
      }
    });
  }

  if (btnUndo) btnUndo.addEventListener('click', doUndo);
  if (btnRedo) btnRedo.addEventListener('click', doRedo);
  if (btnScope) {
    btnScope.addEventListener('click', function () {
      formatScope = formatScope === 'element' ? 'global' : 'element';
      syncToolbarUi();
    });
  }
  if (fontSelect) {
    fontSelect.addEventListener('change', function () {
      const v = fontSelect.value;
      if (!FONT_STACKS[v]) return;
      mutateStyle(function (st) { st.fontFamily = v; });
    });
  }
  if (btnDec) btnDec.addEventListener('click', function () { bumpFontSize(-0.5); });
  if (btnInc) btnInc.addEventListener('click', function () { bumpFontSize(0.5); });
  if (btnBold) btnBold.addEventListener('click', toggleBold);
  if (btnItalic) btnItalic.addEventListener('click', toggleItalic);
  if (btnUnderline) btnUnderline.addEventListener('click', toggleUnderline);
  alignButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (getEffectiveScope() !== 'element' || !activeEl) return;
      const al = btn.dataset.align || 'left';
      mutateStyle(function (st) { st.align = al; delete st.textAlign; }, 'element');
    });
  });
  if (lineHeightSelect) {
    lineHeightSelect.addEventListener('change', function () {
      const num = parseFloat(lineHeightSelect.value);
      if (!Number.isFinite(num)) return;
      mutateStyle(function (st) { st.lineHeight = Math.round(num * 100) / 100; });
    });
  }
  if (btnResetFmt) {
    btnResetFmt.addEventListener('click', function () {
      mutateStyle(function (st) {
        Object.keys(st).forEach(function (k) { delete st[k]; });
      });
    });
  }
  if (minimizeBtn) minimizeBtn.addEventListener('click', function () { setFmtBarCollapsed(true); });
  if (expandBtn) expandBtn.addEventListener('click', function () { setFmtBarCollapsed(false); });

  try {
    if (sessionStorage.getItem(COLLAPSE_KEY) === '1') {
      setFmtBarCollapsed(true);
    }
  } catch (err) {}

  document.addEventListener('keydown', function (ev) {
    const mod = ev.ctrlKey || ev.metaKey;
    if (!mod) return;
    const k = String(ev.key || '').toLowerCase();

    if (k === 's') {
      if (canEdit && btnSave && !btnSave.disabled) {
        ev.preventDefault();
        saveDraft(false);
      }
      return;
    }

    const target = ev.target;
    if (!(target instanceof Element) || !app.contains(target)) return;
    const tag = target.tagName;
    const isEditable = target.isContentEditable && target.hasAttribute('data-field-key');
    if (!isEditable && (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT')) return;

    if (k === 'z' && !ev.shiftKey) {
      ev.preventDefault();
      doUndo();
    } else if ((k === 'z' && ev.shiftKey) || k === 'y') {
      ev.preventDefault();
      doRedo();
    } else if (isEditable && k === 'b') {
      ev.preventDefault();
      setActiveEditable(target);
      toggleBold();
    } else if (isEditable && k === 'i') {
      ev.preventDefault();
      setActiveEditable(target);
      toggleItalic();
    } else if (isEditable && k === 'u') {
      ev.preventDefault();
      setActiveEditable(target);
      toggleUnderline();
    }
  });

  // ---- Sibling document navigation guard (unsaved changes) ----
  async function navigateWithGuard(targetUrl) {
    if (!targetUrl) return true;
    if (!hasUnsaved()) {
      window.location.href = targetUrl;
      return true;
    }
    const ok = await confirmModal({
      title: 'Perubahan Belum Disimpan',
      text: 'Ada suntingan yang belum disimpan pada dokumen ini. Tetap pindah dokumen dan abaikan perubahan?',
      confirmText: 'Ya, Pindah',
      cancelText: 'Tetap di Sini',
      isDanger: true,
    });
    if (!ok) return false;
    textDirty = false;
    stylesDirty = false;
    window.location.href = targetUrl;
    return true;
  }

  $$('[data-doc-nav-link]', app).forEach(function (link) {
    link.addEventListener('click', function (ev) {
      if (!hasUnsaved()) return;
      ev.preventDefault();
      navigateWithGuard(link.getAttribute('href') || '');
    });
  });

  const navSelect = $('#docNavSelect', app);
  if (navSelect) {
    let lastNavVal = navSelect.value;
    navSelect.addEventListener('change', async function () {
      const nextUrl = navSelect.value;
      if (!nextUrl || nextUrl === lastNavVal) return;
      const moved = await navigateWithGuard(nextUrl);
      if (moved) {
        lastNavVal = nextUrl;
      } else {
        navSelect.value = lastNavVal;
      }
    });
  }

  window.addEventListener('beforeunload', function (ev) {
    if (hasUnsaved()) {
      ev.preventDefault();
      ev.returnValue = '';
    }
  });

  // Init editable fields, saved styles, toolbar state, and zoom
  $$('[data-field-key]', app).forEach(function (el) {
    armEditable(el);
    syncFieldEditedClass(el);
  });
  applyAllSavedStyles();
  syncStatusBadges();
  syncToolbarUi();
  updateHistoryButtons();
  measureSheets();
  initRulerAndGuides();
  fitZoom();
  window.addEventListener('resize', fitZoom);
})();
