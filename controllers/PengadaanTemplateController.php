<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
foreach ([
    '/helpers/PengadaanTextRuns.php',
    '/models/AppSettingModel.php',
    '/models/PengadaanTemplateModel.php',
    '/services/PengadaanPanduanService.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

final class PengadaanTemplateController extends Controller
{
    /** @var array<string, string> */
    public const KATEGORI_LABELS = [
        'jasa_lainnya' => 'Dasar / Jasa Lainnya',
        'barang' => 'Pengadaan Barang',
        'konstruksi' => 'Pekerjaan Konstruksi',
        'konsultansi' => 'Jasa Konsultansi',
    ];

    /**
     * Daftar ringkas token dinamis {{...}} untuk chip sisip cepat pada editor template.
     *
     * @return array<string, list<string>>
     */
    public static function tokenGroups(): array
    {
        return [
            'Instansi & Pejabat' => [
                'kementerian', 'nama_satker', 'alamat_satker', 'email_satker', 'kode_satker',
                'no_hp', 'tahun_anggaran', 'kode_akun',
                'nama_kpa', 'nip_kpa', 'nama_ppk', 'nip_ppk', 'jabatan_ppk',
                'nama_pejabat_pengadaan', 'nip_pejabat_pengadaan', 'jabatan_pejabat_pengadaan',
                'nama_bendahara', 'nip_bendahara',
            ],
            'Penyedia & Legalitas' => [
                'nama_perusahaan', 'nama_direktur', 'npwp', 'alamat_perusahaan',
                'email_perusahaan', 'no_hp_perusahaan', 'nama_bank', 'no_rekening',
                'atas_nama_rekening', 'nomor_akta_notaris', 'tgl_akta_notaris',
            ],
            'Kontrak & Jadwal' => [
                'nama_pekerjaan', 'nomor_kontrak', 'tgl_kontrak', 'tgl_mulai', 'tgl_selesai',
                'waktu_pelaksanaan', 'terbilang_waktu_pelaksanaan', 'masa_pemeliharaan',
                'terbilang_masa_pemeliharaan', 'cara_pembayaran', 'cara_pembayaran_sskk',
                'metode_pemilihan', 'jenis_kontrak', 'sebutan_kontrak', 'singkatan_kontrak',
                'klausul_pembayaran', 'klausul_pho', 'dasar_kontrak', 'dasar_sppbj',
                'kak_dasar_mulai', 'kak_dokumen_kontrak',
                'alokasi_tahap_1', 'alokasi_tahap_2', 'alokasi_tahap_3', 'alokasi_tahap_4', 'alokasi_tahap_5',
            ],
            'Keuangan & Pajak' => [
                'dpp', 'ppn', 'ppn_persen', 'nilai_kontrak', 'terbilang_nilai',
                'jenis_pph_label', 'tarif_pph_label', 'nilai_pph', 'nilai_bersih', 'terbilang_nilai_bersih',
                'dpp_hps', 'ppn_hps', 'total_hps', 'terbilang_total_hps',
                'dpp_penawaran', 'ppn_penawaran', 'total_penawaran', 'terbilang_total_penawaran',
                'dpp_negosiasi', 'ppn_negosiasi', 'total_negosiasi', 'terbilang_total_negosiasi',
                'efisiensi_anggaran', 'persen_efisiensi', 'terbilang_efisiensi',
            ],
            'Dokumen Hulu' => [
                'nomor_dokumen', 'tgl_dokumen', 'kalimat_tanggal', 'kalimat_tanggal_bakn',
                'tgl_kak', 'tgl_hps', 'nomor_upl', 'tgl_upl', 'nomor_spes', 'tgl_spes',
                'nomor_bakn', 'tgl_bakn', 'nomor_penawaran', 'tgl_penawaran',
                'nomor_bahpl', 'tgl_bahpl', 'nomor_sppbj', 'tgl_sppbj',
                'nomor_spmk', 'tgl_spmk', 'nomor_bapp', 'tgl_bapp', 'nomor_bast', 'tgl_bast',
                'nomor_pho', 'tgl_pho', 'tgl_akhir_pemeliharaan',
            ],
            'Termin & Judul' => [
                'nama_termin', 'milestone_termin', 'kumulatif_persen', 'nilai_termin',
                'label_termin_spasi', 'label_termin_upper_spasi',
                'judul_undangan', 'singkatan_undangan', 'judul_hasil_pemilihan',
                'judul_hasil_pemilihan_upper', 'singkatan_hasil_pemilihan',
                'judul_bapp', 'singkatan_bapp', 'judul_bapp_termin', 'judul_bapp_upper',
                'judul_bast', 'singkatan_bast', 'judul_bast_termin', 'judul_bast_upper',
                'judul_bap_termin', 'judul_bap_upper',
                'capaian_prestasi_bapp', 'capaian_prestasi_bap', 'capaian_serah_terima_bast',
                'nilai_pembayaran_bapp', 'terbilang_pembayaran_bapp',
                'nilai_pembayaran_bast', 'terbilang_pembayaran_bast',
                'nilai_pembayaran_bap', 'terbilang_pembayaran_bap',
                'tahap_pembayaran_bap', 'tahapan_bayar_bast', 'keterangan_penyerahan_bast',
            ],
        ];
    }

    public function index(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $templates = (new PengadaanTemplateModel($pdo))->all();

        $uniqueCodes = [];
        $numberedCount = 0;
        $customizedCount = 0;
        foreach ($templates as $tpl) {
            $uniqueCodes[(string) $tpl['kode_dokumen']] = true;
            if (!empty($tpl['is_numbered'])) {
                $numberedCount++;
            }
            if ((string) $tpl['blocks_json'] !== (string) $tpl['default_blocks_json']) {
                $customizedCount++;
            }
        }

        $this->render('pengadaan/template_list', [
            'pageTitle' => 'Template Dokumen Pengadaan — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Template Dokumen',
            'breadcrumb' => 'Pengadaan Barang & Jasa / Template Dokumen',
            'settings' => $settings,
            'templates' => $templates,
            'kategoriLabels' => self::KATEGORI_LABELS,
            'faseOptions' => PengadaanPanduanService::FASE,
            'stats' => [
                'total' => count($templates),
                'kode_unik' => count($uniqueCodes),
                'bernomor' => $numberedCount,
                'customized' => $customizedCount,
            ],
        ], 'app');
    }

    public function editForm(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);

        $id = (int) ($_GET['id'] ?? 0);
        $pdo = Database::pdo();
        $settings = (new AppSettingModel($pdo))->get();
        $tpl = (new PengadaanTemplateModel($pdo))->find($id);

        if ($tpl === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $this->render('pengadaan/template_edit', [
            'pageTitle' => 'Edit Template ' . $tpl['kode_dokumen'] . ' — ' . ($settings['nama_aplikasi'] ?? APP_NAME_DEFAULT),
            'pageHeading' => 'Edit Redaksi: ' . $tpl['kode_dokumen'],
            'breadcrumb' => 'Pengadaan Barang & Jasa / Template Dokumen / ' . $tpl['kode_dokumen'],
            'settings' => $settings,
            'template' => $tpl,
            'kategoriLabel' => self::KATEGORI_LABELS[(string) $tpl['kategori']] ?? (string) $tpl['kategori'],
            'isCustomized' => ((string) $tpl['blocks_json'] !== (string) $tpl['default_blocks_json']),
            'previewUrl' => AppUrlHelper::url('?page=doc_canvas&doc_type=pengadaan_tpl&ref_id=' . $id . '&preview=1'),
            'tokenGroups' => self::tokenGroups(),
        ], 'app');
    }

    public function update(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        if ($id <= 0) {
            $this->flash('error', 'ID template tidak valid.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $existing = $tplModel->find($id);
        if ($existing === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $rawPayload = $_POST['blocks_payload'] ?? '';
        $decoded = null;
        if (is_string($rawPayload) && trim($rawPayload) !== '') {
            $decoded = json_decode($rawPayload, true);
        } elseif (isset($_POST['blocks']) && is_array($_POST['blocks'])) {
            $decoded = $_POST['blocks'];
        }

        if (!is_array($decoded)) {
            $this->flash('error', 'Format data redaksi template tidak valid.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
            return;
        }

        try {
            $merged = self::mergeEditedBlocks($existing['blocks'], $decoded);
            $ok = $tplModel->updateBlocks($id, $merged, AuthHelper::id());
            if (!$ok) {
                $this->flash('error', 'Gagal memperbarui template dokumen.');
            } else {
                $this->flash('success', "Redaksi template {$existing['kode_dokumen']} berhasil disimpan.");
            }
        } catch (InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PengadaanTemplateController::update error: ' . $e->getMessage());
            $this->flash('error', 'Terjadi kesalahan saat menyimpan template dokumen.');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
    }

    public function reset(): void
    {
        AuthHelper::requireRoles(['administrator', 'pengadaan']);
        CsrfHelper::requireValid();

        $id = (int) ($_POST['id_template'] ?? 0);
        if ($id <= 0) {
            $this->flash('error', 'ID template tidak valid.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        $tplModel = new PengadaanTemplateModel(Database::pdo());
        $existing = $tplModel->find($id);
        if ($existing === null) {
            $this->flash('error', 'Template dokumen tidak ditemukan.');
            $this->redirect(AppUrlHelper::url('?page=pengadaan_template'));
            return;
        }

        if ($tplModel->resetToDefault($id, AuthHelper::id())) {
            $this->flash('success', "Template {$existing['kode_dokumen']} berhasil dikembalikan ke redaksi standar.");
        } else {
            $this->flash('error', 'Gagal mereset template dokumen.');
        }

        $this->redirect(AppUrlHelper::url('?page=pengadaan_template_edit&id=' . $id));
    }

    /**
     * Gabungkan suntingan teks dari editor dengan properti tata letak bawaan tiap blok
     * sehingga metadata (align, indent_cm, width_cm, colspan, source, id, type) tetap utuh.
     *
     * @param list<array<string, mixed>> $existingBlocks
     * @param list<mixed> $incomingBlocks
     * @return list<array<string, mixed>>
     */
    private static function mergeEditedBlocks(array $existingBlocks, array $incomingBlocks): array
    {
        $clean = static fn (mixed $v): string => PengadaanTextRuns::stripInvisible(str_replace("\r\n", "\n", (string) ($v ?? '')));
        $cleanLines = static function (mixed $v) use ($clean): array {
            if (is_array($v)) {
                return array_values(array_map($clean, $v));
            }
            $str = $clean($v);
            return $str === '' ? [] : explode("\n", $str);
        };

        $existingById = [];
        foreach ($existingBlocks as $eb) {
            if (is_array($eb) && isset($eb['id'])) {
                $existingById[(string) $eb['id']] = $eb;
            }
        }

        $out = [];
        foreach ($incomingBlocks as $inc) {
            if (!is_array($inc)) {
                continue;
            }
            $id = trim((string) ($inc['id'] ?? ''));
            if ($id === '' || !isset($existingById[$id])) {
                throw new InvalidArgumentException("ID blok '{$id}' tidak dikenal atau tidak diperbolehkan pada template ini.");
            }
            $base = $existingById[$id];
            $type = strtolower(trim((string) ($base['type'] ?? '')));

            if (PengadaanTemplateModel::isStructuralBlock($base)) {
                $next = $base;
                if ($type === 'tanda_tangan' && isset($inc['columns']) && is_array($inc['columns']) && isset($base['columns']) && is_array($base['columns'])) {
                    foreach ($base['columns'] as $cIdx => $colBase) {
                        if (!isset($inc['columns'][$cIdx]) || !is_array($inc['columns'][$cIdx])) {
                            continue;
                        }
                        $colInc = $inc['columns'][$cIdx];
                        $next['columns'][$cIdx]['lines'] = $cleanLines($colInc['lines'] ?? ($colBase['lines'] ?? []));
                        $next['columns'][$cIdx]['nama'] = $clean($colInc['nama'] ?? ($colBase['nama'] ?? ''));
                        $next['columns'][$cIdx]['nip_or_role'] = $clean($colInc['nip_or_role'] ?? ($colBase['nip_or_role'] ?? ''));
                        if (array_key_exists('meterai', $colBase) || array_key_exists('meterai', $colInc)) {
                            $m = $clean($colInc['meterai'] ?? ($colBase['meterai'] ?? ''));
                            if ($m !== '') {
                                $next['columns'][$cIdx]['meterai'] = $m;
                            } else {
                                unset($next['columns'][$cIdx]['meterai']);
                            }
                        }
                    }
                } elseif ($type === 'data_table' && isset($inc['summary_rows']) && is_array($inc['summary_rows']) && isset($base['summary_rows']) && is_array($base['summary_rows'])) {
                    foreach ($base['summary_rows'] as $sIdx => $srBase) {
                        if (!isset($inc['summary_rows'][$sIdx]) || !is_array($inc['summary_rows'][$sIdx])) {
                            continue;
                        }
                        $next['summary_rows'][$sIdx]['label'] = $clean($inc['summary_rows'][$sIdx]['label'] ?? ($srBase['label'] ?? ''));
                        $next['summary_rows'][$sIdx]['value'] = $clean($inc['summary_rows'][$sIdx]['value'] ?? ($srBase['value'] ?? ''));
                    }
                }
                $out[] = $next;
                continue;
            }

            $next = $base;
            switch ($type) {
                case 'judul':
                    $next['title'] = $clean($inc['title'] ?? ($base['title'] ?? ''));
                    $next['subtitles'] = $cleanLines($inc['subtitles'] ?? ($base['subtitles'] ?? []));
                    if (array_key_exists('nomor_template', $base) || array_key_exists('nomor_template', $inc)) {
                        $next['nomor_template'] = $clean($inc['nomor_template'] ?? ($base['nomor_template'] ?? ''));
                    }
                    break;

                case 'kepala_surat':
                    foreach (['kota_tanggal', 'nomor', 'sifat', 'lampiran', 'hal'] as $f) {
                        $next[$f] = $clean($inc[$f] ?? ($base[$f] ?? ''));
                    }
                    break;

                case 'tujuan':
                    $next['lines'] = $cleanLines($inc['lines'] ?? ($base['lines'] ?? []));
                    break;

                case 'subjudul':
                case 'paragraf':
                    $next['text'] = $clean($inc['text'] ?? ($base['text'] ?? ''));
                    break;

                case 'pasal':
                    $next['nomor'] = $clean($inc['nomor'] ?? ($base['nomor'] ?? ''));
                    $next['judul'] = $clean($inc['judul'] ?? ($base['judul'] ?? ''));
                    break;

                case 'kv_table':
                case 'info_box_table':
                    if (isset($inc['rows']) && is_array($inc['rows'])) {
                        $rows = [];
                        foreach ($inc['rows'] as $r) {
                            if (!is_array($r)) {
                                continue;
                            }
                            $rows[] = [
                                'label' => $clean($r['label'] ?? ''),
                                'value' => $clean($r['value'] ?? ''),
                            ];
                        }
                        $next['rows'] = $rows;
                    }
                    break;

                case 'ketentuan_tab':
                    if (isset($inc['rows']) && is_array($inc['rows'])) {
                        $rows = [];
                        foreach ($inc['rows'] as $r) {
                            if (!is_array($r)) {
                                continue;
                            }
                            $rows[] = [
                                'num' => $clean($r['num'] ?? ''),
                                'label' => $clean($r['label'] ?? ''),
                                'value' => $clean($r['value'] ?? ''),
                            ];
                        }
                        $next['rows'] = $rows;
                    }
                    break;

                case 'daftar':
                    if (isset($inc['items']) && is_array($inc['items'])) {
                        $items = [];
                        foreach ($inc['items'] as $it) {
                            if (!is_array($it)) {
                                continue;
                            }
                            $entry = ['text' => $clean($it['text'] ?? '')];
                            $lbl = $clean($it['label'] ?? '');
                            if ($lbl !== '') {
                                $entry['label'] = $lbl;
                            }
                            $items[] = $entry;
                        }
                        $next['items'] = $items;
                    }
                    break;

                case 'tembusan':
                    $next['items'] = array_values(array_filter(
                        $cleanLines($inc['items'] ?? ($base['items'] ?? [])),
                        static fn (string $s): bool => trim($s) !== ''
                    ));
                    break;

                case 'data_table':
                    // static data_table only (dynamic already handled in structural guard branch above)
                    if (isset($inc['static_rows']) && is_array($inc['static_rows'])) {
                        $sRows = [];
                        foreach ($inc['static_rows'] as $sr) {
                            if (!is_array($sr)) {
                                continue;
                            }
                            $sRows[] = array_values(array_map($clean, $sr));
                        }
                        $next['static_rows'] = $sRows;
                    }
                    if (isset($inc['summary_rows']) && is_array($inc['summary_rows']) && isset($base['summary_rows']) && is_array($base['summary_rows'])) {
                        foreach ($base['summary_rows'] as $sIdx => $srBase) {
                            if (!isset($inc['summary_rows'][$sIdx]) || !is_array($inc['summary_rows'][$sIdx])) {
                                continue;
                            }
                            $next['summary_rows'][$sIdx]['label'] = $clean($inc['summary_rows'][$sIdx]['label'] ?? ($srBase['label'] ?? ''));
                            $next['summary_rows'][$sIdx]['value'] = $clean($inc['summary_rows'][$sIdx]['value'] ?? ($srBase['value'] ?? ''));
                        }
                    }
                    break;

                case 'kuitansi_header':
                    foreach (['ta_label', 'ta_value', 'mak_label', 'mak_value', 'title', 'nomor', 'sudah_terima', 'uang_sejumlah', 'untuk_pembayaran', 'jumlah_box', 'catatan_pajak'] as $f) {
                        $next[$f] = $clean($inc[$f] ?? ($base[$f] ?? ''));
                    }
                    if (isset($inc['penerimaan_ttd']) && is_array($inc['penerimaan_ttd'])) {
                        $ptBase = is_array($base['penerimaan_ttd'] ?? null) ? $base['penerimaan_ttd'] : [];
                        $ptInc = $inc['penerimaan_ttd'];
                        $next['penerimaan_ttd'] = [
                            'lines' => $cleanLines($ptInc['lines'] ?? ($ptBase['lines'] ?? [])),
                            'nama' => $clean($ptInc['nama'] ?? ($ptBase['nama'] ?? '')),
                            'nip_or_role' => $clean($ptInc['nip_or_role'] ?? ($ptBase['nip_or_role'] ?? '')),
                            'meterai' => $clean($ptInc['meterai'] ?? ($ptBase['meterai'] ?? '')),
                        ];
                    }
                    break;

                case 'sskk_table':
                    if (isset($inc['rows']) && is_array($inc['rows'])) {
                        $rows = [];
                        foreach ($inc['rows'] as $r) {
                            if (!is_array($r)) {
                                continue;
                            }
                            $isiOut = [];
                            foreach (($r['isi'] ?? []) as $isiItem) {
                                if (is_array($isiItem)) {
                                    $entry = ['t' => $clean($isiItem['t'] ?? '')];
                                    if (!empty($isiItem['b'])) {
                                        $entry['b'] = true;
                                    }
                                    $isiOut[] = $entry;
                                } else {
                                    $isiOut[] = ['t' => $clean($isiItem)];
                                }
                            }
                            $rows[] = [
                                'klausul' => $clean($r['klausul'] ?? ''),
                                'no_ssuk' => $clean($r['no_ssuk'] ?? ''),
                                'isi' => $isiOut,
                            ];
                        }
                        $next['rows'] = $rows;
                    }
                    break;

                case 'ssuk_clauses':
                    foreach (['spk_title', 'spk_subtitle', 'ssuk_title', 'ssuk_subtitle'] as $f) {
                        if (array_key_exists($f, $base) || array_key_exists($f, $inc)) {
                            $next[$f] = $clean($inc[$f] ?? ($base[$f] ?? ''));
                        }
                    }
                    if (isset($inc['spk_terms']) && is_array($inc['spk_terms'])) {
                        $terms = [];
                        foreach ($inc['spk_terms'] as $st) {
                            if (!is_array($st)) {
                                continue;
                            }
                            $isiOut = [];
                            foreach (($st['isi'] ?? []) as $isiItem) {
                                if (!is_array($isiItem)) {
                                    $isiOut[] = ['t' => $clean($isiItem)];
                                    continue;
                                }
                                $entry = ['t' => $clean($isiItem['t'] ?? '')];
                                if (isset($isiItem['n']) && $clean($isiItem['n']) !== '') {
                                    $entry['n'] = $clean($isiItem['n']);
                                }
                                if (isset($isiItem['d']) && (int) $isiItem['d'] > 0) {
                                    $entry['d'] = (int) $isiItem['d'];
                                }
                                $isiOut[] = $entry;
                            }
                            $terms[] = [
                                'n' => $clean($st['n'] ?? ''),
                                'judul' => $clean($st['judul'] ?? ''),
                                'isi' => $isiOut,
                            ];
                        }
                        $next['spk_terms'] = $terms;
                    }
                    if (isset($inc['ssuk_items']) && is_array($inc['ssuk_items'])) {
                        $items = [];
                        foreach ($inc['ssuk_items'] as $si) {
                            if (!is_array($si)) {
                                continue;
                            }
                            if (array_key_exists('bab', $si)) {
                                $items[] = [
                                    'n' => $clean($si['n'] ?? ''),
                                    'bab' => $clean($si['bab'] ?? ''),
                                ];
                                continue;
                            }
                            $isiOut = [];
                            foreach (($si['isi'] ?? []) as $isiItem) {
                                if (!is_array($isiItem)) {
                                    $isiOut[] = ['t' => $clean($isiItem)];
                                    continue;
                                }
                                $entry = ['t' => $clean($isiItem['t'] ?? '')];
                                if (isset($isiItem['n']) && $clean($isiItem['n']) !== '') {
                                    $entry['n'] = $clean($isiItem['n']);
                                }
                                if (isset($isiItem['d']) && (int) $isiItem['d'] > 0) {
                                    $entry['d'] = (int) $isiItem['d'];
                                }
                                $isiOut[] = $entry;
                            }
                            $items[] = [
                                'n' => $clean($si['n'] ?? ''),
                                'judul' => $clean($si['judul'] ?? ''),
                                'isi' => $isiOut,
                            ];
                        }
                        $next['ssuk_items'] = $items;
                    }
                    break;

                default:
                    // page_break or unknown block type kept verbatim
                    break;
            }

            $out[] = $next;
        }

        return $out;
    }
}
