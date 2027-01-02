/**
 * E-SAR (sarsip) — Multi-Sheet A4 PDF Exporter
 * Adapted from QR-SAR's pdf_document_exporter.js:
 * - Normalizes zoom to 1 during canvas capture (restores afterward)
 * - Safe pixel-row scanning to avoid slicing text lines across page breaks
 * - Protects signature blocks (.signature-block, .doc-no-break) from mid-block cuts
 * - Multi-sheet A4 support where each sheet honors data-pdf-orientation (portrait/landscape)
 * - Safari iOS 16MP canvas cap & crisp <canvas> QR -> <img> cloning
 * - Zero markup string injection, zero native alert/confirm/prompt
 */
(function (global) {
  'use strict';

  const MAX_CANVAS_PIXELS = 16000000;

  function sanitizeFilename(raw) {
    return String(raw || 'DOKUMEN_ESAR')
      .replace(/[^a-zA-Z0-9_\-.]+/g, '_')
      .replace(/_+/g, '_')
      .replace(/^_|_$/g, '');
  }

  function setPdfStatus(message) {
    const el = document.querySelector('[data-pdf-status]');
    if (el) {
      el.textContent = message;
    }
  }

  function notify(message, type, title) {
    if (typeof global.showToast === 'function') {
      global.showToast(message, type || 'info', title || '');
      return;
    }
    if (typeof global.Swal !== 'undefined' && typeof global.Swal.fire === 'function') {
      global.Swal.fire({
        icon: type || 'info',
        title: title || 'Informasi PDF',
        text: message,
        confirmButtonText: 'Tutup',
      });
    }
  }

  function buildSpinnerNode(label) {
    const wrap = document.createElement('span');
    wrap.className = 'inline-flex items-center gap-1.5';

    const svgNs = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNs, 'svg');
    svg.setAttribute('class', 'h-4 w-4 animate-spin shrink-0');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('viewBox', '0 0 24 24');

    const circle = document.createElementNS(svgNs, 'circle');
    circle.setAttribute('class', 'opacity-25');
    circle.setAttribute('cx', '12');
    circle.setAttribute('cy', '12');
    circle.setAttribute('r', '10');
    circle.setAttribute('stroke', 'currentColor');
    circle.setAttribute('stroke-width', '4');

    const path = document.createElementNS(svgNs, 'path');
    path.setAttribute('class', 'opacity-75');
    path.setAttribute('fill', 'currentColor');
    path.setAttribute('d', 'M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z');

    svg.appendChild(circle);
    svg.appendChild(path);

    const text = document.createElement('span');
    text.textContent = label;

    wrap.appendChild(svg);
    wrap.appendChild(text);
    return wrap;
  }

  /**
   * Scan pixel rows near the target bottom cut to find a clean white gap between text lines.
   */
  function findSafePageCutY(mainCtx, canvasWidth, targetCutY, minCutY) {
    const scanRange = Math.min(96, Math.max(0, targetCutY - minCutY));
    if (scanRange <= 4) {
      return targetCutY;
    }

    const startY = targetCutY - scanRange;
    let imgData;
    try {
      imgData = mainCtx.getImageData(0, startY, canvasWidth, scanRange + 1);
    } catch (e) {
      return targetCutY;
    }

    const data = imgData.data;
    const marginX = Math.min(24, Math.floor(canvasWidth * 0.03));
    let bestDy = scanRange;
    let minDark = Infinity;

    for (let dy = scanRange; dy >= 0; dy--) {
      let darkCount = 0;
      const rowOffset = dy * canvasWidth * 4;
      for (let x = marginX; x < canvasWidth - marginX; x++) {
        const idx = rowOffset + (x * 4);
        if (data[idx] < 225 || data[idx + 1] < 225 || data[idx + 2] < 225) {
          darkCount++;
        }
      }

      if (darkCount === 0) {
        bestDy = dy;
        break;
      }
      if (darkCount < minDark) {
        minDark = darkCount;
        bestDy = dy;
      }
    }

    return startY + bestDy;
  }

  function patchHtml2PdfWorker() {
    if (typeof global.html2pdf === 'undefined' || !global.html2pdf.Worker || global.html2pdf.Worker.prototype.__esarPatched) {
      return;
    }

    const origToPdf = global.html2pdf.Worker.prototype.toPdf;
    global.html2pdf.Worker.prototype.__esarPatched = true;

    global.html2pdf.Worker.prototype.toPdf = function () {
      return this.thenList([
        function () {
          return this.prop.canvas || this.toCanvas();
        },
        function () {
          const realCanvas = this.prop.canvas;
          const prevEnableLinks = this.opt.enableLinks;
          this.prop.canvas = {
            width: (realCanvas && realCanvas.width) ? realCanvas.width : 100,
            height: 0,
          };
          this.opt.enableLinks = false;

          return origToPdf.call(this).then(function () {
            this.prop.canvas = realCanvas;
            this.opt.enableLinks = prevEnableLinks;
          }.bind(this));
        },
      ]).then(function () {
        const canvas = this.prop.canvas;
        const opt = this.opt;
        const pdf = this.prop.pdf;
        if (!canvas || !pdf) return;

        const totalHeightPx = canvas.height;
        const canvasWidth = canvas.width;
        if (totalHeightPx <= 0 || canvasWidth <= 0) return;

        const landscape = Boolean(opt.jsPDF && opt.jsPDF.orientation === 'landscape');
        const appendFirst = Boolean(global.__esarPdfAppend);
        global.__esarPdfAppend = false;

        const pdfFmt = (opt.jsPDF && opt.jsPDF.format) ? opt.jsPDF.format : 'a4';
        let pageWidthMm = landscape ? 297 : 210;
        let pageHeightMm = landscape ? 210 : 297;
        if (Array.isArray(pdfFmt) && pdfFmt.length === 2) {
          pageWidthMm = Number(pdfFmt[0]) || pageWidthMm;
          pageHeightMm = Number(pdfFmt[1]) || pageHeightMm;
        }
        const topMarginMm = (opt.margin && opt.margin[0] != null) ? opt.margin[0] : 15;
        const leftMarginMm = (opt.margin && opt.margin[1] != null) ? opt.margin[1] : 14;
        const bottomMarginMm = (opt.margin && opt.margin[2] != null) ? opt.margin[2] : 15;
        const rightMarginMm = (opt.margin && opt.margin[3] != null) ? opt.margin[3] : 12;

        const innerWidthMm = pageWidthMm - leftMarginMm - rightMarginMm;
        const innerHeightMm = pageHeightMm - topMarginMm - bottomMarginMm;
        const maxSlicePx = Math.floor(canvasWidth * (innerHeightMm / innerWidthMm));
        const exactPage = Boolean(global.__esarPdfExactPage);
        global.__esarPdfExactPage = false;

        // Pre-paginated Canvas sheets fit 1:1 on a single PDF page without spilling a rounding sliver onto a blank page.
        if (exactPage && totalHeightPx <= maxSlicePx + 28) {
          const fitScale = totalHeightPx > maxSlicePx ? (maxSlicePx / totalHeightPx) : 1;
          const renderW = innerWidthMm * fitScale;
          const renderH = ((totalHeightPx * innerWidthMm) / canvasWidth) * fitScale;
          const offsetX = leftMarginMm + Math.max(0, (innerWidthMm - renderW) / 2);
          if (appendFirst) {
            pdf.addPage(pdfFmt, landscape ? 'landscape' : 'portrait');
          }
          const imgData = canvas.toDataURL('image/' + opt.image.type, opt.image.quality);
          pdf.addImage(imgData, opt.image.type, offsetX, topMarginMm, renderW, renderH);
          return;
        }

        const mainCtx = canvas.getContext('2d');
        const sliceCanvas = document.createElement('canvas');
        sliceCanvas.width = canvasWidth;
        const sliceCtx = sliceCanvas.getContext('2d');

        const forbiddenZonesPx = (global.__esarPdfForbiddenZones || []).map(function (z) {
          return {
            top: Math.floor(z.topRatio * totalHeightPx),
            bottom: Math.ceil(z.bottomRatio * totalHeightPx),
          };
        });

        let currentY = 0;
        let pageIndex = 0;
        const tailPx = Math.ceil(canvasWidth * 18 / innerWidthMm) + 6;

        while (currentY < totalHeightPx) {
          const remainingH = totalHeightPx - currentY;
          if (pageIndex > 0 && remainingH <= tailPx) {
            break;
          }

          let actualSliceH;
          if (remainingH <= maxSlicePx + 4) {
            actualSliceH = remainingH;
          } else {
            const targetCutY = currentY + maxSlicePx;
            let insideForbidden = null;

            for (let f = 0; f < forbiddenZonesPx.length; f++) {
              const zone = forbiddenZonesPx[f];
              if (targetCutY > zone.top && targetCutY <= zone.bottom) {
                insideForbidden = zone;
                break;
              }
            }

            if (insideForbidden) {
              if (insideForbidden.top - currentY >= 90) {
                actualSliceH = insideForbidden.top - currentY;
              } else {
                actualSliceH = Math.min(remainingH, insideForbidden.bottom - currentY);
              }
            } else {
              const minCutY = currentY + Math.floor(maxSlicePx * 0.72);
              let safeCutY = mainCtx
                ? findSafePageCutY(mainCtx, canvasWidth, targetCutY, minCutY)
                : targetCutY;

              for (let f2 = 0; f2 < forbiddenZonesPx.length; f2++) {
                const z2 = forbiddenZonesPx[f2];
                if (safeCutY > z2.top && safeCutY <= z2.bottom) {
                  safeCutY = z2.top;
                  break;
                }
              }
              actualSliceH = Math.max(100, safeCutY - currentY);
            }
          }

          const renderHeightMm = (actualSliceH * innerWidthMm) / canvasWidth;
          sliceCanvas.height = actualSliceH;
          sliceCtx.fillStyle = '#ffffff';
          sliceCtx.fillRect(0, 0, canvasWidth, actualSliceH);
          sliceCtx.drawImage(
            canvas,
            0,
            currentY,
            canvasWidth,
            actualSliceH,
            0,
            0,
            canvasWidth,
            actualSliceH
          );

          if (pageIndex > 0 || appendFirst) {
            pdf.addPage(pdfFmt, landscape ? 'landscape' : 'portrait');
          }

          const imgData = sliceCanvas.toDataURL('image/' + opt.image.type, opt.image.quality);
          pdf.addImage(
            imgData,
            opt.image.type,
            leftMarginMm,
            topMarginMm,
            innerWidthMm,
            renderHeightMm
          );

          currentY += actualSliceH;
          pageIndex++;
        }
      });
    };
  }

  function stampHeaderFooter(pdf, runningHeader, showFooter) {
    const totalPages = pdf.internal.getNumberOfPages();
    if (!runningHeader && (!showFooter || totalPages <= 1)) {
      return;
    }

    pdf.setFontSize(8);
    pdf.setTextColor(100, 116, 139);
    pdf.setDrawColor(203, 213, 225);
    pdf.setLineWidth(0.2);

    for (let p = 1; p <= totalPages; p++) {
      pdf.setPage(p);
      const w = pdf.internal.pageSize.getWidth();
      const h = pdf.internal.pageSize.getHeight();
      if (runningHeader && totalPages > 1) {
        pdf.text(runningHeader, w - 16, 10, { align: 'right' });
        pdf.line(16, 11.5, w - 16, 11.5);
      }
      if (showFooter && totalPages > 1) {
        pdf.text('Halaman ' + p + ' dari ' + totalPages, w / 2, h - 8, { align: 'center' });
      }
    }
  }

  function zonesOf(el) {
    const rect = el.getBoundingClientRect();
    if (!(rect.height > 0)) return [];
    return Array.from(el.querySelectorAll('.signature-block, .doc-no-break')).map(function (sb) {
      const r = sb.getBoundingClientRect();
      return {
        topRatio: Math.max(0, (r.top - rect.top) / rect.height),
        bottomRatio: Math.min(1, (r.bottom - rect.top) / rect.height),
      };
    });
  }

  global.downloadOfficialPdf = function (customFilename, buttonEl) {
    const btn = buttonEl || document.getElementById('btnDocDownloadPdf');
    const matched = Array.from(document.querySelectorAll('.doc-canvas-sheet, .page-sheet'));
    if (matched.length === 0) {
      notify('Lembar dokumen A4 tidak ditemukan.', 'error', 'Gagal Ekspor PDF');
      return Promise.resolve(false);
    }

    const rawName = customFilename
      || (btn && btn.getAttribute('data-pdf-filename'))
      || document.title
      || 'DOKUMEN_ESAR';
    const finalFilename = sanitizeFilename(rawName.replace(/\.pdf$/i, '')) + '.pdf';

    if (typeof global.html2pdf === 'undefined') {
      notify('Pustaka PDF lokal belum dimuat. Membuka dialog cetak browser...', 'info', 'Cetak PDF');
      global.print();
      return Promise.resolve(false);
    }

    patchHtml2PdfWorker();

    const originalNodes = btn ? Array.from(btn.childNodes).map(function (n) { return n.cloneNode(true); }) : [];
    if (btn) {
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.replaceChildren(buildSpinnerNode('Memproses PDF...'));
    }
    setPdfStatus('Memproses berkas PDF A4...');

    const prevScrollX = global.scrollX || global.pageXOffset || 0;
    const prevScrollY = global.scrollY || global.pageYOffset || 0;
    global.scrollTo(0, 0);

    const STYLE_KEYS = [
      'transform', 'transformOrigin', 'boxShadow', 'border', 'borderRadius', 'margin',
      'padding', 'width', 'maxWidth', 'minHeight', 'boxSizing', 'overflow', 'overflowX',
      'zoom', 'breakBefore', 'pageBreakBefore',
    ];

    const restores = matched.map(function (el) {
      const prev = {};
      const isLandscape = el.dataset.pdfOrientation === 'landscape';
      const isF4 = (el.dataset.pdfPaper || '').toLowerCase() === 'f4';
      const pW = isLandscape ? (isF4 ? 330 : 297) : (isF4 ? 215 : 210);
      const mL = parseFloat(el.dataset.pdfMarginLeft || '');
      const mR = parseFloat(el.dataset.pdfMarginRight || '');
      const hasCustomM = Number.isFinite(mL) && Number.isFinite(mR);
      const innerWidthMm = hasCustomM
        ? (Math.max(80, pW - mL - mR) + 'mm')
        : (isLandscape ? '273mm' : '182mm');
      const hasCatch = el.dataset.hasCatchword === '1';
      const mTopNum = parseFloat(el.dataset.pdfMarginTop || '') || 12;
      const mBotNum = parseFloat(el.dataset.pdfMarginBottom || '') || 12;
      const pH = isLandscape ? (isF4 ? 215 : 210) : (isF4 ? 330 : 297);
      const innerHeightMm = Math.max(100, pH - mTopNum - mBotNum);
      if (hasCustomM) {
        el.dataset.pdfZeroPad = '1';
      }
      STYLE_KEYS.forEach(function (k) { prev[k] = el.style[k]; });
      Object.assign(el.style, {
        width: innerWidthMm,
        maxWidth: innerWidthMm,
        minHeight: hasCatch ? (innerHeightMm + 'mm') : 'auto',
        boxSizing: 'border-box',
        transform: 'none',
        border: 'none',
        borderRadius: '0',
        boxShadow: 'none',
        margin: '0',
        padding: hasCustomM ? '0' : '0 16px 0 4px',
        overflow: 'visible',
        overflowX: 'visible',
        zoom: '1',
        breakBefore: 'auto',
        pageBreakBefore: 'auto',
      });
      if (hasCatch) {
        prev.display = el.style.display;
        prev.flexDirection = el.style.flexDirection;
        el.style.display = 'flex';
        el.style.flexDirection = 'column';
      }
      return function () {
        if (hasCustomM) {
          delete el.dataset.pdfZeroPad;
        }
        STYLE_KEYS.forEach(function (k) { el.style[k] = prev[k]; });
        if (hasCatch) {
          el.style.display = prev.display;
          el.style.flexDirection = prev.flexDirection;
        }
      };
    });

    const runningHeader = matched[0].dataset.pdfHeader || '';
    const showFooter = matched[0].dataset.pdfFooter !== '0';

    const optFor = function (el) {
      const sheetArea = Math.max(1, el.scrollWidth * el.scrollHeight);
      const canvasScale = Math.max(1, Math.min(2, Math.sqrt(MAX_CANVAS_PIXELS / sheetArea)));
      const landscape = el.dataset.pdfOrientation === 'landscape';
      const isF4 = (el.dataset.pdfPaper || '').toLowerCase() === 'f4';
      const baseW = isF4 ? 215 : 210;
      const baseH = isF4 ? 330 : 297;
      const pdfFormat = isF4 ? (landscape ? [baseH, baseW] : [baseW, baseH]) : 'a4';
      const defY = parseFloat(el.dataset.pdfMarginY || '') || 12;
      const defX = landscape ? 12 : 14;
      const mTop = Number.isFinite(parseFloat(el.dataset.pdfMarginTop || '')) ? parseFloat(el.dataset.pdfMarginTop) : defY;
      const mRight = Number.isFinite(parseFloat(el.dataset.pdfMarginRight || '')) ? parseFloat(el.dataset.pdfMarginRight) : defX;
      const mBottom = Number.isFinite(parseFloat(el.dataset.pdfMarginBottom || '')) ? parseFloat(el.dataset.pdfMarginBottom) : defY;
      const mLeft = Number.isFinite(parseFloat(el.dataset.pdfMarginLeft || '')) ? parseFloat(el.dataset.pdfMarginLeft) : defX;

      return {
        margin: [mTop, mLeft, mBottom, mRight],
        filename: finalFilename,
        image: { type: 'jpeg', quality: 0.95 },
        html2canvas: {
          scale: canvasScale,
          useCORS: true,
          letterRendering: false,
          scrollX: 0,
          scrollY: 0,
          backgroundColor: '#ffffff',
          logging: false,
          onclone: function (clonedDoc) {
            try {
              const styleTag = clonedDoc.createElement('style');
              styleTag.textContent = [
                'html, body { background: #ffffff !important; color: #000000 !important; margin: 0 !important; padding: 0 !important; font-variant-numeric: normal !important; }',
                '.no-print, .no-print *, .tce-locked-badge, .tce-kop-badge-wrap, .wtm-resize-badge, .tce-block-bar, .tce-tbl-toolbar, .tce-tbl-dock, .tce-ctx-menu, .tce-find-bar, .tce-pop-menu, .tce-col-resizer, .tce-page-limit-line, .tce-inline-ctrl, .tce-margin-guide, .tce-ruler-sticky { display: none !important; }',
                '.doc-canvas-edited { background: transparent !important; }',
                '[data-field-key], [contenteditable] { outline: none !important; background: transparent !important; box-shadow: none !important; font-variant-numeric: normal !important; }',
                '.doc-canvas-sheet, .page-sheet { width: 100% !important; max-width: 100% !important; padding: 0 16px 0 4px !important; box-sizing: border-box !important; zoom: 1 !important; transform: none !important; box-shadow: none !important; border: none !important; margin: 0 !important; overflow: visible !important; }',
                '.doc-canvas-sheet[data-pdf-zero-pad="1"], .page-sheet[data-pdf-zero-pad="1"] { padding: 0 !important; }',
                '.doc-canvas-sheet:not([data-has-catchword="1"]), .page-sheet:not([data-has-catchword="1"]) { min-height: auto !important; }',
                '.tce-sheet[data-has-catchword="1"], .doc-canvas-sheet[data-has-catchword="1"] { display: flex !important; flex-direction: column !important; }',
                '.tce-sheet-catchword { margin-top: auto !important; text-align: right !important; }',
                '.signature-block, .doc-no-break { page-break-inside: avoid !important; break-inside: avoid !important; }',
              ].join('\n');
              clonedDoc.head.appendChild(styleTag);
            } catch (styleErr) {
              // ignore clone style errors
            }

            const cSheets = clonedDoc.querySelectorAll('.doc-canvas-sheet, .page-sheet');
            const cSheet = cSheets[cSheets.length - 1];
            if (cSheet) {
              try {
                global.__esarPdfForbiddenZones = zonesOf(cSheet);
              } catch (zErr) {}

              Array.from(cSheet.querySelectorAll('svg')).forEach(function (svg) {
                const r = svg.getBoundingClientRect();
                if (r.width > 0 && r.height > 0) {
                  svg.setAttribute('width', String(Math.round(r.width)));
                  svg.setAttribute('height', String(Math.round(r.height)));
                }
              });

              const origCanvases = el.querySelectorAll('canvas');
              const clonedCanvases = cSheet.querySelectorAll('canvas');
              origCanvases.forEach(function (origCv, i) {
                const targetCv = clonedCanvases[i];
                if (targetCv && origCv.width > 0 && origCv.height > 0) {
                  try {
                    const img = clonedDoc.createElement('img');
                    img.src = origCv.toDataURL('image/png');
                    img.style.width = origCv.style.width || (String(origCv.width) + 'px');
                    img.style.height = origCv.style.height || (String(origCv.height) + 'px');
                    img.className = origCv.className;
                    img.setAttribute('alt', 'QR Code');
                    if (targetCv.parentNode) {
                      targetCv.parentNode.replaceChild(img, targetCv);
                    }
                  } catch (cvErr) {}
                }
              });
            }
          },
        },
        jsPDF: {
          unit: 'mm',
          format: pdfFormat,
          orientation: landscape ? 'landscape' : 'portrait',
          compress: true,
        },
        pagebreak: {
          mode: ['css', 'legacy'],
          avoid: ['.doc-no-break', '.signature-block', 'tr'],
        },
      };
    };

    const restoreState = function () {
      restores.forEach(function (fn) { fn(); });
      global.__esarPdfAppend = false;
      global.scrollTo(prevScrollX, prevScrollY);
      if (btn) {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        btn.replaceChildren.apply(btn, originalNodes);
      }
      setPdfStatus('');
    };

    global.__esarPdfAppend = false;
    global.__esarPdfExactPage = matched[0].dataset.pdfExactPage === '1';
    global.__esarPdfForbiddenZones = zonesOf(matched[0]);
    let worker = global.html2pdf().set(optFor(matched[0])).from(matched[0]).toPdf();

    matched.slice(1).forEach(function (el) {
      worker = worker.then(function () {
        this.prop.canvas = null;
        this.prop.container = null;
        global.__esarPdfAppend = true;
        global.__esarPdfExactPage = el.dataset.pdfExactPage === '1';
        global.__esarPdfForbiddenZones = zonesOf(el);
      }).set(optFor(el)).from(el).toPdf();
    });

    worker = worker.get('pdf').then(function (pdf) {
      stampHeaderFooter(pdf, runningHeader, showFooter);
    });

    return worker
      .save()
      .then(function () {
        restoreState();
        notify('Berkas PDF berhasil diunduh.', 'success', 'PDF Siap');
        return true;
      })
      .catch(function (err) {
        restoreState();
        notify('Gagal membuat PDF otomatis: ' + (err && err.message ? err.message : err), 'error', 'Gagal Ekspor PDF');
        return false;
      });
  };

  document.addEventListener('DOMContentLoaded', patchHtml2PdfWorker);
})(window);
