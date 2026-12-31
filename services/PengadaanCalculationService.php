<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}

/**
 * Pure domain calculations for Pengadaan Barang & Jasa:
 * tax breakdown (PPN 12% tactical formula 11/12 * DPP * 12%), PPh 22/23,
 * rupiah/number sanitization, deterministic non-flat HPS/Penawaran/BAKN tables,
 * multi-category item row building, terbilang, date phrasing, and KAK stage allocation.
 */
final class PengadaanCalculationService
{
    /** @var list<float> */
    private const HPS_PCT_POOL = [0.114, 0.089, 0.106, 0.093, 0.108, 0.096, 0.104, 0.092, 0.112];

    /** @var list<float> */
    private const PEN_PCT_POOL = [0.058, 0.044, 0.053, 0.046, 0.055, 0.048, 0.052, 0.045, 0.056];

    /** @var list<string> */
    private const SUMBER_POOL = [
        'Survei Harga Pasar Setempat',
        'Katalog Elektronik / Toko Daring',
        'Survei Pasar & Daftar Harga Agen',
        'Standar Biaya & Survei Pasar',
        'Analisis Harga Satuan PPK',
    ];

    /**
     * Hitung DPP, PPN (11/12 * DPP * 12%), dan nilai kontrak secara konsisten.
     *
     * @return array{dpp: float, ppn: float, nilai_kontrak: float}
     */
    public static function calculateTaxBreakdown(float|int $nilaiKontrak, float|int $dpp = 0, float|int $ppn = 0): array
    {
        $nilaiKontrak = max(0.0, (float) $nilaiKontrak);
        $dpp = max(0.0, (float) $dpp);
        $ppn = max(0.0, (float) $ppn);

        // K4-M05: pertahankan kontrak Non-PKP tersimpan (nilai_kontrak == dpp > 0, ppn == 0).
        if ($nilaiKontrak > 0.0 && $dpp > 0.0 && $ppn === 0.0 && abs($dpp - $nilaiKontrak) <= 1.0) {
            return ['dpp' => $dpp, 'ppn' => 0.0, 'nilai_kontrak' => $nilaiKontrak];
        }

        if ($dpp > 0 && $ppn > 0) {
            $total = $dpp + $ppn;
            if ($nilaiKontrak <= 0 || abs($total - $nilaiKontrak) <= 1.0) {
                return ['dpp' => $dpp, 'ppn' => $ppn, 'nilai_kontrak' => $total];
            }
            $dpp = 0.0;
        }

        if ($dpp > 0) {
            $ppn = (float) round((11 / 12) * $dpp * 0.12);
            $nilaiKontrak = $dpp + $ppn;
            return ['dpp' => $dpp, 'ppn' => $ppn, 'nilai_kontrak' => $nilaiKontrak];
        }

        if ($nilaiKontrak > 0) {
            $dpp = (float) round($nilaiKontrak / (1 + ((11 / 12) * 0.12)));
            $ppn = $nilaiKontrak - $dpp;
            return ['dpp' => $dpp, 'ppn' => $ppn, 'nilai_kontrak' => $nilaiKontrak];
        }

        return ['dpp' => 0.0, 'ppn' => 0.0, 'nilai_kontrak' => 0.0];
    }

