<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('JraRetentionService')) {
    require_once $sarsipRoot . '/services/JraRetentionService.php';
}
if (!class_exists('MasterJraModel')) {
    require_once $sarsipRoot . '/models/MasterJraModel.php';
}
if (!class_exists('DocumentModel')) {
    require_once $sarsipRoot . '/models/DocumentModel.php';
}

final class ArsipBerkasModel extends Model
{
    public const OFFICIAL_GROUP_ORDER = [
        'PR' => 'PERENCANAAN',
        'KS' => 'KERJASAMA',
        'KU' => 'KEUANGAN',
        'PL' => 'PERLENGKAPAN',
        'ADM' => 'ADMINISTRASI',
        'HM' => 'HUMAS',
        'HK' => 'HUKUM',
        'KP' => 'KEPEGAWAIAN',
        'DL' => 'PENDIDIKAN DAN PELATIHAN',
        'OT' => 'ORGANISASI DAN TATA LAKSANA',
        'PS' => 'PENGAWASAN',
        'DI' => 'DATA DAN INFORMASI',
        'OPS' => 'OPERASI',
        'KSG' => 'KESIAPSIAGAAN',
        'KOM' => 'SISTEM KOMUNIKASI',
        'SP' => 'SARANA DAN PRASARANA',
        'BNG' => 'BINA TENAGA',
        'BNP' => 'BINA POTENSI',
    ];

    public const SKKAAD_RANK = [
        'Biasa' => 1,
        'Terbatas' => 2,
        'Rahasia' => 3,
        'Sangat Rahasia' => 4,
    ];

    public const STATUS_PENYUSUTAN_LIST = [
        'aktif',
        'inaktif',
        'usul_pindah',
        'dipindahkan',
        'usul_musnah',
        'musnah',
        'permanen',
    ];

    private const INAKTIF_GROUP_STATUSES = [
        'inaktif',
        'usul_pindah',
        'dipindahkan',
        'usul_musnah',
        'permanen',
    ];

    private const SELECT_COLS = 'b.id_berkas, b.tahun_berkas, b.grup_primer, b.no_berkas, b.kode_klasifikasi,
        b.id_jra, b.judul_berkas, b.kurun_waktu_awal, b.kurun_waktu_akhir,
        b.skkaad, b.is_vital, b.is_terjaga, b.lokasi_simpan,
        b.status_berkas, b.tgl_mulai_berkas, b.tgl_tutup_berkas,
        b.retensi_aktif_tahun, b.retensi_inaktif_tahun, b.retensi_aktif_pemicu,
        b.tgl_akhir_aktif, b.tgl_akhir_inaktif, b.nasib_akhir, b.status_penyusutan,
        b.id_pemindahan, b.catatan, b.created_by, b.created_at, b.updated_at,
        k.nama AS nama_klasifikasi,
        j.kode_seri AS jra_kode_seri, j.nama_seri AS jra_nama_seri, j.sub_seri AS jra_sub_seri,
        j.retensi_aktif_teks AS jra_retensi_aktif_teks, j.retensi_inaktif_teks AS jra_retensi_inaktif_teks,
        COALESCE(dc.jumlah_item, 0) AS jumlah_item,
        COALESCE(dc.total_lembar, 0) AS total_lembar,
        COALESCE(dc.file_count, 0) AS file_count';

