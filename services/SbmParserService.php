<?php
declare(strict_types=1);

/**
 * Pure-PHP parser for Kementerian Keuangan PMK "Standar Biaya Masukan" (SBM) PDF files
 * (e.g. PMK No. 32 Tahun 2025 tentang SBM T.A. 2026).
 *
 * Extracts Perjalanan Dinas and Honorarium tables without external OS/Python binaries.
 */
final class SbmParserService
{
    private const MAX_PDF_BYTES = 25 * 1024 * 1024;

    public const DEFAULT_CATEGORIES = ['jaldis_kota', 'referensi_jaldis', 'honorarium_umum'];
    public const ALL_CATEGORIES = ['jaldis_kota', 'referensi_jaldis', 'honorarium_umum', 'honorarium_dikti', 'jaldis_luar_negeri'];

    public const CATEGORY_LABELS = [
        'jaldis_kota' => 'Jaldis per Kota (Auto-fill E-SPPD)',
        'referensi_jaldis' => 'Referensi Perjalanan Dinas (Tiket, Taksi, Darat, Representasi, Rapat)',
        'honorarium_umum' => 'Honorarium Umum (Pengelola Keuangan, PBJ, Narasumber, Diklat, Satpam, dll.)',
        'honorarium_dikti' => 'Honorarium Pendidikan Tinggi (Bagian 11 — Opsional)',
        'jaldis_luar_negeri' => 'Perjalanan Dinas Luar Negeri (USD — Opsional)',
    ];

    /** @var array<int, array{group: string, label: string, category: string}> */
    private const HONORARIUM_SECTIONS = [
        1 => ['group' => 'honor_pengelola_keuangan', 'label' => 'Honorarium Penanggung Jawab Pengelola Keuangan', 'category' => 'honorarium_umum'],
        2 => ['group' => 'honor_pbj', 'label' => 'Honorarium Pengadaan Barang/Jasa', 'category' => 'honorarium_umum'],
        3 => ['group' => 'honor_ukpbj', 'label' => 'Honorarium Perangkat UKPBJ', 'category' => 'honorarium_umum'],
        4 => ['group' => 'honor_pnbp', 'label' => 'Honorarium Pengelola PNBP', 'category' => 'honorarium_umum'],
        5 => ['group' => 'honor_sai', 'label' => 'Honorarium Pengelola SAI & Pelaporan Keuangan', 'category' => 'honorarium_umum'],
        6 => ['group' => 'honor_bmn', 'label' => 'Honorarium Pengurus/Penyimpan BMN', 'category' => 'honorarium_umum'],
        7 => ['group' => 'honor_penelitian', 'label' => 'Honorarium Penunjang Penelitian/Perekayasaan', 'category' => 'honorarium_umum'],
        8 => ['group' => 'honor_penelitian', 'label' => 'Honorarium Komite Penelitian', 'category' => 'honorarium_umum'],
        9 => ['group' => 'honor_narasumber', 'label' => 'Honorarium Narasumber, Moderator, Pembawa Acara & Panitia', 'category' => 'honorarium_umum'],
        10 => ['group' => 'honor_saksi_ahli', 'label' => 'Honorarium Pemberi Keterangan Ahli/Saksi Ahli & Beracara', 'category' => 'honorarium_umum'],
        11 => ['group' => 'honor_dikti', 'label' => 'Honorarium Kegiatan Pendidikan Tinggi', 'category' => 'honorarium_dikti'],
        13 => ['group' => 'honor_penyuluh_rohaniwan', 'label' => 'Honorarium Penyuluh Non ASN & Rohaniwan', 'category' => 'honorarium_umum'],
        15 => ['group' => 'honor_penyuluh_rohaniwan', 'label' => 'Honorarium Penyuluh Non ASN & Rohaniwan', 'category' => 'honorarium_umum'],
        16 => ['group' => 'honor_tim_kegiatan', 'label' => 'Honorarium Tim Pelaksana Kegiatan & Sekretariat', 'category' => 'honorarium_umum'],
        17 => ['group' => 'honor_jurnal_konferensi', 'label' => 'Honorarium Jurnal & Panitia Konferensi Internasional', 'category' => 'honorarium_umum'],
        18 => ['group' => 'honor_jurnal_konferensi', 'label' => 'Honorarium Jurnal & Panitia Konferensi Internasional', 'category' => 'honorarium_umum'],
        19 => ['group' => 'honor_ujian_seleksi', 'label' => 'Honorarium Penyelenggara Ujian, Vakasi & Seleksi Nasional', 'category' => 'honorarium_umum'],
        20 => ['group' => 'honor_ujian_seleksi', 'label' => 'Honorarium Penyelenggara Ujian, Vakasi & Seleksi Nasional', 'category' => 'honorarium_umum'],
        21 => ['group' => 'honor_diklat', 'label' => 'Honorarium Penyelenggaraan Kegiatan Diklat', 'category' => 'honorarium_umum'],
    ];

    /** @var array<string, string> */
    private const PROVINCE_LABELS = [
        'ACEH' => 'Aceh',
        'SUMATRA UTARA' => 'Sumatra Utara',
        'RIAU' => 'Riau',
        'KEPULAUAN RIAU' => 'Kepulauan Riau',
        'JAMBI' => 'Jambi',
        'SUMATRA BARAT' => 'Sumatra Barat',
        'SUMATRA SELATAN' => 'Sumatra Selatan',
        'LAMPUNG' => 'Lampung',
        'BENGKULU' => 'Bengkulu',
        'BANGKA BELITUNG' => 'Bangka Belitung',
        'BANTEN' => 'Banten',
        'JAWA BARAT' => 'Jawa Barat',
        'DKI JAKARTA' => 'DKI Jakarta',
        'JAWA TENGAH' => 'Jawa Tengah',
        'DI YOGYAKARTA' => 'DI Yogyakarta',
        'JAWA TIMUR' => 'Jawa Timur',
        'BALI' => 'Bali',
        'NUSA TENGGARA BARAT' => 'Nusa Tenggara Barat',
        'NUSA TENGGARA TIMUR' => 'Nusa Tenggara Timur',
        'KALIMANTAN BARAT' => 'Kalimantan Barat',
        'KALIMANTAN TENGAH' => 'Kalimantan Tengah',
        'KALIMANTAN SELATAN' => 'Kalimantan Selatan',
        'KALIMANTAN TIMUR' => 'Kalimantan Timur',
        'KALIMANTAN UTARA' => 'Kalimantan Utara',
        'SULAWESI UTARA' => 'Sulawesi Utara',
        'GORONTALO' => 'Gorontalo',
        'SULAWESI BARAT' => 'Sulawesi Barat',
        'SULAWESI SELATAN' => 'Sulawesi Selatan',
        'SULAWESI TENGAH' => 'Sulawesi Tengah',
        'SULAWESI TENGGARA' => 'Sulawesi Tenggara',
        'MALUKU' => 'Maluku',
        'MALUKU UTARA' => 'Maluku Utara',
        'PAPUA' => 'Papua',
        'PAPUA BARAT' => 'Papua Barat',
        'PAPUA BARAT DAYA' => 'Papua Barat Daya',
        'PAPUA TENGAH' => 'Papua Tengah',
        'PAPUA SELATAN' => 'Papua Selatan',
        'PAPUA PEGUNUNGAN' => 'Papua Pegunungan',
    ];

    /**
     * @return string[]
     */
    public static function provinceList(): array
    {
        $list = array_values(self::PROVINCE_LABELS);
        sort($list);
        return $list;
    }

