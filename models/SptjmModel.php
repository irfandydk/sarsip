<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('MasterMakModel')) {
    require_once $sarsipRoot . '/models/MasterMakModel.php';
}
if (!class_exists('SppdModel')) {
    require_once $sarsipRoot . '/models/SppdModel.php';
}

final class SptjmModel extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public function find(int $idSptjm): ?array
    {
        if ($idSptjm <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM sppd_sptjm WHERE id_sptjm = ? LIMIT 1');
        $stmt->execute([$idSptjm]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySppd(int $idSppd): ?array
    {
        if ($idSppd <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
        $stmt->execute([$idSppd]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * Terbitkan SPTJM otomatis untuk perjalanan dinas berstatus 'selesai'.
     * Melempar 409 jika SPTJM sudah ada.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    public function generateForSppd(int $idSppd, int $userId, array $overrides = []): array
    {
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }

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
                    return $this->transaction(function (PDO $db) use ($idSppd, $userId, $overrides): array {
                        // Lock app_settings FIRST (global serialization root) to eliminate AB-BA gap-lock deadlocks
                        $db->query('SELECT id FROM app_settings ORDER BY id ASC LIMIT 1 FOR UPDATE')->fetch();

                        $tripLockStmt = $db->prepare('SELECT id_sppd FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
                        $tripLockStmt->execute([$idSppd]);
                        if ($tripLockStmt->fetchColumn() === false) {
                            throw new InvalidArgumentException('Perjalanan dinas tidak ditemukan.');
                        }

                        // Plain SELECT (no FOR UPDATE gap lock on uq_sptjm_sppd supremum)
                        $existingStmt = $db->prepare('SELECT id_sptjm, nomor_sptjm FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
                        $existingStmt->execute([$idSppd]);
                        $existing = $existingStmt->fetch();
                        if (is_array($existing)) {
                            throw new RuntimeException(
                                "SPTJM untuk perjalanan dinas ini sudah diterbitkan ({$existing['nomor_sptjm']}).",
                                409
                            );
                        }

                        return $this->issueInTransaction($db, $idSppd, $userId, $overrides);
                    });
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
            throw new RuntimeException('Gagal menerbitkan SPTJM secara atomik.');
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

    /**
     * Terbitkan SPTJM secara atomik di dalam transaksi DB yang sudah berjalan.
     * Idempoten: bila baris sppd_sptjm sudah ada untuk $idSppd, kembalikan baris yang sudah ada.
     * Format nomor: {sptjm_kode_klas}/{URUT}/{BULAN_ROMAWI}/{UNIT}-{TAHUN} tanpa zero-padding.
     * - Tahun kosong pertama kali menghormati app_settings.sptjm_start_urut.
     * - Tahun baru otomatis reset ke 1.
     * - PPN dan PPh disimpan sebagai rupiah flat tanpa mengurangi bruto jumlah.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    public function issueInTransaction(PDO $db, int $idSppd, int $userId, array $overrides = []): array
    {
        if ($idSppd <= 0) {
            throw new InvalidArgumentException('ID perjalanan dinas tidak valid.');
        }

        // Lock app_settings row FIRST before querying sppd_perjalanan or sppd_sptjm to prevent AB-BA deadlocks
        $settingsStmt = $db->query('SELECT * FROM app_settings ORDER BY id ASC LIMIT 1 FOR UPDATE');
        $settings = $settingsStmt->fetch();
        if (!is_array($settings)) {
            $settings = [];
        }

        $sppdStmt = $db->prepare('SELECT * FROM sppd_perjalanan WHERE id_sppd = ? FOR UPDATE');
        $sppdStmt->execute([$idSppd]);
        $sppd = $sppdStmt->fetch();
        if (!is_array($sppd)) {
            throw new InvalidArgumentException('Perjalanan dinas tidak ditemukan.');
        }

        // Plain SELECT (no FOR UPDATE gap lock on uq_sptjm_sppd supremum — serialized by app_settings lock above)
        $existingStmt = $db->prepare('SELECT * FROM sppd_sptjm WHERE id_sppd = ? LIMIT 1');
        $existingStmt->execute([$idSppd]);
        $existing = $existingStmt->fetch();
        if (is_array($existing)) {
            return $this->hydrate($existing);
        }

        $status = (string) ($sppd['status'] ?? 'draft');
        if ($status !== 'selesai') {
            $statusLabel = SppdModel::STATUS_LABELS[$status] ?? $status;
            throw new RuntimeException(
                "SPTJM hanya dapat diterbitkan apabila status perjalanan dinas sudah Selesai (status saat ini: {$statusLabel}).",
                422
            );
        }

        $rawTgl = trim((string) ($overrides['tgl_sptjm'] ?? ''));
        if ($rawTgl === '') {
            $tripTgl = trim((string) ($sppd['sptjm_tgl'] ?? ''));
            if ($tripTgl !== '' && $tripTgl !== '0000-00-00') {
                $rawTgl = $tripTgl;
            }
        }
        $tglSptjm = $rawTgl !== '' ? $this->validateDateYmd($rawTgl) : SppdModel::todayWita();
        $tahun = (int) substr($tglSptjm, 0, 4);
        $bulan = (int) substr($tglSptjm, 5, 2);
        $bulanRomawi = DateHelper::bulanRomawi($bulan);

        // Overlay konfigurasi DIPA & penomoran SPTJM khusus tahun anggaran berkenaan dari master_dipa
        try {
            $dipaStmt = $db->prepare('SELECT * FROM master_dipa WHERE tahun_anggaran = ? LIMIT 1');
            $dipaStmt->execute([$tahun]);
            $dipaRow = $dipaStmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($dipaRow)) {
                $settings['kode_satker'] = $dipaRow['kode_satker'] ?? $settings['kode_satker'];
                $settings['tgl_dipa'] = $dipaRow['tgl_dipa'] ?? $settings['tgl_dipa'];
                $settings['nomor_dipa'] = $dipaRow['nomor_dipa'] ?? $settings['nomor_dipa'];
                $settings['sptjm_kode_klas'] = $dipaRow['sptjm_kode_klas'] ?? $settings['sptjm_kode_klas'];
                $settings['sptjm_start_urut'] = $dipaRow['sptjm_start_urut'] ?? $settings['sptjm_start_urut'];
            }
        } catch (Throwable) {
            // Fallback ke app_settings legacy
        }

        $kodeKlas = trim((string) ($settings['sptjm_kode_klas'] ?? 'KU.006'));
        if ($kodeKlas === '') {
            $kodeKlas = 'KU.006';
        }
        $unit = strtoupper(trim((string) ($settings['kode_unit_pencipta'] ?? 'SARKDI')));
        if ($unit === '') {
            $unit = 'SARKDI';
        }
        $startUrut = max(1, (int) ($settings['sptjm_start_urut'] ?? 1));

        $ensureSeq = $db->prepare(
            'INSERT INTO sppd_sptjm_sequences (tahun, last_urut)
             VALUES (?, 0)
             ON DUPLICATE KEY UPDATE last_urut = last_urut'
        );
        $ensureSeq->execute([$tahun]);

        $seqStmt = $db->prepare('SELECT last_urut FROM sppd_sptjm_sequences WHERE tahun = ? FOR UPDATE');
        $seqStmt->execute([$tahun]);
        $rawHighWater = $seqStmt->fetchColumn();
        $highWater = ($rawHighWater !== false && $rawHighWater !== null) ? (int) $rawHighWater : 0;

        $maxStmt = $db->prepare('SELECT MAX(nomor_urut) FROM sppd_sptjm WHERE tahun = ?');
        $maxStmt->execute([$tahun]);
        $rawMaxActive = $maxStmt->fetchColumn();
        $maxActive = ($rawMaxActive !== false && $rawMaxActive !== null) ? (int) $rawMaxActive : 0;

        $currentMax = max($maxActive, $highWater);
        if ($currentMax > 0) {
            $nextUrut = $currentMax + 1;
        } else {
            $prevSptjmStmt = $db->prepare('SELECT COUNT(*) FROM sppd_sptjm WHERE tahun < ?');
            $prevSptjmStmt->execute([$tahun]);
            $prevSeqStmt = $db->prepare('SELECT COUNT(*) FROM sppd_sptjm_sequences WHERE tahun < ? AND last_urut > 0');
            $prevSeqStmt->execute([$tahun]);
            $hasEarlierYear = ((int) $prevSptjmStmt->fetchColumn() > 0) || ((int) $prevSeqStmt->fetchColumn() > 0);
            $nextUrut = $hasEarlierYear ? 1 : $startUrut;
        }

        // Record high-water mark atomically so admin hard-delete cannot recycle issued numbers
        $upsertSeq = $db->prepare(
            'INSERT INTO sppd_sptjm_sequences (tahun, last_urut)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE last_urut = GREATEST(last_urut, VALUES(last_urut))'
        );
        $upsertSeq->execute([$tahun, $nextUrut]);

        // Unpadded integer sequence per brief: {sptjm_kode_klas}/{URUT}/{BULAN_ROMAWI}/{UNIT}-{TAHUN}
        $nomorSptjm = sprintf('%s/%d/%s/%s-%d', $kodeKlas, $nextUrut, $bulanRomawi, $unit, $tahun);

        $defaultPenerima = $this->resolveDefaultPenerima($db, $idSppd, (string) ($sppd['jenis_spd'] ?? 'mandiri'));
        $penerima = trim((string) ($overrides['penerima'] ?? ''));
        if ($penerima === '') {
            $penerima = trim((string) ($sppd['sptjm_penerima'] ?? ''));
        }
        if ($penerima === '') {
            $penerima = $defaultPenerima;
        }
        if (mb_strlen($penerima) > 255) {
            throw new InvalidArgumentException('Nama penerima SPTJM maksimal 255 karakter.');
        }

        $kat = (string) ($sppd['kategori_kegiatan'] ?? 'jaldis_umum');
        $katLabel = SPPD_KATEGORI_LABELS[$kat] ?? $kat;
        $defaultUraian = sprintf(
            'Pembayaran %s — %s (SPT: %s)',
            $katLabel,
            trim((string) ($sppd['maksud_perjalanan'] ?? '')),
            trim((string) ($sppd['nomor_spt'] ?? ''))
        );
        $uraian = trim((string) ($overrides['uraian'] ?? ''));
        if ($uraian === '') {
            $uraian = trim((string) ($sppd['sptjm_uraian'] ?? ''));
        }
        if ($uraian === '') {
            $uraian = $defaultUraian;
        }

        // Gross jumlah is NEVER reduced by flat rupiah ppn/pph; whole Rupiah per policy
        $jumlah = round(
            array_key_exists('jumlah', $overrides) && trim((string) $overrides['jumlah']) !== ''
                ? MasterMakModel::parseMoney($overrides['jumlah'], 'Jumlah SPTJM')
                : (float) ($sppd['total_biaya'] ?? 0),
            0
        );
        $ppn = round(
            array_key_exists('ppn', $overrides) && trim((string) $overrides['ppn']) !== ''
                ? MasterMakModel::parseMoney($overrides['ppn'], 'PPN')
                : MasterMakModel::parseMoney($sppd['sptjm_ppn'] ?? 0, 'PPN'),
            0
        );
        $pph = round(
            array_key_exists('pph', $overrides) && trim((string) $overrides['pph']) !== ''
                ? MasterMakModel::parseMoney($overrides['pph'], 'PPh')
                : MasterMakModel::parseMoney($sppd['sptjm_pph'] ?? 0, 'PPh'),
            0
        );

        $kodeSatkerSnap = self::nullableTrim($settings['kode_satker'] ?? null);
        $tglDipaSnap = self::nullableTrim($settings['tgl_dipa'] ?? null);
        $nomorDipaSnap = self::nullableTrim($settings['nomor_dipa'] ?? null);
        $kodeAkunSnap = self::nullableTrim($sppd['kode_akun_snapshot'] ?? null);
        $kodeMakSnap = null;

        if ($sppd['id_mak'] !== null && (int) $sppd['id_mak'] > 0) {
            $makStmt = $db->prepare('SELECT kode_akun, kode_mak FROM master_akun_mak WHERE id_mak = ? LIMIT 1');
            $makStmt->execute([(int) $sppd['id_mak']]);
            $makRow = $makStmt->fetch();
            if (is_array($makRow)) {
                $kodeAkunSnap = self::nullableTrim($makRow['kode_akun'] ?? $kodeAkunSnap);
                $kodeMakSnap = self::nullableTrim($makRow['kode_mak'] ?? null);
            }
        }

        $ins = $db->prepare(
            'INSERT INTO sppd_sptjm (
                id_sppd, nomor_sptjm, nomor_urut, tahun, penerima, uraian,
                jumlah, ppn, pph, tgl_sptjm,
                kode_satker_snapshot, tgl_dipa_snapshot, nomor_dipa_snapshot,
                kode_akun_snapshot, kode_mak_snapshot, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $idSppd,
            $nomorSptjm,
            $nextUrut,
            $tahun,
            $penerima,
            $uraian,
            $jumlah,
            $ppn,
            $pph,
            $tglSptjm,
            $kodeSatkerSnap,
            $tglDipaSnap,
            $nomorDipaSnap,
            $kodeAkunSnap,
            $kodeMakSnap,
            $userId > 0 ? $userId : null,
        ]);

        $newId = (int) $db->lastInsertId();
        $fetch = $db->prepare('SELECT * FROM sppd_sptjm WHERE id_sptjm = ? LIMIT 1');
        $fetch->execute([$newId]);
        $saved = $fetch->fetch();
        if (!is_array($saved)) {
            throw new RuntimeException('Gagal memuat ulang SPTJM yang baru diterbitkan.');
        }
        return $this->hydrate($saved);
    }

    /**
     * Perbarui rincian SPTJM yang sudah terbit (penerima, uraian, PPN/PPh flat rupiah, opsional jumlah).
     * Nomor SPTJM, nomor_urut, dan tahun bersifat immutable.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(int $idSptjm, array $data): array
    {
        if ($idSptjm <= 0) {
            throw new InvalidArgumentException('ID SPTJM tidak valid.');
        }

        return $this->transaction(function (PDO $db) use ($idSptjm, $data): array {
            $stmt = $db->prepare('SELECT * FROM sppd_sptjm WHERE id_sptjm = ? FOR UPDATE');
            $stmt->execute([$idSptjm]);
            $existing = $stmt->fetch();
            if (!is_array($existing)) {
                throw new InvalidArgumentException('Data SPTJM tidak ditemukan.');
            }

            $penerima = array_key_exists('penerima', $data) && trim((string) $data['penerima']) !== ''
                ? trim((string) $data['penerima'])
                : (string) $existing['penerima'];
            if (mb_strlen($penerima) > 255) {
                throw new InvalidArgumentException('Nama penerima SPTJM maksimal 255 karakter.');
            }

            $uraian = array_key_exists('uraian', $data) && trim((string) $data['uraian']) !== ''
                ? trim((string) $data['uraian'])
                : (string) $existing['uraian'];

            $jumlah = round(
                array_key_exists('jumlah', $data) && trim((string) $data['jumlah']) !== ''
                    ? MasterMakModel::parseMoney($data['jumlah'], 'Jumlah SPTJM')
                    : (float) $existing['jumlah'],
                0
            );

            $ppn = round(
                array_key_exists('ppn', $data)
                    ? MasterMakModel::parseMoney($data['ppn'], 'PPN')
                    : (float) $existing['ppn'],
                0
            );

            $pph = round(
                array_key_exists('pph', $data)
                    ? MasterMakModel::parseMoney($data['pph'], 'PPh')
                    : (float) $existing['pph'],
                0
            );

            $upd = $db->prepare(
                'UPDATE sppd_sptjm
                 SET penerima = ?, uraian = ?, jumlah = ?, ppn = ?, pph = ?
                 WHERE id_sptjm = ?'
            );
            $upd->execute([$penerima, $uraian, $jumlah, $ppn, $pph, $idSptjm]);

            $fetch = $db->prepare('SELECT * FROM sppd_sptjm WHERE id_sptjm = ? LIMIT 1');
            $fetch->execute([$idSptjm]);
            $row = $fetch->fetch();
            if (!is_array($row)) {
                throw new RuntimeException('Gagal memuat ulang SPTJM setelah diperbarui.');
            }
            return $this->hydrate($row);
        });
    }

    private function resolveDefaultPenerima(PDO $db, int $idSppd, string $jenisSpd): string
    {
        $stmt = $db->prepare(
            "SELECT pg.nama_lengkap, ps.peran
             FROM sppd_peserta ps
             LEFT JOIN pegawai pg ON pg.id_pegawai = ps.id_pegawai
             WHERE ps.id_sppd = ?
             ORDER BY FIELD(ps.peran, 'utama', 'pengikut'), ps.urutan ASC, ps.id_peserta ASC"
        );
        $stmt->execute([$idSppd]);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return 'Penerima Perjalanan Dinas';
        }

        $namaUtama = trim((string) ($rows[0]['nama_lengkap'] ?? 'Penerima'));
        if ($jenisSpd === 'kolektif' && count($rows) > 1) {
            return sprintf('%s dkk (%d orang)', $namaUtama, count($rows));
        }
        return $namaUtama;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $row['id_sptjm'] = (int) $row['id_sptjm'];
        $row['id_sppd'] = (int) $row['id_sppd'];
        $row['nomor_urut'] = (int) $row['nomor_urut'];
        $row['tahun'] = (int) $row['tahun'];
        $row['jumlah'] = (float) $row['jumlah'];
        $row['ppn'] = (float) $row['ppn'];
        $row['pph'] = (float) $row['pph'];
        $row['terbilang'] = TerbilangHelper::rupiah((float) $row['jumlah']);
        return $row;
    }

    private function validateDateYmd(string $date): string
    {
        $trimmed = trim($date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            throw new InvalidArgumentException('Format tanggal SPTJM harus YYYY-MM-DD.');
        }
        [$y, $m, $d] = array_map('intval', explode('-', $trimmed));
        if (!checkdate($m, $d, $y)) {
            throw new InvalidArgumentException("Tanggal SPTJM tidak valid: {$trimmed}");
        }
        return $trimmed;
    }

    private static function nullableTrim(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);
        return $s === '' ? null : $s;
    }
}
