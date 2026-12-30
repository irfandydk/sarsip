<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('MasterJraModel')) {
    require_once $sarsipRoot . '/models/MasterJraModel.php';
}
if (!class_exists('DateHelper')) {
    require_once $sarsipRoot . '/helpers/DateHelper.php';
}

final class JraRetentionService
{
    public const EVENT_TRIGGERS = [
        'selama_berlaku',
        'setelah_tidak_berlaku',
        'setelah_selesai_tindak_lanjut',
        'setelah_diperbarui',
        'setelah_berhenti_pensiun',
        'setelah_sertifikat',
    ];

    public const PEMICU_LABELS = [
        'sejak_diciptakan' => 'Sejak diciptakan',
        'selama_berlaku' => 'Selama berlaku',
        'setelah_tidak_berlaku' => 'Setelah tidak berlaku',
        'setelah_selesai_tindak_lanjut' => 'Setelah selesai tindak lanjut',
        'setelah_ta_berakhir' => 'Setelah tahun anggaran berakhir',
        'setelah_sk_ditetapkan' => 'Setelah SK ditetapkan',
        'setelah_diperbarui' => 'Setelah diperbarui',
        'setelah_sertifikat' => 'Setelah sertifikat terbit',
        'setelah_berhenti_pensiun' => 'Setelah berhenti / pensiun',
    ];

    public static function pemicuLabel(string $pemicu): string
    {
        $clean = trim($pemicu);
        return self::PEMICU_LABELS[$clean] ?? ucwords(str_replace('_', ' ', $clean));
    }

    private const VALID_NASIB = [
        'musnah',
        'permanen',
        'dinilai_kembali',
        'berkas_perseorangan',
    ];