    /**
     * @param array<string, mixed> $options
     * @return array{meta: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public static function parsePdfFile(string $filePath, array $options = []): array
    {
        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException('Berkas PDF SBM tidak ditemukan atau tidak dapat dibaca.');
        }
        $size = filesize($filePath);
        if ($size === false || $size <= 0) {
            throw new InvalidArgumentException('Berkas PDF SBM kosong.');
        }
        if ($size > self::MAX_PDF_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas PDF SBM melebihi batas maksimal 25 MB.');
        }
        $bytes = file_get_contents($filePath);
        if ($bytes === false) {
            throw new InvalidArgumentException('Gagal membaca isi berkas PDF SBM.');
        }
        return self::parsePdfBinary($bytes, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return array{meta: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public static function parsePdfBinary(string $pdfBytes, array $options = []): array
    {
        $byteLen = strlen($pdfBytes);
        if ($byteLen === 0) {
            throw new InvalidArgumentException('Data PDF SBM kosong.');
        }
        if ($byteLen > self::MAX_PDF_BYTES) {
            throw new InvalidArgumentException('Ukuran berkas PDF SBM melebihi batas maksimal 25 MB.');
        }
        if (!str_starts_with(ltrim($pdfBytes), '%PDF-')) {
            throw new InvalidArgumentException('Berkas yang diunggah bukan format PDF yang valid.');
        }

        $categories = self::normalizeCategories($options['categories'] ?? self::DEFAULT_CATEGORIES);
        $homeProvRaw = array_key_exists('home_provinsi', $options) ? trim((string) $options['home_provinsi']) : 'Sulawesi Tenggara';
        $homeProvKey = $homeProvRaw !== '' ? self::canonicalProvince($homeProvRaw)['key'] : '';
        $homeProvLabel = $homeProvRaw !== '' ? self::canonicalProvince($homeProvRaw)['label'] : '';
        $overrideTahun = null;
        if (isset($options['tahun_anggaran']) && $options['tahun_anggaran'] !== '' && $options['tahun_anggaran'] !== null) {
            $tCand = (int) $options['tahun_anggaran'];
            if ($tCand < 2000 || $tCand > 2155) {
                throw new InvalidArgumentException('Tahun anggaran harus berada pada rentang 2000–2155.');
            }
            $overrideTahun = $tCand;
        }

        $index = self::buildObjectIndex($pdfBytes);
        $pageIds = self::resolvePageObjectIds($pdfBytes, $index);
        if ($pageIds === []) {
            throw new InvalidArgumentException('Struktur halaman PDF SBM tidak ditemukan.');
        }

        $pageCount = count($pageIds);
        $metaPagesText = [];
        $lampiran = 0;
        $inPenjelasan = false;
        $section = 0;
        $subSection = '';

        // Extracted raw structures
        $uhDn = [];            // provKey => ['provinsi', 'luar_kota', 'dalam_kota_8jam', 'diklat']
        $penginapanDn = [];    // provKey => ['provinsi', 'eselon_1', 'eselon_2', 'eselon_3_gol4', 'eselon_4_gol321']
        $representasiDn = [];  // list of ['uraian', 'satuan', 'luar_kota', 'dalam_kota_8jam']
        $rapatDn = [];         // list of ['tingkat', 'provinsi', 'satuan', 'halfday', 'fullday', 'fullboard']
        $rapatUhFullboard = 0.0;
        $uhLn = [];            // list of ['region', 'negara', 'satuan', 'gol_a', 'gol_b', 'gol_c', 'gol_d']
        $satpamProv = [];      // list of ['provinsi', 'satpam_pengemudi', 'kebersihan_pramubakti']
        $transportDarat = [];  // list of ['provKey', 'provinsi', 'asal', 'tujuan', 'besaran']
        $transportJakarta = []; // list of ['asal', 'tujuan', 'besaran']
        $transporDalamKota = 0.0;
        $taksiProv = [];       // provKey => ['provinsi', 'besaran']
        $tiketDn = [];         // list of ['asal', 'tujuan', 'bisnis', 'ekonomi']
        $tiketLn = [];         // list of ['region', 'kota', 'eksekutif', 'bisnis', 'ekonomi']
        $honorRows = [];       // list of raw honorarium rows
        $pakarRows = [];       // list of raw Lampiran II #8 rows

        // State trackers across pages
        $curDaratProvKey = '';
        $curDaratProvLabel = '';
        $curRapatTingkat = 'a';
        $curRapatLabel = 'Menteri, Setingkat Menteri dan Wakil Menteri';
        $curRegionUhLn = '';
        $curRegionTiketLn = '';

        // Honorarium hierarchy state
        $hState = [
            'section' => 0,
            'section_title' => '',
            'sub_code' => '',
            'sub_title' => '',
            'sub_letter' => '',
            'sub_letter_title' => '',
            'sub_item' => '',
            'pending_uraian' => '',
            'pending_satuan' => '',
            'pending_code' => '',
        ];

        $flushHonorPending = static function () use (&$hState): void {
            $hState['pending_uraian'] = '';
            $hState['pending_satuan'] = '';
            $hState['pending_code'] = '';
        };

        $curLampiran = 0;

        for ($pIdx = 0; $pIdx < $pageCount; $pIdx++) {
            $pageNo = $pIdx + 1;
            $stream = self::extractPageStream($pdfBytes, $index, $pageIds[$pIdx]);
            if ($stream === '') {
                continue;
            }
            $rows = self::extractPageRows($stream);
            if ($rows === []) {
                continue;
            }

            if ($pageNo <= 4) {
                foreach ($rows as $r) {
                    $metaPagesText[] = self::joinRowSmart($r['cells']);
                }
            }

            foreach ($rows as $r) {
                $cells = $r['cells'];
                if ($cells === []) {
                    continue;
                }
                $y = $r['y'];
                // Skip running page numbers at very top of page ("- 15 -")
                if ($y >= 880.0) {
                    continue;
                }

                $rawJoined = self::joinRowSmart($cells);
                $upperLine = strtoupper($rawJoined);

                // Detect Lampiran transitions
                if (preg_match('/^LAMPIRAN\s+II\b/', $upperLine) === 1 && $cells[0]['x'] >= 130.0) {
                    $curLampiran = 2;
                    $inPenjelasan = false;
                    $section = 0;
                    $subSection = '';
                    $flushHonorPending();
                    continue;
                }
                if (preg_match('/^LAMPIRAN\s+I\b(?!I)/', $upperLine) === 1 && $cells[0]['x'] >= 130.0) {
                    $curLampiran = 1;
                    $inPenjelasan = false;
                    $section = 0;
                    $subSection = '';
                    $flushHonorPending();
                    continue;
                }
                // Detect PENJELASAN start (ends tables for current Lampiran)
                if ($curLampiran > 0 && preg_match('/^PENJELASAN$/', trim($upperLine)) === 1 && $cells[0]['x'] >= 150.0) {
                    $inPenjelasan = true;
                    $section = 0;
                    $subSection = '';
                    $flushHonorPending();
                    continue;
                }
                if ($curLampiran === 0 || $inPenjelasan) {
                    continue;
                }

                // Skip repeated table headers / column number bars "(1) (2) (3)..."
                if (self::isTableChromeRow($rawJoined, $cells)) {
                    continue;
                }

                // Detect major section headings inside Lampiran I & II
                $normHead = self::joinLeadingCode($rawJoined);
                if ($curLampiran === 1) {
                    if ($cells[0]['x'] < 105.0 && preg_match('/^(\d{1,2})\.?\s+(.+)$/', $normHead, $hm) === 1) {
                        $candSec = (int) $hm[1];
                        $candTitle = trim($hm[2]);
                        $hasDot = preg_match('/^\d{1,2}\./', $normHead) === 1;
                        $isRealSection = self::isLampiran1Heading($candSec, $candTitle, $section, $hasDot);
                        if ($isRealSection) {
                            $section = $candSec;
                            $subSection = '';
                            $flushHonorPending();

                            if (isset(self::HONORARIUM_SECTIONS[$section])) {
                                $hState['section'] = $section;
                                $hState['section_title'] = self::cleanTitle($candTitle);
                                $hState['sub_code'] = '';
                                $hState['sub_title'] = '';
                                $hState['sub_letter'] = '';
                                $hState['sub_letter_title'] = '';
                                $hState['sub_item'] = '';

                                // Single-line section with inline satuan + Rp (e.g., 15. HONORARIUM ROHANIWAN OK Rp400.000)
                                $inline = self::parseSingleLineHonor($cells, $section, $hState['section_title']);
                                if ($inline !== null) {
                                    $honorRows[] = $inline;
                                }
                            }
                            continue;
                        }
                    }
                    // Subsection headers for sections 28 & 31
                    if ($section === 28 && preg_match('/^28\.([12])\s*(.*)$/', $normHead, $sm) === 1 && $cells[0]['x'] >= 88.0 && $cells[0]['x'] <= 120.0) {
                        $subSection = '28.' . $sm[1];
                        continue;
                    }
                    if ($section === 31 && preg_match('/^31\.([12])\s*(.*)$/', $normHead, $sm) === 1 && $cells[0]['x'] >= 95.0 && $cells[0]['x'] <= 125.0) {
                        $subSection = '31.' . $sm[1];
                        continue;
                    }
                    if ($section === 31 && $subSection === '31.1' && preg_match('/^([abc])\.\s*(.+)$/i', $normHead, $tm) === 1 && $cells[0]['x'] >= 120.0) {
                        $curRapatTingkat = strtolower($tm[1]);
                        $curRapatLabel = trim($tm[2]);
                        continue;
                    }
                } elseif ($curLampiran === 2) {
                    if ($cells[0]['x'] < 105.0 && preg_match('/^(\d{1,2})\.\s*(.+)$/', $normHead, $hm) === 1) {
                        $candSec = (int) $hm[1];
                        $candTitle = trim($hm[2]);
                        if (self::isLampiran2Heading($candSec, $candTitle, $section)) {
                            $section = $candSec;
                            $subSection = '';
                            $flushHonorPending();

                            if ($section === 3) {
                                $amt = self::extractFirstAmount($rawJoined, 'IDR');
                                if ($amt > 0) {
                                    $transporDalamKota = $amt;
                                }
                            } elseif ($section === 8) {
                                $hState['section'] = 8;
                                $hState['section_title'] = 'Honorarium Narasumber/Pakar/Praktisi/Profesional';
                                $hState['sub_code'] = '';
                                $hState['sub_title'] = '';
                                $hState['sub_letter'] = '';
                                $hState['sub_letter_title'] = '';
                                $hState['sub_item'] = '';
                            }
                            continue;
                        }
                    }
                }

                // Dispatch row to active section parser
                if ($curLampiran === 1) {
                    if (isset(self::HONORARIUM_SECTIONS[$section])) {
                        $parsedHonor = self::parseHonorariumTableRow($cells, $normHead, $section, $hState, 1);
                        if ($parsedHonor !== null) {
                            $honorRows[] = $parsedHonor;
                        }
                    } elseif ($section === 27) {
                        $row27 = self::parseSatpamRow($cells);
                        if ($row27 !== null) {
                            $satpamProv[] = $row27;
                        }
                    } elseif ($section === 28 && ($subSection === '' || $subSection === '28.1')) {
                        $row281 = self::parseUhDnRow($cells);
                        if ($row281 !== null) {
                            $uhDn[$row281['key']] = $row281;
                        }
                    } elseif ($section === 28 && $subSection === '28.2') {
                        $row282 = self::parseRepresentasiRow($cells);
                        if ($row282 !== null) {
                            $representasiDn[] = $row282;
                        }
                    } elseif ($section === 29) {
                        $res29 = self::parseUhLnRow($cells, $curRegionUhLn);
                        if ($res29 !== null) {
                            $uhLn[] = $res29;
                        }
                    } elseif ($section === 30) {
                        $row30 = self::parsePenginapanRow($cells);
                        if ($row30 !== null) {
                            $penginapanDn[$row30['key']] = $row30;
                        }
                    } elseif ($section === 31 && ($subSection === '' || $subSection === '31.1')) {
                        $row311 = self::parseRapatRow($cells, $curRapatTingkat, $curRapatLabel);
                        if ($row311 !== null) {
                            $rapatDn[] = $row311;
                        }
                    } elseif ($section === 31 && $subSection === '31.2') {
                        if (stripos($upperLine, 'FULLBOARD') !== false) {
                            $amt = self::extractFirstAmount($rawJoined, 'IDR');
                            if ($amt > 0) {
                                $rapatUhFullboard = $amt;
                            }
                        }
                    }
                } elseif ($curLampiran === 2) {
                    if ($section === 1) {
                        $res1 = self::parseTransportDaratRow($cells, $curDaratProvKey, $curDaratProvLabel);
                        if ($res1 !== null) {
                            $transportDarat[] = $res1;
                        }
                    } elseif ($section === 2) {
                        $res2 = self::parseTransportJakartaRow($cells);
                        if ($res2 !== null) {
                            $transportJakarta[] = $res2;
                        }
                    } elseif ($section === 8) {
                        $parsedPakar = self::parsePakarRow($cells, $normHead, $hState);
                        if ($parsedPakar !== null) {
                            $pakarRows[] = $parsedPakar;
                        }
                    } elseif ($section === 16) {
                        $row16 = self::parseTaksiRow($cells);
                        if ($row16 !== null) {
                            $taksiProv[$row16['key']] = $row16;
                        }
                    } elseif ($section === 17) {
                        $row17 = self::parseTiketDnRow($cells);
                        if ($row17 !== null) {
                            $tiketDn[] = $row17;
                        }
                    } elseif ($section === 18) {
                        $row18 = self::parseTiketLnRow($cells, $curRegionTiketLn);
                        if ($row18 !== null) {
                            $tiketLn[] = $row18;
                        }
                    }
                }
            }
        }

        [$nomorPeraturan, $tahunDetected] = self::detectRegulationMetadata($metaPagesText);
        $tahun = $overrideTahun ?? $tahunDetected ?? (class_exists('SppdModel') ? SppdModel::currentYearWita() : (int) date('Y'));

        // Assemble normalized master_sbu items
        $items = [];
        $groupMeta = [];
        $countsByTipe = [
            'jaldis_kota' => 0,
            'referensi_jaldis' => 0,
            'honorarium' => 0,
        ];

        $addItem = static function (string $groupKey, string $groupLabel, string $category, array $item) use (&$items, &$groupMeta, &$countsByTipe, $tahun): void {
            $item['group_key'] = $groupKey;
            $item['tahun_anggaran'] = $tahun;
            $item['is_active'] = 1;
            $item['mata_uang'] = $item['mata_uang'] ?? 'IDR';
            $item['kategori_kegiatan'] = $item['kategori_kegiatan'] ?? 'jaldis_umum';
            $item['uang_harian'] = round((float) ($item['uang_harian'] ?? 0), 2);
            $item['uang_penginapan'] = round((float) ($item['uang_penginapan'] ?? 0), 2);
            $item['uang_transport'] = round((float) ($item['uang_transport'] ?? 0), 2);
            if (isset($item['nama_tarif'])) {
                $item['nama_tarif'] = self::truncate((string) $item['nama_tarif'], 150);
            }
            if (isset($item['kota_tujuan']) && $item['kota_tujuan'] !== null) {
                $item['kota_tujuan'] = self::truncate((string) $item['kota_tujuan'], 120);
            }
            if (isset($item['provinsi']) && $item['provinsi'] !== null) {
                $item['provinsi'] = self::truncate((string) $item['provinsi'], 100);
            }
            if (isset($item['kode_sbm']) && $item['kode_sbm'] !== null) {
                $item['kode_sbm'] = self::truncate((string) $item['kode_sbm'], 40);
            }
            if (isset($item['kelompok_sbm']) && $item['kelompok_sbm'] !== null) {
                $item['kelompok_sbm'] = self::truncate((string) $item['kelompok_sbm'], 150);
            }
            if (isset($item['satuan']) && $item['satuan'] !== null) {
                $item['satuan'] = self::truncate((string) $item['satuan'], 40);
            }
            if (isset($item['keterangan']) && $item['keterangan'] !== null) {
                $item['keterangan'] = self::truncate((string) $item['keterangan'], 255);
            }
            if (isset($item['rincian']) && is_array($item['rincian'])) {
                $item['rincian_json'] = json_encode($item['rincian'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                unset($item['rincian']);
            }
            $items[] = $item;
            $tipe = (string) $item['tipe_tarif'];
            if (isset($countsByTipe[$tipe])) {
                $countsByTipe[$tipe]++;
            }
            if (!isset($groupMeta[$groupKey])) {
                $groupMeta[$groupKey] = [
                    'key' => $groupKey,
                    'label' => $groupLabel,
                    'tipe_tarif' => $tipe,
                    'category' => $category,
                    'count' => 0,
                ];
            }
            $groupMeta[$groupKey]['count']++;
        };

        // 1. Category: jaldis_kota
        if (in_array('jaldis_kota', $categories, true)) {
            $provKeys = array_unique(array_merge(array_keys($uhDn), array_keys($penginapanDn)));
            foreach ($provKeys as $pk) {
                $uh = $uhDn[$pk] ?? null;
                $pg = $penginapanDn[$pk] ?? null;
                $tk = $taksiProv[$pk] ?? null;
                $provLabel = $uh['provinsi'] ?? ($pg['provinsi'] ?? ($tk['provinsi'] ?? self::titleCase($pk)));
                $uhLuar = (float) ($uh['luar_kota'] ?? 0);
                $uhDalam = (float) ($uh['dalam_kota_8jam'] ?? 0);
                $uhDiklat = (float) ($uh['diklat'] ?? 0);
                $pg1 = (float) ($pg['eselon_1'] ?? 0);
                $pg2 = (float) ($pg['eselon_2'] ?? 0);
                $pg3 = (float) ($pg['eselon_3_gol4'] ?? 0);
                $pg4 = (float) ($pg['eselon_4_gol321'] ?? 0);
                $taksi1 = (float) ($tk['besaran'] ?? 0);

                $ketParts = [];
                if ($uhDalam > 0) {
                    $ketParts[] = 'Dalam Kota >8j ' . self::fmtRp($uhDalam);
                }
                if ($uhDiklat > 0) {
                    $ketParts[] = 'Diklat ' . self::fmtRp($uhDiklat);
                }
                if ($pg3 > 0) {
                    $ketParts[] = 'Es.III/Gol.IV ' . self::fmtRp($pg3);
                }
                if ($taksi1 > 0) {
                    $ketParts[] = 'Taksi ' . self::fmtRp($taksi1);
                }

                $addItem('jaldis_provinsi', 'Uang Harian & Penginapan Provinsi (38 Prov)', 'jaldis_kota', [
                    'tipe_tarif' => 'jaldis_kota',
                    'kode_sbm' => 'I.28.1+30',
                    'kelompok_sbm' => 'Jaldis Dalam Negeri — Per Provinsi',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => $provLabel,
                    'kota_tujuan' => 'Luar Kota — ' . $provLabel,
                    'nama_tarif' => $provLabel . ' (Luar Kota)',
                    'satuan' => 'OH',
                    'mata_uang' => 'IDR',
                    'uang_harian' => $uhLuar,
                    'uang_penginapan' => $pg4 > 0 ? $pg4 : $pg3,
                    'uang_transport' => $taksi1,
                    'keterangan' => implode(' · ', $ketParts),
                    'rincian' => [
                        'provinsi' => $provLabel,
                        'uang_harian_luar_kota' => $uhLuar,
                        'uang_harian_dalam_kota_8jam' => $uhDalam,
                        'uang_harian_diklat' => $uhDiklat,
                        'penginapan_eselon_1' => $pg1,
                        'penginapan_eselon_2' => $pg2,
                        'penginapan_eselon_3_gol4' => $pg3,
                        'penginapan_eselon_4_gol321' => $pg4,
                        'taksi_bandara_one_way' => $taksi1,
                        'taksi_bandara_pp' => $taksi1 * 2,
                    ],
                ]);
            }

            if ($homeProvKey !== '') {
                $homeUh = $uhDn[$homeProvKey] ?? null;
                $homePg = $penginapanDn[$homeProvKey] ?? null;
                foreach ($transportDarat as $rt) {
                    if ($rt['provKey'] !== $homeProvKey) {
                        continue;
                    }
                    $uhLuar = (float) ($homeUh['luar_kota'] ?? 0);
                    $pg4 = (float) ($homePg['eselon_4_gol321'] ?? 0);
                    $pg3 = (float) ($homePg['eselon_3_gol4'] ?? 0);
                    $addItem(
                        'jaldis_kab_lokal',
                        'Jaldis Kab/Kota Provinsi ' . $homeProvLabel,
                        'jaldis_kota',
                        [
                            'tipe_tarif' => 'jaldis_kota',
                            'kode_sbm' => 'II.1+I.28.1',
                            'kelompok_sbm' => 'Jaldis Lokal — ' . $homeProvLabel,
                            'sifat_biaya' => 'dapat_dilampaui',
                            'provinsi' => $homeProvLabel,
                            'kota_tujuan' => $rt['tujuan'],
                            'nama_tarif' => $rt['tujuan'] . ' (dari ' . $rt['asal'] . ')',
                            'satuan' => 'OH / One Way',
                            'mata_uang' => 'IDR',
                            'uang_harian' => $uhLuar,
                            'uang_penginapan' => $pg4 > 0 ? $pg4 : $pg3,
                            'uang_transport' => (float) $rt['besaran'],
                            'keterangan' => 'Transport darat One Way ' . self::fmtRp((float) $rt['besaran']) . ' · PP ' . self::fmtRp((float) $rt['besaran'] * 2),
                            'rincian' => [
                                'provinsi' => $homeProvLabel,
                                'asal' => $rt['asal'],
                                'tujuan' => $rt['tujuan'],
                                'transport_one_way' => (float) $rt['besaran'],
                                'transport_pp' => (float) $rt['besaran'] * 2,
                                'uang_harian_luar_kota' => $uhLuar,
                                'uang_harian_dalam_kota_8jam' => (float) ($homeUh['dalam_kota_8jam'] ?? 0),
                                'uang_harian_diklat' => (float) ($homeUh['diklat'] ?? 0),
                                'penginapan_eselon_1' => (float) ($homePg['eselon_1'] ?? 0),
                                'penginapan_eselon_2' => (float) ($homePg['eselon_2'] ?? 0),
                                'penginapan_eselon_3_gol4' => $pg3,
                                'penginapan_eselon_4_gol321' => $pg4,
                            ],
                        ]
                    );
                }
            }
        }

        // 2. Category: referensi_jaldis
        if (in_array('referensi_jaldis', $categories, true)) {
            foreach ($representasiDn as $idx => $rep) {
                $addItem('ref_representasi', 'Uang Representasi Jaldis DN', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'I.28.2.' . ($idx + 1),
                    'kelompok_sbm' => 'Uang Representasi Jaldis DN',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => null,
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Representasi — ' . $rep['uraian'],
                    'satuan' => $rep['satuan'] ?: 'OH',
                    'uang_harian' => $rep['luar_kota'],
                    'keterangan' => 'Luar Kota ' . self::fmtRp($rep['luar_kota']) . ' · Dalam Kota >8j ' . self::fmtRp($rep['dalam_kota_8jam']),
                    'rincian' => [
                        'uraian' => $rep['uraian'],
                        'luar_kota' => $rep['luar_kota'],
                        'dalam_kota_8jam' => $rep['dalam_kota_8jam'],
                    ],
                ]);
            }

            foreach ($rapatDn as $rp) {
                $tingkatShort = match ($rp['tingkat']) {
                    'a' => 'Menteri/Wamen',
                    'b' => 'Eselon I/II',
                    default => 'Es.III ke Bawah',
                };
                $codeSuffix = $rp['tingkat'];
                $addItem('ref_rapat', 'Rapat/Pertemuan di Luar Kantor', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'I.31.1.' . $codeSuffix,
                    'kelompok_sbm' => 'Rapat/Pertemuan di Luar Kantor',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => $rp['provinsi'],
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Rapat Luar Kantor (' . $tingkatShort . ') — ' . $rp['provinsi'],
                    'satuan' => $rp['satuan'] ?: 'OP',
                    'uang_harian' => $rp['fullboard'],
                    'keterangan' => 'Halfday ' . self::fmtRp($rp['halfday']) . ' · Fullday ' . self::fmtRp($rp['fullday']) . ' · Fullboard ' . self::fmtRp($rp['fullboard']),
                    'rincian' => [
                        'tingkat' => $rp['label'],
                        'provinsi' => $rp['provinsi'],
                        'halfday' => $rp['halfday'],
                        'fullday' => $rp['fullday'],
                        'fullboard' => $rp['fullboard'],
                    ],
                ]);
            }
            if ($rapatUhFullboard > 0) {
                $addItem('ref_rapat', 'Rapat/Pertemuan di Luar Kantor', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'I.31.2',
                    'kelompok_sbm' => 'Rapat/Pertemuan di Luar Kantor',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => null,
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Uang Harian Kegiatan Rapat/Pertemuan Fullboard di Luar Kantor',
                    'satuan' => 'OH',
                    'uang_harian' => $rapatUhFullboard,
                    'keterangan' => 'Berlaku nasional untuk peserta rapat Fullboard',
                    'rincian' => ['fullboard_uh' => $rapatUhFullboard],
                ]);
            }

            foreach ($transportDarat as $rt) {
                $addItem('ref_transport_darat', 'Transport Darat Ibukota Prov ke Kab/Kota (One Way)', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'II.1',
                    'kelompok_sbm' => 'Transportasi Darat (One Way)',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => $rt['provinsi'],
                    'kota_tujuan' => $rt['tujuan'],
                    'nama_tarif' => $rt['asal'] . ' → ' . $rt['tujuan'],
                    'satuan' => 'Orang/Kali',
                    'uang_harian' => 0,
                    'uang_transport' => (float) $rt['besaran'],
                    'keterangan' => $rt['provinsi'] . ' · PP ' . self::fmtRp((float) $rt['besaran'] * 2),
                    'rincian' => [
                        'provinsi' => $rt['provinsi'],
                        'asal' => $rt['asal'],
                        'tujuan' => $rt['tujuan'],
                        'one_way' => (float) $rt['besaran'],
                        'pp' => (float) $rt['besaran'] * 2,
                    ],
                ]);
            }

            foreach ($transportJakarta as $rj) {
                $addItem('ref_transport_jakarta', 'Transport DKI Jakarta ke Kab/Kota Sekitar (One Way)', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'II.2',
                    'kelompok_sbm' => 'Transportasi DKI Jakarta ke Sekitar',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => 'DKI Jakarta',
                    'kota_tujuan' => $rj['tujuan'],
                    'nama_tarif' => 'Jakarta → ' . $rj['tujuan'],
                    'satuan' => 'Orang/Kali',
                    'uang_harian' => 0,
                    'uang_transport' => (float) $rj['besaran'],
                    'keterangan' => 'One Way · PP ' . self::fmtRp((float) $rj['besaran'] * 2),
                    'rincian' => [
                        'asal' => 'Jakarta',
                        'tujuan' => $rj['tujuan'],
                        'one_way' => (float) $rj['besaran'],
                        'pp' => (float) $rj['besaran'] * 2,
                    ],
                ]);
            }

            if ($transporDalamKota > 0) {
                $addItem('ref_transport_dalam_kota', 'Transpor Kegiatan Dalam Kab/Kota (PP)', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'II.3',
                    'kelompok_sbm' => 'Transpor Dalam Kab/Kota (PP)',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => null,
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Transpor Kegiatan Dalam Kabupaten/Kota (PP)',
                    'satuan' => 'Orang/Kali',
                    'uang_harian' => 0,
                    'uang_transport' => $transporDalamKota,
                    'keterangan' => 'Berlaku nasional untuk perjalanan dalam kota pergi-pulang',
                    'rincian' => ['transpor_dalam_kota_pp' => $transporDalamKota],
                ]);
            }

            foreach ($taksiProv as $tk) {
                $addItem('ref_taksi', 'Taksi Bandara/Terminal/Pelabuhan DN', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'II.16',
                    'kelompok_sbm' => 'Taksi Bandara/Terminal/Pelabuhan',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => $tk['provinsi'],
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Taksi Bandara/Terminal — ' . $tk['provinsi'],
                    'satuan' => 'Orang/Kali',
                    'uang_harian' => 0,
                    'uang_transport' => (float) $tk['besaran'],
                    'keterangan' => 'One Way · PP ' . self::fmtRp((float) $tk['besaran'] * 2),
                    'rincian' => [
                        'provinsi' => $tk['provinsi'],
                        'one_way' => (float) $tk['besaran'],
                        'pp' => (float) $tk['besaran'] * 2,
                    ],
                ]);
            }

            foreach ($tiketDn as $tk) {
                $addItem('ref_tiket_dn', 'Tiket Pesawat Jaldis Dalam Negeri (PP)', 'referensi_jaldis', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'II.17',
                    'kelompok_sbm' => 'Tiket Pesawat Dalam Negeri (PP)',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => null,
                    'kota_tujuan' => $tk['tujuan'],
                    'nama_tarif' => 'Tiket PP ' . $tk['asal'] . ' — ' . $tk['tujuan'],
                    'satuan' => 'Orang/PP',
                    'uang_harian' => 0,
                    'uang_transport' => (float) $tk['ekonomi'],
                    'keterangan' => 'Bisnis ' . self::fmtRp((float) $tk['bisnis']) . ' · Ekonomi ' . self::fmtRp((float) $tk['ekonomi']),
                    'rincian' => [
                        'asal' => $tk['asal'],
                        'tujuan' => $tk['tujuan'],
                        'bisnis_pp' => (float) $tk['bisnis'],
                        'ekonomi_pp' => (float) $tk['ekonomi'],
                    ],
                ]);
            }
        }

        // 3. Categories: honorarium_umum & honorarium_dikti
        $wantHonorUmum = in_array('honorarium_umum', $categories, true);
        $wantHonorDikti = in_array('honorarium_dikti', $categories, true);

        foreach ($honorRows as $hr) {
            $secCfg = self::HONORARIUM_SECTIONS[$hr['section']] ?? null;
            if ($secCfg === null) {
                continue;
            }
            if ($secCfg['category'] === 'honorarium_umum' && !$wantHonorUmum) {
                continue;
            }
            if ($secCfg['category'] === 'honorarium_dikti' && !$wantHonorDikti) {
                continue;
            }
            $addItem($secCfg['group'], $secCfg['label'], $secCfg['category'], [
                'tipe_tarif' => 'honorarium',
                'kode_sbm' => $hr['kode_sbm'],
                'kelompok_sbm' => $secCfg['label'],
                'sifat_biaya' => 'batas_tertinggi',
                'provinsi' => null,
                'kota_tujuan' => null,
                'nama_tarif' => $hr['nama_tarif'],
                'satuan' => $hr['satuan'],
                'mata_uang' => $hr['mata_uang'],
                'uang_harian' => $hr['besaran'],
                'keterangan' => $hr['keterangan'],
                'rincian' => $hr['rincian'],
            ]);
        }

        if ($wantHonorUmum) {
            foreach ($satpamProv as $sp) {
                $addItem('honor_satpam', 'Honorarium Satpam, Pengemudi, Kebersihan & Pramubakti', 'honorarium_umum', [
                    'tipe_tarif' => 'honorarium',
                    'kode_sbm' => 'I.27.a',
                    'kelompok_sbm' => 'Honorarium Satpam/Pengemudi/Kebersihan/Pramubakti',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => $sp['provinsi'],
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Satpam & Pengemudi — ' . $sp['provinsi'],
                    'satuan' => 'OB',
                    'mata_uang' => 'IDR',
                    'uang_harian' => $sp['satpam_pengemudi'],
                    'keterangan' => 'Kebersihan/Pramubakti ' . self::fmtRp($sp['kebersihan_pramubakti']),
                    'rincian' => [
                        'provinsi' => $sp['provinsi'],
                        'satpam_pengemudi' => $sp['satpam_pengemudi'],
                        'kebersihan_pramubakti' => $sp['kebersihan_pramubakti'],
                    ],
                ]);
                $addItem('honor_satpam', 'Honorarium Satpam, Pengemudi, Kebersihan & Pramubakti', 'honorarium_umum', [
                    'tipe_tarif' => 'honorarium',
                    'kode_sbm' => 'I.27.b',
                    'kelompok_sbm' => 'Honorarium Satpam/Pengemudi/Kebersihan/Pramubakti',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => $sp['provinsi'],
                    'kota_tujuan' => null,
                    'nama_tarif' => 'Petugas Kebersihan & Pramubakti — ' . $sp['provinsi'],
                    'satuan' => 'OB',
                    'mata_uang' => 'IDR',
                    'uang_harian' => $sp['kebersihan_pramubakti'],
                    'keterangan' => 'Satpam/Pengemudi ' . self::fmtRp($sp['satpam_pengemudi']),
                    'rincian' => [
                        'provinsi' => $sp['provinsi'],
                        'satpam_pengemudi' => $sp['satpam_pengemudi'],
                        'kebersihan_pramubakti' => $sp['kebersihan_pramubakti'],
                    ],
                ]);
            }

            foreach ($pakarRows as $pr) {
                $addItem('honor_narasumber_pakar', 'Honorarium Narasumber/Pakar/Praktisi (Dapat Dilampaui)', 'honorarium_umum', [
                    'tipe_tarif' => 'honorarium',
                    'kode_sbm' => $pr['kode_sbm'],
                    'kelompok_sbm' => 'Honorarium Narasumber/Pakar/Praktisi/Profesional',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => null,
                    'kota_tujuan' => null,
                    'nama_tarif' => $pr['nama_tarif'],
                    'satuan' => $pr['satuan'],
                    'mata_uang' => $pr['mata_uang'],
                    'uang_harian' => $pr['besaran'],
                    'keterangan' => $pr['keterangan'],
                    'rincian' => $pr['rincian'],
                ]);
            }
        }

        // 4. Optional Category: jaldis_luar_negeri (USD)
        if (in_array('jaldis_luar_negeri', $categories, true)) {
            foreach ($uhLn as $u) {
                $addItem('ref_uh_ln', 'Uang Harian Jaldis Luar Negeri (USD)', 'jaldis_luar_negeri', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'I.29',
                    'kelompok_sbm' => 'Uang Harian Jaldis Luar Negeri (USD)',
                    'sifat_biaya' => 'batas_tertinggi',
                    'provinsi' => $u['region'] !== '' ? $u['region'] : null,
                    'kota_tujuan' => $u['negara'],
                    'nama_tarif' => 'UH Luar Negeri — ' . $u['negara'],
                    'satuan' => $u['satuan'] ?: 'OH',
                    'mata_uang' => 'USD',
                    'uang_harian' => $u['gol_d'],
                    'keterangan' => sprintf('Gol A $%s · B $%s · C $%s · D $%s', number_format($u['gol_a'], 0), number_format($u['gol_b'], 0), number_format($u['gol_c'], 0), number_format($u['gol_d'], 0)),
                    'rincian' => [
                        'kawasan' => $u['region'],
                        'negara' => $u['negara'],
                        'golongan_a' => $u['gol_a'],
                        'golongan_b' => $u['gol_b'],
                        'golongan_c' => $u['gol_c'],
                        'golongan_d' => $u['gol_d'],
                    ],
                ]);
            }
            foreach ($tiketLn as $tl) {
                $addItem('ref_tiket_ln', 'Tiket Pesawat Jaldis Luar Negeri PP (USD)', 'jaldis_luar_negeri', [
                    'tipe_tarif' => 'referensi_jaldis',
                    'kode_sbm' => 'II.18',
                    'kelompok_sbm' => 'Tiket Pesawat Luar Negeri PP (USD)',
                    'sifat_biaya' => 'dapat_dilampaui',
                    'provinsi' => $tl['region'] !== '' ? $tl['region'] : null,
                    'kota_tujuan' => $tl['kota'],
                    'nama_tarif' => 'Tiket LN PP — ' . $tl['kota'],
                    'satuan' => 'Orang/PP',
                    'mata_uang' => 'USD',
                    'uang_harian' => 0,
                    'uang_transport' => $tl['ekonomi'],
                    'keterangan' => sprintf('Eksekutif $%s · Bisnis $%s · Ekonomi $%s', number_format($tl['eksekutif'], 0), number_format($tl['bisnis'], 0), number_format($tl['ekonomi'], 0)),
                    'rincian' => [
                        'kawasan' => $tl['region'],
                        'kota' => $tl['kota'],
                        'eksekutif_pp' => $tl['eksekutif'],
                        'bisnis_pp' => $tl['bisnis'],
                        'ekonomi_pp' => $tl['ekonomi'],
                    ],
                ]);
            }
        }

        if ($items === []) {
            throw new InvalidArgumentException(
                'Tidak ditemukan tabel Standar Biaya Masukan (Perjalanan Dinas / Honorarium) yang dapat diekstrak dari PDF ini.'
            );
        }

        return [
            'meta' => [
                'nomor_peraturan' => $nomorPeraturan,
                'tahun_anggaran' => $tahun,
                'tahun_detected' => $tahunDetected,
                'page_count' => $pageCount,
                'home_provinsi' => $homeProvLabel,
                'categories' => $categories,
                'total_items' => count($items),
                'counts_by_tipe' => $countsByTipe,
                'groups' => array_values($groupMeta),
            ],
            'items' => $items,
        ];
    }

    /**
     * @param mixed $raw
     * @return string[]
     */
    private static function normalizeCategories(mixed $raw): array
    {
        if (!is_array($raw)) {
            return self::DEFAULT_CATEGORIES;
        }
        $out = [];
        foreach ($raw as $c) {
            $k = trim((string) $c);
            if ($k !== '' && in_array($k, self::ALL_CATEGORIES, true) && !in_array($k, $out, true)) {
                $out[] = $k;
            }
        }
        return $out !== [] ? $out : self::DEFAULT_CATEGORIES;
    }

