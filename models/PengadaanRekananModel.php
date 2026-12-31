<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}
if (!class_exists('UploadHelper')) {
    require_once $sarsipRoot . '/helpers/UploadHelper.php';
}

final class PengadaanRekananModel extends Model
{
    public const UPLOAD_SUBDIR = 'pengadaan_rekanan';
    public const MAX_PDF_BYTES = 10 * 1024 * 1024;
    public const ALLOWED_PDF_MIMES = ['application/pdf', 'application/x-pdf'];

    public const KUALIFIKASI_OPTIONS = [
        'kecil' => 'Usaha Mikro / Kecil / Koperasi (K1–K3)',
        'menengah_besar' => 'Usaha Menengah / Besar',
        'non_sbu' => 'Konstruksi Non-SBU',
    ];

    public const JENIS_DOKUMEN_OPTIONS = [
        'NIB' => 'NIB (Nomor Induk Berusaha)',
        'NPWP_PERUSAHAAN' => 'NPWP Perusahaan',
        'AKTA_NOTARIS' => 'Akta Notaris / Perubahan',
        'KTP_DIREKTUR' => 'KTP Direktur / Pimpinan',
        'SIUP' => 'SIUP / Izin Usaha',
        'SBU' => 'SBU (Sertifikat Badan Usaha)',
        'SPPKP' => 'SPPKP / PKP',
        'SPT_TAHUNAN' => 'SPT Tahunan',
        'BUKU_REKENING' => 'Rekening Koran / Buku Tabungan',
        'PEMILIK_MANFAAT' => 'Data Pemilik Manfaat (Beneficial Ownership)',
        'BPJS_KETENAGAKERJAAN' => 'Bukti Registrasi / Iuran BPJS Ketenagakerjaan',
        'ANTI_PINJAM_BENDERA' => 'Surat Pernyataan Anti Pinjam Bendera',
        'LAINNYA' => 'Dokumen Legalitas Lainnya',
    ];

    private const TEXT_FIELDS = [
        'nama_perusahaan' => 200,
        'nama_direktur' => 150,
        'npwp' => 50,
        'pemilik_manfaat' => 200,
        'alamat' => 2000,
        'email' => 100,
        'no_hp' => 30,
        'nama_bank' => 80,
        'no_rekening' => 60,
        'atas_nama_rekening' => 150,
    ];

    public static function uploadDir(): string
    {
        return UPLOADS_DIR . '/' . self::UPLOAD_SUBDIR;
    }

    /**
     * Strict PDF validator: .pdf extension + size + %PDF magic bytes at offset 0 + finfo MIME.
     *
     * @throws InvalidArgumentException
     */
    public static function assertValidPdfFile(string $origName, string $tmpPath, int $maxBytes = self::MAX_PDF_BYTES): void
    {
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            throw new InvalidArgumentException('Berkas legalitas wajib berformat PDF (.pdf).');
        }

        if ($tmpPath === '' || !is_file($tmpPath) || !is_readable($tmpPath)) {
            throw new InvalidArgumentException('Berkas PDF tidak ditemukan atau tidak dapat dibaca.');
        }

        $size = filesize($tmpPath);
        if ($size === false || $size <= 0) {
            throw new InvalidArgumentException('Berkas PDF kosong atau tidak valid.');
        }
        if ($size > $maxBytes) {
            $mb = (int) round($maxBytes / (1024 * 1024));
            throw new InvalidArgumentException("Ukuran berkas PDF melebihi batas maksimum {$mb} MB.");
        }

