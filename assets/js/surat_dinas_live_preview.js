/**
 * E-SAR Zero-Flicker Realtime In-DOM Live Preview Engine (Surat Dinas)
 * Modeled after QR-SAR BRA SAR instant synchronous DOM preview:
 * - Zero <iframe>, zero HTTP requests per keystroke, zero white flashes.
 * - Persistent #sdLiveKopHost inside #sdLiveSheet1 so the Basarnas logo stays mounted.
 * - Exact mirror of SuratDinasDocumentComposer.php across all 13 official profiles + custom fallback.
 * - Strict DOM API (createElement / textContent / replaceChildren) — zero untrusted innerHTML.
 * - Proportional CSS zoom scaling via ResizeObserver + full-size <dialog> preview clone.
 */
(function (global) {
  'use strict';

  const PX_PER_MM = 3.7795275591;
  const BULAN_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  ];
  const HARI_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

  const state = {
    fontStacks: {},
    paperFrame: null,
    sheetsStack: null,
    sheet1: null,
    kopHost: null,
    body1: null,
    extraSheets: null,
    modalDialog: null,
    modalBody: null,
    modalMeta: null,
    resizeObserver: null,
    rafId: 0,
    pendingArgs: null,
    lastSheetWidthPx: 794,
    lastMeta: null,
  };

  function el(tag, attrs, children) {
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
        if (ch === null || ch === undefined || ch === false) return;
        node.appendChild(typeof ch === 'string' ? document.createTextNode(ch) : ch);
      });
    }
    return node;
  }

  function cssFontStack(name) {
    const clean = String(name || 'Arial').replace(/['"\\;{}]/g, '').trim() || 'Arial';
    return state.fontStacks[clean] || ("'" + clean + "', Arial, Helvetica, sans-serif");
  }

  function paperDimsMm(meta) {
    const isF4 = String((meta && meta.paper_size) || 'A4').toUpperCase() === 'F4';
    const isLand = String((meta && meta.orientation) || 'portrait').toLowerCase() === 'landscape';
    const w = isF4 ? 215 : 210;
    const h = isF4 ? 330 : 297;
    return isLand ? { w: h, h: w } : { w: w, h: h };
  }

  function normalizeMargins(meta) {
    const m = (meta && meta.margins_mm && typeof meta.margins_mm === 'object') ? meta.margins_mm : {};
    return {
      top: Number.isFinite(Number(m.top)) ? Number(m.top) : 15,
      right: Number.isFinite(Number(m.right)) ? Number(m.right) : 20,
      bottom: Number.isFinite(Number(m.bottom)) ? Number(m.bottom) : 18,
      left: Number.isFinite(Number(m.left)) ? Number(m.left) : 20,
    };
  }

  function formatDateIndo(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
    if (!m) {
      const d = new Date();
      return d.getDate() + ' ' + BULAN_ID[d.getMonth()] + ' ' + d.getFullYear();
    }
    const y = parseInt(m[1], 10);
    const mo = parseInt(m[2], 10);
    const day = parseInt(m[3], 10);
    return day + ' ' + (BULAN_ID[mo - 1] || '') + ' ' + y;
  }

  function terbilang(n) {
    n = Math.floor(Math.abs(Number(n) || 0));
    const words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    if (n < 12) return words[n];
    if (n < 20) return terbilang(n - 10) + ' Belas';
    if (n < 100) return terbilang(Math.floor(n / 10)) + ' Puluh' + (n % 10 ? ' ' + terbilang(n % 10) : '');
    if (n < 200) return 'Seratus' + (n % 100 ? ' ' + terbilang(n - 100) : '');
    if (n < 1000) return terbilang(Math.floor(n / 100)) + ' Ratus' + (n % 100 ? ' ' + terbilang(n % 100) : '');
    if (n < 2000) return 'Seribu' + (n % 1000 ? ' ' + terbilang(n - 1000) : '');
    if (n < 1000000) return terbilang(Math.floor(n / 1000)) + ' Ribu' + (n % 1000 ? ' ' + terbilang(n % 1000) : '');
    if (n < 1000000000) return terbilang(Math.floor(n / 1000000)) + ' Juta' + (n % 1000000 ? ' ' + terbilang(n % 1000000) : '');
    return terbilang(Math.floor(n / 1000000000)) + ' Miliar' + (n % 1000000000 ? ' ' + terbilang(n % 1000000000) : '');
  }

  function kalimatTanggal(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
    if (!m) return formatDateIndo(iso);
    const y = parseInt(m[1], 10);
    const mo = parseInt(m[2], 10);
    const d = parseInt(m[3], 10);
    const dt = new Date(y, mo - 1, d);
    return HARI_ID[dt.getDay()] + ' Tanggal ' + terbilang(d) + ' Bulan ' + (BULAN_ID[mo - 1] || '') + ' Tahun ' + terbilang(y);
  }

  function fmtDots(n) {
    return Math.max(0, Math.round(Number(n) || 0)).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function fmtRp(n) {
    return 'Rp ' + fmtDots(n);
  }

  function splitLines(raw) {
    return String(raw || '').split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
  }

  function cleanList(raw) {
    if (typeof raw === 'string') return splitLines(raw);
    if (!Array.isArray(raw)) return [];
    return raw.map(function (v) { return String(v || '').trim(); }).filter(Boolean);
  }

  function resolveInlineTokens(text, ctx, extra) {
    const raw = String(text || '');
    if (raw.indexOf('{{') === -1) return raw;
    const perihal = String(ctx.perihal || '').trim();
    const perihalDisp = perihal || 'pelaksanaan tugas kedinasan';
    const waktu = String(ctx.waktu || '').trim();
    const lokasi = String(ctx.lokasi || '').trim();
    const tempat = String(ctx.tempat || 'Kendari').trim() || 'Kendari';
    const firstPegJab = (ctx.pegawai && ctx.pegawai[0] && String(ctx.pegawai[0].jabatan || '').trim()) || '';

    let out = raw;
    if (waktu !== '') {
      out = out.replace(/\{\{waktu_pelaksanaan\}\}/gi, waktu);
    } else {
      out = out.replace(/pada\s+tanggal\s+\{\{waktu_pelaksanaan\}\}/gi, 'sesuai jadwal yang telah ditetapkan');
      out = out.replace(/\{\{waktu_pelaksanaan\}\}/gi, 'yang telah ditetapkan');
    }

    if (lokasi !== '') {
      out = out.replace(/\{\{lokasi_kegiatan\}\}/gi, lokasi);
    } else {
      out = out.replace(/\s+bertempat\s+di\s+\{\{lokasi_kegiatan\}\}/gi, '');
      out = out.replace(/\{\{lokasi_kegiatan\}\}/gi, tempat);
    }

    if (firstPegJab !== '') {
      out = out.replace(/\{\{pegawai_jabatan\}\}/gi, firstPegJab);
    } else {
      out = out.replace(/\s+sebagai\s+\{\{pegawai_jabatan\}\}/gi, '');
      out = out.replace(/\{\{pegawai_jabatan\}\}/gi, 'jabatannya');
    }

    const rep = {
      perihal: perihalDisp,
      perihal_upper: perihalDisp.toUpperCase(),
      tahun_anggaran: String(ctx.tahun || new Date().getFullYear()),
      tempat_surat: tempat,
      tanggal_surat: String(ctx.tgl_indo || ''),
    };
    if (extra && typeof extra === 'object') {
      Object.keys(extra).forEach(function (k) { rep[k.toLowerCase()] = String(extra[k] || ''); });
    }
    out = out.replace(/\{\{([^}]+)\}\}/g, function (m, k) {
      const key = String(k || '').trim().toLowerCase();
      return Object.prototype.hasOwnProperty.call(rep, key) ? rep[key] : m;
    });
    return out.replace(/\s{2,}/g, ' ').trim();
  }

  function defaultKepalaJabatanLines(jab, atasNama) {
    const lines = [];
    if (atasNama) lines.push(atasNama);
    const j = String(jab || 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari').trim();
    if (/Kelas A Kendari/i.test(j)) {
      const parts = j.split(/\s+(?=Kelas A Kendari)/i);
      lines.push(parts[0].trim());
      if (parts[1]) lines.push(parts[1].trim() + ',');
    } else {
      lines.push(j + ',');
    }
    return lines;
  }

  // ---- Block Primitives (matching TemplateHtmlRenderer & Word output) ----
  function appendTextLines(node, txt) {
    const lines = String(txt || '').split('\n');
    lines.forEach(function (ln, idx) {
      if (idx > 0) node.appendChild(document.createElement('br'));
      if (ln !== '') node.appendChild(document.createTextNode(ln));
    });
  }

  function mkP(text, align, bold, lh, sb, sa, indL, firstLine, hanging, marker) {
    const style = [
      'margin-top:' + (Number(sb) || 0) + 'pt',
      'margin-bottom:' + (Number(sa) || 0) + 'pt',
      'text-align:' + (align || 'left'),
      'line-height:' + (Number(lh) || 1.5),
      'font-weight:' + (bold ? '700' : '400'),
      'font-family:inherit',
      'font-size:inherit',
    ];
    if (marker) {
      const wCm = Number(hanging) > 0 ? Number(hanging) : (Number(indL) > 0 ? Number(indL) : 0.75);
      const wrapStyle = [
        'display:flex',
        'align-items:flex-start',
        'margin-top:' + (Number(sb) || 0) + 'pt',
        'margin-bottom:' + (Number(sa) || 0) + 'pt',
        'line-height:' + (Number(lh) || 1.5),
        'font-weight:' + (bold ? '700' : '400'),
        'font-family:inherit',
        'font-size:inherit',
      ];
      const mk = el('span', {
        style: 'flex:0 0 ' + wCm + 'cm;width:' + wCm + 'cm;text-align:left;',
        text: String(marker),
      });
      const body = el('span', {
        style: 'flex:1 1 auto;min-width:0;text-align:' + (align || 'justify') + ';word-break:break-word;',
      });
      appendTextLines(body, text);
      return el('div', { style: wrapStyle.join(';') }, [mk, body]);
    }
    if (Number(indL) > 0) style.push('padding-left:' + Number(indL) + 'cm');
    if (Math.abs(Number(firstLine) || 0) > 0.001) style.push('text-indent:' + Number(firstLine) + 'cm');
    const p = el('p', { style: style.join(';') });
    if (String(text || '') === '') p.appendChild(document.createTextNode('\u00A0'));
    else appendTextLines(p, text);
    return p;
  }

  function mkCell(contentNodes, colspan, rowspan, valign, bordered) {
    const cs = Number(colspan) || 1;
    const rs = Number(rowspan) || 1;
    const bCss = bordered === 'all'
      ? 'border:1px solid #000000;padding:3px 5px;'
      : 'border:none;padding:1.5px 2px;';
    const vCss = valign === 'center' ? 'middle' : (valign || 'top');
    const td = el('td', {
      colspan: cs > 1 ? String(cs) : null,
      rowspan: rs > 1 ? String(rs) : null,
      style: bCss + 'vertical-align:' + vCss + ';background:transparent;font-family:inherit;font-size:inherit;line-height:inherit;word-break:break-word;',
    });
    const list = Array.isArray(contentNodes) ? contentNodes : [contentNodes];
    list.forEach(function (n) {
      if (n) td.appendChild(typeof n === 'string' ? mkP(n, 'left', false, 1.5, 0, 0) : n);
    });
    return td;
  }

  function mkTable(colWidthsPct, rowTrs, bordered, sb, sa) {
    const borderCss = bordered === 'all' ? 'border:1px solid #000000;' : 'border:none;';
    const cg = el('colgroup');
    (colWidthsPct || []).forEach(function (w) {
      cg.appendChild(el('col', { style: 'width:' + w + '%;' }));
    });
    const tb = el('tbody');
    (rowTrs || []).forEach(function (tr) { if (tr) tb.appendChild(tr); });
    return el('table', {
      className: 'no-zebra',
      style: 'width:100%;border-collapse:collapse;table-layout:fixed;background:transparent;margin-top:' + (Number(sb) || 0) + 'pt;margin-bottom:' + (Number(sa) || 0) + 'pt;font-family:inherit;font-size:inherit;line-height:inherit;' + borderCss,
    }, [cg, tb]);
  }

  function mkLampiranHeader(titleLines, nomor, tglIndo, lh, spacerPct) {
    const sp = Number(spacerPct) || 44;
    const valPct = Math.max(10, Math.round((100 - sp - 15) * 100) / 100);
    const rows = [];
    (titleLines || []).forEach(function (tl) {
      rows.push(el('tr', null, [
        mkCell(mkP('', 'left', false, lh)),
        mkCell(mkP(tl, 'left', false, lh), 3, 1),
      ]));
    });
    rows.push(el('tr', null, [
      mkCell(mkP('', 'left', false, lh)),
      mkCell(mkP('Nomor', 'left', false, lh)),
      mkCell(mkP(':', 'center', false, lh)),
      mkCell(mkP(nomor, 'left', false, lh)),
    ]));
    rows.push(el('tr', null, [
      mkCell(mkP('', 'left', false, lh)),
      mkCell(mkP('Tanggal', 'left', false, lh)),
      mkCell(mkP(':', 'center', false, lh)),
      mkCell(mkP(tglIndo, 'left', false, lh)),
    ]));
    return mkTable([sp, 12, 3, valPct], rows, 'none', 0, 10);
  }

  function mkTtdNodes(indCm, lh, ctx, withDate, jabLines) {
    const out = [];
    if (withDate) {
      out.push(mkP(ctx.tempat + ', ' + ctx.tgl_indo, 'left', false, lh, 10, 0, indCm));
    }
    (jabLines || []).forEach(function (jl, ji) {
      if (!String(jl || '').trim()) return;
      out.push(mkP(jl, 'left', false, lh, (!withDate && ji === 0) ? 10 : 0, 0, indCm));
    });
    if (ctx.ttd_mode === 'qr_esar') {
      const qrBox = el('div', {
        style: 'margin:8pt 0 8pt ' + indCm + 'cm;width:2.1cm;height:2.1cm;border:1.5px dashed #0f172a;display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:ui-sans-serif,system-ui,sans-serif;font-size:7pt;font-weight:700;text-align:center;line-height:1.15;color:#0f172a;',
      }, [
        el('div', { text: 'QR' }),
        el('div', { text: 'E-SAR' }),
      ]);
      out.push(qrBox);
    } else if (ctx.ttd_mode === 'srikandi') {
      out.push(mkP('${ttd_pengirim}', 'left', false, lh, 24, 24, indCm));
    } else {
      out.push(mkP('', 'left', false, lh, 28, 28, indCm));
    }
    out.push(mkP(ctx.pj_nama || '-', 'left', false, lh, 0, 0, indCm));
    if (ctx.pj_sub) {
      out.push(mkP(ctx.pj_sub, 'left', false, lh, 0, 0, indCm));
    }
    return out;
  }

  function mkTembusan(items) {
    if (!items || items.length === 0) return null;
    const wrap = el('div', { style: 'margin-top:12pt;font-family:inherit;font-size:inherit;' });
    wrap.appendChild(mkP('Tembusan:', 'left', false, 1.15, 0, 2));
    items.forEach(function (it, i) {
      wrap.appendChild(mkP(it, 'left', false, 1.15, 0, 1, 0.75, 0, 0.75, (i + 1) + '.'));
    });
    return wrap;
  }

  function mkSheetShell(meta, isExtra) {
    const dims = paperDimsMm(meta);
    const m = normalizeMargins(meta);
    const wPx = Math.round(dims.w * PX_PER_MM);
    const hPx = Math.round(dims.h * PX_PER_MM);
    const fontFamily = cssFontStack(meta.font_family || 'Arial');
    const fontSizePt = Number(meta.font_size_pt || 12);
    const lh = Number(meta.line_height || 1.5);
    const sheet = el('div', {
      className: 'sd-paper-sheet' + (isExtra ? ' is-extra-sheet' : ''),
      style: [
        'width:' + wPx + 'px',
        'min-height:' + hPx + 'px',
        'padding:' + m.top + 'mm ' + m.right + 'mm ' + m.bottom + 'mm ' + m.left + 'mm',
        'font-family:' + fontFamily,
        'font-size:' + fontSizePt + 'pt',
        'line-height:' + lh,
        'color:#000000',
        'background:#ffffff',
      ].join(';'),
    });
    return { sheet: sheet, wPx: wPx };
  }

  function applySheet1Geometry(meta) {
    if (!state.sheet1) return;
    const dims = paperDimsMm(meta);
    const m = normalizeMargins(meta);
    const wPx = Math.round(dims.w * PX_PER_MM);
    const hPx = Math.round(dims.h * PX_PER_MM);
    state.lastSheetWidthPx = wPx;
    state.sheet1.style.width = wPx + 'px';
    state.sheet1.style.minHeight = hPx + 'px';
    state.sheet1.style.padding = m.top + 'mm ' + m.right + 'mm ' + m.bottom + 'mm ' + m.left + 'mm';
    state.sheet1.style.fontFamily = cssFontStack(meta.font_family || 'Arial');
    state.sheet1.style.fontSize = Number(meta.font_size_pt || 12) + 'pt';
    state.sheet1.style.lineHeight = String(Number(meta.line_height || 1.5));
    if (state.kopHost) {
      state.kopHost.classList.toggle('hidden', meta.use_kop === false);
    }
  }

  // ---- Profile Builders (return { page1: Node[], extra: Array<Node[]> }) ----
  function buildSprinPages(ctx, withLamp) {
    const fp = ctx.fp;
    const lh = ctx.line_height;
    let menimbang = cleanList(fp.menimbang);
    if (menimbang.length === 0) {
      menimbang = [
        'bahwa dalam rangka ' + (ctx.perihal || 'pelaksanaan tugas kedinasan') + ', maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;',
        'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
      ];
    }
    let dasarLines = cleanList(fp.dasar_list);
    if (dasarLines.length === 0) dasarLines = splitLines(ctx.dasar);
    if (dasarLines.length === 0) {
      dasarLines = ['Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;'];
    }
    let untukLines = cleanList(fp.untuk_list);
    if (untukLines.length === 0) untukLines = splitLines(ctx.untuk);
    if (untukLines.length === 0) {
      let ft = 'Melaksanakan tugas sesuai ketentuan yang berlaku';
      if (ctx.waktu) ft += ' pada tanggal ' + ctx.waktu;
      if (ctx.lokasi) ft += ' bertempat di ' + ctx.lokasi;
      untukLines = [
        ft + ';',
        'Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;',
        'Melaporkan hasil pelaksanaan kegiatan kepada Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari;',
        'Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.',
      ];
    }

    const menNodes = menimbang.map(function (t, i) {
      return mkP(resolveInlineTokens(t, ctx), 'justify', false, lh, 0, 2, 0.75, 0, 0.75, String.fromCharCode(97 + (i % 26)) + '.');
    });
    const dasNodes = dasarLines.map(function (t, i) {
      const m = dasarLines.length > 1 ? (i + 1) + '.' : '';
      return mkP(resolveInlineTokens(t, ctx), 'justify', false, lh, 0, 2, m ? 0.75 : 0, 0, m ? 0.75 : 0, m);
    });
    const untNodes = untukLines.map(function (t, i) {
      return mkP(resolveInlineTokens(t, ctx), 'justify', false, lh, 0, 2, 0.75, 0, 0.75, (i + 1) + '.');
    });

    const peg = ctx.pegawai || [];
    let bodyTable;
    if (withLamp || peg.length === 0) {
      const kepTxt = withLamp ? 'Daftar nama pegawai terlampir;' : 'Pegawai yang namanya ditunjuk;';
      bodyTable = mkTable([21, 3, 76], [
        el('tr', null, [mkCell(mkP('Menimbang', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(menNodes)]),
        el('tr', null, [mkCell(mkP('Dasar', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(dasNodes)]),
        el('tr', null, [mkCell(mkP('Memberi Perintah', 'center', false, lh, 0, 4), 3, 1)]),
        el('tr', null, [mkCell(mkP('Kepada', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(kepTxt, 'justify', false, lh, 0, 4))]),
        el('tr', null, [mkCell(mkP('Untuk', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(untNodes)]),
      ], 'none', 4, 6);
    } else if (peg.length === 1) {
      const pg = peg[0];
      bodyTable = mkTable([21, 3, 20, 3, 53], [
        el('tr', null, [mkCell(mkP('Menimbang', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(menNodes, 3, 1)]),
        el('tr', null, [mkCell(mkP('Dasar', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(dasNodes, 3, 1)]),
        el('tr', null, [mkCell(mkP('Memberi Perintah', 'center', false, lh, 0, 4), 5, 1)]),
        el('tr', null, [mkCell(mkP('Kepada', 'left', false, lh), 1, 4), mkCell(mkP(':', 'center', false, lh), 1, 4), mkCell(mkP('Nama', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nama_lengkap || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.jabatan || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('NIP.', 'left', false, lh, 0, 4)), mkCell(mkP(':', 'center', false, lh, 0, 4)), mkCell(mkP((pg.nip || '-') + ';', 'left', false, lh, 0, 4))]),
        el('tr', null, [mkCell(mkP('Untuk', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(untNodes, 3, 1)]),
      ], 'none', 4, 6);
    } else {
      const span = 4 * peg.length;
      const rows = [
        el('tr', null, [mkCell(mkP('Menimbang', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(menNodes, 4, 1)]),
        el('tr', null, [mkCell(mkP('Dasar', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(dasNodes, 4, 1)]),
        el('tr', null, [mkCell(mkP('Memberi Perintah', 'center', false, lh, 0, 4), 6, 1)]),
      ];
      peg.forEach(function (pg, idx) {
        const firstCells = idx === 0
          ? [mkCell(mkP('Kepada', 'left', false, lh), 1, span), mkCell(mkP(':', 'center', false, lh), 1, span)]
          : [];
        rows.push(el('tr', null, firstCells.concat([mkCell(mkP((idx + 1) + '.', 'left', false, lh)), mkCell(mkP('Nama', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nama_lengkap || '-', 'left', false, lh))])));
        rows.push(el('tr', null, [mkCell(mkP('', 'left', false, lh)), mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, lh))]));
        rows.push(el('tr', null, [mkCell(mkP('', 'left', false, lh)), mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.jabatan || '-', 'left', false, lh))]));
        rows.push(el('tr', null, [mkCell(mkP('', 'left', false, lh, 0, 4)), mkCell(mkP('NIP.', 'left', false, lh, 0, 4)), mkCell(mkP(':', 'center', false, lh, 0, 4)), mkCell(mkP((pg.nip || '-') + ';', 'left', false, lh, 0, 4))]));
      });
      rows.push(el('tr', null, [mkCell(mkP('Untuk', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(untNodes, 4, 1)]));
      bodyTable = mkTable([21, 3, 5, 20, 3, 48], rows, 'none', 4, 6);
    }

    const jabLines = defaultKepalaJabatanLines(ctx.pj_jab, ctx.ttd_atas_nama);
    const page1 = [
      mkP('SURAT PERINTAH KEPALA KANTOR PENCARIAN DAN PERTOLONGAN', 'center', false, lh, 6, 0),
      mkP('KELAS A KENDARI', 'center', false, lh, 0, 6),
      mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 10),
      bodyTable,
    ].concat(mkTtdNodes(7.25, lh, ctx, true, jabLines));
    const tmb = mkTembusan(ctx.tembusan);
    if (tmb) page1.push(tmb);

    const extra = [];
    if (withLamp) {
      const lampTitle = String(fp.lampiran_title || '').trim() || 'Daftar Nama Pegawai';
      const lampNodes = [
        mkLampiranHeader(['Lampiran Surat Perintah'], ctx.nomor, ctx.tgl_indo, lh, 44),
        mkP(lampTitle, 'center', false, lh, 0, 0),
      ];
      if (ctx.perihal) lampNodes.push(mkP(ctx.perihal, 'center', false, lh, 0, 8));
      const tRows = [el('tr', null, [
        mkCell(mkP('No.', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Nama', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Pangkat/ Gol.', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Jabatan', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Ket.', 'center', true, 1.15), 1, 1, 'center', 'all'),
      ])];
      let lastGrup = null;
      let no = 1;
      peg.forEach(function (pg) {
        const g = String(pg.grup || '').trim();
        if (g && g !== lastGrup) {
          tRows.push(el('tr', null, [mkCell(mkP(g, 'left', true, 1.15), 5, 1, 'top', 'all')]));
          lastGrup = g;
        }
        tRows.push(el('tr', null, [
          mkCell(mkP(no + '.', 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.nama_lengkap || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.jabatan || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.keterangan || '', 'center', false, 1.15), 1, 1, 'top', 'all'),
        ]));
        no++;
      });
      if (no === 1) {
        tRows.push(el('tr', null, [
          mkCell(mkP('1.', 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('', 'center', false, 1.15), 1, 1, 'top', 'all'),
        ]));
      }
      lampNodes.push(mkTable([7, 27, 24, 27, 15], tRows, 'all', 4, 10));
      extra.push(lampNodes.concat(mkTtdNodes(7.25, lh, ctx, false, jabLines)));
    }
    return { page1: page1, extra: extra };
  }

  function buildSpphPages(ctx) {
    const fp = ctx.fp;
    const lh = ctx.line_height;
    const alasan = String(fp.plh_alasan || '').trim() || 'Melaksanakan Cuti Tahunan';
    const jabPlh = String(fp.plh_jabatan || '').trim() || 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari';
    const extraTok = { plh_jabatan: jabPlh };
    let dasarLines = splitLines(ctx.dasar);
    if (dasarLines.length === 0) dasarLines = ['Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;'];
    const pg = ctx.pegawai[0] || null;
    let untukLines = cleanList(fp.untuk_list);
    if (untukLines.length === 0) {
      untukLines = [
        'Terhitung mulai tanggal ' + (ctx.waktu || '-') + ' disamping jabatannya sebagai ' + (pg ? (pg.jabatan || '-') : '-') + ' juga melaksanakan tugas sebagai Pelaksana Harian ' + jabPlh + ';',
        'Melaksanakan perintah ini dengan seksama dan penuh rasa tanggung jawab.',
      ];
    }
    const menNodes = [
      mkP('bahwa untuk menunjang kelancaran pelaksanaan tugas-tugas harian ' + jabPlh + ' selama ' + alasan + ', perlu menunjuk pegawai sebagai Pelaksana Harian;', 'justify', false, lh, 0, 2, 0.75, 0, 0.75, 'a.'),
      mkP('bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah Tugas;', 'justify', false, lh, 0, 4, 0.75, 0, 0.75, 'b.'),
    ];
    const dasNodes = dasarLines.map(function (t, i) {
      const m = dasarLines.length > 1 ? (i + 1) + '.' : '';
      return mkP(resolveInlineTokens(t, ctx, extraTok), 'justify', false, lh, 0, 2, m ? 0.75 : 0, 0, m ? 0.75 : 0, m);
    });
    const untNodes = untukLines.map(function (t, i) {
      return mkP(resolveInlineTokens(t, ctx, extraTok), 'justify', false, lh, 0, 2, 0.75, 0, 0.75, (i + 1) + '.');
    });

    let bodyTable;
    if (pg) {
      bodyTable = mkTable([21, 3, 20, 3, 53], [
        el('tr', null, [mkCell(mkP('Menimbang', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(menNodes, 3, 1)]),
        el('tr', null, [mkCell(mkP('Dasar', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(dasNodes, 3, 1)]),
        el('tr', null, [mkCell(mkP('Memberi Perintah', 'center', false, lh, 0, 4), 5, 1)]),
        el('tr', null, [mkCell(mkP('Kepada', 'left', false, lh), 1, 4), mkCell(mkP(':', 'center', false, lh), 1, 4), mkCell(mkP('Nama', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nama_lengkap || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.jabatan || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('NIP.', 'left', false, lh, 0, 4)), mkCell(mkP(':', 'center', false, lh, 0, 4)), mkCell(mkP((pg.nip || '-') + ';', 'left', false, lh, 0, 4))]),
        el('tr', null, [mkCell(mkP('Untuk', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(untNodes, 3, 1)]),
      ], 'none', 4, 6);
    } else {
      bodyTable = mkTable([21, 3, 76], [
        el('tr', null, [mkCell(mkP('Menimbang', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(menNodes)]),
        el('tr', null, [mkCell(mkP('Dasar', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(dasNodes)]),
        el('tr', null, [mkCell(mkP('Memberi Perintah', 'center', false, lh, 0, 4), 3, 1)]),
        el('tr', null, [mkCell(mkP('Kepada', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP('Pegawai yang ditunjuk sebagai Pelaksana Harian;', 'left', false, lh, 0, 4))]),
        el('tr', null, [mkCell(mkP('Untuk', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(untNodes)]),
      ], 'none', 4, 6);
    }

    return {
      page1: [
        mkP('SURAT PERINTAH PELAKSANA HARIAN', 'center', false, lh, 6, 0),
        mkP(jabPlh.toUpperCase(), 'center', false, lh, 0, 6),
        mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 10),
        bodyTable,
      ].concat(mkTtdNodes(7.25, lh, ctx, true, defaultKepalaJabatanLines(ctx.pj_jab, ctx.ttd_atas_nama))),
      extra: [],
    };
  }

  function buildSkPages(ctx) {
    const fp = ctx.fp;
    const lh = ctx.line_height;
    const penetap = String(fp.sk_penetap || '').trim() || 'KUASA PENGGUNA ANGGARAN';
    const penetapUpper = penetap.toUpperCase();
    const unitUpper = 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI';
    const skExtra = { sk_penetap_upper: penetapUpper };

    let menimbang = cleanList(fp.menimbang);
    if (menimbang.length === 0) {
      menimbang = ['bahwa dalam rangka ' + (ctx.perihal || 'pelaksanaan kegiatan') + ', perlu ditetapkan dengan Surat Keputusan;'];
    }
    let mengingat = cleanList(fp.mengingat);
    if (mengingat.length === 0) mengingat = splitLines(ctx.dasar);
    if (mengingat.length === 0) {
      mengingat = ['Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;', 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;'];
    }
    let memperhatikan = cleanList(fp.memperhatikan);
    if (memperhatikan.length === 0) {
      memperhatikan = ['Daftar Isian Pelaksanaan Anggaran (DIPA) Kantor Pencarian dan Pertolongan Kelas A Kendari Tahun Anggaran ' + ctx.tahun + '.'];
    }
    const diktumRows = Array.isArray(fp.diktum) && fp.diktum.length > 0
      ? fp.diktum.filter(function (d) { return d && (String(d.label || '').trim() || String(d.isi || '').trim()); })
      : [
          { label: 'Menetapkan', isi: 'KEPUTUSAN ' + penetapUpper + ' TENTANG ' + String(ctx.perihal || '').toUpperCase() + '.' },
          { label: 'KESATU', isi: ctx.untuk || 'Menunjuk pegawai sebagaimana tercantum dalam Lampiran I Keputusan ini.' },
          { label: 'KEDUA', isi: 'Keputusan ini mulai berlaku sejak tanggal ditetapkan.' },
        ];

    const menNodes = menimbang.map(function (t, i) {
      return mkP(resolveInlineTokens(t, ctx, skExtra), 'justify', false, lh, 0, 2, 0.75, 0, 0.75, String.fromCharCode(97 + (i % 26)) + '.');
    });
    const mengNodes = mengingat.map(function (t, i) {
      return mkP(resolveInlineTokens(t, ctx, skExtra), 'justify', false, lh, 0, 2, 0.75, 0, 0.75, (i + 1) + '.');
    });
    const memNodes = memperhatikan.map(function (t, i) {
      const m = memperhatikan.length > 1 ? (i + 1) + '.' : '';
      return mkP(resolveInlineTokens(t, ctx, skExtra), 'justify', false, lh, 0, 2, m ? 0.75 : 0, 0, m ? 0.75 : 0, m);
    });
    const diktumTrs = diktumRows.map(function (dr) {
      return el('tr', null, [
        mkCell(mkP(String(dr.label || 'KESATU'), 'left', false, lh)),
        mkCell(mkP(':', 'center', false, lh)),
        mkCell(mkP(resolveInlineTokens(String(dr.isi || ''), ctx, skExtra), 'justify', false, lh, 0, 3)),
      ]);
    });

    const skJabLines = [penetapUpper, unitUpper + ','];
    const page1 = [
      mkP('SURAT KEPUTUSAN ' + penetapUpper, 'center', false, lh, 6, 0),
      mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 6),
      mkP('TENTANG', 'center', false, lh, 0, 6),
      mkP(String(ctx.perihal || '').toUpperCase(), 'center', false, lh, 0, 6),
      mkP('DENGAN RAHMAT TUHAN YANG MAHA ESA', 'center', false, lh, 0, 6),
      mkP(penetapUpper, 'center', false, lh, 0, 0),
      mkP(unitUpper, 'center', false, lh, 0, 8),
      mkTable([22, 3, 75], [
        el('tr', null, [mkCell(mkP('Menimbang', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(menNodes)]),
        el('tr', null, [mkCell(mkP('Mengingat', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mengNodes)]),
        el('tr', null, [mkCell(mkP('Memperhatikan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(memNodes)]),
      ], 'none', 2, 4),
      mkP('MEMUTUSKAN:', 'center', false, lh, 6, 6),
      mkTable([22, 3, 75], diktumTrs, 'none', 2, 6),
      mkP('Ditetapkan di ' + ctx.tempat, 'left', false, lh, 6, 0, 7.5),
      mkP('Pada tanggal ' + ctx.tgl_indo, 'left', false, lh, 0, 0, 7.5),
    ].concat(mkTtdNodes(7.5, lh, ctx, false, skJabLines));
    const tmb = mkTembusan(ctx.tembusan.length ? ctx.tembusan : ['Kepala Badan Nasional Pencarian dan Pertolongan', 'Yang bersangkutan.']);
    if (tmb) page1.push(tmb);

    const extra = [];
    const showLamp1 = Object.prototype.hasOwnProperty.call(fp, 'sk_enable_lamp1') ? Boolean(fp.sk_enable_lamp1) : true;
    if (showLamp1) {
      const col4 = String(fp.sk_col4_header || '').trim() || 'HONORARIUM\nPER BULAN';
      const rows = [
        el('tr', null, [
          mkCell(mkP('NO.', 'center', true, 1.15), 1, 1, 'center', 'all'),
          mkCell(mkP('NAMA/NIP.', 'center', true, 1.15), 1, 1, 'center', 'all'),
          mkCell(mkP('JABATAN', 'center', true, 1.15), 1, 1, 'center', 'all'),
          mkCell(mkP(col4, 'center', true, 1.15), 1, 1, 'center', 'all'),
        ]),
        el('tr', null, [
          mkCell(mkP('1', 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('2', 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('3', 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP('4', 'center', false, 1.15), 1, 1, 'top', 'all'),
        ]),
        el('tr', null, [mkCell(mkP('KANTOR PENCARIAN DAN PERTOLONGAN KENDARI', 'center', true, 1.15), 4, 1, 'top', 'all')]),
      ];
      ctx.pegawai.forEach(function (pg, i) {
        const hRaw = String(pg.honorarium || '').trim();
        const digits = hRaw.replace(/\D+/g, '');
        const hFmt = hRaw ? (digits && !/^rp/i.test(hRaw) ? 'Rp. ' + fmtDots(digits) + ',-' : hRaw) : '-';
        rows.push(el('tr', null, [
          mkCell(mkP(String(i + 1), 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP((pg.nama_lengkap || '-') + '\nNIP. ' + (pg.nip || '-'), 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.keterangan || pg.jabatan || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(hFmt, 'right', false, 1.15), 1, 1, 'top', 'all'),
        ]));
      });
      extra.push([
        mkLampiranHeader(['Lampiran I Surat Keputusan ' + penetap, 'Kantor Pencarian dan Pertolongan Kelas A Kendari'], ctx.nomor, ctx.tgl_indo, lh, 36),
        mkP(ctx.perihal, 'center', false, lh, 0, 0),
        mkP('Kantor Pencarian dan Pertolongan Kelas A Kendari', 'center', false, lh, 0, 8),
        mkTable([8, 42, 28, 22], rows, 'all', 4, 10),
      ].concat(mkTtdNodes(7.5, lh, ctx, false, skJabLines)));
    }

    if (fp.sk_enable_lamp2 && Array.isArray(fp.sk_lamp2_groups) && fp.sk_lamp2_groups.length > 0) {
      const l2Nodes = [mkLampiranHeader(['Lampiran II Surat Keputusan ' + penetap, 'Kantor Pencarian dan Pertolongan Kelas A Kendari'], ctx.nomor, ctx.tgl_indo, lh, 36)];
      fp.sk_lamp2_groups.forEach(function (grp, gi) {
        if (!grp) return;
        const role = String(grp.role || '').trim();
        if (role) l2Nodes.push(mkP((gi + 1) + '. ' + role, 'left', true, lh, 6, 2));
        cleanList(grp.tasks).forEach(function (tk, ti) {
          l2Nodes.push(mkP(tk, 'justify', false, lh, 0, 1, 2.0, 0, 0.75, String.fromCharCode(97 + (ti % 26)) + '.'));
        });
      });
      extra.push(l2Nodes.concat(mkTtdNodes(7.5, lh, ctx, false, skJabLines)));
    }
    return { page1: page1, extra: extra };
  }

  function buildSuratDinasPages(ctx, withLamp) {
    const fp = ctx.fp;
    const lh = 1.5;
    const lampTxt = withLamp && (!ctx.lampiran || ctx.lampiran === '-') ? '1 (satu) lembar' : (ctx.lampiran || '-');
    const page1 = [
      mkTable([16, 3, 45, 36], [
        el('tr', null, [mkCell(mkP('Nomor', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.nomor, 'left', false, lh)), mkCell(mkP(ctx.tempat + ', ' + ctx.tgl_indo, 'right', false, lh))]),
        el('tr', null, [mkCell(mkP('Sifat', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.sifat, 'left', false, lh), 2, 1)]),
        el('tr', null, [mkCell(mkP('Lampiran', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(lampTxt, 'left', false, lh), 2, 1)]),
        el('tr', null, [mkCell(mkP('Hal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.perihal, 'left', false, lh), 2, 1)]),
      ], 'none', 2, 8),
    ];
    splitLines(ctx.kepada).forEach(function (yl, yi) {
      page1.push(mkP((yi === 0 ? 'Yth. ' : '') + yl, 'left', false, lh, yi === 0 ? 4 : 0, 0, yi === 0 ? 0 : 1.0));
    });
    page1.push(mkP('di', 'left', false, lh, 0, 0));
    page1.push(mkP(ctx.alamat_tujuan || 'Tempat', 'left', false, lh, 0, 10));
    if (ctx.dasar) page1.push(mkP(ctx.dasar, 'justify', false, lh, 0, 4, 0, 1.0));
    splitLines(ctx.untuk).forEach(function (ul) {
      page1.push(mkP(ul, 'justify', false, lh, 0, 4, 0, 1.0));
    });
    if (!withLamp && fp.include_pegawai_inline && ctx.pegawai[0]) {
      const pg = ctx.pegawai[0];
      page1.push(mkTable([24, 3, 73], [
        el('tr', null, [mkCell(mkP('Nama', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nama_lengkap || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('NIP', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nip || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.jabatan || '-', 'left', false, lh))]),
      ], 'none', 2, 6));
    }
    page1.push(mkP(ctx.penutup || 'Demikian disampaikan, atas perhatiannya diucapkan terima kasih.', 'justify', false, lh, 2, 12, 0, 1.0));
    const jabLines = defaultKepalaJabatanLines(ctx.pj_jab, ctx.ttd_atas_nama);
    mkTtdNodes(8.0, lh, ctx, false, jabLines).forEach(function (n) { page1.push(n); });
    const tmb = mkTembusan(ctx.tembusan);
    if (tmb) page1.push(tmb);

    const extra = [];
    if (withLamp) {
      const col5 = String(fp.sd_col5_header || '').trim() || 'Jenjang / Ket.';
      const lampTitle = String(fp.lampiran_title || '').trim() || ctx.perihal;
      const rows = [el('tr', null, [
        mkCell(mkP('No.', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Nama', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Pangkat/ Gol.', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP('Jabatan', 'center', true, 1.15), 1, 1, 'center', 'all'),
        mkCell(mkP(col5, 'center', true, 1.15), 1, 1, 'center', 'all'),
      ])];
      ctx.pegawai.forEach(function (pg, i) {
        rows.push(el('tr', null, [
          mkCell(mkP(String(i + 1), 'center', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.nama_lengkap || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.jabatan || '-', 'left', false, 1.15), 1, 1, 'top', 'all'),
          mkCell(mkP(pg.keterangan || '', 'center', false, 1.15), 1, 1, 'top', 'all'),
        ]));
      });
      extra.push([
        mkLampiranHeader(['Lampiran Surat Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari'], ctx.nomor, ctx.tgl_indo, ctx.line_height, 44),
        mkP(lampTitle, 'center', false, ctx.line_height, 0, 8),
        mkTable([7, 27, 24, 26, 16], rows, 'all', 4, 10),
      ].concat(mkTtdNodes(8.0, lh, ctx, false, jabLines)));
    }
    return { page1: page1, extra: extra };
  }

  function buildNotaDinasPages(ctx) {
    const fp = ctx.fp;
    const dari = String(fp.nd_dari || '').trim() || ctx.pj_jab;
    const lh = 1.5;
    const page1 = [
      mkP('NOTA DINAS', 'center', false, lh, 4, 0),
      mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 10),
      mkTable([18, 3, 79], [
        el('tr', null, [mkCell(mkP('Yth.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.kepada, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Dari', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(dari, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Hal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.perihal, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Tanggal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.tgl_indo, 'left', false, lh))]),
      ], 'none', 2, 8),
    ];
    splitLines(ctx.untuk).forEach(function (ul) {
      page1.push(mkP(ul, 'justify', false, lh, 0, 4, 0, 1.27));
    });
    if (fp.include_pegawai_inline && ctx.pegawai[0]) {
      const pg = ctx.pegawai[0];
      page1.push(mkTable([24, 3, 73], [
        el('tr', null, [mkCell(mkP('Nama', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nama_lengkap || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('NIP', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.nip || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.pangkat_golongan || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg.jabatan || '-', 'left', false, lh))]),
      ], 'none', 2, 6));
    }
    page1.push(mkP(ctx.penutup || 'Demikian disampaikan, atas perhatiannya dan kerjasamanya diucapkan terima kasih.', 'justify', false, lh, 2, 12, 0, 1.27));
    return { page1: page1.concat(mkTtdNodes(9.5, lh, ctx, false, [dari + ','])), extra: [] };
  }

  function buildNotaDinasBiayaPages(ctx) {
    const fp = ctx.fp;
    const lh = 1.5;
    const yth1 = ctx.kepada || 'Kepala Kantor Pencarian dan Pertolongan Kendari';
    const dari1 = String(fp.nd_dari || '').trim() || ctx.pj_jab;
    const pengaju = ctx.pegawai[0] || null;
    const pengajuJab = String(fp.nd_pengaju_jabatan || '').trim() || (pengaju ? (pengaju.jabatan || 'Pengaju') : 'Pengaju');
    const pengajuNama = pengaju ? (pengaju.nama_lengkap || '-') : '-';
    const pengajuSub = ctx.ttd_sub_mode === 'nip'
      ? (pengaju && pengaju.nip ? 'NIP. ' + pengaju.nip : '-')
      : (pengaju && pengaju.pangkat_golongan ? pengaju.pangkat_golongan : '-');

    const page1 = [
      mkP('NOTA DINAS', 'center', true, lh, 4, 0),
      mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 8),
      mkTable([18, 3, 79], [
        el('tr', null, [mkCell(mkP('Yth.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(yth1, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Dari', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(dari1, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Hal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.perihal, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Tanggal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.tgl_indo, 'left', false, lh))]),
      ], 'none', 2, 8),
      mkP('Dengan hormat, bersama ini kami mengajukan ' + ctx.perihal + ', sebagaimana terlampir.', 'justify', false, lh, 0, 4, 0.5, 1.5),
      mkP('Demikian permohonan disampaikan untuk mendapat persetujuan, terima kasih.', 'justify', false, lh, 0, 10, 0.5, 1.5),
    ].concat(mkTtdNodes(9.75, lh, ctx, false, ['Mengajukan,', dari1])).concat([
      mkP('Disposisi :', 'left', true, lh, 14, 4, 0.5),
      mkP('Yth.', 'left', false, lh, 0, 24, 0.5),
    ]);

    const costRows = [el('tr', null, [
      mkCell(mkP('NO', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('URAIAN', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('JUMLAH', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('HARGA SATUAN', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('TOTAL HARGA', 'center', true, 1.15), 1, 1, 'center', 'all'),
    ])];
    let grand = 0;
    let idx = 1;
    (Array.isArray(fp.biaya_items) ? fp.biaya_items : []).forEach(function (it) {
      if (!it) return;
      const u = String(it.uraian || '').trim();
      const q = Math.max(1, parseInt(it.qty || 1, 10) || 1);
      const h = Math.max(0, parseInt(String(it.harga_satuan || 0).replace(/\D+/g, ''), 10) || 0);
      if (!u && h === 0) return;
      const sub = q * h;
      grand += sub;
      costRows.push(el('tr', null, [
        mkCell(mkP(String(idx), 'center', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(u, 'left', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(String(q), 'center', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(fmtRp(h), 'right', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(fmtRp(sub), 'right', false, 1.15), 1, 1, 'top', 'all'),
      ]));
      idx++;
    });
    costRows.push(el('tr', null, [
      mkCell(mkP('Total :', 'right', true, 1.15), 4, 1, 'top', 'all'),
      mkCell(mkP(fmtRp(grand), 'right', true, 1.15), 1, 1, 'top', 'all'),
    ]));

    const page2 = [
      mkTable([18, 3, 79], [
        el('tr', null, [mkCell(mkP('Yth.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(dari1, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Dari', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pengajuJab, 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Hal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.perihal, 'left', false, lh))]),
      ], 'none', 2, 8),
      mkP('Dengan hormat, bersama ini kami mengajukan ' + ctx.perihal + ', sebagai berikut :', 'justify', false, lh, 0, 6, 0.5, 1.5),
      mkTable([7, 37, 10, 23, 23], costRows, 'all', 4, 6),
      mkP('Terbilang :', 'left', false, lh, 4, 0, 0.5),
      mkP('(' + (grand > 0 ? terbilang(grand) : 'Nol') + ' Rupiah)', 'left', false, lh, 0, 8, 1.5),
      mkP('Demikian permohonan disampaikan untuk mendapat persetujuan, terima kasih.', 'justify', false, lh, 0, 10, 0.5, 1.5),
      mkP(ctx.tempat + ', ' + ctx.tgl_indo, 'left', false, lh, 4, 0, 9.75),
      mkP('Yang Mengajukan,', 'left', false, lh, 0, 0, 9.75),
      mkP('', 'left', false, lh, 24, 24, 9.75),
      mkP(pengajuNama, 'left', false, lh, 0, 0, 9.75),
      mkP(pengajuSub, 'left', false, lh, 0, 0, 9.75),
    ];
    return { page1: page1, extra: [page2] };
  }

  function buildSuratPengantarPages(ctx) {
    const fp = ctx.fp;
    const lh = 1.5;
    const rows = [el('tr', null, [
      mkCell(mkP('No.', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('Naskah Dinas yang Dikirimkan', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('Banyaknya', 'center', true, 1.15), 1, 1, 'center', 'all'),
      mkCell(mkP('Keterangan', 'center', true, 1.15), 1, 1, 'center', 'all'),
    ])];
    let no = 1;
    (Array.isArray(fp.pengantar_items) ? fp.pengantar_items : []).forEach(function (it) {
      if (!it || !String(it.naskah || '').trim()) return;
      rows.push(el('tr', null, [
        mkCell(mkP(no + '.', 'center', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(String(it.naskah || ''), 'left', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(String(it.banyaknya || '1 Berkas'), 'center', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(String(it.keterangan || 'Dikirim dengan hormat.'), 'left', false, 1.15), 1, 1, 'top', 'all'),
      ]));
      no++;
    });
    if (no === 1) {
      rows.push(el('tr', null, [
        mkCell(mkP('1.', 'center', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(ctx.perihal, 'left', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP(ctx.lampiran && ctx.lampiran !== '-' ? ctx.lampiran : '1 (Satu) Berkas', 'center', false, 1.15), 1, 1, 'top', 'all'),
        mkCell(mkP('Dikirim dengan hormat.', 'left', false, 1.15), 1, 1, 'top', 'all'),
      ]));
    }
    return {
      page1: [
        mkP(ctx.tempat + ', ' + ctx.tgl_indo, 'right', false, lh, 4, 6),
        mkP('Yth. ' + ctx.kepada, 'left', false, lh, 0, 0),
        mkP('Di', 'left', false, lh, 0, 0),
        mkP(ctx.alamat_tujuan || 'Tempat', 'left', false, lh, 0, 10),
        mkP('SURAT PENGANTAR', 'center', false, lh, 4, 0),
        mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 8),
        mkTable([8, 44, 24, 24], rows, 'all', 4, 14),
      ].concat(mkTtdNodes(8.0, lh, ctx, false, defaultKepalaJabatanLines(ctx.pj_jab, ctx.ttd_atas_nama))),
      extra: [],
    };
  }

  function buildPengumumanPages(ctx) {
    const fp = ctx.fp;
    const lh = 1.5;
    const subtitle = String(fp.peng_subtitle || '').trim() || ctx.perihal;
    const pukul = String(fp.peng_waktu || '').trim() || '09.00 WITA s.d. Selesai';
    const pakaian = String(fp.peng_pakaian || '').trim() || 'PDH';
    return {
      page1: [
        mkP('PENGUMUMAN', 'center', true, lh, 4, 0),
        mkP(String(subtitle || '').toUpperCase(), 'center', true, lh, 0, 10),
        mkP(ctx.untuk, 'justify', false, lh, 0, 6, 0, 1.27),
        mkTable([24, 3, 73], [
          el('tr', null, [mkCell(mkP('Hari/Tanggal', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.waktu || ctx.tgl_indo, 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Waktu', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pukul, 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Pakaian', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pakaian, 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Tempat', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.lokasi || ctx.tempat, 'left', false, lh))]),
        ], 'none', 2, 6),
        mkP(ctx.penutup || 'Demikian pengumuman ini dibuat untuk dapat dilaksanakan.', 'justify', false, lh, 4, 12, 0, 1.27),
      ].concat(mkTtdNodes(8.0, lh, ctx, true, defaultKepalaJabatanLines(ctx.pj_jab, ctx.ttd_atas_nama))),
      extra: [],
    };
  }

  function buildPernyataanKeteranganPages(ctx, judul, bridge, defPenutup) {
    const lh = 1.5;
    const pg = ctx.pegawai[0] || null;
    return {
      page1: [
        mkP(judul, 'center', false, lh, 4, 0),
        mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 10),
        mkP('Yang bertanda tangan di bawah ini :', 'left', false, lh, 0, 2),
        mkTable([24, 3, 73], [
          el('tr', null, [mkCell(mkP('Nama, NIP', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.pj_nama + (ctx.pj_nip ? ' / ' + ctx.pj_nip : ''), 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.pj_pkt || '-', 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(ctx.pj_jab || '-', 'left', false, lh))]),
        ], 'none', 0, 8),
        mkP(bridge, 'left', false, lh, 0, 2),
        mkTable([24, 3, 73], [
          el('tr', null, [mkCell(mkP('Nama, NIP', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg ? ((pg.nama_lengkap || '-') + ' / ' + (pg.nip || '-')) : '-', 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg ? (pg.pangkat_golongan || '-') : '-', 'left', false, lh))]),
          el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pg ? (pg.jabatan || '-') : '-', 'left', false, lh))]),
        ], 'none', 0, 8),
        mkP(ctx.untuk, 'justify', false, lh, 0, 6),
        mkP(ctx.penutup || defPenutup, 'justify', false, lh, 0, 12, 0, 1.0),
      ].concat(mkTtdNodes(7.75, lh, ctx, true, defaultKepalaJabatanLines(ctx.pj_jab, ctx.ttd_atas_nama))),
      extra: [],
    };
  }

  function buildBeritaAcaraPages(ctx) {
    const fp = ctx.fp;
    const lh = 1.5;
    const opening = String(fp.baa_opening || '').trim()
      || ('Pada hari ini ' + kalimatTanggal(ctx.tgl_raw) + ' bertempat di ' + (ctx.lokasi || ctx.tempat) + ', kami yang bertanda tangan di bawah ini,');
    let parties = Array.isArray(fp.baa_parties) ? fp.baa_parties.slice() : [];
    if (parties.length === 0) {
      parties.push({ nama: ctx.pj_nama, nip: ctx.pj_nip, pangkat: ctx.pj_pkt, jabatan: ctx.pj_jab, selaku: 'Kepala Unit Pengolah / Unit Kerja', ttd_col: 'kiri' });
      if (ctx.pegawai[0]) {
        const pg = ctx.pegawai[0];
        parties.push({ nama: pg.nama_lengkap, nip: pg.nip, pangkat: pg.pangkat_golongan, jabatan: pg.jabatan, selaku: 'Saksi I', ttd_col: 'kanan' });
      }
    }
    const page1 = [
      mkP('BERITA ACARA', 'center', false, lh, 4, 0),
      mkP(String(ctx.perihal || '').toUpperCase(), 'center', false, lh, 0, 0),
      mkP('NOMOR : ' + ctx.nomor, 'center', false, lh, 0, 10),
      mkP(opening, 'justify', false, lh, 0, 6, 0, 1.0),
    ];
    const leftNodes = [];
    const rightNodes = [];
    parties.forEach(function (pt) {
      if (!pt) return;
      page1.push(mkTable([22, 3, 75], [
        el('tr', null, [mkCell(mkP('Nama', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pt.nama || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('NIP', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pt.nip || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Pangkat/ Gol.', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pt.pangkat || '-', 'left', false, lh))]),
        el('tr', null, [mkCell(mkP('Jabatan', 'left', false, lh)), mkCell(mkP(':', 'center', false, lh)), mkCell(mkP(pt.jabatan || '-', 'left', false, lh))]),
      ], 'none', 0, 1));
      if (pt.selaku) page1.push(mkP('Selaku ' + pt.selaku + '.', 'left', false, lh, 0, 6));
      const target = pt.ttd_col === 'kanan' ? rightNodes : leftNodes;
      target.push(mkP((pt.selaku || 'Pihak') + ',', 'left', false, lh, 18, 0));
      target.push(mkP('', 'left', false, lh, 14, 14));
      target.push(mkP(pt.nama || '-', 'left', false, lh, 0, 0));
      target.push(mkP(pt.nip ? 'NIP. ' + pt.nip : (pt.jabatan || ''), 'left', false, lh, 0, 8));
    });
    if (ctx.untuk) page1.push(mkP(ctx.untuk, 'justify', false, lh, 4, 10, 0, 1.0));
    const ttdTbl = mkTable([50, 50], [el('tr', null, [
      mkCell(leftNodes.length ? leftNodes : [mkP('')]),
      mkCell(rightNodes.length ? rightNodes : [mkP('')]),
    ])], 'none', 8, 4);
    page1.push(ttdTbl);

    const extra = [];
    if (Array.isArray(fp.baa_fotos) && fp.baa_fotos.length > 0) {
      const fNodes = [
        mkP('DOKUMENTASI', 'center', true, lh, 4, 0),
        mkP(String(ctx.perihal || '').toUpperCase(), 'center', true, lh, 0, 8),
      ];
      const grid = el('div', { style: 'display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10pt;' });
      fp.baa_fotos.forEach(function (f) {
        grid.appendChild(el('div', {
          style: 'border:1px solid #cbd5e1;padding:18px 8px;text-align:center;font-family:ui-sans-serif,system-ui,sans-serif;font-size:8pt;color:#475569;',
        }, [
          el('div', { style: 'font-weight:700;', text: f.filename || 'Foto Dokumentasi' }),
          f.caption ? el('div', { style: 'margin-top:4px;', text: f.caption }) : null,
        ]));
      });
      fNodes.push(grid);
      fNodes.push(ttdTbl.cloneNode(true));
      extra.push(fNodes);
    }
    return { page1: page1, extra: extra };
  }

  function buildCustomPages(meta, ctx) {
    const rawBlocks = Array.isArray(meta.custom_blocks) ? meta.custom_blocks : [];
    const tokens = {
      nomor_surat: ctx.nomor,
      tanggal_surat: ctx.tgl_indo,
      kalimat_tanggal: kalimatTanggal(ctx.tgl_raw),
      perihal: ctx.perihal,
      sifat: ctx.sifat,
      lampiran: ctx.lampiran,
      tempat_surat: ctx.tempat,
      kepada_yth: ctx.kepada,
      alamat_tujuan: ctx.alamat_tujuan,
      dasar_hukum: ctx.dasar,
      untuk_tugas: ctx.untuk,
      waktu_pelaksanaan: ctx.waktu,
      lokasi_kegiatan: ctx.lokasi,
      penutup: ctx.penutup,
      tahun_anggaran: ctx.tahun,
      ttd_nama: ctx.pj_nama,
      ttd_nip: ctx.pj_nip,
      ttd_pangkat_golongan: ctx.pj_pkt,
      ttd_jabatan: ctx.pj_jab,
      pegawai_nama: ctx.pegawai[0] ? (ctx.pegawai[0].nama_lengkap || '-') : '-',
      pegawai_nip: ctx.pegawai[0] ? (ctx.pegawai[0].nip || '-') : '-',
      pegawai_pangkat_golongan: ctx.pegawai[0] ? (ctx.pegawai[0].pangkat_golongan || '-') : '-',
      pegawai_jabatan: ctx.pegawai[0] ? (ctx.pegawai[0].jabatan || '-') : '-',
    };
    Object.keys(ctx.extra_tokens || {}).forEach(function (k) {
      tokens[k.toLowerCase()] = String(ctx.extra_tokens[k] || '');
    });
    const sub = function (str) {
      const s = String(str || '');
      if (s.indexOf('{{') === -1) return s;
      return s.replace(/\{\{([^}]+)\}\}/g, function (m, k) {
        const key = String(k || '').trim().toLowerCase();
        return Object.prototype.hasOwnProperty.call(tokens, key) ? tokens[key] : m;
      });
    };
    const runsText = function (runs) {
      if (!Array.isArray(runs)) return '';
      return runs.map(function (r) { return sub(r && r.text ? r.text : ''); }).join('');
    };

    const page1 = [];
    const extra = [];
    let cur = page1;
    rawBlocks.forEach(function (blk) {
      if (!blk || typeof blk !== 'object') return;
      const t = String(blk.type || '');
      if (t === 'kop') return; // Persistent #sdLiveKopHost already covers KOP
      if (t === 'page_break') {
        cur = [];
        extra.push(cur);
        return;
      }
      if (t === 'rich_paragraph' || t === 'paragraf') {
        const txt = Array.isArray(blk.runs) ? runsText(blk.runs) : sub(blk.text || '');
        const hasBold = Array.isArray(blk.runs) && blk.runs.some(function (r) { return r && r.bold; });
        cur.push(mkP(txt, blk.align || 'left', hasBold, blk.line_height || ctx.line_height, blk.space_before_pt || 0, blk.space_after_pt || 0, blk.indent_left_cm || 0, blk.first_line_cm || 0, blk.hanging_cm || 0, blk.list_marker || ''));
      } else if (t === 'rich_table' && Array.isArray(blk.rows)) {
        const bordered = blk.bordered === 'none' ? 'none' : 'all';
        const trs = blk.rows.map(function (row) {
          const tds = [];
          (row && Array.isArray(row.cells) ? row.cells : []).forEach(function (c) {
            if (!c || c.merged_skip) return;
            const cNodes = (Array.isArray(c.paragraphs) ? c.paragraphs : []).map(function (p) {
              return mkP(runsText(p.runs), p.align || 'left', false, p.line_height || ctx.line_height, p.space_before_pt || 0, p.space_after_pt || 0, p.indent_left_cm || 0, p.first_line_cm || 0, p.hanging_cm || 0, p.list_marker || '');
            });
            tds.push(mkCell(cNodes, c.colspan, c.rowspan, c.valign, bordered));
          });
          return el('tr', null, tds);
        });
        cur.push(mkTable(blk.col_widths_pct || [], trs, bordered, blk.space_before_pt || 4, blk.space_after_pt || 6));
      } else if (t === 'tembusan') {
        const node = mkTembusan(Array.isArray(blk.items) ? blk.items.map(sub) : []);
        if (node) cur.push(node);
      }
    });
    if (page1.length === 0) {
      page1.push(mkP(ctx.perihal || 'Pratinjau Dokumen Kustom', 'center', true, ctx.line_height, 8, 8));
      if (ctx.untuk) page1.push(mkP(ctx.untuk, 'justify', false, ctx.line_height, 0, 6));
    }
    return { page1: page1, extra: extra };
  }

  function fitZoom() {
    if (!state.paperFrame || !state.sheetsStack) return;
    const availW = Math.max(220, state.paperFrame.clientWidth - 28);
    const ratio = Math.min(1, availW / Math.max(320, state.lastSheetWidthPx || 794));
    state.sheetsStack.style.zoom = ratio.toFixed(4);
  }

  function renderNow(args) {
    if (!state.sheet1 || !state.body1 || !state.extraSheets) return;
    const meta = args.meta || {};
    const ctx = args.ctx || {};
    ctx.tgl_indo = formatDateIndo(ctx.tgl_raw);
    ctx.tahun = String(ctx.tgl_raw || '').slice(0, 4) || String(new Date().getFullYear());
    ctx.line_height = Number(meta.line_height || 1.5);
    state.lastMeta = meta;

    applySheet1Geometry(meta);

    let pages;
    switch (meta.profile) {
      case 'sprin': pages = buildSprinPages(ctx, false); break;
      case 'sprin_lamp': pages = buildSprinPages(ctx, true); break;
      case 'spph': pages = buildSpphPages(ctx); break;
      case 'sk': pages = buildSkPages(ctx); break;
      case 'sd_tunggal': pages = buildSuratDinasPages(ctx, false); break;
      case 'sd_lamp': pages = buildSuratDinasPages(ctx, true); break;
      case 'nd': pages = buildNotaDinasPages(ctx); break;
      case 'nd_biaya': pages = buildNotaDinasBiayaPages(ctx); break;
      case 'speng': pages = buildSuratPengantarPages(ctx); break;
      case 'peng': pages = buildPengumumanPages(ctx); break;
      case 'pny': pages = buildPernyataanKeteranganPages(ctx, 'SURAT PERNYATAAN', 'Dengan ini menyatakan dengan sesungguhnya, bahwa :', 'Demikian surat pernyataan ini saya buat dengan sebagaimana mestinya.'); break;
      case 'sket': pages = buildPernyataanKeteranganPages(ctx, 'SURAT KETERANGAN', 'Dengan ini menerangkan bahwa :', 'Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.'); break;
      case 'baa': pages = buildBeritaAcaraPages(ctx); break;
      default: pages = buildCustomPages(meta, ctx); break;
    }

    const bodyFrag = document.createDocumentFragment();
    (pages.page1 || []).forEach(function (n) { if (n) bodyFrag.appendChild(n); });
    state.body1.replaceChildren(bodyFrag);

    const extraFrag = document.createDocumentFragment();
    (pages.extra || []).forEach(function (nodeList, idx) {
      const sh = mkSheetShell(meta, true);
      sh.sheet.appendChild(el('div', { className: 'sd-sheet-badge no-print', text: 'Halaman ' + (idx + 2) }));
      (nodeList || []).forEach(function (n) { if (n) sh.sheet.appendChild(n); });
      extraFrag.appendChild(sh.sheet);
    });
    state.extraSheets.replaceChildren(extraFrag);

    fitZoom();
    if (typeof args.onMeta === 'function') {
      args.onMeta({
        paper_size: meta.paper_size || 'A4',
        font_family: meta.font_family || 'Arial',
        font_size_pt: meta.font_size_pt || 12,
        line_height: meta.line_height || 1.5,
        page_count: 1 + (pages.extra ? pages.extra.length : 0),
      });
    }
  }

  function init(opts) {
    state.fontStacks = (opts && opts.fontStacks) || {};
    state.paperFrame = document.getElementById('sdLivePaperFrame');
    state.sheetsStack = document.getElementById('sdLiveSheetsStack');
    state.sheet1 = document.getElementById('sdLiveSheet1');
    state.kopHost = document.getElementById('sdLiveKopHost');
    state.body1 = document.getElementById('sdLiveBody1');
    state.extraSheets = document.getElementById('sdLiveExtraSheets');
    state.modalDialog = document.getElementById('sdFullPreviewDialog');
    state.modalBody = document.getElementById('sdFullPreviewBody');
    state.modalMeta = document.getElementById('sdFullPreviewMeta');

    if (typeof ResizeObserver !== 'undefined' && state.paperFrame) {
      if (state.resizeObserver) state.resizeObserver.disconnect();
      state.resizeObserver = new ResizeObserver(fitZoom);
      state.resizeObserver.observe(state.paperFrame);
    } else {
      window.addEventListener('resize', fitZoom);
    }
  }

  function render(args) {
    state.pendingArgs = args;
    if (state.rafId) return;
    state.rafId = (typeof requestAnimationFrame === 'function' ? requestAnimationFrame : function (cb) { return setTimeout(cb, 0); })(function () {
      state.rafId = 0;
      const next = state.pendingArgs;
      state.pendingArgs = null;
      if (next) renderNow(next);
    });
  }

  function openModalPreview() {
    if (!state.modalDialog || !state.modalBody || !state.sheetsStack) return;
    const cloned = state.sheetsStack.cloneNode(true);
    cloned.removeAttribute('id');
    cloned.querySelectorAll('[id]').forEach(function (n) { n.removeAttribute('id'); });
    cloned.style.zoom = '1';
    state.modalBody.replaceChildren(cloned);
    if (state.modalMeta && state.lastMeta) {
      const count = 1 + (state.extraSheets ? state.extraSheets.children.length : 0);
      state.modalMeta.textContent = (state.lastMeta.paper_size || 'A4')
        + ' • ' + (state.lastMeta.font_family || 'Arial') + ' ' + (state.lastMeta.font_size_pt || 12) + 'pt'
        + ' • Spasi ' + (state.lastMeta.line_height || 1.5)
        + ' • ' + count + ' halaman';
    }
    if (typeof state.modalDialog.showModal === 'function') {
      state.modalDialog.showModal();
    }
    if (typeof requestAnimationFrame === 'function') {
      requestAnimationFrame(function () {
        const avail = Math.max(260, state.modalBody.clientWidth - 40);
        const r = Math.min(1, avail / Math.max(320, state.lastSheetWidthPx || 794));
        cloned.style.zoom = r.toFixed(4);
      });
    }
  }

  global.EsarSuratDinasLivePreview = {
    init: init,
    render: render,
    fitZoom: fitZoom,
    openModalPreview: openModalPreview,
  };
})(window);
