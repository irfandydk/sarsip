/**
 * Arsip SPPD Selesai — Interactive file ordering (Sortable.js + Up/Down),
 * safe preview <dialog>, and metadata edit modal.
 * Zero native dialogs; safe DOM APIs only.
 */
(function (global) {
  'use strict';

  function refreshOrderBadges(listEl) {
    if (!listEl) return;
    const items = listEl.querySelectorAll('li[data-berkas-id]');
    items.forEach(function (li, idx) {
      const badge = li.querySelector('[data-order-badge]');
      if (badge) {
        badge.textContent = String(idx + 1);
      }
      const upBtn = li.querySelector('[data-move-up]');
      const downBtn = li.querySelector('[data-move-down]');
      if (upBtn) upBtn.disabled = idx === 0;
      if (downBtn) downBtn.disabled = idx === items.length - 1;
    });
  }

  function persistOrder(listEl) {
    const idSppd = listEl.getAttribute('data-sppd-id') || '';
    const url = listEl.getAttribute('data-reorder-url') || '';
    if (!idSppd || !url) return;

    const ids = Array.from(listEl.querySelectorAll('li[data-berkas-id]'))
      .map(function (li) { return li.getAttribute('data-berkas-id'); })
      .filter(Boolean);

    const formData = new FormData();
    formData.append('id_sppd', idSppd);
    formData.append('order', JSON.stringify(ids));

    global.apiFetch(url, { method: 'POST', body: formData })
      .then(function (resp) { return resp.json().catch(function () { return { ok: false }; }); })
      .then(function (data) {
        if (data && data.ok) {
          refreshOrderBadges(listEl);
          if (typeof global.showToast === 'function') {
            global.showToast(data.message || 'Urutan berkas tersimpan.', 'success');
          }
        } else if (typeof global.showToast === 'function') {
          global.showToast((data && data.message) || 'Gagal menyimpan urutan berkas.', 'error');
        }
      })
      .catch(function () {
        if (typeof global.showToast === 'function') {
          global.showToast('Koneksi gagal saat menyimpan urutan berkas.', 'error');
        }
      });
  }

  function bindArsipPage() {
    const tahunSelect = document.querySelector('select[data-auto-submit]');
    if (tahunSelect && tahunSelect.form) {
      tahunSelect.addEventListener('change', function () {
        tahunSelect.form.submit();
      });
    }

    const listEl = document.getElementById('sppdArsipSortableList');
    if (listEl) {
      refreshOrderBadges(listEl);

      if (typeof global.Sortable === 'function') {
        global.Sortable.create(listEl, {
          handle: '[data-drag-handle]',
          animation: 150,
          ghostClass: 'opacity-60',
          onEnd: function () {
            persistOrder(listEl);
          },
        });
      }

      listEl.addEventListener('click', function (e) {
        const target = e.target;
        if (!target || typeof target.closest !== 'function') return;

        const upBtn = target.closest('[data-move-up]');
        if (upBtn) {
          const item = upBtn.closest('li[data-berkas-id]');
          const prev = item ? item.previousElementSibling : null;
          if (item && prev) {
            listEl.insertBefore(item, prev);
            persistOrder(listEl);
          }
          return;
        }

        const downBtn = target.closest('[data-move-down]');
        if (downBtn) {
          const item = downBtn.closest('li[data-berkas-id]');
          const next = item ? item.nextElementSibling : null;
          if (item && next) {
            listEl.insertBefore(next, item);
            persistOrder(listEl);
          }
        }
      });
    }

    // Preview Modal (<dialog>)
    const previewDlg = document.getElementById('modalArsipPreview');
    const previewTitle = document.getElementById('previewArsipTitle');
    const previewBody = document.getElementById('previewArsipBody');
    const previewNewTab = document.getElementById('previewArsipNewTab');
    let previewOpener = null;

    if (previewDlg) {
      previewDlg.addEventListener('close', function () {
        if (previewBody) {
          previewBody.replaceChildren();
        }
        if (previewOpener && typeof previewOpener.focus === 'function') {
          previewOpener.focus();
        }
        previewOpener = null;
      });
    }

    document.addEventListener('click', function (e) {
      const target = e.target;
      if (!target || typeof target.closest !== 'function') return;

      const prevBtn = target.closest('[data-preview-url]');
      if (prevBtn && previewDlg && previewBody) {
        const url = prevBtn.getAttribute('data-preview-url') || '';
        const title = prevBtn.getAttribute('data-preview-title') || 'Pratinjau Berkas';
        const kind = prevBtn.getAttribute('data-preview-type') || 'pdf';
        if (!url) return;

        previewOpener = prevBtn;
        if (previewTitle) previewTitle.textContent = title;
        if (previewNewTab) previewNewTab.href = url;

        if (kind === 'image') {
          const img = document.createElement('img');
          img.src = url;
          img.alt = title;
          img.className = 'max-h-[75vh] max-w-full rounded-lg object-contain shadow';
          previewBody.replaceChildren(img);
        } else {
          const frame = document.createElement('iframe');
          frame.src = url;
          frame.title = title;
          frame.className = 'h-[75vh] w-full rounded-lg bg-white';
          previewBody.replaceChildren(frame);
        }
        previewDlg.showModal();
        return;
      }

      const editBtn = target.closest('[data-edit-meta]');
      if (editBtn) {
        const editDlg = document.getElementById('modalArsipEditMeta');
        if (!editDlg) return;
        document.getElementById('edit_id_berkas').value = editBtn.getAttribute('data-id-berkas') || '';
        document.getElementById('edit_id_sppd').value = editBtn.getAttribute('data-id-sppd') || '';
        document.getElementById('edit_jenis').value = editBtn.getAttribute('data-jenis') || 'lainnya';
        document.getElementById('edit_nomor').value = editBtn.getAttribute('data-nomor') || '';
        document.getElementById('edit_tgl').value = editBtn.getAttribute('data-tgl') || '';
        document.getElementById('edit_judul').value = editBtn.getAttribute('data-judul') || '';
        document.getElementById('edit_ket').value = editBtn.getAttribute('data-keterangan') || '';
        editDlg.showModal();
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindArsipPage);
  } else {
    bindArsipPage();
  }
})(window);
