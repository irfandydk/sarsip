<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__, 2);
foreach ([
    '/helpers/DateHelper.php',
    '/models/PengadaanTemplateModel.php',
    '/models/SuratDinasModel.php',
    '/models/PejabatModel.php',
    '/models/PegawaiModel.php',
    '/services/PengadaanCalculationService.php',
    '/services/canvas/PengadaanCanvasBuilder.php',
    '/services/doc_template/AdministrasiTokenContract.php',
    '/services/doc_template/SuratDinasDocumentComposer.php',
    '/services/doc_template/TemplatePageStyle.php',
] as $rel) {
    require_once $sarsipRoot . $rel;
}

/**
 * Shared canvas contract builder for Surat Dinas ('surat_dinas') and Administrasi template preview ('administrasi_tpl').
 * Reuses views/pengadaan/canvas_document.php and services/word/PengadaanWordBuilder.php identically.
 */
final class SuratDinasCanvasBuilder
{
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function build(string $docType, int $refId, array $settings, PDO $pdo): array
    {
        $tplModel = new PengadaanTemplateModel($pdo);
        $isTplPreview = ($docType === 'administrasi_tpl');
        $contract = new AdministrasiTokenContract();

        if ($isTplPreview) {
            $template = $tplModel->find($refId);
            if ($template === null) {
                throw new RuntimeException('Template surat dinas tidak ditemukan.', 404);
            }
            $tokens = $contract->sampleTokens($settings, $template);
            $dipaCtx = SuratDinasDocumentComposer::loadDipaContext($pdo, $settings, (int) date('Y'));
            $pjJabSample = (string) ($tokens['ttd_jabatan'] ?? 'Kepala Kantor Pencarian dan Pertolongan Kelas A Kendari');
            $pjParts = stripos($pjJabSample, 'Kelas A Kendari') !== false
                ? (preg_split('/\s+(?=Kelas A Kendari)/i', $pjJabSample, 2) ?: [$pjJabSample])
                : [$pjJabSample];
            $tokens = array_merge($tokens, [
                'perihal_upper' => mb_strtoupper((string) ($tokens['perihal'] ?? 'CONTOH PERIHAL SURAT'), 'UTF-8'),
                'ttd_jabatan_line1' => trim((string) ($pjParts[0] ?? $pjJabSample)),
                'ttd_jabatan_line2' => isset($pjParts[1]) ? trim((string) $pjParts[1]) . ',' : '',
                'ttd_sub' => (string) ($tokens['ttd_pangkat_golongan'] ?? 'Pembina (IV/a)'),
                'nama_satker' => (string) ($tokens['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
                'kode_satker' => $dipaCtx['kode_satker'],
                'dipa_nomor' => $dipaCtx['dipa_nomor'],
                'dipa_tanggal' => $dipaCtx['dipa_tanggal'],
                'dipa_revisi_ke' => $dipaCtx['dipa_revisi_ke'],
                'pegawai_keterangan' => 'Koordinator',
                'ttd_slot' => '',
            ]);
            $datasets = [
                'pegawai_list' => [
                    [
                        'no' => '1.',
                        'nama_lengkap' => 'Contoh Pegawai Pertama, S.E.',
                        'nip' => '199001012015031001',
                        'nama_nip' => "Contoh Pegawai Pertama, S.E.\nNIP. 199001012015031001",
                        'pangkat_golongan' => 'Penata Muda (III/a)',
                        'jabatan' => 'Pranata Pencarian dan Pertolongan Ahli Pertama',
                        'unit_kerja' => 'Seksi Operasi dan Siaga',
                        'keterangan' => 'Koordinator',
                        'grup' => 'Tetap',
                        'honorarium' => 'Rp 500.000',
                        'satker' => (string) ($tokens['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
                        'kode_satker' => $dipaCtx['kode_satker'],
                        'no_hp' => '081200000001',
                        'spesimen' => '',
                        'cap' => '',
                    ],
                    [
                        'no' => '2.',
                        'nama_lengkap' => 'Contoh Pegawai Kedua, A.Md.',
                        'nip' => '199402022019021002',
                        'nama_nip' => "Contoh Pegawai Kedua, A.Md.\nNIP. 199402022019021002",
                        'pangkat_golongan' => 'Pengatur (II/c)',
                        'jabatan' => 'Pranata Pencarian dan Pertolongan Terampil',
                        'unit_kerja' => 'Seksi Operasi dan Siaga',
                        'keterangan' => 'Anggota',
                        'grup' => 'Baru',
                        'honorarium' => 'Rp 300.000',
                        'satker' => (string) ($tokens['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
                        'kode_satker' => $dipaCtx['kode_satker'],
                        'no_hp' => '081200000002',
                        'spesimen' => '',
                        'cap' => '',
                    ],
                ],
                'dasar_list' => [
                    ['no' => '1.', 'uraian' => 'Undang-Undang Nomor 29 Tahun 2014 tentang Pencarian dan Pertolongan'],
                ],
                'tembusan_list' => [
                    ['no' => '1.', 'tujuan' => 'Arsip'],
                ],
            ];
            $docLabel = $template['kode_dokumen'] . ' — ' . $template['nama_dokumen'] . ' (Contoh)';
            $filenameBase = 'TEMPLATE_ADM_' . $template['kode_dokumen'];
            $canEdit = false;
            $backUrl = AppUrlHelper::url('?page=administrasi_template');
            $nomorAktif = (string) ($tokens['nomor_surat'] ?? '');
            $sourceExtra = ['template_id' => $refId, 'is_preview' => true];
        } else {
            $sdModel = new SuratDinasModel($pdo);
            $row = $sdModel->find($refId);
            if ($row === null) {
                throw new RuntimeException('Data surat dinas tidak ditemukan.', 404);
            }
            $template = $tplModel->find((int) $row['id_template']);
            if ($template === null) {
                throw new RuntimeException('Template surat dinas yang terhubung tidak ditemukan.', 404);
            }

            // Load pejabat penandatangan
            $pejabat = null;
            if (!empty($row['id_pejabat_ttd'])) {
                $pejabat = (new PejabatModel($pdo))->find((int) $row['id_pejabat_ttd']);
            }

            // Load selected pegawai in exact saved order
            $pegawaiItems = is_array($row['pegawai_items'] ?? null) ? $row['pegawai_items'] : [];
            $pegawaiRowsFull = SuratDinasModel::loadPegawaiOrdered($pdo, $pegawaiItems);
            $pegawaiList = [];
            $firstPegawai = $pegawaiRowsFull[0] ?? null;
            foreach ($pegawaiRowsFull as $idx => $pg) {
                $pegawaiList[] = [
                    'no' => ($idx + 1) . '.',
                    'nama_lengkap' => (string) ($pg['nama_lengkap'] ?? '-'),
                    'nip' => (string) ($pg['nip'] ?? '-'),
                    'pangkat_golongan' => (string) ($pg['pangkat_golongan'] ?? '-'),
                    'jabatan' => (string) ($pg['jabatan'] ?? '-'),
                    'unit_kerja' => (string) ($pg['unit_kerja'] ?? '-'),
                    'keterangan' => (string) ($pg['keterangan'] ?? ''),
                    'grup' => (string) ($pg['grup'] ?? ''),
                    'honorarium' => (string) ($pg['honorarium'] ?? ''),
                ];
            }

            $dasarLines = array_values(array_filter(
                array_map('trim', preg_split('/\r?\n/', (string) ($row['dasar_hukum'] ?? '')) ?: []),
                static fn (string $s): bool => $s !== ''
            ));
            $dasarList = [];
            foreach ($dasarLines as $di => $dl) {
                $dasarList[] = ['no' => ($di + 1) . '.', 'uraian' => $dl];
            }

            $tembusanLines = array_values(array_filter(
                array_map('trim', preg_split('/\r?\n/', (string) ($row['tembusan'] ?? '')) ?: []),
                static fn (string $s): bool => $s !== ''
            ));
            $tembusanList = [];
            foreach ($tembusanLines as $ti => $tl) {
                $tembusanList[] = ['no' => ($ti + 1) . '.', 'tujuan' => $tl];
            }

            $kota = trim((string) ($row['tempat_surat'] ?? ($settings['kota_instansi'] ?? 'Kendari'))) ?: 'Kendari';
            $tglRaw = (string) ($row['tgl_surat'] ?? date('Y-m-d'));
            $tahun = substr($tglRaw, 0, 4) ?: date('Y');
            $nomorAktif = trim((string) ($row['nomor_surat'] ?? ''));

            $tokens = [
                'nomor_surat' => $nomorAktif !== '' ? $nomorAktif : 'DRAFT',
                'nomor_dokumen' => $nomorAktif !== '' ? $nomorAktif : 'DRAFT',
                'tanggal_surat' => DateHelper::formatIndo($tglRaw),
                'kalimat_tanggal' => PengadaanCalculationService::kalimatTanggal($tglRaw),
                'kode_klasifikasi' => (string) ($row['kode_klasifikasi'] ?? ''),
                'jenis_naskah' => (string) ($row['jenis_naskah_nama'] ?? ($template['nama_dokumen'] ?? 'Surat Dinas')),
                'sifat' => (string) ($row['sifat_surat'] ?? 'Biasa'),
                'lampiran' => (string) ($row['lampiran'] ?? '-'),
                'perihal' => (string) ($row['perihal'] ?? ''),
                'tempat_surat' => $kota,
                'tahun_anggaran' => $tahun,
                'nama_instansi' => (string) ($settings['nama_instansi'] ?? 'Badan Nasional Pencarian dan Pertolongan'),
                'nama_unit_kerja' => (string) ($settings['nama_unit_kerja'] ?? 'Kantor Pencarian dan Pertolongan Kelas A Kendari'),
                'alamat_instansi' => (string) ($settings['alamat_instansi'] ?? 'Jl. Kapten Pierre Tendean No. 91, Kendari'),
                'kota_instansi' => (string) ($settings['kota_instansi'] ?? $kota),
                'nama_pimpinan' => (string) ($settings['nama_pimpinan'] ?? ''),
                'nip_pimpinan' => (string) ($settings['nip_pimpinan'] ?? ''),
                'jabatan_pimpinan' => (string) ($settings['jabatan_pimpinan'] ?? ''),
                'pangkat_pimpinan' => '',
                'kepada_yth' => (string) ($row['kepada_yth'] ?? ''),
                'alamat_tujuan' => (string) ($row['alamat_tujuan'] ?? ''),
                'dasar_hukum' => (string) ($row['dasar_hukum'] ?? ''),
                'untuk_tugas' => (string) ($row['untuk_tugas'] ?? ''),
                'waktu_pelaksanaan' => (string) ($row['waktu_pelaksanaan'] ?? ''),
                'lokasi_kegiatan' => (string) ($row['lokasi_kegiatan'] ?? ''),
                'penutup' => (string) ($row['penutup'] ?? 'Demikian disampaikan, atas perhatian dan kerjasamanya diucapkan terima kasih.'),
                'pegawai_nama' => (string) ($firstPegawai['nama_lengkap'] ?? '-'),
                'pegawai_nip' => (string) ($firstPegawai['nip'] ?? '-'),
                'pegawai_pangkat_golongan' => (string) ($firstPegawai['pangkat_golongan'] ?? '-'),
                'pegawai_jabatan' => (string) ($firstPegawai['jabatan'] ?? '-'),
                'pegawai_unit_kerja' => (string) ($firstPegawai['unit_kerja'] ?? '-'),
                'pegawai_tmt_jabatan' => !empty($firstPegawai['tmt_jabatan']) ? DateHelper::formatIndo((string) $firstPegawai['tmt_jabatan']) : '-',
                'pegawai_status' => is_array($firstPegawai)
                    ? (PegawaiModel::STATUS_LABELS[(string) ($firstPegawai['status_kepegawaian'] ?? 'pns')] ?? 'PNS')
                    : '-',
                'ttd_jabatan' => is_array($pejabat) ? (string) ($pejabat['jabatan'] ?? '') : (string) ($settings['jabatan_pimpinan'] ?? 'Kepala Kantor'),
                'ttd_nama' => is_array($pejabat) ? (string) ($pejabat['nama_lengkap'] ?? '') : (string) ($settings['nama_pimpinan'] ?? ''),
                'ttd_nip' => is_array($pejabat) ? (string) ($pejabat['nip'] ?? '') : (string) ($settings['nip_pimpinan'] ?? ''),
                'ttd_pangkat_golongan' => is_array($pejabat) ? (string) ($pejabat['pangkat_golongan'] ?? '') : '',
                'ttd_atas_nama' => (string) ($row['ttd_atas_nama'] ?? ''),
            ];

            // Merge any custom extra tokens captured dynamically from imported templates
            foreach (is_array($row['extra_tokens'] ?? null) ? $row['extra_tokens'] : [] as $ek => $ev) {
                $tokens[strtolower((string) $ek)] = (string) $ev;
            }

            $datasets = [
                'pegawai_list' => $pegawaiList,
                'dasar_list' => $dasarList,
                'tembusan_list' => $tembusanList,
            ];

            $docLabel = (string) ($template['kode_dokumen'] ?? 'SD') . ' — ' . (string) ($row['perihal'] ?? 'Surat Dinas');
            $filenameBase = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string) ($template['kode_dokumen'] ?? 'SD') . '_' . $refId) ?: "SURAT_DINAS_{$refId}";
            $canEdit = class_exists('AuthHelper') ? AuthHelper::can('arsip', 'edit') : true;
            $backUrl = AppUrlHelper::url('?page=surat_dinas');
            $sourceExtra = ['row' => $row, 'template_id' => (int) $template['id_template'], 'pegawai_list' => $pegawaiList];
        }

        if (!$isTplPreview && isset($row) && is_array($row)) {
            if (!empty($row['blocks']) && is_array($row['blocks'])) {
                $rawBlocks = $row['blocks'];
                $pageStyle = is_array($row['page_style'] ?? null)
                    ? $row['page_style']
                    : TemplatePageStyle::fromJson(
                        isset($template['page_style_json']) && is_string($template['page_style_json']) ? $template['page_style_json'] : null,
                        ['orientation' => (string) ($template['orientation'] ?? 'portrait'), 'is_pengadaan' => false]
                    );
            } else {
                $composed = SuratDinasDocumentComposer::compose($template, $row, $settings, $pejabat ?? null, $pegawaiRowsFull ?? []);
                $rawBlocks = $composed['blocks'];
                $pageStyle = $composed['page_style'];
            }
            $orientation = (($pageStyle['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
            $hasKop = false;
            foreach ($rawBlocks as $_rb) {
                if (is_array($_rb) && ($_rb['type'] ?? '') === 'kop') {
                    $hasKop = true;
                    break;
                }
            }
            $fields = [];
            $resolvedBlocks = PengadaanCanvasBuilder::resolveTemplateBlocks($rawBlocks, $tokens, $datasets, $fields);
            $sourceExtra['rev'] = (int) ($row['rev'] ?? 0);
            $sourceExtra['use_kop'] = $hasKop;
            $sourceExtra['blocks_raw'] = $rawBlocks;
        } else {
            $rawBlocks = is_array($template['blocks'] ?? null) ? $template['blocks'] : [];
            $fields = [];
            $resolvedBlocks = PengadaanCanvasBuilder::resolveTemplateBlocks($rawBlocks, $tokens, $datasets, $fields);
            $orientation = (($template['orientation'] ?? 'portrait') === 'landscape') ? 'landscape' : 'portrait';
            $pageStyle = TemplatePageStyle::fromJson(
                isset($template['page_style_json']) && is_string($template['page_style_json']) ? $template['page_style_json'] : null,
                ['orientation' => $orientation, 'is_pengadaan' => false]
            );
            $orientation = $pageStyle['orientation'];
            $hasKop = (bool) ($template['use_kop'] ?? true);
        }

        return [
            'title' => $docLabel,
            'orientation' => $orientation,
            'can_edit' => $canEdit,
            'back_url' => $backUrl,
            'partial' => 'pengadaan/canvas_document',
            'meta' => [
                'kode_dokumen' => (string) ($template['kode_dokumen'] ?? 'SD'),
                'base_kode' => (string) ($template['kode_dokumen'] ?? 'SD'),
                'nomor_dokumen' => $nomorAktif,
                'doc_label' => $isTplPreview ? 'Pratinjau Template Surat Dinas' : 'Surat Dinas',
                'filename' => $filenameBase,
                'logo_path' => (string) ($settings['logo_path'] ?? ''),
                'use_kop' => $hasKop,
                'orientation' => $orientation,
                'page_style' => $pageStyle,
                'is_template_preview' => $isTplPreview,
            ],
            'fields' => $fields,
            'sections' => [],
            'source_data' => array_merge($sourceExtra, [
                'blocks' => $rawBlocks,
                'page_style' => $pageStyle,
                'tokens' => $tokens,
            ]),
            'extra' => [
                'blocks' => $resolvedBlocks,
                'blocks_raw' => $rawBlocks,
                'datasets' => $datasets,
                'page_style' => $pageStyle,
                'use_kop' => $hasKop,
                'is_template_preview' => $isTplPreview,
                'kode_dokumen' => (string) ($template['kode_dokumen'] ?? 'SD'),
                'id_kontrak' => 0,
                'sub_id' => 0,
                'file_pdf' => '',
                'orientation' => $orientation,
                'doc_title' => $docLabel,
                'rev' => (int) ($sourceExtra['rev'] ?? 0),
            ],
        ];
    }
}
