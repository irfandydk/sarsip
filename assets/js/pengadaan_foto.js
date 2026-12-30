/**
 * E-SAR (sarsip) — Pengadaan LPP Photo Documentation Manager
 * Uses strict DOM node creation (textContent + createElement only).
 * Zero native browser dialogs (SweetAlert2 confirmAction + showToast).
 */
(function () {
  'use strict';

  const root = document.getElementById('pengadaanDetailRoot');
  const modal = document.getElementById('modalFotoLpp');
  if (!root || !modal) return;

  const apiListUrl = root.getAttribute('data-api-foto-list') || '';
  const apiUploadUrl = root.getAttribute('data-api-foto-upload') || '';
  const apiCaptionUrl = root.getAttribute('data-api-foto-caption') || '';
  const apiDeleteUrl = root.getAttribute('data-api-foto-delete') || '';

  const titleEl = document.getElementById('fotoModalTitle');
  const uploadForm = document.getElementById('fotoUploadForm');
  const fileInput = document.getElementById('fotoFile');
  const katSelect = document.getElementById('fotoKategori');
  const ketInput = document.getElementById('fotoKeterangan');
  const uploadBtn = document.getElementById('fotoUploadSubmit');
  const filterWrap = document.getElementById('fotoFilterTabs');
  const grid = document.getElementById('fotoGridContainer');
  const emptyState = document.getElementById('fotoEmptyState');

  const KAT_LABELS = {
    sebelum: 'Sebelum (0%)',
    pelaksanaan: 'Pelaksanaan (50%)',
    sesudah: 'Sesudah (100%)',
  };

  let state = {
    idKontrak: 0,
    kodeLaporan: 'LPP',
    locked: false,
    filter: 'all',
    items: [],
  };

  function toast(msg, type, title) {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, type || 'info', title || '');
    }
  }

  function clearNode(node) {
    while (node && node.firstChild) {
      node.removeChild(node.firstChild);
    }
  }

  function syncRowBadge(kode, count) {
    document.querySelectorAll('[data-foto-count-badge]').forEach(function (el) {
      if (el.getAttribute('data-foto-count-badge') === kode) {
        el.textContent = String(count);
      }
    });
  }

  function syncFilterButtons() {
    if (!filterWrap) return;
    filterWrap.querySelectorAll('[data-foto-filter]').forEach(function (btn) {
      const active = btn.getAttribute('data-foto-filter') === state.filter;
      btn.classList.toggle('bg-emerald-700', active);
      btn.classList.toggle('text-white', active);
      btn.classList.toggle('border', !active);
      btn.classList.toggle('border-slate-200', !active);
      btn.classList.toggle('bg-white', !active);
      btn.classList.toggle('text-slate-600', !active);
      btn.classList.toggle('dark:border-slate-700', !active);
      btn.classList.toggle('dark:bg-slate-800', !active);
      btn.classList.toggle('dark:text-slate-300', !active);
    });
  }

  function buildPhotoCard(item) {
    const card = document.createElement('div');
    card.className = 'surface-card flex flex-col overflow-hidden p-0';

    const imgWrap = document.createElement('div');
    imgWrap.className = 'relative aspect-[4/3] bg-slate-100 dark:bg-slate-800';

    const img = document.createElement('img');
    img.src = String(item.url || '');
    img.alt = String(item.keterangan || KAT_LABELS[item.kategori] || 'Foto dokumentasi');
    img.className = 'h-full w-full object-contain';
    img.loading = 'lazy';
    imgWrap.appendChild(img);

    const badge = document.createElement('span');
    badge.className = 'absolute left-2 top-2 rounded-full bg-slate-900/75 px-2 py-0.5 text-[10px] font-bold text-white';
    badge.textContent = KAT_LABELS[item.kategori] || String(item.kategori || '');
    imgWrap.appendChild(badge);
    card.appendChild(imgWrap);

    const body = document.createElement('div');
    body.className = 'flex flex-1 flex-col gap-2 p-3';

    const capInput = document.createElement('input');
    capInput.type = 'text';
    capInput.maxLength = 255;
    capInput.value = String(item.keterangan || '');
    capInput.placeholder = 'Keterangan foto...';
    capInput.disabled = state.locked;
    capInput.className = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';
    body.appendChild(capInput);

    if (!state.locked) {
      const actions = document.createElement('div');
      actions.className = 'flex items-center justify-between gap-2';

      const saveBtn = document.createElement('button');
      saveBtn.type = 'button';
      saveBtn.textContent = 'Simpan Keterangan';
      saveBtn.className = 'tbl-btn-sky';
      saveBtn.addEventListener('click', function () {
        saveBtn.disabled = true;
        window.apiFetch(apiCaptionUrl, {
          method: 'POST',
          body: {
            id_foto: Number(item.id_foto),
            keterangan: capInput.value,
          },
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data && data.ok) {
              item.keterangan = capInput.value;
              toast(data.message || 'Keterangan disimpan.', 'success');
            } else {
              toast((data && data.message) || 'Gagal menyimpan keterangan.', 'error');
            }
          })
          .catch(function () {
            toast('Terjadi kesalahan jaringan saat menyimpan keterangan.', 'error');
          })
          .finally(function () {
            saveBtn.disabled = false;
          });
      });

      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.textContent = 'Hapus';
      delBtn.className = 'tbl-btn-danger';
      delBtn.addEventListener('click', function () {
        const confirmPromise = typeof window.confirmAction === 'function'
          ? window.confirmAction({
              title: 'Hapus Foto Dokumentasi',
              text: 'Hapus foto ini dari lampiran ' + state.kodeLaporan + '?',
              confirmText: 'Ya, Hapus',
              isDanger: true,
            })
          : Promise.resolve(false);

        confirmPromise.then(function (ok) {
          if (!ok) return;
          delBtn.disabled = true;
          window.apiFetch(apiDeleteUrl, {
            method: 'POST',
            body: { id_foto: Number(item.id_foto) },
          })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (data && data.ok) {
                state.items = state.items.filter(function (x) {
                  return Number(x.id_foto) !== Number(item.id_foto);
                });
                syncRowBadge(state.kodeLaporan, typeof data.count === 'number' ? data.count : state.items.length);
                renderGrid();
                toast(data.message || 'Foto dihapus.', 'success');
              } else {
                toast((data && data.message) || 'Gagal menghapus foto.', 'error');
              }
            })
            .catch(function () {
              toast('Terjadi kesalahan jaringan saat menghapus foto.', 'error');
            })
            .finally(function () {
              delBtn.disabled = false;
            });
        });
      });

      actions.appendChild(saveBtn);
      actions.appendChild(delBtn);
      body.appendChild(actions);
    }

    card.appendChild(body);
    return card;
  }

  function renderGrid() {
    if (!grid || !emptyState) return;
    clearNode(grid);
    syncFilterButtons();

    const filtered = state.filter === 'all'
      ? state.items
      : state.items.filter(function (it) { return it.kategori === state.filter; });

    if (filtered.length === 0) {
      emptyState.classList.remove('hidden');
      return;
    }

    emptyState.classList.add('hidden');
    filtered.forEach(function (item) {
      grid.appendChild(buildPhotoCard(item));
    });
  }

  function loadPhotos() {
    if (!apiListUrl || !grid) return;
    const sep = apiListUrl.indexOf('?') >= 0 ? '&' : '?';
    const url = apiListUrl + sep
      + 'id_kontrak=' + encodeURIComponent(String(state.idKontrak))
      + '&kode_laporan=' + encodeURIComponent(state.kodeLaporan);

    clearNode(grid);
    if (emptyState) emptyState.classList.add('hidden');

    window.apiFetch(url, { method: 'GET' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.ok) {
          state.items = Array.isArray(data.items) ? data.items : [];
          syncRowBadge(state.kodeLaporan, state.items.length);
          renderGrid();
        } else {
          toast((data && data.message) || 'Gagal memuat foto dokumentasi.', 'error');
        }
      })
      .catch(function () {
        toast('Gagal terhubung ke server saat memuat foto.', 'error');
      });
  }

  if (filterWrap) {
    filterWrap.addEventListener('click', function (ev) {
      const btn = ev.target instanceof Element ? ev.target.closest('[data-foto-filter]') : null;
      if (!btn) return;
      state.filter = btn.getAttribute('data-foto-filter') || 'all';
      renderGrid();
    });
  }

  if (uploadForm) {
    uploadForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (state.locked) return;
      if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        toast('Pilih berkas foto terlebih dahulu.', 'warning');
        return;
      }

      const fd = new FormData();
      fd.append('id_kontrak', String(state.idKontrak));
      fd.append('kode_laporan', state.kodeLaporan);
      fd.append('kategori', katSelect ? katSelect.value : 'sebelum');
      fd.append('keterangan', ketInput ? ketInput.value : '');
      fd.append('foto', fileInput.files[0]);

      if (uploadBtn) uploadBtn.disabled = true;
      window.apiFetch(apiUploadUrl, {
        method: 'POST',
        body: fd,
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.ok && data.item) {
            state.items.push(data.item);
            syncRowBadge(state.kodeLaporan, typeof data.count === 'number' ? data.count : state.items.length);
            if (fileInput) fileInput.value = '';
            if (ketInput) ketInput.value = '';
            renderGrid();
            toast(data.message || 'Foto diunggah.', 'success');
          } else {
            toast((data && data.message) || 'Gagal mengunggah foto.', 'error');
          }
        })
        .catch(function () {
          toast('Terjadi kesalahan saat mengunggah foto.', 'error');
        })
        .finally(function () {
          if (uploadBtn) uploadBtn.disabled = false;
        });
    });
  }

  document.addEventListener('click', function (ev) {
    const btn = ev.target instanceof Element ? ev.target.closest('[data-foto-btn]') : null;
    if (!btn) return;
    ev.preventDefault();

    state.idKontrak = Number(btn.getAttribute('data-id-kontrak') || '0');
    state.kodeLaporan = btn.getAttribute('data-kode-laporan') || 'LPP';
    state.locked = btn.getAttribute('data-locked') === '1';
    state.filter = 'all';

    if (titleEl) titleEl.textContent = 'Foto Dokumentasi — ' + state.kodeLaporan;
    if (uploadForm) uploadForm.classList.toggle('hidden', state.locked);

    loadPhotos();
    if (typeof modal.showModal === 'function') {
      if (!modal.open) modal.showModal();
    } else {
      modal.setAttribute('open', '');
    }
  });

  modal.addEventListener('click', function (ev) {
    if (ev.target === modal) {
      modal.close();
    }
  });
})();
