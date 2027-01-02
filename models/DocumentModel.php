<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('RetentionService')) {
    require_once $sarsipRoot . '/services/RetentionService.php';
}
if (!class_exists('DocSignerModel')) {
    require_once $sarsipRoot . '/models/DocSignerModel.php';
}
if (!class_exists('NumberingHelper')) {
    require_once $sarsipRoot . '/helpers/NumberingHelper.php';
}
if (!class_exists('JenisNaskahModel')) {
    require_once $sarsipRoot . '/models/JenisNaskahModel.php';
}

final class DocumentModel extends Model
{
    private const SKKAAD_LIST = [
        'Biasa',
        'Terbatas',
        'Rahasia',
        'Sangat Rahasia',
    ];

    private const NASIB_LIST = [
        'musnah',
        'permanen',
        'dinilai_kembali',
        'berkas_perseorangan',
    ];

    /**
     * Find a single document record with uploader name, berkas summary, and signer summary counts.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $idDoc): ?array
    {
        if ($idDoc <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT d.id_doc, d.id_user, d.id_penomoran, d.id_berkas, d.no_item_arsip,
                    d.judul, d.asal_surat, d.tujuan_surat,
                    d.nomor_surat, d.tgl_surat, d.tgl_terima, d.kategori, d.kode_klasifikasi,
                    d.uraian_informasi, d.jumlah_lembar, d.media_arsip, d.skkaad, d.is_vital, d.id_jra,
                    d.visibility, d.file_path, d.file_hash, d.signed_file_hash,
                    d.created_at, d.tgl_retensi, d.tgl_retensi_inaktif, d.nasib_akhir, d.status_retensi,
                    b.no_berkas AS berkas_no_berkas, b.grup_primer AS berkas_grup_primer,
                    b.judul_berkas AS berkas_judul, b.status_berkas AS berkas_status,
                    b.tgl_akhir_aktif AS berkas_tgl_akhir_aktif, b.tgl_akhir_inaktif AS berkas_tgl_akhir_inaktif,
                    b.nasib_akhir AS berkas_nasib_akhir, b.status_penyusutan AS berkas_status_penyusutan,
                    u.nama_lengkap AS nama_pengunggah,
                    COALESCE(sc.total_signers, 0) AS total_signers,
                    COALESCE(sc.signed_count, 0) AS signed_count,
                    COALESCE(sc.pending_count, 0) AS pending_count
             FROM documents d
             LEFT JOIN arsip_berkas b ON b.id_berkas = d.id_berkas
             LEFT JOIN users u ON u.id_user = d.id_user
             LEFT JOIN (
                 SELECT id_doc,
                        COUNT(*) AS total_signers,
                        SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) AS signed_count,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count
                 FROM doc_signers
                 GROUP BY id_doc
             ) sc ON sc.id_doc = d.id_doc
             WHERE d.id_doc = ?
             LIMIT 1"
        );
        $stmt->execute([$idDoc]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Mode 1: Save an internal archive linked atomically to an unused penomoran_surat row.
     * Marks penomoran_surat.status_terpakai = 'sudah' and computes SHA-256 file_hash.
     * kode_klasifikasi remains locked to penomoran_surat.
     *
     * @param array<string, mixed> $data
     */
    public function createFromPenomoran(array $data, int $idPenomoran, int $userId): int
    {
        if ($idPenomoran <= 0) {
            throw new InvalidArgumentException('Pilih nomor surat internal dari daftar Penomoran Surat.');
        }

        $filePath = self::validateSafeFilename((string) ($data['file_path'] ?? ''));
        $fileHash = $this->resolveFileHash($filePath, isset($data['file_hash']) ? (string) $data['file_hash'] : null);
        $meta = self::extractCreateArchiveMeta($data);
        $visibility = self::resolveCreateVisibility($data, $meta['skkaad']);
        $pejabatTtd = (isset($data['pejabat_ttd']) && is_array($data['pejabat_ttd'])) ? $data['pejabat_ttd'] : [];

        return $this->transaction(function (PDO $db) use (
            $data,
            $idPenomoran,
            $userId,
            $filePath,
            $fileHash,
            $meta,
            $visibility,
            $pejabatTtd
        ): int {
            $penStmt = $db->prepare(
                'SELECT id_penomoran, nomor_surat, tanggal, perihal, tujuan_surat, kategori, kode_klasifikasi, status_terpakai
                 FROM penomoran_surat
                 WHERE id_penomoran = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $penStmt->execute([$idPenomoran]);
            $pen = $penStmt->fetch();

            if (!is_array($pen)) {
                throw new InvalidArgumentException('Data penomoran surat tidak ditemukan.');
            }
            if (NumberingHelper::isSuratMasuk((string) ($pen['kategori'] ?? ''))) {
                throw new InvalidArgumentException('Surat Masuk tidak menggunakan penomoran internal. Gunakan Mode 2.');
            }
            if ((string) ($pen['status_terpakai'] ?? '') === 'sudah') {
                throw new InvalidArgumentException('Nomor surat ini sudah terpakai pada dokumen arsip lain.');
            }

            $nomorSurat = trim((string) ($pen['nomor_surat'] ?? ''));
            $kategori = trim((string) ($pen['kategori'] ?? ''));
            // Mode 1 locks kode_klasifikasi to penomoran_surat as single source of truth
            $kodeKlas = trim((string) ($pen['kode_klasifikasi'] ?? ''));
            $tglSurat = trim((string) ($data['tgl_surat'] ?? ''));
            if ($tglSurat === '') {
                $tglSurat = trim((string) ($pen['tanggal'] ?? RetentionService::todayWita()));
            }
            if (!RetentionService::isValidDate($tglSurat)) {
                throw new InvalidArgumentException('Tanggal surat tidak valid (format YYYY-MM-DD).');
            }

            $judul = trim((string) ($data['judul'] ?? ''));
            if ($judul === '') {
                $judul = trim((string) ($pen['perihal'] ?? ''));
            }
            if ($judul === '') {
                throw new InvalidArgumentException('Perihal / judul dokumen wajib diisi.');
            }

            $tujuan = trim((string) ($data['tujuan_surat'] ?? ''));
            if ($tujuan === '') {
                $tujuan = trim((string) ($pen['tujuan_surat'] ?? ''));
            }
            $jenisMetaStmt = $db->prepare(
                'SELECT butuh_tujuan FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1'
            );
            $jenisMetaStmt->execute([$kategori]);
            $butuhTujuanRaw = $jenisMetaStmt->fetchColumn();
            if ($butuhTujuanRaw !== false && (int) $butuhTujuanRaw === 0) {
                $tujuan = '';
            }
            // Internal naskah never stores sender (asal_surat) or received date (tgl_terima)
            $asal = null;

            $tglRetensi = $this->resolveRetentionFromInput($data, $tglSurat);
            $statusRetensi = RetentionService::statusForDate($tglRetensi);

            $ins = $db->prepare(
                'INSERT INTO documents
                 (id_user, id_penomoran, judul, asal_surat, tujuan_surat, nomor_surat, tgl_surat, tgl_terima,
                  kategori, kode_klasifikasi, uraian_informasi, jumlah_lembar, media_arsip, skkaad, is_vital,
                  id_jra, visibility, file_path, file_hash, tgl_retensi, tgl_retensi_inaktif, nasib_akhir, status_retensi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $userId > 0 ? $userId : null,
                $idPenomoran,
                mb_substr($judul, 0, 200),
                $asal !== null ? mb_substr($asal, 0, 150) : null,
                $tujuan !== '' ? mb_substr($tujuan, 0, 150) : null,
                mb_substr($nomorSurat, 0, 100),
                $tglSurat,
                mb_substr($kategori, 0, 100),
                $kodeKlas !== '' ? mb_substr($kodeKlas, 0, 50) : null,
                $meta['uraian_informasi'],
                $meta['jumlah_lembar'],
                $meta['media_arsip'],
                $meta['skkaad'],
                $meta['is_vital'],
                $meta['id_jra'],
                $visibility,
                $filePath,
                $fileHash,
                $tglRetensi,
                $meta['tgl_retensi_inaktif'],
                $meta['nasib_akhir'],
                $statusRetensi,
            ]);
            $docId = (int) $db->lastInsertId();

            $updPen = $db->prepare("UPDATE penomoran_surat SET status_terpakai = 'sudah' WHERE id_penomoran = ?");
            $updPen->execute([$idPenomoran]);

            if ($pejabatTtd !== []) {
                (new DocSignerModel($db))->syncPending($docId, $pejabatTtd);
            }

            return $docId;
        });
    }

    /**
     * Mode 2: Save an external incoming letter (Surat Masuk) without touching penomoran_surat.
     *
     * @param array<string, mixed> $data
     */
    public function createSuratMasuk(array $data, int $userId): int
    {
        $nomorSurat = trim((string) ($data['nomor_surat'] ?? ''));
        if ($nomorSurat === '') {
            throw new InvalidArgumentException('Nomor surat pengirim wajib diisi untuk Surat Masuk.');
        }

        $tglSurat = trim((string) ($data['tgl_surat'] ?? ''));
        if (!RetentionService::isValidDate($tglSurat)) {
            throw new InvalidArgumentException('Tanggal surat tidak valid (format YYYY-MM-DD).');
        }

        $tglTerima = trim((string) ($data['tgl_terima'] ?? ''));
        if (!RetentionService::isValidDate($tglTerima)) {
            throw new InvalidArgumentException('Tanggal terima wajib diisi (format YYYY-MM-DD).');
        }

        $asalSurat = trim((string) ($data['asal_surat'] ?? ''));
        if ($asalSurat === '') {
            throw new InvalidArgumentException('Asal surat / pengirim wajib diisi untuk Surat Masuk.');
        }

        $judul = trim((string) ($data['judul'] ?? ''));
        if ($judul === '') {
            throw new InvalidArgumentException('Perihal / judul Surat Masuk wajib diisi.');
        }

        $kodeKlas = trim((string) ($data['kode_klasifikasi'] ?? ''));
        // Surat Masuk never stores internal recipient (tujuan_surat) or QR signers (pejabat_ttd)
        $tujuan = null;
        $meta = self::extractCreateArchiveMeta($data);
        $visibility = self::resolveCreateVisibility($data, $meta['skkaad']);
        $filePath = self::validateSafeFilename((string) ($data['file_path'] ?? ''));
        $fileHash = $this->resolveFileHash($filePath, isset($data['file_hash']) ? (string) $data['file_hash'] : null);
        $tglRetensi = $this->resolveRetentionFromInput($data, $tglSurat);
        $statusRetensi = RetentionService::statusForDate($tglRetensi);
        $pejabatTtd = [];

        return $this->transaction(static function (PDO $db) use (
            $userId,
            $judul,
            $asalSurat,
            $tujuan,
            $nomorSurat,
            $tglSurat,
            $tglTerima,
            $kodeKlas,
            $meta,
            $visibility,
            $filePath,
            $fileHash,
            $tglRetensi,
            $statusRetensi,
            $pejabatTtd
        ): int {
            $ins = $db->prepare(
                "INSERT INTO documents
                 (id_user, judul, asal_surat, tujuan_surat, nomor_surat, tgl_surat, tgl_terima,
                  kategori, kode_klasifikasi, uraian_informasi, jumlah_lembar, media_arsip, skkaad, is_vital,
                  id_jra, visibility, file_path, file_hash, tgl_retensi, tgl_retensi_inaktif, nasib_akhir, status_retensi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Surat Masuk', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->execute([
                $userId > 0 ? $userId : null,
                mb_substr($judul, 0, 200),
                mb_substr($asalSurat, 0, 150),
                $tujuan !== null ? mb_substr($tujuan, 0, 150) : null,
                mb_substr($nomorSurat, 0, 100),
                $tglSurat,
                $tglTerima,
                $kodeKlas !== '' ? mb_substr($kodeKlas, 0, 50) : null,
                $meta['uraian_informasi'],
                $meta['jumlah_lembar'],
                $meta['media_arsip'],
                $meta['skkaad'],
                $meta['is_vital'],
                $meta['id_jra'],
                $visibility,
                $filePath,
                $fileHash,
                $tglRetensi,
                $meta['tgl_retensi_inaktif'],
                $meta['nasib_akhir'],
                $statusRetensi,
            ]);
            $docId = (int) $db->lastInsertId();

            if ($pejabatTtd !== []) {
                (new DocSignerModel($db))->syncPending($docId, $pejabatTtd);
            }

            return $docId;
        });
    }

    /**
     * Update document metadata, optional replacement PDF, optional retention adjustment, and optional signers.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $idDoc, array $data): bool
    {
        $existing = $this->find($idDoc);
        if ($existing === null) {
            return false;
        }

        $parentPenyusutan = strtolower(trim((string) ($existing['berkas_status_penyusutan'] ?? '')));
        if ($parentPenyusutan === 'musnah') {
            throw new InvalidArgumentException(
                "Dokumen di dalam berkas berstatus 'musnah' (final) tidak dapat diubah."
            );
        }
        if ($parentPenyusutan === 'dipindahkan') {
            throw new InvalidArgumentException(
                'Dokumen di dalam berkas yang sudah dipindahkan (BA disahkan) tidak dapat diubah.'
            );
        }
        $parentBerkasId = !empty($existing['id_berkas']) ? (int) $existing['id_berkas'] : 0;
        if ($parentBerkasId > 0) {
            $baChk = $this->db->prepare(
                'SELECT p.status FROM arsip_berkas b
                 INNER JOIN arsip_pemindahan p ON p.id_pemindahan = b.id_pemindahan
                 WHERE b.id_berkas = ? LIMIT 1'
            );
            $baChk->execute([$parentBerkasId]);
            $baStatus = $baChk->fetchColumn();
            if ($baStatus !== false && strtolower(trim((string) $baStatus)) === 'disahkan') {
                throw new InvalidArgumentException(
                    'Dokumen terikat pada Berita Acara Pemindahan yang sudah disahkan dan tidak dapat diubah.'
                );
            }
        }

        $nomorSurat = array_key_exists('nomor_surat', $data)
            ? trim((string) $data['nomor_surat'])
            : (string) ($existing['nomor_surat'] ?? '');
        $judul = array_key_exists('judul', $data)
            ? trim((string) $data['judul'])
            : (string) ($existing['judul'] ?? '');
        $kategori = array_key_exists('kategori', $data)
            ? trim((string) $data['kategori'])
            : (string) ($existing['kategori'] ?? '');

        if ($nomorSurat === '' || $judul === '' || $kategori === '') {
            throw new InvalidArgumentException('Nomor surat, perihal/judul, dan kategori wajib diisi.');
        }

        $tglSurat = array_key_exists('tgl_surat', $data)
            ? trim((string) $data['tgl_surat'])
            : (string) ($existing['tgl_surat'] ?? '');
        if (!RetentionService::isValidDate($tglSurat)) {
            throw new InvalidArgumentException('Tanggal surat tidak valid (format YYYY-MM-DD).');
        }

        $tglTerima = $existing['tgl_terima'] ?? null;
        if (array_key_exists('tgl_terima', $data)) {
            $rawTerima = trim((string) $data['tgl_terima']);
            if ($rawTerima === '') {
                $tglTerima = null;
            } elseif (RetentionService::isValidDate($rawTerima)) {
                $tglTerima = $rawTerima;
            } else {
                throw new InvalidArgumentException('Tanggal terima tidak valid (format YYYY-MM-DD).');
            }
        }

        $asal = array_key_exists('asal_surat', $data)
            ? self::nullableString($data['asal_surat'])
            : ($existing['asal_surat'] ?? null);
        $tujuan = array_key_exists('tujuan_surat', $data)
            ? self::nullableString($data['tujuan_surat'])
            : ($existing['tujuan_surat'] ?? null);
        $kodeKlas = array_key_exists('kode_klasifikasi', $data)
            ? self::nullableString($data['kode_klasifikasi'])
            : ($existing['kode_klasifikasi'] ?? null);

        $oldSkkaad = trim((string) ($existing['skkaad'] ?? 'Biasa'));
        $skkaad = array_key_exists('skkaad', $data) && trim((string) $data['skkaad']) !== ''
            ? self::normalizeSkkaad((string) $data['skkaad'])
            : $oldSkkaad;
        $skkaadChanged = array_key_exists('skkaad', $data) && $skkaad !== $oldSkkaad;

        if (array_key_exists('visibility', $data) && trim((string) $data['visibility']) !== '') {
            $visibility = self::normalizeVisibility((string) $data['visibility']);
        } elseif ($skkaadChanged && in_array($skkaad, ['Rahasia', 'Sangat Rahasia'], true)) {
            $visibility = 'private';
        } else {
            $visibility = self::normalizeVisibility((string) ($existing['visibility'] ?? 'public'));
        }

        $uraianInformasi = array_key_exists('uraian_informasi', $data)
            ? self::nullableString($data['uraian_informasi'])
            : ($existing['uraian_informasi'] ?? null);
        $jumlahLembar = array_key_exists('jumlah_lembar', $data)
            ? max(1, (int) $data['jumlah_lembar'])
            : max(1, (int) ($existing['jumlah_lembar'] ?? 1));
        $mediaArsip = array_key_exists('media_arsip', $data)
            ? self::normalizeMediaArsip($data['media_arsip'])
            : self::normalizeMediaArsip($existing['media_arsip'] ?? 'Tekstual');
        $isVital = array_key_exists('is_vital', $data)
            ? (!empty($data['is_vital']) ? 1 : 0)
            : (int) ($existing['is_vital'] ?? 0);
        $idJra = array_key_exists('id_jra', $data)
            ? self::normalizeNullablePositiveInt($data['id_jra'])
            : ($existing['id_jra'] !== null ? (int) $existing['id_jra'] : null);
        $tglRetensiInaktif = array_key_exists('tgl_retensi_inaktif', $data)
            ? self::normalizeNullableDate($data['tgl_retensi_inaktif'], 'Tanggal retensi inaktif')
            : ($existing['tgl_retensi_inaktif'] ?? null);
        $nasibAkhir = array_key_exists('nasib_akhir', $data)
            ? self::normalizeNullableNasib($data['nasib_akhir'])
            : ($existing['nasib_akhir'] ?? null);

        $oldFilePath = (string) ($existing['file_path'] ?? '');
        $newFilePath = null;
        $newFileHash = null;
        if (!empty($data['file_path'])) {
            $newFilePath = self::validateSafeFilename((string) $data['file_path']);
            $newFileHash = $this->resolveFileHash($newFilePath, isset($data['file_hash']) ? (string) $data['file_hash'] : null);
        }

        $updateRetention = false;
        $newTglRetensi = $existing['tgl_retensi'] ?? null;
        $newStatusRetensi = (string) ($existing['status_retensi'] ?? 'aktif');

        if (isset($data['retensi_update']) && is_string($data['retensi_update'])) {
            $retOpt = trim($data['retensi_update']);
            if ($retOpt !== '' && strcasecmp($retOpt, 'tetap') !== 0) {
                $updateRetention = true;
                if (strcasecmp($retOpt, 'force_inaktif') === 0) {
                    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
                    $newTglRetensi = (new DateTimeImmutable('now', $tz))->modify('-1 day')->format('Y-m-d');
                    $newStatusRetensi = 'inaktif';
                } else {
                    $today = RetentionService::todayWita();
                    $newTglRetensi = RetentionService::computeRetentionDate($retOpt, $today);
                    $newStatusRetensi = ($newTglRetensi === null || $newTglRetensi >= $today) ? 'aktif' : 'inaktif';
                }
            }
        }

        $pejabatSpecified = array_key_exists('pejabat_ttd', $data) && is_array($data['pejabat_ttd']);
        $pejabatIds = $pejabatSpecified ? $data['pejabat_ttd'] : [];

        // Enforce strict direction-based field relevance on update (H-03 / M-01)
        $isSuratMasukUpdate = NumberingHelper::isSuratMasuk($kategori);
        if ($isSuratMasukUpdate) {
            $tujuan = null;
            $pejabatSpecified = true;
            $pejabatIds = [];
        } else {
            $tglTerima = null;
            $asal = null;
            $jMetaStmt = $this->db->prepare(
                'SELECT butuh_tujuan FROM master_jenis_naskah WHERE LOWER(TRIM(nama_jenis)) = LOWER(?) LIMIT 1'
            );
            $jMetaStmt->execute([$kategori]);
            $btRaw = $jMetaStmt->fetchColumn();
            if ($btRaw !== false && (int) $btRaw === 0) {
                $tujuan = null;
            }
        }

        $oldPenId = !empty($existing['id_penomoran']) ? (int) $existing['id_penomoran'] : null;
        $oldNomor = trim((string) ($existing['nomor_surat'] ?? ''));
        $oldKat = trim((string) ($existing['kategori'] ?? ''));
        $nomorOrCategoryDetached = ($oldNomor !== $nomorSurat) || NumberingHelper::isSuratMasuk($kategori);

        $idBerkas = !empty($existing['id_berkas']) ? (int) $existing['id_berkas'] : 0;
        $oldTglSurat = trim((string) ($existing['tgl_surat'] ?? ''));
        $oldIsVital = (int) ($existing['is_vital'] ?? 0);
        $berkasDatesChanged = ($tglSurat !== $oldTglSurat);
        $berkasMetaChanged = $berkasDatesChanged || ($skkaad !== $oldSkkaad) || ($isVital !== $oldIsVital);

        $this->transaction(function (PDO $db) use (
            $idDoc,
            $nomorSurat,
            $tglSurat,
            $tglTerima,
            $judul,
            $kategori,
            $kodeKlas,
            $uraianInformasi,
            $jumlahLembar,
            $mediaArsip,
            $skkaad,
            $isVital,
            $idJra,
            $tglRetensiInaktif,
            $nasibAkhir,
            $visibility,
            $asal,
            $tujuan,
            $updateRetention,
            $newTglRetensi,
            $newStatusRetensi,
            $newFilePath,
            $newFileHash,
            $pejabatSpecified,
            $pejabatIds,
            $oldPenId,
            $oldNomor,
            $oldKat,
            $nomorOrCategoryDetached,
            $idBerkas,
            $berkasMetaChanged,
            $berkasDatesChanged
        ): void {
            $sets = [
                'nomor_surat = ?',
                'tgl_surat = ?',
                'tgl_terima = ?',
                'judul = ?',
                'kategori = ?',
                'kode_klasifikasi = ?',
                'uraian_informasi = ?',
                'jumlah_lembar = ?',
                'media_arsip = ?',
                'skkaad = ?',
                'is_vital = ?',
                'id_jra = ?',
                'tgl_retensi_inaktif = ?',
                'nasib_akhir = ?',
                'visibility = ?',
                'asal_surat = ?',
                'tujuan_surat = ?',
            ];
            $params = [
                mb_substr($nomorSurat, 0, 100),
                $tglSurat,
                $tglTerima,
                mb_substr($judul, 0, 200),
                mb_substr($kategori, 0, 100),
                $kodeKlas !== null ? mb_substr($kodeKlas, 0, 50) : null,
                $uraianInformasi,
                $jumlahLembar,
                $mediaArsip,
                $skkaad,
                $isVital,
                $idJra,
                $tglRetensiInaktif,
                $nasibAkhir,
                $visibility,
                $asal !== null ? mb_substr($asal, 0, 150) : null,
                $tujuan !== null ? mb_substr($tujuan, 0, 150) : null,
            ];

            if ($oldPenId !== null && $nomorOrCategoryDetached) {
                $sets[] = 'id_penomoran = NULL';
            }

            if ($updateRetention) {
                $sets[] = 'tgl_retensi = ?';
                $sets[] = 'status_retensi = ?';
                $params[] = $newTglRetensi;
                $params[] = $newStatusRetensi;
            }

            if ($newFilePath !== null) {
                $sets[] = 'file_path = ?';
                $sets[] = 'file_hash = ?';
                $sets[] = 'signed_file_hash = NULL';
                $params[] = $newFilePath;
                $params[] = $newFileHash;
            }

            $params[] = $idDoc;
            $sql = 'UPDATE documents SET ' . implode(', ', $sets) . ' WHERE id_doc = ?';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            if ($nomorOrCategoryDetached) {
                $this->releaseUnusedPenomoran($db, $oldPenId, $oldNomor, $oldKat);
            }

            if ($newFilePath !== null) {
                $signerModel = new DocSignerModel($db);
                $previouslySignedIds = $signerModel->resetSignedToPending($idDoc);
                if ($pejabatSpecified) {
                    $mergedPejabatIds = array_merge($previouslySignedIds, $pejabatIds);
                    $signerModel->syncPending($idDoc, $mergedPejabatIds);
                }
            } elseif ($pejabatSpecified) {
                (new DocSignerModel($db))->syncPending($idDoc, $pejabatIds);
            }

            if ($idBerkas > 0 && $berkasMetaChanged) {
                if (!class_exists('ArsipBerkasModel')) {
                    $root = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
                    require_once $root . '/models/ArsipBerkasModel.php';
                }
                (new ArsipBerkasModel($db))->recalculateMeta($db, $idBerkas, $berkasDatesChanged);
            }
        });

        // Clean up replaced physical files only after DB commit succeeds
        if ($newFilePath !== null && $oldFilePath !== '' && $oldFilePath !== $newFilePath) {
            self::safeUnlinkDocFiles($oldFilePath);
        } elseif ($newFilePath !== null && $oldFilePath !== '') {
            // Even if filename matched, remove stale signed variant
            self::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', 'SIGNED_' . $oldFilePath);
            self::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', $oldFilePath);
        }

        return true;
    }

    /**
     * Release penomoran_surat.status_terpakai back to 'belum' when no remaining
     * internal document row references that numbering record.
     * Uses single-table parameterized queries to avoid cross-table collation mismatches.
     */
    private function releaseUnusedPenomoran(PDO $db, ?int $idPenomoran, string $nomorSurat, string $kategori): void
    {
        if (NumberingHelper::isSuratMasuk($kategori)) {
            return;
        }

        $hasExternalRef = static function (PDO $pdo, ?int $penId, string $nomor): bool {
            $queries = [];
            if ($penId !== null && $penId > 0) {
                if ($nomor !== '') {
                    $queries[] = ['SELECT COUNT(*) FROM surat_dinas WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_surat = ?)', [$penId, $nomor]];
                    $queries[] = ['SELECT COUNT(*) FROM sppd_perjalanan WHERE id_penomoran = ?', [$penId]];
                    $queries[] = ['SELECT COUNT(*) FROM pengadaan_dokumen WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_dokumen = ?)', [$penId, $nomor]];
                    $queries[] = ['SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_penomoran = ? OR (id_penomoran IS NULL AND nomor_kontrak = ?)', [$penId, $nomor]];
                } else {
                    $queries[] = ['SELECT COUNT(*) FROM surat_dinas WHERE id_penomoran = ?', [$penId]];
                    $queries[] = ['SELECT COUNT(*) FROM sppd_perjalanan WHERE id_penomoran = ?', [$penId]];
                    $queries[] = ['SELECT COUNT(*) FROM pengadaan_dokumen WHERE id_penomoran = ?', [$penId]];
                    $queries[] = ['SELECT COUNT(*) FROM pengadaan_kontrak WHERE id_penomoran = ?', [$penId]];
                }
            } elseif ($nomor !== '') {
                $queries[] = ['SELECT COUNT(*) FROM surat_dinas WHERE nomor_surat = ?', [$nomor]];
                $queries[] = ['SELECT COUNT(*) FROM pengadaan_dokumen WHERE nomor_dokumen = ?', [$nomor]];
                $queries[] = ['SELECT COUNT(*) FROM pengadaan_kontrak WHERE nomor_kontrak = ?', [$nomor]];
            }

            foreach ($queries as [$sql, $params]) {
                try {
                    $st = $pdo->prepare($sql);
                    $st->execute($params);
                    if ((int) $st->fetchColumn() > 0) {
                        return true;
                    }
                } catch (PDOException $e) {
                    $sqlState = (string) $e->getCode();
                    if ($sqlState !== '42S02' && $sqlState !== '42S22') {
                        throw $e;
                    }
                }
            }
            return false;
        };

        $cleanNomor = trim($nomorSurat);
        if ($idPenomoran !== null && $idPenomoran > 0) {
            if ($cleanNomor !== '') {
                $chk = $db->prepare(
                    "SELECT COUNT(*)
                     FROM documents
                     WHERE id_penomoran = ?
                        OR (id_penomoran IS NULL AND LOWER(TRIM(kategori)) <> 'surat masuk' AND nomor_surat = ?)"
                );
                $chk->execute([$idPenomoran, $cleanNomor]);
            } else {
                $chk = $db->prepare('SELECT COUNT(*) FROM documents WHERE id_penomoran = ?');
                $chk->execute([$idPenomoran]);
            }

            if ((int) $chk->fetchColumn() === 0 && !$hasExternalRef($db, $idPenomoran, $cleanNomor)) {
                $upd = $db->prepare("UPDATE penomoran_surat SET status_terpakai = 'belum' WHERE id_penomoran = ?");
                $upd->execute([$idPenomoran]);
            }
            return;
        }

        if ($cleanNomor !== '') {
            $chk = $db->prepare(
                "SELECT COUNT(*)
                 FROM documents
                 WHERE LOWER(TRIM(kategori)) <> 'surat masuk' AND nomor_surat = ?"
            );
            $chk->execute([$cleanNomor]);
            if ((int) $chk->fetchColumn() === 0 && !$hasExternalRef($db, null, $cleanNomor)) {
                $upd = $db->prepare(
                    "UPDATE penomoran_surat
                     SET status_terpakai = 'belum'
                     WHERE status_terpakai = 'sudah'
                       AND LOWER(TRIM(kategori)) <> 'surat masuk'
                       AND nomor_surat = ?"
                );
                $upd->execute([$cleanNomor]);
            }
        }
    }

    public function isReferencedInSppd(int $idDoc): bool
    {
        if ($idDoc <= 0) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM sppd_perjalanan WHERE id_doc = ?');
            $stmt->execute([$idDoc]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $sqlState = (string) $e->getCode();
            if ($sqlState === '42S02' || $sqlState === '42S22') {
                return false;
            }
            throw $e;
        }
    }

    /**
     * Permanently delete a document row, its signer records, release its penomoran_surat status
     * if no other document uses it, and unlink its physical PDF files safely.
     */
    public function deleteWithFiles(int $idDoc): bool
    {
        if ($idDoc <= 0) {
            return false;
        }

        $deletedRow = $this->transaction(function (PDO $db) use ($idDoc): ?array {
            $stmt = $db->prepare(
                'SELECT id_penomoran, nomor_surat, kategori, file_path
                 FROM documents
                 WHERE id_doc = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute([$idDoc]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return null;
            }

            if ($this->isReferencedInSppd($idDoc)) {
                throw new InvalidArgumentException(
                    'Dokumen arsip ini sedang dirujuk sebagai dasar perjalanan dinas (E-SPPD) dan tidak dapat dihapus.'
                );
            }

            (new DocSignerModel($db))->deleteByDoc($idDoc);
            $del = $db->prepare('DELETE FROM documents WHERE id_doc = ?');
            $del->execute([$idDoc]);

            $idPen = !empty($row['id_penomoran']) ? (int) $row['id_penomoran'] : null;
            $this->releaseUnusedPenomoran(
                $db,
                $idPen,
                (string) ($row['nomor_surat'] ?? ''),
                (string) ($row['kategori'] ?? '')
            );

            return $row;
        });

        if ($deletedRow === null) {
            return false;
        }

        $filePath = (string) ($deletedRow['file_path'] ?? '');
        if ($filePath !== '') {
            self::safeUnlinkDocFiles($filePath);
        }

        return true;
    }

    /**
     * Filter documents for list, aktif, inaktif, and report views.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listByFilter(array $filters = []): array
    {
        $wheres = [];
        $params = [];

        if (!empty($filters['tgl_awal']) && is_string($filters['tgl_awal']) && RetentionService::isValidDate($filters['tgl_awal'])) {
            $wheres[] = 'd.tgl_surat >= ?';
            $params[] = trim($filters['tgl_awal']);
        }

        if (!empty($filters['tgl_akhir']) && is_string($filters['tgl_akhir']) && RetentionService::isValidDate($filters['tgl_akhir'])) {
            $wheres[] = 'd.tgl_surat <= ?';
            $params[] = trim($filters['tgl_akhir']);
        }

        if (!empty($filters['tahun'])) {
            $year = (int) $filters['tahun'];
            if ($year >= 1900 && $year <= 2150) {
                $wheres[] = 'd.tgl_surat >= ?';
                $wheres[] = 'd.tgl_surat < ?';
                $params[] = sprintf('%04d-01-01', $year);
                $params[] = sprintf('%04d-01-01', $year + 1);
            }
        }

        if (!empty($filters['kategori']) && is_string($filters['kategori'])) {
            $kat = trim($filters['kategori']);
            if ($kat === 'Lainnya') {
                $excluded = ['surat masuk' => 'surat masuk'];
                $jenisRows = $this->db
                    ->query('SELECT nama_jenis FROM master_jenis_naskah WHERE nama_jenis IS NOT NULL')
                    ->fetchAll(PDO::FETCH_COLUMN);
                foreach ($jenisRows as $rawJenis) {
                    $cleanJenis = mb_strtolower(trim((string) $rawJenis));
                    if ($cleanJenis !== '') {
                        $excluded[$cleanJenis] = $cleanJenis;
                    }
                }
                $excludedList = array_values($excluded);
                $placeholders = implode(',', array_fill(0, count($excludedList), '?'));
                $wheres[] = "LOWER(TRIM(d.kategori)) NOT IN ({$placeholders})";
                foreach ($excludedList as $ex) {
                    $params[] = $ex;
                }
            } else {
                $wheres[] = 'd.kategori = ?';
                $params[] = $kat;
            }
        }

        $kodeKlas = trim((string) ($filters['kode_klas'] ?? ($filters['kode_klasifikasi'] ?? '')));
        if ($kodeKlas !== '') {
            $wheres[] = 'd.kode_klasifikasi = ?';
            $params[] = $kodeKlas;
        }

        if (!empty($filters['status_retensi']) && in_array($filters['status_retensi'], ['aktif', 'inaktif'], true)) {
            $wheres[] = 'd.status_retensi = ?';
            $params[] = $filters['status_retensi'];
        }

        if (!empty($filters['q']) && is_string($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $wheres[] = '(d.nomor_surat LIKE ? OR d.judul LIKE ? OR d.asal_surat LIKE ? OR d.tujuan_surat LIKE ? OR d.kategori LIKE ? OR d.kode_klasifikasi LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $orderDir = (isset($filters['order']) && strtolower((string) $filters['order']) === 'asc') ? 'ASC' : 'DESC';

        $sql = "SELECT d.id_doc, d.id_user, d.id_berkas, d.no_item_arsip,
                       d.judul, d.asal_surat, d.tujuan_surat,
                       d.nomor_surat, d.tgl_surat, d.tgl_terima, d.kategori, d.kode_klasifikasi,
                       d.uraian_informasi, d.jumlah_lembar, d.media_arsip, d.skkaad, d.is_vital, d.id_jra,
                       d.visibility, d.file_path, d.file_hash, d.signed_file_hash,
                       d.created_at, d.tgl_retensi, d.tgl_retensi_inaktif, d.nasib_akhir, d.status_retensi,
                       b.no_berkas AS berkas_no_berkas, b.grup_primer AS berkas_grup_primer,
                       b.judul_berkas AS berkas_judul, b.status_berkas AS berkas_status,
                       b.tgl_akhir_aktif AS berkas_tgl_akhir_aktif, b.tgl_akhir_inaktif AS berkas_tgl_akhir_inaktif,
                       b.nasib_akhir AS berkas_nasib_akhir, b.status_penyusutan AS berkas_status_penyusutan,
                       u.nama_lengkap AS nama_pengunggah,
                       COALESCE(sc.total_signers, 0) AS total_signers,
                       COALESCE(sc.signed_count, 0) AS signed_count,
                       COALESCE(sc.pending_count, 0) AS pending_count
                FROM documents d
                LEFT JOIN arsip_berkas b ON b.id_berkas = d.id_berkas
                LEFT JOIN users u ON u.id_user = d.id_user
                LEFT JOIN (
                    SELECT id_doc,
                           COUNT(*) AS total_signers,
                           SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) AS signed_count,
                           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count
                    FROM doc_signers
                    GROUP BY id_doc
                ) sc ON sc.id_doc = d.id_doc";

        if ($wheres !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $wheres);
        }

        $sql .= " ORDER BY d.tgl_surat {$orderDir}, d.id_doc {$orderDir}";

        if (isset($filters['limit']) && (int) $filters['limit'] > 0) {
            $sql .= ' LIMIT ' . min(1000, (int) $filters['limit']);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Daftar dokumen arsip untuk pemilih Surat Dasar di E-SPPD.
     * Memprioritaskan kategori 'Surat Perintah' di urutan teratas.
     * Tidak menyertakan file_hash / signed_file_hash agar token QR tidak masuk ke HTML form.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForSppdSelect(bool $onlyPublicOrSp = false, bool $onlySprin = false): array
    {
        $clauses = [];
        if ($onlyPublicOrSp) {
            $clauses[] = "((visibility = 'public' OR LOWER(TRIM(kategori)) = 'surat perintah') AND skkaad NOT IN ('Rahasia', 'Sangat Rahasia'))";
        }
        if ($onlySprin) {
            $clauses[] = "LOWER(TRIM(kategori)) = 'surat perintah'";
        }
        $where = $clauses !== [] ? 'WHERE ' . implode(' AND ', $clauses) : '';
        $stmt = $this->db->query(
            "SELECT id_doc, nomor_surat, tgl_surat, judul, kategori, skkaad, file_path
             FROM documents
             {$where}
             ORDER BY CASE WHEN LOWER(TRIM(kategori)) = 'surat perintah' THEN 0 ELSE 1 END ASC,
                      tgl_surat DESC,
                      id_doc DESC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Build the 12-month x all-categories correspondence matrix for a given year.
     *
     * @return array{
     *   tahun: int,
     *   categories: string[],
     *   months: array<int, array<string, int>>,
     *   totals: array<string, mixed>,
     *   grand_total: int
     * }
     */
    public function yearlyMatrix(int $tahun): array
    {
        if ($tahun < 1900 || $tahun > 2150) {
            $tahun = (int) substr(RetentionService::todayWita(), 0, 4);
        }

        $yearStart = sprintf('%04d-01-01', $tahun);
        $yearEnd = sprintf('%04d-01-01', $tahun + 1);

        // Exclude Pengadaan-only types from the default empty-column scaffold so the annual matrix fits A4 landscape.
        // Any Pengadaan/custom category with >= 1 document in $tahun is still added dynamically below (zero dropped data).
        $pengadaanOnlyCodes = ['BA', 'SPES', 'SPPBJ', 'SPK', 'PERJ', 'SPMK', 'BAPP', 'BAST', 'KWT', 'BAP'];
        $ph = implode(',', array_fill(0, count($pengadaanOnlyCodes), '?'));
        $catStmt = $this->db->prepare(
            "SELECT nama_jenis FROM master_jenis_naskah
             WHERE UPPER(TRIM(kode_jenis)) NOT IN ({$ph})
             ORDER BY id_jenis ASC"
        );
        $catStmt->execute($pengadaanOnlyCodes);

        $categories = [];
        $seen = [];
        foreach ($catStmt->fetchAll(PDO::FETCH_COLUMN) as $rawCat) {
            $name = trim((string) $rawCat);
            if ($name !== '' && !isset($seen[$name])) {
                $categories[] = $name;
                $seen[$name] = true;
            }
        }

        // Also include any distinct kategori present in documents for this year (never drop records)
        $extraStmt = $this->db->prepare(
            'SELECT DISTINCT kategori FROM documents WHERE tgl_surat >= ? AND tgl_surat < ? ORDER BY kategori ASC'
        );
        $extraStmt->execute([$yearStart, $yearEnd]);
        foreach ($extraStmt->fetchAll(PDO::FETCH_COLUMN) as $rawCat) {
            $name = trim((string) $rawCat);
            if ($name !== '' && !isset($seen[$name])) {
                $categories[] = $name;
                $seen[$name] = true;
            }
        }

        $months = [];
        $byCategory = [];
        $byMonth = [];
        foreach ($categories as $cat) {
            $byCategory[$cat] = 0;
        }
        for ($m = 1; $m <= 12; $m++) {
            $row = [];
            foreach ($categories as $cat) {
                $row[$cat] = 0;
            }
            $row['_total'] = 0;
            $months[$m] = $row;
            $byMonth[$m] = 0;
        }

        $countStmt = $this->db->prepare(
            'SELECT MONTH(tgl_surat) AS bulan, kategori, COUNT(*) AS jml
             FROM documents
             WHERE tgl_surat >= ? AND tgl_surat < ?
             GROUP BY MONTH(tgl_surat), kategori'
        );
        $countStmt->execute([$yearStart, $yearEnd]);

        $grandTotal = 0;
        $suratMasukTotal = 0;
        foreach ($countStmt->fetchAll() as $rec) {
            $m = (int) ($rec['bulan'] ?? 0);
            $cat = trim((string) ($rec['kategori'] ?? ''));
            $jml = (int) ($rec['jml'] ?? 0);
            if ($m < 1 || $m > 12 || $cat === '') {
                continue;
            }
            if (!isset($seen[$cat])) {
                $categories[] = $cat;
                $seen[$cat] = true;
                $byCategory[$cat] = 0;
                for ($i = 1; $i <= 12; $i++) {
                    $months[$i][$cat] = 0;
                }
            }
            $months[$m][$cat] += $jml;
            $months[$m]['_total'] += $jml;
            $byCategory[$cat] += $jml;
            $byMonth[$m] += $jml;
            $grandTotal += $jml;
            if (NumberingHelper::isSuratMasuk($cat)) {
                $suratMasukTotal += $jml;
            }
        }

        $statStmt = $this->db->prepare(
            "SELECT
                SUM(CASE WHEN status_retensi = 'aktif' THEN 1 ELSE 0 END) AS aktif,
                SUM(CASE WHEN status_retensi = 'inaktif' THEN 1 ELSE 0 END) AS inaktif,
                SUM(CASE WHEN signed_file_hash IS NOT NULL AND signed_file_hash <> '' THEN 1 ELSE 0 END) AS signed
             FROM documents
             WHERE tgl_surat >= ? AND tgl_surat < ?"
        );
        $statStmt->execute([$yearStart, $yearEnd]);
        $stats = $statStmt->fetch() ?: [];

        return [
            'tahun' => $tahun,
            'categories' => $categories,
            'months' => $months,
            'totals' => [
                'by_category' => $byCategory,
                'by_month' => $byMonth,
                'grand_total' => $grandTotal,
                'aktif' => (int) ($stats['aktif'] ?? 0),
                'inaktif' => (int) ($stats['inaktif'] ?? 0),
                'signed' => (int) ($stats['signed'] ?? 0),
                'surat_masuk' => $suratMasukTotal,
                'surat_internal' => $grandTotal - $suratMasukTotal,
            ],
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Distinct years present in documents plus the current WITA year (descending).
     *
     * @return int[]
     */
    public function availableYears(): array
    {
        $currentYear = (int) substr(RetentionService::todayWita(), 0, 4);
        $years = [$currentYear => $currentYear];
        $stmt = $this->db->query(
            'SELECT DISTINCT YEAR(tgl_surat) AS thn FROM documents WHERE tgl_surat IS NOT NULL ORDER BY thn DESC'
        );
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $y) {
            $yi = (int) $y;
            if ($yi >= 1900 && $yi <= 2150) {
                $years[$yi] = $yi;
            }
        }
        krsort($years);
        return array_values($years);
    }

    /**
     * Rekap total surat & nomor terakhir per kategori arsip/persuratan untuk tahun tertentu.
     * Menggunakan query single-table agar bebas konflik collation lintas tabel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function arsipCategoryStats(int $tahun): array
    {
        if ($tahun < 1900 || $tahun > 2150) {
            $tahun = (int) substr(RetentionService::todayWita(), 0, 4);
        }

        $yearStart = sprintf('%04d-01-01', $tahun);
        $yearEnd = sprintf('%04d-01-01', $tahun + 1);

        $jenisRows = (new JenisNaskahModel($this->db))->listForArsipReport();

        $docCounts = [];
        $st = $this->db->prepare(
            'SELECT kategori, COUNT(*) AS cnt FROM documents WHERE tgl_surat >= ? AND tgl_surat < ? GROUP BY kategori'
        );
        $st->execute([$yearStart, $yearEnd]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = mb_strtolower(trim((string) ($r['kategori'] ?? '')), 'UTF-8');
            if ($k !== '') {
                $docCounts[$k] = (int) ($r['cnt'] ?? 0);
            }
        }

        $docLatest = [];
        $st = $this->db->prepare(
            'SELECT d.kategori, d.nomor_surat, d.tgl_surat
             FROM documents d
             INNER JOIN (
                 SELECT kategori, MAX(id_doc) AS max_id
                 FROM documents
                 WHERE tgl_surat >= ? AND tgl_surat < ?
                 GROUP BY kategori
             ) m ON d.id_doc = m.max_id'
        );
        $st->execute([$yearStart, $yearEnd]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = mb_strtolower(trim((string) ($r['kategori'] ?? '')), 'UTF-8');
            if ($k !== '') {
                $docLatest[$k] = [
                    'nomor_surat' => trim((string) ($r['nomor_surat'] ?? '')),
                    'tanggal' => trim((string) ($r['tgl_surat'] ?? '')),
                ];
            }
        }

        $penCounts = [];
        $penBelum = [];
        $st = $this->db->prepare(
            "SELECT kategori,
                    COUNT(*) AS cnt,
                    SUM(CASE WHEN status_terpakai = 'belum' THEN 1 ELSE 0 END) AS belum
             FROM penomoran_surat
             WHERE tanggal >= ? AND tanggal < ?
             GROUP BY kategori"
        );
        $st->execute([$yearStart, $yearEnd]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = mb_strtolower(trim((string) ($r['kategori'] ?? '')), 'UTF-8');
            if ($k !== '') {
                $penCounts[$k] = (int) ($r['cnt'] ?? 0);
                $penBelum[$k] = (int) ($r['belum'] ?? 0);
            }
        }

        $penLatest = [];
        $st = $this->db->prepare(
            'SELECT p.kategori, p.nomor_surat, p.nomor_urut, p.tanggal, p.status_terpakai
             FROM penomoran_surat p
             INNER JOIN (
                 SELECT kategori, MAX(nomor_urut) AS max_urut
                 FROM penomoran_surat
                 WHERE tanggal >= ? AND tanggal < ?
                 GROUP BY kategori
             ) m ON p.kategori = m.kategori AND p.nomor_urut = m.max_urut
             WHERE p.tanggal >= ? AND p.tanggal < ?
             ORDER BY p.id_penomoran DESC'
        );
        $st->execute([$yearStart, $yearEnd, $yearStart, $yearEnd]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = mb_strtolower(trim((string) ($r['kategori'] ?? '')), 'UTF-8');
            if ($k !== '' && !isset($penLatest[$k])) {
                $penLatest[$k] = [
                    'nomor_surat' => trim((string) ($r['nomor_surat'] ?? '')),
                    'nomor_urut' => (int) ($r['nomor_urut'] ?? 0),
                    'tanggal' => trim((string) ($r['tanggal'] ?? '')),
                ];
            }
        }

        $out = [];
        foreach ($jenisRows as $j) {
            $nama = trim((string) ($j['nama_jenis'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $k = mb_strtolower($nama, 'UTF-8');
            $isSuratMasuk = NumberingHelper::isSuratMasuk($nama);
            $totalArsip = $docCounts[$k] ?? 0;
            $totalNomor = $isSuratMasuk ? 0 : ($penCounts[$k] ?? 0);
            $belumArsip = $isSuratMasuk ? 0 : ($penBelum[$k] ?? 0);
            $totalSurat = $isSuratMasuk ? $totalArsip : max($totalNomor, $totalArsip);

            $nomorTerakhir = '';
            $tanggalTerakhir = '';
            $nomorUrutTerakhir = 0;

            if ($isSuratMasuk) {
                if (isset($docLatest[$k])) {
                    $nomorTerakhir = $docLatest[$k]['nomor_surat'];
                    $tanggalTerakhir = $docLatest[$k]['tanggal'];
                }
            } elseif (isset($penLatest[$k]) && $penLatest[$k]['nomor_surat'] !== '') {
                $nomorTerakhir = $penLatest[$k]['nomor_surat'];
                $tanggalTerakhir = $penLatest[$k]['tanggal'];
                $nomorUrutTerakhir = $penLatest[$k]['nomor_urut'];
            } elseif (isset($docLatest[$k])) {
                $nomorTerakhir = $docLatest[$k]['nomor_surat'];
                $tanggalTerakhir = $docLatest[$k]['tanggal'];
            }

            $out[] = [
                'nama_jenis' => $nama,
                'kode_jenis' => trim((string) ($j['kode_jenis'] ?? '')),
                'is_surat_masuk' => $isSuratMasuk,
                'total_arsip' => $totalArsip,
                'total_nomor' => $totalNomor,
                'belum_arsip' => $belumArsip,
                'total_surat' => $totalSurat,
                'nomor_terakhir' => $nomorTerakhir,
                'tanggal_terakhir' => $tanggalTerakhir,
                'nomor_urut_terakhir' => $nomorUrutTerakhir,
            ];
        }

        return $out;
    }

    /**
     * Compact counts + category stats + 5 latest documents for the Dashboard Arsip pillar.
     *
     * @return array<string, mixed>
     */
    public function dashboardSummary(int $tahun): array
    {
        $matrix = $this->yearlyMatrix($tahun);
        $totals = $this->db->query(
            "SELECT
                COUNT(*) AS total_dokumen,
                SUM(CASE WHEN status_retensi = 'aktif' THEN 1 ELSE 0 END) AS aktif,
                SUM(CASE WHEN status_retensi = 'inaktif' THEN 1 ELSE 0 END) AS inaktif,
                SUM(CASE WHEN signed_file_hash IS NOT NULL AND signed_file_hash <> '' THEN 1 ELSE 0 END) AS signed
             FROM documents"
        )->fetch() ?: [];

        $recent = $this->db->query(
            'SELECT id_doc, judul, nomor_surat, kategori, tgl_surat, status_retensi
             FROM documents
             ORDER BY id_doc DESC
             LIMIT 5'
        )->fetchAll();

        return [
            'tahun' => $tahun,
            'total_dokumen' => (int) ($totals['total_dokumen'] ?? 0),
            'aktif' => (int) ($totals['aktif'] ?? 0),
            'inaktif' => (int) ($totals['inaktif'] ?? 0),
            'signed' => (int) ($totals['signed'] ?? 0),
            'total_tahun' => (int) ($matrix['totals']['grand_total'] ?? 0),
            'surat_masuk_tahun' => (int) ($matrix['totals']['surat_masuk'] ?? 0),
            'monthly_totals' => array_values($matrix['totals']['by_month'] ?? array_fill(1, 12, 0)),
            'category_stats' => $this->arsipCategoryStats($tahun),
            'recent_docs' => $recent,
        ];
    }

    /**
     * Strictly unlink a document's original and signed PDFs inside uploads/doc_asli and uploads/doc_signed.
     */
    public static function safeUnlinkDocFiles(string $filename): void
    {
        self::safeUnlinkInDir(UPLOADS_DIR . '/doc_asli', $filename);
        self::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', 'SIGNED_' . $filename);
        self::safeUnlinkInDir(UPLOADS_DIR . '/doc_signed', $filename);
    }

    /**
     * Unlink a single basename inside an allowlisted directory after strict realpath() boundary validation.
     */
    public static function safeUnlinkInDir(string $baseDir, string $filename): bool
    {
        if (!class_exists('UploadHelper')) {
            require_once (defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__)) . '/helpers/UploadHelper.php';
        }
        return UploadHelper::deleteSafe($baseDir, $filename);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resolveRetentionFromInput(array $data, string $tglSurat): ?string
    {
        if (isset($data['waktu_retensi']) && trim((string) $data['waktu_retensi']) !== '') {
            return RetentionService::computeRetentionDate((string) $data['waktu_retensi'], $tglSurat);
        }

        if (array_key_exists('tgl_retensi', $data)) {
            $raw = $data['tgl_retensi'];
            if ($raw === null || trim((string) $raw) === '') {
                return null;
            }
            $dateStr = trim((string) $raw);
            if (!RetentionService::isValidDate($dateStr)) {
                throw new InvalidArgumentException('Tanggal retensi kustom tidak valid (format YYYY-MM-DD).');
            }
            return $dateStr;
        }

        // Safe default: 5 Tahun from tgl_surat
        return RetentionService::computeRetentionDate('5 Tahun', $tglSurat);
    }

    private function resolveFileHash(string $filename, ?string $providedHash): string
    {
        if ($providedHash !== null && preg_match('/^[a-f0-9]{64}$/i', trim($providedHash)) === 1) {
            return strtolower(trim($providedHash));
        }

        $realBase = realpath(UPLOADS_DIR . '/doc_asli');
        if ($realBase !== false) {
            $realFile = realpath($realBase . DIRECTORY_SEPARATOR . $filename);
            $prefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if ($realFile !== false && is_file($realFile) && str_starts_with($realFile, $prefix)) {
                $hash = hash_file('sha256', $realFile);
                if (is_string($hash) && strlen($hash) === 64) {
                    return $hash;
                }
            }
        }

        throw new InvalidArgumentException('Berkas PDF dokumen tidak ditemukan untuk menghitung hash SHA-256.');
    }

    private static function validateSafeFilename(string $filename): string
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
            throw new InvalidArgumentException('Nama berkas PDF tidak valid.');
        }
        return $clean;
    }

    private static function normalizeVisibility(string $visibility): string
    {
        return strtolower(trim($visibility)) === 'private' ? 'private' : 'public';
    }

    /**
     * @param array<string, mixed> $data
     * @return array{
     *   uraian_informasi: ?string,
     *   jumlah_lembar: int,
     *   media_arsip: string,
     *   skkaad: string,
     *   is_vital: int,
     *   id_jra: ?int,
     *   tgl_retensi_inaktif: ?string,
     *   nasib_akhir: ?string
     * }
     */
    private static function extractCreateArchiveMeta(array $data): array
    {
        $rawSkkaad = isset($data['skkaad']) && trim((string) $data['skkaad']) !== ''
            ? (string) $data['skkaad']
            : 'Biasa';

        return [
            'uraian_informasi' => self::nullableString($data['uraian_informasi'] ?? null),
            'jumlah_lembar' => isset($data['jumlah_lembar']) && (int) $data['jumlah_lembar'] > 0
                ? (int) $data['jumlah_lembar']
                : 1,
            'media_arsip' => self::normalizeMediaArsip($data['media_arsip'] ?? 'Tekstual'),
            'skkaad' => self::normalizeSkkaad($rawSkkaad),
            'is_vital' => !empty($data['is_vital']) ? 1 : 0,
            'id_jra' => self::normalizeNullablePositiveInt($data['id_jra'] ?? null),
            'tgl_retensi_inaktif' => self::normalizeNullableDate($data['tgl_retensi_inaktif'] ?? null, 'Tanggal retensi inaktif'),
            'nasib_akhir' => self::normalizeNullableNasib($data['nasib_akhir'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function resolveCreateVisibility(array $data, string $skkaad): string
    {
        if (array_key_exists('visibility', $data) && trim((string) $data['visibility']) !== '') {
            return self::normalizeVisibility((string) $data['visibility']);
        }
        if (in_array($skkaad, ['Rahasia', 'Sangat Rahasia'], true)) {
            return 'private';
        }
        return 'public';
    }

    private static function normalizeSkkaad(string $skkaad): string
    {
        $clean = trim($skkaad);
        if (!in_array($clean, self::SKKAAD_LIST, true)) {
            throw new InvalidArgumentException('Nilai SKKAAD tidak valid.');
        }
        return $clean;
    }

    private static function normalizeMediaArsip(mixed $value): string
    {
        $clean = trim((string) ($value ?? ''));
        if ($clean === '') {
            return 'Tekstual';
        }
        return mb_substr($clean, 0, 40, 'UTF-8');
    }

    private static function normalizeNullablePositiveInt(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $n = (int) $value;
        return $n > 0 ? $n : null;
    }

    private static function normalizeNullableDate(mixed $value, string $label): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }
        if (!RetentionService::isValidDate($s)) {
            throw new InvalidArgumentException("{$label} tidak valid (format YYYY-MM-DD).");
        }
        return $s;
    }

    private static function normalizeNullableNasib(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = strtolower(trim((string) $value));
        if ($s === '') {
            return null;
        }
        if (!in_array($s, self::NASIB_LIST, true)) {
            throw new InvalidArgumentException('Nilai nasib akhir tidak valid.');
        }
        return $s;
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