    /**
     * Fast offset index for large PDFs (avoids copying 57k object bodies into RAM).
     *
     * @return array<int, array{0: int, 1: int}>
     */
    private static function buildObjectIndex(string &$pdfBytes): array
    {
        $index = [];
        if (preg_match_all('/^(\d+)\s+\d+\s+obj\b/m', $pdfBytes, $hdrs, PREG_OFFSET_CAPTURE)) {
            $count = count($hdrs[0]);
            $totalLen = strlen($pdfBytes);
            for ($i = 0; $i < $count; $i++) {
                $num = (int) $hdrs[1][$i][0];
                $start = $hdrs[0][$i][1];
                $end = ($i + 1 < $count) ? $hdrs[0][$i + 1][1] : $totalLen;
                $index[$num] = [$start, $end];
            }
        }
        return $index;
    }

    /**
     * @param array<int, array{0: int, 1: int}> $index
     */
    private static function getObjectBody(string &$pdfBytes, array &$index, int $num): string
    {
        if (!isset($index[$num])) {
            return '';
        }
        [$s, $e] = $index[$num];
        $chunk = substr($pdfBytes, $s, $e - $s);
        $endPos = strrpos($chunk, 'endobj');
        return $endPos !== false ? substr($chunk, 0, $endPos) : $chunk;
    }

