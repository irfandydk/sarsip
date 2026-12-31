<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('Model')) {
    require_once $sarsipRoot . '/core/Model.php';
}
if (!class_exists('MasterMakModel')) {
    require_once $sarsipRoot . '/models/MasterMakModel.php';
}

/**
 * Pure-PHP parser for SAKTI / DIPA "RINCIAN KERTAS KERJA SATKER" (RKKS) PDF files.
 * Extracts the complete hierarchy:
 *   Program -> Kegiatan -> KRO -> RO -> Komponen -> Subkomponen -> Akun/MAK -> Detail Akun.
 *
 * Requires zero external OS/Python binaries.
 */
final class RkksParserService
{
    private const MAX_PDF_BYTES = 20 * 1024 * 1024;
    private const DEFAULT_DIVIDERS = [81.5, 281.5, 341.5, 416.5, 525.5, 551.5];

    /**
     * @return array{meta: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public static function parsePdfFile(
        string $filePath,
        ?string $prefixFilter = '5241',
        ?int $overrideTahun = null,
        ?string $excludePrefix = null
    ): array {
        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException('Berkas PDF RKKS tidak ditemukan atau tidak dapat dibaca.');
        }

        $size = filesize($filePath);
        if ($size === false || $size <= 0) {
            throw new InvalidArgumentException('Berkas PDF RKKS kosong.');
        }
        if ($size > self::MAX_PDF_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas PDF RKKS melebihi batas maksimal 20 MB.');
        }

        $bytes = file_get_contents($filePath);
        if ($bytes === false) {
            throw new InvalidArgumentException('Gagal membaca isi berkas PDF RKKS.');
        }

        return self::parsePdfBinary($bytes, $prefixFilter, $overrideTahun, $excludePrefix);
    }

    /**
     * @return array{meta: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public static function parsePdfBinary(
        string $pdfBytes,
        ?string $prefixFilter = '5241',
        ?int $overrideTahun = null,
        ?string $excludePrefix = null
    ): array {
        $byteLen = strlen($pdfBytes);
        if ($byteLen === 0) {
            throw new InvalidArgumentException('Data PDF RKKS kosong.');
        }
        if ($byteLen > self::MAX_PDF_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas PDF RKKS melebihi batas maksimal 20 MB.');
        }
        if (!str_starts_with(ltrim($pdfBytes), '%PDF-')) {
            throw new InvalidArgumentException('Berkas yang diunggah bukan format PDF yang valid.');
        }

        $prefixes = self::parsePrefixFilter($prefixFilter);
        $excludePrefixes = self::parsePrefixFilter($excludePrefix);
        $objects = self::parseObjects($pdfBytes);
        $pageIds = self::resolvePageObjectIds($objects);

        if ($pageIds === []) {
            throw new InvalidArgumentException('Struktur halaman PDF RKKS tidak ditemukan.');
        }

        $allRows = [];
        $tahunDetected = null;
        $satkerKode = null;
        $satkerNama = null;
        $alokasiSatker = 0.0;

        foreach ($pageIds as $pIdx => $pid) {
            $pageNo = $pIdx + 1;
            $stream = self::extractPageStream($objects, $pid);
            if ($stream === '') {
                continue;
            }

            $pageItems = self::extractTextItems($stream, $pageNo);
            if ($pageItems === []) {
                continue;
            }

            if ($pageNo === 1) {
                [$tahunDetected, $satkerKode, $satkerNama, $alokasiSatker] = self::extractHeaderMetadata($pageItems);
            } elseif ($tahunDetected === null) {
                [$tCand] = self::extractHeaderMetadata($pageItems);
                if ($tCand !== null) {
                    $tahunDetected = $tCand;
                }
            }

            $layout = self::detectTableLayout($stream);
            $tableItems = array_values(array_filter(
                $pageItems,
                static fn (array $it): bool => $it['y'] < $layout['yMax'] + 0.5 && $it['y'] > $layout['yMin'] - 2.0
            ));

            usort($tableItems, static function (array $a, array $b): int {
                $cmpY = $b['y'] <=> $a['y'];
                return $cmpY !== 0 ? $cmpY : ($a['x'] <=> $b['x']);
            });

            $rows = [];
            foreach ($tableItems as $it) {
                $placed = false;
                foreach ($rows as &$row) {
                    if (abs($row['y'] - $it['y']) <= 4.5) {
                        $row['cells'][] = $it;
                        $placed = true;
                        break;
                    }
                }
                unset($row);
                if (!$placed) {
                    $rows[] = [
                        'page' => $pageNo,
                        'y' => $it['y'],
                        'dividers' => $layout['dividers'],
                        'cells' => [$it],
                    ];
                }
            }

            foreach ($rows as $r) {
                $allRows[] = $r;
            }
        }

        $tahun = ($overrideTahun !== null && $overrideTahun >= 2000 && $overrideTahun <= 2155)
            ? $overrideTahun
            : ($tahunDetected ?? (class_exists('SppdModel') ? SppdModel::currentYearWita() : (int) date('Y')));

        $accounts = self::extractHierarchyAccounts($allRows, $tahun);
        if ($accounts === []) {
            throw new InvalidArgumentException(
                'Tidak ditemukan kode akun 6 digit pada PDF ini. Pastikan dokumen adalah Rincian Kertas Kerja Satker (RKKS) berbasis teks.'
            );
        }

        $totalPaguAll = 0.0;
        $detailMismatchCount = 0;
        foreach ($accounts as $acc) {
            $totalPaguAll += (float) $acc['pagu_anggaran'];
            $detSum = 0.0;
            foreach ($acc['details'] as $det) {
                $detSum += (float) $det['jumlah'];
            }
            if ($acc['details'] !== [] && abs($detSum - (float) $acc['pagu_anggaran']) > 1.0) {
                $detailMismatchCount++;
            }
        }

        // Apply exclude prefix filter first (e.g. '51' for Belanja Pegawai/Gaji), then include prefix filter
        $filtered = [];
        foreach ($accounts as $acc) {
            $kodeMak = (string) $acc['kode_mak'];
            if ($excludePrefixes !== []) {
                $excluded = false;
                foreach ($excludePrefixes as $exPrefix) {
                    if (str_starts_with($kodeMak, $exPrefix)) {
                        $excluded = true;
                        break;
                    }
                }
                if ($excluded) {
                    continue;
                }
            }
            if ($prefixes === []) {
                $filtered[] = $acc;
                continue;
            }
            foreach ($prefixes as $prefix) {
                if (str_starts_with($kodeMak, $prefix)) {
                    $filtered[] = $acc;
                    break;
                }
            }
        }

        // Consolidate duplicate (kode_akun, tahun_anggaran) across tranches (e.g. Base Line + SABA)
        $consolidated = self::consolidateAccounts($filtered);

        $totalPaguFiltered = 0.0;
        $totalPaguAktif = 0.0;
        $totalPaguBlokir = 0.0;
        $blokirCount = 0;
        foreach ($consolidated as $item) {
            $pagu = (float) $item['pagu_anggaran'];
            $totalPaguFiltered += $pagu;
            if ((int) $item['is_blokir'] === 1) {
                $totalPaguBlokir += $pagu;
                $blokirCount++;
            } else {
                $totalPaguAktif += $pagu;
            }
        }

        return [
            'meta' => [
                'tahun_anggaran' => $tahun,
                'tahun_detected' => $tahunDetected,
                'satker_kode' => $satkerKode,
                'satker_nama' => $satkerNama,
                'alokasi_satker' => round($alokasiSatker, 2),
                'page_count' => count($pageIds),
                'prefix_filter' => implode(',', $prefixes),
                'exclude_prefix' => implode(',', $excludePrefixes),
                'total_accounts_all' => count($accounts),
                'total_accounts_consolidated' => count(self::consolidateAccounts($accounts)),
                'total_pagu_all' => round($totalPaguAll, 2),
                'total_accounts_filtered' => count($consolidated),
                'total_pagu_filtered' => round($totalPaguFiltered, 2),
                'total_pagu_aktif_filtered' => round($totalPaguAktif, 2),
                'total_pagu_blokir_filtered' => round($totalPaguBlokir, 2),
                'blokir_count_filtered' => $blokirCount,
                'detail_mismatch_count' => $detailMismatchCount,
            ],
            'items' => $consolidated,
        ];
    }

    /**
     * @return string[]
     */
    private static function parsePrefixFilter(?string $raw): array
    {
        if ($raw === null) {
            return [];
        }
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', $trimmed) ?: [];
        $valid = [];
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (preg_match('/^\d{1,6}$/', $p) !== 1) {
                throw new InvalidArgumentException('Filter awalan akun harus berupa angka (maksimal 6 digit), contoh: 5241 atau 52.');
            }
            if (!in_array($p, $valid, true)) {
                $valid[] = $p;
            }
        }

