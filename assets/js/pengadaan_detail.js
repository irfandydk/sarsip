/**
 * E-SAR (sarsip) — Pengadaan Contract Detail Controls
 * - Accessible tabs (Dokumen, Riwayat Arsip, Rincian Item & Termin)
 * - Word-Canvas preview modal + direct PDF download via postMessage iframe
 * - Download dropdown (PDF / Word .docx)
 * - Alokasikan / Edit Nomor modal with unused penomoran_surat loader & ModalPicker (>10)
 * - Unggah PDF Sah modal
 * - Bulk ZIP modal (docx / arsip)
 * Safe DOM APIs only. Zero native browser dialogs.
 */
(function () {
  'use strict';

  const root = document.getElementById('pengadaanDetailRoot');
  if (!root) return;

  const apiUnusedUrl = root.getAttribute('data-api-unused') || '';
  const previewModal = document.getElementById('modalPengadaanDocPreview');
  const previewFrame = document.getElementById('pgDocPreviewFrame');
  const previewTitle = document.getElementById('pgDocPreviewTitle');
  const previewEdit = document.getElementById('pgDocPreviewEdit');
  const previewDocx = document.getElementById('pgDocPreviewDocx');
  let previewIndex = -1;

  function previewButtons() {
    return Array.from(document.querySelectorAll('[data-pg-preview-btn]'));
  }

  function showPreviewIndex(idx) {
    const list = previewButtons();
    if (!list.length) return;
    previewIndex = ((idx % list.length) + list.length) % list.length;
    const btn = list[previewIndex];
    if (previewTitle) previewTitle.textContent = btn.getAttribute('data-preview-title') || 'Pratinjau Dokumen';
    if (previewEdit) previewEdit.setAttribute('href', btn.getAttribute('data-edit-url') || '#');
    if (previewDocx) previewDocx.setAttribute('href', btn.getAttribute('data-docx-url') || '#');
    if (previewFrame) previewFrame.setAttribute('src', btn.getAttribute('data-preview-url') || 'about:blank');
  }

  const alokModal = document.getElementById('modalAlokasiNomor');
  const alokForm = document.getElementById('formAlokasiNomor');
  const alokKode = document.getElementById('alok_kode');
  const alokSubtitle = document.getElementById('alok_subtitle');
  const alokTanggal = document.getElementById('alok_tanggal');
  const alokCustomNomor = document.getElementById('alok_custom_nomor');
  const alokExistingWrap = document.getElementById('alok_existing_wrap');
  const alokManualWrap = document.getElementById('alok_manual_wrap');
  const alokExistingSelect = document.getElementById('alok_existing_id');
  const alokExistingSelected = document.getElementById('alok_existing_selected');
  const alokOpenPicker = document.getElementById('alok_open_picker');

  const upPdfModal = document.getElementById('modalUploadPdf');
  const upPdfKode = document.getElementById('up_pdf_kode');
  const upPdfTitle = document.getElementById('up_pdf_title');
  const upPdfSubtitle = document.getElementById('up_pdf_subtitle');
  const upPdfReplaceNote = document.getElementById('up_pdf_replace_note');
  const upPdfFile = document.getElementById('up_pdf_file');
  const upPdfAlasan = document.getElementById('up_pdf_alasan');

  const zipModal = document.getElementById('modalBulkZip');
  const zipForm = document.getElementById('formBulkZip');
  const btnOpenBulkZip = document.getElementById('btnOpenBulkZip');
  const zipSelectAll = document.getElementById('zipSelectAll');
  const zipClearAll = document.getElementById('zipClearAll');

  let activeMenuWrap = null;
  let unusedItems = [];
  let pdfFrame = null;
  let pdfTimer = null;
  let pdfBusy = false;

  function toast(message, type, title) {
    if (typeof window.showToast === 'function') {
      window.showToast(message, type || 'info', title || '');
    }
  }

  function showModal(dlg) {
    if (!dlg) return;
    if (typeof dlg.showModal === 'function') {
      if (!dlg.open) dlg.showModal();
    } else {
      dlg.setAttribute('open', '');
    }
  }

  function closeAllMenus() {
    if (!activeMenuWrap) return;
    document.querySelectorAll('[data-pg-dl-wrap]').forEach(function (wrap) {
      const btn = wrap.querySelector('[data-pg-dl-toggle]');
      const menu = wrap.querySelector('[data-pg-dl-menu]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
      if (menu) {
        menu.classList.add('hidden');
        menu.style.left = '';
        menu.style.top = '';
      }
    });
    activeMenuWrap = null;
  }

  function positionMenu(toggle, menu) {
    const rect = toggle.getBoundingClientRect();
    const gap = 4;
    const margin = 8;
    menu.classList.remove('hidden');
    const menuW = menu.offsetWidth || 176;
    const menuH = menu.offsetHeight || 80;

    let left = rect.right - menuW;
    if (left < margin) left = margin;
    if (left + menuW > window.innerWidth - margin) {
      left = Math.max(margin, window.innerWidth - menuW - margin);
    }

    const spaceBelow = window.innerHeight - rect.bottom - gap - margin;
    const spaceAbove = rect.top - gap - margin;
    let top;
    if (spaceBelow < menuH && spaceAbove > spaceBelow) {
      top = Math.max(margin, rect.top - gap - menuH);
    } else {
      top = Math.min(rect.bottom + gap, Math.max(margin, window.innerHeight - menuH - margin));
    }

    menu.style.left = Math.round(left) + 'px';
    menu.style.top = Math.round(top) + 'px';
  }

  // Tabs
  function switchTab(name) {
    document.querySelectorAll('[data-pg-tab]').forEach(function (btn) {
      const active = btn.getAttribute('data-pg-tab') === name;
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
      btn.classList.toggle('border-emerald-700', active);
      btn.classList.toggle('text-emerald-700', active);
      btn.classList.toggle('dark:border-emerald-400', active);
      btn.classList.toggle('dark:text-emerald-300', active);
      btn.classList.toggle('font-bold', active);
      btn.classList.toggle('border-transparent', !active);
      btn.classList.toggle('text-slate-600', !active);
      btn.classList.toggle('dark:text-slate-400', !active);
      btn.classList.toggle('font-semibold', !active);
    });
    document.querySelectorAll('[data-pg-panel]').forEach(function (panel) {
      panel.classList.toggle('hidden', panel.getAttribute('data-pg-panel') !== name);
    });
  }

  document.querySelectorAll('[data-pg-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-pg-tab') || 'dokumen');
    });
  });

  // Alokasi Nomor helpers
  function currentNomorMode() {
    if (!alokForm) return 'auto';
    const checked = alokForm.querySelector('input[name="nomor_mode"]:checked');
    return checked ? checked.value : 'auto';
  }

  function syncAlokMode() {
    const mode = currentNomorMode();
    if (alokExistingWrap) alokExistingWrap.classList.toggle('hidden', mode !== 'existing');
    if (alokManualWrap) alokManualWrap.classList.toggle('hidden', mode !== 'manual');
    if (alokCustomNomor) alokCustomNomor.required = (mode === 'manual');
  }

  function clearChildren(node) {
    while (node && node.firstChild) {
      node.removeChild(node.firstChild);
    }
  }

  function renderUnusedOptions(items) {
    unusedItems = Array.isArray(items) ? items : [];
    if (!alokExistingSelect) return;
    clearChildren(alokExistingSelect);

    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = unusedItems.length > 0
      ? '-- Pilih nomor belum terpakai (' + unusedItems.length + ') --'
      : '-- Tidak ada nomor belum terpakai --';
    alokExistingSelect.appendChild(placeholder);

    unusedItems.forEach(function (item) {
      const opt = document.createElement('option');
      opt.value = String(item.id_penomoran || '');
      opt.textContent = String(item.nomor_surat || '') + ' (' + String(item.tanggal || '-') + ')';
      alokExistingSelect.appendChild(opt);
    });

    if (alokExistingSelected) {
      alokExistingSelected.textContent = '';
      alokExistingSelected.classList.add('hidden');
    }

    const usePicker = unusedItems.length > 10 && window.ModalPicker && typeof window.ModalPicker.open === 'function';
    if (alokOpenPicker) {
      alokOpenPicker.classList.toggle('hidden', !usePicker);
    }
  }

  function openUnusedPicker() {
    if (!window.ModalPicker || typeof window.ModalPicker.open !== 'function') return;
    const items = unusedItems.map(function (it) {
      return {
        value: String(it.id_penomoran || ''),
        label: String(it.nomor_surat || ''),
        sublabel: String(it.tanggal || '-') + (it.perihal ? ' — ' + String(it.perihal) : ''),
      };
    });
    window.ModalPicker.open({
      title: 'Pilih Nomor Surat Belum Terpakai',
      placeholder: 'Cari nomor surat atau perihal...',
      items: items,
      selectedValue: alokExistingSelect ? alokExistingSelect.value : '',
      allowClear: true,
      onSelect: function (chosen) {
        if (!alokExistingSelect) return;
        alokExistingSelect.value = chosen ? String(chosen.value) : '';
        if (alokExistingSelected) {
          if (chosen) {
            alokExistingSelected.textContent = 'Dipilih: ' + chosen.label;
            alokExistingSelected.classList.remove('hidden');
          } else {
            alokExistingSelected.textContent = '';
            alokExistingSelected.classList.add('hidden');
          }
        }
      },
    });
  }

  let unusedReqSeq = 0;

  function loadUnusedNumbers(kode) {
    if (!apiUnusedUrl || !alokExistingSelect) return;
    const reqId = ++unusedReqSeq;
    clearChildren(alokExistingSelect);
    const loadingOpt = document.createElement('option');
    loadingOpt.value = '';
    loadingOpt.textContent = 'Memuat daftar nomor...';
    alokExistingSelect.appendChild(loadingOpt);
    if (alokOpenPicker) alokOpenPicker.classList.add('hidden');

    const sep = apiUnusedUrl.indexOf('?') >= 0 ? '&' : '?';
    const url = apiUnusedUrl + sep + 'kode_dokumen=' + encodeURIComponent(kode);
    window.apiFetch(url, { method: 'GET' })
      .then(function (resp) { return resp.json(); })
      .then(function (data) {
        if (reqId !== unusedReqSeq) return;
        if (data && data.ok) {
          renderUnusedOptions(data.items || []);
        } else {
          renderUnusedOptions([]);
        }
      })
      .catch(function () {
        if (reqId !== unusedReqSeq) return;
        renderUnusedOptions([]);
        toast('Gagal memuat daftar nomor belum terpakai.', 'warning');
      });
  }

  if (alokForm) {
    alokForm.querySelectorAll('input[name="nomor_mode"]').forEach(function (radio) {
      radio.addEventListener('change', syncAlokMode);
    });
    alokForm.addEventListener('submit', function (ev) {
      const mode = currentNomorMode();
      if (mode === 'existing' && (!alokExistingSelect || !alokExistingSelect.value)) {
        ev.preventDefault();
        toast('Pilih nomor surat belum terpakai terlebih dahulu.', 'warning', 'Pilihan Wajib');
        return;
      }
      if (mode === 'manual' && (!alokCustomNomor || alokCustomNomor.value.trim() === '')) {
        ev.preventDefault();
        toast('Masukkan nomor dokumen manual terlebih dahulu.', 'warning', 'Kolom Wajib');
      }
    });
  }

  if (alokOpenPicker) {
    alokOpenPicker.addEventListener('click', openUnusedPicker);
  }

  if (alokExistingSelect) {
    alokExistingSelect.addEventListener('change', function () {
      if (!alokExistingSelected) return;
      const opt = alokExistingSelect.options[alokExistingSelect.selectedIndex];
      if (alokExistingSelect.value && opt) {
        alokExistingSelected.textContent = 'Dipilih: ' + opt.textContent;
        alokExistingSelected.classList.remove('hidden');
      } else {
        alokExistingSelected.textContent = '';
        alokExistingSelected.classList.add('hidden');
      }
    });
  }

  // Bulk ZIP modal
  function syncZipMode() {
    if (!zipForm) return;
    const checked = zipForm.querySelector('input[name="mode"]:checked');
    const mode = checked ? checked.value : 'docx';
    zipForm.querySelectorAll('[data-zip-item]').forEach(function (lbl) {
      const hasPdf = lbl.getAttribute('data-has-pdf') === '1';
      const cb = lbl.querySelector('input[type="checkbox"]');
      if (mode === 'arsip') {
        lbl.classList.toggle('opacity-45', !hasPdf);
        if (cb) {
          cb.disabled = !hasPdf;
          if (!hasPdf) cb.checked = false;
        }
      } else {
        lbl.classList.remove('opacity-45');
        if (cb) cb.disabled = false;
      }
    });
  }

  if (btnOpenBulkZip && zipModal) {
    btnOpenBulkZip.addEventListener('click', function () {
      syncZipMode();
      showModal(zipModal);
    });
  }
  if (zipForm) {
    zipForm.querySelectorAll('input[name="mode"]').forEach(function (radio) {
      radio.addEventListener('change', syncZipMode);
    });
    zipForm.addEventListener('submit', function (ev) {
      const checkedCount = zipForm.querySelectorAll('input[name="kode_dokumen[]"]:checked:not(:disabled)').length;
      if (checkedCount === 0) {
        ev.preventDefault();
        toast('Pilih minimal satu dokumen untuk dikemas ke ZIP.', 'warning', 'Tidak Ada Pilihan');
      }
    });
  }
  if (zipSelectAll && zipForm) {
    zipSelectAll.addEventListener('click', function () {
      zipForm.querySelectorAll('input[name="kode_dokumen[]"]:not(:disabled)').forEach(function (cb) {
        cb.checked = true;
      });
    });
  }
  if (zipClearAll && zipForm) {
    zipClearAll.addEventListener('click', function () {
      zipForm.querySelectorAll('input[name="kode_dokumen[]"]').forEach(function (cb) {
        cb.checked = false;
      });
    });
  }

  // Global delegated click actions
  document.addEventListener('click', function (ev) {
    const target = ev.target instanceof Element ? ev.target : null;
    if (!target) return;

    const dlToggle = target.closest('[data-pg-dl-toggle]');
    if (dlToggle) {
      ev.preventDefault();
      const wrap = dlToggle.closest('[data-pg-dl-wrap]');
      const menu = wrap ? wrap.querySelector('[data-pg-dl-menu]') : null;
      if (!wrap || !menu) return;
      const wasOpen = !menu.classList.contains('hidden');
      closeAllMenus();
      if (!wasOpen) {
        positionMenu(dlToggle, menu);
        dlToggle.setAttribute('aria-expanded', 'true');
        activeMenuWrap = wrap;
      }
      return;
    }

    const previewBtn = target.closest('[data-pg-preview-btn]');
    if (previewBtn && previewModal && previewFrame) {
      ev.preventDefault();
      closeAllMenus();
      previewIndex = previewButtons().indexOf(previewBtn);
      showPreviewIndex(previewIndex < 0 ? 0 : previewIndex);
      showModal(previewModal);
      return;
    }

    const pdfBtn = target.closest('[data-pg-dl-pdf]');
    if (pdfBtn) {
      ev.preventDefault();
      closeAllMenus();
      triggerDirectPdf(pdfBtn.getAttribute('data-pdf-url') || '', pdfBtn.getAttribute('data-doc-title') || 'Dokumen');
      return;
    }

    const alokBtn = target.closest('[data-alokasi-btn]');
    if (alokBtn && alokModal && alokForm) {
      ev.preventDefault();
      const kode = alokBtn.getAttribute('data-kode') || '';
      const nama = alokBtn.getAttribute('data-nama') || '';
      const jenis = alokBtn.getAttribute('data-jenis') || '';
      const nomor = alokBtn.getAttribute('data-nomor') || '';
      const tanggal = alokBtn.getAttribute('data-tanggal') || '';
      if (alokKode) alokKode.value = kode;
      if (alokSubtitle) alokSubtitle.textContent = kode + ' — ' + nama + (jenis ? ' (' + jenis + ')' : '');
      if (alokTanggal) alokTanggal.value = tanggal;
      if (alokCustomNomor) alokCustomNomor.value = nomor;
      const autoRadio = alokForm.querySelector('input[name="nomor_mode"][value="auto"]');
      if (autoRadio) autoRadio.checked = true;
      syncAlokMode();
      loadUnusedNumbers(kode);
      showModal(alokModal);
      return;
    }

    const upBtn = target.closest('[data-upload-pdf-btn]');
    if (upBtn && upPdfModal) {
      ev.preventDefault();
      const kode = upBtn.getAttribute('data-kode') || '';
      const nama = upBtn.getAttribute('data-nama') || '';
      const hasPdf = upBtn.getAttribute('data-has-pdf') === '1';
      if (upPdfKode) upPdfKode.value = kode;
      if (upPdfTitle) upPdfTitle.textContent = hasPdf ? 'Ganti PDF Sah' : 'Unggah PDF Sah';
      if (upPdfSubtitle) upPdfSubtitle.textContent = kode + ' — ' + nama;
      if (upPdfReplaceNote) upPdfReplaceNote.classList.toggle('hidden', !hasPdf);
      if (upPdfFile) upPdfFile.value = '';
      if (upPdfAlasan) upPdfAlasan.value = '';
      showModal(upPdfModal);
      return;
    }

    if (target.closest('[data-pg-dl-menu] a')) {
      closeAllMenus();
      return;
    }

    if (activeMenuWrap && !activeMenuWrap.contains(target)) {
      closeAllMenus();
    }
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && activeMenuWrap) {
      closeAllMenus();
    }
  });

  window.addEventListener('scroll', function () {
    if (activeMenuWrap) closeAllMenus();
  }, true);

  window.addEventListener('resize', function () {
    if (activeMenuWrap) closeAllMenus();
  });

  // Backdrop click close for dialogs
  [previewModal, alokModal, upPdfModal, zipModal].forEach(function (dlg) {
    if (!dlg) return;
    dlg.addEventListener('click', function (ev) {
      if (ev.target === dlg) {
        dlg.close();
      }
    });
  });

  if (previewModal && previewFrame) {
    previewModal.addEventListener('close', function () {
      previewFrame.setAttribute('src', 'about:blank');
    });
  }

  // Off-screen iframe PDF generator
  function ensurePdfFrame() {
    if (pdfFrame && document.body.contains(pdfFrame)) {
      return pdfFrame;
    }
    const iframe = document.createElement('iframe');
    iframe.setAttribute('aria-hidden', 'true');
    iframe.setAttribute('tabindex', '-1');
    iframe.setAttribute('title', 'Generator PDF Pengadaan');
    iframe.style.position = 'fixed';
    iframe.style.left = '-12000px';
    iframe.style.top = '0';
    iframe.style.width = '1120px';
    iframe.style.height = '900px';
    iframe.style.opacity = '0';
    iframe.style.pointerEvents = 'none';
    iframe.style.border = '0';
    document.body.appendChild(iframe);
    pdfFrame = iframe;
    return iframe;
  }

  function finishPdfJob() {
    pdfBusy = false;
    if (pdfTimer) {
      clearTimeout(pdfTimer);
      pdfTimer = null;
    }
    if (pdfFrame) {
      pdfFrame.setAttribute('src', 'about:blank');
    }
  }

  function triggerDirectPdf(pdfUrl, docTitle) {
    if (!pdfUrl) {
      toast('Tautan unduh PDF tidak tersedia.', 'error');
      return;
    }
    if (pdfBusy) {
      toast('Masih memproses PDF sebelumnya. Mohon tunggu sebentar.', 'info', 'Memproses PDF');
      return;
    }
    pdfBusy = true;
    toast('Menyiapkan PDF "' + docTitle + '"...', 'info', 'Unduh PDF');
    const iframe = ensurePdfFrame();
    iframe.setAttribute('src', pdfUrl);
    if (pdfTimer) clearTimeout(pdfTimer);
    pdfTimer = setTimeout(function () {
      if (pdfBusy) {
        finishPdfJob();
        toast('Pembuatan PDF membutuhkan waktu terlalu lama. Gunakan tombol Pratinjau atau Edit Canvas.', 'warning', 'Timeout PDF');
      }
    }, 25000);
  }

  window.addEventListener('message', function (ev) {
    if (ev.origin !== window.location.origin) return;
    const data = ev.data;
    if (!data || typeof data !== 'object' || data.type !== 'esar_pdf_done') return;
    finishPdfJob();
    if (data.ok) {
      toast(data.message || 'Berkas PDF berhasil diunduh.', 'success', 'PDF Siap');
    } else {
      toast(data.message || 'Gagal mengunduh berkas PDF.', 'error', 'Gagal PDF');
    }
  });

  // Narrow view: phase filter chips untuk daftar dokumen.
  document.querySelectorAll('[data-phase-chip]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      const val = chip.getAttribute('data-phase-chip') || 'Semua';
      document.querySelectorAll('[data-phase-chip]').forEach(function (c) {
        const active = c === chip;
        c.className = 'rounded-full border px-2.5 py-1 text-[11px] font-semibold transition ' + (active
          ? 'border-emerald-700 bg-emerald-700 text-white'
          : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800');
      });
      document.querySelectorAll('[data-row-fase]').forEach(function (tr) {
        const show = val === 'Semua' || (tr.getAttribute('data-row-fase') || '') === val;
        tr.classList.toggle('hidden', !show);
      });
    });
  });

  // Navigasi Prev/Next di modal pratinjau dokumen.
  const previewPrevBtn = document.getElementById('pgDocPreviewPrev');
  const previewNextBtn = document.getElementById('pgDocPreviewNext');
  if (previewPrevBtn) {
    previewPrevBtn.addEventListener('click', function () {
      const list = previewButtons();
      if (!list.length) return;
      showPreviewIndex(previewIndex <= 0 ? list.length - 1 : previewIndex - 1);
    });
  }
  if (previewNextBtn) {
    previewNextBtn.addEventListener('click', function () {
      const list = previewButtons();
      if (!list.length) return;
      showPreviewIndex(previewIndex + 1);
    });
  }


  // Batch upload PDF: pratinjau pencocokan nama berkas ke kode dokumen.
  const batchModal = document.getElementById('modalBatchUploadPdf');
  const batchBtn = document.getElementById('btnBatchUploadPdf');
  const batchInput = document.getElementById('batchPdfFiles');
  const batchRows = document.getElementById('batchPdfRows');
  const batchTpl = document.getElementById('batchKodeTemplate');
  function autoMatchKode(name) {
    const opts = batchTpl ? Array.from(batchTpl.options) : [];
    let base = String(name || '').replace(/\.[^.]+$/, '').toUpperCase().trim();
    base = base.replace(/^\d+[\s_-]+/, '').replace(/[\s-]+/g, '_');
    const values = opts.map(function (o) { return o.value.toUpperCase(); });
    if (values.indexOf(base) !== -1) return base;
    const pref = values.find(function (v) { return v.startsWith(base + '_'); });
    return pref || '';
  }
  if (batchBtn && batchModal) {
    batchBtn.addEventListener('click', function () { showModal(batchModal); });
    if (batchInput && batchRows && batchTpl) {
      batchInput.addEventListener('change', function () {
        while (batchRows.firstChild) { batchRows.removeChild(batchRows.firstChild); }
        const files = Array.from(batchInput.files || []);
        if (!files.length) {
          const tr = document.createElement('tr');
          const tdEmpty = document.createElement('td');
          tdEmpty.colSpan = 2;
          tdEmpty.className = 'px-3 py-4 text-center text-slate-500 dark:text-slate-400';
          tdEmpty.textContent = 'Belum ada berkas dipilih.';
          tr.appendChild(tdEmpty);
          batchRows.appendChild(tr);
          return;
        }
        files.forEach(function (file, idx) {
          const tr = document.createElement('tr');
          const tdName = document.createElement('td');
          tdName.className = 'px-3 py-2 font-mono text-[11px]';
          tdName.textContent = file.name;
          const tdSel = document.createElement('td');
          tdSel.className = 'px-3 py-2';
          const sel = document.createElement('select');
          sel.name = 'kode_dokumen[]';
          sel.className = 'w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-800';
          Array.from(batchTpl.options).forEach(function (opt) {
            const o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.textContent;
            sel.appendChild(o);
          });
          const matched = autoMatchKode(file.name);
          if (matched) sel.value = matched;
          tdSel.appendChild(sel);
          tr.appendChild(tdName);
          tr.appendChild(tdSel);
          batchRows.appendChild(tr);
        });
      });
    }
  }

  // Bulk delete nomor dokumen
  const bulkNomorForm = document.getElementById('formBulkDeleteNomor');
  if (bulkNomorForm) {
    const bulkChecks = function () {
      return Array.from(document.querySelectorAll('.pg-bulk-nomor-check'));
    };
    const bulkCountEl = document.getElementById('bulkHapusNomorCount');
    const bulkBtn = document.getElementById('btnBulkHapusNomor');
    const bulkAll = document.getElementById('pgBulkNomorSelectAll');
    const syncBulkNomor = function () {
      const checks = bulkChecks();
      const checked = checks.filter(function (cb) { return cb.checked; });
      if (bulkCountEl) bulkCountEl.textContent = checked.length + ' dokumen dipilih';
      if (bulkBtn) bulkBtn.disabled = checked.length === 0;
      if (bulkAll) {
        bulkAll.checked = checks.length > 0 && checked.length === checks.length;
        bulkAll.indeterminate = checked.length > 0 && checked.length < checks.length;
      }
    };
    document.addEventListener('change', function (ev) {
      const target = ev.target;
      if (!target) return;
      if (target.classList && target.classList.contains('pg-bulk-nomor-check')) {
        syncBulkNomor();
      }
    });
    if (bulkAll) {
      bulkAll.addEventListener('change', function () {
        const checked = bulkAll.checked;
        bulkChecks().forEach(function (cb) { cb.checked = checked; });
        syncBulkNomor();
      });
    }
    syncBulkNomor();
  }

})();