        $fh = @fopen($tmpPath, 'rb');
        if ($fh === false) {
            throw new InvalidArgumentException('Gagal membaca isi berkas PDF.');
        }
        $magic = (string) fread($fh, 4);
        fclose($fh);
        if ($magic !== '%PDF') {
            throw new InvalidArgumentException('Isi berkas bukan PDF yang sah (magic bytes %PDF tidak ditemukan).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string) ($finfo->file($tmpPath) ?: '')));
        if (!in_array($detectedMime, self::ALLOWED_PDF_MIMES, true)) {
            throw new InvalidArgumentException('Tipe MIME berkas tidak diizinkan untuk dokumen PDF: ' . ($detectedMime !== '' ? $detectedMime : 'tidak diketahui') . '.');
        }
        // K4-I01: delegasikan pemeriksaan struktur & konten aktif PDF ke UploadHelper.
        if (!class_exists('UploadHelper')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/helpers/UploadHelper.php';
        }
        UploadHelper::assertPdfStructure($tmpPath);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $sql = <<<'SQL'
SELECT
    r.*,
    COALESCE(k.jumlah_kontrak, 0) AS jumlah_kontrak,
    COALESCE(k.jumlah_kontrak_batal, 0) AS jumlah_kontrak_batal,
    COALESCE(k.jumlah_kontrak_total, 0) AS jumlah_kontrak_total,
    COALESCE(d.jumlah_dokumen, 0) AS jumlah_dokumen
FROM pengadaan_rekanan r
LEFT JOIN (
    SELECT
        id_rekanan,
        SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS jumlah_kontrak,
        SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS jumlah_kontrak_batal,
        COUNT(*) AS jumlah_kontrak_total
    FROM pengadaan_kontrak
    GROUP BY id_rekanan
) k ON k.id_rekanan = r.id_rekanan
LEFT JOIN (
    SELECT id_rekanan, COUNT(*) AS jumlah_dokumen
    FROM pengadaan_rekanan_dokumen
    GROUP BY id_rekanan
) d ON d.id_rekanan = r.id_rekanan
ORDER BY r.nama_perusahaan ASC, r.id_rekanan ASC
SQL;

        $rows = $this->db->query($sql)->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = <<<'SQL'
SELECT
    r.*,
    COALESCE(k.jumlah_kontrak, 0) AS jumlah_kontrak,
    COALESCE(k.jumlah_kontrak_batal, 0) AS jumlah_kontrak_batal,
    COALESCE(k.jumlah_kontrak_total, 0) AS jumlah_kontrak_total,
    COALESCE(d.jumlah_dokumen, 0) AS jumlah_dokumen
FROM pengadaan_rekanan r
LEFT JOIN (
    SELECT
        id_rekanan,
        SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS jumlah_kontrak,
        SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS jumlah_kontrak_batal,
        COUNT(*) AS jumlah_kontrak_total
    FROM pengadaan_kontrak
    GROUP BY id_rekanan
) k ON k.id_rekanan = r.id_rekanan
LEFT JOIN (
    SELECT id_rekanan, COUNT(*) AS jumlah_dokumen
    FROM pengadaan_rekanan_dokumen
    GROUP BY id_rekanan
) d ON d.id_rekanan = r.id_rekanan
WHERE r.id_rekanan = ?
LIMIT 1
SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function countAllKontrak(int $idRekanan): int
    {
        if ($idRekanan <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_rekanan = ?');
        $stmt->execute([$idRekanan]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByNpwp(string $npwp, int $excludeId = 0): ?array
    {
        $clean = self::cleanText($npwp);
        if ($clean === '') {
            return null;
        }
        $cleanLower = mb_strtolower($clean, 'UTF-8');
        $cleanDigits = preg_replace('/[^0-9]/', '', $clean) ?? '';

        $sql = 'SELECT id_rekanan, nama_perusahaan, npwp FROM pengadaan_rekanan WHERE npwp IS NOT NULL AND TRIM(npwp) <> \'\'';
        $params = [];
        if ($excludeId > 0) {
            $sql .= ' AND id_rekanan <> ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        foreach ($stmt->fetchAll() as $row) {
            $rowClean = self::cleanText((string) ($row['npwp'] ?? ''));
            if ($rowClean === '') {
                continue;
            }
            if (mb_strtolower($rowClean, 'UTF-8') === $cleanLower) {
                return $row;
            }
            $rowDigits = preg_replace('/[^0-9]/', '', $rowClean) ?? '';
            // K4-L04: normalisasi digit juga untuk NPWP < 10 digit.
            if ($cleanDigits !== '' && $rowDigits === $cleanDigits) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $clean = $this->validateVendorPayload($data, null, 0);

        $stmt = $this->db->prepare(
            'INSERT INTO pengadaan_rekanan
                (nama_perusahaan, nama_direktur, npwp, kualifikasi_usaha, pemilik_manfaat, alamat, email, no_hp, nama_bank, no_rekening, atas_nama_rekening)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['nama_perusahaan'],
            $clean['nama_direktur'],
            $clean['npwp'],
            $clean['kualifikasi_usaha'],
            $clean['pemilik_manfaat'],
            $clean['alamat'],
            $clean['email'],
            $clean['no_hp'],
            $clean['nama_bank'],
            $clean['no_rekening'],
            $clean['atas_nama_rekening'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return false;
        }

        $clean = $this->validateVendorPayload($data, $existing, $id);

        $stmt = $this->db->prepare(
            'UPDATE pengadaan_rekanan
             SET nama_perusahaan = ?, nama_direktur = ?, npwp = ?, kualifikasi_usaha = ?, pemilik_manfaat = ?,
                 alamat = ?, email = ?, no_hp = ?, nama_bank = ?, no_rekening = ?, atas_nama_rekening = ?
             WHERE id_rekanan = ?'
        );
        $stmt->execute([
            $clean['nama_perusahaan'],
            $clean['nama_direktur'],
            $clean['npwp'],
            $clean['kualifikasi_usaha'],
            $clean['pemilik_manfaat'],
            $clean['alamat'],
            $clean['email'],
            $clean['no_hp'],
            $clean['nama_bank'],
            $clean['no_rekening'],
            $clean['atas_nama_rekening'],
            $id,
        ]);

        return true;
    }

    /**
     * Delete an unlinked vendor and safely unlink all of its legalitas PDF files after commit.
     * Blocked if referenced by ANY pengadaan_kontrak (including soft-deleted rows).
     *
     * @throws RuntimeException
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $filesToDelete = $this->transaction(static function (PDO $db) use ($id): ?array {
                $chkRek = $db->prepare('SELECT id_rekanan FROM pengadaan_rekanan WHERE id_rekanan = ? FOR UPDATE');
                $chkRek->execute([$id]);
                if ($chkRek->fetchColumn() === false) {
                    return null;
                }

                $chkKon = $db->prepare('SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_rekanan = ?');
                $chkKon->execute([$id]);
                $konCount = (int) $chkKon->fetchColumn();
                if ($konCount > 0) {
                    throw new RuntimeException(
                        "Penyedia tidak dapat dihapus karena masih terhubung dengan {$konCount} paket kontrak (termasuk paket yang dibatalkan)."
                    );
                }

                $docStmt = $db->prepare('SELECT file_path FROM pengadaan_rekanan_dokumen WHERE id_rekanan = ?');
                $docStmt->execute([$id]);
                $files = array_filter(
                    array_map(static fn (mixed $v): string => trim((string) ($v ?? '')), $docStmt->fetchAll(PDO::FETCH_COLUMN)),
                    static fn (string $f): bool => $f !== ''
                );

                $del = $db->prepare('DELETE FROM pengadaan_rekanan WHERE id_rekanan = ?');
                $del->execute([$id]);

                return array_values($files);
            });
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException('Penyedia tidak dapat dihapus karena masih direferensikan oleh paket kontrak.');
            }
            throw $e;
        }

        if ($filesToDelete === null) {
            return false;
        }

        $dir = self::uploadDir();
        foreach ($filesToDelete as $file) {
            UploadHelper::deleteSafe($dir, $file);
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDokumen(int $idRekanan): array
    {
        if ($idRekanan <= 0) {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT id_arsip_rek, id_rekanan, jenis_dokumen, nomor_dokumen, tanggal_dokumen, file_path, created_at
             FROM pengadaan_rekanan_dokumen
             WHERE id_rekanan = ?
             ORDER BY tanggal_dokumen DESC, id_arsip_rek DESC'
        );
        $stmt->execute([$idRekanan]);
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDokumen(int $idArsipRek): ?array
    {
        if ($idArsipRek <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT id_arsip_rek, id_rekanan, jenis_dokumen, nomor_dokumen, tanggal_dokumen, file_path, created_at
             FROM pengadaan_rekanan_dokumen
             WHERE id_arsip_rek = ?
             LIMIT 1'
        );
        $stmt->execute([$idArsipRek]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addDokumen(int $idRekanan, array $data, ?string $storedFilename = null): int
    {
        if ($idRekanan <= 0 || $this->find($idRekanan) === null) {
            throw new InvalidArgumentException('Data penyedia tidak ditemukan.');
        }

        $clean = $this->validateDokumenPayload($data, null);
        $fileRaw = $storedFilename ?? (isset($data['file_path']) ? (string) $data['file_path'] : null);
        $filePath = self::sanitizeStoredFilename($fileRaw);

        $stmt = $this->db->prepare(
            'INSERT INTO pengadaan_rekanan_dokumen
                (id_rekanan, jenis_dokumen, nomor_dokumen, tanggal_dokumen, file_path)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $idRekanan,
            $clean['jenis_dokumen'],
            $clean['nomor_dokumen'],
            $clean['tanggal_dokumen'],
            $filePath,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateDokumen(int $idArsipRek, array $data, ?string $newStoredFilename = null): bool
    {
        $existing = $this->findDokumen($idArsipRek);
        if ($existing === null) {
            return false;
        }

        $clean = $this->validateDokumenPayload($data, $existing);
        $oldFile = trim((string) ($existing['file_path'] ?? ''));
        $replacingFile = ($newStoredFilename !== null && trim($newStoredFilename) !== '');
        $nextFile = $replacingFile
            ? self::sanitizeStoredFilename($newStoredFilename)
            : ($oldFile !== '' ? $oldFile : null);

        $stmt = $this->db->prepare(
            'UPDATE pengadaan_rekanan_dokumen
             SET jenis_dokumen = ?, nomor_dokumen = ?, tanggal_dokumen = ?, file_path = ?
             WHERE id_arsip_rek = ?'
        );
        $stmt->execute([
            $clean['jenis_dokumen'],
            $clean['nomor_dokumen'],
            $clean['tanggal_dokumen'],
            $nextFile,
            $idArsipRek,
        ]);

        if ($replacingFile && $oldFile !== '' && $oldFile !== $nextFile) {
            UploadHelper::deleteSafe(self::uploadDir(), $oldFile);
        }

        return true;
    }

    public function deleteDokumen(int $idArsipRek): bool
    {
        $existing = $this->findDokumen($idArsipRek);
        if ($existing === null) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM pengadaan_rekanan_dokumen WHERE id_arsip_rek = ?');
        $stmt->execute([$idArsipRek]);

        if ($stmt->rowCount() <= 0) {
            return false;
        }

        $oldFile = trim((string) ($existing['file_path'] ?? ''));
        if ($oldFile !== '') {
            UploadHelper::deleteSafe(self::uploadDir(), $oldFile);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array<string, ?string>
     */
    private function validateVendorPayload(array $data, ?array $existing, int $excludeId): array
    {
        $values = [];
        foreach (self::TEXT_FIELDS as $field => $maxLen) {
            if (array_key_exists($field, $data)) {
                $raw = (string) ($data[$field] ?? '');
            } elseif ($existing !== null) {
                $raw = (string) ($existing[$field] ?? '');
            } else {
                $raw = '';
            }
            $cleaned = self::cleanText($raw);
            if ($cleaned !== '' && mb_strlen($cleaned, 'UTF-8') > $maxLen) {
                throw new InvalidArgumentException("Kolom {$field} maksimal {$maxLen} karakter.");
            }
            $values[$field] = $cleaned !== '' ? $cleaned : null;
        }

        if ($values['nama_perusahaan'] === null) {
            throw new InvalidArgumentException('Nama perusahaan wajib diisi.');
        }
        if ($values['nama_direktur'] === null) {
            throw new InvalidArgumentException('Nama direktur / pimpinan wajib diisi.');
        }
        if ($values['email'] !== null && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format alamat email tidak valid.');
        }
        if ($values['npwp'] !== null) {
            $dup = $this->findByNpwp($values['npwp'], $excludeId);
            if ($dup !== null) {
                $dupName = (string) ($dup['nama_perusahaan'] ?? 'penyedia lain');
                throw new InvalidArgumentException("NPWP sudah terdaftar pada penyedia {$dupName}.");
            }
        }

        $kualRaw = array_key_exists('kualifikasi_usaha', $data)
            ? strtolower(trim((string) ($data['kualifikasi_usaha'] ?? '')))
            : strtolower(trim((string) ($existing['kualifikasi_usaha'] ?? 'kecil')));
        if ($kualRaw === '') {
            $kualRaw = 'kecil';
        }
        if (!isset(self::KUALIFIKASI_OPTIONS[$kualRaw])) {
            throw new InvalidArgumentException('Kualifikasi usaha penyedia tidak valid.');
        }
        $values['kualifikasi_usaha'] = $kualRaw;

        return $values;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     * @return array{jenis_dokumen: string, nomor_dokumen: ?string, tanggal_dokumen: ?string}
     */
    private function validateDokumenPayload(array $data, ?array $existing): array
    {
        $jenisRaw = array_key_exists('jenis_dokumen', $data)
            ? (string) ($data['jenis_dokumen'] ?? '')
            : (string) ($existing['jenis_dokumen'] ?? '');
        $jenis = self::cleanText($jenisRaw);
        if ($jenis === '') {
            throw new InvalidArgumentException('Jenis dokumen legalitas wajib diisi.');
        }
        if (mb_strlen($jenis, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Jenis dokumen maksimal 100 karakter.');
        }

        $nomorRaw = array_key_exists('nomor_dokumen', $data)
            ? (string) ($data['nomor_dokumen'] ?? '')
            : (string) ($existing['nomor_dokumen'] ?? '');
        $nomor = self::cleanText($nomorRaw);
        if (mb_strlen($nomor, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Nomor dokumen maksimal 100 karakter.');
        }

        $tglRaw = array_key_exists('tanggal_dokumen', $data)
            ? (string) ($data['tanggal_dokumen'] ?? '')
            : (string) ($existing['tanggal_dokumen'] ?? '');
        $tgl = self::cleanText($tglRaw);
        if ($tgl !== '') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) !== 1) {
                throw new InvalidArgumentException('Format tanggal dokumen harus YYYY-MM-DD.');
            }
            [$y, $m, $d] = array_map('intval', explode('-', $tgl));
            if (!checkdate($m, $d, $y)) {
                throw new InvalidArgumentException('Tanggal dokumen tidak valid.');
            }
        }

        return [
            'jenis_dokumen' => $jenis,
            'nomor_dokumen' => $nomor !== '' ? $nomor : null,
            'tanggal_dokumen' => $tgl !== '' ? $tgl : null,
        ];
    }

    private static function cleanText(string $value): string
    {
        return trim(PengadaanTextRuns::stripInvisible($value));
    }

    private static function sanitizeStoredFilename(?string $filename): ?string
    {
        $clean = trim((string) ($filename ?? ''));
        if ($clean === '') {
            return null;
        }
        if (
            str_contains($clean, "\0")
            || str_contains($clean, '/')
            || str_contains($clean, '\\')
            || str_contains($clean, '..')
            || str_starts_with($clean, '.')
            || basename($clean) !== $clean
            || strtolower(pathinfo($clean, PATHINFO_EXTENSION)) !== 'pdf'
        ) {
            throw new InvalidArgumentException('Nama berkas PDF tersimpan tidak valid.');
        }
        return $clean;
    }
}
