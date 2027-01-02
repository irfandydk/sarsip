<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('AppSettingModel')) {
    require_once $sarsipRoot . '/models/AppSettingModel.php';
}
if (!class_exists('ArsipBerkasModel')) {
    require_once $sarsipRoot . '/models/ArsipBerkasModel.php';
}
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('JraRetentionService')) {
    require_once $sarsipRoot . '/services/JraRetentionService.php';
}

/**
 * ASKI KL — Unit Pengolah (DATA UMUM 15 items + audit readiness indicators).
 */
final class AskiReportService
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
    }

    /**
     * Build ASKI UP report payload for the selected reporting year.
     *
     * Note per approved spec (Sections 6.5 & 8.5):
     * - Items 7 (Volume Arsip Aktif), 8 (Jumlah Arsip Aktif Terdaftar), and 10 (Tahun Tertua)
     *   are CUMULATIVE across ALL currently active berkas regardless of $tahun.
     * - Item 9 (Jumlah Pengguna Arsip 1 Tahun Terakhir) uses a rolling 365-day window ending today
     *   when $tahun === currentYearWita, or full calendar year (Jan 1 – Dec 31 $tahun) otherwise.
     *
     * @return array{
     *   tahun: int,
     *   data_umum: array<int, array<string, mixed>>,
     *   indikator: array<int, array<string, mixed>>,
     *   overdue_aktif: array<int, array<string, mixed>>,
     *   event_terbuka: array<int, array<string, mixed>>,
     *   arsip_vital_list: array<int, array<string, mixed>>,
     *   arsip_terjaga_list: array<int, array<string, mixed>>
     * }
     */
    public function build(int $tahun): array
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $today = RetentionService::todayWita();
        $currentYearWita = (int) substr($today, 0, 4);
        $targetTahun = ($tahun >= 2000 && $tahun <= 2155) ? $tahun : $currentYearWita;

        $settings = (new AppSettingModel($this->db))->get();
        $penanggungJawab = $this->resolvePenanggungJawab($settings);

        // Cumulative active archive metrics (across ALL years)
        $volumeAktif = (int) $this->db->query(
            "SELECT COUNT(*) FROM arsip_berkas WHERE status_penyusutan = 'aktif'"
        )->fetchColumn();

        $terdaftarAktif = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM arsip_berkas b
             INNER JOIN klasifikasi_arsip k ON k.kode = b.kode_klasifikasi
             WHERE b.status_penyusutan = 'aktif'
               AND TRIM(b.kode_klasifikasi) <> ''
               AND b.kode_klasifikasi <> '-'
               AND EXISTS (SELECT 1 FROM documents d WHERE d.id_berkas = b.id_berkas)"
        )->fetchColumn();

        $oldestRaw = $this->db->query(
            "SELECT MIN(kurun_waktu_awal)
             FROM arsip_berkas
             WHERE status_penyusutan = 'aktif'
               AND kurun_waktu_awal > 0"
        )->fetchColumn();
        $tahunTertua = ($oldestRaw !== false && $oldestRaw !== null && (int) $oldestRaw > 0)
            ? (int) $oldestRaw
            : '-';

        // Item 9: rolling 365 days ending today for current year, full calendar year otherwise
        if ($targetTahun === $currentYearWita) {
            $todayDt = new DateTimeImmutable($today, $tz);
            $windowStart = $todayDt->modify('-364 days')->format('Y-m-d');
            $windowEnd = $today;
            $windowMode = 'rolling_365';
        } else {
            $windowStart = sprintf('%04d-01-01', $targetTahun);
            $windowEnd = sprintf('%04d-12-31', $targetTahun);
            $windowMode = 'calendar_year';
        }

        $layananBreakdown = $this->computeLayananBreakdown($windowStart, $windowEnd, $windowMode);

        $orderSql = self::buildOfficialOrderSql();

        $overdueAktif = $this->fetchBerkasList(
            "WHERE b.status_penyusutan = 'aktif'
               AND b.tgl_akhir_aktif IS NOT NULL
               AND b.tgl_akhir_aktif < ?",
            [$today],
            $orderSql
        );

        $eventPlaceholders = implode(',', array_fill(0, count(JraRetentionService::EVENT_TRIGGERS), '?'));
        $eventTerbuka = $this->fetchBerkasList(
            "WHERE b.status_penyusutan = 'aktif'
               AND b.status_berkas = 'terbuka'
               AND b.retensi_aktif_pemicu IN ({$eventPlaceholders})",
            JraRetentionService::EVENT_TRIGGERS,
            $orderSql
        );

        $arsipVitalList = $this->fetchBerkasList(
            "WHERE b.is_vital = 1 AND b.status_penyusutan <> 'musnah'",
            [],
            $orderSql
        );

        $arsipTerjagaList = $this->fetchBerkasList(
            "WHERE b.is_terjaga = 1 AND b.status_penyusutan <> 'musnah'",
            [],
            $orderSql
        );

        // Combine DB lists with manual app_settings notes
        $vitalSummary = $this->formatSpecialArchiveSummary(
            $arsipVitalList,
            trim((string) ($settings['aski_arsip_vital_ket'] ?? '')),
            'berkas vital'
        );
        $terjagaManual = trim((string) ($settings['aski_arsip_terjaga_ket'] ?? ''));
        $terjagaSummary = $this->formatSpecialArchiveSummary(
            $arsipTerjagaList,
            $terjagaManual !== '' ? $terjagaManual : '-',
            'berkas terjaga'
        );

        $alamatParts = array_filter([
            trim((string) ($settings['kop_alamat_baris_1'] ?? '')),
            trim((string) ($settings['kop_alamat_baris_2'] ?? '')),
        ], static fn (string $v): bool => $v !== '');
        $alamat = $alamatParts !== []
            ? implode(', ', $alamatParts)
            : trim((string) ($settings['alamat_instansi'] ?? ''));

        $item9Ket = sprintf(
            'Peminjaman Fisik: %d | Fotokopi/Salinan: %d | Total: %d layanan (%s s.d. %s)',
            $layananBreakdown['peminjaman_fisik'],
            $layananBreakdown['fotokopi_salinan'],
            $layananBreakdown['total_layanan'],
            $windowStart,
            $windowEnd
        );

        $dataUmum = [
            [
                'no' => 1,
                'label' => 'Nama Instansi',
                'nilai' => trim((string) ($settings['nama_instansi'] ?? '')) ?: '-',
                'satuan' => '',
                'keterangan' => '',
            ],
            [
                'no' => 2,
                'label' => 'Nama Unit Pengolah',
                'nilai' => trim((string) ($settings['nama_unit_kerja'] ?? '')) ?: '-',
                'satuan' => '',
                'keterangan' => '',
            ],
            [
                'no' => 3,
                'label' => 'Alamat Unit Pengolah',
                'nilai' => $alamat !== '' ? $alamat : '-',
                'satuan' => '',
                'keterangan' => '',
            ],
            [
                'no' => 4,
                'label' => 'Nama Penanggung Jawab Unit Pengolah',
                'nilai' => $penanggungJawab !== '' ? $penanggungJawab : '-',
                'satuan' => '',
                'keterangan' => '',
            ],
            [
                'no' => 5,
                'label' => 'Jumlah Arsiparis',
                'nilai' => max(0, (int) ($settings['aski_jumlah_arsiparis'] ?? 0)),
                'satuan' => 'Orang',
                'keterangan' => '',
            ],
            [
                'no' => 6,
                'label' => 'Jumlah Pengelola Arsip',
                'nilai' => max(0, (int) ($settings['aski_jumlah_pengelola'] ?? 0)),
                'satuan' => 'Orang',
                'keterangan' => '',
            ],
            [
                'no' => 7,
                'label' => 'Volume Arsip Aktif',
                'nilai' => $volumeAktif,
                'satuan' => 'Berkas',
                'keterangan' => 'Kumulatif seluruh berkas berstatus aktif lintas tahun',
            ],
            [
                'no' => 8,
                'label' => 'Jumlah Arsip Aktif yang Telah Terdaftar',
                'nilai' => $terdaftarAktif,
                'satuan' => 'Berkas',
                'keterangan' => 'Kumulatif berkas aktif dengan kode klasifikasi valid & minimal 1 item terdaftar',
            ],
            [
                'no' => 9,
                'label' => 'Jumlah Pengguna Arsip dalam 1 Tahun Terakhir',
                'nilai' => $layananBreakdown['unique_users'],
                'satuan' => 'Pengguna',
                'keterangan' => $item9Ket,
                'breakdown' => $layananBreakdown,
            ],
            [
                'no' => 10,
                'label' => 'Tahun Arsip Aktif Tertua yang Masih Disimpan',
                'nilai' => $tahunTertua,
                'satuan' => '',
                'keterangan' => 'Kumulatif MIN(kurun_waktu_awal) pada seluruh berkas berstatus aktif',
            ],
            [
                'no' => 11,
                'label' => 'Narahubung — Nama',
                'nilai' => trim((string) ($settings['aski_narahubung_nama'] ?? '')) ?: '-',
                'satuan' => '',
                'keterangan' => '',
            ],
            [
                'no' => 12,
                'label' => 'Narahubung — Nomor HP',
                'nilai' => trim((string) ($settings['aski_narahubung_hp'] ?? '')) ?: '-',
                'satuan' => '',
                'keterangan' => '',
            ],
            [
                'no' => 13,
                'label' => 'Arsip Vital',
                'nilai' => $vitalSummary,
                'satuan' => '',
                'keterangan' => count($arsipVitalList) . ' berkas ditandai vital di sistem',
            ],
            [
                'no' => 14,
                'label' => 'Arsip Terjaga',
                'nilai' => $terjagaSummary,
                'satuan' => '',
                'keterangan' => count($arsipTerjagaList) . ' berkas ditandai terjaga di sistem',
            ],
            [
                'no' => 15,
                'label' => 'Naskah Dinas Khas',
                'nilai' => trim((string) ($settings['aski_naskah_khas_ket'] ?? '')) ?: '-',
                'satuan' => '',
                'keterangan' => 'Naskah dinas spesifik sesuai fungsi unit pengolah',
            ],
        ];

        $indikator = $this->buildIndicators($settings, $layananBreakdown, $overdueAktif, $eventTerbuka);

        return [
            'tahun' => $targetTahun,
            'data_umum' => $dataUmum,
            'indikator' => $indikator,
            'overdue_aktif' => $overdueAktif,
            'event_terbuka' => $eventTerbuka,
            'arsip_vital_list' => $arsipVitalList,
            'arsip_terjaga_list' => $arsipTerjagaList,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function resolvePenanggungJawab(array $settings): string
    {
        $pegId = isset($settings['arsip_ttd_mengetahui_pegawai_id']) && $settings['arsip_ttd_mengetahui_pegawai_id'] !== null
            ? (int) $settings['arsip_ttd_mengetahui_pegawai_id']
            : 0;
        if ($pegId > 0) {
            $stmt = $this->db->prepare('SELECT nama_lengkap FROM pegawai WHERE id_pegawai = ? LIMIT 1');
            $stmt->execute([$pegId]);
            $nama = trim((string) ($stmt->fetchColumn() ?: ''));
            if ($nama !== '') {
                return $nama;
            }
        }
        return trim((string) ($settings['nama_pimpinan'] ?? ''));
    }

    /**
     * @return array{
     *   peminjaman_fisik: int,
     *   fotokopi_salinan: int,
     *   fisik_salinan: int,
     *   total_layanan: int,
     *   unique_users: int,
     *   window_start: string,
     *   window_end: string,
     *   mode: string
     * }
     */
    private function computeLayananBreakdown(string $windowStart, string $windowEnd, string $mode): array
    {
        $stmt = $this->db->prepare(
            "SELECT jenis_layanan, id_pegawai, id_user_akses, nama_peminjam
             FROM arsip_layanan
             WHERE tgl_pinjam >= ? AND tgl_pinjam <= ?
               AND jenis_layanan IN ('peminjaman_fisik', 'fotokopi_salinan')"
        );
        $stmt->execute([$windowStart, $windowEnd]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $peminjamanFisik = 0;
        $fotokopiSalinan = 0;
        $uniqueKeys = [];

        foreach ($rows as $row) {
            $jenis = (string) ($row['jenis_layanan'] ?? '');
            if ($jenis === 'peminjaman_fisik') {
                $peminjamanFisik++;
            } else {
                $fotokopiSalinan++;
            }

            $idPegawai = ($row['id_pegawai'] !== null && (int) $row['id_pegawai'] > 0)
                ? (int) $row['id_pegawai']
                : 0;
            $idUser = ($row['id_user_akses'] !== null && (int) $row['id_user_akses'] > 0)
                ? (int) $row['id_user_akses']
                : 0;

            if ($idPegawai > 0) {
                $uniqueKeys['pegawai:' . $idPegawai] = true;
            } elseif ($idUser > 0) {
                $uniqueKeys['user:' . $idUser] = true;
            } else {
                $ext = mb_strtolower(trim((string) ($row['nama_peminjam'] ?? '')), 'UTF-8');
                if ($ext !== '') {
                    $uniqueKeys['ext:' . $ext] = true;
                }
            }
        }

        return [
            'peminjaman_fisik' => $peminjamanFisik,
            'fotokopi_salinan' => $fotokopiSalinan,
            'fisik_salinan' => $peminjamanFisik + $fotokopiSalinan,
            'total_layanan' => count($rows),
            'unique_users' => count($uniqueKeys),
            'window_start' => $windowStart,
            'window_end' => $windowEnd,
            'mode' => $mode,
        ];
    }

    /**
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    private function fetchBerkasList(string $whereSql, array $params, string $orderSql): array
    {
        $sql = 'SELECT b.id_berkas, b.tahun_berkas, b.grup_primer, b.no_berkas,
                       b.kode_klasifikasi, b.judul_berkas, b.kurun_waktu_awal, b.kurun_waktu_akhir,
                       b.skkaad, b.is_vital, b.is_terjaga, b.lokasi_simpan,
                       b.status_berkas, b.retensi_aktif_pemicu, b.tgl_akhir_aktif, b.tgl_akhir_inaktif,
                       b.nasib_akhir, b.status_penyusutan,
                       k.nama AS nama_klasifikasi
                FROM arsip_berkas b
                LEFT JOIN klasifikasi_arsip k ON k.kode = b.kode_klasifikasi '
            . $whereSql
            . ' ORDER BY ' . $orderSql;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['id_berkas'] = (int) $r['id_berkas'];
            $r['tahun_berkas'] = (int) $r['tahun_berkas'];
            $r['no_berkas'] = (int) $r['no_berkas'];
            $r['kurun_waktu_awal'] = (int) $r['kurun_waktu_awal'];
            $r['kurun_waktu_akhir'] = (int) $r['kurun_waktu_akhir'];
            $r['is_vital'] = (int) ($r['is_vital'] ?? 0);
            $r['is_terjaga'] = (int) ($r['is_terjaga'] ?? 0);
        }
        unset($r);

        return $rows;
    }

    /**
     * @param array<int, array<string, mixed>> $berkasList
     */
    private function formatSpecialArchiveSummary(array $berkasList, string $manualNote, string $unitLabel): string
    {
        $count = count($berkasList);
        $parts = [];
        if ($count > 0) {
            $parts[] = "{$count} {$unitLabel} terdaftar";
        }
        if ($manualNote !== '' && $manualNote !== '-') {
            $parts[] = $manualNote;
        }
        return $parts !== [] ? implode(' — ', $parts) : '-';
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $layananBreakdown
     * @param array<int, array<string, mixed>> $overdueAktif
     * @param array<int, array<string, mixed>> $eventTerbuka
     * @return array<int, array<string, mixed>>
     */
    private function buildIndicators(
        array $settings,
        array $layananBreakdown,
        array $overdueAktif,
        array $eventTerbuka
    ): array {
        $docTotal = (int) $this->db->query('SELECT COUNT(*) FROM documents')->fetchColumn();
        $docFiled = (int) $this->db->query('SELECT COUNT(*) FROM documents WHERE id_berkas IS NOT NULL')->fetchColumn();
        $filedPct = $docTotal > 0 ? round(($docFiled / $docTotal) * 100, 1) : 100.0;

        $berkasTotal = (int) $this->db->query(
            "SELECT COUNT(*) FROM arsip_berkas WHERE status_penyusutan <> 'musnah'"
        )->fetchColumn();
        $berkasKlasValid = (int) $this->db->query(
            "SELECT COUNT(*) FROM arsip_berkas
             WHERE status_penyusutan <> 'musnah'
               AND kode_klasifikasi LIKE '%.%'"
        )->fetchColumn();
        $klasPct = $berkasTotal > 0 ? round(($berkasKlasValid / $berkasTotal) * 100, 1) : 100.0;

        $berkasJraSkkaad = (int) $this->db->query(
            "SELECT COUNT(*) FROM arsip_berkas
             WHERE status_penyusutan <> 'musnah'
               AND id_jra IS NOT NULL
               AND TRIM(skkaad) <> ''"
        )->fetchColumn();
        $jraPct = $berkasTotal > 0 ? round(($berkasJraSkkaad / $berkasTotal) * 100, 1) : 100.0;

        $overdueCount = count($overdueAktif);
        $eventCount = count($eventTerbuka);
        $totalLayanan = (int) ($layananBreakdown['total_layanan'] ?? 0);

        $profilFilled = (trim((string) ($settings['arsip_pencipta'] ?? '')) !== '' ? 1 : 0)
            + (trim((string) ($settings['aski_narahubung_nama'] ?? '')) !== '' ? 1 : 0)
            + (((int) ($settings['aski_jumlah_pengelola'] ?? 0) > 0 || (int) ($settings['aski_jumlah_arsiparis'] ?? 0) > 0) ? 1 : 0);

        return [
            [
                'kode' => 'pemberkasan',
                'label' => 'Rasio Surat yang Sudah Diberkaskan',
                'nilai' => "{$docFiled} / {$docTotal} ({$filedPct}%)",
                'target' => '100% terdokumentasi dalam berkas',
                'status' => $filedPct >= 95 ? 'hijau' : ($filedPct >= 75 ? 'kuning' : 'merah'),
                'detail' => $docTotal > $docFiled
                    ? ($docTotal - $docFiled) . ' dokumen masih berada di tab Belum Diberkaskan.'
                    : 'Seluruh dokumen arsip sudah masuk ke dalam berkas.',
            ],
            [
                'kode' => 'klasifikasi',
                'label' => 'Kelengkapan Klasifikasi Sekunder/Tersier Berkas',
                'nilai' => "{$berkasKlasValid} / {$berkasTotal} ({$klasPct}%)",
                'target' => '100% memakai kode turunan PED-1/2020',
                'status' => $klasPct >= 95 ? 'hijau' : ($klasPct >= 75 ? 'kuning' : 'merah'),
                'detail' => $berkasTotal > $berkasKlasValid
                    ? ($berkasTotal - $berkasKlasValid) . ' berkas belum memiliki kode klasifikasi sekunder/tersier.'
                    : 'Seluruh berkas telah menggunakan kode klasifikasi spesifik.',
            ],
            [
                'kode' => 'jra_skkaad',
                'label' => 'Kelengkapan Tautan JRA & SKKAAD Berkas',
                'nilai' => "{$berkasJraSkkaad} / {$berkasTotal} ({$jraPct}%)",
                'target' => '100% terhubung ke aturan JRA & SKKAAD',
                'status' => $jraPct >= 95 ? 'hijau' : ($jraPct >= 75 ? 'kuning' : 'merah'),
                'detail' => $berkasTotal > $berkasJraSkkaad
                    ? ($berkasTotal - $berkasJraSkkaad) . ' berkas belum terhubung ke aturan Master JRA.'
                    : 'Seluruh berkas memiliki aturan retensi JRA dan SKKAAD.',
            ],
            [
                'kode' => 'overdue_aktif',
                'label' => 'Berkas Aktif Melewati Batas Retensi Aktif (ASKI 1.3)',
                'nilai' => $overdueCount . ' Berkas',
                'target' => '0 berkas aktif melewati masa aktif',
                'status' => $overdueCount === 0 ? 'hijau' : ($overdueCount <= 5 ? 'kuning' : 'merah'),
                'detail' => $overdueCount > 0
                    ? 'Segera sinkronkan/pindahkan ke Arsip Inaktif atau usulkan Pemindahan.'
                    : 'Tidak ada berkas aktif yang melewati batas retensi aktif.',
            ],
            [
                'kode' => 'event_terbuka',
                'label' => 'Berkas Terbuka dengan Pemicu Berbasis Event',
                'nilai' => $eventCount . ' Berkas',
                'target' => 'Tinjau & tutup berkas bila kegiatan selesai',
                'status' => $eventCount === 0 ? 'hijau' : 'kuning',
                'detail' => $eventCount > 0
                    ? 'Tutup berkas saat masa berlaku/kegiatan berakhir agar masa retensi berjalan.'
                    : 'Tidak ada berkas event terbuka yang menunggu penutupan.',
            ],
            [
                'kode' => 'layanan_arsip',
                'label' => 'Pencatatan Layanan Arsip (ASKI UP 1.2)',
                'nilai' => "{$layananBreakdown['unique_users']} pengguna / {$totalLayanan} layanan",
                'target' => 'Tercatat rutin dalam 1 tahun terakhir',
                'status' => $totalLayanan > 0 ? 'hijau' : 'kuning',
                'detail' => 'Peminjaman Fisik: ' . $layananBreakdown['peminjaman_fisik']
                    . ' | Fotokopi/Salinan: ' . $layananBreakdown['fotokopi_salinan'],
            ],
            [
                'kode' => 'profil_aski',
                'label' => 'Kelengkapan Profil & Narahubung ASKI',
                'nilai' => "{$profilFilled} / 3 komponen",
                'target' => 'Pencipta, Narahubung, dan SDM Pengelola terisi',
                'status' => $profilFilled === 3 ? 'hijau' : ($profilFilled >= 2 ? 'kuning' : 'merah'),
                'detail' => $profilFilled < 3
                    ? 'Lengkapi metadata ASKI pada menu Pengaturan & DIPA.'
                    : 'Seluruh komponen utama profil ASKI telah lengkap.',
            ],
        ];
    }

    private static function buildOfficialOrderSql(): string
    {
        $quoted = "'" . implode("','", array_keys(ArsipBerkasModel::OFFICIAL_GROUP_ORDER)) . "'";
        return "CASE WHEN FIELD(b.grup_primer, {$quoted}) = 0 THEN 999 ELSE FIELD(b.grup_primer, {$quoted}) END ASC, "
            . 'b.grup_primer ASC, b.tahun_berkas ASC, b.no_berkas ASC';
    }
}
