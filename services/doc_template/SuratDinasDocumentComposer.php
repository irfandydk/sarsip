<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
foreach ([
    '/helpers/DateHelper.php',
    '/services/PengadaanCalculationService.php',
    '/services/doc_template/TemplatePageStyle.php',
    '/services/doc_template/TemplateBlockNormalizer.php',
    '/services/canvas/PengadaanCanvasBuilder.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

/**
 * Generates exact Drive-matched v2 editable blocks for all 13 official KPP Kendari templates
 * (plus fallback composition for custom imported .docx templates).
 * Output blocks are owned by each `surat_dinas` record so users can freely edit, add/delete
 * paragraphs, resize/merge/split tables, and auto-insert catchwords without touching templates.
 */
final class SuratDinasDocumentComposer
{
    /** @var array<string, array{profile: string, default_sub_mode: string, label: string}> */
    public const PROFILE_META = [
        'SPRIN' => ['profile' => 'sprin', 'default_sub_mode' => 'pangkat', 'label' => 'SPRIN Tanpa Lampiran'],
        'SPRIN_LAMP' => ['profile' => 'sprin_lamp', 'default_sub_mode' => 'pangkat', 'label' => 'SPRIN Dengan Lampiran'],
        'SPPH' => ['profile' => 'spph', 'default_sub_mode' => 'pangkat', 'label' => 'PLH / Pelaksana Harian'],
        'SK' => ['profile' => 'sk', 'default_sub_mode' => 'nip', 'label' => 'Surat Keputusan (SK)'],
        'SD_TUNGGAL' => ['profile' => 'sd_tunggal', 'default_sub_mode' => 'pangkat', 'label' => 'Surat Dinas Tunggal'],
        'SD_LAMP' => ['profile' => 'sd_lamp', 'default_sub_mode' => 'pangkat', 'label' => 'Surat Dinas Lampiran'],
        'ND' => ['profile' => 'nd', 'default_sub_mode' => 'pangkat', 'label' => 'Nota Dinas'],
        'ND_BIAYA' => ['profile' => 'nd_biaya', 'default_sub_mode' => 'pangkat', 'label' => 'Nota Dinas Biaya'],
        'SPENG' => ['profile' => 'speng', 'default_sub_mode' => 'nip', 'label' => 'Surat Pengantar'],
        'PENG' => ['profile' => 'peng', 'default_sub_mode' => 'pangkat', 'label' => 'Pengumuman'],
        'PNY' => ['profile' => 'pny', 'default_sub_mode' => 'pangkat', 'label' => 'Surat Pernyataan'],
        'BAA' => ['profile' => 'baa', 'default_sub_mode' => 'nip', 'label' => 'Berita Acara'],
        'SKET' => ['profile' => 'sket', 'default_sub_mode' => 'nip', 'label' => 'Surat Keterangan'],
    ];

    /**
     * @return array{profile: string, default_sub_mode: string, label: string}
     */
    public static function profileForCode(string $kodeDokumen): array
    {
        $k = strtoupper(trim($kodeDokumen));
        return self::PROFILE_META[$k] ?? ['profile' => 'custom', 'default_sub_mode' => 'pangkat', 'label' => 'Template Kustom'];
    }

    /**
     * Unified form & hybrid metadata for all 43 administrasi templates (with fallback for custom imports).
     *
     * @return array<string, mixed>
     */
    public static function templateMetaForCode(string $kodeDokumen, string $kategori = '', string $tahun = ''): array
    {
        static $bankMeta = null;
        if ($bankMeta === null) {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
            $seedFile = $root . '/database/seeds/administrasi_bank_templates_data.php';
            if (is_file($seedFile)) {
                require_once $seedFile;
                $bankMeta = function_exists('administrasi_bank_template_meta') ? administrasi_bank_template_meta() : [];
            } else {
                $bankMeta = [];
            }
        }
        $k = strtoupper(trim($kodeDokumen));
        $kat = strtolower(trim($kategori));
        $ta = $tahun !== '' ? $tahun : (string) date('Y');

        if (isset($bankMeta[$k]) && is_array($bankMeta[$k])) {
            $m = $bankMeta[$k];
        } else {
            $m = [
                'default_perihal' => '',
                'default_sifat' => 'Biasa',
                'default_lampiran' => '-',
                'default_kepada_yth' => '',
                'default_alamat_tujuan' => 'Tempat',
                'default_ttd_sub_mode' => in_array($kat, ['surat_keputusan', 'surat_pernyataan', 'surat_keterangan', 'surat_pengantar', 'berita_acara'], true) ? 'nip' : 'pangkat',
                'ttd_role_prefix' => '',
                'show_sifat' => in_array($kat, ['surat_keluar', 'undangan', 'surat_edaran', 'lainnya'], true),
                'show_lampiran' => in_array($kat, ['surat_keluar', 'surat_pengantar', 'undangan', 'lainnya'], true),
                'show_tujuan' => in_array($kat, ['surat_keluar', 'nota_dinas', 'surat_pengantar', 'undangan', 'lainnya'], true),
                'show_jadwal' => in_array($kat, ['surat_perintah', 'surat_tugas', 'pengumuman', 'berita_acara', 'undangan', 'lainnya'], true),
                'show_pegawai' => true,
                'show_pegawai_honor' => ($kat === 'surat_keputusan'),
                'show_pegawai_grup' => ($kat === 'surat_perintah' || $kat === 'surat_tugas'),
                'show_baa_foto' => ($kat === 'berita_acara'),
                'is_ready_preset' => false,
            ];
        }
        if (isset($m['default_perihal']) && is_string($m['default_perihal'])) {
            $m['default_perihal'] = str_ireplace('{{tahun_anggaran}}', $ta, $m['default_perihal']);
        }
        return $m;
    }

    /**
     * Load active DIPA context for a given fiscal year with safe fallback to app_settings.
     *
     * @param array<string, mixed> $settings
     * @return array{dipa_nomor: string, dipa_tanggal: string, dipa_revisi_ke: string, kode_satker: string}
     */
    public static function loadDipaContext(PDO $pdo, array $settings, int $year): array
    {
        $ta = $year > 0 ? $year : (int) date('Y');
        $dipa = null;
        try {
            $st = $pdo->prepare(
                'SELECT tahun_anggaran, kode_satker, nomor_dipa, tgl_dipa, revisi_ke
                 FROM master_dipa WHERE tahun_anggaran = ? LIMIT 1'
            );
            $st->execute([$ta]);
            $found = $st->fetch(PDO::FETCH_ASSOC);
            if (is_array($found)) {
                $dipa = $found;
            } else {
                $st2 = $pdo->query(
                    'SELECT tahun_anggaran, kode_satker, nomor_dipa, tgl_dipa, revisi_ke
                     FROM master_dipa WHERE is_active = 1 ORDER BY tahun_anggaran DESC LIMIT 1'
                );
                $found2 = $st2 ? $st2->fetch(PDO::FETCH_ASSOC) : false;
                if (is_array($found2)) {
                    $dipa = $found2;
                }
            }
        } catch (Throwable) {
            $dipa = null;
        }

        $kodeSatker = trim((string) (($dipa['kode_satker'] ?? '') ?: ($settings['kode_satker'] ?? '614816'))) ?: '614816';
        $nomorDipa = trim((string) (($dipa['nomor_dipa'] ?? '') ?: ($settings['nomor_dipa'] ?? '')));
        if ($nomorDipa === '') {
            $nomorDipa = "DIPA-107.01.1.{$kodeSatker}/{$ta}";
        }
        $tglRaw = trim((string) (($dipa['tgl_dipa'] ?? '') ?: ($settings['tgl_dipa'] ?? '')));
        $tglIndo = $tglRaw !== '' ? DateHelper::formatIndo($tglRaw) : "1 Desember " . ($ta - 1);
        $revisi = isset($dipa['revisi_ke']) ? (string) ((int) $dipa['revisi_ke']) : '0';

        return [
            'dipa_nomor' => $nomorDipa,
            'dipa_tanggal' => $tglIndo,
            'dipa_revisi_ke' => $revisi,
            'kode_satker' => $kodeSatker,
        ];
    }

    /**
     * Finalize Hybrid Preview blocks submitted from the form:
     * - Replaces temporary `[Otomatis saat disimpan]` / `{{nomor_surat}}` placeholders with real nomor.
     * - Stamps `surat_dinas_id` and `token` onto every `ttd_qr_slot`.
     * - Updates/appends `doc_foto_grid` when documentation photos exist.
     *
     * @param list<mixed> $blocks
     * @param list<array<string, mixed>> $baaFotos
     * @return list<array<string, mixed>>
     */
    public static function finalizeHybridBlocks(
        array $blocks,
        string $finalNomor,
        int $sdId,
        string $qrToken,
        array $baaFotos = [],
        string $perihal = ''
    ): array {
        $nomorDisp = trim($finalNomor) !== '' ? trim($finalNomor) : 'DRAFT';
        $replaceStr = static function (string $s) use ($nomorDisp): string {
            if (str_contains($s, '[Otomatis saat disimpan]')) {
                $s = str_replace('[Otomatis saat disimpan]', $nomorDisp, $s);
            }
            if (str_contains($s, '{{nomor_surat}}')) {
                $s = str_ireplace('{{nomor_surat}}', $nomorDisp, $s);
            }
            return $s;
        };
        $walk = static function (mixed $node) use (&$walk, $replaceStr): mixed {
            if (is_string($node)) {
                return $replaceStr($node);
            }
            if (is_array($node)) {
                foreach ($node as $k => $v) {
                    $node[$k] = $walk($v);
                }
            }
            return $node;
        };

        $out = [];
        $hasFotoGrid = false;
        foreach ($blocks as $blk) {
            if (!is_array($blk)) {
                continue;
            }
            $type = strtolower(trim((string) ($blk['type'] ?? '')));
            if ($type === 'ttd_qr_slot') {
                $blk['surat_dinas_id'] = $sdId;
                $blk['token'] = $qrToken;
            } elseif ($type === 'doc_foto_grid') {
                $hasFotoGrid = true;
                $blk['surat_dinas_id'] = $sdId;
                if ($baaFotos !== []) {
                    $blk['items'] = $baaFotos;
                }
                if ($perihal !== '' && empty($blk['subtitle'])) {
                    $blk['subtitle'] = mb_strtoupper($perihal, 'UTF-8');
                }
            } else {
                $blk = $walk($blk);
            }
            $out[] = $blk;
        }

        if (!$hasFotoGrid && $baaFotos !== []) {
            $out[] = ['id' => 'baa_pb_foto', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $out[] = [
                'id' => 'baa_foto_grid',
                'type' => 'doc_foto_grid',
                'title' => 'DOKUMENTASI',
                'subtitle' => mb_strtoupper($perihal, 'UTF-8'),
                'surat_dinas_id' => $sdId,
                'items' => $baaFotos,
            ];
        }

        return TemplateBlockNormalizer::sanitizeBlocks($out);
    }

    /**
     * Official Basarnas KPP Kendari pre-filled defaults per template profile.
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function profileDefaults(string $profile, array $settings = [], string $tahun = ''): array
    {
        $ta = $tahun !== '' ? $tahun : (string) date('Y');
        $kota = trim((string) ($settings['kota_instansi'] ?? 'Kendari')) ?: 'Kendari';
        $unit = 'Kantor Pencarian dan Pertolongan Kelas A Kendari';

        return match ($profile) {
            'sprin' => [
                'menimbang' => [
                    "bahwa dalam rangka {{perihal}} di lingkungan {$unit}, maka perlu menunjuk pegawai untuk melaksanakan kegiatan dimaksud;",
                    'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
                ],
                'dasar_hukum' => "Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;\nPeraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;",
                'untuk_list' => [
                    'Melaksanakan kegiatan {{perihal}} pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                    'Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;',
                    "Melaporkan hasil pelaksanaan kegiatan kepada Kepala {$unit};",
                    'Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.',
                ],
                'lokasi_kegiatan' => $unit,
            ],
            'sprin_lamp' => [
                'menimbang' => [
                    "bahwa dalam rangka {{perihal}} di lingkungan {$unit}, maka perlu menunjuk pegawai untuk melaksanakan kegiatan dimaksud;",
                    'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
                ],
                'dasar_hukum' => "Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;\nPeraturan Badan Nasional Pencarian dan Pertolongan Nomor 11 Tahun 2020 tentang Organisasi dan Tata Kerja Kantor Pencarian dan Pertolongan;",
                'untuk_list' => [
                    'Melaksanakan kegiatan {{perihal}} pada tanggal {{waktu_pelaksanaan}} bertempat di {{lokasi_kegiatan}};',
                    'Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;',
                    "Melaporkan hasil pelaksanaan kegiatan kepada Kepala {$unit};",
                    'Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.',
                ],
                'lampiran_title' => 'Daftar Nama Pegawai',
                'lokasi_kegiatan' => $unit,
            ],
            'spph' => [
                'plh_alasan' => 'Melaksanakan Cuti Tahunan',
                'plh_jabatan' => "Kepala {$unit}",
                'dasar_hukum' => "Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;\nSurat Izin Cuti / Perjalanan Dinas Kepala {$unit};",
                'untuk_list' => [
                    'Terhitung mulai tanggal {{waktu_pelaksanaan}} disamping jabatannya sebagai {{pegawai_jabatan}} juga melaksanakan tugas sebagai Pelaksana Harian {{plh_jabatan}};',
                    'Melaksanakan perintah ini dengan seksama dan penuh rasa tanggung jawab.',
                ],
            ],
            'sk' => [
                'sk_penetap' => 'KUASA PENGGUNA ANGGARAN',
                'menimbang' => [
                    "bahwa dalam rangka {{perihal}} pada satuan kerja {$unit} Tahun Anggaran {$ta}, perlu ditetapkan tim pelaksana kegiatan;",
                    'bahwa pegawai yang namanya tercantum dalam lampiran Keputusan ini dipandang cakap dan mampu untuk melaksanakan tugas dimaksud;',
                ],
                'mengingat' => [
                    'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                    'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                    'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
                ],
                'memperhatikan' => [
                    "Daftar Isian Pelaksanaan Anggaran (DIPA) {$unit} Tahun Anggaran {$ta}.",
                ],
                'diktum' => [
                    ['label' => 'Menetapkan', 'isi' => 'KEPUTUSAN {{sk_penetap_upper}} KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI TENTANG {{perihal_upper}}.'],
                    ['label' => 'KESATU', 'isi' => 'Menunjuk pegawai yang namanya tercantum dalam Lampiran I Keputusan ini untuk melaksanakan tugas sesuai jabatan/peran masing-masing.'],
                    ['label' => 'KEDUA', 'isi' => 'Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan apabila dikemudian hari terdapat kekeliruan akan diadakan pembetulan sebagaimana mestinya.'],
                ],
                'sk_col4_header' => 'HONORARIUM PER BULAN',
                'tembusan' => "Kepala Badan Nasional Pencarian dan Pertolongan\nYang bersangkutan.",
            ],
            'sd_tunggal' => [
                'lampiran' => '-',
                'alamat_tujuan' => 'Tempat',
                'dasar_hukum' => "Sehubungan dengan pelaksanaan kegiatan kedinasan di lingkungan {$unit}, bersama ini kami sampaikan hal-hal sebagai berikut:",
                'untuk_tugas' => 'Mengacu pada ketentuan yang berlaku, kami mengharapkan dukungan dan kerja sama Bapak/Ibu agar pelaksanaan kegiatan dimaksud dapat berjalan dengan tertib dan lancar.',
                'penutup' => 'Demikian disampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.',
            ],
            'sd_lamp' => [
                'lampiran' => '1 (satu) lembar',
                'alamat_tujuan' => 'Tempat',
                'dasar_hukum' => "Sehubungan dengan pelaksanaan kegiatan kedinasan di lingkungan {$unit}, bersama ini kami sampaikan daftar pegawai sebagaimana terlampir.",
                'untuk_tugas' => 'Mohon kiranya Bapak/Ibu berkenan menindaklanjuti usulan dimaksud sesuai ketentuan yang berlaku.',
                'lampiran_title' => 'Daftar Nama Pegawai',
                'sd_col5_header' => 'Jenjang / Ket.',
                'penutup' => 'Demikian disampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.',
            ],
            'nd' => [
                'kepada_yth' => "Kepala {$unit}",
                'nd_dari' => 'Kepala Subbagian Umum',
                'untuk_tugas' => "Dengan hormat, bersama ini kami sampaikan usulan/laporan pelaksanaan kegiatan di lingkungan {$unit} untuk mendapat arahan dan persetujuan lebih lanjut.",
                'penutup' => 'Demikian disampaikan, atas perhatian dan arahannya diucapkan terima kasih.',
            ],
            'nd_biaya' => [
                'kepada_yth' => "Kepala {$unit}",
                'nd_dari' => 'Kepala Subbagian Umum',
                'nd_pengaju_jabatan' => 'PIC Kegiatan',
                'biaya_items' => [
                    ['uraian' => 'Pengadaan Keperluan Operasional Kegiatan', 'qty' => 1, 'harga_satuan' => 0],
                ],
            ],
            'speng' => [
                'kepada_yth' => 'Sekretaris Utama Badan Nasional Pencarian dan Pertolongan',
                'alamat_tujuan' => 'Jakarta',
                'pengantar_items' => [
                    ['naskah' => 'Laporan Pelaksanaan Kegiatan Bulan Berjalan', 'banyaknya' => '1 (Satu) Berkas', 'keterangan' => 'Dikirim dengan hormat untuk dipergunakan sebagaimana mestinya.'],
                ],
            ],
            'peng' => [
                'peng_subtitle' => 'PELAKSANAAN KEGIATAN DINAS',
                'untuk_tugas' => "Diumumkan kepada seluruh pegawai di lingkungan {$unit} agar mengikuti kegiatan yang akan dilaksanakan pada:",
                'peng_waktu' => '09.00 WITA s.d. Selesai',
                'peng_pakaian' => 'PDH',
                'lokasi_kegiatan' => "Aula {$unit}",
                'penutup' => 'Demikian pengumuman ini disampaikan untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.',
            ],
            'pny' => [
                'untuk_tugas' => "Pegawai yang namanya tercantum di atas benar merupakan pegawai aktif pada {$unit} dan pernyataan ini dibuat dengan penuh tanggung jawab sesuai keadaan yang sebenarnya.",
                'penutup' => 'Demikian surat pernyataan ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.',
            ],
            'sket' => [
                'untuk_tugas' => "Pegawai yang namanya tercantum di atas benar tercatat sebagai pegawai aktif pada {$unit} dan melaksanakan tugas sesuai jabatan yang ditetapkan.",
                'penutup' => 'Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.',
            ],
            'baa' => [
                'lokasi_kegiatan' => $unit,
                'untuk_tugas' => "Telah melaksanakan kegiatan sesuai ketentuan yang berlaku di lingkungan {$unit} dengan tertib, lengkap, dan dapat dipertanggungjawabkan. Demikian Berita Acara ini dibuat dengan sesungguhnya untuk dipergunakan sebagaimana mestinya.",
            ],
            default => [
                'tempat_surat' => $kota,
                'penutup' => 'Demikian disampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.',
            ],
        };
    }

    /**
     * All 13 profile defaults keyed by profile slug for client-side form hydration.
     *
     * @param array<string, mixed> $settings
     * @return array<string, array<string, mixed>>
     */
    public static function allProfileDefaults(array $settings = [], string $tahun = ''): array
    {
        $out = [];
        foreach (self::PROFILE_META as $meta) {
            $slug = (string) $meta['profile'];
            $out[$slug] = self::profileDefaults($slug, $settings, $tahun);
        }
        $out['custom'] = self::profileDefaults('custom', $settings, $tahun);
        return $out;
    }

    /**
     * Compose independent editable blocks & page style for a Surat Dinas record.
     *
     * @param array<string, mixed> $template
     * @param array<string, mixed> $row
     * @param array<string, mixed> $settings
     * @param array<string, mixed>|null $pejabat
     * @param list<array<string, mixed>> $pegawaiRows
     * @return array{blocks: list<array<string, mixed>>, page_style: array<string, mixed>}
     */
    public static function compose(
        array $template,
        array $row,
        array $settings,
        ?array $pejabat,
        array $pegawaiRows
    ): array {
        $kode = strtoupper(trim((string) ($template['kode_dokumen'] ?? '')));
        $meta = self::profileForCode($kode);
        $profile = $meta['profile'];

        $pageStyle = TemplatePageStyle::fromJson(
            isset($template['page_style_json']) && is_string($template['page_style_json']) ? $template['page_style_json'] : null,
            ['orientation' => (string) ($template['orientation'] ?? 'portrait'), 'is_pengadaan' => false]
        );
        $pageStyle['has_explicit_style'] = true;
        $pageStyle['exact_spacing'] = true;

        $fp = is_array($row['form_payload'] ?? null) ? $row['form_payload'] : [];
        if ($fp === [] && !empty($row['form_payload_json']) && is_string($row['form_payload_json'])) {
            $dec = json_decode($row['form_payload_json'], true);
            if (is_array($dec)) {
                $fp = $dec;
            }
        }

        $sdId = (int) ($row['id_surat_dinas'] ?? 0);
        $nomor = trim((string) ($row['nomor_surat'] ?? ''));
        $nomorDisp = $nomor !== '' ? $nomor : 'DRAFT';
        $tglRaw = (string) ($row['tgl_surat'] ?? date('Y-m-d'));
        $tglIndo = DateHelper::formatIndo($tglRaw);
        $kalimatTgl = PengadaanCalculationService::kalimatTanggal($tglRaw);
        $tahun = substr($tglRaw, 0, 4) ?: date('Y');
        $tempat = trim((string) ($row['tempat_surat'] ?? ($settings['kota_instansi'] ?? 'Kendari'))) ?: 'Kendari';
        $perihal = trim((string) ($row['perihal'] ?? ''));
        $sifat = trim((string) ($row['sifat_surat'] ?? 'Biasa')) ?: 'Biasa';
        $lampiran = trim((string) ($row['lampiran'] ?? '-')) ?: '-';
        $kepada = trim((string) ($row['kepada_yth'] ?? ''));
        $alamatTujuan = trim((string) ($row['alamat_tujuan'] ?? 'Tempat')) ?: 'Tempat';
        $dasar = trim((string) ($row['dasar_hukum'] ?? ''));
        $untuk = trim((string) ($row['untuk_tugas'] ?? ''));
        $waktu = trim((string) ($row['waktu_pelaksanaan'] ?? ''));
        $lokasi = trim((string) ($row['lokasi_kegiatan'] ?? ''));
        $penutup = trim((string) ($row['penutup'] ?? ''));
        $tembusan = self::splitLines((string) ($row['tembusan'] ?? ''));
        $ttdAtasNama = trim((string) ($row['ttd_atas_nama'] ?? ''));

        $ttdMode = strtolower(trim((string) ($row['ttd_mode'] ?? 'basah')));
        if (!in_array($ttdMode, ['basah', 'srikandi', 'qr_esar'], true)) {
            $ttdMode = 'basah';
        }
        $bankMeta = self::templateMetaForCode($kode, (string) ($template['kategori'] ?? ''), $tahun);
        $defaultSubMode = (string) ($bankMeta['default_ttd_sub_mode'] ?? $meta['default_sub_mode']);
        $ttdSubMode = strtolower(trim((string) ($row['ttd_sub_mode'] ?? $defaultSubMode)));
        if (!in_array($ttdSubMode, ['pangkat', 'nip'], true)) {
            $ttdSubMode = $defaultSubMode;
        }
        $qrToken = strtolower(trim((string) ($row['qr_token'] ?? '')));

        $pjNama = is_array($pejabat) ? trim((string) ($pejabat['nama_lengkap'] ?? '')) : trim((string) ($settings['nama_pimpinan'] ?? ''));
        $pjNip = is_array($pejabat) ? trim((string) ($pejabat['nip'] ?? '')) : trim((string) ($settings['nip_pimpinan'] ?? ''));
        $pjPkt = is_array($pejabat) ? trim((string) ($pejabat['pangkat_golongan'] ?? '')) : '';
        $pjJab = is_array($pejabat) ? trim((string) ($pejabat['jabatan'] ?? '')) : trim((string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $pjSub = ($ttdSubMode === 'nip')
            ? ($pjNip !== '' ? 'NIP. ' . $pjNip : $pjPkt)
            : ($pjPkt !== '' ? $pjPkt : ($pjNip !== '' ? 'NIP. ' . $pjNip : ''));

        $ctx = [
            'sd_id' => $sdId,
            'nomor' => $nomorDisp,
            'tgl_raw' => $tglRaw,
            'tgl_indo' => $tglIndo,
            'kalimat_tgl' => $kalimatTgl,
            'tahun' => $tahun,
            'tempat' => $tempat,
            'perihal' => $perihal,
            'sifat' => $sifat,
            'lampiran' => $lampiran,
            'kepada' => $kepada,
            'alamat_tujuan' => $alamatTujuan,
            'dasar' => $dasar,
            'untuk' => $untuk,
            'waktu' => $waktu,
            'lokasi' => $lokasi,
            'penutup' => $penutup,
            'tembusan' => $tembusan,
            'ttd_atas_nama' => $ttdAtasNama,
            'ttd_mode' => $ttdMode,
            'ttd_sub_mode' => $ttdSubMode,
            'qr_token' => $qrToken,
            'pj_nama' => $pjNama,
            'pj_nip' => $pjNip,
            'pj_pkt' => $pjPkt,
            'pj_jab' => $pjJab,
            'pj_sub' => $pjSub,
            'line_height' => DocStyleHelper::sanitizeLineHeight((float) ($pageStyle['line_height'] ?? 1.5), 1.5),
            'fp' => $fp,
            'pegawai' => $pegawaiRows,
            'settings' => $settings,
        ];

        $blocks = match ($profile) {
            'sprin' => self::buildSprin($ctx, false),
            'sprin_lamp' => self::buildSprin($ctx, true),
            'spph' => self::buildSpph($ctx),
            'sk' => self::buildSk($ctx),
            'sd_tunggal' => self::buildSuratDinas($ctx, false),
            'sd_lamp' => self::buildSuratDinas($ctx, true),
            'nd' => self::buildNotaDinas($ctx),
            'nd_biaya' => self::buildNotaDinasBiaya($ctx),
            'speng' => self::buildSuratPengantar($ctx),
            'peng' => self::buildPengumuman($ctx),
            'pny' => self::buildPernyataanKeterangan($ctx, 'SURAT PERNYATAAN', 'Dengan ini menyatakan dengan sesungguhnya, bahwa :', 'Demikian surat pernyataan ini saya buat dengan sebagaimana mestinya.'),
            'sket' => self::buildPernyataanKeterangan($ctx, 'SURAT KETERANGAN', 'Dengan ini menerangkan bahwa :', 'Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.'),
            'baa' => self::buildBeritaAcara($ctx),
            default => self::buildCustomFallback($template, $row, $settings, $pejabat, $pegawaiRows),
        };

        return [
            'blocks' => TemplateBlockNormalizer::sanitizeBlocks($blocks),
            'page_style' => $pageStyle,
        ];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildSprin(array $ctx, bool $withLampiran): array
    {
        $fp = $ctx['fp'];
        $lh = (float) ($ctx['line_height'] ?? 1.5);
        $defaults = self::profileDefaults($withLampiran ? 'sprin_lamp' : 'sprin', is_array($ctx['settings'] ?? null) ? $ctx['settings'] : [], (string) ($ctx['tahun'] ?? ''));

        $menimbang = self::cleanList($fp['menimbang'] ?? []);
        if ($menimbang === []) {
            $menimbang = [
                'bahwa dalam rangka ' . ($ctx['perihal'] !== '' ? $ctx['perihal'] : 'pelaksanaan tugas kedinasan') . ', maka perlu menunjuk pegawai untuk mengikuti kegiatan tersebut;',
                'bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah;',
            ];
        }
        $dasarLines = self::cleanList($fp['dasar_list'] ?? []);
        if ($dasarLines === []) {
            $dasarLines = self::splitLines($ctx['dasar']);
        }
        if ($dasarLines === []) {
            $dasarLines = self::splitLines((string) ($defaults['dasar_hukum'] ?? 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;'));
        }
        $untukLines = self::cleanList($fp['untuk_list'] ?? []);
        if ($untukLines === []) {
            $untukLines = self::splitLines($ctx['untuk']);
        }
        if ($untukLines === []) {
            $firstTugas = 'Melaksanakan tugas sesuai ketentuan yang berlaku';
            if ($ctx['waktu'] !== '') {
                $firstTugas .= ' pada tanggal ' . $ctx['waktu'];
            }
            if ($ctx['lokasi'] !== '') {
                $firstTugas .= ' bertempat di ' . $ctx['lokasi'];
            }
            $untukLines = [
                $firstTugas . ';',
                'Melaksanakan perintah ini dengan seksama dan penuh tanggung jawab;',
                'Melaporkan hasil pelaksanaan kegiatan kepada Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari;',
                'Surat perintah ini berlaku sejak tanggal pelaksanaan kegiatan.',
            ];
        }

        $menParas = [];
        foreach ($menimbang as $i => $txt) {
            $resolved = self::resolveInlineTokens($txt, $ctx);
            $menParas[] = self::cp($resolved, 'justify', false, $lh, 2.0, 0.75, 0.0, 0.75, chr(97 + ($i % 26)) . '.');
        }
        $dasParas = [];
        foreach ($dasarLines as $i => $txt) {
            $resolved = self::resolveInlineTokens($txt, $ctx);
            $marker = count($dasarLines) > 1 ? (($i + 1) . '.') : '';
            $dasParas[] = self::cp($resolved, 'justify', false, $lh, 2.0, $marker !== '' ? 0.75 : 0.0, 0.0, $marker !== '' ? 0.75 : 0.0, $marker);
        }
        $untParas = [];
        foreach ($untukLines as $i => $txt) {
            $resolved = self::resolveInlineTokens($txt, $ctx);
            $untParas[] = self::cp($resolved, 'justify', false, $lh, 2.0, 0.75, 0.0, 0.75, ($i + 1) . '.');
        }

        $peg = $ctx['pegawai'];
        if ($withLampiran || $peg === []) {
            $kepTxt = $withLampiran ? 'Daftar nama pegawai terlampir;' : 'Pegawai yang namanya ditunjuk;';
            $bodyTable = self::tbl('sp_body', [21.0, 3.0, 76.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Menimbang', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($menParas)]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dasar', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($dasParas)]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Memberi Perintah', 'center', false, $lh, 4.0)], 3, 1), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Kepada', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp($kepTxt, 'justify', false, $lh, 4.0)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Untuk', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($untParas)]],
            ], 'none', 4.0, 6.0);
        } elseif (count($peg) === 1) {
            $pg = $peg[0];
            $rows = [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Menimbang', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($menParas, 3, 1), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dasar', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($dasParas, 3, 1), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Memberi Perintah', 'center', false, $lh, 4.0)], 5, 1), self::skipH(), self::skipH(), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Kepada', 'left', false, $lh)], 1, 4), self::cell([self::cp(':', 'center', false, $lh)], 1, 4), self::cell([self::cp('Nama', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, $lh)])]],
                ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('Pangkat/ Gol.', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, $lh)])]],
                ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('Jabatan', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, $lh)])]],
                ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('NIP.', 'left', false, $lh, 4.0)]), self::cell([self::cp(':', 'center', false, $lh, 4.0)]), self::cell([self::cp((string) ($pg['nip'] ?? '-') . ';', 'left', false, $lh, 4.0)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Untuk', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($untParas, 3, 1), self::skipH(), self::skipH()]],
            ];
            $bodyTable = self::tbl('sp_body', [21.0, 3.0, 20.0, 3.0, 53.0], $rows, 'none', 4.0, 6.0);
        } else {
            $totalSpan = 4 * count($peg);
            $rows = [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Menimbang', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($menParas, 4, 1), self::skipH(), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dasar', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($dasParas, 4, 1), self::skipH(), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Memberi Perintah', 'center', false, $lh, 4.0)], 6, 1), self::skipH(), self::skipH(), self::skipH(), self::skipH(), self::skipH()]],
            ];
            foreach ($peg as $idx => $pg) {
                $c0 = $idx === 0 ? self::cell([self::cp('Kepada', 'left', false, $lh)], 1, $totalSpan) : self::skipV();
                $c1 = $idx === 0 ? self::cell([self::cp(':', 'center', false, $lh)], 1, $totalSpan) : self::skipV();
                $rows[] = ['is_header' => false, 'cells' => [$c0, $c1, self::cell([self::cp(($idx + 1) . '.', 'left', false, $lh)]), self::cell([self::cp('Nama', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, $lh)])]];
                $rows[] = ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('', 'left', false, $lh)]), self::cell([self::cp('Pangkat/ Gol.', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, $lh)])]];
                $rows[] = ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('', 'left', false, $lh)]), self::cell([self::cp('Jabatan', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, $lh)])]];
                $rows[] = ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('', 'left', false, $lh, 4.0)]), self::cell([self::cp('NIP.', 'left', false, $lh, 4.0)]), self::cell([self::cp(':', 'center', false, $lh, 4.0)]), self::cell([self::cp((string) ($pg['nip'] ?? '-') . ';', 'left', false, $lh, 4.0)])]];
            }
            $rows[] = ['is_header' => false, 'cells' => [self::cell([self::cp('Untuk', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($untParas, 4, 1), self::skipH(), self::skipH(), self::skipH()]];
            $bodyTable = self::tbl('sp_body', [21.0, 3.0, 5.0, 20.0, 3.0, 48.0], $rows, 'none', 4.0, 6.0);
        }

        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('sp_j1', 'SURAT PERINTAH KEPALA KANTOR PENCARIAN DAN PERTOLONGAN', 'center', false, $lh, 6.0, 0.0),
            self::p('sp_j2', 'KELAS A KENDARI', 'center', false, $lh, 0.0, 6.0),
            self::p('sp_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, $lh, 0.0, 10.0),
            $bodyTable,
        ];

        $jabLines = self::defaultKepalaJabatanLines($ctx['pj_jab'], $ctx['ttd_atas_nama']);
        $blocks = array_merge($blocks, self::buildTtdBlocks('sp_ttd1', 7.25, $lh, $ctx, true, $jabLines));

        if ($ctx['tembusan'] !== []) {
            $blocks[] = ['id' => 'sp_tmb', 'type' => 'tembusan', 'items' => $ctx['tembusan']];
        }

        if ($withLampiran) {
            $lampTitle = trim((string) ($fp['lampiran_title'] ?? '')) ?: 'Daftar Nama Pegawai';
            $lampSub = trim((string) ($fp['lampiran_subtitle'] ?? '')) ?: $ctx['perihal'];
            $blocks[] = ['id' => 'sp_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $blocks[] = self::buildLampiranHeaderTable('sp_lh', ['Lampiran Surat Perintah'], $ctx['nomor'], $ctx['tgl_indo'], $lh, 44.0);
            $blocks[] = self::p('sp_lt1', $lampTitle, 'center', false, $lh, 0.0, 0.0);
            if ($lampSub !== '') {
                $blocks[] = self::p('sp_lt2', $lampSub, 'center', false, $lh, 0.0, 8.0);
            }

            $rows = [[
                'is_header' => true,
                'cells' => [
                    self::cell([self::cp('No.', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Nama', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Pangkat/ Gol.', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Jabatan', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Ket.', 'center', true, 1.15)], 1, 1, 'center'),
                ],
            ]];

            $lastGrup = null;
            $no = 1;
            foreach ($ctx['pegawai'] as $pg) {
                $grup = trim((string) ($pg['grup'] ?? ''));
                if ($grup !== '' && $grup !== $lastGrup) {
                    $rows[] = [
                        'is_header' => false,
                        'cells' => [
                            self::cell([self::cp($grup, 'left', true, 1.15)], 5, 1),
                            self::skipH(), self::skipH(), self::skipH(), self::skipH(),
                        ],
                    ];
                    $lastGrup = $grup;
                }
                $rows[] = [
                    'is_header' => false,
                    'cells' => [
                        self::cell([self::cp($no . '.', 'center', false, 1.15)]),
                        self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, 1.15)]),
                        self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, 1.15)]),
                        self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, 1.15)]),
                        self::cell([self::cp((string) ($pg['keterangan'] ?? ''), 'center', false, 1.15)]),
                    ],
                ];
                $no++;
            }
            if ($no === 1) {
                $rows[] = [
                    'is_header' => false,
                    'cells' => [
                        self::cell([self::cp('1.', 'center', false, 1.15)]),
                        self::cell([self::cp('-', 'left', false, 1.15)]),
                        self::cell([self::cp('-', 'left', false, 1.15)]),
                        self::cell([self::cp('-', 'left', false, 1.15)]),
                        self::cell([self::cp('', 'center', false, 1.15)]),
                    ],
                ];
            }
            $blocks[] = self::tbl('sp_lamp_tbl', [7.0, 27.0, 24.0, 27.0, 15.0], $rows, 'all', 4.0, 10.0);
            $blocks = array_merge($blocks, self::buildTtdBlocks('sp_ttd2', 7.25, $lh, $ctx, false, $jabLines));
        }

        return $blocks;
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildSpph(array $ctx): array
    {
        $fp = $ctx['fp'];
        $lh = (float) ($ctx['line_height'] ?? 1.5);
        $defaults = self::profileDefaults('spph', is_array($ctx['settings'] ?? null) ? $ctx['settings'] : [], (string) ($ctx['tahun'] ?? ''));
        $alasan = trim((string) ($fp['plh_alasan'] ?? 'Melaksanakan Cuti Tahunan'));
        $jabPlh = trim((string) ($fp['plh_jabatan'] ?? 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $dasarLines = self::splitLines($ctx['dasar']);
        if ($dasarLines === []) {
            $dasarLines = self::splitLines((string) ($defaults['dasar_hukum'] ?? 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;'));
        }
        $dasParas = [];
        foreach ($dasarLines as $i => $dln) {
            $resolved = self::resolveInlineTokens($dln, $ctx, ['plh_jabatan' => $jabPlh]);
            $marker = count($dasarLines) > 1 ? (($i + 1) . '.') : '';
            $dasParas[] = self::cp($resolved, 'justify', false, $lh, 2.0, $marker !== '' ? 0.75 : 0.0, 0.0, $marker !== '' ? 0.75 : 0.0, $marker);
        }
        $pg = $ctx['pegawai'][0] ?? null;

        $untukLines = self::cleanList($fp['untuk_list'] ?? []);
        if ($untukLines === []) {
            $pegJab = is_array($pg) ? (string) ($pg['jabatan'] ?? '-') : '-';
            $rentang = $ctx['waktu'] !== '' ? $ctx['waktu'] : '-';
            $untukLines = [
                "Terhitung mulai tanggal {$rentang} disamping jabatannya sebagai {$pegJab} juga melaksanakan tugas sebagai Pelaksana Harian {$jabPlh};",
                'Melaksanakan perintah ini dengan seksama dan penuh rasa tanggung jawab.',
            ];
        }
        $untParas = [];
        foreach ($untukLines as $i => $ln) {
            $resolved = self::resolveInlineTokens($ln, $ctx, ['plh_jabatan' => $jabPlh]);
            $untParas[] = self::cp($resolved, 'justify', false, $lh, 2.0, 0.75, 0.0, 0.75, ($i + 1) . '.');
        }

        $menParas = [
            self::cp("bahwa untuk menunjang kelancaran pelaksanaan tugas-tugas harian {$jabPlh} selama {$alasan}, perlu menunjuk pegawai sebagai Pelaksana Harian;", 'justify', false, $lh, 2.0, 0.75, 0.0, 0.75, 'a.'),
            self::cp('bahwa sehubungan dengan butir a tersebut di atas, perlu dikeluarkan Surat Perintah Tugas;', 'justify', false, $lh, 4.0, 0.75, 0.0, 0.75, 'b.'),
        ];

        if (is_array($pg)) {
            $bodyTable = self::tbl('plh_body', [21.0, 3.0, 20.0, 3.0, 53.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Menimbang', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($menParas, 3, 1), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dasar', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($dasParas, 3, 1), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Memberi Perintah', 'center', false, $lh, 4.0)], 5, 1), self::skipH(), self::skipH(), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Kepada', 'left', false, $lh)], 1, 4), self::cell([self::cp(':', 'center', false, $lh)], 1, 4), self::cell([self::cp('Nama', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, $lh)])]],
                ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('Pangkat/ Gol.', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, $lh)])]],
                ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('Jabatan', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, $lh)])]],
                ['is_header' => false, 'cells' => [self::skipV(), self::skipV(), self::cell([self::cp('NIP.', 'left', false, $lh, 4.0)]), self::cell([self::cp(':', 'center', false, $lh, 4.0)]), self::cell([self::cp((string) ($pg['nip'] ?? '-') . ';', 'left', false, $lh, 4.0)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Untuk', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($untParas, 3, 1), self::skipH(), self::skipH()]],
            ], 'none', 4.0, 6.0);
        } else {
            $bodyTable = self::tbl('plh_body', [21.0, 3.0, 76.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Menimbang', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($menParas)]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dasar', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($dasParas)]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Memberi Perintah', 'center', false, $lh, 4.0)], 3, 1), self::skipH(), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Kepada', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell([self::cp('Pegawai yang ditunjuk sebagai Pelaksana Harian;', 'left', false, $lh, 4.0)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Untuk', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($untParas)]],
            ], 'none', 4.0, 6.0);
        }

        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('plh_j1', 'SURAT PERINTAH PELAKSANA HARIAN', 'center', false, $lh, 6.0, 0.0),
            self::p('plh_j2', mb_strtoupper($jabPlh, 'UTF-8'), 'center', false, $lh, 0.0, 6.0),
            self::p('plh_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, $lh, 0.0, 10.0),
            $bodyTable,
        ];

        return array_merge($blocks, self::buildTtdBlocks('plh_ttd', 7.25, $lh, $ctx, true, self::defaultKepalaJabatanLines($ctx['pj_jab'], $ctx['ttd_atas_nama'])));
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildSk(array $ctx): array
    {
        $fp = $ctx['fp'];
        $lh = (float) ($ctx['line_height'] ?? 1.5);
        $penetap = trim((string) ($fp['sk_penetap'] ?? '')) ?: 'KUASA PENGGUNA ANGGARAN';
        $penetapUpper = mb_strtoupper($penetap, 'UTF-8');
        $unitUpper = 'KANTOR PENCARIAN DAN PERTOLONGAN KELAS A KENDARI';

        $menimbang = self::cleanList($fp['menimbang'] ?? []);
        if ($menimbang === []) {
            $menimbang = [
                'bahwa dalam rangka ' . ($ctx['perihal'] !== '' ? $ctx['perihal'] : 'pelaksanaan kegiatan') . ', perlu ditetapkan dengan Surat Keputusan;',
                'bahwa sehubungan dengan hal tersebut di atas, perlu diterbitkan Keputusan ' . $penetap . '.',
            ];
        }
        $mengingat = self::cleanList($fp['mengingat'] ?? []);
        if ($mengingat === []) {
            $mengingat = self::splitLines($ctx['dasar']);
        }
        if ($mengingat === []) {
            $mengingat = [
                'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara;',
                'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara;',
                'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan;',
            ];
        }
        $memperhatikan = self::cleanList($fp['memperhatikan'] ?? []);
        if ($memperhatikan === []) {
            $memperhatikan = ['Daftar Isian Pelaksanaan Anggaran (DIPA) Kantor Pencarian dan Pertolongan Kelas A Kendari Tahun Anggaran ' . $ctx['tahun'] . '.'];
        }

        $diktumRaw = is_array($fp['diktum'] ?? null) ? $fp['diktum'] : [];
        $diktumRows = [];
        foreach ($diktumRaw as $dr) {
            if (!is_array($dr)) {
                continue;
            }
            $lbl = trim((string) ($dr['label'] ?? ''));
            $val = trim((string) ($dr['isi'] ?? ''));
            if ($lbl !== '' || $val !== '') {
                $diktumRows[] = ['label' => $lbl !== '' ? $lbl : 'KESATU', 'isi' => $val];
            }
        }
        if ($diktumRows === []) {
            $diktumRows = [
                ['label' => 'Menetapkan', 'isi' => "KEPUTUSAN {$penetapUpper} TENTANG " . mb_strtoupper($ctx['perihal'], 'UTF-8') . '.'],
                ['label' => 'KESATU', 'isi' => $ctx['untuk'] !== '' ? $ctx['untuk'] : 'Menunjuk pegawai sebagaimana tercantum dalam Lampiran I Keputusan ini.'],
                ['label' => 'KEDUA', 'isi' => 'Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan apabila dikemudian hari terdapat kekeliruan akan diadakan pembetulan sebagaimana mestinya.'],
            ];
        }

        $skExtra = ['sk_penetap_upper' => $penetapUpper];
        $menP = [];
        foreach ($menimbang as $i => $t) {
            $menP[] = self::cp(self::resolveInlineTokens($t, $ctx, $skExtra), 'justify', false, $lh, 2.0, 0.75, 0.0, 0.75, chr(97 + ($i % 26)) . '.');
        }
        $mengP = [];
        foreach ($mengingat as $i => $t) {
            $mengP[] = self::cp(self::resolveInlineTokens($t, $ctx, $skExtra), 'justify', false, $lh, 2.0, 0.75, 0.0, 0.75, ($i + 1) . '.');
        }
        $memP = [];
        foreach ($memperhatikan as $i => $t) {
            $m = count($memperhatikan) > 1 ? (($i + 1) . '.') : '';
            $memP[] = self::cp(self::resolveInlineTokens($t, $ctx, $skExtra), 'justify', false, $lh, 2.0, $m !== '' ? 0.75 : 0.0, 0.0, $m !== '' ? 0.75 : 0.0, $m);
        }

        $diktumTblRows = [];
        foreach ($diktumRows as $dr) {
            $diktumTblRows[] = [
                'is_header' => false,
                'cells' => [
                    self::cell([self::cp($dr['label'], 'left', false, $lh)]),
                    self::cell([self::cp(':', 'center', false, $lh)]),
                    self::cell([self::cp(self::resolveInlineTokens($dr['isi'], $ctx, $skExtra), 'justify', false, $lh, 3.0)]),
                ],
            ];
        }

        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('sk_j1', 'SURAT KEPUTUSAN ' . $penetapUpper, 'center', false, $lh, 6.0, 0.0),
            self::p('sk_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, $lh, 0.0, 6.0),
            self::p('sk_t1', 'TENTANG', 'center', false, $lh, 0.0, 6.0),
            self::p('sk_t2', mb_strtoupper($ctx['perihal'], 'UTF-8'), 'center', false, $lh, 0.0, 6.0),
            self::p('sk_t3', 'DENGAN RAHMAT TUHAN YANG MAHA ESA', 'center', false, $lh, 0.0, 6.0),
            self::p('sk_t4', $penetapUpper, 'center', false, $lh, 0.0, 0.0),
            self::p('sk_t5', $unitUpper, 'center', false, $lh, 0.0, 8.0),
            self::tbl('sk_kons', [22.0, 3.0, 75.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Menimbang', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($menP)]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Mengingat', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($mengP)]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Memperhatikan', 'left', false, $lh)]), self::cell([self::cp(':', 'center', false, $lh)]), self::cell($memP)]],
            ], 'none', 2.0, 4.0),
            self::p('sk_mem', 'MEMUTUSKAN:', 'center', false, $lh, 6.0, 6.0),
            self::tbl('sk_diktum', [22.0, 3.0, 75.0], $diktumTblRows, 'none', 2.0, 6.0),
            self::p('sk_dt1', 'Ditetapkan di ' . $ctx['tempat'], 'left', false, $lh, 6.0, 0.0, 7.5),
            self::p('sk_dt2', 'Pada tanggal ' . $ctx['tgl_indo'], 'left', false, $lh, 0.0, 0.0, 7.5),
        ];

        $skJabLines = [$penetapUpper, $unitUpper . ','];
        $blocks = array_merge($blocks, self::buildTtdBlocks('sk_ttd1', 7.5, $lh, $ctx, false, $skJabLines));

        $tmb = $ctx['tembusan'] !== [] ? $ctx['tembusan'] : ['Kepala Badan Nasional Pencarian dan Pertolongan', 'Yang bersangkutan.'];
        $blocks[] = ['id' => 'sk_tmb', 'type' => 'tembusan', 'items' => $tmb];

        $showLamp1 = array_key_exists('sk_enable_lamp1', $fp) ? !empty($fp['sk_enable_lamp1']) : true;
        if ($showLamp1) {
            $honorColHdr = trim((string) ($fp['sk_col4_header'] ?? '')) ?: "HONORARIUM\nPER BULAN";
            $blocks[] = ['id' => 'sk_pb1', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $blocks[] = self::buildLampiranHeaderTable('sk_lh', ['Lampiran I Surat Keputusan ' . $penetap, 'Kantor Pencarian dan Pertolongan Kelas A Kendari'], $ctx['nomor'], $ctx['tgl_indo'], $lh, 36.0);
            $blocks[] = self::p('sk_lt1', $ctx['perihal'], 'center', false, $lh, 0.0, 0.0);
            $blocks[] = self::p('sk_lt2', 'Kantor Pencarian dan Pertolongan Kelas A Kendari', 'center', false, $lh, 0.0, 8.0);

            $rows = [
                ['is_header' => true, 'cells' => [
                    self::cell([self::cp('NO.', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('NAMA/NIP.', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('JABATAN', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp($honorColHdr, 'center', true, 1.15)], 1, 1, 'center'),
                ]],
                ['is_header' => true, 'cells' => [
                    self::cell([self::cp('1', 'center', false, 1.15)]),
                    self::cell([self::cp('2', 'center', false, 1.15)]),
                    self::cell([self::cp('3', 'center', false, 1.15)]),
                    self::cell([self::cp('4', 'center', false, 1.15)]),
                ]],
                ['is_header' => false, 'cells' => [
                    self::cell([self::cp('KANTOR PENCARIAN DAN PERTOLONGAN KENDARI', 'center', true, 1.15)], 4, 1),
                    self::skipH(), self::skipH(), self::skipH(),
                ]],
            ];
            $no = 1;
            foreach ($ctx['pegawai'] as $pg) {
                $honorRaw = trim((string) ($pg['honorarium'] ?? ''));
                $honorFmt = $honorRaw !== ''
                    ? (is_numeric(preg_replace('/[^\d]/', '', $honorRaw)) && !str_starts_with(strtolower($honorRaw), 'rp')
                        ? 'Rp. ' . number_format((int) preg_replace('/[^\d]/', '', $honorRaw), 0, ',', '.') . ',-'
                        : $honorRaw)
                    : '-';
                $rows[] = ['is_header' => false, 'cells' => [
                    self::cell([self::cp((string) $no, 'center', false, 1.15)]),
                    self::cell([self::cp(($pg['nama_lengkap'] ?? '-') . "\nNIP. " . ($pg['nip'] ?? '-'), 'left', false, 1.15)]),
                    self::cell([self::cp((string) ($pg['keterangan'] !== '' ? $pg['keterangan'] : ($pg['jabatan'] ?? '-')), 'left', false, 1.15)]),
                    self::cell([self::cp($honorFmt, 'right', false, 1.15)]),
                ]];
                $no++;
            }
            $blocks[] = self::tbl('sk_lamp1_tbl', [8.0, 42.0, 28.0, 22.0], $rows, 'all', 4.0, 10.0);
            $blocks = array_merge($blocks, self::buildTtdBlocks('sk_ttd2', 7.5, $lh, $ctx, false, $skJabLines));
        }

        $lamp2Groups = is_array($fp['sk_lamp2_groups'] ?? null) ? $fp['sk_lamp2_groups'] : [];
        if (!empty($fp['sk_enable_lamp2']) && $lamp2Groups !== []) {
            $blocks[] = ['id' => 'sk_pb2', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $blocks[] = self::buildLampiranHeaderTable('sk_l2h', ['Lampiran II Surat Keputusan ' . $penetap, 'Kantor Pencarian dan Pertolongan Kelas A Kendari'], $ctx['nomor'], $ctx['tgl_indo'], $lh, 36.0);
            foreach ($lamp2Groups as $gi => $grp) {
                if (!is_array($grp)) {
                    continue;
                }
                $role = trim((string) ($grp['role'] ?? ''));
                $tasks = self::cleanList($grp['tasks'] ?? []);
                if ($role !== '') {
                    $blocks[] = self::p('sk_l2r_' . $gi, ($gi + 1) . '. ' . $role, 'left', true, $lh, 6.0, 2.0);
                }
                foreach ($tasks as $ti => $tk) {
                    $blocks[] = self::p('sk_l2t_' . $gi . '_' . $ti, $tk, 'justify', false, $lh, 0.0, 1.0, 2.0, 0.0, 0.75, chr(97 + ($ti % 26)) . '.');
                }
            }
            $blocks = array_merge($blocks, self::buildTtdBlocks('sk_ttd3', 7.5, $lh, $ctx, false, $skJabLines));
        }

        return $blocks;
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildSuratDinas(array $ctx, bool $withLampiran): array
    {
        $fp = $ctx['fp'];
        $lampTxt = $withLampiran && ($ctx['lampiran'] === '-' || $ctx['lampiran'] === '') ? '1 (satu) lembar' : $ctx['lampiran'];
        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::tbl('sd_meta', [16.0, 3.0, 45.0, 36.0], [
                ['is_header' => false, 'cells' => [
                    self::cell([self::cp('Nomor', 'left', false, 1.5)]),
                    self::cell([self::cp(':', 'center', false, 1.5)]),
                    self::cell([self::cp($ctx['nomor'], 'left', false, 1.5)]),
                    self::cell([self::cp($ctx['tempat'] . ', ' . $ctx['tgl_indo'], 'right', false, 1.5)]),
                ]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Sifat', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['sifat'], 'left', false, 1.5)], 2, 1), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Lampiran', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($lampTxt, 'left', false, 1.5)], 2, 1), self::skipH()]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Hal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['perihal'], 'left', false, 1.5)], 2, 1), self::skipH()]],
            ], 'none', 2.0, 8.0),
        ];

        $ythLines = self::splitLines($ctx['kepada']);
        foreach ($ythLines as $yi => $yl) {
            $blocks[] = self::p('sd_yth_' . $yi, ($yi === 0 ? 'Yth. ' : '') . $yl, 'left', false, 1.5, $yi === 0 ? 4.0 : 0.0, 0.0, $yi === 0 ? 0.0 : 1.0);
        }
        $blocks[] = self::p('sd_di', 'di', 'left', false, 1.5, 0.0, 0.0);
        $blocks[] = self::p('sd_tmpt', $ctx['alamat_tujuan'], 'left', false, 1.5, 0.0, 10.0);

        if ($ctx['dasar'] !== '') {
            $blocks[] = self::p('sd_p1', $ctx['dasar'], 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.0);
        }
        if ($ctx['untuk'] !== '') {
            foreach (self::splitLines($ctx['untuk']) as $ui => $ul) {
                $blocks[] = self::p('sd_p2_' . $ui, $ul, 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.0);
            }
        }

        if (!$withLampiran && !empty($fp['include_pegawai_inline']) && !empty($ctx['pegawai'][0])) {
            $pg = $ctx['pegawai'][0];
            $blocks[] = self::tbl('sd_pg_inline', [24.0, 3.0, 73.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Nama', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('NIP', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['nip'] ?? '-'), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Pangkat/ Gol.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Jabatan', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, 1.5)])]],
            ], 'none', 2.0, 6.0);
        }

        $penutup = $ctx['penutup'] !== '' ? $ctx['penutup'] : 'Demikian disampaikan, atas perhatiannya diucapkan terima kasih.';
        $blocks[] = self::p('sd_pen', $penutup, 'justify', false, 1.5, 2.0, 12.0, 0.0, 1.0);

        $jabLines = self::defaultKepalaJabatanLines($ctx['pj_jab'], $ctx['ttd_atas_nama']);
        $blocks = array_merge($blocks, self::buildTtdBlocks('sd_ttd1', 8.0, 1.5, $ctx, false, $jabLines));

        if ($ctx['tembusan'] !== []) {
            $blocks[] = ['id' => 'sd_tmb', 'type' => 'tembusan', 'items' => $ctx['tembusan']];
        }

        if ($withLampiran) {
            $lh = (float) ($ctx['line_height'] ?? 1.5);
            $col5Hdr = trim((string) ($fp['sd_col5_header'] ?? '')) ?: 'Jenjang / Ket.';
            $lampTitle = trim((string) ($fp['lampiran_title'] ?? '')) ?: $ctx['perihal'];
            $blocks[] = ['id' => 'sd_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $blocks[] = self::buildLampiranHeaderTable('sd_lh', ['Lampiran Surat Kepala Kantor Pencarian dan Pertolongan', 'Kelas A Kendari'], $ctx['nomor'], $ctx['tgl_indo'], $lh, 44.0);
            $blocks[] = self::p('sd_lt1', $lampTitle, 'center', false, $lh, 0.0, 8.0);

            $rows = [[
                'is_header' => true,
                'cells' => [
                    self::cell([self::cp('No.', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Nama', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Pangkat/ Gol.', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp('Jabatan', 'center', true, 1.15)], 1, 1, 'center'),
                    self::cell([self::cp($col5Hdr, 'center', true, 1.15)], 1, 1, 'center'),
                ],
            ]];
            foreach ($ctx['pegawai'] as $i => $pg) {
                $rows[] = ['is_header' => false, 'cells' => [
                    self::cell([self::cp((string) ($i + 1), 'center', false, 1.15)]),
                    self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, 1.15)]),
                    self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, 1.15)]),
                    self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, 1.15)]),
                    self::cell([self::cp((string) ($pg['keterangan'] ?? ''), 'center', false, 1.15)]),
                ]];
            }
            $blocks[] = self::tbl('sd_lamp_tbl', [7.0, 27.0, 24.0, 26.0, 16.0], $rows, 'all', 4.0, 10.0);
            $blocks = array_merge($blocks, self::buildTtdBlocks('sd_ttd2', 8.0, 1.5, $ctx, false, $jabLines));
        }

        return $blocks;
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildNotaDinas(array $ctx): array
    {
        $fp = $ctx['fp'];
        $dari = trim((string) ($fp['nd_dari'] ?? '')) ?: $ctx['pj_jab'];
        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('nd_j1', 'NOTA DINAS', 'center', false, 1.5, 4.0, 0.0),
            self::p('nd_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, 1.5, 0.0, 10.0),
            self::tbl('nd_meta', [18.0, 3.0, 79.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Yth.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['kepada'], 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dari', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($dari, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Hal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['perihal'], 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Tanggal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['tgl_indo'], 'left', false, 1.5)])]],
            ], 'none', 2.0, 8.0),
        ];
        foreach (self::splitLines($ctx['untuk']) as $ui => $ul) {
            $blocks[] = self::p('nd_p_' . $ui, $ul, 'justify', false, 1.5, 0.0, 4.0, 0.0, 1.27);
        }
        if (!empty($fp['include_pegawai_inline']) && !empty($ctx['pegawai'][0])) {
            $pg = $ctx['pegawai'][0];
            $blocks[] = self::tbl('nd_pg', [24.0, 3.0, 73.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Nama', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['nama_lengkap'] ?? '-'), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('NIP', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['nip'] ?? '-'), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Pangkat/ Gol.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['pangkat_golongan'] ?? '-'), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Jabatan', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp((string) ($pg['jabatan'] ?? '-'), 'left', false, 1.5)])]],
            ], 'none', 2.0, 6.0);
        }
        $penutup = $ctx['penutup'] !== '' ? $ctx['penutup'] : 'Demikian disampaikan, atas perhatiannya dan kerjasamanya diucapkan terima kasih.';
        $blocks[] = self::p('nd_pen', $penutup, 'justify', false, 1.5, 2.0, 12.0, 0.0, 1.27);
        return array_merge($blocks, self::buildTtdBlocks('nd_ttd', 9.5, 1.5, $ctx, false, [$dari . ',']));
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildNotaDinasBiaya(array $ctx): array
    {
        $fp = $ctx['fp'];
        $yth1 = $ctx['kepada'] !== '' ? $ctx['kepada'] : 'Kepala Kantor Pencarian dan Pertolongan Kendari';
        $dari1 = trim((string) ($fp['nd_dari'] ?? '')) ?: $ctx['pj_jab'];
        $pengaju = $ctx['pegawai'][0] ?? null;
        $pengajuJab = trim((string) ($fp['nd_pengaju_jabatan'] ?? '')) ?: (is_array($pengaju) ? (string) ($pengaju['jabatan'] ?? 'Pengaju') : 'Pengaju');
        $pengajuNama = is_array($pengaju) ? (string) ($pengaju['nama_lengkap'] ?? '-') : '-';
        $pengajuSub = ($ctx['ttd_sub_mode'] === 'nip')
            ? (is_array($pengaju) && !empty($pengaju['nip']) ? 'NIP. ' . $pengaju['nip'] : '-')
            : (is_array($pengaju) && !empty($pengaju['pangkat_golongan']) ? (string) $pengaju['pangkat_golongan'] : '-');

        $costRows = [[
            'is_header' => true,
            'cells' => [
                self::cell([self::cp('NO', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('URAIAN', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('JUMLAH', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('HARGA SATUAN', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('TOTAL HARGA', 'center', true, 1.15)], 1, 1, 'center'),
            ],
        ]];
        $items = is_array($fp['biaya_items'] ?? null) ? $fp['biaya_items'] : [];
        $grand = 0;
        $idx = 1;
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $uraian = trim((string) ($it['uraian'] ?? ''));
            $qty = max(1, (int) ($it['qty'] ?? 1));
            $harga = max(0, (int) preg_replace('/[^\d]/', '', (string) ($it['harga_satuan'] ?? 0)));
            if ($uraian === '' && $harga === 0) {
                continue;
            }
            $sub = $qty * $harga;
            $grand += $sub;
            $costRows[] = ['is_header' => false, 'cells' => [
                self::cell([self::cp((string) $idx, 'center', false, 1.15)]),
                self::cell([self::cp($uraian, 'left', false, 1.15)]),
                self::cell([self::cp((string) $qty, 'center', false, 1.15)]),
                self::cell([self::cp('Rp ' . number_format($harga, 0, ',', '.'), 'right', false, 1.15)]),
                self::cell([self::cp('Rp ' . number_format($sub, 0, ',', '.'), 'right', false, 1.15)]),
            ]];
            $idx++;
        }
        $costRows[] = ['is_header' => false, 'cells' => [
            self::cell([self::cp('Total :', 'right', true, 1.15)], 4, 1),
            self::skipH(), self::skipH(), self::skipH(),
            self::cell([self::cp('Rp ' . number_format($grand, 0, ',', '.'), 'right', true, 1.15)]),
        ]];
        $terbilang = trim(PengadaanCalculationService::terbilangRupiah($grand));

        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('ndb_j1', 'NOTA DINAS', 'center', true, 1.5, 4.0, 0.0),
            self::p('ndb_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, 1.5, 0.0, 8.0),
            self::tbl('ndb_m1', [18.0, 3.0, 79.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Yth.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($yth1, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dari', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($dari1, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Hal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['perihal'], 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Tanggal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['tgl_indo'], 'left', false, 1.5)])]],
            ], 'none', 2.0, 8.0),
            self::p('ndb_p1', 'Dengan hormat, bersama ini kami mengajukan ' . $ctx['perihal'] . ', sebagaimana terlampir.', 'justify', false, 1.5, 0.0, 4.0, 0.5, 1.5),
            self::p('ndb_pen1', 'Demikian permohonan disampaikan untuk mendapat persetujuan, terima kasih.', 'justify', false, 1.5, 0.0, 10.0, 0.5, 1.5),
        ];
        $blocks = array_merge($blocks, self::buildTtdBlocks('ndb_ttd1', 9.75, 1.5, $ctx, false, ['Mengajukan,', $dari1]));
        $blocks = array_merge($blocks, [
            self::p('ndb_disp', 'Disposisi :', 'left', true, 1.5, 14.0, 4.0, 0.5),
            self::p('ndb_disp_y', 'Yth.', 'left', false, 1.5, 0.0, 24.0, 0.5),
            ['id' => 'ndb_pb', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false],
            self::tbl('ndb_m2', [18.0, 3.0, 79.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Yth.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($dari1, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Dari', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($pengajuJab, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Hal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['perihal'], 'left', false, 1.5)])]],
            ], 'none', 2.0, 8.0),
            self::p('ndb_p2', 'Dengan hormat, bersama ini kami mengajukan ' . $ctx['perihal'] . ', sebagai berikut :', 'justify', false, 1.5, 0.0, 6.0, 0.5, 1.5),
            self::tbl('ndb_items', [7.0, 37.0, 10.0, 23.0, 23.0], $costRows, 'all', 4.0, 6.0),
            self::p('ndb_tlbl', 'Terbilang :', 'left', false, 1.5, 4.0, 0.0, 0.5),
            self::p('ndb_tval', '(' . $terbilang . ')', 'left', false, 1.5, 0.0, 8.0, 1.5),
            self::p('ndb_pen2', 'Demikian permohonan disampaikan untuk mendapat persetujuan, terima kasih.', 'justify', false, 1.5, 0.0, 10.0, 0.5, 1.5),
            self::p('ndb_t2_tgl', $ctx['tempat'] . ', ' . $ctx['tgl_indo'], 'left', false, 1.5, 4.0, 0.0, 9.75),
            self::p('ndb_t2_role', 'Yang Mengajukan,', 'left', false, 1.5, 0.0, 0.0, 9.75),
            self::p('ndb_t2_spc', '', 'left', false, 1.5, 24.0, 24.0, 9.75),
            self::p('ndb_t2_nama', $pengajuNama, 'left', false, 1.5, 0.0, 0.0, 9.75),
            self::p('ndb_t2_sub', $pengajuSub, 'left', false, 1.5, 0.0, 0.0, 9.75),
        ]);
        return $blocks;
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildSuratPengantar(array $ctx): array
    {
        $fp = $ctx['fp'];
        $rows = [[
            'is_header' => true,
            'cells' => [
                self::cell([self::cp('No.', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('Naskah Dinas yang Dikirimkan', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('Banyaknya', 'center', true, 1.15)], 1, 1, 'center'),
                self::cell([self::cp('Keterangan', 'center', true, 1.15)], 1, 1, 'center'),
            ],
        ]];
        $items = is_array($fp['pengantar_items'] ?? null) ? $fp['pengantar_items'] : [];
        $no = 1;
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $naskah = trim((string) ($it['naskah'] ?? ''));
            if ($naskah === '') {
                continue;
            }
            $rows[] = ['is_header' => false, 'cells' => [
                self::cell([self::cp($no . '.', 'center', false, 1.15)]),
                self::cell([self::cp($naskah, 'left', false, 1.15)]),
                self::cell([self::cp(trim((string) ($it['banyaknya'] ?? '1 Berkas')), 'center', false, 1.15)]),
                self::cell([self::cp(trim((string) ($it['keterangan'] ?? 'Dikirim dengan hormat.')), 'left', false, 1.15)]),
            ]];
            $no++;
        }
        if ($no === 1) {
            $rows[] = ['is_header' => false, 'cells' => [
                self::cell([self::cp('1.', 'center', false, 1.15)]),
                self::cell([self::cp($ctx['perihal'], 'left', false, 1.15)]),
                self::cell([self::cp($ctx['lampiran'] !== '-' ? $ctx['lampiran'] : '1 (Satu) Berkas', 'center', false, 1.15)]),
                self::cell([self::cp('Dikirim dengan hormat.', 'left', false, 1.15)]),
            ]];
        }

        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('spg_tgl', $ctx['tempat'] . ', ' . $ctx['tgl_indo'], 'right', false, 1.5, 4.0, 6.0),
            self::p('spg_yth', 'Yth. ' . $ctx['kepada'], 'left', false, 1.5, 0.0, 0.0),
            self::p('spg_di', 'Di', 'left', false, 1.5, 0.0, 0.0),
            self::p('spg_kota', $ctx['alamat_tujuan'], 'left', false, 1.5, 0.0, 10.0),
            self::p('spg_j1', 'SURAT PENGANTAR', 'center', false, 1.5, 4.0, 0.0),
            self::p('spg_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, 1.5, 0.0, 8.0),
            self::tbl('spg_tbl', [8.0, 44.0, 24.0, 24.0], $rows, 'all', 4.0, 14.0),
        ];
        return array_merge($blocks, self::buildTtdBlocks('spg_ttd', 8.0, 1.5, $ctx, false, self::defaultKepalaJabatanLines($ctx['pj_jab'], $ctx['ttd_atas_nama'])));
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildPengumuman(array $ctx): array
    {
        $fp = $ctx['fp'];
        $pakaian = trim((string) ($fp['peng_pakaian'] ?? 'PDH'));
        $pukul = trim((string) ($fp['peng_waktu'] ?? '09.00 WITA s.d. Selesai'));
        $subtitle = trim((string) ($fp['peng_subtitle'] ?? '')) ?: $ctx['perihal'];
        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('png_j1', 'PENGUMUMAN', 'center', true, 1.5, 4.0, 0.0),
            self::p('png_j2', mb_strtoupper($subtitle, 'UTF-8'), 'center', true, 1.5, 0.0, 10.0),
            self::p('png_p1', $ctx['untuk'], 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.27),
            self::tbl('png_detail', [24.0, 3.0, 73.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Hari/Tanggal', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['waktu'] !== '' ? $ctx['waktu'] : $ctx['tgl_indo'], 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Waktu', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($pukul, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Pakaian', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($pakaian, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Tempat', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['lokasi'] !== '' ? $ctx['lokasi'] : $ctx['tempat'], 'left', false, 1.5)])]],
            ], 'none', 2.0, 6.0),
            self::p('png_pen', $ctx['penutup'] !== '' ? $ctx['penutup'] : 'Demikian pengumuman ini dibuat untuk dapat dilaksanakan.', 'justify', false, 1.5, 4.0, 12.0, 0.0, 1.27),
        ];
        return array_merge($blocks, self::buildTtdBlocks('png_ttd', 8.0, 1.5, $ctx, true, self::defaultKepalaJabatanLines($ctx['pj_jab'], $ctx['ttd_atas_nama'])));
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildPernyataanKeterangan(array $ctx, string $judul, string $bridge, string $defPenutup): array
    {
        $pg = $ctx['pegawai'][0] ?? null;
        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('pk_j1', $judul, 'center', false, 1.5, 4.0, 0.0),
            self::p('pk_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, 1.5, 0.0, 10.0),
            self::p('pk_h1', 'Yang bertanda tangan di bawah ini :', 'left', false, 1.5, 0.0, 2.0),
            self::tbl('pk_pj', [24.0, 3.0, 73.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Nama, NIP', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['pj_nama'] . ($ctx['pj_nip'] !== '' ? ' / ' . $ctx['pj_nip'] : ''), 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Pangkat/ Gol.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['pj_pkt'] !== '' ? $ctx['pj_pkt'] : '-', 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Jabatan', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($ctx['pj_jab'], 'left', false, 1.5)])]],
            ], 'none', 0.0, 8.0),
            self::p('pk_h2', $bridge, 'left', false, 1.5, 0.0, 2.0),
            self::tbl('pk_pg', [24.0, 3.0, 73.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Nama, NIP', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp(is_array($pg) ? (($pg['nama_lengkap'] ?? '-') . ' / ' . ($pg['nip'] ?? '-')) : '-', 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Pangkat/ Gol.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp(is_array($pg) ? (string) ($pg['pangkat_golongan'] ?? '-') : '-', 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Jabatan', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp(is_array($pg) ? (string) ($pg['jabatan'] ?? '-') : '-', 'left', false, 1.5)])]],
            ], 'none', 0.0, 8.0),
            self::p('pk_isi', $ctx['untuk'], 'justify', false, 1.5, 0.0, 6.0),
            self::p('pk_pen', $ctx['penutup'] !== '' ? $ctx['penutup'] : $defPenutup, 'justify', false, 1.5, 0.0, 12.0, 0.0, 1.0),
        ];
        return array_merge($blocks, self::buildTtdBlocks('pk_ttd', 7.75, 1.5, $ctx, true, self::defaultKepalaJabatanLines($ctx['pj_jab'], $ctx['ttd_atas_nama'])));
    }

    /**
     * @param array<string, mixed> $ctx
     * @return list<array<string, mixed>>
     */
    private static function buildBeritaAcara(array $ctx): array
    {
        $fp = $ctx['fp'];
        $opening = trim((string) ($fp['baa_opening'] ?? ''))
            ?: ('Pada hari ini ' . $ctx['kalimat_tgl'] . ' bertempat di ' . ($ctx['lokasi'] !== '' ? $ctx['lokasi'] : $ctx['tempat']) . ', kami yang bertanda tangan di bawah ini,');
        $parties = is_array($fp['baa_parties'] ?? null) ? $fp['baa_parties'] : [];
        if ($parties === []) {
            $parties[] = [
                'nama' => $ctx['pj_nama'],
                'nip' => $ctx['pj_nip'],
                'pangkat' => $ctx['pj_pkt'],
                'jabatan' => $ctx['pj_jab'],
                'selaku' => 'Kepala Unit Pengolah / Unit Kerja',
                'ttd_col' => 'kiri',
            ];
            if (!empty($ctx['pegawai'][0])) {
                $pg = $ctx['pegawai'][0];
                $parties[] = [
                    'nama' => (string) ($pg['nama_lengkap'] ?? ''),
                    'nip' => (string) ($pg['nip'] ?? ''),
                    'pangkat' => (string) ($pg['pangkat_golongan'] ?? ''),
                    'jabatan' => (string) ($pg['jabatan'] ?? ''),
                    'selaku' => 'Saksi I',
                    'ttd_col' => 'kanan',
                ];
            }
        }

        $blocks = [
            ['id' => 'kop_01', 'type' => 'kop'],
            self::p('baa_j1', 'BERITA ACARA', 'center', false, 1.5, 4.0, 0.0),
            self::p('baa_j2', mb_strtoupper($ctx['perihal'], 'UTF-8'), 'center', false, 1.5, 0.0, 0.0),
            self::p('baa_no', 'NOMOR : ' . $ctx['nomor'], 'center', false, 1.5, 0.0, 10.0),
            self::p('baa_open', $opening, 'justify', false, 1.5, 0.0, 6.0, 0.0, 1.0),
        ];

        $leftTtdParas = [];
        $rightTtdParas = [];
        foreach ($parties as $pi => $pt) {
            if (!is_array($pt)) {
                continue;
            }
            $nm = trim((string) ($pt['nama'] ?? ''));
            $nip = trim((string) ($pt['nip'] ?? ''));
            $pkt = trim((string) ($pt['pangkat'] ?? ''));
            $jab = trim((string) ($pt['jabatan'] ?? ''));
            $selaku = trim((string) ($pt['selaku'] ?? ''));
            $col = (($pt['ttd_col'] ?? 'kiri') === 'kanan') ? 'kanan' : 'kiri';
            $blocks[] = self::tbl('baa_pt_' . $pi, [22.0, 3.0, 75.0], [
                ['is_header' => false, 'cells' => [self::cell([self::cp('Nama', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($nm, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('NIP', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($nip, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Pangkat/ Gol.', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($pkt, 'left', false, 1.5)])]],
                ['is_header' => false, 'cells' => [self::cell([self::cp('Jabatan', 'left', false, 1.5)]), self::cell([self::cp(':', 'center', false, 1.5)]), self::cell([self::cp($jab, 'left', false, 1.5)])]],
            ], 'none', 0.0, 1.0);
            if ($selaku !== '') {
                $blocks[] = self::p('baa_sel_' . $pi, 'Selaku ' . $selaku . '.', 'left', false, 1.5, 0.0, 6.0);
            }

            $target = [
                self::cp(($selaku !== '' ? $selaku : 'Pihak') . ',', 'left', false, 1.5, 22.0),
                self::cp('', 'left', false, 1.5, 16.0),
                self::cp($nm, 'left', false, 1.5, 0.0),
                self::cp($nip !== '' ? 'NIP. ' . $nip : $jab, 'left', false, 1.5, 10.0),
            ];
            if ($col === 'kanan') {
                $rightTtdParas = array_merge($rightTtdParas, $target);
            } else {
                $leftTtdParas = array_merge($leftTtdParas, $target);
            }
        }

        if ($ctx['untuk'] !== '') {
            $blocks[] = self::p('baa_isi', $ctx['untuk'], 'justify', false, 1.5, 4.0, 10.0, 0.0, 1.0);
        }

        $ttdTable = self::tbl('baa_ttd_tbl', [50.0, 50.0], [
            ['is_header' => false, 'cells' => [
                self::cell($leftTtdParas !== [] ? $leftTtdParas : [self::cp('')]),
                self::cell($rightTtdParas !== [] ? $rightTtdParas : [self::cp('')]),
            ]],
        ], 'none', 8.0, 4.0);
        $blocks[] = $ttdTable;

        $fotos = is_array($fp['baa_fotos'] ?? null) ? $fp['baa_fotos'] : [];
        if ($fotos !== []) {
            $blocks[] = ['id' => 'baa_pb_foto', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $blocks[] = [
                'id' => 'baa_foto_grid',
                'type' => 'doc_foto_grid',
                'title' => 'DOKUMENTASI',
                'subtitle' => mb_strtoupper($ctx['perihal'], 'UTF-8'),
                'surat_dinas_id' => $ctx['sd_id'],
                'items' => $fotos,
            ];
            $ttdCopy = $ttdTable;
            $ttdCopy['id'] = 'baa_ttd_foto';
            $blocks[] = $ttdCopy;
        }

        return $blocks;
    }

    /**
     * Universal v2 block-template composer for all 30 ready-to-use Bank Format Surat templates
     * and custom imported .docx templates: resolves tokens, splits TTD lines, handles 3-mode TTD
     * (basah / srikandi / qr_esar), expands repeater_table rows, and attaches BAA photos.
     *
     * @param array<string, mixed> $template
     * @param array<string, mixed> $row
     * @param array<string, mixed> $settings
     * @param array<string, mixed>|null $pejabat
     * @param list<array<string, mixed>> $pegawaiRows
     * @return list<array<string, mixed>>
     */
    private static function buildCustomFallback(
        array $template,
        array $row,
        array $settings,
        ?array $pejabat,
        array $pegawaiRows
    ): array {
        $rawBlocks = is_array($template['blocks'] ?? null) ? $template['blocks'] : [];
        $tglRaw = (string) ($row['tgl_surat'] ?? date('Y-m-d'));
        $tahun = substr($tglRaw, 0, 4) ?: date('Y');
        $kode = strtoupper(trim((string) ($template['kode_dokumen'] ?? '')));
        $bankMeta = self::templateMetaForCode($kode, (string) ($template['kategori'] ?? ''), $tahun);
        $ttdMode = strtolower(trim((string) ($row['ttd_mode'] ?? 'basah')));
        if (!in_array($ttdMode, ['basah', 'srikandi', 'qr_esar'], true)) {
            $ttdMode = 'basah';
        }
        $ttdSubMode = strtolower(trim((string) ($row['ttd_sub_mode'] ?? ($bankMeta['default_ttd_sub_mode'] ?? 'pangkat'))));
        if (!in_array($ttdSubMode, ['pangkat', 'nip'], true)) {
            $ttdSubMode = (string) ($bankMeta['default_ttd_sub_mode'] ?? 'pangkat');
        }
        $sdId = (int) ($row['id_surat_dinas'] ?? 0);
        $qrToken = strtolower(trim((string) ($row['qr_token'] ?? '')));

        $perihal = trim((string) ($row['perihal'] ?? ''));
        $perihalDisp = $perihal !== '' ? $perihal : 'pelaksanaan tugas kedinasan';
        $pjNama = is_array($pejabat) ? trim((string) ($pejabat['nama_lengkap'] ?? '')) : trim((string) ($settings['nama_pimpinan'] ?? ''));
        $pjNip = is_array($pejabat) ? trim((string) ($pejabat['nip'] ?? '')) : trim((string) ($settings['nip_pimpinan'] ?? ''));
        $pjPkt = is_array($pejabat) ? trim((string) ($pejabat['pangkat_golongan'] ?? '')) : '';
        $pjJab = is_array($pejabat) ? trim((string) ($pejabat['jabatan'] ?? '')) : trim((string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari'));
        $jabLines = self::defaultKepalaJabatanLines($pjJab, '');
        $pjSub = ($ttdSubMode === 'nip')
            ? ($pjNip !== '' ? 'NIP. ' . $pjNip : $pjPkt)
            : ($pjPkt !== '' ? $pjPkt : ($pjNip !== '' ? 'NIP. ' . $pjNip : ''));

        $namaSatker = trim((string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari')) ?: 'Kantor Pencarian dan Pertolongan Kelas A Kendari';
        $kodeSatker = trim((string) (($settings['_kode_satker'] ?? '') ?: ($settings['kode_satker'] ?? '614816'))) ?: '614816';
        $dipaNomor = trim((string) (($settings['_dipa_nomor'] ?? '') ?: ($settings['nomor_dipa'] ?? "DIPA-107.01.1.{$kodeSatker}/{$tahun}")));
        $dipaTgl = trim((string) ($settings['_dipa_tanggal'] ?? ''));
        if ($dipaTgl === '') {
            $dipaTglRaw = trim((string) ($settings['tgl_dipa'] ?? ''));
            $dipaTgl = $dipaTglRaw !== '' ? DateHelper::formatIndo($dipaTglRaw) : '1 Desember ' . ((int) $tahun - 1);
        }
        $dipaRev = trim((string) ($settings['_dipa_revisi_ke'] ?? '0'));
        $tempat = trim((string) ($row['tempat_surat'] ?? ($settings['kota_instansi'] ?? 'Kendari'))) ?: 'Kendari';
        $tglIndo = DateHelper::formatIndo($tglRaw);
        $waktu = trim((string) ($row['waktu_pelaksanaan'] ?? ''));
        $lokasi = trim((string) ($row['lokasi_kegiatan'] ?? ''));

        $tokens = [
            'nomor_surat' => trim((string) ($row['nomor_surat'] ?? '')) ?: 'DRAFT',
            'nomor_dokumen' => trim((string) ($row['nomor_surat'] ?? '')) ?: 'DRAFT',
            'tanggal_surat' => $tglIndo,
            'kalimat_tanggal' => PengadaanCalculationService::kalimatTanggal($tglRaw),
            'perihal' => $perihalDisp,
            'perihal_upper' => mb_strtoupper($perihalDisp, 'UTF-8'),
            'sifat' => trim((string) ($row['sifat_surat'] ?? 'Biasa')) ?: 'Biasa',
            'lampiran' => trim((string) ($row['lampiran'] ?? '-')) ?: '-',
            'tempat_surat' => $tempat,
            'kepada_yth' => trim((string) ($row['kepada_yth'] ?? '')),
            'alamat_tujuan' => trim((string) ($row['alamat_tujuan'] ?? 'Tempat')) ?: 'Tempat',
            'dasar_hukum' => (string) ($row['dasar_hukum'] ?? ''),
            'untuk_tugas' => (string) ($row['untuk_tugas'] ?? ''),
            'waktu_pelaksanaan' => $waktu,
            'lokasi_kegiatan' => $lokasi,
            'penutup' => (string) ($row['penutup'] ?? ''),
            'tahun_anggaran' => $tahun,
            'nama_instansi' => (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
            'nama_unit_kerja' => $namaSatker,
            'nama_satker' => $namaSatker,
            'kode_satker' => $kodeSatker,
            'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? ''),
            'kota_instansi' => (string) ($settings['kota_instansi'] ?? $tempat),
            'dipa_nomor' => $dipaNomor,
            'dipa_tanggal' => $dipaTgl,
            'dipa_revisi_ke' => $dipaRev,
            'ttd_atas_nama' => trim((string) ($row['ttd_atas_nama'] ?? '')),
            'ttd_nama' => $pjNama,
            'ttd_nip' => $pjNip,
            'ttd_pangkat_golongan' => $pjPkt,
            'ttd_jabatan' => $pjJab,
            'ttd_jabatan_line1' => $jabLines[0] ?? $pjJab,
            'ttd_jabatan_line2' => $jabLines[1] ?? '',
            'ttd_sub' => $pjSub,
            'pegawai_nama' => (string) ($pegawaiRows[0]['nama_lengkap'] ?? '-'),
            'pegawai_nip' => (string) ($pegawaiRows[0]['nip'] ?? '-'),
            'pegawai_pangkat_golongan' => (string) ($pegawaiRows[0]['pangkat_golongan'] ?? '-'),
            'pegawai_jabatan' => (string) ($pegawaiRows[0]['jabatan'] ?? '-'),
            'pegawai_unit_kerja' => (string) ($pegawaiRows[0]['unit_kerja'] ?? '-'),
            'pegawai_keterangan' => (string) ($pegawaiRows[0]['keterangan'] ?? ''),
        ];
        foreach (is_array($row['extra_tokens'] ?? null) ? $row['extra_tokens'] : [] as $ek => $ev) {
            $lk = strtolower((string) $ek);
            $val = (string) $ev;
            if (!array_key_exists($lk, $tokens) || trim($val) !== '') {
                $tokens[$lk] = $val;
            }
        }

        $inlineCtx = [
            'perihal' => $perihal,
            'waktu' => $waktu,
            'lokasi' => $lokasi,
            'tempat' => $tempat,
            'tahun' => $tahun,
            'tgl_indo' => $tglIndo,
            'pegawai' => $pegawaiRows,
        ];

        $sub = static function (string $s, bool $inCell = false) use ($tokens, $inlineCtx, $ttdMode): string {
            if ($inCell && str_contains($s, '${ttd_pengirim}')) {
                if ($ttdMode === 'basah') {
                    $s = str_replace('${ttd_pengirim}', '', $s);
                }
            }
            if (!str_contains($s, '{{')) {
                return $s;
            }
            $s = self::resolveInlineTokens($s, $inlineCtx);
            return (string) preg_replace_callback('/\{\{([^}]+)\}\}/', static function (array $m) use ($tokens): string {
                $k = strtolower(trim($m[1]));
                return array_key_exists($k, $tokens) ? (string) $tokens[$k] : $m[0];
            }, $s);
        };

        $walkRuns = static function (mixed $node, bool $inCell = false) use (&$walkRuns, $sub): mixed {
            if (is_string($node)) {
                return $sub($node, $inCell);
            }
            if (is_array($node)) {
                foreach ($node as $k => $v) {
                    $node[$k] = $walkRuns($v, $inCell);
                }
            }
            return $node;
        };

        $out = [];
        foreach ($rawBlocks as $blk) {
            if (!is_array($blk)) {
                continue;
            }
            $bType = strtolower(trim((string) ($blk['type'] ?? '')));
            if ($bType === 'repeater_table' && (($blk['source'] ?? 'pegawai_list') === 'pegawai_list')) {
                $cols = is_array($blk['columns'] ?? null) ? $blk['columns'] : [];
                $colWidths = [];
                $hdrCells = [];
                foreach ($cols as $c) {
                    if (!is_array($c)) {
                        continue;
                    }
                    $colWidths[] = (float) ($c['width_pct'] ?? 20.0);
                    $hdrCells[] = self::cell([self::cp((string) ($c['header'] ?? ''), 'center', true, 1.25)], 1, 1, 'center');
                }
                $rowsOut = [['is_header' => true, 'cells' => $hdrCells]];
                $listToRender = $pegawaiRows !== [] ? $pegawaiRows : [null];
                foreach ($listToRender as $pi => $pg) {
                    $rCells = [];
                    foreach ($cols as $c) {
                        if (!is_array($c)) {
                            continue;
                        }
                        $key = (string) ($c['key'] ?? '');
                        $align = (string) ($c['align'] ?? 'left');
                        $val = self::pegawaiCellValue($pg, $pi, $key, $namaSatker, $kodeSatker);
                        $rCells[] = self::cell([self::cp($val, $align, false, 1.3)], 1, 1, 'top');
                    }
                    $rowsOut[] = ['is_header' => false, 'cells' => $rCells];
                }
                $tblBlk = self::tbl(
                    (string) ($blk['id'] ?? 'peg_tbl'),
                    $colWidths,
                    $rowsOut,
                    (string) ($blk['bordered'] ?? 'all'),
                    (float) ($blk['space_before_pt'] ?? 4.0),
                    (float) ($blk['space_after_pt'] ?? 8.0)
                );
                $tblBlk['bind'] = 'pegawai_table';
                $tblBlk['pegawai_columns'] = $cols;
                $out[] = $tblBlk;
                continue;
            }

            if ($bType === 'rich_paragraph') {
                $plain = TemplateBlockNormalizer::runsPlainText(is_array($blk['runs'] ?? null) ? $blk['runs'] : []);
                $trimmedPlain = trim($plain);
                if ($trimmedPlain === '${ttd_pengirim}' || $trimmedPlain === '{{ttd_slot}}') {
                    $indCm = (float) ($blk['indent_left_cm'] ?? ($blk['ttd_indent_cm'] ?? 7.25));
                    if ($ttdMode === 'qr_esar') {
                        $out[] = [
                            'id' => (string) ($blk['id'] ?? 'ttd_qr'),
                            'type' => 'ttd_qr_slot',
                            'bind' => 'ttd_block',
                            'surat_dinas_id' => $sdId,
                            'token' => $qrToken,
                            'indent_left_cm' => $indCm,
                            'size_cm' => 2.1,
                            'align' => 'left',
                        ];
                    } elseif ($ttdMode === 'basah') {
                        $blk['runs'] = [];
                        $blk['space_before_pt'] = 28.0;
                        $blk['space_after_pt'] = 28.0;
                        $out[] = $blk;
                    } else {
                        $blk['runs'] = [['text' => '${ttd_pengirim}', 'bold' => false, 'italic' => false, 'underline' => false]];
                        $blk['space_before_pt'] = 24.0;
                        $blk['space_after_pt'] = 24.0;
                        $out[] = $blk;
                    }
                    continue;
                }
                if (in_array($trimmedPlain, ['{{ttd_atas_nama}}', '{{ttd_jabatan_line2}}'], true)) {
                    $resolvedSole = trim($sub($trimmedPlain));
                    if ($resolvedSole === '') {
                        continue;
                    }
                }
                $blk['runs'] = $walkRuns($blk['runs'] ?? [], false);
                $out[] = $blk;
                continue;
            }

            if ($bType === 'rich_table') {
                $blk['rows'] = $walkRuns($blk['rows'] ?? [], true);
                $out[] = $blk;
                continue;
            }

            $out[] = $walkRuns($blk, false);
        }

        $fp = is_array($row['form_payload'] ?? null) ? $row['form_payload'] : [];
        $fotos = is_array($fp['baa_fotos'] ?? null) ? $fp['baa_fotos'] : [];
        if ($fotos !== [] && strtolower((string) ($template['kategori'] ?? '')) === 'berita_acara') {
            $out[] = ['id' => 'baa_pb_foto', 'type' => 'page_break', 'is_lampiran' => true, 'catchword' => '', 'auto_catchword' => false];
            $out[] = [
                'id' => 'baa_foto_grid',
                'type' => 'doc_foto_grid',
                'title' => 'DOKUMENTASI',
                'subtitle' => mb_strtoupper($perihalDisp, 'UTF-8'),
                'surat_dinas_id' => $sdId,
                'items' => $fotos,
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed>|null $pg
     */
    private static function pegawaiCellValue(?array $pg, int $idx, string $key, string $namaSatker, string $kodeSatker): string
    {
        if ($pg === null) {
            return match ($key) {
                'no' => '1.',
                'satker' => $namaSatker,
                'kode_satker' => $kodeSatker,
                'spesimen', 'cap' => '',
                default => '-',
            };
        }
        $nama = trim((string) ($pg['nama_lengkap'] ?? '-')) ?: '-';
        $nip = trim((string) ($pg['nip'] ?? '-')) ?: '-';
        $honor = trim((string) ($pg['honorarium'] ?? ''));
        return match ($key) {
            'no' => ($idx + 1) . '.',
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'nama_nip' => $nama . ($nip !== '-' && $nip !== '' ? "\nNIP. " . $nip : ''),
            'pangkat_golongan' => trim((string) ($pg['pangkat_golongan'] ?? '-')) ?: '-',
            'jabatan' => trim((string) ($pg['jabatan'] ?? '-')) ?: '-',
            'unit_kerja' => trim((string) ($pg['unit_kerja'] ?? '-')) ?: '-',
            'keterangan', 'role_ket' => trim((string) ($pg['keterangan'] ?? '')) ?: '-',
            'grup' => trim((string) ($pg['grup'] ?? '')) ?: '-',
            'honorarium' => $honor !== '' ? (is_numeric(preg_replace('/\D+/', '', $honor)) ? 'Rp ' . number_format((float) preg_replace('/\D+/', '', $honor), 0, ',', '.') : $honor) : '-',
            'satker' => $namaSatker,
            'kode_satker' => $kodeSatker,
            'no_hp' => trim((string) ($pg['no_hp'] ?? '')) ?: '-',
            'spesimen', 'cap' => '',
            default => trim((string) ($pg[$key] ?? '')) ?: '-',
        };
    }

    /**
     * @param array<string, mixed> $ctx
     * @param list<string> $jabatanLines
     * @return list<array<string, mixed>>
     */
    private static function buildTtdBlocks(
        string $prefix,
        float $indCm,
        float $lh,
        array $ctx,
        bool $withDate,
        array $jabatanLines
    ): array {
        $out = [];
        if ($withDate) {
            $out[] = self::p($prefix . '_tgl', $ctx['tempat'] . ', ' . $ctx['tgl_indo'], 'left', false, $lh, 10.0, 0.0, $indCm);
        }
        foreach ($jabatanLines as $ji => $jl) {
            if (trim($jl) === '') {
                continue;
            }
            $out[] = self::p($prefix . '_jab_' . $ji, $jl, 'left', false, $lh, (!$withDate && $ji === 0) ? 10.0 : 0.0, 0.0, $indCm);
        }

        if ($ctx['ttd_mode'] === 'qr_esar') {
            $out[] = [
                'id' => $prefix . '_qr',
                'type' => 'ttd_qr_slot',
                'surat_dinas_id' => $ctx['sd_id'],
                'token' => $ctx['qr_token'],
                'indent_left_cm' => $indCm,
                'size_cm' => 2.1,
                'align' => 'left',
            ];
        } elseif ($ctx['ttd_mode'] === 'srikandi') {
            $out[] = self::p($prefix . '_spc', '${ttd_pengirim}', 'left', false, $lh, 24.0, 24.0, $indCm);
        } else {
            $out[] = self::p($prefix . '_spc', '', 'left', false, $lh, 28.0, 28.0, $indCm);
        }

        $out[] = self::p($prefix . '_nama', $ctx['pj_nama'], 'left', false, $lh, 0.0, 0.0, $indCm);
        if ($ctx['pj_sub'] !== '') {
            $out[] = self::p($prefix . '_sub', $ctx['pj_sub'], 'left', false, $lh, 0.0, 0.0, $indCm);
        }
        return $out;
    }

    /**
     * @return list<string>
     */
    private static function defaultKepalaJabatanLines(string $jab, string $atasNama): array
    {
        $lines = [];
        if ($atasNama !== '') {
            $lines[] = $atasNama;
        }
        if (stripos($jab, 'Kelas A Kendari') !== false) {
            $parts = preg_split('/\s+(?=Kelas A Kendari)/i', $jab, 2) ?: [$jab];
            $lines[] = trim($parts[0]);
            if (isset($parts[1])) {
                $lines[] = trim($parts[1]) . ',';
            }
        } else {
            $lines[] = $jab . ',';
        }
        return $lines;
    }

    private static function skipV(int $colspan = 1): array
    {
        return ['merged_skip' => true, 'merge_dir' => 'v', 'colspan' => $colspan, 'rowspan' => 1, 'paragraphs' => []];
    }

    /**
     * Borderless right-shifted Lampiran header table so Nomor / Tanggal colons align identically
     * across Live Preview, Editor Canvas, PDF, and Word (.docx).
     *
     * @param list<string> $titleLines
     * @return array<string, mixed>
     */
    private static function buildLampiranHeaderTable(string $id, array $titleLines, string $nomor, string $tglIndo, float $lh = 1.5, float $spacerPct = 44.0): array
    {
        $valPct = round(max(10.0, 100.0 - $spacerPct - 15.0), 2);
        $rows = [];
        foreach ($titleLines as $tl) {
            $rows[] = ['is_header' => false, 'cells' => [
                self::cell([self::cp('', 'left', false, $lh)]),
                self::cell([self::cp($tl, 'left', false, $lh)], 3, 1),
                self::skipH(),
                self::skipH(),
            ]];
        }
        $rows[] = ['is_header' => false, 'cells' => [
            self::cell([self::cp('', 'left', false, $lh)]),
            self::cell([self::cp('Nomor', 'left', false, $lh)]),
            self::cell([self::cp(':', 'center', false, $lh)]),
            self::cell([self::cp($nomor, 'left', false, $lh)]),
        ]];
        $rows[] = ['is_header' => false, 'cells' => [
            self::cell([self::cp('', 'left', false, $lh)]),
            self::cell([self::cp('Tanggal', 'left', false, $lh)]),
            self::cell([self::cp(':', 'center', false, $lh)]),
            self::cell([self::cp($tglIndo, 'left', false, $lh)]),
        ]];
        return self::tbl($id, [$spacerPct, 12.0, 3.0, $valPct], $rows, 'none', 0.0, 10.0);
    }

    private static function p(
        string $id,
        string $text,
        string $align = 'left',
        bool $bold = false,
        float $lh = 1.5,
        float $sb = 0.0,
        float $sa = 0.0,
        float $indL = 0.0,
        float $firstLine = 0.0,
        float $hanging = 0.0,
        string $marker = ''
    ): array {
        $b = [
            'id' => $id,
            'type' => 'rich_paragraph',
            'align' => $align,
            'space_before_pt' => $sb,
            'space_after_pt' => $sa,
            'line_height' => $lh,
            'runs' => $text !== '' ? [['text' => $text, 'bold' => $bold, 'italic' => false, 'underline' => false]] : [],
        ];
        if ($indL > 0) {
            $b['indent_left_cm'] = $indL;
        }
        if (abs($firstLine) > 0.001) {
            $b['first_line_cm'] = $firstLine;
        }
        if ($hanging > 0) {
            $b['hanging_cm'] = $hanging;
        }
        if ($marker !== '') {
            $b['list_marker'] = $marker;
        }
        return $b;
    }

    private static function cp(
        string $text,
        string $align = 'left',
        bool $bold = false,
        float $lh = 1.5,
        float $sa = 0.0,
        float $indL = 0.0,
        float $firstLine = 0.0,
        float $hanging = 0.0,
        string $marker = ''
    ): array {
        $p = [
            'align' => $align,
            'space_before_pt' => 0.0,
            'space_after_pt' => $sa,
            'line_height' => $lh,
            'runs' => $text !== '' ? [['text' => $text, 'bold' => $bold, 'italic' => false, 'underline' => false]] : [],
        ];
        if ($indL > 0) {
            $p['indent_left_cm'] = $indL;
        }
        if (abs($firstLine) > 0.001) {
            $p['first_line_cm'] = $firstLine;
        }
        if ($hanging > 0) {
            $p['hanging_cm'] = $hanging;
        }
        if ($marker !== '') {
            $p['list_marker'] = $marker;
        }
        return $p;
    }

    private static function cell(array $paras, int $colspan = 1, int $rowspan = 1, string $valign = 'top'): array
    {
        return ['colspan' => $colspan, 'rowspan' => $rowspan, 'valign' => $valign, 'paragraphs' => $paras];
    }

    private static function skipH(): array
    {
        return ['merged_skip' => true, 'merge_dir' => 'h', 'colspan' => 1, 'rowspan' => 1, 'paragraphs' => []];
    }

    private static function tbl(string $id, array $colWidths, array $rows, string $bordered = 'none', float $sb = 4.0, float $sa = 6.0): array
    {
        return [
            'id' => $id,
            'type' => 'rich_table',
            'bordered' => $bordered,
            'col_widths_pct' => $colWidths,
            'space_before_pt' => $sb,
            'space_after_pt' => $sa,
            'rows' => $rows,
        ];
    }

    /**
     * Resolve dynamic inline schedule, subject, location, and signatory tokens inside
     * pre-filled or user-edited clause strings with graceful empty-value collapsing.
     *
     * @param array<string, mixed> $ctx
     * @param array<string, string> $extra
     */
    private static function resolveInlineTokens(string $text, array $ctx, array $extra = []): string
    {
        if (!str_contains($text, '{{')) {
            return $text;
        }
        $perihal = trim((string) ($ctx['perihal'] ?? ''));
        $perihalDisp = $perihal !== '' ? $perihal : 'pelaksanaan tugas kedinasan';
        $waktu = trim((string) ($ctx['waktu'] ?? ''));
        $lokasi = trim((string) ($ctx['lokasi'] ?? ''));
        $tempat = trim((string) ($ctx['tempat'] ?? 'Kendari'));
        $tahun = (string) ($ctx['tahun'] ?? date('Y'));
        $tglIndo = (string) ($ctx['tgl_indo'] ?? '');
        $firstPegJab = trim((string) ($ctx['pegawai'][0]['jabatan'] ?? ''));

        $out = $text;
        if ($waktu !== '') {
            $out = str_ireplace('{{waktu_pelaksanaan}}', $waktu, $out);
        } else {
            $out = (string) preg_replace('/pada\s+tanggal\s+\{\{waktu_pelaksanaan\}\}/i', 'sesuai jadwal yang telah ditetapkan', $out);
            $out = str_ireplace('{{waktu_pelaksanaan}}', 'yang telah ditetapkan', $out);
        }

        if ($lokasi !== '') {
            $out = str_ireplace('{{lokasi_kegiatan}}', $lokasi, $out);
        } else {
            $out = (string) preg_replace('/\s+bertempat\s+di\s+\{\{lokasi_kegiatan\}\}/i', '', $out);
            $out = str_ireplace('{{lokasi_kegiatan}}', $tempat, $out);
        }

        if ($firstPegJab !== '') {
            $out = str_ireplace('{{pegawai_jabatan}}', $firstPegJab, $out);
        } else {
            $out = (string) preg_replace('/\s+sebagai\s+\{\{pegawai_jabatan\}\}/i', '', $out);
            $out = str_ireplace('{{pegawai_jabatan}}', 'jabatannya', $out);
        }

        $replacements = [
            '{{perihal}}' => $perihalDisp,
            '{{perihal_upper}}' => mb_strtoupper($perihalDisp, 'UTF-8'),
            '{{tahun_anggaran}}' => $tahun,
            '{{tempat_surat}}' => $tempat,
            '{{tanggal_surat}}' => $tglIndo,
        ];
        foreach ($extra as $k => $v) {
            $replacements['{{' . $k . '}}'] = $v;
        }
        $out = str_ireplace(array_keys($replacements), array_values($replacements), $out);
        return trim((string) preg_replace('/\s{2,}/', ' ', $out));
    }

    /** @return list<string> */
    private static function splitLines(string $raw): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r?\n/', $raw) ?: []),
            static fn (string $s): bool => $s !== ''
        ));
    }

    /** @return list<string> */
    private static function cleanList(mixed $raw): array
    {
        if (is_string($raw)) {
            return self::splitLines($raw);
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $v) {
            $s = trim((string) $v);
            if ($s !== '') {
                $out[] = $s;
            }
        }
        return $out;
    }
}