    /**
     * @param array<int, array{0: int, 1: int}> $index
     * @return int[]
     */
    private static function resolvePageObjectIds(string &$pdfBytes, array &$index): array
    {
        $rootId = null;
        $tail = substr($pdfBytes, -4096);
        if (preg_match('/\/Root\s+(\d+)\s+\d+\s+R/', $tail, $rm) === 1) {
            $rootId = (int) $rm[1];
        } else {
            foreach ($index as $num => $_) {
                $body = self::getObjectBody($pdfBytes, $index, $num);
                if (str_contains($body, '/Catalog') && preg_match('/\/Type\s*\/Catalog\b/', $body) === 1) {
                    $rootId = $num;
                    break;
                }
            }
        }

        $pageIds = [];
        $visited = [];
        if ($rootId !== null) {
            $cat = self::getObjectBody($pdfBytes, $index, $rootId);
            if (preg_match('/\/Pages\s+(\d+)\s+\d+\s+R/', $cat, $pm) === 1) {
                $walk = static function (int $id) use (&$walk, &$pdfBytes, &$index, &$pageIds, &$visited): void {
                    if (isset($visited[$id])) {
                        return;
                    }
                    $visited[$id] = true;
                    $b = self::getObjectBody($pdfBytes, $index, $id);
                    if ($b === '') {
                        return;
                    }
                    if (preg_match('/\/Type\s*\/Pages\b/', $b) === 1 && preg_match('/\/Kids\s*\[(.*?)\]/s', $b, $km) === 1) {
                        if (preg_match_all('/(\d+)\s+\d+\s+R/', $km[1], $kids)) {
                            foreach ($kids[1] as $kid) {
                                $walk((int) $kid);
                            }
                        }
                    } elseif (preg_match('/\/Type\s*\/Page\b(?!s)/', $b) === 1) {
                        $pageIds[] = $id;
                    }
                };
                $walk((int) $pm[1]);
            }
        }

        if ($pageIds === []) {
            ksort($index);
            foreach ($index as $num => $_) {
                $b = self::getObjectBody($pdfBytes, $index, $num);
                if (preg_match('/\/Type\s*\/Page\b(?!s)/', $b) === 1) {
                    $pageIds[] = $num;
                }
            }
        }

        return $pageIds;
    }

