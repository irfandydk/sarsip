<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}
if (!class_exists('UploadHelper')) {
    require_once $sarsipRoot . '/helpers/UploadHelper.php';
}
if (!class_exists('PengadaanRekananModel')) {
    require_once $sarsipRoot . '/models/PengadaanRekananModel.php';
}
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}
if (!class_exists('PengadaanPenomoranService')) {
    require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
}

final class PengadaanDokumenModel extends Model
{
    public const ARSIP_UPLOAD_SUBDIR = 'pengadaan_arsip';
    public const MAX_PDF_BYTES = 20 * 1024 * 1024;
    public const ALLOWED_PDF_MIMES = ['application/pdf', 'application/x-pdf'];
    public const ALLOWED_PERISTIWA = ['hapus', 'ganti_pdf', 'pembersihan', 'ganti_nomor', 'batal_kontrak', 'pulih_kontrak', 'hapus_nomor'];

    public static function uploadDir(): string
    {
        return UPLOADS_DIR . '/' . self::ARSIP_UPLOAD_SUBDIR;
    }

    /**
     * Reuse strict PDF validator (.pdf extension + size + %PDF magic bytes + finfo MIME).
     */
    public static function assertValidPdfFile(string $origName, string $tmpPath, int $maxBytes = self::MAX_PDF_BYTES): void
    {
        PengadaanRekananModel::assertValidPdfFile($origName, $tmpPath, $maxBytes);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByKontrak(int $idKontrak): array
    {
        if ($idKontrak <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT d.*, ps.status_terpakai AS penomoran_status
             FROM pengadaan_dokumen d
             LEFT JOIN penomoran_surat ps ON ps.id_penomoran = d.id_penomoran
             WHERE d.id_kontrak = ?
             ORDER BY d.id_dokumen ASC'
        );
        $stmt->execute([$idKontrak]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!is_array($rows)) {
            return [];
        }

        usort($rows, static function (array $a, array $b): int {
            $ua = PengadaanPenomoranService::resolveDocInfo((string) ($a['kode_dokumen'] ?? ''))['urutan'] ?? 99;
            $ub = PengadaanPenomoranService::resolveDocInfo((string) ($b['kode_dokumen'] ?? ''))['urutan'] ?? 99;
            if ($ua !== $ub) {
                return $ua <=> $ub;
            }
            return ((int) ($a['id_dokumen'] ?? 0)) <=> ((int) ($b['id_dokumen'] ?? 0));
        });

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByKode(int $idKontrak, string $kode): ?array
    {
        $cleanKode = strtoupper(trim($kode));
        if ($idKontrak <= 0 || $cleanKode === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT d.*, ps.status_terpakai AS penomoran_status
             FROM pengadaan_dokumen d
             LEFT JOIN penomoran_surat ps ON ps.id_penomoran = d.id_penomoran
             WHERE d.id_kontrak = ? AND d.kode_dokumen = ?
             LIMIT 1'
        );
        $stmt->execute([$idKontrak, $cleanKode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRiwayat(int $idKontrak): array
    {
        if ($idKontrak <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT rw.*, u.nama_lengkap AS dicatat_oleh_nama
             FROM pengadaan_dokumen_riwayat rw
             LEFT JOIN users u ON u.id_user = rw.dicatat_oleh
             WHERE rw.id_kontrak = ?
             ORDER BY rw.dicatat_pada DESC, rw.id_riwayat DESC'
        );
        $stmt->execute([$idKontrak]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /**
     * Append an audit snapshot row to pengadaan_dokumen_riwayat.
     *
     * @param array<string, mixed> $doc
     */
    public function recordRiwayat(array $doc, string $peristiwa, ?string $alasan, int $userId, ?PDO $existingPdo = null): void
    {
        $cleanPeristiwa = strtolower(trim($peristiwa));
        if (!in_array($cleanPeristiwa, self::ALLOWED_PERISTIWA, true)) {
            throw new InvalidArgumentException("Peristiwa riwayat tidak valid: {$peristiwa}");
        }

        $idKontrak = (int) ($doc['id_kontrak'] ?? 0);
        $kodeDokumen = strtoupper(trim((string) ($doc['kode_dokumen'] ?? '')));
        if ($idKontrak <= 0 || $kodeDokumen === '') {
            throw new InvalidArgumentException('Data dokumen untuk riwayat tidak lengkap.');
        }

        $idDokumen = isset($doc['id_dokumen']) && (int) $doc['id_dokumen'] > 0 ? (int) $doc['id_dokumen'] : null;
        $nomorDok = trim(PengadaanTextRuns::stripInvisible((string) ($doc['nomor_dokumen'] ?? '')));
        $tglDok = trim((string) ($doc['tanggal_dokumen'] ?? ''));
        $filePdf = trim((string) ($doc['file_pdf'] ?? ''));

        $cleanAlasan = trim(PengadaanTextRuns::stripInvisible((string) ($alasan ?? '')));
        if (mb_strlen($cleanAlasan, 'UTF-8') > 255) {
            $cleanAlasan = mb_substr($cleanAlasan, 0, 255, 'UTF-8');
        }

        $pdo = $existingPdo ?? $this->db;
        $stmt = $pdo->prepare(
            'INSERT INTO pengadaan_dokumen_riwayat
                (id_dokumen, id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, file_pdf, peristiwa, alasan, dicatat_oleh, dicatat_pada)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $idDokumen,
            $idKontrak,
            $kodeDokumen,
            $nomorDok !== '' ? $nomorDok : null,
            ($tglDok !== '' && $tglDok !== '0000-00-00') ? $tglDok : null,
            $filePdf !== '' ? $filePdf : null,
            $cleanPeristiwa,
            $cleanAlasan !== '' ? $cleanAlasan : null,
            $userId > 0 ? $userId : null,
        ]);
    }

    /**
     * Attach or replace the signed archived PDF for a contract document.
     * Replacing snapshots the previous row into pengadaan_dokumen_riwayat (peristiwa='ganti_pdf')
     * and NEVER deletes the previous physical PDF file.
     *
     * @return array<string, mixed>
     */
    public function attachSignedPdf(int $idKontrak, string $kode, string $storedFilename, int $userId, ?string $alasan = null): array
    {
        $cleanKode = strtoupper(trim($kode));
        $cleanFile = self::sanitizeStoredPdfFilename($storedFilename);

        if ($idKontrak <= 0 || $cleanKode === '') {
            throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
        }

        return $this->transaction(function (PDO $pdo) use ($idKontrak, $cleanKode, $cleanFile, $userId, $alasan): array {
            $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1 FOR UPDATE');
            $kStmt->execute([$idKontrak]);
            $kontrak = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($kontrak)) {
                throw new RuntimeException('Paket kontrak tidak ditemukan.');
            }
            if ($kontrak['deleted_at'] !== null) {
                throw new RuntimeException('Paket kontrak sudah dibatalkan dan tidak dapat menerima unggahan PDF sah.');
            }
            if (!PengadaanKategoriService::kodeBerlaku($kontrak, $cleanKode)) {
                throw new InvalidArgumentException("Dokumen {$cleanKode} tidak berlaku untuk paket kontrak ini.");
            }

            $dStmt = $pdo->prepare(
                'SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? LIMIT 1 FOR UPDATE'
            );
            $dStmt->execute([$idKontrak, $cleanKode]);
            $existing = $dStmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($existing)) {
                $prevPdf = trim((string) ($existing['file_pdf'] ?? ''));
                if ($prevPdf !== '') {
                    $note = trim(PengadaanTextRuns::stripInvisible((string) ($alasan ?? '')));
                    $this->recordRiwayat(
                        $existing,
                        'ganti_pdf',
                        $note !== '' ? $note : 'PDF sah diganti dengan unggahan baru.',
                        $userId,
                        $pdo
                    );
                }
                $pdo->prepare('UPDATE pengadaan_dokumen SET file_pdf = ? WHERE id_dokumen = ?')
                    ->execute([$cleanFile, (int) $existing['id_dokumen']]);
                $idDok = (int) $existing['id_dokumen'];
            } else {
                $info = PengadaanPenomoranService::resolveDocInfo($cleanKode);
                $terminKe = $info['is_termin'] ? (int) $info['termin_ke'] : null;
                $idTermin = null;
                if ($terminKe !== null) {
                    $tStmt = $pdo->prepare('SELECT id_termin FROM pengadaan_kontrak_termin WHERE id_kontrak = ? AND termin_ke = ? LIMIT 1');
                    $tStmt->execute([$idKontrak, $terminKe]);
                    $tid = $tStmt->fetchColumn();
                    $idTermin = ($tid !== false && (int) $tid > 0) ? (int) $tid : null;
                }
                $defaultDate = PengadaanPenomoranService::calculateDefaultDate($cleanKode, $kontrak, $pdo);
                $pdo->prepare(
                    'INSERT INTO pengadaan_dokumen
                        (id_kontrak, id_termin, termin_ke, kode_dokumen, id_penomoran, nomor_dokumen, tanggal_dokumen, file_pdf)
                     VALUES (?, ?, ?, ?, NULL, NULL, ?, ?)'
                )->execute([$idKontrak, $idTermin, $terminKe, $cleanKode, $defaultDate, $cleanFile]);
                $idDok = (int) $pdo->lastInsertId();
            }

            $outStmt = $pdo->prepare('SELECT * FROM pengadaan_dokumen WHERE id_dokumen = ? LIMIT 1');
            $outStmt->execute([$idDok]);
            $updated = $outStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($updated)) {
                throw new RuntimeException('Gagal memuat ulang data dokumen setelah mengunggah PDF sah.');
            }
            return $updated;
        });
    }

    /**
     * Detach active signed PDF from a contract document (administrator only).
     * Records snapshot into pengadaan_dokumen_riwayat (peristiwa='hapus') and preserves the
     * physical file on disk so the Riwayat Arsip preview link (&history=1) stays functional.
     *
     * @return array<string, mixed>
     */
    public function removeSignedPdf(int $idKontrak, string $kode, int $userId, ?string $alasan = null): array
    {
        $cleanKode = strtoupper(trim($kode));
        if ($idKontrak <= 0 || $cleanKode === '') {
            throw new InvalidArgumentException('ID kontrak dan kode dokumen wajib diisi.');
        }

        return $this->transaction(function (PDO $pdo) use ($idKontrak, $cleanKode, $userId, $alasan): array {
            // K4-L02: kontrak yang sudah dibatalkan (soft-delete) tidak boleh diubah arsip PDF-nya.
            $kStmt = $pdo->prepare('SELECT deleted_at FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
            $kStmt->execute([$idKontrak]);
            $kRow = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($kRow)) {
                throw new InvalidArgumentException('Kontrak tidak ditemukan.');
            }
            if (!empty($kRow['deleted_at'])) {
                throw new InvalidArgumentException('Kontrak sudah dibatalkan; PDF sah tidak dapat dihapus atau diubah.');
            }

            $dStmt = $pdo->prepare(
                'SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? LIMIT 1 FOR UPDATE'
            );
            $dStmt->execute([$idKontrak, $cleanKode]);
            $existing = $dStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing) || trim((string) ($existing['file_pdf'] ?? '')) === '') {
                throw new InvalidArgumentException("PDF sah untuk dokumen {$cleanKode} tidak ditemukan.");
            }

            $note = trim(PengadaanTextRuns::stripInvisible((string) ($alasan ?? '')));
            $this->recordRiwayat(
                $existing,
                'hapus',
                $note !== '' ? $note : 'PDF sah dihapus dari arsip aktif oleh Administrator.',
                $userId,
                $pdo
            );

            $pdo->prepare('UPDATE pengadaan_dokumen SET file_pdf = NULL WHERE id_dokumen = ?')
                ->execute([(int) $existing['id_dokumen']]);

            return $existing;
        });
    }

    private static function sanitizeStoredPdfFilename(string $filename): string
    {
        $clean = trim($filename);
        if (
            $clean === ''
            || str_contains($clean, "\0")
            || str_contains($clean, '/')
            || str_contains($clean, '\\')
            || str_contains($clean, '..')
            || str_starts_with($clean, '.')
            || basename($clean) !== $clean
            || strtolower(pathinfo($clean, PATHINFO_EXTENSION)) !== 'pdf'
        ) {
            throw new InvalidArgumentException('Nama berkas PDF arsip tidak valid.');
        }
        return $clean;
    }
}
