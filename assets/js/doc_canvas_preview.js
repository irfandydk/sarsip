/**
 * E-SAR (sarsip) — Read-only Word-Canvas Preview & Auto-PDF Download Driver
 * Uses safe DOM methods only (no markup injection or native browser dialogs).
 */
(function () {
  'use strict';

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

  let boot = {
    filename: 'DOKUMEN_ESAR',
    autodownload: '',
    styles: { global: {}, elements: {} },
  };
  try {
    const bootEl = document.getElementById('docCanvasPreviewBoot');
    if (bootEl && bootEl.textContent) {
      boot = Object.assign(boot, JSON.parse(bootEl.textContent));
    }
  } catch (err) {
    // Keep default boot
  }

  const wrap = document.getElementById('doc-canvas-doc-wrap');
  const desk = document.getElementById('docCanvasPreviewDesk');

  function applyGlobalStyles() {
    if (!wrap || !boot.styles || !boot.styles.global) return;
    const g = boot.styles.global;
    if (g.fontFamily && FONT_STACKS[g.fontFamily]) {
      wrap.style.setProperty('--doc-font-family', FONT_STACKS[g.fontFamily]);
    }
    const size = g.fontSizePt !== undefined ? g.fontSizePt : g.fontSize;
    if (size !== undefined && size !== null && size !== '') {
      wrap.style.setProperty('--doc-font-size', String(size) + 'pt');
    }
    if (g.lineHeight !== undefined && g.lineHeight !== null && g.lineHeight !== '') {
      wrap.style.setProperty('--doc-line-height', String(g.lineHeight));
    }
  }

  function applyElementStyles() {
    const els = (boot.styles && boot.styles.elements && typeof boot.styles.elements === 'object')
      ? boot.styles.elements
      : {};
    Object.keys(els).forEach(function (styleKey) {
      const p = els[styleKey];
      if (!p || typeof p !== 'object') return;
      const esc = window.CSS && CSS.escape ? CSS.escape(styleKey) : styleKey.replace(/"/g, '\\"');
      const el = document.querySelector('[data-style-key="' + esc + '"]');
      if (!el) return;

      if (p.fontFamily && FONT_STACKS[p.fontFamily]) {
        el.style.setProperty('--el-ff', FONT_STACKS[p.fontFamily]);
        el.dataset.sFf = '1';
      }
      const size = p.fontSizePt !== undefined ? p.fontSizePt : p.fontSize;
      if (size !== undefined && size !== null && size !== '') {
        el.style.setProperty('--el-fs', String(size) + 'pt');
        el.dataset.sFs = '1';
      }
      if (p.lineHeight !== undefined && p.lineHeight !== null && p.lineHeight !== '') {
        el.style.setProperty('--el-lh', String(p.lineHeight));
        el.dataset.sLh = '1';
        const lhBlock = el.closest('p, td, th, li, div');
        if (lhBlock && lhBlock !== el) lhBlock.style.lineHeight = String(p.lineHeight);
      }
      const isBold = Object.prototype.hasOwnProperty.call(p, 'bold')
        ? Boolean(p.bold)
        : (p.fontWeight ? p.fontWeight === 'bold' : null);
      if (isBold !== null) {
        el.style.setProperty('--el-fw', isBold ? '700' : '400');
        el.dataset.sFw = '1';
      }
      const isItalic = Object.prototype.hasOwnProperty.call(p, 'italic')
        ? Boolean(p.italic)
        : (p.fontStyle ? p.fontStyle === 'italic' : null);
      if (isItalic !== null) {
        el.style.setProperty('--el-fst', isItalic ? 'italic' : 'normal');
        el.dataset.sFst = '1';
      }
      const isUnderline = Object.prototype.hasOwnProperty.call(p, 'underline')
        ? Boolean(p.underline)
        : (p.textDecoration ? p.textDecoration === 'underline' : null);
      if (isUnderline !== null) {
        el.style.setProperty('--el-td', isUnderline ? 'underline' : 'none');
        el.dataset.sTd = '1';
      }
      const align = p.align || p.textAlign || '';
      if (align && ['left', 'center', 'right', 'justify'].includes(align)) {
        el.style.setProperty('--el-ta', align);
        el.dataset.sTa = align;
        const taBlock = el.closest('p, td, th, li, div');
        if (taBlock && taBlock !== el) taBlock.style.textAlign = align;
      }
    });
  }

  function fitSheetsToWidth() {
    if (!desk) return;
    const sheets = Array.from(desk.querySelectorAll('.doc-canvas-sheet, .page-sheet'));
    if (sheets.length === 0) return;
    const avail = Math.max(240, desk.clientWidth - 36);
    sheets.forEach(function (sh) {
      sh.style.zoom = '1';
      const naturalW = sh.offsetWidth || 794;
      const ratio = Math.min(1, avail / naturalW);
      sh.style.zoom = String(ratio);
    });
  }

  function waitForAssets() {
    const imgs = Array.from(document.querySelectorAll('img'));
    const imgPromises = imgs.map(function (img) {
      if (img.complete) return Promise.resolve();
      return new Promise(function (resolve) {
        img.addEventListener('load', resolve, { once: true });
        img.addEventListener('error', resolve, { once: true });
        setTimeout(resolve, 2500);
      });
    });
    const fontPromise = (document.fonts && typeof document.fonts.ready === 'object')
      ? document.fonts.ready.catch(function () {})
      : Promise.resolve();
    return Promise.all(imgPromises.concat([fontPromise]));
  }

  function notifyParent(ok, message) {
    if (window.parent && window.parent !== window) {
      try {
        window.parent.postMessage({
          type: 'esar_pdf_done',
          ok: Boolean(ok),
          filename: boot.filename || 'DOKUMEN_ESAR',
          message: String(message || ''),
        }, window.location.origin);
      } catch (err) {
        // Ignore cross-window messaging failure
      }
    }
  }

  applyGlobalStyles();
  applyElementStyles();

  if (boot.autodownload === 'pdf') {
    waitForAssets().then(function () {
      if (typeof window.downloadOfficialPdf !== 'function') {
        notifyParent(false, 'Pustaka ekspor PDF belum siap.');
        return;
      }
      Promise.resolve(window.downloadOfficialPdf(boot.filename || 'DOKUMEN_ESAR', null))
        .then(function (ok) {
          notifyParent(Boolean(ok), ok ? 'Berkas PDF berhasil diunduh.' : 'Gagal membuat berkas PDF.');
        })
        .catch(function (err) {
          notifyParent(false, err && err.message ? err.message : 'Gagal membuat berkas PDF.');
        });
    });
  } else {
    fitSheetsToWidth();
    window.addEventListener('resize', fitSheetsToWidth);
  }
})();
