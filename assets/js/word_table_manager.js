/**
 * E-SAR Word-Like Interactive Table Manager
 * Supports: Insert Table dialog, Add/Delete Rows & Columns, Live Column Resize handles,
 * 2D Cell Selection (drag / Shift+Click), 2D Merge Cells, Split Merged / 1x1 Cells (2 cols or 2 rows),
 * Border Mode, Vertical Alignment, and Header Row toggle.
 * Contracts: Zero innerHTML, zero native alert/confirm/prompt, zero cell color fill.
 */
(function (global) {
  'use strict';

  function h(tag, attrs, children) {
    const node = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        const v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'className') node.className = String(v);
        else if (k === 'style') node.setAttribute('style', String(v));
        else if (k === 'text') node.textContent = String(v);
        else node.setAttribute(k, v === true ? '' : String(v));
      });
    }
    if (children) {
      (Array.isArray(children) ? children : [children]).forEach(function (ch) {
        if (ch) node.appendChild(typeof ch === 'string' ? document.createTextNode(ch) : ch);
      });
    }
    return node;
  }

  function makeEmptyCell() {
    return {
      colspan: 1,
      rowspan: 1,
      valign: 'top',
      paragraphs: [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }],
    };
  }

  function makeSkip(dir, colspan) {
    return {
      merged_skip: true,
      merge_dir: dir === 'h' ? 'h' : 'v',
      colspan: Math.max(1, colspan || 1),
      rowspan: 1,
      paragraphs: [],
    };
  }

  function normalizeWidths(widths, colCount) {
    if (!colCount || colCount < 1) return [];
    const out = [];
    if (Array.isArray(widths) && widths.length === colCount) {
      let sum = 0;
      widths.forEach(function (w) {
        const num = Math.max(2, Number(w) || 10);
        out.push(num);
        sum += num;
      });
      return out.map(function (w) { return Math.round((w / sum) * 10000) / 100; });
    }
    const eq = Math.round((100 / colCount) * 100) / 100;
    for (let i = 0; i < colCount; i++) out.push(eq);
    return out;
  }

  /**
   * Ensure rectangular occupancy grid with exact merge_dir ('h' | 'v').
   */
  function normalizeGrid(block) {
    if (!Array.isArray(block.rows) || block.rows.length === 0) {
      block.rows = [{ is_header: false, cells: [makeEmptyCell(), makeEmptyCell()] }];
    }
    let maxCols = 0;
    block.rows.forEach(function (r) {
      if (!Array.isArray(r.cells)) r.cells = [];
      const hasSkip = r.cells.some(function (c) { return c && c.merged_skip; });
      let sum = 0;
      if (hasSkip) {
        sum = r.cells.length;
      } else {
        r.cells.forEach(function (c) { sum += Math.max(1, parseInt(c.colspan || 1, 10)); });
      }
      if (sum > maxCols) maxCols = sum;
    });
    if (maxCols < 1) maxCols = 1;
    const numRows = block.rows.length;
    const active = {};
    const occ = {};

    for (let ri = 0; ri < numRows; ri++) {
      const row = block.rows[ri];
      const hasFull = row.cells.length === maxCols;
      const entries = [];
      let cPtr = 0;
      if (hasFull) {
        row.cells.forEach(function (c, idx) {
          if (c && !c.merged_skip) entries.push({ col: idx, cell: c });
        });
      } else {
        row.cells.forEach(function (c) {
          if (!c || c.merged_skip) return;
          while (occ[ri + ':' + cPtr]) cPtr++;
          if (cPtr < maxCols) {
            entries.push({ col: cPtr, cell: c });
            cPtr += Math.max(1, parseInt(c.colspan || 1, 10));
          }
        });
      }
      entries.forEach(function (e) {
        const ci = e.col;
        if (ci >= maxCols || occ[ri + ':' + ci]) return;
        const cell = e.cell;
        let cs = Math.max(1, Math.min(maxCols - ci, parseInt(cell.colspan || 1, 10)));
        const rs = Math.max(1, Math.min(numRows - ri, parseInt(cell.rowspan || 1, 10)));
        for (let dc = 1; dc < cs; dc++) {
          if (occ[ri + ':' + (ci + dc)]) { cs = dc; break; }
        }
        cell.colspan = cs;
        cell.rowspan = rs;
        cell.valign = ['top', 'center', 'bottom'].indexOf(cell.valign) !== -1 ? cell.valign : 'top';
        if (!Array.isArray(cell.paragraphs) || cell.paragraphs.length === 0) {
          cell.paragraphs = [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }];
        }
        active[ri + ':' + ci] = cell;
        for (let dc = 1; dc < cs; dc++) occ[ri + ':' + (ci + dc)] = { dir: 'h', colspan: 1 };
        for (let dr = 1; dr < rs; dr++) {
          occ[(ri + dr) + ':' + ci] = { dir: 'v', colspan: cs };
          for (let dc = 1; dc < cs; dc++) occ[(ri + dr) + ':' + (ci + dc)] = { dir: 'h', colspan: 1 };
        }
      });
    }

    const rectRows = [];
    for (let ri = 0; ri < numRows; ri++) {
      const cells = [];
      for (let ci = 0; ci < maxCols; ci++) {
        const key = ri + ':' + ci;
        if (active[key]) cells.push(active[key]);
        else if (occ[key]) cells.push(makeSkip(occ[key].dir, occ[key].colspan));
        else cells.push(makeEmptyCell());
      }
      rectRows.push({ is_header: Boolean(block.rows[ri].is_header), cells: cells });
    }
    block.rows = rectRows;
    block.col_widths_pct = normalizeWidths(block.col_widths_pct, maxCols);
    return maxCols;
  }

  /**
   * Expand selection rectangle (r1,c1)-(r2,c2) until it does not bisect any merged cell.
   */
  function expandSelection(block, sel) {
    let r1 = Math.min(sel.r1, sel.r2);
    let r2 = Math.max(sel.r1, sel.r2);
    let c1 = Math.min(sel.c1, sel.c2);
    let c2 = Math.max(sel.c1, sel.c2);
    let changed = true;
    let guard = 0;
    while (changed && guard++ < 20) {
      changed = false;
      for (let ri = 0; ri < block.rows.length; ri++) {
        const row = block.rows[ri];
        for (let ci = 0; ci < row.cells.length; ci++) {
          const cell = row.cells[ci];
          if (!cell || cell.merged_skip) continue;
          const er = ri + Math.max(1, cell.rowspan || 1) - 1;
          const ec = ci + Math.max(1, cell.colspan || 1) - 1;
          const intersects = !(er < r1 || ri > r2 || ec < c1 || ci > c2);
          if (intersects) {
            if (ri < r1) { r1 = ri; changed = true; }
            if (er > r2) { r2 = er; changed = true; }
            if (ci < c1) { c1 = ci; changed = true; }
            if (ec > c2) { c2 = ec; changed = true; }
          }
        }
      }
    }
    return { r1: r1, c1: c1, r2: r2, c2: c2 };
  }

  const selectionMap = new WeakMap();

  function getSel(block) {
    return selectionMap.get(block) || { r1: 0, c1: 0, r2: 0, c2: 0 };
  }

  function setSel(block, sel) {
    selectionMap.set(block, expandSelection(block, sel));
  }

  function insertRow(block, atIdx) {
    const colCount = normalizeGrid(block);
    const idx = Math.max(0, Math.min(block.rows.length, atIdx));
    const cells = [];
    for (let c = 0; c < colCount; c++) cells.push(makeEmptyCell());
    // Extend any vertically merged cell spanning across idx
    for (let r = 0; r < idx; r++) {
      for (let c = 0; c < colCount; c++) {
        const cell = block.rows[r].cells[c];
        if (!cell || cell.merged_skip) continue;
        const rs = cell.rowspan || 1;
        if (r + rs > idx) {
          cell.rowspan = rs + 1;
          cells[c] = makeSkip('v', cell.colspan || 1);
          for (let dc = 1; dc < (cell.colspan || 1); dc++) {
            cells[c + dc] = makeSkip('h', 1);
          }
        }
      }
    }
    block.rows.splice(idx, 0, { is_header: false, cells: cells });
    normalizeGrid(block);
  }

  function deleteRow(block, rowIdx) {
    if (block.rows.length <= 1) return false;
    const colCount = normalizeGrid(block);
    const row = block.rows[rowIdx];
    if (!row) return false;
    // Promote rowspan anchors starting on rowIdx to rowIdx+1
    for (let c = 0; c < colCount; c++) {
      const cell = row.cells[c];
      if (!cell) continue;
      if (!cell.merged_skip && (cell.rowspan || 1) > 1 && rowIdx + 1 < block.rows.length) {
        const moved = Object.assign({}, cell, { rowspan: (cell.rowspan || 1) - 1 });
        block.rows[rowIdx + 1].cells[c] = moved;
      }
    }
    // Decrement rowspan for cells above spanning through rowIdx
    for (let r = 0; r < rowIdx; r++) {
      for (let c = 0; c < colCount; c++) {
        const cell = block.rows[r].cells[c];
        if (!cell || cell.merged_skip) continue;
        const rs = cell.rowspan || 1;
        if (r + rs > rowIdx) cell.rowspan = Math.max(1, rs - 1);
      }
    }
    block.rows.splice(rowIdx, 1);
    normalizeGrid(block);
    return true;
  }

  function insertCol(block, atIdx) {
    const colCount = normalizeGrid(block);
    const idx = Math.max(0, Math.min(colCount, atIdx));
    const share = Math.max(6, Math.round((100 / (colCount + 1)) * 100) / 100);
    const scale = (100 - share) / 100;
    block.col_widths_pct = block.col_widths_pct.map(function (w) { return Math.round(w * scale * 100) / 100; });
    block.col_widths_pct.splice(idx, 0, share);

    block.rows.forEach(function (row) {
      let extended = false;
      for (let c = 0; c < idx; c++) {
        const cell = row.cells[c];
        if (!cell || cell.merged_skip) continue;
        if (c + (cell.colspan || 1) > idx) {
          cell.colspan = (cell.colspan || 1) + 1;
          row.cells.splice(idx, 0, makeSkip('h', 1));
          extended = true;
          break;
        }
      }
      if (!extended) {
        row.cells.splice(idx, 0, makeEmptyCell());
      }
    });
    normalizeGrid(block);
  }

  function deleteCol(block, colIdx) {
    const colCount = normalizeGrid(block);
    if (colCount <= 1) return false;
    block.rows.forEach(function (row) {
      const cell = row.cells[colIdx];
      if (!cell) return;
      if (!cell.merged_skip && (cell.colspan || 1) > 1 && colIdx + 1 < colCount) {
        row.cells[colIdx + 1] = Object.assign({}, cell, { colspan: (cell.colspan || 1) - 1 });
      } else {
        for (let c = 0; c < colIdx; c++) {
          const left = row.cells[c];
          if (!left || left.merged_skip) continue;
          if (c + (left.colspan || 1) > colIdx) {
            left.colspan = Math.max(1, (left.colspan || 1) - 1);
            break;
          }
        }
      }
      row.cells.splice(colIdx, 1);
    });
    block.col_widths_pct.splice(colIdx, 1);
    normalizeGrid(block);
    return true;
  }

  function mergeSelection(block, sel) {
    const s = expandSelection(block, sel);
    if (s.r1 === s.r2 && s.c1 === s.c2) return false;
    const anchor = block.rows[s.r1].cells[s.c1];
    if (!anchor || anchor.merged_skip) return false;

    const mergedParas = [];
    for (let r = s.r1; r <= s.r2; r++) {
      for (let c = s.c1; c <= s.c2; c++) {
        const cur = block.rows[r].cells[c];
        if (!cur || cur.merged_skip) continue;
        (cur.paragraphs || []).forEach(function (p) {
          const txt = (p.runs || []).map(function (rn) { return rn.text || ''; }).join('').trim();
          if (txt !== '') mergedParas.push(p);
        });
      }
    }
    anchor.colspan = s.c2 - s.c1 + 1;
    anchor.rowspan = s.r2 - s.r1 + 1;
    for (let r = s.r1; r <= s.r2; r++) {
      for (let c = s.c1; c <= s.c2; c++) {
        if (r === s.r1 && c === s.c1) continue;
        if (r > s.r1 && c === s.c1) {
          block.rows[r].cells[c] = makeSkip('v', anchor.colspan);
        } else {
          block.rows[r].cells[c] = makeSkip('h', 1);
        }
      }
    }
    anchor.paragraphs = mergedParas.length > 0
      ? mergedParas
      : [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }];
    normalizeGrid(block);
    setSel(block, { r1: s.r1, c1: s.c1, r2: s.r1, c2: s.c1 });
    return true;
  }

  function splitCell(block, r, c, mode) {
    const colCount = normalizeGrid(block);
    const cell = block.rows[r] && block.rows[r].cells[c];
    if (!cell || cell.merged_skip) return false;

    const cs = Math.max(1, cell.colspan || 1);
    const rs = Math.max(1, cell.rowspan || 1);
    if (cs > 1 || rs > 1) {
      cell.colspan = 1;
      cell.rowspan = 1;
      for (let dr = 0; dr < rs; dr++) {
        for (let dc = 0; dc < cs; dc++) {
          if (dr === 0 && dc === 0) continue;
          block.rows[r + dr].cells[c + dc] = makeEmptyCell();
        }
      }
      normalizeGrid(block);
      return true;
    }

    // Split a 1x1 cell cleanly without distorting sibling rows
    if (mode === 'cols') {
      const half = Math.max(4, Math.round((block.col_widths_pct[c] || (100 / colCount)) * 50) / 100);
      block.col_widths_pct.splice(c, 1, half, half);
      block.rows.forEach(function (row, ri) {
        if (ri === r) {
          row.cells.splice(c + 1, 0, makeEmptyCell());
        } else {
          // Increment colspan of the covering cell in sibling rows
          let coverIdx = c;
          while (coverIdx >= 0 && row.cells[coverIdx] && row.cells[coverIdx].merged_skip) coverIdx--;
          if (coverIdx >= 0 && row.cells[coverIdx] && !row.cells[coverIdx].merged_skip) {
            row.cells[coverIdx].colspan = (row.cells[coverIdx].colspan || 1) + 1;
          }
          row.cells.splice(c + 1, 0, makeSkip('h', 1));
        }
      });
      normalizeGrid(block);
      return true;
    }

    if (mode === 'rows') {
      const newCells = [];
      for (let ci = 0; ci < colCount; ci++) {
        if (ci === c) {
          newCells.push(makeEmptyCell());
        } else {
          let coverR = r;
          while (coverR >= 0 && block.rows[coverR].cells[ci] && block.rows[coverR].cells[ci].merged_skip) coverR--;
          if (coverR >= 0 && block.rows[coverR].cells[ci] && !block.rows[coverR].cells[ci].merged_skip) {
            block.rows[coverR].cells[ci].rowspan = (block.rows[coverR].cells[ci].rowspan || 1) + 1;
          }
          newCells.push(makeSkip('v', 1));
        }
      }
      block.rows.splice(r + 1, 0, { is_header: false, cells: newCells });
      normalizeGrid(block);
      return true;
    }
    return false;
  }

  function countDistinctSelectedCells(block, sel) {
    let count = 0;
    for (let ri = 0; ri < block.rows.length; ri++) {
      const row = block.rows[ri];
      for (let ci = 0; ci < row.cells.length; ci++) {
        const cell = row.cells[ci];
        if (!cell || cell.merged_skip) continue;
        const er = ri + Math.max(1, cell.rowspan || 1) - 1;
        const ec = ci + Math.max(1, cell.colspan || 1) - 1;
        if (!(er < sel.r1 || ri > sel.r2 || ec < sel.c1 || ci > sel.c2)) {
          count++;
        }
      }
    }
    return count;
  }

  function nextListMarker(marker) {
    const m = String(marker || '').trim();
    const numMatch = /^(\d+)\.$/.exec(m);
    if (numMatch) return (parseInt(numMatch[1], 10) + 1) + '.';
    const alphaMatch = /^([a-z])\.$/i.exec(m);
    if (alphaMatch) {
      const ch = alphaMatch[1];
      const base = ch === ch.toUpperCase() ? 65 : 97;
      const idx = (ch.charCodeAt(0) - base + 1) % 26;
      return String.fromCharCode(base + idx) + '.';
    }
    return '';
  }

  function renderInteractiveTable(block, blockIdx, hooks) {
    const colCount = normalizeGrid(block);
    const mode = hooks.mode || 'edit';
    const bordered = block.bordered || 'all';
    const tblB = bordered === 'none' ? 'border:none;' : 'border:1px solid #000;';
    const wrap = h('div', { className: 'wtm-wrap', style: 'position:relative;margin:' + Number(block.space_before_pt || 0) + 'pt 0 ' + Number(block.space_after_pt || 4) + 'pt 0;' });

    let sel = getSel(block);
    sel = expandSelection(block, {
      r1: Math.min(sel.r1, block.rows.length - 1),
      c1: Math.min(sel.c1, colCount - 1),
      r2: Math.min(sel.r2, block.rows.length - 1),
      c2: Math.min(sel.c2, colCount - 1),
    });
    selectionMap.set(block, sel);

    const tbl = h('table', {
      className: 'no-zebra tce-rich-tbl',
      style: 'width:100%;border-collapse:collapse;background:transparent;table-layout:fixed;font-family:inherit;font-size:inherit;line-height:inherit;' + tblB,
    });
    const cg = h('colgroup');
    block.col_widths_pct.forEach(function (w) { cg.appendChild(h('col', { style: 'width:' + w + '%;' })); });
    tbl.appendChild(cg);

    const tb = h('tbody');
    let isDraggingSel = false;
    let dragStart = null;
    let refreshToolbarState = function () {};

    const refreshSelectionClasses = function () {
      const cur = getSel(block);
      tb.querySelectorAll('td[data-wtm-r]').forEach(function (tdEl) {
        const rr = Number(tdEl.dataset.wtmR);
        const cc = Number(tdEl.dataset.wtmC);
        const cs = Number(tdEl.getAttribute('colspan') || 1);
        const rs = Number(tdEl.getAttribute('rowspan') || 1);
        const hit = !(rr + rs - 1 < cur.r1 || rr > cur.r2 || cc + cs - 1 < cur.c1 || cc > cur.c2);
        tdEl.classList.toggle('is-cell-selected', hit);
      });
    };

    block.rows.forEach(function (row, ri) {
      const tr = h('tr');
      row.cells.forEach(function (cell, ci) {
        if (!cell || cell.merged_skip) return;
        let bCss = bordered === 'all' ? 'border:1px solid #000;padding:2pt 4pt;' : (bordered === 'outer' ? 'border:none;padding:1.5pt 3pt;' : 'border:none;padding:1pt 2pt;');
        if (cell.borders && typeof cell.borders === 'object') {
          const parts = [];
          ['top', 'right', 'bottom', 'left'].forEach(function (sd) {
            if (Object.prototype.hasOwnProperty.call(cell.borders, sd)) {
              parts.push('border-' + sd + ':' + (cell.borders[sd] ? '1px solid #000' : 'none'));
            }
          });
          if (parts.length) bCss = parts.join(';') + ';padding:2pt 4pt;';
        }
        const cs = Math.max(1, cell.colspan || 1);
        const rs = Math.max(1, cell.rowspan || 1);
        const td = h('td', {
          colspan: cs > 1 ? String(cs) : null,
          rowspan: rs > 1 ? String(rs) : null,
          'data-wtm-r': String(ri),
          'data-wtm-c': String(ci),
          style: 'position:relative;' + bCss + 'vertical-align:' + (cell.valign === 'center' ? 'middle' : (cell.valign || 'top')) + ';word-break:break-word;',
        });

        if (mode !== 'preview') {
          td.addEventListener('pointerdown', function (ev) {
            if (ev.target && ev.target.closest('.tce-col-resizer')) return;
            hooks.selectBlock(blockIdx);
            if (ev.shiftKey) {
              ev.preventDefault();
              const cur = getSel(block);
              setSel(block, { r1: cur.r1, c1: cur.c1, r2: ri, c2: ci });
              refreshSelectionClasses();
              refreshToolbarState();
              return;
            }
            isDraggingSel = true;
            dragStart = { r: ri, c: ci };
            setSel(block, { r1: ri, c1: ci, r2: ri, c2: ci });
            refreshSelectionClasses();
            refreshToolbarState();
            document.addEventListener('pointerup', function () {
              isDraggingSel = false;
              dragStart = null;
            }, { once: true });
          });
          td.addEventListener('pointerenter', function (ev) {
            if (!isDraggingSel || !dragStart || (ev.buttons & 1) !== 1) return;
            if (ri === dragStart.r && ci === dragStart.c) return;
            setSel(block, { r1: dragStart.r, c1: dragStart.c, r2: ri, c2: ci });
            refreshSelectionClasses();
            refreshToolbarState();
          });
        }

        if (!Array.isArray(cell.paragraphs) || cell.paragraphs.length === 0) {
          cell.paragraphs = [{ runs: [], align: 'left', space_before_pt: 0, space_after_pt: 0 }];
        }
        cell.paragraphs.forEach(function (cp, pi) {
          td.appendChild(hooks.makeRichParagraphEl(cp, 'Sel (' + (ri + 1) + ',' + (ci + 1) + ')', blockIdx, true, cell, pi));
        });

        // Column resize handle along right edge of cell (except table's last column)
        if (mode !== 'preview' && ci + cs < colCount) {
          const edgeIdx = ci + cs - 1;
          const resizer = h('div', { className: 'tce-col-resizer no-print', title: 'Geser untuk ubah lebar kolom' });
          resizer.addEventListener('pointerdown', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            const startX = ev.clientX;
            const tblW = Math.max(120, tbl.getBoundingClientRect().width);
            const initL = Number(block.col_widths_pct[edgeIdx] || 10);
            const initR = Number(block.col_widths_pct[edgeIdx + 1] || 10);
            const pairSum = initL + initR;
            const cols = cg.querySelectorAll('col');
            const badge = h('div', { className: 'wtm-resize-badge no-print', text: Math.round(initL) + '% | ' + Math.round(initR) + '%' });
            wrap.appendChild(badge);
            const onMove = function (me) {
              const deltaPct = ((me.clientX - startX) / tblW) * 100;
              const nextL = Math.max(4, Math.min(pairSum - 4, initL + deltaPct));
              const nextR = Math.max(4, pairSum - nextL);
              block.col_widths_pct[edgeIdx] = Math.round(nextL * 100) / 100;
              block.col_widths_pct[edgeIdx + 1] = Math.round(nextR * 100) / 100;
              if (cols[edgeIdx]) cols[edgeIdx].style.width = block.col_widths_pct[edgeIdx] + '%';
              if (cols[edgeIdx + 1]) cols[edgeIdx + 1].style.width = block.col_widths_pct[edgeIdx + 1] + '%';
              badge.textContent = block.col_widths_pct[edgeIdx].toFixed(1) + '% | ' + block.col_widths_pct[edgeIdx + 1].toFixed(1) + '%';
            };
            const onUp = function () {
              document.removeEventListener('pointermove', onMove);
              document.removeEventListener('pointerup', onUp);
              badge.remove();
              hooks.markDirty(true);
            };
            document.addEventListener('pointermove', onMove);
            document.addEventListener('pointerup', onUp);
          });
          td.appendChild(resizer);
        }

        tr.appendChild(td);
      });
      tb.appendChild(tr);
    });

    tbl.appendChild(tb);
    wrap.appendChild(tbl);
    refreshSelectionClasses();

    // Word/Docs Tab / Shift+Tab cell navigation (Ctrl+Tab inserts literal tab)
    if (mode !== 'preview') {
      tbl.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Tab' || ev.ctrlKey || ev.metaKey || ev.altKey) return;
        const tdCur = ev.target && ev.target.closest ? ev.target.closest('td[data-wtm-r]') : null;
        if (!tdCur || !tbl.contains(tdCur)) return;
        ev.preventDefault();
        ev.stopPropagation();

        const cells = Array.from(tb.querySelectorAll('td[data-wtm-r]'));
        const curIdx = cells.indexOf(tdCur);
        if (curIdx === -1) return;
        const nextIdx = ev.shiftKey ? curIdx - 1 : curIdx + 1;

        if (nextIdx >= 0 && nextIdx < cells.length) {
          const targetTd = cells[nextIdx];
          const trR = Number(targetTd.dataset.wtmR);
          const trC = Number(targetTd.dataset.wtmC);
          setSel(block, { r1: trR, c1: trC, r2: trR, c2: trC });
          refreshSelectionClasses();
          refreshToolbarState();
          const ed = targetTd.querySelector('[data-rich-editable="1"]');
          if (ed) {
            ed.focus();
            if (typeof hooks.placeCaretAtEnd === 'function') {
              hooks.placeCaretAtEnd(ed);
            }
          }
          return;
        }

        if (!ev.shiftKey && nextIdx >= cells.length) {
          const newRowIdx = block.rows.length;
          insertRow(block, newRowIdx);
          setSel(block, { r1: newRowIdx, c1: 0, r2: newRowIdx, c2: 0 });
          hooks.markDirty(true);
          hooks.renderAll();
          if (typeof hooks.focusCell === 'function') {
            hooks.focusCell(blockIdx, newRowIdx, 0, 0, 0);
          }
        }
      }, true);
    }

    // Unified table API shared across bottom dock, top Tabel dropdown, and right-click context menu
    if (mode !== 'preview') {
      const api = {
        getState: function () {
          const curSel = getSel(block);
          const distinctCount = countDistinctSelectedCells(block, curSel);
          const anchorNow = block.rows[curSel.r1] && block.rows[curSel.r1].cells[curSel.c1];
          const isMerged = Boolean(anchorNow && !anchorNow.merged_skip && ((anchorNow.colspan || 1) > 1 || (anchorNow.rowspan || 1) > 1));
          return {
            r1: curSel.r1, c1: curSel.c1, r2: curSel.r2, c2: curSel.c2,
            distinctCount: distinctCount,
            isMulti: distinctCount > 1,
            isMerged: isMerged,
            bordered: block.bordered || 'all',
            valign: (anchorNow && anchorNow.valign) || 'top',
            isHeader: Boolean(block.rows[curSel.r1] && block.rows[curSel.r1].is_header),
          };
        },
        addPoint: function () {
          const curSel = getSel(block);
          const ac = block.rows[curSel.r1] && block.rows[curSel.r1].cells[curSel.c1];
          if (!ac || ac.merged_skip) return;
          if (!Array.isArray(ac.paragraphs)) ac.paragraphs = [];
          const prev = ac.paragraphs[ac.paragraphs.length - 1] || {};
          const nextP = {
            runs: [{ text: '', bold: false, italic: false, underline: false }],
            align: prev.align || 'left',
            space_before_pt: 0,
            space_after_pt: prev.space_after_pt || 0,
            line_height: prev.line_height || undefined,
          };
          if (prev.indent_left_cm) nextP.indent_left_cm = prev.indent_left_cm;
          if (prev.hanging_cm) nextP.hanging_cm = prev.hanging_cm;
          const nm = nextListMarker(prev.list_marker);
          if (nm) nextP.list_marker = nm;
          const pIdx = ac.paragraphs.length;
          ac.paragraphs.push(nextP);
          hooks.markDirty(true);
          hooks.renderAll();
          if (typeof hooks.focusCell === 'function') {
            hooks.focusCell(blockIdx, curSel.r1, curSel.c1, pIdx, 0);
          }
        },
        insertRowAbove: function () {
          const curSel = getSel(block);
          insertRow(block, curSel.r1);
          hooks.markDirty(true);
          hooks.renderAll();
        },
        insertRowBelow: function () {
          const curSel = getSel(block);
          insertRow(block, curSel.r2 + 1);
          hooks.markDirty(true);
          hooks.renderAll();
        },
        deleteRow: function () {
          const curSel = getSel(block);
          if (deleteRow(block, curSel.r1)) {
            setSel(block, { r1: Math.max(0, curSel.r1 - 1), c1: 0, r2: Math.max(0, curSel.r1 - 1), c2: 0 });
            hooks.markDirty(true);
            hooks.renderAll();
          } else {
            hooks.toast('Tabel minimal memiliki 1 baris.', 'info', 'Tabel');
          }
        },
        insertColLeft: function () {
          const curSel = getSel(block);
          insertCol(block, curSel.c1);
          hooks.markDirty(true);
          hooks.renderAll();
        },
        insertColRight: function () {
          const curSel = getSel(block);
          insertCol(block, curSel.c2 + 1);
          hooks.markDirty(true);
          hooks.renderAll();
        },
        deleteCol: function () {
          const curSel = getSel(block);
          if (deleteCol(block, curSel.c1)) {
            setSel(block, { r1: curSel.r1, c1: Math.max(0, curSel.c1 - 1), r2: curSel.r1, c2: Math.max(0, curSel.c1 - 1) });
            hooks.markDirty(true);
            hooks.renderAll();
          } else {
            hooks.toast('Tabel minimal memiliki 1 kolom.', 'info', 'Tabel');
          }
        },
        merge: function () {
          const curSel = getSel(block);
          if (mergeSelection(block, curSel)) { hooks.markDirty(true); hooks.renderAll(); }
          else hooks.toast('Pilih lebih dari 1 sel (drag / Shift+Klik) untuk menggabung.', 'info', 'Gabung Sel');
        },
        unmerge: function () {
          const curSel = getSel(block);
          if (splitCell(block, curSel.r1, curSel.c1, 'unmerge')) { hooks.markDirty(true); hooks.renderAll(); }
        },
        splitCols: function () {
          const curSel = getSel(block);
          if (splitCell(block, curSel.r1, curSel.c1, 'cols')) { hooks.markDirty(true); hooks.renderAll(); }
        },
        splitRows: function () {
          const curSel = getSel(block);
          if (splitCell(block, curSel.r1, curSel.c1, 'rows')) { hooks.markDirty(true); hooks.renderAll(); }
        },
        setBorder: function (val) {
          block.bordered = val;
          hooks.markDirty(true);
          hooks.renderAll();
        },
        setValign: function (val) {
          const curSel = getSel(block);
          for (let r = curSel.r1; r <= curSel.r2; r++) {
            for (let c = curSel.c1; c <= curSel.c2; c++) {
              const cell = block.rows[r] && block.rows[r].cells[c];
              if (cell && !cell.merged_skip) cell.valign = val;
            }
          }
          hooks.markDirty(true);
          hooks.renderAll();
        },
        toggleHeader: function (checked) {
          const curSel = getSel(block);
          if (block.rows[curSel.r1]) {
            block.rows[curSel.r1].is_header = checked === undefined ? !block.rows[curSel.r1].is_header : Boolean(checked);
            hooks.markDirty(true);
            refreshToolbarState();
          }
        },
      };

      const mkBtn = function (txt, title, fn, cls) {
        const b = h('button', { type: 'button', className: 'tce-inline-btn' + (cls ? ' ' + cls : ''), title: title, text: txt });
        b.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
        b.addEventListener('click', function (ev) { ev.stopPropagation(); fn(); });
        return b;
      };
      const bar = h('div', { className: 'tce-tbl-dock-bar no-print' });
      bar.appendChild(h('span', { style: 'padding:0 5px;font-size:10px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:0.03em;', text: 'Tabel' }));

      bar.appendChild(mkBtn('+Poin', 'Tambah paragraf / poin baru di dalam sel aktif', api.addPoint));
      bar.appendChild(mkBtn('Baris ↑', 'Sisip baris di atas sel aktif', api.insertRowAbove));
      bar.appendChild(mkBtn('Baris ↓', 'Sisip baris di bawah sel aktif', api.insertRowBelow));
      bar.appendChild(mkBtn('−Baris', 'Hapus baris aktif', api.deleteRow, 'is-danger'));
      bar.appendChild(mkBtn('Kolom ←', 'Sisip kolom di kiri', api.insertColLeft));
      bar.appendChild(mkBtn('Kolom →', 'Sisip kolom di kanan', api.insertColRight));
      bar.appendChild(mkBtn('−Kolom', 'Hapus kolom aktif', api.deleteCol, 'is-danger'));

      const mergeBtn = mkBtn('Gabung', 'Gabung sel terpilih (drag atau Shift+Klik beberapa sel)', api.merge);
      bar.appendChild(mergeBtn);

      const unmergeBtn = mkBtn('Pisah', 'Kembalikan sel merge menjadi sel terpisah', api.unmerge);
      const splitColsBtn = mkBtn('Pisah 2Kl', 'Pisah sel aktif menjadi 2 kolom', api.splitCols);
      const splitRowsBtn = mkBtn('Pisah 2Br', 'Pisah sel aktif menjadi 2 baris', api.splitRows);
      bar.appendChild(unmergeBtn);
      bar.appendChild(splitColsBtn);
      bar.appendChild(splitRowsBtn);

      const bSel = h('select', { className: 'tce-inline-btn', title: 'Gaya garis tabel' }, [
        h('option', { value: 'all', text: 'Border: Semua' }),
        h('option', { value: 'outer', text: 'Border: Luar' }),
        h('option', { value: 'none', text: 'Tanpa Border' }),
      ]);
      bSel.value = bordered;
      bSel.addEventListener('change', function () { api.setBorder(bSel.value); });
      bar.appendChild(bSel);

      const vSel = h('select', { className: 'tce-inline-btn', title: 'Posisi vertikal teks di sel aktif' }, [
        h('option', { value: 'top', text: 'Atas' }),
        h('option', { value: 'center', text: 'Tengah' }),
        h('option', { value: 'bottom', text: 'Bawah' }),
      ]);
      vSel.addEventListener('change', function () { api.setValign(vSel.value); });
      bar.appendChild(vSel);

      const hdrChk = h('input', { type: 'checkbox', style: 'margin:0;' });
      hdrChk.addEventListener('change', function () { api.toggleHeader(hdrChk.checked); });
      bar.appendChild(h('label', { className: 'tce-inline-btn', style: 'display:inline-flex;align-items:center;gap:3px;cursor:pointer;', title: 'Tandai baris aktif sebagai header berulang di Word' }, [hdrChk, 'Hdr']));

      bar.appendChild(mkBtn('×', 'Tutup toolbar tabel', function () {
        if (typeof hooks.dismissTableBar === 'function') hooks.dismissTableBar();
      }));

      refreshToolbarState = function () {
        const st = api.getState();
        mergeBtn.disabled = !st.isMulti;
        mergeBtn.classList.toggle('is-primary', st.isMulti);
        unmergeBtn.hidden = !st.isMerged;
        splitColsBtn.hidden = st.isMerged;
        splitRowsBtn.hidden = st.isMerged;
        bSel.value = st.bordered;
        vSel.value = st.valign;
        hdrChk.checked = st.isHeader;
      };

      refreshToolbarState();
      wrap._tceTableApi = api;
      wrap._tceTableBar = bar;
      wrap._tceRefreshTableBar = refreshToolbarState;
    }

    return wrap;
  }

  function openInsertTableDialog(onConfirm) {
    let dlg = document.getElementById('wtmInsertTableDialog');
    if (!dlg) {
      const rIn = h('input', { type: 'number', id: 'wtmDlgRows', min: 1, max: 20, value: 3, className: 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800' });
      const cIn = h('input', { type: 'number', id: 'wtmDlgCols', min: 1, max: 12, value: 3, className: 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-800' });
      const bSel = h('select', { id: 'wtmDlgBorder', className: 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800' }, [
        h('option', { value: 'all', text: 'Semua Garis (Tabel Resmi)' }),
        h('option', { value: 'outer', text: 'Garis Luar Saja' }),
        h('option', { value: 'none', text: 'Tanpa Border (Layout / Konsiderans)' }),
      ]);
      const okBtn = h('button', { type: 'button', id: 'wtmDlgOk', className: 'btn-role text-xs', text: 'Sisipkan Tabel' });
      const cancelBtn = h('button', { type: 'button', className: 'btn-secondary text-xs', text: 'Batal' });
      dlg = h('dialog', { id: 'wtmInsertTableDialog', className: 'tce-dialog' }, [
        h('div', { className: 'space-y-4 p-5' }, [
          h('div', { className: 'flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800' }, [
            h('h3', { className: 'text-sm font-bold', text: 'Sisipkan Tabel Baru' }),
          ]),
          h('div', { className: 'grid grid-cols-2 gap-3 text-xs' }, [
            h('label', { className: 'space-y-1' }, [h('span', { className: 'font-semibold', text: 'Jumlah Baris (1–20)' }), rIn]),
            h('label', { className: 'space-y-1' }, [h('span', { className: 'font-semibold', text: 'Jumlah Kolom (1–12)' }), cIn]),
          ]),
          h('label', { className: 'block space-y-1 text-xs' }, [h('span', { className: 'font-semibold', text: 'Gaya Border Tabel' }), bSel]),
          h('div', { className: 'flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800' }, [cancelBtn, okBtn]),
        ]),
      ]);
      cancelBtn.addEventListener('click', function () { dlg.close(); });
      dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
      document.body.appendChild(dlg);
    }

    const okBtn = dlg.querySelector('#wtmDlgOk');
    const cloneOk = okBtn.cloneNode(true);
    okBtn.parentNode.replaceChild(cloneOk, okBtn);
    cloneOk.addEventListener('click', function () {
      const rN = Math.max(1, Math.min(20, parseInt(dlg.querySelector('#wtmDlgRows').value || 3, 10)));
      const cN = Math.max(1, Math.min(12, parseInt(dlg.querySelector('#wtmDlgCols').value || 3, 10)));
      const border = dlg.querySelector('#wtmDlgBorder').value || 'all';
      const rows = [];
      for (let r = 0; r < rN; r++) {
        const cells = [];
        for (let c = 0; c < cN; c++) cells.push(makeEmptyCell());
        rows.push({ is_header: border === 'all' && r === 0, cells: cells });
      }
      dlg.close();
      onConfirm({
        id: 'tbl_' + Date.now() + '_' + Math.floor(Math.random() * 999),
        type: 'rich_table',
        bordered: border,
        col_widths_pct: normalizeWidths([], cN),
        space_before_pt: 4,
        space_after_pt: 6,
        rows: rows,
      });
    });
    if (typeof dlg.showModal === 'function') dlg.showModal();
  }

  global.EsarWordTableManager = {
    normalizeGrid: normalizeGrid,
    renderInteractiveTable: renderInteractiveTable,
    openInsertTableDialog: openInsertTableDialog,
    insertRow: insertRow,
    deleteRow: deleteRow,
    insertCol: insertCol,
    deleteCol: deleteCol,
    mergeSelection: mergeSelection,
    splitCell: splitCell,
  };
})(window);
