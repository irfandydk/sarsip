/**
 * E-SAR (sarsip) — SPPD Detail Interactive Controls
 * - Preview modal (<dialog> + read-only iframe)
 * - Accessible Unduh dropdown menu (PDF / Word .docx)
 * - Direct PDF download via off-screen iframe using html2pdf + same-origin postMessage
 * Uses safe DOM methods only (no markup injection or native browser dialogs).
 */
(function () {
  'use strict';

  const modal = document.getElementById('modalSppdDocPreview');
  const frame = document.getElementById('sppdDocPreviewFrame');
  const titleEl = document.getElementById('sppdDocPreviewTitle');
  const editLink = document.getElementById('sppdDocPreviewEdit');
  const docxLink = document.getElementById('sppdDocPreviewDocx');

  let activeMenuWrap = null;
  let pdfFrame = null;
  let pdfTimer = null;
  let pdfBusy = false;

  function toast(message, type, title) {
    if (typeof window.showToast === 'function') {
      window.showToast(message, type || 'info', title || '');
    }
  }

  function closeAllMenus() {
    document.querySelectorAll('[data-doc-dl-wrap]').forEach(function (wrap) {
      const btn = wrap.querySelector('[data-doc-dl-toggle]');
      const menu = wrap.querySelector('[data-doc-dl-menu]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
      if (menu) menu.classList.add('hidden');
    });
    activeMenuWrap = null;
  }

  document.addEventListener('click', function (ev) {
    const target = ev.target instanceof Element ? ev.target : null;
    if (!target) return;

    const toggle = target.closest('[data-doc-dl-toggle]');
    if (toggle) {
      ev.preventDefault();
      const wrap = toggle.closest('[data-doc-dl-wrap]');
      const menu = wrap ? wrap.querySelector('[data-doc-dl-menu]') : null;
      if (!wrap || !menu) return;
      const wasOpen = !menu.classList.contains('hidden');
      closeAllMenus();
      if (!wasOpen) {
        menu.classList.remove('hidden');
        toggle.setAttribute('aria-expanded', 'true');
        activeMenuWrap = wrap;
      }
      return;
    }

    const previewBtn = target.closest('[data-doc-preview-btn]');
    if (previewBtn && modal && frame) {
      ev.preventDefault();
      closeAllMenus();
      const url = previewBtn.getAttribute('data-preview-url') || '';
      const docTitle = previewBtn.getAttribute('data-preview-title') || 'Pratinjau Dokumen';
      const editUrl = previewBtn.getAttribute('data-edit-url') || '#';
      const dlDocxUrl = previewBtn.getAttribute('data-docx-url') || '#';
      if (titleEl) titleEl.textContent = docTitle;
      if (editLink) editLink.setAttribute('href', editUrl);
      if (docxLink) docxLink.setAttribute('href', dlDocxUrl);
      frame.setAttribute('src', url);
      if (typeof modal.showModal === 'function') {
        modal.showModal();
      } else {
        modal.setAttribute('open', '');
      }
      return;
    }

    const pdfBtn = target.closest('[data-doc-dl-pdf]');
    if (pdfBtn) {
      closeAllMenus();
      if (pdfBtn.tagName === 'A' && pdfBtn.getAttribute('href')) {
        return;
      }
      ev.preventDefault();
      triggerDirectPdf(
        pdfBtn.getAttribute('data-pdf-url') || '',
        pdfBtn.getAttribute('data-doc-title') || 'Dokumen'
      );
      return;
    }

    const menuLink = target.closest('[data-doc-dl-menu] a');
    if (menuLink) {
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

  function clearPreviewModal() {
    if (frame) {
      frame.setAttribute('src', 'about:blank');
    }
  }

  if (modal) {
    modal.addEventListener('close', clearPreviewModal);
    modal.addEventListener('click', function (ev) {
      if (ev.target === modal) {
        modal.close();
      }
    });
    modal.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        modal.close();
      });
    });
  }

  function ensurePdfFrame() {
    if (pdfFrame && document.body.contains(pdfFrame)) {
      return pdfFrame;
    }
    const iframe = document.createElement('iframe');
    iframe.setAttribute('aria-hidden', 'true');
    iframe.setAttribute('tabindex', '-1');
    iframe.setAttribute('title', 'Generator PDF');
    // Real layout box required so html2canvas renders A4 sheets accurately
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
        toast('Pembuatan PDF membutuhkan waktu terlalu lama. Gunakan Pratinjau atau Edit Canvas untuk mengunduh PDF.', 'warning', 'Timeout PDF');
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
})();
