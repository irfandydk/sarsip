/**
 * SPPD Smart Grid & Import Utilities (pure functions + input formatting).
 * Exported on window.SppdSmartGrid (and module.exports for Node.js tests).
 */
(function (global) {
  'use strict';

  var TITLE_SINGLE = new Set([
    'PROF', 'DR', 'DRS', 'DRA', 'DRH', 'IR', 'H', 'HJ', 'KH', 'UST',
    'SE', 'SH', 'ST', 'SP', 'SKM', 'SPD', 'SPI', 'SSI', 'SIP', 'SAP',
    'SOS', 'SSOS', 'SKOM', 'SKEP', 'SPSI', 'SHUM', 'SPT', 'STR',
    'MM', 'MH', 'MT', 'MSI', 'MAP', 'MKOM', 'MPD', 'MKEP', 'MKES', 'MPSI',
    'AMD', 'AMDKEP', 'AMDKOM', 'NS', 'NERS', 'APT', 'AK', 'CA',
    'MBA', 'MSC', 'PHD'
  ]);

  var TITLE_PAIRS = new Set([
    'S SOS', 'S E', 'S H', 'S KOM', 'S T', 'S IP', 'S AP', 'S PD', 'S PI',
    'S KEP', 'S KM', 'S PSI', 'S SI', 'S PT', 'S HUM', 'S TR',
    'M M', 'M SI', 'M H', 'M T', 'M AP', 'M KOM', 'M PD', 'M KEP', 'M KES', 'M PSI',
    'A MD'
  ]);

  var HEADER_KEYWORDS = new Set([
    'NO', 'NOMOR', 'NAMA', 'NAMA PEGAWAI', 'NAMA LENGKAP',
    'NIP', 'NRP', 'NIP/NRP', 'NO REKENING', 'NO. REKENING',
    'NO REK', 'NO. REK', 'REKENING', 'BANK', 'JABATAN',
    'PANGKAT', 'GOLONGAN', 'PANGKAT/GOLONGAN', 'KETERANGAN'
  ]);

  /**
   * Parse money/integer string into a non-negative whole Rupiah integer.
   * Safe for raw Excel integers (1000000), Indonesian (1.000.000 / 1.000.000,00 / Rp 1.500.000,-),
   * English (1,000,000.00), and scientific notation (1.5E+06).
   */
  function parseRupiahInt(raw) {
    if (raw === null || raw === undefined || raw === '') return 0;
    if (typeof raw === 'number') {
      return Number.isFinite(raw) && raw > 0 ? Math.round(raw) : 0;
    }

    var s = String(raw).replace(/\u00A0/g, ' ').trim();
    if (!s) return 0;
    s = s.replace(/rp\.?|idr|hari|mlm|malam|org/gi, '');
    s = s.replace(/[,\s\/]*-\s*$/g, '').trim();
    s = s.replace(/\s+/g, '');
    if (!s || s === '-') return 0;
    if (s.charAt(0) === '-') return 0;

    // Scientific notation (e.g. 1.5E+06, 1,5e6)
    if (/^\d+(?:[.,]\d+)?e[+-]?\d+$/i.test(s)) {
      var sci = Number(s.replace(',', '.'));
      return Number.isFinite(sci) && sci > 0 ? Math.round(sci) : 0;
    }

    // Explicit trailing 1-2 digit decimal tail (e.g. 1000000.00, 1.000.000,00, 530000,50)
    // Note: 3-digit groups like 1.000 or 1,000 do NOT match \d{1,2} and fall through to digit stripping.
    var decMatch = /^(\d+(?:[.,]\d{3})*)[.,](\d{1,2})$/.exec(s);
    if (decMatch) {
      var intDigits = decMatch[1].replace(/\D/g, '');
      var decNum = Number(intDigits + '.' + decMatch[2]);
      return Number.isFinite(decNum) && decNum > 0 ? Math.round(decNum) : 0;
    }

    var digits = s.replace(/\D/g, '');
    if (!digits) return 0;
    var parsed = parseInt(digits, 10);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
  }

  /**
   * Parse money/integer string preserving leading minus sign for validation checks.
   * Returns NaN if non-empty input has no numeric value.
   */
  function parseSignedRupiahInt(raw) {
    if (raw === null || raw === undefined || raw === '') return 0;
    if (typeof raw === 'number') {
      return Number.isFinite(raw) ? Math.round(raw) : NaN;
    }

    var s = String(raw).replace(/\u00A0/g, ' ').trim();
    if (!s || s === '-') return 0;
    var cleaned = s.replace(/rp\.?|idr|hari|mlm|malam|org/gi, '').replace(/[,\s\/]*-\s*$/g, '').replace(/\s+/g, '');
    if (!cleaned || cleaned === '-') return 0;

    var negative = cleaned.charAt(0) === '-';
    var unsigned = negative ? cleaned.slice(1) : cleaned;
    if (!/\d/.test(unsigned)) return NaN;

    var mag = parseRupiahInt(unsigned);
    if (!Number.isFinite(mag)) return NaN;
    return negative && mag > 0 ? -mag : mag;
  }

  /**
   * Format whole Rupiah integer with Indonesian dot separators (1000000 -> "1.000.000").
   */
  function formatRupiahInt(num) {
    var val = parseRupiahInt(num);
    if (val === 0) return '0';
    return String(val).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  /**
   * Wire live Indonesian thousands-separator formatting onto a text input element.
   */
  function formatMoneyInputLive(inputEl, onValueChange, options) {
    if (!inputEl) return;
    var opts = options || {};
    inputEl.inputMode = 'numeric';
    inputEl.setAttribute('inputmode', 'numeric');
    inputEl.autocomplete = 'off';
    inputEl.spellcheck = false;

    inputEl.addEventListener('focus', function () {
      if (inputEl.readOnly || inputEl.disabled) return;
      if (parseRupiahInt(inputEl.value) === 0) {
        inputEl.select();
      }
    });

    inputEl.addEventListener('input', function () {
      if (inputEl.readOnly || inputEl.disabled) return;
      var rawVal = inputEl.value;
      var selStart = typeof inputEl.selectionStart === 'number' ? inputEl.selectionStart : rawVal.length;
      var digitsRight = rawVal.slice(selStart).replace(/\D/g, '').length;
      var digits = rawVal.replace(/\D/g, '');

      if (digits === '') {
        inputEl.value = '';
        if (typeof onValueChange === 'function') onValueChange(0);
        return;
      }

      var val = parseInt(digits, 10) || 0;
      var formatted = formatRupiahInt(val);
      inputEl.value = formatted;

      // Restore caret keeping the exact same count of digits to the right
      var pos = formatted.length;
      if (digitsRight > 0) {
        var seen = 0;
        for (var i = formatted.length - 1; i >= 0; i--) {
          if (/\d/.test(formatted.charAt(i))) {
            seen++;
            if (seen === digitsRight) {
              pos = i;
              break;
            }
          }
        }
      }
      try {
        inputEl.setSelectionRange(pos, pos);
      } catch (e) {}

      if (typeof onValueChange === 'function') onValueChange(val);
    });

    inputEl.addEventListener('blur', function () {
      if (inputEl.readOnly || inputEl.disabled) return;
      var val = parseRupiahInt(inputEl.value);
      inputEl.value = (val === 0 && opts.allowBlank) ? '' : formatRupiahInt(val);
      if (typeof onValueChange === 'function') onValueChange(val);
    });
  }

  /**
   * Strip leading Excel apostrophe and keep digits only.
   */
  function normalizeDigits(raw) {
    if (raw === null || raw === undefined) return '';
    return String(raw).replace(/\u00A0/g, ' ').trim().replace(/^'+/, '').replace(/\D/g, '');
  }

  /**
   * Detect scientific-notation IDs produced when Excel formats NIP/Rekening as General/Number.
   */
  function looksLikeScientificId(raw) {
    if (raw === null || raw === undefined) return false;
    var s = String(raw).replace(/\u00A0/g, ' ').trim().replace(/^'+/, '').replace(/\s+/g, '');
    return /^\d+(?:[.,]\d+)?e\+\d+$/i.test(s);
  }

  /**
   * Normalize pegawai name for exact or title-stripped matching.
   */
  function normalizeName(raw, stripTitles) {
    if (raw === null || raw === undefined) return '';
    var s = String(raw).replace(/\u00A0/g, ' ').toUpperCase();
    s = s.replace(/^\s*\d+\s*[.)\-:]+\s*/, '');
    s = s.replace(/[,.'"()]/g, ' ');
    s = s.replace(/\s+/g, ' ').trim();
    if (!s || !stripTitles) return s;

    var tokens = s.split(' ').filter(Boolean);

    // Strip leading academic/religious titles
    var changed = true;
    while (changed && tokens.length > 1) {
      changed = false;
      if (TITLE_SINGLE.has(tokens[0])) {
        tokens.shift();
        changed = true;
      }
    }

    // Strip trailing academic/professional titles (single or two-word like "S SOS")
    changed = true;
    while (changed && tokens.length > 1) {
      changed = false;
      if (tokens.length >= 2) {
        var pair = tokens[tokens.length - 2] + ' ' + tokens[tokens.length - 1];
        if (TITLE_PAIRS.has(pair)) {
          tokens.pop();
          tokens.pop();
          changed = true;
          continue;
        }
      }
      if (TITLE_SINGLE.has(tokens[tokens.length - 1])) {
        tokens.pop();
        changed = true;
      }
    }

    return tokens.join(' ');
  }

  function levenshtein(a, b) {
    if (a === b) return 0;
    var la = a.length;
    var lb = b.length;
    if (la === 0) return lb;
    if (lb === 0) return la;

    var prev = new Array(lb + 1);
    var curr = new Array(lb + 1);
    for (var j = 0; j <= lb; j++) prev[j] = j;

    for (var i = 1; i <= la; i++) {
      curr[0] = i;
      var ca = a.charCodeAt(i - 1);
      for (var k = 1; k <= lb; k++) {
        var cost = ca === b.charCodeAt(k - 1) ? 0 : 1;
        var ins = curr[k - 1] + 1;
        var del = prev[k] + 1;
        var sub = prev[k - 1] + cost;
        curr[k] = Math.min(ins, del, sub);
      }
      var tmp = prev;
      prev = curr;
      curr = tmp;
    }
    return prev[lb];
  }

  function pushMapArray(map, key, val) {
    if (!key) return;
    if (!map.has(key)) map.set(key, []);
    map.get(key).push(val);
  }

  /**
   * Build fast lookup index over pegawai master list.
   */
  function buildPegawaiIndex(pegawaiList) {
    var list = Array.isArray(pegawaiList) ? pegawaiList : [];
    var byNip = new Map();
    var byRek = new Map();
    var byExactName = new Map();
    var byBaseName = new Map();
    var entries = [];

    for (var i = 0; i < list.length; i++) {
      var pg = list[i];
      var id = Number(pg.id_pegawai);
      if (!id) continue;

      var nipDigits = normalizeDigits(pg.nip);
      if (nipDigits.length >= 8) {
        byNip.set(nipDigits, pg);
      }
      var rekDigits = normalizeDigits(pg.no_rekening);
      if (rekDigits.length >= 6) {
        byRek.set(rekDigits, pg);
      }

      var exact = normalizeName(pg.nama_lengkap, false);
      var base = normalizeName(pg.nama_lengkap, true);
      pushMapArray(byExactName, exact, pg);
      pushMapArray(byBaseName, base, pg);

      entries.push({
        pg: pg,
        exact: exact,
        base: base,
        tokens: base ? base.split(' ').filter(Boolean) : []
      });
    }

    return {
      list: list,
      byNip: byNip,
      byRek: byRek,
      byExactName: byExactName,
      byBaseName: byBaseName,
      entries: entries
    };
  }

  function isHeaderRow(cells) {
    if (!cells || cells.length === 0) return false;
    var nonEmpty = 0;
    for (var i = 0; i < cells.length; i++) {
      var c = String(cells[i] || '').replace(/\u00A0/g, ' ').trim().toUpperCase().replace(/\s+/g, ' ');
      if (!c) continue;
      nonEmpty++;
      if (!HEADER_KEYWORDS.has(c)) return false;
    }
    return nonEmpty > 0;
  }

  function findFuzzyCandidates(queryBase, index) {
    if (!queryBase || queryBase.length < 3) return [];
    var qTokens = queryBase.split(' ').filter(function (t) { return t.length >= 2; });
    var scored = [];

    for (var i = 0; i < index.entries.length; i++) {
      var entry = index.entries[i];
      if (!entry.base) continue;

      var maxLen = Math.max(queryBase.length, entry.base.length);
      var dist = levenshtein(queryBase, entry.base);
      var sim = maxLen > 0 ? (1 - dist / maxLen) : 0;

      // Exact token subset boost (e.g. "IWAN GUNAWAN" vs "IWAN GUNAWAN PRATAMA")
      var isSubset = false;
      if (qTokens.length > 0 && entry.tokens.length >= qTokens.length) {
        isSubset = qTokens.every(function (qt) {
          return entry.tokens.indexOf(qt) !== -1;
        });
      }

      var score = isSubset ? Math.max(sim, 0.85) : sim;
      if (isSubset || sim >= 0.72) {
        scored.push({ pg: entry.pg, score: Math.round(score * 1000) / 1000 });
      }
    }

    scored.sort(function (a, b) { return b.score - a.score; });
    return scored.slice(0, 5);
  }

  /**
   * Parse and match pasted Excel/Word/text rows of NIP, No. Rekening, or Nama against pegawaiIndex.
   */
  function matchPegawaiLines(rawText, pegawaiIndex, existingIdsSet, mode) {
    var effectiveMode = mode === 'replace' ? 'replace' : 'append';
    var existingSet = existingIdsSet instanceof Set ? existingIdsSet : new Set(Array.isArray(existingIdsSet) ? existingIdsSet.map(Number) : []);
    var seenIds = new Set(effectiveMode === 'append' ? Array.from(existingSet) : []);

    var normalizedText = String(rawText || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
    var allLines = normalizedText.split('\n').filter(function (ln) { return ln.trim() !== ''; });

    var rows = [];
    var stats = {
      total: 0,
      matchedNip: 0,
      matchedRek: 0,
      matchedNama: 0,
      fuzzy: 0,
      ambiguous: 0,
      duplicate: 0,
      unmatched: 0,
      headerSkipped: false
    };

    var startIdx = 0;
    if (allLines.length > 0 && isHeaderRow(allLines[0].split('\t'))) {
      startIdx = 1;
      stats.headerSkipped = true;
    }

    for (var i = startIdx; i < allLines.length; i++) {
      var lineRaw = allLines[i].trim();
      var cells = lineRaw.split('\t').map(function (c) { return c.replace(/\u00A0/g, ' ').trim(); });
      var lineNo = rows.length + 1;
      stats.total++;

      var matchedPg = null;
      var matchBy = '';
      var hint = '';

      // 1. Check every cell for unique NIP exact match
      for (var c = 0; c < cells.length; c++) {
        var digits = normalizeDigits(cells[c]);
        if (digits.length >= 12 && pegawaiIndex.byNip.has(digits)) {
          matchedPg = pegawaiIndex.byNip.get(digits);
          matchBy = 'nip';
          break;
        }
      }

      // 2. Check every cell for unique No. Rekening exact match
      if (!matchedPg) {
        for (var r = 0; r < cells.length; r++) {
          var rekDigits = normalizeDigits(cells[r]);
          if (rekDigits.length >= 8 && pegawaiIndex.byRek.has(rekDigits)) {
            matchedPg = pegawaiIndex.byRek.get(rekDigits);
            matchBy = 'rekening';
            break;
          }
        }
      }

      if (matchedPg) {
        var mId = Number(matchedPg.id_pegawai);
        if (seenIds.has(mId)) {
          stats.duplicate++;
          rows.push({
            lineNo: lineNo,
            raw: lineRaw,
            status: 'duplicate',
            matchBy: matchBy,
            selectedId: 0,
            matchedPegawai: matchedPg,
            duplicateOfExisting: effectiveMode === 'append' && existingSet.has(mId),
            candidates: [],
            hint: '',
            skipped: true
          });
        } else {
          seenIds.add(mId);
          if (matchBy === 'nip') stats.matchedNip++;
          else stats.matchedRek++;
          rows.push({
            lineNo: lineNo,
            raw: lineRaw,
            status: 'matched',
            matchBy: matchBy,
            selectedId: mId,
            matchedPegawai: matchedPg,
            duplicateOfExisting: false,
            candidates: [],
            hint: '',
            skipped: false
          });
        }
        continue;
      }

      // 3. Flag Excel scientific notation if no ID matched
      for (var s = 0; s < cells.length; s++) {
        if (looksLikeScientificId(cells[s])) {
          hint = 'Format ilmiah Excel terdeteksi — ubah format sel NIP/Rekening di Excel ke Text';
          break;
        }
      }

      // 4. Select best text cell candidate for Name matching (skip pure row numbers & long digit cells)
      var nameCandidate = '';
      for (var t = 0; t < cells.length; t++) {
        var cellTxt = cells[t];
        if (!cellTxt) continue;
        if (/^\d+\s*[.)\-:]?$/.test(cellTxt)) continue;
        if (looksLikeScientificId(cellTxt)) continue;
        var strippedNum = cellTxt.replace(/['\s.\-]/g, '');
        if (/^\d+$/.test(strippedNum)) continue;
        nameCandidate = cellTxt;
        break;
      }

      if (!nameCandidate) {
        stats.unmatched++;
        rows.push({
          lineNo: lineNo,
          raw: lineRaw,
          status: 'unmatched',
          matchBy: '',
          selectedId: 0,
          matchedPegawai: null,
          duplicateOfExisting: false,
          candidates: [],
          hint: hint,
          skipped: false
        });
        continue;
      }

      var exactKey = normalizeName(nameCandidate, false);
      var baseKey = normalizeName(nameCandidate, true);

      var exactHits = pegawaiIndex.byExactName.get(exactKey) || [];
      if (exactHits.length === 1) {
        var ePg = exactHits[0];
        var eId = Number(ePg.id_pegawai);
        if (seenIds.has(eId)) {
          stats.duplicate++;
          rows.push({
            lineNo: lineNo,
            raw: lineRaw,
            status: 'duplicate',
            matchBy: 'nama',
            selectedId: 0,
            matchedPegawai: ePg,
            duplicateOfExisting: effectiveMode === 'append' && existingSet.has(eId),
            candidates: [],
            hint: '',
            skipped: true
          });
        } else {
          seenIds.add(eId);
          stats.matchedNama++;
          rows.push({
            lineNo: lineNo,
            raw: lineRaw,
            status: 'matched',
            matchBy: 'nama',
            selectedId: eId,
            matchedPegawai: ePg,
            duplicateOfExisting: false,
            candidates: [],
            hint: '',
            skipped: false
          });
        }
        continue;
      }
      if (exactHits.length > 1) {
        stats.ambiguous++;
        rows.push({
          lineNo: lineNo,
          raw: lineRaw,
          status: 'ambiguous',
          matchBy: 'nama',
          selectedId: 0,
          matchedPegawai: null,
          duplicateOfExisting: false,
          candidates: exactHits.map(function (pg) { return { pg: pg, score: 1 }; }),
          hint: 'Ditemukan lebih dari 1 pegawai dengan nama sama',
          skipped: false
        });
        continue;
      }

      var baseHits = pegawaiIndex.byBaseName.get(baseKey) || [];
      if (baseHits.length === 1) {
        var bPg = baseHits[0];
        var bId = Number(bPg.id_pegawai);
        if (seenIds.has(bId)) {
          stats.duplicate++;
          rows.push({
            lineNo: lineNo,
            raw: lineRaw,
            status: 'duplicate',
            matchBy: 'nama_tanpa_gelar',
            selectedId: 0,
            matchedPegawai: bPg,
            duplicateOfExisting: effectiveMode === 'append' && existingSet.has(bId),
            candidates: [],
            hint: '',
            skipped: true
          });
        } else {
          seenIds.add(bId);
          stats.matchedNama++;
          rows.push({
            lineNo: lineNo,
            raw: lineRaw,
            status: 'matched',
            matchBy: 'nama_tanpa_gelar',
            selectedId: bId,
            matchedPegawai: bPg,
            duplicateOfExisting: false,
            candidates: [],
            hint: '',
            skipped: false
          });
        }
        continue;
      }
      if (baseHits.length > 1) {
        stats.ambiguous++;
        rows.push({
          lineNo: lineNo,
          raw: lineRaw,
          status: 'ambiguous',
          matchBy: 'nama_tanpa_gelar',
          selectedId: 0,
          matchedPegawai: null,
          duplicateOfExisting: false,
          candidates: baseHits.map(function (pg) { return { pg: pg, score: 0.99 }; }),
          hint: 'Ditemukan lebih dari 1 pegawai dengan nama dasar sama',
          skipped: false
        });
        continue;
      }

      var fuzzyHits = findFuzzyCandidates(baseKey, pegawaiIndex);
      if (fuzzyHits.length > 0) {
        var bestPg = fuzzyHits[0].pg;
        stats.fuzzy++;
        rows.push({
          lineNo: lineNo,
          raw: lineRaw,
          status: 'fuzzy',
          matchBy: 'mirip',
          selectedId: Number(bestPg.id_pegawai),
          matchedPegawai: bestPg,
          duplicateOfExisting: false,
          candidates: fuzzyHits,
          hint: 'Cocok mirip — mohon periksa kembali',
          skipped: false
        });
      } else {
        stats.unmatched++;
        rows.push({
          lineNo: lineNo,
          raw: lineRaw,
          status: 'unmatched',
          matchBy: '',
          selectedId: 0,
          matchedPegawai: null,
          duplicateOfExisting: false,
          candidates: [],
          hint: hint,
          skipped: false
        });
      }
    }

    return { rows: rows, stats: stats };
  }

  /**
   * Parse clipboard text from Excel/Sheets into a 2D array, preserving blank rows in the middle
   * and stripping only trailing empty newline(s).
   */
  function parseExcelClipboardMatrix(rawText) {
    var text = String(rawText || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
    var lines = text.split('\n');
    while (lines.length > 0 && lines[lines.length - 1] === '') {
      lines.pop();
    }
    if (lines.length === 0) return [];
    return lines.map(function (ln) { return ln.split('\t'); });
  }

  var api = {
    parseRupiahInt: parseRupiahInt,
    parseSignedRupiahInt: parseSignedRupiahInt,
    formatRupiahInt: formatRupiahInt,
    formatMoneyInputLive: formatMoneyInputLive,
    normalizeDigits: normalizeDigits,
    looksLikeScientificId: looksLikeScientificId,
    normalizeName: normalizeName,
    buildPegawaiIndex: buildPegawaiIndex,
    matchPegawaiLines: matchPegawaiLines,
    parseExcelClipboardMatrix: parseExcelClipboardMatrix
  };

  if (global) {
    global.SppdSmartGrid = api;
  }
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
})(typeof window !== 'undefined' ? window : null);