    /**
     * @param array<int, array{0: int, 1: int}> $index
     */
    private static function extractPageStream(string &$pdfBytes, array &$index, int $pageObjId): string
    {
        $pBody = self::getObjectBody($pdfBytes, $index, $pageObjId);
        if ($pBody === '') {
            return '';
        }
        $cids = [];
        if (preg_match('/\/Contents\s+(\d+)\s+\d+\s+R/', $pBody, $cm) === 1) {
            $cids[] = (int) $cm[1];
        } elseif (preg_match('/\/Contents\s*\[(.*?)\]/s', $pBody, $cm) === 1) {
            if (preg_match_all('/(\d+)\s+\d+\s+R/', $cm[1], $r)) {
                foreach ($r[1] as $x) {
                    $cids[] = (int) $x;
                }
            }
        }

        $stream = '';
        foreach ($cids as $cid) {
            $cb = self::getObjectBody($pdfBytes, $index, $cid);
            $sp = strpos($cb, 'stream');
            $ep = strrpos($cb, 'endstream');
            if ($sp === false || $ep === false || $ep <= $sp + 6) {
                continue;
            }
            $dict = substr($cb, 0, $sp);
            $sd = substr($cb, $sp + 6, $ep - ($sp + 6));
            $sd = ltrim($sd, "\r\n");
            $sd = rtrim($sd, "\r\n");
            $isFlate = str_contains($dict, '/FlateDecode');
            $dec = $isFlate ? (@gzuncompress($sd) ?: @gzinflate($sd)) : $sd;
            if (is_string($dec)) {
                $stream .= $dec . "\n";
            }
        }

        return $stream;
    }

    /**
     * @return array<int, array{y: float, cells: array<int, array{x: float, y: float, t: string}>}>
     */
    private static function extractPageRows(string $stream): array
    {
        $items = [];
        if (!preg_match_all('/(?:^|\s)BT\s+(.*?)\s+ET(?=\s|$)/s', $stream, $blks)) {
            return [];
        }

        $tokPat = '/([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+Tm'
            . '|([+-]?\d+(?:\.\d+)?)\s+([+-]?\d+(?:\.\d+)?)\s+T[dD]'
            . '|\[(.*?)\]\s*TJ'
            . '|\(((?:\\\\.|[^\\\\()])*)\)\s*Tj'
            . '|<([0-9A-Fa-f\s]+)>\s*Tj/s';

        foreach ($blks[1] as $blk) {
            if (!preg_match_all($tokPat, $blk, $ms, PREG_SET_ORDER)) {
                continue;
            }
            $curX = 0.0;
            $curY = 0.0;
            $parts = [];
            $flush = static function () use (&$items, &$parts, &$curX, &$curY): void {
                if ($parts === []) {
                    return;
                }
                $txt = self::normalizeText(implode('', $parts));
                if ($txt !== '') {
                    $items[] = ['x' => round($curX, 1), 'y' => round($curY, 1), 't' => $txt];
                }
                $parts = [];
            };

            foreach ($ms as $m) {
                if (isset($m[1]) && $m[1] !== '') {
                    $flush();
                    $curX = (float) $m[5];
                    $curY = (float) $m[6];
                } elseif (isset($m[7]) && $m[7] !== '') {
                    $flush();
                    $curX += (float) $m[7];
                    $curY += (float) $m[8];
                } elseif (isset($m[9]) && $m[9] !== '') {
                    $parts[] = self::decodeTjArray($m[9]);
                } elseif (isset($m[10]) && $m[10] !== '') {
                    $parts[] = self::decodeLiteral($m[10]);
                } elseif (isset($m[11]) && $m[11] !== '') {
                    $parts[] = self::decodeHex($m[11]);
                }
            }
            $flush();
        }

        usort($items, static fn (array $a, array $b): int => ($b['y'] <=> $a['y']) ?: ($a['x'] <=> $b['x']));

        $rows = [];
        foreach ($items as $it) {
            $placed = false;
            foreach ($rows as &$row) {
                if (abs($row['y'] - $it['y']) <= 3.5) {
                    $row['cells'][] = $it;
                    $placed = true;
                    break;
                }
            }
            unset($row);
            if (!$placed) {
                $rows[] = ['y' => $it['y'], 'cells' => [$it]];
            }
        }

        // CRITICAL: re-sort each Y-row's cells by X ascending after clustering
        foreach ($rows as &$row) {
            usort($row['cells'], static fn (array $a, array $b): int => $a['x'] <=> $b['x']);
        }
        unset($row);

        return $rows;
    }

