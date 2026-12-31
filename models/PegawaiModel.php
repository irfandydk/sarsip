<?php
declare(strict_types=1);

final class PegawaiModel extends Model
{
    public const TINGKAT_BIAYA_ALLOWED = ['A', 'B', 'C', 'D'];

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
    ];

    private const COLUMNS = 'id_pegawai, nama_lengkap, nip, jabatan, unit_kerja, tmt_cpns, no_hp, pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank, created_at';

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
        foreach (['tmt_cpns' => 'TMT CPNS', 'tanggal_lahir' => 'Tanggal lahir'] as $k => $lbl) {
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
        return [
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'jabatan' => self::nullableString($data['jabatan'] ?? null),
            'unit_kerja' => self::nullableString($data['unit_kerja'] ?? null),
            'tmt_cpns' => self::normalizeDate($data['tmt_cpns'] ?? null),
            'no_hp' => $noHp,
            'pangkat_golongan' => self::nullableString($data['pangkat_golongan'] ?? null),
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
        $nama = $v['nama_lengkap'];
        $nip = $v['nip'];
        $jabatan = $v['jabatan'];
        $unitKerja = $v['unit_kerja'];
        $tmtCpns = $v['tmt_cpns'];
        $noHp = $v['no_hp'];
        $pangkatGol = $v['pangkat_golongan'];
        $tingkatBiaya = $v['tingkat_biaya'];
        $tglLahir = $v['tanggal_lahir'];
        $noRekening = $v['no_rekening'];
        $namaBank = $v['nama_bank'];

        $stmt = $this->db->prepare(
            'INSERT INTO pegawai (
                nama_lengkap, nip, jabatan, unit_kerja, tmt_cpns, no_hp,
                pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $nama,
            $nip,
            $jabatan,
            $unitKerja,
            $tmtCpns,
            $noHp,
            $pangkatGol,
            $tingkatBiaya,
            $tglLahir,
            $noRekening,
            $namaBank,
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
        $nama = $v['nama_lengkap'];

        $stmt = $this->db->prepare(
            'UPDATE pegawai SET
                nama_lengkap = ?,
                nip = ?,
                jabatan = ?,
                unit_kerja = ?,
                tmt_cpns = ?,
                no_hp = ?,
                pangkat_golongan = ?,
                tingkat_biaya = ?,
                tanggal_lahir = ?,
                no_rekening = ?,
                nama_bank = ?
             WHERE id_pegawai = ?'
        );

        return $stmt->execute([
            $nama,
            $v['nip'],
            $v['jabatan'],
            $v['unit_kerja'],
            $v['tmt_cpns'],
            $v['no_hp'],
            $v['pangkat_golongan'],
            $v['tingkat_biaya'],
            $v['tanggal_lahir'],
            $v['no_rekening'],
            $v['nama_bank'],
            $id,
        ]);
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
     * Import employees from CSV accepting both legacy 6-column and new 11-column layouts.
     * Auto-detects ';' or ',' delimiter and strips UTF-8 BOM.
     */
    public function importCsv(string $path): int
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
            return 0;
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

        $imported = 0;
        $rowIndex = 0;

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO pegawai (
                    nama_lengkap, nip, jabatan, unit_kerja, tmt_cpns, no_hp,
                    pangkat_golongan, tingkat_biaya, tanggal_lahir, no_rekening, nama_bank
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
                $tingkatBiaya = isset($cols[7]) && trim((string) $cols[7]) !== ''
                    ? self::normalizeTingkatBiaya($cols[7])
                    : 'C';
                $tglLahir = self::normalizeDate($cols[8] ?? null);
                $noRekening = self::nullableString($cols[9] ?? null);
                $namaBank = self::nullableString($cols[10] ?? null);

                // K3-M14: lewati NIP yang sudah ada agar import ulang tidak menggandakan pegawai.
                if ($nip !== null) {
                    $nipDigits = preg_replace('/\D/', '', $nip) ?? '';
                    $dup = $this->db->prepare("SELECT COUNT(*) FROM pegawai WHERE REPLACE(REPLACE(REPLACE(COALESCE(nip,''),'.',''),' ',''),'-','') = ?");
                    $dup->execute([$nipDigits]);
                    if ((int) $dup->fetchColumn() > 0) {
                        continue;
                    }
                }

                $stmt->execute([
                    $nama,
                    $nip,
                    $jabatan,
                    $unitKerja,
                    $tmtCpns,
                    $noHp,
                    $pangkatGol,
                    $tingkatBiaya,
                    $tglLahir,
                    $noRekening,
                    $namaBank,
                ]);
                $imported++;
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

        return $imported;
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
        ]);
        return "\xEF\xBB\xBF" . $header . "\r\n" . $sample . "\r\n";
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
