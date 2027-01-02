<?php
declare(strict_types=1);

final class PegawaiModel extends Model
{
    public const TINGKAT_BIAYA_ALLOWED = ['A', 'B', 'C', 'D'];

    public const STATUS_ALLOWED = ['pns', 'pppk_penuh_waktu', 'pppk_paruh_waktu'];

    public const STATUS_LABELS = [
        'pns' => 'PNS',
        'pppk_penuh_waktu' => 'PPPK Penuh Waktu',
        'pppk_paruh_waktu' => 'PPPK Paruh Waktu',
    ];

    public const FINANCIAL_FIELDS = [
        'pangkat_golongan',
        'tingkat_biaya',
        'tanggal_lahir',
        'no_rekening',
        'nama_bank',
    ];

    public const CSV_HEADERS_NEW = [
        'nama_lengkap',
        'nip',
        'jabatan',
        'unit_kerja',
        'tmt_cpns',
        'no_hp',
        'pangkat_golongan',
        'tingkat_biaya',
        'tanggal_lahir',
        'no_rekening',
        'nama_bank',
        'status_kepegawaian',
        'tmt_jabatan',
    ];

    private const COLUMNS = 'id_pegawai, nama_lengkap, nip, status_kepegawaian, jabatan, unit_kerja, tmt_cpns, tmt_jabatan, no_hp, pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank, created_at';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT ' . self::COLUMNS . ' FROM pegawai ORDER BY nama_lengkap ASC, id_pegawai ASC'
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM pegawai WHERE id_pegawai = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function validatePayload(array $data, int $excludeId = 0): array
    {
        $nama = trim((string) ($data['nama_lengkap'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama lengkap pegawai wajib diisi.');
        }
        $nip = self::nullableString($data['nip'] ?? null);
        if ($nip !== null && preg_match('/^\d{8,18}$/', preg_replace('/\s+/', '', $nip) ?? '') !== 1) {
            throw new InvalidArgumentException('NIP harus berupa angka 8–18 digit.');
        }
        $noHp = self::nullableString($data['no_hp'] ?? null);
        if ($noHp !== null && mb_strlen($noHp, 'UTF-8') > 20) {
            throw new InvalidArgumentException('Nomor HP maksimal 20 karakter.');
        }
        $tingkatRaw = trim((string) ($data['tingkat_biaya'] ?? ''));
        if ($tingkatRaw !== '' && !in_array(strtoupper($tingkatRaw), self::TINGKAT_BIAYA_ALLOWED, true)) {
            throw new InvalidArgumentException('Tingkat biaya harus salah satu dari: ' . implode(', ', self::TINGKAT_BIAYA_ALLOWED) . '.');
        }
        $tingkatBiaya = $tingkatRaw === '' ? 'C' : strtoupper($tingkatRaw);
        foreach (['tmt_cpns' => 'TMT CPNS', 'tmt_jabatan' => 'TMT Jabatan', 'tanggal_lahir' => 'Tanggal lahir'] as $k => $lbl) {
            $raw = trim((string) ($data[$k] ?? ''));
            $norm = self::normalizeDate($raw);
            if ($raw !== '' && $raw !== '-' && $raw !== '0000-00-00' && $norm === null) {
                throw new InvalidArgumentException("{$lbl} tidak valid.");
            }
        }
        if ($nip !== null) {
            $digits = preg_replace('/\D/', '', $nip) ?? '';
            $dupStmt = $this->db->prepare("SELECT id_pegawai FROM pegawai WHERE REPLACE(REPLACE(REPLACE(COALESCE(nip,''),'.',''),' ',''),'-','') = ? AND id_pegawai <> ? LIMIT 1");
            $dupStmt->execute([$digits, $excludeId]);
            if ($dupStmt->fetchColumn() !== false) {
                throw new InvalidArgumentException('NIP sudah terdaftar pada pegawai lain.');
            }
        }
        $pangkatGol = self::nullableString($data['pangkat_golongan'] ?? null);
        $statusKepeg = self::normalizeStatus($data['status_kepegawaian'] ?? null, $nip, $pangkatGol);

        return [
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'status_kepegawaian' => $statusKepeg,
            'jabatan' => self::nullableString($data['jabatan'] ?? null),
            'unit_kerja' => self::nullableString($data['unit_kerja'] ?? null),
            'tmt_cpns' => self::normalizeDate($data['tmt_cpns'] ?? null),
            'tmt_jabatan' => self::normalizeDate($data['tmt_jabatan'] ?? null),
            'no_hp' => $noHp,
            'pangkat_golongan' => $pangkatGol,
            'tingkat_biaya' => $tingkatBiaya,
            'tanggal_lahir' => self::normalizeDate($data['tanggal_lahir'] ?? null),
            'no_rekening' => self::nullableString($data['no_rekening'] ?? null),
            'nama_bank' => self::nullableString($data['nama_bank'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $v = $this->validatePayload($data, 0);
        $stmt = $this->db->prepare(
            'INSERT INTO pegawai (
                nama_lengkap, nip, status_kepegawaian, jabatan, unit_kerja, tmt_cpns, tmt_jabatan, no_hp,
                pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $v['nama_lengkap'],
            $v['nip'],
            $v['status_kepegawaian'],
            $v['jabatan'],
            $v['unit_kerja'],
            $v['tmt_cpns'],
            $v['tmt_jabatan'],
            $v['no_hp'],
            $v['pangkat_golongan'],
            $v['tingkat_biaya'],
            $v['tanggal_lahir'],
            $v['no_rekening'],
            $v['nama_bank'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Full update for administrator & kepegawaian roles.
     *
     * @param array<string, mixed> $data
     */
    public function updateFull(int $id, array $data): bool
    {
        if ($id <= 0 || $this->find($id) === null) {
            return false;
        }

        $v = $this->validatePayload($data, $id);
        $stmt = $this->db->prepare(
            'UPDATE pegawai SET
                nama_lengkap = ?,
                nip = ?,
                status_kepegawaian = ?,
                jabatan = ?,
                unit_kerja = ?,
                tmt_cpns = ?,
                tmt_jabatan = ?,
                no_hp = ?,
                pangkat_golongan = ?,
                tingkat_biaya = ?,
                tanggal_lahir = ?,
                no_rekening = ?,
                nama_bank = ?
             WHERE id_pegawai = ?'
        );

        $ok = $stmt->execute([
            $v['nama_lengkap'],
            $v['nip'],
            $v['status_kepegawaian'],
            $v['jabatan'],
            $v['unit_kerja'],
            $v['tmt_cpns'],
            $v['tmt_jabatan'],
            $v['no_hp'],
            $v['pangkat_golongan'],
            $v['tingkat_biaya'],
            $v['tanggal_lahir'],
            $v['no_rekening'],
            $v['nama_bank'],
            $id,
        ]);
        if ($ok) {
            try {
                $syncPj = $this->db->prepare(
                    'UPDATE pejabat SET nama_lengkap = ?, nip = ?, pangkat_golongan = ?, jabatan = ? WHERE id_pegawai = ?'
                );
                $syncPj->execute([$v['nama_lengkap'], $v['nip'], $v['pangkat_golongan'], $v['jabatan'], $id]);
            } catch (Throwable) {
                // Jangan menggagalkan update pegawai bila skema pejabat berbeda di fixture minimal
            }
        }
        return $ok;
    }

    /**
     * Restricted update for keuangan role: ONLY updates financial columns.
     * All non-financial keys (nama_lengkap, nip, jabatan, unit_kerja, tmt_cpns, no_hp) are ignored.
     *
     * @param array<string, mixed> $data
     */
    public function updateFinancialFields(int $id, array $data): bool
    {
        if ($id <= 0 || $this->find($id) === null) {
            return false;
        }

        $sets = [];
        $params = [];

        foreach (self::FINANCIAL_FIELDS as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            if ($field === 'tingkat_biaya') {
                $val = self::normalizeTingkatBiaya($data[$field]);
            } elseif ($field === 'tanggal_lahir') {
                $val = self::normalizeDate($data[$field]);
            } else {
                $val = self::nullableString($data[$field]);
            }
            $sets[] = "`{$field}` = ?";
            $params[] = $val;
        }

        if ($sets === []) {
            return false;
        }

        $params[] = $id;
        $stmt = $this->db->prepare('UPDATE pegawai SET ' . implode(', ', $sets) . ' WHERE id_pegawai = ?');
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM pegawai WHERE id_pegawai = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Atomically verify no references exist, remove cuti_saldo rows, and delete pegawai.
     *
     * @return 'deleted'|'not_found'|'referenced'
     */
    public function deleteSafe(int $id): string
    {
        if ($id <= 0) {
            return 'not_found';
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $lockStmt = $this->db->prepare('SELECT id_pegawai FROM pegawai WHERE id_pegawai = ? FOR UPDATE');
            $lockStmt->execute([$id]);
            if ($lockStmt->fetchColumn() === false) {
                if ($startedTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return 'not_found';
            }

            if ($this->isReferenced($id)) {
                if ($startedTx && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return 'referenced';
            }

            $this->db->prepare('DELETE FROM cuti_saldo WHERE id_pegawai = ?')->execute([$id]);
            $this->db->prepare('DELETE FROM pegawai WHERE id_pegawai = ?')->execute([$id]);

            if ($startedTx) {
                $this->db->commit();
            }
            return 'deleted';
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function isReferenced(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $cutiStmt = $this->db->prepare('SELECT COUNT(*) FROM cuti_permohonan WHERE id_pegawai = ?');
        $cutiStmt->execute([$id]);
        if ((int) $cutiStmt->fetchColumn() > 0) {
            return true;
        }

        try {
            $sppdStmt = $this->db->prepare('SELECT COUNT(*) FROM sppd_peserta WHERE id_pegawai = ?');
            $sppdStmt->execute([$id]);
            if ((int) $sppdStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (Throwable) {
            // Table may not exist in older fixtures; ignore safely.
        }

        try {
            $pejStmt = $this->db->prepare('SELECT COUNT(*) FROM pejabat WHERE id_pegawai = ?');
            $pejStmt->execute([$id]);
            if ((int) $pejStmt->fetchColumn() > 0) {
                return true;
            }
        } catch (Throwable) {
        }

        return false;
    }

    /**
     * Import employees from CSV accepting legacy 6-column, 11-column, and new 13-column layouts.
     * Auto-detects ';' or ',' delimiter and strips UTF-8 BOM.
     *
     * @return array{inserted: int, updated: int, skipped: int}
     */
    public function importCsv(string $path, bool $updateExisting = false): array
    {
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Berkas CSV tidak ditemukan atau tidak dapat dibaca.');
        }

        // K3-M14: validasi encoding UTF-8; konversi dari Windows-1252 bila perlu.
        $content = (string) file_get_contents($path);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = (string) mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka berkas CSV.');
        }
        fwrite($handle, $content);
        rewind($handle);

        $delimiter = ';';
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
        }
        $semiCount = substr_count($firstLine, ';');
        $commaCount = substr_count($firstLine, ',');
        $delimiter = ($semiCount >= $commaCount && $semiCount > 0) ? ';' : ',';
        $firstLower = strtolower(preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? '');
        $hasHeader = str_contains($firstLower, 'nama') && (str_contains($firstLower, 'nip') || str_contains($firstLower, 'jabatan'));
        rewind($handle);

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $rowIndex = 0;

        try {
            $insStmt = $this->db->prepare(
                'INSERT INTO pegawai (
                    nama_lengkap, nip, status_kepegawaian, jabatan, unit_kerja, tmt_cpns, tmt_jabatan, no_hp,
                    pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $findStmt = $this->db->prepare(
                "SELECT id_pegawai FROM pegawai
                 WHERE REPLACE(REPLACE(REPLACE(COALESCE(nip,''),'.',''),' ',''),'-','') = ?
                 LIMIT 1"
            );

            while (($cols = fgetcsv($handle, 4096, $delimiter, '"', '\\')) !== false) {
                $rowIndex++;
                if ($rowIndex === 1 && $hasHeader) {
                    continue;
                }

                if ($cols === [null] || $cols === []) {
                    continue;
                }

                $firstCell = (string) ($cols[0] ?? '');
                $firstCell = preg_replace('/^\xEF\xBB\xBF/', '', $firstCell) ?? $firstCell;
                $nama = trim($firstCell);
                if ($nama === '') {
                    continue;
                }

                $nip = self::nullableString($cols[1] ?? null);
                $jabatan = self::nullableString($cols[2] ?? null);
                $unitKerja = self::nullableString($cols[3] ?? null);
                $tmtCpns = self::normalizeDate($cols[4] ?? null);
                $noHp = self::nullableString($cols[5] ?? null);
                $pangkatGol = self::nullableString($cols[6] ?? null);
                $rawTingkat = isset($cols[7]) ? trim((string) $cols[7]) : '';
                $tingkatBiaya = $rawTingkat !== '' ? self::normalizeTingkatBiaya($rawTingkat) : 'C';
                $tglLahir = self::normalizeDate($cols[8] ?? null);
                $noRekening = self::nullableString($cols[9] ?? null);
                $namaBank = self::nullableString($cols[10] ?? null);
                $rawStatus = isset($cols[11]) ? trim((string) $cols[11]) : '';
                $statusKepeg = self::normalizeStatus($rawStatus !== '' ? $rawStatus : null, $nip, $pangkatGol);
                $tmtJabatan = self::parseFlexibleDate($cols[12] ?? null);

                if ($nip !== null) {
                    $nipDigits = preg_replace('/\D/', '', $nip) ?? '';
                    $findStmt->execute([$nipDigits]);
                    $existingId = $findStmt->fetchColumn();
                    if ($existingId !== false) {
                        if ($updateExisting) {
                            $sets = [];
                            $params = [];
                            $updates = [
                                'nama_lengkap' => $nama,
                                'jabatan' => $jabatan,
                                'unit_kerja' => $unitKerja,
                                'tmt_cpns' => $tmtCpns,
                                'no_hp' => $noHp,
                                'pangkat_golongan' => $pangkatGol,
                                'tanggal_lahir' => $tglLahir,
                                'no_rekening' => $noRekening,
                                'nama_bank' => $namaBank,
                                'tmt_jabatan' => $tmtJabatan,
                            ];
                            foreach ($updates as $colName => $colVal) {
                                if ($colVal !== null && $colVal !== '') {
                                    $sets[] = "`{$colName}` = ?";
                                    $params[] = $colVal;
                                }
                            }
                            if ($rawTingkat !== '') {
                                $sets[] = '`tingkat_biaya` = ?';
                                $params[] = $tingkatBiaya;
                            }
                            if ($rawStatus !== '') {
                                $sets[] = '`status_kepegawaian` = ?';
                                $params[] = $statusKepeg;
                            }
                            if ($sets !== []) {
                                $params[] = (int) $existingId;
                                $this->db->prepare('UPDATE pegawai SET ' . implode(', ', $sets) . ' WHERE id_pegawai = ?')->execute($params);
                                $updated++;
                            } else {
                                $skipped++;
                            }
                        } else {
                            $skipped++;
                        }
                        continue;
                    }
                }

                $insStmt->execute([
                    $nama,
                    $nip,
                    $statusKepeg,
                    $jabatan,
                    $unitKerja,
                    $tmtCpns,
                    $tmtJabatan,
                    $noHp,
                    $pangkatGol,
                    $tingkatBiaya,
                    $tglLahir,
                    $noRekening,
                    $namaBank,
                ]);
                $inserted++;
            }

            if ($startedTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        } finally {
            fclose($handle);
        }

        return ['inserted' => $inserted, 'updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * Update massal TMT Jabatan (dan opsional Status Kepegawaian) dari teks tempel Excel.
     * Format tiap baris: NIP [TAB/;/,/|] TMT Jabatan [opsional: Status Kepegawaian]
     *
     * @return array{updated: int, not_found: string[], invalid: int}
     */
    public function bulkUpdateTmtJabatan(string $rawText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawText)) ?: [];
        if ($lines === [] || (count($lines) === 1 && trim($lines[0]) === '')) {
            throw new InvalidArgumentException('Tempel minimal satu baris data (NIP dan TMT Jabatan).');
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        $updated = 0;
        $notFound = [];
        $invalid = 0;

        try {
            $findStmt = $this->db->prepare(
                "SELECT id_pegawai, nip, pangkat_golongan FROM pegawai
                 WHERE REPLACE(REPLACE(REPLACE(COALESCE(nip,''),'.',''),' ',''),'-','') = ?
                 LIMIT 1"
            );

            foreach ($lines as $idx => $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }
                if (str_contains($trimmed, "\t")) {
                    $parts = explode("\t", $trimmed);
                } elseif (str_contains($trimmed, ';')) {
                    $parts = explode(';', $trimmed);
                } elseif (str_contains($trimmed, '|')) {
                    $parts = explode('|', $trimmed);
                } else {
                    $parts = explode(',', $trimmed);
                }

                $rawNip = trim((string) ($parts[0] ?? ''));
                $rawTmt = trim((string) ($parts[1] ?? ''));
                $rawStatus = trim((string) ($parts[2] ?? ''));

                // Lewati baris header
                if ($idx === 0 && (stripos($rawNip, 'nip') !== false || stripos($rawTmt, 'tmt') !== false)) {
                    continue;
                }

                $nipDigits = preg_replace('/\D/', '', $rawNip) ?? '';
                if (strlen($nipDigits) < 8) {
                    $invalid++;
                    continue;
                }

                $tmtDate = self::parseFlexibleDate($rawTmt);
                if ($tmtDate === null && $rawStatus === '') {
                    $invalid++;
                    continue;
                }

                $findStmt->execute([$nipDigits]);
                $peg = $findStmt->fetch(PDO::FETCH_ASSOC);
                if (!is_array($peg)) {
                    $notFound[] = $nipDigits;
                    continue;
                }

                $sets = [];
                $params = [];
                if ($tmtDate !== null) {
                    $sets[] = '`tmt_jabatan` = ?';
                    $params[] = $tmtDate;
                }
                if ($rawStatus !== '') {
                    $statusVal = self::normalizeStatus($rawStatus, $nipDigits, isset($peg['pangkat_golongan']) ? (string) $peg['pangkat_golongan'] : null);
                    $sets[] = '`status_kepegawaian` = ?';
                    $params[] = $statusVal;
                }
                if ($sets === []) {
                    $invalid++;
                    continue;
                }

                $params[] = (int) $peg['id_pegawai'];
                $this->db->prepare('UPDATE pegawai SET ' . implode(', ', $sets) . ' WHERE id_pegawai = ?')->execute($params);
                $updated++;
            }

            if ($startedTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'updated' => $updated,
            'not_found' => array_values(array_unique($notFound)),
            'invalid' => $invalid,
        ];
    }

    public static function csvTemplate(): string
    {
        $header = implode(';', self::CSV_HEADERS_NEW);
        $sample = implode(';', [
            'Contoh Nama Pegawai',
            '199001012020121001',
            'Pranata Pencarian dan Pertolongan Terampil',
            'Kantor Pencarian dan Pertolongan Kelas A Kendari',
            '2020-12-01',
            '081234567890',
            'Pengatur Tk. I (II/d)',
            'C',
            '1990-01-01',
            '123456789012345',
            'BRI',
            'pns',
            '2022-04-01',
        ]);
        return "\xEF\xBB\xBF" . $header . "\r\n" . $sample . "\r\n";
    }

    public static function normalizeStatus(mixed $value, ?string $nip = null, ?string $pangkat = null): string
    {
        $raw = strtolower(trim((string) ($value ?? '')));
        if ($raw !== '') {
            $compact = str_replace(['-', ' '], '_', $raw);
            if ($compact === 'pns' || $compact === 'cpns') {
                return 'pns';
            }
            if (str_contains($compact, 'paruh')) {
                return 'pppk_paruh_waktu';
            }
            if (str_contains($compact, 'penuh') || $compact === 'pppk' || $compact === 'p3k') {
                return 'pppk_penuh_waktu';
            }
            if (in_array($compact, self::STATUS_ALLOWED, true)) {
                return $compact;
            }
        }

        // Auto-deteksi dari pola NIP bila kosong
        $digits = preg_replace('/\D/', '', (string) ($nip ?? '')) ?? '';
        if (strlen($digits) >= 14 && substr($digits, 12, 2) === '21') {
            return trim((string) ($pangkat ?? '')) !== '' ? 'pppk_penuh_waktu' : 'pppk_paruh_waktu';
        }
        return 'pns';
    }

    public static function parseFlexibleDate(mixed $value): ?string
    {
        $basic = self::normalizeDate($value);
        if ($basic !== null) {
            return $basic;
        }
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '' || $s === '-') {
            return null;
        }
        $monthMap = [
            'jan' => 1, 'januari' => 1, 'january' => 1,
            'feb' => 2, 'februari' => 2, 'february' => 2,
            'mar' => 3, 'maret' => 3, 'march' => 3,
            'apr' => 4, 'april' => 4,
            'mei' => 5, 'may' => 5,
            'jun' => 6, 'juni' => 6, 'june' => 6,
            'jul' => 7, 'juli' => 7, 'july' => 7,
            'agu' => 8, 'ags' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
            'sep' => 9, 'sept' => 9, 'september' => 9,
            'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
            'nov' => 11, 'november' => 11,
            'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
        ];
        if (preg_match('/^(\d{1,2})[\s\-\/]+([a-zA-Z]+)[\s\-\/,]+(\d{4})$/', $s, $m) === 1) {
            $day = (int) $m[1];
            $monKey = strtolower($m[2]);
            $yr = (int) $m[3];
            if (isset($monthMap[$monKey]) && checkdate($monthMap[$monKey], $day, $yr)) {
                return sprintf('%04d-%02d-%02d', $yr, $monthMap[$monKey], $day);
            }
        }
        return null;
    }

    public static function normalizeTingkatBiaya(mixed $value): string
    {
        $code = strtoupper(trim((string) ($value ?? 'C')));
        return in_array($code, self::TINGKAT_BIAYA_ALLOWED, true) ? $code : 'C';
    }

    public static function normalizeDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '' || $s === '-' || $s === '0000-00-00') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) === 1) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $s : null;
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $s, $m) === 1) {
            $day = (int) $m[1];
            $mon = (int) $m[2];
            $yr = (int) $m[3];
            return checkdate($mon, $day, $yr) ? sprintf('%04d-%02d-%02d', $yr, $mon, $day) : null;
        }
        return null;
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        return $s === '' ? null : $s;
    }
}
