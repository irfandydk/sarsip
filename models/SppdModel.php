<?php
declare(strict_types=1);

/**
 * SppdModel — Read/dashboard query source shared by KeuanganDashboardController & DashboardController.
 * Task 10 extends this class with write/detail methods without duplicating read queries.
 */
require_once __DIR__ . '/concerns/SppdAnalyticsTrait.php';

final class SppdModel extends Model
{
    use SppdAnalyticsTrait;

    public const STATUS_LIST = ['draft', 'aktif', 'selesai', 'batal'];

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    public static function todayWita(): string
    {
        if (!class_exists('DateHelper')) {
            require_once dirname(__DIR__) . '/helpers/DateHelper.php';
        }
        return DateHelper::todayWita();
    }

    public static function currentYearWita(): int
    {
        if (!class_exists('DateHelper')) {
            require_once dirname(__DIR__) . '/helpers/DateHelper.php';
        }
        return DateHelper::currentYearWita();
    }

    public static function currentMonthWita(): int
    {
        $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
        return (int) (new DateTimeImmutable('now', $tz))->format('n');
    }

    /**
     * Resolve display label for report sub-category (e.g. "Sub A — Operasi SAR").
     * Prefers explicit sppd_perjalanan.sub_kategori, falls back to master_akun_mak subkomponen.
     *
     * @param array<string, mixed> $row
     */
    public static function resolveSubKategori(array $row): string
    {
        $explicit = trim((string) ($row['sub_kategori'] ?? ''));
        if ($explicit !== '') {
            return $explicit;
        }
        $kodeSub = strtoupper(trim((string) ($row['mak_kode_subkomponen'] ?? $row['kode_subkomponen'] ?? '')));
        $uraianSub = trim((string) ($row['mak_uraian_subkomponen'] ?? $row['uraian_subkomponen'] ?? ''));
        if ($kodeSub !== '') {
            return $uraianSub !== '' ? "Sub {$kodeSub} — {$uraianSub}" : "Sub {$kodeSub}";
        }
        return 'Umum / Tanpa Sub Kategori';
    }

    public static function resolveModeBiaya(string $kategori, mixed $requested = null): string
    {
        $kat = strtolower(trim($kategori));
        if ($kat === 'operasi_sar') {
            return 'uang_harian';
        }
        if ($kat === 'jaldis_umum') {
            return 'rincian_lengkap';
        }
        $req = $requested === null ? '' : strtolower(trim((string) $requested));
        if ($req === '') {
            return 'rincian_lengkap';
        }
        if (!in_array($req, SPPD_MODE_BIAYA, true)) {
            throw new InvalidArgumentException('Mode biaya tidak valid. Pilih Rincian Lengkap atau Uang Harian Saja.');
        }
        return $req;
    }

