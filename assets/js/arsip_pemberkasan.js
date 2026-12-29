/**
 * E-SAR (sarsip) Pemberkasan, JRA Recommendation & Async Modal Pickers
 * - Exposes window.SarsipModals (Klasifikasi, Berkas, Pegawai minimal pickers)
 * - Live JRA PED-1/2020 recommendation loader
 * - Live Uraian Informasi Arsip formatter matching JraRetentionService
 * - Double confirmation handler for [data-double-confirm] forms (purge PDF fisik)
 *
 * Strictly safe DOM APIs (createElement/textContent/replaceChildren), zero native dialogs, zero external CDNs.
 */
(function (global) {
  'use strict';

  const OFFICIAL_GROUPS = [
    ['PR', 'PERENCANAAN'],
    ['KS', 'KERJASAMA'],
    ['KU', 'KEUANGAN'],
    ['PL', 'PERLENGKAPAN'],
    ['ADM', 'ADMINISTRASI'],
    ['HM', 'HUMAS'],
    ['HK', 'HUKUM'],
    ['KP', 'KEPEGAWAIAN'],
    ['DL', 'PENDIDIKAN DAN PELATIHAN'],
    ['OT', 'ORGANISASI DAN TATA LAKSANA'],
    ['PS', 'PENGAWASAN'],
    ['DI', 'DATA DAN INFORMASI'],
    ['OPS', 'OPERASI'],
    ['KSG', 'KESIAPSIAGAAN'],
    ['KOM', 'SISTEM KOMUNIKASI'],
    ['SP', 'SARANA DAN PRASARANA'],
    ['BNG', 'BINA TENAGA'],
    ['BNP', 'BINA POTENSI'],
  ];

  const BULAN_INDO = [
    '',
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
  ];

  const NASIB_LABELS = {
    musnah: 'Musnah',
    permanen: 'Permanen',
    dinilai_kembali: 'Dinilai Kembali',
    berkas_perseorangan: 'Berkas Perseorangan',
  };

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  function buildUrl(base, params) {
    const qs = new URLSearchParams();
    Object.keys(params || {}).forEach(function (k) {
      const v = params[k];
      if (v !== undefined && v !== null && String(v) !== '') {
        qs.set(k, String(v));
      }
    });
    const str = qs.toString();
    if (!str) return base;
    return base + (base.indexOf('?') === -1 ? '?' : '&') + str;
  }

  function apiGetJson(url) {
    const fetcher = typeof global.apiFetch === 'function' ? global.apiFetch : fetch;
    return fetcher(url, { method: 'GET' }).then(function (resp) {
      if (!resp.ok) {
        throw new Error('Gagal memuat data (HTTP ' + resp.status + ').');
      }
      return resp.json();
    });
  }

  function formatDateIndo(ymd) {
    const s = String(ymd || '').trim();
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
    if (!m) return s || '-';
    const day = parseInt(m[3], 10);
    const month = parseInt(m[2], 10);
    const year = m[1];
    if (month < 1 || month > 12 || day < 1 || day > 31) return s;
    return day + ' ' + BULAN_INDO[month] + ' ' + year;
  }

  function formatUraianInformasi(docData) {
    const d = docData || {};
    const unitKerja = String(d.unitKerja || '').trim() || 'Kantor Pencarian dan Pertolongan Kelas A Kendari';
    const kategori = String(d.kategori || 'Naskah Dinas').trim() || 'Naskah Dinas';
    const asal = String(d.asalSurat || '').trim();
    const tujuan = String(d.tujuanSurat || '').trim();
    const nomor = String(d.nomorSurat || '').trim() || '-';
    const tglIndo = formatDateIndo(d.tglSurat || '');
    const judul = String(d.judul || '').trim() || '-';

    if (kategori.toLowerCase() === 'surat masuk') {
      return 'Surat Masuk dari ' + (asal || '-') + ' kepada ' + (tujuan || ('Kepala ' + unitKerja)) +
        ' Nomor: ' + nomor + ' Tanggal ' + tglIndo + ' hal ' + judul;
    }
    if (kategori.toLowerCase() === 'surat perintah') {
      return 'Surat Perintah ' + (asal || ('Kepala ' + unitKerja)) + ' kepada ' + (tujuan || '-') +
        ' Nomor: ' + nomor + ' Tanggal ' + tglIndo + ' hal ' + judul;
    }
    return kategori + ' dari ' + (asal || ('Kepala ' + unitKerja)) + ' kepada ' + (tujuan || '-') +
      ' Nomor: ' + nomor + ' Tanggal ' + tglIndo + ' hal ' + judul;
  }

  function fetchJraRecommendation(apiUrl, params) {
    const url = buildUrl(apiUrl, {
      kode_klasifikasi: params && params.kodeKlasifikasi ? params.kodeKlasifikasi : '',
      kategori: params && params.kategori ? params.kategori : '',
      tgl_surat: params && params.tglSurat ? params.tglSurat : '',
    });
    return apiGetJson(url);
  }

  function ensureAsyncDialog(id) {
    const existing = document.getElementById(id);
    if (existing) return existing;

    const dlg = el(
      'dialog',
      'w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    dlg.id = id;
    dlg.addEventListener('click', function (ev) {
      if (ev.target === dlg) {
        ev.stopPropagation();
        dlg.close();
      }
    });
    document.body.appendChild(dlg);
    return dlg;
  }

  function createDialogShell(dlg, titleText, subtitleText) {
    const wrap = el('div', 'flex max-h-[85vh] flex-col');

    const header = el('div', 'flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800');
    const titleBox = el('div', 'min-w-0');
    titleBox.appendChild(el('h3', 'truncate text-sm font-bold text-slate-900 dark:text-white', titleText));
    if (subtitleText) {
      titleBox.appendChild(el('p', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', subtitleText));
    }

    const closeBtn = el(
      'button',
      'shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200',
      '×'
    );
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Tutup dialog');
    closeBtn.addEventListener('click', function () {
      dlg.close();
    });
    header.appendChild(titleBox);
    header.appendChild(closeBtn);
    wrap.appendChild(header);

    const toolbar = el('div', 'flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40');
    wrap.appendChild(toolbar);

    const listBox = el('div', 'min-h-[220px] flex-1 space-y-1.5 overflow-y-auto px-5 py-3');
    wrap.appendChild(listBox);

    const footer = el('div', 'flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40');
    const infoEl = el('span', 'text-[11px] text-slate-500 tabular-nums dark:text-slate-400', '');
    const pager = el('div', 'flex items-center gap-1.5');
    const prevBtn = el(
      'button',
      'rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
      'Sebelumnya'
    );
    prevBtn.type = 'button';
    const pageEl = el('span', 'px-1 font-mono text-[11px] font-semibold text-slate-600 tabular-nums dark:text-slate-300', '1 / 1');
    const nextBtn = el(
      'button',
      'rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
      'Berikutnya'
    );
    nextBtn.type = 'button';
    pager.appendChild(prevBtn);
    pager.appendChild(pageEl);
    pager.appendChild(nextBtn);
    footer.appendChild(infoEl);
    footer.appendChild(pager);
    wrap.appendChild(footer);

    dlg.replaceChildren(wrap);
    return { toolbar, listBox, infoEl, prevBtn, pageEl, nextBtn };
  }

  function renderStatusMessage(listBox, text) {
    listBox.replaceChildren(
      el(
        'div',
        'rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400',
        text
      )
    );
  }

  function openKlasifikasiPicker(opts) {
    const cfg = opts || {};
    const apiUrl = cfg.apiUrl || '?api=klasifikasi_search';
    const dlg = ensureAsyncDialog('sarsip-modal-klasifikasi');
    const ui = createDialogShell(
      dlg,
      cfg.title || 'Pilih Kode Klasifikasi Arsip',
      'Cari kode atau uraian, lalu saring menurut 18 grup primer PED-1/2020.'
    );

    const searchInput = el(
      'input',
      'min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    searchInput.type = 'search';
    searchInput.placeholder = 'Cari kode atau nama klasifikasi...';

    const grupSelect = el(
      'select',
      'rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-800 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    grupSelect.setAttribute('data-modal-picker', 'off');
    const allOpt = el('option', '', 'Semua Grup');
    allOpt.value = '';
    grupSelect.appendChild(allOpt);
    const groups = Array.isArray(cfg.groups) && cfg.groups.length > 0 ? cfg.groups : OFFICIAL_GROUPS;
    groups.forEach(function (g) {
      const code = Array.isArray(g) ? g[0] : g.code;
      const label = Array.isArray(g) ? g[1] : g.label;
      const opt = el('option', '', code + ' — ' + label);
      opt.value = code;
      grupSelect.appendChild(opt);
    });
    if (cfg.initialGrup) {
      grupSelect.value = String(cfg.initialGrup).toUpperCase();
    }

    const goBtn = el('button', 'btn-role px-3 py-2 text-xs', 'Cari');
    goBtn.type = 'button';

    ui.toolbar.appendChild(grupSelect);
    ui.toolbar.appendChild(searchInput);
    ui.toolbar.appendChild(goBtn);

    if (cfg.allowClear) {
      const clrBtn = el(
        'button',
        'rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
        'Kosongkan'
      );
      clrBtn.type = 'button';
      clrBtn.addEventListener('click', function () {
        if (typeof cfg.onSelect === 'function') cfg.onSelect(null);
        dlg.close();
      });
      ui.toolbar.appendChild(clrBtn);
    }

    let state = { page: 1, totalPages: 1 };
    let timer = null;

    function load(page) {
      state.page = Math.max(1, page);
      renderStatusMessage(ui.listBox, 'Memuat kode klasifikasi...');
      const url = buildUrl(apiUrl, {
        q: searchInput.value.trim(),
        grup: grupSelect.value,
        page: state.page,
        per_page: 10,
      });
      apiGetJson(url)
        .then(function (data) {
          const items = Array.isArray(data && data.items) ? data.items : [];
          const total = Number((data && data.total) || 0);
          const totalPages = Math.max(1, Number((data && data.total_pages) || Math.ceil(total / 10) || 1));
          state.totalPages = totalPages;
          ui.pageEl.textContent = state.page + ' / ' + totalPages;
          ui.infoEl.textContent = 'Total ' + total + ' kode klasifikasi';
          ui.prevBtn.disabled = state.page <= 1;
          ui.nextBtn.disabled = state.page >= totalPages;

          if (items.length === 0) {
            renderStatusMessage(ui.listBox, 'Tidak ada kode klasifikasi yang cocok.');
            return;
          }

          const frag = document.createDocumentFragment();
          items.forEach(function (it) {
            const isSel = cfg.selectedKode && String(cfg.selectedKode).toUpperCase() === String(it.kode || '').toUpperCase();
            const btn = el(
              'button',
              'flex w-full items-start justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-left transition ' +
                (isSel
                  ? 'border-role-primary bg-role-soft'
                  : 'border-slate-200 bg-white hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800')
            );
            btn.type = 'button';

            const left = el('div', 'min-w-0 flex-1');
            const top = el('div', 'flex flex-wrap items-center gap-1.5');
            top.appendChild(
              el('span', 'rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-800 dark:bg-slate-700 dark:text-slate-100', it.kode || '-')
            );
            top.appendChild(el('span', 'text-xs font-semibold text-slate-900 dark:text-white', it.nama || '-'));
            left.appendChild(top);
            if (it.deskripsi) {
              left.appendChild(el('div', 'mt-0.5 line-clamp-2 text-[11px] text-slate-500 dark:text-slate-400', it.deskripsi));
            }
            btn.appendChild(left);
            btn.appendChild(el('span', 'shrink-0 text-[11px] font-semibold text-role-primary', isSel ? 'Dipilih' : 'Pilih'));

            btn.addEventListener('click', function () {
              if (typeof cfg.onSelect === 'function') cfg.onSelect(it);
              dlg.close();
            });
            frag.appendChild(btn);
          });
          ui.listBox.replaceChildren(frag);
        })
        .catch(function (err) {
          ui.infoEl.textContent = '';
          ui.prevBtn.disabled = true;
          ui.nextBtn.disabled = true;
          renderStatusMessage(ui.listBox, err && err.message ? err.message : 'Gagal memuat data.');
        });
    }

    goBtn.addEventListener('click', function () { load(1); });
    grupSelect.addEventListener('change', function () { load(1); });
    searchInput.addEventListener('input', function () {
      if (timer) clearTimeout(timer);
      timer = setTimeout(function () { load(1); }, 240);
    });
    ui.prevBtn.addEventListener('click', function () {
      if (state.page > 1) load(state.page - 1);
    });
    ui.nextBtn.addEventListener('click', function () {
      if (state.page < state.totalPages) load(state.page + 1);
    });

    dlg.showModal();
    load(1);
    setTimeout(function () {
      try { searchInput.focus(); } catch (e) {}
    }, 0);
  }

  function openBerkasPicker(opts) {
    const cfg = opts || {};
    const apiUrl = cfg.apiUrl || '?api=berkas_search';
    const excludeId = cfg.excludeId ? parseInt(String(cfg.excludeId), 10) : 0;
    const dlg = ensureAsyncDialog('sarsip-modal-berkas');
    const ui = createDialogShell(
      dlg,
      cfg.title || 'Pilih Berkas Arsip',
      'Gunakan filter tahun, grup primer, atau lepas filter untuk mencari seluruh berkas.'
    );

    const searchInput = el(
      'input',
      'min-w-[160px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    searchInput.type = 'search';
    searchInput.placeholder = 'Cari judul berkas, kode klasifikasi, atau nomor...';

    const tahunInput = el(
      'input',
      'w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-2 font-mono text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    tahunInput.type = 'number';
    tahunInput.placeholder = 'Tahun';
    tahunInput.value = cfg.tahun ? String(cfg.tahun) : '';

    const kodeInput = el(
      'input',
      'w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-2 font-mono text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    kodeInput.type = 'text';
    kodeInput.placeholder = 'Kode klas.';
    kodeInput.value = cfg.kodeKlasifikasi ? String(cfg.kodeKlasifikasi) : '';

    const resetFilterBtn = el(
      'button',
      'rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
      'Lepas Filter'
    );
    resetFilterBtn.type = 'button';

    const goBtn = el('button', 'btn-role px-3 py-2 text-xs', 'Cari');
    goBtn.type = 'button';

    ui.toolbar.appendChild(tahunInput);
    ui.toolbar.appendChild(kodeInput);
    ui.toolbar.appendChild(searchInput);
    ui.toolbar.appendChild(goBtn);
    ui.toolbar.appendChild(resetFilterBtn);

    let state = { page: 1, totalPages: 1 };
    let timer = null;

    function load(page) {
      state.page = Math.max(1, page);
      renderStatusMessage(ui.listBox, 'Memuat daftar berkas...');
      const url = buildUrl(apiUrl, {
        q: searchInput.value.trim(),
        tahun: tahunInput.value.trim(),
        kode_klasifikasi: kodeInput.value.trim(),
        status_group: cfg.statusGroup || '',
        page: state.page,
        per_page: 10,
      });
      apiGetJson(url)
        .then(function (data) {
          const rawItems = Array.isArray(data && data.items) ? data.items : [];
          const items = excludeId > 0
            ? rawItems.filter(function (it) { return Number(it.id_berkas) !== excludeId; })
            : rawItems;
          const total = Number((data && data.total) || 0);
          const totalPages = Math.max(1, Number((data && data.total_pages) || Math.ceil(total / 10) || 1));
          state.totalPages = totalPages;
          ui.pageEl.textContent = state.page + ' / ' + totalPages;
          ui.infoEl.textContent = 'Total ' + total + ' berkas';
          ui.prevBtn.disabled = state.page <= 1;
          ui.nextBtn.disabled = state.page >= totalPages;

          if (items.length === 0) {
            renderStatusMessage(ui.listBox, 'Tidak ada berkas yang cocok. Coba klik "Lepas Filter".');
            return;
          }

          const frag = document.createDocumentFragment();
          items.forEach(function (it) {
            const isSel = cfg.selectedId && Number(cfg.selectedId) === Number(it.id_berkas);
            const btn = el(
              'button',
              'flex w-full items-start justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-left transition ' +
                (isSel
                  ? 'border-role-primary bg-role-soft'
                  : 'border-slate-200 bg-white hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800')
            );
            btn.type = 'button';

            const left = el('div', 'min-w-0 flex-1');
            const badgeText = ((it.grup_primer || 'LAIN') + ' #' + (it.no_berkas || '?') + (it.tahun_berkas ? ' (' + it.tahun_berkas + ')' : '')).trim();
            const top = el('div', 'flex flex-wrap items-center gap-1.5');
            top.appendChild(
              el('span', 'rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-800 dark:bg-slate-700 dark:text-slate-100', badgeText)
            );
            top.appendChild(el('span', 'text-xs font-semibold text-slate-900 dark:text-white', it.judul_berkas || '-'));
            left.appendChild(top);

            const meta = [];
            if (it.kode_klasifikasi) meta.push(it.kode_klasifikasi);
            meta.push((it.jumlah_item || 0) + ' item');
            if (it.skkaad) meta.push('SKKAAD: ' + it.skkaad);
            if (it.status_berkas) meta.push(it.status_berkas === 'tertutup' ? 'Tertutup' : 'Terbuka');
            if (it.status_penyusutan) meta.push(it.status_penyusutan);
            left.appendChild(el('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', meta.join(' • ')));

            btn.appendChild(left);
            btn.appendChild(el('span', 'shrink-0 text-[11px] font-semibold text-role-primary', isSel ? 'Dipilih' : 'Pilih'));
            btn.addEventListener('click', function () {
              if (typeof cfg.onSelect === 'function') cfg.onSelect(it);
              dlg.close();
            });
            frag.appendChild(btn);
          });
          ui.listBox.replaceChildren(frag);
        })
        .catch(function (err) {
          ui.infoEl.textContent = '';
          ui.prevBtn.disabled = true;
          ui.nextBtn.disabled = true;
          renderStatusMessage(ui.listBox, err && err.message ? err.message : 'Gagal memuat berkas.');
        });
    }

    goBtn.addEventListener('click', function () { load(1); });
    resetFilterBtn.addEventListener('click', function () {
      tahunInput.value = '';
      kodeInput.value = '';
      searchInput.value = '';
      load(1);
    });
    searchInput.addEventListener('input', function () {
      if (timer) clearTimeout(timer);
      timer = setTimeout(function () { load(1); }, 240);
    });
    ui.prevBtn.addEventListener('click', function () {
      if (state.page > 1) load(state.page - 1);
    });
    ui.nextBtn.addEventListener('click', function () {
      if (state.page < state.totalPages) load(state.page + 1);
    });

    dlg.showModal();
    load(1);
    setTimeout(function () {
      try { searchInput.focus(); } catch (e) {}
    }, 0);
  }

  function openPegawaiPicker(opts) {
    const cfg = opts || {};
    const apiUrl = cfg.apiUrl || '?api=pegawai_search_arsip';
    const dlg = ensureAsyncDialog('sarsip-modal-pegawai');
    const ui = createDialogShell(
      dlg,
      cfg.title || 'Pilih Pegawai',
      'Pencarian data pegawai minimal (tanpa informasi sensitif).'
    );

    const searchInput = el(
      'input',
      'min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100'
    );
    searchInput.type = 'search';
    searchInput.placeholder = 'Cari nama, NIP, jabatan, atau unit...';

    const goBtn = el('button', 'btn-role px-3 py-2 text-xs', 'Cari');
    goBtn.type = 'button';

    ui.toolbar.appendChild(searchInput);
    ui.toolbar.appendChild(goBtn);

    let state = { page: 1, totalPages: 1 };
    let timer = null;

    function load(page) {
      state.page = Math.max(1, page);
      renderStatusMessage(ui.listBox, 'Memuat data pegawai...');
      const url = buildUrl(apiUrl, {
        q: searchInput.value.trim(),
        page: state.page,
        per_page: 10,
      });
      apiGetJson(url)
        .then(function (data) {
          const items = Array.isArray(data && data.items) ? data.items : [];
          const total = Number((data && data.total) || 0);
          const totalPages = Math.max(1, Number((data && data.total_pages) || Math.ceil(total / 10) || 1));
          state.totalPages = totalPages;
          ui.pageEl.textContent = state.page + ' / ' + totalPages;
          ui.infoEl.textContent = 'Total ' + total + ' pegawai';
          ui.prevBtn.disabled = state.page <= 1;
          ui.nextBtn.disabled = state.page >= totalPages;

          if (items.length === 0) {
            renderStatusMessage(ui.listBox, 'Tidak ada pegawai yang cocok.');
            return;
          }

          const frag = document.createDocumentFragment();
          items.forEach(function (it) {
            const btn = el(
              'button',
              'flex w-full items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-role-primary hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800'
            );
            btn.type = 'button';
            const left = el('div', 'min-w-0 flex-1');
            left.appendChild(el('div', 'text-xs font-bold text-slate-900 dark:text-white', it.nama_lengkap || '-'));
            const meta = [];
            if (it.nip) meta.push('NIP ' + it.nip);
            if (it.pangkat_golongan) meta.push(it.pangkat_golongan);
            if (it.jabatan) meta.push(it.jabatan);
            if (it.unit_kerja) meta.push(it.unit_kerja);
            left.appendChild(el('div', 'mt-0.5 text-[11px] text-slate-500 dark:text-slate-400', meta.join(' • ') || '-'));
            btn.appendChild(left);
            btn.appendChild(el('span', 'shrink-0 text-[11px] font-semibold text-role-primary', 'Pilih'));
            btn.addEventListener('click', function () {
              if (typeof cfg.onSelect === 'function') cfg.onSelect(it);
              dlg.close();
            });
            frag.appendChild(btn);
          });
          ui.listBox.replaceChildren(frag);
        })
        .catch(function (err) {
          ui.infoEl.textContent = '';
          ui.prevBtn.disabled = true;
          ui.nextBtn.disabled = true;
          renderStatusMessage(ui.listBox, err && err.message ? err.message : 'Gagal memuat pegawai.');
        });
    }

    goBtn.addEventListener('click', function () { load(1); });
    searchInput.addEventListener('input', function () {
      if (timer) clearTimeout(timer);
      timer = setTimeout(function () { load(1); }, 240);
    });
    ui.prevBtn.addEventListener('click', function () {
      if (state.page > 1) load(state.page - 1);
    });
    ui.nextBtn.addEventListener('click', function () {
      if (state.page < state.totalPages) load(state.page + 1);
    });

    dlg.showModal();
    load(1);
    setTimeout(function () {
      try { searchInput.focus(); } catch (e) {}
    }, 0);
  }

  function renderJraCard(cardEl, data, currentIdJra, onChooseRule) {
    if (!cardEl) return;
    const candidates = Array.isArray(data && data.candidates) ? data.candidates : [];
    const def = data && data.default ? data.default : null;

    if (candidates.length === 0 || !def) {
      cardEl.replaceChildren(
        el('div', 'text-xs text-slate-500 dark:text-slate-400', 'Belum ada seri JRA PED-1/2020 yang cocok untuk kode klasifikasi ini. Anda dapat memilih masa retensi manual.')
      );
      if (typeof onChooseRule === 'function') onChooseRule(null, null);
      return;
    }

    let selectedRule = def;
    if (currentIdJra) {
      const found = candidates.find(function (c) { return Number(c.id_jra) === Number(currentIdJra); });
      if (found) selectedRule = found;
    }

    const wrap = el('div', 'space-y-2');
    const head = el('div', 'flex flex-wrap items-center justify-between gap-2');
    head.appendChild(el('span', 'text-xs font-bold text-slate-900 dark:text-white', 'Rekomendasi JRA PED-1/2020'));
    head.appendChild(
      el('span', 'rounded bg-blue-100 px-2 py-0.5 font-mono text-[10px] font-bold text-blue-800 dark:bg-blue-500/20 dark:text-blue-200', selectedRule.kode_seri || '-')
    );
    wrap.appendChild(head);

    if (candidates.length > 1) {
      const selWrap = el('div', '');
      const lbl = el('label', 'mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300', 'Tersedia ' + candidates.length + ' seri JRA — pilih aturan yang sesuai:');
      const sel = el(
        'select',
        'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-role-primary focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100'
      );
      sel.setAttribute('data-modal-picker', 'off');
      candidates.forEach(function (c) {
        const text = (c.kode_seri || '-') + ' — ' + (c.nama_seri || '') + (c.sub_seri ? ' (' + c.sub_seri + ')' : '');
        const opt = el('option', '', text);
        opt.value = String(c.id_jra);
        if (Number(c.id_jra) === Number(selectedRule.id_jra)) opt.selected = true;
        sel.appendChild(opt);
      });
      sel.addEventListener('change', function () {
        const chosen = candidates.find(function (c) { return String(c.id_jra) === sel.value; }) || def;
        renderJraCard(cardEl, data, chosen.id_jra, onChooseRule);
      });
      selWrap.appendChild(lbl);
      selWrap.appendChild(sel);
      wrap.appendChild(selWrap);
    } else {
      const labelText = (selectedRule.nama_seri || '-') + (selectedRule.sub_seri ? ' — ' + selectedRule.sub_seri : '');
      wrap.appendChild(el('div', 'text-xs font-medium text-slate-800 dark:text-slate-100', labelText));
    }

    const grid = el('div', 'grid grid-cols-2 gap-2 pt-1 sm:grid-cols-4');
    const pills = [
      ['Masa Aktif', selectedRule.retensi_aktif_teks || (selectedRule.retensi_aktif_tahun + ' Tahun')],
      ['Masa Inaktif', selectedRule.retensi_inaktif_teks || (selectedRule.retensi_inaktif_tahun + ' Tahun')],
      ['Nasib Akhir', NASIB_LABELS[selectedRule.nasib_akhir] || selectedRule.nasib_akhir || '-'],
      ['SKKAAD Default', selectedRule.skkaad_default || 'Biasa'],
    ];
    pills.forEach(function (pair) {
      const box = el('div', 'rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-900');
      box.appendChild(el('div', 'text-[10px] font-medium text-slate-500 dark:text-slate-400', pair[0]));
      box.appendChild(el('div', 'text-[11px] font-semibold text-slate-900 dark:text-white', pair[1]));
      grid.appendChild(box);
    });
    wrap.appendChild(grid);

    if (selectedRule.keterangan_jra) {
      wrap.appendChild(el('div', 'text-[11px] italic text-slate-500 dark:text-slate-400', 'Catatan: ' + selectedRule.keterangan_jra));
    }

    cardEl.replaceChildren(wrap);
    if (typeof onChooseRule === 'function') {
      onChooseRule(selectedRule, data.dates || null);
    }
  }

  function bindDoubleConfirmForms() {
    document.addEventListener('submit', function (e) {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (form.getAttribute('data-double-confirm') !== '1') return;
      if (form.dataset.doubleConfirmed === '1') return;

      e.preventDefault();
      e.stopImmediatePropagation();
      const firstMsg = form.getAttribute('data-confirm-step1') || 'Hapus permanen berkas PDF fisik dari server?';
      const secondMsg = form.getAttribute('data-confirm-step2') || 'KONFIRMASI KEDUA: Berkas PDF fisik tidak dapat dipulihkan setelah dihapus. Jejak metadata arsip tetap disimpan. Lanjutkan?';
      if (typeof global.confirmAction !== 'function') return;

      global.confirmAction({
        title: form.getAttribute('data-confirm-title') || 'Hapus Permanen PDF Fisik (1/2)',
        text: firstMsg,
        confirmText: 'Lanjut ke Konfirmasi Akhir',
        isDanger: true,
      }).then(function (ok1) {
        if (!ok1) return;
        return global.confirmAction({
          title: 'Konfirmasi Akhir (2/2)',
          text: secondMsg,
          confirmText: 'Ya, Hapus PDF Permanen',
          isDanger: true,
        });
      }).then(function (ok2) {
        if (ok2) {
          form.dataset.doubleConfirmed = '1';
          form.dataset.confirmAccepted = '1';
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    }, true);
  }

  function bindDeclarativePickers() {
    document.addEventListener('click', function (e) {
      const klasBtn = e.target && e.target.closest ? e.target.closest('[data-open-klas-picker]') : null;
      if (klasBtn) {
        const apiUrl = klasBtn.getAttribute('data-klas-api') || '?api=klasifikasi_search';
        const targetId = klasBtn.getAttribute('data-target-input') || '';
        const labelId = klasBtn.getAttribute('data-target-label') || '';
        const targetInput = targetId ? document.getElementById(targetId) : null;
        const labelEl = labelId ? document.getElementById(labelId) : null;
        openKlasifikasiPicker({
          apiUrl: apiUrl,
          selectedKode: targetInput ? targetInput.value : '',
          allowClear: klasBtn.getAttribute('data-allow-clear') === '1',
          onSelect: function (item) {
            if (targetInput) {
              targetInput.value = item ? String(item.kode || '') : '';
              targetInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (labelEl) {
              labelEl.textContent = item
                ? ('[' + item.kode + '] ' + item.nama)
                : (klasBtn.getAttribute('data-empty-label') || 'Pilih kode klasifikasi...');
            }
          },
        });
      }
    });
  }

  global.SarsipModals = {
    OFFICIAL_GROUPS: OFFICIAL_GROUPS,
    openKlasifikasiPicker: openKlasifikasiPicker,
    openBerkasPicker: openBerkasPicker,
    openPegawaiPicker: openPegawaiPicker,
    fetchJraRecommendation: fetchJraRecommendation,
    renderJraCard: renderJraCard,
    formatUraianInformasi: formatUraianInformasi,
    formatDateIndo: formatDateIndo,
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      bindDoubleConfirmForms();
      bindDeclarativePickers();
    });
  } else {
    bindDoubleConfirmForms();
    bindDeclarativePickers();
  }
})(window);