    /**
     * Angka bebas format (volume): "2,5", "1.234,5", "1.234.567" -> float.
     */
    public static function cleanNumberInput(mixed $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            $f = (float) $val;
            return (is_finite($f) && $f > 0.0) ? $f : 0.0;
        }
        $s = trim((string) $val);
        if ($s === '' || str_contains($s, '-') || str_contains($s, '+') || preg_match('/[a-zA-Z]/', $s) === 1) {
            return 0.0;
        }
        // K4-H03: hanya angka dengan pemisah ribuan/desimal lokal atau internasional yang valid.
        if (preg_match('/^\d+$/', $s) === 1) {
            return (float) $s;
        }
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $s) === 1) {
            $norm = str_replace('.', '', $s);
            $norm = str_replace(',', '.', $norm);
            return (float) $norm;
        }
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $s) === 1) {
            return (float) str_replace(',', '', $s);
        }
        if (preg_match('/^\d+([.,]\d+)?$/', $s) === 1) {
            return (float) str_replace(',', '.', $s);
        }
        return 0.0;
    }

    /**
     * Nominal rupiah bulat: buang "Rp"/"IDR", ekor sen (,00 / .50), lalu semua non-digit.
     * Input negatif, ilmiah (1e5), atau berkarakter asing ditolak menjadi 0 (K4-H03).
     */
    public static function cleanRupiahInput(mixed $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            $f = (float) $val;
            return (is_finite($f) && $f > 0) ? $f : 0.0;
        }
        $raw = trim((string) $val);
        if ($raw === '') {
            return 0.0;
        }
        $s = trim((string) (preg_replace('/^(rp|idr)\.?\s*/i', '', $raw) ?? $raw));
        if ($s === '' || str_contains($s, '-') || str_contains($s, '+')) {
            return 0.0;
        }
        // Hanya angka dan pemisah ribuan/desimal Indonesia/Inggris yang diterima.
        $valid = preg_match('/^\d+$/', $s) === 1
            || preg_match('/^\d{1,3}(\.\d{3})+([.,]\d{1,2})?$/', $s) === 1
            || preg_match('/^\d{1,3}(,\d{3})+([.,]\d{1,2})?$/', $s) === 1
            || preg_match('/^\d+[.,]\d{1,2}$/', $s) === 1;
        if (!$valid) {
            return 0.0;
        }
        $s = (string) (preg_replace('/[,.]\d{1,2}$/', '', $s) ?? $s);
        $s = (string) (preg_replace('/\D/', '', $s) ?? $s);
        return $s !== '' ? (float) $s : 0.0;
    }

    /**
     * Hitung PPh Badan:
     *  - barang      : PPh Pasal 22 (1,5%)
     *  - konstruksi  : PPh Final Pasal 4(2) jasa konstruksi (PP 9/2022, 1,75% kualifikasi kecil)
     *  - lainnya     : PPh Pasal 23 (2%)
     *
     * @return array{jenis: string, tarif_label: string, tarif_dec: float, nilai_pph: int, nilai_bersih: int}
     */
    public static function hitungPph(float $dpp, string $kategori, string $kualifikasi = 'kecil'): array
    {
        $kat = strtolower(trim($kategori));
        if ($kat === 'barang') {
            $jenis = 'PPh Pasal 22';
            $tarifLabel = '1,5%';
            $tarifDec = 0.015;
        } elseif ($kat === 'konstruksi') {
            // K4-M04: PPh Final Pasal 4(2) PP 9/2022 sesuai kualifikasi usaha.
            $kual = strtolower(trim($kualifikasi));
            $jenis = 'PPh Final Pasal 4(2)';
            if ($kual === 'menengah_besar') {
                $tarifLabel = '2,65%';
                $tarifDec = 0.0265;
            } elseif ($kual === 'non_sbu') {
                $tarifLabel = '4%';
                $tarifDec = 0.04;
            } else {
                $tarifLabel = '1,75%';
                $tarifDec = 0.0175;
            }
        } else {
            $jenis = 'PPh Pasal 23';
            $tarifLabel = '2%';
            $tarifDec = 0.02;
        }
        $nilaiPph = (int) round(max(0.0, $dpp) * $tarifDec);
        $nilaiBersih = max(0, (int) round(max(0.0, $dpp)) - $nilaiPph);

        return [
            'jenis' => $jenis,
            'tarif_label' => $tarifLabel,
            'tarif_dec' => $tarifDec,
            'nilai_pph' => $nilaiPph,
            'nilai_bersih' => $nilaiBersih,
        ];
    }

    /**
     * Alokasi waktu 5 tahapan pelaksanaan KAK proporsional terhadap jangka waktu kontrak.
     *
     * @return list<string>
     */
    public static function alokasiTahap(int $hari, string $kategori = 'barang'): array
    {
        $hari = max(1, $hari);
        $batas = match ($kategori) {
            'konstruksi' => [3, 15, 26, 28, 30],
            'konsultansi' => [5, 14, 22, 27, 30],
            'jasa_lainnya' => [2, 27, 28, 29, 30],
            default => [3, 18, 25, 28, 30],
        };

        $hasil = [];
        $awal = 1;
        $totalTahap = count($batas);
        foreach ($batas as $i => $b) {
            $sisa = $totalTahap - $i - 1;
            $akhir = $sisa === 0 ? $hari : (int) round($hari * $b / 30);
            $akhir = min(max($akhir, $awal), max($awal, $hari - $sisa));
            $hasil[] = $awal === $akhir ? "Hari ke {$awal}" : "Hari ke {$awal} - {$akhir}";
            $awal = min($akhir + 1, $hari);
        }

        return $hasil;
    }

    /**
     * Label milestone termin: mengganti label otomatis lama menjadi prestasi fisik kumulatif,
     * sementara label kustom pengguna dipertahankan.
     */
    public static function labelMilestone(string $label, float $kumulatifPersen, bool $terakhir): string
    {
        $label = trim($label);
        if ($label !== '' && !preg_match('/^(Uang Muka \/ Prestasi Awal|Prestasi Fisik Tahap \d+( \([\d.,]+%\))?)$/u', $label)) {
            return $label;
        }
        if ($terakhir) {
            return 'Prestasi Fisik 100% & BAST Final';
        }
        return 'Prestasi Fisik Kumulatif ' . rtrim(rtrim(number_format($kumulatifPersen, 2, ',', '.'), '0'), ',') . '%';
    }

    /**
     * Susun baris tampilan tabel rincian item (SPK/KAK/BAST):
     * - 0 item: fallback 1 paket sesuai nama_pekerjaan & DPP
     * - 1 kategori (atau kosong): daftar flat bernomor 1..N
     * - 2+ kategori: header Romawi + sub-item + subtotal per kategori
     *
     * @param array<int, array<string, mixed>> $items
     * @param array<string, mixed> $kontrak
     * @return list<array<string, mixed>>
     */
    public static function buildDisplayItemRows(array $items, array $kontrak, float $dpp): array
    {
        if ($items === []) {
            $dppInt = (int) round(max(0.0, $dpp));
            $dppFmt = 'Rp' . number_format($dppInt, 0, ',', '.');
            $namaPekerjaan = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['nama_pekerjaan'] ?? '')));

            return [[
                'row_type' => 'item',
                'no' => '1',
                'uraian' => $namaPekerjaan !== '' ? $namaPekerjaan : '-',
                'spesifikasi' => 'Sesuai standar mutu dan spesifikasi teknis KAK',
                'volume' => '1',
                'satuan' => 'Paket',
                'harga' => $dppFmt,
                'total' => $dppFmt,
                'harga_num' => $dppInt,
                'total_num' => $dppInt,
                'kondisi' => 'Baik dan Lengkap (100%)',
            ]];
        }

        $groupedItems = [];
        foreach ($items as $it) {
            $kat = PengadaanTextRuns::stripInvisible(trim((string) ($it['kategori'] ?? '')));
            if ($kat === '') {
                $kat = 'Rincian Utama';
            }
            $groupedItems[$kat][] = $it;
        }

        $displayRows = [];
        if (count($groupedItems) > 1) {
            $catIdx = 1;
            foreach ($groupedItems as $catName => $subList) {
                $romawi = self::angkaKeRomawi($catIdx);
                $displayRows[] = [
                    'row_type' => 'category_header',
                    'no' => $romawi . '.',
                    'uraian' => mb_strtoupper($catName, 'UTF-8'),
                    'spesifikasi' => '',
                    'volume' => '',
                    'satuan' => '',
                    'harga' => '',
                    'total' => '',
                    'harga_num' => null,
                    'total_num' => null,
                    'kondisi' => '',
                ];

                $subtotalCat = 0.0;
                foreach (array_values($subList) as $sIdx => $sIt) {
                    $row = self::formatSingleDisplayItem($sIt, (string) ($sIdx + 1));
                    $subtotalCat += (float) $row['total_num'];
                    $displayRows[] = $row;
                }

                $subtotalInt = (int) round($subtotalCat);
                $displayRows[] = [
                    'row_type' => 'subtotal',
                    'no' => '',
                    'uraian' => 'Subtotal ' . $catName,
                    'spesifikasi' => '',
                    'volume' => '',
                    'satuan' => '',
                    'harga' => '',
                    'total' => 'Rp' . number_format($subtotalInt, 0, ',', '.'),
                    'harga_num' => null,
                    'total_num' => $subtotalInt,
                    'kondisi' => '',
                ];
                $catIdx++;
            }

            return $displayRows;
        }

        foreach (array_values($items) as $idx => $it) {
            $displayRows[] = self::formatSingleDisplayItem($it, (string) ($idx + 1));
        }

        return $displayRows;
    }

    /**
     * Hitung deterministik HPS (~8,9%–11,4%, bulat tanpa desimal), Penawaran (~4,4%–5,8%),
     * Negosiasi (= rincian kontrak), dan dataset 4 tabel BAKN. Bekerja penuh untuk fallback 0 item.
     *
     * @param array<string, mixed> $kontrak
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    public static function computeHpsAndNegotiation(
        int $idKontrak,
        array $kontrak,
        array $items,
        float $dpp,
        float $ppn,
        float $nilaiKontrak
    ): array {
        $isNonPkp = $ppn <= 0.0;
        $ppnLabel = $isNonPkp ? '0% (Non-PKP)' : '12% (11/12 × DPP)';

        $sourceItems = $items;
        if ($sourceItems === []) {
            $namaPekerjaan = PengadaanTextRuns::stripInvisible(trim((string) ($kontrak['nama_pekerjaan'] ?? '')));
            $sourceItems = [[
                'nama_item' => $namaPekerjaan !== '' ? $namaPekerjaan : 'Paket Pekerjaan Pengadaan',
                'spesifikasi' => 'Sesuai standar mutu dan spesifikasi teknis dalam Kerangka Acuan Kerja (KAK)',
                'volume' => 1,
                'satuan' => 'Paket',
                'harga_satuan' => (int) round(max(0.0, $dpp)),
                'total_harga' => (int) round(max(0.0, $dpp)),
            ]];
        }

        $calcRows = [];
        $dppHps = 0;
        $dppPen = 0;
        $hpsPoolCount = count(self::HPS_PCT_POOL);
        $penPoolCount = count(self::PEN_PCT_POOL);
        $sumberCount = count(self::SUMBER_POOL);
        $seedOffset = abs($idKontrak) % 3;

        foreach (array_values($sourceItems) as $idx => $it) {
            $rNum = $idx + 1;
            $namaItem = PengadaanTextRuns::stripInvisible(trim((string) ($it['nama_item'] ?? '')));
            $spekItem = PengadaanTextRuns::stripInvisible(trim((string) ($it['spesifikasi'] ?? '')));
            $uraian = $namaItem;
            if ($spekItem !== '' && strcasecmp($spekItem, $namaItem) !== 0) {
                $uraian .= "\nSpesifikasi: " . $spekItem;
            }

            $vol = (float) ($it['volume'] ?? 1);
            if ($vol <= 0.0) {
                $vol = 1.0;
            }
            $volFmt = ($vol == (int) $vol) ? (string) (int) $vol : number_format($vol, 2, ',', '.');
            $satuan = PengadaanTextRuns::stripInvisible(trim((string) ($it['satuan'] ?? '')));
            if ($satuan === '') {
                $satuan = 'Unit';
            }

            $negoSat = (int) round(max(0.0, (float) ($it['harga_satuan'] ?? 0)));
            $negoTot = (int) round(max(0.0, (float) ($it['total_harga'] ?? ($negoSat * $vol))));
            if ($negoSat <= 0 && $vol > 0.0 && $negoTot > 0) {
                $negoSat = (int) round($negoTot / $vol);
            }

            if ($negoSat <= 0) {
                $hpsSat = 0;
                $hpsTot = 0;
                $penSat = 0;
                $penTot = 0;
            } else {
                $hpsStep = match (true) {
                    $negoSat >= 5000000 => 25000,
                    $negoSat >= 1000000 => 10000,
                    $negoSat >= 100000 => 1000,
                    $negoSat >= 5000 => 500,
                    $negoSat >= 500 => 10,
                    default => 1,
                };
                $penStep = match (true) {
                    $negoSat >= 5000000 => 10000,
                    $negoSat >= 1000000 => 5000,
                    $negoSat >= 5000 => 500,
                    $negoSat >= 500 => 10,
                    default => 1,
                };

                $pctHps = self::HPS_PCT_POOL[($idx + $seedOffset) % $hpsPoolCount];
                $pctPen = self::PEN_PCT_POOL[($idx + $seedOffset) % $penPoolCount];

                $hpsSat = (int) (round(($negoSat * (1.0 + $pctHps)) / $hpsStep) * $hpsStep);
                if ($hpsSat <= $negoSat) {
                    $hpsSat = $negoSat + $hpsStep;
                }
                $hpsTot = (int) round($hpsSat * $vol);
                if ($hpsStep >= 500 && $hpsTot % 100 !== 0) {
                    $roundedHpsTot = (int) (round($hpsTot / 100) * 100);
                    if ($roundedHpsTot > $negoTot) {
                        $hpsTot = $roundedHpsTot;
                    }
                }

                $penSat = (int) (round(($negoSat * (1.0 + $pctPen)) / $penStep) * $penStep);
                if ($penSat <= $negoSat) {
                    $penSat = ($hpsSat - $negoSat >= 2)
                        ? (int) (round((($negoSat + $hpsSat) / 2) / $penStep) * $penStep)
                        : $negoSat;
                    if ($penSat <= $negoSat && $hpsSat - $negoSat >= 2) {
                        $penSat = $negoSat + 1;
                    }
                }
                if ($penSat >= $hpsSat) {
                    if ($hpsSat - $negoSat >= 2) {
                        $penSat = max($negoSat + 1, $hpsSat - $penStep);
                        if ($penSat >= $hpsSat) {
                            $penSat = $hpsSat - 1;
                        }
                    } else {
                        $penSat = $negoSat;
                    }
                }
                $penTot = (int) round($penSat * $vol);
                if ($penStep >= 500 && $penTot % 100 !== 0) {
                    $roundedPenTot = (int) (round($penTot / 100) * 100);
                    if ($roundedPenTot > $negoTot && $roundedPenTot < $hpsTot) {
                        $penTot = $roundedPenTot;
                    }
                }
            }

            $dppHps += $hpsTot;
            $dppPen += $penTot;

            $sumber = self::SUMBER_POOL[$idx % $sumberCount];
            $spekSingkat = $spekItem !== '' ? $spekItem : 'Sesuai spesifikasi teknis KAK (100% baru dan bergaransi)';

            $calcRows[] = [
                'no' => (string) $rNum,
                'nama_item' => $namaItem,
                'uraian' => $uraian,
                'spesifikasi' => $spekSingkat,
                'volume' => $volFmt,
                'satuan' => $satuan,
                'vol_satuan' => $volFmt . ' ' . $satuan,
                'hps_sat_num' => $hpsSat,
                'hps_tot_num' => $hpsTot,
                'pen_sat_num' => $penSat,
                'pen_tot_num' => $penTot,
                'nego_sat_num' => $negoSat,
                'nego_tot_num' => $negoTot,
                'hps_sat' => number_format($hpsSat, 0, ',', '.'),
                'hps_tot' => number_format($hpsTot, 0, ',', '.'),
                'pen_sat' => number_format($penSat, 0, ',', '.'),
                'pen_tot' => number_format($penTot, 0, ',', '.'),
                'nego_sat' => number_format($negoSat, 0, ',', '.'),
                'nego_tot' => number_format($negoTot, 0, ',', '.'),
                'sumber' => $sumber,
                'status_teknis' => 'Memenuhi Syarat (Sesuai KAK)',
            ];
        }

        // K4-M05: kontrak Non-PKP (PPN 0%) tidak mengenakan PPN pada HPS/Penawaran/Negosiasi.
        $ppnHps = $isNonPkp ? 0 : (int) round((11 / 12) * $dppHps * 0.12);
        $totalHps = $dppHps + $ppnHps;
        if ($totalHps < $dppHps) {
            $totalHps = $dppHps;
        }

        $ppnPen = $isNonPkp ? 0 : (int) round((11 / 12) * $dppPen * 0.12);
        $totalPen = $dppPen + $ppnPen;
        if ($totalPen < $dppPen) {
            $totalPen = $dppPen;
        }

        $dppNego = (int) round(max(0.0, $dpp));
        $ppnNego = $isNonPkp ? 0 : (int) round(max(0.0, $ppn));
        $totalNego = $isNonPkp ? $dppNego : (int) round(max(0.0, $nilaiKontrak));

        // K4-L05: jaga invarian hps_dpp >= pen_dpp >= nego_dpp (harga satuan mikro 1..10).
        if ($dppHps < $dppPen) {
            $dppHps = $dppPen;
        }
        if ($dppPen < $dppNego) {
            $dppPen = $dppNego;
        }

        $efisiensi = max(0, $totalHps - $totalNego);
        $selisihPenNego = max(0, $totalPen - $totalNego);
        $persenEfisiensi = $totalHps > 0 ? number_format(($efisiensi / $totalHps) * 100, 2, ',', '.') . '%' : '0%';
        $persenMarkupHps = $totalNego > 0 ? number_format((($totalHps - $totalNego) / $totalNego) * 100, 2, ',', '.') . '%' : '0%';

        $tableTeknis = [];
        $tableHps = [];
        $tablePen = [];
        $tableNego = [];
        foreach ($calcRows as $cr) {
            $tableTeknis[] = [
                'no' => $cr['no'],
                'nama_item' => $cr['nama_item'],
                'uraian' => $cr['uraian'],
                'spesifikasi' => $cr['spesifikasi'],
                'volume' => $cr['volume'],
                'satuan' => $cr['satuan'],
                'vol_satuan' => $cr['vol_satuan'],
                'status_teknis' => $cr['status_teknis'],
            ];
            $tableHps[] = [
                'no' => $cr['no'],
                'uraian' => $cr['uraian'],
                'volume' => $cr['volume'],
                'satuan' => $cr['satuan'],
                'harga_satuan' => 'Rp' . $cr['hps_sat'],
                'total' => 'Rp' . $cr['hps_tot'],
                'harga_satuan_num' => $cr['hps_sat_num'],
                'total_num' => $cr['hps_tot_num'],
                'sumber' => $cr['sumber'],
            ];
            $tablePen[] = [
                'no' => $cr['no'],
                'uraian' => $cr['uraian'],
                'volume' => $cr['volume'],
                'satuan' => $cr['satuan'],
                'harga_satuan' => 'Rp' . $cr['pen_sat'],
                'total' => 'Rp' . $cr['pen_tot'],
                'harga_satuan_num' => $cr['pen_sat_num'],
                'total_num' => $cr['pen_tot_num'],
            ];
            $tableNego[] = [
                'no' => $cr['no'],
                'uraian' => $cr['uraian'],
                'volume' => $cr['volume'],
                'satuan' => $cr['satuan'],
                'harga_satuan' => 'Rp' . $cr['nego_sat'],
                'total' => 'Rp' . $cr['nego_tot'],
                'harga_satuan_num' => $cr['nego_sat_num'],
                'total_num' => $cr['nego_tot_num'],
            ];
        }

        $tableRekap = [
            [
                'uraian' => 'Jumlah Sebelum PPN (DPP)',
                'hps' => 'Rp' . number_format($dppHps, 0, ',', '.'),
                'penawaran' => 'Rp' . number_format($dppPen, 0, ',', '.'),
                'negosiasi' => 'Rp' . number_format($dppNego, 0, ',', '.'),
                'hps_num' => $dppHps,
                'penawaran_num' => $dppPen,
                'negosiasi_num' => $dppNego,
            ],
            [
                'uraian' => 'PPN ' . $ppnLabel,
                'hps' => 'Rp' . number_format($ppnHps, 0, ',', '.'),
                'penawaran' => 'Rp' . number_format($ppnPen, 0, ',', '.'),
                'negosiasi' => 'Rp' . number_format($ppnNego, 0, ',', '.'),
                'hps_num' => $ppnHps,
                'penawaran_num' => $ppnPen,
                'negosiasi_num' => $ppnNego,
            ],
            [
                'uraian' => $isNonPkp ? 'Total (Non-PKP, tanpa PPN)' : 'Total Termasuk PPN',
                'hps' => 'Rp' . number_format($totalHps, 0, ',', '.'),
                'penawaran' => 'Rp' . number_format($totalPen, 0, ',', '.'),
                'negosiasi' => 'Rp' . number_format($totalNego, 0, ',', '.'),
                'hps_num' => $totalHps,
                'penawaran_num' => $totalPen,
                'negosiasi_num' => $totalNego,
            ],
        ];

        return [
            'ppn_persen' => $ppnLabel,
            'rows' => $calcRows,
            'hps' => [
                'dpp' => $dppHps,
                'ppn' => $ppnHps,
                'total' => $totalHps,
                'dpp_fmt' => number_format($dppHps, 0, ',', '.'),
                'ppn_fmt' => number_format($ppnHps, 0, ',', '.'),
                'total_fmt' => number_format($totalHps, 0, ',', '.'),
                'terbilang_dpp' => self::terbilangRupiah($dppHps),
                'terbilang_ppn' => self::terbilangRupiah($ppnHps),
                'terbilang_total' => self::terbilangRupiah($totalHps),
            ],
            'penawaran' => [
                'dpp' => $dppPen,
                'ppn' => $ppnPen,
                'total' => $totalPen,
                'dpp_fmt' => number_format($dppPen, 0, ',', '.'),
                'ppn_fmt' => number_format($ppnPen, 0, ',', '.'),
                'total_fmt' => number_format($totalPen, 0, ',', '.'),
                'terbilang_dpp' => self::terbilangRupiah($dppPen),
                'terbilang_ppn' => self::terbilangRupiah($ppnPen),
                'terbilang_total' => self::terbilangRupiah($totalPen),
            ],
            'negosiasi' => [
                'dpp' => $dppNego,
                'ppn' => $ppnNego,
                'total' => $totalNego,
                'dpp_fmt' => number_format($dppNego, 0, ',', '.'),
                'ppn_fmt' => number_format($ppnNego, 0, ',', '.'),
                'total_fmt' => number_format($totalNego, 0, ',', '.'),
                'terbilang_dpp' => self::terbilangRupiah($dppNego),
                'terbilang_ppn' => self::terbilangRupiah($ppnNego),
                'terbilang_total' => self::terbilangRupiah($totalNego),
            ],
            'efisiensi' => [
                'nilai' => $efisiensi,
                'nilai_fmt' => number_format($efisiensi, 0, ',', '.'),
                'terbilang' => self::terbilangRupiah($efisiensi),
                'persen' => $persenEfisiensi,
                'persen_markup_hps' => $persenMarkupHps,
                'selisih_penawaran_nego' => $selisihPenNego,
                'selisih_penawaran_nego_fmt' => number_format($selisihPenNego, 0, ',', '.'),
                'terbilang_selisih_penawaran' => self::terbilangRupiah($selisihPenNego),
            ],
            'tables' => [
                'teknis' => $tableTeknis,
                'hps' => $tableHps,
                'penawaran' => $tablePen,
                'negosiasi' => $tableNego,
                'rekap' => $tableRekap,
            ],
        ];
    }

    /**
     * Konversi bilangan bulat positif ke Angka Romawi (1 -> I, 4 -> IV, 12 -> XII).
     */
    public static function angkaKeRomawi(int $number): string
    {
        if ($number <= 0) {
            return '';
        }
        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $result = '';
        foreach ($map as $value => $roman) {
            while ($number >= $value) {
                $result .= $roman;
                $number -= $value;
            }
        }
        return $result;
    }

    /**
     * Terbilang angka ke Bahasa Indonesia (mendukung pecahan desimal seperti persentase termin).
     */
    public static function penyebut(float|int|string $nilai, bool $isRoot = true): string
    {
        $nilai = abs((float) $nilai);
        if ($isRoot && floor($nilai) != $nilai) {
            [$intStr, $fracStr] = explode('.', number_format($nilai, 2, '.', ''));
            $res = self::penyebut((int) $intStr, true);
            $fracStr = rtrim($fracStr, '0');
            if ($fracStr !== '') {
                $res .= ' koma';
                foreach (str_split($fracStr) as $digit) {
                    $res .= $digit === '0' ? ' nol' : self::penyebut((int) $digit, false);
                }
            }
            return $res;
        }

        if ($nilai == 0.0) {
            return $isRoot ? ' nol' : '';
        }

        $huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($nilai < 12) {
            return ' ' . $huruf[(int) $nilai];
        }
        if ($nilai < 20) {
            return self::penyebut((int) $nilai - 10, false) . ' belas';
        }
        if ($nilai < 100) {
            return self::penyebut((int) ($nilai / 10), false) . ' puluh' . self::penyebut((int) $nilai % 10, false);
        }
        if ($nilai < 200) {
            return ' seratus' . self::penyebut((int) $nilai - 100, false);
        }
        if ($nilai < 1000) {
            return self::penyebut((int) ($nilai / 100), false) . ' ratus' . self::penyebut((int) $nilai % 100, false);
        }
        if ($nilai < 2000) {
            return ' seribu' . self::penyebut((int) $nilai - 1000, false);
        }
        if ($nilai < 1000000) {
            return self::penyebut((int) ($nilai / 1000), false) . ' ribu' . self::penyebut((int) $nilai % 1000, false);
        }
        if ($nilai < 1000000000) {
            return self::penyebut((int) ($nilai / 1000000), false) . ' juta' . self::penyebut((int) $nilai % 1000000, false);
        }
        if ($nilai < 1000000000000) {
            return self::penyebut((int) ($nilai / 1000000000), false) . ' miliar' . self::penyebut(fmod($nilai, 1000000000), false);
        }
        return self::penyebut((int) ($nilai / 1000000000000), false) . ' triliun' . self::penyebut(fmod($nilai, 1000000000000), false);
    }

    public static function terbilangRupiah(float|int|string $nilai): string
    {
        return ucwords(trim(self::penyebut($nilai)) . ' rupiah');
    }

    /**
     * Format tanggal Indonesia (mis. "15 Januari 2026").
     */
    public static function formatTglIndo(?string $tanggal): string
    {
        if ($tanggal === null || trim($tanggal) === '' || $tanggal === '0000-00-00') {
            return '-';
        }
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $time = strtotime($tanggal);
        if ($time === false) {
            return '-';
        }
        return date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time);
    }

    /**
     * Kalimat tanggal naskah dinas resmi (mis. "Kamis tanggal lima belas bulan Januari tahun dua ribu dua puluh enam").
     */
    public static function kalimatTanggal(?string $tanggal): string
    {
        if ($tanggal === null || trim($tanggal) === '' || $tanggal === '0000-00-00') {
            return '-';
        }
        $hariArray = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $bulanArray = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $time = strtotime($tanggal);
        if ($time === false) {
            return '-';
        }
        $hari = $hariArray[date('l', $time)] ?? '';
        $bulan = $bulanArray[(int) date('n', $time)] ?? '';
        $tgl = trim(self::penyebut((int) date('j', $time)));
        $tahun = trim(self::penyebut((int) date('Y', $time)));

        return "{$hari} tanggal {$tgl} bulan {$bulan} tahun {$tahun}";
    }

    /**
     * @param array<string, mixed> $it
     * @return array<string, mixed>
     */
    private static function formatSingleDisplayItem(array $it, string $no): array
    {
        $namaItem = PengadaanTextRuns::stripInvisible(trim((string) ($it['nama_item'] ?? '')));
        $spek = PengadaanTextRuns::stripInvisible(trim((string) ($it['spesifikasi'] ?? '')));
        $uraian = $namaItem;
        if ($spek !== '' && strcasecmp($spek, $namaItem) !== 0) {
            $uraian .= "\nSpesifikasi: " . $spek;
        }

        $volNum = (float) ($it['volume'] ?? 1);
        if ($volNum <= 0.0) {
            $volNum = 1.0;
        }
        $volFmt = ($volNum == (int) $volNum)
            ? (string) (int) $volNum
            : number_format($volNum, 2, ',', '.');

        $totVal = (float) ($it['total_harga'] ?? 0);
        $rawHrg = (float) ($it['harga_satuan'] ?? 0);
        $hrgVal = $rawHrg > 0.0 ? $rawHrg : round($totVal / $volNum);

        $hrgInt = (int) round($hrgVal);
        $totInt = (int) round($totVal);
        $satuan = PengadaanTextRuns::stripInvisible(trim((string) ($it['satuan'] ?? '')));

        return [
            'row_type' => 'item',
            'no' => $no,
            'uraian' => $uraian,
            'spesifikasi' => $spek !== '' ? $spek : 'Sesuai standar mutu dan spesifikasi teknis KAK',
            'volume' => $volFmt,
            'satuan' => $satuan !== '' ? $satuan : 'Unit',
            'harga' => 'Rp' . number_format($hrgInt, 0, ',', '.'),
            'total' => 'Rp' . number_format($totInt, 0, ',', '.'),
            'harga_num' => $hrgInt,
            'total_num' => $totInt,
            'kondisi' => 'Baik dan Lengkap (100%)',
        ];
    }
}