    /**
     * Allocate $count sequential independent Nomor SPD values inside an active DB transaction.
     * Format: {PREFIX}-{URUT3}/{KLAS}/{BULAN}/{UNIT}-{TAHUN} (or without /{KLAS} when blank).
     *
     * @return list<string>
     */
    public static function allocateSpdNumbersInTransaction(PDO $db, string $tglBase, int $count): array
    {
        if ($count <= 0) {
            return [];
        }
        $settingsStmt = $db->query('SELECT * FROM app_settings ORDER BY id ASC LIMIT 1 FOR UPDATE');
        $settings = $settingsStmt->fetch();
        if (!is_array($settings)) {
            $settings = [];
        }

        $cleanDate = trim($tglBase);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $cleanDate) !== 1) {
            $cleanDate = self::todayWita();
        }
        $tahun = (int) substr($cleanDate, 0, 4);
        $bulan = max(1, min(12, (int) substr($cleanDate, 5, 2)));
        $bulanRomawi = DateHelper::bulanRomawi($bulan);

        // Overlay konfigurasi format SPD tahun anggaran berkenaan dari master_dipa
        try {
            $dipaStmt = $db->prepare('SELECT spd_kode_prefix, spd_kode_klas, spd_start_urut FROM master_dipa WHERE tahun_anggaran = ? LIMIT 1');
            $dipaStmt->execute([$tahun]);
            $dipaRow = $dipaStmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($dipaRow)) {
                $settings['spd_kode_prefix'] = $dipaRow['spd_kode_prefix'] ?? $settings['spd_kode_prefix'];
                $settings['spd_kode_klas'] = $dipaRow['spd_kode_klas'] ?? $settings['spd_kode_klas'];
                $settings['spd_start_urut'] = $dipaRow['spd_start_urut'] ?? $settings['spd_start_urut'];
            }
        } catch (Throwable) {
            // Fallback ke app_settings legacy
        }

        $prefix = strtoupper(trim((string) ($settings['spd_kode_prefix'] ?? 'SPD')));
        if ($prefix === '') {
            $prefix = 'SPD';
        }
        $kodeKlas = strtoupper(trim((string) ($settings['spd_kode_klas'] ?? '')));
        $unit = strtoupper(trim((string) ($settings['kode_unit_pencipta'] ?? 'SARKDI')));
        if ($unit === '') {
            $unit = 'SARKDI';
        }
        $startUrut = max(1, (int) ($settings['spd_start_urut'] ?? 1));

        $ensureSeq = $db->prepare(
            'INSERT INTO sppd_spd_sequences (tahun, last_urut)
             VALUES (?, 0)
             ON DUPLICATE KEY UPDATE last_urut = last_urut'
        );
        $ensureSeq->execute([$tahun]);

        $seqStmt = $db->prepare('SELECT last_urut FROM sppd_spd_sequences WHERE tahun = ? FOR UPDATE');
        $seqStmt->execute([$tahun]);
        $lastUrut = (int) ($seqStmt->fetchColumn() ?: 0);

        if ($lastUrut <= 0) {
            $prevSeqStmt = $db->prepare('SELECT COUNT(*) FROM sppd_spd_sequences WHERE tahun < ? AND last_urut > 0');
            $prevSeqStmt->execute([$tahun]);
            $hasEarlierYear = ((int) $prevSeqStmt->fetchColumn() > 0);
            $nextStart = $hasEarlierYear ? 1 : $startUrut;
        } else {
            $nextStart = $lastUrut + 1;
        }

        $numbers = [];
        for ($i = 0; $i < $count; $i++) {
            $urut = $nextStart + $i;
            $urut3 = str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
            $numbers[] = $kodeKlas !== ''
                ? sprintf('%s-%s/%s/%s/%s-%d', $prefix, $urut3, $kodeKlas, $bulanRomawi, $unit, $tahun)
                : sprintf('%s-%s/%s/%s-%d', $prefix, $urut3, $bulanRomawi, $unit, $tahun);
        }

        $finalLast = $nextStart + $count - 1;
        $updSeq = $db->prepare('UPDATE sppd_spd_sequences SET last_urut = ? WHERE tahun = ?');
        $updSeq->execute([$finalLast, $tahun]);

        return $numbers;
    }

    /**
     * Execute a write callback under the shared advisory lock with deadlock retry.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    private function runSerializedSeqTransaction(callable $callback): mixed
    {
        $lockKey = 'esar_sppd_seq_lock';
        $lockAcquired = false;
        if (!$this->db->inTransaction()) {
            $lkStmt = $this->db->prepare('SELECT GET_LOCK(?, 15)');
            $lkStmt->execute([$lockKey]);
            $lockAcquired = ((int) $lkStmt->fetchColumn()) === 1;
        }

        try {
            $maxAttempts = 5;
            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                try {
                    return $this->transaction($callback);
                } catch (PDOException $e) {
                    $sqlState = (string) $e->getCode();
                    $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
                    $retryable = ($sqlState === '40001') || $driverCode === 1213 || $driverCode === 1205;
                    if (!$retryable || $attempt >= $maxAttempts) {
                        throw $e;
                    }
                    usleep(random_int(15000, 45000) * $attempt);
                }
            }
            throw new RuntimeException('Gagal memproses transaksi perjalanan dinas secara atomik.');
        } finally {
            if ($lockAcquired) {
                try {
                    $relStmt = $this->db->prepare('SELECT RELEASE_LOCK(?)');
                    $relStmt->execute([$lockKey]);
                } catch (Throwable) {
                    // Best-effort lock release
                }
            }
        }
    }

    public static function normalizeMekanisme(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $v = strtolower(trim((string) $raw));
        if ($v === '') {
            return null;
        }
        if (!in_array($v, SPPD_MEKANISME, true)) {
            throw new InvalidArgumentException('Mekanisme pembayaran tidak valid. Pilih LS Pegawai, LS Bendahara, atau GUP Bendahara.');
        }
        return $v;
    }

    /**
     * Perbarui hanya mekanisme_pembayaran (tetap diizinkan pada SPPD berstatus Selesai
     * tanpa membuka kunci nominal biaya maupun SPTJM).
     */
    public function updateMekanismePembayaran(int $idSppd, ?string $mekanisme): bool
    {
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }
        $clean = self::normalizeMekanisme($mekanisme);

        return $this->transaction(static function (PDO $db) use ($idSppd, $clean): bool {
            $chk = $db->prepare('SELECT id_sppd FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
            $chk->execute([$idSppd]);
            if ($chk->fetchColumn() === false) {
                return false;
            }
            $upd = $db->prepare('UPDATE sppd_perjalanan SET mekanisme_pembayaran = ? WHERE id_sppd = ?');
            $upd->execute([$clean, $idSppd]);
            return true;
        });
    }

    /**
     * Daftar perjalanan dinas terbaru untuk tabel Dokumen Terkini / Dashboard.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentTrips(int $limit = 10): array
    {
        $safeLimit = max(1, min(100, $limit));
        $sql = "SELECT sp.id_sppd, sp.jenis_spd, sp.kategori_kegiatan, sp.mode_biaya, sp.sub_kategori, sp.nomor_spt, sp.nomor_spd,
                       sp.tgl_spt, sp.maksud_perjalanan, sp.tempat_berangkat, sp.tempat_tujuan,
                       sp.tgl_berangkat, sp.tgl_kembali, sp.lama_hari, sp.id_mak,
                       COALESCE(NULLIF(sp.kode_akun_snapshot, ''), m.kode_akun) AS kode_akun,
                       m.kode_mak, m.kode_subkomponen AS mak_kode_subkomponen, m.uraian_subkomponen AS mak_uraian_subkomponen,
                       sp.total_biaya, sp.status, sp.mekanisme_pembayaran, sp.created_at,
                       (SELECT COUNT(*) FROM sppd_peserta ps WHERE ps.id_sppd = sp.id_sppd) AS jumlah_peserta,
                       (SELECT pg.nama_lengkap
                        FROM sppd_peserta ps2
                        INNER JOIN pegawai pg ON pg.id_pegawai = ps2.id_pegawai
                        WHERE ps2.id_sppd = sp.id_sppd AND ps2.peran = 'utama'
                        ORDER BY ps2.urutan ASC
                        LIMIT 1) AS nama_utama
                FROM sppd_perjalanan sp
                LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
                ORDER BY sp.tgl_berangkat DESC, sp.id_sppd DESC
                LIMIT {$safeLimit}";

        $rows = $this->db->query($sql)->fetchAll();
        return array_map([$this, 'hydrateTripRow'], $rows);
    }

    /**
     * Filter daftar perjalanan dinas (dipakai ulang oleh Task 10 & Task 11).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listByFilter(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (isset($filters['tahun']) && $filters['tahun'] !== '') {
            $where[] = 'YEAR(sp.tgl_berangkat) = ?';
            $params[] = $this->validateTahun((int) $filters['tahun']);
        }

        if (isset($filters['bulan']) && $filters['bulan'] !== '') {
            $bulan = (int) $filters['bulan'];
            if ($bulan < 1 || $bulan > 12) {
                throw new InvalidArgumentException('Filter bulan harus berada pada rentang 1–12.');
            }
            $where[] = 'MONTH(sp.tgl_berangkat) = ?';
            $params[] = $bulan;
        }

        if (isset($filters['kategori_kegiatan']) && $filters['kategori_kegiatan'] !== '') {
            $kat = (string) $filters['kategori_kegiatan'];
            if (!in_array($kat, SPPD_KATEGORI, true)) {
                throw new InvalidArgumentException('Filter kategori kegiatan tidak valid.');
            }
            $where[] = 'sp.kategori_kegiatan = ?';
            $params[] = $kat;
        }

        if (isset($filters['jenis_spd']) && $filters['jenis_spd'] !== '') {
            $jenis = (string) $filters['jenis_spd'];
            if (!in_array($jenis, SPPD_JENIS, true)) {
                throw new InvalidArgumentException('Filter jenis SPD tidak valid.');
            }
            $where[] = 'sp.jenis_spd = ?';
            $params[] = $jenis;
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $status = (string) $filters['status'];
            if (!in_array($status, self::STATUS_LIST, true)) {
                throw new InvalidArgumentException('Filter status SPPD tidak valid.');
            }
            $where[] = 'sp.status = ?';
            $params[] = $status;
        }

        if (isset($filters['mekanisme_pembayaran']) && $filters['mekanisme_pembayaran'] !== '') {
            $mek = (string) $filters['mekanisme_pembayaran'];
            if ($mek === '__empty__') {
                $where[] = "(sp.mekanisme_pembayaran IS NULL OR sp.mekanisme_pembayaran = '')";
            } elseif (in_array($mek, SPPD_MEKANISME, true)) {
                $where[] = 'sp.mekanisme_pembayaran = ?';
                $params[] = $mek;
            } else {
                throw new InvalidArgumentException('Filter mekanisme pembayaran tidak valid.');
            }
        }

        if (isset($filters['id_mak']) && (int) $filters['id_mak'] > 0) {
            $where[] = 'sp.id_mak = ?';
            $params[] = (int) $filters['id_mak'];
        }

        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(sp.nomor_spt LIKE ? OR sp.maksud_perjalanan LIKE ? OR sp.tempat_tujuan LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT sp.id_sppd, sp.jenis_spd, sp.kategori_kegiatan, sp.mode_biaya, sp.sub_kategori, sp.id_doc, sp.nomor_spt, sp.nomor_spd,
                       sp.tgl_spt, sp.maksud_perjalanan, sp.tempat_berangkat, sp.tempat_tujuan,
                       sp.tgl_berangkat, sp.tgl_kembali, sp.lama_hari, sp.id_mak,
                       COALESCE(NULLIF(sp.kode_akun_snapshot, ''), m.kode_akun) AS kode_akun,
                       m.kode_mak, m.kode_subkomponen AS mak_kode_subkomponen, m.uraian_subkomponen AS mak_uraian_subkomponen,
                       sp.total_biaya, sp.status, sp.mekanisme_pembayaran, sp.created_at,
                       d.file_path AS doc_file_path, d.signed_file_hash AS doc_signed_file_hash,
                       d.judul AS doc_judul, d.kategori AS doc_kategori,
                       sj.id_sptjm, sj.nomor_sptjm,
                       (SELECT COUNT(*) FROM sppd_peserta ps WHERE ps.id_sppd = sp.id_sppd) AS jumlah_peserta,
                       (SELECT pg.nama_lengkap
                        FROM sppd_peserta ps2
                        INNER JOIN pegawai pg ON pg.id_pegawai = ps2.id_pegawai
                        WHERE ps2.id_sppd = sp.id_sppd AND ps2.peran = 'utama'
                        ORDER BY ps2.urutan ASC
                        LIMIT 1) AS nama_utama
                FROM sppd_perjalanan sp
                LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
                LEFT JOIN documents d ON d.id_doc = sp.id_doc
                LEFT JOIN sppd_sptjm sj ON sj.id_sppd = sp.id_sppd";

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY sp.tgl_berangkat DESC, sp.id_sppd DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateTripRow'], $stmt->fetchAll());
    }

    /**
     * Ambil detail lengkap perjalanan dinas beserta peserta, pejabat, MAK, SBU, dan SPTJM.
     *
     * @return array<string, mixed>|null
     */
    public function findDetail(int $idSppd): ?array
    {
        if ($idSppd <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT sp.*,
                    m.kode_akun AS mak_kode_akun,
                    m.kode_mak AS mak_kode_mak,
                    m.uraian AS mak_uraian,
                    m.kode_subkomponen AS mak_kode_subkomponen,
                    m.uraian_subkomponen AS mak_uraian_subkomponen,
                    m.tahun_anggaran AS mak_tahun_anggaran,
                    m.pagu_anggaran AS mak_pagu_anggaran,
                    sbu.nama_tarif AS sbu_kota_nama,
                    sbu.provinsi AS sbu_kota_provinsi,
                    sbu.kota_tujuan AS sbu_kota_tujuan,
                    pn.nomor_surat AS penomoran_nomor_surat,
                    pn.perihal AS penomoran_perihal,
                    pn.tanggal AS penomoran_tanggal,
                    d.file_path AS doc_file_path,
                    d.signed_file_hash AS doc_signed_file_hash,
                    d.judul AS doc_judul,
                    d.kategori AS doc_kategori,
                    COALESCE(NULLIF(pg_spt.nama_lengkap, ''), pspt.nama_lengkap) AS pejabat_spt_nama,
                    COALESCE(NULLIF(pg_spt.nip, ''), pspt.nip) AS pejabat_spt_nip,
                    COALESCE(NULLIF(pg_spt.pangkat_golongan, ''), pspt.pangkat_golongan) AS pejabat_spt_pangkat,
                    COALESCE(NULLIF(pg_spt.jabatan, ''), pspt.jabatan) AS pejabat_spt_jabatan,
                    pspt.jabatan_pengelola_keuangan AS pejabat_spt_jabatan_keuangan,
                    COALESCE(NULLIF(pg_ppk.nama_lengkap, ''), pppk.nama_lengkap) AS pejabat_ppk_nama,
                    COALESCE(NULLIF(pg_ppk.nip, ''), pppk.nip) AS pejabat_ppk_nip,
                    COALESCE(NULLIF(pg_ppk.pangkat_golongan, ''), pppk.pangkat_golongan) AS pejabat_ppk_pangkat,
                    COALESCE(NULLIF(pg_ppk.jabatan, ''), pppk.jabatan) AS pejabat_ppk_jabatan,
                    pppk.jabatan_pengelola_keuangan AS pejabat_ppk_jabatan_keuangan,
                    COALESCE(NULLIF(pg_bnd.nama_lengkap, ''), pbnd.nama_lengkap) AS pejabat_bendahara_nama,
                    COALESCE(NULLIF(pg_bnd.nip, ''), pbnd.nip) AS pejabat_bendahara_nip,
                    COALESCE(NULLIF(pg_bnd.pangkat_golongan, ''), pbnd.pangkat_golongan) AS pejabat_bendahara_pangkat,
                    COALESCE(NULLIF(pg_bnd.jabatan, ''), pbnd.jabatan) AS pejabat_bendahara_jabatan,
                    pbnd.jabatan_pengelola_keuangan AS pejabat_bendahara_jabatan_keuangan
             FROM sppd_perjalanan sp
             LEFT JOIN master_akun_mak m ON m.id_mak = sp.id_mak
             LEFT JOIN master_sbu sbu ON sbu.id_sbu = sp.id_sbu_kota
             LEFT JOIN penomoran_surat pn ON pn.id_penomoran = sp.id_penomoran
             LEFT JOIN documents d ON d.id_doc = sp.id_doc
             LEFT JOIN pejabat pspt ON pspt.id_pejabat = sp.id_pejabat_spt
             LEFT JOIN pegawai pg_spt ON pg_spt.id_pegawai = pspt.id_pegawai
             LEFT JOIN pejabat pppk ON pppk.id_pejabat = sp.id_pejabat_ppk
             LEFT JOIN pegawai pg_ppk ON pg_ppk.id_pegawai = pppk.id_pegawai
             LEFT JOIN pejabat pbnd ON pbnd.id_pejabat = sp.id_pejabat_bendahara
             LEFT JOIN pegawai pg_bnd ON pg_bnd.id_pegawai = pbnd.id_pegawai
             WHERE sp.id_sppd = ?
             LIMIT 1"
        );
        $stmt->execute([$idSppd]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $pesertaStmt = $this->db->prepare(
            "SELECT ps.*,
                    pg.nama_lengkap,
                    pg.nip,
                    pg.jabatan,
                    pg.unit_kerja,
                    pg.pangkat_golongan,
                    pg.tingkat_biaya,
                    pg.tanggal_lahir,
                    pg.no_rekening AS pegawai_no_rekening,
                    pg.nama_bank AS pegawai_nama_bank,
                    sbu.nama_tarif AS sbu_nama_tarif,
                    sbu.tipe_tarif AS sbu_tipe_tarif
             FROM sppd_peserta ps
             LEFT JOIN pegawai pg ON pg.id_pegawai = ps.id_pegawai
             LEFT JOIN master_sbu sbu ON sbu.id_sbu = ps.id_sbu_tarif
             WHERE ps.id_sppd = ?
             ORDER BY FIELD(ps.peran, 'utama', 'pengikut'), ps.urutan ASC, ps.id_peserta ASC"
        );
        $pesertaStmt->execute([$idSppd]);
        $peserta = [];
        $ikutBiayaCount = 0;
        $namaUtama = null;

        foreach ($pesertaStmt->fetchAll() as $p) {
            $p['id_peserta'] = (int) $p['id_peserta'];
            $p['id_sppd'] = (int) $p['id_sppd'];
            $p['id_pegawai'] = (int) $p['id_pegawai'];
            $p['urutan'] = (int) $p['urutan'];
            $p['ikut_biaya'] = (int) $p['ikut_biaya'];
            $p['id_sbu_tarif'] = $p['id_sbu_tarif'] !== null ? (int) $p['id_sbu_tarif'] : null;
            $p['jumlah_hari'] = (int) $p['jumlah_hari'];
            $p['jumlah_malam'] = (int) $p['jumlah_malam'];
            $p['uang_harian_satuan'] = (float) $p['uang_harian_satuan'];
            $p['uang_harian_total'] = (float) $p['uang_harian_total'];
            $p['penginapan_satuan'] = (float) ($p['penginapan_satuan'] ?? 0);
            $p['biaya_penginapan'] = (float) $p['biaya_penginapan'];
            $p['biaya_transport'] = (float) $p['biaya_transport'];
            $p['biaya_lain'] = (float) $p['biaya_lain'];
            $p['total_biaya'] = (float) $p['total_biaya'];
            $p['tgl_uang_harian'] = isset($p['tgl_uang_harian']) && $p['tgl_uang_harian'] !== null ? (string) $p['tgl_uang_harian'] : null;
            $p['tgl_penginapan'] = isset($p['tgl_penginapan']) && $p['tgl_penginapan'] !== null ? (string) $p['tgl_penginapan'] : null;
            $rawTransJson = isset($p['transport_rincian_json']) && $p['transport_rincian_json'] !== null ? (string) $p['transport_rincian_json'] : null;
            $p['transport_rincian_json'] = ($rawTransJson !== null && trim($rawTransJson) !== '') ? $rawTransJson : null;
            $p['transport_rincian'] = self::decodeTransportRincian($p['transport_rincian_json']);
            if ($p['ikut_biaya'] === 1) {
                $ikutBiayaCount++;
            }
            if ($namaUtama === null && ($p['peran'] ?? '') === 'utama') {
                $namaUtama = (string) ($p['nama_lengkap'] ?? '');
            }
            $peserta[] = $p;
        }

        $sptjmStmt = $this->db->prepare('SELECT * FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
        $sptjmStmt->execute([$idSppd]);
        $sptjmRow = $sptjmStmt->fetch();
        $sptjm = null;
        if (is_array($sptjmRow)) {
            $sptjmRow['id_sptjm'] = (int) $sptjmRow['id_sptjm'];
            $sptjmRow['id_sppd'] = (int) $sptjmRow['id_sppd'];
            $sptjmRow['nomor_urut'] = (int) $sptjmRow['nomor_urut'];
            $sptjmRow['tahun'] = (int) $sptjmRow['tahun'];
            $sptjmRow['jumlah'] = (float) $sptjmRow['jumlah'];
            $sptjmRow['ppn'] = (float) $sptjmRow['ppn'];
            $sptjmRow['pph'] = (float) $sptjmRow['pph'];
            $sptjmRow['terbilang'] = TerbilangHelper::rupiah((float) $sptjmRow['jumlah']);
            $sptjm = $sptjmRow;
        }

        $penomoranUsageCount = 0;
        if ($row['id_penomoran'] !== null && (int) $row['id_penomoran'] > 0) {
            $uStmt = $this->db->prepare(
                'SELECT COUNT(*) FROM sppd_perjalanan WHERE id_penomoran = ? AND id_sppd <> ?'
            );
            $uStmt->execute([(int) $row['id_penomoran'], $idSppd]);
            $penomoranUsageCount = (int) $uStmt->fetchColumn();
        }

        $kat = (string) ($row['kategori_kegiatan'] ?? '');
        $jenis = (string) ($row['jenis_spd'] ?? '');
        $modeBiaya = self::resolveModeBiaya($kat, $row['mode_biaya'] ?? null);
        $status = (string) ($row['status'] ?? 'draft');
        $totalBiaya = (float) ($row['total_biaya'] ?? 0);

        $row['id_sppd'] = (int) $row['id_sppd'];
        $mekRaw = isset($row['mekanisme_pembayaran']) && trim((string) $row['mekanisme_pembayaran']) !== ''
            ? (string) $row['mekanisme_pembayaran']
            : null;
        $row['mekanisme_pembayaran'] = $mekRaw;
        $row['mekanisme_label'] = ($mekRaw !== null && isset(SPPD_MEKANISME_LABELS[$mekRaw]))
            ? SPPD_MEKANISME_LABELS[$mekRaw]
            : 'Belum Ditentukan';
        $row['id_doc'] = isset($row['id_doc']) && $row['id_doc'] !== null ? (int) $row['id_doc'] : null;
        $row['id_penomoran'] = $row['id_penomoran'] !== null ? (int) $row['id_penomoran'] : null;
        $row['id_sbu_kota'] = $row['id_sbu_kota'] !== null ? (int) $row['id_sbu_kota'] : null;
        $row['id_mak'] = $row['id_mak'] !== null ? (int) $row['id_mak'] : null;
        $row['id_pejabat_spt'] = $row['id_pejabat_spt'] !== null ? (int) $row['id_pejabat_spt'] : null;
        $row['id_pejabat_ppk'] = $row['id_pejabat_ppk'] !== null ? (int) $row['id_pejabat_ppk'] : null;
        $row['id_pejabat_bendahara'] = $row['id_pejabat_bendahara'] !== null ? (int) $row['id_pejabat_bendahara'] : null;
        $row['sptjm_penerima'] = isset($row['sptjm_penerima']) && $row['sptjm_penerima'] !== null ? (string) $row['sptjm_penerima'] : null;
        $row['sptjm_uraian'] = isset($row['sptjm_uraian']) && $row['sptjm_uraian'] !== null ? (string) $row['sptjm_uraian'] : null;
        $row['sptjm_ppn'] = (float) ($row['sptjm_ppn'] ?? 0);
        $row['sptjm_pph'] = (float) ($row['sptjm_pph'] ?? 0);
        $row['sptjm_tgl'] = isset($row['sptjm_tgl']) && $row['sptjm_tgl'] !== null && $row['sptjm_tgl'] !== '0000-00-00' ? (string) $row['sptjm_tgl'] : null;
        $row['lama_hari'] = (int) $row['lama_hari'];
        $row['total_biaya'] = $totalBiaya;
        $row['mak_pagu_anggaran'] = $row['mak_pagu_anggaran'] !== null ? (float) $row['mak_pagu_anggaran'] : null;
        $row['mak_tahun_anggaran'] = $row['mak_tahun_anggaran'] !== null ? (int) $row['mak_tahun_anggaran'] : null;
        $row['mode_biaya'] = $modeBiaya;
        $row['mode_biaya_label'] = SPPD_MODE_BIAYA_LABELS[$modeBiaya] ?? $modeBiaya;
        $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
        $row['jenis_label'] = SPPD_JENIS_LABELS[$jenis] ?? $jenis;
        $row['status_label'] = self::STATUS_LABELS[$status] ?? ucfirst($status);
        $row['peserta'] = $peserta;
        $row['jumlah_peserta'] = count($peserta);
        $row['jumlah_peserta_ikut_biaya'] = $ikutBiayaCount;
        $row['nama_utama'] = $namaUtama;
        $row['sptjm'] = $sptjm;
        $row['is_locked'] = ($status === 'selesai' || $sptjm !== null);
        $row['penomoran_usage_count'] = $penomoranUsageCount;
        $row['terbilang'] = TerbilangHelper::rupiah($totalBiaya);

        return $row;
    }

    public function hasSptjm(int $idSppd): bool
    {
        if ($idSppd <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT 1 FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
        $stmt->execute([$idSppd]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Hitung jumlah pemakaian masing-masing id_penomoran pada sppd_perjalanan (info non-blokir).
     *
     * @return array<int, int>
     */
    public function penomoranUsageCounts(?int $excludeSppdId = null): array
    {
        if ($excludeSppdId !== null && $excludeSppdId > 0) {
            $stmt = $this->db->prepare(
                'SELECT id_penomoran, COUNT(*) AS cnt
                 FROM sppd_perjalanan
                 WHERE id_penomoran IS NOT NULL AND id_sppd <> ?
                 GROUP BY id_penomoran'
            );
            $stmt->execute([$excludeSppdId]);
        } else {
            $stmt = $this->db->query(
                'SELECT id_penomoran, COUNT(*) AS cnt
                 FROM sppd_perjalanan
                 WHERE id_penomoran IS NOT NULL
                 GROUP BY id_penomoran'
            );
        }

        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[(int) $r['id_penomoran']] = (int) $r['cnt'];
        }
        return $map;
    }

    /**
     * Hitung jumlah pemakaian masing-masing id_doc pada sppd_perjalanan (info non-blokir).
     *
     * @return array<int, int>
     */
    public function docUsageCounts(?int $excludeSppdId = null): array
    {
        if ($excludeSppdId !== null && $excludeSppdId > 0) {
            $stmt = $this->db->prepare(
                'SELECT id_doc, COUNT(*) AS cnt
                 FROM sppd_perjalanan
                 WHERE id_doc IS NOT NULL AND id_sppd <> ?
                 GROUP BY id_doc'
            );
            $stmt->execute([$excludeSppdId]);
        } else {
            $stmt = $this->db->query(
                'SELECT id_doc, COUNT(*) AS cnt
                 FROM sppd_perjalanan
                 WHERE id_doc IS NOT NULL
                 GROUP BY id_doc'
            );
        }

        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[(int) $r['id_doc']] = (int) $r['cnt'];
        }
        return $map;
    }

    /**
     * Perbarui parameter pra-SPTJM pada perjalanan dinas yang belum terkunci (draft/aktif/batal).
     * Menolak perubahan bila status === 'selesai' atau baris sppd_sptjm sudah terbit (403).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateSptjmDraft(int $idSppd, array $data): array
    {
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }

        return $this->transaction(function (PDO $db) use ($idSppd, $data): array {
            $stmt = $db->prepare(
                'SELECT id_sppd, status, sptjm_penerima, sptjm_uraian, sptjm_ppn, sptjm_pph, sptjm_tgl
                 FROM sppd_perjalanan
                 WHERE id_sppd = ?
                 FOR UPDATE'
            );
            $stmt->execute([$idSppd]);
            $existing = $stmt->fetch();
            if (!is_array($existing)) {
                throw new InvalidArgumentException('Data perjalanan dinas tidak ditemukan.');
            }

            $lockStmt = $db->prepare('SELECT id_sptjm FROM sppd_sptjm WHERE id_sppd = ? FOR UPDATE');
            $lockStmt->execute([$idSppd]);
            $isLocked = ((string) ($existing['status'] ?? 'draft') === 'selesai') || ($lockStmt->fetchColumn() !== false);
            if ($isLocked) {
                throw new RuntimeException(
                    'Perjalanan dinas sudah terkunci karena status Selesai / SPTJM telah diterbitkan. Hanya Administrator yang dapat mengubah data ini.',
                    403
                );
            }

            $penerima = array_key_exists('sptjm_penerima', $data)
                ? self::nullableTrimmed($data['sptjm_penerima'], 255)
                : ($existing['sptjm_penerima'] !== null ? (string) $existing['sptjm_penerima'] : null);
            $uraian = array_key_exists('sptjm_uraian', $data)
                ? self::nullableTrimmed($data['sptjm_uraian'])
                : ($existing['sptjm_uraian'] !== null ? (string) $existing['sptjm_uraian'] : null);
            $ppn = array_key_exists('sptjm_ppn', $data)
                ? MasterMakModel::parseMoney($data['sptjm_ppn'], 'PPN SPTJM')
                : (float) ($existing['sptjm_ppn'] ?? 0);
            $pph = array_key_exists('sptjm_pph', $data)
                ? MasterMakModel::parseMoney($data['sptjm_pph'], 'PPh SPTJM')
                : (float) ($existing['sptjm_pph'] ?? 0);

            $tgl = $existing['sptjm_tgl'] !== null && $existing['sptjm_tgl'] !== '0000-00-00'
                ? (string) $existing['sptjm_tgl']
                : null;
            if (array_key_exists('sptjm_tgl', $data)) {
                $rawTgl = trim((string) ($data['sptjm_tgl'] ?? ''));
                $tgl = $rawTgl !== '' ? $this->validateDateYmd($rawTgl) : null;
            }

            $upd = $db->prepare(
                'UPDATE sppd_perjalanan
                 SET sptjm_penerima = ?, sptjm_uraian = ?, sptjm_ppn = ?, sptjm_pph = ?, sptjm_tgl = ?
                 WHERE id_sppd = ?'
            );
            $upd->execute([$penerima, $uraian, $ppn, $pph, $tgl, $idSppd]);

            return [
                'id_sppd' => $idSppd,
                'sptjm_penerima' => $penerima,
                'sptjm_uraian' => $uraian,
                'sptjm_ppn' => $ppn,
                'sptjm_pph' => $pph,
                'sptjm_tgl' => $tgl,
            ];
        });
    }

    /**
     * Simpan (insert/update) perjalanan dinas beserta seluruh peserta dalam 1 transaksi atomik.
     * - Menghitung ulang lama_hari inklusif dan seluruh biaya peserta di server (mengabaikan total_biaya klien).
     * - Menolak nominal negatif pada seluruh kolom biaya, rute transportasi, penginapan satuan, dan kuantitas hari/malam.
     * - Menolkan dan mengecualikan peserta dengan ikut_biaya = 0 dari total_biaya.
     * - Menolak perubahan saat status='selesai' atau pasca-SPTJM untuk non-administrator (RuntimeException code 403).
     * - Saat disimpan dengan status='selesai', otomatis memanggil SptjmModel::issueInTransaction() dalam transaksi yang sama.
     * - Override administrator TIDAK mengubah atau mendaur ulang sppd_sptjm.
     *
     * @param array<string, mixed> $trip
     * @param array<int, array<string, mixed>> $pesertaRows
     */
    public function saveWithPeserta(
        array $trip,
        array $pesertaRows,
        int $userId,
        bool $isAdminOverride = false,
        bool $restrictDocVisibility = false
    ): int {
        $existingId = isset($trip['id_sppd']) && (int) $trip['id_sppd'] > 0 ? (int) $trip['id_sppd'] : 0;

        $jenisSpd = strtolower(trim((string) ($trip['jenis_spd'] ?? '')));
        if (!in_array($jenisSpd, SPPD_JENIS, true)) {
            throw new InvalidArgumentException('Jenis SPD harus mandiri atau kolektif.');
        }

        $kategori = strtolower(trim((string) ($trip['kategori_kegiatan'] ?? '')));
        if (!in_array($kategori, SPPD_KATEGORI, true)) {
            throw new InvalidArgumentException('Kategori kegiatan tidak valid.');
        }
        $hasModeBiaya = array_key_exists('mode_biaya', $trip) && trim((string) ($trip['mode_biaya'] ?? '')) !== '';
        $modeBiayaInput = $hasModeBiaya ? self::resolveModeBiaya($kategori, $trip['mode_biaya']) : null;

        $tglSpt = $this->validateDateYmd((string) ($trip['tgl_spt'] ?? ''));
        $tglBerangkat = $this->validateDateYmd((string) ($trip['tgl_berangkat'] ?? ''));
        $tglKembali = $this->validateDateYmd((string) ($trip['tgl_kembali'] ?? ''));
        $lamaHari = DateHelper::lamaHariInklusif($tglBerangkat, $tglKembali);
        if ($lamaHari <= 0) {
            throw new InvalidArgumentException('Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.');
        }

        $rawTglDikeluarkan = trim((string) ($trip['tgl_dikeluarkan'] ?? ''));
        $tglDikeluarkan = $rawTglDikeluarkan !== '' ? $this->validateDateYmd($rawTglDikeluarkan) : $tglSpt;

        $maksud = trim((string) ($trip['maksud_perjalanan'] ?? ''));
        if ($maksud === '') {
            throw new InvalidArgumentException('Maksud perjalanan dinas wajib diisi.');
        }

        $nomorSpd = self::nullableTrimmed($trip['nomor_spd'] ?? null, 120);
        $hasSubKategori = array_key_exists('sub_kategori', $trip);
        $subKategoriInput = $hasSubKategori ? self::nullableTrimmed($trip['sub_kategori'], 150) : null;
        $hasDasarSpt = array_key_exists('dasar_spt', $trip);
        $dasarSptInput = $hasDasarSpt ? self::nullableTrimmed($trip['dasar_spt']) : null;
        $hasTembusanSpt = array_key_exists('tembusan_spt', $trip);
        $tembusanSptInput = $hasTembusanSpt ? self::nullableTrimmed($trip['tembusan_spt']) : null;
        $lembarKe = self::nullableTrimmed($trip['lembar_ke'] ?? null, 30);
        $kodeNo = self::nullableTrimmed($trip['kode_no'] ?? null, 50);
        $alatAngkutan = self::nullableTrimmed($trip['alat_angkutan'] ?? null, 120);
        $tempatBerangkat = self::nullableTrimmed($trip['tempat_berangkat'] ?? null, 120);
        $tempatTujuan = self::nullableTrimmed($trip['tempat_tujuan'] ?? null, 150);
        $keteranganLain = self::nullableTrimmed($trip['keterangan_lain'] ?? null);

        $hasIdDoc = array_key_exists('id_doc', $trip);
        $idDocInput = isset($trip['id_doc']) && (int) $trip['id_doc'] > 0 ? (int) $trip['id_doc'] : null;
        $idPenomoran = isset($trip['id_penomoran']) && (int) $trip['id_penomoran'] > 0 ? (int) $trip['id_penomoran'] : null;
        $idSbuKota = isset($trip['id_sbu_kota']) && (int) $trip['id_sbu_kota'] > 0 ? (int) $trip['id_sbu_kota'] : null;
        $idMak = isset($trip['id_mak']) && (int) $trip['id_mak'] > 0 ? (int) $trip['id_mak'] : null;
        $hasIdPejabatSpt = array_key_exists('id_pejabat_spt', $trip);
        $idPejabatSptInput = ($hasIdPejabatSpt && isset($trip['id_pejabat_spt']) && (int) $trip['id_pejabat_spt'] > 0)
            ? (int) $trip['id_pejabat_spt']
            : null;
        $idPejabatPpk = isset($trip['id_pejabat_ppk']) && (int) $trip['id_pejabat_ppk'] > 0 ? (int) $trip['id_pejabat_ppk'] : null;
        $idPejabatBendahara = isset($trip['id_pejabat_bendahara']) && (int) $trip['id_pejabat_bendahara'] > 0 ? (int) $trip['id_pejabat_bendahara'] : null;

        $hasSptjmPenerima = array_key_exists('sptjm_penerima', $trip);
        $sptjmPenerimaInput = $hasSptjmPenerima ? self::nullableTrimmed($trip['sptjm_penerima'], 255) : null;
        $hasSptjmUraian = array_key_exists('sptjm_uraian', $trip);
        $sptjmUraianInput = $hasSptjmUraian ? self::nullableTrimmed($trip['sptjm_uraian']) : null;
        $hasSptjmPpn = array_key_exists('sptjm_ppn', $trip);
        $sptjmPpnInput = $hasSptjmPpn ? MasterMakModel::parseMoney($trip['sptjm_ppn'], 'PPN SPTJM') : 0.0;
        $hasSptjmPph = array_key_exists('sptjm_pph', $trip);
        $sptjmPphInput = $hasSptjmPph ? MasterMakModel::parseMoney($trip['sptjm_pph'], 'PPh SPTJM') : 0.0;
        $hasSptjmTgl = array_key_exists('sptjm_tgl', $trip);
        $sptjmTglInput = null;
        if ($hasSptjmTgl) {
            $rawSptjmTgl = trim((string) ($trip['sptjm_tgl'] ?? ''));
            $sptjmTglInput = $rawSptjmTgl !== '' ? $this->validateDateYmd($rawSptjmTgl) : null;
        }

        $requestedStatus = isset($trip['status']) && trim((string) $trip['status']) !== ''
            ? strtolower(trim((string) $trip['status']))
            : null;
        if ($requestedStatus !== null && !in_array($requestedStatus, self::STATUS_LIST, true)) {
            throw new InvalidArgumentException('Status perjalanan dinas tidak valid.');
        }

        $hasMekanisme = array_key_exists('mekanisme_pembayaran', $trip);
        $mekanismeInput = $hasMekanisme ? self::normalizeMekanisme($trip['mekanisme_pembayaran']) : null;

        if ($pesertaRows === []) {
            throw new InvalidArgumentException('Minimal 1 pegawai peserta wajib ditambahkan.');
        }

        return $this->runSerializedSeqTransaction(function (PDO $db) use (
            $existingId,
            $isAdminOverride,
            $restrictDocVisibility,
            $jenisSpd,
            $kategori,
            $hasModeBiaya,
            $modeBiayaInput,
            $hasSubKategori,
            $subKategoriInput,
            $hasIdDoc,
            $idDocInput,
            $idPenomoran,
            $trip,
            $nomorSpd,
            $tglSpt,
            $hasDasarSpt,
            $dasarSptInput,
            $hasTembusanSpt,
            $tembusanSptInput,
            $lembarKe,
            $kodeNo,
            $maksud,
            $alatAngkutan,
            $tempatBerangkat,
            $tempatTujuan,
            $idSbuKota,
            $tglBerangkat,
            $tglKembali,
            $lamaHari,
            $tglDikeluarkan,
            $idMak,
            $hasIdPejabatSpt,
            $idPejabatSptInput,
            $idPejabatPpk,
            $idPejabatBendahara,
            $keteranganLain,
            $hasSptjmPenerima,
            $sptjmPenerimaInput,
            $hasSptjmUraian,
            $sptjmUraianInput,
            $hasSptjmPpn,
            $sptjmPpnInput,
            $hasSptjmPph,
            $sptjmPphInput,
            $hasSptjmTgl,
            $sptjmTglInput,
            $requestedStatus,
            $hasMekanisme,
            $mekanismeInput,
            $pesertaRows,
            $userId
        ): int {
            // Serialize global sequence root FIRST before locking sppd_perjalanan to avoid AB-BA deadlocks
            $db->query('SELECT id FROM app_settings ORDER BY id ASC LIMIT 1 FOR UPDATE')->fetch();

            $status = $requestedStatus ?? 'draft';
            $mekanisme = $mekanismeInput;
            $existingIdDoc = null;
            $existingIdPejabatSpt = null;
            $existingSubKategori = null;
            $existingJenis = $jenisSpd;
            $existingMode = self::resolveModeBiaya($kategori, $modeBiayaInput);
            $existingNomorSpd = null;
            $existingPesertaByPeg = [];
            $modeBiaya = $existingMode;
            $effectiveNomorSpd = $nomorSpd;
            $subKategori = $subKategoriInput;
            $idDoc = $idDocInput;
            $dasarSpt = $dasarSptInput;
            $tembusanSpt = $tembusanSptInput;
            $idPejabatSpt = $idPejabatSptInput;
            $sptjmPenerima = $sptjmPenerimaInput;
            $sptjmUraian = $sptjmUraianInput;
            $sptjmPpn = $sptjmPpnInput;
            $sptjmPph = $sptjmPphInput;
            $sptjmTgl = $sptjmTglInput;

            if ($existingId > 0) {
                $chkStmt = $db->prepare(
                    'SELECT id_sppd, jenis_spd, kategori_kegiatan, mode_biaya, nomor_spd, status, mekanisme_pembayaran,
                            sub_kategori, id_doc, dasar_spt, tembusan_spt, id_pejabat_spt,
                            sptjm_penerima, sptjm_uraian, sptjm_ppn, sptjm_pph, sptjm_tgl
                     FROM sppd_perjalanan
                     WHERE id_sppd = ?
                     FOR UPDATE'
                );
                $chkStmt->execute([$existingId]);
                $existingRow = $chkStmt->fetch();
                if (!is_array($existingRow)) {
                    throw new InvalidArgumentException('Data perjalanan dinas tidak ditemukan.');
                }

                $lockStmt = $db->prepare('SELECT id_sptjm FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
                $lockStmt->execute([$existingId]);
                $isLocked = ((string) ($existingRow['status'] ?? 'draft') === 'selesai') || ($lockStmt->fetchColumn() !== false);
                if ($isLocked && !$isAdminOverride) {
                    throw new RuntimeException(
                        'Perjalanan dinas sudah terkunci karena status Selesai / SPTJM telah diterbitkan. Hanya Administrator yang dapat mengubah data ini.',
                        403
                    );
                }

                $existingJenis = (string) ($existingRow['jenis_spd'] ?? $jenisSpd);
                $existingMode = self::resolveModeBiaya(
                    (string) ($existingRow['kategori_kegiatan'] ?? $kategori),
                    $existingRow['mode_biaya'] ?? null
                );
                $existingNomorSpd = self::nullableTrimmed($existingRow['nomor_spd'] ?? null, 120);
                if ($hasModeBiaya) {
                    $modeBiaya = self::resolveModeBiaya($kategori, $modeBiayaInput);
                } else {
                    $modeBiaya = self::resolveModeBiaya($kategori, $existingRow['mode_biaya'] ?? null);
                }
                if ($effectiveNomorSpd === null && $existingNomorSpd !== null) {
                    $effectiveNomorSpd = $existingNomorSpd;
                }

                $oldPesStmt = $db->prepare(
                    'SELECT id_peserta, id_pegawai, nomor_spd_peserta
                     FROM sppd_peserta
                     WHERE id_sppd = ?
                     FOR UPDATE'
                );
                $oldPesStmt->execute([$existingId]);
                foreach ($oldPesStmt->fetchAll() as $op) {
                    $existingPesertaByPeg[(int) $op['id_pegawai']] = [
                        'id_peserta' => (int) $op['id_peserta'],
                        'nomor_spd_peserta' => self::nullableTrimmed($op['nomor_spd_peserta'] ?? null, 120),
                    ];
                }

                if ($requestedStatus === null) {
                    $status = (string) ($existingRow['status'] ?? 'draft');
                }
                if (!$hasMekanisme) {
                    $rawMek = $existingRow['mekanisme_pembayaran'] ?? null;
                    $mekanisme = ($rawMek !== null && trim((string) $rawMek) !== '') ? (string) $rawMek : null;
                }
                $existingIdDoc = $existingRow['id_doc'] !== null ? (int) $existingRow['id_doc'] : null;
                $existingIdPejabatSpt = $existingRow['id_pejabat_spt'] !== null ? (int) $existingRow['id_pejabat_spt'] : null;
                $existingSubKategori = $existingRow['sub_kategori'] !== null ? (string) $existingRow['sub_kategori'] : null;
                if (!$hasSubKategori) {
                    $subKategori = $existingSubKategori;
                }
                if (!$hasIdDoc) {
                    $idDoc = $existingIdDoc;
                }
                if (!$hasDasarSpt) {
                    $dasarSpt = $existingRow['dasar_spt'] !== null ? (string) $existingRow['dasar_spt'] : null;
                }
                if (!$hasTembusanSpt) {
                    $tembusanSpt = $existingRow['tembusan_spt'] !== null ? (string) $existingRow['tembusan_spt'] : null;
                }
                if (!$hasIdPejabatSpt) {
                    $idPejabatSpt = $existingIdPejabatSpt;
                }
                if (!$hasSptjmPenerima) {
                    $sptjmPenerima = $existingRow['sptjm_penerima'] !== null ? (string) $existingRow['sptjm_penerima'] : null;
                }
                if (!$hasSptjmUraian) {
                    $sptjmUraian = $existingRow['sptjm_uraian'] !== null ? (string) $existingRow['sptjm_uraian'] : null;
                }
                if (!$hasSptjmPpn) {
                    $sptjmPpn = (float) ($existingRow['sptjm_ppn'] ?? 0);
                }
                if (!$hasSptjmPph) {
                    $sptjmPph = (float) ($existingRow['sptjm_pph'] ?? 0);
                }
                if (!$hasSptjmTgl) {
                    $rawExistingTgl = $existingRow['sptjm_tgl'] ?? null;
                    $sptjmTgl = ($rawExistingTgl !== null && $rawExistingTgl !== '0000-00-00') ? (string) $rawExistingTgl : null;
                }
            }

            // Validate optional Arsip Surat (documents) link
            $nomorSpt = trim((string) ($trip['nomor_spt'] ?? ''));
            if ($idDoc !== null) {
                $docStmt = $db->prepare('SELECT id_doc, nomor_surat, kategori, visibility, skkaad FROM documents WHERE id_doc = ? LIMIT 1');
                $docStmt->execute([$idDoc]);
                $docRow = $docStmt->fetch();
                if (!is_array($docRow)) {
                    throw new InvalidArgumentException('Dokumen arsip yang dipilih tidak ditemukan.');
                }
                if (strtolower(trim((string) ($docRow['kategori'] ?? ''))) === 'surat masuk' && $idDoc !== $existingIdDoc) {
                    throw new InvalidArgumentException('Surat Masuk tidak dapat ditautkan sebagai dasar perjalanan dinas.');
                }
                if ($restrictDocVisibility && $idDoc !== $existingIdDoc) {
                    $skkaad = strtolower(trim((string) ($docRow['skkaad'] ?? 'Biasa')));
                    if (in_array($skkaad, ['rahasia', 'sangat rahasia'], true)) {
                        throw new RuntimeException(
                            'Anda tidak berwenang menautkan dokumen arsip berklasifikasi Rahasia atau Sangat Rahasia.',
                            403
                        );
                    }
                    $isPublic = strtolower(trim((string) ($docRow['visibility'] ?? 'private'))) === 'public';
                    $isSp = strtolower(trim((string) ($docRow['kategori'] ?? ''))) === 'surat perintah';
                    if (!$isPublic && !$isSp) {
                        throw new RuntimeException(
                            'Anda tidak berwenang menautkan dokumen arsip privat selain kategori Surat Perintah.',
                            403
                        );
                    }
                }
                if ($nomorSpt === '') {
                    $nomorSpt = trim((string) ($docRow['nomor_surat'] ?? ''));
                }
            }

            // Validate optional penomoran_surat link (reuse across trips is non-blocking)
            if ($idPenomoran !== null) {
                $pnStmt = $db->prepare('SELECT id_penomoran, nomor_surat, kategori FROM penomoran_surat WHERE id_penomoran = ? LIMIT 1');
                $pnStmt->execute([$idPenomoran]);
                $pnRow = $pnStmt->fetch();
                if (!is_array($pnRow)) {
                    throw new InvalidArgumentException('Nomor surat yang dipilih tidak ditemukan di Penomoran Surat.');
                }
                if (strtolower(trim((string) ($pnRow['kategori'] ?? ''))) === 'surat masuk') {
                    throw new InvalidArgumentException('Surat Masuk tidak dapat digunakan sebagai Nomor SPT perjalanan dinas.');
                }
                if ($nomorSpt === '') {
                    $nomorSpt = trim((string) ($pnRow['nomor_surat'] ?? ''));
                }
            }

            if ($nomorSpt === '' || mb_strlen($nomorSpt) > 120) {
                throw new InvalidArgumentException('Nomor SPT wajib diisi (maksimal 120 karakter).');
            }

            // Validate optional SBU kota
            if ($idSbuKota !== null) {
                $sbuChk = $db->prepare('SELECT id_sbu FROM master_sbu WHERE id_sbu = ? LIMIT 1');
                $sbuChk->execute([$idSbuKota]);
                if ($sbuChk->fetchColumn() === false) {
                    throw new InvalidArgumentException('Tarif SBU kota tujuan tidak ditemukan.');
                }
            }

            // Validate optional MAK & capture snapshot (+ derive sub_kategori if empty)
            $kodeAkunSnapshot = null;
            if ($idMak !== null) {
                $makStmt = $db->prepare('SELECT id_mak, kode_akun, kode_mak, tahun_anggaran, is_active, is_blokir, kode_subkomponen, uraian_subkomponen FROM master_akun_mak WHERE id_mak = ? LIMIT 1');
                $makStmt->execute([$idMak]);
                $makRow = $makStmt->fetch();
                if (!is_array($makRow)) {
                    throw new InvalidArgumentException('Akun/MAK yang dipilih tidak ditemukan.');
                }
                $keepLegacyMak = ($existingId > 0 && isset($existingRow['id_mak']) && (int) $existingRow['id_mak'] === $idMak);
                if (!$keepLegacyMak) {
                    if ((int) ($makRow['is_active'] ?? 1) !== 1) {
                        throw new InvalidArgumentException('Akun/MAK yang dipilih sedang tidak aktif.');
                    }
                    if ((int) ($makRow['is_blokir'] ?? 0) === 1) {
                        throw new InvalidArgumentException('Akun/MAK yang dipilih sedang diblokir pada DIPA.');
                    }
                    if (!MasterMakModel::isPerjalananDinasKode((string) ($makRow['kode_mak'] ?? ''))) {
                        throw new InvalidArgumentException('Perjalanan dinas hanya dapat menggunakan akun belanja perjalanan dinas (awalan 5241).');
                    }
                }
                $kodeAkunSnapshot = (string) ($makRow['kode_akun'] ?? '');
                if ($subKategori === null) {
                    $kodeSub = strtoupper(trim((string) ($makRow['kode_subkomponen'] ?? '')));
                    $uraianSub = trim((string) ($makRow['uraian_subkomponen'] ?? ''));
                    if ($kodeSub !== '') {
                        $derivedSub = $uraianSub !== '' ? "Sub {$kodeSub} — {$uraianSub}" : "Sub {$kodeSub}";
                        $subKategori = mb_substr($derivedSub, 0, 150);
                    }
                }
            }

            // Validate optional pejabat IDs
            foreach (['Pejabat SPT' => $idPejabatSpt, 'PPK' => $idPejabatPpk, 'Bendahara' => $idPejabatBendahara] as $label => $pid) {
                if ($pid !== null) {
                    if ($label === 'Pejabat SPT' && !$hasIdPejabatSpt && $pid === $existingIdPejabatSpt) {
                        continue;
                    }
                    $pjChk = $db->prepare('SELECT id_pejabat FROM pejabat WHERE id_pejabat = ? LIMIT 1');
                    $pjChk->execute([$pid]);
                    if ($pjChk->fetchColumn() === false) {
                        throw new InvalidArgumentException("{$label} yang dipilih tidak ditemukan.");
                    }
                }
            }

            // Validate & calculate all participants server-side (ignore any client-sent totals)
            $normalizedPeserta = $this->normalizeAndCalculatePeserta($db, $jenisSpd, $kategori, $modeBiaya, $lamaHari, $pesertaRows);
            $tripTotalBiaya = 0.0;
            foreach ($normalizedPeserta as $np) {
                $tripTotalBiaya = round($tripTotalBiaya + (float) $np['total_biaya'], 0);
            }

            // Auto-assign independent sequential Nomor SPD when blank
            if ($jenisSpd === 'kolektif') {
                if ($effectiveNomorSpd === null) {
                    $alloc = self::allocateSpdNumbersInTransaction($db, $tglDikeluarkan, 1);
                    $effectiveNomorSpd = $alloc[0] ?? null;
                }
            } else {
                // Preserve existing per-peserta SPD numbers for unchanged employees
                foreach ($normalizedPeserta as $idx => $np) {
                    $pegId = (int) $np['id_pegawai'];
                    if ($np['nomor_spd_peserta'] === null && isset($existingPesertaByPeg[$pegId])) {
                        $normalizedPeserta[$idx]['nomor_spd_peserta'] = $existingPesertaByPeg[$pegId]['nomor_spd_peserta'];
                    }
                }
                if (
                    $effectiveNomorSpd !== null
                    && count($normalizedPeserta) === 1
                    && $normalizedPeserta[0]['nomor_spd_peserta'] === null
                ) {
                    $normalizedPeserta[0]['nomor_spd_peserta'] = $effectiveNomorSpd;
                } else {
                    $needIdx = [];
                    foreach ($normalizedPeserta as $idx => $np) {
                        if ($np['nomor_spd_peserta'] === null) {
                            $needIdx[] = $idx;
                        }
                    }
                    if ($needIdx !== []) {
                        $alloc = self::allocateSpdNumbersInTransaction($db, $tglDikeluarkan, count($needIdx));
                        foreach ($needIdx as $k => $pIdx) {
                            $normalizedPeserta[$pIdx]['nomor_spd_peserta'] = $alloc[$k] ?? null;
                        }
                    }
                }
                if ($effectiveNomorSpd === null && isset($normalizedPeserta[0]['nomor_spd_peserta'])) {
                    $effectiveNomorSpd = $normalizedPeserta[0]['nomor_spd_peserta'];
                }
            }

            if ($existingId > 0) {
                $upd = $db->prepare(
                    'UPDATE sppd_perjalanan SET
                        jenis_spd = ?, kategori_kegiatan = ?, mode_biaya = ?, sub_kategori = ?, id_doc = ?, id_penomoran = ?, nomor_spt = ?, nomor_spd = ?,
                        tgl_spt = ?, dasar_spt = ?, tembusan_spt = ?, lembar_ke = ?, kode_no = ?,
                        maksud_perjalanan = ?, alat_angkutan = ?, tempat_berangkat = ?, tempat_tujuan = ?,
                        id_sbu_kota = ?, tgl_berangkat = ?, tgl_kembali = ?, lama_hari = ?, tgl_dikeluarkan = ?,
                        id_mak = ?, kode_akun_snapshot = ?, id_pejabat_spt = ?, id_pejabat_ppk = ?,
                        id_pejabat_bendahara = ?, keterangan_lain = ?, total_biaya = ?, status = ?, mekanisme_pembayaran = ?,
                        sptjm_penerima = ?, sptjm_uraian = ?, sptjm_ppn = ?, sptjm_pph = ?, sptjm_tgl = ?
                     WHERE id_sppd = ?'
                );
                $upd->execute([
                    $jenisSpd, $kategori, $modeBiaya, $subKategori, $idDoc, $idPenomoran, $nomorSpt, $effectiveNomorSpd,
                    $tglSpt, $dasarSpt, $tembusanSpt, $lembarKe, $kodeNo,
                    $maksud, $alatAngkutan, $tempatBerangkat, $tempatTujuan,
                    $idSbuKota, $tglBerangkat, $tglKembali, $lamaHari, $tglDikeluarkan,
                    $idMak, $kodeAkunSnapshot, $idPejabatSpt, $idPejabatPpk,
                    $idPejabatBendahara, $keteranganLain, $tripTotalBiaya, $status, $mekanisme,
                    $sptjmPenerima, $sptjmUraian, $sptjmPpn, $sptjmPph, $sptjmTgl,
                    $existingId,
                ]);
                $idSppd = $existingId;
            } else {
                $ins = $db->prepare(
                    'INSERT INTO sppd_perjalanan (
                        jenis_spd, kategori_kegiatan, mode_biaya, sub_kategori, id_doc, id_penomoran, nomor_spt, nomor_spd,
                        tgl_spt, dasar_spt, tembusan_spt, lembar_ke, kode_no,
                        maksud_perjalanan, alat_angkutan, tempat_berangkat, tempat_tujuan,
                        id_sbu_kota, tgl_berangkat, tgl_kembali, lama_hari, tgl_dikeluarkan,
                        id_mak, kode_akun_snapshot, id_pejabat_spt, id_pejabat_ppk,
                        id_pejabat_bendahara, keterangan_lain, total_biaya, status, mekanisme_pembayaran,
                        sptjm_penerima, sptjm_uraian, sptjm_ppn, sptjm_pph, sptjm_tgl, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $jenisSpd, $kategori, $modeBiaya, $subKategori, $idDoc, $idPenomoran, $nomorSpt, $effectiveNomorSpd,
                    $tglSpt, $dasarSpt, $tembusanSpt, $lembarKe, $kodeNo,
                    $maksud, $alatAngkutan, $tempatBerangkat, $tempatTujuan,
                    $idSbuKota, $tglBerangkat, $tglKembali, $lamaHari, $tglDikeluarkan,
                    $idMak, $kodeAkunSnapshot, $idPejabatSpt, $idPejabatPpk,
                    $idPejabatBendahara, $keteranganLain, $tripTotalBiaya, $status, $mekanisme,
                    $sptjmPenerima, $sptjmUraian, $sptjmPpn, $sptjmPph, $sptjmTgl,
                    $userId > 0 ? $userId : null,
                ]);
                $idSppd = (int) $db->lastInsertId();
            }

            // Upsert sppd_peserta in place by (id_sppd, id_pegawai) to preserve id_peserta & Word-Canvas drafts
            $updPeserta = $db->prepare(
                'UPDATE sppd_peserta SET
                    peran = ?, urutan = ?, nomor_spd_peserta = ?, ikut_biaya = ?,
                    id_sbu_tarif = ?, jumlah_hari = ?, jumlah_malam = ?, uang_harian_satuan = ?, uang_harian_total = ?,
                    tgl_uang_harian = ?, penginapan_satuan = ?, biaya_penginapan = ?, tgl_penginapan = ?,
                    biaya_transport = ?, transport_rincian_json = ?, biaya_lain = ?, total_biaya = ?,
                    no_rekening_snapshot = ?, nama_bank_snapshot = ?, keterangan = ?
                 WHERE id_peserta = ? AND id_sppd = ?'
            );
            $insPeserta = $db->prepare(
                'INSERT INTO sppd_peserta (
                    id_sppd, id_pegawai, peran, urutan, nomor_spd_peserta, ikut_biaya,
                    id_sbu_tarif, jumlah_hari, jumlah_malam, uang_harian_satuan, uang_harian_total,
                    tgl_uang_harian, penginapan_satuan, biaya_penginapan, tgl_penginapan,
                    biaya_transport, transport_rincian_json, biaya_lain, total_biaya,
                    no_rekening_snapshot, nama_bank_snapshot, keterangan
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $keptPegIds = [];
            foreach ($normalizedPeserta as $np) {
                $pegId = (int) $np['id_pegawai'];
                $keptPegIds[$pegId] = true;
                if (isset($existingPesertaByPeg[$pegId])) {
                    $existingPesertaId = $existingPesertaByPeg[$pegId]['id_peserta'];
                    $updPeserta->execute([
                        $np['peran'],
                        $np['urutan'],
                        $np['nomor_spd_peserta'],
                        $np['ikut_biaya'],
                        $np['id_sbu_tarif'],
                        $np['jumlah_hari'],
                        $np['jumlah_malam'],
                        $np['uang_harian_satuan'],
                        $np['uang_harian_total'],
                        $np['tgl_uang_harian'],
                        $np['penginapan_satuan'],
                        $np['biaya_penginapan'],
                        $np['tgl_penginapan'],
                        $np['biaya_transport'],
                        $np['transport_rincian_json'],
                        $np['biaya_lain'],
                        $np['total_biaya'],
                        $np['no_rekening_snapshot'],
                        $np['nama_bank_snapshot'],
                        $np['keterangan'],
                        $existingPesertaId,
                        $idSppd,
                    ]);
                } else {
                    $insPeserta->execute([
                        $idSppd,
                        $pegId,
                        $np['peran'],
                        $np['urutan'],
                        $np['nomor_spd_peserta'],
                        $np['ikut_biaya'],
                        $np['id_sbu_tarif'],
                        $np['jumlah_hari'],
                        $np['jumlah_malam'],
                        $np['uang_harian_satuan'],
                        $np['uang_harian_total'],
                        $np['tgl_uang_harian'],
                        $np['penginapan_satuan'],
                        $np['biaya_penginapan'],
                        $np['tgl_penginapan'],
                        $np['biaya_transport'],
                        $np['transport_rincian_json'],
                        $np['biaya_lain'],
                        $np['total_biaya'],
                        $np['no_rekening_snapshot'],
                        $np['nama_bank_snapshot'],
                        $np['keterangan'],
                    ]);
                }
            }

            if ($existingId > 0) {
                $removedPesertaIds = [];
                foreach ($existingPesertaByPeg as $oldPegId => $oldMeta) {
                    if (!isset($keptPegIds[$oldPegId])) {
                        $removedPesertaIds[] = (int) $oldMeta['id_peserta'];
                    }
                }
                if ($removedPesertaIds !== []) {
                    $ph = implode(',', array_fill(0, count($removedPesertaIds), '?'));
                    $db->prepare("DELETE FROM sppd_peserta WHERE id_sppd = ? AND id_peserta IN ({$ph})")
                        ->execute(array_merge([$idSppd], $removedPesertaIds));
                    $db->prepare("DELETE FROM document_canvas_drafts WHERE doc_type LIKE 'sppd_%' AND ref_id = ? AND sub_id IN ({$ph})")
                        ->execute(array_merge([$idSppd], $removedPesertaIds));
                }

                // Clean incompatible Word-Canvas drafts when switching jenis_spd or mode_biaya (K-L05)
                if ($existingJenis === 'mandiri' && $jenisSpd === 'kolektif') {
                    $db->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND (doc_type = 'sppd_mandiri' OR (doc_type = 'sppd_visum' AND sub_id > 0))")
                        ->execute([$idSppd]);
                } elseif ($existingJenis === 'kolektif' && $jenisSpd === 'mandiri') {
                    $db->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND (doc_type IN ('sppd_spd_kolektif', 'sppd_uang_saku') OR (doc_type = 'sppd_visum' AND sub_id = 0))")
                        ->execute([$idSppd]);
                }
                if ($existingMode === 'rincian_lengkap' && $modeBiaya === 'uang_harian') {
                    $db->prepare("DELETE FROM document_canvas_drafts WHERE ref_id = ? AND doc_type = 'sppd_rincian_biaya' AND sub_id > 0")
                        ->execute([$idSppd]);
                }
            }

            if ($status === 'selesai') {
                if (!class_exists('SptjmModel')) {
                    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/SptjmModel.php';
                }
                (new SptjmModel($db))->issueInTransaction($db, $idSppd, $userId);
            }

            return $idSppd;
        });
    }

    public function updateStatus(int $idSppd, string $status, bool $isAdminOverride = false, int $userId = 0): bool
    {
        if ($idSppd <= 0) {
            return false;
        }
        $normalized = strtolower(trim($status));
        if (!in_array($normalized, self::STATUS_LIST, true)) {
            throw new InvalidArgumentException('Status perjalanan dinas tidak valid.');
        }

        return $this->runSerializedSeqTransaction(static function (PDO $db) use ($idSppd, $normalized, $isAdminOverride, $userId): bool {
            // Lock app_settings FIRST (global serialization root) to eliminate AB-BA deadlocks with SPTJM issuance
            $db->query('SELECT id FROM app_settings ORDER BY id ASC LIMIT 1 FOR UPDATE')->fetch();

            $stmt = $db->prepare('SELECT id_sppd, status FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
            $stmt->execute([$idSppd]);
            $existing = $stmt->fetch();
            if (!is_array($existing)) {
                return false;
            }

            $currentStatus = (string) ($existing['status'] ?? 'draft');
            $lockStmt = $db->prepare('SELECT id_sptjm FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
            $lockStmt->execute([$idSppd]);
            $isLocked = ($currentStatus === 'selesai') || ($lockStmt->fetchColumn() !== false);
            if ($isLocked && !$isAdminOverride) {
                throw new RuntimeException(
                    'Perjalanan dinas sudah terkunci karena status Selesai / SPTJM telah diterbitkan. Hanya Administrator yang dapat mengubah status.',
                    403
                );
            }
            if ($currentStatus === 'batal' && $normalized === 'selesai') {
                throw new InvalidArgumentException(
                    'Perjalanan dinas berstatus Batal tidak dapat langsung ditetapkan Selesai. Ubah ke Draft/Aktif terlebih dahulu.'
                );
            }

            $upd = $db->prepare('UPDATE sppd_perjalanan SET status = ? WHERE id_sppd = ?');
            $upd->execute([$normalized, $idSppd]);

            if ($normalized === 'selesai') {
                if (!class_exists('SptjmModel')) {
                    require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/models/SptjmModel.php';
                }
                (new SptjmModel($db))->issueInTransaction($db, $idSppd, $userId);
            }

            return true;
        });
    }

    public function delete(int $idSppd, bool $isAdminOverride = false): bool
    {
        if ($idSppd <= 0) {
            return false;
        }

        $filesToUnlink = [];
        $deleted = $this->transaction(static function (PDO $db) use ($idSppd, $isAdminOverride, &$filesToUnlink): bool {
            $stmt = $db->prepare('SELECT id_sppd, status FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
            $stmt->execute([$idSppd]);
            $existing = $stmt->fetch();
            if (!is_array($existing)) {
                return false;
            }

            $lockStmt = $db->prepare('SELECT id_sptjm, tahun, nomor_urut FROM sppd_sptjm WHERE id_sppd = ? FOR UPDATE');
            $lockStmt->execute([$idSppd]);
            $sptjmRow = $lockStmt->fetch();
            $isLocked = ((string) ($existing['status'] ?? 'draft') === 'selesai') || is_array($sptjmRow);
            if ($isLocked && !$isAdminOverride) {
                throw new RuntimeException(
                    'Perjalanan dinas sudah terkunci karena status Selesai / SPTJM telah diterbitkan. Hanya Administrator yang dapat menghapus data ini.',
                    403
                );
            }

            $arsipStmt = $db->prepare('SELECT file_path FROM sppd_arsip_dokumen WHERE id_sppd = ?');
            $arsipStmt->execute([$idSppd]);
            $filesToUnlink = array_map('strval', $arsipStmt->fetchAll(PDO::FETCH_COLUMN));

            if (is_array($sptjmRow)) {
                // Preserve issued SPTJM sequence high-water mark before ON DELETE CASCADE removes sppd_sptjm
                $seqStmt = $db->prepare(
                    'INSERT INTO sppd_sptjm_sequences (tahun, last_urut)
                     VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE last_urut = GREATEST(last_urut, VALUES(last_urut))'
                );
                $seqStmt->execute([(int) $sptjmRow['tahun'], (int) $sptjmRow['nomor_urut']]);
            }

            $del = $db->prepare('DELETE FROM sppd_perjalanan WHERE id_sppd = ?');
            $del->execute([$idSppd]);
            return $del->rowCount() > 0;
        });

        if ($deleted && $filesToUnlink !== []) {
            $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
            if (!class_exists('SppdArsipModel')) {
                require_once $root . '/models/SppdArsipModel.php';
            }
            foreach ($filesToUnlink as $fp) {
                SppdArsipModel::unlinkStoredFile($fp);
            }
        }

        return $deleted;
    }

    /**
     * Cek peringatan pagu MAK (non-blokir untuk operasi SAR darurat).
     * Mengembalikan array detail peringatan bila proyeksi serapan > pagu, atau null bila aman/tanpa pagu.
     *
     * @return array<string, mixed>|null
     */
    public function checkPaguWarning(int $idMak, float $nominalBaru, ?int $excludeSppdId = null): ?array
    {
        if ($idMak <= 0) {
            return null;
        }

        $makStmt = $this->db->prepare(
            'SELECT id_mak, kode_akun, kode_mak, uraian, tahun_anggaran, pagu_anggaran
             FROM master_akun_mak
             WHERE id_mak = ?
             LIMIT 1'
        );
        $makStmt->execute([$idMak]);
        $mak = $makStmt->fetch();
        if (!is_array($mak)) {
            return null;
        }

        $pagu = (float) $mak['pagu_anggaran'];
        if ($pagu <= 0.0) {
            return null;
        }

        $tahun = (int) $mak['tahun_anggaran'];
        $sql = "SELECT COALESCE(SUM(total_biaya), 0)
                FROM sppd_perjalanan
                WHERE id_mak = ?
                  AND status IN ('aktif', 'selesai')
                  AND YEAR(tgl_berangkat) = ?";
        $params = [$idMak, $tahun];
        if ($excludeSppdId !== null && $excludeSppdId > 0) {
            $sql .= ' AND id_sppd <> ?';
            $params[] = $excludeSppdId;
        }

        $sumStmt = $this->db->prepare($sql);
        $sumStmt->execute($params);
        $serapanSaatIni = (float) ($sumStmt->fetchColumn() ?: 0);
        $nominal = max(0.0, round($nominalBaru, 2));
        $proyeksi = round($serapanSaatIni + $nominal, 2);

        if ($proyeksi <= $pagu) {
            return null;
        }

        $selisih = round($proyeksi - $pagu, 2);
        $persen = round(($proyeksi / $pagu) * 100, 1);

        return [
            'over_pagu' => true,
            'id_mak' => (int) $mak['id_mak'],
            'kode_akun' => (string) $mak['kode_akun'],
            'kode_mak' => (string) $mak['kode_mak'],
            'uraian' => (string) $mak['uraian'],
            'tahun_anggaran' => $tahun,
            'pagu_anggaran' => $pagu,
            'serapan_saat_ini' => $serapanSaatIni,
            'nominal_baru' => $nominal,
            'proyeksi_serapan' => $proyeksi,
            'selisih_lebih' => $selisih,
            'persen_serapan' => $persen,
            'message' => sprintf(
                'Peringatan Pagu: Akun %s (%s) TA %d akan melebihi pagu sebesar Rp %s (proyeksi Rp %s dari pagu Rp %s). Data perjalanan tetap disimpan.',
                (string) $mak['kode_akun'],
                (string) $mak['kode_mak'],
                $tahun,
                number_format($selisih, 0, ',', '.'),
                number_format($proyeksi, 0, ',', '.'),
                number_format($pagu, 0, ',', '.')
            ),
        ];
    }

    /**
     * Validasi dan hitung ulang seluruh komponen biaya peserta di server.
     *
     * @param array<int, array<string, mixed>> $pesertaRows
     * @return array<int, array<string, mixed>>
     */
    private function normalizeAndCalculatePeserta(PDO $db, string $jenisSpd, string $kategori, string $modeBiaya, int $lamaHari, array $pesertaRows): array
    {
        $seenPegawai = [];
        $rawList = [];
        $utamaCount = 0;

        foreach ($pesertaRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $idPegawai = (int) ($row['id_pegawai'] ?? 0);
            if ($idPegawai <= 0) {
                continue;
            }
            if (isset($seenPegawai[$idPegawai])) {
                throw new InvalidArgumentException('Pegawai yang sama tidak boleh ditambahkan lebih dari satu kali dalam satu perjalanan dinas.');
            }
            $seenPegawai[$idPegawai] = true;

            $peran = strtolower(trim((string) ($row['peran'] ?? 'pengikut')));
            if (!in_array($peran, ['utama', 'pengikut'], true)) {
                $peran = 'pengikut';
            }
            if ($peran === 'utama') {
                $utamaCount++;
            }

            $rawList[] = array_merge($row, [
                'id_pegawai' => $idPegawai,
                'peran' => $peran,
            ]);
        }

        if ($rawList === []) {
            throw new InvalidArgumentException('Minimal 1 pegawai peserta wajib dipilih.');
        }

        if ($utamaCount > 1) {
            throw new InvalidArgumentException('Setiap perjalanan dinas hanya boleh memiliki 1 Pegawai Utama.');
        }
        if ($utamaCount === 0) {
            $rawList[0]['peran'] = 'utama';
        }

        // Put utama first, preserve relative order for pengikut
        usort($rawList, static function (array $a, array $b): int {
            if ($a['peran'] === $b['peran']) {
                return 0;
            }
            return $a['peran'] === 'utama' ? -1 : 1;
        });

        // Batch-fetch distinct pegawai and SBU tariff IDs to eliminate N+1 queries
        $pegawaiIds = [];
        $sbuTarifIds = [];
        foreach ($rawList as $item) {
            $pegawaiIds[(int) $item['id_pegawai']] = (int) $item['id_pegawai'];
            if (isset($item['id_sbu_tarif']) && (int) $item['id_sbu_tarif'] > 0) {
                $sbuId = (int) $item['id_sbu_tarif'];
                $sbuTarifIds[$sbuId] = $sbuId;
            }
        }

        $pegawaiMap = [];
        if ($pegawaiIds !== []) {
            $idVals = array_values($pegawaiIds);
            $placeholders = implode(',', array_fill(0, count($idVals), '?'));
            $pegStmt = $db->prepare(
                "SELECT id_pegawai, nama_lengkap, no_rekening, nama_bank FROM pegawai WHERE id_pegawai IN ({$placeholders})"
            );
            $pegStmt->execute($idVals);
            foreach ($pegStmt->fetchAll() as $pRow) {
                $pegawaiMap[(int) $pRow['id_pegawai']] = $pRow;
            }
        }

        $sbuTarifSet = [];
        if ($sbuTarifIds !== []) {
            $sbuVals = array_values($sbuTarifIds);
            $placeholders = implode(',', array_fill(0, count($sbuVals), '?'));
            $sbuChk = $db->prepare("SELECT id_sbu FROM master_sbu WHERE id_sbu IN ({$placeholders})");
            $sbuChk->execute($sbuVals);
            foreach ($sbuChk->fetchAll(PDO::FETCH_COLUMN) as $foundId) {
                $sbuTarifSet[(int) $foundId] = true;
            }
        }

        $result = [];
        $urutan = 1;
        foreach ($rawList as $item) {
            $idPegawai = (int) $item['id_pegawai'];
            $peg = $pegawaiMap[$idPegawai] ?? null;
            if (!is_array($peg)) {
                throw new InvalidArgumentException("Data pegawai (ID {$idPegawai}) tidak ditemukan.");
            }

            $idSbuTarif = isset($item['id_sbu_tarif']) && (int) $item['id_sbu_tarif'] > 0 ? (int) $item['id_sbu_tarif'] : null;
            if ($idSbuTarif !== null && !isset($sbuTarifSet[$idSbuTarif])) {
                throw new InvalidArgumentException("Tarif SBU peserta (ID {$idSbuTarif}) tidak ditemukan.");
            }

            $ikutBiaya = self::parseFlag($item['ikut_biaya'] ?? 1);

            $jumlahHari = self::parseNonNegativeInt(
                $item['jumlah_hari'] ?? $lamaHari,
                $lamaHari,
                'Jumlah hari peserta'
            );
            $jumlahMalam = self::parseNonNegativeInt(
                $item['jumlah_malam'] ?? 0,
                0,
                'Jumlah malam peserta'
            );
            if ($jumlahHari > $lamaHari) {
                throw new InvalidArgumentException("Jumlah hari peserta ({$jumlahHari}) tidak boleh melebihi lama perjalanan ({$lamaHari} hari).");
            }
            $maxMalam = max(0, $lamaHari - 1);
            if ($modeBiaya === 'rincian_lengkap' && $jumlahMalam > $maxMalam) {
                throw new InvalidArgumentException("Jumlah malam penginapan ({$jumlahMalam}) tidak boleh melebihi {$maxMalam} malam.");
            }

            // Always validate non-negative money and enforce whole Rupiah even when ikut_biaya === 0
            $uangHarianSatuan = round(MasterMakModel::parseMoney($item['uang_harian_satuan'] ?? 0, 'Uang harian satuan'), 0);
            $penginapanSatuan = round(MasterMakModel::parseMoney($item['penginapan_satuan'] ?? 0, 'Tarif penginapan satuan'), 0);
            $biayaPenginapanRaw = round(MasterMakModel::parseMoney($item['biaya_penginapan'] ?? 0, 'Biaya penginapan'), 0);
            $biayaTransportRaw = round(MasterMakModel::parseMoney($item['biaya_transport'] ?? 0, 'Biaya transport'), 0);
            $biayaLain = round(MasterMakModel::parseMoney($item['biaya_lain'] ?? 0, 'Biaya lain-lain'), 0);

            $tglUangHarian = self::nullableTrimmed($item['tgl_uang_harian'] ?? null, 120);
            $tglPenginapan = self::nullableTrimmed($item['tgl_penginapan'] ?? null, 120);

            $rawLegs = null;
            if (array_key_exists('transport_rincian', $item)) {
                if (is_array($item['transport_rincian'])) {
                    $rawLegs = $item['transport_rincian'];
                } elseif (is_string($item['transport_rincian']) && trim($item['transport_rincian']) !== '') {
                    $decoded = json_decode($item['transport_rincian'], true);
                    $rawLegs = is_array($decoded) ? $decoded : [];
                }
            } elseif (
                array_key_exists('transport_rincian_json', $item)
                && is_string($item['transport_rincian_json'])
                && trim($item['transport_rincian_json']) !== ''
            ) {
                $decoded = json_decode($item['transport_rincian_json'], true);
                $rawLegs = is_array($decoded) ? $decoded : [];
            }

            $transportLegs = [];
            $transportLegsTotal = 0.0;
            if (is_array($rawLegs)) {
                foreach ($rawLegs as $leg) {
                    if (!is_array($leg)) {
                        continue;
                    }
                    $rute = trim((string) ($leg['rute'] ?? ''));
                    $tglLeg = trim((string) ($leg['tanggal'] ?? ''));
                    $nomLeg = round(MasterMakModel::parseMoney($leg['nominal'] ?? 0, 'Nominal rute transportasi'), 0);
                    if ($rute === '' && $nomLeg <= 0.0) {
                        continue;
                    }
                    if (mb_strlen($rute) > 255) {
                        throw new InvalidArgumentException('Uraian rute transportasi maksimal 255 karakter.');
                    }
                    if (mb_strlen($tglLeg) > 80) {
                        throw new InvalidArgumentException('Tanggal rute transportasi maksimal 80 karakter.');
                    }
                    $transportLegs[] = [
                        'rute' => $rute,
                        'tanggal' => $tglLeg,
                        'nominal' => $nomLeg,
                    ];
                    $transportLegsTotal = round($transportLegsTotal + $nomLeg, 2);
                }
            }

            if ($ikutBiaya === 0) {
                $uangHarianSatuan = 0.0;
                $uangHarianTotal = 0.0;
                $penginapanSatuan = 0.0;
                $biayaPenginapan = 0.0;
                $biayaTransport = 0.0;
                $biayaLain = 0.0;
                $transportRincianJson = null;
                $rowTotal = 0.0;
            } elseif ($modeBiaya === 'uang_harian') {
                // Mode Uang Harian Saja (wajib untuk Operasi SAR, opsional untuk Latihan & Siaga Khusus)
                $uangHarianTotal = round($jumlahHari * $uangHarianSatuan, 0);
                $jumlahMalam = 0;
                $penginapanSatuan = 0.0;
                $biayaPenginapan = 0.0;
                $tglPenginapan = null;
                $biayaTransport = 0.0;
                $transportRincianJson = null;
                $biayaLain = 0.0;
                $rowTotal = $uangHarianTotal;
            } else {
                $uangHarianTotal = round($jumlahHari * $uangHarianSatuan, 0);
                $biayaPenginapan = $penginapanSatuan > 0.0
                    ? round($penginapanSatuan * $jumlahMalam, 0)
                    : $biayaPenginapanRaw;
                $biayaTransport = $transportLegs !== []
                    ? round($transportLegsTotal, 0)
                    : $biayaTransportRaw;
                $transportRincianJson = $transportLegs !== []
                    ? (string) json_encode($transportLegs, JSON_UNESCAPED_UNICODE)
                    : null;
                $rowTotal = round($uangHarianTotal + $biayaPenginapan + $biayaTransport + $biayaLain, 0);
            }

            $noRek = self::nullableTrimmed($item['no_rekening_snapshot'] ?? null, 50)
                ?? self::nullableTrimmed($peg['no_rekening'] ?? null, 50);
            $namaBank = self::nullableTrimmed($item['nama_bank_snapshot'] ?? null, 80)
                ?? self::nullableTrimmed($peg['nama_bank'] ?? null, 80);

            $result[] = [
                'id_pegawai' => $idPegawai,
                'peran' => $item['peran'],
                'urutan' => $urutan++,
                'nomor_spd_peserta' => self::nullableTrimmed($item['nomor_spd_peserta'] ?? null, 120),
                'ikut_biaya' => $ikutBiaya,
                'id_sbu_tarif' => $idSbuTarif,
                'jumlah_hari' => $jumlahHari,
                'jumlah_malam' => $jumlahMalam,
                'uang_harian_satuan' => $uangHarianSatuan,
                'uang_harian_total' => $uangHarianTotal,
                'tgl_uang_harian' => $tglUangHarian,
                'penginapan_satuan' => $penginapanSatuan,
                'biaya_penginapan' => $biayaPenginapan,
                'tgl_penginapan' => $tglPenginapan,
                'biaya_transport' => $biayaTransport,
                'transport_rincian_json' => $transportRincianJson,
                'biaya_lain' => $biayaLain,
                'total_biaya' => $rowTotal,
                'no_rekening_snapshot' => $noRek,
                'nama_bank_snapshot' => $namaBank,
                'keterangan' => self::nullableTrimmed($item['keterangan'] ?? null, 255),
            ];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateTripRow(array $row): array
    {
        $kat = (string) ($row['kategori_kegiatan'] ?? '');
        $jenis = (string) ($row['jenis_spd'] ?? '');
        $status = (string) ($row['status'] ?? 'draft');
        $row['id_sppd'] = (int) $row['id_sppd'];
        $mekRaw = isset($row['mekanisme_pembayaran']) && trim((string) $row['mekanisme_pembayaran']) !== ''
            ? (string) $row['mekanisme_pembayaran']
            : null;
        $row['mekanisme_pembayaran'] = $mekRaw;
        $row['mekanisme_label'] = ($mekRaw !== null && isset(SPPD_MEKANISME_LABELS[$mekRaw]))
            ? SPPD_MEKANISME_LABELS[$mekRaw]
            : 'Belum Ditentukan';
        $row['id_doc'] = isset($row['id_doc']) && $row['id_doc'] !== null ? (int) $row['id_doc'] : null;
        $row['id_mak'] = $row['id_mak'] !== null ? (int) $row['id_mak'] : null;
        $row['lama_hari'] = (int) $row['lama_hari'];
        $row['total_biaya'] = (float) $row['total_biaya'];
        $row['jumlah_peserta'] = (int) ($row['jumlah_peserta'] ?? 0);
        $row['id_sptjm'] = isset($row['id_sptjm']) && $row['id_sptjm'] !== null ? (int) $row['id_sptjm'] : null;
        $row['nomor_sptjm'] = isset($row['nomor_sptjm']) && $row['nomor_sptjm'] !== null ? (string) $row['nomor_sptjm'] : null;
        $row['is_locked'] = ($status === 'selesai' || $row['id_sptjm'] !== null);
        $row['sub_kategori'] = isset($row['sub_kategori']) && $row['sub_kategori'] !== null ? (string) $row['sub_kategori'] : '';
        $row['sub_kategori_display'] = self::resolveSubKategori($row);
        $row['mode_biaya'] = self::resolveModeBiaya($kat, $row['mode_biaya'] ?? null);
        $row['mode_biaya_label'] = SPPD_MODE_BIAYA_LABELS[$row['mode_biaya']] ?? $row['mode_biaya'];
        $row['kategori_label'] = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
        $row['jenis_label'] = SPPD_JENIS_LABELS[$jenis] ?? $jenis;
        return $row;
    }

    /**
     * @return array<int, array{rute: string, tanggal: string, nominal: float}>
     */
    private static function decodeTransportRincian(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $leg) {
            if (!is_array($leg)) {
                continue;
            }
            $out[] = [
                'rute' => trim((string) ($leg['rute'] ?? '')),
                'tanggal' => trim((string) ($leg['tanggal'] ?? '')),
                'nominal' => (float) ($leg['nominal'] ?? 0),
            ];
        }
        return $out;
    }

    private static function parseFlag(mixed $raw): int
    {
        if (is_bool($raw)) {
            return $raw ? 1 : 0;
        }
        $v = strtolower(trim((string) $raw));
        if (in_array($v, ['1', 'true', 'on', 'yes'], true)) {
            return 1;
        }
        return 0;
    }

    private static function parseNonNegativeInt(mixed $raw, int $default, string $label): int
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return $default;
        }
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if (!preg_match('/^-?\d+$/', $trimmed)) {
                throw new InvalidArgumentException("{$label} harus berupa bilangan bulat.");
            }
            $val = (int) $trimmed;
        } elseif (is_int($raw) || is_float($raw)) {
            $val = (int) $raw;
        } else {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        if ($val < 0) {
            throw new InvalidArgumentException("{$label} tidak boleh bernilai negatif.");
        }
        return $val;
    }

    private static function nullableTrimmed(mixed $raw, ?int $maxLen = null): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return null;
        }
        if ($maxLen !== null && mb_strlen($s) > $maxLen) {
            throw new InvalidArgumentException("Input teks melebihi batas maksimal {$maxLen} karakter.");
        }
        return $s;
    }

    private function validateTahun(int $tahun): int
    {
        if ($tahun < 2000 || $tahun > 2155) {
            throw new InvalidArgumentException('Tahun harus berada pada rentang 2000–2155.');
        }
        return $tahun;
    }

    private function validateDateYmd(string $date): string
    {
        $trimmed = trim($date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }
        [$y, $m, $d] = array_map('intval', explode('-', $trimmed));
        if (!checkdate($m, $d, $y)) {
            throw new InvalidArgumentException("Tanggal tidak valid: {$trimmed}");
        }
        return $trimmed;
    }
}
