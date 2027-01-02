<?php
declare(strict_types=1);

$sarsipRoot = defined('SARSIP_ROOT') ? SARSIP_ROOT : dirname(__DIR__);
if (!class_exists('PengadaanTextRuns')) {
    require_once $sarsipRoot . '/helpers/PengadaanTextRuns.php';
}
if (!class_exists('UploadHelper')) {
    require_once $sarsipRoot . '/helpers/UploadHelper.php';
}
if (!class_exists('PengadaanCalculationService')) {
    require_once $sarsipRoot . '/services/PengadaanCalculationService.php';
}
if (!class_exists('PengadaanKategoriService')) {
    require_once $sarsipRoot . '/services/PengadaanKategoriService.php';
}
if (!class_exists('PengadaanPenomoranService')) {
    require_once $sarsipRoot . '/services/PengadaanPenomoranService.php';
}
if (!class_exists('PejabatModel')) {
    require_once $sarsipRoot . '/models/PejabatModel.php';
}
if (!class_exists('PengadaanRekananModel')) {
    require_once $sarsipRoot . '/models/PengadaanRekananModel.php';
}
if (!class_exists('DocumentCanvasModel')) {
    require_once $sarsipRoot . '/models/DocumentCanvasModel.php';
}
if (!class_exists('MasterMakModel')) {
    require_once $sarsipRoot . '/models/MasterMakModel.php';
}

final class PengadaanKontrakModel extends Model
{
    public const ARSIP_UPLOAD_SUBDIR = 'pengadaan_arsip';
    public const DOKUMENTASI_UPLOAD_SUBDIR = 'pengadaan_dokumentasi';