    private static function decodeLiteral(string $s): string
    {
        $out = '';
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];
            if ($c === '\\' && $i + 1 < $len) {
                $n = $s[++$i];
                if ($n === 'n') {
                    $out .= "\n";
                } elseif ($n === 'r') {
                    $out .= "\r";
                } elseif ($n === 't') {
                    $out .= "\t";
                } elseif ($n === 'b') {
                    $out .= "\x08";
                } elseif ($n === 'f') {
                    $out .= "\x0C";
                } elseif ($n === '(' || $n === ')' || $n === '\\') {
                    $out .= $n;
                } elseif ($n === "\r" || $n === "\n") {
                    if ($n === "\r" && $i + 1 < $len && $s[$i + 1] === "\n") {
                        $i++;
                    }
                } elseif ($n >= '0' && $n <= '7') {
                    $oct = $n;
                    for ($k = 0; $k < 2 && $i + 1 < $len && $s[$i + 1] >= '0' && $s[$i + 1] <= '7'; $k++) {
                        $oct .= $s[++$i];
                    }
                    $out .= chr((int) octdec($oct));
                } else {
                    $out .= $n;
                }
            } else {
                $out .= $c;
            }
        }
        return mb_check_encoding($out, 'UTF-8') ? $out : (string) mb_convert_encoding($out, 'UTF-8', 'Windows-1252');
    }

    private static function decodeTjArray(string $raw): string
    {
        $out = '';
        if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)|<([0-9A-Fa-f\s]+)>|([+-]?\d+(?:\.\d+)?)/s', $raw, $ps, PREG_SET_ORDER)) {
            foreach ($ps as $p) {
                if (isset($p[1]) && $p[1] !== '') {
                    $out .= self::decodeLiteral($p[1]);
                } elseif (isset($p[2]) && $p[2] !== '') {
                    $out .= self::decodeHex($p[2]);
                } elseif (isset($p[3]) && $p[3] !== '' && (float) $p[3] < -180.0) {
                    $out .= ' ';
                }
            }
        }
        return $out;
    }

    private static function decodeHex(string $raw): string
    {
        $hex = preg_replace('/\s+/', '', $raw) ?? '';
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
        return mb_check_encoding($bin, 'UTF-8') ? $bin : (string) mb_convert_encoding($bin, 'UTF-8', 'Windows-1252');
    }

    private static function normalizeText(string $s): string
    {
        $s = str_replace(["\r", "\n", "\t", "\xC2\xA0", "\xE2\x80\x93", "\xE2\x80\x94"], [' ', ' ', ' ', ' ', '-', '-'], $s);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        return trim($s);
    }

    /**
     * Join cells intelligently, gluing split single letters/digits/dots produced by Word PDF exports.
     *
     * @param array<int, array{x: float, y: float, t: string}> $cells
     */
    private static function joinRowSmart(array $cells): string
    {
        $out = '';
        $prevEnd = -999.0;
        $prevText = '';
        foreach ($cells as $c) {
            $t = $c['t'];
            if ($out === '') {
                $out = $t;
            } else {
                $gap = $c['x'] - $prevEnd;
                $glue = false;
                if ($gap <= 3.2 && (preg_match('/^[\d.,)]$/', $t) === 1 || preg_match('/^[a-zA-Z.,-]$/', $t) === 1)) {
                    if (preg_match('/[\d.,Rp$]$/', $prevText) === 1 || preg_match('/^[a-zA-Z]$/', $prevText) === 1) {
                        $glue = true;
                    }
                }
                if ($t === '.' && preg_match('/^[a-zA-Z0-9]+$/', $prevText) === 1 && $gap <= 8.0) {
                    $glue = true;
                }
                $out .= $glue ? $t : (' ' . $t);
            }
            $prevText = $t;
            $prevEnd = $c['x'] + max(4.0, strlen($t) * 4.5);
        }
        return self::normalizeText($out);
    }

    /**
     * Glue split numeric/prefix patterns at the start of a line (e.g. "2 8 .1" -> "28.1", "2 7." -> "27.", "b ." -> "b.").
     */
    private static function joinLeadingCode(string $line): string
    {
        $line = ltrim($line);
        // "2 8 .1" or "1 8 .2" or "2 1 .1" -> "28.1" / "18.2" / "21.1"
        $line = (string) preg_replace('/^(\d)\s+(\d)\s*\.\s*(\d)\b/', '$1$2.$3', $line);
        // "3 0 ." or "2 7 ." or "1 9 ." -> "30." / "27." / "19."
        $line = (string) preg_replace('/^(\d)\s+(\d)\s*\./', '$1$2.', $line);
        // "2 1 HONORARIUM" (missing dot) -> keep as "21 HONORARIUM"
        $line = (string) preg_replace('/^(\d)\s+(\d)\s+(?=[A-Z])/', '$1$2 ', $line);
        // "3. H O N O R AR I U M ..." -> collapse spaced-out heading letters (e.g. UKPBJ on p.5)
        if (preg_match('/^(\d{1,2}\.?)\s+(.+)$/', $line, $spM) === 1) {
            $compact = strtoupper(str_replace(' ', '', $spM[2]));
            if (str_contains($compact, 'HONORARIUMPERANGKATUNITKERJAPENGADAANBARANGDANJASA')) {
                $line = $spM[1] . ' HONORARIUM PERANGKAT UNIT KERJA PENGADAAN BARANG DAN JASA (UKPBJ)';
            }
        }
        // "a ." / "b ." / "1 )" -> "a." / "b." / "1)"
        $line = (string) preg_replace('/^([a-zA-Z]|\d{1,2})\s+([.)])/', '$1$2', $line);
        // "2 .1" -> "2.1"
        $line = (string) preg_replace('/^(\d)\s*\.\s*(\d)\b/', '$1.$2', $line);
        return $line;
    }

    /**
     * Collapse split numbers inside a column slice (e.g. "Rp3 00 .000" -> "Rp300.000", "Rp 966 .000" -> "Rp966.000").
     */
    private static function joinNumericString(string $raw): string
    {
        $s = self::normalizeText($raw);
        $s = (string) preg_replace('/(Rp|US\$|\$)\s+/', '$1', $s);
        $s = (string) preg_replace('/(\d)\s+\./', '$1.', $s);
        $s = (string) preg_replace('/\.\s+(\d)/', '.$1', $s);
        $s = (string) preg_replace('/(\d)\s+(\d{1,3}(?:\.\d{3})*)\b/', '$1$2', $s);
        $s = (string) preg_replace('/(\d)\s+(\d)\b/', '$1$2', $s);
        $s = (string) preg_replace('/(\d{3})\s+0\b/', '$10', $s);
        return trim($s);
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return string
     */
    private static function collectXRange(array $cells, float $minX, float $maxX): string
    {
        $parts = [];
        foreach ($cells as $c) {
            if ($c['x'] >= $minX && $c['x'] < $maxX) {
                $parts[] = $c['t'];
            }
        }
        return self::normalizeText(implode(' ', $parts));
    }

    /**
     * Canonicalize Indonesian province names (collapses spaced letters & SUMATERA/SUMATRA variants).
     *
     * @return array{key: string, label: string}
     */
    public static function canonicalProvince(string $raw): array
    {
        $s = strtoupper(self::normalizeText($raw));
        $s = (string) preg_replace('/\bPROVINSI\b/', '', $s);
        $s = str_replace(['D.K.I.', 'D.I.', 'DKI.', 'DI.'], ['DKI ', 'DI ', 'DKI ', 'DI '], $s);
        $s = str_replace('.', ' ', $s);
        $s = self::normalizeText($s);

        // Collapse sequences of single uppercase letters separated by single spaces:
        // "R I A U" -> "RIAU", "J A M B I" -> "JAMBI", "B A N T E N" -> "BANTEN", "A C E H" -> "ACEH", "P A P U A" -> "PAPUA"
        $s = (string) preg_replace_callback('/\b(?:[A-Z]\s+){2,}[A-Z]\b/', static function (array $m): string {
            return str_replace(' ', '', $m[0]);
        }, $s);

        $s = str_replace('SUMATERA', 'SUMATRA', $s);
        $s = str_replace('NANGGROE ACEH DARUSSALAM', 'ACEH', $s);
        $s = str_replace('DAERAH KHUSUS IBUKOTA', 'DKI', $s);
        $s = str_replace('DAERAH ISTIMEWA', 'DI', $s);
        $s = str_replace('KEP ', 'KEPULAUAN ', $s);
        $s = str_replace('KEPULAUAN BANGKA BELITUNG', 'BANGKA BELITUNG', $s);
        $s = self::normalizeText($s);

        $label = self::PROVINCE_LABELS[$s] ?? self::titleCase($s);
        return ['key' => $s, 'label' => $label];
    }

    private static function isProvinceHeader(string $raw): bool
    {
        $canon = self::canonicalProvince($raw);
        return isset(self::PROVINCE_LABELS[$canon['key']]);
    }

    private static function titleCase(string $s): string
    {
        $s = mb_convert_case(mb_strtolower(self::normalizeText($s), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        $s = str_replace(['Dki ', 'Di ', 'Dan ', 'Ke ', 'Di '], ['DKI ', 'DI ', 'dan ', 'ke ', 'di '], $s);
        return $s;
    }

    /**
     * @param string[] $lines
     * @return array{0: ?string, 1: ?int}
     */
    private static function detectRegulationMetadata(array $lines): array
    {
        $nomor = null;
        $tahun = null;
        $pmkNo = null;
        $pmkYear = null;

        foreach ($lines as $line) {
            $clean = self::joinNumericString($line);
            if ($pmkNo === null && preg_match('/\bNOMOR\s+(\d{1,4})\s+TAHUN\s+(\d{4})\b/i', $clean, $m) === 1) {
                $pmkNo = (int) $m[1];
                $pmkYear = (int) $m[2];
            }
            if ($tahun === null && preg_match('/STANDAR\s+BIAYA\s+MASUKAN\s+TAHUN\s+ANGGARAN\s+(\d{4})/i', $clean, $ym) === 1) {
                $t = (int) $ym[1];
                if ($t >= 2000 && $t <= 2155) {
                    $tahun = $t;
                }
            }
        }
        if ($pmkNo !== null && $pmkYear !== null) {
            $nomor = 'PMK No. ' . $pmkNo . ' Tahun ' . $pmkYear;
        }
        return [$nomor, $tahun];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     */
    private static function isTableChromeRow(string $rawJoined, array $cells): bool
    {
        $upper = strtoupper(trim($rawJoined));
        if ($upper === '') {
            return true;
        }
        if (preg_match('/^\(\s*1\s*\)\s+\(\s*2\s*\)\s+\(\s*3\s*\)/', $upper) === 1) {
            return true;
        }
        if (preg_match('/^NO\.?\s+(URAIAN|PROVINSI|NEGARA|KOTA|IBUKOTA)\b/', $upper) === 1) {
            return true;
        }
        if (preg_match('/^(LAMPIRAN\s+[IVX]+|STANDAR BIAYA MASUKAN TAHUN ANGGARAN|YANG BERSIFAT (SEBAGAI BATAS TERTINGGI|DAPAT DILAMPAUI))/', $upper) === 1) {
            return true;
        }
        if (preg_match('/^\(DALAM\s+US\$\)$/', $upper) === 1) {
            return true;
        }
        return false;
    }

    private static function isLampiran1Heading(int $num, string $title, int $currentSection, bool $hasDot = true): bool
    {
        if ($num < 1 || $num > 35) {
            return false;
        }
        // Headings only move monotonically forward (allow jumping past missing headings, prevent false repeats)
        if ($currentSection > 0 && $num <= $currentSection) {
            return false;
        }
        $u = strtoupper($title);
        // Without a dot after the number, require strong heading keyword (HONORARIUM / SATUAN BIAYA / UANG)
        if (!$hasDot) {
            return (bool) preg_match('/^(HONOR[A-Z]*IUM\b|SATUAN\s+BIAYA\b)/', $u);
        }
        return (bool) preg_match('/^(HONOR[A-Z]*IUM|SATUAN\s+BIAYA|UANG\s+|BIAYA\s+)/', $u);
    }

    private static function isLampiran2Heading(int $num, string $title, int $currentSection): bool
    {
        if ($num < 1 || $num > 25) {
            return false;
        }
        if ($currentSection > 0 && $num <= $currentSection) {
            return false;
        }
        $u = strtoupper($title);
        return (bool) preg_match('/^(SATUAN\s+BIAYA|HONOR[A-Z]*IUM|BIAYA\s+)/', $u);
    }

    private static function cleanTitle(string $title): string
    {
        $s = self::normalizeText($title);
        $s = (string) preg_replace('/\bHONORARARIUM\b/i', 'Honorarium', $s);
        // Strip trailing inline satuan + amount if present
        $s = (string) preg_replace('/\s+(OH|OK|OB|OJ|OJP|OP|Orang\/Kali|Orang\/Bulan|Unit\/Bulan)\s+(Rp|US\$|\$).*/i', '', $s);
        return self::titleCase($s);
    }

    /**
     * Extract IDR or USD monetary amount from a text snippet.
     */
    private static function extractFirstAmount(string $raw, string $currency = 'IDR'): float
    {
        $joined = self::joinNumericString($raw);
        if ($currency === 'USD') {
            if (preg_match('/(?:US\$|\$)\s*([\d.,]+)/', $joined, $m) === 1) {
                return self::parseUsd($m[1]);
            }
            if (preg_match('/\b(\d{1,3}(?:,\d{3})+|\d+)\b/', $joined, $m2) === 1) {
                return self::parseUsd($m2[1]);
            }
            return 0.0;
        }
        if (preg_match('/Rp\s*([\d.]+(?:,\d{1,2})?)/i', $joined, $m) === 1) {
            return self::parseRupiah($m[1]);
        }
        return 0.0;
    }

    /**
     * @return float[]
     */
    private static function extractAllIdrAmounts(string $raw): array
    {
        $joined = self::joinNumericString($raw);
        $out = [];
        if (preg_match_all('/Rp\s*([\d.]+(?:,\d{1,2})?)/i', $joined, $ms)) {
            foreach ($ms[1] as $val) {
                $n = self::parseRupiah($val);
                if ($n > 0) {
                    $out[] = $n;
                }
            }
        }
        return $out;
    }

    /**
     * @return float[]
     */
    private static function extractAllUsdAmounts(string $raw): array
    {
        // Do NOT run joinNumericString() here — adjacent USD columns are space-separated integers (e.g. "659 563 505 447").
        $s = self::normalizeText($raw);
        $s = (string) preg_replace('/(US\$|\$)\s+/', '$1', $s);
        $out = [];
        if (preg_match_all('/(?:US\$|\$)?\b(\d{1,3}(?:,\d{3})+|\d{2,5})\b/', $s, $ms)) {
            foreach ($ms[1] as $val) {
                $n = self::parseUsd($val);
                if ($n > 0) {
                    $out[] = $n;
                }
            }
        }
        return $out;
    }

    private static function parseRupiah(string $val): float
    {
        $clean = str_replace('.', '', trim($val));
        $clean = str_replace(',', '.', $clean);
        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private static function parseUsd(string $val): float
    {
        $clean = str_replace(',', '', trim($val));
        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private static function fmtRp(float $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    private static function truncate(string $s, int $max): string
    {
        return mb_strlen($s, 'UTF-8') > $max ? mb_substr($s, 0, $max, 'UTF-8') : $s;
    }

    // =========================================================================
    // Section Parsers — Lampiran I
    // =========================================================================

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseUhDnRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 92.0);
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $provRaw = self::collectXRange($cells, 92.0, 290.0);
        $amounts = self::extractAllIdrAmounts(self::collectXRange($cells, 340.0, 610.0));
        if ($provRaw === '' || count($amounts) < 3) {
            return null;
        }
        $canon = self::canonicalProvince($provRaw);
        return [
            'key' => $canon['key'],
            'provinsi' => $canon['label'],
            'luar_kota' => $amounts[0],
            'dalam_kota_8jam' => $amounts[1],
            'diklat' => $amounts[2],
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseRepresentasiRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 92.0);
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $uraian = self::collectXRange($cells, 92.0, 290.0);
        $satuan = self::collectXRange($cells, 290.0, 345.0);
        $amounts = self::extractAllIdrAmounts(self::collectXRange($cells, 345.0, 610.0));
        if ($uraian === '' || count($amounts) < 2) {
            return null;
        }
        return [
            'uraian' => self::titleCase(str_replace(' /', '/', str_replace('/ ', '/', $uraian))),
            'satuan' => $satuan !== '' ? $satuan : 'OH',
            'luar_kota' => $amounts[0],
            'dalam_kota_8jam' => $amounts[1],
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parsePenginapanRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 95.0);
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $provRaw = self::collectXRange($cells, 95.0, 240.0);
        $amounts = self::extractAllIdrAmounts(self::collectXRange($cells, 280.0, 612.0));
        if ($provRaw === '' || count($amounts) < 4) {
            return null;
        }
        $canon = self::canonicalProvince($provRaw);
        return [
            'key' => $canon['key'],
            'provinsi' => $canon['label'],
            'eselon_1' => $amounts[0],
            'eselon_2' => $amounts[1],
            'eselon_3_gol4' => $amounts[2],
            'eselon_4_gol321' => $amounts[3],
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseRapatRow(array $cells, string $tingkat, string $label): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 95.0);
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $provRaw = self::collectXRange($cells, 95.0, 260.0);
        $satuan = self::collectXRange($cells, 260.0, 325.0);
        $amounts = self::extractAllIdrAmounts(self::collectXRange($cells, 325.0, 612.0));
        if ($provRaw === '' || count($amounts) < 3) {
            return null;
        }
        $canon = self::canonicalProvince($provRaw);
        return [
            'tingkat' => $tingkat,
            'label' => $label,
            'provinsi' => $canon['label'],
            'satuan' => $satuan !== '' ? $satuan : 'OP',
            'halfday' => $amounts[0],
            'fullday' => $amounts[1],
            'fullboard' => $amounts[2],
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseUhLnRow(array $cells, string &$curRegion): ?array
    {
        $noTxt = self::collectXRange($cells, 55.0, 90.0);
        $nameTxt = self::collectXRange($cells, 90.0, 210.0);
        $satTxt = self::collectXRange($cells, 210.0, 260.0);
        $numTxt = self::collectXRange($cells, 260.0, 612.0);
        $nums = self::extractAllUsdAmounts($numTxt);

        if ($noTxt === '' && $nameTxt !== '' && count($nums) === 0 && preg_match('/^[A-Z\s\/&-]+$/', strtoupper($nameTxt)) === 1) {
            $curRegion = self::titleCase($nameTxt);
            return null;
        }
        if (preg_match('/^\d{1,3}\.?$/', $noTxt) !== 1 || $nameTxt === '' || count($nums) < 4) {
            return null;
        }
        return [
            'region' => $curRegion,
            'negara' => self::normalizeText($nameTxt),
            'satuan' => $satTxt !== '' ? $satTxt : 'OH',
            'gol_a' => $nums[0],
            'gol_b' => $nums[1],
            'gol_c' => $nums[2],
            'gol_d' => $nums[3],
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseSatpamRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 55.0, 88.0);
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $provRaw = self::collectXRange($cells, 88.0, 310.0);
        $amounts = self::extractAllIdrAmounts(self::collectXRange($cells, 360.0, 612.0));
        if ($provRaw === '' || count($amounts) < 2) {
            return null;
        }
        $canon = self::canonicalProvince($provRaw);
        return [
            'provinsi' => $canon['label'],
            'satpam_pengemudi' => $amounts[0],
            'kebersihan_pramubakti' => $amounts[1],
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseSingleLineHonor(array $cells, int $section, string $sectionTitle): ?array
    {
        $amt = self::extractFirstAmount(self::joinRowSmart($cells), 'IDR');
        if ($amt <= 0) {
            return null;
        }
        $satuan = self::extractSatuanFromRow($cells);
        return [
            'section' => $section,
            'kode_sbm' => 'I.' . $section,
            'nama_tarif' => $sectionTitle,
            'satuan' => $satuan !== '' ? $satuan : 'OK',
            'mata_uang' => 'IDR',
            'besaran' => $amt,
            'keterangan' => 'Lampiran I Bagian ' . $section,
            'rincian' => ['bagian' => $section, 'uraian' => $sectionTitle, 'satuan' => $satuan !== '' ? $satuan : 'OK', 'besaran' => $amt],
        ];
    }

    /**
     * Stateful 4-column Honorarium table parser for Lampiran I (NO | URAIAN | SATUAN | BESARAN).
     *
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @param array<string, mixed> $hState
     * @return array<string, mixed>|null
     */
    private static function parseHonorariumTableRow(array $cells, string $normHead, int $section, array &$hState, int $lampiran): ?array
    {
        // Detect price cell on the right side (x >= 445 for most tables)
        $priceRaw = self::collectXRange($cells, 445.0, 612.0);
        $joinedPrice = self::joinNumericString($priceRaw);
        $mataUang = 'IDR';
        $amount = 0.0;
        if (preg_match('/(?:US\$|\$)\s*([\d.,]+)/', $joinedPrice, $um) === 1) {
            $mataUang = 'USD';
            $amount = self::parseUsd($um[1]);
        } elseif (preg_match('/Rp\s*([\d.]+(?:,\d{1,2})?)/i', $joinedPrice, $rm) === 1) {
            $amount = self::parseRupiah($rm[1]);
        }

        // Also catch price slightly left (x >= 400) if nothing found >= 445
        if ($amount <= 0) {
            $priceAlt = self::joinNumericString(self::collectXRange($cells, 395.0, 612.0));
            if (preg_match('/(?:US\$|\$)\s*([\d.,]+)/', $priceAlt, $um2) === 1) {
                $mataUang = 'USD';
                $amount = self::parseUsd($um2[1]);
            } elseif (preg_match('/Rp\s*([\d.]+(?:,\d{1,2})?)/i', $priceAlt, $rm2) === 1) {
                $amount = self::parseRupiah($rm2[1]);
            }
        }

        // Split uraian & satuan (skipping column 1 NO. below x=95 unless it carries sub-code)
        $satuan = '';
        $uraianParts = [];
        $leadCode = '';

        foreach ($cells as $c) {
            $x = $c['x'];
            $t = $c['t'];
            if ($x >= 468.0 && (str_contains($t, 'Rp') || str_contains($t, '$') || preg_match('/^[\d.,]+$/', $t) === 1)) {
                continue;
            }
            if ($x >= 380.0 && $x < 480.0 && self::looksLikeSatuan($t)) {
                $satuan = trim($satuan . ' ' . $t);
                continue;
            }
            if ($x >= 380.0 && (str_contains($t, 'Rp') || str_contains($t, '$'))) {
                continue;
            }
            $uraianParts[] = $t;
        }
        $uraianLine = self::joinLeadingCode(implode(' ', $uraianParts));
        $uraianLine = self::normalizeText($uraianLine);

        if ($uraianLine === '' && $amount <= 0) {
            return null;
        }

        // Match hierarchical code prefix
        $isSubNum = preg_match('/^(\d{1,2}\.\d+(?:\.\d+)?)\s+(.*)$/', $uraianLine, $snm) === 1;
        $isLetter = preg_match('/^([a-z])\.\s+(.*)$/', $uraianLine, $ltm) === 1;
        $isParenNum = preg_match('/^(\d{1,2})\)\s+(.*)$/', $uraianLine, $pnm) === 1;

        // If this row has NO price: it is a parent heading OR continuation of a wrapped line
        if ($amount <= 0) {
            if ($isSubNum) {
                $hState['sub_code'] = $snm[1];
                $hState['sub_title'] = self::normalizeText($snm[2]);
                $hState['sub_letter'] = '';
                $hState['sub_letter_title'] = '';
                $hState['sub_item'] = '';
                $hState['pending_uraian'] = '';
                $hState['pending_satuan'] = $satuan;
                $hState['pending_code'] = $snm[1];
            } elseif ($isLetter) {
                $hState['sub_letter'] = $ltm[1];
                $hState['sub_letter_title'] = self::normalizeText($ltm[2]);
                $hState['sub_item'] = '';
                $hState['pending_uraian'] = '';
                $hState['pending_satuan'] = $satuan;
                $hState['pending_code'] = trim($hState['sub_code'] . '.' . $ltm[1], '.');
            } elseif ($isParenNum) {
                $hState['sub_item'] = $pnm[1];
                $hState['pending_uraian'] = self::normalizeText($pnm[2]);
                $hState['pending_satuan'] = $satuan;
                $hState['pending_code'] = trim($hState['sub_code'] . ($hState['sub_letter'] !== '' ? '.' . $hState['sub_letter'] : '') . '.' . $pnm[1], '.');
            } else {
                // Wrapped continuation of previous heading or pending item
                if (preg_match('/^(Nilai\s+pagu|Satuan|Keterangan|Catatan|Atau\s+)/i', $uraianLine) === 1 || $hState['pending_uraian'] !== '') {
                    $hState['pending_uraian'] = trim($hState['pending_uraian'] . ' ' . $uraianLine);
                    if ($satuan !== '') {
                        $hState['pending_satuan'] = trim($hState['pending_satuan'] . ' ' . $satuan);
                    }
                } elseif ($hState['sub_letter'] !== '' && $hState['sub_letter_title'] !== '') {
                    $hState['sub_letter_title'] = self::normalizeText($hState['sub_letter_title'] . ' ' . $uraianLine);
                } elseif ($hState['sub_title'] !== '') {
                    $hState['sub_title'] = self::normalizeText($hState['sub_title'] . ' ' . $uraianLine);
                }
            }
            return null;
        }

        // Row HAS a valid price -> build descriptive title & kode_sbm
        $prefixTag = $lampiran === 2 ? 'II.' : 'I.';
        $itemLabel = '';
        $codeParts = [];

        if ($isSubNum) {
            $hState['sub_code'] = $snm[1];
            $hState['sub_title'] = self::normalizeText($snm[2]);
            $hState['sub_letter'] = '';
            $hState['sub_letter_title'] = '';
            $hState['sub_item'] = '';
            $leadCode = $prefixTag . $snm[1];
            $itemLabel = self::normalizeText($snm[2]);
            $hState['pending_uraian'] = '';
        } elseif ($isLetter) {
            $hState['sub_letter'] = $ltm[1];
            $itemLabel = self::normalizeText($ltm[2]);
            $base = $hState['sub_code'] !== '' ? $hState['sub_code'] : (string) $section;
            $leadCode = $prefixTag . $base . '.' . $ltm[1];
            $hState['sub_letter_title'] = '';
            $hState['pending_uraian'] = '';
        } elseif ($isParenNum) {
            $hState['sub_item'] = $pnm[1];
            $itemLabel = self::normalizeText($pnm[2]);
            $base = $hState['sub_code'] !== '' ? $hState['sub_code'] : (string) $section;
            $mid = $hState['sub_letter'] !== '' ? ('.' . $hState['sub_letter']) : '';
            $leadCode = $prefixTag . $base . $mid . '.' . $pnm[1];
            $hState['pending_uraian'] = '';
        } else {
            $combined = trim($hState['pending_uraian'] . ' ' . $uraianLine);
            $itemLabel = $combined !== '' ? $combined : ($hState['sub_letter_title'] ?: $hState['sub_title']);
            if ($hState['pending_code'] !== '') {
                $leadCode = $prefixTag . $hState['pending_code'];
            } else {
                $codeParts = [$hState['sub_code'] !== '' ? $hState['sub_code'] : (string) $section];
                if ($hState['sub_letter'] !== '') {
                    $codeParts[] = $hState['sub_letter'];
                }
                $leadCode = $prefixTag . implode('.', $codeParts);
            }
            if ($satuan === '' && $hState['pending_satuan'] !== '') {
                $satuan = $hState['pending_satuan'];
            }
            $hState['pending_uraian'] = '';
            $hState['pending_satuan'] = '';
            $hState['pending_code'] = '';
        }

        // Compose clean readable name with parent context when itemLabel is generic (e.g. "Nilai pagu dana s.d. Rp1 miliar")
        $nameParts = [];
        if (!$isSubNum && $hState['sub_title'] !== '' && strlen($hState['sub_title']) <= 90) {
            $subShort = self::shortenSubTitle($hState['sub_title']);
            if ($subShort !== '' && stripos($itemLabel, $subShort) === false) {
                $nameParts[] = $subShort;
            }
        }
        if ($hState['sub_letter_title'] !== '' && !$isLetter && strlen($hState['sub_letter_title']) <= 60) {
            if (stripos($itemLabel, $hState['sub_letter_title']) === false) {
                $nameParts[] = $hState['sub_letter_title'];
            }
        }
        if ($itemLabel !== '') {
            $nameParts[] = $itemLabel;
        }
        $namaTarif = self::normalizeText(implode(' — ', array_filter($nameParts, static fn (string $v): bool => $v !== '')));
        if ($namaTarif === '') {
            $namaTarif = $hState['section_title'];
        }
        $namaTarif = self::cleanEmbeddedSpacing($namaTarif);

        $satuanClean = self::normalizeSatuan($satuan);
        if ($satuanClean === '') {
            $satuanClean = self::extractSatuanFromRow($cells);
        }
        if ($satuanClean === '') {
            $satuanClean = 'OK';
        }

        return [
            'section' => $section,
            'kode_sbm' => self::truncate($leadCode, 40),
            'nama_tarif' => self::truncate($namaTarif, 150),
            'satuan' => self::truncate($satuanClean, 40),
            'mata_uang' => $mataUang,
            'besaran' => $amount,
            'keterangan' => self::truncate($hState['section_title'], 255),
            'rincian' => [
                'lampiran' => $lampiran === 2 ? 'Lampiran II' : 'Lampiran I',
                'kode' => $leadCode,
                'bagian' => $hState['section_title'],
                'sub_bagian' => $hState['sub_title'],
                'uraian' => $namaTarif,
                'satuan' => $satuanClean,
                'mata_uang' => $mataUang,
                'besaran' => $amount,
            ],
        ];
    }

    /**
     * Lampiran II #8: Honorarium Narasumber/Pakar/Praktisi/Profesional (handles IDR & USD).
     *
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @param array<string, mixed> $hState
     * @return array<string, mixed>|null
     */
    private static function parsePakarRow(array $cells, string $normHead, array &$hState): ?array
    {
        $row = self::parseHonorariumTableRow($cells, $normHead, 8, $hState, 2);
        if ($row === null) {
            return null;
        }
        if (stripos($row['nama_tarif'], 'Narasumber/Pakar') === false) {
            $row['nama_tarif'] = self::truncate('Narasumber/Pakar — ' . $row['nama_tarif'], 150);
        }
        return $row;
    }

    private static function shortenSubTitle(string $s): string
    {
        $s = self::normalizeText($s);
        $s = str_ireplace('Honorarium ', '', $s);
        $s = str_ireplace('Kuasa Pengguna Anggaran', 'KPA', $s);
        $s = str_ireplace('Pejabat Pembuat Komitmen', 'PPK', $s);
        $s = str_ireplace('Pejabat Penguji Tagihan dan Penandatangan Surat Perintah Membayar', 'PPSPM', $s);
        $s = str_ireplace('Staf Pengelola Keuangan/Bendahara Pengeluaran Pembantu/Petugas Pengelolaan Administrasi Belanja Pegawai', 'SPK/BPP/PPABP', $s);
        return trim($s, " -:");
    }

    private static function cleanEmbeddedSpacing(string $s): string
    {
        $s = str_replace(['Rp 5 00', 'Rp5 00', 'y ang '], ['Rp500', 'Rp500', 'yang '], $s);
        $s = (string) preg_replace('/\bRp\s*(\d)\s+(\d{2})\b/', 'Rp$1$2', $s);
        $s = (string) preg_replace('/\s+([,.;:])/', '$1', $s);
        $s = (string) preg_replace('/\s*\/\s*/', '/', $s);
        return self::normalizeText($s);
    }

    private static function looksLikeSatuan(string $t): bool
    {
        $u = strtoupper(trim($t));
        if ($u === '') {
            return false;
        }
        return in_array($u, [
            'OB', 'OH', 'OK', 'OJ', 'OJP', 'OP', 'OT', 'OTER', 'ORG', 'ORANG', 'PER', 'MODUL',
            'BUTIR', 'SOAL', 'PROPOSAL', 'JUDUL', 'NASKAH', 'LAPORAN', 'PAKET', 'KEGIATAN',
            'ORANG/KALI', 'ORANG/BULAN', 'ORANG/HARI', 'ORANG/JAM', 'ORANG/PAKET',
            'ORANG/TERBITAN', 'ORANG/MODUL', 'ORANG/SKS', 'ORANG/KEGIATAN', 'ORANG/SOAL',
            'ORANG/MATA', 'PER/BUKU', 'MAHASISWA/SEMESTER', 'PESERTA/KEGIATAN', 'SKS',
        ], true) || str_contains($u, '/');
    }

    private static function normalizeSatuan(string $s): string
    {
        $s = self::normalizeText($s);
        $s = (string) preg_replace('/\s*\/\s*/', '/', $s);
        return $s;
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     */
    private static function extractSatuanFromRow(array $cells): string
    {
        $parts = [];
        foreach ($cells as $c) {
            if ($c['x'] >= 380.0 && $c['x'] < 485.0 && !str_contains($c['t'], 'Rp') && !str_contains($c['t'], '$')) {
                $parts[] = $c['t'];
            }
        }
        return self::normalizeSatuan(implode(' ', $parts));
    }

    // =========================================================================
    // Section Parsers — Lampiran II
    // =========================================================================

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseTransportDaratRow(array $cells, string &$curProvKey, string &$curProvLabel): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 96.0);
        $asalTxt = self::collectXRange($cells, 96.0, 220.0);
        $tujuanTxt = self::collectXRange($cells, 220.0, 385.0);
        $amt = self::extractFirstAmount(self::collectXRange($cells, 440.0, 612.0), 'IDR');

        if ($noTxt === '' && $asalTxt !== '' && $tujuanTxt === '' && $amt <= 0 && self::isProvinceHeader($asalTxt)) {
            $canon = self::canonicalProvince($asalTxt);
            $curProvKey = $canon['key'];
            $curProvLabel = $canon['label'];
            return null;
        }

        if (preg_match('/^\d{1,3}\.?$/', $noTxt) !== 1 || $asalTxt === '' || $tujuanTxt === '' || $amt <= 0) {
            return null;
        }
        return [
            'provKey' => $curProvKey,
            'provinsi' => $curProvLabel,
            'asal' => self::normalizeText($asalTxt),
            'tujuan' => self::normalizeText($tujuanTxt),
            'besaran' => $amt,
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseTransportJakartaRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 96.0);
        $asalTxt = self::collectXRange($cells, 96.0, 220.0);
        $tujuanTxt = self::collectXRange($cells, 220.0, 385.0);
        $amt = self::extractFirstAmount(self::collectXRange($cells, 440.0, 612.0), 'IDR');
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1 || $asalTxt === '' || $tujuanTxt === '' || $amt <= 0) {
            return null;
        }
        return [
            'asal' => self::normalizeText($asalTxt),
            'tujuan' => self::normalizeText($tujuanTxt),
            'besaran' => $amt,
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseTaksiRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 60.0, 100.0);
        if (preg_match('/^\d{1,2}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $provRaw = self::collectXRange($cells, 100.0, 330.0);
        $amt = self::extractFirstAmount(self::collectXRange($cells, 420.0, 612.0), 'IDR');
        if ($provRaw === '' || $amt <= 0) {
            return null;
        }
        $canon = self::canonicalProvince($provRaw);
        return [
            'key' => $canon['key'],
            'provinsi' => $canon['label'],
            'besaran' => $amt,
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseTiketDnRow(array $cells): ?array
    {
        $noTxt = self::collectXRange($cells, 65.0, 118.0);
        if (preg_match('/^\d{1,3}\.?$/', $noTxt) !== 1) {
            return null;
        }
        $asal = self::collectXRange($cells, 118.0, 238.0);
        $tujuan = self::collectXRange($cells, 238.0, 360.0);
        $bisnis = self::extractFirstAmount(self::collectXRange($cells, 360.0, 455.0), 'IDR');
        $ekonomi = self::extractFirstAmount(self::collectXRange($cells, 455.0, 612.0), 'IDR');
        if ($asal === '' || $tujuan === '' || ($bisnis <= 0 && $ekonomi <= 0)) {
            return null;
        }
        return [
            'asal' => self::titleCase($asal),
            'tujuan' => self::titleCase($tujuan),
            'bisnis' => $bisnis,
            'ekonomi' => $ekonomi,
        ];
    }

    /**
     * @param array<int, array{x: float, y: float, t: string}> $cells
     * @return array<string, mixed>|null
     */
    private static function parseTiketLnRow(array $cells, string &$curRegion): ?array
    {
        $noTxt = self::collectXRange($cells, 65.0, 108.0);
        $kota = self::collectXRange($cells, 108.0, 290.0);
        $numsRaw = self::collectXRange($cells, 290.0, 612.0);
        $nums = self::extractAllUsdAmounts($numsRaw);

        if ($noTxt === '' && $kota !== '' && count($nums) === 0 && preg_match('/^[A-Z\s\/&-]+$/', strtoupper($kota)) === 1) {
            $curRegion = self::titleCase($kota);
            return null;
        }
        if (preg_match('/^\d{1,3}\.?$/', $noTxt) !== 1 || $kota === '' || count($nums) < 3) {
            return null;
        }
        return [
            'region' => $curRegion,
            'kota' => self::normalizeText($kota),
            'eksekutif' => $nums[0],
            'bisnis' => $nums[1],
            'ekonomi' => $nums[2],
        ];
    }
}