    private const FROM_JOINS = 'FROM arsip_berkas b
        LEFT JOIN klasifikasi_arsip k ON k.kode = b.kode_klasifikasi
        LEFT JOIN master_jra j ON j.id_jra = b.id_jra
        LEFT JOIN (
            SELECT id_berkas,
                   COUNT(*) AS jumlah_item,
                   COALESCE(SUM(jumlah_lembar), 0) AS total_lembar,
                   SUM(CASE WHEN file_path IS NOT NULL AND TRIM(file_path) <> \'\' THEN 1 ELSE 0 END) AS file_count
            FROM documents
            WHERE id_berkas IS NOT NULL
            GROUP BY id_berkas
        ) dc ON dc.id_berkas = b.id_berkas';

    public static function extractGrupPrimer(string $kodeKlasifikasi): string
    {
        $clean = strtoupper(trim($kodeKlasifikasi));
        if ($clean === '' || $clean === '-') {
            return 'LAIN';
        }
        $parts = explode('.', $clean);
        $grup = trim($parts[0]);
        return $grup !== '' ? mb_substr($grup, 0, 20, 'UTF-8') : 'LAIN';
    }

    /**
     * List berkas ordered by official 18-group PED-1/2020 order, then custom groups alphabetically, then no_berkas ASC.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilters($filters);
        $orderSql = self::buildOrderSql();
        $sql = 'SELECT ' . self::SELECT_COLS . ' ' . self::FROM_JOINS . $whereSql . ' ORDER BY ' . $orderSql;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([$this, 'normalizeRow'], $rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $sql = 'SELECT ' . self::SELECT_COLS . ' ' . self::FROM_JOINS . ' WHERE b.id_berkas = ? LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $this->normalizeRow($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithItems(int $id): ?array
    {
        $berkas = $this->find($id);
        if ($berkas === null) {
            return null;
        }

        $itemStmt = $this->db->prepare(
            "SELECT d.id_doc, d.id_user, d.id_penomoran, d.id_berkas, d.no_item_arsip,
                    d.judul, d.asal_surat, d.tujuan_surat, d.nomor_surat, d.tgl_surat, d.tgl_terima,
                    d.kategori, d.kode_klasifikasi, d.uraian_informasi, d.jumlah_lembar,
                    d.media_arsip, d.skkaad, d.is_vital, d.id_jra, d.visibility,
                    d.file_path, d.file_hash, d.signed_file_hash, d.created_at,
                    d.tgl_retensi, d.tgl_retensi_inaktif, d.nasib_akhir, d.status_retensi,
                    u.nama_lengkap AS nama_pengunggah
             FROM documents d
             LEFT JOIN users u ON u.id_user = d.id_user
             WHERE d.id_berkas = ?
             ORDER BY d.no_item_arsip ASC, d.tgl_surat ASC, d.id_doc ASC"
        );
        $itemStmt->execute([$id]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as &$item) {
            $item['id_doc'] = (int) $item['id_doc'];
            $item['id_berkas'] = $item['id_berkas'] !== null ? (int) $item['id_berkas'] : null;
            $item['no_item_arsip'] = (int) ($item['no_item_arsip'] ?? 1);
            $item['jumlah_lembar'] = (int) ($item['jumlah_lembar'] ?? 1);
            $item['is_vital'] = (int) ($item['is_vital'] ?? 0);
            $item['id_jra'] = $item['id_jra'] !== null ? (int) $item['id_jra'] : null;
        }
        unset($item);

        $berkas['items'] = $items;
        return $berkas;
    }

    public function nextNoBerkas(PDO $db, int $tahun, string $grupPrimer): int
    {
        $stmt = $db->prepare(
            'SELECT COALESCE(MAX(no_berkas), 0) + 1
             FROM arsip_berkas
             WHERE tahun_berkas = ? AND UPPER(grup_primer) = UPPER(?)
             FOR UPDATE'
        );
        $stmt->execute([$tahun, trim($grupPrimer)]);
        return max(1, (int) $stmt->fetchColumn());
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data, int $userId): int
    {
        $judul = trim((string) ($data['judul_berkas'] ?? ''));
        if ($judul === '') {
            throw new InvalidArgumentException('Judul berkas wajib diisi.');
        }

        $kodeKlas = strtoupper(trim((string) ($data['kode_klasifikasi'] ?? '')));
        if ($kodeKlas === '') {
            $kodeKlas = '-';
        }
        $kodeKlas = mb_substr($kodeKlas, 0, 50, 'UTF-8');

        $grupRaw = strtoupper(trim((string) ($data['grup_primer'] ?? '')));
        $grupPrimer = $grupRaw !== '' ? mb_substr($grupRaw, 0, 20, 'UTF-8') : self::extractGrupPrimer($kodeKlas);

        $tglMulai = trim((string) ($data['tgl_mulai_berkas'] ?? ''));
        if ($tglMulai === '') {
            $tglMulai = RetentionService::todayWita();
        } elseif (!RetentionService::isValidDate($tglMulai)) {
            throw new InvalidArgumentException('Tanggal mulai berkas tidak valid (format YYYY-MM-DD).');
        }

        $tahunBerkas = isset($data['tahun_berkas']) && (int) $data['tahun_berkas'] >= 1900 && (int) $data['tahun_berkas'] <= 2155
            ? (int) $data['tahun_berkas']
            : (int) substr($tglMulai, 0, 4);

        $kurunAwal = isset($data['kurun_waktu_awal']) && (int) $data['kurun_waktu_awal'] >= 1900
            ? (int) $data['kurun_waktu_awal']
            : $tahunBerkas;
        $kurunAkhir = isset($data['kurun_waktu_akhir']) && (int) $data['kurun_waktu_akhir'] >= 1900
            ? (int) $data['kurun_waktu_akhir']
            : $kurunAwal;

        $statusBerkas = strtolower(trim((string) ($data['status_berkas'] ?? 'terbuka')));
        if (!in_array($statusBerkas, ['terbuka', 'tertutup'], true)) {
            $statusBerkas = 'terbuka';
        }

        $tglTutup = null;
        if ($statusBerkas === 'tertutup') {
            $rawTutup = trim((string) ($data['tgl_tutup_berkas'] ?? ''));
            if ($rawTutup === '') {
                $tglTutup = RetentionService::todayWita();
            } elseif (RetentionService::isValidDate($rawTutup)) {
                $tglTutup = $rawTutup;
            } else {
                throw new InvalidArgumentException('Tanggal tutup berkas tidak valid (format YYYY-MM-DD).');
            }
        }

        return $this->transaction(function (PDO $db) use (
            $data,
            $userId,
            $judul,
            $kodeKlas,
            $grupPrimer,
            $tglMulai,
            $tahunBerkas,
            $kurunAwal,
            $kurunAkhir,
            $statusBerkas,
            $tglTutup
        ): int {
            $jraModel = new MasterJraModel($db);
            $jraRule = null;
            $idJra = null;

            if (array_key_exists('id_jra', $data)) {
                $rawJra = $data['id_jra'];
                if ($rawJra !== null && trim((string) $rawJra) !== '' && (int) $rawJra > 0) {
                    $jraRule = $jraModel->find((int) $rawJra);
                    if ($jraRule !== null) {
                        $idJra = (int) $jraRule['id_jra'];
                    }
                }
            } elseif ($kodeKlas !== '-') {
                $matches = $jraModel->findByKodeAndKategori($kodeKlas, (string) ($data['kategori'] ?? ''));
                if ($matches !== []) {
                    $jraRule = $matches[0];
                    $idJra = (int) $jraRule['id_jra'];
                }
            }

            $aktifTahun = array_key_exists('retensi_aktif_tahun', $data) && $data['retensi_aktif_tahun'] !== ''
                ? max(0, (int) $data['retensi_aktif_tahun'])
                : ($jraRule !== null ? (int) $jraRule['retensi_aktif_tahun'] : 1);
            $inaktifTahun = array_key_exists('retensi_inaktif_tahun', $data) && $data['retensi_inaktif_tahun'] !== ''
                ? max(0, (int) $data['retensi_inaktif_tahun'])
                : ($jraRule !== null ? (int) $jraRule['retensi_inaktif_tahun'] : 1);
            $pemicu = trim((string) ($data['retensi_aktif_pemicu'] ?? ($jraRule['retensi_aktif_pemicu'] ?? 'sejak_diciptakan')));
            if (!in_array($pemicu, MasterJraModel::PEMICU_LIST, true)) {
                throw new InvalidArgumentException('Pemicu retensi aktif tidak valid.');
            }
            $nasib = strtolower(trim((string) ($data['nasib_akhir'] ?? ($jraRule['nasib_akhir'] ?? 'musnah'))));
            if (!in_array($nasib, MasterJraModel::NASIB_LIST, true)) {
                throw new InvalidArgumentException('Nasib akhir berkas tidak valid.');
            }

            $skkaad = trim((string) ($data['skkaad'] ?? ($jraRule['skkaad_default'] ?? 'Biasa')));
            if (!isset(self::SKKAAD_RANK[$skkaad])) {
                throw new InvalidArgumentException('SKKAAD berkas tidak valid.');
            }

            $computed = JraRetentionService::computeDates([
                'retensi_aktif_tahun' => $aktifTahun,
                'retensi_inaktif_tahun' => $inaktifTahun,
                'retensi_aktif_pemicu' => $pemicu,
                'nasib_akhir' => $nasib,
            ], $tglMulai, $statusBerkas, $tglTutup);

            $tglAkhirAktif = $computed['tgl_akhir_aktif'];
            $tglAkhirInaktif = $computed['tgl_akhir_inaktif'];
            if (array_key_exists('tgl_akhir_aktif', $data)) {
                $rawAktif = $data['tgl_akhir_aktif'];
                if ($rawAktif === null || trim((string) $rawAktif) === '') {
                    $tglAkhirAktif = null;
                    $tglAkhirInaktif = null;
                } elseif (RetentionService::isValidDate((string) $rawAktif)) {
                    $tglAkhirAktif = trim((string) $rawAktif);
                    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                    $dtAktif = new DateTimeImmutable($tglAkhirAktif, $tz);
                    $tglAkhirInaktif = $inaktifTahun > 0
                        ? $dtAktif->modify("+{$inaktifTahun} years")->format('Y-m-d')
                        : $dtAktif->format('Y-m-d');
                } else {
                    throw new InvalidArgumentException('Tanggal akhir aktif tidak valid (format YYYY-MM-DD).');
                }
            }
            if (array_key_exists('tgl_akhir_inaktif', $data)) {
                $rawInaktif = $data['tgl_akhir_inaktif'];
                if ($rawInaktif === null || trim((string) $rawInaktif) === '') {
                    $tglAkhirInaktif = null;
                } elseif (RetentionService::isValidDate((string) $rawInaktif)) {
                    $tglAkhirInaktif = trim((string) $rawInaktif);
                } else {
                    throw new InvalidArgumentException('Tanggal akhir inaktif tidak valid (format YYYY-MM-DD).');
                }
            }

            $today = RetentionService::todayWita();
            $statusPenyusutan = ($tglAkhirAktif !== null && $tglAkhirAktif < $today) ? 'inaktif' : 'aktif';
            if (isset($data['status_penyusutan']) && trim((string) $data['status_penyusutan']) !== '') {
                $reqStatus = strtolower(trim((string) $data['status_penyusutan']));
                if (!in_array($reqStatus, self::STATUS_PENYUSUTAN_LIST, true) || $reqStatus === 'musnah') {
                    throw new InvalidArgumentException('Status penyusutan awal tidak valid.');
                }
                $statusPenyusutan = $reqStatus;
            }

            $lokasi = self::nullableString($data['lokasi_simpan'] ?? null, 150);
            $catatan = self::nullableString($data['catatan'] ?? null);
            $isVital = !empty($data['is_vital']) ? 1 : 0;
            $isTerjaga = !empty($data['is_terjaga']) ? 1 : 0;
            $noBerkas = $this->nextNoBerkas($db, $tahunBerkas, $grupPrimer);

            $stmt = $db->prepare(
                'INSERT INTO arsip_berkas (
                    tahun_berkas, grup_primer, no_berkas, kode_klasifikasi, id_jra,
                    judul_berkas, kurun_waktu_awal, kurun_waktu_akhir,
                    skkaad, is_vital, is_terjaga, lokasi_simpan,
                    status_berkas, tgl_mulai_berkas, tgl_tutup_berkas,
                    retensi_aktif_tahun, retensi_inaktif_tahun, retensi_aktif_pemicu,
                    tgl_akhir_aktif, tgl_akhir_inaktif, nasib_akhir, status_penyusutan,
                    catatan, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $tahunBerkas,
                $grupPrimer,
                $noBerkas,
                $kodeKlas,
                $idJra,
                mb_substr($judul, 0, 255, 'UTF-8'),
                $kurunAwal,
                $kurunAkhir,
                $skkaad,
                $isVital,
                $isTerjaga,
                $lokasi,
                $statusBerkas,
                $tglMulai,
                $tglTutup,
                $aktifTahun,
                $inaktifTahun,
                $pemicu,
                $tglAkhirAktif,
                $tglAkhirInaktif,
                $nasib,
                $statusPenyusutan,
                $catatan,
                $userId > 0 ? $userId : null,
            ]);

            return (int) $db->lastInsertId();
        });
    }

    /**
     * Update berkas metadata, handling primary-group / year reallocation safely inside a transaction.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->transaction(function (PDO $db) use ($id, $data): bool {
            $curStmt = $db->prepare('SELECT * FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $curStmt->execute([$id]);
            $existing = $curStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                return false;
            }

            $judul = array_key_exists('judul_berkas', $data)
                ? trim((string) $data['judul_berkas'])
                : (string) $existing['judul_berkas'];
            if ($judul === '') {
                throw new InvalidArgumentException('Judul berkas wajib diisi.');
            }

            $kodeKlas = array_key_exists('kode_klasifikasi', $data)
                ? strtoupper(trim((string) $data['kode_klasifikasi']))
                : (string) $existing['kode_klasifikasi'];
            if ($kodeKlas === '') {
                $kodeKlas = '-';
            }
            $kodeKlas = mb_substr($kodeKlas, 0, 50, 'UTF-8');

            $oldStatusPenyusutan = strtolower(trim((string) ($existing['status_penyusutan'] ?? '')));
            if ($oldStatusPenyusutan === 'musnah') {
                $oldKode = strtoupper(trim((string) $existing['kode_klasifikasi']));
                $oldIdJraCheck = $existing['id_jra'] !== null ? (int) $existing['id_jra'] : null;
                $oldTglMulaiCheck = (string) $existing['tgl_mulai_berkas'];
                $oldTglTutupCheck = $existing['tgl_tutup_berkas'] !== null ? (string) $existing['tgl_tutup_berkas'] : null;
                $oldAktifCheck = $existing['tgl_akhir_aktif'] !== null ? (string) $existing['tgl_akhir_aktif'] : null;
                $oldInaktifCheck = $existing['tgl_akhir_inaktif'] !== null ? (string) $existing['tgl_akhir_inaktif'] : null;

                $reqTahun = array_key_exists('tahun_berkas', $data) && (int) $data['tahun_berkas'] >= 1900 && (int) $data['tahun_berkas'] <= 2155
                    ? (int) $data['tahun_berkas']
                    : (int) $existing['tahun_berkas'];
                $reqGrup = array_key_exists('grup_primer', $data) && trim((string) $data['grup_primer']) !== ''
                    ? mb_substr(strtoupper(trim((string) $data['grup_primer'])), 0, 20, 'UTF-8')
                    : (array_key_exists('kode_klasifikasi', $data) ? self::extractGrupPrimer($kodeKlas) : strtoupper((string) $existing['grup_primer']));
                $reqJra = array_key_exists('id_jra', $data)
                    ? (($data['id_jra'] !== null && trim((string) $data['id_jra']) !== '' && (int) $data['id_jra'] > 0) ? (int) $data['id_jra'] : null)
                    : $oldIdJraCheck;
                $reqNasib = array_key_exists('nasib_akhir', $data) && trim((string) $data['nasib_akhir']) !== ''
                    ? strtolower(trim((string) $data['nasib_akhir']))
                    : (string) $existing['nasib_akhir'];
                $reqAktifTahun = array_key_exists('retensi_aktif_tahun', $data) && $data['retensi_aktif_tahun'] !== ''
                    ? max(0, (int) $data['retensi_aktif_tahun'])
                    : (int) $existing['retensi_aktif_tahun'];
                $reqInaktifTahun = array_key_exists('retensi_inaktif_tahun', $data) && $data['retensi_inaktif_tahun'] !== ''
                    ? max(0, (int) $data['retensi_inaktif_tahun'])
                    : (int) $existing['retensi_inaktif_tahun'];
                $reqPemicu = array_key_exists('retensi_aktif_pemicu', $data) && trim((string) $data['retensi_aktif_pemicu']) !== ''
                    ? trim((string) $data['retensi_aktif_pemicu'])
                    : (string) $existing['retensi_aktif_pemicu'];
                $reqStatusBerkas = array_key_exists('status_berkas', $data) && trim((string) $data['status_berkas']) !== ''
                    ? strtolower(trim((string) $data['status_berkas']))
                    : (string) $existing['status_berkas'];
                $reqTglMulai = array_key_exists('tgl_mulai_berkas', $data) && trim((string) $data['tgl_mulai_berkas']) !== ''
                    ? trim((string) $data['tgl_mulai_berkas'])
                    : $oldTglMulaiCheck;
                $reqTglTutup = array_key_exists('tgl_tutup_berkas', $data)
                    ? (($data['tgl_tutup_berkas'] !== null && trim((string) $data['tgl_tutup_berkas']) !== '') ? trim((string) $data['tgl_tutup_berkas']) : null)
                    : $oldTglTutupCheck;
                $reqTglAktif = array_key_exists('tgl_akhir_aktif', $data)
                    ? (($data['tgl_akhir_aktif'] !== null && trim((string) $data['tgl_akhir_aktif']) !== '') ? trim((string) $data['tgl_akhir_aktif']) : null)
                    : $oldAktifCheck;
                $reqTglInaktif = array_key_exists('tgl_akhir_inaktif', $data)
                    ? (($data['tgl_akhir_inaktif'] !== null && trim((string) $data['tgl_akhir_inaktif']) !== '') ? trim((string) $data['tgl_akhir_inaktif']) : null)
                    : $oldInaktifCheck;

                $lockedChanged = ($kodeKlas !== $oldKode)
                    || ($reqTahun !== (int) $existing['tahun_berkas'])
                    || ($reqGrup !== strtoupper((string) $existing['grup_primer']))
                    || ($reqJra !== $oldIdJraCheck)
                    || ($reqNasib !== (string) $existing['nasib_akhir'])
                    || ($reqAktifTahun !== (int) $existing['retensi_aktif_tahun'])
                    || ($reqInaktifTahun !== (int) $existing['retensi_inaktif_tahun'])
                    || ($reqPemicu !== (string) $existing['retensi_aktif_pemicu'])
                    || ($reqStatusBerkas !== (string) $existing['status_berkas'])
                    || ($reqTglMulai !== $oldTglMulaiCheck)
                    || ($reqTglTutup !== $oldTglTutupCheck)
                    || ($reqTglAktif !== $oldAktifCheck)
                    || ($reqTglInaktif !== $oldInaktifCheck);
                if ($lockedChanged) {
                    throw new InvalidArgumentException(
                        "Berkas berstatus 'musnah' bersifat final. Klasifikasi, aturan JRA, masa retensi, status buka/tutup, dan nasib akhir tidak dapat diubah."
                    );
                }
            }
            if (strtolower(trim((string) ($existing['status_penyusutan'] ?? ''))) === 'dipindahkan') {
                throw new InvalidArgumentException(
                    'Berkas sudah dipindahkan (BA disahkan) dan tidak dapat diubah.'
                );
            }
            $existingPemId = !empty($existing['id_pemindahan']) ? (int) $existing['id_pemindahan'] : 0;
            if ($existingPemId > 0) {
                $baStmt = $db->prepare('SELECT status FROM arsip_pemindahan WHERE id_pemindahan = ? LIMIT 1 FOR UPDATE');
                $baStmt->execute([$existingPemId]);
                $baSt = $baStmt->fetchColumn();
                if ($baSt !== false && strtolower(trim((string) $baSt)) === 'disahkan') {
                    throw new InvalidArgumentException(
                        'Berkas terikat pada Berita Acara Pemindahan yang sudah disahkan dan tidak dapat diubah.'
                    );
                }
            }

            $oldTahun = (int) $existing['tahun_berkas'];
            $oldGrup = strtoupper((string) $existing['grup_primer']);
            $newTahun = array_key_exists('tahun_berkas', $data) && (int) $data['tahun_berkas'] >= 1900 && (int) $data['tahun_berkas'] <= 2155
                ? (int) $data['tahun_berkas']
                : $oldTahun;

            if (array_key_exists('grup_primer', $data) && trim((string) $data['grup_primer']) !== '') {
                $newGrup = mb_substr(strtoupper(trim((string) $data['grup_primer'])), 0, 20, 'UTF-8');
            } elseif (array_key_exists('kode_klasifikasi', $data)) {
                $newGrup = self::extractGrupPrimer($kodeKlas);
            } else {
                $newGrup = $oldGrup;
            }

            $newNoBerkas = (int) $existing['no_berkas'];
            if ($newTahun !== $oldTahun || $newGrup !== $oldGrup) {
                $newNoBerkas = $this->nextNoBerkas($db, $newTahun, $newGrup);
            }

            $oldIdJra = $existing['id_jra'] !== null ? (int) $existing['id_jra'] : null;
            $newIdJra = $oldIdJra;
            $jraRule = null;
            $jraChanged = false;
            if (array_key_exists('id_jra', $data)) {
                $rawJra = $data['id_jra'];
                $candidateId = ($rawJra !== null && trim((string) $rawJra) !== '' && (int) $rawJra > 0) ? (int) $rawJra : null;
                if ($candidateId !== $oldIdJra) {
                    $newIdJra = $candidateId;
                    $jraChanged = true;
                    if ($newIdJra !== null) {
                        $jraRule = (new MasterJraModel($db))->find($newIdJra);
                        if ($jraRule === null) {
                            throw new InvalidArgumentException('Aturan Master JRA tidak ditemukan.');
                        }
                    }
                }
            }

            $aktifTahun = array_key_exists('retensi_aktif_tahun', $data) && $data['retensi_aktif_tahun'] !== ''
                ? max(0, (int) $data['retensi_aktif_tahun'])
                : ($jraChanged && $jraRule !== null ? (int) $jraRule['retensi_aktif_tahun'] : (int) $existing['retensi_aktif_tahun']);
            $inaktifTahun = array_key_exists('retensi_inaktif_tahun', $data) && $data['retensi_inaktif_tahun'] !== ''
                ? max(0, (int) $data['retensi_inaktif_tahun'])
                : ($jraChanged && $jraRule !== null ? (int) $jraRule['retensi_inaktif_tahun'] : (int) $existing['retensi_inaktif_tahun']);
            $pemicu = array_key_exists('retensi_aktif_pemicu', $data) && trim((string) $data['retensi_aktif_pemicu']) !== ''
                ? trim((string) $data['retensi_aktif_pemicu'])
                : ($jraChanged && $jraRule !== null ? (string) $jraRule['retensi_aktif_pemicu'] : (string) $existing['retensi_aktif_pemicu']);
            if (!in_array($pemicu, MasterJraModel::PEMICU_LIST, true)) {
                throw new InvalidArgumentException('Pemicu retensi aktif tidak valid.');
            }
            $nasib = array_key_exists('nasib_akhir', $data) && trim((string) $data['nasib_akhir']) !== ''
                ? strtolower(trim((string) $data['nasib_akhir']))
                : ($jraChanged && $jraRule !== null ? (string) $jraRule['nasib_akhir'] : (string) $existing['nasib_akhir']);
            if (!in_array($nasib, MasterJraModel::NASIB_LIST, true)) {
                throw new InvalidArgumentException('Nasib akhir berkas tidak valid.');
            }

            $skkaad = array_key_exists('skkaad', $data) && trim((string) $data['skkaad']) !== ''
                ? trim((string) $data['skkaad'])
                : (string) $existing['skkaad'];
            if (!isset(self::SKKAAD_RANK[$skkaad])) {
                throw new InvalidArgumentException('SKKAAD berkas tidak valid.');
            }

            $isVital = array_key_exists('is_vital', $data) ? (!empty($data['is_vital']) ? 1 : 0) : (int) $existing['is_vital'];
            $isTerjaga = array_key_exists('is_terjaga', $data) ? (!empty($data['is_terjaga']) ? 1 : 0) : (int) $existing['is_terjaga'];
            $lokasi = array_key_exists('lokasi_simpan', $data) ? self::nullableString($data['lokasi_simpan'], 150) : $existing['lokasi_simpan'];
            $catatan = array_key_exists('catatan', $data) ? self::nullableString($data['catatan']) : $existing['catatan'];

            $tglMulai = array_key_exists('tgl_mulai_berkas', $data) && trim((string) $data['tgl_mulai_berkas']) !== ''
                ? trim((string) $data['tgl_mulai_berkas'])
                : (string) $existing['tgl_mulai_berkas'];
            if (!RetentionService::isValidDate($tglMulai)) {
                throw new InvalidArgumentException('Tanggal mulai berkas tidak valid (format YYYY-MM-DD).');
            }

            $statusBerkas = array_key_exists('status_berkas', $data) && trim((string) $data['status_berkas']) !== ''
                ? strtolower(trim((string) $data['status_berkas']))
                : (string) $existing['status_berkas'];
            if (!in_array($statusBerkas, ['terbuka', 'tertutup'], true)) {
                throw new InvalidArgumentException('Status berkas tidak valid.');
            }

            $tglTutup = $existing['tgl_tutup_berkas'] !== null ? (string) $existing['tgl_tutup_berkas'] : null;
            if ($statusBerkas === 'terbuka') {
                $tglTutup = null;
            } elseif (array_key_exists('tgl_tutup_berkas', $data)) {
                $rawTutup = trim((string) $data['tgl_tutup_berkas']);
                if ($rawTutup === '') {
                    $tglTutup = RetentionService::todayWita();
                } elseif (RetentionService::isValidDate($rawTutup)) {
                    $tglTutup = $rawTutup;
                } else {
                    throw new InvalidArgumentException('Tanggal tutup berkas tidak valid (format YYYY-MM-DD).');
                }
            } elseif ($tglTutup === null) {
                $tglTutup = RetentionService::todayWita();
            }

            $oldTglMulai = (string) $existing['tgl_mulai_berkas'];
            $oldStatusBerkas = (string) $existing['status_berkas'];
            $oldTglTutup = $existing['tgl_tutup_berkas'] !== null ? (string) $existing['tgl_tutup_berkas'] : null;
            $oldAktifTahun = (int) $existing['retensi_aktif_tahun'];
            $oldInaktifTahun = (int) $existing['retensi_inaktif_tahun'];
            $oldPemicu = (string) $existing['retensi_aktif_pemicu'];
            $oldNasib = (string) $existing['nasib_akhir'];

            $hasExplicitAktif = array_key_exists('tgl_akhir_aktif', $data);
            $hasExplicitInaktif = array_key_exists('tgl_akhir_inaktif', $data);
            $retentionInputsChanged = $jraChanged
                || ($tglMulai !== $oldTglMulai)
                || ($statusBerkas !== $oldStatusBerkas)
                || ($tglTutup !== $oldTglTutup)
                || ($aktifTahun !== $oldAktifTahun)
                || ($inaktifTahun !== $oldInaktifTahun)
                || ($pemicu !== $oldPemicu);
            $shouldSyncDocs = $retentionInputsChanged
                || $hasExplicitAktif
                || $hasExplicitInaktif
                || ($nasib !== $oldNasib);

            $tglAkhirAktif = $existing['tgl_akhir_aktif'] !== null ? (string) $existing['tgl_akhir_aktif'] : null;
            $tglAkhirInaktif = $existing['tgl_akhir_inaktif'] !== null ? (string) $existing['tgl_akhir_inaktif'] : null;
            $statusPenyusutan = (string) $existing['status_penyusutan'];

            if ($retentionInputsChanged) {
                $tglDasar = $this->resolveMaxItemDate($db, $id, $tglMulai);
                $computed = JraRetentionService::computeDates([
                    'retensi_aktif_tahun' => $aktifTahun,
                    'retensi_inaktif_tahun' => $inaktifTahun,
                    'retensi_aktif_pemicu' => $pemicu,
                    'nasib_akhir' => $nasib,
                ], $tglDasar, $statusBerkas, $tglTutup);
                $tglAkhirAktif = $computed['tgl_akhir_aktif'];
                $tglAkhirInaktif = $computed['tgl_akhir_inaktif'];
            }

            if ($hasExplicitAktif) {
                $rawAktif = $data['tgl_akhir_aktif'];
                if ($rawAktif === null || trim((string) $rawAktif) === '') {
                    $tglAkhirAktif = null;
                    $tglAkhirInaktif = null;
                } elseif (RetentionService::isValidDate((string) $rawAktif)) {
                    $tglAkhirAktif = trim((string) $rawAktif);
                    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                    $dtAktif = new DateTimeImmutable($tglAkhirAktif, $tz);
                    $tglAkhirInaktif = $inaktifTahun > 0
                        ? $dtAktif->modify("+{$inaktifTahun} years")->format('Y-m-d')
                        : $dtAktif->format('Y-m-d');
                } else {
                    throw new InvalidArgumentException('Tanggal akhir aktif tidak valid (format YYYY-MM-DD).');
                }
            }

            if ($hasExplicitInaktif) {
                $rawInaktif = $data['tgl_akhir_inaktif'];
                if ($rawInaktif === null || trim((string) $rawInaktif) === '') {
                    $tglAkhirInaktif = null;
                } elseif (RetentionService::isValidDate((string) $rawInaktif)) {
                    $tglAkhirInaktif = trim((string) $rawInaktif);
                } else {
                    throw new InvalidArgumentException('Tanggal akhir inaktif tidak valid (format YYYY-MM-DD).');
                }
            }

            if (($retentionInputsChanged || $hasExplicitAktif) && in_array($statusPenyusutan, ['aktif', 'inaktif'], true)) {
                $statusPenyusutan = ($tglAkhirAktif !== null && $tglAkhirAktif < RetentionService::todayWita())
                    ? 'inaktif'
                    : 'aktif';
            }

            $upd = $db->prepare(
                'UPDATE arsip_berkas SET
                    tahun_berkas = ?, grup_primer = ?, no_berkas = ?, kode_klasifikasi = ?, id_jra = ?,
                    judul_berkas = ?, skkaad = ?, is_vital = ?, is_terjaga = ?, lokasi_simpan = ?,
                    status_berkas = ?, tgl_mulai_berkas = ?, tgl_tutup_berkas = ?,
                    retensi_aktif_tahun = ?, retensi_inaktif_tahun = ?, retensi_aktif_pemicu = ?,
                    tgl_akhir_aktif = ?, tgl_akhir_inaktif = ?, nasib_akhir = ?, status_penyusutan = ?,
                    catatan = ?
                 WHERE id_berkas = ?'
            );
            $upd->execute([
                $newTahun,
                $newGrup,
                $newNoBerkas,
                $kodeKlas,
                $newIdJra,
                mb_substr($judul, 0, 255, 'UTF-8'),
                $skkaad,
                $isVital,
                $isTerjaga,
                $lokasi,
                $statusBerkas,
                $tglMulai,
                $tglTutup,
                $aktifTahun,
                $inaktifTahun,
                $pemicu,
                $tglAkhirAktif,
                $tglAkhirInaktif,
                $nasib,
                $statusPenyusutan,
                $catatan,
                $id,
            ]);

            if ($shouldSyncDocs) {
                $this->syncDocsFromBerkasState(
                    $db,
                    $id,
                    $newIdJra,
                    $tglAkhirAktif,
                    $tglAkhirInaktif,
                    $nasib,
                    $statusPenyusutan
                );
            }

            return true;
        });
    }

    /**
     * Reject deletion when berkas still contains items.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->transaction(static function (PDO $db) use ($id): bool {
            $chk = $db->prepare('SELECT id_berkas FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $chk->execute([$id]);
            if ($chk->fetchColumn() === false) {
                return false;
            }

            $cnt = $db->prepare('SELECT COUNT(*) FROM documents WHERE id_berkas = ?');
            $cnt->execute([$id]);
            if ((int) $cnt->fetchColumn() > 0) {
                throw new InvalidArgumentException(
                    'Berkas tidak dapat dihapus karena masih berisi item arsip. Pindahkan atau lepaskan seluruh item terlebih dahulu.'
                );
            }

            $del = $db->prepare('DELETE FROM arsip_berkas WHERE id_berkas = ?');
            $del->execute([$id]);
            return $del->rowCount() > 0;
        });
    }

    public function tutupBerkas(int $id, string $tglTutup): bool
    {
        if ($id <= 0) {
            return false;
        }
        $cleanTgl = trim($tglTutup);
        if (!RetentionService::isValidDate($cleanTgl)) {
            throw new InvalidArgumentException('Tanggal tutup berkas tidak valid (format YYYY-MM-DD).');
        }

        return $this->transaction(function (PDO $db) use ($id, $cleanTgl): bool {
            $stmt = $db->prepare('SELECT * FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $berkas = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($berkas)) {
                return false;
            }
            if (strtolower(trim((string) ($berkas['status_penyusutan'] ?? ''))) === 'musnah') {
                throw new InvalidArgumentException(
                    "Berkas berstatus 'musnah' bersifat final dan tidak dapat ditutup ulang."
                );
            }
            $this->assertBerkasMutable($db, $id, 'menutup ulang', false);

            $tglDasar = $this->resolveMaxItemDate($db, $id, (string) $berkas['tgl_mulai_berkas']);
            $dates = JraRetentionService::computeDates($berkas, $tglDasar, 'tertutup', $cleanTgl);

            $statusPenyusutan = (string) $berkas['status_penyusutan'];
            if (in_array($statusPenyusutan, ['aktif', 'inaktif'], true)) {
                $statusPenyusutan = ($dates['tgl_akhir_aktif'] !== null && $dates['tgl_akhir_aktif'] < RetentionService::todayWita())
                    ? 'inaktif'
                    : 'aktif';
            }

            $upd = $db->prepare(
                "UPDATE arsip_berkas
                 SET status_berkas = 'tertutup', tgl_tutup_berkas = ?,
                     tgl_akhir_aktif = ?, tgl_akhir_inaktif = ?, status_penyusutan = ?
                 WHERE id_berkas = ?"
            );
            $upd->execute([$cleanTgl, $dates['tgl_akhir_aktif'], $dates['tgl_akhir_inaktif'], $statusPenyusutan, $id]);

            $this->syncDocsFromBerkasState(
                $db,
                $id,
                $berkas['id_jra'] !== null ? (int) $berkas['id_jra'] : null,
                $dates['tgl_akhir_aktif'],
                $dates['tgl_akhir_inaktif'],
                (string) $berkas['nasib_akhir'],
                $statusPenyusutan
            );

            return true;
        });
    }

    public function bukaBerkas(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->transaction(function (PDO $db) use ($id): bool {
            $stmt = $db->prepare('SELECT * FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $berkas = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($berkas)) {
                return false;
            }
            if (strtolower(trim((string) ($berkas['status_penyusutan'] ?? ''))) === 'musnah') {
                throw new InvalidArgumentException(
                    "Berkas berstatus 'musnah' bersifat final dan tidak dapat dibuka kembali."
                );
            }
            $this->assertBerkasMutable($db, $id, 'membuka kembali', false);

            $tglDasar = $this->resolveMaxItemDate($db, $id, (string) $berkas['tgl_mulai_berkas']);
            $dates = JraRetentionService::computeDates($berkas, $tglDasar, 'terbuka', null);

            $statusPenyusutan = (string) $berkas['status_penyusutan'];
            if (in_array($statusPenyusutan, ['aktif', 'inaktif'], true)) {
                $statusPenyusutan = ($dates['tgl_akhir_aktif'] !== null && $dates['tgl_akhir_aktif'] < RetentionService::todayWita())
                    ? 'inaktif'
                    : 'aktif';
            }

            $upd = $db->prepare(
                "UPDATE arsip_berkas
                 SET status_berkas = 'terbuka', tgl_tutup_berkas = NULL,
                     tgl_akhir_aktif = ?, tgl_akhir_inaktif = ?, status_penyusutan = ?
                 WHERE id_berkas = ?"
            );
            $upd->execute([$dates['tgl_akhir_aktif'], $dates['tgl_akhir_inaktif'], $statusPenyusutan, $id]);

            $this->syncDocsFromBerkasState(
                $db,
                $id,
                $berkas['id_jra'] !== null ? (int) $berkas['id_jra'] : null,
                $dates['tgl_akhir_aktif'],
                $dates['tgl_akhir_inaktif'],
                (string) $berkas['nasib_akhir'],
                $statusPenyusutan
            );

            return true;
        });
    }

    public function assignDoc(int $idBerkas, int $idDoc, bool $recomputeDates = true): bool
    {
        if ($idBerkas <= 0 || $idDoc <= 0) {
            return false;
        }

        return $this->transaction(function (PDO $db) use ($idBerkas, $idDoc, $recomputeDates): bool {
            $this->assertBerkasMutable($db, $idBerkas, 'memasukkan atau memindahkan dokumen ke');

            $dChk = $db->prepare('SELECT id_doc, id_berkas FROM documents WHERE id_doc = ? LIMIT 1 FOR UPDATE');
            $dChk->execute([$idDoc]);
            $doc = $dChk->fetch(PDO::FETCH_ASSOC);
            if (!is_array($doc)) {
                return false;
            }

            $oldBerkasId = $doc['id_berkas'] !== null ? (int) $doc['id_berkas'] : null;
            if ($oldBerkasId !== null && $oldBerkasId > 0 && $oldBerkasId !== $idBerkas) {
                $this->assertBerkasMutable($db, $oldBerkasId, 'memindahkan dokumen dari');
            }

            $nextItemStmt = $db->prepare('SELECT COALESCE(MAX(no_item_arsip), 0) + 1 FROM documents WHERE id_berkas = ? FOR UPDATE');
            $nextItemStmt->execute([$idBerkas]);
            $nextItemNo = ($oldBerkasId === $idBerkas) ? null : max(1, (int) $nextItemStmt->fetchColumn());

            if ($nextItemNo !== null) {
                $upd = $db->prepare('UPDATE documents SET id_berkas = ?, no_item_arsip = ? WHERE id_doc = ?');
                $upd->execute([$idBerkas, $nextItemNo, $idDoc]);
            } else {
                $upd = $db->prepare('UPDATE documents SET id_berkas = ? WHERE id_doc = ?');
                $upd->execute([$idBerkas, $idDoc]);
            }

            if ($oldBerkasId !== null && $oldBerkasId > 0 && $oldBerkasId !== $idBerkas) {
                $this->recalculateMeta($db, $oldBerkasId);
            }
            $this->recalculateMeta($db, $idBerkas, $recomputeDates);

            return true;
        });
    }

    /**
     * Detach a document from its berkas, keeping its latest JRA/retention snapshot intact.
     */
    public function removeDoc(int $idDoc): bool
    {
        if ($idDoc <= 0) {
            return false;
        }

        return $this->transaction(function (PDO $db) use ($idDoc): bool {
            $dChk = $db->prepare('SELECT id_doc, id_berkas FROM documents WHERE id_doc = ? LIMIT 1 FOR UPDATE');
            $dChk->execute([$idDoc]);
            $doc = $dChk->fetch(PDO::FETCH_ASSOC);
            if (!is_array($doc)) {
                return false;
            }

            $oldBerkasId = $doc['id_berkas'] !== null ? (int) $doc['id_berkas'] : null;
            if ($oldBerkasId === null || $oldBerkasId <= 0) {
                return false;
            }

            $this->assertBerkasMutable($db, $oldBerkasId, 'melepas dokumen dari');

            $upd = $db->prepare('UPDATE documents SET id_berkas = NULL, no_item_arsip = 1 WHERE id_doc = ?');
            $upd->execute([$idDoc]);

            $this->recalculateMeta($db, $oldBerkasId);
            return true;
        });
    }

    /**
     * Persist manual item order inside a berkas.
     *
     * @param int[] $orderedDocIds
     */
    public function reorderItems(int $idBerkas, array $orderedDocIds): bool
    {
        if ($idBerkas <= 0) {
            return false;
        }

        return $this->transaction(function (PDO $db) use ($idBerkas, $orderedDocIds): bool {
            $bChk = $db->prepare('SELECT id_berkas FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $bChk->execute([$idBerkas]);
            if ($bChk->fetchColumn() === false) {
                return false;
            }
            $this->assertBerkasMutable($db, $idBerkas, 'mengubah urutan item pada');

            $curStmt = $db->prepare(
                'SELECT id_doc FROM documents WHERE id_berkas = ? ORDER BY no_item_arsip ASC, tgl_surat ASC, id_doc ASC FOR UPDATE'
            );
            $curStmt->execute([$idBerkas]);
            $existingIds = array_map('intval', $curStmt->fetchAll(PDO::FETCH_COLUMN));
            if ($existingIds === []) {
                return true;
            }

            $validSet = array_flip($existingIds);
            $finalOrder = [];
            $seen = [];
            foreach ($orderedDocIds as $rawId) {
                $docId = (int) $rawId;
                if (isset($validSet[$docId]) && !isset($seen[$docId])) {
                    $finalOrder[] = $docId;
                    $seen[$docId] = true;
                }
            }
            foreach ($existingIds as $docId) {
                if (!isset($seen[$docId])) {
                    $finalOrder[] = $docId;
                }
            }

            $upd = $db->prepare('UPDATE documents SET no_item_arsip = ? WHERE id_doc = ? AND id_berkas = ?');
            $seq = 1;
            foreach ($finalOrder as $docId) {
                $upd->execute([$seq++, $docId, $idBerkas]);
            }
            return true;
        });
    }

    /**
     * Renumber berkas sequentially (1..N) inside a (tahun_berkas, grup_primer) using
     * a 2-phase offset update (+1000000) to avoid uq_berkas_tahun_grup_no collisions.
     */
    public function renumberGroup(int $tahun, string $grupPrimer): int
    {
        $cleanGrup = strtoupper(trim($grupPrimer));
        if ($tahun < 1900 || $tahun > 2155 || $cleanGrup === '') {
            return 0;
        }

        return $this->transaction(static function (PDO $db) use ($tahun, $cleanGrup): int {
            $sel = $db->prepare(
                'SELECT id_berkas
                 FROM arsip_berkas
                 WHERE tahun_berkas = ? AND UPPER(grup_primer) = UPPER(?)
                 ORDER BY no_berkas ASC, id_berkas ASC
                 FOR UPDATE'
            );
            $sel->execute([$tahun, $cleanGrup]);
            $ids = array_map('intval', $sel->fetchAll(PDO::FETCH_COLUMN));
            if ($ids === []) {
                return 0;
            }

            // Phase 1: move all rows in this group out of the 1..N range
            $shift = $db->prepare(
                'UPDATE arsip_berkas
                 SET no_berkas = no_berkas + 1000000
                 WHERE tahun_berkas = ? AND UPPER(grup_primer) = UPPER(?)'
            );
            $shift->execute([$tahun, $cleanGrup]);

            // Phase 2: assign compact sequential numbers 1..N
            $upd = $db->prepare('UPDATE arsip_berkas SET no_berkas = ? WHERE id_berkas = ?');
            $seq = 1;
            foreach ($ids as $idBerkas) {
                $upd->execute([$seq++, $idBerkas]);
            }

            return count($ids);
        });
    }

    /**
     * Recalculate berkas kurun_waktu, skkaad (up or down), is_vital (preserving manual flag),
     * no_item_arsip, and (when $recomputeDates is true and status is not 'musnah') retention dates
     * from MAX(tgl_surat) for non-event triggers and sync items.
     */
    public function recalculateMeta(PDO $db, int $idBerkas, bool $recomputeDates = true): void
    {
        $bStmt = $db->prepare('SELECT * FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
        $bStmt->execute([$idBerkas]);
        $berkas = $bStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($berkas)) {
            return;
        }

        $statusPenyusutan = (string) ($berkas['status_penyusutan'] ?? 'aktif');
        if (strtolower(trim($statusPenyusutan)) === 'musnah') {
            // Terminal musnah berkas metadata and audit trail are strictly immutable.
            return;
        }

        $itemStmt = $db->prepare(
            'SELECT id_doc, tgl_surat, skkaad, is_vital
             FROM documents
             WHERE id_berkas = ?
             ORDER BY no_item_arsip ASC, tgl_surat ASC, id_doc ASC
             FOR UPDATE'
        );
        $itemStmt->execute([$idBerkas]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        $tahunBerkas = (int) $berkas['tahun_berkas'];
        $kurunAwal = $tahunBerkas;
        $kurunAkhir = $tahunBerkas;
        $maxTglSurat = (string) $berkas['tgl_mulai_berkas'];
        $maxSkkaadRank = 1;
        $anyItemVital = 0;

        if ($items !== []) {
            $years = [];
            $validDates = [];
            $updItemNo = $db->prepare('UPDATE documents SET no_item_arsip = ? WHERE id_doc = ? AND id_berkas = ?');
            $seq = 1;
            foreach ($items as $item) {
                $updItemNo->execute([$seq++, (int) $item['id_doc'], $idBerkas]);

                $rawTgl = trim((string) ($item['tgl_surat'] ?? ''));
                if (RetentionService::isValidDate($rawTgl)) {
                    $validDates[] = $rawTgl;
                    $y = (int) substr($rawTgl, 0, 4);
                    if ($y >= 1900 && $y <= 2155) {
                        $years[] = $y;
                    }
                }

                $itemSkkaad = trim((string) ($item['skkaad'] ?? 'Biasa'));
                $rank = self::SKKAAD_RANK[$itemSkkaad] ?? 1;
                if ($rank > $maxSkkaadRank) {
                    $maxSkkaadRank = $rank;
                }

                if ((int) ($item['is_vital'] ?? 0) === 1) {
                    $anyItemVital = 1;
                }
            }

            if ($years !== []) {
                $kurunAwal = min($years);
                $kurunAkhir = max($years);
            }
            if ($validDates !== []) {
                sort($validDates);
                $maxTglSurat = end($validDates);
            }
        }

        $rankToSkkaad = array_flip(self::SKKAAD_RANK);
        $newSkkaad = $rankToSkkaad[$maxSkkaadRank] ?? 'Biasa';
        $newIsVital = $anyItemVital === 1 ? 1 : (int) ($berkas['is_vital'] ?? 0);

        $shouldRecomputeDates = $recomputeDates;

        if ($shouldRecomputeDates) {
            $tglTutup = $berkas['tgl_tutup_berkas'] !== null ? (string) $berkas['tgl_tutup_berkas'] : null;
            $dates = JraRetentionService::computeDates(
                $berkas,
                $maxTglSurat,
                (string) ($berkas['status_berkas'] ?? 'terbuka'),
                $tglTutup
            );
            $newTglAktif = $dates['tgl_akhir_aktif'];
            $newTglInaktif = $dates['tgl_akhir_inaktif'];
            if (in_array($statusPenyusutan, ['aktif', 'inaktif'], true)) {
                $statusPenyusutan = ($newTglAktif !== null && $newTglAktif < RetentionService::todayWita())
                    ? 'inaktif'
                    : 'aktif';
            }
        } else {
            $newTglAktif = $berkas['tgl_akhir_aktif'] !== null ? (string) $berkas['tgl_akhir_aktif'] : null;
            $newTglInaktif = $berkas['tgl_akhir_inaktif'] !== null ? (string) $berkas['tgl_akhir_inaktif'] : null;
        }

        $updBerkas = $db->prepare(
            'UPDATE arsip_berkas
             SET kurun_waktu_awal = ?, kurun_waktu_akhir = ?, skkaad = ?, is_vital = ?,
                 tgl_akhir_aktif = ?, tgl_akhir_inaktif = ?, status_penyusutan = ?
             WHERE id_berkas = ?'
        );
        $updBerkas->execute([
            $kurunAwal,
            $kurunAkhir,
            $newSkkaad,
            $newIsVital,
            $newTglAktif,
            $newTglInaktif,
            $statusPenyusutan,
            $idBerkas,
        ]);

        if ($shouldRecomputeDates) {
            $this->syncDocsFromBerkasState(
                $db,
                $idBerkas,
                $berkas['id_jra'] !== null ? (int) $berkas['id_jra'] : null,
                $newTglAktif,
                $newTglInaktif,
                (string) $berkas['nasib_akhir'],
                $statusPenyusutan
            );
        }
    }

    /**
     * Transition disposal status. 'musnah' is strictly locked until
     * tgl_akhir_inaktif < todayWita() AND nasib_akhir === 'musnah',
     * and intentionally leaves physical PDF files untouched.
     */
    public function setPenyusutan(int $id, string $newStatus, ?string $catatan = null): bool
    {
        if ($id <= 0) {
            return false;
        }
        $cleanStatus = strtolower(trim($newStatus));
        if (!in_array($cleanStatus, self::STATUS_PENYUSUTAN_LIST, true)) {
            throw new InvalidArgumentException("Status penyusutan '{$newStatus}' tidak valid.");
        }

        return $this->transaction(static function (PDO $db) use ($id, $cleanStatus, $catatan): bool {
            $stmt = $db->prepare('SELECT * FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $berkas = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($berkas)) {
                return false;
            }

            $currentStatus = strtolower(trim((string) ($berkas['status_penyusutan'] ?? '')));
            if ($currentStatus === 'musnah' && $cleanStatus !== 'musnah') {
                throw new InvalidArgumentException(
                    "Status berkas yang sudah 'musnah' bersifat final dan tidak dapat diubah kembali ke '{$cleanStatus}'."
                );
            }

            $idPemindahan = !empty($berkas['id_pemindahan']) ? (int) $berkas['id_pemindahan'] : 0;
            if ($idPemindahan > 0 && $cleanStatus !== 'dipindahkan') {
                $baStmt = $db->prepare('SELECT status FROM arsip_pemindahan WHERE id_pemindahan = ? LIMIT 1 FOR UPDATE');
                $baStmt->execute([$idPemindahan]);
                $baStatus = $baStmt->fetchColumn();
                if ($baStatus !== false && strtolower(trim((string) $baStatus)) === 'disahkan') {
                    throw new InvalidArgumentException(
                        "Berkas sudah terikat pada Berita Acara Pemindahan yang disahkan dan statusnya terkunci pada 'dipindahkan'."
                    );
                }
            }

            if ($cleanStatus === 'musnah') {
                $today = RetentionService::todayWita();
                $nasib = strtolower(trim((string) ($berkas['nasib_akhir'] ?? '')));
                $tglInaktif = $berkas['tgl_akhir_inaktif'] !== null ? trim((string) $berkas['tgl_akhir_inaktif']) : '';
                if ($nasib !== 'musnah') {
                    throw new InvalidArgumentException(
                        "Berkas tidak dapat dimusnahkan karena nasib akhir bukan 'musnah' (saat ini: {$nasib})."
                    );
                }
                if ($tglInaktif === '' || $tglInaktif >= $today) {
                    throw new InvalidArgumentException(
                        'Berkas belum melewati batas masa retensi inaktif sehingga belum dapat dimusnahkan.'
                    );
                }
            }

            if ($cleanStatus === 'permanen') {
                $today = RetentionService::todayWita();
                if ($catatan !== null) {
                    $cleanCatatan = trim($catatan) !== '' ? trim($catatan) : null;
                    $upd = $db->prepare(
                        "UPDATE arsip_berkas
                         SET status_berkas = 'tertutup',
                             tgl_tutup_berkas = COALESCE(tgl_tutup_berkas, ?),
                             tgl_akhir_aktif = NULL,
                             tgl_akhir_inaktif = NULL,
                             nasib_akhir = 'permanen',
                             status_penyusutan = 'permanen',
                             catatan = ?
                         WHERE id_berkas = ?"
                    );
                    $upd->execute([$today, $cleanCatatan, $id]);
                } else {
                    $upd = $db->prepare(
                        "UPDATE arsip_berkas
                         SET status_berkas = 'tertutup',
                             tgl_tutup_berkas = COALESCE(tgl_tutup_berkas, ?),
                             tgl_akhir_aktif = NULL,
                             tgl_akhir_inaktif = NULL,
                             nasib_akhir = 'permanen',
                             status_penyusutan = 'permanen'
                         WHERE id_berkas = ?"
                    );
                    $upd->execute([$today, $id]);
                }

                $syncDocs = $db->prepare(
                    "UPDATE documents
                     SET tgl_retensi = NULL, tgl_retensi_inaktif = NULL, nasib_akhir = 'permanen', status_retensi = 'aktif'
                     WHERE id_berkas = ?"
                );
                $syncDocs->execute([$id]);
                return true;
            }

            if ($catatan !== null) {
                $cleanCatatan = trim($catatan) !== '' ? trim($catatan) : null;
                $upd = $db->prepare('UPDATE arsip_berkas SET status_penyusutan = ?, catatan = ? WHERE id_berkas = ?');
                $upd->execute([$cleanStatus, $cleanCatatan, $id]);
            } else {
                $upd = $db->prepare('UPDATE arsip_berkas SET status_penyusutan = ? WHERE id_berkas = ?');
                $upd->execute([$cleanStatus, $id]);
            }

            $docStatus = in_array($cleanStatus, ['aktif', 'permanen'], true) ? 'aktif' : 'inaktif';
            $syncDocs = $db->prepare('UPDATE documents SET status_retensi = ? WHERE id_berkas = ?');
            $syncDocs->execute([$docStatus, $id]);

            return true;
        });
    }

    /**
     * Guard mutating operations on finalized/locked berkas (musnah, dipindahkan, permanen, or disahkan BA).
     */
    private function assertBerkasMutable(PDO $db, int $idBerkas, string $actionVerb, bool $lockPermanen = false): void
    {
        $stmt = $db->prepare('SELECT status_penyusutan, id_pemindahan FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$idBerkas]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return;
        }
        $status = strtolower(trim((string) ($row['status_penyusutan'] ?? '')));
        if ($status === 'musnah') {
            throw new InvalidArgumentException("Tidak dapat {$actionVerb} berkas berstatus 'musnah' (final).");
        }
        if ($status === 'dipindahkan') {
            throw new InvalidArgumentException("Tidak dapat {$actionVerb} berkas berstatus 'dipindahkan' (BA disahkan).");
        }
        if ($lockPermanen && $status === 'permanen') {
            throw new InvalidArgumentException("Tidak dapat {$actionVerb} berkas berstatus 'permanen'.");
        }
        $idPemindahan = !empty($row['id_pemindahan']) ? (int) $row['id_pemindahan'] : 0;
        if ($idPemindahan > 0) {
            $baStmt = $db->prepare('SELECT status FROM arsip_pemindahan WHERE id_pemindahan = ? LIMIT 1 FOR UPDATE');
            $baStmt->execute([$idPemindahan]);
            $baStatus = $baStmt->fetchColumn();
            if ($baStatus !== false && strtolower(trim((string) $baStatus)) === 'disahkan') {
                throw new InvalidArgumentException(
                    "Tidak dapat {$actionVerb} berkas yang terikat pada Berita Acara Pemindahan yang sudah disahkan."
                );
            }
        }
    }

    /**
     * Permanently unlink physical PDF files for a berkas whose status_penyusutan === 'musnah'
     * and null out documents.file_path while keeping metadata rows as audit trail.
     */
    public function purgeMusnahFiles(int $id): int
    {
        if ($id <= 0) {
            return 0;
        }

        $filesToDelete = $this->transaction(static function (PDO $db) use ($id): array {
            $stmt = $db->prepare('SELECT status_penyusutan FROM arsip_berkas WHERE id_berkas = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $status = $stmt->fetchColumn();
            if ($status === false) {
                return [];
            }
            if (strtolower(trim((string) $status)) !== 'musnah') {
                throw new InvalidArgumentException(
                    "Penghapusan berkas PDF fisik hanya diizinkan untuk berkas berstatus 'musnah'."
                );
            }

            $docStmt = $db->prepare(
                "SELECT id_doc, file_path FROM documents WHERE id_berkas = ? AND file_path IS NOT NULL AND TRIM(file_path) <> '' FOR UPDATE"
            );
            $docStmt->execute([$id]);
            $docs = $docStmt->fetchAll(PDO::FETCH_ASSOC);
            if ($docs === []) {
                return [];
            }

            $upd = $db->prepare('UPDATE documents SET file_path = NULL WHERE id_berkas = ? AND file_path IS NOT NULL');
            $upd->execute([$id]);

            return array_map(static fn (array $r): string => (string) $r['file_path'], $docs);
        });

        $purged = 0;
        foreach ($filesToDelete as $filename) {
            $base = basename(trim($filename));
            if ($base !== '' && $base === trim($filename) && !str_contains($base, '..')) {
                $removedAsli = DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $base);
                $removedSigned1 = DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', 'SIGNED_' . $base);
                $removedSigned2 = DocumentModel::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', $base);
                if ($removedAsli || $removedSigned1 || $removedSigned2) {
                    $purged++;
                }
            }
        }
        return $purged;
    }

    /**
     * @param array<string, mixed> $params
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function searchPaginated(array $params): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($params['per_page'] ?? 10)));
        $offset = ($page - 1) * $perPage;

        [$whereSql, $sqlParams] = $this->buildFilters($params);

        $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM arsip_berkas b' . $whereSql);
        $cntStmt->execute($sqlParams);
        $total = (int) $cntStmt->fetchColumn();

        $orderSql = self::buildOrderSql();
        $sql = 'SELECT ' . self::SELECT_COLS . ' ' . self::FROM_JOINS
            . $whereSql
            . ' ORDER BY ' . $orderSql
            . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($sqlParams);
        $items = array_map([$this, 'normalizeRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * List documents that have not yet been assigned to any arsip_berkas (id_berkas IS NULL).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    /**
     * Lightweight count of unfiled documents matching filters (for alert banners).
     *
     * @param array<string, mixed> $filters
     */
    public function countUnfiledDocs(array $filters = []): int
    {
        $where = ['d.id_berkas IS NULL'];
        $params = [];

        if (!empty($filters['tahun'])) {
            $year = (int) $filters['tahun'];
            if ($year >= 1900 && $year <= 2155) {
                $where[] = 'd.tgl_surat >= ?';
                $where[] = 'd.tgl_surat < ?';
                $params[] = sprintf('%04d-01-01', $year);
                $params[] = sprintf('%04d-01-01', $year + 1);
            }
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM documents d WHERE ' . implode(' AND ', $where));
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listUnfiledDocs(array $filters = []): array
    {
        $where = ['d.id_berkas IS NULL'];
        $params = [];

        if (!empty($filters['tahun'])) {
            $year = (int) $filters['tahun'];
            if ($year >= 1900 && $year <= 2155) {
                $where[] = 'd.tgl_surat >= ?';
                $where[] = 'd.tgl_surat < ?';
                $params[] = sprintf('%04d-01-01', $year);
                $params[] = sprintf('%04d-01-01', $year + 1);
            }
        }

        if (!empty($filters['kategori']) && is_string($filters['kategori'])) {
            $where[] = 'd.kategori = ?';
            $params[] = trim($filters['kategori']);
        }

        $kodeKlas = trim((string) ($filters['kode_klasifikasi'] ?? ($filters['kode_klas'] ?? '')));
        if ($kodeKlas !== '') {
            $where[] = 'UPPER(d.kode_klasifikasi) = UPPER(?)';
            $params[] = $kodeKlas;
        }

        if (!empty($filters['q']) && is_string($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = '(d.nomor_surat LIKE ? OR d.judul LIKE ? OR d.asal_surat LIKE ? OR d.tujuan_surat LIKE ? OR d.kode_klasifikasi LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT d.id_doc, d.id_user, d.id_penomoran, d.id_berkas, d.no_item_arsip,
                       d.judul, d.asal_surat, d.tujuan_surat, d.nomor_surat, d.tgl_surat, d.tgl_terima,
                       d.kategori, d.kode_klasifikasi, d.uraian_informasi, d.jumlah_lembar,
                       d.media_arsip, d.skkaad, d.is_vital, d.id_jra, d.visibility,
                       d.file_path, d.created_at, d.tgl_retensi, d.tgl_retensi_inaktif,
                       d.nasib_akhir, d.status_retensi,
                       u.nama_lengkap AS nama_pengunggah
                FROM documents d
                LEFT JOIN users u ON u.id_user = d.id_user
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY d.tgl_surat DESC, d.id_doc DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $where = [];
        $params = [];

        $tahun = (int) ($filters['tahun_berkas'] ?? ($filters['tahun'] ?? 0));
        if ($tahun >= 1900 && $tahun <= 2155) {
            $where[] = 'b.tahun_berkas = ?';
            $params[] = $tahun;
        }

        $grup = trim((string) ($filters['grup_primer'] ?? ''));
        if ($grup !== '') {
            $where[] = 'UPPER(b.grup_primer) = UPPER(?)';
            $params[] = $grup;
        }

        $kodeKlas = trim((string) ($filters['kode_klasifikasi'] ?? ($filters['kode_klas'] ?? '')));
        if ($kodeKlas !== '') {
            $where[] = 'UPPER(b.kode_klasifikasi) = UPPER(?)';
            $params[] = $kodeKlas;
        }

        if (isset($filters['status_penyusutan'])) {
            $sp = $filters['status_penyusutan'];
            if (is_array($sp) && $sp !== []) {
                $valid = array_values(array_intersect(
                    array_map(static fn (mixed $v): string => strtolower(trim((string) $v)), $sp),
                    self::STATUS_PENYUSUTAN_LIST
                ));
                if ($valid !== []) {
                    $where[] = 'b.status_penyusutan IN (' . implode(',', array_fill(0, count($valid), '?')) . ')';
                    array_push($params, ...$valid);
                }
            } elseif (is_string($sp) && trim($sp) !== '') {
                $val = strtolower(trim($sp));
                if (in_array($val, self::STATUS_PENYUSUTAN_LIST, true)) {
                    $where[] = 'b.status_penyusutan = ?';
                    $params[] = $val;
                }
            }
        }

        if (isset($filters['status_group']) && is_string($filters['status_group'])) {
            $group = strtolower(trim($filters['status_group']));
            $includeMusnah = !empty($filters['include_musnah']);
            if ($group === 'aktif') {
                $where[] = "b.status_penyusutan = 'aktif'";
            } elseif ($group === 'inaktif') {
                $statuses = self::INAKTIF_GROUP_STATUSES;
                if ($includeMusnah) {
                    $statuses[] = 'musnah';
                }
                $where[] = 'b.status_penyusutan IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
                array_push($params, ...$statuses);
            } elseif ($group === 'semua' && !$includeMusnah) {
                $where[] = "b.status_penyusutan <> 'musnah'";
            }
        } elseif (array_key_exists('include_musnah', $filters) && !$filters['include_musnah']) {
            $where[] = "b.status_penyusutan <> 'musnah'";
        }

        if (isset($filters['status_berkas']) && in_array($filters['status_berkas'], ['terbuka', 'tertutup'], true)) {
            $where[] = 'b.status_berkas = ?';
            $params[] = $filters['status_berkas'];
        }

        if (array_key_exists('is_vital', $filters) && $filters['is_vital'] !== '' && $filters['is_vital'] !== null) {
            $where[] = 'b.is_vital = ?';
            $params[] = ((int) $filters['is_vital']) ? 1 : 0;
        }

        if (array_key_exists('is_terjaga', $filters) && $filters['is_terjaga'] !== '' && $filters['is_terjaga'] !== null) {
            $where[] = 'b.is_terjaga = ?';
            $params[] = ((int) $filters['is_terjaga']) ? 1 : 0;
        }

        if (isset($filters['nasib_akhir']) && in_array($filters['nasib_akhir'], MasterJraModel::NASIB_LIST, true)) {
            $where[] = 'b.nasib_akhir = ?';
            $params[] = $filters['nasib_akhir'];
        }

        if (isset($filters['id_pemindahan']) && (int) $filters['id_pemindahan'] > 0) {
            $where[] = 'b.id_pemindahan = ?';
            $params[] = (int) $filters['id_pemindahan'];
        }

        if (!empty($filters['q']) && is_string($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = '(b.judul_berkas LIKE ? OR b.kode_klasifikasi LIKE ? OR b.grup_primer LIKE ? OR b.lokasi_simpan LIKE ? OR b.catatan LIKE ? OR CAST(b.no_berkas AS CHAR) LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        return [$whereSql, $params];
    }

    private static function buildOrderSql(): string
    {
        $quoted = "'" . implode("','", array_keys(self::OFFICIAL_GROUP_ORDER)) . "'";
        return "CASE WHEN FIELD(b.grup_primer, {$quoted}) = 0 THEN 999 ELSE FIELD(b.grup_primer, {$quoted}) END ASC, "
            . 'b.grup_primer ASC, b.tahun_berkas DESC, b.no_berkas ASC';
    }

    private function resolveMaxItemDate(PDO $db, int $idBerkas, string $fallback): string
    {
        $stmt = $db->prepare('SELECT MAX(tgl_surat) FROM documents WHERE id_berkas = ? AND tgl_surat IS NOT NULL');
        $stmt->execute([$idBerkas]);
        $max = $stmt->fetchColumn();
        if (is_string($max) && RetentionService::isValidDate(trim($max))) {
            return trim($max);
        }
        return RetentionService::isValidDate($fallback) ? $fallback : RetentionService::todayWita();
    }

    private function syncDocsFromBerkasState(
        PDO $db,
        int $idBerkas,
        ?int $idJra,
        ?string $tglAkhirAktif,
        ?string $tglAkhirInaktif,
        string $nasibAkhir,
        string $statusPenyusutan
    ): void {
        $statusRetensi = $statusPenyusutan === 'aktif' ? 'aktif' : 'inaktif';
        $stmt = $db->prepare(
            'UPDATE documents
             SET id_jra = ?, tgl_retensi = ?, tgl_retensi_inaktif = ?, nasib_akhir = ?, status_retensi = ?
             WHERE id_berkas = ?'
        );
        $stmt->execute([
            $idJra,
            $tglAkhirAktif,
            $tglAkhirInaktif,
            $nasibAkhir,
            $statusRetensi,
            $idBerkas,
        ]);
    }

    private static function nullableString(mixed $value, ?int $maxLen = null): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }
        return $maxLen !== null ? mb_substr($s, 0, $maxLen, 'UTF-8') : $s;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $row['id_berkas'] = (int) $row['id_berkas'];
        $row['tahun_berkas'] = (int) $row['tahun_berkas'];
        $row['no_berkas'] = (int) $row['no_berkas'];
        $row['id_jra'] = $row['id_jra'] !== null ? (int) $row['id_jra'] : null;
        $row['kurun_waktu_awal'] = (int) $row['kurun_waktu_awal'];
        $row['kurun_waktu_akhir'] = (int) $row['kurun_waktu_akhir'];
        $row['is_vital'] = (int) ($row['is_vital'] ?? 0);
        $row['is_terjaga'] = (int) ($row['is_terjaga'] ?? 0);
        $row['retensi_aktif_tahun'] = (int) ($row['retensi_aktif_tahun'] ?? 0);
        $row['retensi_inaktif_tahun'] = (int) ($row['retensi_inaktif_tahun'] ?? 0);
        $row['id_pemindahan'] = $row['id_pemindahan'] !== null ? (int) $row['id_pemindahan'] : null;
        $row['created_by'] = $row['created_by'] !== null ? (int) $row['created_by'] : null;
        $row['jumlah_item'] = (int) ($row['jumlah_item'] ?? 0);
        $row['total_lembar'] = (int) ($row['total_lembar'] ?? 0);
        $row['file_count'] = (int) ($row['file_count'] ?? 0);
        return $row;
    }
}