    private PDO $db;
    private MasterJraModel $jraModel;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
        $this->jraModel = new MasterJraModel($this->db);
    }

    public static function isEventTrigger(string $pemicu): bool
    {
        return in_array(trim($pemicu), self::EVENT_TRIGGERS, true);
    }

    /**
     * Recommend matching PED-1/2020 JRA rules for a classification code & document category,
     * plus estimated retention dates for the default matched rule.
     *
     * @return array{
     *   candidates: array<int, array<string, mixed>>,
     *   default: ?array<string, mixed>,
     *   dates: array{tgl_akhir_aktif: ?string, tgl_akhir_inaktif: ?string, nasib_akhir: string}
     * }
     */
    public function recommend(string $kodeKlas, string $kategori = '', ?string $tglDasar = null): array
    {
        $candidates = $this->jraModel->findByKodeAndKategori($kodeKlas, $kategori);
        $default = $candidates[0] ?? null;
        $baseDate = ($tglDasar !== null && RetentionService::isValidDate($tglDasar))
            ? trim($tglDasar)
            : RetentionService::todayWita();

        $dates = $default !== null
            ? self::computeDates($default, $baseDate, 'terbuka', null)
            : [
                'tgl_akhir_aktif' => null,
                'tgl_akhir_inaktif' => null,
                'nasib_akhir' => 'musnah',
            ];

        return [
            'candidates' => $candidates,
            'default' => $default,
            'dates' => $dates,
        ];
    }

    /**
     * Single source of truth for 3-stage JRA retention date math.
     *
     * @param array<string, mixed> $rule
     * @return array{tgl_akhir_aktif: ?string, tgl_akhir_inaktif: ?string, nasib_akhir: string}
     */
    public static function computeDates(
        array $rule,
        string $tglDasar,
        string $statusBerkas = 'terbuka',
        ?string $tglTutup = null
    ): array {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        $aktifTahun = max(0, (int) ($rule['retensi_aktif_tahun'] ?? 0));
        $inaktifTahun = max(0, (int) ($rule['retensi_inaktif_tahun'] ?? 0));
        $pemicu = trim((string) ($rule['retensi_aktif_pemicu'] ?? 'sejak_diciptakan'));
        $rawNasib = strtolower(trim((string) ($rule['nasib_akhir'] ?? 'musnah')));
        $nasibAkhir = in_array($rawNasib, self::VALID_NASIB, true) ? $rawNasib : 'musnah';

        $tglAkhirAktif = null;
        if (self::isEventTrigger($pemicu)) {
            if (
                strtolower(trim($statusBerkas)) === 'tertutup'
                && $tglTutup !== null
                && RetentionService::isValidDate($tglTutup)
            ) {
                $dt = new DateTimeImmutable(trim($tglTutup), $tz);
                $tglAkhirAktif = $aktifTahun > 0
                    ? $dt->modify("+{$aktifTahun} years")->format('Y-m-d')
                    : $dt->format('Y-m-d');
            }
        } elseif ($pemicu === 'setelah_ta_berakhir') {
            $base = RetentionService::isValidDate($tglDasar) ? trim($tglDasar) : RetentionService::todayWita();
            $baseYear = (int) substr($base, 0, 4);
            $tglAkhirAktif = sprintf('%04d-12-31', $baseYear + $aktifTahun);
        } elseif ($pemicu === 'setelah_sk_ditetapkan') {
            // For SK archives, the decree date is tgl_surat (effective establishment date)
            $base = RetentionService::isValidDate($tglDasar) ? trim($tglDasar) : RetentionService::todayWita();
            $dt = new DateTimeImmutable($base, $tz);
            $tglAkhirAktif = $aktifTahun > 0
                ? $dt->modify("+{$aktifTahun} years")->format('Y-m-d')
                : $dt->format('Y-m-d');
        } else {
            $base = RetentionService::isValidDate($tglDasar) ? trim($tglDasar) : RetentionService::todayWita();
            $dt = new DateTimeImmutable($base, $tz);
            $tglAkhirAktif = $aktifTahun > 0
                ? $dt->modify("+{$aktifTahun} years")->format('Y-m-d')
                : $dt->format('Y-m-d');
        }

        $tglAkhirInaktif = null;
        if ($tglAkhirAktif !== null) {
            $dtAktif = new DateTimeImmutable($tglAkhirAktif, $tz);
            $tglAkhirInaktif = $inaktifTahun > 0
                ? $dtAktif->modify("+{$inaktifTahun} years")->format('Y-m-d')
                : $dtAktif->format('Y-m-d');
        }

        return [
            'tgl_akhir_aktif' => $tglAkhirAktif,
            'tgl_akhir_inaktif' => $tglAkhirInaktif,
            'nasib_akhir' => $nasibAkhir,
        ];
    }

    /**
     * Format standard archival item description (Uraian Informasi Arsip) per 2025 official layout.
     *
     * @param array<string, mixed> $docData
     * @param array<string, mixed> $settings
     */
    public static function formatUraianInformasi(array $docData, array $settings): string
    {
        $unitKerja = trim((string) ($settings['nama_unit_kerja'] ?? ''));
        if ($unitKerja === '') {
            $unitKerja = 'Kantor Pencarian dan Pertolongan Kelas A Kendari';
        }

        $kategori = trim((string) ($docData['kategori'] ?? 'Naskah Dinas'));
        $asal = trim((string) ($docData['asal_surat'] ?? ''));
        $tujuan = trim((string) ($docData['tujuan_surat'] ?? ''));
        $nomor = trim((string) ($docData['nomor_surat'] ?? ''));
        $tglRaw = trim((string) ($docData['tgl_surat'] ?? ''));
        $tglIndo = DateHelper::formatIndo($tglRaw !== '' ? $tglRaw : null);
        $judul = trim((string) ($docData['judul'] ?? ''));

        $nomorText = $nomor !== '' ? $nomor : '-';
        $judulText = $judul !== '' ? $judul : '-';

        if (strcasecmp($kategori, 'Surat Masuk') === 0) {
            return sprintf(
                'Surat Masuk dari %s kepada %s Nomor: %s Tanggal %s hal %s',
                $asal !== '' ? $asal : '-',
                $tujuan !== '' ? $tujuan : ('Kepala ' . $unitKerja),
                $nomorText,
                $tglIndo,
                $judulText
            );
        }

        if (strcasecmp($kategori, 'Surat Perintah') === 0) {
            return sprintf(
                'Surat Perintah %s kepada %s Nomor: %s Tanggal %s hal %s',
                $asal !== '' ? $asal : ('Kepala ' . $unitKerja),
                $tujuan !== '' ? $tujuan : '-',
                $nomorText,
                $tglIndo,
                $judulText
            );
        }

        return sprintf(
            '%s dari %s kepada %s Nomor: %s Tanggal %s hal %s',
            $kategori !== '' ? $kategori : 'Naskah Dinas',
            $asal !== '' ? $asal : ('Kepala ' . $unitKerja),
            $tujuan !== '' ? $tujuan : '-',
            $nomorText,
            $tglIndo,
            $judulText
        );
    }
}
