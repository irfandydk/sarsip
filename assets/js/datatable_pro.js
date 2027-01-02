/**
 * E-SAR (sarsip) — Data Table Pro Engine
 * Adapted from QR-SAR saas_datatable.js with full Pagination & Multi-Filter:
 *   - Instant Search + safe <mark> highlight (TreeWalker + createTextNode, NO innerHTML)
 *   - Click-to-Sort on th[data-sortable="true"] (aria-sort + Intl.Collator('id', {numeric:true}))
 *   - Multi-Filter (select[data-dt-filter] & pill[data-dt-pill] + [data-dt-reset])
 *   - Full Pagination (10/25/50/100, Pertama/Sebelumnya/Angka/Berikutnya/Terakhir, counter Menampilkan X–Y dari Z)
 *   - Optional Bulk Selection Bar ([data-dt-select-all], .dt-row-check, [data-dt-bulk-bar])
 *
 * Strictly zero native browser alert / confirm / prompt calls.
 */
(function (global) {
  'use strict';

  const collator = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });
  const instancesByTable = new WeakMap();
  const instancesByRoot = new WeakMap();
  const instancesById = new Map();
  const allInstances = new Set();
  let lastViewportW = global.innerWidth || 0;
  let lastSidebarMin = document.documentElement.classList.contains('sidebar-minimized');
  let resizeTimer = null;
  let globalListenersBound = false;

  function bindGlobalLayoutStability() {
    if (globalListenersBound) return;
    globalListenersBound = true;

    global.addEventListener('resize', function () {
      const nextW = global.innerWidth || 0;
      if (Math.abs(nextW - lastViewportW) <= 48) return;
      lastViewportW = nextW;
      if (resizeTimer !== null) global.clearTimeout(resizeTimer);
      resizeTimer = global.setTimeout(function () {
        allInstances.forEach(function (inst) {
          inst.resetColumnWidths();
        });
      }, 180);
    }, { passive: true });

    if (typeof MutationObserver === 'function') {
      const mo = new MutationObserver(function () {
        const nextMin = document.documentElement.classList.contains('sidebar-minimized');
        if (nextMin === lastSidebarMin) return;
        lastSidebarMin = nextMin;
        global.setTimeout(function () {
          allInstances.forEach(function (inst) {
            inst.resetColumnWidths();
          });
        }, 230);
      });
      mo.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    }
  }

  function parseNumericValue(raw) {
    if (raw === null || raw === undefined) return 0;
    let s = String(raw).trim();
    if (s === '') return 0;
    s = s.replace(/[^\d.,-]/g, '');
    if (s === '' || s === '-') return 0;
    if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(s)) {
      s = s.replace(/\./g, '').replace(',', '.');
    } else if (/^-?\d+,\d+$/.test(s)) {
      s = s.replace(',', '.');
    } else {
      s = s.replace(/,/g, '');
    }
    const num = parseFloat(s);
    return Number.isFinite(num) ? num : 0;
  }

  function escapeRegExp(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function clearHighlights(root) {
    const marks = root.querySelectorAll('mark.dt-pro-mark');
    marks.forEach(function (mark) {
      const parent = mark.parentNode;
      if (!parent) return;
      parent.replaceChild(document.createTextNode(mark.textContent || ''), mark);
      parent.normalize();
    });
  }

  function clearTrackedHighlights(marks) {
    if (!marks || marks.length === 0) return;
    const touched = new Set();
    for (let i = 0; i < marks.length; i++) {
      const mark = marks[i];
      const parent = mark.parentNode;
      if (!parent) continue;
      parent.replaceChild(document.createTextNode(mark.textContent || ''), mark);
      touched.add(parent);
    }
    touched.forEach(function (p) {
      p.normalize();
    });
    marks.length = 0;
  }

  function highlightElementText(el, regex, tracker) {
    if (!el || !regex) return;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, {
      acceptNode: function (node) {
        if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
        const p = node.parentElement;
        if (!p) return NodeFilter.FILTER_REJECT;
        if (p.closest('button, input, select, textarea, svg, script, style, mark.dt-pro-mark')) {
          return NodeFilter.FILTER_REJECT;
        }
        return NodeFilter.FILTER_ACCEPT;
      },
    });

    const textNodes = [];
    let current;
    while ((current = walker.nextNode())) {
      textNodes.push(current);
    }

    textNodes.forEach(function (textNode) {
      const val = textNode.nodeValue || '';
      regex.lastIndex = 0;
      if (!regex.test(val)) return;
      regex.lastIndex = 0;

      const frag = document.createDocumentFragment();
      let lastIndex = 0;
      let match;
      while ((match = regex.exec(val)) !== null) {
        if (match.index > lastIndex) {
          frag.appendChild(document.createTextNode(val.slice(lastIndex, match.index)));
        }
        const mark = document.createElement('mark');
        mark.className = 'dt-pro-mark';
        mark.textContent = match[0];
        if (tracker) tracker.push(mark);
        frag.appendChild(mark);
        lastIndex = regex.lastIndex;
        if (match[0].length === 0) break;
      }
      if (lastIndex < val.length) {
        frag.appendChild(document.createTextNode(val.slice(lastIndex)));
      }
      if (textNode.parentNode) {
        textNode.parentNode.replaceChild(frag, textNode);
      }
    });
  }

  function buildPageWindow(current, total) {
    if (total <= 7) {
      const out = [];
      for (let i = 1; i <= total; i++) out.push(i);
      return out;
    }
    const pages = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);
    if (start > 2) pages.push('...');
    for (let p = start; p <= end; p++) pages.push(p);
    if (end < total - 1) pages.push('...');
    pages.push(total);
    return pages;
  }

  function makePageButton(label, targetPage, disabled, active, ariaLabel, onClick) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = active ? 'dt-pro-page-btn dt-pro-page-btn-active' : 'dt-pro-page-btn';
    btn.textContent = label;
    btn.disabled = disabled;
    if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
    if (active) btn.setAttribute('aria-current', 'page');
    if (!disabled && targetPage !== null) {
      btn.addEventListener('click', function () {
        onClick(targetPage);
      });
    }
    return btn;
  }

  class DataTableProInstance {
    constructor(target, options) {
      const opts = options || {};
      if (target.matches('table')) {
        this.table = target;
        this.root = target.closest('[data-dt-root]') || target.parentElement;
      } else {
        this.root = target;
        this.table = target.querySelector('table.dt-pro-table, table');
      }
      this.tbody = this.table ? this.table.tBodies[0] : null;
      if (!this.table || !this.tbody || !this.root) return;

      this.options = opts;
      this.pageSizeSelect = this.root.querySelector('[data-dt-page-size]');
      const attrPageSize = parseInt(this.root.getAttribute('data-dt-page-size-default') || '', 10);
      const initialSize = opts.pageSize || attrPageSize || (this.pageSizeSelect ? parseInt(this.pageSizeSelect.value, 10) : 10) || 10;
      this.pageSize = [10, 25, 50, 100].includes(initialSize) ? initialSize : initialSize;
      this.currentPage = 1;

      this.searchInput = this.root.querySelector('[data-dt-search]');
      this.clearBtn = this.root.querySelector('[data-dt-search-clear]');
      this.resetBtn = this.root.querySelector('[data-dt-reset]');
      this.filterSelects = Array.from(this.root.querySelectorAll('select[data-dt-filter]'));
      this.filterPills = Array.from(this.root.querySelectorAll('[data-dt-pill]'));
      this.summaryEl = this.root.querySelector('[data-dt-summary]');
      this.pagesContainer = this.root.querySelector('[data-dt-pagination]');
      this.emptyRow = this.tbody.querySelector('tr.dt-empty-row');
      this.emptyCell = this.emptyRow ? this.emptyRow.querySelector('td') : null;
      this.defaultEmptyText = this.emptyCell ? (this.emptyCell.textContent || '').trim() : '';
      this.liveStatusEl = this.root.querySelector('[data-dt-live-status]');

      this.selectable = this.root.getAttribute('data-dt-selectable') === 'true' || Boolean(opts.selectable);
      this.selectAllInputs = Array.from(this.root.querySelectorAll('[data-dt-select-all]'));
      this.bulkBar = this.root.querySelector('[data-dt-bulk-bar]');
      this.bulkCountEl = this.bulkBar ? this.bulkBar.querySelector('[data-dt-bulk-count]') : null;
      this.bulkClearBtn = this.bulkBar ? this.bulkBar.querySelector('[data-dt-bulk-clear]') : null;
      this.selectedIds = new Set();

      this.activeFilters = new Map();
      this.activePills = new Map();
      this.lastQuery = '';

      this.scrollEl = this.root.querySelector('.dt-pro-scroll');
      this._colsStabilized = false;
      this.allRows = Array.from(this.tbody.querySelectorAll('tr')).filter(function (row) {
        return !row.classList.contains('dt-empty-row');
      });
      this.allRows.forEach(function (row) {
        row._dtSearchText = (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
      });
      this._highlightedMarks = [];
      this._searchTimer = null;
      this.filteredRows = this.allRows.slice();
      if (this.allRows.length >= 5 && this.scrollEl) {
        this.scrollEl.classList.add('dt-has-rows');
      }

      instancesByTable.set(this.table, this);
      instancesByRoot.set(this.root, this);
      allInstances.add(this);
      this.root.__dtProInitialized = true;
      if (this.table.id) instancesById.set(this.table.id, this);
      if (this.root.id && this.root.id !== this.table.id) instancesById.set(this.root.id, this);

      bindGlobalLayoutStability();
      this.bindEvents();
      this.applyFilters(false);
      this.markReady();
    }

    markReady() {
      const self = this;
      this.root.setAttribute('data-dt-state', 'ready');
      this.root.removeAttribute('aria-busy');
      this.root.querySelectorAll('.dt-pro-skeleton').forEach(function (sk) {
        if (sk.parentNode) sk.parentNode.removeChild(sk);
      });
      if (typeof global.requestAnimationFrame === 'function') {
        global.requestAnimationFrame(function () {
          self.stabilizeColumns();
        });
      } else {
        self.stabilizeColumns();
      }
    }

    stabilizeColumns() {
      if (
        this._colsStabilized ||
        !this.table ||
        !this.table.tHead ||
        this.table.tHead.rows.length === 0 ||
        this.table.offsetWidth === 0 ||
        this.filteredRows.length === 0
      ) {
        return;
      }
      const cells = Array.from(this.table.tHead.rows[0].cells);
      const widths = cells.map(function (th) {
        return th.getBoundingClientRect().width;
      });
      const totalW = widths.reduce(function (sum, w) { return sum + w; }, 0);
      const scrollW = this.scrollEl ? this.scrollEl.clientWidth : totalW;
      if (totalW <= 0) return;

      const fitsContainer = totalW <= scrollW + 2;
      if (fitsContainer) {
        cells.forEach(function (th, idx) {
          if (idx === cells.length - 1) {
            th.style.width = '';
            return;
          }
          const w = Math.max(widths[idx] || 0, th.classList.contains('w-10') ? 40 : 52);
          th.style.width = ((w / totalW) * 100).toFixed(3) + '%';
        });
        this.table.style.tableLayout = 'fixed';
      } else {
        cells.forEach(function (th, idx) {
          const w = Math.max(Math.ceil(widths[idx] || 0), th.classList.contains('w-10') ? 40 : 52);
          th.style.width = w + 'px';
          th.style.minWidth = w + 'px';
        });
        this.table.style.width = Math.ceil(totalW) + 'px';
        this.table.style.tableLayout = 'fixed';
      }
      this._colsStabilized = true;
    }

    resetColumnWidths() {
      if (!this.table || !this.table.tHead || this.table.tHead.rows.length === 0) return;
      this.table.style.tableLayout = '';
      this.table.style.width = '';
      Array.from(this.table.tHead.rows[0].cells).forEach(function (th) {
        th.style.width = '';
        th.style.minWidth = '';
      });
      this._colsStabilized = false;
      const self = this;
      if (typeof global.requestAnimationFrame === 'function') {
        global.requestAnimationFrame(function () {
          self.stabilizeColumns();
        });
      } else {
        self.stabilizeColumns();
      }
    }

    bindEvents() {
      const self = this;

      if (this.searchInput) {
        this.searchInput.addEventListener('input', function () {
          if (self._searchTimer) {
            global.clearTimeout(self._searchTimer);
          }
          const nextQuery = self.searchInput.value;
          self._searchTimer = global.setTimeout(function () {
            self._searchTimer = null;
            self.lastQuery = nextQuery;
            self.currentPage = 1;
            self.applyFilters(true);
          }, 150);
        });
      }

      if (this.clearBtn) {
        this.clearBtn.addEventListener('click', function () {
          if (self._searchTimer) {
            global.clearTimeout(self._searchTimer);
            self._searchTimer = null;
          }
          if (self.searchInput) {
            self.searchInput.value = '';
            self.lastQuery = '';
            self.currentPage = 1;
            self.applyFilters(true);
            self.searchInput.focus();
          }
        });
      }

      if (this.pageSizeSelect) {
        this.pageSizeSelect.value = String(this.pageSize);
        this.pageSizeSelect.addEventListener('change', function () {
          self.pageSize = Math.max(1, parseInt(self.pageSizeSelect.value, 10) || 10);
          self.currentPage = 1;
          self.render();
        });
      }

      this.filterSelects.forEach(function (select) {
        const key = select.getAttribute('data-dt-filter');
        if (!key) return;
        if (select.value !== '') {
          self.activeFilters.set(key, select.value);
        }
        select.addEventListener('change', function () {
          if (select.value === '') {
            self.activeFilters.delete(key);
          } else {
            self.activeFilters.set(key, select.value);
          }
          self.currentPage = 1;
          self.applyFilters(false);
        });
      });

      this.filterPills.forEach(function (pill) {
        const key = pill.getAttribute('data-dt-pill') || 'kategori';
        const val = pill.getAttribute('data-dt-pill-value') || 'ALL';
        pill.addEventListener('click', function () {
          if (val === 'ALL' || val === '') {
            self.activePills.delete(key);
          } else {
            self.activePills.set(key, val);
          }
          self.filterPills.forEach(function (p) {
            if ((p.getAttribute('data-dt-pill') || 'kategori') !== key) return;
            const active = p === pill;
            p.setAttribute('aria-pressed', active ? 'true' : 'false');
            p.classList.toggle('is-active', active);
          });
          self.currentPage = 1;
          self.applyFilters(false);
        });
      });

      if (this.resetBtn) {
        this.resetBtn.addEventListener('click', function () {
          self.resetFilters();
        });
      }

      // Click-to-sort headers
      if (this.table.tHead && this.table.tHead.rows.length > 0) {
        const headerCells = Array.from(this.table.tHead.rows[0].cells);
        headerCells.forEach(function (th) {
          if (th.getAttribute('data-sortable') !== 'true') return;
          if (!th.hasAttribute('tabindex')) th.setAttribute('tabindex', '0');
          th.addEventListener('click', function (e) {
            if (e.target.closest('input, select, a')) return;
            self.sortByHeader(th);
          });
          th.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              self.sortByHeader(th);
            }
          });
        });
      }

      // Optional bulk selection
      if (this.selectable) {
        this.tbody.addEventListener('change', function (e) {
          const cb = e.target.closest('.dt-row-check');
          if (!cb) return;
          const id = cb.value;
          const row = cb.closest('tr');
          if (cb.checked) {
            self.selectedIds.add(id);
            if (row) row.classList.add('bg-role-soft');
          } else {
            self.selectedIds.delete(id);
            if (row) row.classList.remove('bg-role-soft');
          }
          self.syncSelectionUI();
        });

        this.selectAllInputs.forEach(function (masterCb) {
          masterCb.addEventListener('change', function () {
            const checkAll = masterCb.checked;
            self.filteredRows.forEach(function (row) {
              const cb = row.querySelector('.dt-row-check');
              if (!cb) return;
              cb.checked = checkAll;
              row.classList.toggle('bg-role-soft', checkAll);
              if (checkAll) {
                self.selectedIds.add(cb.value);
              } else {
                self.selectedIds.delete(cb.value);
              }
            });
            self.syncSelectionUI();
          });
        });

        if (this.bulkClearBtn) {
          this.bulkClearBtn.addEventListener('click', function () {
            self.clearSelection();
          });
        }
      }
    }

    resetFilters() {
      this.lastQuery = '';
      if (this.searchInput) this.searchInput.value = '';
      this.activeFilters.clear();
      this.activePills.clear();
      this.filterSelects.forEach(function (sel) {
        sel.value = '';
        if (global.ModalPicker && typeof global.ModalPicker.refresh === 'function') {
          global.ModalPicker.refresh(sel);
        }
      });
      this.filterPills.forEach(function (pill) {
        const isAll = (pill.getAttribute('data-dt-pill-value') || 'ALL') === 'ALL';
        pill.setAttribute('aria-pressed', isAll ? 'true' : 'false');
        pill.classList.toggle('is-active', isAll);
      });
      this.currentPage = 1;
      this.applyFilters(true);
    }

    sortByHeader(th) {
      if (!this.table.tHead) return;
      const currentDir = th.getAttribute('aria-sort');
      const nextDir = currentDir === 'ascending' ? 'descending' : 'ascending';
      const colIndex = th.cellIndex;
      const colType = th.getAttribute('data-type') || 'text';

      Array.from(this.table.tHead.rows[0].cells).forEach(function (h) {
        if (h.getAttribute('data-sortable') === 'true') {
          h.setAttribute('aria-sort', h === th ? nextDir : 'none');
        }
      });

      const factor = nextDir === 'ascending' ? 1 : -1;
      const keyed = this.allRows.map(function (row) {
        const cell = row.cells[colIndex];
        let raw = '';
        if (cell) {
          if (cell.hasAttribute('data-sort-value')) {
            raw = cell.getAttribute('data-sort-value') || '';
          } else if (cell.hasAttribute('data-value')) {
            raw = cell.getAttribute('data-value') || '';
          } else {
            raw = (cell.textContent || '').trim();
          }
        }
        return {
          row: row,
          key: colType === 'number' ? parseNumericValue(raw) : raw,
        };
      });

      keyed.sort(function (a, b) {
        if (colType === 'number') {
          return factor * (a.key - b.key);
        }
        return factor * collator.compare(String(a.key), String(b.key));
      });

      this.allRows = keyed.map(function (item) {
        return item.row;
      });
      for (let i = 0; i < this.allRows.length; i++) {
        this.tbody.appendChild(this.allRows[i]);
      }
      if (this.emptyRow) {
        this.tbody.appendChild(this.emptyRow);
      }

      const filteredSet = new Set(this.filteredRows);
      this.filteredRows = this.allRows.filter(function (row) {
        return filteredSet.has(row);
      });

      this.currentPage = 1;
      this.render();

      if (this.liveStatusEl) {
        const colName = (th.textContent || '').trim();
        this.liveStatusEl.textContent =
          'Diurutkan berdasarkan ' + colName + ' (' + (nextDir === 'ascending' ? 'naik' : 'turun') + ').';
      }
    }

    isFiltered() {
      return this.lastQuery.trim() !== '' || this.activeFilters.size > 0 || this.activePills.size > 0;
    }

    applyFilters(announce) {
      const q = (this.lastQuery || '').trim();
      const qLower = q.toLowerCase();
      if (this.clearBtn) {
        this.clearBtn.classList.toggle('hidden', q.length === 0);
      }

      const filters = this.activeFilters;
      const pills = this.activePills;

      this.filteredRows = this.allRows.filter(function (row) {
        for (const entry of filters.entries()) {
          const key = entry[0];
          const expected = entry[1].toLowerCase();
          const actual = (row.getAttribute('data-filter-' + key) || '').toLowerCase();
          if (actual !== expected) return false;
        }
        for (const entry of pills.entries()) {
          const key = entry[0];
          const expected = entry[1].toLowerCase();
          const actual = (row.getAttribute('data-filter-' + key) || '').toLowerCase();
          if (actual !== expected) return false;
        }
        if (qLower !== '') {
          const haystack = typeof row._dtSearchText === 'string'
            ? row._dtSearchText
            : (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
          if (haystack.indexOf(qLower) === -1) return false;
        }
        return true;
      });

      this.render();

      if (announce && this.liveStatusEl) {
        this.liveStatusEl.textContent =
          q !== ''
            ? 'Ditemukan ' + this.filteredRows.length + ' hasil untuk "' + q + '".'
            : 'Menampilkan ' + this.filteredRows.length + ' data.';
      }
    }

    goToPage(page) {
      const totalPages = Math.max(1, Math.ceil(this.filteredRows.length / this.pageSize));
      const clamped = Math.min(totalPages, Math.max(1, page));
      if (clamped === this.currentPage) return;
      this.currentPage = clamped;
      this.render();
    }

    render() {
      const totalAll = this.allRows.length;
      const totalMatched = this.filteredRows.length;
      const totalPages = Math.max(1, Math.ceil(totalMatched / this.pageSize));
      if (this.currentPage > totalPages) {
        this.currentPage = totalPages;
      }

      const startIdx = (this.currentPage - 1) * this.pageSize;
      const endIdx = Math.min(totalMatched, startIdx + this.pageSize);
      const visibleSet = new Set(this.filteredRows.slice(startIdx, endIdx));

      const q = this.lastQuery.trim();
      const hlRegex = q !== '' ? new RegExp(escapeRegExp(q), 'gi') : null;
      const tracker = this._highlightedMarks;
      clearTrackedHighlights(tracker);

      let visibleOrder = 0;
      this.allRows.forEach(function (row) {
        const isVisible = visibleSet.has(row);
        row.classList.toggle('hidden', !isVisible);
        row.style.display = isVisible ? '' : 'none';
        if (isVisible) {
          row.classList.toggle('dt-zebra-even', (visibleOrder % 2) === 1);
          visibleOrder++;
        } else {
          row.classList.remove('dt-zebra-even');
        }

        if (isVisible && hlRegex) {
          const hlTargets = row.querySelectorAll('[data-dt-hl]');
          if (hlTargets.length > 0) {
            hlTargets.forEach(function (el) {
              highlightElementText(el, hlRegex, tracker);
            });
          } else {
            Array.from(row.cells).forEach(function (cell) {
              if (cell.hasAttribute('data-dt-no-hl')) return;
              highlightElementText(cell, hlRegex, tracker);
            });
          }
        }
      });

      if (this.emptyRow) {
        const empty = totalMatched === 0;
        this.emptyRow.classList.toggle('hidden', !empty);
        this.emptyRow.style.display = empty ? '' : 'none';
        if (empty && this.emptyCell) {
          this.emptyCell.textContent = (this.allRows.length > 0 && this.isFiltered())
            ? 'Tidak ada data yang cocok dengan filter atau pencarian saat ini.'
            : this.defaultEmptyText;
        }
      }

      this.renderSummary(totalAll, totalMatched, startIdx, endIdx);
      this.renderPagination(totalPages, totalMatched);

      if (this.selectable) {
        this.syncSelectionUI();
      }

      if (!this._colsStabilized && this.root.getAttribute('data-dt-state') === 'ready' && this.table.offsetWidth > 0 && visibleOrder > 0) {
        const self = this;
        if (typeof global.requestAnimationFrame === 'function') {
          global.requestAnimationFrame(function () {
            self.stabilizeColumns();
          });
        } else {
          self.stabilizeColumns();
        }
      }
    }

    renderSummary(totalAll, totalMatched, startIdx, endIdx) {
      if (!this.summaryEl) return;
      if (totalMatched === 0) {
        this.summaryEl.textContent = this.isFiltered()
          ? 'Menampilkan 0 data (difilter dari ' + totalAll + ')'
          : 'Menampilkan 0 dari 0 data';
        return;
      }
      const from = startIdx + 1;
      const to = endIdx;
      const suffix = this.isFiltered() && totalMatched !== totalAll ? ' (difilter dari ' + totalAll + ')' : '';
      this.summaryEl.textContent = 'Menampilkan ' + from + '\u2013' + to + ' dari ' + totalMatched + ' data' + suffix;
    }

    renderPagination(totalPages, totalMatched) {
      if (!this.pagesContainer) return;
      while (this.pagesContainer.firstChild) {
        this.pagesContainer.removeChild(this.pagesContainer.firstChild);
      }
      if (totalMatched === 0) return;

      const self = this;
      const cur = this.currentPage;
      const onGo = function (p) {
        self.goToPage(p);
      };

      this.pagesContainer.appendChild(makePageButton('«', 1, cur === 1, false, 'Halaman pertama', onGo));
      this.pagesContainer.appendChild(makePageButton('‹', cur - 1, cur === 1, false, 'Halaman sebelumnya', onGo));

      buildPageWindow(cur, totalPages).forEach(function (item) {
        if (item === '...') {
          const span = document.createElement('span');
          span.className = 'px-1.5 text-xs text-slate-400 select-none';
          span.textContent = '…';
          self.pagesContainer.appendChild(span);
        } else {
          self.pagesContainer.appendChild(
            makePageButton(String(item), item, false, item === cur, 'Halaman ' + item, onGo)
          );
        }
      });

      this.pagesContainer.appendChild(makePageButton('›', cur + 1, cur === totalPages, false, 'Halaman berikutnya', onGo));
      this.pagesContainer.appendChild(makePageButton('»', totalPages, cur === totalPages, false, 'Halaman terakhir', onGo));
    }

    syncSelectionUI() {
      const self = this;
      let matchedSelected = 0;
      this.filteredRows.forEach(function (row) {
        const cb = row.querySelector('.dt-row-check');
        if (!cb) return;
        const checked = self.selectedIds.has(cb.value);
        cb.checked = checked;
        row.classList.toggle('bg-role-soft', checked);
        if (checked) matchedSelected++;
      });

      const allChecked = this.filteredRows.length > 0 && matchedSelected === this.filteredRows.length;
      const someChecked = matchedSelected > 0 && matchedSelected < this.filteredRows.length;
      this.selectAllInputs.forEach(function (masterCb) {
        masterCb.checked = allChecked;
        masterCb.indeterminate = someChecked;
      });

      const count = this.selectedIds.size;
      if (this.bulkBar) {
        this.bulkBar.classList.toggle('hidden', count === 0);
        this.bulkBar.setAttribute('aria-hidden', count === 0 ? 'true' : 'false');
      }
      if (this.bulkCountEl) {
        this.bulkCountEl.textContent = count + ' data dipilih';
      }

      if (typeof this.options.onSelectionChange === 'function') {
        this.options.onSelectionChange(Array.from(this.selectedIds));
      }
    }

    getSelectedIds() {
      return Array.from(this.selectedIds);
    }

    clearSelection() {
      this.selectedIds.clear();
      this.allRows.forEach(function (row) {
        const cb = row.querySelector('.dt-row-check');
        if (cb) cb.checked = false;
        row.classList.remove('bg-role-soft');
      });
      this.syncSelectionUI();
    }
  }

  function init(tableOrSelector, options) {
    const el = typeof tableOrSelector === 'string'
      ? document.querySelector(tableOrSelector)
      : tableOrSelector;
    if (!el) return null;

    const tableEl = el.matches && el.matches('table')
      ? el
      : (el.querySelector ? el.querySelector('table.dt-pro-table, table') : null);
    const existing = instancesByRoot.get(el) || (tableEl ? instancesByTable.get(tableEl) : null) || null;
    if (existing) {
      if (options && typeof options === 'object') {
        Object.assign(existing.options, options);
      }
      return existing;
    }

    const inst = new DataTableProInstance(el, options);
    return inst && inst.table ? inst : null;
  }

  function initAll() {
    document.querySelectorAll('[data-dt-root]').forEach(function (root) {
      init(root, {});
    });
  }

  function getInstance(idOrEl) {
    if (typeof idOrEl === 'string') {
      return instancesById.get(idOrEl) || null;
    }
    return instancesByTable.get(idOrEl) || instancesByRoot.get(idOrEl) || null;
  }

  function getSelectedIds(idOrEl) {
    const inst = getInstance(idOrEl);
    return inst ? inst.getSelectedIds() : [];
  }

  function clearSelection(idOrEl) {
    const inst = getInstance(idOrEl);
    if (inst) inst.clearSelection();
  }

  global.DataTablePro = {
    init: init,
    initAll: initAll,
    getInstance: getInstance,
    getSelectedIds: getSelectedIds,
    clearSelection: clearSelection,
  };

  if (document.querySelector('[data-dt-root]')) {
    initAll();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})(window);