    private const STANDARD_NUMBER_PATTERN = '/^(SPK|PERJ|KWT)-(\d+)\/([^\/]+)\/([IVXLCDM]+)\/([A-Z0-9_\-]+)-(\d{4})$/i';
    private const BENTUK_PREFIX_PATTERN = '/^(SPK|PERJ|KWT)-/i';
    private const BENTUK_STANDARD_PREFIX_PATTERN = '/^(SPK|PERJ|KWT)-\d+\//i';

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function allActive(array $filters = []): array
    {
        $wheres = ['k.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['tahun'])) {
            $wheres[] = 'YEAR(k.tanggal_kontrak) = ?';
            $params[] = (int) $filters['tahun'];
        }
        if (!empty($filters['kategori']) && isset(PengadaanKategoriService::KATEGORI[$filters['kategori']])) {
            $wheres[] = 'k.kategori_pengadaan = ?';
            $params[] = (string) $filters['kategori'];
        }
        if (!empty($filters['bentuk']) && isset(PengadaanKategoriService::BENTUK[$filters['bentuk']])) {
            $wheres[] = 'k.bentuk_kontrak = ?';
            $params[] = (string) $filters['bentuk'];
        }
        if (!empty($filters['cara_pembayaran']) && in_array($filters['cara_pembayaran'], ['sekaligus', 'termin'], true)) {
            $wheres[] = 'k.cara_pembayaran = ?';
            $params[] = (string) $filters['cara_pembayaran'];
        }
        if (!empty($filters['q']) && is_string($filters['q'])) {
            $like = '%' . trim(PengadaanTextRuns::stripInvisible($filters['q'])) . '%';
            $wheres[] = '(k.nomor_kontrak LIKE ? OR k.nama_pekerjaan LIKE ? OR r.nama_perusahaan LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql = 'SELECT k.*,
                       r.nama_perusahaan, r.nama_direktur, r.npwp AS rekanan_npwp,
                       COALESCE(NULLIF(pg.nama_lengkap, \'\'), p.nama_lengkap) AS ppk_nama,
                       COALESCE(NULLIF(pg.nip, \'\'), p.nip) AS ppk_nip,
                       m.kode_mak AS mak_kode_mak, m.uraian AS mak_uraian,
                       m.pagu_anggaran AS mak_pagu, m.is_blokir AS mak_is_blokir
                FROM pengadaan_kontrak k
                LEFT JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
                LEFT JOIN pejabat p ON p.id_pejabat = k.id_ppk
                LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
                LEFT JOIN master_akun_mak m ON m.id_mak = k.id_mak
                WHERE ' . implode(' AND ', $wheres) . '
                ORDER BY k.id_kontrak DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!is_array($rows)) {
            return [];
        }

        $rekap = PengadaanPenomoranService::rekapKelengkapan($this->db);
        foreach ($rows as &$row) {
            $id = (int) $row['id_kontrak'];
            $rk = $rekap[$id] ?? [
                'target' => PengadaanPenomoranService::calculateExpectedDocumentCount(
                    (string) ($row['cara_pembayaran'] ?? 'sekaligus'),
                    (int) ($row['jumlah_termin'] ?? 1),
                    8,
                    $row
                ),
                'bernomor' => 0,
                'pdf' => 0,
            ];
            $row['target_bernomor'] = (int) $rk['target'];
            $row['total_bernomor'] = (int) $rk['bernomor'];
            $row['total_pdf'] = (int) $rk['pdf'];
            $row['persen_bernomor'] = $rk['target'] > 0 ? (int) round(($rk['bernomor'] / $rk['target']) * 100) : 0;
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allDeleted(): array
    {
        $sql = 'SELECT k.*,
                       r.nama_perusahaan, r.nama_direktur,
                       COALESCE(NULLIF(pg.nama_lengkap, \'\'), p.nama_lengkap) AS ppk_nama,
                       u.nama_lengkap AS deleted_by_nama,
                       COALESCE(d.jml_dokumen, 0) AS jumlah_dokumen,
                       COALESCE(d.jml_pdf, 0) + COALESCE(riw.jml_pdf, 0) + COALESCE(ft.jml_foto, 0) AS jumlah_berkas
                FROM pengadaan_kontrak k
                LEFT JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
                LEFT JOIN pejabat p ON p.id_pejabat = k.id_ppk
                LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
                LEFT JOIN users u ON u.id_user = k.deleted_by
                LEFT JOIN (
                    SELECT id_kontrak,
                           COUNT(*) AS jml_dokumen,
                           SUM(CASE WHEN file_pdf IS NOT NULL AND TRIM(file_pdf) <> \'\' THEN 1 ELSE 0 END) AS jml_pdf
                    FROM pengadaan_dokumen
                    GROUP BY id_kontrak
                ) d ON d.id_kontrak = k.id_kontrak
                LEFT JOIN (
                    SELECT id_kontrak,
                           SUM(CASE WHEN file_pdf IS NOT NULL AND TRIM(file_pdf) <> \'\' THEN 1 ELSE 0 END) AS jml_pdf
                    FROM pengadaan_dokumen_riwayat
                    GROUP BY id_kontrak
                ) riw ON riw.id_kontrak = k.id_kontrak
                LEFT JOIN (
                    SELECT id_kontrak, COUNT(*) AS jml_foto
                    FROM pengadaan_dokumentasi
                    GROUP BY id_kontrak
                ) ft ON ft.id_kontrak = k.id_kontrak
                WHERE k.deleted_at IS NOT NULL
                ORDER BY k.deleted_at DESC, k.id_kontrak DESC';

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetail(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT k.*,
                    r.nama_perusahaan, r.nama_direktur, r.npwp AS rekanan_npwp,
                    r.alamat AS rekanan_alamat, r.email AS rekanan_email, r.no_hp AS rekanan_no_hp,
                    r.nama_bank, r.no_rekening, r.atas_nama_rekening,
                    COALESCE(NULLIF(pg.nama_lengkap, \'\'), p.nama_lengkap) AS ppk_nama,
                    COALESCE(NULLIF(pg.nip, \'\'), p.nip) AS ppk_nip,
                    COALESCE(NULLIF(pg.jabatan, \'\'), p.jabatan) AS ppk_jabatan,
                    p.jabatan_pengelola_keuangan AS ppk_peran,
                    m.kode_mak AS mak_kode_mak, m.uraian AS mak_uraian,
                    m.pagu_anggaran AS mak_pagu, m.is_blokir AS mak_is_blokir,
                    m.tahun_anggaran AS mak_tahun_anggaran
             FROM pengadaan_kontrak k
             LEFT JOIN pengadaan_rekanan r ON r.id_rekanan = k.id_rekanan
             LEFT JOIN pejabat p ON p.id_pejabat = k.id_ppk
             LEFT JOIN pegawai pg ON pg.id_pegawai = p.id_pegawai
             LEFT JOIN master_akun_mak m ON m.id_mak = k.id_mak
             WHERE k.id_kontrak = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        $itStmt = $this->db->prepare(
            'SELECT * FROM pengadaan_kontrak_item WHERE id_kontrak = ? ORDER BY no_urut ASC, id_item ASC'
        );
        $itStmt->execute([$id]);
        $items = $itStmt->fetchAll(PDO::FETCH_ASSOC);

        $tmStmt = $this->db->prepare(
            'SELECT * FROM pengadaan_kontrak_termin WHERE id_kontrak = ? ORDER BY termin_ke ASC'
        );
        $tmStmt->execute([$id]);
        $termin = $tmStmt->fetchAll(PDO::FETCH_ASSOC);

        $dkStmt = $this->db->prepare(
            'SELECT d.*, ps.status_terpakai AS penomoran_status
             FROM pengadaan_dokumen d
             LEFT JOIN penomoran_surat ps ON ps.id_penomoran = d.id_penomoran
             WHERE d.id_kontrak = ?
             ORDER BY d.id_dokumen ASC'
        );
        $dkStmt->execute([$id]);
        $dokumen = $dkStmt->fetchAll(PDO::FETCH_ASSOC);

        $rwStmt = $this->db->prepare(
            'SELECT rw.*, u.nama_lengkap AS dicatat_oleh_nama
             FROM pengadaan_dokumen_riwayat rw
             LEFT JOIN users u ON u.id_user = rw.dicatat_oleh
             WHERE rw.id_kontrak = ?
             ORDER BY rw.dicatat_pada DESC, rw.id_riwayat DESC'
        );
        $rwStmt->execute([$id]);
        $riwayat = $rwStmt->fetchAll(PDO::FETCH_ASSOC);

        $kodeUtama = PengadaanKategoriService::kodeKontrak($row);
        $isLocked = false;
        foreach ($dokumen as $dok) {
            if (
                strtoupper((string) ($dok['kode_dokumen'] ?? '')) === $kodeUtama
                && trim((string) ($dok['file_pdf'] ?? '')) !== ''
            ) {
                $isLocked = true;
                break;
            }
        }

        $row['items'] = is_array($items) ? $items : [];
        $row['termin'] = is_array($termin) ? $termin : [];
        $row['dokumen'] = is_array($dokumen) ? $dokumen : [];
        $row['riwayat'] = is_array($riwayat) ? $riwayat : [];
        $row['kode_utama'] = $kodeUtama;
        $row['is_kontrak_locked'] = $isLocked;
        $row['kelengkapan'] = $this->computeKelengkapan($row);

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    public function periksaKelengkapan(int $id): array
    {
        $detail = $this->findDetail($id);
        if ($detail === null) {
            return [
                'found' => false,
                'target_bernomor' => 0,
                'total_bernomor' => 0,
                'total_pdf' => 0,
                'persen_bernomor' => 0,
                'persen_pdf' => 0,
                'items_count' => 0,
                'missing' => ['Paket kontrak tidak ditemukan'],
                'lengkap' => false,
            ];
        }
        return $detail['kelengkapan'];
    }

    /**
     * Create a contract packet, recalculating all item totals and DPP/PPN server-side,
     * validating Pasal 28 rules, and binding main contract number transactionally.
     *
     * @param array<string, mixed> $payload
     */
    public function create(array $payload, int $userId): int
    {
        $clean = self::stripInvisibleRecursive($payload);
        $normalized = $this->normalizeAndValidatePayload($clean, null);

        return PenomoranModel::withLockRetry(function () use ($normalized, $userId): int {
            return $this->transaction(function (PDO $pdo) use ($normalized, $userId): int {
            $stmt = $pdo->prepare(
                'INSERT INTO pengadaan_kontrak
                    (id_rekanan, id_ppk, id_penomoran, nomor_kontrak, tanggal_kontrak, nama_pekerjaan,
                     kategori_pengadaan, metode_pemilihan, jenis_kontrak, bentuk_kontrak, kode_akun, id_mak,
                     cara_pembayaran, jumlah_termin, tgl_mulai, tgl_selesai, waktu_pelaksanaan,
                     masa_pemeliharaan, pengawas_pekerjaan, nilai_kontrak, dpp, ppn, created_by, updated_by)
                 VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $actorId = $userId > 0 ? $userId : null;
            $stmt->execute([
                $normalized['id_rekanan'],
                $normalized['id_ppk'],
                $normalized['nomor_kontrak'] !== '' ? $normalized['nomor_kontrak'] : null,
                $normalized['tanggal_kontrak'],
                $normalized['nama_pekerjaan'],
                $normalized['kategori_pengadaan'],
                $normalized['metode_pemilihan'],
                $normalized['jenis_kontrak'],
                $normalized['bentuk_kontrak'],
                $normalized['kode_akun'],
                $normalized['id_mak'],
                $normalized['cara_pembayaran'],
                $normalized['jumlah_termin'],
                $normalized['tgl_mulai'],
                $normalized['tgl_selesai'],
                $normalized['waktu_pelaksanaan'],
                $normalized['masa_pemeliharaan'],
                $normalized['pengawas_pekerjaan'],
                $normalized['nilai_kontrak'],
                $normalized['dpp'],
                $normalized['ppn'],
                $actorId,
                $actorId,
            ]);
            $idKontrak = (int) $pdo->lastInsertId();

            $this->insertItems($pdo, $idKontrak, $normalized['items']);
            if ($normalized['cara_pembayaran'] === 'termin') {
                $this->syncTerminRows($pdo, $idKontrak, $normalized['termin']);
            }

            if ($normalized['bentuk_kontrak'] !== 'SP') {
                $customNomor = ($normalized['nomor_mode'] === 'manual') ? $normalized['nomor_kontrak'] : null;
                $existingPenId = ($normalized['nomor_mode'] === 'existing') ? $normalized['existing_penomoran_id'] : null;
                $prov = PengadaanPenomoranService::provisionDocument(
                    $idKontrak,
                    $normalized['bentuk_kontrak'],
                    $customNomor,
                    $normalized['tanggal_kontrak'],
                    $existingPenId,
                    $userId,
                    $pdo
                );
                if (!($prov['status'] ?? false)) {
                    throw new RuntimeException((string) ($prov['message'] ?? 'Gagal menerbitkan nomor kontrak.'));
                }
            }

            return $idKontrak;
            });
        });
    }

    /**
     * Update a contract packet with PDF-lock guard, orphan document + canvas draft cleanup,
     * and automatic schedule date resync.
     *
     * @param array<string, mixed> $payload
     * @return array{disinkron: list<string>, dibersihkan: list<string>}
     */
    public function update(int $id, array $payload, int $userId): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID kontrak tidak valid.');
        }
        $clean = self::stripInvisibleRecursive($payload);

        $orphanFotoFiles = [];
        $result = $this->transaction(function (PDO $pdo) use ($id, $clean, $userId, &$orphanFotoFiles): array {
            $kStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1 FOR UPDATE');
            $kStmt->execute([$id]);
            $existing = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($existing)) {
                throw new RuntimeException('Paket kontrak tidak ditemukan.');
            }
            if ($existing['deleted_at'] !== null) {
                throw new RuntimeException('Paket kontrak ini sudah dibatalkan dan tidak dapat diubah.');
            }

            $kodeLama = PengadaanKategoriService::kodeKontrak($existing);
            $isLocked = $this->isMainDocSigned($pdo, $id, $kodeLama);

            $tglBastSah = null;
            $bStmt = $pdo->prepare(
                "SELECT tanggal_dokumen FROM pengadaan_dokumen
                 WHERE id_kontrak = ? AND kode_dokumen = 'BAST' AND file_pdf IS NOT NULL AND TRIM(file_pdf) <> ''
                 LIMIT 1"
            );
            $bStmt->execute([$id]);
            $rawBast = $bStmt->fetchColumn();
            if ($rawBast !== false && $rawBast !== null && trim((string) $rawBast) !== '') {
                $tglBastSah = (string) $rawBast;
            }

            $existingCtx = $existing + [
                '_kode_lama' => $kodeLama,
                '_is_locked' => $isLocked,
                '_tgl_bast_sah' => $tglBastSah,
            ];
            $normalized = $this->normalizeAndValidatePayload($clean, $existingCtx, $pdo);

            // Hard PDF-lock enforcement (Review Focus #5)
            if ($isLocked) {
                $nomorLama = PengadaanTextRuns::stripInvisible(trim((string) ($existing['nomor_kontrak'] ?? '')));
                $tglLama = trim((string) ($existing['tanggal_kontrak'] ?? ''));
                $incomingExistingPen = (int) ($clean['existing_penomoran_id'] ?? 0);
                $ownPenId = (int) ($existing['id_penomoran'] ?? 0);

                $nomorChanged = ($normalized['nomor_mode'] === 'auto')
                    || ($normalized['nomor_kontrak'] !== $nomorLama)
                    || ($incomingExistingPen > 0 && $incomingExistingPen !== $ownPenId);
                $tglChanged = ($normalized['tanggal_kontrak'] !== $tglLama);
                $bentukChanged = ($normalized['bentuk_kontrak'] !== $kodeLama);

                if ($nomorChanged || $tglChanged || $bentukChanged) {
                    $singkatan = PengadaanKategoriService::singkatanKontrak($existing);
                    throw new InvalidArgumentException(
                        "Naskah {$singkatan} sudah ditandatangani (PDF sah diunggah): nomor, tanggal, dan bentuk kontrak tidak dapat diubah. Perubahan setelah penandatanganan dilakukan melalui adendum."
                    );
                }

                // K4-H02: lock all core contractual fields once the main contract PDF is signed.
                $fieldChanges = [];
                foreach ([
                    'id_rekanan' => 'penyedia',
                    'id_ppk' => 'PPK',
                    'nama_pekerjaan' => 'nama pekerjaan',
                    'kategori_pengadaan' => 'kategori pengadaan',
                    'metode_pemilihan' => 'metode pemilihan',
                    'jenis_kontrak' => 'jenis kontrak',
                    'cara_pembayaran' => 'cara pembayaran',
                ] as $field => $label) {
                    if ((string) ($existing[$field] ?? '') !== (string) ($normalized[$field] ?? '')) {
                        $fieldChanges[] = $label;
                    }
                }
                $oldMasa = $existing['masa_pemeliharaan'] !== null ? (int) $existing['masa_pemeliharaan'] : null;
                $newMasa = $normalized['masa_pemeliharaan'] !== null ? (int) $normalized['masa_pemeliharaan'] : null;
                if ($oldMasa !== $newMasa) {
                    $fieldChanges[] = 'masa pemeliharaan';
                }
                foreach (['nilai_kontrak' => 'nilai kontrak', 'dpp' => 'DPP', 'ppn' => 'PPN'] as $field => $label) {
                    if (abs((float) ($existing[$field] ?? 0) - (float) ($normalized[$field] ?? 0)) > 1.0) {
                        $fieldChanges[] = $label;
                    }
                }
                foreach (['tgl_mulai' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai'] as $field => $label) {
                    if (trim((string) ($existing[$field] ?? '')) !== trim((string) ($normalized[$field] ?? ''))) {
                        $fieldChanges[] = $label;
                    }
                }

                $itemStmt = $pdo->prepare(
                    'SELECT nama_item, spesifikasi, volume, satuan, harga_satuan
                     FROM pengadaan_kontrak_item WHERE id_kontrak = ? ORDER BY no_urut ASC, id_item ASC'
                );
                $itemStmt->execute([$id]);
                $oldItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                $newItems = $normalized['items'];
                $itemsChanged = count($oldItems) !== count($newItems);
                if (!$itemsChanged) {
                    foreach ($oldItems as $i => $oi) {
                        $ni = $newItems[$i];
                        if (
                            trim((string) ($oi['nama_item'] ?? '')) !== trim((string) ($ni['nama_item'] ?? ''))
                            || trim((string) ($oi['spesifikasi'] ?? '')) !== trim((string) ($ni['spesifikasi'] ?? ''))
                            || abs((float) ($oi['volume'] ?? 0) - (float) ($ni['volume'] ?? 0)) > 0.0001
                            || trim((string) ($oi['satuan'] ?? '')) !== trim((string) ($ni['satuan'] ?? ''))
                            || abs((float) ($oi['harga_satuan'] ?? 0) - (float) ($ni['harga_satuan'] ?? 0)) > 1.0
                        ) {
                            $itemsChanged = true;
                            break;
                        }
                    }
                }
                if ($itemsChanged) {
                    $fieldChanges[] = 'rincian item';
                }

                if (
                    (string) ($existing['cara_pembayaran'] ?? '') === 'termin'
                    && (string) ($normalized['cara_pembayaran'] ?? '') === 'termin'
                ) {
                    $termStmt = $pdo->prepare(
                        'SELECT termin_ke, nama_termin, persentase, nilai_pembayaran
                         FROM pengadaan_kontrak_termin WHERE id_kontrak = ? ORDER BY termin_ke ASC'
                    );
                    $termStmt->execute([$id]);
                    $oldTerms = $termStmt->fetchAll(PDO::FETCH_ASSOC);
                    $newTerms = $normalized['termin'] ?? [];
                    $termsChanged = count($oldTerms) !== count($newTerms);
                    if (!$termsChanged) {
                        foreach ($oldTerms as $i => $ot) {
                            $nt = $newTerms[$i];
                            if (
                                (int) ($ot['termin_ke'] ?? 0) !== (int) ($nt['termin_ke'] ?? 0)
                                || trim((string) ($ot['nama_termin'] ?? '')) !== trim((string) ($nt['nama_termin'] ?? ''))
                                || abs((float) ($ot['persentase'] ?? 0) - (float) ($nt['persentase'] ?? 0)) > 0.05
                                || abs((float) ($ot['nilai_pembayaran'] ?? 0) - (float) ($nt['nilai_pembayaran'] ?? 0)) > 1.0
                            ) {
                                $termsChanged = true;
                                break;
                            }
                        }
                    }
                    if ($termsChanged) {
                        $fieldChanges[] = 'rincian termin';
                    }
                }

                if ($fieldChanges !== []) {
                    $singkatan = PengadaanKategoriService::singkatanKontrak($existing);
                    throw new InvalidArgumentException(
                        "Naskah {$singkatan} sudah ditandatangani (PDF sah diunggah): " . implode(', ', array_unique($fieldChanges)) . ' tidak dapat diubah. Perubahan setelah penandatanganan dilakukan melalui adendum.'
                    );
                }
            }

            $actorId = $userId > 0 ? $userId : null;
            $nextIdPenomoran = $normalized['bentuk_kontrak'] === 'SP' ? null : $existing['id_penomoran'];

            $upd = $pdo->prepare(
                'UPDATE pengadaan_kontrak
                 SET id_rekanan = ?, id_ppk = ?, id_penomoran = ?, nomor_kontrak = ?, tanggal_kontrak = ?,
                     nama_pekerjaan = ?, kategori_pengadaan = ?, metode_pemilihan = ?, jenis_kontrak = ?,
                     bentuk_kontrak = ?, kode_akun = ?, id_mak = ?, cara_pembayaran = ?, jumlah_termin = ?,
                     tgl_mulai = ?, tgl_selesai = ?, waktu_pelaksanaan = ?, masa_pemeliharaan = ?,
                     pengawas_pekerjaan = ?, nilai_kontrak = ?, dpp = ?, ppn = ?, updated_by = ?
                 WHERE id_kontrak = ?'
            );
            $upd->execute([
                $normalized['id_rekanan'],
                $normalized['id_ppk'],
                $nextIdPenomoran,
                $normalized['nomor_kontrak'] !== '' ? $normalized['nomor_kontrak'] : null,
                $normalized['tanggal_kontrak'],
                $normalized['nama_pekerjaan'],
                $normalized['kategori_pengadaan'],
                $normalized['metode_pemilihan'],
                $normalized['jenis_kontrak'],
                $normalized['bentuk_kontrak'],
                $normalized['kode_akun'],
                $normalized['id_mak'],
                $normalized['cara_pembayaran'],
                $normalized['jumlah_termin'],
                $normalized['tgl_mulai'],
                $normalized['tgl_selesai'],
                $normalized['waktu_pelaksanaan'],
                $normalized['masa_pemeliharaan'],
                $normalized['pengawas_pekerjaan'],
                $normalized['nilai_kontrak'],
                $normalized['dpp'],
                $normalized['ppn'],
                $actorId,
                $id,
            ]);

            $pdo->prepare('DELETE FROM pengadaan_kontrak_item WHERE id_kontrak = ?')->execute([$id]);
            $this->insertItems($pdo, $id, $normalized['items']);
            $this->syncTerminRows(
                $pdo,
                $id,
                $normalized['cara_pembayaran'] === 'termin' ? $normalized['termin'] : []
            );

            $jadwalBerubah = ((string) ($existing['tanggal_kontrak'] ?? '') !== $normalized['tanggal_kontrak'])
                || ((string) ($existing['tgl_mulai'] ?? '') !== (string) ($normalized['tgl_mulai'] ?? ''))
                || ((string) ($existing['tgl_selesai'] ?? '') !== (string) ($normalized['tgl_selesai'] ?? ''))
                || ((int) ($existing['jumlah_termin'] ?? 1) !== $normalized['jumlah_termin'])
                || ((int) ($existing['masa_pemeliharaan'] ?? 0) !== (int) ($normalized['masa_pemeliharaan'] ?? 0));

            $strukturBerubah = ((string) ($existing['cara_pembayaran'] ?? 'sekaligus') !== $normalized['cara_pembayaran'])
                || ((string) ($existing['kategori_pengadaan'] ?? '') !== $normalized['kategori_pengadaan'])
                || ((string) ($existing['metode_pemilihan'] ?? '') !== $normalized['metode_pemilihan'])
                || ($kodeLama !== $normalized['bentuk_kontrak']);

            $disinkron = [];

            if (!$isLocked && $normalized['bentuk_kontrak'] !== 'SP') {
                $oldNomor = PengadaanTextRuns::stripInvisible(trim((string) ($existing['nomor_kontrak'] ?? '')));
                $oldTgl = trim((string) ($existing['tanggal_kontrak'] ?? ''));

                if ($normalized['nomor_mode'] === 'existing') {
                    $customNomor = null;
                    $existingPenId = $normalized['existing_penomoran_id'];
                } elseif (
                    $normalized['nomor_mode'] === 'manual'
                    && $normalized['nomor_kontrak'] === $oldNomor
                    && $normalized['tanggal_kontrak'] !== $oldTgl
                    && preg_match(self::STANDARD_NUMBER_PATTERN, $oldNomor) === 1
                ) {
                    // Tanggal berubah pada tahun sama sambil membawa nomor lama: biarkan Mode C memperbarui bulan Romawi & menjaga lebar digit
                    $customNomor = null;
                    $existingPenId = null;
                } elseif ($normalized['nomor_mode'] === 'manual') {
                    $customNomor = $normalized['nomor_kontrak'];
                    $existingPenId = null;
                } else {
                    $customNomor = null;
                    $existingPenId = null;
                }

                $prov = PengadaanPenomoranService::provisionDocument(
                    $id,
                    $normalized['bentuk_kontrak'],
                    $customNomor,
                    $normalized['tanggal_kontrak'],
                    $existingPenId,
                    $userId,
                    $pdo
                );
                if (!($prov['status'] ?? false)) {
                    throw new RuntimeException((string) ($prov['message'] ?? 'Gagal menyinkronkan nomor kontrak.'));
                }
                if (
                    $jadwalBerubah
                    || (string) ($prov['nomor_dokumen'] ?? '') !== $oldNomor
                    || $oldTgl !== $normalized['tanggal_kontrak']
                ) {
                    $disinkron[] = $normalized['bentuk_kontrak'];
                }
            }

            $uStmt = $pdo->prepare('SELECT * FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
            $uStmt->execute([$id]);
            $updatedKontrak = $uStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($updatedKontrak)) {
                throw new RuntimeException('Gagal membaca ulang kontrak setelah pembaruan.');
            }

            $dibersihkan = $this->cleanupInapplicableDocuments($pdo, $id, $updatedKontrak, $userId, $orphanFotoFiles);

            if ($jadwalBerubah || $strukturBerubah) {
                $resynced = PengadaanPenomoranService::resyncDocumentDates($id, $userId, $pdo);
                $disinkron = array_values(array_unique(array_merge($disinkron, $resynced)));
            }

            return [
                'disinkron' => $disinkron,
                'dibersihkan' => $dibersihkan,
            ];
        });

        // Hapus berkas foto LPP yatim setelah transaksi commit agar tidak meninggalkan file menggantung (K4-M11).
        if ($orphanFotoFiles !== []) {
            $fotoDir = UPLOADS_DIR . '/' . self::DOKUMENTASI_UPLOAD_SUBDIR;
            foreach (array_unique($orphanFotoFiles) as $fotoFile) {
                UploadHelper::deleteSafe($fotoDir, basename((string) $fotoFile));
            }
        }

        return $result;
    }

    public function softDelete(int $id, ?string $alasan, int $userId): bool
    {
        if ($id <= 0) {
            return false;
        }
        $cleanAlasan = PengadaanTextRuns::stripInvisible(trim((string) ($alasan ?? '')));
        if (mb_strlen($cleanAlasan, 'UTF-8') > 255) {
            $cleanAlasan = mb_substr($cleanAlasan, 0, 255, 'UTF-8');
        }

        $stmt = $this->db->prepare(
            'UPDATE pengadaan_kontrak
             SET deleted_at = NOW(), deleted_by = ?, alasan_hapus = ?
             WHERE id_kontrak = ? AND deleted_at IS NULL'
        );
        $stmt->execute([
            $userId > 0 ? $userId : null,
            $cleanAlasan !== '' ? $cleanAlasan : null,
            $id,
        ]);
        if ($stmt->rowCount() <= 0) {
            return false;
        }
        $this->recordKontrakRiwayat($id, 'batal_kontrak', $cleanAlasan, $userId);
        return true;
    }

    public function restore(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE pengadaan_kontrak
             SET deleted_at = NULL, deleted_by = NULL, alasan_hapus = NULL
             WHERE id_kontrak = ? AND deleted_at IS NOT NULL'
        );
        $stmt->execute([$id]);
        if ($stmt->rowCount() <= 0) {
            return false;
        }
        $this->recordKontrakRiwayat($id, 'pulih_kontrak', 'Paket kontrak dipulihkan dari daftar dibatalkan.', 0);
        return true;
    }

    private function recordKontrakRiwayat(int $idKontrak, string $peristiwa, string $alasan, int $userId): void
    {
        try {
            if (!class_exists('PengadaanDokumenModel')) {
                require_once __DIR__ . '/PengadaanDokumenModel.php';
            }
            $kStmt = $this->db->prepare('SELECT nomor_kontrak, tanggal_kontrak FROM pengadaan_kontrak WHERE id_kontrak = ? LIMIT 1');
            $kStmt->execute([$idKontrak]);
            $kRow = $kStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            (new PengadaanDokumenModel($this->db))->recordRiwayat([
                'id_kontrak' => $idKontrak,
                'kode_dokumen' => 'KONTRAK',
                'nomor_dokumen' => (string) ($kRow['nomor_kontrak'] ?? ''),
                'tanggal_dokumen' => (string) ($kRow['tanggal_kontrak'] ?? ''),
            ], $peristiwa, $alasan, $userId);
        } catch (Throwable $e) {
            error_log('recordKontrakRiwayat error: ' . $e->getMessage());
        }
    }

    /**
     * Permanently delete a SOFT-DELETED contract, child rows, canvas drafts, and physical files.
     * With $releaseNumbers = true, penomoran_surat rows that are no longer referenced anywhere are
     * returned to status 'belum' (reusable) instead of remaining permanently 'sudah' (K4-H01).
     *
     * @return array{id_kontrak: int, nomor_kontrak: string, nama_pekerjaan: string, berkas_dihapus: int, nomor_dilepas: list<string>}|null
     */
    public function purge(int $id, bool $releaseNumbers = false): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $payload = $this->transaction(static function (PDO $pdo) use ($id, $releaseNumbers): ?array {
            $kStmt = $pdo->prepare(
                'SELECT id_kontrak, nomor_kontrak, nama_pekerjaan, deleted_at, id_penomoran
                 FROM pengadaan_kontrak
                 WHERE id_kontrak = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $kStmt->execute([$id]);
            $row = $kStmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row) || $row['deleted_at'] === null) {
                return null;
            }

            $penIds = [];
            if ((int) ($row['id_penomoran'] ?? 0) > 0) {
                $penIds[(int) $row['id_penomoran']] = true;
            }
            $pDokStmt = $pdo->prepare('SELECT id_penomoran FROM pengadaan_dokumen WHERE id_kontrak = ? AND id_penomoran IS NOT NULL');
            $pDokStmt->execute([$id]);
            foreach ($pDokStmt->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                if ((int) $pid > 0) {
                    $penIds[(int) $pid] = true;
                }
            }

            $arsipFiles = [];
            $fStmt1 = $pdo->prepare("SELECT file_pdf FROM pengadaan_dokumen WHERE id_kontrak = ? AND file_pdf IS NOT NULL AND TRIM(file_pdf) <> ''");
            $fStmt1->execute([$id]);
            foreach ($fStmt1->fetchAll(PDO::FETCH_COLUMN) as $f) {
                $arsipFiles[] = trim((string) $f);
            }
            $fStmt2 = $pdo->prepare("SELECT file_pdf FROM pengadaan_dokumen_riwayat WHERE id_kontrak = ? AND file_pdf IS NOT NULL AND TRIM(file_pdf) <> ''");
            $fStmt2->execute([$id]);
            foreach ($fStmt2->fetchAll(PDO::FETCH_COLUMN) as $f) {
                $arsipFiles[] = trim((string) $f);
            }

            $fotoFiles = [];
            $fStmt3 = $pdo->prepare("SELECT file_path FROM pengadaan_dokumentasi WHERE id_kontrak = ? AND file_path IS NOT NULL AND TRIM(file_path) <> ''");
            $fStmt3->execute([$id]);
            foreach ($fStmt3->fetchAll(PDO::FETCH_COLUMN) as $f) {
                $fotoFiles[] = trim((string) $f);
            }

            $pdo->prepare(
                "DELETE FROM document_canvas_drafts
                 WHERE ref_id = ? AND doc_type LIKE 'pengadaan\\_%' AND doc_type <> 'pengadaan_tpl'"
            )->execute([$id]);

            $pdo->prepare('DELETE FROM pengadaan_kontrak WHERE id_kontrak = ?')->execute([$id]);

            $released = [];
            if ($releaseNumbers && $penIds !== []) {
                $penModel = new PenomoranModel($pdo);
                foreach (array_keys($penIds) as $penId) {
                    $penRow = $penModel->find((int) $penId);
                    if (!is_array($penRow) || (string) ($penRow['status_terpakai'] ?? '') !== 'sudah') {
                        continue;
                    }
                    $nomor = (string) ($penRow['nomor_surat'] ?? '');
                    $summary = $penModel->referenceSummary((int) $penId, $nomor);
                    if (
                        !$summary['documents']
                        && !$summary['sppd']
                        && !$summary['pengadaan_active']
                        && !$summary['pengadaan_cancelled']
                        && empty($summary['surat_dinas'])
                    ) {
                        $pdo->prepare("UPDATE penomoran_surat SET status_terpakai = 'belum' WHERE id_penomoran = ?")
                            ->execute([(int) $penId]);
                        $released[] = $nomor;
                    }
                }
            }

            return [
                'id_kontrak' => $id,
                'nomor_kontrak' => (string) ($row['nomor_kontrak'] ?? ''),
                'nama_pekerjaan' => (string) ($row['nama_pekerjaan'] ?? ''),
                'arsip_files' => array_values(array_unique(array_filter($arsipFiles))),
                'foto_files' => array_values(array_unique(array_filter($fotoFiles))),
                'nomor_dilepas' => array_values(array_unique(array_filter($released))),
            ];
        });

        if ($payload === null) {
            return null;
        }

        $deletedCount = 0;
        $arsipDir = UPLOADS_DIR . '/' . self::ARSIP_UPLOAD_SUBDIR;
        foreach ($payload['arsip_files'] as $fname) {
            if (UploadHelper::deleteSafe($arsipDir, $fname)) {
                $deletedCount++;
            }
        }
        $fotoDir = UPLOADS_DIR . '/' . self::DOCUMENTASI_DIR();
        foreach ($payload['foto_files'] as $fname) {
            if (UploadHelper::deleteSafe($fotoDir, $fname)) {
                $deletedCount++;
            }
        }

        return [
            'id_kontrak' => $payload['id_kontrak'],
            'nomor_kontrak' => $payload['nomor_kontrak'],
            'nama_pekerjaan' => $payload['nama_pekerjaan'],
            'berkas_dihapus' => $deletedCount,
            'nomor_dilepas' => $payload['nomor_dilepas'] ?? [],
        ];
    }

    private static function DOCUMENTASI_DIR(): string
    {
        return self::DOKUMENTASI_UPLOAD_SUBDIR;
    }

    /**
     * @param array<string, mixed> $clean
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private function normalizeAndValidatePayload(array $clean, ?array $existing, ?PDO $pdo = null): array
    {
        $db = $pdo ?? $this->db;
        $isUpdate = ($existing !== null);
        $isLocked = $isUpdate && !empty($existing['_is_locked']);

        $idRekanan = (int) ($clean['id_rekanan'] ?? 0);
        $idPpk = (int) ($clean['id_ppk'] ?? 0);
        $nomorKontrak = trim((string) ($clean['nomor_kontrak'] ?? ''));
        $existingPenId = (int) ($clean['existing_penomoran_id'] ?? 0);
        $tanggalKontrak = trim((string) ($clean['tanggal_kontrak'] ?? ''));
        $namaPekerjaan = trim((string) ($clean['nama_pekerjaan'] ?? ''));
        $kategori = trim((string) ($clean['kategori_pengadaan'] ?? PengadaanKategoriService::DEFAULT_KATEGORI));
        $metode = trim((string) ($clean['metode_pemilihan'] ?? PengadaanKategoriService::DEFAULT_METODE));
        $jenisKontrak = trim((string) ($clean['jenis_kontrak'] ?? 'Lumsum'));
        if ($jenisKontrak === '') {
            $jenisKontrak = 'Lumsum';
        }
        $bentukInput = strtoupper(trim((string) ($clean['bentuk_kontrak'] ?? '')));
        if ($bentukInput === '' && $isLocked) {
            $bentukInput = (string) ($existing['_kode_lama'] ?? '');
        }
        $kodeAkunRaw = trim((string) ($clean['kode_akun'] ?? ''));
        $kodeAkun = $kodeAkunRaw !== '' ? mb_substr($kodeAkunRaw, 0, 100, 'UTF-8') : null;
        $idMakRaw = isset($clean['id_mak']) && trim((string) $clean['id_mak']) !== '' ? (int) $clean['id_mak'] : 0;
        $idMak = $idMakRaw > 0 ? $idMakRaw : null;

        $caraRaw = (string) ($clean['cara_pembayaran'] ?? 'sekaligus');
        $caraPembayaran = in_array($caraRaw, ['sekaligus', 'termin'], true)
            ? $caraRaw
            : 'sekaligus';
        $masaPemeliharaan = null;
        $pengawasPekerjaan = null;
        if ($kategori === 'konstruksi') {
            if (isset($clean['masa_pemeliharaan']) && trim((string) $clean['masa_pemeliharaan']) !== '') {
                $masaPemeliharaan = (int) $clean['masa_pemeliharaan'];
            }
            $pengawasRaw = trim((string) ($clean['pengawas_pekerjaan'] ?? ''));
            if ($pengawasRaw !== '') {
                $pengawasPekerjaan = mb_substr($pengawasRaw, 0, 200, 'UTF-8');
            }
        }

        if ($bentukInput === 'KWT') {
            $caraPembayaran = 'sekaligus';
            $masaPemeliharaan = null;
            $pengawasPekerjaan = null;
        }

        $tglMulaiRaw = trim((string) ($clean['tgl_mulai'] ?? ''));
        $tglSelesaiRaw = trim((string) ($clean['tgl_selesai'] ?? ''));
        $waktuPelaksanaan = max(0, (int) ($clean['waktu_pelaksanaan'] ?? 0));

        // 1. Parse & ALWAYS recalculate item totals server-side (ignore tampered total_harga)
        $errors = [];
        $items = [];
        $sumDpp = 0.0;
        if (isset($clean['items']) && is_array($clean['items'])) {
            foreach ($clean['items'] as $it) {
                if (!is_array($it)) {
                    continue;
                }
                $namaItem = trim((string) ($it['nama_item'] ?? ''));
                if ($namaItem === '') {
                    continue;
                }
                $katItem = trim((string) ($it['kategori'] ?? ''));
                $spekItem = trim((string) ($it['spesifikasi'] ?? ''));
                $vol = PengadaanCalculationService::cleanNumberInput($it['volume'] ?? 1);
                $hrg = PengadaanCalculationService::cleanRupiahInput($it['harga_satuan'] ?? 0);
                if (!is_finite($vol) || $vol <= 0.0) {
                    $errors[] = "Volume item '{$namaItem}' harus lebih besar dari 0.";
                    continue;
                }
                if ($hrg <= 0.0) {
                    $errors[] = "Harga satuan item '{$namaItem}' harus lebih besar dari 0 (format rupiah tidak valid atau negatif).";
                    continue;
                }
                $tot = (float) round($vol * $hrg);
                if ($hrg > 9999999999999.99 || $tot > 9999999999999.99) {
                    $errors[] = "Nilai item '{$namaItem}' melebihi batas maksimum kolom angka (12 digit rupiah).";
                    continue;
                }
                $satuan = trim((string) ($it['satuan'] ?? 'Unit'));
                if ($satuan === '') {
                    $satuan = 'Unit';
                }
                $sumDpp += $tot;

                $items[] = [
                    'kategori' => $katItem !== '' ? mb_substr($katItem, 0, 255, 'UTF-8') : null,
                    'nama_item' => mb_substr($namaItem, 0, 255, 'UTF-8'),
                    'spesifikasi' => $spekItem,
                    'volume' => $vol,
                    'satuan' => mb_substr($satuan, 0, 50, 'UTF-8'),
                    'harga_satuan' => $hrg,
                    'total_harga' => $tot,
                ];
            }
        }

        // K4-M05: dukungan kontrak Non-PKP (PPN 0%).
        $nonPkpRaw = strtolower(trim((string) ($clean['non_pkp'] ?? '')));
        if (array_key_exists('non_pkp', $clean) && $clean['non_pkp'] !== null && $clean['non_pkp'] !== '') {
            $isNonPkp = in_array($nonPkpRaw, ['1', 'on', 'true', 'yes'], true);
        } elseif (is_array($existing)) {
            // Pertahankan status Non-PKP kontrak lama bila payload tidak menyertakan flag.
            $isNonPkp = (float) ($existing['ppn'] ?? -1) === 0.0
                && abs((float) ($existing['dpp'] ?? 0) - (float) ($existing['nilai_kontrak'] ?? 0)) < 1.0;
        } else {
            $isNonPkp = false;
        }

        if ($sumDpp > 0.0) {
            $tax = $isNonPkp
                ? ['dpp' => $sumDpp, 'ppn' => 0.0, 'nilai_kontrak' => $sumDpp]
                : PengadaanCalculationService::calculateTaxBreakdown(0, $sumDpp);
        } else {
            $rawNilai = PengadaanCalculationService::cleanRupiahInput($clean['nilai_kontrak'] ?? 0);
            if ($rawNilai > 0.0) {
                // Always recompute DPP & PPN from nilai_kontrak, ignoring tampered POST dpp/ppn
                $tax = $isNonPkp
                    ? ['dpp' => $rawNilai, 'ppn' => 0.0, 'nilai_kontrak' => $rawNilai]
                    : PengadaanCalculationService::calculateTaxBreakdown($rawNilai);
            } else {
                $rawDpp = PengadaanCalculationService::cleanRupiahInput($clean['dpp'] ?? 0);
                $tax = $isNonPkp
                    ? ['dpp' => $rawDpp, 'ppn' => 0.0, 'nilai_kontrak' => $rawDpp]
                    : PengadaanCalculationService::calculateTaxBreakdown(0, $rawDpp);
            }
        }
        $dpp = (float) $tax['dpp'];
        $ppn = (float) $tax['ppn'];
        $nilaiKontrak = (float) $tax['nilai_kontrak'];

        if ($namaPekerjaan === '') {
            $errors[] = 'Nama pekerjaan / paket pengadaan wajib diisi.';
        }
        if ($kodeAkun !== null && mb_strlen($kodeAkun, 'UTF-8') > 100) {
            $errors[] = 'Kode akun maksimal 100 karakter.';
        }

        if ($idRekanan <= 0) {
            $errors[] = 'Penyedia / rekanan wajib dipilih.';
        } else {
            $rChk = $db->prepare('SELECT id_rekanan FROM pengadaan_rekanan WHERE id_rekanan = ? LIMIT 1');
            $rChk->execute([$idRekanan]);
            if ($rChk->fetchColumn() === false) {
                $errors[] = 'Data penyedia / rekanan tidak ditemukan.';
            }
        }

        if ($idPpk <= 0) {
            $errors[] = 'Pejabat Pembuat Komitmen (PPK) wajib dipilih.';
        } else {
            $pChk = $db->prepare('SELECT jabatan_pengelola_keuangan, is_active FROM pejabat WHERE id_pejabat = ? LIMIT 1');
            $pChk->execute([$idPpk]);
            $pRow = $pChk->fetch(PDO::FETCH_ASSOC);
            $sameOldPpk = $isUpdate && (int) ($existing['id_ppk'] ?? 0) === $idPpk;
            if (!is_array($pRow)) {
                $errors[] = 'Data pejabat PPK tidak ditemukan.';
            } elseif (!$sameOldPpk) {
                $peran = (string) ($pRow['jabatan_pengelola_keuangan'] ?? '');
                if (($pRow['is_active'] ?? 'no') !== 'yes' || !in_array($peran, ['Pejabat Pembuat Komitmen', 'Kuasa Pengguna Anggaran'], true)) {
                    $errors[] = 'Pejabat yang dipilih harus berstatus aktif sebagai PPK atau KPA.';
                }
            }
        }

        if ($tanggalKontrak === '' || !self::isValidIsoDate($tanggalKontrak)) {
            $errors[] = 'Tanggal kontrak wajib diisi dengan format valid (YYYY-MM-DD).';
        }
        if ($nilaiKontrak <= 0.0) {
            $errors[] = 'Nilai kontrak harus lebih besar dari 0.';
        } elseif ($nilaiKontrak > 9999999999999.99 || $dpp > 9999999999999.99 || $ppn > 9999999999999.99) {
            $errors[] = 'Nilai kontrak / DPP / PPN melebihi batas maksimum kolom angka (12 digit rupiah).';
        }

        // Validate category / method / jenis_kontrak / masa_pemeliharaan
        foreach (PengadaanKategoriService::validasi($kategori, $metode, $jenisKontrak, $masaPemeliharaan) as $msg) {
            $errors[] = $msg;
        }

        // Validate bentuk kontrak (Pasal 28 Perpres 46/2025 & PerLKPP 3/2026)
        $diizinkan = PengadaanKategoriService::bentukDiizinkan($kategori, $metode, $nilaiKontrak);
        $resolvedBentuk = $diizinkan[0] ?? null;
        if ($bentukInput !== '' && !isset(PengadaanKategoriService::BENTUK[$bentukInput])) {
            $errors[] = 'Bentuk kontrak tidak valid.';
        } elseif ($bentukInput === '' && $resolvedBentuk !== null) {
            $bentukInput = $resolvedBentuk;
        }

        $kwtErrors = ($bentukInput === 'KWT')
            ? PengadaanKategoriService::validasiKuitansi($kategori, $metode, $nilaiKontrak)
            : [];
        $bentukErrors = $kwtErrors !== []
            ? $kwtErrors
            : PengadaanKategoriService::validasiBentuk($bentukInput, $kategori, $metode, $nilaiKontrak);
        foreach ($bentukErrors as $msg) {
            $errors[] = $msg;
        }

        $kodeKontrak = in_array($bentukInput, $diizinkan, true)
            ? $bentukInput
            : ($resolvedBentuk ?? ($bentukInput !== '' ? $bentukInput : 'SPK'));
        if ($kodeKontrak === 'KWT') {
            $caraPembayaran = 'sekaligus';
            $masaPemeliharaan = null;
            $pengawasPekerjaan = null;
        }

        // Validate schedule
        $tglMulai = $tglMulaiRaw !== '' ? $tglMulaiRaw : null;
        $tglSelesai = $tglSelesaiRaw !== '' ? $tglSelesaiRaw : null;
        if ($tglMulai !== null || $tglSelesai !== null) {
            if ($tglMulai === null || $tglSelesai === null) {
                $errors[] = 'Tanggal mulai dan tanggal selesai pelaksanaan harus diisi keduanya.';
            } elseif (!self::isValidIsoDate($tglMulai) || !self::isValidIsoDate($tglSelesai)) {
                $errors[] = 'Format tanggal mulai atau tanggal selesai tidak valid (YYYY-MM-DD).';
            } elseif ($tglSelesai < $tglMulai) {
                $errors[] = 'Tanggal selesai kontrak tidak boleh lebih awal dari tanggal mulai.';
            } elseif (
                $kodeKontrak !== 'KWT'
                && $tanggalKontrak !== ''
                && self::isValidIsoDate($tanggalKontrak)
                && $tglMulai < $tanggalKontrak
            ) {
                $errors[] = 'Tanggal mulai pelaksanaan tidak boleh lebih awal dari tanggal kontrak.';
            } else {
                $d1 = new DateTimeImmutable($tglMulai);
                $d2 = new DateTimeImmutable($tglSelesai);
                $waktuPelaksanaan = (int) $d1->diff($d2)->days + 1;
            }
        }

        if ($kodeKontrak === 'KWT' && $tanggalKontrak !== '' && self::isValidIsoDate($tanggalKontrak)) {
            $tglBastSah = $isUpdate ? ($existing['_tgl_bast_sah'] ?? null) : null;
            foreach (PengadaanKategoriService::validasiTanggalKuitansi($tanggalKontrak, (string) ($tglMulai ?? ''), (string) ($tglSelesai ?? ''), $tglBastSah) as $msg) {
                $errors[] = $msg;
            }
        }

        // Validate termin rows
        $terminNormalized = [];
        $jumlahTermin = 1;
        if ($caraPembayaran === 'termin') {
            $rawTermin = (isset($clean['termin']) && is_array($clean['termin'])) ? array_values($clean['termin']) : [];
            if (count($rawTermin) < 2) {
                $errors[] = 'Untuk skema pembayaran termin, minimal harus menyertakan 2 tahapan termin.';
            } else {
                $totalPersen = 0.0;
                $totalNilai = 0.0;
                $accumulatedBayar = 0.0;
                $accumulatedPersen = 0.0;
                $hasInvalid = false;
                $countTermin = count($rawTermin);

                foreach ($rawTermin as $idx => $tm) {
                    if (!is_array($tm)) {
                        $hasInvalid = true;
                        continue;
                    }
                    $tKe = $idx + 1;
                    $namaTermin = trim((string) ($tm['nama_termin'] ?? "Termin {$tKe}"));
                    if ($namaTermin === '') {
                        $namaTermin = "Termin {$tKe}";
                    }
                    $persen = PengadaanCalculationService::cleanNumberInput($tm['persentase'] ?? 0);
                    $nilaiBayar = PengadaanCalculationService::cleanRupiahInput($tm['nilai_pembayaran'] ?? 0);
                    $milestone = trim((string) ($tm['keterangan_milestone'] ?? ''));
                    $statusRaw = (string) ($tm['status_bayar'] ?? 'draft');
                    $statusBayar = in_array($statusRaw, ['draft', 'lunas'], true)
                        ? $statusRaw
                        : 'draft';

                    if ($nilaiBayar <= 0.0 && $persen > 0.0 && $nilaiKontrak > 0.0) {
                        $nilaiBayar = (float) round(($persen / 100.0) * $nilaiKontrak);
                    }
                    if ($persen <= 0.0 && $nilaiBayar > 0.0 && $nilaiKontrak > 0.0) {
                        $persen = round(($nilaiBayar / $nilaiKontrak) * 100.0, 2);
                    }
                    if ($persen <= 0.0 || $nilaiBayar < 0.0) {
                        $hasInvalid = true;
                    }

                    if ($tKe === $countTermin && $nilaiKontrak > 0.0) {
                        $sisaKontrak = $nilaiKontrak - $accumulatedBayar;
                        $sisaPersen = 100.0 - $accumulatedPersen;
                        if ($sisaKontrak > 0.0 && abs($sisaPersen - $persen) <= 0.05 && abs($sisaKontrak - $nilaiBayar) <= 10.0) {
                            $nilaiBayar = $sisaKontrak;
                            $persen = max(0.0, round($sisaPersen, 2));
                        }
                    }

                    // K4-M07: nilai tiap baris termin harus konsisten dengan persentasenya terhadap nilai kontrak.
                    if ($nilaiKontrak > 0.0 && $persen > 0.0) {
                        $expectedNilai = ($persen / 100.0) * $nilaiKontrak;
                        $tolerance = max(1.0, $expectedNilai * 0.001);
                        if (abs($nilaiBayar - $expectedNilai) > $tolerance) {
                            $errors[] = "Termin ke-{$tKe}: nilai pembayaran tidak sesuai dengan persentase {$persen}% dari nilai kontrak (seharusnya sekitar Rp" . number_format($expectedNilai, 0, ',', '.') . ').';
                        }
                    }

                    $accumulatedBayar += $nilaiBayar;
                    $accumulatedPersen += $persen;
                    $totalPersen += $persen;
                    $totalNilai += $nilaiBayar;

                    $terminNormalized[] = [
                        'termin_ke' => $tKe,
                        'nama_termin' => mb_substr($namaTermin, 0, 255, 'UTF-8'),
                        'persentase' => $persen,
                        'nilai_pembayaran' => $nilaiBayar,
                        'keterangan_milestone' => $milestone,
                        'status_bayar' => $statusBayar,
                    ];
                }

                if ($hasInvalid) {
                    $errors[] = 'Persentase termin harus lebih besar dari 0% dan nilai pembayaran termin tidak boleh negatif.';
                }
                if (abs(100.0 - $totalPersen) > 0.05 || abs($nilaiKontrak - $totalNilai) > 1.0) {
                    $errors[] = 'Akumulasi termin belum seimbang (total persentase harus 100% dan total nilai harus sama dengan nilai kontrak).';
                }
                $jumlahTermin = count($terminNormalized);
            }
        }

        // Determine numbering mode & validate SP e-Katalog rules
        $requestedNomorMode = strtolower(trim((string) ($clean['nomor_mode'] ?? $clean['_nomor_mode'] ?? '')));
        $nomorMode = 'auto';
        $isAutoToken = ($nomorKontrak === '' || strtoupper($nomorKontrak) === 'AUTO');
        if ($kodeKontrak === 'SP') {
            if ($existingPenId > 0) {
                $errors[] = 'Kontrak Surat/Bukti Pesanan (e-Katalog) tidak menggunakan nomor dari buku penomoran E-SAR.';
            }
            if ($nomorKontrak === '' || strtoupper($nomorKontrak) === 'AUTO') {
                $errors[] = 'Nomor Surat/Bukti Pesanan dari e-Katalog wajib diisi secara manual.';
            } elseif (preg_match(self::BENTUK_PREFIX_PATTERN, $nomorKontrak) === 1) {
                $errors[] = 'Isi Nomor Surat/Bukti Pesanan sesuai yang diterbitkan e-Katalog (bukan nomor berpola SPK-/PERJ-/KWT-).';
            } else {
                // K4-M08: tolak duplikat nomor SP e-Katalog antar paket aktif.
                $dupSp = $db->prepare(
                    "SELECT id_kontrak FROM pengadaan_kontrak
                     WHERE bentuk_kontrak = 'SP' AND nomor_kontrak = ? AND deleted_at IS NULL AND id_kontrak <> ? LIMIT 1"
                );
                $dupSp->execute([$nomorKontrak, $isUpdate ? (int) ($existing['id_kontrak'] ?? 0) : 0]);
                if ($dupSp->fetchColumn() !== false) {
                    $errors[] = "Nomor Surat/Bukti Pesanan '{$nomorKontrak}' sudah digunakan oleh paket kontrak lain.";
                }
            }
            $nomorMode = 'manual';
        } elseif ($requestedNomorMode === 'existing' && $existingPenId <= 0) {
            $nomorMode = 'existing';
            $errors[] = 'Pilih nomor surat yang belum terpakai dari buku penomoran E-SAR.';
        } elseif ($existingPenId > 0) {
            $nomorMode = 'existing';
        } elseif (!$isAutoToken) {
            $bedaBentuk = (preg_match(self::BENTUK_STANDARD_PREFIX_PATTERN, $nomorKontrak) === 1)
                && (preg_match('/^' . preg_quote($kodeKontrak, '/') . '-\d+\//i', $nomorKontrak) !== 1);
            if ($bedaBentuk) {
                // Prefix belongs to a different shape -> auto-reprovision new number for $kodeKontrak
                $nomorMode = 'auto';
            } else {
                $nomorMode = 'manual';
                // Pre-check collision on manual custom number when creating or changing nomor
                $oldNomor = $isUpdate ? trim((string) ($existing['nomor_kontrak'] ?? '')) : '';
                if (!$isUpdate || $nomorKontrak !== $oldNomor) {
                    $dupPen = $db->prepare('SELECT id_penomoran FROM penomoran_surat WHERE nomor_surat = ? LIMIT 1');
                    $dupPen->execute([$nomorKontrak]);
                    if ($dupPen->fetchColumn() !== false) {
                        $errors[] = "Nomor kontrak '{$nomorKontrak}' sudah tercatat di buku penomoran E-SAR.";
                    }
                    $dupDok = $db->prepare(
                        'SELECT id_dokumen FROM pengadaan_dokumen WHERE nomor_dokumen = ? AND NOT (id_kontrak = ? AND kode_dokumen = ?) LIMIT 1'
                    );
                    $dupDok->execute([$nomorKontrak, $isUpdate ? (int) $existing['id_kontrak'] : 0, $kodeKontrak]);
                    if ($dupDok->fetchColumn() !== false) {
                        $errors[] = "Nomor kontrak '{$nomorKontrak}' sudah digunakan pada dokumen pengadaan lain.";
                    }
                }
            }
        }

        // Validasi relasi akun MAK (hanya non-Perjalanan Dinas & non-Gaji Pegawai)
        if ($idMak !== null) {
            $makRow = (new MasterMakModel($db))->find($idMak);
            if ($makRow === null) {
                $errors[] = 'Akun/MAK yang dipilih tidak ditemukan di Master MAK.';
            } else {
                $mk = (string) ($makRow['kode_mak'] ?? '');
                $keepOldMak = ($isUpdate && (int) ($existing['id_mak'] ?? 0) === $idMak);
                if (MasterMakModel::isPerjalananDinasKode($mk) || MasterMakModel::isGajiKode($mk)) {
                    $errors[] = 'Paket pengadaan hanya dapat menggunakan akun MAK non-Perjalanan Dinas dan non-Gaji Pegawai.';
                } elseif (!$keepOldMak && (int) ($makRow['is_blokir'] ?? 0) === 1) {
                    $errors[] = 'Akun/MAK yang dipilih sedang diblokir pada DIPA dan tidak dapat dipakai untuk kontrak baru.';
                } else {
                    if ($kodeAkun === null || $kodeAkun === '') {
                        $kodeAkun = (string) ($makRow['kode_akun'] ?? '');
                    }
                }
            }
        } elseif ($kodeAkun !== null) {
            $kaParts = explode('.', $kodeAkun);
            $tailSeg = trim((string) end($kaParts));
            if (MasterMakModel::isPerjalananDinasKode($tailSeg) || MasterMakModel::isGajiKode($tailSeg)
                || MasterMakModel::isPerjalananDinasKode($kodeAkun) || MasterMakModel::isGajiKode($kodeAkun)) {
                $errors[] = 'Paket pengadaan hanya dapat menggunakan akun MAK non-Perjalanan Dinas dan non-Gaji Pegawai.';
            } else {
                $tahunKontrak = preg_match('/^(\d{4})-/', $tanggalKontrak, $ym) === 1 ? (int) $ym[1] : 0;
                $matchStmt = $tahunKontrak > 0
                    ? $db->prepare("SELECT id_mak FROM master_akun_mak WHERE kode_akun = ? AND tahun_anggaran = ? AND kode_mak NOT LIKE '5241%' AND kode_mak NOT LIKE '51%' LIMIT 1")
                    : $db->prepare("SELECT id_mak FROM master_akun_mak WHERE kode_akun = ? AND is_active = 1 AND kode_mak NOT LIKE '5241%' AND kode_mak NOT LIKE '51%' ORDER BY tahun_anggaran DESC LIMIT 1");
                $matchStmt->execute($tahunKontrak > 0 ? [$kodeAkun, $tahunKontrak] : [$kodeAkun]);
                $matchedId = (int) ($matchStmt->fetchColumn() ?: 0);
                if ($matchedId > 0) {
                    $idMak = $matchedId;
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        return [
            'id_rekanan' => $idRekanan,
            'id_ppk' => $idPpk,
            'nomor_kontrak' => $nomorKontrak,
            'nomor_mode' => $nomorMode,
            'existing_penomoran_id' => $existingPenId > 0 ? $existingPenId : null,
            'tanggal_kontrak' => $tanggalKontrak,
            'nama_pekerjaan' => $namaPekerjaan,
            'kategori_pengadaan' => $kategori,
            'metode_pemilihan' => $metode,
            'jenis_kontrak' => mb_substr($jenisKontrak, 0, 60, 'UTF-8'),
            'bentuk_kontrak' => $kodeKontrak,
            'kode_akun' => $kodeAkun,
            'id_mak' => $idMak,
            'cara_pembayaran' => $caraPembayaran,
            'jumlah_termin' => $jumlahTermin,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'waktu_pelaksanaan' => $waktuPelaksanaan,
            'masa_pemeliharaan' => $masaPemeliharaan,
            'pengawas_pekerjaan' => $pengawasPekerjaan,
            'nilai_kontrak' => $nilaiKontrak,
            'dpp' => $dpp,
            'ppn' => $ppn,
            'items' => $items,
            'termin' => $terminNormalized,
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function insertItems(PDO $pdo, int $idKontrak, array $items): void
    {
        if ($items === []) {
            return;
        }
        $ins = $pdo->prepare(
            'INSERT INTO pengadaan_kontrak_item
                (id_kontrak, kategori, no_urut, nama_item, spesifikasi, volume, satuan, harga_satuan, total_harga)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $noUrut = 1;
        foreach ($items as $it) {
            $ins->execute([
                $idKontrak,
                $it['kategori'],
                $noUrut++,
                $it['nama_item'],
                $it['spesifikasi'],
                $it['volume'],
                $it['satuan'],
                $it['harga_satuan'],
                $it['total_harga'],
            ]);
        }
    }

    /**
     * Update termin rows in-place by termin_ke so pengadaan_dokumen.id_termin remains stable.
     *
     * @param list<array<string, mixed>> $terminRows
     */
    private function syncTerminRows(PDO $pdo, int $idKontrak, array $terminRows): void
    {
        $existingIds = [];
        $sel = $pdo->prepare('SELECT id_termin, termin_ke FROM pengadaan_kontrak_termin WHERE id_kontrak = ?');
        $sel->execute([$idKontrak]);
        foreach ($sel->fetchAll(PDO::FETCH_ASSOC) as $et) {
            $existingIds[(int) $et['termin_ke']] = (int) $et['id_termin'];
        }

        $upd = $pdo->prepare(
            'UPDATE pengadaan_kontrak_termin
             SET nama_termin = ?, persentase = ?, nilai_pembayaran = ?, keterangan_milestone = ?, status_bayar = ?
             WHERE id_termin = ?'
        );
        $ins = $pdo->prepare(
            'INSERT INTO pengadaan_kontrak_termin
                (id_kontrak, termin_ke, nama_termin, persentase, nilai_pembayaran, keterangan_milestone, status_bayar)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $nextKe = 1;
        foreach ($terminRows as $tm) {
            $ke = (int) ($tm['termin_ke'] ?? $nextKe);
            if (isset($existingIds[$ke])) {
                $upd->execute([
                    $tm['nama_termin'],
                    $tm['persentase'],
                    $tm['nilai_pembayaran'],
                    $tm['keterangan_milestone'],
                    $tm['status_bayar'],
                    $existingIds[$ke],
                ]);
            } else {
                $ins->execute([
                    $idKontrak,
                    $ke,
                    $tm['nama_termin'],
                    $tm['persentase'],
                    $tm['nilai_pembayaran'],
                    $tm['keterangan_milestone'],
                    $tm['status_bayar'],
                ]);
            }
            $nextKe = $ke + 1;
        }

        $pdo->prepare('DELETE FROM pengadaan_kontrak_termin WHERE id_kontrak = ? AND termin_ke >= ?')
            ->execute([$idKontrak, $nextKe]);
    }

    private function isMainDocSigned(PDO $pdo, int $idKontrak, string $kodeUtama): bool
    {
        if ($kodeUtama === '') {
            return false;
        }
        $stmt = $pdo->prepare(
            "SELECT file_pdf FROM pengadaan_dokumen WHERE id_kontrak = ? AND kode_dokumen = ? LIMIT 1"
        );
        $stmt->execute([$idKontrak, $kodeUtama]);
        $filePdf = $stmt->fetchColumn();
        return $filePdf !== false && $filePdf !== null && trim((string) $filePdf) !== '';
    }

    /**
     * Snapshot inapplicable/orphan pengadaan_dokumen into pengadaan_dokumen_riwayat (peristiwa='pembersihan'),
     * delete them from pengadaan_dokumen & document_canvas_drafts, and keep penomoran_surat 'sudah'.
     *
     * @param array<string, mixed> $updatedKontrak
     * @return list<string>
     */
    private function cleanupInapplicableDocuments(PDO $pdo, int $idKontrak, array $updatedKontrak, int $userId, array &$orphanFotoFiles = []): array
    {
        $dibersihkan = [];
        $actorId = $userId > 0 ? $userId : null;

        $dStmt = $pdo->prepare('SELECT * FROM pengadaan_dokumen WHERE id_kontrak = ? FOR UPDATE');
        $dStmt->execute([$idKontrak]);
        $dokRows = $dStmt->fetchAll(PDO::FETCH_ASSOC);

        $insRiw = $pdo->prepare(
            "INSERT INTO pengadaan_dokumen_riwayat
                (id_dokumen, id_kontrak, kode_dokumen, nomor_dokumen, tanggal_dokumen, file_pdf, peristiwa, alasan, dicatat_oleh, dicatat_pada)
             VALUES (?, ?, ?, ?, ?, ?, 'pembersihan', ?, ?, NOW())"
        );
        $delDok = $pdo->prepare('DELETE FROM pengadaan_dokumen WHERE id_dokumen = ?');
        $delDraft = $pdo->prepare('DELETE FROM document_canvas_drafts WHERE doc_type = ? AND ref_id = ? AND sub_id = ?');

        foreach ($dokRows as $row) {
            $kode = strtoupper(trim((string) ($row['kode_dokumen'] ?? '')));
            if ($kode === '' || self::isKodeApplicable($updatedKontrak, $kode)) {
                continue;
            }

            $insRiw->execute([
                (int) $row['id_dokumen'],
                $idKontrak,
                $kode,
                $row['nomor_dokumen'],
                $row['tanggal_dokumen'],
                $row['file_pdf'],
                'Pembersihan otomatis karena perubahan kategori, metode, bentuk kontrak, atau skema termin.',
                $actorId,
            ]);
            $delDok->execute([(int) $row['id_dokumen']]);

            [$docType, $subId] = self::docTypeAndSubIdForKode($kode);
            $delDraft->execute([$docType, $idKontrak, $subId]);

            // K4-M11: hapus foto dokumentasi (mis. LPP) milik dokumen yang tidak berlaku lagi.
            $baseKode = (string) (preg_replace('/_\d+$/', '', $kode) ?? $kode);
            $fotoStmt = $pdo->prepare(
                'SELECT id_foto, file_path FROM pengadaan_dokumentasi
                 WHERE id_kontrak = ? AND (UPPER(kode_laporan) = ? OR UPPER(kode_laporan) = ?)'
            );
            $fotoStmt->execute([$idKontrak, $kode, $baseKode]);
            $fotoRows = $fotoStmt->fetchAll(PDO::FETCH_ASSOC);
            if ($fotoRows !== []) {
                $delFoto = $pdo->prepare('DELETE FROM pengadaan_dokumentasi WHERE id_foto = ?');
                foreach ($fotoRows as $fr) {
                    $delFoto->execute([(int) $fr['id_foto']]);
                    $fp = trim((string) ($fr['file_path'] ?? ''));
                    if ($fp !== '') {
                        $orphanFotoFiles[] = $fp;
                    }
                }
            }

            $dibersihkan[] = $kode;
        }

        // Also purge any orphan Canvas drafts with no matching pengadaan_dokumen row
        $drStmt = $pdo->prepare(
            "SELECT id_draft, doc_type, sub_id FROM document_canvas_drafts
             WHERE ref_id = ? AND doc_type LIKE 'pengadaan\\_%' AND doc_type <> 'pengadaan_tpl'"
        );
        $drStmt->execute([$idKontrak]);
        $delDraftById = $pdo->prepare('DELETE FROM document_canvas_drafts WHERE id_draft = ?');
        foreach ($drStmt->fetchAll(PDO::FETCH_ASSOC) as $dr) {
            $docType = (string) ($dr['doc_type'] ?? '');
            $subId = (int) ($dr['sub_id'] ?? 0);
            $baseKode = strtoupper(substr($docType, strlen('pengadaan_')));
            $kode = $subId > 0 ? "{$baseKode}_{$subId}" : $baseKode;
            if (!self::isKodeApplicable($updatedKontrak, $kode)) {
                $delDraftById->execute([(int) $dr['id_draft']]);
            }
        }

        return array_values(array_unique($dibersihkan));
    }

    /**
     * Stricter wrapper around PengadaanKategoriService::kodeBerlaku() that also marks bare
     * BAPP/BAST/BAP/LPP as inapplicable when cara_pembayaran === 'termin'.
     *
     * @param array<string, mixed> $k
     */
    private static function isKodeApplicable(array $k, string $kode): bool
    {
        $kode = strtoupper(trim($kode));
        if (($k['cara_pembayaran'] ?? 'sekaligus') === 'termin' && in_array($kode, ['BAPP', 'BAST', 'BAP', 'LPP'], true)) {
            return false;
        }
        return PengadaanKategoriService::kodeBerlaku($k, $kode);
    }

    /**
     * @return array{0: string, 1: int}
     */
    private static function docTypeAndSubIdForKode(string $kode): array
    {
        if (preg_match('/^([A-Z]+)_(\d+)$/', strtoupper(trim($kode)), $m) === 1) {
            return ['pengadaan_' . strtolower($m[1]), (int) $m[2]];
        }
        return ['pengadaan_' . strtolower(trim($kode)), 0];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function computeKelengkapan(array $row): array
    {
        $target = PengadaanPenomoranService::calculateExpectedDocumentCount(
            (string) ($row['cara_pembayaran'] ?? 'sekaligus'),
            (int) ($row['jumlah_termin'] ?? 1),
            8,
            $row
        );

        $baku = array_keys(PengadaanPenomoranService::MAPPING);
        $bernomor = 0;
        $pdf = 0;
        foreach (($row['dokumen'] ?? []) as $dok) {
            $kd = strtoupper(trim((string) ($dok['kode_dokumen'] ?? '')));
            $base = (string) (preg_replace('/_\d+$/', '', $kd) ?? $kd);
            if (in_array($base, $baku, true) && !PengadaanKategoriService::kodeBerlaku($row, $kd)) {
                continue;
            }
            if (trim((string) ($dok['nomor_dokumen'] ?? '')) !== '') {
                $bernomor++;
            }
            if (trim((string) ($dok['file_pdf'] ?? '')) !== '') {
                $pdf++;
            }
        }
        $bernomor = min($target, $bernomor);

        $itemsCount = count($row['items'] ?? []);
        $missing = [];
        if (trim((string) ($row['rekanan_npwp'] ?? '')) === '') {
            $missing[] = 'NPWP penyedia';
        }
        if (trim((string) ($row['nama_bank'] ?? '')) === '' || trim((string) ($row['no_rekening'] ?? '')) === '') {
            $missing[] = 'Rekening bank penyedia';
        }
        if (trim((string) ($row['rekanan_alamat'] ?? '')) === '') {
            $missing[] = 'Alamat penyedia';
        }
        if (empty($row['tgl_mulai']) || empty($row['tgl_selesai'])) {
            $missing[] = 'Jadwal mulai/selesai';
        }
        if ($itemsCount === 0) {
            $missing[] = 'Rincian barang/jasa';
        }
        if ($bernomor < $target) {
            $missing[] = ($target - $bernomor) . ' dokumen belum bernomor';
        }

        return [
            'found' => true,
            'target_bernomor' => $target,
            'total_bernomor' => $bernomor,
            'total_pdf' => $pdf,
            'persen_bernomor' => $target > 0 ? (int) round(($bernomor / $target) * 100) : 0,
            'persen_pdf' => $target > 0 ? min(100, (int) round(($pdf / $target) * 100)) : 0,
            'items_count' => $itemsCount,
            'missing' => $missing,
            'lengkap' => $missing === [],
        ];
    }

    private static function isValidIsoDate(string $value): bool
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $dt !== false
            && !(is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
            && $dt->format('Y-m-d') === $value;
    }

    private static function stripInvisibleRecursive(mixed $value): mixed
    {
        if (is_string($value)) {
            return PengadaanTextRuns::stripInvisible($value);
        }
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = self::stripInvisibleRecursive($v);
            }
            return $out;
        }
        return $value;
    }
}
