(function () {
    'use strict';

    var DEFAULT_PAGE_SIZE = 10;
    var AUTO_THRESHOLD = 10;
    var DIALOG_ID = 'globalModalPickerDialog';
    var activeState = null;
    var enhancedSelects = new WeakMap();

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function countRealOptions(selectEl) {
        var total = 0;
        var opts = selectEl.options;
        for (var i = 0; i < opts.length; i++) {
            if (opts[i].value !== '') total++;
        }
        return total;
    }

    function ensureDialog() {
        var existing = document.getElementById(DIALOG_ID);
        if (existing) return existing;

        var dlg = el(
            'dialog',
            'w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/55 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
        );
        dlg.id = DIALOG_ID;

        var wrap = el('div', 'flex max-h-[85vh] flex-col');

        // Header
        var header = el('div', 'flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800');
        var titleBox = el('div', 'min-w-0');
        var titleEl = el('h3', 'truncate text-base font-bold text-slate-900 dark:text-white', 'Pilih Data');
        titleEl.id = DIALOG_ID + '_title';
        var subtitleEl = el('p', 'mt-0.5 text-xs text-slate-500 dark:text-slate-400', '');
        subtitleEl.id = DIALOG_ID + '_subtitle';
        titleBox.appendChild(titleEl);
        titleBox.appendChild(subtitleEl);

        var closeBtn = el(
            'button',
            'shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200',
            '×'
        );
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', 'Tutup modal pilihan');
        closeBtn.addEventListener('click', function () { dlg.close(); });
        header.appendChild(titleBox);
        header.appendChild(closeBtn);
        wrap.appendChild(header);

        // Search & Action Bar
        var toolbar = el('div', 'flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40');
        var searchInput = el(
            'input',
            'min-w-[200px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
        );
        searchInput.type = 'search';
        searchInput.id = DIALOG_ID + '_search';
        searchInput.autocomplete = 'off';
        searchInput.placeholder = 'Cari data...';
        toolbar.appendChild(searchInput);

        var clearBtn = el(
            'button',
            'hidden shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700',
            'Kosongkan'
        );
        clearBtn.type = 'button';
        clearBtn.id = DIALOG_ID + '_clear';
        toolbar.appendChild(clearBtn);
        wrap.appendChild(toolbar);

        // List container
        var listBox = el('div', 'min-h-[220px] flex-1 overflow-y-auto px-5 py-3');
        listBox.id = DIALOG_ID + '_list';
        wrap.appendChild(listBox);

        // Footer (Pagination + Multi-select apply)
        var footer = el('div', 'flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40');
        var infoEl = el('div', 'text-[11px] font-medium text-slate-500 tabular-nums dark:text-slate-400', '');
        infoEl.id = DIALOG_ID + '_info';

        var rightWrap = el('div', 'flex flex-wrap items-center gap-2');
        var pager = el('div', 'inline-flex items-center gap-1.5');
        var prevBtn = el(
            'button',
            'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700',
            'Sebelumnya'
        );
        prevBtn.type = 'button';
        prevBtn.id = DIALOG_ID + '_prev';
        var pageLabel = el('span', 'px-1 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:text-slate-300', '1 / 1');
        pageLabel.id = DIALOG_ID + '_page';
        var nextBtn = el(
            'button',
            'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700',
            'Berikutnya'
        );
        nextBtn.type = 'button';
        nextBtn.id = DIALOG_ID + '_next';
        pager.appendChild(prevBtn);
        pager.appendChild(pageLabel);
        pager.appendChild(nextBtn);
        rightWrap.appendChild(pager);

        var applyBtn = el(
            'button',
            'hidden rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-bold text-white transition hover:bg-amber-700',
            'Terapkan Pilihan (0)'
        );
        applyBtn.type = 'button';
        applyBtn.id = DIALOG_ID + '_apply';
        rightWrap.appendChild(applyBtn);

        footer.appendChild(infoEl);
        footer.appendChild(rightWrap);
        wrap.appendChild(footer);

        dlg.appendChild(wrap);

        // Close on backdrop click only (do NOT close parent dialog)
        dlg.addEventListener('click', function (ev) {
            if (ev.target === dlg) {
                ev.stopPropagation();
                dlg.close();
            }
        });

        dlg.addEventListener('close', function () {
            var st = activeState;
            activeState = null;
            if (st && typeof st.onClose === 'function') {
                st.onClose();
            }
        });

        searchInput.addEventListener('input', function () {
            if (!activeState) return;
            activeState.query = searchInput.value || '';
            activeState.page = 1;
            renderActiveList();
        });

        prevBtn.addEventListener('click', function () {
            if (!activeState || activeState.page <= 1) return;
            activeState.page--;
            renderActiveList();
        });

        nextBtn.addEventListener('click', function () {
            if (!activeState) return;
            if (activeState.page < activeState.totalPages) {
                activeState.page++;
                renderActiveList();
            }
        });

        clearBtn.addEventListener('click', function () {
            if (!activeState) return;
            var st = activeState;
            if (st.multi) {
                st.selectedSet.clear();
                renderActiveList();
                return;
            }
            if (typeof st.onClear === 'function') {
                st.onClear();
            } else if (typeof st.onSelect === 'function') {
                st.onSelect(null);
            }
            dlg.close();
        });

        applyBtn.addEventListener('click', function () {
            if (!activeState || !activeState.multi) return;
            var st = activeState;
            var chosen = st.items.filter(function (it) {
                return st.selectedSet.has(String(it.value));
            });
            if (typeof st.onApply === 'function') {
                st.onApply(chosen);
            }
            dlg.close();
        });

        document.body.appendChild(dlg);
        return dlg;
    }

    function getFilteredItems(st) {
        var q = String(st.query || '').trim().toLowerCase();
        if (q === '') return st.items;
        return st.items.filter(function (it) {
            var hay = (
                String(it.label || '') + ' ' +
                String(it.sublabel || '') + ' ' +
                String(it.badge || '') + ' ' +
                String(it.group || '') + ' ' +
                String(it.searchText || '')
            ).toLowerCase();
            return hay.indexOf(q) !== -1;
        });
    }

    function updateMultiApplyLabel(st) {
        var applyBtn = document.getElementById(DIALOG_ID + '_apply');
        if (!applyBtn) return;
        applyBtn.textContent = 'Terapkan Pilihan (' + st.selectedSet.size + ')';
    }

    function renderActiveList() {
        var st = activeState;
        if (!st) return;

        var listBox = document.getElementById(DIALOG_ID + '_list');
        var infoEl = document.getElementById(DIALOG_ID + '_info');
        var pageLabel = document.getElementById(DIALOG_ID + '_page');
        var prevBtn = document.getElementById(DIALOG_ID + '_prev');
        var nextBtn = document.getElementById(DIALOG_ID + '_next');
        var dlg = document.getElementById(DIALOG_ID);

        var filtered = getFilteredItems(st);
        var total = filtered.length;
        var pageSize = Math.max(1, Number(st.pageSize || DEFAULT_PAGE_SIZE));
        var totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (st.page > totalPages) st.page = totalPages;
        if (st.page < 1) st.page = 1;
        st.totalPages = totalPages;

        var start = (st.page - 1) * pageSize;
        var slice = filtered.slice(start, start + pageSize);

        var frag = document.createDocumentFragment();
        if (slice.length === 0) {
            var emptyBox = el('div', 'rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-xs italic text-slate-500 dark:border-slate-700 dark:text-slate-400', st.emptyText || 'Tidak ada data yang cocok dengan pencarian.');
            frag.appendChild(emptyBox);
        } else {
            var ul = el('div', 'space-y-1.5');
            slice.forEach(function (it) {
                var valStr = String(it.value);
                var isSelected = st.multi
                    ? st.selectedSet.has(valStr)
                    : (st.selectedValue !== null && st.selectedValue !== undefined && String(st.selectedValue) === valStr);

                var rowBtn = el(
                    'button',
                    'flex w-full items-start justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus:ring-2 focus:ring-amber-500/40 ' +
                    (isSelected
                        ? 'border-amber-500 bg-amber-50/90 dark:border-amber-500 dark:bg-amber-500/15'
                        : 'border-slate-200 bg-white hover:border-amber-300 hover:bg-amber-50/40 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-amber-500/50 dark:hover:bg-slate-800')
                );
                rowBtn.type = 'button';

                var left = el('div', 'flex min-w-0 flex-1 items-start gap-2.5');
                if (st.multi) {
                    var cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.checked = isSelected;
                    cb.tabIndex = -1;
                    cb.className = 'pointer-events-none mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-amber-600';
                    left.appendChild(cb);
                }

                var textWrap = el('div', 'min-w-0 flex-1');
                var topLine = el('div', 'flex flex-wrap items-center gap-1.5');
                if (it.badge) {
                    var badgeCls = it.badgeClass || 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200';
                    topLine.appendChild(el('span', 'inline-flex shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold ' + badgeCls, it.badge));
                } else if (it.group) {
                    topLine.appendChild(el('span', 'inline-flex shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300', it.group));
                }
                topLine.appendChild(el('span', 'text-xs font-semibold text-slate-900 dark:text-slate-100', it.label || '-'));
                textWrap.appendChild(topLine);

                if (it.sublabel) {
                    textWrap.appendChild(el('div', 'mt-0.5 line-clamp-2 text-[11px] text-slate-500 dark:text-slate-400', it.sublabel));
                }
                left.appendChild(textWrap);
                rowBtn.appendChild(left);

                if (!st.multi) {
                    var rightBadge = isSelected
                        ? el('span', 'shrink-0 rounded-full bg-amber-600 px-2 py-0.5 text-[10px] font-bold text-white', 'Dipilih')
                        : el('span', 'shrink-0 text-[11px] font-semibold text-amber-700 dark:text-amber-400', 'Pilih');
                    rowBtn.appendChild(rightBadge);
                } else if (it.meta) {
                    rowBtn.appendChild(el('span', 'shrink-0 font-mono text-[10px] text-slate-500 dark:text-slate-400', it.meta));
                }

                rowBtn.addEventListener('click', function () {
                    if (st.multi) {
                        if (st.selectedSet.has(valStr)) {
                            st.selectedSet.delete(valStr);
                        } else {
                            st.selectedSet.add(valStr);
                        }
                        updateMultiApplyLabel(st);
                        renderActiveList();
                    } else {
                        if (typeof st.onSelect === 'function') {
                            st.onSelect(it);
                        }
                        if (dlg && dlg.open) dlg.close();
                    }
                });
                ul.appendChild(rowBtn);
            });
            frag.appendChild(ul);
        }

        listBox.replaceChildren(frag);
        var from = total === 0 ? 0 : start + 1;
        var to = Math.min(start + pageSize, total);
        infoEl.textContent = 'Menampilkan ' + from + '–' + to + ' dari ' + total + ' data';
        pageLabel.textContent = st.page + ' / ' + totalPages;
        prevBtn.disabled = st.page <= 1;
        nextBtn.disabled = st.page >= totalPages;

        if (st.multi) {
            updateMultiApplyLabel(st);
        }
    }

    function open(config) {
        var cfg = config || {};
        var dlg = ensureDialog();
        if (dlg.open) dlg.close();

        var items = Array.isArray(cfg.items) ? cfg.items.slice() : [];
        var multi = Boolean(cfg.multi);
        var selectedSet = new Set();
        if (multi && Array.isArray(cfg.selectedValues)) {
            cfg.selectedValues.forEach(function (v) { selectedSet.add(String(v)); });
        }

        activeState = {
            items: items,
            multi: multi,
            pageSize: Math.max(1, Number(cfg.pageSize || DEFAULT_PAGE_SIZE)),
            page: 1,
            totalPages: 1,
            query: '',
            selectedValue: cfg.selectedValue !== undefined ? cfg.selectedValue : null,
            selectedSet: selectedSet,
            emptyText: cfg.emptyText || 'Tidak ada data yang cocok dengan pencarian.',
            onSelect: cfg.onSelect || null,
            onApply: cfg.onApply || null,
            onClear: cfg.onClear || null,
            onClose: cfg.onClose || null,
        };

        document.getElementById(DIALOG_ID + '_title').textContent = cfg.title || 'Pilih Data';
        var sub = document.getElementById(DIALOG_ID + '_subtitle');
        sub.textContent = cfg.subtitle || (items.length + ' pilihan tersedia — gunakan pencarian & navigasi halaman.');

        var searchInput = document.getElementById(DIALOG_ID + '_search');
        searchInput.placeholder = cfg.placeholder || 'Ketik kata kunci pencarian...';
        searchInput.value = '';

        var clearBtn = document.getElementById(DIALOG_ID + '_clear');
        var showClear = Boolean(cfg.allowClear);
        clearBtn.classList.toggle('hidden', !showClear);
        clearBtn.textContent = cfg.clearLabel || (multi ? 'Bersihkan Semua' : 'Kosongkan / Manual');

        var applyBtn = document.getElementById(DIALOG_ID + '_apply');
        applyBtn.classList.toggle('hidden', !multi);

        renderActiveList();
        dlg.showModal();
        setTimeout(function () {
            try { searchInput.focus(); } catch (e) {}
        }, 0);
    }

    function readSelectItems(selectEl) {
        var items = [];
        var blankLabel = '';
        var hasBlank = false;
        var children = selectEl.children;

        function pushOption(opt, groupLabel) {
            if (opt.disabled) return;
            var val = opt.value;
            var txt = (opt.textContent || '').trim();
            if (val === '') {
                hasBlank = true;
                if (!blankLabel) blankLabel = txt;
                return;
            }
            var sub = opt.dataset.sublabel || '';
            var badge = opt.dataset.badge || groupLabel || '';
            items.push({
                value: val,
                label: txt,
                sublabel: sub,
                badge: badge,
                group: groupLabel || '',
                searchText: (opt.dataset.search || ''),
            });
        }

        for (var i = 0; i < children.length; i++) {
            var child = children[i];
            if (child.tagName === 'OPTGROUP') {
                var grp = child.label || '';
                for (var j = 0; j < child.children.length; j++) {
                    if (child.children[j].tagName === 'OPTION') {
                        pushOption(child.children[j], grp);
                    }
                }
            } else if (child.tagName === 'OPTION') {
                pushOption(child, '');
            }
        }
        return { items: items, hasBlank: hasBlank, blankLabel: blankLabel };
    }

    function findLabelTextForSelect(selectEl) {
        if (!selectEl.id) return '';
        var lbl = document.querySelector('label[for="' + selectEl.id.replace(/"/g, '\\"') + '"]');
        if (!lbl) return '';
        return (lbl.textContent || '').replace(/\*/g, '').trim();
    }

    var lastInvalidAt = 0;

    function syncTriggerLabel(selectEl, triggerBtn, labelSpan, countSpan) {
        var info = readSelectItems(selectEl);
        var selOpt = selectEl.options[selectEl.selectedIndex];
        var hasVal = selOpt && selOpt.value !== '';
        var txt = hasVal
            ? (selOpt.textContent || '').trim()
            : (selectEl.dataset.pickerEmpty || info.blankLabel || 'Pilih...');
        labelSpan.textContent = txt;
        labelSpan.className = 'min-w-0 flex-1 truncate text-left ' + (hasVal ? 'font-medium text-slate-900 dark:text-slate-100' : 'text-slate-500 dark:text-slate-400');
        countSpan.textContent = String(info.items.length);
        triggerBtn.disabled = Boolean(selectEl.disabled);
        triggerBtn.classList.toggle('opacity-60', Boolean(selectEl.disabled));
        triggerBtn.classList.toggle('cursor-not-allowed', Boolean(selectEl.disabled));
        if (hasVal) {
            triggerBtn.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/20');
            triggerBtn.classList.add('border-slate-300', 'dark:border-slate-700');
        }
    }

    function enhanceSelect(selectEl, opts) {
        if (!selectEl || selectEl.tagName !== 'SELECT') return null;
        if (selectEl.multiple) return null;
        if (selectEl.dataset.modalPicker === 'off') return null;

        var existing = enhancedSelects.get(selectEl);
        if (existing) {
            existing.refresh();
            return existing;
        }

        var cfg = opts || {};
        var force = cfg.force === true || selectEl.dataset.modalPicker === '1';
        var realCount = countRealOptions(selectEl);
        if (!force && realCount <= AUTO_THRESHOLD) {
            return null;
        }

        // Visually hide native <select> without letting w-full expand or triggering aria-hidden focus warnings
        var isFullWidth = selectEl.classList.contains('w-full');
        var isDtFilter = Boolean(selectEl.closest('.dt-pro-toolbar')) || selectEl.hasAttribute('data-dt-filter');
        var widthClasses = (isDtFilter || !isFullWidth)
            ? 'w-auto min-w-[120px] max-w-[180px]'
            : 'w-full';

        selectEl.classList.remove('w-full');
        selectEl.classList.add('sr-only');
        selectEl.style.position = 'absolute';
        selectEl.style.width = '1px';
        selectEl.style.height = '1px';
        selectEl.style.padding = '0';
        selectEl.style.margin = '-1px';
        selectEl.style.overflow = 'hidden';
        selectEl.style.clip = 'rect(0, 0, 0, 0)';
        selectEl.style.clipPath = 'inset(50%)';
        selectEl.style.whiteSpace = 'nowrap';
        selectEl.style.border = '0';
        selectEl.style.pointerEvents = 'none';
        selectEl.tabIndex = -1;
        selectEl.removeAttribute('aria-hidden');

        var triggerBtn = el(
            'button',
            'flex ' + widthClasses + (isDtFilter ? ' h-9 py-1.5' : ' py-2') + ' items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 transition hover:border-amber-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:border-amber-500/60'
        );
        triggerBtn.type = 'button';
        triggerBtn.setAttribute('aria-haspopup', 'dialog');
        triggerBtn.dataset.modalPickerTrigger = selectEl.id || selectEl.name || '1';

        var labelSpan = el('span', 'min-w-0 flex-1 truncate text-left', 'Pilih...');
        var rightMeta = el('span', 'inline-flex shrink-0 items-center gap-1.5');
        var countSpan = el('span', 'rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-500 tabular-nums dark:bg-slate-700 dark:text-slate-300', String(realCount));
        var iconSpan = el('span', 'text-slate-400', '▾');
        iconSpan.setAttribute('aria-hidden', 'true');
        rightMeta.appendChild(countSpan);
        rightMeta.appendChild(iconSpan);

        triggerBtn.appendChild(labelSpan);
        triggerBtn.appendChild(rightMeta);

        selectEl.insertAdjacentElement('afterend', triggerBtn);

        var refresh = function () {
            syncTriggerLabel(selectEl, triggerBtn, labelSpan, countSpan);
        };

        selectEl.addEventListener('invalid', function (ev) {
            ev.preventDefault();
            triggerBtn.classList.remove('border-slate-300', 'dark:border-slate-700');
            triggerBtn.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');

            var now = Date.now();
            if (now - lastInvalidAt < 250) {
                return;
            }
            lastInvalidAt = now;

            var fieldLabel = cfg.title || selectEl.dataset.pickerTitle || findLabelTextForSelect(selectEl) || 'kolom wajib';
            if (typeof triggerBtn.scrollIntoView === 'function') {
                triggerBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            triggerBtn.focus({ preventScroll: true });
            if (typeof window.showToast === 'function') {
                window.showToast('Silakan pilih ' + fieldLabel + ' terlebih dahulu.', 'warning', 'Pilihan Wajib');
            }
        });

        triggerBtn.addEventListener('click', function () {
            if (selectEl.disabled) return;
            var info = readSelectItems(selectEl);
            var title = cfg.title || selectEl.dataset.pickerTitle || findLabelTextForSelect(selectEl) || 'Pilih Opsi';
            var placeholder = cfg.placeholder || selectEl.dataset.pickerPlaceholder || ('Cari ' + title.toLowerCase() + '...');
            open({
                title: title,
                placeholder: placeholder,
                items: info.items,
                selectedValue: selectEl.value,
                allowClear: info.hasBlank && !selectEl.required,
                clearLabel: info.blankLabel || 'Kosongkan',
                pageSize: Number(selectEl.dataset.pickerPageSize || cfg.pageSize || DEFAULT_PAGE_SIZE),
                onSelect: function (item) {
                    selectEl.value = item ? String(item.value) : '';
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    refresh();
                },
                onClear: function () {
                    selectEl.value = '';
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    refresh();
                },
            });
        });

        selectEl.addEventListener('change', refresh);

        // If associated <label for="..."> is clicked, open the modal instead of focusing hidden select
        if (selectEl.id) {
            var lbl = document.querySelector('label[for="' + selectEl.id.replace(/"/g, '\\"') + '"]');
            if (lbl) {
                lbl.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    triggerBtn.click();
                });
            }
        }

        // Watch for dynamic option list or disabled attribute changes
        if (typeof MutationObserver === 'function') {
            var mo = new MutationObserver(refresh);
            mo.observe(selectEl, { childList: true, attributes: true, attributeFilter: ['disabled'] });
        }

        refresh();
        var api = { refresh: refresh, button: triggerBtn, select: selectEl };
        enhancedSelects.set(selectEl, api);
        return api;
    }

    function refresh(selectEl) {
        if (!selectEl) return;
        var entry = enhancedSelects.get(selectEl);
        if (entry) entry.refresh();
    }

    function enhanceAll(root) {
        var scope = root || document;
        var selects = scope.querySelectorAll('select');
        for (var i = 0; i < selects.length; i++) {
            enhanceSelect(selects[i]);
        }
    }

    window.ModalPicker = {
        open: open,
        enhanceSelect: enhanceSelect,
        enhanceAll: enhanceAll,
        refresh: refresh,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { enhanceAll(document); });
    } else {
        enhanceAll(document);
    }
})();