        return $valid;
    }

    /**
     * @return array<int, string>
     */
    private static function parseObjects(string $pdfBytes): array
    {
        $objects = [];
        if (preg_match_all('/(\d+)\s+\d+\s+obj\b(.*?)endobj/s', $pdfBytes, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $objects[(int) $m[1]] = $m[2];
            }
        }
        return $objects;
    }

    /**
     * @param array<int, string> $objects
     * @return int[]
     */
    private static function resolvePageObjectIds(array $objects): array
    {
        $rootPagesId = null;
        foreach ($objects as $body) {
            if (
                preg_match('/\/Type\s*\/Catalog\b/', $body) === 1
                && preg_match('/\/Pages\s+(\d+)\s+\d+\s+R/', $body, $pm) === 1
            ) {
                $rootPagesId = (int) $pm[1];
                break;
            }
        }

        $pageIds = [];
        $visited = [];

        if ($rootPagesId !== null) {
            $walk = static function (int $id) use (&$walk, &$objects, &$pageIds, &$visited): void {
                if (isset($visited[$id])) {
                    return;
                }
                $visited[$id] = true;
                $body = $objects[$id] ?? '';
                if ($body === '') {
                    return;
                }
                if (
                    preg_match('/\/Type\s*\/Pages\b/', $body) === 1
                    && preg_match('/\/Kids\s*\[(.*?)\]/s', $body, $km) === 1
                ) {
                    if (preg_match_all('/(\d+)\s+\d+\s+R/', $km[1], $kids)) {
                        foreach ($kids[1] as $kid) {
                            $walk((int) $kid);
                        }
                    }
                } elseif (preg_match('/\/Type\s*\/Page\b(?!s)/', $body) === 1) {
                    $pageIds[] = $id;
                }
            };
            $walk($rootPagesId);
        }

        if ($pageIds === []) {
            ksort($objects);
            foreach ($objects as $id => $body) {
                if (preg_match('/\/Type\s*\/Page\b(?!s)/', $body) === 1) {
                    $pageIds[] = (int) $id;
                }
            }
        }

        return $pageIds;
    }

    /**
     * @param array<int, string> $objects
     */
    private static function extractPageStream(array $objects, int $pageObjId): string
    {
        $body = $objects[$pageObjId] ?? '';
        if ($body === '') {
            return '';
        }

        $contentIds = [];
        if (preg_match('/\/Contents\s+(\d+)\s+\d+\s+R/', $body, $cm) === 1) {
            $contentIds[] = (int) $cm[1];
        } elseif (preg_match('/\/Contents\s*\[(.*?)\]/s', $body, $cm) === 1) {
            if (preg_match_all('/(\d+)\s+\d+\s+R/', $cm[1], $cids)) {
                foreach ($cids[1] as $cid) {
                    $contentIds[] = (int) $cid;
                }
            }
        }

        $combined = '';
        foreach ($contentIds as $cid) {
            $sObj = $objects[$cid] ?? '';
            if ($sObj === '') {
                continue;
            }
            if (preg_match('/stream\r?\n(.*?)\r?\nendstream/s', $sObj, $sm) !== 1) {
                continue;
            }
            $raw = $sm[1];
            $isFlate = preg_match('/\/FlateDecode\b/', $sObj) === 1;
            $decoded = @gzuncompress($raw);
            if ($decoded === false) {
                $decoded = @gzinflate($raw);
            }
            if ($decoded !== false) {
                $combined .= $decoded . "\n";
            } elseif (!$isFlate) {
                $combined .= $raw . "\n";
            }
        }

        return $combined;
    }

    /**
     * @return array<int, array{page: int, x: float, y: float, t: string}>
     */
    private static function extractTextItems(string $stream, int $pageNo): array
    {
        $items = [];
        if (!preg_match_all('/BT\b(.*?)ET\b/s', $stream, $blocks)) {
            return $items;
        }

        $tokenPattern = '/([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+Tm'
            . '|([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+T[dD]'
            . '|(T\*)'
            . '|\(((?:\\\\.|[^\\\\()])*)\)\s*Tj'
            . '|\[(.*?)\]\s*TJ'
            . '|<([0-9A-Fa-f\s]+)>\s*Tj/s';

        foreach ($blocks[1] as $blk) {
            if (!preg_match_all($tokenPattern, $blk, $matches, PREG_SET_ORDER)) {
                continue;
            }

            $curParts = [];
            $curX = 0.0;
            $curY = 0.0;
            $startX = 0.0;
            $startY = 0.0;
            $hasStart = false;

            $flush = static function () use (&$items, &$curParts, &$startX, &$startY, &$hasStart, $pageNo): void {
                if ($curParts === []) {
                    return;
                }
                $text = self::normalizeText(implode('', $curParts));
                if ($text !== '') {
                    $items[] = [
                        'page' => $pageNo,
                        'x' => round($startX, 1),
                        'y' => round($startY, 1),
                        't' => $text,
                    ];
                }
                $curParts = [];
                $hasStart = false;
            };

            foreach ($matches as $tok) {
                if (isset($tok[1]) && $tok[1] !== '') {
                    // Tm: absolute text matrix
                    $flush();
                    $curX = $startX = (float) $tok[5];
                    $curY = $startY = (float) $tok[6];
                    $hasStart = true;
                } elseif (isset($tok[7]) && $tok[7] !== '') {
                    // Td / TD: relative move
                    $dx = (float) $tok[7];
                    $dy = (float) $tok[8];
                    if (abs($dy) > 1.5 && $curParts !== []) {
                        $curParts[] = ' ';
                    }
                    $curX += $dx;
                    $curY += $dy;
                    if (!$hasStart) {
                        $startX = $curX;
                        $startY = $curY;
                        $hasStart = true;
                    }
                } elseif (isset($tok[9]) && $tok[9] === 'T*') {
                    if ($curParts !== []) {
                        $curParts[] = ' ';
                    }
                } elseif (isset($tok[10]) && $tok[10] !== '') {
                    $curParts[] = self::decodePdfLiteralString($tok[10]);
                } elseif (isset($tok[11]) && $tok[11] !== '') {
                    $curParts[] = self::decodePdfTjArray($tok[11]);
                } elseif (isset($tok[12]) && $tok[12] !== '') {
                    $curParts[] = self::decodePdfHexString($tok[12]);
                }
            }

            $flush();
        }

        return $items;
    }

    private static function decodePdfLiteralString(string $s): string
    {
        $out = '';
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $ch = $s[$i];
            if ($ch === '\\' && $i + 1 < $len) {
                $next = $s[$i + 1];
                if ($next === 'n') {
                    $out .= "\n";
                    $i++;
                } elseif ($next === 'r') {
                    $out .= "\r";
                    $i++;
                } elseif ($next === 't') {
                    $out .= "\t";
                    $i++;
                } elseif ($next === 'b') {
                    $out .= "\x08";
                    $i++;
                } elseif ($next === 'f') {
                    $out .= "\x0C";
                    $i++;
                } elseif ($next === '(' || $next === ')' || $next === '\\') {
                    $out .= $next;
                    $i++;
                } elseif ($next === "\r" || $next === "\n") {
                    $i++;
                    if ($next === "\r" && $i + 1 < $len && $s[$i + 1] === "\n") {
                        $i++;
                    }
                } elseif ($next >= '0' && $next <= '7') {
                    $oct = $next;
                    $i++;
                    for ($k = 0; $k < 2 && $i + 1 < $len && $s[$i + 1] >= '0' && $s[$i + 1] <= '7'; $k++) {
                        $oct .= $s[++$i];
                    }
                    $out .= chr((int) octdec($oct));
                } else {
                    $out .= $next;
                    $i++;
                }
            } else {
                $out .= $ch;
            }
        }
        return self::ensureUtf8($out);
    }

    private static function decodePdfTjArray(string $rawArray): string
    {
        $out = '';
        if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)|<([0-9A-Fa-f\s]+)>|([+-]?\d+(?:\.\d+)?)/s', $rawArray, $parts, PREG_SET_ORDER)) {
            foreach ($parts as $p) {
                if (isset($p[1]) && $p[1] !== '') {
                    $out .= self::decodePdfLiteralString($p[1]);
                } elseif (isset($p[2]) && $p[2] !== '') {
                    $out .= self::decodePdfHexString($p[2]);
                } elseif (isset($p[3]) && $p[3] !== '' && (float) $p[3] < -180.0) {
                    $out .= ' ';
                }
            }
        }
        return $out;
    }

    private static function decodePdfHexString(string $hexRaw): string
    {
        $hex = preg_replace('/\s+/', '', $hexRaw) ?? '';
        if ($hex === '') {
            return '';
        }
        if (strlen($hex) % 2 === 1) {
            $hex .= '0';
        }
        $bin = @hex2bin($hex);
        if ($bin === false) {
            return '';
        }
        if (str_starts_with($bin, "\xFE\xFF")) {
            return (string) mb_convert_encoding(substr($bin, 2), 'UTF-8', 'UTF-16BE');
        }
        return self::ensureUtf8($bin);
    }

    private static function ensureUtf8(string $s): string
    {
        if (mb_check_encoding($s, 'UTF-8')) {
            return $s;
        }
        return (string) mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    }

    private static function normalizeText(string $s): string
    {
        $s = str_replace(["\r", "\n", "\t", "\xC2\xA0"], ' ', $s);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        return trim($s);
    }

    /**
     * @param array<int, array{page: int, x: float, y: float, t: string}> $pageItems
     * @return array{0: ?int, 1: ?string, 2: ?string, 3: float}
     */
    private static function extractHeaderMetadata(array $pageItems): array
    {
        $tahun = null;
        $satkerKode = null;
        $satkerNama = null;
        $alokasi = 0.0;

        // Cluster header items (y >= 699) into horizontal lines for reliable key-value lookup
        $headerItems = array_values(array_filter($pageItems, static fn (array $it): bool => $it['y'] >= 699.0));
        usort($headerItems, static function (array $a, array $b): int {
            $cmpY = $b['y'] <=> $a['y'];
            return $cmpY !== 0 ? $cmpY : ($a['x'] <=> $b['x']);
        });

        $lines = [];
        foreach ($headerItems as $it) {
            $placed = false;
            foreach ($lines as &$line) {
                if (abs($line['y'] - $it['y']) <= 3.5) {
                    $line['text'] .= ' ' . $it['t'];
                    $placed = true;
                    break;
                }
            }
            unset($line);
            if (!$placed) {
                $lines[] = ['y' => $it['y'], 'text' => $it['t']];
            }
        }

        foreach ($lines as $line) {
            $t = self::normalizeText($line['text']);
            if ($tahun === null && preg_match('/RINCIAN KERTAS KERJA SATKER T\.?A\.?\s*(\d{4})/i', $t, $ym) === 1) {
                $tahun = (int) $ym[1];
            } elseif ($tahun === null && preg_match('/PERHITUNGAN TAHUN\s*(\d{4})/i', $t, $ym2) === 1) {
                $tahun = (int) $ym2[1];
            }

            if ($satkerKode === null && preg_match('/UNIT KERJA\s*\((\d+)\)\s*(.+)$/i', $t, $sm) === 1) {
                $satkerKode = trim($sm[1]);
                $satkerNama = trim($sm[2]);
            }

            if ($alokasi <= 0.0 && preg_match('/ALOKASI\s*Rp\.?\s*([\d.,]+)/i', $t, $am) === 1) {
                $alokasi = self::parseMoney($am[1]);
            }
        }

        return [$tahun, $satkerKode, $satkerNama, $alokasi];
    }

    /**
     * Detect table divider X positions & Y bounds from vertical line strokes.
     *
     * @return array{dividers: float[], yMin: float, yMax: float}
     */
    private static function detectTableLayout(string $stream): array
    {
        $pattern = '/([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+m\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+l\s+S/s';
        $verticals = [];
        if (preg_match_all($pattern, $stream, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $x1 = (float) $m[1];
                $y1 = (float) $m[2];
                $x2 = (float) $m[3];
                $y2 = (float) $m[4];
                if (abs($x1 - $x2) <= 0.5 && abs($y1 - $y2) > 100.0) {
                    $verticals[] = [
                        'x' => round($x1, 1),
                        'yMin' => min($y1, $y2),
                        'yMax' => max($y1, $y2),
                    ];
                }
            }
        }

        // Deduplicate by X position within 1.5pt
        $unique = [];
        foreach ($verticals as $v) {
            $found = false;
            foreach ($unique as $ux) {
                if (abs($ux['x'] - $v['x']) <= 1.5) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $unique[] = $v;
            }
        }

        usort($unique, static fn (array $a, array $b): int => $a['x'] <=> $b['x']);

        if (count($unique) === 6) {
            $dividers = array_map(static fn (array $v): float => $v['x'], $unique);
            $yMin = min(array_column($unique, 'yMin'));
            $yMax = max(array_column($unique, 'yMax'));
            return [
                'dividers' => $dividers,
                'yMin' => $yMin,
                'yMax' => $yMax,
            ];
        }

        return [
            'dividers' => self::DEFAULT_DIVIDERS,
            'yMin' => 172.0,
            'yMax' => 699.0,
        ];
    }

    /**
     * @param array<int, array{page: int, y: float, dividers: float[], cells: array<int, array{page: int, x: float, y: float, t: string}>}> $allRows
     * @return array<int, array<string, mixed>>
     */
    private static function extractHierarchyAccounts(array $allRows, int $tahun): array
    {
        $ctx = [
            'kode_program' => '',
            'uraian_program' => '',
            'kode_kegiatan' => '',
            'uraian_kegiatan' => '',
            'kode_kro' => '',
            'uraian_kro' => '',
            'uraian_kro_raw' => '',
            'sumber_alokasi' => '',
            'kode_ro' => '',
            'uraian_ro' => '',
            'kode_komponen' => '',
            'uraian_komponen' => '',
            'kode_subkomponen' => '',
            'uraian_subkomponen' => '',
        ];

        $accounts = [];
        $curAccIdx = null;
        $lastLevel = null;

        foreach ($allRows as $r) {
            $div = $r['dividers'];
            $dashMin = $div[0] + 2.0;
            $dashMax = $div[0] + 14.0;
            $detailMinX = $div[0] + 14.5;

            $col1 = [];
            $col2 = [];
            $col2Detail = [];
            $hasDash = false;
            $col3 = [];
            $col4 = [];
            $col5 = [];
            $col5b = [];
            $col6 = [];

            foreach ($r['cells'] as $c) {
                $x = $c['x'];
                $t = $c['t'];
                if ($x < $div[0]) {
                    $col1[] = $t;
                } elseif ($x < $div[1]) {
                    if ($t === '-' && $x >= $dashMin && $x <= $dashMax) {
                        $hasDash = true;
                    } elseif ($x >= $detailMinX) {
                        $col2Detail[] = $t;
                    } else {
                        $col2[] = $t;
                    }
                } elseif ($x < $div[2]) {
                    $col3[] = $t;
                } elseif ($x < $div[3]) {
                    $col4[] = $t;
                } elseif ($x < $div[4]) {
                    $col5[] = $t;
                } elseif ($x < $div[5]) {
                    $col5b[] = $t;
                } else {
                    $col6[] = $t;
                }
            }

            $c1 = self::normalizeText(implode(' ', $col1));
            $c2 = self::normalizeText(implode(' ', $col2));
            $c2d = self::normalizeText(implode(' ', $col2Detail));
            $c3 = self::normalizeText(implode(' ', $col3));
            $c4 = self::normalizeText(implode(' ', $col4));
            $c5 = self::normalizeText(implode(' ', $col5));
            $c5b = self::normalizeText(implode(' ', $col5b));
            $c6 = self::normalizeText(implode(' ', $col6));

            if ($c1 === '' && $c2 === '' && $c2d === '' && $c3 === '' && $c4 === '' && $c5 === '') {
                continue;
            }

            // Skip helper rows ("Lokasi : ..." / "(KPPN.xxx-...)")
            if ($c1 === '' && (stripos($c2, 'Lokasi :') === 0 || stripos($c2, '(KPPN.') === 0)) {
                continue;
            }

            if (preg_match('/^\d{3}\.\d{2}\.[A-Z0-9]{2}$/', $c1) === 1) {
                $ctx['kode_program'] = $c1;
                $ctx['uraian_program'] = $c2;
                $ctx['kode_kegiatan'] = $ctx['uraian_kegiatan'] = '';
                $ctx['kode_kro'] = $ctx['uraian_kro'] = $ctx['uraian_kro_raw'] = $ctx['sumber_alokasi'] = '';
                $ctx['kode_ro'] = $ctx['uraian_ro'] = '';
                $ctx['kode_komponen'] = $ctx['uraian_komponen'] = '';
                $ctx['kode_subkomponen'] = $ctx['uraian_subkomponen'] = '';
                $curAccIdx = null;
                $lastLevel = 'program';
            } elseif (preg_match('/^\d{4}$/', $c1) === 1) {
                $ctx['kode_kegiatan'] = $c1;
                $ctx['uraian_kegiatan'] = $c2;
                $ctx['kode_kro'] = $ctx['uraian_kro'] = $ctx['uraian_kro_raw'] = $ctx['sumber_alokasi'] = '';
                $ctx['kode_ro'] = $ctx['uraian_ro'] = '';
                $ctx['kode_komponen'] = $ctx['uraian_komponen'] = '';
                $ctx['kode_subkomponen'] = $ctx['uraian_subkomponen'] = '';
                $curAccIdx = null;
                $lastLevel = 'kegiatan';
            } elseif (preg_match('/^\d{4}\.[A-Z]{3}$/', $c1) === 1) {
                $ctx['kode_kro'] = $c1;
                $ctx['uraian_kro_raw'] = $c2;
                [$uKro, $sumber] = self::splitKroBracket($c2);
                $ctx['uraian_kro'] = $uKro;
                $ctx['sumber_alokasi'] = $sumber;
                $ctx['kode_ro'] = $ctx['uraian_ro'] = '';
                $ctx['kode_komponen'] = $ctx['uraian_komponen'] = '';
                $ctx['kode_subkomponen'] = $ctx['uraian_subkomponen'] = '';
                $curAccIdx = null;
                $lastLevel = 'kro';
            } elseif (preg_match('/^\d{4}\.[A-Z]{3}\.[A-Z0-9]{3}$/', $c1) === 1) {
                $ctx['kode_ro'] = $c1;
                $ctx['uraian_ro'] = $c2;
                $ctx['kode_komponen'] = $ctx['uraian_komponen'] = '';
                $ctx['kode_subkomponen'] = $ctx['uraian_subkomponen'] = '';
                $curAccIdx = null;
                $lastLevel = 'ro';
            } elseif (preg_match('/^\d{3}$/', $c1) === 1) {
                $ctx['kode_komponen'] = $c1;
                $ctx['uraian_komponen'] = $c2;
                $ctx['kode_subkomponen'] = $ctx['uraian_subkomponen'] = '';
                $curAccIdx = null;
                $lastLevel = 'komponen';
            } elseif (preg_match('/^[A-Z]{1,2}$/', $c1) === 1) {
                $ctx['kode_subkomponen'] = $c1;
                $ctx['uraian_subkomponen'] = $c2;
                $curAccIdx = null;
                $lastLevel = 'subkomponen';
            } elseif (preg_match('/^\d{6}$/', $c1) === 1) {
                $segments = array_values(array_filter([
                    $ctx['kode_ro'] !== '' ? $ctx['kode_ro'] : ($ctx['kode_kro'] !== '' ? $ctx['kode_kro'] : $ctx['kode_kegiatan']),
                    $ctx['kode_komponen'],
                    $ctx['kode_subkomponen'],
                    $c1,
                ], static fn (string $v): bool => $v !== ''));
                $fullCode = implode('.', $segments);
                $accounts[] = [
                    'kode_akun' => $fullCode,
                    'kode_mak' => $c1,
                    'uraian_akun' => $c2,
                    'uraian' => '',
                    'tahun_anggaran' => $tahun,
                    'pagu_anggaran' => self::parseMoney($c5),
                    'is_active' => 1,
                    'kode_program' => $ctx['kode_program'],
                    'uraian_program' => $ctx['uraian_program'],
                    'kode_kegiatan' => $ctx['kode_kegiatan'],
                    'uraian_kegiatan' => $ctx['uraian_kegiatan'],
                    'kode_kro' => $ctx['kode_kro'],
                    'uraian_kro' => $ctx['uraian_kro'],
                    'kode_ro' => $ctx['kode_ro'],
                    'uraian_ro' => $ctx['uraian_ro'],
                    'kode_komponen' => $ctx['kode_komponen'],
                    'uraian_komponen' => $ctx['uraian_komponen'],
                    'kode_subkomponen' => $ctx['kode_subkomponen'],
                    'uraian_subkomponen' => $ctx['uraian_subkomponen'],
                    'sumber_alokasi' => $ctx['sumber_alokasi'],
                    'sumber_dana' => $c6,
                    'is_blokir' => ($c5b !== '') ? 1 : 0,
                    'details' => [],
                ];
                $curAccIdx = count($accounts) - 1;
                $lastLevel = 'akun';
            } elseif ($curAccIdx !== null && ($hasDash || ($c2d !== '' && $c5 !== ''))) {
                $isBlokirDet = ($c5b === '*');
                $accounts[$curAccIdx]['details'][] = [
                    'uraian' => $c2d !== '' ? $c2d : $c2,
                    'volume' => $c3,
                    'harga_satuan' => self::parseMoney($c4),
                    'jumlah' => self::parseMoney($c5),
                    'is_blokir' => $isBlokirDet,
                    'sumber_alokasi' => $ctx['sumber_alokasi'],
                ];
                if ($isBlokirDet) {
                    $accounts[$curAccIdx]['is_blokir'] = 1;
                }
                $lastLevel = 'detail';
            } elseif ($c1 === '' && !$hasDash && $c5 === '' && $c4 === '') {
                // Multi-line wrapped continuation
                if ($c2d !== '' && $curAccIdx !== null && $lastLevel === 'detail' && $accounts[$curAccIdx]['details'] !== []) {
                    $di = count($accounts[$curAccIdx]['details']) - 1;
                    $accounts[$curAccIdx]['details'][$di]['uraian'] = self::normalizeText(
                        $accounts[$curAccIdx]['details'][$di]['uraian'] . ' ' . $c2d
                    );
                    if ($c5b === '*') {
                        $accounts[$curAccIdx]['details'][$di]['is_blokir'] = true;
                        $accounts[$curAccIdx]['is_blokir'] = 1;
                    }
                } elseif ($c2 !== '') {
                    if ($lastLevel === 'kro') {
                        $ctx['uraian_kro_raw'] = self::normalizeText($ctx['uraian_kro_raw'] . ' ' . $c2);
                        [$uKro, $sumber] = self::splitKroBracket($ctx['uraian_kro_raw']);
                        $ctx['uraian_kro'] = $uKro;
                        $ctx['sumber_alokasi'] = $sumber;
                    } elseif (in_array($lastLevel, ['program', 'kegiatan', 'ro', 'komponen', 'subkomponen'], true)) {
                        $key = 'uraian_' . $lastLevel;
                        $ctx[$key] = self::normalizeText($ctx[$key] . ' ' . $c2);
                    } elseif ($lastLevel === 'akun' && $curAccIdx !== null) {
                        $accounts[$curAccIdx]['uraian_akun'] = self::normalizeText(
                            $accounts[$curAccIdx]['uraian_akun'] . ' ' . $c2
                        );
                    }
                }
            }
        }

        // Compose clean summary uraian for each account (max 255 chars)
        foreach ($accounts as &$acc) {
            $acc['uraian'] = self::composeUraian(
                (string) $acc['uraian_subkomponen'],
                (string) $acc['uraian_ro'],
                (string) $acc['uraian_akun']
            );
            $acc['uraian_program'] = self::clamp((string) $acc['uraian_program'], 255);
            $acc['uraian_kegiatan'] = self::clamp((string) $acc['uraian_kegiatan'], 255);
            $acc['uraian_kro'] = self::clamp((string) $acc['uraian_kro'], 255);
            $acc['uraian_ro'] = self::clamp((string) $acc['uraian_ro'], 255);
            $acc['uraian_komponen'] = self::clamp((string) $acc['uraian_komponen'], 255);
            $acc['uraian_subkomponen'] = self::clamp((string) $acc['uraian_subkomponen'], 255);
            $acc['sumber_alokasi'] = self::clamp((string) $acc['sumber_alokasi'], 150);
            $acc['sumber_dana'] = self::clamp((string) $acc['sumber_dana'], 30);
            $acc['kode_akun'] = self::clamp((string) $acc['kode_akun'], 100);
        }
        unset($acc);

        return $accounts;
    }

    /**
     * Consolidate accounts sharing the same (kode_akun, tahun_anggaran) across allocation tranches.
     *
     * @param array<int, array<string, mixed>> $accounts
     * @return array<int, array<string, mixed>>
     */
    private static function consolidateAccounts(array $accounts): array
    {
        $map = [];
        foreach ($accounts as $acc) {
            $key = $acc['tahun_anggaran'] . '|' . $acc['kode_akun'];
            if (!isset($map[$key])) {
                $map[$key] = $acc;
                continue;
            }

            $map[$key]['pagu_anggaran'] = round((float) $map[$key]['pagu_anggaran'] + (float) $acc['pagu_anggaran'], 2);
            $map[$key]['is_blokir'] = ((int) $map[$key]['is_blokir'] === 1 || (int) $acc['is_blokir'] === 1) ? 1 : 0;

            $existingDetails = is_array($map[$key]['details']) ? $map[$key]['details'] : [];
            $newDetails = is_array($acc['details']) ? $acc['details'] : [];
            $map[$key]['details'] = array_merge($existingDetails, $newDetails);

            $alokasiParts = array_values(array_unique(array_filter(array_merge(
                explode(' + ', (string) $map[$key]['sumber_alokasi']),
                [(string) $acc['sumber_alokasi']]
            ), static fn (string $v): bool => trim($v) !== '')));
            $map[$key]['sumber_alokasi'] = self::clamp(implode(' + ', $alokasiParts), 150);

            $danaParts = array_values(array_unique(array_filter(array_merge(
                explode('/', (string) $map[$key]['sumber_dana']),
                [(string) $acc['sumber_dana']]
            ), static fn (string $v): bool => trim($v) !== '')));
            $map[$key]['sumber_dana'] = self::clamp(implode('/', $danaParts), 30);
        }

        return array_values($map);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function splitKroBracket(string $raw): array
    {
        $clean = self::normalizeText($raw);
        if (preg_match('/^(.*?)\s*\[([^\]]+)\]\s*$/u', $clean, $bm) === 1) {
            return [trim($bm[1]), trim($bm[2])];
        }
        return [$clean, ''];
    }

    private static function composeUraian(string $uraianSub, string $uraianRo, string $uraianAkun): string
    {
        $sub = trim($uraianSub);
        $ro = trim($uraianRo);
        $akun = trim($uraianAkun);

        if ($sub !== '' && preg_match('/^perjalanan\s+dinas$/i', $sub) !== 1) {
            $composed = $akun !== '' ? "{$sub} — {$akun}" : $sub;
        } elseif ($ro !== '') {
            $composed = $akun !== '' ? "{$ro} — {$akun}" : $ro;
        } else {
            $composed = $akun;
        }

        return self::clamp($composed, 255);
    }

    private static function parseMoney(string $raw): float
    {
        $cleaned = preg_replace('/[^\d.,]/', '', trim($raw)) ?? '';
        if ($cleaned === '') {
            return 0.0;
        }
        try {
            return MasterMakModel::parseMoney($cleaned);
        } catch (InvalidArgumentException) {
            return 0.0;
        }
    }

    private static function clamp(string $s, int $max): string
    {
        if (mb_strlen($s, 'UTF-8') <= $max) {
            return $s;
        }
        return mb_substr($s, 0, $max, 'UTF-8');
    }
}
