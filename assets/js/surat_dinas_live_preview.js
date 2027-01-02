/**
 * E-SAR Interactive Hybrid Live Preview Engine (Surat Dinas — Mode Hybrid)
 *
 * - Renders REAL v2 blocks directly from `pengadaan_template.blocks_json` (or saved `surat_dinas.blocks_json`).
 * - Zero <iframe>, zero network calls per keystroke, persistent #sdLiveKopHost (zero logo flash).
 * - Distinguishes Form-Bound Slots (`header_meta`, `nomor_line`, `perihal_line`, `tujuan_block`,
 *   `lampiran_header`, `pegawai_inline`, `pegawai_table`, `ttd_block`) from Directly Editable Clause Blocks.
 * - Changing Nomor / Tanggal / Sifat / Lampiran / Perihal / Tujuan / Pegawai / Pejabat TTD in the Left Form
 *   updates ONLY bound slots & unedited clauses — NEVER overwriting user-edited clause blocks!
 * - Clicking a bound slot scrolls/focuses the matching Left Form input.
 * - Supports inline B/I/U, Enter split/list continuation (1.->2., a.->b., 1)->2)), Backspace merge,
 *   + Paragraf, + Poin, + Baris / - Baris, and Reset Isi Template.
 * - Strict DOM API (createElement / textContent / replaceChildren) — zero untrusted innerHTML.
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
    onBoundClick: null,
    onDirtyChange: null,

    lastMeta: null,
    lastCtx: null,
    lastSheetWidthPx: 794,

    rawTemplateBlocks: [],
    rawById: new Map(),
    docBlocks: [],
    dirtyBlocks: new Set(),
    customPegCells: new Map(),

    activeTarget: null, // { blockId, rowIdx, cellIdx, paraIdx, el, isTableEditable }
    btnBold: null,
    btnItalic: null,
    btnUnderline: null,
    btnAddPara: null,
    btnAddPoint: null,
    btnAddRow: null,
    btnDelRow: null,
  };

  function clone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function genId(prefix) {
    return String(prefix || 'hyb') + '_' + Math.random().toString(36).slice(2, 8) + Date.now().toString(36).slice(-3);
  }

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
      bottom: Number.isFinite(Number(m.bottom)) ? Number(m.bottom) : 15,
      left: Number.isFinite(Number(m.left)) ? Number(m.left) : 25,
    };
  }

  function formatDateIndo(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
    if (!m) {
      const d = new Date();
      return d.getDate() + ' ' + BULAN_ID[d.getMonth()] + ' ' + d.getFullYear();
    }
    return parseInt(m[3], 10) + ' ' + (BULAN_ID[parseInt(m[2], 10) - 1] || '') + ' ' + parseInt(m[1], 10);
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

  function splitJabatanLines(jab) {
    const j = String(jab || 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari').trim();
    if (/Kelas A Kendari/i.test(j)) {
      const parts = j.split(/\s+(?=Kelas A Kendari)/i);
      return [parts[0].trim(), parts[1] ? (parts[1].trim() + ',') : ''];
    }
    return [j + ',', ''];
  }

  function fmtRp(raw) {
    const digits = String(raw || '').replace(/\D+/g, '');
    if (!digits) return String(raw || '-');
    return 'Rp ' + digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function runsPlainText(runs) {
    if (!Array.isArray(runs)) return '';
    return runs.map(function (r) { return (r && r.text) ? String(r.text) : ''; }).join('');
  }

  function buildTokenMap(ctx) {
    const tglRaw = String(ctx.tgl_raw || '');
    const tahun = tglRaw.slice(0, 4) || String(new Date().getFullYear());
    const tglIndo = formatDateIndo(tglRaw);
    const tempat = String(ctx.tempat || 'Kendari').trim() || 'Kendari';
    const perihal = String(ctx.perihal || '').trim();
    const perihalDisp = perihal || 'pelaksanaan tugas kedinasan';
    const jabLines = splitJabatanLines(ctx.pj_jab);
    const peg0 = (Array.isArray(ctx.pegawai) && ctx.pegawai[0]) ? ctx.pegawai[0] : null;
    const settingsMeta = ctx.settings_meta || {};
    const dipa = ctx.dipa || {};
    const namaSatker = String(settingsMeta.nama_unit_kerja || 'Kantor Pencarian dan Pertolongan Kelas A Kendari');
    const kodeSatker = String(dipa.kode_satker || settingsMeta.kode_satker || '614816');

    const map = {
      nomor_surat: String(ctx.nomor || 'DRAFT').trim() || 'DRAFT',
      nomor_dokumen: String(ctx.nomor || 'DRAFT').trim() || 'DRAFT',
      tanggal_surat: tglIndo,
      kalimat_tanggal: kalimatTanggal(tglRaw),
      sifat: String(ctx.sifat || 'Biasa') || 'Biasa',
      lampiran: String(ctx.lampiran || '-') || '-',
      perihal: perihalDisp,
      perihal_upper: perihalDisp.toUpperCase(),
      tempat_surat: tempat,
      tahun_anggaran: tahun,
      kepada_yth: String(ctx.kepada || '').trim() || '-',
      alamat_tujuan: String(ctx.alamat_tujuan || 'Tempat').trim() || 'Tempat',
      dasar_hukum: String(ctx.dasar || '').trim() || 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
      untuk_tugas: String(ctx.untuk || '').trim() || ('Melaksanakan kegiatan ' + perihalDisp + ' dengan penuh tanggung jawab;'),
      waktu_pelaksanaan: String(ctx.waktu || '').trim(),
      lokasi_kegiatan: String(ctx.lokasi || '').trim(),
      penutup: String(ctx.penutup || 'Demikian disampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.'),
      nama_instansi: String(settingsMeta.nama_instansi || 'Badan Nasional Pencarian dan Pertolongan'),
      nama_unit_kerja: namaSatker,
      nama_satker: namaSatker,
      kode_satker: kodeSatker,
      alamat_instansi: String(settingsMeta.alamat_instansi || ''),
      kota_instansi: String(settingsMeta.kota_instansi || tempat),
      dipa_nomor: String(dipa.dipa_nomor || ('DIPA-107.01.1.' + kodeSatker + '/' + tahun)),
      dipa_tanggal: String(dipa.dipa_tanggal || ('1 Desember ' + (Number(tahun) - 1))),
      dipa_revisi_ke: String(dipa.dipa_revisi_ke !== undefined ? dipa.dipa_revisi_ke : '0'),
      ttd_atas_nama: String(ctx.ttd_atas_nama || '').trim(),
      ttd_nama: String(ctx.pj_nama || '-'),
      ttd_nip: String(ctx.pj_nip || '-'),
      ttd_pangkat_golongan: String(ctx.pj_pkt || '-'),
      ttd_jabatan: String(ctx.pj_jab || 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari'),
      ttd_jabatan_line1: jabLines[0],
      ttd_jabatan_line2: jabLines[1],
      ttd_sub: String(ctx.pj_sub || ctx.pj_pkt || (ctx.pj_nip ? 'NIP. ' + ctx.pj_nip : '')),
      pegawai_nama: peg0 ? String(peg0.nama_lengkap || '-') : '-',
      pegawai_nip: peg0 ? String(peg0.nip || '-') : '-',
      pegawai_pangkat_golongan: peg0 ? String(peg0.pangkat_golongan || '-') : '-',
      pegawai_jabatan: peg0 ? String(peg0.jabatan || '-') : '-',
      pegawai_unit_kerja: peg0 ? String(peg0.unit_kerja || '-') : '-',
      pegawai_keterangan: peg0 ? String(peg0.keterangan || '') : '',
      ttd_slot: '',
    };
    if (ctx.extra_tokens && typeof ctx.extra_tokens === 'object') {
      Object.keys(ctx.extra_tokens).forEach(function (k) {
        const lk = String(k).toLowerCase();
        const val = String(ctx.extra_tokens[k] || '');
        if (!Object.prototype.hasOwnProperty.call(map, lk) || val !== '') {
          map[lk] = val;
        }
      });
    }
    return map;
  }

  function resolveTextTokens(text, ctx, tokenMap, inCell) {
    let out = String(text || '');
    if (inCell && out.indexOf('${ttd_pengirim}') !== -1 && ctx.ttd_mode === 'basah') {
      out = out.replace(/\$\{ttd_pengirim\}/g, '');
    }
    if (out.indexOf('{{') === -1) return out;

    const waktu = String(ctx.waktu || '').trim();
    const lokasi = String(ctx.lokasi || '').trim();
    const peg0 = (Array.isArray(ctx.pegawai) && ctx.pegawai[0]) ? ctx.pegawai[0] : null;
    const pegJab = peg0 ? String(peg0.jabatan || '').trim() : '';

    if (!waktu) {
      out = out.replace(/pada\s+tanggal\s+\{\{waktu_pelaksanaan\}\}/gi, 'sesuai jadwal yang telah ditetapkan');
      out = out.replace(/\{\{waktu_pelaksanaan\}\}/gi, 'sesuai jadwal yang telah ditetapkan');
    }
    if (!lokasi) {
      out = out.replace(/\s+bertempat\s+di\s+\{\{lokasi_kegiatan\}\}/gi, '');
      out = out.replace(/\{\{lokasi_kegiatan\}\}/gi, String(ctx.tempat || 'Kendari'));
    }
    if (!pegJab) {
      out = out.replace(/\{\{pegawai_jabatan\}\}/gi, 'jabatannya');
    }

    out = out.replace(/\{\{([^}]+)\}\}/g, function (m, k) {
      const key = String(k || '').trim().toLowerCase();
      return Object.prototype.hasOwnProperty.call(tokenMap, key) ? String(tokenMap[key]) : m;
    });
    return out;
  }

  function resolveNodeTokens(node, ctx, tokenMap, inCell) {
    if (typeof node === 'string') return resolveTextTokens(node, ctx, tokenMap, inCell);
    if (Array.isArray(node)) {
      return node.map(function (v) { return resolveNodeTokens(v, ctx, tokenMap, inCell); });
    }
    if (node && typeof node === 'object') {
      const out = {};
      Object.keys(node).forEach(function (k) {
        if (k === 'id' || k === 'type' || k === 'bind' || k === 'source' || k === 'pegawai_columns') {
          out[k] = clone(node[k]);
        } else {
          out[k] = resolveNodeTokens(node[k], ctx, tokenMap, inCell);
        }
      });
      return out;
    }
    return node;
  }

  function getEffectiveBind(blk) {
    if (!blk || typeof blk !== 'object') return null;
    if (blk.bind) return String(blk.bind);
    const id = String(blk.id || '');
    const t = String(blk.type || '');
    if (t === 'ttd_qr_slot') return 'ttd_block';
    if (t === 'repeater_table' && (blk.source || 'pegawai_list') === 'pegawai_list') return 'pegawai_table';
    if (/_hdr$/.test(id) && t === 'rich_table') return 'header_meta';
    if (/_tuj$/.test(id) && t === 'rich_table') return 'tujuan_block';
    if (/_lh$/.test(id) && t === 'rich_table') return 'lampiran_header';
    if (/_no$/.test(id) && t === 'rich_paragraph') return 'nomor_line';
    if (/_ttd\d*_(tgl|an|role|jab\d*|spc|qr|nama|sub)$/.test(id)) return 'ttd_block';
    return null;
  }

  function pegawaiCellVal(pg, idx, key, ctx) {
    const settingsMeta = (ctx && ctx.settings_meta) || {};
    const dipa = (ctx && ctx.dipa) || {};
    const satker = String(settingsMeta.nama_unit_kerja || 'Kantor Pencarian dan Pertolongan Kelas A Kendari');
    const kode = String(dipa.kode_satker || settingsMeta.kode_satker || '614816');
    if (!pg) {
      if (key === 'no') return '1.';
      if (key === 'satker') return satker;
      if (key === 'kode_satker') return kode;
      if (key === 'spesimen' || key === 'cap') return '';
      return '-';
    }
    const nama = String(pg.nama_lengkap || '-');
    const nip = String(pg.nip || '-');
    switch (key) {
      case 'no': return (idx + 1) + '.';
      case 'nama_lengkap': return nama;
      case 'nip': return nip;
      case 'nama_nip': return nama + (nip && nip !== '-' ? '\nNIP. ' + nip : '');
      case 'pangkat_golongan': return String(pg.pangkat_golongan || '-');
      case 'jabatan': return String(pg.jabatan || '-');
      case 'unit_kerja': return String(pg.unit_kerja || '-');
      case 'keterangan':
      case 'role_ket': return String(pg.keterangan || '').trim() || '-';
      case 'grup': return String(pg.grup || '').trim() || '-';
      case 'honorarium': return String(pg.honorarium || '').trim() ? fmtRp(pg.honorarium) : '-';
      case 'satker': return satker;
      case 'kode_satker': return kode;
      case 'no_hp': return String(pg.no_hp || '-');
      case 'spesimen':
      case 'cap': return '';
      default: return String(pg[key] || '-');
    }
  }

  function buildPegawaiRichTable(srcBlk, ctx) {
    const cols = Array.isArray(srcBlk.columns) ? srcBlk.columns : (Array.isArray(srcBlk.pegawai_columns) ? srcBlk.pegawai_columns : []);
    const widths = cols.map(function (c) { return Number(c.width_pct) || 20; });
    const hdrCells = cols.map(function (c) {
      return {
        colspan: 1, rowspan: 1, valign: 'center',
        paragraphs: [{
          align: 'center', space_before_pt: 0, space_after_pt: 0, line_height: 1.25,
          runs: [{ text: String(c.header || ''), bold: true, italic: false, underline: false }],
        }],
      };
    });
    const rows = [{ is_header: true, cells: hdrCells }];
    const pegList = Array.isArray(ctx.pegawai) ? ctx.pegawai : [];
    const listToRender = pegList.length > 0 ? pegList : [null];
    listToRender.forEach(function (pg, ri) {
      const rKey = pg && pg.id_pegawai ? ('p:' + pg.id_pegawai) : ('i:' + ri);
      const savedRowCustom = state.customPegCells.get(srcBlk.id + '|' + rKey) || {};
      const cells = cols.map(function (c) {
        const ck = String(c.key || '');
        const hasCustom = Object.prototype.hasOwnProperty.call(savedRowCustom, ck);
        const val = hasCustom ? savedRowCustom[ck] : pegawaiCellVal(pg, ri, ck, ctx);
        return {
          colspan: 1, rowspan: 1, valign: 'top',
          paragraphs: [{
            align: String(c.align || 'left'), space_before_pt: 0, space_after_pt: 0, line_height: 1.3,
            runs: val !== '' ? [{ text: val, bold: false, italic: false, underline: false }] : [],
          }],
        };
      });
      rows.push({ is_header: false, cells: cells, _pegRowKey: rKey });
    });

    return {
      id: String(srcBlk.id || genId('peg')),
      type: 'rich_table',
      bind: 'pegawai_table',
      pegawai_columns: clone(cols),
      bordered: srcBlk.bordered || 'all',
      col_widths_pct: widths,
      space_before_pt: Number(srcBlk.space_before_pt) || 4,
      space_after_pt: Number(srcBlk.space_after_pt) || 8,
      rows: rows,
    };
  }

  function applyTtdSlotMode(blk, ctx) {
    const plain = runsPlainText(blk.runs).trim();
    const isSpc = blk.type === 'ttd_qr_slot'
      || /_spc$|_qr$/.test(String(blk.id || ''))
      || plain === '${ttd_pengirim}'
      || plain === '{{ttd_slot}}';
    if (!isSpc) return blk;

    const indCm = Number(blk.indent_left_cm !== undefined ? blk.indent_left_cm : (blk.ttd_indent_cm !== undefined ? blk.ttd_indent_cm : 7.25));
    const lh = Number(blk.line_height || 1.5);
    const id = String(blk.id || genId('ttd_spc'));
    if (ctx.ttd_mode === 'qr_esar') {
      return {
        id: id,
        type: 'ttd_qr_slot',
        bind: 'ttd_block',
        ttd_indent_cm: indCm,
        indent_left_cm: indCm,
        size_cm: 2.1,
        align: 'left',
        surat_dinas_id: 0,
        token: String(ctx.qr_token || ''),
      };
    }
    if (ctx.ttd_mode === 'srikandi') {
      return {
        id: id,
        type: 'rich_paragraph',
        bind: 'ttd_block',
        ttd_indent_cm: indCm,
        align: 'left',
        indent_left_cm: indCm,
        space_before_pt: 24,
        space_after_pt: 24,
        line_height: lh,
        runs: [{ text: '${ttd_pengirim}', bold: false, italic: false, underline: false }],
      };
    }
    return {
      id: id,
      type: 'rich_paragraph',
      bind: 'ttd_block',
      ttd_indent_cm: indCm,
      align: 'left',
      indent_left_cm: indCm,
      space_before_pt: 28,
      space_after_pt: 28,
      line_height: lh,
      runs: [],
    };
  }

  function resolveSingleBlockFromRaw(rawBlk, ctx, tokenMap) {
    const t = String(rawBlk.type || '');
    if (t === 'repeater_table' && (rawBlk.source || 'pegawai_list') === 'pegawai_list') {
      return buildPegawaiRichTable(rawBlk, ctx);
    }
    const resolved = resolveNodeTokens(rawBlk, ctx, tokenMap, t === 'rich_table');
    if (t === 'rich_paragraph') {
      const bind = getEffectiveBind(resolved);
      if (bind === 'ttd_block') {
        const out = applyTtdSlotMode(resolved, ctx);
        const origPlain = runsPlainText(rawBlk.runs).trim();
        if (origPlain === '{{ttd_atas_nama}}' || origPlain === '{{ttd_jabatan_line2}}') {
          if (!runsPlainText(out.runs).trim()) {
            out._hidden = true;
          }
        }
        return out;
      }
    }
    return resolved;
  }

  function updateBoundBlocksInDoc(ctx) {
    const tokenMap = buildTokenMap(ctx);
    state.docBlocks = state.docBlocks.map(function (blk) {
      if (!blk || typeof blk !== 'object') return blk;
      const bind = getEffectiveBind(blk);
      const raw = state.rawById.get(blk.id);

      // 1. Pegawai table (repeater or expanded)
      if (bind === 'pegawai_table') {
        return buildPegawaiRichTable(raw || blk, ctx);
      }

      // 2. Always sync form-bound blocks (even if previously touched in Edit mode)
      if (bind === 'ttd_block') {
        if (blk.type === 'ttd_qr_slot' || /_spc$|_qr$/.test(String(blk.id || ''))) {
          return applyTtdSlotMode(blk, ctx);
        }
        if (raw) {
          return resolveSingleBlockFromRaw(raw, ctx, tokenMap);
        }
        // Fallback when editing a previously saved document whose TTD block ID isn't in raw template
        const bid = String(blk.id || '');
        if (/_tgl$/.test(bid)) {
          blk.runs = [{ text: tokenMap.tempat_surat + ', ' + tokenMap.tanggal_surat, bold: false, italic: false, underline: false }];
        } else if (/_an$/.test(bid)) {
          blk.runs = tokenMap.ttd_atas_nama ? [{ text: tokenMap.ttd_atas_nama, bold: false, italic: false, underline: false }] : [];
          blk._hidden = !tokenMap.ttd_atas_nama;
        } else if (/_jab1$/.test(bid)) {
          blk.runs = [{ text: tokenMap.ttd_jabatan_line1, bold: false, italic: false, underline: false }];
        } else if (/_jab2$/.test(bid)) {
          blk.runs = tokenMap.ttd_jabatan_line2 ? [{ text: tokenMap.ttd_jabatan_line2, bold: false, italic: false, underline: false }] : [];
          blk._hidden = !tokenMap.ttd_jabatan_line2;
        } else if (/_nama$/.test(bid)) {
          blk.runs = [{ text: tokenMap.ttd_nama, bold: false, italic: false, underline: false }];
        } else if (/_sub$/.test(bid)) {
          blk.runs = [{ text: tokenMap.ttd_sub, bold: false, italic: false, underline: false }];
        }
        return blk;
      }

      if (bind === 'nomor_line') {
        if (raw) return resolveSingleBlockFromRaw(raw, ctx, tokenMap);
        blk.runs = [{ text: 'NOMOR : ' + tokenMap.nomor_surat, bold: false, italic: false, underline: false }];
        return blk;
      }
      if (bind === 'perihal_line') {
        if (raw) return resolveSingleBlockFromRaw(raw, ctx, tokenMap);
        blk.runs = [{ text: tokenMap.perihal_upper, bold: true, italic: false, underline: false }];
        return blk;
      }
      if (bind === 'header_meta' || bind === 'tujuan_block' || bind === 'lampiran_header' || bind === 'pegawai_inline') {
        if (raw) return resolveSingleBlockFromRaw(raw, ctx, tokenMap);
        return blk;
      }

      // 3. Unedited clause block: re-resolve live inline tokens from raw template copy!
      if (!state.dirtyBlocks.has(blk.id) && raw) {
        return resolveSingleBlockFromRaw(raw, ctx, tokenMap);
      }

      // 4. User-edited clause block: preserve 100% verbatim!
      return blk;
    });
  }

  // ---- Inline DOM Run Rendering & Extraction ----
  function appendStyledText(parent, text, run) {
    const hasFormat = run.bold || run.italic || run.underline;
    let target = parent;
    if (run.bold) { const s = document.createElement('strong'); target.appendChild(s); target = s; }
    if (run.italic) { const em = document.createElement('em'); target.appendChild(em); target = em; }
    if (run.underline) { const u = document.createElement('u'); target.appendChild(u); target = u; }
    const lines = String(text || '').split('\n');
    lines.forEach(function (ln, idx) {
      if (idx > 0) target.appendChild(document.createElement('br'));
      if (ln !== '') target.appendChild(document.createTextNode(ln));
    });
    if (!hasFormat && text === '') return;
  }

  function populateRunsIntoEl(target, runs) {
    target.replaceChildren();
    if (!Array.isArray(runs) || runs.length === 0) return;
    runs.forEach(function (r) {
      if (!r || !r.text) return;
      appendStyledText(target, String(r.text), r);
    });
  }

  function extractRunsFromEl(root) {
    const raw = [];
    function walk(node, fmt) {
      if (!node) return;
      if (node.nodeType === 3) {
        const txt = String(node.nodeValue || '').replace(/\u00A0/g, ' ');
        if (txt !== '') raw.push({ text: txt, bold: fmt.bold, italic: fmt.italic, underline: fmt.underline });
        return;
      }
      if (node.nodeType !== 1) return;
      const tag = node.tagName.toUpperCase();
      if (tag === 'BR') {
        raw.push({ text: '\n', bold: fmt.bold, italic: fmt.italic, underline: fmt.underline });
        return;
      }
      const next = {
        bold: fmt.bold || tag === 'B' || tag === 'STRONG' || node.style.fontWeight === 'bold' || Number(node.style.fontWeight) >= 600,
        italic: fmt.italic || tag === 'I' || tag === 'EM' || node.style.fontStyle === 'italic',
        underline: fmt.underline || tag === 'U' || String(node.style.textDecoration || '').indexOf('underline') !== -1,
      };
      if (tag === 'DIV' || tag === 'P') {
        if (raw.length > 0 && raw[raw.length - 1].text !== '\n') {
          raw.push({ text: '\n', bold: fmt.bold, italic: fmt.italic, underline: fmt.underline });
        }
      }
      Array.from(node.childNodes).forEach(function (ch) { walk(ch, next); });
    }
    walk(root, { bold: false, italic: false, underline: false });

    // Merge adjacent identical runs
    const merged = [];
    raw.forEach(function (r) {
      if (merged.length > 0) {
        const prev = merged[merged.length - 1];
        if (prev.bold === r.bold && prev.italic === r.italic && prev.underline === r.underline) {
          prev.text += r.text;
          return;
        }
      }
      merged.push(r);
    });
    // Strip trailing single empty newline inserted by browser
    if (merged.length > 0 && merged[merged.length - 1].text === '\n') {
      merged.pop();
    }
    return merged;
  }

  function nextAutoListMarker(marker) {
    const m = String(marker || '').trim();
    if (!m) return '';
    let rx;
    if ((rx = /^(\d+)([.)])$/.exec(m))) return (parseInt(rx[1], 10) + 1) + rx[2];
    if ((rx = /^([a-z])([.)])$/.exec(m))) {
      const code = rx[1].charCodeAt(0);
      return (code < 122 ? String.fromCharCode(code + 1) : 'a') + rx[2];
    }
    if ((rx = /^([A-Z])([.)])$/.exec(m))) {
      const code = rx[1].charCodeAt(0);
      return (code < 90 ? String.fromCharCode(code + 1) : 'A') + rx[2];
    }
    return m;
  }

  function getCaretOffset(editableEl) {
    const sel = global.getSelection();
    if (!sel || sel.rangeCount === 0) return 0;
    const range = sel.getRangeAt(0);
    const pre = range.cloneRange();
    pre.selectNodeContents(editableEl);
    pre.setEnd(range.startContainer, range.startOffset);
    return pre.toString().length;
  }

  function setCaretOffset(editableEl, offset) {
    editableEl.focus();
    const sel = global.getSelection();
    if (!sel) return;
    const range = document.createRange();
    const walker = document.createTreeWalker(editableEl, NodeFilter.SHOW_TEXT, null);
    let cur = 0;
    let node;
    while ((node = walker.nextNode())) {
      const len = node.nodeValue ? node.nodeValue.length : 0;
      if (cur + len >= offset) {
        range.setStart(node, Math.max(0, offset - cur));
        range.collapse(true);
        sel.removeAllRanges();
        sel.addRange(range);
        return;
      }
      cur += len;
    }
    range.selectNodeContents(editableEl);
    range.collapse(false);
    sel.removeAllRanges();
    sel.addRange(range);
  }

  function splitRunsAtOffset(runs, offset) {
    const left = [];
    const right = [];
    let pos = 0;
    (Array.isArray(runs) ? runs : []).forEach(function (r) {
      if (!r || !r.text) return;
      const t = String(r.text);
      const end = pos + t.length;
      if (end <= offset) left.push(clone(r));
      else if (pos >= offset) right.push(clone(r));
      else {
        const cut = offset - pos;
        if (cut > 0) left.push(Object.assign({}, r, { text: t.slice(0, cut) }));
        if (cut < t.length) right.push(Object.assign({}, r, { text: t.slice(cut) }));
      }
      pos = end;
    });
    return { left: left, right: right };
  }

  function notifyDirty() {
    if (typeof state.onDirtyChange === 'function') {
      state.onDirtyChange(state.dirtyBlocks.size);
    }
  }

  function findBlockIdx(blockId) {
    for (let i = 0; i < state.docBlocks.length; i++) {
      if (state.docBlocks[i] && state.docBlocks[i].id === blockId) return i;
    }
    return -1;
  }

  function syncToolbarState() {
    const hasActive = Boolean(state.activeTarget && state.activeTarget.el && document.body.contains(state.activeTarget.el));
    const inTable = hasActive && state.activeTarget.isTableEditable;
    if (state.btnAddRow) state.btnAddRow.disabled = !inTable;
    if (state.btnDelRow) state.btnDelRow.disabled = !inTable;
  }

  function markActive(info) {
    if (state.activeTarget && state.activeTarget.el && state.activeTarget.el.parentElement) {
      const prevTd = state.activeTarget.el.closest('td');
      if (prevTd) prevTd.classList.remove('sd-hyb-cell-focus');
    }
    state.activeTarget = info;
    if (info && info.el) {
      const td = info.el.closest('td');
      if (td && info.isTableEditable) td.classList.add('sd-hyb-cell-focus');
    }
    syncToolbarState();
  }

  // ---- Block Rendering ----
  function makeBoundClickAttrs(bind) {
    return {
      title: 'Diatur dari formulir kiri — klik untuk mengedit',
      'data-hyb-bound': bind,
    };
  }

  function renderRichParagraphNode(blk, isBound, bindKey, ctx, meta) {
    if (blk._hidden) return null;
    const lh = Number(blk.line_height || (meta && meta.line_height) || 1.5);
    const sb = Number(blk.space_before_pt) || 0;
    const sa = Number(blk.space_after_pt) || 0;
    const indL = Number(blk.indent_left_cm) || 0;
    const fl = Number(blk.first_line_cm) || 0;
    const hang = Number(blk.hanging_cm) || 0;
    const marker = String(blk.list_marker || '');
    const align = String(blk.align || 'left');

    const baseStyle = [
      'margin-top:' + sb + 'pt',
      'margin-bottom:' + sa + 'pt',
      'line-height:' + lh,
      'font-family:inherit',
      'font-size:inherit',
    ];

    const wrap = el('div', Object.assign({
      'data-hyb-blk-id': blk.id,
      className: isBound ? 'sd-hyb-bound' : '',
    }, isBound ? makeBoundClickAttrs(bindKey) : {}));

    if (marker) {
      const wCm = hang > 0 ? hang : (indL > 0 ? indL : 0.75);
      const padL = indL > wCm ? (indL - wCm) : 0;
      wrap.setAttribute('style', baseStyle.concat([
        'display:flex', 'align-items:flex-start',
        padL > 0 ? ('padding-left:' + padL + 'cm') : '',
      ]).filter(Boolean).join(';'));

      const mkEl = el('span', {
        className: isBound ? '' : 'sd-hyb-marker',
        contenteditable: isBound ? null : 'true',
        style: 'flex:0 0 ' + wCm + 'cm;width:' + wCm + 'cm;text-align:left;min-height:1em;',
        text: marker,
      });
      const bodyEl = el('div', {
        className: isBound ? '' : 'sd-hyb-editable',
        contenteditable: isBound ? null : 'true',
        style: 'flex:1 1 auto;min-width:0;text-align:' + align + ';word-break:break-word;min-height:1em;',
      });
      populateRunsIntoEl(bodyEl, blk.runs);
      if (!isBound) {
        bindEditableEvents(mkEl, blk, -1, -1, -1, 'marker');
        bindEditableEvents(bodyEl, blk, -1, -1, -1, 'block');
      }
      wrap.appendChild(mkEl);
      wrap.appendChild(bodyEl);
      return wrap;
    }

    if (indL > 0) baseStyle.push('padding-left:' + indL + 'cm');
    if (Math.abs(fl) > 0.001) baseStyle.push('text-indent:' + fl + 'cm');
    baseStyle.push('text-align:' + align);
    baseStyle.push('min-height:1em');

    wrap.setAttribute('style', baseStyle.join(';'));
    if (!isBound) {
      wrap.classList.add('sd-hyb-editable');
      wrap.setAttribute('contenteditable', 'true');
      populateRunsIntoEl(wrap, blk.runs);
      bindEditableEvents(wrap, blk, -1, -1, -1, 'block');
    } else {
      if (!Array.isArray(blk.runs) || blk.runs.length === 0) {
        wrap.appendChild(document.createTextNode('\u00A0'));
      } else {
        populateRunsIntoEl(wrap, blk.runs);
      }
    }
    return wrap;
  }

  function renderCellParaNode(pObj, blk, ri, ci, pi, isBound, meta, isPegTbl) {
    const lh = Number(pObj.line_height || (meta && meta.line_height) || 1.5);
    const sb = Number(pObj.space_before_pt) || 0;
    const sa = Number(pObj.space_after_pt) || 0;
    const indL = Number(pObj.indent_left_cm) || 0;
    const fl = Number(pObj.first_line_cm) || 0;
    const hang = Number(pObj.hanging_cm) || 0;
    const marker = String(pObj.list_marker || '');
    const align = String(pObj.align || 'left');
    const allowEdit = !isBound || (isPegTbl && ri > 0);

    if (marker) {
      const wCm = hang > 0 ? hang : (indL > 0 ? indL : 0.75);
      const padL = indL > wCm ? (indL - wCm) : 0;
      const row = el('div', {
        style: 'display:flex;align-items:flex-start;margin-top:' + sb + 'pt;margin-bottom:' + sa + 'pt;line-height:' + lh + ';'
          + (padL > 0 ? 'padding-left:' + padL + 'cm;' : ''),
      });
      const mkEl = el('span', {
        className: allowEdit ? 'sd-hyb-marker' : '',
        contenteditable: allowEdit ? 'true' : null,
        style: 'flex:0 0 ' + wCm + 'cm;width:' + wCm + 'cm;text-align:left;min-height:1em;',
        text: marker,
      });
      const bodyEl = el('div', {
        className: allowEdit ? 'sd-hyb-editable' : '',
        contenteditable: allowEdit ? 'true' : null,
        style: 'flex:1 1 auto;min-width:0;text-align:' + align + ';word-break:break-word;min-height:1em;',
      });
      populateRunsIntoEl(bodyEl, pObj.runs);
      if (allowEdit) {
        bindEditableEvents(mkEl, blk, ri, ci, pi, 'cell_marker', isPegTbl);
        bindEditableEvents(bodyEl, blk, ri, ci, pi, 'cell', isPegTbl);
      }
      row.appendChild(mkEl);
      row.appendChild(bodyEl);
      return row;
    }

    const pEl = el('div', {
      className: allowEdit ? 'sd-hyb-editable' : '',
      contenteditable: allowEdit ? 'true' : null,
      style: 'margin-top:' + sb + 'pt;margin-bottom:' + sa + 'pt;text-align:' + align + ';line-height:' + lh + ';min-height:1em;'
        + (indL > 0 ? 'padding-left:' + indL + 'cm;' : '')
        + (Math.abs(fl) > 0.001 ? 'text-indent:' + fl + 'cm;' : ''),
    });
    populateRunsIntoEl(pEl, pObj.runs);
    if (!allowEdit && (!pObj.runs || pObj.runs.length === 0)) {
      pEl.appendChild(document.createTextNode('\u00A0'));
    }
    if (allowEdit) {
      bindEditableEvents(pEl, blk, ri, ci, pi, 'cell', isPegTbl);
    }
    return pEl;
  }

  function renderRichTableNode(blk, isBound, bindKey, meta) {
    const isPegTbl = (bindKey === 'pegawai_table');
    const bordered = blk.bordered === 'none' ? 'none' : (blk.bordered === 'outer' ? 'outer' : 'all');
    const widths = Array.isArray(blk.col_widths_pct) ? blk.col_widths_pct : [];
    const sb = Number(blk.space_before_pt) || 0;
    const sa = Number(blk.space_after_pt) || 6;

    const tblEl = el('table', Object.assign({
      'data-hyb-blk-id': blk.id,
      className: 'no-zebra' + (isBound && !isPegTbl ? ' sd-hyb-bound' : ''),
      style: 'width:100%;border-collapse:collapse;table-layout:fixed;background:transparent;margin-top:' + sb + 'pt;margin-bottom:' + sa + 'pt;'
        + (bordered === 'outer' ? 'border:1px solid #000000;' : ''),
    }, isBound && !isPegTbl ? makeBoundClickAttrs(bindKey) : {}));

    if (widths.length > 0) {
      const cg = document.createElement('colgroup');
      widths.forEach(function (w) { cg.appendChild(el('col', { style: 'width:' + Number(w) + '%;' })); });
      tblEl.appendChild(cg);
    }

    const tbody = document.createElement('tbody');
    (Array.isArray(blk.rows) ? blk.rows : []).forEach(function (row, ri) {
      const tr = document.createElement('tr');
      (Array.isArray(row && row.cells) ? row.cells : []).forEach(function (c, ci) {
        if (!c || c.merged_skip) return;
        const cs = Number(c.colspan) || 1;
        const rs = Number(c.rowspan) || 1;
        const td = el('td', {
          colspan: cs > 1 ? cs : null,
          rowspan: rs > 1 ? rs : null,
          style: 'vertical-align:' + (c.valign || 'top') + ';'
            + 'border:' + (bordered === 'all' ? '1px solid #000000' : 'none') + ';'
            + 'padding:' + (bordered === 'all' ? '2pt 4pt' : '1pt 2pt') + ';'
            + 'background:transparent;word-break:break-word;',
        });
        const paras = Array.isArray(c.paragraphs) ? c.paragraphs : [];
        if (paras.length === 0) {
          td.appendChild(renderCellParaNode({ runs: [], align: 'left' }, blk, ri, ci, 0, isBound, meta, isPegTbl));
        } else {
          paras.forEach(function (pObj, pi) {
            td.appendChild(renderCellParaNode(pObj, blk, ri, ci, pi, isBound, meta, isPegTbl));
          });
        }
        tr.appendChild(td);
      });
      tbody.appendChild(tr);
    });
    tblEl.appendChild(tbody);
    return tblEl;
  }

  function renderTtdQrSlotNode(blk) {
    const indCm = Number(blk.indent_left_cm !== undefined ? blk.indent_left_cm : 7.25);
    const szCm = Number(blk.size_cm || 2.1);
    return el('div', Object.assign({
      'data-hyb-blk-id': blk.id,
      className: 'sd-hyb-bound',
      style: 'margin-top:6pt;margin-bottom:6pt;padding-left:' + indCm + 'cm;',
    }, makeBoundClickAttrs('ttd_block')), [
      el('div', {
        style: 'width:' + szCm + 'cm;height:' + szCm + 'cm;border:1.5px dashed #0284c7;background:#f0f9ff;color:#0369a1;display:flex;align-items:center;justify-content:center;text-align:center;font-family:ui-sans-serif,system-ui,sans-serif;font-size:8pt;font-weight:700;padding:4px;',
        text: 'QR VERIFIKASI E-SAR',
      }),
    ]);
  }

  function renderTembusanNode(blk, meta) {
    const items = Array.isArray(blk.items) ? blk.items : [];
    const lh = Number((meta && meta.line_height) || 1.5);
    const box = el('div', {
      'data-hyb-blk-id': blk.id,
      className: 'sd-hyb-editable',
      contenteditable: 'true',
      style: 'margin-top:10pt;font-size:0.9em;line-height:' + lh + ';',
    });
    box.appendChild(el('div', { style: 'text-decoration:underline;margin-bottom:2pt;', text: 'Tembusan:' }));
    items.forEach(function (it, idx) {
      box.appendChild(el('div', { text: (idx + 1) + '. ' + String(it || '') }));
    });
    box.addEventListener('input', function () {
      const lines = String(box.innerText || '').split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
      const filtered = lines.filter(function (l) { return !/^tembusan\s*:?$/i.test(l); })
        .map(function (l) { return l.replace(/^\d+[.)]\s*/, ''); });
      blk.items = filtered;
      state.dirtyBlocks.add(blk.id);
      notifyDirty();
    });
    return box;
  }

  function bindEditableEvents(node, blk, ri, ci, pi, kind, isPegTbl) {
    node.addEventListener('focus', function () {
      markActive({
        blockId: blk.id,
        rowIdx: ri,
        cellIdx: ci,
        paraIdx: pi,
        el: node,
        isTableEditable: (kind === 'cell' && !isPegTbl),
      });
    });

    node.addEventListener('input', function () {
      if (kind === 'marker') {
        blk.list_marker = String(node.textContent || '').trim();
        state.dirtyBlocks.add(blk.id);
        notifyDirty();
        return;
      }
      if (kind === 'block') {
        blk.runs = extractRunsFromEl(node);
        state.dirtyBlocks.add(blk.id);
        notifyDirty();
        return;
      }
      const row = blk.rows && blk.rows[ri];
      const cell = row && row.cells && row.cells[ci];
      if (!cell || !cell.paragraphs || !cell.paragraphs[pi]) return;
      if (kind === 'cell_marker') {
        cell.paragraphs[pi].list_marker = String(node.textContent || '').trim();
      } else {
        cell.paragraphs[pi].runs = extractRunsFromEl(node);
      }
      if (isPegTbl && ri > 0 && row._pegRowKey && Array.isArray(blk.pegawai_columns) && blk.pegawai_columns[ci]) {
        const ck = String(blk.pegawai_columns[ci].key || '');
        const cacheKey = blk.id + '|' + row._pegRowKey;
        const entry = state.customPegCells.get(cacheKey) || {};
        entry[ck] = runsPlainText(cell.paragraphs[pi].runs);
        state.customPegCells.set(cacheKey, entry);
      } else {
        state.dirtyBlocks.add(blk.id);
        notifyDirty();
      }
    });

    node.addEventListener('keydown', function (ev) {
      if (kind === 'marker' || kind === 'cell_marker') return;

      // Enter: split paragraph / add next list point cleanly
      if (ev.key === 'Enter' && !ev.shiftKey) {
        ev.preventDefault();
        if (kind === 'block') {
          const offset = getCaretOffset(node);
          const curRuns = extractRunsFromEl(node);
          const plain = runsPlainText(curRuns).trim();
          if (blk.list_marker && plain === '') {
            blk.list_marker = '';
            renderAll();
            focusBlock(blk.id, 0);
            return;
          }
          const parts = splitRunsAtOffset(curRuns, offset);
          blk.runs = parts.left;
          const newBlk = {
            id: genId('p'),
            type: 'rich_paragraph',
            align: blk.align || 'justify',
            space_before_pt: 0,
            space_after_pt: blk.space_after_pt !== undefined ? blk.space_after_pt : 2,
            line_height: blk.line_height || 1.5,
            indent_left_cm: blk.indent_left_cm || 0,
            first_line_cm: blk.list_marker ? 0 : (blk.first_line_cm || 0),
            hanging_cm: blk.hanging_cm || 0,
            runs: parts.right,
          };
          if (blk.list_marker) newBlk.list_marker = nextAutoListMarker(blk.list_marker);
          const idx = findBlockIdx(blk.id);
          if (idx >= 0) state.docBlocks.splice(idx + 1, 0, newBlk);
          state.dirtyBlocks.add(blk.id);
          state.dirtyBlocks.add(newBlk.id);
          notifyDirty();
          renderAll();
          focusBlock(newBlk.id, 0);
          return;
        }
        if (kind === 'cell' && !isPegTbl) {
          const row = blk.rows[ri];
          const cell = row.cells[ci];
          const curP = cell.paragraphs[pi];
          const offset = getCaretOffset(node);
          const curRuns = extractRunsFromEl(node);
          const plain = runsPlainText(curRuns).trim();
          if (curP.list_marker && plain === '') {
            curP.list_marker = '';
            renderAll();
            focusCellPara(blk.id, ri, ci, pi, 0);
            return;
          }
          const parts = splitRunsAtOffset(curRuns, offset);
          curP.runs = parts.left;
          const nextP = {
            align: curP.align || 'justify',
            space_before_pt: 0,
            space_after_pt: curP.space_after_pt !== undefined ? curP.space_after_pt : 2,
            line_height: curP.line_height || 1.5,
            indent_left_cm: curP.indent_left_cm || 0,
            hanging_cm: curP.hanging_cm || 0,
            runs: parts.right,
          };
          if (curP.list_marker) nextP.list_marker = nextAutoListMarker(curP.list_marker);
          cell.paragraphs.splice(pi + 1, 0, nextP);
          state.dirtyBlocks.add(blk.id);
          notifyDirty();
          renderAll();
          focusCellPara(blk.id, ri, ci, pi + 1, 0);
          return;
        }
      }

      // Backspace at offset 0: unwrap list marker or delete empty secondary paragraph
      if (ev.key === 'Backspace') {
        const sel = global.getSelection();
        if (sel && sel.isCollapsed && getCaretOffset(node) === 0) {
          if (kind === 'block') {
            if (blk.list_marker) {
              ev.preventDefault();
              blk.list_marker = '';
              state.dirtyBlocks.add(blk.id);
              notifyDirty();
              renderAll();
              focusBlock(blk.id, 0);
              return;
            }
            const plain = runsPlainText(extractRunsFromEl(node)).trim();
            const idx = findBlockIdx(blk.id);
            if (plain === '' && idx > 0) {
              const prev = state.docBlocks[idx - 1];
              if (prev && prev.type === 'rich_paragraph' && !getEffectiveBind(prev)) {
                ev.preventDefault();
                state.docBlocks.splice(idx, 1);
                state.dirtyBlocks.delete(blk.id);
                state.dirtyBlocks.add(prev.id);
                notifyDirty();
                renderAll();
                focusBlock(prev.id, runsPlainText(prev.runs).length);
                return;
              }
            }
          } else if (kind === 'cell' && !isPegTbl) {
            const cell = blk.rows[ri].cells[ci];
            const curP = cell.paragraphs[pi];
            if (curP.list_marker) {
              ev.preventDefault();
              curP.list_marker = '';
              state.dirtyBlocks.add(blk.id);
              notifyDirty();
              renderAll();
              focusCellPara(blk.id, ri, ci, pi, 0);
              return;
            }
            if (runsPlainText(extractRunsFromEl(node)).trim() === '' && cell.paragraphs.length > 1 && pi > 0) {
              ev.preventDefault();
              const prevLen = runsPlainText(cell.paragraphs[pi - 1].runs).length;
              cell.paragraphs.splice(pi, 1);
              state.dirtyBlocks.add(blk.id);
              notifyDirty();
              renderAll();
              focusCellPara(blk.id, ri, ci, pi - 1, prevLen);
            }
          }
        }
      }
    });
  }

  function focusBlock(blockId, offset) {
    if (!state.sheetsStack) return;
    const host = state.sheetsStack.querySelector('[data-hyb-blk-id="' + blockId + '"]');
    if (!host) return;
    const ed = host.classList.contains('sd-hyb-editable') ? host : host.querySelector('.sd-hyb-editable');
    if (ed) setCaretOffset(ed, offset || 0);
  }

  function focusCellPara(blockId, ri, ci, pi, offset) {
    if (!state.sheetsStack) return;
    const tbl = state.sheetsStack.querySelector('table[data-hyb-blk-id="' + blockId + '"]');
    if (!tbl || !tbl.tBodies[0]) return;
    const tr = tbl.tBodies[0].rows[ri];
    if (!tr) return;
    const blk = state.docBlocks[findBlockIdx(blockId)];
    if (!blk || !blk.rows || !blk.rows[ri]) return;
    let visualIdx = 0;
    for (let j = 0; j < ci; j++) {
      if (blk.rows[ri].cells[j] && !blk.rows[ri].cells[j].merged_skip) visualIdx++;
    }
    const td = tr.cells[visualIdx];
    if (!td) return;
    const eds = td.querySelectorAll('.sd-hyb-editable');
    const target = eds[pi] || eds[0];
    if (target) setCaretOffset(target, offset || 0);
  }

  // ---- Geometry & Rendering ----
  function applySheet1Geometry(meta) {
    const dims = paperDimsMm(meta);
    const m = normalizeMargins(meta);
    state.lastSheetWidthPx = dims.w * PX_PER_MM;
    state.sheet1.style.width = dims.w + 'mm';
    state.sheet1.style.minHeight = dims.h + 'mm';
    state.sheet1.style.padding = m.top + 'mm ' + m.right + 'mm ' + m.bottom + 'mm ' + m.left + 'mm';
    state.sheet1.style.fontFamily = cssFontStack(meta.font_family);
    state.sheet1.style.fontSize = (Number(meta.font_size_pt) || 12) + 'pt';
    state.sheet1.style.lineHeight = String(Number(meta.line_height) || 1.5);
    if (state.kopHost) state.kopHost.style.display = meta.use_kop === false ? 'none' : '';
  }

  function mkExtraSheet(meta, pageNum) {
    const dims = paperDimsMm(meta);
    const m = normalizeMargins(meta);
    const sheet = el('div', {
      className: 'sd-paper-sheet',
      style: [
        'width:' + dims.w + 'mm',
        'min-height:' + dims.h + 'mm',
        'padding:' + m.top + 'mm ' + m.right + 'mm ' + m.bottom + 'mm ' + m.left + 'mm',
        'font-family:' + cssFontStack(meta.font_family),
        'font-size:' + (Number(meta.font_size_pt) || 12) + 'pt',
        'line-height:' + (Number(meta.line_height) || 1.5),
      ].join(';'),
    });
    sheet.appendChild(el('div', { className: 'sd-sheet-badge no-print', text: 'Halaman ' + pageNum }));
    return sheet;
  }

  function fitZoom() {
    if (!state.paperFrame || !state.sheetsStack) return;
    const availW = Math.max(220, state.paperFrame.clientWidth - 28);
    const ratio = Math.min(1, availW / Math.max(320, state.lastSheetWidthPx || 794));
    state.sheetsStack.style.zoom = ratio.toFixed(4);
  }

  function renderAll() {
    if (!state.sheet1 || !state.body1 || !state.extraSheets || !state.lastMeta) return;
    const meta = state.lastMeta;
    const ctx = state.lastCtx || {};
    applySheet1Geometry(meta);

    const page1 = [];
    const extraPages = [];
    let curNodes = page1;

    state.docBlocks.forEach(function (blk) {
      if (!blk || typeof blk !== 'object') return;
      const t = String(blk.type || '');
      if (t === 'kop') return; // Persistent #sdLiveKopHost covers Page 1 KOP
      if (t === 'page_break') {
        const cw = String(blk.catchword || '').trim();
        if (cw && !blk.is_lampiran) {
          curNodes.push(el('div', {
            style: 'margin-top:16pt;text-align:right;font-family:inherit;font-size:inherit;line-height:1.2;',
            text: cw,
          }));
        }
        curNodes = [];
        extraPages.push(curNodes);
        return;
      }
      if (t === 'hr_line') {
        curNodes.push(el('hr', { style: 'border:0;border-top:1.5px solid #000000;margin:6pt 0;' }));
        return;
      }
      if (t === 'ttd_qr_slot') {
        curNodes.push(renderTtdQrSlotNode(blk));
        return;
      }
      if (t === 'doc_foto_grid') {
        const items = Array.isArray(blk.items) ? blk.items : [];
        curNodes.push(el('div', {
          style: 'margin:10pt 0;border:1px dashed #94a3b8;padding:10px;text-align:center;font-family:ui-sans-serif,system-ui,sans-serif;font-size:9pt;color:#475569;',
          text: 'Lampiran Dokumentasi Foto (' + items.length + ' foto terlampir)',
        }));
        return;
      }
      if (t === 'tembusan') {
        curNodes.push(renderTembusanNode(blk, meta));
        return;
      }

      const bind = getEffectiveBind(blk);
      const isBound = Boolean(bind);
      if (t === 'rich_paragraph') {
        const node = renderRichParagraphNode(blk, isBound, bind, ctx, meta);
        if (node) curNodes.push(node);
      } else if (t === 'rich_table') {
        curNodes.push(renderRichTableNode(blk, isBound, bind, meta));
      }
    });

    const frag1 = document.createDocumentFragment();
    page1.forEach(function (n) { frag1.appendChild(n); });
    state.body1.replaceChildren(frag1);

    const fragEx = document.createDocumentFragment();
    extraPages.forEach(function (nodes, idx) {
      const sh = mkExtraSheet(meta, idx + 2);
      nodes.forEach(function (n) { sh.appendChild(n); });
      fragEx.appendChild(sh);
    });
    state.extraSheets.replaceChildren(fragEx);

    // Reset flex state before measuring overflow cleanly
    if (state.sheet1) {
      state.sheet1.style.display = '';
      state.sheet1.style.flexDirection = '';
    }
    if (state.body1) {
      state.body1.style.flex = '';
      state.body1.style.display = '';
      state.body1.style.flexDirection = '';
    }

    fitZoom();
    syncToolbarState();

    // Lightweight visual auto-pagination when user is not actively typing inside the preview
    const activeInside = state.sheetsStack && document.activeElement && state.sheetsStack.contains(document.activeElement);
    if (!activeInside && state.sheet1 && state.body1 && state.extraSheets) {
      const dims = paperDimsMm(meta);
      const m = normalizeMargins(meta);
      const limitY = (dims.h - m.bottom) * PX_PER_MM;
      const cwReserve = Math.ceil((Number(meta.font_size_pt) || 12) * 1.3333 * 1.3) + 10;
      const relTop = function (node, sheet) {
        let y = 0;
        let cur = node;
        while (cur && cur !== sheet) { y += cur.offsetTop || 0; cur = cur.offsetParent; }
        return y;
      };
      const kids = Array.from(state.body1.children);
      if (kids.length > 1) {
        const last = kids[kids.length - 1];
        if (relTop(last, state.sheet1) + (last.offsetHeight || 0) > limitY + 2) {
          let splitAt = -1;
          for (let i = 1; i < kids.length; i++) {
            const b = relTop(kids[i], state.sheet1) + (kids[i].offsetHeight || 0);
            if (b > limitY - cwReserve + 2) { splitAt = i; break; }
          }
          if (splitAt >= 1) {
            const overflowNodes = kids.slice(splitAt);
            const firstTxt = (overflowNodes[0].innerText || overflowNodes[0].textContent || '').replace(/\s+/g, ' ').trim();
            const mPref = firstTxt.match(/^((?:\d+|[a-zA-Z])\.|\(\d+\))\s+([^\s,;.:!?]+)/);
            const cw = mPref ? (mPref[1] + ' ' + mPref[2] + '…') : ((firstTxt.split(' ')[0] || '').replace(/[,;.:!?]+$/, '') + '…');
            if (cw && cw !== '…') {
              state.sheet1.style.display = 'flex';
              state.sheet1.style.flexDirection = 'column';
              state.body1.style.flex = '1';
              state.body1.style.display = 'flex';
              state.body1.style.flexDirection = 'column';
              state.body1.appendChild(el('div', {
                style: 'margin-top:auto;padding-top:6pt;text-align:right;font-family:inherit;font-size:inherit;line-height:1.15;',
                text: cw,
              }));
            }
            const autoSh = mkExtraSheet(meta, 2);
            overflowNodes.forEach(function (n) { autoSh.appendChild(n); });
            state.extraSheets.prepend(autoSh);
            extraPages.unshift(overflowNodes);
          }
        }
      }
    }

    // Update meta pill via caller callback if provided
    if (typeof state.onMetaUpdate === 'function') {
      state.onMetaUpdate({
        paper_size: meta.paper_size || 'A4',
        font_family: meta.font_family || 'Arial',
        font_size_pt: meta.font_size_pt || 12,
        line_height: meta.line_height || 1.5,
        page_count: 1 + extraPages.length,
      });
    }
  }

  // ---- Mini-Toolbar Commands ----
  function runExecFormat(cmd) {
    if (!state.activeTarget || !state.activeTarget.el || !document.body.contains(state.activeTarget.el)) return;
    document.execCommand(cmd, false, null);
    state.activeTarget.el.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function addParagraphAfterActive(withMarker) {
    const newBlk = {
      id: genId('p'),
      type: 'rich_paragraph',
      align: 'justify',
      space_before_pt: 0,
      space_after_pt: 3,
      line_height: (state.lastMeta && state.lastMeta.line_height) || 1.5,
      runs: [{ text: withMarker ? 'Uraian poin...' : 'Paragraf baru...', bold: false, italic: false, underline: false }],
    };
    if (withMarker) {
      newBlk.list_marker = '1.';
      newBlk.indent_left_cm = 0.75;
      newBlk.hanging_cm = 0.75;
    }

    let insertAt = state.docBlocks.length;
    if (state.activeTarget) {
      const idx = findBlockIdx(state.activeTarget.blockId);
      if (idx >= 0) {
        const ref = state.docBlocks[idx];
        if (withMarker && ref.list_marker) {
          newBlk.list_marker = nextAutoListMarker(ref.list_marker);
          newBlk.indent_left_cm = ref.indent_left_cm || 0.75;
          newBlk.hanging_cm = ref.hanging_cm || 0.75;
        }
        insertAt = idx + 1;
      }
    } else {
      // Insert before TTD block on page 1 for convenience
      for (let i = 0; i < state.docBlocks.length; i++) {
        if (getEffectiveBind(state.docBlocks[i]) === 'ttd_block' || state.docBlocks[i].type === 'page_break') {
          insertAt = i;
          break;
        }
      }
    }

    state.docBlocks.splice(insertAt, 0, newBlk);
    state.dirtyBlocks.add(newBlk.id);
    notifyDirty();
    renderAll();
    focusBlock(newBlk.id, 0);
  }

  function addRowInActiveTable() {
    if (!state.activeTarget || !state.activeTarget.isTableEditable) return;
    const idx = findBlockIdx(state.activeTarget.blockId);
    if (idx < 0) return;
    const tbl = state.docBlocks[idx];
    if (!tbl || tbl.type !== 'rich_table' || !Array.isArray(tbl.rows)) return;
    const colCount = Array.isArray(tbl.col_widths_pct) ? tbl.col_widths_pct.length : (tbl.rows[0] ? tbl.rows[0].cells.length : 1);
    const cells = [];
    for (let c = 0; c < colCount; c++) {
      cells.push({
        colspan: 1, rowspan: 1, valign: 'top',
        paragraphs: [{ align: c === 0 ? 'center' : 'left', space_before_pt: 0, space_after_pt: 0, line_height: 1.3, runs: [] }],
      });
    }
    const at = Math.min(tbl.rows.length, state.activeTarget.rowIdx + 1);
    tbl.rows.splice(at, 0, { is_header: false, cells: cells });
    state.dirtyBlocks.add(tbl.id);
    notifyDirty();
    renderAll();
    focusCellPara(tbl.id, at, 0, 0, 0);
  }

  function delRowInActiveTable() {
    if (!state.activeTarget || !state.activeTarget.isTableEditable) return;
    const idx = findBlockIdx(state.activeTarget.blockId);
    if (idx < 0) return;
    const tbl = state.docBlocks[idx];
    if (!tbl || tbl.type !== 'rich_table' || !Array.isArray(tbl.rows) || tbl.rows.length <= 1) return;
    const ri = state.activeTarget.rowIdx;
    if (ri < 0 || ri >= tbl.rows.length) return;
    tbl.rows.splice(ri, 1);
    state.dirtyBlocks.add(tbl.id);
    notifyDirty();
    markActive(null);
    renderAll();
  }

  // ---- Public API ----
  function init(opts) {
    state.fontStacks = (opts && opts.fontStacks) || {};
    state.onBoundClick = (opts && opts.onBoundClick) || null;
    state.onDirtyChange = (opts && opts.onDirtyChange) || null;
    state.onMetaUpdate = (opts && opts.onMetaUpdate) || null;

    state.paperFrame = document.getElementById('sdLivePaperFrame');
    state.sheetsStack = document.getElementById('sdLiveSheetsStack');
    state.sheet1 = document.getElementById('sdLiveSheet1');
    state.kopHost = document.getElementById('sdLiveKopHost');
    state.body1 = document.getElementById('sdLiveBody1');
    state.extraSheets = document.getElementById('sdLiveExtraSheets');
    state.modalDialog = document.getElementById('sdFullPreviewDialog');
    state.modalBody = document.getElementById('sdFullPreviewBody');
    state.modalMeta = document.getElementById('sdFullPreviewMeta');

    state.btnBold = document.getElementById('sdHybBold');
    state.btnItalic = document.getElementById('sdHybItalic');
    state.btnUnderline = document.getElementById('sdHybUnderline');
    state.btnAddPara = document.getElementById('sdHybAddPara');
    state.btnAddPoint = document.getElementById('sdHybAddPoint');
    state.btnAddRow = document.getElementById('sdHybAddRow');
    state.btnDelRow = document.getElementById('sdHybDelRow');

    const preventFocusSteal = function (btn, fn) {
      if (!btn) return;
      btn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
      btn.addEventListener('click', fn);
    };
    preventFocusSteal(state.btnBold, function () { runExecFormat('bold'); });
    preventFocusSteal(state.btnItalic, function () { runExecFormat('italic'); });
    preventFocusSteal(state.btnUnderline, function () { runExecFormat('underline'); });
    preventFocusSteal(state.btnAddPara, function () { addParagraphAfterActive(false); });
    preventFocusSteal(state.btnAddPoint, function () { addParagraphAfterActive(true); });
    preventFocusSteal(state.btnAddRow, addRowInActiveTable);
    preventFocusSteal(state.btnDelRow, delRowInActiveTable);

    // Click handler for bound slots -> jump & focus Left Form field
    if (state.sheetsStack) {
      state.sheetsStack.addEventListener('click', function (ev) {
        const boundEl = ev.target && ev.target.closest ? ev.target.closest('[data-hyb-bound]') : null;
        if (boundEl && typeof state.onBoundClick === 'function') {
          state.onBoundClick(boundEl.getAttribute('data-hyb-bound'));
        }
      });
    }

    // Outside click clears active cell highlight cleanly
    if (state.paperFrame) {
      state.paperFrame.addEventListener('mousedown', function (ev) {
        if (ev.target === state.paperFrame) {
          markActive(null);
          if (document.activeElement && state.sheetsStack && state.sheetsStack.contains(document.activeElement)) {
            document.activeElement.blur();
          }
        }
      });
    }

    if (typeof ResizeObserver !== 'undefined' && state.paperFrame) {
      if (state.resizeObserver) state.resizeObserver.disconnect();
      state.resizeObserver = new ResizeObserver(fitZoom);
      state.resizeObserver.observe(state.paperFrame);
    } else {
      window.addEventListener('resize', fitZoom);
    }
  }

  function indexRawBlocks(blocks) {
    state.rawTemplateBlocks = clone(Array.isArray(blocks) ? blocks : []);
    state.rawById.clear();
    state.rawTemplateBlocks.forEach(function (b) {
      if (b && b.id) state.rawById.set(String(b.id), clone(b));
    });
  }

  function loadTemplate(meta, ctx, savedBlocksOrNull) {
    state.lastMeta = meta;
    state.lastCtx = ctx;
    state.dirtyBlocks.clear();
    state.customPegCells.clear();
    indexRawBlocks(meta && Array.isArray(meta.blocks) ? meta.blocks : []);

    if (Array.isArray(savedBlocksOrNull) && savedBlocksOrNull.length > 0) {
      state.docBlocks = clone(savedBlocksOrNull);
      state.docBlocks.forEach(function (b) {
        if (b && b.id && !getEffectiveBind(b)) {
          state.dirtyBlocks.add(String(b.id));
        }
      });
    } else {
      const tokenMap = buildTokenMap(ctx);
      state.docBlocks = state.rawTemplateBlocks.map(function (b) {
        return resolveSingleBlockFromRaw(b, ctx, tokenMap);
      });
    }
    updateBoundBlocksInDoc(ctx);
    notifyDirty();
    renderAll();
  }

  function syncFromForm(meta, ctx) {
    state.lastMeta = meta;
    state.lastCtx = ctx;
    updateBoundBlocksInDoc(ctx);

    // If user is currently typing directly inside a preview clause, skip full re-render so caret isn't lost
    const activeInside = state.sheetsStack && document.activeElement && state.sheetsStack.contains(document.activeElement);
    if (!activeInside) {
      renderAll();
    }
  }

  function resetBodyToTemplate(meta, ctx) {
    state.dirtyBlocks.clear();
    state.customPegCells.clear();
    loadTemplate(meta, ctx, null);
  }

  function hasDirtyEdits() {
    return state.dirtyBlocks.size > 0;
  }

  function cleanExportBlock(blk) {
    if (!blk || typeof blk !== 'object' || blk._hidden) return null;
    if (blk.type === 'repeater_table' && (blk.source || 'pegawai_list') === 'pegawai_list') {
      return cleanExportBlock(buildPegawaiRichTable(blk, state.lastCtx || {}));
    }
    const out = {};
    Object.keys(blk).forEach(function (k) {
      if (k.charAt(0) === '_') return;
      if (k === 'rows' && Array.isArray(blk.rows)) {
        out.rows = blk.rows.map(function (r) {
          const rc = {};
          Object.keys(r).forEach(function (rk) {
            if (rk.charAt(0) !== '_') rc[rk] = clone(r[rk]);
          });
          return rc;
        });
      } else {
        out[k] = clone(blk[k]);
      }
    });
    return out;
  }

  function exportBlocks(ctx) {
    if (ctx) {
      state.lastCtx = ctx;
      updateBoundBlocksInDoc(ctx);
    }
    const exported = [];
    state.docBlocks.forEach(function (b) {
      const cb = cleanExportBlock(b);
      if (cb) exported.push(cb);
    });
    return exported;
  }

  function openModalPreview() {
    if (!state.modalDialog || !state.modalBody || !state.sheetsStack) return;
    const cloned = state.sheetsStack.cloneNode(true);
    cloned.removeAttribute('id');
    cloned.querySelectorAll('[id]').forEach(function (n) { n.removeAttribute('id'); });
    cloned.querySelectorAll('[contenteditable]').forEach(function (n) { n.removeAttribute('contenteditable'); });
    cloned.querySelectorAll('.sd-hyb-editable, .sd-hyb-bound, .sd-hyb-cell-focus').forEach(function (n) {
      n.classList.remove('sd-hyb-editable', 'sd-hyb-bound', 'sd-hyb-cell-focus');
    });
    cloned.style.zoom = '1';
    state.modalBody.replaceChildren(cloned);
    if (state.modalMeta && state.lastMeta) {
      const count = 1 + (state.extraSheets ? state.extraSheets.children.length : 0);
      state.modalMeta.textContent = (state.lastMeta.paper_size || 'A4')
        + ' • ' + (state.lastMeta.font_family || 'Arial') + ' ' + (state.lastMeta.font_size_pt || 12) + 'pt'
        + ' • Spasi ' + (state.lastMeta.line_height || 1.5)
        + ' • ' + count + ' halaman';
    }
    if (typeof state.modalDialog.showModal === 'function') state.modalDialog.showModal();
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
    loadTemplate: loadTemplate,
    syncFromForm: syncFromForm,
    resetBodyToTemplate: resetBodyToTemplate,
    hasDirtyEdits: hasDirtyEdits,
    exportBlocks: exportBlocks,
    fitZoom: fitZoom,
    openModalPreview: openModalPreview,
  };
})(window);
